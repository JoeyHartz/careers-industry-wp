<?php
/**
 * Plugin Name: Careers & Industry end-to-end test helpers
 * Description: Loaded only in the wp-env test site (tests/e2e). Never shipped: it lives outside the theme and plugin.
 *
 * - Answers the site's outside requests from fixtures (job feed, Outlook), so tests never touch the
 *   internet and always see the same data. Any other outside host is refused.
 * - Captures email instead of sending it.
 * - Adds /ci-e2e/v1 REST routes the tests use: read and clear captured mail, run a background task now.
 */

if ( ! defined( 'CI_E2E' ) || ! CI_E2E ) {
	return;
}
// The helpers open the whole site to anyone (mail, the debug log, deleting people, staff actions), so the constant alone
// is not enough: the site must also say it is a local or development one (docker-compose.yml sets WP_ENVIRONMENT_TYPE)
// and live at localhost or 127.0.0.1, so a staging site cloned from the test config stays shut. (A site not installed
// yet has no home address: setup.sh's first commands run before there is one.)
$ci_e2e_host = strtolower( (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_HOST ) );
if ( ! in_array( wp_get_environment_type(), [ 'local', 'development' ], true ) || ( '' !== $ci_e2e_host && ! in_array( $ci_e2e_host, [ 'localhost', '127.0.0.1' ], true ) ) ) {
	return;
}
// The home option says where the site should be, not where a request came in: a web request must also arrive for
// localhost or 127.0.0.1 (the Host the tests use, http://localhost:8888) and from this computer or a private network (Docker
// hands the site the request from its bridge's gateway). WP-CLI (setup.sh) has no request to check.
if ( 'cli' !== PHP_SAPI ) {
	$ci_e2e_host = strtolower( (string) wp_parse_url( 'http://' . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ), PHP_URL_HOST ) );
	$ci_e2e_addr = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	if ( ! in_array( $ci_e2e_host, [ 'localhost', '127.0.0.1' ], true ) || ! filter_var( $ci_e2e_addr, FILTER_VALIDATE_IP ) || false !== filter_var( $ci_e2e_addr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		return;
	}
	unset( $ci_e2e_addr );
}
unset( $ci_e2e_host );

const CI_E2E_FIX = WP_CONTENT_DIR . '/ci-e2e-fixtures/';

// A stand-in personal API key for PostHog, so Erasure can delete from it (spec 50), while ci_e2e_ph_personal is on
// (POST /ci-e2e/v1/posthog { personal: true }). The stand-in for PostHog below checks a request carries it, never keeps it.
if ( get_option( 'ci_e2e_ph_personal' ) && ! defined( 'CI_POSTHOG_PERSONAL_KEY' ) ) {
	define( 'CI_POSTHOG_PERSONAL_KEY', 'phx_e2e_personal' );
}

// A published page needs a Search snippet (1.46.0). The specs make pages without one all the time, so on this site the
// check runs only for requests that send the header X-CI-Snippet-Check (spec 09 tests it).
add_filter( 'ci_snippet_required', fn( $on ) => $on && ! empty( $_SERVER['HTTP_X_CI_SNIPPET_CHECK'] ) );

// wp-login.php focuses and selects the username box 200 ms after it loads, which can land in the middle of the tests'
// typing (helpers.js formLogin): off here, so the form holds exactly what was typed without waiting for it.
add_filter( 'enable_login_autofocus', '__return_false' );

// A site whose home address is in a folder (https://example.edu/careers/): a request that sends the header
// X-CI-Home-Folder: <name> sees the home address as http://<host>/<name>, so WordPress reads its path relative to that
// folder. The web server already hands every unknown path to index.php, so /<name>/events/… reaches WordPress. Only that
// request changes; the site's own option is never written. Spec 33 uses it.
if ( ! empty( $_SERVER['HTTP_X_CI_HOME_FOLDER'] ) && preg_match( '/^[a-z0-9-]{1,40}$/', (string) $_SERVER['HTTP_X_CI_HOME_FOLDER'] ) ) {
	add_filter( 'option_home', fn( $home ) => untrailingslashit( (string) $home ) . '/' . $_SERVER['HTTP_X_CI_HOME_FOLDER'] );
}

/**
 * The Expo's public data (cic_expo_front()) is cached, and the Expos a request reads are remembered. A helper route here
 * that writes the Expo's tables or a Review Event directly forgets both, as the plugin's own writes do. Only for the
 * /ci-e2e/ routes, so the specs still catch a plugin write that forgets to.
 */
add_filter(
	'query',
	function ( $sql ) {
		static $mine = null, $busy = false;
		global $wpdb;
		if ( null === $mine ) {
			$uri  = rawurldecode( (string) ( $_SERVER['REQUEST_URI'] ?? '' ) );
			$mine = false !== strpos( $uri, '/ci-e2e/' );
		}
		if ( ! $mine || $busy || ! function_exists( 'cic_expo_front_bust' ) || ! preg_match( '/^\s*(INSERT|UPDATE|DELETE|REPLACE)\b/i', $sql ) ) {
			return $sql;
		}
		if ( false !== strpos( $sql, $wpdb->prefix . 'cic_expo_' ) || false !== strpos( $sql, $wpdb->prefix . 'cic_rev_events' ) ) {
			$busy = true;
			cic_expo_front_bust();
			$busy = false;
		}
		return $sql;
	}
);

/**
 * A forced failure for the Expo Survey's all-or-nothing save: while the option ci_e2e_answers_fail is n > 0, the n-th
 * INSERT into the Expo answers table in a request is broken (it names a column that doesn't exist), so that insert fails.
 * Set and cleared with POST /ci-e2e/v1/expo-survey-fail?nth=<n>.
 */
add_filter(
	'query',
	function ( $sql ) {
		static $seen = 0, $busy = false;
		global $wpdb;
		if ( $busy || 0 !== strpos( ltrim( $sql ), 'INSERT INTO `' . $wpdb->prefix . 'cic_expo_answers`' ) ) { // only these inserts; get_option() below may run a query of its own
			return $sql;
		}
		$busy = true;
		$nth  = (int) get_option( 'ci_e2e_answers_fail', 0 );
		$busy = false;
		if ( $nth > 0 && ++$seen === $nth ) {
			return str_replace( '`q_id`', '`no_such_column`', $sql );
		}
		return $sql;
	}
);

/**
 * A forced failure for sending Return Invitations: while the option ci_e2e_returns_fail is n > 0, the n-th INSERT into
 * the Expo returns table in a request is broken (it names a column that doesn't exist). Set and cleared with POST
 * /ci-e2e/v1/expo-returns-fail?nth=<n>.
 */
add_filter(
	'query',
	function ( $sql ) {
		static $seen = 0, $busy = false;
		global $wpdb;
		if ( $busy || 0 !== strpos( ltrim( $sql ), 'INSERT INTO `' . $wpdb->prefix . 'cic_expo_returns`' ) ) { // only these inserts; get_option() below may run a query of its own
			return $sql;
		}
		$busy = true;
		$nth  = (int) get_option( 'ci_e2e_returns_fail', 0 );
		$busy = false;
		if ( $nth > 0 && ++$seen === $nth ) {
			return str_replace( '`grp`', '`no_such_column`', $sql );
		}
		return $sql;
	}
);

/**
 * The same for the Expo Survey: while the option ci_e2e_surveys_fail is n > 0, the n-th INSERT into the survey table in
 * a request is broken. Set and cleared with POST /ci-e2e/v1/expo-surveys?fail=<n> (0 = off).
 */
add_filter(
	'query',
	function ( $sql ) {
		static $seen = 0, $busy = false;
		global $wpdb;
		if ( $busy || 0 !== strpos( ltrim( $sql ), 'INSERT IGNORE INTO ' . $wpdb->prefix . 'cic_expo_surveys ' ) ) {
			return $sql;
		}
		$busy = true;
		$nth  = (int) get_option( 'ci_e2e_surveys_fail', 0 );
		$busy = false;
		if ( $nth > 0 && ++$seen === $nth ) {
			return str_replace( 'grps,', 'no_such_column,', $sql );
		}
		return $sql;
	}
);

/** An iCal date-time in UTC for "this many days from now, at this hour (Chicago)". */
function ci_e2e_ics_time( $days, $hour, $min = 0 ) {
	$d = new DateTime( 'today', new DateTimeZone( 'America/Chicago' ) );
	$d->modify( "+{$days} days" )->setTime( $hour, $min );
	$d->setTimezone( new DateTimeZone( 'UTC' ) );
	return $d->format( 'Ymd\THis\Z' );
}

/**
 * A helper's direct write to the database failed: a 500 that carries the database's own error, so the spec that asked
 * for the row fails there and then, not later on a row that was never made.
 */
function ci_e2e_db_error() {
	global $wpdb;
	return new WP_Error( 'ci_e2e_db', 'The test helper could not write to the database: ' . ( $wpdb->last_error ?: 'no error given' ), [ 'status' => 500 ] );
}

/**
 * The Review Events the specs book against, made directly (Events no longer come from a calendar feed): Portfolio Review
 * Night in 3 days (in person) and Virtual Portfolio Reviews in 6 and 13 days. A row already there is left as it is.
 * Returns true, or the WP_Error of a write that failed.
 */
function ci_e2e_seed_rev_events() {
	global $wpdb;
	$tz    = cic_ev_tz();
	$t     = cic_rev_tables()['events'];
	$stamp = current_time( 'mysql', true );
	$at    = function ( $days, $hour ) use ( $tz ) {
		$d = new DateTime( 'today', $tz );
		$d->modify( "+{$days} days" )->setTime( $hour, 0 );
		return $d->getTimestamp();
	};
	$rows = [
		[ 'e2e-review@e2e', 'Portfolio Review Night', $at( 3, 17 ), 'Art and Design Building, Room 120', 'Bring your portfolio for feedback from alumni and partners.' ],
		[ 'e2e-vreview@e2e', 'Virtual Portfolio Reviews', $at( 6, 18 ), 'https://illinois.zoom.us/j/1', 'Online reviews.' ],
		[ 'e2e-vreview@e2e', 'Virtual Portfolio Reviews', $at( 13, 18 ), 'https://illinois.zoom.us/j/1', 'Online reviews.' ],
	];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	foreach ( $rows as [ $uid, $title, $start, $loc, $desc ] ) {
		$id = cic_rev_id( $uid, $start, $tz );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE id = %s", $id ) ) ) {
			continue;
		}
		if ( false === $wpdb->insert(
			$t,
			[
				'id'       => $id,
				'uid'      => $uid,
				'slug'     => cic_rev_slug( $title, $start, $tz, (array) $wpdb->get_col( "SELECT slug FROM $t" ) ),
				'title'    => $title,
				'loc'      => $loc,
				'descr'    => $desc,
				'url'      => '',
				'start_ts' => $start,
				'end_ts'   => $start + 2 * HOUR_IN_SECONDS,
				'allday'   => 0,
				'status'   => 'active',
				'settings' => '{}',
				'zoom'     => '',
				'created'  => $stamp,
				'updated'  => $stamp,
			]
		) ) {
			return ci_e2e_db_error();
		}
	}
	// phpcs:enable
	cic_ev_site_bust();
	return true;
}

/** The adviser's Outlook calendar: busy tomorrow morning, otherwise free. */
function ci_e2e_outlook_ics() {
	return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:busy1@e2e\r\nSUMMARY:Busy\r\nDTSTART:" . ci_e2e_ics_time( 1, 9 ) . "\r\nDTEND:" . ci_e2e_ics_time( 1, 11 ) . "\r\nX-MICROSOFT-CDO-BUSYSTATUS:BUSY\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
}

/*
 * Home's "Is everything working?" with every check working (the health-ok route): an SMTP mailer (a phpmailer_init hook
 * that changes nothing) and a release the updater has read. Off unless a test turns it on.
 */
if ( get_option( 'ci_e2e_health_ok' ) ) {
	add_action( 'phpmailer_init', '__return_null' );
	add_filter( 'pre_site_transient_ci_gh_release', fn() => [ 'version' => '9.9.9' ] );
}

add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$home = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( '' === $host || $host === $home || 'localhost' === $host || '127.0.0.1' === $host ) {
			return $pre; // the site's own loopback requests (cron, .htaccess check) go through
		}
		$ok = function ( $body, $type ) {
			return [
				'headers'  => [ 'content-type' => $type ],
				'body'     => $body,
				'response' => [
					'code'    => 200,
					'message' => 'OK',
				],
				'cookies'  => [],
				'filename' => null,
			];
		};
		// PostHog: its batch endpoint (us.i.posthog.com, the server events' flush) and its delete endpoint (us.posthog.com,
		// the cic_analytics_erase cron). Each request is kept as ci_e2e_ph_<i>, i from a counter (ci_e2e_ph_next) that
		// clearing leaves alone: its full address, its body, whether it reached PostHog and whether its Authorization header
		// is exactly "Bearer " and the stand-in personal API key (only that yes or no: the header itself is never kept).
		// With ci_e2e_ph_down set, it is kept as failed and the request fails as an unreachable host would. Flushes and
		// erase runs go one at a time in the tests, so no lock
		if ( 'us.i.posthog.com' === $host || 'us.posthog.com' === $host ) {
			$down = (bool) get_option( 'ci_e2e_ph_down' );
			$i    = (int) get_option( 'ci_e2e_ph_next', 0 );
			$sent = array_change_key_case( is_array( $args['headers'] ?? null ) ? $args['headers'] : [] );
			$auth = defined( 'CI_POSTHOG_PERSONAL_KEY' ) && '' !== (string) CI_POSTHOG_PERSONAL_KEY && hash_equals( 'Bearer ' . CI_POSTHOG_PERSONAL_KEY, (string) ( $sent['authorization'] ?? '' ) );
			update_option( 'ci_e2e_ph_next', $i + 1, false );
			add_option(
				'ci_e2e_ph_' . $i,
				[
					'url'  => (string) $url,
					'body' => json_decode( (string) ( $args['body'] ?? '' ), true ),
					'ok'   => ! $down,
					'auth' => $auth,
				],
				'',
				false
			);
			if ( $down ) {
				return new WP_Error( 'ci_e2e_ph_down', 'PostHog is down (test switch).' );
			}
			if ( 'us.posthog.com' === $host ) { // PostHog answers a delete at once and deletes in the background
				return [
					'headers'  => [ 'content-type' => 'application/json' ],
					'body'     => '{"persons_queued_for_deletion":1}',
					'response' => [
						'code'    => 202,
						'message' => 'Accepted',
					],
					'cookies'  => [],
					'filename' => null,
				];
			}
			return $ok( '{"status":1}', 'application/json' );
		}
		if ( 'outlook.e2e.test' === $host ) {
			return $ok( ci_e2e_outlook_ics(), 'text/calendar' );
		}
		// Jobs › Trends' report files (spec 55), from fixtures/trends/: the feed's own files of 2026-12-15. With
		// ci_e2e_trends set to 'down' every read fails as an unreachable host would; with 'missing', Timing and Pay
		// answer 404, as before the feed published them.
		if ( 'raw.githubusercontent.com' === $host && preg_match( '#/reports/(skills-dashboard|timing|pay)\.json$#', $url, $tm ) ) {
			$mode = (string) get_option( 'ci_e2e_trends', '' );
			if ( 'down' === $mode ) {
				return new WP_Error( 'ci_e2e_trends_down', 'GitHub is down (test switch).' );
			}
			if ( 'missing' === $mode && 'skills-dashboard' !== $tm[1] ) {
				return [
					'headers'  => [ 'content-type' => 'text/plain' ],
					'body'     => '404: Not Found',
					'response' => [
						'code'    => 404,
						'message' => 'Not Found',
					],
					'cookies'  => [],
					'filename' => null,
				];
			}
			return $ok( (string) file_get_contents( CI_E2E_FIX . 'trends/' . $tm[1] . '.json' ), 'application/json' );
		}
		if ( 'raw.githubusercontent.com' === $host && preg_match( '#postings\.json#', $url ) ) {
			return $ok( (string) file_get_contents( CI_E2E_FIX . 'postings.json' ), 'application/json' );
		}
		return new WP_Error( 'ci_e2e_offline', 'The test site makes no outside requests (' . $host . ').' );
	},
	1,
	3
);

/** Every stored job deleted (the ci_job records, inc/jobs-store.php), with cic_jobs_import and the board's cached list. */
function ci_e2e_jobs_clear() {
	foreach ( get_posts(
		[
			'post_type'   => 'ci_job',
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		]
	) as $id ) {
		wp_delete_post( $id, true );
	}
	delete_option( 'cic_jobs_import' );
	delete_transient( 'cic_jobs_active' );
}

/**
 * The captured messages, oldest first: all of them, or with $after only those whose index (i) is greater.
 */
function ci_e2e_mail_list( $after = null ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the test mailbox's own options, read in one query
	$rows = (array) $wpdb->get_col( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST( SUBSTRING( option_name, 10 ) AS UNSIGNED ) >= %d ORDER BY CAST( SUBSTRING( option_name, 10 ) AS UNSIGNED )", $wpdb->esc_like( 'ci_e2e_m_' ) . '%', null === $after ? 0 : max( 0, (int) $after + 1 ) ) );
	return array_values( array_filter( array_map( 'maybe_unserialize', $rows ), 'is_array' ) );
}

/** Empty the test mailbox (setup.sh and DELETE /ci-e2e/v1/mail). The counter stays, so a message's index is never reused. */
function ci_e2e_mail_clear() {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'ci_e2e_m_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/** The requests the site sent to PostHog (the server events' flush and the erase cron), oldest first: [ [ 'url' => string, 'body' => decoded JSON, 'ok' => bool, 'auth' => bool ] ]. */
function ci_e2e_ph_list() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the test's own options, read in one query (not the counter or the switch)
	$rows = (array) $wpdb->get_col( "SELECT option_value FROM {$wpdb->options} WHERE option_name REGEXP '^ci_e2e_ph_[0-9]+$' ORDER BY CAST( SUBSTRING( option_name, 11 ) AS UNSIGNED )" );
	return array_values( array_filter( array_map( 'maybe_unserialize', $rows ), 'is_array' ) );
}

/**
 * Forget the captured PostHog requests, the server events still waiting to be sent and the deletions still waiting
 * (with the erase cron's next run), so each test starts from none.
 */
function ci_e2e_ph_clear() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the test's own options, the analytics queue and the pending deletions
	$names = (array) $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name REGEXP '^ci_e2e_ph_[0-9]+$' OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'cic_analytics_q_' ) . '%', $wpdb->esc_like( 'cic_analytics_del_' ) . '%' ) );
	foreach ( $names as $name ) {
		delete_option( $name );
	}
	wp_clear_scheduled_hook( 'cic_analytics_erase' );
}

/* Email is captured, never sent. */
add_filter(
	'pre_wp_mail',
	function ( $null, $atts ) {
		// the calendar invites cic_mail() attaches: run its phpmailer_init hooks on a mailer we only read from
		foreach ( [ 'PHPMailer', 'SMTP', 'Exception' ] as $f ) {
			require_once ABSPATH . WPINC . '/PHPMailer/' . $f . '.php';
		}
		$pm = new PHPMailer\PHPMailer\PHPMailer( true );
		do_action_ref_array( 'phpmailer_init', [ &$pm ] );
		$files = [];
		foreach ( $pm->getAttachments() as $a ) {
			$files[] = [
				'name'    => (string) $a[1],
				'type'    => (string) $a[4],
				'content' => (string) $a[0],
			];
		}
		// each message is an option of its own (ci_e2e_m_<i>), so a new one never rewrites the others; i comes from a counter
		// (ci_e2e_mail_next) that clearing the mailbox leaves alone. Two requests sending at once (two people choosing one
		// Workshop Place) must not take the same i: one at a time
		global $wpdb;
		// without the lock (a 10-second wait ran out), or with an i another request already stored, the email isn't kept:
		// wp_mail says so (false) and the debug log names it, rather than a test waiting for a message that never comes
		if ( '1' !== (string) $wpdb->get_var( "SELECT GET_LOCK( 'ci_e2e_mail', 10 )" ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			error_log( 'ci-e2e: email not captured (no mail lock): ' . (string) $atts['subject'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return false;
		}
		wp_cache_delete( 'ci_e2e_mail_next', 'options' ); // read afresh: another request may have taken one
		wp_cache_delete( 'notoptions', 'options' );
		$i = (int) get_option( 'ci_e2e_mail_next', 0 );
		update_option( 'ci_e2e_mail_next', $i + 1, false );
		$kept = add_option(
			'ci_e2e_m_' . $i,
			[
				'i'           => $i,
				'to'          => is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : (string) $atts['to'],
				'subject'     => (string) $atts['subject'],
				'message'     => (string) $atts['message'],
				'headers'     => array_values( array_filter( (array) ( $atts['headers'] ?? [] ), 'is_string' ) ),
				'attachments' => $files,
				'at'          => time(),
			],
			'',
			false
		);
		$wpdb->get_var( "SELECT RELEASE_LOCK( 'ci_e2e_mail' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $kept ) {
			error_log( 'ci-e2e: email not captured (ci_e2e_m_' . $i . ' already there): ' . (string) $atts['subject'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		return $kept;
	},
	1,
	2
);

/* Coming Soon mode: the test helpers (ci-e2e/v1) answer whatever the mode, so a spec can turn it on and off. */
add_filter( 'cic_soon_rest_rule', fn( $rule, $req ) => 0 === strpos( $req->get_route(), '/ci-e2e/v1/' ) ? 'open' : $rule, 10, 2 );
// A REST request with the header X-CI-No-Nocache gets no WordPress no-cache headers, as on a host that turns them off,
// so spec 56 sees the Cache-Control the site itself sends.
add_filter( 'rest_send_nocache_headers', fn( $send ) => empty( $_SERVER['HTTP_X_CI_NO_NOCACHE'] ) ? $send : false, 99 );

add_action(
	'rest_api_init',
	function () {
		$open = '__return_true'; // the test site isn't reachable from outside the test run (127.0.0.1 only, and see the top of this file)
		// The captured mail, oldest first; ?after=<i> only the messages after the one whose i that is (waitForMail polls so).
		register_rest_route(
			'ci-e2e/v1',
			'/mail',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => $open,
					'callback'            => fn( WP_REST_Request $r ) => new WP_REST_Response( ci_e2e_mail_list( null === $r['after'] ? null : (int) $r['after'] ) ),
				],
				[
					'methods'             => 'DELETE',
					'permission_callback' => $open,
					'callback'            => function () {
						ci_e2e_mail_clear();
						return new WP_REST_Response( [ 'ok' => true ] );
					},
				],
			]
		);
		// What the site sent to PostHog, oldest first; DELETE forgets it (and the events and deletions still queued);
		// POST { down: true } makes PostHog unreachable until POST { down: false }, and POST { personal: true } defines a
		// stand-in personal API key, from the next request on, until POST { personal: false }. Either may come alone.
		register_rest_route(
			'ci-e2e/v1',
			'/posthog',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => $open,
					'callback'            => fn() => new WP_REST_Response( [ 'requests' => ci_e2e_ph_list() ] ),
				],
				[
					'methods'             => 'DELETE',
					'permission_callback' => $open,
					'callback'            => function () {
						ci_e2e_ph_clear();
						return new WP_REST_Response( [ 'ok' => true ] );
					},
				],
				[
					'methods'             => 'POST',
					'permission_callback' => $open,
					'callback'            => function ( WP_REST_Request $r ) {
						foreach ( [
							'down'     => 'ci_e2e_ph_down',
							'personal' => 'ci_e2e_ph_personal',
						] as $param => $name ) {
							if ( null !== $r[ $param ] ) {
								update_option( $name, rest_sanitize_boolean( $r[ $param ] ) ? 1 : 0, false );
							}
						}
						return new WP_REST_Response( [ 'ok' => true ] );
					},
				],
			]
		);
		// The PHP debug log: tests fail on any notice, warning or error from the theme or plugin.
		register_rest_route(
			'ci-e2e/v1',
			'/debug-log',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => $open,
					'callback'            => fn() => new WP_REST_Response( [ 'log' => is_file( WP_CONTENT_DIR . '/debug.log' ) ? (string) file_get_contents( WP_CONTENT_DIR . '/debug.log' ) : '' ] ),
				],
				[
					'methods'             => 'DELETE',
					'permission_callback' => $open,
					'callback'            => function () {
						if ( is_file( WP_CONTENT_DIR . '/debug.log' ) ) {
							unlink( WP_CONTENT_DIR . '/debug.log' );
						}
						return new WP_REST_Response( [ 'ok' => true ] );
					},
				],
			]
		);
		// Look-ups the tests need: the newest post of a type, a user's id.
		register_rest_route(
			'ci-e2e/v1',
			'/latest/(?P<type>[a-z_]+)',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$p = get_posts(
						[
							'post_type'   => $r['type'],
							'post_status' => 'any',
							'numberposts' => 1,
							'orderby'     => 'ID',
							'order'       => 'DESC',
							'fields'      => 'ids',
						]
					);
					return new WP_REST_Response( [ 'id' => (int) ( $p[0] ?? 0 ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/user/(?P<login>[a-z0-9_.-]+)',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u = get_user_by( 'login', $r['login'] );
					return new WP_REST_Response( [ 'id' => $u ? (int) $u->ID : 0 ] );
				},
			]
		);
		// A site page's id by its view name (home, partners, contact…).
		register_rest_route(
			'ci-e2e/v1',
			'/page/(?P<view>[a-z-]+)',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => fn( WP_REST_Request $r ) => new WP_REST_Response( [ 'id' => (int) ( ( (array) get_option( 'ci_pages', [] ) )[ $r['view'] ] ?? 0 ) ] ),
			]
		);
		// Clear the per-connection and per-address rate limits, so test runs can be repeated within the hour.
		register_rest_route(
			'ci-e2e/v1',
			'/limits',
			[
				'methods'             => 'DELETE',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$n = $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cic\\_rl\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cic\\_rl\\_%' OR option_name LIKE '\\_transient\\_cic\\_sc\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cic\\_sc\\_%'" );
					wp_cache_flush();
					return new WP_REST_Response( [ 'cleared' => (int) $n ] );
				},
			]
		);
		// The one-time move of old "Header & footer" wording into the template parts: run it again with this saved wording.
		register_rest_route(
			'ci-e2e/v1',
			'/parts-migrate',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					update_option( CI_TEXT_OPT, array_merge( (array) get_option( CI_TEXT_OPT, [] ), (array) $r->get_json_params() ), true );
					delete_option( 'ci_parts_v' );
					ci_parts_migrate();
					return new WP_REST_Response(
						[
							'v'    => (int) get_option( 'ci_parts_v' ),
							'left' => array_values( array_filter( array_keys( (array) get_option( CI_TEXT_OPT, [] ) ), fn( $k ) => strpos( $k, 'Header & footer|' ) === 0 ) ),
						]
					);
				},
			]
		);
		// The one-time copy migration (inc/copy-migration.php), run now with a map: POST { map, content } puts content on the
		// page "Copy migration test" (made once, then kept), runs ci_copy_migrate_run( map ) over every page and the
		// ci_site_text option, and returns the page's id, link and content and what changed ({ page id: changes }).
		// Without content, the page is left as it is. DELETE removes the page, so specs that count pages don't see it.
		register_rest_route(
			'ci-e2e/v1',
			'/copy-migrate',
			[
				'methods'             => 'POST, DELETE',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$was = get_posts(
						[
							'post_type'   => 'page',
							'title'       => 'Copy migration test',
							'post_status' => 'any',
							'numberposts' => 1,
						]
					);
					if ( 'DELETE' === $r->get_method() ) {
						foreach ( $was as $p ) {
							wp_delete_post( $p->ID, true );
						}
						return new WP_REST_Response( [ 'deleted' => count( $was ) ] );
					}
					$id = $was ? $was[0]->ID : 0;
					if ( null !== $r['content'] ) {
						$page = [
							'post_type'    => 'page',
							'post_title'   => 'Copy migration test',
							'post_status'  => 'publish',
							'post_content' => wp_slash( (string) $r['content'] ),
						];
						if ( $id ) {
							$page['ID'] = $id;
						}
						$had = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
						kses_remove_filters(); // saved as the site's own pages are, so the migration reads it as it would theirs
						$id = $id ? wp_update_post( $page, true ) : wp_insert_post( $page, true );
						if ( $had ) {
							kses_init_filters();
						}
						if ( is_wp_error( $id ) ) {
							return $id;
						}
					}
					$changed = ci_copy_migrate_run( (array) $r['map'] );
					return new WP_REST_Response(
						[
							'id'      => (int) $id,
							'link'    => $id ? get_permalink( $id ) : '',
							'content' => $id ? get_post( $id )->post_content : '',
							'changed' => (object) $changed,
						]
					);
				},
			]
		);
		// The proof of the release's copy migration (phase 6 of the copy revision). POST builds, for every view in ci_pages
		// whose page holds ci/section blocks, "Copy migration proof: <view>": the page with every ci/section block's t
		// holding the old default (the map's fields[k].old) of every map key the section reads (ci_section_reads()),
		// except one hand edit, "Edited by hand for the copy migration proof (<view>)". The edit goes on the first key with
		// a string old default that the converted copy still shows, trying first the keys whose edit hides no old string
		// the spec looks for: those whose old default is under 20 characters, then those whose old default, read as the
		// spec reads it (tags a space, entities decoded, whitespace collapsed), holds none of the strings the request's
		// "avoid" lists (the spec sends its old strings, less the KNOWN ones); then the rest. Within each, section blocks
		// in page order, keys in map order. When the conversion shows none of them, the edit goes on the first one tried.
		// ci/guide-step blocks are left as they are.
		// It also saves "Copy migration proof: <view> (converted)", ci_conv_page()'s content for that copy as if it were the
		// view's page (so its section numbers and the Expo's landing order are the real ones), then runs
		// ci_copy_migrate_run( ci_copy_map() ) and returns every proof page:
		// { pages: [ { view, form: sections|converted, id, link, before, content, changes, edit } ] }, before being the
		// content as saved, before the migration, and edit being '' on a page none of whose sections reads a key with a
		// string old default (nothing to edit there), or on a converted page whose conversion shows none of them.
		// POST { again: true } runs the migration again over the proof pages already there, without building them.
		// DELETE removes the proof pages.
		register_rest_route(
			'ci-e2e/v1',
			'/copy-migrate/proof',
			[
				'methods'             => 'POST, DELETE',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$title = 'Copy migration proof: ';
					$was   = array_filter(
						get_posts(
							[
								'post_type'   => 'page',
								'post_status' => 'any',
								'numberposts' => -1,
							]
						),
						fn( $p ) => 0 === strpos( $p->post_title, $title )
					);
					$found = function () use ( $title ) {
						$out = [];
						foreach ( get_posts(
							[
								'post_type'   => 'page',
								'post_status' => 'any',
								'numberposts' => -1,
								'orderby'     => 'ID',
								'order'       => 'ASC',
							]
						) as $p ) {
							if ( preg_match( '/^' . preg_quote( $title, '/' ) . '([a-z-]+)( \(converted\))?$/', $p->post_title, $m ) ) {
								$out[] = [ $p->ID, $m[1], empty( $m[2] ) ? 'sections' : 'converted' ];
							}
						}
						return $out;
					};
					if ( 'DELETE' === $r->get_method() ) {
						foreach ( $was as $p ) {
							wp_delete_post( $p->ID, true );
						}
						return new WP_REST_Response( [ 'deleted' => count( $was ) ] );
					}
					$map = ci_copy_map();
					if ( ! $r['again'] ) {
						foreach ( $was as $p ) {
							wp_delete_post( $p->ID, true );
						}
						$fields = (array) ( $map['fields'] ?? [] );
						$avoid  = array_values( array_filter( array_map( 'strval', (array) ( $r['avoid'] ?? [] ) ), 'strlen' ) );
						// wording as the spec's norm() reads it: each tag a space, entities decoded, whitespace collapsed
						$read = fn( $x ) => trim( (string) preg_replace( '~\s+~u', ' ', html_entity_decode( (string) preg_replace( '~<[^>]*>~', ' ', (string) $x ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
						$save = function ( $t, $content, $edit ) {
							$had = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
							kses_remove_filters(); // saved as the site's own pages are, so the migration reads it as it would theirs
							$id = wp_insert_post(
								[
									'post_type'    => 'page',
									'post_title'   => $t,
									'post_status'  => 'publish',
									'post_content' => wp_slash( $content ),
									'meta_input'   => [
										'_ci_e2e_proof_edit'   => $edit,
										'_ci_e2e_proof_before' => wp_slash( $content ),
									],
								],
								true
							);
							if ( $had ) {
								kses_init_filters();
							}
							return $id;
						};
						// The page's blocks with the old defaults in every section's t, and the edit on the $at-th key with a
						// string old default (-1: none). $n counts those keys; $olds lists their old defaults.
						$build = function ( array $blocks, $edit, $at, &$n, &$olds = [] ) use ( &$build, $fields ) {
							foreach ( $blocks as $i => $b ) {
								if ( 'ci/section' === ( $b['blockName'] ?? '' ) ) {
									$s = (string) ( $b['attrs']['s'] ?? 'any.text' );
									$t = [];
									foreach ( $fields as $k => $f ) {
										if ( is_array( $f ) && array_key_exists( 'old', $f ) && ci_section_reads( $s, (string) $k ) ) {
											$t[ $k ] = $f['old'];
											if ( is_string( $f['old'] ) ) {
												$olds[] = $f['old'];
												if ( $n++ === $at ) {
													$t[ $k ] = $edit;
												}
											}
										}
									}
									if ( $t ) {
										$blocks[ $i ]['attrs']['t'] = array_merge( (array) ( $b['attrs']['t'] ?? [] ), $t );
									}
								} elseif ( ! empty( $b['innerBlocks'] ) ) {
									$blocks[ $i ]['innerBlocks'] = $build( $b['innerBlocks'], $edit, $at, $n, $olds );
								}
							}
							return $blocks;
						};
						foreach ( (array) get_option( 'ci_pages', [] ) as $view => $pid ) {
							$orig = get_post( (int) $pid );
							if ( ! $orig || ! ci_section_blocks( parse_blocks( (string) $orig->post_content ) ) ) {
								continue;
							}
							$edit = 'Edited by hand for the copy migration proof (' . $view . ')';
							$keys = 0;
							$olds = [];
							$build( parse_blocks( (string) $orig->post_content ), $edit, -1, $keys, $olds );
							// keys whose edit hides no old string the spec checks first: under 20 characters, then holding none of $avoid
							$short = array_keys( array_filter( $olds, fn( $o ) => mb_strlen( $o ) < 20 ) );
							$free  = array_keys( array_filter( $olds, fn( $o ) => mb_strlen( $o ) >= 20 && ! array_filter( $avoid, fn( $a ) => false !== strpos( $read( $o ), $a ) ) ) );
							$order = array_merge( $short, $free, array_diff( array_keys( $olds ), $short, $free ) );
							$as    = clone $orig; // converted as the view's own page
							$pick  = null; // [ sections content, converted content ], the edit on a key the conversion shows
							$tries = [];
							foreach ( $keys ? $order : [ -1 ] as $at ) {
								$n                = 0;
								$as->post_content = serialize_blocks( $build( parse_blocks( (string) $orig->post_content ), $edit, $at, $n ) );
								$tries[]          = [ $as->post_content, (string) ci_conv_page( $as )['content'] ];
								if ( $keys && false !== strpos( end( $tries )[1], $edit ) ) {
									$pick = end( $tries );
									break;
								}
							}
							[ $content, $conv ] = $pick ?? $tries[0];
							foreach ( [ [ $title . $view, $content, $keys ? $edit : '' ], [ $title . $view . ' (converted)', $conv, $pick ? $edit : '' ] ] as [ $t, $c, $e ] ) {
								$id = $save( $t, $c, $e );
								if ( is_wp_error( $id ) ) {
									return $id;
								}
							}
						}
					}
					$changed = ci_copy_migrate_run( $map );
					$out     = [];
					foreach ( $found() as [ $id, $view, $form ] ) {
						$out[] = [
							'view'    => $view,
							'form'    => $form,
							'id'      => (int) $id,
							'link'    => get_permalink( $id ),
							'before'  => (string) get_post_meta( $id, '_ci_e2e_proof_before', true ),
							'content' => (string) get_post( $id )->post_content,
							'changes' => (int) ( $changed[ $id ] ?? 0 ),
							'edit'    => (string) get_post_meta( $id, '_ci_e2e_proof_edit', true ),
						];
					}
					return new WP_REST_Response( [ 'pages' => $out ] );
				},
			]
		);
		// A page converted to blocks (convert.php), without saving it: its content and what was converted or kept.
		register_rest_route(
			'ci-e2e/v1',
			'/convert/(?P<view>[a-z-]+)',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) ( ( (array) get_option( 'ci_pages', [] ) )[ $r['view'] ] ?? 0 );
					return $id ? new WP_REST_Response( ci_conv_page( $id ) + [ 'id' => $id ] ) : new WP_Error( 'ci_e2e', 'No such page.', [ 'status' => 404 ] );
				},
			]
		);
		// Personal data (privacy.php): a throwaway student with a record of every kind, and the exporters, erasers
		// and uninstall run for it. (A person of their own, so erasing them can't disturb the other tests.)
		register_rest_route(
			'ci-e2e/v1',
			'/privacy/setup',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t     = cic_acct_tables();
					$n     = wp_generate_password( 6, false );
					$email = 'priv.' . strtolower( $n ) . '@illinois.edu';
					$uid   = wp_insert_user(
						[
							'user_login'   => 'priv' . strtolower( $n ),
							'user_email'   => $email,
							'user_pass'    => wp_generate_password(),
							'display_name' => 'Pat Privacy',
							'role'         => 'unverified' === $r['kind'] ? 'ci_pending' : 'ci_student',
						]
					);
					if ( 'unverified' === $r['kind'] ) {
						// someone signed up with this address and never confirmed it; the address's owner sent an inquiry as a guest
						update_user_meta( $uid, 'cic_ext', 1 );
						update_user_meta( $uid, 'cic_status', 'unverified' );
						$guest = wp_insert_post(
							[
								'post_type'    => 'ci_inquiry',
								'post_status'  => 'private',
								'post_title'   => 'Recruiting: The real owner',
								'post_content' => "Interest: Recruiting\nName: Real Owner\nEmail: {$email}\n\nFrom the real owner",
							]
						);
						update_post_meta( $guest, 'ci_email', $email );
						return new WP_REST_Response(
							[
								'email' => $email,
								'uid'   => (int) $uid,
								'guest' => (int) $guest,
							]
						);
					}
					update_user_meta(
						$uid,
						'cic_profile',
						[
							'about' => 'Industrial design student',
							'phone' => '217-555-0100',
						]
					);
					update_user_meta( $uid, 'cic_major', 'Industrial Design' );
					update_user_meta( $uid, 'cic_status', 'active' );
					update_user_meta( $uid, 'cic_saved', [ 'job-abc' ] );
					if ( function_exists( 'cic_ci_options' ) && cic_ci_options()['pathways'] ) { // a Career Interest, and one that no longer exists
						update_user_meta(
							$uid,
							'cic_career_interests',
							[
								'pathways'   => [ (int) cic_ci_options()['pathways'][0]['id'], 999999 ],
								'industries' => [],
							]
						);
						update_user_meta( $uid, 'cic_ci_asked', time() );
					}
					update_user_meta( $uid, 'cic_2fa_secret', 'SECRET-2FA-XYZ' );
					update_user_meta( $uid, 'cic_agreed_at', time() );
					$dir = cic_private_dir() . '/' . (int) $uid;
					wp_mkdir_p( $dir );
					file_put_contents( $dir . '/resume-e2e.pdf', '%PDF-1.4 e2e' );
					update_user_meta(
						$uid,
						'cic_files',
						[
							'resume' => [
								'file' => 'resume-e2e.pdf',
								'name' => 'Pat-Resume.pdf',
								'size' => 12,
								'at'   => time(),
							],
						]
					);
					$now = current_time( 'mysql' );
					if ( false === $wpdb->insert(
						$t['signups'],
						[
							'event_key'   => md5( 'e2e-' . $n ),
							'event_ts'    => time() + DAY_IN_SECONDS,
							'event_title' => 'Portfolio Review Night',
							'event_when'  => 'Soon',
							'event_loc'   => 'Room 302',
							'user_id'     => $uid,
							'status'      => 'confirmed',
							'created'     => $now,
							'updated'     => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					if ( false === $wpdb->insert(
						$t['consent'],
						[
							'user_id' => $uid,
							'items'   => 'resume,portfolio',
							'version' => '1',
							'at'      => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					if ( false === $wpdb->insert(
						$t['mailq'],
						[
							'to_addr' => $email,
							'subject' => 'Your request',
							'body'    => 'Hi Pat',
							'args'    => '{}',
							'created' => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					if ( false === $wpdb->insert(
						$t['log'],
						[
							'at'         => $now,
							'actor_id'   => $uid,
							'subject_id' => $uid,
							'action'     => 'file_uploaded',
							'detail'     => 'Resume: Pat-Resume.pdf',
						]
					) ) {
						return ci_e2e_db_error();
					}
					$adv = wp_insert_post(
						[
							'post_type'   => 'ci_adv_request',
							'post_status' => 'private',
							'post_title'  => 'Pat Privacy · e2e',
						]
					);
					foreach ( [
						'ci_name'   => 'Pat Privacy',
						'ci_email'  => $email,
						'ci_topic'  => 'Resume',
						'ci_notes'  => 'Please look at my resume',
						'ci_start'  => time() + DAY_IN_SECONDS,
						'ci_status' => 'pending',
					] as $k => $v ) {
						update_post_meta( $adv, $k, $v );
					}
					$inq = wp_insert_post(
						[
							'post_type'    => 'ci_inquiry',
							'post_status'  => 'private',
							'post_title'   => 'Recruiting: Pat Privacy',
							'post_content' => "Interest: Recruiting\nName: Pat Privacy\nEmail: {$email}\n\nHello there",
						]
					);
					update_post_meta( $inq, 'ci_email', $email );
					$old = wp_insert_post(
						[
							'post_type'    => 'ci_inquiry',
							'post_status'  => 'private',
							'post_title'   => 'Old: Pat Privacy',
							'post_content' => "Email: {$email}\n\nAn older message, in the Trash",
						]
					);
					update_post_meta( $old, 'ci_email', $email );
					wp_trash_post( $old );
					return new WP_REST_Response(
						[
							'email' => $email,
							'uid'   => (int) $uid,
							'adv'   => (int) $adv,
							'inq'   => (int) $inq,
							'old'   => (int) $old,
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/privacy/run',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$email = sanitize_email( (string) $r['email'] );
					$out   = [];
					if ( 'export' === $r['what'] ) {
						foreach ( apply_filters( 'wp_privacy_personal_data_exporters', [] ) as $id => $x ) {
							if ( 0 === strpos( $id, 'cic-' ) || 0 === strpos( $id, 'rev_' ) ) {
								$out[ $id ] = call_user_func( $x['callback'], $email, 1 )['data'];
							}
						}
					} elseif ( 'erase' === $r['what'] ) {
						foreach ( apply_filters( 'wp_privacy_personal_data_erasers', [] ) as $id => $x ) {
							if ( 0 === strpos( $id, 'cic-' ) || 0 === strpos( $id, 'rev_' ) ) {
								$out[ $id ] = call_user_func( $x['callback'], $email, 1 );
							}
						}
					} elseif ( 'aid' === $r['what'] ) {
						// the account's Analytics ID, made if it has none (as the account page would)
						$u   = get_user_by( 'email', $email );
						$out = [ 'aid' => $u ? cic_analytics_id( (int) $u->ID ) : '' ];
					} elseif ( 'queue' === $r['what'] ) {
						// a server event waiting to be sent for the account (job_saved, which carries nothing more)
						$u   = get_user_by( 'email', $email );
						$out = [ 'queued' => $u ? cic_analytics_capture( 'job_saved', (int) $u->ID ) : false ];
					} elseif ( 'due' === $r['what'] ) {
						// every pending PostHog deletion due now, anyone's: a second pass waits a day and a failed send its wait
						global $wpdb;
						$n = 0;
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the pending deletions
						foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'cic_analytics_del_' ) . '%' ) ) as $name ) {
							$d = get_option( $name );
							if ( is_array( $d ) && 0 !== ( $d['next'] ?? null ) ) {
								$d['next'] = 0;
								$n        += (int) update_option( $name, $d, false );
							}
						}
						$out = [ 'due' => $n ];
					} elseif ( 'delete' === $r['what'] ) {
						require_once ABSPATH . 'wp-admin/includes/user.php';
						$u   = get_user_by( 'email', $email );
						$out = [ 'deleted' => $u ? wp_delete_user( $u->ID ) : false ];
					} elseif ( 'state' === $r['what'] ) {
						global $wpdb;
						$t   = cic_acct_tables();
						$u   = get_user_by( 'email', $email );
						$uid = $u ? $u->ID : 0;
						$q   = fn( $type ) => count(
							get_posts(
								[
									'post_type'      => $type,
									'post_status'    => array_keys( get_post_stati() ),
									'posts_per_page' => -1,
									'fields'         => 'ids',
									'meta_query'     => [
										[
											'key'   => 'ci_email',
											'value' => $email,
										],
									],
								]
							)
						);
						$out = [
							'user'        => (bool) $u,
							'meta'        => $uid ? array_values( array_filter( array_keys( get_user_meta( $uid ) ), fn( $k ) => 0 === strpos( $k, 'cic_' ) ) ) : [],
							'file'        => $uid && is_dir( cic_private_dir() . '/' . $uid ),
							'signups'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['signups']} WHERE user_id = %d", $uid ) ),
							'consent'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['consent']} WHERE user_id = %d", $uid ) ),
							'mailq'       => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['mailq']} WHERE to_addr = %s", $email ) ),
							'logDetail'   => (string) $wpdb->get_var( $wpdb->prepare( "SELECT GROUP_CONCAT(detail) FROM {$t['log']} WHERE subject_id = %d AND subject_id > 0", $uid ) ),
							'revAnswers'  => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . cic_rev_tables()['answers'] . ' WHERE session_id IN ( SELECT id FROM ' . cic_rev_tables()['sessions'] . ' WHERE student_id = %d )', $uid ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
							'revSessions' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . cic_rev_tables()['sessions'] . ' WHERE student_id = %d', $uid ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
							'advising'    => $q( 'ci_adv_request' ),
							'inquiries'   => $q( 'ci_inquiry' ),
							'aid'         => $uid ? (string) get_user_meta( $uid, 'cic_analytics_id', true ) : '',
							// every deletion waiting to be sent to PostHog, anyone's
							'phPending'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'cic_analytics_del_' ) . '%' ) ),
							'logActions'  => $uid ? array_map( 'strval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT action FROM {$t['log']} WHERE subject_id = %d AND " . cic_log_acct_sql() . ' ORDER BY id', $uid ) ) ) : [], // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table and action list
						];
					} elseif ( 'uninstall-dry' === $r['what'] ) {
						$out = cic_uninstall_wipe( true );
					} elseif ( 'uninstall-off' === $r['what'] ) {
						// what deleting the plugin does while "Also delete all of its data" is off: nothing
						update_option( 'cic_uninstall_wipe', 0 );
						if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
							define( 'WP_UNINSTALL_PLUGIN', 'careers-industry-core/careers-industry-core.php' );
						}
						include WP_PLUGIN_DIR . '/careers-industry-core/uninstall.php';
						global $wpdb;
						$out = [ 'tables' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'cic_' ) . '%' ) ) ];
					}
					return new WP_REST_Response( $out );
				},
			]
		);
		// The id of an upcoming Review Event (the privacy tests sign a Reviewer up to it); the test ones are made if missing.
		register_rest_route(
			'ci-e2e/v1',
			'/rev-event',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$t    = cic_rev_tables()['events'];
					$find = fn() => (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE status = 'active' AND start_ts > %d AND uid NOT LIKE 'expo-%%' ORDER BY start_ts LIMIT 1", time() + 2 * DAY_IN_SECONDS ) ); // never the Expo's own (spec 26 makes one) // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$id   = $find();
					if ( '' === $id ) {
						$made = ci_e2e_seed_rev_events();
						if ( is_wp_error( $made ) ) {
							return $made;
						}
						$id = $find();
					}
					return new WP_REST_Response( [ 'id' => $id ] );
				},
			]
		);
		// Make an Event, or with id change one (only the keys sent), through the Details box's own save (cic_event_apply).
		// Body: title, date, from, to, end_date, allday, type, aud, status (publish), loc, desc, signup, cap, booking, content
		// (and link, link_label; password, the post password; photo: true gives it an Event photo). Returns id, key, url, slug, thumb (its photo's
		// attachment, 0 for none), and error ('' or what the save refused).
		// Home's health checks all working (on: true) or as the site has them (on: false); see ci_e2e_health_ok above.
		register_rest_route(
			'ci-e2e/v1',
			'/health-ok',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					if ( $r['on'] ) {
						update_option( 'ci_e2e_health_ok', 1, false );
					} else {
						delete_option( 'ci_e2e_health_ok' );
					}
					return [ 'on' => (bool) $r['on'] ];
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/event',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$body   = (array) $r->get_json_params() + (array) $r->get_body_params();
					$facts  = [ 'date', 'end_date', 'from', 'to', 'allday', 'loc', 'desc', 'type', 'aud', 'signup', 'cap', 'booking', 'link', 'link_label' ];
					$id     = (int) ( $body['id'] ?? 0 );
					$fields = [];
					kses_remove_filters(); // as an Administrator saves it (unfiltered_html): a hostile title is kept, for the tests that show it as text
					foreach ( [
						'title'   => 'post_title',
						'content' => 'post_content',
						'status'  => 'post_status',
						'date_gmt' => 'post_date_gmt', // with status future: a scheduled Event
						'password' => 'post_password', // a password-protected Event ('' takes it off)
					] as $k => $col ) {
						if ( array_key_exists( $k, $body ) ) {
							$fields[ $col ] = (string) $body[ $k ];
						}
					}
					if ( $id ) {
						if ( 'ci_event' !== get_post_type( $id ) ) {
							return new WP_Error( 'ci_e2e', 'No such Event.', [ 'status' => 404 ] );
						}
						$f   = cic_event_facts( $id );
						$cur = cic_event_form_values( $f, cic_ev_tz() ) + [
							'allday'     => $f['allday'] ? '1' : '',
							'loc'        => $f['loc'],
							'desc'       => $f['desc'],
							'type'       => $f['type'],
							'aud'        => $f['aud'],
							'signup'     => $f['signup'] ? '1' : '0',
							'cap'        => (string) $f['cap'],
							'booking'    => $f['booking'] ? '1' : '',
							'link'       => $f['link'],
							'link_label' => $f['link'] ? $f['link_label'] : '',
						];
						if ( $fields ) {
							wp_update_post( [ 'ID' => $id ] + $fields );
						}
					} else {
						$cur = [ 'signup' => '1' ]; // a new Event takes sign-ups
						$id  = (int) wp_insert_post(
							$fields + [
								'post_type'   => 'ci_event',
								'post_status' => 'publish',
								'post_title'  => 'Event',
							]
						);
						if ( ! $id ) {
							return new WP_Error( 'ci_e2e', 'The Event could not be made.', [ 'status' => 500 ] );
						}
					}
					foreach ( $facts as $k ) {
						if ( array_key_exists( $k, $body ) ) {
							$cur[ $k ] = is_bool( $body[ $k ] ) ? ( $body[ $k ] ? '1' : '0' ) : (string) $body[ $k ];
						}
					}
					$res = cic_event_apply( $id, $cur );
					if ( ! empty( $body['photo'] ) ) { // an Event photo from the Media Library, uploaded to (attached to) this Event
						$up   = wp_upload_dir();
						$file = trailingslashit( $up['path'] ) . 'ci-e2e-event-' . $id . '-' . wp_generate_password( 6, false, false ) . '.png';
						copy( CI_E2E_FIX . 'logo.png', $file );
						$att = wp_insert_attachment(
							[
								'post_title'     => 'Event photo',
								'post_mime_type' => 'image/png',
								'post_status'    => 'inherit',
							],
							$file,
							$id
						);
						set_post_thumbnail( $id, $att );
					}
					$post = get_post( $id );
					return new WP_REST_Response(
						[
							'id'    => $id,
							'key'   => (string) get_post_meta( $id, 'cic_ev_key', true ),
							'url'   => cic_event_url( $post ),
							'slug'  => (string) $post->post_name,
							'thumb' => (int) get_post_thumbnail_id( $id ),
							'error' => is_wp_error( $res ) ? $res->get_error_message() : '',
						]
					);
				},
			]
		);
		// Duplicate an Event as its Duplicate button does (cic_event_duplicate), as the Administrator: POST { id } -> { id,
		// key } of the copy, or { error }.
		register_rest_route(
			'ci-e2e/v1',
			'/event-duplicate',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$body = (array) $r->get_json_params() + (array) $r->get_body_params();
					$was  = get_current_user_id();
					wp_set_current_user( get_user_by( 'login', 'admin' )->ID );
					$copy = cic_event_duplicate( (int) ( $body['id'] ?? 0 ) );
					wp_set_current_user( $was );
					return new WP_REST_Response(
						is_wp_error( $copy ) ? [ 'error' => $copy->get_error_message() ] : [
							'id'  => $copy,
							'key' => (string) get_post_meta( $copy, 'cic_ev_key', true ),
						]
					);
				},
			]
		);
		// Whether a post (an Event photo's attachment, say) still exists: GET ?id= -> { exists, type }.
		register_rest_route(
			'ci-e2e/v1',
			'/post-exists',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => fn( WP_REST_Request $r ) => new WP_REST_Response(
					[
						'exists' => (bool) get_post( (int) $r['id'] ),
						'type'   => (string) get_post_type( (int) $r['id'] ),
					]
				),
			]
		);
		// An Event's Review Event: ?id=<Event ID>. Returns key (the Event's), row (id, uid, slug, status, start_ts, end_ts,
		// new_start, new_end, allday, title, loc, url; null when it has none), counts (cic_event_rev_counts(), null without a
		// row), reviewers ([ { id, slots } ]), sessions ([ { id, slot_ts, seq, status } ]), live (cic_event_rev_live(), B7)
		// and dates (whether the Reviews page's dates, cic_rev_for_site(), hold it).
		register_rest_route(
			'ci-e2e/v1',
			'/event-rev',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$id   = (int) $r['id'];
					$row  = cic_event_rev( $id );
					$t    = cic_rev_tables();
					$rid  = $row ? (string) $row['id'] : '';
					$revs = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, slots FROM {$t['reviewers']} WHERE event_id = %s ORDER BY id", $rid ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$sess = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, slot_ts, seq, status FROM {$t['sessions']} WHERE event_id = %s ORDER BY id", $rid ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					return new WP_REST_Response(
						[
							'key'       => cic_event_key( $id ),
							'row'       => $row ? array_intersect_key( $row, array_flip( [ 'id', 'uid', 'slug', 'status', 'start_ts', 'end_ts', 'new_start', 'new_end', 'allday', 'title', 'loc', 'url' ] ) ) : null,
							'counts'    => $row ? cic_event_rev_counts( $rid ) : null,
							'reviewers' => array_map(
								fn( $x ) => [
									'id'    => (int) $x['id'],
									'slots' => array_map( 'intval', (array) json_decode( (string) $x['slots'], true ) ),
								],
								$revs
							),
							'sessions'  => array_map( fn( $x ) => array_map( 'intval', array_intersect_key( $x, array_flip( [ 'id', 'slot_ts', 'seq' ] ) ) ) + [ 'status' => (string) $x['status'] ], $sess ),
							'live'      => $row ? cic_event_rev_live( $row ) : null,
							// on the Reviews page's dates: as its Event's entry, linking to the Event's page (B10)
							'dates'     => $row && in_array( cic_event_url( $id ), array_column( cic_events_for_site(), 'rev' ), true ),
						]
					);
				},
			]
		);
		// An Event's Review Event with someone on it, written straight into the tables: POST { id (the Event), login (the
		// student) } adds an approved Reviewer (a new example.com address) offering the first three Slots, and a booked
		// Review Session for the student at the second. Returns { rid, sid, slots, link (the Reviewer's own link), survey (the
		// student's survey link for that session) }.
		register_rest_route(
			'ci-e2e/v1',
			'/event-rev-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$body = (array) $r->get_json_params() + (array) $r->get_body_params();
					$row  = cic_event_rev( (int) ( $body['id'] ?? 0 ) );
					$stu  = get_user_by( 'login', (string) ( $body['login'] ?? 'student' ) );
					if ( ! $row || ! $stu ) {
						return new WP_Error( 'ci_e2e', 'No such Review Event or student.', [ 'status' => 404 ] );
					}
					$t     = cic_rev_tables();
					$now   = current_time( 'mysql', true );
					$grid  = cic_rev_slots( (int) $row['start_ts'], (int) $row['end_ts'], ! empty( $row['allday'] ), (int) $row['settings']['len'], (int) $row['settings']['gap'], cic_ev_tz() );
					$slots = array_slice( $grid, 0, 3 );
					// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the plugin's own tables
					if ( false === $wpdb->insert(
						$t['reviewers'],
						[
							'event_id' => $row['id'],
							'name'     => 'Rory Reviewer',
							'email'    => 'rory.' . wp_generate_password( 8, false ) . '@example.com',
							'bio'      => '',
							'areas'    => wp_json_encode( [ 'Motion' ] ),
							'slots'    => wp_json_encode( $slots ),
							'status'   => 'approved',
							'token'    => bin2hex( random_bytes( 32 ) ),
							'created'  => $now,
							'updated'  => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					$rid = (int) $wpdb->insert_id;
					if ( false === $wpdb->insert(
						$t['sessions'],
						[
							'event_id'    => $row['id'],
							'reviewer_id' => $rid,
							'student_id'  => (int) $stu->ID,
							'slot_ts'     => $slots[1],
							'status'      => 'booked',
							'areas'       => wp_json_encode( [ 'Motion' ] ),
							'note'        => 'Packaging case study',
							'url'         => 'https://example.com/portfolio',
							'created'     => $now,
							'updated'     => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					// phpcs:enable
					$sid = (int) $wpdb->insert_id;
					return new WP_REST_Response(
						[
							'rid'    => $rid,
							'sid'    => $sid,
							'slots'  => $slots,
							'link'   => cic_rev_manage_link( cic_rev_reviewer( $rid ), $row ), // the Reviewer's own link, as their emails carry it
							'survey' => cic_rev_survey_link( $sid, 'student' ), // the student's survey link for that session
						]
					);
				},
			]
		);
		// Hold an Event's Review Event's lock (rev_book_<id>), as a booking in progress does, so a save that moves the Event
		// cannot move its Review Event: POST { id (the Event), seconds } takes it, keeps it that long and answers when it
		// lets go; GET ?id= says whether someone holds it now.
		register_rest_route(
			'ci-e2e/v1',
			'/event-rev-hold',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$body = (array) $r->get_json_params() + (array) $r->get_body_params() + (array) $r->get_query_params();
					$row  = cic_event_rev( (int) ( $body['id'] ?? 0 ) );
					if ( ! $row ) {
						return new WP_Error( 'ci_e2e', 'No such Review Event.', [ 'status' => 404 ] );
					}
					$lock = 'rev_book_' . $row['id'];
					if ( 'GET' === $r->get_method() ) {
						return new WP_REST_Response( [ 'held' => null !== $wpdb->get_var( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s)', cic_lock_name( $lock ) ) ) ] );
					}
					if ( ! cic_lock( $lock, 1 ) ) {
						return new WP_REST_Response( [ 'held' => false ] );
					}
					sleep( max( 1, min( 60, (int) ( $body['seconds'] ?? 5 ) ) ) );
					cic_unlock( $lock );
					return new WP_REST_Response( [ 'held' => true ] );
				},
			]
		);
		// Leave an Event's Review Event as a save that stopped between marking and moving it would: POST { id (the Event) }
		// puts the row, its Reviewers' Slots and its sessions a day earlier than the Event, and marks it moved to the Event's
		// time (status moved, new_start, new_end), as cic_event_rev_follow() does just before it asks for event_moved. With
		// same: true only the mark is left, on a row that already has the Event's times (the time put back by hand since).
		register_rest_route(
			'ci-e2e/v1',
			'/event-rev-stuck',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$body = (array) $r->get_json_params() + (array) $r->get_body_params();
					$row  = cic_event_rev( (int) ( $body['id'] ?? 0 ) );
					if ( ! $row ) {
						return new WP_Error( 'ci_e2e', 'No such Review Event.', [ 'status' => 404 ] );
					}
					$t = cic_rev_tables();
					// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
					if ( ! empty( $body['same'] ) ) {
						$wpdb->update(
							$t['events'],
							[
								'status'    => 'moved',
								'new_start' => (int) $row['start_ts'],
								'new_end'   => (int) $row['end_ts'],
							],
							[ 'id' => $row['id'] ]
						);
						cic_ev_site_bust();
						return new WP_REST_Response( cic_event_rev( (int) $body['id'] ) );
					}
					$wpdb->update(
						$t['events'],
						[
							'start_ts'  => (int) $row['start_ts'] - DAY_IN_SECONDS,
							'end_ts'    => (int) $row['end_ts'] - DAY_IN_SECONDS,
							'status'    => 'moved',
							'new_start' => (int) $row['start_ts'],
							'new_end'   => (int) $row['end_ts'],
						],
						[ 'id' => $row['id'] ]
					);
					foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, slots FROM {$t['reviewers']} WHERE event_id = %s", $row['id'] ), ARRAY_A ) as $x ) {
						$slots = array_map( fn( $s ) => (int) $s - DAY_IN_SECONDS, (array) json_decode( (string) $x['slots'], true ) );
						$wpdb->update( $t['reviewers'], [ 'slots' => wp_json_encode( $slots ) ], [ 'id' => (int) $x['id'] ] );
					}
					$wpdb->query( $wpdb->prepare( "UPDATE {$t['sessions']} SET slot_ts = slot_ts - %d WHERE event_id = %s", DAY_IN_SECONDS, $row['id'] ) );
					// phpcs:enable
					cic_ev_site_bust();
					return new WP_REST_Response( cic_event_rev( (int) $body['id'] ) );
				},
			]
		);
		// A nonce for ?action=, for the person whose REST nonce (X-WP-Nonce) the request carries: for a test that forges a
		// staff form the screen does not show, with a nonce that is otherwise valid.
		register_rest_route(
			'ci-e2e/v1',
			'/nonce',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => fn( WP_REST_Request $r ) => new WP_REST_Response( [ 'nonce' => wp_create_nonce( sanitize_key( (string) $r['action'] ) ) ] ),
			]
		);
		// Publish a scheduled Event now, as WP-Cron does when its time comes.
		register_rest_route(
			'ci-e2e/v1',
			'/event-publish/(?P<id>\d+)',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( 'ci_event' !== get_post_type( $id ) ) {
						return new WP_Error( 'ci_e2e', 'No such Event.', [ 'status' => 404 ] );
					}
					wp_publish_post( $id );
					return new WP_REST_Response( [ 'status' => get_post_status( $id ) ] );
				},
			]
		);
		// Cancel an Event as the confirmation screen does (cic_event_cancel): POST { id } -> { mailed }, or { error }. With
		// { ago: <seconds> } the cancel, and the Event's last change, are then put that long in the past, as if it was
		// cancelled then (so a later Restore is a later change by more than the same second).
		register_rest_route(
			'ci-e2e/v1',
			'/event-cancel',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$body = (array) $r->get_json_params() + (array) $r->get_body_params();
					$id   = (int) ( $body['id'] ?? 0 );
					$res  = cic_event_cancel( $id );
					$ago  = (int) ( $body['ago'] ?? 0 );
					if ( ! is_wp_error( $res ) && $ago > 0 ) {
						$then = time() - $ago;
						update_post_meta( $id, 'cic_ev_cancelled', $then );
						update_post_meta( $id, '_cic_ev_touched', $then );
						$wpdb->update( $wpdb->posts, [ 'post_modified_gmt' => gmdate( 'Y-m-d H:i:s', $then ), 'post_modified' => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $then ) ) ], [ 'ID' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						clean_post_cache( $id );
						cic_ev_site_bust();
					}
					return new WP_REST_Response( is_wp_error( $res ) ? [ 'error' => $res->get_error_message() ] : [ 'mailed' => $res ] );
				},
			]
		);
		// Restore a Cancelled Event as its Restore button does (cic_event_restore): POST { id } -> { ok }, or { error }.
		register_rest_route(
			'ci-e2e/v1',
			'/event-restore',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$body = (array) $r->get_json_params() + (array) $r->get_body_params();
					$res  = cic_event_restore( (int) ( $body['id'] ?? 0 ) );
					return new WP_REST_Response( is_wp_error( $res ) ? [ 'error' => $res->get_error_message() ] : [ 'ok' => true ] );
				},
			]
		);
		// Hold the sign-up lock of an Event's start, as a sign-up in progress does, so a save that moves the start cannot
		// move its sign-ups: POST { id, seconds } takes it, keeps it that long and answers when it lets go; GET ?id= says
		// whether someone holds it now (so a test can wait until it is held).
		register_rest_route(
			'ci-e2e/v1',
			'/event-hold',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$body = (array) $r->get_json_params() + (array) $r->get_body_params() + (array) $r->get_query_params();
					$id   = (int) ( $body['id'] ?? 0 );
					if ( 'ci_event' !== get_post_type( $id ) ) {
						return new WP_Error( 'ci_e2e', 'No such Event.', [ 'status' => 404 ] );
					}
					$lock = 'signup_' . md5( cic_event_key( $id ) . '|' . cic_event_facts( $id )['start'] );
					if ( 'GET' === $r->get_method() ) {
						return new WP_REST_Response( [ 'held' => null !== $wpdb->get_var( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s)', cic_lock_name( $lock ) ) ) ] );
					}
					if ( ! cic_lock( $lock, 1 ) ) {
						return new WP_REST_Response( [ 'held' => false ] );
					}
					sleep( max( 1, min( 60, (int) ( $body['seconds'] ?? 5 ) ) ) );
					cic_unlock( $lock );
					return new WP_REST_Response( [ 'held' => true ] );
				},
			]
		);
		// An Event's sign-up rows, and whether it is Cancelled: GET ?id= -> { cancelled, mailed, start, series, rows: [ { user_id,
		// status } ], all: [ { user_id, status, ts, reminded } ] } (for an Event deleted since: the rows still under its key,
		// and gone: true).
		// POST { id, rows: [ { login | user_id, status, ts } ] } writes rows straight into the table at the Event's start (or
		// at ts, a start it no longer has), as if those people had signed up (no email; a user_id of no account stands for
		// an account deleted since). With test: true instead of id, the rows are the test event's, each at its ts.
		register_rest_route(
			'ci-e2e/v1',
			'/event-signups',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t    = cic_acct_tables()['signups'];
					$body = (array) $r->get_json_params() + (array) $r->get_body_params() + (array) $r->get_query_params();
					$test = ! empty( $body['test'] );
					$id   = $test ? 0 : (int) ( $body['id'] ?? 0 );
					$gone = ! $test && ! get_post( $id );
					if ( ! $test && ( $id <= 0 || ( ! $gone && 'ci_event' !== get_post_type( $id ) ) || ( $gone && 'POST' === $r->get_method() ) ) ) {
						return new WP_Error( 'ci_e2e', 'No such Event.', [ 'status' => 404 ] );
					}
					$key = $test ? cic_test_event_key() : cic_event_key( $id );
					$f   = $test ? [ 'start' => 0, 'end' => HOUR_IN_SECONDS, 'loc' => 'Art & Design Building' ] : cic_event_facts( $id );
					if ( 'POST' === $r->get_method() ) {
						$now   = current_time( 'mysql', true );
						$title = $test ? CIC_TEST_EVENT_TITLE : get_the_title( $id );
						foreach ( (array) ( $body['rows'] ?? [] ) as $row ) {
							$u   = isset( $row['login'] ) ? get_user_by( 'login', (string) $row['login'] ) : null;
							$uid = $u ? (int) $u->ID : (int) ( $row['user_id'] ?? 0 );
							$ts  = (int) ( $row['ts'] ?? $f['start'] );
							if ( false === $wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
								$t,
								[
									'event_key'   => $key,
									'event_ts'    => $ts,
									'event_title' => $title,
									'event_when'  => cic_event_signup_copy( $title, [ 'start' => $ts, 'end' => $ts + $f['end'] - $f['start'] ] + $f, time(), cic_ev_tz() )['when'],
									'event_loc'   => $f['loc'],
									'user_id'     => $uid,
									'status'      => (string) ( $row['status'] ?? 'confirmed' ),
									'reminded'    => 0,
									'created'     => $now,
									'updated'     => $now,
								]
							) ) {
								return ci_e2e_db_error();
							}
						}
					}
					wp_cache_delete( $id, 'post_meta' );
					$all = (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, status, event_ts, reminded FROM $t WHERE event_key = %s ORDER BY id", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					return new WP_REST_Response(
						[
							'gone'      => $gone,
							'cancelled' => ! $test && metadata_exists( 'post', $id, 'cic_ev_cancelled' ),
							'mailed'    => ! $test && metadata_exists( 'post', $id, 'cic_ev_cancel_mailed' ) ? (int) get_post_meta( $id, 'cic_ev_cancel_mailed', true ) : null,
							'start'     => $test ? 0 : (int) cic_event_facts( $id )['start'],
							'series'    => $test ? '' : (string) get_post_meta( $id, 'cic_ev_series', true ), // its Series ID ('' for none)
							'rows'      => array_map(
								fn( $x ) => [
									'user_id' => (int) $x->user_id,
									'status'  => (string) $x->status,
								],
								$all
							),
							'all'       => array_map(
								fn( $x ) => [
									'user_id'  => (int) $x->user_id,
									'status'   => (string) $x->status,
									'ts'       => (int) $x->event_ts,
									'reminded' => (int) $x->reminded,
								],
								$all
							),
						]
					);
				},
			]
		);
		// Run the day-before reminder of sign-ups now (cic_signup_queue_reminders), with the Accounts "Event reminders"
		// setting it checks turned on (or off with on: false) for the run and put back as it was after:
		// POST { on } -> { was }.
		register_rest_route(
			'ci-e2e/v1',
			'/signup-reminders',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$body = (array) $r->get_json_params() + (array) $r->get_body_params();
					$had  = get_option( 'cic_acct', null );
					$was  = ! empty( cic_acct_opts()['reminders'] );
					update_option( 'cic_acct', [ 'reminders' => array_key_exists( 'on', $body ) && ! $body['on'] ? 0 : 1 ] + (array) $had );
					try {
						cic_signup_queue_reminders();
					} finally {
						if ( null === $had ) {
							delete_option( 'cic_acct' );
						} else {
							update_option( 'cic_acct', $had );
						}
					}
					return new WP_REST_Response( [ 'was' => $was ] );
				},
			]
		);
		// The cached list of Events (cic_events_for_site()): GET -> { rows } (built if it is not cached), POST { rows } puts
		// rows back in the cache as they were, as a page view that began before a save would.
		register_rest_route(
			'ci-e2e/v1',
			'/events-cache',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					if ( 'POST' === $r->get_method() ) {
						$body = (array) $r->get_json_params();
						set_transient( 'cic_ev_site', array_values( (array) ( $body['rows'] ?? [] ) ), 10 * MINUTE_IN_SECONDS );
					}
					cic_events_for_site();
					return new WP_REST_Response( [ 'rows' => array_values( (array) get_transient( 'cic_ev_site' ) ) ] );
				},
			]
		);
		// Make the test Review Events (ci_e2e_seed_rev_events) if they are not there.
		register_rest_route(
			'ci-e2e/v1',
			'/rev-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					delete_option( 'cic_rev_survey' ); // the Session Survey questions go back to the starting ones (spec 22 changes them)
					$made = ci_e2e_seed_rev_events();
					if ( is_wp_error( $made ) ) {
						return $made;
					}
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// The id of a Reviewer's sign-up (by email), and approve one the way staff will (Task 9's screen uses the same function).
		register_rest_route(
			'ci-e2e/v1',
			'/rev-reviewer',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t = cic_rev_tables()['reviewers'];
					return new WP_REST_Response( [ 'id' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE event_id = %s AND email = %s", (string) $r['event'], strtolower( (string) $r['email'] ) ) ) ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/rev-approve/(?P<rid>\d+)',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					return new WP_REST_Response( [ 'ok' => true === cic_rev_set_status( (int) $r['rid'], 'approved' ) ] );
				},
			]
		);
		// Whether one person may open another's file (the cic_file_can_view filter): ?viewer=<login>&owner=<login>&slot=portfolio
		register_rest_route(
			'ci-e2e/v1',
			'/can-view',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$v = get_user_by( 'login', (string) $r['viewer'] );
					$o = get_user_by( 'login', (string) $r['owner'] );
					return new WP_REST_Response( [ 'can' => $v && $o ? (bool) cic_file_can_view( $v->ID, $o->ID, sanitize_key( (string) $r['slot'] ) ) : false ] );
				},
			]
		);
		// Hold a Review Event's lock for a few seconds, the way a booking in progress does (the privacy tests erase someone meanwhile): POST ?secs=<n>.
		// GET says whether it's held now (by anyone), so a test can wait for the hold to start instead of sleeping.
		register_rest_route(
			'ci-e2e/v1',
			'/rev-hold/(?P<id>[a-f0-9]{32})',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$lock = 'rev_book_' . (string) $r['id'];
					if ( 'GET' === $r->get_method() ) { // asks without taking it, so it never gets in the hold's way
						global $wpdb;
						return new WP_REST_Response( [ 'held' => null !== $wpdb->get_var( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s)', cic_lock_name( $lock ) ) ) ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					}
					if ( ! cic_lock( $lock, 0 ) ) {
						return new WP_REST_Response( [ 'held' => false ] );
					}
					sleep( min( 25, max( 1, (int) $r['secs'] ) ) );
					cic_unlock( $lock );
					return new WP_REST_Response( [ 'held' => true ] );
				},
			]
		);
		// Hold an Expo's lock for a few seconds, the way a registration in progress does: POST ?secs=<n>. GET says whether
		// it's held now (by anyone), so a test can wait for the hold to start instead of sleeping.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-hold/(?P<id>\\d+)',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$lock = 'expo_' . (int) $r['id'];
					if ( 'GET' === $r->get_method() ) { // asks without taking it, so it never gets in the hold's way
						global $wpdb;
						return new WP_REST_Response( [ 'held' => null !== $wpdb->get_var( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s)', cic_lock_name( $lock ) ) ) ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					}
					if ( ! cic_lock( $lock, 0 ) ) {
						return new WP_REST_Response( [ 'held' => false ] );
					}
					sleep( min( 25, max( 1, (int) $r['secs'] ) ) );
					cic_unlock( $lock );
					return new WP_REST_Response( [ 'held' => true ] );
				},
			]
		);
		// A fresh published Illinois Design Expo 40 days out (10:00–16:00 Chicago) with packages "Table" ($500, no limit) and
		// "Sponsor" ($2,500, one place, two tables). Earlier Expo rows are deleted and employer3 is put back in Acme Labs,
		// so the spec can run again. ?last_year=1 also makes last year's Expo, marked past.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					delete_option( 'cic_expo_survey' ); // the global Expo Survey questions go back to the defaults
					foreach ( cic_expo_tables() as $t ) { // Expos, packages, Table Registrations, Expo Attendees, Spaces, entries, the Program
						$wpdb->query( "DELETE FROM $t" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					}
					// the Expos' own Review Events, with their Reviewers, sessions, survey answers and waitlists
					$rt = cic_rev_tables();
					// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$wpdb->query( "DELETE a FROM {$rt['answers']} a JOIN {$rt['sessions']} s ON s.id = a.session_id JOIN {$rt['events']} e ON e.id = s.event_id WHERE e.uid LIKE 'expo-%'" );
					foreach ( [ 'sessions', 'reviewers', 'waitlist' ] as $k ) {
						$wpdb->query( "DELETE x FROM {$rt[ $k ]} x JOIN {$rt['events']} e ON e.id = x.event_id WHERE e.uid LIKE 'expo-%'" );
					}
					$wpdb->query( "DELETE FROM {$rt['events']} WHERE uid LIKE 'expo-%'" );
					// phpcs:enable
					$e3 = get_user_by( 'login', 'employer3' );
					$e2 = get_user_by( 'login', 'employer2' );
					if ( $e3 && $e2 && cic_user_org( $e3->ID ) !== cic_user_org( $e2->ID ) ) {
						$e3->set_role( 'ci_employer' );
						update_user_meta( $e3->ID, 'cic_status', 'approved' );
						cic_org_link( $e3->ID, cic_user_org( $e2->ID ) );
					}
					foreach ( [ 'employer2', 'employer4', 'employer5' ] as $login ) { // no website kept from an earlier run
						$u = get_user_by( 'login', $login );
						if ( $u && cic_user_org( $u->ID ) ) {
							delete_post_meta( cic_user_org( $u->ID ), 'cic_org_site' );
						}
					}
					if ( $r['last_year'] ) { // ?last_year=1: last year's Expo too, marked past
						$ly = ( new DateTime( 'today', new DateTimeZone( 'America/Chicago' ) ) )->modify( '-325 days' )->setTime( 10, 0 )->getTimestamp();
						cic_expo_save(
							[
								'title'    => 'Illinois Design Expo (last year)',
								'start_ts' => $ly,
								'end_ts'   => $ly + 6 * HOUR_IN_SECONDS,
								'venue'    => 'Illini Union',
								'intro'    => 'Last year.',
								'status'   => 'past',
							]
						);
					}
					$d       = new DateTime( 'today', new DateTimeZone( 'America/Chicago' ) );
					$start   = $d->modify( '+40 days' )->setTime( 10, 0 )->getTimestamp();
					$id      = cic_expo_save(
						[
							'title'    => 'Illinois Design Expo (e2e)',
							'start_ts' => $start,
							'end_ts'   => $start + 6 * HOUR_IN_SECONDS,
							'venue'    => 'Krannert Center',
							'address'  => '500 S Goodwin Ave, Urbana',
							'intro'    => 'Meet the designers.',
							'status'   => 'published',
							// ?signup_close=past closes Expo Attendee sign-up an hour ago; a number is a Unix timestamp
							'settings' => null === $r['signup_close'] ? [] : [ 'signup_close' => 'past' === $r['signup_close'] ? time() - HOUR_IN_SECONDS : (int) $r['signup_close'] ],
						]
					);
					$table   = cic_expo_package_save(
						$id,
						[
							'name'     => 'Table',
							'price'    => 500,
							'benefits' => "One table\nListed as an Exhibitor",
							'qty'      => 0,
							'sort'     => 1,
						]
					);
					$sponsor = cic_expo_package_save(
						$id,
						[
							'name'     => 'Sponsor',
							'price'    => 2500,
							'benefits' => "Two tables\nLogo on the program",
							'tables'   => 2,
							'qty'      => 1,
							'sort'     => 2,
						]
					);
					if ( 'defaults' === $r['schedule'] ) { // ?schedule=defaults: the three Fixed Entries a new Expo starts with
						cic_expo_schedule_defaults( $id );
					}
					return new WP_REST_Response(
						[
							'id'      => $id,
							'table'   => $table,
							'sponsor' => $sponsor,
						]
					);
				},
			]
		);
		// Move an Expo's day to today, with hours that contain now (check-in is open, the report shows): POST ?id=&on=1.
		// ?on=0 puts back the start and end it had (kept in an option). Only the Expo row changes; nothing is emailed.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-day',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$id = (int) $r['id'];
					$e  = cic_expo_get( $id );
					if ( ! $e ) {
						return new WP_Error( 'e2e_no_expo', 'No Expo.', [ 'status' => 404 ] );
					}
					$kept = (array) get_option( 'ci_e2e_expo_day', [] );
					if ( $r['on'] ) {
						$kept[ $id ] = $kept[ $id ] ?? [ (int) $e['start_ts'], (int) $e['end_ts'] ];
						$midnight    = ( new DateTime( 'today', new DateTimeZone( 'America/Chicago' ) ) )->getTimestamp();
						$start       = max( $midnight, time() - HOUR_IN_SECONDS );
						$end         = min( time() + 3 * HOUR_IN_SECONDS, $midnight + DAY_IN_SECONDS - 1 );
						update_option( 'ci_e2e_expo_day', $kept, false );
					} elseif ( isset( $kept[ $id ] ) ) {
						[ $start, $end ] = $kept[ $id ];
						unset( $kept[ $id ] );
						update_option( 'ci_e2e_expo_day', $kept, false );
					} else {
						return new WP_REST_Response( [ 'expo' => $e ] );
					}
					$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_expo_tables()['expos'],
						[
							'start_ts' => $start,
							'end_ts'   => $end,
						],
						[ 'id' => $id ]
					);
					return new WP_REST_Response( [ 'expo' => cic_expo_get( $id ) ] );
				},
			]
		);
		// Pretend the Expo Survey went out: POST ?id=<expo>&sent=1 sets settings.survey_sent to now (sent=0 clears it).
		// Nothing is emailed and no survey rows are made. ?days=<n> moves survey_sent, and its survey rows' sent, back n days.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-survey-age',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$id = (int) $r['id'];
					$e  = cic_expo_get( $id );
					if ( ! $e ) {
						return new WP_Error( 'e2e_no_expo', 'No Expo.', [ 'status' => 404 ] );
					}
					if ( null !== $r['sent'] ) {
						cic_expo_save( [ 'settings' => [ 'survey_sent' => $r['sent'] ? time() : 0 ] ], $id );
					}
					if ( null !== $r['days'] ) {
						$back = (int) $r['days'] * DAY_IN_SECONDS;
						$was  = (int) ( cic_expo_get( $id )['settings']['survey_sent'] ?? 0 ); // as ?sent= left it
						cic_expo_save( [ 'settings' => [ 'survey_sent' => $was - $back ] ], $id );
						$t = cic_expo_tables()['surveys'];
						$wpdb->query( $wpdb->prepare( "UPDATE $t SET sent = DATE_SUB( sent, INTERVAL %d SECOND ) WHERE expo_id = %d", $back, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					}
					return new WP_REST_Response( [ 'expo' => cic_expo_get( $id ) ] );
				},
			]
		);
		// Make the n-th Expo answers insert of each request fail: POST ?nth=<n> (0 = off). See the 'query' filter above.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-survey-fail',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$n = (int) $r['nth'];
					if ( $n > 0 ) {
						update_option( 'ci_e2e_answers_fail', $n, false );
					} else {
						delete_option( 'ci_e2e_answers_fail' );
					}
					return new WP_REST_Response( [ 'nth' => $n ] );
				},
			]
		);
		// Return Invitations: POST ?nth=<n> makes the n-th returns insert of each request fail (0 = off; see the 'query'
		// filter above); POST ?leftover=<login>&expo=<id> adds a row for that person, as a send that died midway leaves one.
		// GET ?expo=<id> returns that Expo's rows (user logins) and its returns_sent.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-returns-fail',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t  = cic_expo_tables()['returns'];
					$id = (int) $r['expo'];
					if ( 'POST' === $r->get_method() ) {
						if ( $r['leftover'] ) {
							$u = get_user_by( 'login', (string) $r['leftover'] );
							if ( $u ) {
								if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
									$t,
									[
										'expo_id'   => $id,
										'from_expo' => 0,
										'user_id'   => $u->ID,
										'grp'       => 'faculty',
										'sent'      => current_time( 'mysql', true ),
									]
								) ) {
									return ci_e2e_db_error();
								}
							}
						} elseif ( (int) $r['nth'] > 0 ) {
							update_option( 'ci_e2e_returns_fail', (int) $r['nth'], false );
						} else {
							delete_option( 'ci_e2e_returns_fail' );
						}
					}
					$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $t WHERE expo_id = %d ORDER BY user_id", $id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$e   = cic_expo_get( $id );
					return new WP_REST_Response(
						[
							'rows' => array_values( array_map( fn( $uid ) => (string) ( get_userdata( $uid )->user_login ?? $uid ), $ids ) ),
							'sent' => (int) ( $e['settings']['returns_sent'] ?? 0 ),
						]
					);
				},
			]
		);
		// Run the hourly job as if it were ?at=<Unix time> (now when it's left out). Returns what it sent.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-tick',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					return new WP_REST_Response( cic_expo_hourly_tick( $r['at'] ? (int) $r['at'] : time() ) );
				},
			]
		);
		// An Expo's Expo Survey rows: GET ?expo=<id> (items decoded, each with its link's sig) and the Expo's answers. POST ?fail=<n>
		// makes the n-th survey insert of each request fail (0 = off). POST
		// ?answered=<row id> marks that row answered now; POST ?expo=<id>&make=<email>&items=<ids, comma-separated> adds a
		// student's row sent when the survey went out (nothing is emailed); POST ?unanswer=<row id> removes its answers and
		// marks it unanswered again.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-surveys',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t = cic_expo_tables()['surveys'];
					// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					if ( 'POST' === $r->get_method() && null !== $r['fail'] ) { // ?fail=<n>: the n-th survey insert of each request fails (0 = off)
						if ( (int) $r['fail'] > 0 ) {
							update_option( 'ci_e2e_surveys_fail', (int) $r['fail'], false );
						} else {
							delete_option( 'ci_e2e_surveys_fail' );
						}
						return new WP_REST_Response( [ 'fail' => (int) $r['fail'] ] );
					}
					if ( 'POST' === $r->get_method() && null !== $r['make'] ) {
						$e    = cic_expo_get( (int) $r['expo'] );
						$sent = (int) ( $e['settings']['survey_sent'] ?? 0 );
						if ( false === $wpdb->insert(
							$t,
							[
								'expo_id' => (int) $r['expo'],
								'email'   => strtolower( (string) $r['make'] ),
								'name'    => 'Rater ' . strtok( (string) $r['make'], '@' ),
								'grps'    => 'student',
								'items'   => wp_json_encode( array_map( 'intval', array_filter( explode( ',', (string) $r['items'] ) ) ) ),
								'sent'    => gmdate( 'Y-m-d H:i:s', $sent ?: time() ),
							]
						) ) {
							return ci_e2e_db_error();
						}
						return new WP_REST_Response( [ 'id' => (int) $wpdb->insert_id ] );
					}
					if ( 'POST' === $r->get_method() && null !== $r['unanswer'] ) { // ?unanswer=<id>: its answers go, and it can be answered again
						$wpdb->delete( cic_expo_tables()['answers'], [ 'survey_id' => (int) $r['unanswer'] ] );
						$n = $wpdb->query( $wpdb->prepare( "UPDATE $t SET answered = NULL WHERE id = %d", (int) $r['unanswer'] ) );
						return new WP_REST_Response( [ 'updated' => (int) $n ] );
					}
					if ( 'POST' === $r->get_method() ) {
						$n = $wpdb->update( $t, [ 'answered' => current_time( 'mysql', true ) ], [ 'id' => (int) $r['answered'] ] );
						return new WP_REST_Response( [ 'updated' => (int) $n ] );
					}
					$rows    = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d ORDER BY id", (int) $r['expo'] ), ARRAY_A );
					$answers = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . cic_expo_tables()['answers'] . ' WHERE expo_id = %d ORDER BY id', (int) $r['expo'] ), ARRAY_A );
					// phpcs:enable
					foreach ( $rows as &$row ) {
						foreach ( [ 'id', 'expo_id', 'user_id', 'rep_id' ] as $k ) {
							$row[ $k ] = (int) $row[ $k ];
						}
						$row['items'] = json_decode( (string) $row['items'], true );
						$row['sig']   = cic_sign( 'expo-survey|' . $row['id'] . '|' . $row['email'] );
					}
					unset( $row );
					foreach ( $answers as &$a ) {
						foreach ( [ 'id', 'survey_id', 'item_id' ] as $k ) {
							$a[ $k ] = (int) $a[ $k ];
						}
					}
					unset( $a );
					return new WP_REST_Response(
						[
							'rows'    => $rows,
							'answers' => $answers,
						]
					);
				},
			]
		);
		// An Expo's Spaces and Schedule Entries: ?expo=<id>, or the current Expo's.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-schedule',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$e = $r['expo'] ? cic_expo_get( (int) $r['expo'] ) : cic_expo_current();
					return new WP_REST_Response(
						$e ? [
							'expo'    => $e,
							'spaces'  => array_values( cic_expo_spaces( $e['id'] ) ),
							'entries' => cic_expo_entries( $e['id'] ),
							// how many Review Event rows the Expo has (always one once staff create it)
							'reviews' => (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT COUNT(*) FROM ' . cic_rev_tables()['events'] . ' WHERE uid = %s', cic_expo_review_uid( $e['id'] ) ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
						] : null
					);
				},
			]
		);
		// Drop an Expo's Schedule Entries, as an Expo made before the Expo Schedule has none: POST ?expo=<id>&kinds=fair,review
		// (every entry when kinds is empty). Returns how many went.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-entries-drop',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$kinds = array_filter( array_map( 'sanitize_key', explode( ',', (string) $r['kinds'] ) ) );
					$n     = 0;
					foreach ( cic_expo_entries( (int) $r['expo'] ) as $en ) {
						if ( ! $kinds || in_array( $en['kind'], $kinds, true ) ) {
							$n += (int) $wpdb->delete( cic_expo_tables()['entries'], [ 'id' => $en['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						}
					}
					return new WP_REST_Response( [ 'dropped' => $n ] );
				},
			]
		);
		// A time on the current Expo's date, from "HH:MM" (Chicago).
		$expo_at = function ( array $e, string $hm ): int {
			$d = new DateTime( '@' . $e['start_ts'] );
			$d->setTimezone( new DateTimeZone( 'America/Chicago' ) );
			[ $h, $m ] = array_map( 'intval', explode( ':', $hm . ':0' ) );
			return $d->setTime( $h, $m )->getTimestamp();
		};
		// The current Expo's Space with this name, added when it has none. Returns its id (0 for '').
		$expo_space = function ( array $e, string $name ): int {
			if ( '' === $name ) {
				return 0;
			}
			foreach ( cic_expo_spaces( $e['id'] ) as $sp ) {
				if ( $sp['name'] === $name ) {
					return (int) $sp['id'];
				}
			}
			$id = cic_expo_space_save( $e['id'], [ 'name' => $name ] );
			return is_wp_error( $id ) ? 0 : (int) $id;
		};
		// A published Program Item of the current Expo with its time, as staff make it: POST ?format=&title=&capacity=
		// &start=HH:MM&end=HH:MM&space=<name>&presenter=<login>. Returns its id and its entry's id. POST ?cancel=<id>
		// cancels that item instead, as staff do.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-item',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $expo_at, $expo_space ) {
					if ( $r['cancel'] ) {
						cic_expo_item_cancel( (int) $r['cancel'] );
						return new WP_REST_Response( [ 'status' => cic_expo_item( (int) $r['cancel'] )['status'] ?? '' ] );
					}
					$e = cic_expo_current();
					if ( ! $e ) {
						return new WP_Error( 'e2e_no_expo', 'No Expo.', [ 'status' => 404 ] );
					}
					$id = cic_expo_item_save(
						$e['id'],
						[
							'format'   => (string) ( $r['format'] ?? 'talk' ),
							'title'    => (string) $r['title'],
							'descr'    => 'About ' . $r['title'] . '.',
							'capacity' => (string) ( $r['capacity'] ?? '' ),
							'status'   => 'published',
						]
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					if ( $r['presenter'] ) {
						$u = get_user_by( 'login', (string) $r['presenter'] );
						$p = $u ? cic_expo_person_add(
							$id,
							[
								'role'    => 'presenter',
								'user_id' => $u->ID,
							]
						) : null;
						if ( is_wp_error( $p ) ) {
							return $p;
						}
					}
					$entry = cic_expo_item_entry( $id );
					if ( $r['start'] ) {
						$ok = cic_expo_entry_save(
							$e['id'],
							[
								'start_ts' => $expo_at( $e, (string) $r['start'] ),
								'end_ts'   => $expo_at( $e, (string) $r['end'] ),
								'space_id' => $expo_space( $e, (string) $r['space'] ),
							],
							$entry['id']
						);
						if ( is_wp_error( $ok ) ) {
							return $ok;
						}
					}
					return new WP_REST_Response(
						[
							'id'    => $id,
							'entry' => $entry['id'],
						]
					);
				},
			]
		);
		// Program data for a throwaway person (spec 16): a Program Pitch, the only Workshop Place of a published Workshop with
		// the e2e login ?waiting= behind them, and an accepted Panelist's place on a published Panel. POST ?uid=&waiting=<login>.
		// Returns the Workshop's and the Panel's ids and the waiting person's id.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-priv-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$e   = cic_expo_current();
					$uid = (int) $r['uid'];
					$w   = get_user_by( 'login', (string) $r['waiting'] );
					if ( ! $e || ! $uid || ! $w ) {
						return new WP_Error( 'e2e_no_expo', 'No Expo, person or waiting login.', [ 'status' => 404 ] );
					}
					$now = current_time( 'mysql', true );
					foreach ( [ $uid, (int) $w->ID ] as $who ) {
						$a = cic_expo_attend( (int) $e['id'], $who, 'signup', true );
						if ( is_wp_error( $a ) && 'cic_expo_already' !== $a->get_error_code() ) {
							return $a;
						}
					}
					$wk = cic_expo_item_save(
						$e['id'],
						[
							'format'   => 'workshop',
							'title'    => 'Privacy workshop',
							'descr'    => 'About it.',
							'capacity' => '1',
							'status'   => 'published',
						]
					);
					$pn = cic_expo_item_save(
						$e['id'],
						[
							'format' => 'panel',
							'title'  => 'Privacy panel',
							'descr'  => 'About it.',
							'status' => 'published',
						]
					);
					if ( is_wp_error( $wk ) || is_wp_error( $pn ) ) {
						return is_wp_error( $wk ) ? $wk : $pn;
					}
					$c1 = cic_expo_choose( $uid, $wk );
					$c2 = cic_expo_choose( (int) $w->ID, $wk );
					$u  = get_userdata( $uid );
					$p  = cic_expo_person_add(
						$pn,
						[
							'role'    => 'panelist',
							'user_id' => $uid,
						]
					);
					if ( is_wp_error( $c1 ) || is_wp_error( $c2 ) || is_wp_error( $p ) ) {
						return is_wp_error( $c1 ) ? $c1 : ( is_wp_error( $c2 ) ? $c2 : $p );
					}
					$wpdb->update( cic_expo_tables()['people'], [ 'status' => 'accepted' ], [ 'id' => $p ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_expo_tables()['pitches'],
						[
							'expo_id'      => (int) $e['id'],
							'user_id'      => $uid,
							'org_id'       => 0,
							'format'       => 'workshop',
							'title'        => 'Pitched privately',
							'descr'        => 'A private description.',
							'audience'     => 'Second-year students',
							'length'       => 60,
							'copresenters' => wp_json_encode(
								[
									[
										'name'  => 'Cleo Copresenter',
										'email' => 'cleo.co@example.com',
									],
								]
							),
							'needs'        => 'A projector',
							'status'       => 'changes',
							'note'         => 'Shorten the title, please.',
							'item_id'      => 0,
							'created'      => $now,
							'updated'      => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					$owner = get_user_by( 'login', 'employer2' );
					if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_expo_tables()['pitches'],
						[
							'expo_id'      => (int) $e['id'],
							'user_id'      => $owner ? (int) $owner->ID : 0,
							'org_id'       => 0,
							'format'       => 'talk',
							'title'        => 'Someone else’s pitch',
							'descr'        => 'About it.',
							'audience'     => '',
							'length'       => 30,
							'copresenters' => wp_json_encode(
								[
									[
										'name'  => 'Other Person',
										'email' => 'other.person@example.com',
									],
									[
										'name'  => 'Pat Privacy',
										'email' => strtoupper( $u->user_email ),
									],
								]
							),
							'needs'        => '',
							'status'       => 'submitted',
							'note'         => '',
							'item_id'      => 0,
							'created'      => $now,
							'updated'      => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					$foreign = (int) $wpdb->insert_id;
					// Expo Survey rows with answers (one is a Program Item rating), a Return Invitation and the opt-out; the waiting
					// person gets a survey row and a Return Invitation of their own, which erasing must leave alone
					$tt = cic_expo_tables();
					foreach ( [
						$uid         => $u->user_email,
						(int) $w->ID => $w->user_email,
					] as $who => $mail ) {
						if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
							$tt['surveys'],
							[
								'expo_id'  => (int) $e['id'],
								'user_id'  => $who,
								'email'    => strtolower( $mail ),
								'name'     => 'Priv rater',
								'grps'     => 'alumni',
								'items'    => wp_json_encode( [ $wk ] ),
								'sent'     => $now,
								'answered' => $now,
							]
						) ) {
							return ci_e2e_db_error();
						}
						$sid = (int) $wpdb->insert_id;
						foreach ( [
							[ 'q1', 'How was the day?', 'long', 0, 'Loved the quiet corners ' . $who ],
							[ 'item', 'Privacy workshop', 'rating', $wk, '5' ],
						] as [ $qid, $label, $type, $item, $val ] ) {
							if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
								$tt['answers'],
								[
									'expo_id'   => (int) $e['id'],
									'survey_id' => $sid,
									'q_id'      => $qid,
									'q_label'   => $label,
									'q_type'    => $type,
									'item_id'   => $item,
									'value'     => $val,
									'at'        => $now,
								]
							) ) {
								return ci_e2e_db_error();
							}
						}
						if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
							$tt['returns'],
							[
								'expo_id'   => (int) $e['id'],
								'from_expo' => (int) $e['id'],
								'user_id'   => $who,
								'grp'       => 'alumni',
								'sent'      => $now,
							]
						) ) {
							return ci_e2e_db_error();
						}
					}
					update_user_meta( $uid, 'cic_expo_no_invites', 1700000000 );
					return new WP_REST_Response(
						[
							'foreign'  => $foreign,
							'workshop' => $wk,
							'panel'    => $pn,
							'waiting'  => (int) $w->ID,
							'place'    => $c1['status'],
							'waits'    => $c2['status'],
						]
					);
				},
			]
		);
		// A person's Program rows and choice status: GET ?uid=&item=<Workshop id>&waiting=<user id> -> pitches, people, choices, the waiting person's status
		register_rest_route(
			'ci-e2e/v1',
			'/expo-priv-state',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t   = cic_expo_tables();
					$uid = (int) $r['uid'];
					return new WP_REST_Response(
						[
							'pitches' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['pitches']} WHERE user_id = %d", $uid ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'people'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['people']} WHERE user_id = %d", $uid ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'choices' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['choices']} WHERE user_id = %d", $uid ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'copres'  => (string) $wpdb->get_var( $wpdb->prepare( "SELECT copresenters FROM {$t['pitches']} WHERE id = %d", (int) $r['foreign'] ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'waiting' => (string) $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$t['choices']} WHERE user_id = %d AND item_id = %d", (int) $r['waiting'], (int) $r['item'] ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'surveys' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['surveys']} WHERE user_id = %d", $uid ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'answers' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['answers']} a JOIN {$t['surveys']} s ON s.id = a.survey_id WHERE s.user_id = %d", $uid ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'returns' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['returns']} WHERE user_id = %d", $uid ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'others'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['surveys']} WHERE user_id = %d", (int) $r['waiting'] ) ) + (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['answers']} a JOIN {$t['surveys']} s ON s.id = a.survey_id WHERE s.user_id = %d", (int) $r['waiting'] ) ) + (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['returns']} WHERE user_id = %d", (int) $r['waiting'] ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							'optout'  => (int) get_user_meta( $uid, 'cic_expo_no_invites', true ),
							'results' => array_values( array_unique( array_column( cic_expo_survey_results( (int) cic_expo_current()['id'] )['rows'], 'email' ) ) ), // staff's results: who still has answers shown
						]
					);
				},
			]
		);
		// Change a Program Item's capacity, as staff do on its form: POST ?id=<item id>&capacity=<n>
		register_rest_route(
			'ci-e2e/v1',
			'/expo-item-cap',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$it = cic_expo_item( (int) $r['id'] );
					if ( ! $it ) {
						return new WP_Error( 'e2e_no_item', 'No such item.', [ 'status' => 404 ] );
					}
					$id = cic_expo_item_save( $it['expo_id'], [ 'capacity' => (string) $r['capacity'] ], $it['id'] );
					return is_wp_error( $id ) ? $id : new WP_REST_Response( [ 'capacity' => cic_expo_item( $id )['capacity'] ] );
				},
			]
		);
		// A Schedule Entry of the current Expo, as staff add it: POST ?title=&start=HH:MM&end=HH:MM&audience=&fixed=1&space=<name>.
		// With ?id=<entry id>, staff give that entry a new time instead: POST ?id=&start=&end=.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-entry',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $expo_at, $expo_space ) {
					$e = cic_expo_current();
					if ( ! $e ) {
						return new WP_Error( 'e2e_no_expo', 'No Expo.', [ 'status' => 404 ] );
					}
					if ( $r['id'] ) {
						$id = cic_expo_entry_save(
							$e['id'],
							[
								'start_ts' => $expo_at( $e, (string) $r['start'] ),
								'end_ts'   => $expo_at( $e, (string) $r['end'] ),
							],
							(int) $r['id']
						);
						return is_wp_error( $id ) ? $id : new WP_REST_Response( [ 'id' => $id ] );
					}
					$id = cic_expo_entry_save(
						$e['id'],
						[
							'kind'     => 'other',
							'title'    => (string) $r['title'],
							'start_ts' => $expo_at( $e, (string) $r['start'] ),
							'end_ts'   => $expo_at( $e, (string) $r['end'] ),
							'space_id' => $expo_space( $e, (string) $r['space'] ),
							'audience' => (string) ( $r['audience'] ?? 'everyone' ),
							'fixed'    => (int) $r['fixed'],
						]
					);
					return is_wp_error( $id ) ? $id : new WP_REST_Response( [ 'id' => $id ] );
				},
			]
		);
		// An Expo's own Review Event (null when it has none): ?expo=<id>, or the current Expo's. POST ?book_days=<n> opens
		// booking that many days before it (the seeded Expo is 40 days out; the default is 7); ?close_hours=<n> closes it.
		// POST ?create=1 first creates it, as staff do from the Expo screen.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-review',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$e   = $r['expo'] ? cic_expo_get( (int) $r['expo'] ) : cic_expo_current();
					$row = $e ? cic_expo_review( $e['id'] ) : null;
					if ( $e && ! $row && $r['create'] && 'POST' === $r->get_method() ) {
						$was = get_current_user_id();
						wp_set_current_user( get_user_by( 'login', 'admin' )->ID );
						$row = cic_expo_review_create( $e['id'] );
						wp_set_current_user( $was );
						if ( is_wp_error( $row ) ) {
							return $row;
						}
					}
					if ( $row && 'POST' === $r->get_method() ) {
						$set = (array) json_decode( (string) $wpdb->get_var( $wpdb->prepare( 'SELECT settings FROM ' . cic_rev_tables()['events'] . ' WHERE id = %s', $row['id'] ) ), true ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
						foreach ( [ 'book_days', 'close_hours' ] as $k ) {
							if ( null !== $r[ $k ] ) {
								$set[ $k ] = (int) $r[ $k ];
							}
						}
						$wpdb->update( cic_rev_tables()['events'], [ 'settings' => wp_json_encode( (object) $set ) ], [ 'id' => $row['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						$row = cic_expo_review( $e['id'] );
					}
					return new WP_REST_Response( $row );
				},
			]
		);
		// Organization public details: clear every cic_org_* meta and the logo from the organization named
		// ?name=, and delete the activity rows org-activity made for it. Returns its id.
		register_rest_route(
			'ci-e2e/v1',
			'/org-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$o = get_page_by_title( (string) $r['name'], OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					if ( ! $o ) {
						return new WP_Error( 'e2e_no_org', 'No such organization.', [ 'status' => 404 ] );
					}
					$oid = (int) $o->ID;
					// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND (meta_key LIKE %s OR meta_key = '_thumbnail_id')", $oid, 'cic\_org\_%' ) );
					$et   = cic_expo_tables();
					$rt   = cic_rev_tables();
					$like = $wpdb->esc_like( "e2e-org-$oid-" ) . '%';
					$wpdb->query( $wpdb->prepare( "DELETE r FROM {$et['regs']} r JOIN {$et['expos']} e ON e.id = r.expo_id WHERE e.title LIKE %s", $like ) );
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$et['expos']} WHERE title LIKE %s", $like ) );
					$wpdb->query( $wpdb->prepare( "DELETE x FROM {$rt['reviewers']} x JOIN {$rt['events']} e ON e.id = x.event_id WHERE e.uid LIKE %s", $like ) );
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$rt['events']} WHERE uid LIKE %s", $like ) );
					// phpcs:enable
					foreach ( get_posts(
						[
							'post_type'   => 'ci_job_sub',
							'post_status' => 'any',
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'cic_e2e_org_activity',
							'meta_value'  => $oid,
						]
					) as $jid ) {
						wp_delete_post( $jid, true );
					}
					clean_post_cache( $oid );
					cic_bust_site_data();
					return new WP_REST_Response( [ 'id' => $oid ] );
				},
			]
		);
		// Write the website of the organization named ?name= exactly as ?site= gives it (none when empty), without the
		// plugin's cleaning, then refresh the public data: how spec 32 puts an address the save refuses into the site data.
		register_rest_route(
			'ci-e2e/v1',
			'/org-site',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$o = get_page_by_title( (string) $r['name'], OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					if ( ! $o ) {
						return new WP_Error( 'e2e_no_org', 'No such organization.', [ 'status' => 404 ] );
					}
					$site = (string) $r['site'];
					if ( '' === $site ) {
						delete_post_meta( (int) $o->ID, 'cic_org_site' );
					} else {
						update_post_meta( (int) $o->ID, 'cic_org_site', wp_slash( $site ) );
					}
					cic_bust_site_data();
					return new WP_REST_Response( [ 'site' => (string) get_post_meta( (int) $o->ID, 'cic_org_site', true ) ] );
				},
			]
		);
		// Set the organization named ?name= to the post status ?status= (publish, draft, private), then refresh the public data.
		// ?quiet=1 leaves the public data alone, as Quick Edit does: whatever the plugin's own hooks clear is all that clears.
		register_rest_route(
			'ci-e2e/v1',
			'/org-status',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$o = get_page_by_title( (string) $r['name'], OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					$s = (string) $r['status'];
					if ( ! $o || ! in_array( $s, [ 'publish', 'draft', 'private', 'pending' ], true ) ) {
						return new WP_Error( 'e2e_no_org', 'No such organization or status.', [ 'status' => 404 ] );
					}
					wp_update_post(
						[
							'ID'          => $o->ID,
							'post_status' => $s,
						]
					);
					if ( ! $r['quiet'] ) {
						cic_bust_site_data();
					}
					return new WP_REST_Response( [ 'id' => $o->ID ] );
				},
			]
		);
		// A waiting request to be listed for the organization named ?name=, by the user ?uid= (POST), and what it holds now (GET).
		register_rest_route(
			'ci-e2e/v1',
			'/org-request',
			[
				'methods'             => [ 'GET', 'POST' ],
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$o = get_page_by_title( (string) $r['name'], OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					if ( ! $o ) {
						return new WP_Error( 'e2e_no_org', 'No such organization.', [ 'status' => 404 ] );
					}
					if ( 'POST' === $r->get_method() ) {
						update_post_meta(
							$o->ID,
							'cic_org_list_req',
							[
								'by' => (int) $r['uid'],
								'at' => time(),
							]
						);
					}
					return new WP_REST_Response( [ 'req' => get_post_meta( $o->ID, 'cic_org_list_req', true ) ?: null ] );
				},
			]
		);
		// The old Employers, Community Partners and Alumni entries, as raw posts (their post types aren't registered any
		// more): legacy-seed clears what an earlier seed and move left, then adds an Employers "acme labs" (website
		// www.acme.test, which joins Acme Labs' domains), an Employers "Wilson Sporting Goods", a Community "Food Bank"
		// (draft) and two Alumni. legacy-clean removes them and the organizations a move made from them, and puts back
		// Acme Labs' domains and the public details (every cic_org_* meta and the logo) of the organizations a move can
		// reach (Acme Labs, Beta Co and the seeded Wilson Sporting Goods) as they were at legacy-seed.
		$legacy_names = [ 'acme labs', 'Wilson Sporting Goods', 'Food Bank' ];
		$legacy_reach = [ 'Acme Labs', 'Beta Co', 'Wilson Sporting Goods' ];
		$org_meta     = function ( int $oid ): array {
			global $wpdb;
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND (meta_key LIKE %s OR meta_key = '_thumbnail_id') ORDER BY meta_key, meta_id", $oid, 'cic\_org\_%' ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$out  = [];
			foreach ( $rows as $r ) {
				$out[ $r['meta_key'] ][] = maybe_unserialize( $r['meta_value'] );
			}
			return $out;
		};
		$legacy_clean = function () use ( $legacy_names ) {
			global $wpdb;
			foreach ( (array) get_option( 'ci_e2e_legacy_snap', [] ) as $oid => $meta ) {
				if ( 'ci_org' !== get_post_type( (int) $oid ) ) {
					continue;
				}
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND (meta_key LIKE %s OR meta_key = '_thumbnail_id')", $oid, 'cic\_org\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				foreach ( (array) $meta as $k => $vals ) {
					foreach ( (array) $vals as $v ) {
						add_post_meta( (int) $oid, $k, $v );
					}
				}
				clean_post_cache( (int) $oid );
			}
			foreach ( [ 'ci_employer', 'ci_community', 'ci_alumni' ] as $pt ) {
				foreach ( get_posts(
					[
						'post_type'   => $pt,
						'post_status' => [ 'publish', 'draft', 'pending', 'private' ],
						'numberposts' => -1,
						'fields'      => 'ids',
					]
				) as $id ) {
					wp_delete_object_term_relationships( $id, 'ci_major' );
					wp_delete_post( $id, true );
				}
			}
			$mark = (int) get_option( 'ci_e2e_legacy_mark', 0 );
			if ( $mark ) {
				foreach ( get_posts(
					[
						'post_type'   => 'ci_org',
						'post_status' => 'any',
						'numberposts' => -1,
					]
				) as $o ) {
					if ( $o->ID > $mark && in_array( $o->post_title, $legacy_names, true ) ) {
						wp_delete_post( $o->ID, true );
					}
				}
			}
			$acme = get_page_by_title( 'Acme Labs', OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
			$was  = get_option( 'ci_e2e_legacy_acme_domains', null );
			if ( $acme && is_array( $was ) ) {
				update_post_meta( $acme->ID, 'cic_domains', $was );
			}
			foreach ( [ 'ci_e2e_legacy_mark', 'ci_e2e_legacy_acme_domains', 'ci_e2e_legacy_snap', 'cic_orgs_moved' ] as $k ) {
				delete_option( $k );
			}
			cic_bust_site_data();
			if ( function_exists( 'cic_org_legacy_forget' ) ) {
				cic_org_legacy_forget(); // "is a move pending?" is asked again
			}
		};
		register_rest_route(
			'ci-e2e/v1',
			'/legacy-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $legacy_clean, $legacy_reach, $org_meta ) {
					global $wpdb;
					$legacy_clean();
					// ?long=1: the Food Bank entry's summary is 400 characters, ending "ENDS-HERE" (the move keeps 300)
					$summary = $r['long'] ? substr( str_repeat( 'Students designed a pantry guide. ', 12 ), 0, 391 ) . 'ENDS-HERE' : 'Students designed a pantry guide.';
					$snap = [];
					foreach ( $legacy_reach as $name ) {
						foreach ( get_posts(
							[
								'post_type'   => 'ci_org',
								'post_status' => 'any',
								'numberposts' => -1,
								'fields'      => 'ids',
								'title'       => $name,
							]
						) as $oid ) {
							$snap[ (int) $oid ] = $org_meta( (int) $oid );
						}
					}
					update_option( 'ci_e2e_legacy_snap', $snap, false );
					update_option( 'ci_e2e_legacy_mark', (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" ), false ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$acme = get_page_by_title( 'Acme Labs', OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					if ( ! $acme ) {
						return new WP_Error( 'e2e_no_org', 'No Acme Labs.', [ 'status' => 404 ] );
					}
					$doms = array_values( (array) ( get_post_meta( $acme->ID, 'cic_domains', true ) ?: [] ) );
					update_option( 'ci_e2e_legacy_acme_domains', $doms, false );
					update_post_meta( $acme->ID, 'cic_domains', array_values( array_unique( array_merge( $doms, [ 'acme.test' ] ) ) ) );
					$add = function ( $type, $title, $status, $meta, $majors = [] ) {
						$id = (int) wp_insert_post(
							[
								'post_type'   => $type,
								'post_title'  => $title,
								'post_status' => $status,
							]
						);
						foreach ( $meta as $k => $v ) {
							update_post_meta( $id, 'ci_' . $k, $v );
						}
						if ( $majors ) {
							wp_set_object_terms( $id, $majors, 'ci_major' );
						}
						return $id;
					};
					return new WP_REST_Response(
						[
							'acme'   => $add(
								'ci_employer',
								'acme labs',
								'publish',
								[
									'website'  => 'https://www.acme.test',
									'location' => 'Champaign, IL',
									'level'    => 'Studio Partner',
									'marquee'  => 1,
									'engaged'  => [ 'Hiring', 'Sponsored studio' ],
								],
								[ 'id' ]
							),
							'wilson' => $add(
								'ci_employer',
								'Wilson Sporting Goods',
								'publish',
								[
									'location' => 'Chicago, IL',
									'website'  => 'https://wilson.test',
									'level'    => 'Supporter',
								]
							),
							'food'   => $add(
								'ci_community',
								'Food Bank',
								'draft',
								[
									'focus'    => 'Food access',
									'location' => 'Urbana, IL',
									'summary'  => $summary,
								]
							),
							'alum1'  => $add(
								'ci_alumni',
								'Pat Legacy',
								'publish',
								[
									'grad_year' => 2019,
									'job_title' => 'Senior Industrial Designer',
									'company'   => 'MillerKnoll',
									'ways'      => [ 'Mentoring', 'Portfolio reviews' ],
								],
								[ 'id' ]
							),
							'alum2'  => $add(
								'ci_alumni',
								'Dana Legacy',
								'draft',
								[
									'grad_year' => 2021,
									'job_title' => 'Brand Designer',
									'company'   => '=HYPERLINK("http://x.test")',
									'ways'      => [ 'Speaking' ],
								],
								[ 'gd' ]
							),
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/legacy-clean',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () use ( $legacy_clean ) {
					$legacy_clean();
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// Site data as a plugin before 1.47.0 cached it: no strip, and employers without Ways engaged (each has the old
		// marquee flag). Stored the old way (the data itself) by default; ?stamped=1 stamps it with this version, as if the
		// cache had kept it across the update, so the page's own fallbacks are what draw it. ?clear=1 removes it.
		register_rest_route(
			'ci-e2e/v1',
			'/site-data-old',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					cic_bust_site_data();
					if ( $r['clear'] ) {
						return new WP_REST_Response( [ 'ok' => true ] );
					}
					$old = cic_site_data();
					cic_bust_site_data();
					unset( $old['strip'] );
					$old['employers'] = array_map(
						function ( $e ) {
							unset( $e['engaged'] );
							return $e + [ 'marquee' => true ];
						},
						$old['employers']
					);
					set_transient( 'cic_site_data', $r['stamped'] ? [ 'v' => CIC_VERSION, 'data' => $old ] : $old, HOUR_IN_SECONDS );
					return new WP_REST_Response( [ 'employers' => count( $old['employers'] ) ] );
				},
			]
		);
		// Pathways (spec 37). pathways-old puts the site back as it was before a Pathway was a record: every Role Title
		// published and carrying the shipped file's labels (ci_area_<major>), no Pathways, neither option.
		// JSON body, all optional: pathways [ { name, status: "draft" | "trash" } ] makes Pathways first; labels { "<Role Title>": { "<major>": "label" } } overrides labels, status
		// { "<Role Title>": "draft" | "trash" } moves Role Titles. The next request converts (init), as an update would.
		register_rest_route(
			'ci-e2e/v1',
			'/pathways-old',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$roles = get_posts(
						[
							'post_type'   => 'ci_role',
							'post_status' => [ 'publish', 'draft', 'trash' ],
							'numberposts' => -1,
						]
					);
					$by    = [];
					$seed  = []; // each Role Title's labels as the shipped file has them
					foreach ( cic_seed_data() as $m ) {
						foreach ( $m['groups'] as $g ) {
							foreach ( $g['roles'] as $t ) {
								$seed[ $t ][ $m['major'] ] = $g['area'];
							}
						}
					}
					foreach ( $roles as $p ) {
						if ( 'trash' === $p->post_status ) {
							wp_untrash_post( $p->ID );
						}
						if ( 'publish' !== get_post_status( $p->ID ) ) {
							wp_update_post(
								[
									'ID'          => $p->ID,
									'post_status' => 'publish',
								]
							);
						}
						$by[ $p->post_title ] = $p->ID;
						$terms                = [];
						foreach ( array_keys( CIC_MAJORS ) as $m ) {
							delete_post_meta( $p->ID, 'ci_pathway_' . $m );
							if ( isset( $seed[ $p->post_title ][ $m ] ) ) {
								update_post_meta( $p->ID, 'ci_area_' . $m, $seed[ $p->post_title ][ $m ] );
								$terms[] = $m;
							} else {
								delete_post_meta( $p->ID, 'ci_area_' . $m );
							}
						}
						wp_set_object_terms( $p->ID, $terms, 'ci_major' );
					}
					foreach ( get_posts(
						[
							'post_type'   => 'ci_pathway',
							'post_status' => 'any,trash',
							'numberposts' => -1,
							'fields'      => 'ids',
						]
					) as $id ) {
						wp_delete_post( $id, true );
					}
					delete_option( 'cic_pathways_v' );
					delete_option( 'cic_pathways_similar' );
					$body = (array) $r->get_json_params();
					foreach ( (array) ( $body['pathways'] ?? [] ) as $pw ) { // Pathways that exist before the conversion runs
						$id = wp_insert_post(
							[
								'post_type'   => 'ci_pathway',
								'post_title'  => wp_slash( (string) $pw['name'] ),
								'post_status' => 'trash' === $pw['status'] ? 'publish' : 'draft',
							]
						);
						wp_set_object_terms( $id, [ 'gd' ], 'ci_major' );
						if ( 'trash' === $pw['status'] ) {
							wp_trash_post( $id );
						}
					}
					foreach ( (array) ( $body['labels'] ?? [] ) as $title => $set ) {
						foreach ( (array) $set as $m => $label ) {
							update_post_meta( $by[ $title ], 'ci_area_' . sanitize_key( $m ), (string) $label );
						}
					}
					foreach ( (array) ( $body['status'] ?? [] ) as $title => $st ) {
						if ( 'trash' === $st ) {
							wp_trash_post( $by[ $title ] );
						} else {
							wp_update_post(
								[
									'ID'          => $by[ $title ],
									'post_status' => 'draft',
								]
							);
						}
					}
					cic_bust_site_data();
					return new WP_REST_Response(
						[
							'roles'    => count( $roles ),
							'pathways' => count(
								get_posts(
									[
										'post_type'   => 'ci_pathway',
										'post_status' => 'any,trash',
										'numberposts' => -1,
										'fields'      => 'ids',
									]
								)
							),
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/pathways-convert',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => fn() => new WP_REST_Response( cic_pathways_convert() ),
			]
		);
		// The Pathways and where each Role Title points: gd and id are the names of its Pathways (null for none), area_*
		// the old labels ('' once converted), post its ID.
		register_rest_route(
			'ci-e2e/v1',
			'/pathways-state',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () {
					$terms    = fn( $id ) => array_values( wp_list_pluck( (array) ( get_the_terms( $id, 'ci_major' ) ?: [] ), 'slug' ) );
					$pathways = [];
					foreach ( get_posts(
						[
							'post_type'   => 'ci_pathway',
							'post_status' => [ 'publish', 'draft', 'trash' ],
							'numberposts' => -1,
							'orderby'     => [
								'menu_order' => 'ASC',
								'title'      => 'ASC',
							],
						]
					) as $p ) {
						$pathways[] = [
							'id'     => $p->ID,
							'name'   => cic_pathway_name( $p->post_title ),
							'status' => $p->post_status,
							'majors' => $terms( $p->ID ),
							'order'  => (int) $p->menu_order,
						];
					}
					$roles = [];
					foreach ( get_posts(
						[
							'post_type'   => 'ci_role',
							'post_status' => [ 'publish', 'draft', 'trash' ],
							'numberposts' => -1,
						]
					) as $p ) {
						$row = [
							'post'   => $p->ID,
							'status' => $p->post_status,
							'majors' => $terms( $p->ID ),
						];
						foreach ( array_keys( CIC_MAJORS ) as $m ) {
							$pid                 = (int) get_post_meta( $p->ID, 'ci_pathway_' . $m, true );
							$row[ $m ]           = $pid && get_post( $pid ) ? cic_pathway_name( get_post( $pid )->post_title ) : null;
							$row[ 'area_' . $m ] = (string) get_post_meta( $p->ID, 'ci_area_' . $m, true );
						}
						$roles[ $p->post_title ] = $row;
					}
					return new WP_REST_Response(
						[
							'v'        => (string) get_option( 'cic_pathways_v', '' ),
							'similar'  => array_values( (array) get_option( 'cic_pathways_similar', [] ) ),
							'pathways' => $pathways,
							'roles'    => $roles,
						]
					);
				},
			]
		);
		// Career Interests (spec 38). ci-person: GET ?who=<login> says what the site holds for one person. POST (JSON) makes
		// or changes one: who (a login, or "new" for a throwaway NetID-style account, deleted by ci-reset), as (student,
		// pending-student: onboarded and awaiting approval, declined, suspended, alumni: through the real conversion,
		// faculty, employer, community: Approved as that kind, signing in at wp-login.php), major, year, picks
		// { pathways: [names], industries: [names] } and share [items], both written straight to the account, perms (an
		// object of feature => bool, written to cic_perm_over; null or {} removes it; spec 62), and tour (the Site tour's
		// setting, cic_site_tour, written as it is; null removes it; spec 50). It answers
		// { id, login, password } (the password only for a throwaway). GET also gives that setting, tour (null when there is
		// none; specs 50 and 62), and perms, cic_perm_over as stored (null when there is none; spec 62).
		$ci_state = function ( WP_User $u ) {
			$stored = (array) get_user_meta( $u->ID, 'cic_career_interests', true );
			$share  = (array) get_user_meta( $u->ID, 'cic_share', true );
			return [
				'id'      => $u->ID,
				'login'   => $u->user_login,
				'kind'    => cic_user_kind( $u->ID ),
				'stored'  => [
					'pathways'   => array_values( array_map( 'intval', (array) ( $stored['pathways'] ?? [] ) ) ),
					'industries' => array_values( array_map( 'intval', (array) ( $stored['industries'] ?? [] ) ) ),
				],
				'shown'   => function_exists( 'cic_ci_names' ) ? cic_ci_names( $u->ID ) : null,
				'asked'   => (bool) get_user_meta( $u->ID, 'cic_ci_asked', true ),
				'share'   => array_values( (array) ( $share['items'] ?? [] ) ),
				'options' => function_exists( 'cic_ci_options' ) ? cic_ci_options() : null,
				'tour'    => metadata_exists( 'user', $u->ID, 'cic_site_tour' ) ? get_user_meta( $u->ID, 'cic_site_tour', true ) : null, // the Site tour's setting (spec 62)
				'perms'   => metadata_exists( 'user', $u->ID, 'cic_perm_over' ) ? get_user_meta( $u->ID, 'cic_perm_over', true ) : null, // their own permissions (spec 62)
			];
		};
		register_rest_route(
			'ci-e2e/v1',
			'/ci-person',
			[
				'methods'             => [ 'GET', 'POST' ],
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $ci_state ) {
					$b    = 'POST' === $r->get_method() ? (array) $r->get_json_params() : [ 'who' => (string) $r['who'] ];
					$pass = '';
					// perms: this person's own permissions (cic_perm_over), feature => bool, as Accounts › Permissions
					// stores them (1 allowed, 0 not); null or {} (no overrides) removes them, back to their group's.
					// Only known features. Checked before anything is written, so a refused call changes nothing.
					$over = null;
					if ( array_key_exists( 'perms', $b ) && null !== $b['perms'] && ! is_array( $b['perms'] ) ) {
						return new WP_Error( 'e2e_bad_perm', 'perms takes an object of known features, or null.', [ 'status' => 400 ] );
					}
					if ( is_array( $b['perms'] ?? null ) ) {
						$known = cic_perm_features();
						$over  = [];
						foreach ( $b['perms'] as $f => $on ) {
							if ( ! isset( $known[ $f ] ) || ! is_bool( $on ) ) {
								return new WP_Error( 'e2e_bad_perm', 'perms takes known features, each true or false.', [ 'status' => 400 ] );
							}
							$over[ $f ] = $on ? 1 : 0;
						}
					}
					if ( 'new' === ( $b['who'] ?? '' ) ) {
						$login = 'ci-tmp-' . strtolower( wp_generate_password( 8, false ) );
						$pass  = 'Tmp-' . wp_generate_password( 12, false ) . '-1!';
						$id    = wp_insert_user(
							[
								'user_login'   => $login,
								'user_email'   => $login . '@illinois.edu',
								'user_pass'    => $pass,
								'role'         => 'ci_student',
								'first_name'   => 'Tmp',
								'last_name'    => $login,
								'display_name' => 'Tmp ' . $login,
							]
						);
						if ( is_wp_error( $id ) ) {
							return $id;
						}
						update_user_meta( $id, 'ci_e2e_tmp', 1 );
						update_user_meta( $id, 'cic_agreed', cic_policy_version() );
						$u = get_userdata( $id );
					} else {
						$u = get_user_by( 'login', (string) ( $b['who'] ?? '' ) );
					}
					if ( ! $u ) {
						return new WP_Error( 'e2e_no_user', 'No such user.', [ 'status' => 404 ] );
					}
					if ( 'GET' === $r->get_method() ) {
						return new WP_REST_Response( $ci_state( $u ) );
					}
					if ( isset( $b['major'] ) ) {
						update_user_meta( $u->ID, 'cic_major', sanitize_key( $b['major'] ) );
						update_user_meta( $u->ID, 'cic_major_other', 'other' === $b['major'] ? 'Studio Art' : '' );
					}
					if ( isset( $b['year'] ) ) {
						update_user_meta( $u->ID, 'cic_grad_year', (int) $b['year'] );
					}
					switch ( (string) ( $b['as'] ?? '' ) ) {
						case 'student':
							$u->set_role( 'ci_student' );
							update_user_meta( $u->ID, 'cic_status', 'approved' );
							break;
						case 'pending-student':
						case 'declined':
						case 'suspended':
							$u->set_role( 'ci_pending' );
							update_user_meta( $u->ID, 'cic_req_role', 'student' );
							update_user_meta( $u->ID, 'cic_onboarded', time() );
							update_user_meta( $u->ID, 'cic_status', 'pending-student' === $b['as'] ? 'pending' : $b['as'] );
							break;
						case 'alumni':
							$p                   = cic_profile( $u->ID );
							$p['personal_email'] = $u->user_login . '@alum-e2e.example';
							update_user_meta( $u->ID, 'cic_profile', $p );
							update_user_meta( $u->ID, 'cic_pemail_ok', $p['personal_email'] );
							$ok = cic_convert_to_alumni( $u->ID, 'e2e' );
							if ( is_wp_error( $ok ) ) {
								return $ok;
							}
							$pass = 'Alum-' . wp_generate_password( 12, false ) . '-1!';
							wp_set_password( $pass, $u->ID );
							update_user_meta( $u->ID, 'cic_email_ok', 1 );
							delete_user_meta( $u->ID, 'cic_ext' ); // like the fixture alumnus: the specs sign in through wp-login.php, which turns partner and alumni sign-ins away
							break;
						case 'faculty':
						case 'employer':
						case 'community':
							// made Approved the way setup.sh makes faculty2 and employer2, and, like the alumni case, a password
							// account with a confirmed email and no cic_ext, so wp-login.php lets it in. The Organization tab
							// needs no cic_org_name: with no linked organization it says Not linked yet.
							$u->set_role( 'ci_' . $b['as'] );
							update_user_meta( $u->ID, 'cic_onboarded', time() );
							update_user_meta( $u->ID, 'cic_status', 'approved' );
							update_user_meta( $u->ID, 'cic_email_ok', time() );
							delete_user_meta( $u->ID, 'cic_ext' );
							cic_record_agreement( $u->ID );
							break;
					}
					if ( array_key_exists( 'perms', $b ) ) { // checked above; like Accounts › Permissions, no overrides deletes the meta
						if ( $over ) {
							update_user_meta( $u->ID, 'cic_perm_over', $over );
						} else {
							delete_user_meta( $u->ID, 'cic_perm_over' );
						}
					}
					if ( isset( $b['picks'] ) ) {
						$o    = cic_ci_options();
						$pick = [];
						foreach ( [ 'pathways', 'industries' ] as $kind ) {
							$pick[ $kind ] = [];
							foreach ( (array) ( $b['picks'][ $kind ] ?? [] ) as $name ) {
								foreach ( $o[ $kind ] as $x ) {
									if ( $x['name'] === $name ) {
										$pick[ $kind ][] = (int) $x['id'];
									}
								}
							}
						}
						update_user_meta( $u->ID, 'cic_career_interests', $pick );
					}
					// tour: the Site tour's setting (cic_site_tour), written as it is; null removes it. Spec 50 marks the
					// tour declined for the accounts it signs in, so their Overview sends no site_tour_offered into its counts.
					if ( array_key_exists( 'tour', $b ) ) {
						if ( is_array( $b['tour'] ) ) {
							update_user_meta( $u->ID, 'cic_site_tour', $b['tour'] );
						} else {
							delete_user_meta( $u->ID, 'cic_site_tour' );
						}
					}
					if ( isset( $b['share'] ) ) {
						update_user_meta(
							$u->ID,
							'cic_share',
							[
								'items'   => array_values( array_map( 'sanitize_key', (array) $b['share'] ) ),
								'at'      => time(),
								'version' => CIC_CONSENT_VERSION,
							]
						);
					}
					clean_user_cache( $u->ID );
					return new WP_REST_Response(
						[
							'id'       => $u->ID,
							'login'    => $u->user_login,
							'password' => $pass,
						]
					);
				},
			]
		);
		// Accounts live or in preview (Settings › Accounts): ?on=1 shows account features to signed-out visitors, ?on=0 is
		// the test site's own state.
		register_rest_route(
			'ci-e2e/v1',
			'/ci-live',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$o         = (array) get_option( 'cic_acct', [] );
					$o['live'] = (int) $r['on'] ? 1 : 0;
					update_option( 'cic_acct', $o );
					return new WP_REST_Response( [ 'live' => $o['live'] ] );
				},
			]
		);
		// Coming Soon mode (Settings › Accounts › Coming soon): POST { on: 1 } turns it on, { on: 0 } off (the test site's
		// own state; spec 56 always turns it off after). { soon }.
		register_rest_route(
			'ci-e2e/v1',
			'/soon',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$o         = (array) get_option( 'cic_acct', [] );
					$o['soon'] = (int) $r['on'] ? 1 : 0;
					update_option( 'cic_acct', $o );
					return new WP_REST_Response( [ 'soon' => (int) ! empty( cic_acct_opts()['soon'] ) ] );
				},
			]
		);
		// Coming Soon mode's routes: every route and method registered under ci/ with no row in cic_soon_rest_routes()
		// (undecided), and every row whose route and method aren't registered (stale), each sorted. { undecided, stale }.
		register_rest_route(
			'ci-e2e/v1',
			'/soon-routes',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () {
					$rows = cic_soon_rest_routes();
					$have = [];
					foreach ( rest_get_server()->get_routes() as $pattern => $handlers ) {
						if ( 0 !== strpos( (string) $pattern, '/ci/' ) ) {
							continue;
						}
						foreach ( (array) $handlers as $h ) {
							foreach ( array_keys( (array) ( $h['methods'] ?? [] ) ) as $m ) {
								$have[ $m . ' ' . $pattern ] = true;
							}
						}
					}
					$undecided = array_keys( array_diff_key( $have, $rows ) );
					$stale     = array_keys( array_diff_key( $rows, $have ) );
					sort( $undecided );
					sort( $stale );
					return new WP_REST_Response(
						[
							'undecided' => $undecided,
							'stale'     => $stale,
						]
					);
				},
			]
		);
		// A route no row decides (its own namespace, which the test site's cic_soon_rest_rule filter doesn't open): closed
		// while Coming Soon mode is on. { ok: true }.
		register_rest_route(
			'ci-e2e-probe/v1',
			'/new',
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => fn() => new WP_REST_Response( [ 'ok' => true ] ),
			]
		);
		// The account soonpend (password soonpend-e2e-Pass1!), made or put back as new: waiting for approval (ci_pending,
		// cic_status pending), not set up yet (no cic_onboarded, major or year), signed out everywhere. { id }.
		register_rest_route(
			'ci-e2e/v1',
			'/soon-pending',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					$u  = get_user_by( 'login', 'soonpend' );
					$id = $u ? $u->ID : wp_insert_user(
						[
							'user_login'   => 'soonpend',
							'user_email'   => 'soonpend@illinois.edu',
							'user_pass'    => 'soonpend-e2e-Pass1!',
							'role'         => 'ci_pending',
							'first_name'   => 'Sonny',
							'last_name'    => 'Pending',
							'display_name' => 'Sonny Pending',
						]
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					wp_set_password( 'soonpend-e2e-Pass1!', $id ); // also ends its sessions
					foreach ( [ 'cic_onboarded', 'cic_major', 'cic_major_other', 'cic_grad_year', 'cic_req_role', 'cic_ci_asked', 'cic_career_interests' ] as $k ) {
						delete_user_meta( $id, $k );
					}
					get_userdata( $id )->set_role( 'ci_pending' );
					update_user_meta( $id, 'cic_status', 'pending' );
					clean_user_cache( $id );
					return new WP_REST_Response( [ 'id' => (int) $id ] );
				},
			]
		);
		// The three fixture students tick nothing, share nothing and were never asked; every throwaway account is deleted.
		register_rest_route(
			'ci-e2e/v1',
			'/ci-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					require_once ABSPATH . 'wp-admin/includes/user.php';
					foreach ( [ 'student', 'student2', 'student3' ] as $login ) {
						$u = get_user_by( 'login', $login );
						if ( $u ) {
							delete_user_meta( $u->ID, 'cic_career_interests' );
							delete_user_meta( $u->ID, 'cic_ci_asked' );
							delete_user_meta( $u->ID, 'cic_share' );
						}
					}
					$gone = 0;
					foreach ( get_users(
						[
							'meta_key' => 'ci_e2e_tmp',
							'fields'   => 'ID',
						]
					) as $id ) {
						wp_delete_user( (int) $id );
						++$gone;
					}
					return new WP_REST_Response( [ 'deleted' => $gone ] );
				},
			]
		);
		// Pathway and Industry pages (spec 39). pp-state: every Pathway and Industry with its page switch and address.
		// pp-set (JSON { kind: "pathways"|"industries", name, fields?, title?, status? }) saves one the way its edit screen
		// does (each field through cic_clean_field(), then the address step), creating it when the name is new.
		// pp-reset turns every page off and clears what the tests wrote and made.
		$pp_type = [
			'pathways'   => 'ci_pathway',
			'industries' => 'ci_industry',
		];
		$pp_row  = function ( WP_Post $p ) {
			return [
				'id'     => $p->ID,
				'kind'   => 'ci_pathway' === $p->post_type ? 'pathways' : 'industries',
				'name'   => cic_pathway_name( $p->post_title ),
				'status' => $p->post_status,
				'page'   => (bool) get_post_meta( $p->ID, 'ci_page', true ),
				'slug'   => (string) get_post_meta( $p->ID, 'ci_slug_set', true ),
				'old'    => array_values( (array) ( get_post_meta( $p->ID, 'ci_old_slugs', true ) ?: [] ) ),
				'url'    => function_exists( 'cic_pp_url' ) ? cic_pp_url( $p->ID ) : null,
			];
		};
		$pp_all  = fn( $type ) => get_posts(
			[
				'post_type'   => $type,
				'post_status' => [ 'publish', 'draft', 'trash' ],
				'numberposts' => -1,
				'orderby'     => [
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				],
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/pp-state',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () use ( $pp_all, $pp_row ) {
					return new WP_REST_Response( array_map( $pp_row, array_merge( $pp_all( 'ci_pathway' ), $pp_all( 'ci_industry' ) ) ) );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/pp-set',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $pp_all, $pp_row, $pp_type ) {
					$b    = (array) $r->get_json_params();
					$type = $pp_type[ (string) ( $b['kind'] ?? '' ) ] ?? '';
					if ( ! $type ) {
						return new WP_Error( 'e2e_kind', 'kind is pathways or industries.', [ 'status' => 400 ] );
					}
					$id = 0;
					foreach ( $pp_all( $type ) as $p ) {
						if ( cic_pathway_name( $p->post_title ) === (string) $b['name'] ) {
							$id = $p->ID;
						}
					}
					if ( ! $id ) {
						$id = wp_insert_post(
							[
								'post_type'   => $type,
								'post_title'  => wp_slash( (string) $b['name'] ),
								'post_status' => 'publish',
								'menu_order'  => 900,
							]
						);
						wp_set_object_terms( $id, [ 'gd' ], 'ci_major' );
						update_post_meta( $id, 'ci_e2e_pp', 1 );
					}
					foreach ( (array) ( $b['fields'] ?? [] ) as $k => $v ) {
						$f = cic_fields()[ $type ][ $k ] ?? null;
						if ( $f ) {
							update_post_meta( $id, 'ci_' . $k, cic_clean_field( $f, $v ) );
						}
					}
					if ( isset( $b['title'] ) ) {
						wp_update_post(
							[
								'ID'         => $id,
								'post_title' => wp_slash( (string) $b['title'] ),
							]
						);
					}
					if ( 'trash' === ( $b['status'] ?? '' ) ) {
						wp_trash_post( $id );
					} elseif ( isset( $b['status'] ) ) {
						wp_update_post(
							[
								'ID'          => $id,
								'post_status' => sanitize_key( $b['status'] ),
							]
						);
					}
					if ( function_exists( 'cic_pp_settle' ) ) {
						cic_pp_settle( $id );
					}
					if ( function_exists( 'cic_pp_links_changed' ) ) {
						cic_pp_links_changed( $id );
					}
					cic_bust_site_data();
					return new WP_REST_Response( $pp_row( get_post( $id ) ) );
				},
			]
		);
		// pp-link (JSON { role, industries: [names], level? }): a Role Title's Related industries (and level), which the
		// shipped data leaves empty. pp-orgs (JSON { industry, clear? }): five Organizations around one Industry,
		// two that belong on its page and three that must not appear; clear deletes them.
		register_rest_route(
			'ci-e2e/v1',
			'/pp-link',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$b   = (array) $r->get_json_params();
					$ids = [];
					foreach ( cic_q( 'ci_industry' ) as $p ) {
						if ( in_array( $p->post_title, (array) ( $b['industries'] ?? [] ), true ) ) {
							$ids[] = $p->ID;
						}
					}
					$n = 0;
					foreach ( cic_q( 'ci_role' ) as $p ) {
						if ( $p->post_title === (string) $b['role'] ) {
							update_post_meta( $p->ID, 'ci_industries', $ids );
							update_post_meta( $p->ID, 'ci_level', (string) ( $b['level'] ?? '' ) );
							++$n;
						}
					}
					cic_bust_site_data();
					return new WP_REST_Response(
						[
							'roles'      => $n,
							'industries' => count( $ids ),
						]
					);
				},
			]
		);
		$pp_orgs_clear = function () {
			foreach ( get_posts(
				[
					'post_type'   => 'ci_org',
					'post_status' => 'any',
					'numberposts' => -1,
					'meta_key'    => 'ci_e2e_pp',
					'fields'      => 'ids',
				]
			) as $oid ) {
				wp_delete_post( $oid, true );
			}
		};
		register_rest_route(
			'ci-e2e/v1',
			'/pp-orgs',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $pp_orgs_clear ) {
					$b = (array) $r->get_json_params();
					$pp_orgs_clear();
					if ( ! empty( $b['clear'] ) ) {
						cic_bust_site_data();
						return new WP_REST_Response( [ 'cleared' => true ] );
					}
					$in    = 0;
					$other = 0;
					foreach ( cic_q( 'ci_industry' ) as $p ) {
						if ( $p->post_title === (string) $b['industry'] ) {
							$in = $p->ID;
						} elseif ( ! $other ) {
							$other = $p->ID;
						}
					}
					// name => [ Listed, its Industry, published ]
					foreach ( [
						'PP Shown B'    => [ true, $in, true ],
						'PP Shown A'    => [ true, $in, true ],
						'PP Not listed' => [ false, $in, true ],
						'PP Draft'      => [ true, $in, false ],
						'PP Elsewhere'  => [ true, $other, true ],
					] as $name => [ $listed, $ind, $pub ] ) {
						$oid = cic_org_create( $name, 'employer' );
						update_post_meta( $oid, 'ci_e2e_pp', 1 );
						update_post_meta( $oid, 'cic_org_industries', [ $ind ] );
						if ( $listed ) {
							update_post_meta( $oid, 'cic_org_listed', time() );
						}
						if ( ! $pub ) {
							wp_update_post(
								[
									'ID'          => $oid,
									'post_status' => 'draft',
								]
							);
						}
					}
					cic_bust_site_data();
					return new WP_REST_Response(
						[
							'shown'  => [ 'PP Shown A', 'PP Shown B' ],
							'hidden' => [ 'PP Not listed', 'PP Draft', 'PP Elsewhere' ],
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/pp-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () use ( $pp_all, $pp_orgs_clear ) {
					$pp_orgs_clear();
					$n = 0;
					foreach ( array_merge( $pp_all( 'ci_pathway' ), $pp_all( 'ci_industry' ) ) as $p ) {
						if ( get_post_meta( $p->ID, 'ci_e2e_pp', true ) ) {
							wp_delete_post( $p->ID, true );
							++$n;
							continue;
						}
						foreach ( [ 'ci_page', 'ci_slug', 'ci_slug_set', 'ci_old_slugs', 'ci_summary', 'ci_work', 'ci_skills', 'ci_about', 'ci_blurb' ] as $k ) {
							delete_post_meta( $p->ID, $k );
						}
						if ( 'publish' !== $p->post_status ) {
							if ( 'trash' === $p->post_status ) {
								wp_untrash_post( $p->ID );
							}
							wp_update_post(
								[
									'ID'          => $p->ID,
									'post_status' => 'publish',
								]
							);
						}
					}
					foreach ( get_posts(
						[
							'post_type'   => 'ci_role',
							'post_status' => 'any',
							'numberposts' => -1,
							'fields'      => 'ids',
						]
					) as $rid ) {
						delete_post_meta( $rid, 'ci_industries' );
						delete_post_meta( $rid, 'ci_level' );
					}
					cic_bust_site_data();
					return new WP_REST_Response( [ 'deleted' => $n ] );
				},
			]
		);
		// Page snapshots of the pages ?views= (comma-separated ci_pages keys): GET says each one's state; POST gives each a
		// fresh made-up snapshot, keeping what it had; POST ?restore=1 puts back what they had.
		register_rest_route(
			'ci-e2e/v1',
			'/snap-fake',
			[
				'methods'             => [ 'GET', 'POST' ],
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$ids = (array) get_option( 'ci_pages', [] );
					$out = [];
					foreach ( array_filter( explode( ',', (string) $r['views'] ) ) as $v ) {
						$id = (int) ( $ids[ $v ] ?? 0 );
						if ( ! $id ) {
							continue;
						}
						if ( 'POST' === $r->get_method() ) {
							$keep = (array) get_option( 'ci_e2e_snap_keep', [] );
							// the snapshot itself is in its own post (ci_snapshot_put(), P3); its record is post meta
							if ( $r['restore'] ) {
								ci_snapshot_delete( $id );
								if ( ! empty( $keep[ $id ]['snap'] ) ) {
									ci_snapshot_put( $id, $keep[ $id ]['snap'] );
								}
								delete_post_meta( $id, CI_SNAP_INFO );
								if ( isset( $keep[ $id ][ CI_SNAP_INFO ] ) && '' !== $keep[ $id ][ CI_SNAP_INFO ] ) {
									update_post_meta( $id, CI_SNAP_INFO, wp_slash( $keep[ $id ][ CI_SNAP_INFO ] ) );
								}
								unset( $keep[ $id ] );
							} else {
								if ( ! isset( $keep[ $id ] ) ) {
									$keep[ $id ] = [
										'snap'       => ci_snapshot_get( $id ),
										CI_SNAP_INFO => get_post_meta( $id, CI_SNAP_INFO, true ),
									];
								}
								$sig = ci_snapshot_sig( $id );
								ci_snapshot_put( $id, [ 'html' => '<p>Old cards</p>', 'mounts' => [], 'sig' => $sig, 'v' => CI_THEME_VERSION, 'at' => time() ] );
								update_post_meta( $id, CI_SNAP_INFO, [ 'sig' => $sig, 'v' => CI_THEME_VERSION, 'at' => time() ] );
							}
							update_option( 'ci_e2e_snap_keep', $keep, false );
						}
						$out[ $v ] = ci_snapshot_state( $id );
					}
					return new WP_REST_Response( $out );
				},
			]
		);
		// Every cic_org_* meta and the logo of the organization named ?name= (the first, if several).
		register_rest_route(
			'ci-e2e/v1',
			'/org-meta',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $org_meta ) {
					$o = get_page_by_title( (string) $r['name'], OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					return $o ? new WP_REST_Response( (object) $org_meta( (int) $o->ID ) ) : new WP_Error( 'e2e_no_org', 'No such organization.', [ 'status' => 404 ] );
				},
			]
		);
		// The ids of every organization named ?name= exactly, in any status.
		register_rest_route(
			'ci-e2e/v1',
			'/org-find',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => fn( WP_REST_Request $r ) => new WP_REST_Response(
					[
						'ids' => array_map(
							'intval',
							get_posts(
								[
									'post_type'   => 'ci_org',
									'post_status' => 'any',
									'numberposts' => -1,
									'fields'      => 'ids',
									'title'       => (string) $r['name'],
								]
							)
						),
					]
				),
			]
		);
		// A dated activity row for the organization named ?name=: ?what=job|expo|reviewer, ?days_ago=N. The reviewer is
		// one of its approved Members. org-reset removes what this made.
		register_rest_route(
			'ci-e2e/v1',
			'/org-activity',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$o = get_page_by_title( (string) $r['name'], OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					if ( ! $o ) {
						return new WP_Error( 'e2e_no_org', 'No such organization.', [ 'status' => 404 ] );
					}
					$oid  = (int) $o->ID;
					$what = (string) $r['what'];
					$ts   = time() - (int) $r['days_ago'] * DAY_IN_SECONDS;
					$key  = "e2e-org-$oid-" . wp_generate_password( 8, false );
					if ( 'job' === $what ) {
						$jid = wp_insert_post(
							[
								'post_type'   => 'ci_job_sub',
								'post_status' => 'private',
								'post_title'  => 'E2E org activity job',
								'meta_input'  => [
									'cic_org'              => $oid,
									'cic_live_at'          => $ts,
									'cic_e2e_org_activity' => $oid,
								],
							]
						);
						return new WP_REST_Response( [ 'id' => (int) $jid ] );
					}
					if ( 'expo' === $what ) {
						$now = current_time( 'mysql', true );
						// phpcs:disable WordPress.DB.DirectDatabaseQuery
						if ( false === $wpdb->insert(
							cic_expo_tables()['expos'],
							[
								'title'    => $key,
								'start_ts' => $ts,
								'end_ts'   => $ts + 6 * HOUR_IN_SECONDS,
								'intro'    => '',
								'status'   => 'published',
								'settings' => '',
								'created'  => $now,
								'updated'  => $now,
							]
						) ) {
							return ci_e2e_db_error();
						}
						$eid = (int) $wpdb->insert_id;
						if ( false === $wpdb->insert(
							cic_expo_tables()['regs'],
							[
								'expo_id' => $eid,
								'org_id'  => $oid,
								'status'  => 'confirmed',
								'note'    => '',
								'created' => $now,
								'updated' => $now,
							]
						) ) {
							return ci_e2e_db_error();
						}
						// phpcs:enable
						return new WP_REST_Response( [ 'id' => $eid ] );
					}
					if ( 'reviewer' === $what ) {
						$uid = 0;
						foreach ( cic_org_members( $oid ) as $m ) {
							if ( 'approved' === cic_user_status( $m ) ) {
								$uid = (int) $m->ID;
								break;
							}
						}
						if ( ! $uid ) {
							return new WP_Error( 'e2e_no_member', 'No approved Member.', [ 'status' => 400 ] );
						}
						$now = current_time( 'mysql', true );
						$eid = md5( $key );
						// phpcs:disable WordPress.DB.DirectDatabaseQuery
						if ( false === $wpdb->insert(
							cic_rev_tables()['events'],
							[
								'id'       => $eid,
								'uid'      => $key,
								'slug'     => $key,
								'title'    => 'E2E org activity review',
								'start_ts' => $ts,
								'end_ts'   => $ts + HOUR_IN_SECONDS,
								'status'   => 'active',
								'settings' => '',
								'zoom'     => '',
								'descr'    => '',
								'created'  => $now,
								'updated'  => $now,
							]
						) ) {
							return ci_e2e_db_error();
						}
						if ( false === $wpdb->insert(
							cic_rev_tables()['reviewers'],
							[
								'event_id' => $eid,
								'user_id'  => $uid,
								'status'   => 'approved',
								'bio'      => '',
								'areas'    => '',
								'slots'    => '',
							]
						) ) {
							return ci_e2e_db_error();
						}
						// phpcs:enable
						return new WP_REST_Response( [ 'id' => $eid ] );
					}
					return new WP_Error( 'e2e_what', 'what= is job, expo or reviewer.', [ 'status' => 400 ] );
				},
			]
		);
		// Spec 40 (pay on submitted jobs). job-pay-old: a job for employer2's Organization, titled ?title=, made the way jobs
		// were before pay was required (the old pay line only, no figures), live or, with ?status=pending, waiting in the review
		// queue. job-pay-approve: approve the pending job
		// ?id= as the review queue does. job-pay-reset: delete the jobs these made or approved.
		register_rest_route(
			'ci-e2e/v1',
			'/job-pay-old',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u = get_user_by( 'login', 'employer2' );
					if ( ! $u ) {
						return new WP_Error( 'e2e_no_user', 'No employer2.', [ 'status' => 404 ] );
					}
					$pending = 'pending' === (string) $r['status'];
					$jid     = wp_insert_post(
						[
							'post_type'   => 'ci_job_sub',
							'post_status' => 'private',
							'post_title'  => sanitize_text_field( (string) $r['title'] ),
							'meta_input'  => [
								'cic_company'     => 'Acme Labs',
								'cic_location'    => 'Chicago, IL',
								'cic_region'      => 'Chicago area',
								'cic_program'     => 'Industrial Design',
								'cic_type'        => 'Internship',
								'cic_term'        => 'Summer 2027',
								'cic_pay'         => '$18/hr',
								'cic_link'        => 'https://example.com/old-job',
								'cic_note'        => '',
								'cic_apply_by'    => '',
								'cic_by'          => (int) $u->ID,
								'cic_org'         => cic_user_org( $u->ID ),
								'cic_status'      => $pending ? 'pending' : 'live',
								'cic_live_at'     => $pending ? '' : time(),
								'cic_e2e_job_pay' => 1,
							],
						],
						true
					);
					return is_wp_error( $jid ) ? $jid : new WP_REST_Response( [ 'id' => (int) $jid ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/job-pay-approve',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$jid = absint( $r['id'] );
					if ( get_post_type( $jid ) !== 'ci_job_sub' ) {
						return new WP_Error( 'e2e_no_job', 'No such job.', [ 'status' => 404 ] );
					}
					update_post_meta( $jid, 'cic_e2e_job_pay', 1 ); // job-pay-reset deletes it
					$done = cic_sub_decide( $jid, true, '', [] );
					return is_wp_error( $done ) ? $done : new WP_REST_Response( [ 'id' => $jid ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/job-pay-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$ids = get_posts(
						[
							'post_type'   => 'ci_job_sub',
							'post_status' => 'any',
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'cic_e2e_job_pay',
						]
					);
					// and one the spec submitted but a failed run left unapproved (its titles start so)
					$ids = array_unique( array_merge( $ids, array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_job_sub' AND post_title LIKE %s", $wpdb->esc_like( 'E2E job pay ' ) . '%' ) ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					foreach ( $ids as $jid ) {
						wp_delete_post( $jid, true );
					}
					delete_transient( 'cic_jobsub_public' );
					return new WP_REST_Response( [ 'deleted' => count( $ids ) ] );
				},
			]
		);
		// Spec 41 (relationships). rel-reset: the module switch back to its default (option deleted) and Manage relationships
		// taken from everyone; also every Organization and account rel-org and rel-link made (meta cic_e2e_rel).
		// rel-state: { on, managers: [logins of everyone with the meta] }.
		register_rest_route(
			'ci-e2e/v1',
			'/rel-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					delete_option( 'cic_rel_on' );
					delete_metadata( 'user', 0, 'cic_rel_manage', '', true );
					$made = get_posts(
						[
							'post_type'   => 'ci_org',
							'post_status' => array_keys( get_post_stati() ),
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'cic_e2e_rel', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						]
					);
					foreach ( $made as $id ) {
						$wpdb->delete( cic_expo_tables()['regs'], [ 'org_id' => $id ] ); // a Table Registration rel-reg made
						$wpdb->delete( cic_expo_tables()['reps'], [ 'email' => 'rel-rep@example.com' ] ); // and its Representative
						wp_delete_post( $id, true );
					}
					foreach ( (array) $wpdb->get_col( 'SELECT id FROM ' . cic_expo_tables()['items'] . " WHERE title = 'E2E Rel Talk'" ) as $item ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$wpdb->delete( cic_expo_tables()['people'], [ 'item_id' => (int) $item ] );
						$wpdb->delete( cic_expo_tables()['items'], [ 'id' => (int) $item ] );
					}
					require_once ABSPATH . 'wp-admin/includes/user.php';
					$accts = get_users(
						[
							'meta_key' => 'cic_e2e_rel', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'fields'   => 'ID',
						]
					);
					foreach ( $accts as $uid ) {
						wp_delete_user( (int) $uid );
					}
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/rel-state',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () {
					$m = get_users(
						[
							'meta_key'   => 'cic_rel_manage', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
							'fields'     => [ 'user_login' ],
						]
					);
					$l = wp_list_pluck( $m, 'user_login' );
					sort( $l );
					return new WP_REST_Response(
						[
							'on'       => cic_rel_on(),
							'managers' => $l,
						]
					);
				},
			]
		);
		// rel-org POST { name, type? (community), level?, relationship?, listed?, strip?, industry?, status? }: a ci_org marked cic_e2e_rel (rel-reset
		// deletes it), fields written with update_post_meta so the Relationship hooks run; { id }. rel-org GET ?id=:
		// { stored, relationship, level }. rel-link POST { id, user? (login) }: cic_org_link(), with a throwaway
		// account (rel-reset deletes it) when no login is given; { user }. rel-upgrade POST { ids }:
		// takes those Organizations' Relationship away and cic_rel_v too (left at 1 with again), runs cic_rel_upgrade();
		// { v, logged: how many rel_upgrade rows the activity log has }. rel-level POST { id, level }: writes or deletes the level.
		register_rest_route(
			'ci-e2e/v1',
			'/rel-org',
			[
				[
					'methods'             => 'POST',
					'permission_callback' => $open,
					'callback'            => function ( WP_REST_Request $r ) {
						$id = wp_insert_post(
							[
								'post_type'   => 'ci_org',
								'post_status' => in_array( $r['status'], [ 'draft', 'trash' ], true ) ? $r['status'] : 'publish',
								'post_title'  => sanitize_text_field( (string) $r['name'] ),
							]
						);
						update_post_meta( $id, 'cic_e2e_rel', 1 );
						update_post_meta( $id, 'cic_type', 'community' === $r['type'] ? 'community' : 'employer' );
						if ( null !== $r['relationship'] ) {
							update_post_meta( $id, 'cic_relationship', sanitize_key( (string) $r['relationship'] ) );
						}
						if ( $r['level'] ) {
							update_post_meta( $id, 'cic_org_level', sanitize_text_field( (string) $r['level'] ) );
						}
						if ( $r['listed'] ) {
							update_post_meta( $id, 'cic_org_listed', 1 );
						}
						if ( $r['strip'] ) {
							update_post_meta( $id, 'cic_org_strip', 1 );
						}
						if ( $r['industry'] ) {
							update_post_meta( $id, 'cic_org_industries', [ (int) $r['industry'] ] );
						}
						cic_bust_site_data();
						return new WP_REST_Response( [ 'id' => $id ] );
					},
				],
				[
					'methods'             => 'GET',
					'permission_callback' => $open,
					'callback'            => function ( WP_REST_Request $r ) {
						$id = (int) $r['id'];
						clean_post_cache( $id );
						return new WP_REST_Response(
							[
								'stored'       => (string) get_post_meta( $id, 'cic_relationship', true ),
								'relationship' => cic_org_relationship( $id ),
								'level'        => (string) get_post_meta( $id, 'cic_org_level', true ),
							]
						);
					},
				],
			]
		);
		// rel-set POST { id, value }: the Relationship through cic_rel_set(), as staff's save does (logs, and clears the
		// site data and the Expo's front cache when Prospect is entered or left); { changed }.
		// rel-reg POST { id, rep? }: a confirmed Table Registration (with rep, a Representative without an account, presenting in a published Talk, 'E2E Rel Talk') for that Organization at the current Expo (rel-reset deletes it); { reg }.
		register_rest_route(
			'ci-e2e/v1',
			'/rel-set',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					return new WP_REST_Response( [ 'changed' => cic_rel_set( (int) $r['id'], (string) $r['value'] ) ] );
				},
			]
		);
		// rel-role POST { role }: a throwaway Administrator (marked cic_e2e_rel, rel-reset deletes it) given Manage relationships; { id }.
		// rel-role POST { id, role }: sets that account's role with set_role(); { manage: its cic_rel_manage, can: cic_rel_can() for it }.
		register_rest_route(
			'ci-e2e/v1',
			'/rel-role',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$role = in_array( $r['role'], [ 'administrator', 'subscriber' ], true ) ? $r['role'] : 'subscriber';
					$id   = (int) $r['id'];
					if ( ! $id ) {
						$id = wp_insert_user(
							[
								'user_login' => 'e2e-rel-admin-' . wp_generate_password( 6, false ),
								'user_pass'  => wp_generate_password( 20 ),
								'user_email' => 'e2e-rel-admin-' . wp_generate_password( 6, false ) . '@example.com',
								'role'       => 'administrator',
							]
						);
						if ( is_wp_error( $id ) ) {
							return $id;
						}
						update_user_meta( $id, 'cic_e2e_rel', 1 );
						cic_rel_set_permission( $id, true );
						return new WP_REST_Response( [ 'id' => $id ] );
					}
					( new WP_User( $id ) )->set_role( $role );
					return new WP_REST_Response(
						[
							'manage' => (string) get_user_meta( $id, 'cic_rel_manage', true ),
							'can'    => cic_rel_can( $id ),
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/rel-reg',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$expo = cic_expo_current();
					if ( ! $expo ) {
						return new WP_Error( 'e2e_no_expo', 'No Expo.', [ 'status' => 404 ] );
					}
					$now = current_time( 'mysql', true );
					$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_expo_tables()['regs'],
						[
							'expo_id'     => $expo['id'],
							'org_id'      => (int) $r['id'],
							'status'      => 'confirmed',
							'looking'     => 'Rel interns',
							'disciplines' => 'id',
							'note'        => '',
							'created'     => $now,
							'updated'     => $now,
						]
					);
					$reg = (int) $wpdb->insert_id;
					if ( $r['rep'] ) { // ?rep=1: a Representative with no account, shown in a published Talk of the Program
						$wpdb->insert(
							cic_expo_tables()['reps'],
							[
								'reg_id' => $reg,
								'name'   => 'Rel Rep',
								'email'  => 'rel-rep@example.com',
							]
						);
						$item = cic_expo_item_save(
							$expo['id'],
							[
								'format' => 'talk',
								'title'  => 'E2E Rel Talk',
								'status' => 'published',
							]
						);
						if ( ! is_wp_error( $item ) ) {
							$wpdb->insert(
								cic_expo_tables()['people'],
								[
									'item_id' => $item,
									'name'    => 'Rel Rep',
									'email'   => 'rel-rep@example.com',
									'role'    => 'presenter',
									'status'  => 'accepted',
									'pool'    => 'rep',
								]
							);
						}
					}
					cic_expo_front_bust();
					return new WP_REST_Response( [ 'reg' => $reg ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/rel-level',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( $r['level'] ) {
						update_post_meta( $id, 'cic_org_level', sanitize_text_field( (string) $r['level'] ) );
					} else {
						delete_post_meta( $id, 'cic_org_level' );
					}
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// rel-mark POST { id }: marks an Organization made on the screen (cic_e2e_rel), so rel-reset deletes it.
		register_rest_route(
			'ci-e2e/v1',
			'/rel-mark',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					update_post_meta( (int) $r['id'], 'cic_e2e_rel', 1 );
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/rel-link',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					if ( $r['user'] ) {
						$u = get_user_by( 'login', (string) $r['user'] );
					} else { // a throwaway account, so no fixture leaves its own organization; rel-reset deletes it
						$uid = wp_insert_user(
							[
								'user_login' => 'e2erel' . wp_rand( 100000, 999999 ),
								'user_email' => 'e2erel' . wp_rand( 100000, 999999 ) . '@example.com',
								'user_pass'  => wp_generate_password(),
								'role'       => 'ci_employer',
							]
						);
						update_user_meta( $uid, 'cic_e2e_rel', 1 );
						if ( $r['ext'] ) {
							update_user_meta( $uid, 'cic_ext', 1 ); // a partner account, as one made through Join is
						}
						$u = get_userdata( $uid );
					}
					if ( ! $u ) {
						return new WP_REST_Response( [ 'ok' => false ], 404 );
					}
					cic_org_link( $u->ID, (int) $r['id'] );
					return new WP_REST_Response( [ 'user' => $u->user_login ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/rel-upgrade',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					foreach ( (array) $r['ids'] as $id ) {
						delete_post_meta( (int) $id, 'cic_relationship' );
					}
					if ( $r['again'] ) {
						update_option( 'cic_rel_v', 1 );
					} else {
						delete_option( 'cic_rel_v' );
					}
					cic_rel_upgrade();
					global $wpdb;
					return new WP_REST_Response(
						[
							'v'      => (int) get_option( 'cic_rel_v', 0 ),
							'logged' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . cic_acct_tables()['log'] . " WHERE action = 'rel_upgrade'" ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						]
					);
				},
			]
		);
		// Spec 42 (Contacts). contact-reset POST: deletes every Contact contact-make made (meta cic_e2e_contact) or named "E2E Contact" and its Tags, the
		// test Organizations (contact-org, trashed ones too), the accounts contact-account made (user meta cic_e2e_contact), the
		// told list (cic_contact_told), the admin's Manage relationships and the module switch (back to on). contact-make
		// POST { name, email?, phone?, class_year?, org?, tags?, status? (publish) }: a ci_contact marked cic_e2e_contact, its fields
		// through cic_contact_clean() and cic_contact_save_fields(), its Tags with wp_set_object_terms(); { id }, or 400 with
		// the refusals. contact GET ?id=: cic_contact_get().
		register_rest_route(
			'ci-e2e/v1',
			'/contact-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					$made = get_posts(
						[
							'post_type'   => 'ci_contact',
							'post_status' => array_keys( get_post_stati() ),
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'cic_e2e_contact', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						]
					);
					// a Contact made through the screen and not yet marked (a run that stopped early) is found by its name
					$named = get_posts(
						[
							'post_type'   => 'ci_contact',
							'post_status' => array_keys( get_post_stati() ),
							'numberposts' => -1,
							'fields'      => 'ids',
							's'           => 'E2E Contact',
						]
					);
					$made  = array_values( array_unique( array_merge( $made, $named ) ) );
					foreach ( $made as $id ) {
						$tags = wp_get_object_terms( $id, 'ci_contact_tag', [ 'fields' => 'ids' ] );
						wp_delete_post( $id, true );
						foreach ( is_wp_error( $tags ) ? [] : $tags as $t ) {
							wp_delete_term( (int) $t, 'ci_contact_tag' );
						}
					}
					$orgs = get_posts(
						[
							'post_type'   => 'ci_org',
							'post_status' => array_keys( get_post_stati() ), // the trash too: a test trashes one
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'cic_e2e_contact_org', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						]
					);
					foreach ( $orgs as $oid ) {
						wp_delete_post( $oid, true );
					}
					require_once ABSPATH . 'wp-admin/includes/user.php';
					foreach ( get_users(
						[
							'meta_key' => 'cic_e2e_contact', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'fields'   => 'ID',
						]
					) as $uid ) {
						wp_delete_user( (int) $uid );
					}
					global $wpdb;
					$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . cic_acct_tables()['invites'] . ' WHERE email LIKE %s', 'e2e.invitee%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
					delete_option( 'cic_contact_told' );
					delete_option( 'cic_rel_on' );
					$admin = get_user_by( 'login', 'admin' );
					if ( $admin ) {
						delete_user_meta( $admin->ID, 'cic_rel_manage' );
					}
					return new WP_REST_Response( [ 'deleted' => count( $made ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/contact-make',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$in = [];
					foreach ( [ 'email', 'phone', 'class_year', 'org' ] as $k ) {
						if ( null !== $r[ $k ] ) {
							$in[ $k ] = (string) $r[ $k ];
						}
					}
					[ $fields, $errors ] = cic_contact_clean( $in, [], (int) wp_date( 'Y' ) );
					if ( $errors ) {
						return new WP_REST_Response( [ 'errors' => $errors ], 400 );
					}
					$id = wp_insert_post(
						[
							'post_type'   => 'ci_contact',
							'post_title'  => sanitize_text_field( (string) $r['name'] ),
							'post_status' => in_array( $r['status'], [ 'publish', 'draft', 'pending', 'private', 'trash' ], true ) ? $r['status'] : 'publish',
						],
						true
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					update_post_meta( $id, 'cic_e2e_contact', 1 );
					cic_contact_save_fields( $id, $fields );
					if ( $r['tags'] ) {
						wp_set_object_terms( $id, array_map( 'sanitize_text_field', (array) $r['tags'] ), 'ci_contact_tag' );
					}
					return new WP_REST_Response( [ 'id' => $id ] );
				},
			]
		);
		// contact-org POST { title }: a published ci_org marked cic_e2e_contact_org (contact-reset deletes it); { id }.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-org',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = wp_insert_post(
						[
							'post_type'   => 'ci_org',
							'post_title'  => sanitize_text_field( (string) $r['title'] ),
							'post_status' => 'publish',
						],
						true
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					update_post_meta( $id, 'cic_e2e_contact_org', 1 );
					return new WP_REST_Response( [ 'id' => $id ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/contact',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					return new WP_REST_Response( cic_contact_get( (int) $r['id'] ) );
				},
			]
		);
		// contact-account POST { email, name, kind: alumni|employer|student, status? (approved|pending), req_role?,
		// class_year?, program?, title?, phone?, password? }: an account marked cic_e2e_contact (contact-reset deletes it).
		// Its meta is written first and its role last, so set_user_role runs as approval does: the kind's role when
		// approved, ci_pending (with cic_req_role) when pending. { id, login }.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-account',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$kind  = in_array( $r['kind'], [ 'alumni', 'employer', 'student' ], true ) ? (string) $r['kind'] : 'alumni';
					$email = sanitize_email( (string) $r['email'] );
					$login = 'e2e-contact-' . substr( md5( $email ), 0, 10 );
					$id    = wp_insert_user(
						[
							'user_login'   => $login,
							'user_email'   => $email,
							'user_pass'    => (string) ( $r['password'] ?: wp_generate_password( 20 ) ),
							'display_name' => sanitize_text_field( (string) $r['name'] ),
							'role'         => '',
						]
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					update_user_meta( $id, 'cic_e2e_contact', 1 );
					// no cic_ext, as alum2: wp-login.php's form (formLogin) signs it in; external accounts must use /sign-in/
					update_user_meta( $id, 'cic_onboarded', time() ); // signs in straight to the dashboard, as alum2 does
					if ( function_exists( 'cic_record_agreement' ) ) {
						cic_record_agreement( $id );
					}
					if ( $r['title'] ) {
						update_user_meta( $id, 'cic_title', sanitize_text_field( (string) $r['title'] ) );
					}
					if ( $r['phone'] ) {
						update_user_meta( $id, 'cic_profile', [ 'phone' => sanitize_text_field( (string) $r['phone'] ) ] );
					}
					if ( 'alumni' === $kind ) {
						update_user_meta( $id, 'cic_alum_year', (int) $r['class_year'] );
						update_user_meta( $id, 'cic_alum_program', (string) ( $r['program'] ?: 'gd' ) );
					}
					if ( 'student' === $kind ) {
						update_user_meta( $id, 'cic_grad_year', (int) wp_date( 'Y' ) );
						update_user_meta( $id, 'cic_major', (string) ( $r['program'] ?: 'gd' ) );
					}
					$u = get_userdata( $id );
					if ( 'pending' === $r['status'] ) {
						update_user_meta( $id, 'cic_req_role', (string) ( $r['req_role'] ?: $kind ) );
						update_user_meta( $id, 'cic_status', 'pending' );
						$u->set_role( 'ci_pending' );
					} else {
						update_user_meta( $id, 'cic_status', 'approved' );
						$u->set_role( 'ci_' . $kind );
					}
					return new WP_REST_Response(
						[
							'id'    => $id,
							'login' => $login,
						]
					);
				},
			]
		);
		// contact-convert POST { id }: confirms the student's personal email (their user_email) and runs the June
		// conversion, cic_convert_to_alumni(). { ok } or the WP_Error.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-convert',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					$u  = get_userdata( $id );
					if ( ! $u ) {
						return new WP_REST_Response( [ 'ok' => false ], 404 );
					}
					$p                   = cic_profile( $id );
					$p['personal_email'] = strtolower( (string) $u->user_email );
					update_user_meta( $id, 'cic_profile', $p );
					update_user_meta( $id, 'cic_pemail_ok', $p['personal_email'] );
					$res = cic_convert_to_alumni( $id, 'e2e' );
					return is_wp_error( $res ) ? $res : new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// contact-profile POST { id, title?, phone?, email? }: changes the account as the profile route does, through
		// update_user_meta (cic_title, cic_profile) and wp_update_user (the email). { ok }.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-profile',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( null !== $r['title'] ) {
						update_user_meta( $id, 'cic_title', sanitize_text_field( (string) $r['title'] ) );
					}
					if ( null !== $r['phone'] ) {
						$p          = cic_profile( $id );
						$p['phone'] = sanitize_text_field( (string) $r['phone'] );
						update_user_meta( $id, 'cic_profile', $p );
					}
					if ( null !== $r['email'] ) {
						$res = wp_update_user(
							[
								'ID'         => $id,
								'user_email' => sanitize_email( (string) $r['email'] ),
							]
						);
						if ( is_wp_error( $res ) ) {
							return $res;
						}
					}
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// contact-delete-user POST { id }: deletes the account with wp_delete_user(). { ok }.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-delete-user',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					require_once ABSPATH . 'wp-admin/includes/user.php';
					return new WP_REST_Response( [ 'ok' => wp_delete_user( (int) $r['id'] ) ] );
				},
			]
		);
		// contact-meta POST { id, key, value }: sets one of a Contact's cic_contact_* meta directly (to build a state the screens can't). { ok }.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-meta',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id  = (int) $r['id'];
					$key = (string) $r['key'];
					if ( 'ci_contact' !== get_post_type( $id ) || 0 !== strpos( $key, 'cic_contact_' ) ) {
						return new WP_Error( 'e2e_bad', 'Not a Contact meta key.', [ 'status' => 400 ] );
					}
					update_post_meta( $id, $key, (string) $r['value'] );
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// contact-privacy POST { email, what: export|erase }: runs the cic-contacts exporter or eraser callback WordPress's personal-data
		// tools run (from wp_privacy_personal_data_exporters / _erasers), page 1, and returns its result.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-privacy',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$erase = 'erase' === $r['what'];
					$list  = apply_filters( $erase ? 'wp_privacy_personal_data_erasers' : 'wp_privacy_personal_data_exporters', [] );
					if ( empty( $list['cic-contacts']['callback'] ) ) {
						return new WP_Error( 'e2e_no_group', 'No cic-contacts group.', [ 'status' => 404 ] );
					}
					return new WP_REST_Response( call_user_func( $list['cic-contacts']['callback'], (string) $r['email'], 1 ) );
				},
			]
		);
		// contact-join-approve POST { email }: approves the account that joined by invitation as staff do from Accounts. It marks the account
		// cic_e2e_contact (contact-reset deletes it), takes it past "unverified" as confirming the email and setting up 2FA would, and
		// runs cic_acct_decide(). { ok } or the error.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-join-approve',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u = get_user_by( 'email', sanitize_email( (string) $r['email'] ) );
					if ( ! $u ) {
						return new WP_Error( 'e2e_no_user', 'No such account.', [ 'status' => 404 ] );
					}
					update_user_meta( $u->ID, 'cic_e2e_contact', 1 );
					update_user_meta( $u->ID, 'cic_email_ok', time() );
					update_user_meta( $u->ID, 'cic_status', 'pending' );
					$done = cic_acct_decide( $u->ID, true );
					return is_wp_error( $done ) ? $done : new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// Spec 43 (the Relationships page). Records it makes are marked with post meta cic_e2e_relp. relp-reset POST: deletes every
		// touchpoint and note about a marked Organization or Contact, then every marked post (Organizations, Contacts and their
		// Tags, touchpoints, notes), the module switch (back to on) and the admin's Manage relationships. relp-seed POST
		// { orgs: [ { name, raw_name?, type?, rel?, level?, loc?, site?, domains?, listed?, strip?, trash? } ], contacts: [ { name, raw_name?, status? (draft|pending|private), email?, phone?, title?, org?,
		// class_year?, degree?, tags?, raw_tag?, trash? } ], touchpoints: [ { org?, contact?, date, kind, summary } ], notes: [ { org?, contact?, text } ] }, where org and
		// contact are indexes into the arrays before them: each made through the real writers (cic_org_create() then the level
		// meta and cic_rel_set(); cic_contact_clean() and cic_contact_save_fields(); cic_tp_clean(), cic_tp_about() and
		// cic_tp_add(); cic_note_add()), logged by the admin, and marked; raw_name then replaces an Organization's or Contact's title
		// as written, markup and all, straight in the database, and raw_tag adds a Contact tag named as written; those with trash are moved to the Trash last; { orgs, contacts, touchpoints, notes } (IDs), or 400 with
		// the refusals. relp-list GET ?on=org|contact&id=: { touchpoints: cic_tp_list(), notes: cic_note_list() }. relp-erase
		// POST { email }: runs the cic-contacts eraser callback (page 1) and returns its result.
		register_rest_route(
			'ci-e2e/v1',
			'/relp-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					$marked  = fn( $types ) => get_posts(
						[
							'post_type'   => $types,
							'post_status' => array_keys( get_post_stati() ),
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'cic_e2e_relp', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						]
					);
					$records = $marked( [ 'ci_org', 'ci_contact' ] );
					$about   = [];
					if ( $records ) {
						$about = get_posts(
							[
								'post_type'   => [ 'ci_touchpoint', 'ci_rel_note' ],
								'post_status' => array_keys( get_post_stati() ),
								'numberposts' => -1,
								'fields'      => 'ids',
								'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
									'relation' => 'OR',
									[
										'key'     => 'cic_tp_org',
										'value'   => $records,
										'compare' => 'IN',
									],
									[
										'key'     => 'cic_tp_contact',
										'value'   => $records,
										'compare' => 'IN',
									],
									[
										'key'     => 'cic_note_org',
										'value'   => $records,
										'compare' => 'IN',
									],
									[
										'key'     => 'cic_note_contact',
										'value'   => $records,
										'compare' => 'IN',
									],
								],
							]
						);
					}
					$gone = array_values( array_unique( array_merge( $about, $marked( [ 'ci_touchpoint', 'ci_rel_note' ] ), $records ) ) );
					foreach ( $gone as $id ) {
						$tags = 'ci_contact' === get_post_type( $id ) ? wp_get_object_terms( $id, 'ci_contact_tag', [ 'fields' => 'ids' ] ) : [];
						wp_delete_post( $id, true );
						foreach ( is_wp_error( $tags ) ? [] : $tags as $t ) {
							wp_delete_term( (int) $t, 'ci_contact_tag' );
						}
					}
					delete_option( 'cic_rel_on' );
					$admin = get_user_by( 'login', 'admin' );
					if ( $admin ) {
						delete_user_meta( $admin->ID, 'cic_rel_manage' );
					}
					return new WP_REST_Response( [ 'deleted' => count( $gone ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/relp-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$admin = get_user_by( 'login', 'admin' );
					$by    = $admin ? (int) $admin->ID : 0;
					$made  = [
						'orgs'        => [],
						'contacts'    => [],
						'touchpoints' => [],
						'notes'       => [],
					];
					$fail  = fn( $what ) => new WP_REST_Response( array_merge( $made, [ 'errors' => $what ] ), 400 );
					foreach ( (array) $r['orgs'] as $o ) {
						$id = cic_org_create( (string) ( $o['name'] ?? '' ), (string) ( $o['type'] ?? 'employer' ) );
						if ( is_wp_error( $id ) ) {
							return $fail( [ $id->get_error_message() ] );
						}
						update_post_meta( $id, 'cic_e2e_relp', 1 );
						$made['orgs'][] = $id;
						if ( isset( $o['raw_name'] ) ) {
							// a name with markup, as an import or the block editor can leave one (cic_org_create() strips tags)
							$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, [ 'post_title' => (string) $o['raw_name'] ], [ 'ID' => $id ] );
							clean_post_cache( $id );
						}
						if ( ! empty( $o['domains'] ) ) {
							update_post_meta( $id, 'cic_domains', cic_clean_domains( (array) $o['domains'] ) );
						}
						if ( ! empty( $o['loc'] ) ) {
							update_post_meta( $id, 'cic_org_loc', sanitize_text_field( (string) $o['loc'] ) );
						}
						if ( ! empty( $o['site'] ) ) {
							update_post_meta( $id, 'cic_org_site', esc_url_raw( (string) $o['site'] ) );
						}
						if ( ! empty( $o['level'] ) ) {
							update_post_meta( $id, 'cic_org_level', sanitize_text_field( (string) $o['level'] ) );
						}
						if ( ! empty( $o['rel'] ) ) {
							cic_rel_set( $id, (string) $o['rel'] );
						}
						if ( ! empty( $o['listed'] ) ) {
							update_post_meta( $id, 'cic_org_listed', time() );
						}
						if ( ! empty( $o['strip'] ) ) {
							update_post_meta( $id, 'cic_org_strip', 1 );
						}
					}
					foreach ( (array) $r['contacts'] as $c ) {
						$in = [];
						foreach ( [ 'email', 'phone', 'title', 'class_year', 'degree' ] as $k ) {
							if ( isset( $c[ $k ] ) ) {
								$in[ $k ] = (string) $c[ $k ];
							}
						}
						if ( isset( $c['org'] ) ) {
							$in['org'] = (string) ( $made['orgs'][ (int) $c['org'] ] ?? 0 );
						}
						[ $fields, $errors ] = cic_contact_clean( $in, [], (int) wp_date( 'Y' ) );
						if ( $errors ) {
							return $fail( $errors );
						}
						$id = wp_insert_post(
							[
								'post_type'   => 'ci_contact',
								'post_title'  => sanitize_text_field( (string) ( $c['name'] ?? '' ) ),
								'post_status' => in_array( $c['status'] ?? '', [ 'draft', 'pending', 'private' ], true ) ? $c['status'] : 'publish',
							],
							true
						);
						if ( is_wp_error( $id ) ) {
							return $fail( [ $id->get_error_message() ] );
						}
						update_post_meta( $id, 'cic_e2e_relp', 1 );
						$made['contacts'][] = $id;
						cic_contact_save_fields( $id, $fields );
						if ( ! empty( $c['tags'] ) ) {
							wp_set_object_terms( $id, array_map( 'sanitize_text_field', (array) $c['tags'] ), 'ci_contact_tag' );
						}
						if ( isset( $c['raw_name'] ) ) {
							// a name with markup, as an import can leave one
							$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, [ 'post_title' => (string) $c['raw_name'] ], [ 'ID' => $id ] );
							clean_post_cache( $id );
						}
						if ( isset( $c['raw_tag'] ) ) {
							// a tag with markup: made under a plain name, then renamed as written, straight in the database
							$term = wp_insert_term( 'e2e-relp-raw-' . $id, 'ci_contact_tag' );
							if ( ! is_wp_error( $term ) ) {
								$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->terms, [ 'name' => (string) $c['raw_tag'] ], [ 'term_id' => (int) $term['term_id'] ] );
								clean_term_cache( (int) $term['term_id'], 'ci_contact_tag' );
								wp_set_object_terms( $id, [ (int) $term['term_id'] ], 'ci_contact_tag', true );
							}
						}
					}
					$about = function ( $x, $fill ) use ( $made ) {
						return cic_tp_about( isset( $x['org'] ) ? (int) ( $made['orgs'][ (int) $x['org'] ] ?? 0 ) : 0, isset( $x['contact'] ) ? (int) ( $made['contacts'][ (int) $x['contact'] ] ?? 0 ) : 0, $fill );
					};
					foreach ( (array) $r['touchpoints'] as $t ) {
						[ $fields, $errors ] = cic_tp_clean( (array) $t, wp_date( 'Y-m-d' ) );
						$on                  = $about( (array) $t, true );
						if ( $errors || is_wp_error( $on ) ) {
							return $fail( $errors ? $errors : [ $on->get_error_message() ] );
						}
						$id = cic_tp_add( $fields, $on, $by );
						if ( is_wp_error( $id ) ) {
							return $fail( [ $id->get_error_message() ] );
						}
						update_post_meta( $id, 'cic_e2e_relp', 1 );
						$made['touchpoints'][] = $id;
					}
					foreach ( (array) $r['notes'] as $n ) {
						$on = $about( (array) $n, false );
						$id = is_wp_error( $on ) ? $on : cic_note_add( (string) ( $n['text'] ?? '' ), $on, $by );
						if ( is_wp_error( $id ) ) {
							return $fail( [ $id->get_error_message() ] );
						}
						update_post_meta( $id, 'cic_e2e_relp', 1 );
						$made['notes'][] = $id;
					}
					foreach ( [ 'orgs', 'contacts' ] as $kind ) {
						foreach ( array_values( (array) $r[ $kind ] ) as $i => $x ) {
							if ( ! empty( $x['trash'] ) && isset( $made[ $kind ][ $i ] ) ) {
								wp_trash_post( $made[ $kind ][ $i ] );
							}
						}
					}
					return new WP_REST_Response( $made );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/relp-list',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$on = (string) $r['on'];
					$id = (int) $r['id'];
					return new WP_REST_Response(
						[
							'touchpoints' => cic_tp_list( $on, $id ),
							'notes'       => cic_note_list( $on, $id ),
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/relp-erase',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$list = apply_filters( 'wp_privacy_personal_data_erasers', [] );
					if ( empty( $list['cic-contacts']['callback'] ) ) {
						return new WP_Error( 'e2e_no_group', 'No cic-contacts group.', [ 'status' => 404 ] );
					}
					return new WP_REST_Response( call_user_func( $list['cic-contacts']['callback'], (string) $r['email'], 1 ) );
				},
			]
		);
		// relp-switch POST { on }: the module switch (cic_rel_on '1' or '0'; relp-reset deletes it). relp-mark POST { id }: marks
		// a record a route made (cic_e2e_relp), so relp-reset deletes it. relp-org GET ?id=: what the panel mustn't change
		// { name, listed, strip, level, type, rel, loc, site, domains }. relp-log GET ?subject=: the activity log's rows about
		// that post, newest first, [ { action, label, detail } ]. relp-trash POST { id }: moves a test record (cic_e2e_relp) to the
		// Trash, as staff can in another tab while its panel is open; { ok }. relp-force-delete POST { id }: deletes a test record
		// (cic_e2e_relp) for good, as staff can from the Trash (wp_delete_post( $id, true )); { ok }.
		register_rest_route(
			'ci-e2e/v1',
			'/relp-switch',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					update_option( 'cic_rel_on', $r['on'] ? '1' : '0', false );
					return new WP_REST_Response( [ 'on' => cic_rel_on() ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/relp-mark',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					return new WP_REST_Response( [ 'ok' => (bool) update_post_meta( (int) $r['id'], 'cic_e2e_relp', 1 ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/relp-trash',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( ! get_post_meta( $id, 'cic_e2e_relp', true ) ) {
						return new WP_Error( 'e2e_not_test', 'Only a test record can be trashed here.', [ 'status' => 400 ] );
					}
					return new WP_REST_Response( [ 'ok' => (bool) wp_trash_post( $id ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/relp-force-delete',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( ! get_post_meta( $id, 'cic_e2e_relp', true ) ) {
						return new WP_Error( 'e2e_not_test', 'Only a test record can be deleted here.', [ 'status' => 400 ] );
					}
					if ( 'ci_event' === get_post_type( $id ) ) {
						// a test Event people signed up for: the site keeps a Published one with sign-ups, so its sign-ups go first
						global $wpdb;
						$wpdb->delete( cic_acct_tables()['signups'], [ 'event_key' => cic_event_key( $id ) ], [ '%s' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					}
					return new WP_REST_Response( [ 'ok' => (bool) wp_delete_post( $id, true ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/relp-org',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					clean_post_cache( $id );
					return new WP_REST_Response(
						[
							'name'    => cic_ptitle( $id ),
							'listed'  => (string) get_post_meta( $id, 'cic_org_listed', true ),
							'strip'   => (string) get_post_meta( $id, 'cic_org_strip', true ),
							'level'   => (string) get_post_meta( $id, 'cic_org_level', true ),
							'type'    => (string) get_post_meta( $id, 'cic_type', true ),
							'rel'     => cic_org_relationship( $id ),
							'loc'     => (string) get_post_meta( $id, 'cic_org_loc', true ),
							'site'    => (string) get_post_meta( $id, 'cic_org_site', true ),
							'domains' => array_values( (array) ( get_post_meta( $id, 'cic_domains', true ) ?: [] ) ),
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/relp-log',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT action, detail FROM ' . cic_acct_tables()['log'] . ' WHERE subject_id = %d ORDER BY id DESC LIMIT 50', (int) $r['subject'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
					return new WP_REST_Response(
						array_map(
							fn( $x ) => [
								'action' => (string) $x->action,
								'label'  => cic_log_label( (string) $x->action ),
								'detail' => (string) $x->detail,
							],
							(array) $rows
						)
					);
				},
			]
		);
		// Spec 44 (import and export). imp-reset POST: runs relp-reset (spec 44 seeds through relp-seed), then deletes every
		// ci_org and ci_contact (any status) whose title starts "E2E Imp", the touchpoints about them, every touchpoint whose
		// summary starts "E2E Imp", and the Contact tags whose name starts "E2E Imp"; { deleted }. imp-count GET: how many
		// Organizations, Contacts and touchpoints there are in any status, the Trash included; { orgs, contacts, touchpoints }.
		// imp-log GET ?action=: the newest 5 activity log rows of that action, [ { action, detail, actor } ] (actor the login, or '').
		register_rest_route(
			'ci-e2e/v1',
			'/imp-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					rest_do_request( new WP_REST_Request( 'POST', '/ci-e2e/v1/relp-reset' ) );
					$like    = $wpdb->esc_like( 'E2E Imp' ) . '%';
					$records = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('ci_org','ci_contact') AND post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$tps     = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_touchpoint' AND post_content LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					if ( $records ) {
						$tps = array_merge(
							$tps,
							get_posts(
								[
									'post_type'   => 'ci_touchpoint',
									'post_status' => array_keys( get_post_stati() ),
									'numberposts' => -1,
									'fields'      => 'ids',
									'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
										'relation' => 'OR',
										[
											'key'     => 'cic_tp_org',
											'value'   => $records,
											'compare' => 'IN',
										],
										[
											'key'     => 'cic_tp_contact',
											'value'   => $records,
											'compare' => 'IN',
										],
									],
								]
							)
						);
					}
					$gone = array_values( array_unique( array_merge( $tps, $records ) ) );
					foreach ( $gone as $id ) {
						wp_delete_post( (int) $id, true );
					}
					$terms = get_terms(
						[
							'taxonomy'   => 'ci_contact_tag',
							'hide_empty' => false,
							'fields'     => 'id=>name',
						]
					);
					foreach ( is_wp_error( $terms ) ? [] : $terms as $tid => $name ) {
						if ( str_starts_with( (string) $name, 'E2E Imp' ) ) {
							wp_delete_term( (int) $tid, 'ci_contact_tag' );
						}
					}
					return new WP_REST_Response( [ 'deleted' => count( $gone ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/imp-count',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$n = fn( $type ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", $type ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					return new WP_REST_Response(
						[
							'orgs'        => $n( 'ci_org' ),
							'contacts'    => $n( 'ci_contact' ),
							'touchpoints' => $n( 'ci_touchpoint' ),
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/imp-log',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT action, detail, actor_id FROM ' . cic_acct_tables()['log'] . ' WHERE action = %s ORDER BY id DESC LIMIT 5', (string) $r['action'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
					return new WP_REST_Response(
						array_map(
							function ( $x ) {
								$u = get_userdata( (int) $x->actor_id );
								return [
									'action' => (string) $x->action,
									'detail' => (string) $x->detail,
									'actor'  => $u ? (string) $u->user_login : '',
								];
							},
							(array) $rows
						)
					);
				},
			]
		);
		// Spec 45 (staff tasks). Test tasks are titled "E2E Task …"; the accounts task-staff makes are marked cic_e2e_task.
		// task-reset POST: deletes every ci_task titled "E2E Task…", owned by a marked account or about a record relp-reset
		// cleans (cic_e2e_relp), the Events task-event made (cic_e2e_relp), the cic_task_week_mailed and cic_task_feed user
		// meta of the admin and the marked accounts, and those accounts; then runs relp-reset; { deleted }. task-make POST { title, due?, owner? (default the admin),
		// notes?, repeat? { every, unit, from }, event?, org?, contact?, status? }: cic_task_add() as the admin, then
		// cic_task_update() to done when status is done; { id }, or the refusal. task-done POST { id, times? (1), reopen? }:
		// cic_task_update( id, [ status done ] ) times times as the admin, reopening between them with reopen; { next: the
		// IDs of the other tasks in its series (cic_task_series) }. task-update POST { id, …the keys to change }:
		// cic_task_update() as the admin; { id, next }, or the refusal. task-get GET ?id=: { meta: its cic_task_* meta, row:
		// cic_task_row() }, 404 when it isn't a task. task-staff POST { manage? (true) }: an Administrator "E2E Task Staff
		// {n}", with Manage relationships unless manage is false; { id, email }. task-erase POST { email }: the cic-contacts
		// eraser, as relp-erase. task-event POST { title?, start? (Unix time, default in 10 days) }: a published Event titled
		// "E2E Task Event …" (marked cic_e2e_relp, so task-reset removes it); { id }. task-event-trash POST { id, delete? }: moves that
		// Event to the Trash, or deletes it for good with delete (as staff do); { id }.
		register_rest_route(
			'ci-e2e/v1',
			'/task-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$staff   = get_users(
						[
							'meta_key' => 'cic_e2e_task', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'fields'   => 'ID',
						]
					);
					$staff   = array_map( 'intval', $staff );
					$records = get_posts(
						[
							'post_type'   => [ 'ci_org', 'ci_contact', 'ci_event' ],
							'post_status' => array_keys( get_post_stati() ),
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'cic_e2e_relp', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						]
					);
					$tasks   = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_task' AND post_title LIKE %s", $wpdb->esc_like( 'E2E Task' ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$or      = [ 'relation' => 'OR' ];
					if ( $staff ) {
						$or[] = [
							'key'     => 'cic_task_owner',
							'value'   => $staff,
							'compare' => 'IN',
						];
					}
					foreach ( [ 'cic_task_org', 'cic_task_contact', 'cic_task_event' ] as $k ) {
						if ( $records ) {
							$or[] = [
								'key'     => $k,
								'value'   => $records,
								'compare' => 'IN',
							];
						}
					}
					if ( count( $or ) > 1 ) {
						$tasks = array_merge(
							$tasks,
							get_posts(
								[
									'post_type'   => 'ci_task',
									'post_status' => array_keys( get_post_stati() ),
									'numberposts' => -1,
									'fields'      => 'ids',
									'meta_query'  => $or, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
								]
							)
						);
					}
					$tasks = array_values( array_unique( $tasks ) );
					foreach ( $tasks as $id ) {
						wp_delete_post( $id, true );
					}
					foreach ( $records as $id ) { // relp-reset removes the marked Organizations and Contacts; task-event's Events go here
						if ( 'ci_event' === get_post_type( $id ) ) {
							wp_delete_post( $id, true );
						}
					}
					$admin = get_user_by( 'login', 'admin' );
					foreach ( array_merge( $staff, $admin ? [ (int) $admin->ID ] : [] ) as $uid ) {
						delete_user_meta( $uid, 'cic_task_week_mailed' );
						delete_user_meta( $uid, 'cic_task_feed' );
					}
					require_once ABSPATH . 'wp-admin/includes/user.php';
					foreach ( $staff as $uid ) {
						wp_delete_user( $uid );
					}
					rest_do_request( new WP_REST_Request( 'POST', '/ci-e2e/v1/relp-reset' ) );
					return new WP_REST_Response( [ 'deleted' => count( $tasks ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/task-event',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$title = trim( (string) $r['title'] );
					$id    = wp_insert_post(
						[
							'post_type'   => 'ci_event',
							'post_status' => 'publish',
							'post_title'  => 'E2E Task Event ' . ( '' === $title ? wp_generate_password( 6, false ) : $title ),
						],
						true
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					update_post_meta( $id, 'cic_e2e_relp', 1 );
					update_post_meta( $id, 'cic_ev_start', $r['start'] ? (int) $r['start'] : time() + 10 * DAY_IN_SECONDS );
					return new WP_REST_Response( [ 'id' => (int) $id ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/task-event-trash',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( 'ci_event' !== get_post_type( $id ) ) {
						return new WP_REST_Response( [ 'error' => 'not an Event' ], 404 );
					}
					if ( $r['delete'] ) {
						wp_delete_post( $id, true );
					} else {
						wp_trash_post( $id );
					}
					return new WP_REST_Response( [ 'id' => $id ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/task-make',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$admin  = get_user_by( 'login', 'admin' );
					$by     = $admin ? (int) $admin->ID : 0;
					$repeat = (array) $r['repeat'];
					$in     = [
						'title' => (string) $r['title'],
						'due'   => (string) $r['due'],
						'notes' => (string) $r['notes'],
					];
					if ( null !== $r['owner'] ) {
						$in['owner'] = (int) $r['owner'];
					}
					if ( ! empty( $repeat['unit'] ) ) {
						$in['repeat_unit']  = (string) $repeat['unit'];
						$in['repeat_every'] = (string) ( $repeat['every'] ?? '1' );
						$in['repeat_from']  = (string) ( $repeat['from'] ?? 'due' );
					}
					$id = cic_task_add(
						$in,
						[
							'event'   => (int) $r['event'],
							'org'     => (int) $r['org'],
							'contact' => (int) $r['contact'],
						],
						$by
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					if ( 'done' === $r['status'] ) {
						cic_task_update( $id, [ 'status' => 'done' ], $by );
					}
					return new WP_REST_Response( [ 'id' => $id ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/task-done',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$admin = get_user_by( 'login', 'admin' );
					$by    = $admin ? (int) $admin->ID : 0;
					$id    = (int) $r['id'];
					$times = max( 1, (int) ( $r['times'] ?? 1 ) );
					for ( $i = 0; $i < $times; $i++ ) {
						if ( $i && ! empty( $r['reopen'] ) ) {
							cic_task_update( $id, [ 'status' => 'open' ], $by );
						}
						$done = cic_task_update( $id, [ 'status' => 'done' ], $by );
						if ( is_wp_error( $done ) ) {
							return $done;
						}
					}
					$series = (int) get_post_meta( $id, 'cic_task_series', true );
					$next   = get_posts(
						[
							'post_type'    => 'ci_task',
							'post_status'  => array_keys( get_post_stati() ),
							'numberposts'  => -1,
							'fields'       => 'ids',
							'orderby'      => 'ID',
							'order'        => 'ASC',
							'post__not_in' => [ $id ],
							'meta_key'     => 'cic_task_series', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'meta_value'   => $series, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
						]
					);
					return new WP_REST_Response( [ 'next' => array_map( 'intval', $next ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/task-update',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$admin = get_user_by( 'login', 'admin' );
					$in    = (array) $r->get_json_params();
					$id    = (int) ( $in['id'] ?? 0 );
					unset( $in['id'] );
					$done = cic_task_update( $id, $in, $admin ? (int) $admin->ID : 0 );
					return is_wp_error( $done ) ? $done : new WP_REST_Response( $done );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/task-get',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( 'ci_task' !== get_post_type( $id ) ) {
						return new WP_Error( 'e2e_no_task', 'No such task.', [ 'status' => 404 ] );
					}
					$meta = [];
					foreach ( get_post_meta( $id ) as $k => $v ) {
						if ( 0 === strpos( $k, 'cic_task_' ) ) {
							$meta[ $k ] = maybe_unserialize( $v[0] );
						}
					}
					return new WP_REST_Response(
						[
							'meta' => $meta,
							'row'  => cic_task_row( $id ),
						]
					);
				},
			]
		);
		// task-revoke POST { id, manage? (false) }: takes Manage relationships from a task-staff account, or gives it back with
		// manage true (cic_rel_set_permission( id, manage )); { ok }, true once cic_rel_can() agrees.
		register_rest_route(
			'ci-e2e/v1',
			'/task-revoke',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$manage = true === $r['manage'];
					cic_rel_set_permission( (int) $r['id'], $manage );
					return new WP_REST_Response( [ 'ok' => cic_rel_can( (int) $r['id'] ) === $manage ] );
				},
			]
		);
		// task-tick POST ?at=<unix time> (default now): cic_task_tick( at ), the daily run's task emails as at that time; { weekly, overdue }.
		register_rest_route(
			'ci-e2e/v1',
			'/task-tick',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					return new WP_REST_Response( cic_task_tick( $r['at'] ? (int) $r['at'] : time() ) );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/task-staff',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$n     = wp_generate_password( 6, false );
					$email = 'e2e-task-staff-' . strtolower( $n ) . '@example.com';
					$id    = wp_insert_user(
						[
							'user_login'   => 'e2e-task-staff-' . strtolower( $n ),
							'user_pass'    => wp_generate_password( 20 ),
							'user_email'   => $email,
							'display_name' => 'E2E Task Staff ' . $n,
							'role'         => 'administrator',
						]
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					update_user_meta( $id, 'cic_e2e_task', 1 );
					if ( false !== $r['manage'] ) {
						cic_rel_set_permission( $id, true );
					}
					return new WP_REST_Response(
						[
							'id'    => $id,
							'email' => $email,
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/task-erase',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$req = new WP_REST_Request( 'POST', '/ci-e2e/v1/relp-erase' );
					$req->set_param( 'email', (string) $r['email'] );
					return rest_do_request( $req );
				},
			]
		);
		// Spec 46 (Event plans and templates). Test templates are named "E2E Plan …", test Events "E2E Plan Event …", test
		// Expos "E2E Plan Expo …". plan-reset POST: deletes the ci_plan_tpl posts named "E2E Plan …", the ci_tasks titled
		// "E2E Plan …" or about those Events or Expos, those Events, and those Expo rows with their Table Registrations,
		// Sponsorship Packages, Spaces, Schedule Entries and Review Events (reviewers, sessions, waitlist and answers too);
		// then runs task-reset; { deleted } (tasks).
		// plan-expo POST { title?, start? (Y-m-d, default in 30 days), status? (draft) }: an Expo "E2E Plan Expo {title}" at
		// 10 am to 4 pm in cic_ev_tz() through cic_expo_save(); { id }, or its refusal. plan-event POST { title?, start? (Y-m-d,
		// or empty for no date), status? (draft or publish, default draft), signup?, booking? }: a ci_event "E2E Plan Event
		// {title}" from 10 am to noon in cic_ev_tz() with its facts saved by cic_event_save_facts(); { id }.
		register_rest_route(
			'ci-e2e/v1',
			'/plan-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$like   = $wpdb->esc_like( 'E2E Plan' ) . '%';
					$et     = cic_expo_tables();
					$rt     = cic_rev_tables();
					$events = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_event' AND post_title LIKE %s", $wpdb->esc_like( 'E2E Plan Event' ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$expos  = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$et['expos']} WHERE title LIKE %s", $wpdb->esc_like( 'E2E Plan Expo' ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$tasks  = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_task' AND post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					foreach ( [
						'cic_task_event' => $events,
						'cic_task_expo'  => $expos,
					] as $k => $ids ) {
						if ( $ids ) {
							$tasks = array_merge(
								$tasks,
								get_posts(
									[
										'post_type'   => 'ci_task',
										'post_status' => array_keys( get_post_stati() ),
										'numberposts' => -1,
										'fields'      => 'ids',
										'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
											[
												'key'     => $k,
												'value'   => $ids,
												'compare' => 'IN',
											],
										],
									]
								)
							);
						}
					}
					$tasks = array_values( array_unique( array_map( 'intval', $tasks ) ) );
					foreach ( $tasks as $id ) {
						wp_delete_post( $id, true );
					}
					foreach ( $events as $id ) {
						wp_delete_post( $id, true );
					}
					foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_plan_tpl' AND post_title LIKE %s", $like ) ) as $id ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						wp_delete_post( (int) $id, true );
					}
					foreach ( $expos as $id ) {
						$uid = cic_expo_review_uid( $id );
						// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						foreach ( [ 'reviewers', 'sessions', 'waitlist', 'answers' ] as $k ) {
							$wpdb->query( $wpdb->prepare( "DELETE x FROM {$rt[ $k ]} x JOIN {$rt['events']} e ON e.id = x.event_id WHERE e.uid = %s", $uid ) );
						}
						$wpdb->delete( $rt['events'], [ 'uid' => $uid ] );
						foreach ( [ 'regs', 'packages', 'spaces', 'entries' ] as $k ) { // the new Expo form and the Expo screen make packages, Spaces and entries
							$wpdb->delete( $et[ $k ], [ 'expo_id' => $id ] );
						}
						$wpdb->delete( $et['expos'], [ 'id' => $id ] );
						// phpcs:enable
					}
					if ( $expos ) {
						cic_expo_front_bust();
					}
					rest_do_request( new WP_REST_Request( 'POST', '/ci-e2e/v1/task-reset' ) );
					return new WP_REST_Response( [ 'deleted' => count( $tasks ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/plan-expo',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$day   = (string) $r['start'];
					$day   = '' === $day ? wp_date( 'Y-m-d', time() + 30 * DAY_IN_SECONDS, cic_ev_tz() ) : $day;
					$start = ( new DateTimeImmutable( $day . ' 10:00', cic_ev_tz() ) )->getTimestamp();
					$title = trim( (string) $r['title'] );
					$id    = cic_expo_save(
						[
							'title'    => 'E2E Plan Expo ' . ( '' === $title ? wp_generate_password( 6, false ) : $title ),
							'start_ts' => $start,
							'end_ts'   => $start + 6 * HOUR_IN_SECONDS,
							'status'   => $r['status'] ? (string) $r['status'] : 'draft',
						]
					);
					return is_wp_error( $id ) ? $id : new WP_REST_Response( [ 'id' => (int) $id ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/plan-event',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$title = trim( (string) $r['title'] );
					$id    = wp_insert_post(
						[
							'post_type'   => 'ci_event',
							'post_status' => 'publish' === $r['status'] ? 'publish' : 'draft',
							'post_title'  => 'E2E Plan Event ' . ( '' === $title ? wp_generate_password( 6, false ) : $title ),
						],
						true
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					$day   = (string) $r['start'];
					$start = '' === $day ? 0 : ( new DateTimeImmutable( $day . ' 10:00', cic_ev_tz() ) )->getTimestamp();
					cic_event_save_facts(
						$id,
						[
							'start'      => $start,
							'end'        => $start ? $start + 2 * HOUR_IN_SECONDS : 0,
							'allday'     => false,
							'loc'        => '',
							'desc'       => '',
							'type'       => '',
							'aud'        => 'SP',
							'link'       => '',
							'link_label' => '',
							'signup'     => (bool) $r['signup'],
							'cap'        => 0,
							'booking'    => (bool) $r['booking'],
						]
					);
					return new WP_REST_Response( [ 'id' => (int) $id ] );
				},
			]
		);
		// plan-tpl POST { title?, steps? }: a Plan template "E2E Plan {title}" made through cic_plan_save() as the admin;
		// { id }, or its refusal. GET ?id=: cic_plan_template( id ) with dropped, the steps deleted from its plans (cic_tpl_dropped, an object), or 404
		// when it isn't there.
		register_rest_route(
			'ci-e2e/v1',
			'/plan-tpl',
			[
				[
					'methods'             => 'POST',
					'permission_callback' => $open,
					'callback'            => function ( WP_REST_Request $r ) {
						$admin = get_user_by( 'login', 'admin' );
						$title = trim( (string) $r['title'] );
						$id    = cic_plan_save(
							0,
							[
								'title' => 'E2E Plan ' . ( '' === $title ? wp_generate_password( 6, false ) : $title ),
								'steps' => is_array( $r['steps'] ) ? $r['steps'] : [],
							],
							$admin ? (int) $admin->ID : 0
						);
						return is_wp_error( $id ) ? $id : new WP_REST_Response( [ 'id' => (int) $id ] );
					},
				],
				[
					'methods'             => 'GET',
					'permission_callback' => $open,
					'callback'            => function ( WP_REST_Request $r ) {
						$tpl     = cic_plan_template( (int) $r['id'] );
						$dropped = $tpl ? get_post_meta( $tpl['id'], 'cic_tpl_dropped', true ) : [];
						return $tpl ? new WP_REST_Response( $tpl + [ 'dropped' => (object) ( is_array( $dropped ) ? $dropped : [] ) ] ) : new WP_Error( 'e2e_none', 'No such template.', [ 'status' => 404 ] );
					},
				],
			]
		);
		// plan-move POST { kind (event or expo), id, start (Y-m-d, or '' for no date: Events only), from?, to? (H:i),
		// status? }: an Event's facts saved through the /event helper (cic_event_apply(), as the Details box does), with its
		// date and end date set to start and its times kept unless given, so cic_event_saved fires; an Expo's details
		// through cic_expo_do_save() with its other fields as they are (deadlines back to their defaults), so
		// cic_expo_saved fires. { error } ('' when saved).
		register_rest_route(
			'ci-e2e/v1',
			'/plan-move',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id  = (int) $r['id'];
					$day = (string) $r['start'];
					if ( 'expo' === $r['kind'] ) {
						$e = cic_expo_get( $id );
						if ( ! $e ) {
							return new WP_Error( 'e2e_none', 'No such Expo.', [ 'status' => 404 ] );
						}
						$tz  = cic_ev_tz();
						$set = (array) $e['settings'];
						$res = cic_expo_do_save(
							$id,
							[
								'title'      => $e['title'],
								'date'       => $day,
								'open'       => $r['from'] ? (string) $r['from'] : wp_date( 'H:i', (int) $e['start_ts'], $tz ),
								'close'      => $r['to'] ? (string) $r['to'] : wp_date( 'H:i', (int) $e['end_ts'], $tz ),
								'status'     => $r['status'] ? (string) $r['status'] : $e['status'],
								'venue'      => (string) ( $e['venue'] ?? '' ),
								'address'    => (string) ( $e['address'] ?? '' ),
								'intro'      => (string) ( $e['intro'] ?? '' ),
								'early_from' => ! empty( $set['early_from'] ) ? wp_date( 'Y-m-d', (int) $set['early_from'], $tz ) : '',
								'early_to'   => ! empty( $set['early_to'] ) ? wp_date( 'Y-m-d', (int) $set['early_to'], $tz ) : '',
							]
						);
						return new WP_REST_Response( [ 'error' => false === $res[0] ? (string) $res[1] : '' ] );
					}
					$body = [
						'id'       => $id,
						'date'     => $day,
						'end_date' => $day,
					];
					foreach ( [ 'from', 'to', 'status' ] as $k ) {
						if ( $r[ $k ] ) {
							$body[ $k ] = (string) $r[ $k ];
						}
					}
					$req = new WP_REST_Request( 'POST', '/ci-e2e/v1/event' );
					$req->set_body_params( $body );
					$res = rest_do_request( $req );
					return new WP_REST_Response( [ 'error' => $res->is_error() ? (string) $res->as_error()->get_error_message() : (string) ( $res->get_data()['error'] ?? '' ) ] );
				},
			]
		);
		// plan-reg POST { expo, status? (pending or confirmed, default pending) }: a Table Registration of a made-up
		// organization, written pending to the table, then, for confirmed, confirmed through cic_expo_reg_act() (which fires
		// cic_expo_reg_changed). { id, status }. Confirm or decline one later with expo-act.
		register_rest_route(
			'ci-e2e/v1',
			'/plan-reg',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$expo = (int) $r['expo'];
					$now  = current_time( 'mysql', true );
					$org  = 990000 + (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . cic_expo_tables()['regs'] . ' WHERE expo_id = %d', $expo ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
					if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_expo_tables()['regs'],
						[
							'expo_id' => $expo,
							'org_id'  => $org,
							'status'  => 'pending',
							'note'    => '',
							'created' => $now,
							'updated' => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					$rid = (int) $wpdb->insert_id;
					if ( 'confirmed' === $r['status'] ) {
						$reg = cic_expo_reg_act( $rid, 'confirm', true );
						if ( is_wp_error( $reg ) ) {
							return $reg;
						}
					}
					return new WP_REST_Response(
						[
							'id'     => $rid,
							'status' => (string) cic_expo_reg_get( $rid )['status'],
						]
					);
				},
			]
		);
		// plan-reviewer POST { kind (event or expo), id, status (pending, approved or declined), email? }: a Reviewer added
		// to the Review Event of the Event or Expo (an Expo's is created first when it has none, as staff do; it must be
		// published) through cic_rev_signup(), then given the status through cic_rev_set_status() (which fires
		// cic_rev_reviewer_status). { id, review }.
		register_rest_route(
			'ci-e2e/v1',
			'/plan-reviewer',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id  = (int) $r['id'];
					$row = 'expo' === $r['kind'] ? cic_expo_review( $id ) : cic_event_rev( $id );
					if ( ! $row && 'expo' === $r['kind'] ) {
						$was = get_current_user_id();
						wp_set_current_user( get_user_by( 'login', 'admin' )->ID );
						$row = cic_expo_review_create( $id );
						wp_set_current_user( $was );
					}
					if ( ! $row || is_wp_error( $row ) ) {
						return $row ? $row : new WP_Error( 'e2e_none', 'No Review Event.', [ 'status' => 404 ] );
					}
					$rid = cic_rev_signup(
						(string) $row['id'],
						[
							'name'   => 'E2E Plan Reviewer',
							'email'  => $r['email'] ? (string) $r['email'] : 'e2e-plan-rev-' . wp_generate_password( 6, false, false ) . '@example.com',
							'org'    => '',
							'title'  => '',
							'bio'    => '',
							'areas'  => [],
							'mode'   => 'room',
							'public' => false,
						],
						0
					);
					if ( is_wp_error( $rid ) ) {
						return $rid;
					}
					$status = $r['status'] ? (string) $r['status'] : 'pending';
					if ( 'pending' !== $status ) {
						$ok = cic_rev_set_status( $rid, $status );
						if ( is_wp_error( $ok ) ) {
							return $ok;
						}
					}
					return new WP_REST_Response(
						[
							'id'     => (int) $rid,
							'review' => (string) $row['id'],
						]
					);
				},
			]
		);
		// plan-tick POST: cic_plan_tick( time() ), the daily sweep; { ticked }.
		register_rest_route(
			'ci-e2e/v1',
			'/plan-tick',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => fn() => new WP_REST_Response( [ 'ticked' => cic_plan_tick( time() ) ] ),
			]
		);
		// plan-task-count GET: how many ci_task posts there are, in any status; { count }.
		register_rest_route(
			'ci-e2e/v1',
			'/plan-task-count',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					return new WP_REST_Response( [ 'count' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'ci_task'" ) ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				},
			]
		);
		// Spec 47 (people the site already knows). Test records are named "E2E People …" or marked with post meta
		// cic_e2e_people. people-reset POST: deletes the Expos named "E2E People …" with their Table Registrations,
		// Representatives, Program Items and their people, Spaces, Schedule Entries and Review Event (Reviewers, sessions,
		// waitlist and answers too); every touchpoint whose cic_tp_source names one of those Expos or that is about a Contact
		// or Organization deleted here; the Contacts and Organizations named "E2E People …" or marked; the accounts
		// "e2e-people-…" the seed made; and those Expos' rows in cic_people_held and cic_people_done. { deleted }.
		// people-seed POST { reps: [ { name, email, org } ], panelists: [ { name, email } ], reviewers: [ { name, email, org,
		// title } ], contacts: [ { name, email, org?, connect? } ], over? }: Organizations named by reps' and contacts' org (made with
		// cic_org_create() and marked when none has that name), a published Expo "E2E People Expo {random}" 30 days out, one
		// confirmed Table Registration per Representative's Organization (written straight to the table, as plan-reg writes
		// one) with its Representatives, a published Panel (cic_expo_item_save()) with its Panelists accepted, the Expo's
		// Review Event (cic_expo_review_create() as the admin) with the Reviewers signed up through cic_rev_signup() and
		// approved through cic_rev_set_status(), and Contacts through cic_rel_contact_save(), marked; a Contact with connect
		// gets an approved alum account "e2e-people-…" with its email and name, connected through cic_contact_connect(), so its
		// name, email, phone and job title are locked (cic_contact_locked()). With over, the Expo and
		// its Review Event then move to yesterday, 10 am to 4 pm. { expo, review, orgs: { name: id }, contacts: [ ids ] }.
		// people-run POST { kind, id, drop? }: cic_people_run( kind, id ), the counts; with drop (a cic_tp_source), the
		// touchpoint carrying it is first deleted for good, as staff delete one; { tick: true }: cic_people_tick( time() ).
		// people-state GET ?emails=a,b: { held, done, touchpoints: [ { source, contact, org, summary, kind, date } ], contacts:
		// { email: Contact ID or 0 } } for the E2E People Expos, touchpoints by source.
		$people_expos = function () {
			global $wpdb;
			$et = cic_expo_tables();
			return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$et['expos']} WHERE title LIKE %s", $wpdb->esc_like( 'E2E People' ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		};
		$people_ofkeys = fn( array $expos ) => array_map( fn( $id ) => 'expo-' . $id . '-', $expos );
		$people_mine   = fn( string $key, array $pre ) => (bool) array_filter( $pre, fn( $p ) => 0 === strpos( preg_replace( '/^o:/', '', $key ), $p ) );
		$people_tps    = function ( array $pre ) use ( $people_mine ) {
			$out = [];
			foreach ( get_posts(
				[
					'post_type'   => 'ci_touchpoint',
					'post_status' => array_keys( get_post_stati() ),
					'numberposts' => -1,
					'meta_key'    => 'cic_tp_source', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				]
			) as $p ) {
				$src = (string) get_post_meta( $p->ID, 'cic_tp_source', true );
				if ( $people_mine( substr( $src, 2 ), $pre ) ) {
					$out[] = [
						'id'      => (int) $p->ID,
						'source'  => $src,
						'contact' => (int) get_post_meta( $p->ID, 'cic_tp_contact', true ),
						'org'     => (int) get_post_meta( $p->ID, 'cic_tp_org', true ),
						'summary' => (string) $p->post_content,
						'kind'    => (string) get_post_meta( $p->ID, 'cic_tp_kind', true ),
						'date'    => (string) get_post_meta( $p->ID, 'cic_tp_date', true ),
					];
				}
			}
			usort( $out, fn( $a, $b ) => strcmp( $a['source'], $b['source'] ) );
			return $out;
		};
		register_rest_route(
			'ci-e2e/v1',
			'/people-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () use ( $people_expos, $people_ofkeys, $people_mine, $people_tps ) {
					global $wpdb;
					$et    = cic_expo_tables();
					$rt    = cic_rev_tables();
					$expos = $people_expos();
					$pre   = $people_ofkeys( $expos );
					$recs  = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( 'ci_contact', 'ci_org' ) AND post_title LIKE %s", $wpdb->esc_like( 'E2E People' ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$recs  = array_values(
						array_unique(
							array_merge(
								$recs,
								get_posts(
									[
										'post_type'   => [ 'ci_contact', 'ci_org' ],
										'post_status' => array_keys( get_post_stati() ),
										'numberposts' => -1,
										'fields'      => 'ids',
										'meta_key'    => 'cic_e2e_people', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
									]
								)
							)
						)
					);
					$tps   = array_column( $pre ? $people_tps( $pre ) : [], 'id' );
					if ( $recs ) {
						$tps = array_merge(
							$tps,
							get_posts(
								[
									'post_type'   => 'ci_touchpoint',
									'post_status' => array_keys( get_post_stati() ),
									'numberposts' => -1,
									'fields'      => 'ids',
									'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
										'relation' => 'OR',
										[
											'key'     => 'cic_tp_org',
											'value'   => $recs,
											'compare' => 'IN',
										],
										[
											'key'     => 'cic_tp_contact',
											'value'   => $recs,
											'compare' => 'IN',
										],
									],
								]
							)
						);
					}
					$gone = array_values( array_unique( array_map( 'intval', array_merge( $tps, $recs ) ) ) );
					foreach ( $gone as $id ) {
						wp_delete_post( $id, true );
					}
					foreach ( $expos as $id ) {
						$uid = cic_expo_review_uid( $id );
						// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						foreach ( [ 'reviewers', 'sessions', 'waitlist', 'answers' ] as $k ) {
							$wpdb->query( $wpdb->prepare( "DELETE x FROM {$rt[ $k ]} x JOIN {$rt['events']} e ON e.id = x.event_id WHERE e.uid = %s", $uid ) );
						}
						$wpdb->delete( $rt['events'], [ 'uid' => $uid ] );
						$wpdb->query( $wpdb->prepare( "DELETE p FROM {$et['reps']} p JOIN {$et['regs']} g ON g.id = p.reg_id WHERE g.expo_id = %d", $id ) );
						$wpdb->query( $wpdb->prepare( "DELETE p FROM {$et['people']} p JOIN {$et['items']} i ON i.id = p.item_id WHERE i.expo_id = %d", $id ) );
						foreach ( [ 'regs', 'items', 'packages', 'spaces', 'entries' ] as $k ) {
							$wpdb->delete( $et[ $k ], [ 'expo_id' => $id ] );
						}
						$wpdb->delete( $et['expos'], [ 'id' => $id ] );
						// phpcs:enable
					}
					// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					foreach ( [ 'reviewers', 'sessions', 'waitlist', 'answers' ] as $k ) {
						$wpdb->query( "DELETE x FROM {$rt[ $k ]} x JOIN {$rt['events']} e ON e.id = x.event_id WHERE e.uid = 'e2e-people-rev@e2e'" );
					}
					$wpdb->delete( $rt['events'], [ 'uid' => 'e2e-people-rev@e2e' ] );
					// phpcs:enable
					require_once ABSPATH . 'wp-admin/includes/user.php';
					foreach ( get_users(
						[
							'search'         => 'e2e-people-*',
							'search_columns' => [ 'user_login' ],
							'fields'         => 'ID',
						]
					) as $uid ) {
						wp_delete_user( (int) $uid );
					}
					foreach ( [ 'cic_people_held', 'cic_people_done' ] as $opt ) {
						$rows = (array) get_option( $opt, [] );
						$keep = array_filter( $rows, fn( $k ) => ! $people_mine( (string) $k, $pre ), ARRAY_FILTER_USE_KEY );
						if ( count( $keep ) !== count( $rows ) ) {
							update_option( $opt, $keep, false );
						}
					}
					if ( $expos ) {
						cic_expo_memo_reset();
						cic_expo_front_bust();
					}
					return new WP_REST_Response( [ 'deleted' => count( $gone ) + count( $expos ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/people-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$et    = cic_expo_tables();
					$rt    = cic_rev_tables();
					$admin = get_user_by( 'login', 'admin' );
					$orgs  = [];
					$org   = function ( string $name ) use ( &$orgs, $wpdb ) {
						if ( '' === $name ) {
							return 0;
						}
						if ( ! isset( $orgs[ $name ] ) ) {
							$had = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_org' AND post_status <> 'trash' AND post_title = %s ORDER BY ID LIMIT 1", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
							if ( ! $had ) {
								$had = (int) cic_org_create( $name, 'employer' );
								update_post_meta( $had, 'cic_e2e_people', 1 );
							}
							$orgs[ $name ] = $had;
						}
						return $orgs[ $name ];
					};
					$day   = wp_date( 'Y-m-d', time() + 30 * DAY_IN_SECONDS, cic_ev_tz() );
					$start = ( new DateTimeImmutable( $day . ' 10:00', cic_ev_tz() ) )->getTimestamp();
					$expo  = cic_expo_save(
						[
							'title'    => 'E2E People Expo ' . wp_generate_password( 6, false ),
							'start_ts' => $start,
							'end_ts'   => $start + 6 * HOUR_IN_SECONDS,
							'status'   => 'published',
						]
					);
					if ( is_wp_error( $expo ) ) {
						return $expo;
					}
					$now  = current_time( 'mysql', true );
					$regs = [];
					// phpcs:disable WordPress.DB.DirectDatabaseQuery
					foreach ( (array) $r['reps'] as $p ) {
						$o = $org( (string) ( $p['org'] ?? '' ) );
						if ( ! isset( $regs[ $o ] ) ) {
							$wpdb->insert(
								$et['regs'],
								[
									'expo_id' => $expo,
									'org_id'  => $o,
									'status'  => 'confirmed',
									'note'    => '',
									'created' => $now,
									'updated' => $now,
								]
							);
							$regs[ $o ] = (int) $wpdb->insert_id;
						}
						$wpdb->insert(
							$et['reps'],
							[
								'reg_id' => $regs[ $o ],
								'name'   => (string) $p['name'],
								'email'  => strtolower( (string) $p['email'] ),
							]
						);
					}
					if ( $r['panelists'] ) {
						$item = cic_expo_item_save(
							$expo,
							[
								'format' => 'panel',
								'title'  => 'E2E People Panel',
								'descr'  => 'About it.',
								'status' => 'published',
							]
						);
						if ( is_wp_error( $item ) ) {
							return $item;
						}
						foreach ( (array) $r['panelists'] as $p ) {
							$wpdb->insert(
								$et['people'],
								[
									'item_id' => $item,
									'name'    => (string) $p['name'],
									'email'   => strtolower( (string) $p['email'] ),
									'role'    => 'panelist',
									'status'  => 'accepted',
								]
							);
						}
					}
					// phpcs:enable
					$review = '';
					if ( $r['reviewers'] ) {
						$was = get_current_user_id();
						wp_set_current_user( $admin->ID );
						$row = cic_expo_review_create( $expo );
						wp_set_current_user( $was );
						if ( is_wp_error( $row ) ) {
							return $row;
						}
						$review = (string) $row['id'];
						foreach ( (array) $r['reviewers'] as $p ) {
							$rid = cic_rev_signup(
								$review,
								[
									'name'   => (string) $p['name'],
									'email'  => strtolower( (string) $p['email'] ),
									'org'    => (string) ( $p['org'] ?? '' ),
									'title'  => (string) ( $p['title'] ?? '' ),
									'bio'    => '',
									'areas'  => [],
									'mode'   => 'room',
									'public' => false,
								],
								0
							);
							$ok = is_wp_error( $rid ) ? $rid : cic_rev_set_status( $rid, 'approved' );
							if ( is_wp_error( $ok ) ) {
								return $ok;
							}
						}
					}
					$contacts = [];
					foreach ( (array) $r['contacts'] as $c ) {
						$o   = $org( (string) ( $c['org'] ?? '' ) );
						$cid = cic_rel_contact_save(
							0,
							[
								'name'  => (string) $c['name'],
								'email' => (string) $c['email'],
								'org'   => (string) $o,
							],
							true
						);
						if ( is_wp_error( $cid ) ) {
							return $cid;
						}
						update_post_meta( $cid, 'cic_e2e_people', 1 );
						if ( ! empty( $c['connect'] ) ) { // an approved alum account with the Contact's email and name, no job title and no Organization, connected to it
							$uid = wp_insert_user(
								[
									'user_login'   => 'e2e-people-' . substr( md5( strtolower( (string) $c['email'] ) ), 0, 8 ),
									'user_email'   => (string) $c['email'],
									'user_pass'    => wp_generate_password( 24 ),
									'display_name' => (string) $c['name'],
									'role'         => 'ci_alumni',
								]
							);
							if ( is_wp_error( $uid ) ) {
								return $uid;
							}
							update_user_meta( $uid, 'cic_status', 'approved' );
							if ( ! cic_contact_get( (int) $cid )['user'] ) {
								$ok = cic_contact_connect( (int) $cid, (int) $uid, 'email', (int) $admin->ID );
								if ( is_wp_error( $ok ) ) {
									return $ok;
								}
							}
						}
						$contacts[] = (int) $cid;
					}
					if ( $r['over'] ) {
						$y = ( new DateTimeImmutable( wp_date( 'Y-m-d', time() - DAY_IN_SECONDS, cic_ev_tz() ) . ' 10:00', cic_ev_tz() ) )->getTimestamp();
						$t = [
							'start_ts' => $y,
							'end_ts'   => $y + 6 * HOUR_IN_SECONDS,
						];
						$wpdb->update( $et['expos'], $t, [ 'id' => $expo ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						$wpdb->update( $rt['events'], $t, [ 'uid' => cic_expo_review_uid( (int) $expo ) ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_expo_memo_reset();
						cic_expo_front_bust();
					}
					if ( $r['cancel'] ) { // a cancelled Expo, over or not
						$wpdb->update( $et['expos'], [ 'status' => 'cancelled' ], [ 'id' => $expo ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_expo_memo_reset();
					}
					return new WP_REST_Response(
						[
							'expo'     => (int) $expo,
							'review'   => $review,
							'orgs'     => (object) $orgs,
							'contacts' => $contacts,
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/people-run',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $people_expos, $people_ofkeys, $people_tps ) {
					if ( $r['drop'] ) {
						foreach ( $people_tps( $people_ofkeys( $people_expos() ) ) as $t ) {
							if ( (string) $r['drop'] === $t['source'] ) {
								wp_delete_post( $t['id'], true );
							}
						}
					}
					return rest_ensure_response( $r['tick'] ? cic_people_tick( time() ) : cic_people_run( (string) $r['kind'], (string) $r['id'] ) );
				},
			]
		);
		// Hold the people lock for a few seconds, the way a run or staff's Link in progress does: POST ?secs=<n>. GET says
		// whether it's held now (by anyone), so a test can wait for the hold to start instead of sleeping.
		register_rest_route(
			'ci-e2e/v1',
			'/people-hold',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					if ( 'GET' === $r->get_method() ) { // asks without taking it, so it never gets in the hold's way
						global $wpdb;
						return new WP_REST_Response( [ 'held' => null !== $wpdb->get_var( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s)', cic_lock_name( 'people' ) ) ) ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					}
					if ( ! cic_lock( 'people', 0 ) ) {
						return new WP_REST_Response( [ 'held' => false ] );
					}
					sleep( min( 25, max( 1, (int) $r['secs'] ) ) );
					cic_unlock( 'people' );
					return new WP_REST_Response( [ 'held' => true ] );
				},
			]
		);
		// people-race POST { first, then, unheld, done }: in one request, as the daily run does, runs the Expo first; then
		// writes the option rows straight to the database, as another request (staff's Link or an Erasure) would between two
		// events: the held row unheld taken away and the done key done (→ 1) added; then runs the Expo then. { held, done }:
		// the two option rows as the database has them afterwards.
		register_rest_route(
			'ci-e2e/v1',
			'/people-race',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$row = fn( string $name ) => (array) maybe_unserialize( (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$put = fn( string $name, array $v ) => $wpdb->update( $wpdb->options, [ 'option_value' => maybe_serialize( $v ) ], [ 'option_name' => $name ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					cic_people_run( 'expo', (string) $r['first'] );
					$held = $row( 'cic_people_held' );
					unset( $held[ (string) $r['unheld'] ] );
					$put( 'cic_people_held', $held );
					$put( 'cic_people_done', $row( 'cic_people_done' ) + [ (string) $r['done'] => 1 ] );
					cic_people_run( 'expo', (string) $r['then'] );
					return new WP_REST_Response(
						[
							'held' => (object) $row( 'cic_people_held' ),
							'done' => (object) $row( 'cic_people_done' ),
						]
					);
				},
			]
		);
		// A Portfolio Reviews Event's Review Event that ended yesterday ("E2E People Review"), for the screen's section; people-reset deletes it.
		register_rest_route(
			'ci-e2e/v1',
			'/people-rev',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t     = cic_rev_tables()['events'];
					$tz    = cic_ev_tz();
					$start = ( new DateTimeImmutable( wp_date( 'Y-m-d', time() - DAY_IN_SECONDS, $tz ) . ' 10:00', $tz ) )->getTimestamp();
					$id    = cic_rev_id( 'e2e-people-rev@e2e', $start, $tz );
					$stamp = current_time( 'mysql', true );
					// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE id = %s", $id ) ) ) {
						$wpdb->insert(
							$t,
							[
								'id'       => $id,
								'uid'      => 'e2e-people-rev@e2e',
								'slug'     => cic_rev_slug( 'E2E People Review', $start, $tz, (array) $wpdb->get_col( "SELECT slug FROM $t" ) ),
								'title'    => 'E2E People Review',
								'loc'      => 'Room 1',
								'descr'    => 'Past.',
								'url'      => '',
								'start_ts' => $start,
								'end_ts'   => $start + 2 * HOUR_IN_SECONDS,
								'allday'   => 0,
								'status'   => 'active',
								'settings' => '{}',
								'zoom'     => '',
								'created'  => $stamp,
								'updated'  => $stamp,
							]
						);
					}
					$wpdb->update( $t, [ 'status' => $r['cancel'] ? 'cancelled' : 'active' ], [ 'id' => $id ] ); // with cancel: a cancelled one
					// phpcs:enable
					return new WP_REST_Response( [ 'id' => $id ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/people-state',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $people_expos, $people_ofkeys, $people_mine, $people_tps ) {
					$pre  = $people_ofkeys( $people_expos() );
					$mine = fn( $rows ) => (object) array_filter( (array) $rows, fn( $k ) => $people_mine( (string) $k, $pre ), ARRAY_FILTER_USE_KEY );
					$tps  = array_map( fn( $t ) => array_diff_key( $t, [ 'id' => 1 ] ), $pre ? $people_tps( $pre ) : [] );
					$cs   = [];
					foreach ( array_filter( array_map( 'trim', explode( ',', (string) $r['emails'] ) ) ) as $e ) {
						$cs[ strtolower( $e ) ] = cic_contact_by_email( $e );
					}
					return new WP_REST_Response(
						[
							'held'        => $mine( get_option( 'cic_people_held', [] ) ),
							'done'        => $mine( get_option( 'cic_people_done', [] ) ),
							'touchpoints' => $tps,
							'contacts'    => (object) $cs,
						]
					);
				},
			]
		);
		// Spec 48 (saved jobs report). Everything these make is named "E2E SJ …" (accounts: logins e2e-sj-…) and marked
		// with the meta cic_e2e_sj. sj-reset POST: deletes the Organizations (any status, the Trash too), job submissions and
		// accounts so marked or named, and puts the job feed back as setup.sh left it (the feed's cached copy, cic_jobs_fail,
		// cic_jobs_stale, cic_jobs_last_error, the stored jobs and cic_jobs_import deleted, then fetched again from the
		// fixture, which imports it: the HTTP stub above answers, so nothing reaches GitHub); { deleted }. sj-seed POST { orgs: [ { name, domains, site } ], students: [ { name, major,
		// year, saved: [ keys ], apps: [ tracker entries ] } ], others: [ { kind (alumni or faculty), name, saved, apps,
		// program and year (an alum's) } ] (spec 54 seeds trackers through apps), partner: [ { title, company, org (index
		// into orgs), link, location } ] }: employer Organizations, student accounts, other accounts and live partner jobs;
		// { orgs, students, others, partner } of their IDs. sj-feed POST { postings, state (ok, stale or failed), time }: the
		// job feed as the readers will read it, with no network call. Every stored job is deleted first, then: ok, the
		// cached copy and the postings imported as the only stored jobs; stale, the same, cic_jobs_import's time set to time
		// (default an hour ago) and cic_jobs_last_error set; failed, no copy and no stored jobs, cic_jobs_import deleted and
		// cic_jobs_fail and cic_jobs_last_error set, so cic_jobs_state() is failed; { state, key }.
		register_rest_route(
			'ci-e2e/v1',
			'/sj-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$like  = $wpdb->esc_like( 'E2E SJ ' ) . '%';
					$posts = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( 'ci_org', 'ci_job_sub' ) AND post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$posts = array_values(
						array_unique(
							array_merge(
								$posts,
								get_posts(
									[
										'post_type'   => [ 'ci_org', 'ci_job_sub' ],
										'post_status' => array_keys( get_post_stati() ),
										'numberposts' => -1,
										'fields'      => 'ids',
										'meta_key'    => 'cic_e2e_sj', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
									]
								)
							)
						)
					);
					foreach ( $posts as $id ) {
						wp_delete_post( $id, true );
					}
					require_once ABSPATH . 'wp-admin/includes/user.php';
					$users = array_unique(
						array_merge(
							get_users(
								[
									'search'         => 'e2e-sj-*',
									'search_columns' => [ 'user_login' ],
									'fields'         => 'ID',
								]
							),
							get_users(
								[
									'meta_key' => 'cic_e2e_sj', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
									'fields'   => 'ID',
								]
							)
						)
					);
					foreach ( $users as $uid ) {
						wp_delete_user( (int) $uid );
					}
					delete_transient( 'cic_jobsub_public' );
					delete_transient( cic_jobs_key() );
					delete_transient( 'cic_jobs_fail' );
					delete_option( 'cic_jobs_stale' );
					delete_option( 'cic_jobs_last_error' );
					ci_e2e_jobs_clear();
					cic_jobs_fetch( true ); // the fixture's postings, as setup.sh fetched them, imported again
					return new WP_REST_Response( [ 'deleted' => count( $posts ) + count( $users ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/sj-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$out = [
						'orgs'     => [],
						'students' => [],
						'others'   => [],
						'partner'  => [],
					];
					foreach ( (array) $r['orgs'] as $o ) {
						$id = cic_org_create( (string) ( $o['name'] ?? '' ), 'employer' );
						if ( is_wp_error( $id ) ) {
							return $id;
						}
						update_post_meta( $id, 'cic_domains', cic_clean_domains( (array) ( $o['domains'] ?? [] ) ) );
						if ( ! empty( $o['site'] ) ) {
							update_post_meta( $id, 'cic_org_site', esc_url_raw( (string) $o['site'] ) );
						}
						update_post_meta( $id, 'cic_e2e_sj', 1 );
						$out['orgs'][] = (int) $id;
					}
					$n    = 0;
					$user = function ( string $role, string $name, array $saved ) use ( &$n ) {
						++$n;
						$login = 'e2e-sj-' . $n . '-' . strtolower( wp_generate_password( 6, false ) );
						$uid   = wp_insert_user(
							[
								'user_login'   => $login,
								'user_email'   => $login . '@example.com',
								'user_pass'    => wp_generate_password( 20 ),
								'display_name' => $name,
								'role'         => $role,
							]
						);
						if ( is_wp_error( $uid ) ) {
							return $uid;
						}
						update_user_meta( $uid, 'cic_saved', array_values( array_map( 'strval', $saved ) ) );
						update_user_meta( $uid, 'cic_status', 'approved' );
						update_user_meta( $uid, 'cic_e2e_sj', 1 );
						return (int) $uid;
					};
					foreach ( (array) $r['students'] as $s ) {
						$uid = $user( 'ci_student', (string) ( $s['name'] ?? '' ), (array) ( $s['saved'] ?? [] ) );
						if ( is_wp_error( $uid ) ) {
							return $uid;
						}
						if ( ! empty( $s['major'] ) ) {
							update_user_meta( $uid, 'cic_major', (string) $s['major'] );
						}
						if ( ! empty( $s['year'] ) ) {
							update_user_meta( $uid, 'cic_grad_year', (int) $s['year'] );
						}
						if ( ! empty( $s['apps'] ) ) { // spec 54: the application tracker, as the account page saves it
							update_user_meta( $uid, 'cic_apps', array_values( (array) $s['apps'] ) );
						}
						$out['students'][] = $uid;
					}
					foreach ( (array) $r['others'] as $o ) {
						$kind = 'faculty' === ( $o['kind'] ?? '' ) ? 'faculty' : 'alumni';
						$uid  = $user( 'ci_' . $kind, (string) ( $o['name'] ?? '' ) ?: 'E2E SJ ' . ucfirst( $kind ), (array) ( $o['saved'] ?? [] ) );
						if ( is_wp_error( $uid ) ) {
							return $uid;
						}
						if ( ! empty( $o['apps'] ) ) {
							update_user_meta( $uid, 'cic_apps', array_values( (array) $o['apps'] ) );
						}
						if ( ! empty( $o['program'] ) ) {
							update_user_meta( $uid, 'cic_alum_program', (string) $o['program'] );
						}
						if ( ! empty( $o['year'] ) ) {
							update_user_meta( $uid, 'cic_alum_year', (int) $o['year'] );
						}
						$out['others'][] = $uid;
					}
					foreach ( (array) $r['partner'] as $j ) {
						$jid = wp_insert_post(
							[
								'post_type'   => 'ci_job_sub',
								'post_status' => 'private',
								'post_title'  => sanitize_text_field( (string) ( $j['title'] ?? '' ) ),
								'meta_input'  => [
									'cic_company'  => (string) ( $j['company'] ?? '' ),
									'cic_location' => (string) ( $j['location'] ?? '' ),
									'cic_link'     => (string) ( $j['link'] ?? '' ),
									'cic_type'     => 'Internship',
									'cic_org'      => (int) ( $out['orgs'][ (int) ( $j['org'] ?? -1 ) ] ?? 0 ),
									'cic_status'   => 'live',
									'cic_live_at'  => time(),
									'cic_e2e_sj'   => 1,
								],
							],
							true
						);
						if ( is_wp_error( $jid ) ) {
							return $jid;
						}
						$out['partner'][] = (int) $jid;
					}
					delete_transient( 'cic_jobsub_public' );
					return new WP_REST_Response( $out );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/sj-feed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$key      = cic_jobs_key();
					$postings = array_values( array_filter( (array) $r['postings'], 'is_array' ) );
					$state    = (string) $r['state'];
					$error    = [
						'time' => time(),
						'msg'  => 'E2E',
					];
					ci_e2e_jobs_clear();
					if ( 'failed' === $state ) {
						delete_transient( $key );
						delete_option( 'cic_jobs_stale' );
						set_transient( 'cic_jobs_fail', 'E2E', HOUR_IN_SECONDS );
						update_option( 'cic_jobs_last_error', $error, false );
					} else {
						$state = 'stale' === $state ? 'stale' : 'ok';
						set_transient( $key, $postings, HOUR_IN_SECONDS );
						delete_transient( 'cic_jobs_fail' );
						$imp = cic_jobs_import( $postings );
						if ( $imp && 'stale' === $state ) {
							update_option( 'cic_jobs_import', [ 'time' => (int) $r['time'] ? (int) $r['time'] : time() - HOUR_IN_SECONDS ] + $imp, false );
						}
						if ( 'stale' === $state ) {
							update_option(
								'cic_jobs_stale',
								[
									'key'  => $key,
									'time' => (int) $r['time'] ? (int) $r['time'] : time() - HOUR_IN_SECONDS,
									'data' => $postings,
								],
								false
							);
							update_option( 'cic_jobs_last_error', $error, false );
						} else {
							delete_option( 'cic_jobs_last_error' );
						}
					}
					return new WP_REST_Response(
						[
							'state' => $state,
							'key'   => $key,
						]
					);
				},
			]
		);
		// Spec 53 (Jobs › Active and Closed). jobs-import POST { postings }: cic_jobs_import() of those postings, as a read
		// of the feed would run it, without clearing the stored jobs first; { note } (null when there was nothing to
		// import). jobs-list GET: every stored job, in the feed's order, as [ { id, title, state, hidden, closed } ].
		register_rest_route(
			'ci-e2e/v1',
			'/jobs-import',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					return new WP_REST_Response( [ 'note' => cic_jobs_import( array_values( array_filter( (array) $r['postings'], 'is_array' ) ) ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/jobs-list',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () {
					return new WP_REST_Response(
						array_map(
							fn( $j ) => [
								'id'     => $j['id'],
								'title'  => (string) ( $j['data']['title'] ?? '' ),
								'state'  => $j['state'],
								'hidden' => $j['hidden'],
								'closed' => $j['closed'],
							],
							cic_jobs_records()
						)
					);
				},
			]
		);
		// Spec 55 (Jobs › Trends). trends-read POST { mode: '' | 'down' | 'missing', force (default true) }: sets the GitHub
		// stub's switch (ci_e2e_trends), then cic_trends_read( force ); answers the read's note. trends-reset POST: the
		// kept copies, the last read and the switch deleted, and the feed setting back to its default.
		register_rest_route(
			'ci-e2e/v1',
			'/trends-read',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					update_option( 'ci_e2e_trends', sanitize_key( (string) $r['mode'] ), false );
					return new WP_REST_Response( cic_trends_read( false !== $r['force'] ) );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/trends-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					foreach ( [ 'cic_trends_read', 'cic_trends_skills', 'cic_trends_timing', 'cic_trends_pay', 'ci_e2e_trends', 'cic_jobs' ] as $o ) {
						delete_option( $o );
					}
					wp_clear_scheduled_hook( 'cic_trends_read' );
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// Spec 49 (knowledge pages). Test pages are titled "E2E KP …" and marked with the meta cic_e2e_kp; their Events and
		// Expos come from plan-event and plan-expo, their Organizations from relp-seed. kp-reset POST: deletes the
		// ci_knowledge posts so titled or marked (any status), then runs plan-reset (its Events and Expos, then task-reset and
		// relp-reset: the Organizations, the module switch back on, the admin's Manage relationships taken away); { deleted }.
		// kp-seed POST { pages: [ { title, kind, text, events, expos, orgs, at? } ] }: each written through cic_kp_add() as
		// user 1 (the admin), then marked, and with at (Y-m-d) its post_modified set to noon that day, so the order by Updated
		// can be tested; { ids }, or the first refusal. kp-get GET ?id=: the stored post as written, { status, type, title, text,
		// author, meta: { key: [ values ] } of its cic_kp_* meta }, 404 when there is no such post.
		register_rest_route(
			'ci-e2e/v1',
			'/kp-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$like  = $wpdb->esc_like( 'E2E KP ' ) . '%';
					$pages = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_knowledge' AND post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$pages = array_values(
						array_unique(
							array_merge(
								$pages,
								get_posts(
									[
										'post_type'   => 'ci_knowledge',
										'post_status' => array_keys( get_post_stati() ),
										'numberposts' => -1,
										'fields'      => 'ids',
										'meta_key'    => 'cic_e2e_kp', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
									]
								)
							)
						)
					);
					foreach ( $pages as $id ) {
						wp_delete_post( $id, true );
					}
					rest_do_request( new WP_REST_Request( 'POST', '/ci-e2e/v1/plan-reset' ) );
					return new WP_REST_Response( [ 'deleted' => count( $pages ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/kp-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$ids = [];
					foreach ( (array) $r['pages'] as $p ) {
						$id = cic_kp_add( (array) $p, 1 );
						if ( is_wp_error( $id ) ) {
							return $id;
						}
						update_post_meta( $id, 'cic_e2e_kp', 1 );
						if ( ! empty( $p['at'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $p['at'] ) ) {
							$at = (string) $p['at'] . ' 12:00:00';
							$GLOBALS['wpdb']->update(
								$GLOBALS['wpdb']->posts,
								[
									'post_modified'     => $at,
									'post_modified_gmt' => get_gmt_from_date( $at ),
								],
								[ 'ID' => $id ]
							);
							clean_post_cache( $id );
						}
						$ids[] = (int) $id;
					}
					return new WP_REST_Response( [ 'ids' => $ids ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/kp-get',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$p = get_post( (int) $r['id'] );
					if ( ! $p ) {
						return new WP_Error( 'e2e_no_page', 'No such post.', [ 'status' => 404 ] );
					}
					$meta = [];
					foreach ( get_post_meta( $p->ID ) as $k => $v ) {
						if ( 0 === strpos( $k, 'cic_kp_' ) ) {
							$meta[ $k ] = array_map( 'maybe_unserialize', $v );
						}
					}
					return new WP_REST_Response(
						[
							'status' => (string) $p->post_status,
							'type'   => (string) $p->post_type,
							'title'  => (string) $p->post_title,
							'text'   => (string) $p->post_content,
							'author' => (int) $p->post_author,
							'meta'   => (object) $meta,
						]
					);
				},
			]
		);
		// Remove a partner from their organization, the way staff or a colleague does: ?login=<login>
		register_rest_route(
			'ci-e2e/v1',
			'/expo-unlink',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u = get_user_by( 'login', (string) $r['login'] );
					if ( $u ) {
						cic_org_remove_member( $u->ID );
					}
					return new WP_REST_Response( [ 'ok' => (bool) $u ] );
				},
			]
		);
		// Put a removed partner back in another's organization, approved, the way the seed does: ?login=<login>&to=<login>.
		// ?org=<id> in place of to= puts them back in that organization (one whose only member was removed).
		register_rest_route(
			'ci-e2e/v1',
			'/expo-relink',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u   = get_user_by( 'login', (string) $r['login'] );
					$to  = get_user_by( 'login', (string) $r['to'] );
					$oid = $r['org'] ? (int) $r['org'] : ( $to ? cic_user_org( $to->ID ) : 0 );
					if ( ! $u || ! $oid ) {
						return new WP_Error( 'e2e_no_user', 'No such user.', [ 'status' => 404 ] );
					}
					$u->set_role( 'ci_employer' );
					update_user_meta( $u->ID, 'cic_status', 'approved' );
					delete_user_meta( $u->ID, 'cic_prev_role' );
					cic_org_link( $u->ID, $oid );
					return new WP_REST_Response( [ 'org' => cic_user_org( $u->ID ) ] );
				},
			]
		);
		// The Search snippet's one-time copy from excerpts (1.46.0): run it now, as an upgrade would. ?again=1 runs it
		// without clearing its done-flag first, to show a second run changes nothing.
		register_rest_route(
			'ci-e2e/v1',
			'/snippet-migrate',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					if ( ! $r['again'] ) {
						delete_option( 'ci_snippet_v1' );
					}
					ci_snippet_from_excerpts();
					return [ 'done' => (bool) get_option( 'ci_snippet_v1' ) ];
				},
			]
		);
		// Change an account's kind, the way staff do: ?user=<login>&kind=student|faculty|alumni|employer sets its role;
		// kind=suspended suspends it (cic_acct_suspend()); kind= (empty) puts back the role it had before the first change
		// and reactivates a suspended account. ?optout=1|0 sets or clears the Return Invitation opt-out (user meta
		// cic_expo_no_invites) instead. Returns its kind and status.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-kind',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u = get_user_by( 'login', (string) $r['user'] );
					if ( ! $u ) {
						return new WP_Error( 'e2e_no_user', 'No such user.', [ 'status' => 404 ] );
					}
					if ( null !== $r['optout'] ) {
						if ( (int) $r['optout'] ) {
							update_user_meta( $u->ID, 'cic_expo_no_invites', time() );
						} else {
							delete_user_meta( $u->ID, 'cic_expo_no_invites' );
						}
					} else {
						$kind = sanitize_key( (string) $r['kind'] );
						$kept = (string) get_user_meta( $u->ID, 'ci_e2e_kind_role', true );
						if ( '' === $kind ) {
							if ( 'suspended' === cic_user_status( $u->ID ) ) {
								cic_acct_suspend( $u->ID, false );
								$u = get_userdata( $u->ID );
							}
							if ( '' !== $kept ) {
								$u->set_role( $kept );
							}
							delete_user_meta( $u->ID, 'ci_e2e_kind_role' );
						} else {
							if ( '' === $kept ) {
								update_user_meta( $u->ID, 'ci_e2e_kind_role', (string) reset( $u->roles ) );
							}
							if ( 'suspended' === $kind ) {
								cic_acct_suspend( $u->ID, true );
							} else {
								$u->set_role( 'ci_' . $kind );
							}
						}
					}
					return new WP_REST_Response(
						[
							'kind'   => cic_user_kind( $u->ID ),
							'status' => cic_user_status( $u->ID ),
						]
					);
				},
			]
		);
		// Move on a year: the seeded Expo ended 30 days ago and is marked past, and a new published Expo 200 days out has
		// copies of its Sponsorship Packages: POST ?id=<seeded id>. Returns the new Expo's id and its Table and Sponsor
		// packages, as expo-seed does.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-next',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$id = (int) $r['id'];
					$e  = cic_expo_get( $id );
					if ( ! $e ) {
						return new WP_Error( 'e2e_no_expo', 'No such Expo.', [ 'status' => 404 ] );
					}
					$ago = time() - 30 * DAY_IN_SECONDS;
					$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_expo_tables()['expos'],
						[
							'start_ts' => $ago - 6 * HOUR_IN_SECONDS,
							'end_ts'   => $ago,
							'status'   => 'past',
						],
						[ 'id' => $id ]
					);
					$start = ( new DateTime( 'today', new DateTimeZone( 'America/Chicago' ) ) )->modify( '+200 days' )->setTime( 10, 0 )->getTimestamp();
					$next  = cic_expo_save(
						[
							'title'    => 'Illinois Design Expo (next)',
							'start_ts' => $start,
							'end_ts'   => $start + 6 * HOUR_IN_SECONDS,
							'venue'    => 'Krannert Center',
							'address'  => '500 S Goodwin Ave, Urbana',
							'intro'    => 'Meet the designers again.',
							'status'   => 'published',
						]
					);
					if ( is_wp_error( $next ) ) {
						return $next;
					}
					cic_expo_copy_packages( $id, $next );
					$pk = array_column( cic_expo_packages( $next ), 'id', 'name' );
					return new WP_REST_Response(
						[
							'id'      => $next,
							'table'   => (int) ( $pk['Table'] ?? 0 ),
							'sponsor' => (int) ( $pk['Sponsor'] ?? 0 ),
						]
					);
				},
			]
		);
		// Set an Expo's status directly (to undo marking it past in the staff screens): ?id=<id>&status=<status>
		register_rest_route(
			'ci-e2e/v1',
			'/expo-status',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = cic_expo_save( [ 'status' => (string) $r['status'] ], (int) $r['id'] );
					return is_wp_error( $id ) ? $id : new WP_REST_Response( [ 'status' => cic_expo_get( $id )['status'] ] );
				},
			]
		);
		// Make an alum an employer in another's organization, or take that away: ?login=<alum>&to=<login>&status=approved|revoked.
		// status=revoked keeps the organization link (as a revoked alum's account does); status=off removes both.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-alum-employer',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u = get_user_by( 'login', (string) $r['login'] );
					if ( ! $u ) {
						return new WP_Error( 'e2e_no_user', 'No such user.', [ 'status' => 404 ] );
					}
					$status = (string) $r['status'];
					if ( 'off' === $status ) {
						delete_user_meta( $u->ID, 'cic_emp_req' );
						delete_user_meta( $u->ID, 'cic_org' );
					} else {
						update_user_meta( $u->ID, 'cic_emp_req', [ 'status' => 'approved' === $status ? 'approved' : 'revoked' ] );
						$to = get_user_by( 'login', (string) $r['to'] );
						if ( $to ) {
							cic_org_link( $u->ID, cic_user_org( $to->ID ) );
						}
					}
					return new WP_REST_Response( [ 'alum_employer' => cic_is_alum_employer( $u->ID ) ] );
				},
			]
		);
		// Tick or untick a Sponsorship Package's Active box, the way staff do: ?id=<package id>&on=1|0
		register_rest_route(
			'ci-e2e/v1',
			'/expo-pkg-active',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$p = cic_expo_package_get( (int) $r['id'] );
					if ( ! $p ) {
						return new WP_Error( 'e2e_no_pkg', 'No such package.', [ 'status' => 404 ] );
					}
					$id = cic_expo_package_save( $p['expo_id'], [ 'active' => (int) $r['on'] ? 1 : 0 ], $p['id'] );
					return is_wp_error( $id ) ? $id : new WP_REST_Response( [ 'active' => cic_expo_package_get( $id )['active'] ] );
				},
			]
		);
		// Expo Attendees without signing in: POST ?id=<expo id>&email=<address> adds that account as an attending student (the
		// privacy tests use a throwaway person who can't sign in); GET returns that Expo's counts and whether they have a row.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-attendee',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$id = (int) $r['id'];
					$u  = get_user_by( 'email', sanitize_email( (string) $r['email'] ) );
					$t  = cic_expo_tables()['attendees'];
					if ( 'POST' === $r->get_method() && $u ) {
						$now = current_time( 'mysql', true );
						if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
							$t,
							[
								'expo_id' => $id,
								'user_id' => $u->ID,
								'kind'    => 'student',
								'source'  => 'signup',
								'status'  => 'attending',
								'created' => $now,
								'updated' => $now,
							]
						) ) {
							return ci_e2e_db_error();
						}
					}
					return new WP_REST_Response(
						[
							'counts' => cic_expo_attend_counts( $id ),
							'rows'   => $u ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id = %d", $u->ID ) ) : 0, // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						]
					);
				},
			]
		);
		// End an Expo now, the way its day passing does (its day moves to two hours ago, still published): ?id=<id>&on=1.
		// ?days_ago=<n> ends it n days ago. ?on=0 puts its day back. Returns its start and end.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-end',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$id  = (int) $r['id'];
					$e   = cic_expo_get( $id );
					$key = 'ci_e2e_expo_day_' . $id;
					if ( ! $e ) {
						return new WP_Error( 'e2e_no_expo', 'No such Expo.', [ 'status' => 404 ] );
					}
					if ( (int) $r['on'] ) {
						if ( ! get_option( $key ) ) {
							update_option( $key, [ $e['start_ts'], $e['end_ts'] ], false );
						}
						$ago = max( 0, (int) $r['days_ago'] ) * DAY_IN_SECONDS; // ?days_ago=<n>: ended n days ago
						$day = [ time() - $ago - 2 * HOUR_IN_SECONDS, time() - $ago - HOUR_IN_SECONDS ];
					} else {
						$day = get_option( $key ) ? get_option( $key ) : [ $e['start_ts'], $e['end_ts'] ];
						delete_option( $key );
					}
					$wpdb->update(
						cic_expo_tables()['expos'],
						[
							'start_ts' => (int) $day[0],
							'end_ts'   => (int) $day[1],
						],
						[ 'id' => $id ]
					); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					return new WP_REST_Response(
						[
							'start' => (int) $day[0],
							'end'   => (int) $day[1],
						]
					);
				},
			]
		);
		// Give an organization a logo chosen from the Media Library (no cic_expo_logo marker): ?org=<name>. Returns its id.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-unmarked-thumb',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$org = get_page_by_title( (string) $r['org'], OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					if ( ! $org ) {
						return new WP_Error( 'e2e_no_org', 'No such organization.', [ 'status' => 404 ] );
					}
					$att = wp_insert_attachment(
						[
							'post_title'     => 'Staff pick',
							'post_mime_type' => 'image/png',
							'post_status'    => 'inherit',
						],
						'',
						0
					);
					update_post_meta( $org->ID, '_thumbnail_id', $att );
					return new WP_REST_Response( [ 'id' => (int) $att ] );
				},
			]
		);
		// What an organization's logo is now, and whether an attachment still exists: ?org=<name>&att=<id>
		register_rest_route(
			'ci-e2e/v1',
			'/expo-thumb',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$org = get_page_by_title( (string) $r['org'], OBJECT, 'ci_org' ); // phpcs:ignore WordPress.WP.DeprecatedFunctions
					return new WP_REST_Response(
						[
							'thumb'  => $org ? (int) get_post_meta( $org->ID, '_thumbnail_id', true ) : 0,
							'exists' => (bool) get_post( (int) $r['att'] ),
						]
					);
				},
			]
		);
		// Agree to the student information terms, or take that away: ?login=<login>&on=1|0
		register_rest_route(
			'ci-e2e/v1',
			'/dir-terms',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u = get_user_by( 'login', (string) $r['login'] );
					if ( ! $u ) {
						return new WP_Error( 'e2e_no_user', 'No such user.', [ 'status' => 404 ] );
					}
					if ( (int) $r['on'] ) {
						update_user_meta( $u->ID, 'cic_student_terms', CIC_STUDENT_TERMS_VERSION );
					} else {
						delete_user_meta( $u->ID, 'cic_student_terms' );
					}
					return new WP_REST_Response( [ 'agreed' => cic_student_terms_ok( $u->ID ) ] );
				},
			]
		);
		// Make ?login= a Presenter: POST signs them up for the Expo and adds them, accepted, to a new published Panel
		// (returns { item, person }); DELETE ?person= removes that place.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-presenter',
			[
				'methods'             => 'POST, DELETE',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					if ( 'DELETE' === $r->get_method() ) {
						return new WP_REST_Response( [ 'removed' => cic_expo_person_remove( (int) $r['person'] ) ] );
					}
					$e = cic_expo_current();
					$u = get_user_by( 'login', (string) $r['login'] );
					if ( ! $e || ! $u ) {
						return new WP_Error( 'e2e_no_expo', 'No Expo or person.', [ 'status' => 404 ] );
					}
					$a = cic_expo_attend( (int) $e['id'], (int) $u->ID, 'signup', true );
					if ( is_wp_error( $a ) && 'cic_expo_already' !== $a->get_error_code() ) {
						return $a;
					}
					$pn = cic_expo_item_save(
						$e['id'],
						[
							'format' => 'panel',
							'title'  => 'Show-to panel',
							'descr'  => 'About it.',
							'status' => 'published',
						]
					);
					if ( is_wp_error( $pn ) ) {
						return $pn;
					}
					$p = cic_expo_person_add(
						$pn,
						[
							'role'    => 'panelist',
							'user_id' => (int) $u->ID,
						]
					);
					if ( is_wp_error( $p ) ) {
						return $p;
					}
					$wpdb->update( cic_expo_tables()['people'], [ 'status' => 'accepted' ], [ 'id' => $p ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					return new WP_REST_Response(
						[
							'item'   => $pn,
							'person' => $p,
						]
					);
				},
			]
		);
		// A published Panel with ?login=<e2e login> invited to it as a Panelist (no email sent): ?title=&start=&end=&space=
		// (times as in /expo-item). Returns the item, the invitation's person id and the query of its Accept and Decline links.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-invite',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) use ( $expo_at, $expo_space ) {
					$e = cic_expo_current();
					$u = get_user_by( 'login', (string) $r['login'] );
					if ( ! $e || ! $u ) {
						return new WP_Error( 'e2e_no_expo', 'No Expo or person.', [ 'status' => 404 ] );
					}
					$pn = cic_expo_item_save(
						$e['id'],
						[
							'format' => 'panel',
							'title'  => (string) ( $r['title'] ?? 'A Panel' ),
							'descr'  => 'About it.',
							'status' => 'published',
						]
					);
					if ( is_wp_error( $pn ) ) {
						return $pn;
					}
					if ( $r['start'] ) {
						$ok = cic_expo_entry_save(
							$e['id'],
							[
								'start_ts' => $expo_at( $e, (string) $r['start'] ),
								'end_ts'   => $expo_at( $e, (string) $r['end'] ),
								'space_id' => $expo_space( $e, (string) $r['space'] ),
							],
							cic_expo_item_entry( $pn )['id']
						);
						if ( is_wp_error( $ok ) ) {
							return $ok;
						}
					}
					$p = cic_expo_person_add(
						$pn,
						[
							'role'    => 'panelist',
							'user_id' => (int) $u->ID,
							'pool'    => 'faculty',
						]
					);
					if ( is_wp_error( $p ) ) {
						return $p;
					}
					$row  = cic_expo_person_get( $p );
					$link = fn( $do ) => [
						'panel' => (string) $p,
						'do'    => $do,
						'sig'   => cic_sign( cic_expo_invite_data( $p, $do, (string) $row['invited'] ) ),
					];
					return new WP_REST_Response(
						[
							'item'    => $pn,
							'person'  => $p,
							'accept'  => $link( 'accept' ),
							'decline' => $link( 'decline' ),
						]
					);
				},
			]
		);
		// A staff decision on a Program Pitch: ?id=<pitch id>&action=approve|decline|changes&note=<text>
		register_rest_route(
			'ci-e2e/v1',
			'/expo-pitch-act',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$p = cic_expo_pitch_act( (int) $r['id'], (string) $r['action'], true, (string) $r['note'] );
					return is_wp_error( $p ) ? $p : new WP_REST_Response( [ 'status' => $p['status'] ] );
				},
			]
		);
		// Age a Panel invitation: ?id=<person id>&days=<n> moves its `invited` time n days back (which voids its links).
		register_rest_route(
			'ci-e2e/v1',
			'/expo-invite-age',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$p = cic_expo_person_get( (int) $r['id'] );
					if ( ! $p || ! $p['invited'] ) {
						return new WP_Error( 'e2e_no_invite', 'No such invitation.', [ 'status' => 404 ] );
					}
					$at = gmdate( 'Y-m-d H:i:s', (int) strtotime( $p['invited'] . ' UTC' ) - (int) $r['days'] * DAY_IN_SECONDS );
					$wpdb->update( cic_expo_tables()['people'], [ 'invited' => $at ], [ 'id' => $p['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					return new WP_REST_Response( [ 'invited' => $at ] );
				},
			]
		);
		// A staff action on a Table Registration (until the Expo admin screens exist): ?rid=<id>&action=<action>&note=<text>
		register_rest_route(
			'ci-e2e/v1',
			'/expo-act',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$reg = cic_expo_reg_act( (int) $r['rid'], (string) $r['action'], true, (string) $r['note'] );
					return is_wp_error( $reg ) ? $reg : new WP_REST_Response( [ 'status' => $reg['status'] ] );
				},
			]
		);
		// Put an approved account back to waiting for approval, the way a new sign-up waits (Pending role, the role it asked
		// for in cic_req_role): ?login=<login>&on=1. ?on=0 approves it again with its own role.
		register_rest_route(
			'ci-e2e/v1',
			'/pending-account',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$u = get_user_by( 'login', (string) $r['login'] );
					if ( ! $u ) {
						return new WP_Error( 'e2e_no_user', 'No such user.', [ 'status' => 404 ] );
					}
					if ( (int) $r['on'] ) {
						$role = (string) reset( $u->roles );
						if ( 'ci_pending' !== $role ) {
							update_user_meta( $u->ID, 'ci_e2e_role', $role );
							update_user_meta( $u->ID, 'cic_req_role', preg_replace( '/^ci_/', '', $role ) );
						}
						$u->set_role( 'ci_pending' );
						update_user_meta( $u->ID, 'cic_status', 'pending' );
					} else {
						$role = (string) get_user_meta( $u->ID, 'ci_e2e_role', true );
						if ( '' !== $role ) {
							$u->set_role( $role );
						}
						update_user_meta( $u->ID, 'cic_status', 'approved' );
						delete_user_meta( $u->ID, 'ci_e2e_role' );
						delete_user_meta( $u->ID, 'cic_req_role' );
					}
					return new WP_REST_Response(
						[
							'kind'   => cic_user_kind( $u->ID ),
							'status' => cic_user_status( $u->ID ),
						]
					);
				},
			]
		);
		// Inquiries for the account page's Recent inquiries (spec 61). inq-make POST { title, status ('new', 'replied' or
		// 'closed'; default 'new'), ago (days back; default 0) }: a private ci_inquiry with that title, dated that many days
		// back, its status set as staff set it (cic_inq_set_status(), which clears the New count's cache); { id }. inq-reset
		// POST: deletes for good every inquiry titled "E2E Inquiry Account …"; { removed }.
		register_rest_route(
			'ci-e2e/v1',
			'/inq-make',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$when = time() - (int) $r['ago'] * DAY_IN_SECONDS;
					$id   = wp_insert_post(
						[
							'post_type'     => 'ci_inquiry',
							'post_status'   => 'private',
							'post_title'    => (string) $r['title'],
							'post_content'  => "Interest: Other\nName: E2E Inquiry\nEmail: inquiry@e2e.example\n\nHello",
							'post_date'     => wp_date( 'Y-m-d H:i:s', $when ),
							'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $when ),
						],
						true
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					$status = (string) $r['status'];
					cic_inq_set_status( $id, '' !== $status ? $status : 'new' );
					return new WP_REST_Response( [ 'id' => (int) $id ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/inq-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					global $wpdb;
					$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_inquiry' AND post_title LIKE %s", $wpdb->esc_like( 'E2E Inquiry Account ' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					foreach ( $ids as $id ) {
						wp_delete_post( (int) $id, true );
					}
					delete_transient( 'cic_inq_new' );
					return new WP_REST_Response( [ 'removed' => count( $ids ) ] );
				},
			]
		);
		// Give a Table Registration its table label, the way staff do: ?rid=<id>&tbl=<label>
		register_rest_route(
			'ci-e2e/v1',
			'/expo-table',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$ok = cic_expo_reg_set_table( (int) $r['rid'], (string) $r['tbl'] );
					return is_wp_error( $ok ) ? $ok : new WP_REST_Response( [ 'ok' => $ok ] );
				},
			]
		);
		// The Expo menu (the ci-expo location's menu): GET its items' labels in order and whether the 1.44.0 migration ran.
		// POST ?do=reset takes the Program and My Expo out of it and forgets the migration (a menu made before them);
		// ?do=remove&view=… removes that page's item, as an editor would; ?do=restore makes it again as a new site has it.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-menu',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$menu  = (int) ( get_nav_menu_locations()['ci-expo'] ?? 0 );
					$ids   = (array) get_option( 'ci_pages', [] );
					$items = fn() => $menu ? (array) wp_get_nav_menu_items( $menu, [ 'post_status' => 'any' ] ) : [];
					if ( ! $menu ) {
						return new WP_Error( 'ci_e2e', 'No Expo menu.', [ 'status' => 404 ] );
					}
					$do = (string) $r['do'];
					if ( 'reset' === $do || 'remove' === $do ) {
						$drop = 'reset' === $do ? CI_EXPO_MENU_V2 : [ (string) $r['view'] ];
						$drop = array_map( fn( $v ) => (int) ( $ids[ $v ] ?? -1 ), $drop );
						foreach ( $items() as $i ) {
							if ( in_array( (int) $i->object_id, $drop, true ) ) {
								wp_delete_post( $i->ID, true );
							}
						}
						if ( 'reset' === $do ) {
							delete_option( 'ci_expo_menu_v2' );
						}
					} elseif ( 'restore' === $do ) {
						foreach ( $items() as $i ) {
							wp_delete_post( $i->ID, true );
						}
						foreach ( CI_EXPO_MENU as [ $v, $label ] ) {
							ci_menu_add_page_item( $menu, $v, $label );
						}
						update_option( 'ci_expo_menu_v2', 1, false );
					}
					wp_cache_flush();
					return new WP_REST_Response(
						[
							'labels' => array_map( fn( $i ) => $i->title, $items() ),
							'v2'     => (bool) get_option( 'ci_expo_menu_v2' ),
						]
					);
				},
			]
		);
		// The My Expo page and the 1.45.0 migration (ci_expo_my_v2): GET whether the Expo Survey and opt-out features are
		// on it, whether the migration ran, its revision count and its content. POST ?do=reset takes both features out (all
		// but ?keep=<id>) and forgets the migration, as a page made before them; ?do=remove&s=<id> removes that feature, as
		// an editor would; ?do=restore puts back what the page had before the first reset.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-my-page',
			[
				'methods'             => 'GET, POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) ( ( (array) get_option( 'ci_pages', [] ) )['expo-my'] ?? 0 );
					if ( ! $id || ! get_post( $id ) ) {
						return new WP_Error( 'ci_e2e', 'No My Expo page.', [ 'status' => 404 ] );
					}
					$content = fn() => (string) get_post_field( 'post_content', $id, 'raw' );
					$bare    = fn( $s ) => '<!-- wp:ci/section {"s":"' . $s . '","c":true} /-->';
					$block   = fn( $s ) => ci_expo_my_v2_block( $s ); // a feature in its section with its heading
					$save    = function ( $c ) use ( $id ) {
						wp_update_post(
							[
								'ID'           => $id,
								'post_content' => wp_slash( $c ),
							]
						);
						clean_post_cache( $id );
					};
					$do      = (string) $r['do'];
					if ( 'reset' === $do ) {
						if ( false === get_option( 'ci_e2e_my_page_was' ) ) {
							update_option( 'ci_e2e_my_page_was', $content(), false );
						}
						$c = $content();
						foreach ( array_diff( [ 'expo.survey', 'expo.optout' ], [ (string) $r['keep'] ] ) as $s ) {
							$c = str_replace( [ "\n\n" . $block( $s ), $block( $s ), "\n\n" . $bare( $s ), $bare( $s ) ], '', $c );
						}
						$save( $c );
						delete_option( 'ci_expo_my_v2' );
					} elseif ( 'remove' === $do ) {
						$save( str_replace( [ "\n\n" . $block( (string) $r['s'] ), $block( (string) $r['s'] ), "\n\n" . $bare( (string) $r['s'] ), $bare( (string) $r['s'] ) ], '', $content() ) );
					} elseif ( 'restore' === $do ) {
						$was = get_option( 'ci_e2e_my_page_was' );
						if ( false !== $was ) {
							$save( (string) $was );
							delete_option( 'ci_e2e_my_page_was' );
						}
						update_option( 'ci_expo_my_v2', 1, false );
					}
					wp_cache_flush();
					$c = $content();
					return new WP_REST_Response(
						[
							'survey'    => false !== strpos( $c, '"s":"expo.survey"' ),
							'optout'    => false !== strpos( $c, '"s":"expo.optout"' ),
							'v2'        => (bool) get_option( 'ci_expo_my_v2' ),
							'revisions' => count( wp_get_post_revisions( $id ) ),
							'content'   => $c,
							'blocks'    => [
								'survey' => $block( 'expo.survey' ),
								'optout' => $block( 'expo.optout' ),
							],
						]
					);
				},
			]
		);
		// A published page "Expo features test" holding the four Expo features (created once, then kept up to date). Returns its link.
		// DELETE removes it, so later specs that count pages (15-convert) don't see it.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-page',
			[
				'methods'             => 'POST, DELETE',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$content = implode(
						"\n\n",
						array_map(
							fn( $s ) => '<!-- wp:ci/section {"s":"expo.' . $s . '","c":true} /-->',
							// ?features=program,my,…: these features instead (lowercase names only)
							$r['features'] ? array_filter( explode( ',', (string) $r['features'] ), fn( $f ) => (bool) preg_match( '/^[a-z]+$/', $f ) ) : [ 'when', 'packages', 'register', 'exhibitors' ]
						)
					);
					$was  = get_posts(
						[
							'post_type'   => 'page',
							'title'       => 'Expo features test',
							'post_status' => 'any',
							'numberposts' => 1,
						]
					);
					$page = [
						'post_type'    => 'page',
						'post_title'   => 'Expo features test',
						'post_status'  => 'publish',
						'post_content' => wp_slash( $content ),
					];
					if ( 'DELETE' === $r->get_method() ) {
						foreach ( $was as $p ) {
							wp_delete_post( $p->ID, true );
						}
						return new WP_REST_Response( [ 'deleted' => count( $was ) ] );
					}
					if ( $was ) {
						$page['ID'] = $was[0]->ID;
					}
					$id = $was ? wp_update_post( $page, true ) : wp_insert_post( $page, true );
					return is_wp_error( $id ) ? $id : new WP_REST_Response(
						[
							'id'   => $id,
							'link' => get_permalink( $id ),
						]
					);
				},
			]
		);
		// A published page "Expo show-to test" of Group blocks, one for each "Show to" value, each saying who it's for
		// ("Group for students only"…; the first, with no value, "Group for everyone"). Created once, then kept up to date;
		// returns its id and link. DELETE removes it, so later specs that count pages (15-convert, 01-public) don't see it.
		register_rest_route(
			'ci-e2e/v1',
			'/expo-page2',
			[
				'methods'             => 'POST, DELETE',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$groups  = [
						''           => 'everyone',
						'signed-out' => 'signed-out visitors only',
						'students'   => 'students only',
						'faculty'    => 'faculty only',
						'alumni'     => 'alumni only',
						'partners'   => 'partners only',
						'exhibitors' => 'exhibitors only',
						'attendees'  => 'expo attendees only',
						'presenters' => 'presenters only',
					];
					$content = '';
					foreach ( $groups as $v => $who ) {
						$content .= '<!-- wp:group ' . ( '' === $v ? '' : wp_json_encode( [ 'ciShowTo' => $v ] ) . ' ' ) . "-->\n<div class=\"wp-block-group\"><!-- wp:paragraph -->\n<p>Group for $who</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->\n\n";
					}
					$was  = get_posts(
						[
							'post_type'   => 'page',
							'title'       => 'Expo show-to test',
							'post_status' => 'any',
							'numberposts' => 1,
						]
					);
					$page = [
						'post_type'    => 'page',
						'post_title'   => 'Expo show-to test',
						'post_status'  => 'publish',
						'post_content' => wp_slash( trim( $content ) ),
					];
					if ( 'DELETE' === $r->get_method() ) {
						foreach ( $was as $p ) {
							wp_delete_post( $p->ID, true );
						}
						return new WP_REST_Response( [ 'deleted' => count( $was ) ] );
					}
					if ( $was ) {
						$page['ID'] = $was[0]->ID;
					}
					$id = $was ? wp_update_post( $page, true ) : wp_insert_post( $page, true );
					return is_wp_error( $id ) ? $id : new WP_REST_Response(
						[
							'id'   => $id,
							'link' => get_permalink( $id ),
						]
					);
				},
			]
		);
		// A Review Session for a person (the privacy tests give their throwaway student one): ?reviewer=<id>&student=<user id>&slot=<ts>
		register_rest_route(
			'ci-e2e/v1',
			'/rev-session',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$rv  = cic_rev_reviewer( (int) $r['reviewer'] );
					$who = $r['login'] ? get_user_by( 'login', (string) $r['login'] ) : false;
					$now = current_time( 'mysql', true );
					if ( ! $rv ) {
						return new WP_Error( 'ci_e2e', 'No such Reviewer.', [ 'status' => 404 ] );
					}
					if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_rev_tables()['sessions'],
						[
							'event_id'    => $rv['event_id'],
							'reviewer_id' => (int) $rv['id'],
							'student_id'  => $who ? (int) $who->ID : (int) $r['student'],
							'slot_ts'     => (int) $r['slot'],
							'status'      => 'booked',
							'areas'       => '["Motion"]',
							'note'        => 'Private session note',
							'url'         => 'https://example.com/pat',
							'pdf'         => 0,
							'created'     => $now,
							'updated'     => $now,
						]
					) ) {
						return ci_e2e_db_error();
					}
					return new WP_REST_Response( [ 'id' => (int) $wpdb->insert_id ] );
				},
			]
		);
		// Make a Review Session older: ?ts=<new Slot start> and/or ?updated_ago=<seconds> (the survey goes out after the Slot, the reminder a day after the survey).
		register_rest_route(
			'ci-e2e/v1',
			'/rev-age/(?P<sid>\d+)',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$set = [];
					if ( null !== $r['ts'] ) {
						$set['slot_ts'] = (int) $r['ts'];
					}
					if ( null !== $r['updated_ago'] ) {
						$set['updated'] = gmdate( 'Y-m-d H:i:s', time() - (int) $r['updated_ago'] );
					}
					$n = $set ? $wpdb->update( cic_rev_tables()['sessions'], $set, [ 'id' => (int) $r['sid'] ] ) : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					return new WP_REST_Response( [ 'updated' => (int) $n ] );
				},
			]
		);
		// A survey answer stored directly (the privacy tests): ?session=<id>&who=student|reviewer&q=<question id>&label=<wording>&value=<answer>
		register_rest_route(
			'ci-e2e/v1',
			'/rev-answer',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_rev_tables()['answers'],
						[
							'session_id' => (int) $r['session'],
							'who'        => (string) $r['who'],
							'q_id'       => (string) $r['q'],
							'q_label'    => (string) $r['label'],
							'q_type'     => 'long',
							'value'      => (string) $r['value'],
							'at'         => current_time( 'mysql', true ),
						]
					) ) {
						return ci_e2e_db_error();
					}
					return new WP_REST_Response( [ 'id' => (int) $wpdb->insert_id ] );
				},
			]
		);
		// A student on a Review Event's waitlist (the privacy tests give their throwaway student one): ?event=<id>&student=<user id>
		register_rest_route(
			'ci-e2e/v1',
			'/rev-wait',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$who = $r['login'] ? get_user_by( 'login', (string) $r['login'] ) : false;
					if ( false === $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						cic_rev_tables()['waitlist'],
						[
							'event_id' => (string) $r['event'],
							'user_id'  => $who ? (int) $who->ID : (int) $r['student'],
							'created'  => current_time( 'mysql', true ),
						]
					) ) {
						return ci_e2e_db_error();
					}
					return new WP_REST_Response( [ 'id' => (int) $wpdb->insert_id ] );
				},
			]
		);
		// How many Reviewers, sessions, waitlist rows and events carry a Review Event's ID: ?event=<id>; with &sessions=<id,id>
		// also how many survey answers those Review Sessions have (answers).
		register_rest_route(
			'ci-e2e/v1',
			'/rev-counts',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$out = [];
					foreach ( [
						'events'    => 'id',
						'reviewers' => 'event_id',
						'sessions'  => 'event_id',
						'waitlist'  => 'event_id',
					] as $t => $col ) {
						$out[ $t ] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . cic_rev_tables()[ $t ] . " WHERE $col = %s", (string) $r['event'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
					}
					$sids = array_filter( array_map( 'intval', explode( ',', (string) $r['sessions'] ) ) );
					if ( $sids ) {
						$out['answers'] = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . cic_rev_tables()['answers'] . ' WHERE session_id IN (' . implode( ',', $sids ) . ')' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- integers
					}
					$out['all'] = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . cic_rev_tables()['events'] . " WHERE uid NOT LIKE 'expo-%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- the Expo's own (spec 26) comes and goes
					return new WP_REST_Response( $out );
				},
			]
		);
		// Staff's decision on a Reviewer sign-up (approved, declined, pending), through cic_rev_set_status(): a refusal
		// (e.g. 409 cic_rev_booked, declining a Reviewer with reviews booked) is answered as that error, not hidden.
		// ?force=1 writes the status straight to the row instead (no lock, no email), for a state the screens no longer
		// allow but a Reviewer can still be in: declined with a booked Review Session.
		register_rest_route(
			'ci-e2e/v1',
			'/rev-status/(?P<rid>\d+)',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					if ( $r['force'] ) {
						$n = $wpdb->update( cic_rev_tables()['reviewers'], [ 'status' => (string) $r['status'] ], [ 'id' => (int) $r['rid'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						return new WP_REST_Response( [ 'ok' => 1 === $n ], 1 === $n ? 200 : 404 );
					}
					$ok = cic_rev_set_status( (int) $r['rid'], (string) $r['status'] );
					return is_wp_error( $ok ) ? $ok : new WP_REST_Response( [ 'ok' => true === $ok ] );
				},
			]
		);
		// Move a Review Event's start to now + N hours, or to an exact start (the sign-up and booking windows are counted from it).
		register_rest_route(
			'ci-e2e/v1',
			'/rev-shift/(?P<id>[a-f0-9]{32})',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$start = $r['start'] ? (int) $r['start'] : time() + (int) round( (float) $r['hours'] * HOUR_IN_SECONDS ); // ?start= puts it back exactly
					$n     = $wpdb->update(
						cic_rev_tables()['events'],
						[
							'start_ts' => $start,
							'end_ts'   => $start + 2 * HOUR_IN_SECONDS,
						],
						[ 'id' => $r['id'] ]
					); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					return new WP_REST_Response(
						[
							'updated' => (int) $n,
							'start'   => $start,
						]
					);
				},
			]
		);
		// Move a Review Session to another time (the day-before reminders look at the Slot).
		register_rest_route(
			'ci-e2e/v1',
			'/rev-session-move/(?P<sid>\d+)',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$n = $wpdb->update(
						cic_rev_tables()['sessions'],
						[
							'slot_ts'  => (int) $r['ts'],
							'reminded' => 0,
						],
						[ 'id' => (int) $r['sid'] ]
					); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					return new WP_REST_Response( [ 'updated' => (int) $n ] );
				},
			]
		);
		// Staff set a Review Event's Event Zoom Link (the Staff screen will call the same function).
		register_rest_route(
			'ci-e2e/v1',
			'/rev-zoom/(?P<id>[a-f0-9]{32})',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					cic_rev_zoom_set( (string) $r['id'], (string) $r['url'] );
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// Spec 57 (Bulk actions). bulk-reset POST: deletes for good every post (any type, any status, the Trash too) and
		// account marked cic_e2e_bulk, takes Manage relationships from everyone and empties the captured mail; { deleted }.
		// bulk-seed POST { orgs: [ { name, status?, relationship?, level?, listed?, strip?, members?: int, request?: bool } ],
		// count?, prefix? }: Organizations marked cic_e2e_bulk, each with members throwaway accounts (e2e.bulk.{id}.{n}@example.com,
		// linked by cic_org_link()) and, with request, a waiting request to be listed by the first of them; with count, that
		// many plain Published Organizations named "{prefix} 001"…; { ids, members: [ [uids] ] } (the count's ids follow the orgs').
		// bulk-org GET ?id=: { status, rel, listed, strip, req }. bulk-trash-age POST { id }: its Trash time 40 days back, so
		// WordPress's daily emptying of the Trash (cron/wp_scheduled_delete) would take it.
		register_rest_route(
			'ci-e2e/v1',
			'/bulk-reset',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function () {
					$made = get_posts(
						[
							'post_type'   => array_values( get_post_types() ), // 'any' would leave out the types kept from search
							'post_status' => array_keys( get_post_stati() ),
							'numberposts' => -1,
							'fields'      => 'ids',
							'meta_key'    => 'cic_e2e_bulk', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						]
					);
					foreach ( $made as $id ) {
						wp_delete_post( $id, true );
					}
					require_once ABSPATH . 'wp-admin/includes/user.php';
					foreach ( get_users(
						[
							'meta_key' => 'cic_e2e_bulk', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'fields'   => 'ID',
						]
					) as $uid ) {
						wp_delete_user( (int) $uid );
					}
					delete_metadata( 'user', 0, 'cic_rel_manage', '', true );
					ci_e2e_mail_clear();
					cic_bust_site_data();
					return new WP_REST_Response( [ 'deleted' => count( $made ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/bulk-seed',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$orgs   = is_array( $r['orgs'] ) ? $r['orgs'] : [];
					$prefix = sanitize_text_field( (string) ( $r['prefix'] ?: 'E2E Bulk' ) );
					for ( $i = 1; $i <= min( 500, (int) $r['count'] ); $i++ ) {
						$orgs[] = [ 'name' => $prefix . ' ' . str_pad( (string) $i, 3, '0', STR_PAD_LEFT ) ];
					}
					$ids     = [];
					$members = [];
					foreach ( $orgs as $o ) {
						$id = wp_insert_post(
							[
								'post_type'   => 'ci_org',
								'post_status' => in_array( $o['status'] ?? '', [ 'draft', 'pending', 'private' ], true ) ? $o['status'] : 'publish',
								'post_title'  => sanitize_text_field( (string) ( $o['name'] ?? '' ) ),
							],
							true
						);
						if ( is_wp_error( $id ) ) {
							return $id;
						}
						update_post_meta( $id, 'cic_e2e_bulk', 1 );
						update_post_meta( $id, 'cic_type', 'employer' );
						if ( ! empty( $o['relationship'] ) ) {
							update_post_meta( $id, 'cic_relationship', sanitize_key( (string) $o['relationship'] ) );
						}
						if ( ! empty( $o['level'] ) ) {
							update_post_meta( $id, 'cic_org_level', sanitize_text_field( (string) $o['level'] ) );
						}
						if ( ! empty( $o['listed'] ) ) {
							update_post_meta( $id, 'cic_org_listed', time() );
						}
						if ( ! empty( $o['strip'] ) ) {
							update_post_meta( $id, 'cic_org_strip', 1 );
						}
						$uids = [];
						for ( $n = 1; $n <= (int) ( $o['members'] ?? 0 ); $n++ ) {
							$uid = wp_insert_user(
								[
									'user_login' => 'e2ebulk' . $id . '_' . $n,
									'user_email' => 'e2e.bulk.' . $id . '.' . $n . '@example.com',
									'user_pass'  => wp_generate_password(),
									'first_name' => 'Bulk' . $n,
									'role'       => 'ci_employer',
								]
							);
							if ( is_wp_error( $uid ) ) {
								return $uid;
							}
							update_user_meta( $uid, 'cic_e2e_bulk', 1 );
							cic_org_link( $uid, $id );
							$uids[] = (int) $uid;
						}
						if ( ! empty( $o['request'] ) ) {
							update_post_meta(
								$id,
								'cic_org_list_req',
								[
									'by' => $uids[0] ?? 0,
									'at' => time(),
								]
							);
						}
						$ids[]     = (int) $id;
						$members[] = $uids;
					}
					cic_bust_site_data();
					return new WP_REST_Response(
						[
							'ids'     => $ids,
							'members' => $members,
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/bulk-org',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					clean_post_cache( $id );
					$req = get_post_meta( $id, 'cic_org_list_req', true );
					return new WP_REST_Response(
						[
							'status' => (string) get_post_status( $id ),
							'rel'    => cic_org_relationship( $id ),
							'listed' => (bool) (int) get_post_meta( $id, 'cic_org_listed', true ),
							'strip'  => (bool) get_post_meta( $id, 'cic_org_strip', true ),
							'req'    => is_array( $req ) && $req,
						]
					);
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/bulk-trash-age',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( 'trash' !== get_post_status( $id ) ) {
						return new WP_Error( 'ci_e2e', 'Not in the Trash.', [ 'status' => 400 ] );
					}
					update_post_meta( $id, '_wp_trash_meta_time', time() - 40 * DAY_IN_SECONDS );
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
		// Spec 58 (Contact bulk actions; its Contacts come from spec 42's helpers). contact-bulk-status GET ?id=: { status }, the
		// post's status read fresh ('' when there is no post). contact-bulk-tags GET: { tags: [ { id, name } ] }, every
		// ci_contact_tag whose name starts e2e-cbulk- (the Trash's Contacts' too, empty ones included), its name as stored
		// (WordPress stores & as &amp;); POST: deletes them all (a Tag left on no Contact, which contact-reset misses); { deleted }.
		register_rest_route(
			'ci-e2e/v1',
			'/contact-bulk-status',
			[
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					clean_post_cache( $id );
					return new WP_REST_Response( [ 'status' => (string) get_post_status( $id ) ] );
				},
			]
		);
		register_rest_route(
			'ci-e2e/v1',
			'/contact-bulk-tags',
			[
				'methods'             => [ 'GET', 'POST' ],
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$terms = get_terms(
						[
							'taxonomy'   => 'ci_contact_tag',
							'hide_empty' => false,
							'fields'     => 'id=>name',
						]
					);
					$mine  = [];
					foreach ( is_wp_error( $terms ) ? [] : $terms as $tid => $name ) {
						if ( str_starts_with( (string) $name, 'e2e-cbulk-' ) ) {
							$mine[] = [
								'id'   => (int) $tid,
								'name' => (string) $name,
							];
						}
					}
					if ( 'POST' !== $r->get_method() ) {
						return new WP_REST_Response( [ 'tags' => $mine ] );
					}
					foreach ( $mine as $t ) {
						wp_delete_term( $t['id'], 'ci_contact_tag' );
					}
					return new WP_REST_Response( [ 'deleted' => count( $mine ) ] );
				},
			]
		);
		// Run a background task now (the mail queue, the job feed refresh) instead of waiting for WP-Cron.
		register_rest_route(
			'ci-e2e/v1',
			'/cron/(?P<hook>[a-z_]+)',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$allowed = [ 'cic_acct_mailq', 'cic_cron_feeds', 'cic_cron_advising', 'cic_acct_daily', 'cic_rev_hourly', 'cic_expo_daily', 'cic_analytics_flush', 'cic_analytics_erase', 'wp_scheduled_delete' ];
					if ( ! in_array( $r['hook'], $allowed, true ) ) {
						return new WP_Error( 'ci_e2e', 'Not a test task.', [ 'status' => 400 ] );
					}
					$cron = 'wp_scheduled_delete' === $r['hook']; // WordPress's emptying of the Trash, run as cron runs it (wp_doing_cron())
					if ( $cron ) {
						add_filter( 'wp_doing_cron', '__return_true' );
					}
					do_action( $r['hook'] );
					if ( $cron ) {
						remove_filter( 'wp_doing_cron', '__return_true' );
					}
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
	}
);
