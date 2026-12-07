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

/** The Relationship box on the Organization edit screen, for people with Manage relationships only. */
function cic_rel_box_add() {
	if ( ! cic_rel_can() ) {
		return;
	}
	add_meta_box( 'cic-rel', 'Relationship', 'cic_rel_box', 'ci_org', 'side', 'default' );
}
add_action( 'add_meta_boxes_ci_org', 'cic_rel_box_add' );

/** The Tasks box on the Event edit screen, for people with Manage relationships only. It only lists; tasks are added and changed in My tasks. */
function cic_task_event_box_add() {
	if ( ! cic_rel_can() ) {
		return;
	}
	add_meta_box( 'cic-tasks', 'Tasks', 'cic_task_event_box', 'ci_event', 'side', 'default' );
}
add_action( 'add_meta_boxes_ci_event', 'cic_task_event_box_add' );

/**
 * What the Tasks box shows: the Event's open tasks (title, due line, who it is assigned to), or "No tasks for this Event yet.",
 * and a link to My tasks filtered to this Event. Everything is escaped.
 */
function cic_task_event_box( $post ) {
	$id    = (int) $post->ID;
	$today = wp_date( 'Y-m-d' );
	$open  = $id ? cic_task_list( [ 'event' => $id ] )['open'] : [];
	if ( ! $open ) {
		echo '<p>No tasks for this Event yet.</p>';
	} else {
		echo '<ul>';
		foreach ( $open as $t ) {
			echo '<li><strong>' . esc_html( $t['title'] ) . '</strong><br>' . esc_html( cic_task_due_line( $t['due'], 'open', '', $today ) . '. Assigned to ' . $t['ownerName'] ) . '</li>';
		}
		echo '</ul>';
	}
	if ( $id ) {
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=cic-relationships&tab=tasks&event=' . $id ) ) . '">Add and change tasks in My tasks</a></p>';
	}
}

/** What the box shows: a select of Prospect, Engaged and Dormant, or the Partner line when there is a Partnership level. */
function cic_rel_box( $post ) {
	$oid     = (int) $post->ID;
	$level   = (string) get_post_meta( $oid, 'cic_org_level', true );
	$members = $oid ? count( cic_org_members( $oid ) ) : 0;
	wp_nonce_field( 'cic_rel_save', 'cic_rel_nonce' );
	if ( '' !== $level ) {
		echo '<p>Partner, because it has a Partnership level.</p>';
		return;
	}
	$now = cic_org_relationship( $oid );
	echo '<p><label class="screen-reader-text" for="cic-relationship">Relationship</label><select name="cic_relationship" id="cic-relationship">';
	foreach ( CIC_REL_VALUES as $k => $label ) {
		if ( 'partner' === $k || ( 'prospect' === $k && $members > 0 ) ) {
			continue;
		}
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $now, $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></p><p class="description">Prospects are never shown on the site, even when Listed or In the Strip.';
	if ( $members > 0 ) {
		echo ' ' . esc_html( 'It has Members, so it can’t be a Prospect.' );
	}
	echo '</p>';
}

/**
 * Save the box. At priority 5, before the Organization box's own save (10), so the level it judges against is the one
 * about to be saved. Forged or unfit choices change nothing.
 */
function cic_rel_box_save( $post_id ) {
	$post_id = (int) $post_id;
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['cic_rel_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cic_rel_nonce'] ) ), 'cic_rel_save' ) || ! cic_rel_can() ) {
		return;
	}
	$level = (string) get_post_meta( $post_id, 'cic_org_level', true );
	if ( isset( $_POST['cic_org_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cic_org_nonce'] ) ), 'cic_org_save' ) ) {
		$posted = sanitize_text_field( wp_unslash( $_POST['cic_org_level'] ?? '' ) );
		$type   = sanitize_key( wp_unslash( $_POST['cic_type'] ?? '' ) );
		$level  = 'community' !== $type && in_array( $posted, CIC_ORG_LEVELS, true ) ? $posted : '';
	}
	$choice = cic_rel_clean_choice( sanitize_key( wp_unslash( $_POST['cic_relationship'] ?? '' ) ), $level, count( cic_org_members( $post_id ) ) );
	if ( '' !== $choice ) {
		cic_rel_set( $post_id, $choice );
	}
}
add_action( 'save_post_ci_org', 'cic_rel_box_save', 5 );
