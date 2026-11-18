<?php
/**
 * Portfolio reviews: the staff screens (Administrators only). Events › Portfolio reviews lists the Review Events and opens
 * one: its alert, settings, Reviewers, and the Reviewers × Slots grid where staff add, move, cancel and check in sessions.
 * Settings › Expertise Areas edits the areas Reviewers pick from. Every action is a POST with its own nonce
 * (cic_rev_<action>), reports through cic_flash(), and goes back to the screen it came from.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- The Review Event settings form (pure) ---------- */

/**
 * Check the Review Event settings form. $cur is what the event has now (defaults included); keys the form doesn't show are
 * kept. Returns [ settings, errors ]; errors are keyed by field.
 *
 * @param array $in  The form: format, len, gap, per_student, book_days, close_hours, approve_all.
 * @param array $cur The event's settings now.
 * @return array
 */
function cic_rev_settings_clean( array $in, array $cur ): array {
	$errors = [];
	$clean  = $cur;
	$format = trim( (string) ( $in['format'] ?? '' ) );
	if ( in_array( $format, [ '', 'in-person', 'virtual', 'hybrid' ], true ) ) {
		$clean['format'] = $format;
	} else {
		$errors['format'] = 'Choose how the event is held: in person, virtual or hybrid.';
	}
	$ranges = [
		'len'         => [ 5, 180, 'Slot length must be a whole number of minutes, from 5 to 180.' ],
		'gap'         => [ 0, 120, 'The gap between Slots must be a whole number of minutes, from 0 to 120.' ],
		'per_student' => [ 1, 10, 'Reviews per student must be a whole number from 1 to 10.' ],
		'book_days'   => [ 0, 90, 'Booking opens a whole number of days before the event, from 0 to 90.' ],
		'close_hours' => [ 0, 168, 'Booking closes a whole number of hours before the event, from 0 to 168.' ],
	];
	foreach ( $ranges as $key => [ $min, $max, $msg ] ) {
		$v = trim( (string) ( $in[ $key ] ?? '' ) );
		if ( preg_match( '/^\d{1,4}$/', $v ) && (int) $v >= $min && (int) $v <= $max ) {
			$clean[ $key ] = (int) $v;
		} else {
			$errors[ $key ] = $msg;
		}
	}
	$clean['approve_all'] = ! empty( $in['approve_all'] );
	return [ $clean, $errors ];
}

/* ---------- Small helpers ---------- */

/** The staff screen's address: the list, or one Review Event. */
function cic_rev_admin_url( $event_id = '', array $args = [] ): string {
	return cic_admin_url( 'cic-events', 'reviews', ( $event_id ? [ 'ev' => $event_id ] : [] ) + $args );
}

/** The Review Event the address asks for (its ID), or ''. */
function cic_rev_get_ev(): string {
	return preg_replace( '/[^a-f0-9]/', '', strtolower( sanitize_text_field( wp_unslash( $_GET['ev'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which screen to show
}

/** A time of day in the site's time zone: "5:20 pm". */
function cic_rev_clock( $ts ): string {
	return wp_date( 'g:i a', (int) $ts, cic_ev_tz() );
}

/** How far a time moved, in words: "30 minutes later". */
function cic_rev_delta_text( int $secs ): string {
	$s    = abs( $secs );
	$bits = [];
	foreach ( [
		[ intdiv( $s, 86400 ), 'day' ],
		[ intdiv( $s % 86400, 3600 ), 'hour' ],
		[ intdiv( $s % 3600, 60 ), 'minute' ],
	] as [ $n, $unit ] ) {
		if ( $n > 0 ) {
			$bits[] = $n . ' ' . $unit . ( 1 === $n ? '' : 's' );
		}
	}
	return ( $bits ? implode( ' ', $bits ) : 'no time' ) . ( $secs < 0 ? ' earlier' : ' later' );
}

/** The Event Format as staff read it. */
function cic_rev_format_label( $format ): string {
	return [
		'in-person' => 'In person',
		'virtual'   => 'Virtual',
		'hybrid'    => 'Hybrid',
	][ $format ] ?? 'In person';
}

/** A Reviewer's sign-up status as staff read it. */
function cic_rev_status_label( $status ): string {
	return [
		'pending'   => 'Waiting for approval',
		'approved'  => 'Approved',
		'declined'  => 'Declined',
		'withdrawn' => 'Withdrew',
	][ $status ] ?? ucfirst( (string) $status );
}

/** How many sessions are booked at a Review Event (all of them, or only those still to come). */
function cic_rev_booked_count( string $event_id, bool $upcoming = false ): int {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE event_id = %s AND status = 'booked' AND ( %d = 0 OR slot_ts > %d )", $event_id, $upcoming ? 1 : 0, time() ) );
}

/** A Review Event's Reviewers (every status), the ones waiting first. */
function cic_rev_reviewers_of( string $event_id ): array {
	global $wpdb;
	$t = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE event_id = %s ORDER BY FIELD( status, 'pending', 'approved', 'declined', 'withdrawn' ), name", $event_id ), ARRAY_A );
}

/** A Review Event's booked sessions, soonest first. */
function cic_rev_sessions_of( string $event_id ): array {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE event_id = %s AND status = 'booked' ORDER BY slot_ts, id", $event_id ), ARRAY_A );
}

/** What the list shows of one Review Event: Reviewers approved and waiting, sessions booked, Slots offered. */
function cic_rev_stats( array $row ): array {
	$out = [
		'approved' => 0,
		'pending'  => 0,
		'offered'  => 0,
		'booked'   => cic_rev_booked_count( $row['id'] ),
	];
	foreach ( cic_rev_reviewers_of( $row['id'] ) as $r ) {
		if ( 'approved' === $r['status'] ) {
			++$out['approved'];
			$out['offered'] += count( cic_rev_offered( $r ) );
		} elseif ( 'pending' === $r['status'] ) {
			++$out['pending'];
		}
	}
	return $out;
}

/** The start of a form that posts one staff action: its nonce, the action and the Review Event, and any hidden fields. */
function cic_rev_form( string $do, string $event_id, array $hidden = [], string $confirm = '', string $class = '' ) {
	echo '<form method="post" action="' . esc_url( cic_rev_admin_url( $event_id ) ) . '"' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ( '' !== $confirm ? ' onsubmit="' . esc_attr( 'return confirm(' . wp_json_encode( $confirm ) . ');' ) . '"' : '' ) . ' novalidate>';
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'cic_rev_' . $do ) ) . '">';
	echo '<input type="hidden" name="cic_rev_do" value="' . esc_attr( $do ) . '"><input type="hidden" name="ev" value="' . esc_attr( $event_id ) . '">';
	foreach ( $hidden as $k => $v ) {
		echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
	}
}

/* ---------- Check-in ---------- */

/** Check a booked student in (or undo it). Returns whether it changed. */
function cic_rev_checkin( int $sid, bool $in = true ): bool {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	if ( $in ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		$n = $wpdb->query( $wpdb->prepare( "UPDATE $t SET checked_in = %s WHERE id = %d AND status = 'booked' AND checked_in IS NULL", current_time( 'mysql', true ), $sid ) );
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		$n = $wpdb->query( $wpdb->prepare( "UPDATE $t SET checked_in = NULL WHERE id = %d AND status = 'booked' AND checked_in IS NOT NULL", $sid ) );
	}
	return (bool) $n;
}

/* ---------- Shifting a moved event, cancelling an event ---------- */

/** Why a moved Review Event can't be shifted ('' when it can). */
function cic_rev_shift_blocked( array $row ): string {
	if ( 'moved' !== $row['status'] || (int) $row['new_start'] <= 0 ) {
		return 'This Review Event isn’t waiting to be shifted.';
	}
	$new_id = cic_rev_id( $row['uid'], (int) $row['new_start'], cic_ev_tz() );
	if ( $new_id !== $row['id'] && cic_rev_event( $new_id ) ) {
		return 'Another Review Event is already on that date, so this one can’t move there. Cancel this one instead.';
	}
	return '';
}

/**
 * Apply a calendar move to a Review Event (cic_rev_sync does this by itself; staff's Shift button is for a move that couldn't
 * be applied then): move its start and end to the new ones, and shift every Reviewer's
 * offered Slots and every booked session by the same amount. Everyone with a booked session still to come gets the booking
 * email again with an updated invite (REQUEST, the same UID). If the event now falls on another day, its ID (its date) is
 * renewed everywhere, so the next calendar read matches it again. It holds the event's lock, like booking.
 */
function cic_rev_shift( string $event_id ): bool {
	global $wpdb;
	$row = cic_rev_event( $event_id );
	if ( ! $row || '' !== cic_rev_shift_blocked( $row ) ) {
		return false;
	}
	$lock = 'rev_book_' . $event_id;
	if ( ! cic_lock( $lock, 10 ) ) {
		return false; // busy: nothing was changed
	}
	$tell = [];
	try {
		$row = cic_rev_event( $event_id ); // from here on, only what the database says now
		if ( ! $row || '' !== cic_rev_shift_blocked( $row ) ) {
			return false;
		}
		$tz    = cic_ev_tz();
		$start = (int) $row['new_start'];
		$end   = (int) $row['new_end'];
		$delta = $start - (int) $row['start_ts'];
		$old   = cic_rev_event_slots( $row );
		$new   = cic_rev_event_slots(
			[
				'start_ts' => $start,
				'end_ts'   => $end,
			] + $row
		);
		$map   = [];
		foreach ( $old as $i => $ts ) {
			if ( isset( $new[ $i ] ) ) {
				$map[ $ts ] = $new[ $i ]; // the same Slot of the day, wherever the new one falls (a clock change in between included)
			}
		}
		$move   = fn( $ts ) => $map[ (int) $ts ] ?? (int) $ts + $delta;
		$day    = fn( $ts ) => wp_date( 'Y-m-d', (int) $ts, $tz );
		$ts_s   = cic_rev_tables()['sessions'];
		$booked = [];
		foreach ( cic_rev_sessions_of( $event_id ) as $s ) {
			$to = $move( $s['slot_ts'] );
			if ( $to === (int) $s['slot_ts'] ) {
				continue; // only the event's end moved: this session's time is the same, so nobody is told
			}
			$set = [ 'slot_ts' => $to ];
			if ( $day( $to ) !== $day( $s['slot_ts'] ) ) {
				$set['reminded'] = 0; // another day: the day-before reminder is still to come
			}
			$wpdb->update( $ts_s, $set, [ 'id' => (int) $s['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$booked[ (int) $s['reviewer_id'] ][] = $to;
			if ( $to > time() ) {
				$tell[ (int) $s['id'] ] = 'Your review has moved with the event: it is now at ' . cic_rev_slot_label( $to ) . ', not ' . cic_rev_slot_label( (int) $s['slot_ts'] ) . '.';
			}
		}
		foreach ( cic_rev_reviewers_of( $event_id ) as $r ) {
			$slots = array_map( $move, cic_rev_offered( $r ) );
			$keep  = array_values( array_filter( $slots, fn( $ts ) => in_array( $ts, $new, true ) || in_array( $ts, $booked[ (int) $r['id'] ] ?? [], true ) ) );
			$wpdb->update( cic_rev_tables()['reviewers'], [ 'slots' => wp_json_encode( $keep ) ], [ 'id' => (int) $r['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			cic_rev_tables()['events'],
			[
				'start_ts'  => $start,
				'end_ts'    => $end,
				'new_start' => 0,
				'new_end'   => 0,
				'status'    => 'active',
				'updated'   => current_time( 'mysql', true ),
			],
			[ 'id' => $event_id ]
		);
		$new_id = cic_rev_id( $row['uid'], $start, $tz );
		if ( $new_id !== $event_id ) { // a new date is a new ID (ADR 0001): everything that points at the event follows it
			foreach ( [
				'events'    => 'id',
				'reviewers' => 'event_id',
				'sessions'  => 'event_id',
				'waitlist'  => 'event_id',
			] as $table => $col ) {
				$wpdb->update( cic_rev_tables()[ $table ], [ $col => $new_id ], [ $col => $event_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
	} finally {
		cic_unlock( $lock );
	}
	foreach ( $tell as $sid => $what ) {
		cic_rev_notify_update( $sid, $what );
	}
	cic_log( 'rev_shift', 0, $row['title'] . ' shifted ' . cic_rev_delta_text( (int) $row['new_start'] - (int) $row['start_ts'] ) );
	cic_ev_site_bust();
	return true;
}

/**
 * Staff cancel a Review Event: its status becomes 'cancelled' (its page and public route go away), every session still to
 * come is cancelled ($by = 'staff'), and everyone it touched is emailed once (rev_event_cancelled): each booked student, and
 * each approved, waiting or booked Reviewer, and each student on the waitlist; a calendar cancellation goes with each session.
 */
function cic_rev_cancel_event( string $event_id ): bool {
	global $wpdb;
	$row = cic_rev_event( $event_id );
	if ( ! $row || 'cancelled' === $row['status'] ) {
		return true; // nothing left to cancel
	}
	$lock = 'rev_book_' . $event_id;
	if ( ! cic_lock( $lock, 10 ) ) {
		return false; // busy: nothing was changed
	}
	$by_student  = [];
	$by_reviewer = [];
	$waiting     = [];
	try {
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			cic_rev_tables()['events'],
			[
				'status'    => 'cancelled',
				'new_start' => 0,
				'new_end'   => 0,
				'updated'   => current_time( 'mysql', true ),
			],
			[ 'id' => $event_id ]
		);
		$tw = cic_rev_tables()['waitlist'];
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		$waiting = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $tw WHERE event_id = %s", $event_id ) ) );
		foreach ( cic_rev_sessions_of( $event_id ) as $s ) {
			if ( (int) $s['slot_ts'] <= time() ) {
				continue; // already started: it happened
			}
			cic_rev_mark_cancelled( (int) $s['id'], 'staff' ); // first: the cancellation's SEQUENCE is one higher than the last invite
			$c = cic_rev_mail_ctx( (int) $s['id'] );
			if ( $c ) {
				$by_student[ (int) $s['student_id'] ][]   = $c;
				$by_reviewer[ (int) $s['reviewer_id'] ][] = $c;
			}
		}
	} finally {
		cic_unlock( $lock );
	}
	cic_log( 'rev_event_cancelled', 0, $row['title'] . ' cancelled' );
	cic_ev_site_bust();
	if ( ! function_exists( 'cic_email_queue' ) ) {
		return true;
	}
	$when = wp_date( 'D, M j', (int) $row['start_ts'], cic_ev_tz() ) . ' · ' . cic_rev_time( $row );
	$mail = function ( $to, $name, array $contexts ) use ( $row, $when ) {
		if ( ! is_email( $to ) ) {
			return;
		}
		cic_email_queue(
			'rev_event_cancelled',
			$to,
			[
				'first'       => cic_rev_first( $name ),
				'event'       => $row['title'],
				'event_title' => $row['title'],
				'when'        => $when,
			],
			$contexts ? cic_rev_ical_many( $contexts, 'CANCEL' ) : []
		);
	};
	foreach ( $by_student as $contexts ) {
		$mail( $contexts[0]['stu']->user_email, $contexts[0]['stu']->display_name, $contexts );
	}
	$told = [];
	foreach ( cic_rev_reviewers_of( $event_id ) as $r ) {
		if ( ! in_array( $r['status'], [ 'approved', 'pending' ], true ) ) {
			continue;
		}
		$told[ (int) $r['id'] ] = true;
		$mail( cic_rev_reviewer_email( $r ), $r['name'], $by_reviewer[ (int) $r['id'] ] ?? [] );
	}
	foreach ( $waiting as $uid ) {
		$u = empty( $by_student[ $uid ] ) ? get_userdata( $uid ) : null; // a student who also has a session was told above
		if ( $u ) {
			$mail( $u->user_email, $u->display_name, [] );
		}
	}
	foreach ( $by_reviewer as $rid => $contexts ) {
		if ( empty( $told[ $rid ] ) ) {
			$mail( $contexts[0]['rv']['email'], $contexts[0]['rv']['name'], $contexts );
		}
	}
	return true;
}

/* ---------- The actions ---------- */

/** Send every upcoming booked session of a Reviewer an updated invite (their room or table changed). */
function cic_rev_notify_reviewer_sessions( int $reviewer_id, string $what = 'Where your review happens has changed: see Where below.' ): void {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	foreach ( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $t WHERE reviewer_id = %d AND status = 'booked' AND slot_ts > %d", $reviewer_id, time() ) ) ) as $sid ) {
		cic_rev_notify_update( $sid, $what );
	}
}

/** A Review Event's Reviewers on Zoom or in the room follow its Event Format (a virtual event is all Zoom, an in-person one all in the room). Returns the Reviewer IDs that changed. */
function cic_rev_sync_modes( string $event_id, string $format ): array {
	global $wpdb;
	if ( 'hybrid' === $format ) {
		return [];
	}
	$mode    = 'virtual' === $format ? 'zoom' : 'room';
	$changed = [];
	foreach ( cic_rev_reviewers_of( $event_id ) as $r ) {
		if ( $r['mode'] === $mode || ! in_array( $r['status'], [ 'pending', 'approved' ], true ) ) {
			continue;
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			cic_rev_tables()['reviewers'],
			[
				'mode'    => $mode,
				'room'    => 'zoom' === $mode ? ( (int) $r['room'] ?: cic_rev_next_room( $event_id ) ) : 0,
				'updated' => current_time( 'mysql', true ),
			],
			[ 'id' => (int) $r['id'] ]
		);
		$changed[] = (int) $r['id'];
	}
	return $changed;
}

/** Save the Review Event settings form and the Event Zoom Link. Returns [ ok, message ]. */
function cic_rev_do_settings( string $event_id, array $in ): array {
	global $wpdb;
	$row = cic_rev_event( $event_id );
	if ( ! $row || 'cancelled' === $row['status'] ) {
		return [ false, 'This Review Event can’t be changed.' ];
	}
	[ $clean, $errors ] = cic_rev_settings_clean( $in, $row['settings'] );
	$zoom               = trim( (string) ( $in['zoom'] ?? '' ) );
	if ( '' !== $zoom && '' === esc_url_raw( $zoom, [ 'https' ] ) ) {
		$errors['zoom'] = 'The Event Zoom Link must be a web address that starts with https://';
	}
	if ( $errors ) {
		return [ false, implode( ' ', array_values( $errors ) ) ];
	}
	$lock = 'rev_book_' . $event_id;
	if ( ! cic_lock( $lock, 10 ) ) {
		return [ false, 'Someone else is changing this event right now. Please try again in a moment.' ];
	}
	$changed = [];
	try {
		$row   = cic_rev_event( $event_id );
		$times = (int) $clean['len'] !== (int) $row['settings']['len'] || (int) $clean['gap'] !== (int) $row['settings']['gap'];
		if ( $times && cic_rev_booked_count( $event_id ) > 0 ) {
			return [ false, 'Sessions are booked, so the Slot length and the gap can’t change: the times would no longer match. Cancel or move the sessions first.' ];
		}
		$was_format = cic_rev_format( $row );
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			cic_rev_tables()['events'],
			[
				'settings' => wp_json_encode( (object) $clean ),
				'updated'  => current_time( 'mysql', true ),
			],
			[ 'id' => $event_id ]
		);
		$row['settings'] = $clean;
		if ( $times ) { // each Reviewer keeps the offered times that are still Slots
			$grid = cic_rev_event_slots( $row );
			foreach ( cic_rev_reviewers_of( $event_id ) as $r ) {
				$keep = array_values( array_intersect( cic_rev_offered( $r ), $grid ) );
				$wpdb->update( cic_rev_tables()['reviewers'], [ 'slots' => wp_json_encode( $keep ) ], [ 'id' => (int) $r['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		if ( cic_rev_format( $row ) !== $was_format ) {
			$changed = cic_rev_sync_modes( $event_id, cic_rev_format( $row ) );
		}
	} finally {
		cic_unlock( $lock );
	}
	foreach ( $changed as $rid ) {
		cic_rev_notify_reviewer_sessions( $rid );
	}
	cic_rev_zoom_set( $event_id, $zoom ); // tells everyone with a Zoom session when the link is new
	cic_ev_site_bust();
	return [ true, 'Saved.' ];
}

/** Save a Reviewer's Reviewer Mode, Reviewer Room, table and whether they are listed. Returns [ ok, message ]. */
function cic_rev_do_reviewer( int $rid, array $in ): array {
	global $wpdb;
	$r   = cic_rev_reviewer( $rid );
	$row = $r ? cic_rev_event( $r['event_id'] ) : null;
	if ( ! $r || ! $row ) {
		return [ false, 'No such sign-up.' ];
	}
	$format = cic_rev_format( $row );
	$mode   = 'virtual' === $format ? 'zoom' : ( 'in-person' === $format ? 'room' : (string) ( $in['mode'] ?? $r['mode'] ) );
	if ( ! in_array( $mode, [ 'room', 'zoom' ], true ) ) {
		$mode = $r['mode'];
	}
	$room = 0;
	if ( 'zoom' === $mode ) {
		$room = absint( $in['room'] ?? 0 ) ?: (int) $r['room'] ?: 0;
		$room = $room ?: cic_rev_next_room( $r['event_id'] );
		if ( $room > 99 ) {
			return [ false, 'Reviewer Room must be a number from 1 to 99.' ];
		}
		foreach ( cic_rev_reviewers_of( $r['event_id'] ) as $x ) {
			if ( (int) $x['id'] !== $rid && 'zoom' === $x['mode'] && in_array( $x['status'], [ 'pending', 'approved' ], true ) && (int) $x['room'] === $room ) {
				return [ false, 'Reviewer Room ' . $room . ' is already ' . $x['name'] . '’s. Pick another number.' ];
			}
		}
	}
	$tbl  = cic_rev_line( $in['tbl'] ?? '', 40 );
	$lock = 'rev_book_' . $r['event_id'];
	if ( ! cic_lock( $lock, 10 ) ) {
		return [ false, 'Someone else is changing this event right now. Please try again in a moment.' ];
	}
	try {
		$before = cic_rev_where( $row, $r );
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			cic_rev_tables()['reviewers'],
			[
				'mode'    => $mode,
				'room'    => $room,
				'tbl'     => $tbl,
				'public'  => empty( $in['public'] ) ? 0 : 1,
				'updated' => current_time( 'mysql', true ),
			],
			[ 'id' => $rid ]
		);
		$after = cic_rev_where( $row, cic_rev_reviewer( $rid ) );
	} finally {
		cic_unlock( $lock );
	}
	if ( $before !== $after ) {
		cic_rev_notify_reviewer_sessions( $rid ); // where the review is changed: an updated invite
	}
	return [ true, 'Saved.' ];
}

/** Approve, decline or reinstate a Reviewer. Returns [ ok, message ]. */
function cic_rev_do_status( int $rid, string $what ): array {
	$r = cic_rev_reviewer( $rid );
	if ( ! $r ) {
		return [ false, 'No such sign-up.' ];
	}
	if ( ! in_array( $what, [ 'approve', 'reinstate', 'decline' ], true ) ) {
		return [ false, 'Nothing was done.' ];
	}
	$row = cic_rev_event( $r['event_id'] );
	if ( ! $row || 'cancelled' === $row['status'] ) {
		return [ false, 'This Review Event was cancelled.' ];
	}
	if ( 'decline' === $what ) {
		if ( cic_rev_reviewer_upcoming( $rid ) > 0 ) {
			return [ false, $r['name'] . ' has reviews booked. Cancel them first, then decline.' ];
		}
		$res = cic_rev_set_status( $rid, 'declined' );
		return is_wp_error( $res ) ? [ false, $res->get_error_message() ] : [ true, 'Declined. They’ve been emailed.' ];
	}
	$res = cic_rev_set_status( $rid, 'approved' );
	if ( is_wp_error( $res ) ) {
		return [ false, $res->get_error_message() ];
	}
	return [ true, 'reinstate' === $what ? 'Reinstated. They’ve been emailed.' : 'Approved. They’ve been emailed.' ];
}

/** How many sessions of a Reviewer are booked and still to come. */
function cic_rev_reviewer_upcoming( int $reviewer_id ): int {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE reviewer_id = %d AND status = 'booked' AND slot_ts > %d", $reviewer_id, time() ) );
}

/** Move a session to another cell of the grid. $to is "<Reviewer ID>|<Slot start>". Returns [ ok, message ]. */
function cic_rev_do_move( int $sid, string $to ): array {
	$p = explode( '|', $to );
	if ( 2 !== count( $p ) || ! ctype_digit( $p[0] ) || ! ctype_digit( $p[1] ) ) {
		return [ false, 'Choose where to move it.' ];
	}
	$res = cic_rev_move( $sid, (int) $p[0], (int) $p[1] );
	return is_wp_error( $res ) ? [ false, $res->get_error_message() ] : [ true, 'Moved. The student and the Reviewer were emailed an updated invite.' ];
}

/** Cancel one session (staff). Returns [ ok, message ]. */
function cic_rev_do_cancel( int $sid ): array {
	$res = cic_rev_cancel( $sid, get_current_user_id(), 'staff' );
	if ( is_wp_error( $res ) ) {
		return [ false, $res->get_error_message() ];
	}
	cic_rev_mail_staff_cancel( $sid );
	return [ true, 'The review was cancelled. The student and the Reviewer were emailed.' ];
}

/** Add a student (by email) to an offered, free cell. Returns [ ok, message ]. */
function cic_rev_do_walkin( int $rid, int $slot, string $email ): array {
	$u = is_email( $email ) ? get_user_by( 'email', $email ) : false;
	if ( ! $u || ! cic_rev_is_student( $u->ID ) ) {
		return [ false, 'No approved student has that email address.' ];
	}
	$res = cic_rev_book(
		$u->ID,
		$rid,
		$slot,
		[
			'areas' => [],
			'note'  => '',
			'url'   => '',
			'pdf'   => false,
		],
		true
	);
	return is_wp_error( $res ) ? [ false, $res->get_error_message() ] : [ true, 'Added ' . $u->display_name . '. They’ve been emailed.' ];
}

/** Save the Expertise Areas list (one per line). Returns [ ok, message ]. */
function cic_rev_do_areas( string $text ): array {
	$list = [];
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		$a = cic_rev_line( $line, 40 );
		if ( '' !== $a && ! in_array( strtolower( $a ), array_map( 'strtolower', $list ), true ) ) {
			$list[] = $a;
		}
	}
	if ( count( $list ) > 40 ) {
		return [ false, 'Keep the list to 40 areas or fewer.' ];
	}
	if ( ! $list || $list === cic_rev_areas_default() ) {
		delete_option( 'cic_rev_areas' ); // nothing left, or the starting list: back to the starting list
	} else {
		update_option( 'cic_rev_areas', $list, false );
	}
	return [ true, 'Saved. ' . count( cic_rev_areas() ) . ' areas.' ];
}

/** Take staff's POSTs: check the nonce and who is asking, run the action, say what happened and go back to the screen. */
function cic_rev_admin_actions() {
	if ( empty( $_POST['cic_rev_do'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only notices that one of our forms was sent; the nonce is checked next
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
	}
	$do = sanitize_key( wp_unslash( $_POST['cic_rev_do'] ) );
	check_admin_referer( 'cic_rev_' . $do );
	$in = (array) wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is cleaned where it is used
	$ev = preg_replace( '/[^a-f0-9]/', '', strtolower( (string) ( $in['ev'] ?? '' ) ) );
	$id = absint( $in['id'] ?? 0 );
	$to = cic_rev_admin_url( $ev );
	switch ( $do ) {
		case 'settings':
			$res = cic_rev_do_settings( $ev, $in );
			break;
		case 'reviewer':
			$res = cic_rev_do_reviewer( $id, $in );
			break;
		case 'status':
			$res = cic_rev_do_status( $id, sanitize_key( (string) ( $in['what'] ?? '' ) ) );
			break;
		case 'move':
			$res = cic_rev_do_move( $id, sanitize_text_field( (string) ( $in['to'] ?? '' ) ) );
			break;
		case 'cancel':
			$res = cic_rev_do_cancel( $id );
			break;
		case 'checkin':
			$on  = empty( $in['undo'] );
			$res = [ true, cic_rev_checkin( $id, $on ) ? ( $on ? 'Checked in.' : 'Check-in undone.' ) : 'Nothing changed.' ];
			break;
		case 'walkin':
			$res = cic_rev_do_walkin( $id, absint( $in['slot'] ?? 0 ), sanitize_email( (string) ( $in['email'] ?? '' ) ) );
			break;
		case 'shift':
			$row = cic_rev_event( $ev );
			$why = $row ? cic_rev_shift_blocked( $row ) : 'No such Review Event.';
			if ( '' !== $why ) {
				$res = [ false, $why ];
				break;
			}
			$by = (int) $row['new_start'] - (int) $row['start_ts'];
			$n  = cic_rev_booked_count( $ev, true );
			if ( ! cic_rev_shift( $ev ) ) {
				$res = [ false, 'This Review Event is busy right now, so nothing was changed. Try again in a moment.' ];
				break;
			}
			$to  = cic_rev_admin_url( cic_rev_id( $row['uid'], (int) $row['new_start'], cic_ev_tz() ) );
			$res = [ true, 'Shifted every time ' . cic_rev_delta_text( $by ) . '. ' . ( $n ? $n . ( 1 === $n ? ' booked review was' : ' booked reviews were' ) . ' emailed an updated invite.' : 'No reviews were booked.' ) ];
			break;
		case 'cancel_event':
			$n = cic_rev_booked_count( $ev, true );
			if ( ! cic_rev_cancel_event( $ev ) ) {
				$res = [ false, 'This Review Event is busy right now, so nothing was changed. Try again in a moment.' ];
				break;
			}
			$res = [ true, 'The Review Event was cancelled. ' . ( $n ? $n . ( 1 === $n ? ' review was' : ' reviews were' ) . ' cancelled and everyone' : 'Everyone' ) . ' was emailed.' ];
			break;
		case 'keep':
			$row = cic_rev_event( $ev );
			if ( ! $row || 'missing' !== $row['status'] ) {
				$res = [ false, 'This Review Event isn’t flagged.' ];
				break;
			}
			cic_rev_keep( $row );
			$res = [ true, 'Kept. You won’t be told about it again unless the calendar changes.' ];
			break;
		case 'survey':
			$res = cic_rev_do_survey( (array) ( $in['q'] ?? [] ) );
			$to  = cic_admin_url( 'cic-settings', 'review-survey' );
			break;
		case 'areas':
			$res = cic_rev_do_areas( (string) ( $in['areas'] ?? '' ) );
			$to  = cic_admin_url( 'cic-settings', 'review-areas' );
			break;
		default:
			$res = [ false, 'Nothing was done.' ];
	}
	cic_flash( $res[0], $res[1] );
	wp_safe_redirect( $to );
	exit;
}
add_action( 'admin_init', 'cic_rev_admin_actions' );

/** "Keep it": a Review Event that left the calendar goes back to active, and is ignored until the calendar shows it again. */
function cic_rev_keep( array $row ): void {
	global $wpdb;
	$set         = $row['settings'];
	$set['kept'] = 1;
	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		cic_rev_tables()['events'],
		[
			'status'   => 'active',
			'settings' => wp_json_encode( (object) $set ),
			'updated'  => current_time( 'mysql', true ),
		],
		[ 'id' => $row['id'] ]
	);
	cic_ev_site_bust();
}

/* ---------- Events › Portfolio reviews ---------- */

/** The tab: the list, or one Review Event (?ev=). */
function cic_rev_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap cic-admin"><h1>Portfolio reviews</h1>';
	$ev = cic_rev_get_ev();
	if ( $ev ) {
		$row = cic_rev_event( $ev );
		if ( $row && $row['id'] === $ev ) {
			cic_rev_admin_event( $row );
			echo '</div>';
			return;
		}
		echo '<div class="notice notice-error inline"><p>That Review Event wasn’t found.</p></div>';
	}
	cic_rev_admin_list();
	echo '</div>';
}

/** The list of Review Events: upcoming ones with their counts and alerts, then past and cancelled ones. */
function cic_rev_admin_list() {
	global $wpdb;
	$t   = cic_rev_tables()['events'];
	$now = time() - 2 * HOUR_IN_SECONDS;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$up   = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status <> 'cancelled' AND IF( end_ts > start_ts, end_ts, start_ts ) >= %d ORDER BY start_ts", $now ), ARRAY_A );
	$past = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status = 'cancelled' OR IF( end_ts > start_ts, end_ts, start_ts ) < %d ORDER BY start_ts DESC LIMIT 20", $now ), ARRAY_A );
	// phpcs:enable
	echo '<p class="description" style="max-width:820px">Calendar events the Events settings send to the Reviews page are Review Events. Open one to approve Reviewers, add or move sessions, check students in and print the run-of-show. Expertise Areas are in <a href="' . esc_url( cic_admin_url( 'cic-settings', 'review-areas' ) ) . '">Settings › Expertise Areas</a>.</p>';
	echo '<h2>Upcoming</h2><table class="widefat striped" id="rev-events" style="max-width:1100px"><thead><tr><th>Date</th><th>Event</th><th>Held</th><th>Reviewers</th><th>Sessions</th><th>Alert</th><th></th></tr></thead><tbody>';
	foreach ( $up as $r ) {
		$r['settings'] = array_merge( cic_rev_settings_defaults(), (array) json_decode( (string) $r['settings'], true ) );
		$st            = cic_rev_stats( $r );
		$alert         = [
			'moved'   => 'The time moved on the calendar',
			'missing' => 'No longer on the calendar',
		][ $r['status'] ] ?? '';
		echo '<tr><td>' . esc_html( wp_date( 'D, M j', (int) $r['start_ts'], cic_ev_tz() ) ) . '<br><span class="description">' . esc_html( cic_rev_time( $r ) ) . '</span></td>';
		echo '<td><strong>' . esc_html( $r['title'] ) . '</strong></td><td>' . esc_html( cic_rev_format_label( cic_rev_format( $r ) ) ) . '</td>';
		echo '<td>' . (int) $st['approved'] . ' approved' . ( $st['pending'] ? ', <strong>' . (int) $st['pending'] . ' waiting</strong>' : '' ) . '</td>';
		echo '<td>' . (int) $st['booked'] . ' of ' . (int) $st['offered'] . ' Slots booked</td>';
		echo '<td>' . ( '' !== $alert ? '<span class="cic-src cic-src--default">' . esc_html( $alert ) . '</span>' : '' ) . '</td>';
		echo '<td><a class="button' . ( '' !== $alert ? ' button-primary' : '' ) . '" href="' . esc_url( cic_rev_admin_url( $r['id'] ) ) . '">Open<span class="screen-reader-text"> ' . esc_html( $r['title'] ) . '</span></a></td></tr>';
	}
	if ( ! $up ) {
		echo '<tr><td colspan="7">No upcoming Review Events. A calendar event shows up here once the Events settings send it to the Reviews page.</td></tr>';
	}
	echo '</tbody></table>';
	if ( $past ) {
		echo '<h2 style="margin-top:28px">Past and cancelled</h2><table class="widefat striped" id="rev-past" style="max-width:1100px"><thead><tr><th>Date</th><th>Event</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $past as $r ) {
			echo '<tr><td>' . esc_html( wp_date( 'D, M j, Y', (int) $r['start_ts'], cic_ev_tz() ) ) . '</td><td><strong>' . esc_html( $r['title'] ) . '</strong></td><td>' . ( 'cancelled' === $r['status'] ? 'Cancelled' : 'Done' ) . '</td>';
			echo '<td><a class="button" href="' . esc_url( cic_rev_admin_url( $r['id'] ) ) . '">Open<span class="screen-reader-text"> ' . esc_html( $r['title'] ) . '</span></a></td></tr>';
		}
		echo '</tbody></table>';
	}
}

/** One Review Event: its alert, settings, Reviewers and the grid. */
function cic_rev_admin_event( array $row ) {
	$id     = $row['id'];
	$format = cic_rev_format( $row );
	echo '<p><a href="' . esc_url( cic_rev_admin_url() ) . '">← All Review Events</a></p>';
	echo '<h2>' . esc_html( $row['title'] ) . '</h2><p>' . esc_html( wp_date( 'l, F j, Y', (int) $row['start_ts'], cic_ev_tz() ) . ' · ' . cic_rev_time( $row ) ) . ' · ' . esc_html( cic_rev_format_label( $format ) ) . ( '' !== trim( (string) $row['loc'] ) ? ' · ' . esc_html( $row['loc'] ) : '' ) . '</p>';
	if ( 'cancelled' === $row['status'] ) {
		echo '<div class="notice notice-warning inline"><p>This Review Event was cancelled. Its sessions were cancelled and everyone was emailed.</p></div>';
		return;
	}
	$csv = wp_nonce_url(
		add_query_arg(
			[
				'action' => 'cic_rev_csv',
				'ev'     => $id,
			],
			admin_url( 'admin-post.php' )
		),
		'cic_rev_csv'
	);
	echo '<p><a class="button" href="' . esc_url( cic_rev_url( $row ) ) . '" target="_blank" rel="noopener">View the public page</a> <a class="button" href="' . esc_url( cic_rev_admin_url( $id, [ 'print' => 1 ] ) ) . '" target="_blank" rel="noopener">Print run-of-show</a> <a class="button" href="' . esc_url( $csv ) . '">Download CSV</a></p>';
	cic_rev_admin_alert( $row );
	cic_rev_admin_settings( $row );
	cic_rev_admin_reviewers( $row );
	cic_rev_admin_grid( $row );
	cic_rev_admin_survey( $row );
	if ( 'active' === $row['status'] ) {
		echo '<h3 style="margin-top:28px">Cancel this event</h3><p class="description" style="max-width:720px">Use this if the event isn’t happening. Every booked review is cancelled, and the students and Reviewers are emailed.</p>';
		cic_rev_form( 'cancel_event', $id, [], 'Cancel this Review Event? Every booked review is cancelled and everyone is emailed. This can’t be undone.' );
		echo '<button class="button">Cancel this Review Event</button></form>';
	}
}

/**
 * The Session Survey answers for a Review Event, as staff may see them: everything except Review Notes (those are for the
 * student alone). Each answer keeps the wording it was given with.
 */
function cic_rev_survey_rows( string $event_id ): array {
	global $wpdb;
	$t = cic_rev_tables();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT a.*, s.slot_ts, s.student_id, s.reviewer_id FROM {$t['answers']} a JOIN {$t['sessions']} s ON s.id = a.session_id WHERE s.event_id = %s AND a.q_id <> %s ORDER BY s.slot_ts, a.session_id, a.who, a.id", $event_id, cic_rev_builtin_id( 'notes' ) ), ARRAY_A );
}

/** The Session Survey part of a Review Event's screen: the No-show counts and the answers (never the Review Notes). */
function cic_rev_admin_survey( array $row ) {
	$rows = cic_rev_survey_rows( $row['id'] );
	$no   = cic_rev_noshows( [ 'event_id' => $row['id'] ] );
	echo '<h3 style="margin-top:28px">Session Survey</h3><div id="rev-survey-results">';
	echo '<p class="description" style="max-width:720px">What students and Reviewers said after their sessions. Review Notes are only for the student, so they are not shown here. A No-show is counted when the other person says someone didn’t attend.</p>';
	echo '<p><strong>Student No-shows: ' . (int) $no['student'] . '</strong> · <strong>Reviewer No-shows: ' . (int) $no['reviewer'] . '</strong></p>';
	if ( ! $rows ) {
		echo '<p>No survey answers yet.</p></div>';
		return;
	}
	echo '<table class="widefat striped" style="max-width:960px"><thead><tr><th>Time</th><th>From</th><th>Question</th><th>Answer</th></tr></thead><tbody>';
	foreach ( $rows as $a ) {
		$stu  = get_userdata( (int) $a['student_id'] );
		$rv   = cic_rev_reviewer( (int) $a['reviewer_id'] );
		$name = 'student' === $a['who'] ? ( $stu ? $stu->display_name : 'A student' ) : ( $rv ? $rv['name'] : 'A Reviewer' );
		echo '<tr><td>' . esc_html( wp_date( 'D g:i a', (int) $a['slot_ts'], cic_ev_tz() ) ) . '</td><td>' . esc_html( $name ) . ' <span class="description">(' . esc_html( $a['who'] ) . ')</span></td><td>' . esc_html( $a['q_label'] ) . '</td><td style="white-space:pre-wrap">' . esc_html( $a['value'] ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

/** The alert box for a Review Event the calendar moved, or that left the calendar. */
function cic_rev_admin_alert( array $row ) {
	$id = $row['id'];
	if ( 'moved' === $row['status'] ) {
		$by  = (int) $row['new_start'] - (int) $row['start_ts'];
		$why = cic_rev_shift_blocked( $row );
		$was = wp_date( 'D, M j', (int) $row['start_ts'], cic_ev_tz() ) . ' · ' . cic_rev_time( $row );
		$now = wp_date( 'D, M j', (int) $row['new_start'], cic_ev_tz() ) . ' · ' . cic_rev_time(
			[
				'start_ts' => $row['new_start'],
				'end_ts'   => $row['new_end'],
			]
		);
		echo '<div class="notice notice-warning inline" id="rev-alert"><p><strong>The calendar moved this event ' . esc_html( cic_rev_delta_text( $by ) ) . '.</strong> It now shows ' . esc_html( $now ) . ', not ' . esc_html( $was ) . '. Nothing here has changed yet. Shift every time to match, or cancel the event.</p><p>';
		if ( '' === $why ) {
			cic_rev_form( 'shift', $id, [], '', 'cic-inline' );
			echo '<button class="button button-primary">Shift every time ' . esc_html( cic_rev_delta_text( $by ) ) . '</button></form> ';
		} else {
			echo esc_html( $why ) . ' ';
		}
		cic_rev_form( 'cancel_event', $id, [], 'Cancel this Review Event? Every booked review is cancelled and everyone is emailed. This can’t be undone.', 'cic-inline' );
		echo '<button class="button">Cancel this Review Event</button></form></p></div>';
	} elseif ( 'missing' === $row['status'] ) {
		echo '<div class="notice notice-warning inline" id="rev-alert"><p><strong>This event is no longer on the calendar.</strong> Nothing has been cancelled. Cancel it, or keep it: it stays here and you won’t be told again unless the calendar changes.</p><p>';
		cic_rev_form( 'cancel_event', $id, [], 'Cancel this Review Event? Every booked review is cancelled and everyone is emailed. This can’t be undone.', 'cic-inline' );
		echo '<button class="button">Cancel this Review Event</button></form> ';
		cic_rev_form( 'keep', $id, [], '', 'cic-inline' );
		echo '<button class="button button-primary">Keep it</button></form></p></div>';
	}
}

/** The settings form: every key of cic_rev_settings_defaults(), and the Event Zoom Link. */
function cic_rev_admin_settings( array $row ) {
	$s = $row['settings'];
	echo '<h3 style="margin-top:24px">Settings</h3>';
	cic_rev_form( 'settings', $row['id'], [], '', 'cic-rev-settings' );
	echo '<table class="form-table" role="presentation" id="rev-settings" style="max-width:820px"><tbody>';
	echo '<tr><th scope="row"><label for="rev-format">Event Format</label></th><td><select id="rev-format" name="format">';
	foreach ( [
		''          => 'Same as the location',
		'in-person' => 'In person',
		'virtual'   => 'Virtual',
		'hybrid'    => 'Hybrid',
	] as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $s['format'], (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select> <span class="description">Now: ' . esc_html( cic_rev_format_label( cic_rev_format( $row ) ) ) . '</span></td></tr>';
	foreach ( [
		[ 'len', 'rev-len', 'Slot length', 'minutes' ],
		[ 'gap', 'rev-gap', 'Gap between Slots', 'minutes' ],
		[ 'per_student', 'rev-per', 'Reviews per student', 'at this event' ],
		[ 'book_days', 'rev-open', 'Booking opens', 'days before the start' ],
		[ 'close_hours', 'rev-close', 'Booking and Reviewer sign-up close', 'hours before the start' ],
	] as [ $key, $fid, $label, $unit ] ) {
		echo '<tr><th scope="row"><label for="' . esc_attr( $fid ) . '">' . esc_html( $label ) . '</label></th><td><input type="number" id="' . esc_attr( $fid ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) (int) $s[ $key ] ) . '" class="small-text"> ' . esc_html( $unit ) . '</td></tr>';
	}
	echo '<tr><th scope="row">Approval</th><td><label><input type="checkbox" name="approve_all" value="1"' . checked( ! empty( $s['approve_all'] ), true, false ) . '> Staff approve every Reviewer, even people with an approved account</label></td></tr>';
	echo '<tr><th scope="row"><label for="rev-zoom">Event Zoom Link</label></th><td><input type="url" id="rev-zoom" name="zoom" value="' . esc_attr( (string) $row['zoom'] ) . '" class="regular-text" placeholder="https://illinois.zoom.us/j/…"><p class="description">The one link every Reviewer on Zoom uses, each in their own Reviewer Room. It goes in emails and invites and on the account pages of the people in a session, never on a public page. When it changes, everyone with a Zoom review is emailed.</p></td></tr>';
	echo '</tbody></table><p><button class="button button-primary">Save settings</button></p></form>';
}

/** The Reviewers table: approve or decline, Reviewer Mode, Reviewer Room, table, listed. */
function cic_rev_admin_reviewers( array $row ) {
	$id     = $row['id'];
	$format = cic_rev_format( $row );
	echo '<h3 style="margin-top:24px">Reviewers</h3><table class="widefat striped" id="rev-reviewers"><thead><tr><th>Reviewer</th><th>Status</th><th>Where they review</th><th></th></tr></thead><tbody>';
	foreach ( cic_rev_reviewers_of( $id ) as $r ) {
		$rid   = (int) $r['id'];
		$areas = array_values( (array) json_decode( (string) $r['areas'], true ) );
		echo '<tr><td><strong>' . esc_html( $r['name'] ) . '</strong><br><span class="description">' . esc_html( $r['email'] ) . ( (int) $r['user_id'] > 0 ? '' : ' · no account' ) . '</span>';
		if ( $r['org'] || $r['title'] ) {
			echo '<br><span class="description">' . esc_html( implode( ', ', array_filter( [ $r['title'], $r['org'] ] ) ) ) . '</span>';
		}
		echo '<br><span class="description">' . esc_html( implode( ', ', $areas ) ) . '</span></td>';
		echo '<td>' . esc_html( cic_rev_status_label( $r['status'] ) ) . '<br><span class="description">' . (int) count( cic_rev_offered( $r ) ) . ' times offered</span></td><td>';
		cic_rev_form( 'reviewer', $id, [ 'id' => $rid ], '', 'cic-inline' );
		if ( 'hybrid' === $format ) {
			echo '<label class="screen-reader-text" for="rev-mode-' . (int) $rid . '">Reviewer Mode for ' . esc_html( $r['name'] ) . '</label><select id="rev-mode-' . (int) $rid . '" name="mode"><option value="room"' . selected( $r['mode'], 'room', false ) . '>In the room</option><option value="zoom"' . selected( $r['mode'], 'zoom', false ) . '>On Zoom</option></select> ';
		} else {
			echo '<span>' . ( 'zoom' === $r['mode'] ? 'On Zoom' : 'In the room' ) . '</span> ';
		}
		if ( 'in-person' !== $format ) {
			echo '<label class="screen-reader-text" for="rev-room-' . (int) $rid . '">Reviewer Room for ' . esc_html( $r['name'] ) . '</label><input type="number" id="rev-room-' . (int) $rid . '" name="room" value="' . esc_attr( (string) (int) $r['room'] ) . '" class="small-text" placeholder="Room"> ';
		}
		echo '<label class="screen-reader-text" for="rev-tbl-' . (int) $rid . '">Table for ' . esc_html( $r['name'] ) . '</label><input type="text" id="rev-tbl-' . (int) $rid . '" name="tbl" value="' . esc_attr( $r['tbl'] ) . '" maxlength="40" placeholder="Table" class="small-text"> ';
		echo '<label><input type="checkbox" name="public" value="1"' . checked( (bool) $r['public'], true, false ) . '> Listed</label> <button class="button">Save</button></form></td><td>';
		$acts = [
			'pending'   => [ [ 'approve', 'Approve', true ], [ 'decline', 'Decline', false ] ],
			'approved'  => [ [ 'decline', 'Decline', false ] ],
			'declined'  => [ [ 'reinstate', 'Reinstate', false ] ],
			'withdrawn' => [ [ 'reinstate', 'Reinstate', false ] ],
		][ $r['status'] ] ?? [];
		foreach ( $acts as [ $what, $label, $primary ] ) {
			cic_rev_form(
				'status',
				$id,
				[
					'id'   => $rid,
					'what' => $what,
				],
				'',
				'cic-inline'
			);
			echo '<button class="button' . ( $primary ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '</button></form> ';
		}
		echo '</td></tr>';
	}
	if ( ! cic_rev_reviewers_of( $id ) ) {
		echo '<tr><td colspan="4">No one has signed up to review yet.</td></tr>';
	}
	echo '</tbody></table>';
}

/** The Reviewers × Slots grid. */
function cic_rev_admin_grid( array $row ) {
	$id        = $row['id'];
	$tz        = cic_ev_tz();
	$active    = 'active' === $row['status'];
	$reviewers = cic_rev_approved( $id );
	$sessions  = [];
	foreach ( cic_rev_sessions_of( $id ) as $s ) {
		$sessions[ (int) $s['reviewer_id'] ][ (int) $s['slot_ts'] ] = $s;
	}
	$cols = cic_rev_event_slots( $row );
	foreach ( $sessions as $by ) {
		$cols = array_merge( $cols, array_keys( $by ) );
	}
	$cols = array_values( array_unique( array_map( 'intval', $cols ) ) );
	sort( $cols );
	// every offered, free cell: where a session can move to (the Reviewer's own cells first)
	$free = [];
	foreach ( $reviewers as $r ) {
		foreach ( cic_rev_offered( $r ) as $ts ) {
			if ( ! isset( $sessions[ (int) $r['id'] ][ $ts ] ) ) {
				$free[ (int) $r['id'] ][] = $ts;
			}
		}
	}
	$in    = 0;
	$total = 0;
	foreach ( $sessions as $by ) {
		foreach ( $by as $s ) {
			++$total;
			$in += $s['checked_in'] ? 1 : 0;
		}
	}
	echo '<h3 style="margin-top:28px">Reviewers × Slots</h3><p class="description">' . (int) $total . ' booked · ' . (int) $in . ' checked in. Open cells can take a walk-in; a booked cell can be moved to any open cell, cancelled, or checked in.</p>';
	if ( ! $reviewers ) {
		echo '<p>No Reviewer is approved yet.</p>';
		return;
	}
	echo '<div style="overflow-x:auto"><table class="widefat cic-revgrid" id="rev-grid"><thead><tr><th scope="col">Reviewer</th>';
	foreach ( $cols as $ts ) {
		echo '<th scope="col">' . esc_html( wp_date( 'g:i a', $ts, $tz ) ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $reviewers as $r ) {
		$rid     = (int) $r['id'];
		$offered = cic_rev_offered( $r );
		echo '<tr><th scope="row"><strong>' . esc_html( $r['name'] ) . '</strong><br><span class="description">' . esc_html( cic_rev_where_page( $r, $row ) . ( '' !== $r['tbl'] ? ' · ' . $r['tbl'] : '' ) ) . '</span></th>';
		foreach ( $cols as $ts ) {
			$label = wp_date( 'g:i a', $ts, $tz );
			$s     = $sessions[ $rid ][ $ts ] ?? null;
			echo '<td data-label="' . esc_attr( $label ) . '"><span class="cic-revgrid__t">' . esc_html( $label ) . '</span>';
			if ( $s ) {
				$stu = get_userdata( (int) $s['student_id'] );
				echo '<br><strong>' . esc_html( $stu ? $stu->display_name : 'A student' ) . '</strong>';
				if ( $s['checked_in'] ) {
					echo '<br><span class="cic-revgrid__in">Checked in ' . esc_html( wp_date( 'g:i a', strtotime( $s['checked_in'] . ' UTC' ), $tz ) ) . '</span>';
				}
				cic_rev_form(
					'checkin',
					$id,
					[ 'id' => (int) $s['id'] ] + ( $s['checked_in'] ? [ 'undo' => 1 ] : [] ),
					'',
					'cic-inline'
				);
				echo '<button class="button button-small">' . ( $s['checked_in'] ? 'Undo' : 'Check in' ) . '</button></form>';
				// where it can move to
				$opts = [];
				foreach ( array_merge( [ $rid ], array_keys( $free ) ) as $to_id ) {
					if ( isset( $opts[ $to_id ] ) ) {
						continue;
					}
					$opts[ $to_id ] = $free[ $to_id ] ?? [];
				}
				$names = array_column( $reviewers, 'name', 'id' );
				if ( $active && array_filter( $opts ) ) {
					cic_rev_form( 'move', $id, [ 'id' => (int) $s['id'] ] );
					echo '<label class="screen-reader-text" for="rev-to-' . (int) $s['id'] . '">Move to</label><select id="rev-to-' . (int) $s['id'] . '" name="to"><option value="">Move to…</option>';
					foreach ( $opts as $to_id => $times ) {
						foreach ( $times as $to_ts ) {
							echo '<option value="' . esc_attr( (int) $to_id . '|' . (int) $to_ts ) . '">' . esc_html( ( $names[ $to_id ] ?? 'Reviewer' ) . ' · ' . wp_date( 'g:i a', $to_ts, $tz ) ) . '</option>';
						}
					}
					echo '</select> <button class="button button-small">Move</button></form>';
				} elseif ( $active ) {
					echo '<br><span class="description">No free time to move to.</span>';
				}
				cic_rev_form( 'cancel', $id, [ 'id' => (int) $s['id'] ], 'Cancel this review? The student and the Reviewer are emailed.' );
				echo '<button class="button button-small">Cancel</button></form>';
			} elseif ( in_array( $ts, $offered, true ) ) {
				echo '<br><span class="cic-revgrid__open">Open</span>';
				if ( $active ) {
					echo '<details><summary>Add walk-in</summary>';
					cic_rev_form(
						'walkin',
						$id,
						[
							'id'   => $rid,
							'slot' => $ts,
						]
					);
					echo '<label class="screen-reader-text" for="rev-w-' . (int) $rid . '-' . (int) $ts . '">Student’s email</label><input type="email" id="rev-w-' . (int) $rid . '-' . (int) $ts . '" name="email" placeholder="student@illinois.edu"> <button class="button button-small">Add</button></form></details>';
				}
			} else {
				echo '<br><span class="description">Not offered</span>';
			}
			echo '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}

/* ---------- Run-of-show and CSV ---------- */

/**
 * The booked sessions of a Review Event as rows for the run-of-show and the CSV, in the order they happen: by time, then by
 * Reviewer Room or table.
 */
function cic_rev_run_rows( array $row ): array {
	$tz  = cic_ev_tz();
	$rvs = array_column( cic_rev_approved( $row['id'] ), null, 'id' );
	$out = [];
	foreach ( cic_rev_sessions_of( $row['id'] ) as $s ) {
		$r = $rvs[ $s['reviewer_id'] ] ?? cic_rev_reviewer( (int) $s['reviewer_id'] );
		if ( ! $r ) {
			continue;
		}
		$stu   = get_userdata( (int) $s['student_id'] );
		$out[] = [
			'ts'       => (int) $s['slot_ts'],
			'date'     => wp_date( 'Y-m-d', (int) $s['slot_ts'], $tz ),
			'time'     => wp_date( 'g:i a', (int) $s['slot_ts'], $tz ),
			'reviewer' => $r['name'],
			'email'    => $r['email'],
			'mode'     => 'zoom' === $r['mode'] ? 'Zoom' : 'In the room',
			'room'     => 'zoom' === $r['mode'] ? (int) $r['room'] : '',
			'table'    => $r['tbl'],
			'student'  => $stu ? $stu->display_name : 'A student',
			'semail'   => $stu ? $stu->user_email : '',
			'note'     => $s['note'],
			'in'       => $s['checked_in'] ? wp_date( 'g:i a', strtotime( $s['checked_in'] . ' UTC' ), $tz ) : '',
			'sort'     => 'zoom' === $r['mode'] ? sprintf( 'Reviewer Room %05d', (int) $r['room'] ) : ( '' !== $r['tbl'] ? $r['tbl'] : $r['name'] ),
		];
	}
	usort( $out, fn( $a, $b ) => $a['ts'] <=> $b['ts'] ?: strnatcasecmp( $a['sort'], $b['sort'] ) ?: strcasecmp( $a['reviewer'], $b['reviewer'] ) );
	return $out;
}

/** The printable run-of-show: a plain page (no admin menus), sorted by time then Reviewer Room or table. */
function cic_rev_print( array $row ) {
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	$rows = cic_rev_run_rows( $row );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html( 'Run-of-show: ' . $row['title'] ) . '</title>';
	echo '<style>body{font:14px/1.4 Arial,Helvetica,sans-serif;color:#000;margin:24px}h1{font-size:22px;margin:0 0 4px}p{margin:0 0 12px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #444;padding:6px 8px;text-align:left;vertical-align:top}th{background:#eee}.box{width:18px;height:18px;border:1px solid #000;display:inline-block}@media print{.noprint{display:none}body{margin:0}}</style></head><body>';
	echo '<h1>' . esc_html( $row['title'] ) . '</h1><p>' . esc_html( wp_date( 'l, F j, Y', (int) $row['start_ts'], cic_ev_tz() ) . ' · ' . cic_rev_time( $row ) . ( '' !== trim( (string) $row['loc'] ) ? ' · ' . $row['loc'] : '' ) ) . '</p>';
	echo '<p class="noprint"><button onclick="window.print()">Print</button></p>';
	echo '<table><thead><tr><th>Time</th><th>Where</th><th>Reviewer</th><th>Student</th><th>Here</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$where = 'Zoom' === $r['mode'] ? 'Reviewer Room ' . max( 1, (int) $r['room'] ) : ( '' !== $r['table'] ? $r['table'] : 'In the room' );
		echo '<tr><td>' . esc_html( $r['time'] ) . '</td><td>' . esc_html( $where ) . '</td><td>' . esc_html( $r['reviewer'] ) . '</td><td>' . esc_html( $r['student'] ) . '</td><td>' . ( '' !== $r['in'] ? esc_html( $r['in'] ) : '<span class="box"></span>' ) . '</td></tr>';
	}
	if ( ! $rows ) {
		echo '<tr><td colspan="5">No sessions are booked.</td></tr>';
	}
	echo '</tbody></table></body></html>';
}

/* The run-of-show is a plain page: it answers before WordPress draws the admin around it. */
add_action(
	'admin_init',
	function () {
		if ( empty( $_GET['print'] ) || 'cic-events' !== sanitize_key( $_GET['page'] ?? '' ) || 'reviews' !== sanitize_key( $_GET['tab'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only page for Administrators
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		$row = cic_rev_event( cic_rev_get_ev() );
		if ( ! $row || cic_rev_get_ev() !== $row['id'] ) {
			wp_die( 'No such Review Event.', 'Careers &amp; Industry', [ 'response' => 404 ] );
		}
		cic_rev_print( $row );
		exit;
	}
);

/* Download CSV: one row for each booked session, and one for each approved Reviewer with none. */
add_action(
	'admin_post_cic_rev_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_rev_csv' );
		$row = cic_rev_event( cic_rev_get_ev() );
		if ( ! $row || cic_rev_get_ev() !== $row['id'] ) {
			wp_die( 'No such Review Event.', 'Careers &amp; Industry', [ 'response' => 404 ] );
		}
		$rows = cic_rev_run_rows( $row );
		$have = [];
		foreach ( cic_rev_sessions_of( $row['id'] ) as $s ) {
			$have[ (int) $s['reviewer_id'] ] = true;
		}
		foreach ( cic_rev_approved( $row['id'] ) as $r ) {
			if ( empty( $have[ (int) $r['id'] ] ) ) {
				$rows[] = [
					'date'     => '',
					'time'     => '',
					'reviewer' => $r['name'],
					'email'    => $r['email'],
					'mode'     => 'zoom' === $r['mode'] ? 'Zoom' : 'In the room',
					'room'     => 'zoom' === $r['mode'] ? (int) $r['room'] : '',
					'table'    => $r['tbl'],
					'student'  => '',
					'semail'   => '',
					'note'     => '',
					'in'       => '',
				];
			}
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="portfolio-reviews-' . wp_date( 'Y-m-d', (int) $row['start_ts'], cic_ev_tz() ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Date', 'Time', 'Reviewer', 'Reviewer email', 'Reviewer Mode', 'Reviewer Room', 'Table', 'Student', 'Student email', 'Note', 'Checked in' ] );
		foreach ( $rows as $r ) {
			fputcsv( $out, array_map( 'cic_csv_safe', [ $r['date'], $r['time'], $r['reviewer'], $r['email'], $r['mode'], $r['room'], $r['table'], $r['student'], $r['semail'], $r['note'], $r['in'] ] ) );
		}
		fclose( $out );
		exit;
	}
);

/* ---------- Settings › Expertise Areas and Session Survey ---------- */

/** Settings › Expertise Areas: the list Reviewers pick from, one per line. */
function cic_rev_areas_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap cic-admin"><h1>Expertise Areas</h1><p class="description" style="max-width:720px">The areas a Reviewer picks from when they sign up, and a student filters by when they look for a Reviewer. One area on each line. Taking one away doesn’t change sign-ups already made.</p>';
	echo '<form method="post" action="' . esc_url( cic_admin_url( 'cic-settings', 'review-areas' ) ) . '">';
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'cic_rev_areas' ) ) . '"><input type="hidden" name="cic_rev_do" value="areas">';
	echo '<p><label for="rev-areas" class="screen-reader-text">Expertise Areas, one on each line</label><textarea id="rev-areas" name="areas" rows="16" cols="50" class="large-text" style="max-width:420px">' . esc_textarea( implode( "\n", cic_rev_areas() ) ) . '</textarea></p>';
	echo '<p><button class="button button-primary">Save areas</button> <span class="description">Up to 40 areas, 40 characters each. Empty the box to go back to the starting list.</span></p></form></div>';
}

/** One row of the survey editor. $k is the row's key in the posted form; $q a question. */
function cic_rev_survey_row( $k, array $q ): string {
	$n      = 'q[' . $k . ']';
	$types  = [
		'rating' => 'Rating, 1 to 5',
		'yesno'  => 'Yes or no',
		'choice' => 'Pick one',
		'short'  => 'Short answer',
		'long'   => 'Long answer',
	];
	$who    = [
		'student'  => 'Students',
		'reviewer' => 'Reviewers',
		'both'     => 'Both',
	];
	$locked = '' !== $q['builtin'];
	$h      = '<li class="cic-sv__row" data-cic-sv-row' . ( $locked ? ' data-builtin="' . esc_attr( $q['builtin'] ) . '"' : '' ) . '>';
	$h     .= '<input type="hidden" name="' . $n . '[id]" value="' . esc_attr( $q['id'] ) . '">';
	$h     .= '<span class="cic-sv__grip" data-cic-sv-grip aria-hidden="true" title="Drag to reorder">⠿</span>';
	$h     .= '<div class="cic-sv__main"><p><label>Question wording<br><input type="text" class="large-text" maxlength="255" data-sv="label" name="' . $n . '[label]" value="' . esc_attr( $q['label'] ) . '"></label></p>';
	$h     .= '<p class="cic-sv__fields"><label>Type <select data-sv="type" name="' . $n . '[type]"' . ( $locked ? ' disabled' : '' ) . '>';
	foreach ( $types as $v => $t ) {
		$h .= '<option value="' . esc_attr( $v ) . '"' . selected( $q['type'], $v, false ) . '>' . esc_html( $t ) . '</option>';
	}
	$h .= '</select></label> ';
	$h .= '<label>Asked of <select data-sv="who" name="' . $n . '[who]"' . ( $locked ? ' disabled' : '' ) . '>';
	foreach ( $who as $v => $t ) {
		$h .= '<option value="' . esc_attr( $v ) . '"' . selected( $q['who'], $v, false ) . '>' . esc_html( $t ) . '</option>';
	}
	$h .= '</select></label> ';
	$h .= '<label><input type="checkbox" name="' . $n . '[required]" value="1"' . checked( ! empty( $q['required'] ), true, false ) . '> Required</label></p>';
	$h .= '<p class="cic-sv__opts"' . ( 'choice' === $q['type'] ? '' : ' hidden' ) . '><label>Choices, one on each line (2 to 10)<br><textarea rows="4" class="large-text" data-sv="options" name="' . $n . '[options]">' . esc_textarea( implode( "\n", (array) $q['options'] ) ) . '</textarea></label></p>';
	if ( $locked ) {
		$h .= '<p class="description">Built in: you can reword it and move it, but not delete it or change what it asks.</p>';
	}
	$h .= '</div><div class="cic-sv__btns"><button type="button" class="button" data-cic-sv-up aria-label="' . esc_attr( 'Move up: ' . $q['label'] ) . '">Move up</button> <button type="button" class="button" data-cic-sv-down aria-label="' . esc_attr( 'Move down: ' . $q['label'] ) . '">Move down</button>';
	if ( ! $locked ) {
		$h .= ' <button type="button" class="button-link-delete button" data-cic-sv-del aria-label="' . esc_attr( 'Delete: ' . $q['label'] ) . '">Delete</button>';
	}
	return $h . '</div></li>';
}

/** Settings › Session Survey: add, reword, reorder and delete questions. */
function cic_rev_survey_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$key   = 'cic_rev_survey_draft_' . get_current_user_id();
	$draft = get_transient( $key ); // staff's edits from a save that had errors
	if ( is_array( $draft ) ) {
		delete_transient( $key );
	}
	$list = is_array( $draft ) ? $draft : cic_rev_survey_questions();
	echo '<div class="wrap cic-admin"><h1>Session Survey</h1><p class="description" style="max-width:720px">The short survey students and Reviewers answer after a review. Drag a question, or use Move up and Move down, to change the order. A question’s wording can change at any time; answers already given keep the wording they were given under.</p>';
	echo '<form method="post" id="cic-sv" data-cic-survey action="' . esc_url( cic_admin_url( 'cic-settings', 'review-survey' ) ) . '">';
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'cic_rev_survey' ) ) . '"><input type="hidden" name="cic_rev_do" value="survey">';
	echo '<ol class="cic-sv" data-cic-sv-list>';
	foreach ( array_values( $list ) as $i => $q ) {
		echo cic_rev_survey_row( 'r' . $i, $q ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built
	}
	echo '</ol>';
	$blank = [
		'id'       => '',
		'who'      => 'both',
		'type'     => 'short',
		'label'    => '',
		'options'  => [],
		'required' => false,
		'builtin'  => '',
	];
	echo '<template id="cic-sv-new">' . cic_rev_survey_row( '__K__', $blank ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built
	echo '<p><button type="button" class="button" data-cic-sv-add>Add question</button> <button class="button button-primary">Save survey</button></p></form></div>';
}

/* ---------- The dashboard card ---------- */

/** What the dashboard shows of Portfolio reviews: upcoming events, those with alerts, and Reviewers waiting. */
function cic_rev_dash(): array {
	global $wpdb;
	$t  = cic_rev_tables()['events'];
	$tr = cic_rev_tables()['reviewers'];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	$events  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, status FROM $t WHERE status <> 'cancelled' AND IF( end_ts > start_ts, end_ts, start_ts ) >= %d", time() - 2 * HOUR_IN_SECONDS ), ARRAY_A );
	$waiting = array_map( 'strval', (array) $wpdb->get_col( "SELECT DISTINCT event_id FROM $tr WHERE status = 'pending'" ) );
	// phpcs:enable
	$alerts = 0;
	$need   = 0;
	$people = 0;
	foreach ( $events as $e ) {
		$flag    = in_array( $e['status'], [ 'moved', 'missing' ], true );
		$wait    = in_array( $e['id'], $waiting, true );
		$alerts += $flag ? 1 : 0;
		$people += $wait ? 1 : 0;
		$need   += $flag || $wait ? 1 : 0;
	}
	return [
		'events' => count( $events ),
		'need'   => $need,
		'alerts' => $alerts,
		'people' => $people,
	];
}
