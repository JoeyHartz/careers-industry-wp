<?php
/**
 * Events on the site: what a save does to the people signed up. A change of time or place moves the sign-ups with the
 * Event and emails them; a change of title refreshes what their account shows.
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
