<?php
/**
 * Site header, footer and overlays (job drawer, Quick find, toast).
 * Menus are edited in Appearance › Menus (see menus.php); ci_nav() below is the built-in navigation they start from.
 * The header and footer are template parts (parts/*.html, see parts.php): their wording is the blocks' settings.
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

function ci_render_header( $a = [] ) {
	$GLOBALS['ci_header_attrs'] = $a; // the Quick find overlay (parts.php) uses its wording
	$t                          = fn( $k ) => ci_part_text( 'ci/header', $a, $k );
	$cur                        = ci_current_view();
	$chev                       = '<svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
	$o                          = '<header class="hdr" id="hdr"><div class="wrap hdr-in">';
	$o                         .= '<a class="logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="Careers &amp; Industry, home">' . ci_lockup() . '</a>';
	$o                         .= '<nav class="nav" id="nav" aria-label="Main">';
	$here                       = trailingslashit( strtok( (string) ( ( is_ssl() ? 'https://' : 'http://' ) . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) ), '?#' ) );
	$is                         = fn( $url, $view ) => ( $view && $view === $cur ) || ( $url && trailingslashit( strtok( $url, '?#' ) ) === $here );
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
	$acct = ci_part_on( 'ci/header', $a, 'showAccount' );
	$o   .= $acct ? ci_account_button( 'nav', $a ) : '';
	$o   .= '</nav>' . ( $acct ? ci_account_button( 'bar', $a ) : '' );
	$o   .= ! ci_part_on( 'ci/header', $a, 'showTheme' ) ? '' : '<button class="theme-btn" type="button" id="theme-btn" data-action="theme" aria-label="Switch to dark mode"><svg class="sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></svg><svg class="moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/></svg></button>';
	$o   .= ! ci_part_on( 'ci/header', $a, 'showFind' ) ? '' : '<button class="find-btn" type="button" data-action="palette" aria-label="Quick find"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="lbl">' . esc_html( $t( 'find' ) ) . '</span><kbd>⌘K</kbd></button>';
	$o   .= '<button class="menu-btn" type="button" id="menu-btn" aria-expanded="false" aria-controls="nav" data-label="' . esc_attr( $t( 'menu' ) ) . '" data-close="' . esc_attr( $t( 'close' ) ) . '">' . esc_html( $t( 'menu' ) ) . '</button>';
	$o   .= '</div><span class="progress" id="progress" aria-hidden="true"></span></header>';
	return $o;
}

/** Header sign-in / account button. $where = 'bar' (desktop header) or 'nav' (inside the mobile menu). */
function ci_account_button( $where, $a = [] ) {
	$t = fn( $k ) => ci_part_text( 'ci/header', $a, $k );
	if ( ! function_exists( 'cic_acct_visible' ) || ! cic_acct_visible() ) {
		return '';
	}
	$cur = in_array( ci_current_view(), [ 'account', 'signin', 'join' ], true ) ? ' aria-current="page"' : '';
	if ( is_user_logged_in() ) {
		$u     = wp_get_current_user();
		$parts = preg_split( '/\s+/', trim( (string) $u->display_name ) ) ?: [ '?' ];
		$ini   = strtoupper( mb_substr( $parts[0], 0, 1 ) . ( count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '' ) );
		$first = $u->first_name ?: $parts[0];
		// Their photo when they added one (no alt: the name is in the button's label), otherwise their initials.
		$photo = function_exists( 'cic_photo_url' ) ? cic_photo_url( $u->ID ) : '';
		$av    = $photo ? '<img class="ac-av" src="' . esc_url( $photo ) . '" alt="" width="32" height="32">' : '<span class="ac-av" aria-hidden="true">' . esc_html( $ini ) . '</span>';
		$url   = ci_page_url( 'account' );
		$out   = wp_logout_url( home_url( '/' ) );
		// The Site tour, started again from any page: the account page with ?tour=menu (tour.js). Only for an account with
		// a tour; the words are the key tour.js uses for Overview's Take the tour, with the same default.
		$tour = function_exists( 'cic_site_tour_role' ) && '' !== cic_site_tour_role( $u->ID );
		$take = fn( $cls ) => $tour ? '<a' . $cls . ' href="' . esc_url( add_query_arg( 'tour', 'menu', $url ) ) . '" data-ci-tour-link>' . esc_html( ci_t( 'Site tour|Link › Take the tour', 'Take the tour' ) ) . '</a>' : '';
		if ( $where !== 'bar' ) {
			return '<a class="nav-acct" href="' . esc_url( $url ) . '"' . $cur . '>' . $av . esc_html( $t( 'account' ) ) . '</a>' . $take( ' class="nav-acct"' ) . '<a class="nav-acct nav-out" href="' . esc_url( $out ) . '">' . esc_html( $t( 'signout' ) ) . '</a>';
		}
		$kind = function_exists( 'cic_user_kind' ) ? cic_user_kind( $u ) : 'admin';
		// Same tabs as the account page (Core plugin's cic_account_tabs, through its per-page memo, which the Site tour
		// shares), so the menu matches what they can see.
		$links = function_exists( 'cic_account_tabs_page' ) ? cic_account_tabs_page( $u->ID ) : [ [ '', 'Your account' ] ];
		$chev  = '<svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
		$h     = '<div class="acct-menu"><button class="acct-btn in" type="button" aria-expanded="false" aria-controls="acct-pop"' . $cur . ' aria-label="Account menu: ' . esc_attr( $u->display_name ) . '">' . $av . '<span class="acct-n">' . esc_html( mb_strimwidth( $first, 0, 18, '…' ) ) . '</span>' . $chev . '</button>';
		$h    .= '<div class="acct-pop" id="acct-pop" hidden><p class="acct-who"><b>' . esc_html( $u->display_name ) . '</b><span>' . esc_html( $u->user_email ) . '</span></p>';
		foreach ( $links as [ $hash, $label ] ) {
			$h .= '<a href="' . esc_url( $url . ( $hash ? '#' . $hash : '' ) ) . '">' . esc_html( $label ) . '</a>';
		}
		if ( $kind === 'admin' ) {
			$h .= '<a href="' . esc_url( admin_url( 'admin.php?page=cic-collections' ) ) . '">WordPress dashboard</a>';
		}
		$h .= $take( '' );
		$h .= '<a class="acct-out" href="' . esc_url( $out ) . '">' . esc_html( $t( 'signout' ) ) . '</a></div></div>';
		return $h;
	}
	$url = ci_page_url( 'signin' );
	$lbl = esc_html( $t( 'signin' ) );
	return $where === 'bar' ? '<a class="acct-btn" href="' . esc_url( $url ) . '"' . $cur . '>' . $lbl . '</a>' : '<a class="nav-acct" href="' . esc_url( $url ) . '"' . $cur . '>' . $lbl . '</a>';
}

function ci_render_footer( $a = [] ) {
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
	$t  = fn( $key ) => ci_part_text( 'ci/footer', $a, $key );
	$o  = '';
	$o .= '<footer class="foot"><div class="wrap"><div class="foot-grid">';
	$o .= '<div><div class="big" role="img" aria-label="Careers &amp; Industry">' . ci_lockup( 'lockup on-navy', 56 ) . '</div><p style="margin:0;color:var(--mist)">' . $k( $t( 'about' ) ) . '</p></div>';
	foreach ( ci_footer_columns() as [ $h, $links ] ) {
		$o .= '<div><h3>' . esc_html( $h ) . '</h3>';
		foreach ( $links as [ $u, $l ] ) {
			$o .= '<a href="' . esc_url( $u ) . '"' . ( ci_is_external( $u ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $l ) . ( ci_is_external( $u ) ? ' ↗' : '' ) . '</a>';
		}
		$o .= '</div>';
	}
	$else = ci_part_on( 'ci/footer', $a, 'showElse' ) ? ci_footer_elsewhere() : [];
	if ( $else ) {
		$o .= '<div><h3>' . esc_html( $t( 'elseH' ) ) . '</h3>';
		foreach ( $else as [ $u, $l ] ) {
			$o .= '<a href="' . esc_url( $u ) . '"' . ( ci_is_external( $u ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $l ) . ( ci_is_external( $u ) ? ' ↗' : '' ) . '</a>';
		}
		$o .= '</div>';
	}
	$o .= '</div><div class="legal"><span>' . $k( $t( 'bottom' ) ) . ( function_exists( 'cic_policy_url' ) && ci_part_on( 'ci/footer', $a, 'showPolicy' ) ? ' · <a href="' . esc_url( cic_policy_url( 'privacy' ) ) . '">Privacy notice</a> · <a href="' . esc_url( cic_policy_url( 'terms' ) ) . '">Terms of use</a>' : '' ) . '</span><span>© ' . esc_html( wp_date( 'Y' ) ) . ' ' . esc_html( $t( 'holder' ) ) . '</span></div></div></footer>';
	return $o;
}
