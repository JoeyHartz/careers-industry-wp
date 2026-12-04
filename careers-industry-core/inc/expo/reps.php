<?php
/**
 * Illinois Design Expo: Representatives. A Representative is a named person staffing the table; they may have no account,
 * so each carries a token and gets a link of their own (spec point 23) that shows their table, the Expo's details and a
 * read-only My Expo, which ?ics=1 gives as a calendar file.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Representative whose link this is, or null for a wrong token or one that isn't there. Compared with hash_equals().
 *
 * @return array|null id, reg_id, user_id, name, email, token.
 */
function cic_expo_rep_by_token( int $rep_id, string $token ): ?array {
	global $wpdb;
	if ( $rep_id < 1 || '' === $token ) {
		return null;
	}
	$t   = cic_expo_tables()['reps'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, reg_id, user_id, name, email, token FROM $t WHERE id = %d", $rep_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	if ( ! $row || '' === (string) $row['token'] || ! hash_equals( (string) $row['token'], $token ) ) {
		return null;
	}
	return [
		'id'      => (int) $row['id'],
		'reg_id'  => (int) $row['reg_id'],
		'user_id' => (int) $row['user_id'],
		'name'    => (string) $row['name'],
		'email'   => (string) $row['email'],
		'token'   => (string) $row['token'],
	];
}

/** A Representative's own link: the Expo page with their id and token ('' when the page isn't there). */
function cic_expo_rep_link( array $rep ): string {
	$url = cic_expo_page_url();
	return '' === $url ? '' : add_query_arg(
		[
			'rep' => (int) $rep['id'],
			't'   => $rep['token'],
		],
		$url
	);
}

/**
 * A Representative's confirmed (or withdraw_req) Table Registration and its Expo: [ reg, expo ], or null. Null too once
 * the link no longer works for the Expo (cic_expo_rep_link_live(): it's cancelled, or ended more than 7 days ago).
 */
function cic_expo_rep_context( array $rep ): ?array {
	$reg = cic_expo_reg_get( $rep['reg_id'] );
	if ( ! $reg || ! in_array( $reg['status'], [ 'confirmed', 'withdraw_req' ], true ) ) {
		return null;
	}
	$expo = cic_expo_get( $reg['expo_id'] );
	return $expo && cic_expo_rep_link_live( (string) $expo['status'], (int) $expo['end_ts'], time() ) ? [ $reg, $expo ] : null;
}

/**
 * What a Representative's link shows: their name, the organization, the table, the Expo's details, the registration's
 * status and their read-only My Expo (my: the Fixed Entries for Exhibitors, their table and any Panel they accepted).
 * Nothing else.
 */
function cic_expo_rep_front( array $rep ): ?array {
	$ctx = cic_expo_rep_context( $rep );
	if ( ! $ctx ) {
		return null;
	}
	[ $reg, $expo ] = $ctx;
	return [
		'name'   => $rep['name'],
		'org'    => cic_expo_org_name( $reg['org_id'] ),
		'table'  => (string) $reg['tbl'],
		'expo'   => [
			'title'   => $expo['title'],
			'start'   => $expo['start_ts'],
			'end'     => $expo['end_ts'],
			'venue'   => $expo['venue'],
			'address' => $expo['address'],
		],
		'status' => $reg['status'],
		'my'     => cic_expo_my_for( cic_expo_rep_who( $rep, $reg, $expo ), $expo ),
	];
}

/**
 * Email each Representative of a confirmed Table Registration their link (expo_rep_confirmed, through the mail queue),
 * once: those already sent it (the `sent` column) are skipped, so a Representative added by a later save gets it then. Representatives without
 * accounts are included; the "create an account" line is only for an address no account uses.
 */
function cic_expo_reps_mail( array $reg ): void {
	global $wpdb;
	if ( 'confirmed' !== ( $reg['status'] ?? '' ) ) {
		return;
	}
	$ctx = cic_expo_mail_context( $reg );
	if ( ! $ctx ) {
		return;
	}
	[ $expo, $org_name ] = $ctx;
	$t                   = cic_expo_tables()['reps'];
	$rows                = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, name, email, token FROM $t WHERE reg_id = %d AND sent = 0 ORDER BY id", (int) $reg['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	foreach ( $rows as $r ) {
		if ( ! is_email( $r['email'] ) ) {
			continue;
		}
		$rep = [
			'id'    => (int) $r['id'],
			'token' => (string) $r['token'],
		];
		$url = cic_expo_rep_link( $rep );
		if ( '' === $url ) { // no Expo page to link to: leave them unsent, so a later save sends it
			continue;
		}
		$first = trim( (string) strtok( trim( (string) $r['name'] ), ' ' ) );
		$has   = (bool) get_user_by( 'email', $r['email'] );
		$vars  = cic_expo_mail_vars( $reg, $expo, $org_name, $first, cic_expo_page_url() ) + [
			'rep_url'      => $url,
			'account_line' => $has ? '' : 'Want to see more of the Expo? You can create an account with this email address.',
			'join_url'     => $has ? '' : cic_join_url(),
		];
		// claim it first: of two saves at once, only the one that changes the row sends
		$claimed = $wpdb->query( $wpdb->prepare( "UPDATE $t SET sent = 1 WHERE id = %d AND sent = 0", $rep['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		if ( 1 !== (int) $claimed ) {
			continue;
		}
		if ( false === cic_email_queue( 'expo_rep_confirmed', $r['email'], $vars ) ) { // the queue sends it, and tries again
			$wpdb->update( $t, [ 'sent' => 0 ], [ 'id' => $rep['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		}
	}
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/expo/rep',
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // the token is the key
				'args'                => [
					'rep' => [ 'sanitize_callback' => 'absint' ],
					't'   => [ 'sanitize_callback' => 'sanitize_text_field' ],
					'ics' => [ 'sanitize_callback' => 'absint' ],
				],
				'callback'            => function ( WP_REST_Request $q ) {
					if ( (int) get_transient( cic_rate_key( 'expo_rep_bad' ) ) >= 30 ) { // ask the limiter first: after 30 wrong tries, even a right token waits
						return new WP_Error( 'cic_expo_slow', 'Too many tries. Try again later.', [ 'status' => 429 ] );
					}
					$rep  = cic_expo_rep_by_token( (int) $q->get_param( 'rep' ), (string) $q->get_param( 't' ) );
					$data = $rep ? cic_expo_rep_front( $rep ) : null;
					if ( ! $data ) {
						if ( ! cic_rate_ok( 'expo_rep_bad', 30, HOUR_IN_SECONDS ) ) {
							return new WP_Error( 'cic_expo_slow', 'Too many tries. Try again later.', [ 'status' => 429 ] );
						}
						return new WP_Error( 'cic_expo_rep_bad', 'That link isn’t valid any more. Ask your organization for a new one.', [ 'status' => 403 ] );
					}
					if ( $q->get_param( 'ics' ) ) { // ?ics=1: the same day as a calendar file
						$expo = cic_expo_rep_context( $rep )[1];
						return cic_expo_ics_response( cic_expo_my_ics( $data['my'], $expo ), $expo );
					}
					return cic_expo_private( $data );
				},
			]
		);
	}
);

/* A Representative's link carries a token, and a Panelist's invitation a signature: never cache the Expo page that holds one. */
add_action(
	'template_redirect',
	function () {
		if ( ( ! isset( $_GET['rep'] ) && ! isset( $_GET['panel'] ) && ! isset( $_GET['sig'] ) ) || ! is_page() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides caching
			return;
		}
		$page = cic_expo_page();
		$id   = (int) get_queried_object_id();
		if ( $page && ( $id === (int) $page->ID || in_array( (int) $page->ID, array_map( 'intval', get_post_ancestors( $id ) ), true ) ) ) {
			cic_no_store();
		}
	},
	1
);
