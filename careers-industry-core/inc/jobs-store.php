<?php
/**
 * Jobs stored in WordPress (IA phase 4, 2026-12-15). Each posting in the GitHub job feed (inc/jobs.php) is kept as a
 * private record, a post of type ci_job, and the job board, Jobs › Saved, New prospects and Home read those records.
 *
 *  The import   each time cic_jobs_fetch() reads the feed from GitHub, cic_jobs_import() brings the records in line
 *               with it: a posting not seen before is a new Active job, a stored one is updated where the feed changed
 *               it, an Active job gone from the feed is Closed (with the date) and a Closed one back in it is Active
 *               again. A failed fetch or an empty feed changes nothing. cic_jobs_import_plan() decides; it is pure.
 *  A record     post_title: the posting's title when first seen (a label only: everything reads cic_job);
 *               menu_order: its place in the feed; meta cic_job (the posting as the feed gave it, after
 *               cic_jobs_clean()), cic_job_key (its saved key, cic_sj_key()), cic_job_state (active or closed),
 *               cic_job_first (when first seen), cic_job_closed (when it closed; deleted when it comes back) and
 *               cic_job_hidden (staff chose Hide from the board).
 *
 * Staff don't edit a record's text (the next import would write over it), but can hide an Active job from the board.
 * Closed jobs are kept: phase 5's Trends reads that history. They hold no personal data.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		register_post_type(
			'ci_job',
			[
				'labels'              => [
					'name'          => 'Jobs',
					'singular_name' => 'Job',
				],
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false, // Jobs › Active and Closed list them (inc/jobs-admin.php)
				'show_in_rest'        => false,
				'show_in_nav_menus'   => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => [ 'title' ],
				'delete_with_user'    => false,
				'can_export'          => false,
			]
		);
	}
);

/**
 * PURE. What an import does. $feed: the feed's postings by saved key, in the feed's order (a key the feed repeats
 * keeps its first posting). $stored: every record by saved key, as [ id, state ('active' or 'closed'), data (the
 * posting it holds), order ]. Returns [ add (key => order), update (id => key: its posting changed), reopen (ids),
 * close (ids), order (id => order, where it moved) ]. An empty feed returns nothing to do, so a feed that comes back
 * empty closes nothing.
 */
function cic_jobs_import_plan( array $feed, array $stored ): array {
	$plan = [
		'add'    => [],
		'update' => [],
		'reopen' => [],
		'close'  => [],
		'order'  => [],
	];
	if ( ! $feed ) {
		return $plan;
	}
	$i = 0;
	foreach ( $feed as $key => $posting ) {
		$key = (string) $key;
		$s   = $stored[ $key ] ?? null;
		if ( ! $s ) {
			$plan['add'][ $key ] = $i++;
			continue;
		}
		$id = (int) $s['id'];
		if ( $s['data'] !== $posting ) {
			$plan['update'][ $id ] = $key;
		}
		if ( 'active' !== $s['state'] ) {
			$plan['reopen'][] = $id;
		}
		if ( (int) $s['order'] !== $i ) {
			$plan['order'][ $id ] = $i;
		}
		++$i;
	}
	foreach ( $stored as $key => $s ) {
		if ( 'active' === $s['state'] && ! array_key_exists( (string) $key, $feed ) ) {
			$plan['close'][] = (int) $s['id'];
		}
	}
	return $plan;
}

/** The feed's postings by saved key, in order; a key the feed repeats keeps its first posting. */
function cic_jobs_by_key( array $postings ): array {
	$out = [];
	foreach ( $postings as $p ) {
		if ( is_array( $p ) ) {
			$key = cic_sj_key( $p );
			if ( ! isset( $out[ $key ] ) ) {
				$out[ $key ] = $p;
			}
		}
	}
	return $out;
}

/** Every record, by saved key: [ id, state, data, order ] (cic_jobs_import_plan()'s $stored). */
function cic_jobs_stored(): array {
	$out = [];
	foreach ( cic_jobs_records() as $r ) {
		$out[ $r['key'] ] = [
			'id'    => $r['id'],
			'state' => $r['state'],
			'data'  => $r['data'],
			'order' => $r['order'],
		];
	}
	return $out;
}

/**
 * Bring the records in line with the feed's postings (cic_jobs_import_plan()), then note the import in the option
 * cic_jobs_import: { time, added, updated, closed, reopened, active }. An empty list does nothing and notes nothing.
 * Returns that note, or null when there was nothing to import.
 */
function cic_jobs_import( array $postings ): ?array {
	$feed = cic_jobs_by_key( $postings );
	if ( ! $feed ) {
		return null;
	}
	$now  = time();
	$plan = cic_jobs_import_plan( $feed, cic_jobs_stored() );
	foreach ( $plan['add'] as $key => $order ) {
		$p = $feed[ $key ];
		// WordPress strips one level of backslashes from what it saves, so the posting goes in slashed (wp_slash) and is stored as the feed gave it
		wp_insert_post(
			[
				'post_type'   => 'ci_job',
				'post_status' => 'publish',
				'post_title'  => wp_slash( sanitize_text_field( (string) ( $p['title'] ?? '' ) ) ),
				'menu_order'  => (int) $order,
				'meta_input'  => [
					'cic_job'       => wp_slash( $p ),
					'cic_job_key'   => wp_slash( (string) $key ),
					'cic_job_state' => 'active',
					'cic_job_first' => $now,
				],
			]
		);
	}
	foreach ( $plan['update'] as $id => $key ) {
		update_post_meta( $id, 'cic_job', wp_slash( $feed[ $key ] ) );
	}
	foreach ( $plan['order'] as $id => $order ) {
		wp_update_post(
			[
				'ID'         => $id,
				'menu_order' => (int) $order,
			]
		);
	}
	foreach ( $plan['reopen'] as $id ) {
		update_post_meta( $id, 'cic_job_state', 'active' );
		delete_post_meta( $id, 'cic_job_closed' );
	}
	foreach ( $plan['close'] as $id ) {
		update_post_meta( $id, 'cic_job_state', 'closed' );
		update_post_meta( $id, 'cic_job_closed', $now );
	}
	delete_transient( 'cic_jobs_active' );
	$note = [
		'time'     => $now,
		'added'    => count( $plan['add'] ),
		'updated'  => count( $plan['update'] ),
		'closed'   => count( $plan['close'] ),
		'reopened' => count( $plan['reopen'] ),
		'active'   => count( $feed ),
	];
	update_option( 'cic_jobs_import', $note, false );
	return $note;
}

/**
 * The records, in the feed's order: [ id, key, state, data, order, first, closed, hidden ]. $state: 'active',
 * 'closed' or '' for both. Full posts, so their meta loads in one query.
 * shortcut: every record of the state is read at once (a few hundred postings a year); page the query if it grows to thousands.
 */
function cic_jobs_records( string $state = '' ): array {
	$q = [
		'post_type'     => 'ci_job',
		'post_status'   => 'publish',
		'numberposts'   => -1,
		'orderby'       => [
			'menu_order' => 'ASC',
			'ID'         => 'ASC',
		],
		'no_found_rows' => true,
	];
	if ( $state ) {
		$q['meta_key']   = 'cic_job_state'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- the only way to tell Active from Closed
		$q['meta_value'] = $state; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	}
	$out = [];
	foreach ( get_posts( $q ) as $post ) {
		$id    = (int) $post->ID;
		$data  = get_post_meta( $id, 'cic_job', true );
		$out[] = [
			'id'     => $id,
			'key'    => (string) get_post_meta( $id, 'cic_job_key', true ),
			'state'  => 'closed' === get_post_meta( $id, 'cic_job_state', true ) ? 'closed' : 'active',
			'data'   => is_array( $data ) ? $data : [],
			'order'  => (int) $post->menu_order,
			'first'  => (int) get_post_meta( $id, 'cic_job_first', true ),
			'closed' => (int) get_post_meta( $id, 'cic_job_closed', true ),
			'hidden' => (bool) get_post_meta( $id, 'cic_job_hidden', true ),
		];
	}
	return $out;
}

/**
 * The first import, on a site that has none yet (just updated, or the feed failed until now): the feed as
 * cic_jobs_fetch() has it, its cached copy included, imported. Nothing when an import has run or the feed fails.
 */
function cic_jobs_first_import(): void {
	if ( ! get_option( 'cic_jobs_import' ) ) {
		$feed = cic_jobs_fetch();
		if ( is_array( $feed ) ) {
			cic_jobs_import( $feed );
		}
	}
}

/**
 * What the job board shows from the feed: each Active job's posting, in the feed's order, without the ones staff hid.
 * Kept until the next import or Hide (transient cic_jobs_active). Before any import, the first one runs here.
 */
function cic_jobs_active(): array {
	cic_jobs_first_import();
	$c = get_transient( 'cic_jobs_active' );
	if ( is_array( $c ) ) {
		return $c;
	}
	$out = [];
	foreach ( cic_jobs_records( 'active' ) as $r ) {
		if ( ! $r['hidden'] && $r['data'] ) {
			$out[] = $r['data'];
		}
	}
	set_transient( 'cic_jobs_active', $out, DAY_IN_SECONDS );
	return $out;
}

/**
 * The state of the jobs the readers show: failed when no import has run yet and the last fetch failed (there is
 * nothing to show), stale when an import has run but a fetch has failed since (the records are from that import),
 * else ok. [ state, time of the last import (0 for none), the last error ({ time, msg } or null) ].
 */
function cic_jobs_state(): array {
	$imp  = get_option( 'cic_jobs_import' );
	$time = is_array( $imp ) ? (int) ( $imp['time'] ?? 0 ) : 0;
	$err  = get_option( 'cic_jobs_last_error' );
	$err  = is_array( $err ) ? $err : null;
	if ( $err ) {
		return [ $time ? 'stale' : 'failed', $time, $err ];
	}
	return [ 'ok', $time, null ];
}

/* Hide from the board and Show on the board (Jobs › Active): the job stays Active and in the feed. */
add_action(
	'admin_post_cic_job_hide',
	function () {
		check_admin_referer( 'cic_job_hide' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You can’t change the job board.', 403 );
		}
		$id   = absint( $_POST['id'] ?? 0 );
		$hide = ! empty( $_POST['hide'] );
		if ( 'ci_job' !== get_post_type( $id ) ) {
			cic_flash( false, 'That job isn’t stored any more.' );
			cic_flash_back();
		}
		if ( $hide ) {
			update_post_meta( $id, 'cic_job_hidden', 1 );
		} else {
			delete_post_meta( $id, 'cic_job_hidden' );
		}
		delete_transient( 'cic_jobs_active' );
		$data  = get_post_meta( $id, 'cic_job', true );
		$title = is_array( $data ) ? (string) ( $data['title'] ?? '' ) : '';
		cic_flash( true, $hide ? $title . ' is hidden from the job board.' : $title . ' is on the job board again.' );
		cic_flash_back();
	}
);
