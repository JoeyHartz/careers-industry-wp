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

/** The roles a person took part in, by key, with the words staff read. */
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
 * then emails a letter or two apart (cic_contact_is_near()'s two edits), then the same email before the @ at another
 * domain, then the same name (case and extra spaces aside). '' when the emails are equal or none of the four holds, so
 * every Contact cic_contact_is_near() accepts has a reason. Suggestions are ordered by this.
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
		if ( '' !== $pl && $pl === $cl ) {
			return 'Same email before the @';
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

/** PURE. A run's counts as staff read them: "{linked} linked, {created} new Contacts, {held} to link", "1 new Contact" for one. */
function cic_people_counts( array $n ): string {
	$made = (int) ( $n['created'] ?? 0 );
	return (int) ( $n['linked'] ?? 0 ) . ' linked, ' . $made . ( 1 === $made ? ' new Contact, ' : ' new Contacts, ' ) . (int) ( $n['held'] ?? 0 ) . ' to link';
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

/* ---------- The run: link, create, hold and log ---------- */

/**
 * Every Contact not in the Trash, for the near-match rule: [ id, name, email ], read once a request in one query (a
 * Contact made by the run is added by cic_people_create_contact()).
 */
function cic_people_contacts(): array {
	global $wpdb;
	if ( ! isset( $GLOBALS['cic_people_memo']['contacts'] ) ) {
		$GLOBALS['cic_people_memo']['contacts'] = array_map(
			fn( $r ) => [
				'id'    => (int) $r['ID'],
				'name'  => (string) $r['post_title'],
				'email' => (string) $r['email'],
			],
			(array) $wpdb->get_results( "SELECT p.ID, p.post_title, COALESCE( m.meta_value, '' ) AS email FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'cic_contact_email' WHERE p.post_type = 'ci_contact' AND p.post_status NOT IN ( 'trash', 'auto-draft' ) ORDER BY p.ID", ARRAY_A ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one read of every Contact's name and email, nothing to prepare
		);
	}
	return $GLOBALS['cic_people_memo']['contacts'];
}

/**
 * The Contacts this person might be, best first: up to 5 [ id, why ], each near (cic_contact_is_near()) with its reason
 * (cic_people_why(), which gives one for every near Contact), ordered by the reason (email apart from dots or a +tag,
 * then a letter or two apart, then the same email before the @, then the same name), then oldest Contact first.
 */
function cic_people_sugg( array $person ): array {
	$rank = [
		'Same email apart from dots or a +tag' => 0,
		'Email a letter or two apart'          => 1,
		'Same email before the @'              => 2,
		'Same name'                            => 3,
	];
	$me   = [
		'name'  => (string) $person['name'],
		'email' => (string) $person['email'],
	];
	$out  = [];
	foreach ( cic_people_contacts() as $c ) {
		if ( ! cic_contact_is_near( $c, $me ) ) {
			continue;
		}
		$why = cic_people_why( $me, $c );
		if ( isset( $rank[ $why ] ) ) {
			$out[] = [
				'id'  => $c['id'],
				'why' => $why,
			];
		}
	}
	usort( $out, fn( $a, $b ) => [ $rank[ $a['why'] ], $a['id'] ] <=> [ $rank[ $b['why'] ], $b['id'] ] );
	return array_slice( $out, 0, 5 );
}

/**
 * What a person's Contact is given: [ title, org ]. org is the Table Registration's Organization for a Representative,
 * else the one Organization whose name equals the typed organization (cic_imp_name_key()), else 0; with no Organization,
 * a typed organization goes into the job title as "{title}, {organization}" (or alone). Never makes an Organization.
 */
function cic_people_values( array $person ): array {
	$org   = (int) $person['orgId'];
	$org   = in_array( 'rep', (array) $person['roles'], true ) && cic_rel_is( $org, 'ci_org' ) ? $org : 0;
	$typed = trim( (string) $person['orgText'] );
	if ( ! $org && '' !== $typed ) {
		if ( ! isset( $GLOBALS['cic_people_memo']['orgs'] ) ) {
			$GLOBALS['cic_people_memo']['orgs'] = cic_orgs_all();
		}
		$k    = cic_imp_name_key( $typed );
		$same = array_values( array_filter( $GLOBALS['cic_people_memo']['orgs'], fn( $o ) => cic_imp_name_key( (string) $o['name'] ) === $k ) );
		$org  = 1 === count( $same ) ? (int) $same[0]['id'] : 0;
	}
	$title = trim( (string) $person['title'] );
	if ( ! $org && '' !== $typed ) {
		$title = '' !== $title ? $title . ', ' . $typed : $typed;
	}
	return [
		'title' => $title,
		'org'   => $org,
	];
}

/**
 * Fills an existing Contact's empty job title and Organization from what the person gave (cic_people_values()), through
 * cic_rel_contact_save( $cid, $in, false ) with just those keys. A field the Contact's account locks is never sent, and
 * nothing is overwritten.
 */
function cic_people_fill( int $cid, array $person ): void {
	$c = cic_contact_get( $cid );
	if ( ! $c ) {
		return;
	}
	$locked = cic_contact_locked( $cid );
	$v      = cic_people_values( $person );
	$in     = [];
	if ( '' === $c['title'] && '' !== $v['title'] && ! in_array( 'title', $locked, true ) ) {
		$in['title'] = $v['title'];
	}
	if ( ! $c['org'] && $v['org'] && ! in_array( 'org', $locked, true ) ) {
		$in['org'] = (string) $v['org'];
	}
	if ( $in ) {
		cic_rel_contact_save( $cid, $in, false );
	}
}

/**
 * Makes a Contact for a person: name, email, and cic_people_values()'s title and Organization, through
 * cic_rel_contact_save( 0, $in, true ). Its ID, or the refusal (an email another Contact has, in the Trash too).
 *
 * @return int|WP_Error
 */
function cic_people_create_contact( array $person ) {
	$v   = cic_people_values( $person );
	$cid = cic_rel_contact_save(
		0,
		[
			'name'  => (string) $person['name'],
			'email' => (string) $person['email'],
			'title' => $v['title'],
			'org'   => $v['org'] ? (string) $v['org'] : '',
		],
		true
	);
	if ( ! is_wp_error( $cid ) && isset( $GLOBALS['cic_people_memo']['contacts'] ) ) {
		$GLOBALS['cic_people_memo']['contacts'][] = [
			'id'    => (int) $cid,
			'name'  => (string) $person['name'],
			'email' => strtolower( (string) $person['email'] ),
		];
	}
	return $cid;
}

/**
 * The touchpoints already carrying a source of one event (p:{event key}-… and o:{event key}-…), source => ID, in any
 * status but auto-draft (the Trash too, so one staff threw away isn't written again). One query per event per request,
 * kept in $GLOBALS['cic_people_memo']['tp'], instead of one lookup per person and Organization; cic_people_log_tp()
 * adds what it writes.
 */
function cic_people_sources( string $event_key ): array {
	if ( ! isset( $GLOBALS['cic_people_memo']['tp'][ $event_key ] ) ) {
		global $wpdb;
		$like = [];
		foreach ( [ 'p:', 'o:' ] as $pre ) {
			$like[] = $wpdb->esc_like( $pre . $event_key . '-' ) . '%';
		}
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_value AS src, m.post_id AS id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'cic_tp_source' AND ( m.meta_value LIKE %s OR m.meta_value LIKE %s ) AND p.post_type = 'ci_touchpoint' AND p.post_status <> 'auto-draft'", $like[0], $like[1] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$GLOBALS['cic_people_memo']['tp'][ $event_key ] = array_column( array_map( fn( $r ) => [ (string) $r->src, (int) $r->id ], $rows ), 1, 0 );
	}
	return $GLOBALS['cic_people_memo']['tp'][ $event_key ];
}

/**
 * Logs one touchpoint from a source (cic_tp_source: p:{person key}, or o:{event key}-{Organization ID}), unless a
 * touchpoint (in any status, the Trash too) already carries it (cic_people_sources(): the event's sources, read once).
 * The site is its author (0), whoever started the run or the staff action. $fields are cic_tp_add()'s (date, kind,
 * summary); $about is [ org, contact ].
 *
 * @return int The touchpoint's ID (the one already there, or the new one); 0 when it couldn't be written.
 */
function cic_people_log_tp( string $source, array $fields, array $about ): int {
	$ev   = substr( $source, 2, max( 0, (int) strrpos( $source, '-' ) - 2 ) );
	$have = cic_people_sources( $ev );
	if ( ! empty( $have[ $source ] ) ) {
		return (int) $have[ $source ];
	}
	$id = cic_tp_add( $fields, $about, 0 );
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	update_post_meta( $id, 'cic_tp_source', $source );
	$GLOBALS['cic_people_memo']['tp'][ $ev ][ $source ] = (int) $id;
	return (int) $id;
}

/**
 * A person's touchpoint about their Contact, then their key marked done (→ the Contact) and taken off the held rows.
 * The kind is Portfolio review for a Reviewer alone, Career fair for a Representative, else Event. False, with nothing
 * marked, when the touchpoint couldn't be written.
 */
function cic_people_finish( array $person, int $cid ): bool {
	$roles = array_values( array_unique( (array) $person['roles'] ) );
	$kind  = in_array( 'rep', $roles, true ) ? 'career_fair' : ( [ 'reviewer' ] === $roles ? 'portfolio_review' : 'event' );
	$tp    = cic_people_log_tp(
		'p:' . $person['key'],
		[
			'date'    => (string) $person['day'],
			'kind'    => $kind,
			'summary' => cic_people_summary( $roles, (string) $person['eventTitle'] ),
		],
		[
			'contact' => $cid,
			'org'     => 0,
		]
	);
	if ( ! $tp ) {
		return false;
	}
	// shortcut: cic_people_done is never pruned (one key per person and Organization per event), prune keys of events past CIC_PEOPLE_DAYS when the option passes a few hundred KB.
	$done                   = (array) get_option( 'cic_people_done', [] );
	$done[ $person['key'] ] = $cid;
	update_option( 'cic_people_done', $done, false );
	$held = (array) get_option( 'cic_people_held', [] );
	if ( isset( $held[ $person['key'] ] ) ) {
		unset( $held[ $person['key'] ] );
		update_option( 'cic_people_held', $held, false );
	}
	return true;
}

/** The Organizations of an Expo's confirmed Table Registrations: its Exhibitors. */
function cic_people_exhibitors( int $expo_id ): array {
	global $wpdb;
	$t = cic_expo_tables()['regs'];
	return array_values( array_filter( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT org_id FROM $t WHERE expo_id = %d AND status = 'confirmed'", $expo_id ) ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
}

/**
 * One Organization's touchpoint for an event, about the Organization alone: Career fair and "Exhibitor at {title}." for
 * an Exhibitor, else Event and "Took part in {title}.". Prospects too (ruling 9); nothing for one that isn't an
 * Organization or is in the Trash. Once written, its source (o:{event key}-{Organization ID}) is a done key (→ the
 * touchpoint's ID), so it is never written again, even after staff delete it.
 *
 * @return int The touchpoint's ID (now or from an earlier run, kept in the done key); 0 when none is logged.
 */
function cic_people_org_tp( string $event_key, string $title, string $day, int $org, bool $exhibitor ): int {
	$src  = 'o:' . $event_key . '-' . $org;
	$done = (array) get_option( 'cic_people_done', [] );
	if ( ! empty( $done[ $src ] ) ) {
		return (int) $done[ $src ];
	}
	if ( ! cic_rel_is( $org, 'ci_org' ) ) {
		return 0;
	}
	$tp = cic_people_log_tp(
		$src,
		[
			'date'    => $day,
			'kind'    => $exhibitor ? 'career_fair' : 'event',
			'summary' => cic_people_org_summary( $exhibitor, $title ),
		],
		[
			'org'     => $org,
			'contact' => 0,
		]
	);
	if ( $tp ) {
		$done[ $src ] = $tp;
		update_option( 'cic_people_done', $done, false );
	}
	return $tp;
}

/**
 * One person who took part, resolved: skipped (no valid email, a key already done, a student's or an Administrator's
 * account), linked (their account's Contact, else the Contact with their email: empty fields filled, touchpoint logged),
 * held (near Contacts with a reason: the row is saved with its suggestions, replacing the one there), or created (a new
 * Contact and its touchpoint). A Contact that can't be made (cic_rel_contact_save() refused it) is skipped.
 *
 * @return array [ result (skipped | linked | held | created), contact (0 unless linked or created) ]
 */
function cic_people_resolve( array $person, int $now ): array {
	$out   = fn( string $result, int $cid = 0 ) => [
		'result'  => $result,
		'contact' => $cid,
	];
	$email = strtolower( trim( (string) ( $person['email'] ?? '' ) ) );
	$key   = (string) ( $person['key'] ?? '' );
	$done  = (array) get_option( 'cic_people_done', [] );
	if ( '' === $email || ! is_email( $email ) || '' === $key || isset( $done[ $key ] ) ) {
		return $out( 'skipped' );
	}
	$u = ! empty( $person['userId'] ) ? get_userdata( (int) $person['userId'] ) : false;
	$u = $u ? $u : get_user_by( 'email', $email );
	if ( $u && ( cic_contact_is_student_user( $u ) || user_can( $u, 'manage_options' ) ) ) {
		return $out( 'skipped' );
	}
	$cid = $u ? cic_contact_for_user( (int) $u->ID ) : 0;
	$cid = $cid ? $cid : cic_contact_by_email( $email );
	if ( $cid ) {
		cic_people_fill( $cid, $person );
		return cic_people_finish( $person, $cid ) ? $out( 'linked', $cid ) : $out( 'skipped' );
	}
	$sugg = cic_people_sugg( $person );
	if ( $sugg ) {
		$held         = (array) get_option( 'cic_people_held', [] );
		$row          = array_intersect_key( $person, array_flip( [ 'key', 'event', 'eventTitle', 'day', 'email', 'name', 'roles', 'title', 'orgId', 'orgText', 'userId' ] ) );
		$held[ $key ] = $row + [
			'sugg' => $sugg,
			'held' => (string) ( $held[ $key ]['held'] ?? wp_date( 'Y-m-d', $now, cic_ev_tz() ) ),
		];
		update_option( 'cic_people_held', $held, false );
		return $out( 'held' );
	}
	$cid = cic_people_create_contact( $person );
	if ( is_wp_error( $cid ) ) {
		return $out( 'skipped' );
	}
	return cic_people_finish( $person, (int) $cid ) ? $out( 'created', (int) $cid ) : $out( 'skipped' );
}

/**
 * Runs one event (rev: a Portfolio Reviews Event's Review Event by ID; expo: an Expo by ID), only when it is over at
 * $now (default now) and not cancelled, at any age: everyone who took part is resolved (cic_people_resolve()), then each
 * Exhibitor's Organization and each linked or created person's Contact's current Organization gets the event's
 * Organization touchpoint. A run that linked, created or newly held anyone writes one people_logged row (subject 0, by
 * whoever is signed in: 0 from the daily run). orgs counts the Organizations given the event's touchpoint this time, or
 * found already logged (by an earlier run too, even one staff deleted since): each Exhibitor, and the Organization of each
 * person this run linked or created. A person skipped because their key is already done adds none, so on a later run
 * orgs counts only the Exhibitors and the Organizations of people newly linked or created.
 *
 * @return array|WP_Error { linked, created, held, skipped, orgs }; cic_people_busy() (409) when another run or staff
 *                        action holds the lock for 10 seconds, with nothing done.
 */
function cic_people_run( string $kind, string $id, int $now = 0 ) {
	$now   = $now ? $now : time();
	$n     = [
		'linked'  => 0,
		'created' => 0,
		'held'    => 0,
		'skipped' => 0,
		'orgs'    => 0,
	];
	$exhib = [];
	if ( 'expo' === $kind ) {
		$e = cic_expo_get( (int) $id );
		if ( ! $e || 'cancelled' === $e['status'] || ! ( 'past' === $e['status'] || (int) $e['end_ts'] < $now ) ) {
			return $n;
		}
		$people = cic_people_of_expo( $e );
		$title  = (string) $e['title'];
		$start  = (int) $e['start_ts'];
		$exhib  = cic_people_exhibitors( (int) $e['id'] );
		$id     = (string) $e['id'];
	} else {
		$rev = cic_rev_event( $id );
		if ( ! $rev || (string) $rev['id'] !== $id || cic_rev_is_expo_uid( (string) $rev['uid'] ) || cic_rev_is_cancelled( $rev ) || ! cic_rev_timing( $rev, $now )['past'] ) {
			return $n;
		}
		$people = cic_people_of_review( $rev );
		$title  = (string) $rev['title'];
		$start  = (int) $rev['start_ts'];
	}
	$key = cic_people_event_key( $kind, $id );
	$day = wp_date( 'Y-m-d', $start, cic_ev_tz() );
	if ( ! cic_people_lock() ) {
		return cic_people_busy();
	}
	$was  = (array) get_option( 'cic_people_held', [] );
	$orgs = array_fill_keys( $exhib, true );
	$new  = 0;
	foreach ( $people as $p ) {
		$r = cic_people_resolve( $p, $now );
		++$n[ $r['result'] ];
		if ( 'held' === $r['result'] && ! isset( $was[ $p['key'] ] ) ) {
			++$new;
		}
		if ( $r['contact'] ) {
			$o = (int) ( cic_contact_get( $r['contact'] )['org'] ?? 0 );
			if ( $o && ! isset( $orgs[ $o ] ) ) {
				$orgs[ $o ] = false;
			}
		}
	}
	foreach ( $orgs as $o => $exhibitor ) {
		if ( cic_people_org_tp( $key, $title, $day, (int) $o, $exhibitor ) ) {
			++$n['orgs'];
		}
	}
	cic_unlock( 'people' );
	if ( $n['linked'] || $n['created'] || $new ) {
		cic_log( 'people_logged', 0, $title . ': ' . cic_people_counts( $n ), get_current_user_id() );
	}
	return $n;
}

/**
 * The daily run: every event over at $now whose end is within CIC_PEOPLE_DAYS (cic_people_in_window()), each through
 * cic_people_run(). Nothing while the module is off.
 *
 * @return array { events, linked, created, held }
 */
function cic_people_tick( int $now ): array {
	$out = [
		'events'  => 0,
		'linked'  => 0,
		'created' => 0,
		'held'    => 0,
	];
	if ( ! cic_rel_on() ) {
		return $out;
	}
	foreach ( cic_people_events( $now ) as $ev ) {
		if ( ! cic_people_in_window( (int) $ev['endTs'], $now ) ) {
			continue;
		}
		$r = cic_people_run( $ev['kind'], $ev['id'], $now );
		if ( is_wp_error( $r ) ) {
			continue; // busy: tomorrow's run tries it again, while it is still in the window
		}
		++$out['events'];
		foreach ( [ 'linked', 'created', 'held' ] as $k ) {
			$out[ $k ] += $r[ $k ];
		}
	}
	return $out;
}

/** What a staff action on a held row answers: { done, contact, name (the Contact's), toLink }. */
function cic_people_answer( string $done, int $cid ): array {
	return [
		'done'    => $done,
		'contact' => $cid,
		'name'    => $cid ? (string) ( cic_contact_get( $cid )['name'] ?? '' ) : '',
		'toLink'  => cic_people_held_count(),
	];
}

/**
 * Takes the people lock (cic_lock( 'people', 10 )), and when it is got, forgets this request's copy of cic_people_held
 * and cic_people_done, so what is read next is what another request wrote while it held the lock. WordPress keeps each
 * option it read for the rest of the request; the daily run does every event in one request, and staff's Link or an
 * Erasure between two events would otherwise be written over with the rows as they were at the first. Both options are
 * saved with autoload off, so they sit under their own names (or in notoptions while missing), never in alloptions.
 */
function cic_people_lock(): bool {
	if ( ! cic_lock( 'people', 10 ) ) {
		return false;
	}
	$opts = [ 'cic_people_held', 'cic_people_done' ];
	foreach ( $opts as $o ) {
		wp_cache_delete( $o, 'options' );
	}
	$missing = wp_cache_get( 'notoptions', 'options' );
	if ( is_array( $missing ) && array_intersect_key( $missing, array_flip( $opts ) ) ) {
		wp_cache_set( 'notoptions', array_diff_key( $missing, array_flip( $opts ) ), 'options' );
	}
	return true;
}

/** The refusal when another run or staff action holds the rows. */
function cic_people_busy(): WP_Error {
	return new WP_Error( 'cic_rel_busy', 'Someone else is linking people right now. Try again in a moment.', [ 'status' => 409 ] );
}

/**
 * Staff link a held person to one of the row's suggestions: the Contact's empty fields are filled, the person's
 * touchpoint is logged (by the site, 0, like every touchpoint here; $by, the staff member, is kept for the route), their
 * key is done and the row goes, and the Contact's Organization gets the event's touchpoint. cic_rel_missing (404) for a
 * key not held; 400 under fields.contact for a Contact that isn't a suggestion.
 *
 * @return array|WP_Error cic_people_answer( 'linked', … )
 */
function cic_people_link( string $key, int $contact_id, int $by ) {
	if ( ! cic_people_lock() ) {
		return cic_people_busy();
	}
	$row = ( (array) get_option( 'cic_people_held', [] ) )[ $key ] ?? null;
	if ( ! is_array( $row ) ) {
		cic_unlock( 'people' );
		return cic_rel_missing();
	}
	if ( ! in_array( $contact_id, array_map( 'intval', array_column( (array) $row['sugg'], 'id' ) ), true ) || ! cic_rel_is( $contact_id, 'ci_contact' ) ) {
		cic_unlock( 'people' );
		return cic_bad( 'Not linked. Check the fields marked below.', [ 'contact' => 'Contact: choose one from the list.' ] );
	}
	cic_people_fill( $contact_id, $row );
	$ok = cic_people_finish( $row, $contact_id );
	if ( $ok ) {
		cic_people_after( $row, $contact_id );
	}
	cic_unlock( 'people' );
	return $ok ? cic_people_answer( 'linked', $contact_id ) : cic_people_unlogged();
}

/**
 * Staff make a new Contact for a held person (cic_people_create_contact(), whatever the suggestions), log their
 * touchpoint (by the site, 0; $by, the staff member, is kept for the route), mark the key done and take the row away;
 * the Contact's Organization gets the event's touchpoint.
 * cic_rel_missing (404) for a key not held; cic_rel_contact_save()'s refusal as it is.
 *
 * @return array|WP_Error cic_people_answer( 'created', … )
 */
function cic_people_create( string $key, int $by ) {
	if ( ! cic_people_lock() ) {
		return cic_people_busy();
	}
	$row = ( (array) get_option( 'cic_people_held', [] ) )[ $key ] ?? null;
	if ( ! is_array( $row ) ) {
		cic_unlock( 'people' );
		return cic_rel_missing();
	}
	$cid = cic_people_create_contact( $row );
	if ( is_wp_error( $cid ) ) {
		cic_unlock( 'people' );
		return $cid;
	}
	$ok = cic_people_finish( $row, (int) $cid );
	if ( $ok ) {
		cic_people_after( $row, (int) $cid );
	}
	cic_unlock( 'people' );
	return $ok ? cic_people_answer( 'created', (int) $cid ) : cic_people_unlogged();
}

/** After staff link or create: the Contact's current Organization gets the event's Organization touchpoint. */
function cic_people_after( array $row, int $cid ): void {
	$org = (int) ( cic_contact_get( $cid )['org'] ?? 0 );
	if ( ! $org ) {
		return;
	}
	$ev = (string) $row['event'];
	$ex = 0 === strpos( $ev, 'expo-' ) && in_array( $org, cic_people_exhibitors( (int) substr( $ev, 5 ) ), true );
	cic_people_org_tp( $ev, (string) $row['eventTitle'], (string) $row['day'], $org, $ex );
}

/** The refusal when a person's touchpoint couldn't be written: nothing is marked, the row stays. */
function cic_people_unlogged(): WP_Error {
	return new WP_Error( 'cic_rel_people', 'The touchpoint couldn’t be logged. Try again.', [ 'status' => 500 ] );
}

/**
 * Not now: the row comes off the held rows, and nothing else changes; the next run that covers the event holds it again.
 *
 * @return true|WP_Error cic_rel_missing (404) for a key not held.
 */
function cic_people_later( string $key ) {
	if ( ! cic_people_lock() ) {
		return cic_people_busy();
	}
	$held = (array) get_option( 'cic_people_held', [] );
	if ( ! isset( $held[ $key ] ) ) {
		cic_unlock( 'people' );
		return cic_rel_missing();
	}
	unset( $held[ $key ] );
	update_option( 'cic_people_held', $held, false );
	cic_unlock( 'people' );
	return true;
}

/**
 * The held rows, person key => row (a person, sugg and held), each row's suggestions without Contacts that are gone or
 * in the Trash.
 */
function cic_people_held_rows(): array {
	$out = [];
	foreach ( (array) get_option( 'cic_people_held', [] ) as $key => $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$row['sugg']          = array_values( array_filter( (array) ( $row['sugg'] ?? [] ), fn( $s ) => cic_rel_is( (int) ( $s['id'] ?? 0 ), 'ci_contact' ) ) );
		$out[ (string) $key ] = $row;
	}
	return $out;
}

/** How many people are held to link: all of them, or one event's ($event_key). */
function cic_people_held_count( string $event_key = '' ): int {
	return count( array_filter( (array) get_option( 'cic_people_held', [] ), fn( $row ) => is_array( $row ) && ( '' === $event_key || ( $row['event'] ?? '' ) === $event_key ) ) );
}

/**
 * Privacy: removes an email's held rows and its done keys (a done key ends in that email's hash). Runs inside the
 * cic-contacts eraser; neither is ever exported. The number of rows and keys removed.
 */
function cic_people_erase( string $email ): int {
	$email = strtolower( trim( $email ) );
	if ( '' === $email ) {
		return 0;
	}
	$hash = '-' . substr( md5( $email ), 0, 12 );
	$lock = cic_people_lock(); // an Erasure goes ahead even when the lock is busy
	$n    = 0;
	$held = (array) get_option( 'cic_people_held', [] );
	$keep = array_filter( $held, fn( $row, $key ) => ! ( str_ends_with( (string) $key, $hash ) || strtolower( (string) ( $row['email'] ?? '' ) ) === $email ), ARRAY_FILTER_USE_BOTH );
	if ( count( $keep ) !== count( $held ) ) {
		$n += count( $held ) - count( $keep );
		update_option( 'cic_people_held', $keep, false );
	}
	$done = (array) get_option( 'cic_people_done', [] );
	$left = array_filter( $done, fn( $key ) => ! str_ends_with( (string) $key, $hash ), ARRAY_FILTER_USE_KEY );
	if ( count( $left ) !== count( $done ) ) {
		$n += count( $done ) - count( $left );
		update_option( 'cic_people_done', $left, false );
	}
	if ( $lock ) {
		cic_unlock( 'people' );
	}
	return $n;
}
