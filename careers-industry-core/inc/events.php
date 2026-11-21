<?php
/**
 * Events for the site's lists: every upcoming Published Event that is not Cancelled (inc/events/), shaped for the theme and cached.
 * Served at /wp-json/ci/v1/events, as the lists show it (cic_events_for_lists()).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Events are entered and shown in Chicago time, not the WordPress site zone, which is often left at UTC. */
function cic_ev_tz() {
	static $tz = null;
	if ( ! $tz ) {
		$tz = new DateTimeZone( 'America/Chicago' );
	}
	return $tz;
}

/** Site pages an Event can land on (Event Type key => label). */
function cic_ev_pages() {
	return [
		'workshops'   => 'Workshops',
		'speakers'    => 'Guest Speakers',
		'exhibitions' => 'Exhibitions',
		'reviews'     => 'Portfolio Reviews',
		'field-trips' => 'Field Trips',
	];
}

/**
 * Upcoming Events shaped for the theme (cic_event_row()), soonest first.
 * Built once and kept for 10 minutes (or until an Event changes), not on every page view; the filter runs after,
 * since sign-up details depend on who is looking.
 */
function cic_events_for_site() {
	$out = get_transient( 'cic_ev_site' );
	if ( ! is_array( $out ) ) {
		$out = cic_events_for_site_build();
		set_transient( 'cic_ev_site', $out, 10 * MINUTE_IN_SECONDS );
	}
	return apply_filters( 'cic_events_for_site', cic_event_rows_live( (array) $out, time() ) ); // an Event that ended since the list was cached is not listed
}

/** The Events list before the cic_events_for_site filter. */
function cic_events_for_site_build() {
	$tz  = cic_ev_tz();
	$now = time();
	$out = [];
	foreach ( cic_events_query( [ 'state' => 'upcoming' ] ) as $post ) {
		$facts = cic_event_facts( (int) $post->ID );
		if ( $facts['start'] <= 0 || $facts['cancelled'] ) { // P8: a Cancelled Event keeps its page but is not listed
			continue;
		}
		$img = get_the_post_thumbnail_url( $post, 'large' );
		$ev  = cic_event_row(
			[
				'key'   => '' !== $facts['key'] ? $facts['key'] : cic_event_key( (int) $post->ID ),
				'title' => (string) $post->post_title,
				'url'   => cic_event_url( $post ),
				'img'   => $img ? (string) $img : (string) apply_filters( 'cic_event_default_img', '', $facts['type'] ),
			] + $facts,
			$now,
			$tz
		);
		$row = $facts['booking'] ? cic_event_rev( (int) $post->ID ) : null;
		if ( $row && 'cancelled' !== $row['status'] && cic_event_rev_live( $row ) ) { // B10: its Review Event is listed as the Event, booked on its page
			$ev = [
				'rev'    => cic_event_url( $post ),
				'format' => cic_rev_format( $row ),
			] + $ev;
		}
		$out[] = $ev;
	}
	return $out;
}

/**
 * The rows the site's lists show (the theme's page data and /ci/v1/events): cic_events_for_site() with each Series
 * folded into one entry (S4), plus the current public Expo while it is still to come, as one entry linking to its page
 * with no sign-up (S11; the theme shows it on Fairs & Events only). Sign-up, the account page and the staff screens
 * read cic_events_for_site(), one row per Event.
 */
function cic_events_for_lists() {
	$rows = (array) cic_events_for_site();
	$expo = function_exists( 'cic_expo_current' ) ? cic_expo_current() : null;
	$now  = time();
	if ( $expo && 'published' === ( $expo['status'] ?? '' ) && (int) $expo['start_ts'] > 0 && (int) $expo['end_ts'] > $now ) {
		$row    = array_merge(
			cic_event_row(
				[
					'title'  => (string) $expo['title'],
					'url'    => function_exists( 'cic_expo_page_url' ) ? cic_expo_page_url() : '',
					'start'  => (int) $expo['start_ts'],
					'end'    => (int) $expo['end_ts'],
					'allday' => false,
					'loc'    => (string) $expo['venue'],
					'aud'    => 'SP',
				],
				$now,
				cic_ev_tz()
			),
			[
				'type'   => 'expo',
				'signup' => false,
			]
		);
		$at     = 0;
		$starts = array_map( fn( $r ) => (int) ( $r['ts'] ?? 0 ), $rows );
		while ( $at < count( $starts ) && $starts[ $at ] <= $row['ts'] ) {
			++$at;
		}
		array_splice( $rows, $at, 0, [ $row ] );
	}
	return cic_event_rows_folded( $rows, cic_ev_tz() );
}

function cic_ev_site_bust() {
	delete_transient( 'cic_ev_site' );
}

/* An Event saved, published, trashed or deleted, or its photo changed, changes the lists. */
add_action( 'save_post_ci_event', 'cic_ev_site_bust', 99 ); // after the Details box has saved the facts
foreach ( [ 'deleted_post', 'trashed_post', 'untrashed_post' ] as $cic_hook ) {
	add_action(
		$cic_hook,
		function ( $id, $post = null ) {
			$type = $post instanceof WP_Post ? $post->post_type : get_post_type( $id );
			if ( 'ci_event' === $type ) {
				cic_ev_site_bust();
			}
		},
		10,
		2
	);
}
foreach ( [ 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ] as $cic_hook ) {
	add_action(
		$cic_hook,
		function ( $meta_id, $object_id, $meta_key ) {
			if ( '_thumbnail_id' === $meta_key && 'ci_event' === get_post_type( (int) $object_id ) ) {
				cic_ev_site_bust();
			}
		},
		10,
		3
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/events',
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$res = new WP_REST_Response( cic_events_for_lists() );
					$res->header( 'Cache-Control', 'public, max-age=300' );
					return $res;
				},
			]
		);
	}
);
