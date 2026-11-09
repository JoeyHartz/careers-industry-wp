<?php
require __DIR__ . '/wp_shim.php';
$P = __DIR__ . '/../careers-industry-core/';
define( 'CIC_VERSION', 't' ); define( 'CIC_DIR', $P ); define( 'CIC_URL', '' );
require $P . 'inc/helpers.php'; require $P . 'inc/contact.php';
function cic_bust_site_data() {} function wp_insert_post() { return 1; }
class Req extends WP_REST_Request { public $p; function __construct( $p ) { $this->p = $p; } function get_param( $k ) { return $this->p[ $k ] ?? null; } }
update_option( 'admin_email', 'admin@site.edu' );
update_option( 'cic_mail_from', [ 'name' => 'Joey Hartz, Industry Relations Coordinator', 'email' => 'jhartz4@illinois.edu' ] );
update_option( 'cic_site', [ 'inquiry_to' => 'jhartz4@illinois.edu, careers@illinois.edu', 'interests' => "Recruiting | Role and dates\nOther" ] );
echo 'recipients: ', implode( ' + ', cic_inquiry_recipients() ), "\n", 'topics: ', json_encode( cic_interest_map() ), "\n";
foreach ( $GLOBALS['__hooks']['rest_api_init'] as $cb ) $cb();
$res = $GLOBALS['__routes']['/inquiry']( new Req( [ 'name' => 'Pat Partner', 'email' => 'pat@company.com', 'org' => 'Acme', 'msg' => 'We have two summer roles.', 'interest' => 'Recruiting' ] ) );
echo 'status ', $res->status, "\n";
foreach ( $GLOBALS['__mail'] as $m ) echo 'TO ', is_array( $m['to'] ) ? implode( ',', $m['to'] ) : $m['to'], ' | ', $m['subj'], ' | ', implode( '; ', $m['h'] ), "\n";
echo trim( preg_replace( '/\n+/', "\n", strip_tags( str_replace( '</p>', "\n", preg_replace( '/.*<td style="padding:8px 28px 28px;[^>]*>/s', '', $GLOBALS['__mail'][1]['body'] ) ) ) ) ), "\n";
