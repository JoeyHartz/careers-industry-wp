<?php
/**
 * Plugin Name: Careers & Industry end-to-end test helpers
 * Description: Loaded only in the wp-env test site (tests/e2e). Never shipped: it lives outside the theme and plugin.
 *
 * - Answers the site's outside requests from fixtures (Illinois calendar, job feed, Outlook), so tests never touch the
 *   internet and always see the same data. Any other outside host is refused.
 * - Captures email instead of sending it.
 * - Adds /ci-e2e/v1 REST routes the tests use: read and clear captured mail, run a background task now.
 */

if ( ! defined( 'CI_E2E' ) || ! CI_E2E ) {
	return;
}

const CI_E2E_FIX = WP_CONTENT_DIR . '/ci-e2e-fixtures/';

/** An iCal date-time in UTC for "this many days from now, at this hour (Chicago)". */
function ci_e2e_ics_time( $days, $hour, $min = 0 ) {
	$d = new DateTime( 'today', new DateTimeZone( 'America/Chicago' ) );
	$d->modify( "+{$days} days" )->setTime( $hour, $min );
	$d->setTimezone( new DateTimeZone( 'UTC' ) );
	return $d->format( 'Ymd\THis\Z' );
}

/** The Illinois calendar: a few events dated from today, so they're always upcoming. */
function ci_e2e_events_ics() {
	$ev = [
		[ 'Portfolio Review Night', 3, 17, 'Art and Design Building, Room 120', 'Bring your portfolio for feedback from alumni and partners.', 'e2e-review' ],
		[ 'Resume Workshop', 5, 12, 'Art and Design Building, Room 222', 'Build a design resume section by section.', 'e2e-resume' ],
		[ 'Industry Speaker: Product Design at Scale', 9, 16, 'Krannert Art Museum', 'A talk from an alum about shipping products.', 'e2e-speaker' ],
		[ 'Career Fair', 20, 10, 'Illini Union Ballroom', 'Meet employers hiring designers.', 'e2e-fair' ],
		// a hostile title from the calendar: the security tests check it shows as text and never runs
		[ 'Open studio </script><script>window.__ciXss=1</script><img src=x id=ci-xss onerror=window.__ciXss=2>', 12, 15, 'Room <b id=ci-xss-b>101</b>', 'Drop in.', 'e2e-xss' ],
	];
	$o = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//ci-e2e//EN\r\n";
	foreach ( $ev as [ $t, $d, $h, $loc, $desc, $uid ] ) {
		$o .= "BEGIN:VEVENT\r\nUID:{$uid}@e2e\r\nSUMMARY:{$t}\r\nDTSTART:" . ci_e2e_ics_time( $d, $h ) . "\r\nDTEND:" . ci_e2e_ics_time( $d, $h + 2 ) . "\r\nLOCATION:" . str_replace( ',', '\\,', $loc ) . "\r\nDESCRIPTION:{$desc}\r\nURL:https://calendars.illinois.edu/detail/8214?eventId={$uid}\r\nEND:VEVENT\r\n";
	}
	return $o . "END:VCALENDAR\r\n";
}

/** The adviser's Outlook calendar: busy tomorrow morning, otherwise free. */
function ci_e2e_outlook_ics() {
	return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:busy1@e2e\r\nSUMMARY:Busy\r\nDTSTART:" . ci_e2e_ics_time( 1, 9 ) . "\r\nDTEND:" . ci_e2e_ics_time( 1, 11 ) . "\r\nX-MICROSOFT-CDO-BUSYSTATUS:BUSY\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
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
		if ( 'calendars.illinois.edu' === $host && preg_match( '#\.ics#', $url ) ) {
			return $ok( ci_e2e_events_ics(), 'text/calendar' );
		}
		if ( 'outlook.e2e.test' === $host ) {
			return $ok( ci_e2e_outlook_ics(), 'text/calendar' );
		}
		if ( 'raw.githubusercontent.com' === $host && preg_match( '#postings\.json#', $url ) ) {
			return $ok( (string) file_get_contents( CI_E2E_FIX . 'postings.json' ), 'application/json' );
		}
		return new WP_Error( 'ci_e2e_offline', 'The test site makes no outside requests (' . $host . ').' );
	},
	1,
	3
);

/* Email is captured, never sent. */
add_filter(
	'pre_wp_mail',
	function ( $null, $atts ) {
		$all   = (array) get_option( 'ci_e2e_mail', [] );
		$all[] = [
			'to'      => is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : (string) $atts['to'],
			'subject' => (string) $atts['subject'],
			'message' => (string) $atts['message'],
			'at'      => time(),
		];
		update_option( 'ci_e2e_mail', $all, false );
		return true;
	},
	1,
	2
);

add_action(
	'rest_api_init',
	function () {
		$open = '__return_true'; // the test site isn't reachable from outside the test run
		register_rest_route(
			'ci-e2e/v1',
			'/mail',
			[
				[
					'methods'             => 'GET',
					'permission_callback' => $open,
					'callback'            => fn() => new WP_REST_Response( array_values( (array) get_option( 'ci_e2e_mail', [] ) ) ),
				],
				[
					'methods'             => 'DELETE',
					'permission_callback' => $open,
					'callback'            => function () {
						delete_option( 'ci_e2e_mail' );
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
		// Run a background task now (the mail queue, the feed refresh) instead of waiting for WP-Cron.
		register_rest_route(
			'ci-e2e/v1',
			'/cron/(?P<hook>[a-z_]+)',
			[
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $r ) {
					$allowed = [ 'cic_acct_mailq', 'cic_cron_feeds', 'cic_cron_advising', 'cic_acct_daily' ];
					if ( ! in_array( $r['hook'], $allowed, true ) ) {
						return new WP_Error( 'ci_e2e', 'Not a test task.', [ 'status' => 400 ] );
					}
					do_action( $r['hook'] );
					return new WP_REST_Response( [ 'ok' => true ] );
				},
			]
		);
	}
);
