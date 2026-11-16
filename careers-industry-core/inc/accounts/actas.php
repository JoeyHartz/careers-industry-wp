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

const CIC_ACTAS_COOKIE = 'cic_actas';
const CIC_ACTAS_HOURS  = 4;

/** The Administrator acting right now (user id), or 0. Verified against a token stored on the Administrator. */
function cic_acting_admin() {
	$c = sanitize_text_field( wp_unslash( $_COOKIE[ CIC_ACTAS_COOKIE ] ?? '' ) );
	if ( ! preg_match( '/^(\d+)\|([A-Za-z0-9]{40})$/', $c, $m ) ) {
		return 0;
	}
	$s = get_user_meta( (int) $m[1], 'cic_actas', true );
	if ( ! is_array( $s ) || $s['exp'] < time() || ! hash_equals( $s['h'], hash_hmac( 'sha256', $m[2], wp_salt( 'auth' ) ) ) ) {
		return 0;
	}
	if ( ! user_can( (int) $m[1], 'manage_options' ) || (int) $s['target'] !== get_current_user_id() ) {
		return 0;
	}
	return (int) $m[1];
}
function cic_actas_cookie( $v, $ttl ) {
	setcookie(
		CIC_ACTAS_COOKIE,
		$v,
		[
			'expires'  => $v ? time() + $ttl : time() - 3600,
			'path'     => COOKIEPATH ?: '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		]
	); }

/** Start acting as $target. Call from an Administrator request. */
function cic_actas_start( $target ) {
	$admin = get_current_user_id();
	$u     = get_userdata( $target );
	if ( ! current_user_can( 'manage_options' ) || ! $u || user_can( $u, 'manage_options' ) || $u->ID === $admin ) {
		return new WP_Error( 'cic_actas', 'You can’t act on behalf of that account.' );
	}
	$t = wp_generate_password( 40, false );
	update_user_meta(
		$admin,
		'cic_actas',
		[
			'h'      => hash_hmac( 'sha256', $t, wp_salt( 'auth' ) ),
			'target' => $u->ID,
			'exp'    => time() + CIC_ACTAS_HOURS * HOUR_IN_SECONDS,
		]
	);
	cic_log( 'acting_start', $u->ID, 'Industry Relations (' . wp_get_current_user()->display_name . ') started acting on their behalf', $admin );
	cic_actas_cookie( $admin . '|' . $t, CIC_ACTAS_HOURS * HOUR_IN_SECONDS );
	if ( ! defined( 'CIC_EXT_LOGIN' ) ) {
		define( 'CIC_EXT_LOGIN', true );
	}
	wp_clear_auth_cookie();
	wp_set_current_user( $u->ID );
	wp_set_auth_cookie( $u->ID, false, is_ssl() );
	return true;
}

/* Switch back: ?cic_switch_back=1 */
add_action(
	'init',
	function () {
		if ( empty( $_GET['cic_switch_back'] ) ) {
			return;
		}
		$admin  = cic_acting_admin();
		$target = get_current_user_id();
		cic_actas_cookie( '', 0 );
		if ( ! $admin ) {
			wp_safe_redirect( home_url( '/' ) );
			exit; }
		delete_user_meta( $admin, 'cic_actas' );
		cic_log( 'acting_end', $target, 'Switched back to ' . get_userdata( $admin )->display_name, $admin );
		wp_clear_auth_cookie();
		wp_set_current_user( $admin );
		wp_set_auth_cookie( $admin, false, is_ssl() );
		wp_safe_redirect( admin_url( 'admin.php?page=cic-accounts&user=' . $target ) );
		exit;
	},
	1
);
add_action(
	'wp_logout',
	function () {
		$a = cic_acting_admin();
		if ( $a ) {
			delete_user_meta( $a, 'cic_actas' );
		} cic_actas_cookie( '', 0 );
	}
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
		echo '<div class="cic-actas" role="status"><span><b>You’re acting as ' . esc_html( $u->display_name ) . '.</b> Everything you do is recorded under both your names (' . esc_html( $ad->display_name ) . ').</span><a class="btn hot" href="' . esc_url( add_query_arg( 'cic_switch_back', 1, home_url( '/' ) ) ) . '">Switch back</a></div>';
		echo '<style>.cic-actas{position:fixed;left:0;right:0;bottom:0;z-index:99;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:10px 18px;padding:12px 16px calc(12px + env(safe-area-inset-bottom,0px));background:var(--orange,#FF5F05);color:var(--on-bright,#13294B);font:600 15px/1.35 var(--sans,system-ui);box-shadow:0 -6px 20px rgba(0,0,0,.18)}.cic-actas .btn{background:var(--navy,#13294B);border-color:var(--navy,#13294B);color:#fff}body{padding-bottom:64px}</style>';
	},
	99
);

/* Things nobody can do on someone else's behalf. */
add_filter(
	'rest_pre_dispatch',
	function ( $res, $server, $req ) {
		if ( ! cic_acting_admin() ) {
			return $res;
		}
		$route = strtolower( (string) $req->get_route() ); // WordPress matches routes without regard to case, so compare that way too
		foreach ( [ '/ci/v1/me/password', '/ci/v1/me/2fa', '/ci/v1/me/delete', '/ci/v1/me/share', '/ci/v1/directory/terms' ] as $r ) {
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
