<?php
/**
 * The header and footer as Site Editor template parts (1.24.0): Appearance › Editor › Patterns › Header / Footer.
 *
 *  parts/header.html  the Site header block: its buttons' wording and which buttons show are its settings.
 *                     Its menu panels come from Appearance › Menus (see menus.php).
 *  parts/footer.html  the school band as ordinary blocks (group, paragraph, heading, buttons) you edit in place,
 *                     then the Site footer block: its wording is its settings, its columns come from Appearance › Menus.
 *
 * Wording saved on the old "Header & footer" screen is moved into the parts once (ci_parts_migrate()).
 * The job drawer, Quick find and the toast print from the theme (wp_footer), whatever the parts hold.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The header and footer blocks' wording: attribute => [ the old "Header & footer" key, the original wording ].
 * An empty attribute uses the original wording.
 */
const CI_PART_TEXT = [
	'ci/header' => [
		'find'     => [ 'Header › Quick find button', 'Quick find' ],
		'menu'     => [ 'Header › Menu button', 'Menu' ],
		'close'    => [ 'Header › Close menu button', 'Close' ],
		'signin'   => [ 'Header › Sign in', 'Sign in' ],
		'account'  => [ 'Header › Your account', 'Your account' ],
		'signout'  => [ 'Header › Sign out', 'Sign out' ],
		'palPh'    => [ 'Quick find › Placeholder', 'Search pages, roles, events…' ],
		'palMove'  => [ 'Quick find › Keys: move', '↑ ↓ to move' ],
		'palOpen'  => [ 'Quick find › Keys: open', 'Enter to open' ],
		'palClose' => [ 'Quick find › Keys: close', 'Esc to close' ],
	],
	'ci/footer' => [
		'about'  => [ 'Footer › About line', 'Industry Relations &amp; Careers, School of Art &amp; Design, University of Illinois Urbana-Champaign.' ],
		'elseH'  => [ 'Footer › Elsewhere heading', 'Elsewhere' ],
		'bottom' => [ 'Footer › Bottom line', 'Industry Relations &amp; Careers · School of Art &amp; Design' ],
		'holder' => [ 'Footer › Copyright holder', 'University of Illinois Board of Trustees' ],
	],
];
/** The header and footer blocks' on/off settings: attribute => label. All on by default. */
const CI_PART_TOGGLES = [
	'ci/header' => [
		'showFind'    => 'Quick find button',
		'showTheme'   => 'Light/dark switch',
		'showAccount' => 'Sign in / account button',
	],
	'ci/footer' => [
		'showElse'   => 'Elsewhere links',
		'showPolicy' => 'Privacy notice and terms links',
	],
];
/** The school band's original wording: field => [ the old "Header & footer" key, wording ]. */
const CI_SCHOOL_TEXT = [
	'eyebrow' => [ 'School band › Eyebrow', 'Part of the School of Art &amp; Design' ],
	'heading' => [ 'School band › Heading', 'Programs, resources, and more live on the <i>School of Art &amp; Design website.</i>' ],
	'b1'      => [ 'School band › Button 1', 'Visit art.illinois.edu' ],
	'b1url'   => [ 'School band › Button 1 link', 'https://art.illinois.edu/' ],
	'b2'      => [ 'School band › Button 2', 'About Us' ],
	'b2url'   => [ 'School band › Button 2 link', 'https://art.illinois.edu/about/' ],
];

/** The block attributes for ci/header or ci/footer (registered in blocks.php). */
function ci_part_attributes( $block ) {
	$a = [];
	foreach ( CI_PART_TEXT[ $block ] as $k => $x ) {
		$a[ $k ] = [
			'type'    => 'string',
			'default' => '',
		];
	}
	foreach ( CI_PART_TOGGLES[ $block ] as $k => $x ) {
		$a[ $k ] = [
			'type'    => 'boolean',
			'default' => true,
		];
	}
	return $a;
}
/** A header/footer block's wording: what's set on the block, or the original. */
function ci_part_text( $block, $attrs, $k ) {
	$v = isset( $attrs[ $k ] ) && is_string( $attrs[ $k ] ) ? trim( $attrs[ $k ] ) : '';
	if ( $v === '' && empty( $GLOBALS['ci_in_part'] ) && function_exists( 'ci_t' ) ) {
		// a header or footer block placed straight in a template customized before 1.24: the wording saved then
		return ci_t( 'Header & footer|' . CI_PART_TEXT[ $block ][ $k ][0], CI_PART_TEXT[ $block ][ $k ][1] );
	}
	return $v !== '' ? $v : CI_PART_TEXT[ $block ][ $k ][1];
}
function ci_part_on( $block, $attrs, $k ) {
	return ! isset( $attrs[ $k ] ) || (bool) $attrs[ $k ];
}

/* ---------- The parts' block markup (parts/*.html is this, with the original wording) ---------- */
function ci_block_comment( $name, $attrs = [] ) {
	return '<!-- wp:' . $name . ( $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) : '' ) . ' /-->';
}
/** $attrs: the header block's settings that differ from the defaults. */
function ci_part_header_markup( $attrs = [] ) {
	return ci_block_comment( 'ci/header', $attrs ) . "\n";
}
/**
 * $school: the school band's wording (CI_SCHOOL_TEXT fields); $attrs: the footer block's settings.
 * $band_only: just the school band (for a footer block that sits outside the part).
 */
function ci_part_footer_markup( $school = [], $attrs = [], $band_only = false ) {
	$s = [];
	foreach ( CI_SCHOOL_TEXT as $k => $x ) {
		$s[ $k ] = isset( $school[ $k ] ) && trim( (string) $school[ $k ] ) !== '' ? (string) $school[ $k ] : $x[1];
	}
	$inline = [
		'i'      => [],
		'b'      => [],
		'em'     => [],
		'strong' => [],
		'br'     => [],
	];
	$btn    = function ( $style, $label, $url ) {
		return '<!-- wp:button {"className":"is-style-' . $style . '"} -->' . "\n"
			. '<div class="wp-block-button is-style-' . $style . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '" target="_blank" rel="noreferrer noopener">' . esc_html( $label ) . '</a></div>' . "\n"
			. '<!-- /wp:button -->';
	};
	return '<!-- wp:group {"tagName":"section","className":"wrap school"} -->' . "\n"
		. '<section class="wp-block-group wrap school"><!-- wp:group {"className":"school-in"} -->' . "\n"
		. '<div class="wp-block-group school-in"><!-- wp:group {"className":"school-tx"} -->' . "\n"
		. '<div class="wp-block-group school-tx"><!-- wp:paragraph {"className":"eyebrow"} -->' . "\n"
		. '<p class="eyebrow">' . wp_kses( $s['eyebrow'], $inline ) . '</p>' . "\n"
		. '<!-- /wp:paragraph -->' . "\n\n"
		. '<!-- wp:heading -->' . "\n"
		. '<h2 class="wp-block-heading" id="school-h">' . wp_kses( $s['heading'], $inline ) . '</h2>' . "\n"
		. '<!-- /wp:heading --></div>' . "\n"
		. '<!-- /wp:group -->' . "\n\n"
		. '<!-- wp:buttons {"className":"school-acts"} -->' . "\n"
		. '<div class="wp-block-buttons school-acts">' . $btn( 'hot', wp_specialchars_decode( $s['b1'] ), $s['b1url'] ) . "\n\n" . $btn( 'light', wp_specialchars_decode( $s['b2'] ), $s['b2url'] ) . '</div>' . "\n"
		. '<!-- /wp:buttons --></div>' . "\n"
		. '<!-- /wp:group --></section>' . "\n"
		. '<!-- /wp:group -->' . "\n"
		. ( $band_only ? '' : "\n" . ci_block_comment( 'ci/footer', $attrs ) . "\n" );
}

/* ---------- Once: wording saved on the old "Header & footer" screen moves into the parts ---------- */
function ci_parts_migrate() {
	if ( get_option( 'ci_parts_v' ) ) {
		return;
	}
	$saved  = (array) get_option( CI_TEXT_OPT, [] );
	$pick   = function ( $map ) use ( $saved ) {
		$out = [];
		foreach ( $map as $k => $x ) {
			$key = 'Header & footer|' . $x[0];
			if ( isset( $saved[ $key ] ) && is_string( $saved[ $key ] ) && trim( $saved[ $key ] ) !== '' && $saved[ $key ] !== $x[1] ) {
				$out[ $k ] = $saved[ $key ];
			}
		}
		return $out;
	};
	$head   = $pick( CI_PART_TEXT['ci/header'] );
	$foot   = $pick( CI_PART_TEXT['ci/footer'] );
	$school = $pick( CI_SCHOOL_TEXT );
	$done   = true;
	if ( $head ) {
		$done = ci_parts_save( 'header', 'Header', ci_part_header_markup( $head ) ) && $done;
	}
	if ( $foot || $school ) {
		$done = ci_parts_save( 'footer', 'Footer', ci_part_footer_markup( $school, $foot ) ) && $done;
	}
	if ( $done ) {
		// The moved wording now lives in the parts. It also stays in the option (the old screen no longer shows it), for
		// header and footer blocks placed straight in a template customized before 1.24 (ci_part_text()).
		update_option( 'ci_parts_v', 1, true );
	}
}
/** Save a customized header or footer part (as the Site Editor would). Leaves one you've already customized alone. */
function ci_parts_save( $slug, $title, $content ) {
	$theme = get_stylesheet();
	$have  = get_posts(
		[
			'post_type'      => 'wp_template_part',
			'name'           => $slug,
			'post_status'    => [ 'publish', 'draft' ],
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one lookup, once
			'tax_query'      => [
				[
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => $theme,
				],
			],
		]
	);
	if ( $have ) {
		return true;
	}
	$id = wp_insert_post(
		[
			'post_type'    => 'wp_template_part',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_status'  => 'publish',
			'post_content' => wp_slash( $content ),
		],
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return false;
	}
	wp_set_post_terms( $id, [ $theme ], 'wp_theme' );
	wp_set_post_terms( $id, [ $slug ], 'wp_template_part_area' );
	return true;
}
add_action( 'init', 'ci_parts_migrate', 30 );

/* ---------- The overlays the site script uses, whatever the parts hold ---------- */
add_action(
	'wp_footer',
	function () {
		$a = $GLOBALS['ci_header_attrs'] ?? [];
		$t = fn( $k ) => ci_part_text( 'ci/header', $a, $k );
		echo '<div class="drawer" id="drawer" hidden role="dialog" aria-modal="true" aria-labelledby="dr-title"><div class="scrim" data-action="close-drawer"></div><div class="panel" id="drawer-panel"></div></div>';
		echo '<div class="pal" id="pal" hidden role="dialog" aria-modal="true" aria-label="Quick find"><div class="scrim" data-action="close-pal"></div><div class="box"><div class="in"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><label class="sr" for="pal-q">Search pages, roles and events</label><input id="pal-q" type="text" autocomplete="off" placeholder="' . esc_attr( $t( 'palPh' ) ) . '" role="combobox" aria-label="Quick find" aria-expanded="true" aria-controls="pal-list" aria-autocomplete="list"></div><ul id="pal-list" role="listbox" aria-label="Results"></ul><div class="ft"><span>' . esc_html( $t( 'palMove' ) ) . '</span><span>' . esc_html( $t( 'palOpen' ) ) . '</span><span>' . esc_html( $t( 'palClose' ) ) . '</span></div></div></div>';
		echo '<div class="toast" id="toast" role="status" aria-live="polite"></div>';
	},
	1
);

/* Inside a template part? (a footer block placed straight in a template you customized earlier brings its school band) */
add_filter(
	'render_block_data',
	function ( $b ) {
		if ( ( $b['blockName'] ?? '' ) === 'core/template-part' ) {
			$GLOBALS['ci_in_part'] = (int) ( $GLOBALS['ci_in_part'] ?? 0 ) + 1;
		}
		return $b;
	}
);
add_filter(
	'render_block_core/template-part',
	function ( $html ) {
		$GLOBALS['ci_in_part'] = max( 0, (int) ( $GLOBALS['ci_in_part'] ?? 0 ) - 1 );
		return $html;
	}
);

/* The school band keeps its name for screen readers ("Part of the School of Art & Design" region). */
add_filter(
	'render_block_core/group',
	function ( $html ) {
		if ( strpos( $html, 'school' ) === false || strpos( $html, 'id="school-h"' ) === false ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		if ( $p->next_tag( 'section' ) && $p->has_class( 'school' ) && $p->get_attribute( 'aria-labelledby' ) === null ) {
			$p->set_attribute( 'aria-labelledby', 'school-h' );
		}
		return $p->get_updated_html();
	}
);

/* ---------- Editor: what the header and footer blocks' settings show ---------- */
add_action(
	'enqueue_block_editor_assets',
	function () {
		$d = [
			'menus' => admin_url( 'nav-menus.php' ),
		];
		foreach ( CI_PART_TEXT as $b => $f ) {
			foreach ( $f as $k => $x ) {
				$d['text'][ $b ][] = [ $k, str_replace( [ 'Header › ', 'Footer › ', 'Quick find › ' ], [ '', '', 'Quick find: ' ], $x[0] ), wp_specialchars_decode( $x[1] ) ];
			}
			foreach ( CI_PART_TOGGLES[ $b ] as $k => $l ) {
				$d['toggles'][ $b ][] = [ $k, $l ];
			}
		}
		wp_add_inline_script( 'ci-block-options', 'window.CI_PARTS = ' . wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	},
	11
);
/* In the Site Editor, the header's account button and the footer's legal links look as they do on the site. */
add_action(
	'enqueue_block_assets',
	function () {
		$s = is_admin() && function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $s && $s->base === 'site-editor' ) {
			wp_enqueue_style( 'ci-account', ci_asset( 'assets/css/account.css' )[0], [ 'ci-site' ], ci_asset( 'assets/css/account.css' )[1] );
		}
	},
	21
);
