<?php
/**
 * Portfolio reviews: Review Events, their pages under the Portfolio Reviews page, and the Reviews page's dates.
 *
 * Review Events are no longer read from the Webtools calendar; the Expo's (uid expo-<id>) is made on the site
 * (inc/expo/review.php). A Review Event's ID is a UID plus its local date (ADR 0001).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A Review Event's ID: its UID (trimmed, lowercase) and local date. */
function cic_rev_id( $uid, $start, DateTimeZone $tz ) {
	return md5( strtolower( trim( $uid ) ) . '|' . wp_date( 'Y-m-d', $start, $tz ) );
}

/**
 * PURE. A Review Event's ID once it starts at $start: an Event's (uid event-<ID>) keeps its own for life (B2), the Expo's
 * takes its new date's (ADR 0001).
 */
function cic_rev_next_id( array $row, int $start, DateTimeZone $tz ): string {
	return cic_event_rev_event_id( (string) $row['uid'] ) > 0 ? (string) $row['id'] : cic_rev_id( $row['uid'], $start, $tz );
}

/**
 * Every Review Event occurrence in [$from, $to), from the raw feed list. A recurring event is expanded, and an instance
 * the calendar moved (RECURRENCE-ID) replaces the one it was generated for. A missing end stays 0.
 *
 * @return array[] id, uid, start, end, allday, title, loc, desc, url, series ('' unless the event repeats)
 */
function cic_rev_occurrences( array $events, callable $is_review, $from, $to, DateTimeZone $tz ) {
	$events     = array_values( array_filter( $events, $is_review ) );
	$uid_of     = fn( $e ) => (string) ( $e['uid'] ?? '' ) !== '' ? (string) $e['uid'] : 'k-' . md5( strtolower( trim( ( $e['title'] ?? '' ) . '|' . ( $e['location'] ?? '' ) ) ) );
	$overridden = [];
	foreach ( $events as $e ) {
		if ( ! empty( $e['rid'] ) ) {
			$overridden[ strtolower( trim( $uid_of( $e ) ) ) ][ (int) $e['rid'] ] = true;
		}
	}
	$out  = [];
	$push = function ( $e, $s, $end, $series ) use ( &$out, $uid_of, $tz ) {
		$uid = $uid_of( $e );
		$id  = cic_rev_id( $uid, $s, $tz );
		if ( isset( $out[ $id ] ) ) {
			return;
		}
		$out[ $id ] = [
			'id'     => $id,
			'uid'    => $uid,
			'start'  => $s,
			'end'    => $end,
			'allday' => ! empty( $e['allday'] ),
			'title'  => (string) ( $e['title'] ?? '' ),
			'loc'    => (string) ( $e['location'] ?? '' ),
			'desc'   => (string) ( $e['desc'] ?? '' ),
			'url'    => (string) ( $e['url'] ?? '' ),
			'series' => $series ? strtolower( trim( $uid ) ) : '',
		];
	};
	foreach ( $events as $e ) {
		$start = (int) $e['start'];
		$end   = (int) ( $e['end'] ?? 0 );
		$dur   = $end > $start ? $end - $start : 0;
		$rule  = [];
		foreach ( explode( ';', (string) ( $e['rrule'] ?? '' ) ) as $kv ) {
			$x = explode( '=', $kv, 2 );
			if ( count( $x ) === 2 ) {
				$rule[ strtoupper( $x[0] ) ] = $x[1];
			}
		}
		if ( empty( $e['rid'] ) && $rule ) {
			$ics = [
				'rrule' => $rule,
				'start' => ( new DateTimeImmutable( '@' . $start ) )->setTimezone( $tz ),
			];
			$key = strtolower( trim( $uid_of( $e ) ) );
			foreach ( cic_ics_rrule_starts( $ics, $from - $dur, $to ) as $s ) {
				$skipped = in_array( $s, (array) ( $e['exdates'] ?? [] ), true ) || in_array( wp_date( 'Y-m-d', $s, $tz ), (array) ( $e['exdays'] ?? [] ), true ); // EXDATE: the calendar dropped this date
				if ( ! $skipped && ! isset( $overridden[ $key ][ $s ] ) ) {
					$push( $e, $s, $dur ? $s + $dur : 0, true );
				}
			}
			continue;
		}
		if ( $start < $to && max( $end, $start + 1 ) > $from ) {
			$push( $e, $start, $end, ! empty( $e['rid'] ) );
		}
	}
	$out = array_values( $out );
	usort( $out, fn( $a, $b ) => $a['start'] <=> $b['start'] );
	return $out;
}

/**
 * PURE. The stored Review Events the calendar sync compares with the feed: all but the Expo's (uid expo-<id>, ADR 0001's
 * 2026-11-18 amendment). That one is made on the site, not in Webtools, so it is never missing from the feed and its moves
 * come from the Expo (inc/expo/review.php).
 */
function cic_rev_sync_rows( array $rows ): array {
	return array_values( array_filter( $rows, fn( $r ) => ! cic_rev_is_expo_uid( (string) $r['uid'] ) ) );
}

/** PURE. Whether a Review Event's uid is one the site made for an Expo (expo-<Expo id>), not a Webtools one. */
function cic_rev_is_expo_uid( string $uid ): bool {
	return 1 === preg_match( '/^expo-\d+$/', strtolower( trim( $uid ) ) );
}

/** A Review Event's address under the Portfolio Reviews page (spec 12): its title, then its date, with -2, -3… when that's taken. */
function cic_rev_slug( $title, $start, DateTimeZone $tz, array $taken ) {
	$name = trim( substr( sanitize_title( $title ), 0, 119 ), '-' ); // the date always fits after it
	$base = ( '' !== $name ? $name . '-' : '' ) . wp_date( 'Y-m-d', $start, $tz );
	$slug = $base;
	for ( $n = 2; in_array( $slug, $taken, true ); $n++ ) {
		$slug = $base . '-' . $n;
	}
	return $slug;
}

/** What each Review Event setting is when staff haven't changed it. Format '' means "from the location". */
function cic_rev_settings_defaults() {
	return [
		'format'      => '',
		'len'         => 20,
		'gap'         => 0,
		'per_student' => 1,
		'book_days'   => 7,
		'close_hours' => 24,
		'approve_all' => false,
	];
}

/** One Review Event by ID or address: the row, its settings and Event Zoom Link decoded. */
function cic_rev_event( $id_or_slug ) {
	global $wpdb;
	$t = cic_rev_tables()['events'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %s OR slug = %s LIMIT 1", $id_or_slug, $id_or_slug ), ARRAY_A );
	if ( ! $r ) {
		return null;
	}
	$r['settings'] = array_merge( cic_rev_settings_defaults(), (array) json_decode( (string) $r['settings'], true ) );
	return $r;
}

/* Hourly: reminders (notify.php) and Session Surveys (survey.php). */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'cic_rev_hourly' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'cic_rev_hourly' );
		}
	}
);

/* ---------- Each Review Event's own page, under the Portfolio Reviews page ---------- */

/** Where the Portfolio Reviews page lives: [ page id, its path ], or null when it isn't published. */
function cic_rev_page() {
	$ids = (array) get_option( 'ci_pages', [] );
	$id  = (int) ( $ids['reviews'] ?? 0 );
	if ( ! $id || get_post_status( $id ) !== 'publish' ) {
		return null;
	}
	$path = get_page_uri( $id );
	return $path ? [ $id, $path ] : null;
}

/** A Review Event's page address: an Event's (uid event-<ID>) is the Event's own page (B9). */
function cic_rev_url( array $row ) {
	$event_id = cic_event_rev_event_id( (string) $row['uid'] );
	$event    = $event_id > 0 ? get_post( $event_id ) : null; // get_post( 0 ) would be the page being shown
	if ( $event && 'ci_event' === $event->post_type ) {
		return cic_event_url( $event );
	}
	if ( function_exists( 'ci_page_url' ) && cic_rev_page() ) {
		return ci_page_url( 'reviews' ) . $row['slug'] . '/';
	}
	return home_url( '/events/portfolio-reviews/' . $row['slug'] . '/' );
}

/** How a Review Event is held (Event Format): 'in-person', 'virtual' or 'hybrid'. Staff's choice, otherwise from the location. */
function cic_rev_format( array $row ) {
	$f = (string) ( $row['settings']['format'] ?? '' );
	if ( in_array( $f, [ 'in-person', 'virtual', 'hybrid' ], true ) ) {
		return $f;
	}
	return preg_match( '/zoom\.us|teams\.microsoft|^online$/i', trim( (string) $row['loc'] ) ) ? 'virtual' : 'in-person';
}

add_filter(
	'query_vars',
	function ( $v ) {
		$v[] = 'ci_rev';
		return $v;
	}
);

// The rule sends /<reviews page>/<address>/ to the Reviews page with the address as ci_rev.
// Rewrite rules are saved only when the page or its path changes, never on every request.
add_action(
	'init',
	function () {
		$p = cic_rev_page();
		if ( $p ) {
			add_rewrite_rule( '^' . preg_quote( $p[1], '#' ) . '/([a-z0-9-]+)/?$', 'index.php?page_id=' . $p[0] . '&ci_rev=$matches[1]', 'top' );
		}
		$sig = $p ? $p[0] . '|' . $p[1] : '';
		if ( get_option( 'cic_rev_rewrite' ) !== $sig ) {
			update_option( 'cic_rev_rewrite', $sig, true );
			flush_rewrite_rules( false );
		}
	},
	20
);

/* A real page under the Reviews page (e.g. /events/portfolio-reviews/faq/) is that page, not a Review Event address. */
add_filter(
	'request',
	function ( $qv ) {
		$p = cic_rev_page();
		if ( $p && ! empty( $qv['ci_rev'] ) ) {
			$child = get_page_by_path( $p[1] . '/' . $qv['ci_rev'] );
			if ( $child && $child->post_status === 'publish' ) {
				return [ 'page_id' => $child->ID ];
			}
		}
		return $qv;
	}
);

/**
 * The Review Event whose page is $slug under the Portfolio Reviews page, or null. Only a Review Event that is not an
 * Event's has a page there (B9: the Expo's); an Event's is on the Event's own page, so its slug there is not found.
 */
function cic_rev_page_row( string $slug ): ?array {
	$row = '' !== $slug ? cic_rev_event( $slug ) : null;
	return $row && $row['slug'] === $slug && cic_event_rev_event_id( (string) $row['uid'] ) === 0 ? $row : null;
}

/** The Review Event a page request is for: the row, or null (none asked for, unknown, an Event's, cancelled, or its Event not live: B7). */
function cic_rev_requested() {
	$slug = (string) get_query_var( 'ci_rev' );
	if ( $slug === '' ) {
		return null;
	}
	$row = cic_rev_page_row( $slug );
	return $row && $row['status'] !== 'cancelled' && cic_event_rev_live( $row ) ? $row : null;
}

add_action(
	'template_redirect',
	function () {
		if ( (string) get_query_var( 'ci_rev' ) !== '' && ! cic_rev_requested() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	},
	1
);

/* A Session Survey link is personal (the page asks one person about one session): never cache it, on the Expo's Review
	Event page or on any Event's page (one whose Review Event is not open says so, and is not cached either). */
add_action(
	'template_redirect',
	function () {
		if ( isset( $_GET['survey'] ) && ( cic_rev_requested() || is_singular( 'ci_event' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides caching
			nocache_headers();
		}
	},
	1
);

/* A Review Event's page shows the Review Event alone: whatever the Reviews page holds (the site's own sections, or
	blocks after Convert pages) is replaced for this request, so the page draws the same either way. */
add_action(
	'template_redirect',
	function () {
		global $wp_query, $post;
		if ( ! cic_rev_requested() || ! is_singular() ) {
			return;
		}
		$only = '<!-- wp:ci/section {"s":"reviews.event"} /-->';
		foreach ( [ $wp_query->queried_object ?? null, $wp_query->post ?? null, $post ] as $o ) {
			if ( $o instanceof WP_Post ) {
				$o->post_content = $only;
			}
		}
	},
	2
);

/* The address is the page's own: WordPress must not send it back to the Reviews page. */
add_filter(
	'redirect_canonical',
	function ( $to ) {
		return (string) get_query_var( 'ci_rev' ) !== '' ? false : $to;
	}
);

add_filter(
	'document_title_parts',
	function ( $parts ) {
		$row = cic_rev_requested();
		if ( $row ) {
			$parts['title'] = $row['title'];
		}
		return $parts;
	}
);

/** The upcoming active Review Events, soonest first, as the Reviews page lists them. */
function cic_rev_upcoming_rows() {
	global $wpdb;
	$t = cic_rev_tables()['events'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status <> 'cancelled' AND IF(end_ts > start_ts, end_ts, start_ts) >= %d ORDER BY start_ts", time() - 2 * HOUR_IN_SECONDS ), ARRAY_A );
	$rows = array_values( array_filter( $rows, 'cic_rev_is_listed' ) ); // which statuses show is the lifecycle's to say
	foreach ( $rows as &$r ) {
		$r['settings'] = array_merge( cic_rev_settings_defaults(), (array) json_decode( (string) $r['settings'], true ) );
	}
	return $rows;
}

/** One line for a Review Event's date row or heading: its times in the site's time zone. */
function cic_rev_time( array $row ) {
	return ! empty( $row['allday'] ) ? 'All day' : cic_event_times( (int) $row['start_ts'], (int) $row['end_ts'], cic_ev_tz() );
}

/**
 * The Reviews page's own date rows: one per upcoming Review Event that is not an Event's (the Expo's), each with its own
 * page. An Event's Review Event is listed as its Event (cic_events_for_site_build(), B10), so it appears once.
 */
function cic_rev_for_site() {
	$tz  = cic_ev_tz();
	$out = [];
	foreach ( cic_rev_upcoming_rows() as $r ) {
		if ( cic_event_rev_event_id( (string) $r['uid'] ) > 0 ) {
			continue;
		}
		$out[] = [
			'slug'   => $r['slug'],
			'rev'    => cic_rev_url( $r ),
			'date'   => wp_date( 'Y-m-d', (int) $r['start_ts'], $tz ),
			'ts'     => (int) $r['start_ts'],
			'time'   => cic_rev_time( $r ),
			't'      => $r['title'],
			'loc'    => $r['loc'],
			'desc'   => wp_trim_words( wp_strip_all_tags( $r['descr'] ), 40, '…' ),
			'format' => cic_rev_format( $r ),
			'status' => $r['status'],
		];
	}
	return $out;
}

/**
 * The Review Event this page shows, for the theme (the public fields, plus its date and time as the site shows them): the
 * Expo's on its page under Portfolio Reviews, or on an Event's page the Event's own while it is live (its view's rev).
 * Nothing about any other Review Event.
 */
function cic_rev_front() {
	static $on_event = [];

	$row = cic_rev_requested();
	if ( ! $row && is_singular( 'ci_event' ) && function_exists( 'cic_event_view' ) ) {
		$post = (int) get_queried_object_id();
		if ( ! array_key_exists( $post, $on_event ) ) { // asked for by the page data, the section scripts and the no-cache check
			$id                = cic_event_view( $post )['rev'];
			$on_event[ $post ] = '' !== $id ? cic_rev_event( $id ) : null;
		}
		$row = $on_event[ $post ];
	}
	if ( ! $row ) {
		return null;
	}
	return cic_rev_public( $row ) + [
		'date' => wp_date( 'Y-m-d', (int) $row['start_ts'], cic_ev_tz() ),
		'time' => cic_rev_time( $row ),
	];
}
