<?php
/**
 * Managing what you've sent from your account page: advising appointments (cancel, move to another time),
 * inquiries (add a follow-up), and events open for sign-up (listed on the Events tab).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Whether a request or inquiry belongs to this user (made while signed in, or with their email). */
function cic_me_owns( $id, $uid, $type ) {
	$p = get_post( $id );
	$u = get_userdata( $uid );
	if ( ! $p || $p->post_type !== $type || ! $u ) {
		return false;
	}
	if ( (int) get_post_meta( $id, 'ci_user', true ) === (int) $uid ) {
		return true;
	}
	return cic_email_verified( $u ) && strtolower( (string) get_post_meta( $id, 'ci_email', true ) ) === strtolower( $u->user_email );
}

/**
 * Whether the account's email is proven to belong to them, so records sent from that address can be shown as theirs.
 * NetID emails come from campus sign-in. Partner and alumni emails count once confirmed by link; a converted alum's
 * new address (typed in as a student) only counts after they use the welcome link sent to it.
 */
function cic_email_verified( $u ) {
	$u = is_numeric( $u ) ? get_userdata( $u ) : $u;
	if ( ! $u ) {
		return false;
	}
	if ( function_exists( 'cic_is_external' ) && cic_is_external( $u ) ) {
		return (bool) get_user_meta( $u->ID, 'cic_email_ok', true );
	}
	return true;
}

/*
 * A partner's or alum's email counts as theirs only as confirmed: when it changes in any way other than the site's own
 * flows (WordPress's profile screen, a plugin), the confirmation goes, so records sent from the new address aren't shown.
 */
add_action(
	'profile_update',
	function ( $uid, $old ) {
		$u = get_userdata( $uid );
		if ( $u && $old instanceof WP_User && strtolower( (string) $u->user_email ) !== strtolower( (string) $old->user_email ) && function_exists( 'cic_is_external' ) && cic_is_external( $u ) ) {
			delete_user_meta( $uid, 'cic_email_ok' );
			cic_log( 'email_changed', $uid, 'From ' . $old->user_email );
		}
	},
	10,
	2
);

/** Upcoming events with sign-up open, for the Events tab. */
function cic_me_open_events( $uid ) {
	$mine = (array) cic_signup_map( $uid );
	$out  = [];
	foreach ( (array) cic_events_for_site() as $e ) {
		if ( empty( $e['signup'] ) || (int) $e['ts'] < time() ) {
			continue;
		}
		if ( count( $out ) >= 30 ) {
			break; // the first 30 are all that's shown, so the limits and counts are read for those only
		}
		$cap   = cic_signup_cap( $e['id'] );
		$c     = cic_signup_counts( $e['id'], $e['ts'] );
		$out[] = [
			'key'   => $e['id'],
			'ts'    => (int) $e['ts'],
			'title' => $e['t'],
			'when'  => cic_signup_when( $e ),
			'loc'   => (string) $e['loc'],
			'desc'  => (string) $e['desc'],
			'mine'  => $mine[ $e['id'] . ':' . $e['ts'] ] ?? '',
			'full'  => $cap > 0 && $c['confirmed'] >= $cap,
			'spots' => $cap > 0 ? max( 0, $cap - $c['confirmed'] ) : null,
		];
	}
	return $out;
}

cic_email_def(
	'partner_inquiry_followup',
	[
		'group'   => 'Partners',
		'label'   => 'Follow-up to an inquiry (to you)',
		'to'      => 'Industry Relations (whoever gets inquiries); replies go to the person',
		'subject' => 'Follow-up: {interest} from {name}',
		'body'    => "# Follow-up to an inquiry\n\n{name} ({email}) added this to their **{interest}** inquiry from {date}:\n\n{message}\n\n~ Reply to this email to answer them directly. [Open the inquiry]({inquiry_url})",
		'vars'    => [
			'name'        => 'Who wrote the follow-up',
			'email'       => 'Their email',
			'interest'    => 'What the inquiry was about',
			'date'        => 'When they sent the inquiry',
			'message'     => 'Their follow-up',
			'inquiry_url' => 'The inquiry in WordPress',
		],
		'sample'  => [
			'name'        => 'Jordan Lee',
			'email'       => 'jordan@acme.example',
			'interest'    => 'Sponsored projects',
			'date'        => 'Oct 3',
			'message'     => 'Just checking in: could we talk about spring timing?',
			'inquiry_url' => admin_url( 'post.php?post=123&action=edit' ),
		],
	]
);
add_action(
	'rest_api_init',
	function () {
		$ns   = 'ci/v1';
		$user = function () {
			return is_user_logged_in() ? true : new WP_Error( 'rest_forbidden', 'Sign in first.', [ 'status' => 401 ] );
		};

		/* Cancel an advising appointment. */
		register_rest_route(
			$ns,
			'/me/advising/cancel',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$id  = absint( $q->get_param( 'id' ) );
					if ( ! function_exists( 'cic_adv_set_status' ) || ! cic_me_owns( $id, $uid, 'ci_adv_request' ) ) {
						return new WP_Error( 'cic_none', 'That appointment wasn’t found.', [ 'status' => 404 ] );
					}
					$r = cic_adv_req( $id );
					if ( $r['start'] < time() ) {
						return cic_bad( 'That appointment has already started.' );
					}
					$res = cic_adv_set_status( $id, 'cancelled' );
					if ( is_wp_error( $res ) ) {
						return cic_bad( $res->get_error_message() );
					}
					cic_log( 'advising_cancelled', $uid, cic_adv_when( $r ) );
					return cic_ok( $uid );
				},
			]
		);

		/* Move an advising appointment to another open time: the old one is cancelled and a new request is sent. */
		register_rest_route(
			$ns,
			'/me/advising/move',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$id  = absint( $q->get_param( 'id' ) );
					$ts  = (int) $q->get_param( 'ts' );
					if ( ! function_exists( 'cic_adv_create' ) || ! cic_me_owns( $id, $uid, 'ci_adv_request' ) ) {
						return new WP_Error( 'cic_none', 'That appointment wasn’t found.', [ 'status' => 404 ] );
					}
					$r = cic_adv_req( $id );
					if ( $r['start'] < time() || ! in_array( $r['status'], [ 'pending', 'confirmed' ], true ) ) {
						return cic_bad( 'This appointment can’t be changed any more.' );
					}
					if ( $ts === $r['start'] ) {
						return cic_bad( 'Pick a different time.', [ 'ts' => 'Pick a different time.' ] );
					}
					// while the calendar counts as failed nothing can be booked: say so before anything changes
					$sl = cic_adv_slots();
					if ( ! $sl['feed_ok'] ) {
						return cic_bad( 'Open times can’t be checked right now, so your appointment is unchanged. Please try again in a few minutes.' );
					}
					$open = false;
					foreach ( $sl['days'] as $d ) {
						foreach ( $d['slots'] as $s ) {
							if ( $s['ts'] === $ts && $s['status'] === 'open' ) {
											$open = true;
							}
						}
					}
					if ( ! $open ) {
						return cic_bad( 'That time was just taken. Pick another.', [ 'ts' => 'That time was just taken. Pick another.' ] );
					}
					// The new time is held first and the old one cancelled only once it is, so a refusal (the time just taken,
					// the calendar no longer readable) leaves the old appointment as it was.
					$new = cic_adv_create(
						[
							'ts'     => $ts,
							'type'   => $r['type'],
							'org'    => $r['org'],
							'name'   => $r['name'],
							'email'  => $r['email'],
							'major'  => $r['major'],
							'year'   => $r['year'],
							'topic'  => $r['topic'],
							'format' => $r['format'],
							'notes'  => $r['notes'],
						]
					);
					if ( is_wp_error( $new ) ) {
						return cic_bad( $new->get_error_message() . ' Your appointment is unchanged.' );
					}
					$tz   = cic_adv_tz();
					$res  = cic_adv_set_status( $id, 'cancelled', 'Moved to ' . wp_date( 'l, F j, g:i a', $ts, $tz ) . ' at your request. We’ve sent you a separate email about the new time.' );
					$note = '';
					if ( is_wp_error( $res ) ) {
						if ( 'cic_busy' === $res->get_error_code() ) { // the old one is being changed right now: let go of the new time
							$back = cic_adv_set_status( $new, 'cancelled' );
							if ( is_wp_error( $back ) ) {
								cic_log( 'advising_move_undo_failed', $uid, 'Request #' . (int) $new . ': ' . $back->get_error_message() );
							}
							return cic_bad( $res->get_error_message() . ' Your appointment is unchanged.' );
						}
						// the old one had already ended (declined, expired or cancelled): the new time stands, and the answer says so
						$old  = cic_adv_req( $id );
						$note = $old ? 'Your earlier appointment was already ' . $old['status'] . ', so there was nothing to cancel.' : 'Your earlier appointment was no longer there, so there was nothing to cancel.';
					}
					update_post_meta( $new, 'ci_user', $uid );
					cic_log( 'advising_moved', $uid, cic_adv_when( $r ) . ' → ' . cic_adv_when( cic_adv_req( $new ) ) );
					if ( '' === $note ) {
						return cic_ok( $uid );
					}
					$out               = cic_me_data( $uid );
					$out['moved_note'] = $note;
					return new WP_REST_Response( $out, 200 );
				},
			]
		);

		/* Add a follow-up to an inquiry: emailed to Industry Relations (replies go to the person) and kept with the inquiry. */
		register_rest_route(
			$ns,
			'/me/inquiry/followup',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$id  = absint( $q->get_param( 'id' ) );
					$u   = get_userdata( $uid );
					if ( ! cic_inquiry_allowed( $uid ) || ! cic_me_owns( $id, $uid, 'ci_inquiry' ) ) {
						return new WP_Error( 'cic_none', 'That inquiry wasn’t found.', [ 'status' => 404 ] );
					}
					$msg = trim( sanitize_textarea_field( (string) $q->get_param( 'msg' ) ) );
					if ( $msg === '' ) {
						return cic_bad( 'Write your follow-up first.', [ 'msg' => 'Write your follow-up first.' ] );
					}
					if ( mb_strlen( $msg ) > 3000 ) {
						return cic_bad( 'Keep it under 3,000 characters.', [ 'msg' => 'Keep it under 3,000 characters.' ] );
					}
					if ( ! cic_rate_ok( 'fu', 10, HOUR_IN_SECONDS, $uid ) ) {
						return new WP_Error( 'cic_rate', 'Too many follow-ups. Try again later.', [ 'status' => 429 ] );
					}
					$f   = (array) ( get_post_meta( $id, 'ci_followups', true ) ?: [] );
					$f[] = [
						'at'  => time(),
						'msg' => $msg,
					];
					update_post_meta( $id, 'ci_followups', $f );
					$interest = get_post_meta( $id, 'ci_interest', true ) ?: strtok( get_the_title( $id ), ':' );
					cic_email(
						'partner_inquiry_followup',
						cic_inquiry_recipients(),
						[
							'name'        => $u->display_name,
							'email'       => $u->user_email,
							'interest'    => $interest,
							'date'        => get_the_date( 'M j', $id ),
							'message'     => cic_email_note( $msg ),
							'inquiry_url' => admin_url( 'post.php?post=' . $id . '&action=edit' ),
						],
						[ 'reply_to' => $u->user_email ]
					);
					cic_log( 'inquiry_followup', $uid, $interest );
					return cic_ok( $uid );
				},
			]
		);
	}
);
