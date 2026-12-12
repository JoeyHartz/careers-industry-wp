<?php
/**
 * Event sign-ups: any approved account can sign up for an upcoming Event on the site.
 * Each Event can have a sign-up limit, set in its Details box (Events › All events). When it's full,
 * people join a waitlist and move up automatically when a spot opens. Confirmations go out right away; reminders
 * go out the day before through the mail queue; check-in happens in Events › Sign-ups and check-in.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Test event: lets Administrators and site test accounts try sign-ups when the real calendar is quiet ---------- */
const CIC_TEST_EVENT_TITLE = 'Test event (only you can see this)';
function cic_test_event_key() {
	return md5( 'cic-test-event' ); }
function cic_test_event_ts( $renew = false ) {
	$ts = (int) get_option( 'cic_test_event_ts', 0 );
	if ( $renew && $ts > time() + DAY_IN_SECONDS ) {
		return $ts;
	}
	if ( $renew || $ts < time() ) {
		$d = new DateTime( 'now', function_exists( 'cic_ev_tz' ) ? cic_ev_tz() : wp_timezone() );
		$d->modify( '+3 days' )->setTime( 16, 0 );
		$ts = $d->getTimestamp();
		update_option( 'cic_test_event_ts', $ts, false );
	}
	return $ts;
}
function cic_test_event_visible() {
	if ( empty( cic_acct_opts()['test'] ) || ! is_user_logged_in() ) {
		return false;
	}
	$uid = get_current_user_id();
	// Administrators, and site test accounts (made under Users › Add New): not NetID people, partners or alumni
	return cic_is_admin_user( get_userdata( $uid ) ) || ( ! get_user_meta( $uid, 'shibboleth_account', true ) && ! ( function_exists( 'cic_is_external' ) && cic_is_external( $uid ) ) );
}
add_filter(
	'cic_events_for_site',
	function ( $out ) {
		if ( ! cic_test_event_visible() ) {
			return $out;
		}
		$ts    = cic_test_event_ts();
		$tz    = function_exists( 'cic_ev_tz' ) ? cic_ev_tz() : wp_timezone();
		$out[] = [
			'id'     => cic_test_event_key(),
			'date'   => wp_date( 'Y-m-d', $ts, $tz ),
			'ts'     => $ts,
			'time'   => '4 pm–5 pm',
			't'      => CIC_TEST_EVENT_TITLE,
			'loc'    => 'Art & Design Building',
			'desc'   => 'A pretend event for trying sign-ups, the waitlist, reminders and check-in. Students with a NetID don’t see it.',
			'aud'    => 'SP',
			'page'   => 'workshops',
			'type'   => 'workshop',
			'url'    => '',
			'img'    => '',
			'series' => false,
			'rev'    => '',
			'signup' => cic_signup_enabled( cic_test_event_key() ),
			'end'    => $ts + HOUR_IN_SECONDS,
			'on'     => false,
		];
		usort( $out, fn( $a, $b ) => $a['ts'] <=> $b['ts'] );
		return $out;
	}
);

/** Sign-up limit for an event key (0 = no limit). */
function cic_signup_cap( $key ) {
	if ( $key === cic_test_event_key() ) {
		return max( 0, (int) cic_acct_opts()['test_cap'] );
	}
	$ev = cic_event_by_key( (string) $key );
	return $ev ? cic_event_facts( $ev->ID )['cap'] : 0;
}

/** Whether sign-ups are open for an event key ('off' hides the button). */
function cic_signup_enabled( $key ) {
	if ( $key === cic_test_event_key() ) {
		return empty( cic_acct_opts()['test_off'] );
	}
	$ev = cic_event_by_key( (string) $key );
	return $ev && cic_event_facts( $ev->ID )['signup'];
}

/** Find an upcoming site event by key + start time. */
function cic_signup_event( $key, $ts ) {
	foreach ( (array) cic_events_for_site() as $e ) {
		if ( $e['id'] === $key && (int) $e['ts'] === (int) $ts ) {
			return $e;
		}
	}
	return null;
}

function cic_signup_counts( $key, $ts ) {
	global $wpdb;
	$t    = cic_acct_tables()['signups'];
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) n FROM $t WHERE event_key = %s AND event_ts = %d GROUP BY status", $key, $ts ) );
	$out  = [
		'confirmed' => 0,
		'waitlist'  => 0,
	];
	foreach ( (array) $rows as $r ) {
		if ( isset( $out[ $r->status ] ) ) {
			$out[ $r->status ] = (int) $r->n;
		}
	}
	return $out;
}

function cic_signup_get( $key, $ts, $uid ) {
	global $wpdb;
	$t = cic_acct_tables()['signups'];
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE event_key = %s AND event_ts = %d AND user_id = %d", $key, $ts, $uid ) );
}

/** How many live sign-ups (confirmed or waitlist) an event key has, at any start. */
function cic_signup_live( string $key ): int {
	global $wpdb;
	$t = cic_acct_tables()['signups'];
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE event_key = %s AND status IN ('confirmed','waitlist')", $key ) );
}

/**
 * An Event's sign-ups follow it: every row of $key at $old_ts (any status) moves to $new_ts, and every row of $key at
 * $new_ts gets the copies from $copy (title, when, loc); $rearm sets reminded back to 0 on the live ones (P3). With
 * $old_ts === $new_ts only the copies are refreshed. Holds the sign-up lock of both starts (in ascending order, so two
 * moves never wait on each other) and clears the list cache before letting go, so a sign-up waiting on the old start
 * finds no Event there. All of it is one transaction: it happens whole or not at all.
 * Returns the rows touched, or -1 when nothing was changed: a lock could not be had (each is waited on for up to 10 s) or
 * a write failed and was rolled back. On -1 the rows are all still at $old_ts with their old copies, so the caller must not
 * act as if they moved (retry, or refuse the save and say so).
 */
function cic_signup_move( string $key, int $old_ts, int $new_ts, array $copy, bool $rearm ): int {
	$starts = array_unique( [ $old_ts, $new_ts ] );
	sort( $starts );
	$held = [];
	foreach ( $starts as $ts ) {
		$lock = 'signup_' . md5( $key . '|' . $ts );
		if ( ! cic_lock( $lock, 10 ) ) {
			foreach ( array_reverse( $held ) as $h ) {
				cic_unlock( $h );
			}
			return -1;
		}
		$held[] = $lock;
	}
	try {
		$n = cic_signup_move_locked( $key, $old_ts, $new_ts, $copy, $rearm );
		if ( $n >= 0 && $old_ts !== $new_ts ) {
			cic_ev_site_bust();
		}
		return $n;
	} finally {
		foreach ( array_reverse( $held ) as $h ) {
			cic_unlock( $h );
		}
	}
}

function cic_signup_move_locked( string $key, int $old_ts, int $new_ts, array $copy, bool $rearm ): int {
	global $wpdb;
	$t    = cic_acct_tables()['signups'];
	$now  = current_time( 'mysql', true );
	$rank = fn( $r ) => [
		'confirmed' => 2,
		'waitlist'  => 1,
	][ $r->status ] ?? 0;
	$undo = function () use ( $wpdb ) {
		$wpdb->query( 'ROLLBACK' );
		return -1;
	};
	$gone = 0;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table, under its sign-up locks
	$wpdb->query( 'START TRANSACTION' );
	if ( $old_ts !== $new_ts ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE event_key = %s AND event_ts = %d ORDER BY id ASC", $key, $old_ts ) ) as $r ) {
			// the same person already has a row at the new start (the Event was moved back while they signed up again):
			// one row stays, the live one (the one already there when both are, or neither is). Both being confirmed can
			// leave more confirmed than the limit, which removes nobody (P4).
			$there = cic_signup_get( $key, $new_ts, (int) $r->user_id );
			if ( $there ) {
				if ( false === $wpdb->delete( $t, [ 'id' => (int) ( $rank( $r ) > $rank( $there ) ? $there->id : $r->id ) ] ) ) {
					return $undo();
				}
				++$gone;
			}
		}
		// one statement moves the rest; with each person's second row gone it cannot meet the unique key
		if ( false === $wpdb->query( $wpdb->prepare( "UPDATE $t SET event_ts = %d, updated = %s WHERE event_key = %s AND event_ts = %d", $new_ts, $now, $key, $old_ts ) ) ) {
			return $undo();
		}
	}
	$sql = "UPDATE $t SET event_title = %s, event_when = %s, event_loc = %s, updated = %s WHERE event_key = %s AND event_ts = %d";
	if ( false === $wpdb->query( $wpdb->prepare( $sql, mb_substr( (string) ( $copy['title'] ?? '' ), 0, 255 ), mb_substr( (string) ( $copy['when'] ?? '' ), 0, 120 ), mb_substr( (string) ( $copy['loc'] ?? '' ), 0, 255 ), $now, $key, $new_ts ) ) ) {
		return $undo();
	}
	if ( $rearm && false === $wpdb->query( $wpdb->prepare( "UPDATE $t SET reminded = 0 WHERE event_key = %s AND event_ts = %d AND status IN ('confirmed','waitlist')", $key, $new_ts ) ) ) {
		return $undo();
	}
	$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE event_key = %s AND event_ts = %d", $key, $new_ts ) );
	if ( false === $wpdb->query( 'COMMIT' ) ) {
		return $undo();
	}
	// phpcs:enable
	return $n + $gone;
}

/** The user's live sign-ups as { "key:ts": "confirmed"|"waitlist" } for the site script. */
function cic_signup_map( $uid ) {
	global $wpdb;
	$t    = cic_acct_tables()['signups'];
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT event_key, event_ts, status FROM $t WHERE user_id = %d AND status IN ('confirmed','waitlist') AND event_ts > %d", $uid, time() - DAY_IN_SECONDS ) );
	$out  = [];
	foreach ( (array) $rows as $r ) {
		$out[ $r->event_key . ':' . $r->event_ts ] = $r->status;
	}
	return (object) $out;
}

/** The user's sign-ups for the dashboard, soonest first. */
function cic_signup_list( $uid ) {
	global $wpdb;
	$t    = cic_acct_tables()['signups'];
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE user_id = %d AND status IN ('confirmed','waitlist') ORDER BY event_ts ASC", $uid ) );
	$out  = [];
	foreach ( (array) $rows as $r ) {
		$pos = 0;
		if ( $r->status === 'waitlist' ) {
			// the waitlist's order is when each joined (signing up again reuses the person's old row, with a new created)
			$pos = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE event_key = %s AND event_ts = %d AND status = 'waitlist' AND ( created < %s OR ( created = %s AND id < %d ) )", $r->event_key, $r->event_ts, $r->created, $r->created, $r->id ) );
		}
		$out[] = [
			'key'       => $r->event_key,
			'ts'        => (int) $r->event_ts,
			'title'     => $r->event_title,
			'when'      => $r->event_when,
			'loc'       => $r->event_loc,
			'status'    => $r->status,
			'position'  => $pos,
			'past'      => (int) $r->event_ts < time() - 6 * HOUR_IN_SECONDS,
			'checkedIn' => ! empty( $r->checked_in ),
		];
	}
	return $out;
}

function cic_signup_when( $e ) {
	return wp_date( 'l, F j', (int) $e['ts'], cic_ev_tz() ) . ( $e['time'] ? ' · ' . $e['time'] : '' );
}

/** Sign up. Returns ['status' => confirmed|waitlist, 'position' => n] or WP_Error. */
function cic_signup_add( $uid, $key, $ts ) {
	// the capacity count and the write (or the waitlist move-up) must not interleave with another sign-up for the same event
	$lock = 'signup_' . md5( $key . '|' . (int) $ts );
	if ( ! cic_lock( $lock, 10 ) ) {
		return new WP_Error( 'cic_signup', 'Lots of sign-ups right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		$res = cic_signup_add_locked( $uid, $key, $ts );
	} finally {
		cic_unlock( $lock );
	}
	// the email goes once the lock is let go, so others signing up for the Event don't wait on the mail server (P5)
	if ( is_array( $res ) && isset( $res['mail'] ) ) {
		cic_signup_mail( ...$res['mail'] );
		unset( $res['mail'] );
		// one named event for a new sign-up (never an existing row, which has no 'mail', or the test Event); queued, sent from cron
		if ( ! function_exists( 'cic_test_event_key' ) || cic_test_event_key() !== $key ) {
			$post = cic_event_by_key( (string) $key );
			cic_analytics_capture(
				'event_signed_up',
				(int) $uid,
				[
					'event_type' => $post ? (string) cic_event_facts( (int) $post->ID )['type'] : '',
					'waitlisted' => 'waitlist' === ( $res['status'] ?? '' ),
				]
			);
		}
	}
	return $res;
}

/**
 * Whether a sign-up for $key at $ts can be taken now, and what its row keeps of the event (title, when, loc), or the
 * WP_Error that refuses it. Called under the sign-up lock of that start, which a move, a cancel and a promotion also take.
 * An Event is read itself (its state, sign-up and stored start), never from the cached list, which can be up to ten
 * minutes behind a save; the test event lives only in the list.
 *
 * @return array{title: string, when: string, loc: string}|WP_Error
 */
function cic_signup_open_copy( string $key, int $ts ) {
	$closed = new WP_Error( 'cic_signup', 'That event isn’t open for sign-up.', [ 'status' => 404 ] );
	if ( cic_test_event_key() === $key ) {
		$e = cic_signup_event( $key, $ts );
		if ( ! $e ) {
			return $closed;
		}
		$why = (int) $e['ts'] < time() ? 'started' : ( cic_signup_enabled( $key ) ? '' : 'off' );
		$out = [
			'title' => (string) $e['t'],
			'when'  => cic_signup_when( $e ),
			'loc'   => (string) $e['loc'],
		];
	} else {
		$ev = cic_event_by_key( $key );
		if ( ! $ev || '' !== (string) $ev->post_password ) { // S2: an Event with a password takes no sign-ups (its own password, whoever asks)
			return $closed;
		}
		$f   = cic_event_facts( (int) $ev->ID );
		$now = time();
		$why = cic_event_signup_refusal( cic_event_state( (string) $ev->post_status, $f['end'], $now, $f['cancelled'] > 0 ), $f['signup'], $f['start'], $ts, $now );
		$out = cic_event_signup_copy( (string) $ev->post_title, $f, $now, cic_ev_tz() );
	}
	if ( 'started' === $why ) {
		return new WP_Error( 'cic_signup', 'That event has already started.', [ 'status' => 409 ] );
	}
	if ( 'off' === $why ) {
		return new WP_Error( 'cic_signup', 'Sign-ups aren’t open for this event.', [ 'status' => 409 ] );
	}
	return '' === $why ? $out : $closed;
}

function cic_signup_add_locked( $uid, $key, $ts ) {
	global $wpdb;
	$t = cic_acct_tables()['signups'];
	if ( cic_user_status( $uid ) !== 'approved' ) {
		return new WP_Error( 'cic_signup', 'Your account needs approval before you can sign up for events.', [ 'status' => 403 ] );
	}
	if ( function_exists( 'cic_can' ) && ! cic_can( $uid, 'events' ) ) {
		return new WP_Error( 'cic_signup', 'Your account can’t sign up for events. Contact Industry Relations.', [ 'status' => 403 ] );
	}
	$copy = cic_signup_open_copy( (string) $key, (int) $ts );
	if ( is_wp_error( $copy ) ) {
		return $copy;
	}
	$cur = cic_signup_get( $key, $ts, $uid );
	if ( $cur && in_array( $cur->status, [ 'confirmed', 'waitlist' ], true ) ) {
		return [
			'status'   => $cur->status,
			'position' => 0,
		];
	}
	$cap    = cic_signup_cap( $key );
	$c      = cic_signup_counts( $key, $ts );
	$status = ( $cap && $c['confirmed'] >= $cap ) ? 'waitlist' : 'confirmed';
	$now    = current_time( 'mysql', true );
	$row    = [
		'event_key'   => $key,
		'event_ts'    => (int) $ts,
		'event_title' => mb_substr( $copy['title'], 0, 255 ),
		'event_when'  => mb_substr( $copy['when'], 0, 120 ),
		'event_loc'   => mb_substr( $copy['loc'], 0, 255 ),
		'user_id'     => $uid,
		'status'      => $status,
		'reminded'    => 0,
		'updated'     => $now,
	];
	if ( $cur ) {
		$saved = $wpdb->update(
			$t,
			$row + [
				'created'    => $now,
				'checked_in' => null,
			],
			[ 'id' => $cur->id ]
		);
	} else {
		$saved = $wpdb->insert( $t, $row + [ 'created' => $now ] );
	}
	if ( false === $saved ) {
		return new WP_Error( 'cic_signup', 'Your sign-up couldn’t be saved. Please try again.', [ 'status' => 500 ] );
	}
	cic_log( 'signup', $uid, $copy['title'] . ' (' . $copy['when'] . ')' . ( $status === 'waitlist' ? ', waitlist' : '' ) );
	$pos = $status === 'waitlist' ? $c['waitlist'] + 1 : 0;
	return [
		'status'   => $status,
		'position' => $pos,
		'mail'     => [ $uid, $row, $status === 'confirmed' ? 'confirmed' : 'waitlist', $pos ], // cic_signup_add() sends it after the lock
	];
}

/** Cancel a sign-up; the first person on the waitlist moves up. */
function cic_signup_cancel( $uid, $key, $ts ) {
	// the capacity count and the write (or the waitlist move-up) must not interleave with another sign-up for the same event
	$lock = 'signup_' . md5( $key . '|' . (int) $ts );
	if ( ! cic_lock( $lock, 10 ) ) {
		return new WP_Error( 'cic_signup', 'Lots of sign-ups right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	$mails = [];
	try {
		$res = cic_signup_cancel_locked( $uid, $key, $ts, $mails );
	} finally {
		cic_unlock( $lock );
	}
	foreach ( $mails as $m ) { // whoever moved up is emailed once the lock is let go (P5)
		cic_signup_mail( ...$m );
	}
	return $res;
}

/** Cancel under the sign-up lock; the emails to whoever moved up are added to $mails for the caller to send after it. */
function cic_signup_cancel_locked( $uid, $key, $ts, array &$mails ) {
	global $wpdb;
	$t   = cic_acct_tables()['signups'];
	$cur = cic_signup_get( $key, $ts, $uid );
	if ( ! $cur || ! in_array( $cur->status, [ 'confirmed', 'waitlist' ], true ) ) {
		return true;
	}
	$done = $wpdb->update(
		$t,
		[
			'status'  => 'cancelled',
			'updated' => current_time( 'mysql', true ),
		],
		[ 'id' => $cur->id ]
	);
	if ( false === $done ) {
		return new WP_Error( 'cic_signup', 'Your sign-up couldn’t be cancelled. Please try again.', [ 'status' => 500 ] );
	}
	cic_log( 'signup_cancel', $uid, $cur->event_title );
	if ( $cur->status === 'confirmed' ) {
		cic_signup_promote( $key, $ts, $mails );
	}
	return true;
}

/**
 * Promote from the waitlist of $key at $ts under the sign-up lock a sign-up or a cancel takes (Q12), and email whoever
 * moved up once it's let go (P5). For a place freed outside the lock (an account deleted or erased). When the lock can't
 * be had in 10 seconds nothing moves up now; the next cancel or save of the Event promotes.
 */
function cic_signup_promote_now( $key, $ts ) {
	$lock = 'signup_' . md5( $key . '|' . (int) $ts );
	if ( ! cic_lock( $lock, 10 ) ) {
		return;
	}
	$mails = [];
	try {
		cic_signup_promote( $key, (int) $ts, $mails );
	} finally {
		cic_unlock( $lock );
	}
	foreach ( $mails as $m ) {
		cic_signup_mail( ...$m );
	}
}

/**
 * Move people up from the waitlist while there's room. Called under the sign-up lock of that start. With $mails, the
 * "promoted" emails are added to it for the caller to send after the lock; without, they're sent straight away.
 */
function cic_signup_promote( $key, $ts, ?array &$mails = null ) {
	global $wpdb;
	$t = cic_acct_tables()['signups'];
	if ( (int) $ts < time() ) {
		return;
	}
	$cap = cic_signup_cap( $key );
	$c   = cic_signup_counts( $key, $ts );
	while ( ( ! $cap || $c['confirmed'] < $cap ) && $c['waitlist'] > 0 ) {
		$next = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE event_key = %s AND event_ts = %d AND status = 'waitlist' ORDER BY created ASC, id ASC LIMIT 1", $key, $ts ) ); // first to join, as cic_signup_list() counts
		if ( ! $next ) {
			break;
		}
		$done = $wpdb->update(
			$t,
			[
				'status'  => 'confirmed',
				'updated' => current_time( 'mysql', true ),
			],
			[ 'id' => $next->id ]
		);
		if ( false === $done ) {
			break; // not moved up, so nobody is told they were
		}
		cic_log( 'waitlist_promoted', $next->user_id, $next->event_title );
		if ( null === $mails ) {
			cic_signup_mail( $next->user_id, (array) $next, 'promoted' );
		} else {
			$mails[] = [ $next->user_id, (array) $next, 'promoted' ];
		}
		$c['confirmed']++;
		$c['waitlist']--;
	}
}

cic_email_def(
	'event_confirmed',
	[
		'group'   => 'Events',
		'label'   => 'Signed up (to the person)',
		'to'      => 'The person who signed up',
		'subject' => 'You’re signed up: {event_title}',
		'body'    => "# You’re signed up.\n\nHi {first}, your spot is saved.\n\n{event}\n\nCan’t make it? Cancel from your account so someone else can have your spot.\n\n[Your sign-ups]({signups_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'event'       => 'The event’s name, time and place',
			'event_title' => 'The event’s name',
			'event_when'  => 'When it is',
			'event_loc'   => 'Where it is, if set',
			'signups_url' => 'Their sign-ups in their account',
		],
		'sample'  => [
			'first'       => 'Ada',
			'event'       => 'Portfolio Night · Thu, Dec 3 · 6–8 pm · Art + Design 140',
			'event_title' => 'Portfolio Night',
			'event_when'  => 'Thu, Dec 3 · 6–8 pm',
			'event_loc'   => 'Art + Design 140',
			'signups_url' => home_url( '/account/#events' ),
		],
	]
);
cic_email_def(
	'event_waitlist',
	[
		'group'   => 'Events',
		'label'   => 'On the waitlist (to the person)',
		'to'      => 'The person who signed up',
		'subject' => 'Waitlist: {event_title}',
		'body'    => "# You’re on the waitlist.\n\nHi {first}, this event is full, so you’re number {position} on the waitlist. If a spot opens, you’ll move up automatically and we’ll email you.\n\n{event}\n\nYou can leave the waitlist from your account.\n\n[Your sign-ups]({signups_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'position'    => 'Their place on the waitlist',
			'event'       => 'The event’s name, time and place',
			'event_title' => 'The event’s name',
			'event_when'  => 'When it is',
			'event_loc'   => 'Where it is, if set',
			'signups_url' => 'Their sign-ups in their account',
		],
		'sample'  => [
			'first'       => 'Ada',
			'position'    => '3',
			'event'       => 'Portfolio Night · Thu, Dec 3 · 6–8 pm · Art + Design 140',
			'event_title' => 'Portfolio Night',
			'event_when'  => 'Thu, Dec 3 · 6–8 pm',
			'event_loc'   => 'Art + Design 140',
			'signups_url' => home_url( '/account/#events' ),
		],
	]
);
cic_email_def(
	'event_promoted',
	[
		'group'   => 'Events',
		'label'   => 'Off the waitlist (to the person)',
		'to'      => 'The person who signed up',
		'subject' => 'You’re in: {event_title}',
		'body'    => "# A spot opened up. You’re in.\n\nHi {first}, someone cancelled, so you’ve moved off the waitlist and your spot is saved.\n\n{event}\n\nCan’t make it? Cancel from your account so someone else can have your spot.\n\n[Your sign-ups]({signups_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'event'       => 'The event’s name, time and place',
			'event_title' => 'The event’s name',
			'event_when'  => 'When it is',
			'event_loc'   => 'Where it is, if set',
			'signups_url' => 'Their sign-ups in their account',
		],
		'sample'  => [
			'first'       => 'Ada',
			'event'       => 'Portfolio Night · Thu, Dec 3 · 6–8 pm · Art + Design 140',
			'event_title' => 'Portfolio Night',
			'event_when'  => 'Thu, Dec 3 · 6–8 pm',
			'event_loc'   => 'Art + Design 140',
			'signups_url' => home_url( '/account/#events' ),
		],
	]
);
cic_email_def(
	'event_reminder',
	[
		'group'   => 'Events',
		'label'   => 'Reminder the day before (to the person)',
		'to'      => 'The person who signed up (when Settings › Accounts › Reminders is on)',
		'subject' => 'Tomorrow: {event_title}',
		'body'    => "# See you tomorrow.\n\nHi {first}, a reminder about tomorrow.\n\n{event}\n\nCan’t make it? Cancel from your account so someone else can have your spot.\n\n[Your sign-ups]({signups_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'event'       => 'The event’s name, time and place',
			'event_title' => 'The event’s name',
			'event_when'  => 'When it is',
			'event_loc'   => 'Where it is, if set',
			'signups_url' => 'Their sign-ups in their account',
		],
		'sample'  => [
			'first'       => 'Ada',
			'event'       => 'Portfolio Night · Thu, Dec 3 · 6–8 pm · Art + Design 140',
			'event_title' => 'Portfolio Night',
			'event_when'  => 'Thu, Dec 3 · 6–8 pm',
			'event_loc'   => 'Art + Design 140',
			'signups_url' => home_url( '/account/#events' ),
		],
	]
);
cic_email_def(
	'event_changed',
	[
		'group'   => 'Events',
		'label'   => 'Time or place changed (to the person)',
		'to'      => 'Everyone signed up or on the waitlist',
		'subject' => 'Changed: {event_title}',
		'body'    => "# The time or place has changed.\n\nHi {first}, an event you signed up for has a new time or place. Here are the new details.\n\n{event}\n\nBefore: {old_when}\n{old_loc}\n\nCan’t make it now? Cancel from your account so someone else can have your spot.\n\n[Your sign-ups]({signups_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'event'       => 'The event’s name, new time and new place',
			'event_title' => 'The event’s name',
			'event_when'  => 'When it is now',
			'event_loc'   => 'Where it is now, if set',
			'old_when'    => 'When it was before',
			'old_loc'     => 'Where it was before, if set',
			'signups_url' => 'Their sign-ups in their account',
		],
		'sample'  => [
			'first'       => 'Ada',
			'event'       => 'Portfolio Night · Fri, Dec 4 · 6–8 pm · Art + Design 140',
			'event_title' => 'Portfolio Night',
			'event_when'  => 'Fri, Dec 4 · 6–8 pm',
			'event_loc'   => 'Art + Design 140',
			'old_when'    => 'Thu, Dec 3 · 6–8 pm',
			'old_loc'     => 'Art + Design 120',
			'signups_url' => home_url( '/account/#events' ),
		],
	]
);
cic_email_def(
	'event_cancelled',
	[
		'group'   => 'Events',
		'label'   => 'Event cancelled (to the person)',
		'to'      => 'Everyone signed up or on the waitlist',
		'subject' => 'Cancelled: {event_title}',
		'body'    => "# This event has been cancelled.\n\nHi {first}, sorry: an event you signed up for has been cancelled. There’s nothing you need to do.\n\n{event}",
		'vars'    => [
			'first'       => 'Their first name',
			'event'       => 'The event’s name, time and place',
			'event_title' => 'The event’s name',
			'event_when'  => 'When it was to be',
			'event_loc'   => 'Where it was to be, if set',
		],
		'sample'  => [
			'first'       => 'Ada',
			'event'       => 'Portfolio Night · Thu, Dec 3 · 6–8 pm · Art + Design 140',
			'event_title' => 'Portfolio Night',
			'event_when'  => 'Thu, Dec 3 · 6–8 pm',
			'event_loc'   => 'Art + Design 140',
		],
	]
);
/**
 * An email about a sign-up, as [ id, to, vars ]. $kind = confirmed | waitlist | promoted | reminder | changed | cancelled. $extra is
 * merged into the vars (changed: old_when, old_loc).
 */
function cic_signup_mail_args( $uid, $row, $kind, $pos = 0, array $extra = [] ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return null;
	}
	$card = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 16px;border-left:4px solid #FF5F05;"><tr><td style="padding:4px 0 4px 14px;">'
		. '<b style="font-size:17px;">' . esc_html( $row['event_title'] ) . '</b><br><span>' . esc_html( $row['event_when'] ) . '</span>' . ( $row['event_loc'] ? '<br><span style="color:#34476A;">' . esc_html( $row['event_loc'] ) . '</span>' : '' )
		. '</td></tr></table>';
	return [
		'event_' . $kind,
		$u->user_email,
		array_merge(
			[
				'first'       => $u->first_name ?: ( explode( ' ', (string) $u->display_name )[0] ?: 'there' ),
				'position'    => (int) $pos,
				'event'       => cic_email_block( $card ),
				'event_title' => $row['event_title'],
				'event_when'  => $row['event_when'],
				'event_loc'   => (string) $row['event_loc'],
				'signups_url' => cic_account_url() . '#events',
			],
			$extra
		),
	];
}

function cic_signup_mail( $uid, $row, $kind, $pos = 0 ) {
	$m = cic_signup_mail_args( $uid, $row, $kind, $pos );
	if ( $m && is_email( $m[1] ) ) {
		cic_email( ...$m );
	}
}

/**
 * PURE. P10: whether a sign-up's Event takes reminders. The test event always does; an Event only while Published and not
 * Cancelled, and only for a row at the Event's stored start ($at_start): a row left at a start the Event has moved from
 * is for a time nobody holds. $event_status is '' when the key is no Event's (one in the Trash included).
 */
function cic_signup_reminder_wanted( bool $is_test, string $event_status, bool $cancelled, bool $at_start ): bool {
	return $is_test || ( 'publish' === $event_status && ! $cancelled && $at_start );
}

/** Daily: queue reminders for confirmed sign-ups whose event is tomorrow (Central time) and still on (P10). */
function cic_signup_queue_reminders() {
	if ( empty( cic_acct_opts()['reminders'] ) ) {
		return;
	}
	global $wpdb;
	$t     = cic_acct_tables()['signups'];
	$tz    = cic_ev_tz();
	$start = new DateTime( 'tomorrow', $tz );
	$end   = clone $start;
	$end->modify( '+1 day' );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status = 'confirmed' AND reminded = 0 AND event_ts >= %d AND event_ts < %d", $start->getTimestamp(), $end->getTimestamp() ) );
	$evs  = []; // event key => [ is the test event, its Event's status, Cancelled, stored start ]
	foreach ( (array) $rows as $r ) {
		$k = (string) $r->event_key;
		if ( ! isset( $evs[ $k ] ) ) {
			$ev        = cic_test_event_key() === $k ? null : cic_event_by_key( $k );
			$f         = $ev ? cic_event_facts( (int) $ev->ID ) : null;
			$evs[ $k ] = [ cic_test_event_key() === $k, $ev ? (string) $ev->post_status : '', $f && $f['cancelled'] > 0, $f ? $f['start'] : 0 ];
		}
		[ $is_test, $status, $cancelled, $at ] = $evs[ $k ];
		if ( ! cic_signup_reminder_wanted( $is_test, $status, $cancelled, (int) $r->event_ts === $at ) ) {
			continue; // left unmarked: an Event published again before its day still reminds
		}
		$m = cic_signup_mail_args( $r->user_id, (array) $r, 'reminder' );
		if ( $m && is_email( $m[1] ) ) {
			cic_email_queue( ...$m );
		}
		$wpdb->update( $t, [ 'reminded' => 1 ], [ 'id' => $r->id ] );
	}
}

/** Everyone signed up for an event (Events › Sign-ups and check-in, CSV). */
function cic_signup_people( $key, $ts ) {
	global $wpdb;
	$t = cic_acct_tables()['signups'];
	// 'confirmed' sorts before 'waitlist', then first come, first served (by when each signed up: a sign-up again reuses the old row).
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE event_key = %s AND event_ts = %d AND status IN ('confirmed','waitlist') ORDER BY status ASC, created ASC, id ASC", $key, $ts ) );
}

function cic_signup_checkin( $id, $on = true ) {
	global $wpdb;
	$t = cic_acct_tables()['signups'];
	$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) );
	if ( ! $r ) {
		return;
	}
	$wpdb->update( $t, [ 'checked_in' => $on ? current_time( 'mysql', true ) : null ], [ 'id' => $id ] );
	if ( $on ) {
		cic_log( 'checked_in', $r->user_id, $r->event_title );
	}
}
