<?php
/**
 * Illinois Design Expo: Table Registrations and their Representatives. Every change that reads and then writes holds
 * the Expo's lock, so two members of one organization, or two organizations after the last place in a package, can't
 * both get in. Emails go out after the lock is released.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_EXPO_EDITABLE = [ 'pending', 'confirmed', 'withdraw_req' ];
const CIC_EXPO_PAY      = [ 'none', 'invoiced', 'paid' ];

/**
 * Run $fn holding the Expo's lock. Returns what $fn returns, or cic_expo_busy (503) when the Expo stayed busy.
 *
 * @param int      $expo_id The Expo.
 * @param callable $fn      The read-then-write.
 * @return mixed
 */
function cic_expo_locked( int $expo_id, callable $fn ) {
	$lock = 'expo_' . $expo_id;
	if ( ! cic_lock( $lock, 10 ) ) {
		return new WP_Error( 'cic_expo_busy', 'Someone else is changing this Expo right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		return $fn();
	} finally {
		cic_unlock( $lock );
	}
}

/**
 * The kind of account the Expo's rules see. An account waiting for approval, declined or suspended has the Pending role
 * (kind 'pending'); it counts as the kind it had (suspended) or asked for (a new sign-up), so a pending partner hears
 * "not active yet" and a pending student or alum hears nothing about tables.
 */
function cic_expo_kind( int $uid ): string {
	$k = (string) cic_user_kind( $uid );
	if ( 'pending' !== $k ) {
		return $k;
	}
	$prev = (string) get_user_meta( $uid, 'cic_prev_role', true );
	$k    = '' !== $prev ? preg_replace( '/^ci_/', '', $prev ) : (string) get_user_meta( $uid, 'cic_req_role', true );
	return in_array( $k, [ 'student', 'faculty', 'employer', 'community', 'alumni' ], true ) ? $k : 'pending';
}

/** An alum with employer status, whatever their account's status (cic_is_alum_employer() asks only of approved alumni). */
function cic_expo_alum_employer( int $uid ): bool {
	return 'alumni' === cic_expo_kind( $uid ) && 'approved' === ( cic_emp_req( $uid )['status'] ?? '' );
}

/** Whether this person may register a table for their organization now: '' or a cic_expo_can_register() code. */
function cic_expo_can( int $uid, int $org_id, array $expo ): string {
	return cic_expo_can_register( cic_expo_kind( $uid ), (string) cic_user_status( $uid ), cic_expo_alum_employer( $uid ), $org_id, time(), cic_expo_close_ts( $expo ) );
}

/** Whether partners may still change or withdraw their registrations for this Expo: it's published and its day hasn't ended. */
function cic_expo_open_for_changes( ?array $expo ): bool {
	return $expo && 'published' === $expo['status'] && time() <= (int) $expo['end_ts'];
}

/** A Partner Organization's logo at the medium size, or ''. */
function cic_expo_org_logo( int $org_id ): string {
	$att = $org_id ? (int) get_post_meta( $org_id, '_thumbnail_id', true ) : 0;
	return $att ? (string) wp_get_attachment_image_url( $att, 'medium' ) : '';
}

/** Is this attachment the thumbnail of any other post (a ci_employer post included)? */
function cic_expo_logo_in_use( int $att, int $org_id ): bool {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key = '_thumbnail_id' AND meta_value = %d AND post_id <> %d", $att, $org_id ) ) > 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Keep an uploaded logo (a $_FILES entry) as the Partner Organization's thumbnail: PNG, JPEG or WebP, at most 2 MB, a
 * real image. The old logo is deleted if nothing else uses it.
 *
 * @return string|WP_Error The logo's URL (medium size).
 */
function cic_expo_logo_store( int $org_id, array $file ) {
	$err = (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );
	if ( UPLOAD_ERR_INI_SIZE === $err || UPLOAD_ERR_FORM_SIZE === $err ) { // over what PHP accepts
		return new WP_Error( 'cic_expo_logo_size', 'The logo must be 2 MB or smaller.', [ 'status' => 400 ] );
	}
	if ( UPLOAD_ERR_OK !== $err || empty( $file['tmp_name'] ) || ! file_exists( (string) $file['tmp_name'] ) ) {
		return new WP_Error( 'cic_expo_logo_none', 'Choose a logo to upload.', [ 'status' => 400 ] );
	}
	if ( (int) ( $file['size'] ?? 0 ) > 2 * MB_IN_BYTES || filesize( $file['tmp_name'] ) > 2 * MB_IN_BYTES ) {
		return new WP_Error( 'cic_expo_logo_size', 'The logo must be 2 MB or smaller.', [ 'status' => 400 ] );
	}
	$mimes = [
		'png'      => 'image/png',
		'jpg|jpeg' => 'image/jpeg',
		'webp'     => 'image/webp',
	];
	$type  = wp_check_filetype_and_ext( $file['tmp_name'], (string) ( $file['name'] ?? '' ), $mimes );
	if ( empty( $type['ext'] ) || empty( $type['type'] ) || ! @getimagesize( $file['tmp_name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return new WP_Error( 'cic_expo_logo_type', 'The logo must be a PNG, JPEG or WebP image.', [ 'status' => 400 ] );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$file['name'] = sanitize_file_name( pathinfo( (string) $file['name'], PATHINFO_FILENAME ) . '.' . $type['ext'] );
	$att          = media_handle_sideload(
		$file,
		$org_id, // the organization's: removing the plugin removes it with the organization
		cic_expo_org_name( $org_id ) . ' logo'
	);
	if ( is_wp_error( $att ) ) {
		return new WP_Error( 'cic_expo_logo_type', 'The logo couldn’t be saved. Use a PNG, JPEG or WebP image.', [ 'status' => 400 ] );
	}
	wp_update_post( // nobody's own upload: deleting the member who sent it keeps the organization's logo
		[
			'ID'          => $att,
			'post_author' => 0,
		]
	);
	update_post_meta( $att, 'cic_expo_logo', 1 ); // ours: the only kind of logo this route may delete later
	$old = (int) get_post_meta( $org_id, '_thumbnail_id', true );
	update_post_meta( $org_id, '_thumbnail_id', $att );
	if ( $old && $old !== (int) $att && get_post_meta( $old, 'cic_expo_logo', true ) && ! cic_expo_logo_in_use( $old, $org_id ) ) {
		wp_delete_attachment( $old, true );
	}
	return cic_expo_org_logo( $org_id );
}

/** The Representatives of one Table Registration: id, name, email, user_id. */
function cic_expo_reps( int $rid ): array {
	global $wpdb;
	$t = cic_expo_tables()['reps'];
	return array_map(
		fn( $r ) => [
			'id'      => (int) $r['id'],
			'name'    => (string) $r['name'],
			'email'   => (string) $r['email'],
			'user_id' => (int) $r['user_id'],
		],
		(array) $wpdb->get_results( $wpdb->prepare( "SELECT id, name, email, user_id FROM $t WHERE reg_id = %d ORDER BY id", $rid ), ARRAY_A ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	);
}

/** A stored Table Registration with numbers as ints, disciplines as a list, its Representatives and its package. */
function cic_expo_reg_row( array $r ): array {
	foreach ( [ 'id', 'expo_id', 'org_id', 'package_id', 'created_by' ] as $k ) {
		$r[ $k ] = (int) $r[ $k ];
	}
	$r['disciplines'] = array_values( array_filter( explode( ',', (string) $r['disciplines'] ), 'strlen' ) );
	$r['reps']        = cic_expo_reps( $r['id'] );
	$r['package']     = cic_expo_package_get( $r['package_id'] ) ?? [
		'id'     => 0,
		'name'   => '',
		'price'  => 0,
		'tables' => 1,
	];
	return $r;
}

function cic_expo_reg_get( int $id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['regs'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_reg_row( $row ) : null;
}

function cic_expo_reg_for_org( int $expo_id, int $org_id ): ?array {
	global $wpdb;
	$t   = cic_expo_tables()['regs'];
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE expo_id = %d AND org_id = %d", $expo_id, $org_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return $row ? cic_expo_reg_row( $row ) : null;
}

/** The organization's name, for the log. */
function cic_expo_org_name( int $org_id ): string {
	$o = cic_org_get( $org_id );
	return (string) ( $o['name'] ?? '' );
}

/** Replace a Table Registration's Representatives with $reps (name, email), keeping the rows (and links) of those who stay. */
function cic_expo_reps_save( int $rid, array $reps ): void {
	global $wpdb;
	$t    = cic_expo_tables()['reps'];
	$keep = [];
	foreach ( cic_expo_reps( $rid ) as $r ) {
		$keep[ strtolower( $r['email'] ) ] = $r;
	}
	$seen = [];
	foreach ( $reps as $r ) {
		$key          = strtolower( $r['email'] );
		$seen[ $key ] = true;
		if ( isset( $keep[ $key ] ) ) {
			if ( $keep[ $key ]['name'] !== $r['name'] ) {
				$wpdb->update( $t, [ 'name' => $r['name'] ], [ 'id' => $keep[ $key ]['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			}
			continue;
		}
		$u = get_user_by( 'email', $r['email'] );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			$t,
			[
				'reg_id'  => $rid,
				'user_id' => $u ? (int) $u->ID : 0,
				'name'    => $r['name'],
				'email'   => $r['email'],
				'token'   => wp_generate_password( 32, false ),
			]
		);
	}
	foreach ( $keep as $key => $r ) {
		if ( ! isset( $seen[ $key ] ) ) {
			$wpdb->delete( $t, [ 'id' => $r['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
		}
	}
}

/** The stored form of a cleaned registration's own columns. */
function cic_expo_reg_cols( array $clean ): array {
	return [
		'package_id'  => (int) $clean['package_id'],
		'looking'     => mb_substr( $clean['looking'], 0, 400 ),
		'disciplines' => implode( ',', $clean['disciplines'] ),
		'website'     => mb_substr( $clean['website'], 0, 255 ),
		'updated'     => current_time( 'mysql', true ),
	];
}

/** The form's errors as a WP_Error (400, data.fields). */
function cic_expo_invalid( array $errors ): WP_Error {
	return new WP_Error(
		'cic_expo_invalid',
		'Check the highlighted fields.',
		[
			'status' => 400,
			'fields' => $errors,
		]
	);
}

/**
 * Register a table for the person's organization at an Expo (spec points 11 and 12). An organization whose registration
 * was withdrawn registers again on the same row: it's pending again, with the new details, and nothing staff set is kept.
 *
 * @return array|WP_Error The registration.
 */
function cic_expo_reg_create( int $expo_id, int $uid, array $in ) {
	$expo = cic_expo_get( $expo_id );
	if ( ! $expo || 'published' !== $expo['status'] ) {
		return new WP_Error( 'cic_expo_none', 'There’s no Expo to register for.', [ 'status' => 404 ] );
	}
	if ( time() > $expo['end_ts'] ) {
		return new WP_Error( 'cic_expo_closed', cic_expo_can_message( 'closed' ), [ 'status' => 409 ] );
	}
	$reg = cic_expo_locked(
		$expo_id,
		function () use ( $expo, $uid, $in ) {
			global $wpdb;
			$org  = cic_user_org( $uid );
			$code = cic_expo_can( $uid, $org, $expo );
			if ( '' !== $code ) {
				return new WP_Error( 'cic_expo_' . $code, cic_expo_can_message( $code ), [ 'status' => 'closed' === $code ? 409 : 403 ] );
			}
			$was = cic_expo_reg_for_org( $expo['id'], $org );
			if ( $was && 'withdrawn' !== $was['status'] ) { // a withdrawn registration may be made again; a declined one is staff's to reopen
				return new WP_Error( 'cic_expo_exists', 'Your organization has already registered for this Expo.', [ 'status' => 409 ] );
			}
			if ( cic_expo_early_on( $expo, $org ) ) { // the early window (R13): only invited organizations register yet
				return new WP_Error( 'cic_expo_early', cic_expo_can_message( 'early', (int) ( $expo['settings']['early_to'] ?? 0 ) ), [ 'status' => 403 ] );
			}
			if ( ! isset( $in['website'] ) || '' === trim( (string) $in['website'] ) ) {
				$in['website'] = (string) get_post_meta( $org, 'cic_org_site', true ); // prefill from the organization
			}
			[ $clean, $errors ] = cic_expo_reg_clean( $in, cic_expo_packages( $expo['id'] ), cic_expo_taken( $expo['id'] ), null );
			if ( $errors ) {
				return cic_expo_invalid( $errors );
			}
			$row = cic_expo_reg_cols( $clean ) + [
				'expo_id'    => $expo['id'],
				'org_id'     => $org,
				'status'     => 'pending',
				'pay'        => 'none',
				'tbl'        => '',
				'note'       => '',
				'created_by' => $uid,
				'created'    => current_time( 'mysql', true ),
			];
			if ( $was ) { // registering again: the withdrawn row starts over, as a new registration by this member
				$rid = $was['id'];
				$wpdb->update( cic_expo_tables()['regs'], $row, [ 'id' => $rid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			} else {
				$sup = $wpdb->suppress_errors( true );
				$ok  = $wpdb->insert( cic_expo_tables()['regs'], $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				$wpdb->suppress_errors( $sup );
				if ( ! $ok ) { // the unique key (one per organization per Expo) is the last word
					return new WP_Error( 'cic_expo_exists', 'Your organization has already registered for this Expo.', [ 'status' => 409 ] );
				}
				$rid = (int) $wpdb->insert_id;
			}
			cic_expo_reps_save( $rid, $clean['reps'] );
			if ( '' !== $clean['website'] ) {
				update_post_meta( $org, 'cic_org_site', $clean['website'] );
			}
			return cic_expo_reg_get( $rid );
		}
	);
	if ( is_wp_error( $reg ) ) {
		return $reg;
	}
	cic_log( 'expo_reg_create', $uid, cic_expo_org_name( $reg['org_id'] ) );
	cic_expo_mail( 'expo_reg_received', $reg );
	cic_expo_alert( 'expo_alert_new', $reg );
	return $reg;
}

/**
 * What to tell someone who can't register: a cic_expo_can_register code, or early (the early window, R13, which ends
 * at $until).
 */
function cic_expo_can_message( string $code, int $until = 0 ): string {
	if ( 'early' === $code ) {
		return $until > 0
			? 'Until ' . wp_date( 'F j', $until, cic_ev_tz() ) . ', only organizations we invited can register. Everyone can register from then.'
			: 'For now, only organizations we invited can register.';
	}
	$m = [
		'signin'      => 'Sign in to register a table.',
		'inactive'    => 'Your account isn’t active.',
		'not_partner' => 'Table registration is for partner organizations.',
		'no_org'      => 'Your account isn’t linked to an organization yet. Contact us and we’ll set it up.',
		'closed'      => 'Table registration is closed.',
	];
	return $m[ $code ] ?? 'You can’t register a table.';
}

/**
 * Change a Table Registration: any member of its organization, while it's pending, confirmed or awaiting a withdrawal,
 * until the Expo ends. Fields not sent keep what's stored.
 *
 * @return array|WP_Error The registration.
 */
function cic_expo_reg_update( int $rid, int $uid, array $in ) {
	$reg = cic_expo_reg_get( $rid );
	if ( ! $reg ) {
		return new WP_Error( 'cic_expo_none', 'No such registration.', [ 'status' => 404 ] );
	}
	$expo = cic_expo_get( $reg['expo_id'] );
	if ( ! $expo || cic_user_org( $uid ) !== $reg['org_id'] || ! in_array( cic_expo_can( $uid, $reg['org_id'], $expo ), [ '', 'closed' ], true ) ) {
		return new WP_Error( 'cic_expo_forbidden', 'Only your organization’s members can change this registration.', [ 'status' => 403 ] );
	}
	$in  = array_intersect_key( $in, array_flip( [ 'package_id', 'looking', 'disciplines', 'website', 'reps' ] ) );
	$out = cic_expo_locked(
		$reg['expo_id'],
		function () use ( $rid, $in ) {
			global $wpdb;
			$was = cic_expo_reg_get( $rid );
			if ( ! $was ) {
				return new WP_Error( 'cic_expo_none', 'No such registration.', [ 'status' => 404 ] );
			}
			$expo = cic_expo_get( $was['expo_id'] );
			if ( ! in_array( $was['status'], CIC_EXPO_EDITABLE, true ) || ! cic_expo_open_for_changes( $expo ) ) {
				return new WP_Error( 'cic_expo_locked', 'This registration can’t be changed now.', [ 'status' => 409 ] );
			}
			$in = array_merge(
				[
					'package_id'  => $was['package_id'],
					'looking'     => $was['looking'],
					'disciplines' => $was['disciplines'],
					'website'     => $was['website'],
					'reps'        => $was['reps'],
				],
				$in
			);

			[ $clean, $errors ] = cic_expo_reg_clean( $in, cic_expo_packages( $was['expo_id'] ), cic_expo_taken( $was['expo_id'] ), $was );
			if ( $errors ) {
				return cic_expo_invalid( $errors );
			}
			$wpdb->update( cic_expo_tables()['regs'], cic_expo_reg_cols( $clean ), [ 'id' => $rid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			cic_expo_reps_save( $rid, $clean['reps'] );
			if ( '' !== $clean['website'] ) {
				update_post_meta( $was['org_id'], 'cic_org_site', $clean['website'] );
			}
			return cic_expo_reg_get( $rid );
		}
	);
	if ( ! is_wp_error( $out ) ) {
		cic_log( 'expo_reg_update', $uid, cic_expo_org_name( $out['org_id'] ) );
		cic_expo_reps_mail( $out ); // a Representative added while confirmed gets their link now
	}
	return $out;
}

/**
 * Move a Table Registration to its next status (spec point 13): staff confirm, decline, approve_withdraw,
 * refuse_withdraw or reopen; the partner withdraws. $note is staff's note for a decline or a refusal.
 *
 * @return array|WP_Error The registration.
 */
function cic_expo_reg_act( int $rid, string $action, bool $staff, string $note = '' ) {
	$reg = cic_expo_reg_get( $rid );
	if ( ! $reg ) {
		return new WP_Error( 'cic_expo_none', 'No such registration.', [ 'status' => 404 ] );
	}
	$note = trim( sanitize_textarea_field( $note ) );
	$out  = cic_expo_locked(
		$reg['expo_id'],
		function () use ( $rid, $action, $staff, $note ) {
			global $wpdb;
			$was = cic_expo_reg_get( $rid );
			if ( ! $was ) {
				return new WP_Error( 'cic_expo_none', 'No such registration.', [ 'status' => 404 ] );
			}
			if ( ! $staff && ! cic_expo_open_for_changes( cic_expo_get( $was['expo_id'] ) ) ) { // after the day, staff alone decide
				return new WP_Error( 'cic_expo_over', 'This Expo is over, so its registrations can’t be changed. Contact us if something needs fixing.', [ 'status' => 409 ] );
			}
			$next = cic_expo_reg_next( $was['status'], $action, $staff );
			if ( null === $next ) {
				return new WP_Error( 'cic_expo_bad_move', 'That can’t be done to this registration now.', [ 'status' => 409 ] );
			}
			if ( cic_expo_counts_toward_limit( $next ) && ! cic_expo_counts_toward_limit( $was['status'] ) ) {
				// back to holding a place (reopen): only if its package still has one
				$qty   = (int) ( $was['package']['qty'] ?? 0 );
				$taken = (int) ( cic_expo_taken( $was['expo_id'] )[ $was['package_id'] ] ?? 0 );
				if ( $qty > 0 && $taken >= $qty ) {
					return new WP_Error( 'cic_expo_sold_out', 'Its Sponsorship Package is sold out, so it can’t be reopened.', [ 'status' => 409 ] );
				}
			}
			$set = [
				'status'  => $next,
				'updated' => current_time( 'mysql', true ),
			];
			if ( in_array( $action, [ 'decline', 'refuse_withdraw' ], true ) ) {
				$set['note'] = $note;
			}
			$wpdb->update( cic_expo_tables()['regs'], $set, [ 'id' => $rid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
			return cic_expo_reg_get( $rid );
		}
	);
	if ( is_wp_error( $out ) ) {
		return $out;
	}
	cic_log( 'expo_reg_' . $action, get_current_user_id(), cic_expo_org_name( $out['org_id'] ) );
	$why = [ 'note' => '' !== $note ? $note : 'No reason was given.' ];
	switch ( $action ) {
		case 'confirm':
			cic_expo_mail( 'expo_reg_confirmed', $out );
			cic_expo_reps_mail( $out );
			break;
		case 'decline':
			cic_expo_mail( 'expo_reg_declined', $out, $why );
			break;
		case 'approve_withdraw':
			cic_expo_mail( 'expo_reg_withdrawn', $out );
			break;
		case 'refuse_withdraw':
			cic_expo_mail( 'expo_reg_withdraw_refused', $out, $why );
			cic_expo_reps_mail( $out ); // confirmed again: a Representative added while it waited gets their link now
			break;
		case 'withdraw':
			if ( 'withdrawn' === $out['status'] ) {
				cic_expo_mail( 'expo_reg_withdrawn', $out );
			} else {
				cic_expo_alert( 'expo_alert_withdraw', $out );
			}
			break;
	}
	return $out;
}

/** Set a Table Registration's payment: none, invoiced or paid. Emails the organization on invoiced and on paid. */
function cic_expo_reg_set_pay( int $rid, string $pay ): bool {
	$reg = in_array( $pay, CIC_EXPO_PAY, true ) ? cic_expo_reg_get( $rid ) : null;
	if ( ! $reg ) {
		return false;
	}
	$changed = cic_expo_locked(
		$reg['expo_id'],
		function () use ( $rid, $pay ) {
			global $wpdb;
			$was = cic_expo_reg_get( $rid );
			if ( ! $was ) {
				return new WP_Error( 'cic_expo_none', 'No such registration.', [ 'status' => 404 ] );
			}
			if ( $was['pay'] === $pay ) {
				return false;
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				cic_expo_tables()['regs'],
				[
					'pay'     => $pay,
					'updated' => current_time( 'mysql', true ),
				],
				[ 'id' => $rid ]
			);
			return true;
		}
	);
	if ( is_wp_error( $changed ) ) {
		return false;
	}
	if ( $changed ) {
		$reg['pay'] = $pay;
		cic_log( 'expo_reg_pay_' . $pay, get_current_user_id(), cic_expo_org_name( $reg['org_id'] ) );
		if ( 'none' !== $pay ) {
			cic_expo_mail( 'expo_reg_' . $pay, $reg );
		}
	}
	return true;
}

/**
 * Give a Table Registration its table label (up to 20 characters; '' clears it) and, when $space_id isn't null, the Space
 * its table is in (0 = none; it must be one of its Expo's Spaces), holding the Expo's lock.
 *
 * @return bool|WP_Error True when saved, false when there's no such registration, cic_expo_busy when the Expo stayed busy,
 *                       cic_expo_space when the Space isn't the Expo's.
 */
function cic_expo_reg_set_table( int $rid, string $tbl, ?int $space_id = null ) {
	$reg = cic_expo_reg_get( $rid );
	if ( ! $reg ) {
		return false;
	}
	if ( $space_id && ! isset( cic_expo_spaces( $reg['expo_id'] )[ $space_id ] ) ) {
		return new WP_Error( 'cic_expo_space', 'Choose one of this Expo’s Spaces.', [ 'status' => 400 ] );
	}
	$tbl = mb_substr( trim( sanitize_text_field( $tbl ) ), 0, 20 );
	$set = [ 'tbl' => $tbl ] + ( null === $space_id ? [] : [ 'space_id' => $space_id ] );
	$ok  = cic_expo_locked(
		$reg['expo_id'],
		function () use ( $rid, $set ) {
			global $wpdb;
			if ( ! cic_expo_reg_get( $rid ) ) {
				return false;
			}
			return false !== $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table
				cic_expo_tables()['regs'],
				$set + [ 'updated' => current_time( 'mysql', true ) ],
				[ 'id' => $rid ]
			);
		}
	);
	return is_wp_error( $ok ) ? $ok : true === $ok;
}

/** Program keys as their names. */
function cic_expo_discipline_labels( array $keys ): array {
	return array_values( array_filter( array_map( fn( $k ) => CIC_MAJORS[ $k ] ?? '', $keys ), 'strlen' ) );
}

/**
 * The Exhibitors: confirmed Table Registrations, by organization name. Table labels only when $with_tables.
 *
 * @return array[] org, logo, website, looking, disciplines (names), and tbl when asked for
 */
function cic_expo_exhibitors( int $expo_id, bool $with_tables = false ): array {
	global $wpdb;
	$t    = cic_expo_tables()['regs'];
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT org_id, website, looking, disciplines, tbl FROM $t WHERE expo_id = %d AND status = 'confirmed'", $expo_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	$out  = [];
	foreach ( $rows as $r ) {
		$e = [
			'org'         => cic_expo_org_name( (int) $r['org_id'] ),
			'logo'        => cic_expo_org_logo( (int) $r['org_id'] ),
			'website'     => (string) $r['website'],
			'looking'     => (string) $r['looking'],
			'disciplines' => cic_expo_discipline_labels( array_filter( explode( ',', (string) $r['disciplines'] ), 'strlen' ) ),
		];
		if ( $with_tables ) {
			$e['tbl'] = (string) $r['tbl'];
		}
		$out[] = $e;
	}
	usort( $out, fn( $a, $b ) => strcasecmp( $a['org'], $b['org'] ) );
	return $out;
}

/**
 * Whether this person is an Exhibitor at this Expo: an approved partner (cic_expo_can() lets them see their
 * organization's registration) whose organization's Table Registration for it is confirmed. One rule for the
 * attending students, the table labels and "Show to: Exhibitors".
 */
function cic_expo_is_exhibitor( int $uid, int $expo_id ): bool {
	$expo = $uid ? cic_expo_get( $expo_id ) : null;
	$oid  = $expo ? cic_user_org( $uid ) : 0;
	if ( ! $oid || ! in_array( cic_expo_can( $uid, $oid, $expo ), [ '', 'closed' ], true ) ) {
		return false;
	}
	$reg = cic_expo_reg_for_org( $expo_id, $oid );
	return $reg && 'confirmed' === $reg['status'];
}

/** What an organization's members see of its Table Registration. */
function cic_expo_reg_front( array $reg ): array {
	$expo = cic_expo_get( $reg['expo_id'] );
	return [
		'id'           => $reg['id'],
		'status'       => $reg['status'],
		'pay'          => $reg['pay'],
		'package_id'   => $reg['package_id'],
		'package'      => [
			'name'   => (string) $reg['package']['name'],
			'price'  => (int) $reg['package']['price'],
			'tables' => (int) $reg['package']['tables'],
		],
		'looking'      => $reg['looking'],
		'disciplines'  => $reg['disciplines'],
		'website'      => $reg['website'],
		'logo'         => cic_expo_org_logo( $reg['org_id'] ),
		'reps'         => array_map(
			fn( $r ) => [
				'id'    => $r['id'],
				'name'  => $r['name'],
				'email' => $r['email'],
			],
			$reg['reps']
		),
		'tbl'          => $reg['tbl'],
		'note'         => $reg['note'],
		'can_edit'     => in_array( $reg['status'], CIC_EXPO_EDITABLE, true ) && cic_expo_open_for_changes( $expo ),
		'can_withdraw' => in_array( $reg['status'], [ 'pending', 'confirmed' ], true ) && cic_expo_open_for_changes( $expo ),
	];
}
