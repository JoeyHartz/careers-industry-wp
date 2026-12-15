<?php
/**
 * Relationships: the ci/v1/rel/… routes the Relationships page reads and writes, and the data they answer with.
 * Staff-only.
 *
 * Every route asks cic_rel_rest_can(), so only someone cic_rel_can() says yes to (an Administrator given Manage
 * relationships, with the module on) gets anything, and every answer, errors included, goes through cic_rel_private()
 * so nothing is cached. The edits run the same cleaners and writers as the edit screens: an Organization's Relationship
 * through cic_rel_clean_choice() and cic_rel_set(), its website and location through cic_org_clean_details(), and a
 * Contact through the Contact box's own pipeline, so a connected Contact's account fields stay the account's.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The permission callback of every ci/v1/rel/… route: 401 signed out, 403 without Manage relationships. */
function cic_rel_rest_can() {
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'rest_forbidden', 'Sign in first.', [ 'status' => 401 ] );
	}
	return cic_rel_can() ? true : new WP_Error( 'cic_rel_forbidden', 'You need Manage relationships for this.', [ 'status' => 403 ] );
}

/**
 * The permission callback of the two routes every Administrator reads (2026-12-14, admin redesign step 3): GET rel/index,
 * the Organizations list, and GET rel/org/{id}, an Organization's page. 401 signed out, 403 for anyone who isn't an
 * Administrator. What they answer depends on cic_rel_can(): without Manage relationships, nothing about relationships.
 */
function cic_rel_rest_read() {
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'rest_forbidden', 'Sign in first.', [ 'status' => 401 ] );
	}
	return current_user_can( 'manage_options' ) ? true : new WP_Error( 'cic_rel_forbidden', 'You need to be an Administrator for this.', [ 'status' => 403 ] );
}

/** How an Organization shows on the site: 'listed' (Listed), 'asked' (it asked to be listed) or '' (neither). */
function cic_rel_listed( int $oid ): string {
	if ( (int) get_post_meta( $oid, 'cic_org_listed', true ) ) {
		return 'listed';
	}
	return get_post_meta( $oid, 'cic_org_list_req', true ) ? 'asked' : '';
}

/** An answer of these routes, or an error as its response: never cached. */
function cic_rel_private( $data, int $status = 200 ): WP_REST_Response {
	$resp = is_wp_error( $data ) ? rest_convert_error_to_response( $data ) : new WP_REST_Response( $data, $status );
	$resp->header( 'Cache-Control', 'no-store, private' );
	return $resp;
}

/** The 404 for a record that isn't there (or is in the Trash). */
function cic_rel_missing(): WP_Error {
	return new WP_Error( 'cic_rel_missing', 'That record isn’t there any more.', [ 'status' => 404 ] );
}

/** One lowercase string to search: the non-empty parts joined with one space, runs of whitespace made one space. Pure. */
function cic_rel_find( array $parts ): string {
	$parts = array_filter( array_map( fn( $p ) => trim( (string) $p ), $parts ), fn( $p ) => '' !== $p );
	return trim( (string) preg_replace( '/\s+/u', ' ', mb_strtolower( implode( ' ', $parts ) ) ) );
}

/** Whether a post is a record of $type the page shows: not in the Trash and not an auto-draft. */
function cic_rel_is( int $id, string $type ): bool {
	return $id > 0 && get_post_type( $id ) === $type && ! in_array( get_post_status( $id ), [ 'trash', 'auto-draft' ], true );
}

/** The post statuses of the Contacts the page shows: every one but the Trash and auto-drafts. */
function cic_rel_contact_stati(): array {
	return array_values( array_diff( array_keys( get_post_stati() ), [ 'trash', 'auto-draft' ] ) );
}

/** A site-time Y-m-d for a Unix time, or '' for none. */
function cic_rel_day( int $ts ): string {
	return $ts > 0 ? (string) wp_date( 'Y-m-d', $ts ) : '';
}

/**
 * The lists the page loads once: every Organization cic_orgs_all() returns (Prospects included) and every Contact not
 * in the Trash, each with a lowercase find string, and the Contacts' tags and class years. Members come from one
 * get_users(), the last touchpoints from one query, and each one's open tasks from one more. Every Organization has its
 * Members, jobs and proposals counted (two queries for the whole list), how it shows on the site (cic_rel_listed()) and
 * whether it is In the Strip. With $full false (an Administrator without Manage relationships) the answer has nothing
 * about relationships: no Relationship, level, last touchpoint, Contacts or tasks, no Contacts list, tags or class years,
 * and full is false, so the page draws the plain list.
 */
function cic_rel_index_data( bool $full = true ): array {
	$jobs  = cic_count_by_org( 'ci_job_sub' );
	$props = cic_count_by_org( 'ci_proposal' );
	$last  = $full ? cic_tp_last_dates() : [];
	$open  = $full ? cic_task_open_counts() : [];
	$users = get_users(
		[
			'meta_key' => 'cic_org', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		]
	);
	$mem   = [];
	foreach ( $users as $u ) {
		$oid = (int) get_user_meta( $u->ID, 'cic_org', true );
		if ( $oid ) {
			$mem[ $oid ][] = [ wp_specialchars_decode( (string) $u->display_name, ENT_QUOTES ), $u->user_email, (string) get_user_meta( $u->ID, 'cic_title', true ) ];
		}
	}
	$posts    = ! $full ? [] : get_posts(
		[
			'post_type'   => 'ci_contact',
			'post_status' => cic_rel_contact_stati(),
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
		]
	);
	$contacts = [];
	$by_org   = [];
	$tags     = [];
	$years    = [];
	foreach ( $posts as $p ) {
		$m           = fn( $k ) => (string) get_post_meta( $p->ID, 'cic_contact_' . $k, true );
		$org         = (int) $m( 'org' );
		$terms       = get_the_terms( $p, 'ci_contact_tag' );
		$names       = is_array( $terms ) ? array_values( array_map( fn( $t ) => wp_specialchars_decode( (string) $t->name, ENT_QUOTES ), $terms ) ) : [];
		$oname       = cic_tp_name( $org, 'ci_org' );
		$row         = [
			'id'        => (int) $p->ID,
			'name'      => (string) $p->post_title,
			'email'     => $m( 'email' ),
			'title'     => $m( 'title' ),
			'org'       => $org,
			'orgName'   => $oname,
			'classYear' => $m( 'class_year' ),
			'degree'    => $m( 'degree' ),
			'tags'      => $names,
			'connected' => (int) $m( 'user' ) > 0,
			'confirm'   => ! (int) $m( 'user' ) && array_filter( (array) get_post_meta( $p->ID, 'cic_contact_maybe', true ) ) ? true : false, // an account to confirm
			'last'      => $last['contact'][ (int) $p->ID ] ?? '',
			'tasks'     => $open['contact'][ (int) $p->ID ] ?? 0,
		];
		$row['find'] = cic_rel_find( array_merge( [ $row['name'], $row['email'], $row['title'], $oname, $row['classYear'] ], $names ) );
		$contacts[]  = $row;
		if ( $org ) {
			$by_org[ $org ][] = [ $row['name'], $row['email'], $row['title'] ];
		}
		$tags = array_merge( $tags, $names );
		if ( '' !== $row['classYear'] ) {
			$years[] = $row['classYear'];
		}
	}
	$orgs = [];
	foreach ( cic_orgs_all() as $o ) {
		$oid    = (int) $o['id'];
		$site   = (string) get_post_meta( $oid, 'cic_org_site', true );
		$loc    = (string) get_post_meta( $oid, 'cic_org_loc', true );
		$people = array_merge( $by_org[ $oid ] ?? [], $mem[ $oid ] ?? [] );
		$row    = [
			'id'      => $oid,
			'name'    => (string) $o['name'],
			'type'    => 'community' === $o['type'] ? 'community' : 'employer',
			'loc'     => $loc,
			'site'    => $site,
			'domains' => array_values( array_map( 'strval', $o['domains'] ) ),
			'members' => count( $mem[ $oid ] ?? [] ),
			'jobs'    => $jobs[ $oid ] ?? 0,
			'props'   => $props[ $oid ] ?? 0,
			'listed'  => cic_rel_listed( $oid ),
			'strip'   => (bool) get_post_meta( $oid, 'cic_org_strip', true ),
			'find'    => cic_rel_find( array_merge( [ $o['name'] ], $o['domains'], [ $site, $loc ], ...$people ) ),
		];
		if ( $full ) {
			$row += [
				'rel'      => cic_org_relationship( $oid ),
				'level'    => (string) get_post_meta( $oid, 'cic_org_level', true ),
				'last'     => $last['org'][ $oid ] ?? '',
				'contacts' => count( $by_org[ $oid ] ?? [] ),
				'tasks'    => $open['org'][ $oid ] ?? 0,
			];
		}
		$orgs[] = $row;
	}
	$tags = array_values( array_unique( $tags ) );
	natcasesort( $tags );
	$years = array_values( array_unique( $years ) );
	rsort( $years, SORT_NUMERIC );
	return [
		'orgs'     => $orgs,
		'contacts' => $contacts,
		'tags'     => array_values( $tags ),
		'years'    => $years,
		'toLink'   => $full ? cic_people_held_count() : 0,
		'full'     => $full,
	];
}

/**
 * The Organization panel, its page in the admin: its details, how it shows on the site (listed, strip), Members (each
 * with its account page's address), its jobs and proposals (counted, with the address of Partners › Proposals filtered to
 * it), its Expo Table Registrations (cic_rel_org_events()); and with $full (Manage relationships), its Relationship,
 * Contacts, touchpoints, notes, tasks (open, then done in the last 30 days), saved jobs (cic_sj_for_org()) and knowledge
 * pages (cic_kp_for(), short rows). [] when it isn't an Organization or is in the Trash.
 */
function cic_rel_org_panel( int $oid, bool $full = true ): array {
	if ( ! cic_rel_is( $oid, 'ci_org' ) ) {
		return [];
	}
	$o       = cic_org_get( $oid );
	$members = array_map(
		fn( $u ) => [
			'id'     => (int) $u->ID,
			'name'   => wp_specialchars_decode( (string) $u->display_name, ENT_QUOTES ),
			'email'  => (string) $u->user_email,
			'title'  => (string) get_user_meta( $u->ID, 'cic_title', true ),
			'status' => (string) cic_user_status( $u ),
			'url'    => cic_acct_url( [ 'user' => (int) $u->ID ] ),
		],
		cic_org_members( $oid )
	);
	$jobs    = cic_count_by_org( 'ci_job_sub' );
	$props   = cic_count_by_org( 'ci_proposal' );
	$panel   = [
		'kind'    => 'org',
		'id'      => $oid,
		'name'    => (string) $o['name'],
		'type'    => 'community' === $o['type'] ? 'community' : 'employer',
		'loc'     => (string) get_post_meta( $oid, 'cic_org_loc', true ),
		'site'    => (string) get_post_meta( $oid, 'cic_org_site', true ),
		'domains' => array_values( array_map( 'strval', $o['domains'] ) ),
		'listed'  => cic_rel_listed( $oid ),
		'strip'   => (bool) get_post_meta( $oid, 'cic_org_strip', true ),
		'edit'    => admin_url( 'post.php?post=' . $oid . '&action=edit' ),
		'members' => $members,
		'subs'    => [
			'jobs'  => $jobs[ $oid ] ?? 0,
			'props' => $props[ $oid ] ?? 0,
			'url'   => cic_admin_url( 'cic-orgs', 'subs', [ 'org' => $oid ] ),
		],
		'events'  => cic_rel_org_events( $oid ),
		'full'    => $full,
	];
	if ( ! $full ) {
		return $panel;
	}
	$contacts = [];
	foreach ( get_posts(
		[
			'post_type'   => 'ci_contact',
			'post_status' => cic_rel_contact_stati(),
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
			'fields'      => 'ids',
			'meta_key'    => 'cic_contact_org', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $oid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		]
	) as $cid ) {
		$c          = cic_contact_get( (int) $cid );
		$contacts[] = [
			'id'        => (int) $cid,
			'name'      => $c['name'],
			'title'     => $c['title'],
			'email'     => $c['email'],
			'phone'     => $c['phone'],
			'classYear' => $c['class_year'],
			'locked'    => cic_contact_locked( (int) $cid ),
		];
	}
	$tps   = cic_tp_list( 'org', $oid );
	$tasks = cic_task_list( [ 'org' => $oid ] );
	return $panel + [
		'rel'         => cic_org_relationship( $oid ),
		'level'       => (string) get_post_meta( $oid, 'cic_org_level', true ),
		'contacts'    => $contacts,
		'touchpoints' => $tps,
		'notes'       => cic_note_list( 'org', $oid ),
		'tasks'       => array_merge( $tasks['open'], $tasks['done'] ),
		'last'        => $tps ? $tps[0]['date'] : '',
		'saved'       => cic_sj_for_org( $oid ),
		'knowledge'   => cic_kp_for( 'org', $oid ),
	];
}

/**
 * An Organization's Events: its Table Registrations at the Illinois Design Expo, newest Expo first, each as { title (the
 * Expo's), date (its Y-m-d), status (cic_expo_reg_status_label()), url (the Expo's screen) }. One query for the registrations; [] without the Expo tables.
 */
function cic_rel_org_events( int $oid ): array {
	global $wpdb;
	if ( ! function_exists( 'cic_expo_tables' ) ) {
		return [];
	}
	$t    = cic_expo_tables()['regs'];
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT expo_id, status FROM $t WHERE org_id = %d ORDER BY expo_id DESC", $oid ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$out  = [];
	foreach ( $rows as $r ) {
		$e = cic_expo_get( (int) $r['expo_id'] );
		if ( ! $e ) {
			continue;
		}
		$out[] = [
			'title'  => (string) ( $e['title'] ?? 'Illinois Design Expo' ),
			'date'   => ! empty( $e['start_ts'] ) ? wp_date( 'Y-m-d', (int) $e['start_ts'], cic_ev_tz() ) : '',
			'status' => cic_expo_reg_status_label( (string) $r['status'] ),
			'url'    => cic_expo_admin_url( (int) $r['expo_id'] ),
		];
	}
	return $out;
}

/** The Contact panel: its fields, what its account locks, the values kept at connecting, touchpoints, notes and tasks (open, then done in the last 30 days); [] when it isn't a Contact or is in the Trash. */
function cic_rel_contact_panel( int $cid ): array {
	if ( ! cic_rel_is( $cid, 'ci_contact' ) ) {
		return [];
	}
	$c       = cic_contact_get( $cid );
	$u       = $c['user'] ? get_userdata( $c['user'] ) : false;
	$account = null;
	if ( $u ) {
		$account = [
			'name'  => wp_specialchars_decode( (string) $u->display_name, ENT_QUOTES ),
			'email' => (string) $u->user_email,
			'how'   => (string) ( $c['connected']['how'] ?? '' ),
			'at'    => cic_rel_day( (int) ( $c['connected']['at'] ?? 0 ) ),
		];
	}
	$kept = [];
	foreach ( $c['kept'] as $k ) {
		foreach ( (array) ( $k['values'] ?? [] ) as $field => $v ) {
			$kept[] = [
				'at'      => cic_rel_day( (int) ( $k['at'] ?? 0 ) ),
				'field'   => CIC_CONTACT_FIELD_LABELS[ $field ] ?? (string) $field,
				'staff'   => (string) ( $v['staff'] ?? '' ),
				'account' => (string) ( $v['account'] ?? '' ),
			];
		}
	}
	$tps   = cic_tp_list( 'contact', $cid );
	$tasks = cic_task_list( [ 'contact' => $cid ] );
	return [
		'kind'        => 'contact',
		'id'          => $cid,
		'name'        => $c['name'],
		'email'       => $c['email'],
		'phone'       => $c['phone'],
		'linkedin'    => $c['linkedin'],
		'title'       => $c['title'],
		'org'         => $c['org'],
		'orgName'     => cic_tp_name( $c['org'], 'ci_org' ),
		'pastOrgs'    => array_map(
			fn( $id ) => [
				'id'   => (int) $id,
				'name' => cic_tp_name( (int) $id, 'ci_org' ),
			],
			$c['past_orgs']
		),
		'classYear'   => $c['class_year'],
		'degree'      => $c['degree'],
		'address'     => $c['address'],
		'tags'        => array_map( fn( $t ) => wp_specialchars_decode( $t, ENT_QUOTES ), $c['tags'] ), // stored with & as &amp;
		'locked'      => cic_contact_locked( $cid ),
		'account'     => $account,
		'kept'        => $kept,
		'edit'        => admin_url( 'post.php?post=' . $cid . '&action=edit' ),
		'touchpoints' => $tps,
		'notes'       => cic_note_list( 'contact', $cid ),
		'tasks'       => array_merge( $tasks['open'], $tasks['done'] ),
		'last'        => $tps ? $tps[0]['date'] : '',
	];
}

/**
 * An Organization edited from its panel. Each of name, relationship, site, loc and domains is saved only when its key
 * is in $in, and nothing is saved when any is refused. Partnership level, Listed, In the Strip and type are left alone:
 * they stay on the edit screen.
 *
 * @return true|WP_Error cic_rel_missing (404), or cic_bad() with the refusals keyed by body name.
 */
function cic_rel_org_save( int $oid, array $in ) {
	if ( ! cic_rel_is( $oid, 'ci_org' ) ) {
		return cic_rel_missing();
	}
	$errors = [];
	$name   = null;
	if ( array_key_exists( 'name', $in ) ) {
		$name = sanitize_text_field( (string) $in['name'] );
		if ( '' === $name ) {
			$errors['name'] = 'Name: add a name.';
		}
	}
	$rel = '';
	if ( array_key_exists( 'relationship', $in ) ) {
		$choice  = sanitize_key( (string) $in['relationship'] );
		$level   = cic_org_details( $oid )['level']; // read only, to judge the choice as the box does
		$members = count( cic_org_members( $oid ) );
		$rel     = cic_rel_clean_choice( $choice, $level, $members );
		if ( $rel !== $choice ) {
			if ( '' !== $level ) {
				$errors['relationship'] = 'Partner, because it has a Partnership level.';
			} elseif ( 'prospect' === $choice && $members > 0 ) {
				$errors['relationship'] = 'It has Members, so it can’t be a Prospect.';
			} else {
				$errors['relationship'] = 'Relationship: choose Prospect, Engaged or Dormant.';
			}
		}
	}
	$details = [];
	$part    = array_intersect_key( $in, array_flip( [ 'site', 'loc' ] ) );
	if ( $part ) {
		[ $details, $bad ] = cic_org_clean_details( array_map( 'strval', $part ), (string) cic_org_get( $oid )['type'], [], [] );
		$errors           += $bad;
	}
	if ( $errors ) {
		return cic_bad( 'Not saved. Check the fields marked below.', $errors );
	}
	$bust = false;
	if ( null !== $name && cic_ptitle( $oid ) !== $name ) {
		wp_update_post(
			wp_slash(
				[
					'ID'         => $oid,
					'post_title' => $name,
				]
			)
		);
		$bust = true;
	}
	if ( '' !== $rel ) {
		cic_rel_set( $oid, $rel );
	}
	if ( $details ) {
		cic_org_save_details( $oid, $details );
	}
	if ( array_key_exists( 'domains', $in ) ) {
		update_post_meta( $oid, 'cic_domains', cic_clean_domains( preg_split( '/[\s,]+/', (string) $in['domains'], -1, PREG_SPLIT_NO_EMPTY ) ) );
		$bust = true;
	}
	if ( $bust ) {
		cic_bust_site_data();
	}
	return true;
}

/** The body name a Contact refusal belongs under, from the field label it starts with. */
function cic_rel_contact_field( string $msg ): string {
	foreach ( [
		'Email:'        => 'email',
		'LinkedIn:'     => 'linkedin',
		'Class year:'   => 'class_year',
		'Organization:' => 'org',
	] as $label => $key ) {
		if ( 0 === strpos( $msg, $label ) ) {
			return $key;
		}
	}
	return 'name';
}

/**
 * A Contact edited from a panel, or made ($create) from one. Runs the Contact box's order: the fields its account
 * locks, cic_contact_clean(), cic_contact_validate(), every refusal refuses everything, then cic_contact_save_fields(),
 * the tags and cic_contact_saved (so a new or changed email is matched). The name is the title and is ignored while
 * it is locked; a new Contact needs one, and is published.
 *
 * @return int|WP_Error The Contact's ID, cic_rel_missing (404), or cic_bad() with the refusals keyed by body name.
 */
function cic_rel_contact_save( int $cid, array $in, bool $create ) {
	if ( $create ) {
		$cid = 0;
	} elseif ( ! cic_rel_is( $cid, 'ci_contact' ) ) {
		return cic_rel_missing();
	}
	$locked              = cic_contact_locked( $cid );
	$keys                = [ 'email', 'phone', 'linkedin', 'title', 'org', 'class_year', 'degree', 'street', 'city', 'region', 'postcode', 'country' ];
	[ $fields, $errors ] = cic_contact_clean( array_map( 'strval', array_intersect_key( $in, array_flip( $keys ) ) ), $locked, (int) wp_date( 'Y' ) );
	$errors              = array_merge( $errors, cic_contact_validate( $cid, $fields ) );
	$refused             = [];
	foreach ( $errors as $msg ) {
		$key             = cic_rel_contact_field( $msg );
		$refused[ $key ] = trim( ( $refused[ $key ] ?? '' ) . ' ' . $msg );
	}
	$name = null;
	if ( ( $create || array_key_exists( 'name', $in ) ) && ! in_array( 'name', $locked, true ) ) {
		$name = sanitize_text_field( (string) ( $in['name'] ?? '' ) );
		if ( '' === $name ) {
			$refused['name'] = 'Name: add a name.';
		}
	}
	if ( $refused ) {
		return cic_bad( 'Not saved. Check the fields marked below.', $refused );
	}
	if ( $create ) {
		$cid = wp_insert_post(
			wp_slash(
				[
					'post_type'   => 'ci_contact',
					'post_status' => 'publish',
					'post_title'  => $name,
				]
			),
			true
		);
		if ( is_wp_error( $cid ) ) {
			return $cid;
		}
	} elseif ( null !== $name && cic_ptitle( $cid ) !== $name ) {
		wp_update_post(
			wp_slash(
				[
					'ID'         => $cid,
					'post_title' => $name,
				]
			)
		);
	}
	cic_contact_save_fields( $cid, $fields );
	if ( array_key_exists( 'tags', $in ) ) {
		$tags = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', explode( ',', (string) $in['tags'] ) ), fn( $t ) => '' !== $t ) ) );
		wp_set_object_terms( $cid, $tags, 'ci_contact_tag' );
	}
	do_action( 'cic_contact_saved', $cid );
	return (int) $cid;
}

/**
 * The panel a touchpoint or note was added from: its $from record ('org' or 'contact') as $about holds it, or the other
 * when it isn't about one. The body's from_id is the same ID (the panel's own), so it is taken from $about, never trusted.
 */
function cic_rel_from_panel( string $from, array $about ): array {
	$on = 'contact' === $from ? 'contact' : 'org';
	$id = (int) $about[ $on ];
	if ( ! $id ) {
		$on = 'org' === $on ? 'contact' : 'org';
		$id = (int) $about[ $on ];
	}
	return 'org' === $on ? cic_rel_org_panel( $id ) : cic_rel_contact_panel( $id );
}

/** The body values of $keys the request has, as sent (the route args have checked their types). */
function cic_rel_body( WP_REST_Request $r, array $keys ): array {
	return array_intersect_key( $r->get_params(), array_flip( $keys ) );
}

/** GET /rel/index. */
function cic_rel_rest_index() {
	return cic_rel_private( cic_rel_index_data( cic_rel_can() ) );
}

/** GET /rel/org/{id}: the whole panel with Manage relationships, the plain one without. */
function cic_rel_rest_org( WP_REST_Request $r ) {
	$panel = cic_rel_org_panel( (int) $r['id'], cic_rel_can() );
	return cic_rel_private( $panel ? $panel : cic_rel_missing() );
}

/** POST /rel/org/{id}: the edit, then the panel. */
function cic_rel_rest_org_save( WP_REST_Request $r ) {
	$done = cic_rel_org_save( (int) $r['id'], cic_rel_body( $r, [ 'name', 'relationship', 'site', 'loc', 'domains' ] ) );
	return cic_rel_private( is_wp_error( $done ) ? $done : cic_rel_org_panel( (int) $r['id'] ) );
}

/** GET /rel/contact/{id}. */
function cic_rel_rest_contact( WP_REST_Request $r ) {
	$panel = cic_rel_contact_panel( (int) $r['id'] );
	return cic_rel_private( $panel ? $panel : cic_rel_missing() );
}

/** The body names of a Contact edit. */
const CIC_REL_CONTACT_KEYS = [ 'name', 'email', 'phone', 'linkedin', 'title', 'org', 'class_year', 'degree', 'street', 'city', 'region', 'postcode', 'country', 'tags' ];

/** POST /rel/contact/{id}: the edit, then the panel. */
function cic_rel_rest_contact_save( WP_REST_Request $r ) {
	$done = cic_rel_contact_save( (int) $r['id'], cic_rel_body( $r, CIC_REL_CONTACT_KEYS ), false );
	return cic_rel_private( is_wp_error( $done ) ? $done : cic_rel_contact_panel( (int) $done ) );
}

/** POST /rel/contacts: a new Contact; { id, panel }, 201. */
function cic_rel_rest_contact_add( WP_REST_Request $r ) {
	$id = cic_rel_contact_save( 0, cic_rel_body( $r, CIC_REL_CONTACT_KEYS ), true );
	if ( is_wp_error( $id ) ) {
		return cic_rel_private( $id );
	}
	return cic_rel_private(
		[
			'id'    => $id,
			'panel' => cic_rel_contact_panel( $id ),
		],
		201
	);
}

/**
 * Who a new touchpoint or note is about, from the body's org and contact. An ID that was sent but isn't a live record
 * (gone, the wrong type, in the Trash) is cic_rel_missing (404); a body that names neither is cic_bad() with the message
 * under fields.org, after $errors. With $fill, an Organization filled from the Contact's own and gone is left off, as
 * cic_tp_about() does.
 *
 * @return array|WP_Error { org, contact }.
 */
function cic_rel_about( WP_REST_Request $r, bool $fill, array $errors ) {
	$org     = (int) $r['org'];
	$contact = (int) $r['contact'];
	if ( ( $org && ! cic_rel_is( $org, 'ci_org' ) ) || ( $contact && ! cic_rel_is( $contact, 'ci_contact' ) ) ) {
		return cic_rel_missing();
	}
	$about = cic_tp_about( $org, $contact, $fill );
	if ( is_wp_error( $about ) ) {
		$msg = $about->get_error_message();
		return cic_bad( $msg, [ 'org' => $msg ] + $errors );
	}
	return $about;
}

/**
 * POST /rel/touchpoints: logs one as the signed-in staff member; the panel it was logged from, 201. With task_title or
 * task_due it also adds a follow-up task for the signed-in person, about the touchpoint's own records, titled "Follow up
 * with {name}" (the Contact's, else the Organization's) when task_title is empty. The task is checked first, so a refused
 * follow-up (fields task_title, task_due) refuses both and nothing is added.
 */
function cic_rel_rest_tp_add( WP_REST_Request $r ) {
	[ $fields, $errors ] = cic_tp_clean( cic_rel_body( $r, [ 'date', 'kind', 'summary' ] ), wp_date( 'Y-m-d' ) );
	$about               = cic_rel_about( $r, true, $errors );
	if ( is_wp_error( $about ) ) {
		return cic_rel_private( $about );
	}
	$task  = null;
	$title = trim( (string) $r['task_title'] );
	$due   = trim( (string) $r['task_due'] );
	if ( '' !== $title || '' !== $due ) {
		$name              = $about['contact'] ? cic_tp_name( (int) $about['contact'], 'ci_contact' ) : cic_tp_name( (int) $about['org'], 'ci_org' );
		$task              = [
			'title' => '' !== $title ? $title : 'Follow up with ' . $name,
			'due'   => $due,
		];
		[ , $task_errors ] = cic_task_clean( $task, true );
		foreach ( [ 'title', 'due' ] as $k ) {
			if ( isset( $task_errors[ $k ] ) ) {
				$errors[ 'task_' . $k ] = $task_errors[ $k ];
			}
		}
	}
	if ( $errors ) {
		return cic_rel_private( cic_bad( 'Not saved. Check the fields marked below.', $errors ) );
	}
	$id = cic_tp_add( $fields, $about, get_current_user_id() );
	if ( is_wp_error( $id ) ) {
		return cic_rel_private( $id );
	}
	if ( $task ) {
		// If this fails after the touchpoint is written, only the follow-up is lost: cic_task_clean() already checked it.
		$made = cic_task_add(
			$task,
			[
				'org'     => (int) $about['org'],
				'contact' => (int) $about['contact'],
			],
			get_current_user_id()
		);
		if ( is_wp_error( $made ) ) {
			return cic_rel_private( $made );
		}
	}
	return cic_rel_private( cic_rel_from_panel( (string) $r['from'], $about ), 201 );
}

/**
 * A delete's answer: [ 'deleted' => true ]; the 404 for anything that isn't there; the 500 "That couldn’t be deleted…"
 * when WordPress didn't delete it.
 *
 * @param true|WP_Error $done What cic_tp_delete() or cic_note_delete() returned.
 * @return array|WP_Error
 */
function cic_rel_deleted( $done ) {
	if ( is_wp_error( $done ) ) {
		return 'cic_rel_missing' === $done->get_error_code() ? cic_rel_missing() : $done;
	}
	return [ 'deleted' => true ];
}

/** DELETE /rel/touchpoints/{id}: deleted for good and logged. */
function cic_rel_rest_tp_delete( WP_REST_Request $r ) {
	return cic_rel_private( cic_rel_deleted( cic_tp_delete( (int) $r['id'], get_current_user_id() ) ) );
}

/** POST /rel/notes: adds one as the signed-in staff member; the panel it was added from, 201. */
function cic_rel_rest_note_add( WP_REST_Request $r ) {
	[ $clean, $errors ] = cic_note_clean( cic_rel_body( $r, [ 'text' ] ) );
	$about              = cic_rel_about( $r, false, $errors );
	if ( is_wp_error( $about ) ) {
		return cic_rel_private( $about );
	}
	if ( $errors ) {
		return cic_rel_private( cic_bad( 'Not saved. Check the fields marked below.', $errors ) );
	}
	$id = cic_note_add( $clean['text'], $about, get_current_user_id() );
	if ( is_wp_error( $id ) ) {
		return cic_rel_private( $id );
	}
	return cic_rel_private( cic_rel_from_panel( (string) $r['from'], $about ), 201 );
}

/** POST /rel/notes/{id}: the new text; { note }. */
function cic_rel_rest_note_save( WP_REST_Request $r ) {
	$id                 = (int) $r['id'];
	[ $clean, $errors ] = cic_note_clean( cic_rel_body( $r, [ 'text' ] ) );
	if ( 'ci_rel_note' !== get_post_type( $id ) ) {
		return cic_rel_private( cic_rel_missing() );
	}
	if ( $errors ) {
		return cic_rel_private( cic_bad( 'Not saved. Check the fields marked below.', $errors ) );
	}
	$done = cic_note_update( $id, $clean['text'] );
	if ( is_wp_error( $done ) ) {
		return cic_rel_private( $done );
	}
	return cic_rel_private( [ 'note' => cic_note_row( get_post( $id ) ) ] );
}

/** DELETE /rel/notes/{id}: deleted for good and logged. */
function cic_rel_rest_note_delete( WP_REST_Request $r ) {
	return cic_rel_private( cic_rel_deleted( cic_note_delete( (int) $r['id'], get_current_user_id() ) ) );
}

/** Whether a who is me, all, none or a user ID as digits: the filter of GET /rel/tasks. */
function cic_rel_valid_who( $v ): bool {
	return is_string( $v ) && ( in_array( $v, [ 'me', 'all', 'none' ], true ) || ctype_digit( $v ) );
}

/** The body names of a task's text fields, repeat, checklist and links, as cic_task_add() and cic_task_update() take them. */
const CIC_REL_TASK_KEYS = [ 'title', 'due', 'owner', 'notes', 'repeat_unit', 'repeat_every', 'repeat_from', 'checklist', 'links' ];

/**
 * What a task route answers: the panel of the side the body's from names (org or contact), else the other side, of the
 * records the task is about, as touchpoints and notes do, even when the body's from_id isn't one of the task's records;
 * else $plain, the task's own answer. $about is the task's { org, contact }.
 */
function cic_rel_task_answer( WP_REST_Request $r, array $about, array $plain ): array {
	if ( in_array( (string) $r['from'], [ 'org', 'contact' ], true ) ) {
		$panel = cic_rel_from_panel(
			(string) $r['from'],
			[
				'org'     => (int) ( $about['org'] ?? 0 ),
				'contact' => (int) ( $about['contact'] ?? 0 ),
			]
		);
		if ( $panel ) {
			return $panel;
		}
	}
	return $plain;
}

/** GET /rel/tasks: { open, done } of tasks assigned to who (me, all, none for owners who aren't staff, or a user ID), about event and expo when they are given. */
function cic_rel_rest_tasks( WP_REST_Request $r ) {
	$who = (string) ( $r['who'] ?? 'me' );
	$q   = [
		'event' => (int) $r['event'],
		'expo'  => (int) $r['expo'],
	];
	if ( 'none' === $who ) {
		$q['none'] = true;
	} elseif ( 'all' !== $who ) {
		$q['owner'] = 'me' === $who || '' === $who ? get_current_user_id() : (int) $who;
	}
	return cic_rel_private( cic_task_list( $q ) );
}

/** GET /rel/tasks/feed: { url } of the signed-in staff member's private calendar link, making the token on first use. POST: the same with a new token, so the old link stops working. */
function cic_rel_rest_task_feed( WP_REST_Request $r ) {
	$uid = get_current_user_id();
	if ( 'POST' === $r->get_method() ) {
		cic_task_feed_token( $uid, true );
	}
	return cic_rel_private( [ 'url' => cic_task_feed_url( $uid ) ] );
}

/** POST /rel/tasks: adds one as the signed-in staff member; the panel it was added from, else { task }, 201. */
function cic_rel_rest_task_add( WP_REST_Request $r ) {
	$about = [
		'event'   => (int) $r['event'],
		'org'     => (int) $r['org'],
		'contact' => (int) $r['contact'],
		'expo'    => (int) $r['expo'],
	];
	$id    = cic_task_add( cic_rel_body( $r, CIC_REL_TASK_KEYS ), $about, get_current_user_id() );
	if ( is_wp_error( $id ) ) {
		return cic_rel_private( $id );
	}
	return cic_rel_private( cic_rel_task_answer( $r, $about, [ 'task' => cic_task_row( $id ) ] ), 201 );
}

/** POST /rel/tasks/{id}: each key present changes; the panel it was changed from, else { task, next } (next the task a finish made, or null). */
function cic_rel_rest_task_save( WP_REST_Request $r ) {
	$id   = (int) $r['id'];
	$done = cic_task_update( $id, cic_rel_body( $r, array_merge( CIC_REL_TASK_KEYS, [ 'status', 'event', 'org', 'contact', 'expo' ] ) ), get_current_user_id() );
	if ( is_wp_error( $done ) ) {
		return cic_rel_private( $done );
	}
	$row = cic_task_row( $id );
	return cic_rel_private(
		cic_rel_task_answer(
			$r,
			$row,
			[
				'task' => $row,
				'next' => $done['next'] ? cic_task_row( (int) $done['next'] ) : null,
			]
		)
	);
}

/** DELETE /rel/tasks/{id}: deleted for good and logged; the panel it was in, else { deleted: true }. */
function cic_rel_rest_task_delete( WP_REST_Request $r ) {
	$row  = cic_task_row( (int) $r['id'] );
	$done = cic_rel_deleted( cic_task_delete( (int) $r['id'], get_current_user_id() ) );
	return cic_rel_private( is_wp_error( $done ) ? $done : cic_rel_task_answer( $r, $row, $done ) );
}

/** A Plan template as the routes answer it: cic_plan_template() and uses, the count of its upcoming Events and Expos (cic_plan_uses()). */
function cic_rel_template_answer( int $id ): array {
	return cic_plan_template( $id ) + [ 'uses' => count( cic_plan_uses( $id ) ) ];
}

/** GET /rel/templates: { templates } of every Plan template, by name. */
function cic_rel_rest_templates() {
	return cic_rel_private( [ 'templates' => array_map( fn( $t ) => cic_rel_template_answer( $t['id'] ), cic_plan_templates() ) ] );
}

/** POST /rel/templates: makes one as the signed-in staff member; { template }, 201. */
function cic_rel_rest_template_add( WP_REST_Request $r ) {
	$id = cic_plan_save( 0, cic_rel_body( $r, [ 'title', 'steps' ] ), get_current_user_id() );
	return cic_rel_private( is_wp_error( $id ) ? $id : [ 'template' => cic_rel_template_answer( $id ) ], 201 );
}

/** POST /rel/templates/{id}: title and steps, each only when present, change; { template }. */
function cic_rel_rest_template_save( WP_REST_Request $r ) {
	$id = cic_plan_save( (int) $r['id'], cic_rel_body( $r, [ 'title', 'steps' ] ), get_current_user_id() );
	return cic_rel_private( is_wp_error( $id ) ? $id : [ 'template' => cic_rel_template_answer( $id ) ] );
}

/** DELETE /rel/templates/{id}: deleted for good and logged; { deleted: true }. Plans made from it keep their tasks. */
function cic_rel_rest_template_delete( WP_REST_Request $r ) {
	return cic_rel_private( cic_rel_deleted( cic_plan_delete( (int) $r['id'], get_current_user_id() ) ) );
}

/**
 * POST /rel/templates/{id}/apply: the template's steps applied to the open steps of the plans made from it on upcoming
 * Events and Expos, as the signed-in staff member (cic_plan_apply()); { events, changed, added }.
 */
function cic_rel_rest_template_apply( WP_REST_Request $r ) {
	return cic_rel_private( cic_plan_apply( (int) $r['id'], get_current_user_id() ) );
}

/**
 * POST /rel/plans: starts the plan of the Event (event) or else the Expo (expo) from template, as the signed-in staff
 * member (cic_plan_start()); { tasks } of the new tasks' rows in step order, 201.
 */
function cic_rel_rest_plan_start( WP_REST_Request $r ) {
	$kind = (int) $r['event'] ? 'event' : 'expo';
	$ids  = cic_plan_start( (int) $r['template'], $kind, (int) $r[ $kind ], get_current_user_id() );
	return cic_rel_private( is_wp_error( $ids ) ? $ids : [ 'tasks' => array_map( 'cic_task_row', $ids ) ], 201 );
}

/** GET /rel/export: every record of the kind as a CSV file, logged as the signed-in staff member; { kind, filename, rows, csv }. */
function cic_rel_rest_export( WP_REST_Request $r ) {
	$kind = (string) $r['kind'];
	if ( ! isset( CIC_IMP_KINDS[ $kind ] ) ) {
		return cic_rel_private( cic_imp_bad_kind( 'Not exported. Check the fields marked below.' ) );
	}
	return cic_rel_private( cic_imp_export( $kind, get_current_user_id() ) );
}

/** GET /rel/saved: the saved jobs report (cic_sj_report()), built on each request. */
function cic_rel_rest_saved() {
	return cic_rel_private( cic_sj_report() );
}

/** GET /rel/saved/export: the saved jobs report as a CSV file, logged as saved_export by the signed-in staff member; { filename, rows, csv }. */
function cic_rel_rest_saved_export() {
	return cic_rel_private( cic_sj_csv( get_current_user_id() ) );
}

/**
 * POST /rel/saved/prospect: adds the employer from the job feed whose name key is name's as a Prospect, as the signed-in
 * staff member (cic_sj_add_prospect()); 201 { id, name, message }, or its refusal (400 under fields.name).
 */
function cic_rel_rest_saved_prospect( WP_REST_Request $r ) {
	$done = cic_sj_add_prospect( (string) $r['name'], get_current_user_id() );
	return cic_rel_private( is_wp_error( $done ) ? $done : $done + [ 'message' => 'Added ' . $done['name'] . ' as a Prospect.' ], 201 );
}

/** The body names of a knowledge page's fields, as cic_kp_add() and cic_kp_update() take them; the three lists as comma-separated IDs. */
const CIC_REL_KP_KEYS = [ 'title', 'kind', 'text', 'events', 'expos', 'orgs' ];

/** GET /rel/knowledge: { pages } of every knowledge page (cic_kp_list()), newest Updated first; no paging. */
function cic_rel_rest_kp_list() {
	return cic_rel_private( [ 'pages' => cic_kp_list() ] );
}

/** POST /rel/knowledge: adds one as the signed-in staff member (cic_kp_add()); 201 { page }, or its refusal (400 with the fields, 404 for a link to a record that isn't there). */
function cic_rel_rest_kp_add( WP_REST_Request $r ) {
	$id = cic_kp_add( cic_rel_body( $r, CIC_REL_KP_KEYS ), get_current_user_id() );
	return cic_rel_private( is_wp_error( $id ) ? $id : [ 'page' => cic_kp_row( $id ) ], 201 );
}

/**
 * POST /rel/knowledge/{id}: only the keys the request has go to cic_kp_update() (an empty list removes its links), as
 * the signed-in staff member, with rev (the version the form opened) when sent; { page }, or its refusal (404 for anything
 * not a page or a new link to a record that isn't there, 400 with the fields, 409 when someone saved it since rev).
 */
function cic_rel_rest_kp_update( WP_REST_Request $r ) {
	$id = cic_kp_update( (int) $r['id'], cic_rel_body( $r, CIC_REL_KP_KEYS ), get_current_user_id(), isset( $r['rev'] ) ? (int) $r['rev'] : null );
	return cic_rel_private( is_wp_error( $id ) ? $id : [ 'page' => cic_kp_row( $id ) ] );
}

/** DELETE /rel/knowledge/{id}: deleted for good as the signed-in staff member, which cic_kp_delete() logs; { deleted: id }, or 404 for anything not a page. */
function cic_rel_rest_kp_delete( WP_REST_Request $r ) {
	$id   = (int) $r['id'];
	$done = cic_kp_delete( $id, get_current_user_id() );
	return cic_rel_private( is_wp_error( $done ) ? $done : [ 'deleted' => $id ] );
}

/** POST /rel/import/preview: what importing the file would do, writing nothing; the plan. */
function cic_rel_rest_import_preview( WP_REST_Request $r ) {
	$kind = (string) $r['kind'];
	if ( ! isset( CIC_IMP_KINDS[ $kind ] ) ) {
		return cic_rel_private( cic_imp_bad_kind( 'Not imported. Check the fields marked below.' ) );
	}
	return cic_rel_private( cic_imp_plan( $kind, (string) $r['csv'], (bool) $r['overwrite'] ) );
}

/** POST /rel/import: the import, written and logged as the signed-in staff member when the plan is still the preview's; the result. */
function cic_rel_rest_import( WP_REST_Request $r ) {
	$kind = (string) $r['kind'];
	if ( ! isset( CIC_IMP_KINDS[ $kind ] ) ) {
		return cic_rel_private( cic_imp_bad_kind( 'Not imported. Check the fields marked below.' ) );
	}
	return cic_rel_private( cic_imp_apply( $kind, (string) $r['csv'], (bool) $r['overwrite'], (string) $r['token'], (string) $r['name'], get_current_user_id() ) );
}

/**
 * GET /rel/people: the people held to link, by event, newest day first, people by name; each with its suggestions (name,
 * email, job title and Organization of the Contact, and why it might be them). Contacts gone or in the Trash are
 * left out of the suggestions.
 */
function cic_rel_rest_people() {
	$events = [];
	foreach ( cic_people_held_rows() as $key => $row ) {
		$ev = (string) $row['event'];
		if ( ! isset( $events[ $ev ] ) ) {
			$events[ $ev ] = [
				'key'    => $ev,
				'title'  => (string) $row['eventTitle'],
				'day'    => (string) $row['day'],
				'people' => [],
			];
		}
		$roles = array_values( array_filter( array_map( fn( $r ) => CIC_PEOPLE_ROLES[ $r ] ?? '', (array) $row['roles'] ) ) );
		$sugg  = [];
		foreach ( (array) $row['sugg'] as $s ) {
			$c = cic_contact_get( (int) $s['id'] );
			if ( $c ) {
				$sugg[] = [
					'id'      => (int) $s['id'],
					'name'    => (string) $c['name'],
					'email'   => (string) $c['email'],
					'title'   => (string) $c['title'],
					'orgName' => cic_tp_name( (int) $c['org'], 'ci_org' ),
					'why'     => (string) $s['why'],
				];
			}
		}
		$events[ $ev ]['people'][] = [
			'key'   => (string) $key,
			'name'  => (string) $row['name'],
			'email' => (string) $row['email'],
			'roles' => $roles,
			'org'   => (int) $row['orgId'] ? cic_tp_name( (int) $row['orgId'], 'ci_org' ) : (string) $row['orgText'],
			'title' => (string) $row['title'],
			'sugg'  => $sugg,
		];
	}
	foreach ( $events as &$e ) {
		usort( $e['people'], fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) ?: strcmp( $a['key'], $b['key'] ) );
	}
	unset( $e );
	$events = array_values( $events );
	usort( $events, fn( $a, $b ) => strcmp( $b['day'], $a['day'] ) ?: strcmp( $a['key'], $b['key'] ) );
	return cic_rel_private( [ 'events' => $events ] );
}

/**
 * POST /rel/people/{key}: staff act on a held person: action link (with contact, one of the suggestions), create or later
 * (Not now); { done, contact, name, toLink }. 404 for a key not held; 400 under fields.contact for a Contact that isn't a
 * suggestion, and for an action that isn't one of the three.
 */
function cic_rel_rest_people_act( WP_REST_Request $r ) {
	$key = (string) $r['key'];
	switch ( (string) $r['action'] ) {
		case 'link':
			$done = cic_people_link( $key, (int) $r['contact'], get_current_user_id() );
			break;
		case 'create':
			$done = cic_people_create( $key, get_current_user_id() );
			break;
		case 'later':
			$done = cic_people_later( $key );
			$done = is_wp_error( $done ) ? $done : cic_people_answer( 'later', 0 );
			break;
		default:
			$done = cic_bad( 'Not done. Check the fields marked below.', [ 'action' => 'Action: choose Link, Create or Not now.' ] );
	}
	return cic_rel_private( $done );
}

/** Route args: each named key a string, or an integer for $ints. A forged array is refused by WordPress (400). */
function cic_rel_args( array $strings, array $ints = [] ): array {
	$args = [];
	foreach ( $strings as $k ) {
		$args[ $k ] = [ 'type' => 'string' ];
	}
	foreach ( $ints as $k ) {
		$args[ $k ] = [
			'type'    => 'integer',
			'minimum' => 0,
		];
	}
	return $args;
}

/** Registers the ci/v1/rel/… routes. */
function cic_rel_rest_routes(): void {
	$ns      = 'ci/v1';
	$id      = cic_rel_args( [], [ 'id' ] );
	$contact = cic_rel_args( array_diff( CIC_REL_CONTACT_KEYS, [ 'org' ] ), [ 'org' ] );

	$overwrite = [
		'overwrite' => [
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 1,
		],
	];
	register_rest_route(
		$ns,
		'/rel/index',
		[
			'methods'             => 'GET',
			'permission_callback' => 'cic_rel_rest_read',
			'callback'            => 'cic_rel_rest_index',
		]
	);
	register_rest_route(
		$ns,
		'/rel/org/(?P<id>\d+)',
		[
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_rel_rest_read',
				'callback'            => 'cic_rel_rest_org',
				'args'                => $id,
			],
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_org_save',
				'args'                => $id + cic_rel_args( [ 'name', 'relationship', 'site', 'loc', 'domains' ] ),
			],
		]
	);
	register_rest_route(
		$ns,
		'/rel/contact/(?P<id>\d+)',
		[
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_contact',
				'args'                => $id,
			],
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_contact_save',
				'args'                => $id + $contact,
			],
		]
	);
	register_rest_route(
		$ns,
		'/rel/contacts',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_contact_add',
			'args'                => $contact,
		]
	);
	register_rest_route(
		$ns,
		'/rel/touchpoints',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_tp_add',
			'args'                => cic_rel_args( [ 'date', 'kind', 'summary', 'from', 'task_title', 'task_due' ], [ 'org', 'contact', 'from_id' ] ),
		]
	);
	register_rest_route(
		$ns,
		'/rel/touchpoints/(?P<id>\d+)',
		[
			'methods'             => 'DELETE',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_tp_delete',
			'args'                => $id,
		]
	);
	register_rest_route(
		$ns,
		'/rel/notes',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_note_add',
			'args'                => cic_rel_args( [ 'text', 'from' ], [ 'org', 'contact', 'from_id' ] ),
		]
	);
	register_rest_route(
		$ns,
		'/rel/notes/(?P<id>\d+)',
		[
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_note_save',
				'args'                => $id + cic_rel_args( [ 'text' ] ),
			],
			[
				'methods'             => 'DELETE',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_note_delete',
				'args'                => $id,
			],
		]
	);
	$task_in                 = cic_rel_args( [ 'title', 'due', 'notes', 'repeat_unit', 'repeat_from', 'from' ], [ 'owner', 'repeat_every', 'event', 'expo', 'org', 'contact', 'from_id' ] );
	$task_in['repeat_unit'] += [ 'enum' => [ '', 'week', 'month' ] ];
	$task_in['repeat_from'] += [ 'enum' => [ 'due', 'done' ] ];
	$task_in['checklist']    = [ // items { t, done }, or plain text
		'type'  => 'array',
		'items' => [
			'type'       => [ 'object', 'string' ],
			'properties' => [
				't'    => [ 'type' => 'string' ],
				'done' => [ 'type' => 'boolean' ],
			],
		],
	];
	$task_in['links']        = [
		'type'  => 'array',
		'items' => [
			'type'       => 'object',
			'properties' => [
				'url'   => [ 'type' => 'string' ],
				'label' => [ 'type' => 'string' ],
			],
		],
	];
	$task_status             = [
		'status' => [
			'type' => 'string',
			'enum' => [ 'open', 'done' ],
		],
	];
	register_rest_route(
		$ns,
		'/rel/tasks',
		[
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_tasks',
				'args'                => [
					'who'   => [
						'type'              => 'string',
						'validate_callback' => 'cic_rel_valid_who',
					],
					'event' => [
						'type'    => 'integer',
						'minimum' => 0,
					],
					'expo'  => [
						'type'    => 'integer',
						'minimum' => 0,
					],
				],
			],
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_task_add',
				'args'                => $task_in,
			],
		]
	);
	register_rest_route(
		$ns,
		'/rel/tasks/feed',
		[
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_task_feed',
				'args'                => [],
			],
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_task_feed',
				'args'                => [],
			],
		]
	);
	register_rest_route(
		$ns,
		'/rel/tasks/(?P<id>\d+)',
		[
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_task_save',
				'args'                => $id + $task_in + $task_status,
			],
			[
				'methods'             => 'DELETE',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_task_delete',
				'args'                => $id + cic_rel_args( [ 'from' ], [ 'from_id' ] ),
			],
		]
	);
	$tpl_in          = cic_rel_args( [ 'title' ] );
	$tpl_in['steps'] = [ // each step an object; its checklist and links a list or one newline-separated string
		'type'  => 'array',
		'items' => [
			'type'       => 'object',
			'properties' => [
				'key'       => [ 'type' => 'string' ],
				'title'     => [ 'type' => 'string' ],
				'offset'    => [ 'type' => [ 'integer', 'string', 'null' ] ],
				'owner'     => [
					'type'    => 'integer',
					'minimum' => 0,
				],
				'notes'     => [ 'type' => 'string' ],
				'checklist' => [
					'type'  => [ 'string', 'array' ], // string first: WordPress would split a string into a list at spaces and commas
					'items' => [ 'type' => [ 'string', 'object' ] ],
				],
				'links'     => [
					'type'  => [ 'string', 'array' ],
					'items' => [
						'type'       => [ 'object', 'string' ],
						'properties' => [
							'url'   => [ 'type' => 'string' ],
							'label' => [ 'type' => 'string' ],
						],
					],
				],
				'check'     => [ 'type' => 'string' ],
			],
		],
	];
	register_rest_route(
		$ns,
		'/rel/templates',
		[
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_templates',
				'args'                => [],
			],
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_template_add',
				'args'                => $tpl_in,
			],
		]
	);
	register_rest_route(
		$ns,
		'/rel/templates/(?P<id>\d+)',
		[
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_template_save',
				'args'                => $id + $tpl_in,
			],
			[
				'methods'             => 'DELETE',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_template_delete',
				'args'                => $id,
			],
		]
	);
	register_rest_route(
		$ns,
		'/rel/templates/(?P<id>\d+)/apply',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_template_apply',
			'args'                => $id,
		]
	);
	register_rest_route(
		$ns,
		'/rel/plans',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_plan_start',
			'args'                => cic_rel_args( [], [ 'template', 'event', 'expo' ] ),
		]
	);
	register_rest_route(
		$ns,
		'/rel/export',
		[
			'methods'             => 'GET',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_export',
			'args'                => cic_rel_args( [ 'kind' ] ),
		]
	);
	register_rest_route(
		$ns,
		'/rel/saved',
		[
			'methods'             => 'GET',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_saved',
		]
	);
	register_rest_route(
		$ns,
		'/rel/saved/export',
		[
			'methods'             => 'GET',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_saved_export',
		]
	);
	register_rest_route(
		$ns,
		'/rel/saved/prospect',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_saved_prospect',
			'args'                => cic_rel_args( [ 'name' ] ),
		]
	);
	register_rest_route(
		$ns,
		'/rel/knowledge',
		[
			[
				'methods'             => 'GET',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_kp_list',
			],
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_kp_add',
				'args'                => cic_rel_args( [ 'title', 'kind', 'text', 'events', 'expos', 'orgs' ] ),
			],
		]
	);
	register_rest_route(
		$ns,
		'/rel/knowledge/(?P<id>\d+)',
		[
			[
				'methods'             => 'POST',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_kp_update',
				'args'                => $id + cic_rel_args( [ 'title', 'kind', 'text', 'events', 'expos', 'orgs' ], [ 'rev' ] ),
			],
			[
				'methods'             => 'DELETE',
				'permission_callback' => 'cic_rel_rest_can',
				'callback'            => 'cic_rel_rest_kp_delete',
				'args'                => $id,
			],
		]
	);
	register_rest_route(
		$ns,
		'/rel/import/preview',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_import_preview',
			'args'                => cic_rel_args( [ 'kind', 'csv' ] ) + $overwrite,
		]
	);
	register_rest_route(
		$ns,
		'/rel/import',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_import',
			'args'                => cic_rel_args( [ 'kind', 'csv', 'token', 'name' ] ) + $overwrite,
		]
	);
	register_rest_route(
		$ns,
		'/rel/people',
		[
			'methods'             => 'GET',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_people',
		]
	);
	register_rest_route(
		$ns,
		'/rel/people/(?P<key>[a-z0-9-]+)',
		[
			'methods'             => 'POST',
			'permission_callback' => 'cic_rel_rest_can',
			'callback'            => 'cic_rel_rest_people_act',
			'args'                => cic_rel_args( [ 'action' ], [ 'contact' ] ) + [
				'key' => [
					'type'    => 'string',
					'pattern' => '^[a-z0-9-]+$',
				],
			],
		]
	);
}
add_action( 'rest_api_init', 'cic_rel_rest_routes' );
