<?php
/**
 * Permissions: what each user group can do, set by Administrators in Settings › Team and access, with per-person
 * overrides on each account. Nothing here can switch off the safeguards that stay fixed in code:
 *  - only Administrators reach the WordPress dashboard;
 *  - students' information is shown only with their opt-in, after the viewer agrees to the student information
 *    terms, and every view is logged (students can never be given the directory);
 *  - partners and alumni sign in with two-step verification;
 *  - every new account and every submission needs an Administrator's approval.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_PERM_GROUPS = [
	'faculty'   => 'Faculty',
	'employer'  => 'Employer Partners',
	'community' => 'Community Partners',
	'alumni'    => 'Alumni',
	'student'   => 'Students',
];

/** Feature key => [ label, description, defaults (groups that have it), groups it can never be given to ]. */
function cic_perm_features() {
	return [
		'events'           => [ 'Sign up for events', 'Event sign-ups, waitlists and reminders.', [ 'faculty', 'employer', 'community', 'alumni', 'student' ], [] ],
		'track'            => [ 'Save and track jobs', 'Saved jobs and the application tracker.', [ 'alumni', 'student' ], [] ],
		'job'              => [ 'Post jobs', 'Submit jobs for the job board (still reviewed by you).', [ 'faculty', 'employer', 'community' ], [] ],
		'event'            => [ 'Submit upcoming events', 'Send upcoming events for you to make into Events on the site.', [ 'faculty' ], [] ],
		'idea'             => [ 'Propose event ideas', 'Talks, workshops, studio visits, reviews (still reviewed by you).', [ 'faculty', 'employer', 'community', 'alumni' ], [] ],
		'project'          => [ 'Propose sponsored projects', 'Sponsored project ideas (still reviewed by you).', [ 'employer', 'community' ], [] ],
		'directory'        => [ 'See the student directory', 'Students who chose to share, after agreeing to the student information terms.', [ 'faculty', 'employer', 'community', 'alumni' ], [ 'student' ] ],
		'invite_employer'  => [ 'Invite employer partners', 'Partners can only invite colleagues at their organization’s domain.', [ 'faculty', 'employer' ], [] ],
		'invite_community' => [ 'Invite community partners', 'Partners can only invite colleagues at their organization’s domain.', [ 'faculty', 'community' ], [] ],
		'invite_alumni'    => [ 'Invite alumni', '', [ 'faculty', 'alumni' ], [] ],
		'invite_student'   => [ 'Invite students', 'Students get a link to sign in with NetID.', [ 'faculty' ], [] ],
	];
}
/** Features an alum gets once approved as an Employer Partner (unless switched off for Employer Partners or for them). */
const CIC_ALUM_EMPLOYER_FEATURES = [ 'job', 'project', 'invite_employer' ];

function cic_perm_defaults() {
	$out = [];
	foreach ( CIC_PERM_GROUPS as $g => $l ) {
		foreach ( cic_perm_features() as $f => $d ) {
			$out[ $g ][ $f ] = in_array( $g, $d[2], true );
		}
	}
	return $out;
}
function cic_perm_locked( $group, $feature ) {
	$d = cic_perm_features()[ $feature ] ?? null;
	return ! $d || in_array( $group, $d[3], true ); }
function cic_perms() {
	$saved = get_option( 'cic_perms', [] );
	$out   = cic_perm_defaults();
	foreach ( $out as $g => $fs ) {
		foreach ( $fs as $f => $v ) {
			if ( cic_perm_locked( $g, $f ) ) {
				$out[ $g ][ $f ] = false;
				continue; }
			if ( isset( $saved[ $g ][ $f ] ) ) {
				$out[ $g ][ $f ] = (bool) $saved[ $g ][ $f ];
			}
		}
	}
	return $out;
}
function cic_perm_overrides( $uid ) {
	return cic_umeta_arr( $uid, 'cic_perm_over' ); }

/** Can this person use this feature right now? Administrators always can; nobody can before approval. */
function cic_can( $uid, $feature ) {
	$u = is_object( $uid ) ? $uid : get_userdata( $uid );
	if ( ! $u ) {
		return false;
	}
	if ( cic_is_admin_user( $u ) ) {
		return true;
	}
	if ( cic_user_status( $u ) !== 'approved' ) {
		return false;
	}
	$g = cic_user_kind( $u );
	if ( ! isset( CIC_PERM_GROUPS[ $g ] ) || cic_perm_locked( $g, $feature ) ) {
		return false;
	}
	$o = cic_perm_overrides( $u->ID );
	if ( isset( $o[ $feature ] ) ) {
		return (bool) $o[ $feature ];
	}
	$p = cic_perms();
	if ( $g === 'alumni' && in_array( $feature, CIC_ALUM_EMPLOYER_FEATURES, true ) && function_exists( 'cic_is_alum_employer' ) && cic_is_alum_employer( $u->ID ) ) {
		return ! empty( $p['employer'][ $feature ] );
	}
	return ! empty( $p[ $g ][ $feature ] );
}

/* The capabilities the rest of the code checks follow the permissions above. */
const CIC_CAP_FEATURES = [
	'cic_events'      => [ 'events' ],
	'cic_track_jobs'  => [ 'track' ],
	'cic_submit_jobs' => [ 'job' ],
	'cic_propose'     => [ 'event', 'idea', 'project' ],
	'cic_directory'   => [ 'directory' ],
	'cic_invite'      => [ 'invite_employer', 'invite_community', 'invite_alumni', 'invite_student' ],
];
add_filter(
	'user_has_cap',
	function ( $all, $caps, $args, $user ) {
		foreach ( (array) $caps as $cap ) {
			if ( ! isset( CIC_CAP_FEATURES[ $cap ] ) || ! empty( $all['manage_options'] ) ) {
				continue;
			}
			$all[ $cap ] = false;
			foreach ( CIC_CAP_FEATURES[ $cap ] as $f ) {
				if ( cic_can( $user, $f ) ) {
					$all[ $cap ] = true;
					break; }
			}
		}
		return $all;
	},
	20,
	4
);

/** Plain-language summary of a change, for the activity log. */
function cic_perm_diff( $before, $after ) {
	$f    = cic_perm_features();
	$bits = [];
	foreach ( $after as $g => $fs ) {
		foreach ( $fs as $k => $v ) {
			if ( ( $before[ $g ][ $k ] ?? null ) !== $v ) {
						$bits[] = ( CIC_PERM_GROUPS[ $g ] ?? $g ) . ': ' . $f[ $k ][0] . ( $v ? ' on' : ' off' );
			}
		}
	}
	return implode( '; ', $bits );
}

/* ---------- Admin: Settings › Team and access, and the per-account section ---------- */
function cic_perms_actions() {
	if ( empty( $_POST['cic_perms_do'] ) || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	check_admin_referer( 'cic_perms_do' );
	$do     = sanitize_key( $_POST['cic_perms_do'] );
	$before = cic_perms();
	if ( $do === 'reset' ) {
		delete_option( 'cic_perms' );
		$d = cic_perm_diff( $before, cic_perms() );
		cic_log( 'permissions', 0, 'Reset to defaults' . ( $d ? ': ' . $d : '' ) );
		return 'Permissions reset to the defaults.';
	}
	if ( $do === 'save' ) {
		$in  = (array) wp_unslash( $_POST['perm'] ?? [] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only read as true/false below
		$new = [];
		foreach ( CIC_PERM_GROUPS as $g => $l ) {
			foreach ( cic_perm_features() as $f => $d ) {
				if ( ! cic_perm_locked( $g, $f ) ) {
								$new[ $g ][ $f ] = ! empty( $in[ $g ][ $f ] );
				}
			}
		}
		update_option( 'cic_perms', $new, false );
		$d = cic_perm_diff( $before, cic_perms() );
		if ( $d ) {
			cic_log( 'permissions', 0, $d );
		}
		return $d ? 'Saved. Changes take effect right away.' : 'No changes.';
	}
	if ( $do === 'user' ) {
		$uid = absint( $_POST['user'] ?? 0 );
		$u   = get_userdata( $uid );
		if ( ! $u || cic_is_admin_user( $u ) ) {
			return '';
		}
		$in   = (array) wp_unslash( $_POST['over'] ?? [] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value goes through sanitize_key() and must be allow or deny
		$o    = [];
		$bits = [];
		$old  = cic_perm_overrides( $uid );
		$f    = cic_perm_features();
		foreach ( $f as $k => $d ) {
			$v = sanitize_key( $in[ $k ] ?? '' );
			if ( $v === 'allow' ) {
				$o[ $k ] = 1;
			} elseif ( $v === 'deny' ) {
				$o[ $k ] = 0;
			}
			$was = isset( $old[ $k ] ) ? ( $old[ $k ] ? 'allow' : 'deny' ) : '';
			$now = isset( $o[ $k ] ) ? ( $o[ $k ] ? 'allow' : 'deny' ) : '';
			if ( $was !== $now ) {
				$bits[] = $d[0] . ': ' . ( $now === 'allow' ? 'allowed' : ( $now === 'deny' ? 'not allowed' : 'group default' ) );
			}
		}
		if ( $o ) {
			update_user_meta( $uid, 'cic_perm_over', $o );
		} else {
			delete_user_meta( $uid, 'cic_perm_over' ); // no overrides keeps no key, so the list of people with their own reads only real ones
		}
		if ( $bits ) {
			cic_log( 'permissions_user', $uid, implode( '; ', $bits ) );
		}
		return $bits ? 'Saved this person’s permissions.' : 'No changes.';
	}
	return '';
}

function cic_accounts_perms() {
	$p = cic_perms();
	$f = cic_perm_features();
	echo '<p>Choose what each group can do. Changes take effect right away, and every change is recorded on the Activity tab. To give one person more or less than their group, use the Permissions section on their account page.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'cic_perms_do' );
	echo '<table class="widefat striped cic-perms" style="max-width:1150px"><thead><tr><th>Feature</th>';
	foreach ( CIC_PERM_GROUPS as $l ) {
		echo '<th style="text-align:center">' . esc_html( $l ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $f as $k => $d ) {
		echo '<tr><td><strong>' . esc_html( $d[0] ) . '</strong>' . ( $d[1] ? '<br><span class="description">' . esc_html( $d[1] ) . '</span>' : '' ) . '</td>';
		foreach ( CIC_PERM_GROUPS as $g => $l ) {
			$def = in_array( $g, $d[2], true );
			echo '<td style="text-align:center">' . ( cic_perm_locked( $g, $k ) ? '<span title="Students can’t be given access to other students’ information" aria-label="Not available">—</span>' :
				'<label><span class="screen-reader-text">' . esc_html( $l . ': ' . $d[0] ) . '</span><input type="checkbox" name="perm[' . esc_attr( $g ) . '][' . esc_attr( $k ) . ']" value="1"' . checked( $p[ $g ][ $k ], true, false ) . '></label>' . ( $p[ $g ][ $k ] !== $def ? '<br><span class="description">changed</span>' : '' ) ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
	echo '<p class="description" style="max-width:1150px">Alumni approved as Employer Partners also get <em>Post jobs</em>, <em>Propose sponsored projects</em> and <em>Invite employer partners</em> when those are on for Employer Partners. Every account still sees and edits their own profile and inquiries.</p>';
	echo '<p><button class="button button-primary" name="cic_perms_do" value="save">Save permissions</button> <button class="button" name="cic_perms_do" value="reset" onclick="return confirm(\'Reset every group to the default permissions? Per-person overrides stay.\')">Reset to defaults</button></p></form>';
	echo '<h2 class="title">Always on, and can’t be changed here</h2><ul style="list-style:disc;padding-left:20px;max-width:900px">'
		. '<li>Only Administrators can open the WordPress dashboard.</li>'
		. '<li>Students’ information is shown only to people they chose to share with, after those people agree to the student information terms, and every profile view is logged. Students never see other students’ information.</li>'
		. '<li>Partners and alumni sign in with two-step verification.</li>'
		. '<li>Every new account, job and proposal needs your approval.</li></ul>';
	$over = get_users(
		[
			'meta_query' => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'     => 'cic_perm_over',
					'value'   => [ '', 'a:0:{}' ], // an empty list, as a save with no overrides left it before
					'compare' => 'NOT IN',
				],
			],
			'number'     => 200,
		]
	);
	$over = array_filter( $over, fn( $u ) => (bool) cic_perm_overrides( $u->ID ) );
	if ( $over ) {
		echo '<h2 class="title">People with their own permissions</h2><ul>';
		foreach ( $over as $u ) {
			$bits = [];
			foreach ( cic_perm_overrides( $u->ID ) as $k => $v ) {
				$bits[] = ( $f[ $k ][0] ?? $k ) . ( $v ? ': allowed' : ': not allowed' );
			}
			echo '<li><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a> · ' . esc_html( implode( ', ', $bits ) ) . '</li>';
		}
		echo '</ul>';
	}
	cic_rel_perm_section();
}

/** Section on one account's admin page. */
function cic_account_perms_section( $uid ) {
	$u = get_userdata( $uid );
	$g = cic_user_kind( $u );
	if ( ! isset( CIC_PERM_GROUPS[ $g ] ) ) {
		return;
	}
	$o = cic_perm_overrides( $uid );
	$p = cic_perms();
	echo '<h2 class="title">Permissions</h2><p class="description">“Group default” follows Settings › Team and access for ' . esc_html( CIC_PERM_GROUPS[ $g ] ) . '. Changes are logged.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'cic_perms_do' );
	echo '<input type="hidden" name="user" value="' . (int) $uid . '"><table class="widefat striped" style="max-width:820px"><tbody>';
	foreach ( cic_perm_features() as $k => $d ) {
		if ( cic_perm_locked( $g, $k ) ) {
			continue;
		}
		$cur = isset( $o[ $k ] ) ? ( $o[ $k ] ? 'allow' : 'deny' ) : '';
		$eff = cic_can( $u, $k );
		echo '<tr><td><strong>' . esc_html( $d[0] ) . '</strong></td><td><select name="over[' . esc_attr( $k ) . ']" aria-label="' . esc_attr( $d[0] ) . '"><option value="">Group default (' . ( $p[ $g ][ $k ] ? 'on' : 'off' ) . ')</option><option value="allow"' . selected( $cur, 'allow', false ) . '>Allow</option><option value="deny"' . selected( $cur, 'deny', false ) . '>Don’t allow</option></select></td><td>' . ( $eff ? '✓ Can' : '— Can’t' ) . ( cic_user_status( $u ) !== 'approved' ? ' <span class="description">(once approved)</span>' : '' ) . '</td></tr>';
	}
	echo '</tbody></table><p><button class="button" name="cic_perms_do" value="user">Save permissions</button></p></form>';
}
