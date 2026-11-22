<?php
/**
 * Portfolio reviews: the tables. A Review Event is a calendar event on the Reviews page; Reviewers offer Availability
 * for it, students book Slots (Review Sessions), and the Session Survey answers are kept per session.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_REV_DB = 7; // bump when a table changes

function cic_rev_tables() {
	global $wpdb;
	return [
		'events'    => $wpdb->prefix . 'cic_rev_events',
		'reviewers' => $wpdb->prefix . 'cic_rev_reviewers',
		'sessions'  => $wpdb->prefix . 'cic_rev_sessions',
		'waitlist'  => $wpdb->prefix . 'cic_rev_waitlist',
		'answers'   => $wpdb->prefix . 'cic_rev_answers',
	];
}

function cic_rev_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = cic_rev_tables();
	$c = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$t['events']} (
		id char(32) NOT NULL,
		uid varchar(255) NOT NULL DEFAULT '',
		slug varchar(140) NOT NULL DEFAULT '',
		title varchar(255) NOT NULL DEFAULT '',
		loc varchar(255) NOT NULL DEFAULT '',
		descr text NOT NULL,
		url varchar(500) NOT NULL DEFAULT '',
		start_ts bigint(20) unsigned NOT NULL DEFAULT 0,
		end_ts bigint(20) unsigned NOT NULL DEFAULT 0,
		allday tinyint(1) NOT NULL DEFAULT 0,
		new_start bigint(20) unsigned NOT NULL DEFAULT 0,
		new_end bigint(20) unsigned NOT NULL DEFAULT 0,
		status varchar(12) NOT NULL DEFAULT 'active',
		settings longtext NOT NULL,
		zoom text NOT NULL,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY slug (slug),
		KEY start_ts (start_ts),
		KEY uid (uid(191))
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['reviewers']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		event_id char(32) NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		name varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		org varchar(190) NOT NULL DEFAULT '',
		title varchar(190) NOT NULL DEFAULT '',
		bio text NOT NULL,
		areas text NOT NULL,
		mode varchar(8) NOT NULL DEFAULT 'room',
		room smallint(5) unsigned NOT NULL DEFAULT 0,
		tbl varchar(40) NOT NULL DEFAULT '',
		public tinyint(1) NOT NULL DEFAULT 0,
		slots text NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'pending',
		token char(64) NOT NULL DEFAULT '',
		terms varchar(20) NOT NULL DEFAULT '',
		scheduled tinyint(1) NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY event_email (event_id,email),
		KEY user_id (user_id),
		KEY email (email)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['sessions']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		event_id char(32) NOT NULL,
		reviewer_id bigint(20) unsigned NOT NULL DEFAULT 0,
		student_id bigint(20) unsigned NOT NULL DEFAULT 0,
		slot_ts bigint(20) unsigned NOT NULL DEFAULT 0,
		status varchar(12) NOT NULL DEFAULT 'booked',
		cancelled_by varchar(8) NOT NULL DEFAULT '',
		areas text NOT NULL,
		note text NOT NULL,
		url varchar(500) NOT NULL DEFAULT '',
		pdf tinyint(1) NOT NULL DEFAULT 0,
		checked_in datetime DEFAULT NULL,
		reminded tinyint(1) NOT NULL DEFAULT 0,
		survey tinyint(1) NOT NULL DEFAULT 0,
		seq int(10) unsigned NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY reviewer_slot (reviewer_id,slot_ts),
		KEY student_id (student_id),
		KEY event_id (event_id),
		KEY status_slot (status,slot_ts)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['waitlist']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		event_id char(32) NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		created datetime NOT NULL,
		notified datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY event_user (event_id,user_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['answers']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		session_id bigint(20) unsigned NOT NULL,
		who varchar(8) NOT NULL DEFAULT 'student',
		q_id varchar(24) NOT NULL DEFAULT '',
		q_label varchar(255) NOT NULL DEFAULT '',
		q_type varchar(12) NOT NULL DEFAULT '',
		value text NOT NULL,
		at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY session_id (session_id)
	) $c;"
	);
	update_option( 'cic_rev_db', CIC_REV_DB, true ); // autoloaded: it's checked on every request
}

/* The live site doesn't re-run activation: bring the tables up to date when the stored version is behind. */
add_action(
	'plugins_loaded',
	function () {
		if ( (int) get_option( 'cic_rev_db' ) < CIC_REV_DB ) {
			cic_rev_install_tables();
		}
	},
	5
);
