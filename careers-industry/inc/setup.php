<?php
/**
 * Theme setup: assets, fonts, dark-mode boot script, data handed to the site script, plugin check.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( [ 'assets/css/fonts.css', 'assets/css/editor.css' ] );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', [ 'style', 'script', 'navigation-widgets' ] );
} );

/** Inter Tight: self-hosted if you add the files to assets/fonts/ (see README), otherwise Google Fonts. */
function ci_has_local_inter() {
	return file_exists( CI_THEME_DIR . 'assets/fonts/InterTight-Variable.woff2' ) || file_exists( CI_THEME_DIR . 'assets/fonts/InterTight-Variable.ttf' );
}

add_action( 'wp_enqueue_scripts', function () {
	$v  = CI_THEME_VERSION;
	$fv = fn( $rel ) => CI_THEME_VERSION . '.' . ( @filemtime( CI_THEME_DIR . $rel ) ?: 0 );
	if ( ! ci_has_local_inter() ) {
		wp_enqueue_style( 'ci-inter', 'https://fonts.googleapis.com/css2?family=Inter+Tight:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap', [], null );
	}
	wp_enqueue_style( 'ci-fonts', CI_THEME_URI . 'assets/css/fonts.css', [], $fv( 'assets/css/fonts.css' ) );
	if ( ci_has_local_inter() ) {
		$css = '';
		foreach ( [ '' => 'normal', '-Italic' => 'italic' ] as $suf => $style ) {
			$src = [];
			foreach ( [ 'woff2' => 'woff2', 'ttf' => 'truetype' ] as $ext => $fmt ) if ( file_exists( CI_THEME_DIR . "assets/fonts/InterTight{$suf}-Variable.{$ext}" ) ) $src[] = 'url("' . esc_url( CI_THEME_URI . "assets/fonts/InterTight{$suf}-Variable.{$ext}" ) . '") format("' . $fmt . '")';
			if ( $src ) $css .= '@font-face{font-family:"Inter Tight";src:' . implode( ',', $src ) . ';font-weight:100 900;font-style:' . $style . ';font-display:swap}';
		}
		wp_add_inline_style( 'ci-fonts', $css );
	}
	wp_enqueue_style( 'ci-site', CI_THEME_URI . 'assets/css/site.css', [ 'ci-fonts' ], $fv( 'assets/css/site.css' ) );
	wp_enqueue_style( 'ci-wp', CI_THEME_URI . 'assets/css/wp.css', [ 'ci-site' ], $fv( 'assets/css/wp.css' ) );
	wp_enqueue_script( 'ci-site', CI_THEME_URI . 'assets/js/site.js', [], $fv( 'assets/js/site.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
	wp_add_inline_script( 'ci-site', 'window.CI = ' . wp_json_encode( ci_front_data(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	wp_enqueue_style( 'ci-account', CI_THEME_URI . 'assets/css/account.css', [ 'ci-wp' ], $fv( 'assets/css/account.css' ) );
	if ( in_array( ci_current_view(), [ 'account', 'signin', 'join' ], true ) ) {
		wp_enqueue_script( 'ci-qr', CI_THEME_URI . 'assets/js/qr.js', [], $fv( 'assets/js/qr.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_enqueue_script( 'ci-account', CI_THEME_URI . 'assets/js/account.js', [ 'ci-site', 'ci-qr' ], $fv( 'assets/js/account.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
		// Cloudflare Turnstile (bot check) on the sign-in and join pages, once its secret key is in wp-config.php.
		if ( ci_current_view() !== 'account' && function_exists( 'cic_turnstile_ready' ) && cic_turnstile_ready() ) wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', [], null, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}
} );

/* Only our own styles: drop WordPress's global block CSS on the front end (pages are drawn by the theme). */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() ) return;
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
}, 100 );

/* Set light/dark before first paint so there's no flash. */
add_action( 'wp_head', function () {
	echo "<script>(function(){try{var t=JSON.parse(localStorage.getItem('ci-theme'));if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>\n";
	echo '<meta name="theme-color" content="#13294B">' . "\n";
}, 1 );

/* Preload the display font. */
add_action( 'wp_head', function () {
	echo '<link rel="preload" href="' . esc_url( CI_THEME_URI . 'assets/fonts/Fraunces-Variable.ttf' ) . '" as="font" type="font/ttf" crossorigin>' . "\n";
}, 2 );

/** Everything the site script needs: page URLs, REST base, live data from the Core plugin. */
function ci_front_data() {
	$routes = [];
	foreach ( array_keys( ci_page_defs() ) as $view ) $routes[ $view ] = ci_page_url( $view );
	$routes['outcomes'] = $routes['pathways'];
	$data = [
		'routes' => $routes,
		'rest'   => esc_url_raw( rest_url( 'ci/v1/' ) ),
		'nonce'  => wp_create_nonce( 'wp_rest' ),
		'home'   => home_url( '/' ),
	];
	if ( is_singular() && ! is_front_page() ) {
		$p = get_queried_object();
		$data['page'] = [ 'title' => ci_plain( get_the_title( $p ) ), 'lede' => has_excerpt( $p ) ? ci_plain( get_the_excerpt( $p ) ) : '' ];
	}
	if ( function_exists( 'cic_site_data' ) ) {
		$data['site']    = cic_site_data();
		$data['feedRaw'] = cic_jobs_feed_url();
		if ( function_exists( 'cic_adv_opts' ) ) $data['advisingBackup'] = cic_adv_opts()['backup'];
		if ( function_exists( 'cic_acct_front' ) ) { $data['acct'] = cic_acct_front(); $data['me'] = cic_me_front(); }
		$view = ci_current_view();
		// Events are only printed on pages that show them.
		if ( in_array( $view, [ 'home', 'events', 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips', 'expo', 'alumni' ], true ) ) $data['events'] = cic_events_for_site();
	} else {
		unset( $data['rest'] );
	}
	return apply_filters( 'ci_front_data', $data );
}

/* Account pages are personal: never cache them. */
add_action( 'template_redirect', function () { if ( in_array( ci_current_view(), [ 'account', 'signin', 'join' ], true ) ) nocache_headers(); } );

/* Remind admins to activate the companion plugin. */
add_action( 'admin_notices', function () {
	if ( function_exists( 'cic_site_data' ) || ! current_user_can( 'activate_plugins' ) ) return;
	echo '<div class="notice notice-warning"><p><strong>Careers &amp; Industry:</strong> activate the <em>Careers &amp; Industry Core</em> plugin to turn on the job board, events, advising scheduler, inquiry form and content collections. Until then, pages show sample content.</p></div>';
} );

/* Admin bar: keep the sticky header below it. */
add_action( 'wp_head', function () {
	if ( is_admin_bar_showing() ) echo '<style>.admin-bar{--hdr:calc(var(--header-height) + 32px)}.admin-bar .hdr{top:32px}@media (max-width:782px){.admin-bar{--hdr:calc(var(--header-height) + 46px)}.admin-bar .hdr{top:46px}}@media (max-width:600px){.admin-bar{--hdr:var(--header-height)}.admin-bar .hdr{top:0}}</style>' . "\n";
}, 20 );

/** Plain text from a WordPress title/excerpt: strip tags and decode entities like &#038; and &#8217;. */
function ci_plain( $s ) {
	return html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}
