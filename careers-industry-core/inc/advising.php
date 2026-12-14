<?php
/**
 * Career Advising scheduler.
 * Reads a published Outlook calendar (ICS, busy times only), shows open slots for the next 14 days,
 * holds a student's request as pending, emails the adviser Confirm / Decline links, and sends calendar
 * invites once confirmed. No Microsoft login is stored. Settings › Careers & Industry › Advising.
 *
 * The same scheduler books two kinds of request from the same hours (each has a ci_type): career advising, for
 * students, on the Career Advising page; and meetings, for signed-in employer partners, community partners and
 * alumni, on the Start an Inquiry page. Who may book which is cic_adv_can_book().
 */
if ( ! defined( 'ABSPATH' ) ) {
exit;
}

const CIC_ADV_DEFAULTS = [
	'feed'       => '', // the adviser's published Outlook calendar (Advising › Hours and booking)
	'cache'      => 10,
	'block'      => [ 'BUSY', 'OOF', 'TENTATIVE' ],
	'hours'      => [
		1 => '09:00-12:00, 13:00-16:00',
		2 => '09:00-12:00, 13:00-16:00',
		3 => '09:00-12:00, 13:00-16:00',
		4 => '09:00-12:00, 13:00-16:00',
		5 => '09:00-12:00',
		6 => '',
		7 => '',
	],
	'blocked'    => '',
	'length'     => 30,
	'step'       => 30,
	'buffer'     => 0,
	'lead'       => 24,
	'window'     => 14,
	'daily'      => 0,
	'expiry'     => 48,
	'release'    => 2,
	'in_person'  => 1,
	'room'       => 'Art & Design Building',
	'virtual'    => 1,
	'vlink'      => '',
	'notify'     => '',
	'from_name'  => 'Careers & Industry',
	'from_email' => '',
	'adviser'    => '',
	'backup'     => '', // a Bookings page to offer when the calendar can't be read
	'illinois'   => 1,
	'topics'     => "Resume\nPortfolio\nInternship credit\nJob or internship search\nOffers and negotiation\nOther",
	'mtopics'    => "Recruiting and hiring\nSponsored studio project\nCareer fair\nPartnership or sponsorship\nMentoring and alumni involvement\nOther",
	'retention'  => 365,
	'tz'         => 'America/Chicago',
];

/*
 * Before 1.19.0 the defaults held the first adviser's calendar, Bookings page and name. A site that never saved
 * those settings was using them, so they're written into its settings once, before the defaults went blank.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'cic_adv_v' ) === '2' ) {
			return;
		}
		$o = get_option( 'cic_adv', [] );
		if ( get_option( 'cic_seeded' ) ) { // a site that was set up before 1.19.0 (activation marks new ones as done)
			$o   = is_array( $o ) ? $o : [];
			$old = [
				'feed'    => 'https://outlook.office365.com/owa/calendar/45091681ffd74b07aa7d33ba985a43e4@illinois.edu/8caaa2f611a245ce8d0b9be7d5b8221515312832283081024741/calendar.ics',
				'backup'  => 'https://bookings.cloud.microsoft/bookwithme/user/45091681ffd74b07aa7d33ba985a43e4@illinois.edu/meetingtype/ciLg16Q8zkOLebFSAG3MDA2?anonymous&ismsaljsauthenabled',
				'adviser' => 'Joey Hartz',
			];
			foreach ( $old as $k => $v ) {
				if ( ! array_key_exists( $k, $o ) ) {
					$o[ $k ] = $v;
				}
			}
			update_option( 'cic_adv', $o );
		}
		update_option( 'cic_adv_v', '2', true );
	},
	5
);

function cic_adv_opts() {
	$o = wp_parse_args( (array) get_option( 'cic_adv', [] ), CIC_ADV_DEFAULTS );
	if ( ! $o['notify'] ) {
$o['notify'] = get_option( 'admin_email' );
	}
	return $o;
}
function cic_adv_tz() {
return cic_tz( cic_adv_opts()['tz'] ); }

/** The account kinds that book meetings instead of career advising. */
const CIC_MEETING_KINDS = [ 'employer', 'community', 'alumni' ];

/**
 * Whether someone may book a type of request: 'advising' (students, and anyone signed out; not faculty, employer
 * partners, community partners or alumni) or 'meeting' (signed-in employer partners, community partners and alumni only).
 * Administrators may book both. $uid defaults to whoever is signed in (0 = signed out).
 */
function cic_adv_can_book( $type, $uid = null ) {
	$uid  = null === $uid ? get_current_user_id() : (int) $uid;
	$kind = $uid && function_exists( 'cic_user_kind' ) ? cic_user_kind( $uid ) : '';
	if ( 'meeting' === $type ) {
		return in_array( $kind, array_merge( CIC_MEETING_KINDS, [ 'admin' ] ), true );
	}
	return ! in_array( $kind, array_merge( CIC_MEETING_KINDS, [ 'faculty' ] ), true );
}
function cic_adv_is_meeting( $r ) {
	return 'meeting' === ( $r['type'] ?? '' );
}
/** The email for a request: a meeting uses the Meetings group's copy of an advising email (adv_x → mtg_x). */
function cic_adv_ek( $r, $id ) {
	return cic_adv_is_meeting( $r ) ? 'mtg' . substr( $id, 3 ) : $id;
}
/** Where to book again: the Career Advising page, or for a meeting the Start an Inquiry page. */
function cic_adv_book_url( $r ) {
	if ( ! function_exists( 'ci_page_url' ) ) {
		return home_url( '/' );
	}
	return cic_adv_is_meeting( $r ) ? ci_page_url( 'contact' ) . '#meeting' : ci_page_url( 'advising' );
}

/* ---------- Private collection for requests ---------- */
add_action(
	'init',
	function () {
	register_post_type(
		'ci_adv_request',
		[
			'labels'       => [
				'name'          => 'Advising Requests',
				'singular_name' => 'Advising Request',
			],
			'public'       => false,
			'show_ui'      => false,
			'show_in_rest' => false,
			'supports'     => [ 'title' ],
			'rewrite'      => false,
		]
	);
	}
);

/* ---------- Calendar feed ---------- */
/** How long the last good copy of the calendar stands in while the feed fails; past that the feed counts as failed (seconds). */
const CIC_ADV_STALE_MAX = 6 * HOUR_IN_SECONDS;
add_action(
	'cic_adv_refresh',
	function () {
	cic_adv_fetch( true );
	}
);

/** Fetch and parse the published calendar. Returns list of busy intervals [start, end, status] or WP_Error. */
function cic_adv_fetch( $force = false ) {
	$o   = cic_adv_opts();
	$url = trim( $o['feed'] );
	if ( ! $url ) {
return new WP_Error( 'cic_adv_nofeed', 'No calendar link is set.' );
	}
	$url = preg_replace( '#^webcal://#i', 'https://', $url );
	$key = 'cic_adv_' . md5( $url . '|' . $o['window'] );
	if ( ! $force ) {
		if ( ( $c = get_transient( $key ) ) !== false ) {
return $c;
		}
		$stale = cic_feed_copy( get_option( 'cic_adv_stale' ), $key, CIC_ADV_STALE_MAX, time() );
		// No usable copy and the last try failed: don't retry on every page load.
		if ( null === $stale && ( $e = get_transient( 'cic_adv_err' ) ) !== false ) {
return new WP_Error( 'cic_adv_feed', $e );
		}
		// Never make a student wait on Outlook: serve the last copy (of this address, up to 6 hours old) and refresh in the
		// background. A visitor's request never reads the feed itself (a booking checks its slot under the booking lock).
		if ( null !== $stale || ! is_admin() ) {
			if ( ! wp_next_scheduled( 'cic_adv_refresh' ) ) {
wp_schedule_single_event( time(), 'cic_adv_refresh' );
			}
			return $stale ?? new WP_Error( 'cic_adv_feed', 'The calendar hasn\'t been read yet.' );
		}
	}
	$r   = cic_http_get( $url, 'text/calendar, */*', 12 );
	$err = null;
	if ( is_wp_error( $r ) ) {
$err = $r->get_error_message();
	} elseif ( ( $code = wp_remote_retrieve_response_code( $r ) ) !== 200 ) {
$err = 'The calendar returned HTTP ' . $code . '.';
	} elseif ( strpos( $body = wp_remote_retrieve_body( $r ), 'BEGIN:VCALENDAR' ) === false ) {
$err = 'The link didn\'t return a calendar file.';
	} elseif ( $unread = cic_ics_unsupported( $events = cic_ics_parse( $body, $o['tz'] ), time() - DAY_IN_SECONDS ) ) {
		// a repeating event whose rule isn't read would be put on the wrong days and its real busy time offered: count it as failed
$err = 'The calendar has a repeating event this site can\'t read: ' . $unread[0] . ( count( $unread ) > 1 ? ' (and ' . ( count( $unread ) - 1 ) . ' more)' : '' ) . '.';
	}
	if ( $err ) {
		update_option(
			'cic_adv_log',
			[
				'time' => time(),
				'ok'   => false,
				'msg'  => $err,
			],
			false
		);
		$stale = cic_feed_copy( get_option( 'cic_adv_stale' ), $key, CIC_ADV_STALE_MAX, time() );
		if ( null !== $stale ) {
set_transient( $key, $stale, 3 * MINUTE_IN_SECONDS );
return $stale; }
		delete_transient( $key ); // a copy from before is past its 6 hours too
		set_transient( 'cic_adv_err', $err, 5 * MINUTE_IN_SECONDS );
		return new WP_Error( 'cic_adv_feed', $err );
	}
	$from = time() - DAY_IN_SECONDS;
	$to   = time() + ( (int) $o['window'] + 2 ) * DAY_IN_SECONDS;
	$busy = [];
	foreach ( cic_ics_expand( $events, $from, $to ) as $x ) {
$busy[] = [ $x['start'], $x['end'], $x['busy'] ];
	}
	set_transient( $key, $busy, max( 2, (int) $o['cache'] ) * MINUTE_IN_SECONDS );
	update_option(
		'cic_adv_stale',
		[
			'key'  => $key,
			'time' => time(),
			'data' => $busy,
		],
		false
	);
	delete_transient( 'cic_adv_err' );
	update_option(
		'cic_adv_log',
		[
			'time'  => time(),
			'ok'    => true,
			'msg'   => count( $events ) . ' calendar entries read, ' . count( $busy ) . ' in the next ' . (int) $o['window'] . ' days',
			'bytes' => strlen( $body ),
		],
		false
	);
	return $busy;
}

/** Parse "09:00-12:00, 13:00-16:00" into [[540, 720], [780, 960]] (minutes from midnight). */
function cic_adv_ranges( $s ) {
	$out = [];
	foreach ( preg_split( '/[,;]+/', (string) $s ) as $part ) {
		if ( preg_match( '/(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\s*[-–—to ]+\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)?/i', trim( $part ), $m ) ) {
			$a = cic_adv_min( $m[1], $m[2] ?? 0, $m[3] ?? '' );
			$b = cic_adv_min( $m[4], $m[5] ?? 0, $m[6] ?? '' );
			if ( $b > $a ) {
$out[] = [ $a, $b ];
			}
		}
	}
	return $out;
}
function cic_adv_min( $h, $m, $ap ) {
	$h = (int) $h;
$m     = (int) $m;
$ap    = strtolower( (string) $ap );
	if ( $ap === 'pm' && $h < 12 ) {
$h += 12;
	}
	if ( $ap === 'am' && $h === 12 ) {
$h = 0;
	}
	return $h * 60 + $m;
}

/** Whether "2026-11-25" is a real date: the pattern alone lets "2026-13-01" through, and parsing that throws. */
function cic_adv_date_ok( $ymd ) {
	return (bool) preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $ymd, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
}

/** Blocked dates: one per line, "2026-11-25" or "2026-11-25 to 2026-11-29". Returns set of Y-m-d. */
function cic_adv_blocked_dates() {
	$set = [];
	foreach ( preg_split( '/\R/', (string) cic_adv_opts()['blocked'] ) as $line ) {
		if ( ! preg_match_all( '/\d{4}-\d{2}-\d{2}/', $line, $m ) || ! $m[0] || ! cic_adv_date_ok( $m[0][0] ) || ( isset( $m[0][1] ) && ! cic_adv_date_ok( $m[0][1] ) ) ) {
continue; // a line saved before impossible dates were refused is skipped, not a fatal error
		}
		$a = new DateTimeImmutable( $m[0][0], cic_adv_tz() );
		$b = isset( $m[0][1] ) ? new DateTimeImmutable( $m[0][1], cic_adv_tz() ) : $a;
		for ( $d = $a, $g = 0; $d <= $b && $g < 400; $d = $d->modify( '+1 day' ), $g++ ) {
$set[ $d->format( 'Y-m-d' ) ] = true;
		}
	}
	return $set;
}

/** Pending + confirmed requests, as [start, end, status, id]. */
function cic_adv_holds() {
	// only holds that can still block a slot (past appointments don't), with their meta loaded in one query
	$q = get_posts(
		[
			'post_type'     => 'ci_adv_request',
			'post_status'   => 'private',
			'numberposts'   => -1,
			'fields'        => 'ids',
			'no_found_rows' => true,
			'meta_query'    => [
				'relation' => 'AND',
				[
					'key'     => 'ci_status',
					'value'   => [ 'pending', 'confirmed' ],
					'compare' => 'IN',
				],
				[
					'key'     => 'ci_start',
					'value'   => time() - DAY_IN_SECONDS,
					'compare' => '>=',
					'type'    => 'NUMERIC',
				],
			],
		]
	);
	if ( $q ) {
update_meta_cache( 'post', $q );
	}
	$o   = cic_adv_opts();
	$out = [];
	foreach ( $q as $id ) {
		$start  = (int) get_post_meta( $id, 'ci_start', true );
		$status = get_post_meta( $id, 'ci_status', true );
		// a pending request past its release time holds nothing, though the background task hasn't marked it expired yet
		if ( 'pending' === $status && cic_adv_past_release( (int) get_post_meta( $id, 'ci_created', true ), $start, $o, time() ) ) {
			continue;
		}
		$out[] = [ $start, (int) get_post_meta( $id, 'ci_end', true ), $status, $id ];
	}
	return $out;
}

/**
 * Every slot in the window with its status: open | busy | pending | confirmed | soon | full | blocked.
 * Days with no bookable hours are skipped. Returns [ days => [ [date, label, slots => [ [ts, end, label, status] ] ] ], feed_ok ].
 */
function cic_adv_slots( $for_admin = false ) {
	$o        = cic_adv_opts();
	$tz       = cic_adv_tz();
	$busy     = cic_adv_fetch();
	$feedok   = ! is_wp_error( $busy );
	$busy     = $feedok ? $busy : [];
	$block    = array_map( 'strtoupper', (array) $o['block'] );
	$busy     = array_values( array_filter( $busy, fn( $b ) => in_array( $b[2], $block, true ) ) );
	$holds    = cic_adv_holds();
	$bdates   = cic_adv_blocked_dates();
	$len      = max( 10, (int) $o['length'] ) * 60;
	$step     = max( 5, (int) $o['step'] ) * 60;
	$buf      = max( 0, (int) $o['buffer'] ) * 60;
	$earliest = time() + max( 0, (int) $o['lead'] ) * HOUR_IN_SECONDS;
	$today    = new DateTimeImmutable( 'today', $tz );
	$days     = [];
	for ( $i = 0; $i < max( 1, (int) $o['window'] ); $i++ ) {
		$d      = $today->modify( '+' . $i . ' day' );
		$ranges = cic_adv_ranges( $o['hours'][ (int) $d->format( 'N' ) ] ?? '' );
		if ( ! $ranges ) {
continue;
		}
		$ymd      = $d->format( 'Y-m-d' );
		$dayStart = $d->getTimestamp();
$dayEnd           = $d->modify( '+1 day' )->getTimestamp();
		$taken    = count( array_filter( $holds, fn( $h ) => $h[0] >= $dayStart && $h[0] < $dayEnd ) );
		$full     = (int) $o['daily'] > 0 && $taken >= (int) $o['daily'];
		$slots    = [];
		foreach ( $ranges as [ $a, $b ] ) {
			for ( $m = $a; $m + $len / 60 <= $b; $m += $step / 60 ) {
				$s      = $d->setTime( intdiv( $m, 60 ), $m % 60 )->getTimestamp();
				$e      = $s + $len;
				$status = 'open';
				if ( isset( $bdates[ $ymd ] ) ) {
$status = 'blocked';
				} elseif ( $s < $earliest ) {
$status = 'soon';
				} else {
					foreach ( $holds as $h ) {
if ( $s < $h[1] + $buf && $e > $h[0] - $buf ) {
$status = $h[2];
break; }
					}
					if ( $status === 'open' ) {
foreach ( $busy as $bz ) {
if ( $s < $bz[1] + $buf && $e > $bz[0] - $buf ) {
$status = 'busy';
break; }
					}
					}
					if ( $status === 'open' && $full ) {
$status = 'full';
					}
				}
				$slots[] = [
					'ts'     => $s,
					'end'    => $e,
					'label'  => str_replace( ':00', '', wp_date( 'g:i a', $s, $tz ) ),
					'status' => $status,
				];
			}
		}
		if ( ! $for_admin && isset( $bdates[ $ymd ] ) ) {
continue;
		}
		$days[] = [
			'date'  => $ymd,
			'label' => wp_date( 'D, M j', $d->getTimestamp(), $tz ),
			'dow'   => wp_date( 'l', $d->getTimestamp(), $tz ),
			'slots' => $slots,
		];
	}
	return [
		'days'    => $days,
		'feed_ok' => $feedok,
	];
}

/** Topics to pick from: career advising's, or with $type 'meeting' the meetings'. */
function cic_adv_topics( $type = 'advising' ) {
	$o = cic_adv_opts();
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) ( 'meeting' === $type ? $o['mtopics'] : $o['topics'] ) ) ) ) );
}
function cic_adv_formats() {
	$o = cic_adv_opts();
$f     = [];
	if ( $o['in_person'] ) {
$f[] = [
	'key'    => 'in-person',
	'label'  => 'In person',
	'detail' => $o['room'],
];
	}
	if ( $o['virtual'] ) {
$f[] = [
	'key'    => 'virtual',
	'label'  => 'Virtual',
	'detail' => 'Video call link sent with the invite',
];
	}
	return $f;
}

/** Data for the front end (slots without internal statuses). $type 'meeting' gives the meetings' topics. */
function cic_adv_public( $type = 'advising' ) {
	$o = cic_adv_opts();
$sl    = cic_adv_slots();
	// Only open times leave the server: busy, held and too-soon slots (and days with none open) aren't shown or sent.
	// While the calendar counts as failed its busy times are unknown, so no time is offered (a booking would be refused).
	$days = [];
	foreach ( $sl['feed_ok'] ? $sl['days'] : [] as $d ) {
		$open = array_values( array_filter( $d['slots'], fn( $s ) => $s['status'] === 'open' ) );
		if ( ! $open ) {
continue;
		}
		$d['slots'] = array_map(
			fn( $s ) => [
				'ts'    => $s['ts'],
				'label' => $s['label'],
				'open'  => true,
			],
			$open
		);
		$days[]     = $d;
	}
	return [
		'days'         => $days,
		'feedOk'       => $sl['feed_ok'],
		'length'       => (int) $o['length'],
		'adviser'      => $o['adviser'],
		'type'         => 'meeting' === $type ? 'meeting' : 'advising',
		'canBook'      => cic_adv_can_book( $type ),
		'topics'       => cic_adv_topics( $type ),
		'formats'      => cic_adv_formats(),
		'illinoisOnly' => 'meeting' !== $type && (bool) $o['illinois'],
		'backup'       => $o['backup'],
		'lead'         => (int) $o['lead'],
		'window'       => (int) $o['window'],
	];
}

/* ---------- Requests ---------- */

function cic_adv_req( $id ) {
	$p = get_post( $id );
	if ( ! $p || $p->post_type !== 'ci_adv_request' ) {
return null;
	}
	$g = fn( $k ) => get_post_meta( $id, 'ci_' . $k, true );
	return [
		'id'      => (int) $id,
		'type'    => $g( 'type' ) === 'meeting' ? 'meeting' : 'advising',
		'start'   => (int) $g( 'start' ),
		'end'     => (int) $g( 'end' ),
		'status'  => $g( 'status' ),
		'name'    => $g( 'name' ),
		'email'   => $g( 'email' ),
		'org'     => $g( 'org' ),
		'major'   => $g( 'major' ),
		'year'    => $g( 'year' ),
		'topic'   => $g( 'topic' ),
		'format'  => $g( 'format' ),
		'notes'   => $g( 'notes' ),
		'created' => (int) $g( 'created' ),
		'seq'     => (int) $g( 'seq' ),
		'reply'   => $g( 'reply' ),
	];
}

function cic_adv_when( $r ) {
	$tz = cic_adv_tz();
	return wp_date( 'l, F j', $r['start'], $tz ) . ', ' . str_replace( ':00', '', wp_date( 'g:i a', $r['start'], $tz ) ) . '–' . str_replace( ':00', '', wp_date( 'g:i a', $r['end'], $tz ) ) . ' (' . cic_adv_tz_label( $tz->getName() ) . ')';
}
/** The time zone's name for a person: "Central" for the default America/Chicago, else "Tokyo time" (from Advising › Hours and booking). */
function cic_adv_tz_label( $name ) {
	$us = [
		'America/Chicago'     => 'Central',
		'America/New_York'    => 'Eastern',
		'America/Denver'      => 'Mountain',
		'America/Phoenix'     => 'Mountain',
		'America/Los_Angeles' => 'Pacific',
	];
	if ( isset( $us[ $name ] ) || false === strpos( (string) $name, '/' ) ) {
		return $us[ $name ] ?? (string) $name;
	}
	return str_replace( '_', ' ', substr( strrchr( (string) $name, '/' ), 1 ) ) . ' time';
}

/** Signed action link. $who = adviser | student. */
function cic_adv_link( $id, $action ) {
	$r   = cic_adv_req( $id );
	$sig = cic_sign( $action . '|' . $id . '|' . ( $r['created'] ?? 0 ) );
	return add_query_arg(
		[
			'cic_adv' => $action,
			'r'       => $id,
			's'       => $sig,
		],
		home_url( '/' )
	);
}

/** Create a pending request after re-checking the slot. Returns request id or WP_Error. */
function cic_adv_create( $in ) {
	// one booking at a time: the slot check and the insert must not interleave with another request's
	if ( ! cic_lock( 'adv_book', 10 ) ) {
return new WP_Error( 'cic_busy', 'Lots of requests right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		$id = cic_adv_create_locked( $in );
	} finally {
		cic_unlock( 'adv_book' );
	}
	// the emails go once the lock is released, so the next booking doesn't wait on the mail server
	if ( ! is_wp_error( $id ) ) {
		cic_adv_mail_new( $id );
	}
	return $id;
}

/** Whether a pending request is past its release: unanswered for the expiry hours, or within the release hours before its time. */
function cic_adv_past_release( $created, $start, $o, $now ) {
	return $now > $created + (int) $o['expiry'] * HOUR_IN_SECONDS || $now > $start - (int) $o['release'] * HOUR_IN_SECONDS;
}

/** The email's open requests: pending ones not yet past their release (for "one open request per email"). */
function cic_adv_open_for( $email ) {
	$o   = cic_adv_opts();
	$ids = get_posts(
		[
			'post_type'   => 'ci_adv_request',
			'post_status' => 'private',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => [
				'relation' => 'AND',
				[
					'key'   => 'ci_email',
					'value' => $email,
				],
				[
					'key'   => 'ci_status',
					'value' => 'pending',
				],
			],
		]
	);
	return array_values( array_filter( $ids, fn( $id ) => ! cic_adv_past_release( (int) get_post_meta( $id, 'ci_created', true ), (int) get_post_meta( $id, 'ci_start', true ), $o, time() ) ) );
}

function cic_adv_create_locked( $in ) {
	$o  = cic_adv_opts();
	$ts = (int) ( $in['ts'] ?? 0 );
	// one open request per email at a time ('one_open', from the booking form), checked under the lock so two at once can't both pass
	if ( ! empty( $in['one_open'] ) && cic_adv_open_for( $in['email'] ) ) {
		return new WP_Error( 'cic_dupe', 'You already have a request waiting for confirmation. Check your email, or cancel it there first.', [ 'status' => 409 ] );
	}
	$slot = null;
	$sl   = cic_adv_slots();
	// without a calendar read (none yet, or the last good copy is past its 6 hours) busy times are unknown: the page offers none
	if ( ! $sl['feed_ok'] ) {
		return new WP_Error( 'cic_slot', 'Open times can\'t be checked right now. Please try again in a few minutes.', [ 'status' => 503 ] );
	}
	foreach ( $sl['days'] as $d ) {
foreach ( $d['slots'] as $s ) {
if ( $s['ts'] === $ts ) {
$slot = $s;
	}
	}
	}
	if ( ! $slot ) {
return new WP_Error( 'cic_slot', 'That time isn\'t offered. Please pick another.', [ 'status' => 409 ] );
	}
	if ( $slot['status'] !== 'open' ) {
return new WP_Error( 'cic_slot', 'Someone just requested that time, or it\'s no longer free. Please pick another.', [ 'status' => 409 ] );
	}
	$name = mb_substr( sanitize_text_field( (string) $in['name'] ), 0, 120 );
	$id   = wp_insert_post(
		[
			'post_type'   => 'ci_adv_request',
			'post_status' => 'private',
			'post_title'  => ( 'meeting' === ( $in['type'] ?? '' ) ? 'Meeting: ' : '' ) . $name . ' · ' . wp_date( 'M j, g:i a', $ts, cic_adv_tz() ),
		],
		true
	);
	if ( is_wp_error( $id ) ) {
return $id;
	}
	$meta = [
		'start'   => $ts,
		'end'     => $slot['end'],
		'status'  => 'pending',
		'created' => time(),
		'seq'     => 0,
		'type'    => 'meeting' === ( $in['type'] ?? '' ) ? 'meeting' : 'advising',
		'name'    => $name,
		'email'   => sanitize_email( $in['email'] ),
		'org'     => mb_substr( sanitize_text_field( (string) ( $in['org'] ?? '' ) ), 0, 160 ),
		'major'   => mb_substr( sanitize_text_field( (string) ( $in['major'] ?? '' ) ), 0, 120 ),
		'year'    => mb_substr( sanitize_text_field( (string) ( $in['year'] ?? '' ) ), 0, 40 ),
		'topic'   => sanitize_text_field( $in['topic'] ?? '' ),
		'format'  => sanitize_text_field( $in['format'] ?? '' ),
		'notes'   => mb_substr( sanitize_textarea_field( (string) ( $in['notes'] ?? '' ) ), 0, 2000 ),
	];
	if ( is_user_logged_in() ) {
		$meta['user'] = get_current_user_id(); // the booking form, signed in: the request is this account's (ci_user)
	}
	foreach ( $meta as $k => $v ) {
update_post_meta( $id, 'ci_' . $k, $v );
	}
	return $id;
}

function cic_adv_set_status( $id, $status, $reply = '' ) {
	// an adviser confirming while the student cancels (or expiry runs) must not both pass the check below
	if ( ! cic_lock( 'adv_req_' . (int) $id, 10 ) ) {
return new WP_Error( 'cic_busy', 'This request is being updated. Please try again in a moment.' );
	}
	try {
		wp_cache_delete( (int) $id, 'post_meta' ); // read the status as it is now, not as this request first saw it
		return cic_adv_set_status_locked( $id, $status, $reply );
	} finally {
		cic_unlock( 'adv_req_' . (int) $id );
	}
}

function cic_adv_set_status_locked( $id, $status, $reply = '' ) {
	$r = cic_adv_req( $id );
	if ( ! $r ) {
return new WP_Error( 'cic_none', 'Request not found.' );
	}
	$allowed = [
		'confirmed' => [ 'pending' ],
		'declined'  => [ 'pending' ],
		'expired'   => [ 'pending' ],
		'cancelled' => [ 'pending', 'confirmed' ],
	];
	if ( ! in_array( $r['status'], $allowed[ $status ] ?? [], true ) ) {
return new WP_Error( 'cic_state', 'This request is already ' . $r['status'] . '.' );
	}
	// past its release, its time no longer holds (cic_adv_holds()) and may be someone else's: it expires now, as cron would
	if ( 'confirmed' === $status && cic_adv_past_release( $r['created'], $r['start'], cic_adv_opts(), time() ) ) {
		cic_adv_set_status_locked( $id, 'expired' );
		return new WP_Error( 'cic_state', 'This request is already expired.' );
	}
	update_post_meta( $id, 'ci_status', $status );
	update_post_meta( $id, 'ci_decided', time() );
	if ( $reply !== '' ) {
update_post_meta( $id, 'ci_reply', sanitize_textarea_field( $reply ) );
	}
	$was = $r['status'];
	$r   = cic_adv_req( $id );
	if ( $status === 'confirmed' ) {
cic_adv_mail_confirmed( $r );
	}
	if ( $status === 'declined' ) {
cic_adv_mail_declined( $r );
	}
	if ( $status === 'expired' ) {
cic_adv_mail_expired( $r );
	}
	if ( $status === 'cancelled' ) {
cic_adv_mail_cancelled( $r, $was );
	}
	return true;
}

/** Run the release check at most once a minute outside cron (WordPress Cron only runs on visits). */
function cic_adv_expire_pending_throttled() {
	if ( get_transient( 'cic_adv_expiry_ran' ) ) {
return;
	}
	set_transient( 'cic_adv_expiry_ran', 1, MINUTE_IN_SECONDS );
	cic_adv_expire_pending();
}

/** Cron: release pending requests nobody answered. Also deletes old requests after the retention period. */
function cic_adv_expire_pending() {
	$o   = cic_adv_opts();
	$ids = get_posts(
		[
			'post_type'   => 'ci_adv_request',
			'post_status' => 'private',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => 'ci_status',
			'meta_value'  => 'pending',
		]
	);
	if ( $ids ) {
update_meta_cache( 'post', $ids );
	}
	foreach ( $ids as $id ) {
		$r = cic_adv_req( $id );
		if ( cic_adv_past_release( $r['created'], $r['start'], $o, time() ) ) {
cic_adv_set_status( $id, 'expired' );
		}
	}
	if ( (int) $o['retention'] > 0 && ! get_transient( 'cic_adv_purged' ) ) {
		set_transient( 'cic_adv_purged', 1, DAY_IN_SECONDS );
		$old = get_posts(
			[
				'post_type'   => 'ci_adv_request',
				'post_status' => 'private',
				'numberposts' => 200,
				'fields'      => 'ids',
				'meta_query'  => [
					[
						'key'     => 'ci_start',
						'value'   => time() - (int) $o['retention'] * DAY_IN_SECONDS,
						'compare' => '<',
						'type'    => 'NUMERIC',
					],
				],
			]
		);
		foreach ( $old as $id ) {
wp_delete_post( $id, true );
		}
	}
}

/* ---------- Calendar invite ---------- */

function cic_ics_escape( $s ) {
	$s = preg_replace( '/\r\n?|\n/', "\n", (string) $s ); // a lone CR counts as a line break too, so it can't start a new property
	$s = preg_replace( '/[\x00-\x08\x0B-\x1F\x7F]/', '', $s );
	return str_replace( [ '\\', ';', ',', "\n" ], [ '\\\\', '\;', '\,', '\n' ], $s );
}
/** Parameter values (CN=…) are quoted, not backslash-escaped. */
function cic_ics_param( $s ) {
return '"' . str_replace( [ '"', "\r", "\n" ], [ "'", ' ', ' ' ], (string) $s ) . '"'; }
function cic_ics_fold( $line ) {
	$out = '';
while ( strlen( $line ) > 74 ) {
$cut = 74;
while ( $cut > 0 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
$cut--;
	} $out .= substr( $line, 0, $cut ) . "\r\n ";
$line       = substr( $line, $cut ); }
	return $out . $line;
}

/** Who invites come from: Advising "Invites come from", else Settings › Email "Emails come from", else the adviser. */
function cic_adv_org() {
	$o = cic_adv_opts();
$f     = (array) get_option( 'cic_mail_from', [] );
	return [
		'email' => $o['from_email'] ?: ( $f['email'] ?? '' ) ?: $o['notify'],
		'name'  => $o['from_name'] ?: ( $f['name'] ?? '' ) ?: $o['adviser'],
	];
}
/** True when the adviser is also the organizer (invites come from the adviser's own address). */
function cic_adv_self() {
	return strtolower( cic_adv_org()['email'] ) === strtolower( cic_adv_opts()['notify'] );
}

/**
 * Calendar file. REQUEST/CANCEL go to the student (and the adviser when someone else organizes).
 * PUBLISH is the adviser's own "add to calendar" copy when the adviser is the organizer.
 */
function cic_adv_ics( $r, $method = 'REQUEST' ) {
	$o     = cic_adv_opts();
	$og    = cic_adv_org();
	$org   = $og['email'];
	$host  = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'careers.local';
	$fmt   = $r['format'] === 'virtual' ? 'Virtual' : 'In person';
	$where = $r['format'] === 'virtual' ? ( $o['vlink'] ?: 'Video call link to follow' ) : $o['room'];
	$mtg   = cic_adv_is_meeting( $r );
	$what  = $mtg ? 'Meeting' : 'Career advising';
	$who   = $mtg ? "With: {$r['name']} ({$r['email']})" . ( $r['org'] ? "\nOrganization: {$r['org']}" : '' ) : "Student: {$r['name']} ({$r['email']})\nMajor: {$r['major']}  Year: {$r['year']}";
	$desc  = "{$what} with {$o['adviser']}\n{$who}\nTopic: {$r['topic']}\nFormat: {$fmt}" . ( $r['notes'] ? "\nNotes: {$r['notes']}" : '' ) . ( $r['format'] === 'virtual' && $o['vlink'] ? "\nJoin: {$o['vlink']}" : '' );
	$u     = fn( $ts ) => gmdate( 'Ymd\THis\Z', $ts );
	$lines = [
		'BEGIN:VCALENDAR',
		'PRODID:-//Careers & Industry//Advising//EN',
		'VERSION:2.0',
		'CALSCALE:GREGORIAN',
		'METHOD:' . $method,
		'BEGIN:VEVENT',
		'UID:advising-' . $r['id'] . '-' . $r['created'] . '@' . $host,
		'SEQUENCE:' . (int) $r['seq'],
		'DTSTAMP:' . $u( time() ),
		'DTSTART:' . $u( $r['start'] ),
		'DTEND:' . $u( $r['end'] ),
		'SUMMARY:' . cic_ics_escape( $what . ': ' . $r['name'] . ( $mtg && $r['org'] ? ' (' . $r['org'] . ')' : '' ) . ' + ' . $o['adviser'] ),
		'LOCATION:' . cic_ics_escape( $where ),
		'DESCRIPTION:' . cic_ics_escape( $desc ),
		'ORGANIZER;CN=' . cic_ics_param( $og['name'] ) . ':mailto:' . $org,
		'@@ATTENDEES@@',
		'STATUS:' . ( $method === 'CANCEL' ? 'CANCELLED' : 'CONFIRMED' ),
		'TRANSP:OPAQUE',
		'BEGIN:VALARM',
		'TRIGGER:-PT30M',
		'ACTION:DISPLAY',
		'DESCRIPTION:' . $what,
		'END:VALARM',
		'END:VEVENT',
		'END:VCALENDAR',
	];
	$att   = [];
	if ( $method !== 'PUBLISH' ) {
		if ( ! cic_adv_self() ) {
$att[] = 'ATTENDEE;CN=' . cic_ics_param( $o['adviser'] ) . ';ROLE=REQ-PARTICIPANT;PARTSTAT=NEEDS-ACTION;RSVP=TRUE:mailto:' . $o['notify'];
		}
		$att[] = 'ATTENDEE;CN=' . cic_ics_param( $r['name'] ) . ';ROLE=REQ-PARTICIPANT;PARTSTAT=NEEDS-ACTION;RSVP=TRUE:mailto:' . $r['email'];
	}
	$i = array_search( '@@ATTENDEES@@', $lines, true );
	array_splice( $lines, $i, 1, $att );
	return implode( "\r\n", array_map( 'cic_ics_fold', $lines ) ) . "\r\n";
}

/* ---------- Emails ---------- */

function cic_adv_details_html( $r ) {
	$fmt  = $r['format'] === 'virtual' ? 'Virtual' : 'In person';
	$rows = cic_adv_is_meeting( $r ) ? [
		'When'         => cic_adv_when( $r ),
		'With'         => $r['name'] . ' · ' . $r['email'],
		'Organization' => (string) ( $r['org'] ?? '' ),
		'Topic'        => $r['topic'],
		'Format'       => $fmt,
		'Notes'        => $r['notes'],
	] : [
		'When'         => cic_adv_when( $r ),
		'Student'      => $r['name'] . ' · ' . $r['email'],
		'Major / year' => trim( $r['major'] . ' · ' . $r['year'], ' ·' ),
		'Topic'        => $r['topic'],
		'Format'       => $fmt,
		'Notes'        => $r['notes'],
	];
	$h    = '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:12px 0 16px;border-top:2px solid #13294B;">';
	foreach ( $rows as $k => $v ) {
if ( $v !== '' ) {
$h .= '<tr><td style="padding:8px 12px 8px 0;font-size:12px;letter-spacing:.1em;text-transform:uppercase;color:#C84500;font-weight:bold;vertical-align:top;white-space:nowrap;">' . esc_html( $k ) . '</td><td style="padding:8px 0;border-bottom:1px solid #CDD2DA;">' . nl2br( esc_html( $v ) ) . '</td></tr>';
	}
	}
	return $h . '</table>';
}

/** Placeholders every advising email can use. */
/** The details table as it looks in a real email, for the preview on Settings › Email. */
function cic_adv_sample_details() {
	$start = ( new DateTime( 'next tuesday 9:00', cic_adv_tz() ) )->getTimestamp(); // 9 am in the advising zone, as {when} says
	return cic_email_block(
		cic_adv_details_html(
			[
				'name'   => 'Ada Student',
				'email'  => 'astudent2@illinois.edu',
				'major'  => 'Industrial Design',
				'year'   => 'Junior',
				'topic'  => 'Portfolio',
				'format' => 'in-person',
				'notes'  => 'I’d like feedback on my capstone project.',
				'start'  => $start,
				'end'    => $start + 30 * MINUTE_IN_SECONDS,
			]
		)
	);
}
function cic_adv_mail_vars( $r ) {
	$tz = cic_adv_tz();
	return [
		'name'    => $r['name'],
		'first'   => strtok( $r['name'], ' ' ),
		'adviser' => cic_adv_opts()['adviser'],
		'when'    => cic_adv_when( $r ),
		'start'   => wp_date( 'D M j, g:i a', $r['start'], $tz ),
		'day'     => wp_date( 'D M j', $r['start'], $tz ),
		'details' => cic_email_block( cic_adv_details_html( $r ) ),
	];
}

cic_email_def(
	'adv_new_adviser',
	[
		'group'    => 'Advising',
		'label'    => 'New request (to the adviser)',
		'to'       => 'The adviser (Advising › Hours and booking › Notify)',
		'subject'  => 'Advising request: {name}, {start}',
		'body'     => "# New advising request\n\nThe time is held as pending until you answer. It’s released automatically after {expiry} hours.\n\n{details}\n\n[Confirm and send invite]({confirm_url}) [Decline]({decline_url})\n\n~ Or manage it in [Advising requests]({requests_url}).",
		'vars'     => [
			'name'         => 'The student’s name',
			'start'        => 'The start, short (Tue Dec 1, 9:00 am)',
			'when'         => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'expiry'       => 'Hours until an unanswered request is released',
			'details'      => 'The request’s details (when, student, major, topic, format, notes)',
			'confirm_url'  => 'Confirms the request and sends the invite',
			'decline_url'  => 'Declines the request',
			'requests_url' => 'Advising requests in the dashboard',
		],
		'required' => [ 'confirm_url', 'decline_url' ],
		'sample'   => [
			'name'         => 'Ada Student',
			'start'        => 'Tue Dec 1, 9:00 am',
			'when'         => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'expiry'       => '48',
			'details'      => 'cic_adv_sample_details',
			'confirm_url'  => home_url( '/?cic_adv=confirm' ),
			'decline_url'  => home_url( '/?cic_adv=decline' ),
			'requests_url' => admin_url( 'admin.php?page=cic-advising#requests' ),
		],
	]
);
cic_email_def(
	'adv_new_student',
	[
		'group'    => 'Advising',
		'label'    => 'Request received (to the student)',
		'to'       => 'The student',
		'subject'  => 'We got your advising request',
		'body'     => "# Request received, {first}.\n\nYour time is held while {adviser} confirms it. **It isn’t confirmed yet.** You’ll get a calendar invite once it is.\n\n{details}\n\n~ Can’t make it? [Cancel this request]({cancel_url}).",
		'vars'     => [
			'first'      => 'The student’s first name',
			'name'       => 'The student’s name',
			'adviser'    => 'The adviser’s name (Advising › Hours and booking)',
			'when'       => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'details'    => 'The request’s details (when, student, major, topic, format, notes)',
			'cancel_url' => 'Cancels the request',
		],
		'required' => [ 'cancel_url' ],
		'sample'   => [
			'first'      => 'Ada',
			'name'       => 'Ada Student',
			'adviser'    => 'Joey Hartz',
			'when'       => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'details'    => 'cic_adv_sample_details',
			'cancel_url' => home_url( '/?cic_adv=cancel' ),
		],
	]
);
function cic_adv_mail_new( $id ) {
	$r    = cic_adv_req( $id );
	$o    = cic_adv_opts();
	$vars = cic_adv_mail_vars( $r );
	cic_email(
		cic_adv_ek( $r, 'adv_new_adviser' ),
		$o['notify'],
		$vars + [
			'expiry'       => (int) $o['expiry'],
			'confirm_url'  => cic_adv_link( $id, 'confirm' ),
			'decline_url'  => cic_adv_link( $id, 'decline' ),
			'requests_url' => admin_url( 'admin.php?page=cic-advising#requests' ),
		],
		[ 'reply_to' => $r['email'] ]
	);
	cic_email( cic_adv_ek( $r, 'adv_new_student' ), $r['email'], $vars + [ 'cancel_url' => cic_adv_link( $id, 'cancel' ) ] );
}

cic_email_def(
	'adv_confirmed_student',
	[
		'group'    => 'Advising',
		'label'    => 'Booked (to the student, with the invite)',
		'to'       => 'The student',
		'subject'  => 'Confirmed: career advising {start}',
		'body'     => "# You’re booked.\n\nAccept the attached invite to add it to your calendar.\n\n{reply}\n\n{details}\n\n{join}\n\n~ Need to cancel? [Cancel this appointment]({cancel_url}).",
		'vars'     => [
			'first'      => 'The student’s first name',
			'name'       => 'The student’s name',
			'adviser'    => 'The adviser’s name (Advising › Hours and booking)',
			'start'      => 'The start, short (Tue Dec 1, 9:00 am)',
			'when'       => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'details'    => 'The appointment’s details (when, student, major, topic, format, notes)',
			'join'       => 'The video call link, for virtual appointments (Advising › Hours and booking)',
			'reply'      => 'The adviser’s note, if they wrote one when confirming',
			'cancel_url' => 'Cancels the appointment',
		],
		'required' => [ 'cancel_url' ],
		'sample'   => [
			'first'      => 'Ada',
			'name'       => 'Ada Student',
			'adviser'    => 'Joey Hartz',
			'start'      => 'Tue Dec 1, 9:00 am',
			'when'       => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'details'    => 'cic_adv_sample_details',
			'join'       => 'Join: https://illinois.zoom.us/j/123456789',
			'reply'      => 'Bring two or three pieces you’d like to talk about.',
			'cancel_url' => home_url( '/?cic_adv=cancel' ),
		],
	]
);
cic_email_def(
	'adv_confirmed_adviser_self',
	[
		'group'   => 'Advising',
		'label'   => 'Booked: add to your calendar (to the adviser)',
		'to'      => 'The adviser, when invites come from the adviser’s own address',
		'subject' => 'Add to calendar: {name}, {start}',
		'body'    => "# Confirmed\n\nThe invite went to {name} from you. Open the attached event and add it to your calendar so the time shows as busy.\n\n{details}",
		'vars'    => [
			'name'    => 'The student’s name',
			'start'   => 'The start, short (Tue Dec 1, 9:00 am)',
			'when'    => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'details' => 'The appointment’s details (when, student, major, topic, format, notes)',
		],
		'sample'  => [
			'name'    => 'Ada Student',
			'start'   => 'Tue Dec 1, 9:00 am',
			'when'    => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'details' => 'cic_adv_sample_details',
		],
	]
);
cic_email_def(
	'adv_confirmed_adviser',
	[
		'group'   => 'Advising',
		'label'   => 'Booked: invite (to the adviser)',
		'to'      => 'The adviser, when invites come from another address (Advising › Hours and booking › Invites come from)',
		'subject' => 'Invite: {name}, {start}',
		'body'    => "# Confirmed\n\nAccept the attached invite so the time shows as busy on your calendar.\n\n{details}",
		'vars'    => [
			'name'    => 'The student’s name',
			'start'   => 'The start, short (Tue Dec 1, 9:00 am)',
			'when'    => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'details' => 'The appointment’s details (when, student, major, topic, format, notes)',
		],
		'sample'  => [
			'name'    => 'Ada Student',
			'start'   => 'Tue Dec 1, 9:00 am',
			'when'    => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'details' => 'cic_adv_sample_details',
		],
	]
);
function cic_adv_mail_confirmed( $r ) {
	$o    = cic_adv_opts();
	$ics  = cic_adv_ics( $r, 'REQUEST' );
	$vars = cic_adv_mail_vars( $r );
	$join = $r['format'] === 'virtual' && $o['vlink'] ? '<p style="margin:0 0 12px;">Join: <a href="' . esc_url( $o['vlink'] ) . '" style="color:#C84500;">' . esc_html( $o['vlink'] ) . '</a></p>' : '';
	cic_email(
		cic_adv_ek( $r, 'adv_confirmed_student' ),
		$r['email'],
		$vars + [
			'join'       => cic_email_block( $join ),
			'reply'      => cic_email_note( $r['reply'], true ),
			'cancel_url' => cic_adv_link( $r['id'], 'cancel' ),
		],
		[
			'ical'        => $ics,
			'ical_method' => 'REQUEST',
		]
	);
	if ( cic_adv_self() ) {
		// You're the organizer: an invite to yourself is unreliable in Outlook, so you get an "add to calendar" event.
		cic_email(
			cic_adv_ek( $r, 'adv_confirmed_adviser_self' ),
			$o['notify'],
			$vars,
			[
				'ical'        => cic_adv_ics( $r, 'PUBLISH' ),
				'ical_method' => 'PUBLISH',
				'reply_to'    => $r['email'],
			]
		);
	} else {
		cic_email(
			cic_adv_ek( $r, 'adv_confirmed_adviser' ),
			$o['notify'],
			$vars,
			[
				'ical'        => $ics,
				'ical_method' => 'REQUEST',
				'reply_to'    => $r['email'],
			]
		);
	}
}

cic_email_def(
	'adv_declined',
	[
		'group'   => 'Advising',
		'label'   => 'Request declined (to the student)',
		'to'      => 'The student',
		'subject' => 'About your advising request',
		'body'    => "# That time didn’t work.\n\nSorry, {adviser} can’t meet at {when}.\n\n{reply}\n\n[Pick another time]({advising_url})",
		'vars'    => [
			'first'        => 'The student’s first name',
			'name'         => 'The student’s name',
			'adviser'      => 'The adviser’s name (Advising › Hours and booking)',
			'when'         => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'reply'        => 'The adviser’s note, if they wrote one when declining',
			'advising_url' => 'The Advising page, to pick another time',
		],
		'sample'  => [
			'first'        => 'Ada',
			'name'         => 'Ada Student',
			'adviser'      => 'Joey Hartz',
			'when'         => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'reply'        => 'I’m at a career fair that day. Any time next week works.',
			'advising_url' => home_url( '/advising/' ),
		],
	]
);
function cic_adv_mail_declined( $r ) {
	$url = cic_adv_book_url( $r );
	cic_email(
		cic_adv_ek( $r, 'adv_declined' ),
		$r['email'],
		cic_adv_mail_vars( $r ) + [
			'reply'        => cic_email_note( $r['reply'], true ),
			'advising_url' => $url,
			'booking_url'  => $url,
		]
	);
}

cic_email_def(
	'adv_expired_student',
	[
		'group'   => 'Advising',
		'label'   => 'Request expired (to the student)',
		'to'      => 'The student',
		'subject' => 'Your advising request expired',
		'body'    => "We couldn’t confirm {when} in time, so the hold was released.\n\n[Pick another time]({advising_url})",
		'vars'    => [
			'first'        => 'The student’s first name',
			'name'         => 'The student’s name',
			'adviser'      => 'The adviser’s name (Advising › Hours and booking)',
			'when'         => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'advising_url' => 'The Advising page, to pick another time',
		],
		'sample'  => [
			'first'        => 'Ada',
			'name'         => 'Ada Student',
			'adviser'      => 'Joey Hartz',
			'when'         => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'advising_url' => home_url( '/advising/' ),
		],
	]
);
cic_email_def(
	'adv_expired_adviser',
	[
		'group'   => 'Advising',
		'label'   => 'Request expired (to the adviser)',
		'to'      => 'The adviser (Advising › Hours and booking › Notify)',
		'subject' => 'Expired: {name}, {start}',
		'body'    => "This request wasn’t answered in time and was released. The student was told to pick another time.\n\n{details}",
		'vars'    => [
			'name'    => 'The student’s name',
			'start'   => 'The start, short (Tue Dec 1, 9:00 am)',
			'when'    => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'details' => 'The request’s details (when, student, major, topic, format, notes)',
		],
		'sample'  => [
			'name'    => 'Ada Student',
			'start'   => 'Tue Dec 1, 9:00 am',
			'when'    => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'details' => 'cic_adv_sample_details',
		],
	]
);
function cic_adv_mail_expired( $r ) {
	$url  = cic_adv_book_url( $r );
	$vars = cic_adv_mail_vars( $r );
	cic_email(
		cic_adv_ek( $r, 'adv_expired_student' ),
		$r['email'],
		$vars + [
			'advising_url' => $url,
			'booking_url'  => $url,
		]
	);
	cic_email( cic_adv_ek( $r, 'adv_expired_adviser' ), cic_adv_opts()['notify'], $vars );
}

cic_email_def(
	'adv_cancelled_student',
	[
		'group'   => 'Advising',
		'label'   => 'Cancelled (to the student)',
		'to'      => 'The student',
		'subject' => 'Cancelled: career advising {day}',
		'body'    => "Your advising appointment for {when} is cancelled.\n\n{reply}",
		'vars'    => [
			'first'   => 'The student’s first name',
			'name'    => 'The student’s name',
			'adviser' => 'The adviser’s name (Advising › Hours and booking)',
			'day'     => 'The day, short (Tue Dec 1)',
			'when'    => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'reply'   => 'The adviser’s note, if they wrote one when cancelling',
		],
		'sample'  => [
			'first'   => 'Ada',
			'name'    => 'Ada Student',
			'adviser' => 'Joey Hartz',
			'day'     => 'Tue Dec 1',
			'when'    => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'reply'   => 'Something came up. Please book another time.',
		],
	]
);
cic_email_def(
	'adv_cancelled_adviser',
	[
		'group'   => 'Advising',
		'label'   => 'Cancelled (to the adviser)',
		'to'      => 'The adviser (Advising › Hours and booking › Notify)',
		'subject' => 'Cancelled: {name}, {start}',
		'body'    => "This appointment was cancelled.\n\n{details}",
		'vars'    => [
			'name'    => 'The student’s name',
			'start'   => 'The start, short (Tue Dec 1, 9:00 am)',
			'when'    => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'details' => 'The appointment’s details (when, student, major, topic, format, notes)',
		],
		'sample'  => [
			'name'    => 'Ada Student',
			'start'   => 'Tue Dec 1, 9:00 am',
			'when'    => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'details' => 'cic_adv_sample_details',
		],
	]
);
cic_email_def(
	'adv_cancelled_adviser_self',
	[
		'group'   => 'Advising',
		'label'   => 'Cancelled: delete from your calendar (to the adviser)',
		'to'      => 'The adviser, when a confirmed appointment is cancelled and invites come from the adviser’s own address',
		'subject' => 'Cancelled: {name}, {start}',
		'body'    => "This appointment was cancelled, and {name} got a cancellation. Delete it from your calendar.\n\n{details}",
		'vars'    => [
			'name'    => 'The student’s name',
			'start'   => 'The start, short (Tue Dec 1, 9:00 am)',
			'when'    => 'The day and time (Tuesday, December 1, 9–9:30 am (Central))',
			'details' => 'The appointment’s details (when, student, major, topic, format, notes)',
		],
		'sample'  => [
			'name'    => 'Ada Student',
			'start'   => 'Tue Dec 1, 9:00 am',
			'when'    => 'Tuesday, December 1, 9 am–9:30 am (Central)',
			'details' => 'cic_adv_sample_details',
		],
	]
);
function cic_adv_mail_cancelled( $r, $was ) {
	$o    = cic_adv_opts();
	$args = $was === 'confirmed' ? [
		'ical'        => cic_adv_ics( array_merge( $r, [ 'seq' => $r['seq'] + 1 ] ), 'CANCEL' ),
		'ical_method' => 'CANCEL',
	] : [];
	$vars = cic_adv_mail_vars( $r );
	cic_email( cic_adv_ek( $r, 'adv_cancelled_student' ), $r['email'], $vars + [ 'reply' => cic_email_note( $r['reply'], true ) ], $args );
	cic_email( cic_adv_ek( $r, ( $was === 'confirmed' && cic_adv_self() ) ? 'adv_cancelled_adviser_self' : 'adv_cancelled_adviser' ), $o['notify'], $vars, cic_adv_self() ? [] : $args );
}

/*
 * Meetings' emails: one for each advising email, in their own group on Settings › Email so their wording can say
 * "meeting" and speak to a partner or alum. The placeholders are the advising email's, plus {organization}.
 */
function cic_mtg_sample_details() {
	$start = ( new DateTime( 'next tuesday 9:00', cic_adv_tz() ) )->getTimestamp(); // 9 am in the advising zone, as {when} says
	return cic_email_block(
		cic_adv_details_html(
			[
				'type'   => 'meeting',
				'name'   => 'Grace Hopper',
				'email'  => 'grace@acme.com',
				'org'    => 'Acme Design',
				'topic'  => 'Sponsored studio project',
				'format' => 'virtual',
				'notes'  => 'We’d like to talk through a studio project for next spring.',
				'start'  => $start,
				'end'    => $start + 30 * MINUTE_IN_SECONDS,
			]
		)
	);
}
foreach ( [
	'new_adviser'            => [ 'New request (to the adviser)', 'Meeting request: {name}, {start}', "# New meeting request\n\nThe time is held as pending until you answer. It’s released automatically after {expiry} hours.\n\n{details}\n\n[Confirm and send invite]({confirm_url}) [Decline]({decline_url})\n\n~ Or manage it in [Advising requests]({requests_url})." ],
	'new_student'            => [ 'Request received (to the person)', 'We got your meeting request', "# Request received, {first}.\n\nYour time is held while {adviser} confirms it. **It isn’t confirmed yet.** You’ll get a calendar invite once it is.\n\n{details}\n\n~ Can’t make it? [Cancel this request]({cancel_url})." ],
	'confirmed_student'      => [ 'Booked (to the person, with the invite)', 'Confirmed: meeting with Careers & Industry {start}', "# You’re booked.\n\nAccept the attached invite to add it to your calendar.\n\n{reply}\n\n{details}\n\n{join}\n\n~ Need to cancel? [Cancel this meeting]({cancel_url})." ],
	'confirmed_adviser_self' => [ 'Booked: add to your calendar (to the adviser)', 'Add to calendar: {name}, {start}', "# Confirmed\n\nThe invite went to {name} from you. Open the attached event and add it to your calendar so the time shows as busy.\n\n{details}" ],
	'confirmed_adviser'      => [ 'Booked: invite (to the adviser)', 'Invite: {name}, {start}', "# Confirmed\n\nAccept the attached invite so the time shows as busy on your calendar.\n\n{details}" ],
	'declined'               => [ 'Request declined (to the person)', 'About your meeting request', "# That time didn’t work.\n\nSorry, {adviser} can’t meet at {when}.\n\n{reply}\n\n[Pick another time]({booking_url})" ],
	'expired_student'        => [ 'Request expired (to the person)', 'Your meeting request expired', "We couldn’t confirm {when} in time, so the hold was released.\n\n[Pick another time]({booking_url})" ],
	'expired_adviser'        => [ 'Request expired (to the adviser)', 'Expired: {name}, {start}', "This meeting request wasn’t answered in time and was released. {name} was told to pick another time.\n\n{details}" ],
	'cancelled_student'      => [ 'Cancelled (to the person)', 'Cancelled: meeting {day}', "Your meeting for {when} is cancelled.\n\n{reply}" ],
	'cancelled_adviser'      => [ 'Cancelled (to the adviser)', 'Cancelled: {name}, {start}', "This meeting was cancelled.\n\n{details}" ],
	'cancelled_adviser_self' => [ 'Cancelled: delete from your calendar (to the adviser)', 'Cancelled: {name}, {start}', "This meeting was cancelled, and {name} got a cancellation. Delete it from your calendar.\n\n{details}" ],
] as $cic_k => [ $cic_label, $cic_subject, $cic_body ] ) {
	$cic_d    = cic_email_defs()[ 'adv_' . $cic_k ];
	$cic_vars = [];
	foreach ( $cic_d['vars'] as $cic_v => $cic_desc ) {
		$cic_vars[ 'advising_url' === $cic_v ? 'booking_url' : $cic_v ] = 'advising_url' === $cic_v ? 'The Start an Inquiry page, to pick another time' : str_replace( [ 'The student’s', 'student, major', 'appointment' ], [ 'Their', 'who, organization', 'meeting' ], $cic_desc );
	}
	$cic_sample = [];
	foreach ( $cic_d['sample'] as $cic_v => $cic_x ) {
		$cic_sample[ 'advising_url' === $cic_v ? 'booking_url' : $cic_v ] = [
			'name'         => 'Grace Hopper',
			'first'        => 'Grace',
			'details'      => 'cic_mtg_sample_details',
			'advising_url' => home_url( '/contact/#meeting' ),
		][ $cic_v ] ?? $cic_x;
	}
	cic_email_def(
		'mtg_' . $cic_k,
		[
			'group'    => 'Meetings',
			'label'    => $cic_label,
			'to'       => str_replace( 'The student', 'The partner or alum who booked', $cic_d['to'] ),
			'subject'  => $cic_subject,
			'body'     => $cic_body,
			'vars'     => $cic_vars,
			'required' => $cic_d['required'],
			'sample'   => $cic_sample,
		]
	);
}
unset( $cic_k, $cic_label, $cic_subject, $cic_body, $cic_d, $cic_vars, $cic_v, $cic_desc, $cic_sample, $cic_x );

/* ---------- REST: slots + request ---------- */
add_action(
	'rest_api_init',
	function () {
	register_rest_route(
		'ci/v1',
		'/advising',
		[
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $q ) {
			$r = new WP_REST_Response( cic_adv_public( 'meeting' === $q->get_param( 'type' ) ? 'meeting' : 'advising' ) );
			$r->header( 'Cache-Control', 'no-store' );
			return $r; },
		]
	);
	register_rest_route(
		'ci/v1',
		'/advising/request',
		[
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $q ) {
			$o    = cic_adv_opts();
			$type = 'meeting' === $q->get_param( 'type' ) ? 'meeting' : 'advising';
			$mtg  = 'meeting' === $type;
			if ( trim( (string) $q->get_param( 'website' ) ) !== '' ) {
		return new WP_REST_Response( [ 'ok' => true ], 200 ); // honeypot: pretend success
			}
			// career advising is for students; meetings are for employer partners, community partners and alumni
			if ( ! cic_adv_can_book( $type ) ) {
				if ( $mtg ) {
					return new WP_Error( 'cic_forbidden', is_user_logged_in() ? 'Meetings are for employer partners, community partners and alumni. Students can book career advising instead.' : 'Sign in as an employer partner, community partner or alum to book a meeting.', [ 'status' => is_user_logged_in() ? 403 : 401 ] );
				}
				return new WP_Error( 'cic_forbidden', cic_user_kind( get_current_user_id() ) === 'faculty' ? 'Career advising is for students.' : 'Career advising is for students. Employer partners, community partners and alumni can book a meeting on the Start an Inquiry page.', [ 'status' => 403 ] );
			}
			if ( ! cic_rate_ok( 'adv', 6, HOUR_IN_SECONDS ) ) {
		return new WP_Error( 'cic_rate', 'Too many requests from this connection. Please try again later.', [ 'status' => 429 ] );
			}
			// the robot check (once its keys are set), so made-up requests can't hold every open time; signed-in people skip it
			if ( ! is_user_logged_in() && function_exists( 'cic_turnstile_check' ) && is_wp_error( $ts = cic_turnstile_check( $q ) ) ) {
		return $ts;
			}
			$name  = trim( (string) $q->get_param( 'name' ) );
			$email = trim( (string) $q->get_param( 'email' ) );
			$errs  = [];
			if ( $name === '' ) {
		$errs['name'] = 'Add your name.';
			}
			if ( ! is_email( $email ) ) {
		$errs['email'] = 'Add a valid email address.';
			} elseif ( ! $mtg && $o['illinois'] && ! preg_match( '/@illinois\.edu$/i', $email ) ) {
		$errs['email'] = 'Use your @illinois.edu email.';
			}
			if ( ! in_array( (string) $q->get_param( 'topic' ), cic_adv_topics( $type ), true ) ) {
		$errs['topic'] = 'Choose a topic to continue.';
			}
			$fmts = wp_list_pluck( cic_adv_formats(), 'key' );
			if ( ! in_array( (string) $q->get_param( 'format' ), $fmts, true ) ) {
		$errs['format'] = 'Pick in person or virtual.';
			}
			if ( $errs ) {
		return new WP_Error(
			'cic_invalid',
			'Check the highlighted fields.',
			[
				'status' => 400,
				'fields' => $errs,
			]
		);
			}
			if ( ! cic_send_cap( $email, 'adv', 3, 60 ) ) {
		return new WP_Error( 'cic_rate', 'That’s a lot of requests for this email today. Please try again tomorrow, or write to us.', [ 'status' => 429 ] );
			}
			$id = cic_adv_create(
				[
					'ts'       => (int) $q->get_param( 'ts' ),
					'one_open' => true,
					'type'     => $type,
					'name'     => $name,
					'email'    => $email,
					'org'      => $mtg ? $q->get_param( 'org' ) : '',
					'major'    => $mtg ? '' : $q->get_param( 'major' ),
					'year'     => $mtg ? '' : $q->get_param( 'year' ),
					'topic'    => $q->get_param( 'topic' ),
					'format'   => $q->get_param( 'format' ),
					'notes'    => $q->get_param( 'notes' ),
				]
			);
			if ( is_wp_error( $id ) ) {
		return $id;
			}
			$r = cic_adv_req( $id );
			cic_analytics_capture(
				'advising_request_sent',
				get_current_user_id(),
				[
					'request_type' => $r['type'],
					'format'       => $r['format'],
				]
			);
			return new WP_REST_Response(
				[
					'ok'    => true,
					'when'  => cic_adv_when( $r ),
					'first' => strtok( $r['name'], ' ' ),
				],
				201
			);
		},
		]
	);
	}
);

/* ---------- Signed links from email: confirm / decline (adviser), cancel (student) ---------- */
add_action(
	'template_redirect',
	function () {
	if ( empty( $_GET['cic_adv'] ) ) {
	return;
	}
	$action = sanitize_key( wp_unslash( $_GET['cic_adv'] ) );
	$id     = absint( $_GET['r'] ?? 0 );
	$sig    = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	$r      = cic_adv_req( $id );
	if ( ! $r || ! in_array( $action, [ 'confirm', 'decline', 'cancel' ], true ) || ! cic_verify( $action . '|' . $id . '|' . $r['created'], $sig ) ) {
	cic_adv_page( 'Link not valid', '<p>This link is incomplete or has expired.</p>', 403 );
	}
	// the links stop working once the appointment time has passed
	if ( $r['start'] && $r['start'] < time() ) {
	cic_adv_page( 'This time has passed', '<p>The appointment time has already passed, so this link no longer changes anything.</p>' . cic_adv_details_html( $r ) );
	}
	if ( $action === 'decline' && ! cic_is_post() ) {
		if ( $r['status'] !== 'pending' ) {
	cic_adv_page( 'Already ' . $r['status'], '<p>This request is already ' . esc_html( $r['status'] ) . '.</p>' );
		}
		cic_adv_page( 'Decline this request?', cic_adv_details_html( $r ) . '<form method="post"><label for="m" style="display:block;font-weight:bold;margin:12px 0 6px">Optional note to ' . esc_html( $r['name'] ) . '</label><textarea id="m" name="m" rows="4" style="width:100%;font:inherit;padding:10px;border:2px solid #13294B"></textarea><p><button style="margin-top:12px;padding:12px 22px;border-radius:999px;border:2px solid #13294B;background:#13294B;color:#fff;font:700 15px/1 inherit;cursor:pointer">Decline and let them know</button></p></form>' );
	}
	// Confirming also waits for a button press, so a mail scanner that opens the link can't confirm on its own.
	if ( $action === 'confirm' && ! cic_is_post() ) {
		if ( $r['status'] !== 'pending' ) {
	cic_adv_page( 'Already ' . $r['status'], '<p>This request is already ' . esc_html( $r['status'] ) . '.</p>' );
		}
		cic_adv_page( 'Confirm this request?', cic_adv_details_html( $r ) . '<form method="post"><button style="padding:12px 22px;border-radius:999px;border:2px solid #C84500;background:#C84500;color:#fff;font:700 15px/1 inherit;cursor:pointer">Confirm and send invites</button></form>' );
	}
	if ( $action === 'cancel' && ! cic_is_post() ) {
		if ( ! in_array( $r['status'], [ 'pending', 'confirmed' ], true ) ) {
	cic_adv_page( 'Already ' . $r['status'], '<p>This appointment is already ' . esc_html( $r['status'] ) . '.</p>' );
		}
		cic_adv_page( 'Cancel this appointment?', cic_adv_details_html( $r ) . '<form method="post"><button style="padding:12px 22px;border-radius:999px;border:2px solid #13294B;background:#13294B;color:#fff;font:700 15px/1 inherit;cursor:pointer">Yes, cancel it</button></form>' );
	}
	$map  = [
		'confirm' => 'confirmed',
		'decline' => 'declined',
		'cancel'  => 'cancelled',
	];
	$note = isset( $_POST['m'] ) ? sanitize_textarea_field( wp_unslash( $_POST['m'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorised by the link's signature, checked above
	$res  = cic_adv_set_status( $id, $map[ $action ], $note );
	if ( is_wp_error( $res ) ) {
	cic_adv_page( 'Nothing changed', '<p>' . esc_html( $res->get_error_message() ) . '</p>' );
	}
	$msg = [
		'confirm' => '<p>Confirmed. Calendar invites are on their way to you and ' . esc_html( $r['name'] ) . '. Accept yours so the time shows as busy.</p>',
		'decline' => '<p>Declined. ' . esc_html( $r['name'] ) . ' has been told and can pick another time.</p>',
		'cancel'  => '<p>Cancelled. Both of you have been notified.</p>',
	][ $action ];
	cic_adv_page( ucfirst( $map[ $action ] ), $msg . cic_adv_details_html( cic_adv_req( $id ) ) );
	}
);

/** Small standalone branded page for the email links. */
// $body is HTML each caller builds from escaped parts (cic_adv_details_html, esc_html), never raw input.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
function cic_adv_page( $title, $body, $code = 200 ) {
	cic_no_store(); // the details of a request, shown to someone usually signed out
	status_header( $code );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html( $title ) . ' · Careers & Industry</title></head>'
		. '<body style="margin:0;background:#F8F6F2;color:#13294B;font:17px/1.55 Arial,Helvetica,sans-serif"><main style="max-width:620px;margin:0 auto;padding:48px 20px">'
		. '<p style="margin:0 0 28px;font:700 22px Georgia,serif">Careers <em style="color:#C84500">&amp;</em> Industry</p>'
		. '<h1 style="font:700 40px/1.05 Georgia,serif;margin:0 0 16px;letter-spacing:-.02em">' . esc_html( $title ) . '</h1>' . $body
		. '<p style="margin-top:28px"><a href="' . esc_url( home_url( '/' ) ) . '" style="color:#C84500;font-weight:bold">Back to the site</a></p></main></body></html>';
	exit;
}
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

/* ---------- Admin: settings, 14-day grid, requests ---------- */
add_action(
	'admin_init',
	function () {
	register_setting(
		'cic_adv',
		'cic_adv',
		[
			'type'              => 'array',
			'default'           => CIC_ADV_DEFAULTS,
			'sanitize_callback' => function ( $v ) {
			$v           = (array) $v;
		$d               = CIC_ADV_DEFAULTS;
		$out             = [];
			$out['feed'] = esc_url_raw( trim( $v['feed'] ?? '' ), [ 'http', 'https', 'webcal' ] );
			foreach ( [
				'cache'     => [ 2, 1440 ],
				'length'    => [ 10, 240 ],
				'step'      => [ 5, 240 ],
				'buffer'    => [ 0, 120 ],
				'lead'      => [ 0, 336 ],
				'window'    => [ 1, 60 ],
				'daily'     => [ 0, 50 ],
				'expiry'    => [ 1, 336 ],
				'release'   => [ 0, 72 ],
				'retention' => [ 0, 3650 ],
			] as $k => [ $lo, $hi ] ) {
		$out[ $k ] = min( $hi, max( $lo, (int) ( $v[ $k ] ?? $d[ $k ] ) ) );
			}
			$out['block'] = array_values( array_intersect( (array) ( $v['block'] ?? [] ), [ 'BUSY', 'OOF', 'TENTATIVE', 'WORKINGELSEWHERE' ] ) );
			$out['hours'] = [];
			for ( $i = 1; $i <= 7; $i++ ) {
		$out['hours'][ $i ] = sanitize_text_field( $v['hours'][ $i ] ?? '' );
			}
			// a line with an impossible date (2026-13-01) is left out, and the adviser told which
			$keep = [];
			$bad  = [];
			foreach ( preg_split( '/\R/', sanitize_textarea_field( $v['blocked'] ?? '' ) ) as $line ) {
				preg_match_all( '/\d{4}-\d{2}-\d{2}/', $line, $m );
				if ( array_filter( $m[0], fn( $x ) => ! cic_adv_date_ok( $x ) ) ) {
					$bad[] = trim( $line );
				} else {
					$keep[] = $line;
				}
			}
			$out['blocked'] = trim( implode( "\n", $keep ) );
			if ( $bad ) {
				cic_flash( 'warning', 'Blocked dates: ' . implode( ', ', $bad ) . ( count( $bad ) > 1 ? ' aren’t real dates, so those lines were' : ' isn’t a real date, so that line was' ) . ' left out.' );
			}
			$out['topics']  = sanitize_textarea_field( $v['topics'] ?? $d['topics'] );
			$out['mtopics'] = sanitize_textarea_field( $v['mtopics'] ?? $d['mtopics'] );
			foreach ( [ 'in_person', 'virtual', 'illinois' ] as $k ) {
		$out[ $k ] = empty( $v[ $k ] ) ? 0 : 1;
			}
			foreach ( [ 'room', 'adviser', 'from_name', 'tz' ] as $k ) {
		$out[ $k ] = sanitize_text_field( $v[ $k ] ?? $d[ $k ] );
			}
			if ( ! in_array( $out['tz'], timezone_identifiers_list(), true ) ) {
		$out['tz'] = 'America/Chicago';
			}
			foreach ( [ 'vlink', 'backup' ] as $k ) {
		$out[ $k ] = esc_url_raw( trim( $v[ $k ] ?? '' ) );
			}
			foreach ( [ 'notify', 'from_email' ] as $k ) {
		$out[ $k ] = sanitize_email( $v[ $k ] ?? '' );
			}
			global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cic\\_adv\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cic\\_adv\\_%'" );
			return $out;
		},
		]
	);
	}
);


/* The Advising screens' buttons (confirm, decline or cancel a request; refresh the calendar; send a test invite). */
add_action(
	'admin_init',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
	if ( isset( $_POST['cic_adv_act'], $_POST['req'] ) && check_admin_referer( 'cic_adv_act' ) ) {
		$act = sanitize_key( wp_unslash( $_POST['cic_adv_act'] ) );
		$map = [
			'confirm' => 'confirmed',
			'decline' => 'declined',
			'cancel'  => 'cancelled',
		];
		$res = isset( $map[ $act ] ) ? cic_adv_set_status( absint( $_POST['req'] ), $map[ $act ], sanitize_textarea_field( wp_unslash( $_POST['reply'] ?? '' ) ) ) : new WP_Error( 'x', 'Unknown action.' );
		cic_flash( ! is_wp_error( $res ), is_wp_error( $res ) ? $res->get_error_message() : 'Request ' . $map[ $act ] . '. Emails sent.' );
		cic_flash_back();
	}
	if ( isset( $_POST['cic_adv_refresh'] ) && check_admin_referer( 'cic_adv_refresh' ) ) {
		$t = cic_adv_fetch( true );
		cic_flash( ! is_wp_error( $t ), is_wp_error( $t ) ? $t->get_error_message() : 'Calendar refreshed.' );
		cic_flash_back();
	}
	if ( isset( $_POST['cic_adv_test'] ) && check_admin_referer( 'cic_adv_test' ) ) {
		$o    = cic_adv_opts();
		$fake = [
			'id'      => 0,
			'start'   => time() + DAY_IN_SECONDS,
			'end'     => time() + DAY_IN_SECONDS + 1800,
			'status'  => 'confirmed',
			'name'    => 'Test Student',
			'email'   => $o['notify'],
			'major'   => 'Industrial Design',
			'year'    => 'Junior',
			'topic'   => 'Portfolio',
			'format'  => 'in-person',
			'notes'   => 'This is a test invite from the Advising settings page.',
			'created' => time(),
			'seq'     => 0,
			'reply'   => '',
		];
		$ok   = cic_mail(
			$o['notify'],
			'Test invite from Careers & Industry',
			'<p>If you can see Accept / Decline on this message, invites are working.</p>' . cic_adv_details_html( $fake ),
			[
				'ical'        => cic_adv_ics( $fake ),
				'ical_method' => 'REQUEST',
			]
		);
		cic_flash( $ok, $ok ? 'Test invite sent to ' . $o['notify'] . '.' : 'WordPress couldn’t send email. Set up SMTP (see the note below).' );
		cic_flash_back();
	}
	}
);

/** $part: 'requests' (open times and requests), 'settings' (hours and booking rules), or '' for both. */
function cic_adv_admin_page( $part = '' ) {
	if ( ! current_user_can( 'manage_options' ) ) {
return;
	}
	cic_adv_expire_pending_throttled(); // unanswered requests are released here too, not on a visitor's page (the background task does it every 5 minutes)
	$o    = cic_adv_opts();
$log      = get_option( 'cic_adv_log' );
$sl       = cic_adv_slots( true );
$tz       = cic_adv_tz();
	$days = [
		1 => 'Monday',
		2 => 'Tuesday',
		3 => 'Wednesday',
		4 => 'Thursday',
		5 => 'Friday',
		6 => 'Saturday',
		7 => 'Sunday',
	];
	?>
	<div class="wrap cic-admin"><h1>Career Advising</h1>
	<?php $og = cic_adv_org();
echo '<p class="description">Emails and invites come from <b>' . esc_html( $og['name'] . ' <' . $og['email'] . '>' ) . '</b>' . ( cic_adv_self() ? '. Because that\'s you, students get a normal invite from you, and you get an "add to calendar" copy.' : '.' ) . '</p>'; ?>
	<p>Students see open times for the next <?php echo (int) $o['window']; ?> days, built from your published Outlook calendar (busy times only) and the hours below. A request holds the time as pending until you confirm or decline it.</p>
	<p>Signed-in employer partners, community partners and alumni book <b>meetings</b> from the same open times on the Start an Inquiry page; they can’t book career advising. Students can’t book meetings, and signed-in faculty can book neither. Meetings are marked <span class="cic-slot s-confirmed" style="font-size:11px">Meeting</span> below, and their emails are under Settings › Email › Meetings.</p>

	<?php if ( $part !== 'settings' ) : ?>
	<h2 class="title">Next <?php echo (int) $o['window']; ?> days</h2>
	<p class="cic-legend"><span class="s-open">Open</span><span class="s-busy">Busy (calendar)</span><span class="s-pending">Pending</span><span class="s-confirmed">Confirmed</span><span class="s-soon">Inside lead time</span><span class="s-full">Day limit reached</span><span class="s-blocked">Blocked date</span></p>
	<?php if ( ! $sl['feed_ok'] ) {
echo '<div class="notice notice-warning inline"><p>The calendar couldn\'t be read, so busy times aren\'t shown. Students see the backup Bookings link instead until it works.</p></div>';} ?>
	<div class="cic-grid">
		<?php foreach ( $sl['days'] as $d ) : ?>
			<div class="cic-day"><b><?php echo esc_html( $d['label'] ); ?></b>
				<?php foreach ( $d['slots'] as $s ) {
echo '<span class="cic-slot s-' . esc_attr( $s['status'] ) . '" title="' . esc_attr( ucfirst( $s['status'] ) ) . '">' . esc_html( $s['label'] ) . '</span>';} ?>
			</div>
		<?php endforeach;
if ( ! $sl['days'] ) {
echo '<p>No bookable hours in the window. Set the weekly hours in <a href="' . esc_url( cic_admin_url( 'cic-advising', 'settings' ) ) . '">Advising › Hours and booking</a>.</p>';} ?>
	</div>

	<h2 class="title" id="requests" style="margin-top:28px">Requests</h2>
	<?php
	// which requests: a status filter, a search by name or email, 25 a page (1.21.0)
	[ $paged, $q ] = cic_list_q();
	$show          = sanitize_key( wp_unslash( $_GET['show'] ?? 'upcoming' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a list filter
	$filters       = [
		'upcoming'  => 'Upcoming',
		'pending'   => 'Waiting for you',
		'past'      => 'Past',
		'declined'  => 'Declined',
		'cancelled' => 'Cancelled',
		'all'       => 'All',
	];
	$show          = isset( $filters[ $show ] ) ? $show : 'upcoming';
	$meta          = [];
	if ( $show === 'upcoming' ) {
		$meta[] = [
			'key'     => 'ci_start',
			'value'   => time(),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		];
	} elseif ( $show === 'past' ) {
		$meta[] = [
			'key'     => 'ci_start',
			'value'   => time(),
			'compare' => '<',
			'type'    => 'NUMERIC',
		];
	} elseif ( $show !== 'all' ) {
		$meta[] = [
			'key'   => 'ci_status',
			'value' => $show,
		];
	}
	if ( $q !== '' ) {
		$meta[] = [
			'relation' => 'OR',
			[
				'key'     => 'ci_name',
				'value'   => $q,
				'compare' => 'LIKE',
			],
			[
				'key'     => 'ci_email',
				'value'   => $q,
				'compare' => 'LIKE',
			],
		];
	}
	$wq   = new WP_Query(
		[
			'post_type'      => 'ci_adv_request',
			'post_status'    => 'private',
			'posts_per_page' => 25,
			'paged'          => $paged,
			'meta_query'     => $meta ? array_merge( [ 'relation' => 'AND' ], $meta ) : [], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a small private list
			'meta_key'       => 'ci_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'        => 'meta_value_num',
			'order'          => $show === 'upcoming' || $show === 'pending' ? 'ASC' : 'DESC',
		]
	);
	$reqs = $wq->posts;
	echo '<ul class="subsubsub cic-filters">';
	$i = 0;
	foreach ( $filters as $k => $l ) {
		echo '<li><a href="' . esc_url( add_query_arg( 'show', $k, remove_query_arg( [ 'paged', 's', 'msg' ] ) ) . '#requests' ) . '"' . ( $k === $show ? ' class="current"' : '' ) . '>' . esc_html( $l ) . '</a>' . ( ++$i < count( $filters ) ? ' |' : '' ) . '</li>';
	}
	echo '</ul><div class="cic-list-top">' . cic_list_search( 'Find someone by name or email', 'requests' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	echo cic_list_pager( (int) $wq->found_posts, 25, 'requests' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	if ( ! $reqs ) :
echo '<p>' . ( $q !== '' ? 'No requests match.' : 'No requests here.' ) . '</p>';
	else : ?>
	<table class="widefat striped"><thead><tr><th>When</th><th>Who</th><th>Topic</th><th>Format</th><th>Status</th><th style="width:330px">Actions</th></tr></thead><tbody>
	<?php foreach ( $reqs as $p ) :
$r = cic_adv_req( $p->ID ); ?>
		<tr><td><?php echo esc_html( wp_date( 'D M j, g:i a', $r['start'], $tz ) ); ?></td>
		<td><strong><?php echo esc_html( $r['name'] ); ?></strong><?php echo cic_adv_is_meeting( $r ) ? ' <span class="cic-slot s-confirmed" style="font-size:11px">Meeting</span>' : ''; ?><br><a href="mailto:<?php echo esc_attr( $r['email'] ); ?>"><?php echo esc_html( $r['email'] ); ?></a><br><span class="description"><?php echo esc_html( cic_adv_is_meeting( $r ) ? $r['org'] : trim( $r['major'] . ' · ' . $r['year'], ' ·' ) ); ?></span></td>
		<td><?php echo esc_html( $r['topic'] ); ?><?php if ( $r['notes'] ) {
echo '<br><span class="description">' . esc_html( wp_trim_words( $r['notes'], 18 ) ) . '</span>';} ?></td>
		<td><?php echo esc_html( $r['format'] === 'virtual' ? 'Virtual' : 'In person' ); ?></td>
		<td><span class="cic-slot s-<?php echo esc_attr( $r['status'] ); ?>"><?php echo esc_html( ucfirst( $r['status'] ) ); ?></span></td>
		<td><?php if ( in_array( $r['status'], [ 'pending', 'confirmed' ], true ) ) : ?>
			<form method="post" class="cic-act"><?php wp_nonce_field( 'cic_adv_act' ); ?><input type="hidden" name="req" value="<?php echo (int) $r['id']; ?>">
				<input type="text" name="reply" placeholder="Optional note to them" style="width:100%;margin-bottom:6px">
				<?php if ( $r['status'] === 'pending' ) :
?><button class="button button-primary" name="cic_adv_act" value="confirm">Confirm + send invite</button> <button class="button" name="cic_adv_act" value="decline">Decline</button><?php endif; ?>
				<?php if ( $r['status'] === 'confirmed' ) :
?><button class="button" name="cic_adv_act" value="cancel">Cancel appointment</button><?php endif; ?>
			</form>
		<?php else :
echo '—';
endif; ?></td></tr>
	<?php endforeach; ?></tbody></table>
	<?php endif; ?>

	<?php endif; if ( $part !== 'requests' ) : ?>
	<h2 class="title" style="margin-top:32px">Settings</h2>
	<?php if ( ! trim( $o['feed'] ) ) : ?>
	<div class="notice notice-warning inline"><p><strong>Add the adviser’s calendar to show open times.</strong> In Outlook on the web: Settings › Calendar › Shared calendars › Publish a calendar, choose “Can view when I’m busy”, then copy the ICS link into <em>Calendar feed</em> below. Until then, the Career advising page says times are unavailable<?php echo $o['backup'] ? ' and offers the backup link' : ''; ?>.</p></div>
	<?php endif; ?>
	<form method="post" action="options.php"><?php settings_fields( 'cic_adv' ); ?>
	<table class="form-table" role="presentation">
		<tr><th scope="row"><label for="cic-feed">Calendar feed</label></th><td>
			<input id="cic-feed" type="url" class="code" style="width:100%;max-width:720px" name="cic_adv[feed]" value="<?php echo esc_attr( $o['feed'] ); ?>">
			<p class="description">Your published Outlook calendar's ICS link (Outlook › Settings › Calendar › Shared calendars › Publish, "Can view when I'm busy").</p>
			<p><?php
				if ( $log ) {
echo cic_status_line( ! empty( $log['ok'] ), $log['msg'] ) . ' <span class="description">· checked ' . esc_html( wp_date( 'M j, g:i a', $log['time'] ) ) . '</span>';
				} else {
echo '<span class="description">Not checked yet.</span>';
				}
			?></p></td></tr>
		<tr><th scope="row"><label for="cic-cache">Refresh every</label></th><td><input id="cic-cache" type="number" min="2" max="1440" name="cic_adv[cache]" value="<?php echo (int) $o['cache']; ?>" style="width:80px"> minutes <span class="description">A background task also refreshes it every 5 minutes.</span></td></tr>
		<tr><th scope="row">Statuses that block time</th><td><?php foreach ( [
	'BUSY'             => 'Busy',
	'OOF'              => 'Away (out of office)',
	'TENTATIVE'        => 'Tentative',
	'WORKINGELSEWHERE' => 'Working elsewhere',
] as $k => $l ) {
echo '<label style="margin-right:16px"><input type="checkbox" name="cic_adv[block][]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, (array) $o['block'], true ), true, false ) . '> ' . esc_html( $l ) . '</label>';} ?><p class="description">Free time on your calendar never blocks.</p></td></tr>
		<tr><th scope="row">Weekly hours</th><td><table class="cic-hours">
			<?php foreach ( $days as $n => $label ) {
echo '<tr><td style="padding:3px 12px 3px 0;vertical-align:top">' . esc_html( $label ) . '</td><td style="padding:3px 0"><input type="text" class="cic-hours-text" name="cic_adv[hours][' . (int) $n . ']" value="' . esc_attr( $o['hours'][ $n ] ?? '' ) . '" placeholder="Not bookable" style="width:280px" aria-label="' . esc_attr( $label . ' hours' ) . '"></td></tr>';} ?>
			</table><p class="description cic-hours-help">One or more ranges per day, e.g. <code>9:00-12:00, 1pm-4pm</code>. Leave a day empty to close it.</p>
			<script>
			/* The hours as time pickers: each day's ranges, with Add a range / Remove; they write the same text the box above holds. */
			(function () {
				var ranges = window.cicAdvRanges || function (s) {
					return String(s || '').split(/[,;]+/).map(function (p) {
						var m = p.trim().match(/(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\s*[-–—to ]+\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)?/i);
						if (!m) return null;
						var t = function (h, mi, ap) { h = +h; mi = +(mi || 0); ap = (ap || '').toLowerCase(); if (ap === 'pm' && h < 12) h += 12; if (ap === 'am' && h === 12) h = 0; return ('0' + h).slice(-2) + ':' + ('0' + mi).slice(-2); };
						return [t(m[1], m[2], m[3]), t(m[4], m[5], m[6])];
					}).filter(Boolean);
				};
				document.querySelectorAll('.cic-hours-text').forEach(function (inp) {
					var box = document.createElement('div'); box.className = 'cic-hours-grid';
					var write = function () {
						inp.value = Array.prototype.map.call(box.querySelectorAll('.cic-hr'), function (r) { var a = r.querySelector('.a').value, b = r.querySelector('.b').value; return a && b ? a + '-' + b : ''; }).filter(Boolean).join(', ');
					};
					var add = function (a, b) {
						var r = document.createElement('div'); r.className = 'cic-hr';
						r.innerHTML = '<input type="time" class="a" step="900"> to <input type="time" class="b" step="900"> <button type="button" class="button-link">Remove</button>';
						r.querySelector('.a').value = a || '09:00'; r.querySelector('.b').value = b || '12:00';
						r.querySelectorAll('input').forEach(function (x) { x.setAttribute('aria-label', inp.getAttribute('aria-label') + (x.className === 'a' ? ' from' : ' to')); x.addEventListener('change', write); });
						r.querySelector('button').addEventListener('click', function () { r.remove(); write(); });
						box.insertBefore(r, more);
					};
					var more = document.createElement('button'); more.type = 'button'; more.className = 'button-link'; more.textContent = 'Add a range';
					more.addEventListener('click', function () { add(); write(); });
					box.appendChild(more);
					ranges(inp.value).forEach(function (x) { add(x[0], x[1]); });
					inp.type = 'hidden'; inp.parentNode.appendChild(box);
				});
				var h = document.querySelector('.cic-hours-help'); if (h) h.textContent = 'Add a range for each block of time you’re available that day; add a second one for a break. A day with no ranges is closed.';
			})();
			</script></td></tr>
		<tr><th scope="row"><label for="cic-blocked">Blocked dates</label></th><td><textarea id="cic-blocked" name="cic_adv[blocked]" rows="4" cols="40" placeholder="2026-11-25 to 2026-11-29"><?php echo esc_textarea( $o['blocked'] ); ?></textarea><p class="description">Holidays, breaks, travel. One per line: a date (<code>2026-12-24</code>) or a range (<code>2026-12-21 to 2027-01-04</code>).</p></td></tr>
		<tr><th scope="row">Appointments</th><td>
			<label>Length <input type="number" name="cic_adv[length]" value="<?php echo (int) $o['length']; ?>" min="10" max="240" style="width:70px"> min</label> &nbsp;
			<label>Start every <input type="number" name="cic_adv[step]" value="<?php echo (int) $o['step']; ?>" min="5" max="240" style="width:70px"> min</label> &nbsp;
			<label>Buffer <input type="number" name="cic_adv[buffer]" value="<?php echo (int) $o['buffer']; ?>" min="0" max="120" style="width:70px"> min before and after</label><br><br>
			<label>Lead time <input type="number" name="cic_adv[lead]" value="<?php echo (int) $o['lead']; ?>" min="0" max="336" style="width:70px"> hours</label> &nbsp;
			<label>Show the next <input type="number" name="cic_adv[window]" value="<?php echo (int) $o['window']; ?>" min="1" max="60" style="width:70px"> days</label> &nbsp;
			<label>Daily limit <input type="number" name="cic_adv[daily]" value="<?php echo (int) $o['daily']; ?>" min="0" max="50" style="width:70px"> <span class="description">(0 = none)</span></label></td></tr>
		<tr><th scope="row">Unanswered requests</th><td><label>Release after <input type="number" name="cic_adv[expiry]" value="<?php echo (int) $o['expiry']; ?>" min="1" max="336" style="width:70px"> hours</label>, or <label><input type="number" name="cic_adv[release]" value="<?php echo (int) $o['release']; ?>" min="0" max="72" style="width:60px"> hours before the slot</label>, whichever comes first.</td></tr>
		<tr><th scope="row">Meeting format</th><td>
			<label><input type="checkbox" name="cic_adv[in_person]" value="1"<?php checked( $o['in_person'] ); ?>> In person at</label> <input type="text" name="cic_adv[room]" aria-label="In person at" value="<?php echo esc_attr( $o['room'] ); ?>" style="width:320px"><br><br>
			<label><input type="checkbox" name="cic_adv[virtual]" value="1"<?php checked( $o['virtual'] ); ?>> Virtual, using</label> <input type="url" name="cic_adv[vlink]" value="<?php echo esc_attr( $o['vlink'] ); ?>" placeholder="Your personal Teams or Zoom meeting link" style="width:420px">
			<p class="description">A new Teams meeting can't be created without a Microsoft login, so virtual meetings use this fixed link.</p></td></tr>
		<tr><th scope="row"><label for="cic-topics">Topics</label></th><td><textarea id="cic-topics" name="cic_adv[topics]" rows="6" cols="40"><?php echo esc_textarea( $o['topics'] ); ?></textarea><p class="description">One per line. Students pick one.</p></td></tr>
		<tr><th scope="row"><label for="cic-mtopics">Meeting topics</label></th><td><textarea id="cic-mtopics" name="cic_adv[mtopics]" rows="6" cols="40"><?php echo esc_textarea( $o['mtopics'] ); ?></textarea><p class="description">One per line. Employer partners, community partners and alumni pick one when they book a meeting.</p></td></tr>
		<tr><th scope="row">Who can book</th><td><label><input type="checkbox" name="cic_adv[illinois]" value="1"<?php checked( $o['illinois'] ); ?>> Only @illinois.edu email addresses</label><p class="description">For career advising. Meetings take any email address, since only signed-in partners and alumni can book them.</p></td></tr>
		<tr><th scope="row">Email</th><td>
			<label>Adviser name <input type="text" name="cic_adv[adviser]" value="<?php echo esc_attr( $o['adviser'] ); ?>" style="width:220px"></label><br><br>
			<label>Send requests to <input type="email" name="cic_adv[notify]" value="<?php echo esc_attr( $o['notify'] ); ?>" style="width:300px"></label><br><br>
			<label>Invites come from <input type="text" name="cic_adv[from_name]" value="<?php echo esc_attr( $o['from_name'] ); ?>" style="width:220px"></label>
			<input type="email" name="cic_adv[from_email]" value="<?php echo esc_attr( $o['from_email'] ); ?>" placeholder="shared or site mailbox, e.g. careers@illinois.edu" style="width:320px">
			<p class="description">Leave empty to use Settings › Email › Emails come from. It can be your own address: students then get the invite from you, and you get an "add to calendar" copy. Your mail relay must be allowed to send as this address.</p></td></tr>
		<tr><th scope="row"><label for="cic-backup">Backup link</label></th><td><input id="cic-backup" type="url" class="code" style="width:100%;max-width:720px" name="cic_adv[backup]" value="<?php echo esc_attr( $o['backup'] ); ?>"><p class="description">Shown to students if the calendar can't be read: your Bookings page.</p></td></tr>
		<tr><th scope="row">Privacy</th><td><label>Delete requests <input type="number" name="cic_adv[retention]" value="<?php echo (int) $o['retention']; ?>" min="0" max="3650" style="width:80px"> days after the appointment</label> <span class="description">(0 = keep)</span></td></tr>
	</table>
	<?php submit_button( 'Save settings' ); ?></form>
	<p style="display:flex;gap:8px;flex-wrap:wrap">
		<form method="post" style="display:inline"><?php wp_nonce_field( 'cic_adv_refresh' ); ?><input type="hidden" name="cic_adv_refresh" value="1"><?php submit_button( 'Refresh calendar now', 'secondary', 'submit', false ); ?></form>
		<form method="post" style="display:inline"><?php wp_nonce_field( 'cic_adv_test' ); ?><input type="hidden" name="cic_adv_test" value="1"><?php submit_button( 'Send me a test invite', 'secondary', 'submit', false ); ?></form>
	</p>
	<?php endif; ?>
	</div>
	<?php
}
