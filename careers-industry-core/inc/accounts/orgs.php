<?php
/**
 * Organizations: employer and community partners from the same company or organization share one record,
 * with its jobs, proposals and inquiries. Every member manages it equally. A colleague's email must match one of
 * the organization's domains. When someone leaves, they lose access, and what the organization submitted stays.
 *
 * Also here: alumni asking to be considered an Employer Partner (a company email, confirmed, then a second approval).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		register_post_type(
			'ci_org',
			[
				'labels'           => [
					'name'                  => 'Partner Organizations',
					'singular_name'         => 'Partner Organization',
					'add_new_item'          => 'Add organization',
					'edit_item'             => 'Edit organization',
					'search_items'          => 'Search organizations',
					'not_found'             => 'No organizations yet',
					'featured_image'        => 'Logo',
					'set_featured_image'    => 'Set logo',
					'remove_featured_image' => 'Remove logo',
					'use_featured_image'    => 'Use as logo',
				],
				'public'           => false,
				'show_ui'          => true,
				'show_in_menu'     => false,
				'show_in_rest'     => false,
				'supports'         => [ 'title', 'thumbnail' ],
				'delete_with_user' => false,
				'capability_type'  => [ 'cic_org', 'cic_orgs' ],
				'capabilities'     => cic_admin_only_caps(),
				'map_meta_cap'     => true, // Administrators only
			]
		);
	}
);

function cic_org_get( $id ) {
	$p = get_post( $id );
	if ( ! $p || $p->post_type !== 'ci_org' ) {
		return null;
	}
	return [
		'id'      => (int) $p->ID,
		'name'    => $p->post_title,
		'type'    => get_post_meta( $p->ID, 'cic_type', true ) ?: 'employer',
		'domains' => array_values( (array) ( get_post_meta( $p->ID, 'cic_domains', true ) ?: [] ) ),
	];
}
function cic_orgs_all() {
	// full posts, so every organization's meta loads in one query
	return array_map(
		'cic_org_get',
		get_posts(
			[
				'post_type'     => 'ci_org',
				'post_status'   => 'any',
				'numberposts'   => -1,
				'orderby'       => 'title',
				'order'         => 'ASC',
				'no_found_rows' => true,
			]
		)
	);
}
function cic_clean_domains( $list ) {
	$out = [];
	foreach ( (array) $list as $d ) {
		$d = preg_replace( '#^(https?://)?(www\.)?|/.*$|^@#', '', strtolower( trim( (string) $d ) ) ); // trimmed and lowercased first, so ", https://x.com" and "HTTPS://x.com" lose their start too
		if ( preg_match( '/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $d ) && ! cic_is_free_email( 'x@' . $d ) ) {
			$out[] = $d;
		}
	}
	return array_values( array_unique( $out ) );
}
function cic_org_create( $name, $type, $domain = '' ) {
	$id = wp_insert_post(
		[
			'post_type'   => 'ci_org',
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( $name ),
		],
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	update_post_meta( $id, 'cic_type', $type === 'community' ? 'community' : 'employer' );
	update_post_meta( $id, 'cic_domains', cic_clean_domains( [ $domain ] ) );
	cic_log( 'org_created', 0, sanitize_text_field( $name ) );
	return $id;
}
/** The organization whose domains include this email's domain. */
function cic_org_for_email( $email ) {
	$dom = cic_email_domain( $email );
	if ( ! $dom || cic_is_free_email( $email ) ) {
		return 0;
	}
	foreach ( cic_orgs_all() as $o ) {
		if ( in_array( $dom, $o['domains'], true ) ) {
			return $o['id'];
		}
	}
	return 0;
}
function cic_user_org( $uid ) {
	$o = (int) get_user_meta( $uid, 'cic_org', true );
	return $o && get_post_type( $o ) === 'ci_org' ? $o : 0; }
function cic_org_members( $oid ) {
	return get_users(
		[
			'meta_key'   => 'cic_org',
			'meta_value' => (int) $oid,
			'number'     => 500,
			'orderby'    => 'display_name',
		]
	);
}
function cic_org_link( $uid, $oid ) {
	$was = (int) get_user_meta( $uid, 'cic_org', true );
	update_user_meta( $uid, 'cic_org', (int) $oid );
	if ( $was && $was !== (int) $oid && function_exists( 'cic_org_list_req_drop' ) ) {
		cic_org_list_req_drop( (int) $uid, $was ); // moved: their request to list the one they left goes with them
	}
	cic_log( 'org_linked', $uid, cic_ptitle( $oid ) );
}
/** Someone left: they lose access (role → Pending, status "removed"). The organization keeps everything it submitted. */
function cic_org_remove_member( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return;
	}
	$oid = cic_user_org( $uid );
	delete_user_meta( $uid, 'cic_org' );
	if ( $oid && function_exists( 'cic_org_list_req_drop' ) ) {
		cic_org_list_req_drop( (int) $uid, $oid ); // their request to list it goes with them: nobody to tell any more
	}
	if ( ! cic_is_admin_user( $u ) ) {
		$prev = reset( $u->roles );
		if ( $prev && $prev !== 'ci_pending' ) {
			update_user_meta( $uid, 'cic_prev_role', $prev );
		}
		$u->set_role( 'ci_pending' );
		update_user_meta( $uid, 'cic_status', 'removed' );
		if ( class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $uid )->destroy_all();
		}
	}
	cic_log( 'org_left', $uid, $oid ? cic_ptitle( $oid ) : '' );
}

/** Data for an organization's members (shown on their account page). */
function cic_org_front( $uid ) {
	$oid = cic_user_org( $uid );
	if ( ! $oid ) {
		return null;
	}
	$o            = cic_org_get( $oid );
	$o['members'] = array_map(
		fn( $m ) => [
			'id'     => $m->ID,
			'name'   => $m->display_name,
			'email'  => $m->user_email,
			'title'  => (string) get_user_meta( $m->ID, 'cic_title', true ),
			'you'    => $m->ID === $uid,
			'status' => cic_user_status( $m ),
		],
		cic_org_members( $oid )
	);
	if ( function_exists( 'cic_org_details' ) ) { // the public details a Member may keep, and what they may choose from
		$o['details']         = array_diff_key( cic_org_details( $oid ), array_flip( [ 'level', 'strip', 'ticks' ] ) );
		$o['canEdit']         = cic_org_can_edit( (int) $uid ) === $oid;
		$o['industryChoices'] = cic_org_industry_choices();
		$o['majorChoices']    = cic_org_major_choices();
	}
	return $o;
}

/* ---------- Admin: organization screen (name, type, domains, members) ---------- */
add_action(
	'add_meta_boxes_ci_org',
	function () {
		add_meta_box(
			'cic-org',
			'Organization',
			function ( $p ) {
				$o = cic_org_get( $p->ID ) ?: [
					'type'    => 'employer',
					'domains' => [],
				];
				wp_nonce_field( 'cic_org_save', 'cic_org_nonce' );
				echo '<p><label><b>Type</b><br><select name="cic_type"><option value="employer"' . selected( $o['type'], 'employer', false ) . '>Employer</option><option value="community"' . selected( $o['type'], 'community', false ) . '>Community organization</option></select></label></p>';
				echo '<p><label><b>Email domains</b><br><input type="text" class="large-text" name="cic_domains" value="' . esc_attr( implode( ', ', $o['domains'] ) ) . '" placeholder="example.com, example.org"></label><br><span class="description">Colleagues can be invited, and are matched at sign-up, only with an email at one of these domains. Personal domains such as gmail.com can’t be added.</span></p>';
				if ( $p->ID ) {
					cic_org_public_fields( $p->ID, $o['type'] );
				}
				$m = $p->ID ? cic_org_members( $p->ID ) : [];
				echo '<h3>Members</h3>';
				if ( ! $m ) {
					echo '<p>No members yet.</p>';
					return; }
				echo '<table class="widefat striped"><thead><tr><th>Name</th><th>Email</th><th>Status</th><th></th></tr></thead><tbody>';
				foreach ( $m as $u ) {
					echo '<tr><td><a href="' . esc_url( admin_url( 'admin.php?page=cic-accounts&user=' . $u->ID ) ) . '">' . esc_html( $u->display_name ) . '</a></td><td>' . esc_html( $u->user_email ) . '</td><td>' . esc_html( ucfirst( cic_user_status( $u ) ) ) . '</td>';
					echo '<td><button class="button-link-delete" name="cic_remove_member" value="' . (int) $u->ID . '" onclick="return confirm(\'Remove ' . esc_js( $u->display_name ) . ' from this organization? They lose access; what the organization submitted stays.\')">Remove (left the organization)</button></td></tr>';
				}
				echo '</tbody></table>';
			},
			'ci_org',
			'normal',
			'high'
		);
	}
);
add_action(
	'save_post_ci_org',
	function ( $id ) {
		if ( ! isset( $_POST['cic_org_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cic_org_nonce'] ) ), 'cic_org_save' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_post_meta( $id, 'cic_type', sanitize_key( wp_unslash( $_POST['cic_type'] ?? '' ) ) === 'community' ? 'community' : 'employer' );
		update_post_meta( $id, 'cic_domains', cic_clean_domains( explode( ',', sanitize_text_field( wp_unslash( $_POST['cic_domains'] ?? '' ) ) ) ) );
		cic_org_save_public_fields( (int) $id, sanitize_key( wp_unslash( $_POST['cic_type'] ?? '' ) ) === 'community' ? 'community' : 'employer' );
		if ( ! empty( $_POST['cic_remove_member'] ) ) {
			$uid = absint( $_POST['cic_remove_member'] );
			if ( cic_user_org( $uid ) === $id ) {
				cic_org_remove_member( $uid );
			}
		}
	}
);
/** The public details, Partnership level, Listed, In the Strip, ticks and Ways engaged, on the organization screen. */
function cic_org_public_fields( int $oid, string $type ): void {
	$d      = cic_org_details( $oid );
	$emp    = 'employer' === $type;
	$listed = (int) get_post_meta( $oid, 'cic_org_listed', true );
	echo '<h3>On the public pages</h3>';
	echo '<p class="description">The logo is the Logo box on the right. Members can edit the website, location, summary, focus, industries and majors themselves.</p>';
	echo '<p><label><b>Website</b><br><input type="text" class="large-text" name="cic_pub[site]" value="' . esc_attr( $d['site'] ) . '" placeholder="https://example.com"></label></p>';
	echo '<p><label><b>Location</b><br><input type="text" class="large-text" maxlength="100" name="cic_pub[loc]" value="' . esc_attr( $d['loc'] ) . '"></label></p>';
	echo '<p><label><b>Summary</b><br><textarea class="large-text" rows="3" maxlength="300" name="cic_pub[summary]">' . esc_textarea( $d['summary'] ) . '</textarea></label></p>';
	echo '<p><label><b>Focus area</b> (community organizations)<br><input type="text" class="large-text" maxlength="80" name="cic_pub[focus]" value="' . esc_attr( $d['focus'] ) . '"></label></p>';
	echo '<fieldset><legend><b>Industries</b> (employers)</legend><input type="hidden" name="cic_pub[industries][]" value="">';
	$inds = get_posts(
		[
			'post_type'   => 'ci_industry',
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
		]
	);
	foreach ( $inds as $i ) {
		echo '<label style="margin-right:14px;white-space:nowrap"><input type="checkbox" name="cic_pub[industries][]" value="' . (int) $i->ID . '"' . checked( in_array( (int) $i->ID, $d['industries'], true ), true, false ) . '> ' . esc_html( $i->post_title ) . '</label> ';
	}
	if ( ! $inds ) {
		echo '<span class="description">No Industries are published yet.</span>';
	}
	echo '</fieldset><fieldset style="margin-top:10px"><legend><b>Majors</b> (employers)</legend><input type="hidden" name="cic_pub[majors][]" value="">';
	foreach ( CIC_MAJORS as $k => $label ) {
		echo '<label style="margin-right:14px;white-space:nowrap"><input type="checkbox" name="cic_pub[majors][]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $d['majors'], true ), true, false ) . '> ' . esc_html( $label ) . '</label> ';
	}
	echo '</fieldset>';
	if ( $emp ) {
		echo '<p><label><b>Partnership level</b><br><select name="cic_org_level"><option value="">None</option>';
		foreach ( CIC_ORG_LEVELS as $l ) {
			echo '<option' . selected( $d['level'], $l, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p>';
	}
	echo '<p><label><input type="checkbox" name="cic_org_listed" value="1"' . checked( (bool) $listed, true, false ) . '> <b>Listed</b>: Show on the ' . ( $emp ? 'Employers' : 'Community' ) . ' page</label></p>';
	echo '<p><label><input type="checkbox" name="cic_org_strip" value="1"' . checked( $d['strip'], true, false ) . '> <b>In the Strip</b>: show the organization’s name in the “Students and alumni have joined” strip on the home and Pathways pages, Listed or not</label></p>';
	echo '<p><b>Ways engaged</b> staff ticks (no date; untick when stale)<br>';
	foreach ( CIC_ORG_TICKS as $k => $label ) {
		echo '<label style="margin-right:14px"><input type="checkbox" name="cic_org_ticks[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $d['ticks'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
	}
	echo '</p>';
	$ways = cic_org_ways( $oid );
	echo '<p>Ways engaged (last two academic years): <strong id="cic-org-ways">' . esc_html( $ways ? implode( ', ', $ways ) : 'None yet' ) . '</strong></p>';
	$req = $d['request'];
	if ( $req && ! $listed ) {
		$by      = get_userdata( (int) ( $req['by'] ?? 0 ) );
		$blocked = cic_org_list_blocked( $oid );
		echo '<div class="notice notice-' . ( $blocked ? 'warning' : 'info' ) . ' inline" id="cic-org-request"><p>' . esc_html( ( $by ? $by->display_name : 'A Member' ) . ' asked to be listed on ' . wp_date( 'M j, Y', (int) ( $req['at'] ?? 0 ) ) ) . '. ' . ( $blocked ? '<strong class="cic-unpublished">' . esc_html( $blocked ) . '</strong> ' : '' );
		// These buttons sit inside the post form, where a nested form is invalid: the form= attribute attaches them to
		// the separate form printed in the page footer.
		// Enter in the note does nothing: it would press Approve (the first button) while a decline note is being typed
		echo '<input type="text" form="cic-org-list-form" name="note" class="regular-text" placeholder="Optional note to them" onkeydown="if(event.key===\'Enter\'){event.preventDefault();}"> <button type="submit" form="cic-org-list-form" class="button button-primary" name="cic_acct_do" value="list_approve">Approve</button> <button type="submit" form="cic-org-list-form" class="button" name="cic_acct_do" value="list_decline">Decline</button></p></div>';
		add_action(
			'admin_footer',
			function () use ( $oid ) {
				echo '<form id="cic-org-list-form" method="post" action="' . esc_url( admin_url( 'admin.php?page=cic-accounts&tab=orgs' ) ) . '">';
				wp_nonce_field( 'cic_acct_do' );
				echo '<input type="hidden" name="org" value="' . (int) $oid . '"></form>';
			}
		);
	}
}

// phpcs:disable WordPress.Security.NonceVerification.Missing -- the save_post_ci_org handler verified cic_org_save
/** Save what cic_org_public_fields() showed. Staff only: the caller has checked the nonce and capability. */
function cic_org_save_public_fields( int $id, string $type ): void {
	if ( isset( $_POST['cic_pub'] ) && is_array( $_POST['cic_pub'] ) ) {
		$inds = get_posts(
			[
				'post_type'   => 'ci_industry',
				'post_status' => 'publish',
				'numberposts' => -1,
				'fields'      => 'ids',
			]
		);
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- every field is cleaned by cic_org_clean_details()
		[ $clean, $errors ] = cic_org_clean_details( wp_unslash( $_POST['cic_pub'] ), $type, $inds, array_keys( CIC_MAJORS ) );
		cic_org_save_details( $id, $clean ); // a website with an error isn't in $clean: the saved one stays
		if ( ! empty( $errors['site'] ) ) {
			cic_flash( false, 'Website not saved: ' . $errors['site'] . '. The organization’s other changes were saved.' );
		}
	}
	$level = sanitize_text_field( wp_unslash( $_POST['cic_org_level'] ?? '' ) );
	if ( 'employer' === $type && in_array( $level, CIC_ORG_LEVELS, true ) ) {
		update_post_meta( $id, 'cic_org_level', $level );
	} else {
		delete_post_meta( $id, 'cic_org_level' );
	}
	if ( empty( $_POST['cic_org_listed'] ) ) {
		delete_post_meta( $id, 'cic_org_listed' );
	} else {
		$waiting = ! (int) get_post_meta( $id, 'cic_org_listed', true ) && ! empty( cic_org_list_requests()[ $id ] );
		if ( $waiting && cic_org_list_blocked( $id ) ) { // not published: approving would tell the Member "listed" untruly
			cic_flash( 'warning', 'Not Listed: ' . cic_org_list_blocked( $id ) . ' The Member’s request is still waiting.' );
		} elseif ( $waiting ) {
			$res = cic_org_list_decide( $id, true ); // Listed answers a waiting request: it's approved, and the Member is told
			if ( is_wp_error( $res ) ) {
				cic_flash( 'warning', 'Not Listed: ' . $res->get_error_message() );
			}
		} else {
			if ( ! (int) get_post_meta( $id, 'cic_org_listed', true ) ) {
				update_post_meta( $id, 'cic_org_listed', time() );
			}
			delete_post_meta( $id, 'cic_org_list_req' );
		}
	}
	if ( empty( $_POST['cic_org_strip'] ) ) {
		delete_post_meta( $id, 'cic_org_strip' );
	} else {
		update_post_meta( $id, 'cic_org_strip', 1 );
	}
	$ticks = array_values( array_intersect( array_keys( CIC_ORG_TICKS ), array_map( 'sanitize_key', (array) wp_unslash( $_POST['cic_org_ticks'] ?? [] ) ) ) );
	if ( $ticks ) {
		update_post_meta( $id, 'cic_org_ticks', $ticks );
	} else {
		delete_post_meta( $id, 'cic_org_ticks' );
	}
	cic_log( 'org_public_saved', $id, get_the_title( $id ) );
	cic_bust_site_data();
}
// phpcs:enable WordPress.Security.NonceVerification.Missing
add_filter(
	'parent_file',
	function ( $f ) {
		global $current_screen;
		return ( $current_screen && $current_screen->post_type === 'ci_org' ) ? 'cic-collections' : $f;
	}
);
add_filter(
	'submenu_file',
	function ( $f ) {
		global $current_screen;
		return ( $current_screen && $current_screen->post_type === 'ci_org' ) ? 'cic-accounts' : $f;
	}
);

/* ---------- Alumni asking to be an Employer Partner ---------- */
// cic_emp_req: [ company, email, status: confirm|pending|approved|declined, at, note ]
function cic_emp_req( $uid ) {
	return cic_umeta_arr( $uid, 'cic_emp_req' ); }
function cic_is_alum_employer( $uid ) {
	$r = cic_emp_req( $uid );
	return cic_user_kind( $uid ) === 'alumni' && ( $r['status'] ?? '' ) === 'approved'; }

/** Who may submit what. $what = job | event | idea | project. */
function cic_can_submit( $uid, $what ) {
	return cic_can( $uid, $what ); }

cic_email_def(
	'partner_confirm_work_email',
	[
		'group'    => 'Partners',
		'label'    => 'Confirm work email (alum asking to be an Employer Partner)',
		'to'       => 'The alum’s work email',
		'subject'  => 'Confirm your work email for Careers & Industry',
		'body'     => "# Confirm your work email\n\nTo be considered an Employer Partner on Careers & Industry, confirm this is your work email. The link works once, for 24 hours.\n\n[Confirm my work email]({confirm_url})",
		'vars'     => [
			'confirm_url' => 'The one-time confirmation link',
		],
		'required' => [ 'confirm_url' ],
		'sample'   => [
			'confirm_url' => home_url( '/?cic_empmail=42&t=sample' ),
		],
	]
);
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/me/emp-request',
			[
				'methods'             => 'POST',
				'permission_callback' => fn() => is_user_logged_in(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( cic_user_kind( $uid ) !== 'alumni' ) {
						return cic_bad( 'Only alumni accounts can ask for this.' );
					}
					$cur = cic_emp_req( $uid );
					if ( in_array( $cur['status'] ?? '', [ 'pending', 'approved' ], true ) ) {
						return cic_bad( 'You’ve already asked.' );
					}
					$company = sanitize_text_field( (string) $q->get_param( 'company' ) );
					$email   = strtolower( sanitize_email( (string) $q->get_param( 'email' ) ) );
					$title   = sanitize_text_field( (string) $q->get_param( 'title' ) );
					$e       = [];
					if ( $company === '' ) {
						$e['company'] = 'Add your company.';
					}
					if ( $title === '' ) {
						$e['title'] = 'Add your job title.';
					}
					if ( ! is_email( $email ) ) {
						$e['email'] = 'Add your work email.';
					} elseif ( cic_is_free_email( $email ) ) {
						$e['email'] = 'Use your company email, not a personal one.';
					}
					if ( $e ) {
						return cic_bad( 'Check the highlighted fields.', $e );
					}
					if ( ! cic_rate_ok( 'empreq', 5, DAY_IN_SECONDS, $uid ) ) {
						return new WP_Error( 'cic_rate', 'Too many requests today. Try again tomorrow.', [ 'status' => 429 ] );
					}
					$t = cic_link_make( $uid, 'empmail', DAY_IN_SECONDS );
					update_user_meta(
						$uid,
						'cic_emp_req',
						[
							'company' => $company,
							'title'   => $title,
							'email'   => $email,
							'status'  => 'confirm',
							'at'      => time(),
							'note'    => '',
						]
					);
					cic_email(
						'partner_confirm_work_email',
						$email,
						[
							'confirm_url' => add_query_arg(
								[
									'cic_empmail' => $uid,
									't'           => $t,
								],
								home_url( '/' )
							),
						],
						[ 'system' => true ]
					);
					cic_log( 'emp_request', $uid, $company . ' · ' . $email . ' (confirming email)' );
					return cic_ok( $uid );
				},
			]
		);
	}
);
cic_email_def(
	'partner_emp_request',
	[
		'group'   => 'Partners',
		'label'   => 'Alum asked to be an Employer Partner (to you)',
		'to'      => 'Industry Relations (Notifications › New accounts)',
		'subject' => 'Employer Partner request: {name} ({company})',
		'body'    => "# An alum asked to be an Employer Partner\n\n{name} confirmed their work email, {email}, at **{company}**.\n\n[Review it]({review_url})",
		'vars'    => [
			'name'       => 'The alum’s name',
			'email'      => 'The work email they confirmed',
			'company'    => 'Their company',
			'review_url' => 'The Accounts review queue',
		],
		'sample'  => [
			'name'       => 'Sam Rivera',
			'email'      => 'sam@acme.example',
			'company'    => 'Acme Design',
			'review_url' => admin_url( 'admin.php?page=cic-accounts' ),
		],
	]
);
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['cic_empmail'] ) ) {
			return;
		}
		$uid = absint( $_GET['cic_empmail'] );
		$t   = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
		cic_no_store();
		$r = cic_emp_req( $uid );
		// opening the link only asks; confirming takes the button, so a mail scanner can't confirm on its own (as the personal email link)
		if ( ! cic_is_post() ) {
			if ( ! $uid || ( $r['status'] ?? '' ) !== 'confirm' || ! cic_link_use( $uid, 'empmail', $t, false ) ) {
				wp_safe_redirect( add_query_arg( 'm', 'link-expired', cic_account_url() ) );
				exit; }
			wp_die( '<h1>Confirm your work email?</h1><p>Confirm <b>' . esc_html( (string) ( $r['email'] ?? '' ) ) . '</b> as your work email at ' . esc_html( (string) ( $r['company'] ?? '' ) ) . ', and send your Employer Partner request to Industry Relations.</p><form method="post"><p><button type="submit" class="button button-primary">Confirm</button></p></form>', 'Careers & Industry', [ 'response' => 200 ] );
		}
		if ( ! $uid || ( $r['status'] ?? '' ) !== 'confirm' || ! cic_link_use( $uid, 'empmail', $t ) ) {
			wp_safe_redirect( add_query_arg( 'm', 'link-expired', cic_account_url() ) );
			exit; }
		$r['status'] = 'pending';
		$r['at']     = time();
		update_user_meta( $uid, 'cic_emp_req', $r );
		$u = get_userdata( $uid );
		cic_email(
			'partner_emp_request',
			cic_notify_to( 'accounts' ),
			[
				'name'       => $u->display_name,
				'email'      => $r['email'],
				'company'    => $r['company'],
				'review_url' => admin_url( 'admin.php?page=cic-accounts' ),
			]
		);
		cic_log( 'emp_request', $uid, $r['company'] . ' · email confirmed', $uid );
		wp_safe_redirect( add_query_arg( 'm', 'emp-confirmed', cic_account_url() ) );
		exit;
	}
);

cic_email_def(
	'partner_emp_approved',
	[
		'group'   => 'Partners',
		'label'   => 'Employer Partner request approved',
		'to'      => 'The alum who asked',
		'subject' => 'You’re now an Employer Partner on Careers & Industry',
		'body'    => "# You’re an Employer Partner, {first}.\n\nYou can now post jobs and propose sponsored projects for {company} from your account, as well as everything you could do before.\n\n{note}\n\n[Go to your account]({account_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'company'     => 'Their company',
			'note'        => 'Your note, if you wrote one when approving',
			'account_url' => 'Their account page',
		],
		'sample'  => [
			'first'       => 'Sam',
			'company'     => 'Acme Design',
			'note'        => 'Welcome aboard!',
			'account_url' => home_url( '/account/' ),
		],
	]
);
cic_email_def(
	'partner_emp_declined',
	[
		'group'   => 'Partners',
		'label'   => 'Employer Partner request declined',
		'to'      => 'The alum who asked',
		'subject' => 'About your Employer Partner request',
		'body'    => "# About your Employer Partner request\n\nWe weren’t able to approve your request to be an Employer Partner. Your alumni account is unchanged.\n\n{note}\n\n[Go to your account]({account_url})",
		'vars'    => [
			'note'        => 'Your note, if you wrote one when declining',
			'account_url' => 'Their account page',
		],
		'sample'  => [
			'note'        => 'We couldn’t confirm that email belongs to Acme Design.',
			'account_url' => home_url( '/account/' ),
		],
	]
);
/** Administrator decision on an alum's Employer Partner request. */
function cic_emp_decide( $uid, $approve, $org = 0, $note = '' ) {
	// read, decide and write under one lock, so two presses at once (a double click) decide it once: one organization, one email
	$lock = 'emp_req_' . (int) $uid;
	if ( ! cic_lock( $lock, 5 ) ) {
		return new WP_Error( 'cic_acct', 'Lots of requests right now. Please try again in a moment.' );
	}
	try {
		$r = cic_emp_req( $uid );
		if ( ( $r['status'] ?? '' ) !== 'pending' ) {
			return new WP_Error( 'cic_acct', 'There’s no request waiting.' );
		}
		if ( $approve ) {
			$oid = $org === 'new' ? cic_org_create( $r['company'], 'employer', cic_email_domain( $r['email'] ) ) : (int) $org;
			if ( is_wp_error( $oid ) ) {
				return $oid;
			}
			if ( ! $oid || get_post_type( $oid ) !== 'ci_org' ) {
				return new WP_Error( 'cic_acct', 'Choose their organization.' );
			}
			cic_org_link( $uid, $oid );
			update_user_meta( $uid, 'cic_title', $r['title'] ?? '' );
		}
		$r['status']  = $approve ? 'approved' : 'declined';
		$r['note']    = $note;
		$r['decided'] = time();
		update_user_meta( $uid, 'cic_emp_req', $r );
	} finally {
		cic_unlock( $lock );
	}
	$u = get_userdata( $uid );
	cic_log( 'emp_decided', $uid, ( $approve ? 'Approved' : 'Declined' ) . ( $note ? '. Note: ' . $note : '' ) );
	$first = $u->first_name ?: $u->display_name;
	cic_email(
		$approve ? 'partner_emp_approved' : 'partner_emp_declined',
		$u->user_email,
		[
			'first'       => $first,
			'company'     => $r['company'],
			'note'        => cic_email_note( $note ),
			'account_url' => cic_account_url(),
		]
	);
	return true;
}
