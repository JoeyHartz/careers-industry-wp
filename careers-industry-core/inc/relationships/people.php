<?php
/**
 * Relationships: people the site already knows. After a Portfolio Reviews Event's Review Event or an Expo is over, the
 * people who took part in it (approved Reviewers, Representatives of confirmed Table Registrations, Panelists and
 * moderators who accepted) are linked to Contacts and logged as touchpoints. This file holds the rules and the readers:
 * who took part, one person per email per event, with their roles merged. Presenters are never included (ruling 8).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How many days back the daily run looks for events that are over. */
const CIC_PEOPLE_DAYS = 30;

/** The roles a person took part in, as staff read them, in the order a summary names them. */
const CIC_PEOPLE_ROLES = [
	'reviewer'  => 'Reviewer',
	'panelist'  => 'Panelist',
	'moderator' => 'Moderator',
	'rep'       => 'Representative',
];

/* ---------- The rules ---------- */

/** PURE. An event's key: rev-{Review Event id} for a Portfolio Reviews Event's Review Event, expo-{Expo id} for an Expo. */
function cic_people_event_key( string $kind, string $id ): string {
	return ( 'expo' === $kind ? 'expo' : 'rev' ) . '-' . strtolower( trim( $id ) );
}

/** PURE. A person's key at one event: the event key, then the first 12 hex of the md5 of the lowercased email. */
function cic_people_key( string $event_key, string $email ): string {
	return $event_key . '-' . substr( md5( strtolower( trim( $email ) ) ), 0, 12 );
}

/**
 * PURE. Why a Contact might be this person, best reason first: the same email apart from dots or a +tag (same domain),
 * then emails a letter or two apart (cic_contact_is_near()'s two edits), then the same name (case and extra spaces
 * aside). '' when the emails are equal or none of the three holds. Suggestions are ordered by this.
 */
function cic_people_why( array $person, array $contact ): string {
	$pe = strtolower( trim( (string) ( $person['email'] ?? '' ) ) );
	$ce = strtolower( trim( (string) ( $contact['email'] ?? '' ) ) );
	if ( '' !== $pe && $pe === $ce ) {
		return '';
	}
	if ( '' !== $pe && '' !== $ce ) {
		$split       = function ( string $e ): array {
			$at = explode( '@', $e, 2 );
			return [ str_replace( '.', '', explode( '+', $at[0], 2 )[0] ), $at[1] ?? '' ];
		};
		[ $pl, $pd ] = $split( $pe );
		[ $cl, $cd ] = $split( $ce );
		if ( '' !== $pl && $pl === $cl && $pd === $cd ) {
			return 'Same email apart from dots or a +tag';
		}
		if ( levenshtein( $pe, $ce ) <= 2 ) {
			return 'Email a letter or two apart';
		}
	}
	$name = fn( $n ) => preg_replace( '/\s+/u', ' ', mb_strtolower( trim( (string) $n ) ) );
	$pn   = $name( $person['name'] ?? '' );
	return '' !== $pn && $pn === $name( $contact['name'] ?? '' ) ? 'Same name' : '';
}

/** PURE. A person's touchpoint summary: their role labels joined with " and ", then " at {event title}." */
function cic_people_summary( array $roles, string $title ): string {
	$labels = [];
	foreach ( $roles as $r ) {
		if ( isset( CIC_PEOPLE_ROLES[ $r ] ) ) {
			$labels[] = CIC_PEOPLE_ROLES[ $r ];
		}
	}
	return implode( ' and ', array_unique( $labels ) ) . ' at ' . trim( $title ) . '.';
}

/** PURE. An Organization's touchpoint summary: "Exhibitor at {Expo title}." for an Exhibitor, else "Took part in {event title}." */
function cic_people_org_summary( bool $exhibitor, string $title ): string {
	return ( $exhibitor ? 'Exhibitor at ' : 'Took part in ' ) . trim( $title ) . '.';
}

/** PURE. Whether an event that ended at $end_ts is one the daily run looks at: over, and within CIC_PEOPLE_DAYS of $now. */
function cic_people_in_window( int $end_ts, int $now ): bool {
	return $end_ts < $now && $now - $end_ts <= CIC_PEOPLE_DAYS * DAY_IN_SECONDS;
}

/* ---------- The readers ---------- */

/**
 * Add one row to a reader's people, keyed by person key: one person per lowercased email per event. An account (when
 * $uid has one) gives the email and, when the row has none, the name; a later row adds its role and fills empty fields.
 * Rows with no valid email are left out.
 *
 * @param array  $out  The people so far (person key => person).
 * @param array  $ev   The event: key, title, day.
 * @param string $email The row's email.
 * @param int    $uid  The row's account, 0 when none.
 * @param string $name The row's name.
 * @param string $role A CIC_PEOPLE_ROLES key.
 * @param array  $more title, orgId, orgText from the row.
 */
function cic_people_put( array &$out, array $ev, string $email, int $uid, string $name, string $role, array $more = [] ): void {
	$u     = $uid ? get_userdata( $uid ) : null;
	$email = strtolower( trim( $u ? (string) $u->user_email : $email ) );
	if ( '' === $email || ! is_email( $email ) ) {
		return;
	}
	$key = cic_people_key( $ev['key'], $email );
	$p   = $out[ $key ] ?? [
		'key'        => $key,
		'event'      => $ev['key'],
		'eventTitle' => $ev['title'],
		'day'        => $ev['day'],
		'email'      => $email,
		'name'       => '',
		'roles'      => [],
		'title'      => '',
		'orgId'      => 0,
		'orgText'    => '',
		'userId'     => 0,
	];
	if ( '' === $p['name'] ) {
		$p['name'] = '' !== trim( $name ) ? trim( $name ) : ( $u ? (string) $u->display_name : '' );
	}
	if ( ! $p['userId'] && $u ) {
		$p['userId'] = (int) $u->ID;
	}
	if ( ! in_array( $role, $p['roles'], true ) ) {
		$p['roles'][] = $role;
	}
	if ( '' === $p['title'] ) {
		$p['title'] = trim( (string) ( $more['title'] ?? '' ) );
	}
	if ( ! $p['orgId'] ) {
		$p['orgId'] = (int) ( $more['orgId'] ?? 0 );
	}
	if ( '' === $p['orgText'] ) {
		$p['orgText'] = trim( (string) ( $more['orgText'] ?? '' ) );
	}
	$out[ $key ] = $p;
}

/** Approved Reviewers of one Review Event, added to $out as people of the event $ev. */
function cic_people_reviewers( array &$out, array $ev, string $rev_id ): void {
	global $wpdb;
	$t = cic_rev_tables()['reviewers'];
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, name, email, org, title FROM $t WHERE event_id = %s AND status = 'approved' ORDER BY id", $rev_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		cic_people_put(
			$out,
			$ev,
			(string) $r['email'],
			(int) $r['user_id'],
			(string) $r['name'],
			'reviewer',
			[
				'title'   => (string) $r['title'],
				'orgText' => (string) $r['org'],
			]
		);
	}
}

/**
 * Who took part in a Portfolio Reviews Event's Review Event (the row, settings decoded): its approved Reviewers, person
 * key => person. Empty for the Expo's Review Event (cic_people_of_expo() reads that), a cancelled one, or one not over.
 */
function cic_people_of_review( array $rev ): array {
	if ( cic_rev_is_expo_uid( (string) ( $rev['uid'] ?? '' ) ) || cic_rev_is_cancelled( $rev ) || ! cic_rev_timing( $rev, time() )['past'] ) {
		return [];
	}
	$out = [];
	cic_people_reviewers(
		$out,
		[
			'key'   => cic_people_event_key( 'rev', (string) $rev['id'] ),
			'title' => (string) $rev['title'],
			'day'   => wp_date( 'Y-m-d', (int) $rev['start_ts'], cic_ev_tz() ),
		],
		(string) $rev['id']
	);
	return $out;
}

/**
 * Who took part in an Expo, person key => person: Representatives of confirmed Table Registrations (their
 * registration's Organization as orgId), accepted Panelists and moderators on published Program Items, and approved
 * Reviewers of the Expo's own Review Event unless it is cancelled. Presenters never. Empty for a cancelled Expo or one
 * not over (cic_expo_is_over()).
 */
function cic_people_of_expo( array $expo ): array {
	global $wpdb;
	if ( 'cancelled' === ( $expo['status'] ?? '' ) || ! cic_expo_is_over( $expo ) ) {
		return [];
	}
	$id  = (int) $expo['id'];
	$t   = cic_expo_tables();
	$ev  = [
		'key'   => cic_people_event_key( 'expo', (string) $id ),
		'title' => (string) $expo['title'],
		'day'   => wp_date( 'Y-m-d', (int) $expo['start_ts'], cic_ev_tz() ),
	];
	$out = [];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.user_id, p.name, p.email, r.org_id FROM {$t['reps']} p JOIN {$t['regs']} r ON r.id = p.reg_id WHERE r.expo_id = %d AND r.status = 'confirmed' ORDER BY p.id", $id ), ARRAY_A ) as $r ) {
		$acct = (int) $r['user_id'] ? get_userdata( (int) $r['user_id'] ) : null;
		// a Representative is the address they were given; their account counts only when it has that address (as cic_expo_people())
		$uid = $acct && strtolower( (string) $acct->user_email ) === strtolower( trim( (string) $r['email'] ) ) ? (int) $acct->ID : 0;
		cic_people_put( $out, $ev, (string) $r['email'], $uid, (string) $r['name'], 'rep', [ 'orgId' => (int) $r['org_id'] ] );
	}
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.user_id, p.name, p.email, p.role FROM {$t['people']} p JOIN {$t['items']} i ON i.id = p.item_id WHERE i.expo_id = %d AND i.status = 'published' AND p.role IN ( 'panelist', 'moderator' ) AND p.status = 'accepted' ORDER BY p.id", $id ), ARRAY_A ) as $r ) {
		cic_people_put( $out, $ev, (string) $r['email'], (int) $r['user_id'], (string) $r['name'], (string) $r['role'] );
	}
	// phpcs:enable
	$review = cic_expo_review( $id );
	if ( $review && ! cic_rev_is_cancelled( $review ) ) {
		cic_people_reviewers( $out, $ev, (string) $review['id'] );
	}
	return $out;
}

/**
 * The events people took part in that are over at $now, newest end first: [ kind (rev | expo), id, endTs, title ].
 * Portfolio Reviews Events' Review Events (not the Expo's, which its Expo covers) that aren't cancelled and have ended
 * (cic_rev_timing()'s past), and Expos that aren't cancelled and are over (cic_expo_is_over(), at $now).
 */
function cic_people_events( int $now ): array {
	global $wpdb;
	$t   = cic_rev_tables()['events'];
	$out = [];
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, uid, title, start_ts, end_ts FROM $t WHERE status <> 'cancelled' AND GREATEST( start_ts, end_ts ) < %d ORDER BY id", $now ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		if ( cic_rev_is_expo_uid( (string) $r['uid'] ) ) {
			continue;
		}
		$out[] = [
			'kind'  => 'rev',
			'id'    => (string) $r['id'],
			'endTs' => max( (int) $r['start_ts'], (int) $r['end_ts'] ),
			'title' => (string) $r['title'],
		];
	}
	foreach ( cic_expo_all() as $e ) {
		if ( 'cancelled' === $e['status'] || ! ( 'past' === $e['status'] || (int) $e['end_ts'] < $now ) ) {
			continue;
		}
		$out[] = [
			'kind'  => 'expo',
			'id'    => (string) $e['id'],
			'endTs' => max( (int) $e['start_ts'], (int) $e['end_ts'] ),
			'title' => (string) $e['title'],
		];
	}
	usort( $out, fn( $a, $b ) => $b['endTs'] <=> $a['endTs'] );
	return $out;
}
