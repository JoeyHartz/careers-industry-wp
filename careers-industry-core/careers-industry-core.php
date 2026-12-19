<?php
/**
 * Plugin Name:       Careers & Industry Core
 * Description:       Accounts, content collections, the job board feed, Events, the advising scheduler and the inquiry form for the Careers & Industry site (Illinois School of Art & Design). Pairs with the Careers & Industry theme.
 * Version:           1.5.1
 * Requires at least: 6.6
 * Tested up to:      7.1
 * Requires PHP:      8.0
 * Author:            Industry Relations & Careers, School of Art & Design
 * License:           GPL-2.0-or-later
 * Text Domain:       careers-industry-core
 * Update URI:        https://github.com/JoeyHartz/careers-industry-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CIC_VERSION', '1.5.1' );
define( 'CIC_FILE', __FILE__ );
define( 'CIC_DIR', plugin_dir_path( __FILE__ ) );
define( 'CIC_URL', plugin_dir_url( __FILE__ ) );

require_once CIC_DIR . 'inc/helpers.php';
require_once CIC_DIR . 'inc/emails.php';
require_once CIC_DIR . 'inc/ics.php';
require_once CIC_DIR . 'inc/collections.php';
require_once CIC_DIR . 'inc/pathways.php';
require_once CIC_DIR . 'inc/pathway-pages.php';
require_once CIC_DIR . 'inc/jobs.php';
require_once CIC_DIR . 'inc/jobs-store.php';
require_once CIC_DIR . 'inc/events/rules.php';
require_once CIC_DIR . 'inc/events.php';
require_once CIC_DIR . 'inc/events/store.php';
require_once CIC_DIR . 'inc/events/routes.php';
require_once CIC_DIR . 'inc/events/lifecycle.php';
require_once CIC_DIR . 'inc/events/booking.php';
require_once CIC_DIR . 'inc/events/series.php';
require_once CIC_DIR . 'inc/events/calendar.php';
require_once CIC_DIR . 'inc/events/admin.php';
require_once CIC_DIR . 'inc/advising.php';
require_once CIC_DIR . 'inc/contact.php';
require_once CIC_DIR . 'inc/inquiries-admin.php';
require_once CIC_DIR . 'inc/site-data.php';
require_once CIC_DIR . 'inc/seed.php';
require_once CIC_DIR . 'inc/admin.php';
require_once CIC_DIR . 'inc/admin-menu.php';
require_once CIC_DIR . 'inc/pathways-admin.php';
require_once CIC_DIR . 'inc/jobs-admin.php';
require_once CIC_DIR . 'inc/jobs-tracking.php';
require_once CIC_DIR . 'inc/jobs-trends.php';
require_once CIC_DIR . 'inc/admin-ui.php';
require_once CIC_DIR . 'inc/admin-help.php';
require_once CIC_DIR . 'inc/updater.php';
require_once CIC_DIR . 'inc/security.php';
require_once CIC_DIR . 'inc/privacy.php';
require_once CIC_DIR . 'inc/analytics.php';
foreach ( [ 'core', 'policies', 'signin', 'files', 'signups', 'seniors', 'external', 'orgs', 'org-public', 'org-move', 'perms', 'invites', 'submissions', 'directory', 'career-interests', 'alumni', 'convert', 'actas', 'reports', 'rest', 'manage', 'admin', 'dashboard', 'site-tour' ] as $cic_part ) {
	require_once CIC_DIR . 'inc/accounts/' . $cic_part . '.php';
}
require_once CIC_DIR . 'inc/coming-soon.php';
foreach ( [ 'core', 'relationship', 'contacts', 'trash', 'connect', 'touchpoints', 'tasks', 'task-mail', 'task-feed', 'plans', 'plan-follow', 'people', 'saved', 'knowledge', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'bulk', 'page' ] as $cic_part ) {
	require_once CIC_DIR . 'inc/relationships/' . $cic_part . '.php';
}
foreach ( [ 'schema', 'events', 'sessions', 'notify', 'reviewers', 'change', 'lifecycle', 'survey', 'rest', 'admin' ] as $cic_part ) {
	require_once CIC_DIR . 'inc/reviews/' . $cic_part . '.php';
}
foreach ( [ 'schema', 'rules', 'expos', 'registrations', 'attendees', 'review', 'reps', 'schedule', 'program', 'pitches', 'myexpo', 'day', 'survey', 'returns', 'notify', 'rest', 'admin' ] as $cic_part ) {
	require_once CIC_DIR . 'inc/expo/' . $cic_part . '.php';
}
CI_GitHub_Updater::register( 'plugin', plugin_basename( __FILE__ ), 'careers-industry-core.zip', CIC_VERSION, 'Careers & Industry Core' );

register_activation_hook( __FILE__, 'cic_activate' );
register_deactivation_hook( __FILE__, 'cic_deactivate' );

/**
 * Activation: register collections, seed content once, schedule cron, warm every feed.
 */
function cic_activate() {
	$fresh = ! get_option( 'cic_seeded' );
	cic_register_collections();
	cic_acct_install_tables(); // before seeding: creating the organizations writes to the activity log
	cic_seed_all();
	cic_rel_upgrade(); // every Organization has a Relationship (the seed's are Engaged already)
	if ( $fresh ) {
		update_option( 'cic_adv_v', '2', true ); // a new site starts with blank advising settings (see advising.php)
	}
	cic_schedule_cron();
	cic_rev_install_tables();
	cic_acct_install_roles();
	cic_policy_pages_install();
	flush_rewrite_rules();
	// Warm the feeds so the site works the moment it loads. Failures are logged on each settings page.
	cic_jobs_fetch( true );
	cic_adv_fetch( true );
	cic_events_v2_clear(); // a site upgraded from the Webtools calendar drops what it left behind (R7)
	cic_events_v3_reslug(); // the Expo's Review Events take the new address form (B9)
	update_option( 'cic_activated_at', time(), false );
}

function cic_deactivate() {
	foreach ( [ 'cic_cron_feeds', 'cic_cron_advising', 'cic_acct_mailq', 'cic_acct_daily', 'cic_expo_daily', 'cic_expo_hourly', 'cic_rev_hourly', 'cic_adv_refresh', 'cic_jobs_refresh', 'cic_trends_read', 'cic_analytics_flush', 'cic_analytics_erase' ] as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}
}

function cic_schedule_cron() {
	if ( ! wp_next_scheduled( 'cic_cron_feeds' ) ) {
		wp_schedule_event( time() + 60, 'cic_10min', 'cic_cron_feeds' );
	}
	if ( ! wp_next_scheduled( 'cic_cron_advising' ) ) {
		wp_schedule_event( time() + 90, 'cic_5min', 'cic_cron_advising' );
	}
	// pending deletions from PostHog left without a run (the plugin was turned off and on again): send them a minute on
	if ( ! wp_next_scheduled( 'cic_analytics_erase' ) ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- is any deletion waiting; only when no run is scheduled
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT 1", $wpdb->esc_like( 'cic_analytics_del_' ) . '%' ) ) ) {
			wp_schedule_single_event( time() + 60, 'cic_analytics_erase' );
		}
	}
}

add_filter(
	'cron_schedules',
	function ( $s ) {
		$s['cic_5min']  = [
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => 'Every 5 minutes (Careers & Industry)',
		];
		$s['cic_10min'] = [
			'interval' => 10 * MINUTE_IN_SECONDS,
			'display'  => 'Every 10 minutes (Careers & Industry)',
		];
		return $s;
	}
);

/* Cron keeps every feed warm in the background so visitors never wait on GitHub or Outlook. */
add_action(
	'cic_cron_feeds',
	function () {
		// each feed is fetched once its "Refresh every" time has passed, not on every run
		if ( ! cic_jobs_fresh() ) {
			cic_jobs_fetch( true );
		}
	}
);
add_action(
	'cic_cron_advising',
	function () {
		cic_adv_fetch( true );
		cic_adv_expire_pending();
	}
);

/* Re-schedule if cron entries went missing (e.g. after a migration). */
add_action( 'admin_init', 'cic_schedule_cron' );
