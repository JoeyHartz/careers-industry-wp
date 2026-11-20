<?php
/**
 * Illinois Design Expo: the staff screens (Administrators only). Events › Illinois Design Expo lists the Expos and opens
 * one: its details and deadlines, its Sponsorship Packages, its Table Registrations, which staff confirm or decline, mark
 * invoiced or paid, give a table, and link to a public partner logo, and its Expo Attendees, whom staff can add. Every
 * action is a POST with its own nonce (cic_expo_<action>), reports through cic_flash(), and goes back to the screen it
 * came from. The changes that email anyone send those emails themselves (inc/expo/registrations.php, attendees.php,
 * the Review Sessions' Session Changes); the one email started here is every Expo Attendee's "new date or time" when
 * staff save new hours or a new day (cic_expo_attend_moved_mail).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A Table Registration's statuses, in the order staff deal with them. */
const CIC_EXPO_REG_STATUSES = [ 'pending', 'withdraw_req', 'confirmed', 'declined', 'withdrawn' ];

/* ---------- Dates (pure) ---------- */

/**
 * A date (Y-m-d) and a time of day (H:i) in $tz as a Unix timestamp; 0 when either isn't a real date or time.
 *
 * @param string       $ymd The date, as a date input sends it.
 * @param string       $hm  The time, as a time input sends it.
 * @param DateTimeZone $tz  The Expo's time zone.
 * @return int
 */
function cic_expo_local_ts( string $ymd, string $hm, DateTimeZone $tz ): int {
	$ymd = trim( $ymd );
	$hm  = trim( $hm );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) || ! preg_match( '/^\d{2}:\d{2}$/', $hm ) ) {
		return 0;
	}
	$d = DateTime::createFromFormat( '!Y-m-d H:i', $ymd . ' ' . $hm, $tz );
	if ( ! $d || $d->format( 'Y-m-d H:i' ) !== $ymd . ' ' . $hm ) { // 2027-02-30 or 25:00 roll over: not a real date or time
		return 0;
	}
	return $d->getTimestamp();
}

/**
 * When a deadline falls, from its field (Y-m-d; it closes at 23:59 that day): Table Registration's (default 21 days
 * before) or, with $default_of 'cic_expo_signup_close_default', Expo Attendee sign-up's (default the day before). Empty
 * means the default. When the Expo's date changed and the field still holds the old date's default, the deadline moves
 * with the date. 0 when the field isn't a date.
 *
 * @param string       $ymd        The deadline field.
 * @param int          $old_start  The Expo's start before this save (0 for a new Expo).
 * @param int          $new_start  Its start now.
 * @param DateTimeZone $tz         The Expo's time zone.
 * @param string       $default_of The function giving the default for a start: ( int $start, DateTimeZone $tz ) => int.
 * @return int
 */
function cic_expo_deadline_pick( string $ymd, int $old_start, int $new_start, DateTimeZone $tz, string $default_of = 'cic_expo_reg_close_default' ): int {
	$default = $default_of( $new_start, $tz );
	if ( '' === trim( $ymd ) ) {
		return $default;
	}
	$given = cic_expo_local_ts( $ymd, '23:59', $tz );
	if ( $given && $old_start > 0 && $old_start !== $new_start && $default_of( $old_start, $tz ) === $given ) {
		return $default;
	}
	return $given;
}

/**
 * Whether the details form gives a day that has already ended without marking the Expo past. Saving it would make the
 * Expo read-only at once (it would be over), so a mistyped year or day could never be corrected.
 *
 * @param int    $end    When the doors close, as entered.
 * @param string $status The status chosen.
 * @param int    $now    Unix timestamp.
 * @return bool
 */
function cic_expo_date_passed( int $end, string $status, int $now ): bool {
	return $end > 0 && $end < $now && 'past' !== $status;
}

/**
 * Whether a table registration deadline is before the Expo starts (one on or after the start would let partners
 * register, and change their minds, while the Expo is on).
 *
 * @param int $close The deadline.
 * @param int $start When the doors open.
 * @return bool
 */
function cic_expo_deadline_ok( int $close, int $start ): bool {
	return $close > 0 && $close < $start;
}

/* ---------- Small helpers ---------- */

/** A Table Registration's status as staff read it. */
function cic_expo_reg_status_label( string $status ): string {
	return [
		'pending'      => 'Waiting to confirm',
		'confirmed'    => 'Confirmed',
		'withdraw_req' => 'Asked to withdraw',
		'declined'     => 'Declined',
		'withdrawn'    => 'Withdrawn',
	][ $status ] ?? ucfirst( $status );
}

/** A Table Registration's payment as staff read it. */
function cic_expo_pay_label( string $pay ): string {
	return [
		'none'     => 'Not invoiced',
		'invoiced' => 'Invoiced',
		'paid'     => 'Paid',
	][ $pay ] ?? ucfirst( $pay );
}

/** An Expo's status as staff read it. */
function cic_expo_status_label( string $status ): string {
	return [
		'draft'     => 'Draft (not on the site)',
		'published' => 'Published',
		'cancelled' => 'Cancelled',
		'past'      => 'Past',
	][ $status ] ?? ucfirst( $status );
}

/** Is this Expo over (marked past, or its day has ended)? Its details and packages are then kept as they are, for reports. */
function cic_expo_is_over( array $e ): bool {
	return 'past' === $e['status'] || (int) $e['end_ts'] < time();
}

/** What staff are told when they try to change an Expo that's over. */
const CIC_EXPO_OVER = 'This Expo is over; its details are kept for reports.';

/** What staff are told when they try to change an Expo that's cancelled. */
const CIC_EXPO_CANCELLED = 'This Expo is cancelled; its details are kept as they were.';

/** Is this Expo closed to changes: over (cic_expo_is_over()) or cancelled (R2)? Its screen is then read-only. */
function cic_expo_is_closed( array $e ): bool {
	return 'cancelled' === ( $e['status'] ?? '' ) || cic_expo_is_over( $e );
}

/** Why a closed Expo can't be changed, for staff. */
function cic_expo_closed_text( array $e ): string {
	return 'cancelled' === ( $e['status'] ?? '' ) ? CIC_EXPO_CANCELLED : CIC_EXPO_OVER;
}

/** Why this Expo can't be changed now, for staff: '' while it's open (a missing Expo is left to the caller). */
function cic_expo_closed_why( int $expo_id ): string {
	$e = cic_expo_get( $expo_id );
	return $e && cic_expo_is_closed( $e ) ? cic_expo_closed_text( $e ) : '';
}

/** The staff screen's address: the list, or one Expo. */
function cic_expo_admin_url( int $expo_id = 0, array $args = [] ): string {
	return cic_admin_url( 'cic-events', 'expo', ( $expo_id ? [ 'expo' => $expo_id ] : [] ) + $args );
}

/** The Table Registration status the screen is filtered by ('' for all). */
function cic_expo_get_view(): string {
	$v = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which rows to show
	return in_array( $v, CIC_EXPO_REG_STATUSES, true ) ? $v : '';
}

/** "10:00 am – 4:00 pm" in the Expo's time zone. */
function cic_expo_hours( array $e ): string {
	return wp_date( 'g:i a', (int) $e['start_ts'], cic_ev_tz() ) . ' – ' . wp_date( 'g:i a', (int) $e['end_ts'], cic_ev_tz() );
}

/** How many of an Expo's Table Registrations are in each status: status => count. */
function cic_expo_reg_counts( int $expo_id ): array {
	global $wpdb;
	$t   = cic_expo_tables()['regs'];
	$out = [];
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS n FROM $t WHERE expo_id = %d GROUP BY status", $expo_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		$out[ (string) $r['status'] ] = (int) $r['n'];
	}
	return $out;
}

/** An Expo's Table Registrations (of one status, or all): the ones waiting first, then by organization. */
function cic_expo_regs_of( int $expo_id, string $status = '' ): array {
	global $wpdb;
	$t    = cic_expo_tables()['regs'];
	$rows = (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT r.* FROM $t r LEFT JOIN $wpdb->posts p ON p.ID = r.org_id WHERE r.expo_id = %d AND ( %s = '' OR r.status = %s ) ORDER BY FIELD( r.status, 'pending', 'withdraw_req', 'confirmed', 'declined', 'withdrawn' ), p.post_title, r.id", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
			$expo_id,
			$status,
			$status
		),
		ARRAY_A
	);
	return array_map( 'cic_expo_reg_row', $rows );
}

/** The public partner logo entries (ci_employer posts) staff can link an organization to: id => title. */
function cic_expo_employer_entries(): array {
	$out = [];
	foreach ( get_posts(
		[
			'post_type'   => 'ci_employer',
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
		]
	) as $p ) {
		$out[ (int) $p->ID ] = get_the_title( $p );
	}
	return $out;
}

/** The start of a form that posts one staff action: its nonce, the action, the Expo, the filter, and any hidden fields. */
function cic_expo_form( string $do, int $expo_id, array $hidden = [], string $class = '', string $id = '', bool $survey = false ) {
	$url = cic_expo_admin_url( $expo_id, 'survey_global' === $do ? [ 'survey' => 1 ] : [] );
	echo '<form method="post" action="' . esc_url( $url ) . '"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ( $survey ? ' data-cic-survey' : '' ) . ' novalidate>';
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'cic_expo_' . $do ) ) . '">';
	echo '<input type="hidden" name="cic_expo_do" value="' . esc_attr( $do ) . '"><input type="hidden" name="expo" value="' . (int) $expo_id . '"><input type="hidden" name="view" value="' . esc_attr( cic_expo_get_view() ) . '">';
	foreach ( $hidden as $k => $v ) {
		echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
	}
}

/* ---------- Actions ---------- */

/**
 * The Expo details form as cic_expo_save() takes it, or a WP_Error listing what's wrong. $was is the Expo before this
 * save (null for a new one).
 *
 * @return array|WP_Error
 */
function cic_expo_details_in( array $in, ?array $was ) {
	$tz     = cic_ev_tz();
	$date   = (string) ( $in['date'] ?? '' );
	$start  = cic_expo_local_ts( $date, (string) ( $in['open'] ?? '' ), $tz );
	$end    = cic_expo_local_ts( $date, (string) ( $in['close'] ?? '' ), $tz );
	$status = sanitize_key( (string) ( $in['status'] ?? '' ) );
	$errors = [];
	if ( ! $start ) {
		$errors[] = 'Give the Expo a date and the time the doors open.';
	} elseif ( ! $end ) {
		$errors[] = 'Give the time the doors close.';
	} elseif ( $end <= $start ) {
		$errors[] = 'The doors must close after they open.';
	} elseif ( cic_expo_date_passed( $end, $status, time() ) ) {
		$errors[] = 'That date has already passed. Check the year, or mark the Expo past.';
	}
	if ( 'cancelled' === $status ) {
		$errors[] = 'Use Cancel this Expo below.';
	} elseif ( ! in_array( $status, CIC_EXPO_STATUSES, true ) ) {
		$errors[] = 'Choose a status.';
	}
	$close = $start ? cic_expo_deadline_pick( (string) ( $in['reg_close'] ?? '' ), $was ? (int) $was['start_ts'] : 0, $start, $tz ) : 0;
	if ( $start && ! $close ) {
		$errors[] = 'The table registration deadline must be a date.';
	} elseif ( $start && ! cic_expo_deadline_ok( $close, $start ) ) {
		$errors[] = 'The deadline must be before the Expo.';
	}
	$signup = $start ? cic_expo_deadline_pick( (string) ( $in['signup_close'] ?? '' ), $was ? (int) $was['start_ts'] : 0, $start, $tz, 'cic_expo_signup_close_default' ) : 0;
	if ( $start && ! $signup ) {
		$errors[] = 'Attendee sign-up closes must be a date.';
	} elseif ( $start && ! cic_expo_deadline_ok( $signup, $start ) ) {
		$errors[] = 'Attendee sign-up must close before the Expo.';
	}
	$pitch = $start ? cic_expo_deadline_pick( (string) ( $in['pitch_close'] ?? '' ), $was ? (int) $was['start_ts'] : 0, $start, $tz, 'cic_expo_pitch_close_default' ) : 0;
	if ( $start && ! $pitch ) {
		$errors[] = 'Pitches close must be a date.';
	} elseif ( $start && ! cic_expo_deadline_ok( $pitch, $start ) ) {
		$errors[] = 'Pitches must close before the Expo.';
	}
	[ $early_from, $early_to, $early_err ] = cic_expo_early_in( (string) ( $in['early_from'] ?? '' ), (string) ( $in['early_to'] ?? '' ), $close, $tz );
	if ( '' !== $early_err ) {
		$errors[] = $early_err;
	}
	if ( $errors ) {
		return new WP_Error( 'cic_expo_invalid', implode( ' ', $errors ) );
	}
	return [
		'title'    => (string) ( $in['title'] ?? '' ),
		'start_ts' => $start,
		'end_ts'   => $end,
		'venue'    => (string) ( $in['venue'] ?? '' ),
		'address'  => (string) ( $in['address'] ?? '' ),
		'intro'    => (string) ( $in['intro'] ?? '' ),
		'status'   => $status,
		'settings' => [
			'reg_close'    => $close,
			'signup_close' => $signup,
			'pitch_close'  => $pitch,
			'early_from'   => $early_from,
			'early_to'     => $early_to,
		],
	];
}

/**
 * The early window's fields (R13): "Invited organizations only" from one date to another, each 00:00 Chicago. Both empty
 * is off; otherwise both must be dates, from before to, and to no later than the registration deadline ($close).
 *
 * @return array [ from, to, error ('' when fine) ]
 */
function cic_expo_early_in( string $from, string $to, int $close, DateTimeZone $tz ): array {
	$from = trim( $from );
	$to   = trim( $to );
	if ( '' === $from && '' === $to ) {
		return [ 0, 0, '' ];
	}
	if ( '' === $from || '' === $to ) {
		return [ 0, 0, 'Give both dates for invited organizations only, or neither.' ];
	}
	$f = cic_expo_local_ts( $from, '00:00', $tz );
	$t = cic_expo_local_ts( $to, '00:00', $tz );
	if ( ! $f || ! $t ) {
		return [ 0, 0, 'Invited organizations only needs two dates.' ];
	}
	if ( $f >= $t ) {
		return [ 0, 0, 'Invited organizations only must end after it starts.' ];
	}
	if ( $close && $t > $close ) {
		return [ 0, 0, 'Invited organizations only must end by the table registration deadline.' ];
	}
	return [ $f, $t, '' ];
}

/** A WP_Error from storage as one sentence for staff: the field messages when there are any. */
function cic_expo_error_text( WP_Error $e ): string {
	$fields = (array) ( $e->get_error_data()['fields'] ?? [] );
	return $fields ? implode( ' ', array_values( $fields ) ) : $e->get_error_message();
}

/** When each of an Expo's Program Items starts: item id => start (0 = no time yet). */
function cic_expo_item_times( int $expo_id ): array {
	$out = [];
	foreach ( cic_expo_entries( $expo_id ) as $en ) {
		if ( 'item' === $en['kind'] && $en['item_id'] ) {
			$out[ $en['item_id'] ] = $en['start_ts'];
		}
	}
	return $out;
}

/** Save an Expo's details. Returns [ ok, message ]. */
function cic_expo_do_save( int $expo_id, array $in ): array {
	$was = cic_expo_get( $expo_id );
	if ( ! $was ) {
		return [ false, 'That Expo wasn’t found.' ];
	}
	if ( cic_expo_is_closed( $was ) ) {
		return [ false, cic_expo_closed_text( $was ) ];
	}
	$row = cic_expo_details_in( $in, $was );
	if ( is_wp_error( $row ) ) {
		return [ false, $row->get_error_message() ];
	}
	// Under the Expo's lock, read again, so a save never writes back a stale copy over a milestone or a cancellation
	// claimed meanwhile. The follow-ups and mail below come after the lock (never nested with the reviews lock).
	$res = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $row, &$was ) {
			$cur = cic_expo_get( $expo_id );
			if ( ! $cur ) {
				return new WP_Error( 'cic_expo_none', 'That Expo wasn’t found.' );
			}
			if ( cic_expo_is_closed( $cur ) ) {
				return new WP_Error( 'cic_expo_closed', cic_expo_closed_text( $cur ) );
			}
			if ( ! empty( $cur['settings']['day_before_sent'] ) && cic_expo_day_before_reset( (int) $cur['start_ts'], (int) $row['start_ts'], time(), cic_ev_tz() ) ) {
				$row['settings']['day_before_sent'] = 0; // a later day still to come gets its own day-before email
			}
			$was = $cur; // the follow-ups compare with the Expo as it was just before this save
			return cic_expo_save( $row, $expo_id );
		}
	);
	if ( is_wp_error( $res ) ) {
		return [ false, cic_expo_error_text( $res ) ];
	}
	$now   = cic_expo_get( $expo_id );
	$times = cic_expo_item_times( $expo_id );
	$moved = cic_expo_schedule_follow( $was, $now ); // a new day moves every Schedule Entry to the same time of day
	$items = array_keys( array_diff_assoc( cic_expo_item_times( $expo_id ), $times ) );
	if ( $items ) {
		cic_expo_items_moved_mail( $expo_id, $items ); // their presenters and Panelists; everyone who chose one gets expo_attend_moved
	}
	$warn = trim( cic_expo_schedule_note() . ' ' . cic_expo_review_follow( $was, $now ) ); // its Review Event follows its entry, or a cancellation
	if ( $now['start_ts'] !== $was['start_ts'] || $now['end_ts'] !== $was['end_ts'] ) {
		$out = cic_expo_schedule_outside( $now );
		if ( $out ) {
			$tz    = cic_ev_tz();
			$warn .= ( '' !== $warn ? ' ' : '' ) . 'These Schedule Entries are now outside the Expo’s hours: ' . implode( '; ', array_map( fn( $en ) => $en['title'] . ' (' . wp_date( 'g:i a', $en['start_ts'], $tz ) . '–' . wp_date( 'g:i a', $en['end_ts'], $tz ) . ')', $out ) ) . '. Change them in the Expo Schedule if they should move.';
		}
	}
	if ( 'published' === $now['status'] && ( $now['start_ts'] !== $was['start_ts'] || $now['end_ts'] !== $was['end_ts'] ) ) {
		cic_expo_attend_moved_mail( $expo_id );
	}
	$close  = (int) $row['settings']['reg_close'];
	$signup = (int) $row['settings']['signup_close'];
	$pitch  = (int) $row['settings']['pitch_close'];
	$note   = $moved ? ' ' . ( 1 === $moved ? 'One Schedule Entry' : $moved . ' Schedule Entries' ) . ' moved to the new date.' : '';
	$note  .= cic_expo_close_ts( $was ) !== $close ? ' Table registration now closes ' . wp_date( 'D, M j', $close, cic_ev_tz() ) . ' at 11:59 pm.' : '';
	$note  .= cic_expo_signup_close_ts( $was ) !== $signup ? ' Attendee sign-up now closes ' . wp_date( 'D, M j', $signup, cic_ev_tz() ) . ' at 11:59 pm.' : '';
	$note  .= cic_expo_pitch_close_ts( $was ) !== $pitch ? ' Pitches now close ' . wp_date( 'D, M j', $pitch, cic_ev_tz() ) . ' at 11:59 pm.' : '';
	return '' !== $warn ? [ 'warning', 'Saved.' . $note . ' ' . $warn ] : [ true, 'Saved.' . $note ];
}

/** Set an Expo marked past back to published, while its day hasn't ended. Returns [ ok, message ]. */
function cic_expo_do_unpast( int $expo_id ): array {
	$e = cic_expo_get( $expo_id );
	if ( ! $e || 'past' !== $e['status'] || $e['end_ts'] < time() ) {
		return [ false, $e && $e['end_ts'] < time() ? CIC_EXPO_OVER : 'Nothing was done.' ];
	}
	$res = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id ) {
			$cur = cic_expo_get( $expo_id ); // read again under the lock: still marked past, and its day not over
			if ( ! $cur || 'past' !== $cur['status'] || $cur['end_ts'] < time() ) {
				return new WP_Error( 'cic_expo_unpast', $cur && $cur['end_ts'] < time() ? CIC_EXPO_OVER : 'Nothing was done.' );
			}
			return cic_expo_save( [ 'status' => 'published' ], $expo_id );
		}
	);
	return is_wp_error( $res ) ? [ false, cic_expo_error_text( $res ) ] : [ true, 'Set back to published. Its details and Sponsorship Packages can be changed again.' ];
}

/** Create an Expo, copying the Sponsorship Packages of another when asked. Returns [ ok, message, new Expo's id ]. */
function cic_expo_do_new( array $in ): array {
	$row = cic_expo_details_in( $in, null );
	if ( is_wp_error( $row ) ) {
		return [ false, $row->get_error_message(), 0 ];
	}
	$row['settings']['survey']      = cic_expo_survey_global(); // its own copy of the Expo Survey questions (R10)
	$row['settings']['survey_rate'] = true;
	$id                             = cic_expo_save( $row );
	if ( is_wp_error( $id ) ) {
		return [ false, cic_expo_error_text( $id ), 0 ];
	}
	$e    = cic_expo_get( $id );
	$msg  = 'Created ' . $e['title'] . '.';
	$from = ! empty( $in['copy'] ) ? cic_expo_get( absint( $in['copy_from'] ?? 0 ) ) : null;
	if ( $from && $from['id'] !== $id ) {
		$n    = cic_expo_copy_packages( $from['id'], $id );
		$msg .= ' Copied ' . $n . ( 1 === $n ? ' Sponsorship Package' : ' Sponsorship Packages' ) . ' from ' . $from['title'] . '.';
	}
	$sched = ! empty( $in['copy_schedule'] ) ? cic_expo_get( absint( $in['copy_from'] ?? 0 ) ) : null;
	if ( $sched && $sched['id'] !== $id ) {
		[ $ns, $ne ] = cic_expo_copy_schedule( $sched['id'], $id );
		$msg        .= ' Copied ' . $ns . ( 1 === $ns ? ' Space' : ' Spaces' ) . ' and ' . $ne . ( 1 === $ne ? ' Schedule Entry' : ' Schedule Entries' ) . ' from ' . $sched['title'] . '.';
	}
	if ( ! cic_expo_entries( $id ) ) { // nothing copied: Check-in, Career fair and Lunch
		cic_expo_schedule_defaults( $id );
	}
	if ( 'draft' === $e['status'] ) {
		$msg .= ' It’s a draft, so it isn’t on the site until you publish it.';
	}
	return [ true, $msg, $id ];
}

/** Add or change a Sponsorship Package. Returns [ ok, message ]. */
function cic_expo_do_package( int $expo_id, int $pkg_id, array $in ): array {
	$e = cic_expo_get( $expo_id );
	if ( $e && cic_expo_is_closed( $e ) ) {
		return [ false, cic_expo_closed_text( $e ) ];
	}
	$qty = trim( (string) ( $in['qty'] ?? '' ) );
	$res = cic_expo_package_save(
		$expo_id,
		[
			'name'     => (string) ( $in['name'] ?? '' ),
			'price'    => trim( (string) ( $in['price'] ?? '' ) ),
			'benefits' => (string) ( $in['benefits'] ?? '' ),
			'tables'   => trim( (string) ( $in['tables'] ?? '' ) ),
			'qty'      => '' === $qty ? 0 : $qty, // empty: no limit
			'sort'     => (int) ( $in['sort'] ?? 0 ),
			'active'   => empty( $in['active'] ) ? 0 : 1,
		],
		$pkg_id
	);
	if ( is_wp_error( $res ) ) {
		$fields = (array) ( $res->get_error_data()['fields'] ?? [] );
		$names  = [
			'price'  => 'Price',
			'tables' => 'Tables',
			'qty'    => 'Limit',
		];
		$bits   = [];
		foreach ( $fields as $k => $m ) {
			$bits[] = isset( $names[ $k ] ) ? $names[ $k ] . ': ' . lcfirst( $m ) : $m;
		}
		return [ false, $bits ? implode( ' ', $bits ) : $res->get_error_message() ];
	}
	$p = cic_expo_package_get( (int) $res );
	return [ true, ( $pkg_id ? 'Saved ' : 'Added ' ) . $p['name'] . '.' ];
}

/** Delete a Sponsorship Package no one has registered with. Returns [ ok, message ]. */
function cic_expo_do_package_delete( int $expo_id, int $pkg_id ): array {
	$p = cic_expo_package_get( $pkg_id );
	if ( ! $p || $p['expo_id'] !== $expo_id ) {
		return [ false, 'That Sponsorship Package wasn’t found.' ];
	}
	$closed = cic_expo_closed_why( $expo_id );
	if ( '' !== $closed ) {
		return [ false, $closed ];
	}
	$del = cic_expo_package_delete( $pkg_id );
	if ( is_wp_error( $del ) ) {
		return [ false, $del->get_error_message() ];
	}
	if ( ! $del ) {
		return [ false, $p['name'] . ' has Table Registrations, so it can’t be deleted. Untick Active to stop offering it.' ];
	}
	return [ true, 'Deleted ' . $p['name'] . '.' ];
}

/** Confirm, decline, approve or refuse a withdrawal, or reopen a Table Registration. Returns [ ok, message ]. */
function cic_expo_do_act( int $rid, string $action, string $note ): array {
	$msgs = [
		'confirm'          => 'Confirmed %s. Its members were emailed.',
		'decline'          => 'Declined %s. Its members were emailed.',
		'approve_withdraw' => '%s is withdrawn. Its members were emailed.',
		'refuse_withdraw'  => '%s stays confirmed. Its members were emailed.',
		'reopen'           => 'Reopened %s. It’s waiting for you to confirm it.',
	];
	if ( ! isset( $msgs[ $action ] ) ) {
		return [ false, 'Nothing was done.' ];
	}
	$was  = cic_expo_reg_get( $rid );
	$expo = $was ? cic_expo_get( $was['expo_id'] ) : null;
	if ( $expo && cic_expo_is_closed( $expo ) ) {
		return [ false, cic_expo_closed_text( $expo ) ];
	}
	$reg = cic_expo_reg_act( $rid, $action, true, in_array( $action, [ 'decline', 'refuse_withdraw' ], true ) ? $note : '' );
	if ( is_wp_error( $reg ) ) {
		return [ false, $reg->get_error_message() ];
	}
	$msg = sprintf( $msgs[ $action ], cic_expo_org_name( $reg['org_id'] ) );
	if ( 'confirm' === $action && 'ci_org' === get_post_type( (int) $reg['org_id'] ) && ! (int) get_post_meta( (int) $reg['org_id'], 'cic_org_listed', true ) ) {
		// R13: the notice also points to the organization's edit screen; the 'html' item is the notice as safe HTML (the link)
		$link = get_edit_post_link( (int) $reg['org_id'], 'raw' );
		$html = esc_html( $msg . " It isn't Listed on the Employers page yet: " ) . '<a href="' . esc_url( (string) $link ) . '">List it</a>.';
		return [
			true,
			$msg . " It isn't Listed on the Employers page yet: List it.",
			'html' => $html,
		];
	}
	return [ true, $msg ];
}

/** Mark a Table Registration not invoiced, invoiced or paid. Returns [ ok, message ]. */
function cic_expo_do_pay( int $rid, string $pay ): array {
	$reg = cic_expo_reg_get( $rid );
	if ( ! $reg || ! in_array( $pay, CIC_EXPO_PAY, true ) ) {
		return [ false, 'Nothing was done.' ];
	}
	if ( ! in_array( $reg['status'], [ 'confirmed', 'withdraw_req' ], true ) ) {
		return [ false, 'Only a confirmed Table Registration can be invoiced or marked paid.' ];
	}
	if ( $reg['pay'] === $pay ) {
		return [ true, 'Nothing changed.' ];
	}
	if ( ! cic_expo_reg_set_pay( $rid, $pay ) ) {
		return [ false, 'Someone else is changing this Expo right now. Please try again in a moment.' ];
	}
	$org = cic_expo_org_name( $reg['org_id'] );
	return [ true, 'none' === $pay ? 'Marked ' . $org . ' as not invoiced.' : 'Marked ' . $org . ' as ' . $pay . '. Its members were emailed.' ];
}

/** Give a Table Registration its table label and, when given, its Space. Returns [ ok, message ]. */
function cic_expo_do_table( int $rid, string $tbl, ?int $space_id = null ): array {
	$reg = cic_expo_reg_get( $rid );
	$set = $reg ? cic_expo_reg_set_table( $rid, $tbl, $space_id ) : false;
	if ( is_wp_error( $set ) ) {
		return [ false, $set->get_error_message() ];
	}
	if ( ! $set ) {
		return [ false, 'Nothing was done.' ];
	}
	$now   = cic_expo_reg_get( $rid );
	$org   = cic_expo_org_name( $reg['org_id'] );
	$space = $now['space_id'] ? cic_expo_space_get( (int) $now['space_id'] ) : null;
	$where = $space ? ' in ' . $space['name'] : '';
	return [ true, '' === (string) $now['tbl'] ? ( $space ? $org . '’s table is' . $where . ', with no label.' : 'Cleared ' . $org . '’s table.' ) : $org . ' is at table ' . $now['tbl'] . $where . '.' ];
}

/**
 * Link a confirmed Table Registration's organization to its public partner logo entry, and add "Illinois Design Expo"
 * to that entry's Ways engaged (keeping the others). Entry 0 removes the link. Returns [ ok, message ].
 */
function cic_expo_do_link_logo( int $rid, int $entry ): array {
	$reg = cic_expo_reg_get( $rid );
	if ( ! $reg || ! in_array( $reg['status'], [ 'confirmed', 'withdraw_req' ], true ) ) {
		return [ false, 'Only a confirmed Table Registration can be linked to a partner logo.' ];
	}
	$org = cic_expo_org_name( $reg['org_id'] );
	if ( ! $entry ) {
		delete_post_meta( $reg['org_id'], 'cic_org_employer' );
		return [ true, $org . ' is no longer linked to a partner logo.' ];
	}
	$p = get_post( $entry );
	if ( ! $p || 'ci_employer' !== $p->post_type ) {
		return [ false, 'Choose a partner logo.' ];
	}
	update_post_meta( $reg['org_id'], 'cic_org_employer', (int) $p->ID );
	$ways = array_values( array_filter( array_map( 'strval', (array) get_post_meta( $p->ID, 'ci_engaged', true ) ), 'strlen' ) );
	if ( ! in_array( 'Illinois Design Expo', $ways, true ) ) {
		$ways[] = 'Illinois Design Expo';
		update_post_meta( $p->ID, 'ci_engaged', $ways );
		cic_bust_site_data();
	}
	return [ true, $org . ' is linked to the partner logo ' . get_the_title( $p ) . ', which now lists Illinois Design Expo in its Ways engaged.' ];
}

/**
 * Add an Expo Attendee by their account's email address, after the sign-up deadline too (they're emailed as if they had
 * signed up). Returns [ ok, message ].
 */
function cic_expo_do_attend_add( int $expo_id, string $email ): array {
	$email = sanitize_email( trim( $email ) );
	$u     = is_email( $email ) ? get_user_by( 'email', $email ) : false;
	if ( ! $u ) {
		return [ false, '' === $email ? 'Give the email address of their account.' : 'No account uses ' . $email . '. They need an account on the site before they can attend.' ];
	}
	$name = $u->display_name;
	$row  = cic_expo_attend( $expo_id, $u->ID, 'signup', true );
	if ( ! is_wp_error( $row ) ) {
		return [ true, 'Added ' . $name . ' as an Expo Attendee. They were emailed.' ];
	}
	$code = substr( $row->get_error_code(), strlen( 'cic_expo_' ) );
	$expo = cic_expo_get( $expo_id );
	if ( 'over' === $code && $expo && 'cancelled' === $expo['status'] ) {
		return [ false, CIC_EXPO_CANCELLED ];
	}
	if ( 'over' === $code && $expo && 'draft' === $expo['status'] ) {
		return [ false, 'Publish the Expo before adding Expo Attendees.' ];
	}
	$msgs = [
		'signin'       => 'That account can’t sign up for the Expo.',
		'not_attendee' => $name . ' can’t be an Expo Attendee: only students, faculty and alumni can attend.',
		'inactive'     => $name . '’s account is waiting for approval. Approve it first.',
		'already'      => $name . ' is already an Expo Attendee.',
		'over'         => CIC_EXPO_OVER,
	];
	return [ false, $msgs[ $code ] ?? $row->get_error_message() ];
}

/** Create the Expo's portfolio Review Event. Returns [ ok, message ]. */
function cic_expo_do_review_create( int $expo_id ): array {
	$row = cic_expo_review_create( $expo_id );
	if ( is_wp_error( $row ) ) {
		return [ false, $row->get_error_message() ];
	}
	return [ true, 'Created ' . $row['title'] . '. It’s on Portfolio Reviews now: open it there to approve Reviewers and change its settings.' ];
}

/** Add or change a Space. Returns [ ok, message ]. */
function cic_expo_do_space( int $expo_id, int $space_id, array $in ): array {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return [ false, 'That Expo wasn’t found.' ];
	}
	if ( cic_expo_is_closed( $e ) ) {
		return [ false, cic_expo_closed_text( $e ) ];
	}
	$res = cic_expo_space_save(
		$expo_id,
		[
			'name'     => (string) ( $in['name'] ?? '' ),
			'capacity' => (string) ( $in['capacity'] ?? '' ),
			'sort'     => (int) ( $in['sort'] ?? 0 ),
		],
		$space_id
	);
	if ( is_wp_error( $res ) ) {
		return [ false, cic_expo_error_text( $res ) ];
	}
	return [ true, ( $space_id ? 'Saved ' : 'Added ' ) . cic_expo_space_get( (int) $res )['name'] . '.' ];
}

/** Delete a Space nothing uses. Returns [ ok, message ]. */
function cic_expo_do_space_delete( int $expo_id, int $space_id ): array {
	$sp = cic_expo_space_get( $space_id );
	if ( ! $sp || $sp['expo_id'] !== $expo_id ) {
		return [ false, 'That Space wasn’t found.' ];
	}
	$closed = cic_expo_closed_why( $expo_id );
	if ( '' !== $closed ) {
		return [ false, $closed ];
	}
	[ $entries, $tables ] = cic_expo_space_uses( $space_id );
	if ( $entries || $tables ) {
		$bits = array_filter( [ $entries ? $entries . ( 1 === $entries ? ' Schedule Entry' : ' Schedule Entries' ) : '', $tables ? $tables . ( 1 === $tables ? ' table' : ' tables' ) : '' ] );
		return [ false, $sp['name'] . ' can’t be deleted while it’s in use (' . implode( ' and ', $bits ) . '). Move them to another Space first.' ];
	}
	if ( ! cic_expo_space_delete( $space_id ) ) {
		return [ false, 'Someone else is changing this Expo right now. Please try again in a moment.' ];
	}
	return [ true, 'Deleted ' . $sp['name'] . '.' ];
}

/** Add or change a Schedule Entry from the schedule's form (times of day on the Expo's date, Chicago). Returns [ ok, message ]. */
function cic_expo_do_entry( int $expo_id, int $entry_id, array $in ): array {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return [ false, 'That Expo wasn’t found.' ];
	}
	if ( cic_expo_is_closed( $e ) ) {
		return [ false, cic_expo_closed_text( $e ) ];
	}
	if ( $entry_id ) {
		$was = cic_expo_entry_get( $entry_id );
		if ( ! $was || $was['expo_id'] !== $expo_id ) {
			return [ false, 'That Schedule Entry wasn’t found.' ];
		}
	}
	$tz  = cic_ev_tz();
	$day = wp_date( 'Y-m-d', $e['start_ts'], $tz );
	$row = [
		'title'    => (string) ( $in['title'] ?? '' ),
		'start_ts' => cic_expo_local_ts( $day, (string) ( $in['start'] ?? '' ), $tz ),
		'end_ts'   => cic_expo_local_ts( $day, (string) ( $in['end'] ?? '' ), $tz ),
		'space_id' => absint( $in['space_id'] ?? 0 ),
		'audience' => sanitize_key( (string) ( $in['audience'] ?? '' ) ),
		'fixed'    => empty( $in['fixed'] ) ? 0 : 1,
	];
	if ( ! $entry_id ) {
		$row['kind'] = 'other';
	} elseif ( 'item' === $was['kind'] ) {
		unset( $row['title'] ); // a Program Item's entry is titled by the item
	}
	$res = cic_expo_entry_save( $expo_id, $row, $entry_id );
	if ( is_wp_error( $res ) ) {
		return [ false, cic_expo_error_text( $res ) ];
	}
	$en   = cic_expo_entry_get( (int) $res );
	$msg  = ( $entry_id ? 'Saved ' : 'Added ' ) . ( '' !== $en['title'] ? $en['title'] : 'the entry' ) . '.';
	$warn = cic_expo_schedule_note();
	if ( $en['start_ts'] < $e['start_ts'] || $en['end_ts'] > $e['end_ts'] ) {
		$warn = trim( $warn . ' It’s outside the Expo’s hours (' . cic_expo_hours( $e ) . ').' );
	}
	return '' !== $warn ? [ 'warning', $msg . ' ' . $warn ] : [ true, $msg ];
}

/** Delete a Schedule Entry (never the career fair's or the portfolio review's). Returns [ ok, message ]. */
function cic_expo_do_entry_delete( int $expo_id, int $entry_id ): array {
	$en = cic_expo_entry_get( $entry_id );
	if ( ! $en || $en['expo_id'] !== $expo_id ) {
		return [ false, 'That Schedule Entry wasn’t found.' ];
	}
	$closed = cic_expo_closed_why( $expo_id );
	if ( '' !== $closed ) {
		return [ false, $closed ];
	}
	if ( in_array( $en['kind'], [ 'fair', 'review' ], true ) ) {
		return [ false, 'The ' . strtolower( cic_expo_entry_kind_label( $en['kind'] ) ) . ' entry can’t be deleted; change its time instead.' ];
	}
	if ( 'item' === $en['kind'] ) {
		return [ false, 'A Program Item’s entry can’t be deleted; cancel the Program Item instead.' ];
	}
	if ( ! cic_expo_entry_delete( $entry_id ) ) {
		return [ false, 'Someone else is changing this Expo right now. Please try again in a moment.' ];
	}
	return [ true, 'Deleted ' . ( '' !== $en['title'] ? $en['title'] : 'the entry' ) . '.' ];
}

/** Take staff's POSTs: check the nonce and who is asking, run the action, say what happened and go back to the screen. */
function cic_expo_admin_actions() {
	if ( empty( $_POST['cic_expo_do'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only notices that one of our forms was sent; the nonce is checked next
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
	}
	$do = sanitize_key( wp_unslash( $_POST['cic_expo_do'] ) );
	check_admin_referer( 'cic_expo_' . $do );
	$in   = (array) wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is cleaned where it is used
	$expo = absint( $in['expo'] ?? 0 );
	$id   = absint( $in['id'] ?? 0 );
	$view = sanitize_key( (string) ( $in['view'] ?? '' ) );
	$args = in_array( $view, CIC_EXPO_REG_STATUSES, true ) ? [ 'status' => $view ] : [];
	if ( 0 === strpos( $do, 'reg_' ) ) { // a registration's own Expo, whatever the form said
		$reg  = cic_expo_reg_get( $id );
		$expo = $reg ? $reg['expo_id'] : $expo;
	}
	$to = cic_expo_admin_url( $expo, $args );
	switch ( $do ) {
		case 'save_expo':
			$res = cic_expo_do_save( $expo, $in );
			break;
		case 'unpast':
			$res = cic_expo_do_unpast( $expo );
			break;
		case 'cancel_expo':
			$res = cic_expo_do_cancel( $expo );
			break;
		case 'survey_global':
			$res = cic_expo_do_survey_global( (array) ( $in['q'] ?? [] ) );
			$to  = cic_expo_admin_url( 0, [ 'survey' => 1 ] );
			break;
		case 'returns_send':
			$res = cic_expo_do_returns_send( $expo, (array) ( $in['u'] ?? [] ) );
			$to  = cic_expo_admin_url( $expo ) . '#expo-returns-h';
			break;
		case 'survey_save':
			$res = cic_expo_do_survey_expo( $expo, (array) ( $in['q'] ?? [] ), ! empty( $in['rate'] ) );
			$to  = cic_expo_admin_url( $expo ) . '#expo-survey-h';
			break;
		case 'new_expo':
			$res = cic_expo_do_new( $in );
			$to  = $res[0] ? cic_expo_admin_url( $res[2] ) : cic_expo_admin_url( 0, [ 'new' => 1 ] );
			break;
		case 'save_package':
			$res = cic_expo_do_package( $expo, $id, $in );
			break;
		case 'delete_package':
			$res = cic_expo_do_package_delete( $expo, $id );
			break;
		case 'reg_act':
			$res = cic_expo_do_act( $id, sanitize_key( (string) ( $in['act'] ?? '' ) ), (string) ( $in['note'] ?? '' ) );
			break;
		case 'reg_pay':
			$res = cic_expo_do_pay( $id, sanitize_key( (string) ( $in['pay'] ?? '' ) ) );
			break;
		case 'reg_table':
			$res = cic_expo_do_table( $id, (string) ( $in['tbl'] ?? '' ), isset( $in['space_id'] ) ? absint( $in['space_id'] ) : null );
			break;
		case 'reg_link_logo':
			$res = cic_expo_do_link_logo( $id, absint( $in['entry'] ?? 0 ) );
			break;
		case 'attend_add':
			$res = cic_expo_do_attend_add( $expo, (string) ( $in['email'] ?? '' ) );
			break;
		case 'review_create':
			$res = cic_expo_do_review_create( $expo );
			break;
		case 'space_save':
			$res = cic_expo_do_space( $expo, $id, $in );
			break;
		case 'space_delete':
			$res = cic_expo_do_space_delete( $expo, $id );
			break;
		case 'entry_save':
			$res = cic_expo_do_entry( $expo, $id, $in );
			break;
		case 'entry_delete':
			$res = cic_expo_do_entry_delete( $expo, $id );
			break;
		case 'pitch_act':
			$res = cic_expo_do_pitch( $expo, $id, sanitize_key( (string) ( $in['act'] ?? '' ) ), (string) ( $in['note'] ?? '' ) );
			$to  = cic_expo_admin_url( $expo ) . '#expo-pitches-h';
			break;
		case 'item_save':
			$res = cic_expo_do_item( $expo, $id, $in );
			$to  = cic_expo_item_admin_url( $expo, $res[0] ? (int) $res[2] : $id );
			break;
		case 'item_cancel':
			$res = cic_expo_do_item_cancel( $expo, $id );
			$to  = cic_expo_item_admin_url( $expo, $id );
			break;
		case 'person_add':
			$res = cic_expo_do_person_add( $expo, $id, $in );
			$to  = cic_expo_item_admin_url( $expo, $id );
			break;
		case 'person_remove':
			$res = cic_expo_do_person_remove( $expo, $id, absint( $in['person'] ?? 0 ) );
			$to  = cic_expo_item_admin_url( $expo, $id );
			break;
		case 'person_resend':
			$res = cic_expo_do_person_resend( $expo, $id, absint( $in['person'] ?? 0 ) );
			$to  = cic_expo_item_admin_url( $expo, $id );
			break;
		case 'person_moderator':
			$res = cic_expo_do_person_moderator( $expo, $id, absint( $in['person'] ?? 0 ) );
			$to  = cic_expo_item_admin_url( $expo, $id );
			break;
		case 'checkin':
		case 'arrived':
		case 'checkin_add':
			if ( 'arrived' === $do ) { // the registration's own Expo, whatever the form said
				$reg  = cic_expo_reg_get( $id );
				$expo = $reg ? $reg['expo_id'] : $expo;
			}
			$res = cic_expo_do_checkin( $do, $expo, $id, $in );
			$to  = cic_expo_checkin_url( $expo, sanitize_text_field( (string) ( $in['q'] ?? '' ) ) );
			break;
		default:
			$res = [ false, 'Nothing was done.' ];
	}
	cic_flash( $res[0], $res[1], (string) ( $res['html'] ?? '' ) );
	wp_safe_redirect( $to );
	exit;
}
add_action( 'admin_init', 'cic_expo_admin_actions' );

/* ---------- Events › Illinois Design Expo ---------- */

/** The tab: the list of Expos, a new one (?new=1), or one Expo (?expo=). */
function cic_expo_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap cic-admin"><h1>Illinois Design Expo</h1>';
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading which screen to show
	$id  = absint( $_GET['expo'] ?? 0 );
	$new = ! empty( $_GET['new'] );
	$sv  = ! empty( $_GET['survey'] );
	// phpcs:enable
	if ( $sv && ! $id ) {
		cic_expo_admin_survey_global();
		echo '</div>';
		return;
	}
	if ( $new ) {
		cic_expo_admin_new();
		echo '</div>';
		return;
	}
	if ( $id ) {
		$e = cic_expo_get( $id );
		if ( $e && ! empty( $_GET['checkin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen to show
			cic_expo_admin_checkin( $e );
			echo '</div>';
			return;
		}
		if ( $e ) {
			cic_expo_admin_expo( $e );
			echo '</div>';
			return;
		}
		echo '<div class="notice notice-error inline"><p>That Expo wasn’t found.</p></div>';
	}
	cic_expo_admin_list();
	echo '</div>';
}

/** The list of Expos: the current one first, then the rest, latest first. */
function cic_expo_admin_list() {
	$cur  = cic_expo_current();
	$all  = array_reverse( cic_expo_all() );
	$list = $cur ? array_merge( [ $cur ], array_values( array_filter( $all, fn( $e ) => $e['id'] !== $cur['id'] ) ) ) : $all;
	echo '<p class="description" style="max-width:820px">Each year’s Expo is made here, not in the calendar. Open one to change its details and Sponsorship Packages and to confirm Table Registrations. The Expo page always shows the current Expo: the next published one, or the last one until the next is published. A cancelled Expo stays on it, saying it’s cancelled, until its day ends.</p>';
	echo '<p><a class="button button-primary" href="' . esc_url( cic_expo_admin_url( 0, [ 'new' => 1 ] ) ) . '">New Expo</a> <a class="button" id="expo-survey-global-link" href="' . esc_url( cic_expo_admin_url( 0, [ 'survey' => 1 ] ) ) . '">Expo Survey questions</a></p>';
	echo '<table class="widefat striped" id="expo-list" style="max-width:1100px"><thead><tr><th>Date</th><th>Expo</th><th>Status</th><th>Table Registrations</th><th></th></tr></thead><tbody>';
	foreach ( $list as $e ) {
		$c    = cic_expo_reg_counts( $e['id'] );
		$wait = ( $c['pending'] ?? 0 ) + ( $c['withdraw_req'] ?? 0 );
		$is   = $cur && $cur['id'] === $e['id'];
		echo '<tr><td>' . esc_html( wp_date( 'D, M j, Y', $e['start_ts'], cic_ev_tz() ) ) . '<br><span class="description">' . esc_html( cic_expo_hours( $e ) ) . '</span></td>';
		echo '<td><strong>' . esc_html( $e['title'] ) . '</strong>' . ( '' !== $e['venue'] ? '<br><span class="description">' . esc_html( $e['venue'] ) . '</span>' : '' ) . '</td>';
		echo '<td>' . esc_html( cic_expo_status_label( $e['status'] ) ) . ( $is ? ' <span class="cic-src cic-src--feed">Current</span>' : '' ) . '</td>';
		echo '<td>' . (int) ( $c['confirmed'] ?? 0 ) . ' confirmed' . ( $wait ? ', <strong>' . (int) $wait . ' to confirm</strong>' : '' ) . '</td>';
		echo '<td><a class="button' . ( $wait ? ' button-primary' : '' ) . '" href="' . esc_url( cic_expo_admin_url( $e['id'] ) ) . '">Edit<span class="screen-reader-text"> ' . esc_html( $e['title'] ) . '</span></a>';
		$page = $is ? cic_expo_page_url() : '';
		if ( '' !== $page ) {
			echo ' <a class="button" href="' . esc_url( $page ) . '" target="_blank" rel="noopener">Open the Expo page</a>';
		}
		echo '</td></tr>';
	}
	if ( ! $list ) {
		echo '<tr><td colspan="5">No Expos yet. Use New Expo to make the first one.</td></tr>';
	}
	echo '</tbody></table>';
}

/** The rows of the details form, shared by New Expo and one Expo. $e is null for a new Expo. */
function cic_expo_details_rows( ?array $e ) {
	$tz     = cic_ev_tz();
	$start  = $e ? (int) $e['start_ts'] : 0;
	$status = $e ? $e['status'] : 'draft';
	echo '<table class="form-table" role="presentation" id="expo-details" style="max-width:860px"><tbody>';
	echo '<tr><th scope="row"><label for="expo-title">Title</label></th><td><input type="text" id="expo-title" name="title" class="regular-text" maxlength="190" value="' . esc_attr( $e ? $e['title'] : '' ) . '" placeholder="Illinois Design Expo ' . esc_attr( wp_date( 'Y', time() + 180 * DAY_IN_SECONDS, $tz ) ) . '"><p class="description">Leave it empty for “Illinois Design Expo” and the year.</p></td></tr>';
	echo '<tr><th scope="row"><label for="expo-date">Date</label></th><td><input type="date" id="expo-date" name="date" value="' . esc_attr( $start ? wp_date( 'Y-m-d', $start, $tz ) : '' ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="expo-open">Doors open</label></th><td><input type="time" id="expo-open" name="open" value="' . esc_attr( $start ? wp_date( 'H:i', $start, $tz ) : '10:00' ) . '"> <label for="expo-close">and close</label> <input type="time" id="expo-close" name="close" value="' . esc_attr( $e ? wp_date( 'H:i', (int) $e['end_ts'], $tz ) : '16:00' ) . '"> <span class="description">Chicago time</span></td></tr>';
	echo '<tr><th scope="row"><label for="expo-venue">Venue</label></th><td><input type="text" id="expo-venue" name="venue" class="regular-text" maxlength="190" value="' . esc_attr( $e ? $e['venue'] : '' ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="expo-address">Address</label></th><td><input type="text" id="expo-address" name="address" class="regular-text" maxlength="255" value="' . esc_attr( $e ? $e['address'] : '' ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="expo-intro">Intro</label></th><td><textarea id="expo-intro" name="intro" rows="3" class="large-text">' . esc_textarea( $e ? $e['intro'] : '' ) . '</textarea><p class="description">A sentence or two for the Expo page.</p></td></tr>';
	echo '<tr><th scope="row"><label for="expo-status">Status</label></th><td><select id="expo-status" name="status">';
	foreach ( array_diff( CIC_EXPO_STATUSES, [ 'cancelled' ] ) as $s ) { // cancelling is its own button (R2)
		echo '<option value="' . esc_attr( $s ) . '"' . selected( $status, $s, false ) . '>' . esc_html( cic_expo_status_label( $s ) ) . '</option>';
	}
	echo '</select><p class="description">Only a published Expo is shown on the site and takes Table Registrations.</p></td></tr>';
	$default = $start ? cic_expo_reg_close_default( $start, $tz ) : 0;
	echo '<tr><th scope="row"><label for="expo-reg-close">Table registration closes</label></th><td><input type="date" id="expo-reg-close" name="reg_close" value="' . esc_attr( $e ? wp_date( 'Y-m-d', cic_expo_close_ts( $e ), $tz ) : '' ) . '"> <span class="description" id="expo-reg-default">Default: 21 days before' . ( $default ? ' (' . esc_html( wp_date( 'M j', $default, $tz ) ) . ')' : ' the Expo' ) . '</span>';
	echo '<p class="description">Registration closes at 11:59 pm that day. Leave it empty for the default. If you change the date and leave this at the default, it moves with the date.</p></td></tr>';
	$sdef = $start ? cic_expo_signup_close_default( $start, $tz ) : 0;
	echo '<tr><th scope="row"><label for="expo-signup-close">Attendee sign-up closes</label></th><td><input type="date" id="expo-signup-close" name="signup_close" value="' . esc_attr( $e ? wp_date( 'Y-m-d', cic_expo_signup_close_ts( $e ), $tz ) : '' ) . '"> <span class="description" id="expo-signup-default">Default: the day before' . ( $sdef ? ' (' . esc_html( wp_date( 'M j', $sdef, $tz ) ) . ')' : ' the Expo' ) . '</span>';
	echo '<p class="description">Students, faculty and alumni can sign up to attend until 11:59 pm that day. After that, staff can still add them below. Leave it empty for the default; like the table deadline, it moves with the date.</p></td></tr>';
	$pdef = $start ? cic_expo_pitch_close_default( $start, $tz ) : 0;
	echo '<tr><th scope="row"><label for="expo-pitch-close">Pitches close</label></th><td><input type="date" id="expo-pitch-close" name="pitch_close" value="' . esc_attr( $e ? wp_date( 'Y-m-d', cic_expo_pitch_close_ts( $e ), $tz ) : '' ) . '"> <span class="description" id="expo-pitch-default">Default: 30 days before' . ( $pdef ? ' (' . esc_html( wp_date( 'M j', $pdef, $tz ) ) . ')' : ' the Expo' ) . '</span>';
	echo '<p class="description">Organizations with a table, and alumni, can pitch a Workshop or a Talk until 11:59 pm that day. Leave it empty for the default; like the other deadlines, it moves with the date.</p></td></tr>';
	$ef = $e ? (int) ( $e['settings']['early_from'] ?? 0 ) : 0;
	$et = $e ? (int) ( $e['settings']['early_to'] ?? 0 ) : 0;
	echo '<tr><th scope="row"><label for="expo-early-from">Invited organizations only</label></th><td><input type="date" id="expo-early-from" name="early_from" value="' . esc_attr( $ef ? wp_date( 'Y-m-d', $ef, $tz ) : '' ) . '"> <label for="expo-early-to">until</label> <input type="date" id="expo-early-to" name="early_to" value="' . esc_attr( $et ? wp_date( 'Y-m-d', $et, $tz ) : '' ) . '">';
	echo '<p class="description">Optional. From the first date, only organizations sent a Return Invitation can register a table; from the second, everyone can. It must end by the table registration deadline. Leave both empty for no early window.</p></td></tr>';
	echo '</tbody></table>';
}

/** New Expo: the details, and copying the Sponsorship Packages of the latest Expo (ticked). */
function cic_expo_admin_new() {
	$all  = cic_expo_all();
	$last = $all ? end( $all ) : null;
	echo '<p><a href="' . esc_url( cic_expo_admin_url() ) . '">← All Expos</a></p><h2>New Expo</h2>';
	cic_expo_form( 'new_expo', 0, [], '', 'expo-new' );
	cic_expo_details_rows( null );
	if ( $last ) {
		echo '<input type="hidden" name="copy_from" value="' . (int) $last['id'] . '">';
		echo '<p><label><input type="checkbox" name="copy" value="1" checked> Copy Sponsorship Packages from ' . esc_html( $last['title'] ) . '</label></p>';
		echo '<p><label><input type="checkbox" name="copy_schedule" value="1" checked> Copy Spaces and the schedule from ' . esc_html( $last['title'] ) . '</label><br><span class="description">Its Spaces, the career fair and the other entries staff added, at the same times on the new date. Program Items and the portfolio review aren’t copied. Untick it to start with Check-in, Career fair and Lunch.</span></p>';
	}
	echo '<p><button class="button button-primary">Create Expo</button></p></form>';
}

/** One Expo: its details, Sponsorship Packages and Table Registrations. */
function cic_expo_admin_expo( array $e ) {
	cic_expo_schedule_heal( $e['id'] ); // an Expo made before the Expo Schedule gets its default and review entries
	$csv  = wp_nonce_url(
		add_query_arg(
			[
				'action' => 'cic_expo_csv',
				'expo'   => $e['id'],
			],
			admin_url( 'admin-post.php' )
		),
		'cic_expo_csv'
	);
	$page = cic_expo_page_url();
	echo '<p><a href="' . esc_url( cic_expo_admin_url() ) . '">← All Expos</a></p>';
	echo '<h2>' . esc_html( $e['title'] ) . '</h2><p>' . esc_html( wp_date( 'l, F j, Y', $e['start_ts'], cic_ev_tz() ) . ' · ' . cic_expo_hours( $e ) ) . ( '' !== $e['venue'] ? ' · ' . esc_html( $e['venue'] ) : '' ) . ' · ' . esc_html( cic_expo_status_label( $e['status'] ) ) . '</p>';
	$checkin = in_array( $e['status'], [ 'published', 'past' ], true ) ? ' <a class="button" id="expo-checkin-link" href="' . esc_url( cic_expo_checkin_url( $e['id'] ) ) . '">Check-in</a>' : '';
	echo '<p>' . ( '' !== $page ? '<a class="button" href="' . esc_url( $page ) . '" target="_blank" rel="noopener">Open the Expo page</a> ' : '' ) . '<a class="button" id="expo-csv" href="' . esc_url( $csv ) . '">Download CSV</a>' . $checkin . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $checkin is escaped above
	if ( time() >= (int) $e['start_ts'] ) {
		cic_expo_admin_report( $e );
	}
	echo '<h3 style="margin-top:24px">Details</h3>';
	if ( 'cancelled' === $e['status'] ) {
		$at = (int) ( $e['settings']['cancelled_at'] ?? 0 );
		echo '<div class="notice notice-warning inline" id="expo-cancelled"><p>' . esc_html( CIC_EXPO_CANCELLED . ( $at ? ' It was cancelled ' . wp_date( 'M j, Y \a\t g:i a', $at, cic_ev_tz() ) . '.' : '' ) . ' To hold the Expo after all, create a new one.' ) . '</p></div>';
	}
	if ( cic_expo_is_closed( $e ) ) {
		$tz = cic_ev_tz();
		if ( 'cancelled' !== $e['status'] ) {
			echo '<div class="notice notice-info inline" id="expo-over"><p>' . esc_html( CIC_EXPO_OVER ) . ' Payments and table labels can still be changed below.</p>';
			if ( $e['end_ts'] >= time() ) { // marked past before its day ended: staff can undo that
				echo '<p>';
				cic_expo_form( 'unpast', $e['id'], [], 'cic-inline' );
				echo '<button class="button">This Expo isn’t over yet — set it back to published</button></form></p>';
			}
			echo '</div>';
		}
		echo '<table class="form-table" role="presentation" id="expo-details" style="max-width:860px"><tbody>';
		foreach ( [
			'Venue'                      => trim( $e['venue'] . ( '' !== $e['address'] ? ', ' . $e['address'] : '' ), ', ' ),
			'Intro'                      => $e['intro'],
			'Status'                     => cic_expo_status_label( $e['status'] ),
			'Table registration closed'  => wp_date( 'D, M j, Y', cic_expo_close_ts( $e ), $tz ) . ' at 11:59 pm',
			'Attendee sign-up closed'    => wp_date( 'D, M j, Y', cic_expo_signup_close_ts( $e ), $tz ) . ' at 11:59 pm',
			'Pitches closed'             => wp_date( 'D, M j, Y', cic_expo_pitch_close_ts( $e ), $tz ) . ' at 11:59 pm',
			'Invited organizations only' => ! empty( $e['settings']['early_from'] ) ? wp_date( 'D, M j', (int) $e['settings']['early_from'], $tz ) . ' to ' . wp_date( 'D, M j, Y', (int) $e['settings']['early_to'], $tz ) : 'Not set',
		] as $label => $value ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td style="white-space:pre-wrap">' . esc_html( $value ) . '</td></tr>';
		}
		echo '</tbody></table>';
	} else {
		cic_expo_form( 'save_expo', $e['id'], [], '', 'expo-save' );
		cic_expo_details_rows( $e );
		echo '<p><button class="button button-primary">Save details</button></p></form>';
		cic_expo_form( 'cancel_expo', $e['id'], [], '', 'expo-cancel' );
		echo '<p><button class="button button-link-delete" onclick="return confirm(this.dataset.confirm)" data-confirm="' . esc_attr( 'Cancel this Expo? Everyone taking part is emailed and its portfolio review is cancelled. This can’t be undone.' ) . '">Cancel this Expo</button></p>';
		echo '<p class="description" style="max-width:820px">Expo Attendees, the members of registered organizations, Representatives, presenters and Panelists each get one email (organizations are told you’ll be in touch about payment). The portfolio review is cancelled, and its Reviewers and booked students hear from it. The site doesn’t refund anything.</p></form>';
	}
	cic_expo_admin_review( $e );
	cic_expo_admin_program( $e );
	cic_expo_admin_pitches( $e );
	cic_expo_admin_schedule( $e );
	cic_expo_admin_packages( $e );
	cic_expo_admin_regs( $e );
	cic_expo_admin_attendees( $e );
	cic_expo_admin_survey( $e );
	cic_expo_admin_returns( $e );
}

/** The Expo's portfolio Review Event: a link to it on Portfolio reviews, or the button that creates it. */
function cic_expo_admin_review( array $e ) {
	$row = cic_expo_review( $e['id'] );
	echo '<h3 style="margin-top:28px">Portfolio review</h3><div id="expo-review">';
	if ( $row ) {
		$state = cic_rev_is_cancelled( $row ) ? ' (cancelled)' : ( cic_rev_is_listed( $row ) ? '' : ' (' . $row['status'] . ')' );
		echo '<p>Portfolio review: <a href="' . esc_url( cic_rev_admin_url( $row['id'] ) ) . '">' . esc_html( $row['title'] ) . '</a>' . esc_html( $state ) . '</p>';
		echo '<p class="description" style="max-width:820px">Its time is its entry in the Expo Schedule below, which moves with the Expo’s date; it is cancelled with the Expo. Students who book a review there are signed up to attend.</p>';
	} elseif ( 'draft' === $e['status'] ) {
		echo '<p>Publish the Expo to set up its portfolio review.</p>';
	} elseif ( ! cic_expo_is_closed( $e ) ) {
		cic_expo_form( 'review_create', $e['id'], [], '', 'expo-review-create' );
		echo '<p>Portfolio review: not set up — <button class="button">Create the Expo’s portfolio review</button></p></form>';
		echo '<p class="description" style="max-width:820px">A Review Event at the Expo’s hours and venue, listed on Portfolio Reviews. Students who book a review there are signed up to attend.</p>';
	} else {
		echo '<p>Portfolio review: none.</p>';
	}
	echo '</div>';
}

/** The Expo Schedule: clash warnings, the run of show and its CSV, the Spaces and the Schedule Entries. */
function cic_expo_admin_schedule( array $e ) {
	$tz      = cic_ev_tz();
	$over    = cic_expo_is_closed( $e );
	$spaces  = cic_expo_spaces( $e['id'] );
	$entries = cic_expo_entries( $e['id'] );
	$link    = fn( $action ) => wp_nonce_url(
		add_query_arg(
			[
				'action' => $action,
				'expo'   => $e['id'],
			],
			admin_url( 'admin-post.php' )
		),
		$action
	);
	echo '<h3 style="margin-top:28px" id="expo-schedule-h">Expo Schedule</h3><div id="expo-schedule">';
	echo '<p class="description" style="max-width:820px">The day’s Schedule Entries, all on ' . esc_html( wp_date( 'l, F j', $e['start_ts'], $tz ) ) . ' (Chicago time). A Fixed Entry is on the My Expo of everyone it’s for, and they can’t remove it. The career fair’s and the portfolio review’s entries can’t be deleted; moving the portfolio review’s entry moves the review, its Reviewers’ times and its booked sessions (everyone booked gets an updated invite). Moving the Expo to another date moves every entry with it.</p>';
	echo '<p><a class="button" id="expo-runofshow" href="' . esc_url( $link( 'cic_expo_runofshow' ) ) . '" target="_blank" rel="noopener">Run of show</a> <a class="button" id="expo-schedule-csv" href="' . esc_url( $link( 'cic_expo_schedule_csv' ) ) . '">Download schedule CSV</a></p>';
	$clashes = cic_expo_schedule_clashes( $e['id'] );
	if ( $clashes ) {
		echo '<div class="notice notice-warning inline" id="expo-clashes"><p><strong>Check the schedule:</strong></p><ul style="list-style:disc;margin-left:20px">';
		foreach ( $clashes as $c ) {
			echo '<li>' . esc_html( $c['text'] ) . '</li>';
		}
		echo '</ul></div>';
	}

	echo '<h4>Spaces</h4><p class="description" style="max-width:820px">The rooms and halls in use. Capacity is optional. A Space that an entry or a table uses can’t be deleted.</p>';
	echo '<table class="widefat striped" id="expo-spaces" style="max-width:820px"><thead><tr><th>Name</th><th>Capacity</th><th>Order</th><th></th></tr></thead><tbody>';
	foreach ( $spaces as $sp ) {
		cic_expo_space_row_html( $e['id'], $sp, $over );
	}
	if ( ! $spaces ) {
		echo '<tr><td colspan="4">No Spaces yet.' . ( $over ? '' : ' Add one below.' ) . '</td></tr>';
	}
	if ( ! $over ) {
		cic_expo_space_row_html(
			$e['id'],
			[
				'id'       => 0,
				'name'     => '',
				'capacity' => 0,
				'sort'     => count( $spaces ) + 1,
			],
			false
		);
	}
	echo '</tbody></table>';

	echo '<h4>Schedule Entries</h4>';
	echo '<div style="overflow-x:auto"><table class="widefat striped" id="expo-entries"><thead><tr><th>Title</th><th>Kind</th><th>Start</th><th>End</th><th>Space</th><th>For</th><th>Fixed</th><th></th></tr></thead><tbody>';
	foreach ( $entries as $en ) {
		cic_expo_entry_row_html( $e['id'], $en, $spaces, $over );
	}
	if ( ! $entries ) {
		echo '<tr><td colspan="8">No Schedule Entries yet.</td></tr>';
	}
	if ( ! $over ) {
		cic_expo_entry_row_html(
			$e['id'],
			[
				'id'       => 0,
				'kind'     => 'other',
				'title'    => '',
				'start_ts' => 0,
				'end_ts'   => 0,
				'space_id' => 0,
				'audience' => 'everyone',
				'fixed'    => 0,
			],
			$spaces,
			false
		);
	}
	echo '</tbody></table></div></div>';
}

/** One row of the Spaces table; its inputs belong to the form in the last cell. */
function cic_expo_space_row_html( int $expo_id, array $sp, bool $over ) {
	$sid  = (int) $sp['id'];
	$form = 'expo-space-' . ( $sid ? $sid : 'new' );
	$f    = ' form="' . esc_attr( $form ) . '"';
	$who  = $sid ? $sp['name'] : 'the new Space';
	echo '<tr id="' . esc_attr( $form . '-row' ) . '">';
	if ( $over ) {
		echo '<td>' . esc_html( $sp['name'] ) . '</td><td>' . esc_html( $sp['capacity'] ? (string) $sp['capacity'] : '' ) . '</td><td>' . (int) $sp['sort'] . '</td><td></td></tr>';
		return;
	}
	echo '<td><input type="text" name="name"' . $f . ' maxlength="120" value="' . esc_attr( (string) $sp['name'] ) . '" aria-label="' . esc_attr( 'Name of ' . $who ) . '"' . ( $sid ? '' : ' placeholder="New Space"' ) . '></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $f is escaped above
	echo '<td><input type="number" name="capacity"' . $f . ' min="0" step="1" class="small-text" value="' . esc_attr( $sp['capacity'] ? (string) $sp['capacity'] : '' ) . '" placeholder="None" aria-label="' . esc_attr( 'Capacity of ' . $who ) . '"></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td><input type="number" name="sort"' . $f . ' step="1" class="small-text" value="' . esc_attr( (string) $sp['sort'] ) . '" aria-label="' . esc_attr( 'Order of ' . $who ) . '"></td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	cic_expo_form( 'space_save', $expo_id, [ 'id' => $sid ], 'cic-inline', $form );
	echo '<button class="button' . ( $sid ? '' : ' button-primary' ) . '">' . ( $sid ? 'Save' : 'Add Space' ) . '</button></form>';
	if ( $sid ) {
		echo ' ';
		cic_expo_form( 'space_delete', $expo_id, [ 'id' => $sid ], 'cic-inline' );
		echo '<button class="button-link-delete button">Delete<span class="screen-reader-text"> ' . esc_html( $sp['name'] ) . '</span></button></form>';
	}
	echo '</td></tr>';
}

/** One row of the Schedule Entries table; its inputs belong to the form in the last cell. */
function cic_expo_entry_row_html( int $expo_id, array $en, array $spaces, bool $over ) {
	$tz    = cic_ev_tz();
	$eid   = (int) $en['id'];
	$form  = 'expo-entry-' . ( $eid ? $eid : 'new' );
	$f     = ' form="' . esc_attr( $form ) . '"';
	$who   = $eid ? ( '' !== $en['title'] ? $en['title'] : 'the entry' ) : 'the new entry';
	$hm    = fn( $ts ) => $ts ? wp_date( 'H:i', (int) $ts, $tz ) : '';
	$space = (string) ( $spaces[ (int) $en['space_id'] ]['name'] ?? '' );
	$ro    = 'review' === $en['kind'] ? ' disabled' : ''; // the Review Event's entry is always for its Reviewers, fixed
	$ra    = in_array( $en['kind'], [ 'review', 'item' ], true ) ? ' disabled' : ''; // and a Program Item's for everyone
	echo '<tr id="' . esc_attr( $form . '-row' ) . '" data-kind="' . esc_attr( $en['kind'] ) . '"' . ( 'item' === $en['kind'] ? ' data-item="' . (int) $en['item_id'] . '"' : '' ) . '>';
	if ( $over ) {
		echo '<td>' . esc_html( $en['title'] ) . '</td><td>' . esc_html( cic_expo_entry_kind_label( $en['kind'] ) ) . '</td><td>' . esc_html( $en['start_ts'] ? wp_date( 'g:i a', (int) $en['start_ts'], $tz ) : '' ) . '</td><td>' . esc_html( $en['end_ts'] ? wp_date( 'g:i a', (int) $en['end_ts'], $tz ) : '' ) . '</td><td>' . esc_html( $space ) . '</td><td>' . esc_html( cic_expo_audience_label( $en['audience'] ) ) . '</td><td>' . ( $en['fixed'] ? 'Fixed' : '' ) . '</td><td></td></tr>';
		return;
	}
	if ( 'item' === $en['kind'] ) { // titled by its Program Item, changed there
		echo '<td><a href="' . esc_url( cic_expo_item_admin_url( $expo_id, (int) $en['item_id'] ) ) . '">' . esc_html( $en['title'] ) . '</a>' . ( $en['start_ts'] ? '' : '<br><span class="description">Give it a time.</span>' ) . '</td>';
	} else {
		echo '<td><input type="text" name="title"' . $f . ' maxlength="190" value="' . esc_attr( (string) $en['title'] ) . '" aria-label="' . esc_attr( 'Title of ' . $who ) . '"' . ( $eid ? '' : ' placeholder="New entry"' ) . '></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $f is escaped above
	}
	echo '<td>' . esc_html( cic_expo_entry_kind_label( $en['kind'] ) ) . '</td>';
	echo '<td><input type="time" name="start"' . $f . ' value="' . esc_attr( $hm( $en['start_ts'] ) ) . '" aria-label="' . esc_attr( 'Start of ' . $who ) . '"></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td><input type="time" name="end"' . $f . ' value="' . esc_attr( $hm( $en['end_ts'] ) ) . '" aria-label="' . esc_attr( 'End of ' . $who ) . '"></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td><select name="space_id"' . $f . ' aria-label="' . esc_attr( 'Space of ' . $who ) . '"><option value="0">No Space</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	foreach ( $spaces as $sp ) {
		echo '<option value="' . (int) $sp['id'] . '"' . selected( (int) $en['space_id'], $sp['id'], false ) . '>' . esc_html( $sp['name'] ) . '</option>';
	}
	echo '</select></td><td><select name="audience"' . $f . $ra . ' aria-label="' . esc_attr( 'Who ' . $who . ' is for' ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	foreach ( CIC_EXPO_AUDIENCES as $a ) {
		echo '<option value="' . esc_attr( $a ) . '"' . selected( $en['audience'], $a, false ) . '>' . esc_html( cic_expo_audience_label( $a ) ) . '</option>';
	}
	echo '</select></td>';
	echo '<td><input type="checkbox" name="fixed" value="1"' . $f . $ro . checked( ! empty( $en['fixed'] ), true, false ) . ' aria-label="' . esc_attr( $who . ' is a Fixed Entry' ) . '"></td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	cic_expo_form( 'entry_save', $expo_id, [ 'id' => $eid ], 'cic-inline', $form );
	echo '<button class="button' . ( $eid ? '' : ' button-primary' ) . '">' . ( $eid ? 'Save' : 'Add entry' ) . '</button></form>';
	if ( $eid && ! in_array( $en['kind'], [ 'fair', 'review', 'item' ], true ) ) { // a Program Item's entry goes when the item is cancelled
		echo ' ';
		cic_expo_form( 'entry_delete', $expo_id, [ 'id' => $eid ], 'cic-inline' );
		echo '<button class="button-link-delete button">Delete<span class="screen-reader-text"> ' . esc_html( $who ) . '</span></button></form>';
	}
	echo '</td></tr>';
}

/* ---------- The Program ---------- */

/** One Program Item on the Expo's screen (0: the Program section), at the Program section. */
function cic_expo_item_admin_url( int $expo_id, int $item_id = 0 ): string {
	return cic_expo_admin_url( $expo_id, $item_id ? [ 'item' => $item_id ] : [] ) . '#expo-program-h';
}

/** A Program Item of this Expo, or null. */
function cic_expo_item_of( int $expo_id, int $item_id ): ?array {
	$it = $item_id ? cic_expo_item( $item_id ) : null;
	return $it && $it['expo_id'] === $expo_id ? $it : null;
}

/** Add or change a Program Item. Returns [ ok, message, item id ]. */
function cic_expo_do_item( int $expo_id, int $item_id, array $in ): array {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return [ false, 'That Expo wasn’t found.', 0 ];
	}
	if ( cic_expo_is_closed( $e ) ) {
		return [ false, cic_expo_closed_text( $e ), 0 ];
	}
	if ( $item_id && ! cic_expo_item_of( $expo_id, $item_id ) ) {
		return [ false, 'That Program Item wasn’t found.', 0 ];
	}
	$was = $item_id ? cic_expo_item( $item_id ) : null;
	$res = cic_expo_item_save(
		$expo_id,
		[
			'format'   => (string) ( $in['format'] ?? '' ),
			'title'    => (string) ( $in['title'] ?? '' ),
			'descr'    => (string) ( $in['descr'] ?? '' ),
			'audience' => (string) ( $in['audience'] ?? '' ),
			'capacity' => (string) ( $in['capacity'] ?? '' ),
			'image_id' => absint( $in['image_id'] ?? 0 ),
			'status'   => (string) ( $in['status'] ?? 'draft' ),
		],
		$item_id
	);
	if ( is_wp_error( $res ) ) {
		return [ false, cic_expo_error_text( $res ), 0 ];
	}
	$it  = cic_expo_item( (int) $res );
	$msg = ( $item_id ? 'Saved ' : 'Added ' ) . $it['title'] . '.';
	if ( 'published' === $it['status'] && ( ! $was || 'published' !== $was['status'] ) ) {
		$en   = cic_expo_item_entry( $it['id'] );
		$msg .= $en && ! $en['start_ts'] ? ' It’s in the Program; give it a time and a Space in the Expo Schedule.' : ' It’s in the Program.';
	} elseif ( 'draft' === $it['status'] ) {
		$msg .= ' It’s a draft, so it isn’t on the site until you publish it.';
	}
	$over = cic_expo_capacity_note( $it['capacity'], cic_expo_places_taken( $it['id'] ) );
	$msg .= '' !== $over ? ' ' . $over : '';
	return [ true, $msg, $it['id'] ];
}

/** Cancel a Program Item. Returns [ ok, message ]. */
function cic_expo_do_item_cancel( int $expo_id, int $item_id ): array {
	$it = cic_expo_item_of( $expo_id, $item_id );
	if ( ! $it ) {
		return [ false, 'That Program Item wasn’t found.' ];
	}
	$closed = cic_expo_closed_why( $expo_id );
	if ( '' !== $closed ) {
		return [ false, $closed ];
	}
	cic_expo_item_cancel( $item_id );
	if ( 'cancelled' !== cic_expo_item( $item_id )['status'] ) {
		return [ false, 'Someone else is changing this Expo right now. Please try again in a moment.' ];
	}
	return [ true, 'Cancelled ' . $it['title'] . '. It’s gone from the Program and the Expo Schedule' . ( 'published' === $it['status'] ? ', and its people and everyone who chose it are being emailed.' : '.' ) ];
}

/** Add a presenter to a Workshop or Talk, or invite a Panelist to a Panel. Returns [ ok, message ]. */
function cic_expo_do_person_add( int $expo_id, int $item_id, array $in ): array {
	$it = cic_expo_item_of( $expo_id, $item_id );
	if ( ! $it ) {
		return [ false, 'That Program Item wasn’t found.' ];
	}
	$closed = cic_expo_closed_why( $expo_id );
	if ( '' !== $closed ) {
		return [ false, $closed ];
	}
	$panel = 'panel' === $it['format'];
	if ( $panel ) { // a Panelist comes from the Panel pool, never a typed address
		$key  = (string) ( $in['key'] ?? '' );
		$pick = current( array_filter( cic_expo_panel_pool( $expo_id, $item_id ), fn( $x ) => $x['key'] === $key ) );
		if ( ! $pick ) {
			return [ false, 'Choose someone from the list.' ];
		}
		$in = [
			'user_id' => $pick['user_id'],
			'email'   => $pick['email'],
			'name'    => $pick['name'],
			'pool'    => $pick['pool'],
		];
	}
	$res = cic_expo_person_add(
		$item_id,
		[
			'role'    => $panel ? 'panelist' : 'presenter',
			'user_id' => absint( $in['user_id'] ?? 0 ),
			'email'   => (string) ( $in['email'] ?? '' ),
			'name'    => (string) ( $in['name'] ?? '' ),
			'pool'    => (string) ( $in['pool'] ?? '' ),
		]
	);
	if ( is_wp_error( $res ) ) {
		return [ false, cic_expo_error_text( $res ) ];
	}
	$p = cic_expo_person_get( (int) $res );
	if ( ! $panel ) {
		return [ true, 'Added ' . $p['name'] . ' as a presenter.' ];
	}
	return [ true, 'Invited ' . $p['name'] . ' to be a Panelist. They’re shown once they accept.' . ( '' === cic_expo_page_url() ? ' No invitation was emailed: the Expo page isn’t published. Use Send again once it is.' : '' ) ];
}

/** Send a Panelist's invitation again, with new links (the old ones stop working). Returns [ ok, message ]. */
function cic_expo_do_person_resend( int $expo_id, int $item_id, int $person_id ): array {
	$p = cic_expo_person_get( $person_id );
	if ( ! cic_expo_item_of( $expo_id, $item_id ) || ! $p || $p['item_id'] !== $item_id ) {
		return [ false, 'That Panelist wasn’t found.' ];
	}
	$closed = cic_expo_closed_why( $expo_id );
	if ( '' !== $closed ) {
		return [ false, $closed ];
	}
	if ( '' === cic_expo_page_url() ) {
		return [ false, 'Nothing was sent: publish the Expo page first, so the invitation has somewhere to link to.' ];
	}
	if ( ! cic_expo_invite_resend( $person_id ) ) {
		return [ false, 'The invitation couldn’t be sent again. Only an invitation that’s waiting or declined can be.' ];
	}
	return [ true, 'Sent the invitation to ' . $p['name'] . ' again. The links in earlier emails no longer work.' ];
}

/** Take a person off a Program Item. Returns [ ok, message ]. */
function cic_expo_do_person_remove( int $expo_id, int $item_id, int $person_id ): array {
	$p = cic_expo_person_get( $person_id );
	if ( ! cic_expo_item_of( $expo_id, $item_id ) || ! $p || $p['item_id'] !== $item_id ) {
		return [ false, 'That person wasn’t found.' ];
	}
	$closed = cic_expo_closed_why( $expo_id );
	if ( '' !== $closed ) {
		return [ false, $closed ];
	}
	if ( ! cic_expo_person_remove( $person_id ) ) {
		return [ false, 'Someone else is changing this Expo right now. Please try again in a moment.' ];
	}
	return [ true, 'Removed ' . $p['name'] . '.' ];
}

/** Make a Panelist the Panel's moderator (0: no moderator). Returns [ ok, message ]. */
function cic_expo_do_person_moderator( int $expo_id, int $item_id, int $person_id ): array {
	$p = $person_id ? cic_expo_person_get( $person_id ) : null;
	if ( ! cic_expo_item_of( $expo_id, $item_id ) || ( $person_id && ( ! $p || $p['item_id'] !== $item_id ) ) ) {
		return [ false, 'That Panelist wasn’t found.' ];
	}
	$closed = cic_expo_closed_why( $expo_id );
	if ( '' !== $closed ) {
		return [ false, $closed ];
	}
	if ( ! cic_expo_person_set_moderator( $item_id, $person_id ) ) {
		return [ false, 'Only a Panel’s Panelists can moderate it.' ];
	}
	return [ true, $p ? $p['name'] . ' is the moderator.' : 'The Panel has no moderator now.' ];
}

/** The interest in an item (a cic_expo_interest() row) as staff read it: "n chose · m places of c · k waiting" for a Workshop with places, else "n chose". */
function cic_expo_interest_text( array $it, array $counts ): string {
	$n = (int) ( $counts['chosen'] ?? 0 );
	$m = (int) ( $counts['places'] ?? 0 );
	$k = (int) ( $counts['waiting'] ?? 0 );
	return $n . ' chose' . ( 'workshop' === $it['format'] && $it['capacity'] > 0 ? ' · ' . $m . ( 1 === $m ? ' place' : ' places' ) . ' of ' . $it['capacity'] . ' · ' . $k . ' waiting' : '' );
}

/** The Program: its items with their people, time and interest, then one item's form and people, or a form to add one. */
function cic_expo_admin_program( array $e ) {
	$tz       = cic_ev_tz();
	$over     = cic_expo_is_closed( $e );
	$items    = cic_expo_items( $e['id'] );
	$interest = cic_expo_interest( $e['id'] );
	$spaces   = cic_expo_spaces( $e['id'] );
	$open     = cic_expo_item_of( $e['id'], absint( $_GET['item'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which item to show
	echo '<h3 style="margin-top:28px" id="expo-program-h">Program</h3><div id="expo-program">';
	echo '<p class="description" style="max-width:820px">The Expo’s Workshops, Talks and Panels. A published Program Item is on the site (its title, format, description, presenters and image) and gets a Schedule Entry: set its time and Space in the Expo Schedule below. Only people taking part see times and Spaces. A Workshop with a capacity holds Workshop Places; leave it empty for an open Workshop.</p>';
	echo '<div style="overflow-x:auto"><table class="widefat striped" id="expo-items"><thead><tr><th>Format</th><th>Title</th><th>Status</th><th>People</th><th>Time</th><th>Interest</th><th></th></tr></thead><tbody>';
	foreach ( $items as $it ) {
		$people = cic_expo_item_people( $it['id'] );
		$shown  = array_filter( $people, 'cic_expo_person_shown' );
		$wait   = count( array_filter( $people, fn( $p ) => 'invited' === $p['status'] ) );
		$en     = 'cancelled' === $it['status'] ? null : cic_expo_item_entry( $it['id'] );
		$when   = $en ? ( $en['start_ts'] ? wp_date( 'g:i', $en['start_ts'], $tz ) . '–' . wp_date( 'g:i a', $en['end_ts'], $tz ) . ( isset( $spaces[ $en['space_id'] ] ) ? ' · ' . $spaces[ $en['space_id'] ]['name'] : '' ) : 'No time yet' ) : '—';
		echo '<tr data-item="' . (int) $it['id'] . '"><td>' . esc_html( cic_expo_format_label( $it['format'] ) ) . '</td><td><strong>' . esc_html( $it['title'] ) . '</strong></td><td>' . esc_html( cic_expo_item_status_label( $it['status'] ) ) . '</td>';
		echo '<td>' . esc_html( implode( ', ', array_column( $shown, 'name' ) ) ) . ( $wait ? ' <span class="description">(' . (int) $wait . ' invited)</span>' : '' ) . '</td>';
		echo '<td class="expo-item-when">' . esc_html( $when ) . '</td><td class="expo-item-interest">' . esc_html( cic_expo_interest_text( $it, $interest[ $it['id'] ] ?? [] ) ) . '</td>';
		echo '<td><a class="button" href="' . esc_url( cic_expo_item_admin_url( $e['id'], $it['id'] ) ) . '">' . ( $over || 'cancelled' === $it['status'] ? 'View' : 'Edit' ) . '<span class="screen-reader-text"> ' . esc_html( $it['title'] ) . '</span></a></td></tr>';
	}
	if ( ! $items ) {
		echo '<tr><td colspan="7">No Program Items yet.</td></tr>';
	}
	echo '</tbody></table></div>';
	if ( $open ) {
		cic_expo_admin_item( $e, $open );
	} elseif ( ! $over ) {
		echo '<h4>Add a Program Item</h4>';
		cic_expo_form( 'item_save', $e['id'], [ 'id' => 0 ], '', 'expo-item-new' );
		cic_expo_item_rows(
			[
				'format'   => 'workshop',
				'title'    => '',
				'descr'    => '',
				'audience' => '',
				'capacity' => 0,
				'image_id' => 0,
				'status'   => 'draft',
			]
		);
		echo '<p><button class="button button-primary">Add Program Item</button></p></form>';
	}
	echo '</div>';
}

/** Approve, decline or ask for changes to a Program Pitch. Returns [ ok, message ]. */
function cic_expo_do_pitch( int $expo_id, int $pid, string $action, string $note ): array {
	$e = cic_expo_get( $expo_id );
	$p = cic_expo_pitch_get( $pid );
	if ( ! $e || ! $p || $p['expo_id'] !== $expo_id ) {
		return [ false, 'That pitch wasn’t found.' ];
	}
	if ( cic_expo_is_closed( $e ) ) {
		return [ false, cic_expo_closed_text( $e ) ];
	}
	$msgs = [
		'approve' => 'Approved %s. It’s a draft Program Item now: publish it and give it a time in the Expo Schedule. The pitcher was emailed.',
		'decline' => 'Declined %s. The pitcher was emailed.',
		'changes' => 'Asked for changes to %s. The pitcher was emailed.',
	];
	if ( ! isset( $msgs[ $action ] ) ) {
		return [ false, 'Nothing was done.' ];
	}
	$res = cic_expo_pitch_act( $pid, $action, true, $note );
	return is_wp_error( $res ) ? [ false, cic_expo_error_text( $res ) ] : [ true, sprintf( $msgs[ $action ], $res['title'] ) ];
}

/** Program Pitches: each with its details, status, who pitched and what staff can do. */
function cic_expo_admin_pitches( array $e ) {
	$tz     = cic_ev_tz();
	$over   = cic_expo_is_closed( $e );
	$pitchs = cic_expo_pitches( $e['id'] );
	echo '<h3 style="margin-top:28px" id="expo-pitches-h">Program Pitches</h3><div id="expo-pitches">';
	echo '<p class="description" style="max-width:820px">Workshops and Talks pitched by organizations with a table, and by alumni. Approving a pitch makes a draft Program Item with its presenters; publish it and give it a time and a Space. Asking for changes lets the pitcher send it again. Pitches close ' . esc_html( wp_date( 'D, M j', cic_expo_pitch_close_ts( $e ), $tz ) ) . ' at 11:59 pm.</p>';
	echo '<div style="overflow-x:auto"><table class="widefat striped" id="expo-pitch-list"><thead><tr><th>Pitch</th><th>Pitched by</th><th>Length</th><th>Status</th><th></th></tr></thead><tbody>';
	foreach ( $pitchs as $p ) {
		$u    = get_userdata( $p['user_id'] );
		$org  = $p['org_id'] ? cic_expo_org_name( $p['org_id'] ) : '';
		$item = $p['item_id'] ? cic_expo_item( $p['item_id'] ) : null;
		echo '<tr id="expo-pitch-' . (int) $p['id'] . '" data-pitch="' . (int) $p['id'] . '"><td style="max-width:380px"><strong>' . esc_html( $p['title'] ) . '</strong><br><span class="description">' . esc_html( cic_expo_format_label( $p['format'] ) ) . ( '' !== $p['audience'] ? ' · for ' . esc_html( $p['audience'] ) : '' ) . '</span><p style="white-space:pre-wrap;margin:6px 0">' . esc_html( $p['descr'] ) . '</p>';
		if ( $p['copresenters'] ) {
			echo '<span class="description">Co-presenters: ' . esc_html( implode( ', ', array_map( fn( $c ) => $c['name'] . ' <' . $c['email'] . '>', $p['copresenters'] ) ) ) . '</span><br>';
		}
		if ( '' !== $p['needs'] ) {
			echo '<span class="description">Needs: ' . esc_html( $p['needs'] ) . '</span>';
		}
		echo '</td><td>' . esc_html( $u ? $u->display_name : 'Someone' ) . ( '' !== $org ? '<br><span class="description">' . esc_html( $org ) . '</span>' : '' ) . '<br><span class="description">' . esc_html( wp_date( 'M j, Y g:i a', (int) strtotime( $p['created'] . ' UTC' ), $tz ) ) . '</span></td>';
		echo '<td>' . (int) $p['length'] . ' min</td><td class="expo-pitch-status">' . esc_html( cic_expo_pitch_status_label( $p['status'] ) ) . ( CIC_EXPO_PITCH_WITHDRAWN === $p['note'] ? ( 'declined' === $p['status'] ? '<br><span class="description">Withdrawn by the pitcher</span>' : '' ) : ( '' !== trim( $p['note'] ) ? '<br><span class="description">Note: ' . esc_html( $p['note'] ) . '</span>' : '' ) ) . '</td><td>';
		if ( $item ) {
			echo '<a class="button" href="' . esc_url( cic_expo_item_admin_url( $e['id'], $item['id'] ) ) . '">Open the Program Item<span class="screen-reader-text"> ' . esc_html( $item['title'] ) . '</span></a>';
		}
		$acts = $over ? [] : [
			[ 'approve', 'Approve', true, false ],
			[ 'changes', 'Ask for changes', false, true ],
			[ 'decline', 'Decline', false, true ],
		];
		foreach ( $acts as [ $act, $label, $primary, $note ] ) {
			if ( null === cic_expo_pitch_next( $p['status'], $act, true ) ) {
				continue;
			}
			cic_expo_form(
				'pitch_act',
				$e['id'],
				[
					'id'  => $p['id'],
					'act' => $act,
				],
				'cic-expo-act'
			);
			if ( $note ) {
				echo '<label class="screen-reader-text" for="expo-pnote-' . esc_attr( $act . '-' . $p['id'] ) . '">Note to the pitcher (optional)</label><textarea id="expo-pnote-' . esc_attr( $act . '-' . $p['id'] ) . '" name="note" rows="2" cols="24" placeholder="Note to them (optional)"></textarea><br>';
			}
			echo '<button class="button' . ( $primary ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '<span class="screen-reader-text"> ' . esc_html( $p['title'] ) . '</span></button></form>';
		}
		echo '</td></tr>';
	}
	if ( ! $pitchs ) {
		echo '<tr><td colspan="5">No pitches yet.</td></tr>';
	}
	echo '</tbody></table></div></div>';
}

/** The rows of a Program Item's form. */
function cic_expo_item_rows( array $it ) {
	$img = $it['image_id'] ? (string) wp_get_attachment_image_url( $it['image_id'], 'medium' ) : '';
	echo '<table class="form-table" role="presentation" id="expo-item" style="max-width:860px"><tbody>';
	echo '<tr><th scope="row"><label for="expo-item-format">Program Format</label></th><td><select id="expo-item-format" name="format">';
	foreach ( CIC_EXPO_FORMATS as $f ) {
		echo '<option value="' . esc_attr( $f ) . '"' . selected( $it['format'], $f, false ) . '>' . esc_html( cic_expo_format_label( $f ) ) . '</option>';
	}
	echo '</select></td></tr>';
	echo '<tr><th scope="row"><label for="expo-item-title">Title</label></th><td><input type="text" id="expo-item-title" name="title" class="regular-text" maxlength="190" value="' . esc_attr( $it['title'] ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="expo-item-descr">Description</label></th><td><textarea id="expo-item-descr" name="descr" rows="4" class="large-text">' . esc_textarea( $it['descr'] ) . '</textarea></td></tr>';
	echo '<tr><th scope="row"><label for="expo-item-audience">Who it’s for</label></th><td><input type="text" id="expo-item-audience" name="audience" class="regular-text" maxlength="190" value="' . esc_attr( $it['audience'] ) . '"><p class="description">In a few words, such as “Graphic Design students”. Optional.</p></td></tr>';
	echo '<tr><th scope="row"><label for="expo-item-capacity">Capacity</label></th><td><input type="number" id="expo-item-capacity" name="capacity" min="0" step="1" class="small-text" value="' . esc_attr( $it['capacity'] ? (string) $it['capacity'] : '' ) . '" placeholder="Open"><p class="description">Workshops only: how many Workshop Places it holds. Leave it empty for an open Workshop.</p></td></tr>';
	echo '<tr><th scope="row"><label for="expo-item-image">Image</label></th><td><div data-cic-photo><img src="' . esc_url( $img ) . '" alt="" style="max-width:240px;height:auto;display:block;margin-bottom:6px"' . ( '' === $img ? ' hidden' : '' ) . '>';
	echo '<input type="number" id="expo-item-image" name="image_id" min="0" step="1" class="small-text" value="' . esc_attr( $it['image_id'] ? (string) $it['image_id'] : '' ) . '"> <button type="button" class="button" data-cic-pick>Choose image</button> <button type="button" class="button-link" data-cic-clear' . ( '' === $img ? ' hidden' : '' ) . '>Remove</button>';
	echo '<p class="description">From the Media Library (its ID). Optional.</p></div></td></tr>';
	echo '<tr><th scope="row"><label for="expo-item-status">Status</label></th><td><select id="expo-item-status" name="status">';
	foreach ( [ 'draft', 'published' ] as $s ) {
		echo '<option value="' . esc_attr( $s ) . '"' . selected( $it['status'], $s, false ) . '>' . esc_html( cic_expo_item_status_label( $s ) ) . '</option>';
	}
	echo '</select></td></tr></tbody></table>';
}

/** One Program Item: its form (or its details when it can't change), Cancel, and its people. */
function cic_expo_admin_item( array $e, array $it ) {
	$fixed = cic_expo_is_closed( $e ) || 'cancelled' === $it['status'];
	$panel = 'panel' === $it['format'];
	echo '<div id="expo-item-box" style="border-left:4px solid #2271b1;padding-left:16px;margin-top:16px">';
	echo '<h4>' . esc_html( cic_expo_format_label( $it['format'] ) . ': ' . $it['title'] ) . ' <a href="' . esc_url( cic_expo_item_admin_url( $e['id'] ) ) . '" style="font-weight:normal">Close</a></h4>';
	if ( $fixed ) {
		echo '<p>' . esc_html( cic_expo_item_status_label( $it['status'] ) . ( '' !== $it['audience'] ? ' · For ' . $it['audience'] : '' ) . ( $it['capacity'] ? ' · ' . $it['capacity'] . ' places' : '' ) ) . '</p><p style="white-space:pre-wrap;max-width:820px">' . esc_html( $it['descr'] ) . '</p>';
	} else {
		cic_expo_form( 'item_save', $e['id'], [ 'id' => $it['id'] ], '', 'expo-item-save' );
		cic_expo_item_rows( $it );
		echo '<p><button class="button button-primary">Save Program Item</button></p></form>';
		cic_expo_form( 'item_cancel', $e['id'], [ 'id' => $it['id'] ], '', 'expo-item-cancel' );
		echo '<p><button class="button button-link-delete" onclick="return confirm(\'Cancel this Program Item? Its people and everyone who chose it are emailed, and its Workshop Places are released.\')">Cancel this Program Item</button></p></form>';
	}
	$people = cic_expo_item_people( $it['id'] );
	echo '<h4>' . ( $panel ? 'Panelists' : 'Presenters' ) . '</h4>';
	echo '<table class="widefat striped" id="expo-people" style="max-width:960px"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>';
	foreach ( $people as $p ) {
		echo '<tr data-person="' . (int) $p['id'] . '"><td>' . esc_html( $p['name'] ) . '</td><td>' . esc_html( $p['email'] ) . '</td><td>' . esc_html( cic_expo_person_role_label( $p['role'] ) ) . '</td><td>' . esc_html( ucfirst( $p['status'] ) ) . ( $panel && 'invited' === $p['status'] && $p['invited'] ? '<br><span class="description">Sent ' . esc_html( wp_date( 'M j', (int) strtotime( $p['invited'] . ' UTC' ), cic_ev_tz() ) ) . ( $p['reminded'] ? ', reminded' : '' ) . '</span>' : '' ) . '</td><td>';
		if ( ! $fixed ) {
			if ( $panel ) {
				cic_expo_form(
					'person_moderator',
					$e['id'],
					[
						'id'     => $it['id'],
						'person' => 'moderator' === $p['role'] ? 0 : $p['id'],
					],
					'cic-inline'
				);
				echo '<button class="button">' . ( 'moderator' === $p['role'] ? 'Not the moderator' : 'Make moderator' ) . '<span class="screen-reader-text"> ' . esc_html( $p['name'] ) . '</span></button></form> ';
				if ( in_array( $p['status'], [ 'invited', 'declined' ], true ) ) {
					cic_expo_form(
						'person_resend',
						$e['id'],
						[
							'id'     => $it['id'],
							'person' => $p['id'],
						],
						'cic-inline'
					);
					echo '<button class="button">Send again<span class="screen-reader-text"> ' . esc_html( $p['name'] ) . '</span></button></form> ';
				}
			}
			cic_expo_form(
				'person_remove',
				$e['id'],
				[
					'id'     => $it['id'],
					'person' => $p['id'],
				],
				'cic-inline'
			);
			echo '<button class="button button-link-delete">Remove<span class="screen-reader-text"> ' . esc_html( $p['name'] ) . '</span></button></form>';
		}
		echo '</td></tr>';
	}
	if ( ! $people ) {
		echo '<tr><td colspan="5">' . ( $panel ? 'No Panelists yet.' : 'No presenters yet.' ) . '</td></tr>';
	}
	echo '</tbody></table>';
	if ( $fixed ) {
		echo '</div>';
		return;
	}
	if ( $panel ) {
		cic_expo_admin_panel_invite( $e, $it );
		echo '</div>';
		return;
	}
	cic_expo_form( 'person_add', $e['id'], [ 'id' => $it['id'] ], '', 'expo-person-add' );
	echo '<p style="margin-top:12px"><label for="expo-person-email">Email</label> <input type="email" id="expo-person-email" name="email" class="regular-text" maxlength="190"> <label for="expo-person-name">Name</label> <input type="text" id="expo-person-name" name="name" maxlength="190">';
	echo ' <button class="button button-primary">Add presenter</button></p>';
	echo '<p class="description">An email with an account (a partner, alum or faculty member) is linked to it, and the name comes from the account; for someone without one, give their name.</p></form></div>';
}

/** Invite a Panelist: a choice from the Panel pool, grouped by where they come from. */
function cic_expo_admin_panel_invite( array $e, array $it ) {
	$pool = cic_expo_panel_pool( $e['id'], $it['id'] );
	echo '<h4>Invite a Panelist</h4>';
	if ( ! $pool ) {
		echo '<p class="description" id="expo-panel-none">No one to invite yet. Panelists come from the Representatives of confirmed Exhibitors and the alumni and faculty Expo Attendees.</p>';
		return;
	}
	cic_expo_form( 'person_add', $e['id'], [ 'id' => $it['id'] ], '', 'expo-person-add' );
	echo '<p><label for="expo-panel-pick">Who</label> <select id="expo-panel-pick" name="key"><option value="">Choose someone</option>';
	foreach ( [ 'rep', 'alumni', 'faculty' ] as $g ) {
		$in = array_filter( $pool, fn( $x ) => $x['pool'] === $g );
		if ( ! $in ) {
			continue;
		}
		echo '<optgroup label="' . esc_attr( cic_expo_pool_label( $g ) ) . '">';
		foreach ( $in as $x ) {
			echo '<option value="' . esc_attr( $x['key'] ) . '">' . esc_html( $x['name'] . ( 'rep' === $g ? ' (' . $x['org'] . ')' : '' ) . ' · ' . $x['email'] ) . '</option>';
		}
		echo '</optgroup>';
	}
	echo '</select> <button class="button button-primary">Invite Panelist</button></p>';
	echo '<p class="description">From the Representatives of confirmed Exhibitors and the alumni and faculty Expo Attendees. They get an email with links to accept or decline, a reminder after 5 days if they haven’t answered, and are shown on the Panel once they accept.</p></form>';
}

/** The Sponsorship Packages table: each row its own form, then a row to add one. */
function cic_expo_admin_packages( array $e ) {
	$taken = cic_expo_taken( $e['id'] );
	$pkgs  = cic_expo_packages( $e['id'] );
	if ( cic_expo_is_closed( $e ) ) {
		echo '<h3 style="margin-top:28px">Sponsorship Packages</h3><table class="widefat striped" id="expo-packages" style="max-width:1100px"><thead><tr><th>Name</th><th>Price</th><th>Benefits</th><th>Tables</th><th>Active</th><th>Sold</th></tr></thead><tbody>';
		foreach ( $pkgs as $p ) {
			$n = (int) ( $taken[ $p['id'] ] ?? 0 );
			echo '<tr><td><strong>' . esc_html( $p['name'] ) . '</strong></td><td>' . esc_html( $p['price'] > 0 ? '$' . number_format( $p['price'] ) : 'No charge' ) . '</td><td style="white-space:pre-wrap">' . esc_html( (string) $p['benefits'] ) . '</td><td>' . (int) $p['tables'] . '</td><td>' . ( $p['active'] ? 'Yes' : 'No' ) . '</td><td>' . esc_html( $p['qty'] > 0 ? 'Sold ' . $n . ' of ' . $p['qty'] : 'Sold ' . $n . ' (no limit)' ) . '</td></tr>';
		}
		if ( ! $pkgs ) {
			echo '<tr><td colspan="6">This Expo had no Sponsorship Packages.</td></tr>';
		}
		echo '</tbody></table>';
		return;
	}
	echo '<h3 style="margin-top:28px">Sponsorship Packages</h3><p class="description" style="max-width:820px">What partners choose from when they register a table. Benefits go one on each line. Leave Limit empty when any number can be sold. A package someone has registered with can’t be deleted; untick Active to stop offering it.</p>';
	echo '<div style="overflow-x:auto"><table class="widefat striped" id="expo-packages"><thead><tr><th>Name</th><th>Price ($)</th><th>Benefits</th><th>Tables</th><th>Limit</th><th>Order</th><th>Active</th><th>Sold</th><th></th></tr></thead><tbody>';
	foreach ( $pkgs as $p ) {
		$n = (int) ( $taken[ $p['id'] ] ?? 0 );
		cic_expo_package_row( $e['id'], $p, $p['qty'] > 0 ? 'Sold ' . $n . ' of ' . $p['qty'] : 'Sold ' . $n . ' (no limit)' );
	}
	if ( ! $pkgs ) {
		echo '<tr><td colspan="9">No Sponsorship Packages yet. Add one below.</td></tr>';
	}
	cic_expo_package_row(
		$e['id'],
		[
			'id'       => 0,
			'name'     => '',
			'price'    => '',
			'benefits' => '',
			'tables'   => 1,
			'qty'      => 0,
			'sort'     => count( $pkgs ) + 1,
			'active'   => 1,
		],
		''
	);
	echo '</tbody></table></div>';
}

/** One row of the packages table. Its inputs belong to the form in the last cell (the form attribute). */
function cic_expo_package_row( int $expo_id, array $p, string $sold ) {
	$pid  = (int) $p['id'];
	$form = 'expo-pkg-' . ( $pid ? $pid : 'new' );
	$f    = ' form="' . esc_attr( $form ) . '"';
	$who  = $pid ? $p['name'] : 'the new package';
	echo '<tr id="' . esc_attr( $form . '-row' ) . '">';
	echo '<td><input type="text" name="name"' . $f . ' maxlength="120" value="' . esc_attr( (string) $p['name'] ) . '" aria-label="' . esc_attr( 'Name of ' . $who ) . '"' . ( $pid ? '' : ' placeholder="New package"' ) . '></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $f is escaped above
	echo '<td><input type="number" name="price"' . $f . ' min="0" step="1" class="small-text" value="' . esc_attr( (string) $p['price'] ) . '" aria-label="' . esc_attr( 'Price of ' . $who ) . '"></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td><textarea name="benefits"' . $f . ' rows="3" cols="28" aria-label="' . esc_attr( 'Benefits of ' . $who . ', one on each line' ) . '">' . esc_textarea( (string) $p['benefits'] ) . '</textarea></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td><input type="number" name="tables"' . $f . ' min="1" step="1" class="small-text" value="' . esc_attr( (string) $p['tables'] ) . '" aria-label="' . esc_attr( 'Tables in ' . $who ) . '"></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td><input type="number" name="qty"' . $f . ' min="0" step="1" class="small-text" value="' . esc_attr( $p['qty'] ? (string) $p['qty'] : '' ) . '" placeholder="No limit" aria-label="' . esc_attr( 'How many of ' . $who . ' can be sold' ) . '"></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td><input type="number" name="sort"' . $f . ' step="1" class="small-text" value="' . esc_attr( (string) $p['sort'] ) . '" aria-label="' . esc_attr( 'Order of ' . $who ) . '"></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td><input type="checkbox" name="active" value="1"' . $f . checked( ! empty( $p['active'] ), true, false ) . ' aria-label="' . esc_attr( $who . ' is offered' ) . '"></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<td>' . esc_html( $sold ) . '</td><td>';
	cic_expo_form( 'save_package', $expo_id, [ 'id' => $pid ], 'cic-inline', $form );
	echo '<button class="button' . ( $pid ? '' : ' button-primary' ) . '">' . ( $pid ? 'Save' : 'Add package' ) . '</button></form>';
	if ( $pid ) {
		echo ' ';
		cic_expo_form( 'delete_package', $expo_id, [ 'id' => $pid ], 'cic-inline' );
		echo '<button class="button-link-delete button">Delete<span class="screen-reader-text"> ' . esc_html( $p['name'] ) . '</span></button></form>';
	}
	echo '</td></tr>';
}

/** The Table Registrations table, filtered by status, with each one's actions, payment, table and Representatives. */
function cic_expo_admin_regs( array $e ) {
	$view   = cic_expo_get_view();
	$counts = cic_expo_reg_counts( $e['id'] );
	$regs   = cic_expo_regs_of( $e['id'], $view );
	$spaces = cic_expo_spaces( $e['id'] );
	echo '<h3 style="margin-top:28px">Table Registrations</h3><p class="description" style="max-width:820px">Confirm or decline each registration. The organization’s members are emailed when you confirm, decline, answer a request to withdraw, or mark it invoiced or paid. Only confirmed organizations are listed on the Expo page as Exhibitors.</p>';
	echo '<ul class="subsubsub" id="expo-filter">';
	$links = [ '' => 'All (' . array_sum( $counts ) . ')' ];
	foreach ( CIC_EXPO_REG_STATUSES as $s ) {
		$links[ $s ] = cic_expo_reg_status_label( $s ) . ' (' . (int) ( $counts[ $s ] ?? 0 ) . ')';
	}
	$bits = [];
	foreach ( $links as $s => $label ) {
		$bits[] = '<li><a href="' . esc_url( cic_expo_admin_url( $e['id'], '' !== $s ? [ 'status' => $s ] : [] ) ) . '"' . ( $view === $s ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
	}
	echo implode( ' | ', $bits ) . '</ul><br class="clear">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each link is escaped above
	echo '<div style="overflow-x:auto"><table class="widefat striped" id="expo-regs"><thead><tr><th>Organization</th><th>Package</th><th>Status</th><th>Payment</th><th>Table</th><th>Looking for</th><th>Disciplines</th><th>Website</th><th>Representatives</th><th>Registered</th><th></th></tr></thead><tbody>';
	$entries = null;
	foreach ( $regs as $r ) {
		$rid  = (int) $r['id'];
		$org  = cic_expo_org_name( $r['org_id'] );
		$logo = cic_org_logo( $r['org_id'] );
		$by   = get_userdata( $r['created_by'] );
		echo '<tr id="expo-reg-' . (int) $rid . '">';
		echo '<td>' . ( '' !== $logo ? '<img src="' . esc_url( $logo ) . '" alt="" width="40" height="40" style="object-fit:contain;vertical-align:middle;margin-right:6px">' : '' ) . '<strong>' . esc_html( $org ) . '</strong></td>';
		echo '<td>' . esc_html( (string) $r['package']['name'] ) . '<br><span class="description">' . esc_html( (int) $r['package']['price'] > 0 ? '$' . number_format( (int) $r['package']['price'] ) : 'No charge' ) . ' · ' . (int) $r['package']['tables'] . ( 1 === (int) $r['package']['tables'] ? ' table' : ' tables' ) . '</span></td>';
		echo '<td>' . esc_html( cic_expo_reg_status_label( $r['status'] ) ) . ( '' !== trim( (string) $r['note'] ) ? '<br><span class="description">Note: ' . esc_html( $r['note'] ) . '</span>' : '' ) . '</td><td>';
		if ( in_array( $r['status'], [ 'confirmed', 'withdraw_req' ], true ) ) { // invoiced only once confirmed
			cic_expo_form( 'reg_pay', $e['id'], [ 'id' => $rid ], 'cic-inline' );
			echo '<label class="screen-reader-text" for="expo-pay-' . (int) $rid . '">Payment for ' . esc_html( $org ) . '</label><select id="expo-pay-' . (int) $rid . '" name="pay">';
			foreach ( CIC_EXPO_PAY as $p ) {
				echo '<option value="' . esc_attr( $p ) . '"' . selected( $r['pay'], $p, false ) . '>' . esc_html( cic_expo_pay_label( $p ) ) . '</option>';
			}
			echo '</select> <button class="button button-small">Save</button></form>';
		} else {
			echo esc_html( cic_expo_pay_label( $r['pay'] ) );
		}
		echo '</td><td>';
		cic_expo_form( 'reg_table', $e['id'], [ 'id' => $rid ], 'cic-inline' );
		echo '<label class="screen-reader-text" for="expo-tbl-' . (int) $rid . '">Table for ' . esc_html( $org ) . '</label><input type="text" id="expo-tbl-' . (int) $rid . '" name="tbl" value="' . esc_attr( (string) $r['tbl'] ) . '" maxlength="20" class="small-text" placeholder="A1">';
		if ( $spaces ) {
			echo ' <label class="screen-reader-text" for="expo-tsp-' . (int) $rid . '">Space of ' . esc_html( $org ) . '’s table</label><select id="expo-tsp-' . (int) $rid . '" name="space_id"><option value="0">No Space</option>';
			foreach ( $spaces as $sp ) {
				echo '<option value="' . (int) $sp['id'] . '"' . selected( (int) ( $r['space_id'] ?? 0 ), $sp['id'], false ) . '>' . esc_html( $sp['name'] ) . '</option>';
			}
			echo '</select>';
		}
		echo ' <button class="button button-small">Save</button></form></td>';
		echo '<td style="max-width:240px">' . esc_html( (string) $r['looking'] ) . '</td>';
		echo '<td>' . esc_html( implode( ', ', cic_expo_discipline_labels( $r['disciplines'] ) ) ) . '</td>';
		echo '<td>' . ( '' !== $r['website'] ? '<a href="' . esc_url( $r['website'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( preg_replace( '#^https?://#i', '', untrailingslashit( $r['website'] ) ) ) . '</a>' : '' ) . '</td>';
		echo '<td>' . implode( '<br>', array_map( fn( $x ) => esc_html( $x['name'] . ' <' . $x['email'] . '>' ), $r['reps'] ) ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each one is escaped
		echo '<td>' . esc_html( $by ? $by->display_name : 'Someone' ) . '<br><span class="description">' . esc_html( wp_date( 'M j, Y g:i a', (int) strtotime( $r['created'] . ' UTC' ), cic_ev_tz() ) ) . '</span></td><td>';
		$acts = [
			'pending'      => [ [ 'confirm', 'Confirm', true, false ], [ 'decline', 'Decline', false, true ] ],
			'withdraw_req' => [ [ 'approve_withdraw', 'Approve withdrawal', true, false ], [ 'refuse_withdraw', 'Refuse withdrawal', false, true ] ],
			'declined'     => [ [ 'reopen', 'Reopen', false, false ] ],
			'withdrawn'    => [ [ 'reopen', 'Reopen', false, false ] ],
		][ $r['status'] ] ?? [];
		if ( cic_expo_is_closed( $e ) ) {
			$acts = []; // an Expo that's over keeps its registrations' statuses
		}
		foreach ( $acts as [ $act, $label, $primary, $note ] ) {
			cic_expo_form(
				'reg_act',
				$e['id'],
				[
					'id'  => $rid,
					'act' => $act,
				],
				'cic-expo-act'
			);
			if ( $note ) {
				echo '<label class="screen-reader-text" for="expo-note-' . esc_attr( $act . '-' . $rid ) . '">Note to ' . esc_html( $org ) . ' (optional)</label><textarea id="expo-note-' . esc_attr( $act . '-' . $rid ) . '" name="note" rows="2" cols="24" placeholder="Note to them (optional)"></textarea><br>';
			}
			echo '<button class="button' . ( $primary ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '<span class="screen-reader-text"> ' . esc_html( $org ) . '</span></button></form>';
		}
		if ( in_array( $r['status'], [ 'confirmed', 'withdraw_req' ], true ) ) {
			$entries = $entries ?? cic_expo_employer_entries();
			$linked  = (int) get_post_meta( $r['org_id'], 'cic_org_employer', true );
			cic_expo_form( 'reg_link_logo', $e['id'], [ 'id' => $rid ], 'cic-expo-act' );
			echo '<label for="expo-entry-' . (int) $rid . '">Partner logo</label><br><select id="expo-entry-' . (int) $rid . '" name="entry"><option value="0">Not linked</option>';
			foreach ( $entries as $pid => $title ) {
				echo '<option value="' . (int) $pid . '"' . selected( $linked, $pid, false ) . '>' . esc_html( $title ) . '</option>';
			}
			echo '</select> <button class="button button-small">Link</button></form>';
		}
		echo '</td></tr>';
	}
	if ( ! $regs ) {
		echo '<tr><td colspan="11">' . ( '' !== $view ? 'No Table Registrations with this status.' : 'No Table Registrations yet.' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

/** An Expo Attendee's group as staff read it. */
function cic_expo_attend_group_label( string $kind ): string {
	return [
		'student' => 'Students',
		'faculty' => 'Faculty',
		'alumni'  => 'Alumni',
	][ $kind ] ?? ucfirst( $kind );
}

/** How an Expo Attendee signed up, as staff read it. */
function cic_expo_attend_source_label( string $source ): string {
	return [
		'signup'  => 'Signed up',
		'booking' => 'Booked a Review Session',
	][ $source ] ?? ucfirst( $source );
}

/** An Expo's attending Expo Attendees, in sign-up order, with their accounts (rows whose account is gone are left out). */
function cic_expo_attendees_of( int $expo_id ): array {
	global $wpdb;
	$t   = cic_expo_tables()['attendees'];
	$out = [];
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d AND status = 'attending' ORDER BY id", $expo_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		$u = get_userdata( (int) $r['user_id'] );
		if ( $u ) {
			$out[] = cic_expo_attendee_row( $r ) + [ 'user' => $u ];
		}
	}
	return $out;
}

/** The Expo Attendees section: counts by group, the list, Add an Expo Attendee and the CSV. */
function cic_expo_admin_attendees( array $e ) {
	$counts = cic_expo_attend_counts( $e['id'] );
	$rows   = cic_expo_attendees_of( $e['id'] );
	$csv    = wp_nonce_url(
		add_query_arg(
			[
				'action' => 'cic_expo_attend_csv',
				'expo'   => $e['id'],
			],
			admin_url( 'admin-post.php' )
		),
		'cic_expo_attend_csv'
	);
	$tz     = cic_ev_tz();
	echo '<h3 style="margin-top:28px" id="expo-attendees-h">Expo Attendees</h3><p class="description" style="max-width:820px">Students, faculty and alumni who signed up to attend, and students who booked a Review Session at the Expo’s Review Event. Sign-up closes ' . esc_html( wp_date( 'D, M j', cic_expo_signup_close_ts( $e ), $tz ) ) . ' at 11:59 pm; after that you can still add people here.</p>';
	echo '<ul id="expo-attend-counts" style="display:flex;gap:16px;margin:8px 0">';
	foreach ( $counts as $kind => $n ) {
		echo '<li>' . esc_html( cic_expo_attend_group_label( $kind ) ) . ' <strong>' . (int) $n . '</strong></li>';
	}
	echo '</ul>';
	echo '<p><a class="button" id="expo-attend-csv" href="' . esc_url( $csv ) . '">Download Expo Attendees CSV</a></p>';
	if ( ! cic_expo_is_closed( $e ) ) {
		cic_expo_form( 'attend_add', $e['id'], [], '', 'expo-attend-add' );
		echo '<p><label for="expo-attend-email">Add an Expo Attendee</label><br><input type="email" id="expo-attend-email" name="email" class="regular-text" placeholder="Their account’s email address"> <button class="button">Add</button></p>';
		echo '<p class="description">They need an approved student, faculty or alumni account. They’re emailed as if they had signed up.</p></form>';
	}
	echo '<div style="overflow-x:auto"><table class="widefat striped" id="expo-attendees" style="max-width:1100px"><thead><tr><th>Name</th><th>Group</th><th>Source</th><th>Signed up at</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><td><strong>' . esc_html( $r['user']->display_name ) . '</strong><br><span class="description">' . esc_html( $r['user']->user_email ) . '</span></td>';
		echo '<td>' . esc_html( cic_expo_attend_group_label( (string) $r['kind'] ) ) . '</td><td>' . esc_html( cic_expo_attend_source_label( (string) $r['source'] ) ) . '</td>';
		echo '<td>' . esc_html( wp_date( 'M j, Y g:i a', (int) strtotime( $r['updated'] . ' UTC' ), $tz ) ) . '</td></tr>';
	}
	if ( ! $rows ) {
		echo '<tr><td colspan="4">No Expo Attendees yet.</td></tr>';
	}
	echo '</tbody></table></div>';
}

/* ---------- Check-in (R4) and the report (R16) ---------- */

/** The check-in screen's address, with the search ($q) that filters it. */
function cic_expo_checkin_url( int $expo_id, string $q = '' ): string {
	return cic_expo_admin_url( $expo_id, [ 'checkin' => 1 ] + ( '' !== $q ? [ 'q' => $q ] : [] ) );
}

/**
 * The check-in screen's actions: checkin (an Expo Attendee in, or on=0 to undo), arrived (a confirmed table, or on=0 to
 * undo) and checkin_add (Add and check in, by email). Returns [ ok, message ].
 */
function cic_expo_do_checkin( string $do, int $expo_id, int $id, array $in ): array {
	if ( 'checkin_add' === $do ) {
		return cic_expo_checkin_add( $expo_id, (string) ( $in['email'] ?? '' ) );
	}
	$on = ! empty( $in['on'] );
	if ( 'arrived' === $do ) {
		$reg  = cic_expo_reg_get( $id );
		$name = $reg ? cic_expo_org_name( $reg['org_id'] ) : 'That table';
		$res  = cic_expo_arrived( $id, $on );
		$says = $on ? [ $name . '’s table arrived.', $name . '’s table was already marked arrived.' ] : [ $name . '’s table is no longer marked arrived.', $name . '’s table wasn’t marked arrived.' ];
	} else {
		$u    = get_userdata( $id );
		$name = $u ? $u->display_name : 'That person';
		$res  = cic_expo_checkin( $expo_id, $id, $on );
		$says = $on ? [ $name . ' is checked in.', $name . ' is already checked in.' ] : [ $name . '’s check-in is undone.', $name . ' wasn’t checked in.' ];
	}
	if ( is_wp_error( $res ) ) {
		return [ false, $res->get_error_message() ];
	}
	return $res ? [ true, $says[0] ] : [ 'warning', $says[1] ];
}

/** Does this check-in row match the search? Its words (name, email, organization) against $q, ignoring case. */
function cic_expo_find_hit( string $words, string $q ): bool {
	return '' === $q || false !== mb_strpos( $words, mb_strtolower( $q ) );
}

/**
 * The check-in screen (R4), for a phone: "n of m checked in · k of j tables arrived", a 16px search box (#expo-find) that
 * filters the rows in place (assets/admin.js), the Expo Attendees with Check in or ✓ time · Undo, the confirmed tables with
 * Arrived or ✓ · Undo, and Add and check in for walk-ins. Each row is a plain POST form carrying q, so the search survives
 * the reload.
 */
function cic_expo_admin_checkin( array $e ): void {
	$q    = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the search that filters the rows
	$tz   = cic_ev_tz();
	$atts = cic_expo_attendees_of( $e['id'] );
	$regs = cic_expo_regs_of( $e['id'], 'confirmed' );
	$in   = count( array_filter( $atts, fn( $a ) => ! empty( $a['checked_in'] ) ) );
	$came = count( array_filter( $regs, fn( $r ) => ! empty( $r['arrived'] ) ) );
	echo '<p><a href="' . esc_url( cic_expo_admin_url( $e['id'] ) ) . '">← ' . esc_html( $e['title'] ) . '</a></p>';
	echo '<div id="expo-checkin" class="cic-checkin">';
	echo '<h2>' . esc_html( $in . ' of ' . count( $atts ) . ' checked in · ' . $came . ' of ' . count( $regs ) . ( 1 === count( $regs ) ? ' table' : ' tables' ) . ' arrived' ) . '</h2>';
	if ( ! cic_expo_checkin_ok( $e ) ) {
		echo '<div class="notice notice-info inline"><p>' . esc_html( CIC_EXPO_CHECKIN_CLOSED ) . '</p></div>';
	}
	echo '<p class="cic-checkin__find"><label for="expo-find">Find someone</label><input type="search" id="expo-find" value="' . esc_attr( $q ) . '" placeholder="Name, email or organization" autocomplete="off"></p>';
	echo '<h3>Expo Attendees</h3><table class="widefat striped cic-checkin__list" id="expo-checkin-people"><tbody>';
	foreach ( $atts as $a ) {
		$u     = $a['user'];
		$words = mb_strtolower( $u->display_name . ' ' . $u->user_email );
		echo '<tr data-find="' . esc_attr( $words ) . '"' . ( cic_expo_find_hit( $words, $q ) ? '' : ' hidden' ) . '><td><strong>' . esc_html( $u->display_name ) . '</strong><br><span class="description">' . esc_html( $u->user_email . ' · ' . cic_expo_attend_group_label( (string) $a['kind'] ) ) . '</span></td><td class="cic-checkin__act">';
		$done = ! empty( $a['checked_in'] );
		cic_expo_form(
			'checkin',
			$e['id'],
			[
				'id' => $u->ID,
				'on' => $done ? 0 : 1,
				'q'  => $q,
			]
		);
		if ( $done ) {
			echo '<span class="cic-checkin__done">✓ ' . esc_html( wp_date( 'g:i a', (int) strtotime( $a['checked_in'] . ' UTC' ), $tz ) ) . ' · </span><button class="button">Undo<span class="screen-reader-text"> the check-in of ' . esc_html( $u->display_name ) . '</span></button>';
		} else {
			echo '<button class="button button-primary">Check in<span class="screen-reader-text"> ' . esc_html( $u->display_name ) . '</span></button>';
		}
		echo '</form></td></tr>';
	}
	if ( ! $atts ) {
		echo '<tr><td colspan="2">No Expo Attendees yet.</td></tr>';
	}
	echo '</tbody></table>';
	echo '<h3>Tables</h3><table class="widefat striped cic-checkin__list" id="expo-checkin-tables"><tbody>';
	foreach ( $regs as $r ) {
		$org   = cic_expo_org_name( $r['org_id'] );
		$reps  = implode( ', ', array_map( fn( $x ) => $x['name'], $r['reps'] ) );
		$words = mb_strtolower( $org . ' ' . implode( ' ', array_map( fn( $x ) => $x['name'] . ' ' . $x['email'], $r['reps'] ) ) );
		echo '<tr data-find="' . esc_attr( $words ) . '"' . ( cic_expo_find_hit( $words, $q ) ? '' : ' hidden' ) . '><td><strong>' . esc_html( $org ) . '</strong>' . ( '' !== (string) $r['tbl'] ? ' <span class="description">Table ' . esc_html( $r['tbl'] ) . '</span>' : '' ) . ( '' !== $reps ? '<br><span class="description">' . esc_html( $reps ) . '</span>' : '' ) . '</td><td class="cic-checkin__act">';
		$done = ! empty( $r['arrived'] );
		cic_expo_form(
			'arrived',
			$e['id'],
			[
				'id' => $r['id'],
				'on' => $done ? 0 : 1,
				'q'  => $q,
			]
		);
		if ( $done ) {
			echo '<span class="cic-checkin__done">✓ · </span><button class="button">Undo<span class="screen-reader-text"> ' . esc_html( $org ) . '’s arrival</span></button>';
		} else {
			echo '<button class="button button-primary">Arrived<span class="screen-reader-text"> ' . esc_html( $org ) . '</span></button>';
		}
		echo '</form></td></tr>';
	}
	if ( ! $regs ) {
		echo '<tr><td colspan="2">No confirmed Table Registrations.</td></tr>';
	}
	echo '</tbody></table>';
	cic_expo_form( 'checkin_add', $e['id'], [ 'q' => $q ], '', 'expo-checkin-add' );
	echo '<h3>Walk-ins</h3><p class="cic-checkin__find"><label for="expo-checkin-email">Their account’s email address</label><input type="email" id="expo-checkin-email" name="email" autocomplete="off"></p>';
	echo '<p><button class="button button-primary">Add and check in</button></p>';
	echo '<p class="description">They need an approved student, faculty or alumni account. They’re added as an Expo Attendee (the sign-up deadline doesn’t apply), emailed as if they had signed up, and checked in.</p></form>';
	echo '</div>';
}

/**
 * The Report section (R16), from the Expo's start: Expo Attendees signed up and checked in by group, tables arrived,
 * interest in each published Program Item against how many of those who chose it checked in, the tables that didn't
 * arrive, pitch counts, and the report CSV.
 */
function cic_expo_admin_report( array $e ): void {
	$r   = cic_expo_report( $e['id'] );
	$csv = wp_nonce_url(
		add_query_arg(
			[
				'action' => 'cic_expo_report_csv',
				'expo'   => $e['id'],
			],
			admin_url( 'admin-post.php' )
		),
		'cic_expo_report_csv'
	);
	echo '<h3 style="margin-top:24px" id="expo-report-h">Report</h3><div id="expo-report" style="max-width:860px">';
	echo '<p class="description">Live during the day, and kept afterwards. Expo Attendees are shown as signed up / checked in.</p>';
	echo '<ul id="expo-report-groups" style="display:flex;flex-wrap:wrap;gap:16px;margin:8px 0">';
	foreach ( $r['groups'] as $k => $g ) {
		echo '<li>' . esc_html( cic_expo_attend_group_label( $k ) . ' ' . $g['signed_up'] . ' / ' . $g['checked_in'] ) . '</li>';
	}
	echo '<li id="expo-report-tables">' . esc_html( $r['tables']['arrived'] . ' of ' . $r['tables']['confirmed'] . ( 1 === $r['tables']['confirmed'] ? ' table' : ' tables' ) . ' arrived' ) . '</li></ul>';
	echo '<h4>Interest</h4><div style="overflow-x:auto"><table class="widefat striped" id="expo-report-items"><thead><tr><th>Program Item</th><th>Format</th><th>Chose</th><th>Of them checked in</th></tr></thead><tbody>';
	foreach ( $r['items'] as $it ) {
		echo '<tr><th scope="row">' . esc_html( $it['title'] ) . '</th><td>' . esc_html( cic_expo_format_label( $it['format'] ) ) . '</td><td>' . (int) $it['chose'] . '</td><td>' . (int) $it['chose_checked_in'] . '</td></tr>';
	}
	if ( ! $r['items'] ) {
		echo '<tr><td colspan="4">No published Program Items.</td></tr>';
	}
	echo '</tbody></table></div>';
	echo '<h4>Tables that didn’t arrive</h4><div id="expo-report-absent">';
	if ( $r['not_arrived'] ) {
		echo '<ul>';
		foreach ( $r['not_arrived'] as $org ) {
			echo '<li>' . esc_html( $org ) . '</li>';
		}
		echo '</ul>';
	} else {
		echo '<p>' . ( $r['tables']['confirmed'] ? 'Every confirmed table arrived.' : 'No confirmed tables.' ) . '</p>';
	}
	echo '</div><h4>Pitches</h4><ul id="expo-report-pitches" style="display:flex;flex-wrap:wrap;gap:16px;margin:8px 0">';
	foreach ( $r['pitches'] as $k => $n ) {
		echo '<li>' . esc_html( cic_expo_report_pitch_label( $k ) . ' ' . $n ) . '</li>';
	}
	echo '</ul><p><a class="button" id="expo-report-csv" href="' . esc_url( $csv ) . '">Download report CSV</a></p></div>';
}

/* ---------- CSV and the dashboard ---------- */

/** Download CSV: one row for each of an Expo's Table Registrations. Every cell goes through cic_csv_safe(). */
function cic_expo_csv( int $expo_id ): void {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return;
	}
	$tz = cic_ev_tz();
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="illinois-design-expo-' . wp_date( 'Y-m-d', $e['start_ts'], $tz ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // so a spreadsheet reads it as UTF-8 (names with accents, curly quotes)
	fputcsv( $out, [ 'Organization', 'Package', 'Price', 'Tables', 'Status', 'Payment', 'Table', 'Looking for', 'Disciplines', 'Website', 'Representatives', 'Registered by', 'Registered at', 'Arrived' ] );
	foreach ( cic_expo_regs_of( $expo_id ) as $r ) {
		$by = get_userdata( $r['created_by'] );
		fputcsv(
			$out,
			array_map(
				'cic_csv_safe',
				[
					cic_expo_org_name( $r['org_id'] ),
					(string) $r['package']['name'],
					(int) $r['package']['price'],
					(int) $r['package']['tables'],
					cic_expo_reg_status_label( $r['status'] ),
					cic_expo_pay_label( $r['pay'] ),
					(string) $r['tbl'],
					(string) $r['looking'],
					implode( ', ', cic_expo_discipline_labels( $r['disciplines'] ) ),
					(string) $r['website'],
					implode( '; ', array_map( fn( $x ) => $x['name'] . ' <' . $x['email'] . '>', $r['reps'] ) ),
					$by ? $by->display_name : '',
					wp_date( 'Y-m-d H:i', (int) strtotime( $r['created'] . ' UTC' ), $tz ),
					empty( $r['arrived'] ) ? '' : wp_date( 'Y-m-d H:i', (int) strtotime( $r['arrived'] . ' UTC' ), $tz ),
				]
			)
		);
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output
}

add_action(
	'admin_post_cic_expo_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_expo_csv' );
		$id = absint( $_GET['expo'] ?? 0 );
		if ( ! cic_expo_get( $id ) ) {
			wp_die( 'No such Expo.', 'Careers &amp; Industry', [ 'response' => 404 ] );
		}
		cic_expo_csv( $id );
		exit;
	}
);

/** Download CSV: one row for each of an Expo's Expo Attendees. Every cell goes through cic_csv_safe(). */
function cic_expo_attend_csv( int $expo_id ): void {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return;
	}
	$tz = cic_ev_tz();
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="illinois-design-expo-attendees-' . wp_date( 'Y-m-d', $e['start_ts'], $tz ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // so a spreadsheet reads it as UTF-8
	fputcsv( $out, [ 'Name', 'Email', 'Group', 'Source', 'Signed up at', 'Checked in' ] );
	foreach ( cic_expo_attendees_of( $expo_id ) as $r ) {
		fputcsv(
			$out,
			array_map(
				'cic_csv_safe',
				[
					$r['user']->display_name,
					$r['user']->user_email,
					cic_expo_attend_group_label( (string) $r['kind'] ),
					cic_expo_attend_source_label( (string) $r['source'] ),
					wp_date( 'Y-m-d H:i', (int) strtotime( $r['updated'] . ' UTC' ), $tz ),
					empty( $r['checked_in'] ) ? '' : wp_date( 'Y-m-d H:i', (int) strtotime( $r['checked_in'] . ' UTC' ), $tz ),
				]
			)
		);
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output
}

add_action(
	'admin_post_cic_expo_attend_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_expo_attend_csv' );
		$id = absint( $_GET['expo'] ?? 0 );
		if ( ! cic_expo_get( $id ) ) {
			wp_die( 'No such Expo.', 'Careers &amp; Industry', [ 'response' => 404 ] );
		}
		cic_expo_attend_csv( $id );
		exit;
	}
);

/** What the dashboard shows of the Expo: the current one, and how many Table Registrations wait for staff. */
function cic_expo_dash(): array {
	$e = cic_expo_current();
	if ( ! $e ) {
		return [
			'expo' => 0,
			'need' => 0,
		];
	}
	$c = cic_expo_reg_counts( $e['id'] );
	return [
		'expo' => $e['id'],
		'need' => (int) ( $c['pending'] ?? 0 ) + (int) ( $c['withdraw_req'] ?? 0 ),
	];
}
