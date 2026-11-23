<?php
/**
 * Illinois Design Expo: the tables. An Expo is a dated event; its Sponsorship Packages are what an organization can buy;
 * a Table Registration is one organization's place at one Expo (one per organization per Expo); its Representatives
 * are the people staffing the table.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_EXPO_DB = 6; // bump when a table changes (6: the expo_id keys on choices and answers)

function cic_expo_tables() {
	global $wpdb;
	return [
		'expos'     => $wpdb->prefix . 'cic_expo_expos',
		'packages'  => $wpdb->prefix . 'cic_expo_packages',
		'regs'      => $wpdb->prefix . 'cic_expo_regs',
		'reps'      => $wpdb->prefix . 'cic_expo_reps',
		'attendees' => $wpdb->prefix . 'cic_expo_attendees',
		'spaces'    => $wpdb->prefix . 'cic_expo_spaces',
		'entries'   => $wpdb->prefix . 'cic_expo_entries',
		'items'     => $wpdb->prefix . 'cic_expo_items',
		'people'    => $wpdb->prefix . 'cic_expo_people',
		'pitches'   => $wpdb->prefix . 'cic_expo_pitches',
		'choices'   => $wpdb->prefix . 'cic_expo_choices',
		'surveys'   => $wpdb->prefix . 'cic_expo_surveys',
		'answers'   => $wpdb->prefix . 'cic_expo_answers',
		'returns'   => $wpdb->prefix . 'cic_expo_returns',
	];
}

function cic_expo_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = cic_expo_tables();
	$c = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$t['expos']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		title varchar(190) NOT NULL DEFAULT '',
		start_ts bigint(20) unsigned NOT NULL DEFAULT 0,
		end_ts bigint(20) unsigned NOT NULL DEFAULT 0,
		venue varchar(190) NOT NULL DEFAULT '',
		address varchar(255) NOT NULL DEFAULT '',
		intro text NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'draft',
		settings longtext NOT NULL,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY start_ts (start_ts)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['packages']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		name varchar(120) NOT NULL DEFAULT '',
		price int(10) unsigned NOT NULL DEFAULT 0,
		benefits text NOT NULL,
		tables smallint(5) unsigned NOT NULL DEFAULT 1,
		qty int(10) unsigned NOT NULL DEFAULT 0,
		sort int(11) NOT NULL DEFAULT 0,
		active tinyint(1) NOT NULL DEFAULT 1,
		PRIMARY KEY  (id),
		KEY expo_id (expo_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['regs']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		org_id bigint(20) unsigned NOT NULL,
		package_id bigint(20) unsigned NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'pending',
		pay varchar(12) NOT NULL DEFAULT 'none',
		looking varchar(400) NOT NULL DEFAULT '',
		disciplines varchar(190) NOT NULL DEFAULT '',
		website varchar(255) NOT NULL DEFAULT '',
		tbl varchar(20) NOT NULL DEFAULT '',
		arrived datetime NULL DEFAULT NULL,
		space_id bigint(20) unsigned NOT NULL DEFAULT 0,
		note text NOT NULL,
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY expo_org (expo_id,org_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['reps']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		reg_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		name varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		token char(32) NOT NULL DEFAULT '',
		sent tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY reg_id (reg_id),
		KEY email (email)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['attendees']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		kind varchar(12) NOT NULL DEFAULT '',
		source varchar(12) NOT NULL DEFAULT 'signup',
		status varchar(12) NOT NULL DEFAULT 'attending',
		checked_in datetime NULL DEFAULT NULL,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY expo_user (expo_id,user_id),
		KEY user_id (user_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['spaces']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		name varchar(120) NOT NULL DEFAULT '',
		capacity int(10) unsigned NOT NULL DEFAULT 0,
		sort int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY expo_id (expo_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['entries']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		kind varchar(12) NOT NULL DEFAULT 'other',
		item_id bigint(20) unsigned NOT NULL DEFAULT 0,
		title varchar(190) NOT NULL DEFAULT '',
		start_ts bigint(20) unsigned NOT NULL DEFAULT 0,
		end_ts bigint(20) unsigned NOT NULL DEFAULT 0,
		space_id bigint(20) unsigned NOT NULL DEFAULT 0,
		audience varchar(12) NOT NULL DEFAULT 'everyone',
		fixed tinyint(1) NOT NULL DEFAULT 0,
		seq int(10) unsigned NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY expo_id (expo_id),
		KEY item_id (item_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['items']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		format varchar(10) NOT NULL DEFAULT 'workshop',
		title varchar(190) NOT NULL DEFAULT '',
		descr text NOT NULL,
		audience varchar(190) NOT NULL DEFAULT '',
		image_id bigint(20) unsigned NOT NULL DEFAULT 0,
		capacity int(10) unsigned NOT NULL DEFAULT 0,
		status varchar(12) NOT NULL DEFAULT 'draft',
		pitch_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY expo_id (expo_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['people']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		item_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		name varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		role varchar(12) NOT NULL DEFAULT 'presenter',
		status varchar(12) NOT NULL DEFAULT 'invited',
		pool varchar(12) NOT NULL DEFAULT '',
		invited datetime NULL DEFAULT NULL,
		answered datetime NULL DEFAULT NULL,
		reminded tinyint(4) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY item_id (item_id),
		KEY email (email)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['pitches']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		org_id bigint(20) unsigned NOT NULL DEFAULT 0,
		format varchar(10) NOT NULL DEFAULT 'workshop',
		title varchar(190) NOT NULL DEFAULT '',
		descr text NOT NULL,
		audience varchar(190) NOT NULL DEFAULT '',
		length smallint(5) unsigned NOT NULL DEFAULT 0,
		copresenters text NOT NULL,
		needs text NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'submitted',
		note text NOT NULL,
		item_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY expo_id (expo_id),
		KEY user_id (user_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['choices']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		item_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		status varchar(10) NOT NULL DEFAULT 'chosen',
		created datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY item_user (item_id,user_id),
		KEY user_id (user_id),
		KEY expo_id (expo_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['surveys']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		rep_id bigint(20) unsigned NOT NULL DEFAULT 0,
		email varchar(190) NOT NULL DEFAULT '',
		name varchar(190) NOT NULL DEFAULT '',
		grps varchar(60) NOT NULL DEFAULT '',
		items text NOT NULL,
		sent datetime NOT NULL,
		reminded datetime NULL DEFAULT NULL,
		answered datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY expo_email (expo_id,email),
		KEY user_id (user_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['answers']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		survey_id bigint(20) unsigned NOT NULL,
		q_id varchar(24) NOT NULL DEFAULT '',
		q_label varchar(255) NOT NULL DEFAULT '',
		q_type varchar(12) NOT NULL DEFAULT '',
		item_id bigint(20) unsigned NOT NULL DEFAULT 0,
		value text NOT NULL,
		at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY survey_id (survey_id),
		KEY item_id (item_id),
		KEY expo_id (expo_id)
	) $c;"
	);
	dbDelta(
		"CREATE TABLE {$t['returns']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		expo_id bigint(20) unsigned NOT NULL,
		from_expo bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		org_id bigint(20) unsigned NOT NULL DEFAULT 0,
		grp varchar(12) NOT NULL DEFAULT '',
		sent datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY expo_user (expo_id,user_id),
		KEY org_id (org_id)
	) $c;"
	);
	update_option( 'cic_expo_db', CIC_EXPO_DB, true ); // autoloaded: it's checked on every request
}

/* The live site doesn't re-run activation: bring the tables up to date when the stored version is behind. */
add_action(
	'plugins_loaded',
	function () {
		if ( (int) get_option( 'cic_expo_db' ) < CIC_EXPO_DB ) {
			cic_expo_install_tables();
		}
	},
	5
);
