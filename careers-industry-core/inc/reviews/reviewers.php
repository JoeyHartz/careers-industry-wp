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
	$saved = array_values( array_filter( array_map( 'strval', (array) get_option( 'cic_rev_areas', [] ) ), fn( $a ) => trim( $a ) !== '' ) );
	return $saved ?: cic_rev_areas_default();
}

/** The Expertise Areas a site starts with (Portfolio reviews › Expertise Areas changes them). */
function cic_rev_areas_default() {
	return [ 'Industrial Design', 'Graphic Design', 'UI/UX', 'Branding', 'Packaging', 'Illustration', 'Motion', 'Service Design', 'Marketing', 'Internship-ready', 'Job-ready', 'Grad school' ];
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

/* ---------- Who a Reviewer is ---------- */

/**
 * PURE. The SQL that finds a person's Reviewer sign-ups (table alias $a): by their account, or by their email (a sign-up made
 * without an account). Either part is left out when it's empty, so an account alone never matches sign-ups without one.
 * Returns [ clause, args ] for $wpdb->prepare().
 */
function cic_rev_person_where( int $uid, string $email, string $a = 'r' ): array {
	$parts = [];
	$args  = [];
	$email = strtolower( trim( $email ) );
	if ( $uid > 0 ) {
		$parts[] = $a . '.user_id = %d';
		$args[]  = $uid;
	}
	if ( '' !== $email ) {
		$parts[] = $a . '.email = %s';
		$args[]  = $email;
	}
	return $parts ? [ '( ' . implode( ' OR ', $parts ) . ' )', $args ] : [ '0 = 1', [] ];
}

/** A person's Reviewer sign-ups (by account or email), at one event or all, oldest first. */
function cic_rev_signups_of( int $uid, string $email, string $event_id = '' ): array {
	global $wpdb;
	[ $who, $args ] = cic_rev_person_where( $uid, $email );
	$t              = cic_rev_tables()['reviewers'];
	$sql            = "SELECT * FROM $t r WHERE $who" . ( '' !== $event_id ? ' AND r.event_id = %s' : '' ) . ' ORDER BY r.id';
	if ( '' !== $event_id ) {
		$args[] = $event_id;
	}
	return $args ? (array) $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ) : []; // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- the plugin's own table; the clause is fixed text
}

/** PURE. Whether $token is a sign-up's private link (no-account Reviewers prove who they are with it). */
function cic_rev_token_ok( array $r, string $token ): bool {
	return '' !== (string) $r['token'] && '' !== $token && hash_equals( (string) $r['token'], $token );
}

/**
 * PURE. Whether a sign-up's private link still works at $now (S3): the sign-up has no account (claiming it blanks the
 * token), is pending or approved, and its Review Event ended ($ends) no more than CIC_REV_PORTFOLIO_DAYS days ago, the
 * window in which a booked Reviewer can still open a shared portfolio.
 */
function cic_rev_token_live( array $r, int $ends, int $now ): bool {
	return 0 === (int) $r['user_id'] && in_array( (string) $r['status'], [ 'pending', 'approved' ], true ) && $now <= $ends + CIC_REV_PORTFOLIO_DAYS * DAY_IN_SECONDS;
}

/** When a Review Event ends, for its Reviewers' private links: its end, or the end of its last Slot when that is later. */
function cic_rev_token_ends( array $row ): int {
	$slots = cic_rev_event_slots( $row );
	return max( cic_rev_timing( $row, time() )['ends'], $slots ? cic_rev_session_end( $row, (int) end( $slots ) ) : 0 );
}

/** PURE. Who is acting on a Review Session: its student, else staff, else its Reviewer (by account or token). */
function cic_rev_actor( array $s, int $uid, bool $staff ): string {
	if ( $uid > 0 && (int) $s['student_id'] === $uid ) {
		return 'student';
	}
	return $uid > 0 && $staff ? 'staff' : 'reviewer';
}

/** Whether someone may act on a Review Session: its student, its Reviewer (by account or token), or staff. */
function cic_rev_session_can( int $sid, int $uid, string $token ): bool {
	$s = cic_rev_session( $sid );
	return $s && ( ( $uid > 0 && (int) $s['student_id'] === $uid ) || cic_rev_reviewer_can( (int) $s['reviewer_id'], $uid, $token ) );
}

/** A Reviewer without an account agrees to the student information terms (their token is the proof); logged. */
function cic_rev_agree_terms( int $rid ): void {
	global $wpdb;
	$wpdb->update( cic_rev_tables()['reviewers'], [ 'terms' => CIC_STUDENT_TERMS_VERSION ], [ 'id' => $rid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	cic_log( 'student_terms', 0, 'Reviewer #' . $rid . ' (no account) agreed, version ' . CIC_STUDENT_TERMS_VERSION, 0 );
}

/** What a sign-up with an address already signed up for the Review Event is told, whatever that sign-up's status (S17). */
const CIC_REV_DUPE = 'That email address can’t sign up again for this event. If you signed up before, use the link in your email, or contact Industry Relations.';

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
 * Returns the new Reviewer's ID, or a WP_Error (cic_rev_dupe when that email already signed up for this event; cic_rev_busy
 * when the event stayed busy). The event is read and the Reviewer written under the event's lock, so a change that
 * removes or empties the event (an Event's booking turned off) cannot land between the two; the caller emails after.
 */
function cic_rev_signup( $event_id, array $clean, $uid ) {
	$id = cic_rev_with_event(
		(string) $event_id,
		function () use ( $event_id, $clean, $uid ) {
			global $wpdb;
			$row = cic_rev_event( $event_id );
			if ( ! $row || $row['id'] !== $event_id ) {
				return new WP_Error( 'cic_rev_none', 'No such review event.', [ 'status' => 404 ] );
			}
			$t = cic_rev_tables()['reviewers'];
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
			$dupe = $wpdb->get_row( $wpdb->prepare( "SELECT id, status FROM $t WHERE event_id = %s AND email = %s", $event_id, $clean['email'] ), ARRAY_A );
			if ( $dupe ) {
				// a withdrawn Reviewer keeps their row (one per event and email): only staff can bring them back. One answer for
				// every row (S17), so the form never says whether an address signed up, or withdrew
				return new WP_Error( 'cic_rev_dupe', CIC_REV_DUPE, [ 'status' => 400 ] );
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
			return (int) $wpdb->insert_id;
		},
		[ 'busy' => 'A lot of people are signing up right now. Please try again in a moment.' ]
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	do_action( 'cic_rev_reviewer_added', $id, $event_id );
	return $id;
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

/** What a signed-in viewer is shown of a Reviewer (the card). $booked: their booked Slot starts, when already read (cic_rev_booked_at()). */
function cic_rev_card( array $r, ?array $booked = null ) {
	return [
		'id'    => (int) $r['id'],
		'name'  => $r['name'],
		'title' => $r['title'],
		'org'   => $r['org'],
		'bio'   => $r['bio'],
		'areas' => array_values( (array) json_decode( (string) $r['areas'], true ) ),
		'mode'  => $r['mode'],
		'room'  => (int) $r['room'],
		'open'  => count( cic_rev_open( $r, $booked ) ),
	];
}

/** The Slots a Reviewer offers that no student has booked (Slot starts). $booked: their booked Slot starts, when already read. */
function cic_rev_open( array $r, ?array $booked = null ) {
	$offered = cic_rev_offered( $r );
	return array_values( array_diff( $offered, $booked ?? cic_rev_booked( (int) $r['id'] ) ) );
}

/** The Slot starts a Reviewer offers (Availability), sorted. */
function cic_rev_offered( array $r ) {
	$s = array_values( array_unique( array_map( 'intval', (array) json_decode( (string) $r['slots'], true ) ) ) );
	sort( $s );
	return $s;
}

/** How many times are open at a Review Event: the approved Reviewers' offered Slots that aren't booked (two queries, P4). */
function cic_rev_event_open( $event_id ) {
	$n  = 0;
	$by = cic_rev_booked_at( (string) $event_id );
	foreach ( cic_rev_approved( $event_id ) as $r ) {
		$n += count( cic_rev_open( $r, $by[ (int) $r['id'] ] ?? [] ) );
	}
	return $n;
}

/** How many times Reviewers offer at a Review Event in all (booked or not): 0 means nothing has been offered yet. */
function cic_rev_event_offered( $event_id ) {
	$n = 0;
	foreach ( cic_rev_approved( $event_id ) as $r ) {
		$n += count( cic_rev_offered( $r ) );
	}
	return $n;
}

/** The booked Slot starts of every Reviewer at a Review Event, in one query: Reviewer ID => Slot starts (P4). */
function cic_rev_booked_at( string $event_id ): array {
	global $wpdb;
	$t   = cic_rev_tables()['sessions'];
	$out = [];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT reviewer_id, slot_ts FROM $t WHERE event_id = %s AND status = 'booked'", $event_id ), ARRAY_A ) as $x ) {
		$out[ (int) $x['reviewer_id'] ][] = (int) $x['slot_ts'];
	}
	return $out;
}

/** The Slot starts of a Reviewer that are booked (read straight from the Review Sessions). */
function cic_rev_booked( $reviewer_id ) {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT slot_ts FROM $t WHERE reviewer_id = %d AND status = 'booked'", $reviewer_id ) ) );
}

/** The Slot starts of a Review Event, from its settings (length and gap). */
function cic_rev_event_slots( array $row ) {
	return cic_rev_slots( (int) $row['start_ts'], (int) $row['end_ts'], (bool) $row['allday'], max( 1, (int) $row['settings']['len'] ), max( 0, (int) $row['settings']['gap'] ), cic_ev_tz() );
}

/** The viewer's own sign-up at an event (by account, or by the account's email once it is verified), or null. */
function cic_rev_mine( $event_id, $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return null;
	}
	$r = cic_rev_signups_of( (int) $uid, cic_email_verified( $u ) ? (string) $u->user_email : '', (string) $event_id )[0] ?? null; // an unverified email learns nothing (S17)
	if ( ! $r ) {
		return null;
	}
	cic_rev_claim( $r, $uid );
	return cic_rev_manage_view( $r, (int) $r['user_id'] === (int) $uid );
}

/**
 * A sign-up made without an account belongs to the person whose account has the same email, once that account's email
 * is verified: link it (set user_id) so they can manage it. An unverified email gains nothing. Updates $r. Returns whether linked.
 */
function cic_rev_claim( array &$r, $uid ) {
	global $wpdb;
	$u = $uid > 0 ? get_userdata( $uid ) : null;
	if ( ! $u || (int) $r['user_id'] > 0 || strtolower( $u->user_email ) !== strtolower( $r['email'] ) || ! cic_email_verified( $u ) ) {
		return false;
	}
	$t = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
	$wpdb->update(
		$t,
		[
			'user_id' => (int) $uid,
			'token'   => '', // S3: from now on the account is how they manage it; the private link stops working
		],
		[
			'id'      => (int) $r['id'],
			'user_id' => 0,
		]
	);
	$r['user_id'] = (int) $uid;
	$r['token']   = '';
	return true;
}

/**
 * A Reviewer's own view of their sign-up. With $manage, it adds what they need to choose their times: the event's Slots
 * (labelled in the site's time zone, not the browser's), the ones they offer, which are booked, and how many other dates
 * of the series they could copy to.
 */
function cic_rev_manage_view( array $r, $manage = true ) {
	$v   = cic_rev_card( $r ) + [
		'email'  => $r['email'],
		'status' => $r['status'],
		'public' => (bool) $r['public'],
	];
	$row = cic_rev_event( $r['event_id'] );
	if ( ! $manage || ! $row ) {
		return $v;
	}
	$offered = cic_rev_offered( $r );
	$booked  = cic_rev_booked( (int) $r['id'] );
	$tz      = cic_ev_tz();
	$grid    = [];
	foreach ( cic_rev_event_slots( $row ) as $ts ) {
		$grid[] = [
			'ts'     => $ts,
			'label'  => wp_date( 'g:i a', $ts, $tz ),
			'booked' => in_array( $ts, $booked, true ),
		];
	}
	return $v + [
		'slots'    => $offered,
		'grid'     => $grid,
		'copies'   => count( cic_rev_series_targets( $r ) ),
		'event'    => $row['id'],
		'sessions' => cic_rev_reviewer_sessions( $r ),
		'terms'    => 0 === (int) $r['user_id'] && function_exists( 'cic_student_terms_html' ) ? [
			'agreed' => cic_rev_terms_ok( $r ),
			'html'   => cic_rev_terms_ok( $r ) ? '' : cic_student_terms_html(),
		] : null,
	];
}

/** An event's name, time and place as the Reviewer emails show them. */
function cic_rev_event_mail( array $row ) {
	$when = wp_date( 'D, M j', (int) $row['start_ts'], cic_ev_tz() ) . ' · ' . cic_rev_time( $row );
	return [
		'event'       => $row['title'] . ' · ' . $when . ( $row['loc'] ? ' · ' . $row['loc'] : '' ),
		'event_title' => $row['title'],
		'event_when'  => $when,
		'event_url'   => cic_rev_url( $row ),
	];
}

/** Whether a Reviewer may change a sign-up: the owner (by account), whoever holds its token while it is live (cic_rev_token_live()), or staff. */
function cic_rev_reviewer_can( $reviewer_id, $uid, $token ) {
	$r = cic_rev_reviewer( (int) $reviewer_id );
	if ( ! $r ) {
		return false;
	}
	if ( $uid > 0 && ( user_can( $uid, 'manage_options' ) || (int) $r['user_id'] === (int) $uid || cic_rev_claim( $r, $uid ) ) ) {
		return true;
	}
	$row = cic_rev_event( $r['event_id'] );
	return $row && cic_rev_token_ok( $r, (string) $token ) && cic_rev_token_live( $r, cic_rev_token_ends( $row ), time() );
}

/** A Reviewer's own link to choose times: the event's page, and for no-account Reviewers the signed parameters. */
function cic_rev_manage_link( array $r, array $row ) {
	$url = cic_rev_url( $row );
	return '' === (string) $r['token'] ? $url : add_query_arg(
		[
			'r' => (int) $r['id'],
			't' => $r['token'],
		],
		$url
	);
}

/**
 * Staff's decision on a sign-up: 'approved', 'declined' or 'pending'. The status is read again and written under the
 * event's lock (Q15), so a booking can't land between the check and the write: a Reviewer with a booked review still to
 * come isn't declined (cic_rev_booked). A change to approved or declined emails the Reviewer, after the lock. Returns
 * true, or a WP_Error.
 */
function cic_rev_set_status( $reviewer_id, $status ) {
	$r = cic_rev_reviewer( (int) $reviewer_id );
	if ( ! $r || ! in_array( $status, [ 'approved', 'declined', 'pending' ], true ) ) {
		return new WP_Error( 'cic_rev_none', 'No such sign-up.', [ 'status' => 404 ] );
	}
	$event_id = (string) $r['event_id'];
	$r        = cic_rev_with_event(
		$event_id,
		function () use ( $reviewer_id, $status, $event_id ) {
			global $wpdb;
			$r = cic_rev_reviewer( (int) $reviewer_id );
			if ( ! $r || $r['event_id'] !== $event_id ) {
				return new WP_Error( 'cic_rev_none', 'No such sign-up.', [ 'status' => 404 ] );
			}
			if ( $r['status'] === $status ) {
				return null; // nothing to change, nobody to tell
			}
			if ( 'declined' === $status && cic_rev_reviewer_upcoming( (int) $r['id'] ) > 0 ) {
				return new WP_Error( 'cic_rev_booked', $r['name'] . ' has reviews booked. Cancel them first, then decline.', [ 'status' => 409 ] );
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				cic_rev_tables()['reviewers'],
				[
					'status'  => $status,
					'updated' => current_time( 'mysql', true ),
				],
				[ 'id' => (int) $r['id'] ]
			);
			return $r;
		}
	);
	if ( null === $r ) {
		return true;
	}
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$row = cic_rev_event( $r['event_id'] );
	if ( $row && in_array( $status, [ 'approved', 'declined' ], true ) && function_exists( 'cic_email_queue' ) ) {
		cic_email_queue(
			'approved' === $status ? 'rev_reviewer_approved' : 'rev_reviewer_declined',
			$r['email'],
			[
				'first'       => strtok( $r['name'], ' ' ),
				'manage_link' => cic_rev_manage_link( $r, $row ),
			] + cic_rev_event_mail( $row )
		);
	}
	do_action( 'cic_rev_reviewer_status', (int) $r['id'], $status );
	return true;
}

/**
 * A Reviewer withdraws from a Review Event (themselves, by account or by the token of a sign-up without an account, or
 * staff). This checks who is asking; the Session Change withdraws them (so no one can book them), cancels every upcoming
 * booked Review Session (each student is told and can rebook) and tells staff once. Returns true, or a WP_Error.
 */
function cic_rev_withdraw( int $reviewer_id, int $actor_uid, string $token ) {
	$r = cic_rev_reviewer( $reviewer_id );
	if ( ! $r || ! cic_rev_reviewer_can( $reviewer_id, $actor_uid, $token ) ) {
		return new WP_Error( 'cic_rev_forbidden', 'This link doesn’t work.', [ 'status' => $actor_uid ? 403 : 401 ] );
	}
	$ok = cic_rev_change( 'reviewer_withdrew', [ 'reviewer' => $reviewer_id ] );
	return is_wp_error( $ok ) ? $ok : true;
}

/**
 * Save the times a Reviewer offers, under the event's lock (so a booking can't land between the check and the write). Only
 * Slots of the event are kept. A Slot a student has booked can't be removed: that refuses with cic_rev_booked, and
 * data.slots lists the booked starts being removed. New Availability tells the waitlist after the lock is let go.
 */
function cic_rev_set_slots( $reviewer_id, array $slots ) {
	global $wpdb;
	$r = cic_rev_reviewer( (int) $reviewer_id );
	if ( ! $r || ! cic_rev_event( $r['event_id'] ) ) {
		return new WP_Error( 'cic_rev_none', 'No such sign-up.', [ 'status' => 404 ] );
	}
	$event_id = (string) $r['event_id'];
	$ok       = cic_rev_with_event(
		$event_id,
		function () use ( $wpdb, $reviewer_id, $slots, $event_id ) {
			$r   = cic_rev_reviewer( (int) $reviewer_id ); // read again under the lock: either may have gone while this waited (Q16)
			$row = $r && $r['event_id'] === $event_id ? cic_rev_event( $event_id ) : null;
			if ( ! $row || $row['id'] !== $event_id ) {
				return new WP_Error( 'cic_rev_none', 'No such sign-up.', [ 'status' => 404 ] );
			}
			$keep    = array_values( array_intersect( cic_rev_event_slots( $row ), array_map( 'intval', $slots ) ) );
			$removed = array_values( array_diff( array_intersect( cic_rev_booked( (int) $r['id'] ), cic_rev_offered( $r ) ), $keep ) );
			if ( $removed ) {
				return new WP_Error(
					'cic_rev_booked',
					'A student has already booked ' . ( count( $removed ) > 1 ? 'some of those times' : 'one of those times' ) . '. Keep ' . ( count( $removed ) > 1 ? 'them' : 'it' ) . ' ticked, or ask Industry Relations to move the session.',
					[
						'status' => 409,
						'slots'  => $removed,
					]
				);
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				cic_rev_tables()['reviewers'],
				[
					'slots'   => wp_json_encode( $keep ),
					'updated' => current_time( 'mysql', true ),
				],
				[ 'id' => (int) $r['id'] ]
			);
			return (bool) array_diff( $keep, cic_rev_offered( $r ) ); // whether it offers a new time
		}
	);
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	if ( $ok ) { // after the lock (P14): new Availability, so people waiting for a time are told (cic_rev_slot_opened)
		do_action( 'cic_rev_slots_added', $event_id, (int) $reviewer_id );
	}
	return true;
}

/**
 * Change a sign-up's profile (any of name, org, title, bio, areas, public, mode). The email can't change. A new Reviewer
 * Mode, and the Reviewer Room that comes with it, is a Session Change (reviewer_room_changed, Q6), as staff's is: their
 * booked students get an updated invite, and the room is chosen under the event's lock.
 */
function cic_rev_set_profile( $reviewer_id, array $in ) {
	global $wpdb;
	$r   = cic_rev_reviewer( (int) $reviewer_id );
	$row = $r ? cic_rev_event( $r['event_id'] ) : null;
	if ( ! $r || ! $row ) {
		return new WP_Error( 'cic_rev_none', 'No such sign-up.', [ 'status' => 404 ] );
	}
	$now   = [
		'name'   => $r['name'],
		'email'  => $r['email'],
		'org'    => $r['org'],
		'title'  => $r['title'],
		'bio'    => $r['bio'],
		'areas'  => json_decode( (string) $r['areas'], true ),
		'public' => (bool) $r['public'],
		'mode'   => $r['mode'],
	];
	$areas = cic_rev_areas();
	if ( ! array_key_exists( 'areas', $in ) ) { // areas not sent are kept as saved, even ones no longer on the list
		$areas = array_merge( $areas, array_diff( array_map( 'strval', (array) $now['areas'] ), $areas ) );
	}
	[ $clean, $errors ] = cic_rev_reviewer_clean( array_intersect_key( $in, $now ) + $now, $areas, cic_rev_format( $row ) );
	if ( $errors ) {
		return cic_bad( 'Check the highlighted fields.', $errors );
	}
	$t = cic_rev_tables()['reviewers'];
	// the profile first, so the invites a change of mode sends carry the new name
	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$t,
		[
			'name'    => $clean['name'],
			'org'     => $clean['org'],
			'title'   => $clean['title'],
			'bio'     => $clean['bio'],
			'areas'   => wp_json_encode( $clean['areas'] ),
			'public'  => $clean['public'] ? 1 : 0,
			'updated' => current_time( 'mysql', true ),
		],
		[ 'id' => (int) $r['id'] ]
	);
	if ( $clean['mode'] !== $r['mode'] || ( 'zoom' === $clean['mode'] ) !== ( (int) $r['room'] > 0 ) ) {
		$ok = cic_rev_change(
			'reviewer_room_changed',
			[
				'reviewer' => (int) $r['id'],
				'set'      => 'zoom' === $clean['mode'] ? [ 'mode' => 'zoom' ] : [
					'mode' => $clean['mode'],
					'room' => 0,
				],
			]
		);
		if ( is_wp_error( $ok ) ) { // the details above are saved: say so, so the person isn't told the whole save failed
			return new WP_Error( $ok->get_error_code(), 'Your details were saved, but whether you’ll be in the room or on Zoom wasn’t changed. ' . $ok->get_error_message(), $ok->get_error_data() );
		}
	}
	return true;
}

/**
 * PURE. Which Review Events are the other dates of $self, among $rows (each: id, uid, status, start_ts, and for an Event's
 * Review Event `event`: its Event's series, post status, cancelled and booking; null when that Event is gone), still to
 * come at $now. For an Event's Review Event they are the Review Events of the other Events in its Series that are
 * Published, not Cancelled, have booking on and are active and upcoming; an Event in no Series has none. For any other
 * row (the Expo's) they are the other active, upcoming rows with the same uid, as when repeats came from the old
 * calendar. Returns their IDs, earliest first.
 *
 * @return string[]
 */
function cic_rev_other_dates_pick( array $self, array $rows, int $now ): array {
	$mine   = cic_event_rev_event_id( (string) ( $self['uid'] ?? '' ) );
	$series = $mine > 0 ? (string) ( $self['event']['series'] ?? '' ) : '';
	$uid    = strtolower( trim( (string) ( $self['uid'] ?? '' ) ) );
	if ( ( $mine > 0 && '' === $series ) || ( $mine <= 0 && '' === $uid ) ) {
		return [];
	}
	$keep = [];
	foreach ( $rows as $r ) {
		if ( (string) $r['id'] === (string) $self['id'] || 'active' !== (string) $r['status'] || (int) $r['start_ts'] <= $now ) {
			continue;
		}
		$theirs = cic_event_rev_event_id( (string) $r['uid'] );
		if ( $mine > 0 ) {
			$ev = $r['event'] ?? null;
			$ok = $theirs > 0 && $theirs !== $mine && is_array( $ev ) && (string) $ev['series'] === $series && 'publish' === (string) $ev['status'] && empty( $ev['cancelled'] ) && ! empty( $ev['booking'] );
		} else {
			$ok = $theirs <= 0 && strtolower( trim( (string) $r['uid'] ) ) === $uid;
		}
		if ( $ok ) {
			$keep[] = $r;
		}
	}
	usort( $keep, fn( $a, $b ) => [ (int) $a['start_ts'], (string) $a['id'] ] <=> [ (int) $b['start_ts'], (string) $b['id'] ] );
	return array_map( fn( $r ) => (string) $r['id'], $keep );
}

/** What cic_rev_other_dates_pick() needs to know of an Event: its Series, post status, whether it is Cancelled, booking. */
function cic_rev_other_dates_event( WP_Post $post ): array {
	$facts = cic_event_facts( (int) $post->ID );
	return [
		'series'    => $facts['series'],
		'status'    => (string) $post->post_status,
		'cancelled' => $facts['cancelled'] > 0,
		'booking'   => $facts['booking'],
	];
}

/**
 * The other dates of a Review Event (cic_rev_other_dates_pick()), as rows: for an Event's, the Review Events of the other
 * Events in its Series (cic_event_series_members()); for any other, the rows with the same uid.
 *
 * @return array[]
 */
function cic_rev_other_dates( array $row ): array {
	global $wpdb;
	$self = $row;
	$rows = [];
	$eid  = cic_event_rev_event_id( (string) $row['uid'] );
	if ( $eid > 0 ) {
		$post = get_post( $eid );
		if ( ! $post || 'ci_event' !== $post->post_type ) {
			return [];
		}
		$self['event'] = cic_rev_other_dates_event( $post );
		foreach ( cic_event_series_members( $self['event']['series'], $eid ) as $p ) {
			$x = cic_event_rev( (int) $p->ID );
			if ( $x ) {
				$rows[] = $x + [ 'event' => cic_rev_other_dates_event( $p ) ];
			}
		}
	} elseif ( '' !== trim( (string) $row['uid'] ) ) {
		$e = cic_rev_tables()['events'];
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $e WHERE LOWER(TRIM(uid)) = %s AND id <> %s", strtolower( trim( (string) $row['uid'] ) ), $row['id'] ) ) as $id ) {
			$x = cic_rev_event( $id );
			if ( $x ) {
				$rows[] = $x;
			}
		}
	}
	$by = array_column( $rows, null, 'id' );
	return array_values( array_map( fn( $id ) => $by[ $id ], cic_rev_other_dates_pick( $self, $rows, time() ) ) );
}

/** The other dates (cic_rev_other_dates()) a Reviewer could join: open to the public, open for sign-up, and not joined yet. */
function cic_rev_series_targets( array $r ) {
	global $wpdb;
	$row = cic_rev_event( $r['event_id'] );
	if ( ! $row ) {
		return [];
	}
	$t   = cic_rev_tables()['reviewers'];
	$out = [];
	foreach ( cic_rev_other_dates( $row ) as $ev ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		$joined = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM $t WHERE event_id = %s AND email = %s", $ev['id'], $r['email'] ) );
		if ( ! $joined && cic_event_rev_live( $ev ) && cic_rev_timing( $ev, time() )['signup_open'] ) {
			$out[] = $ev;
		}
	}
	return $out;
}

/**
 * Sign the same person up for every other date (cic_rev_series_targets()) they haven't joined: the same profile, through
 * the sign-up (cic_rev_signup()), and the same local times wherever that date has a Slot at that time, through the
 * Slot saving (cic_rev_set_slots()); each takes that date's own lock. A date that stopped being open to the public is
 * left alone. Returns the new Reviewer IDs.
 */
function cic_rev_copy_slots( $reviewer_id ) {
	$r = cic_rev_reviewer( (int) $reviewer_id );
	if ( ! $r ) {
		return [];
	}
	$tz    = cic_ev_tz();
	$clock = fn( $ts ) => wp_date( 'H:i', $ts, $tz );
	$times = array_map( $clock, cic_rev_offered( $r ) );
	$new   = [];
	foreach ( cic_rev_series_targets( $r ) as $ev ) {
		[ $clean, $errors ] = cic_rev_reviewer_clean(
			[
				'name'   => $r['name'],
				'email'  => $r['email'],
				'org'    => $r['org'],
				'title'  => $r['title'],
				'bio'    => $r['bio'],
				'areas'  => json_decode( (string) $r['areas'], true ),
				'public' => (bool) $r['public'],
				'mode'   => $r['mode'],
			],
			cic_rev_areas(),
			cic_rev_format( $ev )
		);
		if ( $errors || ! cic_event_rev_live( $ev ) ) {
			continue;
		}
		$id = cic_rev_signup( $ev['id'], $clean, (int) $r['user_id'] );
		if ( is_wp_error( $id ) ) {
			continue;
		}
		$slots = array_values( array_filter( cic_rev_event_slots( $ev ), fn( $ts ) => in_array( $clock( $ts ), $times, true ) ) );
		if ( $slots ) {
			cic_rev_set_slots( $id, $slots ); // only that date's own Slots are kept; new Availability tells people waiting
		}
		if ( 'approved' === $r['status'] && empty( $ev['settings']['approve_all'] ) ) {
			cic_rev_set_status( $id, 'approved' ); // staff already approved this person; no-account Reviewers get their own link for the date
		}
		$new[] = $id;
	}
	return $new;
}

/** The sign-ups a person has made, with their account or its email once verified, as the account's Portfolio reviews tab lists them. */
function cic_rev_reviewing( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return [];
	}
	$rows  = cic_rev_signups_of( (int) $uid, cic_email_verified( $u ) ? (string) $u->user_email : '' ); // an unverified email learns nothing (S17)
	$start = [];
	foreach ( $rows as $x ) {
		$ev                      = cic_rev_event( $x['event_id'] );
		$start[ (int) $x['id'] ] = $ev ? (int) $ev['start_ts'] : 0;
	}
	usort( $rows, fn( $a, $b ) => $start[ (int) $a['id'] ] <=> $start[ (int) $b['id'] ] ); // soonest event first
	$out = [];
	foreach ( $rows as $x ) {
		$ev = cic_rev_event( $x['event_id'] );
		if ( ! $ev ) {
			continue;
		}
		$full = cic_rev_reviewer( (int) $x['id'] );
		if ( $full ) {
			cic_rev_claim( $full, $uid ); // a sign-up made with the account's verified email becomes theirs, so its bookings open for them
			$full = cic_rev_reviewer( (int) $x['id'] );
		}
		$out[] = [
			'id'       => (int) $x['id'],
			'sessions' => $full && (int) $full['user_id'] === (int) $uid ? cic_rev_reviewer_sessions( $full ) : [],
			'title'    => $ev['title'],
			'when'     => wp_date( 'D, M j', (int) $ev['start_ts'], cic_ev_tz() ) . ' · ' . cic_rev_time( $ev ),
			'url'      => cic_rev_url( $ev ),
			'status'   => $x['status'],
			'times'    => count( (array) json_decode( (string) $x['slots'], true ) ),
			'past'     => cic_rev_timing( $ev, time() )['past'],
			'event'    => $ev['status'],
		];
	}
	return $out;
}

/**
 * What only a signed-in person gets with an event: the approved Reviewers they may see (staff and approved students see
 * all; others see those who chose to be listed) and their own sign-up. An approved student also gets their own Review
 * Sessions here (`sessions`), whether booking is open (`book`) and, on each Reviewer, the times they could book (`times`).
 * $areas is the Expertise Areas the student filtered by: the Reviewers come best match first (cic_rev_rank). Never put
 * this in HTML that could be cached.
 */
function cic_rev_viewer_data( array $row, $uid, array $areas = [] ) {
	$student  = cic_rev_is_student( $uid );
	$sees_all = user_can( $uid, 'manage_options' ) || $student;
	$booking  = cic_rev_is_bookable( $row, time() );
	$list     = [];
	$by       = cic_rev_booked_at( (string) $row['id'] ); // the approved Reviewers and their bookings are read once (P4)
	$open     = 0;
	$offered  = 0;
	foreach ( cic_rev_approved( $row['id'] ) as $r ) {
		$booked   = $by[ (int) $r['id'] ] ?? [];
		$open    += count( cic_rev_open( $r, $booked ) );
		$offered += count( cic_rev_offered( $r ) );
		if ( ! $sees_all && ! $r['public'] ) {
			continue;
		}
		$card = cic_rev_card( $r, $booked );
		if ( $student ) {
			$card['times'] = $booking ? array_map(
				fn( $ts ) => [
					'ts'    => $ts,
					'label' => wp_date( 'g:i a', $ts, cic_ev_tz() ),
				],
				cic_rev_open( $r, $booked )
			) : [];
		}
		$list[] = $card;
	}
	$out = [
		'reviewers' => cic_rev_rank( $list, $areas ),
		'mine'      => cic_rev_mine( $row['id'], $uid ),
	];
	if ( $student ) {
		$out['sessions'] = cic_rev_student_sessions( $uid, $row['id'] );
		$out['book']     = [
			'open'      => $booking,
			'portfolio' => cic_rev_has_portfolio_file( $uid ),
			'per'       => max( 1, (int) $row['settings']['per_student'] ),
			'full'      => $booking && 0 === $open && $offered > 0, // every offered time is taken
			'none'      => $booking && 0 === $offered, // no Reviewer has offered a time yet
			'waiting'   => cic_rev_wait_has( $row['id'], $uid ),
		];
	}
	return $out;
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
					if ( ! $row || $row['id'] !== $q['id'] || cic_rev_is_cancelled( $row ) || ! cic_rev_is_listed( $row ) ) { // B7: not while its Event isn't live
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
					if ( ! cic_rev_timing( $row, time() )['signup_open'] ) {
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
						cic_email_queue(
							'rev_reviewer_received',
							$clean['email'],
							[ 'first' => strtok( $clean['name'], ' ' ) ] + cic_rev_event_mail( $row )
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
