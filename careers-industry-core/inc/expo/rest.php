<?php
/**
 * Illinois Design Expo: the ci/v1/expo routes. The public one carries no people; the others answer only about the
 * caller's own sign-up to attend, or their own organization's Table Registration, for the current Expo, so no id is
 * ever taken from the request. The exceptions: a pitch or a Panel invitation by id, which must be the caller's own, a
 * Panel invitation, an Expo Survey or an opt-out by its signed link, and a Program Item of the current Expo to add to My Expo.
 * Who may do what is decided in registrations.php and attendees.php; these routes only ask that someone is signed in.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** An answer about one person or organization: never cached. */
function cic_expo_private( $data, int $status = 200 ): WP_REST_Response {
	$resp = new WP_REST_Response( $data, $status );
	$resp->header( 'Cache-Control', 'no-store, private' );
	return $resp;
}

/** cic_expo_private() for an answer or an error alike (an error becomes its response, never cached either). */
function cic_expo_private_any( $data ): WP_REST_Response {
	if ( ! is_wp_error( $data ) ) {
		return cic_expo_private( $data );
	}
	$resp = rest_convert_error_to_response( $data );
	$resp->header( 'Cache-Control', 'no-store, private' );
	return $resp;
}

/** Signed in: every route but GET /expo. */
function cic_expo_rest_signed_in() {
	return is_user_logged_in() ? true : new WP_Error( 'cic_expo_signin', 'Sign in first.', [ 'status' => 401 ] );
}

/** The write routes' shared limit, per person. */
function cic_expo_rest_rate( int $uid ) {
	return cic_rate_ok( 'expo_w', 30, HOUR_IN_SECONDS, $uid ) ? true : new WP_Error( 'cic_expo_slow', 'Too many changes in a short time. Try again later.', [ 'status' => 429 ] );
}

/**
 * The caller's organization's Table Registration for the current Expo, or a WP_Error: cic_expo_none (404) when there's
 * no Expo or no registration, or a cic_expo_can() code (403) when the account may not see it (not active, not a
 * partner any more, no organization).
 */
function cic_expo_rest_my_reg( int $uid ) {
	$expo = cic_expo_current();
	if ( ! $expo ) {
		return new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
	}
	$org  = cic_user_org( $uid );
	$code = cic_expo_can( $uid, $org, $expo );
	if ( ! in_array( $code, [ '', 'closed' ], true ) ) { // the same people GET /expo/me shows the registration to
		return new WP_Error( 'cic_expo_' . $code, cic_expo_can_message( $code ), [ 'status' => 403 ] );
	}
	$reg = cic_expo_reg_for_org( $expo['id'], $org );
	return $reg ? $reg : new WP_Error( 'cic_expo_none', 'Your organization hasn’t registered for this Expo.', [ 'status' => 404 ] );
}

/** What the attend routes answer: whether the caller is attending now, and since when (ISO 8601). */
function cic_expo_rest_attending( array $row ): array {
	$on = 'attending' === $row['status'];
	return [
		'attending'       => $on,
		'attending_since' => $on ? gmdate( 'c', (int) strtotime( $row['updated'] . ' UTC' ) ) : null,
	];
}

/**
 * The caller's own pitch for this route, or a WP_Error: cic_expo_none (404) for one that isn't theirs or isn't this
 * Expo's, so nobody learns another person's pitch exists.
 */
function cic_expo_rest_my_pitch( int $uid, int $pid ) {
	$expo  = cic_expo_current();
	$pitch = $expo ? cic_expo_pitch_get( $pid ) : null;
	return $pitch && $pitch['user_id'] === $uid && $pitch['expo_id'] === (int) $expo['id'] ? $pitch : new WP_Error( 'cic_expo_none', 'No such pitch.', [ 'status' => 404 ] );
}

/**
 * The current Expo when this person takes part in it, or a WP_Error: cic_expo_none (404) with no Expo, else
 * cic_expo_not_taking_part (403).
 */
function cic_expo_rest_taking_part( int $uid ) {
	$expo = cic_expo_current();
	if ( ! $expo ) {
		return new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
	}
	return cic_expo_taking_part( $uid, $expo ) ? $expo : new WP_Error( 'cic_expo_not_taking_part', 'My Expo is for people taking part in the Expo: sign up to attend, or register your organization’s table.', [ 'status' => 403 ] );
}

/** The request's fields: JSON or form. */
function cic_expo_rest_body( WP_REST_Request $q ): array {
	$in = $q->get_json_params();
	return is_array( $in ) ? $in : (array) $q->get_body_params();
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/expo',
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$front = cic_expo_front();
					return $front ? new WP_REST_Response( $front ) : new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
				},
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/me',
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function () {
					$expo = cic_expo_current();
					if ( ! $expo ) {
						return new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
					}
					$uid             = get_current_user_id();
					$oid             = cic_user_org( $uid );
					$can             = cic_expo_can( $uid, $oid, $expo );
					$mine            = in_array( $can, [ '', 'closed' ], true ); // an active partner with an organization: they may see its registration
					$reg             = $mine ? cic_expo_reg_for_org( $expo['id'], $oid ) : null;
					$exhibitor       = cic_expo_is_exhibitor( $uid, (int) $expo['id'] );
					$table           = current_user_can( 'manage_options' ) || $exhibitor;
					$out             = [
						'can'            => $can,
						// the caller's own organization only: its website and logo prefill the form before the first save
						'org'            => $mine ? [
							'id'      => $oid,
							'name'    => cic_expo_org_name( $oid ),
							'website' => (string) get_post_meta( $oid, 'cic_org_site', true ),
							'logo'    => cic_org_logo( $oid ),
						] : null,
						'reg'            => $reg ? cic_expo_reg_front( $reg ) : null,
						'exhibitor'      => $exhibitor,
						'tables_visible' => $table,
					];
					$att             = cic_expo_attendee( $expo['id'], $uid );
					$att             = cic_expo_rest_attending( $att ?? [ 'status' => '' ] );
					$out['attend']   = cic_expo_attend_why(
						cic_expo_attend_kind( cic_expo_kind( $uid ), (string) cic_user_status( $uid ) ),
						$att['attending'],
						'published' === $expo['status'] && time() <= $expo['end_ts'],
						time(),
						cic_expo_signup_close_ts( $expo )
					);
					$out            += $att;
					$out['pitch']    = cic_expo_pitch_can( $uid, $expo ); // '' or why not: signin, inactive, not_pitcher, closed
					$out['students'] = cic_expo_students_viewer( $uid, $expo['id'] );
					$who             = cic_expo_who( $uid, $expo );
					$out            += [
						'taking_part' => $who['viewer']['taking_part'],
						'presenter'   => $who['viewer']['presenter'],
						'reviewer'    => $who['viewer']['reviewer'],
						'program'     => (object) cic_expo_program_status( $uid, $expo ), // item id => chosen, place or waitlist
					];
					if ( '' === $can && ! $reg && cic_expo_early_on( $expo, $oid ) ) { // the early window (R13): not invited, so not yet
						$out['can']      = 'early';
						$out['early_to'] = (int) $expo['settings']['early_to'];
					}
					if ( current_user_can( 'manage_options' ) && function_exists( 'cic_expo_admin_url' ) ) { // staff: the Expo's screen
						$out['admin'] = cic_expo_admin_url( (int) $expo['id'] );
					}
					if ( $table ) { // the Exhibitors' table labels, for people taking part (never in the public data): org name => label
						$out['tables'] = (object) array_column( cic_expo_exhibitors( $expo['id'], true ), 'tbl', 'org' );
					}
					return cic_expo_private( $out );
				},
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/attendees',
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function () {
					$expo = cic_expo_current();
					if ( ! $expo ) {
						return new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
					}
					$code = cic_expo_students_viewer( get_current_user_id(), $expo['id'] );
					if ( '' !== $code ) {
						$data = [ 'status' => 403 ];
						if ( 'cic_expo_dir_terms' === $code ) {
							$data['terms_url'] = cic_account_url() . '#students';
						}
						return new WP_Error( $code, cic_expo_students_message( $code ), $data );
					}
					return cic_expo_private( [ 'students' => cic_expo_students( $expo['id'] ) ] );
				},
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/registration',
			[
				[
					'methods'             => 'POST',
					'permission_callback' => 'cic_expo_rest_signed_in',
					'callback'            => function ( WP_REST_Request $q ) {
						$uid  = get_current_user_id();
						$rate = cic_expo_rest_rate( $uid );
						if ( is_wp_error( $rate ) ) {
							return $rate;
						}
						$expo = cic_expo_current();
						if ( ! $expo ) {
							return new WP_Error( 'cic_expo_none', 'There’s no Expo to register for.', [ 'status' => 404 ] );
						}
						$reg = cic_expo_reg_create( $expo['id'], $uid, cic_expo_rest_body( $q ) );
						return is_wp_error( $reg ) ? $reg : cic_expo_private( [ 'reg' => cic_expo_reg_front( $reg ) ], 201 );
					},
				],
				[
					'methods'             => 'PATCH',
					'permission_callback' => 'cic_expo_rest_signed_in',
					'callback'            => function ( WP_REST_Request $q ) {
						$uid  = get_current_user_id();
						$rate = cic_expo_rest_rate( $uid );
						if ( is_wp_error( $rate ) ) {
							return $rate;
						}
						$reg = cic_expo_rest_my_reg( $uid );
						if ( is_wp_error( $reg ) ) {
							return $reg;
						}
						$reg = cic_expo_reg_update( $reg['id'], $uid, cic_expo_rest_body( $q ) );
						return is_wp_error( $reg ) ? $reg : cic_expo_private( [ 'reg' => cic_expo_reg_front( $reg ) ] );
					},
				],
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/registration/withdraw',
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function () {
					$uid  = get_current_user_id();
					$rate = cic_expo_rest_rate( $uid );
					if ( is_wp_error( $rate ) ) {
						return $rate;
					}
					$reg = cic_expo_rest_my_reg( $uid );
					if ( is_wp_error( $reg ) ) {
						return $reg;
					}
					$reg = cic_expo_reg_act( $reg['id'], 'withdraw', false );
					return is_wp_error( $reg ) ? $reg : cic_expo_private( [ 'reg' => cic_expo_reg_front( $reg ) ] );
				},
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/attend',
			[
				[
					'methods'             => 'POST',
					'permission_callback' => 'cic_expo_rest_signed_in',
					'callback'            => function () {
						$uid  = get_current_user_id();
						$rate = cic_expo_rest_rate( $uid );
						if ( is_wp_error( $rate ) ) {
							return $rate;
						}
						$expo = cic_expo_current();
						if ( ! $expo ) {
							return new WP_Error( 'cic_expo_none', 'There’s no Expo to sign up for.', [ 'status' => 404 ] );
						}
						$row = cic_expo_attend( $expo['id'], $uid );
						if ( ! is_wp_error( $row ) ) {
							cic_analytics_capture( 'expo_registered', $uid ); // queued, sent from cron
						}
						return is_wp_error( $row ) ? $row : cic_expo_private( cic_expo_rest_attending( $row ), 201 );
					},
				],
				[
					'methods'             => 'DELETE',
					'permission_callback' => 'cic_expo_rest_signed_in',
					'callback'            => function () {
						$uid  = get_current_user_id();
						$rate = cic_expo_rest_rate( $uid );
						if ( is_wp_error( $rate ) ) {
							return $rate;
						}
						$expo = cic_expo_current();
						if ( ! $expo ) {
							return new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
						}
						$row = cic_expo_attend_cancel( $expo['id'], $uid );
						return is_wp_error( $row ) ? $row : cic_expo_private( cic_expo_rest_attending( $row ) + [ 'review_kept' => $row['review_kept'] ?? null ] );
					},
				],
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/registration/logo',
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$rate = cic_expo_rest_rate( $uid );
					if ( is_wp_error( $rate ) ) {
						return $rate;
					}
					$expo = cic_expo_current();
					if ( ! $expo ) {
						return new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
					}
					$org  = cic_user_org( $uid );
					$code = cic_expo_can( $uid, $org, $expo );
					if ( ! in_array( $code, [ '', 'closed' ], true ) ) { // the same people who may see and change their registration
						return new WP_Error( 'cic_expo_' . $code, cic_expo_can_message( $code ), [ 'status' => 403 ] );
					}
					$files = $q->get_file_params();
					$url   = cic_org_logo_store( $org, is_array( $files['logo'] ?? null ) ? $files['logo'] : [] );
					return is_wp_error( $url ) ? $url : cic_expo_private( [ 'logo' => $url ] );
				},
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/pitches',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => 'cic_expo_rest_signed_in',
					'callback'            => function () {
						$expo = cic_expo_current();
						if ( ! $expo ) {
							return new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
						}
						return cic_expo_private( [ 'pitches' => array_map( 'cic_expo_pitch_front', cic_expo_pitches( (int) $expo['id'], get_current_user_id() ) ) ] );
					},
				],
				[
					'methods'             => 'POST',
					'permission_callback' => 'cic_expo_rest_signed_in',
					'callback'            => function ( WP_REST_Request $q ) {
						$uid  = get_current_user_id();
						$rate = cic_expo_rest_rate( $uid );
						if ( is_wp_error( $rate ) ) {
							return $rate;
						}
						$p = cic_expo_pitch_create( $uid, cic_expo_rest_body( $q ) );
						return is_wp_error( $p ) ? $p : cic_expo_private( [ 'pitch' => cic_expo_pitch_front( $p ) ], 201 );
					},
				],
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/pitches/(?P<id>\d+)',
			[
				'methods'             => 'PATCH',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$rate = cic_expo_rest_rate( $uid );
					if ( is_wp_error( $rate ) ) {
						return $rate;
					}
					$mine = cic_expo_rest_my_pitch( $uid, (int) $q['id'] );
					if ( is_wp_error( $mine ) ) {
						return $mine;
					}
					$p = cic_expo_pitch_update( $mine['id'], $uid, cic_expo_rest_body( $q ) );
					return is_wp_error( $p ) ? $p : cic_expo_private( [ 'pitch' => cic_expo_pitch_front( $p ) ] );
				},
			]
		);

		register_rest_route(
			'ci/v1',
			'/expo/pitches/(?P<id>\d+)/withdraw',
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$rate = cic_expo_rest_rate( $uid );
					if ( is_wp_error( $rate ) ) {
						return $rate;
					}
					$mine = cic_expo_rest_my_pitch( $uid, (int) $q['id'] );
					if ( is_wp_error( $mine ) ) {
						return $mine;
					}
					$p = cic_expo_pitch_act( $mine['id'], 'withdraw', false );
					return is_wp_error( $p ) ? $p : cic_expo_private( [ 'pitch' => cic_expo_pitch_front( $p ) ] );
				},
			]
		);

		// My Expo: the caller's own day at the current Expo, for people taking part, with their unanswered Panel invitations.
		register_rest_route(
			'ci/v1',
			'/expo/my',
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function () {
					$expo = cic_expo_rest_taking_part( get_current_user_id() );
					if ( is_wp_error( $expo ) ) {
						return $expo;
					}
					return cic_expo_private( cic_expo_my( get_current_user_id(), $expo ) + [ 'invitations' => cic_expo_my_invitations( get_current_user_id(), $expo ) ] );
				},
			]
		);

		// The same day as a calendar file to download. (The route is a pattern: its dot matches itself too.)
		register_rest_route(
			'ci/v1',
			'/expo/my.ics',
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function () {
					$expo = cic_expo_rest_taking_part( get_current_user_id() );
					return is_wp_error( $expo ) ? $expo : cic_expo_ics_response( cic_expo_day_ics( get_current_user_id(), $expo ), $expo );
				},
			]
		);

		// The times and Spaces of the Program, only for people taking part: item id => { start, end, space }.
		register_rest_route(
			'ci/v1',
			'/expo/program-times',
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function () {
					$expo = cic_expo_rest_taking_part( get_current_user_id() );
					return is_wp_error( $expo ) ? $expo : cic_expo_private( (object) cic_expo_program_times( (int) $expo['id'] ) );
				},
			]
		);

		// Add a Program Item of the current Expo to My Expo (POST), or take it off (DELETE): { item }.
		register_rest_route(
			'ci/v1',
			'/expo/choose',
			[
				'methods'             => 'POST, DELETE',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( ! cic_rate_ok( 'expo_c', 60, HOUR_IN_SECONDS, $uid ) ) {
						return new WP_Error( 'cic_expo_slow', 'Too many changes in a short time. Try again later.', [ 'status' => 429 ] );
					}
					$expo = cic_expo_current();
					$in   = cic_expo_rest_body( $q );
					$item = cic_expo_item( absint( $in['item'] ?? $q->get_param( 'item' ) ?? 0 ) );
					if ( ! $expo || ! $item || $item['expo_id'] !== (int) $expo['id'] ) {
						return new WP_Error( 'cic_expo_none', 'No such Program Item.', [ 'status' => 404 ] );
					}
					$res = 'DELETE' === $q->get_method() ? cic_expo_unchoose( $uid, $item['id'] ) : cic_expo_choose( $uid, $item['id'] );
					return is_wp_error( $res ) ? $res : cic_expo_private( $res );
				},
			]
		);

		// A Panelist's invitation, by its signed link: GET shows it and never changes anything; POST answers it.
		register_rest_route(
			'ci/v1',
			'/expo/panel',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => '__return_true', // the signature is the key
					'callback'            => function ( WP_REST_Request $q ) {
						$do = sanitize_key( (string) $q->get_param( 'do' ) );
						$p  = cic_expo_invite_check( absint( $q->get_param( 'panel' ) ), $do, sanitize_text_field( (string) $q->get_param( 'sig' ) ) );
						return $p ? cic_expo_private( cic_expo_invite_front( $p, $do ) ) : cic_expo_invite_bad();
					},
				],
				[
					'methods'             => 'POST',
					'permission_callback' => '__return_true', // the signature is the key
					'callback'            => function ( WP_REST_Request $q ) {
						$in  = cic_expo_rest_body( $q );
						$res = cic_expo_invite_answer( absint( $in['panel'] ?? 0 ), sanitize_key( (string) ( $in['do'] ?? '' ) ), sanitize_text_field( (string) ( $in['sig'] ?? '' ) ) );
						return is_wp_error( $res ) ? $res : cic_expo_private( $res );
					},
				],
			]
		);

		// The Expo Survey, by its signed link (?survey=<id>&sig=): GET shows it and never changes anything; POST answers it
		// with { answers: { question id: value }, ratings: { item id: 1–5 } }. Every bad link gets the same 403.
		register_rest_route(
			'ci/v1',
			'/expo/survey',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => '__return_true', // the signature is the key
					'callback'            => function ( WP_REST_Request $q ) {
						$row = cic_expo_survey_find( absint( $q->get_param( 'survey' ) ), cic_rev_str( $q->get_param( 'sig' ) ) );
						return cic_expo_private_any( is_wp_error( $row ) ? $row : cic_expo_survey_view( $row ) );
					},
				],
				[
					'methods'             => 'POST',
					'permission_callback' => '__return_true', // the signature is the key
					'callback'            => function ( WP_REST_Request $q ) {
						$row = cic_expo_survey_find( absint( $q->get_param( 'survey' ) ), cic_rev_str( $q->get_param( 'sig' ) ) );
						if ( is_wp_error( $row ) ) {
							return cic_expo_private_any( $row );
						}
						$in  = cic_expo_rest_body( $q );
						$res = cic_expo_survey_save( $row, is_array( $in['answers'] ?? null ) ? $in['answers'] : [], is_array( $in['ratings'] ?? null ) ? $in['ratings'] : [] );
						return cic_expo_private_any( is_wp_error( $res ) ? $res : cic_expo_survey_view( cic_expo_survey_row_get( $row['id'] ) ?? $row ) );
					},
				],
			]
		);

		// Opting out of Return Invitations by the signed link in the email (?u=<user>&sig=): GET shows and changes nothing;
		// POST opts out (a mail client's one-click body has no `on`), and `on=1` turns invitations back on. Every bad link gets the same 403.
		register_rest_route(
			'ci/v1',
			'/expo/optout',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => '__return_true', // the signature is the key
					'callback'            => function ( WP_REST_Request $q ) {
						$uid = cic_expo_optout_find( absint( $q->get_param( 'u' ) ), cic_rev_str( $q->get_param( 'sig' ) ) );
						return cic_expo_private_any( is_wp_error( $uid ) ? $uid : cic_expo_optout_view( $uid ) );
					},
				],
				[
					'methods'             => 'POST',
					'permission_callback' => '__return_true', // the signature is the key
					'callback'            => function ( WP_REST_Request $q ) {
						$uid = cic_expo_optout_find( absint( $q->get_param( 'u' ) ), cic_rev_str( $q->get_param( 'sig' ) ) );
						if ( is_wp_error( $uid ) ) {
							return cic_expo_private_any( $uid );
						}
						cic_expo_set_invites( $uid, (bool) absint( $q->get_param( 'on' ) ) );
						return cic_expo_private_any( cic_expo_optout_view( $uid ) );
					},
				],
			]
		);

		// The same choice from the account: { out } in, { out } back.
		register_rest_route(
			'ci/v1',
			'/me/expo-invites',
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$in  = cic_expo_rest_body( $q );
					cic_expo_set_invites( $uid, empty( $in['out'] ) );
					return cic_expo_private( [ 'out' => ! cic_expo_invites_on( $uid ) ] );
				},
			]
		);

		// A presenter's averages for the current Expo's items they present (R8): { items }.
		register_rest_route(
			'ci/v1',
			'/expo/survey/ratings',
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function () {
					$expo = cic_expo_current();
					return cic_expo_private( [ 'items' => $expo ? cic_expo_presenter_ratings( get_current_user_id(), $expo ) : [] ] );
				},
			]
		);

		// A signed-in invitee answers from their account: an invitation that is theirs by account or by its email.
		register_rest_route(
			'ci/v1',
			'/expo/panel/mine',
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_expo_rest_signed_in',
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$rate = cic_expo_rest_rate( $uid );
					if ( is_wp_error( $rate ) ) {
						return $rate;
					}
					$in = cic_expo_rest_body( $q );
					$p  = cic_expo_invite_mine( $uid, absint( $in['id'] ?? 0 ) );
					if ( ! $p ) {
						return new WP_Error( 'cic_expo_none', 'No such invitation.', [ 'status' => 404 ] );
					}
					$res = cic_expo_invite_apply( $p, sanitize_key( (string) ( $in['do'] ?? '' ) ) );
					return is_wp_error( $res ) ? $res : cic_expo_private( $res );
				},
			]
		);
	}
);
