<?php
/**
 * Events on the site: each Event's address under its Event Type's page, and how old addresses keep working (R2, R3, R4).
 */
defined( 'ABSPATH' ) || exit;

/** Where each page an Event can live under is: '' is Fairs & Events, then one entry per Event Type. Published pages only. */
function cic_event_bases(): array {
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
	return $out;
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
		return $post instanceof WP_Post && 'ci_event' === $post->post_type ? cic_event_url( $post ) : $link;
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

/** The ID of the Published Event that once had the address $slug, or 0. */
function cic_event_id_by_old_slug( string $slug ): int {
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
	return 0;
}

/**
 * One rule per base page, flushed only when the set of bases changes. Added before the Reviews page's own rule
 * (priority 20) so that rule is tried first under its page; a ci_rev request that is no Review Event is turned into an
 * Event below. The flush check runs after both have added theirs.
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
		$sig = implode( '|', array_map( fn( $k, $v ) => $k . '=' . $v, array_keys( cic_event_bases() ), cic_event_bases() ) );
		if ( get_option( 'cic_event_rewrite' ) !== $sig ) {
			update_option( 'cic_event_rewrite', $sig, true );
			flush_rewrite_rules( false );
		}
	},
	21
);

/** The Event an address request was turned into, and whether the visitor must be sent to its current address. */
$GLOBALS['cic_event_route'] = [
	'id'       => 0,
	'redirect' => false,
];

/*
 * R3 steps 1 to 4. A published page at the path wins; under the Reviews page a Review Event keeps its address (its own
 * rule sends it as ci_rev); otherwise a Published Event, then an old address. Unknown addresses are left to WordPress,
 * which also lets staff preview a Draft.
 */
add_filter(
	'request',
	function ( $qv ) {
		global $wp;
		if ( ! empty( $qv['preview'] ) ) {
			return $qv;
		}
		$path = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
		if ( ! empty( $qv['ci_rev'] ) && empty( $qv['ci_event'] ) ) {
			$slug = (string) $qv['ci_rev'];
			if ( cic_rev_event( $slug ) ) {
				return $qv;
			}
			$hit = cic_event_resolve( $slug, 'cic_event_id_by_slug', 'cic_event_id_by_old_slug' );
			if ( ! $hit['id'] ) {
				return $qv;
			}
			unset( $qv['ci_rev'], $qv['page_id'] );
			$qv['ci_event'] = $slug;
		}
		if ( empty( $qv['ci_event'] ) || ! is_string( $qv['ci_event'] ) ) {
			return $qv;
		}
		if ( '' !== $path ) {
			$page = get_page_by_path( $path );
			if ( $page && 'publish' === $page->post_status ) {
				return [ 'page_id' => $page->ID ];
			}
		}
		$hit = cic_event_resolve( $qv['ci_event'], 'cic_event_id_by_slug', 'cic_event_id_by_old_slug' );
		if ( $hit['id'] ) {
			$GLOBALS['cic_event_route'] = $hit;
			$qv['ci_event']             = (string) get_post_field( 'post_name', $hit['id'] );
		}
		return $qv;
	},
	11
);

/* An old address, or a Published Event reached under the wrong base, goes to its own address. */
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
		$have = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
		$want = trim( (string) wp_parse_url( $to, PHP_URL_PATH ), '/' );
		if ( ! empty( $GLOBALS['cic_event_route']['redirect'] ) || ( '' !== $have && $have !== $want ) || ( '' === $have && $want !== '' && false === strpos( $to, '?' ) ) ) {
			wp_safe_redirect( $to, 301 );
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
