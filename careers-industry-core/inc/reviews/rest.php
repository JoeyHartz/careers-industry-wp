<?php
/**
 * Portfolio reviews: the public REST route for one Review Event. People, links and notes come with signed-in routes
 * later; this one is for anyone, so it carries only what the page itself shows.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** What anyone may see of a Review Event. */
function cic_rev_public( array $row ) {
	$set   = $row['settings'];
	$start = (int) $row['start_ts'];
	$close = $start - (int) $set['close_hours'] * HOUR_IN_SECONDS;
	return [
		'id'      => $row['id'],
		'slug'    => $row['slug'],
		'title'   => $row['title'],
		'desc'    => wp_strip_all_tags( $row['descr'] ),
		'loc'     => $row['loc'],
		'start'   => $start,
		'end'     => (int) $row['end_ts'],
		'format'  => cic_rev_format( $row ),
		'status'  => $row['status'],
		'areas'   => [],
		'open'    => 0,
		'windows' => [
			'signup_close' => $close,
			'book_open'    => $start - (int) $set['book_days'] * DAY_IN_SECONDS,
			'book_close'   => $close,
		],
	];
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/reviews/(?P<slug>[a-z0-9-]+)',
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$row = cic_rev_event( (string) $r['slug'] );
					if ( ! $row || $row['slug'] !== $r['slug'] || $row['status'] === 'cancelled' ) {
						return new WP_Error( 'cic_rev_none', 'No such review event.', [ 'status' => 404 ] );
					}
					return new WP_REST_Response( cic_rev_public( $row ) );
				},
			]
		);
	}
);
