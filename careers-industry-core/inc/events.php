<?php
/**
 * Events from an Illinois calendar (calendars.illinois.edu). Ported from the illinois-ad-careers theme:
 * iCal feed read on the server (falls back to the calendar's other feeds and RSS), cached, last good copy kept,
 * recurring series grouped, photos from feed / event page / your choice. Adds event type → page mapping
 * with per-event overrides. Settings › Careers & Industry › Events Calendar. Served at /wp-json/ci/v1/events.
 */
if ( ! defined( 'ABSPATH' ) ) {
exit;
}

const CIC_EV_DEFAULTS = [
	'calendar' => 'https://calendars.illinois.edu/icalGmail/8214.ics?hourOffset=0&timeZone=America%2FChicago',
	'cache'    => 30,
	'tz'       => 'America/Chicago',
	'group'    => 1,
];

/* Events are shown in the calendar's time zone (Central), not the WordPress site zone, which is often left at UTC. */
function cic_ev_tz() {
	static $tz = null;
	if ( $tz ) {
return $tz;
	}
	try {
$tz = new DateTimeZone( cic_ev_opts()['tz'] ?: 'America/Chicago' );
} catch ( Exception $e ) {
$tz = new DateTimeZone( 'America/Chicago' ); }
	return $tz;
}

function cic_ev_opts() {
return wp_parse_args( (array) get_option( 'cic_events', [] ), CIC_EV_DEFAULTS ); }

/* Accepts a calendar ID (8214), any calendars.illinois.edu link containing the ID, or a direct .ics URL. */
function cic_ev_ids( $o = null ) {
	$c  = trim( ( $o ?: cic_ev_opts() )['calendar'] );
	$id = '';
	if ( preg_match( '#^\d+$#', $c ) ) {
$id = $c;
	} elseif ( preg_match( '#calendars\.illinois\.edu/[A-Za-z]+/(\d+)#i', $c, $m ) ) {
$id = $m[1];
	}
	$try = [];
	if ( preg_match( '#^(https?|webcal)://#i', $c ) && preg_match( '#\.ics(\?|$)#i', $c ) ) {
$try[] = preg_replace( '#^webcal://#i', 'https://', $c );
	}
	if ( $id ) {
		$try[] = "https://calendars.illinois.edu/icalGmail/{$id}.ics?hourOffset=0&timeZone=" . rawurlencode( cic_ev_opts()['tz'] ?: 'America/Chicago' );
		$try[] = "https://calendars.illinois.edu/ical/{$id}.ics";
	}
	if ( ! $try && $c ) {
$try[] = $c;
	}
	return [
		'id'   => $id,
		'try'  => array_values( array_unique( $try ) ),
		'ics'  => $try[0] ?? '',
		'rss'  => $id ? "https://calendars.illinois.edu/rss/{$id}.xml" : '',
		'list' => $id ? "https://calendars.illinois.edu/list/{$id}?listType=list" : 'https://calendars.illinois.edu/',
	];
}

function cic_ev_get( $url ) {
	return wp_safe_remote_get(
		$url,
		[ // refuses local and private addresses
			'timeout'             => 15,
			'redirection'         => 5,
			'user-agent'          => 'Mozilla/5.0 (compatible; CareersIndustry/1.0; +' . home_url( '/' ) . ')',
			'headers'             => [ 'Accept' => 'text/calendar, application/rss+xml, text/xml, */*' ],
			'limit_response_size' => 8 * 1024 * 1024, // a runaway feed can't exhaust memory while it's parsed
		]
	);
}

function cic_ev_unescape( $s ) {
return str_replace( [ '\\n', '\\N', '\\,', '\\;', '\\\\' ], [ "\n", "\n", ',', ';', '\\' ], $s ); }

function cic_ev_parse_dt( $val, $params ) {
	$tz  = cic_ev_tz();
	$val = trim( $val );
	if ( preg_match( '/TZID=([^;:]+)/', $params, $m ) ) {
		$name = trim( $m[1], '"' );
		$map  = [
			'Central Standard Time'  => 'America/Chicago',
			'CST'                    => 'America/Chicago',
			'CDT'                    => 'America/Chicago',
			'US/Central'             => 'America/Chicago',
			'Eastern Standard Time'  => 'America/New_York',
			'Pacific Standard Time'  => 'America/Los_Angeles',
			'Mountain Standard Time' => 'America/Denver',
		];
		try {
$tz = new DateTimeZone( $map[ $name ] ?? $name ); } catch ( Exception $e ) {
}
	}
	$allday = ( strpos( $params, 'VALUE=DATE' ) !== false && strpos( $params, 'DATE-TIME' ) === false ) || preg_match( '/^\d{8}$/', $val );
	if ( $allday ) {
$d = DateTime::createFromFormat( '!Ymd', substr( $val, 0, 8 ), cic_ev_tz() );
return [ $d ? $d->getTimestamp() : 0, true ]; }
	if ( preg_match( '/^(\d{8}T\d{4})(Z?)$/', $val, $mm ) ) {
$val = $mm[1] . '00' . $mm[2];
	}
	if ( substr( $val, -1 ) === 'Z' ) {
$d = DateTime::createFromFormat( 'Ymd\THis\Z', $val, new DateTimeZone( 'UTC' ) ); } else {
$d = DateTime::createFromFormat( 'Ymd\THis', $val, $tz ); }
	return [ $d ? $d->getTimestamp() : 0, false ];
}

function cic_ev_parse_ics( $raw ) {
	$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
	$raw = preg_replace( "/\r\n[ \t]|\n[ \t]/", '', str_replace( "\r\n", "\n", $raw ) ); // unfold
	$out = [];
	foreach ( preg_split( '/BEGIN:VEVENT/', $raw ) as $i => $chunk ) {
		if ( ! $i ) {
continue;
		}
		$chunk = strstr( $chunk, 'END:VEVENT', true ) ?: $chunk;
		$e     = [
			'title'    => '',
			'location' => '',
			'url'      => '',
			'desc'     => '',
			'start'    => 0,
			'end'      => 0,
			'allday'   => false,
			'uid'      => '',
			'img'      => '',
			'cats'     => '',
			'rrule'    => '',
			'rid'      => 0,
			'exdates'  => [],
			'exdays'   => [],
		];
		$ex    = [];
		foreach ( explode( "\n", $chunk ) as $line ) {
			if ( ! preg_match( '/^([A-Z-]+)((?:;[^:]*)?):(.*)$/', trim( $line ), $m ) ) {
continue;
			}
			[ , $k, $p, $v ] = $m;
			switch ( $k ) {
				case 'SUMMARY':
					$e['title'] = cic_ev_unescape( $v );
					break;
				case 'LOCATION':
					$e['location'] = cic_ev_unescape( $v );
					break;
				case 'URL':
					$e['url'] = trim( $v );
					break;
				case 'DESCRIPTION':
					$e['desc'] = cic_ev_unescape( $v );
					break;
				case 'UID':
					$e['uid'] = trim( $v );
					break;
				case 'CATEGORIES':
					$e['cats'] = cic_ev_unescape( $v );
					break;
				case 'RRULE':
					$e['rrule'] = trim( $v );
					break;
				case 'RECURRENCE-ID':
					[ $e['rid'] ] = cic_ev_parse_dt( $v, $p );
					break;
				case 'EXDATE': // dates a repeating event skips: any number of lines, each a comma list
					foreach ( explode( ',', $v ) as $x ) {
						$ex[] = cic_ev_parse_dt( $x, $p );
					}
					break;
				case 'ATTACH':
				case 'IMAGE':
				case 'X-IMAGE':
				case 'X-WR-IMAGE':
					if ( ! $e['img'] && preg_match( '#^https?://\S+#i', trim( $v ) ) && ( stripos( $p, 'image' ) !== false || preg_match( '#\.(jpe?g|png|webp|gif)(\?|$)#i', $v ) ) ) {
$e['img'] = trim( $v );
					}
					break;
				case 'DTSTART':
					[ $e['start'], $e['allday'] ] = cic_ev_parse_dt( $v, $p );
					break;
				case 'DTEND':
					[ $e['end'] ] = cic_ev_parse_dt( $v, $p );
					break;
			}
		}
		foreach ( $ex as [ $ts, $date_only ] ) {
			if ( ! $ts ) {
				continue;
			}
			if ( $date_only && ! $e['allday'] ) {
				$e['exdays'][] = wp_date( 'Y-m-d', $ts, cic_ev_tz() ); // a whole day skipped for a timed event
			} else {
				$e['exdates'][] = $ts;
			}
		}
		if ( ! $e['img'] && preg_match( '#https?://[^\s"\'<>]+\.(?:jpe?g|png|webp)#i', $e['desc'], $im ) ) {
$e['img'] = $im[0];
		}
		if ( $e['start'] && $e['title'] !== '' ) {
$out[] = $e;
		}
	}
	return $out;
}

/* Fallback: RSS feed (calendars.illinois.edu/rss/{id}.xml) */
function cic_ev_parse_rss( $raw ) {
	if ( ! function_exists( 'simplexml_load_string' ) ) {
return [];
	}
	$x = @simplexml_load_string( $raw );
if ( ! $x || ! isset( $x->channel->item ) ) {
return [];
	}
	$out = [];
	foreach ( $x->channel->item as $it ) {
		$t   = strtotime( (string) ( $it->pubDate ?? '' ) );
		$img = isset( $it->enclosure ) ? (string) $it->enclosure['url'] : '';
		if ( ! $img && preg_match( '#<img[^>]+src="([^"]+)"#i', (string) $it->description, $im ) ) {
$img = $im[1];
		}
		if ( $t ) {
$out[] = [
	'title'    => (string) $it->title,
	'location' => '',
	'url'      => (string) $it->link,
	'desc'     => wp_strip_all_tags( (string) $it->description ),
	'start'    => $t,
	'end'      => 0,
	'allday'   => false,
	'uid'      => (string) $it->guid,
	'img'      => $img,
	'cats'     => '',
];
		}
	}
	return $out;
}

function cic_ev_key_for( $ids ) {
return 'cic_ev_' . md5( 'v3|' . implode( '|', $ids['try'] ) ); }
/** Whether the cached copy is still within its "Refresh every" time. */
function cic_ev_fresh() {
return get_transient( cic_ev_key_for( cic_ev_ids( cic_ev_opts() ) ) ) !== false; }

/**
 * Read the calendar (cached, or live with $force) and say whether what came back is the calendar as it is now. live is true
 * only while the cache holds a read that reached a feed; a failed read falls back to the last saved copy (or an error), and
 * that is never live. Returns [ 'events' => array|WP_Error, 'live' => bool ].
 */
function cic_ev_read( $force = false ) {
	$events = cic_ev_fetch( $force );
	$log    = (array) get_option( 'cic_ev_log', [] );
	return [
		'events' => $events,
		'live'   => is_array( $events ) && cic_ev_fresh() && ! empty( $log['used'] ),
	];
}

function cic_ev_fetch( $force = false ) {
	$o = cic_ev_opts();
$ids   = cic_ev_ids( $o );
$key   = cic_ev_key_for( $ids );
	if ( ! $force && ( $c = get_transient( $key ) ) !== false ) {
return $c;
	}
	if ( ! $force ) {
		$stale = get_option( 'cic_ev_stale' );
		if ( is_array( $stale ) && $stale ) {
			if ( ! wp_next_scheduled( 'cic_ev_refresh' ) ) {
wp_schedule_single_event( time(), 'cic_ev_refresh' );
			}
			return $stale;
		}
		// the calendar failed a moment ago and there's nothing saved: don't make this visitor wait on it again
		if ( get_transient( 'cic_ev_fail' ) ) {
return new WP_Error( 'cic_ev', 'No events could be read from the calendar. See "Last check" below for details.' );
		}
	}
	$events = [];
$log        = [];
$used       = '';
	$empty  = ''; // a feed that answered with a real calendar holding no events (its last event was unpublished or deleted)
	foreach ( array_merge( $ids['try'], $ids['rss'] ? [ $ids['rss'] ] : [] ) as $url ) {
		$r = cic_ev_get( $url );
		if ( is_wp_error( $r ) ) {
$log[] = [ $url, $r->get_error_message() ];
continue; }
		$code = wp_remote_retrieve_response_code( $r );
$body         = wp_remote_retrieve_body( $r );
		if ( $code !== 200 ) {
$log[] = [ $url, 'HTTP ' . $code ];
continue; }
		$is_ics = strpos( $body, 'BEGIN:VCALENDAR' ) !== false;
		$parsed = $is_ics ? cic_ev_parse_ics( $body ) : cic_ev_parse_rss( $body );
		$is_cal = $is_ics || preg_match( '#<rss\b[^>]*>.*<channel\b#is', $body ); // an iCal file or an RSS feed, not an error page
		$log[]  = [ $url, 'HTTP 200 · ' . size_format( strlen( $body ) ) . ' · ' . count( $parsed ) . ' events' . ( ! $is_cal && ! $parsed ? ' (not an iCal file)' : '' ) ];
		if ( $parsed ) {
$events = $parsed;
$used   = $url;
break; }
		if ( $is_cal && ! $empty ) {
			$empty = $url;
		}
	}
	// No feed had events, but one answered with a real, empty calendar: the calendar is empty, so the saved copy is out of date.
	if ( ! $events && $empty ) {
		$used = $empty;
	}
	update_option(
		'cic_ev_log',
		[
			'time' => time(),
			'used' => $used,
			'log'  => $log,
		],
		false
	);
	if ( ! $events && ! $empty ) {
		$stale = get_option( 'cic_ev_stale' );
		if ( is_array( $stale ) && $stale ) {
			set_transient( $key, $stale, 5 * MINUTE_IN_SECONDS ); // retry soon, not on every view
			return $stale;
		}
		set_transient( 'cic_ev_fail', 1, 5 * MINUTE_IN_SECONDS );
		return new WP_Error( 'cic_ev', 'No events could be read from the calendar. See "Last check" below for details.' );
	}
	usort( $events, fn( $a, $b ) => $a['start'] <=> $b['start'] );
	delete_transient( 'cic_ev_fail' );
	set_transient( $key, $events, max( 5, (int) $o['cache'] ) * MINUTE_IN_SECONDS );
	update_option( 'cic_ev_stale', $events, false );
	return $events;
}

/* Stable key for an event or recurring series: title + location, normalized */
function cic_ev_key( $e ) {
	$n = fn( $s ) => strtolower( trim( preg_replace( '/\s+/', ' ', (string) $s ) ) );
	return md5( $n( $e['title'] ?? '' ) . '|' . $n( $e['location'] ?? '' ) );
}

/* RRULE → last date (UNTIL or COUNT) and a readable pattern */
function cic_ev_rrule( $e ) {
	if ( empty( $e['rrule'] ) ) {
return null;
	}
	$r = [];
	foreach ( explode( ';', $e['rrule'] ) as $kv ) {
$x = explode( '=', $kv, 2 );
if ( count( $x ) === 2 ) {
$r[ strtoupper( $x[0] ) ] = $x[1];
	}
}
	$freq = strtoupper( $r['FREQ'] ?? '' );
$int      = max( 1, (int) ( $r['INTERVAL'] ?? 1 ) );
	$step = [
		'DAILY'  => DAY_IN_SECONDS,
		'WEEKLY' => WEEK_IN_SECONDS,
	][ $freq ] ?? 0;
	$last = 0;
	if ( ! empty( $r['UNTIL'] ) ) {
[ $last ] = cic_ev_parse_dt( $r['UNTIL'], '' );
	} elseif ( ! empty( $r['COUNT'] ) && $step ) {
$last = $e['start'] + ( (int) $r['COUNT'] - 1 ) * $int * $step;
	} elseif ( ! empty( $r['COUNT'] ) && $freq === 'MONTHLY' ) {
$last = strtotime( '+' . ( ( (int) $r['COUNT'] - 1 ) * $int ) . ' months', $e['start'] );
	}
	$pat = [
		'DAILY'   => 'Daily',
		'WEEKLY'  => $int === 2 ? 'Every other week' : 'Weekly',
		'MONTHLY' => 'Monthly',
	][ $freq ] ?? '';
	return [
		'last'    => $last,
		'pattern' => $pat,
		'step'    => $step * $int,
	];
}

/* Collapse a recurring series (RRULE, shared UID, or the same title + location) into one item with a date range. */
function cic_ev_group( $list ) {
	$now    = current_time( 'timestamp', true ) - 2 * HOUR_IN_SECONDS;
	$tz     = cic_ev_tz();
	$groups = [];
	foreach ( $list as $e ) {
		$uid            = preg_replace( '/[-_@].*$/', '', (string) $e['uid'] );
		$k              = cic_ev_key( $e );
		$groups[ $k ][] = $e;
	}
	$out = [];
	foreach ( $groups as $occ ) {
		usort( $occ, fn( $a, $b ) => $a['start'] <=> $b['start'] );
		// drop exact duplicates (same start)
		$seen   = [];
$occ            = array_values(
	array_filter(
		$occ,
		function ( $e ) use ( &$seen ) {
		if ( isset( $seen[ $e['start'] ] ) ) {
		return false;
				} return $seen[ $e['start'] ] = true;
		}
	)
);
		$future = array_values( array_filter( $occ, fn( $e ) => ( $e['end'] ?: $e['start'] ) >= $now ) );
		$rr     = cic_ev_rrule( $occ[0] );
		if ( $rr && count( $occ ) === 1 ) {
			// Single VEVENT with RRULE: advance to the next occurrence
			$e = $occ[0];
$dur           = $e['end'] ? $e['end'] - $e['start'] : 0;
			if ( $rr['step'] ) {
while ( ( $e['start'] + $dur ) < $now && ( ! $rr['last'] || $e['start'] + $rr['step'] <= $rr['last'] + DAY_IN_SECONDS ) ) {
$e['start'] += $rr['step'];
if ( $e['end'] ) {
$e['end'] += $rr['step'];
			}
}
			}
			if ( ( $e['end'] ?: $e['start'] ) < $now && ( ! $rr['last'] || $rr['last'] < $now ) ) {
continue;
			}
			$e['series'] = [
				'first'   => $occ[0]['start'],
				'last'    => $rr['last'],
				'pattern' => $rr['pattern'],
				'count'   => 0,
			];
			$out[]       = $e;
continue;
		}
		if ( ! $future ) {
continue;
		}
		$e = $future[0];
		if ( count( $occ ) > 1 ) {
			$days        = array_unique( array_map( fn( $x ) => wp_date( 'l', $x['start'], $tz ), $occ ) );
			$times       = array_unique( array_map( fn( $x ) => $x['allday'] ? 'all' : wp_date( 'Hi', $x['start'], $tz ), $occ ) );
			$e['series'] = [
				'first'    => $occ[0]['start'],
				'last'     => end( $occ )['start'],
				'pattern'  => count( $days ) === 1 ? reset( $days ) . 's' : '',
				'count'    => count( $occ ),
				'sametime' => count( $times ) === 1,
			];
		}
		$out[] = $e;
	}
	usort( $out, fn( $a, $b ) => $a['start'] <=> $b['start'] );
	return $out;
}

function cic_ev_upcoming( $n ) {
	$all = cic_ev_fetch();
	if ( is_wp_error( $all ) ) {
return $all;
	}
	if ( ! empty( cic_ev_opts()['group'] ) ) {
$up = cic_ev_group( $all );
	} else {
		$now = current_time( 'timestamp', true ) - 2 * HOUR_IN_SECONDS;
		$up  = array_values( array_filter( $all, fn( $e ) => ( $e['end'] ?: $e['start'] ) >= $now ) );
	}
	return $n ? array_slice( $up, 0, $n ) : $up;
}

/* "Oct 28 – Dec 9" (or "Oct 28, 2026 – Jan 13, 2027" across years) */
function cic_ev_range( $s ) {
	$tz = cic_ev_tz();
$a      = $s['first'];
$b      = $s['last'];
	if ( ! $b ) {
return 'From ' . wp_date( 'M j', $a, $tz );
	}
	if ( wp_date( 'Y', $a, $tz ) !== wp_date( 'Y', $b, $tz ) ) {
return wp_date( 'M j, Y', $a, $tz ) . ' – ' . wp_date( 'M j, Y', $b, $tz );
	}
	return wp_date( 'M j', $a, $tz ) . ' – ' . wp_date( 'M j', $b, $tz );
}
function cic_ev_time( $e ) {
	$tz = cic_ev_tz();
	if ( $e['allday'] ) {
return 'All day';
	}
	$t = wp_date( 'g:i a', $e['start'], $tz );
	if ( $e['end'] && $e['end'] > $e['start'] && $e['end'] - $e['start'] < DAY_IN_SECONDS ) {
$t .= '–' . wp_date( 'g:i a', $e['end'], $tz );
	}
	return str_replace( ':00', '', $t );
}

/* Featured photo: feed image → og:image on the event's page (cached 1 day) → none (navy date panel). */
/*
 * Featured photo, in order: manual override → image in the feed → photo on the event's
 * calendars.illinois.edu page (cached 1 day) → default photo → none.
 * Returns [ url, source ] where source is override|feed|page|default|none|unchecked.
 */
function cic_ev_photo( $e, $fetch = true ) {
	$ov = (array) get_option( 'cic_ev_photos', [] );
	$k  = cic_ev_key( $e );
	if ( ! empty( $ov[ $k ] ) && ( $u = wp_get_attachment_image_url( (int) $ov[ $k ], 'large' ) ) ) {
return [ $u, 'override' ];
	}
	if ( ! empty( $e['img'] ) && cic_ev_img_ok( $e['img'] ) ) {
return [ $e['img'], 'feed' ];
	}
	$page = cic_ev_image( $e, $fetch );
	if ( $page === null ) {
return [ '', 'unchecked' ];
	}
	if ( $page ) {
return [ $page, 'page' ];
	}
	$def = (int) ( cic_ev_opts()['default_img'] ?? 0 );
	if ( $def && ( $u = wp_get_attachment_image_url( $def, 'large' ) ) ) {
return [ $u, 'default' ];
	}
	return [ '', 'none' ];
}

/** An image address from a feed or a page is used only as a plain https:// link (never javascript:, data: or http). */
function cic_ev_img_ok( $u ) {
return (bool) preg_match( '#^https://[^\s"\'<>]+$#i', (string) $u ); }

/* Photo from the event's page. Returns null when not cached and $fetch is false. */
function cic_ev_image( $e, $fetch = true ) {
	if ( empty( $e['url'] ) || ! preg_match( '#^https?://#i', $e['url'] ) ) {
return '';
	}
	$k = 'cic_evimg_' . md5( $e['url'] );
	$c = get_transient( $k );
	if ( $c !== false ) {
return $c;
	}
	if ( ! $fetch ) {
return null;
	}
	$img = '';
	$r   = cic_ev_get( $e['url'] );
	if ( ! is_wp_error( $r ) && wp_remote_retrieve_response_code( $r ) === 200 ) {
		$h = substr( wp_remote_retrieve_body( $r ), 0, 200000 );
		if ( preg_match( '#<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)#i', $h, $m ) || preg_match( '#<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image#i', $h, $m ) ) {
$img = html_entity_decode( $m[1] );
		} elseif ( preg_match( '#<img[^>]+src=["\']([^"\']+)["\'][^>]*class=["\'][^"\']*(?:event|photo|image)#i', $h, $m ) ) {
$img = html_entity_decode( $m[1] );
		}
		if ( $img && strpos( $img, '//' ) === 0 ) {
$img = 'https:' . $img;
		} elseif ( $img && strpos( $img, '/' ) === 0 ) {
$img = 'https://calendars.illinois.edu' . $img;
		}
		if ( $img && preg_match( '#(logo|placeholder|default)[^/]*\.(png|svg)#i', $img ) ) {
$img = ''; // skip site logos
		}
		if ( $img && ! cic_ev_img_ok( $img ) ) {
$img = '';
		}
	}
	set_transient( $k, $img, DAY_IN_SECONDS );
	return $img;
}


add_action(
	'cic_ev_refresh',
	function () {
	cic_ev_fetch( true );
	}
);

/* =====================================================================
 * Careers & Industry additions: event type → page mapping, per-event overrides, site data, settings.
 * ===================================================================== */

/** Site pages an event can land on (key => label). */
function cic_ev_pages() {
	return [
		'workshops'   => 'Workshops',
		'speakers'    => 'Guest Speakers',
		'exhibitions' => 'Exhibitions',
		'reviews'     => 'Portfolio Reviews',
		'field-trips' => 'Field Trips',
	];
}

/** Default calendar event type → page. Editable on the settings screen. */
const CIC_EV_MAP_DEFAULTS = [
	'Conference/Workshop' => 'workshops',
	'Lectures'            => 'speakers',
	'Exhibition'          => 'exhibitions',
	'Meeting'             => 'reviews',
	'Informational'       => 'field-trips',
];

function cic_ev_map() {
	$m = get_option( 'cic_ev_map', null );
	return is_array( $m ) ? $m : CIC_EV_MAP_DEFAULTS;
}

/** The calendar's event type: the first CATEGORIES value (as the old theme read it). */
function cic_ev_type( $e ) {
	return trim( explode( ',', (string) ( $e['cats'] ?? '' ) )[0] );
}

/**
 * Page for an event: manual override wins ('calendar' = full calendar only, 'hide' = not on the site),
 * otherwise the type mapping, otherwise full calendar only.
 */
function cic_ev_page_for( $e ) {
	$ov   = (array) get_option( 'cic_ev_over', [] );
	$k    = cic_ev_key( $e );
	$page = 'calendar';
	if ( ! empty( $ov[ $k ]['page'] ) ) {
		$page = $ov[ $k ]['page'];
	} else {
		$type = strtolower( cic_ev_type( $e ) );
		foreach ( cic_ev_map() as $t => $p ) {
			if ( strtolower( $t ) === $type && $p ) {
				$page = $p;
				break;
			}
		}
	}
	// Only a site page an event can land on, the full calendar or hidden: the Expo (or any page since removed) is not a destination.
	return ( 'hide' === $page || 'calendar' === $page || isset( cic_ev_pages()[ $page ] ) ) ? $page : 'calendar';
}

/** Audience: S (students), P (partners) or SP (both). Default both. */
function cic_ev_aud_for( $e ) {
	$ov = (array) get_option( 'cic_ev_over', [] );
	$a  = $ov[ cic_ev_key( $e ) ]['aud'] ?? '';
	return in_array( $a, [ 'S', 'P', 'SP' ], true ) ? $a : 'SP';
}

/**
 * Upcoming events shaped for the theme (cached with the feed). Hidden events are dropped.
 * Each: id, date (Y-m-d local), ts, time, t, loc, desc, aud, page, type, url, img, series.
 */
function cic_events_for_site() {
	// Built once and kept for 10 minutes (or until the feed, an event override, a photo or the type map changes),
	// not on every page view; the filter runs after, since sign-up details depend on who is looking.
	$out = get_transient( 'cic_ev_site' );
	if ( ! is_array( $out ) ) {
		$out = cic_events_for_site_build();
		if ( $out !== null ) {
set_transient( 'cic_ev_site', $out, 10 * MINUTE_IN_SECONDS );
		}
	}
	return apply_filters( 'cic_events_for_site', (array) $out );
}

function cic_ev_site_bust() {
delete_transient( 'cic_ev_site' ); }
foreach ( [ 'added_option', 'updated_option', 'deleted_option' ] as $hook ) {
	add_action(
		$hook,
		function ( $name ) {
		if ( in_array( $name, [ 'cic_ev_over', 'cic_ev_photos', 'cic_ev_map', 'cic_events', 'cic_ev_stale' ], true ) ) {
		cic_ev_site_bust();
		}
		}
	);
}
// WordPress 6.8 renamed the hook that fires after a transient is saved (setted_transient is deprecated there).
add_action(
	version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) ? 'set_transient' : 'setted_transient',
	function ( $name ) {
		if ( strpos( (string) $name, 'cic_evimg_' ) === 0 ) {
			cic_ev_site_bust();
		}
	}
);

/** The events list before the cic_events_for_site filter. null when the feed can't be read (so nothing is cached). */
function cic_events_for_site_build() {
	$up = cic_ev_upcoming( 0 );
	if ( is_wp_error( $up ) ) {
return null;
	}
	$tz  = cic_ev_tz();
	$out = [];
	$rev = function_exists( 'cic_rev_upcoming_rows' ) ? cic_rev_upcoming_rows() : []; // the Reviews page's events link to their Review Event page
	foreach ( $up as $e ) {
		$page = cic_ev_page_for( $e );
		if ( $page === 'hide' ) {
continue;
		}
		$time    = cic_ev_time( $e );
		$rev_row = $page === 'reviews' ? cic_rev_pick( $e, $rev, $tz ) : null;
		if ( ! empty( $e['series'] ) ) {
			$s    = $e['series'];
			$bits = array_filter( [ $s['pattern'] ?? '', ( ! isset( $s['sametime'] ) || $s['sametime'] ) ? $time : '' ] );
			$time = implode( ' · ', $bits ) ?: $time;
		}
		$out[] = [
			'id'     => cic_ev_key( $e ),
			'date'   => wp_date( 'Y-m-d', $e['start'], $tz ),
			'ts'     => (int) $e['start'],
			'time'   => $time,
			't'      => $e['title'],
			'loc'    => $e['location'],
			'desc'   => wp_trim_words( wp_strip_all_tags( $e['desc'] ), 40, '…' ),
			'aud'    => cic_ev_aud_for( $e ),
			'page'   => $page === 'calendar' ? '' : $page,
			'type'   => cic_ev_type( $e ),
			'url'    => $e['url'],
			'img'    => cic_ev_photo( $e, false )[0],
			'series' => ! empty( $e['series'] ),
			'rev'    => $rev_row ? cic_rev_url( $rev_row ) : '', // by UID and date (ADR 0001): a retitled event keeps its link
			'signup' => $page !== 'reviews' && function_exists( 'cic_signup_enabled' ) ? cic_signup_enabled( cic_ev_key( $e ) ) : false, // a Review Event is booked on its own page, never through the generic sign-up
		];
	}
	return $out;
}

/** Public calendar link for "Full calendar" buttons. */
function cic_ev_calendar_url() {
	return cic_ev_ids()['list'];
}

add_action(
	'rest_api_init',
	function () {
	register_rest_route(
		'ci/v1',
		'/events',
		[
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function () {
				$res = new WP_REST_Response( cic_events_for_site() );
				$res->header( 'Cache-Control', 'public, max-age=300' );
				return $res;
			},
		]
	);
	}
);

/* ---------- Settings › Careers & Industry › Events Calendar ---------- */
add_action(
	'admin_init',
	function () {
	register_setting(
		'cic_events',
		'cic_events',
		[
			'type'              => 'array',
			'default'           => CIC_EV_DEFAULTS,
			'sanitize_callback' => function ( $v ) {
			$v   = (array) $v;
		$raw     = trim( wp_unslash( $v['calendar'] ?? '' ) );
			$cal = preg_match( '#^(https?|webcal)://#i', $raw ) ? esc_url_raw( $raw, [ 'http', 'https', 'webcal' ] ) : preg_replace( '/[^0-9]/', '', $raw );
			$tzv = sanitize_text_field( $v['tz'] ?? '' );
		if ( ! in_array( $tzv, timezone_identifiers_list(), true ) ) {
		$tzv = 'America/Chicago';
					}
			$out = [
				'calendar'    => $cal ?: CIC_EV_DEFAULTS['calendar'],
				'cache'       => min( 1440, max( 5, (int) ( $v['cache'] ?? 30 ) ) ),
				'tz'          => $tzv,
				'group'       => empty( $v['group'] ) ? 0 : 1,
				'default_img' => absint( $v['default_img'] ?? 0 ),
			];
			delete_option( 'cic_ev_stale' );
		delete_option( 'cic_ev_log' );
			global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cic\\_ev\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cic\\_ev\\_%'" );
			cic_bust_site_data();
			return $out;
		},
		]
	);
	register_setting(
		'cic_events',
		'cic_ev_photos',
		[
			'type'              => 'array',
			'default'           => [],
			'sanitize_callback' => function ( $v ) {
			$out = [];
			foreach ( (array) $v as $k => $id ) {
		if ( preg_match( '/^[a-f0-9]{32}$/', $k ) && absint( $id ) ) {
			$out[ $k ] = absint( $id );
					}
			}
			return $out;
		},
		]
	);
	register_setting(
		'cic_events',
		'cic_ev_over',
		[
			'type'              => 'array',
			'default'           => [],
			'sanitize_callback' => function ( $v ) {
			$pages = array_merge( array_keys( cic_ev_pages() ), [ 'calendar', 'hide' ] );
			$out   = [];
			foreach ( (array) $v as $k => $row ) {
				if ( ! preg_match( '/^[a-f0-9]{32}$/', $k ) ) {
		continue;
				}
				$p   = in_array( $row['page'] ?? '', $pages, true ) ? $row['page'] : '';
				$a   = in_array( $row['aud'] ?? '', [ 'S', 'P', 'SP' ], true ) ? $row['aud'] : '';
				$cap = max( 0, min( 10000, (int) ( $row['cap'] ?? 0 ) ) );
				$su  = ( $row['signup'] ?? '' ) === 'off' ? 'off' : '';
				if ( $p || $a || $cap || $su ) {
		$out[ $k ] = [
			'page'   => $p,
			'aud'    => $a,
			'cap'    => $cap,
			'signup' => $su,
		];
				}
			}
			cic_bust_site_data();
			return $out;
		},
		]
	);
	register_setting(
		'cic_events',
		'cic_ev_map',
		[
			'type'              => 'array',
			'default'           => CIC_EV_MAP_DEFAULTS,
			'sanitize_callback' => function ( $v ) {
			$out   = [];
			$v     = (array) $v;
			$types = (array) ( $v['type'] ?? [] );
		$pages     = (array) ( $v['page'] ?? [] );
			foreach ( $types as $i => $t ) {
				$t = sanitize_text_field( $t );
		$p         = sanitize_key( $pages[ $i ] ?? '' );
				if ( $t !== '' && isset( cic_ev_pages()[ $p ] ) ) {
		$out[ $t ] = $p;
				}
			}
			cic_bust_site_data();
			return $out;
		},
		]
	);
	}
);


add_action(
	'admin_init',
	function () {
		if ( isset( $_POST['cic_ev_refresh'] ) && current_user_can( 'manage_options' ) && check_admin_referer( 'cic_ev_refresh' ) ) {
			$t = cic_ev_fetch( true );
			cic_bust_site_data();
			cic_flash( ! is_wp_error( $t ), is_wp_error( $t ) ? $t->get_error_message() : 'Calendar refreshed: ' . count( $t ) . ' events loaded.' );
			cic_flash_back();
		}
	}
);
function cic_ev_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
return;
	}
	$o   = cic_ev_opts();
$ids     = cic_ev_ids( $o );
$all     = cic_ev_fetch();
$up      = is_wp_error( $all ) ? $all : cic_ev_upcoming( 0 );
	$map = cic_ev_map();
$pages   = cic_ev_pages();
	?>
	<div class="wrap cic-admin"><h1>Events Calendar</h1>
	<p>Events come from an Illinois calendar on calendars.illinois.edu. Every event shows on the full calendar; its event type also places it on one events page, which you can change for any event below.</p>
	<form method="post" action="options.php"><?php settings_fields( 'cic_events' ); ?>
	<table class="form-table" role="presentation">
		<tr><th scope="row"><label for="cic-cal">Calendar</label></th><td>
			<input id="cic-cal" class="regular-text code" name="cic_events[calendar]" value="<?php echo esc_attr( $o['calendar'] ); ?>" style="width:100%;max-width:560px">
			<p class="description">Paste the calendar's link (e.g. <code>https://calendars.illinois.edu/list/8214</code>), just its number (<code>8214</code>), or its iCal link (e.g. <code>https://calendars.illinois.edu/icalGmail/8214.ics?hourOffset=0&amp;timeZone=America%2FChicago</code>). If an iCal link fails, the site also tries the calendar's other feeds automatically.</p></td></tr>
		<tr><th scope="row"><label for="cic-evtz">Time zone</label></th><td>
			<select id="cic-evtz" name="cic_events[tz]"><?php foreach ( [
	'America/Chicago'     => 'Central (Urbana-Champaign)',
	'America/New_York'    => 'Eastern',
	'America/Denver'      => 'Mountain',
	'America/Los_Angeles' => 'Pacific',
	'UTC'                 => 'UTC',
] as $tzk => $tzl ) :
?><option value="<?php echo esc_attr( $tzk ); ?>"<?php selected( $o['tz'], $tzk ); ?>><?php echo esc_html( $tzl ); ?></option><?php endforeach; ?></select>
			<p class="description">Times are shown in this zone. Your site's own zone is <code><?php echo esc_html( wp_timezone_string() ); ?></code>.</p></td></tr>
		<tr><th scope="row">Recurring events</th><td><label><input type="checkbox" name="cic_events[group]" value="1"<?php checked( ! empty( $o['group'] ) ); ?>> Show a recurring series once, with its date range</label></td></tr>
		<?php $def = (int) ( $o['default_img'] ?? 0 );
$defu              = $def ? wp_get_attachment_image_url( $def, 'medium' ) : ''; ?>
		<tr><th scope="row">Default photo</th><td>
			<div class="cic-ph" data-cic-photo>
				<input type="hidden" name="cic_events[default_img]" value="<?php echo $def ? (int) $def : ''; ?>">
				<img src="<?php echo esc_url( $defu ); ?>" alt=""<?php echo $defu ? '' : ' hidden'; ?>>
				<button class="button" data-cic-pick>Choose photo</button>
				<button class="button-link button-link-delete" data-cic-clear<?php echo $def ? '' : ' hidden'; ?>>Remove</button>
			</div>
			<p class="description">Used when an event has no photo of its own. Leave empty to show the navy date panel.</p></td></tr>
		<tr><th scope="row"><label for="cic-evc">Refresh every</label></th><td><input id="cic-evc" type="number" min="5" max="1440" name="cic_events[cache]" value="<?php echo (int) $o['cache']; ?>" style="width:80px"> minutes <p class="description">A background task fetches the new copy, so visitors don’t wait on it.</p></td></tr>
		<tr><th scope="row">Feed being read</th><td><code style="word-break:break-all"><?php echo esc_html( ( get_option( 'cic_ev_log' )['used'] ?? '' ) ?: $ids['ics'] ); ?></code><br>
			<?php echo is_wp_error( $up ) ? cic_status_line( false, $up->get_error_message() ) : cic_status_line( true, count( $up ) . ' upcoming events' ); ?></td></tr>
		<?php $lg = get_option( 'cic_ev_log' ); if ( $lg ) : ?>
		<tr><th scope="row">Last check</th><td><p class="description" style="margin-top:0"><?php echo esc_html( wp_date( 'M j, g:i a', $lg['time'] ) ); ?></p>
			<ul style="margin:6px 0 0"><?php foreach ( $lg['log'] as $row ) : ?>
				<li><code style="word-break:break-all"><?php echo esc_html( $row[0] ); ?></code> — <?php echo esc_html( $row[1] ); ?><?php echo $row[0] === $lg['used'] ? ' <strong>(in use)</strong>' : ''; ?></li>
			<?php endforeach; ?></ul></td></tr>
		<?php endif; ?>
	</table>

	<h2 style="margin-top:28px">Event type → page</h2>
	<p>The calendar's event type decides which page an event appears on. Types not listed here appear only on the full calendar. Change any single event in the table further down.</p>
	<table class="widefat striped" style="max-width:640px" id="cic-map">
		<thead><tr><th>Calendar event type (exact name)</th><th>Page</th></tr></thead><tbody>
		<?php
		$rows = $map + [ '' => '' ]; // one empty row for adding a type
		foreach ( $rows as $t => $p ) : ?>
			<tr><td><input class="regular-text" name="cic_ev_map[type][]" value="<?php echo esc_attr( $t ); ?>" placeholder="Add a type…"></td>
			<td><select name="cic_ev_map[page][]"><option value="">—</option><?php foreach ( $pages as $pk => $pl ) {
echo '<option value="' . esc_attr( $pk ) . '"' . selected( $p, $pk, false ) . '>' . esc_html( $pl ) . '</option>';} ?></select></td></tr>
		<?php endforeach; ?>
		</tbody></table>

	<?php if ( ! is_wp_error( $up ) && $up ) :
		$ph = (array) get_option( 'cic_ev_photos', [] );
$ov         = (array) get_option( 'cic_ev_over', [] );
$budget     = 8;
$rws        = [];
$counts     = [];
		foreach ( $up as $ev ) {
			$cached = cic_ev_image( $ev, false ) !== null || ! empty( $ev['img'] ) || empty( $ev['url'] );
			$allow  = ! $cached && $budget > 0;
if ( $allow ) {
$budget--;
			}
			[ $u, $src ]    = cic_ev_photo( $ev, $allow );
			$counts[ $src ] = ( $counts[ $src ] ?? 0 ) + 1;
			$rws[]          = [ $ev, $u, $src ];
		}
		$label = [
			'override'  => 'Your photo',
			'feed'      => 'From calendar feed',
			'page'      => 'From event page',
			'default'   => 'Default photo',
			'none'      => 'No photo',
			'unchecked' => 'Not checked yet',
		];
		$auds  = [
			''   => 'Students & partners',
			'S'  => 'Students',
			'P'  => 'Partners',
			'SP' => 'Students & partners',
		];
	?>
	<h2 style="margin-top:32px">Upcoming events</h2>
	<p><?php
		$sum = [];
foreach ( $label as $k => $l ) {
if ( ! empty( $counts[ $k ] ) ) {
$sum[] = $counts[ $k ] . ' ' . strtolower( $l );
		}
}
		echo esc_html( count( $up ) . ' upcoming events. Photos: ' . implode( ', ', $sum ) . '.' );
	?> Choices here apply to every date of a recurring series.<?php if ( ! empty( $counts['unchecked'] ) ) {
echo ' Reload this page to check the rest of the photos.';
	} ?></p>
	<p class="cic-ev-filter">
		<label class="screen-reader-text" for="cic-ev-q">Find an event</label><input type="search" id="cic-ev-q" placeholder="Find an event…">
		<label for="cic-ev-m" class="screen-reader-text">Month</label><select id="cic-ev-m"><option value="">Every month</option><?php
		foreach ( array_unique( array_map( fn( $r ) => wp_date( 'Y-m', $r[0]['start'], cic_ev_tz() ), $rws ) ) as $m ) {
			echo '<option value="' . esc_attr( $m ) . '">' . esc_html( wp_date( 'F Y', strtotime( $m . '-15' ) ) ) . '</option>';
		}
		?></select>
		<label><input type="checkbox" id="cic-ev-c"> Only events I’ve changed</label>
		<span class="description" id="cic-ev-n"></span>
	</p>
	<script>
	/* Narrow the list without leaving the page: hidden rows still save with the form. */
	(function () {
		var q = document.getElementById('cic-ev-q'), m = document.getElementById('cic-ev-m'), c = document.getElementById('cic-ev-c'), n = document.getElementById('cic-ev-n');
		function run() {
			var v = q.value.trim().toLowerCase(), shown = 0, rows = document.querySelectorAll('.cic-ev-row');
			rows.forEach(function (r) { var on = (!v || r.dataset.q.indexOf(v) > -1) && (!m.value || r.dataset.month === m.value) && (!c.checked || r.dataset.changed === '1'); r.hidden = !on; if (on) shown++; });
			n.textContent = shown === rows.length ? '' : shown + ' of ' + rows.length + ' shown';
		}
		[q, m, c].forEach(function (x) { x.addEventListener('input', run); x.addEventListener('change', run); });
	})();
	</script>
	<table class="widefat striped cic-photos">
		<thead><tr><th style="width:110px">Date</th><th>Event</th><th style="width:150px">Calendar type</th><th style="width:200px">Page</th><th style="width:170px">Audience</th><th style="width:150px">Sign-up</th><th style="width:260px">Photo</th></tr></thead>
		<tbody>
		<?php foreach ( $rws as [ $ev, $u, $src ] ) :
			$k    = cic_ev_key( $ev );
$has              = ! empty( $ph[ $k ] );
$cur              = $ov[ $k ]['page'] ?? '';
$aud              = $ov[ $k ]['aud'] ?? '';
			$auto = '';
$type             = strtolower( cic_ev_type( $ev ) );
			foreach ( $map as $t => $p ) {
if ( strtolower( $t ) === $type ) {
$auto = $p;
			}
			}
			$auto_l = $auto && isset( $pages[ $auto ] ) ? $pages[ $auto ] : 'Full calendar only';
			$chg    = ! empty( array_filter( (array) ( $ov[ $k ] ?? [] ) ) ); ?>
			<tr class="cic-ev-row" data-month="<?php echo esc_attr( wp_date( 'Y-m', $ev['start'], cic_ev_tz() ) ); ?>" data-changed="<?php echo $chg ? '1' : '0'; ?>" data-q="<?php echo esc_attr( strtolower( $ev['title'] . ' ' . $ev['location'] . ' ' . $type ) ); ?>">
				<td><?php echo esc_html( wp_date( 'D, M j', $ev['start'], cic_ev_tz() ) ); ?><?php if ( ! empty( $ev['series'] ) ) {
echo '<br><span class="description">Recurring</span>';} ?></td>
				<td><strong><?php echo esc_html( $ev['title'] ); ?></strong><?php if ( $ev['location'] ) {
echo '<br><span class="description">' . esc_html( $ev['location'] ) . '</span>';} ?><?php if ( $ev['url'] ) {
echo '<br><a href="' . esc_url( $ev['url'] ) . '" target="_blank" rel="noopener">View on calendar ↗</a>';} ?></td>
				<td><?php echo esc_html( cic_ev_type( $ev ) ?: '—' ); ?></td>
				<td><select name="cic_ev_over[<?php echo esc_attr( $k ); ?>][page]">
					<option value="">Automatic (<?php echo esc_html( $auto_l ); ?>)</option>
					<?php foreach ( $pages as $pk => $pl ) {
echo '<option value="' . esc_attr( $pk ) . '"' . selected( $cur, $pk, false ) . '>' . esc_html( $pl ) . '</option>';} ?>
					<option value="calendar"<?php selected( $cur, 'calendar' ); ?>>Full calendar only</option>
					<option value="hide"<?php selected( $cur, 'hide' ); ?>>Hide from site</option>
				</select></td>
				<td><select name="cic_ev_over[<?php echo esc_attr( $k ); ?>][aud]"><?php foreach ( [
	''  => 'Students & partners',
	'S' => 'Students',
	'P' => 'Partners',
] as $ak => $al ) {
echo '<option value="' . esc_attr( $ak ) . '"' . selected( $aud, $ak, false ) . '>' . esc_html( $al ) . '</option>';} ?></select></td>
				<td><?php $cap = (int) ( $ov[ $k ]['cap'] ?? 0 );
$suoff                         = ( $ov[ $k ]['signup'] ?? '' ) === 'off'; ?>
					<label><input type="checkbox" name="cic_ev_over[<?php echo esc_attr( $k ); ?>][signup]" value="off"<?php checked( $suoff ); ?>> Off</label><br>
					<label>Limit <input type="number" min="0" max="10000" name="cic_ev_over[<?php echo esc_attr( $k ); ?>][cap]" value="<?php echo $cap ? (int) $cap : ''; ?>" placeholder="None" style="width:70px"></label></td>
				<td><div class="cic-ph" data-cic-photo>
					<input type="hidden" name="cic_ev_photos[<?php echo esc_attr( $k ); ?>]" value="<?php echo $has ? (int) $ph[ $k ] : ''; ?>">
					<?php if ( $u ) :
?><img src="<?php echo esc_url( $u ); ?>" alt="" data-fallback="<?php echo esc_url( $has ? '' : $u ); ?>"><?php else :
?><img src="" alt="" hidden data-fallback=""><span class="cic-ph__none" aria-hidden="true">Date panel</span><?php endif; ?>
					<span class="cic-src cic-src--<?php echo esc_attr( $src ); ?>"><?php echo esc_html( $label[ $src ] ); ?></span>
					<button class="button" data-cic-pick><?php echo $has ? 'Change' : 'Choose'; ?></button>
					<button class="button-link button-link-delete" data-cic-clear<?php echo $has ? '' : ' hidden'; ?>>Remove</button>
				</div></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
		// keep choices for events not currently listed
		$listed = array_map( fn( $r ) => cic_ev_key( $r[0] ), $rws );
		foreach ( $ph as $k => $id ) {
if ( ! in_array( $k, $listed, true ) ) {
echo '<input type="hidden" name="cic_ev_photos[' . esc_attr( $k ) . ']" value="' . (int) $id . '">';
		}
		}
		foreach ( $ov as $k => $row ) {
if ( ! in_array( $k, $listed, true ) ) {
echo '<input type="hidden" name="cic_ev_over[' . esc_attr( $k ) . '][page]" value="' . esc_attr( $row['page'] ?? '' ) . '"><input type="hidden" name="cic_ev_over[' . esc_attr( $k ) . '][aud]" value="' . esc_attr( $row['aud'] ?? '' ) . '"><input type="hidden" name="cic_ev_over[' . esc_attr( $k ) . '][cap]" value="' . (int) ( $row['cap'] ?? 0 ) . '"><input type="hidden" name="cic_ev_over[' . esc_attr( $k ) . '][signup]" value="' . esc_attr( $row['signup'] ?? '' ) . '">';
		}
		}
	endif; ?>
	<?php submit_button( 'Save settings' ); ?></form>
	<form method="post"><?php wp_nonce_field( 'cic_ev_refresh' ); ?><input type="hidden" name="cic_ev_refresh" value="1"><?php submit_button( 'Refresh calendar now', 'secondary', 'submit', false ); ?></form></div>
	<?php
}
