<?php
/**
 * Portfolio reviews: a Review Event's lifecycle (ADR 0001, ADR 0003). What its status allows, and staff's Shift and
 * Cancel. This module decides; Session Changes (cic_rev_change) write the sessions. Only this file compares a Review
 * Event's status.
 *
 * Statuses: active (bookable in its windows), moved (its Event or the Expo has another time that is being applied, or,
 * for the Expo's, couldn't be yet: staff Shift it) and cancelled.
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
 * Whether a Review Event shows in the lists: active, or waiting on a move to be applied, and (an Event's)
 * only while its Event is open to the public (B7).
 */
function cic_rev_is_listed( array $row ): bool {
	return in_array( $row['status'], [ 'active', 'moved' ], true ) && cic_event_rev_live( $row );
}

/** Whether staff cancelled a Review Event (its page and public route are gone). */
function cic_rev_is_cancelled( array $row ): bool {
	return 'cancelled' === $row['status'];
}

/* ---------- Staff: Shift and Cancel ---------- */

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
 * Staff's Shift, for a move of the Expo's Review Event that couldn't be applied when the Expo moved (an Event's follows
 * its Event when the Event is saved: cic_event_rev_follow()): a Session Change, event_moved. Its start and end, every
 * Reviewer's offered Slots and every booked session move; everyone with a booked session still to come gets an updated
 * invite; a new date renews its ID (ADR 0001). Returns true when it moved, or the Session Change's WP_Error (busy, gone,
 * or blocked; see cic_rev_shift_blocked()), so staff are told why.
 *
 * @return true|WP_Error
 */
function cic_rev_shift( string $event_id ) {
	$row = cic_rev_event( $event_id );
	if ( ! $row ) {
		return new WP_Error( 'cic_rev_none', 'No such review event.', [ 'status' => 404 ] );
	}
	$ok = cic_rev_change( 'event_moved', [ 'event' => $event_id ] );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	cic_log( 'rev_shift', 0, $row['title'] . ' shifted ' . cic_rev_delta_text( (int) $row['new_start'] - (int) $row['start_ts'] ) );
	return true;
}

/**
 * Staff cancel a Review Event: its page and public route go away, every session still to come is cancelled, and everyone it
 * touched is emailed once (a Session Change, event_cancelled). Returns true, or the Session Change's WP_Error (busy, gone,
 * or refused), which changed nothing.
 *
 * @return true|WP_Error
 */
function cic_rev_cancel_event( string $event_id ) {
	$ok = cic_rev_change( 'event_cancelled', [ 'event' => $event_id ] );
	return is_wp_error( $ok ) ? $ok : true;
}
