<?php
/**
 * Events on the site: the rules. Pure functions of their arguments, no database.
 * Times are entered and shown in the zone passed in (Chicago), never the WordPress site zone.
 */
defined( 'ABSPATH' ) || exit;

/**
 * The facts of an Event, cleaned. $in keys: date, end_date, allday, from, to, loc, desc,
 * type, aud, signup, cap, link, link_label, booking. Returns start, end (Unix), allday and the
 * cleaned others, or a WP_Error (code cic_event) saying what to fix. Booking (students book Review Sessions) is only for
 * a Portfolio Reviews Event and replaces ordinary sign-up: when it is on, sign-up is off and there is no limit (spec 39).
 */
function cic_event_clean( array $in, DateTimeZone $tz ) {
	foreach ( [ 'date', 'end_date', 'allday', 'from', 'to', 'loc', 'desc', 'type', 'aud', 'signup', 'cap', 'link', 'link_label', 'booking' ] as $k ) {
		$in[ $k ] = $in[ $k ] ?? '';
	}
	$err = fn( $m ) => new WP_Error( 'cic_event', $m );
	$day = function ( $s ) use ( $tz ) {
		$d = DateTime::createFromFormat( '!Y-m-d', trim( (string) $s ), $tz );
		$e = DateTime::getLastErrors();
		return $d && ! ( $e && ( $e['warning_count'] || $e['error_count'] ) ) ? $d : null;
	};

	$first = $day( $in['date'] );
	if ( ! $first ) {
		return $err( 'Give the event a date.' );
	}
	$last = $in['end_date'] !== '' ? $day( $in['end_date'] ) : $first;
	if ( ! $last || $last < $first ) {
		return $err( 'The end date is before the start date.' );
	}

	$at = function ( $d, $hm ) use ( $tz ) {
		$t = DateTime::createFromFormat( '!Y-m-d H:i', $d->format( 'Y-m-d' ) . ' ' . trim( (string) $hm ), $tz );
		$e = DateTime::getLastErrors();
		return $t && ! ( $e && ( $e['warning_count'] || $e['error_count'] ) ) ? $t->getTimestamp() : null;
	};

	$allday = ! empty( $in['allday'] ) && '0' !== (string) $in['allday'];
	if ( $allday ) {
		$start = $first->getTimestamp();
		$end   = ( clone $last )->modify( '+1 day' )->setTime( 0, 0 )->getTimestamp();
	} else {
		$start = $at( $first, $in['from'] );
		if ( null === $start ) {
			return $err( 'Give the event a start time, or tick All day.' );
		}
		if ( '' === trim( (string) $in['to'] ) ) {
			if ( $last > $first ) { // Q22: an hour from the start would drop the end date without a word
				return $err( 'Give the event an end time, or clear the end date.' );
			}
			$end = $start + HOUR_IN_SECONDS;
		} else {
			$end = $at( $last, $in['to'] );
			if ( null === $end || $end < $start ) {
				return $err( 'The end time is before the start time.' );
			}
			if ( $end === $start ) {
				$end = $start + HOUR_IN_SECONDS;
			}
		}
	}

	$link  = esc_url_raw( trim( (string) $in['link'] ) );
	$label = mb_substr( sanitize_text_field( (string) $in['link_label'] ), 0, 40 );
	$desc  = wp_strip_all_tags( str_replace( [ "\r\n", "\r" ], "\n", (string) $in['desc'] ) );
	$desc  = trim( preg_replace( "/\n{3,}/", "\n\n", $desc ) );
	$type  = in_array( $in['type'], [ 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips' ], true ) ? $in['type'] : '';
	$book  = 'reviews' === $type && ! empty( $in['booking'] ) && '0' !== (string) $in['booking'];

	return [
		'start'      => $start,
		'end'        => $end,
		'allday'     => $allday,
		'loc'        => mb_substr( sanitize_text_field( (string) $in['loc'] ), 0, 200 ),
		'desc'       => mb_substr( $desc, 0, 5000 ),
		'type'       => $type,
		'aud'        => in_array( $in['aud'], [ 'S', 'P', 'SP' ], true ) ? $in['aud'] : 'SP',
		'signup'     => ! $book && ! empty( $in['signup'] ) && '0' !== (string) $in['signup'] ? 1 : 0,
		'cap'        => $book ? 0 : max( 0, min( 10000, (int) $in['cap'] ) ),
		'link'       => preg_match( '#^https?://#i', $link ) ? $link : '',
		'link_label' => '' !== $label ? $label : 'More information',
		'booking'    => $book,
	];
}

/**
 * The Event's address name: its title, then its Chicago start date. Only a-z, 0-9 and hyphens, which is what the address
 * rules match: WordPress's slugs may also hold underscores and %-encoded letters of other scripts.
 */
function cic_event_slug( string $title, int $start, DateTimeZone $tz ): string {
	$base = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', (string) preg_replace( '/%[0-9a-f]{2}/', '', sanitize_title( $title ) ) ), '-' );
	return ( '' !== $base ? $base : 'event' ) . '-' . wp_date( 'Y-m-d', $start, $tz );
}

/** draft, published, past or cancelled. Anything not Published is a Draft; cancelled wins over past. */
function cic_event_state( string $post_status, int $end, int $now, bool $cancelled = false ): string {
	if ( 'publish' !== $post_status ) {
		return 'draft';
	}
	if ( $end <= $now ) {
		return $cancelled ? 'cancelled' : 'past';
	}
	return $cancelled ? 'cancelled' : 'published';
}

/**
 * P1: whether a save emails the people signed up. Only a Published Event (the state before the save) whose start, end,
 * all-day or place (after trimming) differs between the stored facts before and after. A Draft, Past or Cancelled Event
 * emails nobody.
 */
function cic_event_change_mails( array $old, array $new, string $state ): bool {
	if ( 'published' !== $state ) {
		return false;
	}
	return (int) ( $old['start'] ?? 0 ) !== (int) ( $new['start'] ?? 0 )
		|| (int) ( $old['end'] ?? 0 ) !== (int) ( $new['end'] ?? 0 )
		|| ! empty( $old['allday'] ) !== ! empty( $new['allday'] )
		|| trim( (string) ( $old['loc'] ?? '' ) ) !== trim( (string) ( $new['loc'] ?? '' ) );
}

/**
 * P5: why an Event may not leave Published, or '' when it may. Only a Published Event (not Past, not Cancelled) with
 * people signed up is held. $state: draft, published, past or cancelled. $booking: the Event has a Review Event, whose
 * people (B4) are booked, reviewing or on its waitlist rather than signed up.
 */
function cic_event_guard( string $state, int $people, bool $booking = false ): string {
	if ( 'published' !== $state || $people <= 0 ) {
		return '';
	}
	return ( 1 === $people ? '1 person is' : $people . ' people are' ) . ( $booking ? ' booked, reviewing or on the waitlist' : ' signed up' ) . ' for this Event. Cancel it instead, so they are told.';
}

/** P7: a Cancelled Event can be restored only when its cancellation emailed nobody. */
function cic_event_can_restore( bool $cancelled, int $mailed ): bool {
	return $cancelled && 0 === $mailed;
}

/** P11, the Event's part: Published (not Past, not Cancelled), sign-up on, and not yet started. The account's part is the caller's. */
function cic_event_signup_open( string $state, bool $signup, int $start, int $now ): bool {
	return 'published' === $state && $signup && $start > $now;
}

/**
 * Why a save may not give an Event that has passed a date still to come, or '' when it may. $old_end is its stored end
 * before the save (0: no date yet), $new_end the end the save would store, $live its live sign-ups (confirmed or
 * waitlist), $reviews its Review Event's Reviewers plus Review Sessions, all of them, past or future
 * (cic_event_rev_counts()). Those people signed up for, reviewed at or were reviewed on the day that has gone by: carried
 * to the new date they would be counted, reminded, moved off the waitlist or sent updated invites for a review they
 * already had, so staff are asked for a new Event instead. With none of them the Event may be re-dated.
 */
function cic_event_redate_refusal( int $old_end, int $new_end, int $now, int $live, int $reviews = 0 ): string {
	if ( ( $live <= 0 && $reviews <= 0 ) || $old_end <= 0 || $old_end > $now || $new_end <= $now ) {
		return '';
	}
	return $reviews > 0 ? 'This Event has passed and has Reviewers or Review Sessions. Make a new Event for the new date.' : 'This Event has passed and people were signed up for it. Make a new Event for the new date.';
}

/**
 * Why a sign-up for an Event at start $ts is refused, read from the Event itself, or '' when it is taken: 'closed' (not
 * Published, Past or Cancelled, or $ts is not the Event's start), 'started' or 'off' (sign-up turned off). '' exactly
 * when cic_event_signup_open() says the Event is open and $ts is its start.
 */
function cic_event_signup_refusal( string $state, bool $signup, int $start, int $ts, int $now ): string {
	if ( 'published' !== $state || $start !== $ts ) {
		return 'closed';
	}
	if ( $start <= $now ) {
		return 'started';
	}
	return $signup ? '' : 'off';
}

/** "4–5 pm", "10 am–3:30 pm", "4 pm": the time of day of one Event, in $tz. */
function cic_event_times( int $start, int $end, DateTimeZone $tz ): string {
	$a = wp_date( 'g:i a', $start, $tz );
	if ( $end > $start && $end - $start < DAY_IN_SECONDS ) {
		$b = wp_date( 'g:i a', $end, $tz );
		if ( substr( $a, -2 ) === substr( $b, -2 ) ) {
			$a = substr( $a, 0, -3 );
		}
		$a .= '–' . $b;
	}
	return str_replace( ':00', '', $a );
}

/** What visitors read for when an Event is: [ 'text' => …, 'on' => started and not yet over ]. */
function cic_event_when( int $start, int $end, bool $allday, int $now, DateTimeZone $tz ): array {
	$year = wp_date( 'Y', $now, $tz );
	$d    = fn( $ts ) => wp_date( wp_date( 'Y', $ts, $tz ) === $year ? 'M j' : 'M j, Y', $ts, $tz );
	$last = $allday ? $end - 1 : $end; // an all-day end is the next midnight; its last day is the day before
	$one  = wp_date( 'Y-m-d', $start, $tz ) === wp_date( 'Y-m-d', $last, $tz );
	$on   = $start <= $now && $now < $end;

	if ( $one ) {
		$text = $allday ? $d( $start ) : wp_date( 'D, ', $start, $tz ) . $d( $start ) . ' · ' . cic_event_times( $start, $end, $tz );
	} elseif ( $on ) {
		$text = 'On now, until ' . $d( $last );
	} else {
		$text = $d( $start ) . ' – ' . $d( $last );
	}
	return [
		'text' => $text,
		'on'   => $on,
	];
}

/** The path of an Event under its page: $bases maps '' and each type key to a page path. */
function cic_event_path( string $type, string $slug, array $bases ): string {
	$base = $bases[ $type ] ?? ( $bases[''] ?? '' );
	return trim( $base . '/' . $slug, '/' );
}

/**
 * The Details box's date and time inputs for stored facts (start, end, allday): date, end_date, from, to.
 * An all-day Event ends at the midnight after its last day, so its last day is the one holding end - 1 second
 * (a day is not always 86400 seconds). Empty strings where there is nothing to show.
 */
function cic_event_form_values( array $facts, DateTimeZone $tz ): array {
	$out   = [
		'date'     => '',
		'end_date' => '',
		'from'     => '',
		'to'       => '',
	];
	$start = (int) ( $facts['start'] ?? 0 );
	$end   = (int) ( $facts['end'] ?? 0 );
	if ( ! $start ) {
		return $out;
	}
	$fmt         = fn( int $ts, string $f ) => ( new DateTime( '@' . $ts ) )->setTimezone( $tz )->format( $f );
	$allday      = ! empty( $facts['allday'] );
	$out['date'] = $fmt( $start, 'Y-m-d' );
	if ( $end ) {
		$last            = $fmt( $allday ? $end - 1 : $end, 'Y-m-d' );
		$out['end_date'] = $last !== $out['date'] ? $last : '';
	}
	if ( ! $allday ) {
		$out['from'] = $fmt( $start, 'H:i' );
		$out['to']   = $end ? $fmt( $end, 'H:i' ) : '';
	}
	return $out;
}

/**
 * One Event as the lists read it. $ev: key, title, url, img, and the facts (start, end, allday, loc, desc, type, aud,
 * signup, series). The keys are the ones the theme reads, plus end and on. R5: an Event that has started and not ended is dated
 * today with "On now, until …", and keeps its real start in ts so sign-up stays closed.
 */
function cic_event_row( array $ev, int $now, DateTimeZone $tz ): array {
	$start  = (int) ( $ev['start'] ?? 0 );
	$end    = (int) ( $ev['end'] ?? 0 );
	$allday = ! empty( $ev['allday'] );
	$when   = cic_event_when( $start, $end, $allday, $now, $tz );
	$cut    = strpos( $when['text'], ' · ' ); // only a one-day timed Event's text has a day part before its times
	$type   = (string) ( $ev['type'] ?? '' );
	return [
		'id'     => (string) ( $ev['key'] ?? '' ),
		'date'   => wp_date( 'Y-m-d', $when['on'] ? $now : $start, $tz ),
		'ts'     => $start,
		'time'   => false === $cut ? $when['text'] : substr( $when['text'], $cut + strlen( ' · ' ) ),
		't'      => (string) ( $ev['title'] ?? '' ),
		'loc'    => (string) ( $ev['loc'] ?? '' ),
		'desc'   => wp_trim_words( wp_strip_all_tags( (string) ( $ev['desc'] ?? '' ) ), 40, '…' ),
		'aud'    => in_array( $ev['aud'] ?? '', [ 'S', 'P', 'SP' ], true ) ? $ev['aud'] : 'SP',
		'page'   => $type,
		'type'   => '',
		'url'    => (string) ( $ev['url'] ?? '' ),
		'img'    => (string) ( $ev['img'] ?? '' ),
		'series' => (string) ( $ev['series'] ?? '' ),
		'rev'    => '',
		'signup' => ! empty( $ev['signup'] ),
		'end'    => $end,
		'on'     => $when['on'],
	];
}

/** The cached rows still to list at $now: a row whose end has passed is dropped (one without an end is kept), order kept. */
function cic_event_rows_live( array $rows, int $now ): array {
	return array_values( array_filter( $rows, fn( $r ) => ! isset( $r['end'] ) || (int) $r['end'] > $now ) );
}

/**
 * S4: a list's rows with each Series shown once. Rows with the same non-empty series, the same page (Event Type) and
 * the same audience fold into the first of them, so a list filtered by Event Type or by audience never hides a member
 * behind another's entry (its place in the list, its title, photo, time, sign-up and link), which gains dates (the first three,
 * [ 'd' => 'Feb 9', 'url' => its address ], from each row's list date) and more (how many further ones). A row that
 * folds nothing, alone in its Series or in none, has dates [] and more 0. Order kept.
 */
function cic_event_rows_folded( array $rows, DateTimeZone $tz ): array {
	$lead = [];
	$out  = [];
	foreach ( array_values( $rows ) as $r ) {
		$series = (string) ( $r['series'] ?? '' );
		$group  = '' !== $series ? $series . '|' . (string) ( $r['page'] ?? '' ) . '|' . (string) ( $r['aud'] ?? '' ) : '';
		$date   = [
			'd'   => ( new DateTime( (string) ( $r['date'] ?? '' ) . ' 12:00', $tz ) )->format( 'M j' ),
			'url' => (string) ( $r['url'] ?? '' ),
		];
		if ( '' !== $group && isset( $lead[ $group ] ) ) {
			$i = $lead[ $group ];
			if ( count( $out[ $i ]['dates'] ) < 3 ) {
				$out[ $i ]['dates'][] = $date;
			} else {
				++$out[ $i ]['more'];
			}
			continue;
		}
		if ( '' !== $group ) {
			$lead[ $group ] = count( $out );
		}
		$out[] = array_merge(
			$r,
			[
				'dates' => [ $date ],
				'more'  => 0,
			]
		);
	}
	foreach ( $out as $i => $r ) {
		if ( count( $r['dates'] ) < 2 ) {
			$out[ $i ]['dates'] = [];
		}
	}
	return $out;
}

/**
 * S11: the list rows with the current Expo's entry, or the rows unchanged. $expo is cic_expo_current()'s row (or null);
 * only a published one with a start, not yet over at $now, gets an entry: a row (cic_event_row()) with id '', page '',
 * type 'expo', no sign-up, linking to $url, put among the rows by its start (after rows starting at the same time).
 */
function cic_event_rows_with_expo( array $rows, ?array $expo, string $url, int $now, DateTimeZone $tz ): array {
	$rows = array_values( $rows );
	if ( ! $expo || 'published' !== ( $expo['status'] ?? '' ) || (int) ( $expo['start_ts'] ?? 0 ) <= 0 || (int) ( $expo['end_ts'] ?? 0 ) <= $now ) {
		return $rows;
	}
	$row = array_merge(
		cic_event_row(
			[
				'title'  => (string) ( $expo['title'] ?? '' ),
				'url'    => $url,
				'start'  => (int) $expo['start_ts'],
				'end'    => (int) $expo['end_ts'],
				'allday' => false,
				'loc'    => (string) ( $expo['venue'] ?? '' ),
				'aud'    => 'SP',
			],
			$now,
			$tz
		),
		[
			'type'   => 'expo',
			'signup' => false,
		]
	);
	$at  = 0;
	while ( $at < count( $rows ) && (int) ( $rows[ $at ]['ts'] ?? 0 ) <= $row['ts'] ) {
		++$at;
	}
	array_splice( $rows, $at, 0, [ $row ] );
	return $rows;
}
