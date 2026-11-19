<?php
/**
 * Illinois Design Expo: the Program (spec points 25, 29, 35). A Program Item is a Workshop, a Talk or a Panel, with a
 * title, a description, an intended audience, an optional image (a Media Library attachment) and, for a Workshop only,
 * a capacity (0 = open). Its people are presenters (added accepted) and, on a Panel, Panelists (added invited; Task 5
 * sends the invitation), one of whom may be the moderator. Only presenters and accepted Panelists are shown.
 *
 * A published item gets one Schedule Entry (kind item, for everyone, not fixed, with no time until staff set it); the
 * Expo Schedule is the one place its time and Space are set. Draft and cancelled items are never public. Changing a
 * published item's time or Space emails its people and everyone who chose it (expo_program_changed); cancelling it
 * deletes its entry, releases its Workshop Places and emails the same people (expo_program_cancelled). Mail goes
 * through the queue, after the Expo's lock.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The Program Formats. */
const CIC_EXPO_FORMATS = [ 'workshop', 'talk', 'panel' ];

/** A Program Item's statuses. */
const CIC_EXPO_ITEM_STATUSES = [ 'draft', 'published', 'cancelled' ];

/** A Program Format as people read it. */
function cic_expo_format_label( string $f ): string {
	return [
		'workshop' => 'Workshop',
		'talk'     => 'Talk',
		'panel'    => 'Panel',
	][ $f ] ?? ucfirst( $f );
}

/** A Program Item's status as staff read it. */
function cic_expo_item_status_label( string $s ): string {
	return [
		'draft'     => 'Draft (not on the site)',
		'published' => 'Published',
		'cancelled' => 'Cancelled',
	][ $s ] ?? ucfirst( $s );
}

/** A person's role on a Program Item as people read it. */
function cic_expo_person_role_label( string $r ): string {
	return [
		'presenter' => 'Presenter',
		'panelist'  => 'Panelist',
		'moderator' => 'Moderator',
	][ $r ] ?? ucfirst( $r );
}

/* ---------- Program Items ---------- */

/** A stored Program Item with numbers as ints. */
function cic_expo_item_row( array $r ): array {
	foreach ( [ 'id', 'expo_id', 'image_id', 'capacity', 'pitch_id' ] as $k ) {
		$r[ $k ] = (int) $r[ $k ];
	}
	return $r;
}

/** One Expo's Program Items (only the published ones when asked), by format, then title. */
function cic_expo_items( int $expo_id, bool $published_only = false ): array {
	global $wpdb;
	$t = cic_expo_tables()['items'];
	return array_map(
		'cic_expo_item_row',
		(array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM $t WHERE expo_id = %d AND ( %d = 0 OR status = 'published' ) ORDER BY FIELD( format, 'workshop', 'talk', 'panel' ), title, id", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
				$expo_id,
				$published_only ? 1 : 0
			),
			ARRAY_A
		)
	);
}

function cic_expo_item( int $id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['items'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_item_row( $row ) : null;
}

/** A Program Item's Schedule Entry, or null (a draft or cancelled item has none). */
function cic_expo_item_entry( int $item_id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['entries'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE kind = 'item' AND item_id = %d ORDER BY id LIMIT 1", $item_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_entry_row( $row ) : null;
}

/**
 * Add or change a Program Item. $in: format, title, descr, audience (who it's for, in words), capacity (a Workshop's
 * only; 0 or empty = open), image_id (a Media Library image; 0 = none) and status (draft or published; cancelled goes
 * through cic_expo_item_cancel()). Publishing gives it its Schedule Entry when it has none; a new title is copied to it.
 *
 * @return int|WP_Error The item's id.
 */
function cic_expo_item_save( int $expo_id, array $in, int $id = 0 ) {
	$was = $id ? cic_expo_item( $id ) : null;
	if ( ! cic_expo_get( $expo_id ) || ( $id && ( ! $was || $was['expo_id'] !== $expo_id ) ) ) {
		return new WP_Error( 'cic_expo_none', 'No such Program Item.', [ 'status' => 404 ] );
	}
	if ( $was && 'cancelled' === $was['status'] ) {
		return new WP_Error( 'cic_expo_item_cancelled', 'This Program Item is cancelled; it can’t be changed.', [ 'status' => 409 ] );
	}
	$in    += $was ?? [];
	$format = sanitize_key( (string) ( $in['format'] ?? '' ) );
	$title  = mb_substr( trim( sanitize_text_field( (string) ( $in['title'] ?? '' ) ) ), 0, 190 );
	$descr  = trim( sanitize_textarea_field( (string) ( $in['descr'] ?? '' ) ) );
	$aud    = mb_substr( trim( sanitize_text_field( (string) ( $in['audience'] ?? '' ) ) ), 0, 190 );
	$cap    = trim( (string) ( $in['capacity'] ?? '' ) );
	$image  = absint( $in['image_id'] ?? 0 );
	$status = sanitize_key( (string) ( $in['status'] ?? 'draft' ) );
	$errors = [];
	if ( ! in_array( $format, CIC_EXPO_FORMATS, true ) ) {
		$errors['format'] = 'Choose a Program Format: Workshop, Talk or Panel.';
	}
	if ( '' === $title ) {
		$errors['title'] = 'Give the Program Item a title.';
	}
	if ( '' !== $cap && ! ctype_digit( $cap ) ) {
		$errors['capacity'] = 'Capacity: use a whole number, or leave it empty for an open Workshop.';
	}
	if ( $image && ! wp_attachment_is_image( $image ) ) {
		$errors['image_id'] = 'Choose an image from the Media Library.';
	}
	if ( ! in_array( $status, [ 'draft', 'published' ], true ) ) {
		$errors['status'] = 'Choose draft or published.';
	}
	if ( ! $errors && $was ) {
		$why = cic_expo_item_change_refused( $was, $format, $status );
		if ( '' !== $why ) {
			$errors[ $why[0] ] = $why[1];
		}
	}
	if ( $errors ) {
		return new WP_Error(
			'cic_expo_invalid',
			'Check the highlighted fields.',
			[
				'status' => 400,
				'fields' => $errors,
			]
		);
	}
	$row = [
		'expo_id'  => $expo_id,
		'format'   => $format,
		'title'    => $title,
		'descr'    => $descr,
		'audience' => $aud,
		'image_id' => $image,
		'capacity' => 'workshop' === $format && '' !== $cap ? (int) $cap : 0, // only a Workshop holds places
		'status'   => $status,
		'updated'  => current_time( 'mysql', true ),
	];
	return cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $id, $row ) {
			global $wpdb;
			$t = cic_expo_tables();
			if ( $id ) {
				$cur = cic_expo_item( $id );
				if ( ! $cur || 'cancelled' === $cur['status'] ) {
					return new WP_Error( 'cic_expo_item_cancelled', 'This Program Item is cancelled; it can’t be changed.', [ 'status' => 409 ] );
				}
				$why = cic_expo_item_change_refused( $cur, $row['format'], $row['status'] ); // again under the lock: people may have been added meanwhile
				if ( '' !== $why ) {
					return new WP_Error(
						'cic_expo_invalid',
						'Check the highlighted fields.',
						[
							'status' => 400,
							'fields' => [ $why[0] => $why[1] ],
						]
					);
				}
				$wpdb->update( $t['items'], $row, [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			} else {
				$row['created'] = $row['updated'];
				$row['descr']   = (string) $row['descr'];
				if ( ! $wpdb->insert( $t['items'], $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
					return new WP_Error( 'cic_expo_db', 'The Program Item couldn’t be saved.', [ 'status' => 500 ] );
				}
				$id = (int) $wpdb->insert_id;
			}
			$entry = cic_expo_item_entry( $id );
			if ( $entry && $entry['title'] !== $row['title'] ) {
				$wpdb->update( $t['entries'], [ 'title' => $row['title'] ], [ 'id' => $entry['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			}
			if ( ! $entry && 'published' === $row['status'] ) { // staff then set its time and Space in the Expo Schedule
				cic_expo_entry_put(
					$expo_id,
					[
						'kind'     => 'item',
						'item_id'  => $id,
						'title'    => $row['title'],
						'start_ts' => 0,
						'end_ts'   => 0,
						'audience' => 'everyone',
						'fixed'    => 0,
					]
				);
			}
			return $id;
		}
	);
}

/**
 * Why a stored item can't take this format or status: [ field, message ], or '' when it can. A published item never
 * goes back to draft (it would leave its entry and its choosers behind), and the format is fixed once the item has
 * people or choices (presenters and Panelists, and Workshop Places, belong to one format).
 *
 * @return array|string
 */
function cic_expo_item_change_refused( array $item, string $format, string $status ) {
	global $wpdb;
	if ( 'published' === $item['status'] && 'draft' === $status ) {
		return [ 'status', 'A published item can’t go back to draft. Cancel it instead.' ];
	}
	if ( $format !== $item['format'] ) {
		$t = cic_expo_tables();
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ( SELECT COUNT(*) FROM {$t['people']} WHERE item_id = %d ) + ( SELECT COUNT(*) FROM {$t['choices']} WHERE item_id = %d )", $item['id'], $item['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
		if ( $n > 0 ) {
			return [ 'format', 'Remove its people first to change the format.' ];
		}
	}
	return '';
}

/* ---------- Choices (Task 6 fills them) ---------- */

/** How many people chose each item, and how many of those hold a Workshop Place or wait: item id => [ chose, places, waiting ]. */
function cic_expo_item_interest( array $item_ids ): array {
	global $wpdb;
	$out = [];
	$ids = array_filter( array_map( 'intval', $item_ids ) );
	if ( ! $ids ) {
		return $out;
	}
	$t    = cic_expo_tables()['choices'];
	$list = implode( ',', $ids );
	foreach ( (array) $wpdb->get_results( "SELECT item_id, status, COUNT(*) AS n FROM $t WHERE item_id IN ($list) GROUP BY item_id, status", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; ids are ints
		$i             = (int) $r['item_id'];
		$out[ $i ]     = $out[ $i ] ?? [ 0, 0, 0 ];
		$n             = (int) $r['n'];
		$out[ $i ][0] += $n;
		if ( 'place' === $r['status'] ) {
			$out[ $i ][1] += $n;
		} elseif ( 'waitlist' === $r['status'] ) {
			$out[ $i ][2] += $n;
		}
	}
	return $out;
}

/* ---------- People ---------- */

/** A stored person with numbers as ints. */
function cic_expo_person_row( array $r ): array {
	foreach ( [ 'id', 'item_id', 'user_id', 'reminded' ] as $k ) {
		$r[ $k ] = (int) $r[ $k ];
	}
	return $r;
}

/** Whether a person on a Program Item is shown: a presenter, or a Panelist or moderator who accepted. */
function cic_expo_person_shown( array $p ): bool {
	return 'presenter' === $p['role'] || ( in_array( $p['role'], [ 'panelist', 'moderator' ], true ) && 'accepted' === $p['status'] );
}

/** A Program Item's people: presenters, then the moderator, then Panelists. $shown_only: only the shown ones. */
function cic_expo_item_people( int $item_id, bool $shown_only = false ): array {
	global $wpdb;
	$t    = cic_expo_tables()['people'];
	$rows = array_map( 'cic_expo_person_row', (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE item_id = %d ORDER BY FIELD( role, 'presenter', 'moderator', 'panelist' ), id", $item_id ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $shown_only ? array_values( array_filter( $rows, 'cic_expo_person_shown' ) ) : $rows;
}

function cic_expo_person_get( int $id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['people'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_person_row( $row ) : null;
}

/**
 * Add a person to a Program Item. $in: role (presenter on a Workshop or Talk, panelist on a Panel), user_id or email
 * (an email with an account is linked to it), name (for someone without an account) and, for a Panelist, pool (rep,
 * alumni or faculty). A presenter is added accepted; a Panelist is added invited, and Task 5 sends the invitation.
 *
 * @return int|WP_Error The person's id.
 */
function cic_expo_person_add( int $item_id, array $in ) {
	$item = cic_expo_item( $item_id );
	if ( ! $item ) {
		return new WP_Error( 'cic_expo_none', 'No such Program Item.', [ 'status' => 404 ] );
	}
	if ( 'cancelled' === $item['status'] ) {
		return new WP_Error( 'cic_expo_item_cancelled', 'This Program Item is cancelled.', [ 'status' => 409 ] );
	}
	$role = sanitize_key( (string) ( $in['role'] ?? '' ) );
	$uid  = absint( $in['user_id'] ?? 0 );
	$u    = $uid ? get_userdata( $uid ) : null;
	if ( $uid && ! $u ) {
		return new WP_Error( 'cic_expo_none', 'No such account.', [ 'status' => 404 ] );
	}
	$email = $u ? (string) $u->user_email : strtolower( trim( sanitize_email( (string) ( $in['email'] ?? '' ) ) ) );
	if ( ! $u && is_email( $email ) ) {
		$u = get_user_by( 'email', $email ) ?: null;
	}
	$name   = $u ? (string) $u->display_name : mb_substr( trim( sanitize_text_field( (string) ( $in['name'] ?? '' ) ) ), 0, 190 );
	$pool   = sanitize_key( (string) ( $in['pool'] ?? '' ) );
	$errors = [];
	if ( 'panel' === $item['format'] ? 'panelist' !== $role : 'presenter' !== $role ) {
		$errors['role'] = 'panel' === $item['format'] ? 'A Panel has Panelists, not presenters.' : 'A ' . cic_expo_format_label( $item['format'] ) . ' has presenters, not Panelists.';
	}
	if ( ! is_email( $email ) ) {
		$errors['email'] = 'Give an email address.';
	}
	if ( '' === $name ) {
		$errors['name'] = 'Give their name.';
	}
	if ( 'panelist' === $role && ! in_array( $pool, [ '', 'rep', 'alumni', 'faculty' ], true ) ) {
		$errors['pool'] = 'Choose where the Panelist comes from.';
	}
	if ( $errors ) {
		return new WP_Error(
			'cic_expo_invalid',
			'Check the highlighted fields.',
			[
				'status' => 400,
				'fields' => $errors,
			]
		);
	}
	$now = current_time( 'mysql', true );
	$row = [
		'item_id'  => $item_id,
		'user_id'  => $u ? (int) $u->ID : 0,
		'name'     => $name,
		'email'    => mb_substr( strtolower( $email ), 0, 190 ),
		'role'     => $role,
		'status'   => 'presenter' === $role ? 'accepted' : 'invited',
		'pool'     => 'panelist' === $role ? $pool : ( 'pitch' === $pool ? 'pitch' : '' ), // a presenter from an approved Program Pitch
		'invited'  => 'panelist' === $role ? $now : null,
		'answered' => 'presenter' === $role ? $now : null,
		'reminded' => 0,
	];
	$res = cic_expo_locked(
		$item['expo_id'],
		function () use ( $item_id, $row ) {
			global $wpdb;
			$key = cic_expo_person_key( $row['user_id'], $row['email'] );
			foreach ( cic_expo_item_people( $item_id ) as $p ) {
				if ( cic_expo_person_key( $p['user_id'], $p['email'] ) === $key || ( '' !== $p['email'] && $p['email'] === $row['email'] ) ) {
					return new WP_Error( 'cic_expo_person_exists', $row['name'] . ' is already on this Program Item.', [ 'status' => 409 ] );
				}
			}
			if ( ! $wpdb->insert( cic_expo_tables()['people'], $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				return new WP_Error( 'cic_expo_db', 'The person couldn’t be added.', [ 'status' => 500 ] );
			}
			return (int) $wpdb->insert_id;
		}
	);
	if ( ! is_wp_error( $res ) && 'panelist' === $row['role'] && function_exists( 'cic_expo_invite_send' ) ) {
		cic_expo_invite_send( (int) $res ); // Task 5: the invitation, after the lock
	}
	return $res;
}

/** Take a person off a Program Item. */
function cic_expo_person_remove( int $id ): bool {
	$p    = cic_expo_person_get( $id );
	$item = $p ? cic_expo_item( $p['item_id'] ) : null;
	if ( ! $item ) {
		return false;
	}
	$ok = cic_expo_locked(
		$item['expo_id'],
		function () use ( $id ) {
			global $wpdb;
			return (bool) $wpdb->delete( cic_expo_tables()['people'], [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		}
	);
	return true === $ok;
}

/** Make one of a Panel's Panelists its moderator (the one before goes back to Panelist); 0 = no moderator. */
function cic_expo_person_set_moderator( int $item_id, int $person_id ): bool {
	$item = cic_expo_item( $item_id );
	if ( ! $item || 'panel' !== $item['format'] ) {
		return false;
	}
	$ok = cic_expo_locked(
		$item['expo_id'],
		function () use ( $item_id, $person_id ) {
			global $wpdb;
			$t = cic_expo_tables()['people'];
			if ( $person_id ) {
				$p = cic_expo_person_get( $person_id );
				if ( ! $p || $p['item_id'] !== $item_id || ! in_array( $p['role'], [ 'panelist', 'moderator' ], true ) ) {
					return false;
				}
			}
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET role = 'panelist' WHERE item_id = %d AND role = 'moderator'", $item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
			if ( $person_id ) {
				$wpdb->update( $t, [ 'role' => 'moderator' ], [ 'id' => $person_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			}
			return true;
		}
	);
	return true === $ok;
}

/** How a shown person is labelled in public: their organization's name, else "Alum" or "Faculty" by kind of account, else ''. */
function cic_expo_person_org( array $p ): string {
	$uid = (int) $p['user_id'];
	if ( ! $uid ) {
		return '';
	}
	$oid = function_exists( 'cic_user_org' ) ? (int) cic_user_org( $uid ) : 0;
	$org = $oid && function_exists( 'cic_org_get' ) ? cic_org_get( $oid ) : null;
	if ( $org && '' !== trim( (string) $org['name'] ) ) {
		return (string) $org['name'];
	}
	return [
		'alumni'  => 'Alum',
		'faculty' => 'Faculty',
	][ (string) cic_expo_kind( $uid ) ] ?? '';
}

/** The public Program of an Expo: published items with their shown people, and never a time, a Space or an email. */
function cic_expo_program_front( int $expo_id ): array {
	global $wpdb;
	$items = cic_expo_items( $expo_id, true );
	if ( ! $items ) {
		return [];
	}
	$t      = cic_expo_tables()['people'];
	$ids    = implode( ',', array_map( fn( $it ) => (int) $it['id'], $items ) );
	$people = [];
	foreach ( (array) $wpdb->get_results( "SELECT * FROM $t WHERE item_id IN ($ids) ORDER BY FIELD( role, 'presenter', 'moderator', 'panelist' ), id", ARRAY_A ) as $p ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; ids are ints
		$p = cic_expo_person_row( $p );
		if ( cic_expo_person_shown( $p ) ) {
			$people[ $p['item_id'] ][] = [
				'name' => $p['name'],
				'org'  => cic_expo_person_org( $p ),
				'role' => $p['role'],
			];
		}
	}
	$out = [];
	foreach ( $items as $it ) {
		$out[] = [
			'id'       => $it['id'],
			'format'   => $it['format'],
			'title'    => $it['title'],
			'descr'    => $it['descr'],
			'audience' => $it['audience'],
			'image'    => $it['image_id'] ? (string) wp_get_attachment_image_url( $it['image_id'], 'medium' ) : '',
			'people'   => $people[ $it['id'] ] ?? [],
		];
	}
	return $out;
}

/* ---------- Changes and cancelling ---------- */

/**
 * Who hears about a change to a Program Item: its shown people and, with $choosers, everyone who chose it. One entry per
 * email address: [ email, first name ].
 */
function cic_expo_item_recipients( int $item_id, bool $choosers = true ): array {
	global $wpdb;
	$out = [];
	$add = function ( string $email, string $first ) use ( &$out ) {
		$email = strtolower( trim( $email ) );
		if ( is_email( $email ) && ! isset( $out[ $email ] ) ) {
			$out[ $email ] = [ $email, $first ];
		}
	};
	foreach ( cic_expo_item_people( $item_id, true ) as $p ) {
		$u     = $p['user_id'] ? get_userdata( $p['user_id'] ) : null;
		$first = $u ? ( trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name ) : (string) strtok( trim( $p['name'] ), ' ' );
		$add( $u ? (string) $u->user_email : $p['email'], $first );
	}
	if ( $choosers ) {
		$t = cic_expo_tables()['choices'];
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $t WHERE item_id = %d ORDER BY id", $item_id ) ) as $uid ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
			$u = get_userdata( (int) $uid );
			if ( $u ) {
				$add( (string) $u->user_email, trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name );
			}
		}
	}
	return array_values( $out );
}

/** When and where an entry is, as an email says it: "Thursday, April 22, 1:00 – 2:00 pm, Room 101". */
function cic_expo_entry_when( array $en ): string {
	if ( (int) $en['start_ts'] <= 0 ) {
		return 'not set yet';
	}
	$tz    = cic_ev_tz();
	$space = (int) $en['space_id'] ? cic_expo_space_get( (int) $en['space_id'] ) : null;
	return wp_date( 'l, F j', (int) $en['start_ts'], $tz ) . ', ' . wp_date( 'g:i', (int) $en['start_ts'], $tz ) . ' – ' . wp_date( 'g:i a', (int) $en['end_ts'], $tz ) . ( $space ? ', ' . $space['name'] : '' );
}

/** Queue one Program email to each recipient. */
function cic_expo_item_mail( string $id, array $item, array $recipients, array $vars ): void {
	$expo = cic_expo_get( $item['expo_id'] );
	if ( ! $expo ) {
		return;
	}
	foreach ( $recipients as [ $email, $first ] ) {
		cic_email_queue(
			$id,
			$email,
			[
				'first'    => $first,
				'title'    => $item['title'],
				'format'   => cic_expo_format_label( $item['format'] ),
				'expo'     => trim( (string) $expo['title'] ),
				'expo_url' => cic_expo_page_url(),
			] + $vars
		);
	}
}

/**
 * A Program Item's entry got a new time or Space (cic_expo_entry_save(), after the lock): its people and everyone who
 * chose it are told, through the mail queue. Only a published item's people hear; an entry given its first time tells no one.
 */
function cic_expo_item_changed_mail( array $was_entry, array $now_entry ): void {
	$item = cic_expo_item( (int) ( $now_entry['item_id'] ?? 0 ) );
	if ( ! $item || 'published' !== $item['status'] || (int) $now_entry['start_ts'] <= 0 || (int) $was_entry['start_ts'] <= 0 ) {
		return; // a first time isn't a move: it's on My Expo from then on
	}
	cic_expo_item_mail(
		'expo_program_changed',
		$item,
		cic_expo_item_recipients( $item['id'] ),
		[
			'when' => cic_expo_entry_when( $now_entry ),
			'was'  => 'It was ' . cic_expo_entry_when( $was_entry ) . '.',
		]
	);
}

/**
 * The Expo moved to a new date and these Program Items moved with it: their people are told (everyone who chose one is
 * an Expo Attendee and already gets expo_attend_moved).
 */
function cic_expo_items_moved_mail( int $expo_id, array $item_ids ): void {
	foreach ( array_unique( array_map( 'intval', $item_ids ) ) as $iid ) {
		$item  = cic_expo_item( $iid );
		$entry = $item ? cic_expo_item_entry( $iid ) : null;
		if ( ! $item || ! $entry || $item['expo_id'] !== $expo_id || 'published' !== $item['status'] || $entry['start_ts'] <= 0 ) {
			continue;
		}
		cic_expo_item_mail(
			'expo_program_changed',
			$item,
			cic_expo_item_recipients( $iid, false ),
			[
				'when' => cic_expo_entry_when( $entry ),
				'was'  => 'The Expo moved to a new date.',
			]
		);
	}
}

/**
 * Cancel a Program Item: it's marked cancelled, its Schedule Entry is deleted and its Workshop Places are released (its
 * choices go), and its people and everyone who chose it are told, through the mail queue, after the lock.
 */
function cic_expo_item_cancel( int $id ): void {
	$item = cic_expo_item( $id );
	if ( ! $item || 'cancelled' === $item['status'] ) {
		return;
	}
	$to = cic_expo_locked(
		$item['expo_id'],
		function () use ( $id ) {
			global $wpdb;
			$t   = cic_expo_tables();
			$cur = cic_expo_item( $id );
			if ( ! $cur || 'cancelled' === $cur['status'] ) {
				return null;
			}
			$to = 'published' === $cur['status'] ? cic_expo_item_recipients( $id ) : [];
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				$t['items'],
				[
					'status'  => 'cancelled',
					'updated' => current_time( 'mysql', true ),
				],
				[ 'id' => $id ]
			);
			$wpdb->delete( $t['entries'], [ 'item_id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			$wpdb->delete( $t['choices'], [ 'item_id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table; no one is left to promote
			return $to;
		}
	);
	if ( is_array( $to ) && $to ) {
		cic_expo_item_mail( 'expo_program_cancelled', cic_expo_item( $id ), $to, [] );
	}
}
