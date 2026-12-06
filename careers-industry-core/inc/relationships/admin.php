<?php
/**
 * Relationships: Settings › Relationships (the switch) and the Manage relationships section of Settings › Permissions.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Handler for the switch on Settings › Relationships. */
function cic_rel_settings_save() {
	if ( empty( $_POST['cic_rel_settings_do'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'cic_rel_settings' );
	$on = ! empty( $_POST['cic_rel_on'] );
	if ( cic_rel_on() !== $on ) {
		update_option( 'cic_rel_on', $on ? '1' : '0', false );
		cic_log( 'rel_switch', 0, $on ? 'on' : 'off' );
	}
	cic_flash( true, 'Saved.' );
	cic_flash_back();
}
add_action( 'admin_init', 'cic_rel_settings_save' );

/** Handler for Manage relationships on Settings › Permissions. */
function cic_rel_perm_save() {
	if ( empty( $_POST['cic_rel_perm_do'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'cic_rel_perm' );
	if ( ! cic_rel_on() ) {
		return;
	}
	$ticked = array_map( 'absint', (array) wp_unslash( $_POST['cic_rel_manage'] ?? [] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value goes through absint()
	foreach ( cic_rel_admins() as $u ) {
		cic_rel_set_permission( $u->ID, in_array( (int) $u->ID, $ticked, true ) );
	}
	cic_flash( true, 'Saved.' );
	cic_flash_back();
}
add_action( 'admin_init', 'cic_rel_perm_save' );

/** Every Administrator, by name. */
function cic_rel_admins() {
	return get_users(
		[
			'capability' => 'manage_options',
			'orderby'    => 'display_name',
			'order'      => 'ASC',
		]
	);
}

/** Settings › Relationships. */
function cic_rel_settings_page() {
	echo '<form method="post"><table class="form-table" role="presentation"><tr><th scope="row">Relationships</th><td>';
	wp_nonce_field( 'cic_rel_settings' );
	echo '<input type="hidden" name="cic_rel_settings_do" value="1">';
	echo '<label><input type="checkbox" name="cic_rel_on" value="1"' . checked( cic_rel_on(), true, false ) . '> Turn on relationships</label>';
	echo '<p class="description">Relationship on Organizations, and everything later phases add. Only people given Manage relationships in Permissions see it.</p>';
	echo '</td></tr></table>';
	submit_button( 'Save' );
	echo '</form>';
}

/** The Manage relationships section at the end of Settings › Permissions. Nothing when the module is off. */
function cic_rel_perm_section() {
	if ( ! cic_rel_on() ) {
		return;
	}
	echo '<h2 class="title">Manage relationships</h2>';
	echo '<p class="description" style="max-width:820px">Who sees each Organization’s Relationship. Only the Administrators checked here have it; being an Administrator isn’t enough.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'cic_rel_perm' );
	echo '<input type="hidden" name="cic_rel_perm_do" value="1"><ul style="list-style:none;padding-left:0">';
	foreach ( cic_rel_admins() as $u ) {
		echo '<li><label><input type="checkbox" name="cic_rel_manage[]" value="' . (int) $u->ID . '"' . checked( get_user_meta( $u->ID, 'cic_rel_manage', true ) === '1', true, false ) . '> ' . esc_html( $u->display_name ) . ' <span class="description">' . esc_html( $u->user_email ) . '</span></label></li>';
	}
	echo '</ul><p><button class="button button-primary">Save</button></p></form>';
}
