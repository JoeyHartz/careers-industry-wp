<?php
/**
 * REST endpoints for the account page (namespace ci/v1). All need a signed-in user and the site's REST nonce.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The account page's tabs for a person, in order: [ hash, label ]. The header's account menu and the account page
 * both use this list, so they always match what the person can see.
 */
function cic_account_tabs( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return [];
	}
	$k  = cic_user_kind( $u );
	$st = cic_user_status( $u );
	if ( $k === 'pending' ) {
		return [ [ '', 'Your account' ] ];
	}
	if ( $k === 'admin' ) {
		return [ [ '', 'Overview' ], [ 'review', 'To review' ], [ 'advising', 'Advising & inquiries' ], [ 'events', 'Event sign-ups' ], [ 'students', 'Students' ], [ 'tools', 'Shortcuts' ] ];
	}
	$can  = fn( $f ) => function_exists( 'cic_can' ) && cic_can( $uid, $f );
	$inv  = function_exists( 'cic_invite_roles_for' ) ? cic_invite_roles_for( $uid ) : [];
	$prop = $can( 'event' ) || $can( 'idea' ) || $can( 'project' );
	$t    = [ [ '', 'Overview' ] ];
	if ( $k === 'student' ) {
		$t[] = [ 'profile', 'Profile' ];
		if ( $can( 'track' ) ) {
			array_push( $t, [ 'saved', 'Saved jobs' ], [ 'apps', 'Applications' ] );
		}
		if ( $can( 'job' ) ) {
			$t[] = [ 'jobs', 'Jobs' ];
		}
		if ( $prop ) {
			$t[] = [ 'proposals', 'Proposals' ];
		}
		if ( $can( 'events' ) ) {
			$t[] = [ 'events', 'Events' ];
		}
		if ( $inv ) {
			$t[] = [ 'invite', 'Invite' ];
		}
		if ( function_exists( 'cic_rev_student_sessions' ) && cic_rev_student_sessions( $uid ) ) {
			$t[] = [ 'reviews', 'Portfolio reviews' ];
		}
		$t[] = [ 'advising', 'Advising' ]; // students book career advising; inquiries aren't for them
		return $t;
	}
	if ( $k === 'alumni' ) {
		$t[] = [ 'profile', 'Profile' ];
	}
	if ( $k === 'employer' || $k === 'community' || ( $k === 'alumni' && function_exists( 'cic_user_org' ) && cic_user_org( $uid ) ) ) {
		$t[] = [ 'org', 'Organization' ];
	}
	if ( $st === 'approved' && user_can( $uid, 'cic_directory' ) ) {
		$t[] = [ 'students', 'Students' ];
	}
	if ( $can( 'track' ) ) {
		array_push( $t, [ 'saved', 'Saved jobs' ], [ 'apps', 'Applications' ] );
	}
	if ( $can( 'job' ) ) {
		$t[] = [ 'jobs', 'Jobs' ];
	}
	if ( $prop ) {
		$t[] = [ 'proposals', $k === 'faculty' ? 'Submit events' : 'Proposals' ];
	}
	if ( $can( 'events' ) ) {
		$t[] = [ 'events', 'Events' ];
	}
	if ( $inv ) {
		$t[] = [ 'invite', 'Invite' ];
	}
	if ( function_exists( 'cic_rev_reviewing' ) && cic_rev_account_ok( $uid ) && cic_rev_reviewing( $uid ) ) {
		$t[] = [ 'reviews', 'Portfolio reviews' ];
	}
	if ( 'faculty' !== $k ) { // faculty neither send inquiries nor book meetings
		$t[] = [ 'advising', in_array( $k, CIC_MEETING_KINDS, true ) ? 'Meetings & inquiries' : 'Inquiries' ];
	}
	if ( $k !== 'alumni' ) {
		$t[] = [ 'profile', $k === 'faculty' ? 'Profile' : 'Your details' ];
	}
	if ( function_exists( 'cic_is_external' ) && cic_is_external( $u ) ) {
		$t[] = [ 'security', 'Security' ];
	}
	return $t;
}

/**
 * cic_account_tabs( $uid ), worked out once per account while a page is drawn: the header's account menu and the Site
 * tour (cic_site_tour_front()) both need it, and it costs several queries. REST answers (cic_me_data()) call
 * cic_account_tabs() itself, since a REST call can change the tabs mid-request.
 */
function cic_account_tabs_page( int $uid ): array {
	static $memo = [];
	if ( ! array_key_exists( $uid, $memo ) ) {
		$memo[ $uid ] = cic_account_tabs( $uid );
	}
	return $memo[ $uid ];
}

function cic_me_data( $uid ) {
	$u      = get_userdata( $uid );
	$kind   = cic_user_kind( $u );
	$status = cic_user_status( $u );
	$files  = [];
	foreach ( cic_files( $uid ) as $slot => $f ) {
		if ( isset( CIC_FILE_SLOTS[ $slot ] ) ) {
			$files[ $slot ] = [
				'name' => $f['name'],
				'size' => (int) $f['size'],
				'at'   => (int) $f['at'],
				'url'  => cic_file_url( $uid, $slot ),
			];
		}
	}
	$share = cic_umeta_arr( $uid, 'cic_share' );
	return [
		'tabs'            => array_map( fn( $x ) => [ $x[0] === '' ? 'overview' : $x[0], $x[1] ], cic_account_tabs( $uid ) ),
		'user'            => [
			'id'             => $uid,
			'name'           => $u->display_name,
			'first'          => $u->first_name ?: explode( ' ', (string) $u->display_name )[0],
			'last'           => $u->last_name,
			'email'          => $u->user_email,
			'netid'          => cic_user_netid( $u ),
			'kind'           => $kind,
			'status'         => $status,
			'photo'          => function_exists( 'cic_photo_url' ) ? cic_photo_url( $uid ) : '',
			'requestedRole'  => get_user_meta( $uid, 'cic_req_role', true ) ?: '',
			'major'          => get_user_meta( $uid, 'cic_major', true ) ?: '',
			'majorOther'     => get_user_meta( $uid, 'cic_major_other', true ) ?: '',
			'majorLabel'     => cic_user_major_label( $uid ),
			'gradYear'       => (int) get_user_meta( $uid, 'cic_grad_year', true ) ?: null,
			'onboarded'      => (bool) get_user_meta( $uid, 'cic_onboarded', true ),
			'needsAgreement' => $kind !== 'admin' && cic_user_needs_agreement( $uid ),
			'note'           => (string) get_user_meta( $uid, 'cic_decision_note', true ),
			'senior'         => cic_is_senior( $uid ),
			'seniorBanner'   => cic_is_senior( $uid ) && (int) wp_date( 'n' ) >= 1,
			'external'       => function_exists( 'cic_is_external' ) && cic_is_external( $u ),
			'twofa'          => function_exists( 'cic_2fa_method' ) ? cic_2fa_method( $uid ) : '',
			'title'          => (string) get_user_meta( $uid, 'cic_title', true ),
			'company'        => cic_user_org( $uid ) ? cic_ptitle( cic_user_org( $uid ) ) : (string) get_user_meta( $uid, 'cic_alum_company', true ),
			'companyLocked'  => (bool) cic_user_org( $uid ),
			'program'        => (string) get_user_meta( $uid, 'cic_alum_program', true ),
			'alumYear'       => (int) get_user_meta( $uid, 'cic_alum_year', true ) ?: null,
			'orgName'        => (string) get_user_meta( $uid, 'cic_org_name', true ),
			'expoInvites'    => ! function_exists( 'cic_expo_invites_on' ) || cic_expo_invites_on( $uid ),
			'requestedLabel' => defined( 'CIC_EXT_ROLES' ) ? ( CIC_EXT_ROLES[ get_user_meta( $uid, 'cic_req_role', true ) ] ?? '' ) : '',
		],
		'profile'         => cic_profile( $uid ) + [ 'personal_email_ok' => cic_pemail_confirmed( $uid ) ],
		'files'           => (object) $files,
		'share'           => [
			'items' => array_values( (array) ( $share['items'] ?? [] ) ),
			'at'    => (int) ( $share['at'] ?? 0 ),
		],
		// Career Interests: the student's own (null for anyone who has none to change), and what there is to pick from
		'careerInterests' => cic_ci_can_edit( $uid ) ? cic_career_interests( $uid ) + [
			'asked'   => (bool) get_user_meta( $uid, 'cic_ci_asked', true ),
			'canEdit' => true,
		] : null,
		'ciOptions'       => cic_ci_options(),
		'saved'           => array_values( cic_umeta_arr( $uid, 'cic_saved' ) ),
		'apps'            => array_values( cic_umeta_arr( $uid, 'cic_apps' ) ),
		'signups'         => cic_signup_list( $uid ),
		'advising'        => cic_me_advising( $u ),
		'inquiries'       => cic_me_inquiries( $u ),
		'events'          => user_can( $uid, 'cic_events' ) || $kind === 'admin' ? cic_me_open_events( $uid ) : [],
		'reviews'         => [
			'reviewing' => function_exists( 'cic_rev_reviewing' ) && cic_rev_account_ok( $uid ) ? cic_rev_reviewing( $uid ) : [],
			'sessions'  => function_exists( 'cic_rev_student_sessions' ) && 'student' === $kind ? cic_rev_student_sessions( $uid ) : [],
		],
		'advTopics'       => function_exists( 'cic_adv_topics' ) ? cic_adv_topics() : [],
		'can'             => function_exists( 'cic_can_submit' ) ? [
			'job'       => cic_can_submit( $uid, 'job' ),
			'event'     => cic_can_submit( $uid, 'event' ),
			'idea'      => cic_can_submit( $uid, 'idea' ),
			'project'   => cic_can_submit( $uid, 'project' ),
			'track'     => cic_can( $uid, 'track' ),
			'events'    => cic_can( $uid, 'events' ),
			'directory' => $status === 'approved' && user_can( $uid, 'cic_directory' ),
			'invite'    => function_exists( 'cic_invite_roles_for' ) ? cic_invite_roles_for( $uid ) : [],
		] : [],
		'org'             => function_exists( 'cic_org_front' ) ? cic_org_front( $uid ) : null,
		'jobs'            => function_exists( 'cic_subs_for' ) && ( cic_can_submit( $uid, 'job' ) || cic_user_org( $uid ) ) ? cic_subs_for( $uid, 'ci_job_sub' ) : [],
		'proposals'       => function_exists( 'cic_subs_for' ) && user_can( $uid, 'cic_propose' ) ? cic_subs_for( $uid, 'ci_proposal' ) : [],
		'invites'         => function_exists( 'cic_invites_by' ) && user_can( $uid, 'cic_invite' ) ? cic_invites_by( $uid ) : [],
		'alumni'          => $kind === 'alumni' && function_exists( 'cic_public_prefs' ) ? [
			'photo'     => cic_photo_url( $uid ),
			'public'    => cic_public_prefs( $uid ),
			'missing'   => cic_alum_missing( $uid ),
			'isPublic'  => cic_alum_is_public( $uid ),
			'fields'    => CIC_PUBLIC_FIELDS,
			'ways'      => CIC_ALUM_WAYS,
			'page'      => function_exists( 'ci_page_url' ) ? ci_page_url( 'alumni' ) : home_url( '/alumni/' ),
			'converted' => (bool) get_user_meta( $uid, 'cic_converted', true ),
		] : null,
		'empReq'          => function_exists( 'cic_emp_req' ) && $kind === 'alumni' ? ( cic_emp_req( $uid ) ?: null ) : null,
		'studentTerms'    => function_exists( 'cic_student_terms_ok' ) ? [
			'agreed' => cic_student_terms_ok( $uid ),
			'html'   => cic_student_terms_html(),
		] : null,
		'opts'            => defined( 'CIC_JOB_PROGRAMS' ) ? [
			'programs'  => CIC_JOB_PROGRAMS,
			'types'     => CIC_JOB_TYPES,
			'regions'   => CIC_JOB_REGIONS,
			'kinds'     => CIC_PROP_KINDS,
			'subLabels' => CIC_SUB_LABELS,
			'majors'    => CIC_ACCT_MAJORS,
		] : null,
		'shareItems'      => CIC_SHARE_ITEMS,
		'fileSlots'       => array_map(
			fn( $s ) => [
				'label' => $s['label'],
				'max'   => $s['max'],
			],
			CIC_FILE_SLOTS
		),
		'privacy'         => cic_policy_url( 'privacy' ),
		'terms'           => cic_policy_url( 'terms' ),
	];
}

/** Advising requests made while signed in, or with the account's email. */
function cic_me_advising( $u ) {
	if ( ! post_type_exists( 'ci_adv_request' ) ) {
		return [];
	}
	$ids = get_posts(
		[
			'post_type'   => 'ci_adv_request',
			'post_status' => 'any',
			'numberposts' => 50,
			'fields'      => 'ids',
			'meta_query'  => cic_email_verified( $u ) ? [
				'relation' => 'OR',
				[
					'key'   => 'ci_user',
					'value' => $u->ID,
				],
				[
					'key'   => 'ci_email',
					'value' => $u->user_email,
				],
			] : [
				[
					'key'   => 'ci_user',
					'value' => $u->ID,
				],
			],
		]
	);
	$out = [];
	foreach ( $ids as $id ) {
		$r = cic_adv_req( $id );
		if ( ! $r ) {
			continue;
		}
		$future = $r['start'] > time();
		$open   = $future && in_array( $r['status'], [ 'pending', 'confirmed' ], true );
		$out[]  = [
			'id'        => $id,
			'type'      => $r['type'],
			'org'       => $r['org'],
			'when'      => cic_adv_when( $r ),
			'start'     => $r['start'],
			'status'    => $r['status'],
			'topic'     => $r['topic'],
			'format'    => $r['format'],
			'reply'     => $r['reply'],
			'notes'     => $r['notes'],
			'future'    => $future,
			'canChange' => $open,
		];
	}
	usort( $out, fn( $a, $b ) => $b['start'] <=> $a['start'] );
	return $out;
}

/** Contact form inquiries sent while signed in, or from the account's email. */
function cic_me_inquiries( $u ) {
	if ( function_exists( 'cic_inquiry_allowed' ) && ! cic_inquiry_allowed( $u->ID ) ) {
		return []; // students don't see or manage inquiries
	}
	$ids = get_posts(
		[
			'post_type'   => 'ci_inquiry',
			'post_status' => 'any',
			'numberposts' => 50,
			'fields'      => 'ids',
			'meta_query'  => cic_email_verified( $u ) ? [
				'relation' => 'OR',
				[
					'key'   => 'ci_user',
					'value' => $u->ID,
				],
				[
					'key'   => 'ci_email',
					'value' => $u->user_email,
				],
			] : [
				[
					'key'   => 'ci_user',
					'value' => $u->ID,
				],
			],
		]
	);
	$out = [];
	foreach ( $ids as $id ) {
		$p     = get_post( $id );
		$msg   = trim( (string) preg_replace( '/^.*?\n\n/s', '', (string) $p->post_content, 1 ) );
		$msg   = trim( (string) preg_replace( '/\n*-{3} Follow-up .*$/s', '', $msg ) ); // follow-ups are listed separately
		$out[] = [
			'id'        => $id,
			'interest'  => get_post_meta( $id, 'ci_interest', true ) ?: strtok( $p->post_title, ':' ),
			'date'      => get_post_time( 'U', true, $p ),
			'message'   => $msg,
			'followups' => array_values(
				array_map(
					fn( $f ) => [
						'at'  => (int) ( $f['at'] ?? 0 ),
						'msg' => (string) ( $f['msg'] ?? '' ),
					],
					(array) ( get_post_meta( $id, 'ci_followups', true ) ?: [] )
				)
			),
		];
	}
	usort( $out, fn( $a, $b ) => $b['date'] <=> $a['date'] );
	return $out;
}

function cic_rest_user() {
	return function ( WP_REST_Request $r ) {
		return is_user_logged_in() ? true : new WP_Error( 'rest_forbidden', 'Sign in first.', [ 'status' => 401 ] );
	};
}
function cic_ok( $uid ) {
	return new WP_REST_Response( cic_me_data( $uid ), 200 ); }
function cic_bad( $msg, $fields = [] ) {
	return new WP_Error(
		'cic_invalid',
		$msg,
		[
			'status' => 400,
			'fields' => (object) $fields,
		]
	); }

add_action(
	'rest_api_init',
	function () {
		$ns = 'ci/v1';
		register_rest_route(
			$ns,
			'/me',
			[
				'methods'             => 'GET',
				'permission_callback' => cic_rest_user(),
				'callback'            => function () {
					$r = cic_ok( get_current_user_id() );
					$r->header( 'Cache-Control', 'no-store' );
					return $r;
				},
			]
		);

		/* First sign-in: choose a role (students add major and graduation year) and agree to the policies. */
		register_rest_route(
			$ns,
			'/me/onboard',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$kind = cic_user_kind( $uid );
					if ( $kind !== 'pending' ) {
						return cic_bad( 'Your account is already set up.' );
					}
					// partners and alumni chose their kind of account when they joined; this is the NetID first sign-in
					if ( function_exists( 'cic_is_external' ) && cic_is_external( $uid ) ) {
						return cic_bad( 'Your account is waiting for Industry Relations to approve it as the kind you asked for when you joined.' );
					}
					// suspended and removed accounts also sit in the Pending role; they can't put themselves back in the queue
					if ( ! in_array( (string) get_user_meta( $uid, 'cic_status', true ), [ '', 'pending', 'declined' ], true ) ) {
						return cic_bad( 'Your account is on hold. Contact the Careers & Industry office.' );
					}
					$role  = sanitize_key( (string) $q->get_param( 'role' ) );
					$major = sanitize_key( (string) $q->get_param( 'major' ) );
					$other = sanitize_text_field( (string) $q->get_param( 'majorOther' ) );
					$year  = (int) $q->get_param( 'gradYear' );
					$now   = (int) wp_date( 'Y' );
					$errs  = [];
					if ( ! in_array( $role, [ 'student', 'faculty' ], true ) ) {
						$errs['role'] = 'Choose Student or Faculty.';
					}
					if ( $role === 'student' ) {
						if ( ! isset( CIC_ACCT_MAJORS[ $major ] ) ) {
							$errs['major'] = 'Choose your major.';
						} elseif ( $major === 'other' && $other === '' ) {
							$errs['majorOther'] = 'Type your major.';
						}
						if ( $year < $now - 1 || $year > $now + 7 ) {
							$errs['gradYear'] = 'Choose your expected graduation year.';
						}
					}
					if ( cic_user_needs_agreement( $uid ) && ! $q->get_param( 'agree' ) ) {
						$errs['agree'] = 'Agree to the privacy notice and terms of use to continue.';
					}
					if ( $errs ) {
						return cic_bad( 'Check the highlighted fields.', $errs );
					}
					update_user_meta( $uid, 'cic_req_role', $role );
					if ( $role === 'student' ) {
						update_user_meta( $uid, 'cic_major', $major );
						update_user_meta( $uid, 'cic_major_other', $major === 'other' ? $other : '' );
						update_user_meta( $uid, 'cic_grad_year', $year );
					} else {
						delete_user_meta( $uid, 'cic_major' );
						delete_user_meta( $uid, 'cic_major_other' );
						delete_user_meta( $uid, 'cic_grad_year' ); }
					$first = get_user_meta( $uid, 'cic_onboarded', true );
					update_user_meta( $uid, 'cic_onboarded', time() );
					if ( get_user_meta( $uid, 'cic_status', true ) !== 'declined' ) {
						update_user_meta( $uid, 'cic_status', 'pending' );
					}
					if ( $q->get_param( 'agree' ) && cic_user_needs_agreement( $uid ) && ! cic_acting_admin() ) { // their own agreement, never given for them
						cic_record_agreement( $uid );
					}
					if ( ! $first && cic_user_status( $uid ) === 'pending' ) {
						cic_acct_mail_new_request( $uid );
					}
					cic_log( 'onboarded', $uid, ucfirst( $role ) . ( $role === 'student' ? ', ' . cic_user_major_label( $uid ) . ', ' . $year : '' ) . ( $first ? ' (changed)' : '' ) );
					return cic_ok( $uid );
				},
			]
		);

		register_rest_route(
			$ns,
			'/me/agree',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function () {
					$uid = get_current_user_id();
					if ( cic_user_needs_agreement( $uid ) ) {
						cic_record_agreement( $uid );
					} return cic_ok( $uid );
				},
			]
		);

		register_rest_route(
			$ns,
			'/me/profile',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$kind = cic_user_kind( $uid );
					if ( ! in_array( $kind, [ 'student', 'admin', 'alumni', 'faculty', 'employer', 'community' ], true ) ) {
						return cic_bad( 'Your account needs approval first.' );
					}
					$meta = []; // account fields, saved only once every field has passed, so a 400 changes nothing
					if ( in_array( $kind, [ 'faculty', 'employer', 'community', 'alumni' ], true ) && $q->has_param( 'title' ) ) {
						$meta['cic_title'] = mb_substr( sanitize_text_field( (string) $q->get_param( 'title' ) ), 0, 150 );
					}
					if ( $kind === 'alumni' ) {
						if ( $q->has_param( 'company' ) && ! cic_user_org( $uid ) ) { // a Member's company is the organization's (R14)
							$meta['cic_alum_company'] = mb_substr( sanitize_text_field( (string) $q->get_param( 'company' ) ), 0, 150 );
						}
						if ( $q->has_param( 'program' ) && isset( CIC_ACCT_MAJORS[ (string) $q->get_param( 'program' ) ] ) ) {
							$meta['cic_alum_program'] = (string) $q->get_param( 'program' );
						}
						if ( $q->has_param( 'year' ) ) {
							$y = (int) $q->get_param( 'year' );
							if ( $y >= 1950 && $y <= (int) wp_date( 'Y' ) ) {
								$meta['cic_alum_year'] = $y;
							}
						}
					}
					if ( in_array( $kind, [ 'faculty', 'employer', 'community' ], true ) ) {
						$p = cic_profile( $uid );
						if ( $q->has_param( 'phone' ) ) {
							$p['phone'] = mb_substr( preg_replace( '/[^0-9+()\-.\s x]/i', '', (string) $q->get_param( 'phone' ) ), 0, 30 );
						}
						foreach ( $meta as $k => $v ) {
							update_user_meta( $uid, $k, $v );
						}
						update_user_meta( $uid, 'cic_profile', $p );
						return cic_ok( $uid );
					}
					$p    = cic_profile( $uid );
					$errs = [];
					foreach ( [
						'about'      => 2000,
						'experience' => 4000,
						'education'  => 2000,
					] as $k => $max ) {
						if ( $q->has_param( $k ) ) {
											$p[ $k ] = mb_substr( sanitize_textarea_field( (string) $q->get_param( $k ) ), 0, $max );
						}
					}
					if ( $q->has_param( 'portfolio' ) ) {
						$url = trim( (string) $q->get_param( 'portfolio' ) );
						if ( $url !== '' && ! preg_match( '~^https?://[^\s]+\.[^\s]+~i', $url ) ) {
							$errs['portfolio'] = 'Use a full link starting with https://';
						} else {
							$p['portfolio'] = esc_url_raw( $url );
						}
					}
					if ( $q->has_param( 'phone' ) ) {
						$p['phone'] = mb_substr( preg_replace( '/[^0-9+()\-.\s x]/i', '', (string) $q->get_param( 'phone' ) ), 0, 30 );
					}
					if ( $q->has_param( 'personal_email' ) ) {
						$e = trim( (string) $q->get_param( 'personal_email' ) );
						if ( $e !== '' && ! is_email( $e ) ) {
							$errs['personal_email'] = 'Add an email address like name@gmail.com.';
						} elseif ( $e !== '' && preg_match( '/@(?:[a-z0-9-]+\.)*illinois\.edu$/i', $e ) ) {
							$errs['personal_email'] = 'Use an email you’ll keep after graduating, not an illinois.edu address.';
						} else {
							$was                 = strtolower( (string) $p['personal_email'] );
							$p['personal_email'] = sanitize_email( $e );
							$pemail_new          = strtolower( $p['personal_email'] ) !== $was ? $p['personal_email'] : null;
							if ( null === $pemail_new && '' !== $p['personal_email'] && ! cic_pemail_confirmed( $uid ) && ! cic_umeta_arr( $uid, 'cic_link_pemail' ) ) {
								$pemail_new = $p['personal_email']; // unconfirmed with no link waiting (the cap stopped it): saving again asks again
							}
						}
					}
					if ( $kind === 'student' ) {
						if ( $q->has_param( 'major' ) ) {
							$major = sanitize_key( (string) $q->get_param( 'major' ) );
							$other = sanitize_text_field( (string) $q->get_param( 'majorOther' ) );
							if ( ! isset( CIC_ACCT_MAJORS[ $major ] ) ) {
								$errs['major'] = 'Choose your major.';
							} elseif ( $major === 'other' && $other === '' ) {
								$errs['majorOther'] = 'Type your major.';
							} else {
								$meta['cic_major']       = $major;
								$meta['cic_major_other'] = $major === 'other' ? $other : ''; }
						}
						if ( $q->has_param( 'gradYear' ) ) {
							$y   = (int) $q->get_param( 'gradYear' );
							$now = (int) wp_date( 'Y' );
							if ( $y < $now - 1 || $y > $now + 7 ) {
								$errs['gradYear'] = 'Choose your expected graduation year.';
							} else {
								$meta['cic_grad_year'] = $y;
							}
						}
					}
					if ( $errs ) {
						return cic_bad( 'Check the highlighted fields.', $errs );
					}
					foreach ( $meta as $k => $v ) {
						update_user_meta( $uid, $k, $v );
					}
					update_user_meta( $uid, 'cic_profile', $p );
					if ( ! empty( $pemail_new ) ) {
						if ( ! cic_pemail_request( $uid, $pemail_new ) ) { // a new personal email counts once its owner confirms it
							$res                 = cic_me_data( $uid );
							$res['pemailUnsent'] = true; // the day's cap stopped the link: the page says so rather than that it was emailed
							return new WP_REST_Response( $res, 200 );
						}
					} elseif ( isset( $pemail_new ) && $p['personal_email'] === '' ) {
						update_user_meta( $uid, 'cic_pemail_ok', '' );
					}
					return cic_ok( $uid );
				},
			]
		);

		register_rest_route(
			$ns,
			'/me/file',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( ! in_array( cic_user_kind( $uid ), [ 'student', 'admin' ], true ) ) {
						return cic_bad( 'File uploads are for approved student accounts.' );
					}
					$slot  = sanitize_key( (string) $q->get_param( 'slot' ) );
					$files = $q->get_file_params();
					if ( ! cic_rate_ok( 'file', 30, HOUR_IN_SECONDS, $uid ) ) {
						return new WP_Error( 'cic_rate', 'Too many uploads. Try again later.', [ 'status' => 429 ] );
					}
					$res = cic_file_store( $uid, $slot, $files['file'] ?? [] );
					if ( is_wp_error( $res ) ) {
						return cic_bad( $res->get_error_message(), [ 'file' => $res->get_error_message() ] );
					}
					return cic_ok( $uid );
				},
			]
		);
		register_rest_route(
			$ns,
			'/me/file/remove',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					cic_file_remove( $uid, sanitize_key( (string) $q->get_param( 'slot' ) ) );
					return cic_ok( $uid );
				},
			]
		);

		/* Sharing: what the student shows faculty, approved partners and alumni. Each change is a consent record. */
		register_rest_route(
			$ns,
			'/me/share',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					global $wpdb;
					$uid = get_current_user_id();
					if ( ! in_array( cic_user_kind( $uid ), [ 'student', 'admin' ], true ) ) {
						return cic_bad( 'Sharing is for approved student accounts.' );
					}
					$items = array_values( array_intersect( array_keys( CIC_SHARE_ITEMS ), array_map( 'sanitize_key', (array) $q->get_param( 'items' ) ) ) );
					update_user_meta(
						$uid,
						'cic_share',
						[
							'items'   => $items,
							'at'      => time(),
							'version' => CIC_CONSENT_VERSION,
						]
					);
					$wpdb->insert(
						cic_acct_tables()['consent'],
						[
							'user_id' => $uid,
							'items'   => implode( ',', $items ),
							'version' => CIC_CONSENT_VERSION,
							'at'      => current_time( 'mysql', true ),
						]
					);
					cic_log( 'sharing', $uid, $items ? 'Sharing: ' . implode( ', ', array_map( fn( $i ) => strtolower( preg_replace( '/^My /', '', CIC_SHARE_ITEMS[ $i ] ) ), $items ) ) : 'Stopped sharing' );
					return cic_ok( $uid );
				},
			]
		);

		register_rest_route(
			$ns,
			'/me/saved',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$keys = array_slice( array_values( array_unique( array_filter( array_map( fn( $k ) => mb_substr( (string) $k, 0, 600 ), (array) $q->get_param( 'saved' ) ) ) ) ), 0, 500 );
					$old  = cic_umeta_arr( $uid, 'cic_saved' );
					update_user_meta( $uid, 'cic_saved', $keys );
					foreach ( array_slice( array_values( array_diff( $keys, $old ) ), 0, 20 ) as $unused ) {
						cic_analytics_capture( 'job_saved', $uid ); // one per newly saved job, queued, sent from cron
					}
					return new WP_REST_Response(
						[
							'ok'    => true,
							'saved' => $keys,
						],
						200
					);
				},
			]
		);

		register_rest_route(
			$ns,
			'/me/apps',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( ! user_can( $uid, 'cic_track_jobs' ) ) {
						return cic_bad( 'Application tracking is for approved student accounts.' );
					}
					$stages = [ 'saved', 'applied', 'interview', 'offer', 'closed' ];
					$out    = [];
					foreach ( array_slice( (array) $q->get_param( 'apps' ), 0, 300 ) as $a ) {
						$a     = (array) $a;
						$title = mb_substr( sanitize_text_field( (string) ( $a['title'] ?? '' ) ), 0, 200 );
						if ( $title === '' ) {
							continue;
						}
						$link  = trim( (string) ( $a['link'] ?? '' ) );
						$out[] = [
							'id'      => preg_replace( '/[^a-z0-9]/i', '', (string) ( $a['id'] ?? '' ) ) ?: 'a' . wp_generate_password( 8, false ),
							'key'     => mb_substr( (string) ( $a['key'] ?? '' ), 0, 600 ),
							'title'   => $title,
							'company' => mb_substr( sanitize_text_field( (string) ( $a['company'] ?? '' ) ), 0, 200 ),
							'link'    => preg_match( '~^https?://~i', $link ) ? esc_url_raw( $link ) : '',
							'stage'   => in_array( $a['stage'] ?? '', $stages, true ) ? $a['stage'] : 'applied',
							'date'    => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $a['date'] ?? '' ) ) ? $a['date'] : wp_date( 'Y-m-d' ),
							'notes'   => mb_substr( sanitize_textarea_field( (string) ( $a['notes'] ?? '' ) ), 0, 1000 ),
						];
					}
					update_user_meta( $uid, 'cic_apps', $out );
					return new WP_REST_Response(
						[
							'ok'   => true,
							'apps' => $out,
						],
						200
					);
				},
			]
		);

		register_rest_route(
			$ns,
			'/signups',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$key = preg_replace( '/[^a-f0-9]/', '', (string) $q->get_param( 'key' ) );
					$ts  = (int) $q->get_param( 'ts' );
					$res = $q->get_param( 'cancel' ) ? cic_signup_cancel( $uid, $key, $ts ) : cic_signup_add( $uid, $key, $ts );
					if ( is_wp_error( $res ) ) {
						return $res;
					}
					return new WP_REST_Response(
						[
							'ok'      => true,
							'signups' => cic_signup_map( $uid ),
							'list'    => cic_signup_list( $uid ),
						],
						200
					);
				},
			]
		);

		register_rest_route(
			$ns,
			'/me/delete',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( cic_is_admin_user( get_userdata( $uid ) ) ) {
						return cic_bad( 'Administrator accounts are deleted from Users in WordPress.' );
					}
					if ( (string) $q->get_param( 'confirm' ) !== 'DELETE' ) {
						return cic_bad( 'Type DELETE to confirm.', [ 'confirm' => 'Type DELETE to confirm.' ] );
					}
					require_once ABSPATH . 'wp-admin/includes/user.php';
					// Delete first, then clear the sign-in cookie. (wp_logout() would hand over to the Shibboleth plugin, which redirects away mid-request.)
					if ( ! wp_delete_user( $uid ) ) {
						return new WP_Error( 'cic_delete', 'Your account couldn’t be deleted. Contact Industry Relations.', [ 'status' => 500 ] );
					}
					wp_clear_auth_cookie();
					wp_set_current_user( 0 );
					return new WP_REST_Response(
						[
							'ok'   => true,
							'home' => home_url( '/' ),
						],
						200
					);
				},
			]
		);
	}
);

/*
 * An advising request or inquiry is tied to an account (ci_user) only by the site's own form, for whoever is signed in
 * when they send it (cic_adv_create_locked(), the /inquiry route): never here, so an Administrator who opens one in
 * wp-admin and saves it doesn't make it theirs (and then take it with them when their account is deleted).
 */
add_action(
	'save_post_ci_inquiry',
	function ( $id, $post ) {
		if ( ! get_post_meta( $id, 'ci_email', true ) && preg_match( '/^Email: (.+)$/m', (string) $post->post_content, $m ) ) {
			update_post_meta( $id, 'ci_email', sanitize_email( trim( $m[1] ) ) );
		}
		if ( ! get_post_meta( $id, 'ci_interest', true ) && preg_match( '/^Interest: (.+)$/m', (string) $post->post_content, $m ) ) {
			update_post_meta( $id, 'ci_interest', sanitize_text_field( trim( $m[1] ) ) );
		}
	},
	10,
	2
);
