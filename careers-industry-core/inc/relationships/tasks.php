<?php
/**
 * Relationships: staff tasks, the to-dos staff assign each other about an Event, an Organization or a Contact. Staff-only.
 *
 * A task (ci_task) is always published: its title is the post title, its notes the post content, the staff member who
 * made it the author. Its due date, owner, status, what it is about, its repeat and its series are post meta (cic_task_*).
 * The post type is registered as ci_touchpoint is, with no screens of its own, so nothing about it is in /wp/v2, search,
 * feeds or sitemaps, and only people with Manage relationships (cic_contact_grant_cap()) hold its capability. Finishing a
 * repeating task makes the next one once (cic_task_spawn(), claimed with an option, recorded in cic_task_next). Nothing
 * deletes a task but a staff member (cic_task_delete(), logged), an Erasure of its Contact (cic_task_erase_for_contact())
 * and staff deleting a Contact for good, which takes the tasks about that Contact alone (cic_task_contact_deleting()).
 * Staff deleting an Event or an Organization leaves its tasks, as deleting a Contact leaves those also about an Event or
 * an Organization; they show "a deleted …".
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The post type ci_task: never public, no screens, only for people with Manage relationships. */
function cic_task_register(): void {
	$caps = [];
	foreach ( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts', 'read' ] as $k ) {
		$caps[ $k ] = 'cic_manage_relationships';
	}
	register_post_type(
		'ci_task',
		[
			'labels'              => [
				'name'          => 'Staff tasks',
				'singular_name' => 'Staff task',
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
			'supports'            => [ 'title', 'editor', 'author' ],
			'delete_with_user'    => false,
			'can_export'          => false,
			'map_meta_cap'        => true,
			'capability_type'     => [ 'cic_task', 'cic_tasks' ],
			'capabilities'        => $caps,
		]
	);
}
add_action( 'init', 'cic_task_register' );

/**
 * Cleans a task's fields, as the routes send them (title, due, notes, repeat_unit, repeat_every, repeat_from, checklist,
 * links; the last two through cic_task_clean_checklist() and cic_task_clean_links()). With
 * $create every field is cleaned, an absent one as empty; otherwise only the keys present (any repeat_* key cleans the
 * repeat). The title is kept as written (cic_tp_text()), cut to 200; the due date a real Y-m-d from 1950-01-01 to
 * 2100-12-31, or '' for none; the notes cut to 5,000. A repeat needs a due date ($in['due']: the writer passes the
 * task's current one when the body has none), every 1 to 52, unit week or month, from due (default) or done. The
 * repeat's day of the month is the writer's to fill. Pure.
 *
 * @return array [ $fields, $errors ]: $fields with title, due, notes, repeat, checklist and links ([] for none) as
 *               given; $errors keyed title, due, repeat, links.
 */
function cic_task_clean( array $in, bool $create ): array {
	$fields = [];
	$errors = [];
	if ( $create || array_key_exists( 'title', $in ) ) {
		$fields['title'] = cic_tp_text( (string) ( $in['title'] ?? '' ), 200 );
		if ( '' === $fields['title'] ) {
			$errors['title'] = 'Give the task a title.';
		}
	}
	$due = trim( (string) ( $in['due'] ?? '' ) );
	if ( '' !== $due && ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $due, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || $due < '1950-01-01' || $due > '2100-12-31' ) ) {
		$errors['due'] = 'Use a date such as 2026-12-07.';
		$due           = '';
	}
	if ( $create || array_key_exists( 'due', $in ) ) {
		$fields['due'] = $due;
	}
	if ( $create || array_key_exists( 'notes', $in ) ) {
		$fields['notes'] = cic_tp_text( (string) ( $in['notes'] ?? '' ), 5000 );
	}
	if ( $create || array_intersect( [ 'repeat_unit', 'repeat_every', 'repeat_from' ], array_keys( $in ) ) ) {
		$unit   = (string) ( $in['repeat_unit'] ?? '' );
		$every  = trim( (string) ( $in['repeat_every'] ?? '1' ) );
		$every  = '' === $every ? '1' : $every;
		$repeat = [];
		if ( '' !== $unit ) {
			if ( ! in_array( $unit, [ 'week', 'month' ], true ) || ! ctype_digit( $every ) || (int) $every < 1 || (int) $every > 52 ) {
				$errors['repeat'] = 'Repeat every 1 to 52 weeks or months.';
			} elseif ( '' === $due && ! isset( $errors['due'] ) ) {
				$errors['repeat'] = 'A repeating task needs a due date.';
			} else {
				$repeat = [
					'every' => (int) $every,
					'unit'  => $unit,
					'from'  => 'done' === ( $in['repeat_from'] ?? '' ) ? 'done' : 'due',
				];
			}
		}
		$fields['repeat'] = $repeat;
	}
	if ( $create || array_key_exists( 'checklist', $in ) ) {
		$fields['checklist'] = cic_task_clean_checklist( $in['checklist'] ?? [] );
	}
	if ( $create || array_key_exists( 'links', $in ) ) {
		[ $fields['links'], $bad ] = cic_task_clean_links( $in['links'] ?? [] );
		if ( '' !== $bad ) {
			$errors['links'] = $bad;
		}
	}
	return [ $fields, $errors ];
}

/**
 * A task's checklist as stored: from a list of items, each a string or [ 't' => text, 'done' => bool ], the text kept
 * as written (cic_tp_text()) and cut to 200, empty items dropped, at most 30; done true only for true, 1, '1' or 'true'.
 * Anything not a list is no checklist. Pure.
 *
 * @return array [ [ 't' => string, 'done' => bool ] ]
 */
function cic_task_clean_checklist( $in ): array {
	$out = [];
	foreach ( is_array( $in ) ? $in : [] as $item ) {
		$text = is_array( $item ) ? ( $item['t'] ?? '' ) : $item;
		$text = is_scalar( $text ) ? cic_tp_text( (string) $text, 200 ) : '';
		if ( '' === $text ) {
			continue;
		}
		$out[] = [
			't'    => $text,
			'done' => is_array( $item ) && in_array( $item['done'] ?? false, [ true, 1, '1', 'true' ], true ),
		];
		if ( 30 === count( $out ) ) {
			break;
		}
	}
	return $out;
}

/**
 * A task's links as stored: from a list of [ 'url' => web address, 'label' => text ], an empty url dropped, the label
 * kept as written (cic_tp_text()), cut to 100, '' when missing; at most 10. A url whose scheme isn't http or https, or
 * that esc_url_raw() empties, refuses the lot. Anything not a list is no links. Pure.
 *
 * @return array [ $links, $error ]: $links [ [ 'url' => string, 'label' => string ] ]; $error '' or the refusal.
 */
function cic_task_clean_links( $in ): array {
	$out = [];
	foreach ( is_array( $in ) ? $in : [] as $item ) {
		$url = is_array( $item ) && is_scalar( $item['url'] ?? '' ) ? trim( (string) ( $item['url'] ?? '' ) ) : '';
		if ( '' === $url ) {
			continue;
		}
		$clean = esc_url_raw( $url, [ 'http', 'https' ] );
		if ( ! preg_match( '#^https?://#i', $url ) || '' === $clean ) {
			return [ [], 'Use web addresses that start with http:// or https://.' ];
		}
		$label = $item['label'] ?? '';
		$out[] = [
			'url'   => $clean,
			'label' => is_scalar( $label ) ? cic_tp_text( (string) $label, 100 ) : '',
		];
		if ( 10 === count( $out ) ) {
			break;
		}
	}
	return [ $out, '' ];
}

/**
 * The due date of the task a repeat makes: from the due date ($repeat['from'] 'due') or the day it was done ('done'),
 * step by $repeat['every'] weeks (7 × every days) or months (on day $repeat['day'], clamped to the month's last day)
 * until the date is after $today. A due date long past starts near today rather than stepping from it one by one, and
 * the stepping stops after 500 steps. All dates Y-m-d; '' when the start isn't a date. Pure.
 */
function cic_task_next_due( string $due, array $repeat, string $done_on, string $today ): string {
	$from  = 'done' === ( $repeat['from'] ?? 'due' ) && '' !== $done_on ? $done_on : $due;
	$every = max( 1, (int) ( $repeat['every'] ?? 1 ) );
	$base  = DateTimeImmutable::createFromFormat( '!Y-m-d', $from );
	$now   = DateTimeImmutable::createFromFormat( '!Y-m-d', $today );
	if ( ! $base || ! $now || $base->format( 'Y-m-d' ) !== $from ) {
		return '';
	}
	if ( 'month' === ( $repeat['unit'] ?? '' ) ) {
		$day  = (int) ( $repeat['day'] ?? 0 );
		$day  = $day >= 1 && $day <= 31 ? $day : (int) $base->format( 'j' );
		$at   = (int) $base->format( 'Y' ) * 12 + (int) $base->format( 'n' ) - 1; // months since year 0
		$step = function ( int $k ) use ( $at, $every, $day ): string {
			$m  = $at + $k * $every;
			$y  = intdiv( $m, 12 );
			$mo = $m % 12 + 1;
			return sprintf( '%04d-%02d-%02d', $y, $mo, min( $day, (int) gmdate( 't', gmmktime( 0, 0, 0, $mo, 1, $y ) ) ) );
		};
		$gap  = (int) $now->format( 'Y' ) * 12 + (int) $now->format( 'n' ) - 1 - $at;
	} else {
		$step = fn( int $k ): string => $base->modify( '+' . ( 7 * $every * $k ) . ' days' )->format( 'Y-m-d' );
		$gap  = $base <= $now ? (int) $base->diff( $now )->days / 7 : 0;
	}
	$k = max( 1, (int) floor( $gap / $every ) ); // never past the first date after $today
	for ( $n = 0; $step( $k ) <= $today && $n < 500; $n++ ) {
		++$k;
	}
	return $step( $k );
}

/** A repeat as staff read it: "Every week", "Every 2 weeks", "Every month", "Every 3 months", then ", from when it’s done" when it counts from then; '' for none. Pure. */
function cic_task_repeat_label( array $repeat ): string {
	if ( empty( $repeat['unit'] ) ) {
		return '';
	}
	$every = max( 1, (int) ( $repeat['every'] ?? 1 ) );
	$label = 1 === $every ? 'Every ' . $repeat['unit'] : 'Every ' . $every . ' ' . $repeat['unit'] . 's';
	return $label . ( 'done' === ( $repeat['from'] ?? '' ) ? ', from when it’s done' : '' );
}

/**
 * A repeat as a CSV cell, as the export writes it and the import reads it back: "every week", "every 2 weeks", "every
 * month", "every 3 months", then " from completion" when it counts from when it's done; '' for none. Pure.
 */
function cic_task_repeat_cell( array $repeat ): string {
	if ( empty( $repeat['unit'] ) ) {
		return '';
	}
	$every = max( 1, (int) ( $repeat['every'] ?? 1 ) );
	$cell  = 1 === $every ? 'every ' . $repeat['unit'] : 'every ' . $every . ' ' . $repeat['unit'] . 's';
	return $cell . ( 'done' === ( $repeat['from'] ?? '' ) ? ' from completion' : '' );
}

/**
 * A repeat cell read: [] for "none"; [ every, unit, from ] for "every [N] week(s)|month(s) [from completion]" (case and
 * extra spaces ignored, "every week" is every 1; N as written, for cic_task_clean() to judge); null for anything else,
 * the empty cell included: the import treats an empty cell as no change before it reads one. Pure.
 */
function cic_task_repeat_parse( string $cell ): ?array {
	$cell = strtolower( trim( (string) preg_replace( '/\s+/', ' ', $cell ) ) );
	if ( 'none' === $cell ) {
		return [];
	}
	if ( ! preg_match( '/^every (?:(\d+) )?(week|month)s?( from completion)?$/', $cell, $m ) ) {
		return null;
	}
	return [
		'every' => '' !== $m[1] ? (int) $m[1] : 1,
		'unit'  => $m[2],
		'from'  => empty( $m[3] ) ? 'due' : 'done',
	];
}

/** A Y-m-d as an AP date, as relDate() names the months: "Dec. 7", with ", 2027" when the year isn't $today's; '' for no date. Pure. */
function cic_task_ap_date( string $ymd, string $today ): string {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m ) || (int) $m[2] < 1 || (int) $m[2] > 12 ) {
		return '';
	}
	$month = [ 'Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.' ][ (int) $m[2] - 1 ];
	return $month . ' ' . (int) $m[3] . ( substr( $today, 0, 4 ) === $m[1] ? '' : ', ' . $m[1] );
}

/** A task's due line: "Done {date}" when done, else "No due date", "Due today", "Due tomorrow", "Overdue since {date}" or "Due {date}". Pure. */
function cic_task_due_line( string $due, string $status, string $done_on, string $today ): string {
	if ( 'done' === $status ) {
		return trim( 'Done ' . cic_task_ap_date( $done_on, $today ) );
	}
	if ( '' === $due ) {
		return 'No due date';
	}
	$next = DateTimeImmutable::createFromFormat( '!Y-m-d', $today );
	if ( $due === $today ) {
		return 'Due today';
	}
	if ( $next && $next->modify( '+1 day' )->format( 'Y-m-d' ) === $due ) {
		return 'Due tomorrow';
	}
	return ( $due < $today ? 'Overdue since ' : 'Due ' ) . cic_task_ap_date( $due, $today );
}

/** The staff a task can be assigned to: every Administrator with Manage relationships, by name, as [ [ 'id' => int, 'name' => display name ] ]. */
function cic_task_staff(): array {
	$out = [];
	foreach ( cic_rel_admins() as $u ) {
		if ( cic_rel_can( $u->ID ) ) {
			$out[] = [
				'id'   => (int) $u->ID,
				'name' => (string) $u->display_name,
			];
		}
	}
	return $out;
}

/** Whether a task can be assigned to $uid: they are staff (cic_rel_can()). */
function cic_task_owner_ok( int $uid ): bool {
	return $uid > 0 && cic_rel_can( $uid );
}

/**
 * The Events a task can be about: ci_event posts not in the Trash (or auto-drafts) that start at most 90 days ago or
 * have no start yet, by start (those with none last), then title; at most 200.
 *
 * @return array [ [ 'id' => int, 'title' => string, 'date' => Y-m-d in cic_ev_tz(), or '' ] ]
 */
function cic_task_events(): array {
	$posts = get_posts(
		[
			'post_type'   => 'ci_event',
			'post_status' => array_values( array_diff( array_keys( get_post_stati() ), [ 'trash', 'auto-draft' ] ) ),
			'numberposts' => -1,
			'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'OR',
				[
					'key'     => 'cic_ev_start',
					'value'   => time() - 90 * DAY_IN_SECONDS,
					'compare' => '>=',
					'type'    => 'NUMERIC',
				],
				[
					'key'   => 'cic_ev_start',
					'value' => 0,
					'type'  => 'NUMERIC',
				],
				[
					'key'     => 'cic_ev_start',
					'compare' => 'NOT EXISTS',
				],
			],
		]
	);
	$out   = [];
	foreach ( $posts as $p ) {
		$start = (int) get_post_meta( $p->ID, 'cic_ev_start', true );
		$out[] = [
			'id'    => (int) $p->ID,
			'title' => (string) $p->post_title,
			'date'  => $start ? wp_date( 'Y-m-d', $start, cic_ev_tz() ) : '',
			'start' => $start ? $start : PHP_INT_MAX,
		];
	}
	usort( $out, fn( $a, $b ) => [ $a['start'], $a['title'], $a['id'] ] <=> [ $b['start'], $b['title'], $b['id'] ] );
	return array_map(
		function ( $e ) {
			unset( $e['start'] );
			return $e;
		},
		array_slice( $out, 0, 200 )
	);
}

/**
 * The Expos a task can be about: those not past or cancelled, and any that started in the last 90 days, by start, then
 * ID; at most 50.
 *
 * @return array [ [ 'id' => int, 'title' => string, 'date' => Y-m-d of its start in cic_ev_tz() ] ]
 */
function cic_task_expos(): array {
	$out = [];
	foreach ( cic_expo_all() as $e ) {
		$start = (int) $e['start_ts'];
		if ( in_array( $e['status'], [ 'past', 'cancelled' ], true ) && $start < time() - 90 * DAY_IN_SECONDS ) {
			continue;
		}
		$out[] = [
			'id'    => (int) $e['id'],
			'title' => (string) $e['title'],
			'date'  => $start ? wp_date( 'Y-m-d', $start, cic_ev_tz() ) : '',
		];
		if ( 50 === count( $out ) ) {
			break;
		}
	}
	return $out;
}

/**
 * Whether a task can be about these: each non-zero ID must be a ci_event, ci_org or ci_contact not in the Trash, and
 * $expo an Expo cic_expo_get() finds.
 *
 * @return true|WP_Error cic_rel_missing (404) for a dead or trashed record.
 */
function cic_task_about_ok( int $event, int $org, int $contact, int $expo = 0 ) {
	foreach ( [
		'ci_event'   => $event,
		'ci_org'     => $org,
		'ci_contact' => $contact,
	] as $type => $id ) {
		if ( 0 !== $id && ! cic_rel_is( $id, $type ) ) {
			return cic_rel_missing();
		}
	}
	if ( 0 !== $expo && ! cic_expo_get( $expo ) ) {
		return cic_rel_missing();
	}
	return true;
}

/**
 * A repeat as stored: the cleaned one with its day of the month; [] for none (or no due date). The day is $due's, unless
 * the task already repeats by the same unit ($old, as stored) and its due date ($old_due) isn't changing: then it keeps
 * its stored day, so re-saving a task due Feb. 28 that repeats on the 31st doesn't move the series to the 28th. Pure.
 */
function cic_task_with_day( array $repeat, string $due, array $old = [], string $old_due = '' ): array {
	if ( ! $repeat || '' === $due ) {
		return [];
	}
	$keep = $due === $old_due && ( $old['unit'] ?? '' ) === $repeat['unit'] && (int) ( $old['day'] ?? 0 ) >= 1 && (int) $old['day'] <= 31;
	return $repeat + [ 'day' => $keep ? (int) $old['day'] : (int) substr( $due, 8, 2 ) ];
}

/**
 * Adds a task: $in as the routes send it, plus owner (default $by); $about [ 'event', 'org', 'contact', 'expo' ] (0 for
 * none); $by the staff member making it, its author. The task is its own series. A checklist or links are stored only
 * when there are some.
 *
 * @return int|WP_Error The task's ID; cic_rel_missing (404) for a dead record; cic_invalid (400) with the fields.
 */
function cic_task_add( array $in, array $about, int $by ) {
	$event   = (int) ( $about['event'] ?? 0 );
	$org     = (int) ( $about['org'] ?? 0 );
	$contact = (int) ( $about['contact'] ?? 0 );
	$expo    = (int) ( $about['expo'] ?? 0 );
	$ok      = cic_task_about_ok( $event, $org, $contact, $expo );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	[ $fields, $errors ] = cic_task_clean( $in, true );
	$owner               = isset( $in['owner'] ) ? (int) $in['owner'] : $by;
	if ( ! cic_task_owner_ok( $owner ) ) {
		$errors['owner'] = 'Choose a staff member with Manage relationships.';
	}
	if ( $errors ) {
		return cic_bad( 'Not saved. Check the fields marked below.', $errors );
	}
	$meta = [
		'cic_task_owner'  => $owner,
		'cic_task_status' => 'open',
	];
	if ( '' !== $fields['due'] ) {
		$meta['cic_task_due'] = $fields['due'];
	}
	$repeat = cic_task_with_day( $fields['repeat'], $fields['due'] );
	if ( $repeat ) {
		$meta['cic_task_repeat'] = $repeat;
	}
	foreach ( [
		'cic_task_event'     => $event,
		'cic_task_org'       => $org,
		'cic_task_contact'   => $contact,
		'cic_task_expo'      => $expo,
		'cic_task_checklist' => wp_slash( $fields['checklist'] ), // the meta writer unslashes, which would take a backslash out of the text
		'cic_task_links'     => wp_slash( $fields['links'] ),
	] as $k => $v ) {
		if ( $v ) {
			$meta[ $k ] = $v;
		}
	}
	$id = cic_tp_insert(
		[
			'post_type'    => 'ci_task',
			'post_status'  => 'publish',
			'post_author'  => $by,
			'post_title'   => wp_slash( $fields['title'] ),
			'post_content' => wp_slash( $fields['notes'] ),
			'meta_input'   => $meta,
		]
	);
	if ( ! is_wp_error( $id ) ) {
		update_post_meta( $id, 'cic_task_series', $id );
	}
	return $id;
}

/**
 * Changes a task: each key of $in present changes (the create keys, checklist and links included, owner, event, org,
 * contact, expo, and status open or done; an empty checklist or links removes its meta). A due date without the repeat keeps the task's repeat (checked against it), and a repeat without a due date is
 * checked against the task's. An event, org, contact or expo is checked (live, not in the Trash) only when it differs
 * from the task's stored one, so a task about an Event since trashed or deleted can still be edited. A plan step (with
 * cic_task_tpl) keeps its Event and Expo: an event or expo that differs from the stored one is refused under that field,
 * "This step belongs to a plan, so it stays with its Event or Expo."; the same one sent back is fine. Changing the due date clears cic_task_overdue_mailed. Finishing (open to done) records
 * the day and $by, then, with $spawn and a repeat, makes the next task; reopening removes both and cic_task_auto, and never the next task.
 *
 * @return array|WP_Error [ 'id' => $id, 'next' => the task a finish made, else 0 ]; cic_rel_missing (404) for anything
 *                        not a task or a dead record; cic_invalid (400) with the fields.
 */
function cic_task_update( int $id, array $in, int $by, bool $spawn = true ) {
	if ( 'ci_task' !== get_post_type( $id ) ) {
		return cic_rel_missing();
	}
	$due    = (string) get_post_meta( $id, 'cic_task_due', true );
	$repeat = (array) get_post_meta( $id, 'cic_task_repeat', true );
	$keys   = [ 'repeat_unit', 'repeat_every', 'repeat_from' ];
	$sent   = (bool) array_intersect( $keys, array_keys( $in ) );
	if ( $sent || ( array_key_exists( 'due', $in ) && ! empty( $repeat['unit'] ) ) ) {
		$in += [
			'due'          => $due,
			'repeat_unit'  => (string) ( $repeat['unit'] ?? '' ),
			'repeat_every' => (string) ( $repeat['every'] ?? '1' ),
			'repeat_from'  => (string) ( $repeat['from'] ?? 'due' ),
		];
	}
	$about = [];
	foreach ( [ 'event', 'org', 'contact', 'expo' ] as $k ) {
		if ( array_key_exists( $k, $in ) ) {
			$about[ $k ] = (int) $in[ $k ];
		}
	}
	// A plan step stays with its Event or Expo: moving it would give the other one a plan of one step.
	if ( (int) get_post_meta( $id, 'cic_task_tpl', true ) ) {
		$stays = [];
		foreach ( [ 'event', 'expo' ] as $k ) {
			if ( isset( $about[ $k ] ) && $about[ $k ] !== (int) get_post_meta( $id, 'cic_task_' . $k, true ) ) {
				$stays[ $k ] = 'This step belongs to a plan, so it stays with its Event or Expo.';
			}
		}
		if ( $stays ) {
			return cic_bad( 'Not saved. Check the fields marked below.', $stays );
		}
	}
	// Only a link that changes must be live: a task about an Event since trashed or deleted stays editable with that link as it is.
	$moved = [];
	foreach ( $about as $k => $v ) {
		$moved[ $k ] = $v === (int) get_post_meta( $id, 'cic_task_' . $k, true ) ? 0 : $v;
	}
	$ok = cic_task_about_ok( $moved['event'] ?? 0, $moved['org'] ?? 0, $moved['contact'] ?? 0, $moved['expo'] ?? 0 );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	[ $fields, $errors ] = cic_task_clean( $in, false );
	$owner               = array_key_exists( 'owner', $in ) ? (int) $in['owner'] : null;
	if ( null !== $owner && (int) get_post_meta( $id, 'cic_task_owner', true ) !== $owner && ! cic_task_owner_ok( $owner ) ) {
		$errors['owner'] = 'Choose a staff member with Manage relationships.';
	}
	if ( $errors ) {
		return cic_bad( 'Not saved. Check the fields marked below.', $errors );
	}
	$post = [];
	if ( isset( $fields['title'] ) ) {
		$post['post_title'] = wp_slash( $fields['title'] );
	}
	if ( isset( $fields['notes'] ) ) {
		$post['post_content'] = wp_slash( $fields['notes'] );
	}
	if ( $post ) {
		$done = cic_tp_insert( [ 'ID' => $id ] + $post );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
	}
	if ( isset( $fields['due'] ) && $fields['due'] !== $due ) {
		if ( '' === $fields['due'] ) {
			delete_post_meta( $id, 'cic_task_due' );
		} else {
			update_post_meta( $id, 'cic_task_due', $fields['due'] );
		}
		delete_post_meta( $id, 'cic_task_overdue_mailed' );
	}
	if ( isset( $fields['repeat'] ) ) {
		$stored = cic_task_with_day( $fields['repeat'], $fields['due'] ?? $due, $repeat, $due );
		if ( $stored ) {
			update_post_meta( $id, 'cic_task_repeat', $stored );
		} else {
			delete_post_meta( $id, 'cic_task_repeat' );
		}
	}
	if ( null !== $owner ) {
		update_post_meta( $id, 'cic_task_owner', $owner );
	}
	foreach ( $about as $k => $v ) {
		if ( $v ) {
			update_post_meta( $id, 'cic_task_' . $k, $v );
		} else {
			delete_post_meta( $id, 'cic_task_' . $k );
		}
	}
	foreach ( [ 'checklist', 'links' ] as $k ) {
		if ( ! isset( $fields[ $k ] ) ) {
			continue;
		}
		if ( $fields[ $k ] ) {
			update_post_meta( $id, 'cic_task_' . $k, wp_slash( $fields[ $k ] ) );
		} else {
			delete_post_meta( $id, 'cic_task_' . $k );
		}
	}
	$next   = 0;
	$status = (string) get_post_meta( $id, 'cic_task_status', true );
	if ( 'done' === ( $in['status'] ?? '' ) && 'done' !== $status ) {
		update_post_meta( $id, 'cic_task_status', 'done' );
		update_post_meta( $id, 'cic_task_done_on', wp_date( 'Y-m-d' ) );
		update_post_meta( $id, 'cic_task_done_by', $by );
		if ( $spawn && get_post_meta( $id, 'cic_task_repeat', true ) ) {
			$next = cic_task_spawn( $id );
		}
	} elseif ( 'open' === ( $in['status'] ?? '' ) && 'open' !== $status ) {
		update_post_meta( $id, 'cic_task_status', 'open' );
		delete_post_meta( $id, 'cic_task_done_on' );
		delete_post_meta( $id, 'cic_task_done_by' );
		delete_post_meta( $id, 'cic_task_auto' ); // reopened: a plan step the site ticked is staff's again until it is verified again
	}
	return [
		'id'   => $id,
		'next' => $next,
	];
}

/**
 * Makes the next task of a repeating one, once: same title, notes, author, owner, what it is about (its Expo too),
 * links, checklist (every item not done), repeat and series; open; due cic_task_next_due(). The making is claimed first with the option cic_task_spawn_{id}: option_name is a
 * unique key, so of two finishes at the same moment only one add_option() inserts it. The claim's value is always '1',
 * because add_option() inserts with ON DUPLICATE KEY UPDATE, and a second insert of the same row changes nothing and
 * so reports failure, where one with a different value (a time) would report success. With the claim held, the task's
 * cic_task_next is read from the database again: a next task already made means no other. The claim goes once
 * cic_task_next is written, or when there is no next due date or the copy failed, so a later finish can try again.
 *
 * @return int The new task's ID; 0 when the task doesn't repeat, a next one already exists or is being made, there is
 *             no next due date, or the copy failed.
 */
function cic_task_spawn( int $id ): int {
	$repeat = 'ci_task' === get_post_type( $id ) ? get_post_meta( $id, 'cic_task_repeat', true ) : '';
	$claim  = 'cic_task_spawn_' . $id;
	if ( empty( $repeat['unit'] ) || ! add_option( $claim, '1', '', false ) ) {
		return 0;
	}
	wp_cache_delete( $id, 'post_meta' ); // another request may have made the next task since this one read the meta
	$p   = get_post( $id );
	$due = cic_task_next_due( (string) get_post_meta( $id, 'cic_task_due', true ), $repeat, (string) get_post_meta( $id, 'cic_task_done_on', true ), wp_date( 'Y-m-d' ) );
	if ( metadata_exists( 'post', $id, 'cic_task_next' ) || ! $p || '' === $due ) {
		delete_option( $claim );
		return 0;
	}
	$series = (int) get_post_meta( $id, 'cic_task_series', true );
	$meta   = [
		'cic_task_owner'  => (int) get_post_meta( $id, 'cic_task_owner', true ),
		'cic_task_status' => 'open',
		'cic_task_due'    => $due,
		'cic_task_repeat' => $repeat,
		'cic_task_series' => $series ? $series : $id,
	];
	foreach ( [ 'cic_task_event', 'cic_task_org', 'cic_task_contact', 'cic_task_expo' ] as $k ) {
		$v = (int) get_post_meta( $id, $k, true );
		if ( $v ) {
			$meta[ $k ] = $v;
		}
	}
	$links = get_post_meta( $id, 'cic_task_links', true );
	if ( $links ) {
		$meta['cic_task_links'] = wp_slash( $links );
	}
	$items = get_post_meta( $id, 'cic_task_checklist', true );
	if ( $items ) {
		$meta['cic_task_checklist'] = wp_slash(
			array_map(
				fn( $i ) => [
					't'    => (string) $i['t'],
					'done' => false,
				],
				(array) $items
			)
		);
	}
	$new = cic_tp_insert(
		[
			'post_type'    => 'ci_task',
			'post_status'  => 'publish',
			'post_author'  => (int) $p->post_author,
			'post_title'   => wp_slash( $p->post_title ),
			'post_content' => wp_slash( $p->post_content ),
			'meta_input'   => $meta,
		]
	);
	if ( ! is_wp_error( $new ) && $new ) {
		update_post_meta( $id, 'cic_task_next', (int) $new );
	}
	delete_option( $claim );
	return is_wp_error( $new ) ? 0 : (int) $new;
}

/**
 * A task as the screens list it (an empty array for anything not a task). An Expo gone from cic_expo_expos is "a deleted
 * Expo", with no date or link. plan is null for a task that isn't a step of a plan (no cic_task_tpl), else its template
 * (its name, or "a deleted template" when the ci_plan_tpl is gone), step key, offset in days (null for none), check and
 * the check's label (CIC_PLAN_CHECKS, when defined; '' for none).
 */
function cic_task_row( int $id ): array {
	$p = get_post( $id );
	if ( ! $p || 'ci_task' !== $p->post_type ) {
		return [];
	}
	$meta    = fn( $k ) => get_post_meta( $id, 'cic_task_' . $k, true );
	$due     = (string) $meta( 'due' );
	$status  = 'done' === $meta( 'status' ) ? 'done' : 'open';
	$owner   = (int) $meta( 'owner' );
	$repeat  = (array) $meta( 'repeat' );
	$event   = (int) $meta( 'event' );
	$org     = (int) $meta( 'org' );
	$contact = (int) $meta( 'contact' );
	$is_ev   = $event && cic_rel_is( $event, 'ci_event' );
	$start   = $is_ev ? (int) get_post_meta( $event, 'cic_ev_start', true ) : 0;
	$expo    = (int) $meta( 'expo' );
	$ex      = $expo ? cic_expo_get( $expo ) : null;
	$items   = is_array( $meta( 'checklist' ) ) ? $meta( 'checklist' ) : [];
	$links   = is_array( $meta( 'links' ) ) ? $meta( 'links' ) : [];
	$tpl     = (int) $meta( 'tpl' );
	$plan    = null;
	if ( $tpl ) {
		$check  = (string) $meta( 'check' );
		$offset = $meta( 'offset' );
		$plan   = [
			'template'     => $tpl,
			'templateName' => 'ci_plan_tpl' === get_post_type( $tpl ) ? cic_ptitle( $tpl ) : 'a deleted template',
			'step'         => (string) $meta( 'step' ),
			'offset'       => '' === $offset ? null : (int) $offset,
			'check'        => $check,
			'checkLabel'   => defined( 'CIC_PLAN_CHECKS' ) && isset( CIC_PLAN_CHECKS[ $check ] ) ? CIC_PLAN_CHECKS[ $check ] : '',
		];
	}
	return [
		'id'          => $id,
		'title'       => (string) $p->post_title,
		'due'         => $due,
		'status'      => $status,
		'doneOn'      => (string) $meta( 'done_on' ),
		'overdue'     => 'open' === $status && '' !== $due && $due < wp_date( 'Y-m-d' ),
		'owner'       => $owner,
		'ownerName'   => cic_tp_by( $owner ),
		'ownerOk'     => cic_task_owner_ok( $owner ),
		'notes'       => (string) $p->post_content,
		'repeat'      => empty( $repeat['unit'] ) ? null : [
			'every' => (int) $repeat['every'],
			'unit'  => (string) $repeat['unit'],
			'from'  => (string) $repeat['from'],
		],
		'repeatLabel' => cic_task_repeat_label( $repeat ),
		'event'       => $event,
		'eventName'   => $event ? ( $is_ev ? cic_ptitle( $event ) : 'a deleted Event' ) : '',
		'eventDate'   => $start ? wp_date( 'Y-m-d', $start, cic_ev_tz() ) : '',
		'eventEdit'   => $is_ev ? admin_url( 'post.php?post=' . $event . '&action=edit' ) : '',
		'org'         => $org,
		'orgName'     => cic_tp_name( $org, 'ci_org' ),
		'contact'     => $contact,
		'contactName' => cic_tp_name( $contact, 'ci_contact' ),
		'expo'        => $expo,
		'expoName'    => $expo ? ( $ex ? (string) $ex['title'] : 'a deleted Expo' ) : '',
		'expoDate'    => $ex && $ex['start_ts'] ? wp_date( 'Y-m-d', (int) $ex['start_ts'], cic_ev_tz() ) : '',
		'expoEdit'    => $ex ? cic_expo_admin_url( $expo ) : '',
		'checklist'   => array_map(
			fn( $i ) => [
				't'    => (string) ( $i['t'] ?? '' ),
				'done' => ! empty( $i['done'] ),
			],
			$items
		),
		'links'       => array_map(
			fn( $l ) => [
				'url'   => (string) ( $l['url'] ?? '' ),
				'label' => (string) ( $l['label'] ?? '' ),
			],
			$links
		),
		'auto'        => '1' === (string) $meta( 'auto' ),
		'plan'        => $plan,
		'by'          => cic_tp_by( (int) $p->post_author ),
		'next'        => (int) $meta( 'next' ),
		'modified'    => (int) strtotime( (string) $p->post_modified_gmt . ' UTC' ),
	];
}

/**
 * Tasks as rows: open ones by due date (none last), then ID; done ones done in the last 30 days, newest first, at most
 * 50. $q: owner (a user ID, 0 any), none (only those whose owner isn't staff any more), event, expo, org, contact (IDs, 0
 * any).
 *
 * @return array [ 'open' => rows, 'done' => rows ]
 */
function cic_task_list( array $q ): array {
	$mq = [
		'relation' => 'AND',
		[
			'relation' => 'OR',
			[
				'key'   => 'cic_task_status',
				'value' => 'open',
			],
			[
				'key'     => 'cic_task_done_on',
				'value'   => wp_date( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ),
				'compare' => '>=',
			],
		],
	];
	foreach ( [ 'owner', 'event', 'expo', 'org', 'contact' ] as $k ) {
		if ( ! empty( $q[ $k ] ) ) {
			$mq[] = [
				'key'   => 'cic_task_' . $k,
				'value' => (int) $q[ $k ],
			];
		}
	}
	$ids  = get_posts(
		[
			'post_type'   => 'ci_task',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => $mq, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		]
	);
	$open = [];
	$done = [];
	_prime_post_caches( $ids, false, true );
	foreach ( $ids as $id ) {
		$row = cic_task_row( (int) $id );
		if ( ! $row || ( ! empty( $q['none'] ) && ( 'open' !== $row['status'] || $row['ownerOk'] ) ) ) {
			continue;
		}
		if ( 'open' === $row['status'] ) {
			$open[] = $row;
		} else {
			$done[] = $row;
		}
	}
	usort( $open, fn( $a, $b ) => [ '' === $a['due'], $a['due'], $a['id'] ] <=> [ '' === $b['due'], $b['due'], $b['id'] ] );
	usort( $done, fn( $a, $b ) => [ $b['doneOn'], $b['id'] ] <=> [ $a['doneOn'], $a['id'] ] );
	return [
		'open' => $open,
		'done' => array_slice( $done, 0, 50 ),
	];
}

/** How many open tasks are about each Organization and Contact, from one query: [ 'org' => [ id => n ], 'contact' => [ id => n ] ]. */
function cic_task_open_counts(): array {
	global $wpdb;
	$out  = [
		'org'     => [],
		'contact' => [],
	];
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT m.meta_key AS k, m.meta_value AS id, COUNT(*) AS n
		FROM {$wpdb->postmeta} m
		JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'ci_task' AND p.post_status = 'publish'
		JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = 'cic_task_status' AND s.meta_value = 'open'
		WHERE m.meta_key IN ( 'cic_task_org', 'cic_task_contact' )
		GROUP BY m.meta_key, m.meta_value"
	);
	foreach ( (array) $rows as $r ) {
		$out[ 'cic_task_org' === $r->k ? 'org' : 'contact' ][ (int) $r->id ] = (int) $r->n;
	}
	return $out;
}

/**
 * Deletes a task for good, a staff action from a screen, then logs it (task_deleted, its title) against its
 * Organization, else its Contact, else 0, as $by. Nothing is logged when WordPress couldn't delete it. A plan step
 * (open or done, with cic_task_tpl and cic_task_step) is remembered as deleted from the plan of its Event, else its Expo
 * (cic_plan_drop()), so Apply doesn't add it back.
 *
 * @return true|WP_Error cic_rel_missing (404) for anything not a task; cic_rel_not_deleted (500) when the delete failed.
 */
function cic_task_delete( int $id, int $by ) {
	if ( 'ci_task' !== get_post_type( $id ) ) {
		return cic_rel_missing();
	}
	$title   = (string) get_post_field( 'post_title', $id );
	$subject = cic_tp_subject( $id, 'cic_task_' );
	$tpl     = (int) get_post_meta( $id, 'cic_task_tpl', true );
	$step    = (string) get_post_meta( $id, 'cic_task_step', true );
	$event   = (int) get_post_meta( $id, 'cic_task_event', true );
	$plan    = $event ? [ 'event', $event ] : [ 'expo', (int) get_post_meta( $id, 'cic_task_expo', true ) ];
	if ( ! wp_delete_post( $id, true ) ) {
		return cic_tp_not_deleted();
	}
	if ( $tpl && '' !== $step && function_exists( 'cic_plan_drop' ) ) {
		cic_plan_drop( $tpl, $plan[0], $plan[1], $step );
	}
	cic_log( 'task_deleted', $subject, $title, $by );
	return true;
}

/**
 * The IDs of every task whose Contact is $cid, in any status; with $alone, only those about no Organization and no
 * Event (no cic_task_org, no cic_task_event).
 *
 * @return int[]
 */
function cic_task_ids_for_contact( int $cid, bool $alone ): array {
	if ( $cid < 1 ) {
		return [];
	}
	$ids = get_posts(
		[
			'post_type'   => 'ci_task',
			'post_status' => array_keys( get_post_stati() ),
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => 'cic_task_contact', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $cid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		]
	);
	$out = [];
	foreach ( array_map( 'intval', $ids ) as $id ) {
		if ( ! $alone || ( ! (int) get_post_meta( $id, 'cic_task_org', true ) && ! (int) get_post_meta( $id, 'cic_task_event', true ) ) ) {
			$out[] = $id;
		}
	}
	return $out;
}

/**
 * An Erasure of a Contact: deletes for good every task about $cid, in any status, those also about an Organization or
 * an Event too. Not logged one by one: the Contact's contact_erased row stands for them.
 *
 * @return int How many were deleted.
 */
function cic_task_erase_for_contact( int $cid ): int {
	$n = 0;
	foreach ( cic_task_ids_for_contact( $cid, false ) as $id ) {
		$n += wp_delete_post( $id, true ) ? 1 : 0;
	}
	return $n;
}

/**
 * Staff deleting a Contact for good (not moving it to the Trash, and not an Erasure, which has already deleted them all
 * with cic_task_erase_for_contact()): deletes for good the tasks about that Contact alone, which nothing could find
 * once it is gone, as cic_tp_contact_deleting() does for touchpoints and notes. Those also about an Organization or an
 * Event stay, naming "a deleted Contact". Not logged one by one: the Contact's contact_deleted row stands for them.
 */
function cic_task_contact_deleting( int $id ): void {
	if ( 'ci_contact' !== get_post_type( $id ) || 'auto-draft' === get_post_status( $id ) || ! empty( $GLOBALS['cic_contact_erasing'] ) ) {
		return;
	}
	foreach ( cic_task_ids_for_contact( $id, true ) as $task ) {
		wp_delete_post( $task, true );
	}
}
add_action( 'before_delete_post', 'cic_task_contact_deleting' );
