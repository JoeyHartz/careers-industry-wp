<?php
/**
 * Pages built from sections, edited in the block editor.
 *
 *  ci/section     one section of a page (attributes: s = section id, t = its wording, only what was changed;
 *                 l = the Resume guide's example layouts, per example).
 *                 Drawn on the site by site.js, and in the editor by the same code so it looks the same.
 *  ci/guide-step  one step of the resume or portfolio guide, inside that guide's section.
 *
 * The list of sections and the default wording come from inc/site-text.json (built by tools/site-text.js).
 * Pages made before sections existed (one ci/view block) are switched to sections once, keeping any wording that
 * was edited on the old Site Text screen and each page's excerpt as its intro.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CI_STEP_DEFAULT = [
	'n'    => 'New step',
	'h'    => 'A new step',
	'body' => [ '<p>Write this step’s advice here.</p>' ],
	'secs' => [],
];
const CI_EVENT_VIEWS  = [
	'workshops'   => 'Workshops',
	'speakers'    => 'Guest speakers',
	'exhibitions' => 'Exhibitions',
	'reviews'     => 'Portfolio reviews',
	'field-trips' => 'Field trips',
];

/** Sections offered only as features (placed by editors), never part of a page's default sections. */
const CI_FEATURE_ONLY = [ 'expo.when', 'expo.packages', 'expo.register', 'expo.exhibitors', 'expo.status', 'expo.signup', 'expo.attendees', 'expo.menu', 'expo.rep', 'expo.program', 'expo.my', 'expo.pitch', 'expo.panel', 'expo.survey', 'expo.optout' ];

function ci_sections_json() {
	static $j = null;
	if ( $j === null ) {
		$j = (array) json_decode( (string) @file_get_contents( CI_THEME_DIR . 'inc/site-text.json' ), true );
	}
	return $j;
}
/** Section ids in each page's default order: [ view => [ ids ] ]. */
function ci_page_sections() {
	$out = [];
	foreach ( (array) ( ci_sections_json()['sections'] ?? [] ) as [ $id ] ) {
		$p = strstr( $id, '.', true );
		if ( $p !== 'any' && ! in_array( $id, CI_FEATURE_ONLY, true ) ) {
			$out[ $p ][] = $id;
		}
	}
	foreach ( array_keys( CI_EVENT_VIEWS ) as $v ) {
		$out[ $v ] = array_map( fn( $s ) => $v . '.' . $s, [ 'head', 'next', 'expect', 'dates', 'involved' ] );
	}
	return $out;
}
/** Wording key prefixes each section uses. */
function ci_section_keys() {
	static $memo = null; // built once per request
	if ( null !== $memo ) {
		return $memo;
	}
	// a page view asks for these (its snapshot's signature, P19): kept on their own, so the 200 KB site-text.json is read
	// only when it changes, not for its 5 KB of section keys on every view
	$sig = CI_THEME_VERSION . '|' . (int) @filemtime( CI_THEME_DIR . 'inc/site-text.json' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	$c   = get_transient( 'ci_section_keys' );
	if ( is_array( $c ) && ( $c['sig'] ?? '' ) === $sig && is_array( $c['keys'] ?? null ) ) {
		$k = $c['keys'];
	} else {
		$k = (array) ( ci_sections_json()['sectionKeys'] ?? [] );
		set_transient(
			'ci_section_keys',
			[
				'sig'  => $sig,
				'keys' => $k,
			]
		);
	}
	foreach ( CI_EVENT_VIEWS as $v => $name ) {
		$g                  = 'Event pages|' . $name;
		$k[ "$v.head" ]     = [ $g ];
		$k[ "$v.next" ]     = [ $g, 'Event pages|Shared › Next', 'Event pages|Shared › No next', 'Event pages|Shared › Full calendar' ];
		$k[ "$v.expect" ]   = array_values( array_filter( [ $g, 'Event pages|Shared › What to expect', $v === 'reviews' ? 'Event pages|Portfolio reviews ›' : '', $v === 'exhibitions' ? 'Partner with us|Sponsored studios › Example projects=' : '' ] ) );
		$k[ "$v.dates" ]    = [ 'Event pages|Shared › This season', 'Event pages|Shared › See every', 'Event pages|Shared › No more', 'Event pages|Shared › Past' ];
		$k[ "$v.involved" ] = [ $g, 'Event pages|Shared › Get involved' ];
	}
	return $memo = $k;
}

/**
 * The pages' sections (1.27.0): assets/js/sections/<file>.js => the views whose sections it holds, in the order
 * site.js used to hold them (tools/site-text.js reads them in this order). A page loads only the files for the
 * sections it shows (ci_section_files()); the editor loads them all.
 */
const CI_SECTION_FILES = [
	'home'         => [ 'home' ],
	'jobs'         => [ 'jobs' ],
	'credit'       => [ 'credit' ],
	'events'       => [ 'events' ],
	'portfolio'    => [ 'portfolio' ],
	'resume'       => [ 'resume' ],
	'advising'     => [ 'advising' ],
	'pathways'     => [ 'pathways' ],
	'partners'     => [ 'partners' ],
	'contact'      => [ 'contact' ],
	'event-pages'  => [ 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips' ],
	'review-event' => [ 'reviews' ],
	'expo'         => [ 'expo' ],
	'expo-live'    => [ 'expo' ],
	'employers'    => [ 'employers' ],
	'community'    => [ 'community' ],
	'alumni'       => [ 'alumni' ],
];
/**
 * The parts of the Core plugin's site data (cic_site_data()) each section file reads, as site.js shares them (A.SITE,
 * A.OUTCOMES, A.PARTNERS, A.EMPLOYERS, A.COMMUNITY, A.ALUMNI, A.INTERESTS, A.HINTS, A.FOLLOWUP, A.marquee() and the
 * student portfolio grid) or as CI.site: a page's CI.site holds only those of the files it loads (ci_site_keys()); the
 * editor gets all of it. The guides (guides.js, loaded with the resume and portfolio sections) read the email.
 */
const CI_SECTION_SITE = [
	'home'      => [ 'strip' ],
	'pathways'  => [ 'pathways', 'pathwayPick', 'strip' ],
	'employers' => [ 'employers', 'pathways' ],
	'community' => [ 'community' ],
	'alumni'    => [ 'alumni', 'majors' ],
	'contact'   => [ 'interests', 'hints', 'followup', 'email' ],
	'portfolio' => [ 'portfolios', 'email' ],
	'resume'    => [ 'email' ],
	'expo-live' => [ 'majors' ],
];
/** The site data keys these section files read (CI_SECTION_SITE). */
function ci_site_keys( $files ) {
	$out = [];
	foreach ( (array) $files as $f ) {
		$out = array_merge( $out, CI_SECTION_SITE[ $f ] ?? [] );
	}
	return array_values( array_unique( $out ) );
}
/**
 * The views of the sections in $content, and in each synced pattern it places (`wp:block` with a `ref`), read with
 * $read( id ) and followed into patterns inside patterns; each pattern once, so one that holds itself ends.
 */
function ci_section_views_in( $content, callable $read, array &$seen = [] ) {
	$views = preg_match_all( '/<!-- wp:ci\/section \{[^}]*?"s":"([a-z-]+)\./', (string) $content, $m ) ? $m[1] : [];
	if ( preg_match_all( '/<!-- wp:block \{[^}]*?"ref":(\d+)/', (string) $content, $r ) ) {
		foreach ( array_map( 'intval', $r[1] ) as $id ) {
			if ( ! isset( $seen[ $id ] ) ) {
				$seen[ $id ] = true;
				$views       = array_merge( $views, ci_section_views_in( $read( $id ), $read, $seen ) );
			}
		}
	}
	return array_values( array_unique( $views ) );
}
/** The section files this page needs: its own view's, and those of every section in its content and its synced patterns. */
function ci_section_files() {
	$views = [ ci_current_view() ];
	if ( is_singular() ) {
		$read  = fn( $id ) => 'wp_block' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? (string) get_post_field( 'post_content', $id ) : '';
		$views = array_merge( $views, ci_section_views_in( (string) get_post_field( 'post_content', get_queried_object() ), $read ) );
	}
	$out = [];
	foreach ( CI_SECTION_FILES as $file => $vs ) {
		if ( array_intersect( $vs, $views ) ) {
			$out[] = $file;
		}
	}
	// an Event's page with booking (inc/event-page.php) draws its booking area, or a personal link's "not available", with
	// the Review Event section
	if ( ! in_array( 'review-event', $out, true ) && is_singular( 'ci_event' ) && function_exists( 'cic_event_view' ) && cic_event_view( (int) get_queried_object_id() )['booking'] ) {
		$out[] = 'review-event';
	}
	return $out;
}

/* ---------- Blocks ---------- */
add_action(
	'init',
	function () {
		wp_register_script( 'ci-guides', ci_asset( 'assets/js/guides.js' )[0], [], ci_asset( 'assets/js/guides.js' )[1], true ); // the editor shows every section, guides included
		$secs = [];
		foreach ( array_keys( CI_SECTION_FILES ) as $f ) {
			$a = ci_asset( 'assets/js/sections/' . $f . '.js' );
			wp_register_script( 'ci-sec-' . $f, $a[0], [], $a[1], true );
			$secs[] = 'ci-sec-' . $f;
		}
		wp_register_script( 'ci-site-lib', ci_asset( 'assets/js/site.js' )[0], array_merge( [ 'ci-guides' ], $secs ), ci_asset( 'assets/js/site.js' )[1], true );
		wp_add_inline_script( 'ci-site-lib', 'window.CI_EDITOR = true;', 'before' );
		wp_register_script( 'ci-fields', ci_asset( 'assets/js/field-editor.js' )[0], [], ci_asset( 'assets/js/field-editor.js' )[1], true );
		register_block_type(
			'ci/section',
			[
				'api_version'     => 3,
				'title'           => 'Careers & Industry section',
				'category'        => 'careers-industry',
				'editor_script'   => 'ci-editor',
				'attributes'      => [
					's'   => [
						'type'    => 'string',
						'default' => 'any.text',
					],
					't'   => [
						'type'    => 'object',
						'default' => [],
					],
					'l'   => [
						'type'    => 'object',
						'default' => [],
					],
					'h'   => [
						'type'    => 'boolean',
						'default' => false,
					],
					'num' => [
						'type'    => 'string',
						'default' => '',
					],
					// a feature (1.29.0): only the section's live part; its heading and intro are ordinary blocks
					'c'   => [
						'type'    => 'boolean',
						'default' => false,
					],
				],
				'supports'        => [
					'html'            => false,
					'reusable'        => false,
					'className'       => false,
					'customClassName' => false,
				],
				'render_callback' => 'ci_section_mount',
			]
		);
		register_block_type(
			'ci/guide-step',
			[
				'api_version'     => 3,
				'title'           => 'Guide step',
				'category'        => 'careers-industry',
				'editor_script'   => 'ci-editor',
				'parent'          => [ 'ci/section' ],
				'attributes'      => [
					'kind' => [
						'type'    => 'string',
						'default' => 'resume',
					],
					'step' => [
						'type'    => 'object',
						'default' => CI_STEP_DEFAULT,
					],
				],
				'supports'        => [
					'html'            => false,
					'reusable'        => false,
					'className'       => false,
					'customClassName' => false,
				],
				'render_callback' => '__return_empty_string',
			]
		);
	},
	20
);

/**
 * A section on a page built from blocks (1.23.0): an empty, full-width place for site.js to draw it in (in page
 * order, matching CI.blocks). On a page made only of sections the page area draws everything, so this prints nothing.
 */
function ci_section_mount( $attrs ) {
	static $n = -1;
	if ( empty( $GLOBALS['ci_native_render'] ) || 'page' !== get_post_type() ) {
		return '';
	}
	$s = preg_replace( '/[^a-z0-9.\-]/', '', (string) ( $attrs['s'] ?? 'any.text' ) );
	// Only the page's own sections are numbered in step with its wording (CI.blocks, from its content): one inside a
	// synced pattern, or shown from another page (a query loop), is drawn with the original wording and takes no number.
	$own = empty( $GLOBALS['ci_in_synced'] ) && (int) get_the_ID() === (int) get_queried_object_id();
	if ( ! $own ) {
		return '<div class="ci-mount alignfull" data-ci-sec="' . esc_attr( $s ) . '" data-ci-n="-1"><noscript><p class="wrap">This part of the page needs JavaScript.</p></noscript></div>';
	}
	++$n;
	$snap = function_exists( 'ci_snapshot_mount' ) ? ci_snapshot_mount( get_queried_object_id(), $n ) : ''; // stored by an Administrator (snapshot.php)
	return '<div class="ci-mount alignfull" data-ci-sec="' . esc_attr( $s ) . '" data-ci-n="' . (int) $n . '">' . ( '' !== $snap ? $snap : '<noscript><p class="wrap">This part of the page needs JavaScript.</p></noscript>' ) . '</div>';
}

/** Cleaned wording for a section: only known keys, HTML limited to simple tags. */
function ci_clean_t( $t ) {
	$f   = ci_text_fields();
	$out = [];
	foreach ( (array) $t as $k => $v ) {
		if ( ! isset( $f[ $k ] ) ) {
			// a design type added in the layout editor (1.17.0): its example, shaped like the Product Design one
			if ( function_exists( 'ci_pg_added_key' ) && ci_pg_added_key( $k ) && isset( $f['Portfolio guide|Product Design example'] ) && is_array( $v ) ) {
				$c = ci_text_clean( $v, true, $f['Portfolio guide|Product Design example']['d'] );
				if ( is_array( $c ) && isset( $c['stages'] ) ) {
					$out[ $k ] = $c;
				}
			}
			continue;
		}
		if ( $k === 'Text section|Button link' ) {
			$u = esc_url_raw( (string) $v );
			if ( $u !== '' ) {
				$out[ $k ] = $u;
			} continue; }
		$c = ci_text_clean( $v, $f[ $k ]['html'], $f[ $k ]['d'] );
		$c = $f[ $k ]['h'] ? ci_text_unitalic( $c ) : $c;
		if ( $c !== null && gettype( $c ) === gettype( $f[ $k ]['d'] ) ) {
			$out[ $k ] = $c;
		}
	}
	return $out;
}
/** A guide step: the step name and callout labels are shown as plain text; the rest (lead included, since 1.11.4) takes simple HTML. */
function ci_clean_step( $st ) {
	$c = [];
	foreach ( (array) $st as $k => $v ) {
		if ( ! preg_match( '/^[a-z][a-z0-9_]{0,20}$/i', (string) $k ) ) {
			continue;
		}
		$plain = in_array( $k, [ 'n', 'k' ], true ) || ( $k === 'ann' );
		$x     = ci_text_clean( $v, ! $plain, null );
		if ( $x !== null ) {
			$c[ $k ] = $x;
		}
	}
	return $c;
}
/**
 * The Resume guide's example layouts: [ example => [ order, hidden, side, cols, spacing, scale ] ]. Only known section
 * names and presets are kept; anything else is dropped (site.js fills in the rest from the defaults).
 */
const CI_RESUME_SECS = [ 'experience', 'projects', 'publications', 'research', 'awards', 'involvement', 'skills', 'education' ];
function ci_clean_rlayout( $l ) {
	$out = [];
	foreach ( (array) $l as $ex => $v ) {
		if ( ! preg_match( '/^[a-z]{1,12}$/', (string) $ex ) || ! is_array( $v ) ) {
			continue;
		}
		$list = fn( $k ) => array_values( array_unique( array_intersect( array_map( 'strval', (array) ( $v[ $k ] ?? [] ) ), CI_RESUME_SECS ) ) );
		$c    = [
			'order'  => $list( 'order' ),
			'hidden' => $list( 'hidden' ),
			'side'   => $list( 'side' ),
			'cols'   => ( (int) ( $v['cols'] ?? 1 ) ) === 2 ? 2 : 1,
		];
		if ( in_array( $v['spacing'] ?? '', [ 'compact', 'standard', 'roomy' ], true ) ) {
			$c['spacing'] = $v['spacing'];
		}
		if ( in_array( $v['scale'] ?? '', [ 'small', 'standard', 'large' ], true ) ) {
			$c['scale'] = $v['scale'];
		}
		$out[ $ex ] = $c;
	}
	return $out;
}
/** The page's sections, for site.js: [ [ s, t, l?, steps? ] ]. */
function ci_page_blocks( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || 'page' !== $post->post_type || ! has_block( 'ci/section', $post ) ) { // sections belong on pages
		return [];
	}
	// Cleaning every section's wording is the costly part of a page view, so the result is kept with the page and
	// rebuilt only when the page, the theme or its field list changes. Post meta comes with the page's own query.
	$sig = md5( $post->post_modified_gmt . '|' . md5( $post->post_content ) . '|' . CI_THEME_VERSION . '|' . (int) @filemtime( CI_THEME_DIR . 'inc/site-text.json' ) );
	$c   = get_post_meta( $post->ID, '_ci_blocks_cache', true );
	if ( is_array( $c ) && ( $c['sig'] ?? '' ) === $sig && isset( $c['blocks'] ) ) {
		return $c['blocks'];
	}
	$out = ci_page_blocks_build( $post );
	if ( ! is_preview() && ! ( function_exists( 'ci_conv_preview_request' ) && ci_conv_preview_request() ) ) {
		update_post_meta(
			$post->ID,
			'_ci_blocks_cache',
			[
				'sig'    => $sig,
				'blocks' => $out,
			]
		);
	}
	return $out;
}
/** Every section block on the page, in the order they're drawn: top level, and inside groups and columns (1.23.0). */
function ci_section_blocks( $blocks ) {
	$out = [];
	foreach ( $blocks as $b ) {
		if ( ( $b['blockName'] ?? '' ) === 'ci/section' ) {
			$out[] = $b;
		} elseif ( ! empty( $b['innerBlocks'] ) ) {
			$out = array_merge( $out, ci_section_blocks( $b['innerBlocks'] ) );
		}
	}
	return $out;
}
/**
 * Is this page made only of Careers & Industry sections (site.js draws the whole page), or is it built from
 * WordPress blocks, with sections placed among them (WordPress draws it and site.js fills in each section)?
 */
function ci_is_section_page( $post ) {
	static $memo = [];
	$post        = get_post( $post );
	if ( ! $post || 'page' !== $post->post_type || ! has_block( 'ci/section', $post ) ) {
		return false;
	}
	$key = $post->ID . ':' . md5( $post->post_content ); // asked several times a page view; the answer follows the content
	if ( isset( $memo[ $key ] ) ) {
		return $memo[ $key ];
	}
	return $memo[ $key ] = ci_is_section_page_check( $post );
}
function ci_is_section_page_check( $post ) {
	foreach ( ci_parsed_blocks( $post ) as $b ) {
		$name = $b['blockName'] ?? null;
		if ( $name === null && trim( (string) $b['innerHTML'] ) === '' ) {
			continue; // whitespace between blocks
		}
		if ( $name !== 'ci/section' ) {
			return false;
		}
	}
	return true;
}
/** The page's blocks, parsed once per request for the checks a page view makes (P19: not once for each of them). */
function ci_parsed_blocks( $post ) {
	static $memo = [];
	$key         = $post->ID . ':' . md5( $post->post_content );
	if ( ! isset( $memo[ $key ] ) ) {
		$memo[ $key ] = parse_blocks( $post->post_content );
	}
	return $memo[ $key ];
}
function ci_page_blocks_build( $post ) {
	$out = [];
	foreach ( ci_section_blocks( parse_blocks( $post->post_content ) ) as $b ) {
		$s = preg_replace( '/[^a-z0-9.\-]/', '', (string) ( $b['attrs']['s'] ?? 'any.text' ) );
		$x = [
			's' => $s,
			't' => (object) ci_clean_t( $b['attrs']['t'] ?? [] ),
		];
		if ( ! empty( $b['attrs']['h'] ) ) {
			$x['h'] = 1; // drawn without its own heading (its page has one in blocks)
		}
		if ( ! empty( $b['attrs']['num'] ) ) {
			$x['num'] = preg_replace( '/[^0-9.]/', '', (string) $b['attrs']['num'] ); // its number on a converted page (2.3)
		}
		if ( ! empty( $b['attrs']['c'] ) ) {
			$x['c'] = 1; // a feature: only its live part (1.29.0)
		}
		if ( $s === 'resume.guide' && ! empty( $b['attrs']['l'] ) ) {
			$l = ci_clean_rlayout( $b['attrs']['l'] );
			if ( $l ) {
				$x['l'] = $l;
			}
		}
		$steps = [];
		foreach ( (array) $b['innerBlocks'] as $ib ) {
			if ( ( $ib['blockName'] ?? '' ) !== 'ci/guide-step' ) {
				continue;
			}
			$st = is_array( $ib['attrs']['step'] ?? null ) ? $ib['attrs']['step'] : CI_STEP_DEFAULT;
			$c  = ci_clean_step( $st );
			if ( is_array( $c ) ) {
				if ( ! empty( $st['process'] ) ) {
					$c['process'] = true;
				} $steps[] = $c; }
		}
		if ( $steps ) {
			$x['steps'] = $steps;
		}
		$out[] = $x;
	}
	return $out;
}
add_filter(
	'ci_front_data',
	function ( $data ) {
		$data['view']    = ci_current_view();
		$data['version'] = CI_THEME_VERSION;
		// edited messages (Site Content › Header & footer): the pop-ups and status lines site.js shows, and the Site tour's
		// wording (tour.js writes it as text)
		// the saved messages straight from the option (cleaned when saved): no need to load the 150 KB field list on every view
		$msg = array_filter( (array) get_option( CI_TEXT_OPT, [] ), fn( $v, $k ) => ( strpos( (string) $k, 'Messages|' ) === 0 || strpos( (string) $k, 'Site tour|' ) === 0 ) && is_string( $v ), ARRAY_FILTER_USE_BOTH );
		if ( $msg ) {
			$data['text'] = (object) array_merge( (array) ( $data['text'] ?? [] ), $msg );
		}
		if ( is_singular() ) {
			$b = ci_page_blocks( get_queried_object() );
			if ( $b ) {
				$data['blocks'] = $b;
			}
		}
		return $data;
	}
);

/* ---------- Editor ---------- */
add_action(
	'enqueue_block_editor_assets',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$views  = [];
		foreach ( (array) get_option( 'ci_pages', [] ) as $v => $id ) {
			$views[ (int) $id ] = $v;
		}
		$routes = [];
		foreach ( array_keys( ci_page_defs() ) as $v ) {
			$routes[ $v ] = ci_page_url( $v );
		}
		$base = [
			'routes' => $routes,
			'rest'   => esc_url_raw( rest_url( 'ci/v1/' ) ),
			'home'   => home_url( '/' ),
		];
		if ( function_exists( 'cic_site_data' ) ) {
			$base['site'] = cic_site_data();
			if ( function_exists( 'cic_events_for_site' ) ) {
				$base['events'] = function_exists( 'cic_events_for_lists' ) ? cic_events_for_lists() : cic_events_for_site(); // as the site's lists show them
			}
		}
		if ( function_exists( 'cic_expo_front' ) ) {
			$base['expo'] = cic_expo_front(); // the Expo features draw the real Expo in the editor too
		}
		$skip   = [ 'Resume guide|Steps', 'Portfolio guide|Opening steps', 'Portfolio guide|Closing steps' ]; // these are Guide step blocks now
		$fields = [];
		foreach ( ci_text_fields() as $k => $f ) {
			if ( ! ci_text_sitewide( $k ) && ! in_array( $k, $skip, true ) ) {
				$fields[] = [
					'k'    => $k,
					'd'    => $f['d'],
					'm'    => $f['m'],
					'html' => $f['html'],
				];
			}
		}
		$pages = [];
		foreach ( ci_page_defs() as $v => $d ) {
			$pages[ $v ] = $d[0];
		}
		// the portfolio guide's layouts, all of them, when the Portfolio page is open
		$pid = (int) ( $GLOBALS['post']->ID ?? 0 );
		if ( $pid && function_exists( 'ci_gl_front' ) && ( $views[ $pid ] ?? '' ) === 'portfolio' ) {
			$base['pgLayout'] = ci_gl_front( $pid, true );
		}
		if ( function_exists( 'ci_pg_words' ) ) {
			$base['pgWords'] = ci_pg_words();
		}
		// the site's styles, for previews drawn outside the canvas (the resume layout window)
		$css = [];
		foreach ( [ 'assets/css/tokens.css', 'assets/css/fonts.css', 'assets/css/site.css', 'assets/css/guide.css' ] as $rel ) {
			$x     = ci_asset( $rel );
			$css[] = add_query_arg( 'ver', $x[1], $x[0] ); }
		if ( ! ci_has_local_inter() ) {
			array_unshift( $css, 'https://fonts.googleapis.com/css2?family=Inter+Tight:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap' );
		}
		wp_add_inline_script(
			'ci-editor',
			'window.CI_ED = ' . wp_json_encode(
				apply_filters(
					'ci_editor_data',
					[
						'base'        => $base,
						'fields'      => $fields,
						'views'       => (object) $views,
						'pages'       => $pages,
						'css'         => $css,
						'fontCss'     => ci_has_local_inter() ? ci_local_inter_css() : '',
						'guideEditor' => add_query_arg( 'ver', ci_asset( 'assets/js/guide-editor.js' )[1], ci_asset( 'assets/js/guide-editor.js' )[0] ),
						// after a save, the editor takes the page's snapshot (inc/snapshot.php) with this, if the user may store one
						'snapNonce'   => current_user_can( 'unfiltered_html' ) ? wp_create_nonce( 'ci_snapshot' ) : '',
						'snapSkip'    => function_exists( 'ci_snapshot_skip_ids' ) ? ci_snapshot_skip_ids() : [], // account pages: no snapshot
					],
					$pid
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
			) . ';',
			'before'
		);
	}
);
/* The site's styles inside the editor canvas, so sections look as they do on the site. */
add_action(
	'enqueue_block_assets',
	function () {
		if ( ! is_admin() ) {
			return;
		}
		if ( ! ci_has_local_inter() ) {
			wp_enqueue_style( 'ci-inter', 'https://fonts.googleapis.com/css2?family=Inter+Tight:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap', [], null );
		}
		wp_enqueue_style( 'ci-fonts', ci_asset( 'assets/css/fonts.css' )[0], [], ci_asset( 'assets/css/fonts.css' )[1] );
		if ( ci_has_local_inter() ) {
			wp_add_inline_style( 'ci-fonts', ci_local_inter_css() ); // Inter Tight's own files, as on the site
		}
		wp_add_inline_style( 'ci-fonts', ci_tokens_css() );
		wp_enqueue_style( 'ci-site', ci_asset( 'assets/css/site.css' )[0], [ 'ci-fonts' ], ci_asset( 'assets/css/site.css' )[1] );
		wp_enqueue_style( 'ci-guide', ci_asset( 'assets/css/guide.css' )[0], [ 'ci-site' ], ci_asset( 'assets/css/guide.css' )[1] );
		wp_enqueue_style( 'ci-editor-canvas', ci_asset( 'assets/css/editor-canvas.css' )[0], [ 'ci-guide' ], ci_asset( 'assets/css/editor-canvas.css' )[1] );
	}
);
/* Side-panel styles live outside the canvas. */
add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_style( 'ci-editor-panel', ci_asset( 'assets/css/editor-panel.css' )[0], [], ci_asset( 'assets/css/editor-panel.css' )[1] );
		wp_add_inline_style( 'ci-editor-panel', ci_tokens_css() ); // the color and spacing pickers show the design tokens
	}
);

/* ---------- Switching old pages to sections ---------- */
function ci_section_block( $id, $t, $steps = null ) {
	$b = [
		'blockName'    => 'ci/section',
		'attrs'        => [ 's' => $id ] + ( $t ? [ 't' => $t ] : [] ),
		'innerBlocks'  => [],
		'innerHTML'    => '',
		'innerContent' => [],
	];
	if ( $steps !== null ) {
		foreach ( $steps as $st ) {
			$b['innerBlocks'][] = [
				'blockName'    => 'ci/guide-step',
				'attrs'        => [
					'kind' => strstr( $id, '.', true ),
					'step' => $st,
				],
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			];
		}
		$b['innerContent'] = array_fill( 0, count( $b['innerBlocks'] ), null );
	}
	return $b;
}
function ci_view_to_sections( $view, $post ) {
	$secs = ci_page_sections()[ $view ] ?? null;
	if ( ! $secs ) {
		return '';
	}
	$keys   = ci_section_keys();
	$saved  = (array) get_option( CI_TEXT_OPT, [] );
	$f      = ci_text_fields();
	$val    = fn( $k ) => array_key_exists( $k, $saved ) ? $saved[ $k ] : ( $f[ $k ]['d'] ?? null );
	$blocks = [];
	foreach ( $secs as $id ) {
		$t = [];
		foreach ( $saved as $k => $v ) {
			foreach ( (array) ( $keys[ $id ] ?? [] ) as $p ) {
				if ( $p !== '' && $p !== '-' && ( substr( $p, -1 ) === '=' ? $k === substr( $p, 0, -1 ) : strpos( $k, $p ) === 0 ) ) {
								$t[ $k ] = $v;
				}
			}
		}
		if ( substr( $id, -5 ) === '.head' && $post && has_excerpt( $post ) ) {
			// the page excerpt was the intro; keep it if it differs from the built-in one
			foreach ( (array) ( $keys[ $id ] ?? [] ) as $p ) {
				if ( substr( $p, -6 ) === '|Intro' || ( strpos( $p, 'Event pages|' ) === 0 ) ) {
					$ex = ci_plain( $post->post_excerpt );
					if ( substr( $p, -6 ) === '|Intro' && isset( $f[ $p ] ) && $ex !== ci_plain( $f[ $p ]['d'] ) ) {
						$t[ $p ] = $ex;
					}
					if ( strpos( $p, 'Event pages|' ) === 0 && isset( $f[ $p ] ) ) {
						$o = $t[ $p ] ?? $f[ $p ]['d'];
						if ( is_array( $o ) && $ex !== ci_plain( $o['lede'] ?? '' ) ) {
										$o['lede'] = $ex;
										$t[ $p ]   = $o; }
					}
				}
			}
		}
		$steps = null;
		if ( $id === 'resume.guide' ) {
			$steps = $val( 'Resume guide|Steps' );
		}
		if ( $id === 'portfolio.guide' ) {
			$steps = array_merge( (array) $val( 'Portfolio guide|Opening steps' ), [ [ 'process' => true ] ], (array) $val( 'Portfolio guide|Closing steps' ) );
		}
		$blocks[] = ci_section_block( $id, $t, $steps );
	}
	return serialize_blocks( $blocks );
}
/**
 * Guide steps saved without their backslashes (pages created before 1.29.0 weren't slashed on save): "\u003ci\u003e"
 * was stored as "u003ciu003e", which the guides showed as text. Puts the backslashes back in guide step attributes.
 */
function ci_fix_unslashed_steps( $content ) {
	return preg_replace_callback(
		'~<!-- wp:ci/guide-step \{.*?\} /-->~s',
		fn( $m ) => preg_replace( '~(?<!\\\\)u00(3c|3e|26|22|27|2d)~', '\\\\u00$1', $m[0] ),
		(string) $content
	);
}
add_action(
	'init',
	function () {
		if ( get_option( 'ci_steps_slash_v' ) === '1' ) {
			return;
		}
		update_option( 'ci_steps_slash_v', '1', true );
		foreach ( get_posts(
			[
				'post_type'   => 'page',
				'post_status' => 'any',
				'numberposts' => -1,
				's'           => 'wp:ci/guide-step',
			]
		) as $p ) {
			$fixed = ci_fix_unslashed_steps( $p->post_content );
			if ( $fixed === $p->post_content ) {
				continue;
			}
			$had = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
			kses_remove_filters();
			wp_update_post(
				[
					'ID'           => $p->ID,
					'post_content' => wp_slash( $fixed ),
				]
			);
			if ( $had ) {
				kses_init_filters();
			}
		}
	},
	30
);
function ci_migrate_sections() {
	foreach ( (array) get_option( 'ci_pages', [] ) as $view => $id ) {
		$post = get_post( (int) $id );
		if ( ! $post || has_block( 'ci/section', $post ) || ! preg_match( '/^\s*<!--\s*wp:ci\/view\s+\{[^}]*\}\s*\/-->\s*$/', $post->post_content ) ) {
			continue;
		}
		$c = ci_view_to_sections( $view, $post );
		if ( ! $c ) {
			continue;
		}
		$had = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters(); // the wording is cleaned when it's shown; don't let the save re-encode it
		wp_update_post(
			[
				'ID'           => $post->ID,
				'post_content' => wp_slash( $c ),
			]
		);
		if ( $had ) {
			kses_init_filters();
		}
	}
	// Page wording now lives in the pages; only the footer stays in the option.
	$saved = (array) get_option( CI_TEXT_OPT, [] );
	update_option( CI_TEXT_OPT, array_filter( $saved, fn( $k ) => strpos( $k, 'Header & footer|' ) === 0, ARRAY_FILTER_USE_KEY ), true );
}
add_action(
	'init',
	function () {
		if ( get_option( 'ci_sections_v' ) === '1' || ! get_option( 'ci_pages' ) ) {
			return;
		}
		update_option( 'ci_sections_v', '1', true );
		ci_migrate_sections();
	},
	40
);

/*
 * Booking a meeting became its own section (1.39.0): the contact page gets it once, right after the inquiry form.
 * A page made of sections gets the section block; a page built from blocks gets it as the converter writes it (its
 * number, heading and intro as blocks, the booker as a feature), after the block that holds the inquiry form.
 */
function ci_add_meeting_section( $content ) {
	$content = (string) $content;
	if ( strpos( $content, '"s":"contact.meeting"' ) !== false || strpos( $content, '"s":"contact.form"' ) === false ) {
		return $content;
	}
	$blocks = parse_blocks( $content );
	$has    = function ( $b ) use ( &$has ) {
		if ( 'ci/section' === ( $b['blockName'] ?? '' ) && 'contact.form' === ( $b['attrs']['s'] ?? '' ) ) {
			return true;
		}
		foreach ( (array) ( $b['innerBlocks'] ?? [] ) as $ib ) {
			if ( $has( $ib ) ) {
				return true;
			}
		}
		return false;
	};
	$out    = '';
	$n      = 0; // numbered sections so far (the meeting's number follows them on a page built from blocks)
	$add    = '';
	foreach ( $blocks as $b ) {
		$out .= serialize_block( $b );
		if ( 'ci/section' === ( $b['blockName'] ?? '' ) && in_array( $b['attrs']['s'] ?? '', CI_CONV_SN, true ) ) {
			++$n;
		} elseif ( 'ci/section' !== ( $b['blockName'] ?? '' ) && preg_match_all( '/"s":"(' . implode( '|', array_map( fn( $x ) => preg_quote( $x, '/' ), CI_CONV_SN ) ) . ')"/', serialize_block( $b ), $m ) ) {
			$n += count( $m[1] );
		}
		if ( '' === $add && $has( $b ) ) {
			if ( 'ci/section' === ( $b['blockName'] ?? '' ) && empty( $b['attrs']['c'] ) ) {
				$add = '<!-- wp:ci/section {"s":"contact.meeting"} /-->';
			} else {
				$gens = function_exists( 'ci_conv_generators' ) ? ci_conv_generators() : [];
				if ( ! isset( $gens['contact.meeting'] ) || ! function_exists( 'ci_pat_wording' ) ) {
					return $content;
				}
				$add = (string) call_user_func(
					$gens['contact.meeting'],
					ci_pat_wording(),
					(int) ( CI_CONV_PAGE_NUMS['contact'] ?? 9 ) . '.' . ( $n + 1 ),
					null,
					[
						'blockName'    => 'ci/section',
						'attrs'        => [ 's' => 'contact.meeting' ],
						'innerBlocks'  => [],
						'innerHTML'    => '',
						'innerContent' => [],
					]
				);
			}
			$out .= "\n\n" . $add;
		}
	}
	return '' === $add ? $content : $out;
}
add_action(
	'init',
	function () {
		if ( get_option( 'ci_meeting_sec_v' ) === '1' ) {
			return;
		}
		update_option( 'ci_meeting_sec_v', '1', true );
		$pages = (array) get_option( 'ci_pages', [] );
		$id    = (int) ( $pages['contact'] ?? 0 );
		$post  = $id ? get_post( $id ) : null;
		if ( ! $post ) {
			return;
		}
		$c = ci_add_meeting_section( $post->post_content );
		if ( $c === $post->post_content ) {
			return;
		}
		$had = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters(); // the blocks are as the converter writes them; don't let the save re-encode them
		wp_update_post(
			[
				'ID'           => $post->ID,
				'post_content' => wp_slash( $c ),
			]
		);
		if ( $had ) {
			kses_init_filters();
		}
	},
	45
);

/*
 * One intro, one search snippet (1.19.0). A page's visible intro is the "…|Intro" wording of its first section; the
 * excerpt (used for search results, link previews and snapshots) follows it on every save, unless a search snippet
 * is set in the editor's "Search snippet" panel, which then wins. WordPress's own Excerpt panel is hidden on these
 * pages, so there's only one place for each.
 */
const CI_SNIPPET_META = '_ci_snippet';
add_action(
	'init',
	function () {
		register_post_meta(
			'page',
			CI_SNIPPET_META,
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => fn( $v ) => sanitize_textarea_field( (string) $v ),
				'auth_callback'     => fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
			]
		);
	}
);
/** The page's visible intro as plain text, or null when its sections have no intro. */
function ci_page_intro( $post ) {
	$post = get_post( $post );
	if ( ! $post || ! has_block( 'ci/section', $post ) ) {
		return null;
	}
	$fields = ci_text_fields();
	foreach ( parse_blocks( $post->post_content ) as $b ) {
		if ( ( $b['blockName'] ?? '' ) !== 'ci/section' ) {
			continue;
		}
		foreach ( (array) ( ci_section_keys()[ (string) ( $b['attrs']['s'] ?? '' ) ] ?? [] ) as $p ) {
			$k = rtrim( (string) $p, '=' );
			if ( substr( $k, -6 ) === '|Intro' && isset( $fields[ $k ] ) ) {
				$t = (array) ( $b['attrs']['t'] ?? [] );
				$v = is_string( $t[ $k ] ?? null ) ? $t[ $k ] : (string) $fields[ $k ]['d'];
				return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( html_entity_decode( $v, ENT_QUOTES, 'UTF-8' ) ) ) );
			}
		}
		return null; // only the first section is the page's head
	}
	return null;
}
add_action(
	'wp_after_insert_post',
	function ( $post_id, $post ) {
		if ( $post->post_type !== 'page' || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$snippet = trim( (string) get_post_meta( $post_id, CI_SNIPPET_META, true ) );
		$want    = $snippet !== '' ? $snippet : ci_page_intro( $post );
		if ( $want === null || $want === $post->post_excerpt ) {
			return;
		}
		global $wpdb;
		$wpdb->update( $wpdb->posts, [ 'post_excerpt' => $want ], [ 'ID' => $post_id ] ); // no new revision or save hooks for this
		clean_post_cache( $post_id );
	},
	10,
	2
);

/* Careers & Industry sections belong on pages: they aren't offered in the inserter for posts or other types. */
add_filter(
	'allowed_block_types_all',
	function ( $allowed, $ctx ) {
		$type = isset( $ctx->post ) && $ctx->post instanceof WP_Post ? $ctx->post->post_type : '';
		if ( '' === $type || 'page' === $type ) {
			return $allowed;
		}
		if ( true === $allowed ) {
			$allowed = array_keys( WP_Block_Type_Registry::get_instance()->get_all_registered() );
		}
		return is_array( $allowed ) ? array_values( array_diff( $allowed, [ 'ci/section', 'ci/guide-step' ] ) ) : $allowed;
	},
	10,
	2
);

/* Inside a synced pattern (core/block)? Its sections aren't part of the page's own content (see ci_section_mount). */
add_filter(
	'render_block_data',
	function ( $b ) {
		if ( 'core/block' === ( $b['blockName'] ?? '' ) ) {
			$GLOBALS['ci_in_synced'] = (int) ( $GLOBALS['ci_in_synced'] ?? 0 ) + 1;
		}
		return $b;
	}
);
add_filter(
	'render_block_core/block',
	function ( $html ) {
		$GLOBALS['ci_in_synced'] = max( 0, (int) ( $GLOBALS['ci_in_synced'] ?? 0 ) - 1 );
		return $html;
	}
);
