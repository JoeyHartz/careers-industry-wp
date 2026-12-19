<?php
/**
 * Analytics (PostHog): the stored settings (Settings › Analytics), the project API key check, each account's
 * Analytics ID and the role PostHog sees, and the one function the theme asks before it loads the browser library:
 * cic_analytics_front_config(). Server events (phase 2): cic_analytics_capture() queues a named event during a person's
 * request, and the cic_analytics_flush cron sends the queue to PostHog's batch endpoint, so PostHog never slows a request.
 * Erasure and Account Deletion (phase 3): cic_analytics_forget() queues the deletion of the account's Analytics ID, and
 * the cic_analytics_erase cron asks PostHog to delete that person, with their events and recordings.
 *
 * PostHog only ever knows an account by its Analytics ID (a random UUID kept in user meta) and its role, never by a
 * name, email address, NetID or WordPress user ID. With the project API key empty, nothing loads from PostHog and the
 * server sends it nothing, not even a deletion (that waits until the key is back).
 * The personal API key, which erasure needs, lives only in wp-config.php as CI_POSTHOG_PERSONAL_KEY: this file reads
 * it out only into the Authorization header of cic_analytics_erase()'s request, never into a log, an option, a
 * message or a page.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'cic_analytics',
			'cic_analytics',
			[
				'type'              => 'array',
				'default'           => [],
				'sanitize_callback' => fn( $v ) => cic_analytics_clean( $v, cic_analytics_opts() ),
			]
		);
	}
);

/** The stored settings, with the empty ones filled in: [ 'key' => string, 'project' => int ]. */
function cic_analytics_opts(): array {
	$o = wp_parse_args(
		(array) get_option( 'cic_analytics', [] ),
		[
			'key'     => '',
			'project' => 0,
		]
	);
	return [
		'key'     => (string) $o['key'],
		'project' => absint( $o['project'] ),
	];
}

/** True when $key looks like a PostHog project API key (phc_ and then letters, digits, _ or -). */
function cic_analytics_key_ok( string $key ): bool {
	return (bool) preg_match( '/^phc_[A-Za-z0-9_-]{4,200}$/', $key );
}

/**
 * Settings › Analytics, on save: an empty key turns analytics off; a key that isn't a project API key keeps the
 * one saved before and says why; the Project ID is a whole number, 0 when empty.
 */
function cic_analytics_clean( $input, array $old ): array {
	$input = (array) $input;
	$key   = trim( sanitize_text_field( (string) ( $input['key'] ?? '' ) ) );
	if ( '' !== $key && ! cic_analytics_key_ok( $key ) ) {
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( 'cic_analytics', 'cic_analytics_key', 'That doesn’t look like a PostHog project API key. It starts with phc_ and is on your project’s settings page.', 'error' );
		}
		$key = (string) ( $old['key'] ?? '' );
		$key = cic_analytics_key_ok( $key ) ? $key : '';
	}
	return [
		'key'     => $key,
		'project' => absint( $input['project'] ?? 0 ),
	];
}

/** True when a project API key is saved, so the site may load PostHog. */
function cic_analytics_on(): bool {
	return '' !== cic_analytics_opts()['key'];
}

/** True when erasure can delete from PostHog: CI_POSTHOG_PERSONAL_KEY is set in wp-config.php and a Project ID is saved. */
function cic_analytics_personal_ready(): bool {
	return defined( 'CI_POSTHOG_PERSONAL_KEY' ) && '' !== (string) CI_POSTHOG_PERSONAL_KEY && cic_analytics_opts()['project'] > 0;
}

/** The role PostHog sees for a cic_user_kind(): employers and community members are both 'partner'; Administrators and anything unknown are ''. */
function cic_analytics_role( string $kind ): string {
	$map = [
		'student'   => 'student',
		'faculty'   => 'faculty',
		'alumni'    => 'alumni',
		'employer'  => 'partner',
		'community' => 'partner',
		'pending'   => 'pending',
	];
	return $map[ $kind ] ?? '';
}

/** The account's Analytics ID: a random UUID made the first time it's needed and kept in user meta. Only cic_analytics_forget() deletes it, so after an Erasure the account gets a new one. */
function cic_analytics_id( int $uid ): string {
	$id = (string) get_user_meta( $uid, 'cic_analytics_id', true );
	if ( '' === $id ) {
		$id = wp_generate_uuid4();
		update_user_meta( $uid, 'cic_analytics_id', $id );
	}
	return $id;
}

/**
 * What the browser library needs, or null when this page loads nothing from PostHog: analytics is off, this is
 * wp-admin, an Administrator is acting as someone, or the person signed in is an Administrator or has no role PostHog
 * may see. Signed out, id and role are null.
 */
function cic_analytics_front_config(): ?array {
	if ( ! cic_analytics_on() || is_admin() || ( function_exists( 'cic_acting_admin' ) && cic_acting_admin() ) ) {
		return null;
	}
	$id   = null;
	$role = null;
	if ( is_user_logged_in() ) {
		$uid  = get_current_user_id();
		$role = cic_analytics_role( cic_user_kind( $uid ) );
		if ( current_user_can( 'manage_options' ) || '' === $role ) {
			return null;
		}
		$id = cic_analytics_id( $uid );
	}
	return [
		'key'    => cic_analytics_opts()['key'],
		'host'   => 'https://us.i.posthog.com',
		'assets' => 'https://us-assets.i.posthog.com',
		'id'     => $id,
		'role'   => $role,
	];
}

/** Settings › Analytics: whether PostHog is on, whether erasure can delete from it, and the project API key and Project ID. */
function cic_analytics_settings_form(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o     = cic_analytics_opts();
	$on    = cic_analytics_on();
	$ready = cic_analytics_personal_ready();
	$have  = defined( 'CI_POSTHOG_PERSONAL_KEY' ) && '' !== (string) CI_POSTHOG_PERSONAL_KEY;
	$need  = 'Erasure can’t delete from PostHog until you add ';
	$key   = 'a personal API key with the person:write scope: add define( \'CI_POSTHOG_PERSONAL_KEY\', \'…\' ); to wp-config.php';
	if ( $ready && $on ) {
		$erase = 'Personal API key found in wp-config.php; Erasure deletes from PostHog. The key needs the person:write scope.';
	} elseif ( $ready ) { // cic_analytics_erase sends nothing while analytics is off
		$erase = 'Personal API key found in wp-config.php. Erasure waits while analytics is off: deletions go to PostHog once the project API key is saved again. The key needs the person:write scope.';
	} elseif ( $have ) {
		$erase = $need . 'the Project ID.';
	} elseif ( $o['project'] > 0 ) {
		$erase = $need . $key . '.';
	} else {
		$erase = $need . $key . ', and the Project ID.';
	}
	?>
	<div class="wrap"><?php settings_errors( 'cic_analytics' ); ?>
		<form method="post" action="options.php"><?php settings_fields( 'cic_analytics' ); ?>
		<table class="form-table" role="presentation">
			<tr><th scope="row">Status</th><td><?php echo cic_status_line( $on, $on ? 'Analytics is on. Recordings and events go to PostHog’s US cloud.' : 'Analytics is off. The site loads nothing from PostHog.' ); // phpcs:ignore -- escaped in cic_status_line ?></td></tr>
			<tr><th scope="row">Erasure</th><td><?php echo cic_status_line( $ready && $on, $erase ); // phpcs:ignore -- escaped in cic_status_line ?></td></tr>
			<tr><th scope="row"><label for="cic-ph-key">Project API key</label></th><td><input id="cic-ph-key" type="text" name="cic_analytics[key]" value="<?php echo esc_attr( $o['key'] ); ?>" class="regular-text" autocomplete="off"><p class="description">From your PostHog project settings. It starts with phc_. Leave empty to turn analytics off: the site then loads nothing from PostHog.</p></td></tr>
			<tr><th scope="row"><label for="cic-ph-project">Project ID</label></th><td><input id="cic-ph-project" type="number" min="1" name="cic_analytics[project]" value="<?php echo $o['project'] > 0 ? (int) $o['project'] : ''; ?>" style="width:120px"><p class="description">From your PostHog project settings. Used with the personal API key to delete a person’s data from PostHog when you erase it here.</p></td></tr>
		</table>
		<?php submit_button( 'Save analytics settings' ); ?></form>
	</div>
	<?php
}

/* ---------- Server events (phase 2): named events queued during a person's request and sent to PostHog from cron ---------- */

add_action( 'cic_analytics_flush', 'cic_analytics_flush' );

/**
 * The twelve server events, each with the properties it may carry (key => test of the value). The one list of events:
 * cic_analytics_capture() queues only these, and cic_analytics_props() keeps only these keys. Pure.
 */
function cic_analytics_events(): array {
	$one_of = fn( array $list ) => fn( $v ) => is_string( $v ) && in_array( $v, $list, true );
	$bool   = fn( $v ) => is_bool( $v );
	$stops  = fn( $v ) => is_int( $v ) && $v >= 1 && $v <= 7; // a Site tour has at most seven stops
	return [
		'account_created'       => [
			'via'            => $one_of( [ 'email', 'netid' ] ),
			'requested_role' => $one_of( [ 'partner', 'alumni' ] ),
		],
		'event_signed_up'       => [
			'event_type' => fn( $v ) => is_string( $v ) && preg_match( '/^[a-z-]{0,40}$/', $v ),
			'waitlisted' => $bool,
		],
		'review_session_booked' => [ 'at_expo' => $bool ],
		'advising_request_sent' => [
			'request_type' => $one_of( [ 'advising', 'meeting' ] ),
			'format'       => $one_of( [ 'virtual', 'in-person' ] ),
		],
		// the caller passes the resolved interest (one of cic_interests(), or 'Other'); this only makes sure it can't be a person's details
		'inquiry_sent'          => [ 'interest' => fn( $v ) => is_string( $v ) && mb_strlen( $v ) <= 80 && false === strpos( $v, '@' ) && ! preg_match( '/\d{5,}/', $v ) ],
		'expo_registered'       => [],
		'job_saved'             => [],
		'site_tour_offered'     => [],
		'site_tour_declined'    => [],
		'site_tour_started'     => [
			'from'  => $one_of( [ 'offer', 'overview', 'menu' ] ),
			'stops' => $stops,
		],
		'site_tour_finished'    => [ 'stops' => $stops ],
		'site_tour_exited'      => [
			'stop'  => $stops,
			'stops' => $stops,
		],
	];
}

/**
 * The properties a server event may carry: only the keys cic_analytics_events() allows for $event, and only values
 * that pass its test, so no name, email address, typed text or record ID reaches PostHog. An unknown event carries
 * nothing. Pure.
 */
function cic_analytics_props( string $event, array $props ): array {
	$out = [];
	foreach ( cic_analytics_events()[ $event ] ?? [] as $k => $ok ) {
		if ( array_key_exists( $k, $props ) && $ok( $props[ $k ] ) ) {
			$out[ $k ] = $props[ $k ];
		}
	}
	return $out;
}

/**
 * The distinct ID the browser library keeps in its cookie (ph_<project API key>_posthog, JSON), or '' when
 * the cookie is missing, isn't JSON, or holds an ID with other characters. Never throws. Pure.
 */
function cic_analytics_cookie_id( array $cookies, string $key ): string {
	$raw = $cookies[ 'ph_' . $key . '_posthog' ] ?? null;
	if ( ! is_string( $raw ) ) {
		return '';
	}
	// PHP has already URL-decoded $_COOKIE, so read it as it is first: decoding again would turn a %22 in the stored
	// landing URL into a bare quote and break the JSON. Only a value that still isn't JSON is decoded once more.
	$raw  = wp_unslash( $raw );
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		$data = json_decode( rawurldecode( $raw ), true );
	}
	$id = is_array( $data ) ? ( $data['distinct_id'] ?? null ) : null;
	return is_string( $id ) && preg_match( '/^[A-Za-z0-9._:-]{1,200}$/', $id ) ? $id : '';
}

/**
 * One event as PostHog's batch endpoint takes it. A visitor (signed out) makes no person profile in PostHog; nothing
 * looks up where anyone is from the server's address. Pure.
 */
function cic_analytics_payload( string $event, string $distinct, string $role, array $props, int $ts, string $uuid ): array {
	$anon = 'visitor' === $role;
	return [
		'event'       => $event,
		'distinct_id' => $distinct,
		'uuid'        => $uuid,
		'timestamp'   => gmdate( 'c', $ts ),
		'properties'  => cic_analytics_props( $event, $props ) + [
			'role'           => $role,
			'$lib'           => 'careers-industry',
			'$geoip_disable' => true,
		] + ( $anon ? [ '$process_person_profile' => false ] : [] ),
	];
}

/**
 * Who PostHog sees for $uid: [ 'id', 'role' ], or null when nothing is sent. An account is its Analytics ID and
 * role (never an Administrator, an admin acting as someone, or an account with no role PostHog may see); signed out
 * ($uid 0), the distinct ID from the browser library's cookie, as a visitor, or null when there's no cookie.
 */
function cic_analytics_who( int $uid ): ?array {
	if ( $uid > 0 ) {
		if ( ! get_userdata( $uid ) || user_can( $uid, 'manage_options' ) || ( function_exists( 'cic_acting_admin' ) && cic_acting_admin() ) ) {
			return null;
		}
		$role = cic_analytics_role( cic_user_kind( $uid ) );
		if ( '' === $role ) {
			return null;
		}
		return [
			'id'   => cic_analytics_id( $uid ),
			'role' => $role,
		];
	}
	$id = cic_analytics_cookie_id( $_COOKIE, cic_analytics_opts()['key'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- checked against a strict pattern in cic_analytics_cookie_id()
	return '' === $id ? null : [
		'id'   => $id,
		'role' => 'visitor',
	];
}

/**
 * Queue one server event for $uid (0 signed out) and have cron send it soon. Returns false, queuing nothing, when
 * analytics is off, the event isn't one of cic_analytics_events(), or there's no one PostHog may see. It makes no request and never
 * throws: a person's request is never slowed or broken by analytics. Who it is, cookie included, is read now, in
 * that person's request; the flush runs later in another.
 */
function cic_analytics_capture( string $event, int $uid, array $props = [] ): bool {
	try {
		if ( ! cic_analytics_on() || ! array_key_exists( $event, cic_analytics_events() ) ) {
			return false;
		}
		$who = cic_analytics_who( $uid );
		if ( null === $who ) {
			return false;
		}
		$uuid = wp_generate_uuid4();
		add_option( 'cic_analytics_q_' . $uuid, cic_analytics_payload( $event, $who['id'], $who['role'], $props, time(), $uuid ), '', false );
		if ( ! wp_next_scheduled( 'cic_analytics_flush' ) ) {
			wp_schedule_single_event( time(), 'cic_analytics_flush' );
		}
		return true;
	} catch ( \Throwable $e ) {
		return false;
	}
}

/**
 * Cron: send the queued events to PostHog, oldest first: at most 500 a run, 100 to a request. Events more than a day
 * old are dropped unsent. A request that fails keeps its events and tries again in five minutes; a run that read 500
 * and sent and deleted them all runs again at once for the rest; a DELETE that fails stops the run and tries again in five
 * minutes. With analytics off, the queue is emptied and nothing is sent. One flush at a time: a run that finds the lock
 * held stops and tries again in a minute, since the other may have read the queue before the newest event. Nothing is logged.
 */
function cic_analytics_flush(): void {
	global $wpdb;
	$later = function ( int $wait ): void {
		if ( ! wp_next_scheduled( 'cic_analytics_flush' ) ) {
			wp_schedule_single_event( time() + $wait, 'cic_analytics_flush' );
		}
	};
	if ( ! cic_lock( 'analytics_flush', 0 ) ) {
		$later( 60 ); // the flush holding the lock may have read the queue before the newest event was added
		return;
	}
	// one DELETE for a set of the queue's options; they aren't autoloaded, so only each one's own cache entry needs clearing. False when the DELETE failed.
	$forget = function ( array $names ) use ( $wpdb ): bool {
		if ( ! $names ) {
			return true;
		}
		$done = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name IN (" . implode( ',', array_fill( 0, count( $names ), '%s' ) ) . ')', $names ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %s per name
		foreach ( $names as $name ) {
			wp_cache_delete( $name, 'options' );
		}
		return false !== $done;
	};
	try {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the queue's own options, at most 500, oldest first
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id LIMIT %d", $wpdb->esc_like( 'cic_analytics_q_' ) . '%', 500 ) );
		$on    = cic_analytics_on();
		$gone  = [];
		$queue = [];
		foreach ( $rows as $row ) {
			$p = maybe_unserialize( $row->option_value );
			if ( ! $on || ! is_array( $p ) || strtotime( (string) ( $p['timestamp'] ?? '' ) ) < time() - DAY_IN_SECONDS ) {
				$gone[] = $row->option_name;
				continue;
			}
			$queue[ $row->option_name ] = $p;
		}
		if ( ! $forget( $gone ) ) {
			$later( 300 );
			return;
		}
		foreach ( array_chunk( $queue, 100, true ) as $batch ) {
			$res  = wp_remote_post(
				'https://us.i.posthog.com/batch/',
				[
					'timeout'  => 5,
					'blocking' => true,
					'headers'  => [ 'Content-Type' => 'application/json' ],
					'body'     => wp_json_encode(
						[
							'api_key'              => cic_analytics_opts()['key'],
							'historical_migration' => false,
							'batch'                => array_values( $batch ),
						]
					),
				]
			);
			$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
			// a failed send keeps the batch; a failed DELETE would send it again, so neither runs again sooner than five minutes
			if ( $code < 200 || $code > 299 || ! $forget( array_keys( $batch ) ) ) {
				$later( 300 );
				return;
			}
		}
		if ( 500 === count( $rows ) ) {
			$later( 0 );
		}
	} finally {
		cic_unlock( 'analytics_flush' );
	}
}

/* ---------- Erasure and Account Deletion (phase 3): the account's Analytics ID is deleted from PostHog, from cron ---------- */

add_action( 'cic_analytics_erase', 'cic_analytics_erase' );
add_action( 'delete_user', fn( $uid ) => cic_analytics_forget( (int) $uid ), 5 );

/**
 * Queue the deletion of $uid's Analytics ID from PostHog, during an Erasure (the cic-account eraser) or an Account
 * Deletion (delete_user, before WordPress deletes the user meta). Drops the account's events still waiting in the server
 * queue, stores one pending deletion (cic_analytics_del_<Analytics ID>: due now, first pass), and only once it is stored
 * deletes the Analytics ID (so the account gets a new one the next time it's needed), logs posthog_queued and has the
 * cic_analytics_erase cron run a minute on (a run scheduled later than that is moved to it). A deletion already pending
 * for the same ID is kept as it is. Returns true when one was queued; false, doing nothing more, when the account has no
 * Analytics ID or the pending deletion couldn't be stored (the Analytics ID is then kept, for a later try). Runs whether
 * or not analytics is on now: the ID only exists if it was on once. It makes no request and never throws.
 */
function cic_analytics_forget( int $uid ): bool {
	global $wpdb;
	try {
		$id = (string) get_user_meta( $uid, 'cic_analytics_id', true );
		if ( '' === $id ) {
			return false;
		}
		// under the flush's lock when it's free, so a flush can't send these events while they're being dropped. Never waits: this
		// can run in a person's own request (deleting their own account). A flush already under way finishes before the first erase run.
		$held = cic_lock( 'analytics_flush', 0 );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the queue's own options that may hold the ID; each is confirmed below
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value LIKE %s", $wpdb->esc_like( 'cic_analytics_q_' ) . '%', '%' . $wpdb->esc_like( $id ) . '%' ) );
			foreach ( $rows as $row ) {
				$p = maybe_unserialize( $row->option_value );
				if ( is_array( $p ) && ( $p['distinct_id'] ?? null ) === $id ) {
					delete_option( $row->option_name );
				}
			}
		} finally {
			if ( $held ) {
				cic_unlock( 'analytics_flush' );
			}
		}
		add_option(
			'cic_analytics_del_' . $id,
			[
				'id'    => $id,
				'uid'   => $uid,
				'tries' => 0,
				'at'    => time(),
				'next'  => time(),
				'pass'  => 1,
			],
			'',
			false
		);
		if ( ! get_option( 'cic_analytics_del_' . $id ) ) {
			return false; // not queued: the Analytics ID stays, so a later Erasure or Account Deletion can try again
		}
		delete_user_meta( $uid, 'cic_analytics_id' );
		cic_log( 'posthog_queued', $uid, '' );
		// a minute on: a flush under way (at most 25 seconds) sends first. One run scheduled at a time: one due within the minute
		// is kept, a later one (an hour's wait, or a second pass a day on) is moved to it
		$next = wp_next_scheduled( 'cic_analytics_erase' );
		if ( $next && (int) $next > time() + 60 ) {
			wp_clear_scheduled_hook( 'cic_analytics_erase' );
			$next = false;
		}
		if ( ! $next ) {
			wp_schedule_single_event( time() + 60, 'cic_analytics_erase' );
		}
		return true;
	} catch ( \Throwable $e ) {
		return false;
	}
}

/** Seconds before the cron tries a failed deletion again, after $tries failed sends: 5 minutes, 30 minutes, 2 hours, then every 6 hours. 0 for none. Pure. */
function cic_analytics_erase_wait( int $tries ): int {
	if ( $tries <= 0 ) {
		return 0;
	}
	return [
		1 => 300,
		2 => 1800,
		3 => 7200,
	][ $tries ] ?? 21600;
}

/** PostHog's request to delete the person with distinct ID $id, with their events and recordings, from project $project: [ 'url', 'body' ]. Pure. */
function cic_analytics_erase_request( string $id, int $project ): array {
	return [
		'url'  => 'https://us.posthog.com/api/projects/' . $project . '/persons/bulk_delete/',
		'body' => [
			'distinct_ids'      => [ $id ],
			'delete_events'     => true,
			'delete_recordings' => true,
		],
	];
}

/**
 * Cron: send the pending deletions that are due to PostHog, at most 5 a run, one request each, oldest first. Each Analytics
 * ID is deleted twice: a 2xx on the first pass logs posthog_deleted and keeps the pending deletion for a second pass a day
 * on (a tab left open, or a request already under way, can still send events under the old ID after the first delete);
 * a 2xx on the second pass deletes the pending deletion and logs nothing. If the pending deletion can't be updated or
 * deleted after a 2xx the run stops and tries again in five minutes, logging nothing. Anything else keeps it with one
 * more try and the next try cic_analytics_erase_wait() on, and logs posthog_failed; a failing deletion never holds up
 * one behind it. Afterwards a run that left due deletions unsent runs again at once, or a minute on when a send failed
 * (so a database refusing writes can't make a tight loop); otherwise, while any deletion waits, the next run is at the
 * earliest one's time, at least a minute on. With analytics off, or without the personal
 * API key or the Project ID, it sends and logs nothing and tries again in an hour while any deletion waits. A pending
 * deletion is never dropped. One run at a time (a run that finds the lock held tries again in a minute), and one run
 * scheduled at a time. The personal API key goes only into the Authorization header.
 */
function cic_analytics_erase(): void {
	global $wpdb;
	// one run scheduled at a time: one due by $ts is kept, a later one is moved to $ts
	$at = function ( int $ts ): void {
		$next = wp_next_scheduled( 'cic_analytics_erase' );
		if ( $next && (int) $next <= $ts ) {
			return;
		}
		if ( $next ) {
			wp_clear_scheduled_hook( 'cic_analytics_erase' );
		}
		wp_schedule_single_event( $ts, 'cic_analytics_erase' );
	};
	if ( ! cic_lock( 'analytics_erase', 0 ) ) {
		$at( time() + 60 );
		return;
	}
	try {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the pending deletions, oldest first; when each is due is inside its value
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id LIMIT %d", $wpdb->esc_like( 'cic_analytics_del_' ) . '%', 200 ) );
		if ( ! cic_analytics_on() || ! cic_analytics_personal_ready() ) {
			if ( $rows ) {
				$at( time() + HOUR_IN_SECONDS );
			}
			return;
		}
		$now    = time();
		$failed = false; // a send failed this run: no run again at once, so a database refusing writes can't make a tight loop
		$due    = [];
		$wait   = []; // when each pending deletion this run leaves is next due
		foreach ( $rows as $row ) {
			$d  = maybe_unserialize( $row->option_value );
			$d  = is_array( $d ) ? $d : [];
			$id = (string) ( $d['id'] ?? '' );
			$p  = [
				'id'    => '' !== $id ? $id : substr( $row->option_name, strlen( 'cic_analytics_del_' ) ), // a value that isn't one still names the ID
				'uid'   => (int) ( $d['uid'] ?? 0 ),
				'tries' => (int) ( $d['tries'] ?? 0 ),
				'at'    => (int) ( $d['at'] ?? $now ),
				'next'  => (int) ( $d['next'] ?? 0 ), // queued before 'next' and 'pass' were kept: due, first pass
				'pass'  => 2 === (int) ( $d['pass'] ?? 1 ) ? 2 : 1,
			];
			if ( $p['next'] <= $now ) {
				$due[ $row->option_name ] = $p;
			} else {
				$wait[] = $p['next'];
			}
		}
		foreach ( array_slice( $due, 0, 5, true ) as $name => $p ) { // 5 × 10 seconds stays inside the lock's 60
			$req  = cic_analytics_erase_request( $p['id'], cic_analytics_opts()['project'] );
			$res  = wp_remote_post(
				$req['url'],
				[
					'timeout'  => 10,
					'blocking' => true,
					'headers'  => [
						'Authorization' => 'Bearer ' . CI_POSTHOG_PERSONAL_KEY,
						'Content-Type'  => 'application/json',
					],
					'body'     => wp_json_encode( $req['body'] ),
				]
			);
			$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
			if ( $code >= 200 && $code <= 299 ) {
				if ( 2 === $p['pass'] ) {
					if ( ! delete_option( $name ) ) {
						$at( time() + 300 ); // still pending: sent again then (PostHog's delete can be repeated)
						return;
					}
					continue;
				}
				$p = array_merge(
					$p,
					[
						'tries' => 0,
						'next'  => time() + DAY_IN_SECONDS,
						'pass'  => 2,
					]
				);
				if ( ! update_option( $name, $p, false ) ) {
					$at( time() + 300 ); // still on its first pass: logged as deleted only once the second pass is stored
					return;
				}
				cic_log( 'posthog_deleted', $p['uid'], '', 0 );
				$wait[] = $p['next'];
				continue;
			}
			++$p['tries'];
			$p['next'] = time() + cic_analytics_erase_wait( $p['tries'] );
			update_option( $name, $p, false );
			cic_log( 'posthog_failed', $p['uid'], '', 0 );
			$wait[] = $p['next'];
			$failed = true;
		}
		if ( count( $due ) > 5 && ! $failed ) {
			$at( time() );
		} elseif ( count( $due ) > 5 ) {
			$at( time() + 60 ); // a send failed: the due ones left go a minute on, never at once
		} elseif ( $wait ) {
			$at( max( time() + 60, min( $wait ) ) );
		}
	} finally {
		cic_unlock( 'analytics_erase' );
	}
}
