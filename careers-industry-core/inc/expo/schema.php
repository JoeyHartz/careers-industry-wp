<?php
/**
 * Illinois Design Expo: the tables. An Expo is a dated event; its Sponsorship Packages are what an organization can buy;
 * a Table Registration is one organization's place at one Expo (one per organization per Expo); its Representatives
 * are the people staffing the table.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_EXPO_DB = 3; // bump when a table changes

function cic_expo_tables() {
	global $wpdb;
	return [
		'expos'     => $wpdb->prefix . 'cic_expo_expos',
		'packages'  => $wpdb->prefix . 'cic_expo_packages',
		'regs'      => $wpdb->prefix . 'cic_expo_regs',
		'reps'      => $wpdb->prefix . 'cic_expo_reps',
		'attendees' => $wpdb->prefix . 'cic_expo_attendees',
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
