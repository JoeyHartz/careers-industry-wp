<?php
/**
 * Admin screens: Careers & Industry › Accounts (review queue, all accounts, one account, activity, settings)
 * and Careers & Industry › Event Sign-ups (counts, check-in, CSV).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function cic_pending_count() {
	return count( get_users( [ 'role' => 'ci_pending', 'fields' => 'ID', 'number' => 500, 'meta_query' => [ 'relation' => 'OR', [ 'key' => 'cic_status', 'value' => 'pending' ], [ 'key' => 'cic_status', 'compare' => 'NOT EXISTS' ] ] ] ) );
}

add_action( 'admin_menu', function () {
	$n = cic_pending_count();
	add_submenu_page( 'cic-collections', 'Accounts', 'Accounts' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'manage_options', 'cic-accounts', 'cic_accounts_page' );
	add_submenu_page( 'cic-collections', 'Event Sign-ups', 'Event Sign-ups', 'manage_options', 'cic-signups', 'cic_signups_page' );
}, 15 );

add_action( 'admin_init', function () {
	register_setting( 'cic_acct', 'cic_acct', [
		'type' => 'array', 'default' => [],
		'sanitize_callback' => function ( $v ) {
			$v = (array) $v;
			$out = [ 'live' => empty( $v['live'] ) ? 0 : 1, 'reminders' => empty( $v['reminders'] ) ? 0 : 1, 'seniors' => empty( $v['seniors'] ) ? 0 : 1, 'batch' => max( 1, min( 100, (int) ( $v['batch'] ?? 20 ) ) ),
				'test' => empty( $v['test'] ) ? 0 : 1, 'test_cap' => max( 0, min( 10000, (int) ( $v['test_cap'] ?? 1 ) ) ), 'test_off' => empty( $v['test_off'] ) ? 0 : 1 ];
			if ( $out['test'] ) cic_test_event_ts( true );
			cic_log( 'settings', 0, wp_json_encode( $out ) );
			return $out;
		},
	] );
} );

function cic_acct_url( $args = [] ) { return add_query_arg( $args, admin_url( 'admin.php?page=cic-accounts' ) ); }
function cic_fmt_time( $ts ) { return $ts ? wp_date( 'M j, Y g:i a', (int) $ts ) : ''; }
function cic_fmt_mysql( $dt ) { return $dt ? wp_date( 'M j, Y g:i a', strtotime( $dt . ' UTC' ) ) : ''; }

/** Handle the Accounts screen's forms. */
function cic_accounts_actions() {
	if ( empty( $_POST['cic_acct_do'] ) || ! current_user_can( 'manage_options' ) ) return '';
	check_admin_referer( 'cic_acct_do' );
	$do = sanitize_key( $_POST['cic_acct_do'] ); $msg = '';
	$note = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
	if ( $do === 'approve' || $do === 'decline' ) {
		$uid = absint( $_POST['user'] ?? 0 ); $role = sanitize_key( $_POST['role'] ?? '' );
		$res = cic_acct_decide( $uid, $do === 'approve', $role, $note );
		$msg = is_wp_error( $res ) ? $res->get_error_message() : ( $do === 'approve' ? 'Approved. They’ve been emailed.' : 'Declined. They’ve been emailed.' );
	} elseif ( $do === 'bulk' ) {
		$n = 0;
		foreach ( array_map( 'absint', (array) ( $_POST['users'] ?? [] ) ) as $uid ) {
			if ( ! get_user_meta( $uid, 'cic_req_role', true ) ) continue; // only people who finished setup
			if ( ! is_wp_error( cic_acct_decide( $uid, true ) ) ) $n++;
		}
		$msg = $n ? $n . ( $n === 1 ? ' account' : ' accounts' ) . ' approved as chosen. They’ve been emailed.' : 'Nothing approved. Select people who finished setting up their account.';
	} elseif ( $do === 'edit' ) {
		$uid = absint( $_POST['user'] ?? 0 ); $u = get_userdata( $uid );
		if ( $u && ! cic_is_admin_user( $u ) ) {
			$changes = [];
			$role = sanitize_key( $_POST['role'] ?? '' );
			if ( in_array( $role, [ 'student', 'faculty', 'pending' ], true ) && cic_user_kind( $u ) !== $role ) {
				if ( $role === 'pending' ) { $u->set_role( 'ci_pending' ); update_user_meta( $uid, 'cic_status', 'pending' ); }
				else { $u->set_role( 'ci_' . $role ); update_user_meta( $uid, 'cic_status', 'approved' ); }
				cic_log( 'role_changed', $uid, 'To ' . ucfirst( $role ) ); $changes[] = 'role';
			}
			$major = sanitize_key( $_POST['major'] ?? '' );
			if ( isset( CIC_ACCT_MAJORS[ $major ] ) ) { update_user_meta( $uid, 'cic_major', $major ); update_user_meta( $uid, 'cic_major_other', $major === 'other' ? sanitize_text_field( wp_unslash( $_POST['major_other'] ?? '' ) ) : '' ); }
			$y = (int) ( $_POST['grad_year'] ?? 0 ); if ( $y ) update_user_meta( $uid, 'cic_grad_year', $y );
			cic_log( 'details_changed', $uid, 'Major ' . cic_user_major_label( $uid ) . ( $y ? ', ' . $y : '' ) );
			$msg = 'Saved.';
		}
	} elseif ( $do === 'delete' ) {
		$uid = absint( $_POST['user'] ?? 0 ); $u = get_userdata( $uid );
		if ( $u && ! cic_is_admin_user( $u ) && ! empty( $_POST['confirm'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $uid );
			wp_safe_redirect( cic_acct_url( [ 'tab' => 'all', 'msg' => 'deleted' ] ) ); exit;
		}
		$msg = 'Tick the box to confirm deleting the account.';
	} elseif ( $do === 'reagree' ) {
		update_option( 'cic_policy_version', wp_date( 'Y-m-d-His' ) );
		cic_log( 'settings', 0, 'Asked everyone to agree to the privacy notice and terms again' );
		$msg = 'Done. Everyone will be asked to agree again at their next visit to their account.';
	} elseif ( $do === 'mailq' ) {
		cic_mailq_run(); $msg = 'Sent the next batch of queued emails.';
	}
	return $msg;
}

function cic_accounts_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$msg = cic_accounts_actions();
	if ( ( $_GET['msg'] ?? '' ) === 'deleted' ) $msg = 'Account deleted.';
	$tab = sanitize_key( $_GET['tab'] ?? 'pending' ); $uid = absint( $_GET['user'] ?? 0 );
	$n = cic_pending_count();
	echo '<div class="wrap cic-admin cic-accts"><h1>Accounts</h1>';
	if ( empty( cic_acct_opts()['live'] ) ) echo '<div class="notice notice-info inline"><p><strong>Preview mode.</strong> Visitors don’t see Sign in yet; people who are signed in see everything. Switch accounts on for everyone in <a href="' . esc_url( cic_acct_url( [ 'tab' => 'settings' ] ) ) . '">Settings</a>.</p></div>';
	if ( $msg ) echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	echo '<nav class="nav-tab-wrapper">';
	foreach ( [ 'pending' => 'Review queue' . ( $n ? ' (' . $n . ')' : '' ), 'all' => 'All accounts', 'activity' => 'Activity', 'settings' => 'Settings' ] as $k => $l ) {
		echo '<a class="nav-tab' . ( ( $tab === $k && ! $uid ) ? ' nav-tab-active' : '' ) . '" href="' . esc_url( cic_acct_url( [ 'tab' => $k ] ) ) . '">' . esc_html( $l ) . '</a>';
	}
	echo '</nav>';
	if ( $uid ) cic_accounts_one( $uid );
	elseif ( $tab === 'all' ) cic_accounts_all();
	elseif ( $tab === 'activity' ) cic_accounts_activity();
	elseif ( $tab === 'settings' ) cic_accounts_settings();
	else cic_accounts_queue();
	echo '</div>';
}

function cic_acct_row_meta( $u ) {
	$req = get_user_meta( $u->ID, 'cic_req_role', true );
	if ( ! $req ) return '<span class="description">Hasn’t finished setup</span>';
	$bits = [ ucfirst( $req ) ];
	if ( $req === 'student' ) { $bits[] = cic_user_major_label( $u->ID ) ?: '—'; $bits[] = 'Class of ' . ( get_user_meta( $u->ID, 'cic_grad_year', true ) ?: '—' ); }
	return esc_html( implode( ' · ', $bits ) );
}

function cic_accounts_queue() {
	$pending = get_users( [ 'role' => 'ci_pending', 'number' => 500, 'orderby' => 'registered', 'order' => 'ASC', 'meta_query' => [ 'relation' => 'OR', [ 'key' => 'cic_status', 'value' => 'pending' ], [ 'key' => 'cic_status', 'compare' => 'NOT EXISTS' ] ] ] );
	echo '<p>New NetID accounts wait here. Check the role, major and graduation year each person chose, then approve or decline. People get an email either way, with your note if you add one.</p>';
	if ( ! $pending ) { echo '<div class="cic-empty"><p><strong>All caught up.</strong> New accounts appear here after someone signs in with their NetID.</p></div>'; return; }
	$done = array_filter( $pending, fn( $u ) => (bool) get_user_meta( $u->ID, 'cic_req_role', true ) );
	echo '<form method="post" id="cic-bulk">'; wp_nonce_field( 'cic_acct_do' );
	echo '<input type="hidden" name="cic_acct_do" value="bulk">';
	if ( count( $done ) > 1 ) echo '<p><button class="button button-primary" type="submit" onclick="return confirm(\'Approve the selected accounts with the role each person chose?\')">Approve selected as chosen</button></p>';
	echo '</form>';
	echo '<table class="widefat striped cic-queue"><thead><tr><td class="check-column"><input type="checkbox" form="cic-bulk" onclick="document.querySelectorAll(\'.cic-pick\').forEach(function(c){c.checked=this.checked}.bind(this))" aria-label="Select all"></td><th>Person</th><th>Chose</th><th>Signed in</th><th style="width:44%">Decision</th></tr></thead><tbody>';
	foreach ( $pending as $u ) {
		$req = get_user_meta( $u->ID, 'cic_req_role', true );
		echo '<tr><th class="check-column">' . ( $req ? '<input class="cic-pick" type="checkbox" name="users[]" value="' . (int) $u->ID . '" form="cic-bulk" aria-label="Select ' . esc_attr( $u->display_name ) . '">' : '' ) . '</th>';
		echo '<td><strong><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a></strong><br><span class="description">' . esc_html( cic_user_netid( $u ) ) . ' · ' . esc_html( $u->user_email ) . '</span></td>';
		echo '<td>' . cic_acct_row_meta( $u ) . '</td><td>' . esc_html( cic_fmt_mysql( $u->user_registered ) ) . '</td><td>';
		echo '<form method="post" class="cic-decide">'; wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="user" value="' . (int) $u->ID . '">';
		echo '<label class="screen-reader-text" for="r' . (int) $u->ID . '">Role</label><select id="r' . (int) $u->ID . '" name="role"><option value="student"' . selected( $req ?: 'student', 'student', false ) . '>Student</option><option value="faculty"' . selected( $req, 'faculty', false ) . '>Faculty</option></select> ';
		echo '<label class="screen-reader-text" for="n' . (int) $u->ID . '">Note</label><input id="n' . (int) $u->ID . '" type="text" name="note" placeholder="Optional note to them" class="regular-text"> ';
		echo '<button class="button button-primary" name="cic_acct_do" value="approve">Approve</button> <button class="button" name="cic_acct_do" value="decline" onclick="return confirm(\'Decline this account? They will be emailed.\')">Decline</button>';
		echo '</form></td></tr>';
	}
	echo '</tbody></table>';
	$declined = get_users( [ 'role' => 'ci_pending', 'meta_key' => 'cic_status', 'meta_value' => 'declined', 'number' => 100 ] );
	if ( $declined ) {
		echo '<h2 style="margin-top:28px">Declined</h2><p class="description">Declined requests are deleted automatically 90 days after the decision. You can still approve one from its page.</p><ul>';
		foreach ( $declined as $u ) echo '<li><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a> · ' . esc_html( cic_user_netid( $u ) ) . ' · declined ' . esc_html( cic_fmt_time( get_user_meta( $u->ID, 'cic_declined_at', true ) ) ) . '</li>';
		echo '</ul>';
	}
}

function cic_accounts_all() {
	$f = sanitize_key( $_GET['f'] ?? 'all' ); $s = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	$args = [ 'number' => 500, 'orderby' => 'display_name', 'role__in' => [ 'ci_student', 'ci_faculty', 'ci_pending', 'administrator' ] ];
	if ( $f === 'student' ) $args['role__in'] = [ 'ci_student' ];
	if ( $f === 'faculty' ) $args['role__in'] = [ 'ci_faculty' ];
	if ( $f === 'pending' ) $args['role__in'] = [ 'ci_pending' ];
	if ( $f === 'admin' ) $args['role__in'] = [ 'administrator' ];
	if ( $s !== '' ) { $args['search'] = '*' . $s . '*'; $args['search_columns'] = [ 'user_login', 'user_email', 'display_name' ]; }
	$users = get_users( $args );
	echo '<form method="get" class="cic-filter"><input type="hidden" name="page" value="cic-accounts"><input type="hidden" name="tab" value="all">';
	foreach ( [ 'all' => 'All', 'student' => 'Students', 'faculty' => 'Faculty', 'pending' => 'Pending or declined', 'admin' => 'Administrators' ] as $k => $l ) echo '<a class="button' . ( $f === $k ? ' button-primary' : '' ) . '" href="' . esc_url( cic_acct_url( [ 'tab' => 'all', 'f' => $k ] ) ) . '">' . esc_html( $l ) . '</a> ';
	echo ' <input type="hidden" name="f" value="' . esc_attr( $f ) . '"><input type="search" name="s" value="' . esc_attr( $s ) . '" placeholder="Name, NetID or email"> <button class="button">Search</button></form>';
	echo '<p class="description">' . count( $users ) . ( count( $users ) === 1 ? ' account' : ' accounts' ) . '. Administrators are managed under Users; to make someone an Administrator, change their role there.</p>';
	echo '<table class="widefat striped"><thead><tr><th>Person</th><th>Role</th><th>Major</th><th>Class of</th><th>Status</th><th>Joined</th></tr></thead><tbody>';
	foreach ( $users as $u ) {
		$k = cic_user_kind( $u ); $st = cic_user_status( $u );
		echo '<tr><td><strong><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a></strong><br><span class="description">' . esc_html( cic_user_netid( $u ) ) . ' · ' . esc_html( $u->user_email ) . '</span></td>';
		echo '<td>' . esc_html( [ 'admin' => 'Administrator', 'student' => 'Student', 'faculty' => 'Faculty', 'pending' => 'Pending' ][ $k ] ?? '—' ) . '</td><td>' . esc_html( cic_user_major_label( $u->ID ) ?: '—' ) . '</td><td>' . esc_html( get_user_meta( $u->ID, 'cic_grad_year', true ) ?: '—' ) . '</td>';
		echo '<td><span class="cic-st cic-st--' . esc_attr( $st ) . '">' . esc_html( ucfirst( $st ) ) . '</span></td><td>' . esc_html( wp_date( 'M j, Y', strtotime( $u->user_registered . ' UTC' ) ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

function cic_accounts_one( $uid ) {
	global $wpdb;
	$u = get_userdata( $uid ); if ( ! $u ) { echo '<p>That account no longer exists.</p>'; return; }
	$k = cic_user_kind( $u ); $st = cic_user_status( $u ); $p = cic_profile( $uid ); $t = cic_acct_tables();
	echo '<p><a href="' . esc_url( cic_acct_url( [ 'tab' => $st === 'approved' ? 'all' : 'pending' ] ) ) . '">← Back</a></p>';
	echo '<h2>' . esc_html( $u->display_name ) . ' <span class="cic-st cic-st--' . esc_attr( $st ) . '">' . esc_html( ucfirst( $st ) ) . '</span></h2>';
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th>NetID and email</th><td>' . esc_html( cic_user_netid( $u ) ) . ' · <a href="mailto:' . esc_attr( $u->user_email ) . '">' . esc_html( $u->user_email ) . '</a>' . ( $p['personal_email'] ? '<br>Personal email: ' . esc_html( $p['personal_email'] ) : '' ) . '</td></tr>';
	echo '<tr><th>Chose at setup</th><td>' . cic_acct_row_meta( $u ) . '</td></tr>';
	echo '<tr><th>Joined</th><td>' . esc_html( cic_fmt_mysql( $u->user_registered ) ) . ( get_user_meta( $uid, 'cic_agreed_at', true ) ? ' · agreed to the privacy notice and terms ' . esc_html( cic_fmt_time( get_user_meta( $uid, 'cic_agreed_at', true ) ) ) : '' ) . '</td></tr>';
	if ( $k === 'admin' ) { echo '</table><p>Administrators are managed under <a href="' . esc_url( admin_url( 'users.php' ) ) . '">Users</a>.</p>'; return; }
	if ( $st !== 'approved' ) {
		$req = get_user_meta( $uid, 'cic_req_role', true );
		echo '<tr><th>Decision</th><td><form method="post">'; wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="user" value="' . (int) $uid . '"><select name="role"><option value="student"' . selected( $req ?: 'student', 'student', false ) . '>Student</option><option value="faculty"' . selected( $req, 'faculty', false ) . '>Faculty</option></select> <input type="text" name="note" class="regular-text" placeholder="Optional note to them"> <button class="button button-primary" name="cic_acct_do" value="approve">Approve</button>' . ( $st !== 'declined' ? ' <button class="button" name="cic_acct_do" value="decline">Decline</button>' : '' ) . '</form>';
		if ( $st === 'declined' && get_user_meta( $uid, 'cic_decision_note', true ) ) echo '<p class="description">Note sent: ' . esc_html( get_user_meta( $uid, 'cic_decision_note', true ) ) . '</p>';
		echo '</td></tr>';
	}
	echo '</table>';

	echo '<h2 class="title">Edit details</h2><form method="post">'; wp_nonce_field( 'cic_acct_do' );
	echo '<input type="hidden" name="cic_acct_do" value="edit"><input type="hidden" name="user" value="' . (int) $uid . '"><table class="form-table" role="presentation">';
	echo '<tr><th><label for="cr">Role</label></th><td><select id="cr" name="role">';
	foreach ( [ 'student' => 'Student', 'faculty' => 'Faculty', 'pending' => 'Pending (no access)' ] as $rk => $rl ) echo '<option value="' . esc_attr( $rk ) . '"' . selected( $k, $rk, false ) . '>' . esc_html( $rl ) . '</option>';
	echo '</select><p class="description">Changing the role here doesn’t send an email.</p></td></tr>';
	$m = get_user_meta( $uid, 'cic_major', true );
	echo '<tr><th><label for="cm">Major</label></th><td><select id="cm" name="major"><option value="">—</option>';
	foreach ( CIC_ACCT_MAJORS as $mk => $ml ) echo '<option value="' . esc_attr( $mk ) . '"' . selected( $m, $mk, false ) . '>' . esc_html( $ml ) . '</option>';
	echo '</select> <input type="text" name="major_other" value="' . esc_attr( get_user_meta( $uid, 'cic_major_other', true ) ) . '" placeholder="If Other"></td></tr>';
	echo '<tr><th><label for="cy">Expected graduation year</label></th><td><input id="cy" type="number" name="grad_year" value="' . esc_attr( get_user_meta( $uid, 'cic_grad_year', true ) ) . '" min="2000" max="2100" style="width:100px"></td></tr>';
	echo '</table>'; submit_button( 'Save details' ); echo '</form>';

	if ( $k === 'student' ) {
		$files = cic_files( $uid ); $share = cic_umeta_arr( $uid, 'cic_share' );
		echo '<h2 class="title">Profile and files</h2><table class="form-table" role="presentation">';
		foreach ( [ 'about' => 'About', 'experience' => 'Experience', 'education' => 'Education' ] as $fk => $fl ) if ( $p[ $fk ] ) echo '<tr><th>' . esc_html( $fl ) . '</th><td style="white-space:pre-wrap">' . esc_html( $p[ $fk ] ) . '</td></tr>';
		if ( $p['portfolio'] ) echo '<tr><th>Portfolio link</th><td><a href="' . esc_url( $p['portfolio'] ) . '" target="_blank" rel="noopener">' . esc_html( $p['portfolio'] ) . '</a></td></tr>';
		foreach ( CIC_FILE_SLOTS as $slot => $cfg ) echo '<tr><th>' . esc_html( $cfg['label'] ) . '</th><td>' . ( ! empty( $files[ $slot ] ) ? '<a href="' . esc_url( cic_file_url( $uid, $slot ) ) . '" target="_blank" rel="noopener">' . esc_html( $files[ $slot ]['name'] ) . '</a> <span class="description">(' . esc_html( size_format( $files[ $slot ]['size'] ) ) . ', ' . esc_html( cic_fmt_time( $files[ $slot ]['at'] ) ) . ')</span>' : '—' ) . '</td></tr>';
		$items = (array) ( $share['items'] ?? [] );
		echo '<tr><th>Sharing</th><td>' . ( $items ? esc_html( implode( ', ', array_map( fn( $i ) => CIC_SHARE_ITEMS[ $i ] ?? $i, $items ) ) ) . ' <span class="description">since ' . esc_html( cic_fmt_time( $share['at'] ?? 0 ) ) . '</span>' : 'Not sharing' ) . '</td></tr>';
		$consent = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['consent']} WHERE user_id = %d ORDER BY id DESC LIMIT 20", $uid ) );
		if ( $consent ) {
			echo '<tr><th>Consent record</th><td><ul style="margin:0">';
			foreach ( $consent as $c ) echo '<li>' . esc_html( cic_fmt_mysql( $c->at ) ) . ': ' . esc_html( $c->items ? str_replace( ',', ', ', $c->items ) : 'stopped sharing' ) . ' <span class="description">(wording ' . esc_html( $c->version ) . ')</span></li>';
			echo '</ul></td></tr>';
		}
		echo '</table>';
	}

	$sign = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['signups']} WHERE user_id = %d ORDER BY event_ts DESC LIMIT 50", $uid ) );
	if ( $sign ) {
		echo '<h2 class="title">Event sign-ups</h2><table class="widefat striped" style="max-width:900px"><tbody>';
		foreach ( $sign as $r ) echo '<tr><td>' . esc_html( $r->event_title ) . '<br><span class="description">' . esc_html( $r->event_when ) . '</span></td><td>' . esc_html( ucfirst( $r->status ) ) . ( $r->checked_in ? ' · checked in' : '' ) . '</td></tr>';
		echo '</tbody></table>';
	}
	$log = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['log']} WHERE subject_id = %d ORDER BY id DESC LIMIT 50", $uid ) );
	echo '<h2 class="title">Activity (last 90 days)</h2>';
	cic_log_table( $log );

	echo '<h2 class="title" style="margin-top:28px">Delete account</h2><form method="post">'; wp_nonce_field( 'cic_acct_do' );
	echo '<input type="hidden" name="cic_acct_do" value="delete"><input type="hidden" name="user" value="' . (int) $uid . '"><p><label><input type="checkbox" name="confirm" value="1"> Delete this account, its files and sign-ups. This can’t be undone.</label></p>';
	submit_button( 'Delete account', 'delete', 'submit', false ); echo '</form>';
}

function cic_log_table( $rows ) {
	if ( ! $rows ) { echo '<p class="description">Nothing yet.</p>'; return; }
	echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:170px">When</th><th>What</th><th>Account</th><th>Details</th><th>By</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$s = $r->subject_id ? get_userdata( $r->subject_id ) : null; $a = $r->actor_id ? get_userdata( $r->actor_id ) : null;
		echo '<tr><td>' . esc_html( cic_fmt_mysql( $r->at ) ) . '</td><td>' . esc_html( cic_log_label( $r->action ) ) . '</td><td>' . ( $s ? '<a href="' . esc_url( cic_acct_url( [ 'user' => $s->ID ] ) ) . '">' . esc_html( $s->display_name ) . '</a>' : ( $r->subject_id ? 'Deleted account' : '—' ) ) . '</td><td>' . esc_html( $r->detail ) . '</td><td>' . esc_html( $a ? ( $a->ID === (int) $r->subject_id ? 'Themselves' : $a->display_name ) : 'System' ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

function cic_accounts_activity() {
	global $wpdb; $t = cic_acct_tables()['log'];
	$act = sanitize_key( $_GET['act'] ?? '' );
	$rows = $act ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE action = %s ORDER BY id DESC LIMIT 300", $act ) ) : $wpdb->get_results( "SELECT * FROM $t ORDER BY id DESC LIMIT 300" );
	echo '<p>Everything that happened to accounts in the last 90 days (older entries are deleted automatically).</p><form method="get"><input type="hidden" name="page" value="cic-accounts"><input type="hidden" name="tab" value="activity"><select name="act"><option value="">All activity</option>';
	foreach ( [ 'account_created', 'onboarded', 'approved', 'declined', 'role_changed', 'sharing', 'file_uploaded', 'file_viewed', 'signup', 'signup_cancel', 'checked_in', 'deleted', 'settings' ] as $a ) echo '<option value="' . esc_attr( $a ) . '"' . selected( $act, $a, false ) . '>' . esc_html( cic_log_label( $a ) ) . '</option>';
	echo '</select> <button class="button">Filter</button></form><br>';
	cic_log_table( $rows );
}

function cic_accounts_settings() {
	global $wpdb;
	$o = cic_acct_opts(); $q = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . cic_acct_tables()['mailq'] . ' WHERE sent_at IS NULL AND tries < 3' );
	$create = function_exists( 'shibboleth_getoption' ) ? shibboleth_getoption( 'shibboleth_create_accounts' ) : null;
	$dir = cic_private_dir();
	echo '<h2 class="title">Setup check</h2><table class="widefat striped" style="max-width:900px"><tbody>';
	echo '<tr><td style="width:240px"><b>Illinois Login plugin</b></td><td>' . ( cic_shib_active() ? cic_status_line( true, 'Shibboleth plugin is active' ) : cic_status_line( false, 'Install and activate the Shibboleth plugin' ) ) . '</td></tr>';
	echo '<tr><td><b>Create accounts</b></td><td>' . ( $create ? cic_status_line( true, 'Shibboleth › User › Automatically Create Accounts is on; new NetIDs start as Pending' ) : cic_status_line( false, 'Turn on Settings › Shibboleth › User › Automatically Create Accounts, so new NetIDs can sign in (they start as Pending)' ) ) . '</td></tr>';
	echo '<tr><td><b>Private file storage</b></td><td>' . ( ! $dir ? cic_status_line( false, 'No writable folder found. Create one next to public_html named cic-private, or define CIC_PRIVATE_DIR in wp-config.php.' ) : ( cic_private_dir_outside_web() ? cic_status_line( true, 'Outside the web root: ' . $dir ) : cic_status_line( true, 'Inside the web root, blocked by the server: ' . $dir ) ) ) . '</td></tr>';
	echo '<tr><td><b>Email queue</b></td><td>' . esc_html( $q ? $q . ' waiting to send (up to ' . $o['batch'] . ' every 5 minutes)' : 'Nothing waiting' ) . ( $q ? ' <form method="post" style="display:inline">' . wp_nonce_field( 'cic_acct_do', '_wpnonce', true, false ) . '<button class="button button-small" name="cic_acct_do" value="mailq">Send next batch now</button></form>' : '' ) . '</td></tr>';
	echo '<tr><td><b>Privacy notice and terms</b></td><td><a href="' . esc_url( cic_policy_url( 'privacy' ) ) . '" target="_blank">Privacy notice</a> · <a href="' . esc_url( cic_policy_url( 'terms' ) ) . '" target="_blank">Terms of use</a> <span class="description">(edit them under Pages)</span></td></tr>';
	echo '</tbody></table>';

	echo '<form method="post" action="options.php">'; settings_fields( 'cic_acct' );
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th scope="row">Accounts</th><td><label><input type="checkbox" name="cic_acct[live]" value="1"' . checked( ! empty( $o['live'] ), true, false ) . '> On for everyone</label><p class="description">Off (preview): visitors don’t see Sign in, the account page or event sign-up buttons. Signed-in people and Administrators see everything, so you can test first.</p></td></tr>';
	echo '<tr><th scope="row">Event reminders</th><td><label><input type="checkbox" name="cic_acct[reminders]" value="1"' . checked( ! empty( $o['reminders'] ), true, false ) . '> Email people the day before an event they signed up for</label></td></tr>';
	echo '<tr><th scope="row">Graduating students</th><td><label><input type="checkbox" name="cic_acct[seniors]" value="1"' . checked( ! empty( $o['seniors'] ), true, false ) . '> Email seniors without a personal email in March, April and May</label><p class="description">They also see a reminder on their account page from January, and every time they sign in.</p></td></tr>';
	echo '<tr><th scope="row"><label for="cic-batch">Emails per batch</label></th><td><input id="cic-batch" type="number" min="1" max="100" name="cic_acct[batch]" value="' . (int) $o['batch'] . '" style="width:80px"> every 5 minutes <p class="description">Bulk emails (reminders) are sent in small batches so they stay within the campus mail relay’s limits.</p></td></tr>';
	echo '<tr><th scope="row">Test event</th><td><label><input type="checkbox" name="cic_acct[test]" value="1"' . checked( ! empty( $o['test'] ), true, false ) . '> Show a test event so you can try sign-ups</label>'
		. '<p style="margin:8px 0"><label>Limit <input type="number" min="0" max="10000" name="cic_acct[test_cap]" value="' . (int) $o['test_cap'] . '" style="width:70px"></label> &nbsp; <label><input type="checkbox" name="cic_acct[test_off]" value="1"' . checked( ! empty( $o['test_off'] ), true, false ) . '> Sign-up off</label></p>'
		. '<p class="description">“' . esc_html( CIC_TEST_EVENT_TITLE ) . '” appears on Fairs &amp; Events three days from when you turn this on, only for Administrators and accounts made under Users › Add New. NetID students and visitors never see it. These two settings work like Limit and Off on the Events Calendar screen. Turn it off when you’re done; its sign-ups stay on the Event Sign-ups screen until the date passes.</p></td></tr>';
	echo '</table>'; submit_button(); echo '</form>';

	echo '<h2 class="title">Privacy notice and terms changed?</h2><p>After you edit either page, ask everyone to agree again. They’ll see the request the next time they open their account.</p><form method="post">'; wp_nonce_field( 'cic_acct_do' );
	echo '<button class="button" name="cic_acct_do" value="reagree" onclick="return confirm(\'Ask everyone to agree to the privacy notice and terms again?\')">Ask everyone to agree again</button></form>';
}

/* ---------- Event Sign-ups screen ---------- */
add_action( 'admin_post_cic_signups_csv', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
	check_admin_referer( 'cic_signups_csv' );
	$key = preg_replace( '/[^a-f0-9]/', '', (string) ( $_GET['key'] ?? '' ) ); $ts = (int) ( $_GET['ts'] ?? 0 );
	$rows = cic_signup_people( $key, $ts );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="sign-ups-' . wp_date( 'Y-m-d', $ts ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, [ 'Name', 'Email', 'NetID', 'Role', 'Major', 'Class of', 'Status', 'Signed up', 'Checked in' ] );
	foreach ( $rows as $r ) {
		$u = get_userdata( $r->user_id ); if ( ! $u ) continue;
		fputcsv( $out, [ $u->display_name, $u->user_email, cic_user_netid( $u ), ucfirst( cic_user_kind( $u ) ), cic_user_major_label( $u->ID ), get_user_meta( $u->ID, 'cic_grad_year', true ), $r->status === 'waitlist' ? 'Waitlist' : 'Confirmed', cic_fmt_mysql( $r->created ), $r->checked_in ? cic_fmt_mysql( $r->checked_in ) : '' ] );
	}
	fclose( $out ); exit;
} );

function cic_signups_page() {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) return;
	$t = cic_acct_tables()['signups'];
	if ( ! empty( $_POST['cic_checkin'] ) && check_admin_referer( 'cic_checkin' ) ) cic_signup_checkin( absint( $_POST['cic_checkin'] ), empty( $_POST['undo'] ) );
	$key = preg_replace( '/[^a-f0-9]/', '', (string) ( $_GET['key'] ?? '' ) ); $ts = (int) ( $_GET['ts'] ?? 0 );
	$base = admin_url( 'admin.php?page=cic-signups' );
	echo '<div class="wrap cic-admin"><h1>Event Sign-ups</h1>';
	if ( $key && $ts ) {
		$e = cic_signup_event( $key, $ts );
		$title = $e ? $e['t'] : ( $wpdb->get_var( $wpdb->prepare( "SELECT event_title FROM $t WHERE event_key = %s AND event_ts = %d LIMIT 1", $key, $ts ) ) ?: 'Event' );
		$rows = cic_signup_people( $key, $ts ); $cap = cic_signup_cap( $key ); $c = cic_signup_counts( $key, $ts );
		$in = count( array_filter( $rows, fn( $r ) => $r->checked_in ) );
		echo '<p><a href="' . esc_url( $base ) . '">← All events</a></p><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( wp_date( 'l, F j, Y · g:i a', $ts, cic_ev_tz() ) ) . '</p>';
		echo '<p><strong>' . (int) $c['confirmed'] . ( $cap ? ' of ' . $cap : '' ) . '</strong> signed up · ' . (int) $c['waitlist'] . ' on the waitlist · ' . $in . ' checked in. <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cic_signups_csv&key=' . $key . '&ts=' . $ts ), 'cic_signups_csv' ) ) . '">Download CSV</a></p>';
		echo '<p><label for="cic-find" class="screen-reader-text">Find a person</label><input id="cic-find" type="search" placeholder="Find a name or NetID to check in" style="width:100%;max-width:420px;font-size:16px;padding:6px 10px" oninput="var q=this.value.toLowerCase();document.querySelectorAll(\'.cic-people tbody tr\').forEach(function(r){r.hidden=q&&r.textContent.toLowerCase().indexOf(q)<0})"></p>';
		echo '<table class="widefat striped cic-people"><thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Check-in</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$u = get_userdata( $r->user_id ); if ( ! $u ) continue;
			echo '<tr><td><strong>' . esc_html( $u->display_name ) . '</strong><br><span class="description">' . esc_html( cic_user_netid( $u ) ) . ' · ' . esc_html( $u->user_email ) . '</span></td><td>' . esc_html( ucfirst( cic_user_kind( $u ) ) ) . ( cic_user_major_label( $u->ID ) ? ', ' . esc_html( cic_user_major_label( $u->ID ) ) : '' ) . '</td>';
			echo '<td>' . ( $r->status === 'waitlist' ? 'Waitlist' : 'Confirmed' ) . '</td><td><form method="post">' . wp_nonce_field( 'cic_checkin', '_wpnonce', true, false ) . '<input type="hidden" name="cic_checkin" value="' . (int) $r->id . '">';
			echo $r->checked_in ? '<span class="cic-st cic-st--approved">✓ ' . esc_html( wp_date( 'g:i a', strtotime( $r->checked_in . ' UTC' ) ) ) . '</span> <button class="button-link" name="undo" value="1">Undo</button>' : '<button class="button button-primary">Check in</button>';
			echo '</form></td></tr>';
		}
		if ( ! $rows ) echo '<tr><td colspan="4">No one has signed up yet.</td></tr>';
		echo '</tbody></table></div>';
		return;
	}
	echo '<p>Upcoming events and who signed up. Set a sign-up limit, or turn sign-up off, for any event on the <a href="' . esc_url( admin_url( 'admin.php?page=cic-events' ) ) . '">Events Calendar</a> screen.</p>';
	$events = (array) cic_events_for_site();
	echo '<table class="widefat striped" style="max-width:1000px"><thead><tr><th style="width:140px">Date</th><th>Event</th><th>Signed up</th><th>Waitlist</th><th></th></tr></thead><tbody>';
	foreach ( $events as $e ) {
		$c = cic_signup_counts( $e['id'], $e['ts'] ); $cap = cic_signup_cap( $e['id'] );
		echo '<tr><td>' . esc_html( wp_date( 'D, M j', $e['ts'], cic_ev_tz() ) ) . '</td><td><strong>' . esc_html( $e['t'] ) . '</strong>' . ( cic_signup_enabled( $e['id'] ) ? '' : ' <span class="description">(sign-up off)</span>' ) . '</td><td>' . (int) $c['confirmed'] . ( $cap ? ' of ' . $cap : '' ) . '</td><td>' . ( $c['waitlist'] ? (int) $c['waitlist'] : '—' ) . '</td><td><a class="button" href="' . esc_url( add_query_arg( [ 'key' => $e['id'], 'ts' => $e['ts'] ], $base ) ) . '">People and check-in</a></td></tr>';
	}
	if ( ! $events ) echo '<tr><td colspan="5">No upcoming events on the calendar.</td></tr>';
	echo '</tbody></table></div>';
}
