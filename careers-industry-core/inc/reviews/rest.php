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
	$w     = cic_rev_windows( $start, $set );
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
			'signup_close' => $w['close'],
			'book_open'    => $w['book_open'],
			'book_close'   => $w['close'],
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
					if ( ! $row || $row['slug'] !== $r['slug'] || in_array( $row['status'], [ 'cancelled', 'missing' ], true ) ) {
						return new WP_Error( 'cic_rev_none', 'No such review event.', [ 'status' => 404 ] );
					}
					$out = cic_rev_public( $row );
					if ( is_user_logged_in() ) {
						// people only for someone signed in: this answer is personal, so it must never be cached
						$areas = $r->get_param( 'areas' );
						$areas = array_map( 'strval', is_array( $areas ) ? $areas : array_filter( explode( ',', (string) $areas ) ) );
						$out  += cic_rev_viewer_data( $row, get_current_user_id(), $areas );
						$resp  = new WP_REST_Response( $out );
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
				[
					// a Reviewer withdraws: their upcoming students are told and can rebook
					'methods'             => 'DELETE',
					'permission_callback' => 'cic_rev_rest_can',
					'callback'            => function ( WP_REST_Request $q ) {
						$rid = (int) $q['rid'];
						$ok  = cic_rev_withdraw( $rid, is_user_logged_in() ? get_current_user_id() : 0, cic_rev_token( $q ) );
						if ( is_wp_error( $ok ) ) {
							return $ok;
						}
						return cic_rev_private(
							[
								'ok'   => true,
								'mine' => cic_rev_manage_view( cic_rev_reviewer( $rid ) ),
							]
						);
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
					$src = cic_rev_reviewer( $rid );
					$ev  = $src ? cic_rev_event( $src['event_id'] ) : null;
					if ( $ev && 'active' !== $ev['status'] ) { // it left the calendar (or is being moved): nothing is copied from it
						return new WP_Error( 'cic_rev_gone', 'This review is no longer on the calendar.', [ 'status' => 409 ] );
					}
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

/** Who may use the booking routes: a signed-in (with the nonce), approved student. */
function cic_rev_rest_student() {
	$uid = is_user_logged_in() ? get_current_user_id() : 0;
	if ( cic_rev_is_student( $uid ) ) {
		return true;
	}
	return new WP_Error( 'cic_rev_forbidden', 'Sign in with an approved student account to book a review.', [ 'status' => $uid ? 403 : 401 ] );
}

/**
 * Who may act on a Review Session: its student (signed in, with the nonce), its Reviewer (signed in, or with the sign-up's
 * token), or staff. Anyone else, and a session that doesn't exist, get the same refusal.
 */
function cic_rev_rest_session_can( WP_REST_Request $q ) {
	$uid = is_user_logged_in() ? get_current_user_id() : 0;
	$s   = cic_rev_session( (int) $q['sid'] );
	if ( $s && ( ( $uid > 0 && (int) $s['student_id'] === $uid ) || cic_rev_reviewer_can( (int) $s['reviewer_id'], $uid, cic_rev_token( $q ) ) ) ) {
		return true;
	}
	return new WP_Error( 'cic_rev_forbidden', 'This link doesn’t work.', [ 'status' => $uid ? 403 : 401 ] );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/reviews/(?P<id>[a-f0-9]{32})/book',
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rev_rest_student',
				'callback'            => function ( WP_REST_Request $q ) {
					$rid = (int) $q->get_param( 'reviewer' );
					$r   = cic_rev_reviewer( $rid );
					if ( ! $r || $r['event_id'] !== $q['id'] ) {
						return new WP_Error( 'cic_rev_none', 'No such reviewer at this event.', [ 'status' => 404 ] );
					}
					$sid = cic_rev_book(
						get_current_user_id(),
						$rid,
						(int) $q->get_param( 'slot' ),
						[
							'areas' => $q->get_param( 'areas' ),
							'note'  => $q->get_param( 'note' ),
							'url'   => $q->get_param( 'url' ),
							'pdf'   => $q->get_param( 'pdf' ),
						]
					);
					if ( is_wp_error( $sid ) ) {
						return $sid;
					}
					return cic_rev_private(
						[
							'ok'       => true,
							'id'       => $sid,
							'sessions' => cic_rev_student_sessions( get_current_user_id(), $r['event_id'] ),
						]
					);
				},
			]
		);
		// A student joins (POST) or leaves (DELETE) a full Review Event's waitlist.
		register_rest_route(
			'ci/v1',
			'/reviews/(?P<id>[a-f0-9]{32})/waitlist',
			[
				[
					'methods'             => 'POST',
					'permission_callback' => 'cic_rev_rest_student',
					'callback'            => function ( WP_REST_Request $q ) {
						$ok = cic_rev_wait_join( (string) $q['id'], get_current_user_id() );
						return is_wp_error( $ok ) ? $ok : cic_rev_private(
							[
								'ok'      => true,
								'waiting' => true,
							]
						);
					},
				],
				[
					'methods'             => 'DELETE',
					'permission_callback' => 'cic_rev_rest_student',
					'callback'            => function ( WP_REST_Request $q ) {
						cic_rev_wait_leave( (string) $q['id'], get_current_user_id() );
						return cic_rev_private(
							[
								'ok'      => true,
								'waiting' => false,
							]
						);
					},
				],
			]
		);
		register_rest_route(
			'ci/v1',
			'/reviews/session/(?P<sid>\d+)',
			[
				[
					'methods'             => 'PATCH',
					'permission_callback' => 'cic_rev_rest_student',
					'callback'            => function ( WP_REST_Request $q ) {
						$ok = cic_rev_session_update(
							(int) $q['sid'],
							get_current_user_id(),
							[
								'areas' => $q->get_param( 'areas' ),
								'note'  => $q->get_param( 'note' ),
								'url'   => $q->get_param( 'url' ),
								'pdf'   => $q->get_param( 'pdf' ),
							]
						);
						return is_wp_error( $ok ) ? $ok : cic_rev_private(
							[
								'ok'       => true,
								'sessions' => cic_rev_student_sessions( get_current_user_id() ),
							]
						);
					},
				],
				[
					'methods'             => 'DELETE',
					'permission_callback' => 'cic_rev_rest_session_can',
					'callback'            => function ( WP_REST_Request $q ) {
						$uid = is_user_logged_in() ? get_current_user_id() : 0;
						$s   = cic_rev_session( (int) $q['sid'] );
						if ( $s && $uid > 0 && (int) $s['student_id'] === $uid ) {
							$by = 'student';
						} elseif ( $uid > 0 && user_can( $uid, 'manage_options' ) ) {
							$by = 'staff';
						} else {
							$by = 'reviewer';
						}
						$ok = cic_rev_cancel( (int) $q['sid'], $uid, $by, cic_rev_token( $q ) );
						if ( is_wp_error( $ok ) ) {
							return $ok;
						}
						if ( 'staff' === $by ) {
							cic_rev_mail_staff_cancel( (int) $q['sid'] ); // staff cancelling one session: the student and the Reviewer are told
						}
						return cic_rev_private(
							[
								'ok'       => true,
								'sessions' => cic_rev_student_sessions( $uid ),
							]
						);
					},
				],
			]
		);
		// A Reviewer without an account agrees to the student information terms once (their token is the proof of who they are).
		register_rest_route(
			'ci/v1',
			'/reviews/reviewer/(?P<rid>\d+)/terms',
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rev_rest_can',
				'callback'            => function ( WP_REST_Request $q ) {
					$r     = cic_rev_reviewer( (int) $q['rid'] );
					$token = cic_rev_token( $q );
					// only the private link counts here (not an Administrator's session): the log line says the Reviewer agreed
					if ( ! $r || (int) $r['user_id'] > 0 || 'approved' !== $r['status'] || '' === (string) $r['token'] || '' === $token || ! hash_equals( (string) $r['token'], $token ) ) {
						return new WP_Error( 'cic_rev_forbidden', 'This link doesn’t work.', [ 'status' => 403 ] );
					}
					if ( ! $q->get_param( 'agree' ) ) {
						return cic_bad( 'Tick the box to agree.', [ 'agree' => 'Tick the box to agree.' ] );
					}
					global $wpdb;
					$wpdb->update( cic_rev_tables()['reviewers'], [ 'terms' => CIC_STUDENT_TERMS_VERSION ], [ 'id' => (int) $r['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					cic_log( 'student_terms', 0, 'Reviewer #' . (int) $r['id'] . ' (no account) agreed, version ' . CIC_STUDENT_TERMS_VERSION, 0 );
					return cic_rev_private( [ 'mine' => cic_rev_manage_view( cic_rev_reviewer( (int) $r['id'] ) ) ] );
				},
			]
		);
		// A Reviewer without an account opens the portfolio of a student booked with them: the sign-up's token, then a link good for 10 minutes.
		register_rest_route(
			'ci/v1',
			'/reviews/session/(?P<sid>\d+)/portfolio',
			[
				'methods'             => 'GET',
				'permission_callback' => function ( WP_REST_Request $q ) {
					$s = cic_rev_session( (int) $q['sid'] );
					$r = $s ? cic_rev_reviewer( (int) $s['reviewer_id'] ) : null;
					if ( $s && $r && cic_rev_reviewer_can( (int) $r['id'], 0, cic_rev_token( $q ) ) && cic_rev_token_portfolio_ok( $r, $s ) ) {
						return true;
					}
					return new WP_Error( 'cic_rev_forbidden', 'This link doesn’t work.', [ 'status' => 401 ] );
				},
				'callback'            => function ( WP_REST_Request $q ) {
					$s = cic_rev_session( (int) $q['sid'] );
					cic_log( 'rev_file', (int) $s['student_id'], 'Reviewer #' . (int) $s['reviewer_id'] . ' opened the portfolio (Review Session #' . (int) $s['id'] . ')', 0 );
					nocache_headers();
					wp_redirect( cic_rev_portfolio_link( $s ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- the site's own signed link
					exit;
				},
			]
		);
	}
);
