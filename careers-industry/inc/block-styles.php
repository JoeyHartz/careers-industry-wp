<?php
/**
 * The design system in the block editor (1.22.0): named block styles (Styles panel), the blocks stylesheet, motion
 * options on every block (Advanced › Reveal on scroll, Magnetic, No arrow), the "Careers & Industry" pattern
 * category, and small blocks used by the patterns (breadcrumbs).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Block styles: block => [ name => label ]. Their CSS is in assets/css/blocks.css. */
const CI_BLOCK_STYLES = [
	'core/button'    => [
		'solid' => 'Navy',
		'hot'   => 'Orange',
		'light' => 'Light (on navy)',
		'big'   => 'Big',
		'chip'  => 'Chip',
	],
	'core/paragraph' => [
		'eyebrow'    => 'Eyebrow',
		'lede'       => 'Lede',
		'muted'      => 'Muted',
		'small'      => 'Small',
		'big-number' => 'Big number',
	],
	'core/heading'   => [
		'display'    => 'Display',
		'section'    => 'Section',
		'aside'      => 'Aside',
		'card-title' => 'Card title',
		'accent'     => 'Orange accent',
		'outline'    => 'Outline',
		'rising'     => 'Rising headline (moves)',
	],
	'core/group'     => [
		'section'       => 'Section',
		'card'          => 'Card',
		'card-navy'     => 'Navy card',
		'card-orange'   => 'Orange card',
		'card-tint'     => 'Tint card',
		'callout'       => 'Callout',
		'promo'         => 'Promo',
		'navy-panel'    => 'Navy panel',
		'band-navy'     => 'Navy band',
		'paper-2'       => 'Note',
		'tile'          => 'Tile',
		'ruled'         => 'Ruled',
		'shadow-offset' => 'Orange shadow',
		'lift'          => 'Lift on hover',
		'facts'         => 'Figures (a ruled grid)',
		'bar-navy'      => 'Navy bar',
		'stack'         => 'Stack on scroll (moves)',
	],
	'core/columns'   => [
		'split' => 'Split (pinned heading)',
		'path'  => 'Year by year (moves)',
	],
	'core/list'      => [
		'rows'      => 'Rows',
		'pills'     => 'Pills',
		'numbered'  => 'Numbered',
		'steps'     => 'Big numbered steps',
		'checklist' => 'Checklist',
		'timeline'  => 'Timeline (moves)',
		'marquee'   => 'Marquee (moves)',
	],
	'core/separator' => [ 'hair' => 'Hairline' ],
	'core/quote'     => [ 'accent' => 'Big quote' ],
	'core/details'   => [ 'faq' => 'FAQ' ],
	'core/image'     => [
		'framed'        => 'Framed',
		'soft'          => 'Rounded',
		'orange-shadow' => 'Orange shadow',
	],
	'core/cover'     => [
		'rounded'    => 'Rounded',
		'photo-hero' => 'Photo hero',
	],
	'core/gallery'   => [
		'mosaic' => 'Mosaic',
		'strip'  => 'Photo strip',
	],
];

add_action(
	'init',
	function () {
		foreach ( CI_BLOCK_STYLES as $block => $styles ) {
			foreach ( $styles as $name => $label ) {
				register_block_style(
					$block,
					[
						'name'  => $name,
						'label' => $label,
					]
				);
			}
		}
		// core's own button, separator, quote, image and table styles are removed in assets/js/block-options.js (they're registered there)
		register_block_pattern_category( 'careers-industry', [ 'label' => 'Careers & Industry' ] );
		register_block_pattern_category( 'careers-industry-pages', [ 'label' => 'Careers & Industry: whole pages' ] );
	}
);

/* The blocks stylesheet: on the site and in the editor canvas. */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'ci-blocks', ci_asset( 'assets/css/blocks.css' )[0], [ 'ci-site' ], ci_asset( 'assets/css/blocks.css' )[1] );
	}
);
add_action(
	'enqueue_block_assets',
	function () {
		if ( is_admin() ) {
			wp_enqueue_style( 'ci-blocks', ci_asset( 'assets/css/blocks.css' )[0], [ 'ci-site' ], ci_asset( 'assets/css/blocks.css' )[1] );
		}
	},
	20
);
add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_script( 'ci-block-options', ci_asset( 'assets/js/block-options.js' )[0], [ 'wp-dom-ready', 'wp-hooks', 'wp-compose', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-blocks', 'wp-server-side-render', 'wp-data', 'wp-plugins', 'wp-editor' ], ci_asset( 'assets/js/block-options.js' )[1], true );
	}
);

/* ---------- Motion and button options on every block ---------- */
/** The options' attributes as [ type, default ], so every block (including server-rendered ones) accepts them. */
const CI_BLOCK_OPTIONS = [
	'ciReveal'   => [ 'boolean', false ],
	'ciMagnetic' => [ 'boolean', false ],
	'ciNoArrow'  => [ 'boolean', false ],
	'ciShapes'   => [ 'boolean', false ], // 1.32.0: the Expo's floating orb and quarter circle behind a group
	'ciShowTo'   => [ 'string', '' ], // 1.43.0: "Show to" on Group blocks (CI_SHOW_TO); site.js reveals the group
	'ciSec'      => [ 'string', '' ], // 1.43.0: the section a converted group came from; drawn as data-sec (the Site tour finds it)
];
/**
 * A section's id, as data-sec and the ciSec block attribute carry it ("community.ways"): the whole string (D, so no
 * trailing newline). The render_block filter below and convert.php's ci_conv_sec_attr() both check it; this file loads first.
 */
const CI_SEC_ID = '/^[a-z0-9-]+\.[a-z0-9-]+$/D';

/** "Show to" values (page tailoring, not access control): who sees the group. */
const CI_SHOW_TO = [
	''           => 'Everyone',
	'signed-out' => 'Signed out',
	'students'   => 'Students',
	'faculty'    => 'Faculty',
	'alumni'     => 'Alumni',
	'partners'   => 'Partners',
	'exhibitors' => 'Exhibitors',
	'attendees'  => 'Expo Attendees',
	'presenters' => 'Presenters',
];
add_filter(
	'register_block_type_args',
	function ( $args ) {
		$args['attributes'] = (array) ( $args['attributes'] ?? [] );
		foreach ( CI_BLOCK_OPTIONS as $k => [ $t, $d ] ) {
			$args['attributes'][ $k ] = [
				'type'    => $t,
				'default' => $d,
			];
		}
		return $args;
	}
);
/* Applied as the page is drawn, so the saved block markup never changes. */
add_filter(
	'render_block',
	function ( $html, $block ) {
		$a    = (array) ( $block['attrs'] ?? [] );
		$show = ( $block['blockName'] ?? '' ) === 'core/group' && is_string( $a['ciShowTo'] ?? null ) && isset( CI_SHOW_TO[ $a['ciShowTo'] ] ) ? $a['ciShowTo'] : '';
		$sec  = ( $block['blockName'] ?? '' ) === 'core/group' && is_string( $a['ciSec'] ?? null ) && 1 === preg_match( CI_SEC_ID, $a['ciSec'] ) ? $a['ciSec'] : '';
		if ( empty( $a['ciReveal'] ) && empty( $a['ciMagnetic'] ) && empty( $a['ciNoArrow'] ) && empty( $a['ciShapes'] ) && '' === $show && '' === $sec ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		if ( ! $p->next_tag() ) {
			return $html;
		}
		if ( ! empty( $a['ciReveal'] ) ) {
			$p->set_attribute( 'data-reveal', '' );
		}
		if ( ! empty( $a['ciNoArrow'] ) ) {
			$p->add_class( 'ci-no-arrow' );
		}
		if ( ! empty( $a['ciShapes'] ) ) {
			$p->add_class( 'ci-shapes' );
		}
		if ( '' !== $show ) {
			// hidden by blocks.css until site.js decides (only "Signed out" shows meanwhile); the markup stays in the page
			$p->set_attribute( 'data-ci-show', $show );
		}
		if ( '' !== $sec ) {
			$p->set_attribute( 'data-sec', $sec );
		}
		if ( ! empty( $a['ciMagnetic'] ) ) {
			// the link inside a button moves; site.js looks for .magnetic
			if ( ( $block['blockName'] ?? '' ) === 'core/button' && $p->next_tag( [ 'class_name' => 'wp-block-button__link' ] ) ) {
				$p->add_class( 'magnetic' );
			}
		}
		return $p->get_updated_html();
	},
	10,
	2
);

/* ---------- Breadcrumbs (used by the Page heading pattern) ---------- */
add_action(
	'init',
	function () {
		register_block_type(
			'ci/breadcrumbs',
			[
				'api_version'     => 3,
				'title'           => 'Breadcrumbs',
				'description'     => 'Home / (parent page) / this page.',
				'category'        => 'careers-industry',
				'icon'            => 'arrow-right-alt2',
				'supports'        => [
					'html'     => false,
					'reusable' => false,
				],
				'render_callback' => function () {
					$id = get_queried_object_id() ?: get_the_ID();
					if ( ! $id ) {
						return '';
					}
					$out   = '<nav class="crumbs" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a>';
					$title = fn( $p ) => esc_html( wp_strip_all_tags( (string) get_post_field( 'post_title', $p ) ) );
					foreach ( array_reverse( get_post_ancestors( $id ) ) as $pid ) {
						if ( 'publish' !== get_post_status( $pid ) || post_password_required( $pid ) ) {
							continue; // a draft, private or protected parent isn't shown to visitors
						}
						$out .= '<span aria-hidden="true">/</span><a href="' . esc_url( get_permalink( $pid ) ) . '">' . $title( $pid ) . '</a>';
					}
					return $out . '<span aria-hidden="true">/</span><span aria-current="page">' . $title( $id ) . '</span></nav>';
				},
			]
		);
	}
);
