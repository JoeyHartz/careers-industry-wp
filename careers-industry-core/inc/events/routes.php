<?php
/**
 * Events on the site: each Event's address under its Event Type's page, and how old addresses keep working (R2, R3, R4).
 */
defined( 'ABSPATH' ) || exit;

/**
 * Where each page an Event can live under is: '' is Fairs & Events, then one entry per Event Type. Published pages only.
 * Worked out once a request (P17) and again after a page or the site's list of pages is saved.
 */
function cic_event_bases(): array {
	if ( is_array( $GLOBALS['cic_event_bases'] ?? null ) ) {
		return $GLOBALS['cic_event_bases'];
	}
	$ids   = (array) get_option( 'ci_pages', [] );
	$views = array_merge( [ '' => 'events' ], array_combine( array_keys( cic_ev_pages() ), array_keys( cic_ev_pages() ) ) );
	$out   = [];
	foreach ( $views as $type => $view ) {
		$id = (int) ( $ids[ $view ] ?? 0 );
		if ( ! $id || get_post_status( $id ) !== 'publish' ) {
			continue;
		}
		$path = get_page_uri( $id );
		if ( $path ) {
			$out[ $type ] = $path;
		}
	}
	$GLOBALS['cic_event_bases'] = $out;
	return $out;
}
add_action(
	'clean_post_cache',
	function ( $id, $post = null ) {
		if ( $post instanceof WP_Post && 'page' === $post->post_type ) { // saved, trashed or deleted; a parent's address is in its children's paths
			$GLOBALS['cic_event_bases'] = null;
		}
	},
	10,
	2
);
foreach ( [ 'add_option_ci_pages', 'update_option_ci_pages' ] as $cic_hook ) {
	add_action(
		$cic_hook,
		function () {
			$GLOBALS['cic_event_bases'] = null;
		}
	);
}

/** An Event's address. R4: without pretty permalinks, or when its base page is not published, the plain form. */
function cic_event_url( $event ): string {
	$post = get_post( $event );
	if ( ! $post || 'ci_event' !== $post->post_type ) {
		return home_url( '/' );
	}
	$slug  = (string) $post->post_name;
	$type  = (string) get_post_meta( $post->ID, 'cic_ev_type', true );
	$bases = cic_event_bases();
	if ( '' === $slug || 'publish' !== $post->post_status || ! get_option( 'permalink_structure' ) || ! isset( $bases[ isset( $bases[ $type ] ) ? $type : '' ] ) ) {
		return home_url( '/?ci_event=' . rawurlencode( $slug ) );
	}
	return home_url( '/' . cic_event_path( $type, $slug, $bases ) . '/' );
}

add_filter(
	'post_type_link',
	function ( $link, $post ) {
		return $post instanceof WP_Post && 'ci_event' === $post->post_type && 'publish' === $post->post_status ? cic_event_url( $post ) : $link;
	},
	10,
	2
);

/**
 * Which Event an address names. $by_slug and $by_old_slug each take a slug and return a Published Event's ID or 0.
 * The current address wins; an old one names the Event and asks for a redirect.
 */
function cic_event_resolve( string $slug, callable $by_slug, callable $by_old_slug ): array {
	$id = (int) $by_slug( $slug );
	if ( $id ) {
		return [
			'id'       => $id,
			'redirect' => false,
		];
	}
	$id = (int) $by_old_slug( $slug );
	return [
		'id'       => $id,
		'redirect' => (bool) $id,
	];
}

/** The address and the list of earlier ones after the address may have changed (R2). */
function cic_event_next_slugs( string $current, string $wanted, array $old ): array {
	$old = array_values( array_filter( array_map( 'strval', $old ), fn( $s ) => '' !== $s ) );
	if ( $wanted !== $current ) {
		$old = array_values( array_diff( $old, [ $wanted ] ) );
		if ( '' !== $current && ! in_array( $current, $old, true ) ) {
			$old[] = $current;
		}
	}
	return [
		'slug' => $wanted,
		'old'  => $old,
	];
}

/** The ID of the Published Event whose address is $slug, or 0. */
function cic_event_id_by_slug( string $slug ): int {
	$ids = get_posts(
		[
			'post_type'        => 'ci_event',
			'post_status'      => 'publish',
			'name'             => $slug,
			'fields'           => 'ids',
			'posts_per_page'   => 1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		]
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * The ID of the Published Event that once had the address $slug, or 0. P17: a slug no Event had is remembered for five
 * minutes (cic_ev_old_miss, at most 500 of them), so a run of unknown addresses does not search every Event each time;
 * cic_ev_site_bust() forgets them when an Event changes.
 */
function cic_event_id_by_old_slug( string $slug ): int {
	$miss = get_transient( 'cic_ev_old_miss' );
	$miss = is_array( $miss ) ? $miss : [];
	if ( isset( $miss[ $slug ] ) ) {
		return 0;
	}
	$ids = get_posts(
		[
			'post_type'        => 'ci_event',
			'post_status'      => 'publish',
			'fields'           => 'ids',
			'posts_per_page'   => 20,
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'     => 'cic_ev_old_slugs',
					'value'   => '"' . $slug . '"',
					'compare' => 'LIKE',
				],
			],
		]
	);
	foreach ( $ids as $id ) {
		if ( in_array( $slug, (array) get_post_meta( $id, 'cic_ev_old_slugs', true ), true ) ) {
			return (int) $id;
		}
	}
	if ( count( $miss ) < 500 && strlen( $slug ) <= 200 ) {
		$miss[ $slug ] = 1;
		set_transient( 'cic_ev_old_miss', $miss, 5 * MINUTE_IN_SECONDS );
	}
	return 0;
}

/**
 * One rule per base page, flushed only when the set of bases changes. Added before the Reviews page's own rule
 * (priority 20) so that rule is tried first under its page; a ci_rev request that is no Review Event is turned into an
 * Event below. The flush check runs after both have added theirs, and after the Site calendar's rule (calendar.php): the
 * signature's cal1 flushed the rules once when that rule was added. A change of bases also clears the cached lists and
 * Site calendar (cic_ev_site_bust()), whose addresses are built from the bases.
 */
add_action(
	'init',
	function () {
		foreach ( array_unique( cic_event_bases() ) as $path ) {
			add_rewrite_rule( '^' . preg_quote( $path, '#' ) . '/([a-z0-9-]+)/?$', 'index.php?ci_event=$matches[1]', 'top' );
		}
	},
	19
);
add_action(
	'init',
	function () {
		$sig = 'cal1|' . implode( '|', array_map( fn( $k, $v ) => $k . '=' . $v, array_keys( cic_event_bases() ), cic_event_bases() ) );
		if ( get_option( 'cic_event_rewrite' ) !== $sig ) {
			update_option( 'cic_event_rewrite', $sig, true );
			flush_rewrite_rules( false );
			cic_ev_site_bust(); // the cached lists and Site calendar hold addresses under the old paths
		}
	},
	21
);

/** The Event an address request was turned into, and whether the visitor must be sent to its current address. */
$GLOBALS['cic_event_route'] = [
	'id'       => 0,
	'redirect' => false,
];

/**
 * R3 steps 1 to 4 as a decision on the query variables. $path is the request path. $page_at( $path ) is a published
 * page's ID or 0; $is_review( $slug ) tells whether a Review Event has that address; $resolve( $slug ) is
 * cic_event_resolve() for it; $slug_of( $id ) the Event's current address. Returns [ 'qv' => variables to use,
 * 'route' => the resolve result or null ]. An Event is asked for with post_type and name as well as ci_event, because
 * WP_Query matches on those, WordPress having copied the query var into them before the request filter runs.
 */
function cic_event_route_vars( array $qv, string $path, callable $page_at, callable $is_review, callable $resolve, callable $slug_of ): array {
	$same  = [
		'qv'    => $qv,
		'route' => null,
	];
	$slug  = '';
	$moved = false;
	if ( ! empty( $qv['ci_rev'] ) && is_string( $qv['ci_rev'] ) && empty( $qv['ci_event'] ) ) {
		if ( $is_review( $qv['ci_rev'] ) || ! $resolve( $qv['ci_rev'] )['id'] ) {
			return $same;
		}
		$slug  = $qv['ci_rev'];
		$moved = true;
	} elseif ( ! empty( $qv['ci_event'] ) && is_string( $qv['ci_event'] ) ) {
		$slug = $qv['ci_event'];
	} else {
		return $same;
	}
	$rest = $qv;
	unset( $rest['ci_event'], $rest['ci_rev'], $rest['name'], $rest['post_type'], $rest['page_id'] );
	$page = '' !== $path ? (int) $page_at( $path ) : 0;
	if ( $page ) { // step 1: a published page at the path wins, previews of it included
		return [
			'qv'    => $rest + [ 'page_id' => $page ],
			'route' => null,
		];
	}
	if ( ! empty( $qv['preview'] ) ) {
		return $same;
	}
	$hit = $resolve( $slug );
	if ( ! $hit['id'] ) {
		return $same;
	}
	$current = (string) $slug_of( $hit['id'] );
	return [
		'qv'    => $rest + [
			'ci_event'  => $current,
			'post_type' => 'ci_event',
			'name'      => $current,
		],
		'route' => $moved ? [
			'id'       => $hit['id'],
			'redirect' => $hit['redirect'],
		] : $hit,
	];
}

add_filter(
	'request',
	function ( $qv ) {
		global $wp;
		$path = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
		$out  = cic_event_route_vars(
			$qv,
			$path,
			function ( $p ) {
				$page = get_page_by_path( $p );
				return $page && 'publish' === $page->post_status ? (int) $page->ID : 0;
			},
			fn( $slug ) => null !== cic_rev_page_row( $slug ),
			fn( $slug ) => cic_event_resolve( $slug, 'cic_event_id_by_slug', 'cic_event_id_by_old_slug' ),
			fn( $id ) => (string) get_post_field( 'post_name', $id )
		);
		if ( $out['route'] ) {
			$GLOBALS['cic_event_route'] = $out['route'];
		}
		return $out['qv'];
	},
	11
);

/**
 * PURE. Whether a request for a Published Event is sent (301) to its own address $to. $have is the path asked for as
 * WordPress reads it ($wp->request), which is relative to the home address; $home_path is the home address's own path
 * ('/' at a root, '/careers/' for a site in a folder), taken off $to's path so the two are compared like with like.
 * $moved: the address asked for was an old one or under the wrong base. Asked for as /?ci_event=<slug> ($have empty),
 * it goes to the dated address, unless that is itself a ?ci_event= one (plain permalinks, R4).
 */
function cic_event_needs_redirect( string $have, string $to, string $home_path, bool $moved ): bool {
	if ( $moved ) {
		return true;
	}
	$have = trim( $have, '/' );
	$home = trim( $home_path, '/' );
	$want = trim( (string) wp_parse_url( $to, PHP_URL_PATH ), '/' );
	if ( '' !== $home && ( $want === $home || 0 === strpos( $want, $home . '/' ) ) ) {
		$want = (string) substr( $want, strlen( $home ) + 1 );
	}
	if ( '' !== $have ) {
		return $have !== $want;
	}
	return '' !== $want && false === strpos( $to, '?' );
}

/**
 * PURE. The name PHP gives one raw query part (key, or key=value) in $_GET, found with PHP's own parser (parse_str), so
 * every rule of its (a dot, space or lone [ becoming _, an array key named by the part before its [, a name cut at a NUL)
 * is PHP's and not copied here. '' when the part names nothing, and when its key holds a NUL anywhere: parse_str and the
 * request parser disagree on some of those (a%00[b] is a in one and nothing in the other), and no real link has one.
 */
function cic_query_key_name( string $part ): string {
	if ( false !== strpos( urldecode( explode( '=', $part, 2 )[0] ), "\0" ) ) {
		return '';
	}
	$out = [];
	parse_str( $part, $out );
	return 1 === count( $out ) ? (string) array_key_first( $out ) : '';
}

/**
 * PURE. Where a redirect to an Event's own address $to goes, keeping the query the visitor asked with ($query, the raw query
 * string as received): a Reviewer's ?r=&t= link and a survey's ?survey=&w=&t= link must arrive with their tokens after the
 * Event's address changed. Each part is kept byte for byte (nothing is decoded or encoded again); the site's own routing
 * variables are dropped, since $to already names the Event. No query left gives $to itself.
 */
function cic_event_redirect_to( string $to, string $query ): string {
	$internal = [ 'ci_event', 'ci_rev', 'post_type', 'name', 'page_id', 'p', 'preview', 'ci_calendar' ]; // ci_calendar: the Site calendar's own; ics=1 (the download) is carried
	$keep     = [];
	foreach ( explode( '&', ltrim( $query, '?' ) ) as $part ) {
		if ( '' === $part ) {
			continue;
		}
		// compared as PHP names it in $_GET (ci.event, ci+event, ci[event and ci_event%00x are all ci_event): carrying one
		// on would make the new address resolve the old slug again and redirect to itself for ever; a part that names
		// nothing (or holds a NUL in its key) is dropped
		$key = strtolower( cic_query_key_name( $part ) );
		if ( '' !== $key && ! in_array( $key, $internal, true ) ) {
			$keep[] = $part;
		}
	}
	if ( ! $keep ) {
		return $to;
	}
	$hash = '';
	if ( false !== ( $at = strpos( $to, '#' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.Found
		$hash = substr( $to, $at );
		$to   = substr( $to, 0, $at );
	}
	return $to . ( false === strpos( $to, '?' ) ? '?' : '&' ) . implode( '&', $keep ) . $hash;
}

/* An old address, or a Published Event reached under the wrong base, goes to its own address, with the visitor's query
	(a personal link's tokens). A redirect that carries a query is never cached: it may hold a token. */
add_action(
	'template_redirect',
	function () {
		global $wp;
		if ( ! is_singular( 'ci_event' ) || is_preview() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
			return;
		}
		$to   = cic_event_url( $post );
		$have = isset( $wp->request ) ? (string) $wp->request : '';
		if ( cic_event_needs_redirect( $have, $to, (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), ! empty( $GLOBALS['cic_event_route']['redirect'] ) ) ) {
			$query = isset( $_SERVER['QUERY_STRING'] ) ? (string) wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- kept byte for byte on a same-site address; wp_safe_redirect checks the host
			$dest  = cic_event_redirect_to( $to, $query );
			if ( $dest !== $to ) {
				cic_no_store();
			}
			wp_safe_redirect( $dest, 301 );
			exit;
		}
	},
	1
);

/* The address is the Event's own: WordPress must not guess another one for it. */
add_filter(
	'redirect_canonical',
	function ( $to ) {
		return (string) get_query_var( 'ci_event' ) !== '' ? false : $to;
	}
);
