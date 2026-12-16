<?php
/**
 * Signing in: Illinois Login (the WordPress Shibboleth plugin) creates a Pending account for every new NetID,
 * people land on their account page after signing in, and only Administrators reach the WordPress dashboard.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** URL that starts Illinois Login and returns to $to (defaults to the account page). */
function cic_netid_login_url( $to = '' ) {
	$to = $to ?: cic_account_url();
	return add_query_arg(
		[
			'action'      => 'shibboleth',
			'redirect_to' => rawurlencode( $to ),
		],
		wp_login_url()
	);
}
function cic_account_url() {
	return function_exists( 'ci_page_url' ) ? ci_page_url( 'account' ) : home_url( '/account/' ); }
function cic_signin_url() {
	return function_exists( 'ci_page_url' ) ? ci_page_url( 'signin' ) : home_url( '/sign-in/' ); }

/** Whether the Shibboleth plugin is active. */
function cic_shib_active() {
	return function_exists( 'shibboleth_authenticate_user' ) || function_exists( 'shibboleth_session_active' ); }

/**
 * New NetID accounts start as Pending. Existing accounts keep their role, even if the Shibboleth plugin's
 * "Update User Roles" setting is on, so approvals made here are never undone at sign-in.
 */
add_filter(
	'shibboleth_user_role',
	function ( $role ) {
		$login = '';
		if ( function_exists( 'shibboleth_getoption' ) && function_exists( 'shibboleth_getenv' ) ) {
			$h     = (array) shibboleth_getoption( 'shibboleth_headers', [] );
			$login = (string) shibboleth_getenv( $h['username']['name'] ?? 'eppn' );
		}
		$u = $login ? get_user_by( 'login', $login ) : null;
		if ( $u && ! empty( $u->roles ) ) {
			return reset( $u->roles );
		}
		return 'ci_pending';
	},
	99
);

/**
 * Queue account_created for a NetID account, once per account in a request (WordPress can set the role before and after user_register,
 * so both hooks below may log). Not for an Administrator adding someone in wp-admin, or any signed-in person other than the new account.
 */
function cic_netid_analytics( int $uid ): void {
	static $sent = [];
	if ( isset( $sent[ $uid ] ) || is_admin() || ( get_current_user_id() && get_current_user_id() !== $uid ) ) {
		return;
	}
	$sent[ $uid ] = true;
	cic_analytics_capture( 'account_created', $uid, [ 'via' => 'netid' ] );
}

/** Mark new accounts and log them. */
add_action(
	'user_register',
	function ( $uid ) {
		$u = get_userdata( $uid );
		if ( ! empty( $GLOBALS['cic_ext_creating'] ) ) {
			return; // partner and alumni sign-ups are logged by external.php
		}
		if ( $u && in_array( 'ci_pending', (array) $u->roles, true ) ) {
			update_user_meta( $uid, 'cic_status', 'pending' );
			cic_log( 'account_created', $uid, 'NetID ' . cic_user_netid( $u ), $uid );
			cic_netid_analytics( $uid );
		}
	},
	20
);
/* Shibboleth sets the role after creating the user, so catch that too. */
add_action(
	'set_user_role',
	function ( $uid, $role, $old ) {
		if ( $role === 'ci_pending' && ! $old && empty( $GLOBALS['cic_ext_creating'] ) && ! get_user_meta( $uid, 'cic_status', true ) ) {
			update_user_meta( $uid, 'cic_status', 'pending' );
			cic_log( 'account_created', $uid, 'NetID ' . cic_user_netid( $uid ), $uid );
			cic_netid_analytics( $uid );
		}
	},
	10,
	3
);

/** Don't email the Administrator a WordPress "new user" notice for every NetID; Accounts › Needs review covers it. */
function cic_is_netid_signup( $user ) {
	// The Shibboleth plugin sends the notice before it sets the role, so also match the NetID username (netid@illinois.edu).
	return in_array( 'ci_pending', (array) $user->roles, true ) || ( ! in_array( 'administrator', (array) $user->roles, true ) && preg_match( '/@illinois\.edu$/i', (string) $user->user_login ) );
}
add_filter(
	'wp_send_new_user_notification_to_admin',
	function ( $send, $user ) {
		return cic_is_netid_signup( $user ) ? false : $send;
	},
	10,
	2
);
add_filter(
	'wp_send_new_user_notification_to_user',
	function ( $send, $user ) {
		return cic_is_netid_signup( $user ) ? false : $send;
	},
	10,
	2
);

/** After signing in, everyone but Administrators goes to their account page. */
add_filter(
	'login_redirect',
	function ( $to, $requested, $user ) {
		if ( ! $user || is_wp_error( $user ) ) {
			return $to;
		}
		if ( cic_is_admin_user( $user ) ) {
			return $to;
		}
		$acct = cic_account_url();
		if ( ! $requested || strpos( $requested, '/wp-admin' ) !== false ) {
			return $acct;
		}
		return wp_validate_redirect( $requested, $acct );
	},
	20,
	3
);

/** Only Administrators reach the WordPress dashboard; everyone else is sent to their account page. */
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		if ( ! is_user_logged_in() || current_user_can( 'manage_options' ) || current_user_can( 'edit_posts' ) ) {
			return;
		}
		$page = basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ?? '' ) ) );
		if ( in_array( $page, [ 'admin-post.php', 'async-upload.php' ], true ) ) {
			return;
		}
		wp_safe_redirect( cic_account_url() );
		exit;
	}
);
add_filter(
	'show_admin_bar',
	function ( $show ) {
		return current_user_can( 'manage_options' ) || current_user_can( 'edit_posts' ) ? $show : false;
	}
);

/** Signing out from the site returns to the home page. */
add_filter(
	'logout_redirect',
	function ( $to, $requested, $user ) {
		return ( $user && ! is_wp_error( $user ) && ! cic_is_admin_user( $user ) ) ? home_url( '/' ) : $to;
	},
	20,
	3
);

/** The WordPress login screen offers the site's sign-in page to people who land on it. */
add_action(
	'login_message',
	function ( $m ) {
		if ( sanitize_key( wp_unslash( $_GET['action'] ?? '' ) ) !== '' ) {
			return $m;
		}
		return $m . '<p class="message">Students and faculty: <a href="' . esc_url( cic_netid_login_url() ) . '">sign in with your Illinois NetID</a>. This form is for site administrators and test accounts.</p>';
	}
);

/** Data about the signed-in person for the theme's script (window.CI.me). */
function cic_me_front() {
	if ( ! is_user_logged_in() ) {
		return null;
	}
	$u    = wp_get_current_user();
	$uid  = $u->ID;
	$kind = cic_user_kind( $u );
	return [
		'id'              => $uid,
		'name'            => $u->display_name,
		'first'           => $u->first_name ?: explode( ' ', (string) $u->display_name )[0],
		'kind'            => $kind,
		'status'          => cic_user_status( $u ),
		'email'           => $u->user_email,
		// the organization a partner or alum belongs to (prefills the meeting form on the inquiry page)
		'org'             => in_array( $kind, [ 'employer', 'community', 'alumni' ], true ) ? ( function_exists( 'cic_user_org' ) && cic_user_org( $uid ) ? cic_ptitle( cic_user_org( $uid ) ) : ( (string) get_user_meta( $uid, 'cic_org_name', true ) ?: (string) get_user_meta( $uid, 'cic_alum_company', true ) ) ) : '',
		'careerInterests' => function_exists( 'cic_ci_can_edit' ) && cic_ci_can_edit( $uid ) ? cic_career_interests( $uid ) + [ 'major' => (string) get_user_meta( $uid, 'cic_major', true ) ] : null, // a student's ticks, for the Pathways page
		'saved'           => array_values( cic_umeta_arr( $uid, 'cic_saved' ) ),
		'tracked'         => array_values( array_filter( array_map( fn( $a ) => $a['key'] ?? '', cic_umeta_arr( $uid, 'cic_apps' ) ) ) ),
		'trackedIds'      => (object) array_column( array_filter( cic_umeta_arr( $uid, 'cic_apps' ), fn( $a ) => ! empty( $a['key'] ) ), 'id', 'key' ),
		'signups'         => function_exists( 'cic_signup_map' ) ? cic_signup_map( $uid ) : (object) [],
		'canTrack'        => function_exists( 'cic_can' ) ? cic_can( $u, 'track' ) : in_array( $kind, [ 'student', 'alumni', 'admin' ], true ),
		'canEvents'       => function_exists( 'cic_can' ) ? cic_can( $u, 'events' ) : cic_user_status( $u ) === 'approved',
		// an alum with employer status counts as a partner ("Show to: Partners" on Group blocks, site.js ciShow())
		'alumEmployer'    => function_exists( 'cic_is_alum_employer' ) && cic_is_alum_employer( $uid ),
	];
}

/** Settings and links for the theme's script (window.CI.acct). */
function cic_acct_front() {
	return [
		'visible'  => cic_acct_visible(),
		'live'     => ! empty( cic_acct_opts()['live'] ),
		'netid'    => cic_netid_login_url(),
		'join'     => function_exists( 'cic_join_url' ) ? cic_join_url() : '',
		'extOpen'  => function_exists( 'cic_ext_open' ) && cic_ext_open(),
		'tsKey'    => function_exists( 'cic_turnstile_ready' ) && cic_turnstile_ready() ? CIC_TS_SITEKEY : '',
		'pwRules'  => function_exists( 'cic_password_rules' ) ? cic_password_rules() : null,
		'extRoles' => defined( 'CIC_EXT_ROLES' ) ? CIC_EXT_ROLES : [],
		'local'    => wp_login_url( cic_account_url() ),
		'logout'   => wp_logout_url( home_url( '/' ) ),
		'account'  => cic_account_url(),
		'soon'     => function_exists( 'cic_soon_on' ) && cic_soon_on(),
		'signin'   => cic_signin_url(),
		'admin'    => admin_url( 'admin.php?page=cic-accounts' ),
		'review'   => admin_url( 'admin.php?page=cic-accounts&tab=pending' ), // Accounts › Needs review
		'privacy'  => cic_policy_url( 'privacy' ),
		'terms'    => cic_policy_url( 'terms' ),
		'shib'     => cic_shib_active(),
		'majors'   => CIC_ACCT_MAJORS,
		'year'     => (int) wp_date( 'Y' ),
	];
}
