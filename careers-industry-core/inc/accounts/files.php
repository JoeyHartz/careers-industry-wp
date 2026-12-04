<?php
/**
 * Private file storage for student resumes and portfolios.
 *
 * Files are stored outside the web root when the host allows it (the folder above WordPress, e.g. next to
 * public_html in cPanel). Otherwise they go in wp-content/uploads/cic-private, which the server is told to block.
 * A file opens only through the site, after a permission check, from a link that expires after 10 minutes,
 * and every opening is logged.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_FILE_SLOTS = [
	'resume'    => [
		'label' => 'Resume',
		'max'   => 5 * MB_IN_BYTES,
		'types' => [ 'pdf' => 'application/pdf' ],
	],
	'portfolio' => [
		'label' => 'Portfolio',
		'max'   => 25 * MB_IN_BYTES,
		'types' => [ 'pdf' => 'application/pdf' ],
	],
];

/** What a site writes into the private folder it uses (a hash of its address). */
function cic_private_dir_mark() {
	return 'careers-industry-core ' . md5( (string) get_option( 'siteurl' ) );
}
/* Sites that had a private folder before 1.26: mark and record it once. */
add_action(
	'admin_init',
	function () {
		if ( ! get_option( 'cic_private_dir_used' ) ) {
			cic_private_dir();
		}
	}
);

/** The private folder (created on first use). Define CIC_PRIVATE_DIR in wp-config.php to choose another place. */
function cic_private_dir() {
	static $dir = null;
	if ( $dir !== null ) {
		return $dir;
	}
	$cands = [];
	if ( defined( 'CIC_PRIVATE_DIR' ) ) {
		$cands[] = rtrim( CIC_PRIVATE_DIR, '/\\' );
	}
	$cands[] = dirname( untrailingslashit( ABSPATH ) ) . '/cic-private';
	$up      = wp_upload_dir( null, false );
	$cands[] = $up['basedir'] . '/cic-private';
	foreach ( $cands as $c ) {
		if ( ! is_dir( $c ) && ! @wp_mkdir_p( $c ) ) {
			@mkdir( $c, 0750, true );
		}
		if ( is_dir( $c ) ) {
			$c = untrailingslashit( wp_normalize_path( realpath( $c ) ?: $c ) ); // resolve "../" so later folders can be made
		}
		if ( is_dir( $c ) && wp_is_writable( $c ) ) {
			// Belt and braces: block web access even if this folder is inside the web root.
			if ( ! file_exists( $c . '/.htaccess' ) ) {
				@file_put_contents( $c . '/.htaccess', "Require all denied\nDeny from all\n" );
			}
			if ( ! file_exists( $c . '/index.php' ) ) {
				@file_put_contents( $c . '/index.php', "<?php // Silence.\n" );
			}
			// Mark the folder as this site's, and remember which it is: deleting the plugin with "Also delete all of its
			// data" removes only a folder carrying this mark (uninstall-wipe.php), never another site's or a shared one.
			$mark = cic_private_dir_mark();
			if ( ! file_exists( $c . '/.cic-private' ) ) {
				@file_put_contents( $c . '/.cic-private', $mark );
			}
			if ( get_option( 'cic_private_dir_used' ) !== $c && (string) @file_get_contents( $c . '/.cic-private' ) === $mark ) {
				update_option( 'cic_private_dir_used', $c, false );
			}
			return $dir = $c;
		}
	}
	return $dir = '';
}

/**
 * Whether the private folder is outside the public web root (shown on the settings screen): outside WordPress's folder
 * and outside the server's document root, which is above WordPress's folder when WordPress is installed in a subfolder.
 */
function cic_private_dir_outside_web() {
	$d = cic_private_dir();
	if ( ! $d ) {
		return false;
	}
	$d     = wp_normalize_path( $d );
	$roots = [ ABSPATH ];
	$doc   = isset( $_SERVER['DOCUMENT_ROOT'] ) ? (string) wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a path the server set, only compared
	if ( '' !== $doc ) {
		$roots[] = $doc;
	}
	foreach ( $roots as $r ) {
		$r = untrailingslashit( (string) $r );
		if ( cic_path_within( $d, wp_normalize_path( realpath( $r ) ?: $r ) ) ) {
			return false;
		}
	}
	return true;
}
/** PURE. Whether the folder $dir is the folder $root or inside it ('/' paths; a sibling whose name only starts the same isn't). */
function cic_path_within( $dir, $root ) {
	$root = rtrim( (string) $root, '/' ) . '/';
	return '/' !== $root && 0 === strpos( rtrim( (string) $dir, '/' ) . '/', $root );
}

function cic_files( $uid ) {
	return cic_umeta_arr( $uid, 'cic_files' ); }

/** Save an uploaded file ($_FILES entry) into a slot. Returns the file record or WP_Error. */
function cic_file_store( $uid, $slot, $f ) {
	if ( ! isset( CIC_FILE_SLOTS[ $slot ] ) ) {
		return new WP_Error( 'cic_file', 'Unknown file type.' );
	}
	$cfg = CIC_FILE_SLOTS[ $slot ];
	if ( empty( $f['tmp_name'] ) || ! empty( $f['error'] ) ) {
		return new WP_Error( 'cic_file', 'The upload didn’t arrive. Try again.' );
	}
	if ( (int) $f['size'] > $cfg['max'] ) {
		return new WP_Error( 'cic_file', $cfg['label'] . ' files can be up to ' . size_format( $cfg['max'] ) . '.' );
	}
	$check = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], $cfg['types'] );
	$head  = (string) @file_get_contents( $f['tmp_name'], false, null, 0, 5 );
	if ( empty( $check['ext'] ) || $head !== '%PDF-' ) {
		return new WP_Error( 'cic_file', 'Upload a PDF.' );
	}
	$dir = cic_private_dir();
	if ( ! $dir ) {
		return new WP_Error( 'cic_file', 'File storage isn’t available. Contact Industry Relations.' );
	}
	$sub = $dir . '/' . (int) $uid;
	if ( ! is_dir( $sub ) && ! wp_mkdir_p( $sub ) ) {
		@mkdir( $sub, 0750, true );
	}
	$name = $slot . '-' . bin2hex( random_bytes( 12 ) ) . '.pdf';
	if ( ! @move_uploaded_file( $f['tmp_name'], $sub . '/' . $name ) && ! @rename( $f['tmp_name'], $sub . '/' . $name ) ) {
		return new WP_Error( 'cic_file', 'The file couldn’t be saved. Try again.' );
	}
	@chmod( $sub . '/' . $name, 0640 );
	$files = cic_files( $uid );
	if ( ! empty( $files[ $slot ]['file'] ) ) {
		@unlink( $sub . '/' . basename( $files[ $slot ]['file'] ) );
	}
	$files[ $slot ] = [
		'file' => $name,
		'name' => sanitize_file_name( $f['name'] ),
		'size' => (int) $f['size'],
		'at'   => time(),
	];
	update_user_meta( $uid, 'cic_files', $files );
	cic_log( 'file_uploaded', $uid, $cfg['label'] . ': ' . $files[ $slot ]['name'] );
	return $files[ $slot ];
}

function cic_file_remove( $uid, $slot ) {
	$files = cic_files( $uid );
	if ( empty( $files[ $slot ] ) ) {
		return;
	}
	@unlink( cic_private_dir() . '/' . (int) $uid . '/' . basename( $files[ $slot ]['file'] ) );
	unset( $files[ $slot ] );
	update_user_meta( $uid, 'cic_files', $files );
	cic_log( 'file_removed', $uid, CIC_FILE_SLOTS[ $slot ]['label'] ?? $slot );
}

function cic_files_delete_all( $uid ) {
	$d = cic_private_dir();
	if ( ! $d ) {
		return;
	}
	foreach ( (array) glob( $d . '/' . (int) $uid . '/*' ) as $p ) {
		@unlink( $p );
	}
	@rmdir( $d . '/' . (int) $uid );
	delete_user_meta( $uid, 'cic_files' );
}

/** Who may open a file: its owner and Administrators (stage 2 adds people the student shares with). */
function cic_file_can_view( $viewer_id, $owner_id, $slot ) {
	if ( ! $viewer_id ) {
		return false;
	}
	if ( (int) $viewer_id === (int) $owner_id ) {
		return true;
	}
	if ( user_can( $viewer_id, 'manage_options' ) ) {
		return true;
	}
	return (bool) apply_filters( 'cic_file_can_view', false, $viewer_id, $owner_id, $slot );
}

/** A link that opens the file for the next 10 minutes. */
function cic_file_url( $owner_id, $slot ) {
	$exp = time() + 10 * MINUTE_IN_SECONDS;
	$sig = cic_sign( 'file|' . (int) $owner_id . '|' . $slot . '|' . $exp );
	return add_query_arg(
		[
			'cic_file' => (int) $owner_id,
			'slot'     => $slot,
			'e'        => $exp,
			's'        => $sig,
		],
		home_url( '/' )
	);
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['cic_file'] ) ) {
			return;
		}
		$owner = absint( $_GET['cic_file'] );
		$slot  = sanitize_key( $_GET['slot'] ?? '' );
		$exp   = absint( $_GET['e'] ?? 0 );
		$sig   = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		cic_no_store();
		$deny = function ( $code, $msg ) {
			status_header( $code );
			wp_die( esc_html( $msg ), esc_html( 'Careers & Industry' ), [ 'response' => (int) $code ] );
		};
		// A visitor without access of their own gets in only with a link another part of the site issued and vouches for (a
		// Reviewer without an account opening a booked student's portfolio: see cic_rev_portfolio_link()), signed in to an
		// account or not (Q17). It still needs the link's own signature below.
		$anon = isset( $_GET['rs'] ) && apply_filters( 'cic_file_anon_ok', false, $owner, $slot, $exp, absint( $_GET['rs'] ), sanitize_text_field( wp_unslash( $_GET['rv'] ?? '' ) ) );
		if ( ! is_user_logged_in() && ! $anon ) {
			wp_safe_redirect( add_query_arg( 'to', rawurlencode( home_url( add_query_arg( [] ) ) ), cic_signin_url() ) );
			exit; }
		if ( ! isset( CIC_FILE_SLOTS[ $slot ] ) || ! cic_verify( 'file|' . $owner . '|' . $slot . '|' . $exp, $sig ) ) {
			$deny( 403, 'This link isn’t valid.' );
		}
		if ( $exp < time() ) {
			$deny( 403, 'This link has expired. Go back and open the file again.' );
		}
		if ( ! $anon && ! cic_file_can_view( get_current_user_id(), $owner, $slot ) ) {
			$deny( 403, 'You don’t have access to this file.' );
		}
		$rec  = cic_files( $owner )[ $slot ] ?? null;
		$path = $rec ? cic_private_dir() . '/' . $owner . '/' . basename( $rec['file'] ) : '';
		if ( ! $rec || ! is_file( $path ) ) {
			$deny( 404, 'This file is no longer available.' );
		}
		if ( get_current_user_id() !== $owner ) {
			cic_log( 'file_viewed', $owner, CIC_FILE_SLOTS[ $slot ]['label'] );
		}
		header( 'Content-Type: application/pdf' );
		$fn    = preg_replace( '/[\x00-\x1F\x7F"\\\\]/', '', (string) ( $rec['name'] ?: $slot . '.pdf' ) ); // no control characters, quotes or backslashes in the header
		$ascii = preg_replace( '/[^\x20-\x7E]/', '_', $fn );
		header( 'Content-Disposition: inline; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode( $fn ) );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: private, no-store' );
		readfile( $path );
		exit;
	}
);
