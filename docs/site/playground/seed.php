<?php
/**
 * Sets up the Playground site the way tests/e2e/setup.sh sets up a fresh one, then adds three demo Events.
 *
 * The Playground component runs this file twice, as two requests. The first request sets the permalinks and time zone,
 * makes the theme's pages with ci_create_pages() and activates the plugin. The plugin's own set-up (its Events post
 * type and the rest) hooks into `init`, which has already run by the time it is activated, so the Events are made in
 * the second request, once the plugin loads like any other. Each request echoes what it did.
 */

require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

const CI_SEED_PLUGIN = 'careers-industry-core/careers-industry-core.php';

if ( ! is_plugin_active( CI_SEED_PLUGIN ) ) {
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	update_option( 'timezone_string', 'America/Chicago' );
	ci_create_pages(); // the theme first: it makes the pages
	$done = activate_plugin( CI_SEED_PLUGIN ); // then the plugin: collections, tables, roles
	if ( is_wp_error( $done ) ) {
		throw new Exception( 'The plugin could not be activated: ' . $done->get_error_message() );
	}
	flush_rewrite_rules();
	echo 'seed: site set up, plugin activated';
	return;
}

/**
 * Makes one Published Event through the Details box's own save, cic_event_apply(), and returns its ID.
 * $days is how many days from today it is (negative for one that has passed).
 */
function ci_seed_event( string $title, int $days, string $desc ): int {
	$id = (int) wp_insert_post(
		[
			'post_type'   => 'ci_event',
			'post_status' => 'publish',
			'post_title'  => $title,
		]
	);
	if ( ! $id ) {
		throw new Exception( "The Event \"$title\" could not be made." );
	}
	$done = cic_event_apply(
		$id,
		[
			'date'   => wp_date( 'Y-m-d', strtotime( "$days days" ) ),
			'from'   => '17:00',
			'to'     => '18:30',
			'loc'    => 'Art and Design Building, Room 120',
			'desc'   => $desc,
			'type'   => 'workshops',
			'aud'    => 'SP',
			'signup' => '1',
			'cap'    => '30',
		]
	);
	if ( is_wp_error( $done ) ) {
		throw new Exception( "The Event \"$title\" was refused: " . $done->get_error_message() );
	}
	return $id;
}

if ( ! cic_events_query( [ 'state' => 'all' ] ) ) { // once only
	ci_seed_event( 'Portfolio Review Workshop', 14, 'Bring three pieces of work and get feedback on how to present them.' );
	ci_seed_event( 'Resume Clinic', -14, 'A drop-in session for questions about your resume.' );
	$cancel = cic_event_cancel( ci_seed_event( 'Alumni Panel', 21, 'Recent graduates talk about their first year at work.' ) );
	if ( is_wp_error( $cancel ) ) {
		throw new Exception( 'The Alumni Panel could not be cancelled: ' . $cancel->get_error_message() );
	}
}
echo 'seed: three Events made';
