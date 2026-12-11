<?php
/**
 * The WordPress admin menus, organized by job:
 *
 *  Careers & Industry   (running the program)
 *    Dashboard        what needs attention, and whether the feeds and email are working
 *    Accounts         review queue, all accounts, organizations, jobs & proposals, invitations, graduating, Administrators
 *    Relationships    Organizations and Contacts, one search (needs Manage relationships; inc/relationships/page.php)
 *    Contacts         people the program knows (needs Manage relationships)
 *    Tags             the Contacts' tags (needs Manage relationships)
 *    Advising         requests and appointments
 *    Inquiries        messages from the contact form
 *    Events           all events · sign-ups and check-in · portfolio reviews · the Illinois Design Expo
 *    Reports          reports · activity log
 *    Settings         accounts & sign-in · permissions · relationships · advising hours · inquiries · email · job board feed · personal data
 *
 *  Site Content         (what the pages show)
 *    Overview, Pages, Student Portfolios, Pathways, Role Titles, Industries, Majors, Menus, Footer
 *
 * Old addresses (page=cic-jobs, cic-signups, cic-site, the Events calendar tab, and the Accounts tabs that moved) redirect to their new place.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Where things live now. */
function cic_admin_url( $page, $tab = '', $args = [] ) {
	return add_query_arg( array_merge( [ 'page' => $page ], $tab ? [ 'tab' => $tab ] : [], $args ), admin_url( 'admin.php' ) );
}

/* ---------- Menus ---------- */
add_action(
	'admin_menu',
	function () {
		// the counts only show to people who can act on them, so skip the queries for everyone else
		$mgr = current_user_can( 'manage_options' );
		// recounted at most once a minute: these queries otherwise run on every admin page
		$counts = $mgr ? get_transient( 'cic_menu_counts' ) : [ 0, 0 ];
		if ( ! is_array( $counts ) ) {
			$counts = [
				count(
					get_posts(
						[
							'post_type'   => 'ci_adv_request',
							'post_status' => 'private',
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'ci_status',
							'meta_value'  => 'pending',
						]
					)
				),
				function_exists( 'cic_pending_count' ) ? cic_pending_count() : 0,
			];
			set_transient( 'cic_menu_counts', $counts, MINUTE_IN_SECONDS );
		}
		[ $adv, $acc ] = $counts;
		$all           = $adv + $acc;
		$b             = fn( $n ) => $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '';
		add_menu_page( 'Careers & Industry', 'Careers & Industry' . $b( $all ), 'edit_posts', 'cic-collections', 'cic_dashboard_page', 'dashicons-portfolio', 25 );
		add_submenu_page( 'cic-collections', 'Dashboard', 'Dashboard', 'edit_posts', 'cic-collections', 'cic_dashboard_page' );
		add_submenu_page( 'cic-collections', 'Accounts', 'Accounts' . $b( $acc ), 'manage_options', 'cic-accounts', 'cic_accounts_page' );
		add_submenu_page( 'cic-collections', 'Advising', 'Advising' . $b( $adv ), 'manage_options', 'cic-advising', 'cic_advising_hub' );
		add_submenu_page( 'cic-collections', 'Events', 'Events', 'manage_options', 'cic-events', 'cic_events_hub' );
		add_submenu_page( 'cic-collections', 'Reports', 'Reports', 'manage_options', 'cic-reports', 'cic_reports_hub' );
		add_submenu_page( 'cic-collections', 'Settings', 'Settings', 'manage_options', 'cic-settings', 'cic_settings_hub' );

		// Old addresses, kept so bookmarks and email links still work (they redirect; see below).
		foreach ( [ 'cic-jobs', 'cic-signups', 'cic-site' ] as $old ) {
			add_submenu_page( '', 'Moved', 'Moved', 'manage_options', $old, '__return_null' );
		}

		add_menu_page( 'Site Content', 'Site Content', 'edit_posts', 'cic-content', 'cic_content_page', 'dashicons-layout', 26 );
		add_submenu_page( 'cic-content', 'Site Content', 'Overview', 'edit_posts', 'cic-content', 'cic_content_page' );
		add_submenu_page( 'cic-content', 'Pages', 'Pages', 'edit_pages', 'edit.php?post_type=page' );
		add_submenu_page( 'cic-content', 'Majors', 'Majors', 'manage_categories', 'edit-tags.php?taxonomy=ci_major' );
		add_submenu_page( 'cic-content', 'Menus', 'Menus', 'edit_theme_options', 'nav-menus.php' );
	},
	9
);

/* Put each menu's items in a sensible order (collections and Inquiries are added by WordPress itself). */
add_action(
	'admin_menu',
	function () {
		global $submenu;
		$order = [
			'cic-collections' => [ 'cic-collections', 'cic-accounts', 'cic-relationships', 'edit.php?post_type=ci_contact', 'edit-tags.php?taxonomy=ci_contact_tag&post_type=ci_contact', 'cic-advising', 'edit.php?post_type=ci_inquiry', 'cic-events', 'cic-reports', 'cic-settings' ],
			'cic-content'     => [ 'cic-content', 'edit.php?post_type=page', 'edit.php?post_type=ci_portfolio', 'edit.php?post_type=ci_pathway', 'edit.php?post_type=ci_role', 'edit.php?post_type=ci_industry', 'edit-tags.php?taxonomy=ci_major', 'nav-menus.php', 'ci-footer' ],
		];
		foreach ( $order as $parent => $slugs ) {
			if ( empty( $submenu[ $parent ] ) ) {
				continue;
			}
			usort(
				$submenu[ $parent ],
				function ( $a, $b ) use ( $slugs ) {
					$x = array_search( $a[2], $slugs, true );
					$y = array_search( $b[2], $slugs, true );
					return ( $x === false ? 99 : $x ) <=> ( $y === false ? 99 : $y );
				}
			);
			$submenu[ $parent ] = array_values( $submenu[ $parent ] );
		}
	},
	999
);

/* Tags for Contacts: WordPress doesn't list a taxonomy under a post type that sits in a custom menu, so staff get it here. */
add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'cic-collections', 'Tags', 'Tags', 'cic_manage_relationships', 'edit-tags.php?taxonomy=ci_contact_tag&post_type=ci_contact' );
	}
);
add_filter(
	'submenu_file',
	function ( $file ) {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $s && $s->taxonomy === 'ci_contact_tag' ? 'edit-tags.php?taxonomy=ci_contact_tag&post_type=ci_contact' : $file;
	}
);

/* Keep the right menu open on the core screens that belong to Site Content. */
add_filter(
	'parent_file',
	function ( $file ) {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $s ) {
			return $file;
		}
		if ( $s->id === 'nav-menus' && isset( $_GET['ci'] ) ) {
			return 'cic-content';
		}
		if ( $s->taxonomy === 'ci_contact_tag' ) {
			return 'cic-collections';
		}
		if ( $s->taxonomy === 'ci_major' ) {
			return 'cic-content';
		}
		if ( $s->post_type && in_array( $s->post_type, [ 'ci_portfolio', 'ci_pathway', 'ci_role', 'ci_industry' ], true ) ) {
			return 'cic-content';
		}
		return $file;
	}
);

/* ---------- Old addresses ---------- */
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || cic_is_post() || empty( $_GET['page'] ) ) {
			return;
		}
		$p    = sanitize_key( $_GET['page'] );
		$tab  = sanitize_key( $_GET['tab'] ?? '' );
		$keep = array_diff_key(
			$_GET,
			[
				'page' => 1,
				'tab'  => 1,
			]
		);
		$to   = null;
		if ( $p === 'cic-signups' ) {
			$to = cic_admin_url( 'cic-events', 'signups', $keep );
		}
		if ( $p === 'cic-events' && $tab === 'calendar' ) { // the calendar screen is gone; its place is All events
			$to = cic_admin_url( 'cic-events', 'events', $keep );
		}
		if ( $p === 'cic-jobs' ) {
			$to = cic_admin_url( 'cic-settings', 'jobs' );
		}
		if ( $p === 'cic-site' ) {
			$to = cic_admin_url( 'cic-settings', 'email' );
		}
		if ( $p === 'cic-accounts' ) {
			$moved = [
				'reports'  => [ 'cic-reports', 'reports' ],
				'activity' => [ 'cic-reports', 'activity' ],
				'settings' => [ 'cic-settings', 'accounts' ],
				'perms'    => [ 'cic-settings', 'perms' ],
			];
			if ( isset( $moved[ $tab ] ) ) {
				$to = cic_admin_url( $moved[ $tab ][0], $moved[ $tab ][1], $keep );
			}
		}
		if ( $to ) {
			wp_safe_redirect( $to );
			exit; }
	}
);

/* ---------- Tabbed pages ---------- */
/** Run a page function written as a stand-alone screen and show it inside a tab: drop its own wrapper and title. */
function cic_embed( $fn ) {
	ob_start();
	call_user_func( $fn );
	$h = (string) ob_get_clean();
	$h = preg_replace( '#<div class="wrap( [^"]*)?">#', '<div class="cic-tabbody$1">', $h, 1 );
	return preg_replace( '#<h1>.*?</h1>#s', '', $h, 1 );
}
function cic_hub( $page, $title, $tabs, $intro = '' ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tab = sanitize_key( $_GET['tab'] ?? '' );
	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = array_key_first( $tabs );
	}
	// account forms on these tabs post back here
	$msg = '';
	foreach ( [ 'cic_accounts_actions', 'cic_perms_actions', 'cic_convert_actions', 'cic_admins_actions' ] as $f ) {
		if ( ! $msg && function_exists( $f ) ) {
			$msg = $f();
		}
	}
	echo '<div class="wrap cic-admin"><h1>' . esc_html( $title ) . '</h1>';
	if ( $intro ) {
		echo '<p class="description" style="max-width:820px">' . wp_kses_post( $intro ) . '</p>';
	}
	if ( is_wp_error( $msg ) ) { // a handler that refused shows as an error
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $msg->get_error_message() ) . '</p></div>';
	} elseif ( $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
	// a save the sanitizer refused leaves an error of its own; the tab prints that, so "Saved." would contradict it
	$refused = array_filter(
		get_settings_errors(),
		fn( $e ) => 'error' === ( $e['type'] ?? '' )
	);
	if ( ! empty( $_GET['settings-updated'] ) && ! $refused ) {
		echo '<div class="notice notice-success is-dismissible"><p>Saved.</p></div>';
	}
	echo '<nav class="nav-tab-wrapper">';
	foreach ( $tabs as $k => [ $label ] ) {
		echo '<a class="nav-tab' . ( $tab === $k ? ' nav-tab-active' : '' ) . '" href="' . esc_url( cic_admin_url( $page, $k ) ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</nav><div class="cic-hub-body">';
	echo cic_embed( $tabs[ $tab ][1] ); // phpcs:ignore -- the tab's own screen escapes its output
	echo '</div></div>';
}

function cic_advising_hub() {
	$n = count(
		get_posts(
			[
				'post_type'   => 'ci_adv_request',
				'post_status' => 'private',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => 'ci_status',
				'meta_value'  => 'pending',
			]
		)
	);
	cic_hub(
		'cic-advising',
		'Advising',
		[
			'requests' => [ 'Requests and open times' . ( $n ? ' (' . $n . ')' : '' ), fn() => cic_adv_admin_page( 'requests' ) ],
		],
		'Weekly hours, the calendar link and booking rules are in <a href="' . esc_url( cic_admin_url( 'cic-settings', 'advising' ) ) . '">Settings › Advising</a>.'
	);
}
function cic_events_hub() {
	cic_hub(
		'cic-events',
		'Events',
		[
			'events'  => [ 'All events', 'cic_events_admin_page' ],
			'signups' => [ 'Sign-ups and check-in', 'cic_signups_page' ],
			'reviews' => [ 'Portfolio reviews', 'cic_rev_admin_page' ],
			'expo'    => [ 'Illinois Design Expo', 'cic_expo_admin_page' ],
		]
	);
}
function cic_reports_hub() {
	cic_hub(
		'cic-reports',
		'Reports',
		[
			'reports'  => [ 'Reports', 'cic_accounts_reports' ],
			'activity' => [ 'Activity log', 'cic_accounts_activity' ],
		]
	);
}
/*
 * The account screens' forms (approve, permissions, conversion, administrators) run before the page is drawn, then
 * come back to it with the result as a one-time notice, so refreshing the page can't send the form again (1.21.0).
 */
add_action(
	'admin_init',
	function () {
		if ( empty( $_POST ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only checks for a form; each handler verifies its own nonce
			return;
		}
		foreach ( [ 'cic_accounts_actions', 'cic_perms_actions', 'cic_convert_actions', 'cic_admins_actions' ] as $f ) {
			$msg = function_exists( $f ) ? $f() : '';
			if ( is_wp_error( $msg ) ) { // a handler that refused shows as an error
				cic_flash( false, $msg->get_error_message() );
				cic_flash_back();
			}
			if ( $msg ) {
				cic_flash( true, wp_strip_all_tags( html_entity_decode( $msg, ENT_QUOTES, 'UTF-8' ) ) );
				cic_flash_back();
			}
		}
	}
);
function cic_settings_hub() {
	$guides = function_exists( 'ci_guide_settings_form' ) ? [ 'guides' => [ 'Guides', 'ci_guide_settings_form' ] ] : []; // from the theme
	cic_hub(
		'cic-settings',
		'Settings',
		[
			'accounts'      => [ 'Accounts and sign-in', 'cic_accounts_settings' ],
			'perms'         => [ 'Permissions', 'cic_accounts_perms' ],
			'relationships' => [ 'Relationships', 'cic_rel_settings_page' ],
			'advising'      => [ 'Advising', fn() => cic_adv_admin_page( 'settings' ) ],
			'inquiries'     => [ 'Inquiries', 'cic_inquiry_settings_form' ],
			'email'         => [ 'Email', 'cic_email_settings_page' ],
			'analytics'     => [ 'Analytics', 'cic_analytics_settings_form' ],
			'review-areas'  => [ 'Expertise Areas', 'cic_rev_areas_page' ],
			'review-survey' => [ 'Session Survey', 'cic_rev_survey_page' ],
			'jobs'          => [ 'Job board feed', 'cic_jobs_settings_page' ],
			'data'          => [ 'Personal data', 'cic_privacy_settings' ],
		] + $guides,
		'Everything that changes how the site works. Events are added and changed in <a href="' . esc_url( cic_admin_url( 'cic-events', 'events' ) ) . '">Events › All events</a>.'
	);
}

/* ---------- Dashboard ---------- */
function cic_dash_card( $n, $label, $sub, $url, $due = true ) {
	return '<a class="cic-card' . ( $n && $due ? ' is-due' : '' ) . '" href="' . esc_url( $url ) . '"><span class="n">' . (int) $n . '</span><b>' . esc_html( $label ) . '</b><span>' . esc_html( $sub ) . '</span></a>';
}
function cic_dashboard_page() {
	$admin = current_user_can( 'manage_options' );
	echo '<div class="wrap cic-admin"><h1>Careers &amp; Industry</h1>';
	if ( $admin && function_exists( 'cic_dash_queue' ) ) {
		$q   = cic_dash_queue();
		$adv = cic_dash_advising();
		$inq = cic_dash_inquiries();
		$ev  = cic_dash_events();
		$su  = array_sum( array_map( fn( $e ) => $e['confirmed'], $ev ) );
		echo '<h2 class="title">Needs attention</h2><div class="cic-cards">';
		echo cic_dash_card( count( $q ), 'To review', $q ? 'Oldest waiting since ' . wp_date( 'M j', $q[0]['since'] ) : 'All caught up', cic_acct_url() );
		echo cic_dash_card( count( $adv['pending'] ), 'Advising requests', count( $adv['pending'] ) ? 'Waiting to confirm' : count( $adv['upcoming'] ) . ' booked in the next 3 weeks', cic_admin_url( 'cic-advising' ) );
		$new_inq = function_exists( 'cic_inq_new_count' ) ? cic_inq_new_count() : 0;
		echo cic_dash_card( $new_inq, 'New inquiries', $new_inq ? 'Not answered yet' : $inq['month'] . ' in the last 30 days', admin_url( 'edit.php?post_type=ci_inquiry&inq_status=new' ) );
		echo cic_dash_card( $su, 'Event sign-ups', count( $ev ) . ' upcoming events', cic_admin_url( 'cic-events', 'signups' ), false );
		$rv = function_exists( 'cic_rev_dash' ) ? cic_rev_dash() : [ 'events' => 0 ];
		if ( $rv['events'] ) {
			$bits = array_filter(
				[
					$rv['alerts'] ? $rv['alerts'] . ( 1 === $rv['alerts'] ? ' Review Event changed' : ' Review Events changed' ) : '',
					$rv['people'] ? $rv['people'] . ( 1 === $rv['people'] ? ' event has Reviewers waiting' : ' events have Reviewers waiting' ) : '',
				]
			);
			echo cic_dash_card( $rv['need'], 'Portfolio reviews', $bits ? implode( ' · ', $bits ) : $rv['events'] . ' upcoming events', cic_admin_url( 'cic-events', 'reviews' ) );
		}
		$xp = function_exists( 'cic_expo_dash' ) ? cic_expo_dash() : [ 'expo' => 0 ];
		if ( $xp['expo'] ) { // only while there's a current Expo
			echo cic_dash_card( $xp['need'], 'Illinois Design Expo', $xp['need'] ? $xp['need'] . ( 1 === $xp['need'] ? ' table registration to confirm' : ' table registrations to confirm' ) : 'All caught up', cic_admin_url( 'cic-events', 'expo', [ 'expo' => $xp['expo'] ] ) );
		}
		echo '</div>';
		if ( $q ) {
			echo '<table class="widefat striped" style="max-width:1000px;margin-top:12px"><tbody>';
			foreach ( array_slice( $q, 0, 6 ) as $x ) {
				echo '<tr><td style="width:190px">' . esc_html( $x['type'] ) . '</td><td><b>' . esc_html( $x['name'] ) . '</b><br><span class="description">' . esc_html( $x['detail'] ) . '</span></td><td style="width:150px">' . esc_html( wp_date( 'M j', $x['since'] ) ) . '</td><td style="width:90px"><a class="button button-small" href="' . esc_url( $x['url'] ) . '">Review</a></td></tr>';
			}
			echo '</tbody></table>';
		}
	}
	if ( $admin ) {
		cic_dashboard_health(); // feed errors, mail and update status are for Administrators only
	}
	cic_dashboard_edit();
	echo '<h2 class="title" style="margin-top:28px">Where things are</h2><div class="cic-map">';
	$map = [
		[ 'Accounts', 'Review queue, all accounts, organizations, jobs and proposals, invitations, graduating seniors, Administrators.', cic_acct_url() ],
		[ 'Advising', 'Requests waiting to confirm, upcoming appointments and open times.', cic_admin_url( 'cic-advising' ) ],
		[ 'Inquiries', 'Messages from the contact form, with their status (New, Replied, Closed).', admin_url( 'edit.php?post_type=ci_inquiry' ) ],
		[ 'Events', 'All events (add and change them here), sign-ups and check-in, portfolio reviews, the Illinois Design Expo.', cic_admin_url( 'cic-events' ) ],
		[ 'Reports', 'Measures of success and other reports (with CSV), and the activity log.', cic_admin_url( 'cic-reports' ) ],
		[ 'Settings', 'Accounts and sign-in, permissions, advising hours, inquiries, email, job board feed.', cic_admin_url( 'cic-settings' ) ],
		[ 'Site Content', 'Pages and their wording, portfolios, pathways, menus, and the header, footer and messages.', admin_url( 'admin.php?page=cic-content' ) ],
	];
	foreach ( $map as [ $t, $d, $u ] ) {
		echo '<a href="' . esc_url( $u ) . '"><b>' . esc_html( $t ) . '</b><span>' . esc_html( $d ) . '</span></a>';
	}
	echo '</div></div>';
}

/** Dashboard: a link to every page's editor, the site-wide wording and the emails; then what was changed lately (1.21.0). */
function cic_dashboard_edit() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	echo '<h2 class="title" style="margin-top:28px">Edit the site</h2><p class="description">Each page’s wording is edited on the page itself: click any text, or select a section and use its Wording panel.</p><div class="cic-edit-links">';
	$ids = array_filter( array_map( 'intval', (array) get_option( 'ci_pages', [] ) ) );
	if ( $ids ) {
		_prime_post_caches( array_values( $ids ), false, false );
	}
	foreach ( $ids as $view => $id ) {
		if ( in_array( $view, [ 'account', 'signin', 'join' ], true ) || get_post_status( $id ) !== 'publish' ) {
			continue;
		}
		echo '<a href="' . esc_url( get_edit_post_link( $id, 'raw' ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>';
	}
	if ( current_user_can( 'edit_theme_options' ) ) {
		echo '<a class="is-other" href="' . esc_url( admin_url( 'admin.php?page=ci-footer' ) ) . '">Site messages</a><a class="is-other" href="' . esc_url( admin_url( 'site-editor.php?postType=wp_template_part' ) ) . '">Header &amp; footer</a><a class="is-other" href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">Menus</a>';
	}
	if ( current_user_can( 'manage_options' ) ) {
		echo '<a class="is-other" href="' . esc_url( cic_admin_url( 'cic-settings', 'email' ) ) . '">Emails</a>';
	}
	echo '</div>';
	// recent changes: pages and the site's posts, and edited emails
	$items = [];
	foreach ( get_posts(
		[
			'post_type'   => array_values( array_unique( array_merge( [ 'page', 'ci_role', 'ci_industry' ], array_keys( cic_fields() ) ) ) ), // pages and the collections
			'post_status' => [ 'publish', 'draft', 'pending' ],
			'numberposts' => 8,
			'orderby'     => 'modified',
			'order'       => 'DESC',
		]
	) as $p ) {
		$at = (int) get_post_modified_time( 'U', true, $p );
		if ( $at <= 0 ) {
			continue; // drafts WordPress hasn't dated
		}
		$items[] = [ $at, get_the_title( $p ) ?: '(no title)', get_edit_post_link( $p->ID, 'raw' ), get_post_type_object( $p->post_type )->labels->singular_name ?? 'Page', (int) get_post_meta( $p->ID, '_edit_last', true ) ];
	}
	if ( function_exists( 'cic_email_saved' ) && current_user_can( 'manage_options' ) ) {
		foreach ( cic_email_saved() as $id => $e ) {
			$d = cic_email_defs()[ $id ] ?? null;
			if ( $d ) {
				$items[] = [ (int) ( $e['at'] ?? 0 ), $d['label'], add_query_arg( 'email', $id, cic_admin_url( 'cic-settings', 'email' ) ), 'Email', (int) ( $e['by'] ?? 0 ) ];
			}
		}
	}
	usort( $items, fn( $a, $b ) => $b[0] <=> $a[0] );
	if ( $items ) {
		echo '<h3 style="margin:20px 0 6px">Recently changed</h3><table class="widefat striped cic-recent"><tbody>';
		foreach ( array_slice( $items, 0, 8 ) as [ $at, $title, $url, $kind, $by ] ) {
			$who = $by ? get_userdata( $by ) : null;
			echo '<tr><td class="w">' . esc_html( human_time_diff( $at ) ) . ' ago</td><td><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a> <span class="description">' . esc_html( $kind ) . '</span></td><td class="description">' . esc_html( $who ? $who->display_name : '' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}

/* ---------- Site Content overview ---------- */
function cic_content_page() {
	$cnt = function ( $pt ) {
		$c = wp_count_posts( $pt );
		return [ (int) ( $c->publish ?? 0 ), (int) ( $c->draft ?? 0 ) ];
	};
	echo '<div class="wrap cic-admin"><h1>Site Content</h1><p class="description" style="max-width:820px">What the public pages show. Page wording is edited on each page, section by section; the lists below fill in the student portfolios and pathways. Organizations’ logos and details are managed in Accounts › Organizations.</p>';
	echo '<div class="cic-map">';
	echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '"><b>Pages</b><span>Each page’s sections and wording, in the block editor.</span></a>';
	echo '<a href="' . esc_url( admin_url( 'nav-menus.php?ci=1' ) ) . '"><b>Menus</b><span>Header navigation and footer links.</span></a>';
	if ( function_exists( 'ci_footer_page' ) ) {
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=ci-footer' ) ) . '"><b>Header &amp; footer</b><span>Header buttons, the footer, the page-not-found page and the site’s messages.</span></a>';
	}
	echo '</div><h2 class="title" style="margin-top:28px">Collections</h2><table class="widefat striped" style="max-width:1000px"><thead><tr><th>Collection</th><th>Published</th><th>Drafts</th><th>Shows on</th></tr></thead><tbody>';
	foreach ( [
		'ci_portfolio' => 'Portfolio › Student portfolios',
		'ci_pathway'   => 'Pathways',
		'ci_role'      => 'Pathways',
		'ci_industry'  => 'Pathways',
	] as $pt => $where ) {
		$o = get_post_type_object( $pt );
		if ( ! $o ) {
			continue;
		} [ $pub, $dr ] = $cnt( $pt );
		echo '<tr><td><a href="' . esc_url( admin_url( 'edit.php?post_type=' . $pt ) ) . '"><b>' . esc_html( $o->labels->name ) . '</b></a></td><td>' . (int) $pub . '</td><td>' . (int) $dr . '</td><td>' . esc_html( $where ) . '</td></tr>';
	}
	$pending = function_exists( 'cic_org_move_pending' ) && cic_org_move_pending() ? ' <strong class="cic-move-pending">The old Employers, Community Partners and Alumni entries aren’t on the public pages until they’re moved to Organizations' . ( current_user_can( 'manage_options' ) ? ': <a href="' . esc_url( admin_url( 'admin.php?page=cic-accounts&tab=orgs&move=1' ) ) . '">move them</a>' : ' (an Administrator moves them)' ) . '.</strong>' : '';
	echo '<tr><td>' . ( current_user_can( 'manage_options' ) ? '<a href="' . esc_url( cic_acct_url( [ 'tab' => 'orgs' ] ) ) . '"><b>Organizations</b></a>' : '<b>Organizations</b>' ) . '</td><td colspan="3">Logos and details are managed in Organizations.' . $pending . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $pending is built from escaped parts
	echo '<tr><td><a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=ci_major' ) ) . '"><b>Majors</b></a></td><td colspan="2">' . (int) wp_count_terms(
		[
			'taxonomy'   => 'ci_major',
			'hide_empty' => false,
		]
	) . '</td><td>Filters and tags across the collections</td></tr>';
	echo '</tbody></table><p class="description" style="margin-top:12px">Sample drafts are never shown on the site. Replace their details, add a featured image, then publish.</p></div>';
}


function cic_dashboard_health() {
	echo '<h2 class="title" style="margin-top:28px">Is everything working?</h2>';
	$jobs = cic_jobs_fetch();
	$adv  = cic_adv_fetch();
	// a feed that failed since its last good read is served from that copy (a day at most for jobs, 6 hours for advising): say so
	$jerr = get_option( 'cic_jobs_last_error' );
	$alog = get_option( 'cic_adv_log' );
	$jnow = is_array( $jerr ) ? ' (the last good copy: the feed failed ' . wp_date( 'M j, g:i a', (int) $jerr['time'] ) . ': ' . $jerr['msg'] . ')' : '';
	$anow = is_array( $alog ) && empty( $alog['ok'] ) ? ' from the last good copy (the calendar failed ' . wp_date( 'M j, g:i a', (int) $alog['time'] ) . ': ' . $alog['msg'] . ')' : '';
	echo '<table class="widefat striped" style="max-width:1000px"><tbody>';
	$row = fn( $label, $url, $line ) => '<tr><td style="width:170px;white-space:nowrap"><a href="' . esc_url( $url ) . '"><b>' . esc_html( $label ) . '</b></a></td><td>' . $line . '</td></tr>';
	// $row() escapes its label and link; every status comes from cic_status_line(), which escapes its text
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
	echo $row( 'Job board feed', cic_admin_url( 'cic-settings', 'jobs' ), is_wp_error( $jobs ) ? cic_status_line( false, $jobs->get_error_message() ) : cic_status_line( true, count( $jobs ) . ' postings' . $jnow ) );
	echo $row( 'Advising calendar', cic_admin_url( 'cic-settings', 'advising' ), is_wp_error( $adv ) ? cic_status_line( false, $adv->get_error_message() ) : cic_status_line( true, 'Busy times are being read' . $anow ) );
	echo $row( 'Email', cic_admin_url( 'cic-settings', 'email' ), cic_smtp_ready() ? cic_status_line( true, 'An SMTP mailer is active' ) : cic_status_line( false, 'No SMTP plugin found; email may not arrive. Install WP Mail SMTP or similar.' ) );
	if ( class_exists( 'CI_GitHub_Updater' ) ) {
		[ $uok, $umsg ] = CI_GitHub_Updater::status();
		echo $row( 'Updates', admin_url( 'update-core.php' ), cic_status_line( $uok, $umsg ) ); }
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '</tbody></table>';
}
