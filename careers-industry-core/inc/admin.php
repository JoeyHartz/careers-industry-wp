<?php
/**
 * Admin: the Careers & Industry overview (status of every feed and collection), site settings,
 * and the small admin styles/scripts used by the settings pages.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_init', function () {
	register_setting( 'cic_site', 'cic_mail_from', [
		'type' => 'array', 'default' => [],
		'sanitize_callback' => fn( $v ) => [ 'name' => sanitize_text_field( $v['name'] ?? '' ), 'email' => sanitize_email( $v['email'] ?? '' ) ],
	] );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'cic-collections', 'Site Settings', 'Site Settings', 'manage_options', 'cic-site', 'cic_site_settings_page' );
}, 20 );

function cic_smtp_ready() {
	return function_exists( 'wp_mail_smtp' ) || class_exists( 'PostmanOptions' ) || defined( 'FLUENTMAIL' ) || class_exists( 'EasyWPSMTP' ) || has_action( 'phpmailer_init' );
}

function cic_dashboard_page() {
	$jobs = cic_jobs_fetch();
	$ev   = cic_ev_fetch();
	$adv  = cic_adv_fetch();
	$cnt  = function ( $pt ) { $c = wp_count_posts( $pt ); return [ (int) ( $c->publish ?? 0 ), (int) ( $c->draft ?? 0 ) ]; };
	$pend = count( get_posts( [ 'post_type' => 'ci_adv_request', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'ci_status', 'meta_value' => 'pending' ] ) );
	?>
	<div class="wrap cic-admin"><h1>Careers &amp; Industry</h1>
	<p>Everything the site reads and shows, at a glance.</p>
	<h2 class="title">Feeds</h2>
	<table class="widefat striped" style="max-width:900px"><tbody>
		<tr><td style="width:200px"><a href="<?php echo esc_url( admin_url( 'admin.php?page=cic-jobs' ) ); ?>"><b>Job Board</b></a></td><td><?php echo is_wp_error( $jobs ) ? cic_status_line( false, $jobs->get_error_message() ) : cic_status_line( true, count( $jobs ) . ' postings' ); ?></td></tr>
		<tr><td><a href="<?php echo esc_url( admin_url( 'admin.php?page=cic-events' ) ); ?>"><b>Events Calendar</b></a></td><td><?php echo is_wp_error( $ev ) ? cic_status_line( false, $ev->get_error_message() ) : cic_status_line( true, count( cic_ev_upcoming( 0 ) ) . ' upcoming events from calendar ' . ( cic_ev_ids()['id'] ?: '' ) ); ?></td></tr>
		<tr><td><a href="<?php echo esc_url( admin_url( 'admin.php?page=cic-advising' ) ); ?>"><b>Advising</b></a></td><td><?php echo is_wp_error( $adv ) ? cic_status_line( false, $adv->get_error_message() ) : cic_status_line( true, 'Calendar readable · ' . $pend . ' pending ' . ( $pend === 1 ? 'request' : 'requests' ) ); ?></td></tr>
		<tr><td><a href="<?php echo esc_url( admin_url( 'admin.php?page=cic-site' ) ); ?>"><b>Email</b></a></td><td><?php echo cic_smtp_ready() ? cic_status_line( true, 'An SMTP mailer is active' ) : cic_status_line( false, 'No SMTP mailer detected. Install WP Mail SMTP (or use the campus relay) so requests, invites and inquiries are delivered.' ); ?></td></tr>
		<tr><td><a href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><b>Updates</b></a></td><td><?php [ $uok, $umsg ] = CI_GitHub_Updater::status(); echo cic_status_line( $uok, $umsg ); ?></td></tr>
	</tbody></table>
	<h2 class="title" style="margin-top:24px">Collections</h2>
	<table class="widefat striped" style="max-width:900px"><thead><tr><th>Collection</th><th>Published</th><th>Drafts</th><th>Shows on</th></tr></thead><tbody>
	<?php foreach ( [ 'ci_portfolio' => 'Portfolio › Student portfolios', 'ci_employer' => 'Employers, partner strip', 'ci_community' => 'Community', 'ci_alumni' => 'Alumni', 'ci_role' => 'Pathways', 'ci_industry' => 'Pathways' ] as $pt => $where ) : [ $pub, $dr ] = $cnt( $pt ); $o = get_post_type_object( $pt ); ?>
		<tr><td><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . $pt ) ); ?>"><b><?php echo esc_html( $o->labels->name ); ?></b></a></td><td><?php echo (int) $pub; ?></td><td><?php echo (int) $dr; ?><?php if ( $dr && in_array( $pt, [ 'ci_portfolio', 'ci_alumni', 'ci_community' ], true ) ) echo ' <span class="description">(samples to replace)</span>'; ?></td><td><?php echo esc_html( $where ); ?></td></tr>
	<?php endforeach; ?>
	</tbody></table>
	<p class="description" style="margin-top:12px">Sample drafts are never shown on the site. Replace their details, add a featured image, then publish.</p>
	</div>
	<?php
}

function cic_site_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$o = cic_site_opts(); $f = (array) get_option( 'cic_mail_from', [] );
	?>
	<div class="wrap cic-admin"><h1>Site Settings</h1>
	<p>Inquiry settings (recipients, topics, confirmation email) are on <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ci_inquiry' ) ); ?>">Inquiries</a>.</p>
	<form method="post" action="options.php"><?php settings_fields( 'cic_site' ); ?>
	<table class="form-table" role="presentation">
		
		
		
		<tr><th scope="row">Personal emails come from</th><td><input type="text" name="cic_mail_from[name]" value="<?php echo esc_attr( $f['name'] ?? '' ); ?>" placeholder="Joey Hartz, Industry Relations Coordinator" class="regular-text"> <input type="email" name="cic_mail_from[email]" value="<?php echo esc_attr( $f['email'] ?? '' ); ?>" placeholder="netid@illinois.edu" class="regular-text"><p class="description">Used only for emails this site sends to people and to you about them: advising requests, confirmations, invites and cancellations, and inquiry confirmations. WordPress system emails (password resets, admin notices) keep using your SMTP plugin's From address. Must be an address your mail relay is allowed to send as. Leave empty to use the SMTP plugin's address for everything.</p></td></tr>
	</table>
	<?php submit_button(); ?></form></div>
	<?php
}

/* Admin assets: media picker for event photos + styles for the grids. */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( strpos( (string) $hook, 'cic-' ) === false && strpos( (string) $hook, 'cic_' ) === false && strpos( (string) $hook, 'careers-industry' ) === false ) return;
	wp_enqueue_media();
	wp_enqueue_style( 'cic-admin', CIC_URL . 'assets/admin.css', [], CIC_VERSION );
	wp_enqueue_script( 'cic-admin', CIC_URL . 'assets/admin.js', [ 'jquery' ], CIC_VERSION, true );
} );
