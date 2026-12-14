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
	'student_cancelled'     => 'session',
	'reviewer_cancelled'    => 'session',
	'staff_cancelled'       => 'session',
	'student_booked'        => 'reviewer',
	'staff_moved'           => 'session',
	'reviewer_withdrew'     => 'reviewer',
	'reviewer_erased'       => 'reviewer',
	'student_erased'        => 'event',
	'event_cancelled'       => 'event',
	'event_moved'           => 'event',
	'zoom_changed'          => 'event',
	'event_place_changed'   => 'event',
	'reviewer_room_changed' => 'reviewer',
];

/** What an updated invite says when only where a Review Session happens changed (a Reviewer's room, the Event's place). */
const CIC_REV_PLACE_TOLD = 'Where your review happens has changed: see Where below.';

/**
 * Run $fn while holding a Review Event's lock: the one lock every change to a Review Event, its Reviewers' times or its
 * sessions takes, so a booking can't land between another change's check and its write. $fn reads what it needs again
 * inside (only what the database says now). Returns what $fn returns, or a cic_rev_busy WP_Error (503) when the event stayed
 * busy, having run nothing. Options: wait (seconds, default 10); force (go ahead after the wait anyway: for deleting an
 * account, which can't be tried again); busy (the message).
 */
function cic_rev_with_event( string $event_id, callable $fn, array $opts = [] ) {
	$opts += [
		'wait'  => 10,
		'force' => false,
		'busy'  => 'Someone else is changing this event right now. Please try again in a moment.',
	];
	$lock  = 'rev_book_' . $event_id;
	$got   = cic_lock( $lock, (int) $opts['wait'] );
	if ( ! $got && ! $opts['force'] ) {
		return new WP_Error( 'cic_rev_busy', $opts['busy'], [ 'status' => 503 ] );
	}
	try {
		return $fn();
	} finally {
		if ( $got ) {
			cic_unlock( $lock );
		}
	}
}

/**
 * Apply one Session Change. $what holds what the cause touches: session (an ID), reviewer (a sign-up's ID), or event (an ID,
 * and student for student_erased). 'force' => true is for deleting an account, which can't be tried again: a busy event is
 * waited for, then gone ahead with.
 *
 * Returns [ 'sessions' => the Review Session IDs it changed ] ([] when there was nothing to do), or a WP_Error that changed
 * nothing: cic_rev_busy (503, try again), cic_rev_none (404), cic_rev_rule (400, data rule), cic_rev_cause (500), cic_rev_save (500, a write failed and was rolled back).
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
	$done  = cic_rev_with_event(
		$event_id,
		function () use ( $cause, $what, $event_id ) {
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
			$plan = cic_rev_change_write( $plan, $facts );
			return is_wp_error( $plan ) ? $plan : [ $plan, $facts ];
		},
		[
			'wait'  => $erase && ! $force ? 3 : 10,
			'force' => $force,
			'busy'  => 'student_booked' === $cause ? 'A lot of people are booking right now. Please try again in a moment.' : 'Someone else is changing this event right now. Please try again in a moment.',
		]
	);
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	[ $plan, $facts ] = $done;
	if ( $plan['event'] ) {
		$facts['event'] = cic_rev_event( '' !== $plan['rekey'] ? $plan['rekey'] : $event_id ) ?: $facts['event']; // the emails show it as it is now
	}
	cic_rev_change_tell( $plan, $facts );
	return [
		'sessions' => $plan['changed'],
		'event'    => (string) $facts['event']['id'],
	];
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
		'mine'      => [],
		'tz'        => cic_ev_tz(),
	];
	$kind  = CIC_REV_CAUSES[ $cause ];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	if ( 'staff_moved' === $cause ) { // the session, and every booked one of the Reviewer it moves to
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['sessions']} WHERE event_id = %s AND ( id = %d OR ( reviewer_id = %d AND status = 'booked' ) )", $event_id, (int) $what['session'], (int) ( $what['reviewer'] ?? 0 ) ), ARRAY_A );
		$to   = cic_rev_reviewer( (int) ( $what['reviewer'] ?? 0 ) );
		if ( $to ) {
			$facts['reviewers'][ (int) $to['id'] ] = $to;
		}
	} elseif ( 'session' === $kind ) {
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
	if ( 'reviewer_room_changed' === $cause ) {
		$facts['next_room'] = cic_rev_next_room( $event_id ); // inside the lock, so two moves to Zoom at once can't take one room (Q6)
		$facts['rooms']     = []; // the Reviewer Rooms taken, read under the lock, so a room staff name is checked where it is written
		foreach ( cic_rev_reviewers_of( $event_id ) as $x ) {
			if ( 'zoom' === $x['mode'] && in_array( $x['status'], [ 'pending', 'approved' ], true ) && (int) $x['room'] > 0 ) {
				$facts['rooms'][] = [
					'id'   => (int) $x['id'],
					'room' => (int) $x['room'],
					'name' => (string) $x['name'],
				];
			}
		}
	}
	if ( 'event_moved' === $cause && $facts['event'] && (int) $facts['event']['new_start'] > 0 ) {
		$new_id         = cic_rev_next_id( $facts['event'], (int) $facts['event']['new_start'], $facts['tz'] );
		$facts['clash'] = $new_id !== $event_id && (bool) cic_rev_event( $new_id );
	}
	$facts['reviewers'] = array_filter( $facts['reviewers'] );
	$student            = 'student_booked' === $cause ? (int) ( $what['student'] ?? 0 ) : (int) ( $facts['sessions'][ (int) ( $what['session'] ?? 0 ) ]['student_id'] ?? 0 );
	if ( $student > 0 ) {
		$facts['mine'] = cic_rev_student_slots( $student, $event_id );
	}
	return $facts;
}

/**
 * PURE. What a Session Change does, from the facts (cic_rev_change_facts) and now. Returns:
 * error (null, or code, message, status, rule, fields), event (columns to set), reviewers (rid => columns), sessions
 * (sid => columns, seq included), changed (session IDs), mail (each: template, to student|reviewer|user, id, sessions, method
 * CANCEL|REQUEST|'', send queue|now), alert (staff, '' for none), wait (opened: tell the waitlist), log (type, user, text).
 */
function cic_rev_change_plan( string $cause, array $what, array $facts, int $now ): array {
	$plan = [
		'error'     => null,
		'event'     => [],
		'reviewers' => [],
		'sessions'  => [],
		'insert'    => [],
		'rekey'     => '',
		'changed'   => [],
		'mail'      => [],
		'alert'     => '',
		'wait'      => [
			'opened' => false,
			'leave'  => 0,
		],
		'log'       => null,
	];
	$fail = function ( string $rule, string $message, string $code = 'cic_rev_rule', int $status = 400, array $fields = [] ) use ( &$plan ) {
		$plan['error'] = [
			'code'    => $code,
			'message' => $message,
			'status'  => $status,
			'rule'    => 'cic_rev_rule' === $code ? $rule : '',
			'fields'  => $fields,
		];
		return $plan;
	};
	$row  = $facts['event'];
	$mail = function ( string $template, string $to, int $id, array $sids, string $method = 'CANCEL', array $more = [] ) use ( &$plan ) {
		$plan['mail'][] = $more + [
			'template' => $template,
			'to'       => $to,
			'id'       => $id,
			'sessions' => $sids, // 0 is the session this change books
			'method'   => $method,
			'send'     => 'queue',
			'changed'  => '',
		];
	};
	// the Slot starts a Reviewer has booked, from the facts (the loader reads every booked session of the Reviewers involved)
	$taken  = function ( int $rid ) use ( $facts ) {
		$out = [];
		foreach ( $facts['sessions'] as $x ) {
			if ( (int) $x['reviewer_id'] === $rid && 'booked' === $x['status'] ) {
				$out[] = (int) $x['slot_ts'];
			}
		}
		return $out;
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
			if ( 'student' === $by && cic_rev_timing( $row, $now )['closed'] ) {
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
			if ( 'reviewer' === $by ) { // they can't make that time: it is no longer offered, so no one is told it opened
				$plan['reviewers'][ (int) $rv['id'] ] = [ 'slots' => wp_json_encode( array_values( array_diff( cic_rev_offered( $rv ), [ (int) $s['slot_ts'] ] ) ) ) ];
			} else {
				$plan['wait']['opened'] = true;
			}
			$plan['log'] = [ 'rev_cancel', (int) $s['student_id'], 'Review Session #' . $sid . ' cancelled by ' . $by ];
			return $plan;

		case 'student_booked':
			$rv    = $facts['reviewers'][ (int) ( $what['reviewer'] ?? 0 ) ] ?? null;
			$share = (array) ( $what['share'] ?? [] ) + [
				'areas' => [],
				'note'  => '',
				'url'   => '',
				'pdf'   => false,
			];
			$walk  = ! empty( $what['walkin'] ); // staff adding a student: the student's own rules don't apply
			$slot  = (int) ( $what['slot'] ?? 0 );
			if ( ! $rv ) {
				return $fail( '', 'No such reviewer.', 'cic_rev_none', 404 );
			}
			if ( ! cic_rev_takes_changes( $row ) ) {
				return $fail( 'event_inactive', 'This event isn’t taking bookings.' );
			}
			$per  = max( 1, (int) $row['settings']['per_student'] );
			$code = cic_rev_book_check(
				[
					'now'           => $now,
					'windows'       => cic_rev_timing( $row, $now ),
					'slot'          => $slot,
					'len_min'       => max( 1, (int) $row['settings']['len'] ),
					'reviewer'      => [
						'status' => $rv['status'],
						'slots'  => cic_rev_offered( $rv ),
					],
					'taken'         => $taken( (int) $rv['id'] ),
					'mine'          => $facts['mine'],
					'per_student'   => $per,
					'has_portfolio' => $share['pdf'] || '' !== $share['url'],
					'note'          => $share['note'],
					'staff'         => $walk,
				]
			);
			if ( '' !== $code ) {
				return $fail( $code, cic_rev_book_message( $code, $per ), 'cic_rev_rule', 400, in_array( $code, [ 'note', 'portfolio' ], true ) ? [ $code => cic_rev_book_message( $code ) ] : [] );
			}
			$plan['insert'] = [
				'event_id'    => $row['id'],
				'reviewer_id' => (int) $rv['id'],
				'student_id'  => (int) $what['student'],
				'slot_ts'     => $slot,
				'status'      => 'booked',
				'areas'       => wp_json_encode( array_values( (array) $share['areas'] ) ),
				'note'        => (string) $share['note'],
				'url'         => (string) $share['url'],
				'pdf'         => $share['pdf'] ? 1 : 0,
			];
			$mail( 'rev_booked_student', 'student', (int) $what['student'], [ 0 ], 'REQUEST', [ 'send' => 'now' ] ); // both at once, like sign-up confirmations
			$mail( 'rev_booked_reviewer', 'reviewer', (int) $rv['id'], [ 0 ], 'REQUEST', [ 'send' => 'now' ] );
			$plan['wait']['leave'] = (int) $what['student']; // a student who books is no longer waiting
			$plan['log']           = [ 'rev_book', (int) $what['student'], 'Review Session at ' . $row['title'] ];
			return $plan;

		case 'staff_moved':
			$sid  = (int) ( $what['session'] ?? 0 );
			$s    = $facts['sessions'][ $sid ] ?? null;
			$was  = $s ? ( $facts['reviewers'][ (int) $s['reviewer_id'] ] ?? null ) : null;
			$rv   = $facts['reviewers'][ (int) ( $what['reviewer'] ?? 0 ) ] ?? null;
			$slot = (int) ( $what['slot'] ?? 0 );
			if ( ! $s || ! $was ) {
				return $fail( '', 'No such review.', 'cic_rev_none', 404 );
			}
			if ( 'booked' !== $s['status'] ) {
				return $fail( 'already_cancelled', 'This review is already cancelled.' );
			}
			if ( ! cic_rev_takes_changes( $row ) ) {
				return $fail( 'event_inactive', 'This event isn’t taking changes until its alert is dealt with.' );
			}
			if ( ! $rv || $rv['event_id'] !== $s['event_id'] ) {
				return $fail( 'reviewer', 'That reviewer isn’t at this event.' );
			}
			if ( (int) $s['reviewer_id'] === (int) $rv['id'] && (int) $s['slot_ts'] === $slot ) {
				return $fail( 'same_cell', 'Pick a different time.' );
			}
			$mine = array_values( array_diff( array_map( 'intval', $facts['mine'] ), [ (int) $s['slot_ts'] ] ) ); // its own time doesn't count against it
			$code = cic_rev_book_check(
				[
					'now'           => $now,
					'windows'       => [
						'book_open' => 0,
						'close'     => PHP_INT_MAX,
					],
					'slot'          => $slot,
					'len_min'       => max( 1, (int) $row['settings']['len'] ),
					'reviewer'      => [
						'status' => $rv['status'],
						'slots'  => cic_rev_offered( $rv ),
					],
					'taken'         => $taken( (int) $rv['id'] ),
					'mine'          => $mine,
					'per_student'   => PHP_INT_MAX,
					'has_portfolio' => true,
					'note'          => 'staff',
					'staff'         => true,
				]
			);
			if ( '' !== $code ) {
				return $fail( $code, cic_rev_book_message( $code ) );
			}
			$set = [
				'reviewer_id' => (int) $rv['id'],
				'slot_ts'     => $slot,
				'seq'         => (int) $s['seq'] + 1, // the updated invite outranks the one sent before
			];
			if ( ! cic_rev_same_day( $slot, (int) $s['slot_ts'], $facts['tz'] ) ) {
				$set['reminded'] = 0; // another day: the day-before reminder is still to come
			}
			$plan['sessions'][ $sid ] = $set;
			$plan['changed'][]        = $sid;
			$at                       = cic_rev_slot_label( $slot );
			$then                     = cic_rev_slot_label( (int) $s['slot_ts'] );
			if ( (int) $rv['id'] === (int) $was['id'] ) {
				$told = 'Your review has moved: it is now at ' . $at . ', not ' . $then . '.';
				$mail( 'rev_booked_student', 'student', (int) $s['student_id'], [ $sid ], 'REQUEST', [ 'changed' => $told ] );
				$mail( 'rev_booked_reviewer', 'reviewer', (int) $rv['id'], [ $sid ], 'REQUEST', [ 'changed' => $told ] );
			} else {
				$mail( 'rev_booked_student', 'student', (int) $s['student_id'], [ $sid ], 'REQUEST', [ 'changed' => 'Your reviewer changed: it is now ' . $rv['name'] . ' at ' . $at . ', not ' . $was['name'] . ' at ' . $then . '.' ] );
				$mail(
					'rev_booked_reviewer',
					'reviewer',
					(int) $rv['id'],
					[ $sid ],
					'REQUEST',
					[
						'changed'        => 'This review was moved to you: ' . $s['student_name'] . ' at ' . $at . ' (it was with ' . $was['name'] . ' at ' . $then . ').',
						'changed_hidden' => 'This review was moved to you: a student at ' . $at . ' (it was with ' . $was['name'] . ' at ' . $then . ').', // S4: for a Reviewer who may not see the student yet
					]
				);
				// the Reviewer it moved away from: a cancellation of the old time, in their calendar
				$mail(
					'rev_cancelled_staff',
					'reviewer',
					(int) $was['id'],
					[ $sid ],
					'CANCEL',
					[
						'was' => [
							'reviewer' => (int) $was['id'],
							'slot'     => (int) $s['slot_ts'],
						],
					]
				);
			}
			$plan['log'] = [ 'rev_move', (int) $s['student_id'], 'Review Session #' . $sid . ' moved' ];
			return $plan;

		case 'event_moved':
			// Its Event or the Expo moved it (ADR 0001): its start and end, every Reviewer's offered Slots and every booked session move
			// by the same Slot of the day, wherever the new one falls (a clock change in between included).
			if ( 'moved' !== $row['status'] || (int) $row['new_start'] <= 0 ) {
				return $fail( 'not_moved', 'This Review Event isn’t waiting to be shifted.' );
			}
			if ( ! empty( $facts['clash'] ) ) {
				return $fail( 'clash', 'Another Review Event is already on that date, so this one can’t move there. Cancel this one instead.' );
			}
			$tz    = $facts['tz'];
			$start = (int) $row['new_start'];
			$end   = (int) $row['new_end'];
			$grid  = fn( $a, $b ) => cic_rev_slots( $a, $b, ! empty( $row['allday'] ), max( 1, (int) $row['settings']['len'] ), max( 0, (int) $row['settings']['gap'] ), $tz );
			$old   = $grid( (int) $row['start_ts'], (int) $row['end_ts'] );
			$new   = $grid( $start, $end );
			$map   = [];
			foreach ( $old as $i => $ts ) {
				if ( isset( $new[ $i ] ) ) {
					$map[ $ts ] = $new[ $i ];
				}
			}
			$delta  = $start - (int) $row['start_ts'];
			$move   = fn( $ts ) => $map[ (int) $ts ] ?? (int) $ts + $delta;
			$booked = [];
			// an Event's save that also changed its place (what loc): written with the move, and told in the same invite
			$placed = isset( $what['loc'] ) && trim( (string) $what['loc'] ) !== trim( (string) $row['loc'] );
			foreach ( $facts['sessions'] as $sid => $s ) {
				if ( 'booked' !== $s['status'] ) {
					continue;
				}
				$to                                  = $move( $s['slot_ts'] );
				$booked[ (int) $s['reviewer_id'] ][] = $to;
				$here                                = $placed && 'zoom' !== ( $facts['reviewers'][ (int) $s['reviewer_id'] ]['mode'] ?? '' ); // a Zoom review's Where is the link
				if ( $to === (int) $s['slot_ts'] && ! ( $here && $to > $now ) ) {
					continue; // only the event's end moved: this session's time (and place) is the same, so nobody is told
				}
				$set = $to === (int) $s['slot_ts'] ? [] : [ 'slot_ts' => $to ];
				if ( ! cic_rev_same_day( $to, (int) $s['slot_ts'], $tz ) ) {
					$set['reminded'] = 0; // another day: the day-before reminder is still to come
				}
				if ( $to > $now ) { // one still to come: an updated invite
					$set['seq'] = (int) $s['seq'] + 1;
					$told       = $to === (int) $s['slot_ts'] ? CIC_REV_PLACE_TOLD : 'Your review has moved with the event: it is now at ' . cic_rev_slot_label( $to ) . ', not ' . cic_rev_slot_label( (int) $s['slot_ts'] ) . '.' . ( $here ? ' Where it happens has changed too: see Where below.' : '' );
					$mail( 'rev_booked_student', 'student', (int) $s['student_id'], [ (int) $sid ], 'REQUEST', [ 'changed' => $told ] );
					$mail( 'rev_booked_reviewer', 'reviewer', (int) $s['reviewer_id'], [ (int) $sid ], 'REQUEST', [ 'changed' => $told ] );
				}
				$plan['sessions'][ (int) $sid ] = $set;
				$plan['changed'][]              = (int) $sid;
			}
			foreach ( $facts['reviewers'] as $rid => $rv ) {
				$keep                                     = array_values( array_filter( array_map( $move, cic_rev_offered( $rv ) ), fn( $ts ) => in_array( $ts, $new, true ) || in_array( $ts, $booked[ (int) $rid ] ?? [], true ) ) );
				$plan['reviewers'][ (int) $rid ]['slots'] = wp_json_encode( $keep );
				if ( ! cic_rev_same_day( $start, (int) $row['start_ts'], $tz ) ) {
					$plan['reviewers'][ (int) $rid ]['scheduled'] = 0; // another day: the schedule the day before is still to come
				}
			}
			$plan['event'] = [
				'start_ts'  => $start,
				'end_ts'    => $end,
				'new_start' => 0,
				'new_end'   => 0,
				'status'    => 'active',
			] + ( $placed ? [ 'loc' => (string) $what['loc'] ] : [] );
			$new_id        = cic_rev_next_id( $row, $start, $tz );
			$plan['rekey'] = $new_id !== $row['id'] ? $new_id : ''; // the Expo's new date is a new ID: everything that points at the event follows it (an Event's keeps its own)
			return $plan;

		case 'zoom_changed':
			$link = (string) ( $what['zoom'] ?? '' );
			if ( $link === (string) $row['zoom'] ) {
				return $plan;
			}
			$plan['event'] = [ 'zoom' => $link ];
			if ( '' === $link ) {
				return $plan; // taken away: there is no new link to send
			}
			// everyone with a Zoom review still to come: each student, and each Reviewer once with an invite for each session
			$per = [];
			foreach ( $facts['sessions'] as $sid => $s ) {
				$rv = $facts['reviewers'][ (int) $s['reviewer_id'] ] ?? null;
				if ( ! $rv || 'zoom' !== ( $rv['mode'] ?? '' ) || 'booked' !== $s['status'] || (int) $s['slot_ts'] <= $now ) {
					continue;
				}
				$plan['sessions'][ (int) $sid ] = [ 'seq' => (int) $s['seq'] + 1 ];
				$plan['changed'][]              = (int) $sid;
				$per[ (int) $rv['id'] ][]       = (int) $sid;
				$mail( 'rev_link_changed', 'student', (int) $s['student_id'], [ (int) $sid ], 'REQUEST' );
			}
			foreach ( $per as $rid => $sids ) {
				$mail( 'rev_link_changed', 'reviewer', $rid, $sids, 'REQUEST' );
			}
			return $plan;

		case 'event_place_changed':
			// Its Event's place changed (spec 41): each in-person session still to come gets an updated invite whose Where is
			// the new place, sent to its student and its Reviewer, as for a Reviewer's room. A Zoom session's Where is the link.
			$loc = (string) ( $what['loc'] ?? '' );
			if ( $loc === (string) $row['loc'] ) {
				return $plan;
			}
			$plan['event'] = [ 'loc' => $loc ];
			if ( trim( $loc ) === trim( (string) $row['loc'] ) || cic_rev_is_cancelled( $row ) ) {
				return $plan; // only spaces changed, or nobody is booked any more: the row just takes it
			}
			foreach ( $facts['sessions'] as $sid => $s ) {
				$rv = $facts['reviewers'][ (int) $s['reviewer_id'] ] ?? null;
				if ( ! $rv || 'zoom' === ( $rv['mode'] ?? '' ) || 'booked' !== $s['status'] || (int) $s['slot_ts'] <= $now ) {
					continue;
				}
				$plan['sessions'][ (int) $sid ] = [ 'seq' => (int) $s['seq'] + 1 ];
				$plan['changed'][]              = (int) $sid;
				$mail( 'rev_booked_student', 'student', (int) $s['student_id'], [ (int) $sid ], 'REQUEST', [ 'changed' => CIC_REV_PLACE_TOLD ] );
				$mail( 'rev_booked_reviewer', 'reviewer', (int) $rv['id'], [ (int) $sid ], 'REQUEST', [ 'changed' => CIC_REV_PLACE_TOLD ] );
			}
			return $plan;

		case 'reviewer_room_changed':
			$rv  = $facts['reviewers'][ (int) ( $what['reviewer'] ?? 0 ) ] ?? null;
			$set = (array) ( $what['set'] ?? [] );
			if ( ! $rv ) {
				return $fail( '', 'No such sign-up.', 'cic_rev_none', 404 );
			}
			if ( ! $set ) {
				return $plan;
			}
			if ( 'zoom' === ( $set['mode'] ?? '' ) && ! isset( $set['room'] ) ) { // a Reviewer's own move to Zoom (Q6): their room, else the next free one, read under the lock
				$set['room'] = 'zoom' === ( $rv['mode'] ?? '' ) && (int) ( $rv['room'] ?? 0 ) > 0 ? (int) $rv['room'] : (int) ( $facts['next_room'] ?? 1 ); // a room left on an in-person row is not theirs
			} elseif ( (int) ( $set['room'] ?? 0 ) > 0 && 'zoom' === ( $set['mode'] ?? $rv['mode'] ?? '' ) ) { // a room the caller named (staff's): not one another Reviewer has
				foreach ( (array) ( $facts['rooms'] ?? [] ) as $x ) {
					if ( (int) $x['id'] !== (int) $rv['id'] && (int) $x['room'] === (int) $set['room'] ) {
						return $fail( 'room_taken', 'Reviewer Room ' . (int) $set['room'] . ' is already ' . $x['name'] . '’s. Pick another number.' );
					}
				}
			}
			$plan['reviewers'][ (int) $rv['id'] ] = $set;
			if ( cic_rev_where( $row, $set + $rv ) === cic_rev_where( $row, $rv ) ) {
				return $plan;
			}
			foreach ( $facts['sessions'] as $sid => $s ) {
				if ( (int) $s['reviewer_id'] !== (int) $rv['id'] || 'booked' !== $s['status'] || (int) $s['slot_ts'] <= $now ) {
					continue;
				}
				$plan['sessions'][ (int) $sid ] = [ 'seq' => (int) $s['seq'] + 1 ];
				$plan['changed'][]              = (int) $sid;
				$mail( 'rev_booked_student', 'student', (int) $s['student_id'], [ (int) $sid ], 'REQUEST', [ 'changed' => CIC_REV_PLACE_TOLD ] );
				$mail( 'rev_booked_reviewer', 'reviewer', (int) $rv['id'], [ (int) $sid ], 'REQUEST', [ 'changed' => CIC_REV_PLACE_TOLD ] );
			}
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
			$active = in_array( $rv['status'], [ 'approved', 'pending' ], true ) && ! cic_rev_timing( $row, $now )['past'];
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
			if ( cic_rev_is_cancelled( $row ) ) {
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

/**
 * Write a plan (inside the lock), in one transaction (Q14): a write that fails rolls back every one before it, so a Review
 * Event is never left cancelled with sessions still booked. Returns it with a booked session's new ID in place of 0, or a
 * WP_Error when it can't be saved (nothing was changed).
 */
function cic_rev_change_write( array $plan, array $facts ) {
	global $wpdb;
	$t     = cic_rev_tables();
	$stamp = current_time( 'mysql', true );
	$undo  = function ( string $message = 'Nothing was changed. Please try again.' ) use ( $wpdb ) {
		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- ends this change's transaction
		return new WP_Error( 'cic_rev_save', $message, [ 'status' => 500 ] );
	};
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the plugin's own tables
	$wpdb->query( 'START TRANSACTION' );
	if ( $plan['insert'] ) {
		if ( ! $wpdb->insert(
			$t['sessions'],
			$plan['insert'] + [
				'created' => $stamp,
				'updated' => $stamp,
			]
		) ) {
			return $undo( 'Your booking couldn’t be saved. Please try again.' );
		}
		$sid               = (int) $wpdb->insert_id;
		$plan['changed'][] = $sid;
		foreach ( $plan['mail'] as &$m ) {
			$m['sessions'] = array_map( fn( $x ) => 0 === $x ? $sid : $x, $m['sessions'] );
		}
		unset( $m );
		$plan['log'][2] = 'Review Session #' . $sid . ' at ' . $facts['event']['title'];
	}
	if ( $plan['event'] && false === $wpdb->update( $t['events'], $plan['event'] + [ 'updated' => $stamp ], [ 'id' => $facts['event']['id'] ] ) ) {
		return $undo();
	}
	foreach ( $plan['reviewers'] as $rid => $set ) {
		if ( false === $wpdb->update( $t['reviewers'], $set + [ 'updated' => $stamp ], [ 'id' => (int) $rid ] ) ) {
			return $undo();
		}
	}
	foreach ( $plan['sessions'] as $sid => $set ) {
		if ( false === $wpdb->update( $t['sessions'], $set + [ 'updated' => $stamp ], [ 'id' => (int) $sid ] ) ) {
			return $undo();
		}
	}
	if ( '' !== $plan['rekey'] ) { // a new date is a new ID (ADR 0001): everything that points at the event follows it
		foreach ( [
			'events'    => 'id',
			'reviewers' => 'event_id',
			'sessions'  => 'event_id',
			'waitlist'  => 'event_id',
		] as $table => $col ) {
			if ( false === $wpdb->update( $t[ $table ], [ $col => $plan['rekey'] ], [ $col => $facts['event']['id'] ] ) ) {
				return $undo();
			}
		}
	}
	if ( false === $wpdb->query( 'COMMIT' ) ) {
		return $undo();
	}
	// phpcs:enable
	return $plan;
}

/** After the lock: the emails (rendered from what was just written), the staff alert, the waitlist and the log. */
function cic_rev_change_tell( array $plan, array $facts ): void {
	foreach ( $plan['mail'] as $m ) {
		cic_rev_change_mail( $m, $facts );
	}
	if ( '' !== $plan['alert'] ) {
		cic_rev_staff_alert( $facts['event'], $plan['alert'] );
	}
	if ( $plan['wait']['leave'] ) {
		cic_rev_wait_leave( (string) $facts['event']['id'], $plan['wait']['leave'] );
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
	$hide = 'reviewer' === $m['to'] && $rv && cic_rev_hides_students( $rv ); // S4: their invites carry no student's details
	$c    = $ctx[0] ?? null;
	if ( ! empty( $m['was'] ) && $c ) { // the Reviewer a session moved away from: the old Reviewer and time
		$old = $facts['reviewers'][ $m['was']['reviewer'] ] ?? null;
		if ( ! $old ) {
			return;
		}
		$c   = [
			'rv'   => [ 'email' => $to ] + $old,
			's'    => [ 'slot_ts' => $m['was']['slot'] ] + $c['s'],
			'when' => cic_rev_slot_label( $m['was']['slot'] ),
		] + $c;
		$ctx = [ $c ];
	}
	$vars = [ 'first' => $first ];
	switch ( $m['template'] ) {
		case 'rev_booked_student':
		case 'rev_booked_reviewer':
			$vars = ( 'rev_booked_student' === $m['template'] ? cic_rev_vars_student( $c ) : cic_rev_vars_reviewer( $c ) );
			$said = $hide && isset( $m['changed_hidden'] ) ? (string) $m['changed_hidden'] : $m['changed']; // S4: no student's name to a Reviewer who may not see it yet
			if ( '' !== $said ) {
				$vars['changed'] = cic_email_note( $said, true );
			}
			break;
		case 'rev_cancelled_student':
			$vars += [
				'student'     => $hide ? 'A student' : $c['stu']->display_name,
				'when'        => $c['when'],
				'event_title' => $row['title'],
				'hidden'      => $hide ? cic_rev_hidden_block( $rv, $row ) : cic_email_block( '' ),
			];
			break;
		case 'rev_cancelled_reviewer':
		case 'rev_cancelled_staff':
			$vars += [
				'reviewer'    => 'reviewer' === $m['to'] ? ( $hide ? 'a student' : $c['stu']->display_name ) : $c['rv']['name'],
				'when'        => $c['when'],
				'event_title' => $row['title'],
				'rebook_link' => empty( $m['was'] ) ? cic_rev_rebook_url( (int) $c['s']['id'] ) : cic_rev_url( $c['row'] ),
				'hidden'      => $hide ? cic_rev_hidden_block( $rv, $row ) : cic_email_block( '' ),
			];
			break;
		case 'rev_link_changed':
			$vars += cic_rev_event_mail( $c['row'] ) + [
				'where'      => $c['where'],
				'event_link' => cic_rev_url( $c['row'] ),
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
		$ical = 1 === count( $ctx ) ? cic_rev_ical_args( $c, $m['method'], $hide ) : cic_rev_ical_many( $ctx, $m['method'], $hide );
	}
	if ( 'now' === $m['send'] ) {
		cic_email( $m['template'], $to, $vars, $ical );
	} else {
		cic_email_queue( $m['template'], $to, $vars, $ical );
	}
}
