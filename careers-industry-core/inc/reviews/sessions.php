<?php
/**
 * Portfolio reviews: Slots and the rules for booking a Review Session. These are pure functions (no database), so
 * dev/checks.php can test them.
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
 * @param array $ctx now, windows, slot, len_min, reviewer (status, slots), taken, mine, per_student, has_portfolio, note.
 * @return string
 */
function cic_rev_book_check( array $ctx ): string {
	$slot = (int) $ctx['slot'];
	if ( $ctx['now'] < $ctx['windows']['book_open'] ) {
		return 'not_open';
	}
	if ( $ctx['now'] > $ctx['windows']['close'] ) {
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
	if ( count( $ctx['mine'] ) >= (int) $ctx['per_student'] ) {
		return 'limit';
	}
	foreach ( $ctx['mine'] as $m ) {
		if ( abs( $slot - (int) $m ) < (int) $ctx['len_min'] * 60 ) {
			return 'overlap';
		}
	}
	if ( empty( $ctx['has_portfolio'] ) ) {
		return 'portfolio';
	}
	if ( '' === trim( (string) $ctx['note'] ) ) {
		return 'note';
	}
	return '';
}
