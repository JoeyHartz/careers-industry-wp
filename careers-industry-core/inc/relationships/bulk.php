<?php
/**
 * Relationships: Bulk actions, the routes POST ci/v1/rel/bulk and POST ci/v1/rel/untrash.
 *
 * Bulk actions change many records the way one is changed: each record goes through the same function the single
 * change uses (cic_rel_set(), cic_org_set_listed(), cic_org_set_strip(), wp_trash_post()), so the same rules, logs,
 * emails and cache busting apply, and a record the rules refuse is skipped and said why, never forced. Any signed-in
 * Administrator reaches the routes (cic_rel_rest_read); each record is then checked for the capability its action needs.
 * Nothing is deleted for good: trash moves to the Trash, and untrash (Undo) brings records back from it.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The most records one bulk request changes. */
function cic_rel_bulk_max(): int {
	return 5000;
}

/**
 * The kinds of record the routes change: kind => its post type, its Bulk actions and the function that changes one
 * record. Organizations now; Contacts are added here in phase 2. Pure.
 */
function cic_rel_bulk_kinds(): array {
	return [
		'org' => [
			'type'    => 'ci_org',
			'actions' => [ 'rel', 'listed-on', 'listed-off', 'strip-on', 'strip-off', 'trash' ],
			'one'     => 'cic_rel_bulk_org',
		],
	];
}

/** Why a record was skipped, as staff read it after its name. Has Members is cic_org_members_reason(). Pure. */
function cic_rel_bulk_reasons(): array {
	return [
		'gone'     => 'no longer exists',
		'cant'     => 'you can’t change it',
		'level'    => 'is a Partner while it has a Partnership level',
		'prospect' => 'has Members, so it can’t be a Prospect',
		'publish'  => 'isn’t published: publish it, then turn Listed on',
	];
}

/**
 * Why $action can't be done to a record, or '' when it can, from its facts $f: exists, can, level, members, waiting
 * (a request to be listed waits and it isn't Listed), published (cic_org_list_blocked() has nothing against it), value
 * (rel's). Gone first, then not allowed, then the action's own rule. A Relationship is judged by cic_rel_clean_choice(),
 * the rule the panel's save uses: a value it changes is skipped, with the reason chosen as that save chooses its
 * message (a Partnership level, then Prospect with Members, else you can't change it). Pure.
 */
function cic_rel_bulk_judge( string $action, array $f ): string {
	$why     = cic_rel_bulk_reasons();
	$members = (int) ( $f['members'] ?? 0 );
	if ( empty( $f['exists'] ) ) {
		return $why['gone'];
	}
	if ( empty( $f['can'] ) ) {
		return $why['cant'];
	}
	if ( 'rel' === $action ) {
		$value = (string) ( $f['value'] ?? '' );
		$level = (string) ( $f['level'] ?? '' );
		if ( cic_rel_clean_choice( $value, $level, $members ) === $value ) {
			return '';
		}
		if ( '' !== $level ) {
			return $why['level'];
		}
		return 'prospect' === $value && $members > 0 ? $why['prospect'] : $why['cant'];
	}
	if ( 'listed-on' === $action && ! empty( $f['waiting'] ) && empty( $f['published'] ) ) {
		return $why['publish'];
	}
	if ( 'trash' === $action && $members > 0 ) {
		return cic_org_members_reason( $members );
	}
	return '';
}

/**
 * A request's kind, action, value and ids, checked: [ kind, action, value, ids ], or the 400 to answer. Ids are
 * absint'd, zeros and duplicates dropped, in the order they came. $untrash: rel/untrash, whose action is 'untrash'.
 *
 * @return array|WP_Error
 */
function cic_rel_bulk_input( array $p, bool $untrash = false ) {
	$bad    = fn( string $m ) => new WP_Error( 'cic_rel_bulk_bad', $m, [ 'status' => 400 ] );
	$kinds  = cic_rel_bulk_kinds();
	$kind   = is_string( $p['kind'] ?? null ) ? $p['kind'] : '';
	$action = $untrash ? 'untrash' : ( is_string( $p['action'] ?? null ) ? $p['action'] : '' );
	$value  = 'rel' === $action && is_string( $p['value'] ?? null ) ? $p['value'] : '';
	if ( ! isset( $kinds[ $kind ] ) || ( ! $untrash && ! in_array( $action, $kinds[ $kind ]['actions'], true ) ) || ( 'rel' === $action && ! in_array( $value, [ 'prospect', 'engaged', 'dormant' ], true ) ) ) {
		return $bad( 'Choose a bulk action first.' );
	}
	$max = cic_rel_bulk_max();
	$ids = [];
	foreach ( is_array( $p['ids'] ?? null ) ? $p['ids'] : [] as $id ) {
		$id = is_int( $id ) || is_string( $id ) ? absint( $id ) : 0;
		if ( $id ) {
			$ids[ $id ] = $id;
		}
		if ( count( $ids ) > $max ) {
			break;
		}
	}
	if ( ! $ids ) {
		return $bad( 'Select at least one row first.' );
	}
	if ( count( $ids ) > $max ) {
		return $bad( 'Too many at once: choose ' . $max . ' or fewer.' );
	}
	return [
		'kind'   => $kind,
		'action' => $action,
		'value'  => $value,
		'ids'    => array_values( $ids ),
	];
}

/** A record's name as the answers give it: decoded, '(No name)' when empty, '' when there is no post of $type. */
function cic_rel_bulk_name( int $id, string $type ): string {
	if ( get_post_type( $id ) !== $type ) {
		return '';
	}
	$name = trim( wp_specialchars_decode( cic_ptitle( $id ), ENT_QUOTES ) );
	return '' === $name ? '(No name)' : $name;
}

/**
 * Do one Bulk action to one Organization, as the single change does: [ id, name, result, reason ], result 'changed',
 * 'same' (it had the value already) or 'skipped' (reason says why). $requests are the waiting requests to be listed
 * (cic_org_list_requests()), asked for once by the route; null asks for them here.
 */
function cic_rel_bulk_org( int $oid, string $action, string $value, ?array $requests = null ): array {
	$why    = cic_rel_bulk_reasons();
	$exists = cic_rel_is( $oid, 'ci_org' );
	$f      = [
		'exists'    => $exists,
		'can'       => $exists && ( 'trash' === $action ? current_user_can( 'delete_post', $oid ) : current_user_can( 'edit_post', $oid ) && ( 'rel' !== $action || cic_rel_can() ) ),
		'level'     => $exists ? (string) cic_org_details( $oid )['level'] : '',
		'members'   => $exists ? count( cic_org_members( $oid ) ) : 0,
		'waiting'   => false,
		'published' => false,
		'value'     => $value,
	];
	if ( $exists && 'listed-on' === $action ) {
		$requests       = $requests ?? cic_org_list_requests();
		$f['waiting']   = ! (int) get_post_meta( $oid, 'cic_org_listed', true ) && ! empty( $requests[ $oid ] );
		$f['published'] = '' === cic_org_list_blocked( $oid ); // published as Listed judges it, so the rule can't drift
	}
	$out = [
		'id'     => $oid,
		'name'   => cic_rel_bulk_name( $oid, 'ci_org' ),
		'result' => 'skipped',
		'reason' => cic_rel_bulk_judge( $action, $f ),
	];
	if ( '' !== $out['reason'] ) {
		return $out;
	}
	if ( 'rel' === $action ) {
		$done = cic_rel_set( $oid, cic_rel_clean_choice( $value, $f['level'], $f['members'] ) );
	} elseif ( 'trash' === $action ) {
		if ( defined( 'EMPTY_TRASH_DAYS' ) && ! EMPTY_TRASH_DAYS ) { // with no Trash, wp_trash_post() would delete it for good
			$out['reason'] = $why['cant'];
			return $out;
		}
		if ( ! wp_trash_post( $oid ) ) { // the Members guard refused it: a Member joined since the facts were read
			$k             = count( cic_org_members( $oid ) );
			$out['reason'] = $k > 0 ? cic_org_members_reason( $k ) : $why['cant'];
			return $out;
		}
		$done = true;
	} elseif ( 'listed-on' === $action || 'listed-off' === $action ) {
		$done = cic_org_set_listed( $oid, 'listed-on' === $action );
		if ( is_wp_error( $done ) ) {
			$out['reason'] = 'cic_org_list_blocked' === $done->get_error_code() ? $why['publish'] : $done->get_error_message();
			return $out;
		}
	} else {
		$done = cic_org_set_strip( $oid, 'strip-on' === $action );
	}
	if ( $done && 'rel' !== $action && 'trash' !== $action ) {
		cic_log( 'org_public_saved', $oid, get_the_title( $oid ) );
	}
	$out['result'] = $done ? 'changed' : 'same';
	return $out;
}

/**
 * POST ci/v1/rel/bulk { kind, action, ids, value? }: do the action to each record in turn. Answers { kind, action,
 * changed: [ { id, name } ], same, skipped: [ { id, name, reason } ] }, or a 400 cic_rel_bulk_bad.
 */
function cic_rel_bulk_route( WP_REST_Request $r ) {
	$in = cic_rel_bulk_input(
		[
			'kind'   => $r->get_param( 'kind' ),
			'action' => $r->get_param( 'action' ),
			'value'  => $r->get_param( 'value' ),
			'ids'    => $r->get_param( 'ids' ),
		]
	);
	if ( is_wp_error( $in ) ) {
		return cic_rel_private( $in );
	}
	$one      = cic_rel_bulk_kinds()[ $in['kind'] ]['one'];
	$requests = 'org' === $in['kind'] && 'listed-on' === $in['action'] ? cic_org_list_requests() : null;
	$changed  = [];
	$same     = 0;
	$skipped  = [];
	_prime_post_caches( $in['ids'], false, true );
	foreach ( $in['ids'] as $id ) {
		$res = $one( $id, $in['action'], $in['value'], $requests );
		if ( 'changed' === $res['result'] ) {
			$changed[] = [
				'id'   => $id,
				'name' => $res['name'],
			];
		} elseif ( 'same' === $res['result'] ) {
			++$same;
		} else {
			$skipped[] = [
				'id'     => $id,
				'name'   => $res['name'],
				'reason' => $res['reason'],
			];
		}
	}
	return cic_rel_private(
		[
			'kind'    => $in['kind'],
			'action'  => $in['action'],
			'changed' => $changed,
			'same'    => $same,
			'skipped' => $skipped,
		]
	);
}

/**
 * POST ci/v1/rel/untrash { kind, ids }: bring records back from the Trash (Undo after a trash), each as it was before
 * (cic_rel_untrash_status()). Answers { kind, changed: [ { id, name } ], skipped: [ { id, name, reason } ] }, or a 400.
 */
function cic_rel_untrash_route( WP_REST_Request $r ) {
	$in = cic_rel_bulk_input(
		[
			'kind' => $r->get_param( 'kind' ),
			'ids'  => $r->get_param( 'ids' ),
		],
		true
	);
	if ( is_wp_error( $in ) ) {
		return cic_rel_private( $in );
	}
	$type    = cic_rel_bulk_kinds()[ $in['kind'] ]['type'];
	$changed = [];
	$skipped = [];
	_prime_post_caches( $in['ids'], false, false );
	foreach ( $in['ids'] as $id ) {
		$name   = cic_rel_bulk_name( $id, $type );
		$exists = 'trash' === get_post_status( $id ) && $type === get_post_type( $id );
		$reason = cic_rel_bulk_judge(
			'untrash',
			[
				'exists' => $exists,
				'can'    => $exists && current_user_can( 'delete_post', $id ),
			]
		);
		if ( '' === $reason && ! wp_untrash_post( $id ) ) {
			$reason = cic_rel_bulk_reasons()['cant'];
		}
		if ( '' === $reason ) {
			$changed[] = [
				'id'   => $id,
				'name' => $name,
			];
		} else {
			$skipped[] = [
				'id'     => $id,
				'name'   => $name,
				'reason' => $reason,
			];
		}
	}
	return cic_rel_private(
		[
			'kind'    => $in['kind'],
			'changed' => $changed,
			'skipped' => $skipped,
		]
	);
}

/** The two routes. Any signed-in Administrator reaches them; each record is checked for its own capability. */
function cic_rel_bulk_routes(): void {
	$ns = 'ci/v1';
	register_rest_route(
		$ns,
		'/rel/bulk',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_read',
			'callback'            => 'cic_rel_bulk_route',
		]
	);
	register_rest_route(
		$ns,
		'/rel/untrash',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_read',
			'callback'            => 'cic_rel_untrash_route',
		]
	);
}
add_action( 'rest_api_init', 'cic_rel_bulk_routes' );
