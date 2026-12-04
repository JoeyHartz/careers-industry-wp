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

/** '' when this sign-up fits the invitation, or a message: plain text, which the Join page shows with textContent. */
function cic_invite_allows( $inv, $d ) {
	if ( $inv->role !== $d['role'] ) {
		return 'This invitation is for a ' . ( CIC_INVITE_ROLE_LABELS[ $inv->role ] ?? $inv->role ) . ' account.';
	}
	if ( (string) ( $inv->email ?? '' ) !== '' && strtolower( trim( (string) $d['email'] ) ) !== strtolower( trim( (string) $inv->email ) ) ) {
		return 'This invitation is for ' . $inv->email . '. Use that email, or ask the person who invited you to send a new invitation.';
	}
	if ( $inv->org_id ) {
		$o = cic_org_get( $inv->org_id );
		if ( $o && $o['domains'] && ! in_array( cic_email_domain( $d['email'] ), $o['domains'], true ) ) {
			return 'Use your ' . $o['name'] . ' email (' . implode( ' or ', array_map( fn( $x ) => '@' . $x, $o['domains'] ) ) . ').';
		}
	}
	return '';
}
/**
 * Use up an invitation before its account is made: only one request can move it from sent to joined, so parallel
 * sign-ups with one link can't make several accounts. Returns whether this request got it.
 */
function cic_invite_claim( $invite_id ) {
	global $wpdb;
	$tb = cic_acct_tables()['invites'];
	return 1 === (int) $wpdb->query( $wpdb->prepare( "UPDATE $tb SET status = 'joined', updated = %s WHERE id = %d AND status = 'sent'", current_time( 'mysql', true ), (int) $invite_id ) );
}
/** Give a claimed invitation back when its account couldn't be made. */
function cic_invite_unclaim( $invite_id ) {
	global $wpdb;
	$tb = cic_acct_tables()['invites'];
	$wpdb->query( $wpdb->prepare( "UPDATE $tb SET status = 'sent' WHERE id = %d AND status = 'joined' AND user_id = 0", (int) $invite_id ) );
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

cic_email_def(
	'invite_accepted',
	[
		'group'   => 'Accounts',
		'label'   => 'Invitation accepted',
		'to'      => 'The person who sent the invitation',
		'subject' => '{name} accepted your invitation',
		'body'    => "# {name} accepted your invitation\n\n{name} created their Careers & Industry account. Industry Relations will review it, and we’ll let you know when it’s approved.\n\n[See your invitations]({invites_url})",
		'vars'    => [
			'name'        => 'The name of the person they invited',
			'invites_url' => 'The Invite tab of their account',
		],
		'sample'  => [
			'name'        => 'Jordan Lee',
			'invites_url' => home_url( '/account/#invite' ),
		],
	]
);
cic_email_def(
	'invite_approved',
	[
		'group'   => 'Accounts',
		'label'   => 'Invited account approved',
		'to'      => 'The person who sent the invitation',
		'subject' => '{name}’s account is approved',
		'body'    => "# {name} is in.\n\nIndustry Relations approved the Careers & Industry account you invited {name} to create.\n\n[See your invitations]({invites_url})",
		'vars'    => [
			'name'        => 'The name of the person they invited',
			'invites_url' => 'The Invite tab of their account',
		],
		'sample'  => [
			'name'        => 'Jordan Lee',
			'invites_url' => home_url( '/account/#invite' ),
		],
	]
);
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
	cic_email(
		$what === 'approved' ? 'invite_approved' : 'invite_accepted',
		$who->user_email,
		[
			'name'        => $u->display_name,
			'invites_url' => cic_account_url() . '#invite',
		]
	);
	if ( $what === 'accepted' ) {
		cic_log( 'invite_accepted', $uid, 'Invited by ' . $who->display_name, $uid );
	}
}

cic_email_def(
	'invite_join',
	[
		'group'    => 'Accounts',
		'label'    => 'Invitation',
		'to'       => 'The partner or alum someone invited (replies go to the inviter)',
		'subject'  => '{inviter} invited you to Careers & Industry',
		'body'     => "# You’re invited to Careers & Industry\n\n{inviter}{at_org} invited you to create a Careers & Industry account as {as_what}. Careers & Industry is the University of Illinois School of Art & Design’s hub for Industrial Design and Graphic Design careers, run by Industry Relations.\n\n{note}\n\nYou’ll confirm your email and set up two-step verification, and Industry Relations reviews every new account. The link works for {days} days.\n\n[Create my account]({join_url})",
		'vars'     => [
			'inviter'  => 'The name of the person who invited them',
			'at_org'   => '“ at” and the inviter’s organization, or nothing',
			'as_what'  => 'The kind of account (an employer partner, a community partner, an alum, a student)',
			'note'     => 'The inviter’s note, if they wrote one',
			'days'     => 'How many days the link works',
			'join_url' => 'Their invitation link',
		],
		'required' => [ 'join_url' ],
		'sample'   => [
			'inviter'  => 'Alex Kim',
			'at_org'   => ' at Acme Design',
			'as_what'  => 'an employer partner',
			'note'     => 'Hi Jordan, this is where we post our internships.',
			'days'     => '30',
			'join_url' => home_url( '/join/?invite=sample' ),
		],
	]
);
cic_email_def(
	'invite_student',
	[
		'group'   => 'Accounts',
		'label'   => 'Invitation (student)',
		'to'      => 'The student someone invited (replies go to the inviter)',
		'subject' => '{inviter} invited you to Careers & Industry',
		'body'    => "# You’re invited to Careers & Industry\n\n{inviter}{at_org} invited you to create a Careers & Industry account as {as_what}. Careers & Industry is the University of Illinois School of Art & Design’s hub for Industrial Design and Graphic Design careers, run by Industry Relations.\n\n{note}\n\nSign in with your Illinois NetID to set up your account.\n\n[Sign in with NetID]({signin_url})",
		'vars'    => [
			'inviter'    => 'The name of the person who invited them',
			'at_org'     => '“ at” and the inviter’s organization, or nothing',
			'as_what'    => 'The kind of account (an employer partner, a community partner, an alum, a student)',
			'note'       => 'The inviter’s note, if they wrote one',
			'signin_url' => 'The sign-in page',
		],
		'sample'  => [
			'inviter'    => 'Prof. Dana Ortiz',
			'at_org'     => '',
			'as_what'    => 'a student',
			'note'       => '',
			'signin_url' => home_url( '/sign-in/' ),
		],
	]
);
function cic_invite_send( $from_uid, $email, $role, $note = '' ) {
	global $wpdb;
	$email = strtolower( sanitize_email( $email ) );
	$role  = sanitize_key( $role );
	$note  = mb_substr( sanitize_textarea_field( $note ), 0, 1000 );
	$e     = [];
	// counted before anything is checked, so the answers below can't be tried without limit
	if ( ! cic_rate_ok( 'invite', 25, DAY_IN_SECONDS, $from_uid ) ) {
		return new WP_Error( 'cic_rate', 'That’s a lot of invitations for one day. Try again tomorrow.', [ 'status' => 429 ] );
	}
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
	if ( $e ) {
		return cic_bad( 'Check the highlighted fields.', $e );
	}
	// Someone who already has an account gets no email, but the inviter sees what they would for anyone else (as at
	// Join), so the Invite tab doesn't tell them which addresses have accounts.
	$has  = (bool) get_user_by( 'email', $email );
	$tb   = cic_acct_tables()['invites'];
	$dupe = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $tb WHERE email = %s AND status IN ('sent','student') AND created > %s", $email, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) ); // a student invitation is saved as 'student'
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
	if ( $has ) {
		cic_log( 'invite_sent', $from_uid, ( CIC_INVITE_ROLE_LABELS[ $role ] ?? $role ) . ': ' . $email . ' (already has an account, so not emailed)' );
		return true;
	}
	$who   = get_userdata( $from_uid );
	$label = [
		'employer'  => 'an employer partner',
		'community' => 'a community partner',
		'alumni'    => 'an alum',
		'student'   => 'a student',
	][ $role ];
	$vars  = [
		'inviter' => $who->display_name,
		'at_org'  => $org ? ' at ' . cic_ptitle( $org ) : '',
		'as_what' => $label,
		'note'    => cic_email_note( $note ),
	];
	if ( $role === 'student' ) {
		cic_email( 'invite_student', $email, $vars + [ 'signin_url' => cic_signin_url() ], [ 'reply_to' => $who->user_email ] );
	} else {
		cic_email(
			'invite_join',
			$email,
			$vars + [
				'days'     => (string) CIC_INVITE_DAYS,
				'join_url' => cic_join_url( [ 'invite' => $t ] ),
			],
			[ 'reply_to' => $who->user_email ]
		);
	}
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
