<?php
/**
 * Coming Soon mode: while it is on (Settings › Accounts › Coming soon, option cic_acct['soon']), only Approved accounts,
 * Administrators and Editors can use the site. Everyone else sees a coming-soon page with a link to sign in.
 *
 * This file holds the setting's reader, the rule for who is let in, and the rules for the addresses that carry a token
 * (which to strip before an address is passed on, and which link kind a request is), the coming-soon page, the page
 * gate that sends it (cic_soon_gate(), first on template_redirect), the trim of window.CI on the pages it lets
 * through (cic_soon_front_data()), the REST gate (cic_soon_rest_gate(), first on rest_pre_dispatch) with its table of
 * routes (cic_soon_rest_routes()), and no-store on every REST answer while the mode is on (cic_soon_rest_no_store()).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** PURE. Whether Coming Soon mode is on in the account settings $opts (cic_acct_opts()). */
function cic_soon_is_on( array $opts ): bool {
	return ! empty( $opts['soon'] );
}

/** Whether Coming Soon mode is on. */
function cic_soon_on(): bool {
	return cic_soon_is_on( cic_acct_opts() );
}

/** PURE. Whether an account with status $status (cic_user_status()) is let in: Approved, or able to edit posts (Editors). */
function cic_soon_admits( string $status, bool $can_edit ): bool {
	return 'approved' === $status || $can_edit;
}

/**
 * Whether $user (a WP_User, a user id, or null/0 for no one) is let in while Coming Soon mode is on: an Approved account
 * (Administrators are always Approved) or one that can edit posts. No user is never let in.
 */
function cic_soon_lets_in( $user ): bool {
	if ( $user instanceof WP_User ) {
		$u = $user;
	} elseif ( is_numeric( $user ) && (int) $user > 0 ) {
		$u = get_userdata( (int) $user );
	} else {
		$u = null;
	}
	if ( ! $u ) {
		return false;
	}
	return cic_soon_admits( (string) cic_user_status( $u ), (bool) user_can( $u, 'edit_posts' ) );
}

/**
 * PURE. $url without its fragment and without any parameter that carries a token or a private link's identity (r, t,
 * survey, w, sig, rep, panel, optout, do, rs, rv, s, e, slot, ci_snapshot, and every name starting cic_), so the
 * address can be passed on through sign-in (S21). Every other parameter is kept as written. A parameter's name is read
 * as PHP reads it into $_GET (by parse_str: t[] is t, cic.x and cic[x are cic_x, a NUL ends it), so no spelling of a
 * token parameter survives.
 * $url comes back unchanged when it can't be parsed.
 */
function cic_soon_back( string $url ): string {
	$p = wp_parse_url( $url );
	if ( ! is_array( $p ) ) {
		return $url;
	}
	$out = '';
	if ( isset( $p['scheme'] ) ) {
		$out .= $p['scheme'] . ':';
	}
	if ( isset( $p['host'] ) ) {
		$out .= '//';
		if ( isset( $p['user'] ) ) {
			$out .= $p['user'] . ( isset( $p['pass'] ) ? ':' . $p['pass'] : '' ) . '@';
		}
		$out .= $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	}
	$out .= $p['path'] ?? '';
	$drop = [ 'r', 't', 'survey', 'w', 'sig', 'rep', 'panel', 'optout', 'do', 'rs', 'rv', 's', 'e', 'slot', 'ci_snapshot' ];
	$keep = [];
	foreach ( explode( '&', (string) ( $p['query'] ?? '' ) ) as $pair ) {
		if ( '' === $pair ) {
			continue;
		}
		parse_str( $pair, $one ); // the name PHP gives this pair in $_GET (t[], t%00, cic.x and cic[x all count)
		$name = (string) array_key_first( $one );
		if ( in_array( $name, $drop, true ) || 0 === strpos( $name, 'cic_' ) ) {
			continue;
		}
		$keep[] = $pair;
	}
	return $keep ? $out . '?' . implode( '&', $keep ) : $out;
}

/**
 * PURE. Whether the query $get ($_GET) is one of the links the emails build on the home page, each checked by its own
 * handler: cic_verify, cic_pemail, cic_empmail, cic_2fa_reset, cic_adv or cic_file with a value.
 */
function cic_soon_handler_link( array $get ): bool {
	foreach ( [ 'cic_verify', 'cic_pemail', 'cic_empmail', 'cic_2fa_reset', 'cic_adv', 'cic_file' ] as $k ) {
		if ( ! empty( $get[ $k ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * PURE. Which page-drawn private link the query $get ($_GET) is: 'reviewer' (r and t), 'rev-survey' (survey, w and t),
 * 'expo-survey' (survey and sig, no w), 'rep' (rep and t), 'panel' (panel, do and sig), 'optout' (optout and sig), or ''.
 * rev-survey is tested before reviewer, since both carry t.
 */
function cic_soon_link_kind( array $get ): string {
	$has = function ( array $keys ) use ( $get ): bool {
		foreach ( $keys as $k ) {
			if ( ! isset( $get[ $k ] ) ) {
				return false;
			}
		}
		return true;
	};
	if ( $has( [ 'survey', 'w', 't' ] ) ) {
		return 'rev-survey';
	}
	if ( $has( [ 'r', 't' ] ) ) {
		return 'reviewer';
	}
	if ( $has( [ 'survey', 'sig' ] ) && ! isset( $get['w'] ) ) {
		return 'expo-survey';
	}
	if ( $has( [ 'rep', 't' ] ) ) {
		return 'rep';
	}
	if ( $has( [ 'panel', 'do', 'sig' ] ) ) {
		return 'panel';
	}
	if ( $has( [ 'optout', 'sig' ] ) ) {
		return 'optout';
	}
	return '';
}

/**
 * PURE. Whether the query $get ($_GET) asks for other content than the page at its address: p, page_id, name, pagename,
 * post_type, attachment, attachment_id, subpost, subpost_id, author or author_name, with any value. On an open page
 * WordPress keeps that page but redirect_canonical sends the visitor on to the other post's address, so the gate treats
 * such a request as any other page.
 */
function cic_soon_other_query( array $get ): bool {
	foreach ( [ 'p', 'page_id', 'name', 'pagename', 'post_type', 'attachment', 'attachment_id', 'subpost', 'subpost_id', 'author', 'author_name' ] as $k ) {
		if ( isset( $get[ $k ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * PURE. The window.CI keys (ci_front_data()) kept on a page the gate lets through to someone not let in: the page
 * addresses and REST base (routes, rest, home), the REST nonce of a signed-in account (nonce), the page's own title,
 * view, blocks and wording (page, view, version, blocks, text), and the account settings and the signed-in person
 * (acct, me), which Sign In, Create an Account and the account page read. Nothing else: no Expo, site data, Events,
 * menu, advising or Review Event data.
 */
function cic_soon_front_keys(): array {
	return [ 'routes', 'rest', 'home', 'nonce', 'page', 'acct', 'me', 'view', 'version', 'text', 'blocks' ];
}

/**
 * ci_front_data (at 100, after the snapshot filter at 99): while Coming Soon mode is on, a page drawn for someone not let
 * in (an open page, or their own account page) keeps only cic_soon_front_keys(). Unchanged while the mode is off, for
 * someone let in, and on a private link that checks out (cic_soon_link_ok()), whose page needs its own data.
 */
function cic_soon_front_data( array $data ): array {
	if ( ! cic_soon_on() || cic_soon_lets_in( get_current_user_id() ) || cic_soon_link_ok() ) {
		return $data;
	}
	return array_intersect_key( $data, array_flip( cic_soon_front_keys() ) );
}
add_filter( 'ci_front_data', 'cic_soon_front_data', 100 );

/** The Industry Relations email address on the coming-soon page: Advising's notify address, else the site's admin email. */
function cic_soon_ir_email(): string {
	if ( function_exists( 'cic_adv_opts' ) ) {
		$n = (string) ( cic_adv_opts()['notify'] ?? '' );
		if ( '' !== $n ) {
			return $n;
		}
	}
	return (string) get_option( 'admin_email' );
}

/**
 * PURE. The whole coming-soon document: one centered card with the lockup, the heading, a line for the person, one
 * button and the Industry Relations contact line. No script, no page content and no window.CI.
 * $v: signed_in (bool: the Sign out version, for a signed-in account that isn't let in, else the Sign in version),
 * signin_url, logout_url, ir_email (strings), head (trusted <link>/<style> markup for the theme's CSS, may be '') and
 * logo (trusted lockup SVG markup, may be '').
 */
function cic_soon_page_html( array $v ): string {
	$signed_in = ! empty( $v['signed_in'] );
	$email     = (string) ( $v['ir_email'] ?? '' );
	$body      = $signed_in
		? 'Your account is waiting for approval. Once Industry Relations approves it, you can use the site.'
		: 'Industry Relations &amp; Careers is testing the site with a small group first. If you’re part of the pilot, sign in to continue.';
	$button    = $signed_in
		? '<a class="btn solid" href="' . esc_url( (string) ( $v['logout_url'] ?? '' ) ) . '">Sign out</a>'
		: '<a class="btn solid" href="' . esc_url( (string) ( $v['signin_url'] ?? '' ) ) . '">Sign in</a>';
	$css       = 'body{margin:0}'
		. '.cs-page{box-sizing:border-box;min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;padding:var(--space-5,24px) var(--space-4,16px);background:var(--paper,#f8f6f2);color:var(--ink,#13294b);font-family:var(--font-sans,"Helvetica Neue",Arial,sans-serif)}'
		. '.cs-card{box-sizing:border-box;width:100%;max-width:560px;padding:var(--space-6,32px) var(--space-5,24px);background:var(--card,#fff);border:var(--rule-hair,1px) solid var(--rule,#cdd2da);border-radius:var(--radius-md,16px);text-align:center;overflow-wrap:anywhere}'
		. '.cs-logo{display:flex;justify-content:center;margin:0 0 var(--space-5,24px);color:var(--ink,#13294b)}'
		. '.cs-logo .lockup{max-width:100%;height:auto}'
		. '.cs-card h1{margin:0 0 var(--space-4,16px);font:600 clamp(26px,6vw,36px)/1.15 var(--font-display,Georgia,serif);color:var(--ink,#13294b)}'
		. '.cs-body{margin:0 0 var(--space-5,24px);font-size:17px;line-height:1.55;color:var(--slate,#34476a)}'
		. '.cs-contact{margin:var(--space-5,24px) 0 0;font-size:15px;line-height:1.5;color:var(--slate,#34476a)}'
		. '.cs-contact a{color:var(--orange-ink,#c84500);text-decoration:underline}'
		. '.cs-card a:focus-visible{outline:var(--focus-width,3px) solid var(--focus,#c84500);outline-offset:3px}';
	return '<!DOCTYPE html>' . "\n"
		. '<html lang="en"><head><meta charset="UTF-8">'
		. '<meta name="viewport" content="width=device-width, initial-scale=1">'
		. '<meta name="robots" content="noindex">'
		. '<title>Coming soon · Careers &amp; Industry</title>'
		. (string) ( $v['head'] ?? '' )
		. '<style>' . $css . '</style>'
		. '</head><body><div class="cs-page"><main class="cs-card">'
		. '<div class="cs-logo">' . (string) ( $v['logo'] ?? '' ) . '</div>'
		. '<h1>The new Careers &amp; Industry site is coming soon</h1>'
		. '<p class="cs-body">' . $body . '</p>'
		. $button
		. '<p class="cs-contact">Questions? Email Industry Relations at <a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>.</p>'
		. '</main></div></body></html>' . "\n";
}

/**
 * Sends the coming-soon page and stops: status 200, no-store (cic_no_store()), noindex. The theme's fonts, site CSS,
 * tokens and lockup are used when the theme is active. The Sign in button carries the requested address as to= with
 * every token parameter removed (cic_soon_back()) and only when it is one of this site's addresses
 * (wp_validate_redirect()); the home page with no query left carries no to=.
 */
function cic_soon_render(): void {
	$head = '';
	if ( function_exists( 'ci_has_local_inter' ) && ! ci_has_local_inter() ) {
		$head .= '<link rel="stylesheet" href="' . esc_url( 'https://fonts.googleapis.com/css2?family=Inter+Tight:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap' ) . '">';
	}
	if ( function_exists( 'ci_asset' ) ) {
		$a     = ci_asset( 'assets/css/fonts.css' );
		$head .= '<link rel="stylesheet" href="' . esc_url( add_query_arg( 'ver', $a[1], $a[0] ) ) . '">';
	}
	$inline = '';
	if ( function_exists( 'ci_has_local_inter' ) && function_exists( 'ci_local_inter_css' ) && ci_has_local_inter() ) {
		$inline .= ci_local_inter_css();
	}
	if ( function_exists( 'ci_tokens_css' ) ) {
		$inline .= ci_tokens_css();
	}
	if ( '' !== $inline ) {
		$head .= '<style>' . $inline . '</style>';
	}
	if ( function_exists( 'ci_asset' ) ) {
		$a     = ci_asset( 'assets/css/site.css' );
		$head .= '<link rel="stylesheet" href="' . esc_url( add_query_arg( 'ver', $a[1], $a[0] ) ) . '">';
	}
	$logo = function_exists( 'ci_lockup' ) ? ci_lockup( 'lockup', 36 ) : '';

	$here   = ( is_ssl() ? 'https://' : 'http://' ) . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
	$back   = (string) wp_validate_redirect( cic_soon_back( $here ), '' );
	$signin = cic_signin_url();
	if ( '' !== $back && trailingslashit( $back ) !== trailingslashit( home_url( '/' ) ) ) {
		$signin = add_query_arg( 'to', rawurlencode( $back ), $signin );
	}

	status_header( 200 );
	header( 'Content-Type: text/html; charset=UTF-8' );
	cic_no_store();
	header( 'X-Robots-Tag: noindex, nofollow' );
	echo cic_soon_page_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value from outside is escaped inside; head and logo are the theme's own markup
		[
			'signed_in'  => is_user_logged_in(),
			'signin_url' => $signin,
			'logout_url' => wp_logout_url( home_url( '/' ) ),
			'ir_email'   => cic_soon_ir_email(),
			'head'       => $head,
			'logo'       => $logo,
		]
	);
	exit;
}

/**
 * Whether this request is a page-drawn private link that checks out, on its own kind of page: a Reviewer's link on the
 * page of that Reviewer's own Review Event, or a Session Survey link on the page of the Review Event its Review Session
 * belongs to (the token or signature its page checks; the page is an Event's single page showing its own Review Event,
 * cic_event_rev(), or the Reviews page with a live Review Event, cic_rev_requested()), an Expo survey, a
 * Representative's link, a Panelist's invitation or an Expo opt-out on the Expo page or a page under it. Only the
 * checks run: nothing is answered or changed. A missing check function, a value sent as a list, a link on another kind
 * of page and a Reviewer or survey link on another Review Event's page (or an Event with none) all fail.
 */
function cic_soon_link_ok(): bool {
	$kind = cic_soon_link_kind( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a signed link, checked below
	$need = [
		'reviewer'    => [ 'r', 't' ],
		'rev-survey'  => [ 'survey', 'w', 't' ],
		'expo-survey' => [ 'survey', 'sig' ],
		'rep'         => [ 'rep', 't' ],
		'panel'       => [ 'panel', 'do', 'sig' ],
		'optout'      => [ 'optout', 'sig' ],
	];
	if ( ! isset( $need[ $kind ] ) ) {
		return false;
	}
	$v = [];
	foreach ( $need[ $kind ] as $k ) {
		if ( ! isset( $_GET[ $k ] ) || ! is_string( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}
		$v[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	if ( 'reviewer' === $kind || 'rev-survey' === $kind ) {
		// the Review Event on this page: an Event's own (cic_event_rev()) on its single page, or a live Review Event
		// (cic_rev_requested()) on the Reviews page; any other page has none
		$rp   = function_exists( 'cic_rev_page' ) ? cic_rev_page() : null;
		$here = null;
		if ( is_singular( 'ci_event' ) ) {
			$here = function_exists( 'cic_event_rev' ) ? cic_event_rev( (int) get_queried_object_id() ) : null;
		} elseif ( $rp && function_exists( 'cic_rev_requested' ) && (int) get_queried_object_id() === (int) $rp[0] ) {
			$here = cic_rev_requested();
		}
		if ( ! is_array( $here ) || '' === (string) $here['id'] ) {
			return false;
		}
		if ( 'reviewer' === $kind ) {
			// only the Reviewer's own Review Event's page; then the token alone (uid 0, so nothing is claimed: opening a page
			// never writes), or a sign-up this account already owns
			$rid = absint( $v['r'] );
			$r   = function_exists( 'cic_rev_reviewer' ) ? cic_rev_reviewer( $rid ) : null;
			if ( ! is_array( $r ) || (string) $r['event_id'] !== (string) $here['id'] ) {
				return false;
			}
			$uid = get_current_user_id();
			if ( function_exists( 'cic_rev_reviewer_can' ) && cic_rev_reviewer_can( $rid, 0, $v['t'] ) ) {
				return true;
			}
			return $uid > 0 && (int) $r['user_id'] === $uid;
		}
		// only the page of the Review Event the survey's Review Session belongs to; then its signature
		$sid = absint( $v['survey'] );
		$s   = function_exists( 'cic_rev_session' ) ? cic_rev_session( $sid ) : null;
		if ( ! is_array( $s ) || (string) $s['event_id'] !== (string) $here['id'] ) {
			return false;
		}
		return function_exists( 'cic_rev_survey_ok' ) && cic_rev_survey_ok( $sid, $v['w'], $v['t'] );
	}
	// the Expo page or a page under it, as the Expo's own no-store rule tests it (expo/reps.php)
	$page = function_exists( 'cic_expo_page' ) ? cic_expo_page() : null;
	$id   = (int) get_queried_object_id();
	if ( ! $page || ! is_page() || ( $id !== (int) $page->ID && ! in_array( (int) $page->ID, array_map( 'intval', get_post_ancestors( $id ) ), true ) ) ) {
		return false;
	}
	switch ( $kind ) {
		case 'expo-survey':
			return function_exists( 'cic_expo_survey_check' ) && null !== cic_expo_survey_check( absint( $v['survey'] ), $v['sig'] );
		case 'rep':
			return function_exists( 'cic_expo_rep_by_token' ) && null !== cic_expo_rep_by_token( absint( $v['rep'] ), $v['t'] );
		case 'panel':
			return function_exists( 'cic_expo_invite_check' ) && null !== cic_expo_invite_check( absint( $v['panel'] ), $v['do'], $v['sig'] );
		default: // optout
			return function_exists( 'cic_expo_optout_find' ) && ! is_wp_error( cic_expo_optout_find( absint( $v['optout'] ), $v['sig'] ) );
	}
}

/**
 * The page gate: while Coming Soon mode is on, anyone not let in (cic_soon_lets_in()) gets the coming-soon page, except
 * for robots.txt and the favicon, a snapshot capture, the Sign In, Create an Account, Privacy and Terms pages, their
 * own account page when signed in (none of them drawing a Review Event, a feed or an embed, or asked for with a query
 * that selects other content, cic_soon_other_query()), and a private link that checks out
 * (cic_soon_link_ok(), never stored). A link the emails build on the home page (cic_soon_handler_link()) goes on to its
 * own handler, which checks its token and stops; one that falls through gets the coming-soon page last. The home page
 * is its path, queried as the home page or a search (a link signed in s reads to WordPress as a search), never a post
 * or page asked for by id. A handler link anywhere else gets the coming-soon page. Runs first on template_redirect.
 */
function cic_soon_gate(): void {
	if ( ! cic_soon_on() ) {
		return;
	}
	if ( cic_soon_lets_in( get_current_user_id() ) ) {
		return;
	}
	if ( is_robots() || is_favicon() ) {
		return;
	}
	if ( function_exists( 'ci_snapshot_request' ) && ci_snapshot_request() ) {
		return;
	}
	$path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH );
	$home = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) === untrailingslashit( $path );
	if ( cic_soon_handler_link( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- each handler checks its own token
		// the home page itself: by its path, and queried as the home page or a search (a link signed in s), never as a post
		// or page asked for by id (?p=, ?page_id=), which would redirect to that page's address or draw it
		if ( $home && ( is_front_page() || is_home() || is_search() ) ) {
			add_action( 'template_redirect', 'cic_soon_render', PHP_INT_MAX );
			return;
		}
		cic_soon_render();
	}
	$id    = (int) get_queried_object_id();
	$obj   = get_queried_object();
	$page  = ! cic_soon_other_query( $_GET ) && $id > 0 && $obj instanceof WP_Post && 'page' === $obj->post_type && 'publish' === $obj->post_status && '' === (string) get_query_var( 'ci_rev' ) && ! is_feed() && ! is_embed();  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only which names are present
	$pages = (array) get_option( 'ci_pages', [] );
	$pol   = (array) get_option( 'cic_policy_pages', [] );
	$open  = array_map( 'intval', [ $pages['signin'] ?? 0, $pages['join'] ?? 0, $pol['privacy'] ?? 0, $pol['terms'] ?? 0 ] );
	if ( $page && in_array( $id, $open, true ) ) {
		return;
	}
	if ( $page && is_user_logged_in() && (int) ( $pages['account'] ?? 0 ) === $id ) {
		return;
	}
	if ( cic_soon_link_ok() ) {
		cic_no_store();
		return;
	}
	cic_soon_render();
}
add_action( 'template_redirect', 'cic_soon_gate', 0 );

// WordPress's sitemaps list every public page and Event, so they are off for everyone while the mode is on (also drops
// the Sitemap line from robots.txt)
add_filter( 'wp_sitemaps_enabled', fn( $on ) => cic_soon_on() ? false : $on );

/**
 * While the mode is on, a viewer not let in gets no oEmbed discovery links in the head: they point at the oEmbed REST
 * route, which the data gate refuses.
 */
function cic_soon_no_oembed_discovery(): void {
	if ( cic_soon_on() && ! cic_soon_lets_in( get_current_user_id() ) ) {
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	}
}
add_action( 'wp', 'cic_soon_no_oembed_discovery' );

/**
 * PURE. Who may use each REST route under ci/ while Coming Soon mode is on, keyed '<METHOD> <route pattern>' with the
 * pattern exactly as the REST server holds it: 'open' (anyone; the route's own permission callback still applies, and
 * each of these checks a token, a signature, a half-finished sign-in or edit rights), 'self' (any signed-in account,
 * besides everyone let in) or 'closed' (only people let in). A route with no row is closed (cic_soon_rest_rule()).
 */
function cic_soon_rest_routes(): array {
	return [
		'GET /ci/v1'                                      => 'closed', // The namespace index: lists every route
		'GET /ci/v1/jobs'                                 => 'closed',
		'GET /ci/v1/events'                               => 'closed',
		'GET /ci/v1/advising'                             => 'closed',
		'POST /ci/v1/advising/request'                    => 'closed',
		'POST /ci/v1/inquiry'                             => 'closed',
		'POST /ci/v1/auth/join'                           => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/resend'                         => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/signin'                         => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/verify'                         => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/email-code'                     => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/setup'                          => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/setup/confirm'                  => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/lost-2fa'                       => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/forgot'                         => 'open', // Sign-in and sign-up
		'POST /ci/v1/auth/reset'                          => 'open', // Sign-in and sign-up
		'POST /ci/v1/me/password'                         => 'closed',
		'POST /ci/v1/me/2fa'                              => 'closed',
		'POST /ci/v1/me/emp-request'                      => 'closed',
		'POST /ci/v1/me/org'                              => 'closed',
		'POST /ci/v1/me/org/logo'                         => 'closed',
		'POST /ci/v1/me/org/listing'                      => 'closed',
		'POST /ci/v1/me/invite'                           => 'closed',
		'GET /ci/v1/auth/invite'                          => 'open', // Sign-in and sign-up
		'POST /ci/v1/me/jobs'                             => 'closed',
		'POST /ci/v1/me/jobs/close'                       => 'closed',
		'POST /ci/v1/me/proposals'                        => 'closed',
		'POST /ci/v1/me/proposals/withdraw'               => 'closed',
		'POST /ci/v1/directory/terms'                     => 'closed',
		'GET /ci/v1/directory'                            => 'closed',
		'GET /ci/v1/directory/(?P<id>\d+)'                => 'closed',
		'POST /ci/v1/me/career-interests'                 => 'self', // The account page asks a new student for career interests
		'POST /ci/v1/me/photo'                            => 'closed',
		'POST /ci/v1/me/public'                           => 'closed',
		'GET /ci/v1/me'                                   => 'self', // The account page reads its own account
		'POST /ci/v1/me/onboard'                          => 'self', // A new NetID account sets up on its account page
		'POST /ci/v1/me/site-tour'                        => 'self', // The account page and the Site tour record the tour
		'POST /ci/v1/me/agree'                            => 'self', // The account page asks to agree to the privacy notice and terms
		'POST /ci/v1/me/profile'                          => 'closed',
		'POST /ci/v1/me/file'                             => 'closed',
		'POST /ci/v1/me/file/remove'                      => 'closed',
		'POST /ci/v1/me/share'                            => 'closed',
		'POST /ci/v1/me/saved'                            => 'closed',
		'POST /ci/v1/me/apps'                             => 'closed',
		'POST /ci/v1/signups'                             => 'closed',
		'POST /ci/v1/me/delete'                           => 'closed',
		'POST /ci/v1/me/advising/cancel'                  => 'closed',
		'POST /ci/v1/me/advising/move'                    => 'closed',
		'POST /ci/v1/me/inquiry/followup'                 => 'closed',
		'GET /ci/v1/me/admin'                             => 'closed',
		'GET /ci/v1/rel/index'                            => 'closed',
		'GET /ci/v1/rel/org/(?P<id>\d+)'                  => 'closed',
		'POST /ci/v1/rel/org/(?P<id>\d+)'                 => 'closed',
		'GET /ci/v1/rel/contact/(?P<id>\d+)'              => 'closed',
		'POST /ci/v1/rel/contact/(?P<id>\d+)'             => 'closed',
		'POST /ci/v1/rel/contacts'                        => 'closed',
		'POST /ci/v1/rel/touchpoints'                     => 'closed',
		'DELETE /ci/v1/rel/touchpoints/(?P<id>\d+)'       => 'closed',
		'POST /ci/v1/rel/notes'                           => 'closed',
		'POST /ci/v1/rel/notes/(?P<id>\d+)'               => 'closed',
		'DELETE /ci/v1/rel/notes/(?P<id>\d+)'             => 'closed',
		'GET /ci/v1/rel/tasks'                            => 'closed',
		'POST /ci/v1/rel/tasks'                           => 'closed',
		'GET /ci/v1/rel/tasks/feed'                       => 'closed',
		'POST /ci/v1/rel/tasks/feed'                      => 'closed',
		'POST /ci/v1/rel/tasks/(?P<id>\d+)'               => 'closed',
		'DELETE /ci/v1/rel/tasks/(?P<id>\d+)'             => 'closed',
		'GET /ci/v1/rel/templates'                        => 'closed',
		'POST /ci/v1/rel/templates'                       => 'closed',
		'POST /ci/v1/rel/templates/(?P<id>\d+)'           => 'closed',
		'DELETE /ci/v1/rel/templates/(?P<id>\d+)'         => 'closed',
		'POST /ci/v1/rel/templates/(?P<id>\d+)/apply'     => 'closed',
		'POST /ci/v1/rel/plans'                           => 'closed',
		'GET /ci/v1/rel/export'                           => 'closed',
		'GET /ci/v1/rel/saved'                            => 'closed',
		'GET /ci/v1/rel/saved/export'                     => 'closed',
		'POST /ci/v1/rel/saved/prospect'                  => 'closed',
		'GET /ci/v1/rel/knowledge'                        => 'closed',
		'POST /ci/v1/rel/knowledge'                       => 'closed',
		'POST /ci/v1/rel/knowledge/(?P<id>\d+)'           => 'closed',
		'DELETE /ci/v1/rel/knowledge/(?P<id>\d+)'         => 'closed',
		'POST /ci/v1/rel/import/preview'                  => 'closed',
		'POST /ci/v1/rel/import'                          => 'closed',
		'POST /ci/v1/rel/bulk'                            => 'closed',
		'POST /ci/v1/rel/untrash'                         => 'closed',
		'GET /ci/v1/rel/people'                           => 'closed',
		'POST /ci/v1/rel/people/(?P<key>[a-z0-9-]+)'      => 'closed',
		'POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers' => 'closed', // Public Reviewer sign-up: closed while the mode is on
		'GET /ci/v1/reviews/survey/(?P<sid>\d+)'          => 'open', // Session Survey link: its signature (cic_rev_survey_ok)
		'POST /ci/v1/reviews/survey/(?P<sid>\d+)'         => 'open', // Session Survey link: its signature (cic_rev_survey_ok)
		'GET /ci/v1/reviews/(?P<slug>[a-z0-9-]+)'         => 'closed', // A Review Event's details; the Reviewer link reads reviews/reviewer instead
		'GET /ci/v1/reviews/reviewer/(?P<rid>\d+)'        => 'open', // Reviewer link: the token or the sign-up's owner (cic_rev_rest_can)
		'PATCH /ci/v1/reviews/reviewer/(?P<rid>\d+)'      => 'open', // Reviewer link: the token or the sign-up's owner (cic_rev_rest_can)
		'DELETE /ci/v1/reviews/reviewer/(?P<rid>\d+)'     => 'open', // Reviewer link: the token or the sign-up's owner (cic_rev_rest_can)
		'POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/copy'  => 'open', // Reviewer link: the token or the sign-up's owner (cic_rev_rest_can)
		'POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/book'   => 'closed',
		'POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist' => 'closed',
		'DELETE /ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist' => 'closed',
		'PATCH /ci/v1/reviews/session/(?P<sid>\d+)'       => 'closed',
		'DELETE /ci/v1/reviews/session/(?P<sid>\d+)'      => 'open', // Reviewer link cancels a review: the token, the owner or staff (cic_rev_rest_session_can)
		'POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/terms' => 'open', // Reviewer link: the token or the sign-up's owner (cic_rev_rest_can)
		'GET /ci/v1/reviews/session/(?P<sid>\d+)/portfolio' => 'open', // A Reviewer without an account opens the portfolio: the token
		'GET /ci/v1/expo/rep'                             => 'open', // Expo Representative link: its token
		'GET /ci/v1/expo'                                 => 'closed',
		'GET /ci/v1/expo/me'                              => 'closed',
		'GET /ci/v1/expo/attendees'                       => 'closed',
		'POST /ci/v1/expo/registration'                   => 'closed',
		'PATCH /ci/v1/expo/registration'                  => 'closed',
		'POST /ci/v1/expo/registration/withdraw'          => 'closed',
		'POST /ci/v1/expo/attend'                         => 'closed',
		'DELETE /ci/v1/expo/attend'                       => 'closed',
		'POST /ci/v1/expo/registration/logo'              => 'closed',
		'GET /ci/v1/expo/pitches'                         => 'closed',
		'POST /ci/v1/expo/pitches'                        => 'closed',
		'PATCH /ci/v1/expo/pitches/(?P<id>\d+)'           => 'closed',
		'POST /ci/v1/expo/pitches/(?P<id>\d+)/withdraw'   => 'closed',
		'GET /ci/v1/expo/my'                              => 'closed',
		'GET /ci/v1/expo/my.ics'                          => 'closed',
		'GET /ci/v1/expo/program-times'                   => 'closed',
		'POST /ci/v1/expo/choose'                         => 'closed',
		'DELETE /ci/v1/expo/choose'                       => 'closed',
		'GET /ci/v1/expo/panel'                           => 'open', // Panelist invitation link: its signature
		'POST /ci/v1/expo/panel'                          => 'open', // Panelist invitation link: its signature
		'GET /ci/v1/expo/survey'                          => 'open', // Expo survey link: its signature
		'POST /ci/v1/expo/survey'                         => 'open', // Expo survey link: its signature
		'GET /ci/v1/expo/optout'                          => 'open', // Expo opt-out link and one-click unsubscribe: its signature
		'POST /ci/v1/expo/optout'                         => 'open', // Expo opt-out link and one-click unsubscribe: its signature
		'POST /ci/v1/me/expo-invites'                     => 'closed',
		'GET /ci/v1/expo/survey/ratings'                  => 'closed',
		'POST /ci/v1/expo/panel/mine'                     => 'closed',
		'GET /ci/v1/guide-history/(?P<id>\d+)'            => 'closed',
		'POST /ci/v1/snapshot'                            => 'open', // Snapshot capture; its permission callback needs edit rights on the page
	];
}

/**
 * PURE. The decision for a REST request while Coming Soon mode is on: the strictest ('closed', then 'self', then 'open')
 * among every route in $routes (pattern => its handlers' methods, from the REST server) whose pattern matches $path as
 * WordPress matches it (case-insensitive) and that has a handler for $method (HEAD counts as GET). A matching route with
 * no row in cic_soon_rest_routes(), and no match at all, are 'closed'.
 * $path is the request's route (WP_REST_Request::get_route()), e.g. /ci/v1/me.
 */
function cic_soon_rest_rule( string $method, string $path, array $routes ): string {
	$method = strtoupper( $method );
	if ( 'HEAD' === $method ) {
		$method = 'GET';
	}
	$rows = cic_soon_rest_routes();
	$rank = [
		'open'   => 0,
		'self'   => 1,
		'closed' => 2,
	];
	$best = null;
	foreach ( $routes as $pattern => $methods ) {
		$pattern = (string) $pattern;
		if ( ! preg_match( '@^' . $pattern . '$@i', $path ) ) {
			continue;
		}
		if ( ! in_array( $method, array_map( 'strtoupper', (array) $methods ), true ) ) {
			continue;
		}
		$rule = $rows[ $method . ' ' . $pattern ] ?? 'closed';
		if ( ! isset( $rank[ $rule ] ) ) {
			$rule = 'closed';
		}
		if ( null === $best || $rank[ $rule ] > $rank[ $best ] ) {
			$best = $rule;
		}
	}
	return $best ?? 'closed';
}

/**
 * The REST gate (first on rest_pre_dispatch, so before WordPress answers OPTIONS, and for each request in a batch):
 * while Coming Soon mode is on, a request from someone not let in (cic_soon_lets_in()) gets its route's decision
 * (cic_soon_rest_rule(), through the cic_soon_rest_rule filter). Open passes for everyone, self for someone signed in
 * (as WordPress decides it: a cookie without the REST nonce is signed out), and everything else is refused: 401
 * cic_coming_soon, no-store. Unchanged while the mode is off, for someone let in, and when an earlier filter answered.
 */
function cic_soon_rest_gate( $result, $server, $request ) {
	if ( ! empty( $result ) ) {
		return $result;
	}
	if ( ! cic_soon_on() ) {
		return $result;
	}
	if ( cic_soon_lets_in( get_current_user_id() ) ) {
		return $result;
	}
	$routes = [];
	foreach ( $server->get_routes() as $pattern => $handlers ) {
		$methods = [];
		foreach ( (array) $handlers as $h ) {
			$methods = array_merge( $methods, array_keys( (array) ( $h['methods'] ?? [] ) ) );
		}
		$routes[ $pattern ] = array_values( array_unique( $methods ) );
	}
	$rule = apply_filters( 'cic_soon_rest_rule', cic_soon_rest_rule( $request->get_method(), $request->get_route(), $routes ), $request );
	if ( 'open' === $rule || ( 'self' === $rule && is_user_logged_in() ) ) {
		return $result;
	}
	$res = rest_convert_error_to_response( new WP_Error( 'cic_coming_soon', 'This site isn’t open yet.', [ 'status' => 401 ] ) );
	$res->header( 'Cache-Control', 'no-store' );
	return $res;
}
add_filter( 'rest_pre_dispatch', 'cic_soon_rest_gate', 0, 3 );

/**
 * rest_post_dispatch (late, after each route has set its own headers, and before WordPress sends them): while Coming Soon
 * mode is on, every REST answer is Cache-Control: no-store, replacing a public one (the Job board's list), so a shared
 * cache never keeps what someone let in was given. WordPress's own no-cache headers for a signed-in request say the same,
 * but a host can turn those off. Unchanged while the mode is off.
 */
function cic_soon_rest_no_store( $response, $server, $request ) {
	if ( ! cic_soon_on() || ! $response instanceof WP_HTTP_Response ) {
		return $response;
	}
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}
add_filter( 'rest_post_dispatch', 'cic_soon_rest_no_store', 999, 3 );

/**
 * Where sign-in lands while Coming Soon mode is on (after the accounts filter at 20): an Administrator keeps WordPress's
 * choice, anyone not let in goes to their account page, and anyone let in goes to the address they asked for, or the
 * home page when there is none or it's a /wp-admin address. Off: unchanged.
 */
add_filter(
	'login_redirect',
	function ( $to, $requested, $user ) {
		if ( ! cic_soon_on() ) {
			return $to;
		}
		if ( ! $user || is_wp_error( $user ) ) {
			return $to;
		}
		if ( cic_is_admin_user( $user ) ) {
			return $to;
		}
		if ( ! cic_soon_lets_in( $user ) ) {
			return cic_account_url();
		}
		if ( ! $requested || false !== strpos( $requested, '/wp-admin' ) ) {
			return home_url( '/' );
		}
		return wp_validate_redirect( $requested, home_url( '/' ) );
	},
	30,
	3
);
