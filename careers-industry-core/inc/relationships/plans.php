<?php
/**
 * Relationships: Plan templates, the ordered steps staff copy into an Event's or an Expo's plan. Staff-only.
 *
 * A template (ci_plan_tpl) is always published: its name is the post title, the staff member who made it the author,
 * and its steps one post meta array (cic_tpl_steps) in the order staff set. Each step keeps a key for life, which is how
 * a plan's tasks (ci_task with cic_task_tpl and cic_task_step) are matched to the step they came from. The post type is
 * registered as ci_task is, with no screens of its own, so nothing about it is in /wp/v2, search, feeds or sitemaps, and
 * only people with Manage relationships hold its capability. Nothing deletes a template but a staff member
 * (cic_plan_delete(), logged); the plans made from it keep their tasks.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The checks a step can tick itself by: key => what staff read ("Ticks itself when …"). */
const CIC_PLAN_CHECKS = [
	'reg_open'   => 'Registration opens',
	'exhibitors' => 'Exhibitors are confirmed',
	'reviewers'  => 'Reviewers are confirmed',
];

/** The post type ci_plan_tpl: never public, no screens, only for people with Manage relationships. */
function cic_plan_register(): void {
	$caps = [];
	foreach ( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts', 'read' ] as $k ) {
		$caps[ $k ] = 'cic_manage_relationships';
	}
	register_post_type(
		'ci_plan_tpl',
		[
			'labels'              => [
				'name'          => 'Plan templates',
				'singular_name' => 'Plan template',
			],
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_in_rest'        => false,
			'show_in_nav_menus'   => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'supports'            => [ 'title', 'author' ],
			'delete_with_user'    => false,
			'can_export'          => false,
			'map_meta_cap'        => true,
			'capability_type'     => [ 'cic_plan_tpl', 'cic_plan_tpls' ],
			'capabilities'        => $caps,
		]
	);
}
add_action( 'init', 'cic_plan_register' );

/**
 * A template's name as stored: kept as written (cic_tp_text()), cut to 120. Pure.
 *
 * @return array [ $title, $error ]: $error '' or "Give the template a name.".
 */
function cic_plan_clean_title( string $t ): array {
	$title = cic_tp_text( $t, 120 );
	return [ $title, '' === $title ? 'Give the template a name.' : '' ];
}

/**
 * A template's steps as stored, in the order given, from the routes' list. Each step: its key kept when it is 8 lowercase
 * letters and digits not already used above, else a new one; the title kept as written (cic_tp_text()), cut to 200; the
 * offset '' or null for none, else a whole number of days from -730 to 730; the owner a user ID or 0 (not checked here:
 * cic_plan_save() does); the notes cut to 5,000; the checklist through cic_task_clean_checklist() as text only, and the
 * links through cic_task_clean_links(), each a list or one newline-separated string (a link line is the web address,
 * then a space and the label); the check a key of CIC_PLAN_CHECKS, else ''. More than 100 steps, a step with no title,
 * a bad offset or a bad link are refused under steps, each message once, joined with a space. Pure but for the new keys.
 *
 * @return array [ $steps, $errors ]: $errors [] or [ 'steps' => message ].
 */
function cic_plan_clean_steps( array $steps ): array {
	$msgs = [];
	if ( count( $steps ) > 100 ) {
		return [ [], [ 'steps' => 'A template can have at most 100 steps.' ] ];
	}
	$lines = fn( $v ) => is_string( $v ) ? explode( "\n", str_replace( [ "\r\n", "\r" ], "\n", $v ) ) : $v;
	$out   = [];
	$used  = [];
	foreach ( array_values( $steps ) as $in ) {
		$in  = is_array( $in ) ? $in : [];
		$key = is_string( $in['key'] ?? null ) ? $in['key'] : '';
		while ( ! preg_match( '/^[a-z0-9]{8}$/', $key ) || isset( $used[ $key ] ) ) {
			$key = strtolower( wp_generate_password( 8, false ) );
		}
		$used[ $key ] = true;

		$title = is_scalar( $in['title'] ?? '' ) ? cic_tp_text( (string) ( $in['title'] ?? '' ), 200 ) : '';
		if ( '' === $title ) {
			$msgs[] = 'Give every step a title.';
		}

		$raw    = $in['offset'] ?? null;
		$offset = null;
		if ( null !== $raw && '' !== $raw ) {
			$ok = is_int( $raw ) || ( is_string( $raw ) && preg_match( '/^\s*[-+]?\d+\s*$/', $raw ) );
			if ( $ok && abs( (int) $raw ) <= 730 ) {
				$offset = (int) $raw;
			} else {
				$msgs[] = 'Days from the event must be a whole number from -730 to 730.';
			}
		}

		$links = [];
		foreach ( (array) $lines( $in['links'] ?? [] ) as $line ) {
			if ( is_string( $line ) ) {
				$parts = preg_split( '/\s+/', trim( $line ), 2 );
				$line  = [
					'url'   => $parts[0],
					'label' => $parts[1] ?? '',
				];
			}
			$links[] = $line;
		}
		[ $links, $bad ] = cic_task_clean_links( $links );
		if ( '' !== $bad ) {
			$msgs[] = $bad;
		}

		$check = is_string( $in['check'] ?? null ) && isset( CIC_PLAN_CHECKS[ $in['check'] ] ) ? $in['check'] : '';
		$notes = $in['notes'] ?? '';
		$out[] = [
			'key'       => $key,
			'title'     => $title,
			'offset'    => $offset,
			'owner'     => is_numeric( $in['owner'] ?? 0 ) ? max( 0, (int) ( $in['owner'] ?? 0 ) ) : 0,
			'notes'     => is_scalar( $notes ) ? cic_tp_text( (string) $notes, 5000 ) : '',
			'checklist' => array_column( cic_task_clean_checklist( $lines( $in['checklist'] ?? [] ) ), 't' ),
			'links'     => $links,
			'check'     => $check,
		];
	}
	return [ $out, $msgs ? [ 'steps' => implode( ' ', array_unique( $msgs ) ) ] : [] ];
}

/** A Y-m-d as a date at midnight UTC (no daylight-saving change), or null when it isn't one. Pure. */
function cic_plan_ymd( string $ymd ): ?DateTimeImmutable {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
		return null;
	}
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, new DateTimeZone( 'UTC' ) );
	return $d && $d->format( 'Y-m-d' ) === $ymd ? $d : null;
}

/** A step's due date: the event day (Y-m-d) plus $offset days; '' when either is missing. Pure. */
function cic_plan_due( string $event_day, ?int $offset ): string {
	return null === $offset ? '' : cic_plan_shift( $event_day, $offset );
}

/** A Y-m-d moved by $days days; '' when it isn't a date. Pure. */
function cic_plan_shift( string $due, int $days ): string {
	$d = cic_plan_ymd( $due );
	return $d ? $d->modify( sprintf( '%+d days', $days ) )->format( 'Y-m-d' ) : '';
}

/** The days from one Y-m-d to another (negative when $to is earlier); 0 when either isn't a date. Pure. */
function cic_plan_day_delta( string $from, string $to ): int {
	$a = cic_plan_ymd( $from );
	$b = cic_plan_ymd( $to );
	if ( ! $a || ! $b ) {
		return 0;
	}
	$diff = $a->diff( $b );
	return ( $diff->invert ? -1 : 1 ) * (int) $diff->days;
}

/**
 * A template as the routes answer it: { id, title, steps } with the steps as stored; [] for anything not a live
 * ci_plan_tpl (gone, another type, or in the Trash).
 */
function cic_plan_template( int $id ): array {
	if ( ! cic_rel_is( $id, 'ci_plan_tpl' ) ) {
		return [];
	}
	$steps = get_post_meta( $id, 'cic_tpl_steps', true );
	return [
		'id'    => $id,
		'title' => cic_ptitle( $id ),
		'steps' => is_array( $steps ) ? array_values( $steps ) : [],
	];
}

/** Every live template (cic_plan_template()), by name, then ID. */
function cic_plan_templates(): array {
	$ids = get_posts(
		[
			'post_type'   => 'ci_plan_tpl',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'orderby'     => [
				'title' => 'ASC',
				'ID'    => 'ASC',
			],
		]
	);
	return array_values( array_filter( array_map( fn( $id ) => cic_plan_template( (int) $id ), $ids ) ) );
}

/**
 * The event day of an Event (its cic_ev_start) or an Expo (its start_ts), as Y-m-d in cic_ev_tz(); '' when it has no
 * date or isn't there. $kind is event or expo.
 */
function cic_plan_event_day( string $kind, int $id ): string {
	$start = 0;
	if ( 'event' === $kind && 'ci_event' === get_post_type( $id ) ) {
		$start = (int) get_post_meta( $id, 'cic_ev_start', true );
	} elseif ( 'expo' === $kind ) {
		$expo  = cic_expo_get( $id );
		$start = $expo ? (int) $expo['start_ts'] : 0;
	}
	return $start > 0 ? (string) wp_date( 'Y-m-d', $start, cic_ev_tz() ) : '';
}

/**
 * Whether an Event or Expo is upcoming, for a template's uses and Apply: an Event not in the Trash, not Cancelled, with
 * no start or an event day today or later; an Expo there, not past or cancelled, with an event day today or later.
 * Today is in cic_ev_tz(), like the event day.
 */
function cic_plan_upcoming( string $kind, int $id ): bool {
	$today = (string) wp_date( 'Y-m-d', null, cic_ev_tz() );
	$day   = cic_plan_event_day( $kind, $id );
	if ( 'event' === $kind ) {
		if ( ! cic_rel_is( $id, 'ci_event' ) || (int) get_post_meta( $id, 'cic_ev_cancelled', true ) > 0 ) {
			return false;
		}
		return 0 === (int) get_post_meta( $id, 'cic_ev_start', true ) || $day >= $today;
	}
	$expo = 'expo' === $kind ? cic_expo_get( $id ) : null;
	return $expo && ! in_array( $expo['status'], [ 'past', 'cancelled' ], true ) && '' !== $day && $day >= $today;
}

/**
 * The upcoming Events and Expos (cic_plan_upcoming()) with a plan from template $id: those with any task (ci_task) whose
 * cic_task_tpl is $id, by its cic_task_event, else its cic_task_expo; each once, Events first, then by ID.
 *
 * @return array [ [ 'kind' => 'event'|'expo', 'id' => int ] ]
 */
function cic_plan_uses( int $id ): array {
	if ( $id < 1 ) {
		return [];
	}
	$tasks = get_posts(
		[
			'post_type'   => 'ci_task',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => 'cic_task_tpl', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		]
	);
	$found = [];
	foreach ( $tasks as $t ) {
		$event = (int) get_post_meta( (int) $t, 'cic_task_event', true );
		$expo  = (int) get_post_meta( (int) $t, 'cic_task_expo', true );
		if ( $event ) {
			$found[ 'event:' . $event ] = [ 'event', $event ];
		} elseif ( $expo ) {
			$found[ 'expo:' . $expo ] = [ 'expo', $expo ];
		}
	}
	$out = [];
	foreach ( $found as [ $kind, $rid ] ) {
		if ( cic_plan_upcoming( $kind, $rid ) ) {
			$out[] = [
				'kind' => $kind,
				'id'   => $rid,
			];
		}
	}
	usort( $out, fn( $a, $b ) => [ 'expo' === $a['kind'], $a['id'] ] <=> [ 'expo' === $b['kind'], $b['id'] ] );
	return $out;
}

/**
 * Makes ($id 0) or changes a template as $by. $in as the routes send it: title and steps, each changed only when present
 * (both cleaned on making one, an absent one as empty). Each step's owner, when not 0, must be staff
 * (cic_task_owner_ok()). Nothing is written while anything is refused.
 *
 * @return int|WP_Error The template's ID; cic_rel_missing (404) for a template that isn't there; cic_invalid (400) with
 *                      the fields title and steps.
 */
function cic_plan_save( int $id, array $in, int $by ) {
	if ( $id && ! cic_plan_template( $id ) ) {
		return cic_rel_missing();
	}
	$errors = [];
	$title  = null;
	$steps  = null;
	if ( ! $id || array_key_exists( 'title', $in ) ) {
		[ $title, $bad ] = cic_plan_clean_title( is_scalar( $in['title'] ?? '' ) ? (string) ( $in['title'] ?? '' ) : '' );
		if ( '' !== $bad ) {
			$errors['title'] = $bad;
		}
	}
	if ( ! $id || array_key_exists( 'steps', $in ) ) {
		[ $steps, $bad ] = cic_plan_clean_steps( is_array( $in['steps'] ?? null ) ? $in['steps'] : [] );
		$msgs            = $bad ? [ $bad['steps'] ] : [];
		foreach ( $steps as $s ) {
			if ( $s['owner'] && ! cic_task_owner_ok( $s['owner'] ) ) {
				$msgs[] = 'Choose a staff member with Manage relationships.';
				break;
			}
		}
		if ( $msgs ) {
			$errors['steps'] = implode( ' ', $msgs );
		}
	}
	if ( $errors ) {
		return cic_bad( 'Not saved. Check the fields marked below.', $errors );
	}
	if ( ! $id ) {
		return cic_tp_insert(
			[
				'post_type'   => 'ci_plan_tpl',
				'post_status' => 'publish',
				'post_author' => $by,
				'post_title'  => wp_slash( $title ),
				'meta_input'  => [ 'cic_tpl_steps' => wp_slash( $steps ) ], // the meta writer unslashes, which would take a backslash out of the text
			]
		);
	}
	if ( null !== $title ) {
		$done = cic_tp_insert(
			[
				'ID'         => $id,
				'post_title' => wp_slash( $title ),
			]
		);
		if ( is_wp_error( $done ) ) {
			return $done;
		}
	}
	if ( null !== $steps ) {
		update_post_meta( $id, 'cic_tpl_steps', wp_slash( $steps ) );
	}
	return $id;
}

/**
 * Deletes a template for good, a staff action from a screen after a confirm, then logs it (plan_template_deleted, its
 * name) against 0, as $by. Nothing is logged when WordPress couldn't delete it. The plans made from it keep their tasks.
 *
 * @return true|WP_Error cic_rel_missing (404) for anything not a template; cic_rel_not_deleted (500) when the delete failed.
 */
function cic_plan_delete( int $id, int $by ) {
	if ( 'ci_plan_tpl' !== get_post_type( $id ) ) {
		return cic_rel_missing();
	}
	$title = (string) get_post_field( 'post_title', $id );
	if ( ! wp_delete_post( $id, true ) ) {
		return cic_tp_not_deleted();
	}
	cic_log( 'plan_template_deleted', 0, $title, $by );
	return true;
}

/**
 * The template of an Event's or an Expo's plan: the cic_task_tpl of any task (ci_task) about it that has one; 0 for no
 * plan. $kind is event or expo.
 */
function cic_plan_of( string $kind, int $id ): int {
	if ( $id < 1 || ! in_array( $kind, [ 'event', 'expo' ], true ) ) {
		return 0;
	}
	$ids = get_posts(
		[
			'post_type'   => 'ci_task',
			'post_status' => 'publish',
			'numberposts' => 1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'   => 'cic_task_' . $kind,
					'value' => $id,
				],
				[
					'key'     => 'cic_task_tpl',
					'compare' => 'EXISTS',
				],
			],
		]
	);
	return $ids ? (int) get_post_meta( (int) $ids[0], 'cic_task_tpl', true ) : 0;
}

/**
 * Starts the plan of an Event or Expo ($kind event or expo) from template $tpl, as $by: every step becomes an open task
 * about that Event or Expo only, in step order, with the step's title, notes, checklist (no item done) and links, due on
 * the event day plus the step's offset (cic_plan_due(); none without either), assigned to the step's owner when they
 * are staff (cic_task_owner_ok()), else to $by. Each is written by cic_task_add(), then its plan meta: cic_task_tpl,
 * cic_task_step, cic_task_offset (only for a step with one) and cic_task_check (only for a step with one). Nothing is
 * logged. Ends with cic_plan_verify() when it is defined, so a check already met ticks its step at once.
 *
 * @return array|WP_Error The new task IDs in step order; cic_rel_missing (404) for a template that isn't there (with
 *                        fields.template) or an Event or Expo that isn't; cic_invalid (400) with fields.template for a
 *                        template with no steps, or with fields.plan when it already has a plan.
 */
function cic_plan_start( int $tpl, string $kind, int $id, int $by ) {
	$t = cic_plan_template( $tpl );
	if ( ! $t ) {
		$gone = cic_rel_missing();
		$gone->add_data(
			[
				'status' => 404,
				'fields' => (object) [ 'template' => 'That template isn’t there any more.' ],
			]
		);
		return $gone;
	}
	if ( ! $t['steps'] ) {
		return cic_bad( 'Not started. Check the fields marked below.', [ 'template' => 'This template has no steps yet.' ] );
	}
	if ( 'event' === $kind ? ! cic_rel_is( $id, 'ci_event' ) : ( 'expo' !== $kind || ! cic_expo_get( $id ) ) ) {
		return cic_rel_missing();
	}
	if ( cic_plan_of( $kind, $id ) ) {
		return cic_bad( 'Not started. Check the fields marked below.', [ 'plan' => 'event' === $kind ? 'This Event already has a plan.' : 'This Expo already has a plan.' ] );
	}
	$day = cic_plan_event_day( $kind, $id );
	$out = [];
	foreach ( $t['steps'] as $s ) {
		$offset = isset( $s['offset'] ) ? (int) $s['offset'] : null;
		$owner  = (int) ( $s['owner'] ?? 0 );
		$task   = cic_task_add(
			[
				'title'     => (string) ( $s['title'] ?? '' ),
				'notes'     => (string) ( $s['notes'] ?? '' ),
				'due'       => cic_plan_due( $day, $offset ),
				'checklist' => array_map( 'strval', (array) ( $s['checklist'] ?? [] ) ),
				'links'     => (array) ( $s['links'] ?? [] ),
				'owner'     => $owner && cic_task_owner_ok( $owner ) ? $owner : $by,
			],
			[ $kind => $id ],
			$by
		);
		if ( is_wp_error( $task ) ) {
			return $task;
		}
		update_post_meta( $task, 'cic_task_tpl', $tpl );
		update_post_meta( $task, 'cic_task_step', (string) ( $s['key'] ?? '' ) );
		if ( null !== $offset ) {
			update_post_meta( $task, 'cic_task_offset', $offset );
		}
		if ( '' !== (string) ( $s['check'] ?? '' ) ) {
			update_post_meta( $task, 'cic_task_check', (string) $s['check'] );
		}
		$out[] = (int) $task;
	}
	if ( function_exists( 'cic_plan_verify' ) ) {
		cic_plan_verify( $kind, $id );
	}
	return $out;
}
