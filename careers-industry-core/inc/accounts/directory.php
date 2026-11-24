<?php
/**
 * Student directory: faculty, approved partners and approved alumni see only the students who chose to share,
 * and only what each student chose (resume, portfolio, contact, profile details). They agree to the student
 * information terms first, and again when the terms change. Every profile opened, and every file opened, is logged
 * for the activity reports; students are told Industry Relations can see who viewed their profile.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_STUDENT_TERMS_VERSION = '2026-11-11';

function cic_student_terms_html() {
	$li = [
		[ 'Use it only for career purposes.', 'Use student information only to recruit, mentor, or contact students about jobs, internships, projects, events and similar opportunities.' ],
		[ 'Keep it within your organization.', 'Don’t share student information with anyone outside your organization, and share it inside only with people involved in that opportunity. Faculty keep it within the School of Art &amp; Design.' ],
		[ 'No bulk collection.', 'Don’t download, scrape, copy or export student information in bulk, or add it to other databases, mailing lists or recruiting systems, except for students who apply to or accept an opportunity with you.' ],
		[ 'No marketing.', 'Don’t use student information to advertise or sell products or services.' ],
		[ 'Respect their choices.', 'If a student stops sharing or asks you not to contact them, stop.' ],
		[ 'Keep it secure.', 'Keep your account and 2FA to yourself, and delete student information you no longer need.' ],
		[ 'Your access is logged.', 'Industry Relations records who viewed each student profile.' ],
	];
	return '<p>Students in the School of Art &amp; Design choose what to share and with whom. They share it so you can help them find work and grow as designers. In return, you agree to the following.</p><ol>'
		. implode( '', array_map( fn( $x ) => '<li><b>' . $x[0] . '</b> ' . $x[1] . '</li>', $li ) )
		. '</ol><p>If these terms are broken, Industry Relations may suspend or end your account’s access and may tell your organization.</p>';
}
function cic_student_terms_ok( $uid ) {
	return get_user_meta( $uid, 'cic_student_terms', true ) === CIC_STUDENT_TERMS_VERSION; }

/** Who may use the directory: approved faculty, partners, alumni and Administrators (who have also agreed to the terms). */
function cic_dir_viewer( $uid, $need_terms = true ) {
	if ( ! $uid || cic_user_status( $uid ) !== 'approved' || ! user_can( $uid, 'cic_directory' ) ) {
		return false;
	}
	return ! $need_terms || cic_student_terms_ok( $uid ) || user_can( $uid, 'manage_options' );
}

/** What a student shares right now (empty = not in the directory). Students who are no longer approved drop out. */
function cic_student_shares( $sid ) {
	if ( cic_user_kind( $sid ) !== 'student' ) {
		return [];
	}
	$s = cic_umeta_arr( $sid, 'cic_share' );
	return array_values( array_intersect( (array) ( $s['items'] ?? [] ), array_keys( CIC_SHARE_ITEMS ) ) );
}

/* Files: viewers can open a student's resume or portfolio only if the student shares it. */
add_filter(
	'cic_file_can_view',
	function ( $ok, $viewer, $owner, $slot ) {
		return $ok || ( cic_dir_viewer( $viewer ) && in_array( $slot, cic_student_shares( $owner ), true ) );
	},
	10,
	4
);

function cic_dir_card( $sid, $full = false ) {
	$u     = get_userdata( $sid );
	$sh    = cic_student_shares( $sid );
	$p     = cic_profile( $sid );
	$files = cic_files( $sid );
	$c     = [
		'id'       => $sid,
		'name'     => $u->display_name,
		'major'    => cic_user_major_label( $sid ),
		'majorKey' => (string) get_user_meta( $sid, 'cic_major', true ),
		'year'     => (int) get_user_meta( $sid, 'cic_grad_year', true ) ?: null,
		'shares'   => $sh,
		'about'    => in_array( 'profile', $sh, true ) ? wp_trim_words( $p['about'], 30, '…' ) : '',
	];
	// Career Interests, only when the student shares them: the names to show and the IDs the directory's filters match
	if ( in_array( 'career_interests', $sh, true ) ) {
		$ci    = cic_career_interests( $sid );
		$names = cic_ci_names( $sid );
		$c    += [
			'pathways'    => $names['pathways'],
			'industries'  => $names['industries'],
			'pathwayIds'  => $ci['pathways'],
			'industryIds' => $ci['industries'],
		];
	}
	if ( ! $full ) {
		return $c;
	}
	if ( in_array( 'profile', $sh, true ) ) {
		$c['about']      = $p['about'];
		$c['experience'] = $p['experience'];
		$c['education']  = $p['education']; }
	if ( in_array( 'portfolio', $sh, true ) ) {
		$c['portfolio'] = $p['portfolio'];
		if ( ! empty( $files['portfolio'] ) ) {
			$c['portfolioFile'] = cic_file_url( $sid, 'portfolio' );
		}
	}
	if ( in_array( 'resume', $sh, true ) && ! empty( $files['resume'] ) ) {
		$c['resume'] = cic_file_url( $sid, 'resume' );
	}
	if ( in_array( 'contact', $sh, true ) ) {
		$c['email'] = $u->user_email;
		$c['phone'] = $p['phone'];
		if ( $p['personal_email'] ) {
			$c['personalEmail'] = $p['personal_email'];
		}
	}
	return $c;
}

add_action(
	'rest_api_init',
	function () {
		$user = fn() => is_user_logged_in();
		register_rest_route(
			'ci/v1',
			'/directory/terms',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( ! cic_dir_viewer( $uid, false ) ) {
						return new WP_Error( 'cic_dir', 'Your account can’t see the student directory.', [ 'status' => 403 ] );
					}
					if ( ! $q->get_param( 'agree' ) ) {
						return cic_bad( 'Tick the box to agree.', [ 'agree' => 'Tick the box to agree.' ] );
					}
					update_user_meta( $uid, 'cic_student_terms', CIC_STUDENT_TERMS_VERSION );
					update_user_meta( $uid, 'cic_student_terms_at', time() );
					cic_log( 'student_terms', $uid, 'Version ' . CIC_STUDENT_TERMS_VERSION );
					return cic_ok( $uid );
				},
			]
		);
		register_rest_route(
			'ci/v1',
			'/directory',
			[
				'methods'             => 'GET',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( ! cic_dir_viewer( $uid ) ) {
						return new WP_Error( 'cic_dir', 'Agree to the student information terms first.', [ 'status' => 403 ] );
					}
					$ids = get_users(
						[
							'role'         => 'ci_student',
							'meta_key'     => 'cic_share',
							'meta_compare' => 'EXISTS',
							'fields'       => 'ID',
							'number'       => 2000,
						]
					);
					if ( $ids ) {
						cache_users( array_map( 'intval', $ids ) ); // every student's account and meta in two queries, not two each
					}
					$out = [];
					foreach ( $ids as $sid ) {
						if ( cic_student_shares( $sid ) ) {
									$out[] = cic_dir_card( (int) $sid );
						}
					}
					usort( $out, fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) );
					$r = new WP_REST_Response( $out, 200 );
					$r->header( 'Cache-Control', 'no-store' );
					return $r;
				},
			]
		);
		register_rest_route(
			'ci/v1',
			'/directory/(?P<id>\d+)',
			[
				'methods'             => 'GET',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( ! cic_dir_viewer( $uid ) ) {
						return new WP_Error( 'cic_dir', 'Agree to the student information terms first.', [ 'status' => 403 ] );
					}
					$sid = (int) $q['id'];
					if ( ! cic_student_shares( $sid ) ) {
						return new WP_Error( 'cic_dir', 'This student isn’t sharing their profile.', [ 'status' => 404 ] );
					}
					if ( $uid !== $sid ) {
						cic_log( 'profile_viewed', $sid, 'Viewed by ' . wp_get_current_user()->display_name . ( cic_user_org( $uid ) ? ' (' . cic_ptitle( cic_user_org( $uid ) ) . ')' : '' ) );
					}
					$r = new WP_REST_Response( cic_dir_card( $sid, true ), 200 );
					$r->header( 'Cache-Control', 'no-store' );
					return $r;
				},
			]
		);
	}
);
