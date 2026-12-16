<?php
/**
 * Accounts, stage 1: tables, roles, account status, settings, the audit log and the mail queue.
 *
 * Every NetID that signs in gets an account in the Pending role. On first sign-in the person chooses
 * Student or Faculty (students add major and expected graduation year) and agrees to the privacy notice
 * and terms of use. An Administrator then approves or declines the account.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_ACCT_DB    = 8;           // bump when a table changes
const CIC_ACCT_ROLES = 3;        // bump when a role or capability changes

/* ---------- Tables ---------- */
function cic_acct_tables() {
	global $wpdb;
	return [
		'log'     => $wpdb->prefix . 'cic_log',
		'consent' => $wpdb->prefix . 'cic_consent',
		'signups' => $wpdb->prefix . 'cic_signups',
		'mailq'   => $wpdb->prefix . 'cic_mailq',
		'invites' => $wpdb->prefix . 'cic_invites',
	];
}

function cic_acct_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = cic_acct_tables();
	$c = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$t['log']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		at datetime NOT NULL,
		actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
		subject_id bigint(20) unsigned NOT NULL DEFAULT 0,
		action varchar(40) NOT NULL DEFAULT '',
		detail text NOT NULL,
		PRIMARY KEY  (id),
		KEY at (at),
		KEY subject_id (subject_id),
		KEY actor_id (actor_id),
		KEY action_at (action,at)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['consent']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		items varchar(255) NOT NULL DEFAULT '',
		version varchar(20) NOT NULL DEFAULT '',
		at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['signups']} (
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
		KEY user_id (user_id),
		KEY event_ts (event_ts)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['mailq']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		to_addr varchar(255) NOT NULL,
		subject varchar(255) NOT NULL,
		body longtext NOT NULL,
		args text NOT NULL,
		created datetime NOT NULL,
		sent_at datetime NULL DEFAULT NULL,
		tries tinyint(3) unsigned NOT NULL DEFAULT 0,
		next_try datetime NULL DEFAULT NULL,
		sys tinyint(1) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY sent_at (sent_at),
		KEY to_addr (to_addr(191))
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['invites']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		token char(64) NOT NULL,
		email varchar(190) NOT NULL,
		role varchar(20) NOT NULL,
		org_id bigint(20) unsigned NOT NULL DEFAULT 0,
		inviter_id bigint(20) unsigned NOT NULL DEFAULT 0,
		note text NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'sent',
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY token (token),
		KEY inviter_id (inviter_id),
		KEY user_id (user_id),
		KEY email (email)
	) $c;"
	);
	// Rows the old queue gave up on (three tries, no next_try yet) stay given up, so they aren't sent late; they're deleted 90 days on
	$wpdb->query( $wpdb->prepare( "UPDATE {$t['mailq']} SET tries = %d, next_try = created WHERE sent_at IS NULL AND tries >= 3 AND next_try IS NULL", CIC_MAILQ_TRIES ) );
	update_option( 'cic_acct_db', CIC_ACCT_DB, true ); // autoloaded: it's checked on every request
}

/* ---------- Roles ---------- */
function cic_acct_install_roles() {
	$caps = [ 'read' => true ];
	foreach ( [
		'ci_pending'   => [ 'Pending', [ 'read' => true ] ],
		'ci_student'   => [
			'Student',
			$caps + [
				'cic_student'    => true,
				'cic_events'     => true,
				'cic_track_jobs' => true,
			],
		],
		'ci_faculty'   => [
			'Faculty',
			$caps + [
				'cic_faculty'     => true,
				'cic_events'      => true,
				'cic_submit_jobs' => true,
				'cic_propose'     => true,
				'cic_directory'   => true,
				'cic_invite'      => true,
			],
		],
		'ci_employer'  => [
			'Employer Partner',
			$caps + [
				'cic_partner'     => true,
				'cic_events'      => true,
				'cic_submit_jobs' => true,
				'cic_propose'     => true,
				'cic_directory'   => true,
				'cic_invite'      => true,
			],
		],
		'ci_community' => [
			'Community Partner',
			$caps + [
				'cic_partner'     => true,
				'cic_events'      => true,
				'cic_submit_jobs' => true,
				'cic_propose'     => true,
				'cic_directory'   => true,
				'cic_invite'      => true,
			],
		],
		'ci_alumni'    => [
			'Alumni',
			$caps + [
				'cic_alumni'     => true,
				'cic_events'     => true,
				'cic_track_jobs' => true,
				'cic_propose'    => true,
				'cic_directory'  => true,
				'cic_invite'     => true,
			],
		],
	] as $role => [ $name, $c ] ) {
		remove_role( $role );
		add_role( $role, $name, $c );
	}
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( [ 'cic_manage_accounts', 'cic_events', 'cic_track_jobs', 'cic_submit_jobs', 'cic_propose', 'cic_directory', 'cic_invite' ] as $cap ) {
			$admin->add_cap( $cap );
		}
	}
	update_option( 'cic_acct_roles', CIC_ACCT_ROLES, false );
}

/** Run table and role setup whenever the plugin version moves (updates don't run activation hooks). */
add_action(
	'plugins_loaded',
	function () {
		if ( (int) get_option( 'cic_acct_db' ) < CIC_ACCT_DB ) {
			cic_acct_install_tables();
		}
		if ( (int) get_option( 'cic_acct_roles' ) < CIC_ACCT_ROLES ) {
			cic_acct_install_roles();
		}
	},
	5
);

/* ---------- Settings ---------- */
const CIC_ACCT_DEFAULTS = [
	'live'        => 0,   // 0 = preview: only signed-in people and Administrators see account features
	'reminders'   => 1,   // event reminder emails the day before
	'seniors'     => 1,   // personal-email reminders to graduating students
	'batch'       => 20,  // emails sent per run of the mail queue (every 5 minutes)
	'test'        => 0,   // show a test event to Administrators and site (non-NetID) test accounts
	'test_cap'    => 1,   // its sign-up limit
	'test_off'    => 0,   // its sign-up switched off
	'convert'     => 1,   // June Student to Alumni conversion runs automatically
	'convert_day' => 1, // on or after this day in June
	'external'    => 0,   // partner and alumni sign-up open to anyone (otherwise invitation only)
	'soon'        => 0,   // Coming Soon mode: only Approved accounts, Administrators and Editors can use the site
];
/** A user meta value that should be an array (get_user_meta returns '' when it's missing, and (array) '' is [''] ). */
function cic_umeta_arr( $uid, $key ) {
	$v = get_user_meta( $uid, $key, true );
	return is_array( $v ) ? $v : []; }

/** A post's title without WordPress's "Private:" prefix (our records are private posts). */
function cic_ptitle( $id ) {
	return (string) get_post_field( 'post_title', $id ); }

function cic_acct_opts() {
	return wp_parse_args( (array) get_option( 'cic_acct', [] ), CIC_ACCT_DEFAULTS ); }

/** Whether visitors see sign-in and account features. Signed-in people always do. */
function cic_acct_visible() {
	return ! empty( cic_acct_opts()['live'] ) || is_user_logged_in(); }

/* ---------- Account status ---------- */
const CIC_ACCT_MAJORS = [
	'gd'    => 'Graphic Design',
	'id'    => 'Industrial Design',
	'other' => 'Other',
];

function cic_is_admin_user( $u ) {
	return $u && user_can( $u, 'manage_options' ); }

/** Role key used across the site: admin, student, faculty, pending, or '' for none. */
function cic_user_kind( $u ) {
	$u = is_numeric( $u ) ? get_userdata( $u ) : $u;
	if ( ! $u ) {
		return '';
	}
	if ( cic_is_admin_user( $u ) ) {
		return 'admin';
	}
	$roles = (array) $u->roles;
	if ( in_array( 'ci_student', $roles, true ) ) {
		return 'student';
	}
	if ( in_array( 'ci_faculty', $roles, true ) ) {
		return 'faculty';
	}
	if ( in_array( 'ci_employer', $roles, true ) ) {
		return 'employer';
	}
	if ( in_array( 'ci_community', $roles, true ) ) {
		return 'community';
	}
	if ( in_array( 'ci_alumni', $roles, true ) ) {
		return 'alumni';
	}
	if ( in_array( 'ci_pending', $roles, true ) ) {
		return 'pending';
	}
	return '';
}

/** pending | approved | declined. Administrators are always approved. */
function cic_user_status( $u ) {
	$u = is_numeric( $u ) ? get_userdata( $u ) : $u;
	if ( ! $u ) {
		return '';
	}
	$k = cic_user_kind( $u );
	if ( in_array( $k, [ 'admin', 'student', 'faculty', 'employer', 'community', 'alumni' ], true ) ) {
		return 'approved';
	}
	$s = get_user_meta( $u->ID, 'cic_status', true );
	// suspended and removed accounts are moved to the Pending role (no capabilities) until reactivated
	return in_array( $s, [ 'declined', 'unverified', 'suspended', 'removed' ], true ) ? $s : 'pending';
}

function cic_user_netid( $u ) {
	$u = is_numeric( $u ) ? get_userdata( $u ) : $u;
	if ( ! $u ) {
		return '';
	}
	$login = strtolower( (string) $u->user_login );
	return preg_replace( '/@illinois\.edu$/', '', $login );
}

function cic_user_major_label( $uid ) {
	$m = get_user_meta( $uid, 'cic_major', true );
	if ( $m === 'other' ) {
		return trim( (string) get_user_meta( $uid, 'cic_major_other', true ) ) ?: 'Other';
	}
	return CIC_ACCT_MAJORS[ $m ] ?? '';
}

/** Graduating this academic year: expected graduation year is the current year and it's before July. */
function cic_is_senior( $uid ) {
	if ( cic_user_kind( $uid ) !== 'student' ) {
		return false;
	}
	$y   = (int) get_user_meta( $uid, 'cic_grad_year', true );
	$now = (int) wp_date( 'Y' );
	$m   = (int) wp_date( 'n' );
	return $y === $now && $m <= 6;
}

function cic_profile( $uid ) {
	return wp_parse_args(
		cic_umeta_arr( $uid, 'cic_profile' ),
		[
			'about'          => '',
			'experience'     => '',
			'education'      => '',
			'portfolio'      => '',
			'phone'          => '',
			'personal_email' => '',
		]
	);
}

/* ---------- Audit log ---------- */
/** Activity log actions whose subject is a post ID: an Organization or a Contact. */
const CIC_LOG_ORG_ACTIONS = [ 'org_list_asked', 'org_unlisted', 'org_list_approved', 'org_list_declined', 'org_details_saved', 'org_public_saved', 'org_move_cut', 'org_relationship', 'contact_connected', 'contact_invited', 'contact_deleted', 'contact_erased', 'touchpoint_deleted', 'note_deleted', 'task_deleted' ];
/** Relationships actions: their details are staff-only (shown only with Manage relationships) and none is in a privacy export. */
const CIC_LOG_REL_ACTIONS = [ 'org_relationship', 'contact_connected', 'contact_invited', 'contact_deleted', 'contact_erased', 'touchpoint_deleted', 'note_deleted', 'task_deleted', 'rel_import', 'rel_export', 'plan_template_deleted', 'plan_template_applied', 'people_logged', 'saved_export', 'knowledge_deleted' ];
/** SQL that keeps only the activity log rows whose subject_id is an account (the names are constants, so they're safe inline). */
function cic_log_acct_sql() {
	return "action NOT IN ('" . implode( "','", CIC_LOG_ORG_ACTIONS ) . "')";
}
/** The account an activity log row is about: null when it has none, the account was deleted, or the row is about an organization. */
function cic_log_subject( $r ) {
	return $r->subject_id && ! in_array( $r->action, CIC_LOG_ORG_ACTIONS, true ) ? get_userdata( $r->subject_id ) : null;
}
/** An activity log row's detail as a staff screen shows it: a Relationships action's (CIC_LOG_REL_ACTIONS) only to people with Manage relationships (0 is whoever is signed in). */
function cic_log_detail( $r, $uid = 0 ) {
	if ( in_array( $r->action, CIC_LOG_REL_ACTIONS, true ) && ! ( function_exists( 'cic_rel_can' ) && cic_rel_can( $uid ) ) ) {
		return '';
	}
	return (string) $r->detail;
}

function cic_log( $action, $subject_id = 0, $detail = '', $actor_id = null ) {
	global $wpdb;
	// Acting on someone's behalf: record the Administrator as the one who did it, and say so. A line logged as the System (actor 0) never is, and doesn't ask who is signed in.
	$detail = is_string( $detail ) ? $detail : wp_json_encode( $detail );
	if ( 0 !== $actor_id && function_exists( 'cic_acting_admin' ) && ! in_array( $action, [ 'acting_start', 'acting_end' ], true ) && ( $a = cic_acting_admin() ) && ( $actor_id === null || (int) $actor_id === get_current_user_id() ) ) {
		$detail   = trim( $detail . ' (done by ' . get_userdata( $a )->display_name . ' on behalf of ' . wp_get_current_user()->display_name . ')' );
		$actor_id = $a;
	}
	$wpdb->insert(
		cic_acct_tables()['log'],
		[
			'at'         => current_time( 'mysql', true ),
			'actor_id'   => $actor_id === null ? get_current_user_id() : (int) $actor_id,
			'subject_id' => (int) $subject_id,
			'action'     => substr( (string) $action, 0, 40 ),
			'detail'     => is_string( $detail ) ? $detail : wp_json_encode( $detail ),
		]
	);
}

function cic_log_label( $action ) {
	return [
		'account_created'       => 'Account created',
		'email_edited'          => 'Email wording changed',
		'advising_cancelled'    => 'Cancelled advising',
		'advising_moved'        => 'Moved advising',
		'inquiry_followup'      => 'Inquiry follow-up',
		'onboarded'             => 'Chose role and details',
		'approved'              => 'Approved',
		'declined'              => 'Declined',
		'role_changed'          => 'Role changed',
		'details_changed'       => 'Details changed by an Administrator',
		'agreed'                => 'Agreed to the privacy notice and terms',
		'sharing'               => 'Sharing changed',
		'expo_optout'           => 'Expo invitations changed',
		'file_uploaded'         => 'File uploaded',
		'file_removed'          => 'File removed',
		'file_viewed'           => 'File opened',
		'signup'                => 'Event sign-up',
		'signup_cancel'         => 'Event sign-up cancelled',
		'event_cancelled'       => 'Event cancelled',
		'event_restored'        => 'Event restored',
		'event_duplicated'      => 'Event duplicated',
		'waitlist_promoted'     => 'Moved off the waitlist',
		'checked_in'            => 'Checked in',
		'deleted'               => 'Account deleted',
		'settings'              => 'Account settings changed',
		'org_created'           => 'Organization created',
		'orgs_moved'            => 'Old partner lists moved to organizations',
		'org_public_saved'      => 'Organization’s public details saved',
		'org_details_saved'     => 'Organization’s details saved by a Member',
		'org_list_asked'        => 'Asked for the organization to be Listed',
		'org_list_approved'     => 'Organization Listed (request approved)',
		'org_list_declined'     => 'Request to be Listed declined',
		'org_unlisted'          => 'Organization taken off the public page by a Member',
		'org_move_cut'          => 'Moving an old entry cut or left out details',
		'email_confirmed'       => 'Confirmed email',
		'email_changed'         => 'Email changed (to be confirmed again)',
		'ready_for_review'      => 'Ready for review',
		'signed_in'             => 'Signed in',
		'locked'                => 'Locked after failed sign-ins',
		'2fa_setup'             => 'Two-step verification set up',
		'2fa_reset'             => 'Two-step verification reset',
		'2fa_reset_sent'        => '2FA reset link sent',
		'pemail_sent'           => 'Personal email confirmation sent',
		'pemail_confirmed'      => 'Personal email confirmed',
		'password_changed'      => 'Password changed',
		'password_reset_sent'   => 'Password reset link sent',
		'org_linked'            => 'Linked to organization',
		'org_left'              => 'Removed from organization',
		'invite_sent'           => 'Invitation sent',
		'invite_accepted'       => 'Invitation accepted',
		'job_submitted'         => 'Job submitted',
		'job_decided'           => 'Job reviewed',
		'job_closed'            => 'Job closed',
		'proposal_submitted'    => 'Proposal submitted',
		'proposal_decided'      => 'Proposal reviewed',
		'proposal_withdrawn'    => 'Proposal withdrawn',
		'profile_viewed'        => 'Student profile viewed',
		'student_terms'         => 'Agreed to the student information terms',
		'emp_request'           => 'Asked to be an Employer Partner',
		'emp_decided'           => 'Employer Partner request reviewed',
		'suspended'             => 'Suspended',
		'reactivated'           => 'Reactivated',
		'permissions'           => 'Group permissions changed',
		'permissions_user'      => 'Permissions changed for this person',
		'rel_switch'            => 'Relationships module switched',
		'rel_permission'        => 'Manage relationships changed',
		'org_relationship'      => 'Relationship changed',
		'rel_upgrade'           => 'Relationships added to Organizations',
		'contact_connected'     => 'Contact connected to an account',
		'contact_invited'       => 'Contact invited to sign up',
		'contact_deleted'       => 'Contact deleted',
		'contact_erased'        => 'Contact erased',
		'touchpoint_deleted'    => 'Touchpoint deleted',
		'note_deleted'          => 'Note deleted',
		'task_deleted'          => 'Staff task deleted',
		'rel_import'            => 'Relationships imported',
		'rel_export'            => 'Relationships exported',
		'plan_template_deleted' => 'Plan template deleted',
		'plan_template_applied' => 'Plan template applied',
		'people_logged'         => 'Who took part logged',
		'saved_export'          => 'Saved jobs exported',
		'knowledge_deleted'     => 'Knowledge page deleted',
		'acting_start'          => 'Administrator started acting for them',
		'acting_end'            => 'Administrator stopped acting for them',
		'converted'             => 'Became an Alumni account',
		'conversion_run'        => 'June conversion ran',
		'conversion_reminder'   => 'Personal-email reminders sent',
		'photo_uploaded'        => 'Photo uploaded',
		'public_on'             => 'Made alumni profile public',
		'public_off'            => 'Made alumni profile private',
		'admin_created'         => 'Made an Administrator',
		'admin_removed'         => 'No longer an Administrator',
		'report_export'         => 'Report downloaded',
		'rev_book'              => 'Booked a portfolio review',
		'rev_cancel'            => 'Cancelled a portfolio review',
		'rev_withdraw'          => 'Withdrew from a portfolio review event',
		'rev_wait'              => 'Joined a portfolio review waitlist',
		'rev_file'              => 'Reviewer opened a portfolio',
		'copy_migrated'         => 'Page wording moved to the new defaults',
		'posthog_queued'        => 'Queued for deletion from PostHog',
		'posthog_deleted'       => 'Deleted from PostHog',
		'posthog_failed'        => 'Deletion from PostHog failed; trying again',
	][ $action ] ?? $action;
}

/* ---------- Mail queue: bulk email in small batches (campus relay limits) ---------- */
/** Queue one email. Returns whether it was written to the queue. */
function cic_mailq_add( $to, $subject, $html, $args = [] ) {
	global $wpdb;
	return false !== $wpdb->insert(
		cic_acct_tables()['mailq'],
		[
			'to_addr' => $to,
			'subject' => $subject,
			'body'    => $html,
			'args'    => wp_json_encode( $args ),
			'created' => current_time( 'mysql', true ),
			'sys'     => empty( $args['system'] ) ? 0 : 1, // a sign-in email (a reset or confirmation link): someone is waiting for it
		]
	);
}

/** Tries a queued email gets before it's given up: shown as "couldn't be sent" and deleted 90 days on. */
const CIC_MAILQ_TRIES = 5;

/** PURE. Seconds before a queued email is tried again after its $tries-th failed try (5, 30, then 120 minutes), or null once it has had all its tries. */
function cic_mailq_wait( $tries ) {
	if ( $tries >= CIC_MAILQ_TRIES ) {
		return null;
	}
	return [
		1 => 5 * 60,
		2 => 30 * 60,
	][ $tries ] ?? 120 * 60;
}

function cic_mailq_run() {
	global $wpdb;
	// sign-in emails first (someone is waiting for the link), then the oldest; a backlog of bulk mail can't hold up a reset
	$t    = cic_acct_tables()['mailq'];
	$n    = max( 1, min( 100, (int) cic_acct_opts()['batch'] ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE sent_at IS NULL AND tries < %d AND ( next_try IS NULL OR next_try <= %s ) ORDER BY sys DESC, id ASC LIMIT %d", CIC_MAILQ_TRIES, current_time( 'mysql', true ), $n ) );
	foreach ( (array) $rows as $r ) {
		$tries = (int) $r->tries + 1;
		// Claim the row before sending: only the run whose update changes it sends it. The next try is set now, so a failed
		// send (or a run that stops mid-send) waits as long as cic_mailq_wait() says; the last try's time is when it gave up.
		$claimed = $wpdb->query( $wpdb->prepare( "UPDATE $t SET tries = %d, next_try = %s WHERE id = %d AND sent_at IS NULL AND tries = %d", $tries, gmdate( 'Y-m-d H:i:s', time() + (int) cic_mailq_wait( $tries ) ), $r->id, $r->tries ) );
		if ( 1 !== (int) $claimed ) {
			continue; // another run has it
		}
		$a = (array) json_decode( $r->args, true );
		// a sign-in email (a reset or confirmation link) comes from the site's own address, as when it's sent straight away
		$ok = ! empty( $a['system'] ) && function_exists( 'cic_mail_system' ) ? cic_mail_system( $r->to_addr, $r->subject, $r->body ) : cic_mail( $r->to_addr, $r->subject, $r->body, $a );
		if ( $ok ) {
			$wpdb->update( $t, [ 'sent_at' => current_time( 'mysql', true ) ], [ 'id' => $r->id ] );
		}
	}
}

/* ---------- Cron ---------- */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'cic_acct_mailq' ) ) {
			wp_schedule_event( time() + 120, 'cic_5min', 'cic_acct_mailq' );
		}
		if ( ! wp_next_scheduled( 'cic_acct_daily' ) ) {
			// 7:00 am Central tomorrow (or today if still before 7)
			$tz = new DateTimeZone( 'America/Chicago' );
			$d  = new DateTime( 'today 07:00', $tz );
			if ( $d->getTimestamp() <= time() ) {
				$d->modify( '+1 day' );
			}
			wp_schedule_event( $d->getTimestamp(), 'daily', 'cic_acct_daily' );
		}
	}
);
add_action( 'cic_acct_mailq', 'cic_mailq_run' );

/** Daily: event reminders, senior reminders, Review reminders, the plan steps that tick themselves (before the staff task emails, so a step just ticked isn't emailed), the people who took part in events just over (linked to Contacts and logged), the staff task emails, and retention (declined requests, logs and sent mail after 90 days). */
add_action(
	'cic_acct_daily',
	function () {
		if ( function_exists( 'cic_signup_queue_reminders' ) ) {
			cic_signup_queue_reminders();
		}
		if ( function_exists( 'cic_seniors_daily' ) ) {
			cic_seniors_daily();
		}
		if ( function_exists( 'cic_rev_remind' ) ) {
			cic_rev_remind();
		}
		if ( function_exists( 'cic_plan_tick' ) ) { // first, so a plan step it ticks isn't emailed as due or overdue this run
			cic_plan_tick( time() );
		}
		if ( function_exists( 'cic_people_tick' ) ) { // the people who took part in events over in the last 30 days
			cic_people_tick( time() );
		}
		if ( function_exists( 'cic_task_tick' ) ) {
			cic_task_tick( time() );
		}
		cic_acct_retention();
	}
);

function cic_acct_retention() {
	global $wpdb;
	$t   = cic_acct_tables();
	$cut = gmdate( 'Y-m-d H:i:s', time() - 90 * DAY_IN_SECONDS );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t['log']} WHERE at < %s", $cut ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t['mailq']} WHERE sent_at IS NOT NULL AND sent_at < %s", $cut ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t['mailq']} WHERE sent_at IS NULL AND tries >= %d AND next_try < %s", CIC_MAILQ_TRIES, $cut ) ); // gave up: 90 days after the last try
	// only those declined over 90 days ago, so 200 recent ones can't keep older ones waiting
	$declined = get_users(
		[
			'role'       => 'ci_pending',
			'meta_query' => [
				[
					'key'   => 'cic_status',
					'value' => 'declined',
				],
				[
					'key'     => 'cic_declined_at',
					'value'   => time() - 90 * DAY_IN_SECONDS,
					'compare' => '<',
					'type'    => 'NUMERIC',
				],
			],
			'fields'     => 'ID',
			'number'     => 200,
		]
	);
	if ( $declined ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $declined as $uid ) {
			$at = (int) get_user_meta( $uid, 'cic_declined_at', true );
			if ( $at && $at < time() - 90 * DAY_IN_SECONDS ) {
				cic_acct_delete_user_data( $uid );
				wp_delete_user( $uid ); }
		}
	}
}

/** Remove everything the accounts system holds for a user (files, sign-ups, consent). Logs keep their 90 days. */
function cic_acct_delete_user_data( $uid ) {
	global $wpdb;
	$t = cic_acct_tables();
	if ( function_exists( 'cic_files_delete_all' ) ) {
		cic_files_delete_all( $uid );
	}
	// Free their places first so the next person on each waitlist moves up.
	$freed = $wpdb->get_results( $wpdb->prepare( "SELECT event_key, event_ts FROM {$t['signups']} WHERE user_id = %d AND status = 'confirmed' AND event_ts > %d", $uid, time() ) );
	$wpdb->delete( $t['signups'], [ 'user_id' => $uid ] );
	if ( function_exists( 'cic_signup_promote_now' ) ) {
		foreach ( $freed as $f ) {
			cic_signup_promote_now( $f->event_key, (int) $f->event_ts ); // under the sign-up lock (Q12)
		}
	}
	$wpdb->delete( $t['consent'], [ 'user_id' => $uid ] );
	if ( function_exists( 'cic_org_list_req_drop' ) ) { // a waiting request to list an organization names them
		cic_org_list_req_drop( (int) $uid );
	}
	if ( function_exists( 'cic_expo_tables' ) ) { // Expo Attendee rows (the privacy eraser takes them under each Expo's lock first)
		$wpdb->delete( cic_expo_tables()['attendees'], [ 'user_id' => $uid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		// matched by email only if this account proved it owns the address, as the privacy delete_user step does: an
		// unconfirmed or declined sign-up with someone else's address must not take that person's Expo records with it
		$u    = get_userdata( $uid );
		$mail = $u && function_exists( 'cic_email_verified' ) && cic_email_verified( $u ) && ! in_array( (string) get_user_meta( $u->ID, 'cic_status', true ), [ 'unverified', 'declined' ], true ) ? (string) $u->user_email : '';
		if ( function_exists( 'cic_expo_erase_person' ) ) { // Program Pitches, Program roles and choices; Workshop Places go to the waitlists
			cic_expo_erase_person( $mail, (int) $uid, true );
		}
		if ( function_exists( 'cic_expo_erase_after' ) ) { // Expo Survey answers and Return Invitations
			cic_expo_erase_after( $mail, (int) $uid, true );
		}
	}
}
add_action(
	'delete_user',
	function ( $uid ) {
		cic_acct_delete_user_data( $uid );
		cic_log( 'deleted', $uid );
	}
);

/* ---------- Emails about accounts (personal: they come from the "Personal emails come from" address) ---------- */
cic_email_def(
	'acct_approved',
	[
		'group'   => 'Accounts',
		'label'   => 'Account approved',
		'to'      => 'The person',
		'subject' => 'Your Careers & Industry account is approved',
		'body'    => "# You’re approved, {first}.\n\nYour Careers & Industry {kind} account is ready. {can_do}\n\n{note}\n\n[Go to your account]({account_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'kind'        => 'Their kind of account (student, employer partner…)',
			'can_do'      => 'A sentence on what that kind of account can do',
			'note'        => 'Your note, if you wrote one when approving',
			'account_url' => 'Their account page',
		],
		'sample'  => [
			'first'       => 'Ada',
			'kind'        => 'student',
			'can_do'      => 'Save and track jobs, sign up for events, and set up your profile.',
			'note'        => 'Welcome aboard!',
			'account_url' => home_url( '/account/' ),
		],
	]
);
cic_email_def(
	'acct_declined',
	[
		'group'   => 'Accounts',
		'label'   => 'Account request declined',
		'to'      => 'The person',
		'subject' => 'About your Careers & Industry account request',
		'body'    => "# About your account request\n\nHi {first}, we weren’t able to approve your Careers & Industry account request.\n\n{note}\n\nIf you think this is a mistake, reply to this email.",
		'vars'    => [
			'first' => 'Their first name',
			'note'  => 'Your note, if you wrote one when declining',
		],
		'sample'  => [
			'first' => 'Ada',
			'note'  => 'We could only approve School of Art & Design students.',
		],
	]
);
cic_email_def(
	'acct_new_request',
	[
		'group'   => 'Accounts',
		'label'   => 'New account to approve (to you)',
		'to'      => 'Industry Relations (Notifications › New accounts)',
		'subject' => 'New account to approve: {name}',
		'body'    => "# New account waiting for approval\n\n{name} ({netid}) signed in with their NetID and asked for a **{role}** account.\n\n[Review accounts]({review_url})",
		'vars'    => [
			'name'       => 'Their name',
			'netid'      => 'Their NetID',
			'role'       => 'What they asked for (Student, major, class of…; or Faculty)',
			'review_url' => 'Accounts › Needs review',
		],
		'sample'  => [
			'name'       => 'Ada Student',
			'netid'      => 'astudent2',
			'role'       => 'Student, Industrial Design, class of 2027',
			'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ),
		],
	]
);
function cic_acct_mail_decision( $uid, $approved, $note = '' ) {
	$u = get_userdata( $uid );
	if ( ! $u || ! is_email( $u->user_email ) ) {
		return;
	}
	$first = $u->first_name ?: ( explode( ' ', (string) $u->display_name )[0] ?: 'there' );
	$acct  = function_exists( 'ci_page_url' ) ? ci_page_url( 'account' ) : home_url( '/account/' );
	$kind  = cic_user_kind( $u );
	$what  = [
		'student'   => [ 'student', 'Save and track jobs, sign up for events, and set up your profile.' ],
		'faculty'   => [ 'faculty', 'Submit jobs and events, invite partners and alumni, see students who share their profiles, and sign up for events.' ],
		'employer'  => [ 'employer partner', 'Post jobs, propose events and sponsored projects, invite colleagues, and see students who share their profiles.' ],
		'community' => [ 'community partner', 'Post jobs, propose events and sponsored projects, invite colleagues, and see students who share their profiles.' ],
		'alumni'    => [ 'alumni', 'Set up your profile, save and track jobs, propose events, and see students who share their profiles.' ],
	][ $kind ] ?? [ '', '' ];
	if ( $approved ) {
		cic_email(
			'acct_approved',
			$u->user_email,
			[
				'first'       => $first,
				'kind'        => $what[0],
				'can_do'      => $what[1],
				'note'        => cic_email_note( $note ),
				'account_url' => $acct,
			]
		);
	} else {
		cic_email(
			'acct_declined',
			$u->user_email,
			[
				'first' => $first,
				'note'  => cic_email_note( $note ),
			]
		);
	}
}

/**
 * Approve or decline an account. $role = student|faculty for NetID accounts, employer|community|alumni for partners
 * and alumni. Partners also need $org: an organization id, or 'new' to create one from what they typed.
 */
function cic_acct_decide( $uid, $approve, $role = '', $note = '', $org = 0 ) {
	$u = get_userdata( $uid );
	if ( ! $u || cic_is_admin_user( $u ) ) {
		return new WP_Error( 'cic_acct', 'That account can’t be changed here.' );
	}
	$ext = function_exists( 'cic_is_external' ) && cic_is_external( $u );
	// read, decide and write under one lock, so two presses at once (a double click, a reloaded form) decide it once: one organization, one email
	$lock = 'acct_decide_' . (int) $uid;
	if ( ! cic_lock( $lock, 5 ) ) {
		return new WP_Error( 'cic_acct', 'Lots of requests right now. Please try again in a moment.' );
	}
	try {
		$st = get_user_meta( $uid, 'cic_status', true );
		if ( ( $approve ? 'approved' : 'declined' ) === $st ) {
			return new WP_Error( 'cic_acct', $approve ? 'This account is already approved.' : 'This account is already declined.' );
		}
		if ( $approve ) {
			$role    = $role ?: ( get_user_meta( $uid, 'cic_req_role', true ) ?: 'student' );
			$allowed = $ext ? [ 'employer', 'community', 'alumni' ] : [ 'student', 'faculty' ];
			if ( ! in_array( $role, $allowed, true ) ) {
				return new WP_Error( 'cic_acct', $ext ? 'Choose Employer Partner, Community Partner or Alumni.' : 'Choose Student or Faculty.' );
			}
			if ( $ext && 'unverified' === $st ) {
				return new WP_Error( 'cic_acct', 'They haven’t confirmed their email and set up two-step verification yet.' );
			}
			if ( in_array( $role, [ 'employer', 'community' ], true ) ) {
				$oid = $org === 'new' ? cic_org_create( (string) get_user_meta( $uid, 'cic_org_name', true ) ?: $u->display_name, $role, get_user_meta( $uid, 'cic_personal_email', true ) ? '' : cic_email_domain( $u->user_email ) ) : (int) $org;
				if ( is_wp_error( $oid ) ) {
					return $oid;
				}
				if ( ! $oid || get_post_type( $oid ) !== 'ci_org' ) {
					return new WP_Error( 'cic_acct', 'Choose the organization they belong to.' );
				}
				cic_org_link( $uid, $oid );
			}
			$u->set_role( 'ci_' . $role );
			update_user_meta( $uid, 'cic_status', 'approved' );
			update_user_meta( $uid, 'cic_approved_at', time() );
			delete_user_meta( $uid, 'cic_declined_at' );
			cic_log( 'approved', $uid, 'As ' . ( $ext ? CIC_EXT_ROLES[ $role ] : ucfirst( $role ) ) . ( $note ? '. Note: ' . $note : '' ) );
		} else {
			$u->set_role( 'ci_pending' );
			update_user_meta( $uid, 'cic_status', 'declined' );
			update_user_meta( $uid, 'cic_declined_at', time() );
			cic_log( 'declined', $uid, $note );
		}
		update_user_meta( $uid, 'cic_decision_note', $note );
	} finally {
		cic_unlock( $lock );
	}
	cic_acct_mail_decision( $uid, $approve, $note );
	if ( function_exists( 'cic_invite_event' ) ) {
		cic_invite_event( $uid, $approve ? 'approved' : 'declined' );
	}
	return true;
}

/** Suspend (no access, nothing deleted) or reactivate an account. */
function cic_acct_suspend( $uid, $on, $note = '' ) {
	$u = get_userdata( $uid );
	if ( ! $u || cic_is_admin_user( $u ) ) {
		return new WP_Error( 'cic_acct', 'That account can’t be changed here.' );
	}
	if ( $on ) {
		$prev = reset( $u->roles );
		if ( $prev && $prev !== 'ci_pending' ) {
			update_user_meta( $uid, 'cic_prev_role', $prev );
		}
		$u->set_role( 'ci_pending' );
		update_user_meta( $uid, 'cic_status', 'suspended' );
		if ( class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $uid )->destroy_all();
		}
		cic_log( 'suspended', $uid, $note );
	} else {
		$prev = (string) get_user_meta( $uid, 'cic_prev_role', true );
		if ( ! $prev || ! get_role( $prev ) ) {
			return new WP_Error( 'cic_acct', 'Approve this account from Accounts › Needs review instead.' );
		}
		$u->set_role( $prev );
		update_user_meta( $uid, 'cic_status', 'approved' );
		delete_user_meta( $uid, 'cic_prev_role' );
		cic_log( 'reactivated', $uid, $note );
	}
	update_user_meta( $uid, 'cic_decision_note', $note );
	return true;
}

/** Tell Industry Relations a new account is waiting (sent once, when someone first sends their details). */
function cic_acct_mail_new_request( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return;
	}
	cic_email(
		'acct_new_request',
		cic_notify_to( 'accounts' ),
		[
			'name'       => $u->display_name,
			'netid'      => cic_user_netid( $u ),
			'role'       => get_user_meta( $uid, 'cic_req_role', true ) === 'student' ? 'Student, ' . cic_user_major_label( $uid ) . ', class of ' . (int) get_user_meta( $uid, 'cic_grad_year', true ) : 'Faculty',
			'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ),
		]
	);
}
