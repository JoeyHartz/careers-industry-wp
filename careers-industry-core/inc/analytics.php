<?php
/**
 * Analytics (PostHog): the stored settings (Settings › Analytics), the project API key check, each account's
 * Analytics ID and the role PostHog sees, and the one function the theme asks before it loads the browser library:
 * cic_analytics_front_config().
 *
 * PostHog only ever knows an account by its Analytics ID (a random UUID kept in user meta) and its role, never by a
 * name, email address, NetID or WordPress user ID. With the project API key empty, nothing loads from PostHog.
 * The personal API key, which erasure needs, lives only in wp-config.php as CI_POSTHOG_PERSONAL_KEY: this file only
 * checks that it is there, and never reads it out.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'cic_analytics',
			'cic_analytics',
			[
				'type'              => 'array',
				'default'           => [],
				'sanitize_callback' => fn( $v ) => cic_analytics_clean( $v, cic_analytics_opts() ),
			]
		);
	}
);

/** The stored settings, with the empty ones filled in: [ 'key' => string, 'project' => int ]. */
function cic_analytics_opts(): array {
	$o = wp_parse_args(
		(array) get_option( 'cic_analytics', [] ),
		[
			'key'     => '',
			'project' => 0,
		]
	);
	return [
		'key'     => (string) $o['key'],
		'project' => absint( $o['project'] ),
	];
}

/** True when $key looks like a PostHog project API key (phc_ and then letters, digits, _ or -). */
function cic_analytics_key_ok( string $key ): bool {
	return (bool) preg_match( '/^phc_[A-Za-z0-9_-]{4,200}$/', $key );
}

/**
 * Settings › Analytics, on save: an empty key turns analytics off; a key that isn't a project API key keeps the
 * one saved before and says why; the Project ID is a whole number, 0 when empty.
 */
function cic_analytics_clean( $input, array $old ): array {
	$input = (array) $input;
	$key   = trim( sanitize_text_field( (string) ( $input['key'] ?? '' ) ) );
	if ( '' !== $key && ! cic_analytics_key_ok( $key ) ) {
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( 'cic_analytics', 'cic_analytics_key', 'That doesn’t look like a PostHog project API key. It starts with phc_ and is on your project’s settings page.', 'error' );
		}
		$key = (string) ( $old['key'] ?? '' );
		$key = cic_analytics_key_ok( $key ) ? $key : '';
	}
	return [
		'key'     => $key,
		'project' => absint( $input['project'] ?? 0 ),
	];
}

/** True when a project API key is saved, so the site may load PostHog. */
function cic_analytics_on(): bool {
	return '' !== cic_analytics_opts()['key'];
}

/** True when erasure can delete from PostHog: CI_POSTHOG_PERSONAL_KEY is set in wp-config.php and a Project ID is saved. */
function cic_analytics_personal_ready(): bool {
	return defined( 'CI_POSTHOG_PERSONAL_KEY' ) && '' !== (string) CI_POSTHOG_PERSONAL_KEY && cic_analytics_opts()['project'] > 0;
}

/** The role PostHog sees for a cic_user_kind(): employers and community members are both 'partner'; Administrators and anything unknown are ''. */
function cic_analytics_role( string $kind ): string {
	$map = [
		'student'   => 'student',
		'faculty'   => 'faculty',
		'alumni'    => 'alumni',
		'employer'  => 'partner',
		'community' => 'partner',
		'pending'   => 'pending',
	];
	return $map[ $kind ] ?? '';
}

/** The account's Analytics ID: a random UUID made the first time it's needed and kept in user meta, never changed. */
function cic_analytics_id( int $uid ): string {
	$id = (string) get_user_meta( $uid, 'cic_analytics_id', true );
	if ( '' === $id ) {
		$id = wp_generate_uuid4();
		update_user_meta( $uid, 'cic_analytics_id', $id );
	}
	return $id;
}

/**
 * What the browser library needs, or null when this page loads nothing from PostHog: analytics is off, this is
 * wp-admin, or the person signed in is an Administrator or has no role PostHog may see. Signed out, id and role are null.
 */
function cic_analytics_front_config(): ?array {
	if ( ! cic_analytics_on() || is_admin() ) {
		return null;
	}
	$id   = null;
	$role = null;
	if ( is_user_logged_in() ) {
		$uid  = get_current_user_id();
		$role = cic_analytics_role( cic_user_kind( $uid ) );
		if ( current_user_can( 'manage_options' ) || '' === $role ) {
			return null;
		}
		$id = cic_analytics_id( $uid );
	}
	return [
		'key'    => cic_analytics_opts()['key'],
		'host'   => 'https://us.i.posthog.com',
		'assets' => 'https://us-assets.i.posthog.com',
		'id'     => $id,
		'role'   => $role,
	];
}
