<?php
require __DIR__ . '/wp_shim.php';
$P = __DIR__ . '/../careers-industry-core/';
define( 'CIC_VERSION', 't' ); define( 'CIC_DIR', $P ); define( 'CIC_URL', '' );
foreach ( [ 'helpers', 'ics', 'advising' ] as $f ) require $P . "inc/$f.php";
function cic_bust_site_data() {}
update_option( 'cic_mail_from', [ 'name' => 'Joey Hartz, Industry Relations Coordinator', 'email' => 'jhartz4@illinois.edu' ] );
update_option( 'cic_adv', [ 'notify' => 'jhartz4@illinois.edu', 'adviser' => 'Joey Hartz', 'from_name' => '', 'from_email' => '' ] );
echo 'org: ', json_encode( cic_adv_org() ), ' self=', var_export( cic_adv_self(), true ), "\n";
$r = [ 'id' => 7, 'start' => time() + 86400, 'end' => time() + 88200, 'status' => 'confirmed', 'name' => 'Ada Student', 'email' => 'ada@illinois.edu', 'major' => 'ID', 'year' => '3', 'topic' => 'Portfolio', 'format' => 'in-person', 'notes' => '', 'created' => 1, 'seq' => 0, 'reply' => '' ];
foreach ( [ 'REQUEST', 'PUBLISH', 'CANCEL' ] as $m ) { echo "-- $m: "; foreach ( explode( "\r\n", str_replace( "\r\n ", '', cic_adv_ics( $r, $m ) ) ) as $l ) if ( preg_match( '/^(METHOD|ORGANIZER|ATTENDEE)/', $l ) ) echo $l, ' || '; echo "\n"; }
cic_adv_mail_confirmed( $r );
foreach ( $GLOBALS['__mail'] as $m ) echo 'to=', $m['to'], ' subj=', $m['subj'], ' from=', implode( ';', array_filter( $m['h'], fn( $h ) => stripos( $h, 'From:' ) === 0 ) ), "\n";
