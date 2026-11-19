<?php
/**
 * Illinois Design Expo, phase 4: the people taking part in an Expo (cic_expo_people()) and cancelling it (R2, R3). Check-in,
 * the report and the day-before reminder are filled in by later tasks.
 *
 * Cancelling is final: under the Expo's lock it is marked cancelled (settings.cancelled_at) and who to tell is read; after
 * the lock its Review Event follows (cic_expo_review_follow() → the event_cancelled Session Change, ADR 0003) and each
 * person taking part gets one expo_cancelled through the mail queue.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- The people taking part ---------- */

/** One person of cic_expo_people() before anything is known about them. */
function cic_expo_people_blank( string $email ): array {
	return [
		'email'         => $email,
		'name'          => '',
		'first'         => '',
		'user_id'       => 0,
		'rep_id'        => 0,
		'attendee_id'   => 0,
		'attendee_kind' => '',
		'checked_in'    => null,
		'member'        => false,
		'rep'           => false,
		'arrived'       => false,
		'presenter'     => false,
		'reviewer'      => false,
		'staff'         => false,
	];
}

/**
 * Everyone taking part in an Expo, keyed by lowercased email: Expo Attendees (attending), approved members of an
 * organization whose Table Registration is pending, confirmed or withdraw_req, Representatives of confirmed
 * registrations (arrived: their registration's), presenters and accepted Panelists of published Program Items (accounts by
 * id, others by email, as cic_expo_roles() matches them) and approved Reviewers at the Expo's Review Event. Each row:
 * email, name, first, user_id, rep_id, attendee_id, attendee_kind, checked_in, member, rep, arrived, presenter, reviewer,
 * staff. Tasks 5 and 7 read it too.
 *
 * @return array<string,array>
 */
function cic_expo_people( int $expo_id ): array {
	global $wpdb;
	$expo = cic_expo_get( $expo_id );
	if ( ! $expo ) {
		return [];
	}
	$t   = cic_expo_tables();
	$out = [];
	// one person, by address: the account (when known) fills in name and first name
	$put = function ( string $email, int $uid, string $name, array $set ) use ( &$out ) {
		$u     = $uid ? get_userdata( $uid ) : null;
		$email = strtolower( trim( $u ? (string) $u->user_email : $email ) );
		if ( ! is_email( $email ) ) {
			return;
		}
		$row = $out[ $email ] ?? cic_expo_people_blank( $email );
		if ( $u && ! $row['user_id'] ) {
			$row['user_id'] = (int) $u->ID;
			$row['name']    = (string) $u->display_name;
			$row['first']   = trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name;
			$row['staff']   = user_can( $u, 'manage_options' );
		}
		if ( '' === $row['name'] && '' !== trim( $name ) ) {
			$row['name']  = trim( $name );
			$row['first'] = (string) strtok( trim( $name ), ' ' );
		}
		$out[ $email ] = array_merge( $row, $set );
	};
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, user_id, kind, checked_in FROM {$t['attendees']} WHERE expo_id = %d AND status = 'attending' ORDER BY id", $expo_id ), ARRAY_A ) as $a ) {
		$put(
			'',
			(int) $a['user_id'],
			'',
			[
				'attendee_id'   => (int) $a['id'],
				'attendee_kind' => (string) $a['kind'],
				'checked_in'    => $a['checked_in'] ? (string) $a['checked_in'] : null,
			]
		);
	}
	$regs = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, org_id, status, arrived FROM {$t['regs']} WHERE expo_id = %d ORDER BY id", $expo_id ), ARRAY_A );
	foreach ( $regs as $r ) {
		if ( in_array( $r['status'], CIC_EXPO_MEMBER_STATUSES, true ) ) { // its members, as cic_expo_member_reg() counts them
			foreach ( cic_org_members( (int) $r['org_id'] ) as $u ) {
				if ( (int) cic_user_org( $u->ID ) === (int) $r['org_id'] && in_array( cic_expo_can( (int) $u->ID, (int) $r['org_id'], $expo ), [ '', 'closed' ], true ) ) {
					$put( '', (int) $u->ID, '', [ 'member' => true ] );
				}
			}
		}
		if ( 'confirmed' === $r['status'] ) {
			foreach ( cic_expo_reps( (int) $r['id'] ) as $rep ) {
				$acct = $rep['user_id'] ? get_userdata( $rep['user_id'] ) : null;
				$put(
					$rep['email'],
					// a Representative is reached at the address they were given; their account fills in who they are when it has that address
					$acct && strtolower( (string) $acct->user_email ) === strtolower( trim( $rep['email'] ) ) ? (int) $acct->ID : 0,
					$rep['name'],
					[
						'rep'     => true,
						'rep_id'  => $rep['id'],
						'arrived' => ! empty( $r['arrived'] ),
					]
				);
			}
		}
	}
	$people = (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.user_id, p.email, p.name FROM {$t['people']} p JOIN {$t['items']} i ON i.id = p.item_id WHERE i.expo_id = %d AND i.status = 'published' AND ( p.role = 'presenter' OR ( p.role IN ( 'panelist', 'moderator' ) AND p.status = 'accepted' ) ) ORDER BY p.id", $expo_id ), ARRAY_A );
	foreach ( $people as $p ) {
		$put( (string) $p['email'], (int) $p['user_id'], (string) $p['name'], [ 'presenter' => true ] );
	}
	$review = cic_expo_review( $expo_id );
	if ( $review ) {
		$rt = cic_rev_tables()['reviewers'];
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, email, name FROM $rt WHERE event_id = %s AND status = 'approved' ORDER BY id", $review['id'] ), ARRAY_A ) as $rv ) {
			$put( (string) $rv['email'], (int) $rv['user_id'], (string) $rv['name'], [ 'reviewer' => true ] );
		}
	}
	// phpcs:enable
	return $out;
}

/**
 * PURE. Who hears that an Expo is cancelled (R3): everyone taking part but staff, and not someone who is only a Reviewer
 * (the Review Event's own event_cancelled tells them). One row each, as cic_expo_people() gives them.
 */
function cic_expo_cancel_recipients( array $people ): array {
	return array_filter( $people, fn( $p ) => empty( $p['staff'] ) && ( ! empty( $p['attendee_id'] ) || ! empty( $p['member'] ) || ! empty( $p['rep'] ) || ! empty( $p['presenter'] ) ) );
}

/* ---------- Cancelling ---------- */

/**
 * Cancel an Expo, under its lock: refused when it is cancelled already (409 cic_expo_cancelled) or over (409
 * cic_expo_over). It is marked cancelled with settings.cancelled_at, and who to tell is read in the same lock.
 *
 * @return array|WP_Error [ $before, $after, $recipients ]
 */
function cic_expo_cancel( int $expo_id ) {
	return cic_expo_locked(
		$expo_id,
		function () use ( $expo_id ) {
			$before = cic_expo_get( $expo_id );
			if ( ! $before ) {
				return new WP_Error( 'cic_expo_none', 'No such Expo.', [ 'status' => 404 ] );
			}
			if ( 'cancelled' === $before['status'] ) {
				return new WP_Error( 'cic_expo_cancelled', 'This Expo is already cancelled.', [ 'status' => 409 ] );
			}
			if ( cic_expo_is_over( $before ) ) {
				return new WP_Error( 'cic_expo_over', CIC_EXPO_OVER, [ 'status' => 409 ] );
			}
			$recipients = cic_expo_cancel_recipients( cic_expo_people( $expo_id ) );
			$res        = cic_expo_save(
				[
					'status'   => 'cancelled',
					'settings' => [
						'cancelled_at'   => time(),
						'cancelled_from' => $before['status'], // a cancelled draft never shows on the pages and emails no one
					],
				],
				$expo_id
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			return [ $before, cic_expo_get( $expo_id ), $recipients ];
		}
	);
}

/**
 * Staff cancel an Expo (the Cancel this Expo button): cic_expo_cancel(), then, after the lock, its Review Event follows
 * (event_cancelled, through cic_expo_review_follow()) and each person taking part gets one expo_cancelled through the mail
 * queue (Expo Attendees with a METHOD:CANCEL calendar file).
 *
 * @return array [ ok, message ] for cic_flash(): true, 'warning' (the Review Event couldn't be cancelled yet) or false.
 */
function cic_expo_do_cancel( int $expo_id ): array {
	$res = cic_expo_cancel( $expo_id );
	if ( is_wp_error( $res ) ) {
		return [ false, $res->get_error_message() ];
	}
	[ $before, $after, $recipients ] = $res;
	$warn                            = cic_expo_review_follow( $before, $after );
	if ( 'draft' === ( $after['settings']['cancelled_from'] ?? '' ) ) { // never announced: no one is told
		$recipients = [];
	}
	foreach ( $recipients as $p ) {
		cic_expo_cancel_mail( $after, $p );
	}
	cic_log( 'expo_cancelled', 0, $after['title'] . ' (Expo #' . $expo_id . ')' );
	cic_ev_site_bust();
	$n   = count( $recipients );
	$msg = $after['title'] . ' is cancelled. ' . ( $n ? ( 1 === $n ? 'One person taking part is' : $n . ' people taking part are' ) . ' being emailed.' : ( 'draft' === $before['status'] ? 'It was a draft, so no one was emailed.' : 'No one was taking part, so no one was emailed.' ) );
	return '' !== $warn ? [ 'warning', $msg . ' ' . $warn ] : [ true, $msg ];
}
