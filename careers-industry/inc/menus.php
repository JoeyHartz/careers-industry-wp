<?php
/**
 * Header and footer menus, edited in Appearance › Menus.
 *
 *  Main navigation (header): each top-level item is a menu button. Its Description is the small heading inside
 *    the panel. The items under it are the panel's links, with their Description as the line under each link.
 *    Give one item the CSS class "see-all" to make it the "see everything" link at the bottom of the panel.
 *  Footer columns: each top-level item is a column heading; the items under it are its links.
 *  Footer "Elsewhere": links to other sites (an arrow is added to links that leave the site).
 *  Illinois Design Expo menu (1.43.0): the Expo's pages, drawn by the Expo menu feature (expo.menu) as a row of
 *    links under each Expo page's heading, the current page marked.
 *
 * The first time this version runs, the three menus are created from the theme's built-in navigation (ci_nav() in
 * chrome.php) and assigned. If a location has no menu, the built-in navigation is used.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		register_nav_menus(
			[
				'ci-main'      => 'Main navigation (header)',
				'ci-footer'    => 'Footer columns',
				'ci-elsewhere' => 'Footer: Elsewhere links',
				'ci-expo'      => 'Illinois Design Expo menu',
			]
		);
	}
);

/* Show the Description and CSS Classes boxes on menu items: the header uses both. */
add_filter(
	'hidden_columns',
	function ( $hidden, $screen ) {
		return ( $screen && $screen->id === 'nav-menus' ) ? array_values( array_diff( (array) $hidden, [ 'description', 'css-classes' ] ) ) : $hidden;
	},
	10,
	2
);

function ci_view_for_page( $id ) {
	static $map = null;
	if ( $map === null ) {
		$map = array_flip( array_map( 'intval', array_filter( (array) get_option( 'ci_pages', [] ) ) ) );
	}
	return $map[ (int) $id ] ?? '';
}

/** Menu items for a location as a tree, or null if no menu is assigned. */
function ci_menu_tree( $loc ) {
	static $memo = []; // the header and Quick find both ask for the main menu on every page
	if ( ! array_key_exists( $loc, $memo ) ) {
		$memo[ $loc ] = ci_menu_tree_build( $loc );
	}
	return $memo[ $loc ];
}
function ci_menu_tree_build( $loc ) {
	$locs = get_nav_menu_locations();
	if ( empty( $locs[ $loc ] ) ) {
		return null;
	}
	$items = wp_get_nav_menu_items( $locs[ $loc ] );
	if ( ! $items ) {
		return null;
	}
	$by  = [];
	$top = [];
	foreach ( $items as $it ) {
		$n = [
			'url'   => (string) $it->url,
			'label' => (string) $it->title,
			'sub'   => trim( (string) $it->description ),
			'view'  => $it->object === 'page' ? ci_view_for_page( $it->object_id ) : '',
			'all'   => in_array( 'see-all', (array) $it->classes, true ),
			'kids'  => [],
		];
		if ( ! $n['view'] && $it->object === 'custom' && ( $n['url'] === home_url( '/' ) || $n['url'] === '/' ) ) {
			$n['view'] = 'home';
		}
		$by[ $it->ID ]           = $n;
		$by[ $it->ID ]['parent'] = (int) $it->menu_item_parent;
	}
	foreach ( array_reverse( array_keys( $by ), true ) as $id ) {
		$p = $by[ $id ]['parent'];
		if ( $p && isset( $by[ $p ] ) ) {
			array_unshift( $by[ $p ]['kids'], $by[ $id ] );
		}
	}
	foreach ( $by as $n ) {
		if ( ! $n['parent'] || ! isset( $by[ $n['parent'] ] ) ) {
			$top[] = $n;
		}
	}
	return $top;
}

/** Header groups: [ g, label, heading, items[ [url, label, sub, view] ], all [url, label, view] | null ]. */
function ci_header_groups() {
	$tree = ci_menu_tree( 'ci-main' );
	$out  = [];
	if ( $tree ) {
		foreach ( $tree as $t ) {
			$items = [];
			$all   = null;
			foreach ( $t['kids'] as $k ) {
				if ( $k['all'] ) {
					$all = [ $k['url'], $k['label'], $k['view'] ];
				} else {
					$items[] = [ $k['url'], $k['label'], $k['sub'], $k['view'] ];
				}
			}
			$g = sanitize_title( $t['label'] ) ?: 'g' . count( $out );
			if ( in_array( $g, array_column( $out, 0 ), true ) ) { // two labels with the same slug: each panel's id stays its own
				$i = 2;
				while ( in_array( $g . '-' . $i, array_column( $out, 0 ), true ) ) {
					++$i;
				}
				$g .= '-' . $i;
			}
			$out[] = [ $g, $t['label'], $t['sub'] ?: $t['label'], $items, $all ];
		}
		return $out;
	}
	foreach ( ci_nav() as [ $g, $label, $head, $items, $all ] ) {
		$out[] = [ $g, $label, $head, array_map( fn( $i ) => [ ci_page_url( $i[0] ), $i[1], $i[2], $i[0] ], $items ), $all ? [ ci_page_url( $all[0] ), $all[1], $all[0] ] : null ];
	}
	return $out;
}

/** The built-in footer columns: [ heading, [ [view, label] ] ]. */
function ci_footer_default() {
	$cols = [];
	foreach ( ci_nav() as [ $g, $label, $k, $items, $all ] ) {
		$links = array_map( fn( $i ) => [ $i[0], $i[1] ], $items );
		if ( $g === 'partners' ) {
			array_splice( $links, 3, 0, [ [ 'partners', 'Ways to partner' ] ] );
		}
		$cols[] = [ $label, $links ];
	}
	return $cols;
}
function ci_elsewhere_default() {
	return [ [ 'https://art.illinois.edu', 'School of Art & Design' ], [ 'https://faa.illinois.edu', 'College of Fine & Applied Arts' ], [ 'https://illinois.joinhandshake.com', 'Handshake' ] ];
}

/** Footer columns: [ heading, [ [url, label] ] ]. */
function ci_footer_columns() {
	$tree = ci_menu_tree( 'ci-footer' );
	if ( $tree ) {
		return array_map( fn( $t ) => [ $t['label'], array_map( fn( $k ) => [ $k['url'], $k['label'] ], $t['kids'] ) ], $tree );
	}
	return array_map( fn( $c ) => [ $c[0], array_map( fn( $l ) => [ ci_page_url( $l[0] ), $l[1] ], $c[1] ) ], ci_footer_default() );
}
/** Footer "Elsewhere" links: [ [url, label] ]. */
function ci_footer_elsewhere() {
	$tree = ci_menu_tree( 'ci-elsewhere' );
	return $tree ? array_map( fn( $t ) => [ $t['url'], $t['label'] ], $tree ) : ci_elsewhere_default();
}
function ci_is_external( $url ) {
	$h = wp_parse_url( $url, PHP_URL_HOST );
	return $h && strcasecmp( $h, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) !== 0;
}

/* ---------- Create the menus once, from the built-in navigation ---------- */
function ci_menu_add_page_item( $menu, $view, $label, $desc = '', $parent = 0, $classes = '' ) {
	$ids  = (array) get_option( 'ci_pages', [] );
	$pid  = (int) ( $ids[ $view ] ?? 0 );
	$args = [
		'menu-item-title'       => $label,
		'menu-item-description' => $desc,
		'menu-item-status'      => 'publish',
		'menu-item-parent-id'   => $parent,
		'menu-item-classes'     => $classes,
	];
	if ( $pid && get_post_status( $pid ) === 'publish' ) {
		$args += [
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $pid,
			'menu-item-type'      => 'post_type',
		];
	} else {
		$args += [
			'menu-item-type' => 'custom',
			'menu-item-url'  => ci_page_url( $view ),
		];
	}
	return wp_update_nav_menu_item( $menu, 0, $args );
}
function ci_menus_seed() {
	$locs = get_nav_menu_locations();
	$made = false;
	$mk   = function ( $name ) {
		$m = wp_get_nav_menu_object( $name );
		if ( $m ) {
			return 0;
		} $id = wp_create_nav_menu( $name );
		return is_wp_error( $id ) ? 0 : (int) $id;
	};
	if ( empty( $locs['ci-main'] ) && ( $m = $mk( 'Main navigation' ) ) ) {
		foreach ( ci_nav() as [ $g, $label, $head, $items, $all ] ) {
			$top = wp_update_nav_menu_item(
				$m,
				0,
				[
					'menu-item-title'       => $label,
					'menu-item-description' => $head,
					'menu-item-type'        => 'custom',
					'menu-item-url'         => '#',
					'menu-item-status'      => 'publish',
				]
			);
			if ( is_wp_error( $top ) ) {
				continue;
			}
			foreach ( $items as [ $v, $l, $sub ] ) {
				ci_menu_add_page_item( $m, $v, $l, $sub, $top );
			}
			if ( $all ) {
				ci_menu_add_page_item( $m, $all[0], $all[1], '', $top, 'see-all' );
			}
		}
		$locs['ci-main'] = $m;
		$made            = true;
	}
	if ( empty( $locs['ci-footer'] ) && ( $m = $mk( 'Footer columns' ) ) ) {
		foreach ( ci_footer_default() as [ $h, $links ] ) {
			$top = wp_update_nav_menu_item(
				$m,
				0,
				[
					'menu-item-title'  => $h,
					'menu-item-type'   => 'custom',
					'menu-item-url'    => '#',
					'menu-item-status' => 'publish',
				]
			);
			if ( is_wp_error( $top ) ) {
				continue;
			}
			foreach ( $links as [ $v, $l ] ) {
				ci_menu_add_page_item( $m, $v, $l, '', $top );
			}
		}
		$locs['ci-footer'] = $m;
		$made              = true;
	}
	if ( empty( $locs['ci-elsewhere'] ) && ( $m = $mk( 'Footer: Elsewhere' ) ) ) {
		foreach ( ci_elsewhere_default() as [ $u, $l ] ) {
			wp_update_nav_menu_item(
				$m,
				0,
				[
					'menu-item-title'  => $l,
					'menu-item-type'   => 'custom',
					'menu-item-url'    => $u,
					'menu-item-status' => 'publish',
				]
			);
		}
		$locs['ci-elsewhere'] = $m;
		$made                 = true;
	}
	if ( $made ) {
		set_theme_mod( 'nav_menu_locations', $locs );
	}
}
add_action(
	'admin_init',
	function () {
		if ( current_user_can( 'edit_theme_options' ) ) {
			ci_expo_menu_seed();
			ci_expo_menu_v2();
		}
		if ( ci_flag( 'ci_menus_seeded' ) || ! current_user_can( 'edit_theme_options' ) || ! get_option( 'ci_pages' ) ) {
			return;
		}
		update_option( 'ci_menus_seeded', 1, true );
		ci_menus_seed();
	}
);

/** The Expo's pages, in the Expo menu's order: [ view, label ]. */
const CI_EXPO_MENU = [ [ 'expo', 'Overview' ], [ 'expo-exhibitors', 'Exhibitors' ], [ 'expo-program', 'Program' ], [ 'expo-partners', 'For partners' ], [ 'expo-students', 'For students' ], [ 'expo-my', 'My Expo' ] ];
/** The pages the Expo menu gained in 1.44.0 (ci_expo_menu_v2()). */
const CI_EXPO_MENU_V2 = [ 'expo-program', 'expo-my' ];
/**
 * The Expo menu (1.43.0), made once its pages exist (ci_create_pages(), and the dashboard): a menu named "Expo" in the
 * Illinois Design Expo menu location, unless that location already has one. Done once (option ci_expo_menu_seeded),
 * so a menu someone removed doesn't come back.
 */
function ci_expo_menu_seed() {
	if ( ci_flag( 'ci_expo_menu_seeded' ) ) {
		return;
	}
	$ids = (array) get_option( 'ci_pages', [] );
	foreach ( CI_EXPO_MENU as [ $v ] ) {
		if ( empty( $ids[ $v ] ) || get_post_status( (int) $ids[ $v ] ) !== 'publish' ) {
			return; // not yet: once the pages exist
		}
	}
	update_option( 'ci_expo_menu_seeded', 1, true );
	$locs = get_nav_menu_locations();
	if ( ! empty( $locs['ci-expo'] ) || wp_get_nav_menu_object( 'Expo' ) ) {
		return;
	}
	$m = wp_create_nav_menu( 'Expo' );
	if ( ! $m || is_wp_error( $m ) ) {
		return;
	}
	foreach ( CI_EXPO_MENU as [ $v, $label ] ) {
		ci_menu_add_page_item( (int) $m, $v, $label );
	}
	$locs['ci-expo'] = (int) $m;
	set_theme_mod( 'nav_menu_locations', $locs );
}

/**
 * The Program and My Expo in an Expo menu made before them (1.44.0): once both pages are published, each one that isn't
 * an item of the menu in the Illinois Design Expo menu location yet is added at its end. Done once (option
 * ci_expo_menu_v2), so an item an editor removes doesn't come back. With no menu in the location there's nothing to do
 * (a new site's menu, ci_expo_menu_seed(), has them). Only in the dashboard (admin_init, or ci_create_pages() there).
 */
function ci_expo_menu_v2() {
	if ( ci_flag( 'ci_expo_menu_v2' ) || ! ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) ) {
		return;
	}
	$ids = (array) get_option( 'ci_pages', [] );
	foreach ( CI_EXPO_MENU_V2 as $v ) {
		if ( empty( $ids[ $v ] ) || get_post_status( (int) $ids[ $v ] ) !== 'publish' ) {
			return; // not yet: once the pages exist
		}
	}
	update_option( 'ci_expo_menu_v2', 1, true );
	$locs = get_nav_menu_locations();
	$menu = (int) ( $locs['ci-expo'] ?? 0 );
	if ( ! $menu || ! wp_get_nav_menu_object( $menu ) ) {
		return;
	}
	// an item for the page, or a custom link to its address, is already there
	$items  = (array) wp_get_nav_menu_items( $menu, [ 'post_status' => 'any' ] );
	$have   = array_map( fn( $i ) => 'custom' === $i->type ? '' : (int) $i->object_id, $items );
	$urls   = array_map( fn( $i ) => 'custom' === $i->type ? untrailingslashit( strtok( (string) $i->url, '?#' ) ) : '', $items );
	$labels = array_column( CI_EXPO_MENU, 1, 0 );
	foreach ( CI_EXPO_MENU_V2 as $v ) {
		if ( ! in_array( (int) $ids[ $v ], $have, true ) && ! in_array( untrailingslashit( (string) get_permalink( (int) $ids[ $v ] ) ), $urls, true ) ) {
			ci_menu_add_page_item( $menu, $v, $labels[ $v ] );
		}
	}
}

/**
 * Whether this page may draw the Expo menu feature: a page whose blocks hold it (<!-- wp:ci/section {"s":"expo.menu"} -->),
 * or one with a synced pattern, which might.
 */
function ci_expo_menu_wanted() {
	$post = is_singular() ? get_queried_object() : null;
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	return false !== strpos( (string) $post->post_content, '"s":"expo.menu"' ) || has_block( 'core/block', $post );
}

/** The Expo menu for the Expo menu feature (CI.expoMenu): [ [ url, label, current ] ], or null with no menu. */
function ci_expo_menu_front() {
	$tree = ci_menu_tree( 'ci-expo' );
	if ( ! $tree ) {
		return null;
	}
	$here = trailingslashit( strtok( (string) ( ( is_ssl() ? 'https://' : 'http://' ) . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) ), '?#' ) );
	$cur  = ci_current_view();
	return array_map(
		fn( $n ) => [
			'url'     => $n['url'],
			'label'   => ci_plain( $n['label'] ),
			'current' => ( $n['view'] && $n['view'] === $cur ) || ( $n['url'] && trailingslashit( strtok( $n['url'], '?#' ) ) === $here ),
		],
		$tree
	);
}
