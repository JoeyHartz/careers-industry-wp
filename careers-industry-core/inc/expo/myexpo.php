<?php
/**
 * Illinois Design Expo: My Expo (spec points 23, 30, 34, 37–39). Who takes part in an Expo (only they see Schedule Entry
 * times and Spaces), one person's day in time order, choosing Program Items, Workshop Places with their first-come
 * waitlist and automatic promotion, and the day as one calendar file.
 *
 * A choice is one row in cic_expo_choices: `chosen` (a Talk, a Panel or a Workshop with no capacity), `place` (a
 * Workshop Place) or `waitlist`. Every change that reads and then writes holds the Expo's lock; the emails go after it.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The Table Registration statuses whose organization's members take part (pending is enough). */
const CIC_EXPO_MEMBER_STATUSES = [ 'pending', 'confirmed', 'withdraw_req' ];

/* ---------- Who takes part ---------- */

/** The account's email address when it's verified (as cic_expo_account_for() trusts it), else ''. */
function cic_expo_verified_email( int $uid ): string {
	$u = $uid ? get_userdata( $uid ) : null;
	return $u && is_email( $u->user_email ) && cic_email_verified( $u ) ? cic_expo_person_email( (string) $u->user_email ) : ''; // as people rows store it
}

/**
 * The organization's Table Registration that makes this person an Exhibitor member: they're an approved partner of an
 * organization (cic_expo_can() lets them see its registration) whose registration is pending, confirmed or
 * withdraw_req. Null otherwise.
 */
function cic_expo_member_reg( int $uid, array $expo ): ?array {
	$oid = $uid ? (int) cic_user_org( $uid ) : 0;
	if ( ! $oid || ! in_array( cic_expo_can( $uid, $oid, $expo ), [ '', 'closed' ], true ) ) {
		return null;
	}
	$reg = cic_expo_reg_for_org( (int) $expo['id'], $oid );
	return $reg && in_array( $reg['status'], CIC_EXPO_MEMBER_STATUSES, true ) ? $reg : null;
}

/**
 * A person's roles on an Expo's published Program Items: item id => presenter, panelist or moderator. Presenters, and
 * Panelists and moderators who accepted. A row with an account matches only that account; a row without one matches the
 * email address (the caller passes only a verified one, or a Representative's own).
 */
function cic_expo_roles( int $expo_id, int $uid, string $email ): array {
	global $wpdb;
	if ( ! $uid && '' === $email ) {
		return [];
	}
	$t    = cic_expo_tables();
	$rows = (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT p.item_id, p.role FROM {$t['people']} p JOIN {$t['items']} i ON i.id = p.item_id WHERE i.expo_id = %d AND i.status = 'published' AND ( p.role = 'presenter' OR ( p.role IN ( 'panelist', 'moderator' ) AND p.status = 'accepted' ) ) AND ( ( %d > 0 AND p.user_id = %d ) OR ( %s <> '' AND p.email = %s AND ( p.user_id = 0 OR p.user_id = %d ) ) ) ORDER BY p.id", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
			$expo_id,
			$uid,
			$uid,
			$email,
			$email,
			$uid
		),
		ARRAY_A
	);
	$out  = [];
	foreach ( $rows as $r ) {
		$out[ (int) $r['item_id'] ] = $out[ (int) $r['item_id'] ] ?? (string) $r['role'];
	}
	return $out;
}

/** Whether this person is an approved Reviewer at the Expo's Review Event (by account, or by a verified email on a row with none). */
function cic_expo_is_reviewer( int $expo_id, int $uid, string $email ): bool {
	global $wpdb;
	$row = $uid ? cic_expo_review( $expo_id ) : null;
	if ( ! $row ) {
		return false;
	}
	$t = cic_rev_tables()['reviewers'];
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE event_id = %s AND status = 'approved' AND ( user_id = %d OR ( user_id = 0 AND %s <> '' AND email = %s ) ) LIMIT 1", $row['id'], $uid, $email, $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
}

/**
 * Everything My Expo needs to know about one signed-in person: uid, attending (an Expo Attendee), reg (their
 * organization's registration, when they're an Exhibitor member), roles (cic_expo_roles()) and viewer (the
 * cic_expo_entry_visible() booleans: staff, taking_part, exhibitor_member, presenter, reviewer). Remembered for the rest
 * of the request by account and Expo; cic_expo_memo_reset() forgets it (every cic_expo_front_bust(), and the Expo's lock
 * once taken).
 */
function cic_expo_who( int $uid, array $expo ): array {
	if ( isset( $GLOBALS['cic_expo_memo']['who'][ (int) $expo['id'] ][ $uid ] ) ) {
		return $GLOBALS['cic_expo_memo']['who'][ (int) $expo['id'] ][ $uid ];
	}
	$expo_id = (int) $expo['id'];
	$email   = cic_expo_verified_email( $uid );
	$att     = $uid ? cic_expo_attendee( $expo_id, $uid ) : null;
	$reg     = cic_expo_member_reg( $uid, $expo );
	$roles   = $uid ? cic_expo_roles( $expo_id, $uid, $email ) : [];
	$viewer  = [
		'staff'            => $uid > 0 && user_can( $uid, 'manage_options' ),
		'exhibitor_member' => null !== $reg,
		'presenter'        => (bool) $roles,
		'reviewer'         => cic_expo_is_reviewer( $expo_id, $uid, $email ),
	];
	$on      = $att && 'attending' === $att['status'];
	// the Global Constraints' list: an Expo Attendee, an Exhibitor member, a presenter or accepted Panelist, an approved
	// Reviewer, or staff (a Representative takes part through their link: cic_expo_rep_who())
	$viewer['taking_part'] = $viewer['staff'] || $on || $viewer['exhibitor_member'] || $viewer['presenter'] || $viewer['reviewer'];
	// remembered for the request
	$GLOBALS['cic_expo_memo']['who'][ $expo_id ][ $uid ] = [
		'uid'       => $uid,
		'attending' => $on,
		'reg'       => $reg,
		'roles'     => $roles,
		'viewer'    => $viewer,
	];
	return $GLOBALS['cic_expo_memo']['who'][ $expo_id ][ $uid ];
}

/** The cic_expo_entry_visible() viewer for a signed-in person: staff, taking_part, exhibitor_member, presenter, reviewer. */
function cic_expo_viewer( int $uid, array $expo ): array {
	return cic_expo_who( $uid, $expo )['viewer'];
}

/** Whether this person takes part in the Expo (Global Constraints, "Taking part"). Staff always do. */
function cic_expo_taking_part( int $uid, array $expo ): bool {
	return cic_expo_who( $uid, $expo )['viewer']['taking_part'];
}

/**
 * A Representative's link seen as a person: an Exhibitor member taking part, with the Panels they accepted and anything
 * they present, matched by the Representative's own email (people rows store it lowercased), or by their account when
 * they have one. They have no choices and no Review Session.
 */
function cic_expo_rep_who( array $rep, array $reg, array $expo ): array {
	$roles = cic_expo_roles( (int) $expo['id'], (int) $rep['user_id'], cic_expo_person_email( (string) $rep['email'] ) );
	return [
		'uid'       => 0,
		'attending' => false,
		'reg'       => $reg,
		'roles'     => $roles,
		'viewer'    => [
			'staff'            => false,
			'taking_part'      => true,
			'exhibitor_member' => true,
			'presenter'        => (bool) $roles,
			'reviewer'         => false,
		],
	];
}

/* ---------- Choices ---------- */

/** One person's choices at one Expo: item id => row (id, item_id, status, created). */
function cic_expo_choices_of( int $expo_id, int $uid ): array {
	global $wpdb;
	if ( ! $uid ) {
		return [];
	}
	$t   = cic_expo_tables()['choices'];
	$out = [];
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, item_id, status, created FROM $t WHERE expo_id = %d AND user_id = %d ORDER BY id", $expo_id, $uid ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		$out[ (int) $r['item_id'] ] = [
			'id'      => (int) $r['id'],
			'item_id' => (int) $r['item_id'],
			'status'  => (string) $r['status'],
			'created' => (string) $r['created'],
		];
	}
	return $out;
}

/** An item's waitlist rows (id, user_id, created), first come first. */
function cic_expo_waitlist( int $item_id ): array {
	global $wpdb;
	$t = cic_expo_tables()['choices'];
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, user_id, created FROM $t WHERE item_id = %d AND status = 'waitlist' ORDER BY created, id", $item_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
}

/** How many Workshop Places an item has given out. */
function cic_expo_places_taken( int $item_id ): int {
	global $wpdb;
	$t = cic_expo_tables()['choices'];
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE item_id = %d AND status = 'place'", $item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
}

/**
 * The Workshop Place this person already holds at the same time as $entry (another item's), or null. Items with no time
 * yet never clash.
 */
function cic_expo_place_clash( int $expo_id, int $uid, int $item_id, ?array $entry ): ?array {
	if ( ! $entry || $entry['start_ts'] <= 0 ) {
		return null;
	}
	foreach ( cic_expo_choices_of( $expo_id, $uid ) as $iid => $c ) {
		if ( $iid === $item_id || 'place' !== $c['status'] ) {
			continue;
		}
		$other = cic_expo_item_entry( $iid );
		if ( $other && $other['start_ts'] > 0 && cic_expo_overlaps( $entry['start_ts'], $entry['end_ts'], $other['start_ts'], $other['end_ts'] ) ) {
			$it = cic_expo_item( $iid );
			return [
				'item_id' => $iid,
				'title'   => $it ? $it['title'] : '',
			];
		}
	}
	return null;
}

/**
 * PURE. Whether a Workshop Place in the item with this entry would be at the same time as one of the person's other
 * places ($held: item id => [ start_ts, end_ts ], from cic_expo_places_held()). Items with no time yet never clash.
 */
function cic_expo_held_clash( array $held, int $item_id, ?array $entry ): bool {
	if ( ! $entry || (int) $entry['start_ts'] <= 0 ) {
		return false;
	}
	foreach ( $held as $iid => [ $start, $end ] ) {
		if ( (int) $iid !== $item_id && (int) $start > 0 && cic_expo_overlaps( (int) $entry['start_ts'], (int) $entry['end_ts'], (int) $start, (int) $end ) ) {
			return true;
		}
	}
	return false;
}

/**
 * The Workshop Places these people hold at an Expo, with the time of each item's Schedule Entry (its first, as
 * cic_expo_item_entry() reads it): user id => [ item id => [ start_ts, end_ts ] ]. A place on an item with no entry is
 * left out. Two queries for everyone.
 */
function cic_expo_places_held( int $expo_id, array $uids ): array {
	global $wpdb;
	$uids = array_values( array_unique( array_filter( array_map( 'intval', $uids ) ) ) );
	if ( ! $uids ) {
		return [];
	}
	$t    = cic_expo_tables();
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, item_id FROM {$t['choices']} WHERE expo_id = %d AND status = 'place' AND user_id IN ( " . implode( ',', $uids ) . ' )', $expo_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- own table; the ids are ints
	if ( ! $rows ) {
		return [];
	}
	$iids = implode( ',', array_unique( array_map( fn( $r ) => (int) $r['item_id'], $rows ) ) );
	$when = [];
	foreach ( (array) $wpdb->get_results( "SELECT item_id, start_ts, end_ts FROM {$t['entries']} WHERE kind = 'item' AND item_id IN ( $iids ) ORDER BY id", ARRAY_A ) as $en ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; the ids are ints
		$when[ (int) $en['item_id'] ] = $when[ (int) $en['item_id'] ] ?? [ (int) $en['start_ts'], (int) $en['end_ts'] ];
	}
	$out = [];
	foreach ( $rows as $r ) {
		if ( isset( $when[ (int) $r['item_id'] ] ) ) {
			$out[ (int) $r['user_id'] ][ (int) $r['item_id'] ] = $when[ (int) $r['item_id'] ];
		}
	}
	return $out;
}

/**
 * Give an item's free Workshop Places to its waitlist, first come first (cic_expo_promote_next()), skipping anyone who
 * already holds a place at the same time. The waitlist and the waiting people's places are read once: under the lock,
 * only this loop changes them. The caller holds the Expo's lock and emails the people returned after it.
 *
 * @return int[] The users promoted.
 */
function cic_expo_promote_locked( int $item_id ): array {
	global $wpdb;
	$item = cic_expo_item( $item_id );
	if ( ! $item || 'published' !== $item['status'] || $item['capacity'] <= 0 ) {
		return [];
	}
	$entry = cic_expo_item_entry( $item_id );
	$taken = cic_expo_places_taken( $item_id );
	$rows  = cic_expo_waitlist( $item_id );
	$held  = $taken < $item['capacity'] && $entry && $entry['start_ts'] > 0 ? cic_expo_places_held( $item['expo_id'], array_column( $rows, 'user_id' ) ) : [];
	$out   = [];
	$skip  = [];
	while ( $taken < $item['capacity'] ) {
		$left = array_values( array_filter( $rows, fn( $r ) => ! isset( $skip[ (int) $r['id'] ] ) ) );
		$next = cic_expo_promote_next( $left );
		if ( ! $next ) {
			break;
		}
		$skip[ $next ] = true; // promoted now, or keeping their turn: not asked again in this loop
		$who           = 0;
		foreach ( $left as $r ) {
			$who = (int) $r['id'] === $next ? (int) $r['user_id'] : $who;
		}
		if ( cic_expo_held_clash( $held[ $who ] ?? [], $item_id, $entry ) ) {
			continue; // two Workshop Places never overlap: they keep their turn for when that changes
		}
		if ( false === $wpdb->update( cic_expo_tables()['choices'], [ 'status' => 'place' ], [ 'id' => $next ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			break; // not promoted, nor emailed: they keep their turn, and the next promotion tries again
		}
		cic_expo_front_bust(); // places left
		$out[] = $who;
		++$taken;
	}
	return $out;
}

/**
 * An open Workshop was given a capacity: its plain choices become Workshop Places in the order they were made (created,
 * then id), as many as are free, and the rest join its waitlist in that order. Anyone who already holds a place at the
 * same time waits instead. The caller holds the Expo's lock and emails the people returned after it.
 *
 * @return array[] [ user id, place or waitlist, choice id ] for each choice changed.
 */
function cic_expo_places_from_choices( int $item_id ): array {
	global $wpdb;
	$item = cic_expo_item( $item_id );
	if ( ! $item || 'workshop' !== $item['format'] || $item['capacity'] <= 0 ) {
		return [];
	}
	$t     = cic_expo_tables()['choices'];
	$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, user_id FROM $t WHERE item_id = %d AND status = 'chosen' ORDER BY created, id", $item_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	$entry = cic_expo_item_entry( $item_id );
	$free  = max( 0, $item['capacity'] - cic_expo_places_taken( $item_id ) );
	$held  = $free > 0 && $entry && $entry['start_ts'] > 0 ? cic_expo_places_held( $item['expo_id'], array_column( $rows, 'user_id' ) ) : []; // their other places, once
	$out   = [];
	foreach ( $rows as $r ) {
		$who    = (int) $r['user_id'];
		$status = $free > 0 && ! cic_expo_held_clash( $held[ $who ] ?? [], $item_id, $entry ) ? 'place' : 'waitlist';
		if ( false === $wpdb->update( $t, [ 'status' => $status ], [ 'id' => (int) $r['id'] ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			continue; // still a plain choice, and not emailed
		}
		cic_expo_front_bust(); // places left
		if ( 'place' === $status ) {
			--$free;
		}
		$out[] = [ $who, $status, (int) $r['id'] ];
	}
	return $out;
}

/** What a choice refusal says. */
function cic_expo_choose_error( string $code, int $status, string $msg ): WP_Error {
	return new WP_Error( 'cic_expo_' . $code, $msg, [ 'status' => $status ] );
}

/**
 * Add a published Program Item to an Expo Attendee's My Expo. A Workshop with a capacity gives them a Workshop Place
 * while one is free, else a place on its waitlist; anything else is `chosen`. A place at the same time as another of
 * theirs is refused (409 cic_expo_place_clash). Choosing again changes nothing.
 *
 * @return array|WP_Error status (chosen, place or waitlist), position (on the waitlist, else null), notes.
 */
function cic_expo_choose( int $uid, int $item_id ) {
	$item = cic_expo_item( $item_id );
	if ( ! $item || 'published' !== $item['status'] ) {
		return cic_expo_choose_error( 'none', 404, 'No such Program Item.' );
	}
	$expo = cic_expo_get( $item['expo_id'] );
	if ( ! $expo || 'published' !== $expo['status'] || time() > (int) $expo['end_ts'] ) {
		return cic_expo_choose_error( 'over', 409, cic_expo_attend_message( 'over' ) );
	}
	$promoted = [];
	$res      = cic_expo_locked(
		$item['expo_id'],
		function () use ( $uid, $item_id, &$promoted ) {
			global $wpdb;
			$cur = cic_expo_item( $item_id ); // again under the lock: it may have been cancelled meanwhile
			if ( ! $cur || 'published' !== $cur['status'] ) {
				return cic_expo_choose_error( 'none', 404, 'No such Program Item.' );
			}
			$att = cic_expo_attendee( $cur['expo_id'], $uid );
			if ( ! $att || 'attending' !== $att['status'] ) {
				return cic_expo_choose_error( 'not_attending', 403, 'Sign up to attend the Expo first, then add it to My Expo.' );
			}
			$limited = 'workshop' === $cur['format'] && $cur['capacity'] > 0;
			if ( $limited ) {
				$promoted = cic_expo_promote_locked( $item_id ); // the waitlist's turn comes first
			}
			$mine = cic_expo_choices_of( $cur['expo_id'], $uid )[ $item_id ] ?? null;
			if ( $mine ) {
				return $mine + [ 'new' => false ];
			}
			// with anyone waiting, a new chooser joins the back of the waitlist, and the places go by the skip rule below
			$status = cic_expo_place_decide( $limited ? $cur['capacity'] : 0, cic_expo_places_taken( $item_id ), $limited ? count( cic_expo_waitlist( $item_id ) ) : 0 );
			if ( 'place' === $status ) {
				$clash = cic_expo_place_clash( $cur['expo_id'], $uid, $item_id, cic_expo_item_entry( $item_id ) );
				if ( $clash ) {
					return cic_expo_choose_error( 'place_clash', 409, 'You already have a Workshop Place at that time (' . $clash['title'] . '). Remove it first to take this one.' );
				}
			}
			$now = current_time( 'mysql', true );
			$ok  = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				cic_expo_tables()['choices'],
				[
					'expo_id' => $cur['expo_id'],
					'item_id' => $item_id,
					'user_id' => $uid,
					'status'  => $status,
					'created' => $now,
				]
			);
			if ( ! $ok ) {
				return cic_expo_choose_error( 'save', 500, 'Your choice couldn’t be saved. Please try again.' );
			}
			$cid = (int) $wpdb->insert_id;
			cic_expo_front_bust(); // places left
			if ( 'waitlist' === $status ) {
				// a free place the first in line can't take (they hold one at that time) goes to the next who can, the chooser included
				$again    = cic_expo_promote_locked( $item_id );
				$status   = in_array( $uid, $again, true ) ? 'place' : $status;
				$promoted = array_merge( $promoted, array_values( array_diff( $again, [ $uid ] ) ) );
			}
			return [
				'id'      => $cid,
				'item_id' => $item_id,
				'status'  => $status,
				'created' => $now,
				'new'     => true,
			];
		}
	);
	foreach ( $promoted as $who ) { // after the lock, through the queue (the chooser gets their own email below)
		cic_expo_place_mail( 'expo_place_promoted', $who, $item );
	}
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$pos = 'waitlist' === $res['status'] ? cic_expo_wait_position( cic_expo_waitlist( $item_id ), $res['id'] ) : 0;
	if ( $res['new'] && in_array( $res['status'], [ 'place', 'waitlist' ], true ) ) { // after the lock: sending can be slow
		cic_expo_place_mail( 'place' === $res['status'] ? 'expo_place_reserved' : 'expo_place_waitlisted', $uid, $item, $pos, true ); // their own: straight away
	}
	$my    = cic_expo_my( $uid, $expo );
	$key   = '';
	$notes = [];
	foreach ( $my['entries'] as $en ) {
		$key = $en['item_id'] === $item_id ? $en['key'] : $key;
	}
	foreach ( $my['notes'] as $n ) {
		if ( '' !== $key && in_array( $key, [ $n['a'] ?? '', $n['b'] ?? '' ], true ) ) {
			$notes[] = $n;
		}
	}
	return [
		'status'   => $res['status'],
		'position' => $pos ? $pos : null,
		'notes'    => $notes,
	];
}

/**
 * Take a Program Item off this person's My Expo. A Workshop Place they held goes to the first on its waitlist, under the
 * same lock, and every waitlist they are on is tried again (the place that clashed may have been this one); those
 * promoted are emailed after it (expo_place_promoted). Refused (409 cic_expo_over) unless the Expo is published and its
 * day hasn't ended.
 *
 * @return array|WP_Error removed (false when it wasn't on their My Expo).
 */
function cic_expo_unchoose( int $uid, int $item_id ) {
	$item = cic_expo_item( $item_id );
	if ( ! $item ) {
		return cic_expo_choose_error( 'none', 404, 'No such Program Item.' );
	}
	$res = cic_expo_locked(
		$item['expo_id'],
		function () use ( $uid, $item_id, $item ) {
			global $wpdb;
			if ( ! cic_expo_open_for_changes( cic_expo_get( $item['expo_id'] ) ) ) { // over or cancelled: My Expo stays as it was, and no place opens up
				return cic_expo_choose_error( 'over', 409, cic_expo_attend_message( 'over' ) );
			}
			$mine = cic_expo_choices_of( $item['expo_id'], $uid )[ $item_id ] ?? null;
			if ( ! $mine ) {
				return [ false, [] ];
			}
			$wpdb->delete( cic_expo_tables()['choices'], [ 'id' => $mine['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			cic_expo_front_bust(); // places left
			if ( 'place' !== $mine['status'] ) {
				return [ true, [] ];
			}
			$out = [];
			foreach ( cic_expo_promote_locked( $item_id ) as $who ) {
				$out[] = [ $who, $item_id ];
			}
			foreach ( cic_expo_choices_of( $item['expo_id'], $uid ) as $iid => $c ) { // their own clash may be gone
				if ( 'waitlist' === $c['status'] ) {
					foreach ( cic_expo_promote_locked( $iid ) as $who ) {
						$out[] = [ $who, $iid ];
					}
				}
			}
			return [ true, $out ];
		}
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	foreach ( $res[1] as [ $who, $iid ] ) {
		$it = $iid === $item_id ? $item : cic_expo_item( $iid );
		if ( $it ) {
			cic_expo_place_mail( 'expo_place_promoted', $who, $it );
		}
	}
	return [ 'removed' => $res[0] ];
}

/**
 * Take every Program Item off this person's My Expo at one Expo (they cancelled their sign-up, or are being erased): the
 * Workshop Places they held go to the waitlists, under the lock, and those promoted are emailed after it; at an Expo
 * that is over or cancelled, the choices go but nobody is promoted. Unless $force
 * (erasure), nothing happens when they're attending again by the time the lock is held: a fresh sign-up keeps its
 * choices. A busy Expo is waited for twice, then staff are alerted.
 */
function cic_expo_release_places( int $expo_id, int $uid, bool $force = false ): void {
	if ( ! cic_expo_release_try( $expo_id, $uid, $force ) ) {
		cic_expo_places_busy_alert( $expo_id, [ $uid ] );
	}
}

/** cic_expo_release_places() without the alert: false when the Expo stayed busy (two tries). */
function cic_expo_release_try( int $expo_id, int $uid, bool $force = false ): bool {
	$fn  = function () use ( $expo_id, $uid, $force ) {
		global $wpdb;
		$att = cic_expo_attendee( $expo_id, $uid );
		if ( ! $force && $att && 'attending' === $att['status'] ) {
			return []; // signed up again meanwhile: their choices are theirs
		}
		$out  = [];
		$open = cic_expo_open_for_changes( cic_expo_get( $expo_id ) ); // over or cancelled (an erasure): the choices go, but no place opens up
		foreach ( cic_expo_choices_of( $expo_id, $uid ) as $iid => $c ) {
			$wpdb->delete( cic_expo_tables()['choices'], [ 'id' => $c['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			cic_expo_front_bust(); // places left
			if ( $open && 'place' === $c['status'] ) {
				foreach ( cic_expo_promote_locked( $iid ) as $who ) {
					$out[] = [ $who, $iid ];
				}
			}
		}
		return $out;
	};
	$res = cic_expo_locked( $expo_id, $fn );
	if ( is_wp_error( $res ) ) { // busy: wait once more
		$res = cic_expo_locked( $expo_id, $fn );
	}
	if ( is_wp_error( $res ) ) {
		cic_log( 'expo_places', $uid, 'Workshop Places weren’t released (the Expo was busy): ' . $res->get_error_message() );
		return false;
	}
	foreach ( $res as [ $who, $iid ] ) {
		$item = cic_expo_item( $iid );
		if ( $item ) {
			cic_expo_place_mail( 'expo_place_promoted', $who, $item );
		}
	}
	return true;
}

/**
 * The daily task: release the choices (and Workshop Places) still held at the current Expo, while it's published, by anyone no longer
 * attending it, which a sign-up cancelled while the Expo stayed busy leaves behind. Each person is checked again under
 * the lock. At most one alert to staff, naming everyone whose release found the Expo busy.
 */
function cic_expo_release_stale(): void {
	global $wpdb;
	$expo = cic_expo_current();
	if ( ! $expo || 'published' !== $expo['status'] ) {
		return; // the current Expo can be cancelled or past (R17): no place opens up there, and no one is told of one
	}
	$t    = cic_expo_tables();
	$ids  = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT c.user_id FROM {$t['choices']} c LEFT JOIN {$t['attendees']} a ON a.expo_id = c.expo_id AND a.user_id = c.user_id AND a.status = 'attending' WHERE c.expo_id = %d AND a.id IS NULL", (int) $expo['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
	$busy = [];
	foreach ( array_map( 'intval', $ids ) as $uid ) {
		if ( ! cic_expo_release_try( (int) $expo['id'], $uid ) ) {
			$busy[] = $uid;
		}
	}
	if ( $busy ) {
		cic_expo_places_busy_alert( (int) $expo['id'], $busy );
	}
}

/** Tell staff, in one email, that these people's choices (and Workshop Places) at an Expo couldn't be released because the Expo stayed busy. */
function cic_expo_places_busy_alert( int $expo_id, array $uids ): void {
	$expo   = cic_expo_get( $expo_id );
	$people = [];
	foreach ( $uids as $uid ) {
		$u        = get_userdata( (int) $uid );
		$people[] = $u ? $u->display_name . ' (' . $u->user_email . ')' : 'Account #' . (int) $uid;
	}
	cic_email(
		'expo_alert_places_busy',
		cic_notify_to( 'expo' ),
		[
			'people'    => implode( ', ', $people ),
			'expo'      => $expo ? trim( (string) $expo['title'] ) : 'Expo #' . $expo_id,
			'admin_url' => admin_url( 'admin.php?page=cic-events&tab=expo&expo=' . $expo_id . '#expo-program-h' ),
		]
	);
}

/**
 * Email one person about their Workshop Place: expo_place_reserved, expo_place_waitlisted ($position) or
 * expo_place_promoted. Through the mail queue, since staff changes and releases can reach many people at once; $now
 * sends it straight away, only for the chooser's own reserved or waitlisted email.
 */
function cic_expo_place_mail( string $id, int $uid, array $item, int $position = 0, bool $now = false ): void {
	$u    = get_userdata( $uid );
	$expo = cic_expo_get( $item['expo_id'] );
	if ( ! $u || ! $expo || ! is_email( $u->user_email ) ) {
		return;
	}
	$entry = cic_expo_item_entry( $item['id'] );
	( $now ? 'cic_email' : 'cic_email_queue' )(
		$id,
		$u->user_email,
		[
			'first'    => trim( (string) get_user_meta( $uid, 'first_name', true ) ) ?: (string) $u->display_name,
			'title'    => $item['title'],
			'format'   => cic_expo_format_label( $item['format'] ),
			'expo'     => trim( (string) $expo['title'] ),
			'expo_url' => cic_expo_page_url(),
			'when'     => $entry && $entry['start_ts'] > 0 ? cic_expo_entry_when( $entry ) : 'time to be announced',
			'position' => (string) max( 1, $position ),
		]
	);
}

/**
 * The interest in each of an Expo's Program Items, for staff: item id => [ chosen (everyone who added it), places,
 * waiting ].
 */
function cic_expo_interest( int $expo_id ): array {
	global $wpdb;
	$t   = cic_expo_tables()['choices'];
	$out = [];
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT item_id, status, COUNT(*) AS n FROM $t WHERE expo_id = %d GROUP BY item_id, status", $expo_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		$i                    = (int) $r['item_id'];
		$out[ $i ]            = $out[ $i ] ?? [
			'chosen'  => 0,
			'places'  => 0,
			'waiting' => 0,
		];
		$out[ $i ]['chosen'] += (int) $r['n'];
		if ( 'place' === $r['status'] ) {
			$out[ $i ]['places'] += (int) $r['n'];
		} elseif ( 'waitlist' === $r['status'] ) {
			$out[ $i ]['waiting'] += (int) $r['n'];
		}
	}
	return $out;
}

/* ---------- My Expo ---------- */

/** A student's booked Review Sessions at the Expo's Review Event: rows with id, slot_ts, seq and the Reviewer's name. */
function cic_expo_my_reviews( int $expo_id, int $uid ): array {
	global $wpdb;
	$row = $uid ? cic_expo_review( $expo_id ) : null;
	if ( ! $row || cic_rev_is_cancelled( $row ) ) {
		return [];
	}
	$t    = cic_rev_tables();
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT s.id, s.slot_ts, s.seq, r.name FROM {$t['sessions']} s LEFT JOIN {$t['reviewers']} r ON r.id = s.reviewer_id WHERE s.event_id = %s AND s.student_id = %d AND s.status = 'booked' ORDER BY s.slot_ts", $row['id'], $uid ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	return array_map(
		fn( $s ) => [
			'id'    => (int) $s['id'],
			'start' => (int) $s['slot_ts'],
			'end'   => cic_rev_session_end( $row, (int) $s['slot_ts'] ),
			'seq'   => (int) $s['seq'],
			'name'  => (string) $s['name'],
		],
		$rows
	);
}

/**
 * One person's day (cic_expo_who() or cic_expo_rep_who()), in time order; entries with no time yet come last ("Time to
 * be announced"). Each entry: id, key (e<entry id>, or r<session id> for a Review Session), title, kind (other, fair,
 * review, item or review_session), format (a Program Item's), start, end (null with no time), space, seq, fixed,
 * item_id, mine (fixed, chosen, place, waitlist, presenting, reviewing, table or review_session), position (on a
 * waitlist) and table (the career fair, for an Exhibitor member with a table label). Draft and cancelled items never
 * show. Notes: overlaps, review_overlap (cic_expo_my_notes()) and the table.
 */
function cic_expo_my_for( array $who, array $expo ): array {
	$expo_id = (int) $expo['id'];
	$viewer  = $who['viewer'];
	$spaces  = cic_expo_spaces( $expo_id );
	$items   = array_column( cic_expo_items( $expo_id, true ), null, 'id' );
	$choices = cic_expo_choices_of( $expo_id, (int) $who['uid'] );
	$reg     = $who['reg'] && in_array( $who['reg']['status'], [ 'confirmed', 'withdraw_req' ], true ) ? $who['reg'] : null; // a table is given only once confirmed
	$space   = fn( int $sid ) => (string) ( $spaces[ $sid ]['name'] ?? '' );
	$out     = [];
	foreach ( cic_expo_entries( $expo_id ) as $en ) {
		$iid  = 'item' === $en['kind'] ? $en['item_id'] : 0;
		$item = $iid ? ( $items[ $iid ] ?? null ) : null;
		if ( 'item' === $en['kind'] && ! $item ) {
			continue; // a draft or cancelled item
		}
		$mine = '';
		if ( $item && isset( $who['roles'][ $iid ] ) ) {
			$mine = 'presenting';
		} elseif ( $item && isset( $choices[ $iid ] ) ) {
			$mine = $choices[ $iid ]['status'];
		} elseif ( 'review' === $en['kind'] && $viewer['reviewer'] ) {
			$mine = 'reviewing';
		} elseif ( 'fair' === $en['kind'] && $reg ) {
			$mine = 'table';
		} elseif ( $en['fixed'] && cic_expo_entry_visible( $en, $viewer ) ) {
			$mine = 'fixed';
		}
		if ( '' === $mine ) {
			continue;
		}
		$row = [
			'id'       => $en['id'],
			'key'      => 'e' . $en['id'],
			'title'    => $item ? $item['title'] : $en['title'],
			'kind'     => $en['kind'],
			'format'   => $item ? $item['format'] : '',
			'start'    => $en['start_ts'] > 0 ? $en['start_ts'] : null,
			'end'      => $en['start_ts'] > 0 ? $en['end_ts'] : null,
			'space'    => $space( $en['space_id'] ),
			'seq'      => $en['seq'],
			'fixed'    => (bool) $en['fixed'],
			'item_id'  => $iid,
			'mine'     => $mine,
			'position' => null,
		];
		if ( 'waitlist' === $mine ) {
			$row['position'] = cic_expo_wait_position( cic_expo_waitlist( $iid ), $choices[ $iid ]['id'] );
		}
		if ( 'table' === $mine ) {
			$row['table'] = (string) $reg['tbl'];
		}
		$out[] = $row;
	}
	$review = cic_expo_entry_of_kind( $expo_id, 'review' );
	foreach ( cic_expo_my_reviews( $expo_id, (int) $who['uid'] ) as $s ) {
		$out[] = [
			'id'       => $s['id'],
			'key'      => 'r' . $s['id'],
			'title'    => 'Your portfolio review' . ( '' !== trim( $s['name'] ) ? ' with ' . trim( $s['name'] ) : '' ),
			'kind'     => 'review_session',
			'format'   => '',
			'start'    => $s['start'],
			'end'      => $s['end'],
			'space'    => $review ? $space( $review['space_id'] ) : '',
			'seq'      => $s['seq'],
			'fixed'    => true, // changed or cancelled in Portfolio Reviews, never removed here
			'item_id'  => 0,
			'mine'     => 'review_session',
			'position' => null,
		];
	}
	usort(
		$out,
		fn( $a, $b ) => [ null === $a['start'] ? 1 : 0, (int) $a['start'], (int) $a['end'], $a['key'] ] <=> [ null === $b['start'] ? 1 : 0, (int) $b['start'], (int) $b['end'], $b['key'] ]
	);
	$notes = cic_expo_my_notes( $out );
	if ( $reg ) {
		$fair    = cic_expo_entry_of_kind( $expo_id, 'fair' );
		$sid     = (int) $reg['space_id'] ? (int) $reg['space_id'] : ( $fair ? $fair['space_id'] : 0 );
		$tbl     = trim( (string) $reg['tbl'] );
		$where   = $space( $sid );
		$notes[] = [
			'type'  => 'table',
			'table' => $tbl,
			'space' => $where,
			'text'  => '' === $tbl ? 'Your table number will be announced before the Expo.' : 'Your table: ' . $tbl . ( '' !== $where ? ', ' . $where : '' ) . '.',
		];
	}
	return [
		'entries' => $out,
		'notes'   => $notes,
	];
}

/** One signed-in person's My Expo (cic_expo_my_for()). */
function cic_expo_my( int $uid, array $expo ): array {
	return cic_expo_my_for( cic_expo_who( $uid, $expo ), $expo );
}

/** Each of this person's choices at the Expo, for GET /expo/me: item id => chosen, place or waitlist (published items only). */
function cic_expo_program_status( int $uid, array $expo ): array {
	$items = array_column( cic_expo_items( (int) $expo['id'], true ), 'id', 'id' );
	$out   = [];
	foreach ( cic_expo_choices_of( (int) $expo['id'], $uid ) as $iid => $c ) {
		if ( isset( $items[ $iid ] ) ) {
			$out[ $iid ] = $c['status'];
		}
	}
	return $out;
}

/** The times and Spaces of an Expo's published Program Items that have one: item id => { start, end, space }. Only for people taking part. */
function cic_expo_program_times( int $expo_id ): array {
	$spaces = cic_expo_spaces( $expo_id );
	$items  = array_column( cic_expo_items( $expo_id, true ), 'id', 'id' );
	$out    = [];
	foreach ( cic_expo_entries( $expo_id ) as $en ) {
		if ( 'item' === $en['kind'] && isset( $items[ $en['item_id'] ] ) && $en['start_ts'] > 0 && ! isset( $out[ $en['item_id'] ] ) ) {
			$out[ $en['item_id'] ] = [
				'start' => $en['start_ts'],
				'end'   => $en['end_ts'],
				'space' => (string) ( $spaces[ $en['space_id'] ]['name'] ?? '' ),
			];
		}
	}
	return $out;
}

/**
 * This person's unanswered Panel invitations at the Expo (theirs by account, or by a verified email on a row with none),
 * for answering from My Expo: id, item_id, title.
 */
function cic_expo_my_invitations( int $uid, array $expo ): array {
	global $wpdb;
	$email = cic_expo_verified_email( $uid );
	$t     = cic_expo_tables();
	$rows  = (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT p.id, p.item_id, i.title FROM {$t['people']} p JOIN {$t['items']} i ON i.id = p.item_id WHERE i.expo_id = %d AND i.status <> 'cancelled' AND p.role IN ( 'panelist', 'moderator' ) AND p.status = 'invited' AND ( p.user_id = %d OR ( p.user_id = 0 AND %s <> '' AND p.email = %s ) ) ORDER BY p.id", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
			(int) $expo['id'],
			$uid,
			$email,
			$email
		),
		ARRAY_A
	);
	return array_map(
		fn( $r ) => [
			'id'      => (int) $r['id'],
			'item_id' => (int) $r['item_id'],
			'title'   => (string) $r['title'],
		],
		$rows
	);
}

/* ---------- The calendar file ---------- */

/**
 * PURE but for the clock and the site's host. The calendar file of one person's day (a cic_expo_my_for() result): METHOD
 * PUBLISH, one VEVENT per entry with a time. UID expo-<Expo id>-e<entry id>@<host> (a Review Session's
 * expo-<Expo id>-r<session id>@<host>); SEQUENCE is the entry's seq, which goes up each time its time or Space changes.
 * Notes (the table) aren't events.
 */
function cic_expo_my_ics( array $my, array $expo ): string {
	$host  = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'careers.local';
	$venue = trim( (string) $expo['venue'] );
	$url   = cic_expo_page_url();
	$u8    = fn( $ts ) => gmdate( 'Ymd\THis\Z', $ts );
	$lines = [
		'BEGIN:VCALENDAR',
		'PRODID:-//Careers & Industry//Illinois Design Expo//EN',
		'VERSION:2.0',
		'CALSCALE:GREGORIAN',
		'METHOD:PUBLISH',
		'X-WR-CALNAME:' . cic_ics_escape( trim( (string) $expo['title'] ) ),
	];
	foreach ( $my['entries'] as $en ) {
		if ( null === $en['start'] ) {
			continue;
		}
		$where = trim( $en['space'] . ', ' . $venue, ', ' );
		$descr = 'waitlist' === $en['mine'] ? 'You’re number ' . (int) $en['position'] . ' on the waitlist.' : ( 'table' === $en['mine'] && '' !== (string) ( $en['table'] ?? '' ) ? 'Your table: ' . $en['table'] . '.' : '' );
		$lines = array_merge(
			$lines,
			[
				'BEGIN:VEVENT',
				'UID:expo-' . (int) $expo['id'] . '-' . $en['key'] . '@' . $host,
				'SEQUENCE:' . max( 0, (int) $en['seq'] ),
				'DTSTAMP:' . $u8( time() ),
				'DTSTART:' . $u8( (int) $en['start'] ),
				'DTEND:' . $u8( (int) $en['end'] ),
				'SUMMARY:' . cic_ics_escape( $en['title'] ),
				'LOCATION:' . cic_ics_escape( $where ),
			],
			'' !== $descr ? [ 'DESCRIPTION:' . cic_ics_escape( $descr ) ] : [],
			'' !== $url ? [ 'URL:' . $url ] : [],
			[
				'STATUS:' . ( 'waitlist' === $en['mine'] ? 'TENTATIVE' : 'CONFIRMED' ),
				'TRANSP:OPAQUE',
				'END:VEVENT',
			]
		);
	}
	$lines[] = 'END:VCALENDAR';
	return implode( "\r\n", array_map( 'cic_ics_fold', $lines ) ) . "\r\n";
}

/** The calendar file of one signed-in person's My Expo. */
function cic_expo_day_ics( int $uid, array $expo ): string {
	return cic_expo_my_ics( cic_expo_my( $uid, $expo ), $expo );
}

/** A REST answer that downloads a calendar file (served as it is by the rest_pre_serve_request filter below). */
function cic_expo_ics_response( string $ics, array $expo ): WP_REST_Response {
	$resp = new WP_REST_Response( $ics, 200 );
	$resp->header( 'Content-Type', 'text/calendar; charset=utf-8' );
	$resp->header( 'Content-Disposition', 'attachment; filename="illinois-design-expo-' . wp_date( 'Y-m-d', (int) $expo['start_ts'], cic_ev_tz() ) . '.ics"' );
	$resp->header( 'Cache-Control', 'no-store, private' );
	return $resp;
}

/* A calendar file from the REST API is sent as it is, not as a JSON string. */
add_filter(
	'rest_pre_serve_request',
	function ( $served, $result ) {
		if ( $served || ! $result instanceof WP_REST_Response || 200 !== $result->get_status() || ! is_string( $result->get_data() ) ) {
			return $served;
		}
		$type = (string) ( $result->get_headers()['Content-Type'] ?? '' );
		if ( 0 !== strpos( $type, 'text/calendar' ) ) {
			return $served;
		}
		echo $result->get_data(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a calendar file, escaped by cic_ics_escape()
		return true;
	},
	20,
	2
);
