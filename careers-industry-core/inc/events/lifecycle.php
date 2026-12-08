<?php
/**
 * Events on the site: what a save does to the people signed up. A change of time or place moves the sign-ups with the
 * Event and emails them; a change of title refreshes what their account shows. Cancelling closes the sign-ups and emails
 * them (P6); a Cancelled Event nobody was told about can be restored (P7).
 */
defined( 'ABSPATH' ) || exit;

/** What a refused move tells staff: the sign-ups could not be moved, so the Event keeps its time and place. */
const CIC_EVENT_MOVE_BUSY = 'The time and place were not changed, because people were signing up for this Event at that moment. Its other details were saved. Save again to change the time or place.';

/** What a refused move tells staff when the Event's Review Event was busy (B2): the Event keeps its time. */
const CIC_EVENT_REV_BUSY = 'The time was not changed: its Review Event is busy right now. Save again in a moment.';

/** The same, when the save changed only the place (I2): the Event keeps its place, and nobody was sent an invite. */
const CIC_EVENT_REV_PLACE_BUSY = 'The place was not changed: its Review Event is busy right now. Save again in a moment.';

/** The same, when the save changed the time and the place. */
const CIC_EVENT_REV_BOTH_BUSY = 'The time and place were not changed: its Review Event is busy right now. Save again in a moment.';

/**
 * PURE. What staff are told when cic_event_after_save() could not move the Event's people: -1 the sign-ups were busy,
 * -2 its Review Event was busy for a change of time, -3 someone was attached before a change between all day and set
 * times, -4 its Review Event was busy for a change of place, -5 for a change of both.
 */
function cic_event_moved_says( int $moved ): string {
	return match ( $moved ) {
		-2      => CIC_EVENT_REV_BUSY,
		-3      => CIC_EVENT_REV_ALLDAY,
		-4      => CIC_EVENT_REV_PLACE_BUSY,
		-5      => CIC_EVENT_REV_BOTH_BUSY,
		default => CIC_EVENT_MOVE_BUSY,
	};
}

/**
 * PURE. The Details box's notice for an Event with a Review Event (B4's people: Reviewers, booked Review Sessions still
 * to come, the waitlist): '' when there is nobody.
 */
function cic_event_change_notice_rev( int $people ): string {
	if ( $people <= 0 ) {
		return '';
	}
	return 1 === $people ? '1 person is booked or reviewing and will be sent an updated invite if the time or place changes.' : $people . ' people are booked or reviewing and will be sent updated invites if the time or place changes.';
}

/** PURE. The Details box's notice before a save (spec 30): '' when nobody is signed up. */
function cic_event_change_notice( int $people ): string {
	if ( $people <= 0 ) {
		return '';
	}
	return ( 1 === $people ? '1 person is' : $people . ' people are' ) . ' signed up and will be emailed about a change of time or place.';
}

/**
 * PURE. Whether a save moves or refreshes an Event's sign-up rows, and whether the moved rows get their reminder again
 * (P3: the Chicago date of the start changed). Every save of a Published Event refreshes the rows' copies; any other
 * Event's rows are touched only when their start, their copies' time or place, or the title changed. Rows are found by
 * their start, so without a start before and after there is nothing to move.
 *
 * @return array{move: bool, rearm: bool}
 */
function cic_event_move_plan( array $old, array $new, bool $retitled, bool $published, DateTimeZone $tz ): array {
	$from  = (int) ( $old['start'] ?? 0 );
	$to    = (int) ( $new['start'] ?? 0 );
	$moved = $from !== $to;
	$move  = $from > 0 && $to > 0 && ( $published || $moved || $retitled || cic_event_change_mails( $old, $new, 'published' ) );
	return [
		'move'  => $move,
		'rearm' => $move && $moved && wp_date( 'Y-m-d', $from, $tz ) !== wp_date( 'Y-m-d', $to, $tz ),
	];
}

/** What a sign-up row keeps of its Event (title, when, loc), worded as cic_signup_add() words it. */
function cic_event_signup_copy( string $title, array $facts, int $now, DateTimeZone $tz ): array {
	return [
		'title' => $title,
		'when'  => cic_signup_when( cic_event_row( [ 'title' => $title ] + $facts, $now, $tz ) ),
		'loc'   => (string) ( $facts['loc'] ?? '' ),
	];
}

/**
 * A save's move could not be made: the Event's start, end and all day are put back as they were ($old), and its place
 * too when $place (sign-ups copy the place; a Review Event's booked people are told of a new place, so it goes back when
 * they could not be), and its address follows the start it kept.
 */
function cic_event_put_time_back( int $id, array $old, bool $place ): void {
	update_post_meta( $id, 'cic_ev_start', (int) $old['start'] );
	update_post_meta( $id, 'cic_ev_end', (int) $old['end'] );
	if ( ! empty( $old['allday'] ) ) {
		update_post_meta( $id, 'cic_ev_allday', 1 );
	} else {
		delete_post_meta( $id, 'cic_ev_allday' );
	}
	if ( $place ) {
		update_post_meta( $id, 'cic_ev_loc', (string) $old['loc'] );
	}
	cic_event_upkeep_slug( $id );
}

/**
 * After a save of an Event's facts went through (cic_event_apply(), P2): its sign-up rows follow its start and get the
 * new title, time and place (P3); a Published Event that is not Cancelled moves people up its waitlist (P4); and when
 * cic_event_change_mails() says so, everyone signed up is sent event_changed through the queue. $old are the facts before
 * the save, $old_title the title then, $old_state its state then (a first publish counts as a Draft). Returns how many
 * were emailed, or -1 when the rows could not be moved even on a second try: the time and place are then put back as
 * they were (so the sign-ups and the Event agree), and nobody is emailed; the caller tells staff (CIC_EVENT_MOVE_BUSY).
 * An Event with booking on has no sign-ups (B3): its Review Event follows it instead (cic_event_rev_follow(), B2), and
 * nobody is sent event_changed; event_moved (or event_place_changed, for a new place alone) tells the people booked.
 * When the Review Event was busy, what the save changed of the start, end and all day, and of the place, is put back, the
 * row takes the Event's words as it ends up, and -2 (the time), -4 (the place) or -5 (both) is returned
 * (cic_event_moved_says()); -3 when someone was attached to it between the save's check and a change between all day and
 * set times (CIC_EVENT_REV_ALLDAY). However it ends, it then fires cic_event_saved with $old and the facts read again
 * (after any cic_event_put_time_back()), so an Event's plan follows the day the Event really has.
 */
function cic_event_after_save( int $id, array $old, string $old_title, string $old_state ): int {
	$post = get_post( $id );
	if ( ! $post ) {
		return 0;
	}
	try {
		$tz    = cic_ev_tz();
		$new   = cic_event_facts( $id );
		$key   = '' !== $new['key'] ? $new['key'] : cic_event_key( $id );
		$title = (string) $post->post_title;
		$live  = 'publish' === $post->post_status && $new['cancelled'] <= 0;
		if ( $new['booking'] ) { // B2, B3: no sign-ups to move or email; the Review Event (when it has one yet) follows the Event
			$followed = cic_event_rev( $id ) ? cic_event_rev_follow( $id, $old ) : true;
			if ( is_wp_error( $followed ) ) {
				$d     = (array) $followed->get_error_data();
				$time  = 'cic_event_allday' === $followed->get_error_code() || ! empty( $d['time'] );
				$place = ! empty( $d['place'] );
				if ( $time ) {
					cic_event_put_time_back( $id, $old, $place );
				} elseif ( $place ) {
					update_post_meta( $id, 'cic_ev_loc', (string) $old['loc'] );
				}
				cic_event_rev_follow( $id, $old ); // the time and place are as the row has them again: only the words (the address too) are copied
				if ( 'cic_event_allday' === $followed->get_error_code() ) {
					return -3;
				}
				return $place ? ( $time ? -5 : -4 ) : -2;
			}
			return 0;
		}
		$plan = cic_event_move_plan( $old, $new, $old_title !== $title, 'publish' === $post->post_status, $tz );
		if ( $plan['move'] ) {
			$copy  = cic_event_signup_copy( $title, $new, time(), $tz );
			$moved = cic_signup_move( $key, (int) $old['start'], $new['start'], $copy, $plan['rearm'] );
			if ( $moved < 0 ) {
				$moved = cic_signup_move( $key, (int) $old['start'], $new['start'], $copy, $plan['rearm'] );
			}
			if ( $moved < 0 ) {
				cic_event_put_time_back( $id, $old, true );
				return -1;
			}
		}
		if ( $live && $new['start'] > time() ) {
			cic_signup_promote_now( $key, $new['start'] ); // under the lock a sign-up or a cancel takes for this start; whoever moves up is emailed after it (P5)
		}
		if ( ! cic_event_change_mails( $old, $new, $old_state ) ) {
			return 0;
		}
		$was  = cic_event_signup_copy( $old_title, $old, time(), $tz );
		$sent = 0;
		foreach ( cic_signup_people( $key, $new['start'] ) as $r ) {
			$m = cic_signup_mail_args(
				(int) $r->user_id,
				(array) $r,
				'changed',
				0,
				[
					'old_when' => $was['when'],
					'old_loc'  => $was['loc'],
				]
			);
			if ( $m && is_email( $m[1] ) ) {
				cic_email_queue( ...$m );
				++$sent;
			}
		}
		return $sent;
	} finally { // every way out of a save that went through, after any cic_event_put_time_back(): the facts as they end up
		do_action( 'cic_event_saved', $id, $old, cic_event_facts( $id ) );
	}
}

/** How a P5 refusal (cic_event_guard()) ends, for sign-ups and for a Review Event's people alike. */
const CIC_EVENT_GUARD_TAIL = ' for this Event. Cancel it instead, so they are told.';

/** B6: what staff read when an Event's Review Event was busy, so the Event was not cancelled. */
const CIC_EVENT_CANCEL_REV_BUSY = 'The Event was not cancelled: its Review Event is busy right now. Try again in a moment.';

/** P7: what staff read when a Cancelled Event cannot be restored. */
const CIC_EVENT_NO_RESTORE = 'People were emailed that this Event is cancelled, so it cannot be restored. Duplicate it to run it again.';

/** PURE. The cancel confirmation's sentence (P6): how many people cancelling emails. */
function cic_event_cancel_says( int $people ): string {
	if ( $people <= 0 ) {
		return 'Nobody is signed up, so nobody will be emailed. You can restore the Event afterwards.';
	}
	return 'Cancelling emails ' . ( 1 === $people ? '1 person who is' : $people . ' people who are' ) . ' signed up or on the waitlist. This cannot be undone once they are emailed.';
}

/**
 * PURE. The cancel confirmation's sentence: phase 2's (cic_event_cancel_says()) for an Event without a Review Event; for
 * one with ($booking), B6's, naming B4's people, who are booked, reviewing or on its waitlist. Nobody: phase 2's.
 */
function cic_event_cancel_sentence( int $people, bool $booking ): string {
	if ( ! $booking || $people <= 0 ) {
		return cic_event_cancel_says( $people );
	}
	return 'Cancelling emails ' . ( 1 === $people ? '1 person who is' : $people . ' people who are' ) . ' booked, reviewing or on the waitlist.';
}

/**
 * PURE. B6, P7: how many of a Review Event's people its cancellation told, for cic_ev_cancel_mailed. $before is B4's
 * people counted before the cancel took the Review Event's lock; $after B4's people after it (its Reviewers not declined
 * or withdrawn and its waitlist stay, its sessions still to come are 0 by then), $cancelled the Review Sessions it
 * cancelled. Never fewer than either count: someone who joined in between was told, and must keep Restore refused.
 */
function cic_event_rev_told( int $before, int $after, int $cancelled ): int {
	return max( 0, $before, $after + $cancelled );
}

/** PURE. "N people were emailed." after a cancel, and on a Cancelled Event's Details box. */
function cic_event_mailed_says( int $mailed ): string {
	return 1 === $mailed ? '1 person was emailed.' : max( 0, $mailed ) . ' people were emailed.';
}

/**
 * P6: cancel a Published Event that has not passed. Every live sign-up (confirmed or waitlist, at any start) is closed
 * and its person sent event_cancelled through the queue; the Event keeps its page, with "Cancelled", and leaves the lists.
 * cic_ev_cancelled holds when and cic_ev_cancel_mailed how many live sign-ups were closed: everyone the screen said would
 * be emailed, a person with no working email or no account any more included (they are counted but get nothing).
 * One cancel at a time per Event (lock event_cancel_<ID>), and the Event is read again inside it, so a second request
 * (a double submit, the confirmation sent again) changes nothing and emails nobody. The rows are closed under the sign-up
 * lock of the Event's start, the one a sign-up takes, so nobody signs up between the count and the close. Returns how many
 * were emailed (that same count), or a WP_Error when nothing was changed.
 *
 * B6: an Event with a Review Event cancels that before the Event is marked Cancelled (cic_rev_cancel_event(), a Session
 * Change that emails everyone it touches with the reviews code's own emails), and after its sign-ups are closed, so a
 * close that fails tells nobody; when it is busy, the sign-ups are opened again and nothing is cancelled. Its people (B4: Reviewers, booked
 * Review Sessions still to come, the waitlist) are counted into cic_ev_cancel_mailed with the sign-ups, and are never sent
 * the sign-ups' event_cancelled.
 *
 * @return int|WP_Error
 */
function cic_event_cancel( int $id ) {
	if ( ! cic_lock( 'event_cancel_' . $id, 10 ) ) {
		return new WP_Error( 'cic_event', 'This Event is being cancelled right now. Look at All events in a moment.' );
	}
	try {
		wp_cache_delete( $id, 'post_meta' ); // what the request that held the lock wrote, not this request's copy
		clean_post_cache( $id );
		$post = get_post( $id );
		if ( ! $post || 'ci_event' !== $post->post_type ) {
			return new WP_Error( 'cic_event', 'No such Event.' );
		}
		$f = cic_event_facts( $id );
		if ( $f['cancelled'] > 0 ) {
			return new WP_Error( 'cic_event', 'This Event is already Cancelled.' );
		}
		if ( 'published' !== cic_event_state( (string) $post->post_status, $f['end'], time(), false ) ) {
			return new WP_Error( 'cic_event', 'Only a Published Event that has not passed can be cancelled.' );
		}
		global $wpdb;
		$t    = cic_acct_tables()['signups'];
		$key  = '' !== $f['key'] ? $f['key'] : cic_event_key( $id );
		$lock = 'signup_' . md5( $key . '|' . $f['start'] ); // the lock a sign-up or a cancel takes for this start
		if ( ! cic_lock( $lock, 10 ) ) {
			return new WP_Error( 'cic_event', 'People were signing up for this Event at that moment, so it was not cancelled. Try again.' );
		}
		try {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table, under the sign-up lock
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE event_key = %s AND status IN ('confirmed','waitlist') ORDER BY id ASC", $key ) );
			if ( $rows && false === $wpdb->query( $wpdb->prepare( "UPDATE $t SET status = 'closed', updated = %s WHERE event_key = %s AND status IN ('confirmed','waitlist')", current_time( 'mysql', true ), $key ) ) ) {
				return new WP_Error( 'cic_event', 'The sign-ups could not be closed, so the Event was not cancelled. Try again.' );
			}
			// phpcs:enable
			$row        = cic_event_rev( $id );
			$rev_people = 0;
			if ( $row ) { // after the sign-ups are closed: the Review Event's cancel emails its people, which can't be taken back
				$before = cic_event_rev_counts( (string) $row['id'] )['people'];
				// cic_rev_cancel_event(), keeping the Session Change's answer: the Review Sessions it cancelled (and so told about)
				$done = cic_rev_change( 'event_cancelled', [ 'event' => (string) $row['id'] ] );
				if ( is_wp_error( $done ) ) {
					foreach ( $rows as $r ) { // nothing is cancelled: the sign-ups closed above are opened again as they were
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table, under the sign-up lock
						$wpdb->update(
							$t,
							[
								'status'  => (string) $r->status,
								'updated' => (string) $r->updated,
							],
							[
								'id'     => (int) $r->id,
								'status' => 'closed',
							]
						);
					}
					return new WP_Error( 'cic_event', CIC_EVENT_CANCEL_REV_BUSY );
				}
				// someone who joined between the first count and the Review Event's lock was told too: count after, never fewer
				$rev_people = cic_event_rev_told( $before, cic_event_rev_counts( (string) $row['id'] )['people'], count( (array) ( $done['sessions'] ?? [] ) ) );
			}
			$mailed = count( $rows ) + $rev_people;
			update_post_meta( $id, 'cic_ev_cancelled', time() );
			update_post_meta( $id, 'cic_ev_cancel_mailed', $mailed );
			update_post_meta( $id, '_cic_ev_touched', time() ); // the Site calendar's last change (cic_event_cal_stamp())
			if ( str_ends_with( (string) get_post_meta( $id, '_cic_ev_refused', true ), CIC_EVENT_GUARD_TAIL ) ) {
				delete_post_meta( $id, '_cic_ev_refused' ); // a refused move out of Published (P5) told staff to cancel: now they have
			}
			cic_ev_site_bust(); // before a waiting sign-up looks: the Event is no longer listed
		} finally {
			cic_unlock( $lock );
		}
		foreach ( $rows as $r ) {
			$m = cic_signup_mail_args( (int) $r->user_id, (array) $r, 'cancelled' );
			if ( $m && is_email( $m[1] ) ) {
				cic_email_queue( ...$m );
			}
		}
		$when = $f['start'] > 0 ? cic_event_when( $f['start'], max( $f['end'], $f['start'] ), $f['allday'], time(), cic_ev_tz() )['text'] : '';
		cic_log( 'event_cancelled', 0, (string) $post->post_title . ( '' !== $when ? ' (' . $when . ')' : '' ) . ', ' . cic_event_mailed_says( $mailed ) );
		return $mailed;
	} finally {
		cic_unlock( 'event_cancel_' . $id );
	}
}

/**
 * P7: restore a Cancelled Event whose cancellation emailed nobody. The two keys are removed, not set to 0: the lists ask
 * whether cic_ev_cancelled exists. B6: its Review Event, cancelled with it, is made active again first, under its own
 * lock (busy: nothing changes). Returns true, or a WP_Error when nothing was changed.
 *
 * @return true|WP_Error
 */
function cic_event_restore( int $id ) {
	if ( ! cic_lock( 'event_cancel_' . $id, 10 ) ) {
		return new WP_Error( 'cic_event', 'This Event is being cancelled right now. Look at All events in a moment.' );
	}
	try {
		wp_cache_delete( $id, 'post_meta' );
		$post = get_post( $id );
		if ( ! $post || 'ci_event' !== $post->post_type ) {
			return new WP_Error( 'cic_event', 'No such Event.' );
		}
		$f = cic_event_facts( $id );
		if ( $f['cancelled'] <= 0 ) {
			return new WP_Error( 'cic_event', 'This Event is not Cancelled.' );
		}
		if ( ! cic_event_can_restore( true, $f['cancel_mailed'] ) ) {
			return new WP_Error( 'cic_event', CIC_EVENT_NO_RESTORE );
		}
		$row = cic_event_rev( $id );
		if ( $row && cic_rev_is_cancelled( $row ) ) {
			$back = cic_rev_with_event(
				(string) $row['id'],
				function () use ( $row ) {
					global $wpdb;
					return false !== $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
						cic_rev_tables()['events'],
						[
							'status'  => 'active',
							'updated' => current_time( 'mysql', true ),
						],
						[
							'id'     => $row['id'],
							'status' => 'cancelled',
						]
					);
				}
			);
			if ( true !== $back ) {
				return new WP_Error( 'cic_event', 'The Event was not restored: its Review Event is busy right now. Try again in a moment.' );
			}
		}
		delete_post_meta( $id, 'cic_ev_cancelled' );
		delete_post_meta( $id, 'cic_ev_cancel_mailed' );
		update_post_meta( $id, '_cic_ev_touched', time() ); // later than the cancel, so a calendar app takes the Restore
		cic_ev_site_bust();
		cic_log( 'event_restored', 0, (string) $post->post_title );
		return true;
	} finally {
		cic_unlock( 'event_cancel_' . $id );
	}
}

/*
 * P5 and P9: an Event with people signed up cannot leave Published by any route, and a permanent delete confirms and
 * takes the Event's sign-up records with it.
 */

/**
 * PURE. P5: '' unless an Event that is Published ($old_status) would leave it ($new_status: draft, pending, private,
 * future or trash) while cic_event_guard() holds it (Published, not Past, not Cancelled, people signed up); then the
 * sentence that refuses it ($booking: the Event has a Review Event, and its sentence names B4's people).
 */
function cic_event_leave_decision( string $old_status, string $new_status, string $state, int $people, bool $booking = false ): string {
	if ( 'publish' !== $old_status || 'publish' === $new_status ) {
		return '';
	}
	return cic_event_guard( $state, $people, $booking );
}

/**
 * P5 for an Event as it is stored now: '' or the sentence that refuses taking it from Published to $to (any status but
 * publish; a permanent delete counts as leaving).
 */
function cic_event_leave_refusal( int $id, string $to = 'trash' ): string {
	$post = get_post( $id );
	if ( ! $post || 'ci_event' !== $post->post_type || 'publish' !== $post->post_status || 'publish' === $to ) {
		return '';
	}
	$f = cic_event_facts( $id );
	return cic_event_leave_decision( 'publish', $to, cic_event_state( 'publish', $f['end'], time(), $f['cancelled'] > 0 ), cic_event_people( $id ), null !== cic_event_rev( $id ) );
}

/** The P5 refusal this request made of a save of the Event ('' for none); with $why, records one. */
function cic_event_held( int $id, string $why = '' ): string {
	static $held = [];
	if ( '' !== $why ) {
		$held[ $id ] = $why;
	}
	return $held[ $id ] ?? '';
}

/** What a refusal leaves for the Details box and the block editor (_cic_ev_refused), as a refused save does. */
function cic_event_leave_record( int $id, string $why ): void {
	update_post_meta( $id, '_cic_ev_refused', $why );
}

/**
 * P9, B8: what a permanent delete of an Event takes that staff confirm: its sign-up records, in every status, and its
 * Review Event's Reviewers and Review Sessions, past or not (its waitlist and survey answers go too, unnamed).
 *
 * @return array{signups: int, reviewers: int, sessions: int}
 */
function cic_event_delete_counts( int $id ): array {
	global $wpdb;
	$t   = cic_acct_tables()['signups'];
	$row = cic_event_rev( $id );
	$rev = $row ? cic_event_rev_counts( (string) $row['id'] ) : [];
	return [
		'signups'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE event_key = %s", cic_event_key( $id ) ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		'reviewers' => (int) ( $rev['reviewers'] ?? 0 ),
		'sessions'  => (int) ( $rev['sessions'] ?? 0 ),
	];
}

/** P9, B8: how many records an Event has that a permanent delete must confirm (0: it is deleted as WordPress deletes it). */
function cic_event_delete_count( int $id ): int {
	return array_sum( cic_event_delete_counts( $id ) );
}

/** PURE. B8: what a permanent delete also takes, naming only the parts it has ('' for none). */
function cic_event_delete_parts( int $signups, int $reviewers, int $sessions ): string {
	$parts = [];
	foreach ( [
		[ $signups, 'sign-up record', 'sign-up records' ],
		[ $reviewers, 'Reviewer', 'Reviewers' ],
		[ $sessions, 'Review Session', 'Review Sessions' ],
	] as [ $n, $one, $many ] ) {
		if ( $n > 0 ) {
			$parts[] = $n . ' ' . ( 1 === $n ? $one : $many );
		}
	}
	$last = array_pop( $parts );
	return $parts ? implode( ', ', $parts ) . ' and ' . $last : (string) $last;
}

/** PURE. The permanent delete confirmation's sentence (P9, B8). */
function cic_event_delete_says( string $title, int $records, int $reviewers = 0, int $sessions = 0 ): string {
	$parts = cic_event_delete_parts( $records, $reviewers, $sessions );
	return 'Deleting "' . $title . '" permanently ' . ( '' !== $parts ? 'also deletes ' . $parts . '. This cannot be undone.' : 'cannot be undone.' );
}

/** PURE. What Empty Trash (or a bulk Delete Permanently) says about the Events it kept (P9). */
function cic_event_kept_says( int $kept ): string {
	return 1 === $kept ? '1 Event with sign-up or review records was kept. Delete it from its row to confirm.' : $kept . ' Events with sign-up or review records were kept. Delete each one from its row to confirm.';
}

/**
 * PURE. P9: what Empty Trash or a bulk Delete Permanently of Events does, from each requested post's type, status and
 * sign-up records ([ id => [ type, status, records ] ]). Only Events in the Trash are touched: those with records are
 * kept, the others deleted. Anything else in the request (a page, a post, an Event not in the Trash) is neither.
 *
 * @return array{delete: int[], keep: int[]}
 */
function cic_event_bulk_delete_split( array $posts ): array {
	$out = [
		'delete' => [],
		'keep'   => [],
	];
	foreach ( $posts as $id => $p ) {
		if ( 'ci_event' !== ( $p['type'] ?? '' ) || 'trash' !== ( $p['status'] ?? '' ) ) {
			continue;
		}
		$out[ (int) ( $p['records'] ?? 0 ) > 0 ? 'keep' : 'delete' ][] = (int) $id;
	}
	return $out;
}

/**
 * P9: whether this request confirmed the permanent delete of an Event (the confirmation screen's POST). With $allow it
 * confirms one; the flag lasts only as long as the request.
 */
function cic_event_delete_allowed( int $id, bool $allow = false ): bool {
	static $ok = [];
	if ( $allow ) {
		$ok[ $id ] = true;
	}
	return ! empty( $ok[ $id ] );
}

/** The status a REST save of an Event asks for: its own, or the one sent; a Published date ahead of now makes it scheduled, as wp_insert_post() does. */
function cic_event_rest_status( $prepared, WP_Post $stored ): string {
	$to = isset( $prepared->post_status ) ? (string) $prepared->post_status : (string) $stored->post_status;
	if ( 'publish' === $to ) {
		$gmt = ! empty( $prepared->post_date_gmt ) && '0000-00-00 00:00:00' !== $prepared->post_date_gmt ? (string) $prepared->post_date_gmt : ( ! empty( $prepared->post_date ) ? get_gmt_from_date( (string) $prepared->post_date ) : '' );
		if ( '' !== $gmt && strtotime( $gmt . ' UTC' ) - time() >= MINUTE_IN_SECONDS ) {
			$to = 'future';
		}
	}
	return $to;
}

/* The block editor and any REST client: a status other than Published asked for on a held Event is refused before anything is written. */
add_filter(
	'rest_pre_insert_ci_event',
	function ( $prepared, $request ) {
		$id     = (int) ( $prepared->ID ?? 0 );
		$stored = $id ? get_post( $id ) : null;
		if ( is_wp_error( $prepared ) || ! $stored ) {
			return $prepared;
		}
		$why = cic_event_leave_refusal( $id, cic_event_rest_status( $prepared, $stored ) );
		return '' !== $why ? new WP_Error( 'cic_event_guard', $why, [ 'status' => 409 ] ) : $prepared;
	},
	10,
	2
);

/*
 * The backstop for every other save (wp_update_post() from a form or from code): a held Event stays Published, with the
 * date it had, and what was refused is recorded. Writes made straight to the row (the Draft fallback of a refused first
 * publish, the address upkeep) do not pass through here; neither needs to, as nobody is signed up then or the status is
 * not changed.
 */
add_filter(
	'wp_insert_post_data',
	function ( $data, $postarr, $unsanitized = [], $update = false ) {
		$id = (int) ( $postarr['ID'] ?? 0 );
		if ( ! $update || ! $id || 'ci_event' !== ( $data['post_type'] ?? '' ) ) {
			return $data;
		}
		$why = cic_event_leave_refusal( $id, (string) ( $data['post_status'] ?? '' ) );
		if ( '' === $why ) {
			return $data;
		}
		$stored                = get_post( $id );
		$data['post_status']   = 'publish';
		$data['post_date']     = $stored->post_date;
		$data['post_date_gmt'] = $stored->post_date_gmt;
		cic_event_leave_record( $id, $why );
		cic_event_held( $id, $why ); // the Details box's save, later in this request, keeps saying so
		return $data;
	},
	10,
	4
);

/* Move to Trash, from anywhere: a held Event is not trashed. */
add_filter(
	'pre_trash_post',
	function ( $trash, $post ) {
		if ( null !== $trash || ! $post instanceof WP_Post || 'ci_event' !== $post->post_type ) {
			return $trash;
		}
		$why = cic_event_leave_refusal( (int) $post->ID, 'trash' );
		if ( '' === $why ) {
			return $trash;
		}
		cic_event_leave_record( (int) $post->ID, $why );
		return false;
	},
	10,
	2
);

/*
 * DELETE /wp/v2/ci_event/<id> (the block editor's Move to trash, or a REST client): the refusal as a 409 with its
 * sentence, before WordPress tries, so the editor shows the sentence rather than "The post cannot be deleted". A permanent
 * delete of an Event with sign-up records is sent to the Trash list, where it is confirmed.
 */
add_filter(
	'rest_request_before_callbacks',
	function ( $response, $handler, $request ) {
		if ( is_wp_error( $response ) || ! $request instanceof WP_REST_Request || 'DELETE' !== $request->get_method() ) {
			return $response;
		}
		$type = get_post_type_object( 'ci_event' );
		$base = $type && $type->rest_base ? $type->rest_base : 'ci_event';
		if ( ! preg_match( '#^/wp/v2/' . preg_quote( $base, '#' ) . '/(\d+)$#', $request->get_route(), $m ) || 'ci_event' !== get_post_type( (int) $m[1] ) ) {
			return $response;
		}
		$id = (int) $m[1];
		if ( ! current_user_can( 'delete_post', $id ) ) {
			return $response; // WordPress refuses it, and says nothing about who is signed up
		}
		$why = cic_event_leave_refusal( $id, 'trash' );
		$c   = '' === $why && rest_sanitize_boolean( $request['force'] ) && ! cic_event_delete_allowed( $id ) ? cic_event_delete_counts( $id ) : [];
		if ( array_sum( $c ) > 0 ) {
			$why = cic_event_delete_says( (string) get_post_field( 'post_title', $id, 'raw' ), $c['signups'], $c['reviewers'], $c['sessions'] ) . ' Delete it from the Trash, where you are asked to confirm.';
		}
		return '' !== $why ? new WP_Error( 'cic_event_guard', $why, [ 'status' => 409 ] ) : $response;
	},
	10,
	3
);

/*
 * A permanent delete. A held Event (P5) is never deleted; an Event with sign-up records only when this request
 * confirmed it (P9: the confirmation screen), so Empty Trash and WordPress's own clean-up of old Trash leave it.
 * The plugin's uninstall removes Events with direct queries, not through here.
 */
add_filter(
	'pre_delete_post',
	function ( $delete, $post ) {
		if ( null !== $delete || ! $post instanceof WP_Post || 'ci_event' !== $post->post_type ) {
			return $delete;
		}
		if ( '' !== cic_event_leave_refusal( (int) $post->ID, 'trash' ) ) {
			return false;
		}
		if ( ! cic_event_delete_allowed( (int) $post->ID ) && cic_event_delete_count( (int) $post->ID ) > 0 ) {
			return false;
		}
		return $delete;
	},
	10,
	2
);

/* P9, B8: an Event deleted permanently takes its sign-up records, in every status, and its Review Event with everything of it. */
add_action(
	'before_delete_post',
	function ( $id, $post = null ) {
		$post = $post instanceof WP_Post ? $post : get_post( (int) $id );
		if ( ! $post || 'ci_event' !== $post->post_type ) {
			return;
		}
		global $wpdb;
		$wpdb->delete( cic_acct_tables()['signups'], [ 'event_key' => cic_event_key( (int) $post->ID ) ], [ '%s' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = cic_event_rev( (int) $post->ID );
		if ( $row ) {
			$n = cic_event_rev_delete( (string) $row['id'] );
			cic_log( 'rev_event', 0, 'Deleted the Review Event of Event #' . (int) $post->ID . ' with it: ' . $n['reviewers'] . ' Reviewers, ' . $n['sessions'] . ' Review Sessions, ' . $n['waitlist'] . ' waitlist entries, ' . $n['answers'] . ' survey answers' );
		}
		cic_ev_site_bust();
	},
	10,
	2
);

/* The Trash list: an Event with sign-up records is deleted permanently from its confirmation screen. */
add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( $post instanceof WP_Post && 'ci_event' === $post->post_type && 'trash' === $post->post_status && isset( $actions['delete'] ) && cic_event_delete_count( (int) $post->ID ) > 0 ) {
			$actions['delete'] = '<a href="' . esc_url( cic_admin_url( 'cic-events', 'events', [ 'delete' => (int) $post->ID ] ) ) . '" class="submitdelete" aria-label="' . esc_attr( 'Delete “' . $post->post_title . '” permanently' ) . '">Delete Permanently</a>';
		}
		return $actions;
	},
	10,
	2
);

/*
 * Trash and delete links that bypass the screens above (post.php?action=trash|delete): a held Event says why it was not
 * moved, and a permanent delete of an Event with sign-up records goes to its confirmation, rather than WordPress's
 * "Error in moving the item to Trash".
 */
add_action(
	'admin_action_trash',
	function () {
		foreach ( array_map( 'intval', (array) ( $_REQUEST['post'] ?? [] ) ) as $id ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- refuses only; WordPress checks the nonce of what it does
			$why = current_user_can( 'delete_post', $id ) ? cic_event_leave_refusal( $id, 'trash' ) : '';
			if ( '' !== $why ) {
				wp_die(
					esc_html( $why ),
					'Not moved to the Trash',
					[
						'response'  => 409,
						'back_link' => true,
					]
				);
			}
		}
	}
);
add_action(
	'admin_action_delete',
	function () {
		global $pagenow;
		$id = 'post.php' === $pagenow && isset( $_GET['post'] ) && is_scalar( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- refuses or redirects to a read-only screen
		if ( ! $id || 'ci_event' !== get_post_type( $id ) || ! current_user_can( 'delete_post', $id ) ) {
			return;
		}
		$why = cic_event_leave_refusal( $id, 'trash' );
		if ( '' !== $why ) {
			wp_die(
				esc_html( $why ),
				'Not deleted',
				[
					'response'  => 409,
					'back_link' => true,
				]
			);
		}
		if ( cic_event_delete_count( $id ) > 0 ) {
			wp_safe_redirect( cic_admin_url( 'cic-events', 'events', [ 'delete' => $id ] ) );
			exit;
		}
	}
);

/*
 * Empty Trash, and Delete Permanently on several Events in the Trash list. WordPress stops at the first delete refused,
 * so when some of them have sign-up records this does the deleting: the others go, those are kept, and the list says how
 * many it kept.
 */
add_action(
	'load-edit.php',
	function () {
		global $typenow, $wpdb;
		if ( 'ci_event' !== $typenow || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- checked below, before anything is deleted
		$all = isset( $_REQUEST['delete_all'] ) || isset( $_REQUEST['delete_all2'] );
		$ids = [];
		if ( $all ) {
			$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'trash'", 'ci_event' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} elseif ( 'delete' === sanitize_key( $_REQUEST['action'] ?? '' ) && ! empty( $_REQUEST['post'] ) ) {
			$ids = array_map( 'intval', (array) $_REQUEST['post'] );
		}
		// phpcs:enable
		if ( ! $ids ) {
			return;
		}
		$found = [];
		foreach ( array_unique( $ids ) as $id ) {
			$type         = (string) get_post_type( $id );
			$status       = (string) get_post_status( $id );
			$found[ $id ] = [
				'type'    => $type,
				'status'  => $status,
				'records' => 'ci_event' === $type && 'trash' === $status ? cic_event_delete_count( $id ) : 0,
			];
		}
		$split = cic_event_bulk_delete_split( $found );
		if ( ! $split['keep'] ) {
			return; // WordPress deletes them its own way
		}
		check_admin_referer( 'bulk-posts' );
		$kept    = $split['keep'];
		$deleted = 0;
		foreach ( $split['delete'] as $id ) {
			if ( current_user_can( 'delete_post', $id ) && wp_delete_post( $id, true ) ) {
				++$deleted;
			}
		}
		cic_event_flash( cic_event_kept_says( count( $kept ) ), false );
		wp_safe_redirect( add_query_arg( [ 'deleted' => $deleted ], admin_url( 'edit.php?post_type=ci_event&post_status=trash' ) ) );
		exit;
	}
);
