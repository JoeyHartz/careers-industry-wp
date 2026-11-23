<?php
/**
 * Illinois Design Expo, phase 4: Return Invitations (R11, R12), the early window (R13) and the opt-out's links (R14).
 *
 * Who is invited comes from the previous Expo (cic_expo_previous()): every approved current member of an organization
 * that was a confirmed Exhibitor there, and its Expo Attendees by the kind of account they have now, never anyone opted
 * out, not approved, an admin, or already registered or attending this Expo (cic_expo_return_group()). Staff see the list
 * and send once: returns_sent is claimed under the Expo's lock with the list recomputed inside it and intersected with
 * what they ticked, one cic_expo_returns row each; the emails go through the mail queue after the lock.
 *
 * While the early window (settings.early_from to early_to) is on, only an organization with a sent exhibitor row can
 * create a Table Registration.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The Return Invitation groups, in the order they are listed and chosen (an Exhibitor comes first). */
const CIC_EXPO_RETURN_GROUPS = [ 'exhibitor', 'student', 'faculty', 'alumni' ];

/**
 * The Expo a new one's Return Invitations come from (R11): the latest one before it whose status is published or past.
 * Drafts and cancelled Expos are skipped. Null when there's none.
 */
function cic_expo_previous( array $expo ): ?array {
	return cic_expo_previous_of( cic_expo_all(), $expo );
}

/** PURE. cic_expo_previous() over a list of Expos (id, start_ts, status): the latest earlier one (by start, then id). */
function cic_expo_previous_of( array $expos, array $expo ): ?array {
	$prev = null;
	foreach ( $expos as $e ) {
		if ( (int) $e['id'] === (int) $expo['id'] || ! in_array( $e['status'], [ 'published', 'past' ], true ) ) {
			continue;
		}
		$before = [ (int) $e['start_ts'], (int) $e['id'] ] < [ (int) $expo['start_ts'], (int) $expo['id'] ];
		if ( $before && ( ! $prev || [ (int) $e['start_ts'], (int) $e['id'] ] > [ (int) $prev['start_ts'], (int) $prev['id'] ] ) ) {
			$prev = $e;
		}
	}
	return $prev;
}

/** One of the Expo's pages (expo, expo-partners, expo-students…): the published page the theme's page list names, else the Expo page. */
function cic_expo_view_url( string $view ): string {
	$ids = (array) get_option( 'ci_pages', [] );
	$id  = (int) ( $ids[ $view ] ?? 0 );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return (string) get_permalink( $id );
	}
	return cic_expo_page_url();
}

/** The opt-out link in a Return Invitation (R14, R15): the My Expo page with ?optout=<uid>&sig=. */
function cic_expo_optout_link( int $uid ): string {
	return add_query_arg(
		[
			'optout' => $uid,
			'sig'    => cic_sign( 'expo-optout|' . $uid ),
		],
		cic_expo_my_page_url()
	);
}

/** The same opt-out as a REST address (the List-Unsubscribe header's one-click POST): /expo/optout?u=<uid>&sig=. */
function cic_expo_optout_rest_url( int $uid ): string {
	return add_query_arg(
		[
			'u'   => $uid,
			'sig' => cic_sign( 'expo-optout|' . $uid ),
		],
		rest_url( 'ci/v1/expo/optout' )
	);
}

/** Does this person want Return Invitations? (R14: the user meta cic_expo_no_invites holds the time they opted out.) */
function cic_expo_invites_on( int $uid ): bool {
	return ! get_user_meta( $uid, 'cic_expo_no_invites', true );
}

/** Opt in or out of Return Invitations. A change is logged; setting what is already set changes nothing. */
function cic_expo_set_invites( int $uid, bool $on ): void {
	if ( cic_expo_invites_on( $uid ) === $on ) {
		return;
	}
	if ( $on ) {
		delete_user_meta( $uid, 'cic_expo_no_invites' );
	} else {
		update_user_meta( $uid, 'cic_expo_no_invites', time() );
	}
	cic_log( 'expo_optout', $uid, $on ? 'Return Invitations on' : 'Opted out of Return Invitations' );
}

/** The opt-out in a signed link or button: the person's own address, hidden but for its first letter, and whether they are out. */
function cic_expo_optout_view( int $uid ): array {
	$u     = get_userdata( $uid );
	$email = $u ? (string) $u->user_email : '';
	$at    = strrpos( $email, '@' );
	return [
		'email' => false === $at ? '' : mb_substr( $email, 0, 1 ) . '•••' . substr( $email, $at ),
		'out'   => ! cic_expo_invites_on( $uid ),
	];
}

/** The person a signed opt-out link is for, or the same 403 whatever was wrong (429 once this IP has used up its tries). */
function cic_expo_optout_find( int $uid, string $sig ) {
	if ( $uid > 0 && get_userdata( $uid ) && cic_verify( 'expo-optout|' . $uid, $sig ) ) {
		return $uid;
	}
	if ( ! cic_rate_ok( 'expo_optout_bad', 30, HOUR_IN_SECONDS ) ) {
		return new WP_Error( 'cic_expo_slow', 'Too many tries. Try again later.', [ 'status' => 429 ] );
	}
	return new WP_Error( 'cic_expo_optout_bad', 'That link isn’t valid. Use the link in your email.', [ 'status' => 403 ] );
}

/** A Return Invitation group's name for staff, plural with $n other than 1. */
function cic_expo_return_group_label( string $grp, int $n = 2 ): string {
	$one  = [
		'exhibitor' => 'Exhibitor',
		'student'   => 'student',
		'faculty'   => 'faculty',
		'alumni'    => 'alum',
	];
	$many = [
		'exhibitor' => 'Exhibitors',
		'student'   => 'students',
		'faculty'   => 'faculty',
		'alumni'    => 'alumni',
	];
	return 1 === $n ? ( $one[ $grp ] ?? $grp ) : ( $many[ $grp ] ?? $grp );
}

/**
 * Whether this account is an approved current member of the organization: linked to it, and a partner the Expo's rules
 * let see its registration (cic_expo_can(): '' or closed).
 */
function cic_expo_return_member( int $uid, int $org_id, array $expo ): bool {
	return $org_id > 0 && cic_user_org( $uid ) === $org_id && in_array( cic_expo_can( $uid, $org_id, $expo ), [ '', 'closed' ], true );
}

/** How many Return Invitations went to each group: grp => n. */
function cic_expo_return_sent_counts( int $expo_id ): array {
	global $wpdb;
	$t   = cic_expo_tables()['returns'];
	$out = array_fill_keys( CIC_EXPO_RETURN_GROUPS, 0 );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT grp, COUNT(*) AS n FROM $t WHERE expo_id = %d GROUP BY grp", $expo_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		$out[ (string) $r['grp'] ] = (int) $r['n'];
	}
	return $out;
}

/**
 * Who gets a Return Invitation for this Expo (R11):
 * - from: the previous Expo, or null (then the lists are empty);
 * - people: [ { user_id, name, email, grp, org, org_id } ], sorted by group (CIC_EXPO_RETURN_GROUPS) then name; [] once
 *   returns_sent is set (the screen then shows only the counts sent);
 * - orgs_empty: [ { org_id, name, reps: [ { name, email } ] } ], the previous confirmed Exhibitors with no approved
 *   member left, with last year's Representatives;
 * - sent: grp => n from cic_expo_returns once returns_sent is set, else [].
 */
function cic_expo_return_list( array $expo ): array {
	global $wpdb;
	$done = (int) ( $expo['settings']['returns_sent'] ?? 0 ) > 0;
	$sent = $done ? cic_expo_return_sent_counts( (int) $expo['id'] ) : [];
	$from = cic_expo_previous( $expo );
	$out  = [
		'from'       => $from,
		'people'     => [],
		'orgs_empty' => [],
		'sent'       => $sent,
	];
	if ( ! $from ) {
		return $out;
	}
	$t = cic_expo_tables();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	$regs  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, org_id FROM {$t['regs']} WHERE expo_id = %d AND status = 'confirmed' ORDER BY id", $from['id'] ), ARRAY_A );
	$atts  = $done ? [] : (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, kind FROM {$t['attendees']} WHERE expo_id = %d AND status = 'attending' ORDER BY id", $from['id'] ), ARRAY_A );
	$here  = $done ? [] : array_flip( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$t['attendees']} WHERE expo_id = %d AND status = 'attending'", $expo['id'] ) ) ) );
	$taken = $done ? [] : array_flip( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT org_id FROM {$t['regs']} WHERE expo_id = %d AND status IN ( 'pending', 'confirmed', 'withdraw_req' )", $expo['id'] ) ) ) );
	// phpcs:enable
	$members = []; // registration id => its organization's members
	$ids     = array_map( 'intval', array_column( $atts, 'user_id' ) );
	foreach ( $regs as $r ) {
		$members[ (int) $r['id'] ] = cic_org_members( (int) $r['org_id'] );
		foreach ( $members[ (int) $r['id'] ] as $u ) {
			$ids[] = (int) $u->ID;
		}
	}
	if ( $ids ) {
		cache_users( $ids ); // every account and its meta in two queries, not several each
	}
	$who = []; // user id => [ org_id (a member), attendee kind ]
	foreach ( $regs as $r ) {
		$oid  = (int) $r['org_id'];
		$left = false;
		foreach ( $members[ (int) $r['id'] ] as $u ) {
			if ( cic_expo_return_member( (int) $u->ID, $oid, $expo ) ) {
				$who[ (int) $u->ID ] = [ $oid, $who[ (int) $u->ID ][1] ?? '' ];
				$left                = true;
			}
		}
		if ( ! $left ) {
			$name                = cic_expo_org_name( $oid );
			$out['orgs_empty'][] = [
				'org_id' => $oid,
				'name'   => '' !== $name ? $name : 'Organization #' . $oid,
				'reps'   => array_map(
					fn( $rep ) => [
						'name'  => $rep['name'],
						'email' => $rep['email'],
					],
					cic_expo_reps( (int) $r['id'] )
				),
			];
		}
	}
	foreach ( $atts as $a ) {
		$uid         = (int) $a['user_id'];
		$who[ $uid ] = [ $who[ $uid ][0] ?? 0, (string) $a['kind'] ];
	}
	foreach ( $done ? [] : $who as $uid => [ $oid, $att_kind ] ) {
		$u = get_userdata( $uid );
		if ( ! $u ) {
			continue;
		}
		$org = cic_user_org( $uid );
		$grp = cic_expo_return_group(
			[
				'kind'          => (string) cic_user_kind( $u ),
				'status'        => (string) cic_user_status( $u ),
				'opted_out'     => ! cic_expo_invites_on( $uid ),
				'member'        => $oid > 0,
				'attendee_kind' => $att_kind,
				'already'       => isset( $here[ $uid ] ) || ( $org && isset( $taken[ $org ] ) ),
			]
		);
		if ( '' === $grp ) {
			continue;
		}
		$out['people'][] = [
			'user_id' => $uid,
			'name'    => (string) $u->display_name,
			'email'   => (string) $u->user_email,
			'grp'     => $grp,
			'org'     => 'exhibitor' === $grp ? cic_expo_org_name( $oid ) : '',
			'org_id'  => 'exhibitor' === $grp ? $oid : 0,
		];
	}
	$order = array_flip( CIC_EXPO_RETURN_GROUPS );
	usort( $out['people'], fn( $a, $b ) => [ $order[ $a['grp'] ], strtolower( $a['name'] ), $a['user_id'] ] <=> [ $order[ $b['grp'] ], strtolower( $b['name'] ), $b['user_id'] ] );
	usort( $out['orgs_empty'], fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) );
	return $out;
}

/** Why Return Invitations can't be sent for this Expo now, as a WP_Error, or null when they can. */
function cic_expo_return_refusal( ?array $e ): ?WP_Error {
	if ( ! $e ) {
		return new WP_Error( 'cic_expo_none', 'No such Expo.', [ 'status' => 404 ] );
	}
	if ( (int) ( $e['settings']['returns_sent'] ?? 0 ) > 0 ) {
		return new WP_Error( 'cic_expo_returns_sent', 'Return Invitations were already sent.', [ 'status' => 409 ] );
	}
	if ( 'published' !== $e['status'] || time() > (int) $e['end_ts'] ) {
		return new WP_Error( 'cic_expo_not_open', 'Return Invitations can only be sent for a published Expo that isn’t over.', [ 'status' => 409 ] );
	}
	return null;
}

/**
 * Send the Return Invitations (R12), once. Refused with 409 cic_expo_returns_sent when they were sent already, and with
 * 409 cic_expo_not_open unless the Expo is published and not over. Under the Expo's lock the list is recomputed, only the
 * ticked people ($user_ids) are kept, a cic_expo_returns row is inserted for each, each gets one expo_return_invite
 * through the mail queue and returns_sent is set last, all in one transaction: the invitations are never marked sent with their
 * emails unqueued (Q5). Never call it holding the reviews lock.
 *
 * @return int|WP_Error How many were sent.
 */
function cic_expo_return_send( int $expo_id, array $user_ids ) {
	$ids = array_values( array_unique( array_filter( array_map( 'absint', $user_ids ) ) ) );
	$no  = cic_expo_return_refusal( cic_expo_get( $expo_id ) );
	if ( $no ) {
		return $no;
	}
	if ( ! $ids ) {
		return new WP_Error( 'cic_expo_returns_none', 'Tick at least one person to invite.', [ 'status' => 400 ] );
	}
	$res = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $ids ) {
			global $wpdb;
			$e  = cic_expo_get( $expo_id );
			$no = cic_expo_return_refusal( $e );
			if ( $no ) {
				return $no;
			}
			$list = cic_expo_return_list( $e );
			$keep = array_values( array_filter( $list['people'], fn( $p ) => in_array( $p['user_id'], $ids, true ) ) );
			if ( ! $keep ) {
				return new WP_Error( 'cic_expo_returns_none', 'None of the people you ticked can be invited now.', [ 'status' => 409 ] );
			}
			$t = cic_expo_tables()['returns'];
			// returns_sent is unset, so any row here is left from an attempt that died midway: start clean, or its people
			// would be skipped as duplicates now and counted as invited. Before the transaction, so that this attempt failing
			// too doesn't roll the leftovers back in.
			$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE expo_id = %d", $expo_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
			// the rows, returns_sent and the queued emails are kept together or not at all
			$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- this send's transaction
			$done = false;
			$made = []; // the rows this attempt inserted, removed again if it fails
			$fail = '';
			try {
				$now  = current_time( 'mysql', true );
				$sent = [];
				$sup  = $wpdb->suppress_errors( true );
				foreach ( $keep as $p ) {
					$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
						$t,
						[
							'expo_id'   => $expo_id,
							'from_expo' => (int) $list['from']['id'],
							'user_id'   => $p['user_id'],
							'org_id'    => $p['org_id'],
							'grp'       => $p['grp'],
							'sent'      => $now,
						]
					);
					if ( $ok ) {
						$sent[] = $p;
						$made[] = (int) $wpdb->insert_id;
					} elseif ( false === stripos( (string) $wpdb->last_error, 'Duplicate entry' ) ) { // one per person per Expo: a duplicate is harmless, anything else isn't
						$fail = (string) $wpdb->last_error;
						break;
					}
				}
				$wpdb->suppress_errors( $sup );
				// the emails are queued first and returns_sent saved last, as the survey does: the save clears the public data's
				// transient, and its options row then stays locked only until the commit, not while every invitation is rendered
				if ( '' === $fail && $sent ) {
					foreach ( $sent as $p ) {
						$u = get_userdata( $p['user_id'] );
						if ( $u && false === cic_email_queue( 'expo_return_invite', $u->user_email, cic_expo_return_vars( $u, $p['grp'], $e ), [ 'unsubscribe' => cic_expo_optout_rest_url( (int) $u->ID ) ] ) ) {
							$fail = 'an invitation couldn’t be queued'; // sent and queued must not differ: none are
							break;
						}
					}
				}
				$saved = '' === $fail && $sent ? cic_expo_save( [ 'settings' => [ 'returns_sent' => time() ] ], $expo_id ) : null;
				if ( '' === $fail && $saved && ! is_wp_error( $saved ) ) {
					$done = false !== $wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- this send's transaction
				}
			} finally {
				if ( ! $done ) { // nothing is claimed or queued: staff can send again
					$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- this send's transaction
					if ( $made ) { // for a table without transactions
						$wpdb->query( "DELETE FROM $t WHERE id IN ( " . implode( ',', $made ) . ' )' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- own table; the ids are ints
					}
				}
				cic_expo_front_bust(); // the save cleared the cache before it committed: read the Expo again either way
			}
			if ( ! $done ) {
				cic_log( 'expo_returns_failed', get_current_user_id(), 'Expo #' . $expo_id . ': ' . ( '' !== $fail ? $fail : 'not recorded' ) );
				return new WP_Error( 'cic_expo_returns_failed', 'The Return Invitations couldn’t be recorded, so none were sent. Please try again.', [ 'status' => 500 ] );
			}
			return [ cic_expo_get( $expo_id ), $sent ];
		}
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	[ $e, $sent ] = $res;
	cic_log( 'expo_returns_sent', get_current_user_id(), $e['title'] . ' (Expo #' . $e['id'] . '): ' . count( $sent ) . ' invited' );
	return count( $sent );
}

/**
 * A Return Invitation's placeholders: first, expo, expo_when, venue, action and action_url (R12: Exhibitors register a
 * table from For partners, students sign up from For students, faculty and alumni from the Expo page) and optout_url.
 */
function cic_expo_return_vars( WP_User $u, string $grp, array $expo ): array {
	$first = trim( (string) get_user_meta( $u->ID, 'first_name', true ) );
	$base  = cic_expo_attend_vars( $expo, '' !== $first ? $first : (string) $u->display_name, '' );
	$to    = [
		'exhibitor' => [ 'Register a table', 'expo-partners' ],
		'student'   => [ 'Sign up to attend', 'expo-students' ],
	][ $grp ] ?? [ 'Sign up to attend', 'expo' ];
	return [
		'first'      => $base['first'],
		'expo'       => $base['expo'],
		'expo_when'  => $base['expo_when'],
		'venue'      => $base['venue'],
		'action'     => $to[0],
		'action_url' => cic_expo_view_url( $to[1] ),
		'optout_url' => cic_expo_optout_link( (int) $u->ID ),
	];
}

/** Whether this organization was sent a Return Invitation as an Exhibitor for this Expo (R13). */
function cic_expo_org_invited( int $expo_id, int $org_id ): bool {
	global $wpdb;
	$t = cic_expo_tables()['returns'];
	return $org_id > 0 && (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE expo_id = %d AND org_id = %d AND grp = 'exhibitor'", $expo_id, $org_id ) ) > 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
}

/** Whether the early window (R13) keeps this organization from registering now. */
function cic_expo_early_on( array $expo, int $org_id ): bool {
	$now  = time();
	$from = (int) ( $expo['settings']['early_from'] ?? 0 );
	$to   = (int) ( $expo['settings']['early_to'] ?? 0 );
	$on   = cic_expo_early_blocks( $now, $from, $to, false ); // look the organization up only while the window is on
	return cic_expo_early_blocks( $now, $from, $to, $on && cic_expo_org_invited( (int) $expo['id'], $org_id ) );
}

/* ---------- Staff: the Return Invitations section ---------- */

/** Staff press Send. Returns [ ok, message ]. */
function cic_expo_do_returns_send( int $expo_id, array $user_ids ): array {
	$n = cic_expo_return_send( $expo_id, $user_ids );
	if ( is_wp_error( $n ) ) {
		return [ false, $n->get_error_message() ];
	}
	return [ true, 'Sent ' . ( 1 === $n ? 'one Return Invitation' : $n . ' Return Invitations' ) . '. They go out over the next few minutes.' ];
}

/** "Send n Return Invitations". */
function cic_expo_returns_button( int $n ): string {
	return 'Send ' . $n . ' Return Invitation' . ( 1 === $n ? '' : 's' );
}

/**
 * The Return Invitations section (R11–R13): who would be invited, grouped, each ticked, with Tick all / none per group and
 * Send (once, with a confirmation); afterwards when they went and how many; the organizations with no members left; and a
 * warning while the early window is set but nothing has been sent.
 */
function cic_expo_admin_returns( array $e ): void {
	$tz    = cic_ev_tz();
	$at    = (int) ( $e['settings']['returns_sent'] ?? 0 );
	$from  = (int) ( $e['settings']['early_from'] ?? 0 );
	$to    = (int) ( $e['settings']['early_to'] ?? 0 );
	$list  = cic_expo_return_list( $e );
	$prev  = $list['from'];
	$count = count( $list['people'] );
	echo '<h3 style="margin-top:28px" id="expo-returns-h">Return Invitations</h3><div id="expo-returns" style="max-width:900px">';
	if ( $from > 0 && $to > time() && ! $at ) { // a window still to come or on now
		echo '<div class="notice notice-warning inline" id="expo-early-warn"><p>' . esc_html( 'Only invited organizations can register from ' . wp_date( 'M j', $from, $tz ) . ' to ' . wp_date( 'M j', $to, $tz ) . ', but no Return Invitations have been sent, so no organization is invited yet.' ) . '</p></div>';
	}
	if ( ! $prev ) {
		echo '<p>There’s no earlier Expo to invite people from.</p></div>';
		return;
	}
	echo '<p class="description" style="max-width:820px">' . esc_html( 'From ' . $prev['title'] . ' (' . wp_date( 'M j, Y', $prev['start_ts'], $tz ) . '): the members of its confirmed Exhibitors, and its Expo Attendees as the kind of account they have now. Accounts that aren’t approved, people who opted out and anyone already registered or attending this Expo aren’t listed. Each person gets one email, linking to registration or sign-up.' ) . '</p>';
	if ( $at ) {
		$parts = [];
		foreach ( CIC_EXPO_RETURN_GROUPS as $g ) {
			$n       = (int) ( $list['sent'][ $g ] ?? 0 );
			$parts[] = $n . ' ' . cic_expo_return_group_label( $g, $n );
		}
		echo '<p id="expo-returns-sent"><strong>' . esc_html( 'Sent ' . wp_date( 'M j, Y', $at, $tz ) . ': ' . implode( ', ', $parts ) . '.' ) . '</strong></p>';
	} else {
		$why = cic_expo_return_refusal( $e );
		if ( ! $count ) {
			echo '<p>No one to invite.</p>';
		} else {
			if ( $why ) {
				echo '<p>' . esc_html( $why->get_error_message() ) . '</p>';
			} else {
				cic_expo_form( 'returns_send', $e['id'], [], '', 'expo-returns-form' );
			}
			foreach ( CIC_EXPO_RETURN_GROUPS as $g ) {
				$rows = array_values( array_filter( $list['people'], fn( $p ) => $p['grp'] === $g ) );
				if ( ! $rows ) {
					continue;
				}
				echo '<fieldset class="cic-ret" data-grp="' . esc_attr( $g ) . '" style="margin:12px 0"><legend><strong>' . esc_html( ucfirst( cic_expo_return_group_label( $g ) ) . ' (' . count( $rows ) . ')' ) . '</strong></legend>';
				if ( ! $why ) {
					echo '<p><button type="button" class="button button-small" data-cic-ret-all>Tick all / none</button></p>';
				}
				echo '<ul style="margin:4px 0 0">';
				foreach ( $rows as $p ) {
					$text = $p['name'] . ' (' . $p['email'] . ')' . ( '' !== $p['org'] ? ', ' . $p['org'] : '' );
					echo '<li><label class="cic-ret__who">' . ( $why ? '' : '<input type="checkbox" name="u[]" value="' . (int) $p['user_id'] . '" checked> ' ) . esc_html( $text ) . '</label></li>';
				}
				echo '</ul></fieldset>';
			}
			if ( ! $why ) {
				echo '<p><button class="button button-primary" data-cic-ret-send onclick="return confirm(this.dataset.confirm)" data-confirm="' . esc_attr( 'Send the Return Invitations to everyone ticked? They can only be sent once.' ) . '">' . esc_html( cic_expo_returns_button( $count ) ) . '</button></p></form>';
			}
		}
	}
	echo '<div id="expo-returns-empty"><h4>Organizations with no members left</h4>';
	if ( ! $list['orgs_empty'] ) {
		echo '<p>None: every Exhibitor from ' . esc_html( $prev['title'] ) . ' still has a member to invite.</p>';
	} else {
		echo '<p class="description">They were Exhibitors at ' . esc_html( $prev['title'] ) . ', but no approved member is left to invite. Follow up with them by hand.</p><ul>';
		foreach ( $list['orgs_empty'] as $o ) {
			$link = get_edit_post_link( $o['org_id'], 'raw' );
			$reps = implode( '; ', array_map( fn( $r ) => $r['name'] . ' (' . $r['email'] . ')', $o['reps'] ) );
			echo '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $o['name'] ) . '</a>' : esc_html( $o['name'] ) ) . ' · ' . esc_html( '' !== $reps ? 'Representatives: ' . $reps : 'No Representatives' ) . '</li>';
		}
		echo '</ul>';
	}
	echo '</div></div>';
}
