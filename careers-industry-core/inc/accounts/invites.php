<?php
/**
 * Invitations. Faculty invite employer partners, community partners, alumni and students; partners invite colleagues
 * (their email must match the organization's domain); alumni invite other alumni; Administrators invite anyone.
 * An invitation pre-fills the sign-up. It never skips email confirmation or Administrator approval. The person who
 * sent it is emailed when it's accepted and when the account is approved.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_INVITE_DAYS        = 30;
const CIC_INVITE_ROLE_LABELS = [
	'employer'  => 'Employer Partner',
	'community' => 'Community Partner',
	'alumni'    => 'Alumni',
	'student'   => 'Student',
];

/** Which kinds of account this person can invite. */
function cic_invite_roles_for( $uid ) {
	return array_values( array_filter( [ 'employer', 'community', 'alumni', 'student' ], fn( $r ) => cic_can( $uid, 'invite_' . $r ) ) );
}

function cic_invite_hash( $t ) {
	return hash_hmac( 'sha256', (string) $t, wp_salt( 'auth' ) . '|invite' ); }

/** A usable invitation (not used, not expired) by its link token, or null. */
function cic_invite_find( $t ) {
	global $wpdb;
	if ( ! preg_match( '/^[A-Za-z0-9]{32}$/', (string) $t ) ) {
		return null;
	}
	$tb = cic_acct_tables()['invites'];
	$r  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tb WHERE token = %s", cic_invite_hash( $t ) ) );
	if ( ! $r || $r->status !== 'sent' || strtotime( $r->created . ' UTC' ) < time() - CIC_INVITE_DAYS * DAY_IN_SECONDS ) {
		return null;
	}
	return $r;
}

/** '' when this sign-up fits the invitation, or a message. */
function cic_invite_allows( $inv, $d ) {
	if ( $inv->role !== $d['role'] ) {
		return 'This invitation is for a ' . ( CIC_INVITE_ROLE_LABELS[ $inv->role ] ?? $inv->role ) . ' account.';
	}
	if ( $inv->org_id ) {
		$o = cic_org_get( $inv->org_id );
		if ( $o && $o['domains'] && ! in_array( cic_email_domain( $d['email'] ), $o['domains'], true ) ) {
			return 'Use your ' . esc_html( $o['name'] ) . ' email (' . implode( ' or ', array_map( fn( $x ) => '@' . $x, $o['domains'] ) ) . ').';
		}
	}
	return '';
}
function cic_invite_attach( $invite_id, $uid ) {
	global $wpdb;
	$tb = cic_acct_tables()['invites'];
	$wpdb->update(
		$tb,
		[
			'status'  => 'joined',
			'user_id' => $uid,
			'updated' => current_time( 'mysql', true ),
		],
		[ 'id' => (int) $invite_id ]
	);
	$inv = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tb WHERE id = %d", $invite_id ) );
	if ( $inv && $inv->org_id ) {
		update_user_meta( $uid, 'cic_invite_org', (int) $inv->org_id );
	}
	if ( $inv ) {
		update_user_meta( $uid, 'cic_invited_by', (int) $inv->inviter_id );
	}
}

/** Tell the inviter when their invitation is accepted (email confirmed and 2FA set up) and when it's approved. */
function cic_invite_event( $uid, $what ) {
	global $wpdb;
	$tb  = cic_acct_tables()['invites'];
	$inv = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tb WHERE user_id = %d ORDER BY id DESC LIMIT 1", $uid ) );
	if ( ! $inv ) {
		return;
	}
	$wpdb->update(
		$tb,
		[
			'status'  => $what,
			'updated' => current_time( 'mysql', true ),
		],
		[ 'id' => $inv->id ]
	);
	if ( $what === 'declined' ) {
		return;
	}
	$who = get_userdata( $inv->inviter_id );
	$u   = get_userdata( $uid );
	if ( ! $who || ! $u ) {
		return;
	}
	$name = esc_html( $u->display_name );
	cic_mail(
		$who->user_email,
		$what === 'approved' ? $u->display_name . '’s account is approved' : $u->display_name . ' accepted your invitation',
		cic_mail_h( $what === 'approved' ? $name . ' is in.' : $name . ' accepted your invitation' )
		. cic_mail_p( $what === 'approved' ? 'Industry Relations approved the Careers &amp; Industry account you invited ' . $name . ' to create.' : $name . ' created their Careers &amp; Industry account. Industry Relations will review it, and we’ll let you know when it’s approved.' )
		. cic_mail_button( cic_account_url() . '#invite', 'See your invitations' )
	);
	if ( $what === 'accepted' ) {
		cic_log( 'invite_accepted', $uid, 'Invited by ' . $who->display_name, $uid );
	}
}

function cic_invite_send( $from_uid, $email, $role, $note = '' ) {
	global $wpdb;
	$email = strtolower( sanitize_email( $email ) );
	$role  = sanitize_key( $role );
	$note  = mb_substr( sanitize_textarea_field( $note ), 0, 1000 );
	$e     = [];
	if ( ! in_array( $role, cic_invite_roles_for( $from_uid ), true ) ) {
		$e['role'] = 'You can’t send that kind of invitation.';
	}
	if ( ! is_email( $email ) ) {
		$e['email'] = 'Add a valid email address.';
	}
	$org  = 0;
	$kind = cic_user_kind( $from_uid );
	if ( ! $e && in_array( $kind, [ 'employer', 'community', 'alumni' ], true ) && in_array( $role, [ 'employer', 'community' ], true ) ) {
		$org = cic_user_org( $from_uid );
		$o   = $org ? cic_org_get( $org ) : null;
		if ( ! $o ) {
			$e['email'] = 'Your account isn’t linked to an organization yet. Ask Industry Relations to link it.';
		} elseif ( ! $o['domains'] ) {
			$e['email'] = 'Your organization has no email domain on file yet. Ask Industry Relations to add one.';
		} elseif ( ! in_array( cic_email_domain( $email ), $o['domains'], true ) ) {
			$e['email'] = 'Colleagues need an email at ' . implode( ' or ', array_map( fn( $x ) => '@' . $x, $o['domains'] ) ) . '.';
		}
	}
	if ( ! $e && $role === 'student' && ! preg_match( '/@illinois\.edu$/i', $email ) ) {
		$e['email'] = 'Students are invited at their @illinois.edu email.';
	}
	if ( ! $e && $role !== 'student' && preg_match( '/@([\w-]+\.)*illinois\.edu$/i', $email ) ) {
		$e['email'] = 'Use a personal or work email; illinois.edu addresses sign in with NetID.';
	}
	if ( ! $e && get_user_by( 'email', $email ) ) {
		$e['email'] = 'That person already has an account.';
	}
	if ( $e ) {
		return cic_bad( 'Check the highlighted fields.', $e );
	}
	if ( ! cic_rate_ok( 'invite' . $from_uid, 25, DAY_IN_SECONDS ) ) {
		return new WP_Error( 'cic_rate', 'That’s a lot of invitations for one day. Try again tomorrow.', [ 'status' => 429 ] );
	}
	$tb   = cic_acct_tables()['invites'];
	$dupe = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $tb WHERE email = %s AND status = 'sent' AND created > %s", $email, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
	if ( $dupe ) {
		return cic_bad( 'Someone already invited that person today.', [ 'email' => 'Already invited today.' ] );
	}
	$t   = wp_generate_password( 32, false );
	$now = current_time( 'mysql', true );
	$wpdb->insert(
		$tb,
		[
			'token'      => cic_invite_hash( $t ),
			'email'      => $email,
			'role'       => $role,
			'org_id'     => $org,
			'inviter_id' => $from_uid,
			'note'       => $note,
			'status'     => $role === 'student' ? 'student' : 'sent',
			'created'    => $now,
			'updated'    => $now,
		]
	);
	$who   = get_userdata( $from_uid );
	$wname = esc_html( $who->display_name );
	$oname = $org ? esc_html( cic_ptitle( $org ) ) : '';
	$label = [
		'employer'  => 'an employer partner',
		'community' => 'a community partner',
		'alumni'    => 'an alum',
		'student'   => 'a student',
	][ $role ];
	$link  = $role === 'student' ? cic_signin_url() : cic_join_url( [ 'invite' => $t ] );
	cic_mail(
		$email,
		$wname . ' invited you to Careers & Industry',
		cic_mail_h( 'You’re invited to Careers &amp; Industry' )
		. cic_mail_p( $wname . ( $oname ? ' at ' . $oname : '' ) . ' invited you to create a Careers &amp; Industry account as ' . $label . '. Careers &amp; Industry is the University of Illinois School of Art &amp; Design’s hub for Industrial Design and Graphic Design careers, run by Industry Relations.' )
		. ( $note ? '<p style="margin:0 0 12px;padding:12px;background:#F8F6F2;white-space:pre-wrap;">' . esc_html( $note ) . '</p>' : '' )
		. ( $role === 'student' ? cic_mail_p( 'Sign in with your Illinois NetID to set up your account.' ) : cic_mail_p( 'You’ll confirm your email and set up two-step verification, and Industry Relations reviews every new account. The link works for ' . CIC_INVITE_DAYS . ' days.' ) )
		. cic_mail_button( $link, $role === 'student' ? 'Sign in with NetID' : 'Create my account', true ),
		[ 'reply_to' => $who->user_email ]
	);
	cic_log( 'invite_sent', $from_uid, ( CIC_INVITE_ROLE_LABELS[ $role ] ?? $role ) . ': ' . $email );
	return true;
}

function cic_invites_by( $uid ) {
	global $wpdb;
	$tb = cic_acct_tables()['invites'];
	return array_map(
		fn( $r ) => [
			'email'  => $r->email,
			'role'   => CIC_INVITE_ROLE_LABELS[ $r->role ] ?? $r->role,
			'status' => strtotime( $r->created . ' UTC' ) < time() - CIC_INVITE_DAYS * DAY_IN_SECONDS && $r->status === 'sent' ? 'expired' : $r->status,
			'at'     => strtotime( $r->created . ' UTC' ),
		],
		(array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $tb WHERE inviter_id = %d ORDER BY id DESC LIMIT 100", $uid ) )
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/me/invite',
			[
				'methods'             => 'POST',
				'permission_callback' => fn() => is_user_logged_in(),
				'callback'            => function ( WP_REST_Request $q ) {
					$r = cic_invite_send( get_current_user_id(), (string) $q->get_param( 'email' ), (string) $q->get_param( 'role' ), (string) $q->get_param( 'note' ) );
					return is_wp_error( $r ) ? $r : cic_ok( get_current_user_id() );
				},
			]
		);
		/* What an invitation link pre-fills on the Join page. */
		register_rest_route(
			'ci/v1',
			'/auth/invite',
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $q ) {
					$inv = cic_invite_find( (string) $q->get_param( 't' ) );
					if ( ! $inv ) {
						return new WP_Error( 'cic_invite', 'This invitation has expired or was already used. Ask the person who invited you to send a new one.', [ 'status' => 404 ] );
					}
					$who = get_userdata( $inv->inviter_id );
					return new WP_REST_Response(
						[
							'email' => $inv->email,
							'role'  => $inv->role,
							'org'   => $inv->org_id ? cic_ptitle( $inv->org_id ) : '',
							'from'  => $who ? $who->display_name : 'Industry Relations',
						],
						200
					);
				},
			]
		);
	}
);
