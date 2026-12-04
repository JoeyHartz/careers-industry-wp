<?php
/**
 * Illinois Design Expo: the Expo's own portfolio Review Event (ADR 0001, amended 2026-11-18). Staff create it from the
 * Expo screen; it has the site-made uid expo-<Expo id>, so it is always found by uid, never by its id (which changes when
 * the Expo's date does). Moving the Expo is its "event moved"
 * change and cancelling the Expo its "event cancelled" change, both applied as Session Changes (ADR 0003): this file
 * decides and asks; cic_rev_change writes the sessions.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** PURE. The uid of an Expo's Review Event. */
function cic_expo_review_uid( int $expo_id ): string {
	return 'expo-' . $expo_id;
}

/** PURE. The Expo a Review Event's uid belongs to, or 0 when it isn't an Expo's. */
function cic_expo_review_expo_id( string $uid ): int {
	return cic_rev_is_expo_uid( $uid ) ? (int) substr( trim( $uid ), 5 ) : 0;
}

/**
 * PURE. What a student who cancelled their Expo sign-up is told when their review at $when stays booked: 'closed' (the
 * cancellation rule: too late to cancel online) or 'busy' (the event was being changed and stayed busy: nothing is known
 * to be too late).
 */
function cic_expo_review_kept_note( string $when, string $why = 'closed' ): string {
	if ( 'busy' === $why ) {
		return 'Your portfolio review at ' . $when . ' couldn’t be cancelled online right now — please write to Industry Relations.';
	}
	return 'Your portfolio review at ' . $when . ' is still booked — it’s too late to cancel it online, so please write to Industry Relations.';
}

/** PURE. Why a review stayed booked, for staff: the words after "is still booked:" in the alert. */
function cic_expo_review_kept_why( string $why = 'closed' ): string {
	return 'busy' === $why ? 'it couldn’t be cancelled (the review was busy)' : 'it was too late to cancel it online';
}

/**
 * PURE. The words of an Expo's Review Event, from the Expo: its title, place, description and link.
 *
 * @param array  $expo The Expo (title, venue, intro).
 * @param string $url  The Expo page's address.
 * @return array title, loc, descr, url
 */
function cic_expo_review_text( array $expo, string $url ): array {
	return [
		'title' => mb_substr( 'Portfolio reviews at ' . trim( (string) ( $expo['title'] ?? '' ) ), 0, 255 ),
		'loc'   => mb_substr( trim( (string) ( $expo['venue'] ?? '' ) ), 0, 255 ),
		'descr' => (string) ( $expo['intro'] ?? '' ),
		'url'   => mb_substr( $url, 0, 500 ),
	];
}

/** An Expo's Review Event (the row, settings decoded), found by uid; null when staff haven't created it. */
function cic_expo_review( int $expo_id ): ?array {
	global $wpdb;
	$t  = cic_rev_tables()['events'];
	$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE uid = %s ORDER BY start_ts DESC LIMIT 1", cic_expo_review_uid( $expo_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return $id ? cic_rev_event( (string) $id ) : null;
}

/**
 * Whether the Expo's Review Event, not cancelled, has Reviewers (pending or approved) or booked Review Sessions: the Expo
 * can't go back to draft then (cic_expo_save()), as its bookings would be left with no Expo to sign up for.
 */
function cic_expo_review_in_use( int $expo_id ): bool {
	global $wpdb;
	$row = cic_expo_review( $expo_id );
	if ( ! $row || cic_rev_is_cancelled( $row ) ) {
		return false;
	}
	$t = cic_rev_tables();
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['reviewers']} WHERE event_id = %s AND status IN ( 'pending', 'approved' )", $row['id'] ) ) > 0 // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		|| (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['sessions']} WHERE event_id = %s AND status = 'booked'", $row['id'] ) ) > 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
}

/** The Expo's Review Event for the Expo pages ({ url, title }) while it is listed (active, or moved), else null. */
function cic_expo_review_front( int $expo_id ): ?array {
	$row = cic_expo_review( $expo_id );
	if ( ! $row || ! cic_rev_is_listed( $row ) ) {
		return null;
	}
	return [
		'url'   => cic_rev_url( $row ),
		'title' => (string) $row['title'],
	];
}

/**
 * Staff create the Expo's Review Event: the Expo's hours, place and intro, with the default settings. It then shows on
 * Portfolio Reviews like any other, and staff set it up and approve Reviewers there.
 *
 * @return array|WP_Error The row; cic_expo_review_exists (409) when there is one already.
 */
function cic_expo_review_create( int $expo_id ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'cic_expo_forbidden', 'Only staff can do that.', [ 'status' => 403 ] );
	}
	$id = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id ) {
			global $wpdb;
			$expo = cic_expo_get( $expo_id );
			if ( ! $expo ) {
				return new WP_Error( 'cic_expo_none', 'No such Expo.', [ 'status' => 404 ] );
			}
			if ( cic_expo_review( $expo_id ) ) {
				return new WP_Error( 'cic_expo_review_exists', 'The Expo already has its portfolio review.', [ 'status' => 409 ] );
			}
			if ( 'published' !== $expo['status'] || time() > (int) $expo['end_ts'] ) {
				return new WP_Error( 'cic_expo_review_closed', 'past' === $expo['status'] || time() > (int) $expo['end_ts'] ? 'This Expo is over.' : 'Publish the Expo before creating its portfolio review.', [ 'status' => 409 ] );
			}
			$tz    = cic_ev_tz();
			$uid   = cic_expo_review_uid( $expo_id );
			$id    = cic_rev_id( $uid, (int) $expo['start_ts'], $tz );
			$t     = cic_rev_tables()['events'];
			$text  = cic_expo_review_text( $expo, cic_expo_page_url() );
			$taken = (array) $wpdb->get_col( "SELECT slug FROM $t" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
			$now   = current_time( 'mysql', true );
			$ok    = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
				$t,
				[
					'id'       => $id,
					'uid'      => $uid,
					'slug'     => cic_rev_slug( $text['title'], (int) $expo['start_ts'], $tz, $taken ),
					'start_ts' => (int) $expo['start_ts'],
					'end_ts'   => (int) $expo['end_ts'],
					'allday'   => 0,
					'status'   => 'active',
					'settings' => '{}',
					'zoom'     => '',
					'created'  => $now,
					'updated'  => $now,
				] + $text
			);
			if ( ! $ok ) {
				return new WP_Error( 'cic_expo_db', 'The portfolio review couldn’t be created. Please try again.', [ 'status' => 500 ] );
			}
			if ( ! cic_expo_entry_of_kind( $expo_id, 'review' ) ) { // its Schedule Entry: the Expo's hours, fixed for Reviewers
				cic_expo_entry_put(
					$expo_id,
					[
						'kind'     => 'review',
						'title'    => $text['title'],
						'start_ts' => (int) $expo['start_ts'],
						'end_ts'   => (int) $expo['end_ts'],
						'audience' => 'reviewers',
						'fixed'    => 1,
					]
				);
			}
			return $id;
		}
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	cic_log( 'expo_review', 0, 'Created the Expo’s portfolio review (Expo #' . $expo_id . ')' );
	cic_ev_site_bust(); // the Reviews page lists it
	cic_expo_front_bust(); // and the Expo pages link to it
	return cic_rev_event( $id );
}

/**
 * After staff saved the Expo ($before and $after are its rows): its Review Event follows it. A cancelled Expo cancels it
 * (event_cancelled). Its time is its Schedule Entry's when it has one (spec point 22), else the Expo's hours: a new time
 * moves it (event_moved), with every Reviewer's times and booked session, and everyone booked gets an updated invite. Its
 * title, place and description follow the Expo's too. The move is compared with the Review Event itself, so saving again
 * finishes a move that couldn't be made before.
 *
 * @return string '' when all is done; otherwise what staff need to do, for a warning.
 */
function cic_expo_review_follow( array $before, array $after ): string {
	$row = cic_expo_review( (int) $after['id'] );
	if ( ! $row || cic_rev_is_cancelled( $row ) ) {
		return '';
	}
	if ( 'cancelled' === $after['status'] ) {
		return true === cic_rev_cancel_event( $row['id'] ) ? '' : 'The Expo is cancelled, but its portfolio review couldn’t be cancelled yet: someone else is changing it. Cancel it from Portfolio reviews.';
	}
	$entry = cic_expo_entry_of_kind( (int) $after['id'], 'review' );
	if ( $entry ) {
		$start = $entry['start_ts'];
		$end   = $entry['end_ts'];
		$moved = false;
	} else {
		$start = (int) $after['start_ts'];
		$end   = (int) $after['end_ts'];
		$moved = (int) $before['start_ts'] !== $start || (int) $before['end_ts'] !== $end;
	}
	return cic_expo_review_move( $row, $after, $start, $end, $moved, 'The Expo’s new date and time are saved, but its portfolio review couldn’t move with it yet' );
}

/**
 * Staff changed the Review Event's Schedule Entry: the Review Event moves to the entry's times (event_moved), as when the
 * Expo moves.
 *
 * @return string '' when all is done; otherwise what staff need to do, for a warning.
 */
function cic_expo_review_follow_entry( array $entry ): string {
	$expo = cic_expo_get( (int) $entry['expo_id'] );
	$row  = $expo ? cic_expo_review( $expo['id'] ) : null;
	if ( ! $row || cic_rev_is_cancelled( $row ) || 'cancelled' === $expo['status'] ) {
		return '';
	}
	return cic_expo_review_move( $row, $expo, (int) $entry['start_ts'], (int) $entry['end_ts'], false, 'The entry’s new time is saved, but the portfolio review couldn’t move with it yet' );
}

/**
 * Bring the Expo's Review Event to $start–$end and the Expo's words: write what event_moved asks for (the new times,
 * waiting to be applied: status moved, new_start, new_end), then ask for the Session Change.
 *
 * @param array  $row   The Review Event.
 * @param array  $expo  The Expo, for its words.
 * @param int    $start The new start.
 * @param int    $end   The new end.
 * @param bool   $moved Move it even when its times already match (the Expo's hours changed).
 * @param string $busy  The start of the warning when the move can't be made yet.
 * @return string '' when all is done; otherwise a warning for staff.
 */
function cic_expo_review_move( array $row, array $expo, int $start, int $end, bool $moved, string $busy ): string {
	global $wpdb;
	$moved = $moved || (int) $row['start_ts'] !== $start || (int) $row['end_ts'] !== $end;
	$text  = cic_expo_review_text( $expo, cic_expo_page_url() );
	$set   = array_diff_assoc( $text, array_intersect_key( $row, $text ) );
	if ( $moved ) {
		$set += [
			'status'    => 'moved',
			'new_start' => $start,
			'new_end'   => $end,
		];
	}
	if ( ! $set ) {
		return '';
	}
	if ( false === $wpdb->update( cic_rev_tables()['events'], $set + [ 'updated' => current_time( 'mysql', true ) ], [ 'id' => $row['id'] ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
		return $busy . ' (it couldn’t be saved). Save again, or open it in Portfolio reviews and shift every time to match.';
	}
	cic_ev_site_bust();
	cic_expo_front_bust(); // its title on the Expo pages
	if ( ! $moved ) {
		return '';
	}
	$ok = cic_rev_change( 'event_moved', [ 'event' => $row['id'] ] );
	if ( is_wp_error( $ok ) ) {
		return $busy . ' (' . $ok->get_error_message() . ') Open it in Portfolio reviews and shift every time to match.';
	}
	cic_log( 'rev_shift', 0, $row['title'] . ' moved with the Expo' );
	return '';
}

/**
 * An Expo Attendee cancelled: cancel their booked Review Sessions still to come at the Expo's Review Event, as if they had
 * cancelled each themselves (student_cancelled: their Reviewer is emailed). One that can't be (it's too late, or the event
 * is busy) stays booked and is logged; staff are alerted (cic_expo_review_kept_alert, called by the caller after its mail).
 *
 * A busy event is waited for as a student's own cancellation does; once one session is busy the rest are left without waiting again.
 *
 * @return array<int,string> The Slot start of each session that stays booked => 'closed' (the cancellation rule refused) or 'busy'.
 */
function cic_expo_review_cancel_for( int $expo_id, int $uid ): array {
	global $wpdb;
	$row  = cic_expo_review( $expo_id );
	$kept = [];
	if ( ! $row || cic_rev_is_cancelled( $row ) ) {
		return $kept;
	}
	$t    = cic_rev_tables()['sessions'];
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, slot_ts FROM $t WHERE event_id = %s AND student_id = %d AND status = 'booked' AND slot_ts > %d ORDER BY slot_ts", $row['id'], $uid, time() ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$busy = false;
	foreach ( $rows as $s ) {
		if ( $busy ) { // the event stayed busy: the rest are left too, without waiting again
			$kept[ (int) $s['slot_ts'] ] = 'busy';
			continue;
		}
		$ok = cic_rev_change( 'student_cancelled', [ 'session' => (int) $s['id'] ] );
		if ( is_wp_error( $ok ) ) {
			$busy                        = 'cic_rev_busy' === $ok->get_error_code();
			$kept[ (int) $s['slot_ts'] ] = $busy ? 'busy' : 'closed';
			cic_log( 'expo_review', $uid, 'Review Session #' . (int) $s['id'] . ' stays booked after the Expo sign-up was cancelled: ' . $ok->get_error_message() );
		}
	}
	return $kept;
}

/** Tell staff that a student who cancelled their Expo sign-up still has a review booked at $when ($why: 'closed' = too late to cancel online, 'busy' = the event stayed busy). */
function cic_expo_review_kept_alert( int $expo_id, int $uid, string $when, string $why = 'closed' ): void {
	$expo = cic_expo_get( $expo_id );
	$row  = cic_expo_review( $expo_id );
	$u    = get_userdata( $uid );
	if ( ! $expo || ! $u ) {
		return;
	}
	cic_email(
		'expo_alert_review_kept',
		cic_notify_to( 'expo' ),
		[
			'student'   => (string) $u->display_name,
			'when'      => $when,
			'why'       => cic_expo_review_kept_why( $why ),
			'expo'      => trim( (string) $expo['title'] ),
			'admin_url' => $row ? cic_rev_admin_url( $row['id'] ) : admin_url( 'admin.php?page=cic-events&tab=expo&expo=' . $expo_id ),
		]
	);
}

/**
 * A student booked a Review Session (cic_rev_book, after the event's lock): at the Expo's Review Event, that signs them up
 * to attend the Expo (source 'booking'). Already attending is fine.
 */
function cic_expo_review_booked( int $sid, int $student_id, string $event_id ): void {
	$row     = cic_rev_event( $event_id );
	$expo_id = $row ? cic_expo_review_expo_id( (string) $row['uid'] ) : 0;
	if ( ! $expo_id ) {
		return;
	}
	$res = cic_expo_attend( $expo_id, $student_id, 'booking' );
	if ( is_wp_error( $res ) && 'cic_expo_already' !== $res->get_error_code() ) {
		cic_log( 'expo_review', $student_id, 'Booked Review Session #' . $sid . ' but wasn’t signed up to attend the Expo: ' . $res->get_error_message() );
	}
}
add_action( 'cic_rev_booked', 'cic_expo_review_booked', 10, 3 );
