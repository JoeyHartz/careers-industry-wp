<?php
/**
 * Accounts, stage 2: partner and alumni logins.
 *
 * Employer Partners, Community Partners and Alumni create their own login (email + password) on the Join page,
 * confirm their email, set up two-step verification (an authenticator app, or a code by email), and then wait
 * for an Administrator to approve them. They always sign in on the site's Sign in page, never wp-login.php, so
 * 2FA can't be skipped.
 *
 * Until "Partner and alumni sign-up" is switched on in Accounts › Settings, the Join page only works with an
 * invitation link.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_EXT_ROLES  = [
	'employer'  => 'Employer Partner',
	'community' => 'Community Partner',
	'alumni'    => 'Alumni',
];
const CIC_TS_SITEKEY = '0x4AAAAAAF9ZeBIKiJlKgqEo'; // Cloudflare Turnstile site key (public). The secret lives in wp-config.php as CI_TURNSTILE_SECRET.

/** An external (partner or alumni) account: email + password + 2FA, never NetID. */
function cic_is_external( $u ) {
	$u = is_numeric( $u ) ? get_userdata( $u ) : $u;
	return $u && get_user_meta( $u->ID, 'cic_ext', true );
}

function cic_join_url( $args = [] ) {
	return add_query_arg( $args, function_exists( 'ci_page_url' ) ? ci_page_url( 'join' ) : home_url( '/join/' ) ); }

/** Whether anyone can open the Join page (otherwise only with an invitation). */
function cic_ext_open() {
	return ! empty( cic_acct_opts()['external'] ); }

/* ---------- System email: from the site's own address (not the "Personal emails come from" address) ---------- */
function cic_mail_system( $to, $subject, $html ) {
	return wp_mail( $to, $subject, cic_mail_wrap( $html ), [ 'Content-Type: text/html; charset=UTF-8' ] );
}
function cic_mail_h( $t ) {
	return '<p style="margin:0 0 10px;font-size:20px;font-family:Georgia,serif;font-weight:bold;">' . $t . '</p>'; }
function cic_mail_p( $t ) {
	return '<p style="margin:0 0 12px;">' . $t . '</p>'; }

/* ---------- Bot check: Cloudflare Turnstile + hidden trap field + attempt limits ---------- */
function cic_turnstile_ready() {
	return defined( 'CI_TURNSTILE_SECRET' ) && CI_TURNSTILE_SECRET; }

/** Returns true, or WP_Error. Without a secret key the check is skipped (the settings screen warns about it). */
function cic_bot_check( WP_REST_Request $q, $bucket, $limit = 10, $turnstile = true ) {
	if ( trim( (string) $q->get_param( 'website' ) ) !== '' ) {
		return new WP_Error( 'cic_bot', 'Something went wrong. Please try again.', [ 'status' => 400 ] );
	}
	if ( ! cic_rate_ok( $bucket, $limit, HOUR_IN_SECONDS ) ) {
		return new WP_Error( 'cic_rate', 'Too many attempts from this connection. Try again in an hour.', [ 'status' => 429 ] );
	}
	return $turnstile ? cic_turnstile_check( $q ) : true;
}

/** The Turnstile answer sent with a form (param "turnstile"): true, or WP_Error. Skipped (true) until the keys are set. */
function cic_turnstile_check( WP_REST_Request $q ) {
	if ( ! cic_turnstile_ready() ) {
		return true;
	}
	$token = (string) $q->get_param( 'turnstile' );
	if ( $token === '' ) {
		return new WP_Error(
			'cic_bot',
			'Please complete the check that you’re not a robot.',
			[
				'status' => 400,
				'fields' => (object) [ 'turnstile' => 'Complete the check.' ],
			]
		);
	}
	$r = wp_remote_post(
		'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		[
			'timeout' => 10,
			'body'    => [
				'secret'   => CI_TURNSTILE_SECRET,
				'response' => $token,
				'remoteip' => 'x' === cic_client_ip() ? '' : cic_client_ip(),
			],
		]
	);
	if ( is_wp_error( $r ) ) {
		return true; // Cloudflare unreachable: don't lock everyone out; the trap field and limits still apply
	}
	$d = json_decode( wp_remote_retrieve_body( $r ), true );
	// an answer solved on another site (same site key, different host) doesn't count
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( ! empty( $d['success'] ) && ! empty( $d['hostname'] ) && strtolower( (string) $d['hostname'] ) !== $host ) {
		$d['success'] = false;
	}
	return ! empty( $d['success'] ) ? true : new WP_Error( 'cic_bot', 'The robot check didn’t pass. Please try again.', [ 'status' => 400 ] );
}

/* ---------- Password rules (kept in line with Password Policy Manager's defaults) ---------- */
function cic_password_rules() {
	return apply_filters(
		'cic_password_rules',
		[
			'min'     => 12,
			'upper'   => true,
			'lower'   => true,
			'digit'   => true,
			'special' => true,
		]
	);
}
/** Returns '' when the password is fine, or a message. */
function cic_password_problem( $pw, $email = '' ) {
	$r    = cic_password_rules();
	$miss = [];
	if ( mb_strlen( $pw ) < $r['min'] ) {
		$miss[] = 'at least ' . $r['min'] . ' characters';
	}
	if ( $r['upper'] && ! preg_match( '/\p{Lu}/u', $pw ) ) {
		$miss[] = 'a capital letter';
	}
	if ( $r['lower'] && ! preg_match( '/\p{Ll}/u', $pw ) ) {
		$miss[] = 'a lowercase letter';
	}
	if ( $r['digit'] && ! preg_match( '/\d/', $pw ) ) {
		$miss[] = 'a number';
	}
	if ( $r['special'] && ! preg_match( '/[^\p{L}\d]/u', $pw ) ) {
		$miss[] = 'a symbol';
	}
	if ( $miss ) {
		return 'Use ' . implode( ', ', $miss ) . '.';
	}
	$local = strtolower( (string) strtok( $email, '@' ) );
	if ( $local && strlen( $local ) >= 4 && stripos( $pw, $local ) !== false ) {
		return 'Don’t use your email address in your password.';
	}
	return '';
}

/* ---------- Secrets at rest (2FA keys) ---------- */
const CIC_2FA_NO_SEAL = 'An authenticator app can’t be set up on this site right now. Use a code by email instead, and let Industry Relations know.';
/** The key encrypted for storing, or '' when it can't be (no OpenSSL, or encryption failed): it's never stored readable. */
function cic_seal( $plain ) {
	if ( ! function_exists( 'openssl_encrypt' ) ) {
		return '';
	}
	$key = hash( 'sha256', wp_salt( 'secure_auth' ) . '|cic-2fa', true );
	$iv  = random_bytes( 12 );
	$tag = '';
	$ct  = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
	if ( false === $ct || strlen( $tag ) !== 16 ) {
		return '';
	}
	return 'g:' . base64_encode( $iv . $tag . $ct );
}
function cic_unseal( $sealed ) {
	$sealed = (string) $sealed;
	if ( strpos( $sealed, 'p:' ) === 0 ) { // stored unencrypted by versions before the audit fixes, on a site without OpenSSL
		return base64_decode( substr( $sealed, 2 ) );
	}
	if ( strpos( $sealed, 'g:' ) !== 0 ) {
		return '';
	}
	$raw = base64_decode( substr( $sealed, 2 ) );
	if ( strlen( $raw ) < 29 ) {
		return '';
	}
	$key = hash( 'sha256', wp_salt( 'secure_auth' ) . '|cic-2fa', true );
	return (string) openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
}

/* ---------- TOTP (RFC 6238): 30-second, 6-digit codes, as authenticator apps use ---------- */
function cic_b32_encode( $bin ) {
	$a    = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$bits = '';
	$out  = '';
	foreach ( str_split( $bin ) as $c ) {
		$bits .= str_pad( decbin( ord( $c ) ), 8, '0', STR_PAD_LEFT );
	}
	foreach ( str_split( $bits, 5 ) as $chunk ) {
		$out .= $a[ bindec( str_pad( $chunk, 5, '0' ) ) ];
	}
	return $out;
}
function cic_b32_decode( $s ) {
	$a    = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$bits = '';
	$out  = '';
	foreach ( str_split( strtoupper( preg_replace( '/[^A-Za-z2-7]/', '', $s ) ) ) as $c ) {
		$bits .= str_pad( decbin( strpos( $a, $c ) ), 5, '0', STR_PAD_LEFT );
	}
	foreach ( str_split( $bits, 8 ) as $b ) {
		if ( strlen( $b ) === 8 ) {
			$out .= chr( bindec( $b ) );
		}
	}
	return $out;
}
function cic_totp_code( $secret_b32, $step ) {
	$h = hash_hmac( 'sha1', pack( 'N*', 0 ) . pack( 'N*', $step ), cic_b32_decode( $secret_b32 ), true );
	$o = ord( $h[19] ) & 0xf;
	$n = ( ( ord( $h[ $o ] ) & 0x7f ) << 24 ) | ( ord( $h[ $o + 1 ] ) << 16 ) | ( ord( $h[ $o + 2 ] ) << 8 ) | ord( $h[ $o + 3 ] );
	return str_pad( (string) ( $n % 1000000 ), 6, '0', STR_PAD_LEFT );
}
/** Checks a code against the current 30-second step and one on either side. Returns the matched step, or false. */
function cic_totp_check( $secret_b32, $code, $after_step = 0 ) {
	$code = preg_replace( '/\D/', '', (string) $code );
	if ( strlen( $code ) !== 6 ) {
		return false;
	}
	$now = (int) floor( time() / 30 );
	for ( $s = $now - 1; $s <= $now + 1; $s++ ) {
		if ( $s > $after_step && hash_equals( cic_totp_code( $secret_b32, $s ), $code ) ) {
			return $s;
		}
	}
	return false;
}
function cic_totp_uri( $secret_b32, $email ) {
	$issuer = 'Careers & Industry';
	return 'otpauth://totp/' . rawurlencode( $issuer . ':' . $email ) . '?secret=' . $secret_b32 . '&issuer=' . rawurlencode( $issuer ) . '&algorithm=SHA1&digits=6&period=30';
}

/* ---------- 2FA state on the user ---------- */
// cic_2fa: 'app' | 'email' | '' (not set up). cic_2fa_secret: sealed base32 key. cic_2fa_step: last accepted TOTP step (no replays).
function cic_2fa_method( $uid ) {
	$m = get_user_meta( $uid, 'cic_2fa', true );
	return in_array( $m, [ 'app', 'email' ], true ) ? $m : ''; }

cic_email_def(
	'signin_code',
	[
		'group'    => 'Sign-in',
		'label'    => 'Sign-in code',
		'to'       => 'The person signing in (partners and alumni)',
		'subject'  => '{code} is your Careers & Industry code',
		'body'     => "# Your code: {code}\n\nEnter this code to {why}. It works for 10 minutes.\n\n~ If you didn’t try to sign in, someone may know your password. Change it from your account’s Security tab.",
		'vars'     => [
			'code' => 'The 6-digit code',
			'why'  => 'What it’s for (sign in, set up two-step verification, switch to email codes)',
		],
		'required' => [ 'code' ],
		'sample'   => [
			'code' => '482913',
			'why'  => 'sign in',
		],
	]
);
/** Email a 6-digit code (10 minutes, 5 tries). */
function cic_email_code_send( $uid, $why = 'sign in' ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return false;
	}
	$code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
	update_user_meta(
		$uid,
		'cic_ecode',
		[
			'h'     => wp_hash_password( $code ),
			'exp'   => time() + 10 * MINUTE_IN_SECONDS,
			'tries' => 0,
		]
	);
	return cic_email(
		'signin_code',
		$u->user_email,
		[
			'code' => $code,
			'why'  => $why,
		],
		[ 'system' => true ]
	);
}
/** Whether $code is the emailed code. Each try is counted under a lock, so parallel tries can't get past the five. */
function cic_email_code_check( $uid, $code ) {
	if ( ! cic_lock( '2fa_' . (int) $uid ) ) {
		return false;
	}
	try {
		$c = cic_umeta_arr( $uid, 'cic_ecode' );
		if ( ! $c || $c['exp'] < time() || $c['tries'] >= 5 ) {
			return false;
		}
		$c['tries']++;
		update_user_meta( $uid, 'cic_ecode', $c );
		$code = preg_replace( '/\D/', '', (string) $code );
		if ( strlen( $code ) !== 6 || ! wp_check_password( $code, $c['h'] ) ) {
			return false;
		}
		delete_user_meta( $uid, 'cic_ecode' );
		return true;
	} finally {
		cic_unlock( '2fa_' . (int) $uid );
	}
}

/* ---------- One-time links (email verification 24 h, 2FA reset 30 min, password reset 30 min) ---------- */
/** A new one-time link's token. $more is kept with it (such as the address a link was sent to). */
function cic_link_make( $uid, $purpose, $ttl, $more = [] ) {
	$t = wp_generate_password( 32, false );
	update_user_meta(
		$uid,
		'cic_link_' . $purpose,
		[
			'h'   => hash_hmac( 'sha256', $t, wp_salt( 'auth' ) ),
			'exp' => time() + $ttl,
		] + (array) $more
	);
	return $t;
}
/** How long a password reset link works: long enough to arrive through the mail queue behind other mail. */
const CIC_PW_LINK_TTL = 2 * HOUR_IN_SECONDS;
/**
 * PURE. Whether asking for a reset again keeps the link already sent ($live, the stored link, [] when there is none) rather than
 * sending a new one: only while it was made under 10 minutes ago, so asking again soon can't void a link on its way, and a link
 * that never arrived (or arrived late) is replaced.
 */
function cic_pw_link_keep( $live, $now ) {
	$exp = (int) ( $live['exp'] ?? 0 );
	return $exp > $now && $exp - CIC_PW_LINK_TTL > $now - 10 * MINUTE_IN_SECONDS;
}
function cic_link_use( $uid, $purpose, $t, $consume = true ) {
	$l = cic_umeta_arr( $uid, 'cic_link_' . $purpose );
	if ( ! $l || $l['exp'] < time() || ! hash_equals( $l['h'], hash_hmac( 'sha256', (string) $t, wp_salt( 'auth' ) ) ) ) {
		return false;
	}
	if ( $consume ) {
		return (bool) delete_user_meta( $uid, 'cic_link_' . $purpose ); // false when a parallel request used it up first
	}
	return true;
}

cic_email_def(
	'signin_confirm_email',
	[
		'group'    => 'Sign-in',
		'label'    => 'Confirm email (new account)',
		'to'       => 'A partner or alum who just signed up',
		'subject'  => 'Confirm your email for Careers & Industry',
		'body'     => "# Confirm your email\n\nHi {first}, confirm this is your email to finish creating your Careers & Industry account. The link works once, for 24 hours.\n\n[Confirm my email]({confirm_url})\n\n~ If you didn’t sign up, ignore this email and no account will be created.",
		'vars'     => [
			'first'       => 'Their first name',
			'confirm_url' => 'The one-time confirmation link',
		],
		'required' => [ 'confirm_url' ],
		'sample'   => [
			'first'       => 'Jordan',
			'confirm_url' => home_url( '/?cic_verify=42&t=sample' ),
		],
	]
);
/** Email the confirmation link: now, or through the mail queue ($queue) where sending now would take longer only for an account. */
function cic_send_verify_email( $uid, $queue = false ) {
	$u   = get_userdata( $uid );
	$t   = cic_link_make( $uid, 'verify', DAY_IN_SECONDS );
	$url = add_query_arg(
		[
			'cic_verify' => $uid,
			't'          => $t,
		],
		home_url( '/' )
	);
	call_user_func(
		$queue ? 'cic_email_queue' : 'cic_email',
		'signin_confirm_email',
		$u->user_email,
		[
			'first'       => $u->first_name ?: $u->display_name,
			'confirm_url' => $url,
		],
		[ 'system' => true ]
	);
}

/* ---------- Joining (creating an account) ---------- */
const CIC_FREE_DOMAINS = [ 'gmail.com', 'googlemail.com', 'yahoo.com', 'ymail.com', 'rocketmail.com', 'outlook.com', 'hotmail.com', 'live.com', 'msn.com', 'icloud.com', 'me.com', 'mac.com', 'aol.com', 'proton.me', 'protonmail.com', 'pm.me', 'gmx.com', 'gmx.net', 'mail.com', 'yandex.com', 'zoho.com', 'fastmail.com', 'hey.com', 'comcast.net', 'att.net', 'sbcglobal.net', 'verizon.net', 'charter.net', 'cox.net', 'bellsouth.net', 'earthlink.net', 'qq.com', '163.com', '126.com', 'naver.com' ];
function cic_email_domain( $email ) {
	return strtolower( trim( (string) substr( strrchr( (string) $email, '@' ), 1 ) ) ); }
function cic_is_free_email( $email ) {
	return in_array( cic_email_domain( $email ), apply_filters( 'cic_free_domains', CIC_FREE_DOMAINS ), true ); }

/** Create an external account (Pending, email not yet confirmed). Returns user id or WP_Error. */
function cic_ext_create( $d ) {
	$email                       = sanitize_email( $d['email'] );
	$GLOBALS['cic_ext_creating'] = true;
	$uid                         = wp_insert_user(
		[
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => $d['password'],
			'role'         => 'ci_pending',
			'first_name'   => $d['first'],
			'last_name'    => $d['last'],
			'display_name' => trim( $d['first'] . ' ' . $d['last'] ),
			'nickname'     => $d['first'],
		]
	);
	unset( $GLOBALS['cic_ext_creating'] );
	if ( is_wp_error( $uid ) ) {
		return $uid;
	}
	foreach ( [
		'cic_ext'            => 1,
		'cic_req_role'       => $d['role'],
		'cic_status'         => 'unverified',
		'cic_title'          => $d['title'] ?? '',
		'cic_org_name'       => $d['org'] ?? '',
		'cic_alum_program'   => $d['program'] ?? '',
		'cic_alum_year'      => $d['year'] ?? '',
		'cic_personal_email' => ( $d['role'] !== 'alumni' && cic_is_free_email( $email ) ) ? 1 : 0,
	] as $k => $v ) {
		update_user_meta( $uid, $k, $v );
	}
	if ( function_exists( 'cic_record_agreement' ) ) {
		cic_record_agreement( $uid );
	}
	if ( ! empty( $d['invite'] ) && function_exists( 'cic_invite_attach' ) ) {
		cic_invite_attach( $d['invite'], $uid );
	}
	cic_log( 'account_created', $uid, CIC_EXT_ROLES[ $d['role'] ] . ' sign-up' . ( ! empty( $d['invite'] ) ? ' (invited)' : '' ), $uid );
	cic_analytics_capture(
		'account_created',
		$uid,
		[
			'via'            => 'email',
			'requested_role' => cic_analytics_role( (string) $d['role'] ),
		]
	); // queued, sent from cron
	cic_send_verify_email( $uid );
	return $uid;
}

cic_email_def(
	'partner_new_request',
	[
		'group'   => 'Accounts',
		'label'   => 'New partner or alum account to approve (to you)',
		'to'      => 'Industry Relations (Notifications › New accounts)',
		'subject' => 'New account to approve: {name_org}',
		'body'    => "# New account waiting for approval\n\n{name} ({email}) confirmed their email and set up two-step verification. They asked for a **{role}** account{for_org}.\n\n{personal}\n\n[Review accounts]({review_url})",
		'vars'    => [
			'name'       => 'Their name',
			'name_org'   => 'Their name, with their organization in brackets if they gave one',
			'email'      => 'Their email',
			'role'       => 'What they asked for (Employer Partner, Community Partner, Alumni)',
			'for_org'    => '“ for” and their organization, or nothing',
			'personal'   => 'A line saying they signed up with a personal email, when they did',
			'review_url' => 'Accounts › Needs review',
		],
		'sample'  => [
			'name'       => 'Jordan Lee',
			'name_org'   => 'Jordan Lee (Acme Design)',
			'email'      => 'jordan@acme.example',
			'role'       => 'Employer Partner',
			'for_org'    => ' for Acme Design',
			'personal'   => '',
			'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ),
		],
	]
);
/** After email is confirmed and 2FA is set up, the account joins Accounts › Needs review and Industry Relations is told. */
function cic_ext_ready_for_review( $uid ) {
	if ( get_user_meta( $uid, 'cic_status', true ) !== 'unverified' || ! get_user_meta( $uid, 'cic_email_ok', true ) || ! cic_2fa_method( $uid ) ) {
		return;
	}
	update_user_meta( $uid, 'cic_status', 'pending' );
	update_user_meta( $uid, 'cic_onboarded', time() );
	$u    = get_userdata( $uid );
	$role = CIC_EXT_ROLES[ get_user_meta( $uid, 'cic_req_role', true ) ] ?? 'Partner';
	$org  = (string) get_user_meta( $uid, 'cic_org_name', true );
	cic_email(
		'partner_new_request',
		cic_notify_to( 'accounts' ),
		[
			'name'       => $u->display_name,
			'name_org'   => $u->display_name . ( $org ? ' (' . $org . ')' : '' ),
			'email'      => $u->user_email,
			'role'       => $role,
			'for_org'    => $org ? ' for ' . $org : '',
			'personal'   => cic_email_block( get_user_meta( $uid, 'cic_personal_email', true ) ? cic_mail_p( '<b>Personal email:</b> link them to an organization when you approve.' ) : '' ),
			'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ),
		]
	);
	if ( function_exists( 'cic_invite_event' ) ) {
		cic_invite_event( $uid, 'accepted' );
	}
	cic_log( 'ready_for_review', $uid, 'Email confirmed and 2FA set up', $uid );
}

/* Email confirmation link */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['cic_verify'] ) ) {
			return;
		}
		$uid = absint( $_GET['cic_verify'] );
		$t   = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
		cic_no_store();
		$signin = function_exists( 'cic_signin_url' ) ? cic_signin_url() : wp_login_url();
		// Opening the link only asks; confirming takes the button (a POST), so a mail scanner that follows links can't
		// confirm a sign-up someone else made with this address. The same answer for every bad link, so a link can't be
		// used to learn which accounts are confirmed.
		if ( ! cic_is_post() ) {
			if ( ! $uid || ! cic_is_external( $uid ) || ! cic_link_use( $uid, 'verify', $t, false ) ) {
				wp_safe_redirect( add_query_arg( 'm', 'link-expired', $signin ) );
				exit;
			}
			wp_die(
				'<h1>Confirm your email?</h1><p>Confirm <b>' . esc_html( get_userdata( $uid )->user_email ) . '</b> for your Careers &amp; Industry account. If you didn’t sign up, close this page: no account is made.</p>'
				. '<form method="post"><p><button type="submit" class="button button-primary">Confirm my email</button></p></form>',
				'Confirm your email',
				[ 'response' => 200 ]
			);
		}
		if ( ! $uid || ! cic_is_external( $uid ) || ! cic_link_use( $uid, 'verify', $t ) ) {
			wp_safe_redirect( add_query_arg( 'm', 'link-expired', $signin ) );
			exit;
		}
		update_user_meta( $uid, 'cic_email_ok', time() );
		cic_log( 'email_confirmed', $uid, '', $uid );
		cic_ext_ready_for_review( $uid );
		wp_safe_redirect(
			add_query_arg(
				[
					'm'     => 'verified',
					'email' => rawurlencode( get_userdata( $uid )->user_email ),
				],
				$signin
			)
		);
		exit;
	}
);

cic_email_def(
	'signin_2fa_was_reset',
	[
		'group'   => 'Sign-in',
		'label'   => 'Two-step verification was reset',
		'to'      => 'The account’s owner, after they use a reset link',
		'subject' => 'Two-step verification was reset on your Careers & Industry account',
		'body'    => "# Two-step verification was reset\n\nTwo-step verification was just reset on your account ({email}). You’ll set it up again the next time you sign in.\n\nIf you didn’t do this, contact Industry Relations right away by replying to this email or writing to {ir_email}.",
		'vars'    => [
			'email'    => 'Their email',
			'ir_email' => 'Industry Relations’ email address',
		],
		'sample'  => [
			'email'    => 'jordan@acme.example',
			'ir_email' => get_option( 'admin_email' ),
		],
	]
);
/* 2FA reset link (lost device): clears 2FA so it's set up again at the next sign-in, and tells the owner. */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['cic_2fa_reset'] ) ) {
			return;
		}
		$uid = absint( $_GET['cic_2fa_reset'] );
		$t   = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
		cic_no_store();
		$signin = cic_signin_url();
		// Opening the link only asks; the reset needs the button (a POST), so an email scanner that follows links can't trigger it.
		if ( ! cic_is_post() ) {
			if ( ! $uid || ! cic_is_external( $uid ) || ! cic_link_use( $uid, '2fa', $t, false ) ) {
				wp_safe_redirect( add_query_arg( 'm', 'link-expired', $signin ) );
				exit; }
			$action = add_query_arg(
				[
					'cic_2fa_reset' => $uid,
					't'             => $t,
				],
				home_url( '/' )
			);
			wp_die(
				'<h1>Reset two-step verification?</h1><p>You’ll set it up again the next time you sign in. If you didn’t ask for this, close this page: nothing changes.</p>'
				. '<form method="post" action="' . esc_url( $action ) . '"><p><button type="submit" class="button button-primary">Reset two-step verification</button></p></form>',
				'Reset two-step verification',
				[ 'response' => 200 ]
			);
		}
		if ( ! $uid || ! cic_is_external( $uid ) || ! cic_link_use( $uid, '2fa', $t ) ) {
			wp_safe_redirect( add_query_arg( 'm', 'link-expired', $signin ) );
			exit; }
		delete_user_meta( $uid, 'cic_2fa' );
		delete_user_meta( $uid, 'cic_2fa_secret' );
		delete_user_meta( $uid, 'cic_2fa_step' );
		$u = get_userdata( $uid );
		cic_email(
			'signin_2fa_was_reset',
			$u->user_email,
			[
				'email'    => $u->user_email,
				'ir_email' => function_exists( 'cic_adv_opts' ) ? cic_adv_opts()['notify'] : get_option( 'admin_email' ),
			],
			[ 'system' => true ]
		);
		cic_log( '2fa_reset', $uid, 'Reset by email link', $uid );
		wp_safe_redirect(
			add_query_arg(
				[
					'm'     => '2fa-reset',
					'email' => rawurlencode( $u->user_email ),
				],
				$signin
			)
		);
		exit;
	}
);

/* ---------- Keep partners and alumni off wp-login.php and other password-only doors ---------- */
add_filter(
	'authenticate',
	function ( $user ) {
		// A converted alum's NetID keeps working through Illinois Login (with Duo) until it expires.
		$netid = $user instanceof WP_User && get_user_meta( $user->ID, 'cic_converted', true ) && sanitize_key( wp_unslash( $_GET['action'] ?? '' ) ) === 'shibboleth' && function_exists( 'shibboleth_session_active' ) && shibboleth_session_active();
		if ( $user instanceof WP_User && cic_is_external( $user ) && ! defined( 'CIC_EXT_LOGIN' ) && ! $netid ) {
			return new WP_Error( 'cic_use_signin', 'Partners and alumni sign in on the <a href="' . esc_url( cic_signin_url() ) . '">Careers &amp; Industry sign-in page</a>.' );
		}
		return $user;
	},
	100
);
add_filter(
	'wp_is_application_passwords_available_for_user',
	function ( $ok, $user ) {
		return cic_is_external( $user ) ? false : $ok;
	},
	10,
	2
);
/* WordPress's own "lost password" sends partners and alumni to the site's reset flow. */
add_filter(
	'lostpassword_errors',
	function ( $errors, $user ) {
		if ( $user && cic_is_external( $user ) ) {
			$errors->add( 'cic_use_signin', 'Partners and alumni reset their password on the <a href="' . esc_url( add_query_arg( 'm', 'forgot', cic_signin_url() ) ) . '">sign-in page</a>.' );
		}
		return $errors;
	},
	10,
	2
);
/* Password Policy Manager (or WordPress) asking for a new password sends partners and alumni through the site's own reset flow. */
add_action( 'login_form_rp', 'cic_ext_wp_reset_redirect' );
add_action( 'login_form_resetpass', 'cic_ext_wp_reset_redirect' );
function cic_ext_wp_reset_redirect() {
	$login = sanitize_text_field( wp_unslash( $_GET['login'] ?? '' ) );
	$u     = $login ? get_user_by( 'login', $login ) : null;
	// only with a working reset key, so the redirect can't be used to find out which emails have partner or alumni accounts
	$key = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
	if ( $u && cic_is_external( $u ) && $key !== '' && ! is_wp_error( check_password_reset_key( $key, $u->user_login ) ) ) {
		wp_safe_redirect(
			add_query_arg(
				[
					'm'     => 'forgot',
					'email' => rawurlencode( $u->user_email ),
				],
				cic_signin_url()
			)
		);
		exit; }
}

/* ---------- Sign-in challenge (password checked, waiting for the second factor) ---------- */
const CIC_LC_COOKIE = 'cic_lc';
function cic_lc_get() {
	$t = sanitize_text_field( wp_unslash( $_COOKIE[ CIC_LC_COOKIE ] ?? '' ) );
	if ( ! preg_match( '/^[A-Za-z0-9]{40}$/', $t ) ) {
		return null;
	}
	$c = get_transient( 'cic_lc_' . hash( 'sha256', $t ) );
	return is_array( $c ) && $c['exp'] > time() ? $c + [ 'token' => $t ] : null;
}
function cic_lc_put( $c ) {
	$t = $c['token'] ?? wp_generate_password( 40, false );
	unset( $c['token'] );
	$c['exp'] = $c['exp'] ?? time() + 15 * MINUTE_IN_SECONDS;
	set_transient( 'cic_lc_' . hash( 'sha256', $t ), $c, 15 * MINUTE_IN_SECONDS );
	setcookie(
		CIC_LC_COOKIE,
		$t,
		[
			'expires'  => time() + 15 * MINUTE_IN_SECONDS,
			'path'     => COOKIEPATH ?: '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		]
	);
	return $t;
}
function cic_lc_end() {
	$c = cic_lc_get();
	if ( $c ) {
		delete_transient( 'cic_lc_' . hash( 'sha256', $c['token'] ) );
	}
	setcookie(
		CIC_LC_COOKIE,
		'',
		[
			'expires'  => time() - 3600,
			'path'     => COOKIEPATH ?: '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		]
	);
}

/**
 * The failed-tries record after one more failure at $now. A count starts again once a lock has ended, or after 15
 * minutes with no failure (as an unknown email's count does at sign-in), so the answers don't tell the two apart.
 */
function cic_fails_next( $f, $now ) {
	$f     = is_array( $f ) ? $f : [];
	$stale = $f && ( (int) ( $f['n'] ?? 0 ) >= 5 ? (int) ( $f['until'] ?? 0 ) < $now : (int) ( $f['at'] ?? 0 ) < $now - 15 * MINUTE_IN_SECONDS );
	$n     = $stale ? 1 : (int) ( $f['n'] ?? 0 ) + 1;
	return [
		'n'     => $n,
		'until' => $n >= 5 ? $now + 15 * MINUTE_IN_SECONDS : 0,
		'at'    => $now,
	];
}
/** Account lockout after repeated failed passwords or codes: 5 tries, then 15 minutes. */
function cic_lock_hit( $uid ) {
	$f = cic_fails_next( cic_umeta_arr( $uid, 'cic_fails' ), time() );
	$n = $f['n'];
	update_user_meta( $uid, 'cic_fails', $f );
	if ( $n === 5 ) {
		cic_log( 'locked', $uid, 'Too many failed sign-in attempts', $uid );
	}
}
/** A hash made the way this site hashes passwords now, for checking against when there's no account (so it takes as long). */
function cic_dummy_hash() {
	$h = get_option( 'cic_dummy_hash' );
	if ( ! $h || ( function_exists( 'wp_password_needs_rehash' ) && wp_password_needs_rehash( $h ) ) ) {
		$h = wp_hash_password( wp_generate_password( 24 ) );
		update_option( 'cic_dummy_hash', $h, false ); }
	return $h;
}
/** The lock one address's sign-in tries are counted under (by address, so an unknown email waits the same way). */
function cic_fails_lock( $email ) {
	return 'fails_' . md5( strtolower( trim( (string) $email ) ) );
}
/**
 * The current password typed on a signed-in form (change password, change two-step verification): true when right,
 * false when wrong, counted toward the same lockout as sign-in, or WP_Error while the account is locked.
 */
function cic_current_pw_check( $u, $pw ) {
	$lock = cic_fails_lock( $u->user_email );
	if ( ! cic_lock( $lock ) ) {
		return new WP_Error( 'cic_locked', 'Too many tries. Wait 15 minutes, or reset your password.', [ 'status' => 429 ] );
	}
	try {
		if ( cic_lock_active( $u->ID ) ) {
			return new WP_Error( 'cic_locked', 'Too many tries. Wait 15 minutes, or reset your password.', [ 'status' => 429 ] );
		}
		if ( ! wp_check_password( $pw, $u->user_pass, $u->ID ) ) {
			cic_lock_hit( $u->ID );
			return false;
		}
		return true;
	} finally {
		cic_unlock( $lock );
	}
}
function cic_lock_active( $uid ) {
	$f = cic_umeta_arr( $uid, 'cic_fails' );
	return $f && (int) $f['n'] >= 5 && $f['until'] > time(); }
function cic_lock_clear( $uid ) {
	delete_user_meta( $uid, 'cic_fails' ); }

function cic_ext_signin_done( $uid, $remember ) {
	cic_lc_end();
	cic_lock_clear( $uid );
	if ( ! defined( 'CIC_EXT_LOGIN' ) ) {
		define( 'CIC_EXT_LOGIN', true );
	}
	wp_set_current_user( $uid );
	wp_set_auth_cookie( $uid, (bool) $remember, is_ssl() );
	update_user_meta( $uid, 'cic_last_signin', time() );
	cic_log( 'signed_in', $uid, '', $uid );
	if ( get_user_meta( $uid, 'cic_status', true ) === 'unverified' ) {
		cic_ext_ready_for_review( $uid );
	}
	$out = [
		'ok' => true,
		'to' => cic_account_url(),
	];
	// while Coming Soon mode is on, someone not let in lands on their account page, not the page they asked for
	if ( function_exists( 'cic_soon_on' ) && cic_soon_on() && ! cic_soon_lets_in( $uid ) ) {
		$out['account'] = true;
	}
	return new WP_REST_Response( $out, 200 );
}

cic_email_def(
	'signin_already_have',
	[
		'group'   => 'Sign-in',
		'label'   => 'Already has an account',
		'to'      => 'Someone who tried to sign up with an email that already has an account',
		'subject' => 'You already have a Careers & Industry account',
		'body'    => "# You already have an account\n\nSomeone (probably you) tried to create a Careers & Industry account with this email. You already have one, so nothing changed.\n\n[Sign in]({signin_url})\n\n~ Forgot your password? Use “Forgot password” on the sign-in page.",
		'vars'    => [
			'signin_url' => 'The sign-in page',
		],
		'sample'  => [
			'signin_url' => home_url( '/sign-in/' ),
		],
	]
);
cic_email_def(
	'signin_2fa_reset_link',
	[
		'group'    => 'Sign-in',
		'label'    => 'Reset two-step verification (lost phone)',
		'to'       => 'The account’s owner, when they choose “Lost your phone?”',
		'subject'  => 'Reset two-step verification for Careers & Industry',
		'body'     => "# Reset two-step verification\n\nUse this link to turn off two-step verification on your account so you can set it up again with a new phone. It works once, for 30 minutes.\n\n[Reset two-step verification]({reset_url})\n\n~ If you didn’t ask for this, ignore this email; nothing changes. Someone may know your password, so consider changing it.",
		'vars'     => [
			'reset_url' => 'The one-time reset link',
		],
		'required' => [ 'reset_url' ],
		'sample'   => [
			'reset_url' => home_url( '/?cic_2fa_reset=42&t=sample' ),
		],
	]
);
cic_email_def(
	'signin_password_reset',
	[
		'group'    => 'Sign-in',
		'label'    => 'Password reset',
		'to'       => 'The account’s owner, when they choose “Forgot password”',
		'subject'  => 'Reset your Careers & Industry password',
		'body'     => "# Reset your password\n\nChoose a new password for {email}. The link works once, for 2 hours.\n\n[Choose a new password]({reset_url})\n\n~ If you didn’t ask for this, ignore this email; your password stays the same.",
		'vars'     => [
			'email'     => 'Their email',
			'reset_url' => 'The one-time reset link',
		],
		'required' => [ 'reset_url' ],
		'sample'   => [
			'email'     => 'jordan@acme.example',
			'reset_url' => home_url( '/sign-in/?m=reset&u=42&t=sample' ),
		],
	]
);
cic_email_def(
	'signin_password_changed',
	[
		'group'   => 'Sign-in',
		'label'   => 'Password changed (by reset link)',
		'to'      => 'The account’s owner, after they choose a password from an emailed link',
		'subject' => 'Your Careers & Industry password was changed',
		'body'    => "# Your password was changed\n\nThe password for {email} was just changed. If this wasn’t you, reply to this email right away.",
		'vars'    => [
			'email' => 'Their email',
		],
		'sample'  => [
			'email' => 'jordan@acme.example',
		],
	]
);
cic_email_def(
	'signin_password_changed_account',
	[
		'group'   => 'Sign-in',
		'label'   => 'Password changed (from their account)',
		'to'      => 'The account’s owner, after they change their password in their account',
		'subject' => 'Your Careers & Industry password was changed',
		'body'    => "# Your password was changed\n\nIf this wasn’t you, reply to this email right away.",
	]
);
cic_email_def(
	'signin_2fa_changed',
	[
		'group'   => 'Sign-in',
		'label'   => 'Two-step verification changed',
		'to'      => 'The account’s owner, after they switch how they get codes',
		'subject' => 'Two-step verification changed on your Careers & Industry account',
		'body'    => "# Two-step verification changed\n\nYou now sign in with {method}. If this wasn’t you, reply to this email right away.",
		'vars'    => [
			'method' => 'How they now sign in (an authenticator app, a code sent by email)',
		],
		'sample'  => [
			'method' => 'an authenticator app',
		],
	]
);
/* ---------- REST: join, sign in, 2FA, password ---------- */
add_action(
	'rest_api_init',
	function () {
		$ns  = 'ci/v1';
		$pub = '__return_true';

		/* Create an account. */
		register_rest_route(
			$ns,
			'/auth/join',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$bot = cic_bot_check( $q, 'join', 8 );
					if ( is_wp_error( $bot ) ) {
						return $bot;
					}
					$invite = function_exists( 'cic_invite_find' ) ? cic_invite_find( (string) $q->get_param( 'invite' ) ) : null;
					if ( ! cic_ext_open() && ! $invite ) {
						return new WP_Error( 'cic_closed', 'Partner and alumni accounts open soon. For now, you need an invitation.', [ 'status' => 403 ] );
					}
					$d = [
						'role'     => sanitize_key( (string) $q->get_param( 'role' ) ),
						'first'    => sanitize_text_field( (string) $q->get_param( 'first' ) ),
						'last'     => sanitize_text_field( (string) $q->get_param( 'last' ) ),
						'email'    => strtolower( sanitize_email( (string) $q->get_param( 'email' ) ) ),
						'title'    => sanitize_text_field( (string) $q->get_param( 'title' ) ),
						'org'      => sanitize_text_field( (string) $q->get_param( 'org' ) ),
						'program'  => sanitize_key( (string) $q->get_param( 'program' ) ),
						'year'     => (int) $q->get_param( 'year' ),
						'password' => (string) $q->get_param( 'password' ),
						'invite'   => $invite ? $invite->id : 0,
					];
					$e = [];
					if ( ! isset( CIC_EXT_ROLES[ $d['role'] ] ) ) {
						$e['role'] = 'Choose the kind of account you need.';
					}
					if ( $d['first'] === '' ) {
						$e['first'] = 'Add your first name.';
					}
					if ( $d['last'] === '' ) {
						$e['last'] = 'Add your last name.';
					}
					if ( ! is_email( $d['email'] ) ) {
						$e['email'] = 'Add a valid email address.';
					} elseif ( preg_match( '/@([\w-]+\.)*illinois\.edu$/i', $d['email'] ) ) {
						$e['email'] = $d['role'] === 'alumni' ? 'Use a personal email. Your illinois.edu address stops working after you graduate.' : 'University staff and faculty sign in with their Illinois NetID instead.';
					}
					if ( in_array( $d['role'], [ 'employer', 'community' ], true ) ) {
						if ( $d['org'] === '' ) {
							$e['org'] = $d['role'] === 'employer' ? 'Add your company.' : 'Add your organization.';
						}
						if ( $d['title'] === '' ) {
							$e['title'] = 'Add your job title.';
						}
					}
					if ( $d['role'] === 'alumni' ) {
						if ( ! isset( CIC_ACCT_MAJORS[ $d['program'] ] ) ) {
							$e['program'] = 'Choose your program.';
						}
						$y = (int) wp_date( 'Y' );
						if ( $d['year'] < 1950 || $d['year'] > $y ) {
							$e['year'] = 'Choose your graduation year.';
						}
					}
					if ( ( $pp = cic_password_problem( $d['password'], $d['email'] ) ) !== '' ) {
						$e['password'] = $pp;
					}
					if ( ! $q->get_param( 'agree' ) ) {
						$e['agree'] = 'Agree to the privacy notice and terms of use to continue.';
					}
					if ( $invite && function_exists( 'cic_invite_allows' ) && ( $why = cic_invite_allows( $invite, $d ) ) !== '' ) {
						$e['email'] = $why;
					}
					if ( $e ) {
						return cic_bad( 'Check the highlighted fields.', $e );
					}
					$existing = get_user_by( 'email', $d['email'] );
					if ( $existing ) {
						// Don't reveal whether an address has an account; tell the owner instead (at most 3 a day to one address, as resend and forgot)
						if ( cic_send_cap( $d['email'], 'join' ) ) {
							cic_email( 'signin_already_have', $d['email'], [ 'signin_url' => cic_signin_url() ], [ 'system' => true ] );
						}
						return new WP_REST_Response(
							[
								'ok'    => true,
								'email' => $d['email'],
							],
							201
						);
					}
					// an invitation makes one account: parallel sign-ups with the same link can't both use it
					if ( $invite && function_exists( 'cic_invite_claim' ) && ! cic_invite_claim( $invite->id ) ) {
						return new WP_Error( 'cic_invite', 'This invitation has expired or was already used. Ask the person who invited you to send a new one.', [ 'status' => 409 ] );
					}
					$uid = cic_ext_create( $d );
					if ( is_wp_error( $uid ) ) {
						if ( $invite && function_exists( 'cic_invite_unclaim' ) ) {
							cic_invite_unclaim( $invite->id );
						}
						return cic_bad( 'Your account couldn’t be created. ' . $uid->get_error_message() );
					}
					return new WP_REST_Response(
						[
							'ok'    => true,
							'email' => $d['email'],
						],
						201
					);
				},
			]
		);

		/* Resend the confirmation email. */
		register_rest_route(
			$ns,
			'/auth/resend',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$bot = cic_bot_check( $q, 'resend', 6, false ); // a resend only ever goes to the address that signed up
					if ( is_wp_error( $bot ) ) {
						return $bot;
					}
					$email = sanitize_email( (string) $q->get_param( 'email' ) );
					$u     = get_user_by( 'email', $email );
					// same answer either way, but at most 3 resends a day to one address; queued, so it takes no longer than for no account
					if ( $u && cic_is_external( $u ) && ! get_user_meta( $u->ID, 'cic_email_ok', true ) && cic_send_cap( $email, 'resend' ) ) {
						cic_send_verify_email( $u->ID, true );
					}
					return new WP_REST_Response( [ 'ok' => true ], 200 );
				},
			]
		);

		/* Step 1: email + password. */
		register_rest_route(
			$ns,
			'/auth/signin',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$bot = cic_bot_check( $q, 'signin', 30 );
					if ( is_wp_error( $bot ) ) {
						return $bot;
					}
					$email = sanitize_email( (string) $q->get_param( 'email' ) );
					$pw    = (string) $q->get_param( 'password' );
					$bad   = new WP_Error( 'cic_signin', 'That email and password don’t match.', [ 'status' => 401 ] );
					// Illinois addresses always use NetID; that's said from the address alone, so it doesn't reveal who has an account.
					if ( preg_match( '/@([\w-]+\.)*illinois\.edu$/i', $email ) ) { // as Join refuses them, subdomains included
						return new WP_Error( 'cic_signin', 'Illinois addresses sign in with NetID. Use “Sign in with Illinois NetID”.', [ 'status' => 400 ] );
					}
					$u = $email ? get_user_by( 'email', $email ) : null;
					// one address's tries are counted one at a time, so parallel guesses can't all read the same count
					$lk = cic_fails_lock( $email );
					if ( ! cic_lock( $lk ) ) {
						return new WP_Error( 'cic_locked', 'Too many tries. Wait 15 minutes, or reset your password.', [ 'status' => 429 ] );
					}
					try {
						if ( ! $u ) {
							// An unknown email gets exactly what an account would: the same password check (so the same timing) and,
							// after five tries, the same "too many tries", so neither answer tells anyone whether the account exists.
							$k = 'cic_nf_' . md5( strtolower( $email ) );
							$n = (int) get_transient( $k );
							if ( $n >= 5 ) {
								return new WP_Error( 'cic_locked', 'Too many tries. Wait 15 minutes, or reset your password.', [ 'status' => 429 ] );
							}
							wp_check_password( $pw, cic_dummy_hash() );
							set_transient( $k, $n + 1, 15 * MINUTE_IN_SECONDS );
							return $bad;
						}
						if ( cic_lock_active( $u->ID ) ) {
							return new WP_Error( 'cic_locked', 'Too many tries. Wait 15 minutes, or reset your password.', [ 'status' => 429 ] );
						}
						if ( ! wp_check_password( $pw, $u->user_pass, $u->ID ) ) {
							cic_lock_hit( $u->ID );
							return $bad; }
					} finally {
						cic_unlock( $lk );
					}
					// Staff and NetID accounts don't sign in here. Only said after the right password, so it doesn't reveal that the account exists.
					if ( ! cic_is_external( $u ) ) {
						return new WP_Error( 'cic_signin', 'Use “Sign in with a site account” at the bottom of this page.', [ 'status' => 400 ] );
					}
					if ( ! get_user_meta( $u->ID, 'cic_email_ok', true ) ) {
						return new WP_Error(
							'cic_unverified',
							'Confirm your email first. We sent you a link when you signed up.',
							[
								'status'     => 403,
								'unverified' => true,
							]
						);
					}
					$m = cic_2fa_method( $u->ID );
					cic_lc_put(
						[
							'uid'      => $u->ID,
							'remember' => (bool) $q->get_param( 'remember' ),
							'step'     => $m ? 'verify' : 'setup',
						]
					);
					if ( $m === 'email' ) {
						cic_email_code_send( $u->ID );
					}
					return new WP_REST_Response(
						[
							'ok'     => true,
							'step'   => $m ? 'verify' : 'setup',
							'method' => $m,
							'email'  => preg_replace( '/(?<=.).(?=[^@]*@)/', '•', $u->user_email ),
						],
						200
					);
				},
			]
		);

		/* Step 2: the code (authenticator app or email). */
		register_rest_route(
			$ns,
			'/auth/verify',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$c = cic_lc_get();
					if ( ! $c || $c['step'] !== 'verify' ) {
						return new WP_Error(
							'cic_expired',
							'Your sign-in timed out. Start again.',
							[
								'status'  => 401,
								'restart' => true,
							]
						);
					}
					$uid = (int) $c['uid'];
					$vu  = get_userdata( $uid );
					$lk  = cic_fails_lock( $vu ? $vu->user_email : (string) $uid );
					if ( ! cic_lock( $lk ) ) {
						return new WP_Error(
							'cic_locked',
							'Too many tries. Wait 15 minutes and start again.',
							[
								'status'  => 429,
								'restart' => true,
							]
						);
					}
					try {
						if ( cic_lock_active( $uid ) ) {
							return new WP_Error(
								'cic_locked',
								'Too many tries. Wait 15 minutes and start again.',
								[
									'status'  => 429,
									'restart' => true,
								]
							);
						}
						$code = (string) $q->get_param( 'code' );
						$use  = (string) $q->get_param( 'method' ) === 'email' ? 'email' : cic_2fa_method( $uid );
						$ok   = false;
						if ( $use === 'app' ) {
							$s = cic_totp_check( cic_unseal( get_user_meta( $uid, 'cic_2fa_secret', true ) ), $code, (int) get_user_meta( $uid, 'cic_2fa_step', true ) );
							if ( $s !== false ) {
								update_user_meta( $uid, 'cic_2fa_step', $s );
								$ok = true; }
						} else {
							$ok = cic_email_code_check( $uid, $code );
						}
						if ( ! $ok ) {
							cic_lock_hit( $uid );
							return cic_bad( 'That code didn’t work. Check it and try again.', [ 'code' => 'That code didn’t work.' ] ); }
					} finally {
						cic_unlock( $lk );
					}
					return cic_ext_signin_done( $uid, ! empty( $c['remember'] ) );
				},
			]
		);

		/* Use an emailed code instead (the authenticator app's fallback), or send a new one. */
		register_rest_route(
			$ns,
			'/auth/email-code',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$c = cic_lc_get();
					if ( ! $c ) {
						return new WP_Error(
							'cic_expired',
							'Your sign-in timed out. Start again.',
							[
								'status'  => 401,
								'restart' => true,
							]
						);
					}
					if ( ! cic_rate_ok( 'ecode', 5, HOUR_IN_SECONDS, (int) $c['uid'] ) ) {
						return new WP_Error( 'cic_rate', 'Too many codes sent. Try again in an hour.', [ 'status' => 429 ] );
					}
					cic_email_code_send( (int) $c['uid'], $c['step'] === 'setup' ? 'set up two-step verification' : 'sign in' );
					return new WP_REST_Response( [ 'ok' => true ], 200 );
				},
			]
		);

		/* First sign-in: set up 2FA. method=app returns a key and QR; method=email sends a code. */
		register_rest_route(
			$ns,
			'/auth/setup',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$c = cic_lc_get();
					if ( ! $c || $c['step'] !== 'setup' ) {
						return new WP_Error(
							'cic_expired',
							'Your sign-in timed out. Start again.',
							[
								'status'  => 401,
								'restart' => true,
							]
						);
					}
					$uid = (int) $c['uid'];
					$u   = get_userdata( $uid );
					if ( (string) $q->get_param( 'method' ) === 'email' ) {
						if ( ! cic_rate_ok( 'ecode', 5, HOUR_IN_SECONDS, $uid ) ) {
							return new WP_Error( 'cic_rate', 'Too many codes sent. Try again in an hour.', [ 'status' => 429 ] );
						}
						$c['pending'] = 'email';
						cic_lc_put( $c );
						cic_email_code_send( $uid, 'set up two-step verification' );
						return new WP_REST_Response(
							[
								'ok'     => true,
								'method' => 'email',
							],
							200
						);
					}
					$secret = cic_b32_encode( random_bytes( 20 ) );
					$sealed = cic_seal( $secret );
					if ( '' === $sealed ) {
						return cic_bad( CIC_2FA_NO_SEAL );
					}
					$c['pending'] = 'app';
					$c['secret']  = $sealed;
					cic_lc_put( $c );
					return new WP_REST_Response(
						[
							'ok'     => true,
							'method' => 'app',
							'secret' => trim( chunk_split( $secret, 4, ' ' ) ),
							'uri'    => cic_totp_uri( $secret, $u->user_email ),
						],
						200
					);
				},
			]
		);
		register_rest_route(
			$ns,
			'/auth/setup/confirm',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$c = cic_lc_get();
					if ( ! $c || $c['step'] !== 'setup' || empty( $c['pending'] ) ) {
						return new WP_Error(
							'cic_expired',
							'Your sign-in timed out. Start again.',
							[
								'status'  => 401,
								'restart' => true,
							]
						);
					}
					$uid  = (int) $c['uid'];
					$code = (string) $q->get_param( 'code' );
					if ( $c['pending'] === 'app' ) {
						$secret = cic_unseal( $c['secret'] );
						$s      = cic_totp_check( $secret, $code );
						if ( $s === false ) {
							return cic_bad( 'That code didn’t match. Check the time on your phone is set automatically, then try the newest code.', [ 'code' => 'That code didn’t match.' ] );
						}
						$sealed = cic_seal( $secret );
						if ( '' === $sealed ) {
							return cic_bad( CIC_2FA_NO_SEAL );
						}
						update_user_meta( $uid, 'cic_2fa_secret', $sealed );
						update_user_meta( $uid, 'cic_2fa_step', $s );
						update_user_meta( $uid, 'cic_2fa', 'app' );
					} else {
						if ( ! cic_email_code_check( $uid, $code ) ) {
							return cic_bad( 'That code didn’t work. Check it, or send a new one.', [ 'code' => 'That code didn’t work.' ] );
						}
						update_user_meta( $uid, 'cic_2fa', 'email' );
						delete_user_meta( $uid, 'cic_2fa_secret' );
					}
					cic_log( '2fa_setup', $uid, $c['pending'] === 'app' ? 'Authenticator app' : 'Email codes', $uid );
					return cic_ext_signin_done( $uid, ! empty( $c['remember'] ) );
				},
			]
		);

		/* Lost 2FA device: email a reset link (30 minutes, works once). */
		register_rest_route(
			$ns,
			'/auth/lost-2fa',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$c = cic_lc_get();
					if ( ! $c ) {
						return new WP_Error(
							'cic_expired',
							'Sign in with your password first, then choose “Lost your phone?”.',
							[
								'status'  => 401,
								'restart' => true,
							]
						);
					}
					if ( ! cic_rate_ok( 'lost2fa', 3, HOUR_IN_SECONDS, (int) $c['uid'] ) ) {
						return new WP_Error( 'cic_rate', 'A reset link was already sent. Check your email.', [ 'status' => 429 ] );
					}
					$u = get_userdata( (int) $c['uid'] );
					$t = cic_link_make( $u->ID, '2fa', 30 * MINUTE_IN_SECONDS );
					cic_email(
						'signin_2fa_reset_link',
						$u->user_email,
						[
							'reset_url' => add_query_arg(
								[
									'cic_2fa_reset' => $u->ID,
									't'             => $t,
								],
								home_url( '/' )
							),
						],
						[ 'system' => true ]
					);
					cic_log( '2fa_reset_sent', $u->ID, '', $u->ID );
					cic_lc_end();
					return new WP_REST_Response( [ 'ok' => true ], 200 );
				},
			]
		);

		/* Forgot password: email a reset link (2 hours, works once). Same answer whether or not the email has an account. */
		register_rest_route(
			$ns,
			'/auth/forgot',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$bot = cic_bot_check( $q, 'forgot', 6 );
					if ( is_wp_error( $bot ) ) {
						return $bot;
					}
					$u = get_user_by( 'email', sanitize_email( (string) $q->get_param( 'email' ) ) );
					// A link sent under 10 minutes ago is kept (asking again soon doesn't void it; after that a new one replaces it),
					// at most 3 a day go to one address, and the email is queued, so the answer takes no longer than for an email with no account.
					$live = $u ? cic_umeta_arr( $u->ID, 'cic_link_pw' ) : [];
					if ( $u && cic_is_external( $u ) && ! cic_pw_link_keep( $live, time() ) && cic_send_cap( $u->user_email, 'forgot' ) ) {
						$t = cic_link_make( $u->ID, 'pw', CIC_PW_LINK_TTL );
						cic_email_queue(
							'signin_password_reset',
							$u->user_email,
							[
								'email'     => $u->user_email,
								'reset_url' => add_query_arg(
									[
										'm' => 'reset',
										'u' => $u->ID,
										't' => $t,
									],
									cic_signin_url()
								),
							],
							[ 'system' => true ]
						);
						cic_log( 'password_reset_sent', $u->ID, '', $u->ID );
					}
					return new WP_REST_Response( [ 'ok' => true ], 200 );
				},
			]
		);
		register_rest_route(
			$ns,
			'/auth/reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => function ( WP_REST_Request $q ) {
					$bot = cic_bot_check( $q, 'reset', 10 );
					if ( is_wp_error( $bot ) ) {
						return $bot;
					}
					$uid = absint( $q->get_param( 'u' ) );
					$t   = (string) $q->get_param( 't' );
					$pw  = (string) $q->get_param( 'password' );
					// 'welcome' = the link a converted alum gets in June (14 days); it also confirms their email.
					$purpose = (string) $q->get_param( 'p' ) === 'welcome' ? 'welcome' : 'pw';
					if ( ! $uid || ! cic_is_external( $uid ) || ! cic_link_use( $uid, $purpose, $t, false ) ) {
						return cic_bad( 'This link has expired. Use “Forgot password” to get a new one.' );
					}
					$u = get_userdata( $uid );
					if ( ( $pp = cic_password_problem( $pw, $u->user_email ) ) !== '' ) {
						return cic_bad( $pp, [ 'password' => $pp ] );
					}
					if ( ! cic_link_use( $uid, $purpose, $t ) ) { // used up by a parallel request since the check above
						return cic_bad( 'This link has expired. Use “Forgot password” to get a new one.' );
					}
					wp_set_password( $pw, $uid );
					cic_lock_clear( $uid );
					if ( $purpose === 'welcome' && ! get_user_meta( $uid, 'cic_email_ok', true ) ) {
						update_user_meta( $uid, 'cic_email_ok', time() );
						cic_log( 'email_confirmed', $uid, 'By the alumni welcome link', $uid ); }
					cic_email( 'signin_password_changed', $u->user_email, [ 'email' => $u->user_email ], [ 'system' => true ] );
					cic_log( 'password_changed', $uid, 'By reset link', $uid );
					return new WP_REST_Response( [ 'ok' => true ], 200 );
				},
			]
		);

		/* Signed in: change password, or switch 2FA method. */
		register_rest_route(
			$ns,
			'/me/password',
			[
				'methods'             => 'POST',
				'permission_callback' => fn() => is_user_logged_in(),
				'callback'            => function ( WP_REST_Request $q ) {
					$u = wp_get_current_user();
					if ( ! cic_is_external( $u ) ) {
						return cic_bad( 'NetID passwords are changed through Illinois.' );
					}
					$cur = cic_current_pw_check( $u, (string) $q->get_param( 'current' ) );
					if ( is_wp_error( $cur ) ) {
						return $cur;
					}
					if ( ! $cur ) {
						return cic_bad( 'Your current password isn’t right.', [ 'current' => 'That isn’t your current password.' ] );
					}
					$pw = (string) $q->get_param( 'password' );
					if ( ( $pp = cic_password_problem( $pw, $u->user_email ) ) !== '' ) {
						return cic_bad( $pp, [ 'password' => $pp ] );
					}
					wp_set_password( $pw, $u->ID );
					if ( ! defined( 'CIC_EXT_LOGIN' ) ) {
						define( 'CIC_EXT_LOGIN', true );
					}
					// wp_set_password signs out every session; sign this one back in, and give the page a nonce for the new session.
					add_action(
						'set_logged_in_cookie',
						function ( $c ) {
							$_COOKIE[ LOGGED_IN_COOKIE ] = $c;
						}
					);
					wp_set_current_user( $u->ID );
					wp_set_auth_cookie( $u->ID, false, is_ssl() );
					cic_email( 'signin_password_changed_account', $u->user_email, [], [ 'system' => true ] );
					cic_log( 'password_changed', $u->ID );
					return new WP_REST_Response(
						[
							'ok'    => true,
							'nonce' => wp_create_nonce( 'wp_rest' ),
						],
						200
					);
				},
			]
		);
		register_rest_route(
			$ns,
			'/me/2fa',
			[
				'methods'             => 'POST',
				'permission_callback' => fn() => is_user_logged_in(),
				'callback'            => function ( WP_REST_Request $q ) {
					$u = wp_get_current_user();
					if ( ! cic_is_external( $u ) ) {
						return cic_bad( 'NetID accounts use Illinois two-factor (Duo).' );
					}
					$step = (string) $q->get_param( 'step' );
					if ( $step === 'start' ) {
						$cur = cic_current_pw_check( $u, (string) $q->get_param( 'current' ) );
						if ( is_wp_error( $cur ) ) {
							return $cur;
						}
						if ( ! $cur ) {
							return cic_bad( 'Your password isn’t right.', [ 'current' => 'That isn’t your password.' ] );
						}
						$m = (string) $q->get_param( 'method' ) === 'email' ? 'email' : 'app';
						if ( $m === 'email' ) {
							if ( ! cic_rate_ok( 'ecode', 5, HOUR_IN_SECONDS, $u->ID ) ) {
								return new WP_Error( 'cic_rate', 'Too many codes sent. Try again in an hour.', [ 'status' => 429 ] );
							}
							update_user_meta(
								$u->ID,
								'cic_2fa_new',
								[
									'm'   => 'email',
									'exp' => time() + 900,
								]
							);
							cic_email_code_send( $u->ID, 'switch to email codes' );
							return new WP_REST_Response(
								[
									'ok'     => true,
									'method' => 'email',
								],
								200
							); }
						$secret = cic_b32_encode( random_bytes( 20 ) );
						$sealed = cic_seal( $secret );
						if ( '' === $sealed ) {
							return cic_bad( CIC_2FA_NO_SEAL );
						}
						update_user_meta(
							$u->ID,
							'cic_2fa_new',
							[
								'm'   => 'app',
								's'   => $sealed,
								'exp' => time() + 900,
							]
						);
						return new WP_REST_Response(
							[
								'ok'     => true,
								'method' => 'app',
								'secret' => trim( chunk_split( $secret, 4, ' ' ) ),
								'uri'    => cic_totp_uri( $secret, $u->user_email ),
							],
							200
						);
					}
					$n = cic_umeta_arr( $u->ID, 'cic_2fa_new' );
					if ( ! $n || $n['exp'] < time() ) {
						return cic_bad( 'That took too long. Start again.' );
					}
					$code = (string) $q->get_param( 'code' );
					if ( $n['m'] === 'app' ) {
						$secret = cic_unseal( $n['s'] );
						$s      = cic_totp_check( $secret, $code );
						if ( $s === false ) {
							return cic_bad( 'That code didn’t match.', [ 'code' => 'That code didn’t match.' ] );
						}
						$sealed = cic_seal( $secret );
						if ( '' === $sealed ) {
							return cic_bad( CIC_2FA_NO_SEAL );
						}
						update_user_meta( $u->ID, 'cic_2fa_secret', $sealed );
						update_user_meta( $u->ID, 'cic_2fa_step', $s );
						update_user_meta( $u->ID, 'cic_2fa', 'app' );
					} else {
						if ( ! cic_email_code_check( $u->ID, $code ) ) {
							return cic_bad( 'That code didn’t work.', [ 'code' => 'That code didn’t work.' ] );
						}
						update_user_meta( $u->ID, 'cic_2fa', 'email' );
						delete_user_meta( $u->ID, 'cic_2fa_secret' );
					}
					delete_user_meta( $u->ID, 'cic_2fa_new' );
					cic_email( 'signin_2fa_changed', $u->user_email, [ 'method' => $n['m'] === 'app' ? 'an authenticator app' : 'a code sent by email' ], [ 'system' => true ] );
					cic_log( '2fa_setup', $u->ID, $n['m'] === 'app' ? 'Switched to authenticator app' : 'Switched to email codes' );
					return cic_ok( $u->ID );
				},
			]
		);
	}
);

/* Unconfirmed sign-ups older than 7 days are removed (bots and abandoned forms never reach the queue). */
add_action(
	'cic_acct_daily',
	function () {
		$ids = get_users(
			[
				'role'       => 'ci_pending',
				'meta_key'   => 'cic_status',
				'meta_value' => 'unverified',
				'fields'     => 'ID',
				'number'     => 200,
			]
		);
		if ( ! $ids ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $ids as $uid ) {
			$u = get_userdata( $uid );
			if ( $u && ! get_user_meta( $uid, 'cic_email_ok', true ) && strtotime( $u->user_registered . ' UTC' ) < time() - 7 * DAY_IN_SECONDS ) {
				wp_delete_user( $uid );
			}
		}
	}
);
