<?php
/**
 * Illinois Design Expo, phase 4: the people taking part in an Expo (cic_expo_people()), cancelling it (R2, R3), check-in
 * and tables arrived (R4), the report (R16) and the day-before email (R1), which the hourly job sends.
 *
 * Cancelling is final: under the Expo's lock it is marked cancelled (settings.cancelled_at) and who to tell is read; after
 * the lock its Review Event follows (cic_expo_review_follow() → the event_cancelled Session Change, ADR 0003) and each
 * person taking part gets one expo_cancelled through the mail queue.
 *
 * Check-in is open from 00:00 Chicago on the Expo's date until the Expo Survey is sent, for a published or past Expo. Each
 * check-in or arrival is a conditional update under the Expo's lock, as cic_rev_checkin() is. The staff screens (the
 * check-in screen and the Report section) are in admin.php.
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

/* ---------- Check-in (R4) ---------- */

/** What staff are told when check-in isn't open. */
const CIC_EXPO_CHECKIN_CLOSED = 'Check-in opens on the Expo’s day and closes when the Expo Survey is sent.';

/**
 * Is check-in open for this Expo now (R4)? Only for a published or past Expo (never a draft or a cancelled one), from 00:00
 * Chicago on its date until the Expo Survey is sent (settings.survey_sent).
 */
function cic_expo_checkin_ok( array $e ): bool {
	return in_array( $e['status'] ?? '', [ 'published', 'past' ], true )
		&& cic_expo_checkin_open( time(), (int) $e['start_ts'], (int) ( $e['settings']['survey_sent'] ?? 0 ), cic_ev_tz() );
}

/** The refusal when check-in isn't open: 409 cic_expo_checkin_closed. */
function cic_expo_checkin_closed(): WP_Error {
	return new WP_Error( 'cic_expo_checkin_closed', CIC_EXPO_CHECKIN_CLOSED, [ 'status' => 409 ] );
}

/**
 * Check an Expo Attendee in ($on) or undo it, under the Expo's lock, with a conditional update (as cic_rev_checkin()):
 * only an attending row changes, and only when it isn't already that way. Refused (409 cic_expo_checkin_closed) unless
 * check-in is open (cic_expo_checkin_ok()).
 *
 * @return bool|WP_Error Whether the row changed.
 */
function cic_expo_checkin( int $expo_id, int $uid, bool $on ) {
	return cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $uid, $on ) {
			$e = cic_expo_get( $expo_id );
			if ( ! $e || ! cic_expo_checkin_ok( $e ) ) {
				return cic_expo_checkin_closed();
			}
			global $wpdb;
			$t = cic_expo_tables()['attendees'];
			// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
			if ( $on ) {
				$n = $wpdb->query( $wpdb->prepare( "UPDATE $t SET checked_in = %s WHERE expo_id = %d AND user_id = %d AND status = 'attending' AND checked_in IS NULL", current_time( 'mysql', true ), $expo_id, $uid ) );
			} else {
				$n = $wpdb->query( $wpdb->prepare( "UPDATE $t SET checked_in = NULL WHERE expo_id = %d AND user_id = %d AND status = 'attending' AND checked_in IS NOT NULL", $expo_id, $uid ) );
			}
			// phpcs:enable
			return (bool) $n;
		}
	);
}

/**
 * Mark a confirmed Table Registration's table arrived ($on) or undo it, under its Expo's lock, with a conditional update.
 * The same window as check-in (409 cic_expo_checkin_closed); any other registration status changes nothing.
 *
 * @return bool|WP_Error Whether the row changed.
 */
function cic_expo_arrived( int $reg_id, bool $on ) {
	$reg = cic_expo_reg_get( $reg_id );
	if ( ! $reg ) {
		return new WP_Error( 'cic_expo_none', 'No such Table Registration.', [ 'status' => 404 ] );
	}
	return cic_expo_locked(
		$reg['expo_id'],
		function () use ( $reg, $reg_id, $on ) {
			$e = cic_expo_get( $reg['expo_id'] );
			if ( ! $e || ! cic_expo_checkin_ok( $e ) ) {
				return cic_expo_checkin_closed();
			}
			global $wpdb;
			$t = cic_expo_tables()['regs'];
			// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
			if ( $on ) {
				$n = $wpdb->query( $wpdb->prepare( "UPDATE $t SET arrived = %s WHERE id = %d AND status = 'confirmed' AND arrived IS NULL", current_time( 'mysql', true ), $reg_id ) );
			} else {
				$n = $wpdb->query( $wpdb->prepare( "UPDATE $t SET arrived = NULL WHERE id = %d AND status = 'confirmed' AND arrived IS NOT NULL", $reg_id ) );
			}
			// phpcs:enable
			return (bool) $n;
		}
	);
}

/**
 * Add and check in: a walk-in is added through the staff add (cic_expo_do_attend_add(): the sign-up deadline doesn't
 * apply, and they're emailed as if they had signed up), then checked in. Someone already attending is just checked in.
 *
 * @return array [ ok, message ] for cic_flash().
 */
function cic_expo_checkin_add( int $expo_id, string $email ): array {
	$e = cic_expo_get( $expo_id );
	if ( ! $e || ! cic_expo_checkin_ok( $e ) ) {
		return [ false, CIC_EXPO_CHECKIN_CLOSED ];
	}
	$email = sanitize_email( trim( $email ) );
	$u     = is_email( $email ) ? get_user_by( 'email', $email ) : false;
	$att   = $u ? cic_expo_attendee( $expo_id, (int) $u->ID ) : null;
	$added = false;
	if ( ! $att || 'attending' !== $att['status'] ) {
		$res = cic_expo_do_attend_add( $expo_id, $email );
		if ( true !== $res[0] ) {
			return $res;
		}
		$added = true;
		$u     = get_user_by( 'email', $email );
	}
	$name = $u->display_name;
	$ok   = cic_expo_checkin( $expo_id, (int) $u->ID, true );
	if ( is_wp_error( $ok ) ) {
		return [ false, ( $added ? 'Added ' . $name . ' as an Expo Attendee (they were emailed), but they couldn’t be checked in: ' : '' ) . $ok->get_error_message() ];
	}
	if ( $added ) {
		return [ true, 'Added ' . $name . ' as an Expo Attendee and checked them in. They were emailed.' ];
	}
	return [ true, $ok ? $name . ' was already an Expo Attendee and is now checked in.' : $name . ' is already checked in.' ];
}

/* ---------- The report (R16) ---------- */

/**
 * An Expo's report, live from its start:
 * - groups: student, faculty, alumni => { signed_up, checked_in } (attending Expo Attendees);
 * - tables: { confirmed, arrived } (confirmed Table Registrations);
 * - items: each published Program Item as { id, title, format, chose, chose_checked_in }, where chose counts its
 *   `chosen` and `place` choices (not the waitlist) and chose_checked_in those of them who checked in;
 * - not_arrived: the organization names of confirmed registrations whose table didn't arrive;
 * - pitches: { submitted, changes, approved, declined, withdrawn } (a pitch the pitcher took back counts as withdrawn).
 */
function cic_expo_report( int $expo_id ): array {
	global $wpdb;
	$t      = cic_expo_tables();
	$groups = [];
	foreach ( [ 'student', 'faculty', 'alumni' ] as $k ) {
		$groups[ $k ] = [
			'signed_up'  => 0,
			'checked_in' => 0,
		];
	}
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT kind, COUNT(*) AS n, SUM( checked_in IS NOT NULL ) AS c FROM {$t['attendees']} WHERE expo_id = %d AND status = 'attending' GROUP BY kind", $expo_id ), ARRAY_A ) as $r ) {
		if ( isset( $groups[ $r['kind'] ] ) ) {
			$groups[ $r['kind'] ] = [
				'signed_up'  => (int) $r['n'],
				'checked_in' => (int) $r['c'],
			];
		}
	}
	$chose = [];
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT c.item_id, COUNT(*) AS n, SUM( a.checked_in IS NOT NULL ) AS ci FROM {$t['choices']} c LEFT JOIN {$t['attendees']} a ON a.expo_id = c.expo_id AND a.user_id = c.user_id AND a.status = 'attending' WHERE c.expo_id = %d AND c.status IN ( 'chosen', 'place' ) GROUP BY c.item_id", $expo_id ), ARRAY_A ) as $r ) {
		$chose[ (int) $r['item_id'] ] = [ (int) $r['n'], (int) $r['ci'] ];
	}
	$regs    = (array) $wpdb->get_results( $wpdb->prepare( "SELECT org_id, arrived FROM {$t['regs']} WHERE expo_id = %d AND status = 'confirmed'", $expo_id ), ARRAY_A );
	$pitches = (array) $wpdb->get_results( $wpdb->prepare( "SELECT status, note FROM {$t['pitches']} WHERE expo_id = %d", $expo_id ), ARRAY_A );
	// phpcs:enable
	$items = [];
	foreach ( cic_expo_items( $expo_id, true ) as $it ) {
		$items[] = [
			'id'               => (int) $it['id'],
			'title'            => (string) $it['title'],
			'format'           => (string) $it['format'],
			'chose'            => $chose[ (int) $it['id'] ][0] ?? 0,
			'chose_checked_in' => $chose[ (int) $it['id'] ][1] ?? 0,
		];
	}
	$absent = [];
	foreach ( $regs as $r ) {
		if ( empty( $r['arrived'] ) ) {
			$absent[] = cic_expo_org_name( (int) $r['org_id'] );
		}
	}
	natcasesort( $absent );
	$p = array_fill_keys( [ 'submitted', 'changes', 'approved', 'declined', 'withdrawn' ], 0 );
	foreach ( $pitches as $r ) {
		$k = 'declined' === $r['status'] && CIC_EXPO_PITCH_WITHDRAWN === $r['note'] ? 'withdrawn' : (string) $r['status'];
		if ( isset( $p[ $k ] ) ) {
			++$p[ $k ];
		}
	}
	return [
		'groups'      => $groups,
		'tables'      => [
			'confirmed' => count( $regs ),
			'arrived'   => count( $regs ) - count( $absent ),
		],
		'items'       => $items,
		'not_arrived' => array_values( $absent ),
		'pitches'     => $p,
	];
}

/** A pitch count's name in the report. */
function cic_expo_report_pitch_label( string $k ): string {
	return 'withdrawn' === $k ? 'Withdrawn' : cic_expo_pitch_status_label( $k );
}

/**
 * Download the report as a CSV (R16): Section, Label, Count, Checked in, with a BOM, every cell through cic_csv_safe().
 * Sections: Attendees (by group), Tables (confirmed, and how many arrived), Interest (per Program Item), Not arrived
 * (one organization a row) and Pitches.
 */
function cic_expo_report_csv( int $expo_id ): void {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return;
	}
	$r    = cic_expo_report( $expo_id );
	$rows = [];
	foreach ( $r['groups'] as $k => $g ) {
		$rows[] = [ 'Attendees', cic_expo_attend_group_label( $k ), $g['signed_up'], $g['checked_in'] ];
	}
	$rows[] = [ 'Tables', 'Confirmed', $r['tables']['confirmed'], $r['tables']['arrived'] ];
	foreach ( $r['items'] as $it ) {
		$rows[] = [ 'Interest', $it['title'], $it['chose'], $it['chose_checked_in'] ];
	}
	foreach ( $r['not_arrived'] as $org ) {
		$rows[] = [ 'Not arrived', $org, '', '' ];
	}
	foreach ( $r['pitches'] as $k => $n ) {
		$rows[] = [ 'Pitches', cic_expo_report_pitch_label( $k ), $n, '' ];
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="illinois-design-expo-report-' . wp_date( 'Y-m-d', $e['start_ts'], cic_ev_tz() ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // so a spreadsheet reads it as UTF-8
	fputcsv( $out, [ 'Section', 'Label', 'Count', 'Checked in' ] );
	foreach ( $rows as $row ) {
		fputcsv( $out, array_map( 'cic_csv_safe', $row ) );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output
}

add_action(
	'admin_post_cic_expo_report_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_expo_report_csv' );
		$id = absint( $_GET['expo'] ?? 0 );
		if ( ! cic_expo_get( $id ) ) {
			wp_die( 'No such Expo.', 'Careers &amp; Industry', [ 'response' => 404 ] );
		}
		cic_expo_report_csv( $id );
		exit;
	}
);

/* ---------- The day before (R1) ---------- */

/** A Representative's row with its link's token: id, reg_id, user_id, name, email, token; null when it's gone. */
function cic_expo_rep_row( int $rep_id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['reps'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, reg_id, user_id, name, email, token FROM $t WHERE id = %d", $rep_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	if ( ! $row ) {
		return null;
	}
	foreach ( [ 'id', 'reg_id', 'user_id' ] as $k ) {
		$row[ $k ] = (int) $row[ $k ];
	}
	return $row;
}

/**
 * What one person of cic_expo_people() gets the day before (R1): [ my_url, rep_url, calendar file ], or null when they
 * get nothing. An Expo Attendee, and a presenter or accepted Panelist with an account, as an account: the My Expo page and
 * their own day, plus their Representative link (rep_url) when they are a Representative too. A Representative who is
 * nothing else: their own link as my_url (rep_url stays '', it would be the same link) and the day their link shows.
 * Members of a registered organization, Reviewers and staff who are none of these get nothing, nor does a presenter with
 * no account who isn't a Representative.
 */
function cic_expo_day_before_for( array $p, array $expo ): ?array {
	$link = '';
	$reg  = null;
	$rep  = $p['rep'] && $p['rep_id'] ? cic_expo_rep_row( (int) $p['rep_id'] ) : null;
	if ( $rep ) {
		$reg  = cic_expo_reg_get( $rep['reg_id'] );
		$link = $reg ? cic_expo_rep_link( $rep ) : '';
	}
	if ( $p['user_id'] && ( $p['attendee_id'] || $p['presenter'] ) ) {
		return [ cic_expo_my_page_url(), $link, cic_expo_day_ics( (int) $p['user_id'], $expo ) ];
	}
	if ( '' === $link ) {
		return null;
	}
	return [ $link, '', cic_expo_my_ics( cic_expo_my_for( cic_expo_rep_who( $rep, $reg, $expo ), $expo ), $expo ) ];
}

/**
 * Send the day-before email (R1), once: day_before_sent is claimed under the Expo's lock (unset, and the rule due, both
 * read again inside it); in the same locked step, and the claim's transaction, each person taking part gets one
 * expo_day_before through the mail queue, with the calendar file of their day. If an email can't be queued, the ones
 * queued are taken back and nothing is claimed (the next hourly run tries again). Returns how many were queued (0 when
 * another run had claimed it, it isn't due, or it failed).
 */
function cic_expo_day_before_send( array $expo, int $now ): int {
	$n    = 0;
	$fail = false;
	$e    = cic_expo_milestone_claim(
		(int) $expo['id'],
		'day_before_sent',
		$now,
		fn( $x ) => cic_expo_day_before_due( $now, (int) $x['start_ts'], cic_ev_tz() ),
		function ( $x ) use ( &$n, &$fail ) {
			foreach ( cic_expo_people( (int) $x['id'] ) as $p ) {
				$what = cic_expo_day_before_for( $p, $x );
				if ( ! $what ) {
					continue;
				}
				[ $url, $rep_url, $ics ] = $what;
				$vars                    = [
					'first'   => '' !== (string) $p['first'] ? (string) $p['first'] : 'there',
					'my_url'  => $url,
					'rep_url' => $rep_url,
				] + cic_expo_attend_vars( $x, '', cic_expo_page_url() );
				$args                    = [
					'ical'        => $ics,
					'ical_method' => 'PUBLISH',
				];
				if ( ! cic_email_queue( 'expo_day_before', $p['email'], $vars, $args ) ) { // the transaction takes back the ones queued
					$fail = true;
					return new WP_Error( 'cic_expo_day_before_failed', 'an email couldn’t be queued' );
				}
				++$n;
			}
			return [];
		}
	);
	if ( ! $e ) {
		if ( $fail ) {
			cic_log( 'expo_day_before_failed', 0, 'Expo #' . (int) $expo['id'] . ': an email couldn’t be queued' );
		}
		return 0;
	}
	cic_log( 'expo_day_before', 0, $e['title'] . ' (Expo #' . $e['id'] . '): ' . $n . ' emailed' );
	return $n;
}
