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

function cic_site_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o = cic_site_opts();
	$f = (array) get_option( 'cic_mail_from', [] );
	?>
	<div class="wrap cic-admin"><h1>Email</h1>
	<form method="post" action="options.php"><?php settings_fields( 'cic_site' ); ?>
	<table class="form-table" role="presentation">
		
		
		
		<tr><th scope="row">Personal emails come from</th><td><input type="text" name="cic_mail_from[name]" value="<?php echo esc_attr( $f['name'] ?? '' ); ?>" placeholder="Joey Hartz, Industry Relations Coordinator" class="regular-text"> <input type="email" name="cic_mail_from[email]" value="<?php echo esc_attr( $f['email'] ?? '' ); ?>" placeholder="netid@illinois.edu" class="regular-text"><p class="description">Used only for emails this site sends to people and to you about them: advising requests, confirmations, invites and cancellations, and inquiry confirmations. WordPress system emails (password resets, admin notices) keep using your SMTP plugin's From address. Must be an address your mail relay is allowed to send as. Leave empty to use the SMTP plugin's address for everything.</p></td></tr>
	</table>
	<?php submit_button(); ?></form></div>
	<?php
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
