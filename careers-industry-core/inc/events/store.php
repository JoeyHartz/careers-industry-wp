<?php
/**
 * Events on the site: the record. The ci_event post type, its meta and the lookups every other part uses.
 */
defined( 'ABSPATH' ) || exit;

/** The meta keys of an Event, without the cic_ev_ prefix, and how each is stored. */
const CIC_EVENT_META = [
	'key'           => 'string',
	'start'         => 'integer',
	'end'           => 'integer',
	'allday'        => 'string',
	'loc'           => 'string',
	'desc'          => 'string',
	'type'          => 'string',
	'aud'           => 'string',
	'signup'        => 'string',
	'cap'           => 'integer',
	'link'          => 'string',
	'link_label'    => 'string',
	'old_slugs'     => 'array',
	'cancelled'     => 'integer', // Unix time it was cancelled; absent when not Cancelled
	'cancel_mailed' => 'integer', // how many people the cancellation emailed; set and removed with cancelled
	'booking'       => 'string', // 1 when students book Review Sessions (a Portfolio Reviews Event); absent otherwise
	'series'        => 'string', // the Series' ID (s<post ID of the Event first duplicated>); absent when in no Series (S3)
];

add_action(
	'init',
	function () {
		$caps = [];
		foreach ( [ 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ] as $c ) {
			$caps[ $c ] = 'manage_options';
		}
		register_post_type(
			'ci_event',
			[
				'labels'             => [
					'name'                  => 'Events',
					'singular_name'         => 'Event',
					'menu_name'             => 'Events',
					'all_items'             => 'Events',
					'add_new_item'          => 'Add Event',
					'edit_item'             => 'Edit Event',
					'new_item'              => 'New Event',
					'search_items'          => 'Search Events',
					'not_found'             => 'No Events yet.',
					'featured_image'        => 'Event photo',
					'set_featured_image'    => 'Set Event photo',
					'remove_featured_image' => 'Remove Event photo',
					'use_featured_image'    => 'Use as Event photo',
				],
				'public'             => false,
				'publicly_queryable' => true,
				'query_var'          => 'ci_event',
				'rewrite'            => false,
				'has_archive'        => false,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => true,
				'supports'           => [ 'title', 'editor', 'thumbnail', 'revisions' ],
				'capabilities'       => $caps,
				'map_meta_cap'       => false,
			]
		);
		foreach ( CIC_EVENT_META as $k => $type ) {
			register_post_meta(
				'ci_event',
				'cic_ev_' . $k,
				[
					'type'         => $type,
					'single'       => true,
					'show_in_rest' => false,
				]
			);
		}
	}
);

/**
 * What an Event's own page shows, from the record: title, state, when, place, audience, description, photo (the Event's
 * own, else the theme's default for its type), the breadcrumb and the outside link. Plain text throughout: the theme escapes.
 * signup is [ key, ts ] when the Event takes sign-ups now (cic_event_signup_open()) and has no password (S2), else null;
 * whether the visitor's account may sign up is the page script's to decide. booking is whether the Event has booking on;
 * rev is the ID of its Review Event while that is open to the public (B7) and not Cancelled (B6), else ''; signup is null
 * whenever rev is set.
 * ics is the Add to calendar download (S10) for a Published Event that is not Cancelled or Past (no password), else ''.
 */
function cic_event_view( int $id ): array {
	$post   = get_post( $id );
	$facts  = cic_event_facts( $id );
	$now    = time();
	$tz     = cic_ev_tz();
	$when   = $facts['start'] > 0 ? cic_event_when( $facts['start'], max( $facts['end'], $facts['start'] ), $facts['allday'], $now, $tz ) : [
		'text' => '',
		'on'   => false,
	];
	$types  = cic_ev_pages();
	$type   = isset( $types[ $facts['type'] ] ) ? $facts['type'] : '';
	$bases  = cic_event_bases();
	$crumbs = [ [ 'Home', home_url( '/' ) ] ];
	if ( isset( $bases[''] ) ) {
		$crumbs[] = [ 'Fairs & Events', home_url( '/' . trim( $bases[''], '/' ) . '/' ) ];
	}
	if ( '' !== $type && isset( $bases[ $type ] ) ) {
		$crumbs[] = [ $types[ $type ], home_url( '/' . trim( $bases[ $type ], '/' ) . '/' ) ];
	}
	$thumb = $post ? get_post_thumbnail_id( $post ) : 0;
	$img   = $thumb ? (string) wp_get_attachment_image_url( $thumb, 'large' ) : '';
	$alt   = $thumb ? trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ) : '';
	if ( '' === $img ) {
		$img = (string) apply_filters( 'cic_event_default_img', '', $type );
	}
	$state  = cic_event_state( $post ? (string) $post->post_status : 'draft', $facts['end'], $now, (bool) $facts['cancelled'] );
	$row    = $facts['booking'] ? cic_event_rev( $id ) : null;
	$rev_id = $row && 'cancelled' !== $row['status'] && cic_event_rev_live( $row ) ? (string) $row['id'] : ''; // B6, B7: no booking area once Cancelled
	$signup = '' === $rev_id && cic_event_signup_open( $state, $facts['signup'], $facts['start'], $now ) && $post && '' === (string) $post->post_password ? [ // S2: none with a password
		'key' => '' !== $facts['key'] ? $facts['key'] : cic_event_key( $id ),
		'ts'  => $facts['start'],
	] : null;
	$others = [];
	foreach ( '' !== $facts['series'] ? cic_event_series_members( $facts['series'], $id ) : [] as $m ) { // S5: Published, not Cancelled, not Past; earliest first; none with a password (S2)
		$mf = cic_event_facts( (int) $m->ID );
		if ( 'published' !== cic_event_state( (string) $m->post_status, $mf['end'], $now, (bool) $mf['cancelled'] ) || $mf['start'] <= 0 || '' !== (string) $m->post_password ) {
			continue;
		}
		$others[] = [
			'when' => cic_event_when( $mf['start'], max( $mf['end'], $mf['start'] ), $mf['allday'], $now, $tz )['text'],
			'url'  => cic_event_url( $m ),
		];
		if ( count( $others ) >= 12 ) {
			break;
		}
	}
	$ics = $post && 'published' === $state && $facts['start'] > 0 && '' === (string) $post->post_password ? add_query_arg( 'ics', '1', cic_event_url( $post ) ) : '';
	return [
		'title'   => $post ? (string) $post->post_title : '',
		'state'   => $state,
		'when'    => $when['text'],
		'on'      => $when['on'],
		'loc'     => $facts['loc'],
		'aud'     => $facts['aud'],
		'desc'    => $facts['desc'],
		'img'     => $img,
		'img_alt' => $alt,
		'type'    => $type,
		'crumbs'  => $crumbs,
		'link'    => '' !== $facts['link'] ? [ $facts['link'], $facts['link_label'] ] : null,
		'signup'  => $signup,
		'booking' => (bool) $facts['booking'],
		'rev'     => $rev_id,
		'others'  => $others,
		'ics'     => $ics,
	];
}

/**
 * S2: whether an Event's page shows WordPress's password form in place of its facts, content and booking area: it has a
 * password the visitor has not given. Staff previewing it see it as before.
 */
function cic_event_password_shown( WP_Post $post ): bool {
	return post_password_required( $post ) && ! ( is_preview() && current_user_can( 'edit_post', $post->ID ) );
}

/** The sign-up key of an Event (stable, 32 hex). */
function cic_event_key( int $id ): string {
	return md5( 'ci_event:' . $id );
}

/** The Event holding this sign-up key, in any status but trash. */
function cic_event_by_key( string $key ): ?WP_Post {
	if ( ! preg_match( '/^[0-9a-f]{32}$/', $key ) ) {
		return null;
	}
	$found = get_posts(
		[
			'post_type'        => 'ci_event',
			'post_status'      => [ 'publish', 'future', 'draft', 'pending', 'private' ],
			'meta_key'         => 'cic_ev_key',
			'meta_value'       => $key,
			'posts_per_page'   => 1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		]
	);
	return $found ? $found[0] : null;
}

/** Every fact of an Event, typed, without the meta prefix. A new Event has the defaults: everyone, sign-up on, no booking, no Series. */
function cic_event_facts( int $id ): array {
	$get = function ( string $k, $default ) use ( $id ) {
		return metadata_exists( 'post', $id, 'cic_ev_' . $k ) ? get_post_meta( $id, 'cic_ev_' . $k, true ) : $default;
	};
	$old = get_post_meta( $id, 'cic_ev_old_slugs', true );
	return [
		'key'           => (string) $get( 'key', '' ),
		'start'         => (int) $get( 'start', 0 ),
		'end'           => (int) $get( 'end', 0 ),
		'allday'        => (bool) $get( 'allday', false ),
		'loc'           => (string) $get( 'loc', '' ),
		'desc'          => (string) $get( 'desc', '' ),
		'type'          => (string) $get( 'type', '' ),
		'aud'           => (string) ( $get( 'aud', '' ) ?: 'SP' ),
		'signup'        => (bool) (int) $get( 'signup', 1 ),
		'cap'           => (int) $get( 'cap', 0 ),
		'link'          => (string) $get( 'link', '' ),
		'link_label'    => (string) ( $get( 'link_label', '' ) ?: 'More information' ),
		'old_slugs'     => is_array( $old ) ? array_values( $old ) : [],
		'cancelled'     => (int) $get( 'cancelled', 0 ),
		'cancel_mailed' => (int) $get( 'cancel_mailed', 0 ),
		'booking'       => (bool) $get( 'booking', false ),
		'series'        => (string) $get( 'series', '' ),
	];
}

/**
 * How many people an Event has now: its live sign-ups (any start), plus B4's people of its Review Event when it has one
 * (Reviewers not declined or withdrawn, booked Review Sessions still to come, its waitlist).
 */
function cic_event_people( int $id ): int {
	$row = cic_event_rev( $id );
	return cic_signup_live( cic_event_key( $id ) ) + ( $row ? cic_event_rev_counts( (string) $row['id'] )['people'] : 0 );
}

/** Store the cleaned facts (the output of cic_event_clean(), or the same with start and end 0 for a Draft with no date). */
function cic_event_save_facts( int $id, array $clean ): void {
	update_post_meta( $id, 'cic_ev_start', (int) $clean['start'] );
	update_post_meta( $id, 'cic_ev_end', (int) $clean['end'] );
	if ( ! empty( $clean['allday'] ) ) {
		update_post_meta( $id, 'cic_ev_allday', 1 );
	} else {
		delete_post_meta( $id, 'cic_ev_allday' );
	}
	foreach ( [ 'loc', 'desc', 'type', 'aud', 'link', 'link_label' ] as $k ) {
		update_post_meta( $id, 'cic_ev_' . $k, (string) $clean[ $k ] );
	}
	update_post_meta( $id, 'cic_ev_signup', empty( $clean['signup'] ) ? 0 : 1 );
	update_post_meta( $id, 'cic_ev_cap', (int) $clean['cap'] );
	if ( ! empty( $clean['booking'] ) ) {
		update_post_meta( $id, 'cic_ev_booking', 1 );
	} else {
		delete_post_meta( $id, 'cic_ev_booking' );
	}
}

/**
 * R2: a Published Event's address follows its title and start date, unique among Events. The one it had goes to
 * cic_ev_old_slugs so it keeps arriving. The row is written directly so save_post is not entered again. An Event not
 * yet addressed (no cic_ev_old_slugs) has only WordPress's draft slug, which was never public, so none is kept.
 */
function cic_event_upkeep_slug( int $id ): void {
	$post  = get_post( $id );
	$facts = cic_event_facts( $id );
	if ( ! $post || 'publish' !== $post->post_status || $facts['start'] <= 0 ) {
		return;
	}
	$addressed = metadata_exists( 'post', $id, 'cic_ev_old_slugs' );
	$wanted    = wp_unique_post_slug( cic_event_slug( (string) $post->post_title, $facts['start'], cic_ev_tz() ), $id, 'publish', 'ci_event', 0 );
	$next      = cic_event_next_slugs( $addressed ? (string) $post->post_name : '', $wanted, $facts['old_slugs'] );
	if ( $wanted !== $post->post_name ) {
		global $wpdb;
		$wpdb->update( $wpdb->posts, [ 'post_name' => $next['slug'] ], [ 'ID' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $id );
	}
	if ( ! $addressed || $next['old'] !== $facts['old_slugs'] ) {
		update_post_meta( $id, 'cic_ev_old_slugs', $next['old'] );
	}
}

/*
 * Whatever way an Event becomes Published (a scheduled one included), it is addressed at that moment. Becoming Published
 * from Draft (or new) is a first publish until a save of its facts goes through (_cic_ev_first, cleared by
 * cic_event_apply()): a refused save then puts it back to Draft (R1). A scheduled Event's facts were checked when it was
 * scheduled, and a restored one's before it was trashed, so neither is marked. Leaving Published clears the mark.
 */
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( ! $post instanceof WP_Post || 'ci_event' !== $post->post_type ) {
			return;
		}
		if ( 'publish' === $new && 'publish' !== $old ) {
			if ( ! in_array( $old, [ 'future', 'trash' ], true ) ) {
				update_post_meta( (int) $post->ID, '_cic_ev_first', 1 );
			}
			cic_event_upkeep_slug( (int) $post->ID );
		} elseif ( 'publish' !== $new ) {
			delete_post_meta( (int) $post->ID, '_cic_ev_first' );
		}
	},
	10,
	3
);

/* Spec 11a: restoring a trashed Event brings its page back. WordPress restores posts as Drafts; an Event gets back the state it had. */
add_filter(
	'wp_untrash_post_status',
	function ( $status, $id, $previous ) {
		return 'ci_event' === get_post_type( $id ) && in_array( $previous, [ 'publish', 'future', 'draft', 'pending', 'private' ], true ) ? $previous : $status;
	},
	10,
	3
);

/**
 * Events as posts. $args: state (upcoming = Published, not Cancelled and not yet over, the default; past = Published, not
 * Cancelled and over; cancelled = Published and Cancelled, over or not; draft; all), type, series (a Series' ID), limit,
 * page (1-based, with limit), peek (true: one row more than limit, to learn whether another page exists), public (true:
 * none with a password, for the site's lists, S2; the staff screens list them all).
 * Ordered by start, earliest first (past: latest first). Every saved Event has cic_ev_start (0 for a Draft with no date).
 *
 * @return WP_Post[]
 */
function cic_events_query( array $args = [] ): array {
	$state = (string) ( $args['state'] ?? 'upcoming' );
	$state = in_array( $state, [ 'past', 'cancelled', 'draft', 'all' ], true ) ? $state : 'upcoming';
	$now   = time();
	$meta  = [];
	$order = 'ASC';
	if ( 'past' === $state ) {
		$status = 'publish';
		$meta[] = [
			'key'     => 'cic_ev_end',
			'value'   => $now,
			'type'    => 'NUMERIC',
			'compare' => '<=',
		];
		$order  = 'DESC';
	} elseif ( 'cancelled' === $state ) {
		$status = 'publish';
		$meta[] = [
			'key'     => 'cic_ev_cancelled',
			'compare' => 'EXISTS',
		];
	} elseif ( 'draft' === $state ) {
		$status = [ 'draft', 'pending' ];
	} elseif ( 'all' === $state ) {
		$status = [ 'publish', 'future', 'draft', 'pending', 'private' ];
	} else {
		$status = 'publish';
		$meta[] = [
			'key'     => 'cic_ev_end',
			'value'   => $now,
			'type'    => 'NUMERIC',
			'compare' => '>',
		];
	}
	if ( in_array( $state, [ 'upcoming', 'past' ], true ) ) {
		$meta[] = [
			'key'     => 'cic_ev_cancelled',
			'compare' => 'NOT EXISTS',
		];
	}
	if ( ! empty( $args['type'] ) ) {
		$meta[] = [
			'key'   => 'cic_ev_type',
			'value' => (string) $args['type'],
		];
	}
	if ( ! empty( $args['series'] ) ) {
		$meta[] = [
			'key'   => 'cic_ev_series',
			'value' => (string) $args['series'],
		];
	}
	$q = [
		'post_type'      => 'ci_event',
		'post_status'    => $status,
		'posts_per_page' => ! empty( $args['limit'] ) ? max( 1, (int) $args['limit'] ) + ( ! empty( $args['peek'] ) ? 1 : 0 ) : -1,
		'meta_key'       => 'cic_ev_start',
		'orderby'        => [
			'meta_value_num' => $order,
			'ID'             => $order,
		],
		'no_found_rows'  => true,
	];
	if ( ! empty( $args['limit'] ) && ! empty( $args['page'] ) && (int) $args['page'] > 1 ) {
		$q['offset'] = ( (int) $args['page'] - 1 ) * max( 1, (int) $args['limit'] );
	}
	if ( ! empty( $args['public'] ) ) {
		$q['has_password'] = false;
	}
	if ( $meta ) {
		$q['meta_query'] = array_merge( [ 'relation' => 'AND' ], $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}
	return get_posts( $q );
}

/** PURE. The sign-up event keys the one-time clear removes: each that is no Event's key (in any state) and not the test event's. */
function cic_events_v2_stale_keys( array $signup_keys, array $event_keys, string $test_key ): array {
	$keep = array_flip( array_map( 'strval', $event_keys ) );
	$out  = [];
	foreach ( $signup_keys as $k ) {
		$k = (string) $k;
		if ( $k !== $test_key && ! isset( $keep[ $k ] ) && ! in_array( $k, $out, true ) ) {
			$out[] = $k;
		}
	}
	return $out;
}

/**
 * PURE. Whether the one-time clear keeps a Review Event: the Expo's (uid expo-…), or one tied to an Event on the site, its
 * uid being that Event's key (cic_ev_key) or event-<ID>. Phase 3, which makes Review Events from Events, keys them one of
 * these ways or changes this.
 */
function cic_events_v2_keeps_rev( string $uid, array $event_keys, array $event_ids ): bool {
	$uid = strtolower( trim( $uid ) );
	if ( 0 === strpos( $uid, 'expo-' ) ) {
		return true;
	}
	if ( '' !== $uid && in_array( $uid, array_map( 'strval', $event_keys ), true ) ) {
		return true;
	}
	return 1 === preg_match( '/^event-(\d+)$/', $uid, $m ) && in_array( (int) $m[1], array_map( 'intval', $event_ids ), true );
}

/**
 * R7, once (option cic_events_v below 2): what the Webtools calendar left behind goes. Only what belongs to no Event on
 * the site is removed, so a run after release (an options table restored from before the upgrade, a staging copy pushed
 * over the live site) removes nothing real: the sign-ups whose event key is no Event's (the test event's stay); the
 * Review Events neither the Expo's nor tied to an Event, with their Reviewers, sessions, waitlist and answers; the
 * calendar's options and cached copies; its refresh schedule.
 */
function cic_events_v2_clear(): void {
	global $wpdb;
	if ( (int) get_option( 'cic_events_v', 0 ) >= 2 ) {
		return;
	}
	$su = cic_acct_tables()['signups'];
	$rt = cic_rev_tables();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the plugin's own tables; the lists are prepared
	$ids   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'ci_event' ) ) ); // every Event, in any state (a trashed one may come back)
	$keys  = array_merge( array_map( 'cic_event_key', $ids ), array_map( 'strval', (array) $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'cic_ev_key'" ) ) );
	$gone  = function ( string $sql, array $list ) use ( $wpdb ) {
		foreach ( array_chunk( $list, 200 ) as $part ) {
			$in = implode( ', ', array_fill( 0, count( $part ), '%s' ) );
			$wpdb->query( $wpdb->prepare( str_replace( '$in', $in, $sql ), ...$part ) );
		}
	};
	$stale = cic_events_v2_stale_keys( (array) $wpdb->get_col( "SELECT DISTINCT event_key FROM $su" ), $keys, cic_test_event_key() );
	$gone( "DELETE FROM $su WHERE event_key IN ( \$in )", $stale );
	$revs = array_values(
		array_map(
			fn( $r ) => (string) $r['id'],
			array_filter( (array) $wpdb->get_results( "SELECT id, uid FROM {$rt['events']}", ARRAY_A ), fn( $r ) => ! cic_events_v2_keeps_rev( (string) $r['uid'], $keys, $ids ) )
		)
	);
	$gone( "DELETE FROM {$rt['answers']} WHERE session_id IN ( SELECT id FROM {$rt['sessions']} WHERE event_id IN ( \$in ) )", $revs );
	$gone( "DELETE FROM {$rt['sessions']} WHERE event_id IN ( \$in )", $revs );
	$gone( "DELETE FROM {$rt['reviewers']} WHERE event_id IN ( \$in )", $revs );
	$gone( "DELETE FROM {$rt['waitlist']} WHERE event_id IN ( \$in )", $revs );
	$gone( "DELETE FROM {$rt['events']} WHERE id IN ( \$in )", $revs );
	foreach ( [ 'cic_events', 'cic_ev_over', 'cic_ev_photos', 'cic_ev_map', 'cic_ev_stale', 'cic_ev_log', 'cic_rev_rewrite' ] as $o ) {
		delete_option( $o );
	}
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cic\\_ev\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cic\\_ev\\_%' OR option_name LIKE '\\_transient\\_cic\\_evimg\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cic\\_evimg\\_%'" );
	// phpcs:enable
	delete_transient( 'cic_ev_site' ); // with an object cache transients are not in the options table; this one would show the old list
	wp_clear_scheduled_hook( 'cic_ev_refresh' );
	update_option( 'cic_events_v', 2, true );
}
add_action( 'plugins_loaded', 'cic_events_v2_clear', 6 );

/**
 * PURE. B9: the new addresses of the Review Events that have a page under Portfolio Reviews (every one that is not an
 * Event's: the Expo's), in spec 12's form (cic_rev_slug()), as id => slug for those whose address changes. Rows are taken
 * in order; an address already taken (by an Event's row, a row before, or a row left as it is) gets -2, -3…, so running it
 * on its own result changes nothing.
 *
 * @param array[] $rows id, uid, slug, title, start_ts.
 */
function cic_events_v3_slugs( array $rows, DateTimeZone $tz ): array {
	$taken = array_map( fn( $r ) => (string) $r['slug'], $rows );
	$out   = [];
	foreach ( $rows as $i => $r ) {
		if ( cic_event_rev_event_id( (string) $r['uid'] ) > 0 ) {
			continue;
		}
		$others = $taken;
		unset( $others[ $i ] ); // its own address is not taken from it
		$slug = cic_rev_slug( (string) $r['title'], (int) $r['start_ts'], $tz, array_values( $others ) );
		if ( $slug !== (string) $r['slug'] ) {
			$out[ (string) $r['id'] ] = $slug;
			$taken[ $i ]              = $slug;
		}
	}
	return $out;
}

/**
 * B9, once (option cic_events_v below 3): the Expo's Review Events take the new address form. No redirect from the old
 * form (spec 14); links in emails are built when sent (cic_rev_url()), so later ones carry the new address.
 */
function cic_events_v3_reslug(): void {
	global $wpdb;
	if ( (int) get_option( 'cic_events_v', 0 ) >= 3 || (int) get_option( 'cic_events_v', 0 ) < 2 ) { // after the clear (R7)
		return;
	}
	$t = cic_rev_tables()['events'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$rows   = (array) $wpdb->get_results( "SELECT id, uid, slug, title, start_ts FROM $t ORDER BY start_ts, id", ARRAY_A );
	$failed = 0;
	foreach ( cic_events_v3_slugs( $rows, cic_ev_tz() ) as $id => $slug ) {
		$failed += false === $wpdb->update( $t, [ 'slug' => $slug ], [ 'id' => $id ] ) ? 1 : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table
	}
	cic_ev_site_bust(); // the Reviews page lists the new addresses
	if ( $failed ) { // tried again on the next load; the rows done already are left as they are
		return;
	}
	update_option( 'cic_events_v', 3, true );
}
add_action( 'plugins_loaded', 'cic_events_v3_reslug', 7 );
