<?php
/**
 * Site header, footer and overlays (job drawer, Quick find, toast).
 * Menus are edited in Appearance › Menus (see menus.php); ci_nav() below is the built-in navigation they start from.
 * Header, footer and Quick find wording is edited in Site Content › Header & footer (ci_t()).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Built-in navigation: [group key, button label, panel heading, items[view, label, sub-line], "see all" [view, label] or null]. */
function ci_nav() {
	return [
		[
			'students',
			'Students',
			'For students',
			[
				[ 'jobs', 'Jobs & Internships', 'Open design roles, updated every weekday' ],
				[ 'credit', 'Internships for Credit', 'Turn an internship into course credit' ],
				[ 'portfolio', 'Portfolio', 'A step-by-step guide for your program' ],
				[ 'resume', 'Resume', 'A step-by-step guide from the resume workshop' ],
				[ 'advising', 'Career Advising', 'Book a one-on-one appointment' ],
				[ 'pathways', 'Pathways', 'Where graduates go, by program' ],
			],
			null,
		],
		[
			'partners',
			'Partners',
			'For partners',
			[
				[ 'employers', 'Employers', 'Recruit, sponsor a studio, join a fair' ],
				[ 'community', 'Community', 'Nonprofit and public partners in Champaign County' ],
				[ 'alumni', 'Alumni', 'Mentor, speak, review and hire' ],
				[ 'contact', 'Contact', 'Start an inquiry with Industry Relations' ],
			],
			[ 'partners', 'Every way to partner, at a glance' ],
		],
		[
			'events',
			'Events',
			'Events',
			[
				[ 'workshops', 'Workshops', 'Hands-on career skills sessions' ],
				[ 'speakers', 'Guest Speakers', 'Designers and alumni on their work' ],
				[ 'exhibitions', 'Exhibitions', 'Showcases, open studios and senior shows' ],
				[ 'reviews', 'Portfolio Reviews', 'Feedback from faculty and visiting designers' ],
				[ 'field-trips', 'Field Trips', 'Studio and company visits' ],
				[ 'expo', 'Illinois Design Expo', 'Our Chicago employer fair' ],
			],
			[ 'events', 'Full calendar and featured events' ],
		],
	];
}

/**
 * The Careers & Industry lockup. Its shapes are written into the page once (as a symbol, with the first lockup) and
 * every lockup reuses them, which keeps each page about 20 KB lighter. Colors come from the lockup's CSS
 * (--lk-disc, --lk-amp and the text color), so the same shapes work on light and navy backgrounds.
 */
function ci_lockup( $class = 'lockup', $h = 30 ) {
	static $sent = false;
	$def         = '';
	if ( ! $sent ) {
		$sent  = true;
		$inner = (string) file_get_contents( CI_THEME_DIR . 'assets/lockup-inner.svg' );
		$inner = str_replace( [ 'class="lk-disc"', 'class="lk-amp"' ], [ 'class="lk-disc" style="fill:var(--lk-disc)"', 'class="lk-amp" style="fill:var(--lk-amp)"' ], $inner );
		$inner = str_replace( [ 'class="lk-q"', 'class="lk-word"' ], [ 'class="lk-q" fill="currentColor"', 'class="lk-word" fill="currentColor"' ], $inner );
		$def   = '<svg width="0" height="0" style="position:absolute;overflow:hidden" aria-hidden="true" focusable="false"><symbol id="ci-lockup" viewBox="0 0 247.038 30">' . $inner . '</symbol></svg>';
	}
	$w = round( $h * 247.038 / 30, 1 );
	return $def . '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 247.038 30" height="' . $h . '" width="' . $w . '" aria-hidden="true" focusable="false"><use href="#ci-lockup"/></svg>';
}

function ci_render_header() {
	$cur  = ci_current_view();
	$chev = '<svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
	$o    = '<header class="hdr" id="hdr"><div class="wrap hdr-in">';
	$o   .= '<a class="logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="Careers &amp; Industry, home">' . ci_lockup() . '</a>';
	$o   .= '<nav class="nav" id="nav" aria-label="Main">';
	$here = trailingslashit( strtok( (string) ( ( is_ssl() ? 'https://' : 'http://' ) . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) ), '?#' ) );
	$is   = fn( $url, $view ) => ( $view && $view === $cur ) || ( $url && trailingslashit( strtok( $url, '?#' ) ) === $here );
	foreach ( ci_header_groups() as [ $g, $label, $k, $items, $all ] ) {
		$is_cur = (bool) array_filter( $items, fn( $i ) => $is( $i[0], $i[3] ) ) || ( $all && $is( $all[0], $all[2] ) );
		$o     .= '<div class="ng' . ( $is_cur ? ' cur' : '' ) . '" data-g="' . esc_attr( $g ) . '"><button class="ng-btn" type="button" aria-expanded="false" aria-controls="ng-' . esc_attr( $g ) . '">' . esc_html( $label ) . $chev . '</button>';
		$o     .= '<div class="ng-panel" id="ng-' . esc_attr( $g ) . '"><p class="ng-k">' . esc_html( $k ) . '</p>';
		foreach ( $items as [ $u, $l, $sub, $v ] ) {
			$o .= '<a href="' . esc_url( $u ) . '"' . ( $v ? ' data-r="' . esc_attr( $v ) . '"' : '' ) . ( $is( $u, $v ) ? ' aria-current="page"' : '' ) . ( ci_is_external( $u ) ? ' target="_blank" rel="noopener"' : '' ) . '><b>' . esc_html( $l ) . '</b>' . ( $sub !== '' ? '<span>' . esc_html( $sub ) . '</span>' : '' ) . '</a>';
		}
		if ( $all ) {
			$o .= '<a class="ng-all" href="' . esc_url( $all[0] ) . '"' . ( $all[2] ? ' data-r="' . esc_attr( $all[2] ) . '"' : '' ) . ( $is( $all[0], $all[2] ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $all[1] ) . ' <span aria-hidden="true">→</span></a>';
		}
		$o .= '</div></div>';
	}
	$o .= ci_account_button( 'nav' );
	$o .= '</nav>' . ci_account_button( 'bar' );
	$o .= '<button class="theme-btn" type="button" id="theme-btn" data-action="theme" aria-label="Switch to dark mode"><svg class="sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></svg><svg class="moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/></svg></button>';
	$o .= '<button class="find-btn" type="button" data-action="palette" aria-label="Quick find"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="lbl">' . esc_html( ci_t( 'Header & footer|Header › Quick find button', 'Quick find' ) ) . '</span><kbd>⌘K</kbd></button>';
	$o .= '<button class="menu-btn" type="button" id="menu-btn" aria-expanded="false" aria-controls="nav" data-label="' . esc_attr( ci_t( 'Header & footer|Header › Menu button', 'Menu' ) ) . '" data-close="' . esc_attr( ci_t( 'Header & footer|Header › Close menu button', 'Close' ) ) . '">' . esc_html( ci_t( 'Header & footer|Header › Menu button', 'Menu' ) ) . '</button>';
	$o .= '</div><span class="progress" id="progress" aria-hidden="true"></span></header>';
	return $o;
}

/** Header sign-in / account button. $where = 'bar' (desktop header) or 'nav' (inside the mobile menu). */
function ci_account_button( $where ) {
	if ( ! function_exists( 'cic_acct_visible' ) || ! cic_acct_visible() ) {
		return '';
	}
	$cur = in_array( ci_current_view(), [ 'account', 'signin', 'join' ], true ) ? ' aria-current="page"' : '';
	if ( is_user_logged_in() ) {
		$u     = wp_get_current_user();
		$parts = preg_split( '/\s+/', trim( (string) $u->display_name ) ) ?: [ '?' ];
		$ini   = strtoupper( mb_substr( $parts[0], 0, 1 ) . ( count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '' ) );
		$first = $u->first_name ?: $parts[0];
		$av    = '<span class="ac-av" aria-hidden="true">' . esc_html( $ini ) . '</span>';
		$url   = ci_page_url( 'account' );
		$out   = wp_logout_url( home_url( '/' ) );
		if ( $where !== 'bar' ) {
			return '<a class="nav-acct" href="' . esc_url( $url ) . '"' . $cur . '>' . $av . esc_html( ci_t( 'Header & footer|Header › Your account', 'Your account' ) ) . '</a><a class="nav-acct nav-out" href="' . esc_url( $out ) . '">' . esc_html( ci_t( 'Header & footer|Header › Sign out', 'Sign out' ) ) . '</a>';
		}
		$kind = function_exists( 'cic_user_kind' ) ? cic_user_kind( $u ) : 'admin';
		// Same tabs as the account page (Core plugin's cic_account_tabs), so the menu matches what they can see.
		$links = function_exists( 'cic_account_tabs' ) ? cic_account_tabs( $u->ID ) : [ [ '', 'Your account' ] ];
		$chev  = '<svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
		$h     = '<div class="acct-menu"><button class="acct-btn in" type="button" aria-expanded="false" aria-controls="acct-pop"' . $cur . ' aria-label="Account menu: ' . esc_attr( $u->display_name ) . '">' . $av . '<span class="acct-n">' . esc_html( mb_strimwidth( $first, 0, 18, '…' ) ) . '</span>' . $chev . '</button>';
		$h    .= '<div class="acct-pop" id="acct-pop" hidden><p class="acct-who"><b>' . esc_html( $u->display_name ) . '</b><span>' . esc_html( $u->user_email ) . '</span></p>';
		foreach ( $links as [ $hash, $label ] ) {
			$h .= '<a href="' . esc_url( $url . ( $hash ? '#' . $hash : '' ) ) . '">' . esc_html( $label ) . '</a>';
		}
		if ( $kind === 'admin' ) {
			$h .= '<a href="' . esc_url( admin_url( 'admin.php?page=cic-collections' ) ) . '">WordPress dashboard</a>';
		}
		$h .= '<a class="acct-out" href="' . esc_url( $out ) . '">' . esc_html( ci_t( 'Header & footer|Header › Sign out', 'Sign out' ) ) . '</a></div></div>';
		return $h;
	}
	$url = ci_page_url( 'signin' );
	$lbl = esc_html( ci_t( 'Header & footer|Header › Sign in', 'Sign in' ) );
	return $where === 'bar' ? '<a class="acct-btn" href="' . esc_url( $url ) . '"' . $cur . '>' . $lbl . '</a>' : '<a class="nav-acct" href="' . esc_url( $url ) . '"' . $cur . '>' . $lbl . '</a>';
}

function ci_render_footer() {
	$k  = fn( $html ) => wp_kses(
		$html,
		[
			'i'      => [],
			'b'      => [],
			'em'     => [],
			'strong' => [],
			'br'     => [],
		]
	);
	$o  = '<section class="wrap school" aria-labelledby="school-h"><div class="school-in"><div class="school-tx"><p class="eyebrow">' . $k( ci_t( 'Header & footer|School band › Eyebrow', 'Part of the School of Art &amp; Design' ) ) . '</p><h2 id="school-h">' . $k( ci_t( 'Header & footer|School band › Heading', 'Programs, resources, and more live on the <i>School of Art &amp; Design website.</i>' ) ) . '</h2></div>';
	$o .= '<div class="school-acts"><a class="btn hot" href="' . esc_url( ci_t( 'Header & footer|School band › Button 1 link', 'https://art.illinois.edu/' ) ) . '" target="_blank" rel="noopener">' . esc_html( ci_t( 'Header & footer|School band › Button 1', 'Visit art.illinois.edu' ) ) . ' <span aria-hidden="true">↗</span></a><a class="btn light" href="' . esc_url( ci_t( 'Header & footer|School band › Button 2 link', 'https://art.illinois.edu/about/' ) ) . '" target="_blank" rel="noopener">' . esc_html( ci_t( 'Header & footer|School band › Button 2', 'About Us' ) ) . ' <span aria-hidden="true">↗</span></a></div></div></section>';
	$o .= '<footer class="foot"><div class="wrap"><div class="foot-grid">';
	$o .= '<div><div class="big" role="img" aria-label="Careers &amp; Industry">' . ci_lockup( 'lockup on-navy', 56 ) . '</div><p style="margin:0;color:var(--mist)">' . $k( ci_t( 'Header & footer|Footer › About line', 'Industry Relations &amp; Careers, School of Art &amp; Design, University of Illinois Urbana-Champaign.' ) ) . '</p></div>';
	foreach ( ci_footer_columns() as [ $h, $links ] ) {
		$o .= '<div><h3>' . esc_html( $h ) . '</h3>';
		foreach ( $links as [ $u, $l ] ) {
			$o .= '<a href="' . esc_url( $u ) . '"' . ( ci_is_external( $u ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $l ) . ( ci_is_external( $u ) ? ' ↗' : '' ) . '</a>';
		}
		$o .= '</div>';
	}
	$else = ci_footer_elsewhere();
	if ( $else ) {
		$o .= '<div><h3>' . esc_html( ci_t( 'Header & footer|Footer › Elsewhere heading', 'Elsewhere' ) ) . '</h3>';
		foreach ( $else as [ $u, $l ] ) {
			$o .= '<a href="' . esc_url( $u ) . '"' . ( ci_is_external( $u ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $l ) . ( ci_is_external( $u ) ? ' ↗' : '' ) . '</a>';
		}
		$o .= '</div>';
	}
	$o .= '</div><div class="legal"><span>' . $k( ci_t( 'Header & footer|Footer › Bottom line', 'Industry Relations &amp; Careers · School of Art &amp; Design' ) ) . ( function_exists( 'cic_policy_url' ) ? ' · <a href="' . esc_url( cic_policy_url( 'privacy' ) ) . '">Privacy notice</a> · <a href="' . esc_url( cic_policy_url( 'terms' ) ) . '">Terms of use</a>' : '' ) . '</span><span>© ' . esc_html( wp_date( 'Y' ) ) . ' ' . esc_html( ci_t( 'Header & footer|Footer › Copyright holder', 'University of Illinois Board of Trustees' ) ) . '</span></div></div></footer>';
	// Overlays used by the site script
	$o .= '<div class="drawer" id="drawer" hidden role="dialog" aria-modal="true" aria-labelledby="dr-title"><div class="scrim" data-action="close-drawer"></div><div class="panel" id="drawer-panel"></div></div>';
	$o .= '<div class="pal" id="pal" hidden role="dialog" aria-modal="true" aria-label="Quick find"><div class="scrim" data-action="close-pal"></div><div class="box"><div class="in"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><label class="sr" for="pal-q">Search pages, roles and events</label><input id="pal-q" type="text" autocomplete="off" placeholder="' . esc_attr( ci_t( 'Header & footer|Quick find › Placeholder', 'Search pages, roles, events…' ) ) . '" role="combobox" aria-label="Quick find" aria-expanded="true" aria-controls="pal-list" aria-autocomplete="list"></div><ul id="pal-list" role="listbox" aria-label="Results"></ul><div class="ft"><span>' . esc_html( ci_t( 'Header & footer|Quick find › Keys: move', '↑ ↓ to move' ) ) . '</span><span>' . esc_html( ci_t( 'Header & footer|Quick find › Keys: open', 'Enter to open' ) ) . '</span><span>' . esc_html( ci_t( 'Header & footer|Quick find › Keys: close', 'Esc to close' ) ) . '</span></div></div></div>';
	$o .= '<div class="toast" id="toast" role="status" aria-live="polite"></div>';
	return $o;
}
