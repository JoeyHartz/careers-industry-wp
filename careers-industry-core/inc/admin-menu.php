<?php
/**
 * The WordPress admin menus: one top-level menu per job, and every screen in the menu (2026-12-14, admin redesign step 1).
 *
 *  Home            what needs attention, what is coming up, my tasks, and whether the feeds and email are working
 *  Accounts        All accounts · Needs review · Invitations · Graduating (one account opens its own page)
 *  Partners        Organizations · Contacts · Tasks · Proposals · Import and export · Settings
 *                  (one Organizations list for every Administrator, each Organization's page its side panel; Contacts,
 *                  Tasks and Import and export need Manage relationships; inc/relationships/page.php)
 *  Knowledge       the Knowledge pages (Manage relationships only; drawn by the same app)
 *  Jobs            Active · Closed (the stored jobs, inc/jobs-admin.php) · Saved · New prospects (both Manage
 *                  relationships; drawn by the same app) · Application tracking (inc/jobs-tracking.php) · Trends
 *                  (inc/jobs-trends.php) · Settings (the job board feed)
 *  Events          All events · Sign-ups and check-in · Portfolio reviews (with Expertise Areas and Session Survey) · Illinois Design Expo
 *                  · Plan templates (Manage relationships)
 *  Advising        Requests · Settings
 *  Inquiries       Inbox · Settings
 *  Site Content    Overview · Pages · Featured portfolios · Pathways (Pathways, Role Titles and Industries on one screen,
 *                  inc/pathways-admin.php) · Majors · Menus · Site messages · Page snapshots · Convert pages
 *  Reports         Reports · Activity log
 *  Settings        Accounts · Administration · Emails · Analytics · Personal data · Guides
 *  ── then WordPress's own menus. Posts and Comments are hidden (the site has neither), and Pages lives in Site Content.
 *
 * A tab of a page is a submenu item addressed as admin.php?page=…&tab=…, so the menu shows where you are.
 * Every older address redirects to its new place (cic_admin_moved()), so bookmarks and links in emails still work.
 * The names changed again on 2026-12-15 (People became Accounts, Organizations became Partners, Knowledge got its own
 * menu); the page addresses kept their old names (cic-accounts, cic-orgs), so only Knowledge's address moved. Jobs came
 * the same day (IA phase 2): Partners' Saved jobs tab became Jobs › Saved and Jobs › New prospects, and Settings › Job
 * board feed became Jobs › Settings. Its address, cic-jobs, is the one the job board's settings had before 2026-12-14.
 * Then (IA phase 3) Site Content's Pathways, Role Titles and Industries became one Pathways screen (cic-pathways), and
 * (IA phase 4) Jobs › Active and Closed came first in Jobs, so the menu opens on Active. Jobs › Application tracking
 * came next (IA phase 5a), then Jobs › Trends (IA phase 5b).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Where things live now. */
function cic_admin_url( $page, $tab = '', $args = [] ) {
	return add_query_arg( array_merge( [ 'page' => $page ], $tab ? [ 'tab' => $tab ] : [], $args ), admin_url( 'admin.php' ) );
}

/** An Organization's page: its panel on Organizations (2026-12-14, admin redesign step 3). */
function cic_org_admin_url( $oid ) {
	return cic_admin_url( 'cic-orgs' ) . '#org-' . (int) $oid;
}

/** A link to an Organization's page, its name escaped; just the name when there is no Organization. */
function cic_org_admin_link( $oid, $name = '' ) {
	$name = '' !== (string) $name ? (string) $name : cic_ptitle( (int) $oid );
	return (int) $oid ? '<a href="' . esc_url( cic_org_admin_url( $oid ) ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
}

/** The menu slug of a page's tab: the address WordPress links to and highlights. */
function cic_menu_tab( $page, $tab ) {
	return 'admin.php?page=' . $page . '&tab=' . $tab;
}

/**
 * Tabs that show under another tab in the menu: their screen is part of that tab's job (Expertise Areas and the Session
 * Survey belong to Portfolio reviews). page => [ tab => the tab the menu highlights ].
 */
const CIC_TAB_UNDER = [
	'cic-events' => [
		'review-areas'  => 'reviews',
		'review-survey' => 'reviews',
	],
];

/** The pending Advising Requests and accounts waiting for review, counted at most once a minute for the menu's badges. */
function cic_menu_counts() {
	// the counts only show to people who can act on them, so skip the queries for everyone else
	if ( ! current_user_can( 'manage_options' ) ) {
		return [ 0, 0 ];
	}
	// recounted at most once a minute: these queries otherwise run on every admin page
	$counts = get_transient( 'cic_menu_counts' );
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
	return $counts;
}

/** A menu badge: a count in WordPress's own bubble, or nothing when it is 0. */
function cic_menu_badge( $n ) {
	return $n ? ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>' : '';
}

/* ---------- Menus ---------- */
add_action(
	'admin_menu',
	function () {
		[ $adv, $acc ] = cic_menu_counts();
		$b             = 'cic_menu_badge';

		add_menu_page( 'Home', 'Home', 'edit_posts', 'cic-collections', 'cic_dashboard_page', 'dashicons-admin-home', 2 );

		add_menu_page( 'Accounts', 'Accounts' . $b( $acc ), 'manage_options', 'cic-accounts', 'cic_accounts_page', 'dashicons-groups', 3 );
		add_submenu_page( 'cic-accounts', 'All accounts', 'All accounts', 'manage_options', 'cic-accounts', 'cic_accounts_page' );
		add_submenu_page( 'cic-accounts', 'Needs review', 'Needs review' . $b( $acc ), 'manage_options', cic_menu_tab( 'cic-accounts', 'pending' ) );
		add_submenu_page( 'cic-accounts', 'Invitations', 'Invitations', 'manage_options', cic_menu_tab( 'cic-accounts', 'invites' ) );
		add_submenu_page( 'cic-accounts', 'Graduating', 'Graduating', 'manage_options', cic_menu_tab( 'cic-accounts', 'graduating' ) );

		// one item per tab; the relationship tabs only for Manage relationships (cic_orgs_tabs())
		add_menu_page( 'Partners', 'Partners', 'manage_options', 'cic-orgs', 'cic_orgs_hub', 'dashicons-building', 3 );
		add_submenu_page( 'cic-orgs', 'Organizations', 'Organizations', 'manage_options', 'cic-orgs', 'cic_orgs_hub' );
		foreach ( cic_orgs_tabs() as $k => $t ) {
			if ( 'orgs' !== $k ) {
				add_submenu_page( 'cic-orgs', $t[0], $t[0], 'manage_options', cic_menu_tab( 'cic-orgs', $k ) );
			}
		}
		if ( cic_rel_can() ) { // Knowledge pages are relationship work: its own menu, drawn by the same app
			add_menu_page( 'Knowledge', 'Knowledge', 'manage_options', 'cic-knowledge', 'cic_knowledge_hub', 'dashicons-book', 3 );
		}
		// Jobs: its first item, Active, opens the page (cic-jobs)
		add_menu_page( 'Jobs', 'Jobs', 'manage_options', 'cic-jobs', 'cic_jobs_hub', 'dashicons-portfolio', 3 );
		$jobs  = cic_jobs_tabs();
		$first = array_key_first( $jobs );
		// the tabs are links into cic-jobs, with no page of their own: a callback would make each slug a page name
		add_submenu_page( 'cic-jobs', $jobs[ $first ][0], $jobs[ $first ][0], 'manage_options', 'cic-jobs', 'cic_jobs_hub' );
		foreach ( $jobs as $k => $t ) {
			if ( $first !== $k ) {
				add_submenu_page( 'cic-jobs', $t[0], $t[0], 'manage_options', cic_menu_tab( 'cic-jobs', $k ) );
			}
		}

		add_menu_page( 'Events', 'Events', 'manage_options', 'cic-events', 'cic_events_hub', 'dashicons-calendar-alt', 3 );
		add_submenu_page( 'cic-events', 'All events', 'All events', 'manage_options', 'cic-events', 'cic_events_hub' );
		add_submenu_page( 'cic-events', 'Sign-ups and check-in', 'Sign-ups and check-in', 'manage_options', cic_menu_tab( 'cic-events', 'signups' ) );
		add_submenu_page( 'cic-events', 'Portfolio reviews', 'Portfolio reviews', 'manage_options', cic_menu_tab( 'cic-events', 'reviews' ) );
		add_submenu_page( 'cic-events', 'Illinois Design Expo', 'Illinois Design Expo', 'manage_options', cic_menu_tab( 'cic-events', 'expo' ) );
		if ( cic_rel_can() ) {
			add_submenu_page( 'cic-events', 'Plan templates', 'Plan templates', 'manage_options', cic_menu_tab( 'cic-events', 'plans' ) );
		}

		add_menu_page( 'Advising', 'Advising' . $b( $adv ), 'manage_options', 'cic-advising', 'cic_advising_hub', 'dashicons-format-chat', 3 );
		add_submenu_page( 'cic-advising', 'Requests', 'Requests' . $b( $adv ), 'manage_options', 'cic-advising', 'cic_advising_hub' );
		add_submenu_page( 'cic-advising', 'Advising settings', 'Settings', 'manage_options', cic_menu_tab( 'cic-advising', 'settings' ) );

		// the Inquiries menu is the Inquiry post type's own (inc/contact.php); its settings page joins it here
		add_submenu_page( 'edit.php?post_type=ci_inquiry', 'Inquiry settings', 'Settings', 'manage_options', 'cic-inquiries', 'cic_inquiries_hub' );

		add_menu_page( 'Site Content', 'Site Content', 'edit_posts', 'cic-content', 'cic_content_page', 'dashicons-layout', 3 );
		add_submenu_page( 'cic-content', 'Site Content', 'Overview', 'edit_posts', 'cic-content', 'cic_content_page' );
		add_submenu_page( 'cic-content', 'Pages', 'Pages', 'edit_pages', 'edit.php?post_type=page' );
		add_submenu_page( 'cic-content', 'Pathways', 'Pathways', 'edit_posts', 'cic-pathways', 'cic_pathways_page' );
		add_submenu_page( 'cic-content', 'Majors', 'Majors', 'manage_categories', 'edit-tags.php?taxonomy=ci_major' );
		add_submenu_page( 'cic-content', 'Menus', 'Menus', 'edit_theme_options', 'nav-menus.php' );

		add_menu_page( 'Reports', 'Reports', 'manage_options', 'cic-reports', 'cic_reports_hub', 'dashicons-chart-bar', 3 );
		add_submenu_page( 'cic-reports', 'Reports', 'Reports', 'manage_options', 'cic-reports', 'cic_reports_hub' );
		add_submenu_page( 'cic-reports', 'Activity log', 'Activity log', 'manage_options', cic_menu_tab( 'cic-reports', 'activity' ) );

		add_menu_page( 'Settings', 'Settings', 'manage_options', 'cic-settings', 'cic_settings_hub', 'dashicons-admin-settings', 3 );
		add_submenu_page( 'cic-settings', 'Accounts', 'Accounts', 'manage_options', 'cic-settings', 'cic_settings_hub' );
		foreach ( cic_settings_tabs() as $k => [ $label ] ) {
			if ( 'accounts' !== $k ) {
				add_submenu_page( 'cic-settings', $label, $label, 'manage_options', cic_menu_tab( 'cic-settings', $k ) );
			}
		}

		// Old addresses, kept so bookmarks and email links still work (they redirect; see below).
		foreach ( [ 'cic-signups', 'cic-site', 'cic-relationships' ] as $old ) {
			add_submenu_page( '', 'Moved', 'Moved', 'manage_options', $old, '__return_null' );
		}

		// the site has no posts or comments, and Pages lives in Site Content. Their submenus go too: WordPress looks for the
		// current screen's menu in every submenu, and would otherwise find the hidden Pages menu before Site Content.
		foreach ( [ 'edit.php', 'edit-comments.php', 'edit.php?post_type=page' ] as $hidden ) {
			remove_menu_page( $hidden );
			unset( $GLOBALS['submenu'][ $hidden ] );
		}
	},
	9
);

/* No posts or comments in the toolbar either. */
add_action(
	'admin_bar_menu',
	function ( $bar ) {
		$bar->remove_node( 'new-post' );
		$bar->remove_node( 'comments' );
	},
	999
);

/* The program's menus first, in the order of the work; then a divider and WordPress's own menus. */
add_filter( 'custom_menu_order', '__return_true' );
add_filter(
	'menu_order',
	function ( $order ) {
		$ours = [ 'cic-collections', 'cic-accounts', 'cic-orgs', 'cic-knowledge', 'cic-jobs', 'cic-events', 'cic-advising', 'edit.php?post_type=ci_inquiry', 'cic-content', 'cic-reports', 'cic-settings', 'separator1', 'index.php' ];
		return array_merge( array_values( array_intersect( $ours, $order ) ), array_values( array_diff( $order, $ours ) ) );
	}
);

/*
 * Put each menu's items in a sensible order (the post types' lists and the theme's pages are added by WordPress itself),
 * and call WordPress's own Settings "WordPress settings", so it isn't mistaken for the site's Settings.
 */
add_action(
	'admin_menu',
	function () {
		global $menu, $submenu;
		foreach ( $menu as &$top ) {
			if ( 'options-general.php' === ( $top[2] ?? '' ) ) {
				$top[0] = 'WordPress settings';
			}
		}
		unset( $top );
		$order = [
			'cic-content' => [ 'cic-content', 'edit.php?post_type=page', 'edit.php?post_type=ci_portfolio', 'cic-pathways', 'edit-tags.php?taxonomy=ci_major', 'nav-menus.php', 'ci-footer', 'ci-snapshots', 'ci-convert' ],
		];
		// the three lists WordPress adds for Pathways, Role Titles and Industries are one screen now: Pathways
		foreach ( [ 'ci_pathway', 'ci_role', 'ci_industry' ] as $pt ) {
			remove_submenu_page( 'cic-content', 'edit.php?post_type=' . $pt );
		}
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

/**
 * Which submenu item is the current one. A tab of one of our pages highlights its own item (admin.php?page=…&tab=…), or
 * the item it sits under (CIC_TAB_UNDER); one account's page highlights Accounts; an Organization's edit screen
 * highlights Organizations, and a Contact's, the Contacts table with its Trash, and the Contact tags highlight Contacts.
 * A Pathway's, Role Title's or Industry's form or list highlights Pathways.
 */
function cic_menu_current( $file, $parent = '' ) {
	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $s && in_array( $s->post_type, [ 'ci_pathway', 'ci_role', 'ci_industry' ], true ) ) {
		return 'cic-pathways';
	}
	if ( $s && ( 'ci_contact_tag' === $s->taxonomy || 'ci_contact' === $s->post_type ) ) {
		return cic_menu_tab( 'cic-orgs', 'contacts' );
	}
	if ( $s && 'ci_org' === $s->post_type ) {
		return 'cic-orgs';
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads which screen is showing
	$page = sanitize_key( $_GET['page'] ?? '' );
	$tab  = sanitize_key( $_GET['tab'] ?? '' );
	if ( 'cic-accounts' === $page && ! empty( $_GET['user'] ) ) {
		$tab = 'all';
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( ! $page || ! $tab ) {
		return $file;
	}
	$tab  = CIC_TAB_UNDER[ $page ][ $tab ] ?? $tab;
	$slug = cic_menu_tab( $page, $tab );
	foreach ( $GLOBALS['submenu'][ $parent ] ?? [] as $item ) {
		if ( ( $item[2] ?? '' ) === $slug ) {
			return $slug;
		}
	}
	return $file;
}
add_filter( 'submenu_file', 'cic_menu_current', 10, 2 );

/* Keep the right menu open on the core screens that belong to one of ours. */
add_filter(
	'parent_file',
	function ( $file ) {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $s ) {
			return $file;
		}
		if ( $s->id === 'nav-menus' && isset( $_GET['ci'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen is showing
			return 'cic-content';
		}
		if ( $s->taxonomy === 'ci_contact_tag' || in_array( $s->post_type, [ 'ci_contact', 'ci_org' ], true ) ) {
			return 'cic-orgs';
		}
		if ( $s->taxonomy === 'ci_major' ) {
			return 'cic-content';
		}
		if ( $s->post_type && in_array( $s->post_type, [ 'page', 'ci_portfolio', 'ci_pathway', 'ci_role', 'ci_industry' ], true ) ) {
			return 'cic-content';
		}
		return $file;
	}
);

/* ---------- Old addresses ---------- */
/**
 * Where an older admin address lives now: [ page, tab ] for page=$page&tab=$tab, or null when it hasn't moved. A '*' entry
 * whose tab is null keeps the address's own tab (cic-relationships&tab=contacts is cic-orgs&tab=contacts).
 * Pure, so dev/checks.php tests it. The caller keeps the address's other arguments (move=1, user=…, view=…).
 */
function cic_admin_moved( $page, $tab ) {
	$moved = [
		'cic-signups'       => [ '*' => [ 'cic-events', 'signups' ] ],
		'cic-site'          => [ '*' => [ 'cic-settings', 'email' ] ],
		'cic-events'        => [ 'calendar' => [ 'cic-events', 'events' ] ], // the calendar screen is gone; its place is All events
		// step 3: Relationships' tabs are Organizations' own (same tab names), and Plan templates is Events'
		'cic-relationships' => [
			'plans'     => [ 'cic-events', 'plans' ],
			'knowledge' => [ 'cic-knowledge', '' ],
			'saved'     => [ 'cic-jobs', 'saved' ],
			'*'         => [ 'cic-orgs', null ], // null: the same tab
		],
		'cic-orgs'          => [
			'list'      => [ 'cic-orgs', '' ], // the Organizations tab is the page's first
			'knowledge' => [ 'cic-knowledge', '' ], // 2026-12-15: Knowledge is its own menu
			'saved'     => [ 'cic-jobs', 'saved' ], // 2026-12-15: Saved jobs is Jobs › Saved (and New prospects)
		],
		'cic-accounts'      => [
			'reports'  => [ 'cic-reports', 'reports' ],
			'activity' => [ 'cic-reports', 'activity' ],
			'settings' => [ 'cic-settings', 'accounts' ],
			'perms'    => [ 'cic-settings', 'team' ],
			'admins'   => [ 'cic-settings', 'team' ],
			'orgs'     => [ 'cic-orgs', '' ],
			'subs'     => [ 'cic-orgs', 'subs' ],
		],
		'cic-settings'      => [
			'perms'         => [ 'cic-settings', 'team' ],
			'jobs'          => [ 'cic-jobs', 'settings' ],
			'relationships' => [ 'cic-orgs', 'settings' ],
			'advising'      => [ 'cic-advising', 'settings' ],
			'inquiries'     => [ 'cic-inquiries', '' ],
			'review-areas'  => [ 'cic-events', 'review-areas' ],
			'review-survey' => [ 'cic-events', 'review-survey' ],
		],
	];
	$to = $moved[ $page ][ $tab ] ?? $moved[ $page ]['*'] ?? null;
	return $to && null === $to[1] ? [ $to[0], $tab ] : $to;
}

add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || cic_is_post() || empty( $_GET['page'] ) ) {
			return;
		}
		$to = cic_admin_moved( sanitize_key( $_GET['page'] ), sanitize_key( $_GET['tab'] ?? '' ) );
		if ( $to && 'cic-knowledge' === $to[0] && ! cic_rel_can() ) {
			$to = [ 'cic-orgs', '' ]; // no Knowledge menu without Manage relationships: Partners, as the old tab showed them
		}
		// Saved jobs' Not yet Organizations segment (&seg=employers) is Jobs › New prospects
		$seg = sanitize_key( $_GET['seg'] ?? '' );
		if ( $to && [ 'cic-jobs', 'saved' ] === $to && 'employers' === $seg ) {
			$to = [ 'cic-jobs', 'prospects' ];
		}
		if ( $to ) {
			$keep = array_diff_key(
				$_GET,
				[
					'page' => 1,
					'tab'  => 1,
				] + ( 'cic-jobs' === $to[0] ? [ 'seg' => 1 ] : [] )
			);
			wp_safe_redirect( cic_admin_url( $to[0], $to[1], $keep ) );
			exit;
		}
	}
);

/**
 * The WordPress Contacts table, opened as the menu used to open it (edit.php?post_type=ci_contact and nothing else), is
 * Partners › Contacts now (2026-12-14, admin redesign step 3). With anything more in the address (the Trash, a
 * search, the message after a Contact is trashed or restored) the table stays, so the Trash and its Undo still work.
 * Only for someone who can see Contacts (cic_rel_can()): anyone else gets WordPress's own refusal, as before.
 */
function cic_contacts_table_moved() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which screen is asked for
	if ( cic_rel_can() && 'ci_contact' === sanitize_key( wp_unslash( $_GET['post_type'] ?? '' ) ) && [ 'post_type' ] === array_keys( $_GET ) ) {
		wp_safe_redirect( cic_admin_url( 'cic-orgs', 'contacts' ) );
		exit;
	}
}
add_action( 'load-edit.php', 'cic_contacts_table_moved' );

/* ---------- Tabbed pages ---------- */
/** Run a page function written as a stand-alone screen and show it inside a tab: drop its own wrapper and title. */
function cic_embed( $fn ) {
	ob_start();
	call_user_func( $fn );
	$h = (string) ob_get_clean();
	$h = preg_replace( '#<div class="wrap( [^"]*)?">#', '<div class="cic-tabbody$1">', $h, 1 );
	return preg_replace( '#<h1>.*?</h1>#s', '', $h, 1 );
}
/**
 * A tabbed page's tab row. A tab with 'under' => key shows in a second row beneath that tab, and only while it or that tab is
 * open (the first entry of that row is the parent tab under its 'sub' label). One tab alone gets no row: the menu names it.
 */
function cic_hub_nav( $page, $tabs, $tab ) {
	$top  = array_filter( $tabs, fn( $t ) => empty( $t['under'] ) );
	$open = $tabs[ $tab ]['under'] ?? $tab;
	$h    = '';
	if ( count( $top ) > 1 ) {
		$h .= '<nav class="nav-tab-wrapper" aria-label="Pages in this section">';
		foreach ( $top as $k => $t ) {
			$h .= '<a class="nav-tab' . ( $open === $k ? ' nav-tab-active' : '' ) . '" href="' . esc_url( cic_admin_url( $page, $k ) ) . '"' . ( $open === $k ? ' aria-current="page"' : '' ) . '>' . esc_html( $t[0] ) . '</a>';
		}
		$h .= '</nav>';
	}
	$kids = array_filter( $tabs, fn( $t ) => ( $t['under'] ?? '' ) === $open );
	if ( $kids ) {
		$row = [ $open => $tabs[ $open ]['sub'] ?? $tabs[ $open ][0] ] + array_map( fn( $t ) => $t[0], $kids );
		$h  .= '<nav class="cic-subnav" aria-label="' . esc_attr( $tabs[ $open ][0] ) . '"><ul class="cic-subnav__list">';
		foreach ( $row as $k => $label ) {
			$h .= '<li><a href="' . esc_url( cic_admin_url( $page, $k ) ) . '"' . ( $tab === $k ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
		}
		$h .= '</ul></nav>';
	}
	return $h;
}
/**
 * A tabbed page: its title, the open tab's actions next to it ('actions' => [ [ label, url ], … ]), the open tab's own
 * line ('intro') or the page's ($intro), the messages, the tab row (cic_hub_nav()) and the open tab's screen.
 */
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
	echo '<div class="wrap cic-admin"><h1 class="wp-heading-inline">' . esc_html( $title ) . '</h1>';
	foreach ( $tabs[ $tab ]['actions'] ?? [] as [ $label, $url ] ) { // the tab's main actions, next to the title
		echo ' <a class="page-title-action" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '<hr class="wp-header-end">';
	$intro = $tabs[ $tab ]['intro'] ?? $intro;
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
	echo cic_hub_nav( $page, $tabs, $tab ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
	echo '<div class="cic-hub-body">';
	echo cic_embed( $tabs[ $tab ][1] ); // phpcs:ignore -- the tab's own screen escapes its output
	echo '</div></div>';
}

function cic_advising_hub() {
	[ $n ] = cic_menu_counts();
	cic_hub(
		'cic-advising',
		'Advising',
		[
			'requests' => [ 'Requests' . ( $n ? ' (' . $n . ')' : '' ), fn() => cic_adv_admin_page( 'requests' ) ],
			'settings' => [ 'Settings', fn() => cic_adv_admin_page( 'settings' ) ],
		]
	);
}
function cic_events_hub() {
	cic_hub(
		'cic-events',
		'Events',
		[
			'events'        => [ 'All events', 'cic_events_admin_page' ],
			'signups'       => [ 'Sign-ups and check-in', 'cic_signups_page' ],
			'reviews'       => [
				'Portfolio reviews',
				'cic_rev_admin_page',
				'sub' => 'Review Events',
			],
			'review-areas'  => [
				'Expertise Areas',
				'cic_rev_areas_page',
				'under' => 'reviews',
			],
			'review-survey' => [
				'Session Survey',
				'cic_rev_survey_page',
				'under' => 'reviews',
			],
			'expo'          => [ 'Illinois Design Expo', 'cic_expo_admin_page' ],
		] + ( cic_rel_can() ? [ 'plans' => [ 'Plan templates', 'cic_rel_shell' ] ] : [] ) // drawn by the Relationships app
	);
}
/**
 * Partners' tabs for whoever is signed in, in the menu's order: the one Organizations list (the Relationships app,
 * cic_rel_shell(); with &move=1, moving the old entries, cic_org_move_page()), Contacts and Tasks, Proposals (the jobs
 * and proposals people submit), the other relationship tabs, then the Relationships settings. The relationship tabs (CIC_REL_APP_TABS) are
 * for Manage relationships only.
 */
function cic_orgs_tabs() {
	$trash = (int) ( wp_count_posts( 'ci_org' )->trash ?? 0 ); // the Organizations list's own actions: one Organization, and the Trash when it holds any

	$rel  = cic_rel_can();
	$tabs = [
		'orgs' => [
			'Organizations',
			fn() => empty( $_GET['move'] ) ? cic_rel_shell() : cic_org_move_page(), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen to show
			'actions' => array_merge(
				[ [ 'Add Organization', admin_url( 'post-new.php?post_type=ci_org' ) ] ],
				$trash ? [ [ 'Trash (' . $trash . ')', admin_url( 'edit.php?post_type=ci_org&post_status=trash' ) ] ] : []
			),
			'intro'   => 'Employer and community partners belong to an Organization. Colleagues can join only with an email at one of its domains, and everything the Organization submits stays with it when someone leaves. Choose an Organization to open its page.',
		],
	];
	foreach ( CIC_REL_APP_TABS as $k => [ $label, $needs ] ) {
		if ( 'orgs' !== $k && ( ! $needs || $rel ) ) {
			$tabs[ $k ] = [ $label, 'cic_rel_shell' ];
		}
	}
	if ( isset( $tabs['contacts'] ) ) { // the Contacts list's own actions: one Contact, its tags, and the Trash when it holds any
		$trash                       = (int) ( wp_count_posts( 'ci_contact' )->trash ?? 0 );
		$tabs['contacts']['actions'] = array_merge(
			[
				[ 'Add Contact', admin_url( 'post-new.php?post_type=ci_contact' ) ],
				[ 'Tags', admin_url( 'edit-tags.php?taxonomy=ci_contact_tag&post_type=ci_contact' ) ],
			],
			$trash ? [ [ 'Trash (' . $trash . ')', admin_url( 'edit.php?post_type=ci_contact&post_status=trash' ) ] ] : []
		);
	}
	$first = array_intersect_key( $tabs, array_flip( [ 'orgs', 'contacts', 'tasks' ] ) );
	return $first + [ 'subs' => [ 'Proposals', 'cic_accounts_subs' ] ] + array_diff_key( $tabs, $first ) + [ 'settings' => [ 'Settings', 'cic_rel_settings_page' ] ];
}

/** Partners: one list of every Organization, each opening its own page, and the tabs of cic_orgs_tabs(). */
function cic_orgs_hub() {
	cic_hub( 'cic-orgs', 'Partners', cic_orgs_tabs() );
}
/** Knowledge: the Knowledge pages, drawn by the Relationships app (relationships-knowledge.js), for Manage relationships only. */
function cic_knowledge_hub() {
	if ( ! cic_rel_can() ) {
		wp_die( esc_html( 'Sorry, you are not allowed to access this page.' ), 403 );
	}
	cic_hub( 'cic-knowledge', 'Knowledge', [ 'knowledge' => [ 'Knowledge', 'cic_rel_shell' ] ] );
}
/**
 * Jobs' tabs (2026-12-15, IA phase 2), each a page of its own in the menu: Saved and New prospects, the two halves of the
 * saved jobs report the Relationships app draws (relationships-saved.js), for Manage relationships only; then Settings,
 * where the job board reads its postings, for every Administrator.
 */
function cic_jobs_tabs() {
	$tabs = [
		'active' => [
			'Active',
			'cic_jobs_active_page',
			'intro' => 'The jobs on the job board now: the job feed’s, read from GitHub every weekday, and the partner jobs you approved. Hide a feed job to keep it off the board.',
		],
		'closed' => [
			'Closed',
			'cic_jobs_closed_page',
			'intro' => 'Jobs that left the job feed, with the day each one closed. One that comes back in the feed is Active again.',
		],
	];
	if ( cic_rel_can() ) {
		$tabs['saved']     = [
			'Saved',
			'cic_rel_shell',
			'intro' => 'The jobs students saved from the job board, by the Organization each one is with. Open an Organization’s postings to see who saved them.',
		];
		$tabs['prospects'] = [
			'New prospects',
			'cic_rel_shell',
			'intro' => 'Employers in today’s job feed that aren’t Organizations yet. Add one as a Prospect to start a relationship.',
		];
	}
	$tabs['tracking'] = [
		'Application tracking',
		'cic_jobs_tracking_page',
		'intro' => 'What students are applying to, from their application trackers: each job, how many students are at each stage, and who. Students’ notes stay private.',
	];
	$tabs['trends']   = [
		'Trends',
		'cic_jobs_trends_page',
		'intro' => 'Skills, Timing and Pay: what employers ask for, when they hire and what the jobs pay, the same figures as the job board’s own Trends pages.',
	];
	return $tabs + [ 'settings' => [ 'Settings', 'cic_jobs_settings_page' ] ];
}
/** Jobs: the jobs on the board and the ones that closed, what students saved, the employers who could become partners, what students are applying to, what the jobs ask for, when they're posted and what they pay, and the job board's settings (cic_jobs_tabs()). */
function cic_jobs_hub() {
	cic_hub( 'cic-jobs', 'Jobs', cic_jobs_tabs() );
}
/** Inquiries › Settings: where inquiries go and the reply people get. The inbox itself is the Inquiry post type's list. */
function cic_inquiries_hub() {
	cic_hub( 'cic-inquiries', 'Inquiry settings', [ 'settings' => [ 'Settings', 'cic_inquiry_settings_form' ] ] );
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
/** Settings' tabs: only what changes how the whole site works. A feature's own settings sit with the feature. */
function cic_settings_tabs() {
	$guides = function_exists( 'ci_guide_settings_form' ) ? [ 'guides' => [ 'Guides', 'ci_guide_settings_form' ] ] : []; // from the theme
	return [
		'accounts'  => [ 'Accounts', 'cic_accounts_settings' ],
		'team'      => [ 'Administration', 'cic_settings_team' ],
		'email'     => [ 'Emails', 'cic_email_settings_page' ],
		'analytics' => [ 'Analytics', 'cic_analytics_settings_form' ],
		'data'      => [ 'Personal data', 'cic_privacy_settings' ],
	] + $guides;
}
/** Settings › Administration: who the Administrators are, then what each group can do. */
function cic_settings_team() {
	echo '<h2 class="title">Administrators</h2>';
	cic_accounts_admins();
	echo '<h2 class="title" style="margin-top:28px">Permissions</h2>';
	cic_accounts_perms();
}
function cic_settings_hub() {
	cic_hub(
		'cic-settings',
		'Settings',
		cic_settings_tabs(),
		'Settings for the whole site. Each feature’s own settings are with the feature: Advising › Settings, Inquiries › Settings, Jobs › Settings, Partners › Settings, and Portfolio reviews’ Expertise Areas and Session Survey.'
	);
}

/* ---------- Home ---------- */
function cic_dash_card( $n, $label, $sub, $url, $due = true ) {
	return '<a class="cic-card' . ( $n && $due ? ' is-due' : '' ) . '" href="' . esc_url( $url ) . '"><span class="n">' . (int) $n . '</span><b>' . esc_html( $label ) . '</b><span>' . esc_html( $sub ) . '</span></a>';
}

/**
 * Home (admin redesign step 4, 2026-12-15): what needs you today. Needs attention (a card per waiting list, opening it),
 * Coming up beside My tasks, and Is everything working?. Pages and their wording are on Site Content (cic_content_edit()).
 */
function cic_dashboard_page() {
	echo '<div class="wrap cic-admin cic-home"><h1>Home</h1>';
	if ( ! current_user_can( 'manage_options' ) ) { // editors: their work is the site's pages
		echo '<p class="description">Pages and their wording are in <a href="' . esc_url( admin_url( 'admin.php?page=cic-content' ) ) . '">Site Content</a>.</p></div>';
		return;
	}
	echo '<p class="description">What needs you today. Each card opens the list it counts.</p>';
	cic_home_attention();
	echo '<div class="cic-home-cols"><section aria-labelledby="cic-home-soon"><h2 class="title" id="cic-home-soon">Coming up</h2>';
	cic_home_coming();
	echo '</section><div>';
	if ( cic_rel_can() ) { // Staff tasks are for people with Manage relationships
		echo '<section aria-labelledby="cic-home-tasks"><h2 class="title" id="cic-home-tasks">My tasks</h2>';
		cic_home_tasks();
		echo '</section>';
	}
	echo '<section aria-labelledby="cic-home-health">';
	cic_dashboard_health();
	echo '</section></div></div></div>';
}

/**
 * Home › Needs attention as data, so Home and the account page's Overview show the same cards: one per list that waits for
 * staff, in Home's order (To review, Advising Requests, New Inquiries, then Portfolio reviews only while a Review Event is
 * coming up, then Table Registrations only while there's a current Expo). Counts come from the lists' own functions;
 * $queue and $adv are cic_dash_queue() and cic_dash_advising() when the caller has read them already (null reads them).
 *
 * @return array[] [ 'key' (review, advising, inquiries, reviews or expo), 'n' (int), 'label', 'sub', 'url' (the list on
 *                 WordPress), 'tab' (the account page's tab that holds the list: review, advising, or '' for none) ]
 */
function cic_home_attention_cards( ?array $queue = null, ?array $adv = null ): array {
	$q       = $queue ?? cic_dash_queue();
	$adv     = $adv ?? cic_dash_advising();
	$new_inq = function_exists( 'cic_inq_new_count' ) ? cic_inq_new_count() : 0;
	$cards   = [
		[
			'key'   => 'review',
			'n'     => count( $q ),
			'label' => 'To review',
			'sub'   => $q ? 'Oldest waiting since ' . wp_date( 'M j', $q[0]['since'] ) : 'All caught up',
			'url'   => cic_acct_url( [ 'tab' => 'pending' ] ),
			'tab'   => 'review',
		],
		[
			'key'   => 'advising',
			'n'     => count( $adv['pending'] ),
			'label' => 'Advising Requests',
			'sub'   => count( $adv['pending'] ) ? 'Waiting to confirm' : 'All caught up',
			'url'   => cic_admin_url( 'cic-advising' ),
			'tab'   => 'advising',
		],
		[
			'key'   => 'inquiries',
			'n'     => (int) $new_inq,
			'label' => 'New Inquiries',
			'sub'   => $new_inq ? 'Not answered yet' : 'All caught up',
			'url'   => admin_url( 'edit.php?post_type=ci_inquiry&inq_status=new' ),
			'tab'   => 'advising',
		],
	];
	$rv      = function_exists( 'cic_rev_dash' ) ? cic_rev_dash() : [ 'events' => 0 ];
	if ( $rv['events'] ) { // only while a Review Event is coming up
		$bits    = array_filter(
			[
				$rv['alerts'] ? $rv['alerts'] . ( 1 === $rv['alerts'] ? ' Review Event changed' : ' Review Events changed' ) : '',
				$rv['people'] ? $rv['people'] . ( 1 === $rv['people'] ? ' Review Event has Reviewers waiting' : ' Review Events have Reviewers waiting' ) : '',
			]
		);
		$cards[] = [
			'key'   => 'reviews',
			'n'     => (int) $rv['need'],
			'label' => 'Portfolio reviews',
			'sub'   => $bits ? implode( ' · ', $bits ) : 'All caught up',
			'url'   => cic_admin_url( 'cic-events', 'reviews' ),
			'tab'   => '',
		];
	}
	$xp = function_exists( 'cic_expo_dash' ) ? cic_expo_dash() : [ 'expo' => 0 ];
	if ( $xp['expo'] ) { // only while there's a current Expo
		$cards[] = [
			'key'   => 'expo',
			'n'     => (int) $xp['need'],
			'label' => 'Table Registrations',
			'sub'   => $xp['need'] ? 'To confirm, or asking to withdraw' : 'All caught up',
			'url'   => cic_expo_admin_url( (int) $xp['expo'] ),
			'tab'   => '',
		];
	}
	return $cards;
}

/** Home › Needs attention: cic_home_attention_cards() as cards, each opening its list. */
function cic_home_attention() {
	echo '<h2 class="title">Needs attention</h2><div class="cic-cards">';
	foreach ( cic_home_attention_cards() as $c ) {
		echo cic_dash_card( $c['n'], $c['label'], $c['sub'], $c['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cic_dash_card() escapes
	}
	echo '</div>';
}

/**
 * What Home's Coming up lists, earliest first, at most $max: the next Published Events (with how many people they have,
 * and whether they have a Review Event), the current Expo, and Advising appointments confirmed for the next three weeks.
 * $adv is cic_dash_advising() when the caller has read it already (null reads it). Each row's day and time are written
 * here, in the Events' time zone, so Home and the account page's Overview show the same text.
 *
 * @return array[] [ 'ts', 'allday', 'title', 'kind', 'people' (int, or null when not counted), 'url', 'day' (Mon, Jan 5),
 *                 'time' (3:00 pm, or '' when all day) ]
 */
function cic_home_coming_rows( $max = 8, ?array $adv = null ) {
	$rows = [];
	foreach ( cic_events_query(
		[
			'state' => 'upcoming',
			'limit' => $max,
		]
	) as $p ) {
		$f      = cic_event_facts( $p->ID );
		$rows[] = [
			'ts'     => $f['start'],
			'allday' => $f['allday'],
			'title'  => get_the_title( $p ),
			'kind'   => cic_event_rev( $p->ID ) ? 'Event · Review Event' : 'Event',
			'people' => $f['signup'] || $f['booking'] ? cic_event_people( $p->ID ) : null,
			'url'    => get_edit_post_link( $p->ID, 'raw' ),
		];
	}
	$x = function_exists( 'cic_expo_current' ) ? cic_expo_current() : null;
	if ( $x && 'published' === $x['status'] && (int) $x['end_ts'] >= time() ) {
		$rows[] = [
			'ts'     => (int) $x['start_ts'],
			'allday' => false,
			'title'  => (string) $x['title'],
			'kind'   => 'Expo',
			'people' => null,
			'url'    => cic_expo_admin_url( (int) $x['id'] ),
		];
	}
	foreach ( ( $adv ?? cic_dash_advising() )['upcoming'] as $a ) {
		$rows[] = [
			'ts'     => (int) $a['start'],
			'allday' => false,
			'title'  => 'Advising with ' . $a['name'],
			'kind'   => 'Advising appointment',
			'people' => null,
			'url'    => cic_admin_url( 'cic-advising' ),
		];
	}
	usort( $rows, fn( $a, $b ) => $a['ts'] <=> $b['ts'] );
	$tz = function_exists( 'cic_ev_tz' ) ? cic_ev_tz() : null;
	return array_map(
		fn( $r ) => $r + [
			'day'  => wp_date( 'D, M j', $r['ts'], $tz ),
			'time' => $r['allday'] ? '' : wp_date( 'g:i a', $r['ts'], $tz ),
		],
		array_slice( $rows, 0, $max )
	);
}

/** Home › Coming up: cic_home_coming_rows() as a table, each row opening its own screen. */
function cic_home_coming() {
	$rows = cic_home_coming_rows();
	if ( ! $rows ) {
		echo '<p class="cic-home-none">No Events, Expo or Advising appointments coming up. <a href="' . esc_url( cic_admin_url( 'cic-events' ) ) . '">All events</a></p>';
		return;
	}
	echo '<table class="widefat cic-home-table"><thead><tr><th scope="col">When</th><th scope="col">What</th><th scope="col">People</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><td class="w">' . esc_html( $r['day'] ) . ( $r['allday'] ? '' : '<small>' . esc_html( $r['time'] ) . '</small>' ) . '</td>';
		echo '<td><a href="' . esc_url( $r['url'] ) . '"><b>' . esc_html( $r['title'] ) . '</b></a><small>' . esc_html( $r['kind'] ) . '</small></td>';
		echo '<td>' . ( null === $r['people'] ? '<span aria-hidden="true">—</span><span class="screen-reader-text">Not counted</span>' : (int) $r['people'] ) . '</td></tr>';
	}
	echo '</tbody></table><p class="cic-home-more"><a href="' . esc_url( cic_admin_url( 'cic-events' ) ) . '">All events</a></p>';
}

/**
 * Home › My tasks as data, so Home and the account page's Overview show the same tasks: the signed-in person's open Staff
 * tasks that are overdue or due in the next 7 days, soonest first (as cic_task_list() sorts them), at most $max.
 *
 * @return array [ 'rows' => [ 'id', 'title', 'about' (the Organization, else Event, else Expo, else Contact name; '' for
 *               none), 'line' (cic_task_due_line()), 'urgency' (overdue, today or later), 'url' (the task on Partners ›
 *               Tasks) ], 'due' => how many are overdue or due within 7 days, before the cut, 'all' => Partners › Tasks ]
 */
function cic_home_task_rows( $max = 6 ): array {
	$today = wp_date( 'Y-m-d' );
	$until = wp_date( 'Y-m-d', time() + 7 * DAY_IN_SECONDS );
	$due   = array_values(
		array_filter(
			cic_task_list( [ 'owner' => get_current_user_id() ] )['open'],
			fn( $t ) => '' !== $t['due'] && $t['due'] <= $until
		)
	);
	$rows  = [];
	foreach ( array_slice( $due, 0, $max ) as $t ) {
		$id     = (int) $t['id'];
		$rows[] = [
			'id'      => $id,
			'title'   => (string) $t['title'],
			'about'   => (string) ( $t['orgName'] ?: ( $t['eventName'] ?: ( $t['expoName'] ?: $t['contactName'] ) ) ),
			'line'    => cic_task_due_line( $t['due'], 'open', '', $today ),
			'urgency' => $t['overdue'] ? 'overdue' : ( $t['due'] === $today ? 'today' : 'later' ),
			'url'     => admin_url( 'admin.php?page=cic-orgs&tab=tasks#task-' . $id ),
		];
	}
	return [
		'rows' => $rows,
		'due'  => count( $due ),
		'all'  => cic_admin_url( 'cic-orgs', 'tasks' ),
	];
}

/** Home › My tasks: cic_home_task_rows() as a table, each due line a pill. */
function cic_home_tasks() {
	$d   = cic_home_task_rows();
	$all = $d['all'];
	if ( ! $d['rows'] ) {
		echo '<p class="cic-home-none">Nothing due this week. <a href="' . esc_url( $all ) . '">All my tasks</a></p>';
		return;
	}
	echo '<table class="widefat cic-home-table"><tbody>';
	foreach ( $d['rows'] as $r ) {
		$pill = [
			'overdue' => 'is-bad',
			'today'   => 'is-warn',
			'later'   => 'is-info',
		][ $r['urgency'] ];
		echo '<tr><td><b>' . esc_html( $r['title'] ) . '</b>' . ( $r['about'] ? '<small>' . esc_html( $r['about'] ) . '</small>' : '' ) . '</td><td class="r"><span class="cic-pill ' . esc_attr( $pill ) . '">' . esc_html( $r['line'] ) . '</span></td></tr>';
	}
	echo '</tbody></table><p class="cic-home-more"><a href="' . esc_url( $all ) . '">All my tasks' . ( $d['due'] > 6 ? ' (' . (int) $d['due'] . ' due)' : '' ) . '</a></p>';
}

/* ---------- Site Content overview ---------- */
function cic_content_page() {
	$cnt = function ( $pt ) {
		$c = wp_count_posts( $pt );
		return [ (int) ( $c->publish ?? 0 ), (int) ( $c->draft ?? 0 ) ];
	};
	echo '<div class="wrap cic-admin"><h1>Site Content</h1><p class="description" style="max-width:820px">What the public pages show. Page wording is edited on each page, section by section; the lists below fill in the featured portfolios and pathways. Organizations’ logos and details are managed in Partners.</p>';
	echo '<div class="cic-map">';
	echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '"><b>Pages</b><span>Each page’s sections and wording, in the block editor.</span></a>';
	echo '<a href="' . esc_url( admin_url( 'nav-menus.php?ci=1' ) ) . '"><b>Menus</b><span>Header navigation and footer links.</span></a>';
	if ( function_exists( 'ci_footer_page' ) ) {
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=ci-footer' ) ) . '"><b>Site messages</b><span>The page-not-found page and the short messages the site shows. The header and footer are edited in the Site Editor.</span></a>';
	}
	echo '</div>';
	cic_content_edit();
	echo '<h2 class="title" style="margin-top:28px">Collections</h2><table class="widefat striped cic-collections" style="max-width:1000px"><thead><tr><th>Collection</th><th>Published</th><th>Drafts</th><th>Shows on</th></tr></thead><tbody>';
	foreach ( [
		'ci_portfolio' => 'Portfolio › Student portfolios',
		'ci_pathway'   => 'Pathways',
		'ci_role'      => 'Pathways',
		'ci_industry'  => 'Pathways',
	] as $pt => $where ) {
		$o = get_post_type_object( $pt );
		if ( ! $o ) {
			continue;
		}
		[ $pub, $dr ] = $cnt( $pt );
		$url          = 'ci_portfolio' === $pt ? admin_url( 'edit.php?post_type=' . $pt ) : cic_pw_admin_url( '', 'ci_industry' === $pt ? 'industries' : '' );
		echo '<tr><td><a href="' . esc_url( $url ) . '"><b>' . esc_html( $o->labels->name ) . '</b></a></td><td>' . (int) $pub . '</td><td>' . (int) $dr . '</td><td>' . esc_html( $where ) . '</td></tr>';
	}
	$pending = function_exists( 'cic_org_move_pending' ) && cic_org_move_pending() ? ' <strong class="cic-move-pending">The old Employers, Community Partners and Alumni entries aren’t on the public pages until they’re moved to Organizations' . ( current_user_can( 'manage_options' ) ? ': <a href="' . esc_url( admin_url( 'admin.php?page=cic-orgs&move=1' ) ) . '">move them</a>' : ' (an Administrator moves them)' ) . '.</strong>' : '';
	echo '<tr><td>' . ( current_user_can( 'manage_options' ) ? '<a href="' . esc_url( cic_admin_url( 'cic-orgs' ) ) . '"><b>Organizations</b></a>' : '<b>Organizations</b>' ) . '</td><td colspan="3">Logos and details are managed in Partners › Organizations.' . $pending . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $pending is built from escaped parts
	echo '<tr><td><a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=ci_major' ) ) . '"><b>Majors</b></a></td><td colspan="2">' . (int) wp_count_terms(
		[
			'taxonomy'   => 'ci_major',
			'hide_empty' => false,
		]
	) . '</td><td>Filters and tags across the collections</td></tr>';
	echo '</tbody></table><p class="description" style="margin-top:12px">Sample drafts are never shown on the site. Replace their details, add a featured image, then publish.</p>';
	cic_content_recent();
	echo '</div>';
}

/** Site Content › Edit the site: a link to every page's editor, the site-wide wording and the emails (on Home until the admin redesign's step 4). */
function cic_content_edit() {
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
}

/** Site Content › Recently changed: the 8 latest edits to pages, the collections and (for Administrators) the emails, newest first, with who made each. */
function cic_content_recent() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}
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
		echo '<h2 class="title" style="margin-top:28px">Recently changed</h2><table class="widefat striped cic-recent"><tbody>';
		foreach ( array_slice( $items, 0, 8 ) as [ $at, $title, $url, $kind, $by ] ) {
			$who = $by ? get_userdata( $by ) : null;
			echo '<tr><td class="w">' . esc_html( human_time_diff( $at ) ) . ' ago</td><td><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a> <span class="description">' . esc_html( $kind ) . '</span></td><td class="description">' . esc_html( $who ? $who->display_name : '' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}


/**
 * Home › Is everything working?: the job board feed, the advising calendar, email and updates. One line when all of them
 * work; the table of each, open, when any doesn't (a closed one opens to show the same table).
 */
function cic_dashboard_health() {
	echo '<h2 class="title" id="cic-home-health">Is everything working?</h2>';
	// the job board shows the stored jobs (inc/jobs-store.php); a feed that failed since the last import leaves them as they were
	[ $jstate, , $jerr ] = cic_jobs_state();
	$jobs                = 'failed' === $jstate ? new WP_Error( 'cic_jobs_http', (string) $jerr['msg'] ) : cic_jobs_active();
	$adv                 = cic_adv_fetch();
	// a calendar that failed since its last good read is served from that copy (6 hours at most): say so
	$alog = get_option( 'cic_adv_log' );
	$jnow = 'stale' === $jstate ? ' (as of the last import: the feed failed ' . wp_date( 'M j, g:i a', (int) $jerr['time'] ) . ': ' . $jerr['msg'] . ')' : '';
	$anow = is_array( $alog ) && empty( $alog['ok'] ) ? ' from the last good copy (the calendar failed ' . wp_date( 'M j, g:i a', (int) $alog['time'] ) . ': ' . $alog['msg'] . ')' : '';
	// [ label, link, works, what to say ]
	$checks = [
		[ 'Job board feed', cic_admin_url( 'cic-jobs', 'settings' ), ! is_wp_error( $jobs ), is_wp_error( $jobs ) ? $jobs->get_error_message() : count( $jobs ) . ' postings' . $jnow ],
		[ 'Advising calendar', cic_admin_url( 'cic-advising', 'settings' ), ! is_wp_error( $adv ), is_wp_error( $adv ) ? $adv->get_error_message() : 'Busy times are being read' . $anow ],
		[ 'Email', cic_admin_url( 'cic-settings', 'email' ), cic_smtp_ready(), cic_smtp_ready() ? 'An SMTP mailer is active' : 'No SMTP plugin found; email may not arrive. Install WP Mail SMTP or similar.' ],
	];
	if ( class_exists( 'CI_GitHub_Updater' ) ) {
		[ $uok, $umsg ] = CI_GitHub_Updater::status();
		$checks[]       = [ 'Updates', admin_url( 'update-core.php' ), (bool) $uok, $umsg ];
	}
	$bad   = array_filter( $checks, fn( $c ) => ! $c[2] );
	$table = '<table class="widefat cic-home-table"><tbody>';
	foreach ( $checks as [ $label, $url, $ok, $line ] ) {
		$table .= '<tr><td class="w"><a href="' . esc_url( $url ) . '"><b>' . esc_html( $label ) . '</b></a></td><td>' . cic_status_line( $ok, $line ) . '</td></tr>';
	}
	$table .= '</tbody></table>';
	$names  = strtolower( implode( ', ', array_column( array_slice( $checks, 0, -1 ), 0 ) ) . ' and ' . end( $checks )[0] );
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $table is built from escaped parts; cic_status_line() escapes its text
	if ( $bad ) {
		echo $table;
	} else {
		echo '<details class="cic-health"><summary>' . cic_status_line( true, ucfirst( $names ) . ' are all working.' ) . '</summary>' . $table . '</details>';
	}
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
}
