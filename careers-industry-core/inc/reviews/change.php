<?php
/**
 * Portfolio reviews: Session Changes (CONTEXT.md, ADR 0003). Every change to Review Sessions goes through
 * cic_rev_change( $cause, $what ): one cause, touching exactly one Review Event. It takes that event's lock, reads the facts
 * again inside it, asks the pure planner (cic_rev_change_plan, which dev/checks.php tests) what to write and who to tell,
 * writes, lets go, then sends. It is the only code that writes a Review Session's status or SEQUENCE.
 *
 * Callers check permission first (REST, admin, signed links): the change trusts them. Rules (too late, already started,
 * already cancelled) are the planner's.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The causes, and the one key of $what that says what they touch. */
const CIC_REV_CAUSES = [
	'student_cancelled'  => 'session',
	'reviewer_cancelled' => 'session',
	'staff_cancelled'    => 'session',
	'reviewer_withdrew'  => 'reviewer',
	'reviewer_erased'    => 'reviewer',
	'student_erased'     => 'event',
	'event_cancelled'    => 'event',
];

/**
 * Apply one Session Change. $what holds what the cause touches: session (an ID), reviewer (a sign-up's ID), or event (an ID,
 * and student for student_erased). 'force' => true is for deleting an account, which can't be tried again: a busy event is
 * waited for, then gone ahead with.
 *
 * Returns [ 'sessions' => the Review Session IDs it changed ] ([] when there was nothing to do), or a WP_Error that changed
 * nothing: cic_rev_busy (503, try again), cic_rev_none (404), cic_rev_rule (400, data rule), cic_rev_cause (500).
 */
function cic_rev_change( string $cause, array $what ) {
	if ( ! isset( CIC_REV_CAUSES[ $cause ] ) ) {
		return new WP_Error( 'cic_rev_cause', 'Unknown change: ' . $cause, [ 'status' => 500 ] );
	}
	$event_id = cic_rev_change_event_id( $cause, $what );
	if ( '' === $event_id ) {
		return new WP_Error( 'cic_rev_none', cic_rev_change_none( $cause ), [ 'status' => 404 ] );
	}
	$erase = in_array( $cause, [ 'reviewer_erased', 'student_erased' ], true );
	$force = ! empty( $what['force'] );
	$lock  = 'rev_book_' . $event_id;
	$got   = cic_lock( $lock, $erase && ! $force ? 3 : 10 );
	if ( ! $got && ! $force ) {
		return new WP_Error( 'cic_rev_busy', 'Someone else is changing this event right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		$facts = cic_rev_change_facts( $cause, $what, $event_id ); // from here on, only what the database says now
		$plan  = cic_rev_change_plan( $cause, $what, $facts, time() );
		if ( $plan['error'] ) {
			$e = $plan['error'];
			return new WP_Error(
				$e['code'],
				$e['message'],
				[
					'status' => $e['status'],
					'rule'   => $e['rule'],
					'fields' => (object) $e['fields'], // the shape the pages read a form's errors from (cic_bad)
				]
			);
		}
		cic_rev_change_write( $plan, $facts );
	} finally {
		if ( $got ) {
			cic_unlock( $lock );
		}
	}
	cic_rev_change_tell( $plan, $facts );
	return [ 'sessions' => $plan['changed'] ];
}

/** The Review Event a change touches, read before its lock is taken ('' when what it names doesn't exist). */
function cic_rev_change_event_id( string $cause, array $what ): string {
	switch ( CIC_REV_CAUSES[ $cause ] ) {
		case 'session':
			$s = cic_rev_session( (int) ( $what['session'] ?? 0 ) );
			return $s ? (string) $s['event_id'] : '';
		case 'reviewer':
			$r = cic_rev_reviewer( (int) ( $what['reviewer'] ?? 0 ) );
			return $r ? (string) $r['event_id'] : '';
		default:
			$row = cic_rev_event( (string) ( $what['event'] ?? '' ) );
			return $row ? (string) $row['id'] : '';
	}
}

/** What a caller is told when a change names nothing that exists. */
function cic_rev_change_none( string $cause ): string {
	return [
		'session'  => 'No such review.',
		'reviewer' => 'No such sign-up.',
		'event'    => 'No such review event.',
	][ CIC_REV_CAUSES[ $cause ] ];
}

/**
 * Everything the planner needs, read inside the lock: event (the row, settings decoded), sessions (sid => row, with
 * student_name), reviewers (rid => row) and waiting (user IDs on the waitlist, for event_cancelled).
 */
function cic_rev_change_facts( string $cause, array $what, string $event_id ): array {
	global $wpdb;
	$t     = cic_rev_tables();
	$facts = [
		'event'     => cic_rev_event( $event_id ),
		'sessions'  => [],
		'reviewers' => [],
		'waiting'   => [],
	];
	$kind  = CIC_REV_CAUSES[ $cause ];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	if ( 'session' === $kind ) {
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['sessions']} WHERE id = %d AND event_id = %s", (int) $what['session'], $event_id ), ARRAY_A );
	} elseif ( 'reviewer' === $kind ) {
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['sessions']} WHERE reviewer_id = %d AND event_id = %s AND status = 'booked'", (int) $what['reviewer'], $event_id ), ARRAY_A );
	} elseif ( 'student_erased' === $cause ) {
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['sessions']} WHERE student_id = %d AND event_id = %s AND status = 'booked'", (int) ( $what['student'] ?? 0 ), $event_id ), ARRAY_A );
	} else {
		$rows                = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['sessions']} WHERE event_id = %s AND status = 'booked'", $event_id ), ARRAY_A );
		$facts['reviewers'] += array_column( cic_rev_reviewers_of( $event_id ), null, 'id' );
		$facts['waiting']    = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$t['waitlist']} WHERE event_id = %s", $event_id ) ) );
	}
	// phpcs:enable
	foreach ( $rows as $s ) {
		$stu                                 = get_userdata( (int) $s['student_id'] );
		$facts['sessions'][ (int) $s['id'] ] = $s + [ 'student_name' => $stu ? $stu->display_name : 'A student' ];
		$facts['reviewers'][ (int) $s['reviewer_id'] ] ??= cic_rev_reviewer( (int) $s['reviewer_id'] );
	}
	if ( 'reviewer' === $kind ) {
		$r = cic_rev_reviewer( (int) $what['reviewer'] );
		if ( $r && $r['event_id'] === $event_id ) {
			$facts['reviewers'][ (int) $r['id'] ] = $r;
		}
	}
	$facts['reviewers'] = array_filter( $facts['reviewers'] );
	return $facts;
}

/**
 * PURE. What a Session Change does, from the facts (cic_rev_change_facts) and now. Returns:
 * error (null, or code, message, status, rule, fields), event (columns to set), reviewers (rid => columns), sessions
 * (sid => columns, seq included), changed (session IDs), mail (each: template, to student|reviewer|user, id, sessions, method
 * CANCEL|REQUEST|'', send queue|now), alert (staff, '' for none), wait (opened: tell the waitlist), log (type, user, text).
 */
function cic_rev_change_plan( string $cause, array $what, array $facts, int $now ): array {
	$plan   = [
		'error'     => null,
		'event'     => [],
		'reviewers' => [],
		'sessions'  => [],
		'changed'   => [],
		'mail'      => [],
		'alert'     => '',
		'wait'      => [ 'opened' => false ],
		'log'       => null,
	];
	$fail   = function ( string $rule, string $message, string $code = 'cic_rev_rule', int $status = 400 ) use ( &$plan ) {
		$plan['error'] = [
			'code'    => $code,
			'message' => $message,
			'status'  => $status,
			'rule'    => 'cic_rev_rule' === $code ? $rule : '',
			'fields'  => [],
		];
		return $plan;
	};
	$row    = $facts['event'];
	$mail   = function ( string $template, string $to, int $id, array $sids, string $method = 'CANCEL' ) use ( &$plan ) {
		$plan['mail'][] = [
			'template' => $template,
			'to'       => $to,
			'id'       => $id,
			'sessions' => $sids,
			'method'   => $method,
			'send'     => 'queue',
		];
	};
	$cancel = function ( array $s, string $by ) use ( &$plan ) {
		$plan['sessions'][ (int) $s['id'] ] = [
			'status'       => 'cancelled',
			'cancelled_by' => $by,
			'seq'          => (int) $s['seq'] + 1, // a cancellation outranks every invite sent before it
		];
		$plan['changed'][]                  = (int) $s['id'];
	};
	if ( ! $row ) {
		return $fail( '', 'No such review event.', 'cic_rev_none', 404 );
	}

	switch ( $cause ) {
		case 'student_cancelled':
		case 'reviewer_cancelled':
		case 'staff_cancelled':
			$sid = (int) ( $what['session'] ?? 0 );
			$s   = $facts['sessions'][ $sid ] ?? null;
			$rv  = $s ? ( $facts['reviewers'][ (int) $s['reviewer_id'] ] ?? null ) : null;
			if ( ! $s || ! $rv ) {
				return $fail( '', 'No such review.', 'cic_rev_none', 404 );
			}
			if ( 'booked' !== $s['status'] ) {
				return $fail( 'already_cancelled', 'This review is already cancelled.' );
			}
			$by = strtok( $cause, '_' );
			if ( 'student' === $by && $now > (int) $row['start_ts'] - (int) $row['settings']['close_hours'] * 3600 ) {
				return $fail( 'closed', 'It’s too late to cancel here. Write to your reviewer or Industry Relations.' );
			}
			if ( $now >= (int) $s['slot_ts'] ) {
				return $fail( 'started', 'This review has already started.' );
			}
			$cancel( $s, $by );
			if ( 'student' === $by ) {
				$mail( 'rev_cancelled_student', 'reviewer', (int) $rv['id'], [ $sid ] );
			} elseif ( 'reviewer' === $by ) {
				$mail( 'rev_cancelled_reviewer', 'student', (int) $s['student_id'], [ $sid ] );
				$plan['alert'] = $rv['name'] . ' cancelled their review with ' . $s['student_name'] . ' at ' . cic_rev_slot_label( $s['slot_ts'] ) . '. The student was emailed a link to book another time.';
			} else {
				$mail( 'rev_cancelled_staff', 'student', (int) $s['student_id'], [ $sid ] );
				$mail( 'rev_cancelled_staff', 'reviewer', (int) $rv['id'], [ $sid ] );
			}
			$plan['wait']['opened'] = true;
			$plan['log']            = [ 'rev_cancel', (int) $s['student_id'], 'Review Session #' . $sid . ' cancelled by ' . $by ];
			return $plan;

		case 'reviewer_withdrew':
		case 'reviewer_erased':
			// Erasing a Reviewer's data is a withdrawal they didn't ask for: never refused, and told only if it mattered.
			$erase = 'reviewer_erased' === $cause;
			$rv    = $facts['reviewers'][ (int) ( $what['reviewer'] ?? 0 ) ] ?? null;
			if ( ! $rv ) {
				return $fail( '', 'No such sign-up.', 'cic_rev_none', 404 );
			}
			if ( 'withdrawn' === $rv['status'] ) {
				return $plan;
			}
			$active = in_array( $rv['status'], [ 'approved', 'pending' ], true ) && max( (int) $row['start_ts'], (int) $row['end_ts'] ) >= $now;
			if ( ! $erase && ! in_array( $rv['status'], [ 'approved', 'pending' ], true ) ) {
				return $fail( 'inactive', 'This sign-up isn’t active.' );
			}
			if ( ! $erase && ! $active ) {
				return $fail( 'past', 'This event has already happened.' );
			}
			$plan['reviewers'][ (int) $rv['id'] ] = [ 'status' => 'withdrawn' ]; // first, so no one books them meanwhile
			foreach ( $facts['sessions'] as $s ) {
				if ( (int) $s['reviewer_id'] === (int) $rv['id'] && 'booked' === $s['status'] && (int) $s['slot_ts'] > $now ) {
					$cancel( $s, 'reviewer' );
					$mail( 'rev_cancelled_reviewer', 'student', (int) $s['student_id'], [ (int) $s['id'] ] );
				}
			}
			$n = count( $plan['changed'] );
			if ( $active ) {
				$plan['alert'] = $rv['name'] . ' withdrew from this event. ' . ( $n ? $n . ( 1 === $n ? ' booked review was' : ' booked reviews were' ) . ' cancelled and the students were emailed a link to book another time.' : 'No reviews were booked with them.' );
			}
			$plan['wait']['opened'] = $n > 0;
			$plan['log']            = [ 'rev_withdraw', 0, 'Reviewer #' . (int) $rv['id'] . ' at ' . $row['title'] . ( $erase ? ' (data erased)' : '' ) ];
			return $plan;

		case 'student_erased':
			// as if the student cancelled each upcoming session themselves, whenever it is
			foreach ( $facts['sessions'] as $s ) {
				if ( (int) $s['student_id'] === (int) ( $what['student'] ?? 0 ) && 'booked' === $s['status'] && (int) $s['slot_ts'] > $now ) {
					$cancel( $s, 'student' );
					$mail( 'rev_cancelled_student', 'reviewer', (int) $s['reviewer_id'], [ (int) $s['id'] ] );
				}
			}
			$plan['wait']['opened'] = (bool) $plan['changed'];
			return $plan;

		case 'event_cancelled':
			if ( 'cancelled' === $row['status'] ) {
				return $plan; // nothing left to cancel
			}
			$plan['event'] = [
				'status'    => 'cancelled',
				'new_start' => 0,
				'new_end'   => 0,
			];
			$by_student    = [];
			$by_reviewer   = [];
			foreach ( $facts['sessions'] as $s ) {
				if ( 'booked' !== $s['status'] || (int) $s['slot_ts'] <= $now ) {
					continue; // already started: it happened
				}
				$cancel( $s, 'staff' );
				$by_student[ (int) $s['student_id'] ][]   = (int) $s['id'];
				$by_reviewer[ (int) $s['reviewer_id'] ][] = (int) $s['id'];
			}
			// everyone it touched is emailed once, with a calendar cancellation for each of their sessions
			foreach ( $by_student as $uid => $sids ) {
				$mail( 'rev_event_cancelled', 'student', $uid, $sids );
			}
			foreach ( $facts['reviewers'] as $rid => $rv ) {
				if ( in_array( $rv['status'], [ 'approved', 'pending' ], true ) || isset( $by_reviewer[ $rid ] ) ) {
					$mail( 'rev_event_cancelled', 'reviewer', (int) $rid, $by_reviewer[ $rid ] ?? [], isset( $by_reviewer[ $rid ] ) ? 'CANCEL' : '' );
				}
			}
			foreach ( $facts['waiting'] as $uid ) {
				if ( ! isset( $by_student[ (int) $uid ] ) ) {
					$mail( 'rev_event_cancelled', 'user', (int) $uid, [], '' );
				}
			}
			$plan['log'] = [ 'rev_event_cancelled', 0, $row['title'] . ' cancelled' ];
			return $plan;
	}
	return $fail( '', 'Unknown change: ' . $cause, 'cic_rev_cause', 500 );
}

/** Write a plan (inside the lock). */
function cic_rev_change_write( array $plan, array $facts ): void {
	global $wpdb;
	$t     = cic_rev_tables();
	$stamp = current_time( 'mysql', true );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the plugin's own tables
	if ( $plan['event'] ) {
		$wpdb->update( $t['events'], $plan['event'] + [ 'updated' => $stamp ], [ 'id' => $facts['event']['id'] ] );
	}
	foreach ( $plan['reviewers'] as $rid => $set ) {
		$wpdb->update( $t['reviewers'], $set + [ 'updated' => $stamp ], [ 'id' => (int) $rid ] );
	}
	foreach ( $plan['sessions'] as $sid => $set ) {
		$wpdb->update( $t['sessions'], $set + [ 'updated' => $stamp ], [ 'id' => (int) $sid ] );
	}
	// phpcs:enable
}

/** After the lock: the emails (rendered from what was just written), the staff alert, the waitlist and the log. */
function cic_rev_change_tell( array $plan, array $facts ): void {
	foreach ( $plan['mail'] as $m ) {
		cic_rev_change_mail( $m, $facts );
	}
	if ( '' !== $plan['alert'] ) {
		cic_rev_staff_alert( $facts['event'], $plan['alert'] );
	}
	if ( $plan['wait']['opened'] ) {
		cic_rev_slot_opened( (string) $facts['event']['id'] );
	}
	if ( $plan['log'] ) {
		cic_log( ...$plan['log'] );
	}
	if ( $plan['event'] ) {
		cic_ev_site_bust();
	}
}

/** Send one email of a plan: its words for the template and who it goes to, and the invites of its sessions. */
function cic_rev_change_mail( array $m, array $facts ): void {
	if ( ! function_exists( 'cic_email_queue' ) ) {
		return;
	}
	$ctx = array_values( array_filter( array_map( 'cic_rev_mail_ctx', $m['sessions'] ) ) );
	$row = $facts['event'];
	if ( 'reviewer' === $m['to'] ) {
		$rv    = $facts['reviewers'][ $m['id'] ] ?? null;
		$to    = $rv ? cic_rev_reviewer_email( $rv ) : '';
		$first = $rv ? cic_rev_first( $rv['name'] ) : '';
	} else {
		$u     = get_userdata( (int) $m['id'] );
		$to    = $u ? (string) $u->user_email : '';
		$first = $u ? cic_rev_first( $u->display_name ) : '';
	}
	if ( ! is_email( $to ) || ( $m['sessions'] && ! $ctx ) ) {
		return;
	}
	$c    = $ctx[0] ?? null;
	$vars = [ 'first' => $first ];
	switch ( $m['template'] ) {
		case 'rev_cancelled_student':
			$vars += [
				'student'     => $c['stu']->display_name,
				'when'        => $c['when'],
				'event_title' => $row['title'],
			];
			break;
		case 'rev_cancelled_reviewer':
		case 'rev_cancelled_staff':
			$vars += [
				'reviewer'    => 'reviewer' === $m['to'] ? $c['stu']->display_name : $c['rv']['name'],
				'when'        => $c['when'],
				'event_title' => $row['title'],
				'rebook_link' => cic_rev_rebook_url( (int) $c['s']['id'] ),
			];
			break;
		case 'rev_event_cancelled':
			$vars += [
				'event'       => $row['title'],
				'event_title' => $row['title'],
				'when'        => wp_date( 'D, M j', (int) $row['start_ts'], cic_ev_tz() ) . ' · ' . cic_rev_time( $row ),
			];
			break;
	}
	$ical = [];
	if ( $m['method'] && $ctx ) {
		$ical = 1 === count( $ctx ) ? cic_rev_ical_args( $c, $m['method'] ) : cic_rev_ical_many( $ctx, $m['method'] );
	}
	if ( 'now' === $m['send'] ) {
		cic_email( $m['template'], $to, $vars, $ical );
	} else {
		cic_email_queue( $m['template'], $to, $vars, $ical );
	}
}
