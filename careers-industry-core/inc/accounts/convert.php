<?php
/**
 * The June Student to Alumni conversion.
 *
 * Seniors are students whose expected graduation year is this year (Administrators can correct it before June).
 * In June, every senior with a personal email becomes an Alumni account: their profile, files, saved jobs and
 * application tracker carry over, their sharing with partners stops (the student directory is for students), and
 * we email the personal address a link (good for 14 days) to set a password. They set up two-step verification at
 * their first sign-in. No new approval: their NetID already confirmed who they are. Seniors without a personal
 * email stay as students, so an Administrator can reconnect them later.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Seniors for a year (default: this year), split into ready (personal email) and missing. */
function cic_seniors( $year = 0 ) {
	$year    = $year ?: (int) wp_date( 'Y' );
	$ready   = [];
	$missing = [];
	foreach ( get_users(
		[
			'role'       => 'ci_student',
			'meta_key'   => 'cic_grad_year',
			'meta_value' => (string) $year,
			'number'     => -1,
			'orderby'    => 'display_name',
		]
	) as $u ) {
		if ( is_email( cic_profile( $u->ID )['personal_email'] ) && cic_pemail_confirmed( $u->ID ) ) {
			$ready[] = $u;
		} else {
			$missing[] = $u;
		}
	}
	return [
		'ready'   => $ready,
		'missing' => $missing,
		'year'    => $year,
	];
}

cic_email_def(
	'alumni_welcome',
	[
		'group'    => 'Alumni',
		'label'    => 'Alumni account ready (choose a password)',
		'to'       => 'A graduating student, at their personal email, when their account becomes an Alumni account',
		'subject'  => 'Congratulations, {first}: your Careers & Industry alumni account is ready',
		'body'     => "# Congratulations, {first}.\n\nYour Careers & Industry account is now an Alumni account, with your profile, saved jobs and application tracker. From now on you sign in with this email, not your NetID.\n\nChoose a password to finish. The link works for 14 days; after that, use “Forgot password” on the sign-in page.\n\n[Choose my password]({password_url})\n\n~ As an alum you can mentor students, review portfolios, keep tracking jobs, and show a profile on the Alumni page if you’d like.",
		'vars'     => [
			'first'        => 'Their first name',
			'password_url' => 'The one-time link to choose a password',
		],
		'required' => [ 'password_url' ],
		'sample'   => [
			'first'        => 'Ada',
			'password_url' => home_url( '/sign-in/?m=welcome&u=42&t=sample' ),
		],
	]
);
/** Convert one student. Returns true or WP_Error. */
function cic_convert_to_alumni( $uid, $by = 'June conversion' ) {
	$u = get_userdata( $uid );
	if ( ! $u || cic_user_kind( $u ) !== 'student' ) {
		return new WP_Error( 'cic_convert', 'Only student accounts can be converted.' );
	}
	$p     = cic_profile( $uid );
	$email = strtolower( (string) $p['personal_email'] );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'cic_convert', 'They haven’t added a personal email.' );
	}
	if ( ! cic_pemail_confirmed( $uid ) ) {
		return new WP_Error( 'cic_convert', 'They haven’t confirmed their personal email yet (the link went to ' . $email . ').' );
	}
	$other = get_user_by( 'email', $email );
	if ( $other && $other->ID !== $uid ) {
		return new WP_Error( 'cic_convert', 'Another account already uses ' . $email . '.' );
	}
	$netid_email = $u->user_email;
	$r           = wp_update_user(
		[
			'ID'         => $uid,
			'user_email' => $email,
		]
	);
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$u = get_userdata( $uid );
	$u->set_role( 'ci_alumni' );
	$major = get_user_meta( $uid, 'cic_major', true );
	foreach ( [
		'cic_ext'          => 1,
		'cic_status'       => 'approved',
		'cic_req_role'     => 'alumni',
		'cic_alum_program' => isset( CIC_ACCT_MAJORS[ $major ] ) ? $major : 'other',
		'cic_alum_year'    => (int) get_user_meta( $uid, 'cic_grad_year', true ),
		'cic_netid_email'  => $netid_email,
		'cic_converted'    => time(),
		'cic_approved_at'  => time(),
	] as $k => $v ) {
		update_user_meta( $uid, $k, $v );
	}
	delete_user_meta( $uid, 'cic_email_ok' ); // confirmed when they use the set-password link
	delete_user_meta( $uid, 'cic_2fa' );
	delete_user_meta( $uid, 'cic_2fa_secret' );
	// Sharing was a student's consent to be seen as a student; it ends with the conversion.
	if ( cic_umeta_arr( $uid, 'cic_share' ) ) {
		update_user_meta(
			$uid,
			'cic_share',
			[
				'items'   => [],
				'at'      => time(),
				'version' => defined( 'CIC_CONSENT_VERSION' ) ? CIC_CONSENT_VERSION : '',
			]
		);
	}
	$p['personal_email'] = '';
	update_user_meta( $uid, 'cic_profile', $p );
	wp_set_password( wp_generate_password( 32, true, true ), $uid ); // they choose their own from the emailed link
	$t     = cic_link_make( $uid, 'welcome', 14 * DAY_IN_SECONDS );
	$link  = add_query_arg(
		[
			'm' => 'welcome',
			'u' => $uid,
			't' => $t,
		],
		cic_signin_url()
	);
	$first = $u->first_name ?: $u->display_name;
	cic_email_queue(
		'alumni_welcome',
		$email,
		[
			'first'        => $first,
			'password_url' => $link,
		]
	);
	cic_log( 'converted', $uid, $by . '. Now signs in with ' . $email );
	return true;
}

/** Run the conversion for this year's seniors. Returns [converted, skipped(with reasons)]. */
function cic_convert_run( $by = 'June conversion' ) {
	$s    = cic_seniors();
	$done = 0;
	$skip = [];
	foreach ( $s['ready'] as $u ) {
		$r = cic_convert_to_alumni( $u->ID, $by );
		if ( is_wp_error( $r ) ) {
			$skip[] = $u->display_name . ': ' . $r->get_error_message();
		} else {
			$done++;
		}
	}
	update_option(
		'cic_convert_last',
		[
			'year'    => $s['year'],
			'at'      => time(),
			'done'    => $done,
			'skipped' => $skip,
			'missing' => count( $s['missing'] ),
		],
		false
	);
	cic_log( 'conversion_run', 0, $done . ' converted, ' . count( $skip ) . ' skipped, ' . count( $s['missing'] ) . ' without a personal email' );
	if ( function_exists( 'cic_bust_site_data' ) ) {
		cic_bust_site_data();
	}
	return [ $done, $skip ];
}

/* Daily check: on or after the conversion day in June (default the 1st), run once a year if switched on. */
add_action(
	'cic_acct_daily',
	function () {
		$o = cic_acct_opts();
		if ( empty( $o['convert'] ) ) {
			return;
		}
		$y = (int) wp_date( 'Y' );
		$m = (int) wp_date( 'n' );
		$d = (int) wp_date( 'j' );
		if ( $m !== 6 || $d < max( 1, min( 28, (int) $o['convert_day'] ) ) ) {
			return;
		}
		$last = (array) get_option( 'cic_convert_last', [] );
		if ( (int) ( $last['year'] ?? 0 ) === $y ) {
			return;
		}
		cic_convert_run();
	},
	20
);


/* ---------- Admin: Accounts › Graduating ---------- */
function cic_convert_actions() {
	if ( empty( $_POST['cic_conv_do'] ) || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	check_admin_referer( 'cic_conv_do' );
	$do = sanitize_key( $_POST['cic_conv_do'] );
	if ( $do === 'one' ) {
		$r = cic_convert_to_alumni( absint( $_POST['user'] ?? 0 ), 'Converted early by an Administrator' );
		return is_wp_error( $r ) ? $r->get_error_message() : 'Converted. They’ve been emailed a link to choose a password (queued; it goes out within 5 minutes).'; }
	if ( $do === 'all' ) {
		[ $n, $skip ] = cic_convert_run( 'Run by an Administrator' );
		return $n . ' converted.' . ( $skip ? ' Skipped: ' . implode( '; ', $skip ) : '' ) . ' Welcome emails go out in batches.'; }
	if ( $do === 'remind' ) {
		$n = 0;
		foreach ( cic_seniors()['missing'] as $u ) {
			$first = $u->first_name ?: $u->display_name;
			cic_email_queue(
				'alumni_add_personal_email',
				$u->user_email,
				[
					'first'       => $first,
					'profile_url' => cic_account_url() . '#profile',
				]
			);
			$n++;
		}
		cic_log( 'conversion_reminder', 0, $n . ' reminders queued' );
		return $n . ' reminders queued.';
	}
	return '';
}
function cic_accounts_graduating() {
	$s    = cic_seniors();
	$o    = cic_acct_opts();
	$last = (array) get_option( 'cic_convert_last', [] );
	echo '<p>Students whose expected graduation year is <b>' . (int) $s['year'] . '</b>. In June, everyone with a personal email becomes an Alumni account automatically (' . ( empty( $o['convert'] ) ? '<b>switched off</b> in Settings' : 'on June ' . (int) $o['convert_day'] ) . '). Their profile, files, saved jobs and tracker carry over; sharing with partners ends; they get an email to choose a password and then set up two-step verification. Wrong year? Fix it on their account page.</p>';
	if ( ! empty( $last['year'] ) ) {
		echo '<div class="notice notice-info inline"><p>Last run: ' . esc_html( cic_fmt_time( $last['at'] ) ) . ' — ' . (int) $last['done'] . ' converted' . ( ! empty( $last['skipped'] ) ? ', skipped: ' . esc_html( implode( '; ', $last['skipped'] ) ) : '' ) . '.</p></div>';
	}
	echo '<h2>Ready to convert (' . count( $s['ready'] ) . ')</h2>';
	if ( $s['ready'] ) {
		echo '<table class="widefat striped" style="max-width:1000px"><thead><tr><th>Student</th><th>Major</th><th>Personal email</th><th></th></tr></thead><tbody>';
		foreach ( $s['ready'] as $u ) {
			echo '<tr><td><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a><br><span class="description">' . esc_html( cic_user_netid( $u ) ) . '</span></td><td>' . esc_html( cic_user_major_label( $u->ID ) ) . '</td><td>' . esc_html( cic_profile( $u->ID )['personal_email'] ) . '</td><td>';
			echo '<form method="post">';
			wp_nonce_field( 'cic_conv_do' );
			echo '<input type="hidden" name="user" value="' . (int) $u->ID . '"><button class="button button-small" name="cic_conv_do" value="one" onclick="return confirm(\'Convert ' . esc_js( $u->display_name ) . ' to an Alumni account now? Use this for a test run on a volunteer.\')">Convert now</button></form></td></tr>';
		}
		echo '</tbody></table>';
	} else {
		echo '<p>None yet.</p>';
	}
	echo '<h2 style="margin-top:28px">No personal email yet (' . count( $s['missing'] ) . ')</h2><p class="description">They stay student accounts after June. They see a reminder on their account page, at every sign-in, and by email in March, April and May.</p>';
	if ( $s['missing'] ) {
		echo '<ul>';
		foreach ( $s['missing'] as $u ) {
			echo '<li><a href="' . esc_url( cic_acct_url( [ 'user' => $u->ID ] ) ) . '">' . esc_html( $u->display_name ) . '</a> · ' . esc_html( $u->user_email ) . '</li>';
		} echo '</ul>';
		echo '<form method="post">';
		wp_nonce_field( 'cic_conv_do' );
		echo '<button class="button" name="cic_conv_do" value="remind">Email them a reminder now</button></form>';
	}
	if ( $s['ready'] ) {
		echo '<h2 style="margin-top:28px">Run the conversion now</h2><p class="description">Normally this runs by itself in June. Run it early only if you’re sure: it converts everyone listed under “Ready to convert”.</p><form method="post">';
		wp_nonce_field( 'cic_conv_do' );
		echo '<button class="button" name="cic_conv_do" value="all" onclick="return confirm(\'Convert all ' . count( $s['ready'] ) . ' ready seniors to Alumni accounts now? This can’t be undone automatically.\')">Convert all ' . count( $s['ready'] ) . ' now</button></form>';
	}
}

/* A converted alum can still sign in with their NetID until it expires. Keep the Shibboleth plugin from putting
	their old illinois.edu address back over the personal email they now use. */
add_filter(
	'shibboleth_user_email',
	function ( $email ) {
		$u = get_user_by( 'login', $email );
		return ( $u && get_user_meta( $u->ID, 'cic_converted', true ) ) ? $u->user_email : $email;
	}
);

/* ---------- Personal email confirmation ----------
	A student's personal email becomes their sign-in at graduation, so it has to be theirs: a new address counts once
	the link sent to it is used. Addresses saved before confirmation existed (no cic_pemail_ok meta) still count. */
function cic_pemail_confirmed( $uid ) {
	$e = strtolower( (string) cic_profile( $uid )['personal_email'] );
	if ( $e === '' ) {
		return false;
	}
	if ( ! metadata_exists( 'user', $uid, 'cic_pemail_ok' ) ) {
		return true; // saved before 1.18.2
	}
	return strtolower( (string) get_user_meta( $uid, 'cic_pemail_ok', true ) ) === $e;
}
cic_email_def(
	'alumni_confirm_personal_email',
	[
		'group'    => 'Alumni',
		'label'    => 'Confirm personal email',
		'to'       => 'The personal email a student added to their profile',
		'subject'  => 'Confirm your personal email for Careers & Industry',
		'body'     => "{name} added this address as their personal email on their Careers & Industry account. After graduation it becomes how they sign in.\n\nIf that’s you, confirm it. The link works for 7 days. If it isn’t you, ignore this email: nothing changes.\n\n[Confirm my email]({confirm_url})",
		'vars'     => [
			'name'        => 'The student’s name',
			'confirm_url' => 'The confirmation link',
		],
		'required' => [ 'confirm_url' ],
		'sample'   => [
			'name'        => 'Ada Student',
			'confirm_url' => home_url( '/?cic_pemail=42&t=sample' ),
		],
	]
);
/** Ask the owner of a new personal email to confirm it. Returns false when the day's cap stopped the email (no link is waiting then). */
function cic_pemail_request( $uid, $email ) {
	update_user_meta( $uid, 'cic_pemail_ok', '' );
	if ( ! cic_send_cap( $email, 'pemail', 3, 300 ) ) {
		delete_user_meta( $uid, 'cic_link_pemail' ); // a link sent to an earlier address no longer confirms anything
		return false;
	}
	// the link remembers the address it was sent to, and confirms only that one
	$t   = cic_link_make( $uid, 'pemail', 7 * DAY_IN_SECONDS, [ 'email' => strtolower( (string) $email ) ] );
	$u   = get_userdata( $uid );
	$url = add_query_arg(
		[
			'cic_pemail' => $uid,
			't'          => $t,
		],
		home_url( '/' )
	);
	cic_email_queue(
		'alumni_confirm_personal_email',
		$email,
		[
			'name'        => $u->display_name,
			'confirm_url' => $url,
		]
	);
	cic_log( 'pemail_sent', $uid, $email, $uid );
	return true;
}
/** Whether the personal email link was sent to the address the profile holds now (a link sent before the address was kept with it doesn't count). */
function cic_pemail_link_matches( $uid ) {
	$l = cic_umeta_arr( $uid, 'cic_link_pemail' );
	return ! empty( $l['email'] ) && strtolower( (string) $l['email'] ) === strtolower( (string) cic_profile( $uid )['personal_email'] );
}
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['cic_pemail'] ) ) {
			return;
		}
		$uid = absint( $_GET['cic_pemail'] );
		$t   = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
		cic_no_store();
		// opening the link only asks; confirming takes the button, so a mail scanner can't confirm on its own
		if ( ! cic_is_post() ) {
			if ( ! $uid || ! cic_link_use( $uid, 'pemail', $t, false ) || ! cic_pemail_link_matches( $uid ) ) {
				wp_die( '<h1>Link not valid</h1><p>This link is incomplete or has expired. Add the email again on your account page to get a new one.</p>', 'Careers & Industry', [ 'response' => 403 ] );
			}
			$e = cic_profile( $uid )['personal_email'];
			wp_die( '<h1>Confirm your personal email?</h1><p>Confirm <b>' . esc_html( $e ) . '</b> as the personal email on this Careers &amp; Industry account.</p><form method="post"><p><button type="submit" class="button button-primary">Confirm</button></p></form>', 'Careers & Industry', [ 'response' => 200 ] );
		}
		if ( ! $uid || ! cic_link_use( $uid, 'pemail', $t, false ) || ! cic_pemail_link_matches( $uid ) || ! cic_link_use( $uid, 'pemail', $t ) ) {
			wp_die( '<h1>Link not valid</h1><p>This link is incomplete or has expired.</p>', 'Careers & Industry', [ 'response' => 403 ] );
		}
		$e = strtolower( (string) cic_profile( $uid )['personal_email'] );
		update_user_meta( $uid, 'cic_pemail_ok', $e );
		cic_log( 'pemail_confirmed', $uid, $e, $uid );
		wp_safe_redirect( add_query_arg( 'm', 'pemail-ok', function_exists( 'cic_account_url' ) ? cic_account_url() : home_url( '/' ) ) );
		exit;
	}
);
