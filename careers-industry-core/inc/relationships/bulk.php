<?php
/**
 * Relationships: Bulk actions, the routes POST ci/v1/rel/bulk and POST ci/v1/rel/untrash, for Organizations and Contacts.
 *
 * Bulk actions change many records the way one is changed: each record goes through the same function the single
 * change uses (cic_rel_set(), cic_org_set_listed(), cic_org_set_strip(), cic_rel_contact_save(), wp_trash_post()), so
 * the same rules, logs, emails and cache busting apply, and a record the rules refuse is skipped and said why, never
 * forced. Any signed-in Administrator reaches the routes (cic_rel_rest_read); each record is then checked for the
 * capability its action needs.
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
 * record. Organizations and Contacts. Pure.
 */
function cic_rel_bulk_kinds(): array {
	return [
		'org'     => [
			'type'    => 'ci_org',
			'actions' => [ 'rel', 'listed-on', 'listed-off', 'strip-on', 'strip-off', 'trash' ],
			'one'     => 'cic_rel_bulk_org',
		],
		'contact' => [
			'type'    => 'ci_contact',
			'actions' => [ 'tag-add', 'tag-remove', 'set-org', 'trash' ],
			'one'     => 'cic_rel_bulk_contact',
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
		'account'  => 'its Organization comes from its account',
	];
}

/**
 * Why $action can't be done to a record, or '' when it can, from its facts $f: exists, can, level, members, waiting
 * (a request to be listed waits and it isn't Listed), published (cic_org_list_blocked() has nothing against it), value
 * (rel's); for a Contact also locked (its account gives its Organization) and split (one of its tags has a comma, so
 * saving its tags as the panel does would split that tag in two). Gone first, then not allowed, then the action's own
 * rule. A Relationship is judged by cic_rel_clean_choice(), the rule the panel's save uses: a value it changes is
 * skipped, with the reason chosen as that save chooses its message (a Partnership level, then Prospect with Members,
 * else you can't change it). Pure.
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
	if ( 'set-org' === $action && ! empty( $f['locked'] ) ) {
		return $why['account'];
	}
	if ( ( 'tag-add' === $action || 'tag-remove' === $action ) && ! empty( $f['split'] ) ) {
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
 * The value is rel's Relationship, tag-add's and tag-remove's Tag name (trimmed, 1 to 200 characters, no comma) or
 * set-org's Organization ID (digits, as a string, '0' for No Organization); '' for every other action. Pure.
 *
 * @return array|WP_Error
 */
function cic_rel_bulk_input( array $p, bool $untrash = false ) {
	$bad    = fn( string $m ) => new WP_Error( 'cic_rel_bulk_bad', $m, [ 'status' => 400 ] );
	$kinds  = cic_rel_bulk_kinds();
	$kind   = is_string( $p['kind'] ?? null ) ? $p['kind'] : '';
	$action = $untrash ? 'untrash' : ( is_string( $p['action'] ?? null ) ? $p['action'] : '' );
	$raw    = $p['value'] ?? null;
	$value  = '';
	$ok     = true;
	if ( 'rel' === $action ) {
		$value = is_string( $raw ) ? $raw : '';
		$ok    = in_array( $value, [ 'prospect', 'engaged', 'dormant' ], true );
	} elseif ( 'tag-add' === $action || 'tag-remove' === $action ) {
		$value = is_string( $raw ) ? trim( $raw ) : '';
		$ok    = '' !== $value && mb_strlen( $value ) <= 200 && false === strpos( $value, ',' );
	} elseif ( 'set-org' === $action ) {
		$value = is_string( $raw ) || is_int( $raw ) ? (string) $raw : '';
		$ok    = 1 === preg_match( '/^\d+\z/', $value ); // \z, not $: a trailing newline isn't a digit
	}
	if ( ! isset( $kinds[ $kind ] ) || ( ! $untrash && ! in_array( $action, $kinds[ $kind ]['actions'], true ) ) || ! $ok ) {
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
 * Move one record to the Trash with wp_trash_post(), as its Move to Trash does: true when it moved; false when this site
 * has no Trash (EMPTY_TRASH_DAYS 0, where wp_trash_post() would delete it for good, which a Bulk action never does) or
 * wp_trash_post() refused it (an Organization's Members guard, say). The caller says why.
 */
function cic_rel_bulk_trash_one( int $id ): bool {
	if ( defined( 'EMPTY_TRASH_DAYS' ) && ! EMPTY_TRASH_DAYS ) {
		return false;
	}
	return (bool) wp_trash_post( $id );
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
		if ( ! cic_rel_bulk_trash_one( $oid ) ) { // no Trash, or the Members guard refused it: a Member joined since the facts were read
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
 * Do one Bulk action to one Contact, as the panel's save does: [ id, name, result, reason ], as cic_rel_bulk_org().
 * Tags and the Organization go through cic_rel_contact_save(), so cic_contact_saved and the past-Organizations rule
 * follow, and nothing is logged (the panel's Contact save logs nothing); trash through cic_rel_bulk_trash_one(). $value is a Tag's
 * name or an Organization's ID, checked by the route. $unused is Organizations' waiting requests, ignored here.
 */
function cic_rel_bulk_contact( int $cid, string $action, string $value, ?array $unused = null ): array {
	$why    = cic_rel_bulk_reasons();
	$exists = cic_rel_is( $cid, 'ci_contact' );
	$c      = $exists ? cic_contact_get( $cid ) : [];
	$tags   = array_map( fn( $t ) => wp_specialchars_decode( $t, ENT_QUOTES ), $c['tags'] ?? [] ); // stored with & as &amp;
	$f      = [
		'exists'  => $exists,
		'can'     => $exists && cic_rel_can() && ( 'trash' === $action ? current_user_can( 'delete_post', $cid ) : current_user_can( 'edit_post', $cid ) ),
		'members' => 0,
		'locked'  => $exists && in_array( 'org', cic_contact_locked( $cid ), true ),
		'split'   => [] !== array_filter( $tags, fn( $t ) => false !== strpos( $t, ',' ) ),
	];
	$out    = [
		'id'     => $cid,
		'name'   => cic_rel_bulk_name( $cid, 'ci_contact' ),
		'result' => 'skipped',
		'reason' => cic_rel_bulk_judge( $action, $f ),
	];
	if ( '' !== $out['reason'] ) {
		return $out;
	}
	if ( 'trash' === $action ) {
		if ( ! cic_rel_bulk_trash_one( $cid ) ) {
			$out['reason'] = $why['cant'];
			return $out;
		}
		$out['result'] = 'changed';
		return $out;
	}
	if ( 'set-org' === $action ) {
		$same = (int) $value === $c['org'];
		$in   = [ 'org' => $value ];
	} else {
		$has  = in_array( $value, $tags, true );
		$same = 'tag-add' === $action ? $has : ! $has;
		$in   = [ 'tags' => implode( ', ', 'tag-add' === $action ? array_merge( $tags, [ $value ] ) : array_diff( $tags, [ $value ] ) ) ];
	}
	if ( $same ) {
		$out['result'] = 'same';
		return $out;
	}
	$done = cic_rel_contact_save( $cid, $in, false );
	if ( is_wp_error( $done ) ) {
		$data          = $done->get_error_data();
		$fields        = is_array( $data ) ? (array) ( $data['fields'] ?? [] ) : [];
		$out['reason'] = isset( $fields['org'] ) ? (string) $fields['org'] : $why['cant'];
		return $out;
	}
	if ( 'set-org' === $action && (int) get_post_meta( $cid, 'cic_contact_org', true ) === $c['org'] ) { // a lock that appeared since the facts were read
		$out['reason'] = $why['cant'];
		return $out;
	}
	$out['result'] = 'changed';
	return $out;
}

/**
 * POST ci/v1/rel/bulk { kind, action, ids, value? }: do the action to each record in turn. Answers { kind, action,
 * changed: [ { id, name } ], same, skipped: [ { id, name, reason } ] }, or a 400 cic_rel_bulk_bad. The value is checked
 * once, before any record is changed, and only with Manage relationships (without it every Contact is skipped): a Tag
 * must exist with exactly that name (looked up by name, so a numeric name is never read as an ID; Cafe isn't Café), and
 * an Organization must be '0' (No Organization) or a live one.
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
	// without Manage relationships every Contact is skipped below, so the value isn't looked at (it would tell which Tags exist)
	if ( 'contact' === $in['kind'] && cic_rel_can() ) {
		if ( 'tag-add' === $in['action'] || 'tag-remove' === $in['action'] ) {
			$terms = get_terms(
				[
					'taxonomy'   => 'ci_contact_tag',
					'name'       => $in['value'],
					'hide_empty' => false,
				]
			);
			// the database matches names ignoring case and accents (Cafe and Café): only the exact Tag counts
			$exact = array_filter( is_array( $terms ) ? $terms : [], fn( $t ) => wp_specialchars_decode( $t->name, ENT_QUOTES ) === $in['value'] );
			if ( ! $exact ) {
				return cic_rel_private( new WP_Error( 'cic_rel_bulk_bad', 'Tag: choose one from the list.', [ 'status' => 400 ] ) );
			}
		} elseif ( 'set-org' === $in['action'] && '0' !== $in['value'] && ! cic_rel_is( (int) $in['value'], 'ci_org' ) ) {
			return cic_rel_private( new WP_Error( 'cic_rel_bulk_bad', 'Organization: choose one from the list.', [ 'status' => 400 ] ) );
		}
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
