<?php
/**
 * Relationships: touchpoints and notes, staff's record of what happened with an Organization or a Contact. Staff-only.
 *
 * A touchpoint (ci_touchpoint) is something that happened on a day: its summary is the post content, the staff member
 * who logged it the author, and its day, kind, Organization and Contact are post meta (cic_tp_*). A note (ci_rel_note)
 * is free text staff write: the text is the post content, the writer the author, and its Organization and Contact are
 * post meta (cic_note_*). Either can be about an Organization, a Contact or both, and shows on each. Both post types are
 * registered as ci_contact is, with no screens of their own, so nothing about them is in /wp/v2, search, feeds or
 * sitemaps, and only people with Manage relationships (cic_contact_grant_cap()) hold their capability. Nothing deletes
 * them but a staff member (cic_tp_delete(), cic_note_delete(), logged), an Erasure of the Contact
 * (cic_tp_erase_for_contact()), and staff deleting a Contact for good, which takes the ones about that Contact alone
 * (cic_tp_contact_deleting()).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The kinds of touchpoint, in the order the Type select lists them. */
const CIC_TP_KINDS = [
	'email'             => 'Email',
	'call'              => 'Call',
	'meeting'           => 'Meeting',
	'studio_visit'      => 'Studio visit',
	'campus_visit'      => 'Campus visit',
	'portfolio_review'  => 'Portfolio review',
	'career_fair'       => 'Career fair',
	'guest_critique'    => 'Guest critique',
	'guest_lecture'     => 'Guest lecture',
	'mentoring'         => 'Mentoring',
	'sponsored_project' => 'Sponsored project',
	'community_project' => 'Community project',
	'event'             => 'Event',
	'gift'              => 'Gift or donation',
	'thank_you'         => 'Thank-you',
	'other'             => 'Other',
];

/** The post types ci_touchpoint and ci_rel_note: never public, no screens, only for people with Manage relationships. */
function cic_tp_register(): void {
	$caps = [];
	foreach ( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts', 'read' ] as $k ) {
		$caps[ $k ] = 'cic_manage_relationships';
	}
	register_post_type(
		'ci_touchpoint',
		[
			'labels'              => [
				'name'          => 'Touchpoints',
				'singular_name' => 'Touchpoint',
			],
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_in_rest'        => false,
			'show_in_nav_menus'   => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'supports'            => [ 'editor', 'author' ],
			'delete_with_user'    => false,
			'can_export'          => false,
			'map_meta_cap'        => true,
			'capability_type'     => [ 'cic_touchpoint', 'cic_touchpoints' ],
			'capabilities'        => $caps,
		]
	);
	register_post_type(
		'ci_rel_note',
		[
			'labels'              => [
				'name'          => 'Notes',
				'singular_name' => 'Note',
			],
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_in_rest'        => false,
			'show_in_nav_menus'   => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'supports'            => [ 'editor', 'author' ],
			'delete_with_user'    => false,
			'can_export'          => false,
			'map_meta_cap'        => true,
			'capability_type'     => [ 'cic_rel_note', 'cic_rel_notes' ],
			'capabilities'        => $caps,
		]
	);
}
add_action( 'init', 'cic_tp_register' );

/**
 * Staff's text as written: invalid UTF-8 dropped, line endings made \n, trimmed and cut to $max characters. Nothing else
 * is taken out (no tags, no <, no %xx): every place that shows it escapes it. Pure.
 */
function cic_tp_text( string $text, int $max ): string {
	$text = str_replace( [ "\r\n", "\r" ], "\n", wp_check_invalid_utf8( $text, true ) );
	return mb_substr( trim( $text ), 0, $max );
}

/**
 * Cleans a touchpoint's fields. The date is a real Y-m-d from 1950-01-01 to $today (today when empty); the kind a key of
 * CIC_TP_KINDS; the summary kept as written (cic_tp_text()), cut to 2,000 characters. Pure.
 *
 * @return array [ $fields, $errors ]: $fields with date, kind and summary; $errors keyed by field.
 */
function cic_tp_clean( array $in, string $today ): array {
	$errors = [];
	$date   = trim( (string) ( $in['date'] ?? '' ) );
	if ( '' === $date ) {
		$date = $today;
	}
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || $date < '1950-01-01' ) {
		$errors['date'] = 'Date: use a real date.';
	} elseif ( $date > $today ) {
		$errors['date'] = 'Date: use a date no later than today.';
	}
	$kind = (string) ( $in['kind'] ?? '' );
	if ( ! isset( CIC_TP_KINDS[ $kind ] ) ) {
		$errors['kind'] = 'Type: choose one from the list.';
		$kind           = '';
	}
	$summary = cic_tp_text( (string) ( $in['summary'] ?? '' ), 2000 );
	if ( '' === $summary ) {
		$errors['summary'] = 'Add a line about what happened.';
	}
	return [
		[
			'date'    => isset( $errors['date'] ) ? '' : $date,
			'kind'    => $kind,
			'summary' => $summary,
		],
		$errors,
	];
}

/**
 * Cleans a note's text: kept as written (cic_tp_text()), cut to 5,000 characters. Pure.
 *
 * @return array [ [ 'text' => … ], $errors ], $errors keyed by field.
 */
function cic_note_clean( array $in ): array {
	$text = cic_tp_text( (string) ( $in['text'] ?? '' ), 5000 );
	return [ [ 'text' => $text ], '' === $text ? [ 'text' => 'Write the note first.' ] : [] ];
}

/**
 * What a touchpoint or note is about. Each non-zero ID must be a ci_org or ci_contact not in the Trash. With $fill
 * (touchpoints), a 0 Organization is filled from the Contact's current Organization when that is an Organization not
 * in the Trash. Notes pass $fill false: a note from a Contact's panel stays on the Contact.
 *
 * @return array|WP_Error [ 'org' => int, 'contact' => int ], or cic_invalid when both end up 0 or either is bad.
 */
function cic_tp_about( int $org, int $contact, bool $fill ) {
	$ok  = fn( $id, $type ) => $type === get_post_type( $id ) && ! in_array( get_post_status( $id ), [ 'trash', 'auto-draft' ], true );
	$bad = new WP_Error( 'cic_invalid', 'Choose an Organization or a Contact for this.' );
	if ( $org < 0 || $contact < 0 || ( $org && ! $ok( $org, 'ci_org' ) ) || ( $contact && ! $ok( $contact, 'ci_contact' ) ) ) {
		return $bad;
	}
	if ( $fill && ! $org && $contact ) {
		$now = (int) ( cic_contact_get( $contact )['org'] ?? 0 );
		$org = $now && $ok( $now, 'ci_org' ) ? $now : 0;
	}
	if ( ! $org && ! $contact ) {
		return $bad;
	}
	return [
		'org'     => $org,
		'contact' => $contact,
	];
}

/**
 * Saves a post of one of the two types, its content as written: the text is kept as staff wrote it (cic_tp_text()) and
 * escaped where it's shown, so kses mustn't strip or re-encode it on the way in.
 *
 * @return int|WP_Error The post ID.
 */
function cic_tp_insert( array $post ) {
	$had = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	kses_remove_filters();
	$id = isset( $post['ID'] ) ? wp_update_post( $post, true ) : wp_insert_post( $post, true );
	if ( $had ) {
		kses_init_filters();
	}
	return $id;
}

/**
 * Logs a touchpoint: $fields from cic_tp_clean(), $about from cic_tp_about(), $by the staff member logging it.
 *
 * @return int|WP_Error The touchpoint's ID.
 */
function cic_tp_add( array $fields, array $about, int $by ) {
	$org                 = (int) ( $about['org'] ?? 0 );
	$contact             = (int) ( $about['contact'] ?? 0 );
	[ $fields, $errors ] = cic_tp_clean( $fields, wp_date( 'Y-m-d' ) ); // the caller cleaned them; this makes sure
	if ( $errors ) {
		return new WP_Error( 'cic_invalid', reset( $errors ) );
	}
	if ( ! $org && ! $contact ) {
		return new WP_Error( 'cic_invalid', 'Choose an Organization or a Contact for this.' );
	}
	$meta = [
		'cic_tp_date' => (string) $fields['date'],
		'cic_tp_kind' => (string) $fields['kind'],
	];
	if ( $org ) {
		$meta['cic_tp_org'] = $org;
	}
	if ( $contact ) {
		$meta['cic_tp_contact'] = $contact;
	}
	return cic_tp_insert(
		[
			'post_type'    => 'ci_touchpoint',
			'post_status'  => 'publish',
			'post_author'  => $by,
			'post_content' => wp_slash( (string) $fields['summary'] ),
			'meta_input'   => $meta,
		]
	);
}

/**
 * Adds a note: $text as cic_note_clean() leaves it, $about from cic_tp_about() (with $fill false), $by the writer.
 *
 * @return int|WP_Error The note's ID.
 */
function cic_note_add( string $text, array $about, int $by ) {
	$org                = (int) ( $about['org'] ?? 0 );
	$contact            = (int) ( $about['contact'] ?? 0 );
	[ $clean, $errors ] = cic_note_clean( [ 'text' => $text ] );
	if ( $errors ) {
		return new WP_Error( 'cic_invalid', $errors['text'] );
	}
	if ( ! $org && ! $contact ) {
		return new WP_Error( 'cic_invalid', 'Choose an Organization or a Contact for this.' );
	}
	$meta = [];
	if ( $org ) {
		$meta['cic_note_org'] = $org;
	}
	if ( $contact ) {
		$meta['cic_note_contact'] = $contact;
	}
	return cic_tp_insert(
		[
			'post_type'    => 'ci_rel_note',
			'post_status'  => 'publish',
			'post_author'  => $by,
			'post_content' => wp_slash( $clean['text'] ),
			'meta_input'   => $meta,
		]
	);
}

/**
 * Changes a note's text; WordPress records when (post_modified). What it's about and who wrote it stay.
 *
 * @return true|WP_Error
 */
function cic_note_update( int $id, string $text ) {
	if ( 'ci_rel_note' !== get_post_type( $id ) ) {
		return new WP_Error( 'cic_rel_missing', 'That record isn’t there any more.' );
	}
	[ $clean, $errors ] = cic_note_clean( [ 'text' => $text ] );
	if ( $errors ) {
		return new WP_Error( 'cic_invalid', $errors['text'] );
	}
	$done = cic_tp_insert(
		[
			'ID'           => $id,
			'post_content' => wp_slash( $clean['text'] ),
		]
	);
	return is_wp_error( $done ) ? $done : true;
}

/** Who wrote a touchpoint or note: the account's display name, or "A former staff member" when the account is gone. */
function cic_tp_by( int $uid ): string {
	$u = $uid ? get_userdata( $uid ) : false;
	return $u ? (string) $u->display_name : 'A former staff member';
}

/** A record's name for a row: '' for none, its title, or "a deleted …" when the post is gone. */
function cic_tp_name( int $id, string $type ): string {
	if ( ! $id ) {
		return '';
	}
	if ( $type !== get_post_type( $id ) ) {
		return 'ci_org' === $type ? 'a deleted Organization' : 'a deleted Contact';
	}
	return cic_ptitle( $id );
}

/** A touchpoint as the panels list it. */
function cic_tp_row( WP_Post $p ): array {
	$kind    = (string) get_post_meta( $p->ID, 'cic_tp_kind', true );
	$org     = (int) get_post_meta( $p->ID, 'cic_tp_org', true );
	$contact = (int) get_post_meta( $p->ID, 'cic_tp_contact', true );
	return [
		'id'          => (int) $p->ID,
		'date'        => (string) get_post_meta( $p->ID, 'cic_tp_date', true ),
		'kind'        => $kind,
		'kindLabel'   => CIC_TP_KINDS[ $kind ] ?? CIC_TP_KINDS['other'],
		'summary'     => (string) $p->post_content,
		'org'         => $org,
		'orgName'     => cic_tp_name( $org, 'ci_org' ),
		'contact'     => $contact,
		'contactName' => cic_tp_name( $contact, 'ci_contact' ),
		'by'          => cic_tp_by( (int) $p->post_author ),
	];
}

/** A note as the panels list it: at is the day it was written (Y-m-d, site time); edited once its text has changed since. */
function cic_note_row( WP_Post $p ): array {
	return [
		'id'      => (int) $p->ID,
		'text'    => (string) $p->post_content,
		'at'      => (string) mysql2date( 'Y-m-d', $p->post_date ),
		'edited'  => $p->post_modified_gmt > $p->post_date_gmt,
		'org'     => (int) get_post_meta( $p->ID, 'cic_note_org', true ),
		'contact' => (int) get_post_meta( $p->ID, 'cic_note_contact', true ),
		'by'      => cic_tp_by( (int) $p->post_author ),
	];
}

/** The published posts of $type whose $key meta is $id (touchpoints and notes are always published). */
function cic_tp_posts( string $type, string $key, int $id ): array {
	if ( $id < 1 ) {
		return [];
	}
	return get_posts(
		[
			'post_type'   => $type,
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'ID',
			'order'       => 'DESC',
			'meta_key'    => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		]
	);
}

/** An Organization's ($on 'org') or Contact's ($on 'contact') touchpoints as rows, newest first (by day, then ID); no limit. */
function cic_tp_list( string $on, int $id ): array {
	if ( ! in_array( $on, [ 'org', 'contact' ], true ) ) {
		return [];
	}
	$rows = array_map( 'cic_tp_row', cic_tp_posts( 'ci_touchpoint', 'cic_tp_' . $on, $id ) );
	usort( $rows, fn( $a, $b ) => [ $b['date'], $b['id'] ] <=> [ $a['date'], $a['id'] ] );
	return $rows;
}

/** An Organization's ($on 'org') or Contact's ($on 'contact') notes as rows, newest first (by when written); no limit. */
function cic_note_list( string $on, int $id ): array {
	if ( ! in_array( $on, [ 'org', 'contact' ], true ) ) {
		return [];
	}
	$posts = cic_tp_posts( 'ci_rel_note', 'cic_note_' . $on, $id );
	usort( $posts, fn( $a, $b ) => [ $b->post_date, $b->ID ] <=> [ $a->post_date, $a->ID ] );
	return array_map( 'cic_note_row', $posts );
}

/** Each Organization's and Contact's latest touchpoint day, from one query: [ 'org' => [ id => Y-m-d ], 'contact' => [ … ] ]. */
function cic_tp_last_dates(): array {
	global $wpdb;
	$out  = [
		'org'     => [],
		'contact' => [],
	];
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT m.meta_key AS k, m.meta_value AS id, MAX(d.meta_value) AS last
		FROM {$wpdb->postmeta} m
		JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'ci_touchpoint' AND p.post_status = 'publish'
		JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = 'cic_tp_date'
		WHERE m.meta_key IN ( 'cic_tp_org', 'cic_tp_contact' )
		GROUP BY m.meta_key, m.meta_value"
	);
	foreach ( (array) $rows as $r ) {
		$out[ 'cic_tp_org' === $r->k ? 'org' : 'contact' ][ (int) $r->id ] = (string) $r->last;
	}
	return $out;
}

/** The ID a delete is logged against: the Organization, or else the Contact. */
function cic_tp_subject( int $id, string $prefix ): int {
	$org = (int) get_post_meta( $id, $prefix . 'org', true );
	return $org ? $org : (int) get_post_meta( $id, $prefix . 'contact', true );
}

/**
 * Deletes a touchpoint for good, a staff action from the panel, then logs it (touchpoint_deleted, "{Kind}, {Y-m-d}")
 * against its Organization or else its Contact, as $by. Nothing is logged when WordPress couldn't delete it.
 *
 * @return true|WP_Error cic_rel_missing for anything not a touchpoint; cic_rel_not_deleted (500) when the delete failed.
 */
function cic_tp_delete( int $id, int $by ) {
	if ( 'ci_touchpoint' !== get_post_type( $id ) ) {
		return new WP_Error( 'cic_rel_missing', 'That record isn’t there any more.' );
	}
	$kind    = (string) get_post_meta( $id, 'cic_tp_kind', true );
	$detail  = ( CIC_TP_KINDS[ $kind ] ?? CIC_TP_KINDS['other'] ) . ', ' . get_post_meta( $id, 'cic_tp_date', true );
	$subject = cic_tp_subject( $id, 'cic_tp_' );
	if ( ! wp_delete_post( $id, true ) ) {
		return cic_tp_not_deleted();
	}
	cic_log( 'touchpoint_deleted', $subject, $detail, $by );
	return true;
}

/**
 * Deletes a note for good, a staff action from the panel, then logs it (note_deleted, no detail) against its
 * Organization or else its Contact, as $by. Nothing is logged when WordPress couldn't delete it.
 *
 * @return true|WP_Error cic_rel_missing for anything not a note; cic_rel_not_deleted (500) when the delete failed.
 */
function cic_note_delete( int $id, int $by ) {
	if ( 'ci_rel_note' !== get_post_type( $id ) ) {
		return new WP_Error( 'cic_rel_missing', 'That record isn’t there any more.' );
	}
	$subject = cic_tp_subject( $id, 'cic_note_' );
	if ( ! wp_delete_post( $id, true ) ) {
		return cic_tp_not_deleted();
	}
	cic_log( 'note_deleted', $subject, '', $by );
	return true;
}

/** The answer when WordPress didn't delete a touchpoint or note: a 500 that says to reload. */
function cic_tp_not_deleted(): WP_Error {
	return new WP_Error( 'cic_rel_not_deleted', 'That couldn’t be deleted. Reload the page and try again.', [ 'status' => 500 ] );
}

/**
 * The IDs of every touchpoint and note whose Contact is $cid, in any status; with $alone, only those about no
 * Organization (no cic_tp_org or cic_note_org).
 *
 * @return int[]
 */
function cic_tp_ids_for_contact( int $cid, bool $alone ): array {
	if ( $cid < 1 ) {
		return [];
	}
	$out   = [];
	$types = [
		'ci_touchpoint' => 'cic_tp_',
		'ci_rel_note'   => 'cic_note_',
	];
	foreach ( $types as $type => $prefix ) {
		$ids = get_posts(
			[
				'post_type'   => $type,
				'post_status' => array_keys( get_post_stati() ),
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => $prefix . 'contact', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $cid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			]
		);
		foreach ( $ids as $id ) {
			if ( ! $alone || ! (int) get_post_meta( (int) $id, $prefix . 'org', true ) ) {
				$out[] = (int) $id;
			}
		}
	}
	return $out;
}

/**
 * An Erasure of a Contact: deletes for good every touchpoint and note whose Contact is $cid, those also about an
 * Organization included (their text is about the person). Not logged one by one: the Contact's contact_erased row
 * stands for them.
 *
 * @return int How many were deleted.
 */
function cic_tp_erase_for_contact( int $cid ): int {
	$n = 0;
	foreach ( cic_tp_ids_for_contact( $cid, false ) as $id ) {
		$n += wp_delete_post( $id, true ) ? 1 : 0;
	}
	return $n;
}

/**
 * Staff deleting a Contact for good (not moving it to the Trash, and not an Erasure, which has already deleted them all
 * with cic_tp_erase_for_contact()): deletes for good the touchpoints and notes about that Contact alone, which nothing
 * could find once it is gone. Those also about an Organization stay as that Organization's record, naming "a deleted
 * Contact". Not logged one by one: the Contact's contact_deleted row stands for them.
 */
function cic_tp_contact_deleting( int $id ): void {
	if ( 'ci_contact' !== get_post_type( $id ) || 'auto-draft' === get_post_status( $id ) || ! empty( $GLOBALS['cic_contact_erasing'] ) ) {
		return;
	}
	foreach ( cic_tp_ids_for_contact( $id, true ) as $tp ) {
		wp_delete_post( $tp, true );
	}
}
add_action( 'before_delete_post', 'cic_tp_contact_deleting' );
