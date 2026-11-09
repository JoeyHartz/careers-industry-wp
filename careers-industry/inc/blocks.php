<?php
/**
 * Theme blocks (category "Careers & Industry"):
 *  - ci/header, ci/footer: site header and footer (server-rendered from inc/chrome.php)
 *  - ci/page: the main area of every template. Pages with a coded view render it; any other page
 *             (e.g. a privacy notice you add later) gets the site's page heading + your content.
 *  - ci/view: one coded section of the site (jobs board, guides, pathways, events…), drawn by assets/js/site.js.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function ci_views() {
	$out = [];
	foreach ( ci_page_defs() as $k => $d ) $out[ $k ] = $d[0];
	return $out;
}

add_filter( 'block_categories_all', function ( $cats ) {
	array_unshift( $cats, [ 'slug' => 'careers-industry', 'title' => 'Careers & Industry' ] );
	return $cats;
} );

add_action( 'init', function () {
	wp_register_script( 'ci-editor', CI_THEME_URI . 'assets/js/editor.js', [ 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor' ], CI_THEME_VERSION, true );
	wp_add_inline_script( 'ci-editor', 'window.CI_VIEWS = ' . wp_json_encode( ci_views() ) . ';', 'before' );

	register_block_type( 'ci/header', [ 'api_version' => 3, 'title' => 'Site header', 'category' => 'careers-industry', 'editor_script' => 'ci-editor', 'supports' => [ 'html' => false, 'inserter' => false ], 'render_callback' => fn() => ci_render_header() ] );
	register_block_type( 'ci/footer', [ 'api_version' => 3, 'title' => 'Site footer', 'category' => 'careers-industry', 'editor_script' => 'ci-editor', 'supports' => [ 'html' => false, 'inserter' => false ], 'render_callback' => fn() => ci_render_footer() ] );
	register_block_type( 'ci/page', [ 'api_version' => 3, 'title' => 'Page content', 'category' => 'careers-industry', 'editor_script' => 'ci-editor', 'supports' => [ 'html' => false, 'inserter' => false ], 'render_callback' => 'ci_render_page_area' ] );
	register_block_type( 'ci/view', [
		'api_version'     => 3,
		'title'           => 'Careers & Industry section',
		'description'     => 'A coded section of the site, such as the job board, a guide or the events calendar.',
		'category'        => 'careers-industry',
		'editor_script'   => 'ci-editor',
		'attributes'      => [ 'view' => [ 'type' => 'string', 'default' => 'home' ] ],
		'supports'        => [ 'html' => false, 'multiple' => false, 'reusable' => false ],
		'render_callback' => 'ci_render_view',
	] );
} );

function ci_render_view( $a ) {
	$view = sanitize_key( $a['view'] ?? 'home' );
	if ( $view === '' ) $view = 'home';
	$GLOBALS['ci_view_rendered'] = $view;
	$title = ci_plain( get_the_title() ); $lede = has_excerpt() ? ci_plain( get_the_excerpt() ) : '';
	$fallback = '<section class="wrap phead"><h1>' . esc_html( $view === 'home' ? 'Careers & Industry' : $title ) . '</h1>' . ( $lede ? '<p class="lede">' . esc_html( $lede ) . '</p>' : '' ) . '<p>This page needs JavaScript turned on.</p></section>';
	return '<main id="view" class="ci-view" data-view="' . esc_attr( $view ) . '" tabindex="-1"><noscript>' . $fallback . '</noscript></main>';
}

/** Page heading in the site's style, for ordinary pages and archives. */
function ci_phead( $eyebrow, $title, $lede = '' ) {
	return '<section class="wrap phead"><div class="crumbs"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a><span aria-hidden="true">/</span><span>' . esc_html( $title ) . '</span></div>'
		. ( $eyebrow ? '<p class="eyebrow">' . esc_html( $eyebrow ) . '</p>' : '' )
		. '<h1><span class="ovf"><span>' . esc_html( $title ) . '</span></span></h1>' . ( $lede ? '<p class="lede">' . esc_html( $lede ) . '</p>' : '' ) . '</section>';
}

function ci_render_page_area() {
	if ( is_404() ) {
		return '<main id="view" class="ci-generic" tabindex="-1">' . ci_phead( 'Not found', 'Page not found', 'That page moved or never existed. Try one of these instead.' )
			. '<div class="wrap" style="padding-bottom:96px;display:flex;flex-wrap:wrap;gap:10px"><a class="btn hot" href="' . esc_url( ci_page_url( 'jobs' ) ) . '">Jobs &amp; Internships <span class="arr" aria-hidden="true">→</span></a><a class="btn" href="' . esc_url( ci_page_url( 'events' ) ) . '">Events <span class="arr" aria-hidden="true">→</span></a><a class="btn solid" href="' . esc_url( home_url( '/' ) ) . '">Home</a></div></main>';
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		$content = apply_filters( 'the_content', get_post_field( 'post_content', $post ) );
		if ( ! empty( $GLOBALS['ci_view_rendered'] ) ) return $content;
		$lede = has_excerpt( $post ) ? ci_plain( get_the_excerpt( $post ) ) : '';
		$eyebrow = is_page() && $post->post_parent ? ci_plain( get_the_title( $post->post_parent ) ) : ( is_singular( 'post' ) ? get_the_date() : '' );
		return '<main id="view" class="ci-generic" tabindex="-1">' . ci_phead( $eyebrow, ci_plain( get_the_title( $post ) ), $lede ) . '<div class="wrap ci-prose">' . $content . '</div></main>';
	}
	// Archives / blog index
	$o = '<main id="view" class="ci-generic" tabindex="-1">' . ci_phead( '', is_home() ? 'News' : wp_strip_all_tags( get_the_archive_title() ) ) . '<div class="wrap ci-prose">';
	if ( have_posts() ) {
		while ( have_posts() ) { the_post(); $o .= '<article class="ci-post"><h2><a href="' . esc_url( get_permalink() ) . '">' . esc_html( ci_plain( get_the_title() ) ) . '</a></h2><p class="small muted">' . esc_html( get_the_date() ) . '</p><p>' . esc_html( get_the_excerpt() ) . '</p></article>'; }
		$o .= '<nav class="ci-pager">' . get_the_posts_pagination() . '</nav>';
	} else {
		$o .= '<p>Nothing here yet.</p>';
	}
	return $o . '</div></main>';
}
