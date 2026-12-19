<?php
/**
 * Theme setup: assets, fonts, dark-mode boot script, data handed to the site script, plugin check.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( [ 'assets/css/tokens.css', 'assets/css/fonts.css', 'assets/css/editor.css' ] );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', [ 'style', 'script', 'navigation-widgets' ] );
	}
);

/** Inter Tight: self-hosted if you add the files to assets/fonts/ (see README), otherwise Google Fonts. */
/** The @font-face rules for self-hosted Inter Tight (also given to the editor's previews). */
function ci_local_inter_css() {
	$css = '';
	foreach ( [
		''        => 'normal',
		'-Italic' => 'italic',
	] as $suf => $style ) {
		$src = [];
		foreach ( [
			'woff2' => 'woff2',
			'ttf'   => 'truetype',
		] as $ext => $fmt ) {
			if ( file_exists( CI_THEME_DIR . "assets/fonts/InterTight{$suf}-Variable.{$ext}" ) ) {
				$src[] = 'url("' . esc_url( CI_THEME_URI . "assets/fonts/InterTight{$suf}-Variable.{$ext}" ) . '") format("' . $fmt . '")';
			}
		}
		// the files carry weights 400-800 (tools/fonts/build.py), the ones the site used from Google Fonts
		if ( $src ) {
			$css .= '@font-face{font-family:"Inter Tight";src:' . implode( ',', $src ) . ';font-weight:400 800;font-style:' . $style . ';font-display:swap}';
		}
	}
	return $css;
}
/** The design tokens (assets/css/tokens.css), for printing inline: the site, the editor and its canvas all use them. */
function ci_tokens_css() {
	static $css = null;
	if ( $css === null ) {
		$f   = ci_asset( 'assets/css/tokens.css' );
		$css = (string) @file_get_contents( CI_THEME_DIR . preg_replace( '#^' . preg_quote( CI_THEME_URI, '#' ) . '#', '', $f[0] ) );
	}
	return $css;
}
function ci_has_local_inter() {
	return file_exists( CI_THEME_DIR . 'assets/fonts/InterTight-Variable.woff2' ) || file_exists( CI_THEME_DIR . 'assets/fonts/InterTight-Variable.ttf' );
}

/**
 * An asset's address and version. Uses the minified copy (name.min.js / name.min.css, built for each release by
 * tools/build-assets.sh) when it's there, unless SCRIPT_DEBUG is on.
 */
function ci_asset( $rel ) {
	$min = preg_replace( '/\.(js|css)$/', '.min.$1', $rel );
	if ( ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && file_exists( CI_THEME_DIR . $min ) ) {
		$rel = $min;
	}
	return [ CI_THEME_URI . $rel, CI_THEME_VERSION . '.' . ( @filemtime( CI_THEME_DIR . $rel ) ?: 0 ) ];
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! ci_has_local_inter() ) {
			wp_enqueue_style( 'ci-inter', 'https://fonts.googleapis.com/css2?family=Inter+Tight:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap', [], null );
		}
		// after WordPress's global styles, so the theme's own rules win where both style the same thing
		wp_enqueue_style( 'ci-fonts', ci_asset( 'assets/css/fonts.css' )[0], wp_style_is( 'global-styles', 'registered' ) ? [ 'global-styles' ] : [], ci_asset( 'assets/css/fonts.css' )[1] );
		if ( ci_has_local_inter() ) {
			wp_add_inline_style( 'ci-fonts', ci_local_inter_css() );
		}
		wp_add_inline_style( 'ci-fonts', ci_tokens_css() ); // the design tokens, before every stylesheet that uses them
		wp_enqueue_style( 'ci-site', ci_asset( 'assets/css/site.css' )[0], [ 'ci-fonts' ], ci_asset( 'assets/css/site.css' )[1] );
		if ( ci_needs_guides() ) {
			wp_enqueue_style( 'ci-guide', ci_asset( 'assets/css/guide.css' )[0], [ 'ci-site' ], ci_asset( 'assets/css/guide.css' )[1] ); // only where a guide is shown
		}
		wp_enqueue_style( 'ci-wp', ci_asset( 'assets/css/wp.css' )[0], [ 'ci-site' ], ci_asset( 'assets/css/wp.css' )[1] );
		// the portfolio guide draws real QR codes for the addresses set on its QR blocks (1.17.0), so the QR script comes first there
		$qr = ci_current_view() === 'portfolio' && is_singular() && defined( 'CI_GL_META' ) && preg_match( '/"s":"qr"[^}]*"url"/', (string) wp_json_encode( get_post_meta( get_queried_object_id(), CI_GL_META, true ) ) );
		if ( $qr ) {
			wp_register_script(
				'ci-qr',
				ci_asset( 'assets/js/qr.js' )[0],
				[],
				ci_asset( 'assets/js/qr.js' )[1],
				[
					'in_footer' => true,
					'strategy'  => 'defer',
				]
			);
		}
		// the resume and portfolio guides are a quarter of the site script; only pages that show one load them
		$deps = $qr ? [ 'ci-qr' ] : [];
		if ( ci_needs_guides() ) {
			wp_script_add_data( 'ci-guides', 'strategy', 'defer' );
			$deps[] = 'ci-guides'; } // registered with the blocks (inc/sections.php)
		// each page's sections are in a file of their own (1.27.0): only those it shows load, before the site script
		foreach ( ci_section_files() as $f ) {
			wp_script_add_data( 'ci-sec-' . $f, 'strategy', 'defer' );
			$deps[] = 'ci-sec-' . $f;
		}
		// Career Interests (the piece the Pathways page and the account page share): only where ticks are shown
		// and on a Pathway's or Industry's own page, for its "I'm interested" tick
		if ( in_array( 'pathways', ci_section_files(), true ) || ci_current_view() === 'account' || ( function_exists( 'cic_pp_requested' ) && cic_pp_requested()['id'] && cic_pp_requested()['found'] ) ) {
			wp_register_script(
				'ci-interests',
				ci_asset( 'assets/js/interests.js' )[0],
				[],
				ci_asset( 'assets/js/interests.js' )[1],
				[
					'in_footer' => true,
					'strategy'  => 'defer',
				]
			);
			$deps[] = 'ci-interests';
		}
		wp_enqueue_script(
			'ci-site',
			ci_asset( 'assets/js/site.js' )[0],
			$deps,
			ci_asset( 'assets/js/site.js' )[1],
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
		);
		$front = ci_front_data();
		wp_add_inline_script( 'ci-site', 'window.CI = ' . wp_json_encode( $front, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
		// the Site tour (CI.tour): only for an account with a tour (Approved students in phase 1), never signed out or for
		// Administrators; deferred, so it adds nothing to first paint, and its stylesheet is added by the script when it draws.
		// Decided from the data the page gets, so a filter that takes CI.tour off (Coming Soon) takes the script too.
		$tour = ! empty( $front['tour'] );
		if ( $tour ) {
			wp_enqueue_script(
				'ci-tour',
				ci_asset( 'assets/js/tour.js' )[0],
				[ 'ci-site' ],
				ci_asset( 'assets/js/tour.js' )[1],
				[
					'in_footer' => true,
					'strategy'  => 'defer',
				]
			);
		}
		// PostHog analytics (the plugin's Settings › Analytics): only with a Project API key, never for Administrators;
		// the config is the key, the hosts, the Analytics ID and the role, nothing else about the person
		$cfg = function_exists( 'cic_analytics_front_config' ) ? cic_analytics_front_config() : null;
		if ( is_array( $cfg ) ) {
			wp_enqueue_script(
				'ci-analytics',
				ci_asset( 'assets/js/analytics.js' )[0],
				[],
				ci_asset( 'assets/js/analytics.js' )[1],
				[
					'in_footer' => true,
					'strategy'  => 'defer',
				]
			);
			wp_add_inline_script( 'ci-analytics', 'window.CIAnalytics = ' . wp_json_encode( $cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
		}
		wp_enqueue_style( 'ci-account', ci_asset( 'assets/css/account.css' )[0], [ 'ci-wp' ], ci_asset( 'assets/css/account.css' )[1] );
		if ( in_array( ci_current_view(), [ 'account', 'signin', 'join' ], true ) ) {
			wp_enqueue_script(
				'ci-qr',
				ci_asset( 'assets/js/qr.js' )[0],
				[],
				ci_asset( 'assets/js/qr.js' )[1],
				[
					'in_footer' => true,
					'strategy'  => 'defer',
				]
			);
			wp_enqueue_script(
				'ci-account',
				ci_asset( 'assets/js/account.js' )[0],
				$tour ? [ 'ci-site', 'ci-qr', 'ci-tour' ] : [ 'ci-site', 'ci-qr' ], // CI_TOUR before the account page draws Overview
				ci_asset( 'assets/js/account.js' )[1],
				[
					'in_footer' => true,
					'strategy'  => 'defer',
				]
			);
			// Cloudflare Turnstile (bot check) on the sign-in and join pages, once its secret key is in wp-config.php.
			if ( ci_current_view() !== 'account' && function_exists( 'cic_turnstile_ready' ) && cic_turnstile_ready() ) {
				wp_enqueue_script(
					'cf-turnstile',
					'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit',
					[],
					null,
					[
						'in_footer' => true,
						'strategy'  => 'defer',
					]
				);
			}
		}
	}
);

/*
 * WordPress's global styles (theme.json: the design system's presets, block styles and layout) are kept on the
 * front end since 1.22.0, so blocks look the same on the site as in the editor. The classic-theme styles aren't
 * needed by a block theme.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_admin() ) {
			wp_dequeue_style( 'classic-theme-styles' );
		}
	},
	100
);

/* Set light/dark before first paint so there's no flash. */
add_action(
	'wp_head',
	function () {
		echo "<script>(function(){try{var t=JSON.parse(localStorage.getItem('ci-theme'));if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>\n";
		echo '<meta name="theme-color" content="#13294B">' . "\n";
	},
	1
);

/* Preload the display font. */
add_action(
	'wp_head',
	function () {
		echo '<link rel="preload" href="' . esc_url( CI_THEME_URI . 'assets/fonts/Fraunces-Variable.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		if ( ci_has_local_inter() ) {
			echo '<link rel="preload" href="' . esc_url( CI_THEME_URI . 'assets/fonts/InterTight-Variable.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n"; // the text font
		}
		if ( ! ci_has_local_inter() ) {
			echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
		}
	},
	2
);

/**
 * The Site tour's data for the signed-in person (CI.tour): the plugin's cic_site_tour_front() (role, stops, offer) and
 * the address of the tour's stylesheet, or null when signed out, without the plugin, or with no tour for the account.
 * Worked out once per request: the enqueue and ci_front_data() both ask.
 */
function ci_tour_front() {
	static $tour = false;
	if ( false === $tour ) {
		$tour = function_exists( 'cic_site_tour_front' ) && is_user_logged_in() ? cic_site_tour_front( get_current_user_id() ) : null;
		if ( is_array( $tour ) ) {
			$css         = ci_asset( 'assets/css/tour.css' );
			$tour['css'] = add_query_arg( 'ver', $css[1], $css[0] );
		}
	}
	return $tour;
}

/** Everything the site script needs: page URLs, REST base, live data from the Core plugin. */
function ci_front_data() {
	$routes = [];
	$ids    = array_filter( array_map( 'intval', (array) get_option( 'ci_pages', [] ) ) );
	if ( $ids ) {
		_prime_post_caches( array_values( $ids ), false, false ); // every page's link from one query, not one each
	}
	foreach ( array_keys( ci_page_defs() ) as $view ) {
		$routes[ $view ] = ci_page_url( $view );
	}
	$routes['outcomes'] = $routes['pathways'];
	$data               = [
		'routes' => $routes,
		'rest'   => esc_url_raw( rest_url( 'ci/v1/' ) ),
		'home'   => home_url( '/' ),
	];
	// the REST nonce only for someone signed in (Q9): a signed-out visitor's calls need none, so a cached page never
	// carries one that has expired (site.js sends X-WP-Nonce only when there is one)
	if ( is_user_logged_in() ) {
		$data['nonce'] = wp_create_nonce( 'wp_rest' );
	}
	// Quick find's pages: the main navigation menu's links (the built-in list in site.js when no menu is set)
	$tree = ci_menu_tree( 'ci-main' );
	if ( $tree ) {
		$pal  = [ [ 'Home', 'home', home_url( '/' ) ] ];
		$seen = [ trailingslashit( home_url( '/' ) ) => true ];
		$walk = function ( $nodes ) use ( &$walk, &$pal, &$seen ) {
			foreach ( $nodes as $n ) {
				$u = trailingslashit( strtok( $n['url'], '#' ) ?: $n['url'] );
				if ( $n['url'] !== '' && $n['url'] !== '#' && empty( $seen[ $u ] ) ) {
					$seen[ $u ] = true;
					$pal[]      = [ ci_plain( $n['label'] ), $n['view'], $n['url'] ];
				}
				$walk( $n['kids'] );
			}
		};
		$walk( array_merge( ...array_map( fn( $t ) => $t['kids'] ?: [ $t ], $tree ) ) );
		$data['palPages'] = $pal;
	}
	// a Review Event's own page (under Portfolio Reviews): its address and details; an Event's page with its Review Event's
	// booking area: that one Review Event's details only (rev stays '': the page is the Event's, not a Reviews sub-page)
	$data['rev'] = '';
	if ( function_exists( 'cic_rev_front' ) && ( $rev = cic_rev_front() ) ) {
		$data['rev']      = is_singular( 'ci_event' ) ? '' : $rev['slug'];
		$data['revEvent'] = $rev;
	}
	// the Illinois Design Expo's public details (no people but its Exhibitors): any page may show the date feature
	$data['expo'] = function_exists( 'cic_expo_front' ) ? cic_expo_front() : null;
	// the Expo menu (Appearance › Menus, "Illinois Design Expo menu"), drawn by the Expo menu feature: only on a page that holds it
	$data['expoMenu'] = ci_expo_menu_wanted() ? ci_expo_menu_front() : null;
	if ( is_singular() && ! is_front_page() ) {
		$p            = get_queried_object();
		$data['page'] = [
			'title' => ci_plain( get_the_title( $p ) ),
			'lede'  => has_excerpt( $p ) ? ci_plain( get_the_excerpt( $p ) ) : '',
		];
	}
	if ( function_exists( 'cic_site_data' ) ) {
		// only the parts the page's sections read (P2: CI_SECTION_SITE in inc/sections.php); the editor gets all of it
		$data['site']    = (object) array_intersect_key( cic_site_data(), array_flip( ci_site_keys( ci_section_files() ) ) );
		$data['feedRaw'] = cic_jobs_feed_url();
		if ( function_exists( 'cic_adv_opts' ) ) {
			$data['advisingBackup'] = cic_adv_opts()['backup'];
		}
		if ( function_exists( 'cic_acct_front' ) ) {
			$data['acct'] = cic_acct_front();
			$data['me']   = cic_me_front(); }
		$tour = ci_tour_front();
		if ( $tour ) {
			$data['tour'] = $tour;
		}
		$view = ci_current_view();
		// Events are only printed on pages that show them.
		$q = is_singular() ? get_queried_object() : null;
		if ( in_array( $view, [ 'home', 'events', 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips', 'expo', 'alumni' ], true ) || ( $q && has_block( 'ci/section', $q ) && ( '' === $view || ! ci_is_section_page( $q ) ) ) ) { // a page built from blocks may hold any section
			$data['events']   = function_exists( 'cic_events_for_lists' ) ? cic_events_for_lists() : cic_events_for_site(); // a Series once, and the Expo (S4, S11)
			$data['calendar'] = function_exists( 'cic_event_cal_url' ) ? cic_event_cal_url() : ''; // Subscribe, at the end of Fairs & Events (S12)
			if ( function_exists( 'cic_rev_for_site' ) ) {
				$data['revs'] = cic_rev_for_site(); // the Reviews page lists each Review Event date, not the calendar's grouped rows
			}
		}
	} else {
		unset( $data['rest'] );
	}
	return apply_filters( 'ci_front_data', $data );
}

/* Account pages are personal: never cache them. */
add_action(
	'template_redirect',
	function () {
		if ( in_array( ci_current_view(), [ 'account', 'signin', 'join' ], true ) ) {
			nocache_headers();
		} }
);

/* Remind admins to activate the companion plugin. */
add_action(
	'admin_notices',
	function () {
		if ( function_exists( 'cic_site_data' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>Careers &amp; Industry:</strong> activate the <em>Careers &amp; Industry Core</em> plugin to turn on the job board, events, advising scheduler, inquiry form and content collections. Until then, pages show sample content.</p></div>';
	}
);

/*
 * Meta description for search results and link previews: the page's lede (its excerpt), or the site's tagline on the
 * home page. Left to an SEO plugin when one is active, so there's never two.
 */
function ci_meta_description() {
	// a page's Search snippet (inc/snippet.php), set in the editor's Search snippet panel; never its intro or excerpt (1.46.0)
	$snip = is_singular() ? trim( (string) get_post_meta( get_queried_object_id(), '_ci_snippet', true ) ) : '';
	$pp   = function_exists( 'cic_pp_requested' ) ? cic_pp_requested() : [ 'id' => 0 ];
	if ( ! empty( $pp['id'] ) && ! empty( $pp['found'] ) ) { // a Pathway's or Industry's own page: its summary or one-line description (the request's page is the Pathways page, whose snippet is not this page's)
		$ppv = cic_pp_view( (int) $pp['id'] );
		$d   = (string) ( 'industries' === $ppv['kind'] ? $ppv['blurb'] : $ppv['summary'] );
		$d   = '' !== trim( $d ) ? $d : get_bloginfo( 'description' );
	} elseif ( $snip !== '' ) {
		$d = $snip;
	} elseif ( is_singular( 'ci_event' ) && function_exists( 'cic_event_view' ) && ! ( function_exists( 'cic_event_password_shown' ) && cic_event_password_shown( get_queried_object() ) ) ) { // S2: not while its password form shows
		$d = mb_substr( trim( preg_replace( '/\s+/', ' ', (string) cic_event_view( get_queried_object_id() )['desc'] ) ), 0, 155 ); // the Event's own description
	} elseif ( is_singular( 'post' ) && has_excerpt() ) {
		$d = ci_plain( get_the_excerpt() ); // news posts keep their excerpt
	} else {
		$d = get_bloginfo( 'description' );
	}
	$d = trim( preg_replace( '/\s+/', ' ', (string) $d ) );
	if ( '' === $d ) {
		$d = 'Internships, jobs, portfolios, resumes, career advising and events for School of Art & Design students at the University of Illinois Urbana-Champaign.';
	}
	return mb_strlen( $d ) > 160 ? rtrim( mb_substr( $d, 0, 157 ) ) . '…' : $d;
}
add_action(
	'wp_head',
	function () {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return;
		}
		echo '<meta name="description" content="' . esc_attr( ci_meta_description() ) . '">' . "\n";
	},
	1
);

/* Admin bar: keep the sticky header below it. */
add_action(
	'wp_head',
	function () {
		if ( is_admin_bar_showing() ) {
			echo '<style>.admin-bar{--hdr:calc(var(--header-height) + 32px)}.admin-bar .hdr{top:32px}@media (max-width:782px){.admin-bar{--hdr:calc(var(--header-height) + 46px)}.admin-bar .hdr{top:46px}}@media (max-width:600px){.admin-bar{--hdr:var(--header-height)}.admin-bar .hdr{top:0}}</style>' . "\n";
		}
	},
	20
);

/** Plain text from a WordPress title/excerpt: strip tags and decode entities like &#038; and &#8217;. */
/** Whether this page shows the resume or portfolio guide (its own page, or a guide section placed on another page). */
function ci_needs_guides() {
	if ( in_array( ci_current_view(), [ 'resume', 'portfolio' ], true ) ) {
		return true;
	}
	if ( ! is_singular() ) {
		return false;
	}
	$c = (string) get_post_field( 'post_content', get_queried_object_id() );
	// the student portfolio grid draws its covers with the guides' placeholder art (1.28.0)
	return strpos( $c, 'resume.guide' ) !== false || strpos( $c, 'portfolio.guide' ) !== false || strpos( $c, 'portfolio.students' ) !== false;
}

/**
 * A "done once" flag (P20), such as ci_menus_seeded: read from the autoloaded options, so checking it on every admin
 * request costs no query. One an earlier version saved with autoload off is read once more and switched to autoloaded.
 */
function ci_flag( $name ) {
	$all = wp_load_alloptions();
	if ( isset( $all[ $name ] ) ) {
		return $all[ $name ];
	}
	$v = get_option( $name );
	if ( false !== $v ) {
		wp_set_option_autoload( $name, true );
	}
	return $v;
}

function ci_plain( $s ) {
	return html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/* Leaner <head>: no emoji script, editor discovery links, shortlink, embeds of our pages, comment feeds or
	WordPress version (the site has no comments or blog). */
add_action(
	'init',
	function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		add_filter( 'feed_links_show_comments_feed', '__return_false' );
	}
);
