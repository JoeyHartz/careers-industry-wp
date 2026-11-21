<?php
/**
 * Events on the site: what a save does to the people signed up. A change of time or place moves the sign-ups with the
 * Event and emails them; a change of title refreshes what their account shows. Cancelling closes the sign-ups and emails
 * them (P6); a Cancelled Event nobody was told about can be restored (P7).
 */
defined( 'ABSPATH' ) || exit;

/** What a refused move tells staff: the sign-ups could not be moved, so the Event keeps its time and place. */
const CIC_EVENT_MOVE_BUSY = 'The time and place were not changed, because people were signing up for this Event at that moment. Its other details were saved. Save again to change the time or place.';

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
 * After a save of an Event's facts went through (cic_event_apply(), P2): its sign-up rows follow its start and get the
 * new title, time and place (P3); a Published Event that is not Cancelled moves people up its waitlist (P4); and when
 * cic_event_change_mails() says so, everyone signed up is sent event_changed through the queue. $old are the facts before
 * the save, $old_title the title then, $old_state its state then (a first publish counts as a Draft). Returns how many
 * were emailed, or -1 when the rows could not be moved even on a second try: the time and place are then put back as
 * they were (so the sign-ups and the Event agree), and nobody is emailed; the caller tells staff (CIC_EVENT_MOVE_BUSY).
 */
function cic_event_after_save( int $id, array $old, string $old_title, string $old_state ): int {
	$post = get_post( $id );
	if ( ! $post ) {
		return 0;
	}
	$tz    = cic_ev_tz();
	$new   = cic_event_facts( $id );
	$key   = '' !== $new['key'] ? $new['key'] : cic_event_key( $id );
	$title = (string) $post->post_title;
	$live  = 'publish' === $post->post_status && $new['cancelled'] <= 0;
	$plan  = cic_event_move_plan( $old, $new, $old_title !== $title, 'publish' === $post->post_status, $tz );
	if ( $plan['move'] ) {
		$copy  = cic_event_signup_copy( $title, $new, time(), $tz );
		$moved = cic_signup_move( $key, (int) $old['start'], $new['start'], $copy, $plan['rearm'] );
		if ( $moved < 0 ) {
			$moved = cic_signup_move( $key, (int) $old['start'], $new['start'], $copy, $plan['rearm'] );
		}
		if ( $moved < 0 ) {
			update_post_meta( $id, 'cic_ev_start', (int) $old['start'] );
			update_post_meta( $id, 'cic_ev_end', (int) $old['end'] );
			if ( ! empty( $old['allday'] ) ) {
				update_post_meta( $id, 'cic_ev_allday', 1 );
			} else {
				delete_post_meta( $id, 'cic_ev_allday' );
			}
			update_post_meta( $id, 'cic_ev_loc', (string) $old['loc'] );
			cic_event_upkeep_slug( $id ); // the address follows the start it kept
			return -1;
		}
	}
	if ( $live && $new['start'] > time() ) {
		$lock = 'signup_' . md5( $key . '|' . $new['start'] ); // the lock a sign-up or a cancel takes for this start
		if ( cic_lock( $lock, 10 ) ) {
			try {
				cic_signup_promote( $key, $new['start'] );
			} finally {
				cic_unlock( $lock );
			}
		}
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
}

/** P7: what staff read when a Cancelled Event cannot be restored. */
const CIC_EVENT_NO_RESTORE = 'People were emailed that this Event is cancelled, so it cannot be restored. Duplicate it to run it again.';

/** PURE. The cancel confirmation's sentence (P6): how many people cancelling emails. */
function cic_event_cancel_says( int $people ): string {
	if ( $people <= 0 ) {
		return 'Nobody is signed up, so nobody will be emailed. You can restore the Event afterwards.';
	}
	return 'Cancelling emails ' . ( 1 === $people ? '1 person who is' : $people . ' people who are' ) . ' signed up or on the waitlist. This cannot be undone once they are emailed.';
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
			$mailed = count( $rows );
			update_post_meta( $id, 'cic_ev_cancelled', time() );
			update_post_meta( $id, 'cic_ev_cancel_mailed', $mailed );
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
 * whether cic_ev_cancelled exists. Returns true, or a WP_Error when nothing was changed.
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
		delete_post_meta( $id, 'cic_ev_cancelled' );
		delete_post_meta( $id, 'cic_ev_cancel_mailed' );
		cic_ev_site_bust();
		cic_log( 'event_restored', 0, (string) $post->post_title );
		return true;
	} finally {
		cic_unlock( 'event_cancel_' . $id );
	}
}
