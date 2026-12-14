<?php
/**
 * Personal data (1.26.0): WordPress's Tools › Export Personal Data and Erase Personal Data find everything this
 * plugin keeps about a person, by their email address; the privacy policy guide gets a summary; deleting an account
 * also removes the records that held their email; and Settings › Personal data chooses whether deleting the plugin
 * removes all of its data (uninstall.php).
 *
 * Erasing keeps the WordPress account itself (name, email, role): deleting the account is a separate step.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/uninstall-wipe.php';

/** User meta that holds secrets: erased, never exported. */
const CIC_PRIV_SECRET_META = [ 'cic_2fa', 'cic_2fa_secret', 'cic_2fa_step', 'cic_2fa_new', 'cic_ecode', 'cic_actas', 'cic_fails' ];
/** User meta an erased account keeps so it still works (state, not personal details). */
const CIC_PRIV_KEEP_META = [
	'cic_status',
	'cic_onboarded',
	'cic_approved_at',
	'cic_email_ok',
	'cic_ext',
	'cic_org',
	'cic_perm_over',
	'cic_rel_manage', // staff's own setting; erasing keeps it like cic_perm_over
	'cic_prev_role',
	'cic_req_role',
	'cic_converted',
	// the wish not to get Return Invitations outlives the data (R14)
	'cic_expo_no_invites',
	// two-step sign-in stays as it was, so erasing never lets someone set up their own authenticator on the account
	'cic_2fa',
	'cic_2fa_secret',
	'cic_2fa_step',
	'cic_fails',
];
/** Readable names for profile fields and user meta in an export. */
const CIC_PRIV_LABELS = [
	'about'                => 'About',
	'experience'           => 'Experience',
	'education'            => 'Education',
	'portfolio'            => 'Portfolio link',
	'phone'                => 'Phone',
	'personal_email'       => 'Personal email',
	'cic_major'            => 'Major',
	'cic_major_other'      => 'Major (other)',
	'cic_grad_year'        => 'Graduation year',
	'cic_title'            => 'Job title',
	'cic_company'          => 'Company',
	'cic_org_name'         => 'Organization',
	'cic_alum_company'     => 'Company (alumni profile)',
	'cic_alum_program'     => 'Program (alumni profile)',
	'cic_alum_year'        => 'Class year (alumni profile)',
	'cic_public'           => 'Alumni profile shown on the site',
	'cic_status'           => 'Account status',
	'cic_req_role'         => 'Account type requested',
	'cic_last_signin'      => 'Last signed in',
	'cic_approved_at'      => 'Approved',
	'cic_agreed_at'        => 'Agreed to the terms',
	'cic_student_terms_at' => 'Agreed to the student directory terms',
];

/* ---------- Finding a person's records ---------- */
/** Posts of a type whose email meta is the address or whose user meta is the account. */
function cic_priv_posts( $type, $email, $uid, $user_key = 'ci_user', $email_key = 'ci_email' ) {
	$or = [ 'relation' => 'OR' ];
	if ( $email && $email_key ) {
		$or[] = [
			'key'   => $email_key,
			'value' => $email,
		];
	}
	if ( $uid ) {
		$or[] = [
			'key'   => $user_key,
			'value' => (int) $uid,
		];
	}
	if ( count( $or ) < 2 ) {
		return [];
	}
	return get_posts(
		[
			'post_type'        => $type,
			'post_status'      => array_keys( get_post_stati() ), // trashed ones too
			'posts_per_page'   => -1,
			'meta_query'       => $or, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a person's records, on request
			'suppress_filters' => true,
		]
	);
}
function cic_priv_date( $v ) {
	if ( is_numeric( $v ) && (int) $v > 0 ) {
		return wp_date( 'Y-m-d H:i', (int) $v );
	}
	return (string) $v;
}
function cic_priv_val( $v ) {
	if ( is_array( $v ) || is_object( $v ) ) {
		return wp_json_encode( $v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}
	return is_bool( $v ) ? ( $v ? 'Yes' : 'No' ) : (string) $v;
}
/** [ name, value ] pairs for an item, skipping empty values. */
function cic_priv_pairs( $map ) {
	$out = [];
	foreach ( $map as $name => $value ) {
		$value = cic_priv_val( $value );
		if ( '' !== trim( $value ) ) {
			$out[] = [
				'name'  => $name,
				'value' => $value,
			];
		}
	}
	return $out;
}

/**
 * Review Session IDs for the survey group: those a person was the student in, or (by account or by the email they signed up
 * with) the Reviewer in.
 */
function cic_priv_rev_sessions( $email, $u, string $side ): array {
	global $wpdb;
	$rt = cic_rev_tables();
	if ( 'student' === $side ) {
		if ( ! $u ) {
			return [];
		}
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$rt['sessions']} WHERE student_id = %d", $u->ID ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	$rids = array_map( 'intval', array_column( cic_rev_signups_of( $u ? (int) $u->ID : 0, (string) $email ), 'id' ) );
	if ( ! $rids ) {
		return [];
	}
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$rt['sessions']} WHERE reviewer_id IN (" . implode( ',', array_fill( 0, count( $rids ), '%d' ) ) . ')', $rids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/** One session's answers from one side, as name and value pairs (a repeated wording gets a number). */
function cic_priv_rev_answer_pairs( array $rows ): array {
	$map = [];
	foreach ( $rows as $a ) {
		$name = (string) $a['q_label'];
		for ( $i = 2; isset( $map[ $name ] ); $i++ ) {
			$name = $a['q_label'] . ' (' . $i . ')';
		}
		$map[ $name ] = $a['value'];
	}
	return cic_priv_pairs( $map );
}

/** What an eraser says when a Review Event it touches is busy (it changed nothing there, and runs again). */
const CIC_PRIV_REV_BUSY = 'A Portfolio review event was busy, so its part is left for the next run.';

/** What the Illinois Design Expo eraser says when an Expo it touches is busy (it changed nothing there, and runs again). */
const CIC_PRIV_EXPO_BUSY = 'An Illinois Design Expo was busy, so its part is left for the next run.';

/* ---------- The groups: id => [ label, export( email, user ) => items, erase( email, user, must ) => [ removed, retained, messages, done = true ] ] ---------- */
function cic_priv_groups() {
	global $wpdb;
	$t = function_exists( 'cic_acct_tables' ) ? cic_acct_tables() : [];
	$g = [];

	$g['cic-account'] = [
		'Careers & Industry account',
		function ( $email, $u ) {
			if ( ! $u ) {
				return [];
			}
			$profile = (array) get_user_meta( $u->ID, 'cic_profile', true );
			$data    = [ 'Account type' => implode( ', ', array_map( fn( $r ) => wp_roles()->role_names[ $r ] ?? $r, (array) $u->roles ) ) ];
			foreach ( $profile as $k => $v ) {
				$data[ CIC_PRIV_LABELS[ $k ] ?? ucfirst( str_replace( '_', ' ', (string) $k ) ) ] = $v;
			}
			foreach ( CIC_PRIV_LABELS as $k => $label ) {
				if ( 0 === strpos( $k, 'cic_' ) ) {
					$v = get_user_meta( $u->ID, $k, true );
					if ( '' !== $v && null !== $v ) {
						$data[ $label ] = substr( $k, -3 ) === '_at' || 'cic_last_signin' === $k ? cic_priv_date( $v ) : $v;
					}
				}
			}
			// Career Interests by name, the ones hidden for now too (their Pathway or Industry is in draft or in the trash)
			$ci = function_exists( 'cic_ci_stored' ) ? cic_ci_stored( (int) $u->ID ) : [];
			$by = [];
			foreach ( [
				'pathways'   => 'Pathways',
				'industries' => 'Industries',
			] as $kind => $label ) {
				$names = array_filter( array_map( fn( $id ) => get_post( $id ) ? cic_pathway_name( get_post( $id )->post_title ) : '', $ci[ $kind ] ?? [] ) );
				if ( $names ) {
					$by[] = $label . ': ' . implode( ', ', $names ) . '.';
				}
			}
			if ( $by ) {
				$data['Career interests'] = implode( ' ', $by );
			}
			$req = get_user_meta( $u->ID, 'cic_emp_req', true );
			if ( is_array( $req ) && $req ) {
				$data['Employer account request'] = array_intersect_key( $req, array_flip( [ 'company', 'title', 'email', 'status' ] ) );
			}
			if ( function_exists( 'cic_org_list_reqs_by' ) ) { // a waiting request to list an organization names them
				foreach ( cic_org_list_reqs_by( (int) $u->ID ) as $oid => $at ) {
					$data[ 'Request to list ' . cic_ptitle( $oid ) ] = 'Asked ' . cic_priv_date( $at ) . ', waiting';
				}
			}
			return [
				[
					'group_id'    => 'cic-account',
					'group_label' => 'Careers & Industry account',
					'item_id'     => 'cic-account-' . $u->ID,
					'data'        => cic_priv_pairs( $data ),
				],
			];
		},
		function ( $email, $u ) {
			if ( ! $u ) {
				return [ false, false, [] ];
			}
			$n   = 0;
			$msg = [ 'The account itself (name, email address and role) is kept. Delete the user to remove it.' ];
			// before the meta loop below: PostHog is asked to delete the Analytics ID from cron. When no deletion could be
			// queued, the loop keeps the ID (if there is one), so a later Erasure can queue it
			$queued = function_exists( 'cic_analytics_forget' ) && cic_analytics_forget( $u->ID );
			if ( $queued ) {
				++$n; // the Analytics ID was deleted
				$msg[] = 'What PostHog holds about this account is being deleted from it. The activity log shows when it’s done.';
			}
			foreach ( array_keys( get_user_meta( $u->ID ) ) as $k ) {
				if ( 0 === strpos( $k, 'cic_' ) && ! in_array( $k, CIC_PRIV_KEEP_META, true ) && ! in_array( $k, [ 'cic_files', 'cic_photo' ], true ) && ( $queued || 'cic_analytics_id' !== $k ) ) {
					delete_user_meta( $u->ID, $k );
					++$n;
				}
			}
			if ( function_exists( 'cic_org_list_req_drop' ) ) {
				cic_org_list_req_drop( (int) $u->ID ); // a waiting request to list an organization names them
			}
			if ( function_exists( 'cic_bust_site_data' ) ) {
				cic_bust_site_data(); // an alumni profile may have been on the site
			}
			return [ $n > 0, true, $msg ];
		},
	];

	$g['cic-consent'] = [
		'Consent',
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( ! $u || empty( $t['consent'] ) ) {
				return [];
			}
			$items = [];
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, items, version, at FROM {$t['consent']} WHERE user_id = %d ORDER BY id", $u->ID ) ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
				$items[] = [
					'group_id'    => 'cic-consent',
					'group_label' => 'Consent',
					'item_id'     => 'cic-consent-' . $r->id,
					'data'        => cic_priv_pairs(
						[
							'What you agreed to share' => $r->items,
							'Version'                  => $r->version,
							'When'                     => $r->at,
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( ! $u || empty( $t['consent'] ) ) {
				return [ false, false, [] ];
			}
			return [ (bool) $wpdb->delete( $t['consent'], [ 'user_id' => $u->ID ] ), false, [] ]; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		},
	];

	$g['cic-files'] = [
		'Uploaded files',
		function ( $email, $u ) {
			if ( ! $u ) {
				return [];
			}
			$items = [];
			$files = (array) get_user_meta( $u->ID, 'cic_files', true );
			$photo = get_user_meta( $u->ID, 'cic_photo', true );
			if ( is_array( $photo ) && ! empty( $photo['file'] ) ) {
				$files['photo'] = $photo + [ 'name' => 'Profile photo' ];
			}
			foreach ( $files as $slot => $f ) {
				if ( empty( $f['file'] ) ) {
					continue;
				}
				$items[] = [
					'group_id'    => 'cic-files',
					'group_label' => 'Uploaded files',
					'item_id'     => 'cic-file-' . sanitize_key( $slot ),
					'data'        => cic_priv_pairs(
						[
							'File'     => ucfirst( (string) $slot ),
							'Name'     => $f['name'] ?? '',
							'Size'     => isset( $f['size'] ) ? size_format( (int) $f['size'] ) : '',
							'Uploaded' => cic_priv_date( $f['at'] ?? '' ),
							'Where'    => 'Kept privately; download it from your account page on the site.',
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u ) {
			if ( ! $u ) {
				return [ false, false, [] ];
			}
			$had = (bool) get_user_meta( $u->ID, 'cic_files', true ) || (bool) get_user_meta( $u->ID, 'cic_photo', true );
			if ( function_exists( 'cic_photo_remove' ) ) {
				cic_photo_remove( $u->ID );
			}
			if ( function_exists( 'cic_files_delete_all' ) ) {
				cic_files_delete_all( $u->ID );
			}
			return [ $had, false, [] ];
		},
	];

	$g['cic-signups'] = [
		'Event sign-ups',
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( ! $u || empty( $t['signups'] ) ) {
				return [];
			}
			$items = [];
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, event_title, event_when, event_loc, status, checked_in, created FROM {$t['signups']} WHERE user_id = %d ORDER BY event_ts", $u->ID ) ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$items[] = [
					'group_id'    => 'cic-signups',
					'group_label' => 'Event sign-ups',
					'item_id'     => 'cic-signup-' . $r->id,
					'data'        => cic_priv_pairs(
						[
							'Event'      => $r->event_title,
							'When'       => $r->event_when,
							'Where'      => $r->event_loc,
							'Status'     => $r->status,
							'Checked in' => $r->checked_in,
							'Signed up'  => $r->created,
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( ! $u || empty( $t['signups'] ) ) {
				return [ false, false, [] ];
			}
			$freed = $wpdb->get_results( $wpdb->prepare( "SELECT event_key, event_ts FROM {$t['signups']} WHERE user_id = %d AND status = 'confirmed' AND event_ts > %d", $u->ID, time() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$n     = $wpdb->delete( $t['signups'], [ 'user_id' => $u->ID ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( function_exists( 'cic_signup_promote_now' ) ) {
				foreach ( (array) $freed as $f ) {
					cic_signup_promote_now( $f->event_key, (int) $f->event_ts ); // the next person on the waitlist moves up, under the sign-up lock
				}
			}
			return [ (bool) $n, false, [] ];
		},
	];

	$g['cic-jobs'] = [
		'Saved and tracked jobs',
		function ( $email, $u ) {
			if ( ! $u ) {
				return [];
			}
			$data = cic_priv_pairs(
				[
					'Saved roles'          => array_filter( (array) get_user_meta( $u->ID, 'cic_saved', true ) ),
					'Tracked applications' => array_filter( (array) get_user_meta( $u->ID, 'cic_apps', true ) ),
				]
			);
			$data = array_values( array_filter( $data, fn( $p ) => '[]' !== $p['value'] && '{}' !== $p['value'] ) );
			return $data ? [
				[
					'group_id'    => 'cic-jobs',
					'group_label' => 'Saved and tracked jobs',
					'item_id'     => 'cic-jobs-' . $u->ID,
					'data'        => $data,
				],
			] : [];
		},
		function () {
			return [ false, false, [] ]; // user meta: removed with the account group
		},
	];

	$posts = [
		'cic-advising'  => [
			'Advising requests',
			'ci_adv_request',
			[
				'ci_name'   => 'Name',
				'ci_email'  => 'Email',
				'ci_type'   => 'Type',
				'ci_org'    => 'Organization',
				'ci_major'  => 'Major',
				'ci_year'   => 'Year',
				'ci_topic'  => 'Topic',
				'ci_format' => 'Format',
				'ci_notes'  => 'Notes',
				'ci_start'  => 'Time',
				'ci_status' => 'Status',
				'ci_reply'  => 'Reply',
			],
		],
		'cic-inquiries' => [
			'Inquiries',
			'ci_inquiry',
			[
				'ci_interest'   => 'Interest',
				'ci_email'      => 'Email',
				'ci_inq_status' => 'Status',
			],
		],
	];
	foreach ( $posts as $id => [ $label, $type, $fields ] ) {
		$g[ $id ] = [
			$label,
			function ( $email, $u ) use ( $id, $label, $type, $fields ) {
				$items = [];
				foreach ( cic_priv_posts( $type, $email, $u ? $u->ID : 0 ) as $p ) {
					$data = [ 'Sent' => get_the_date( 'Y-m-d H:i', $p ) ];
					foreach ( $fields as $k => $name ) {
						$v             = get_post_meta( $p->ID, $k, true );
						$data[ $name ] = 'ci_start' === $k ? cic_priv_date( $v ) : $v;
					}
					if ( 'ci_inquiry' === $type ) {
						$data['Message'] = $p->post_content;
					}
					$items[] = [
						'group_id'    => $id,
						'group_label' => $label,
						'item_id'     => $id . '-' . $p->ID,
						'data'        => cic_priv_pairs( $data ),
					];
				}
				return $items;
			},
			function ( $email, $u, $must = false ) use ( $type ) {
				$n    = 0;
				$busy = false;
				foreach ( cic_priv_posts( $type, $email, $u ? $u->ID : 0 ) as $p ) {
					// an advising request still to come is cancelled first, as the person's own cancellation is: the adviser and
					// the person are emailed (a confirmed one with a calendar cancellation) and the time is free again
					if ( 'ci_adv_request' === $type && (int) get_post_meta( $p->ID, 'ci_start', true ) > time() && in_array( get_post_meta( $p->ID, 'ci_status', true ), [ 'pending', 'confirmed' ], true ) ) {
						$res = cic_adv_set_status( $p->ID, 'cancelled' );
						if ( is_wp_error( $res ) && 'cic_busy' === $res->get_error_code() && ! $must ) {
							$busy = true; // left as it was: the eraser runs again
							continue;
						}
					}
					$n += wp_delete_post( $p->ID, true ) ? 1 : 0;
				}
				return $busy ? [ $n > 0, false, [ 'An advising request was being changed, so it is left for the next run.' ], false ] : [ $n > 0, false, [] ];
			},
		];
	}

	// Contacts staff keep: the person's own profile, in whatever status (the trash too), by the Contact's email or its connected account.
	// What staff keep about them (tags, values to review, matches, the invitation, touchpoints, notes and staff tasks) is the School's
	// record, as the Relationship is: not exported. An Erasure deletes the Contact's touchpoints, notes and tasks with it.
	$g['cic-contacts'] = [
		'Contacts',
		function ( $email, $u ) {
			$items = [];
			foreach ( cic_priv_posts( 'ci_contact', cic_contact_email_key( $email ), $u ? $u->ID : 0, 'cic_contact_user', 'cic_contact_email' ) as $p ) {
				$c       = cic_contact_get( $p->ID );
				$addr    = implode( ', ', array_filter( $c['address'], fn( $v ) => '' !== trim( $v ) ) );
				$items[] = [
					'group_id'    => 'cic-contacts',
					'group_label' => 'Contacts',
					'item_id'     => 'cic-contacts-' . $p->ID,
					'data'        => cic_priv_pairs(
						[
							'Name'               => $c['name'],
							'Email'              => $c['email'],
							'Phone'              => $c['phone'],
							'LinkedIn'           => $c['linkedin'],
							'Job title'          => $c['title'],
							'Organization'       => $c['org'] ? get_the_title( $c['org'] ) : '',
							'Past organizations' => implode( ', ', array_map( 'get_the_title', $c['past_orgs'] ) ),
							'Class year'         => $c['class_year'],
							'Degree'             => CIC_ACCT_MAJORS[ $c['degree'] ] ?? $c['degree'],
							'Address'            => $addr,
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u, $must = false ) {
			$n = 0;
			// logged as contact_erased, with no name (cic_contact_deleting reads the flag)
			$GLOBALS['cic_contact_erasing'] = true;
			foreach ( cic_priv_posts( 'ci_contact', cic_contact_email_key( $email ), $u ? $u->ID : 0, 'cic_contact_user', 'cic_contact_email' ) as $p ) {
				// its touchpoints, notes and tasks first, those also about an Organization too: their text is about the person
				$n += cic_tp_erase_for_contact( $p->ID );
				$n += cic_task_erase_for_contact( $p->ID );
				$n += wp_delete_post( $p->ID, true ) ? 1 : 0;
			}
			$GLOBALS['cic_contact_erasing'] = false;
			// the people the site knows: their held rows (To link) and done keys, by this email and the account's
			$n += cic_people_erase( $email );
			if ( $u && strtolower( (string) $u->user_email ) !== strtolower( (string) $email ) ) {
				$n += cic_people_erase( (string) $u->user_email );
			}
			return [ $n > 0, false, [] ];
		},
	];

	$g['cic-submissions'] = [
		'Job postings and studio proposals',
		function ( $email, $u ) {
			if ( ! $u ) {
				return [];
			}
			$items = [];
			foreach ( cic_priv_posts( [ 'ci_job_sub', 'ci_proposal' ], '', $u->ID, 'cic_by', '' ) as $p ) {
				$data = [
					'Kind'      => 'ci_job_sub' === $p->post_type ? 'Job posting' : 'Studio proposal',
					'Title'     => $p->post_title,
					'Submitted' => get_the_date( 'Y-m-d', $p ),
				];
				foreach ( get_post_meta( $p->ID ) as $k => $v ) {
					if ( 0 === strpos( $k, 'cic_' ) && 'cic_by' !== $k && isset( $v[0] ) && is_string( $v[0] ) && ! is_serialized( $v[0] ) ) {
						$data[ ucfirst( str_replace( '_', ' ', substr( $k, 4 ) ) ) ] = $v[0];
					}
				}
				$items[] = [
					'group_id'    => 'cic-submissions',
					'group_label' => 'Job postings and studio proposals',
					'item_id'     => 'cic-sub-' . $p->ID,
					'data'        => cic_priv_pairs( $data ),
				];
			}
			return $items;
		},
		function ( $email, $u ) {
			if ( ! $u ) {
				return [ false, false, [] ];
			}
			$posts = cic_priv_posts( [ 'ci_job_sub', 'ci_proposal' ], '', $u->ID, 'cic_by', '' );
			foreach ( $posts as $p ) {
				update_post_meta( $p->ID, 'cic_by', 0 ); // the posting is the organization's: it stays, no longer tied to this person
				delete_post_meta( $p->ID, 'cic_reply' );
			}
			return [ (bool) $posts, (bool) $posts, $posts ? [ 'Job postings and studio proposals they sent are kept for their organization, no longer linked to this person.' ] : [] ];
		},
	];

	$g['cic-invites'] = [
		'Invitations',
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( empty( $t['invites'] ) ) {
				return [];
			}
			$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, email, role, status, created, note, inviter_id FROM {$t['invites']} WHERE email = %s OR ( user_id > 0 AND user_id = %d ) OR ( inviter_id > 0 AND inviter_id = %d )", $email, $u ? $u->ID : 0, $u ? $u->ID : 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$items = [];
			foreach ( (array) $rows as $r ) {
				$items[] = [
					'group_id'    => 'cic-invites',
					'group_label' => 'Invitations',
					'item_id'     => 'cic-invite-' . $r->id,
					'data'        => cic_priv_pairs(
						[
							'Invited'     => $r->email,
							'As'          => $r->role,
							'Status'      => $r->status,
							'Sent'        => $r->created,
							'Note'        => $r->note,
							'Sent by you' => $u && (int) $r->inviter_id === (int) $u->ID ? 'Yes' : '',
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( empty( $t['invites'] ) ) {
				return [ false, false, [] ];
			}
			$n = $wpdb->query( $wpdb->prepare( "DELETE FROM {$t['invites']} WHERE email = %s OR ( user_id > 0 AND user_id = %d )", $email, $u ? $u->ID : 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $u ) {
				$n += (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t['invites']} SET inviter_id = 0, note = '' WHERE inviter_id = %d", $u->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			return [ $n > 0, false, [] ];
		},
	];

	$g['rev_answers'] = [
		'Portfolio review surveys',
		function ( $email, $u ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_rev_tables' ) || ( ! $email && ! $u ) ) {
				return [];
			}
			$rt    = cic_rev_tables();
			$items = [];
			$notes = cic_rev_builtin_id( 'notes' );
			foreach ( [ 'student', 'reviewer' ] as $side ) {
				$sids = cic_priv_rev_sessions( $email, $u, $side );
				foreach ( $sids as $sid ) {
					$s    = $wpdb->get_row( $wpdb->prepare( "SELECT s.slot_ts, e.title AS event_title FROM {$rt['sessions']} s LEFT JOIN {$rt['events']} e ON e.id = s.event_id WHERE s.id = %d", $sid ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$head = [
						'Review Event' => $s['event_title'] ?? '',
						'Time'         => $s ? wp_date( 'Y-m-d g:i a', (int) $s['slot_ts'], cic_ev_tz() ) : '',
					];
					// their own answers; and, for a student, the Review Notes the Reviewer wrote for them
					$mine = (array) $wpdb->get_results( $wpdb->prepare( "SELECT q_label, value FROM {$rt['answers']} WHERE session_id = %d AND who = %s ORDER BY id", $sid, $side ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					if ( $mine ) {
						$items[] = [
							'group_id'    => 'rev_answers',
							'group_label' => 'Portfolio review surveys',
							'item_id'     => 'rev-answers-' . $sid . '-' . $side,
							'data'        => array_merge( cic_priv_pairs( $head ), cic_priv_rev_answer_pairs( $mine ) ),
						];
					}
					if ( 'student' === $side ) {
						$for = (array) $wpdb->get_results( $wpdb->prepare( "SELECT value FROM {$rt['answers']} WHERE session_id = %d AND who = 'reviewer' AND q_id = %s ORDER BY id", $sid, $notes ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						if ( $for ) {
							$items[] = [
								'group_id'    => 'rev_answers',
								'group_label' => 'Portfolio review surveys',
								'item_id'     => 'rev-notes-' . $sid,
								'data'        => array_merge(
									cic_priv_pairs( $head ),
									cic_priv_rev_answer_pairs(
										[
											[
												'q_label' => 'Review Notes from your Reviewer',
												'value'   => $for[0]['value'],
											],
										]
									)
								),
							];
						}
					}
				}
			}
			return $items;
		},
		function ( $email, $u ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_rev_tables' ) || ( ! $email && ! $u ) ) {
				return [ false, false, [] ];
			}
			$n = 0;
			foreach ( [ 'student', 'reviewer' ] as $side ) { // each person's own side only: the other side's answers are theirs
				foreach ( cic_priv_rev_sessions( $email, $u, $side ) as $sid ) {
					$n += (int) $wpdb->delete(
						cic_rev_tables()['answers'],
						[
							'session_id' => $sid,
							'who'        => $side,
						]
					); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
			}
			return [ $n > 0, false, [] ];
		},
	];

	$g['rev_reviewers'] = [
		'Portfolio review sign-ups',
		function ( $email, $u ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_rev_tables' ) || ( ! $email && ! $u ) ) {
				return [];
			}
			$rt    = cic_rev_tables();
			$items = [];
			// by email, or by account; the private link's token is a secret and is never exported
			foreach ( cic_rev_signups_of( $u ? (int) $u->ID : 0, (string) $email ) as $r ) {
				$ev               = cic_rev_event( $r['event_id'] );
				$r['event_title'] = $ev ? $ev['title'] : '';
				$r['start_ts']    = $ev ? (int) $ev['start_ts'] : 0;
				$items[]          = [
					'group_id'    => 'rev_reviewers',
					'group_label' => 'Portfolio review sign-ups',
					'item_id'     => 'rev-reviewer-' . $r['id'],
					'data'        => cic_priv_pairs(
						[
							'Review Event'    => $r['event_title'] . ( $r['start_ts'] ? ' (' . wp_date( 'Y-m-d', (int) $r['start_ts'], cic_ev_tz() ) . ')' : '' ),
							'Name'            => $r['name'],
							'Email'           => $r['email'],
							'Organization'    => $r['org'],
							'Job title'       => $r['title'],
							'Bio'             => $r['bio'],
							'Expertise Areas' => implode( ', ', (array) json_decode( (string) $r['areas'], true ) ),
							'Reviewer Mode'   => $r['mode'],
							'Name listed'     => (bool) $r['public'],
							'Status'          => $r['status'],
							'Signed up'       => $r['created'],
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u, $must = false ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_rev_tables' ) || ( ! $email && ! $u ) ) {
				return [ false, false, [] ];
			}
			$rt   = cic_rev_tables();
			$uid  = $u ? $u->ID : 0;
			$n    = 0;
			$busy = false;
			// Each sign-up is withdrawn first, the way a Reviewer's own withdrawal is (a Session Change, under its Review
			// Event's lock): no one can book them meanwhile, every upcoming booked session is cancelled (the student is
			// emailed a link to book another time and a calendar cancellation, written now while the sign-up still exists),
			// and staff are told once. Past sessions are history: they stay booked and keep their reviewer_id. Then the
			// sign-up goes.
			foreach ( array_map( 'intval', array_column( cic_rev_signups_of( $uid, (string) $email ), 'id' ) ) as $rid ) {
				$ok = cic_rev_change(
					'reviewer_erased',
					[
						'reviewer' => $rid,
						'force'    => $must,
					]
				);
				if ( is_wp_error( $ok ) && 'cic_rev_none' !== $ok->get_error_code() ) {
					$busy = true; // left as it was: the eraser runs again
					continue;
				}
				$n += (int) $wpdb->delete( $rt['reviewers'], [ 'id' => $rid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			return $busy ? [ $n > 0, false, [ CIC_PRIV_REV_BUSY ], false ] : [ $n > 0, false, [] ];
		},
	];

	$g['rev_sessions'] = [
		'Portfolio review sessions',
		function ( $email, $u ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_rev_tables' ) || ! $u ) {
				return [];
			}
			$rt    = cic_rev_tables();
			$items = [];
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT s.*, e.title AS event_title, r.name AS reviewer_name FROM {$rt['sessions']} s LEFT JOIN {$rt['events']} e ON e.id = s.event_id LEFT JOIN {$rt['reviewers']} r ON r.id = s.reviewer_id WHERE s.student_id = %d ORDER BY s.id", $u->ID ), ARRAY_A ) as $s ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$items[] = [
					'group_id'    => 'rev_sessions',
					'group_label' => 'Portfolio review sessions',
					'item_id'     => 'rev-session-' . $s['id'],
					'data'        => cic_priv_pairs(
						[
							'Review Event'    => $s['event_title'],
							'Reviewer'        => $s['reviewer_name'],
							'Time'            => wp_date( 'Y-m-d g:i a', (int) $s['slot_ts'], cic_ev_tz() ),
							'Status'          => $s['status'],
							'Expertise Areas' => implode( ', ', (array) json_decode( (string) $s['areas'], true ) ),
							'Note'            => $s['note'],
							'Link'            => $s['url'],
							'Portfolio PDF'   => (bool) $s['pdf'],
							'Checked in'      => $s['checked_in'],
							'Booked'          => $s['created'],
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u, $must = false ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_rev_tables' ) || ! $u ) {
				return [ false, false, [] ];
			}
			$rt = cic_rev_tables();
			// Upcoming booked sessions are cancelled first, the way a student's own cancellation is, under each Review Event's
			// lock: the Reviewer is emailed with a calendar cancellation and anyone waiting for a time is told. The emails are
			// written now, while the student's account still exists (this runs before the user is deleted). Then every
			// session of theirs goes, but only once none is left booked: a busy event leaves everything for the next run.
			$busy = false;
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT event_id FROM {$rt['sessions']} WHERE student_id = %d AND status = 'booked' AND slot_ts > %d", $u->ID, time() ) ) as $event_id ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$ok   = cic_rev_change(
					'student_erased',
					[
						'event'   => (string) $event_id,
						'student' => $u->ID,
						'force'   => $must,
					]
				);
				$busy = $busy || ( is_wp_error( $ok ) && 'cic_rev_none' !== $ok->get_error_code() );
			}
			if ( $busy ) {
				return [ false, false, [ CIC_PRIV_REV_BUSY ], false ];
			}
			$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$rt['sessions']} WHERE student_id = %d", $u->ID ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( $ids as $sid ) {
				$wpdb->delete( $rt['answers'], [ 'session_id' => $sid ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			$n = (int) $wpdb->delete( $rt['sessions'], [ 'student_id' => $u->ID ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return [ $n > 0, false, [] ];
		},
	];

	$g['rev_waitlist'] = [
		'Portfolio review waitlists',
		function ( $email, $u ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_rev_tables' ) || ! $u ) {
				return [];
			}
			$rt    = cic_rev_tables();
			$items = [];
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT w.*, e.title AS event_title, e.start_ts FROM {$rt['waitlist']} w LEFT JOIN {$rt['events']} e ON e.id = w.event_id WHERE w.user_id = %d ORDER BY w.id", $u->ID ), ARRAY_A ) as $w ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$items[] = [
					'group_id'    => 'rev_waitlist',
					'group_label' => 'Portfolio review waitlists',
					'item_id'     => 'rev-wait-' . $w['id'],
					'data'        => cic_priv_pairs(
						[
							'Review Event' => $w['event_title'] . ( $w['start_ts'] ? ' (' . wp_date( 'Y-m-d', (int) $w['start_ts'], cic_ev_tz() ) . ')' : '' ),
							'Joined'       => $w['created'],
							'Last emailed' => $w['notified'],
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_rev_tables' ) || ! $u ) {
				return [ false, false, [] ];
			}
			$n = (int) $wpdb->delete( cic_rev_tables()['waitlist'], [ 'user_id' => $u->ID ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return [ $n > 0, false, [] ];
		},
	];

	$g['cic-expo'] = [
		'Illinois Design Expo',
		function ( $email, $u ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_expo_tables' ) || ( ! $email && ! $u ) ) {
				return [];
			}
			$et    = cic_expo_tables();
			$uid   = $u ? $u->ID : 0;
			$items = [];
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT r.id, r.name, r.email, g.org_id, e.title AS expo_title FROM {$et['reps']} r LEFT JOIN {$et['regs']} g ON g.id = r.reg_id LEFT JOIN {$et['expos']} e ON e.id = g.expo_id WHERE ( '' <> %s AND r.email = %s ) OR ( %d > 0 AND r.user_id = %d ) ORDER BY r.id", (string) $email, (string) $email, $uid, $uid ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$items[] = [
					'group_id'    => 'cic-expo',
					'group_label' => 'Illinois Design Expo',
					'item_id'     => 'cic-expo-rep-' . $r['id'],
					'data'        => cic_priv_pairs(
						[
							'Expo'         => $r['expo_title'],
							'Organization' => cic_expo_org_name( (int) $r['org_id'] ),
							'Name'         => $r['name'],
							'Email'        => $r['email'],
						]
					),
				];
			}
			if ( $uid ) {
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT g.id, g.org_id, g.status, g.created, g.package_id, e.title AS expo_title FROM {$et['regs']} g LEFT JOIN {$et['expos']} e ON e.id = g.expo_id WHERE g.created_by = %d ORDER BY g.id", $uid ), ARRAY_A ) as $g ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$pkg     = cic_expo_package_get( (int) $g['package_id'] );
					$items[] = [
						'group_id'    => 'cic-expo',
						'group_label' => 'Illinois Design Expo',
						'item_id'     => 'cic-expo-reg-' . $g['id'],
						'data'        => cic_priv_pairs(
							[
								'Expo'          => $g['expo_title'],
								'Organization'  => cic_expo_org_name( (int) $g['org_id'] ),
								'Package'       => $pkg['name'] ?? '',
								'Status'        => $g['status'],
								'Registered at' => wp_date( 'Y-m-d g:i a', (int) strtotime( $g['created'] . ' UTC' ), cic_ev_tz() ),
							]
						),
					];
				}
			}
			if ( $uid ) {
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT a.id, a.kind, a.status, a.created, e.title AS expo_title FROM {$et['attendees']} a LEFT JOIN {$et['expos']} e ON e.id = a.expo_id WHERE a.user_id = %d ORDER BY a.id", $uid ), ARRAY_A ) as $a ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$items[] = [
						'group_id'    => 'cic-expo',
						'group_label' => 'Illinois Design Expo',
						'item_id'     => 'cic-expo-attendee-' . $a['id'],
						'data'        => cic_priv_pairs(
							[
								'Expo'          => $a['expo_title'],
								'Expo Attendee' => ucfirst( (string) $a['kind'] ),
								'Signed up at'  => wp_date( 'Y-m-d g:i a', (int) strtotime( $a['created'] . ' UTC' ), cic_ev_tz() ),
								'Status'        => $a['status'],
							]
						),
					];
				}
			}
			$mails    = array_values( array_filter( array_unique( [ cic_expo_person_email( (string) $email ), $u ? cic_expo_person_email( (string) $u->user_email ) : '' ] ) ) );
			$emails_x = $mails;
			$mails    = $mails ? $mails : [ '' ];
			$in       = implode( ',', array_fill( 0, count( $mails ), '%s' ) );
			$when     = function ( $utc ) {
				return $utc ? wp_date( 'Y-m-d g:i a', (int) strtotime( $utc . ' UTC' ), cic_ev_tz() ) : '';
			};
			if ( $uid ) {
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.*, e.title AS expo_title FROM {$et['pitches']} p LEFT JOIN {$et['expos']} e ON e.id = p.expo_id WHERE p.user_id = %d ORDER BY p.id", $uid ), ARRAY_A ) as $p ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$cp      = json_decode( (string) $p['copresenters'], true );
					$items[] = [
						'group_id'    => 'cic-expo',
						'group_label' => 'Illinois Design Expo',
						'item_id'     => 'cic-expo-pitch-' . $p['id'],
						'data'        => cic_priv_pairs(
							[
								'Program Pitch' => $p['title'],
								'Expo'          => $p['expo_title'],
								'Format'        => cic_expo_format_label( (string) $p['format'] ),
								'Description'   => $p['descr'],
								'Audience'      => $p['audience'],
								'Length'        => (int) $p['length'] > 0 ? (int) $p['length'] . ' minutes' : '',
								'Needs'         => $p['needs'],
								'Co-presenters' => implode( ', ', array_map( fn( $c ) => trim( ( $c['name'] ?? '' ) . ' <' . ( $c['email'] ?? '' ) . '>' ), is_array( $cp ) ? array_filter( $cp, 'is_array' ) : [] ) ),
								'Status'        => cic_expo_pitch_status_label( (string) $p['status'] ),
								'Staff note'    => $p['note'],
								'Sent at'       => $when( $p['created'] ),
							]
						),
					];
				}
			}
			foreach ( cic_expo_copresenter_pitches( $emails_x ) as $hit ) {
				$p        = $hit['pitch'];
				$expo_row = cic_expo_get( (int) $p['expo_id'] );
				$items[]  = [
					'group_id'    => 'cic-expo',
					'group_label' => 'Illinois Design Expo',
					'item_id'     => 'cic-expo-copresenter-' . $p['id'],
					'data'        => cic_priv_pairs(
						[
							'Named as a co-presenter on a Program Pitch' => $p['title'],
							'Expo' => $expo_row['title'] ?? '',
						]
					),
				];
			}
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.id, p.role, p.status, i.title AS item_title, e.title AS expo_title FROM {$et['people']} p JOIN {$et['items']} i ON i.id = p.item_id LEFT JOIN {$et['expos']} e ON e.id = i.expo_id WHERE ( %d > 0 AND p.user_id = %d ) OR ( p.email <> '' AND p.email IN ( $in ) ) ORDER BY p.id", array_merge( [ $uid, $uid ], $mails ) ), ARRAY_A ) as $p ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
				$items[] = [
					'group_id'    => 'cic-expo',
					'group_label' => 'Illinois Design Expo',
					'item_id'     => 'cic-expo-role-' . $p['id'],
					'data'        => cic_priv_pairs(
						[
							'Program role' => $p['item_title'],
							'Expo'         => $p['expo_title'],
							'Role'         => 'presenter' === $p['role'] ? 'Presenter' : ( 'moderator' === $p['role'] ? 'Moderator' : 'Panelist' ),
							'Status'       => ucfirst( (string) $p['status'] ),
						]
					),
				];
			}
			if ( $uid ) {
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT c.id, c.item_id, c.status, i.title AS item_title, e.title AS expo_title FROM {$et['choices']} c JOIN {$et['items']} i ON i.id = c.item_id LEFT JOIN {$et['expos']} e ON e.id = c.expo_id WHERE c.user_id = %d ORDER BY c.id", $uid ), ARRAY_A ) as $c ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$status  = 'place' === $c['status'] ? 'Workshop Place' : 'Added';
					$status  = 'waitlist' === $c['status'] ? 'Waitlist #' . cic_expo_wait_position( cic_expo_waitlist( (int) $c['item_id'] ), (int) $c['id'] ) : $status;
					$items[] = [
						'group_id'    => 'cic-expo',
						'group_label' => 'Illinois Design Expo',
						'item_id'     => 'cic-expo-choice-' . $c['id'],
						'data'        => cic_priv_pairs(
							[
								'My Expo choice' => $c['item_title'],
								'Expo'           => $c['expo_title'],
								'Status'         => $status,
							]
						),
					];
				}
			}
			// Expo Survey answers, Return Invitations and the opt-out (R6, R11, R14); stored UTC times shown in the site's zone, as the opt-out's date
			$local  = fn( $v ) => $v ? wp_date( 'Y-m-d H:i', (int) strtotime( $v . ' UTC' ) ) : '';
			$smails = array_values( array_filter( array_unique( [ cic_expo_person_email( (string) $email ), $u ? cic_expo_person_email( (string) $u->user_email ) : '' ] ) ) );
			$sin    = implode( ',', array_fill( 0, max( 1, count( $smails ) ), '%s' ) );
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT s.*, e.title AS expo_title FROM {$et['surveys']} s LEFT JOIN {$et['expos']} e ON e.id = s.expo_id WHERE ( %d > 0 AND s.user_id = %d ) OR ( s.email <> '' AND s.email IN ( $sin ) ) ORDER BY s.id", array_merge( [ $uid, $uid ], $smails ?: [ '' ] ) ), ARRAY_A ) as $s ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
				$pairs = [
					'Expo Survey' => $s['expo_title'],
					'Groups'      => $s['grps'],
					'Sent'        => $local( $s['sent'] ),
					'Answered'    => $s['answered'] ? $local( $s['answered'] ) : 'Not yet',
				];
				$n     = 0;
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT q_id, q_label, value FROM {$et['answers']} WHERE survey_id = %d ORDER BY id", (int) $s['id'] ), ARRAY_A ) as $a ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$pairs[ 'Answer ' . ( ++$n ) . ': ' . ( 'item' === $a['q_id'] ? 'Rating of ' : '' ) . $a['q_label'] ] = $a['value'];
				}
				$items[] = [
					'group_id'    => 'cic-expo',
					'group_label' => 'Illinois Design Expo',
					'item_id'     => 'cic-expo-survey-' . $s['id'],
					'data'        => cic_priv_pairs( $pairs ),
				];
			}
			if ( $uid ) {
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT r.id, r.sent, e.title AS expo_title FROM {$et['returns']} r LEFT JOIN {$et['expos']} e ON e.id = r.expo_id WHERE r.user_id = %d ORDER BY r.id", $uid ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$items[] = [
						'group_id'    => 'cic-expo',
						'group_label' => 'Illinois Design Expo',
						'item_id'     => 'cic-expo-return-' . $r['id'],
						'data'        => cic_priv_pairs(
							[
								'Return Invitation' => $r['expo_title'],
								'Sent'              => $local( $r['sent'] ),
							]
						),
					];
				}
				$out = (int) get_user_meta( $uid, 'cic_expo_no_invites', true );
				if ( $out ) {
					$items[] = [
						'group_id'    => 'cic-expo',
						'group_label' => 'Illinois Design Expo',
						'item_id'     => 'cic-expo-optout',
						'data'        => cic_priv_pairs( [ 'Don’t invite me to future Expos' => 'yes, since ' . wp_date( 'Y-m-d', $out ) ] ),
					];
				}
			}
			return $items;
		},
		function ( $email, $u, $must = false ) use ( $wpdb ) {
			if ( ! function_exists( 'cic_expo_tables' ) || ( ! $email && ! $u ) ) {
				return [ false, false, [] ];
			}
			$et  = cic_expo_tables();
			$uid = $u ? $u->ID : 0;
			// The Expos holding this person's rows: each is changed under its own lock, one at a time. A busy Expo is left
			// exactly as it was, and the eraser runs again.
			$expos   = array_map(
				'intval',
				(array) $wpdb->get_col( $wpdb->prepare( "SELECT g.expo_id FROM {$et['regs']} g WHERE ( %d > 0 AND g.created_by = %d ) OR g.id IN ( SELECT r.reg_id FROM {$et['reps']} r WHERE ( '' <> %s AND r.email = %s ) OR ( %d > 0 AND r.user_id = %d ) ) UNION SELECT a.expo_id FROM {$et['attendees']} a WHERE %d > 0 AND a.user_id = %d", $uid, $uid, (string) $email, (string) $email, $uid, $uid, $uid, $uid ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);
			$n       = 0;
			$busy    = false;
			$emptied = [];
			foreach ( $expos as $expo_id ) {
				$work = function () use ( $wpdb, $et, $expo_id, $email, $uid, &$n, &$emptied ) {
						$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT r.id, r.reg_id FROM {$et['reps']} r JOIN {$et['regs']} g ON g.id = r.reg_id WHERE g.expo_id = %d AND ( ( '' <> %s AND r.email = %s ) OR ( %d > 0 AND r.user_id = %d ) )", $expo_id, (string) $email, (string) $email, $uid, $uid ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					foreach ( $rows as $r ) {
						$n += (int) $wpdb->delete( $et['reps'], [ 'id' => (int) $r['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					}
					if ( $uid ) {
						// Expo Attendee rows go; the person's Review Sessions at the Expo's Review Event are erased by rev_sessions
						$n += (int) $wpdb->delete(
							$et['attendees'],
							[
								'expo_id' => $expo_id,
								'user_id' => $uid,
							]
						); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						$n += (int) $wpdb->query( $wpdb->prepare( "UPDATE {$et['regs']} SET created_by = 0 WHERE expo_id = %d AND created_by = %d", $expo_id, $uid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					}
					foreach ( array_unique( array_map( 'intval', array_column( $rows, 'reg_id' ) ) ) as $rid ) {
						if ( ! cic_expo_reps( $rid ) ) {
							$emptied[] = $rid;
						}
					}
						return true;
				};
				$done = cic_expo_locked( $expo_id, $work );
				if ( is_wp_error( $done ) && $must ) {
					$done = $work(); // account deletion runs once: a busy Expo is waited for, then gone ahead with
				}
				$busy = $busy || is_wp_error( $done );
			}
			// Staff hear about any Table Registration left with no one to reach (the lock is released by now).
			foreach ( $emptied as $rid ) {
				$reg = cic_expo_reg_get( $rid );
				if ( $reg && in_array( $reg['status'], [ 'pending', 'confirmed', 'withdraw_req' ], true ) ) {
					cic_expo_alert( 'expo_alert_no_reps', $reg );
				}
			}
			// Program Pitches, rows on Program Items and choices (their Workshop Places go to the waitlists)
			if ( function_exists( 'cic_expo_erase_person' ) ) {
				[ $gone, $held ] = cic_expo_erase_person( (string) $email, $uid, (bool) $must );
				$n              += $gone ? 1 : 0;
				$busy            = $busy || $held;
			}
			// Expo Survey rows and answers, and Return Invitations; the opt-out stays (CIC_PRIV_KEEP_META)
			if ( function_exists( 'cic_expo_erase_after' ) ) {
				$held = false;
				$n   += cic_expo_erase_after( (string) $email, $uid, (bool) $must, $held );
				$busy = $busy || $held;
			}
			return $busy ? [ $n > 0, false, [ CIC_PRIV_EXPO_BUSY ], false ] : [ $n > 0, false, [] ];
		},
	];

	$g['cic-email'] = [
		'Emails from the site',
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( empty( $t['mailq'] ) || ! $email ) {
				return [];
			}
			$items = [];
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, subject, created, sent_at FROM {$t['mailq']} WHERE to_addr = %s ORDER BY id", $email ) ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$items[] = [
					'group_id'    => 'cic-email',
					'group_label' => 'Emails from the site',
					'item_id'     => 'cic-mail-' . $r->id,
					'data'        => cic_priv_pairs(
						[
							'Subject' => $r->subject,
							'Queued'  => $r->created,
							'Sent'    => $r->sent_at ?: 'Not yet',
						]
					),
				];
			}
			return $items;
		},
		function ( $email ) use ( $wpdb, $t ) {
			if ( empty( $t['mailq'] ) || ! $email ) {
				return [ false, false, [] ];
			}
			return [ (bool) $wpdb->delete( $t['mailq'], [ 'to_addr' => $email ] ), false, [] ]; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		},
	];

	$g['cic-log'] = [
		'Account activity',
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( ! $u || empty( $t['log'] ) ) {
				return [];
			}
			$items = [];
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, at, action, detail FROM {$t['log']} WHERE ( subject_id = %d AND " . cic_log_acct_sql() . ' ) OR actor_id = %d ORDER BY id', $u->ID, $u->ID ) ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( in_array( $r->action, CIC_LOG_REL_ACTIONS, true ) ) {
					continue; // Relationships and Contacts are staff-only: a change to one isn't exported, not even that it happened
				}
				$items[] = [
					'group_id'    => 'cic-log',
					'group_label' => 'Account activity',
					'item_id'     => 'cic-log-' . $r->id,
					'data'        => cic_priv_pairs(
						[
							'When'   => $r->at,
							'What'   => $r->action,
							'Detail' => $r->detail,
						]
					),
				];
			}
			return $items;
		},
		function ( $email, $u ) use ( $wpdb, $t ) {
			if ( empty( $t['log'] ) ) {
				return [ false, false, [] ];
			}
			$n = 0;
			if ( $u ) {
				$n += (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t['log']} SET detail = '' WHERE ( ( subject_id = %d AND " . cic_log_acct_sql() . " ) OR actor_id = %d ) AND detail <> ''", $u->ID, $u->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			if ( $email ) {
				$n += (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t['log']} SET detail = '' WHERE detail LIKE %s", '%' . $wpdb->esc_like( $email ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			return [ $n > 0, true, [ 'The account activity log keeps what happened and when for 90 days, without details.' ] ];
		},
	];
	return $g;
}

/** The person for an email address: [ email, WP_User|null ]. */
function cic_priv_person( $email ) {
	$email = sanitize_email( (string) $email );
	return [ $email, $email ? ( get_user_by( 'email', $email ) ?: null ) : null ];
}

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $ex ) {
		foreach ( cic_priv_groups() as $id => [ $label, $export ] ) {
			$ex[ $id ] = [
				'exporter_friendly_name' => 'Careers & Industry: ' . $label,
				'callback'               => function ( $email ) use ( $export ) {
					[ $email, $u ] = cic_priv_person( $email );
					return [
						'data' => $email ? $export( $email, $u ) : [],
						'done' => true,
					];
				},
			];
		}
		return $ex;
	}
);
add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $er ) {
		foreach ( cic_priv_groups() as $id => [ $label, , $erase ] ) {
			$er[ $id ] = [
				'eraser_friendly_name' => 'Careers & Industry: ' . $label,
				'callback'             => function ( $email ) use ( $erase ) {
					[ $email, $u ] = cic_priv_person( $email );
					if ( $u && user_can( $u, 'manage_options' ) ) {
						return [
							'items_removed'  => false,
							'items_retained' => true,
							'messages'       => [ 'Administrators’ data isn’t erased this way.' ],
							'done'           => true,
						];
					}
					[ $removed, $retained, $messages, $done ] = ( $email ? $erase( $email, $u ) : [] ) + [ false, false, [], true ];
					return [
						'items_removed'  => $removed,
						'items_retained' => $retained,
						'messages'       => $messages,
						'done'           => $done, // not done: WordPress runs this eraser again
					];
				},
			];
		}
		return $er;
	}
);

/* Deleting an account also removes the records that held its email: advising requests, inquiries, invitations and
	queued emails; job postings and proposals stay with their organization, unlinked. (Files, sign-ups and consent
	go in cic_acct_delete_user_data.) */
add_action(
	'delete_user',
	function ( $uid ) {
		$u = get_userdata( $uid );
		if ( ! $u ) {
			return;
		}
		// Records are matched by email only if this account proved it owns the address: an unconfirmed or declined
		// sign-up with someone else's address must not take that person's inquiries or advising requests with it.
		$status = (string) get_user_meta( $u->ID, 'cic_status', true );
		$owns   = function_exists( 'cic_email_verified' ) && cic_email_verified( $u ) && ! in_array( $status, [ 'unverified', 'declined' ], true );
		$groups = cic_priv_groups();
		$admin  = user_can( $u, 'manage_options' );
		foreach ( [ 'cic-advising', 'cic-inquiries', 'cic-invites', 'rev_answers', 'rev_reviewers', 'rev_sessions', 'rev_waitlist', 'cic-expo', 'cic-email', 'cic-submissions' ] as $id ) {
			// an Administrator's account takes no advising requests or inquiries with it: staff work on other people's in wp-admin
			if ( $admin && in_array( $id, [ 'cic-advising', 'cic-inquiries' ], true ) ) {
				continue;
			}
			$groups[ $id ][2]( $owns ? $u->user_email : '', $u, true ); // runs once: a busy Review Event is waited for, then gone ahead with
		}
	},
	5
);

/* The privacy policy guide (Settings › Privacy) gets a summary of what's kept and for how long. */
add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			'Careers & Industry Core',
			'<p><strong>Accounts.</strong> Students, faculty, partners and alumni who sign in have an account with their name, email address and the profile they fill in (major, graduation year, organization, a short bio and links). Resumes, portfolios and photos they upload are kept in a private folder that isn’t reachable from the web.</p>'
			. '<p><strong>Forms.</strong> Advising requests and inquiries keep what was entered (name, email address, topic and message) so staff can reply. Event sign-ups keep who signed up for which event. Portfolio review sign-ups keep a Reviewer’s name, email address, organization, short bio and the areas they cover. A student’s portfolio review sessions keep the time, the reviewer, the note and link the student chose to share, and whether they shared their portfolio PDF (the PDF itself opens only for the reviewer booked with them, for two weeks after the session).</p>'
			. '<p><strong>Contacts.</strong> Staff keep a Contact record for alumni and partners they work with: name, email address, phone, LinkedIn, job title, organization, class year, degree and address, with a few details only staff see. A person’s copy of their data holds their profile from that record, not those details. Erasing removes the whole record.</p>'
			. '<p><strong>Analytics.</strong> Once a PostHog project API key is set in Settings › Analytics, PostHog records how people use the site: pages visited, clicks, forms sent and recordings of what happens on the page, with what they type hidden. It keeps a cookie in the browser. A signed-in account is known to PostHog only by a random ID and its role. PostHog keeps events for 1 year and recordings for 30 days. Once analytics is on and the personal API key and Project ID are set, erasing someone or deleting their account also deletes what PostHog holds under their account’s Analytics ID; a copy of their data leaves PostHog out.</p>'
			. '<p><strong>How long.</strong> The account activity log and sent emails are deleted after 90 days, declined account requests after 90 days, and unverified sign-ups after 7 days. Advising requests and inquiries are removed on the schedule set in Settings.</p>'
			. '<p><strong>Your data.</strong> Anyone can ask for a copy of their data or for it to be erased (Tools › Export Personal Data covers everything above but PostHog, and Erase Personal Data covers all of it, including a Contact that staff keep about someone). People can delete their own account from their account page.</p>'
		);
	}
);

/* ---------- Settings › Personal data ---------- */
function cic_privacy_settings() {
	if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>Saved.</p></div>';
	}
	echo '<h2>Requests about personal data</h2><p style="max-width:720px">When someone asks for a copy of their data or for it to be erased, use WordPress’s <a href="' . esc_url( admin_url( 'export-personal-data.php' ) ) . '">Export Personal Data</a> and <a href="' . esc_url( admin_url( 'erase-personal-data.php' ) ) . '">Erase Personal Data</a> with their email address. They cover the account and profile, uploaded files, consent, event sign-ups, saved jobs, advising requests, inquiries, invitations, Contacts staff keep about the person, emails sent and the activity log. Erasing keeps the account itself; delete the user to remove it.</p><p style="max-width:720px">Erasing someone or deleting their account also deletes what PostHog holds under their Analytics ID, once analytics is on and the personal API key and Project ID are set (until then the deletion waits). Their activity log shows when it’s done. An Export holds nothing from PostHog.</p>';
	echo '<h2>When the plugin is deleted</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'cic_privacy_save' );
	echo '<input type="hidden" name="action" value="cic_privacy_save">';
	echo '<p><label><input type="checkbox" name="wipe" value="1"' . checked( (bool) get_option( 'cic_uninstall_wipe' ), true, false ) . '> Also delete all of its data</label></p>';
	echo '<p class="description" style="max-width:720px">Off: deleting the plugin from Plugins leaves its data in place, so reinstalling it brings everything back. On: deleting it also removes every account’s profile and files, sign-ups, advising requests, inquiries, job postings, the partner and alumni lists, Contacts and their Tags, the policy pages it created and its settings. This can’t be undone. WordPress user accounts and the site’s pages stay, and so does what PostHog already holds. While a deletion from PostHog is still waiting, deleting the plugin leaves its data in place, so the deletion isn’t lost.</p>';
	$waiting = cic_wipe_waiting_erasures();
	if ( $waiting ) {
		echo '<p class="description" style="max-width:720px"><strong>' . esc_html( 1 === $waiting ? '1 deletion from PostHog is still waiting.' : $waiting . ' deletions from PostHog are still waiting.' ) . '</strong> Until ' . ( 1 === $waiting ? 'it’s' : 'they’re' ) . ' done, deleting the plugin keeps its data.</p>';
	}
	submit_button( 'Save' );
	echo '</form>';
}
add_action(
	'admin_post_cic_privacy_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'cic_privacy_save' );
		update_option( 'cic_uninstall_wipe', empty( $_POST['wipe'] ) ? 0 : 1, false );
		wp_safe_redirect( add_query_arg( 'saved', 1, admin_url( 'admin.php?page=cic-settings&tab=data' ) ) );
		exit;
	}
);
