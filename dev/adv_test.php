<?php
require __DIR__ . '/wp_shim.php';
$P = __DIR__ . '/../careers-industry-core/';
define( 'CIC_VERSION', 't' ); define( 'CIC_DIR', $P ); define( 'CIC_URL', '' );
foreach ( [ 'helpers', 'ics', 'advising' ] as $f ) require $P . "inc/$f.php";
function cic_bust_site_data() {}
// Fixture: build an ICS relative to today so slots are meaningful
$tz = new DateTimeZone( 'America/Chicago' );
$d1 = new DateTime( 'today +2 day', $tz ); while ( (int) $d1->format( 'N' ) > 5 ) $d1->modify( '+1 day' );
$ymd = $d1->format( 'Ymd' );
$ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n"
 . "BEGIN:VEVENT\r\nUID:a\r\nSUMMARY:Busy\r\nDTSTART;TZID=Central Standard Time:{$ymd}T100000\r\nDTEND;TZID=Central Standard Time:{$ymd}T110000\r\nX-MICROSOFT-CDO-BUSYSTATUS:BUSY\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:b\r\nSUMMARY:Tentative\r\nDTSTART;TZID=Central Standard Time:{$ymd}T133000\r\nDTEND;TZID=Central Standard Time:{$ymd}T140000\r\nX-MICROSOFT-CDO-BUSYSTATUS:TENTATIVE\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:c\r\nSUMMARY:Free\r\nDTSTART;TZID=Central Standard Time:{$ymd}T150000\r\nDTEND;TZID=Central Standard Time:{$ymd}T160000\r\nX-MICROSOFT-CDO-BUSYSTATUS:FREE\r\nEND:VEVENT\r\n"
 . "END:VCALENDAR\r\n";
$GLOBALS['__http'][ CIC_ADV_DEFAULTS['feed'] ] = [ 'code' => 200, 'body' => $ics ];
update_option( 'admin_email', 'joey@illinois.edu' );
$s = cic_adv_slots( true );
echo "feed_ok=", var_export( $s['feed_ok'], true ), " days=", count( $s['days'] ), "\n";
foreach ( $s['days'] as $d ) {
	if ( $d['date'] !== $d1->format( 'Y-m-d' ) && $d !== $s['days'][0] ) continue;
	echo $d['label'], ': ', implode( ' ', array_map( fn( $x ) => $x['label'] . '=' . $x['status'], $d['slots'] ) ), "\n";
}
echo "log: ", get_option( 'cic_adv_log' )['msg'], "\n";
$pub = cic_adv_public();
echo "public keys: ", implode( ',', array_keys( $pub ) ), "; topics=", count( $pub['topics'] ), " formats=", count( $pub['formats'] ), "\n";
file_put_contents( __DIR__ . '/advising.json', json_encode( $pub ) );
// ranges parser
var_export( cic_adv_ranges( '9:00-12:00, 1pm-4pm; 18:30–19:00' ) ); echo "\n";
// invite
$r = [ 'id' => 7, 'start' => $d1->setTime( 9, 0 )->getTimestamp(), 'end' => $d1->setTime( 9, 30 )->getTimestamp(), 'status' => 'confirmed', 'name' => 'Ada Student', 'email' => 'ada@illinois.edu', 'major' => 'Industrial Design', 'year' => 'Third year', 'topic' => 'Portfolio', 'format' => 'virtual', 'notes' => 'Bring, commas; and semicolons', 'created' => 1700000000, 'seq' => 0, 'reply' => '' ];
echo cic_adv_ics( $r );
echo "when: ", cic_adv_when( $r ), "\n";
// signed link round trip
$sig = cic_sign( 'confirm|7|1700000000' ); echo 'verify ok=', var_export( cic_verify( 'confirm|7|1700000000', $sig ), true ), ' tamper=', var_export( cic_verify( 'confirm|8|1700000000', $sig ), true ), "\n";
// mail with invite
cic_mail( 'x@illinois.edu', 'Test', '<p>hi</p>', [ 'ical' => cic_adv_ics( $r ), 'ical_method' => 'REQUEST' ] );
echo "mails sent: ", count( $GLOBALS['__mail'] ), "\n";
