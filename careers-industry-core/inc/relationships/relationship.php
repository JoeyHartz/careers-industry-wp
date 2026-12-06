<?php
/**
 * Relationships: each Organization's Relationship (Prospect, Engaged, Partner, Dormant), staff-only.
 *
 * Stored as post meta cic_relationship on the ci_org post. Partner comes from the Partnership level (cic_org_level),
 * never from a staff choice. These rules run whether the module is on or off: the switch hides the screens, not the
 * data, so turning it off can't make a Prospect public. Every change of the stored value goes through cic_rel_set().
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The Relationships an Organization can have, in the order staff see them. */
const CIC_REL_VALUES = [
	'prospect' => 'Prospect',
	'engaged'  => 'Engaged',
	'partner'  => 'Partner',
	'dormant'  => 'Dormant',
];

/**
 * The read rule: with a Partnership level it is Partner, whatever is stored. Without one, the stored value, except that
 * a stored Partner or anything unknown reads as Engaged.
 */
function cic_rel_resolve( string $stored, string $level ): string {
	if ( '' !== $level ) {
		return 'partner';
	}
	return isset( CIC_REL_VALUES[ $stored ] ) && 'partner' !== $stored ? $stored : 'engaged';
}

/**
 * The value to store for a staff choice: Partner when the Organization has a Partnership level; '' (refused: keep what
 * is stored) for Partner, an unknown value, or Prospect for an Organization with Members; otherwise the choice.
 */
function cic_rel_clean_choice( string $choice, string $level, int $members ): string {
	if ( '' !== $level ) {
		return 'partner';
	}
	if ( 'partner' === $choice || ! isset( CIC_REL_VALUES[ $choice ] ) || ( 'prospect' === $choice && $members > 0 ) ) {
		return '';
	}
	return $choice;
}

/** An Organization's Relationship, as staff see it. */
function cic_org_relationship( int $oid ): string {
	return cic_rel_resolve( (string) get_post_meta( $oid, 'cic_relationship', true ), (string) get_post_meta( $oid, 'cic_org_level', true ) );
}

/** Whether an Organization is a Prospect (kept off every public page). */
function cic_org_is_prospect( int $oid ): bool {
	return 'prospect' === cic_org_relationship( $oid );
}

/**
 * Store an Organization's Relationship. Nothing happens (false) for a post that isn't an Organization, a value that
 * isn't a Relationship, or the value already stored. Logs the change; entering or leaving Prospect clears the site data
 * (and so the Expo's front cache) and the page snapshots that list Organizations.
 */
function cic_rel_set( int $oid, string $value ): bool {
	if ( 'ci_org' !== get_post_type( $oid ) || ! isset( CIC_REL_VALUES[ $value ] ) ) {
		return false;
	}
	$old = (string) get_post_meta( $oid, 'cic_relationship', true );
	if ( $old === $value ) {
		return false;
	}
	update_post_meta( $oid, 'cic_relationship', $value );
	cic_log( 'org_relationship', $oid, cic_ptitle( $oid ) . ': ' . ( '' === $old ? 'none' : $old ) . ' → ' . $value );
	if ( 'prospect' === $old || 'prospect' === $value ) {
		cic_bust_site_data();
		do_action( 'cic_snapshots_stale', [ 'employers', 'community', 'home', 'pathways' ] );
	}
	return true;
}

/**
 * Organizations being deleted for good: their meta goes row by row, and a level deleted then mustn't write a
 * Relationship back.
 */
function cic_rel_deleting( int $oid, bool $mark = false ): bool {
	static $ids = [];
	if ( $mark ) {
		$ids[ $oid ] = true;
	}
	return isset( $ids[ $oid ] );
}
add_action(
	'before_delete_post',
	function ( $id ) {
		if ( 'ci_org' === get_post_type( $id ) ) {
			cic_rel_deleting( (int) $id, true );
		}
	}
);

/** A Partnership level added or changed: Partner. Emptied: a stored Partner becomes Engaged. */
function cic_rel_level_changed( $mid, $oid, $key, $value ) {
	$oid = (int) $oid;
	if ( 'cic_org_level' !== $key || 'ci_org' !== get_post_type( $oid ) ) {
		return;
	}
	if ( '' !== (string) $value ) {
		cic_rel_set( $oid, 'partner' );
	} elseif ( 'partner' === get_post_meta( $oid, 'cic_relationship', true ) ) {
		cic_rel_set( $oid, 'engaged' );
	}
}
add_action( 'added_post_meta', 'cic_rel_level_changed', 10, 4 );
add_action( 'updated_post_meta', 'cic_rel_level_changed', 10, 4 );

/** A Partnership level deleted: a stored Partner becomes Engaged (not while the Organization itself is being deleted). */
function cic_rel_level_deleted( $mids, $oid, $key, $value ) {
	$oid = (int) $oid;
	if ( 'cic_org_level' !== $key || 'ci_org' !== get_post_type( $oid ) || cic_rel_deleting( $oid ) ) {
		return;
	}
	if ( 'partner' === get_post_meta( $oid, 'cic_relationship', true ) ) {
		cic_rel_set( $oid, 'engaged' );
	}
}
add_action( 'deleted_post_meta', 'cic_rel_level_deleted', 10, 4 );

/** Someone became a Member (user meta cic_org, however it was written): a Prospect becomes Engaged. Dormant stays Dormant. */
function cic_rel_member_joined( $mid, $uid, $key, $value ) {
	$oid = (int) $value;
	if ( 'cic_org' !== $key || ! $oid || 'ci_org' !== get_post_type( $oid ) ) {
		return;
	}
	if ( 'prospect' === cic_org_relationship( $oid ) ) {
		cic_rel_set( $oid, 'engaged' );
	}
}
add_action( 'added_user_meta', 'cic_rel_member_joined', 10, 4 );
add_action( 'updated_user_meta', 'cic_rel_member_joined', 10, 4 );

/**
 * An Organization saved with no Relationship stored becomes Engaged: one made in code (cic_org_create()) or on the
 * Add organization screen by someone without Manage relationships. At 20, after the screen's own saves (a level saved
 * at 10 has made it Partner already). The auto-draft the Add screen opens waits for its first real save.
 */
function cic_rel_default( $oid, $post = null ) {
	$oid = (int) $oid;
	if ( 'auto-draft' === get_post_status( $oid ) ) {
		return;
	}
	if ( '' === get_post_meta( $oid, 'cic_relationship', true ) ) {
		cic_rel_set( $oid, 'engaged' );
	}
}
add_action( 'save_post_ci_org', 'cic_rel_default', 20 );

/**
 * Once: every Organization of any status (drafts and the trash too) with no Relationship gets Partner if it has a
 * Partnership level, else Engaged. Written directly, with one activity log row for the lot. Runs on plugins_loaded and
 * from cic_activate().
 */
function cic_rel_upgrade(): void {
	global $wpdb;
	if ( (int) get_option( 'cic_rel_v', 0 ) >= 1 ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- once; every status, before post statuses are registered
	$ids = array_map( 'intval', (array) $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ci_org' AND ID NOT IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'cic_relationship' )" ) );
	foreach ( $ids as $oid ) {
		update_post_meta( $oid, 'cic_relationship', '' !== (string) get_post_meta( $oid, 'cic_org_level', true ) ? 'partner' : 'engaged' );
	}
	if ( $ids ) {
		cic_log( 'rel_upgrade', 0, count( $ids ) . ( 1 === count( $ids ) ? ' organization' : ' organizations' ), 0 );
	}
	update_option( 'cic_rel_v', 1 );
}
add_action( 'plugins_loaded', 'cic_rel_upgrade', 8 );
