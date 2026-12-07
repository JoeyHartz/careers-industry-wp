<?php
/**
 * Illinois Design Expo: the Program (spec points 25, 29, 35). A Program Item is a Workshop, a Talk or a Panel, with a
 * title, a description, an intended audience, an optional image (a Media Library attachment) and, for a Workshop only,
 * a capacity (0 = open). Its people are presenters (added accepted) and, on a Panel, Panelists (spec point 28: invited
 * from the Panel pool, they accept or decline by a signed link or from their account, and are reminded once after 5
 * days), one of whom may be the moderator. Only presenters and accepted Panelists are shown.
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
 * A Workshop given more places promotes its waitlist, first come first (emailed expo_place_promoted after the lock); one
 * made open (capacity 0) turns its places and waitlist into plain choices, and an open one given a capacity turns its
 * choices into places, first come first, and the rest into its waitlist (each emailed after the lock).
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
	$row       = [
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
	$promoted  = [];
	$converted = [];
	$res       = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $id, $row, &$promoted, &$converted ) {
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
				if ( false === $wpdb->update( $t['items'], $row, [ 'id' => $id ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
					return new WP_Error( 'cic_expo_db', 'The Program Item couldn’t be saved.', [ 'status' => 500 ] );
				}
				if ( 0 === $row['capacity'] && $cur['capacity'] > 0 ) {
					// open now: every place and every waiting person simply has it on their My Expo
					$wpdb->query( $wpdb->prepare( "UPDATE {$t['choices']} SET status = 'chosen' WHERE item_id = %d AND status IN ( 'place', 'waitlist' )", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
				} elseif ( $row['capacity'] > $cur['capacity'] && $cur['capacity'] > 0 && function_exists( 'cic_expo_promote_locked' ) ) {
					$promoted = cic_expo_promote_locked( $id ); // more places: the waitlist moves up first come, first served
				} elseif ( $row['capacity'] > 0 && 0 === $cur['capacity'] && function_exists( 'cic_expo_places_from_choices' ) ) {
					$converted = cic_expo_places_from_choices( $id ); // places now: those who chose it first get them
				}
			} else {
				$row['created'] = $row['updated'];
				$row['descr']   = (string) $row['descr'];
				if ( ! $wpdb->insert( $t['items'], $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
					return new WP_Error( 'cic_expo_db', 'The Program Item couldn’t be saved.', [ 'status' => 500 ] );
				}
				$id = (int) $wpdb->insert_id;
			}
			$entry = cic_expo_item_entry( $id );
			if ( $entry && $entry['title'] !== $row['title'] && false === $wpdb->update( $t['entries'], [ 'title' => $row['title'] ], [ 'id' => $entry['id'] ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				return new WP_Error( 'cic_expo_db', 'The Program Item was saved, but its Schedule Entry kept its old title. Please save it again.', [ 'status' => 500 ] );
			}
			if ( ! $entry && 'published' === $row['status'] ) { // staff then set its time and Space in the Expo Schedule
				$put = cic_expo_entry_put(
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
				if ( ! $put ) { // saving it again tries again: a published item with no entry gets one
					return new WP_Error( 'cic_expo_db', 'The Program Item was saved, but it couldn’t be added to the Expo Schedule. Open it from the Program and save it again.', [ 'status' => 500 ] );
				}
			}
			return $id;
		}
	);
	cic_expo_front_bust(); // the public Program
	if ( ( $promoted || $converted ) && function_exists( 'cic_expo_place_mail' ) ) { // after the lock, even when a later write failed: these places are given
		$item = cic_expo_item( $id );
		foreach ( $promoted as $who ) {
			cic_expo_place_mail( 'expo_place_promoted', $who, $item );
		}
		$queue = $converted ? cic_expo_waitlist( $item['id'] ) : [];
		foreach ( $converted as [ $who, $status, $cid ] ) {
			cic_expo_place_mail( 'place' === $status ? 'expo_place_reserved' : 'expo_place_waitlisted', $who, $item, 'place' === $status ? 0 : cic_expo_wait_position( $queue, $cid ) );
		}
	}
	return $res;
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

/** The account that owns this email address: only one whose address is verified, so an address can't be claimed. */
function cic_expo_account_for( string $email ): ?WP_User {
	$u = is_email( $email ) ? get_user_by( 'email', $email ) : null;
	return $u && cic_email_verified( $u ) ? $u : null;
}

/**
 * Add a person to a Program Item. $in: role (presenter on a Workshop or Talk, panelist on a Panel), user_id or email
 * (an email with a verified account is linked to it), name (for someone without an account) and, for a Panelist, pool (rep,
 * alumni or faculty). A presenter is added accepted; a Panelist is added invited and sent the invitation.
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
	if ( ! $u ) {
		$u = cic_expo_account_for( $email );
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
		'email'    => cic_expo_person_email( $email ), // lowercased, so matching by email is exact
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
	cic_expo_front_bust(); // the public Program
	if ( ! is_wp_error( $res ) && 'panelist' === $row['role'] && function_exists( 'cic_expo_invite_send' ) ) {
		cic_expo_invite_send( (int) $res ); // the invitation, after the lock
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
	cic_expo_front_bust(); // the public Program
	return true === $ok;
}

/**
 * Program Pitches that name one of these (lowercased) emails as a co-presenter, with the matching entries: a narrowing
 * LIKE on the raw column, then the exact comparison in PHP. $expo_id 0 = every Expo.
 *
 * @return array[] Each: pitch (row), hits (the matching entries' keys in its copresenters list).
 */
function cic_expo_copresenter_pitches( array $mails, int $expo_id = 0 ): array {
	global $wpdb;
	$t   = cic_expo_tables()['pitches'];
	$out = [];
	foreach ( array_filter( $mails ) as $m ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE copresenters LIKE %s AND ( %d = 0 OR expo_id = %d ) ORDER BY id", '%' . $wpdb->esc_like( $m ) . '%', $expo_id, $expo_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
			$p    = cic_expo_pitch_row( $r );
			$hits = [];
			foreach ( $p['copresenters'] as $k => $c ) {
				if ( is_array( $c ) && in_array( cic_expo_person_email( (string) ( $c['email'] ?? '' ) ), $mails, true ) ) {
					$hits[] = $k;
				}
			}
			if ( $hits ) {
				$out[ $p['id'] ] = [
					'pitch' => $p,
					'hits'  => $hits,
				];
			}
		}
	}
	return array_values( $out );
}

/**
 * Erase one person's Program data (a privacy erasure, or their account being deleted): their Program Pitches, their rows
 * on Program Items (matched by account or by $email, lowercased; never by the account's own address, which the caller
 * leaves out when the account never proved it owns it), and their choices, whose Workshop Places go to the
 * waitlists. Each Expo is changed under its own lock, one at a time; the places are released first (that takes the lock
 * itself, and emails those promoted after it). $must (account deletion) goes ahead past a busy Expo; otherwise a busy
 * Expo is left as it was. A Program Item an approved Pitch made stays: it is staff's content. A published Panel left with
 * no accepted Panelists, or a published Workshop or Talk left with no presenters, alerts staff once, after the locks.
 *
 * @return array [ removed (bool), busy (bool) ]
 */
function cic_expo_erase_person( string $email, int $uid, bool $must = false ): array {
	global $wpdb;
	$t       = cic_expo_tables();
	$emails  = array_values( array_filter( [ cic_expo_person_email( $email ) ] ) ); // only the address given: '' when the account never proved it owns its own
	$mails   = $emails ? $emails : [ '' ];
	$in      = implode( ',', array_fill( 0, count( $mails ), '%s' ) );
	$ids     = array_map(
		'intval',
		array_merge(
			$uid ? (array) $wpdb->get_col( $wpdb->prepare( "SELECT expo_id FROM {$t['pitches']} WHERE user_id = %d UNION SELECT expo_id FROM {$t['choices']} WHERE user_id = %d", $uid, $uid ) ) : [], // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
			array_column( array_column( cic_expo_copresenter_pitches( $emails ), 'pitch' ), 'expo_id' ),
			(array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT i.expo_id FROM {$t['people']} p JOIN {$t['items']} i ON i.id = p.item_id WHERE ( %d > 0 AND p.user_id = %d ) OR ( p.email <> '' AND p.email IN ( $in ) )", array_merge( [ $uid, $uid ], $mails ) ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- own tables
		)
	);
	$removed = false;
	$busy    = false;
	$empty   = [];
	$bare    = [];
	foreach ( array_unique( $ids ) as $expo_id ) {
		if ( $uid && cic_expo_choices_of( $expo_id, $uid ) ) {
			if ( cic_expo_release_try( $expo_id, $uid, true ) ) { // the lock is taken in there: before ours, never inside it
				$removed = true;
			} elseif ( $must ) {
				cic_expo_places_busy_alert( $expo_id, [ $uid ] ); // the daily task releases what's left
			} else {
				$busy = true;
				continue;
			}
		}
		$work = function () use ( $wpdb, $t, $expo_id, $uid, $emails, $mails, $in, &$removed, &$empty, &$bare ) {
			if ( $uid ) {
				$removed = (bool) $wpdb->delete(
					$t['pitches'],
					[
						'expo_id' => $expo_id,
						'user_id' => $uid,
					]
				) || $removed; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.id, p.item_id, p.role, p.status FROM {$t['people']} p JOIN {$t['items']} i ON i.id = p.item_id WHERE i.expo_id = %d AND ( ( %d > 0 AND p.user_id = %d ) OR ( p.email <> '' AND p.email IN ( $in ) ) )", array_merge( [ $expo_id, $uid, $uid ], $mails ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- own tables
			foreach ( $rows as $r ) {
				$removed = (bool) $wpdb->delete( $t['people'], [ 'id' => (int) $r['id'] ] ) || $removed; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				if ( 'presenter' === $r['role'] ) {
					$item = cic_expo_item( (int) $r['item_id'] );
					if ( $item && in_array( $item['format'], [ 'workshop', 'talk' ], true ) && 'published' === $item['status'] && ! cic_expo_item_people( $item['id'], true ) ) {
						$bare[ $item['id'] ] = $item;
					}
				}
				if ( in_array( $r['role'], [ 'panelist', 'moderator' ], true ) && 'accepted' === $r['status'] ) {
					$item = cic_expo_item( (int) $r['item_id'] );
					if ( $item && 'panel' === $item['format'] && 'published' === $item['status'] && ! cic_expo_item_people( $item['id'], true ) ) {
						$empty[ $item['id'] ] = $item;
					}
				}
			}
			foreach ( cic_expo_copresenter_pitches( $emails, $expo_id ) as $hit ) { // named as a co-presenter on someone else's Program Pitch
				$keep    = array_values( array_diff_key( $hit['pitch']['copresenters'], array_flip( $hit['hits'] ) ) );
				$removed = (bool) $wpdb->update( $t['pitches'], [ 'copresenters' => wp_json_encode( $keep ) ], [ 'id' => $hit['pitch']['id'] ] ) || $removed; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			return true;
		};
		$done = cic_expo_locked( $expo_id, $work );
		if ( is_wp_error( $done ) ) {
			if ( $must ) {
				$work(); // account deletion runs once: a busy Expo is waited for, then gone ahead with
			} else {
				$busy = true;
			}
		}
	}
	cic_expo_front_bust(); // the public Program
	foreach ( $empty as $item ) { // the locks are released by now
		if ( function_exists( 'cic_expo_panel_empty_alert' ) ) {
			cic_expo_panel_empty_alert( $item );
		}
	}
	foreach ( $bare as $item ) {
		if ( function_exists( 'cic_expo_item_no_presenter_alert' ) ) {
			cic_expo_item_no_presenter_alert( $item );
		}
	}
	return [ $removed, $busy ];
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
	cic_expo_front_bust(); // the public Program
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

/** The public Program of an Expo: published items with their shown people and a Workshop's places left, and never a time, a Space or an email. */
function cic_expo_program_front( int $expo_id ): array {
	global $wpdb;
	$items = cic_expo_items( $expo_id, true );
	if ( ! $items ) {
		return [];
	}
	$t      = cic_expo_tables();
	$ids    = implode( ',', array_map( fn( $it ) => (int) $it['id'], $items ) );
	$shown  = array_filter( array_map( 'cic_expo_person_row', (array) $wpdb->get_results( "SELECT * FROM {$t['people']} WHERE item_id IN ($ids) ORDER BY FIELD( role, 'presenter', 'moderator', 'panelist' ), id", ARRAY_A ) ), 'cic_expo_person_shown' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; ids are ints
	$people = [];
	// a Representative without an account is shown with their confirmed Exhibitor's name: one lookup for all of them
	$emails = array_values( array_unique( array_column( array_filter( $shown, fn( $p ) => ! $p['user_id'] && 'rep' === $p['pool'] ), 'email' ) ) );
	$rep_of = [];
	if ( $emails ) {
		$in = implode( ',', array_fill( 0, count( $emails ), '%s' ) );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT r.email, g.org_id FROM {$t['reps']} r JOIN {$t['regs']} g ON g.id = r.reg_id WHERE g.expo_id = %d AND g.status = 'confirmed' AND r.email IN ($in) ORDER BY r.id", array_merge( [ $expo_id ], $emails ) ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- own tables; one %s per email
			if ( cic_org_is_prospect( (int) $r['org_id'] ) ) { // a Prospect is never named publicly; its Representative gets no Exhibitor name
				continue;
			}
			$rep_of[ cic_expo_person_email( $r['email'] ) ] = $rep_of[ cic_expo_person_email( $r['email'] ) ] ?? cic_expo_org_name( (int) $r['org_id'] );
		}
	}
	// the places given out of every Workshop with a capacity, in one count
	$capped = implode( ',', array_map( fn( $it ) => (int) $it['id'], array_filter( $items, fn( $it ) => 'workshop' === $it['format'] && $it['capacity'] > 0 ) ) );
	$taken  = [];
	if ( '' !== $capped ) {
		foreach ( (array) $wpdb->get_results( "SELECT item_id, COUNT(*) AS n FROM {$t['choices']} WHERE item_id IN ( $capped ) AND status = 'place' GROUP BY item_id", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; ids are ints
			$taken[ (int) $r['item_id'] ] = (int) $r['n'];
		}
	}
	foreach ( $shown as $p ) {
		$people[ $p['item_id'] ][] = [
			'name' => $p['name'],
			'org'  => $p['user_id'] ? cic_expo_person_org( $p ) : ( 'rep' === $p['pool'] ? ( $rep_of[ $p['email'] ] ?? '' ) : '' ),
			'role' => $p['role'],
		];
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
			// a Workshop with places: how many, and how many are left (like a package's), so the button says what choosing does
			'capacity' => 'workshop' === $it['format'] ? $it['capacity'] : 0,
			'left'     => 'workshop' === $it['format'] && $it['capacity'] > 0 ? max( 0, $it['capacity'] - ( $taken[ $it['id'] ] ?? 0 ) ) : null,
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
	// its shown people and its choosers, with their accounts read in one go
	$people = cic_expo_item_people( $item_id, true );
	$chose  = [];
	if ( $choosers ) {
		$t     = cic_expo_tables()['choices'];
		$chose = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $t WHERE item_id = %d ORDER BY id", $item_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	}
	$all = array_filter( array_merge( array_column( $people, 'user_id' ), $chose ) );
	if ( $all ) {
		cache_users( $all ); // their accounts and meta in two queries, not two each (a cancel asks this under the lock)
	}
	foreach ( $people as $p ) {
		$u     = $p['user_id'] ? get_userdata( $p['user_id'] ) : null;
		$first = $u ? ( trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name ) : (string) strtok( trim( $p['name'] ), ' ' );
		$add( $u ? (string) $u->user_email : $p['email'], $first );
	}
	foreach ( $chose as $uid ) {
		$u = get_userdata( $uid );
		if ( $u ) {
			$add( (string) $u->user_email, trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name );
		}
	}
	return array_values( $out );
}

/** When and where an entry is, as an email says it: "Thursday, April 22, 1:00 – 2:00 pm, Room 101" (the start has its own am or pm when it differs from the end's). */
function cic_expo_entry_when( array $en ): string {
	if ( (int) $en['start_ts'] <= 0 ) {
		return 'not set yet';
	}
	$tz    = cic_ev_tz();
	$space = (int) $en['space_id'] ? cic_expo_space_get( (int) $en['space_id'] ) : null;
	$half  = wp_date( 'a', (int) $en['start_ts'], $tz ) === wp_date( 'a', (int) $en['end_ts'], $tz ) ? 'g:i' : 'g:i a'; // "11:00 am – 12:00 pm"
	return wp_date( 'l, F j', (int) $en['start_ts'], $tz ) . ', ' . wp_date( $half, (int) $en['start_ts'], $tz ) . ' – ' . wp_date( 'g:i a', (int) $en['end_ts'], $tz ) . ( $space ? ', ' . $space['name'] : '' );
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
			$to  = 'published' === $cur['status'] ? cic_expo_item_recipients( $id ) : [];
			$set = [
				'status'  => 'cancelled',
				'updated' => current_time( 'mysql', true ),
			];
			if ( false === $wpdb->update( $t['items'], $set, [ 'id' => $id ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				return null; // not cancelled: its entry and choices stay, and nobody is emailed
			}
			$wpdb->delete( $t['entries'], [ 'item_id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			$wpdb->delete( $t['choices'], [ 'item_id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table; no one is left to promote
			return $to;
		}
	);
	cic_expo_front_bust(); // the public Program
	if ( is_array( $to ) && $to ) {
		cic_expo_item_mail( 'expo_program_cancelled', cic_expo_item( $id ), $to, [] );
	}
}

/* ---------- Panels: who may be invited, and the invitations ---------- */

/** How many days an unanswered invitation waits for its one reminder. */
const CIC_EXPO_INVITE_REMIND_DAYS = 5;

/** The pools Panelists come from, as staff read them, in the order they're listed. */
function cic_expo_pool_label( string $pool ): string {
	return [
		'rep'     => 'Representatives of Exhibitors',
		'alumni'  => 'Alumni Expo Attendees',
		'faculty' => 'Faculty Expo Attendees',
	][ $pool ] ?? ucfirst( $pool );
}

/**
 * The people staff may invite to a Panel: the Representatives of the Expo's confirmed Exhibitors, then its attending
 * alumni and faculty Expo Attendees. Someone with an account is listed once, by it (under the first pool they're in);
 * someone without one, by email. With $item_id, anyone already on that Panel is left out.
 *
 * @return array Each: key (u:<id> or e:<email>), name, email, user_id, pool (rep, alumni or faculty), org (the
 *               Exhibitor's name, or "Alum" / "Faculty").
 */
function cic_expo_panel_pool( int $expo_id, int $item_id = 0 ): array {
	global $wpdb;
	$t  = cic_expo_tables();
	$on = [];
	foreach ( $item_id ? cic_expo_item_people( $item_id ) : [] as $p ) {
		$on[ cic_expo_person_key( $p['user_id'], $p['email'] ) ] = true;
		$on[ 'e:' . cic_expo_person_email( $p['email'] ) ]       = true;
	}
	$out  = [];
	$add  = function ( int $uid, string $name, string $email, string $pool, string $org ) use ( &$out, $on ) {
		$email = cic_expo_person_email( $email );
		$u     = $uid ? get_userdata( $uid ) : cic_expo_account_for( $email );
		if ( $u ) {
			$uid   = (int) $u->ID;
			$email = cic_expo_person_email( (string) $u->user_email );
			$name  = (string) $u->display_name;
		}
		$key = cic_expo_person_key( $u ? $uid : 0, $email );
		if ( ! is_email( $email ) || '' === trim( $name ) || isset( $out[ $key ] ) || isset( $on[ $key ] ) || isset( $on[ 'e:' . $email ] ) ) {
			return;
		}
		$out[ $key ] = [
			'key'     => $key,
			'name'    => trim( $name ),
			'email'   => $email,
			'user_id' => $u ? $uid : 0,
			'pool'    => $pool,
			'org'     => $org,
		];
	};
	$reps = (array) $wpdb->get_results( $wpdb->prepare( "SELECT r.user_id, r.name, r.email, g.org_id FROM {$t['reps']} r JOIN {$t['regs']} g ON g.id = r.reg_id WHERE g.expo_id = %d AND g.status = 'confirmed' ORDER BY r.id", $expo_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
	foreach ( $reps as $r ) {
		$add( (int) $r['user_id'], (string) $r['name'], (string) $r['email'], 'rep', cic_expo_org_name( (int) $r['org_id'] ) );
	}
	foreach ( [
		'alumni'  => 'Alum',
		'faculty' => 'Faculty',
	] as $kind => $label ) {
		foreach ( cic_expo_attendee_ids( $expo_id, $kind ) as $uid ) {
			$u = get_userdata( $uid );
			if ( $u ) {
				$add( $uid, (string) $u->display_name, (string) $u->user_email, $kind, $label );
			}
		}
	}
	$order = array_flip( [ 'rep', 'alumni', 'faculty' ] );
	usort( $out, fn( $a, $b ) => [ $order[ $a['pool'] ], strtolower( $a['name'] ) ] <=> [ $order[ $b['pool'] ], strtolower( $b['name'] ) ] );
	return $out;
}

/** What an invitation link signs: the answer, the person and when they were invited (inviting again voids old links). */
function cic_expo_invite_data( int $id, string $do, string $invited ): string {
	return 'expo-panel|' . $do . '|' . $id . '|' . $invited;
}

/** A Panelist's Accept or Decline link: the My Expo page, which holds the invitation, with ?panel=&do=&sig= ('' when no Expo page is there). */
function cic_expo_invite_link( array $person, string $action ): string {
	$url = cic_expo_my_page_url();
	if ( '' === $url || ! in_array( $action, [ 'accept', 'decline' ], true ) ) {
		return '';
	}
	return add_query_arg(
		[
			'panel' => (int) $person['id'],
			'do'    => $action,
			'sig'   => cic_sign( cic_expo_invite_data( (int) $person['id'], $action, (string) $person['invited'] ) ),
		],
		$url
	);
}

/**
 * The invitation a signed link is for, or null: the same answer for a wrong signature, a wrong answer, someone no
 * longer on the Panel and a link voided by a later invitation. A valid link always works; each failure counts against
 * this IP, and once 30 have failed in an hour cic_expo_invite_bad() says to slow down instead.
 */
function cic_expo_invite_check( int $id, string $do, string $sig ): ?array {
	$p = $id > 0 && in_array( $do, [ 'accept', 'decline' ], true ) ? cic_expo_person_get( $id ) : null;
	if ( $p && in_array( $p['role'], [ 'panelist', 'moderator' ], true ) && '' !== (string) $p['invited'] && cic_verify( cic_expo_invite_data( $id, $do, (string) $p['invited'] ), $sig ) ) {
		return $p;
	}
	cic_expo_invite_slow( ! cic_rate_ok( 'expo_panel_bad', 30, HOUR_IN_SECONDS ) );
	return null;
}

/** Whether the last failed link check found this IP's tries used up (pass a value to record it). */
function cic_expo_invite_slow( ?bool $set = null ): bool {
	static $slow = false;
	if ( null !== $set ) {
		$slow = $set;
	}
	return $slow;
}

/** What every bad invitation link gets: the same 403, or 429 once this IP's tries are used up. */
function cic_expo_invite_bad(): WP_Error {
	if ( cic_expo_invite_slow() ) {
		return new WP_Error( 'cic_expo_slow', 'Too many tries. Try again later.', [ 'status' => 429 ] );
	}
	return new WP_Error( 'cic_expo_panel_bad', 'That link isn’t valid any more. Write to Industry Relations for a new one.', [ 'status' => 403 ] );
}

/** What an invitee sees of their invitation: the item, the Expo, their name, the answer so far and the answer the link gives. */
function cic_expo_invite_front( array $p, string $do ): array {
	$item = cic_expo_item( $p['item_id'] );
	$expo = $item ? cic_expo_get( $item['expo_id'] ) : null;
	return [
		'item'   => [
			'title'  => (string) ( $item['title'] ?? '' ),
			'format' => (string) ( $item['format'] ?? 'panel' ),
		],
		'expo'   => [
			'title' => (string) ( $expo['title'] ?? '' ),
			'start' => (int) ( $expo['start_ts'] ?? 0 ),
			'end'   => (int) ( $expo['end_ts'] ?? 0 ),
			'venue' => (string) ( $expo['venue'] ?? '' ),
		],
		'name'   => $p['name'],
		'status' => $p['status'],
		'do'     => $do,
	];
}

/** What an invitation answered after its Expo was cancelled gets (R3): 410. */
function cic_expo_invite_gone(): WP_Error {
	return new WP_Error( 'cic_expo_cancelled', 'This Expo is cancelled, so the invitation can’t be answered any more.', [ 'status' => 410 ] );
}

/**
 * Answer an invitation through its signed link (POST /expo/panel). A bad link is a 403 (cic_expo_invite_bad).
 *
 * @return array|WP_Error cic_expo_invite_front() after the answer.
 */
function cic_expo_invite_answer( int $id, string $do, string $sig ) {
	$p = cic_expo_invite_check( $id, $do, $sig );
	return $p ? cic_expo_invite_apply( $p, $do, true ) : cic_expo_invite_bad();
}

/**
 * Accept or decline an invitation, under the Expo's lock, by cic_expo_invite_next(): a second answer it doesn't allow
 * is a 409 (cic_expo_answered) with the answer so far in data.answer. Refused once the Expo is cancelled (410
 * cic_expo_cancelled), over (cic_expo_over) or the Panel is cancelled. $by_link: the invitation must still be the one the link was made for. Accepting links the
 * verified account with the invitee's email; declining takes the moderator's role away and alerts staff
 * (expo_alert_panel_declined), after the lock.
 *
 * @return array|WP_Error cic_expo_invite_front() after the answer.
 */
function cic_expo_invite_apply( array $p, string $do, bool $by_link = false ) {
	$item = cic_expo_item( $p['item_id'] );
	$expo = $item ? cic_expo_get( $item['expo_id'] ) : null;
	if ( ! in_array( $do, [ 'accept', 'decline' ], true ) ) {
		return new WP_Error( 'cic_expo_invalid', 'Accept or decline.', [ 'status' => 400 ] );
	}
	if ( ! $item || ! $expo ) {
		return new WP_Error( 'cic_expo_none', 'No such invitation.', [ 'status' => 404 ] );
	}
	if ( 'cancelled' === $expo['status'] ) {
		return cic_expo_invite_gone();
	}
	if ( cic_expo_is_over( $expo ) ) {
		return new WP_Error( 'cic_expo_over', 'This Expo is over, so the invitation can’t be answered any more.', [ 'status' => 409 ] );
	}
	if ( 'cancelled' === $item['status'] ) {
		return new WP_Error( 'cic_expo_item_cancelled', 'This Panel is cancelled.', [ 'status' => 409 ] );
	}
	$res = cic_expo_locked(
		$expo['id'],
		function () use ( $p, $do, $by_link, $expo ) {
			global $wpdb;
			if ( 'cancelled' === ( cic_expo_get( $expo['id'] )['status'] ?? '' ) ) { // cancelled meanwhile
				return cic_expo_invite_gone();
			}
			if ( 'cancelled' === ( cic_expo_item( $p['item_id'] )['status'] ?? 'cancelled' ) ) { // the Panel cancelled meanwhile
				return new WP_Error( 'cic_expo_item_cancelled', 'This Panel is cancelled.', [ 'status' => 409 ] );
			}
			$cur = cic_expo_person_get( $p['id'] );
			if ( ! $cur || ! in_array( $cur['role'], [ 'panelist', 'moderator' ], true ) || ( $by_link && $cur['invited'] !== $p['invited'] ) ) {
				return $by_link ? cic_expo_invite_bad() : new WP_Error( 'cic_expo_none', 'No such invitation.', [ 'status' => 404 ] );
			}
			$next = cic_expo_invite_next( $cur['status'], $do );
			if ( null === $next ) {
				return new WP_Error(
					'cic_expo_answered',
					'accepted' === $cur['status'] ? 'You’ve already accepted this invitation.' : 'You’ve already declined this invitation.',
					[
						'status' => 409,
						'answer' => $cur['status'],
					]
				);
			}
			$row = [
				'status'   => $next,
				'answered' => current_time( 'mysql', true ),
			];
			if ( 'declined' === $next && 'moderator' === $cur['role'] ) {
				$row['role'] = 'panelist';
			}
			if ( 'accepted' === $next && ! $cur['user_id'] && is_email( $cur['email'] ) ) {
				$u = cic_expo_account_for( $cur['email'] );
				if ( $u ) {
					$row['user_id'] = (int) $u->ID;
				}
			}
			if ( false === $wpdb->update( cic_expo_tables()['people'], $row, [ 'id' => $cur['id'] ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				return new WP_Error( 'cic_expo_db', 'Your answer couldn’t be saved. Please try again.', [ 'status' => 500 ] );
			}
			cic_expo_front_bust(); // the public Program: an accepted Panelist is shown
			return cic_expo_person_get( $cur['id'] );
		}
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	if ( 'declined' === $res['status'] ) {
		cic_email(
			'expo_alert_panel_declined',
			cic_notify_to( 'expo' ),
			[
				'name'      => $res['name'],
				'title'     => $item['title'],
				'expo'      => trim( (string) $expo['title'] ),
				'admin_url' => function_exists( 'cic_expo_item_admin_url' ) ? cic_expo_item_admin_url( $expo['id'], $item['id'] ) : admin_url(),
			]
		);
	}
	return cic_expo_invite_front( $res, $do );
}

/**
 * The invitation with this id when a signed-in person may answer it from their account (POST /expo/panel/mine): it's
 * theirs by their account, or by its email (once verified) on a row with no account. Null otherwise.
 */
function cic_expo_invite_mine( int $uid, int $id ): ?array {
	$u = $uid ? get_userdata( $uid ) : null;
	$p = $u && $id > 0 ? cic_expo_person_get( $id ) : null;
	if ( ! $p || ! in_array( $p['role'], [ 'panelist', 'moderator' ], true ) ) {
		return null;
	}
	$mine = $p['user_id'] ? $p['user_id'] === $uid : '' !== $p['email'] && cic_expo_person_email( (string) $u->user_email ) === $p['email'] && cic_email_verified( $u );
	return $mine ? $p : null;
}

/** The placeholders of an invitation or its reminder. */
function cic_expo_invite_vars( array $p, array $item, array $expo ): array {
	$u     = $p['user_id'] ? get_userdata( $p['user_id'] ) : null;
	$first = $u ? ( trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name ) : (string) strtok( trim( $p['name'] ), ' ' );
	return [
		'accept_url'  => cic_expo_invite_link( $p, 'accept' ),
		'decline_url' => cic_expo_invite_link( $p, 'decline' ),
		'title'       => $item['title'],
	] + cic_expo_attend_vars( $expo, $first, cic_expo_page_url() );
}

/**
 * Email a Panelist their invitation (expo_panel_invite) or its reminder (expo_panel_reminder, through the queue), with
 * Accept and Decline links. False when there's nothing to send (not an invitation waiting for an answer, a cancelled
 * Panel, or no Expo page to link to), or when the email couldn't be sent or queued.
 */
function cic_expo_invite_send( int $person_id, bool $reminder = false ): bool {
	$p    = cic_expo_person_get( $person_id );
	$item = $p ? cic_expo_item( $p['item_id'] ) : null;
	$expo = $item ? cic_expo_get( $item['expo_id'] ) : null;
	if ( ! $expo || 'cancelled' === $item['status'] || 'invited' !== $p['status'] || ! in_array( $p['role'], [ 'panelist', 'moderator' ], true ) || '' === cic_expo_page_url() ) {
		return false;
	}
	$u  = $p['user_id'] ? get_userdata( $p['user_id'] ) : null;
	$to = $u ? (string) $u->user_email : $p['email'];
	if ( ! is_email( $to ) ) {
		return false;
	}
	$vars = cic_expo_invite_vars( $p, $item, $expo );
	if ( $reminder ) {
		return (bool) cic_email_queue( 'expo_panel_reminder', $to, $vars ); // false when it couldn't be queued
	}
	return (bool) cic_email( 'expo_panel_invite', $to, $vars );
}

/**
 * Invite again (staff's Send again): a waiting or declined invitation is marked invited now, which voids its old links,
 * and its reminder is due again; then the invitation is sent. False when it can't be.
 */
function cic_expo_invite_resend( int $person_id ): bool {
	$p    = cic_expo_person_get( $person_id );
	$item = $p ? cic_expo_item( $p['item_id'] ) : null;
	if ( ! $item || 'cancelled' === $item['status'] || '' === cic_expo_page_url() ) { // no page to link to: change nothing
		return false;
	}
	$ok = cic_expo_locked(
		$item['expo_id'],
		function () use ( $person_id ) {
			global $wpdb;
			$cur = cic_expo_person_get( $person_id );
			if ( ! $cur || ! in_array( $cur['role'], [ 'panelist', 'moderator' ], true ) || ! in_array( $cur['status'], [ 'invited', 'declined' ], true ) ) {
				return false;
			}
			$now = current_time( 'mysql', true );
			if ( $now <= (string) $cur['invited'] ) { // the same second: the links must still change
				$now = gmdate( 'Y-m-d H:i:s', (int) strtotime( $cur['invited'] . ' UTC' ) + 1 );
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				cic_expo_tables()['people'],
				[
					'status'   => 'invited',
					'invited'  => $now,
					'answered' => null,
					'reminded' => 0,
				],
				[ 'id' => $person_id ]
			);
			return true;
		}
	);
	return true === $ok && cic_expo_invite_send( $person_id );
}

/**
 * The daily reminders: each invitation still waiting CIC_EXPO_INVITE_REMIND_DAYS days after it was sent, on a
 * published Panel of an Expo that isn't over, is reminded once, with the current links. Each row is claimed first, so two
 * runs at once remind it once.
 */
function cic_expo_invite_remind(): int {
	global $wpdb;
	$t    = cic_expo_tables();
	$cut  = gmdate( 'Y-m-d H:i:s', time() - CIC_EXPO_INVITE_REMIND_DAYS * DAY_IN_SECONDS );
	$ids  = (array) $wpdb->get_col( $wpdb->prepare( "SELECT p.id FROM {$t['people']} p JOIN {$t['items']} i ON i.id = p.item_id JOIN {$t['expos']} e ON e.id = i.expo_id WHERE p.role IN ( 'panelist', 'moderator' ) AND p.status = 'invited' AND p.reminded = 0 AND p.invited IS NOT NULL AND p.invited <= %s AND i.status = 'published' AND e.status = 'published' AND e.end_ts >= %d ORDER BY p.id", $cut, time() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
	$sent = 0;
	foreach ( array_map( 'intval', $ids ) as $id ) {
		$claimed = $wpdb->query( $wpdb->prepare( "UPDATE {$t['people']} SET reminded = 1 WHERE id = %d AND reminded = 0 AND status = 'invited'", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		if ( 1 !== (int) $claimed ) {
			continue;
		}
		if ( cic_expo_invite_send( $id, true ) ) {
			++$sent;
		} else { // nothing went (no Expo page to link to, or it couldn't be queued): try again tomorrow
			$wpdb->update( $t['people'], [ 'reminded' => 0 ], [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		}
	}
	return $sent;
}

/** The Expo's daily task, once a day (first scheduled for 9:00 am Chicago; WordPress's daily interval can drift from it): the Panel invitation reminders and the release of stale Workshop Places. */
function cic_expo_daily(): void {
	cic_expo_invite_remind();
	if ( function_exists( 'cic_expo_release_stale' ) ) {
		cic_expo_release_stale();
	}
}
add_action( 'cic_expo_daily', 'cic_expo_daily' );

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'cic_expo_daily' ) ) {
			// first at 9:00 am Central tomorrow (or today if still before 9), then once a day
			$d = new DateTime( 'today 09:00', new DateTimeZone( 'America/Chicago' ) );
			if ( $d->getTimestamp() <= time() ) {
				$d->modify( '+1 day' );
			}
			wp_schedule_event( $d->getTimestamp(), 'daily', 'cic_expo_daily' );
		}
	}
);
