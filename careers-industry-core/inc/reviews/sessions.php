<?php
/**
 * Portfolio reviews: Slots and the rules for booking a Review Session. The first functions are pure (no database), so
 * dev/checks.php can test them; the ones from cic_rev_session() down read and write the Review Sessions.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Slot starts of a Review Event, as Unix timestamps. Slots step by length + gap from the start, and only whole Slots
 * are kept. A Review Event with no end lasts two hours; an all-day one runs 9 am to 5 pm on its start date.
 *
 * @param int          $start   The event's start.
 * @param int          $end     The event's end (0 or not after the start: no end).
 * @param bool         $allday  Whether it is an all-day event.
 * @param int          $len_min Slot length in minutes.
 * @param int          $gap_min Gap between Slots in minutes.
 * @param DateTimeZone $tz      The site's time zone.
 * @return int[]
 */
function cic_rev_slots( int $start, int $end, bool $allday, int $len_min, int $gap_min, DateTimeZone $tz ): array {
	if ( $allday ) {
		$day   = wp_date( 'Y-m-d', $start, $tz );
		$start = ( new DateTimeImmutable( $day . ' 09:00', $tz ) )->getTimestamp();
		$end   = ( new DateTimeImmutable( $day . ' 17:00', $tz ) )->getTimestamp();
	} elseif ( $end <= $start ) {
		$end = $start + 7200;
	}
	$len  = max( 1, $len_min ) * 60;
	$step = $len + max( 0, $gap_min ) * 60;
	$out  = [];
	for ( $s = $start; $s + $len <= $end; $s += $step ) {
		$out[] = $s;
	}
	return $out;
}

/**
 * When booking opens and closes for a Review Event (Reviewer sign-up closes at the same moment as booking).
 *
 * @param int   $start    The event's start.
 * @param array $settings The event's settings: book_days (days before) and close_hours (hours before).
 * @return array book_open, close (Unix timestamps)
 */
function cic_rev_windows( int $start, array $settings ): array {
	return [
		'book_open' => $start - (int) $settings['book_days'] * 86400,
		'close'     => $start - (int) $settings['close_hours'] * 3600,
	];
}

/**
 * Order Reviewers for a student: most matching Expertise Areas first, then most open Slots, then name. Reviewers with
 * no open Slot go last. Each one gains `match`.
 *
 * @param array[] $reviewers Each has name, areas (string[]) and open (int).
 * @param string[] $areas    The Expertise Areas the student picked.
 * @return array[]
 */
function cic_rev_rank( array $reviewers, array $areas ): array {
	foreach ( $reviewers as &$r ) {
		$r['match'] = count( array_intersect( (array) $r['areas'], $areas ) );
	}
	unset( $r );
	usort(
		$reviewers,
		fn( $a, $b ) => [ (int) ( $a['open'] <= 0 ), $b['match'], $b['open'], $a['name'] ] <=> [ (int) ( $b['open'] <= 0 ), $a['match'], $a['open'], $b['name'] ]
	);
	return $reviewers;
}

/**
 * Whether a student may book a Slot. Returns '' when it is fine, otherwise the first rule broken: not_open, closed,
 * reviewer, slot, taken, limit, overlap, portfolio, note.
 *
 * @param array $ctx now, windows, slot, len_min, reviewer (status, slots), taken, mine, per_student, has_portfolio, note, and
 *                   optionally staff (true for a booking made by staff: it skips not_open, closed, limit, portfolio and note).
 * @return string
 */
function cic_rev_book_check( array $ctx ): string {
	$slot  = (int) $ctx['slot'];
	$staff = ! empty( $ctx['staff'] ); // a booking made by staff (a walk-in): the student's own rules don't apply
	if ( ! $staff && $ctx['now'] < $ctx['windows']['book_open'] ) {
		return 'not_open';
	}
	if ( ! $staff && $ctx['now'] > $ctx['windows']['close'] ) {
		return 'closed';
	}
	if ( 'approved' !== $ctx['reviewer']['status'] ) {
		return 'reviewer';
	}
	if ( ! in_array( $slot, array_map( 'intval', $ctx['reviewer']['slots'] ), true ) ) {
		return 'slot';
	}
	if ( in_array( $slot, array_map( 'intval', $ctx['taken'] ), true ) ) {
		return 'taken';
	}
	if ( ! $staff && count( $ctx['mine'] ) >= (int) $ctx['per_student'] ) {
		return 'limit';
	}
	foreach ( $ctx['mine'] as $m ) {
		if ( abs( $slot - (int) $m ) < (int) $ctx['len_min'] * 60 ) {
			return 'overlap';
		}
	}
	if ( ! $staff && empty( $ctx['has_portfolio'] ) ) {
		return 'portfolio';
	}
	if ( ! $staff && '' === trim( (string) $ctx['note'] ) ) {
		return 'note';
	}
	return '';
}

/* ---------- Review Sessions: booking, editing, cancelling ---------- */

/** What a student is told for each rule cic_rev_book_check() can report. */
function cic_rev_book_message( $code, $per_student = 1 ) {
	$per = max( 1, (int) $per_student );
	return [
		'not_open'  => 'Booking for this event hasn’t opened yet.',
		'closed'    => 'Booking for this event has closed.',
		'reviewer'  => 'That reviewer isn’t taking bookings.',
		'slot'      => 'That time isn’t offered. Pick another.',
		'taken'     => 'That time was just taken. Pick another.',
		'limit'     => 1 === $per ? 'You can have one review at this event. Cancel yours to book another.' : 'You can have up to ' . $per . ' reviews at this event. Cancel one to book another.',
		'overlap'   => 'That time overlaps another review you booked.',
		'portfolio' => 'Add a link to your portfolio, or share your portfolio PDF.',
		'note'      => 'Add a short note about what you want feedback on.',
	][ $code ] ?? 'That time can’t be booked.';
}

/** Whether a student has a portfolio PDF stored. */
function cic_rev_has_portfolio_file( $uid ) {
	return ! empty( cic_files( $uid )['portfolio']['file'] );
}

/**
 * Clean what a student shares with a Reviewer: Expertise Areas, a note (up to 1000 characters), an https link and whether
 * to share their portfolio PDF. Returns [ clean, errors ]; errors are keyed by field (note, url, pdf, portfolio).
 */
function cic_rev_share_clean( $student_id, array $in ) {
	$errors = [];
	$areas  = array_values( array_intersect( cic_rev_areas(), array_map( 'strval', (array) ( $in['areas'] ?? [] ) ) ) );
	$note   = trim( str_replace( "\r", '', sanitize_textarea_field( (string) ( $in['note'] ?? '' ) ) ) );
	$url    = trim( (string) ( $in['url'] ?? '' ) );
	$pdf    = ! in_array( $in['pdf'] ?? false, [ false, 'false', 0, '0', '', null ], true );
	if ( '' === $note ) {
		$errors['note'] = cic_rev_book_message( 'note' );
	} elseif ( mb_strlen( $note ) > 1000 ) {
		$errors['note'] = 'Keep your note under 1,000 characters.';
	}
	if ( '' !== $url ) {
		$clean_url = esc_url_raw( $url, [ 'https' ] );
		if ( '' === $clean_url || strlen( $clean_url ) > 500 ) {
			$errors['url'] = 'Add a link that starts with https://';
		} else {
			$url = $clean_url;
		}
	}
	if ( $pdf && ! cic_rev_has_portfolio_file( $student_id ) && '' !== $url && ! isset( $errors['url'] ) ) {
		$pdf = false; // no PDF to share, but a link is given: share the link (the page's default can't know the file is gone)
	}
	if ( $pdf && ! cic_rev_has_portfolio_file( $student_id ) ) {
		$errors['pdf'] = 'Upload a portfolio PDF on your account page first.';
	} elseif ( ! $pdf && '' === $url ) {
		$errors['portfolio'] = cic_rev_book_message( 'portfolio' );
	}
	return [
		[
			'areas' => $areas,
			'note'  => $note,
			'url'   => $url,
			'pdf'   => $pdf,
		],
		$errors,
	];
}

/** A Review Session row by ID, or null. */
function cic_rev_session( $sid ) {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $sid ), ARRAY_A ) ?: null;
}

/** The Slot starts of a student's booked Review Sessions at one Review Event. */
function cic_rev_student_slots( $student_id, $event_id ) {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT slot_ts FROM $t WHERE student_id = %d AND event_id = %s AND status = 'booked'", $student_id, $event_id ) ) );
}

/** Whether a person is an approved student (the only people who book). */
function cic_rev_is_student( $uid ) {
	return $uid > 0 && 'student' === cic_user_kind( $uid ) && 'approved' === cic_user_status( $uid );
}

/**
 * Book a Slot for a student. $share is [ areas, note, url, pdf ]. It holds the event's lock (the same one Reviewers' times
 * are saved under), rebuilds every fact from the database inside it and checks the rules, so two students clicking the same
 * Slot at once get exactly one booking, and a Slot just unticked can't be booked. Returns the Review Session's ID.
 *
 * $staff is for staff adding a student (a walk-in): it skips the opening and closing times, the limit per student and the
 * portfolio and note, never that the Reviewer is approved, the Slot is offered and free, and the student isn't already
 * booked at that time.
 */
function cic_rev_book( int $student_id, int $reviewer_id, int $slot_ts, array $share, bool $staff = false ) {
	global $wpdb;
	if ( ! cic_rev_is_student( $student_id ) ) {
		return new WP_Error( 'cic_rev_forbidden', 'Only approved students can book a review.', [ 'status' => 403 ] );
	}
	$r = cic_rev_reviewer( $reviewer_id );
	if ( ! $r || ! cic_rev_event( $r['event_id'] ) ) {
		return new WP_Error( 'cic_rev_none', 'No such reviewer.', [ 'status' => 404 ] );
	}
	[ $clean, $errors ] = cic_rev_share_clean( $student_id, $share );
	if ( $staff ) {
		unset( $errors['portfolio'] ); // a walk-in needs neither a portfolio nor a note
		if ( '' === $clean['note'] ) {
			unset( $errors['note'] );
		}
	}
	if ( $errors ) {
		return cic_bad( reset( $errors ), $errors );
	}
	$lock = 'rev_book_' . $r['event_id'];
	if ( ! cic_lock( $lock, 10 ) ) {
		return new WP_Error( 'cic_rev_busy', 'A lot of people are booking right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		$r   = cic_rev_reviewer( $reviewer_id ); // from here on, only what the database says now
		$row = $r ? cic_rev_event( $r['event_id'] ) : null;
		if ( ! $r || ! $row || 'active' !== $row['status'] ) {
			return cic_bad( 'This event isn’t taking bookings.' );
		}
		$set  = $row['settings'];
		$ctx  = [
			'now'           => time(),
			'windows'       => cic_rev_windows( (int) $row['start_ts'], $set ),
			'slot'          => $slot_ts,
			'len_min'       => max( 1, (int) $set['len'] ),
			'reviewer'      => [
				'status' => $r['status'],
				'slots'  => cic_rev_offered( $r ),
			],
			'taken'         => cic_rev_booked( (int) $r['id'] ),
			'mine'          => cic_rev_student_slots( $student_id, $r['event_id'] ),
			'per_student'   => max( 1, (int) $set['per_student'] ),
			'has_portfolio' => $clean['pdf'] || '' !== $clean['url'],
			'note'          => $clean['note'],
			'staff'         => $staff,
		];
		$code = cic_rev_book_check( $ctx );
		if ( '' !== $code ) {
			return cic_bad( cic_rev_book_message( $code, $ctx['per_student'] ), in_array( $code, [ 'note', 'portfolio' ], true ) ? [ $code => cic_rev_book_message( $code ) ] : [] );
		}
		$now = current_time( 'mysql', true );
		$ok  = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			cic_rev_tables()['sessions'],
			[
				'event_id'    => $r['event_id'],
				'reviewer_id' => (int) $r['id'],
				'student_id'  => $student_id,
				'slot_ts'     => $slot_ts,
				'status'      => 'booked',
				'areas'       => wp_json_encode( $clean['areas'] ),
				'note'        => $clean['note'],
				'url'         => $clean['url'],
				'pdf'         => $clean['pdf'] ? 1 : 0,
				'created'     => $now,
				'updated'     => $now,
			]
		);
		if ( ! $ok ) {
			return new WP_Error( 'cic_rev_save', 'Your booking couldn’t be saved. Please try again.', [ 'status' => 500 ] );
		}
		$sid = (int) $wpdb->insert_id;
	} finally {
		cic_unlock( $lock );
	}
	cic_log( 'rev_book', $student_id, 'Review Session #' . $sid . ' at ' . $row['title'] );
	do_action( 'cic_rev_booked', $sid );
	return $sid;
}

/** Change what a student shares in a Review Session. Only its student may, until the Slot starts. */
function cic_rev_session_update( int $sid, int $uid, array $share ) {
	global $wpdb;
	$s = cic_rev_session( $sid );
	if ( ! $s || $uid <= 0 || (int) $s['student_id'] !== $uid || 'booked' !== $s['status'] ) {
		return new WP_Error( 'cic_rev_none', 'No such review.', [ 'status' => 404 ] );
	}
	if ( time() >= (int) $s['slot_ts'] ) {
		return cic_bad( 'This review has started, so it can’t be changed.' );
	}
	[ $clean, $errors ] = cic_rev_share_clean( $uid, $share );
	if ( $errors ) {
		return cic_bad( reset( $errors ), $errors );
	}
	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		cic_rev_tables()['sessions'],
		[
			'areas'   => wp_json_encode( $clean['areas'] ),
			'note'    => $clean['note'],
			'url'     => $clean['url'],
			'pdf'     => $clean['pdf'] ? 1 : 0,
			'updated' => current_time( 'mysql', true ),
		],
		[ 'id' => $sid ]
	);
	return true;
}

/**
 * Cancel a Review Session. $by is 'student' (its student, until booking closes), 'reviewer' (its Reviewer, by account, or
 * by the token of a Reviewer without one) or 'staff' (an Administrator); the last two any time before the Slot. Fires
 * cic_rev_cancelled.
 */
function cic_rev_cancel( int $sid, int $actor_uid, string $by, string $token = '' ) {
	$s   = cic_rev_session( $sid );
	$row = $s ? cic_rev_event( $s['event_id'] ) : null;
	if ( ! $s || ! $row ) {
		return new WP_Error( 'cic_rev_none', 'No such review.', [ 'status' => 404 ] );
	}
	$now = time();
	if ( 'student' === $by ) {
		$allowed = $actor_uid > 0 && (int) $s['student_id'] === $actor_uid;
	} elseif ( 'reviewer' === $by ) {
		$allowed = cic_rev_reviewer_can( (int) $s['reviewer_id'], $actor_uid, $token );
	} elseif ( 'staff' === $by ) {
		$allowed = $actor_uid > 0 && user_can( $actor_uid, 'manage_options' );
	} else {
		$allowed = false;
	}
	if ( ! $allowed ) {
		return new WP_Error( 'cic_rev_forbidden', 'This link doesn’t work.', [ 'status' => $actor_uid ? 403 : 401 ] );
	}
	if ( 'booked' !== $s['status'] ) {
		return cic_bad( 'This review is already cancelled.' );
	}
	if ( 'student' === $by && $now > cic_rev_windows( (int) $row['start_ts'], $row['settings'] )['close'] ) {
		return cic_bad( 'It’s too late to cancel here. Write to your reviewer or Industry Relations.' );
	}
	if ( $now >= (int) $s['slot_ts'] ) {
		return cic_bad( 'This review has already started.' );
	}
	if ( ! cic_rev_mark_cancelled( $sid, $by ) ) {
		return cic_bad( 'This review is already cancelled.' );
	}
	cic_log( 'rev_cancel', (int) $s['student_id'], 'Review Session #' . $sid . ' cancelled by ' . $by );
	return true;
}

/** Mark a booked Review Session cancelled (the time is free again) and tell the rest of the site. Returns whether it changed. */
function cic_rev_mark_cancelled( $sid, $by ) {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// seq counts the changes the calendar invite has gone through: the cancellation must outrank every earlier invite
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$n = $wpdb->query( $wpdb->prepare( "UPDATE $t SET status = 'cancelled', cancelled_by = %s, seq = seq + 1, updated = %s WHERE id = %d AND status = 'booked'", in_array( $by, [ 'student', 'reviewer', 'staff' ], true ) ? $by : '', current_time( 'mysql', true ), (int) $sid ) );
	if ( $n ) {
		do_action( 'cic_rev_cancelled', (int) $sid, $by );
	}
	return (bool) $n;
}

/** Where a student whose Review Session its Reviewer cancelled goes to book another time: the Review Event's page, at the Reviewers. */
function cic_rev_rebook_url( int $sid ): string {
	$s   = cic_rev_session( $sid );
	$row = $s ? cic_rev_event( $s['event_id'] ) : null;
	return $row ? cic_rev_url( $row ) . '#book' : '';
}

/* ---------- Waitlist: a full Review Event tells students when a time opens ---------- */

/** Whether a student is on an event's waitlist. */
function cic_rev_wait_has( $event_id, $uid ) {
	global $wpdb;
	$t = cic_rev_tables()['waitlist'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE event_id = %s AND user_id = %d", $event_id, $uid ) );
}

/**
 * Put a student on a full Review Event's waitlist. Only while booking is open and the event has no open Slot (under the
 * booking lock, so a time can't be taken or freed between the check and the join). Joining twice is fine.
 */
function cic_rev_wait_join( string $event_id, int $uid ) {
	global $wpdb;
	if ( ! cic_rev_is_student( $uid ) ) {
		return new WP_Error( 'cic_rev_forbidden', 'Only approved students can join the waitlist.', [ 'status' => 403 ] );
	}
	$row = cic_rev_event( $event_id );
	if ( ! $row || 'active' !== $row['status'] ) {
		return new WP_Error( 'cic_rev_none', 'No such review event.', [ 'status' => 404 ] );
	}
	$w   = cic_rev_windows( (int) $row['start_ts'], $row['settings'] );
	$now = time();
	if ( $now < $w['book_open'] || $now > $w['close'] ) {
		return cic_bad( 'Booking for this event isn’t open.' );
	}
	$lock = 'rev_book_' . $event_id;
	if ( ! cic_lock( $lock, 10 ) ) {
		return new WP_Error( 'cic_rev_busy', 'A lot of people are booking right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		if ( cic_rev_event_open( $event_id ) > 0 ) {
			return cic_bad( 'There are times open. Book one instead.' );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . cic_rev_tables()['waitlist'] . ' (event_id, user_id, created) VALUES (%s, %d, %s)', $event_id, $uid, current_time( 'mysql', true ) ) );
	} finally {
		cic_unlock( $lock );
	}
	cic_log( 'rev_wait', $uid, 'Waitlist for ' . $row['title'] );
	return true;
}

/** Take a student off an event's waitlist. */
function cic_rev_wait_leave( string $event_id, int $uid ): void {
	global $wpdb;
	$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		cic_rev_tables()['waitlist'],
		[
			'event_id' => $event_id,
			'user_id'  => $uid,
		]
	);
}

/**
 * A time may have opened at a Review Event (a cancellation, or new Availability). If booking is open and a time is open,
 * tell everyone on the waitlist who hasn't been told in the last hour (and isn't already at their limit): fires
 * cic_rev_notify_wait with the event and the user IDs, and marks them told.
 */
function cic_rev_slot_opened( string $event_id ): void {
	global $wpdb;
	$row = cic_rev_event( $event_id );
	if ( ! $row || 'active' !== $row['status'] ) {
		return;
	}
	$w   = cic_rev_windows( (int) $row['start_ts'], $row['settings'] );
	$now = time();
	if ( $now < $w['book_open'] || $now > $w['close'] || cic_rev_event_open( $event_id ) < 1 ) {
		return;
	}
	$t = cic_rev_tables()['waitlist'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $t WHERE event_id = %s AND ( notified IS NULL OR notified <= %s ) ORDER BY id", $event_id, gmdate( 'Y-m-d H:i:s', $now - HOUR_IN_SECONDS ) ) ) );
	$per = max( 1, (int) $row['settings']['per_student'] );
	$ids = array_values( array_filter( $ids, fn( $u ) => cic_rev_is_student( $u ) && count( cic_rev_student_slots( $u, $event_id ) ) < $per ) );
	if ( ! $ids ) {
		return;
	}
	$wpdb->query( $wpdb->prepare( "UPDATE $t SET notified = %s WHERE event_id = %s AND user_id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( [ gmdate( 'Y-m-d H:i:s', $now ), $event_id ], $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	do_action( 'cic_rev_notify_wait', $event_id, $ids );
}

add_action(
	'cic_rev_cancelled',
	function ( $sid ) {
		$s = cic_rev_session( (int) $sid );
		if ( $s ) {
			cic_rev_slot_opened( $s['event_id'] );
		}
	}
);
add_action(
	'cic_rev_slots_added',
	function ( $event_id ) {
		cic_rev_slot_opened( (string) $event_id );
	}
);
add_action(
	'cic_rev_reviewer_status',
	function ( $rid, $status ) {
		$r = 'approved' === $status ? cic_rev_reviewer( (int) $rid ) : null;
		if ( $r ) {
			cic_rev_slot_opened( $r['event_id'] );
		}
	},
	10,
	2
);
// a student who books is no longer waiting
add_action(
	'cic_rev_booked',
	function ( $sid ) {
		$s = cic_rev_session( (int) $sid );
		if ( $s ) {
			cic_rev_wait_leave( $s['event_id'], (int) $s['student_id'] );
		}
	}
);

/* ---------- The booked Reviewer opens the student's portfolio ---------- */

/** How long after its Slot a Reviewer can still open the portfolio of a booked student. */
const CIC_REV_PORTFOLIO_DAYS = 14;

/** Whether a booked Review Session still shares the portfolio PDF: booked, shared, and its Slot ended within the last 14 days or is ahead. */
function cic_rev_portfolio_open( array $s ) {
	if ( 'booked' !== $s['status'] || ! (int) $s['pdf'] ) {
		return false;
	}
	$row = cic_rev_event( $s['event_id'] );
	if ( ! $row ) {
		return false;
	}
	$ends = (int) $s['slot_ts'] + max( 1, (int) $row['settings']['len'] ) * 60;
	return time() <= $ends + CIC_REV_PORTFOLIO_DAYS * DAY_IN_SECONDS;
}

/** Whether a Reviewer has agreed to the student information terms (current version): by account, or once on the sign-up for one without an account. */
function cic_rev_terms_ok( array $r ) {
	if ( (int) $r['user_id'] > 0 ) {
		return function_exists( 'cic_student_terms_ok' ) && cic_student_terms_ok( (int) $r['user_id'] );
	}
	return defined( 'CIC_STUDENT_TERMS_VERSION' ) && '' !== (string) $r['terms'] && CIC_STUDENT_TERMS_VERSION === (string) $r['terms'];
}

/** Whether a no-account Reviewer may open a session's portfolio: approved, terms agreed, and the session still shares it. */
function cic_rev_token_portfolio_ok( array $r, array $s ) {
	return 0 === (int) $r['user_id'] && '' !== (string) $r['token'] && 'approved' === $r['status'] && cic_rev_terms_ok( $r ) && cic_rev_portfolio_open( $s );
}

/** Whether this signed-in Reviewer may open this student's portfolio: booked with them, the PDF shared, in the window, and the student information terms agreed. */
function cic_rev_can_view_portfolio( $viewer, $owner ) {
	global $wpdb;
	if ( $viewer <= 0 || $owner <= 0 || ! cic_rev_account_ok( $viewer ) || ! function_exists( 'cic_student_terms_ok' ) || ! cic_student_terms_ok( $viewer ) ) {
		return false;
	}
	$s = cic_rev_tables()['sessions'];
	$r = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT s.* FROM $s s JOIN $r r ON r.id = s.reviewer_id WHERE r.user_id = %d AND r.status = 'approved' AND s.student_id = %d AND s.status = 'booked' AND s.pdf = 1", $viewer, $owner ), ARRAY_A );
	foreach ( $rows as $x ) {
		if ( cic_rev_portfolio_open( $x ) ) {
			return true;
		}
	}
	return false;
}

add_filter(
	'cic_file_can_view',
	function ( $ok, $viewer, $owner, $slot ) {
		return $ok || ( 'portfolio' === $slot && cic_rev_can_view_portfolio( (int) $viewer, (int) $owner ) );
	},
	10,
	4
);

/** A link, good for 10 minutes, that opens the portfolio of a session's student for the Reviewer who has no account (the session's token route issues it). */
function cic_rev_portfolio_link( array $s ) {
	$url = cic_file_url( (int) $s['student_id'], 'portfolio' );
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
	return add_query_arg(
		[
			'rs' => (int) $s['id'],
			'rv' => cic_sign( 'filerev|' . (int) $s['id'] . '|' . (int) $s['student_id'] . '|' . (int) ( $q['e'] ?? 0 ) ),
		],
		$url
	);
}

/** The file route lets a signed-out visitor through only with a link cic_rev_portfolio_link() issued, for a session that still shares. */
add_filter(
	'cic_file_anon_ok',
	function ( $ok, $owner, $slot, $exp, $sid, $sig ) {
		$s = $sid > 0 ? cic_rev_session( $sid ) : null;
		$r = $s ? cic_rev_reviewer( (int) $s['reviewer_id'] ) : null;
		return $ok || ( 'portfolio' === $slot && $s && $r && (int) $s['student_id'] === (int) $owner && cic_rev_token_portfolio_ok( $r, $s )
			&& cic_verify( 'filerev|' . (int) $sid . '|' . (int) $owner . '|' . (int) $exp, $sig ) );
	},
	10,
	6
);

/* ---------- What each side is shown ---------- */

/** A Slot as a short line in the site's time: "Thu, Dec 3 · 5:20 pm". */
function cic_rev_slot_label( $ts ) {
	return wp_date( 'D, M j', (int) $ts, cic_ev_tz() ) . ' · ' . wp_date( 'g:i a', (int) $ts, cic_ev_tz() );
}

/**
 * Where a Review Session happens, as the pages show it: on Zoom in the Reviewer's room, or at the event's place. It never
 * holds the Event Zoom Link; emails and invites use cic_rev_where() (notify.php) for that.
 */
function cic_rev_where_page( array $reviewer, array $row ) {
	if ( 'zoom' === $reviewer['mode'] ) {
		return 'On Zoom, Reviewer Room ' . max( 1, (int) $reviewer['room'] );
	}
	return '' !== trim( (string) $row['loc'] ) ? $row['loc'] : 'In person';
}

/**
 * The Event Zoom Link, for a person's own Review Session on Zoom (the signed-in account pages, in answers that are never
 * cached). '' for an in-person session or while staff haven't added the link. Never part of a public page or the public API.
 */
function cic_rev_zoom_for( array $reviewer, array $row ): string {
	return 'zoom' === $reviewer['mode'] ? trim( (string) $row['zoom'] ) : '';
}

/** A student's own booked Review Sessions (all events, or one), soonest first, for the account's Portfolio reviews tab and the event page. */
function cic_rev_student_sessions( $uid, $event_id = '' ) {
	global $wpdb;
	if ( $uid <= 0 ) {
		return [];
	}
	$t   = cic_rev_tables()['sessions'];
	$now = time();
	// booked ones, and the upcoming ones their Reviewer cancelled (so the student can see why and book another time)
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE student_id = %d AND ( status = 'booked' OR ( status = 'cancelled' AND cancelled_by = 'reviewer' AND slot_ts > %d ) ) AND ( %s = '' OR event_id = %s ) ORDER BY slot_ts", $uid, $now, $event_id, $event_id ), ARRAY_A );
	$have = [];
	foreach ( $rows as $s ) {
		if ( 'booked' === $s['status'] ) {
			$have[ $s['event_id'] ] = true;
		}
	}
	$out = [];
	// Review Notes: the student's own, never staff's (not even an Administrator acting as the student)
	$notes = function_exists( 'cic_rev_notes_for' ) && ! ( function_exists( 'cic_acting_admin' ) && cic_acting_admin() ) ? cic_rev_notes_for( array_column( $rows, 'id' ) ) : [];
	foreach ( $rows as $s ) {
		$row = cic_rev_event( $s['event_id'] );
		$rv  = cic_rev_reviewer( (int) $s['reviewer_id'] );
		if ( ! $row || ! $rv ) {
			continue;
		}
		$gone = 'booked' !== $s['status'];
		if ( $gone && ! empty( $have[ $s['event_id'] ] ) ) {
			continue; // they have booked another time at this event already
		}
		$len   = max( 1, (int) $row['settings']['len'] ) * 60;
		$out[] = [
			'id'        => (int) $s['id'],
			'status'    => $gone ? 'cancelled' : 'booked',
			'rebook'    => $gone ? cic_rev_rebook_url( (int) $s['id'] ) : '',
			'event'     => $row['title'],
			'eventUrl'  => cic_rev_url( $row ),
			'reviewer'  => $rv['name'],
			'org'       => trim( implode( ', ', array_filter( [ $rv['title'], $rv['org'] ] ) ) ),
			'ts'        => (int) $s['slot_ts'],
			'when'      => cic_rev_slot_label( $s['slot_ts'] ),
			'where'     => cic_rev_where_page( $rv, $row ),
			'zoom'      => $gone || (int) $s['slot_ts'] + $len < $now ? '' : cic_rev_zoom_for( $rv, $row ),
			'areas'     => array_values( (array) json_decode( (string) $s['areas'], true ) ),
			'note'      => $s['note'],
			'url'       => $s['url'],
			'pdf'       => (bool) $s['pdf'],
			'notes'     => $gone ? '' : (string) ( $notes[ (int) $s['id'] ] ?? '' ),
			'past'      => ! $gone && (int) $s['slot_ts'] + $len < $now,
			'canEdit'   => ! $gone && $now < (int) $s['slot_ts'],
			'canCancel' => ! $gone && $now <= cic_rev_windows( (int) $row['start_ts'], $row['settings'] )['close'],
		];
	}
	return $out;
}

/** The booked sessions of one Reviewer's sign-up, as the Reviewer sees them (the student's name, what they share, and a link to the portfolio when it is theirs to open). */
function cic_rev_reviewer_sessions( array $r ) {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	if ( 0 === (int) $r['user_id'] && ! cic_rev_terms_ok( $r ) ) {
		return []; // a Reviewer without an account sees no student's name, note or portfolio before agreeing to the terms
	}
	$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE reviewer_id = %d AND status = 'booked' ORDER BY slot_ts", $r['id'] ), ARRAY_A );
	$out   = [];
	$uid   = (int) $r['user_id'];
	$ev    = $uid > 0 ? cic_rev_event( $r['event_id'] ) : null; // the Event Zoom Link is shown to a Reviewer with an account, in their signed-in data
	$terms = $uid > 0 && function_exists( 'cic_student_terms_ok' ) && cic_student_terms_ok( $uid );
	$now   = time();
	foreach ( $rows as $s ) {
		$stu  = get_userdata( (int) $s['student_id'] );
		$open = cic_rev_portfolio_open( $s );
		$link = '';
		if ( $open && $uid > 0 && $terms ) {
			$link = cic_file_url( (int) $s['student_id'], 'portfolio' );
		} elseif ( $open && 0 === $uid && cic_rev_token_portfolio_ok( $r, $s ) ) {
			$link = add_query_arg( 'token', $r['token'], rest_url( 'ci/v1/reviews/session/' . (int) $s['id'] . '/portfolio' ) );
		}
		$out[] = [
			'id'        => (int) $s['id'],
			'student'   => $stu ? $stu->display_name : 'A student',
			'ts'        => (int) $s['slot_ts'],
			'when'      => cic_rev_slot_label( $s['slot_ts'] ),
			'areas'     => array_values( (array) json_decode( (string) $s['areas'], true ) ),
			'note'      => $s['note'],
			'url'       => $s['url'],
			'portfolio' => $link,
			'needTerms' => $open && $uid > 0 && ! $terms,
			'zoom'      => $ev && 'approved' === $r['status'] ? cic_rev_zoom_for( $r, $ev ) : '',
			'canCancel' => $now < (int) $s['slot_ts'],
		];
	}
	return $out;
}

/**
 * Staff move a booked Review Session to another offered, free cell of the Reviewers × Slots grid (another time, or another
 * Reviewer). It holds the event's lock, like booking, and checks again inside it that the Reviewer is approved, the Slot is
 * offered and free, and the student isn't already booked at that time. Fires cic_rev_moved with the session's old Reviewer and
 * Slot. Returns true, or a WP_Error.
 */
function cic_rev_move( int $sid, int $reviewer_id, int $slot_ts ) {
	global $wpdb;
	$s = cic_rev_session( $sid );
	if ( ! $s || 'booked' !== $s['status'] ) {
		return new WP_Error( 'cic_rev_none', 'No such review.', [ 'status' => 404 ] );
	}
	$lock = 'rev_book_' . $s['event_id'];
	if ( ! cic_lock( $lock, 10 ) ) {
		return new WP_Error( 'cic_rev_busy', 'Someone else is changing this event right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		$s   = cic_rev_session( $sid ); // from here on, only what the database says now
		$r   = cic_rev_reviewer( $reviewer_id );
		$row = $s ? cic_rev_event( $s['event_id'] ) : null;
		if ( ! $s || 'booked' !== $s['status'] || ! $row ) {
			return cic_bad( 'This review is already cancelled.' );
		}
		if ( 'active' !== $row['status'] ) {
			return cic_bad( 'This event isn’t taking changes until its alert is dealt with.' );
		}
		if ( ! $r || $r['event_id'] !== $s['event_id'] ) {
			return cic_bad( 'That reviewer isn’t at this event.' );
		}
		if ( (int) $s['reviewer_id'] === $reviewer_id && (int) $s['slot_ts'] === $slot_ts ) {
			return cic_bad( 'Pick a different time.' );
		}
		$mine = cic_rev_student_slots( (int) $s['student_id'], $s['event_id'] );
		$own  = array_search( (int) $s['slot_ts'], $mine, true ); // this session's own time doesn't count against it
		if ( false !== $own ) {
			unset( $mine[ $own ] );
		}
		$code = cic_rev_book_check(
			[
				'now'           => time(),
				'windows'       => [
					'book_open' => 0,
					'close'     => PHP_INT_MAX,
				],
				'slot'          => $slot_ts,
				'len_min'       => max( 1, (int) $row['settings']['len'] ),
				'reviewer'      => [
					'status' => $r['status'],
					'slots'  => cic_rev_offered( $r ),
				],
				'taken'         => cic_rev_booked( $reviewer_id ),
				'mine'          => array_values( $mine ),
				'per_student'   => 99,
				'has_portfolio' => true,
				'note'          => 'x',
				'staff'         => true,
			]
		);
		if ( '' !== $code ) {
			return cic_bad( cic_rev_book_message( $code ) );
		}
		$old_day = wp_date( 'Y-m-d', (int) $s['slot_ts'], cic_ev_tz() );
		$set     = [
			'reviewer_id' => $reviewer_id,
			'slot_ts'     => $slot_ts,
			'updated'     => current_time( 'mysql', true ),
		];
		if ( wp_date( 'Y-m-d', $slot_ts, cic_ev_tz() ) !== $old_day ) {
			$set['reminded'] = 0; // another day: the day-before reminder is still to come
		}
		$wpdb->update( cic_rev_tables()['sessions'], $set, [ 'id' => $sid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	} finally {
		cic_unlock( $lock );
	}
	cic_log( 'rev_move', (int) $s['student_id'], 'Review Session #' . $sid . ' moved' );
	do_action( 'cic_rev_moved', $sid, (int) $s['reviewer_id'], (int) $s['slot_ts'] );
	return true;
}
