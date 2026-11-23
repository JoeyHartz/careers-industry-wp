<?php
/**
 * Illinois Design Expo: storage for Expos and their Sponsorship Packages, copying packages from last year, and the
 * public data the Expo pages draw (no people, no table labels).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_EXPO_STATUSES = [ 'draft', 'published', 'cancelled', 'past' ];

/** A stored Expo with numbers as ints and its settings decoded. */
function cic_expo_row( array $r ): array {
	$r['id']       = (int) $r['id'];
	$r['start_ts'] = (int) $r['start_ts'];
	$r['end_ts']   = (int) $r['end_ts'];
	$s             = json_decode( (string) ( $r['settings'] ?? '' ), true );
	$r['settings'] = is_array( $s ) ? $s : [];
	return $r;
}

/**
 * Forget the Expos this request remembered (cic_expo_get(), cic_expo_current()). Every write of an Expo calls it (through
 * cic_expo_front_bust()), and so does cic_expo_locked() once it holds the lock, so what is decided under the lock is read
 * from the table.
 */
function cic_expo_memo_reset(): void {
	$GLOBALS['cic_expo_memo'] = [];
}

/**
 * What the public data shows has changed: forget the cached cic_expo_front() and the Expos this request remembered.
 * Called wherever an Expo, a Table Registration, a Sponsorship Package, a Program Item or its people, a Workshop Place or
 * a logo changes; the hooks below catch the Review Event and the organizations and accounts the data names.
 */
function cic_expo_front_bust(): void {
	delete_transient( 'cic_expo_front' );
	cic_expo_memo_reset();
}

// Changed outside the Expo's tables: the Review Event (cic_ev_site_bust()), an organization's name, logo or details
// (cic_bust_site_data(), its edit screen), and an account a Program person or Exhibitor is shown by.
add_action( 'delete_transient_cic_ev_site', 'cic_expo_front_bust' );
add_action( 'delete_transient_cic_site_data', 'cic_expo_front_bust' );
add_action( 'save_post_ci_org', 'cic_expo_front_bust' );
add_action( 'set_user_role', 'cic_expo_front_bust' );
add_action( 'deleted_user', 'cic_expo_front_bust' );
foreach ( [ 'added_user_meta', 'updated_user_meta', 'deleted_user_meta' ] as $cic_hook ) {
	add_action(
		$cic_hook,
		function ( $mid, $uid, $key ) {
			if ( 'cic_org' === $key ) { // the organization a Program person is shown with
				cic_expo_front_bust();
			}
		},
		10,
		3
	);
}

/** One Expo, remembered for the rest of the request (cic_expo_memo_reset() forgets it). */
function cic_expo_get( int $id ): ?array {
	global $wpdb;
	if ( array_key_exists( $id, $GLOBALS['cic_expo_memo']['get'] ?? [] ) ) {
		return $GLOBALS['cic_expo_memo']['get'][ $id ];
	}
	$t   = cic_expo_tables()['expos'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	$out = $row ? cic_expo_row( $row ) : null;

	$GLOBALS['cic_expo_memo']['get'][ $id ] = $out;
	return $out;
}

/** Every Expo, soonest first. */
function cic_expo_all(): array {
	global $wpdb;
	$t = cic_expo_tables()['expos'];
	return array_map( 'cic_expo_row', (array) $wpdb->get_results( "SELECT * FROM $t ORDER BY start_ts, id", ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table, nothing to prepare
}

/** The Expo the pages show now (spec point 2), remembered for the rest of the request (cic_expo_memo_reset() forgets it). */
function cic_expo_current(): ?array {
	if ( ! array_key_exists( 'current', $GLOBALS['cic_expo_memo'] ?? [] ) ) {
		$GLOBALS['cic_expo_memo']['current'] = cic_expo_pick_current( cic_expo_all(), time() );
	}
	return $GLOBALS['cic_expo_memo']['current'];
}

/** When Table Registration closes for this Expo. */
function cic_expo_close_ts( array $expo ): int {
	$c = (int) ( $expo['settings']['reg_close'] ?? 0 );
	return $c > 0 ? $c : cic_expo_reg_close_default( (int) $expo['start_ts'], cic_ev_tz() );
}

/**
 * Create or change an Expo. $in: title, start_ts, end_ts, venue, address, intro, status, settings (merged over the
 * stored ones; settings.seq is kept here, not taken from $in). A new Expo gets the default registration deadline unless
 * one is given. A published Expo can't go back to draft while its Review Event has Reviewers or booked Review Sessions
 * (cic_expo_review_in_use()): staff cancel it instead.
 *
 * @return int|WP_Error The Expo's id.
 */
function cic_expo_save( array $in, int $id = 0 ) {
	global $wpdb;
	$t   = cic_expo_tables()['expos'];
	$was = $id ? cic_expo_get( $id ) : null;
	if ( $id && ! $was ) {
		return new WP_Error( 'cic_expo_none', 'No such Expo.', [ 'status' => 404 ] );
	}
	$start  = (int) ( $in['start_ts'] ?? ( $was['start_ts'] ?? 0 ) );
	$end    = (int) ( $in['end_ts'] ?? ( $was['end_ts'] ?? 0 ) );
	$status = (string) ( $in['status'] ?? ( $was['status'] ?? 'draft' ) );
	$errors = [];
	if ( $start <= 0 ) {
		$errors['start_ts'] = 'Give the Expo a date and start time.';
	}
	if ( $end < $start ) {
		$errors['end_ts'] = 'The Expo must end after it starts.';
	}
	if ( ! in_array( $status, CIC_EXPO_STATUSES, true ) ) {
		$errors['status'] = 'Choose a status.';
	} elseif ( $was && 'published' === $was['status'] && 'draft' === $status && function_exists( 'cic_expo_review_in_use' ) && cic_expo_review_in_use( $id ) ) {
		$errors['status'] = 'Its portfolio review has Reviewers or booked Review Sessions, so the Expo can’t go back to draft. Cancel the Expo instead.';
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
	$title = trim( sanitize_text_field( (string) ( $in['title'] ?? ( $was['title'] ?? '' ) ) ) );
	if ( '' === $title ) {
		$title = 'Illinois Design Expo ' . wp_date( 'Y', $start, cic_ev_tz() );
	}
	$settings = array_merge( $was['settings'] ?? [], is_array( $in['settings'] ?? null ) ? $in['settings'] : [] );
	if ( ! $was && empty( $settings['reg_close'] ) ) {
		$settings['reg_close'] = cic_expo_reg_close_default( $start, cic_ev_tz() );
	}
	if ( isset( $settings['reg_close'] ) ) {
		$settings['reg_close'] = (int) $settings['reg_close'];
	}
	if ( isset( $settings['signup_close'] ) ) {
		$settings['signup_close'] = (int) $settings['signup_close'];
	}
	if ( isset( $settings['pitch_close'] ) ) {
		$settings['pitch_close'] = (int) $settings['pitch_close'];
	}
	// the calendar files' SEQUENCE: one higher each time the day or hours change, so a calendar keeps the latest
	$settings['seq'] = max( 0, (int) ( $was['settings']['seq'] ?? 0 ) ) + ( $was && ( $start !== $was['start_ts'] || $end !== $was['end_ts'] ) ? 1 : 0 );
	$now             = current_time( 'mysql', true );
	$row             = [
		'title'    => mb_substr( $title, 0, 190 ),
		'start_ts' => $start,
		'end_ts'   => $end,
		'venue'    => mb_substr( sanitize_text_field( (string) ( $in['venue'] ?? ( $was['venue'] ?? '' ) ) ), 0, 190 ),
		'address'  => mb_substr( sanitize_text_field( (string) ( $in['address'] ?? ( $was['address'] ?? '' ) ) ), 0, 255 ),
		'intro'    => sanitize_textarea_field( (string) ( $in['intro'] ?? ( $was['intro'] ?? '' ) ) ),
		'status'   => $status,
		'settings' => wp_json_encode( $settings ),
		'updated'  => $now,
	];
	if ( $was ) {
		if ( false === $wpdb->update( $t, $row, [ 'id' => $id ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			return new WP_Error( 'cic_expo_db', 'The Expo couldn’t be saved.', [ 'status' => 500 ] );
		}
		cic_expo_front_bust();
		return $id;
	}
	$row['created'] = $now;
	if ( ! $wpdb->insert( $t, $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		return new WP_Error( 'cic_expo_db', 'The Expo couldn’t be saved.', [ 'status' => 500 ] );
	}
	cic_expo_front_bust();
	return (int) $wpdb->insert_id;
}

/** A stored Sponsorship Package with numbers as ints. */
function cic_expo_pkg_row( array $r ): array {
	foreach ( [ 'id', 'expo_id', 'price', 'tables', 'qty', 'sort', 'active' ] as $k ) {
		$r[ $k ] = (int) $r[ $k ];
	}
	return $r;
}

/** One Expo's Sponsorship Packages, keyed by id, in their order. */
function cic_expo_packages( int $expo_id, bool $active_only = false ): array {
	global $wpdb;
	$t    = cic_expo_tables()['packages'];
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d" . ( $active_only ? ' AND active = 1' : '' ) . ' ORDER BY sort, id', $expo_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- own table
	$out  = [];
	foreach ( $rows as $r ) {
		$r               = cic_expo_pkg_row( $r );
		$out[ $r['id'] ] = $r;
	}
	return $out;
}

function cic_expo_package_get( int $id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['packages'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_pkg_row( $row ) : null;
}

/**
 * Create or change a Sponsorship Package. $in: name, price, benefits (text, one per line), tables, qty (0 = no limit),
 * sort, active.
 *
 * @return int|WP_Error The package's id.
 */
function cic_expo_package_save( int $expo_id, array $in, int $id = 0 ) {
	global $wpdb;
	$t   = cic_expo_tables()['packages'];
	$was = $id ? cic_expo_package_get( $id ) : null;
	if ( ( $id && ( ! $was || $was['expo_id'] !== $expo_id ) ) || ! cic_expo_get( $expo_id ) ) {
		return new WP_Error( 'cic_expo_none', 'No such Sponsorship Package.', [ 'status' => 404 ] );
	}
	$in    += $was ?? [];
	$name   = mb_substr( trim( sanitize_text_field( (string) ( $in['name'] ?? '' ) ) ), 0, 120 );
	$errors = [];
	if ( '' === $name ) {
		$errors['name'] = 'Give the package a name.';
	}
	$num = function ( $k, $min, $def ) use ( $in, &$errors ) {
		$v = $in[ $k ] ?? $def;
		if ( ! is_numeric( $v ) || (int) $v != $v || (int) $v < $min ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- "2.5" is not a whole number
			$errors[ $k ] = 'Use a whole number of at least ' . $min . '.';
			return $min;
		}
		return (int) $v;
	};
	$row = [
		'expo_id'  => $expo_id,
		'name'     => $name,
		'price'    => $num( 'price', 0, 0 ),
		'benefits' => sanitize_textarea_field( (string) ( $in['benefits'] ?? '' ) ),
		'tables'   => $num( 'tables', 1, 1 ),
		'qty'      => $num( 'qty', 0, 0 ),
		'sort'     => (int) ( $in['sort'] ?? 0 ),
		'active'   => empty( $in['active'] ) && array_key_exists( 'active', $in ) ? 0 : 1,
	];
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
	if ( $was ) {
		if ( false === $wpdb->update( $t, $row, [ 'id' => $id ] ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			return new WP_Error( 'cic_expo_db', 'The package couldn’t be saved.', [ 'status' => 500 ] );
		}
		cic_expo_front_bust();
		return $id;
	}
	if ( ! $wpdb->insert( $t, $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		return new WP_Error( 'cic_expo_db', 'The package couldn’t be saved.', [ 'status' => 500 ] );
	}
	cic_expo_front_bust();
	return (int) $wpdb->insert_id;
}

/**
 * Delete a Sponsorship Package no Table Registration uses (one that's used is deactivated instead). Holds the Expo's
 * lock, so a registration made at the same moment can't be left with no package.
 *
 * @return bool|WP_Error True when deleted, false when it's in use or not found, cic_expo_busy when the Expo stayed busy.
 */
function cic_expo_package_delete( int $id ) {
	$pkg = cic_expo_package_get( $id );
	if ( ! $pkg ) {
		return false;
	}
	$ok = cic_expo_locked(
		$pkg['expo_id'],
		function () use ( $id, $pkg ) {
			global $wpdb;
			$t = cic_expo_tables();
			if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['regs']} WHERE expo_id = %d AND package_id = %d", $pkg['expo_id'], $id ) ) > 0 ) { // the package's own Expo: the expo_org key finds its rows // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
				return false;
			}
			return (bool) $wpdb->delete( $t['packages'], [ 'id' => $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		}
	);
	if ( true === $ok ) {
		cic_expo_front_bust();
	}
	return is_wp_error( $ok ) ? $ok : true === $ok;
}

/** Copy one Expo's Sponsorship Packages to another (spec point 6). Returns how many were copied. */
function cic_expo_copy_packages( int $from, int $to ): int {
	$n = 0;
	foreach ( cic_expo_packages( $from ) as $p ) {
		unset( $p['id'], $p['expo_id'] );
		if ( ! is_wp_error( cic_expo_package_save( $to, $p ) ) ) {
			++$n;
		}
	}
	return $n;
}

/** How many Table Registrations hold a place in each package: package_id => count. */
function cic_expo_taken( int $expo_id ): array {
	global $wpdb;
	$t    = cic_expo_tables()['regs'];
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT package_id, status, COUNT(*) AS n FROM $t WHERE expo_id = %d GROUP BY package_id, status", $expo_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	$out  = [];
	foreach ( $rows as $r ) {
		if ( cic_expo_counts_toward_limit( (string) $r['status'] ) ) {
			$pid         = (int) $r['package_id'];
			$out[ $pid ] = ( $out[ $pid ] ?? 0 ) + (int) $r['n'];
		}
	}
	return $out;
}

/**
 * The public data for the Expo pages (CI.expo and GET /expo): no table labels, and of people only the Program's shown
 * presenters and Panelists by name and organization. Null when there's no Expo. Kept in the transient cic_expo_front
 * until cic_expo_front_bust() or cic_expo_front_ttl(): only for showing. What decides a registration or a Workshop Place
 * reads the tables under the Expo's lock.
 */
function cic_expo_front(): ?array {
	$hit = get_transient( 'cic_expo_front' );
	if ( is_array( $hit ) && array_key_exists( 'front', $hit ) ) {
		return $hit['front'];
	}
	$now   = time();
	$all   = cic_expo_all();
	$front = cic_expo_front_build( cic_expo_pick_current( $all, $now ) );
	set_transient( 'cic_expo_front', [ 'front' => $front ], cic_expo_front_ttl( $all, $now ) );
	return $front;
}

/** cic_expo_front() built from the tables, for the current Expo $e. */
function cic_expo_front_build( ?array $e ): ?array {
	if ( ! $e ) {
		return null;
	}
	$taken = cic_expo_taken( $e['id'] );
	$past  = 'published' !== $e['status'] || time() > $e['end_ts']; // a past Expo lists no Exhibitors (spec point 2)
	$pkgs  = [];
	foreach ( cic_expo_packages( $e['id'], true ) as $p ) {
		$pkgs[] = [
			'id'       => $p['id'],
			'name'     => $p['name'],
			'price'    => $p['price'],
			'benefits' => array_values( array_filter( array_map( 'trim', explode( "\n", (string) $p['benefits'] ) ), 'strlen' ) ),
			'tables'   => $p['tables'],
			'left'     => cic_expo_pkg_left( $p, (int) ( $taken[ $p['id'] ] ?? 0 ) ),
		];
	}
	return [
		'id'           => $e['id'],
		'title'        => $e['title'],
		'start'        => $e['start_ts'],
		'end'          => $e['end_ts'],
		'venue'        => $e['venue'],
		'address'      => $e['address'],
		'intro'        => $e['intro'],
		'status'       => $e['status'],
		'reg_close'    => cic_expo_close_ts( $e ),
		'signup_close' => cic_expo_signup_close_ts( $e ),
		'pitch_close'  => cic_expo_pitch_close_ts( $e ),
		'review'       => cic_expo_review_front( $e['id'] ), // the Expo's Review Event as { url, title } while it's listed, else null
		'packages'     => $pkgs,
		'exhibitors'   => $past ? [] : cic_expo_exhibitors( $e['id'] ),
		'program'      => cic_expo_program_front( $e['id'] ), // published Program Items and their shown people: no times, Spaces or emails
	];
}
