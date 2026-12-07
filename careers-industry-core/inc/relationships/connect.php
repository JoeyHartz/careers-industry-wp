<?php
/**
 * Relationships: connecting a Contact and an account. Staff-only.
 *
 * An approved account that isn't a student's or an Administrator's connects to the Contact with its email (an exact
 * match, automatically) or is suggested to staff (a near match) on the Contact's Account box. Once connected, the
 * account owns its profile fields: the Contact keeps a copy, updated whenever the account changes, and staff's values
 * that differed are kept "to review". Connecting never deletes anything, and nothing here is shown to the person or
 * sent to them. These rules run whether the module is on or off.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The profile fields this account supplies (CIC_CONTACT_ACCOUNT_FIELDS), as the Contact stores them. org is there
 * only when the account has an Organization; class_year and degree only for an alumni account.
 */
function cic_contact_account_values( WP_User $u ): array {
	$v   = [
		'name'  => (string) $u->display_name,
		'email' => strtolower( trim( (string) $u->user_email ) ),
		'phone' => mb_substr( sanitize_text_field( (string) cic_profile( $u->ID )['phone'] ), 0, 40 ),
		'title' => mb_substr( sanitize_text_field( (string) get_user_meta( $u->ID, 'cic_title', true ) ), 0, 120 ),
	];
	$org = (int) cic_user_org( $u->ID );
	if ( $org ) {
		$v['org'] = $org;
	}
	if ( 'alumni' === cic_user_kind( $u ) ) {
		$year            = (int) get_user_meta( $u->ID, 'cic_alum_year', true );
		$prog            = (string) get_user_meta( $u->ID, 'cic_alum_program', true );
		$v['class_year'] = $year ? (string) $year : '';
		$v['degree']     = isset( CIC_ACCT_MAJORS[ $prog ] ) ? $prog : '';
	}
	return $v;
}

/**
 * Staff's values that differ from the account's: [ field => [ 'staff' => …, 'account' => … ] ] for each field the
 * account supplies where staff's value isn't empty. Strings are compared trimmed, the email without case.
 */
function cic_contact_differs( array $staff, array $account ): array {
	$out = [];
	foreach ( $account as $k => $a ) {
		if ( ! array_key_exists( $k, $staff ) ) {
			continue;
		}
		$s = trim( (string) $staff[ $k ] );
		$a = trim( (string) $a );
		if ( '' === $s ) {
			continue;
		}
		if ( 'email' === $k ? strtolower( $s ) !== strtolower( $a ) : $s !== $a ) {
			$out[ $k ] = [
				'staff'   => $s,
				'account' => $a,
			];
		}
	}
	return $out;
}

/**
 * The near-match rule, for a Contact's and an account's name and email. Not an exact match (equal emails), and one of:
 * the same local part once dots and any +tag are taken out; the same non-empty name, ignoring case and extra spaces;
 * or emails within two edits of each other.
 */
function cic_contact_is_near( array $c, array $a ): bool {
	$ce = strtolower( trim( (string) ( $c['email'] ?? '' ) ) );
	$ae = strtolower( trim( (string) ( $a['email'] ?? '' ) ) );
	if ( '' !== $ce && $ce === $ae ) {
		return false;
	}
	$name = fn( $n ) => preg_replace( '/\s+/u', ' ', mb_strtolower( trim( (string) $n ) ) );
	$cn   = $name( $c['name'] ?? '' );
	if ( '' !== $cn && $cn === $name( $a['name'] ?? '' ) ) {
		return true;
	}
	if ( '' === $ce || '' === $ae ) {
		return false;
	}
	$local = fn( $e ) => str_replace( '.', '', explode( '+', explode( '@', $e, 2 )[0], 2 )[0] );
	if ( '' !== $local( $ce ) && $local( $ce ) === $local( $ae ) ) {
		return true;
	}
	return levenshtein( $ce, $ae ) <= 2;
}

/** Whether this account can connect to this Contact: true, or the refusal as a WP_Error. */
function cic_contact_can_connect( int $cid, WP_User $u ) {
	$c = cic_contact_get( $cid );
	if ( ! $c ) {
		return new WP_Error( 'cic_contact', 'That Contact doesn’t exist.' );
	}
	if ( cic_contact_is_student_user( $u ) ) {
		return new WP_Error( 'cic_contact', 'Students can’t be connected to a Contact.' );
	}
	if ( user_can( $u, 'manage_options' ) ) {
		return new WP_Error( 'cic_contact', 'Administrators can’t be connected to a Contact.' );
	}
	if ( 'approved' !== cic_user_status( $u ) ) {
		return new WP_Error( 'cic_contact', 'That account isn’t approved yet.' );
	}
	if ( $c['user'] ) {
		return new WP_Error( 'cic_contact', 'This Contact is already connected to an account.' );
	}
	// any other Contact holding the account, the trash included: restoring it would give the account two Contacts
	$other = (int) current( array_diff( cic_contact_ids_for_user( (int) $u->ID ), [ $cid ] ) );
	if ( $other ) {
		return new WP_Error( 'cic_contact', 'That account is already connected to the Contact ' . cic_ptitle( $other ) . '.' );
	}
	return true;
}

/**
 * Copies the account's values into the Contact: the meta through cic_contact_save_fields() (so a changed
 * Organization applies the past-Organizations rule) and the name as the title, past cic_contact_keep_title().
 */
function cic_contact_copy( int $cid, array $acct ): void {
	cic_contact_save_fields( $cid, array_diff_key( $acct, [ 'name' => true ] ) );
	$name = (string) ( $acct['name'] ?? '' );
	if ( '' !== $name && cic_ptitle( $cid ) !== $name ) {
		$GLOBALS['cic_contact_syncing'] = true;
		wp_update_post(
			wp_slash(
				[
					'ID'         => $cid,
					'post_title' => $name,
				]
			)
		);
		unset( $GLOBALS['cic_contact_syncing'] );
	}
}

/**
 * Connects a Contact and an account ($how: invitation, email or confirmed; $by: who did it, 0 for the site). Staff's
 * values that differ are appended to cic_contact_kept, the account's values are copied in, and contact_connected is
 * logged. Never deletes a Contact, a kept value, a tag or a past Organization.
 *
 * @return true|WP_Error
 */
function cic_contact_connect( int $cid, int $uid, string $how, int $by = 0 ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return new WP_Error( 'cic_contact', 'That account doesn’t exist.' );
	}
	$ok = cic_contact_can_connect( $cid, $u );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	$label = [
		'invitation' => 'by invitation',
		'email'      => 'by email',
		'confirmed'  => 'confirmed',
	];
	if ( ! isset( $label[ $how ] ) ) {
		return new WP_Error( 'cic_contact', 'Unknown way of connecting.' );
	}
	$c     = cic_contact_get( $cid );
	$acct  = cic_contact_account_values( $u );
	$staff = array_intersect_key( $c, array_flip( CIC_CONTACT_ACCOUNT_FIELDS ) );
	if ( empty( $staff['org'] ) ) {
		$staff['org'] = '';
	}
	$diff = cic_contact_differs( $staff, $acct );
	// The To review box prints these as they are: an Organization by its name, a degree by its label.
	if ( isset( $diff['org'] ) ) {
		$diff['org'] = [
			'staff'   => cic_ptitle( (int) $diff['org']['staff'] ),
			'account' => cic_ptitle( (int) $diff['org']['account'] ),
		];
	}
	if ( isset( $diff['degree'] ) ) {
		$diff['degree'] = array_map( fn( $d ) => CIC_ACCT_MAJORS[ $d ] ?? $d, $diff['degree'] );
	}
	if ( $diff ) {
		$kept   = $c['kept'];
		$kept[] = [
			'at'     => time(),
			'values' => $diff,
		];
		update_post_meta( $cid, 'cic_contact_kept', $kept );
	}
	update_post_meta( $cid, 'cic_contact_user', $uid );
	cic_contact_copy( $cid, $acct );
	update_post_meta(
		$cid,
		'cic_contact_connected',
		[
			'at'  => time(),
			'how' => $how,
			'by'  => $by,
		]
	);
	delete_post_meta( $cid, 'cic_contact_maybe' );
	cic_contact_drop_maybe( $uid );
	cic_log( 'contact_connected', $cid, $c['name'] . ' → ' . $u->user_email . ' (' . $label[ $how ] . ')', $by );
	return true;
}

/** While connected, the Contact's copy of the account's values is brought up to date. */
function cic_contact_sync( int $cid ): void {
	$uid = (int) get_post_meta( $cid, 'cic_contact_user', true );
	$u   = $uid ? get_userdata( $uid ) : false;
	if ( ! $u || 'ci_contact' !== get_post_type( $cid ) ) {
		return;
	}
	cic_contact_copy( $cid, cic_contact_account_values( $u ) );
}

/**
 * The fields staff can't change on this Contact: the ones its account supplies (cic_contact_account_values()), or
 * none when it isn't connected. An account that no longer exists locks them all, to be safe.
 */
function cic_contact_locked( int $cid ): array {
	$uid = (int) get_post_meta( $cid, 'cic_contact_user', true );
	if ( ! $uid ) {
		return [];
	}
	$u = get_userdata( $uid );
	return $u ? array_keys( cic_contact_account_values( $u ) ) : CIC_CONTACT_ACCOUNT_FIELDS;
}

/** Adds a Contact connected by matching email to the list staff are told about on the Contacts list. */
function cic_contact_tell( int $cid ): void {
	$told = array_values( array_map( 'intval', (array) get_option( 'cic_contact_told', [] ) ) );
	if ( ! in_array( $cid, $told, true ) ) {
		$told[] = $cid;
		update_option( 'cic_contact_told', $told, false );
	}
}

/** Suggests an account to staff on an unconnected Contact, unless staff said it isn't this person. */
function cic_contact_add_maybe( int $cid, int $uid ): void {
	$c = cic_contact_get( $cid );
	if ( ! $c || $c['user'] || in_array( $uid, $c['not'], true ) || in_array( $uid, $c['maybe'], true ) ) {
		return;
	}
	$maybe   = $c['maybe'];
	$maybe[] = $uid;
	update_post_meta( $cid, 'cic_contact_maybe', $maybe );
}

/** Takes an account out of every Contact's suggestions (it connected, or it is gone). */
function cic_contact_drop_maybe( int $uid ): void {
	$ids = get_posts(
		[
			'post_type'   => 'ci_contact',
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => 'cic_contact_maybe', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		]
	);
	foreach ( $ids as $id ) {
		$maybe = cic_contact_get( (int) $id )['maybe'];
		if ( in_array( $uid, $maybe, true ) ) {
			$left = array_values( array_diff( $maybe, [ $uid ] ) );
			if ( $left ) {
				update_post_meta( (int) $id, 'cic_contact_maybe', $left );
			} else {
				delete_post_meta( (int) $id, 'cic_contact_maybe' );
			}
		}
	}
}

/**
 * The Contact that invited this account: the one whose cic_contact_invite is the invitation (a cic_invites row) the
 * account joined with, as long as it isn't connected and isn't in the trash. 0 when none.
 */
function cic_contact_for_invite( int $uid ): int {
	global $wpdb;
	if ( $uid < 1 ) {
		return 0;
	}
	$tb  = cic_acct_tables()['invites'];
	$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $tb WHERE user_id = %d", $uid ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( ! $ids ) {
		return 0;
	}
	$found = get_posts(
		[
			'post_type'   => 'ci_contact',
			'post_status' => array_values( array_diff( array_keys( get_post_stati() ), [ 'trash', 'auto-draft' ] ) ),
			'numberposts' => 1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'AND',
				[
					'key'     => 'cic_contact_invite',
					'value'   => $ids,
					'compare' => 'IN',
				],
				[
					'key'     => 'cic_contact_user',
					'compare' => 'NOT EXISTS',
				],
			],
		]
	);
	return $found ? (int) $found[0] : 0;
}

/**
 * Finds the Contact for an account that may now be connectable: by its invitation, then by exact email (connects and
 * tells staff), then near matches (suggested on the Contact). Nothing for an account already connected.
 */
function cic_contact_match_account( int $uid ): void {
	$u = get_userdata( $uid );
	if ( ! $u || cic_contact_ids_for_user( $uid ) || cic_contact_is_student_user( $u ) || user_can( $u, 'manage_options' ) || 'approved' !== cic_user_status( $u ) ) {
		return;
	}
	$cid = cic_contact_for_invite( $uid );
	if ( $cid && true === cic_contact_connect( $cid, $uid, 'invitation', 0 ) ) {
		return;
	}
	$cid = cic_contact_by_email( (string) $u->user_email );
	if ( $cid && true === cic_contact_connect( $cid, $uid, 'email', 0 ) ) {
		cic_contact_tell( $cid );
		return;
	}
	// Near: every unconnected Contact is compared in PHP, so dotted, tagged and mistyped emails are found too.
	$open = get_posts(
		[
			'post_type'   => 'ci_contact',
			'post_status' => array_values( array_diff( array_keys( get_post_stati() ), [ 'trash', 'auto-draft' ] ) ),
			'numberposts' => -1,
			'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'     => 'cic_contact_user',
					'compare' => 'NOT EXISTS',
				],
			],
		]
	);
	$acct = [
		'name'  => $u->display_name,
		'email' => $u->user_email,
	];
	foreach ( $open as $p ) {
		$c = [
			'name'  => $p->post_title,
			'email' => (string) get_post_meta( $p->ID, 'cic_contact_email', true ),
		];
		if ( cic_contact_is_near( $c, $acct ) ) {
			cic_contact_add_maybe( (int) $p->ID, $uid );
		}
	}
}

/** After a staff save: the account with the Contact's email connects (and staff are told); near accounts are suggested. */
function cic_contact_match_contact( $cid ): void {
	$cid = (int) $cid;
	$c   = cic_contact_get( $cid );
	if ( ! $c || $c['user'] || 'trash' === get_post_status( $cid ) ) {
		return;
	}
	if ( '' !== $c['email'] ) {
		$u = get_user_by( 'email', $c['email'] );
		if ( $u && cic_contact_email_key( (string) $u->user_email ) === $c['email'] && true === cic_contact_connect( $cid, (int) $u->ID, 'email', 0 ) ) {
			cic_contact_tell( $cid );
			return;
		}
	}
	// Candidates: accounts whose email holds the local part (as typed, and without dots or a +tag), and those with the name.
	$found = [];
	$local = '' !== $c['email'] ? explode( '+', explode( '@', $c['email'], 2 )[0], 2 )[0] : '';
	foreach ( array_unique( array_filter( [ $local, str_replace( '.', '', $local ) ] ) ) as $part ) {
		$found = array_merge(
			$found,
			get_users(
				[
					'search'         => '*' . $part . '*',
					'search_columns' => [ 'user_email' ],
					'fields'         => 'ID',
					'number'         => 50,
				]
			)
		);
	}
	if ( '' !== trim( $c['name'] ) ) {
		$found = array_merge(
			$found,
			get_users(
				[
					'search'         => trim( $c['name'] ),
					'search_columns' => [ 'display_name' ],
					'fields'         => 'ID',
					'number'         => 50,
				]
			)
		);
	}
	foreach ( array_unique( array_map( 'intval', $found ) ) as $uid ) {
		$u = get_userdata( $uid );
		if ( ! $u ) {
			continue;
		}
		$acct = [
			'name'  => $u->display_name,
			'email' => $u->user_email,
		];
		if ( cic_contact_is_near( $c, $acct ) && true === cic_contact_can_connect( $cid, $u ) ) {
			cic_contact_add_maybe( $cid, $uid );
		}
	}
}
add_action( 'cic_contact_saved', 'cic_contact_match_contact' );

/**
 * A role change (approval, the June conversion, staff): a connected account syncs, any other is matched. An account
 * that has become an Administrator is disconnected instead, as a deleted one is: Administrators are never connected.
 */
function cic_contact_role_set( $uid ): void {
	$uid = (int) $uid;
	if ( user_can( $uid, 'manage_options' ) ) {
		cic_contact_disconnect( $uid );
		return;
	}
	$cid = cic_contact_for_user( $uid );
	if ( $cid ) {
		cic_contact_sync( $cid );
		return;
	}
	cic_contact_match_account( $uid );
}
add_action( 'set_user_role', 'cic_contact_role_set' );

/** A profile update: a connected account syncs; any other is matched again when its email changed. */
function cic_contact_profile_updated( $uid, $old = null ): void {
	$uid = (int) $uid;
	$cid = cic_contact_for_user( $uid );
	if ( $cid ) {
		cic_contact_sync( $cid );
		return;
	}
	$u = get_userdata( $uid );
	if ( $u && $old instanceof WP_User && strtolower( (string) $u->user_email ) !== strtolower( (string) $old->user_email ) ) {
		cic_contact_match_account( $uid );
	}
}
add_action( 'profile_update', 'cic_contact_profile_updated', 10, 2 );

/** A change to one of the account's profile fields kept in user meta syncs its Contact. */
function cic_contact_meta_changed( $mid, $uid, $key ): void {
	if ( ! in_array( $key, [ 'cic_title', 'cic_profile', 'cic_org', 'cic_alum_year', 'cic_alum_program' ], true ) ) {
		return;
	}
	$cid = cic_contact_for_user( (int) $uid );
	if ( $cid ) {
		cic_contact_sync( $cid );
	}
}
add_action( 'updated_user_meta', 'cic_contact_meta_changed', 10, 3 );
add_action( 'added_user_meta', 'cic_contact_meta_changed', 10, 3 );
add_action( 'deleted_user_meta', 'cic_contact_meta_changed', 10, 3 );

/**
 * Every Contact connected to this account, whatever its status, the trash included: a trashed Contact can be restored,
 * so it still holds its account. cic_contact_for_user() leaves the trash out.
 */
function cic_contact_ids_for_user( int $uid ): array {
	if ( $uid < 1 ) {
		return [];
	}
	return array_map(
		'intval',
		get_posts(
			[
				'post_type'   => 'ci_contact',
				'post_status' => array_keys( get_post_stati() ),
				'numberposts' => -1,
				'fields'      => 'ids',
				'orderby'     => 'ID',
				'order'       => 'ASC',
				'meta_key'    => 'cic_contact_user', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $uid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			]
		)
	);
}

/**
 * Disconnects every Contact of this account, the trash included: each keeps every value and loses cic_contact_user and
 * cic_contact_connected. No Contact is deleted and nothing is logged. The account leaves every Contact's suggestions.
 */
function cic_contact_disconnect( int $uid ): void {
	foreach ( cic_contact_ids_for_user( $uid ) as $cid ) {
		delete_post_meta( $cid, 'cic_contact_user' );
		delete_post_meta( $cid, 'cic_contact_connected' );
	}
	cic_contact_drop_maybe( $uid );
}

/**
 * A deleted account: its Contacts (the trash included) keep every value and are no longer connected. None is deleted.
 * Run on delete_user, before WordPress deletes the account's meta one key at a time: still connected then, each
 * deleted_user_meta would sync the emptied values into the Contact. deleted_user runs it again, finding nothing.
 */
function cic_contact_user_deleted( $uid ): void {
	cic_contact_disconnect( (int) $uid );
}
add_action( 'delete_user', 'cic_contact_user_deleted' );
add_action( 'deleted_user', 'cic_contact_user_deleted' );

/** Handler for "Connect" on a near match in the Account box: staff confirm the account (how: confirmed). */
function cic_contact_connect_post(): void {
	$cid = absint( $_REQUEST['cid'] ?? 0 );
	$uid = absint( $_REQUEST['uid'] ?? 0 );
	check_admin_referer( 'cic_contact_connect_' . $cid );
	if ( ! current_user_can( 'edit_post', $cid ) || 'ci_contact' !== get_post_type( $cid ) ) {
		wp_die( 'Sorry, you are not allowed to do that.', 403 );
	}
	$r = cic_contact_connect( $cid, $uid, 'confirmed', get_current_user_id() );
	if ( is_wp_error( $r ) ) {
		cic_flash( false, $r->get_error_message() );
	} else {
		$u = get_userdata( $uid );
		cic_flash( true, 'Connected to ' . $u->display_name . '’s account.' );
	}
	cic_flash_back();
}
add_action( 'admin_post_cic_contact_connect', 'cic_contact_connect_post' );

/** Handler for "Not this person": the account is no longer suggested for this Contact, and never will be again. */
function cic_contact_not_post(): void {
	$cid = absint( $_REQUEST['cid'] ?? 0 );
	$uid = absint( $_REQUEST['uid'] ?? 0 );
	check_admin_referer( 'cic_contact_not_' . $cid );
	if ( ! current_user_can( 'edit_post', $cid ) || 'ci_contact' !== get_post_type( $cid ) ) {
		wp_die( 'Sorry, you are not allowed to do that.', 403 );
	}
	$c = cic_contact_get( $cid );
	if ( $uid && ! in_array( $uid, $c['not'], true ) ) {
		$not   = $c['not'];
		$not[] = $uid;
		update_post_meta( $cid, 'cic_contact_not', $not );
	}
	$left = array_values( array_diff( $c['maybe'], [ $uid ] ) );
	if ( $left ) {
		update_post_meta( $cid, 'cic_contact_maybe', $left );
	} else {
		delete_post_meta( $cid, 'cic_contact_maybe' );
	}
	cic_flash( true, 'That account won’t be suggested for this Contact again.' );
	cic_flash_back();
}
add_action( 'admin_post_cic_contact_not', 'cic_contact_not_post' );

/** Handler for "Got it" on the Contacts list's notice: staff have seen the Contacts connected by matching email. */
function cic_contact_told_seen_post(): void {
	check_admin_referer( 'cic_contact_told' );
	if ( ! cic_rel_can() ) {
		wp_die( 'Sorry, you are not allowed to do that.', 403 );
	}
	delete_option( 'cic_contact_told' );
	cic_flash( true, 'Saved.' );
	cic_flash_back();
}
add_action( 'admin_post_cic_contact_told_seen', 'cic_contact_told_seen_post' );

/**
 * Handler for "Invite to sign up" in the Account box: sends the existing invitation email (invite_join) to the Contact's
 * email, as the signed-in staff member, and keeps the invitation on the Contact so the account that joins with it
 * connects (how: invitation). Refused when the Contact or its email already has an account.
 */
function cic_contact_invite_post(): void {
	$cid = absint( $_REQUEST['cid'] ?? 0 );
	check_admin_referer( 'cic_contact_invite_' . $cid );
	if ( ! current_user_can( 'edit_post', $cid ) || 'ci_contact' !== get_post_type( $cid ) ) {
		wp_die( 'Sorry, you are not allowed to do that.', 403 );
	}
	$c     = cic_contact_get( $cid );
	$email = $c ? $c['email'] : '';
	$role  = sanitize_key( (string) wp_unslash( $_REQUEST['role'] ?? '' ) );
	if ( ! $c || $c['user'] ) {
		cic_flash( false, 'This Contact is already connected to an account.' );
	} elseif ( '' === $email ) {
		cic_flash( false, 'Add an email to this Contact first.' );
	} elseif ( get_user_by( 'email', $email ) ) {
		cic_flash( false, $email . ' already has an account.' );
	} elseif ( ! in_array( $role, [ 'alumni', 'employer', 'community' ], true ) ) {
		cic_flash( false, 'Choose the kind of account to invite them to.' );
	} else {
		$r = cic_invite_send( get_current_user_id(), $email, $role );
		if ( is_wp_error( $r ) ) {
			cic_flash( false, $r->get_error_message() );
		} else {
			global $wpdb;
			$tb = cic_acct_tables()['invites'];
			// cic_invite_send() returns no row ID: the newest row for this email is the one it just wrote
			$row = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $tb WHERE email = %s ORDER BY id DESC LIMIT 1", $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $row ) {
				update_post_meta( $cid, 'cic_contact_invite', $row );
			}
			cic_log( 'contact_invited', $cid, $email, get_current_user_id() );
			cic_flash( true, 'Invitation sent to ' . $email . '.' );
		}
	}
	cic_flash_back();
}
add_action( 'admin_post_cic_contact_invite', 'cic_contact_invite_post' );
