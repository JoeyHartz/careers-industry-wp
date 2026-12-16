<?php
/**
 * Site-wide hardening: browser security headers, no XML-RPC, no public list of user names, a limit on wrong
 * passwords at wp-login.php, and (on Apache/LiteSpeed hosts) compression and caching rules in .htaccess.
 * The Setup check in Settings › Accounts shows whether the .htaccess rules are in place.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Headers on every page ---------- */
function cic_security_headers() {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' ); // the site can't be framed by another site (clickjacking)
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()' );
	header( 'Cross-Origin-Opener-Policy: same-origin' ); // pages another site opens can't reach back into this one (the site opens no pop-ups)
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
}
add_action( 'send_headers', 'cic_security_headers' );
add_action( 'login_init', 'cic_security_headers' );
add_action( 'admin_init', 'cic_security_headers' );
add_filter(
	'rest_pre_serve_request',
	function ( $served ) {
		cic_security_headers();
		return $served;
	}
);

/* ---------- XML-RPC off (an old door that allows password guessing in bulk; the site doesn't use it) ---------- */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_action(
	'plugins_loaded',
	function () {
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			status_header( 403 );
			header( 'Content-Type: text/plain' );
			exit( 'XML-RPC is turned off on this site.' );
		} },
	1
);
add_filter( 'xmlrpc_methods', fn() => [] );
add_filter(
	'wp_headers',
	function ( $h ) {
		unset( $h['X-Pingback'] );
		return $h;
	}
);
add_filter( 'pings_open', '__return_false', 20 );

/* ---------- Don't publish user names ---------- */
// /wp-json/wp/v2/users lists every author's login slug; only signed-in editors need it (the block editor uses it).
add_filter(
	'rest_endpoints',
	function ( $e ) {
		if ( is_user_logged_in() ) {
			return $e;
		}
		foreach ( array_keys( $e ) as $route ) {
			if ( strpos( $route, '/wp/v2/users' ) === 0 ) {
				unset( $e[ $route ] );
			}
		}
		return $e;
	}
);
// Only people who manage accounts change them through /wp/v2/users: anyone else could set their own email (which the
// site treats as theirs) or password there, around the account page's checks. Reading (such as /wp/v2/users/me) still
// works, and so does a write to your own account that sends nothing but meta or locale (the block editor saves its
// preferences that way); any other field, another account, a sub-route or a delete is refused.
add_filter(
	'rest_request_before_callbacks',
	function ( $res, $handler, $req ) {
		$route = strtolower( (string) $req->get_route() );
		if ( is_wp_error( $res ) || in_array( $req->get_method(), [ 'GET', 'HEAD', 'OPTIONS' ], true ) || strpos( $route, '/wp/v2/users' ) !== 0 || current_user_can( 'list_users' ) ) {
			return $res;
		}
		$uid  = get_current_user_id();
		$own  = $uid && in_array( $route, [ '/wp/v2/users/me', '/wp/v2/users/' . $uid ], true ) && 'DELETE' !== $req->get_method();
		$sent = array_diff( array_keys( (array) $req->get_query_params() + (array) $req->get_body_params() + (array) $req->get_json_params() ), [ '_locale', '_wpnonce', 'context', '_method', '_fields', '_envelope' ] );
		if ( $own && ! array_diff( $sent, [ 'meta', 'locale' ] ) ) {
			return $res;
		}
		return new WP_Error( 'rest_forbidden', 'Change your details from your account page.', [ 'status' => 403 ] );
	},
	10,
	3
);
// ?author=1 and /author/name/ would reveal login names too; the site has no author pages.
add_action(
	'template_redirect',
	function () {
		if ( is_author() || ( isset( $_GET['author'] ) && ! is_admin() ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit; }
	},
	1
);
add_filter( 'wp_sitemaps_add_provider', fn( $p, $name ) => $name === 'users' ? false : $p, 10, 2 );
add_filter(
	'oembed_response_data',
	function ( $d ) {
		unset( $d['author_name'], $d['author_url'] );
		return $d;
	}
);
// A wrong user name and a wrong password get the same message at wp-login.php.
add_filter(
	'login_errors',
	function ( $msg ) {
		global $errors;
		$codes = is_wp_error( $errors ) ? $errors->get_error_codes() : [];
		return array_intersect( $codes, [ 'invalid_username', 'invalid_email', 'incorrect_password' ] ) ? '<strong>Error:</strong> That user name or password is incorrect.' : $msg;
	}
);

/* ---------- Limit wrong passwords at wp-login.php: 10 from one connection in 15 minutes ---------- */
function cic_login_key() {
	return 'cic_lf_' . md5( cic_client_ip() );
}
/**
 * The authenticate filter, after WordPress checks the password (so its answer can't replace this one). The count is
 * read, checked and raised under one lock, so a burst of parallel guesses can't all pass a count still below 10; when
 * the lock can't be had, the try is refused rather than let through.
 */
function cic_login_limit( $user, $username = '', $password = '' ) {
	if ( '' === $password ) {
		return $user; // the form shown, nothing tried
	}
	$k    = cic_login_key();
	$lock = 'lf_' . md5( $k );
	$no   = new WP_Error( 'cic_too_many', '<strong>Error:</strong> Too many wrong passwords from this connection. Wait 15 minutes and try again.' );
	if ( ! cic_lock( $lock, 2 ) ) {
		return $no;
	}
	try {
		$n = (int) get_transient( $k );
		if ( $n >= 10 ) {
			return $no;
		}
		if ( is_wp_error( $user ) ) {
			set_transient( $k, $n + 1, 15 * MINUTE_IN_SECONDS );
		}
		return $user;
	} finally {
		cic_unlock( $lock );
	}
}
add_filter( 'authenticate', 'cic_login_limit', 99, 3 );
// A successful sign-in doesn't clear the count: otherwise anyone with an account could alternate guesses with signing in.

/* ---------- .htaccess: compression, caching and xmlrpc.php blocked (Apache and LiteSpeed) ---------- */
const CIC_HTACCESS_REV = 2; // 2 (2026-12-15): the Setup check line names Settings › Accounts
function cic_htaccess_rules() {
	return [
		'# Written by Careers & Industry Core. Turn off in Settings › Accounts › Setup check.',
		'<IfModule mod_deflate.c>',
		'AddOutputFilterByType DEFLATE text/html text/plain text/css text/xml application/xml application/rss+xml application/javascript text/javascript application/json image/svg+xml',
		'</IfModule>',
		'<IfModule mod_expires.c>',
		'ExpiresActive On',
		'ExpiresByType font/woff2 "access plus 1 year"',
		'ExpiresByType font/ttf "access plus 1 year"',
		'ExpiresByType text/css "access plus 1 month"',
		'ExpiresByType application/javascript "access plus 1 month"',
		'ExpiresByType text/javascript "access plus 1 month"',
		'ExpiresByType image/svg+xml "access plus 1 month"',
		'ExpiresByType image/png "access plus 1 month"',
		'ExpiresByType image/jpeg "access plus 1 month"',
		'ExpiresByType image/webp "access plus 1 month"',
		'ExpiresByType image/avif "access plus 1 month"',
		'</IfModule>',
		'<IfModule mod_authz_core.c>',
		'<Files "xmlrpc.php">',
		'Require all denied',
		'</Files>',
		'</IfModule>',
	];
}
function cic_htaccess_path() {
	return ABSPATH . '.htaccess'; }
function cic_htaccess_ok_server() {
	$s = strtolower( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ?? '' ) ) );
	return strpos( $s, 'apache' ) !== false || strpos( $s, 'litespeed' ) !== false;
}
/** Write (or remove) the block, then check the home page still loads; if it doesn't, take the block back out. */
function cic_htaccess_apply( $on = true ) {
	if ( ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}
	$f = cic_htaccess_path();
	if ( ! cic_htaccess_ok_server() || ! ( file_exists( $f ) ? is_writable( $f ) : is_writable( ABSPATH ) ) ) {
		return false;
	}
	if ( ! insert_with_markers( $f, 'Careers & Industry', $on ? cic_htaccess_rules() : [] ) ) {
		return false; // not written: what is recorded stays as it was, as for a file that isn't writable
	}
	if ( $on ) {
		$r = wp_remote_get(
			home_url( '/' ),
			[
				'timeout'     => 10,
				'sslverify'   => false,
				'redirection' => 3,
			]
		);
		if ( ! is_wp_error( $r ) && (int) wp_remote_retrieve_response_code( $r ) >= 500 ) {
			insert_with_markers( $f, 'Careers & Industry', [] );
			update_option(
				'cic_htaccess',
				[
					'rev'   => CIC_HTACCESS_REV,
					'state' => 'failed',
				],
				false
			);
			return false;
		}
	}
	update_option(
		'cic_htaccess',
		[
			'rev'   => CIC_HTACCESS_REV,
			'state' => $on ? 'on' : 'off',
		],
		false
	);
	return true;
}
// Once per rules revision, the first time an Administrator opens the dashboard after an update.
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = (array) get_option( 'cic_htaccess', [] );
		if ( (int) ( $s['rev'] ?? 0 ) === CIC_HTACCESS_REV ) {
			return;
		}
		if ( ( $s['state'] ?? '' ) === 'off' ) {
			update_option(
				'cic_htaccess',
				[
					'rev'   => CIC_HTACCESS_REV,
					'state' => 'off',
				],
				false
			);
			return; }
		cic_htaccess_apply( true );
	}
);
add_action(
	'admin_post_cic_htaccess',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'cic_htaccess' );
		cic_htaccess_apply( ! empty( $_POST['on'] ) );
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}
);
/** One line for the Setup check. */
function cic_htaccess_status_html() {
	$s     = (array) get_option( 'cic_htaccess', [] );
	$state = $s['state'] ?? '';
	$txt   = [
		'on'     => 'On: pages, scripts and styles are compressed, and fonts and images are cached by browsers.',
		'off'    => 'Off.',
		'failed' => 'Couldn’t be turned on: the server returned an error with them, so they were taken back out.',
	][ $state ]
		?? ( cic_htaccess_ok_server() ? 'Not written yet (the .htaccess file may not be writable).' : 'This server isn’t Apache or LiteSpeed; ask the host to turn on compression.' );
	$btn   = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . wp_nonce_field( 'cic_htaccess', '_wpnonce', true, false )
		. '<input type="hidden" name="action" value="cic_htaccess"><input type="hidden" name="on" value="' . ( $state === 'on' ? '' : '1' ) . '"> <button class="button-link">' . ( $state === 'on' ? 'Turn off' : 'Turn on' ) . '</button></form>';
	return esc_html( $txt ) . ( cic_htaccess_ok_server() ? $btn : '' );
}
