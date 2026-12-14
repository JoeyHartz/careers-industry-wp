<?php
/**
 * Admin look: the "Careers & Industry" admin colour scheme, light and dark mode, and the shared admin stylesheet.
 *
 * - The colour scheme (assets/admin-scheme.css, built by tools/admin-scheme/build.sh) colours the sidebar and toolbar
 *   navy on every admin screen. Each Administrator gets it once, the first time they open the dashboard after this
 *   version; they can switch back to another scheme on their profile and it stays switched.
 * - Careers & Industry screens (cic_ui_screen()) get the body class cic-ui, the site's fonts and design tokens, and
 *   assets/admin-ui.css. WordPress's own screens and the block editor keep their own look.
 * - Light or dark mode for those screens is a choice on each person's profile: match the device (the default), light
 *   or dark. It is written onto the page's <html> as data-theme, the attribute the site's tokens read.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_ADMIN_SCHEME = 'careers-industry';

/** Whether a screen is a Careers & Industry screen, which gets the admin design system. Pure, so dev/checks.php tests it. */
function cic_ui_screen( $page, $base, $post_type, $block_editor ) {
	if ( '' !== (string) $page ) {
		return (bool) preg_match( '/^cic?-/', (string) $page ); // the plugin's cic- pages and the theme's ci- tools
	}
	if ( $block_editor || ! in_array( $base, [ 'edit', 'edit-tags', 'term', 'post' ], true ) ) {
		return false;
	}
	// the lists and classic edit screens of the site's own content types; the Pages list sits under Site Content
	return 0 === strpos( (string) $post_type, 'ci_' ) || ( 'page' === $post_type && 'edit' === $base );
}

/** Whether the screen being drawn is a Careers & Industry screen. */
function cic_ui_here() {
	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $s ) {
		return false;
	}
	return cic_ui_screen( (string) ( $GLOBALS['plugin_page'] ?? '' ), (string) $s->base, (string) $s->post_type, $s->is_block_editor() );
}

/** A person's mode for Careers & Industry screens: 'light', 'dark', or '' to match their device. */
function cic_admin_mode( $user_id = 0 ) {
	$m = get_user_meta( $user_id ? $user_id : get_current_user_id(), 'cic_admin_mode', true );
	return in_array( $m, [ 'light', 'dark' ], true ) ? $m : '';
}

add_action(
	'admin_init',
	function () {
		wp_admin_css_color(
			CIC_ADMIN_SCHEME,
			'Careers & Industry',
			add_query_arg( 'cic', CIC_VERSION, CIC_URL . 'assets/admin-scheme.css' ),
			[ '#13294b', '#1a3359', '#ff5f05', '#f8f6f2' ],
			[
				'base'    => '#d5dbe5',
				'focus'   => '#ff8a4c',
				'current' => '#ffffff',
			]
		);
		// once per Administrator: the scheme becomes theirs, and a later switch on their profile is left alone
		$uid = get_current_user_id();
		if ( $uid && current_user_can( 'manage_options' ) && ! get_user_meta( $uid, 'cic_scheme_set', true ) ) {
			update_user_meta( $uid, 'admin_color', CIC_ADMIN_SCHEME );
			update_user_meta( $uid, 'cic_scheme_set', 1 );
		}
	}
);

add_filter(
	'admin_body_class',
	fn( $c ) => cic_ui_here() ? $c . ' cic-ui' : $c
);

// the <html> of a Careers & Industry screen carries the person's mode, so the tokens switch before anything is drawn
add_filter(
	'language_attributes',
	function ( $attrs ) {
		if ( ! is_admin() || ! cic_ui_here() ) {
			return $attrs;
		}
		$mode = cic_admin_mode();
		return $attrs . ' data-cic-ui' . ( $mode ? ' data-theme="' . esc_attr( $mode ) . '"' : '' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function () {
		if ( ! cic_ui_here() ) {
			return;
		}
		$deps = [];
		// the site's fonts and tokens come from the theme; without it the screens keep WordPress's fonts and the
		// stylesheet's own fallback colours
		if ( function_exists( 'ci_asset' ) && function_exists( 'ci_tokens_css' ) ) {
			[ $src, $ver ] = ci_asset( 'assets/css/fonts.css' );
			wp_enqueue_style( 'cic-admin-fonts', $src, [], $ver );
			if ( function_exists( 'ci_local_inter_css' ) ) {
				wp_add_inline_style( 'cic-admin-fonts', ci_local_inter_css() );
			}
			wp_add_inline_style( 'cic-admin-fonts', ci_tokens_css() );
			$deps[] = 'cic-admin-fonts';
		}
		wp_enqueue_style( 'cic-admin-ui', CIC_URL . 'assets/admin-ui.css', $deps, CIC_VERSION );
	},
	5 // before each screen's own stylesheet (admin.css, relationships.css), which builds on it
);

/* The mode, on the profile screen next to WordPress's own colour schemes */
add_action(
	'personal_options',
	function ( $user ) {
		if ( ! user_can( $user, 'manage_options' ) ) {
			return;
		}
		$mode = cic_admin_mode( $user->ID );
		echo '<tr class="cic-admin-mode"><th scope="row">Light or dark</th><td><fieldset><legend class="screen-reader-text">Light or dark</legend>';
		foreach ( [
			''      => 'Match my device',
			'light' => 'Light',
			'dark'  => 'Dark',
		] as $k => $label ) {
			echo '<label><input type="radio" name="cic_admin_mode" value="' . esc_attr( $k ) . '"' . checked( $mode, $k, false ) . '> ' . esc_html( $label ) . '</label><br>';
		}
		echo '<p class="description">For the Careers &amp; Industry pages of the dashboard. WordPress’s own pages stay light.</p></fieldset></td></tr>';
	}
);
$cic_save_mode = function ( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['cic_admin_mode'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress checked the profile form's nonce before this action
		return;
	}
	$m = sanitize_key( wp_unslash( $_POST['cic_admin_mode'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( in_array( $m, [ 'light', 'dark' ], true ) ) {
		update_user_meta( $user_id, 'cic_admin_mode', $m );
	} else {
		delete_user_meta( $user_id, 'cic_admin_mode' );
	}
};
add_action( 'personal_options_update', $cic_save_mode );
add_action( 'edit_user_profile_update', $cic_save_mode );
