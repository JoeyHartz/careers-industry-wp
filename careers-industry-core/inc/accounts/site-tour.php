<?php
/**
 * The Site tour: a short guided walk through the site for a new account, offered once on the account page's Overview.
 * Who is offered which tour (cic_site_tour_role()), its stops (cic_site_tour_stops()), the one setting it keeps in user
 * meta cic_site_tour (cic_site_tour_apply(), cic_site_tour_offer_due()) and what the theme hands the page
 * (cic_site_tour_front()). The theme's assets/js/tour.js draws the tour. REST: POST ci/v1/me/site-tour records a step
 * and sends the step's PostHog event (site_tour_offered, _declined, _started, _finished, _exited).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The kinds of account with a Site tour. Phase 1 is students; phase 2 adds faculty, employer, community and alumni. */
const CIC_SITE_TOUR_ROLES = [ 'student' ];

/**
 * The tour for an account of this kind and status: the kind when it is Approved and has a tour, else ''. Never for an
 * Administrator, or while an Administrator is acting as the account (the tour's record and events are the person's own). Pure.
 */
function cic_site_tour_role_for( string $kind, string $status, bool $is_admin, bool $acting ): string {
	return ! $is_admin && ! $acting && 'approved' === $status && in_array( $kind, CIC_SITE_TOUR_ROLES, true ) ? $kind : '';
}

/**
 * The tour for $uid, or '' for none (signed out, not Approved, an Administrator, a kind with no tour). Acting as someone
 * counts only for the person signed in: cic_acting_admin() reads this browser's session, not $uid's.
 */
function cic_site_tour_role( int $uid ): string {
	$u = $uid > 0 ? get_userdata( $uid ) : false;
	if ( ! $u ) {
		return '';
	}
	$acting = $uid === get_current_user_id() && cic_acting_admin() > 0;
	return cic_site_tour_role_for( (string) cic_user_kind( $u ), (string) cic_user_status( $u ), (bool) cic_is_admin_user( $u ), $acting );
}

/**
 * The stops of $role's tour, in order, by id (tour.js knows each one's page and target). Applications only for a student
 * who can track applications, as the account page's Applications tab (cic_account_tabs()). Any other role: none. Pure.
 */
function cic_site_tour_stops( string $role, array $can ): array {
	if ( 'student' !== $role ) {
		return [];
	}
	$stops = [ 'account', 'jobs', 'apps', 'events', 'advising', 'resume', 'pathways' ];
	return empty( $can['track'] ) ? array_values( array_diff( $stops, [ 'apps' ] ) ) : $stops;
}

/**
 * Whether Overview offers $role's tour: no setting yet (anything that isn't an array with a string role), a setting from
 * another role's tour (the account changed kind), or one where the tour was never started, finished or declined. Pure.
 */
function cic_site_tour_offer_due( $setting, string $role ): bool {
	if ( ! is_array( $setting ) || ! is_string( $setting['role'] ?? null ) || $setting['role'] !== $role ) {
		return true;
	}
	return 0 === (int) ( $setting['started'] ?? 0 ) && 0 === (int) ( $setting['finished'] ?? 0 ) && 0 === (int) ( $setting['declined'] ?? 0 );
}

/**
 * One step of the tour applied to the setting at $now: [ 'setting' => the new setting, 'event' => whether to send the
 * step's event ]. A setting that is empty or for another role is first replaced by a fresh one for $role, offered now.
 * offered: only that first time is an event; declined, started and finished record $now; exited changes nothing but is
 * an event. An unknown action (the route refuses those first) sends no event. Pure.
 */
function cic_site_tour_apply( $setting, string $role, string $action, int $now ): array {
	$fresh    = [
		'role'     => $role,
		'offered'  => $now,
		'started'  => 0,
		'finished' => 0,
		'declined' => 0,
	];
	$replaced = ! is_array( $setting ) || ! is_string( $setting['role'] ?? null ) || $setting['role'] !== $role;
	$s        = $replaced ? $fresh : $setting;
	if ( 'offered' === $action ) {
		return [
			'setting' => $s,
			'event'   => $replaced,
		];
	}
	if ( in_array( $action, [ 'declined', 'started', 'finished' ], true ) ) {
		$s[ $action ] = $now;
	}
	return [
		'setting' => $s,
		'event'   => in_array( $action, [ 'declined', 'started', 'finished', 'exited' ], true ),
	];
}

/**
 * What the theme puts at CI.tour for $uid: [ 'role', 'stops' => ids, 'offer' => bool ], or null when signed out or
 * the account has no tour (the theme then loads nothing of the tour).
 */
function cic_site_tour_front( int $uid ): ?array {
	if ( $uid <= 0 ) {
		return null;
	}
	$role = cic_site_tour_role( $uid );
	if ( '' === $role ) {
		return null;
	}
	return [
		'role'  => $role,
		'stops' => cic_site_tour_stops( $role, [ 'track' => cic_can( $uid, 'track' ) ] ),
		'offer' => cic_site_tour_offer_due( get_user_meta( $uid, 'cic_site_tour', true ), $role ),
	];
}

add_action(
	'rest_api_init',
	function () {
		/* The tour records a step: { action, from?, stop?, stops? }. Signed in (the REST nonce), Approved, with a tour. */
		// The body is JSON, with stop and stops as JSON numbers. Form fields arrive as strings, so the fallback below
		// accepts only the steps that carry no numbers: offered and declined.
		register_rest_route(
			'ci/v1',
			'/me/site-tour',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$role = cic_site_tour_role( $uid );
					if ( '' === $role ) {
						return new WP_Error( 'cic_site_tour', 'The Site tour isn’t available for this account.', [ 'status' => 403 ] );
					}
					$b = $q->get_json_params();
					if ( ! is_array( $b ) ) {
						$b = $q->get_params();
					}
					$action = $b['action'] ?? null;
					$from   = $b['from'] ?? null;
					$stop   = $b['stop'] ?? null;
					$stops  = $b['stops'] ?? null;
					$in     = fn( $v, $max ) => is_int( $v ) && $v >= 1 && $v <= $max;
					$ok     = is_string( $action ) && in_array( $action, [ 'offered', 'declined', 'started', 'finished', 'exited' ], true );
					if ( $ok && in_array( $action, [ 'started', 'finished', 'exited' ], true ) ) {
						$ok = $in( $stops, 7 );
					}
					if ( $ok && 'started' === $action ) {
						$ok = is_string( $from ) && in_array( $from, [ 'offer', 'overview', 'menu' ], true );
					}
					if ( $ok && 'exited' === $action ) {
						$ok = $in( $stop, $stops );
					}
					if ( ! $ok ) {
						return cic_bad( 'That tour step isn’t one we know.' );
					}
					$stored = get_user_meta( $uid, 'cic_site_tour', true );
					$r      = cic_site_tour_apply( $stored, $role, $action, time() );
					if ( $r['setting'] !== $stored ) {
						update_user_meta( $uid, 'cic_site_tour', $r['setting'] );
					}
					if ( $r['event'] ) {
						cic_analytics_capture(
							'site_tour_' . $action,
							$uid,
							[
								'started'  => [
									'from'  => $from,
									'stops' => $stops,
								],
								'finished' => [ 'stops' => $stops ],
								'exited'   => [
									'stop'  => $stop,
									'stops' => $stops,
								],
							][ $action ] ?? []
						);
					}
					$res = new WP_REST_Response( [ 'offer' => cic_site_tour_offer_due( $r['setting'], $role ) ], 200 );
					$res->header( 'Cache-Control', 'no-store' );
					return $res;
				},
			]
		);
	}
);
