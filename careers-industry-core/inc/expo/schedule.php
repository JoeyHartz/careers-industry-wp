<?php
/**
 * Illinois Design Expo: the Expo Schedule: its Spaces and Schedule Entries (spec points 31–33, 35, 36). Every entry lies
 * on the Expo's date (Chicago). Its seq goes up each time its time or Space changes, for the calendar file's SEQUENCE.
 * The career fair's entry and the Review Event's can be edited but never deleted, and their kind never changes. Moving the
 * Review Event's entry is the Review Event's "event moved" Session Change (ADR 0001 amendment, ADR 0003): this file
 * decides and asks; cic_expo_review_follow_entry() asks cic_rev_change().
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Who a Schedule Entry is for. */
const CIC_EXPO_AUDIENCES = [ 'everyone', 'exhibitors', 'presenters', 'reviewers', 'staff' ];

/** What a Schedule Entry is: another entry staff add, the career fair, the Review Event or a Program Item. */
const CIC_EXPO_ENTRY_KINDS = [ 'other', 'fair', 'review', 'item' ];

/** An audience as staff read it. */
function cic_expo_audience_label( string $a ): string {
	return [
		'everyone'   => 'Everyone taking part',
		'exhibitors' => 'Exhibitors',
		'presenters' => 'Presenters and Panelists',
		'reviewers'  => 'Reviewers',
		'staff'      => 'Staff',
	][ $a ] ?? ucfirst( $a );
}

/** A kind of entry as staff read it. */
function cic_expo_entry_kind_label( string $k ): string {
	return [
		'other'  => 'Other',
		'fair'   => 'Career fair',
		'review' => 'Portfolio review',
		'item'   => 'Program Item',
	][ $k ] ?? ucfirst( $k );
}

/** The Expo's date as [ 00:00, 24:00 ) in Chicago: the only times its entries may use. */
function cic_expo_day_bounds( array $expo ): array {
	$tz = cic_ev_tz();
	$d  = new DateTime( '@' . (int) $expo['start_ts'] );
	$d->setTimezone( $tz );
	$a = new DateTime( $d->format( 'Y-m-d' ) . ' 00:00', $tz );
	$b = ( clone $a )->modify( '+1 day' );
	return [ $a->getTimestamp(), $b->getTimestamp() ];
}

/** A note from the last entry save or Expo move for staff (a Review Event that couldn't follow yet), read once. */
function cic_expo_schedule_note( ?string $set = null ): string {
	static $note = '';
	if ( null !== $set ) {
		$note = $set;
		return $note;
	}
	$out  = $note;
	$note = '';
	return $out;
}

/* ---------- Spaces ---------- */

/** A stored Space with numbers as ints. */
function cic_expo_space_row( array $r ): array {
	foreach ( [ 'id', 'expo_id', 'capacity', 'sort' ] as $k ) {
		$r[ $k ] = (int) $r[ $k ];
	}
	return $r;
}

/** One Expo's Spaces, keyed by id, in their order. */
function cic_expo_spaces( int $expo_id ): array {
	global $wpdb;
	$t   = cic_expo_tables()['spaces'];
	$out = [];
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d ORDER BY sort, id", $expo_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
		$r               = cic_expo_space_row( $r );
		$out[ $r['id'] ] = $r;
	}
	return $out;
}

function cic_expo_space_get( int $id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['spaces'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_space_row( $row ) : null;
}

/**
 * Add or change a Space. $in: name, capacity (0 or empty = none given), sort.
 *
 * @return int|WP_Error The Space's id.
 */
function cic_expo_space_save( int $expo_id, array $in, int $id = 0 ) {
	global $wpdb;
	$t   = cic_expo_tables()['spaces'];
	$was = $id ? cic_expo_space_get( $id ) : null;
	if ( ( $id && ( ! $was || $was['expo_id'] !== $expo_id ) ) || ! cic_expo_get( $expo_id ) ) {
		return new WP_Error( 'cic_expo_none', 'No such Space.', [ 'status' => 404 ] );
	}
	$in    += $was ?? [];
	$name   = mb_substr( trim( sanitize_text_field( (string) ( $in['name'] ?? '' ) ) ), 0, 120 );
	$cap    = trim( (string) ( $in['capacity'] ?? '' ) );
	$errors = [];
	if ( '' === $name ) {
		$errors['name'] = 'Give the Space a name.';
	}
	if ( '' !== $cap && ( ! ctype_digit( $cap ) ) ) {
		$errors['capacity'] = 'Capacity: use a whole number, or leave it empty.';
	}
	if ( $errors ) {
		return new WP_Error(
			'cic_expo_invalid',
			'Check the highlighted fields.',
			[
				'status' => 400,
				'fields' => $errors,
			]
		);
	}
	$row = [
		'expo_id'  => $expo_id,
		'name'     => $name,
		'capacity' => '' === $cap ? 0 : (int) $cap,
		'sort'     => (int) ( $in['sort'] ?? 0 ),
	];
	if ( $was ) {
		if ( false === $wpdb->update( $t, $row, [ 'id' => $id ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			return new WP_Error( 'cic_expo_db', 'The Space couldn’t be saved.', [ 'status' => 500 ] );
		}
		return $id;
	}
	if ( ! $wpdb->insert( $t, $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		return new WP_Error( 'cic_expo_db', 'The Space couldn’t be saved.', [ 'status' => 500 ] );
	}
	return (int) $wpdb->insert_id;
}

/** What uses a Space: [ entries, tables ] counts. */
function cic_expo_space_uses( int $id ): array {
	global $wpdb;
	$t = cic_expo_tables();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
	return [
		(int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['entries']} WHERE space_id = %d", $id ) ),
		(int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['regs']} WHERE space_id = %d", $id ) ),
	];
	// phpcs:enable
}

/** Delete a Space nothing uses (no entry, no registration's table). False when it's used or not found. */
function cic_expo_space_delete( int $id ): bool {
	$sp = cic_expo_space_get( $id );
	if ( ! $sp ) {
		return false;
	}
	$ok = cic_expo_locked(
		$sp['expo_id'],
		function () use ( $id ) {
			global $wpdb;
			if ( array_sum( cic_expo_space_uses( $id ) ) > 0 ) {
				return false;
			}
			return (bool) $wpdb->delete( cic_expo_tables()['spaces'], [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		}
	);
	return true === $ok;
}

/* ---------- Schedule Entries ---------- */

/** A stored Schedule Entry with numbers as ints. */
function cic_expo_entry_row( array $r ): array {
	foreach ( [ 'id', 'expo_id', 'item_id', 'start_ts', 'end_ts', 'space_id', 'fixed', 'seq' ] as $k ) {
		$r[ $k ] = (int) $r[ $k ];
	}
	return $r;
}

/** Only the entries that have a time (a published Program Item has none until staff set it). */
function cic_expo_timed( array $entries ): array {
	return array_values( array_filter( $entries, fn( $en ) => (int) $en['start_ts'] > 0 ) );
}

/** One Expo's Schedule Entries, by start, then end, then id (those with no time yet first). */
function cic_expo_entries( int $expo_id ): array {
	global $wpdb;
	$t = cic_expo_tables()['entries'];
	return array_map( 'cic_expo_entry_row', (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d ORDER BY start_ts, end_ts, id", $expo_id ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
}

function cic_expo_entry_get( int $id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['entries'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_entry_row( $row ) : null;
}

/** An Expo's entry of one kind (the career fair's or the Review Event's), or null. */
function cic_expo_entry_of_kind( int $expo_id, string $kind ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['entries'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d AND kind = %s ORDER BY id LIMIT 1", $expo_id, $kind ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_entry_row( $row ) : null;
}

/** Store a new entry as given (the caller has checked it and holds the Expo's lock). Returns its id, or 0. */
function cic_expo_entry_put( int $expo_id, array $row ): int {
	global $wpdb;
	$now = current_time( 'mysql', true );
	$ok  = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		cic_expo_tables()['entries'],
		[
			'expo_id'  => $expo_id,
			'kind'     => (string) ( $row['kind'] ?? 'other' ),
			'item_id'  => (int) ( $row['item_id'] ?? 0 ),
			'title'    => mb_substr( (string) ( $row['title'] ?? '' ), 0, 190 ),
			'start_ts' => (int) $row['start_ts'],
			'end_ts'   => (int) $row['end_ts'],
			'space_id' => (int) ( $row['space_id'] ?? 0 ),
			'audience' => (string) ( $row['audience'] ?? 'everyone' ),
			'fixed'    => empty( $row['fixed'] ) ? 0 : 1,
			'seq'      => (int) ( $row['seq'] ?? 0 ),
			'created'  => $now,
			'updated'  => $now,
		]
	);
	return $ok ? (int) $wpdb->insert_id : 0;
}

/**
 * Add or change a Schedule Entry. $in: kind (a new entry only: the kind never changes), title, start_ts, end_ts, space_id
 * (0 = no Space), audience, fixed, item_id. It must start before it ends, lie on the Expo's date (Chicago), be for an
 * audience in CIC_EXPO_AUDIENCES and use one of this Expo's Spaces. A new time or Space bumps its seq. Afterwards a
 * Program Item's people are emailed (Task 3's cic_expo_item_changed_mail) and the Review Event follows its entry; what
 * staff need to know of that is left in cic_expo_schedule_note().
 *
 * @return int|WP_Error The entry's id.
 */
function cic_expo_entry_save( int $expo_id, array $in, int $id = 0 ) {
	$expo = cic_expo_get( $expo_id );
	$was  = $id ? cic_expo_entry_get( $id ) : null;
	if ( ! $expo || ( $id && ( ! $was || $was['expo_id'] !== $expo_id ) ) ) {
		return new WP_Error( 'cic_expo_none', 'No such Schedule Entry.', [ 'status' => 404 ] );
	}
	$kind            = $was ? $was['kind'] : sanitize_key( (string) ( $in['kind'] ?? 'other' ) );
	$in             += $was ?? [];
	$title           = mb_substr( trim( sanitize_text_field( (string) ( $in['title'] ?? '' ) ) ), 0, 190 );
	$start           = (int) ( $in['start_ts'] ?? 0 );
	$end             = (int) ( $in['end_ts'] ?? 0 );
	$space           = (int) ( $in['space_id'] ?? 0 );
	$audience        = [
		'review' => 'reviewers', // the Review Event's entry stays for its Reviewers, fixed
		'item'   => 'everyone', // a Program Item is on the Program for everyone
	][ $kind ] ?? sanitize_key( (string) ( $in['audience'] ?? 'everyone' ) );
	[ $day0, $day1 ] = cic_expo_day_bounds( $expo );
	$errors          = [];
	if ( ! in_array( $kind, CIC_EXPO_ENTRY_KINDS, true ) ) {
		$errors['kind'] = 'Choose what kind of entry it is.';
	}
	if ( '' === $title && 'item' !== $kind ) {
		$errors['title'] = 'Give the entry a title.';
	}
	if ( $start <= 0 || $end <= 0 ) {
		$errors['start_ts'] = 'Give the entry a start and an end time.';
	} elseif ( $end <= $start ) {
		$errors['end_ts'] = 'The entry must end after it starts.';
	} elseif ( $start < $day0 || $end > $day1 ) {
		$errors['start_ts'] = 'The entry must be on the Expo’s date (' . wp_date( 'l, F j', $day0, cic_ev_tz() ) . ').';
	}
	if ( ! in_array( $audience, CIC_EXPO_AUDIENCES, true ) ) {
		$errors['audience'] = 'Choose who the entry is for.';
	}
	if ( $errors ) {
		return new WP_Error(
			'cic_expo_invalid',
			'Check the highlighted fields.',
			[
				'status' => 400,
				'fields' => $errors,
			]
		);
	}
	$row      = [
		'title'    => $title,
		'start_ts' => $start,
		'end_ts'   => $end,
		'space_id' => $space,
		'audience' => $audience,
		'fixed'    => 'review' === $kind || ! empty( $in['fixed'] ) ? 1 : 0,
		'item_id'  => $was ? $was['item_id'] : (int) ( $in['item_id'] ?? 0 ), // an entry's Program Item never changes
	];
	$moved    = false;
	$promoted = [];
	$res      = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $id, $kind, $row, &$was, &$moved, &$promoted ) {
			global $wpdb;
			if ( $row['space_id'] && ! isset( cic_expo_spaces( $expo_id )[ $row['space_id'] ] ) ) { // under the lock: a Space can't go meanwhile
				return new WP_Error(
					'cic_expo_invalid',
					'Check the highlighted fields.',
					[
						'status' => 400,
						'fields' => [ 'space_id' => 'Choose one of this Expo’s Spaces.' ],
					]
				);
			}
			if ( $id ) { // read again under the lock: seq and the "moved" email go from what is stored now
				$was = cic_expo_entry_get( $id );
				if ( ! $was ) {
					return new WP_Error( 'cic_expo_none', 'No such Schedule Entry.', [ 'status' => 404 ] );
				}
				$moved = $was['start_ts'] !== $row['start_ts'] || $was['end_ts'] !== $row['end_ts'] || $was['space_id'] !== $row['space_id'];
			}
			if ( ! $was ) {
				if ( in_array( $kind, [ 'fair', 'review' ], true ) && cic_expo_entry_of_kind( $expo_id, $kind ) ) {
					return new WP_Error( 'cic_expo_entry_exists', 'The Expo already has its ' . strtolower( cic_expo_entry_kind_label( $kind ) ) . ' entry.', [ 'status' => 409 ] );
				}
				$new = cic_expo_entry_put( $expo_id, [ 'kind' => $kind ] + $row );
				return $new ? $new : new WP_Error( 'cic_expo_db', 'The entry couldn’t be saved.', [ 'status' => 500 ] );
			}
			$set = $row + [ 'updated' => current_time( 'mysql', true ) ];
			if ( $moved ) {
				$set['seq'] = $was['seq'] + 1;
			}
			if ( false === $wpdb->update( cic_expo_tables()['entries'], $set, [ 'id' => $id ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				return new WP_Error( 'cic_expo_db', 'The entry couldn’t be saved.', [ 'status' => 500 ] );
			}
			if ( 'item' === $kind && $row['item_id'] && ( $was['start_ts'] !== $row['start_ts'] || $was['end_ts'] !== $row['end_ts'] ) && function_exists( 'cic_expo_promote_locked' ) ) {
				$promoted = cic_expo_promote_locked( $row['item_id'] ); // a new time: someone waiting may no longer clash
			}
			return $id;
		}
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$now  = cic_expo_entry_get( (int) $res );
	$item = $promoted ? cic_expo_item( $now['item_id'] ) : null;
	foreach ( $item ? $promoted : [] as $who ) { // after the lock, through the queue
		cic_expo_place_mail( 'expo_place_promoted', $who, $item );
	}
	if ( $moved && 'item' === $kind && function_exists( 'cic_expo_item_changed_mail' ) ) {
		cic_expo_item_changed_mail( $was, $now ); // after the lock, through the mail queue (Task 3)
	}
	if ( 'review' === $kind && ( ! $was || $was['start_ts'] !== $now['start_ts'] || $was['end_ts'] !== $now['end_ts'] ) ) {
		cic_expo_schedule_note( cic_expo_review_follow_entry( $now ) );
	}
	return (int) $res;
}

/** Delete a Schedule Entry. The career fair's and the Review Event's can't be deleted, only edited. */
function cic_expo_entry_delete( int $id ): bool {
	$en = cic_expo_entry_get( $id );
	if ( ! $en || in_array( $en['kind'], [ 'fair', 'review' ], true ) ) {
		return false;
	}
	$ok = cic_expo_locked(
		$en['expo_id'],
		function () use ( $id ) {
			global $wpdb;
			return (bool) $wpdb->delete( cic_expo_tables()['entries'], [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		}
	);
	return true === $ok;
}

/* ---------- Defaults, copying and moving ---------- */

/**
 * PURE. A new Expo's three Fixed Entries for everyone: Check-in (doors open to 30 minutes later), the career fair (doors
 * open to close) and Lunch (12:00–13:00 local, left out when it isn't within the hours).
 *
 * @return array[] kind, title, start_ts, end_ts, audience, fixed
 */
function cic_expo_schedule_default_rows( int $start, int $end, DateTimeZone $tz ): array {
	$fixed = [
		'audience' => 'everyone',
		'fixed'    => 1,
	];
	$rows  = [
		[
			'kind'     => 'other',
			'title'    => 'Check-in',
			'start_ts' => $start,
			'end_ts'   => min( $end, $start + 30 * MINUTE_IN_SECONDS ),
		] + $fixed,
		[
			'kind'     => 'fair',
			'title'    => 'Career fair',
			'start_ts' => $start,
			'end_ts'   => $end,
		] + $fixed,
	];
	$d     = new DateTime( '@' . $start );
	$d->setTimezone( $tz );
	$noon = ( new DateTime( $d->format( 'Y-m-d' ) . ' 12:00', $tz ) )->getTimestamp();
	if ( $noon >= $start && $noon + HOUR_IN_SECONDS <= $end ) {
		$rows[] = [
			'kind'     => 'other',
			'title'    => 'Lunch',
			'start_ts' => $noon,
			'end_ts'   => $noon + HOUR_IN_SECONDS,
		] + $fixed;
	}
	return $rows;
}

/** A new Expo's default entries (Check-in, Career fair, Lunch). Only for an Expo with no entries yet. */
function cic_expo_schedule_defaults( int $expo_id ): void {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return;
	}
	cic_expo_locked(
		$expo_id,
		function () use ( $e ) {
			if ( cic_expo_entries( $e['id'] ) ) {
				return;
			}
			foreach ( cic_expo_schedule_default_rows( $e['start_ts'], $e['end_ts'], cic_ev_tz() ) as $row ) {
				cic_expo_entry_put( $e['id'], $row );
			}
		}
	);
}

/**
 * Give an Expo made before the Expo Schedule existed what a new one gets (the Expo admin screen calls it): when it isn't
 * over and has no career fair entry, the default entries (only the career fair when it has other entries already); and
 * when its Review Event is there without a Schedule Entry, that entry, at the Review Event's own times, fixed for
 * Reviewers. Idempotent; when the Expo is busy it does nothing, and the next load tries again. Takes the Expo's lock, so
 * never call it while holding one.
 *
 * @return int The entries added.
 */
function cic_expo_schedule_heal( int $expo_id ): int {
	$e = cic_expo_get( $expo_id );
	if ( ! $e || 'past' === $e['status'] || (int) $e['end_ts'] < time() ) {
		return 0;
	}
	$added = cic_expo_locked(
		$expo_id,
		function () use ( $e ) {
			$n = 0;
			if ( ! cic_expo_entry_of_kind( $e['id'], 'fair' ) ) {
				$some = (bool) cic_expo_entries( $e['id'] );
				foreach ( cic_expo_schedule_default_rows( $e['start_ts'], $e['end_ts'], cic_ev_tz() ) as $row ) {
					if ( ! $some || 'fair' === $row['kind'] ) {
						$n += cic_expo_entry_put( $e['id'], $row ) ? 1 : 0;
					}
				}
			}
			$rev = function_exists( 'cic_expo_review' ) ? cic_expo_review( $e['id'] ) : null; // reads the Review Event; takes no reviews lock
			if ( $rev && ! cic_expo_entry_of_kind( $e['id'], 'review' ) ) {
				$n += cic_expo_entry_put(
					$e['id'],
					[
						'kind'     => 'review',
						'title'    => (string) $rev['title'],
						'start_ts' => (int) $rev['start_ts'],
						'end_ts'   => (int) $rev['end_ts'],
						'audience' => 'reviewers',
						'fixed'    => 1,
					]
				) ? 1 : 0;
			}
			return $n;
		}
	);
	return is_wp_error( $added ) ? 0 : (int) $added;
}

/**
 * Copy one Expo's Spaces and its entries that aren't Program Items or the Review Event (the career fair and staff's own)
 * to another, each time moved to the new date (spec point 6).
 *
 * @return int[] [ Spaces copied, entries copied ]
 */
function cic_expo_copy_schedule( int $from, int $to ): array {
	$a = cic_expo_get( $from );
	$b = cic_expo_get( $to );
	if ( ! $a || ! $b ) {
		return [ 0, 0 ];
	}
	$map = [];
	foreach ( cic_expo_spaces( $from ) as $sp ) {
		$new = cic_expo_space_save( $to, array_intersect_key( $sp, array_flip( [ 'name', 'capacity', 'sort' ] ) ) );
		if ( ! is_wp_error( $new ) ) {
			$map[ $sp['id'] ] = (int) $new;
		}
	}
	$tz  = cic_ev_tz();
	$n   = 0;
	$has = ! empty( cic_expo_entry_of_kind( $to, 'fair' ) );
	foreach ( cic_expo_entries( $from ) as $en ) {
		if ( ! in_array( $en['kind'], [ 'other', 'fair' ], true ) || ( 'fair' === $en['kind'] && $has ) ) {
			continue;
		}
		$id  = cic_expo_entry_put(
			$to,
			[
				'kind'     => $en['kind'],
				'title'    => $en['title'],
				'start_ts' => cic_expo_shift_ts( $en['start_ts'], $a['start_ts'], $b['start_ts'], $tz ),
				'end_ts'   => cic_expo_shift_ts( $en['end_ts'], $a['start_ts'], $b['start_ts'], $tz ),
				'space_id' => $map[ $en['space_id'] ] ?? 0,
				'audience' => $en['audience'],
				'fixed'    => $en['fixed'],
			]
		);
		$n  += $id ? 1 : 0;
		$has = $has || 'fair' === $en['kind'];
	}
	return [ count( $map ), $n ];
}

/** Whether two times fall on the same date in Chicago. */
function cic_expo_same_date( int $a, int $b ): bool {
	return wp_date( 'Y-m-d', $a, cic_ev_tz() ) === wp_date( 'Y-m-d', $b, cic_ev_tz() );
}

/**
 * After staff saved the Expo ($before and $after are its rows): on a new date every entry moves to the same time of day
 * on it, and each one's seq goes up. New hours on the same date leave the entries where they are. An entry still on
 * another date (a move that couldn't be made before) is moved too, so saving again finishes it; an entry whose move
 * couldn't be written leaves staff a note (cic_expo_schedule_note()) to do that.
 *
 * @return int How many entries moved.
 */
function cic_expo_schedule_follow( array $before, array $after ): int {
	$new = (int) $after['start_ts'];
	$n   = cic_expo_locked(
		(int) $after['id'],
		function () use ( $after, $before, $new ) {
			global $wpdb;
			$tz = cic_ev_tz();
			$n  = 0;
			$no = 0; // entries whose move couldn't be written
			foreach ( cic_expo_entries( (int) $after['id'] ) as $en ) {
				if ( $en['start_ts'] <= 0 || cic_expo_same_date( $en['start_ts'], $new ) ) { // a Program Item with no time yet has nothing to move
					continue;
				}
				$old = cic_expo_same_date( $en['start_ts'], (int) $before['start_ts'] ) ? (int) $before['start_ts'] : $en['start_ts'];
				$set = [
					'start_ts' => cic_expo_shift_ts( $en['start_ts'], $old, $new, $tz ),
					'end_ts'   => cic_expo_shift_ts( $en['end_ts'], $old, $new, $tz ),
					'seq'      => $en['seq'] + 1,
					'updated'  => current_time( 'mysql', true ),
				];
				if ( false === $wpdb->update( cic_expo_tables()['entries'], $set, [ 'id' => $en['id'] ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
					++$no;
					continue;
				}
				++$n;
			}
			if ( $no ) {
				cic_expo_schedule_note( ( 1 === $no ? 'One Schedule Entry' : $no . ' Schedule Entries' ) . ' couldn’t move to the new date: save the details again.' );
			}
			return $n;
		}
	);
	if ( is_wp_error( $n ) ) {
		cic_expo_schedule_note( 'The Expo Schedule couldn’t move to the new date yet (someone else was changing the Expo): save the details again.' );
		return 0;
	}
	return (int) $n;
}

/** An Expo's entries that fall outside its hours (doors open to close). */
function cic_expo_schedule_outside( array $expo ): array {
	return array_values( array_filter( cic_expo_entries( (int) $expo['id'] ), fn( $en ) => $en['start_ts'] > 0 && ( $en['start_ts'] < (int) $expo['start_ts'] || $en['end_ts'] > (int) $expo['end_ts'] ) ) );
}

/* ---------- Clashes ---------- */

/** A person key ('u:<user id>' or 'e:<email>'). */
function cic_expo_person_key( int $uid, string $email ): string {
	return $uid > 0 ? 'u:' . $uid : ( '' !== trim( $email ) ? 'e:' . strtolower( trim( $email ) ) : '' );
}

/**
 * The people in each of an Expo's entries: the presenters and accepted Panelists of a Program Item's entry, and the
 * approved Reviewers of the Expo's Review Event on its entry.
 *
 * @return array [ entry id => person keys, person key => name ]
 */
function cic_expo_schedule_people( int $expo_id, array $entries ): array {
	global $wpdb;
	$t     = cic_expo_tables();
	$by    = [];
	$names = [];
	$items = [];
	foreach ( $entries as $en ) {
		if ( 'item' === $en['kind'] && $en['item_id'] ) {
			$items[ $en['item_id'] ][] = $en['id'];
		}
	}
	if ( $items ) {
		$ids  = implode( ',', array_map( 'intval', array_keys( $items ) ) );
		$rows = (array) $wpdb->get_results( "SELECT item_id, user_id, name, email, role, status FROM {$t['people']} WHERE item_id IN ($ids) AND ( role = 'presenter' OR ( role IN ( 'panelist', 'moderator' ) AND status = 'accepted' ) )", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; ids are ints
		foreach ( $rows as $p ) {
			$key = cic_expo_person_key( (int) $p['user_id'], (string) $p['email'] );
			if ( '' === $key ) {
				continue;
			}
			$names[ $key ] = $names[ $key ] ?? ( '' !== trim( (string) $p['name'] ) ? (string) $p['name'] : (string) $p['email'] );
			foreach ( $items[ (int) $p['item_id'] ] as $eid ) {
				$by[ $eid ][] = $key;
			}
		}
	}
	$review = array_values( array_filter( $entries, fn( $en ) => 'review' === $en['kind'] ) );
	$row    = $review ? cic_expo_review( $expo_id ) : null;
	if ( $row ) {
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT user_id, name, email FROM ' . cic_rev_tables()['reviewers'] . " WHERE event_id = %s AND status = 'approved'", $row['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- the plugin's own table
		foreach ( $rows as $p ) {
			$key = cic_expo_person_key( (int) $p['user_id'], (string) $p['email'] );
			if ( '' !== $key ) {
				$names[ $key ]            = $names[ $key ] ?? ( '' !== trim( (string) $p['name'] ) ? (string) $p['name'] : (string) $p['email'] );
				$by[ $review[0]['id'] ][] = $key;
			}
		}
	}
	return [ $by, $names ];
}

/**
 * The clashes in an Expo's Schedule as staff read them (spec point 33): two entries in one Space at once, a person in two
 * entries at once, a Workshop larger than its Space.
 *
 * @return array[] type, a, b, who, text
 */
function cic_expo_schedule_clashes( int $expo_id ): array {
	global $wpdb;
	$entries  = cic_expo_timed( cic_expo_entries( $expo_id ) );
	$spaces   = cic_expo_spaces( $expo_id );
	$t        = cic_expo_tables();
	$caps     = [];
	$item_ids = array_filter( array_map( fn( $en ) => 'item' === $en['kind'] ? $en['item_id'] : 0, $entries ) );
	if ( $item_ids ) {
		$ids = implode( ',', array_map( 'intval', $item_ids ) );
		foreach ( (array) $wpdb->get_results( "SELECT id, capacity FROM {$t['items']} WHERE id IN ($ids) AND format = 'workshop'", ARRAY_A ) as $it ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; ids are ints
			$caps[ (int) $it['id'] ] = (int) $it['capacity'];
		}
	}
	$rows = [];
	$byid = [];
	foreach ( $entries as $en ) {
		$byid[ $en['id'] ] = $en;
		$rows[]            = [
			'id'             => $en['id'],
			'start_ts'       => $en['start_ts'],
			'end_ts'         => $en['end_ts'],
			'space_id'       => $en['space_id'],
			'capacity'       => 'item' === $en['kind'] ? (int) ( $caps[ $en['item_id'] ] ?? 0 ) : 0,
			'space_capacity' => (int) ( $spaces[ $en['space_id'] ]['capacity'] ?? 0 ),
		];
	}
	[ $people, $names ] = cic_expo_schedule_people( $expo_id, $entries );
	$out                = [];
	foreach ( cic_expo_clashes( $rows, $people ) as $c ) {
		$a     = $byid[ $c['a'] ] ?? null;
		$b     = $byid[ $c['b'] ] ?? null;
		$title = fn( $en ) => $en ? ( '' !== $en['title'] ? $en['title'] : 'Entry #' . $en['id'] ) : '';
		$space = $a ? (string) ( $spaces[ $a['space_id'] ]['name'] ?? '' ) : '';
		if ( 'space' === $c['type'] ) {
			$text = $space . ': ' . $title( $a ) . ' and ' . $title( $b ) . ' overlap.';
		} elseif ( 'person' === $c['type'] ) {
			$who  = $names[ $c['who'] ] ?? preg_replace( '/^[ue]:/', '', $c['who'] );
			$text = $who . ' is in ' . $title( $a ) . ' and ' . $title( $b ) . ' at the same time.';
		} else {
			$text = $title( $a ) . ' holds ' . (int) ( $caps[ $a['item_id'] ?? 0 ] ?? 0 ) . ' people, more than ' . $space . '’s ' . (int) ( $spaces[ $a['space_id'] ]['capacity'] ?? 0 ) . '.';
		}
		$out[] = $c + [ 'text' => $text ];
	}
	return $out;
}

/** The presenters and accepted Panelists of each Program Item entry: entry id => names. */
function cic_expo_schedule_presenters( int $expo_id, array $entries ): array {
	[ $people, $names ] = cic_expo_schedule_people( $expo_id, array_filter( $entries, fn( $en ) => 'item' === $en['kind'] ) );
	$out                = [];
	foreach ( $people as $eid => $keys ) {
		$out[ $eid ] = array_values( array_unique( array_map( fn( $k ) => $names[ $k ] ?? '', $keys ) ) );
	}
	return $out;
}

/* ---------- The run of show and the CSV ---------- */

/**
 * PURE. The run of show's grid: 15-minute rows from the earliest entry to the latest, and for each Space (key 0 = no
 * Space) as many lanes as its overlapping entries need. Each entry gets its lane, first row and rows spanned.
 *
 * @param array $entries  Rows with id, start_ts, end_ts, space_id.
 * @param int[] $space_ids The Spaces' ids, in order.
 * @return array rows (row start times), cols (list of [ space id, lane ]), cells ([ space id, lane, row ] => entry id and span)
 */
function cic_expo_runofshow_grid( array $entries, array $space_ids ): array {
	$q = 15 * 60;
	if ( ! $entries ) {
		return [
			'rows'  => [],
			'cols'  => [],
			'cells' => [],
		];
	}
	$first = (int) floor( min( array_column( $entries, 'start_ts' ) ) / $q ) * $q;
	$last  = (int) ceil( max( array_column( $entries, 'end_ts' ) ) / $q ) * $q;
	$rows  = range( $first, max( $first, $last - $q ), $q );
	$lanes = []; // space id => list of lanes, each the row its last entry ends at
	$cells = [];
	usort( $entries, fn( $a, $b ) => $a['start_ts'] <=> $b['start_ts'] ?: $a['id'] <=> $b['id'] );
	foreach ( $entries as $en ) {
		$sp   = isset( array_flip( $space_ids )[ (int) $en['space_id'] ] ) ? (int) $en['space_id'] : 0;
		$r0   = intdiv( (int) $en['start_ts'] - $first, $q );
		$r1   = max( $r0 + 1, (int) ceil( ( (int) $en['end_ts'] - $first ) / $q ) );
		$lane = null;
		foreach ( $lanes[ $sp ] ?? [] as $i => $free ) {
			if ( $free <= $r0 ) {
				$lane = $i;
				break;
			}
		}
		if ( null === $lane ) {
			$lane = count( $lanes[ $sp ] ?? [] );
		}
		$lanes[ $sp ][ $lane ]        = $r1;
		$cells[ $sp ][ $lane ][ $r0 ] = [
			'id'   => (int) $en['id'],
			'span' => $r1 - $r0,
		];
	}
	$cols = [];
	foreach ( array_merge( $space_ids, isset( $lanes[0] ) ? [ 0 ] : [] ) as $sp ) {
		$n = max( 1, count( $lanes[ $sp ] ?? [] ) );
		for ( $i = 0; $i < $n; $i++ ) {
			$cols[] = [ (int) $sp, $i ];
		}
	}
	return [
		'rows'  => $rows,
		'cols'  => $cols,
		'cells' => $cells,
	];
}

/** The run of show: a plain printable page with the day as a grid of Spaces against time. */
function cic_expo_runofshow( int $expo_id ): void {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return;
	}
	$tz      = cic_ev_tz();
	$entries = cic_expo_timed( cic_expo_entries( $expo_id ) );
	$spaces  = cic_expo_spaces( $expo_id );
	$byid    = array_column( $entries, null, 'id' );
	$people  = cic_expo_schedule_presenters( $expo_id, $entries );
	$grid    = cic_expo_runofshow_grid( $entries, array_keys( $spaces ) );
	$review  = cic_expo_review( $expo_id );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html( 'Run of show: ' . $e['title'] ) . '</title>';
	echo '<style>body{font:13px/1.35 Arial,Helvetica,sans-serif;color:#000;background:#fff;margin:24px}h1{font-size:22px;margin:0 0 4px}p{margin:0 0 12px}table{border-collapse:collapse;width:100%;table-layout:fixed}th,td{border:1px solid #444;padding:4px 6px;text-align:left;vertical-align:top}th{background:#eee}th.t{width:70px;white-space:nowrap}td.t{white-space:nowrap;color:#333}td.e{background:#f4f4f4}.w{font-size:11px;color:#333}.f{font-weight:bold}@media print{.noprint{display:none}body{margin:0}th{background:#ddd!important}td.e{background:#f0f0f0!important}tr{page-break-inside:avoid}}</style></head><body>';
	echo '<h1>' . esc_html( $e['title'] ) . '</h1><p>' . esc_html( wp_date( 'l, F j, Y', $e['start_ts'], $tz ) . ' · ' . cic_expo_hours( $e ) . ( '' !== $e['venue'] ? ' · ' . $e['venue'] : '' ) ) . '</p>';
	echo '<p class="noprint"><button onclick="window.print()">Print</button>' . ( $review ? ' <a href="' . esc_url( cic_rev_admin_url( $review['id'], [ 'print' => 1 ] ) ) . '">The portfolio review’s own run-of-show</a>' : '' ) . '</p>';
	if ( ! $entries ) {
		echo '<p>The Expo Schedule has no entries yet.</p></body></html>';
		return;
	}
	$span = [];
	foreach ( $grid['cols'] as [ $sp ] ) {
		$span[ $sp ] = ( $span[ $sp ] ?? 0 ) + 1;
	}
	echo '<table id="expo-runofshow"><thead><tr><th class="t" scope="col">Time</th>';
	foreach ( $span as $sp => $n ) {
		echo '<th scope="col"' . ( $n > 1 ? ' colspan="' . (int) $n . '"' : '' ) . '>' . esc_html( $sp ? $spaces[ $sp ]['name'] . ( $spaces[ $sp ]['capacity'] ? ' (' . $spaces[ $sp ]['capacity'] . ')' : '' ) : 'No Space' ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	$covered = [];
	foreach ( $grid['rows'] as $ri => $ts ) {
		echo '<tr><td class="t">' . esc_html( wp_date( 'g:i a', $ts, $tz ) ) . '</td>';
		foreach ( $grid['cols'] as [ $sp, $lane ] ) {
			if ( ! empty( $covered[ $sp ][ $lane ][ $ri ] ) ) {
				continue;
			}
			$cell = $grid['cells'][ $sp ][ $lane ][ $ri ] ?? null;
			if ( ! $cell ) {
				echo '<td></td>';
				continue;
			}
			for ( $k = 1; $k < $cell['span']; $k++ ) {
				$covered[ $sp ][ $lane ][ $ri + $k ] = true;
			}
			$en  = $byid[ $cell['id'] ];
			$who = array_filter( $people[ $en['id'] ] ?? [] );
			echo '<td class="e"' . ( $cell['span'] > 1 ? ' rowspan="' . (int) $cell['span'] . '"' : '' ) . ' data-entry="' . (int) $en['id'] . '" data-space="' . esc_attr( $sp ? $spaces[ $sp ]['name'] : 'No Space' ) . '">';
			echo '<strong>' . esc_html( '' !== $en['title'] ? $en['title'] : cic_expo_entry_kind_label( $en['kind'] ) ) . '</strong>';
			echo '<div class="w">' . esc_html( wp_date( 'g:i', $en['start_ts'], $tz ) . '–' . wp_date( 'g:i a', $en['end_ts'], $tz ) ) . '</div>';
			if ( $who ) {
				echo '<div class="w">' . esc_html( implode( ', ', $who ) ) . '</div>';
			}
			echo '<div class="w">' . esc_html( cic_expo_audience_label( $en['audience'] ) ) . ( $en['fixed'] ? ' · <span class="f">Fixed</span>' : '' ) . '</div></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup
		}
		echo '</tr>';
	}
	echo '</tbody></table></body></html>';
}

add_action(
	'admin_post_cic_expo_runofshow',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_expo_runofshow' );
		$id = absint( $_GET['expo'] ?? 0 );
		if ( ! cic_expo_get( $id ) ) {
			wp_die( 'No such Expo.', 'Careers &amp; Industry', [ 'response' => 404 ] );
		}
		cic_expo_runofshow( $id );
		exit;
	}
);

/** Download CSV: one row for each Schedule Entry. Every cell goes through cic_csv_safe(). */
function cic_expo_schedule_csv( int $expo_id ): void {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return;
	}
	$tz      = cic_ev_tz();
	$entries = cic_expo_entries( $expo_id );
	$spaces  = cic_expo_spaces( $expo_id );
	$people  = cic_expo_schedule_presenters( $expo_id, $entries );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="illinois-design-expo-schedule-' . wp_date( 'Y-m-d', $e['start_ts'], $tz ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // so a spreadsheet reads it as UTF-8
	fputcsv( $out, [ 'Start', 'End', 'Space', 'Title', 'Kind', 'Audience', 'Fixed', 'Presenters' ] );
	foreach ( $entries as $en ) {
		fputcsv(
			$out,
			array_map(
				'cic_csv_safe',
				[
					$en['start_ts'] > 0 ? wp_date( 'Y-m-d H:i', $en['start_ts'], $tz ) : '',
					$en['end_ts'] > 0 ? wp_date( 'Y-m-d H:i', $en['end_ts'], $tz ) : '',
					(string) ( $spaces[ $en['space_id'] ]['name'] ?? '' ),
					$en['title'],
					cic_expo_entry_kind_label( $en['kind'] ),
					cic_expo_audience_label( $en['audience'] ),
					$en['fixed'] ? 'Yes' : 'No',
					implode( '; ', array_filter( $people[ $en['id'] ] ?? [] ) ),
				]
			)
		);
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output
}

add_action(
	'admin_post_cic_expo_schedule_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_expo_schedule_csv' );
		$id = absint( $_GET['expo'] ?? 0 );
		if ( ! cic_expo_get( $id ) ) {
			wp_die( 'No such Expo.', 'Careers &amp; Industry', [ 'response' => 404 ] );
		}
		cic_expo_schedule_csv( $id );
		exit;
	}
);
