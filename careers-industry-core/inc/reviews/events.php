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
 * @return array[] id, uid, start, end, title, loc, desc, url, series ('' unless the event repeats)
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
				if ( ! isset( $overridden[ $key ][ $s ] ) ) {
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
 * Compare the calendar with the stored Review Events: add new ones, refresh wording, flag a changed time (moved) and
 * one that left the calendar (missing). Nothing is cancelled or removed here; staff decide (see cic_rev_alert).
 *
 * The "missing" rule only counts when the calendar was just read. cic_ev_fetch() quietly hands back its last good copy
 * when the live read fails, so a read is trusted only when the Events cache is warm and the last check used a feed
 * (cic_ev_log 'used'): a failed check logs no feed, and its fallback copy is cached for a few minutes too.
 */
function cic_rev_sync() {
	global $wpdb;
	static $running = false;
	if ( $running ) {
		return;
	}
	$running = true;
	$events  = cic_ev_fetch( ! cic_ev_fresh() ); // a cold cache is read live here, so a stale copy isn't taken for the feed
	$log     = (array) get_option( 'cic_ev_log', [] );
	$ok      = is_array( $events ) && $events && cic_ev_fresh() && ! empty( $log['used'] );
	if ( ! is_array( $events ) ) {
		$running = false;
		return;
	}
	$tz   = cic_ev_tz();
	$now  = time();
	$occs = cic_rev_occurrences( $events, fn( $e ) => cic_ev_page_for( $e ) === 'reviews', $now - DAY_IN_SECONDS, $now + 180 * DAY_IN_SECONDS, $tz );
	$t    = cic_rev_tables()['events'];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$rows  = (array) $wpdb->get_results( "SELECT id, uid, slug, start_ts, end_ts, new_start, new_end, status FROM $t", ARRAY_A );
	$taken = array_column( $rows, 'slug' );
	$m     = cic_rev_match( $rows, $occs, $ok, $now );
	$stamp = current_time( 'mysql', true );
	$by_id = array_column( $rows, null, 'id' );
	$text  = fn( $o ) => [
		'title' => $o['title'],
		'loc'   => $o['loc'],
		'descr' => $o['desc'],
		'url'   => $o['url'],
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
	foreach ( $m['update'] as $id => $o ) {
		$was = $by_id[ $id ]['status'];
		$set = $text( $o );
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
		$r = $by_id[ $id ];
		$wpdb->update(
			$t,
			$text( $o ) + [
				'new_start' => $o['start'],
				'new_end'   => $o['end'],
				'status'    => 'moved',
				'updated'   => $stamp,
			],
			[ 'id' => $id ]
		);
		if ( $r['status'] !== 'moved' || (int) $r['new_start'] !== (int) $o['start'] || (int) $r['new_end'] !== (int) $o['end'] ) {
			do_action( 'cic_rev_alert', $id, 'moved' ); // staff are told once per change
		}
	}
	foreach ( $m['missing'] as $id ) {
		if ( $by_id[ $id ]['status'] === 'missing' ) {
			continue;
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
	$running = false;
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
