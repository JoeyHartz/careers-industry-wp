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
