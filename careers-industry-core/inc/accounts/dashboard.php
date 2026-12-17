<?php
/**
 * The Administrator's account dashboard (Your account, signed in as Industry Relations): what needs a decision,
 * advising requests waiting for confirmation, recent inquiries (New ones first), upcoming event sign-ups, the measures of success,
 * recent activity and shortcuts to the WordPress screens, and WordPress Home's Needs attention, Coming up and My tasks
 * (cic_home_attention_cards(), cic_home_coming_rows(), cic_home_task_rows()). REST: GET ci/v1/me/admin (Administrators only).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cic_dash_role_label( $r ) {
	return [
		'student'   => 'Student',
		'faculty'   => 'Faculty',
		'employer'  => 'Employer Partner',
		'community' => 'Community Partner',
		'alumni'    => 'Alumni',
	][ $r ] ?? 'Account';
}

/** Everything waiting for a decision, oldest first. */
function cic_dash_queue() {
	$out = [];
	foreach ( cic_pending_users() as $u ) {
		$ext   = cic_is_external( $u );
		$org   = (string) get_user_meta( $u->ID, 'cic_org_name', true ); // the organization they typed at sign-up
		$out[] = [
			'type'   => $ext ? 'New partner account' : 'New NetID account',
			'name'   => $u->display_name,
			'detail' => implode( ' · ', array_filter( [ cic_dash_role_label( (string) get_user_meta( $u->ID, 'cic_req_role', true ) ), $org, $u->user_email ] ) ),
			'since'  => (int) ( get_user_meta( $u->ID, 'cic_onboarded', true ) ?: strtotime( $u->user_registered . ' UTC' ) ),
			'url'    => cic_acct_url( [ 'user' => $u->ID ] ),
		];
	}
	foreach ( cic_emp_requests() as $u ) {
		$r     = cic_emp_req( $u->ID );
		$out[] = [
			'type'   => 'Employer Partner request',
			'name'   => $u->display_name,
			'detail' => ( '' !== (string) ( $r['company'] ?? '' ) ? $r['company'] . ' · ' : '' ) . 'alum', // built, not trimmed: trim() works byte by byte, and the middle dot is two bytes
			'since'  => (int) ( $r['at'] ?? 0 ),
			'url'    => cic_acct_url( [ 'user' => $u->ID ] ),
		];
	}
	foreach ( cic_org_list_requests() as $oid => $r ) {
		$by    = get_userdata( $r['by'] );
		$out[] = [
			'type'   => 'Listing',
			'name'   => cic_ptitle( $oid ),
			'detail' => $by ? $by->display_name : '',
			'since'  => $r['at'],
			'url'    => get_edit_post_link( $oid, 'raw' ),
		];
	}
	foreach ( [
		'ci_job_sub'  => 'Job to approve',
		'ci_proposal' => 'Proposal to review',
	] as $type => $label ) {
		foreach ( cic_pending_subs( $type ) as $id ) {
			$a     = get_userdata( (int) get_post_field( 'post_author', $id ) );
			$out[] = [
				'type'   => $label,
				'name'   => cic_ptitle( $id ),
				'detail' => $a ? 'From ' . $a->display_name : '',
				'since'  => (int) get_post_time( 'U', true, $id ),
				'url'    => cic_acct_url( [ 'tab' => 'pending' ] ),
			];
		}
	}
	usort( $out, fn( $a, $b ) => $a['since'] <=> $b['since'] );
	return $out;
}

/** Advising requests waiting for confirmation, and confirmed ones in the next three weeks. */
function cic_dash_advising() {
	$out = [
		'pending'  => [],
		'upcoming' => [],
	];
	if ( ! function_exists( 'cic_adv_req' ) ) {
		return $out;
	}
	$ids = get_posts(
		[
			'post_type'   => 'ci_adv_request',
			'post_status' => 'private',
			'numberposts' => 60,
			'fields'      => 'ids',
			'meta_key'    => 'ci_start',
			'orderby'     => 'meta_value_num',
			'order'       => 'ASC',
			'meta_query'  => [
				[
					'key'     => 'ci_start',
					'value'   => time(),
					'compare' => '>=',
					'type'    => 'NUMERIC',
				],
				[
					'key'     => 'ci_status',
					'value'   => [ 'pending', 'confirmed' ],
					'compare' => 'IN',
				],
			],
		]
	);
	foreach ( $ids as $id ) {
		$r = cic_adv_req( $id );
		if ( ! $r ) {
			continue;
		}
		$row = [
			'name'   => $r['name'],
			'type'   => $r['type'],
			'org'    => $r['org'],
			'topic'  => $r['topic'],
			'when'   => cic_adv_when( $r ),
			'start'  => $r['start'],
			'format' => $r['format'],
			'email'  => $r['email'],
		];
		if ( $r['status'] === 'pending' ) {
			$row['confirm']   = cic_adv_link( $id, 'confirm' );
			$row['decline']   = cic_adv_link( $id, 'decline' );
			$out['pending'][] = $row;
		} elseif ( $r['start'] < time() + 21 * DAY_IN_SECONDS ) {
			$out['upcoming'][] = $row;
		}
	}
	return $out;
}

/**
 * Recent inquiries for the Advising & inquiries tab: up to 8, every New one first, oldest first (the longest waiting gets
 * a reply first), then the newest answered ones (Replied or Closed) to fill 8, and how many are New. New is decided as
 * cic_inq_new_count() decides it (Home's New Inquiries), so the number and the New rows agree.
 */
function cic_dash_inquiries() {
	global $wpdb;
	$from  = "FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'ci_inq_status' WHERE p.post_type = 'ci_inquiry' AND p.post_status IN ('private','publish')";
	$max   = 8;
	$new   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT p.ID $from AND ( m.meta_value IS NULL OR m.meta_value = 'new' ) ORDER BY p.post_date ASC, p.ID ASC LIMIT %d", $max ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- $from is built from $wpdb's own table names; read live, so a reply shows at once
	$older = count( $new ) < $max ? array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT p.ID $from AND m.meta_value IS NOT NULL AND m.meta_value <> 'new' ORDER BY p.post_date DESC, p.ID DESC LIMIT %d", $max - count( $new ) ) ) ) : []; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- as above
	$row   = fn( $id, $is_new ) => [
		'title' => cic_dash_decode( cic_ptitle( $id ) ),
		'at'    => (int) get_post_time( 'U', true, $id ),
		'url'   => (string) get_edit_post_link( $id, 'raw' ),
		'new'   => $is_new,
	];
	return [
		'recent' => array_merge( array_map( fn( $id ) => $row( $id, true ), $new ), array_map( fn( $id ) => $row( $id, false ), $older ) ),
		'new'    => cic_inq_new_count(),
	];
}

/** Upcoming events with at least one confirmed or waiting sign-up, with counts (an Event whose sign-ups were all cancelled is left out). */
function cic_dash_events() {
	global $wpdb;
	$t = cic_acct_tables()['signups'];
	// The test event only counts while it's switched on with sign-ups open (Settings › Accounts › Test event):
	// left out in the query, so it doesn't take one of the 12.
	$o    = cic_acct_opts();
	$test = ! empty( $o['test'] ) && empty( $o['test_off'] ) ? 1 : 0;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT event_key, event_ts, MAX(event_title) title, MAX(event_loc) loc, SUM(status='confirmed') c, SUM(status='waitlist') w FROM $t WHERE event_ts >= %d AND status IN ('confirmed','waitlist') AND ( %d = 1 OR event_key <> %s ) GROUP BY event_key, event_ts ORDER BY event_ts ASC LIMIT 12", time() - 6 * HOUR_IN_SECONDS, $test, cic_test_event_key() ) );
	return array_values(
		array_map(
			function ( $r ) {
				return [
					'title'     => $r->title,
					'loc'       => $r->loc,
					'when'      => wp_date( 'D, M j · g:i a', (int) $r->event_ts, function_exists( 'cic_ev_tz' ) ? cic_ev_tz() : null ),
					'ts'        => (int) $r->event_ts,
					'confirmed' => (int) $r->c,
					'waitlist'  => (int) $r->w,
					'cap'       => cic_signup_cap( $r->event_key ),
					'url'       => cic_admin_url(
						'cic-events',
						'signups',
						[
							'key' => $r->event_key,
							'ts'  => (int) $r->event_ts,
						]
					),
				];
			},
			(array) $rows
		)
	);
}

/** Account totals by kind, and how many joined in the last 30 days. */
function cic_dash_accounts() {
	$c     = count_users();
	$r     = $c['avail_roles'] ?? [];
	$since = time() - 30 * DAY_IN_SECONDS;
	$new   = ( new WP_User_Query( // counted, not loaded
		[
			'meta_key'     => 'cic_approved_at',
			'meta_value'   => $since,
			'meta_compare' => '>=',
			'meta_type'    => 'NUMERIC',
			'fields'       => 'ID',
			'number'       => 1,
			'count_total'  => true,
		]
	) )->get_total();
	return [
		'students' => (int) ( $r['ci_student'] ?? 0 ),
		'faculty'  => (int) ( $r['ci_faculty'] ?? 0 ),
		'partners' => (int) ( $r['ci_employer'] ?? 0 ) + (int) ( $r['ci_community'] ?? 0 ),
		'alumni'   => (int) ( $r['ci_alumni'] ?? 0 ),
		'new'      => $new,
	];
}

function cic_dash_activity() {
	global $wpdb;
	$t    = cic_acct_tables()['log'];
	$rows = $wpdb->get_results( "SELECT * FROM $t WHERE action NOT IN ('signed_in','file_viewed','profile_viewed') ORDER BY id DESC LIMIT 10" );
	return array_map(
		function ( $r ) {
			$s = cic_log_subject( $r );
			$a = $r->actor_id ? get_userdata( $r->actor_id ) : null;
			return [
				'what'   => cic_log_label( $r->action ),
				'who'    => $s ? $s->display_name : '',
				'detail' => cic_log_detail( $r ),
				'by'     => $a && ( ! $s || $a->ID !== $s->ID ) ? $a->display_name : '',
				'at'     => strtotime( $r->at . ' UTC' ),
				'url'    => $s ? cic_acct_url( [ 'user' => $s->ID ] ) : '',
			];
		},
		(array) $rows
	);
}

/** The measures of success, for this academic year (since August 1). */
function cic_dash_measures() {
	if ( ! function_exists( 'cic_report' ) ) {
		return [];
	}
	$y = (int) wp_date( 'Y' );
	if ( (int) wp_date( 'n' ) < 8 ) {
		$y--;
	}
	$a = ( new DateTime( $y . '-08-01 00:00', wp_timezone() ) )->getTimestamp();
	// the report walks every account and submission, so it's kept for an hour rather than rebuilt on each dashboard load
	$c = get_transient( 'cic_dash_measures' );
	if ( is_array( $c ) && ( $c['a'] ?? 0 ) === $a ) {
		return $c['v'];
	}
	$r = cic_report( 'measures', $a, time() );
	$v = [
		'since' => wp_date( 'F j, Y', $a ),
		'rows'  => $r ? $r[3] : [],
		'asOf'  => time(),
	];
	set_transient(
		'cic_dash_measures',
		[
			'a' => $a,
			'v' => $v,
		],
		HOUR_IN_SECONDS
	);
	return $v;
}

function cic_dash_links() {
	$a = fn( $p ) => admin_url( $p );
	return [
		[ 'Accounts', 'Approve, edit and act on behalf of accounts', cic_acct_url() ],
		[ 'Reports', 'Measures, sign-ups, jobs and advising, with CSV', cic_admin_url( 'cic-reports' ) ],
		[ 'Invitations', 'Invite partners, alumni and students', cic_acct_url( [ 'tab' => 'invites' ] ) ],
		[ 'Event sign-ups', 'Who’s coming, waitlists and check-in', cic_admin_url( 'cic-events', 'signups' ) ],
		[ 'Advising', 'Requests waiting to confirm and open times', $a( 'admin.php?page=cic-advising' ) ],
		[ 'Inquiries', 'Everything sent through the contact form', $a( 'edit.php?post_type=ci_inquiry' ) ],
		[ 'Job board feed', 'Where the job board reads its postings', cic_admin_url( 'cic-jobs', 'settings' ) ],
		[ 'All events', 'Add and change Events, and see their sign-ups', cic_admin_url( 'cic-events', 'events' ) ],
		[ 'Pages', 'Edit any page’s sections and wording', $a( 'edit.php?post_type=page' ) ],
		[ 'Site Content', 'Pages, portfolios, pathways and menus', $a( 'admin.php?page=cic-content' ) ],
		[ 'Menus and footer', 'Header and footer links and wording', $a( 'nav-menus.php' ) ],
		[ 'Settings', 'Accounts, administration, emails, analytics', cic_admin_url( 'cic-settings' ) ],
	];
}

/** A post title as typed, for account.js, which escapes it: get_the_title() writes & as &#038; and a title saved without unfiltered_html keeps & as &amp;. */
function cic_dash_decode( $s ) {
	return html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * WordPress Home's My tasks (cic_home_task_rows()) for the account page: each task's title and what it's about decoded,
 * since they're post titles (a title saved without unfiltered_html keeps & as &amp;) and account.js escapes them again.
 */
function cic_dash_task_rows_decoded() {
	$d         = cic_home_task_rows();
	$d['rows'] = array_map(
		fn( $t ) => [
			'title' => cic_dash_decode( $t['title'] ),
			'about' => cic_dash_decode( $t['about'] ),
		] + $t,
		$d['rows']
	);
	return $d;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/me/admin',
			[
				'methods'             => 'GET',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'callback'            => function () {
					$queue    = cic_dash_queue(); // the same five lists the Needs review tab counts, so they're read once
					$advising = cic_dash_advising(); // read once, for the Advising tab, Needs attention and Coming up
					return [
						'queue'        => $queue,
						'advising'     => $advising,
						// WordPress Home's Needs attention, Coming up and My tasks, from the functions Home draws, so the two pages agree
						'attention'    => cic_home_attention_cards( $queue, $advising ),
						'coming'       => [
							// decoded here, not in cic_home_coming_rows(): get_the_title() writes & as &#038;, which Home's esc_html()
							// leaves alone but account.js's esc() would escape again
							'rows' => array_map(
								fn( $r ) => [ 'title' => cic_dash_decode( $r['title'] ) ] + $r,
								cic_home_coming_rows( 8, $advising )
							),
							'all'  => cic_admin_url( 'cic-events' ),
						],
						'tasks'        => cic_rel_can() ? cic_dash_task_rows_decoded() : null, // Staff tasks are for people with Manage relationships
						'inquiries'    => cic_dash_inquiries(),
						'events'       => cic_dash_events(),
						'accounts'     => cic_dash_accounts(),
						'activity'     => cic_dash_activity(),
						'measures'     => cic_dash_measures(),
						'links'        => cic_dash_links(),
						'pendingCount' => count( $queue ),
					];
				},
			]
		);
	}
);
