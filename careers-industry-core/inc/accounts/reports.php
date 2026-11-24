<?php
/**
 * Administrators (create, promote, remove) and activity reports with CSV export.
 * Reports read the accounts, submissions and sign-up records directly; reports built from the activity log
 * (who viewed student profiles) only reach back 90 days, because the log is kept for 90 days.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Administrators ---------- */
cic_email_def(
	'admin_added',
	[
		'group'   => 'Accounts',
		'label'   => 'Made an Administrator',
		'to'      => 'Someone you make an Administrator',
		'subject' => 'You’re now an Administrator on Careers & Industry',
		'body'    => "# You’re an Administrator\n\n{by} made you an Administrator of the Careers & Industry site. Sign in with your Illinois NetID.\n\n[Sign in with NetID]({signin_url})",
		'vars'    => [
			'by'         => 'The Administrator who added them',
			'signin_url' => 'The NetID sign-in link',
		],
		'sample'  => [
			'by'         => 'Dana Ortiz',
			'signin_url' => admin_url(),
		],
	]
);
function cic_admins_actions() {
	if ( empty( $_POST['cic_adm_do'] ) || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	check_admin_referer( 'cic_adm_do' );
	$do = sanitize_key( $_POST['cic_adm_do'] );
	if ( $do === 'add' ) {
		$netid = strtolower( preg_replace( '/@illinois\.edu$/i', '', sanitize_text_field( wp_unslash( $_POST['netid'] ?? '' ) ) ) );
		if ( ! preg_match( '/^[a-z][a-z0-9]{1,15}$/', $netid ) ) {
			return 'Enter a NetID (letters and numbers, without @illinois.edu).';
		}
		$login = $netid . '@illinois.edu';
		$u     = get_user_by( 'login', $login ) ?: get_user_by( 'email', $login );
		if ( $u ) {
			if ( user_can( $u, 'manage_options' ) ) {
				return esc_html( $u->display_name ) . ' is already an Administrator.';
			}
			$prev = reset( $u->roles );
			if ( $prev ) {
				update_user_meta( $u->ID, 'cic_prev_role', $prev );
			}
			$u->set_role( 'administrator' );
			update_user_meta( $u->ID, 'cic_status', 'approved' );
		} else {
			$first = sanitize_text_field( wp_unslash( $_POST['first'] ?? '' ) );
			$last  = sanitize_text_field( wp_unslash( $_POST['last'] ?? '' ) );
			$id    = wp_insert_user(
				[
					'user_login'   => $login,
					'user_email'   => $login,
					'user_pass'    => wp_generate_password( 40, true, true ),
					'role'         => 'administrator',
					'first_name'   => $first,
					'last_name'    => $last,
					'display_name' => trim( "$first $last" ) ?: $netid,
				]
			);
			if ( is_wp_error( $id ) ) {
				return $id->get_error_message();
			}
			$u = get_userdata( $id );
			update_user_meta( $id, 'cic_status', 'approved' );
		}
		cic_log( 'admin_created', $u->ID, 'NetID ' . $netid );
		cic_email(
			'admin_added',
			$u->user_email,
			[
				'by'         => wp_get_current_user()->display_name,
				'signin_url' => cic_netid_login_url( admin_url() ),
			]
		);
		return esc_html( $u->display_name ) . ' is now an Administrator. They sign in with their NetID.';
	}
	if ( $do === 'remove' ) {
		$uid = absint( $_POST['user'] ?? 0 );
		$u   = get_userdata( $uid );
		if ( ! $u || ! user_can( $u, 'manage_options' ) ) {
			return '';
		}
		if ( $uid === get_current_user_id() ) {
			return 'You can’t remove yourself. Ask another Administrator.';
		}
		if ( count(
			get_users(
				[
					'role'   => 'administrator',
					'fields' => 'ID',
				]
			)
		) < 2 ) {
			return 'The site needs at least one Administrator.';
		}
		$prev = (string) get_user_meta( $uid, 'cic_prev_role', true );
		$role = ( $prev && $prev !== 'administrator' && get_role( $prev ) ) ? $prev : 'ci_faculty';
		$u->set_role( $role );
		delete_user_meta( $uid, 'cic_prev_role' );
		cic_log( 'admin_removed', $uid, 'Now ' . ( wp_roles()->role_names[ $role ] ?? $role ) );
		return esc_html( $u->display_name ) . ' is no longer an Administrator.';
	}
	return '';
}
function cic_accounts_admins() {
	$admins = get_users(
		[
			'role'    => 'administrator',
			'orderby' => 'display_name',
		]
	);
	echo '<p>Administrators have full access: the WordPress dashboard, every account, the review queue and reports. Only Administrators can make someone an Administrator. They sign in with their NetID.</p>';
	echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Administrator</th><th>Sign-in</th><th></th></tr></thead><tbody>';
	foreach ( $admins as $u ) {
		echo '<tr><td><strong>' . esc_html( $u->display_name ) . '</strong>' . ( $u->ID === get_current_user_id() ? ' <span class="description">(you)</span>' : '' ) . '<br><span class="description">' . esc_html( $u->user_email ) . '</span></td><td>' . ( preg_match( '/@illinois\.edu$/i', $u->user_login ) ? 'NetID ' . esc_html( cic_user_netid( $u ) ) : 'Site account (' . esc_html( $u->user_login ) . ')' ) . '</td><td>';
		if ( $u->ID !== get_current_user_id() && count( $admins ) > 1 ) {
			echo '<form method="post">';
			wp_nonce_field( 'cic_adm_do' );
			echo '<input type="hidden" name="user" value="' . (int) $u->ID . '"><button class="button-link-delete" name="cic_adm_do" value="remove" onclick="return confirm(\'Remove ' . esc_js( $u->display_name ) . ' as an Administrator?\')">Remove</button></form>'; }
		echo '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<h2 class="title" style="margin-top:24px">Make someone an Administrator</h2><p class="description">Enter their NetID. If they already have an account, it’s promoted; if not, one is created and linked the first time they sign in with Illinois Login. They get an email.</p>';
	echo '<form method="post" style="max-width:900px">';
	wp_nonce_field( 'cic_adm_do' );
	echo '<p><input name="netid" class="regular-text" placeholder="NetID" required aria-label="NetID"> <input name="first" placeholder="First name" aria-label="First name"> <input name="last" placeholder="Last name" aria-label="Last name"></p>';
	echo '<p><button class="button button-primary" name="cic_adm_do" value="add" onclick="return confirm(\'Give this person full Administrator access?\')">Make Administrator</button></p></form>';
}

/* ---------- Reports ---------- */
function cic_report_range() {
	$to   = sanitize_text_field( wp_unslash( $_GET['to'] ?? '' ) );
	$from = sanitize_text_field( wp_unslash( $_GET['from'] ?? '' ) );
	$tz   = wp_timezone();
	if ( null === cic_day_end( $to, $tz ) ) { // not a real date (2026-13-45 too): today
		$to = wp_date( 'Y-m-d' );
	}
	if ( null === cic_day_end( $from, $tz ) ) {
		$from = wp_date( 'Y-m-d', strtotime( '-12 months' ) );
	}
	return [ $from, $to, ( new DateTime( $from . ' 00:00:00', $tz ) )->getTimestamp(), cic_day_end( $to, $tz ) ];
}
const CIC_KIND_LABELS = [
	'admin'     => 'Administrator',
	'student'   => 'Student',
	'faculty'   => 'Faculty',
	'employer'  => 'Employer Partner',
	'community' => 'Community Partner',
	'alumni'    => 'Alumni',
	'pending'   => 'Pending',
	''          => 'Deleted or other',
];

/** Each report: [ title, description, headers, rows ]. */
function cic_report( $key, $a, $b ) {
	global $wpdb;
	$t     = cic_acct_tables();
	$users = fn() => get_users(
		[
			'role__in' => [ 'ci_student', 'ci_faculty', 'ci_employer', 'ci_community', 'ci_alumni', 'ci_pending' ],
			'number'   => -1,
		]
	);
	switch ( $key ) {
		case 'accounts':
			$m    = [];
			$turn = [];
			foreach ( $users() as $u ) {
				$reg  = strtotime( $u->user_registered . ' UTC' );
				$k    = cic_user_kind( $u );
				$role = $k === 'pending' ? 'Pending (' . ( get_user_meta( $u->ID, 'cic_req_role', true ) ?: 'not chosen' ) . ')' : CIC_KIND_LABELS[ $k ];
				if ( $reg >= $a && $reg <= $b ) {
					$mo                = wp_date( 'Y-m', $reg );
					$m[ $mo ][ $role ] = ( $m[ $mo ][ $role ] ?? 0 ) + 1; }
				$ap = (int) get_user_meta( $u->ID, 'cic_approved_at', true );
				$st = (int) get_user_meta( $u->ID, 'cic_onboarded', true ) ?: $reg;
				if ( $ap >= $a && $ap <= $b && ! get_user_meta( $u->ID, 'cic_converted', true ) ) {
					$turn[ CIC_KIND_LABELS[ $k ] ?? $k ][] = max( 0, ( $ap - $st ) / DAY_IN_SECONDS );
				}
			}
			ksort( $m );
			$rows = [];
			foreach ( $m as $mo => $r ) {
				foreach ( $r as $role => $n ) {
					$rows[] = [ $mo, $role, $n ];
				}
			}
			foreach ( $turn as $role => $d ) {
				$rows[] = [ 'Approval time', $role, count( $d ) . ' approved, average ' . round( array_sum( $d ) / count( $d ), 1 ) . ' days' ];
			}
			return [ 'New accounts by role and month', 'Accounts created in the date range, and how long approval took (from when they finished setting up).', [ 'Month', 'Role', 'Accounts' ], $rows ];
		case 'jobs':
			$by = [];
			foreach ( get_posts(
				[
					'post_type'   => 'ci_job_sub',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
					'date_query'  => [
						[
							'after'     => wp_date( 'Y-m-d H:i:s', $a ), // post_date is in the site's time
							'before'    => wp_date( 'Y-m-d H:i:s', $b ),
							'inclusive' => true,
						],
					],
				]
			) as $pid ) {
				$j        = cic_job_data( $pid );
				$k        = $j['org'] ?: $j['by'] . ' (no organization)';
				$by[ $k ] = $by[ $k ] ?? [ 0, 0, 0, 0 ];
				$by[ $k ][0]++;
				if ( in_array( $j['status'], [ 'live', 'closed' ], true ) && get_post_meta( $pid, 'cic_live_at', true ) ) {
					$by[ $k ][1]++;
				} elseif ( $j['status'] === 'declined' ) {
					$by[ $k ][2]++;
				} elseif ( $j['status'] === 'pending' ) {
					$by[ $k ][3]++;
				}
			}
			ksort( $by );
			return [ 'Jobs submitted and approved', 'By organization (or submitter), for jobs submitted in the date range.', [ 'Organization or submitter', 'Submitted', 'Approved', 'Declined', 'Waiting' ], array_map( fn( $k, $v ) => array_merge( [ $k ], $v ), array_keys( $by ), $by ) ];
		case 'proposals':
			$rows = [];
			foreach ( get_posts(
				[
					'post_type'   => 'ci_proposal',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
					'date_query'  => [
						[
							'after'     => wp_date( 'Y-m-d H:i:s', $a ), // post_date is in the site's time
							'before'    => wp_date( 'Y-m-d H:i:s', $b ),
							'inclusive' => true,
						],
					],
				]
			) as $pid ) {
				$p      = cic_prop_data( $pid );
				$rows[] = [ wp_date( 'Y-m-d', $p['submitted'] ), $p['kindLabel'], $p['title'], $p['by'], $p['org'], CIC_SUB_LABELS[ $p['status'] ] ?? $p['status'] ];
			}
			return [ 'Events and proposals', 'Everything submitted in the date range.', [ 'Submitted', 'Kind', 'Title', 'By', 'Organization', 'Status' ], $rows ];
		case 'events':
			$rs   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['signups']} WHERE event_ts BETWEEN %d AND %d ORDER BY event_ts ASC", $a, $b ) );
			$ev   = [];
			$role = [];
			foreach ( (array) $rs as $r ) {
				$k        = $r->event_key . $r->event_ts;
				$ev[ $k ] = $ev[ $k ] ?? [ wp_date( 'Y-m-d', $r->event_ts ), $r->event_title, 0, 0, 0, 0 ];
				$i        = [
					'confirmed' => 2,
					'waitlist'  => 3,
					'cancelled' => 4,
				][ $r->status ] ?? 4;
				$ev[ $k ][ $i ]++;
				if ( $r->checked_in ) {
					$ev[ $k ][5]++;
				}
				$rl = CIC_KIND_LABELS[ cic_user_kind( (int) $r->user_id ) ] ?? 'Other';
				if ( $r->status === 'confirmed' ) {
					$role[ $rl ] = $role[ $rl ] ?? [ 0, 0 ];
					$role[ $rl ][0]++;
					if ( $r->checked_in ) {
						$role[ $rl ][1]++;
					}
				}
			}
			$rows = array_values( $ev );
			foreach ( $role as $rl => $v ) {
				$rows[] = [ 'By role', $rl, $v[0], '', '', $v[1] ];
			}
			return [ 'Event sign-ups and attendance', 'Events in the date range: sign-ups, waitlists, cancellations and check-ins, then totals by role.', [ 'Date', 'Event', 'Signed up', 'Waitlist', 'Cancelled', 'Checked in' ], $rows ];
		case 'interests':
			return cic_ci_report();
		case 'sharing':
			$g = [];
			foreach ( get_users(
				[
					'role'   => 'ci_student',
					'number' => -1,
				]
			) as $u ) {
				$k        = ( cic_user_major_label( $u->ID ) ?: '—' ) . '|' . ( get_user_meta( $u->ID, 'cic_grad_year', true ) ?: '—' );
				$p        = cic_profile( $u->ID );
				$files    = cic_files( $u->ID );
				$complete = ( $p['about'] || $p['experience'] ) && ! empty( $files['resume'] );
				$g[ $k ]  = $g[ $k ] ?? [ 0, 0, 0, 0 ];
				$g[ $k ][0]++;
				if ( $complete ) {
					$g[ $k ][1]++;
				} if ( function_exists( 'cic_student_shares' ) && cic_student_shares( $u->ID ) ) {
					$g[ $k ][2]++;
					if ( in_array( 'career_interests', cic_student_shares( $u->ID ), true ) ) {
						$g[ $k ][3]++;
					}
				}
			}
			ksort( $g );
			$rows = [];
			foreach ( $g as $k => $v ) {
				[ $maj, $yr ] = explode( '|', $k );
				$rows[]       = [ $maj, $yr, $v[0], $v[1], $v[2], $v[3], $v[0] ? round( 100 * $v[2] / $v[0] ) . '%' : '—' ]; }
			return [ 'Students: profiles and sharing', 'Today’s numbers, by major and class year. A complete profile has an about or experience section and a resume.', [ 'Major', 'Class of', 'Students', 'Complete profile', 'Sharing', 'Sharing interests', 'Share rate' ], $rows ];
		case 'views':
			$rs   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['log']} WHERE action IN ('profile_viewed','file_viewed') AND at BETWEEN %s AND %s ORDER BY id DESC LIMIT 5000", gmdate( 'Y-m-d H:i:s', $a ), gmdate( 'Y-m-d H:i:s', $b ) ) );
			$rows = [];
			foreach ( (array) $rs as $r ) {
				$v      = get_userdata( $r->actor_id );
				$s      = get_userdata( $r->subject_id );
				$o      = $v && function_exists( 'cic_user_org' ) ? cic_user_org( $v->ID ) : 0;
				$rows[] = [ cic_fmt_mysql( $r->at ), $v ? $v->display_name : 'Deleted account', $v ? ( CIC_KIND_LABELS[ cic_user_kind( $v ) ] ?? '' ) : '', $o ? cic_ptitle( $o ) : '', $s ? $s->display_name : 'Deleted account', $r->action === 'file_viewed' ? 'Opened ' . $r->detail : 'Profile' ]; }
			return [ 'Who viewed student profiles', 'Profiles and files opened by faculty, partners and alumni. The activity log keeps 90 days, so this report can’t reach further back.', [ 'When', 'Viewer', 'Viewer role', 'Organization', 'Student', 'What' ], $rows ];
		case 'invites':
			$rs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['invites']} WHERE created BETWEEN %s AND %s", gmdate( 'Y-m-d H:i:s', $a ), gmdate( 'Y-m-d H:i:s', $b ) ) );
			$by = [];
			foreach ( (array) $rs as $r ) {
				$u        = get_userdata( $r->inviter_id );
				$k        = $u ? $u->display_name : 'Deleted account';
				$by[ $k ] = $by[ $k ] ?? [ 0, 0, 0 ];
				$by[ $k ][0]++;
				if ( in_array( $r->status, [ 'joined', 'accepted', 'approved', 'declined' ], true ) ) {
					$by[ $k ][1]++;
				} if ( $r->status === 'approved' ) {
					$by[ $k ][2]++;
				}
			}
			ksort( $by );
			return [ 'Invitations', 'Invitations sent in the date range, by who sent them.', [ 'Sent by', 'Sent', 'Accepted', 'Approved' ], array_map( fn( $k, $v ) => array_merge( [ $k ], $v ), array_keys( $by ), $by ) ];
		case 'advising':
			$m = [];
			foreach ( get_posts(
				[
					'post_type'   => 'ci_adv_request',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
					'meta_query'  => [
						[
							'key'     => 'ci_start',
							'value'   => [ $a, $b ],
							'compare' => 'BETWEEN',
							'type'    => 'NUMERIC',
						],
					],
				]
			) as $pid ) {
				$mo       = wp_date( 'Y-m', (int) get_post_meta( $pid, 'ci_start', true ) );
				$s        = get_post_meta( $pid, 'ci_status', true );
				$m[ $mo ] = $m[ $mo ] ?? [ 0, 0, 0, 0 ];
				$m[ $mo ][0]++;
				if ( $s === 'confirmed' ) {
					$m[ $mo ][1]++;
				} elseif ( $s === 'cancelled' ) {
					$m[ $mo ][2]++;
				} elseif ( in_array( $s, [ 'declined', 'expired' ], true ) ) {
					$m[ $mo ][3]++;
				}
			}
			ksort( $m );
			return [ 'Advising sign-ups by month', 'Appointments in the date range. Advising records are deleted after the retention period in Advising settings.', [ 'Month', 'Requested', 'Confirmed', 'Cancelled', 'Declined or expired' ], array_map( fn( $k, $v ) => array_merge( [ $k ], $v ), array_keys( $m ), $m ) ];
		case 'measures':
			$idgd     = get_users( // only ID and GD students, not every student
				[
					'role'       => 'ci_student',
					'number'     => -1,
					'meta_query' => [
						[
							'key'     => 'cic_major',
							'value'   => [ 'id', 'gd' ],
							'compare' => 'IN',
						],
					],
				]
			);
			$complete = count(
				array_filter(
					$idgd,
					function ( $u ) {
						$p = cic_profile( $u->ID );
						$f = cic_files( $u->ID );
						return ( $p['about'] || $p['experience'] ) && ! empty( $f['resume'] );
					}
				)
			);
			$sharing  = count( array_filter( $idgd, fn( $u ) => function_exists( 'cic_student_shares' ) && cic_student_shares( $u->ID ) ) );
			$orgs     = function_exists( 'cic_orgs_all' ) ? count( array_intersect_key( cic_members_by_org(), array_flip( array_column( cic_orgs_all(), 'id' ) ) ) ) : 0; // one query for every organization's members
			$jobs     = count(
				get_posts(
					[
						'post_type'    => 'ci_job_sub',
						'post_status'  => 'any',
						'numberposts'  => -1,
						'fields'       => 'ids',
						'meta_key'     => 'cic_live_at',
						'meta_compare' => 'EXISTS',
						'date_query'   => [
							[
								'after'     => wp_date( 'Y-m-d H:i:s', $a ), // post_date is in the site's time
								'before'    => wp_date( 'Y-m-d H:i:s', $b ),
								'inclusive' => true,
							],
						],
					]
				)
			);
			$months   = max( 1, round( ( $b - $a ) / ( 30 * DAY_IN_SECONDS ) ) );
			$d        = [];
			foreach ( get_users( // only the accounts approved in the range, not every account
				[
					'role__in'   => [ 'ci_student', 'ci_faculty', 'ci_employer', 'ci_community', 'ci_alumni', 'ci_pending' ],
					'number'     => -1,
					'meta_query' => [
						[
							'key'     => 'cic_approved_at',
							'value'   => [ $a, $b ],
							'compare' => 'BETWEEN',
							'type'    => 'NUMERIC',
						],
					],
				]
			) as $u ) {
				$ap = (int) get_user_meta( $u->ID, 'cic_approved_at', true );
				$s0 = (int) get_user_meta( $u->ID, 'cic_onboarded', true ) ?: strtotime( $u->user_registered . ' UTC' );
				if ( $ap >= $a && $ap <= $b && ! get_user_meta( $u->ID, 'cic_converted', true ) ) {
					$d[] = ( $ap - $s0 ) / DAY_IN_SECONDS;
				}
			}
			$sg   = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(status='confirmed') c, SUM(checked_in IS NOT NULL) a FROM {$t['signups']} WHERE event_ts BETWEEN %d AND %d", $a, $b ) );
			$sen  = function_exists( 'cic_seniors' ) ? cic_seniors() : [
				'ready'   => [],
				'missing' => [],
			];
			$conv = count(
				get_users(
					[
						'meta_key'     => 'cic_converted',
						'meta_compare' => 'EXISTS',
						'fields'       => 'ID',
						'number'       => -1,
					]
				)
			);
			$pct  = fn( $n, $of ) => $of ? round( 100 * $n / $of ) . '% (' . $n . ' of ' . $of . ')' : '—';
			return [
				'Measures of success',
				'The measures from the requirements doc. Student and senior figures are today’s; the rest use the date range.',
				[ 'Measure', 'Value' ],
				[
					[ 'ID and GD students with a complete profile', $pct( $complete, count( $idgd ) ) ],
					[ 'ID and GD students sharing their profile', $pct( $sharing, count( $idgd ) ) ],
					[ 'Partner organizations with an approved member', $orgs ],
					[ 'Partner and faculty jobs approved', $jobs . ' (' . round( $jobs / $months, 1 ) . ' a month)' ],
					[ 'Average days from sign-up to approval', $d ? round( array_sum( $d ) / count( $d ), 1 ) : '—' ],
					[ 'Event sign-ups and attendance', (int) ( $sg->c ?? 0 ) . ' signed up, ' . (int) ( $sg->a ?? 0 ) . ' checked in' ],
					[ 'Seniors with a personal email (this year)', $pct( count( $sen['ready'] ), count( $sen['ready'] ) + count( $sen['missing'] ) ) ],
					[ 'Students converted to Alumni (all time)', $conv ],
				],
			];
	}
	return null;
}
const CIC_REPORTS = [
	'measures'  => 'Measures of success',
	'accounts'  => 'New accounts',
	'sharing'   => 'Profiles and sharing',
	'interests' => 'Career Interests',
	'events'    => 'Events',
	'jobs'      => 'Jobs',
	'proposals' => 'Proposals',
	'views'     => 'Profile views',
	'invites'   => 'Invitations',
	'advising'  => 'Advising',
];

function cic_accounts_reports() {
	[ $from, $to, $a, $b ] = cic_report_range();
	$r                     = sanitize_key( $_GET['r'] ?? 'measures' );
	if ( ! isset( CIC_REPORTS[ $r ] ) ) {
		$r = 'measures';
	}
	echo '<form method="get" class="cic-filter"><input type="hidden" name="page" value="cic-reports"><input type="hidden" name="tab" value="reports"><input type="hidden" name="r" value="' . esc_attr( $r ) . '">';
	echo '<label>From <input type="date" name="from" value="' . esc_attr( $from ) . '"></label> <label>to <input type="date" name="to" value="' . esc_attr( $to ) . '"></label> <button class="button">Update</button></form>';
	echo '<p>';
	foreach ( CIC_REPORTS as $k => $l ) {
		echo '<a class="button' . ( $k === $r ? ' button-primary' : '' ) . '" href="' . esc_url(
			cic_admin_url(
				'cic-reports',
				'reports',
				[
					'r'    => $k,
					'from' => $from,
					'to'   => $to,
				]
			)
		) . '">' . esc_html( $l ) . '</a> ';
	} echo '</p>';
	[ $title, $desc, $head, $rows ] = cic_report( $r, $a, $b );
	echo '<h2>' . esc_html( $title ) . '</h2><p class="description">' . esc_html( $desc ) . '</p>';
	echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cic_report_csv&r=' . $r . '&from=' . $from . '&to=' . $to ), 'cic_report_csv' ) ) . '">Download CSV</a></p>';
	if ( ! $rows ) {
		echo '<p>Nothing in this date range.</p>';
		return; }
	echo '<table class="widefat striped" style="max-width:1200px"><thead><tr>';
	foreach ( $head as $h ) {
		echo '<th>' . esc_html( $h ) . '</th>';
	} echo '</tr></thead><tbody>';
	foreach ( $rows as $row ) {
		echo '<tr>';
		foreach ( $row as $c ) {
			echo '<td>' . esc_html( (string) $c ) . '</td>';
		} echo '</tr>'; }
	echo '</tbody></table>';
}
add_action(
	'admin_post_cic_report_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_report_csv' );
		[ $from, $to, $a, $b ] = cic_report_range();
		$r                     = sanitize_key( $_GET['r'] ?? '' );
		if ( ! isset( CIC_REPORTS[ $r ] ) ) {
			wp_die( 'Unknown report.' );
		}
		[ $title, , $head, $rows ] = cic_report( $r, $a, $b );
		cic_log( 'report_export', 0, $title . ', ' . $from . ' to ' . $to );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="careers-industry-' . $r . '-' . $from . '-to-' . $to . '.csv"' );
		$o = fopen( 'php://output', 'w' );
		fwrite( $o, "\xEF\xBB\xBF" );
		fputcsv( $o, $head );
		foreach ( $rows as $row ) {
			fputcsv( $o, array_map( 'cic_csv_safe', $row ) ); // no spreadsheet formulas
		}
		fclose( $o );
		exit;
	}
);
