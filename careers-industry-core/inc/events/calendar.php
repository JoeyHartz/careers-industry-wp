<?php
/**
 * The Site calendar (S6–S9): one public address calendar apps subscribe to, holding the site's Published Events and the
 * current Expo; and each Event's "Add to calendar" download (S10). The calendar is public and cached, so it holds only
 * what an Event's page shows: title, times, place, the Details box's description (never the free area) and the page's
 * address. No sign-ups, no people, no Reviewer links, no ID but the UID.
 */
defined( 'ABSPATH' ) || exit;

/** PURE. Text as a calendar shows it: valid UTF-8, without tags (and the insides of script and style), entities decoded. */
function cic_event_cal_plain( $s ): string {
	$s = (string) $s;
	$s = cic_event_cal_utf8( $s ); // a broken byte must not reach the folding
	$s = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\1>@si', '', $s );
	return html_entity_decode( strip_tags( $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * PURE. A value as the calendar writes it: valid UTF-8 (each invalid byte becomes "?", as in cic_event_cal_plain()), so
 * no run of stray bytes can reach cic_ics_fold(), which steps back over them and would never end.
 */
function cic_event_cal_utf8( $s ): string {
	return mb_scrub( (string) $s, 'UTF-8' );
}

/**
 * PURE (S8, as amended). An entry's last change: the latest of the post's modified time, when it was cancelled, and
 * _cic_ev_touched (set by Cancel and Restore), so a Restore is always newer than the cancel it undoes.
 */
function cic_event_cal_stamp( int $modified, int $cancelled, int $touched ): int {
	return max( $modified, $cancelled, $touched );
}

/**
 * PURE (S8). One entry's lines, BEGIN:VEVENT to END:VEVENT, escaped and not yet folded. $e: uid, title, start, end,
 * allday, loc, desc, url, modified (Unix), cancelled (bool), tz (DateTimeZone: the days of an all-day Event). A timed
 * Event is in UTC, with no DTEND when its end is not after its start (RFC 5545: DTEND must be later); an all-day one is
 * dates, ending the day after its last (an all-day end is the midnight after it). Every value is valid UTF-8.
 */
function cic_event_cal_entry( array $e ): array {
	$tz    = ( $e['tz'] ?? null ) instanceof DateTimeZone ? $e['tz'] : new DateTimeZone( 'America/Chicago' );
	$start = (int) ( $e['start'] ?? 0 );
	$end   = max( (int) ( $e['end'] ?? 0 ), $start );
	$mod   = (int) ( $e['modified'] ?? 0 ) > 0 ? (int) $e['modified'] : $start;
	$url   = (string) preg_replace( '/[\x00-\x20\x7F]/', '', cic_event_cal_utf8( $e['url'] ?? '' ) ); // a URI: no spaces, no line breaks
	$utc   = fn( $ts ) => gmdate( 'Ymd\THis\Z', $ts );
	$day   = fn( $ts ) => ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz )->setTime( 12, 0 ); // noon: a clock change can't move the day
	$lines = [
		'BEGIN:VEVENT',
		'UID:' . cic_ics_escape( cic_event_cal_utf8( $e['uid'] ?? '' ) ),
		'DTSTAMP:' . $utc( $mod ),
		'LAST-MODIFIED:' . $utc( $mod ),
	];
	if ( ! empty( $e['allday'] ) ) {
		$lines[] = 'DTSTART;VALUE=DATE:' . $day( $start )->format( 'Ymd' );
		$lines[] = 'DTEND;VALUE=DATE:' . $day( max( $start, $end - 1 ) )->modify( '+1 day' )->format( 'Ymd' );
	} else {
		$lines[] = 'DTSTART:' . $utc( $start );
		if ( $end > $start ) {
			$lines[] = 'DTEND:' . $utc( $end );
		}
	}
	$lines[] = 'SUMMARY:' . cic_ics_escape( trim( cic_event_cal_plain( $e['title'] ?? '' ) ) );
	$loc     = trim( cic_event_cal_plain( $e['loc'] ?? '' ) );
	if ( '' !== $loc ) {
		$lines[] = 'LOCATION:' . cic_ics_escape( $loc );
	}
	$desc    = mb_substr( trim( cic_event_cal_plain( $e['desc'] ?? '' ) ), 0, 300, 'UTF-8' );
	$lines[] = 'DESCRIPTION:' . cic_ics_escape( implode( "\n\n", array_filter( [ $desc, $url ], fn( $x ) => '' !== $x ) ) );
	if ( '' !== $url ) {
		$lines[] = 'URL:' . $url;
	}
	$lines[] = ! empty( $e['cancelled'] ) ? 'STATUS:CANCELLED' : 'STATUS:CONFIRMED'; // CONFIRMED again after a Restore
	$lines[] = 'END:VEVENT';
	return $lines;
}

/**
 * PURE. The whole calendar: its header, each entry's lines (cic_event_cal_entry()), every line folded (cic_ics_fold(): at
 * most 75 bytes, never inside a character) and ended with CRLF. $subscribe false is a one-Event download: no calendar
 * name and no refresh, so importing it adds the Event and makes no new calendar.
 */
function cic_event_cal_text( array $entries, string $name, bool $subscribe = true ): string {
	$lines = [ 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Careers & Industry//Site calendar//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH' ];
	if ( $subscribe ) {
		$lines[] = 'X-WR-CALNAME:' . cic_ics_escape( cic_event_cal_plain( $name ) );
		$lines[] = 'REFRESH-INTERVAL;VALUE=DURATION:PT1H';
		$lines[] = 'X-PUBLISHED-TTL:PT1H'; // the same, as Outlook reads it
	}
	foreach ( $entries as $entry ) {
		foreach ( (array) $entry as $line ) {
			$lines[] = (string) $line;
		}
	}
	$lines[] = 'END:VCALENDAR';
	return implode( "\r\n", array_map( 'cic_ics_fold', $lines ) ) . "\r\n";
}

/**
 * PURE (S7). Whether a Published Event is in the Site calendar: one that ended no more than 30 days ago (or is still to
 * come); a Cancelled one ($cancelled, when it was cancelled) only while it was cancelled no more than 30 days ago.
 */
function cic_event_cal_window( int $end, int $cancelled, int $now ): bool {
	$from = $now - 30 * DAY_IN_SECONDS;
	return $cancelled > 0 ? $cancelled >= $from : $end >= $from;
}

/**
 * PURE (S7). Whether the current Expo ($expo: cic_expo_current()'s row) is in the Site calendar: a public one (Published,
 * or marked Past once over) with a date, while it is still to come or ended no more than 30 days ago (as an Event).
 */
function cic_event_cal_expo_shown( ?array $expo, int $now ): bool {
	return $expo
		&& in_array( (string) ( $expo['status'] ?? '' ), [ 'published', 'past' ], true )
		&& (int) ( $expo['start_ts'] ?? 0 ) > 0
		&& cic_event_cal_window( (int) ( $expo['end_ts'] ?? 0 ), 0, $now );
}

/** PURE. Whether a request path (as WordPress reads it, relative to home) is the Site calendar's: its own, or the home address (?ci_calendar=1). */
function cic_event_cal_path_ok( string $path ): bool {
	return in_array( trim( $path, '/' ), [ '', 'site-calendar.ics' ], true );
}

/** PURE. The download's file name: the slug's letters, digits and hyphens (a %-encoded letter is dropped), .ics. */
function cic_event_cal_filename( string $slug ): string {
	$name = trim( (string) preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) preg_replace( '/%[0-9a-f]{2}/i', '', $slug ) ) ), '-' );
	return ( '' !== $name ? $name : 'event' ) . '.ics';
}

/** The Site calendar's address (S6): <home>/site-calendar.ics, or /?ci_calendar=1 without pretty permalinks. */
function cic_event_cal_url(): string {
	return get_option( 'permalink_structure' ) ? home_url( '/site-calendar.ics' ) : home_url( '/?ci_calendar=1' );
}

/** The host every UID ends with. */
function cic_event_cal_host(): string {
	return (string) ( wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'careers.local' );
}

/** The calendar's name (S9): the site's name and " events". */
function cic_event_cal_name(): string {
	return trim( cic_event_cal_plain( get_bloginfo( 'name' ) ) . ' events' );
}

/** One Published Event's entry (cic_event_cal_entry()'s $e, without tz). */
function cic_event_cal_input( WP_Post $post, array $facts ): array {
	$mod = cic_event_cal_stamp( (int) strtotime( (string) $post->post_modified_gmt . ' UTC' ), (int) $facts['cancelled'], (int) get_post_meta( (int) $post->ID, '_cic_ev_touched', true ) );
	return [
		'uid'       => ( '' !== $facts['key'] ? $facts['key'] : cic_event_key( (int) $post->ID ) ) . '@' . cic_event_cal_host(),
		'title'     => (string) $post->post_title,
		'start'     => (int) $facts['start'],
		'end'       => (int) $facts['end'],
		'allday'    => (bool) $facts['allday'],
		'loc'       => (string) $facts['loc'],
		'desc'      => (string) $facts['desc'],
		'url'       => cic_event_url( $post ),
		'modified'  => $mod,
		'cancelled' => (int) $facts['cancelled'] > 0,
	];
}

/**
 * The Events in the Site calendar (S7), earliest first, as entries without tz. Built once and kept for an hour, or until
 * an Event changes (cic_ev_site_bust() clears it): Published Events only, never a Draft, a scheduled, private, trashed or
 * password-protected one.
 */
function cic_event_cal_events(): array {
	$out = get_transient( 'cic_ev_cal' );
	if ( is_array( $out ) ) {
		return $out;
	}
	$now   = time();
	$from  = $now - 30 * DAY_IN_SECONDS; // as cic_event_cal_window(), which decides
	$posts = get_posts(
		[
			'post_type'        => 'ci_event',
			'post_status'      => 'publish',
			'has_password'     => false,
			'posts_per_page'   => -1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'meta_key'         => 'cic_ev_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'          => [
				'meta_value_num' => 'ASC',
				'ID'             => 'ASC',
			],
			'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'OR',
				[
					'key'     => 'cic_ev_end',
					'value'   => $from,
					'type'    => 'NUMERIC',
					'compare' => '>=',
				],
				[
					'key'     => 'cic_ev_cancelled',
					'value'   => $from,
					'type'    => 'NUMERIC',
					'compare' => '>=',
				],
			],
		]
	);
	$out   = [];
	foreach ( $posts as $post ) {
		if ( 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
			continue;
		}
		$facts = cic_event_facts( (int) $post->ID );
		if ( $facts['start'] > 0 && cic_event_cal_window( $facts['end'], $facts['cancelled'], $now ) ) {
			$out[] = cic_event_cal_input( $post, $facts );
		}
	}
	set_transient( 'cic_ev_cal', $out, HOUR_IN_SECONDS );
	return $out;
}

/**
 * PURE. The UIDs of the current Expo's two entries in the Site calendar (S8): the Expo's site-expo-<id> (not expo-<id>,
 * the Expo Attendee's own emailed invite) and its Review Event's site-expo-<id>-review, both from the Expo's ID, which
 * never changes (the Review Event's row id does whenever the Expo's date moves, ADR 0001), so a subscriber's entry is
 * updated, never doubled.
 *
 * @return array{expo: string, review: string}
 */
function cic_event_cal_expo_uids( int $expo_id, string $host ): array {
	return [
		'expo'   => 'site-expo-' . $expo_id . '@' . $host,
		'review' => 'site-expo-' . $expo_id . '-review@' . $host,
	];
}

/**
 * The current Expo's entries (S7), read each time (an Expo's changes do not clear the Events' cache): the Expo as one
 * all-day entry on its day linking to the Expo page, and its Review Event, when it has one that is not Cancelled, at its
 * own times linking to its page.
 */
function cic_event_cal_expo(): array {
	$expo = function_exists( 'cic_expo_current' ) ? cic_expo_current() : null;
	if ( ! cic_event_cal_expo_shown( $expo, time() ) ) {
		return [];
	}
	$uids = cic_event_cal_expo_uids( (int) $expo['id'], cic_event_cal_host() );
	$out  = [
		[
			'uid'       => $uids['expo'],
			'title'     => (string) $expo['title'],
			'start'     => (int) $expo['start_ts'],
			'end'       => (int) $expo['end_ts'],
			'allday'    => true,
			'loc'       => (string) ( $expo['venue'] ?? '' ),
			'desc'      => (string) ( $expo['intro'] ?? '' ),
			'url'       => function_exists( 'cic_expo_page_url' ) ? cic_expo_page_url() : '',
			'modified'  => (int) strtotime( (string) ( $expo['updated'] ?? '' ) . ' UTC' ),
			'cancelled' => false,
		],
	];
	$row  = function_exists( 'cic_expo_review' ) ? cic_expo_review( (int) $expo['id'] ) : null;
	if ( $row && ! cic_rev_is_cancelled( $row ) && (int) $row['start_ts'] > 0 && cic_event_cal_window( (int) $row['end_ts'], 0, time() ) ) {
		$out[] = [
			'uid'       => $uids['review'],
			'title'     => (string) $row['title'],
			'start'     => (int) $row['start_ts'],
			'end'       => (int) $row['end_ts'],
			'allday'    => (bool) (int) $row['allday'],
			'loc'       => (string) $row['loc'],
			'desc'      => (string) $row['descr'],
			'url'       => cic_rev_url( $row ),
			'modified'  => (int) strtotime( (string) $row['updated'] . ' UTC' ),
			'cancelled' => false,
		];
	}
	return $out;
}

/** S7's entries, earliest first: the Events' and the Expo's, each with the zone their days are in (cic_event_cal_entry()'s $e). */
function cic_event_cal_entries(): array {
	$all = array_merge( cic_event_cal_events(), cic_event_cal_expo() );
	usort( $all, fn( $a, $b ) => $a['start'] <=> $b['start'] ); // stable: Events keep their order
	return array_map( fn( $e ) => $e + [ 'tz' => cic_ev_tz() ], $all );
}

/** Send a calendar and stop (S9): public for 15 minutes, never indexed or sniffed; $file names a download. */
function cic_event_cal_send( string $body, string $file = '' ): void {
	status_header( 200 );
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Cache-Control: public, max-age=900' );
	header( 'X-Robots-Tag: noindex' );
	header( 'X-Content-Type-Options: nosniff' );
	if ( '' !== $file ) {
		header( 'Content-Disposition: attachment; filename="' . $file . '"' ); // letters, digits, hyphens (cic_event_cal_filename())
	}
	header( 'Content-Length: ' . strlen( $body ) );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar text, escaped by cic_ics_escape()
	exit;
}

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'ci_calendar';
		return $vars;
	}
);

/* The Site calendar's address. Added before the Event rules' flush check (routes.php, priority 21), which flushes once for it. */
add_action(
	'init',
	function () {
		add_rewrite_rule( '^site-calendar\.ics$', 'index.php?ci_calendar=1', 'top' );
	},
	19
);

/*
 * The Site calendar, answered as soon as the request is read: before the page query, WordPress's own headers and any
 * output. ci_calendar means it only at its own address or the home address; anywhere else it is dropped and the page
 * there is shown (a real file at site-calendar.ics is served by the web server before WordPress is asked).
 */
add_action(
	'parse_request',
	function ( $wp ) {
		if ( '1' !== (string) ( $wp->query_vars['ci_calendar'] ?? '' ) ) {
			return;
		}
		if ( ! cic_event_cal_path_ok( (string) $wp->request ) ) {
			unset( $wp->query_vars['ci_calendar'] );
			return;
		}
		cic_event_cal_send( cic_event_cal_text( array_map( 'cic_event_cal_entry', cic_event_cal_entries() ), cic_event_cal_name() ) );
	}
);

/*
 * S10: <an Event's address>?ics=1 downloads that one Event, for any Published Event (after an old address has been sent
 * on to the current one, carrying the query: routes.php, priority 1). Not found for any other: a Draft a signed-in
 * editor could open (WordPress shows it as a preview), a scheduled, private or password-protected one.
 */
add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['ics'] ) || '1' !== $_GET['ics'] || ! is_singular( 'ci_event' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public download
			return;
		}
		$post  = get_queried_object();
		$facts = $post instanceof WP_Post ? cic_event_facts( (int) $post->ID ) : null;
		if ( ! $facts || 'publish' !== $post->post_status || '' !== (string) $post->post_password || $facts['start'] <= 0 ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}
		$entry = cic_event_cal_entry( cic_event_cal_input( $post, $facts ) + [ 'tz' => cic_ev_tz() ] );
		cic_event_cal_send( cic_event_cal_text( [ $entry ], cic_event_cal_name(), false ), cic_event_cal_filename( (string) $post->post_name ) );
	},
	2
);
