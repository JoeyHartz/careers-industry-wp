<?php
/**
 * Accounts, stage 1: tables, roles, account status, settings, the audit log and the mail queue.
 *
 * Every NetID that signs in gets an account in the Pending role. On first sign-in the person chooses
 * Student or Faculty (students add major and expected graduation year) and agrees to the privacy notice
 * and terms of use. An Administrator then approves or declines the account.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const CIC_ACCT_DB = 3;           // bump when a table changes
const CIC_ACCT_ROLES = 2;        // bump when a role or capability changes

/* ---------- Tables ---------- */
function cic_acct_tables() {
	global $wpdb;
	return [
		'log'     => $wpdb->prefix . 'cic_log',
		'consent' => $wpdb->prefix . 'cic_consent',
		'signups' => $wpdb->prefix . 'cic_signups',
		'mailq'   => $wpdb->prefix . 'cic_mailq',
	];
}

function cic_acct_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = cic_acct_tables(); $c = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE {$t['log']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		at datetime NOT NULL,
		actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
		subject_id bigint(20) unsigned NOT NULL DEFAULT 0,
		action varchar(40) NOT NULL DEFAULT '',
		detail text NOT NULL,
		PRIMARY KEY  (id),
		KEY at (at),
		KEY subject_id (subject_id)
	) $c;" );
	dbDelta( "CREATE TABLE {$t['consent']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		items varchar(255) NOT NULL DEFAULT '',
		version varchar(20) NOT NULL DEFAULT '',
		at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id)
	) $c;" );
	dbDelta( "CREATE TABLE {$t['signups']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		event_key char(32) NOT NULL,
		event_ts bigint(20) NOT NULL,
		event_title varchar(255) NOT NULL DEFAULT '',
		event_when varchar(120) NOT NULL DEFAULT '',
		event_loc varchar(255) NOT NULL DEFAULT '',
		user_id bigint(20) unsigned NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'confirmed',
		checked_in datetime NULL DEFAULT NULL,
		reminded tinyint(1) NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY one_per_user (event_key,event_ts,user_id),
		KEY user_id (user_id)
	) $c;" );
	dbDelta( "CREATE TABLE {$t['mailq']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		to_addr varchar(255) NOT NULL,
		subject varchar(255) NOT NULL,
		body longtext NOT NULL,
		args text NOT NULL,
		created datetime NOT NULL,
		sent_at datetime NULL DEFAULT NULL,
		tries tinyint(3) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY sent_at (sent_at)
	) $c;" );
	update_option( 'cic_acct_db', CIC_ACCT_DB, false );
}

/* ---------- Roles ---------- */
function cic_acct_install_roles() {
	$caps = [ 'read' => true ];
	foreach ( [
		'ci_pending' => [ 'Pending', [ 'read' => true ] ],
		'ci_student' => [ 'Student', $caps + [ 'cic_student' => true, 'cic_events' => true, 'cic_track_jobs' => true ] ],
		'ci_faculty' => [ 'Faculty', $caps + [ 'cic_faculty' => true, 'cic_events' => true ] ],
	] as $role => [ $name, $c ] ) {
		remove_role( $role );
		add_role( $role, $name, $c );
	}
	$admin = get_role( 'administrator' );
	if ( $admin ) foreach ( [ 'cic_manage_accounts', 'cic_events', 'cic_track_jobs' ] as $cap ) $admin->add_cap( $cap );
	update_option( 'cic_acct_roles', CIC_ACCT_ROLES, false );
}

/** Run table and role setup whenever the plugin version moves (updates don't run activation hooks). */
add_action( 'plugins_loaded', function () {
	if ( (int) get_option( 'cic_acct_db' ) < CIC_ACCT_DB ) cic_acct_install_tables();
	if ( (int) get_option( 'cic_acct_roles' ) < CIC_ACCT_ROLES ) cic_acct_install_roles();
}, 5 );

/* ---------- Settings ---------- */
const CIC_ACCT_DEFAULTS = [
	'live'      => 0,   // 0 = preview: only signed-in people and Administrators see account features
	'reminders' => 1,   // event reminder emails the day before
	'seniors'   => 1,   // personal-email reminders to graduating students
	'batch'     => 20,  // emails sent per run of the mail queue (every 5 minutes)
	'test'      => 0,   // show a test event to Administrators and site (non-NetID) test accounts
	'test_cap'  => 1,   // its sign-up limit
	'test_off'  => 0,   // its sign-up switched off
];
/** A user meta value that should be an array (get_user_meta returns '' when it's missing, and (array) '' is [''] ). */
function cic_umeta_arr( $uid, $key ) { $v = get_user_meta( $uid, $key, true ); return is_array( $v ) ? $v : []; }

function cic_acct_opts() { return wp_parse_args( (array) get_option( 'cic_acct', [] ), CIC_ACCT_DEFAULTS ); }

/** Whether visitors see sign-in and account features. Signed-in people always do. */
function cic_acct_visible() { return ! empty( cic_acct_opts()['live'] ) || is_user_logged_in(); }

/* ---------- Account status ---------- */
const CIC_ACCT_MAJORS = [ 'gd' => 'Graphic Design', 'id' => 'Industrial Design', 'other' => 'Other' ];

function cic_is_admin_user( $u ) { return $u && user_can( $u, 'manage_options' ); }

/** Role key used across the site: admin, student, faculty, pending, or '' for none. */
function cic_user_kind( $u ) {
	$u = is_numeric( $u ) ? get_userdata( $u ) : $u;
	if ( ! $u ) return '';
	if ( cic_is_admin_user( $u ) ) return 'admin';
	$roles = (array) $u->roles;
	if ( in_array( 'ci_student', $roles, true ) ) return 'student';
	if ( in_array( 'ci_faculty', $roles, true ) ) return 'faculty';
	if ( in_array( 'ci_pending', $roles, true ) ) return 'pending';
	return '';
}

/** pending | approved | declined. Administrators are always approved. */
function cic_user_status( $u ) {
	$u = is_numeric( $u ) ? get_userdata( $u ) : $u;
	if ( ! $u ) return '';
	$k = cic_user_kind( $u );
	if ( $k === 'admin' || $k === 'student' || $k === 'faculty' ) return 'approved';
	return get_user_meta( $u->ID, 'cic_status', true ) === 'declined' ? 'declined' : 'pending';
}

function cic_user_netid( $u ) {
	$u = is_numeric( $u ) ? get_userdata( $u ) : $u;
	if ( ! $u ) return '';
	$login = strtolower( (string) $u->user_login );
	return preg_replace( '/@illinois\.edu$/', '', $login );
}

function cic_user_major_label( $uid ) {
	$m = get_user_meta( $uid, 'cic_major', true );
	if ( $m === 'other' ) return trim( (string) get_user_meta( $uid, 'cic_major_other', true ) ) ?: 'Other';
	return CIC_ACCT_MAJORS[ $m ] ?? '';
}

/** Graduating this academic year: expected graduation year is the current year and it's before July. */
function cic_is_senior( $uid ) {
	if ( cic_user_kind( $uid ) !== 'student' ) return false;
	$y = (int) get_user_meta( $uid, 'cic_grad_year', true );
	$now = (int) wp_date( 'Y' ); $m = (int) wp_date( 'n' );
	return $y === $now && $m <= 6;
}

function cic_profile( $uid ) {
	return wp_parse_args( cic_umeta_arr( $uid, 'cic_profile' ), [ 'about' => '', 'experience' => '', 'education' => '', 'portfolio' => '', 'phone' => '', 'personal_email' => '' ] );
}

/* ---------- Audit log ---------- */
function cic_log( $action, $subject_id = 0, $detail = '', $actor_id = null ) {
	global $wpdb;
	$wpdb->insert( cic_acct_tables()['log'], [
		'at' => current_time( 'mysql', true ), 'actor_id' => $actor_id === null ? get_current_user_id() : (int) $actor_id,
		'subject_id' => (int) $subject_id, 'action' => substr( (string) $action, 0, 40 ), 'detail' => is_string( $detail ) ? $detail : wp_json_encode( $detail ),
	] );
}

function cic_log_label( $action ) {
	return [
		'account_created' => 'Account created', 'advising_cancelled' => 'Cancelled advising', 'advising_moved' => 'Moved advising', 'inquiry_followup' => 'Inquiry follow-up', 'onboarded' => 'Chose role and details', 'approved' => 'Approved', 'declined' => 'Declined',
		'role_changed' => 'Role changed', 'details_changed' => 'Details changed by an Administrator', 'agreed' => 'Agreed to the privacy notice and terms',
		'sharing' => 'Sharing changed', 'file_uploaded' => 'File uploaded', 'file_removed' => 'File removed', 'file_viewed' => 'File opened',
		'signup' => 'Event sign-up', 'signup_cancel' => 'Event sign-up cancelled', 'waitlist_promoted' => 'Moved off the waitlist', 'checked_in' => 'Checked in',
		'deleted' => 'Account deleted', 'settings' => 'Account settings changed',
	][ $action ] ?? $action;
}

/* ---------- Mail queue: bulk email in small batches (campus relay limits) ---------- */
function cic_mailq_add( $to, $subject, $html, $args = [] ) {
	global $wpdb;
	$wpdb->insert( cic_acct_tables()['mailq'], [ 'to_addr' => $to, 'subject' => $subject, 'body' => $html, 'args' => wp_json_encode( $args ), 'created' => current_time( 'mysql', true ) ] );
}

function cic_mailq_run() {
	global $wpdb;
	$t = cic_acct_tables()['mailq']; $n = max( 1, min( 100, (int) cic_acct_opts()['batch'] ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE sent_at IS NULL AND tries < 3 ORDER BY id ASC LIMIT %d", $n ) );
	foreach ( (array) $rows as $r ) {
		$ok = cic_mail( $r->to_addr, $r->subject, $r->body, (array) json_decode( $r->args, true ) );
		if ( $ok ) $wpdb->update( $t, [ 'sent_at' => current_time( 'mysql', true ), 'tries' => $r->tries + 1 ], [ 'id' => $r->id ] );
		else $wpdb->update( $t, [ 'tries' => $r->tries + 1 ], [ 'id' => $r->id ] );
	}
}

/* ---------- Cron ---------- */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'cic_acct_mailq' ) ) wp_schedule_event( time() + 120, 'cic_5min', 'cic_acct_mailq' );
	if ( ! wp_next_scheduled( 'cic_acct_daily' ) ) {
		// 7:00 am Central tomorrow (or today if still before 7)
		$tz = new DateTimeZone( 'America/Chicago' ); $d = new DateTime( 'today 07:00', $tz );
		if ( $d->getTimestamp() <= time() ) $d->modify( '+1 day' );
		wp_schedule_event( $d->getTimestamp(), 'daily', 'cic_acct_daily' );
	}
} );
add_action( 'cic_acct_mailq', 'cic_mailq_run' );

/** Daily: event reminders, senior reminders, and retention (declined requests, logs and sent mail after 90 days). */
add_action( 'cic_acct_daily', function () {
	if ( function_exists( 'cic_signup_queue_reminders' ) ) cic_signup_queue_reminders();
	if ( function_exists( 'cic_seniors_daily' ) ) cic_seniors_daily();
	cic_acct_retention();
} );

function cic_acct_retention() {
	global $wpdb;
	$t = cic_acct_tables(); $cut = gmdate( 'Y-m-d H:i:s', time() - 90 * DAY_IN_SECONDS );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t['log']} WHERE at < %s", $cut ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t['mailq']} WHERE sent_at IS NOT NULL AND sent_at < %s", $cut ) );
	$declined = get_users( [ 'role' => 'ci_pending', 'meta_key' => 'cic_status', 'meta_value' => 'declined', 'fields' => 'ID', 'number' => 200 ] );
	if ( $declined ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $declined as $uid ) {
			$at = (int) get_user_meta( $uid, 'cic_declined_at', true );
			if ( $at && $at < time() - 90 * DAY_IN_SECONDS ) { cic_acct_delete_user_data( $uid ); wp_delete_user( $uid ); }
		}
	}
}

/** Remove everything the accounts system holds for a user (files, sign-ups, consent). Logs keep their 90 days. */
function cic_acct_delete_user_data( $uid ) {
	global $wpdb;
	$t = cic_acct_tables();
	if ( function_exists( 'cic_files_delete_all' ) ) cic_files_delete_all( $uid );
	// Free their places first so the next person on each waitlist moves up.
	$freed = $wpdb->get_results( $wpdb->prepare( "SELECT event_key, event_ts FROM {$t['signups']} WHERE user_id = %d AND status = 'confirmed' AND event_ts > %d", $uid, time() ) );
	$wpdb->delete( $t['signups'], [ 'user_id' => $uid ] );
	if ( function_exists( 'cic_signup_promote' ) ) foreach ( $freed as $f ) cic_signup_promote( $f->event_key, (int) $f->event_ts );
	$wpdb->delete( $t['consent'], [ 'user_id' => $uid ] );
}
add_action( 'delete_user', function ( $uid ) { cic_acct_delete_user_data( $uid ); cic_log( 'deleted', $uid ); } );

/* ---------- Emails about accounts (personal: they come from the "Personal emails come from" address) ---------- */
function cic_acct_mail_decision( $uid, $approved, $note = '' ) {
	$u = get_userdata( $uid ); if ( ! $u || ! is_email( $u->user_email ) ) return;
	$first = $u->first_name ?: ( explode( ' ', (string) $u->display_name )[0] ?: 'there' );
	$acct = function_exists( 'ci_page_url' ) ? ci_page_url( 'account' ) : home_url( '/account/' );
	if ( $approved ) {
		$role = cic_user_kind( $u ) === 'faculty' ? 'faculty' : 'student';
		$html = '<p style="margin:0 0 10px;font-size:20px;font-family:Georgia,serif;font-weight:bold;">You’re approved, ' . esc_html( $first ) . '.</p>'
			. '<p style="margin:0 0 12px;">Your Careers &amp; Industry ' . $role . ' account is ready. ' . ( $role === 'student' ? 'Save and track jobs, sign up for events, and set up your profile.' : 'You can now sign up for events from your account.' ) . '</p>'
			. ( $note ? '<p style="margin:0 0 12px;padding:12px;background:#F8F6F2;">' . nl2br( esc_html( $note ) ) . '</p>' : '' )
			. cic_mail_button( $acct, 'Go to your account', true );
		cic_mail( $u->user_email, 'Your Careers & Industry account is approved', $html );
	} else {
		$html = '<p style="margin:0 0 10px;font-size:20px;font-family:Georgia,serif;font-weight:bold;">About your account request</p>'
			. '<p style="margin:0 0 12px;">Hi ' . esc_html( $first ) . ', we weren’t able to approve your Careers &amp; Industry account request.</p>'
			. ( $note ? '<p style="margin:0 0 12px;padding:12px;background:#F8F6F2;">' . nl2br( esc_html( $note ) ) . '</p>' : '' )
			. '<p style="margin:0;">If you think this is a mistake, reply to this email.</p>';
		cic_mail( $u->user_email, 'About your Careers & Industry account request', $html );
	}
}

/** Approve or decline an account. $role = student|faculty (approve), $note shown to the person. */
function cic_acct_decide( $uid, $approve, $role = '', $note = '' ) {
	$u = get_userdata( $uid ); if ( ! $u || cic_is_admin_user( $u ) ) return new WP_Error( 'cic_acct', 'That account can’t be changed here.' );
	if ( $approve ) {
		$role = $role ?: ( get_user_meta( $uid, 'cic_req_role', true ) ?: 'student' );
		if ( ! in_array( $role, [ 'student', 'faculty' ], true ) ) return new WP_Error( 'cic_acct', 'Choose Student or Faculty.' );
		$u->set_role( 'ci_' . $role );
		update_user_meta( $uid, 'cic_status', 'approved' );
		update_user_meta( $uid, 'cic_approved_at', time() );
		delete_user_meta( $uid, 'cic_declined_at' );
		cic_log( 'approved', $uid, 'As ' . ucfirst( $role ) . ( $note ? '. Note: ' . $note : '' ) );
	} else {
		$u->set_role( 'ci_pending' );
		update_user_meta( $uid, 'cic_status', 'declined' );
		update_user_meta( $uid, 'cic_declined_at', time() );
		cic_log( 'declined', $uid, $note );
	}
	update_user_meta( $uid, 'cic_decision_note', $note );
	cic_acct_mail_decision( $uid, $approve, $note );
	return true;
}

/** Tell Industry Relations a new account is waiting (sent once, when someone first sends their details). */
function cic_acct_mail_new_request( $uid ) {
	$u = get_userdata( $uid ); if ( ! $u ) return;
	$to = function_exists( 'cic_adv_opts' ) ? cic_adv_opts()['notify'] : get_option( 'admin_email' );
	$role = get_user_meta( $uid, 'cic_req_role', true ) === 'student' ? 'Student, ' . cic_user_major_label( $uid ) . ', class of ' . (int) get_user_meta( $uid, 'cic_grad_year', true ) : 'Faculty';
	$html = '<p style="margin:0 0 10px;font-size:20px;font-family:Georgia,serif;font-weight:bold;">New account waiting for approval</p>'
		. '<p style="margin:0 0 12px;">' . esc_html( $u->display_name ) . ' (' . esc_html( cic_user_netid( $u ) ) . ') signed in with their NetID and asked for a <b>' . esc_html( $role ) . '</b> account.</p>'
		. cic_mail_button( admin_url( 'admin.php?page=cic-accounts' ), 'Review accounts', true );
	cic_mail( $to, 'New account to approve: ' . $u->display_name, $html );
}
