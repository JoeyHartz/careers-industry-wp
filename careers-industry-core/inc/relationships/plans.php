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
 * The owners a save has to check are staff: each step's owner (not 0) when the step is new (no stored step has its key)
 * or its owner differs from the stored step's, once each, in step order. An owner a stored step already has is left out,
 * so a step owned by someone who has since lost Manage relationships doesn't stop the template being saved, as a task's
 * unchanged owner doesn't (cic_task_update()). Pure.
 *
 * @param array $steps  Cleaned steps (cic_plan_clean_steps()).
 * @param array $stored The template's stored steps, [] for a new template.
 * @return int[]
 */
function cic_plan_new_owners( array $steps, array $stored ): array {
	$had = array_column( $stored, 'owner', 'key' );
	$out = [];
	foreach ( $steps as $s ) {
		$owner = (int) $s['owner'];
		if ( $owner && ( ! array_key_exists( $s['key'], $had ) || (int) $had[ $s['key'] ] !== $owner ) && ! in_array( $owner, $out, true ) ) {
			$out[] = $owner;
		}
	}
	return $out;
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
	_prime_post_caches( $ids, false, true ); // the titles and steps in two queries, not two per template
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
	update_meta_cache( 'post', $tasks ); // one query for every task's meta, not two per task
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
 * (both cleaned on making one, an absent one as empty). A step's owner must be staff (cic_task_owner_ok()) only when the
 * step is new or its owner changed (cic_plan_new_owners()): an owner the stored step with the same key already has is
 * kept even when they have since lost Manage relationships. Nothing is written while anything is refused.
 *
 * @return int|WP_Error The template's ID; cic_rel_missing (404) for a template that isn't there; cic_invalid (400) with
 *                      the fields title and steps.
 */
function cic_plan_save( int $id, array $in, int $by ) {
	$stored = $id ? cic_plan_template( $id ) : [];
	if ( $id && ! $stored ) {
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
		foreach ( cic_plan_new_owners( $steps, $stored['steps'] ?? [] ) as $owner ) {
			if ( ! cic_task_owner_ok( $owner ) ) {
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

/** The refusal for a template that isn't there: cic_rel_missing (404) with fields.template. */
function cic_plan_gone(): WP_Error {
	$gone = cic_rel_missing();
	$gone->add_data(
		[
			'status' => 404,
			'fields' => (object) [ 'template' => 'That template isn’t there any more.' ],
		]
	);
	return $gone;
}

/**
 * The keys of the steps staff deleted from the plan from template $tpl on an Event or Expo ($kind event or expo), so
 * Apply doesn't add them back: the template's cic_tpl_dropped entry "{kind}:{id}" (cic_plan_drop()); [] for none.
 *
 * @return string[]
 */
function cic_plan_dropped( int $tpl, string $kind, int $id ): array {
	$all = $tpl > 0 ? get_post_meta( $tpl, 'cic_tpl_dropped', true ) : [];
	return is_array( $all ) && isset( $all[ $kind . ':' . $id ] ) ? array_values( array_map( 'strval', (array) $all[ $kind . ':' . $id ] ) ) : [];
}

/**
 * Remembers on template $tpl that the step with key $key was deleted from its plan on an Event or Expo ($kind event or
 * expo); with $key '', forgets every step deleted from that plan. The template's post meta cic_tpl_dropped holds them
 * for all its plans, [ "{kind}:{id}" => [ key, … ] ], each key once, so they go when the template does. Nothing for a
 * template that isn't there or a plan with no Event or Expo.
 */
function cic_plan_drop( int $tpl, string $kind, int $id, string $key ): void {
	if ( 'ci_plan_tpl' !== get_post_type( $tpl ) || $id < 1 || ! in_array( $kind, [ 'event', 'expo' ], true ) ) {
		return;
	}
	$all  = get_post_meta( $tpl, 'cic_tpl_dropped', true );
	$all  = is_array( $all ) ? $all : [];
	$plan = $kind . ':' . $id;
	if ( '' === $key ) {
		unset( $all[ $plan ] );
	} elseif ( ! in_array( $key, (array) ( $all[ $plan ] ?? [] ), true ) ) {
		$all[ $plan ]   = (array) ( $all[ $plan ] ?? [] );
		$all[ $plan ][] = $key;
	}
	if ( $all ) {
		update_post_meta( $tpl, 'cic_tpl_dropped', $all );
	} else {
		delete_post_meta( $tpl, 'cic_tpl_dropped' );
	}
}

/**
 * Adds one step $s of template $tpl to the plan of an Event or Expo ($kind event or expo) whose event day is $day (Y-m-d,
 * '' for none), as $by: an open task about that Event or Expo only, with the step's title, notes, checklist (no item
 * done) and links, due on $day plus the step's offset (cic_plan_due(); none without either), assigned to the step's
 * owner when they are staff (cic_task_owner_ok()), else to $by. It is written by cic_task_add(), then its plan meta:
 * cic_task_tpl, cic_task_step, cic_task_offset (only for a step with one) and cic_task_check (only for a step with one).
 *
 * @return int|WP_Error The new task's ID, or what cic_task_add() refused.
 */
function cic_plan_add_step( int $tpl, array $s, string $kind, int $id, string $day, int $by ) {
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
	return (int) $task;
}

/**
 * Starts the plan of an Event or Expo ($kind event or expo) from template $tpl, as $by: every step becomes an open task
 * about that Event or Expo only, in step order, through cic_plan_add_step() on the Event's or Expo's event day
 * (cic_plan_event_day()). The steps once deleted from an earlier plan of this template on it are forgotten first
 * (cic_plan_drop() with no key), since every step is back. Nothing is logged. Ends with cic_plan_verify() when it is
 * defined, so a check already met ticks its step at once.
 *
 * @return array|WP_Error The new task IDs in step order; cic_rel_missing (404) for a template that isn't there (with
 *                        fields.template, cic_plan_gone()) or an Event or Expo that isn't; cic_invalid (400) with
 *                        fields.template for a template with no steps, or with fields.plan when it already has a plan.
 */
function cic_plan_start( int $tpl, string $kind, int $id, int $by ) {
	$t = cic_plan_template( $tpl );
	if ( ! $t ) {
		return cic_plan_gone();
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
	cic_plan_drop( $tpl, $kind, $id, '' );
	$day = cic_plan_event_day( $kind, $id );
	$out = [];
	foreach ( $t['steps'] as $s ) {
		$task = cic_plan_add_step( $tpl, $s, $kind, $id, $day, $by );
		if ( is_wp_error( $task ) ) {
			return $task;
		}
		$out[] = $task;
	}
	if ( function_exists( 'cic_plan_verify' ) ) {
		cic_plan_verify( $kind, $id );
	}
	return $out;
}

/**
 * What applying a template's $steps (as stored) to one plan's $tasks (cic_task_row() rows: id, status, title, notes,
 * due, owner, checklist, links, plan.step, plan.offset, plan.check) changes, with the Event's or Expo's $event_day
 * (Y-m-d, '' for none). For each open task whose plan.step is a step's key, an update holding only the keys that differ:
 * title, notes, checklist (the step's items, each done when the task had a done item with the same text), links, check,
 * offset, owner (only when the step's owner isn't 0; the caller passes only staff owners) and due. The due is the event
 * day plus the new offset (cic_plan_due(); '' for a step with no offset), whenever it differs from the task's, so a due
 * date staff set or moved on an open step is put back (ruling 10); with no event day, due stays out. A
 * done task, or a task whose key isn't a step's, yields nothing. A step whose key no task of the plan has, open or done,
 * is added, unless its key is in $dropped (the steps staff deleted from this plan, cic_plan_dropped()): a step deleted
 * from one plan stays deleted. Pure.
 *
 * @return array [ 'update' => [ task ID => $in ], 'add' => [ step, … ] ], each in the order given.
 */
function cic_plan_diff( array $steps, array $tasks, string $event_day, array $dropped = [] ): array {
	$by_key = [];
	foreach ( $steps as $s ) {
		$by_key[ (string) ( $s['key'] ?? '' ) ] = $s;
	}
	$links  = fn( $list ) => array_map(
		fn( $l ) => [
			'url'   => (string) ( $l['url'] ?? '' ),
			'label' => (string) ( $l['label'] ?? '' ),
		],
		array_values( (array) $list )
	);
	$have   = [];
	$update = [];
	foreach ( $tasks as $t ) {
		$key = (string) ( $t['plan']['step'] ?? '' );
		if ( '' === $key ) {
			continue;
		}
		$have[ $key ] = true;
		if ( 'open' !== ( $t['status'] ?? '' ) || ! isset( $by_key[ $key ] ) ) {
			continue;
		}
		$s    = $by_key[ $key ];
		$done = [];
		foreach ( (array) ( $t['checklist'] ?? [] ) as $i ) {
			if ( ! empty( $i['done'] ) ) {
				$done[ (string) ( $i['t'] ?? '' ) ] = true;
			}
		}
		$was_offset = isset( $t['plan']['offset'] ) ? (int) $t['plan']['offset'] : null;
		$offset     = isset( $s['offset'] ) && '' !== $s['offset'] ? (int) $s['offset'] : null;
		$want       = [
			'title'     => (string) ( $s['title'] ?? '' ),
			'notes'     => (string) ( $s['notes'] ?? '' ),
			'checklist' => array_map(
				fn( $x ) => [
					't'    => (string) $x,
					'done' => isset( $done[ (string) $x ] ),
				],
				array_values( (array) ( $s['checklist'] ?? [] ) )
			),
			'links'     => $links( $s['links'] ?? [] ),
			'check'     => (string) ( $s['check'] ?? '' ),
			'offset'    => $offset,
		];
		$now        = [
			'title'     => (string) ( $t['title'] ?? '' ),
			'notes'     => (string) ( $t['notes'] ?? '' ),
			'checklist' => array_map(
				fn( $i ) => [
					't'    => (string) ( $i['t'] ?? '' ),
					'done' => ! empty( $i['done'] ),
				],
				array_values( (array) ( $t['checklist'] ?? [] ) )
			),
			'links'     => $links( $t['links'] ?? [] ),
			'check'     => (string) ( $t['plan']['check'] ?? '' ),
			'offset'    => $was_offset,
		];
		$in         = array_filter( $want, fn( $v, $k ) => $v !== $now[ $k ], ARRAY_FILTER_USE_BOTH );
		$owner      = (int) ( $s['owner'] ?? 0 );
		if ( $owner && (int) ( $t['owner'] ?? 0 ) !== $owner ) {
			$in['owner'] = $owner;
		}
		if ( '' !== $event_day ) {
			$due = cic_plan_due( $event_day, $offset );
			if ( $due !== (string) ( $t['due'] ?? '' ) ) {
				$in['due'] = $due;
			}
		}
		if ( $in ) {
			$update[ (int) $t['id'] ] = $in;
		}
	}
	$gone = array_flip( array_map( 'strval', $dropped ) );
	$add  = array_values( array_filter( $steps, fn( $s ) => ! isset( $have[ (string) ( $s['key'] ?? '' ) ] ) && ! isset( $gone[ (string) ( $s['key'] ?? '' ) ] ) ) );
	return [
		'update' => $update,
		'add'    => $add,
	];
}

/**
 * The tasks (ci_task) of the plan from template $tpl about an Event or an Expo ($kind event or expo), open or done, in
 * the order they were made. Their posts and meta are read into the cache at once, for the cic_task_row() calls after.
 */
function cic_plan_tasks( int $tpl, string $kind, int $id ): array {
	if ( $tpl < 1 || $id < 1 || ! in_array( $kind, [ 'event', 'expo' ], true ) ) {
		return [];
	}
	$ids = get_posts(
		[
			'post_type'   => 'ci_task',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'   => 'cic_task_' . $kind,
					'value' => $id,
				],
				[
					'key'   => 'cic_task_tpl',
					'value' => $tpl,
				],
			],
		]
	);
	_prime_post_caches( $ids, false, true );
	return array_map( 'intval', $ids );
}

/**
 * Applies template $tpl to the plans made from it on every upcoming Event and Expo (cic_plan_uses()), as $by. For each,
 * cic_plan_diff() of the template's steps (a step's owner kept only when they are staff, cic_task_owner_ok()) against
 * the plan's tasks (cic_plan_tasks(), as cic_task_row() rows), the event day (cic_plan_event_day()) and the steps staff
 * deleted from that plan (cic_plan_dropped()), which are never added back. Each update is
 * written by cic_task_update() as $by with $spawn false (title, notes, checklist, links, owner, due), then its plan
 * meta cic_task_offset and cic_task_check (each deleted when it becomes none); each added step by cic_plan_add_step().
 * A done task is never written, and nothing is deleted. Then logs plan_template_applied against 0, as $by, with "{name}:
 * n Events and Expos, u steps changed, a added" (even when nothing changed), and runs cic_plan_verify() on each Event
 * and Expo, so a check just added that is already met ticks its step.
 *
 * @return array|WP_Error [ 'events' => n, 'changed' => tasks changed, 'added' => tasks added ]; cic_plan_gone() (404)
 *                        for a template that isn't there.
 */
function cic_plan_apply( int $tpl, int $by ) {
	$t = cic_plan_template( $tpl );
	if ( ! $t ) {
		return cic_plan_gone();
	}
	$steps   = array_map(
		function ( $s ) {
			$owner      = (int) ( $s['owner'] ?? 0 );
			$s['owner'] = $owner && cic_task_owner_ok( $owner ) ? $owner : 0;
			return $s;
		},
		$t['steps']
	);
	$uses    = cic_plan_uses( $tpl );
	$changed = 0;
	$added   = 0;
	foreach ( $uses as $u ) {
		$day  = cic_plan_event_day( $u['kind'], $u['id'] );
		$diff = cic_plan_diff( $steps, array_map( 'cic_task_row', cic_plan_tasks( $tpl, $u['kind'], $u['id'] ) ), $day, cic_plan_dropped( $tpl, $u['kind'], $u['id'] ) );
		foreach ( $diff['update'] as $task => $in ) {
			$fields = array_diff_key( $in, array_flip( [ 'offset', 'check' ] ) );
			if ( $fields && is_wp_error( cic_task_update( $task, $fields, $by, false ) ) ) {
				continue;
			}
			if ( array_key_exists( 'offset', $in ) ) {
				if ( null === $in['offset'] ) {
					delete_post_meta( $task, 'cic_task_offset' );
				} else {
					update_post_meta( $task, 'cic_task_offset', (int) $in['offset'] );
				}
			}
			if ( array_key_exists( 'check', $in ) ) {
				if ( '' === $in['check'] ) {
					delete_post_meta( $task, 'cic_task_check' );
				} else {
					update_post_meta( $task, 'cic_task_check', $in['check'] );
				}
			}
			++$changed;
		}
		foreach ( $diff['add'] as $s ) {
			if ( ! is_wp_error( cic_plan_add_step( $tpl, $s, $u['kind'], $u['id'], $day, $by ) ) ) {
				++$added;
			}
		}
	}
	cic_log( 'plan_template_applied', 0, sprintf( '%s: %d Events and Expos, %d steps changed, %d added', $t['title'], count( $uses ), $changed, $added ), $by );
	foreach ( $uses as $u ) {
		cic_plan_verify( $u['kind'], $u['id'] );
	}
	return [
		'events'  => count( $uses ),
		'changed' => $changed,
		'added'   => $added,
	];
}
