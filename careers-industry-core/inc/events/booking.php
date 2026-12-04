<?php
/**
 * Events on the site: booking. A Portfolio Reviews Event with booking on (cic_ev_booking) owns a Review Event, a row in
 * cic_rev_events whose id is the Event's key (cic_event_key(), fixed for life) and whose uid is event-<ID>. Reviewers,
 * Slots and Review Sessions hang off that row as they do off the Expo's. Its public address is the Event's own
 * (cic_rev_url()); its slug is its uid, which no Expo's or other Event's slug can be.
 *
 * B1: the row is made the first time the Event is saved, or becomes Published, with booking on. A Draft has none yet.
 * B2: the row follows its Event's words and time, keeping its ID (cic_event_rev_follow()).
 * B5: once the row has any Reviewer, Review Session or anyone on its waitlist, booking stays on and the Event Type
 * stays; with none, turning booking off deletes the row.
 */
defined( 'ABSPATH' ) || exit;

/** PURE. The uid of an Event's Review Event. */
function cic_event_rev_uid( int $event_id ): string {
	return 'event-' . $event_id;
}

/** PURE. The Event a Review Event's uid belongs to, or 0 when it isn't an Event's. */
function cic_event_rev_event_id( string $uid ): int {
	return 1 === preg_match( '/^event-(\d+)$/', $uid, $m ) ? (int) $m[1] : 0;
}

/** An Event's Review Event (the row, settings decoded, as cic_rev_event() returns it), or null when it has none. */
function cic_event_rev( int $event_id ): ?array {
	if ( $event_id <= 0 ) {
		return null;
	}
	$row = cic_rev_event( cic_event_key( $event_id ) );
	return $row && cic_event_rev_uid( $event_id ) === (string) $row['uid'] ? $row : null;
}

/**
 * PURE. What a Review Event copies from its Event: the title, place, description and page address, and whether it is all
 * day, bounded to the table's columns.
 *
 * @param array $facts The Event's facts (loc, desc, allday).
 * @return array title, loc, descr, url, allday
 */
function cic_event_rev_copy( string $title, array $facts, string $url ): array {
	return [
		'title'  => mb_substr( $title, 0, 255 ),
		'loc'    => mb_substr( (string) ( $facts['loc'] ?? '' ), 0, 255 ),
		'descr'  => (string) ( $facts['desc'] ?? '' ),
		'url'    => mb_substr( $url, 0, 500 ),
		'allday' => empty( $facts['allday'] ) ? 0 : 1,
	];
}

/**
 * B1: make an Event's Review Event when the Event is Published (not Past, not Cancelled), has booking on and has none,
 * with the Event's times and words and the default settings (cic_rev_settings_defaults(), edited on the staff Review Event
 * screen), or, for a duplicate, the booking settings it carried (_cic_ev_rev_settings, S1), which go once the row
 * exists. Its id is the primary key, so two saves at once make one row. Returns the row, or null when it should have none
 * (booking off, or not Published yet).
 */
function cic_event_rev_ensure( int $event_id ): ?array {
	$post = get_post( $event_id );
	if ( ! $post || 'ci_event' !== $post->post_type ) {
		return null;
	}
	$facts = cic_event_facts( $event_id );
	if ( ! $facts['booking'] ) {
		return null;
	}
	$row = cic_event_rev( $event_id );
	if ( $row ) {
		return $row;
	}
	if ( 'published' !== cic_event_state( (string) $post->post_status, $facts['end'], time(), $facts['cancelled'] > 0 ) ) {
		return null;
	}
	global $wpdb;
	$uid  = cic_event_rev_uid( $event_id );
	$now  = current_time( 'mysql', true );
	$set  = get_post_meta( $event_id, '_cic_ev_rev_settings', true ); // a duplicate's carried settings (S1)
	$set  = is_array( $set ) ? cic_event_duplicate_rev_settings( $set ) : [];
	$hide = $wpdb->suppress_errors( true ); // another save made it first: the primary key refuses the second
	$ok   = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
		cic_rev_tables()['events'],
		[
			'id'       => cic_event_key( $event_id ),
			'uid'      => $uid,
			'slug'     => $uid,
			'start_ts' => (int) $facts['start'],
			'end_ts'   => (int) $facts['end'],
			'status'   => 'active',
			'settings' => wp_json_encode( (object) $set ),
			'zoom'     => '',
			'created'  => $now,
			'updated'  => $now,
		] + cic_event_rev_copy( (string) $post->post_title, $facts, cic_event_url( $post ) )
	);
	$wpdb->suppress_errors( $hide );
	delete_post_meta( $event_id, '_cic_ev_rev_settings' ); // applied, or another save made the row first: never needed again
	if ( $ok ) {
		cic_log( 'rev_event', 0, 'Made the Review Event of Event #' . $event_id . ' (' . $post->post_title . ')' );
		cic_ev_site_bust();
	}
	return cic_event_rev( $event_id );
}

/**
 * PURE. Whether a change of an Event's place is told to the people booked on its Review Event (spec 41): the place,
 * trimmed, differs from the row's, the Event is Published (not a Draft, not Past, not Cancelled: $state as
 * cic_event_state() gives it) and the row is not Cancelled ($status). Otherwise the row just takes the new place.
 */
function cic_event_rev_place_told( string $was, string $now, string $state, string $status ): bool {
	return trim( $was ) !== trim( $now ) && 'published' === $state && 'cancelled' !== $status;
}

/**
 * B2: after a save of an Event that has a Review Event, the row follows it. Its words (title, description, the Event's
 * address, all day) are copied every time, and its place too unless the people booked are told of it. When its start or
 * end differ from the row's (so a row left behind catches up; $old_facts, the Event's facts before the save, are the
 * caller's record and not needed here), the row is marked moved (status, new_start, new_end, as the Expo's is) and
 * event_moved is asked at once (cic_rev_change(), under the Review Event's own lock): its Reviewers' Slots and booked
 * Review Sessions move by the same Slot of the day, its ID stays (cic_rev_next_id()), and the people booked get updated
 * invites (B3). A change of place on a Published Event that is not Past (cic_event_rev_place_told(), spec 41) is written
 * by a Session Change too, so the invites carry it: by event_moved with the time when both changed (one invite each, of
 * both), else by event_place_changed. A change between all day and set times is refused while anyone is attached
 * (cic_event_booking_refusal()); with nobody attached, and for a Cancelled row, the row just takes the new times, all day
 * and place (cic_event_rev_move_kind() 'set'), so event_moved only ever sees the same all day before and after. A row
 * left marked moved whose times are already the Event's ('none' or 'set') has the mark cleared under the Review Event's
 * lock. On a WP_Error (the Review Event stayed busy, the change was refused, or someone was attached since the save's
 * check: cic_event_allday) nothing moved and the place was not written: this save's mark (status, new_start, new_end) is
 * put back, and the caller puts the Event's time and place back as the error's data (time, place) say.
 *
 * @return true|WP_Error
 */
function cic_event_rev_follow( int $event_id, array $old_facts ) {
	$post = get_post( $event_id );
	$row  = cic_event_rev( $event_id );
	if ( ! $post || ! $row ) {
		return true;
	}
	global $wpdb;
	$t    = cic_rev_tables()['events'];
	$new  = cic_event_facts( $event_id );
	$copy = cic_event_rev_copy( (string) $post->post_title, $new, cic_event_url( $post ) );
	$kind = cic_event_rev_move_kind( $row, $copy, (int) $new['start'], (int) $new['end'] );
	if ( 'move' === $kind ) {
		unset( $copy['allday'] ); // the same before and after: the planner builds both Slot grids from it
	}
	$loc  = $copy['loc'];
	$told = 'set' !== $kind && cic_event_rev_place_told( (string) $row['loc'], $loc, cic_event_state( (string) $post->post_status, (int) $new['end'], time(), $new['cancelled'] > 0 ), (string) $row['status'] );
	if ( $told ) {
		unset( $copy['loc'] ); // written by the Session Change that tells the people booked, under the Review Event's lock
	}
	$set = array_diff_assoc( $copy, array_intersect_key( $row, $copy ) );
	if ( 'set' === $kind ) { // checked again under the Review Event's lock: nobody may have been added since the save's check
		$done = cic_rev_with_event(
			(string) $row['id'],
			function () use ( $wpdb, $t, $row, $set, $new ) {
				$n = cic_event_rev_counts( (string) $row['id'] );
				if ( ! cic_rev_is_cancelled( $row ) && $n['reviewers'] + $n['sessions'] > 0 ) {
					return new WP_Error( 'cic_event_allday', CIC_EVENT_REV_ALLDAY );
				}
				$now = cic_rev_event( (string) $row['id'] );
				$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
					$t,
					$set + [
						'start_ts' => (int) $new['start'],
						'end_ts'   => (int) $new['end'],
						'updated'  => current_time( 'mysql', true ),
					] + ( $now && 'moved' === (string) $now['status'] ? [
						'status'    => 'active',
						'new_start' => 0,
						'new_end'   => 0,
					] : [] ), // a mark a save left before it stopped
					[ 'id' => $row['id'] ]
				);
				return true;
			}
		);
		cic_ev_site_bust();
		if ( is_wp_error( $done ) && 'cic_rev_busy' === $done->get_error_code() ) { // nothing was written: the caller puts the time back
			return new WP_Error( 'cic_rev_busy', $done->get_error_message(), [ 'time' => true ] );
		}
		return $done;
	}
	if ( 'none' === $kind && 'moved' === (string) $row['status'] ) { // a mark a save left before it stopped, though the row already has the Event's times
		cic_rev_with_event(
			(string) $row['id'],
			function () use ( $wpdb, $t, $row ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
				$wpdb->query( $wpdb->prepare( "UPDATE $t SET status = 'active', new_start = 0, new_end = 0, updated = %s WHERE id = %s AND status = 'moved' AND start_ts = %d AND end_ts = %d", current_time( 'mysql', true ), $row['id'], (int) $row['start_ts'], (int) $row['end_ts'] ) );
			}
		); // busy: it stays marked, and the next save clears it
		cic_ev_site_bust();
	}
	$moved = 'move' === $kind;
	if ( $moved ) {
		$set += [
			'status'    => 'moved',
			'new_start' => $new['start'],
			'new_end'   => $new['end'],
		];
	}
	if ( $set ) {
		$wpdb->update( $t, $set + [ 'updated' => current_time( 'mysql', true ) ], [ 'id' => $row['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
		cic_ev_site_bust();
	}
	if ( ! $moved && ! $told ) {
		return true;
	}
	$ask = [ 'event' => $row['id'] ] + ( $told ? [ 'loc' => $loc ] : [] );
	$ok  = cic_rev_change( $moved ? 'event_moved' : 'event_place_changed', $ask );
	if ( is_wp_error( $ok ) ) {
		if ( $moved ) {
			// only this save's mark is put back: not a row another change (a cancel, a Shift) took meanwhile
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET status = %s, new_start = %d, new_end = %d, updated = %s WHERE id = %s AND status = 'moved' AND new_start = %d AND new_end = %d", (string) $row['status'], (int) $row['new_start'], (int) $row['new_end'], current_time( 'mysql', true ), $row['id'], (int) $new['start'], (int) $new['end'] ) );
			cic_ev_site_bust();
		}
		cic_log( 'rev_event', 0, 'The Review Event of Event #' . $event_id . ' did not ' . ( $moved ? 'move' : 'take its new place' ) . ': ' . $ok->get_error_message() );
		return new WP_Error(
			$ok->get_error_code(),
			$ok->get_error_message(),
			[
				'time'  => $moved,
				'place' => $told,
			]
		);
	}
	cic_log( 'rev_shift', 0, $copy['title'] . ( $moved ? ' moved with its Event' : ' took its Event\'s new place' ) );
	return true;
}

/**
 * What hangs off a Review Event: all its Reviewers and all its Review Sessions ever (B5, B8), its booked sessions still to
 * come and its waitlist, and B4's people (Reviewers not declined or withdrawn, plus upcoming sessions, plus the waitlist).
 *
 * @return array{reviewers: int, sessions: int, upcoming: int, waitlist: int, people: int}
 */
function cic_event_rev_counts( string $rev_id ): array {
	global $wpdb;
	$t = cic_rev_tables();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	$r = (array) $wpdb->get_row( $wpdb->prepare( "SELECT ( SELECT COUNT(*) FROM {$t['reviewers']} WHERE event_id = %s ) AS reviewers, ( SELECT COUNT(*) FROM {$t['reviewers']} WHERE event_id = %s AND status NOT IN ( 'declined', 'withdrawn' ) ) AS active, ( SELECT COUNT(*) FROM {$t['sessions']} WHERE event_id = %s ) AS sessions, ( SELECT COUNT(*) FROM {$t['sessions']} WHERE event_id = %s AND status = 'booked' AND slot_ts > %d ) AS upcoming, ( SELECT COUNT(*) FROM {$t['waitlist']} WHERE event_id = %s ) AS waitlist", $rev_id, $rev_id, $rev_id, $rev_id, time(), $rev_id ), ARRAY_A );
	$n = fn( string $k ) => (int) ( $r[ $k ] ?? 0 );
	return [
		'reviewers' => $n( 'reviewers' ),
		'sessions'  => $n( 'sessions' ),
		'upcoming'  => $n( 'upcoming' ),
		'waitlist'  => $n( 'waitlist' ),
		'people'    => $n( 'active' ) + $n( 'upcoming' ) + $n( 'waitlist' ),
	];
}

/**
 * PURE. Why a save may not change an Event's booking, or '' when it may. $old are its stored facts, $new the cleaned ones
 * (booking, type), $counts what hangs off its Review Event (cic_event_rev_counts(); zeros when it has none), $signups its
 * live sign-ups. B5: booking cannot be turned off, nor the Event Type changed, once there is any Reviewer or Review
 * Session, or anyone on the waitlist (they are waiting to be told, as B4 has it for a Draft). Review Focus 3: booking
 * cannot be turned on while people are signed up. A change between all day and set times counts Reviewers and Review
 * Sessions only (their Slots would not line up; a waitlist has none).
 */
function cic_event_booking_refusal( array $old, array $new, array $counts, int $signups ): string {
	$was = ! empty( $old['booking'] );
	$is  = ! empty( $new['booking'] );
	if ( ( ( $was && ! $is ) || (string) ( $old['type'] ?? '' ) !== (string) ( $new['type'] ?? '' ) ) && (int) ( $counts['reviewers'] ?? 0 ) + (int) ( $counts['sessions'] ?? 0 ) + (int) ( $counts['waitlist'] ?? 0 ) > 0 ) {
		return 'This Event has Reviewers, Review Sessions or people on its waitlist, so booking stays on and it stays a Portfolio Reviews Event. Cancel the Event instead.';
	}
	if ( ! $was && $is && $signups > 0 ) {
		return 'People are signed up, so booking cannot be turned on. Cancel the Event instead, or leave it as it is.';
	}
	if ( $was && $is && empty( $old['allday'] ) !== empty( $new['allday'] ) && (int) ( $counts['reviewers'] ?? 0 ) + (int) ( $counts['sessions'] ?? 0 ) > 0 ) {
		return CIC_EVENT_REV_ALLDAY;
	}
	return '';
}

/** Why an Event with Reviewers or Review Sessions cannot switch between all day and set times (its Slots would not line up). */
const CIC_EVENT_REV_ALLDAY = 'This Event has Reviewers or Review Sessions, so it cannot change between all-day and set times. Cancel it and make a new Event instead.';

/**
 * PURE. What a save does to an Event's Review Event's time: 'none' (start and end as the row has them), 'set' (the row
 * just takes the new start, end and all day: it is Cancelled, or it changes between all day and set times, which
 * cic_event_booking_refusal() allows only with nobody attached) or 'move' (event_moved, whose Slot grids need the same
 * all day before and after). $copy is cic_event_rev_copy()'s.
 */
function cic_event_rev_move_kind( array $row, array $copy, int $start, int $end ): string {
	if ( $start <= 0 || ( (int) $row['start_ts'] === $start && (int) $row['end_ts'] === $end && (int) $row['allday'] === (int) $copy['allday'] ) ) {
		return 'none';
	}
	return 'cancelled' === (string) $row['status'] || (int) $row['allday'] !== (int) $copy['allday'] ? 'set' : 'move';
}

/**
 * B5: booking turned off (or the type changed) with nobody attached (no Reviewer, Review Session or waitlist entry): the
 * Event's Review Event is deleted, quietly. It is counted again under the Review Event's lock, so a booking, a Reviewer or
 * a waitlist join cannot land between the check and the delete (the waitlist delete then finds nothing; it stays so no
 * row is left pointing at a Review Event that is gone). Returns '' when it is gone (or there was none), else why it
 * stays, for the refusal.
 */
function cic_event_rev_drop( int $event_id, array $old, array $new ): string {
	$row = cic_event_rev( $event_id );
	if ( ! $row ) {
		return '';
	}
	$why = cic_rev_with_event(
		(string) $row['id'],
		function () use ( $row, $old, $new ) {
			global $wpdb;
			$why = cic_event_booking_refusal( $old, $new, cic_event_rev_counts( (string) $row['id'] ), 0 );
			if ( '' !== $why ) {
				return $why;
			}
			$t = cic_rev_tables();
			$wpdb->delete( $t['waitlist'], [ 'event_id' => $row['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
			$wpdb->delete( $t['events'], [ 'id' => $row['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
			return '';
		}
	);
	if ( is_wp_error( $why ) ) {
		return $why->get_error_message();
	}
	if ( '' === $why ) {
		cic_log( 'rev_event', 0, 'Deleted the Review Event of Event #' . $event_id . ': booking was turned off' );
		cic_ev_site_bust();
	}
	return (string) $why;
}

/**
 * PURE. B7: whether a Review Event is open to the public, from its Event (0: the row is not an Event's, the Expo's say)
 * and that Event's post status, whether it is Cancelled and whether it has a password. Only a Published Event that is not
 * Cancelled and has no password (S2: booking needs a public Event) is; a Past one still is (its surveys and people's own
 * sessions stay).
 */
function cic_event_rev_live_for( int $event_id, string $post_status, bool $cancelled, bool $password = false ): bool {
	return $event_id <= 0 || ( 'publish' === $post_status && ! $cancelled && ! $password );
}

/**
 * B7: whether a Review Event (a row of cic_rev_events) is open to the public. A row that is not an Event's always is; an
 * Event's only while that Event is Published, not Cancelled, has no password and is not in the Trash (an Event deleted
 * since: never). The password is the Event's own, not whether this visitor gave it: cron and email links ask too. It is
 * computed from the Event each time, so restoring an Event from the Trash, or a Cancelled one, opens its row again.
 */
function cic_event_rev_live( array $row ): bool {
	$event_id = cic_event_rev_event_id( (string) ( $row['uid'] ?? '' ) );
	if ( $event_id <= 0 ) {
		return true;
	}
	$post = get_post( $event_id );
	if ( ! $post || 'ci_event' !== $post->post_type ) {
		return false;
	}
	return cic_event_rev_live_for( $event_id, (string) $post->post_status, (int) get_post_meta( $event_id, 'cic_ev_cancelled', true ) > 0, '' !== (string) $post->post_password );
}

/**
 * B8: delete a Review Event and everything of it: its Review Sessions' survey answers, its Review Sessions, its Reviewers,
 * its waitlist and the row itself. A session's pdf is a flag (the student shares their account's portfolio file), so no
 * upload belongs to the Review Event and none is deleted. There is no erase helper per Review Event in the reviews code
 * (privacy.php erases per person, through Session Changes that email), so this deletes straight from the tables, as
 * privacy.php does after its Session Changes. It runs under the Review Event's lock, waiting for it and then going ahead
 * (a permanent delete is not tried again). Returns how many rows went from each table.
 *
 * @return array{answers: int, sessions: int, reviewers: int, waitlist: int, events: int}
 */
function cic_event_rev_delete( string $rev_id ): array {
	$out = cic_rev_with_event(
		$rev_id,
		function () use ( $rev_id ) {
			global $wpdb;
			$t = cic_rev_tables();
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
			$n = [
				'answers'   => (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$t['answers']} WHERE session_id IN ( SELECT id FROM {$t['sessions']} WHERE event_id = %s )", $rev_id ) ),
				'sessions'  => (int) $wpdb->delete( $t['sessions'], [ 'event_id' => $rev_id ] ),
				'reviewers' => (int) $wpdb->delete( $t['reviewers'], [ 'event_id' => $rev_id ] ),
				'waitlist'  => (int) $wpdb->delete( $t['waitlist'], [ 'event_id' => $rev_id ] ),
				'events'    => (int) $wpdb->delete( $t['events'], [ 'id' => $rev_id ] ),
			];
			// phpcs:enable
			return $n;
		},
		[ 'force' => true ]
	);
	cic_ev_site_bust();
	return is_array( $out ) ? $out : [
		'answers'   => 0,
		'sessions'  => 0,
		'reviewers' => 0,
		'waitlist'  => 0,
		'events'    => 0,
	];
}

/* B1: a scheduled Event with booking on gets its Review Event when it becomes Published (its facts were saved when it was scheduled). */
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( $post instanceof WP_Post && 'ci_event' === $post->post_type && 'publish' === $new && 'future' === $old ) {
			cic_event_rev_ensure( (int) $post->ID );
		}
	},
	20,
	3
);
