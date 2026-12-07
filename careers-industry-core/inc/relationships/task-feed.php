<?php
/**
 * Relationships: each staff member's private calendar link, "My tasks · Careers & Industry".
 *
 * The link is the home page with ?cic_tasks={user ID}-{token}, answered on parse_request before WordPress reads the page. It
 * lists the person's open tasks that have a due date as all-day entries, built with the Site calendar's builders
 * (inc/events/calendar.php), but never with its public sender: this answer is never cached. The token is kept as it is in the
 * user meta cic_task_feed, as Reviewer tokens are, so the person can copy the link again, and compared with hash_equals().
 * A bad token, a person who isn't staff (any more), or the module switched off all answer the same 404.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A person's calendar token: the 32 letters and digits kept in their user meta, made on first use, or replaced when $reset. */
function cic_task_feed_token( int $uid, bool $reset = false ): string {
	$token = (string) get_user_meta( $uid, 'cic_task_feed', true );
	if ( $reset || ! preg_match( '/^[A-Za-z0-9]{32}$/', $token ) ) {
		$token = wp_generate_password( 32, false );
		update_user_meta( $uid, 'cic_task_feed', $token );
	}
	return $token;
}

/** A person's calendar link, making their token on first use. */
function cic_task_feed_url( int $uid ): string {
	return home_url( '/?cic_tasks=' . $uid . '-' . cic_task_feed_token( $uid ) );
}

/** Pure. The ?cic_tasks= value as [ user ID, token ]: [ 0, '' ] unless it is {digits}-{32 letters and digits}. */
function cic_task_feed_parse( string $q ): array {
	if ( ! preg_match( '/^(\d+)-([A-Za-z0-9]{32})$/D', $q, $m ) ) {
		return [ 0, '' ];
	}
	return [ (int) $m[1], $m[2] ];
}

/**
 * Pure. Task rows (cic_task_list() rows) as entries for cic_event_cal_entry(): one per open task with a due date, all day on
 * that day in the site's zone (noon, so a clock change can't move it), UID task-{id}@{$site host}, the task's title, its last change (the row's modified time, Unix), the
 * description "{about line}\n\n{notes}" trimmed (the entry adds the link after it) and the task's address in My tasks.
 */
function cic_task_feed_entries( array $rows, string $site ): array {
	$tz  = cic_ev_tz();
	$out = [];
	foreach ( $rows as $r ) {
		$due = (string) ( $r['due'] ?? '' );
		if ( 'open' !== ( $r['status'] ?? '' ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due ) ) {
			continue;
		}
		$start = ( new DateTimeImmutable( $due . ' 12:00:00', $tz ) )->getTimestamp();
		$id    = (int) $r['id'];
		$out[] = [
			'uid'      => 'task-' . $id . '@' . $site,
			'title'    => (string) $r['title'],
			'start'    => $start,
			'end'      => $start,
			'allday'   => true,
			'desc'     => trim( trim( cic_task_about_line( $r ) ) . "\n\n" . trim( (string) ( $r['notes'] ?? '' ) ) ),
			'modified' => (int) ( $r['modified'] ?? 0 ),
			'url'      => admin_url( 'admin.php?page=cic-relationships&tab=tasks#task-' . $id ),
			'tz'       => $tz,
		];
	}
	return $out;
}

/**
 * The calendar, answered as soon as the request is read (parse_request, priority 1) for ?cic_tasks=: 404 "Not found." unless
 * the token matches, the module is on and the person is still staff; else the calendar, never cached, never indexed.
 */
function cic_task_feed_serve( $wp ): void {
	if ( ! isset( $_GET['cic_tasks'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the token is the credential
		return;
	}
	$parsed = cic_task_feed_parse( is_string( $_GET['cic_tasks'] ) ? wp_unslash( $_GET['cic_tasks'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parsed to digits and letters
	$uid    = $parsed[0];
	$token  = $parsed[1];
	$have   = $uid ? (string) get_user_meta( $uid, 'cic_task_feed', true ) : '';
	if ( '' === $token || '' === $have || ! hash_equals( $have, $token ) || ! cic_rel_on() || ! cic_rel_can( $uid ) ) {
		status_header( 404 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Cache-Control: no-store, private' );
		header( 'X-Robots-Tag: noindex' );
		header( 'X-Content-Type-Options: nosniff' );
		echo 'Not found.';
		exit;
	}
	$list = cic_task_list( [ 'owner' => $uid ] );
	$body = cic_event_cal_text( array_map( 'cic_event_cal_entry', cic_task_feed_entries( $list['open'], cic_event_cal_host() ) ), 'My tasks · Careers & Industry' );
	status_header( 200 );
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Cache-Control: no-store, private' );
	header( 'X-Robots-Tag: noindex' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Length: ' . strlen( $body ) );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar text, escaped by cic_ics_escape()
	exit;
}
add_action( 'parse_request', 'cic_task_feed_serve', 1 );
