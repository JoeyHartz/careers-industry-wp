<?php
/**
 * Illinois Design Expo: Expo Attendees (students, faculty and alumni signed up to attend). Every change that reads and
 * then writes holds the Expo's lock.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A stored Expo Attendee row, its ids as ints. (cic_expo_attend() adds created to the row it returns.) */
function cic_expo_attendee_row( array $r ): array {
	foreach ( [ 'id', 'expo_id', 'user_id' ] as $k ) {
		$r[ $k ] = (int) $r[ $k ];
	}
	return $r;
}

/** One person's row for one Expo (any status), or null. */
function cic_expo_attendee( int $expo_id, int $uid ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['attendees'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d AND user_id = %d", $expo_id, $uid ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_attendee_row( $row ) : null;
}

/** When sign-up closes for this Expo. */
function cic_expo_signup_close_ts( array $expo ): int {
	$c = (int) ( $expo['settings']['signup_close'] ?? 0 );
	return $c > 0 ? $c : cic_expo_signup_close_default( (int) $expo['start_ts'], cic_ev_tz() );
}

/**
 * Sign this person up to attend, and email them the confirmation with the Expo day's calendar file. A booking (source
 * 'booking') or staff adding them ($by_staff) may sign them up after the deadline.
 *
 * @param int    $expo_id  The Expo.
 * @param int    $uid      The user.
 * @param string $source   'signup' or 'booking'.
 * @param bool   $by_staff Staff are adding them (Add an Expo Attendee): the deadline doesn't apply.
 * @return array|WP_Error The row, with created true when it was new or reopened.
 */
function cic_expo_attend( int $expo_id, int $uid, string $source = 'signup', bool $by_staff = false ) {
	$err = fn( string $code, int $status ) => new WP_Error( 'cic_expo_' . $code, cic_expo_attend_message( $code ), [ 'status' => $status ] );
	$row = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $uid, $source, $by_staff, $err ) {
			$kind = cic_expo_kind( $uid );
			$why  = cic_expo_attend_kind( $kind, (string) cic_user_status( $uid ) );
			if ( '' !== $why ) {
				return $err( $why, 403 );
			}
			$expo = cic_expo_get( $expo_id );
			if ( ! $expo || 'published' !== $expo['status'] || time() > (int) $expo['end_ts'] ) {
				return $err( 'over', 409 );
			}
			if ( 'booking' !== $source && ! $by_staff && time() > cic_expo_signup_close_ts( $expo ) ) {
				return $err( 'closed', 409 );
			}
			$was = cic_expo_attendee( $expo_id, $uid );
			if ( null === cic_expo_attend_next( $was['status'] ?? null, 'attend' ) ) {
				return $err( 'already', 409 );
			}
			global $wpdb;
			$t   = cic_expo_tables()['attendees'];
			$now = current_time( 'mysql', true );
			if ( $was ) {
				$ok = false !== $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
					$t,
					[
						'status'  => 'attending',
						'kind'    => $kind,
						'source'  => $source,
						'updated' => $now,
					],
					[ 'id' => $was['id'] ]
				);
			} else {
				$ok = false !== $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
					$t,
					[
						'expo_id' => $expo_id,
						'user_id' => $uid,
						'kind'    => $kind,
						'source'  => $source,
						'status'  => 'attending',
						'created' => $now,
						'updated' => $now,
					]
				);
			}
			$row = $ok ? cic_expo_attendee( $expo_id, $uid ) : null;
			if ( ! $row ) {
				return new WP_Error( 'cic_expo_save', 'Your sign-up couldn’t be saved. Please try again.', [ 'status' => 500 ] );
			}
			$row['created'] = true;
			return $row;
		}
	);
	if ( ! is_wp_error( $row ) && function_exists( 'cic_expo_attend_mail' ) ) { // after the lock: sending can be slow
		cic_expo_attend_mail( 'expo_attend_confirmed', $expo_id, $uid );
	}
	return $row;
}

/**
 * Cancel this person's attendance, then release their Workshop Places (cic_expo_release_places()) and cancel their booked
 * Review Sessions at the Expo's Review Event, and email them.
 * Refused (cic_expo_over) once the Expo isn't published or its day has ended, as signing up is.
 *
 * @return array|WP_Error The row, with review_kept: { when } when a review stays booked (too late to cancel online, or the event stayed busy), else null.
 */
function cic_expo_attend_cancel( int $expo_id, int $uid ) {
	$row = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $uid ) {
			$expo = cic_expo_get( $expo_id );
			if ( ! $expo || 'published' !== $expo['status'] || time() > (int) $expo['end_ts'] ) {
				return new WP_Error( 'cic_expo_over', cic_expo_attend_message( 'over' ), [ 'status' => 409 ] );
			}
			$was = cic_expo_attendee( $expo_id, $uid );
			if ( null === cic_expo_attend_next( $was['status'] ?? null, 'cancel' ) ) {
				return new WP_Error( 'cic_expo_not_attending', cic_expo_attend_message( 'not_attending' ), [ 'status' => 409 ] );
			}
			global $wpdb;
			$ok = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				cic_expo_tables()['attendees'],
				[
					'status'  => 'cancelled',
					'updated' => current_time( 'mysql', true ),
				],
				[ 'id' => $was['id'] ]
			);
			if ( false === $ok ) {
				return new WP_Error( 'cic_expo_save', 'Your change couldn’t be saved. Please try again.', [ 'status' => 500 ] );
			}
			return cic_expo_attendee( $expo_id, $uid );
		}
	);
	if ( is_wp_error( $row ) ) {
		return $row;
	}
	// after the lock (it takes the lock again): their choices go, and the Workshop Places they held go to the waitlists
	if ( function_exists( 'cic_expo_release_places' ) ) {
		cic_expo_release_places( $expo_id, $uid );
	}
	// after the lock: it takes the Review Event's own locks. A review too close to cancel online stays booked: say so.
	$kept               = function_exists( 'cic_expo_review_cancel_for' ) ? cic_expo_review_cancel_for( $expo_id, $uid ) : [];
	$first              = $kept ? min( array_keys( $kept ) ) : 0; // the earliest one stays named; its reason is the one given
	$why                = $kept ? $kept[ $first ] : 'closed';
	$when               = $kept ? cic_rev_slot_label( $first ) : '';
	$row['review_kept'] = $kept ? [ 'when' => $when ] : null;
	if ( function_exists( 'cic_expo_attend_mail' ) ) {
		cic_expo_attend_mail( 'expo_attend_cancelled', $expo_id, $uid, false, [ 'review_note' => $kept ? cic_expo_review_kept_note( $when, $why ) : '' ] );
	}
	if ( $kept ) {
		cic_expo_review_kept_alert( $expo_id, $uid, $when, $why );
	}
	return $row;
}

/**
 * Ids of the users attending an Expo, in sign-up order.
 *
 * @param int    $expo_id The Expo.
 * @param string $kind    'student', 'faculty' or 'alumni' to narrow; '' for all.
 * @return int[]
 */
function cic_expo_attendee_ids( int $expo_id, string $kind = '' ): array {
	global $wpdb;
	$t = cic_expo_tables()['attendees'];
	if ( '' === $kind ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $t WHERE expo_id = %d AND status = 'attending' ORDER BY id", $expo_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	} else {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $t WHERE expo_id = %d AND status = 'attending' AND kind = %s ORDER BY id", $expo_id, $kind ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	}
	return array_map( 'intval', (array) $ids );
}

/** How many students, faculty and alumni attend. For staff only; never public. */
function cic_expo_attend_counts( int $expo_id ): array {
	global $wpdb;
	$t    = cic_expo_tables()['attendees'];
	$out  = [
		'student' => 0,
		'faculty' => 0,
		'alumni'  => 0,
	];
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT kind, COUNT(*) AS n FROM $t WHERE expo_id = %d AND status = 'attending' GROUP BY kind", $expo_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	foreach ( $rows as $r ) {
		if ( isset( $out[ $r['kind'] ] ) ) {
			$out[ $r['kind'] ] = (int) $r['n'];
		}
	}
	return $out;
}

/** What stops this person seeing the attending students: '' (may see) or a cic_expo_dir_* code. Calls the directory's own rules. */
function cic_expo_students_viewer( int $uid, int $expo_id ): string {
	if ( ! $uid ) {
		return 'cic_expo_dir_signin';
	}
	if ( ! user_can( $uid, 'manage_options' ) ) {
		$expo = cic_expo_get( $expo_id );
		if ( $expo && cic_expo_students_over( (int) $expo['end_ts'], time(), (string) $expo['status'] ) ) { // a cancelled Expo has none to show
			return 'cic_expo_dir_over';
		}
		$att = cic_expo_attendee( $expo_id, $uid );
		$yes = cic_expo_is_exhibitor( $uid, $expo_id )
			|| ( $att && 'attending' === $att['status'] && in_array( $att['kind'], [ 'faculty', 'alumni' ], true ) && 'approved' === cic_user_status( $uid ) );
		if ( ! $yes ) {
			return 'cic_expo_dir_not_yours';
		}
	}
	if ( ! cic_dir_viewer( $uid, false ) ) {
		return 'cic_expo_dir_perm';
	}
	return cic_dir_viewer( $uid ) ? '' : 'cic_expo_dir_terms';
}

/** The words for a cic_expo_students_viewer() code. */
function cic_expo_students_message( string $code ): string {
	return [
		'cic_expo_dir_signin'    => 'Sign in first.',
		'cic_expo_dir_not_yours' => 'Attending students are shown to confirmed Exhibitors and to faculty and alumni who are attending.',
		'cic_expo_dir_over'      => 'Attending students are shown until 30 days after the Expo.',
		'cic_expo_dir_perm'      => 'Your account can’t see student profiles. Ask Industry Relations.',
		'cic_expo_dir_terms'     => 'Agree to the student information terms first.',
	][ $code ] ?? '';
}

/** Cards for the attending students who share something, by name. Never counts or hints at those who share nothing. */
function cic_expo_students( int $expo_id ): array {
	$ids = cic_expo_attendee_ids( $expo_id, 'student' );
	if ( $ids ) {
		cache_users( $ids );
	}
	$out = [];
	foreach ( $ids as $sid ) {
		if ( cic_student_shares( $sid ) ) {
			$out[] = cic_dir_card( $sid );
		}
	}
	usort( $out, fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) );
	return $out;
}
