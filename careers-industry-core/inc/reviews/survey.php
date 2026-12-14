<?php
/**
 * Portfolio reviews: the Session Survey's questions.
 *
 * The saved list is the option cic_rev_survey; until staff save a change, the defaults below are used. Three questions are
 * built in (the attendance answers and the Review Notes): staff can reword and move them, never delete them or change
 * what they ask. Portfolio reviews › Session Survey (admin.php) edits the list. This file also sends the survey, takes the answers
 * and counts No-shows.
 *
 * @package CareersIndustryCore
 */

defined( 'ABSPATH' ) || exit;

/** The starting questions, in order. */
function cic_rev_survey_defaults(): array {
	$q = static function ( string $id, string $who, string $type, string $label, bool $required = false, string $builtin = '' ): array {
		return [
			'id'       => $id,
			'who'      => $who,
			'type'     => $type,
			'label'    => $label,
			'options'  => [],
			'required' => $required,
			'builtin'  => $builtin,
		];
	};
	return [
		$q( 'attend_student', 'student', 'yesno', 'Did your reviewer attend?', true, 'attend_student' ),
		$q( 'useful', 'student', 'rating', 'How useful was your review?', true ),
		$q( 'staff_s', 'student', 'long', 'Anything you’d like Industry Relations to know?' ),
		$q( 'attend_reviewer', 'reviewer', 'yesno', 'Did the student attend?', true, 'attend_reviewer' ),
		$q( 'prepared', 'reviewer', 'rating', 'How prepared was the student?', true ),
		$q( 'notes', 'reviewer', 'long', 'Notes for the student (they’ll see these; Industry Relations won’t)', false, 'notes' ),
		$q( 'staff_r', 'reviewer', 'long', 'Anything you’d like Industry Relations to know?' ),
	];
}

/** The questions now in use: the saved list, or the starting ones. */
function cic_rev_survey_questions(): array {
	$saved = get_option( 'cic_rev_survey', [] );
	$list  = is_array( $saved ) && $saved ? array_values( $saved ) : cic_rev_survey_defaults();
	foreach ( $list as $i => $q ) {
		if ( in_array( $q['builtin'] ?? '', [ 'attend_student', 'attend_reviewer' ], true ) ) {
			$list[ $i ]['required'] = true; // the No-show counts depend on these answers
		}
	}
	return $list;
}

/**
 * Clean a submitted list of questions. $old is the list now in use (it says which questions are built in).
 * Returns [ clean list, errors ]. A list with errors shouldn't be saved; it is still returned so staff keep their edits.
 */
function cic_rev_survey_clean( array $new, array $old ): array {
	$errors = [];
	$olds   = [];
	foreach ( $old as $i => $q ) {
		$olds[ $q['id'] ] = [ 'pos' => $i ] + $q;
	}
	$clean = [];
	$seen  = [];
	foreach ( $new as $q ) {
		if ( ! is_array( $q ) ) {
			continue;
		}
		$id   = sanitize_key( (string) ( $q['id'] ?? '' ) );
		$was  = '' !== $id && isset( $olds[ $id ] ) && '' !== $olds[ $id ]['builtin'] ? $olds[ $id ] : null;
		$type = $was ? $was['type'] : (string) ( $q['type'] ?? '' );
		if ( ! in_array( $type, [ 'rating', 'yesno', 'choice', 'short', 'long' ], true ) ) {
			continue; // an unknown kind of question is dropped
		}
		if ( $was ) {
			if ( isset( $seen[ $id ] ) ) {
				continue;
			}
			$who = $was['who'];
		} else {
			$who = in_array( $q['who'] ?? '', [ 'student', 'reviewer', 'both' ], true ) ? $q['who'] : 'both';
			while ( '' === $id || isset( $seen[ $id ] ) || isset( $olds[ $id ] ) && '' !== $olds[ $id ]['builtin'] ) {
				$id = 'q' . bin2hex( random_bytes( 3 ) );
			}
		}
		$seen[ $id ] = true;
		$label       = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) ( $q['label'] ?? '' ) ) ) );
		$label       = function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 255 ) : substr( $label, 0, 255 );
		$options     = [];
		if ( 'choice' === $type ) {
			$raw = $q['options'] ?? [];
			$raw = is_array( $raw ) ? $raw : preg_split( '/\R/', (string) $raw );
			foreach ( $raw as $o ) {
				$o = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $o ) ) );
				if ( '' !== $o ) {
					$options[] = function_exists( 'mb_substr' ) ? mb_substr( $o, 0, 100 ) : substr( $o, 0, 100 );
				}
			}
		}
		$shown = '' !== $label ? '“' . $label . '”' : 'A question';
		if ( '' === $label ) {
			$errors[] = 'Every question needs wording.';
		}
		if ( 'choice' === $type && ( count( $options ) < 2 || count( $options ) > 10 ) ) {
			$errors[] = $shown . ' needs 2 to 10 choices, one on each line.';
		}
		$clean[] = [
			'id'       => $id,
			'who'      => $who,
			'type'     => $type,
			'label'    => $label,
			'options'  => $options,
			'required' => ! empty( $q['required'] ) || ( $was && in_array( $was['builtin'], [ 'attend_student', 'attend_reviewer' ], true ) ), // attendance is always required: the No-show counts depend on it
			'builtin'  => $was ? $was['builtin'] : '',
		];
	}
	// A built-in question can't be deleted: it goes back where it was.
	foreach ( $old as $i => $q ) {
		if ( '' === $q['builtin'] || isset( $seen[ $q['id'] ] ) ) {
			continue;
		}
		array_splice( $clean, min( $i, count( $clean ) ), 0, [ $q ] );
		$errors[] = '“' . $q['label'] . '” can’t be deleted';
	}
	if ( count( $clean ) > 40 ) {
		$errors[] = 'Keep the survey to 40 questions or fewer.';
	}
	return [ $clean, array_values( array_unique( $errors ) ) ];
}

/** Turn the editor's posted rows (q[key][field]) into the list cic_rev_survey_clean() takes, in the order they were sent. */
function cic_rev_survey_from_post( $rows ): array {
	$out = [];
	foreach ( is_array( $rows ) ? $rows : [] as $r ) {
		if ( is_array( $r ) ) {
			$out[] = [
				'id'       => (string) ( $r['id'] ?? '' ),
				'who'      => (string) ( $r['who'] ?? '' ),
				'type'     => (string) ( $r['type'] ?? '' ),
				'label'    => (string) ( $r['label'] ?? '' ),
				'options'  => (string) ( $r['options'] ?? '' ),
				'required' => ! empty( $r['required'] ),
			];
		}
	}
	return $out;
}

/** Save the editor's rows. Returns [ ok, message ]. On errors nothing is saved and the rows are kept for the screen. */
function cic_rev_do_survey( array $rows ): array {
	$old             = cic_rev_survey_questions();
	[ $clean, $err ] = cic_rev_survey_clean( cic_rev_survey_from_post( $rows ), $old );
	if ( $err ) {
		set_transient( 'cic_rev_survey_draft_' . get_current_user_id(), $clean, 10 * MINUTE_IN_SECONDS );
		return [ false, 'Not saved. ' . implode( ' ', $err ) ];
	}
	if ( $clean === cic_rev_survey_defaults() ) {
		delete_option( 'cic_rev_survey' ); // back to the starting questions
	} else {
		update_option( 'cic_rev_survey', $clean, false );
	}
	return [ true, 'Saved. ' . count( $clean ) . ' questions.' ];
}


/* ---------- Sending ---------- */

/** The ID of the question that is a built-in one ('attend_student', 'attend_reviewer' or 'notes'): the answers keep it as q_id. */
function cic_rev_builtin_id( string $builtin ): string {
	foreach ( cic_rev_survey_questions() as $q ) {
		if ( ( $q['builtin'] ?? '' ) === $builtin ) {
			return (string) $q['id'];
		}
	}
	return $builtin;
}

/** The link in a survey email: the Review Event's page, signed for one session and one side ('student' or 'reviewer'). */
function cic_rev_survey_link( int $sid, string $who ): string {
	$s   = cic_rev_session( $sid );
	$row = $s ? cic_rev_event( $s['event_id'] ) : null;
	$url = $row ? cic_rev_url( $row ) : home_url( '/events/portfolio-reviews/' );
	return add_query_arg(
		[
			'survey' => $sid,
			'w'      => $who,
			't'      => cic_sign( 'rev-survey|' . $sid . '|' . $who ),
		],
		$url
	);
}

/** Whether a side has already sent its answers. */
function cic_rev_survey_done( int $sid, string $who ): bool {
	global $wpdb;
	$t = cic_rev_tables()['answers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE session_id = %d AND who = %s LIMIT 1", $sid, $who ) );
}

/** Queue the survey (or its reminder) to one side. */
function cic_rev_survey_mail( array $c, string $who, string $id ): void {
	$sid   = (int) $c['s']['id'];
	$to    = 'student' === $who ? (string) $c['stu']->user_email : (string) $c['rv']['email'];
	$hide  = 'reviewer' === $who && cic_rev_hides_students( $c['rv'] ); // S4: a Reviewer who may not see the student yet isn't told their name
	$other = 'student' === $who ? (string) $c['rv']['name'] : ( $hide ? 'a student' : (string) $c['stu']->display_name );
	if ( ! is_email( $to ) ) {
		return;
	}
	cic_email_queue(
		$id,
		$to,
		[
			'first'       => cic_rev_first( 'student' === $who ? $c['stu']->display_name : $c['rv']['name'] ),
			'when'        => $c['when'],
			'other'       => $other,
			'event_title' => $c['row']['title'],
			'survey_link' => cic_rev_survey_link( $sid, $who ),
			'hidden'      => $hide ? cic_rev_hidden_block( $c['rv'], $c['row'] ) : cic_email_block( '' ),
		]
	);
}

/**
 * Hourly (from cic_rev_hourly): one hour after a booked session's Slot ends, both people are sent the Session Survey; a day
 * after that, a side that hasn't answered gets one reminder. Each session is claimed first (survey 0 to 1, then 1 to 2, in one
 * query), so overlapping runs never send twice. A cancelled session is never sent one; staff check-in isn't needed.
 */
function cic_rev_survey_tick( int $now ): void {
	global $wpdb;
	if ( ! function_exists( 'cic_email_queue' ) ) {
		return;
	}
	$t   = cic_rev_tables()['sessions'];
	$utc = gmdate( 'Y-m-d H:i:s', $now );
	// a Slot is at least 5 minutes long, so nothing later than that can be ready
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $t WHERE status = 'booked' AND survey = 0 AND slot_ts + 300 + 3600 <= %d ORDER BY id LIMIT 500", $now ) ) );
	foreach ( $ids as $sid ) {
		$s   = cic_rev_session( $sid );
		$row = $s ? cic_rev_event( $s['event_id'] ) : null;
		if ( ! $row || cic_rev_is_cancelled( $row ) || cic_rev_session_end( $row, (int) $s['slot_ts'] ) + 3600 > $now ) {
			continue;
		}
		// claim first: only the run that flips survey 0 -> 1 sends
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "UPDATE $t SET survey = 1, updated = %s WHERE id = %d AND survey = 0 AND status = 'booked'", $utc, $sid ) ) ) {
			continue;
		}
		$c = cic_rev_mail_ctx( $sid );
		if ( $c ) {
			cic_rev_survey_mail( $c, 'student', 'rev_survey' );
			cic_rev_survey_mail( $c, 'reviewer', 'rev_survey' );
		}
	}
	$before = gmdate( 'Y-m-d H:i:s', $now - DAY_IN_SECONDS );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $t WHERE status = 'booked' AND survey = 1 AND updated <= %s ORDER BY id LIMIT 500", $before ) ) );
	foreach ( $ids as $sid ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "UPDATE $t SET survey = 2, updated = %s WHERE id = %d AND survey = 1 AND status = 'booked'", $utc, $sid ) ) ) {
			continue;
		}
		$c = cic_rev_mail_ctx( $sid );
		if ( ! $c ) {
			continue;
		}
		foreach ( [ 'student', 'reviewer' ] as $who ) {
			if ( ! cic_rev_survey_done( $sid, $who ) ) {
				cic_rev_survey_mail( $c, $who, 'rev_survey_reminder' );
			}
		}
	}
}
add_action(
	'cic_rev_hourly',
	function () {
		cic_rev_survey_tick( time() );
	}
);

/* ---------- Answering ---------- */

/** A request value as text (a value sent as a list is nothing). */
function cic_rev_str( $v ): string {
	return is_scalar( $v ) ? (string) $v : '';
}

/** Whether a survey link is genuine: a known session and side, and the signature made for them. */
function cic_rev_survey_ok( int $sid, string $who, string $t ): bool {
	$s = in_array( $who, [ 'student', 'reviewer' ], true ) ? cic_rev_session( $sid ) : null;
	return $s && 'booked' === $s['status'] && cic_verify( 'rev-survey|' . $sid . '|' . $who, $t );
}

/** The questions one side is asked, with {other} filled in. */
function cic_rev_survey_for( string $who, string $other ): array {
	$out = [];
	foreach ( cic_rev_survey_questions() as $q ) {
		if ( 'both' === $q['who'] || $who === $q['who'] ) {
			$q['label'] = str_replace( '{other}', $other, $q['label'] );
			$out[]      = $q;
		}
	}
	return $out;
}

/** A clean answer to one question, or null when it is blank or not one the question allows. */
function cic_rev_survey_value( array $q, $v ) {
	if ( is_array( $v ) ) {
		return null;
	}
	$v = trim( (string) $v );
	switch ( $q['type'] ) {
		case 'rating':
			return preg_match( '/^[1-5]$/', $v ) ? $v : null;
		case 'yesno':
			return in_array( $v, [ 'yes', 'no' ], true ) ? $v : null;
		case 'choice':
			return in_array( $v, (array) $q['options'], true ) ? $v : null;
		case 'short':
			$v = sanitize_text_field( $v );
			return '' === $v ? null : ( function_exists( 'mb_substr' ) ? mb_substr( $v, 0, 300 ) : substr( $v, 0, 300 ) );
		default:
			$v = trim( sanitize_textarea_field( $v ) );
			return '' === $v ? null : ( function_exists( 'mb_substr' ) ? mb_substr( $v, 0, 3000 ) : substr( $v, 0, 3000 ) );
	}
}

/** The name the questions use for the other person: the Reviewer's to the student; to a Reviewer who may not see the student yet (S4), "a student", as in the email. */
function cic_rev_survey_other( array $c, string $who ): string {
	if ( 'student' === $who ) {
		return (string) $c['rv']['name'];
	}
	return cic_rev_hides_students( $c['rv'] ) ? 'a student' : (string) $c['stu']->display_name;
}

/** What the survey page needs: who is asking about whom, and the questions (none once this side has answered). */
function cic_rev_survey_view( int $sid, string $who ): array {
	$c     = cic_rev_mail_ctx( $sid );
	$other = $c ? cic_rev_survey_other( $c, $who ) : '';
	$done  = cic_rev_survey_done( $sid, $who );
	return [
		'done'      => $done,
		'who'       => $who,
		'other'     => $other,
		'event'     => $c ? $c['row']['title'] : '',
		'when'      => $c ? $c['when'] : '',
		'questions' => $done ? [] : array_map(
			fn( $q ) => array_intersect_key( $q, array_flip( [ 'id', 'type', 'label', 'options', 'required' ] ) ),
			cic_rev_survey_for( $who, $other )
		),
	];
}

/**
 * Save one side's answers (an answers row for each question answered, with the wording and kind as they are now). Returns
 * true, or a WP_Error: 400 with the fields to fix, 409 when this side has answered already, 503 (cic_rev_busy) when the same
 * side's answers are being saved at that moment. A Review Notes answer tells the student.
 */
function cic_rev_survey_save( int $sid, string $who, array $in ) {
	global $wpdb;
	$c = cic_rev_mail_ctx( $sid );
	if ( ! $c ) {
		return new WP_Error( 'cic_rev_forbidden', 'This link doesn’t work.', [ 'status' => 403 ] );
	}
	if ( ! cic_lock( 'rev_survey_' . $sid . $who, 5 ) ) {
		return new WP_Error( 'cic_rev_busy', 'Please try again.', [ 'status' => 503 ] ); // not 409: the page reads 409 as already answered
	}
	try {
		if ( cic_rev_survey_done( $sid, $who ) ) {
			return new WP_Error( 'cic_rev_survey_done', 'You’ve already sent your answers. Thank you.', [ 'status' => 409 ] );
		}
		$other  = cic_rev_survey_other( $c, $who );
		$rows   = [];
		$fields = [];
		foreach ( cic_rev_survey_for( $who, $other ) as $q ) {
			$v = cic_rev_survey_value( $q, $in[ $q['id'] ] ?? '' );
			if ( null === $v ) {
				if ( ! empty( $q['required'] ) ) {
					$fields[ $q['id'] ] = 'Please answer this one.';
				}
				continue;
			}
			$rows[] = [ $q, $v ];
		}
		if ( $fields ) {
			return cic_bad( 'Answer the questions marked required, then send again.', $fields );
		}
		$now   = current_time( 'mysql', true );
		$notes = '';
		foreach ( $rows as [ $q, $v ] ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
			$wpdb->insert(
				cic_rev_tables()['answers'],
				[
					'session_id' => $sid,
					'who'        => $who,
					'q_id'       => substr( (string) $q['id'], 0, 24 ),
					'q_label'    => $q['label'],
					'q_type'     => $q['type'],
					'value'      => $v,
					'at'         => $now,
				]
			);
			if ( 'notes' === ( $q['builtin'] ?? '' ) && 'reviewer' === $who ) {
				$notes = $v;
			}
		}
		if ( '' !== $notes && is_email( $c['stu']->user_email ) && function_exists( 'cic_email_queue' ) ) {
			cic_email_queue(
				'rev_notes_ready',
				$c['stu']->user_email,
				[
					'first'        => cic_rev_first( $c['stu']->display_name ),
					'reviewer'     => $c['rv']['name'],
					'event_title'  => $c['row']['title'],
					'account_link' => cic_account_url() . '#reviews',
				]
			);
		}
		return true;
	} finally {
		cic_unlock( 'rev_survey_' . $sid . $who );
	}
}

/** Review Notes a Reviewer wrote for a student, by session ID: for the student's own account only (staff never see them). */
function cic_rev_notes_for( array $sids ): array {
	global $wpdb;
	$sids = array_values( array_filter( array_map( 'intval', $sids ) ) );
	if ( ! $sids ) {
		return [];
	}
	$t   = cic_rev_tables()['answers'];
	$in  = implode( ',', $sids );
	$out = [];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table; $in is integers
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT session_id, value FROM $t WHERE who = 'reviewer' AND q_id = %s AND session_id IN ($in) ORDER BY id", cic_rev_builtin_id( 'notes' ) ), ARRAY_A ) as $r ) {
		$out[ (int) $r['session_id'] ] = (string) $r['value'];
	}
	return $out;
}

add_action(
	'rest_api_init',
	function () {
		// The Session Survey: GET the questions, POST the answers. The signed link (session, side, signature) is the permission.
		register_rest_route(
			'ci/v1',
			'/reviews/survey/(?P<sid>\d+)',
			[
				'methods'             => [ 'GET', 'POST' ],
				'permission_callback' => function ( WP_REST_Request $q ) {
					if ( cic_rev_survey_ok( (int) $q['sid'], cic_rev_str( $q->get_param( 'w' ) ), cic_rev_str( $q->get_param( 't' ) ) ) ) {
						return true;
					}
					return new WP_Error( 'cic_rev_forbidden', 'This link doesn’t work.', [ 'status' => 403 ] );
				},
				'callback'            => function ( WP_REST_Request $q ) {
					$sid = (int) $q['sid'];
					$who = cic_rev_str( $q->get_param( 'w' ) );
					if ( 'POST' === $q->get_method() ) {
						$body = $q->get_json_params() ?: $q->get_body_params();
						$ok   = cic_rev_survey_save( $sid, $who, is_array( $body['answers'] ?? null ) ? $body['answers'] : [] );
						if ( is_wp_error( $ok ) ) {
							return $ok;
						}
					}
					return cic_rev_private( [ 'ok' => true ] + cic_rev_survey_view( $sid, $who ) );
				},
			]
		);
	}
);

/* ---------- No-shows ---------- */

/**
 * No-shows, from the attendance answers. A Reviewer who says the student didn't attend is one student No-show; a student who
 * says the Reviewer didn't is one Reviewer No-show. $filter is [ 'event_id' => ], [ 'user_id' => ] or [ 'email' => ].
 * Returns [ 'student' => int, 'reviewer' => int ].
 */
function cic_rev_noshows( array $filter ): array {
	global $wpdb;
	$t    = cic_rev_tables();
	$out  = [
		'student'  => 0,
		'reviewer' => 0,
	];
	$sql  = [
		'student'  => [ 'reviewer', cic_rev_builtin_id( 'attend_reviewer' ) ], // what a Reviewer says about the student
		'reviewer' => [ 'student', cic_rev_builtin_id( 'attend_student' ) ],  // what a student says about the Reviewer
	];
	$uid  = (int) ( $filter['user_id'] ?? 0 );
	$mail = strtolower( trim( (string) ( $filter['email'] ?? '' ) ) );
	if ( $mail && ! $uid ) {
		$u   = get_user_by( 'email', $mail );
		$uid = $u ? (int) $u->ID : 0;
	}
	foreach ( $sql as $key => [ $by, $qid ] ) {
		$where = [];
		$args  = [ $by, $qid ];
		if ( ! empty( $filter['event_id'] ) ) {
			$where[] = 's.event_id = %s';
			$args[]  = (string) $filter['event_id'];
		} elseif ( 'student' === $key ) {
			if ( ! $uid ) {
				continue; // only an account is ever a student
			}
			$where[] = 's.student_id = %d';
			$args[]  = $uid;
		} else {
			[ $who, $more ] = cic_rev_person_where( $uid, $mail );
			if ( ! $more ) {
				continue;
			}
			$where[] = $who;
			$args    = array_merge( $args, $more );
		}
		$q = "SELECT COUNT(*) FROM {$t['answers']} a JOIN {$t['sessions']} s ON s.id = a.session_id LEFT JOIN {$t['reviewers']} r ON r.id = s.reviewer_id WHERE a.who = %s AND a.q_id = %s AND a.value = 'no' AND " . implode( ' AND ', $where );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- the plugin's own tables; the clauses above are fixed text
		$out[ $key ] = (int) $wpdb->get_var( $wpdb->prepare( $q, $args ) );
	}
	return $out;
}
