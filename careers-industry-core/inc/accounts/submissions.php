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
	// a suspended, removed or pending account manages nothing, and one that belongs to an organization only while a member
	if ( cic_user_status( $uid ) !== 'approved' ) {
		return false;
	}
	$org = (int) get_post_meta( $pid, 'cic_org', true );
	if ( $org && get_post_type( $org ) === 'ci_org' ) { // an organization since deleted leaves the record to the person who sent it
		return cic_user_org( $uid ) === $org;
	}
	return (int) get_post_meta( $pid, 'cic_by', true ) === (int) $uid;
}
/**
 * PURE. The last second of a Y-m-d day in $tz, as a Unix time, or null when it isn't a real date: when a job's apply-by
 * date closes, and the end of a report's date range.
 */
function cic_day_end( string $ymd, DateTimeZone $tz ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		return null;
	}
	return ( new DateTime( $ymd . ' 23:59:59', $tz ) )->getTimestamp();
}
function cic_job_status( $pid ) {
	$s = get_post_meta( $pid, 'cic_status', true ) ?: 'pending';
	if ( $s === 'live' ) {
		$by  = get_post_meta( $pid, 'cic_apply_by', true );
		$end = $by ? cic_day_end( (string) $by, wp_timezone() ) : null; // the last day is open until midnight, site time
		if ( null !== $end && $end < time() ) {
			return 'closed';
		}
	}
	return $s;
}
function cic_job_data( $pid ) {
	$g   = fn( $k ) => (string) get_post_meta( $pid, 'cic_' . $k, true );
	$by  = get_userdata( (int) $g( 'by' ) );
	$min = $g( 'pay_min' );
	return [
		'id'        => (int) $pid,
		'title'     => cic_ptitle( $pid ),
		'company'   => $g( 'company' ),
		'location'  => $g( 'location' ),
		'region'    => $g( 'region' ),
		'program'   => $g( 'program' ),
		'type'      => $g( 'type' ),
		'term'      => $g( 'term' ),
		'pay'       => '' !== $min ? cic_pay_text( $min, $g( 'pay_max' ), $g( 'pay_period' ) ) : $g( 'pay' ), // a job sent before pay was required keeps its old pay line
		'payMin'    => $min,
		'payMax'    => $g( 'pay_max' ),
		'payPeriod' => $g( 'pay_period' ),
		'benefits'  => $g( 'benefits' ),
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
	// one sent for an organization belongs to it, so a former Member no longer sees it (as cic_sub_owner_ok(); an organization since deleted leaves it to its sender)
	$ids = array_filter(
		get_posts( $q ),
		function ( $pid ) use ( $org ) {
			$o = (int) get_post_meta( $pid, 'cic_org', true );
			return ! $o || get_post_type( $o ) !== 'ci_org' || $o === $org;
		}
	);
	return array_map( $type === 'ci_job_sub' ? 'cic_job_data' : 'cic_prop_data', array_values( $ids ) );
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
	$num = fn( string $s ) => is_numeric( $s ) ? 0 + $s : null; // 0 + "24" is 24 and 0 + "24.5" is 24.5, so a whole figure stays whole in the JSON; none is null
	foreach ( wp_list_pluck( $posts, 'ID' ) as $pid ) {
		if ( cic_job_status( $pid ) !== 'live' ) {
			continue;
		}
		$j     = cic_job_data( $pid );
		$out[] = [
			'id'         => 'sub-' . $pid,
			'program'    => $j['program'],
			'title'      => $j['title'],
			'company'    => $j['company'],
			'type'       => $j['type'],
			'term'       => $j['term'],
			'location'   => $j['location'],
			'region'     => $j['region'],
			'pay'        => $j['pay'],
			'pay_min'    => $num( $j['payMin'] ),
			'pay_max'    => $num( $j['payMax'] ),
			'pay_period' => $j['payPeriod'],
			'benefits'   => $j['benefits'],
			'apply_by'   => $j['applyBy'],
			'found'      => wp_date( 'Y-m-d', (int) get_post_meta( $pid, 'cic_live_at', true ) ?: time() ),
			'note'       => $j['note'],
			'link'       => $j['link'],
			'source'     => 'partner',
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
/** A job's pay fields, by their REST names (as cic_pay_fields() and cic_job_data() key them), to their meta keys after cic_. */
const CIC_JOB_PAY_META = [
	'payMin'    => 'pay_min',
	'payMax'    => 'pay_max',
	'payPeriod' => 'pay_period',
	'benefits'  => 'benefits',
];
/**
 * PURE. Cleans and checks a job's pay: $in has payMin, payMax, payPeriod and benefits (raw text, any may be missing).
 * Returns [ $f, $e ]: the cleaned values and the message for each wrong one, keyed by the same names. With $required false
 * and all four blank, nothing is asked; once any is filled, all are checked.
 */
function cic_pay_fields( array $in, bool $required ): array {
	$f = [];
	foreach ( [ 'payMin', 'payMax', 'payPeriod', 'benefits' ] as $k ) {
		$f[ $k ] = sanitize_text_field( (string) ( $in[ $k ] ?? '' ) );
	}
	$f['benefits'] = mb_substr( $f['benefits'], 0, 200 );
	if ( ! $required && '' === implode( '', $f ) ) {
		return [ $f, [] ];
	}
	$num = static function ( string $v ) {
		$v = str_replace( [ '$', ',', ' ' ], '', $v );
		if ( ! preg_match( '/^\d+(\.\d{1,2})?$/', $v ) || (float) $v <= 0 || (float) $v > 10000000 ) {
			return null;
		}
		$v = preg_replace( '/^0+(?=\d)/', '', $v );
		return false === strpos( $v, '.' ) ? $v : rtrim( rtrim( $v, '0' ), '.' );
	};
	$bad = 'Write the pay as a number, like 24 or 60000.';
	$e   = [];
	$min = $num( $f['payMin'] );
	if ( '' === $f['payMin'] ) {
		$e['payMin'] = 'Add the pay (one figure, or the lowest of a range).';
	} elseif ( null === $min ) {
		$e['payMin'] = $bad;
	}
	$max = '' === $f['payMax'] ? '' : $num( $f['payMax'] );
	if ( null === $max ) {
		$e['payMax'] = $bad;
	} elseif ( '' !== $max && null !== $min && (float) $max < (float) $min ) {
		$e['payMax'] = 'Make this at least the lowest pay, or leave it blank.';
	}
	if ( ! in_array( $f['payPeriod'], [ 'hour', 'year' ], true ) ) {
		$e['payPeriod'] = 'Choose hourly or yearly.';
		$f['payPeriod'] = '';
	}
	if ( '' === $f['benefits'] ) {
		$e['benefits'] = 'Describe the benefits, or write “None”.';
	}
	$f['payMin'] = (string) $min;
	$f['payMax'] = ( null === $max || $max === $min ) ? '' : $max;
	return [ $f, $e ];
}

/**
 * PURE. The pay as one line: $24–28/hr, $25/hr, $60,000–75,000/yr, $24.50/hr. Empty without a minimum or a period.
 */
function cic_pay_text( string $min, string $max, string $period ): string {
	if ( '' === $min || ! in_array( $period, [ 'hour', 'year' ], true ) ) {
		return '';
	}
	$fmt  = static fn( string $n ): string => number_format( (float) $n, floor( (float) $n ) === (float) $n ? 0 : 2 );
	$text = '$' . $fmt( $min );
	if ( '' !== $max && (float) $max !== (float) $min ) {
		$text .= '–' . $fmt( $max );
	}
	return $text . ( 'hour' === $period ? '/hr' : '/yr' );
}

function cic_job_fields( WP_REST_Request $q ) {
	$f = [];
	foreach ( [ 'title', 'company', 'location', 'term' ] as $k ) {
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
	$f['apply_by'] = null !== cic_day_end( $by, wp_timezone() ) ? $by : '';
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
	if ( '' !== $by && '' === $f['apply_by'] ) {
		$e['applyBy'] = 'Pick a real date, or leave it blank.';
	} elseif ( $f['apply_by'] && $f['apply_by'] < wp_date( 'Y-m-d' ) ) {
		$e['applyBy'] = 'Pick a date in the future, or leave it blank.';
	}
	[ $pay, $pay_e ] = cic_pay_fields(
		[
			'payMin'    => (string) $q->get_param( 'payMin' ),
			'payMax'    => (string) $q->get_param( 'payMax' ),
			'payPeriod' => (string) $q->get_param( 'payPeriod' ),
			'benefits'  => (string) $q->get_param( 'benefits' ),
		],
		true
	);
	return [ $f + $pay, $e + $pay_e ];
}
cic_email_def(
	'job_to_review',
	[
		'group'   => 'Jobs & proposals',
		'label'   => 'New job to review (to you)',
		'to'      => 'Industry Relations (Settings › Emails › Who gets notified › Proposals to review)',
		'subject' => 'Job to review: {title}, {company}',
		'body'    => "# New job to review\n\n{name} submitted **{title}** at {company} ({location}).\n\n[Review it]({review_url})",
		'vars'    => [
			'name'       => 'Who submitted it',
			'title'      => 'The job title',
			'company'    => 'The company',
			'location'   => 'Where the job is',
			'review_url' => 'Accounts › Needs review',
		],
		'sample'  => [
			'name'       => 'Jordan Lee',
			'title'      => 'Industrial Design Intern',
			'company'    => 'Acme Design',
			'location'   => 'Chicago, IL',
			'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ),
		],
	]
);
cic_email_def(
	'job_proposal_to_review',
	[
		'group'   => 'Jobs & proposals',
		'label'   => 'New proposal to review (to you)',
		'to'      => 'Industry Relations (Settings › Emails › Who gets notified › Proposals to review)',
		'subject' => '{kind} to review: {title}',
		'body'    => "# New {kind_lower}\n\n{name} submitted **{title}**.\n\n{details}\n\n[Review it]({review_url})",
		'vars'    => [
			'kind'       => 'What it is (Upcoming event, Event idea or proposal, Sponsored project idea)',
			'kind_lower' => 'The same, in lower case',
			'name'       => 'Who submitted it',
			'title'      => 'Its title',
			'details'    => 'The start of what they wrote (up to 80 words)',
			'review_url' => 'Accounts › Needs review',
		],
		'sample'  => [
			'kind'       => 'Sponsored project idea',
			'kind_lower' => 'sponsored project idea',
			'name'       => 'Jordan Lee',
			'title'      => 'Packaging for a compostable coffee pod',
			'details'    => 'A semester project for junior ID students: research, concepts and a final model.',
			'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ),
		],
	]
);
/** Tell Industry Relations about a new submission: one of the emails above, with the review link. */
function cic_notify_ir( $id, $vars ) {
	cic_email( $id, cic_notify_to( 'submissions' ), $vars + [ 'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ) ] );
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
					if ( ! cic_rate_ok( 'job', 30, DAY_IN_SECONDS, $uid ) ) {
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
							update_post_meta( $pid, 'cic_' . ( CIC_JOB_PAY_META[ $k ] ?? $k ), $v ); // the pay under its meta keys
						}
					}
					update_post_meta( $pid, 'cic_by', $uid );
					update_post_meta( $pid, 'cic_org', cic_user_org( $uid ) );
					update_post_meta( $pid, 'cic_status', 'pending' );
					cic_log( 'job_submitted', $uid, $f['title'] . ' · ' . $f['company'] );
					$u = wp_get_current_user();
					cic_notify_ir(
						'job_to_review',
						[
							'name'     => $u->display_name,
							'title'    => $f['title'],
							'company'  => $f['company'],
							'location' => $f['location'],
						]
					);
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
					if ( ! cic_rate_ok( 'prop', 20, DAY_IN_SECONDS, $uid ) ) {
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
					cic_notify_ir(
						'job_proposal_to_review',
						[
							'kind'       => CIC_PROP_KINDS[ $kind ],
							'kind_lower' => strtolower( CIC_PROP_KINDS[ $kind ] ),
							'name'       => $u->display_name,
							'title'      => $f['title'],
							'details'    => cic_email_note( wp_trim_words( $f['details'], 80, '…' ) ),
						]
					);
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
cic_email_def(
	'job_live',
	[
		'group'   => 'Jobs & proposals',
		'label'   => 'Job approved (live)',
		'to'      => 'Whoever submitted the job',
		'subject' => 'Your job is live: {title}',
		'body'    => "# Your job is live\n\n**{title}** is now on the Careers & Industry job board for ID and GD students{until}. You can close it from your account any time.\n\n{note}\n\n[See the job board]({jobs_url}) [Your account]({account_url})",
		'vars'    => [
			'title'       => 'The job title',
			'until'       => '“, until its apply-by date” when it has one, or nothing',
			'note'        => 'Your note, if you wrote one',
			'account_url' => 'Their account page',
			'jobs_url'    => 'The job board',
		],
		'sample'  => [
			'title'       => 'Industrial Design Intern',
			'until'       => ', until its apply-by date',
			'note'        => 'We tidied up the title a little.',
			'account_url' => home_url( '/account/' ),
			'jobs_url'    => home_url( '/jobs/' ),
		],
	]
);
cic_email_def(
	'job_declined',
	[
		'group'   => 'Jobs & proposals',
		'label'   => 'Job declined',
		'to'      => 'Whoever submitted the job',
		'subject' => 'About the job you submitted: {title}',
		'body'    => "# About the job you submitted\n\nWe weren’t able to post **{title}** on the job board.\n\n{note}\n\n[Your account]({account_url})",
		'vars'    => [
			'title'       => 'The job title',
			'note'        => 'Your note, if you wrote one',
			'account_url' => 'Their account page',
		],
		'sample'  => [
			'title'       => 'Industrial Design Intern',
			'note'        => 'We only post paid positions.',
			'account_url' => home_url( '/account/' ),
		],
	]
);
cic_email_def(
	'job_proposal_accepted',
	[
		'group'   => 'Jobs & proposals',
		'label'   => 'Proposal accepted',
		'to'      => 'Whoever submitted the event or project',
		'subject' => 'Accepted: {title}',
		'body'    => "# Your {kind} was accepted\n\nThanks for submitting **{title}**. Industry Relations will be in touch about next steps.\n\n{note}\n\n[Your account]({account_url})",
		'vars'    => [
			'kind'        => 'What it is, in lower case (upcoming event, event idea or proposal, sponsored project idea)',
			'title'       => 'Its title',
			'note'        => 'Your note, if you wrote one',
			'account_url' => 'Their account page',
		],
		'sample'  => [
			'kind'        => 'sponsored project idea',
			'title'       => 'Packaging for a compostable coffee pod',
			'note'        => 'We’d love to run this in the spring.',
			'account_url' => home_url( '/account/' ),
		],
	]
);
cic_email_def(
	'job_proposal_declined',
	[
		'group'   => 'Jobs & proposals',
		'label'   => 'Proposal declined',
		'to'      => 'Whoever submitted the event or project',
		'subject' => 'About your {kind}: {title}',
		'body'    => "# About your {kind}\n\nThanks for submitting **{title}**. We aren’t able to take it forward right now.\n\n{note}\n\n[Your account]({account_url})",
		'vars'    => [
			'kind'        => 'What it is, in lower case (upcoming event, event idea or proposal, sponsored project idea)',
			'title'       => 'Its title',
			'note'        => 'Your note, if you wrote one',
			'account_url' => 'Their account page',
		],
		'sample'  => [
			'kind'        => 'sponsored project idea',
			'title'       => 'Packaging for a compostable coffee pod',
			'note'        => 'Our studios are full this year.',
			'account_url' => home_url( '/account/' ),
		],
	]
);
/** Approve (go live / accept) or decline a job or proposal, with an optional note the submitter sees. $edits updates job fields first. */
function cic_sub_decide( $pid, $approve, $note = '', $edits = [] ) {
	$p = get_post( $pid );
	if ( ! $p || ! in_array( $p->post_type, [ 'ci_job_sub', 'ci_proposal' ], true ) ) {
		return new WP_Error( 'cic_none', 'Not found.' );
	}
	$job = $p->post_type === 'ci_job_sub';
	// only a pending job or proposal is decided: one withdrawn, already decided or closed since the queue was opened is left as it is (a live job is closed with sub_close)
	if ( ( get_post_meta( $pid, 'cic_status', true ) ?: 'pending' ) !== 'pending' ) {
		return new WP_Error( 'cic_state', 'This has already been reviewed.' );
	}
	// staff's pay edits count only when a job is approved, and are checked before anything is written; a job from before
	// pay was required may stay without figures (all four left blank)
	$pay  = [];
	$sent = $job && $approve ? array_intersect_key( (array) $edits, CIC_JOB_PAY_META ) : [];
	if ( $sent ) {
		[ $pay, $e ] = cic_pay_fields( $sent, '' !== cic_job_data( $pid )['payMin'] );
		if ( $e ) {
			// every problem in one round, each named by its box in Accounts › Needs review
			$boxes = [
				'payMin'    => 'Pay from',
				'payMax'    => 'Pay to',
				'payPeriod' => 'Paid',
				'benefits'  => 'Benefits',
			];
			$said  = [];
			foreach ( $e as $k => $msg ) {
				$said[] = ( $boxes[ $k ] ?? $k ) . ': ' . $msg;
			}
			return new WP_Error( 'cic_invalid', implode( ' ', $said ) );
		}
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
				update_post_meta( $pid, 'cic_' . $k, 'note' === $k ? sanitize_textarea_field( $edits[ $k ] ) : sanitize_text_field( $edits[ $k ] ) ); // the note keeps its line breaks
			}
		}
		if ( '' !== implode( '', $pay ) ) {
			foreach ( $pay as $k => $v ) {
				update_post_meta( $pid, 'cic_' . CIC_JOB_PAY_META[ $k ], $v );
			}
		}
	}
	$status = $approve ? ( $job ? 'live' : 'accepted' ) : 'declined';
	update_post_meta( $pid, 'cic_status', $status );
	update_post_meta( $pid, 'cic_reply', $note );
	update_post_meta( $pid, 'cic_decided', time() );
	if ( $status === 'live' ) {
		update_post_meta( $pid, 'cic_live_at', time() );
	}
	cic_log( $job ? 'job_decided' : 'proposal_decided', (int) get_post_meta( $pid, 'cic_by', true ), ucfirst( $status ) . ': ' . cic_ptitle( $pid ) . ( $note ? '. Note: ' . $note : '' ) );
	$u = get_userdata( (int) get_post_meta( $pid, 'cic_by', true ) );
	if ( ! $u ) {
		return true;
	}
	$vars = [
		'title'       => cic_ptitle( $pid ),
		'note'        => cic_email_note( $note ),
		'account_url' => cic_account_url(),
	];
	if ( $job ) {
		$vars += [
			'until'    => get_post_meta( $pid, 'cic_apply_by', true ) ? ', until its apply-by date' : '',
			'jobs_url' => function_exists( 'ci_page_url' ) ? ci_page_url( 'jobs' ) : home_url( '/jobs/' ),
		];
		cic_email( $approve ? 'job_live' : 'job_declined', $u->user_email, $vars );
	} else {
		$vars['kind'] = strtolower( CIC_PROP_KINDS[ get_post_meta( $pid, 'cic_kind', true ) ] ?? 'proposal' );
		cic_email( $approve ? 'job_proposal_accepted' : 'job_proposal_declined', $u->user_email, $vars );
	}
	return true;
}
