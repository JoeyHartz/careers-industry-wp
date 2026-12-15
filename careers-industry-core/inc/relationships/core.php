<?php
/**
 * Relationships: the module's switch and the Manage relationships permission.
 *
 * Staff are Administrators and cic_can() says yes to every Administrator, so Manage relationships can't be a cic_can()
 * feature: it is its own user meta, and cic_rel_can() does not short-circuit for Administrators.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Whether the module's screens are on. On unless Organizations › Settings turned it off. */
function cic_rel_on() {
	return get_option( 'cic_rel_on', '1' ) !== '0';
}

/** Whether a person (0 is whoever is signed in) has Manage relationships: the module is on, they are an Administrator and were given it. */
function cic_rel_can( $uid = 0 ) {
	$uid = $uid ? (int) $uid : get_current_user_id();
	return $uid > 0 && cic_rel_on() && user_can( $uid, 'manage_options' ) && get_user_meta( $uid, 'cic_rel_manage', true ) === '1';
}

/**
 * Give or take away Manage relationships. Only an Administrator can hold it. Logs only a real change.
 *
 * @return bool Whether it changed.
 */
function cic_rel_set_permission( $uid, $give ) {
	$uid = (int) $uid;
	if ( $uid < 1 || ! user_can( $uid, 'manage_options' ) ) {
		return false;
	}
	$has = get_user_meta( $uid, 'cic_rel_manage', true ) === '1';
	if ( (bool) $give === $has ) {
		return false;
	}
	if ( $give ) {
		update_user_meta( $uid, 'cic_rel_manage', '1' );
	} else {
		delete_user_meta( $uid, 'cic_rel_manage' ); // taken away keeps no key
	}
	cic_log( 'rel_permission', $uid, $give ? 'given' : 'taken away' );
	return true;
}

/**
 * Someone stopped being an Administrator (their role was set to another or removed): Manage relationships goes too, so
 * making them an Administrator again doesn't hand it back. Logged as taken away; nothing happens for anyone who still
 * has manage_options or never had it.
 */
function cic_rel_role_changed( $uid ) {
	$uid = (int) $uid;
	if ( $uid < 1 || get_user_meta( $uid, 'cic_rel_manage', true ) !== '1' || user_can( $uid, 'manage_options' ) ) {
		return;
	}
	delete_user_meta( $uid, 'cic_rel_manage' );
	cic_log( 'rel_permission', $uid, 'taken away' );
}
add_action( 'set_user_role', 'cic_rel_role_changed' );
add_action( 'remove_user_role', 'cic_rel_role_changed' );
