<?php
/**
 * Illinois Design Expo, phase 4: the Expo Survey and the hourly job. Filled in by later tasks.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The hourly job: the day-before reminder, the Expo Survey and its reminder. Returns what it sent.
 *
 * @param int $now Unix timestamp.
 */
function cic_expo_hourly_tick( int $now ): array {
	return [
		'day_before' => 0,
		'survey'     => 0,
		'reminded'   => 0,
	];
}

function cic_expo_hourly(): void {
	cic_expo_hourly_tick( time() );
}
add_action( 'cic_expo_hourly', 'cic_expo_hourly' );

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'cic_expo_hourly' ) ) {
			wp_schedule_event( time() + 600, 'hourly', 'cic_expo_hourly' );
		}
	}
);
