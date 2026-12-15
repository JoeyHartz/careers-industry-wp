<?php
/**
 * Pathways. A Pathway (ci_pathway) is a kind of design work a graduate can go into, e.g. "Brand & identity". It
 * belongs to one major or both (the ci_major taxonomy) and groups Role Titles (ci_role), which point at it with one
 * meta value per major: ci_pathway_<major key>, a Pathway's post ID (ci_pathway_id is the Pathway for Industrial
 * Design, not "the Pathway's ID").
 *
 * Before a Pathway was a record, a Role Title carried a typed label per major instead (ci_area_<major key>);
 * cic_pathways_convert() turns those labels into Pathways once.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** What makes two labels the same Pathway: capitals and spacing don't count. '' for an empty label. */
function cic_pathway_key( string $label ): string {
	return mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', $label ) ) );
}

/**
 * A Pathway's name as plain text. WordPress keeps a title as HTML text: saved by someone it cleans the text of (a
 * visitor's request running the conversion, WP-CLI, an administrator on a multisite) "Brand & identity" is stored as
 * "Brand &amp; identity". The Pathways page escapes what it is given, so it must be given the plain name.
 */
function cic_pathway_name( string $title ): string {
	return html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * The Pathways a set of labelled Role Titles needs, and which one each Role Title points at.
 *
 * $roles: [ [ 'id' => int, 'areas' => [ major key => label ] ], … ] in the Pathways page's order (order, then title).
 * $majors: the major keys, in CIC_MAJORS order.
 * Returns [ 'pathways' => [ [ 'key', 'name' (the first spelling met), 'majors', 'order' (0, 1, 2…) ], … ] sorted by
 * order, 'roles' => [ role ID => [ major key => key ] ] ].
 *
 * The order keeps what the page showed: under each major, Pathways in the order of the first Role Title that uses
 * each. A Pathway under both majors has one order, so the majors' sequences are merged: the first major's is laid
 * down, and each later major's new Pathways go in directly after the one before them in that major. Both sequences
 * are kept whenever they agree; where they can't both be, the earlier major's stands.
 */
function cic_pathway_plan( array $roles, array $majors ): array {
	$names  = [];
	$in     = [];
	$seqs   = [];
	$points = [];
	foreach ( $majors as $m ) {
		$seqs[ $m ] = [];
	}
	foreach ( $roles as $r ) {
		foreach ( $majors as $m ) {
			$label = trim( (string) ( $r['areas'][ $m ] ?? '' ) );
			$key   = cic_pathway_key( $label );
			if ( '' === $key ) {
				continue;
			}
			$names[ $key ]            = $names[ $key ] ?? (string) preg_replace( '/\s+/u', ' ', $label );
			$in[ $key ][ $m ]         = true;
			$seqs[ $m ][ $key ]       = true;
			$points[ $r['id'] ][ $m ] = $key;
		}
	}
	$merged = [];
	foreach ( $majors as $m ) {
		$prev = null;
		foreach ( array_keys( $seqs[ $m ] ) as $key ) {
			$key = (string) $key; // a label made of digits comes back from array_keys() as an integer
			if ( ! in_array( $key, $merged, true ) ) {
				$at = null === $prev ? 0 : array_search( $prev, $merged, true ) + 1;
				array_splice( $merged, $at, 0, [ $key ] );
			}
			$prev = $key;
		}
	}
	$pathways = [];
	foreach ( $merged as $order => $key ) {
		$pathways[] = [
			'key'    => $key,
			'name'   => $names[ $key ],
			'majors' => array_values( array_filter( $majors, fn( $m ) => isset( $in[ $key ][ $m ] ) ) ),
			'order'  => $order,
		];
	}
	return [
		'pathways' => $pathways,
		'roles'    => $points,
	];
}

/** Pairs of names that are nearly the same (85% alike or more) without being the same Pathway: likely typos for staff to look at. */
function cic_pathway_similar( array $names ): array {
	$names = array_values( array_map( 'strval', $names ) );
	$pairs = [];
	foreach ( $names as $i => $a ) {
		for ( $j = $i + 1, $n = count( $names ); $j < $n; $j++ ) {
			$ka = cic_pathway_key( $a );
			$kb = cic_pathway_key( $names[ $j ] );
			if ( $ka === $kb ) {
				continue;
			}
			similar_text( $ka, $kb, $pct );
			if ( $pct >= 85 ) {
				$pairs[] = [ $a, $names[ $j ] ];
			}
		}
	}
	return $pairs;
}

/**
 * One major's Pathways for the Pathways page: [ [ name, [ Role Titles ] ], … ].
 *
 * $pathways: [ [ 'id', 'name', 'majors', 'order' ], … ] in any order. $roles: [ [ 'title', 'pathways' => [ major key => Pathway ID ] ], … ]
 * in the page's order. Pathways come by order then name, each with the Role Titles that point at it for this major; a
 * Pathway nothing points at is left out, and so is a Role Title pointing at no Pathway or at one without this major.
 */
function cic_pathway_groups( array $pathways, array $roles, string $major ): array {
	$pathways = array_values( array_filter( $pathways, fn( $p ) => in_array( $major, (array) $p['majors'], true ) ) );
	usort( $pathways, fn( $a, $b ) => [ (int) $a['order'], (string) $a['name'] ] <=> [ (int) $b['order'], (string) $b['name'] ] );
	$titles = [];
	foreach ( $roles as $r ) {
		$id = (int) ( $r['pathways'][ $major ] ?? 0 );
		if ( $id ) {
			$titles[ $id ][] = $r['title'];
		}
	}
	$out = [];
	foreach ( $pathways as $p ) {
		if ( ! empty( $titles[ (int) $p['id'] ] ) ) {
			$out[] = [ $p['name'], $titles[ (int) $p['id'] ] ];
		}
	}
	return $out;
}

/**
 * Once, on a site from before Pathways were records: turns the label typed on each Role Title (ci_area_<major>) into
 * Pathways and points every Role Title, in any state (drafts and the trash too: one may be published or restored
 * later), at its own. The Pathways page shows the same afterwards. Safe to run again: an existing Pathway with the
 * same name is used, not made twice, and a run that couldn't finish leaves the labels it didn't convert for the next
 * request. Returns [ 'done', 'created', 'roles', 'similar' ].
 */
function cic_pathways_convert(): array {
	$out = [
		'done'    => true,
		'created' => 0,
		'roles'   => 0,
		'similar' => [],
	];
	if ( get_option( 'cic_pathways_v' ) === '1' ) {
		return $out;
	}
	$out['done'] = false;
	if ( ! post_type_exists( 'ci_pathway' ) || ! cic_lock( 'pathways_convert', 0 ) ) {
		return $out; // another request is converting: the next one finds it done
	}
	wp_cache_delete( 'cic_pathways_v', 'options' ); // the answer as it is now the lock is held, not as this request first read it
	wp_cache_delete( 'alloptions', 'options' );
	if ( get_option( 'cic_pathways_v' ) === '1' ) {
		cic_unlock( 'pathways_convert' );
		$out['done'] = true;
		return $out;
	}
	$majors = array_keys( CIC_MAJORS );
	$posts  = get_posts(
		[
			'post_type'        => 'ci_role',
			'post_status'      => [ 'publish', 'future', 'draft', 'pending', 'private', 'trash' ],
			'numberposts'      => -1,
			'suppress_filters' => true,
			'orderby'          => [
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			],
		]
	);
	// Only published Role Titles were on the page, so they decide each Pathway's place and spelling; the rest follow,
	// and a Pathway only they use comes after the ones the page shows.
	$posts = array_merge(
		array_filter( $posts, fn( $p ) => $p->post_status === 'publish' ),
		array_filter( $posts, fn( $p ) => $p->post_status !== 'publish' )
	);
	$roles = [];
	foreach ( $posts as $p ) {
		$areas = [];
		foreach ( $majors as $m ) {
			$areas[ $m ] = (string) get_post_meta( $p->ID, 'ci_area_' . $m, true );
		}
		$roles[] = [
			'id'    => $p->ID,
			'areas' => $areas,
		];
	}
	$plan = cic_pathway_plan( $roles, $majors );
	$have = [];
	foreach ( get_posts(
		[
			'post_type'        => 'ci_pathway',
			'post_status'      => 'publish', // one in draft or in the trash is left alone: a Role Title pointed at it would be off the page, or pointed at nothing
			'numberposts'      => -1,
			'suppress_filters' => true,
			'orderby'          => 'ID',
			'order'            => 'ASC',
		]
	) as $p ) {
		$key          = cic_pathway_key( cic_pathway_name( $p->post_title ) );
		$have[ $key ] = $have[ $key ] ?? $p->ID;
	}
	$ids    = [];
	$failed = false;
	foreach ( $plan['pathways'] as $pw ) {
		$id = (int) ( $have[ $pw['key'] ] ?? 0 );
		if ( ! $id ) {
			$id = wp_insert_post(
				[
					'post_type'   => 'ci_pathway',
					'post_title'  => $pw['name'],
					'post_status' => 'publish',
					'menu_order'  => $pw['order'],
				]
			);
			if ( ! $id || is_wp_error( $id ) ) {
				$failed = true;
				continue;
			}
			++$out['created'];
		}
		wp_set_object_terms( $id, array_values( array_unique( array_merge( cic_majors_of( $id ), $pw['majors'] ) ) ), 'ci_major' );
		$ids[ $pw['key'] ] = (int) $id;
	}
	foreach ( $roles as $r ) {
		foreach ( $majors as $m ) {
			$key = $plan['roles'][ $r['id'] ][ $m ] ?? '';
			if ( '' !== $key && empty( $ids[ $key ] ) ) {
				continue; // its Pathway couldn't be made: the label stays for the next request
			}
			if ( '' !== $key ) {
				update_post_meta( $r['id'], 'ci_pathway_' . $m, $ids[ $key ] );
				if ( (int) get_post_meta( $r['id'], 'ci_pathway_' . $m, true ) !== $ids[ $key ] ) {
					$failed = true; // not stored (the field's own cleaning refused it): the label is the only record, so it stays
					continue;
				}
			}
			delete_post_meta( $r['id'], 'ci_area_' . $m );
		}
		cic_role_sync_majors( $r['id'] );
		++$out['roles'];
	}
	if ( ! $failed ) {
		$names = [];
		foreach ( get_posts(
			[
				'post_type'        => 'ci_pathway',
				'post_status'      => [ 'publish', 'future', 'draft', 'pending', 'private' ],
				'numberposts'      => -1,
				'suppress_filters' => true,
				'orderby'          => [
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				],
			]
		) as $p ) {
			$names[] = cic_pathway_name( $p->post_title );
		}
		$out['similar'] = cic_pathway_similar( $names );
		if ( $out['similar'] ) {
			update_option( 'cic_pathways_similar', $out['similar'], false );
		} else {
			delete_option( 'cic_pathways_similar' );
		}
		update_option( 'cic_pathways_v', '1', true );
		$out['done'] = true;
	}
	cic_bust_site_data();
	cic_unlock( 'pathways_convert' );
	return $out;
}
add_action( 'init', 'cic_pathways_convert', 30 ); // after the collections (10) and the majors (20)

/** How many Role Titles, not counting those in the trash, point at a Pathway (one that does for both majors counts once). */
function cic_pathway_role_count( int $pathway_id ): int {
	$or = [ 'relation' => 'OR' ];
	foreach ( array_keys( CIC_MAJORS ) as $m ) {
		$or[] = [
			'key'   => 'ci_pathway_' . $m,
			'value' => $pathway_id,
			'type'  => 'NUMERIC',
		];
	}
	return count(
		get_posts(
			[
				'post_type'   => 'ci_role',
				'post_status' => [ 'publish', 'future', 'draft', 'pending', 'private' ],
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_query'  => $or, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a staff screen, about a hundred Role Titles
			]
		)
	);
}

/** Why a Pathway can't be removed yet, or '' when it can: its Role Titles would be left pointing at nothing. */
function cic_pathway_in_use( $post ): string {
	$post = get_post( $post );
	if ( ! $post || $post->post_type !== 'ci_pathway' ) {
		return '';
	}
	$n = cic_pathway_role_count( $post->ID );
	return $n ? sprintf( 'This Pathway still has %s. Move them to another Pathway first.', $n === 1 ? '1 Role Title' : $n . ' Role Titles' ) : '';
}

/* A Pathway with Role Titles is neither trashed nor deleted, from any screen or the API; in wp-admin the reason is said. */
foreach ( [ 'pre_trash_post', 'pre_delete_post' ] as $cic_hook ) {
	add_filter(
		$cic_hook,
		function ( $check, $post ) {
			$why = cic_pathway_in_use( $post );
			if ( $why === '' ) {
				return $check;
			}
			if ( is_admin() && ! wp_doing_ajax() ) {
				wp_die(
					esc_html( $why ),
					'',
					[
						'response'  => 409,
						'back_link' => true,
					]
				);
			}
			return false;
		},
		10,
		2
	);
}
add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( cic_pathway_in_use( $post ) !== '' ) {
			unset( $actions['trash'], $actions['delete'] );
		}
		return $actions;
	},
	10,
	2
);

/* After the conversion: Pathways whose names are nearly the same, for staff to look at, until someone dismisses it. */
add_action(
	'admin_notices',
	function () {
		$pairs  = (array) get_option( 'cic_pathways_similar', [] );
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$here   = $screen && ( in_array( $screen->post_type, [ 'ci_pathway', 'ci_role' ], true ) || ( isset( $_GET['page'] ) && in_array( $_GET['page'], [ 'cic-content', 'cic-pathways' ], true ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which screen this is
		if ( ! $pairs || ! $here || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$said = [];
		foreach ( $pairs as $pair ) {
			if ( is_array( $pair ) && count( $pair ) === 2 ) {
				$said[] = '“' . $pair[0] . '” and “' . $pair[1] . '”';
			}
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=cic_pathways_similar_dismiss' ), 'cic_pathways_similar_dismiss' );
		echo '<div class="notice notice-warning"><p>Some Pathways have very similar names. If two are meant to be the same, move the Role Titles to one and delete the other: ' . esc_html( implode( '; ', $said ) ) . '. <a href="' . esc_url( $url ) . '">Dismiss</a></p></div>';
	}
);
add_action(
	'admin_post_cic_pathways_similar_dismiss',
	function () {
		check_admin_referer( 'cic_pathways_similar_dismiss' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'You can’t do that.', '', [ 'response' => 403 ] );
		}
		delete_option( 'cic_pathways_similar' );
		wp_safe_redirect( wp_get_referer() ?: cic_pw_admin_url() );
		exit;
	}
);
