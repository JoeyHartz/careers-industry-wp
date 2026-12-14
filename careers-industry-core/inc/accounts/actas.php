<?php
/**
 * Acting on behalf of users (ADM-6): an Administrator can sign in as another account, for example to submit a job a
 * partner emailed in. A banner shows the whole time, everything done is logged with both names, and "Switch back"
 * returns to the Administrator's own account. It can't be used on other Administrators, and it can't change the
 * person's password, two-step verification, or delete their account.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_ACTAS_HOURS = 4;

/**
 * The Administrator acting right now (user id), or 0. Read from this browser's sign-in session itself, which
 * cic_actas_start() tags and gives a 4-hour life, so it holds exactly as long as the session does.
 */
function cic_acting_admin() {
	$uid   = get_current_user_id();
	$token = $uid ? wp_get_session_token() : '';
	if ( ! $token ) {
		return 0;
	}
	$s     = WP_Session_Tokens::get_instance( $uid )->get( $token );
	$admin = is_array( $s ) ? (int) ( $s['cic_actas'] ?? 0 ) : 0;
	if ( ! $admin || $admin === $uid || ! user_can( $admin, 'manage_options' ) ) {
		return 0;
	}
	return $admin;
}

/** Start acting as $target. Call from an Administrator request. */
function cic_actas_start( $target ) {
	$admin = get_current_user_id();
	$u     = get_userdata( $target );
	if ( ! current_user_can( 'manage_options' ) || ! $u || user_can( $u, 'manage_options' ) || $u->ID === $admin ) {
		return new WP_Error( 'cic_actas', 'You can’t act on behalf of that account.' );
	}
	cic_log( 'acting_start', $u->ID, 'Industry Relations (' . wp_get_current_user()->display_name . ') started acting on their behalf', $admin );
	if ( ! defined( 'CIC_EXT_LOGIN' ) ) {
		define( 'CIC_EXT_LOGIN', true );
	}
	wp_clear_auth_cookie();
	wp_set_current_user( $u->ID );
	// the new session is marked as acting, with the Administrator's id, and lasts 4 hours
	$tag  = function ( $session ) use ( $admin ) {
		$session['cic_actas'] = $admin;
		return $session;
	};
	$life = fn() => CIC_ACTAS_HOURS * HOUR_IN_SECONDS;
	add_filter( 'attach_session_information', $tag, PHP_INT_MAX );
	add_filter( 'auth_cookie_expiration', $life, PHP_INT_MAX );
	wp_set_auth_cookie( $u->ID, false, is_ssl() );
	remove_filter( 'attach_session_information', $tag, PHP_INT_MAX );
	remove_filter( 'auth_cookie_expiration', $life, PHP_INT_MAX );
	return true;
}

/* Switch back: the banner's button (a POST with a nonce). The acting session is ended, not just left. */
add_action(
	'init',
	function () {
		if ( empty( $_POST['cic_switch_back'] ) || ! cic_is_post() ) {
			return;
		}
		check_admin_referer( 'cic_switch_back' );
		$admin  = cic_acting_admin();
		$target = get_current_user_id();
		if ( ! $admin ) {
			wp_safe_redirect( home_url( '/' ) );
			exit; }
		WP_Session_Tokens::get_instance( $target )->destroy( wp_get_session_token() );
		delete_user_meta( $admin, 'cic_actas' ); // kept by versions before the session was tagged
		cic_log( 'acting_end', $target, 'Switched back to ' . get_userdata( $admin )->display_name, $admin );
		wp_clear_auth_cookie();
		wp_set_current_user( $admin );
		wp_set_auth_cookie( $admin, false, is_ssl() );
		wp_safe_redirect( admin_url( 'admin.php?page=cic-accounts&user=' . $target ) );
		exit;
	},
	1
);

/* Banner while acting. */
add_action(
	'wp_footer',
	function () {
		$a = cic_acting_admin();
		if ( ! $a ) {
			return;
		}
		$u  = wp_get_current_user();
		$ad = get_userdata( $a );
		echo '<div class="cic-actas" role="status"><span><b>You’re acting as ' . esc_html( $u->display_name ) . '.</b> Everything you do is recorded under both your names (' . esc_html( $ad->display_name ) . ').</span><form method="post" action="' . esc_url( home_url( '/' ) ) . '">' . wp_nonce_field( 'cic_switch_back', '_wpnonce', false, false ) . '<button class="btn hot" name="cic_switch_back" value="1">Switch back</button></form></div>';
		echo '<style>.cic-actas{position:fixed;left:0;right:0;bottom:0;z-index:99;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:10px 18px;padding:12px 16px calc(12px + env(safe-area-inset-bottom,0px));background:var(--orange,#FF5F05);color:var(--on-bright,#13294B);font:600 15px/1.35 var(--sans,system-ui);box-shadow:0 -6px 20px rgba(0,0,0,.18)}.cic-actas form{margin:0}.cic-actas .btn{background:var(--navy,#13294B);border-color:var(--navy,#13294B);color:#fff}body{padding-bottom:64px}</style>';
	},
	99
);

/* Things nobody can do on someone else's behalf: their sign-in, their account, and what they consent to or make public. */
add_filter(
	'rest_pre_dispatch',
	function ( $res, $server, $req ) {
		if ( ! cic_acting_admin() ) {
			return $res;
		}
		$route = strtolower( (string) $req->get_route() ); // WordPress matches routes without regard to case, so compare that way too
		foreach ( [ '/ci/v1/me/password', '/ci/v1/me/2fa', '/ci/v1/me/delete', '/ci/v1/me/share', '/ci/v1/me/public', '/ci/v1/me/agree', '/ci/v1/directory/terms' ] as $r ) {
			if ( strpos( $route, $r ) === 0 ) {
				return new WP_Error( 'cic_actas', 'That isn’t available while acting on someone’s behalf. Ask them to do it themselves.', [ 'status' => 403 ] );
			}
		}
		return $res;
	},
	10,
	3
);

/* Start from an account's admin page (handled before any output so the sign-in cookie can be set). */
add_action(
	'admin_init',
	function () {
		if ( empty( $_POST['cic_actas_start'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'cic_actas' );
		$r = cic_actas_start( absint( $_POST['cic_actas_start'] ) );
		if ( is_wp_error( $r ) ) {
			wp_die( esc_html( $r->get_error_message() ), 'Careers & Industry', [ 'back_link' => true ] );
		}
		wp_safe_redirect( cic_account_url() );
		exit;
	}
);
function cic_actas_button( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u || user_can( $u, 'manage_options' ) ) {
		return;
	}
	echo '<h2 class="title">Act on their behalf</h2><p class="description">Sign in as ' . esc_html( $u->display_name ) . ' to do something for them, such as submit a job they emailed you. A banner shows the whole time, everything is recorded under both your names, and “Switch back” returns you here. You can’t change their password or two-step verification, or delete their account, this way.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'cic_actas' );
	echo '<button class="button" name="cic_actas_start" value="' . (int) $uid . '">Act as ' . esc_html( $u->display_name ) . '</button></form>';
}
