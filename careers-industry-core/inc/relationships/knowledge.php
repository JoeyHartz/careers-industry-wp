<?php
/**
 * Relationships: staff knowledge pages, the School's how-tos, policies and Event wrap-ups, each linked to any number of
 * Events, Expos and Organizations. Staff-only.
 *
 * A knowledge page (ci_knowledge) is always private: its title is the post title, its text the post content (kept as
 * written; the light formatting is drawn only in the browser), the staff member who made it the author. Its kind
 * (cic_kp_kind) and last editor (cic_kp_by) are post meta, and each link is its own row of cic_kp_event (an Event's post
 * ID), cic_kp_expo (an Expo's row ID) or cic_kp_org (an Organization's post ID), so one meta query finds the pages about
 * a record. "Updated" is post_modified: every save writes the post. The post type is registered as ci_task is, with no
 * screens of its own, so nothing about it is in /wp/v2, search, feeds or sitemaps, and only people with Manage
 * relationships (cic_contact_grant_cap()) hold its capability. Staff read and write pages on the Relationships page's
 * Knowledge tab, through the ci/v1/rel/knowledge routes (rest.php); the Event edit screen's Knowledge pages box and the
 * Expo screen's Knowledge pages section list the pages about that record, for staff only. Nothing deletes a page but a
 * staff member (cic_kp_delete(), logged): deleting a linked Event, Expo or Organization, or a staff account, leaves the
 * page, which shows the link as gone. Pages are never in a privacy export or erased by email: they are the School's
 * record, about no one.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The kinds of knowledge page, in the order the segments and the Kind select list them. */
const CIC_KP_KINDS = [
	'howto'  => 'How-to',
	'policy' => 'Policy',
	'wrapup' => 'Event wrap-up',
];

/** The links a page can have: the field the routes send => the end of its meta key (cic_kp_{…}). */
const CIC_KP_LINKS = [
	'events' => 'event',
	'expos'  => 'expo',
	'orgs'   => 'org',
];

/** The post type ci_knowledge: never public, no screens, only for people with Manage relationships. */
function cic_kp_register(): void {
	$caps = [];
	foreach ( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts', 'read' ] as $k ) {
		$caps[ $k ] = 'cic_manage_relationships';
	}
	register_post_type(
		'ci_knowledge',
		[
			'labels'              => [
				'name'          => 'Knowledge pages',
				'singular_name' => 'Knowledge page',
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
			'supports'            => [ 'title', 'editor', 'author' ],
			'delete_with_user'    => false,
			'can_export'          => false,
			'map_meta_cap'        => true,
			'capability_type'     => [ 'cic_knowledge', 'cic_knowledges' ],
			'capabilities'        => $caps,
		]
	);
}
add_action( 'init', 'cic_kp_register' );

/**
 * A list of record IDs as sent: an array of IDs, or a comma-separated string. Each must be a whole number above 0 (an
 * int, or a string of digits once trimmed); anything else is dropped, and so is a repeat. Stops at $max + 1 IDs, so a
 * caller can tell the list was too long without reading a huge one to its end (Ruling 14). Pure.
 *
 * @return int[] In the order sent.
 */
function cic_kp_ids( $v, int $max ): array {
	$list = is_array( $v ) ? $v : ( is_string( $v ) || is_int( $v ) ? explode( ',', (string) $v ) : [] );
	$out  = [];
	foreach ( $list as $x ) {
		$s = is_int( $x ) ? (string) $x : ( is_string( $x ) ? trim( $x ) : '' );
		if ( '' === $s || ! ctype_digit( $s ) || (int) $s < 1 ) {
			continue;
		}
		$out[ (int) $s ] = true;
		if ( count( $out ) > $max ) {
			break;
		}
	}
	return array_keys( $out );
}

/**
 * Cleans a page's fields, as the routes send them (title, kind, text, and the lists events, expos and orgs, each an array
 * of IDs or a comma-separated string). With $create every field is cleaned, an absent one as empty; otherwise only the
 * keys present. The title is kept as written (cic_tp_text()), cut to 200, and required; the kind a key of CIC_KP_KINDS;
 * the text kept as written and refused, not cut, over 50,000 characters (Ruling 4); each list through cic_kp_ids(), at
 * most 50. Pure.
 *
 * @return array [ $fields, $errors ]: $fields with title, kind, text, events, expos and orgs as given; $errors keyed
 *               title, kind, text, events, expos, orgs.
 */
function cic_kp_clean( array $in, bool $create ): array {
	$fields = [];
	$errors = [];
	$str    = fn( string $k ): string => is_scalar( $in[ $k ] ?? '' ) ? (string) ( $in[ $k ] ?? '' ) : '';
	if ( $create || array_key_exists( 'title', $in ) ) {
		$fields['title'] = cic_tp_text( $str( 'title' ), 200 );
		if ( '' === $fields['title'] ) {
			$errors['title'] = 'Title: give the page a title.';
		}
	}
	if ( $create || array_key_exists( 'kind', $in ) ) {
		$fields['kind'] = $str( 'kind' );
		if ( ! isset( CIC_KP_KINDS[ $fields['kind'] ] ) ) {
			$errors['kind'] = 'Kind: choose How-to, Policy or Event wrap-up.';
			$fields['kind'] = '';
		}
	}
	if ( $create || array_key_exists( 'text', $in ) ) {
		$fields['text'] = cic_tp_text( $str( 'text' ), 50001 );
		if ( mb_strlen( $fields['text'] ) > 50000 ) {
			$errors['text'] = 'Text: keep it under 50,000 characters.';
			$fields['text'] = mb_substr( $fields['text'], 0, 50000 );
		}
	}
	foreach ( [
		'events' => 'Events',
		'expos'  => 'Expos',
		'orgs'   => 'Organizations',
	] as $k => $label ) {
		if ( $create || array_key_exists( $k, $in ) ) {
			$fields[ $k ] = cic_kp_ids( $in[ $k ] ?? [], 50 );
			if ( count( $fields[ $k ] ) > 50 ) {
				$errors[ $k ] = $label . ': choose at most 50.';
				$fields[ $k ] = array_slice( $fields[ $k ], 0, 50 );
			}
		}
	}
	return [ $fields, $errors ];
}

/** Rows ordered as every list shows them: newest at first, then title (ignoring case), then ID. Pure. */
function cic_kp_sort( array $rows ): array {
	usort( $rows, fn( $a, $b ) => [ $b['at'], mb_strtolower( $a['title'] ), $a['id'] ] <=> [ $a['at'], mb_strtolower( $b['title'] ), $b['id'] ] );
	return $rows;
}

/** Whether $id is a knowledge page: a ci_knowledge post not in the Trash. */
function cic_kp_is( int $id ): bool {
	return $id > 0 && 'ci_knowledge' === get_post_type( $id ) && 'trash' !== get_post_status( $id );
}

/** Who last saved a page, as the rows name them: the account's display name, or "a former staff member" when the account is gone or no longer has Manage relationships. */
function cic_kp_by_name( int $uid ): string {
	$u = $uid ? get_userdata( $uid ) : false;
	return $u && cic_rel_can( $uid ) ? (string) $u->display_name : 'a former staff member';
}

/**
 * The Events a page can link to (Ruling 7): every ci_event not in the Trash or an auto-draft, newest start first (those
 * with no start last), then title; at most 500.
 *
 * @return array [ [ 'id' => int, 'title' => string, 'date' => Y-m-d in cic_ev_tz(), or '' ] ]
 */
function cic_kp_events(): array {
	$posts = get_posts(
		[
			'post_type'              => 'ci_event',
			'post_status'            => array_values( array_diff( array_keys( get_post_stati() ), [ 'trash', 'auto-draft' ] ) ),
			'numberposts'            => -1,
			'update_post_term_cache' => false,
		]
	);
	$out   = [];
	foreach ( $posts as $p ) {
		$start = (int) get_post_meta( $p->ID, 'cic_ev_start', true );
		$out[] = [
			'id'    => (int) $p->ID,
			'title' => (string) $p->post_title,
			'date'  => $start ? wp_date( 'Y-m-d', $start, cic_ev_tz() ) : '',
			'start' => $start,
		];
	}
	usort( $out, fn( $a, $b ) => [ 0 === $a['start'], -$a['start'], $a['title'], $a['id'] ] <=> [ 0 === $b['start'], -$b['start'], $b['title'], $b['id'] ] );
	return array_map(
		function ( $e ) {
			unset( $e['start'] );
			return $e;
		},
		array_slice( $out, 0, 500 )
	);
}

/**
 * The Expos a page can link to (Ruling 17): every Expo cic_expo_all() returns, newest start first, then ID. A Cancelled
 * Expo is listed too, its title followed by " (cancelled)", so Add a page from its screen opens with it chosen and a link
 * to it taken off a page can be added back.
 *
 * @return array [ [ 'id' => int, 'title' => string, 'date' => Y-m-d of its start in cic_ev_tz(), or '' ] ]
 */
function cic_kp_expos(): array {
	$out = [];
	foreach ( cic_expo_all() as $e ) {
		$out[] = [
			'id'    => (int) $e['id'],
			'title' => (string) $e['title'] . ( 'cancelled' === $e['status'] ? ' (cancelled)' : '' ),
			'date'  => $e['start_ts'] ? wp_date( 'Y-m-d', (int) $e['start_ts'], cic_ev_tz() ) : '',
			'start' => (int) $e['start_ts'],
		];
	}
	usort( $out, fn( $a, $b ) => [ -$a['start'], $a['id'] ] <=> [ -$b['start'], $b['id'] ] );
	return array_map(
		function ( $e ) {
			unset( $e['start'] );
			return $e;
		},
		$out
	);
}

/**
 * Whether the links in $fields (from cic_kp_clean()) can be saved on page $id (0 for a new page). Only a link that isn't
 * already stored is checked: an Event must be a ci_event and an Organization a ci_org, not in the Trash (cic_rel_is()),
 * and an Expo a row cic_expo_get() finds. A link already stored is kept as it is, so a page about an Event since trashed
 * or deleted can still be edited.
 *
 * @return true|WP_Error cic_rel_missing (404) for a new link to a record that isn't there.
 */
function cic_kp_links_ok( array $fields, int $id ) {
	foreach ( CIC_KP_LINKS as $k => $meta ) {
		if ( ! isset( $fields[ $k ] ) ) {
			continue;
		}
		$stored = $id ? array_map( 'intval', (array) get_post_meta( $id, 'cic_kp_' . $meta ) ) : [];
		foreach ( array_diff( $fields[ $k ], $stored ) as $new ) {
			$ok = 'expo' === $meta ? null !== cic_expo_get( (int) $new ) : cic_rel_is( (int) $new, 'event' === $meta ? 'ci_event' : 'ci_org' );
			if ( ! $ok ) {
				return cic_rel_missing();
			}
		}
	}
	return true;
}

/** Writes each link list present in $fields on page $id: the meta key's rows go, then one row per ID, in order (Ruling 3). */
function cic_kp_set_links( int $id, array $fields ): void {
	foreach ( CIC_KP_LINKS as $k => $meta ) {
		if ( ! isset( $fields[ $k ] ) ) {
			continue;
		}
		delete_post_meta( $id, 'cic_kp_' . $meta );
		foreach ( $fields[ $k ] as $v ) {
			add_post_meta( $id, 'cic_kp_' . $meta, (int) $v );
		}
	}
}

/**
 * Adds a page: $in as the routes send it; $by the staff member making it, its author and first editor. Saved private
 * (Ruling 2) through cic_tp_insert(), so kses doesn't strip or re-encode the title or text.
 *
 * @return int|WP_Error The page's ID; cic_invalid (400) with the fields; cic_rel_missing (404) for a link to a record
 *                      that isn't there.
 */
function cic_kp_add( array $in, int $by ) {
	[ $fields, $errors ] = cic_kp_clean( $in, true );
	if ( $errors ) {
		return cic_bad( 'Not saved. Check the fields marked below.', $errors );
	}
	$ok = cic_kp_links_ok( $fields, 0 );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	$id = cic_tp_insert(
		[
			'post_type'    => 'ci_knowledge',
			'post_status'  => 'private',
			'post_author'  => $by,
			'post_title'   => wp_slash( $fields['title'] ),
			'post_content' => wp_slash( $fields['text'] ),
			'meta_input'   => [
				'cic_kp_kind' => $fields['kind'],
				'cic_kp_by'   => $by,
			],
		]
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	cic_kp_set_links( (int) $id, $fields );
	return (int) $id;
}

/**
 * Changes a page: each key of $in present changes (title, kind, text, events, expos, orgs; an empty list removes its
 * links). Only a link that isn't already stored is checked (cic_kp_links_ok()). The post is written every time, even
 * with nothing but links changing, so post_modified is the last save (Ruling 6), and $by becomes the last editor.
 * $rev is the version the form was opened at (cic_kp_row()'s rev): when someone saved since, nothing is written, so two
 * staff editing one page never silently write over each other. Checked and written under one lock per page.
 *
 * @return int|WP_Error The page's ID; cic_rel_missing (404) for anything not a page or a new link to a record that isn't
 *                      there; cic_invalid (400) with the fields; cic_rel_changed (409) when someone saved it since $rev.
 */
function cic_kp_update( int $id, array $in, int $by, ?int $rev = null ) {
	if ( ! cic_kp_is( $id ) ) {
		return cic_rel_missing();
	}
	[ $fields, $errors ] = cic_kp_clean( $in, false );
	if ( $errors ) {
		return cic_bad( 'Not saved. Check the fields marked below.', $errors );
	}
	$ok = cic_kp_links_ok( $fields, $id );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	$lock = 'kp_' . $id;
	if ( ! cic_lock( $lock, 5 ) ) {
		return new WP_Error( 'cic_rel_busy', 'Not saved: someone else is saving this page. Try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		if ( null !== $rev && $rev !== (int) get_post_meta( $id, 'cic_kp_rev', true ) ) {
			return new WP_Error( 'cic_rel_changed', 'Not saved: someone else saved this page while you were editing. Copy what you typed, then reload to see their version.', [ 'status' => 409 ] );
		}
		$post = [];
		if ( isset( $fields['title'] ) ) {
			$post['post_title'] = wp_slash( $fields['title'] );
		}
		if ( isset( $fields['text'] ) ) {
			$post['post_content'] = wp_slash( $fields['text'] );
		}
		$done = cic_tp_insert( [ 'ID' => $id ] + $post );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		if ( isset( $fields['kind'] ) ) {
			update_post_meta( $id, 'cic_kp_kind', $fields['kind'] );
		}
		cic_kp_set_links( $id, $fields );
		update_post_meta( $id, 'cic_kp_by', $by );
		update_post_meta( $id, 'cic_kp_rev', (int) get_post_meta( $id, 'cic_kp_rev', true ) + 1 );
	} finally {
		cic_unlock( $lock );
	}
	return $id;
}

/**
 * Deletes a page for good, a staff action from the tab, then logs it (knowledge_deleted, its title) with subject 0 (Ruling
 * 13), as $by. Nothing is logged when WordPress couldn't delete it.
 *
 * @return true|WP_Error cic_rel_missing (404) for anything not a page; cic_rel_not_deleted (500) when the delete failed.
 */
function cic_kp_delete( int $id, int $by ) {
	if ( ! cic_kp_is( $id ) ) {
		return cic_rel_missing();
	}
	$title = (string) get_post_field( 'post_title', $id );
	if ( ! wp_delete_post( $id, true ) ) {
		return cic_tp_not_deleted();
	}
	cic_log( 'knowledge_deleted', 0, $title, $by );
	return true;
}

/**
 * A page as the tab and the list route show it (an empty array for anything not a page). Links in the order chosen; a
 * linked Event or Organization that is gone or in the Trash, or an Expo cic_expo_get() no longer finds, keeps its entry
 * with an empty title or name and gone true. at is the day of the last save (Y-m-d, site time, from post_modified).
 *
 * @return array { id, title, kind, text, events: [ { id, title, date } ], expos: [ { id, title, date } ],
 *               orgs: [ { id, name } ], at, by }
 */
function cic_kp_row( int $id ): array {
	if ( ! cic_kp_is( $id ) ) {
		return [];
	}
	$p    = get_post( $id );
	$ids  = fn( string $k ): array => array_map( 'intval', (array) get_post_meta( $id, 'cic_kp_' . $k ) );
	$date = fn( int $ts ): string => $ts ? wp_date( 'Y-m-d', $ts, cic_ev_tz() ) : '';
	$gone = fn( int $x, array $empty ): array => [ 'id' => $x ] + $empty + [ 'gone' => true ];
	return [
		'id'     => $id,
		'title'  => (string) $p->post_title,
		'kind'   => (string) get_post_meta( $id, 'cic_kp_kind', true ),
		'text'   => (string) $p->post_content,
		'events' => array_map(
			fn( $e ) => cic_rel_is( $e, 'ci_event' ) ? [
				'id'    => $e,
				'title' => cic_ptitle( $e ),
				'date'  => $date( (int) get_post_meta( $e, 'cic_ev_start', true ) ),
			] : $gone(
				$e,
				[
					'title' => '',
					'date'  => '',
				]
			),
			$ids( 'event' )
		),
		'expos'  => array_map(
			function ( $x ) use ( $date, $gone ) {
				$ex = cic_expo_get( $x );
				return $ex ? [
					'id'    => $x,
					'title' => (string) $ex['title'],
					'date'  => $date( (int) $ex['start_ts'] ),
				] : $gone(
					$x,
					[
						'title' => '',
						'date'  => '',
					]
				);
			},
			$ids( 'expo' )
		),
		'orgs'   => array_map(
			fn( $o ) => cic_rel_is( $o, 'ci_org' ) ? [
				'id'   => $o,
				'name' => cic_ptitle( $o ),
			] : $gone( $o, [ 'name' => '' ] ),
			$ids( 'org' )
		),
		'at'     => substr( (string) $p->post_modified, 0, 10 ),
		'rev'    => (int) get_post_meta( $id, 'cic_kp_rev', true ), // the version a form sends back (cic_kp_update())
		'by'     => cic_kp_by_name( (int) get_post_meta( $id, 'cic_kp_by', true ) ),
	];
}

/**
 * Every page as rows (cic_kp_row()), newest at first, then title, then ID; no paging. The pages and their meta are read
 * at once, and so are the Events and Organizations they link to.
 */
function cic_kp_list(): array {
	$ids = array_map(
		'intval',
		get_posts(
			[
				'post_type'   => 'ci_knowledge',
				'post_status' => 'private',
				'numberposts' => -1,
				'fields'      => 'ids',
			]
		)
	);
	if ( ! $ids ) {
		return [];
	}
	_prime_post_caches( $ids, false, false );
	update_meta_cache( 'post', $ids );
	$linked = [];
	foreach ( $ids as $id ) {
		$linked = array_merge( $linked, (array) get_post_meta( $id, 'cic_kp_event' ), (array) get_post_meta( $id, 'cic_kp_org' ) );
	}
	if ( $linked ) {
		_prime_post_caches( array_values( array_unique( array_map( 'intval', $linked ) ) ), false, true );
	}
	return cic_kp_sort( array_values( array_filter( array_map( 'cic_kp_row', $ids ) ) ) );
}

/**
 * The pages linked to one record, as short rows, newest at first, then title, then ID: $kind event, expo or org, $id its
 * ID. One meta query on cic_kp_{kind}. For the Organization panel's fold and the Event and Expo lists.
 *
 * @return array [ [ 'id' => int, 'title' => string, 'kind' => string, 'at' => Y-m-d, 'by' => string ] ]
 */
function cic_kp_for( string $kind, int $id ): array {
	if ( ! in_array( $kind, CIC_KP_LINKS, true ) || $id < 1 ) {
		return [];
	}
	$ids = array_map(
		'intval',
		get_posts(
			[
				'post_type'   => 'ci_knowledge',
				'post_status' => 'private',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_query'  => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					[
						'key'   => 'cic_kp_' . $kind,
						'value' => $id,
					],
				],
			]
		)
	);
	if ( ! $ids ) {
		return [];
	}
	_prime_post_caches( $ids, false, false );
	update_meta_cache( 'post', $ids );
	$out = [];
	foreach ( $ids as $pid ) {
		$p     = get_post( $pid );
		$out[] = [
			'id'    => $pid,
			'title' => (string) $p->post_title,
			'kind'  => (string) get_post_meta( $pid, 'cic_kp_kind', true ),
			'at'    => substr( (string) $p->post_modified, 0, 10 ),
			'by'    => cic_kp_by_name( (int) get_post_meta( $pid, 'cic_kp_by', true ) ),
		];
	}
	return cic_kp_sort( $out );
}

/**
 * The pages about an Event or Expo ($kind event or expo, $id its ID), as the Event box and the Expo section show them: a
 * list of the titles, newest Updated first, each a link to the page on the Knowledge tab (#kn-{id}); or "No knowledge
 * pages about this Event yet." (or Expo); then, unless $add is false, "Add a page" (&kp_event= or &kp_expo=, the tab's
 * own names, as My tasks keeps &event and &expo for its filter), which opens the tab's form with this record linked.
 * Every title and address is escaped. A title is kept as written, so it is escaped with htmlspecialchars() encoding
 * every &: esc_html() leaves an entity typed into a title (&amp;) as it is, and the box would show "&" instead of "&amp;".
 */
function cic_kp_box_list( string $kind, int $id, bool $add = true ): string {
	$pages = cic_kp_for( $kind, $id );
	$out   = '';
	if ( $pages ) {
		$out .= '<ul>';
		foreach ( $pages as $p ) {
			$out .= '<li><a href="' . esc_url( admin_url( 'admin.php?page=cic-relationships&tab=knowledge#kn-' . $p['id'] ) ) . '">' . htmlspecialchars( $p['title'], ENT_QUOTES, 'UTF-8', true ) . '</a></li>';
		}
		$out .= '</ul>';
	} else {
		$out .= '<p>' . esc_html( 'No knowledge pages about this ' . ( 'event' === $kind ? 'Event' : 'Expo' ) . ' yet.' ) . '</p>';
	}
	if ( ! $add ) {
		return $out;
	}
	return $out . '<p><a href="' . esc_url( admin_url( 'admin.php?page=cic-relationships&tab=knowledge&kp_' . $kind . '=' . $id ) ) . '">Add a page</a></p>';
}

/**
 * The Knowledge pages box on the Event edit screen (box cic-knowledge, side), for people with Manage relationships
 * only: cic_rel_can() is false for everyone while the module is switched off, so the box isn't added then either.
 */
function cic_kp_event_box_add() {
	if ( ! cic_rel_can() ) {
		return;
	}
	add_meta_box( 'cic-knowledge', 'Knowledge pages', 'cic_kp_event_box', 'ci_event', 'side', 'default' );
}
add_action( 'add_meta_boxes_ci_event', 'cic_kp_event_box_add' );

/**
 * What the Knowledge pages box shows: the Event's pages (cic_kp_box_list()). Draws nothing without Manage relationships.
 * A new Event (Events › Add New, still an auto-draft) gets no Add a page: the Knowledge tab's pickers don't list it yet.
 */
function cic_kp_event_box( WP_Post $post ) {
	if ( ! cic_rel_can() ) {
		return;
	}
	echo cic_kp_box_list( 'event', (int) $post->ID, 'auto-draft' !== $post->post_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cic_kp_box_list()
}

/**
 * The Knowledge pages section of an Expo's screen, after People who took part: the Expo's pages (cic_kp_box_list()),
 * cancelled or not. Nothing without Manage relationships, or while the module is switched off (cic_rel_can()).
 */
function cic_kp_expo_section( array $e ) {
	if ( ! cic_rel_can() ) {
		return;
	}
	echo '<h3 style="margin-top:28px" id="expo-knowledge-h">Knowledge pages</h3><div id="expo-knowledge">';
	echo cic_kp_box_list( 'expo', (int) $e['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cic_kp_box_list()
	echo '</div>';
}
