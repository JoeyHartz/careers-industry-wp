<?php
/**
 * Portfolio reviews: a Review Event's lifecycle (ADR 0001, ADR 0003). What its status allows, what each change on the
 * Webtools calendar means for it, and staff's Shift, Cancel and Keep. This module decides; Session Changes
 * (cic_rev_change) write the sessions. Only this file compares a Review Event's status.
 *
 * Statuses: active (bookable in its windows), moved (the calendar shows another time that couldn't be applied yet),
 * missing (gone from the calendar; staff decide) and cancelled.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- When things happen ---------- */

/**
 * PURE. Every "when" about a Review Event at the moment $now (row: status, start_ts, end_ts, settings: book_days,
 * close_hours). book_open and close (booking and Reviewer sign-up close together), ends (its end, or its start when it has
 * none); bookable (takes changes, booking open), signup_open (takes changes, before close), closed (after close), past
 * (it has ended), remind (students' day-before reminders are due: from a day before, or from close if that is earlier) and
 * schedule (the Reviewer's schedule is due: once booking has closed, so the list is final).
 */
function cic_rev_timing( array $row, int $now ): array {
	$start = (int) $row['start_ts'];
	$open  = $start - (int) $row['settings']['book_days'] * 86400;
	$close = $start - (int) $row['settings']['close_hours'] * 3600;
	$live  = cic_rev_takes_changes( $row );
	return [
		'book_open'   => $open,
		'close'       => $close,
		'ends'        => max( $start, (int) $row['end_ts'] ),
		'bookable'    => $live && $now >= $open && $now <= $close,
		'signup_open' => $live && $now < $close,
		'closed'      => $now > $close,
		'past'        => max( $start, (int) $row['end_ts'] ) < $now,
		'remind'      => $now >= min( $close, $start - 86400 ),
		'schedule'    => $now >= $close,
	];
}

/** PURE. When a Review Session that starts at $slot_ts ends: one Slot later. */
function cic_rev_session_end( array $row, int $slot_ts ): int {
	return $slot_ts + max( 1, (int) $row['settings']['len'] ) * 60;
}

/** PURE. Whether two moments fall on the same day in the site's time zone (a day-before reminder is per day). */
function cic_rev_same_day( int $a, int $b, DateTimeZone $tz ): bool {
	return wp_date( 'Y-m-d', $a, $tz ) === wp_date( 'Y-m-d', $b, $tz );
}

/* ---------- What a status allows ---------- */

/** Whether a Review Event takes bookings and Session Changes that add or move sessions: only while it is active. */
function cic_rev_takes_changes( array $row ): bool {
	return 'active' === $row['status'];
}

/**
 * Whether students can book a Review Event now: it takes changes, booking is open, and (an Event's) its Event is open to
 * the public (B7, cic_event_rev_live()).
 */
function cic_rev_is_bookable( array $row, int $now ): bool {
	return cic_rev_timing( $row, $now )['bookable'] && cic_event_rev_live( $row );
}

/**
 * Whether a Review Event shows in the lists: active, or waiting on a calendar move staff will see to, and (an Event's)
 * only while its Event is open to the public (B7).
 */
function cic_rev_is_listed( array $row ): bool {
	return in_array( $row['status'], [ 'active', 'moved' ], true ) && cic_event_rev_live( $row );
}

/** Whether staff cancelled a Review Event (its page and public route are gone). */
function cic_rev_is_cancelled( array $row ): bool {
	return 'cancelled' === $row['status'];
}

/* ---------- The calendar changed ---------- */

/**
 * PURE. What one change on the calendar means for a stored Review Event (row: status, start_ts, end_ts, new_start, new_end,
 * settings decoded). $bucket is where cic_rev_match() put it: update (the same times), moved (new times) or missing. $fresh:
 * the feed was just read live. Returns outcome (text_only, back_in_feed, apply_move, end_only, flag_moved, flag_missing,
 * unchanged), set (the status columns to write), apply (move it now, as a Session Change) and tell (staff hear of it).
 *
 * The calendar is the source of truth: a new time is applied by itself, but only from a fresh read and never for an event
 * under way or past; those stay flagged. A missing event is never cancelled by itself.
 */
function cic_rev_calendar_decide( array $row, string $bucket, ?array $occ, bool $fresh, int $now ): array {
	$out = [
		'outcome' => 'unchanged',
		'set'     => [],
		'apply'   => false,
		'tell'    => false,
	];
	if ( 'update' === $bucket ) {
		if ( in_array( $row['status'], [ 'missing', 'moved' ], true ) ) { // back in the feed at its first time
			$out['outcome'] = 'back_in_feed';
			$out['set']     = [
				'status'    => 'active',
				'new_start' => 0,
				'new_end'   => 0,
			];
		} else {
			$out['outcome'] = 'text_only';
		}
	} elseif ( 'moved' === $bucket ) {
		$out['set']   = [
			'new_start' => (int) $occ['start'],
			'new_end'   => (int) $occ['end'],
			'status'    => 'moved',
		];
		$out['apply'] = $fresh && (int) $row['start_ts'] > $now;
		if ( $out['apply'] ) {
			$out['outcome'] = (int) $occ['start'] === (int) $row['start_ts'] ? 'end_only' : 'apply_move';
		} else {
			$out['outcome'] = 'flag_moved';
			$out['tell']    = 'moved' !== $row['status'] || (int) $row['new_start'] !== (int) $occ['start'] || (int) $row['new_end'] !== (int) $occ['end']; // once per change
		}
	} elseif ( 'missing' === $bucket && 'missing' !== $row['status'] && empty( $row['settings']['kept'] ) ) {
		$out['outcome'] = 'flag_missing';
		$out['set']     = [ 'status' => 'missing' ];
		$out['tell']    = true;
	}
	return $out;
}

/** What staff are told about a calendar change ($was: the event before it, $row: as it is now; $booked: reviews still to come). */
function cic_rev_calendar_note( string $outcome, array $was, array $row, int $booked = 0 ): string {
	$tz   = cic_ev_tz();
	$time = fn( $a, $b ) => cic_rev_time(
		[
			'start_ts' => $a,
			'end_ts'   => $b,
		] + $row
	);
	switch ( $outcome ) {
		case 'end_only':
			return 'The calendar changed this event’s end time: it now ends at ' . cic_rev_time( $row ) . ' (it was ' . cic_rev_time( $was ) . '). Every session starts when it did, so no one was emailed. Nothing for you to do.';
		case 'apply_move':
			return 'This event moved to ' . wp_date( 'D, M j', (int) $row['start_ts'], $tz ) . ' · ' . cic_rev_time( $row ) . ' (it was ' . cic_rev_time( $was ) . ') to match the calendar. Availability and booked reviews moved with it, and everyone booked was emailed an updated invite' . ( $booked ? ' (' . $booked . ' ' . ( 1 === $booked ? 'review' : 'reviews' ) . ')' : ' (no one was booked)' ) . '. Nothing for you to do.';
		case 'flag_moved':
			return 'The calendar moved this event: it now shows ' . wp_date( 'D, M j', (int) $row['new_start'], $tz ) . ' · ' . $time( (int) $row['new_start'], (int) $row['new_end'] ) . ', not ' . cic_rev_time( $row ) . '. Nothing has changed here yet. Shift every time to match, or cancel the event.';
		case 'flag_missing':
			return 'This event is no longer on the calendar. Nothing has been cancelled: decide whether to cancel it or keep it.';
	}
	return '';
}

/**
 * Carry out the decision for one stored Review Event (cic_rev_sync calls this inside its own lock). $set is what to write
 * besides the status (the wording from the calendar). A move is applied as a Session Change; when it can't be (the event is
 * busy, or its new date is taken) it stays flagged for staff instead.
 */
function cic_rev_calendar_apply( array $row, array $d, array $set ): void {
	global $wpdb;
	if ( 'unchanged' === $d['outcome'] ) {
		return;
	}
	$wpdb->update( cic_rev_tables()['events'], $set + $d['set'] + [ 'updated' => current_time( 'mysql', true ) ], [ 'id' => $row['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $d['apply'] ) {
		$booked = cic_rev_booked_count( $row['id'], true );
		$ok     = cic_rev_change( 'event_moved', [ 'event' => $row['id'] ] );
		$now    = is_wp_error( $ok ) ? null : cic_rev_event( $ok['event'] );
		if ( $now ) {
			cic_log( 'rev_shift', 0, $row['title'] . ' shifted ' . cic_rev_delta_text( (int) $now['start_ts'] - (int) $row['start_ts'] ) );
			cic_rev_staff_alert( $now, cic_rev_calendar_note( $d['outcome'], $row, $now, $booked ) ); // an FYI
			return;
		}
		$d['outcome'] = 'flag_moved';
		$d['tell']    = 'moved' !== $row['status'] || (int) $row['new_start'] !== (int) $d['set']['new_start'] || (int) $row['new_end'] !== (int) $d['set']['new_end'];
	}
	if ( $d['tell'] ) {
		$now = cic_rev_event( $row['id'] );
		if ( $now ) {
			cic_rev_staff_alert( $now, cic_rev_calendar_note( $d['outcome'], $row, $now ) );
		}
	}
}

/* ---------- Staff: Shift, Cancel, Keep ---------- */

/** Why a moved Review Event can't be shifted ('' when it can). */
function cic_rev_shift_blocked( array $row ): string {
	if ( 'moved' !== $row['status'] || (int) $row['new_start'] <= 0 ) {
		return 'This Review Event isn’t waiting to be shifted.';
	}
	$new_id = cic_rev_next_id( $row, (int) $row['new_start'], cic_ev_tz() );
	if ( $new_id !== $row['id'] && cic_rev_event( $new_id ) ) {
		return 'Another Review Event is already on that date, so this one can’t move there. Cancel this one instead.';
	}
	return '';
}

/**
 * Staff's Shift, for a move that couldn't be applied when the calendar changed: a Session Change, event_moved. Its start and
 * end, every Reviewer's offered Slots and every booked session move; everyone with a booked session still to come gets an
 * updated invite; a new date renews its ID (ADR 0001). Returns whether it moved (false: busy, or blocked; see
 * cic_rev_shift_blocked()).
 */
function cic_rev_shift( string $event_id ): bool {
	$row = cic_rev_event( $event_id );
	$ok  = $row ? cic_rev_change( 'event_moved', [ 'event' => $event_id ] ) : null;
	if ( ! $row || is_wp_error( $ok ) ) {
		return false;
	}
	cic_log( 'rev_shift', 0, $row['title'] . ' shifted ' . cic_rev_delta_text( (int) $row['new_start'] - (int) $row['start_ts'] ) );
	return true;
}

/**
 * Staff cancel a Review Event: its page and public route go away, every session still to come is cancelled, and everyone it
 * touched is emailed once (a Session Change, event_cancelled). Returns false when the event was busy (nothing changed).
 */
function cic_rev_cancel_event( string $event_id ): bool {
	return ! is_wp_error( cic_rev_change( 'event_cancelled', [ 'event' => $event_id ] ) );
}

/** Staff keep a Review Event that left the calendar: it stays, active, and isn't flagged again until the calendar shows it. */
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
