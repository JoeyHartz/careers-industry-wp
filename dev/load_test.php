<?php
require __DIR__ . '/wp_shim.php';
function plugins_url(){return '';} 
require __DIR__ . '/../careers-industry-core/careers-industry-core.php';
echo "plugin loaded; hooks: ", count( $GLOBALS['__hooks'] ), "\n";
// fire init-time closures that don't need a DB
foreach ( [ 'cron_schedules' ] as $h ) foreach ( $GLOBALS['__hooks'][ $h ] ?? [] as $cb ) var_export( array_keys( $cb( [] ) ) );
echo "\n";
// jobs feed URL resolution
foreach ( [ 'https://github.com/JoeyHartz/design-job-board-feed', 'https://github.com/JoeyHartz/design-job-board-feed/blob/main/postings.json', 'https://raw.githubusercontent.com/JoeyHartz/design-job-board-feed/main/postings.json', 'https://example.com/feed.json' ] as $r ) echo cic_jobs_feed_url( [ 'repo' => $r, 'branch' => 'main', 'path' => 'postings.json' ] ), "\n";
// jobs fetch with fixture + stale fallback
$u = cic_jobs_feed_url();
$GLOBALS['__http'][ $u ] = [ 'code' => 200, 'body' => file_get_contents( __DIR__ . '/postings.json' ) ];
echo 'fetch ok: ', count( cic_jobs_fetch( true ) ), "\n";
$GLOBALS['__http'][ $u ] = [ 'code' => 500, 'body' => '' ];
$r = cic_jobs_fetch( true ); echo 'after outage: ', is_wp_error( $r ) ? 'error' : count( $r ) . ' (stale copy)', "\n";
// events: calendar id parsing + mapping
foreach ( [ '8214', 'https://calendars.illinois.edu/list/8214', 'https://calendars.illinois.edu/icalGmail/8214.ics?hourOffset=0&timeZone=America%2FChicago' ] as $c ) echo implode( ' | ', cic_ev_ids( [ 'calendar' => $c, 'tz' => 'America/Chicago' ] )['try'] ), "\n";
$e = [ 'title' => 'Resume Lab', 'location' => 'Room 145', 'cats' => 'Conference/Workshop, Career' ];
echo 'page for workshop: ', cic_ev_page_for( $e ), '; other type: ', cic_ev_page_for( [ 'title' => 'x', 'location' => '', 'cats' => 'Social' ] ), "\n";
update_option( 'cic_ev_over', [ cic_ev_key( $e ) => [ 'page' => 'hide', 'aud' => 'S' ] ] );
echo 'override: ', cic_ev_page_for( $e ), ' aud ', cic_ev_aud_for( $e ), "\n";
// events ICS parse via old proven parser
$ics = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nUID:1\nSUMMARY:Portfolio Review Night\nDTSTART;TZID=America/Chicago:20271027T180000\nDTEND;TZID=America/Chicago:20271027T200000\nLOCATION:Room 302\nCATEGORIES:Meeting\nURL:https://calendars.illinois.edu/detail/8214/1\nEND:VEVENT\nEND:VCALENDAR\n";
$GLOBALS['__http'][ cic_ev_ids()['try'][0] ] = [ 'code' => 200, 'body' => $ics ];
delete_option( 'cic_ev_over' );
$GLOBALS['__tr'] = [];
$site = cic_events_for_site();
echo 'site events: ', json_encode( $site[0] ?? null ), "\n";
