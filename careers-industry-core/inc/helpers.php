<?php
/**
 * Shared helpers: HTTP, time zone, signed links, small admin UI pieces.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The site's display time zone for events and advising (Central by default, independent of the WP site zone). */
function cic_tz( $name = '' ) {
	static $cache = [];
	$name         = $name ?: 'America/Chicago';
	if ( isset( $cache[ $name ] ) ) {
		return $cache[ $name ];
	}
	try {
		$tz = new DateTimeZone( $name );
	} catch ( Exception $e ) {
		$tz = new DateTimeZone( 'America/Chicago' ); }
	return $cache[ $name ] = $tz;
}

/** GET a remote URL with sane defaults. */
function cic_http_get( $url, $accept = '*/*', $timeout = 15 ) {
	return wp_safe_remote_get(
		$url,
		[ // refuses local and private addresses
			'timeout'             => $timeout,
			'redirection'         => 5,
			'user-agent'          => 'Mozilla/5.0 (compatible; CareersIndustry/' . CIC_VERSION . '; +' . home_url( '/' ) . ')',
			'headers'             => [ 'Accept' => $accept ],
			'limit_response_size' => 8 * 1024 * 1024, // a runaway feed can't exhaust memory while it's parsed
		]
	);
}

/**
 * A feed's last good copy, saved as [ key, time, data ]: its data while it is the copy of this feed's address ($key)
 * and no more than $max seconds old, otherwise null (past that the feed counts as failed, not as healthy).
 */
function cic_feed_copy( $saved, $key, $max, $now ) {
	if ( ! is_array( $saved ) || ! isset( $saved['key'], $saved['time'] ) || ! is_array( $saved['data'] ?? null ) || $saved['key'] !== $key ) {
		return null;
	}
	return $now - (int) $saved['time'] <= $max ? $saved['data'] : null;
}

/** HMAC-signed token for single-purpose links (advising confirm/decline/cancel). */
function cic_sign( $data ) {
	return hash_hmac( 'sha256', $data, wp_salt( 'auth' ) . '|cic' );
}
function cic_verify( $data, $sig ) {
	return is_string( $sig ) && hash_equals( cic_sign( $data ), $sig );
}

/**
 * Never stored, by a browser or a proxy: for a page or redirect that carries a personal link (a token, a signed survey
 * or Reviewer link). WordPress's no-cache headers, then an explicit Cache-Control with no-store and private, because
 * older WordPress (6.6 among the versions supported) sends those two only to signed-in people, and these links are
 * opened signed out. The same header on every WordPress version.
 */
function cic_no_store() {
	nocache_headers();
	if ( ! headers_sent() ) {
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private' );
	}
}

/** Status line used on every feed settings page. */
function cic_status_line( $ok, $text ) {
	// the colour is the class's, from assets/admin-ui.css, so it follows light and dark mode
	return '<span class="' . ( $ok ? 'cic-is-ok' : 'cic-is-bad' ) . '">' . ( $ok ? '✓' : '✕' ) . ' ' . esc_html( $text ) . '</span>';
}

/**
 * The visitor's address, for per-connection limits. REMOTE_ADDR: a forwarded header is never trusted on its own.
 * A site behind a proxy or CDN sets the real address with the cic_client_ip filter (see the plugin's README).
 */
function cic_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip = (string) apply_filters( 'cic_client_ip', $ip );
	return $ip !== '' ? $ip : 'x';
}

/** The transient that counts a rate-limit bucket's tries: one account's when $uid is given, else this visitor's address's. */
function cic_rate_key( $bucket, $uid = 0 ) {
	return 'cic_rl_' . $bucket . '_' . ( $uid ? 'u' . (int) $uid : md5( cic_client_ip() ) );
}

/**
 * A short-lived rate limit, per account when $uid is given, else per connection. Returns false when the limit is hit.
 * Counted under a lock, so parallel requests can't all read the same count.
 */
function cic_rate_ok( $bucket, $limit, $window, $uid = 0 ) {
	$key  = cic_rate_key( $bucket, $uid );
	$lock = 'rl_' . md5( $key );
	if ( ! cic_lock( $lock, 2 ) ) {
		return false;
	}
	try {
		$n = (int) get_transient( $key );
		if ( $n >= $limit ) {
			return false;
		}
		set_transient( $key, $n + 1, $window );
		return true;
	} finally {
		cic_unlock( $lock );
	}
}

/**
 * Caps on email that a public form sends to an address the visitor typed (a confirmation, a request receipt), so the
 * forms can't be used to flood someone's inbox: $per emails a day to one address and $site a day across the site.
 * Counts only when it returns true.
 */
function cic_send_cap( $email, $bucket, $per = 3, $site = 150 ) {
	$day = wp_date( 'Ymd' );
	$k1  = 'cic_sc_' . $bucket . '_' . md5( strtolower( trim( (string) $email ) ) . $day );
	$k2  = 'cic_sc_' . $bucket . '_all_' . $day;
	$n1  = (int) get_transient( $k1 );
	$n2  = (int) get_transient( $k2 );
	if ( $n1 >= $per || $n2 >= $site ) {
		return false;
	}
	set_transient( $k1, $n1 + 1, DAY_IN_SECONDS );
	set_transient( $k2, $n2 + 1, DAY_IN_SECONDS );
	return true;
}

/** Plain email wrapper that respects the site's From settings and sends HTML. */
function cic_mail( $to, $subject, $html, $args = [] ) {
	$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
	$from    = get_option( 'cic_mail_from', [] );
	if ( ! empty( $from['email'] ) && is_email( $from['email'] ) ) {
		$headers[] = 'From: ' . ( $from['name'] ?: 'Careers & Industry' ) . ' <' . $from['email'] . '>';
	}
	if ( ! empty( $args['reply_to'] ) && is_email( $args['reply_to'] ) ) {
		$headers[] = 'Reply-To: ' . $args['reply_to'];
	}
	if ( ! empty( $args['unsubscribe'] ) ) {
		$headers = array_merge( $headers, cic_mail_unsub_headers( (string) $args['unsubscribe'] ) ); // one-click unsubscribe for promotional mail
	}
	// Send as the From address itself (envelope sender too), so mail clients don't show "on behalf of".
	$from_email = ! empty( $from['email'] ) && is_email( $from['email'] ) ? $from['email'] : '';
	if ( ! empty( $args['from'] ) && is_email( $args['from']['email'] ?? '' ) ) {
		$headers    = array_values( array_filter( $headers, fn( $h ) => stripos( $h, 'From:' ) !== 0 ) );
		$headers[]  = 'From: ' . ( $args['from']['name'] ?: 'Careers & Industry' ) . ' <' . $args['from']['email'] . '>';
		$from_email = $args['from']['email'];
	}
	$sender = function ( $phpmailer ) use ( $from_email ) {
		if ( $from_email ) {
			$phpmailer->Sender = $from_email;
		} };
	add_action( 'phpmailer_init', $sender, 99 );
	if ( ! empty( $args['ical'] ) ) {
		// PHPMailer adds the invite as a text/calendar alternative part, so Outlook shows Accept / Decline.
		$ics    = $args['ical'];
		$method = $args['ical_method'] ?? 'REQUEST';
		$more   = array_values( array_filter( (array) ( $args['ical_more'] ?? [] ), 'is_string' ) ); // more invites for one email (a Reviewer's several sessions): attached as files
		$cb     = function ( $phpmailer ) use ( $ics, $method, $more ) {
			$phpmailer->Ical = $ics;
			// Also attach the file for clients that ignore the alternative part.
			$phpmailer->addStringAttachment( $ics, 'invite.ics', 'base64', 'text/calendar; charset=utf-8; method=' . $method );
			foreach ( $more as $i => $extra ) {
				$phpmailer->addStringAttachment( $extra, 'invite-' . ( $i + 2 ) . '.ics', 'base64', 'text/calendar; charset=utf-8; method=' . $method );
			}
		};
		add_action( 'phpmailer_init', $cb );
		$ok = wp_mail( $to, $subject, cic_mail_wrap( $html ), $headers );
		remove_action( 'phpmailer_init', $cb );
		remove_action( 'phpmailer_init', $sender, 99 );
		return $ok;
	}
	$ok = wp_mail( $to, $subject, cic_mail_wrap( $html ), $headers );
	remove_action( 'phpmailer_init', $sender, 99 );
	return $ok;
}

/** The List-Unsubscribe headers for a one-click unsubscribe address: both, for a plain https URL, else none. */
function cic_mail_unsub_headers( string $url ): array {
	if ( ! preg_match( '#^https://[^\s<>]+$#', $url ) ) {
		return [];
	}
	return [ 'List-Unsubscribe: <' . $url . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click' ];
}

/** Minimal branded HTML email wrapper (Careers & Industry colours, email-safe). */
function cic_mail_wrap( $inner ) {
	return '<!doctype html><html><body style="margin:0;background:#F8F6F2;font-family:Arial,Helvetica,sans-serif;color:#13294B;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F8F6F2;"><tr><td align="center" style="padding:24px 12px;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border-top:6px solid #FF5F05;">'
		. '<tr><td style="padding:24px 28px 8px;font-family:Georgia,serif;font-size:22px;font-weight:bold;color:#13294B;">Careers <em style="color:#C84500;">&amp;</em> Industry</td></tr>'
		. '<tr><td style="padding:8px 28px 28px;font-size:16px;line-height:24px;">' . $inner . '</td></tr>'
		. '<tr><td style="padding:16px 28px;background:#131F36;color:#D5DBE5;font-size:12px;line-height:18px;">Industry Relations &amp; Careers · School of Art &amp; Design · University of Illinois Urbana-Champaign</td></tr>'
		. '</table></td></tr></table></body></html>';
}

/** Email button (bulletproof enough for Outlook: a bordered table cell). */
function cic_mail_button( $url, $label, $hot = false ) {
	$bg = $hot ? '#FF5F05' : '#13294B';
	$fg = $hot ? '#13294B' : '#FFFFFF';
	return '<table role="presentation" cellpadding="0" cellspacing="0" style="display:inline-table;margin:4px 8px 4px 0;"><tr><td style="background:' . $bg . ';border-radius:999px;">'
		. '<a href="' . esc_url( $url ) . '" style="display:inline-block;padding:11px 20px;font-weight:bold;color:' . $fg . ';text-decoration:none;font-size:15px;">' . esc_html( $label ) . '</a></td></tr></table>';
}

/** One CSV cell that a spreadsheet won't run as a formula (leading = + - @, tab or CR gets a ' in front). Plain numbers pass through. */
function cic_csv_safe( $c ) {
	if ( is_int( $c ) || is_float( $c ) || $c === null || $c === '' ) {
		return $c;
	}
	$c = (string) $c;
	if ( is_numeric( $c ) ) {
		return $c;
	}
	return preg_match( '/^[=+\-@\t\r]/', $c ) ? "'" . $c : $c;
}

/**
 * A short database lock (MySQL GET_LOCK) so two requests can't both pass a "still free?" check and then both write.
 * Returns true when held. Waits up to $wait seconds. Always pair with cic_unlock().
 */
function cic_lock( $name, $wait = 5 ) {
	global $wpdb;
	$suppress = $wpdb->suppress_errors( true );
	$got      = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', cic_lock_name( $name ), $wait ) );
	$wpdb->suppress_errors( $suppress );
	if ( $got !== null ) {
		return (int) $got === 1;
	}
	// a database without GET_LOCK: add_option only succeeds for the first request (the option name is unique)
	$key   = 'cic_lock_' . md5( $name );
	$until = microtime( true ) + $wait;
	do {
		if ( add_option( $key, time() + 60, '', false ) ) {
			return true;
		}
		if ( (int) get_option( $key ) < time() ) {
			delete_option( $key ); // a lock left behind by a request that died
		}
		usleep( 100000 );
	} while ( microtime( true ) < $until );
	return false;
}
function cic_unlock( $name ) {
	global $wpdb;
	$suppress = $wpdb->suppress_errors( true );
	$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', cic_lock_name( $name ) ) );
	$wpdb->suppress_errors( $suppress );
	delete_option( 'cic_lock_' . md5( $name ) );
}
function cic_lock_name( $name ) {
	global $wpdb;
	return substr( $wpdb->prefix . 'cic_' . $name, 0, 64 ); // MySQL lock names max out at 64 characters
}

/**
 * Capabilities for a private post type only Administrators may see or change (inquiries, organizations):
 * every capability maps to manage_options, so Editors and Authors can't read them in the admin or through the API.
 */
function cic_admin_only_caps( $create = 'manage_options' ) {
	$c = [];
	foreach ( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts' ] as $k ) {
		$c[ $k ] = 'manage_options';
	}
	$c['create_posts'] = $create;
	return $c;
}

/** Whether this request is a POST (the signed-link pages only act on a button press, never on opening the link). */
function cic_is_post() {
	return 'POST' === strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) );
}

/*
 * One-time admin notices (1.21.0): a form handler records its result, redirects back to the screen it came from,
 * and the notice shows once there. Refreshing the page then can't repeat the action.
 */
/** A notice for staff on the next screen. $ok: true, false, or 'warning' (done, but staff have something left to do). */
function cic_flash( $ok, $text, $html = '' ) {
	// $html: the same notice as already-escaped HTML with links, shown instead of $text
	set_transient( 'cic_flash_' . get_current_user_id(), [ 'warning' === $ok ? 'warning' : ( $ok ? 'success' : 'error' ), (string) $text, (string) $html ], 5 * MINUTE_IN_SECONDS );
}
function cic_flash_back() {
	wp_safe_redirect( wp_get_referer() ?: admin_url() );
	exit;
}
add_action(
	'admin_notices',
	function () {
		// Shown by the one request whose delete removed it: two screens of the same account loading at once (two tabs)
		// would otherwise both read it before either deleted it, and show the same notice twice.
		$f = get_transient( 'cic_flash_' . get_current_user_id() );
		if ( is_array( $f ) && delete_transient( 'cic_flash_' . get_current_user_id() ) ) {
			echo '<div class="notice notice-' . esc_attr( $f[0] ) . ' is-dismissible"><p>' . ( ! empty( $f[2] ) ? wp_kses( $f[2], [ 'a' => [ 'href' => [] ] ] ) : esc_html( $f[1] ) ) . '</p></div>';
		}
	}
);

/* ---------- Long lists in wp-admin: a search box and pages (1.21.0) ---------- */
/** The list's page number and search words, from the address. */
function cic_list_q() {
	return [
		max( 1, absint( $_GET['paged'] ?? 1 ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which page of a list to show
		trim( sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	];
}
/** A search box that keeps the screen's other settings (page, tab, filter). */
function cic_list_search( $placeholder, $anchor = '' ) {
	[ , $s ] = cic_list_q();
	$h       = '<form method="get" class="cic-list-search" action="' . esc_url( admin_url( 'admin.php' ) . ( $anchor ? '#' . $anchor : '' ) ) . '">';
	foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- carried over as they are
		if ( is_string( $v ) && ! in_array( $k, [ 's', 'paged', 'msg' ], true ) ) {
			$h .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $v ) ) ) . '">';
		}
	}
	return $h . '<label class="screen-reader-text" for="cic-ls">' . esc_html( $placeholder ) . '</label><input type="search" id="cic-ls" name="s" value="' . esc_attr( $s ) . '" placeholder="' . esc_attr( $placeholder ) . '"> <button class="button">Search</button>' . ( $s !== '' ? ' <a href="' . esc_url( remove_query_arg( [ 's', 'paged' ] ) ) . '">Clear</a>' : '' ) . '</form>';
}
/** "Page 2 of 5" with previous and next links, or nothing when everything fits on one page. */
function cic_list_pager( $total, $per, $anchor = '' ) {
	[ $paged ] = cic_list_q();
	$pages     = (int) ceil( $total / max( 1, $per ) );
	if ( $pages <= 1 ) {
		return '<p class="cic-pager description">' . (int) $total . ( $total === 1 ? ' item' : ' items' ) . '</p>';
	}
	$a   = $anchor ? '#' . $anchor : '';
	$out = '<p class="cic-pager"><span class="description">' . (int) $total . ' items · page ' . min( $paged, $pages ) . ' of ' . $pages . '</span> ';
	if ( $paged > 1 ) {
		$out .= '<a class="button" href="' . esc_url( add_query_arg( 'paged', min( $paged - 1, $pages ) ) . $a ) . '">‹ Previous</a> '; // past the end: to the last page with rows
	}
	if ( $paged < $pages ) {
		$out .= '<a class="button" href="' . esc_url( add_query_arg( 'paged', $paged + 1 ) . $a ) . '">Next ›</a>';
	}
	return $out . '</p>';
}
