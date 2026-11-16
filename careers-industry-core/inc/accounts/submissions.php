<?php
/**
 * Submissions from faculty, partners and alumni. Nothing goes live until an Administrator approves it.
 *  - Jobs (faculty, employer and community partners, alumni approved as Employer Partners): approved jobs appear
 *    on the job board beside the automated feed until their apply-by date, or until the submitter closes them.
 *  - Proposals: upcoming events (faculty), event ideas or proposals (faculty, partners, alumni) and sponsored
 *    project ideas (partners). Accepted proposals are acted on by Industry Relations.
 * Partners' submissions belong to their organization: every member sees and manages them, and they stay when
 * someone leaves.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_JOB_PROGRAMS = [ 'Industrial Design', 'Graphic Design', 'UI/UX & Digital Product', 'ID + GD' ];
const CIC_JOB_TYPES    = [ 'Internship', 'Co-op', 'Entry-level', 'Part-time', 'Freelance or contract' ];
const CIC_JOB_REGIONS  = [ 'Chicago area', 'Midwest', 'Remote', 'Elsewhere in US', 'International' ];
const CIC_PROP_KINDS   = [
	'event'   => 'Upcoming event',
	'idea'    => 'Event idea or proposal',
	'project' => 'Sponsored project idea',
];
const CIC_SUB_LABELS   = [
	'pending'   => 'Waiting for review',
	'live'      => 'Live on the job board',
	'accepted'  => 'Accepted',
	'declined'  => 'Declined',
	'closed'    => 'Closed',
	'withdrawn' => 'Withdrawn',
];

add_action(
	'init',
	function () {
		foreach ( [
			'ci_job_sub'  => 'Submitted jobs',
			'ci_proposal' => 'Proposals',
		] as $t => $l ) {
			register_post_type(
				$t,
				[
					'label'            => $l,
					'public'           => false,
					'show_ui'          => false,
					'supports'         => [ 'title' ],
					'delete_with_user' => false,
				]
			);
		}
	}
);

/* ---------- Reading ---------- */
function cic_sub_owner_ok( $pid, $uid ) {
	$p = get_post( $pid );
	if ( ! $p || ! in_array( $p->post_type, [ 'ci_job_sub', 'ci_proposal' ], true ) ) {
		return false;
	}
	if ( (int) get_post_meta( $pid, 'cic_by', true ) === (int) $uid ) {
		return true;
	}
	$org = cic_user_org( $uid );
	return $org && (int) get_post_meta( $pid, 'cic_org', true ) === $org && cic_user_status( $uid ) === 'approved';
}
function cic_job_status( $pid ) {
	$s = get_post_meta( $pid, 'cic_status', true ) ?: 'pending';
	if ( $s === 'live' ) {
		$by = get_post_meta( $pid, 'cic_apply_by', true );
		if ( $by && strtotime( $by . ' 23:59:59' ) < time() ) {
			return 'closed';
		}
	}
	return $s;
}
function cic_job_data( $pid ) {
	$g  = fn( $k ) => (string) get_post_meta( $pid, 'cic_' . $k, true );
	$by = get_userdata( (int) $g( 'by' ) );
	return [
		'id'        => (int) $pid,
		'title'     => cic_ptitle( $pid ),
		'company'   => $g( 'company' ),
		'location'  => $g( 'location' ),
		'region'    => $g( 'region' ),
		'program'   => $g( 'program' ),
		'type'      => $g( 'type' ),
		'term'      => $g( 'term' ),
		'pay'       => $g( 'pay' ),
		'link'      => $g( 'link' ),
		'applyBy'   => $g( 'apply_by' ),
		'note'      => $g( 'note' ),
		'status'    => cic_job_status( $pid ),
		'reply'     => $g( 'reply' ),
		'submitted' => get_post_time( 'U', true, $pid ),
		'by'        => $by ? $by->display_name : '',
		'org'       => (int) $g( 'org' ) ? cic_ptitle( (int) $g( 'org' ) ) : '',
	];
}
function cic_prop_data( $pid ) {
	$g  = fn( $k ) => (string) get_post_meta( $pid, 'cic_' . $k, true );
	$by = get_userdata( (int) $g( 'by' ) );
	return [
		'id'        => (int) $pid,
		'kind'      => $g( 'kind' ),
		'kindLabel' => CIC_PROP_KINDS[ $g( 'kind' ) ] ?? '',
		'title'     => cic_ptitle( $pid ),
		'details'   => $g( 'details' ),
		'when'      => $g( 'when' ),
		'where'     => $g( 'where' ),
		'program'   => $g( 'program' ),
		'format'    => $g( 'format' ),
		'status'    => $g( 'status' ) ?: 'pending',
		'reply'     => $g( 'reply' ),
		'submitted' => get_post_time( 'U', true, $pid ),
		'by'        => $by ? $by->display_name : '',
		'org'       => (int) $g( 'org' ) ? cic_ptitle( (int) $g( 'org' ) ) : '',
	];
}
/** Jobs or proposals this person (or their organization) submitted. */
function cic_subs_for( $uid, $type ) {
	$org = cic_user_org( $uid );
	$q   = [
		'post_type'   => $type,
		'post_status' => 'any',
		'numberposts' => 200,
		'fields'      => 'ids',
		'orderby'     => 'date',
		'order'       => 'DESC',
		'meta_query'  => $org ? [
			'relation' => 'OR',
			[
				'key'   => 'cic_by',
				'value' => $uid,
			],
			[
				'key'   => 'cic_org',
				'value' => $org,
			],
		] : [
			[
				'key'   => 'cic_by',
				'value' => $uid,
			],
		],
	];
	return array_map( $type === 'ci_job_sub' ? 'cic_job_data' : 'cic_prop_data', get_posts( $q ) );
}

/** Approved jobs in the job board's feed format (merged with the automated feed). */
function cic_jobsub_public() {
	// kept for an hour, or until a submission changes (see below), instead of rebuilt on every job board request
	$c = get_transient( 'cic_jobsub_public' );
	if ( is_array( $c ) ) {
		return $c;
	}
	$out   = [];
	$posts = get_posts(
		[
			'post_type'   => 'ci_job_sub',
			'post_status' => 'any',
			'numberposts' => 300,
			'meta_key'    => 'cic_status',
			'meta_value'  => 'live',
		]
	); // full posts: meta comes in one query
	if ( $posts ) {
		cache_users( array_filter( array_map( fn( $p ) => (int) get_post_meta( $p->ID, 'cic_by', true ), $posts ) ) );
	}
	foreach ( wp_list_pluck( $posts, 'ID' ) as $pid ) {
		if ( cic_job_status( $pid ) !== 'live' ) {
			continue;
		}
		$j     = cic_job_data( $pid );
		$out[] = [
			'id'       => 'sub-' . $pid,
			'program'  => $j['program'],
			'title'    => $j['title'],
			'company'  => $j['company'],
			'type'     => $j['type'],
			'term'     => $j['term'],
			'location' => $j['location'],
			'region'   => $j['region'],
			'pay'      => $j['pay'],
			'apply_by' => $j['applyBy'],
			'found'    => wp_date( 'Y-m-d', (int) get_post_meta( $pid, 'cic_live_at', true ) ?: time() ),
			'note'     => $j['note'],
			'link'     => $j['link'],
			'source'   => 'partner',
		];
	}
	set_transient( 'cic_jobsub_public', $out, HOUR_IN_SECONDS ); // an hour also catches "apply by" dates passing
	return $out;
}
foreach ( [ 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ] as $hook ) {
	add_action(
		$hook,
		function ( $meta_id, $pid ) {
			if ( get_post_type( $pid ) === 'ci_job_sub' ) {
				delete_transient( 'cic_jobsub_public' );
			} },
		10,
		2
	);
}
add_action(
	'save_post_ci_job_sub',
	function () {
		delete_transient( 'cic_jobsub_public' );
	}
);
add_action(
	'deleted_post',
	function ( $pid, $post = null ) {
		if ( $post && $post->post_type === 'ci_job_sub' ) {
			delete_transient( 'cic_jobsub_public' );
		} },
	10,
	2
);

/* ---------- Writing ---------- */
function cic_job_fields( WP_REST_Request $q ) {
	$f = [];
	foreach ( [ 'title', 'company', 'location', 'term', 'pay' ] as $k ) {
		$f[ $k ] = mb_substr( sanitize_text_field( (string) $q->get_param( $k ) ), 0, 200 );
	}
	$f['note'] = mb_substr( sanitize_textarea_field( (string) $q->get_param( 'note' ) ), 0, 400 );
	foreach ( [
		'program' => CIC_JOB_PROGRAMS,
		'type'    => CIC_JOB_TYPES,
		'region'  => CIC_JOB_REGIONS,
	] as $k => $opts ) {
		$v       = (string) $q->get_param( $k );
		$f[ $k ] = in_array( $v, $opts, true ) ? $v : ''; }
	$link = trim( (string) $q->get_param( 'link' ) );
	if ( is_email( $link ) ) {
		$link = 'mailto:' . $link;
	}
	$f['link']     = preg_match( '~^(https?://|mailto:)~i', $link ) ? esc_url_raw( $link, [ 'http', 'https', 'mailto' ] ) : '';
	$by            = (string) $q->get_param( 'applyBy' );
	$f['apply_by'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $by ) ? $by : '';
	$e             = [];
	foreach ( [
		'title'    => 'Add the role.',
		'company'  => 'Add the company or organization.',
		'location' => 'Add where the job is (or “Remote”).',
	] as $k => $m ) {
		if ( $f[ $k ] === '' ) {
			$e[ $k ] = $m;
		}
	}
	foreach ( [
		'program' => 'Choose who it’s for.',
		'type'    => 'Choose the kind of job.',
		'region'  => 'Choose a region.',
	] as $k => $m ) {
		if ( $f[ $k ] === '' ) {
			$e[ $k ] = $m;
		}
	}
	if ( $f['link'] === '' ) {
		$e['link'] = 'Add the link (or email) where students apply.';
	}
	if ( $f['apply_by'] && $f['apply_by'] < wp_date( 'Y-m-d' ) ) {
		$e['applyBy'] = 'Pick a date in the future, or leave it blank.';
	}
	return [ $f, $e ];
}
function cic_notify_ir( $subject, $html ) {
	cic_mail( function_exists( 'cic_adv_opts' ) ? cic_adv_opts()['notify'] : get_option( 'admin_email' ), $subject, $html . cic_mail_button( admin_url( 'admin.php?page=cic-accounts' ), 'Review it', true ) );
}

add_action(
	'rest_api_init',
	function () {
		$user = fn() => is_user_logged_in();

		register_rest_route(
			'ci/v1',
			'/me/jobs',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( ! cic_can_submit( $uid, 'job' ) ) {
						return cic_bad( 'Your account can’t submit jobs.' );
					}
					[ $f, $e ] = cic_job_fields( $q );
					if ( $e ) {
						return cic_bad( 'Check the highlighted fields.', $e );
					}
					if ( ! cic_rate_ok( 'job' . $uid, 30, DAY_IN_SECONDS ) ) {
						return new WP_Error( 'cic_rate', 'That’s a lot of jobs for one day. Try again tomorrow.', [ 'status' => 429 ] );
					}
					$pid = wp_insert_post(
						[
							'post_type'   => 'ci_job_sub',
							'post_status' => 'private',
							'post_title'  => $f['title'],
						],
						true
					);
					if ( is_wp_error( $pid ) ) {
						return $pid;
					}
					foreach ( $f as $k => $v ) {
						if ( $k !== 'title' ) {
									update_post_meta( $pid, 'cic_' . $k, $v );
						}
					}
					update_post_meta( $pid, 'cic_by', $uid );
					update_post_meta( $pid, 'cic_org', cic_user_org( $uid ) );
					update_post_meta( $pid, 'cic_status', 'pending' );
					cic_log( 'job_submitted', $uid, $f['title'] . ' · ' . $f['company'] );
					$u = wp_get_current_user();
					cic_notify_ir( 'Job to review: ' . $f['title'] . ', ' . $f['company'], cic_mail_h( 'New job to review' ) . cic_mail_p( esc_html( $u->display_name ) . ' submitted <b>' . esc_html( $f['title'] ) . '</b> at ' . esc_html( $f['company'] ) . ' (' . esc_html( $f['location'] ) . ').' ) );
					return cic_ok( $uid );
				},
			]
		);
		register_rest_route(
			'ci/v1',
			'/me/jobs/close',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$pid = absint( $q->get_param( 'id' ) );
					if ( get_post_type( $pid ) !== 'ci_job_sub' || ! cic_sub_owner_ok( $pid, $uid ) ) {
						return new WP_Error( 'cic_none', 'That job wasn’t found.', [ 'status' => 404 ] );
					}
					$s = cic_job_status( $pid );
					if ( ! in_array( $s, [ 'pending', 'live' ], true ) ) {
						return cic_bad( 'That job is already ' . strtolower( CIC_SUB_LABELS[ $s ] ?? $s ) . '.' );
					}
					update_post_meta( $pid, 'cic_status', $s === 'pending' ? 'withdrawn' : 'closed' );
					cic_log( 'job_closed', $uid, cic_ptitle( $pid ) );
					return cic_ok( $uid );
				},
			]
		);

		register_rest_route(
			'ci/v1',
			'/me/proposals',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$kind = sanitize_key( (string) $q->get_param( 'kind' ) );
					if ( ! isset( CIC_PROP_KINDS[ $kind ] ) || ! cic_can_submit( $uid, $kind ) ) {
						return cic_bad( 'Your account can’t submit that.' );
					}
					$f = [
						'title'   => mb_substr( sanitize_text_field( (string) $q->get_param( 'title' ) ), 0, 200 ),
						'details' => mb_substr( sanitize_textarea_field( (string) $q->get_param( 'details' ) ), 0, 5000 ),
						'when'    => mb_substr( sanitize_text_field( (string) $q->get_param( 'when' ) ), 0, 200 ),
						'where'   => mb_substr( sanitize_text_field( (string) $q->get_param( 'where' ) ), 0, 200 ),
						'program' => in_array( (string) $q->get_param( 'program' ), [ 'Industrial Design', 'Graphic Design', 'Both' ], true ) ? (string) $q->get_param( 'program' ) : '',
						'format'  => in_array( (string) $q->get_param( 'format' ), [ 'In person', 'Virtual', 'Either' ], true ) ? (string) $q->get_param( 'format' ) : '',
					];
					$e = [];
					if ( $f['title'] === '' ) {
						$e['title'] = 'Add a title.';
					}
					if ( mb_strlen( $f['details'] ) < 20 ) {
						$e['details'] = 'Tell us a little more (a few sentences).';
					}
					if ( $kind === 'event' && $f['when'] === '' ) {
						$e['when'] = 'Add the date and time.';
					}
					if ( $e ) {
						return cic_bad( 'Check the highlighted fields.', $e );
					}
					if ( ! cic_rate_ok( 'prop' . $uid, 20, DAY_IN_SECONDS ) ) {
						return new WP_Error( 'cic_rate', 'That’s a lot for one day. Try again tomorrow.', [ 'status' => 429 ] );
					}
					$pid = wp_insert_post(
						[
							'post_type'   => 'ci_proposal',
							'post_status' => 'private',
							'post_title'  => $f['title'],
						],
						true
					);
					if ( is_wp_error( $pid ) ) {
						return $pid;
					}
					foreach ( $f as $k => $v ) {
						if ( $k !== 'title' ) {
									update_post_meta( $pid, 'cic_' . $k, $v );
						}
					}
					update_post_meta( $pid, 'cic_kind', $kind );
					update_post_meta( $pid, 'cic_by', $uid );
					update_post_meta( $pid, 'cic_org', cic_user_org( $uid ) );
					update_post_meta( $pid, 'cic_status', 'pending' );
					cic_log( 'proposal_submitted', $uid, CIC_PROP_KINDS[ $kind ] . ': ' . $f['title'] );
					$u = wp_get_current_user();
					cic_notify_ir( CIC_PROP_KINDS[ $kind ] . ' to review: ' . $f['title'], cic_mail_h( 'New ' . strtolower( CIC_PROP_KINDS[ $kind ] ) ) . cic_mail_p( esc_html( $u->display_name ) . ' submitted <b>' . esc_html( $f['title'] ) . '</b>.' ) . '<p style="margin:0 0 12px;padding:12px;background:#F8F6F2;white-space:pre-wrap;">' . esc_html( wp_trim_words( $f['details'], 80, '…' ) ) . '</p>' );
					return cic_ok( $uid );
				},
			]
		);
		register_rest_route(
			'ci/v1',
			'/me/proposals/withdraw',
			[
				'methods'             => 'POST',
				'permission_callback' => $user,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$pid = absint( $q->get_param( 'id' ) );
					if ( get_post_type( $pid ) !== 'ci_proposal' || ! cic_sub_owner_ok( $pid, $uid ) ) {
						return new WP_Error( 'cic_none', 'That proposal wasn’t found.', [ 'status' => 404 ] );
					}
					if ( ( get_post_meta( $pid, 'cic_status', true ) ?: 'pending' ) !== 'pending' ) {
						return cic_bad( 'Only proposals waiting for review can be withdrawn.' );
					}
					update_post_meta( $pid, 'cic_status', 'withdrawn' );
					cic_log( 'proposal_withdrawn', $uid, cic_ptitle( $pid ) );
					return cic_ok( $uid );
				},
			]
		);
	}
);

/* ---------- Administrator decisions ---------- */
/** Approve (go live / accept) or decline a job or proposal, with an optional note the submitter sees. $edits updates job fields first. */
function cic_sub_decide( $pid, $approve, $note = '', $edits = [] ) {
	$p = get_post( $pid );
	if ( ! $p || ! in_array( $p->post_type, [ 'ci_job_sub', 'ci_proposal' ], true ) ) {
		return new WP_Error( 'cic_none', 'Not found.' );
	}
	$job = $p->post_type === 'ci_job_sub';
	if ( ( get_post_meta( $pid, 'cic_status', true ) ?: 'pending' ) !== 'pending' && ! ( $job && ! $approve ) ) {
		return new WP_Error( 'cic_state', 'This has already been reviewed.' );
	}
	if ( $job && $edits ) {
		if ( ! empty( $edits['title'] ) ) {
			wp_update_post(
				[
					'ID'         => $pid,
					'post_title' => sanitize_text_field( $edits['title'] ),
				]
			);
		}
		foreach ( [ 'company', 'location', 'term', 'pay', 'note' ] as $k ) {
			if ( isset( $edits[ $k ] ) ) {
				update_post_meta( $pid, 'cic_' . $k, sanitize_text_field( $edits[ $k ] ) );
			}
		}
	}
	$status = $approve ? ( $job ? 'live' : 'accepted' ) : ( $job && get_post_meta( $pid, 'cic_status', true ) === 'live' ? 'closed' : 'declined' );
	update_post_meta( $pid, 'cic_status', $status );
	update_post_meta( $pid, 'cic_reply', $note );
	update_post_meta( $pid, 'cic_decided', time() );
	if ( $status === 'live' ) {
		update_post_meta( $pid, 'cic_live_at', time() );
	}
	cic_log( $job ? 'job_decided' : 'proposal_decided', (int) get_post_meta( $pid, 'cic_by', true ), ucfirst( $status ) . ': ' . cic_ptitle( $pid ) . ( $note ? '. Note: ' . $note : '' ) );
	$u = get_userdata( (int) get_post_meta( $pid, 'cic_by', true ) );
	if ( ! $u || $status === 'closed' ) {
		return true;
	}
	$t = esc_html( cic_ptitle( $pid ) );
	if ( $job ) {
		$subj = $approve ? 'Your job is live: ' . cic_ptitle( $pid ) : 'About the job you submitted: ' . cic_ptitle( $pid );
		$body = $approve ? cic_mail_h( 'Your job is live' ) . cic_mail_p( '<b>' . $t . '</b> is now on the Careers &amp; Industry job board for ID and GD students' . ( get_post_meta( $pid, 'cic_apply_by', true ) ? ', until its apply-by date' : '' ) . '. You can close it from your account any time.' )
			: cic_mail_h( 'About the job you submitted' ) . cic_mail_p( 'We weren’t able to post <b>' . $t . '</b> on the job board.' );
		$btn  = $approve ? cic_mail_button( function_exists( 'ci_page_url' ) ? ci_page_url( 'jobs' ) : home_url( '/jobs/' ), 'See the job board', true ) : '';
	} else {
		$kind = strtolower( CIC_PROP_KINDS[ get_post_meta( $pid, 'cic_kind', true ) ] ?? 'proposal' );
		$subj = ( $approve ? 'Accepted: ' : 'About your ' . $kind . ': ' ) . cic_ptitle( $pid );
		$body = $approve ? cic_mail_h( 'Your ' . $kind . ' was accepted' ) . cic_mail_p( 'Thanks for submitting <b>' . $t . '</b>. Industry Relations will be in touch about next steps.' )
			: cic_mail_h( 'About your ' . $kind ) . cic_mail_p( 'Thanks for submitting <b>' . $t . '</b>. We aren’t able to take it forward right now.' );
		$btn  = '';
	}
	cic_mail( $u->user_email, $subj, $body . ( $note ? '<p style="margin:0 0 12px;padding:12px;background:#F8F6F2;white-space:pre-wrap;">' . esc_html( $note ) . '</p>' : '' ) . $btn . cic_mail_button( cic_account_url(), 'Your account' ) );
	return true;
}
