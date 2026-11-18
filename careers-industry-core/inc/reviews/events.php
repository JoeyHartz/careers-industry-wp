<?php
/**
 * Portfolio reviews: finding Review Events in the Webtools calendar feed and keeping them in sync.
 *
 * A Review Event is an occurrence of a calendar event that the Events settings send to the Reviews page. Its ID is the
 * event's UID plus its local date (ADR 0001), so a time change on the same day keeps the ID and a series gets one ID per date.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A Review Event's ID: its UID (trimmed, lowercase) and local date. */
function cic_rev_id( $uid, $start, DateTimeZone $tz ) {
	return md5( strtolower( trim( $uid ) ) . '|' . wp_date( 'Y-m-d', $start, $tz ) );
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
 * Pair stored Review Events (rows: id, uid, start_ts, end_ts, status) with the feed's occurrences.
 *
 * @return array insert: occurrences; update: id => occurrence (same times); moved: id => occurrence (new times);
 *               missing: ids gone from a good feed, still to come and not cancelled
 */
function cic_rev_match( array $rows, array $occs, $feed_ok, $now ) {
	$res = [
		'insert'  => [],
		'update'  => [],
		'moved'   => [],
		'missing' => [],
	];
	$by  = [];
	foreach ( $occs as $o ) {
		$by[ $o['id'] ] = $o;
	}
	$free = []; // rows with no occurrence under their ID
	foreach ( $rows as $r ) {
		if ( isset( $by[ $r['id'] ] ) ) {
			$o = $by[ $r['id'] ];
			unset( $by[ $r['id'] ] );
			if ( $r['status'] === 'cancelled' || ( (int) $o['start'] === (int) $r['start_ts'] && (int) $o['end'] === (int) $r['end_ts'] ) ) { // staff cancelled it: wording only, never moved
				$res['update'][ $r['id'] ] = $o;
			} else {
				$res['moved'][ $r['id'] ] = $o;
			}
		} else {
			$free[] = $r;
		}
	}
	// A single event that now sits on another date: it's the same Review Event, moved.
	$by_uid = [];
	foreach ( $by as $o ) {
		if ( $o['series'] === '' ) {
			$by_uid[ strtolower( trim( $o['uid'] ) ) ][] = $o;
		}
	}
	$free_uid = [];
	foreach ( $free as $r ) {
		$free_uid[ strtolower( trim( $r['uid'] ) ) ][] = $r;
	}
	foreach ( $free as $r ) {
		$u = strtolower( trim( $r['uid'] ) );
		if ( $r['status'] !== 'cancelled' && (int) $r['start_ts'] > $now && count( $free_uid[ $u ] ) === 1 && isset( $by_uid[ $u ] ) && count( $by_uid[ $u ] ) === 1 ) {
			$o = $by_uid[ $u ][0];
			unset( $by[ $o['id'] ] );
			$res['moved'][ $r['id'] ] = $o;
		} elseif ( $feed_ok && $r['status'] !== 'cancelled' && (int) $r['start_ts'] > $now ) {
			$res['missing'][] = $r['id'];
		}
	}
	$res['insert'] = array_values( $by );
	return $res;
}

/** A Review Event's address: its date and title, with -2, -3… when that's taken. */
function cic_rev_slug( $title, $start, DateTimeZone $tz, array $taken ) {
	$base = substr( wp_date( 'Y-m-d', $start, $tz ) . '-' . sanitize_title( $title ), 0, 130 );
	$base = rtrim( $base, '-' );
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

/**
 * Compare the calendar with the stored Review Events: add new ones, refresh wording, apply a changed time (cic_rev_shift;
 * it is flagged 'moved' only while that can't be done, and retried on the next sync) and flag one that left the calendar
 * (missing). Nothing is cancelled or removed here; staff decide about a missing one (see cic_rev_alert).
 *
 * The "missing" rule only counts when the calendar was just read. cic_ev_fetch() quietly hands back its last good copy
 * when the live read fails, so a read is trusted only when the Events cache is warm and the last check used a feed
 * (cic_ev_log 'used'): a failed check logs no feed, and its fallback copy is cached for a few minutes too.
 */
function cic_rev_sync() {
	global $wpdb;
	static $running = false;
	if ( $running || ! cic_lock( 'rev_sync', 0 ) ) { // one sync at a time: an overlapping one (feed refresh and cron) would apply and announce a change twice
		return;
	}
	$running = true;
	$events  = cic_ev_fetch( ! cic_ev_fresh() ); // a cold cache is read live here, so a stale copy isn't taken for the feed
	$log     = (array) get_option( 'cic_ev_log', [] );
	$ok      = is_array( $events ) && $events && cic_ev_fresh() && ! empty( $log['used'] );
	if ( ! is_array( $events ) ) {
		$running = false;
		cic_unlock( 'rev_sync' );
		return;
	}
	$tz   = cic_ev_tz();
	$now  = time();
	$occs = cic_rev_occurrences( $events, fn( $e ) => cic_ev_page_for( $e ) === 'reviews', $now - DAY_IN_SECONDS, $now + 180 * DAY_IN_SECONDS, $tz );
	$t    = cic_rev_tables()['events'];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$rows  = (array) $wpdb->get_results( "SELECT id, uid, slug, start_ts, end_ts, new_start, new_end, status, settings FROM $t", ARRAY_A );
	$taken = array_column( $rows, 'slug' );
	$m     = cic_rev_match( $rows, $occs, $ok, $now );
	$stamp = current_time( 'mysql', true );
	$by_id = array_column( $rows, null, 'id' );
	$text  = fn( $o ) => [
		'title'  => $o['title'],
		'loc'    => $o['loc'],
		'descr'  => $o['desc'],
		'url'    => $o['url'],
		'allday' => (int) $o['allday'],
	];
	foreach ( $m['insert'] as $o ) {
		$slug    = cic_rev_slug( $o['title'], $o['start'], $tz, $taken );
		$taken[] = $slug;
		$wpdb->insert(
			$t,
			[
				'id'       => $o['id'],
				'uid'      => $o['uid'],
				'slug'     => $slug,
				'start_ts' => $o['start'],
				'end_ts'   => $o['end'],
				'status'   => 'active',
				'settings' => '{}',
				'zoom'     => '',
				'created'  => $stamp,
				'updated'  => $stamp,
			] + $text( $o )
		);
	}
	// staff chose "Keep it" for an event that left the calendar: it is ignored until the calendar shows it again
	$unkeep = function ( $id ) use ( $by_id ) {
		$cur = (array) json_decode( (string) $by_id[ $id ]['settings'], true );
		if ( ! isset( $cur['kept'] ) ) {
			return [];
		}
		unset( $cur['kept'] );
		return [ 'settings' => wp_json_encode( (object) $cur ) ];
	};
	foreach ( $m['update'] as $id => $o ) {
		$was = $by_id[ $id ]['status'];
		$set = $text( $o ) + $unkeep( $id );
		if ( $was === 'missing' || $was === 'moved' ) { // back in the feed at its first time
			$set += [
				'status'    => 'active',
				'new_start' => 0,
				'new_end'   => 0,
			];
		}
		$wpdb->update( $t, $set + [ 'updated' => $stamp ], [ 'id' => $id ] );
	}
	foreach ( $m['moved'] as $id => $o ) {
		$r       = $by_id[ $id ];
		$changed = $r['status'] !== 'moved' || (int) $r['new_start'] !== (int) $o['start'] || (int) $r['new_end'] !== (int) $o['end'];
		$was     = [
			'start_ts' => (int) $r['start_ts'],
			'end_ts'   => (int) $r['end_ts'],
		];
		$booked  = cic_rev_booked_count( $id, true );
		$wpdb->update(
			$t,
			$text( $o ) + $unkeep( $id ) + [
				'new_start' => $o['start'],
				'new_end'   => $o['end'],
				'status'    => 'moved',
				'updated'   => $stamp,
			],
			[ 'id' => $id ]
		);
		// The calendar is the source of truth (ADR 0001): the change is applied now, the way staff's Shift does it. Only when it
		// can't be (the event is busy, or its new date is taken by another Review Event) does it stay 'moved' for staff to see.
		// Only from a fresh read of the live feed, and never for an event already under way or past: those stay flagged for staff.
		if ( $ok && (int) $r['start_ts'] > $now && cic_rev_shift( $id ) ) {
			do_action( 'cic_rev_alert', cic_rev_id( $r['uid'], (int) $o['start'], $tz ), 'moved_applied', $was + [ 'booked' => $booked ] ); // an FYI for staff
		} elseif ( $changed ) {
			do_action( 'cic_rev_alert', $id, 'moved' ); // staff are told once per change
		}
	}
	foreach ( $m['missing'] as $id ) {
		if ( $by_id[ $id ]['status'] === 'missing' || ! empty( ( (array) json_decode( (string) $by_id[ $id ]['settings'], true ) )['kept'] ) ) {
			continue; // flagged already, or staff chose to keep it
		}
		$wpdb->update(
			$t,
			[
				'status'  => 'missing',
				'updated' => $stamp,
			],
			[ 'id' => $id ]
		);
		do_action( 'cic_rev_alert', $id, 'missing' );
	}
	// phpcs:enable
	if ( $ok ) {
		cic_rev_signup_cleanup( $events );
	}
	$running = false;
	cic_unlock( 'rev_sync' );
	do_action( 'cic_rev_synced' );
}

/**
 * Once (option cic_rev_signup_cleanup_v): remove the generic event sign-ups that were made for Review Events before they got
 * their own page (the old "Sign up" button on the lists). They were never bookings, so it's silent (no emails, no waitlist
 * promotion); each person affected gets one activity-log line. Review Events are told by the feed's events on the Reviews page
 * and by the stored Review Events' title and location (event key), so past ones are caught too. Only runs from a good feed read.
 */
function cic_rev_signup_cleanup( array $events ) {
	global $wpdb;
	if ( get_option( 'cic_rev_signup_cleanup_v' ) === '1' || ! function_exists( 'cic_acct_tables' ) ) {
		return;
	}
	$keys = [];
	foreach ( $events as $e ) {
		if ( cic_ev_page_for( $e ) === 'reviews' ) {
			$keys[ cic_ev_key( $e ) ] = true;
		}
	}
	$t = cic_rev_tables()['events'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	foreach ( (array) $wpdb->get_results( "SELECT title, loc FROM $t", ARRAY_A ) as $r ) {
		$keys[ cic_ev_key(
			[
				'title'    => $r['title'],
				'location' => $r['loc'],
			]
		) ] = true;
	}
	$keys = array_keys( $keys );
	if ( $keys ) {
		$su = cic_acct_tables()['signups'];
		$in = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- the plugin's own table
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, event_title FROM $su WHERE event_key IN ($in)", $keys ), ARRAY_A );
		if ( $rows ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM $su WHERE event_key IN ($in)", $keys ) );
		}
		// phpcs:enable
		$by_user = [];
		foreach ( $rows as $r ) {
			$by_user[ (int) $r['user_id'] ][] = $r['event_title'];
		}
		foreach ( $by_user as $uid => $titles ) {
			cic_log( 'rev_signup_cleanup', $uid, 'Removed ' . count( $titles ) . ' generic event sign-up(s) for Review Events: ' . implode( ', ', array_unique( $titles ) ) );
		}
	}
	update_option( 'cic_rev_signup_cleanup_v', '1', true );
}

/* A good read of the calendar saves its copy (the option only changes when the feed did); the hourly run is the safety net. */
add_action( 'update_option_cic_ev_stale', 'cic_rev_sync' );
add_action( 'cic_rev_hourly', 'cic_rev_sync' );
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

/** A Review Event's page address. */
function cic_rev_url( array $row ) {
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
 * Whether the request carries a genuine emailed link for this Review Event: a signed Session Survey link (?survey=&w=&t=) or a
 * no-account Reviewer's own link (?r=&t=). Those keep working for an event that left the calendar (so people can still answer
 * a survey, cancel or withdraw); the page then offers nothing else.
 */
function cic_rev_link_ok( array $row ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the signature or the token is the proof
	$q = fn( $k ) => isset( $_GET[ $k ] ) && is_scalar( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ $k ] ) ) : '';
	// phpcs:enable
	if ( '' !== $q( 'survey' ) && ctype_digit( $q( 'survey' ) ) ) {
		$s = cic_rev_session( (int) $q( 'survey' ) );
		return $s && $s['event_id'] === $row['id'] && cic_rev_survey_ok( (int) $q( 'survey' ), $q( 'w' ), $q( 't' ) );
	}
	if ( '' !== $q( 'r' ) && ctype_digit( $q( 'r' ) ) && '' !== $q( 't' ) ) {
		$r = cic_rev_reviewer( (int) $q( 'r' ) );
		return $r && $r['event_id'] === $row['id'] && '' !== (string) $r['token'] && hash_equals( (string) $r['token'], $q( 't' ) );
	}
	return false;
}

/** The Review Event a page request is for: the row, or null (none asked for, unknown, cancelled, or gone from the calendar without an emailed link). */
function cic_rev_requested() {
	$slug = (string) get_query_var( 'ci_rev' );
	if ( $slug === '' ) {
		return null;
	}
	$row = cic_rev_event( $slug );
	if ( ! $row || $row['slug'] !== $slug || 'cancelled' === $row['status'] ) {
		return null;
	}
	return 'missing' === $row['status'] && ! cic_rev_link_ok( $row ) ? null : $row;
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

/* A Session Survey link is personal (the page asks one person about one session): never cache it. */
add_action(
	'template_redirect',
	function () {
		if ( isset( $_GET['survey'] ) && cic_rev_requested() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides caching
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
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status IN ('active','moved') AND IF(end_ts > start_ts, end_ts, start_ts) >= %d ORDER BY start_ts", time() - 2 * HOUR_IN_SECONDS ), ARRAY_A );
	foreach ( $rows as &$r ) {
		$r['settings'] = array_merge( cic_rev_settings_defaults(), (array) json_decode( (string) $r['settings'], true ) );
	}
	return $rows;
}

/** One line for a Review Event's date row or heading: its times in the site's time zone. */
function cic_rev_time( array $row ) {
	return cic_ev_time(
		[
			'allday' => ! empty( $row['allday'] ),
			'start'  => (int) $row['start_ts'],
			'end'    => (int) $row['end_ts'],
		]
	);
}

/** The Reviews page's date rows: one per upcoming Review Event, each with its own page (the calendar list groups a series). */
function cic_rev_for_site() {
	$tz  = cic_ev_tz();
	$out = [];
	foreach ( cic_rev_upcoming_rows() as $r ) {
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

/** The sub-page's Review Event for the theme (the public fields, plus its date and time as the site shows them). */
function cic_rev_front() {
	$row = cic_rev_requested();
	if ( ! $row ) {
		return null;
	}
	return cic_rev_public( $row ) + [
		'date' => wp_date( 'Y-m-d', (int) $row['start_ts'], cic_ev_tz() ),
		'time' => cic_rev_time( $row ),
	];
}

/* A synced calendar changes the Review Events the Reviews page links to. */
add_action( 'cic_rev_synced', 'cic_ev_site_bust' );
