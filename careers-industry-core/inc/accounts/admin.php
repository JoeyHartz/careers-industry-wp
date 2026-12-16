<?php
/**
 * Admin screens: Careers & Industry › Accounts (all accounts, Needs review, one account, invitations, graduating)
 * and Careers & Industry › Event Sign-ups (counts, check-in, CSV).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cic_pending_users() {
	return get_users(
		[
			'role'       => 'ci_pending',
			'number'     => 500,
			'orderby'    => 'registered',
			'order'      => 'ASC',
			'meta_query' => [
				'relation' => 'OR',
				[
					'key'   => 'cic_status',
					'value' => 'pending',
				],
				[
					'key'     => 'cic_status',
					'compare' => 'NOT EXISTS',
				],
			],
		]
	);
}
function cic_emp_requests() {
	return array_values(
		array_filter(
			get_users(
				[
					'role'         => 'ci_alumni',
					'meta_key'     => 'cic_emp_req',
					'meta_compare' => 'EXISTS',
					'number'       => 500,
				]
			),
			fn( $u ) => ( cic_emp_req( $u->ID )['status'] ?? '' ) === 'pending'
		)
	);
}
function cic_pending_subs( $type ) {
	return get_posts(
		[
			'post_type'   => $type,
			'post_status' => 'any',
			'numberposts' => 200,
			'fields'      => 'ids',
			'meta_key'    => 'cic_status',
			'meta_value'  => 'pending',
			'orderby'     => 'date',
			'order'       => 'ASC',
		]
	);
}
/** Everything waiting for a decision: accounts, Employer Partner requests, jobs and proposals. */
function cic_pending_count() {
	return count( cic_pending_users() ) + count( cic_emp_requests() ) + count( cic_pending_subs( 'ci_job_sub' ) ) + count( cic_pending_subs( 'ci_proposal' ) ) + count( cic_org_list_requests() );
}
/** Every account linked to an organization, by name: [ org id => [ { ID, display_name }, … ] ], in one query. */
function cic_members_by_org() {
	global $wpdb;
	$out = [];
	foreach ( (array) $wpdb->get_results( "SELECT um.meta_value AS org, u.ID, u.display_name FROM {$wpdb->usermeta} um JOIN {$wpdb->users} u ON u.ID = um.user_id WHERE um.meta_key = 'cic_org' ORDER BY u.display_name ASC" ) as $r ) {
		$r->ID                  = (int) $r->ID;
		$out[ (int) $r->org ][] = $r;
	}
	return $out;
}
/** How many posts of a type each organization has: [ org id => n ]. */
function cic_count_by_org( $type ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT pm.meta_value AS org, COUNT(*) AS n FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = 'cic_org' AND p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft') GROUP BY pm.meta_value", $type ) );
	$out  = [];
	foreach ( (array) $rows as $r ) {
		$out[ (int) $r->org ] = (int) $r->n;
	}
	return $out;
}


add_action(
	'admin_init',
	function () {
		register_setting(
			'cic_acct',
			'cic_acct',
			[
				'type'              => 'array',
				'default'           => [],
				'sanitize_callback' => function ( $v ) {
					$v   = (array) $v;
					$out = [
						'live'        => empty( $v['live'] ) ? 0 : 1,
						'reminders'   => empty( $v['reminders'] ) ? 0 : 1,
						'seniors'     => empty( $v['seniors'] ) ? 0 : 1,
						'batch'       => max( 1, min( 100, (int) ( $v['batch'] ?? 20 ) ) ),
						'test'        => empty( $v['test'] ) ? 0 : 1,
						'test_cap'    => max( 0, min( 10000, (int) ( $v['test_cap'] ?? 1 ) ) ),
						'test_off'    => empty( $v['test_off'] ) ? 0 : 1,
						'external'    => empty( $v['external'] ) ? 0 : 1,
						'soon'        => empty( $v['soon'] ) ? 0 : 1,
						'convert'     => empty( $v['convert'] ) ? 0 : 1,
						'convert_day' => max( 1, min( 28, (int) ( $v['convert_day'] ?? 1 ) ) ),
					];
					if ( $out['test'] ) {
						cic_test_event_ts( true );
					}
					cic_log( 'settings', 0, wp_json_encode( $out ) );
					return $out;
				},
			]
		);
	}
);

/**
 * Roles an account can be given on its page: NetID accounts are Students or Faculty; partner and alumni logins are
 * Employer Partners, Community Partners or Alumni; local site accounts (Users › Add New, e.g. for testing) can be any.
 */
function cic_role_choices( $u ) {
	$netid = [
		'student' => 'Student',
		'faculty' => 'Faculty',
	];
	if ( cic_is_external( $u ) ) {
		return CIC_EXT_ROLES;
	}
	if ( preg_match( '/@illinois\.edu$/i', (string) $u->user_login ) ) {
		return $netid;
	}
	return $netid + CIC_EXT_ROLES;
}
function cic_acct_url( $args = [] ) {
	return add_query_arg( $args, admin_url( 'admin.php?page=cic-accounts' ) ); }
function cic_fmt_time( $ts ) {
	return $ts ? wp_date( 'M j, Y g:i a', (int) $ts ) : ''; }
function cic_fmt_mysql( $dt ) {
	return $dt ? wp_date( 'M j, Y g:i a', strtotime( $dt . ' UTC' ) ) : ''; }

/** Handle the Accounts screen's forms. Returns the message to show, a WP_Error when a decision was refused, or ''. */
function cic_accounts_actions() {
	if ( empty( $_POST['cic_acct_do'] ) || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	check_admin_referer( 'cic_acct_do' );
	$do   = sanitize_key( $_POST['cic_acct_do'] );
	$msg  = '';
	$note = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
	if ( $do === 'approve' || $do === 'decline' ) {
		$uid  = absint( $_POST['user'] ?? 0 );
		$role = sanitize_key( $_POST['role'] ?? '' );
		$org  = sanitize_key( wp_unslash( $_POST['org'] ?? '' ) ) === 'new' ? 'new' : absint( $_POST['org'] ?? 0 );
		$res  = cic_acct_decide( $uid, $do === 'approve', $role, $note, $org );
		$msg  = is_wp_error( $res ) ? $res : ( $do === 'approve' ? 'Approved. They’ve been emailed.' : 'Declined. They’ve been emailed.' );
	} elseif ( $do === 'bulk' ) {
		$n    = 0;
		$skip = 0;
		foreach ( array_map( 'absint', (array) ( $_POST['users'] ?? [] ) ) as $uid ) {
			if ( ! get_user_meta( $uid, 'cic_req_role', true ) || cic_is_external( $uid ) ) {
				continue; // only NetID people who finished setup
			}
			if ( get_user_meta( $uid, 'cic_req_role', true ) === 'faculty' ) {
				$skip++;
				continue; } // faculty see the student directory: approve one at a time
			if ( get_user_meta( $uid, 'cic_status', true ) !== 'pending' ) {
				continue; // never bulk-restore a suspended or removed account
			}
			if ( ! is_wp_error( cic_acct_decide( $uid, true ) ) ) {
				$n++;
			}
		}
		$msg = $n ? $n . ( $n === 1 ? ' account' : ' accounts' ) . ' approved as chosen. They’ve been emailed.' : 'Nothing approved. Select people who finished setting up their account.';
		if ( $skip ) {
			$msg .= ' ' . $skip . ( $skip === 1 ? ' faculty request was' : ' faculty requests were' ) . ' left for you to approve one at a time.';
		}
	} elseif ( $do === 'bulk_ext' ) {
		// partners and alumni: each with the role, organization and note chosen on their row (1.21.0)
		$approve = sanitize_key( wp_unslash( $_POST['bulk_decision'] ?? '' ) ) === 'approve';
		$n       = 0;
		$fail    = [];
		$rows    = (array) wp_unslash( $_POST['ext'] ?? [] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is sanitized below
		foreach ( $rows as $uid => $row ) {
			$uid = absint( $uid );
			if ( ! $uid || ! cic_is_external( $uid ) || get_user_meta( $uid, 'cic_status', true ) !== 'pending' ) {
				continue;
			}
			$row  = (array) $row;
			$role = sanitize_key( $row['role'] ?? '' );
			$org  = sanitize_key( $row['org'] ?? '' ) === 'new' ? 'new' : absint( $row['org'] ?? 0 );
			$res  = cic_acct_decide( $uid, $approve, $role, sanitize_textarea_field( $row['note'] ?? '' ), $org );
			if ( is_wp_error( $res ) ) {
				$fail[] = get_userdata( $uid )->display_name . ': ' . $res->get_error_message();
			} else {
				$n++;
			}
		}
		$msg = $n ? $n . ( $n === 1 ? ' account ' : ' accounts ' ) . ( $approve ? 'approved' : 'declined' ) . '. They’ve been emailed.' : 'Nothing changed. Tick the people to decide on.';
		if ( $fail ) {
			$msg .= ' Not done: ' . implode( '; ', $fail );
		}
	} elseif ( $do === 'edit' ) {
		$uid = absint( $_POST['user'] ?? 0 );
		$u   = get_userdata( $uid );
		if ( $u && ! cic_is_admin_user( $u ) ) {
			$changes  = [];
			$role     = sanitize_key( $_POST['role'] ?? '' );
			$ok_roles = array_merge( array_keys( cic_role_choices( $u ) ), [ 'pending' ] );
			if ( in_array( $role, $ok_roles, true ) && cic_user_kind( $u ) !== $role ) {
				if ( $role === 'pending' ) {
					$u->set_role( 'ci_pending' );
					update_user_meta( $uid, 'cic_status', 'pending' ); } else {
					$u->set_role( 'ci_' . $role );
					update_user_meta( $uid, 'cic_status', 'approved' ); }
					cic_log( 'role_changed', $uid, 'To ' . ucfirst( $role ) );
					$changes[] = 'role';
			}
			$major = sanitize_key( $_POST['major'] ?? '' );
			if ( isset( CIC_ACCT_MAJORS[ $major ] ) ) {
				update_user_meta( $uid, 'cic_major', $major );
				update_user_meta( $uid, 'cic_major_other', $major === 'other' ? sanitize_text_field( wp_unslash( $_POST['major_other'] ?? '' ) ) : '' ); }
			$y = absint( $_POST['grad_year'] ?? 0 );
			if ( $y ) {
				update_user_meta( $uid, 'cic_grad_year', $y );
			}
			if ( isset( $_POST['org'] ) ) {
				$org = absint( $_POST['org'] );
				$was = cic_user_org( $uid );
				if ( $org && $org !== $was && get_post_type( $org ) === 'ci_org' ) {
					cic_org_link( $uid, $org );
				} elseif ( ! $org && $was ) { // "—": no organization; the account keeps its role (Remove from organization takes access away)
					delete_user_meta( $uid, 'cic_org' );
					cic_org_list_req_drop( (int) $uid, $was );
					cic_log( 'org_left', $uid, cic_ptitle( $was ) );
				}
			}
			if ( isset( $_POST['title'] ) ) {
				update_user_meta( $uid, 'cic_title', sanitize_text_field( wp_unslash( $_POST['title'] ) ) );
			}
			cic_log( 'details_changed', $uid, cic_is_external( $u ) ? 'Role, organization or title' : 'Major ' . cic_user_major_label( $uid ) . ( $y ? ', ' . $y : '' ) );
			$msg = 'Saved.';
		}
	} elseif ( $do === 'delete' ) {
		$uid = absint( $_POST['user'] ?? 0 );
		$u   = get_userdata( $uid );
		if ( $u && ! cic_is_admin_user( $u ) && ! empty( $_POST['confirm'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $uid );
			wp_safe_redirect(
				cic_acct_url(
					[
						'tab' => 'all',
						'msg' => 'deleted',
					]
				)
			);
			exit;
		}
		$msg = new WP_Error( 'cic_acct', 'Tick the box to confirm deleting the account.' );
	} elseif ( $do === 'reagree' ) {
		update_option( 'cic_policy_version', wp_date( 'Y-m-d-His' ) );
		cic_log( 'settings', 0, 'Asked everyone to agree to the privacy notice and terms again' );
		$msg = 'Done. Everyone will be asked to agree again at their next visit to their account.';
	} elseif ( $do === 'mailq' ) {
		cic_mailq_run();
		$msg = 'Sent the next batch of queued emails.';
	} elseif ( $do === 'emp_approve' || $do === 'emp_decline' ) {
		$org = sanitize_key( wp_unslash( $_POST['org'] ?? '' ) ) === 'new' ? 'new' : absint( $_POST['org'] ?? 0 );
		$res = cic_emp_decide( absint( $_POST['user'] ?? 0 ), $do === 'emp_approve', $org, $note );
		$msg = is_wp_error( $res ) ? $res : ( $do === 'emp_approve' ? 'Approved as an Employer Partner. They’ve been emailed.' : 'Declined. They’ve been emailed.' );
	} elseif ( $do === 'orgs_move' ) {
		[ $ok, $text ] = cic_org_move_run( array_map( 'sanitize_key', (array) wp_unslash( $_POST['to'] ?? [] ) ), ! empty( $_POST['alumni_ok'] ) );
		cic_flash( $ok, $text );
		// back to the Organizations list, or to the move screen to fix it
		wp_safe_redirect( cic_admin_url( 'cic-orgs', '', $ok ? [] : [ 'move' => 1 ] ) );
		exit;
	} elseif ( $do === 'list_approve' || $do === 'list_decline' ) {
		$res = cic_org_list_decide( absint( $_POST['org'] ?? 0 ), 'list_approve' === $do, $note );
		$msg = is_wp_error( $res ) ? $res : ( 'list_approve' === $do ? 'Listed. They’ve been emailed.' : 'Declined. They’ve been emailed.' ); // an error shows as one
	} elseif ( $do === 'sub_approve' || $do === 'sub_decline' ) {
		$edits = [];
		foreach ( [ 'title', 'company', 'location', 'term', 'pay', 'note' ] as $k ) {
			if ( isset( $_POST[ 'e_' . $k ] ) ) {
				$edits[ $k ] = 'note' === $k ? sanitize_textarea_field( wp_unslash( $_POST[ 'e_' . $k ] ) ) : sanitize_text_field( wp_unslash( $_POST[ 'e_' . $k ] ) );
			}
		}
		foreach ( [
			'e_pay_min'    => 'payMin',
			'e_pay_max'    => 'payMax',
			'e_pay_period' => 'payPeriod',
			'e_benefits'   => 'benefits',
		] as $in => $k ) {
			if ( isset( $_POST[ $in ] ) && is_string( $_POST[ $in ] ) ) {
				$edits[ $k ] = wp_unslash( $_POST[ $in ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- raw: cic_sub_decide() cleans and checks it with cic_pay_fields()
			}
		}
		$res = cic_sub_decide( absint( $_POST['sub'] ?? 0 ), $do === 'sub_approve', $note, $edits );
		$msg = is_wp_error( $res ) ? $res : ( $do === 'sub_approve' ? 'Approved. The person who submitted it has been emailed.' : 'Done. The person who submitted it has been emailed.' );
	} elseif ( $do === 'sub_close' ) {
		$pid = absint( $_POST['sub'] ?? 0 );
		if ( get_post_type( $pid ) === 'ci_job_sub' ) {
			update_post_meta( $pid, 'cic_status', 'closed' );
			cic_log( 'job_closed', (int) get_post_meta( $pid, 'cic_by', true ), cic_ptitle( $pid ) . ' (by an Administrator)' );
			$msg = 'Job closed. It’s off the job board.'; }
	} elseif ( $do === 'suspend' || $do === 'reactivate' ) {
		$res = cic_acct_suspend( absint( $_POST['user'] ?? 0 ), $do === 'suspend', $note );
		$msg = is_wp_error( $res ) ? $res : ( $do === 'suspend' ? 'Suspended. They’re signed out and can’t use the account until you reactivate it.' : 'Reactivated.' );
	} elseif ( $do === 'org_remove' ) {
		cic_org_remove_member( absint( $_POST['user'] ?? 0 ) );
		$msg = 'Removed from the organization. They no longer have access; what the organization submitted stays.';
	} elseif ( $do === 'reset_2fa' ) {
		$uid = absint( $_POST['user'] ?? 0 );
		if ( cic_is_external( $uid ) ) {
			delete_user_meta( $uid, 'cic_2fa' );
			delete_user_meta( $uid, 'cic_2fa_secret' );
			delete_user_meta( $uid, 'cic_2fa_step' );
			cic_log( '2fa_reset', $uid, 'By an Administrator' );
			$msg = 'Two-step verification reset. They’ll set it up again at their next sign-in.'; }
	} elseif ( $do === 'invite' ) {
		$res = cic_invite_send( get_current_user_id(), sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ), sanitize_key( wp_unslash( $_POST['role'] ?? '' ) ), sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ) );
		$msg = is_wp_error( $res ) ? new WP_Error( 'cic_invite', implode( ' ', array_filter( array_merge( [ $res->get_error_message() ], array_values( (array) ( $res->get_error_data()['fields'] ?? [] ) ) ) ) ) ) : 'Invitation sent.';
	}
	return $msg;
}

function cic_accounts_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = cic_accounts_actions() ?: cic_perms_actions() ?: cic_convert_actions() ?: cic_admins_actions();
	if ( sanitize_key( wp_unslash( $_GET['msg'] ?? '' ) ) === 'deleted' ) {
		$msg = 'Account deleted.';
	}
	$tab = sanitize_key( $_GET['tab'] ?? 'all' ); // All accounts first; Needs review is &tab=pending (2026-12-15)
	$uid = absint( $_GET['user'] ?? 0 );
	$n   = cic_pending_count();
	echo '<div class="wrap cic-admin cic-accts"><h1>Accounts</h1>';
	if ( empty( cic_acct_opts()['live'] ) ) {
		echo '<div class="notice notice-info inline"><p><strong>Preview mode.</strong> Visitors don’t see Sign in yet; people who are signed in see everything. Switch accounts on for everyone in <a href="' . esc_url( cic_admin_url( 'cic-settings', 'accounts' ) ) . '">Settings › Accounts</a>.</p></div>';
	}
	if ( is_wp_error( $msg ) ) { // only when the forms ran here, not before the page (admin-menu.php)
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $msg->get_error_message() ) . '</p></div>';
	} elseif ( $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<nav class="nav-tab-wrapper">';
	foreach ( [
		'all'        => 'All accounts',
		'pending'    => 'Needs review' . ( $n ? ' (' . $n . ')' : '' ),
		'invites'    => 'Invitations',
		'graduating' => 'Graduating',
	] as $k => $l ) {
		echo '<a class="nav-tab' . ( ( $uid ? 'all' : $tab ) === $k ? ' nav-tab-active' : '' ) . '" href="' . esc_url( cic_acct_url( [ 'tab' => $k ] ) ) . '">' . esc_html( $l ) . '</a>';
	}
	echo '</nav>';
	if ( $uid ) {
		cic_accounts_one( $uid );
	} elseif ( $tab === 'pending' ) {
		cic_accounts_queue();
	} elseif ( $tab === 'invites' ) {
		cic_accounts_invites();
	} elseif ( $tab === 'graduating' ) {
		cic_accounts_graduating();
	} else {
		cic_accounts_all();
	}
	echo '</div>';
}

function cic_acct_row_meta( $u ) {
	$req = get_user_meta( $u->ID, 'cic_req_role', true );
	if ( ! $req ) {
		return '<span class="description">Hasn’t finished setup</span>';
	}
	if ( cic_is_external( $u ) ) {
		$bits = [ CIC_EXT_ROLES[ $req ] ?? $req ];
		if ( $req === 'alumni' ) {
			$bits[] = ( CIC_ACCT_MAJORS[ get_user_meta( $u->ID, 'cic_alum_program', true ) ] ?? '—' ) . ' ' . get_user_meta( $u->ID, 'cic_alum_year', true );
		} else {
			$bits[] = get_user_meta( $u->ID, 'cic_title', true ) . ' at ' . get_user_meta( $u->ID, 'cic_org_name', true );
		}
		return esc_html( implode( ' · ', array_filter( $bits ) ) ) . ( get_user_meta( $u->ID, 'cic_personal_email', true ) ? ' <span class="cic-st cic-st--pending">Personal email</span>' : '' );
	}
	$bits = [ ucfirst( $req ) ];
	if ( $req === 'student' ) {
		$bits[] = cic_user_major_label( $u->ID ) ?: '—';
		$bits[] = 'Class of ' . ( get_user_meta( $u->ID, 'cic_grad_year', true ) ?: '—' ); }
	return esc_html( implode( ' · ', $bits ) );
}

function cic_accounts_queue() {
	$all     = cic_pending_users();
	$pending = array_values( array_filter( $all, fn( $u ) => ! cic_is_external( $u ) ) );
	$ext     = array_values( array_filter( $all, fn( $u ) => cic_is_external( $u ) ) );
	$emp     = cic_emp_requests();
	$jobs    = cic_pending_subs( 'ci_job_sub' );
	$props   = cic_pending_subs( 'ci_proposal' );
	$lists   = cic_org_list_requests();
	if ( ! $all && ! $emp && ! $jobs && ! $props && ! $lists ) {
		echo '<div class="cic-empty"><p><strong>All caught up.</strong> New accounts, jobs, proposals and listing requests appear here when they need a decision.</p></div>';
	}
	if ( $ext ) {
		cic_queue_external( $ext );
	}
	if ( $emp ) {
		cic_queue_emp( $emp );
	}
	if ( $lists ) {
		cic_queue_listing( $lists );
	}
	if ( $jobs ) {
		cic_queue_jobs( $jobs );
	}
	if ( $props ) {
		cic_queue_props( $props );
	}
	if ( $pending ) {
		cic_queue_netid( $pending );
	}
	cic_queue_declined();
}

function cic_org_select( $name, $selected = 0, $typed = '', $domain = '' ) {
	$h = '<select name="' . esc_attr( $name ) . '" aria-label="Organization"><option value="">Organization…</option>'; // no visible label beside it in the queue rows
	if ( $typed !== '' ) {
		$h .= '<option value="new"' . ( ! $selected ? ' selected' : '' ) . '>Create “' . esc_html( $typed ) . '”' . ( $domain ? ' (' . esc_html( $domain ) . ')' : '' ) . '</option>';
	}
	foreach ( cic_orgs_all() as $o ) {
		$h .= '<option value="' . (int) $o['id'] . '"' . selected( $selected, $o['id'], false ) . '>' . esc_html( $o['name'] ) . ( $o['domains'] ? ' (' . esc_html( implode( ', ', $o['domains'] ) ) . ')' : '' ) . '</option>';
	}
	return $h . '</select>';
}

function cic_queue_external( $list ) {
	echo '<h2>Partner and alumni accounts</h2><p class="description">These people confirmed their email and set up two-step verification. Choose the role and, for partners, the organization. An organization is suggested when their email domain or invitation matches one.</p>';
	if ( count( $list ) > 1 ) {
		echo '<form method="post" id="cic-bulk-ext" class="cic-bulk-ext">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="cic_acct_do" value="bulk_ext"><p><button class="button button-primary" name="bulk_decision" value="approve" onclick="return confirm(\'Approve the selected people with the role and organization chosen on each row?\')">Approve selected</button> <button class="button" name="bulk_decision" value="decline" onclick="return confirm(\'Decline the selected people? They will be emailed.\')">Decline selected</button> <span class="description">Each person gets the role, organization and note chosen on their row.</span></p></form>';
		// the ticked rows' choices go with the bulk form
		echo "<script>document.getElementById('cic-bulk-ext').addEventListener('submit',function(e){var f=e.target;f.querySelectorAll('.cic-x').forEach(function(x){x.remove();});document.querySelectorAll('.cic-pick-ext:checked').forEach(function(c){var row=c.closest('tr'),id=c.value;['role','org','note'].forEach(function(k){var el=row.querySelector('[name='+k+']');if(!el)return;var h=document.createElement('input');h.type='hidden';h.className='cic-x';h.name='ext['+id+']['+k+']';h.value=el.value;f.appendChild(h);});});});</script>";
	}
	echo '<table class="widefat striped cic-queue"><thead><tr>' . ( count( $list ) > 1 ? '<td class="check-column"><input type="checkbox" aria-label="Select all" onclick="document.querySelectorAll(\'.cic-pick-ext\').forEach(function(c){c.checked=this.checked}.bind(this))"></td>' : '' ) . '<th>Person</th><th>Asked for</th><th>Signed up</th><th style="width:48%">Decision</th></tr></thead><tbody>';
	foreach ( $list as $u ) {
		$req      = get_user_meta( $u->ID, 'cic_req_role', true );
		$personal = get_user_meta( $u->ID, 'cic_personal_email', true );
		$sug      = (int) get_user_meta( $u->ID, 'cic_invite_org', true ) ?: cic_org_for_email( $u->user_email );
		$by       = (int) get_user_meta( $u->ID, 'cic_invited_by', true );
		$byu      = $by ? get_userdata( $by ) : null;
		echo '<tr>' . ( count( $list ) > 1 ? '<th class="check-column"><input class="cic-pick-ext" type="checkbox" value="' . (int) $u->ID . '" aria-label="Select ' . esc_attr( $u->display_name ) . '"></th>' : '' ) . '<td><strong><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a></strong><br><span class="description">' . esc_html( $u->user_email ) . '</span>' . ( $byu ? '<br><span class="description">Invited by ' . esc_html( $byu->display_name ) . '</span>' : '' ) . '</td>';
		echo '<td>' . cic_acct_row_meta( $u ) . '</td><td>' . esc_html( cic_fmt_mysql( $u->user_registered ) ) . '</td><td>';
		echo '<form method="post" class="cic-decide">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="user" value="' . (int) $u->ID . '"><select name="role" aria-label="Role">';
		foreach ( CIC_EXT_ROLES as $rk => $rl ) {
			echo '<option value="' . esc_attr( $rk ) . '"' . selected( $req, $rk, false ) . '>' . esc_html( $rl ) . '</option>';
		}
		echo '</select> ';
		if ( $req !== 'alumni' ) {
			echo cic_org_select( 'org', $sug, (string) get_user_meta( $u->ID, 'cic_org_name', true ), $personal ? '' : cic_email_domain( $u->user_email ) ) . ' ';
		}
		echo '<input type="text" name="note" placeholder="Optional note to them" class="regular-text"> <button class="button button-primary" name="cic_acct_do" value="approve">Approve</button> <button class="button" name="cic_acct_do" value="decline" onclick="return confirm(\'Decline this account? They will be emailed.\')">Decline</button>';
		if ( $personal ) {
			echo '<p class="description" style="margin:6px 0 0">Signed up with a personal email: pick their organization. A new organization made from this request gets no email domain; add one on the Organizations tab.</p>';
		}
		echo '</form></td></tr>';
	}
	echo '</tbody></table>';
}

function cic_queue_emp( $list ) {
	echo '<h2 style="margin-top:28px">Alumni asking to be Employer Partners</h2><p class="description">They confirmed their work email. Approving lets them post jobs and propose sponsored projects for that organization.</p><table class="widefat striped cic-queue"><tbody>';
	foreach ( $list as $u ) {
		$r = cic_emp_req( $u->ID );
		echo '<tr><td><strong><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a></strong><br><span class="description">' . esc_html( ( $r['title'] ?? '' ) . ' at ' . $r['company'] . ' · ' . $r['email'] ) . '</span></td><td style="width:60%">';
		echo '<form method="post" class="cic-decide">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="user" value="' . (int) $u->ID . '">' . cic_org_select( 'org', cic_org_for_email( $r['email'] ), $r['company'], cic_email_domain( $r['email'] ) ) . ' <input type="text" name="note" placeholder="Optional note" class="regular-text"> <button class="button button-primary" name="cic_acct_do" value="emp_approve">Approve</button> <button class="button" name="cic_acct_do" value="emp_decline">Decline</button></form></td></tr>';
	}
	echo '</tbody></table>';
}

function cic_queue_listing( $list ) {
	echo '<h2 style="margin-top:28px">Asking to be listed</h2><p class="description">A Member asked for their organization to be Listed on the public page. Approving lists it now and emails them. An organization that isn’t published can’t be approved until it is.</p><table class="widefat striped cic-queue"><thead><tr><th>Organization</th><th>Asked by</th><th>Asked</th><th style="width:44%">Decision</th></tr></thead><tbody>';
	foreach ( $list as $oid => $r ) {
		$by      = get_userdata( $r['by'] );
		$blocked = cic_org_list_blocked( (int) $oid );
		echo '<tr><td><strong><a href="' . esc_url( get_edit_post_link( $oid, 'raw' ) ) . '">' . esc_html( cic_ptitle( $oid ) ) . '</a></strong>' . ( $blocked ? '<br><span class="cic-unpublished cic-is-bad">Not published: publish it before approving.</span>' : '' ) . '</td><td>' . esc_html( $by ? $by->display_name : 'A former Member' ) . '</td><td>' . esc_html( wp_date( 'M j, Y', $r['at'] ) ) . '</td><td>';
		echo '<form method="post" class="cic-decide">';
		wp_nonce_field( 'cic_acct_do' );
		// Enter in the note does nothing: it would press Approve (the first button) while a decline note is being typed
		echo '<input type="hidden" name="org" value="' . (int) $oid . '"><input type="text" name="note" placeholder="Optional note to them" class="regular-text" onkeydown="if(event.key===\'Enter\'){event.preventDefault();}"> <button class="button button-primary" name="cic_acct_do" value="list_approve">Approve</button> <button class="button" name="cic_acct_do" value="list_decline">Decline</button></form></td></tr>';
	}
	echo '</tbody></table>';
}

function cic_queue_jobs( $ids ) {
	echo '<h2 style="margin-top:28px">Jobs</h2><p class="description">Approved jobs go on the job board right away and stay until their apply-by date or until someone closes them. You can tidy the wording before approving.</p>';
	foreach ( $ids as $pid ) {
		$j = cic_job_data( $pid );
		echo '<form method="post" class="cic-sub card" style="max-width:1000px;padding:12px 16px;margin:10px 0">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="sub" value="' . (int) $pid . '"><p style="margin:0 0 8px"><b>' . esc_html( $j['program'] . ' · ' . $j['type'] . ' · ' . $j['region'] ) . '</b> <span class="description">from ' . esc_html( $j['by'] . ( $j['org'] ? ' (' . $j['org'] . ')' : '' ) ) . ', ' . esc_html( cic_fmt_time( $j['submitted'] ) ) . '</span></p>';
		echo '<p><input class="large-text" name="e_title" value="' . esc_attr( $j['title'] ) . '" aria-label="Role"></p><p><input class="regular-text" name="e_company" value="' . esc_attr( $j['company'] ) . '" aria-label="Company"> <input class="regular-text" name="e_location" value="' . esc_attr( $j['location'] ) . '" aria-label="Location"></p>';
		echo '<p><input class="regular-text" name="e_term" value="' . esc_attr( $j['term'] ) . '" placeholder="Term" aria-label="Term">';
		if ( '' === $j['payMin'] && '' !== $j['pay'] ) { // a job from before pay was required: its pay line as it was sent
			echo ' <input class="regular-text" name="e_pay" value="' . esc_attr( $j['pay'] ) . '" placeholder="Pay (as submitted)" aria-label="Pay (as submitted)">';
		}
		echo '</p><p><input style="width:8em" name="e_pay_min" value="' . esc_attr( $j['payMin'] ) . '" placeholder="Pay from" aria-label="Pay from"> <input style="width:8em" name="e_pay_max" value="' . esc_attr( $j['payMax'] ) . '" placeholder="Pay to" aria-label="Pay to"> <select name="e_pay_period" aria-label="Paid">';
		foreach ( [
			''     => 'Paid…',
			'hour' => 'Hourly',
			'year' => 'Yearly',
		] as $v => $label ) {
			echo '<option value="' . esc_attr( $v ) . '"' . selected( $j['payPeriod'], $v, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> <input class="regular-text" name="e_benefits" maxlength="200" value="' . esc_attr( $j['benefits'] ) . '" placeholder="Benefits" aria-label="Benefits"></p>';
		echo '<p><textarea class="large-text" rows="2" name="e_note" aria-label="Note">' . esc_textarea( $j['note'] ) . '</textarea></p>';
		echo '<p>Apply: <a href="' . esc_url( $j['link'] ) . '" target="_blank" rel="noopener">' . esc_html( $j['link'] ) . '</a>' . ( $j['applyBy'] ? ' · by ' . esc_html( $j['applyBy'] ) : ' · no deadline' ) . '</p>';
		echo '<p><input type="text" name="note" class="regular-text" placeholder="Optional note to them"> <button class="button button-primary" name="cic_acct_do" value="sub_approve">Approve and post</button> <button class="button" name="cic_acct_do" value="sub_decline" onclick="return confirm(\'Decline this job? They will be emailed.\')">Decline</button></p></form>';
	}
}

function cic_queue_props( $ids ) {
	echo '<h2 style="margin-top:28px">Events and proposals</h2><p class="description">Accepting tells them you’ll be in touch. Events you accept still need adding as an Event under Events › All events.</p>';
	foreach ( $ids as $pid ) {
		$p = cic_prop_data( $pid );
		echo '<form method="post" class="card" style="max-width:1000px;padding:12px 16px;margin:10px 0">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="sub" value="' . (int) $pid . '"><p style="margin:0 0 6px"><b>' . esc_html( $p['kindLabel'] ) . ':</b> ' . esc_html( $p['title'] ) . ' <span class="description">from ' . esc_html( $p['by'] . ( $p['org'] ? ' (' . $p['org'] . ')' : '' ) ) . ', ' . esc_html( cic_fmt_time( $p['submitted'] ) ) . '</span></p>';
		$bits = array_filter( [ $p['when'] ? 'When: ' . $p['when'] : '', $p['where'] ? 'Where: ' . $p['where'] : '', $p['format'] ? 'Format: ' . $p['format'] : '', $p['program'] ? 'For: ' . $p['program'] : '' ] );
		if ( $bits ) {
			echo '<p class="description">' . esc_html( implode( ' · ', $bits ) ) . '</p>';
		}
		echo '<div class="cic-quote">' . esc_html( $p['details'] ) . '</div>';
		echo '<p><input type="text" name="note" class="regular-text" placeholder="Optional note to them"> <button class="button button-primary" name="cic_acct_do" value="sub_approve">Accept</button> <button class="button" name="cic_acct_do" value="sub_decline">Decline</button></p></form>';
	}
}

function cic_queue_netid( $pending ) {
	echo '<h2 style="margin-top:28px">NetID accounts</h2><p>Check the role, major and graduation year each person chose, then approve or decline. People get an email either way, with your note if you add one.</p>';

	$done = array_filter( $pending, fn( $u ) => (bool) get_user_meta( $u->ID, 'cic_req_role', true ) );
	echo '<form method="post" id="cic-bulk">';
	wp_nonce_field( 'cic_acct_do' );
	echo '<input type="hidden" name="cic_acct_do" value="bulk">';
	if ( count( $done ) > 1 ) {
		echo '<p><button class="button button-primary" type="submit" onclick="return confirm(\'Approve the selected accounts with the role each person chose?\')">Approve selected as chosen</button></p>';
	}
	echo '</form>';
	echo '<table class="widefat striped cic-queue"><thead><tr><td class="check-column"><input type="checkbox" form="cic-bulk" onclick="document.querySelectorAll(\'.cic-pick\').forEach(function(c){c.checked=this.checked}.bind(this))" aria-label="Select all"></td><th>Person</th><th>Chose</th><th>Signed in</th><th style="width:44%">Decision</th></tr></thead><tbody>';
	foreach ( $pending as $u ) {
		$req = get_user_meta( $u->ID, 'cic_req_role', true );
		echo '<tr><th class="check-column">' . ( $req ? '<input class="cic-pick" type="checkbox" name="users[]" value="' . (int) $u->ID . '" form="cic-bulk" aria-label="Select ' . esc_attr( $u->display_name ) . '">' : '' ) . '</th>';
		echo '<td><strong><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a></strong><br><span class="description">' . esc_html( cic_user_netid( $u ) ) . ' · ' . esc_html( $u->user_email ) . '</span></td>';
		echo '<td>' . cic_acct_row_meta( $u ) . '</td><td>' . esc_html( cic_fmt_mysql( $u->user_registered ) ) . '</td><td>';
		echo '<form method="post" class="cic-decide">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="user" value="' . (int) $u->ID . '">';
		echo '<label class="screen-reader-text" for="r' . (int) $u->ID . '">Role</label><select id="r' . (int) $u->ID . '" name="role"><option value="student"' . selected( $req ?: 'student', 'student', false ) . '>Student</option><option value="faculty"' . selected( $req, 'faculty', false ) . '>Faculty</option></select> ';
		echo '<label class="screen-reader-text" for="n' . (int) $u->ID . '">Note</label><input id="n' . (int) $u->ID . '" type="text" name="note" placeholder="Optional note to them" class="regular-text"> ';
		echo '<button class="button button-primary" name="cic_acct_do" value="approve">Approve</button> <button class="button" name="cic_acct_do" value="decline" onclick="return confirm(\'Decline this account? They will be emailed.\')">Decline</button>';
		echo '</form></td></tr>';
	}
	echo '</tbody></table>';
}

function cic_queue_declined() {
	$declined = get_users(
		[
			'role'       => 'ci_pending',
			'meta_key'   => 'cic_status',
			'meta_value' => 'declined',
			'number'     => 100,
		]
	);
	if ( $declined ) {
		echo '<h2 style="margin-top:28px">Declined</h2><p class="description">Declined requests are deleted automatically 90 days after the decision. You can still approve one from its page.</p><ul>';
		foreach ( $declined as $u ) {
			echo '<li><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a> · ' . esc_html( cic_user_netid( $u ) ) . ' · declined ' . esc_html( cic_fmt_time( get_user_meta( $u->ID, 'cic_declined_at', true ) ) ) . '</li>';
		}
		echo '</ul>';
	}
}

function cic_accounts_all() {
	$f = sanitize_key( $_GET['f'] ?? 'all' );
	$s = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	// 100 a page, with the total (it stopped at 500 before, without saying so)
	[ $paged ] = cic_list_q();
	$per       = 100;
	$args      = [
		'number'   => $per,
		'paged'    => $paged,
		'orderby'  => 'display_name',
		'role__in' => [ 'ci_student', 'ci_faculty', 'ci_employer', 'ci_community', 'ci_alumni', 'ci_pending', 'administrator' ],
	];
	if ( in_array( $f, [ 'student', 'faculty', 'employer', 'community', 'alumni' ], true ) ) {
		$args['role__in'] = [ 'ci_' . $f ];
	}
	if ( $f === 'pending' ) {
		$args['role__in'] = [ 'ci_pending' ];
	}
	if ( $f === 'admin' ) {
		$args['role__in'] = [ 'administrator' ];
	}
	if ( $s !== '' ) {
		$args['search']         = '*' . $s . '*';
		$args['search_columns'] = [ 'user_login', 'user_email', 'display_name' ]; }
	$query = new WP_User_Query( $args + [ 'count_total' => true ] );
	$users = (array) $query->get_results();
	$total = (int) $query->get_total();
	echo '<form method="get" class="cic-filter"><input type="hidden" name="page" value="cic-accounts"><input type="hidden" name="tab" value="all">';
	foreach ( [
		'all'       => 'All',
		'student'   => 'Students',
		'faculty'   => 'Faculty',
		'employer'  => 'Employer Partners',
		'community' => 'Community Partners',
		'alumni'    => 'Alumni',
		'pending'   => 'Pending, declined or suspended',
		'admin'     => 'Administrators',
	] as $k => $l ) {
		echo '<a class="button' . ( $f === $k ? ' button-primary' : '' ) . '" href="' . esc_url(
			cic_acct_url(
				[
					'tab' => 'all',
					'f'   => $k,
				]
			)
		) . '">' . esc_html( $l ) . '</a> ';
	}
	echo ' <input type="hidden" name="f" value="' . esc_attr( $f ) . '"><input type="search" name="s" value="' . esc_attr( $s ) . '" placeholder="Name, NetID or email"> <button class="button">Search</button></form>';
	echo '<p class="description">' . (int) $total . ( 1 === $total ? ' account' : ' accounts' ) . '. Administrators are managed under Users; to make someone an Administrator, change their role there.</p>';
	echo cic_list_pager( $total, $per ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	echo '<table class="widefat striped"><thead><tr><th>Person</th><th>Role</th><th>Major, program or organization</th><th>Class of</th><th>Status</th><th>Joined</th></tr></thead><tbody>';
	foreach ( $users as $u ) {
		$k    = cic_user_kind( $u );
		$st   = cic_user_status( $u );
		$ext  = cic_is_external( $u );
		$org  = cic_user_org( $u->ID );
		$what = $ext ? ( $k === 'alumni' ? ( CIC_ACCT_MAJORS[ get_user_meta( $u->ID, 'cic_alum_program', true ) ] ?? '' ) : '' ) : cic_user_major_label( $u->ID );
		if ( $org ) {
			$what = trim( $what . ( $what ? ' · ' : '' ) . cic_ptitle( $org ) );
		}
		echo '<tr><td><strong><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a></strong><br><span class="description">' . ( $ext ? '' : esc_html( cic_user_netid( $u ) ) . ' · ' ) . esc_html( $u->user_email ) . '</span></td>';
		echo '<td>' . esc_html(
			[
				'admin'     => 'Administrator',
				'student'   => 'Student',
				'faculty'   => 'Faculty',
				'employer'  => 'Employer Partner',
				'community' => 'Community Partner',
				'alumni'    => 'Alumni',
				'pending'   => 'Pending',
			][ $k ] ?? '—'
		) . '</td><td>' . esc_html( $what ?: '—' ) . '</td><td>' . esc_html( ( $ext ? get_user_meta( $u->ID, 'cic_alum_year', true ) : get_user_meta( $u->ID, 'cic_grad_year', true ) ) ?: '—' ) . '</td>';
		echo '<td><span class="cic-st cic-st--' . esc_attr( $st ) . '">' . esc_html( ucfirst( $st ) ) . '</span></td><td>' . esc_html( wp_date( 'M j, Y', strtotime( $u->user_registered . ' UTC' ) ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo cic_list_pager( $total, $per ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
}

function cic_accounts_one( $uid ) {
	global $wpdb;
	$u = get_userdata( $uid );
	if ( ! $u ) {
		echo '<p>That account no longer exists.</p>';
		return; }
	$k  = cic_user_kind( $u );
	$st = cic_user_status( $u );
	$p  = cic_profile( $uid );
	$t  = cic_acct_tables();
	echo '<p><a href="' . esc_url( cic_acct_url( [ 'tab' => $st === 'approved' ? 'all' : 'pending' ] ) ) . '">← Back</a></p>';
	echo '<h2>' . esc_html( $u->display_name ) . ' <span class="cic-st cic-st--' . esc_attr( $st ) . '">' . esc_html( ucfirst( $st ) ) . '</span></h2>';
	echo '<table class="form-table" role="presentation">';
	$ext = cic_is_external( $u );
	if ( $ext ) {
		$oid = cic_user_org( $uid );
		$m2  = cic_2fa_method( $uid );
		echo '<tr><th>Email</th><td><a href="mailto:' . esc_attr( $u->user_email ) . '">' . esc_html( $u->user_email ) . '</a> · ' . ( get_user_meta( $uid, 'cic_email_ok', true ) ? 'confirmed ' . esc_html( cic_fmt_time( get_user_meta( $uid, 'cic_email_ok', true ) ) ) : '<b>not confirmed yet</b>' ) . '</td></tr>';
		echo '<tr><th>Two-step verification</th><td>' . ( $m2 ? ( $m2 === 'app' ? 'Authenticator app' : 'Code by email' ) . ' <form method="post" style="display:inline">' . wp_nonce_field( 'cic_acct_do', '_wpnonce', true, false ) . '<input type="hidden" name="user" value="' . (int) $uid . '"><button class="button-link" name="cic_acct_do" value="reset_2fa" onclick="return confirm(\'Reset two-step verification? They will set it up again at their next sign-in. Only do this after confirming who they are.\')">Reset</button></form>' : 'Not set up yet' ) . '</td></tr>';
		if ( in_array( $k, [ 'employer', 'community' ], true ) || $oid ) {
			echo '<tr><th>Organization</th><td>' . ( $oid ? cic_org_admin_link( $oid ) : '—' ) . ( get_user_meta( $uid, 'cic_title', true ) ? ' · ' . esc_html( get_user_meta( $uid, 'cic_title', true ) ) : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cic_org_admin_link() escapes
		}
		if ( $k === 'alumni' || get_user_meta( $uid, 'cic_req_role', true ) === 'alumni' ) {
			echo '<tr><th>Program</th><td>' . esc_html( ( CIC_ACCT_MAJORS[ get_user_meta( $uid, 'cic_alum_program', true ) ] ?? '—' ) . ', ' . get_user_meta( $uid, 'cic_alum_year', true ) ) . '</td></tr>';
		}
		$er = $k === 'alumni' ? cic_emp_req( $uid ) : [];
		if ( $er ) {
			echo '<tr><th>Employer Partner request</th><td>' . esc_html( ucfirst( $er['status'] ) . ': ' . $er['company'] . ' · ' . $er['email'] ) . '</td></tr>';
		}
		if ( get_user_meta( $uid, 'cic_last_signin', true ) ) {
			echo '<tr><th>Last sign-in</th><td>' . esc_html( cic_fmt_time( get_user_meta( $uid, 'cic_last_signin', true ) ) ) . '</td></tr>';
		}
	} else {
		echo '<tr><th>NetID and email</th><td>' . esc_html( cic_user_netid( $u ) ) . ' · <a href="mailto:' . esc_attr( $u->user_email ) . '">' . esc_html( $u->user_email ) . '</a>' . ( $p['personal_email'] ? '<br>Personal email: ' . esc_html( $p['personal_email'] ) : '' ) . '</td></tr>';
	}
	echo '<tr><th>Chose at setup</th><td>' . cic_acct_row_meta( $u ) . '</td></tr>';
	cic_account_links( $u );
	echo '<tr><th>Joined</th><td>' . esc_html( cic_fmt_mysql( $u->user_registered ) ) . ( get_user_meta( $uid, 'cic_agreed_at', true ) ? ' · agreed to the privacy notice and terms ' . esc_html( cic_fmt_time( get_user_meta( $uid, 'cic_agreed_at', true ) ) ) : '' ) . '</td></tr>';
	if ( function_exists( 'cic_rev_noshows' ) ) {
		$ns = cic_rev_noshows(
			[
				'user_id' => $uid,
				'email'   => $u->user_email,
			]
		);
		if ( $ns['student'] || $ns['reviewer'] ) {
			echo '<tr><th>Portfolio review No-shows</th><td>' . (int) $ns['student'] . ' as a student · ' . (int) $ns['reviewer'] . ' as a Reviewer</td></tr>';
		}
	}
	if ( $k === 'admin' ) {
		echo '</table><p>Administrators are managed under <a href="' . esc_url( admin_url( 'users.php' ) ) . '">Users</a>.</p>';
		return; }
	if ( in_array( $st, [ 'suspended', 'removed' ], true ) ) {
		echo '<tr><th>Access</th><td>' . ( $st === 'suspended' ? 'Suspended' : 'Removed from their organization' ) . '. <form method="post" style="display:inline">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="user" value="' . (int) $uid . '"><button class="button" name="cic_acct_do" value="reactivate">Reactivate</button></form></td></tr>';
	} elseif ( $st !== 'approved' && $st !== 'unverified' ) {
		$req = get_user_meta( $uid, 'cic_req_role', true );
		echo '<tr><th>Decision</th><td><form method="post">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="user" value="' . (int) $uid . '"><select name="role">';
		foreach ( $ext ? CIC_EXT_ROLES : [
			'student' => 'Student',
			'faculty' => 'Faculty',
		] as $rk => $rl ) {
			echo '<option value="' . esc_attr( $rk ) . '"' . selected( $req ?: 'student', $rk, false ) . '>' . esc_html( $rl ) . '</option>';
		}
		echo '</select> ' . ( $ext && $req !== 'alumni' ? cic_org_select( 'org', (int) get_user_meta( $uid, 'cic_invite_org', true ) ?: cic_org_for_email( $u->user_email ), (string) get_user_meta( $uid, 'cic_org_name', true ), get_user_meta( $uid, 'cic_personal_email', true ) ? '' : cic_email_domain( $u->user_email ) ) . ' ' : '' ) . '<input type="text" name="note" class="regular-text" placeholder="Optional note to them"> <button class="button button-primary" name="cic_acct_do" value="approve">Approve</button>' . ( $st !== 'declined' ? ' <button class="button" name="cic_acct_do" value="decline">Decline</button>' : '' ) . '</form>';
		if ( $st === 'declined' && get_user_meta( $uid, 'cic_decision_note', true ) ) {
			echo '<p class="description">Note sent: ' . esc_html( get_user_meta( $uid, 'cic_decision_note', true ) ) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '</table>';

	echo '<h2 class="title">Edit details</h2><form method="post">';
	wp_nonce_field( 'cic_acct_do' );
	echo '<input type="hidden" name="cic_acct_do" value="edit"><input type="hidden" name="user" value="' . (int) $uid . '"><table class="form-table" role="presentation">';
	echo '<tr><th><label for="cr">Role</label></th><td><select id="cr" name="role">';
	foreach ( cic_role_choices( $u ) + [ 'pending' => 'Pending (no access)' ] as $rk => $rl ) {
		echo '<option value="' . esc_attr( $rk ) . '"' . selected( $k, $rk, false ) . '>' . esc_html( $rl ) . '</option>';
	}
	echo '</select><p class="description">Changing the role here doesn’t send an email.</p></td></tr>';
	if ( $ext || in_array( $k, [ 'employer', 'community', 'alumni' ], true ) ) {
		echo '<tr><th><label for="co">Organization</label></th><td><select id="co" name="org"><option value="0">—</option>';
		foreach ( cic_orgs_all() as $o ) {
			echo '<option value="' . (int) $o['id'] . '"' . selected( cic_user_org( $uid ), $o['id'], false ) . '>' . esc_html( $o['name'] ) . '</option>';
		}
		echo '</select></td></tr><tr><th><label for="ct">Title</label></th><td><input id="ct" class="regular-text" name="title" value="' . esc_attr( get_user_meta( $uid, 'cic_title', true ) ) . '"></td></tr>';
		echo '</table>';
		submit_button( 'Save details' );
		echo '</form>';
	} else {
		$m = get_user_meta( $uid, 'cic_major', true );
		echo '<tr><th><label for="cm">Major</label></th><td><select id="cm" name="major"><option value="">—</option>';
		foreach ( CIC_ACCT_MAJORS as $mk => $ml ) {
			echo '<option value="' . esc_attr( $mk ) . '"' . selected( $m, $mk, false ) . '>' . esc_html( $ml ) . '</option>';
		}
		echo '</select> <input type="text" name="major_other" value="' . esc_attr( get_user_meta( $uid, 'cic_major_other', true ) ) . '" placeholder="If Other"></td></tr>';
		echo '<tr><th><label for="cy">Expected graduation year</label></th><td><input id="cy" type="number" name="grad_year" value="' . esc_attr( get_user_meta( $uid, 'cic_grad_year', true ) ) . '" min="2000" max="2100" style="width:100px"></td></tr>';
		echo '</table>';
		submit_button( 'Save details' );
		echo '</form>';
	}
	if ( $st === 'approved' ) {
		echo '<h2 class="title">Access</h2><form method="post">';
		wp_nonce_field( 'cic_acct_do' );
		echo '<input type="hidden" name="user" value="' . (int) $uid . '"><p><input type="text" name="note" class="regular-text" placeholder="Reason (kept in the activity log)"> <button class="button" name="cic_acct_do" value="suspend" onclick="return confirm(\'Suspend this account? They are signed out and cannot use it until you reactivate it. Nothing is deleted.\')">Suspend</button>';
		if ( cic_user_org( $uid ) ) {
			echo ' <button class="button" name="cic_acct_do" value="org_remove" onclick="return confirm(\'Remove them from their organization? They lose access; what the organization submitted stays.\')">Left the organization</button>';
		}
		echo '</p></form>';
	}

	if ( $k === 'student' ) {
		$files = cic_files( $uid );
		$share = cic_umeta_arr( $uid, 'cic_share' );
		echo '<h2 class="title">Profile and files</h2><table class="form-table" role="presentation">';
		foreach ( [
			'about'      => 'About',
			'experience' => 'Experience',
			'education'  => 'Education',
		] as $fk => $fl ) {
			if ( $p[ $fk ] ) {
				echo '<tr><th>' . esc_html( $fl ) . '</th><td style="white-space:pre-wrap">' . esc_html( $p[ $fk ] ) . '</td></tr>';
			}
		}
		if ( $p['portfolio'] ) {
			echo '<tr><th>Portfolio link</th><td><a href="' . esc_url( $p['portfolio'] ) . '" target="_blank" rel="noopener">' . esc_html( $p['portfolio'] ) . '</a></td></tr>';
		}
		foreach ( CIC_FILE_SLOTS as $slot => $cfg ) {
			echo '<tr><th>' . esc_html( $cfg['label'] ) . '</th><td>' . ( ! empty( $files[ $slot ] ) ? '<a href="' . esc_url( cic_file_url( $uid, $slot ) ) . '" target="_blank" rel="noopener">' . esc_html( $files[ $slot ]['name'] ) . '</a> <span class="description">(' . esc_html( size_format( $files[ $slot ]['size'] ) ) . ', ' . esc_html( cic_fmt_time( $files[ $slot ]['at'] ) ) . ')</span>' : '—' ) . '</td></tr>';
		}
		$items = (array) ( $share['items'] ?? [] );
		echo '<tr><th>Sharing</th><td>' . ( $items ? esc_html( implode( ', ', array_map( fn( $i ) => CIC_SHARE_ITEMS[ $i ] ?? $i, $items ) ) ) . ' <span class="description">since ' . esc_html( cic_fmt_time( $share['at'] ?? 0 ) ) . '</span>' : 'Not sharing' ) . '</td></tr>';
		$consent = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['consent']} WHERE user_id = %d ORDER BY id DESC LIMIT 20", $uid ) );
		if ( $consent ) {
			echo '<tr><th>Consent record</th><td><ul style="margin:0">';
			foreach ( $consent as $c ) {
				echo '<li>' . esc_html( cic_fmt_mysql( $c->at ) ) . ': ' . esc_html( $c->items ? str_replace( ',', ', ', $c->items ) : 'stopped sharing' ) . ' <span class="description">(wording ' . esc_html( $c->version ) . ')</span></li>';
			}
			echo '</ul></td></tr>';
		}
		echo '</table>';
	}
	if ( function_exists( 'cic_ci_admin_rows' ) ) {
		cic_ci_admin_rows( (int) $uid ); // a student's (awaiting approval too), or what an alumnus/alumna ticked as a student
	}

	cic_account_perms_section( $uid );
	if ( $st === 'approved' || $st === 'pending' ) {
		cic_actas_button( $uid );
	}
	if ( $k === 'student' && is_email( $p['personal_email'] ) ) {
		echo '<h2 class="title">Alumni conversion</h2><p class="description">Graduating ' . esc_html( get_user_meta( $uid, 'cic_grad_year', true ) ?: '—' ) . '. With a personal email on file, they become an Alumni account in the June of their graduation year.</p><form method="post">';
		wp_nonce_field( 'cic_conv_do' );
		echo '<input type="hidden" name="user" value="' . (int) $uid . '"><button class="button" name="cic_conv_do" value="one" onclick="return confirm(\'Convert to an Alumni account now?\')">Convert to Alumni now</button></form>';
	}
	if ( $k === 'alumni' && function_exists( 'cic_alum_is_public' ) ) {
		echo '<h2 class="title">Public profile</h2><p>' . ( cic_alum_is_public( $uid ) ? 'Shown on the Alumni page.' : ( cic_public_prefs( $uid )['on'] ? 'Switched on, but not complete yet (missing ' . esc_html( implode( ', ', cic_alum_missing( $uid ) ) ) . ').' : 'Private.' ) ) . '</p>';
	}
	$sign = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['signups']} WHERE user_id = %d ORDER BY event_ts DESC LIMIT 50", $uid ) );
	if ( $sign ) {
		echo '<h2 class="title">Event sign-ups</h2><table class="widefat striped" style="max-width:900px"><tbody>';
		foreach ( $sign as $r ) {
			$list = cic_admin_url(
				'cic-events',
				'signups',
				[
					'key' => $r->event_key,
					'ts'  => (int) $r->event_ts,
				]
			); // the Event's own sign-ups and check-in
			echo '<tr><td><a href="' . esc_url( $list ) . '">' . esc_html( $r->event_title ) . '</a><br><span class="description">' . esc_html( $r->event_when ) . '</span></td><td>' . esc_html( ucfirst( $r->status ) ) . ( $r->checked_in ? ' · checked in' : '' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	$log = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['log']} WHERE subject_id = %d AND " . cic_log_acct_sql() . ' ORDER BY id DESC LIMIT 50', $uid ) ); // an organization's rows carry its post ID, which can equal this account's ID
	echo '<h2 class="title">Activity (last 90 days)</h2>';
	cic_log_table( $log );

	echo '<h2 class="title" style="margin-top:28px">Delete account</h2><form method="post">';
	wp_nonce_field( 'cic_acct_do' );
	echo '<input type="hidden" name="cic_acct_do" value="delete"><input type="hidden" name="user" value="' . (int) $uid . '"><p><label><input type="checkbox" name="confirm" value="1"> Delete this account, its files and sign-ups. This can’t be undone.</label></p>';
	submit_button( 'Delete account', 'delete', 'submit', false );
	echo '</form>';
}

/**
 * The rows of an account's page that link to its other records (2026-12-14, admin redesign step 3): its Contact (with
 * Manage relationships), its Advising Requests (counted by email, opening Advising filtered to it) and the Review Events
 * it has Review Sessions at or reviews at (cic_account_reviews()). Each row only when there is something to link.
 */
function cic_account_links( $u ) {
	$uid = (int) $u->ID;
	if ( function_exists( 'cic_rel_can' ) && cic_rel_can() && function_exists( 'cic_contact_for_user' ) ) {
		$cid = cic_contact_for_user( $uid );
		if ( $cid ) {
			echo '<tr><th>Contact</th><td><a href="' . esc_url( cic_admin_url( 'cic-orgs', 'contacts' ) . '#contact-' . $cid ) . '">' . esc_html( get_the_title( $cid ) ) . '</a></td></tr>';
		}
	}
	$adv = count(
		get_posts(
			[
				'post_type'   => 'ci_adv_request',
				'post_status' => 'private',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => 'ci_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $u->user_email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			]
		)
	);
	if ( $adv ) {
		$url = cic_admin_url(
			'cic-advising',
			'',
			[
				'show' => 'all',
				's'    => $u->user_email,
			]
		) . '#requests';
		echo '<tr><th>Advising</th><td><a href="' . esc_url( $url ) . '">' . esc_html( 1 === $adv ? '1 Advising Request' : $adv . ' Advising Requests' ) . '</a></td></tr>';
	}
	$revs = cic_account_reviews( $uid );
	if ( $revs ) {
		$links = array_map( fn( $r ) => '<a href="' . esc_url( $r['url'] ) . '">' . esc_html( $r['title'] ) . '</a> <span class="description">' . esc_html( $r['what'] ) . '</span>', $revs );
		echo '<tr><th>Portfolio reviews</th><td>' . implode( '<br>', $links ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each part escaped above
	}
}

/**
 * The Review Events an account takes part in, newest first, at most 20: [ { title, url (its staff screen), what ("2 Review
 * Sessions", "Reviewer") } ]. Its booked and past Review Sessions as a student, and its Reviewer sign-ups, in two queries.
 */
function cic_account_reviews( $uid ) {
	global $wpdb;
	if ( ! function_exists( 'cic_rev_tables' ) ) {
		return [];
	}
	$t   = cic_rev_tables();
	$out = [];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	$sess = (array) $wpdb->get_results( $wpdb->prepare( "SELECT s.event_id, e.title, e.start_ts, COUNT(*) AS n FROM {$t['sessions']} s JOIN {$t['events']} e ON e.id = s.event_id WHERE s.student_id = %d AND s.status <> 'cancelled' GROUP BY s.event_id, e.title, e.start_ts", $uid ), ARRAY_A );
	$revw = (array) $wpdb->get_results( $wpdb->prepare( "SELECT r.event_id, e.title, e.start_ts FROM {$t['reviewers']} r JOIN {$t['events']} e ON e.id = r.event_id WHERE r.user_id = %d", $uid ), ARRAY_A );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( $sess as $r ) {
		$n                     = (int) $r['n'];
		$out[ $r['event_id'] ] = [ (int) $r['start_ts'], (string) $r['title'], 1 === $n ? '1 Review Session' : $n . ' Review Sessions' ];
	}
	foreach ( $revw as $r ) {
		$was                   = $out[ $r['event_id'] ][2] ?? '';
		$out[ $r['event_id'] ] = [ (int) $r['start_ts'], (string) $r['title'], $was ? $was . ', Reviewer' : 'Reviewer' ];
	}
	uasort( $out, fn( $a, $b ) => $b[0] <=> $a[0] );
	$rows = [];
	foreach ( array_slice( $out, 0, 20, true ) as $id => [ , $title, $what ] ) {
		$rows[] = [
			'title' => $title,
			'url'   => cic_rev_admin_url( (string) $id ),
			'what'  => $what,
		];
	}
	return $rows;
}

function cic_log_table( $rows ) {
	if ( ! $rows ) {
		echo '<p class="description">Nothing yet.</p>';
		return; }
	echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:170px">When</th><th>What</th><th>Account</th><th>Details</th><th>By</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$s   = cic_log_subject( $r );
		$a   = $r->actor_id ? get_userdata( $r->actor_id ) : null;
		$org = in_array( $r->action, CIC_LOG_ORG_ACTIONS, true ); // subject_id is the organization's, not an account's
		echo '<tr><td>' . esc_html( cic_fmt_mysql( $r->at ) ) . '</td><td>' . esc_html( cic_log_label( $r->action ) ) . '</td><td>' . ( $s ? '<a href="' . esc_url( cic_acct_url( [ 'user' => $s->ID ] ) ) . '">' . esc_html( $s->display_name ) . '</a>' : ( $r->subject_id && ! $org ? 'Deleted account' : '—' ) ) . '</td><td>' . esc_html( cic_log_detail( $r ) ) . '</td><td>' . esc_html( $a ? ( $s && $a->ID === $s->ID ? 'Themselves' : $a->display_name ) : 'System' ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

function cic_accounts_activity() {
	global $wpdb;
	$t   = cic_acct_tables()['log'];
	$act = sanitize_key( $_GET['act'] ?? '' );
	// 100 a page (1.21.0; the newest 300 before)
	[ $paged ] = cic_list_q();
	$per       = 100;
	$off       = ( $paged - 1 ) * $per;
	$total     = (int) ( $act ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE action = %s", $act ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM $t" ) );
	$rows      = $act ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE action = %s ORDER BY id DESC LIMIT %d OFFSET %d", $act, $per, $off ) ) : $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t ORDER BY id DESC LIMIT %d OFFSET %d", $per, $off ) );
	echo '<p>Everything that happened to accounts in the last 90 days (older entries are deleted automatically).</p><form method="get"><input type="hidden" name="page" value="cic-reports"><input type="hidden" name="tab" value="activity"><select name="act" aria-label="Which activity"><option value="">All activity</option>';
	foreach ( [ 'account_created', 'onboarded', 'email_confirmed', 'approved', 'declined', 'role_changed', 'sharing', 'file_uploaded', 'file_viewed', 'profile_viewed', 'student_terms', 'signup', 'signup_cancel', 'checked_in', 'job_submitted', 'job_decided', 'proposal_submitted', 'proposal_decided', 'invite_sent', 'invite_accepted', 'emp_request', 'signed_in', 'locked', '2fa_setup', '2fa_reset', 'password_changed', 'suspended', 'permissions', 'permissions_user', 'acting_start', 'acting_end', 'converted', 'conversion_run', 'public_on', 'public_off', 'admin_created', 'admin_removed', 'report_export', 'deleted', 'settings', 'rel_switch', 'rel_permission', 'rel_upgrade', 'org_relationship', 'contact_connected', 'contact_invited', 'contact_deleted', 'contact_erased', 'touchpoint_deleted', 'note_deleted', 'task_deleted', 'rel_import', 'rel_export', 'plan_template_deleted', 'plan_template_applied', 'people_logged', 'saved_export', 'knowledge_deleted' ] as $a ) {
		echo '<option value="' . esc_attr( $a ) . '"' . selected( $act, $a, false ) . '>' . esc_html( cic_log_label( $a ) ) . '</option>';
	}
	echo '</select> <button class="button">Filter</button></form>';
	echo cic_list_pager( $total, $per ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	cic_log_table( $rows );
	echo cic_list_pager( $total, $per ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
}

function cic_accounts_settings() {
	global $wpdb;
	$o      = cic_acct_opts();
	$q      = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . cic_acct_tables()['mailq'] . ' WHERE sent_at IS NULL AND tries < %d', CIC_MAILQ_TRIES ) );
	$gave   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . cic_acct_tables()['mailq'] . ' WHERE sent_at IS NULL AND tries >= %d', CIC_MAILQ_TRIES ) );
	$create = function_exists( 'shibboleth_getoption' ) ? shibboleth_getoption( 'shibboleth_create_accounts' ) : null;
	$dir    = cic_private_dir();
	echo '<h2 class="title">Setup check</h2><table class="widefat striped" style="max-width:900px"><tbody>';
	echo '<tr><td style="width:240px"><b>Illinois Login plugin</b></td><td>' . ( cic_shib_active() ? cic_status_line( true, 'Shibboleth plugin is active' ) : cic_status_line( false, 'Install and activate the Shibboleth plugin' ) ) . '</td></tr>';
	echo '<tr><td><b>Create accounts</b></td><td>' . ( $create ? cic_status_line( true, 'Shibboleth › User › Automatically Create Accounts is on; new NetIDs start as Pending' ) : cic_status_line( false, 'Turn on Settings › Shibboleth › User › Automatically Create Accounts, so new NetIDs can sign in (they start as Pending)' ) ) . '</td></tr>';
	echo '<tr><td><b>Private file storage</b></td><td>' . ( ! $dir ? cic_status_line( false, 'No writable folder found. Create one next to public_html named cic-private, or define CIC_PRIVATE_DIR in wp-config.php.' ) : ( cic_private_dir_outside_web() ? cic_status_line( true, 'Outside the web root: ' . $dir ) : cic_status_line( true, 'Inside the web root, blocked by the server: ' . $dir ) ) ) . '</td></tr>';
	echo '<tr><td><b>Email queue</b></td><td>' . esc_html( $q ? $q . ' waiting to send (up to ' . $o['batch'] . ' every 5 minutes; one that fails is tried again after 5, 30 and 120 minutes)' : 'Nothing waiting' ) . ( $q ? ' <form method="post" style="display:inline">' . wp_nonce_field( 'cic_acct_do', '_wpnonce', true, false ) . '<button class="button button-small" name="cic_acct_do" value="mailq">Send next batch now</button></form>' : '' ) . ( $gave ? '<br>' . cic_status_line( false, $gave . ( 1 === $gave ? ' email' : ' emails' ) . ' couldn’t be sent after ' . CIC_MAILQ_TRIES . ' tries (check the mail relay; they’re deleted after 90 days)' ) : '' ) . '</td></tr>';
	echo '<tr><td><b>Bot check (Turnstile)</b></td><td>' . ( cic_turnstile_ready() ? cic_status_line( true, 'Secret key found in wp-config.php; sign-up, sign-in and reset forms are checked' ) : cic_status_line( false, 'Add define( \'CI_TURNSTILE_SECRET\', \'…\' ); to wp-config.php. Until then the hidden trap field and attempt limits still apply' ) ) . '</td></tr>';
	if ( function_exists( 'cic_htaccess_status_html' ) ) {
		echo '<tr><td><b>Compression and caching</b></td><td>' . cic_htaccess_status_html() . '</td></tr>';
	}
	echo '<tr><td><b>Code editing in WordPress</b></td><td>' . ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ? cic_status_line( true, 'Off: theme and plugin files can’t be edited from the dashboard' ) : cic_status_line( false, 'Add define( \'DISALLOW_FILE_EDIT\', true ); to wp-config.php so a stolen admin password can’t be used to edit the site’s code' ) ) . '</td></tr>';
	echo '<tr><td><b>Privacy notice and terms</b></td><td><a href="' . esc_url( cic_policy_url( 'privacy' ) ) . '" target="_blank">Privacy notice</a> · <a href="' . esc_url( cic_policy_url( 'terms' ) ) . '" target="_blank">Terms of use</a> <span class="description">(edit them under Pages)</span></td></tr>';
	echo '</tbody></table>';

	echo '<form method="post" action="options.php">';
	settings_fields( 'cic_acct' );
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th scope="row">Accounts</th><td><label><input type="checkbox" name="cic_acct[live]" value="1"' . checked( ! empty( $o['live'] ), true, false ) . '> On for everyone</label><p class="description">Off (preview): visitors don’t see Sign in, the account page or event sign-up buttons. Signed-in people and Administrators see everything, so you can test first.</p></td></tr>';
	echo '<tr><th scope="row">Coming soon</th><td><label><input type="checkbox" name="cic_acct[soon]" value="1"' . checked( ! empty( $o['soon'] ), true, false ) . '> On</label><p class="description">On: only Approved accounts, Administrators and Editors can use the site. Everyone else sees a coming-soon page with a link to sign in. Turn it off to open the site to everyone.</p></td></tr>';
	echo '<tr><th scope="row">Partner and alumni sign-up</th><td><label><input type="checkbox" name="cic_acct[external]" value="1"' . checked( ! empty( $o['external'] ), true, false ) . '> Open to anyone</label><p class="description">Off: the Join page works only from an invitation link, so you can run a pilot. Every account still needs your approval either way.</p></td></tr>';
	echo '<tr><th scope="row">June alumni conversion</th><td><label><input type="checkbox" name="cic_acct[convert]" value="1"' . checked( ! empty( $o['convert'] ), true, false ) . '> Convert graduating seniors with a personal email to Alumni accounts</label> on June <input type="number" min="1" max="28" name="cic_acct[convert_day]" aria-label="Day in June" value="' . (int) $o['convert_day'] . '" style="width:60px"><p class="description">Preview who will convert on the Graduating tab.</p></td></tr>';
	echo '<tr><th scope="row">Event reminders</th><td><label><input type="checkbox" name="cic_acct[reminders]" value="1"' . checked( ! empty( $o['reminders'] ), true, false ) . '> Email people the day before an event they signed up for</label></td></tr>';
	echo '<tr><th scope="row">Graduating students</th><td><label><input type="checkbox" name="cic_acct[seniors]" value="1"' . checked( ! empty( $o['seniors'] ), true, false ) . '> Email seniors without a personal email in March, April and May</label><p class="description">They also see a reminder on their account page from January, and every time they sign in.</p></td></tr>';
	echo '<tr><th scope="row"><label for="cic-batch">Emails per batch</label></th><td><input id="cic-batch" type="number" min="1" max="100" name="cic_acct[batch]" value="' . (int) $o['batch'] . '" style="width:80px"> every 5 minutes <p class="description">Bulk emails (reminders) are sent in small batches so they stay within the campus mail relay’s limits.</p></td></tr>';
	echo '<tr><th scope="row">Test event</th><td><label><input type="checkbox" name="cic_acct[test]" value="1"' . checked( ! empty( $o['test'] ), true, false ) . '> Show a test event so you can try sign-ups</label>'
		. '<p style="margin:8px 0"><label>Limit <input type="number" min="0" max="10000" name="cic_acct[test_cap]" value="' . (int) $o['test_cap'] . '" style="width:70px"></label> &nbsp; <label><input type="checkbox" name="cic_acct[test_off]" value="1"' . checked( ! empty( $o['test_off'] ), true, false ) . '> Sign-up off</label></p>'
		. '<p class="description">“' . esc_html( CIC_TEST_EVENT_TITLE ) . '” appears on Fairs &amp; Events three days from when you turn this on, only for Administrators and accounts made under Users › Add New. NetID students and visitors never see it. These two settings work like Limit and Off in Events › All events (the Details box). Turn it off when you’re done; its sign-ups stay in Events › Sign-ups and check-in until the date passes.</p></td></tr>';
	echo '</table>';
	submit_button();
	echo '</form>';

	echo '<h2 class="title">Privacy notice and terms changed?</h2><p>After you edit either page, ask everyone to agree again. They’ll see the request the next time they open their account.</p><form method="post">';
	wp_nonce_field( 'cic_acct_do' );
	echo '<button class="button" name="cic_acct_do" value="reagree" onclick="return confirm(\'Ask everyone to agree to the privacy notice and terms again?\')">Ask everyone to agree again</button></form>';
}

/* ---------- Proposals, invitations (the Organizations list is the Relationships app's, inc/relationships/page.php) ---------- */
/**
 * Partners › Proposals: every job and proposal submitted, each From its person and Organization (a link to
 * the Organization's page). With &org= in the address, only that Organization's, with a link back to all of them.
 */
function cic_accounts_subs() {
	$org   = absint( $_GET['org'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which list to show
	$org   = $org && 'ci_org' === get_post_type( $org ) ? $org : 0;
	$where = $org ? [
		'meta_key'   => 'cic_org', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value' => $org, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	] : [];
	if ( $org ) {
		echo '<p class="cic-filter-line">From ' . cic_org_admin_link( $org ) . ' only. <a href="' . esc_url( cic_admin_url( 'cic-orgs', 'subs' ) ) . '">Show every Organization’s</a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cic_org_admin_link() escapes
	}
	$from = function ( $by, $pid, $name ) {
		$oid = (int) get_post_meta( $pid, 'cic_org', true );
		return esc_html( $by ) . ( $name ? ' (' . cic_org_admin_link( $oid, $name ) . ')' : '' );
	};
	$jobs = get_posts(
		[
			'post_type'   => 'ci_job_sub',
			'post_status' => 'any',
			'numberposts' => 200,
			'fields'      => 'ids',
		] + $where
	);
	echo '<h2>Jobs</h2><p class="description">Everything submitted for the job board. Pending jobs are reviewed in Accounts › Needs review.</p>';
	if ( ! $jobs ) {
		echo '<p>None yet.</p>';
	} else {
		echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th>Job</th><th>From</th><th>Status</th><th>Apply by</th><th></th></tr></thead><tbody>';
		foreach ( $jobs as $pid ) {
			$j = cic_job_data( $pid );
			echo '<tr><td><strong>' . esc_html( $j['title'] ) . '</strong><br><span class="description">' . esc_html( $j['company'] . ' · ' . $j['location'] ) . '</span></td><td>' . $from( $j['by'], $pid, $j['org'] ) . '</td><td>' . esc_html( CIC_SUB_LABELS[ $j['status'] ] ?? $j['status'] ) . '</td><td>' . esc_html( $j['applyBy'] ?: '—' ) . '</td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $from() escapes
			if ( $j['status'] === 'live' ) {
				echo '<form method="post">';
				wp_nonce_field( 'cic_acct_do' );
				echo '<input type="hidden" name="sub" value="' . (int) $pid . '"><button class="button button-small" name="cic_acct_do" value="sub_close">Close</button></form>'; }
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
	$props = get_posts(
		[
			'post_type'   => 'ci_proposal',
			'post_status' => 'any',
			'numberposts' => 200,
			'fields'      => 'ids',
		] + $where
	);
	echo '<h2 style="margin-top:28px">Events and proposals</h2>';
	if ( ! $props ) {
		echo '<p>None yet.</p>';
		return; }
	echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th>Proposal</th><th>Kind</th><th>From</th><th>Status</th><th>Submitted</th></tr></thead><tbody>';
	foreach ( $props as $pid ) {
		$p = cic_prop_data( $pid );
		echo '<tr><td><strong>' . esc_html( $p['title'] ) . '</strong><details><summary>Details</summary><div style="white-space:pre-wrap">' . esc_html( $p['details'] ) . '</div>' . ( $p['when'] ? '<p>When: ' . esc_html( $p['when'] ) . '</p>' : '' ) . '</details></td><td>' . esc_html( $p['kindLabel'] ) . '</td><td>' . $from( $p['by'], $pid, $p['org'] ) . '</td><td>' . esc_html( CIC_SUB_LABELS[ $p['status'] ] ?? $p['status'] ) . '</td><td>' . esc_html( cic_fmt_time( $p['submitted'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $from() escapes
	}
	echo '</tbody></table>';
}

function cic_accounts_invites() {
	global $wpdb;
	$t = cic_acct_tables()['invites'];
	echo '<h2>Invite someone</h2><p class="description">They get an email with a link to create their account (students get a link to sign in with NetID). It pre-fills the sign-up but never skips email confirmation or your approval. Invitations work even while partner and alumni sign-up is closed, so use them for a pilot.</p>';
	echo '<form method="post" style="max-width:900px">';
	wp_nonce_field( 'cic_acct_do' );
	echo '<p><select name="role" aria-label="Kind of account">';
	foreach ( CIC_INVITE_ROLE_LABELS as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>';
	}
	echo '</select> <input type="email" name="email" class="regular-text" placeholder="name@company.com" required aria-label="Email"></p><p><textarea name="note" class="large-text" rows="2" placeholder="Optional personal note, included in the email"></textarea></p><p><button class="button button-primary" name="cic_acct_do" value="invite">Send invitation</button></p></form>';
	$rows = $wpdb->get_results( "SELECT * FROM $t ORDER BY id DESC LIMIT 300" );
	echo '<h2 style="margin-top:28px">All invitations</h2>';
	if ( ! $rows ) {
		echo '<p>None yet.</p>';
		return; }
	$label = [
		'sent'     => 'Sent',
		'student'  => 'Sent (student)',
		'joined'   => 'Signed up, confirming email',
		'accepted' => 'Accepted, waiting for approval',
		'approved' => 'Approved',
		'declined' => 'Declined',
	];
	echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Sent</th><th>To</th><th>As</th><th>By</th><th>Status</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$by  = get_userdata( $r->inviter_id );
		$exp = $r->status === 'sent' && strtotime( $r->created . ' UTC' ) < time() - CIC_INVITE_DAYS * DAY_IN_SECONDS;
		echo '<tr><td>' . esc_html( cic_fmt_mysql( $r->created ) ) . '</td><td>' . esc_html( $r->email ) . ( $r->user_id ? ' · <a href="' . esc_url( cic_acct_url( [ 'user' => $r->user_id ] ) ) . '">account</a>' : '' ) . '</td><td>' . esc_html( CIC_INVITE_ROLE_LABELS[ $r->role ] ?? $r->role ) . ( $r->org_id ? ' · ' . esc_html( cic_ptitle( $r->org_id ) ) : '' ) . '</td><td>' . esc_html( $by ? $by->display_name : '—' ) . '</td><td>' . esc_html( $exp ? 'Expired' : ( $label[ $r->status ] ?? $r->status ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

/* ---------- Events › Sign-ups and check-in ---------- */
add_action(
	'admin_post_cic_signups_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_signups_csv' );
		$key  = preg_replace( '/[^a-f0-9]/', '', sanitize_key( wp_unslash( $_GET['key'] ?? '' ) ) );
		$ts   = absint( $_GET['ts'] ?? 0 );
		$rows = cic_signup_people( $key, $ts );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="sign-ups-' . wp_date( 'Y-m-d', $ts ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Name', 'Email', 'NetID', 'Role', 'Major', 'Class of', 'Status', 'Signed up', 'Checked in' ] );
		foreach ( $rows as $r ) {
			$u = get_userdata( $r->user_id );
			if ( ! $u ) {
				continue;
			}
			fputcsv( $out, array_map( 'cic_csv_safe', [ $u->display_name, $u->user_email, cic_user_netid( $u ), ucfirst( cic_user_kind( $u ) ), cic_user_major_label( $u->ID ), get_user_meta( $u->ID, 'cic_grad_year', true ), $r->status === 'waitlist' ? 'Waitlist' : 'Confirmed', cic_fmt_mysql( $r->created ), $r->checked_in ? cic_fmt_mysql( $r->checked_in ) : '' ] ) );
		}
		fclose( $out );
		exit;
	}
);

function cic_signups_page() {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$t = cic_acct_tables()['signups'];
	if ( ! empty( $_POST['cic_checkin'] ) && check_admin_referer( 'cic_checkin' ) ) {
		cic_signup_checkin( absint( $_POST['cic_checkin'] ), empty( $_POST['undo'] ) );
	}
	$key  = preg_replace( '/[^a-f0-9]/', '', sanitize_key( wp_unslash( $_GET['key'] ?? '' ) ) );
	$ts   = absint( $_GET['ts'] ?? 0 );
	$base = cic_admin_url( 'cic-events', 'signups' );
	echo '<div class="wrap cic-admin"><h1>Event Sign-ups</h1>';
	if ( $key && $ts ) {
		$e     = cic_signup_event( $key, $ts );
		$title = $e ? $e['t'] : ( $wpdb->get_var( $wpdb->prepare( "SELECT event_title FROM $t WHERE event_key = %s AND event_ts = %d LIMIT 1", $key, $ts ) ) ?: 'Event' );
		$rows  = cic_signup_people( $key, $ts );
		$cap   = cic_signup_cap( $key );
		$c     = cic_signup_counts( $key, $ts );
		$in    = count( array_filter( $rows, fn( $r ) => $r->checked_in ) );
		echo '<p><a href="' . esc_url( $base ) . '">← All events</a></p><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( wp_date( 'l, F j, Y · g:i a', $ts, cic_ev_tz() ) ) . '</p>';
		echo '<p><strong>' . (int) $c['confirmed'] . ( $cap ? ' of ' . (int) $cap : '' ) . '</strong> signed up · ' . (int) $c['waitlist'] . ' on the waitlist · ' . (int) $in . ' checked in. <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cic_signups_csv&key=' . $key . '&ts=' . $ts ), 'cic_signups_csv' ) ) . '">Download CSV</a></p>';
		echo '<p><label for="cic-find" class="screen-reader-text">Find a person</label><input id="cic-find" type="search" placeholder="Find a name or NetID to check in" style="width:100%;max-width:420px;font-size:16px;padding:6px 10px" oninput="var q=this.value.toLowerCase();document.querySelectorAll(\'.cic-people tbody tr\').forEach(function(r){r.hidden=q&&r.textContent.toLowerCase().indexOf(q)<0})"></p>';
		echo '<table class="widefat striped cic-people"><thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Check-in</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$u = get_userdata( $r->user_id );
			if ( ! $u ) {
				continue;
			}
			echo '<tr><td><strong>' . esc_html( $u->display_name ) . '</strong><br><span class="description">' . esc_html( cic_user_netid( $u ) ) . ' · ' . esc_html( $u->user_email ) . '</span></td><td>' . esc_html( ucfirst( cic_user_kind( $u ) ) ) . ( cic_user_major_label( $u->ID ) ? ', ' . esc_html( cic_user_major_label( $u->ID ) ) : '' ) . '</td>';
			echo '<td>' . ( $r->status === 'waitlist' ? 'Waitlist' : 'Confirmed' ) . '</td><td><form method="post">' . wp_nonce_field( 'cic_checkin', '_wpnonce', true, false ) . '<input type="hidden" name="cic_checkin" value="' . (int) $r->id . '">';
			echo $r->checked_in ? '<span class="cic-st cic-st--approved">✓ ' . esc_html( wp_date( 'g:i a', strtotime( $r->checked_in . ' UTC' ) ) ) . '</span> <button class="button-link" name="undo" value="1">Undo</button>' : '<button class="button button-primary">Check in</button>';
			echo '</form></td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="4">No one has signed up yet.</td></tr>';
		}
		echo '</tbody></table></div>';
		return;
	}
	echo '<p>Upcoming events and who signed up. Set a sign-up limit, or turn sign-up off, for any Event in its Details box, from <a href="' . esc_url( cic_admin_url( 'cic-events', 'events' ) ) . '">All events</a>.</p>';
	$events = (array) cic_events_for_site( true ); // S2: an Event with a password too, so its people can still be checked in
	echo '<table class="widefat striped" style="max-width:1000px"><thead><tr><th style="width:140px">Date</th><th>Event</th><th>Signed up</th><th>Waitlist</th><th></th></tr></thead><tbody>';
	foreach ( $events as $e ) {
		$c   = cic_signup_counts( $e['id'], $e['ts'] );
		$cap = cic_signup_cap( $e['id'] );
		echo '<tr><td>' . esc_html( wp_date( 'D, M j', $e['ts'], cic_ev_tz() ) ) . '</td><td><strong>' . esc_html( $e['t'] ) . '</strong>' . ( cic_signup_enabled( $e['id'] ) ? '' : ' <span class="description">(sign-up off)</span>' ) . '</td><td>' . (int) $c['confirmed'] . ( $cap ? ' of ' . $cap : '' ) . '</td><td>' . ( $c['waitlist'] ? (int) $c['waitlist'] : '—' ) . '</td><td><a class="button" href="' . esc_url(
			add_query_arg(
				[
					'key' => $e['id'],
					'ts'  => $e['ts'],
				],
				$base
			)
		) . '">People and check-in</a></td></tr>';
	}
	if ( ! $events ) {
		echo '<tr><td colspan="5">No upcoming Events. Make one in Events › All events.</td></tr>';
	}
	echo '</tbody></table></div>';
}
