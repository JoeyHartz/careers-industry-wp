<?php
/**
 * Graduating students keep their NetID for about a year, so seniors are asked to add a personal email:
 * a banner on their account page from January, a prompt every time they sign in, and an email in March,
 * April and May (sent in batches through the mail queue). The June conversion to Alumni comes in stage 3.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cic_seniors_missing_email() {
	$out = [];
	foreach ( get_users(
		[
			'role'       => 'ci_student',
			'meta_key'   => 'cic_grad_year',
			'meta_value' => (string) wp_date( 'Y' ),
			'number'     => -1,
		]
	) as $u ) {
		if ( ! is_email( cic_profile( $u->ID )['personal_email'] ) || ! cic_pemail_confirmed( $u->ID ) ) {
			$out[] = $u;
		}
	}
	return $out;
}

cic_email_def(
	'alumni_add_personal_email',
	[
		'group'   => 'Alumni',
		'label'   => 'Add a personal email (seniors)',
		'to'      => 'Seniors with no confirmed personal email (March to May, and when you send reminders from Accounts › Graduating)',
		'subject' => 'Add a personal email to keep your Careers & Industry account',
		'body'    => "# Keep your account after you graduate\n\nHi {first}, your illinois.edu email and NetID stop working about a year after graduation. Add a personal email to your Careers & Industry account and it becomes an Alumni account in June, with your profile, saved jobs and application tracker.\n\n[Add a personal email]({profile_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'profile_url' => 'The Profile tab of their account',
		],
		'sample'  => [
			'first'       => 'Ada',
			'profile_url' => home_url( '/account/#profile' ),
		],
	]
);
function cic_seniors_daily() {
	if ( empty( cic_acct_opts()['seniors'] ) ) {
		return;
	}
	$m = (int) wp_date( 'n' );
	if ( ! in_array( $m, [ 3, 4, 5 ], true ) ) {
		return;
	}
	$month = wp_date( 'Y-m' );
	foreach ( cic_seniors_missing_email() as $u ) {
		if ( get_user_meta( $u->ID, 'cic_senior_mailed', true ) === $month ) {
			continue;
		}
		$first  = $u->first_name ?: ( explode( ' ', (string) $u->display_name )[0] ?: 'there' );
		$queued = cic_email_queue(
			'alumni_add_personal_email',
			$u->user_email,
			[
				'first'       => $first,
				'profile_url' => cic_account_url() . '#profile',
			]
		);
		if ( $queued ) { // not queued: tomorrow's run tries again
			update_user_meta( $u->ID, 'cic_senior_mailed', $month );
		}
	}
}
