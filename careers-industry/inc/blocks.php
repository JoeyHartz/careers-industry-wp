<?php
/**
 * Theme blocks (category "Careers & Industry"):
 *  - ci/header, ci/footer: site header and footer (server-rendered from inc/chrome.php), in the template parts
 *    parts/header.html and parts/footer.html (see parts.php)
 *  - ci/page: the main area of every template. Pages with a coded view render it; any other page
 *             (e.g. a privacy notice you add later) gets the site's page heading + your content.
 *  - ci/section, ci/guide-step: a page's sections (see sections.php), drawn by assets/js/site.js.
 *  - ci/view: the older one-piece page format, still drawn for pages that haven't been switched to sections.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'block_categories_all',
	function ( $cats ) {
		array_unshift(
			$cats,
			[
				'slug'  => 'careers-industry',
				'title' => 'Careers & Industry',
			]
		);
		return $cats;
	}
);

add_action(
	'init',
	function () {
		if ( is_admin() && ! wp_script_is( 'ci-qr', 'registered' ) ) {
			wp_register_script( 'ci-qr', ci_asset( 'assets/js/qr.js' )[0], [], ci_asset( 'assets/js/qr.js' )[1], true ); // QR blocks in the portfolio guide
		}
		wp_register_script( 'ci-editor', ci_asset( 'assets/js/editor.js' )[0], [ 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-editor', 'wp-plugins', 'ci-site-lib', 'ci-fields' ] + ( is_admin() ? [ 9 => 'ci-qr' ] : [] ), ci_asset( 'assets/js/editor.js' )[1], true );

		register_block_type(
			'ci/header',
			[
				'api_version'     => 3,
				'title'           => 'Site header',
				'category'        => 'careers-industry',
				'editor_script'   => 'ci-editor',
				'supports'        => [
					'html'     => false,
					'inserter' => false,
				],
				'attributes'      => ci_part_attributes( 'ci/header' ),
				'render_callback' => fn( $a ) => ci_render_header( (array) $a ),
			]
		);
		register_block_type(
			'ci/footer',
			[
				'api_version'     => 3,
				'title'           => 'Site footer',
				'category'        => 'careers-industry',
				'editor_script'   => 'ci-editor',
				'supports'        => [
					'html'     => false,
					'inserter' => false,
				],
				'attributes'      => ci_part_attributes( 'ci/footer' ),
				'render_callback' => fn( $a ) => ( empty( $GLOBALS['ci_in_part'] ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? do_blocks( ci_part_footer_markup( [], [], true ) ) : '' ) . ci_render_footer( (array) $a ),
			]
		);
		register_block_type(
			'ci/page',
			[
				'api_version'     => 3,
				'title'           => 'Page content',
				'category'        => 'careers-industry',
				'editor_script'   => 'ci-editor',
				'supports'        => [
					'html'     => false,
					'inserter' => false,
				],
				'render_callback' => 'ci_render_page_area',
			]
		);
		register_block_type(
			'ci/view',
			[
				'api_version'     => 3,
				'title'           => 'Careers & Industry page (old format)',
				'description'     => 'A whole page drawn as one piece. Pages now use sections instead.',
				'category'        => 'careers-industry',
				'editor_script'   => 'ci-editor',
				'attributes'      => [
					'view' => [
						'type'    => 'string',
						'default' => 'home',
					],
				],
				'supports'        => [
					'html'     => false,
					'multiple' => false,
					'reusable' => false,
					'inserter' => false,
				],
				'render_callback' => 'ci_render_view',
			]
		);
	}
);

function ci_render_view( $a ) {
	$view = sanitize_key( $a['view'] ?? 'home' );
	if ( $view === '' ) {
		$view = 'home';
	}
	$GLOBALS['ci_view_rendered'] = $view;
	$title                       = ci_plain( get_the_title() );
	$lede                        = has_excerpt() ? ci_plain( get_the_excerpt() ) : '';
	$fallback                    = '<section class="wrap phead"><h1>' . esc_html( $view === 'home' ? 'Careers & Industry' : $title ) . '</h1>' . ( $lede ? '<p class="lede">' . esc_html( $lede ) . '</p>' : '' ) . '<p>This page needs JavaScript turned on.</p></section>';
	// The page's snapshot (inc/snapshot.php) when there is one: real content before site.js runs, which then redraws it.
	$snap = is_singular() ? ci_snapshot_html( get_queried_object() ) : '';
	if ( '' !== $snap ) {
		return '<main id="view" class="ci-view" data-view="' . esc_attr( $view ) . '" data-snapshot="1" tabindex="-1">' . $snap . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- stored only by users with unfiltered_html, see inc/snapshot.php
	}
	return '<main id="view" class="ci-view" data-view="' . esc_attr( $view ) . '" tabindex="-1"><noscript>' . $fallback . '</noscript></main>';
}

/** Whether these blocks, or any inside them, hold a Heading block set to H1: the page's own main heading. */
function ci_has_h1_block( array $blocks ) {
	foreach ( $blocks as $b ) {
		if ( 'core/heading' === ( $b['blockName'] ?? '' ) && 1 === (int) ( $b['attrs']['level'] ?? 2 ) ) {
			return true;
		}
		if ( ! empty( $b['innerBlocks'] ) && ci_has_h1_block( $b['innerBlocks'] ) ) {
			return true;
		}
	}
	return false;
}

/** Page heading in the site's style, for ordinary pages and archives. */
function ci_phead( $eyebrow, $title, $lede = '' ) {
	return '<section class="wrap phead"><div class="crumbs"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a><span aria-hidden="true">/</span><span>' . esc_html( $title ) . '</span></div>'
		. ( $eyebrow ? '<p class="eyebrow">' . esc_html( $eyebrow ) . '</p>' : '' )
		. '<h1><span class="ovf"><span>' . esc_html( $title ) . '</span></span></h1>' . ( $lede ? '<p class="lede">' . esc_html( $lede ) . '</p>' : '' ) . '</section>';
}

function ci_render_page_area() {
	if ( is_404() ) {
		return '<main id="view" class="ci-generic" tabindex="-1">' . ci_phead( ci_t( 'Not found|Eyebrow', 'Not found' ), ci_t( 'Not found|Heading', 'Page not found' ), ci_t( 'Not found|Text', 'We couldn’t find that page. It may have moved. Try one of these instead.' ) )
			. '<div class="wrap" style="padding-bottom:96px;display:flex;flex-wrap:wrap;gap:10px"><a class="btn hot" href="' . esc_url( ci_page_url( 'jobs' ) ) . '">' . esc_html( ci_t( 'Not found|Button 1', 'Jobs & Internships' ) ) . ' <span class="arr" aria-hidden="true">→</span></a><a class="btn" href="' . esc_url( ci_page_url( 'events' ) ) . '">' . esc_html( ci_t( 'Not found|Button 2', 'Events' ) ) . ' <span class="arr" aria-hidden="true">→</span></a><a class="btn solid" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( ci_t( 'Not found|Button 3', 'Go to the home page' ) ) . '</a></div></main>';
	}
	// A Pathway's or an Industry's own page (before the snapshot and page branches: the request is the Pathways page's)
	if ( function_exists( 'cic_pp_requested' ) && cic_pp_requested()['found'] && cic_pp_requested()['id'] ) {
		return ci_render_pathway_page();
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		// An Event (before the snapshot and page branches: they are for pages, so an Event never shows a stale state)
		if ( $post instanceof WP_Post && 'ci_event' === $post->post_type ) {
			return ci_render_event( $post );
		}
		// one of the site's own pages, made only of its sections: site.js draws the whole page. A page someone made from
		// sections alone has no view to draw, so it's drawn like any page built from blocks, below (1.28.0: it showed
		// the home page's sections before 1.27.0, and nothing after).
		if ( ci_is_section_page( $post ) && ci_current_view() !== '' ) {
			return ci_render_view( [ 'view' => ci_current_view() ] );
		}
		if ( has_block( 'ci/view', $post ) ) { // the account, sign-in and join pages: their app draws the page
			$content = apply_filters( 'the_content', get_post_field( 'post_content', $post ) );
			if ( ! empty( $GLOBALS['ci_view_rendered'] ) ) {
				return $content;
			}
		}
		// A page built from blocks (1.22.0): WordPress draws its content with the theme's layout (content and wide
		// widths, full-width sections). It gets the site's page heading unless it has its own (the Page heading
		// pattern: a Breadcrumbs or Title block), or a Heading block set to H1, such as a photo hero's (1.45.1).
		// (the home page has no page heading: its first section is its hero)
		$own_head = has_block( 'ci/breadcrumbs', $post ) || has_block( 'core/post-title', $post ) || ci_has_h1_block( parse_blocks( $post->post_content ) ) || is_front_page();
		$head     = '';
		if ( ! $own_head ) {
			// the title alone on a page (1.46.0: the excerpt is no longer its intro; a page that wants one uses the Page
			// heading pattern); a news post keeps its excerpt under the title
			$lede    = is_singular( 'post' ) && has_excerpt( $post ) ? ci_plain( get_the_excerpt( $post ) ) : '';
			$eyebrow = is_page() && $post->post_parent ? ci_plain( get_the_title( $post->post_parent ) ) : ( is_singular( 'post' ) ? get_the_date() : '' );
			$head    = ci_phead( $eyebrow, ci_plain( get_the_title( $post ) ), $lede );
		}
		$view                        = function_exists( 'ci_view_for_page' ) ? ci_view_for_page( $post->ID ) : '';
		$GLOBALS['ci_native_render'] = true; // sections among the blocks print a place for site.js to draw them
		$body                        = do_blocks( '<!-- wp:post-content {"layout":{"type":"constrained"}} /-->' );
		$GLOBALS['ci_native_render'] = false;
		return '<main id="view" class="ci-native" data-view="' . esc_attr( $view ) . '" tabindex="-1">' . $head . $body . '</main>';
	}
	// Archives / blog index
	$o = '<main id="view" class="ci-generic" tabindex="-1">' . ci_phead( '', is_home() ? 'News' : wp_strip_all_tags( get_the_archive_title() ) ) . '<div class="wrap ci-prose">';
	if ( have_posts() ) {
		while ( have_posts() ) {
			the_post();
			$o .= '<article class="ci-post"><h2><a href="' . esc_url( get_permalink() ) . '">' . esc_html( ci_plain( get_the_title() ) ) . '</a></h2><p class="small muted">' . esc_html( get_the_date() ) . '</p><p>' . esc_html( get_the_excerpt() ) . '</p></article>'; }
		$o .= '<nav class="ci-pager">' . get_the_posts_pagination() . '</nav>';
	} else {
		$o .= '<p>Nothing here yet.</p>';
	}
	return $o . '</div></main>';
}
