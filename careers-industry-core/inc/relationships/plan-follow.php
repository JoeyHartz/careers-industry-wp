<?php
/**
 * Relationships: an Event's or an Expo's plan follows it. Staff-only.
 *
 * When the event day of an Event or Expo changes, its open plan steps (ci_task with cic_task_tpl) move by the same
 * number of days, and steps with an offset and no due date get one when it gains a date (cic_plan_moved()). A step with
 * a check (cic_task_check, a CIC_PLAN_CHECKS key) ticks itself once its check is met (cic_plan_verify()): when the Event
 * or Expo is saved, an Event is published, a Table Registration's status changes, a Reviewer's status changes, and in
 * the daily run (cic_plan_tick()). The site's writes go through cic_task_update() as nobody (0), with no repeat made.
 * Nothing unticks on its own, done steps never change, and other tasks about the Event or Expo are never touched.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The open plan steps about an Event or an Expo ($kind event or expo): the IDs of its ci_task posts with a cic_task_tpl
 * and cic_task_status open, in the order they were made. With $checked, only those with a cic_task_check. Their meta is
 * read into the cache in one query, for the callers' loops.
 */
function cic_plan_open_steps( string $kind, int $id, bool $checked = false ): array {
	if ( $id < 1 || ! in_array( $kind, [ 'event', 'expo' ], true ) ) {
		return [];
	}
	$meta = [
		[
			'key'   => 'cic_task_' . $kind,
			'value' => $id,
		],
		[
			'key'     => 'cic_task_tpl',
			'compare' => 'EXISTS',
		],
		[
			'key'   => 'cic_task_status',
			'value' => 'open',
		],
	];
	if ( $checked ) {
		$meta[] = [
			'key'     => 'cic_task_check',
			'compare' => 'EXISTS',
		];
	}
	$ids = get_posts(
		[
			'post_type'   => 'ci_task',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'meta_query'  => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		]
	);
	update_meta_cache( 'post', $ids );
	return array_map( 'intval', $ids );
}

/**
 * An Event's or an Expo's event day moved from $from_day to $to_day (Y-m-d, '' for no date). Every open plan step about
 * it with a due date moves by the days between them (cic_plan_shift()); when it had no date, each open step with an
 * offset and no due date is given the new day plus its offset (cic_plan_due()), and a due date staff set meanwhile
 * stays. Nothing changes when the day is the same (a time change on the same day), when the date was removed ($to_day
 * ''), for done steps, or for tasks about it that aren't plan steps. Each change is cic_task_update() as nobody (0),
 * with $spawn false.
 *
 * @return int How many steps were moved or given a due date.
 */
function cic_plan_moved( string $kind, int $id, string $from_day, string $to_day ): int {
	if ( '' === $to_day || $from_day === $to_day ) {
		return 0;
	}
	$days = '' === $from_day ? 0 : cic_plan_day_delta( $from_day, $to_day );
	if ( '' !== $from_day && 0 === $days ) {
		return 0;
	}
	$n = 0;
	foreach ( cic_plan_open_steps( $kind, $id ) as $t ) {
		$was = (string) get_post_meta( $t, 'cic_task_due', true );
		if ( '' !== $from_day ) {
			$due = '' !== $was ? cic_plan_shift( $was, $days ) : '';
		} else {
			$due = '' === $was && metadata_exists( 'post', $t, 'cic_task_offset' ) ? cic_plan_due( $to_day, (int) get_post_meta( $t, 'cic_task_offset', true ) ) : '';
		}
		if ( '' === $due || $due === $was ) {
			continue;
		}
		if ( ! is_wp_error( cic_task_update( $t, [ 'due' => $due ], 0, false ) ) ) {
			++$n;
		}
	}
	return $n;
}

/**
 * PURE. Whether a step's check is met by the facts of its Event or Expo (cic_plan_facts()): reg_open when registration
 * is open; exhibitors, for an Expo only, with at least one Table Registration confirmed and none pending; reviewers with
 * a Review Event that has at least one Reviewer approved and none waiting. No check, or one not in CIC_PLAN_CHECKS, is
 * never met.
 *
 * @param array $facts { kind, reg_open: bool, confirmed: int, pending: int, approved: int, waiting: int, has_review: bool }.
 */
function cic_plan_check_met( string $check, array $facts ): bool {
	switch ( $check ) {
		case 'reg_open':
			return ! empty( $facts['reg_open'] );
		case 'exhibitors':
			return 'expo' === ( $facts['kind'] ?? '' ) && (int) ( $facts['confirmed'] ?? 0 ) >= 1 && 0 === (int) ( $facts['pending'] ?? 0 );
		case 'reviewers':
			return ! empty( $facts['has_review'] ) && (int) ( $facts['approved'] ?? 0 ) >= 1 && 0 === (int) ( $facts['waiting'] ?? 0 );
	}
	return false;
}

/**
 * The facts cic_plan_check_met() reads, for an Event or Expo ($kind event or expo) at $now. reg_open: an Event Published
 * (cic_event_state() published, so not Cancelled or Past) with sign-up or booking on; an Expo whose status is published
 * and whose early window, if it has one, has started (settings.early_from 0 or at most $now). confirmed and pending: an
 * Expo's Table Registrations in those statuses (cic_expo_reg_counts()), 0 for an Event. has_review: it has a Review
 * Event (cic_event_rev(), cic_expo_review()) that isn't cancelled; approved and waiting (pending) count its Reviewers.
 */
function cic_plan_facts( string $kind, int $id, int $now ): array {
	$out = [
		'kind'       => $kind,
		'reg_open'   => false,
		'confirmed'  => 0,
		'pending'    => 0,
		'approved'   => 0,
		'waiting'    => 0,
		'has_review' => false,
	];
	$rev = null;
	if ( 'event' === $kind ) {
		$post = get_post( $id );
		if ( ! $post || 'ci_event' !== $post->post_type ) {
			return $out;
		}
		$f               = cic_event_facts( $id );
		$out['reg_open'] = 'published' === cic_event_state( (string) $post->post_status, $f['end'], $now, $f['cancelled'] > 0 ) && ( $f['signup'] || $f['booking'] );
		$rev             = cic_event_rev( $id );
	} elseif ( 'expo' === $kind ) {
		$e = cic_expo_get( $id );
		if ( ! $e ) {
			return $out;
		}
		$early            = (int) ( $e['settings']['early_from'] ?? 0 );
		$out['reg_open']  = 'published' === $e['status'] && $early <= $now;
		$counts           = cic_expo_reg_counts( $id );
		$out['confirmed'] = (int) ( $counts['confirmed'] ?? 0 );
		$out['pending']   = (int) ( $counts['pending'] ?? 0 );
		$rev              = cic_expo_review( $id );
	}
	if ( $rev && ! cic_rev_is_cancelled( $rev ) ) {
		$out['has_review'] = true;
		foreach ( cic_rev_reviewers_of( (string) $rev['id'] ) as $r ) {
			if ( 'approved' === $r['status'] ) {
				++$out['approved'];
			} elseif ( 'pending' === $r['status'] ) {
				++$out['waiting'];
			}
		}
	}
	return $out;
}

/**
 * Ticks the open steps of an Event's or an Expo's plan whose check is met now (cic_plan_check_met() of
 * cic_plan_facts()): each is finished by cic_task_update() as nobody (cic_task_done_by 0), with $spawn false, and marked
 * cic_task_auto '1' ("Ticked by the site"). A step is never unticked here; one staff reopened ticks again only when
 * verified again. $now is the time the checks are read at (0 for now).
 *
 * @return int How many steps were ticked.
 */
function cic_plan_verify( string $kind, int $id, int $now = 0 ): int {
	$steps = cic_plan_open_steps( $kind, $id, true );
	if ( ! $steps ) {
		return 0;
	}
	$facts = cic_plan_facts( $kind, $id, $now > 0 ? $now : time() );
	$n     = 0;
	foreach ( $steps as $t ) {
		if ( ! cic_plan_check_met( (string) get_post_meta( $t, 'cic_task_check', true ), $facts ) ) {
			continue;
		}
		if ( ! is_wp_error( cic_task_update( $t, [ 'status' => 'done' ], 0, false ) ) ) {
			update_post_meta( $t, 'cic_task_auto', '1' );
			++$n;
		}
	}
	return $n;
}

/** The event day (Y-m-d in cic_ev_tz()) of a start time; '' for none. */
function cic_plan_day_of( int $start ): string {
	return $start > 0 ? (string) wp_date( 'Y-m-d', $start, cic_ev_tz() ) : '';
}

/** On cic_event_saved: the plan's open steps follow the Event's event day ($old and $new are cic_event_facts()), then its steps are verified. */
function cic_plan_on_event_saved( $id, $old, $new ) {
	$id = (int) $id;
	cic_plan_moved( 'event', $id, cic_plan_day_of( (int) ( $old['start'] ?? 0 ) ), cic_plan_day_of( (int) ( $new['start'] ?? 0 ) ) );
	cic_plan_verify( 'event', $id );
}
add_action( 'cic_event_saved', 'cic_plan_on_event_saved', 10, 3 );

/** On cic_expo_saved: the plan's open steps follow the Expo's event day ($was and $now are cic_expo_get() rows; $was [] for a new Expo), then its steps are verified. */
function cic_plan_on_expo_saved( $id, $was, $now ) {
	$id = (int) $id;
	if ( $was && $now ) {
		cic_plan_moved( 'expo', $id, cic_plan_day_of( (int) $was['start_ts'] ), cic_plan_day_of( (int) $now['start_ts'] ) );
	}
	cic_plan_verify( 'expo', $id );
}
add_action( 'cic_expo_saved', 'cic_plan_on_expo_saved', 20, 3 );

/** On cic_expo_reg_changed: the Expo's steps are verified (Exhibitors are confirmed). */
function cic_plan_on_reg_changed( $expo_id ) {
	cic_plan_verify( 'expo', (int) $expo_id );
}
add_action( 'cic_expo_reg_changed', 'cic_plan_on_reg_changed' );

/** On cic_rev_reviewer_status: the steps of the Event (uid event-{id}) or Expo (uid expo-{id}) the Reviewer's Review Event belongs to are verified. */
function cic_plan_on_reviewer_status( $rid, $status ) {
	unset( $status );
	$r   = cic_rev_reviewer( (int) $rid );
	$row = $r ? cic_rev_event( (string) $r['event_id'] ) : null;
	if ( ! $row || ! preg_match( '/^(event|expo)-(\d+)$/', (string) $row['uid'], $m ) ) {
		return;
	}
	cic_plan_verify( $m[1], (int) $m[2] );
}
add_action( 'cic_rev_reviewer_status', 'cic_plan_on_reviewer_status', 20, 2 );

/**
 * An Event that becomes Published without a first-publish check pending (a scheduled one going live, one restored from
 * the Trash) has its steps verified. A first publish is marked _cic_ev_first by events/store.php's listener (priority
 * 10, the same transition) until a save of its facts goes through; it is skipped here, because that save can still
 * refuse and put the Event back to Draft. When it goes through, cic_event_apply() clears the mark and
 * cic_event_saved verifies with the facts kept; a first publish no Details save follows (Quick Edit) waits for the
 * daily sweep.
 */
function cic_plan_on_event_status( $new, $old, $post ) {
	if ( ! $post instanceof WP_Post || 'ci_event' !== $post->post_type || 'publish' !== $new || 'publish' === $old ) {
		return;
	}
	if ( metadata_exists( 'post', (int) $post->ID, '_cic_ev_first' ) ) {
		return;
	}
	cic_plan_verify( 'event', (int) $post->ID );
}
add_action( 'transition_post_status', 'cic_plan_on_event_status', 30, 3 );

/**
 * The daily sweep: verifies every upcoming Event and Expo (cic_plan_upcoming()) with an open plan step that has a check,
 * so a check met without a change the site hears of (an early window starting, a Reviewer withdrawing) still ticks.
 *
 * @return int How many steps were ticked.
 */
function cic_plan_tick( int $now ): int {
	if ( ! cic_rel_on() ) {
		return 0;
	}
	$ids  = get_posts(
		[
			'post_type'   => 'ci_task',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'     => 'cic_task_tpl',
					'compare' => 'EXISTS',
				],
				[
					'key'     => 'cic_task_check',
					'compare' => 'EXISTS',
				],
				[
					'key'   => 'cic_task_status',
					'value' => 'open',
				],
			],
		]
	);
	update_meta_cache( 'post', $ids ); // one query for every step's meta, not two per step
	$seen = [];
	foreach ( $ids as $t ) {
		foreach ( [ 'event', 'expo' ] as $kind ) {
			$of = (int) get_post_meta( (int) $t, 'cic_task_' . $kind, true );
			if ( $of > 0 ) {
				$seen[ $kind . ':' . $of ] = [ $kind, $of ];
			}
		}
	}
	$n = 0;
	foreach ( $seen as [ $kind, $of ] ) {
		if ( cic_plan_upcoming( $kind, $of ) ) {
			$n += cic_plan_verify( $kind, $of, $now );
		}
	}
	return $n;
}
