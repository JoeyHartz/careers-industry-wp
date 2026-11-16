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
		$first = $u->first_name ?: ( explode( ' ', (string) $u->display_name )[0] ?: 'there' );
		$html  = '<p style="margin:0 0 10px;font-size:20px;font-family:Georgia,serif;font-weight:bold;">Keep your account after you graduate</p>'
			. '<p style="margin:0 0 12px;">Hi ' . esc_html( $first ) . ', your illinois.edu email and NetID stop working about a year after graduation. Add a personal email to your Careers &amp; Industry account and it becomes an Alumni account in June, with your profile, saved jobs and application tracker.</p>'
			. cic_mail_button( cic_account_url() . '#profile', 'Add a personal email', true );
		cic_mailq_add( $u->user_email, 'Add a personal email to keep your Careers & Industry account', $html );
		update_user_meta( $u->ID, 'cic_senior_mailed', $month );
	}
}
