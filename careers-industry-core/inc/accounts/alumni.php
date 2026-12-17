<?php
/**
 * Public alumni profiles. Alumni choose to show their profile on the Alumni page once it's complete
 * (name, program, graduation year and a photo), and switch each other detail on or off. No review needed.
 * Partner profiles are never public.
 *
 * Every Approved account can add one photo, shown on its own account page; an alum's is also the one on the
 * Alumni page. Photos are stored privately and served to the account and Administrators, and to everyone only
 * while an alum's profile is public.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_PUBLIC_FIELDS = [
	'title'     => 'Job title and company',
	'about'     => 'About you',
	'portfolio' => 'Portfolio or website link',
];
const CIC_ALUM_WAYS     = [
	'Mentoring'         => 'Mentoring students',
	'Portfolio reviews' => 'Portfolio reviews',
	'Talks'             => 'Talks and panels',
	'Hiring'            => 'Hiring',
];

function cic_public_prefs( $uid ) {
	return wp_parse_args(
		cic_umeta_arr( $uid, 'cic_public' ),
		[
			'on'        => false,
			'title'     => true,
			'about'     => true,
			'portfolio' => true,
			'ways'      => [],
		]
	);
}
function cic_photo( $uid ) {
	$p = cic_umeta_arr( $uid, 'cic_photo' );
	return ! empty( $p['file'] ) ? $p : null; }

/** What's missing before an alum can go public: '' when complete. */
function cic_alum_missing( $uid ) {
	$u = get_userdata( $uid );
	$m = [];
	if ( ! $u || trim( $u->display_name ) === '' ) {
		$m[] = 'name';
	}
	if ( ! get_user_meta( $uid, 'cic_alum_program', true ) ) {
		$m[] = 'program';
	}
	if ( ! get_user_meta( $uid, 'cic_alum_year', true ) ) {
		$m[] = 'graduation year';
	}
	if ( ! cic_photo( $uid ) ) {
		$m[] = 'photo';
	}
	return $m;
}
function cic_alum_is_public( $uid ) {
	return cic_user_kind( $uid ) === 'alumni' && cic_user_status( $uid ) === 'approved' && cic_public_prefs( $uid )['on'] && ! cic_alum_missing( $uid ); }

function cic_photo_url( $uid ) {
	$p = cic_photo( $uid );
	return $p ? add_query_arg(
		[
			'cic_photo' => $uid,
			'v'         => substr( md5( $p['file'] ), 0, 8 ),
		],
		home_url( '/' )
	) : ''; }

/** Public alumni, in the Alumni page's card format. */
function cic_alumni_public() {
	$out = [];
	foreach ( get_users(
		[
			'role'         => 'ci_alumni',
			'meta_key'     => 'cic_public',
			'meta_compare' => 'EXISTS',
			'number'       => 1000,
			'orderby'      => 'display_name',
		]
	) as $u ) {
		if ( ! cic_alum_is_public( $u->ID ) ) {
			continue;
		}
		$pr    = cic_public_prefs( $u->ID );
		$p     = cic_profile( $u->ID );
		$prog  = get_user_meta( $u->ID, 'cic_alum_program', true );
		$oid   = cic_user_org( $u->ID ); // a Member's company is the organization's name (R14)
		$co    = $oid ? cic_ptitle( $oid ) : (string) get_user_meta( $u->ID, 'cic_alum_company', true );
		$out[] = [
			'name'    => $u->display_name,
			'photo'   => cic_photo_url( $u->ID ),
			'year'    => (int) get_user_meta( $u->ID, 'cic_alum_year', true ),
			'title'   => $pr['title'] ? (string) get_user_meta( $u->ID, 'cic_title', true ) : '',
			'company' => $pr['title'] ? $co : '',
			'ways'    => array_values( array_intersect( (array) $pr['ways'], array_keys( CIC_ALUM_WAYS ) ) ),
			'majors'  => in_array( $prog, [ 'id', 'gd' ], true ) ? [ $prog ] : [],
			'about'   => $pr['about'] ? wp_trim_words( $p['about'], 45, '…' ) : '',
			'url'     => $pr['portfolio'] ? $p['portfolio'] : '',
			'account' => true,
		];
	}
	return $out;
}

/* Serve photos: public while the profile is public; always to the alum and Administrators. */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['cic_photo'] ) ) {
			return;
		}
		$uid  = absint( $_GET['cic_photo'] );
		$p    = cic_photo( $uid );
		$ok   = $p && ( cic_alum_is_public( $uid ) || get_current_user_id() === $uid || current_user_can( 'manage_options' ) );
		$path = $p ? cic_private_dir() . '/' . $uid . '/' . basename( $p['file'] ) : '';
		if ( ! $ok || ! is_file( $path ) ) {
			status_header( 404 );
			nocache_headers();
			exit; }
		header( 'Content-Type: image/jpeg' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: ' . ( cic_alum_is_public( $uid ) ? 'public, max-age=86400' : 'private, no-store' ) );
		readfile( $path );
		exit;
	}
);

/** Save an uploaded photo: checked as an image, cropped square to 600 px, re-saved as JPEG (drops camera metadata). */
function cic_photo_store( $uid, $f ) {
	if ( empty( $f['tmp_name'] ) || ! empty( $f['error'] ) ) {
		return new WP_Error( 'cic_photo', 'The upload didn’t arrive. Try again.' );
	}
	if ( (int) $f['size'] > 8 * MB_IN_BYTES ) {
		return new WP_Error( 'cic_photo', 'Photos can be up to 8 MB.' );
	}
	$info = @getimagesize( $f['tmp_name'] );
	if ( ! $info || ! in_array( $info[2], [ IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ], true ) ) {
		return new WP_Error( 'cic_photo', 'Upload a JPG, PNG or WebP image.' );
	}
	// a small file can still unpack to a huge image; the editor would need gigabytes of memory to open it
	if ( (int) $info[0] * (int) $info[1] > 40000000 ) {
		return new WP_Error( 'cic_photo', 'That image is too large. Use one under about 40 megapixels.' );
	}
	$ed = wp_get_image_editor( $f['tmp_name'] );
	if ( is_wp_error( $ed ) ) {
		return new WP_Error( 'cic_photo', 'That image couldn’t be read.' );
	}
	$s    = $ed->get_size();
	$side = min( $s['width'], $s['height'] );
	$ed->crop( (int) ( ( $s['width'] - $side ) / 2 ), (int) ( ( $s['height'] - $side ) / 2 ), $side, $side, 600, 600 );
	$ed->set_quality( 85 );
	$dir = cic_private_dir();
	if ( ! $dir ) {
		return new WP_Error( 'cic_photo', 'File storage isn’t available.' );
	}
	$sub = $dir . '/' . (int) $uid;
	if ( ! is_dir( $sub ) && ! wp_mkdir_p( $sub ) ) {
		@mkdir( $sub, 0750, true );
	}
	$name  = 'photo-' . bin2hex( random_bytes( 8 ) ) . '.jpg';
	$saved = $ed->save( $sub . '/' . $name, 'image/jpeg' );
	if ( is_wp_error( $saved ) ) {
		return new WP_Error( 'cic_photo', 'The photo couldn’t be saved.' );
	}
	$old = cic_photo( $uid );
	if ( $old ) {
		@unlink( $sub . '/' . basename( $old['file'] ) );
	}
	update_user_meta(
		$uid,
		'cic_photo',
		[
			'file' => $name,
			'at'   => time(),
		]
	);
	cic_log( 'photo_uploaded', $uid );
	if ( function_exists( 'cic_bust_site_data' ) ) {
		cic_bust_site_data();
	}
	return true;
}
function cic_photo_remove( $uid ) {
	$p = cic_photo( $uid );
	if ( ! $p ) {
		return;
	}
	@unlink( cic_private_dir() . '/' . (int) $uid . '/' . basename( $p['file'] ) );
	delete_user_meta( $uid, 'cic_photo' );
	if ( function_exists( 'cic_bust_site_data' ) ) {
		cic_bust_site_data();
	}
}
/* Anything that changes a public profile refreshes the Alumni page's cached data: a first save adds the row, a later one updates it. */
foreach ( [ 'updated_user_meta', 'added_user_meta' ] as $cic_hook ) {
	add_action(
		$cic_hook,
		function ( $mid, $uid, $key ) {
			if ( in_array( $key, [ 'cic_public', 'cic_profile', 'cic_title', 'cic_alum_company', 'cic_alum_program', 'cic_alum_year' ], true ) && function_exists( 'cic_bust_site_data' ) && cic_user_kind( $uid ) === 'alumni' ) {
				cic_bust_site_data();
			}
		},
		10,
		3
	);
}
/* A Member's company on the Alumni page is the organization's name: joining or leaving one refreshes it. */
foreach ( [ 'updated_user_meta', 'added_user_meta' ] as $cic_hook ) {
	add_action(
		$cic_hook,
		function ( $mid, $uid, $key ) {
			if ( 'cic_org' === $key && function_exists( 'cic_bust_site_data' ) && cic_user_kind( $uid ) === 'alumni' ) {
				cic_bust_site_data();
			}
		},
		10,
		3
	);
}
add_action(
	'deleted_user_meta',
	function ( $mids, $uid, $key ) {
		if ( 'cic_org' === $key && function_exists( 'cic_bust_site_data' ) ) {
			cic_bust_site_data(); // the user may already be an alum no more; a stale cache costs more than a rebuild
		}
	},
	10,
	3
);
add_action(
	'set_user_role',
	function () {
		if ( function_exists( 'cic_bust_site_data' ) ) {
			cic_bust_site_data();
		} }
);
add_action(
	'delete_user',
	function ( $uid ) {
		cic_photo_remove( $uid );
	}
);

add_action(
	'rest_api_init',
	function () {
		$user = fn() => is_user_logged_in();
		register_rest_route(
			'ci/v1',
			'/me/photo',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( cic_user_status( $uid ) !== 'approved' ) {
						return cic_bad( 'You can add a photo once Industry Relations approves your account.' );
					}
					if ( $q->get_param( 'remove' ) ) {
						cic_photo_remove( $uid );
						return cic_ok( $uid ); }
					if ( ! cic_rate_ok( 'photo', 20, HOUR_IN_SECONDS, $uid ) ) {
						return new WP_Error( 'cic_rate', 'Too many uploads. Try again later.', [ 'status' => 429 ] );
					}
					$f = $q->get_file_params()['file'] ?? null;
					$r = cic_photo_store( $uid, (array) $f );
					return is_wp_error( $r ) ? cic_bad( $r->get_error_message(), [ 'photo' => $r->get_error_message() ] ) : cic_ok( $uid );
				},
			]
		);
		register_rest_route(
			'ci/v1',
			'/me/public',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( cic_user_kind( $uid ) !== 'alumni' ) {
						return cic_bad( 'Public profiles are for alumni.' );
					}
					$on = (bool) $q->get_param( 'on' );
					if ( $on && ( $m = cic_alum_missing( $uid ) ) ) {
						return cic_bad( 'Add your ' . implode( ', ', $m ) . ' first.' );
					}
					$pr = [
						'on'   => $on,
						'ways' => array_values( array_intersect( (array) $q->get_param( 'ways' ), array_keys( CIC_ALUM_WAYS ) ) ),
					];
					foreach ( array_keys( CIC_PUBLIC_FIELDS ) as $k ) {
						$pr[ $k ] = (bool) $q->get_param( $k );
					}
					$was = cic_public_prefs( $uid )['on'];
					update_user_meta( $uid, 'cic_public', $pr );
					if ( $was !== $on ) {
						cic_log( $on ? 'public_on' : 'public_off', $uid );
					}
					if ( function_exists( 'cic_bust_site_data' ) ) {
						cic_bust_site_data();
					}
					return cic_ok( $uid );
				},
			]
		);
	}
);
