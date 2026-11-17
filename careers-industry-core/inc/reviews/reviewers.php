<?php
/**
 * Portfolio reviews: Expertise Areas and Reviewer sign-up. A Reviewer offers to review portfolios at one Review Event,
 * with or without an account. A person with an approved faculty, employer, community or alumni account is approved at
 * once (unless staff approve everyone); anyone else waits for staff. Availability comes later (Slots).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The Expertise Areas a Reviewer can pick (staff may change the list: option cic_rev_areas). */
function cic_rev_areas() {
	$defaults = [ 'Industrial Design', 'Graphic Design', 'UI/UX', 'Branding', 'Packaging', 'Illustration', 'Motion', 'Service Design', 'Marketing', 'Internship-ready', 'Job-ready', 'Grad school' ];
	$saved    = array_values( array_filter( array_map( 'strval', (array) get_option( 'cic_rev_areas', [] ) ), fn( $a ) => trim( $a ) !== '' ) );
	return $saved ?: $defaults;
}

/** One line of plain text: no markup, no line breaks (so it can never reach a mail header), at most $max characters. */
function cic_rev_line( $v, $max ) {
	$v = sanitize_text_field( (string) $v );
	$v = trim( (string) preg_replace( '/[\x00-\x1F\x7F\s]+/u', ' ', $v ) );
	return mb_substr( $v, 0, $max );
}

/**
 * Clean and check a Reviewer sign-up. $areas is the list of Expertise Areas allowed; $format is the Review Event's
 * Event Format ('in-person', 'virtual' or 'hybrid'): a hybrid event asks for the Reviewer Mode, a virtual one is always
 * 'zoom'. Returns [ clean, errors ]; errors are keyed by field.
 */
function cic_rev_reviewer_clean( array $in, array $areas, $format = 'in-person' ) {
	$errors = [];
	$name   = cic_rev_line( $in['name'] ?? '', 120 );
	$email  = strtolower( sanitize_email( (string) ( $in['email'] ?? '' ) ) );
	$bio    = mb_substr( trim( str_replace( "\r", '', sanitize_textarea_field( (string) ( $in['bio'] ?? '' ) ) ) ), 0, 600 );
	$picked = array_values( array_intersect( $areas, array_map( 'strval', (array) ( $in['areas'] ?? [] ) ) ) ); // only known areas, in the list's order
	$mode   = 'room';
	if ( 'virtual' === $format ) {
		$mode = 'zoom';
	} elseif ( 'hybrid' === $format ) {
		$m = (string) ( $in['mode'] ?? '' );
		if ( in_array( $m, [ 'room', 'zoom' ], true ) ) {
			$mode = $m;
		} else {
			$errors['mode'] = 'Choose whether you’ll be in the room or on Zoom.';
		}
	}
	if ( '' === $name ) {
		$errors['name'] = 'Add your name.';
	}
	if ( '' === $email || ! is_email( $email ) ) {
		$errors['email'] = 'Add an email address like name@company.com.';
	}
	if ( ! $picked ) {
		$errors['areas'] = 'Choose at least one area.';
	}
	$clean = [
		'name'   => $name,
		'email'  => $email,
		'org'    => cic_rev_line( $in['org'] ?? '', 120 ),
		'title'  => cic_rev_line( $in['title'] ?? '', 120 ),
		'bio'    => $bio,
		'areas'  => $picked,
		'public' => ! in_array( $in['public'] ?? true, [ false, 'false', 0, '0', '' ], true ), // listed unless they opted out
		'mode'   => $mode,
	];
	return [ $clean, $errors ];
}

/** A person with an account who may be a Reviewer: faculty, employer, community or alumni, and approved. */
function cic_rev_account_ok( $uid ) {
	return $uid > 0 && in_array( cic_user_kind( $uid ), [ 'faculty', 'employer', 'community', 'alumni' ], true ) && 'approved' === cic_user_status( $uid );
}

/** When Reviewer sign-up closes for a Review Event (the same moment booking closes). */
function cic_rev_signup_close( array $row ) {
	return (int) $row['start_ts'] - (int) $row['settings']['close_hours'] * HOUR_IN_SECONDS;
}
function cic_rev_signup_open( array $row ) {
	return 'active' === $row['status'] && time() < cic_rev_signup_close( $row );
}

/** The next free Reviewer Room number among the Reviewers on Zoom at an event. */
function cic_rev_next_room( $event_id ) {
	global $wpdb;
	$t = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$used = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT room FROM $t WHERE event_id = %s AND mode = 'zoom' AND status IN ('pending','approved')", $event_id ) ) );
	$n    = 1;
	while ( in_array( $n, $used, true ) ) {
		++$n;
	}
	return $n;
}

/**
 * Add a Reviewer to a Review Event. $clean is from cic_rev_reviewer_clean(); $uid is the account (0 for none).
 * Returns the new Reviewer's ID, or a WP_Error (cic_rev_dupe when that email already signed up for this event).
 */
function cic_rev_signup( $event_id, array $clean, $uid ) {
	global $wpdb;
	$row = cic_rev_event( $event_id );
	if ( ! $row || $row['id'] !== $event_id ) {
		return new WP_Error( 'cic_rev_none', 'No such review event.', [ 'status' => 404 ] );
	}
	$t = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$dupe = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE event_id = %s AND email = %s", $event_id, $clean['email'] ) );
	if ( $dupe ) {
		return new WP_Error( 'cic_rev_dupe', 'That email address has already signed up to review at this event.', [ 'status' => 400 ] );
	}
	$approved = $uid > 0 && cic_rev_account_ok( $uid ) && empty( $row['settings']['approve_all'] );
	$now      = current_time( 'mysql', true );
	$ok       = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$t,
		[
			'event_id' => $event_id,
			'user_id'  => $uid,
			'name'     => $clean['name'],
			'email'    => $clean['email'],
			'org'      => $clean['org'],
			'title'    => $clean['title'],
			'bio'      => $clean['bio'],
			'areas'    => wp_json_encode( $clean['areas'] ),
			'mode'     => $clean['mode'],
			'room'     => 'zoom' === $clean['mode'] ? cic_rev_next_room( $event_id ) : 0,
			'tbl'      => '',
			'public'   => $clean['public'] ? 1 : 0,
			'slots'    => '[]',
			'status'   => $approved ? 'approved' : 'pending',
			'token'    => $uid > 0 ? '' : bin2hex( random_bytes( 32 ) ),
			'created'  => $now,
			'updated'  => $now,
		]
	);
	if ( ! $ok ) {
		return new WP_Error( 'cic_rev_save', 'Your sign-up couldn’t be saved. Please try again.', [ 'status' => 500 ] );
	}
	do_action( 'cic_rev_reviewer_added', (int) $wpdb->insert_id, $event_id );
	return (int) $wpdb->insert_id;
}

/** A Reviewer row by ID. */
function cic_rev_reviewer( $id ) {
	global $wpdb;
	$t = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ) ?: null;
}

/** The approved Reviewers at an event (rows). */
function cic_rev_approved( $event_id ) {
	global $wpdb;
	$t = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE event_id = %s AND status = 'approved' ORDER BY name", $event_id ), ARRAY_A );
}

/** The Expertise Areas offered at an event: the approved Reviewers' areas together, in the list's order. */
function cic_rev_event_areas( $event_id ) {
	$all = [];
	foreach ( cic_rev_approved( $event_id ) as $r ) {
		foreach ( (array) json_decode( (string) $r['areas'], true ) as $a ) {
			$all[ (string) $a ] = true;
		}
	}
	$known = array_values( array_intersect( cic_rev_areas(), array_keys( $all ) ) );
	return array_merge( $known, array_values( array_diff( array_keys( $all ), $known ) ) );
}

/** What a signed-in viewer is shown of a Reviewer (the card). */
function cic_rev_card( array $r ) {
	return [
		'id'    => (int) $r['id'],
		'name'  => $r['name'],
		'title' => $r['title'],
		'org'   => $r['org'],
		'bio'   => $r['bio'],
		'areas' => array_values( (array) json_decode( (string) $r['areas'], true ) ),
		'mode'  => $r['mode'],
		'room'  => (int) $r['room'],
		'open'  => 0, // the count of open Slots comes with Availability
	];
}

/** The viewer's own sign-up at an event (by account or by the account's email), or null. */
function cic_rev_mine( $event_id, $uid ) {
	global $wpdb;
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return null;
	}
	$t = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE event_id = %s AND ( user_id = %d OR email = %s ) ORDER BY id LIMIT 1", $event_id, $uid, strtolower( $u->user_email ) ), ARRAY_A );
	if ( ! $r ) {
		return null;
	}
	return cic_rev_card( $r ) + [
		'email'  => $r['email'],
		'status' => $r['status'],
		'public' => (bool) $r['public'],
	];
}

/**
 * What only a signed-in person gets with an event: the approved Reviewers they may see (staff and approved students see
 * all; others see those who chose to be listed) and their own sign-up. Never put this in HTML that could be cached.
 */
function cic_rev_viewer_data( array $row, $uid ) {
	$sees_all = user_can( $uid, 'manage_options' ) || ( 'student' === cic_user_kind( $uid ) && 'approved' === cic_user_status( $uid ) );
	$list     = [];
	foreach ( cic_rev_approved( $row['id'] ) as $r ) {
		if ( $sees_all || $r['public'] ) {
			$list[] = cic_rev_card( $r );
		}
	}
	return [
		'reviewers' => $list,
		'mine'      => cic_rev_mine( $row['id'], $uid ),
	];
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/reviews/(?P<id>[a-f0-9]{32})/reviewers',
			[
				'methods'             => 'POST',
				'permission_callback' => '__return_true', // open to people without an account; the callback guards it
				'callback'            => function ( WP_REST_Request $q ) {
					$row = cic_rev_event( (string) $q['id'] );
					if ( ! $row || $row['id'] !== $q['id'] || 'cancelled' === $row['status'] ) {
						return new WP_Error( 'cic_rev_none', 'No such review event.', [ 'status' => 404 ] );
					}
					$uid = is_user_logged_in() ? get_current_user_id() : 0;
					if ( ! $uid ) {
						if ( trim( (string) $q->get_param( 'website' ) ) !== '' ) {
							return new WP_REST_Response( [ 'ok' => true ], 200 ); // the hidden trap field: look like it worked
						}
						if ( ! cic_rate_ok( 'rev_signup', 5, HOUR_IN_SECONDS ) ) {
							return new WP_Error( 'cic_rate', 'Too many sign-ups from this connection. Please try again later.', [ 'status' => 429 ] );
						}
						// the robot check (once its keys are set), the same as the advising and inquiry forms
						if ( function_exists( 'cic_turnstile_check' ) && is_wp_error( $ts = cic_turnstile_check( $q ) ) ) {
							return $ts;
						}
					}
					if ( ! cic_rev_signup_open( $row ) ) {
						return new WP_Error( 'cic_rev_closed', 'Reviewer sign-up has closed for this event.', [ 'status' => 400 ] );
					}
					$in = [
						'name'   => $q->get_param( 'name' ),
						'email'  => $q->get_param( 'email' ),
						'org'    => $q->get_param( 'org' ),
						'title'  => $q->get_param( 'title' ),
						'bio'    => $q->get_param( 'bio' ),
						'areas'  => $q->get_param( 'areas' ),
						'public' => $q->get_param( 'public' ),
						'mode'   => $q->get_param( 'mode' ),
					];
					if ( $uid ) {
						$u           = get_userdata( $uid );
						$in['email'] = $u->user_email; // signed in: always the account's own address
						if ( trim( (string) $in['name'] ) === '' ) {
							$in['name'] = $u->display_name;
						}
					}
					[ $clean, $errors ] = cic_rev_reviewer_clean( $in, cic_rev_areas(), cic_rev_format( $row ) );
					if ( $errors ) {
						return cic_bad( 'Check the highlighted fields.', $errors );
					}
					$id = cic_rev_signup( $row['id'], $clean, $uid );
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					if ( ! $uid && function_exists( 'cic_email_queue' ) && cic_send_cap( $clean['email'], 'rev', 3, 100 ) ) { // capped so the form can't be used to fill someone's inbox
						$when = wp_date( 'D, M j', (int) $row['start_ts'], cic_ev_tz() ) . ' · ' . cic_rev_time( $row );
						cic_email_queue(
							'rev_reviewer_received',
							$clean['email'],
							[
								'first'       => strtok( $clean['name'], ' ' ),
								'event'       => $row['title'] . ' · ' . $when . ( $row['loc'] ? ' · ' . $row['loc'] : '' ),
								'event_title' => $row['title'],
								'event_when'  => $when,
								'event_url'   => cic_rev_url( $row ),
							]
						);
					}
					$mine = $uid ? cic_rev_mine( $row['id'], $uid ) : null;
					return new WP_REST_Response(
						[
							'ok'     => true,
							'status' => $mine ? $mine['status'] : 'pending',
							'mine'   => $mine,
						],
						201
					);
				},
			]
		);
	}
);
