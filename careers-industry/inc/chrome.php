<?php
/**
 * Site header, footer and overlays (job drawer, Quick find, toast), rendered from one navigation definition.
 * Edit the menus here: ci_nav().
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Main navigation: [group key, button label, panel heading, items[view, label, sub-line], "see all" [view, label] or null]. */
function ci_nav() {
	return [
		[ 'students', 'Students', 'For students', [
			[ 'jobs', 'Jobs & Internships', 'Open design roles, updated every weekday' ],
			[ 'credit', 'Internships for Credit', 'Turn an internship into course credit' ],
			[ 'portfolio', 'Portfolio', 'A step-by-step guide for your program' ],
			[ 'resume', 'Resume', 'A step-by-step guide from the resume workshop' ],
			[ 'advising', 'Career Advising', 'Book a one-on-one appointment' ],
			[ 'pathways', 'Pathways', 'Where graduates go, by program' ],
		], null ],
		[ 'partners', 'Partners', 'For partners', [
			[ 'employers', 'Employers', 'Recruit, sponsor a studio, join a fair' ],
			[ 'community', 'Community', 'Nonprofit and public partners in Champaign County' ],
			[ 'alumni', 'Alumni', 'Mentor, speak, review and hire' ],
			[ 'contact', 'Contact', 'Start an inquiry with Industry Relations' ],
		], [ 'partners', 'Every way to partner, at a glance' ] ],
		[ 'events', 'Events', 'Events', [
			[ 'workshops', 'Workshops', 'Hands-on career skills sessions' ],
			[ 'speakers', 'Guest Speakers', 'Designers and alumni on their work' ],
			[ 'exhibitions', 'Exhibitions', 'Showcases, open studios and senior shows' ],
			[ 'reviews', 'Portfolio Reviews', 'Feedback from faculty and visiting designers' ],
			[ 'field-trips', 'Field Trips', 'Studio and company visits' ],
			[ 'expo', 'Illinois Design Expo', 'Our Chicago employer fair' ],
		], [ 'events', 'Full calendar and featured events' ] ],
	];
}

function ci_lockup( $class = 'lockup', $h = 30 ) {
	static $inner = null;
	if ( $inner === null ) $inner = (string) file_get_contents( CI_THEME_DIR . 'assets/lockup-inner.svg' );
	$w = round( $h * 247.038 / 30, 1 );
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 247.038 30" height="' . $h . '" width="' . $w . '" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

function ci_render_header() {
	$cur = ci_current_view();
	$chev = '<svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
	$o  = '<header class="hdr" id="hdr"><div class="wrap hdr-in">';
	$o .= '<a class="logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="Careers &amp; Industry, home">' . ci_lockup() . '</a>';
	$o .= '<nav class="nav" id="nav" aria-label="Main">';
	foreach ( ci_nav() as [ $g, $label, $k, $items, $all ] ) {
		$is_cur = in_array( $cur, array_column( $items, 0 ), true ) || ( $all && $cur === $all[0] );
		$o .= '<div class="ng' . ( $is_cur ? ' cur' : '' ) . '" data-g="' . esc_attr( $g ) . '"><button class="ng-btn" type="button" aria-expanded="false" aria-controls="ng-' . esc_attr( $g ) . '">' . esc_html( $label ) . $chev . '</button>';
		$o .= '<div class="ng-panel" id="ng-' . esc_attr( $g ) . '"><p class="ng-k">' . esc_html( $k ) . '</p>';
		foreach ( $items as [ $v, $l, $sub ] ) {
			$o .= '<a href="' . esc_url( ci_page_url( $v ) ) . '" data-r="' . esc_attr( $v ) . '"' . ( $cur === $v ? ' aria-current="page"' : '' ) . '><b>' . esc_html( $l ) . '</b><span>' . esc_html( $sub ) . '</span></a>';
		}
		if ( $all ) $o .= '<a class="ng-all" href="' . esc_url( ci_page_url( $all[0] ) ) . '" data-r="' . esc_attr( $all[0] ) . '"' . ( $cur === $all[0] ? ' aria-current="page"' : '' ) . '>' . esc_html( $all[1] ) . ' <span aria-hidden="true">→</span></a>';
		$o .= '</div></div>';
	}
	$o .= ci_account_button( 'nav' );
	$o .= '</nav>' . ci_account_button( 'bar' );
	$o .= '<button class="theme-btn" type="button" id="theme-btn" data-action="theme" aria-label="Switch to dark mode"><svg class="sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></svg><svg class="moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/></svg></button>';
	$o .= '<button class="find-btn" type="button" data-action="palette" aria-label="Quick find"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="lbl">Quick find</span><kbd>⌘K</kbd></button>';
	$o .= '<button class="menu-btn" type="button" id="menu-btn" aria-expanded="false" aria-controls="nav">Menu</button>';
	$o .= '</div><span class="progress" id="progress" aria-hidden="true"></span></header>';
	return $o;
}

/** Header sign-in / account button. $where = 'bar' (desktop header) or 'nav' (inside the mobile menu). */
function ci_account_button( $where ) {
	if ( ! function_exists( 'cic_acct_visible' ) || ! cic_acct_visible() ) return '';
	$cur = in_array( ci_current_view(), [ 'account', 'signin', 'join' ], true ) ? ' aria-current="page"' : '';
	if ( is_user_logged_in() ) {
		$u = wp_get_current_user();
		$parts = preg_split( '/\s+/', trim( (string) $u->display_name ) ) ?: [ '?' ];
		$ini = strtoupper( mb_substr( $parts[0], 0, 1 ) . ( count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '' ) );
		$first = $u->first_name ?: $parts[0];
		$av = '<span class="ac-av" aria-hidden="true">' . esc_html( $ini ) . '</span>';
		$url = ci_page_url( 'account' );
		$out = wp_logout_url( home_url( '/' ) );
		if ( $where !== 'bar' ) return '<a class="nav-acct" href="' . esc_url( $url ) . '"' . $cur . '>' . $av . 'Your account</a><a class="nav-acct nav-out" href="' . esc_url( $out ) . '">Sign out</a>';
		$kind = function_exists( 'cic_user_kind' ) ? cic_user_kind( $u ) : 'admin';
		$links = [ [ '', 'Overview' ] ];
		if ( $kind === 'student' ) array_push( $links, [ 'profile', 'Profile' ], [ 'saved', 'Saved jobs' ], [ 'apps', 'Applications' ] );
		if ( $kind === 'admin' ) array_push( $links, [ 'saved', 'Saved jobs' ], [ 'apps', 'Applications' ] );
		if ( $kind !== 'pending' ) array_push( $links, [ 'events', 'Events' ], [ 'advising', $kind === 'faculty' ? 'Inquiries' : 'Advising & inquiries' ] );
		else $links = [ [ '', 'Your account' ] ];
		$chev = '<svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
		$h  = '<div class="acct-menu"><button class="acct-btn in" type="button" aria-expanded="false" aria-controls="acct-pop"' . $cur . ' aria-label="Account menu: ' . esc_attr( $u->display_name ) . '">' . $av . '<span class="acct-n">' . esc_html( mb_strimwidth( $first, 0, 18, '…' ) ) . '</span>' . $chev . '</button>';
		$h .= '<div class="acct-pop" id="acct-pop" hidden><p class="acct-who"><b>' . esc_html( $u->display_name ) . '</b><span>' . esc_html( $u->user_email ) . '</span></p>';
		foreach ( $links as [ $hash, $label ] ) $h .= '<a href="' . esc_url( $url . ( $hash ? '#' . $hash : '' ) ) . '">' . esc_html( $label ) . '</a>';
		if ( $kind === 'admin' ) $h .= '<a href="' . esc_url( admin_url( 'admin.php?page=cic-accounts' ) ) . '">Review accounts</a>';
		$h .= '<a class="acct-out" href="' . esc_url( $out ) . '">Sign out</a></div></div>';
		return $h;
	}
	$url = ci_page_url( 'signin' );
	return $where === 'bar' ? '<a class="acct-btn" href="' . esc_url( $url ) . '"' . $cur . '>Sign in</a>' : '<a class="nav-acct" href="' . esc_url( $url ) . '"' . $cur . '>Sign in</a>';
}

function ci_render_footer() {
	$cols = [];
	foreach ( ci_nav() as [ $g, $label, $k, $items, $all ] ) {
		$links = array_map( fn( $i ) => [ $i[0], $i[1] ], $items );
		if ( $g === 'partners' ) array_splice( $links, 3, 0, [ [ 'partners', 'Ways to partner' ] ] );
		$cols[] = [ $label, $links ];
	}
	$o  = '<section class="wrap school" aria-labelledby="school-h"><div class="school-in"><div class="school-tx"><p class="eyebrow">Part of the School of Art &amp; Design</p><h2 id="school-h">Programs, resources, and more live on the <i>School of Art &amp; Design website.</i></h2></div>';
	$o .= '<div class="school-acts"><a class="btn hot" href="https://art.illinois.edu/" target="_blank" rel="noopener">Visit art.illinois.edu <span aria-hidden="true">↗</span></a><a class="btn light" href="https://art.illinois.edu/about/" target="_blank" rel="noopener">About Us <span aria-hidden="true">↗</span></a></div></div></section>';
	$o .= '<footer class="foot"><div class="wrap"><div class="foot-grid">';
	$o .= '<div><div class="big" role="img" aria-label="Careers &amp; Industry">' . ci_lockup( 'lockup on-navy', 56 ) . '</div><p style="margin:0;color:var(--mist)">Industry Relations &amp; Careers, School of Art &amp; Design, University of Illinois Urbana-Champaign.</p></div>';
	foreach ( $cols as [ $h, $links ] ) {
		$o .= '<div><h4>' . esc_html( $h ) . '</h4>';
		foreach ( $links as [ $v, $l ] ) $o .= '<a href="' . esc_url( ci_page_url( $v ) ) . '">' . esc_html( $l ) . '</a>';
		$o .= '</div>';
	}
	$o .= '<div><h4>Elsewhere</h4><a href="https://art.illinois.edu" target="_blank" rel="noopener">School of Art &amp; Design ↗</a><a href="https://faa.illinois.edu" target="_blank" rel="noopener">College of Fine &amp; Applied Arts ↗</a><a href="https://illinois.joinhandshake.com" target="_blank" rel="noopener">Handshake ↗</a></div>';
	$o .= '</div><div class="legal"><span>Industry Relations &amp; Careers · School of Art &amp; Design' . ( function_exists( 'cic_policy_url' ) ? ' · <a href="' . esc_url( cic_policy_url( 'privacy' ) ) . '">Privacy notice</a> · <a href="' . esc_url( cic_policy_url( 'terms' ) ) . '">Terms of use</a>' : '' ) . '</span><span>© ' . esc_html( wp_date( 'Y' ) ) . ' University of Illinois Board of Trustees</span></div></div></footer>';
	// Overlays used by the site script
	$o .= '<div class="drawer" id="drawer" hidden role="dialog" aria-modal="true" aria-labelledby="dr-title"><div class="scrim" data-action="close-drawer"></div><div class="panel" id="drawer-panel"></div></div>';
	$o .= '<div class="pal" id="pal" hidden role="dialog" aria-modal="true" aria-label="Quick find"><div class="scrim" data-action="close-pal"></div><div class="box"><div class="in"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><label class="sr" for="pal-q">Search pages, roles and events</label><input id="pal-q" type="text" autocomplete="off" placeholder="Search pages, roles, events…"></div><ul id="pal-list" role="listbox" aria-label="Results"></ul><div class="ft"><span>↑ ↓ to move</span><span>Enter to open</span><span>Esc to close</span></div></div></div>';
	$o .= '<div class="toast" id="toast" role="status" aria-live="polite"></div>';
	return $o;
}
