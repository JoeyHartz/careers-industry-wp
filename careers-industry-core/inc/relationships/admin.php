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

/**
 * The Plan box on the Event edit screen (box cic-tasks, phase 6's Tasks box), for people with Manage relationships
 * only. It starts a plan from a template when the Event is saved and lists the plan and the Event's other tasks; tasks
 * are changed in My tasks.
 */
function cic_task_event_box_add() {
	if ( ! cic_rel_can() ) {
		return;
	}
	add_meta_box( 'cic-tasks', 'Plan', 'cic_plan_box', 'ci_event', 'side', 'default' );
}
add_action( 'add_meta_boxes_ci_event', 'cic_task_event_box_add' );

/**
 * The plan steps of an Event or Expo ($kind event or expo) as task rows (cic_task_row()), open and done however long
 * ago, in the order they were made (step order).
 */
function cic_plan_step_rows( string $kind, int $id ): array {
	$ids = get_posts(
		[
			'post_type'   => 'ci_task',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'   => 'cic_task_' . $kind,
					'value' => $id,
				],
				[
					'key'     => 'cic_task_tpl',
					'compare' => 'EXISTS',
				],
			],
		]
	);
	_prime_post_caches( $ids, false, true ); // the tasks and their meta in two queries, not several per row
	return array_values( array_filter( array_map( fn( $t ) => cic_task_row( (int) $t ), $ids ) ) );
}

/**
 * The plan of an Event or Expo ($kind event or expo), as the Plan box and the Expo's Plan section show it: with a
 * plan, "Plan from {template}" and its steps (title; due line, or "Done {date}"; "Ticked by the site" when the site
 * ticked it; who it is assigned to); then the open tasks about it that aren't steps, under "Other tasks"; with a plan
 * and no date, "Due dates are set when the Event has a date." (or Expo); and a link to My tasks filtered to it. Every
 * title and name is escaped.
 */
function cic_plan_lines( string $kind, int $id ) {
	$today  = wp_date( 'Y-m-d' );
	$noun   = 'event' === $kind ? 'Event' : 'Expo';
	$steps  = cic_plan_of( $kind, $id ) ? cic_plan_step_rows( $kind, $id ) : [];
	$others = array_values( array_filter( cic_task_list( [ $kind => $id ] )['open'], fn( $t ) => null === $t['plan'] ) );
	$line   = function ( array $t ) use ( $today ) {
		$bits = [ cic_task_due_line( $t['due'], $t['status'], $t['doneOn'], $today ) ];
		if ( $t['auto'] ) {
			$bits[] = 'Ticked by the site';
		}
		$bits[] = 'Assigned to ' . $t['ownerName'];
		echo '<li><strong>' . esc_html( $t['title'] ) . '</strong><br>' . esc_html( implode( '. ', $bits ) ) . '</li>';
	};
	if ( $steps ) {
		echo '<p><strong>' . esc_html( 'Plan from ' . $steps[0]['plan']['templateName'] ) . '</strong></p><ul class="cic-plan-steps">';
		array_map( $line, $steps );
		echo '</ul>';
	}
	if ( $others ) {
		echo '<p><strong>Other tasks</strong></p><ul class="cic-plan-others">';
		array_map( $line, $others );
		echo '</ul>';
	}
	if ( $steps && '' === cic_plan_event_day( $kind, $id ) ) {
		echo '<p class="description">' . esc_html( 'Due dates are set when the ' . $noun . ' has a date.' ) . '</p>';
	}
	echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=cic-relationships&tab=tasks&' . $kind . '=' . $id ) ) . '">' . esc_html( $steps ? 'Change the plan in My tasks' : 'Add and change tasks in My tasks' ) . '</a></p>';
}

/**
 * The template select of a plan not yet started: "No plan" first when $none, then every template ($sel selected); or,
 * with no templates, "No plan templates yet. Make one under Relationships › Plan templates." with the link. $id is
 * the select's id. Returns whether it drew the select.
 */
function cic_plan_select( string $id, int $sel, bool $none ): bool {
	$tpls = cic_plan_templates();
	if ( ! $tpls ) {
		echo '<p>No plan templates yet. Make one under <a href="' . esc_url( admin_url( 'admin.php?page=cic-relationships&tab=plans' ) ) . '">Relationships › Plan templates</a>.</p>';
		return false;
	}
	echo '<p><label for="' . esc_attr( $id ) . '">Start a plan from a template</label><br><select name="cic_plan_tpl" id="' . esc_attr( $id ) . '">';
	if ( $none ) {
		echo '<option value="0">No plan</option>';
	}
	foreach ( $tpls as $t ) {
		echo '<option value="' . (int) $t['id'] . '"' . selected( $sel, $t['id'], false ) . '>' . esc_html( $t['title'] ) . '</option>';
	}
	echo '</select></p>';
	return true;
}

/**
 * What the Plan box shows. With no plan: the template select ("No plan" first) and "The steps are added when you save
 * the Event.", preselecting, on a draft in a Series (cic_ev_series), a template so a duplicate starts where the
 * original did: the plan's template of the Event it was duplicated from (_cic_ev_dup_of), while that Event is still in
 * the Series and not in the Trash; else that of the first other Event of the Series (earliest first) that has a plan.
 * Nothing is preselected once staff saved it with "No plan" over that preselect (_cic_plan_declined); the hidden
 * cic_plan_offered says what was preselected. Then cic_plan_lines().
 */
function cic_plan_box( $post ) {
	$id = (int) $post->ID;
	if ( ! cic_plan_of( 'event', $id ) ) {
		$sel    = 0;
		$series = (string) get_post_meta( $id, 'cic_ev_series', true );
		if ( '' !== $series && in_array( get_post_status( $id ), [ 'draft', 'auto-draft' ], true ) && '1' !== get_post_meta( $id, '_cic_plan_declined', true ) ) {
			$dup = (int) get_post_meta( $id, '_cic_ev_dup_of', true );
			$tpl = $dup && 'trash' !== get_post_status( $dup ) && (string) get_post_meta( $dup, 'cic_ev_series', true ) === $series ? cic_plan_of( 'event', $dup ) : 0;
			if ( $tpl && cic_plan_template( $tpl ) ) {
				$sel = $tpl;
			}
			foreach ( $sel ? [] : cic_event_series_members( $series, $id ) as $m ) {
				$tpl = cic_plan_of( 'event', (int) $m->ID );
				if ( $tpl && cic_plan_template( $tpl ) ) {
					$sel = $tpl;
					break;
				}
			}
		}
		wp_nonce_field( 'cic_plan_box', 'cic_plan_box_nonce' );
		echo '<input type="hidden" name="cic_plan_offered" value="' . (int) $sel . '">';
		if ( cic_plan_select( 'cic-plan-tpl', $sel, true ) ) {
			echo '<p class="description">The steps are added when you save the Event.</p>';
		}
	}
	cic_plan_lines( 'event', $id );
}

/**
 * Save the Plan box: after the Details box (priority 20), so the steps are due from the date being saved. The block
 * editor saves over REST and then posts the boxes to post.php; this acts only on the request with the box's nonce, for
 * staff, when the select names a template and the Event has no plan yet. "No plan" chosen over a Series preselect is
 * remembered as _cic_plan_declined '1', so the preselect isn't offered again.
 */
function cic_plan_box_save( $post_id ) {
	$post_id = (int) $post_id;
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['cic_plan_box_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cic_plan_box_nonce'] ) ), 'cic_plan_box' ) || ! cic_rel_can() ) {
		return;
	}
	$tpl = absint( $_POST['cic_plan_tpl'] ?? 0 );
	if ( ! $tpl && absint( $_POST['cic_plan_offered'] ?? 0 ) ) { // staff chose "No plan" over the Series' preselect: don't offer it again
		update_post_meta( $post_id, '_cic_plan_declined', '1' );
	}
	if ( ! $tpl || ! cic_plan_template( $tpl ) || cic_plan_of( 'event', $post_id ) ) {
		return;
	}
	cic_plan_start( $tpl, 'event', $post_id, get_current_user_id() );
}
add_action( 'save_post_ci_event', 'cic_plan_box_save', 20 );

/**
 * The Plan section of an Expo's screen, right after Details; nothing for people without Manage relationships. With no
 * plan, the template select and "Start plan" (admin-post cic_plan_start); then cic_plan_lines().
 */
function cic_plan_expo_section( array $e ) {
	if ( ! cic_rel_can() ) {
		return;
	}
	$id = (int) $e['id'];
	echo '<h3 style="margin-top:28px" id="expo-plan-h">Plan</h3><div id="expo-plan">';
	if ( ! cic_plan_of( 'expo', $id ) ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'cic_plan_start' );
		echo '<input type="hidden" name="action" value="cic_plan_start"><input type="hidden" name="cic_plan_expo" value="' . (int) $id . '">';
		if ( cic_plan_select( 'expo-plan-tpl', 0, false ) ) {
			echo '<p><button class="button">Start plan</button></p>';
		}
		echo '</form>';
	}
	cic_plan_lines( 'expo', $id );
	echo '</div>';
}

/** The "Plan template" select of the new Expo form ("No plan" first), for staff when there is a template. */
function cic_plan_new_expo_field() {
	if ( ! cic_rel_can() ) {
		return;
	}
	$tpls = cic_plan_templates();
	if ( ! $tpls ) {
		return;
	}
	echo '<p><label for="expo-new-plan">Plan template</label> <select name="cic_plan_tpl" id="expo-new-plan"><option value="0">No plan</option>';
	foreach ( $tpls as $t ) {
		echo '<option value="' . (int) $t['id'] . '">' . esc_html( $t['title'] ) . '</option>';
	}
	echo '</select></p>';
}
add_action( 'cic_expo_new_fields', 'cic_plan_new_expo_field' );

/**
 * When the new Expo form made an Expo ($was empty), starts its plan from the posted "Plan template", for staff, when it
 * names a template. cic_expo_admin_actions() checked the form's nonce before it made the Expo.
 */
function cic_plan_expo_created( int $id, array $was, array $now ) {
	unset( $now );
	if ( $was || ! cic_rel_can() ) {
		return;
	}
	$tpl = absint( $_POST['cic_plan_tpl'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- cic_expo_admin_actions() checked the new Expo form's nonce
	if ( ! $tpl || ! cic_plan_template( $tpl ) ) {
		return;
	}
	cic_plan_start( $tpl, 'expo', $id, get_current_user_id() );
}
add_action( 'cic_expo_saved', 'cic_plan_expo_created', 10, 3 );

/**
 * Handler for "Start plan" on an Expo's screen (fields cic_plan_tpl and cic_plan_expo, or cic_plan_event): starts the
 * plan as the signed-in staff member, says what happened and goes back to the screen.
 */
function cic_plan_start_post() {
	check_admin_referer( 'cic_plan_start' );
	if ( ! cic_rel_can() ) {
		wp_die( 'You need Manage relationships for this.', 'Careers &amp; Industry', [ 'response' => 403 ] );
	}
	$tpl   = absint( $_POST['cic_plan_tpl'] ?? 0 );
	$event = absint( $_POST['cic_plan_event'] ?? 0 );
	$expo  = absint( $_POST['cic_plan_expo'] ?? 0 );
	$res   = $event ? cic_plan_start( $tpl, 'event', $event, get_current_user_id() ) : cic_plan_start( $tpl, 'expo', $expo, get_current_user_id() );
	if ( is_wp_error( $res ) ) {
		$fields = (array) ( $res->get_error_data()['fields'] ?? [] );
		cic_flash( false, $fields ? implode( ' ', $fields ) : $res->get_error_message() );
	} else {
		cic_flash( true, 'Plan started from ' . cic_ptitle( $tpl ) . '.' );
	}
	wp_safe_redirect( $event ? admin_url( 'post.php?post=' . $event . '&action=edit' ) : cic_expo_admin_url( $expo ) . '#expo-plan-h' );
	exit;
}
add_action( 'admin_post_cic_plan_start', 'cic_plan_start_post' );

/**
 * The People who took part section of an Expo's or a Review Event's screen ($kind expo | rev, its ID, whether it is over):
 * before it is over, what will happen; after, how many people wait under To link (with the link) and the button that logs
 * who took part now (admin-post cic_people_run). Nothing for people without Manage relationships.
 */
function cic_people_section( string $kind, string $id, bool $over ) {
	if ( ! cic_rel_can() ) {
		return;
	}
	echo '<h3 style="margin-top:28px" id="people-h">People who took part</h3><div id="people">';
	if ( ! $over ) {
		echo '<p>Once this event is over, the people who took part are linked to Contacts and logged as touchpoints.</p></div>';
		return;
	}
	$n = cic_people_held_count( cic_people_event_key( $kind, $id ) );
	echo '<p>' . esc_html( 0 === $n ? 'Everyone who took part is linked.' : ( 1 === $n ? '1 person to link.' : $n . ' people to link.' ) );
	if ( $n > 0 ) {
		echo ' <a href="' . esc_url( admin_url( 'admin.php?page=cic-relationships&tab=contacts&seg=tolink' ) ) . '">Link them on the Relationships page</a>';
	}
	echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'cic_people_run' );
	echo '<input type="hidden" name="action" value="cic_people_run"><input type="hidden" name="cic_people_kind" value="' . esc_attr( $kind ) . '"><input type="hidden" name="cic_people_id" value="' . esc_attr( $id ) . '">';
	echo '<p><button class="button">Log who took part now</button></p></form></div>';
}

/** The People who took part section of an Expo's screen, after the Plan: it is over when cic_expo_is_over() says so; nothing for a cancelled Expo. */
function cic_people_expo_section( array $e ) {
	if ( 'cancelled' === ( $e['status'] ?? '' ) ) {
		return;
	}
	cic_people_section( 'expo', (string) $e['id'], cic_expo_is_over( $e ) );
}

/**
 * The People who took part section of a Review Event's screen, after the Reviewers. Not for the Expo's own Review Event
 * (its Expo's screen has it) or a cancelled one; it is over when cic_rev_timing() says it is past.
 */
function cic_people_rev_section( array $row ) {
	if ( cic_rev_is_expo_uid( (string) $row['uid'] ) || cic_rev_is_cancelled( $row ) ) {
		return;
	}
	cic_people_section( 'rev', (string) $row['id'], (bool) cic_rev_timing( $row, time() )['past'] );
}

/**
 * Handler for "Log who took part now" (fields cic_people_kind expo | rev and cic_people_id): runs that one event as the
 * signed-in staff member, says how many were linked, created and held, and goes back to the screen. An event that isn't
 * over (or is cancelled or gone) is refused; while another run or staff action holds the rows, the run's busy refusal
 * is shown as an error, with nothing done.
 */
function cic_people_run_post() {
	check_admin_referer( 'cic_people_run' );
	if ( ! cic_rel_can() ) {
		wp_die( 'You need Manage relationships for this.', 'Careers &amp; Industry', [ 'response' => 403 ] );
	}
	$kind = 'expo' === sanitize_key( wp_unslash( $_POST['cic_people_kind'] ?? '' ) ) ? 'expo' : 'rev';
	$id   = 'expo' === $kind ? (string) absint( $_POST['cic_people_id'] ?? 0 ) : preg_replace( '/[^a-f0-9]/', '', strtolower( sanitize_text_field( wp_unslash( $_POST['cic_people_id'] ?? '' ) ) ) );
	$e    = 'expo' === $kind ? cic_expo_get( (int) $id ) : cic_rev_event( $id );
	$over = $e && ( 'expo' === $kind
		? 'cancelled' !== $e['status'] && cic_expo_is_over( $e )
		: ! cic_rev_is_expo_uid( (string) $e['uid'] ) && ! cic_rev_is_cancelled( $e ) && cic_rev_timing( $e, time() )['past'] );
	$back = 'expo' === $kind ? cic_expo_admin_url( (int) $id ) : cic_rev_admin_url( $id );
	if ( ! $over ) {
		cic_flash( false, 'This event isn’t over yet, so there is nobody to log.' );
	} else {
		$n = cic_people_run( $kind, $id );
		if ( is_wp_error( $n ) ) {
			cic_flash( false, $n->get_error_message() );
		} else {
			cic_flash( true, 'Logged who took part: ' . $n['linked'] . ' linked, ' . $n['created'] . ' new Contacts, ' . $n['held'] . ' to link.' );
		}
	}
	wp_safe_redirect( $back . '#people-h' );
	exit;
}
add_action( 'admin_post_cic_people_run', 'cic_people_run_post' );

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
