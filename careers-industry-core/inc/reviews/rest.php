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
		'areas'   => function_exists( 'cic_rev_event_areas' ) ? cic_rev_event_areas( $row['id'] ) : [],
		'choices' => function_exists( 'cic_rev_areas' ) ? cic_rev_areas() : [],
		'open'    => function_exists( 'cic_rev_event_open' ) ? cic_rev_event_open( $row['id'] ) : 0,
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
					$out = cic_rev_public( $row );
					if ( is_user_logged_in() ) {
						// people only for someone signed in: this answer is personal, so it must never be cached
						$out += cic_rev_viewer_data( $row, get_current_user_id() );
						$resp = new WP_REST_Response( $out );
						$resp->header( 'Cache-Control', 'no-store, private' );
						return $resp;
					}
					return new WP_REST_Response( $out );
				},
			]
		);
	}
);

/** The token a Reviewer's own link carries (sent in the body, or as ?token= or ?t= on a read). */
function cic_rev_token( WP_REST_Request $q ) {
	return (string) ( $q->get_param( 'token' ) ?? $q->get_param( 't' ) ?? '' );
}

/**
 * Who may reach a sign-up's routes: its owner (signed in, with the nonce), whoever holds its token, or staff. Anyone else,
 * and a sign-up that doesn't exist, get the same refusal.
 */
function cic_rev_rest_can( WP_REST_Request $q ) {
	$uid = is_user_logged_in() ? get_current_user_id() : 0;
	if ( cic_rev_reviewer_can( (int) $q['rid'], $uid, cic_rev_token( $q ) ) ) {
		return true;
	}
	return new WP_Error( 'cic_rev_forbidden', 'This link doesn’t work.', [ 'status' => $uid ? 403 : 401 ] );
}

/** An answer about one person's sign-up: never cached. */
function cic_rev_private( $data, $status = 200 ) {
	$resp = new WP_REST_Response( $data, $status );
	$resp->header( 'Cache-Control', 'no-store, private' );
	return $resp;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/reviews/reviewer/(?P<rid>\d+)',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => 'cic_rev_rest_can',
					'callback'            => function ( WP_REST_Request $q ) {
						return cic_rev_private( [ 'mine' => cic_rev_manage_view( cic_rev_reviewer( (int) $q['rid'] ) ) ] );
					},
				],
				[
					'methods'             => 'PATCH',
					'permission_callback' => 'cic_rev_rest_can',
					'callback'            => function ( WP_REST_Request $q ) {
						$rid = (int) $q['rid'];
						if ( is_array( $q->get_param( 'slots' ) ) ) {
							$ok = cic_rev_set_slots( $rid, $q->get_param( 'slots' ) );
							if ( is_wp_error( $ok ) ) {
								return $ok;
							}
						}
						$in = array_intersect_key( $q->get_json_params() ?: $q->get_body_params(), array_flip( [ 'name', 'org', 'title', 'bio', 'areas', 'public', 'mode' ] ) );
						if ( $in ) {
							$ok = cic_rev_set_profile( $rid, $in );
							if ( is_wp_error( $ok ) ) {
								return $ok;
							}
						}
						return cic_rev_private( [ 'mine' => cic_rev_manage_view( cic_rev_reviewer( $rid ) ) ] );
					},
				],
			]
		);
		register_rest_route(
			'ci/v1',
			'/reviews/reviewer/(?P<rid>\d+)/copy',
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rev_rest_can',
				'callback'            => function ( WP_REST_Request $q ) {
					$rid = (int) $q['rid'];
					$new = cic_rev_copy_slots( $rid );
					return cic_rev_private(
						[
							'ok'    => true,
							'added' => count( $new ),
							'mine'  => cic_rev_manage_view( cic_rev_reviewer( $rid ) ),
						]
					);
				},
			]
		);
	}
);
