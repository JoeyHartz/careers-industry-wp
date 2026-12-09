<?php
/**
 * Illinois Design Expo: Program Pitches (spec points 26 and 27). A member of an organization with a Table Registration
 * (pending is enough), or an alum, pitches a Workshop or a Talk; staff approve it, decline it or ask for changes. An
 * approved pitch becomes a draft Program Item with its presenters, and staff schedule it from there. A pitch from an
 * alum who isn't attending signs them up first. Pitches are personal data; the owner sees only their own.
 * Every change that reads and then writes holds the Expo's lock; emails go out after it.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** What a withdrawal leaves in the note field, so it reads as the pitcher's own act and never as a staff note. */
const CIC_EXPO_PITCH_WITHDRAWN = '(withdrawn)';

const CIC_EXPO_PITCH_STATUSES = [ 'submitted', 'changes', 'approved', 'declined' ];

/** A Program Pitch's status as people read it. */
function cic_expo_pitch_status_label( string $s ): string {
	return [
		'submitted' => 'Waiting for staff',
		'changes'   => 'Changes asked for',
		'approved'  => 'Approved',
		'declined'  => 'Declined',
	][ $s ] ?? ucfirst( $s );
}

/** When Program Pitches close for this Expo. */
function cic_expo_pitch_close_ts( array $expo ): int {
	$c = (int) ( $expo['settings']['pitch_close'] ?? 0 );
	return $c > 0 ? $c : cic_expo_pitch_close_default( (int) $expo['start_ts'], cic_ev_tz() );
}

/** What to tell someone who can't pitch (a cic_expo_pitch_can code). */
function cic_expo_pitch_message( string $code ): string {
	return [
		'signin'      => 'Sign in to pitch a Program Item.',
		'inactive'    => 'Your account isn’t active.',
		'not_pitcher' => 'Program Pitches are for organizations with a table at the Expo, and for alumni.',
		'closed'      => 'Program Pitches are closed.',
	][ $code ] ?? 'You can’t pitch a Program Item.';
}

/**
 * Whether this person may pitch to this Expo now: '' when they may, else signin, inactive, not_pitcher or closed.
 * Allowed: an approved member of an organization whose Table Registration is anything but declined or withdrawn, or an
 * approved alum. Faculty, students and everyone else are not_pitcher.
 */
function cic_expo_pitch_can( int $uid, array $expo ): string {
	$kind = $uid > 0 ? cic_expo_kind( $uid ) : '';
	if ( '' === $kind ) {
		return 'signin';
	}
	if ( 'approved' !== (string) cic_user_status( $uid ) ) {
		return 'inactive';
	}
	if ( 'alumni' !== $kind ) {
		$org  = cic_user_org( $uid );
		$code = cic_expo_can( $uid, $org, $expo ); // '' or closed (registration closed) are both fine: they are partners with an organization
		if ( ! in_array( $code, [ '', 'closed' ], true ) ) {
			return 'inactive' === $code ? 'inactive' : 'not_pitcher';
		}
		$reg = cic_expo_reg_for_org( (int) $expo['id'], $org );
		if ( ! $reg || in_array( $reg['status'], [ 'declined', 'withdrawn' ], true ) ) {
			return 'not_pitcher';
		}
	}
	if ( 'published' !== $expo['status'] || time() > (int) $expo['end_ts'] || time() > cic_expo_pitch_close_ts( $expo ) ) {
		return 'closed';
	}
	return '';
}

/**
 * PURE. Whether a person whose pitches at one Expo have these statuses may pitch another: fewer than 5 of them are
 * undecided (submitted, or changes asked for).
 */
function cic_expo_pitch_room( array $statuses ): bool {
	return count( array_intersect( $statuses, [ 'submitted', 'changes' ] ) ) < 5;
}

/** The refusal when this person already has 5 undecided pitches at this Expo (cic_expo_pitch_room()), else null. */
function cic_expo_pitch_full( int $uid, int $expo_id ): ?WP_Error {
	global $wpdb;
	$t = cic_expo_tables()['pitches'];
	if ( cic_expo_pitch_room( (array) $wpdb->get_col( $wpdb->prepare( "SELECT status FROM $t WHERE expo_id = %d AND user_id = %d", $expo_id, $uid ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		return null;
	}
	return new WP_Error( 'cic_expo_pitch_limit', 'You already have 5 pitches waiting for a decision. Withdraw one, or wait for Industry Relations to answer, before you pitch another.', [ 'status' => 409 ] );
}

/** The error for a cic_expo_pitch_can code. */
function cic_expo_pitch_refused( string $code ): WP_Error {
	return new WP_Error(
		'cic_expo_' . $code,
		cic_expo_pitch_message( $code ),
		[
			'status' => [
				'signin' => 401,
				'closed' => 409,
			][ $code ] ?? 403,
		]
	);
}

/* ---------- Storage ---------- */

/** A stored pitch with numbers as ints and co-presenters as a list. */
function cic_expo_pitch_row( array $r ): array {
	foreach ( [ 'id', 'expo_id', 'user_id', 'org_id', 'length', 'item_id' ] as $k ) {
		$r[ $k ] = (int) $r[ $k ];
	}
	$cp                = json_decode( (string) $r['copresenters'], true );
	$r['copresenters'] = is_array( $cp ) ? array_values( $cp ) : [];
	return $r;
}

function cic_expo_pitch_get( int $id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['pitches'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_pitch_row( $row ) : null;
}

/** An Expo's pitches, newest first; one person's when $uid is given. */
function cic_expo_pitches( int $expo_id, int $uid = 0 ): array {
	global $wpdb;
	$t = cic_expo_tables()['pitches'];
	return array_map(
		'cic_expo_pitch_row',
		(array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d AND ( %d = 0 OR user_id = %d ) ORDER BY id DESC", $expo_id, $uid, $uid ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
			ARRAY_A
		)
	);
}

/** A pitch as its owner sees it (never staff's other data): the form, its status, and staff's note when they asked for changes or declined. */
function cic_expo_pitch_front( array $p ): array {
	return [
		'id'           => $p['id'],
		'format'       => $p['format'],
		'title'        => $p['title'],
		'descr'        => $p['descr'],
		'audience'     => $p['audience'],
		'length'       => $p['length'],
		'copresenters' => $p['copresenters'],
		'needs'        => $p['needs'],
		'status'       => $p['status'],
		'note'         => in_array( $p['status'], [ 'changes', 'declined' ], true ) && CIC_EXPO_PITCH_WITHDRAWN !== $p['note'] ? $p['note'] : '',
		'withdrawn'    => CIC_EXPO_PITCH_WITHDRAWN === $p['note'] && 'declined' === $p['status'], // the pitcher took it back
	];
}

/* ---------- Pitch, resubmit, act ---------- */

/**
 * Pitch a Program Item (spec point 26). An alum who isn't attending is signed up first; if that is refused (sign-up
 * closed, the Expo is over) so is the pitch, with that reason. A person with 5 undecided pitches at the Expo is refused
 * (409 cic_expo_pitch_limit), before the sign-up and again under the lock. Emails the pitcher (expo_pitch_received) and
 * staff (expo_alert_pitch, through the mail queue).
 *
 * @param int   $uid The pitcher.
 * @param array $in  format, title, descr, audience, length, copresenters, needs.
 * @return array|WP_Error The pitch.
 */
function cic_expo_pitch_create( int $uid, array $in ) {
	$expo = cic_expo_current();
	if ( ! $expo ) {
		return new WP_Error( 'cic_expo_none', 'There’s no Expo right now.', [ 'status' => 404 ] );
	}
	$code = cic_expo_pitch_can( $uid, $expo );
	if ( '' !== $code ) {
		return cic_expo_pitch_refused( $code );
	}
	[ $clean, $errors ] = cic_expo_pitch_clean( $in );
	if ( $errors ) {
		return cic_expo_invalid( $errors );
	}
	$full = cic_expo_pitch_full( $uid, (int) $expo['id'] );
	if ( $full ) {
		return $full;
	}
	if ( 'alumni' === cic_expo_kind( $uid ) && 'attending' !== ( cic_expo_attendee( (int) $expo['id'], $uid )['status'] ?? '' ) ) {
		$att = cic_expo_attend( (int) $expo['id'], $uid, 'signup' ); // takes the Expo's lock itself, so before ours
		if ( is_wp_error( $att ) && 'cic_expo_already' !== $att->get_error_code() ) { // already attending (a second tab, say) is fine
			return $att;
		}
	}
	$pitch = cic_expo_locked(
		(int) $expo['id'],
		function () use ( $expo, $uid, $clean ) {
			global $wpdb;
			$code = cic_expo_pitch_can( $uid, $expo );
			if ( '' !== $code ) {
				return cic_expo_pitch_refused( $code );
			}
			$full = cic_expo_pitch_full( $uid, (int) $expo['id'] ); // again under the lock: two at once can't both be the fifth
			if ( $full ) {
				return $full;
			}
			$now = current_time( 'mysql', true );
			$ok  = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				cic_expo_tables()['pitches'],
				[
					'expo_id'      => (int) $expo['id'],
					'user_id'      => $uid,
					'org_id'       => cic_user_org( $uid ),
					'format'       => $clean['format'],
					'title'        => $clean['title'],
					'descr'        => $clean['descr'],
					'audience'     => $clean['audience'],
					'length'       => $clean['length'],
					'copresenters' => wp_json_encode( $clean['copresenters'] ),
					'needs'        => $clean['needs'],
					'status'       => 'submitted',
					'note'         => '',
					'item_id'      => 0,
					'created'      => $now,
					'updated'      => $now,
				]
			);
			return $ok ? cic_expo_pitch_get( (int) $wpdb->insert_id ) : new WP_Error( 'cic_expo_db', 'Your pitch couldn’t be saved. Please try again.', [ 'status' => 500 ] );
		}
	);
	if ( is_wp_error( $pitch ) ) {
		return $pitch;
	}
	cic_log( 'expo_pitch_create', $uid, $pitch['title'] );
	cic_expo_pitch_mail( 'expo_pitch_received', $pitch );
	cic_expo_pitch_alert( $pitch );
	return $pitch;
}

/**
 * Resubmit a pitch the staff asked changes to. Only its owner, and only in status changes; fields not sent keep what's stored.
 * The pitcher must still be eligible (cic_expo_pitch_can), but the Pitches close date doesn't apply: when staff asked for
 * changes, resubmitting after the deadline is allowed (until the Expo is over).
 *
 * @return array|WP_Error The pitch.
 */
function cic_expo_pitch_update( int $pid, int $uid, array $in ) {
	$pitch = cic_expo_pitch_get( $pid );
	if ( ! $pitch || $pitch['user_id'] !== $uid ) { // someone else's pitch is no pitch of theirs
		return new WP_Error( 'cic_expo_none', 'No such pitch.', [ 'status' => 404 ] );
	}
	$can = cic_expo_pitch_can( $uid, (array) cic_expo_get( $pitch['expo_id'] ) );
	if ( ! in_array( $can, [ '', 'closed' ], true ) ) { // 'closed' is the deadline (or an Expo that isn't open); the lock below checks the Expo's end
		return cic_expo_pitch_refused( $can );
	}
	$in                 = array_intersect_key( $in, array_flip( [ 'format', 'title', 'descr', 'audience', 'length', 'copresenters', 'needs' ] ) ) + $pitch;
	[ $clean, $errors ] = cic_expo_pitch_clean( $in );
	if ( $errors ) {
		return cic_expo_invalid( $errors );
	}
	$out = cic_expo_locked(
		$pitch['expo_id'],
		function () use ( $pid, $clean ) {
			global $wpdb;
			$was  = cic_expo_pitch_get( $pid );
			$expo = $was ? cic_expo_get( $was['expo_id'] ) : null;
			if ( ! $was || ! $expo ) {
				return new WP_Error( 'cic_expo_none', 'No such pitch.', [ 'status' => 404 ] );
			}
			if ( time() > (int) $expo['end_ts'] ) {
				return new WP_Error( 'cic_expo_over', 'This Expo is over.', [ 'status' => 409 ] );
			}
			if ( null === cic_expo_pitch_next( $was['status'], 'resubmit', false ) ) {
				return new WP_Error( 'cic_expo_bad_move', 'This pitch can only be changed when Industry Relations has asked for changes.', [ 'status' => 409 ] );
			}
			$set = [
				'format'       => $clean['format'],
				'title'        => $clean['title'],
				'descr'        => $clean['descr'],
				'audience'     => $clean['audience'],
				'length'       => $clean['length'],
				'copresenters' => wp_json_encode( $clean['copresenters'] ),
				'needs'        => $clean['needs'],
				'status'       => 'submitted',
				'note'         => '',
				'updated'      => current_time( 'mysql', true ),
			];
			if ( false === $wpdb->update( cic_expo_tables()['pitches'], $set, [ 'id' => $pid ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				return new WP_Error( 'cic_expo_db', 'Your pitch couldn’t be saved. Please try again.', [ 'status' => 500 ] );
			}
			return cic_expo_pitch_get( $pid );
		}
	);
	if ( ! is_wp_error( $out ) ) {
		cic_log( 'expo_pitch_resubmit', $uid, $out['title'] );
		cic_expo_pitch_alert( $out );
	}
	return $out;
}

/** Take back the draft item of an approval that lost a race (two staff approving at once, or a status moved meanwhile). */
function cic_expo_pitch_item_discard( int $item_id ): void {
	global $wpdb;
	$t = cic_expo_tables();
	$wpdb->delete( $t['people'], [ 'item_id' => $item_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
	$wpdb->delete( $t['items'], [ 'id' => $item_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
}

/** The draft Program Item an approved pitch becomes, with its presenters. Returns the item's id. */
function cic_expo_pitch_make_item( array $p ) {
	$id = cic_expo_item_save(
		$p['expo_id'],
		[
			'format'   => $p['format'],
			'title'    => $p['title'],
			'descr'    => $p['descr'],
			'audience' => $p['audience'],
			'status'   => 'draft',
		]
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	global $wpdb;
	$wpdb->update( cic_expo_tables()['items'], [ 'pitch_id' => $p['id'] ], [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
	$u    = get_userdata( $p['user_id'] );
	$who  = $u ? [
		'user_id' => $u->ID,
		'name'    => $u->display_name,
		'email'   => $u->user_email,
	] : null;
	$list = array_merge( $who ? [ $who ] : [], $p['copresenters'] );
	foreach ( $list as $c ) { // the pitcher first; an address already on the item (the pitcher listed again) is skipped
		$r = cic_expo_person_add(
			$id,
			[
				'role' => 'presenter',
				'pool' => 'pitch',
			] + $c
		);
		if ( is_wp_error( $r ) && 'cic_expo_person_exists' !== $r->get_error_code() ) {
			cic_expo_pitch_item_discard( $id );
			return $r;
		}
	}
	return $id;
}

/**
 * Move a pitch to its next status: staff approve, decline or ask for changes (with a note); the owner withdraws (the
 * route has checked it is theirs). Approving makes a draft Program Item. Emails the pitcher, except on a withdrawal.
 *
 * @param string $action approve, decline, changes or withdraw.
 * @return array|WP_Error The pitch.
 */
function cic_expo_pitch_act( int $pid, string $action, bool $staff, string $note = '' ) {
	$pitch = cic_expo_pitch_get( $pid );
	if ( ! $pitch ) {
		return new WP_Error( 'cic_expo_none', 'No such pitch.', [ 'status' => 404 ] );
	}
	$note = mb_substr( trim( sanitize_textarea_field( $note ) ), 0, 1000 );
	$bad  = new WP_Error( 'cic_expo_bad_move', 'That can’t be done to this pitch now.', [ 'status' => 409 ] );
	if ( null === cic_expo_pitch_next( $pitch['status'], $action, $staff ) ) {
		return $bad;
	}
	$item = 0;
	if ( 'approve' === $action ) { // the item and its people are made first (each takes the lock itself), then the status moves under it
		$item = cic_expo_pitch_make_item( $pitch );
		if ( is_wp_error( $item ) ) {
			return $item;
		}
	}
	$out = cic_expo_locked(
		$pitch['expo_id'],
		function () use ( $pid, $action, $staff, $note, $item ) {
			global $wpdb;
			$was  = cic_expo_pitch_get( $pid );
			$next = $was ? cic_expo_pitch_next( $was['status'], $action, $staff ) : null;
			if ( ! $was || null === $next || ( $item && $was['item_id'] ) ) {
				return null;
			}
			$set = [
				'status'  => $next,
				'updated' => current_time( 'mysql', true ),
			];
			if ( in_array( $action, [ 'decline', 'changes', 'withdraw' ], true ) ) {
				$set['note'] = 'withdraw' === $action ? CIC_EXPO_PITCH_WITHDRAWN : $note;
			}
			if ( $item ) {
				$set['item_id'] = $item;
			}
			if ( false === $wpdb->update( cic_expo_tables()['pitches'], $set, [ 'id' => $pid ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				return new WP_Error( 'cic_expo_db', 'The pitch couldn’t be saved. Please try again.', [ 'status' => 500 ] );
			}
			return cic_expo_pitch_get( $pid );
		}
	);
	if ( is_wp_error( $out ) ) {
		if ( $item ) {
			cic_expo_pitch_item_discard( $item );
		}
		return $out;
	}
	if ( null === $out ) {
		if ( $item ) {
			cic_expo_pitch_item_discard( $item );
		}
		return $bad;
	}
	cic_log( 'expo_pitch_' . $action, get_current_user_id(), $out['title'] );
	$why = [ 'note' => '' !== $note ? $note : 'No reason was given.' ];
	switch ( $action ) {
		case 'approve':
			cic_expo_pitch_mail( 'expo_pitch_approved', $out );
			break;
		case 'decline':
			cic_expo_pitch_mail( 'expo_pitch_declined', $out, $why );
			break;
		case 'changes':
			cic_expo_pitch_mail( 'expo_pitch_changes', $out, $why );
			break;
	}
	return $out;
}
