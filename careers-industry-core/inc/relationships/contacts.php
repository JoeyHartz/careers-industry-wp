<?php
/**
 * Relationships: Contacts, staff's record of a person the program has a relationship with. Staff-only.
 *
 * A Contact is a private post (ci_contact) with private Tags (ci_contact_tag). Its one capability is granted only
 * through cic_rel_can() (cic_contact_grant_cap()), so an Administrator without Manage relationships
 * can't list or open Contacts, and nothing about them is in /wp/v2, search, feeds or sitemaps. The name is the post
 * title; the rest is post meta (cic_contact_*). These rules run whether the module is on or off: the switch only takes
 * the capability away, and so the screens.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The profile fields an account owns once it is connected to a Contact. */
const CIC_CONTACT_ACCOUNT_FIELDS = [ 'name', 'email', 'phone', 'title', 'org', 'class_year', 'degree' ];

/** The post type ci_contact and its taxonomy ci_contact_tag: never public, only for people with Manage relationships. */
function cic_contact_register(): void {
	$caps = [];
	foreach ( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts', 'read' ] as $k ) {
		$caps[ $k ] = 'cic_manage_relationships';
	}
	register_post_type(
		'ci_contact',
		[
			'labels'                => [
				'name'          => 'Contacts',
				'singular_name' => 'Contact',
				'menu_name'     => 'Contacts',
				'all_items'     => 'Contacts',
				'add_new_item'  => 'Add Contact',
				'edit_item'     => 'Edit Contact',
				'search_items'  => 'Search Contacts',
				'not_found'     => 'No Contacts found.',
			],
			'public'                => false,
			'publicly_queryable'    => false,
			'exclude_from_search'   => true,
			'show_in_rest'          => false,
			'show_in_nav_menus'     => false,
			'has_archive'           => false,
			'rewrite'               => false,
			'query_var'             => false,
			'show_ui'               => true,
			'show_in_menu'          => false, // the Contacts list is Organizations › Contacts; this table keeps the Trash (inc/admin-menu.php)
			'supports'              => [ 'title' ],
			'delete_with_user'      => false,
			'can_export'            => false,
			'map_meta_cap'          => true,
			'capability_type'       => [ 'cic_contact', 'cic_contacts' ],
			'capabilities'          => $caps,
			'cic_title_placeholder' => 'Name',
		]
	);
	register_taxonomy(
		'ci_contact_tag',
		'ci_contact',
		[
			'labels'             => [
				'name'          => 'Tags',
				'singular_name' => 'Tag',
			],
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_rest'       => false,
			'show_tagcloud'      => false,
			'show_in_nav_menus'  => false,
			'show_admin_column'  => true,
			'rewrite'            => false,
			'query_var'          => false,
			'hierarchical'       => false,
			'capabilities'       => [
				'manage_terms' => 'cic_manage_relationships',
				'edit_terms'   => 'cic_manage_relationships',
				'delete_terms' => 'cic_manage_relationships',
				'assign_terms' => 'cic_manage_relationships',
			],
		]
	);
}
add_action( 'init', 'cic_contact_register' );

/**
 * The only grant of the Contacts capability: asked for it, a person has it exactly when cic_rel_can() says so, even
 * when a role was given it some other way. Every other capability is left alone.
 */
function cic_contact_grant_cap( array $allcaps, array $caps, array $args, $user ): array {
	if ( in_array( 'cic_manage_relationships', $caps, true ) ) {
		$allcaps['cic_manage_relationships'] = $user && ! empty( $user->ID ) && cic_rel_can( (int) $user->ID );
	}
	return $allcaps;
}
add_filter( 'user_has_cap', 'cic_contact_grant_cap', 10, 4 );

/** An email as Contacts store and match it: lowercased and trimmed, or '' when it isn't an email. */
function cic_contact_email_key( string $email ): string {
	$e = strtolower( trim( $email ) );
	return '' !== $e && is_email( $e ) ? $e : '';
}

/** '' when a class year is allowed ('' or 1950 to $now, the window alumni accounts use), otherwise the refusal. */
function cic_contact_year_ok( string $year, int $now ): string {
	$year = trim( $year );
	if ( '' === $year ) {
		return '';
	}
	if ( ! preg_match( '/^\d{4}$/', $year ) || (int) $year < 1950 ) {
		return 'Class year: use a four-digit year from 1950.';
	}
	if ( (int) $year > $now ) {
		return 'Class year: use a year no later than ' . $now . '. Current students can’t be Contacts.';
	}
	return '';
}

/**
 * The past-Organizations rule: when the current Organization changes from $old (non-zero) to $new, $old goes to the
 * front of the list; $new and duplicates are taken out. An unchanged Organization leaves the list as it is.
 */
function cic_contact_past( array $past, int $old, int $new ): array {
	$past = array_values( array_map( 'intval', $past ) );
	if ( $old === $new ) {
		return $past;
	}
	$out = [];
	foreach ( array_merge( $old > 0 ? [ $old ] : [], $past ) as $id ) {
		if ( $id > 0 && $id !== $new && ! in_array( $id, $out, true ) ) {
			$out[] = $id;
		}
	}
	return $out;
}

/**
 * Cleans the edit box's fields. Only the keys given are cleaned; keys in $locked are left out and never give errors.
 * Address keys come back under 'address'. Shape only: the student-email, duplicate-email and Organization-exists
 * checks are cic_contact_validate()'s.
 *
 * @return array [ $fields, $errors ], the errors as the notice's lines.
 */
function cic_contact_clean( array $in, array $locked, int $now ): array {
	$fields = [];
	$errors = [];
	$has    = fn( $k ) => array_key_exists( $k, $in ) && ! in_array( $k, $locked, true );
	$text   = fn( $k, $max ) => mb_substr( sanitize_text_field( (string) $in[ $k ] ), 0, $max );
	if ( $has( 'email' ) ) {
		$raw = trim( (string) $in['email'] );
		$key = cic_contact_email_key( $raw );
		if ( '' !== $raw && '' === $key ) {
			$errors[] = 'Email: that isn’t an email address.';
		} else {
			$fields['email'] = $key;
		}
	}
	if ( $has( 'phone' ) ) {
		$fields['phone'] = $text( 'phone', 40 );
	}
	if ( $has( 'linkedin' ) ) {
		$url  = trim( (string) $in['linkedin'] );
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( '' === $url ) {
			$fields['linkedin'] = '';
		} elseif ( 'https' === strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) && ( 'linkedin.com' === $host || '.linkedin.com' === substr( $host, -13 ) ) ) {
			$fields['linkedin'] = esc_url_raw( $url );
		} else {
			$errors[] = 'LinkedIn: use a linkedin.com address.';
		}
	}
	if ( $has( 'title' ) ) {
		$fields['title'] = $text( 'title', 120 );
	}
	if ( $has( 'org' ) ) {
		$fields['org'] = absint( $in['org'] );
	}
	if ( $has( 'class_year' ) ) {
		$year = trim( (string) $in['class_year'] );
		$bad  = cic_contact_year_ok( $year, $now );
		if ( '' !== $bad ) {
			$errors[] = $bad;
		} else {
			$fields['class_year'] = $year;
		}
	}
	if ( $has( 'degree' ) ) {
		$d                = (string) $in['degree'];
		$fields['degree'] = isset( CIC_ACCT_MAJORS[ $d ] ) ? $d : '';
	}
	$addr = [];
	foreach ( [ 'street', 'city', 'region', 'postcode', 'country' ] as $k ) {
		if ( $has( $k ) ) {
			$addr[ $k ] = $text( $k, 120 );
		}
	}
	if ( $addr ) {
		$fields['address'] = array_merge( array_fill_keys( [ 'street', 'city', 'region', 'postcode', 'country' ], '' ), $addr );
	}
	return [ $fields, $errors ];
}

/** Whether an account is a student's: the student kind, or pending having asked to be a student. */
function cic_contact_is_student_user( $u ): bool {
	$u = is_numeric( $u ) ? get_userdata( (int) $u ) : $u;
	if ( ! $u ) {
		return false;
	}
	$k = cic_user_kind( $u );
	return 'student' === $k || ( 'pending' === $k && 'student' === get_user_meta( $u->ID, 'cic_req_role', true ) );
}

/** The ID of the Contact (any status but the trash, unless $trashed) with this email, leaving out $except; 0 when there is none. */
function cic_contact_by_email( string $email, int $except = 0, bool $trashed = false ): int {
	$key = cic_contact_email_key( $email );
	if ( '' === $key ) {
		return 0;
	}
	$ids = get_posts(
		[
			'post_type'    => 'ci_contact',
			'post_status'  => array_values( array_diff( array_keys( get_post_stati() ), $trashed ? [ 'auto-draft' ] : [ 'trash', 'auto-draft' ] ) ),
			'numberposts'  => 1,
			'fields'       => 'ids',
			'orderby'      => 'ID',
			'order'        => 'ASC',
			'post__not_in' => $except ? [ $except ] : [],
			'meta_key'     => 'cic_contact_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'   => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		]
	);
	return $ids ? (int) $ids[0] : 0;
}

/** The ID of the Contact connected to this account (any status but the trash); 0 when there is none. */
function cic_contact_for_user( int $uid ): int {
	if ( $uid < 1 ) {
		return 0;
	}
	$ids = get_posts(
		[
			'post_type'   => 'ci_contact',
			'post_status' => array_values( array_diff( array_keys( get_post_stati() ), [ 'trash', 'auto-draft' ] ) ),
			'numberposts' => 1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'meta_key'    => 'cic_contact_user', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $uid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		]
	);
	return $ids ? (int) $ids[0] : 0;
}

/** Everything stored about a Contact, read in one place; [] for anything that isn't a ci_contact. */
function cic_contact_get( int $cid ): array {
	$p = get_post( $cid );
	if ( ! $p || 'ci_contact' !== $p->post_type ) {
		return [];
	}
	$m    = fn( $k ) => get_post_meta( $cid, $k, true );
	$ints = fn( $k ) => array_values( array_map( 'intval', (array) ( $m( $k ) ?: [] ) ) );
	$addr = (array) ( $m( 'cic_contact_address' ) ?: [] );
	$tags = wp_get_object_terms( $cid, 'ci_contact_tag', [ 'fields' => 'names' ] );
	return [
		'id'         => (int) $cid,
		'name'       => (string) $p->post_title,
		'email'      => (string) $m( 'cic_contact_email' ),
		'phone'      => (string) $m( 'cic_contact_phone' ),
		'linkedin'   => (string) $m( 'cic_contact_linkedin' ),
		'title'      => (string) $m( 'cic_contact_title' ),
		'org'        => (int) $m( 'cic_contact_org' ),
		'past_orgs'  => $ints( 'cic_contact_past_orgs' ),
		'class_year' => (string) $m( 'cic_contact_class_year' ),
		'degree'     => (string) $m( 'cic_contact_degree' ),
		'address'    => array_map( 'strval', array_merge( array_fill_keys( [ 'street', 'city', 'region', 'postcode', 'country' ], '' ), array_intersect_key( $addr, array_flip( [ 'street', 'city', 'region', 'postcode', 'country' ] ) ) ) ),
		'tags'       => is_wp_error( $tags ) ? [] : array_values( array_map( 'strval', $tags ) ),
		'user'       => (int) $m( 'cic_contact_user' ),
		'connected'  => (array) ( $m( 'cic_contact_connected' ) ?: [] ),
		'kept'       => array_values( (array) ( $m( 'cic_contact_kept' ) ?: [] ) ),
		'maybe'      => $ints( 'cic_contact_maybe' ),
		'not'        => $ints( 'cic_contact_not' ),
		'invite'     => (int) $m( 'cic_contact_invite' ),
	];
}

/**
 * Writes the given cleaned fields (cic_contact_clean()'s) to the Contact's meta. A changed Organization applies the
 * past-Organizations rule. An empty value deletes its key; nothing else is ever deleted, the post least of all.
 */
function cic_contact_save_fields( int $cid, array $fields ): void {
	if ( 'ci_contact' !== get_post_type( $cid ) ) {
		return;
	}
	$put = function ( $key, $value ) use ( $cid ) {
		if ( '' === $value || 0 === $value || [] === $value ) {
			delete_post_meta( $cid, $key );
		} else {
			update_post_meta( $cid, $key, $value );
		}
	};
	foreach ( [ 'email', 'phone', 'linkedin', 'title', 'class_year', 'degree' ] as $k ) {
		if ( array_key_exists( $k, $fields ) ) {
			$put( 'cic_contact_' . $k, (string) $fields[ $k ] );
		}
	}
	if ( array_key_exists( 'org', $fields ) ) {
		$old = (int) get_post_meta( $cid, 'cic_contact_org', true );
		$new = (int) $fields['org'];
		if ( $old !== $new ) {
			$put( 'cic_contact_past_orgs', cic_contact_past( (array) ( get_post_meta( $cid, 'cic_contact_past_orgs', true ) ?: [] ), $old, $new ) );
			$put( 'cic_contact_org', $new );
		}
	}
	if ( array_key_exists( 'address', $fields ) ) {
		$a = array_map( 'strval', (array) $fields['address'] );
		$put( 'cic_contact_address', '' === implode( '', $a ) ? [] : $a );
	}
}

/**
 * The checks that need WordPress: a student account's email, another Contact's email, and an Organization that isn't
 * one, or is in the trash unless it is the one already stored. Hands back the refusals as the notice's lines.
 */
function cic_contact_validate( int $cid, array $fields ): array {
	$errors = [];
	$email  = (string) ( $fields['email'] ?? '' );
	if ( '' !== $email ) {
		$u = get_user_by( 'email', $email );
		if ( $u && cic_contact_is_student_user( $u ) ) {
			$errors[] = 'Email: ' . $email . ' belongs to a student account. Current students can’t be Contacts.';
		}
		$other = cic_contact_by_email( $email, $cid, true ); // the trash too: restoring a trashed Contact mustn't make two
		if ( $other ) {
			$errors[] = 'Email: the Contact ' . cic_ptitle( $other ) . ' already has this email.';
		}
	}
	$org = (int) ( $fields['org'] ?? 0 );
	// the stored Organization may have gone to the trash since: unchanged, it is kept (the box still lists it)
	if ( $org && ( 'ci_org' !== get_post_type( $org ) || ( 'trash' === get_post_status( $org ) && (int) get_post_meta( $cid, 'cic_contact_org', true ) !== $org ) ) ) {
		$errors[] = 'Organization: choose one from the list.';
	}
	return $errors;
}

/** A Contact deleted for good: logged as contact_deleted with its name, or contact_erased (no detail) during an Erasure. */
function cic_contact_deleting( int $id ): void {
	if ( 'ci_contact' !== get_post_type( $id ) || 'auto-draft' === get_post_status( $id ) ) {
		return;
	}
	// the told list holds only IDs of Contacts that exist
	$told = (array) get_option( 'cic_contact_told', [] );
	if ( in_array( $id, array_map( 'intval', $told ), true ) ) {
		update_option( 'cic_contact_told', array_values( array_diff( array_map( 'intval', $told ), [ $id ] ) ), false );
	}
	if ( ! empty( $GLOBALS['cic_contact_erasing'] ) ) {
		cic_log( 'contact_erased', $id, '' );
		return;
	}
	cic_log( 'contact_deleted', $id, cic_ptitle( $id ) );
}
add_action( 'before_delete_post', 'cic_contact_deleting' );

/**
 * Nothing deletes on its own: WordPress's daily emptying of the Trash (wp_scheduled_delete, run by cron) would delete
 * a trashed Contact for good. Refused for a Contact during cron, except an auto-draft (WordPress's own cleanup of
 * unsaved Add Contact visits); trashed Contacts stay until staff delete them.
 */
function cic_contact_keep_trash( $delete, $post ) {
	if ( $post && 'ci_contact' === $post->post_type && 'auto-draft' !== ( $post->post_status ?? '' ) && wp_doing_cron() ) {
		return false;
	}
	return $delete;
}
add_filter( 'pre_delete_post', 'cic_contact_keep_trash', 10, 2 );
