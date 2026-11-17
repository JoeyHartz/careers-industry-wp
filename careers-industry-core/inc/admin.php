<?php
/**
 * Admin: the Careers & Industry overview (status of every feed and collection), site settings,
 * and the small admin styles/scripts used by the settings pages.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'cic_site',
			'cic_mail_from',
			[
				'type'              => 'array',
				'default'           => [],
				'sanitize_callback' => fn( $v ) => [
					'name'  => sanitize_text_field( $v['name'] ?? '' ),
					'email' => sanitize_email( $v['email'] ?? '' ),
				],
			]
		);
	}
);


function cic_smtp_ready() {
	return function_exists( 'wp_mail_smtp' ) || class_exists( 'PostmanOptions' ) || defined( 'FLUENTMAIL' ) || class_exists( 'EasyWPSMTP' ) || has_action( 'phpmailer_init' );
}

/** Settings › Email (since 1.20.0 in inc/emails.php). */
function cic_site_settings_page() {
	cic_email_settings_page();
}

/* Admin assets: media picker for event photos + styles for the grids. */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( strpos( (string) $hook, 'cic-' ) === false && strpos( (string) $hook, 'cic_' ) === false && strpos( (string) $hook, 'careers-industry' ) === false ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'cic-admin', CIC_URL . 'assets/admin.css', [], CIC_VERSION );
		wp_enqueue_script( 'cic-admin', CIC_URL . 'assets/admin.js', [ 'jquery' ], CIC_VERSION, true );
	}
);
