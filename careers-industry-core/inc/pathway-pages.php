<?php
/**
 * Pathway and Industry pages. A Pathway (ci_pathway) or Industry (ci_industry) has a page when it is published and
 * staff have turned on "Show its page": cic_pp_has_page() is the one test everything public depends on (the page,
 * links to it, the sitemap). Until then it is a name and a tick box on the Pathways page.
 *
 * Its address is <the Pathways page>/<slug>/ for a Pathway and <the Pathways page>/industries/<slug>/ for an Industry.
 * The slug is a field of its own ("Page address", ci_slug), not WordPress's: these types are private and have no slug
 * box. It is set once from the name, never follows a rename, and when staff change it the old one redirects
 * (ci_old_slugs). ci_slug_set is the address as last settled, so a change can be told from what was typed.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_PP_TYPES = [
	'ci_pathway'  => 'pathways',
	'ci_industry' => 'industries',
];

/**
 * The last part of a page's address: what was typed, cleaned to lower-case letters, digits and hyphens; the name when
 * nothing usable was typed; "page" when that gives nothing either. One that is taken or reserved gets -2, -3…
 */
function cic_pp_slug( string $wanted, string $fallback, array $taken, array $reserved ): string {
	$clean = function ( string $s ): string {
		if ( function_exists( 'remove_accents' ) ) {
			$s = remove_accents( $s );
		}
		return trim( substr( trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ), 0, 80 ), '-' ); // trimmed again after the cut, which can end on a hyphen
	};
	$base  = $clean( $wanted );
	if ( '' === $base ) {
		$base = $clean( $fallback );
	}
	if ( '' === $base ) {
		$base = 'page';
	}
	$no   = array_map( 'strval', array_merge( $taken, $reserved ) );
	$slug = $base;
	for ( $n = 2; in_array( $slug, $no, true ); $n++ ) {
		$slug = $base . '-' . $n;
	}
	return $slug;
}

/** Published, with "Show its page" on and an address: the one test for anything public about its page. */
function cic_pp_has_page( int $id ): bool {
	$p = get_post( $id );
	return $p && isset( CIC_PP_TYPES[ $p->post_type ] ) && 'publish' === $p->post_status && get_post_meta( $id, 'ci_page', true ) && '' !== (string) get_post_meta( $id, 'ci_slug_set', true );
}

/** The Pathways page the pages live under: [ page ID, path ], or null when there is none published. */
function cic_pp_base(): ?array {
	$ids = (array) get_option( 'ci_pages', [] );
	$id  = (int) ( $ids['pathways'] ?? 0 );
	if ( ! $id || get_post_status( $id ) !== 'publish' ) {
		return null;
	}
	$path = get_page_uri( $id );
	return $path ? [ $id, $path ] : null;
}

/** Where a Pathway's or Industry's page would be, whether or not it is shown ('' with no address or no Pathways page). */
function cic_pp_address( int $id ): string {
	$p    = get_post( $id );
	$base = cic_pp_base();
	$slug = (string) get_post_meta( $id, 'ci_slug_set', true );
	if ( ! $p || ! $base || '' === $slug || ! isset( CIC_PP_TYPES[ $p->post_type ] ) ) {
		return '';
	}
	return home_url( user_trailingslashit( '/' . $base[1] . '/' . ( 'ci_industry' === $p->post_type ? 'industries/' : '' ) . $slug ) );
}

/** The page's address when it has a page, else ''. */
function cic_pp_url( int $id ): string {
	return cic_pp_has_page( $id ) ? cic_pp_address( $id ) : '';
}

/**
 * Settle a Pathway's or Industry's address after a save: what was typed (ci_slug) becomes a valid address of its own.
 * Nothing typed: the name's, once the page is shown; before that it has none; and one it already has is kept while the
 * page is off. A changed address leaves the old one in ci_old_slugs, and takes itself out of anyone else's.
 */
function cic_pp_settle( int $id ): void {
	$p = get_post( $id );
	if ( ! $p || ! isset( CIC_PP_TYPES[ $p->post_type ] ) || 'trash' === $p->post_status || 'auto-draft' === $p->post_status ) {
		return;
	}
	$typed = trim( (string) get_post_meta( $id, 'ci_slug', true ) );
	$was   = (string) get_post_meta( $id, 'ci_slug_set', true );
	$on    = (bool) get_post_meta( $id, 'ci_page', true );
	if ( '' === $typed && ! $on ) {
		if ( '' !== $was ) {
			update_post_meta( $id, 'ci_slug', $was );
		}
		return;
	}
	$others = get_posts(
		[
			'post_type'        => $p->post_type,
			'post_status'      => [ 'publish', 'future', 'draft', 'pending', 'private' ],
			'numberposts'      => -1,
			'fields'           => 'ids',
			'post__not_in'     => [ $id ],
			'suppress_filters' => true,
		]
	);
	$taken  = [];
	foreach ( $others as $oid ) {
		$taken[] = (string) get_post_meta( $oid, 'ci_slug_set', true );
	}
	$slug = cic_pp_slug( $typed, cic_pathway_name( $p->post_title ), array_filter( $taken ), 'ci_pathway' === $p->post_type ? [ 'industries' ] : [] );
	update_post_meta( $id, 'ci_slug', $slug );
	if ( $slug === $was ) {
		return;
	}
	update_post_meta( $id, 'ci_slug_set', $slug );
	$old = array_values( array_diff( array_map( 'strval', (array) ( get_post_meta( $id, 'ci_old_slugs', true ) ?: [] ) ), [ $slug ] ) );
	if ( '' !== $was ) {
		$old[] = $was;
	}
	update_post_meta( $id, 'ci_old_slugs', array_values( array_unique( $old ) ) );
	foreach ( $others as $oid ) { // an address someone has now is no longer anyone's old one
		$theirs = array_map( 'strval', (array) ( get_post_meta( $oid, 'ci_old_slugs', true ) ?: [] ) );
		if ( in_array( $slug, $theirs, true ) ) {
			update_post_meta( $oid, 'ci_old_slugs', array_values( array_diff( $theirs, [ $slug ] ) ) );
		}
	}
}
add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( isset( CIC_PP_TYPES[ $post->post_type ] ) && ! ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			cic_pp_settle( (int) $post_id );
			cic_bust_site_data();
			cic_pp_links_changed( (int) $post_id );
		}
	},
	20, // after the Details box's fields are stored (collections.php, 10)
	2
);

/**
 * When the address people reach a page by appears, goes or changes (the switch, the address, publishing, a draft, the
 * trash), the Pathways page's saved snapshot is out of date: it is a copy of the drawn page, links and all, and would go
 * on linking to a page that is not there. ci_url_shown is the address the links last had.
 */
function cic_pp_links_changed( int $id ): void {
	$p = get_post( $id );
	if ( ! $p || ! isset( CIC_PP_TYPES[ $p->post_type ] ) ) {
		return;
	}
	$now = cic_pp_url( $id );
	if ( $now !== (string) get_post_meta( $id, 'ci_url_shown', true ) ) {
		update_post_meta( $id, 'ci_url_shown', $now );
		do_action( 'cic_snapshots_stale', [ 'pathways' ] );
	}
}
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( $new !== $old && isset( CIC_PP_TYPES[ $post->post_type ] ) ) {
			cic_pp_links_changed( (int) $post->ID ); // into or out of the trash, or a draft, without a save of the fields
		}
	},
	20,
	3
);

/* ---------- Serving the addresses ---------- */

add_filter(
	'query_vars',
	function ( $v ) {
		$v[] = 'ci_pw';  // a Pathway's address under the Pathways page
		$v[] = 'ci_ind'; // an Industry's, under <the Pathways page>/industries/ ('-' for that address alone)
		return $v;
	}
);

// The rules send the addresses to the Pathways page with the slug as ci_pw or ci_ind, as a Review Event's go to the
// Reviews page. Saved only when the page or its path changes, never on every request.
add_action(
	'init',
	function () {
		$p = cic_pp_base();
		if ( $p ) {
			$at = '^' . preg_quote( $p[1], '#' );
			add_rewrite_rule( $at . '/industries/?$', 'index.php?page_id=' . $p[0] . '&ci_ind=-', 'top' );
			add_rewrite_rule( $at . '/industries/([a-z0-9-]+)/?$', 'index.php?page_id=' . $p[0] . '&ci_ind=$matches[1]', 'top' );
			add_rewrite_rule( $at . '/([a-z0-9-]+)/?$', 'index.php?page_id=' . $p[0] . '&ci_pw=$matches[1]', 'top' );
		}
		$sig = $p ? 'v1|' . $p[0] . '|' . $p[1] : '';
		if ( get_option( 'cic_pp_rewrite' ) !== $sig ) {
			update_option( 'cic_pp_rewrite', $sig, true );
			flush_rewrite_rules( false );
			cic_bust_site_data(); // the cached site data holds each page's address under the old path
			do_action( 'cic_snapshots_stale', [ 'pathways' ] ); // and so does the Pathways page's saved snapshot
		}
	},
	22 // after the Events' and the Reviews page's rules and their flush checks (19 to 21)
);

/* A real page at the same address (e.g. /pathways/faq/) is that page, not a Pathway's or Industry's. */
add_filter(
	'request',
	function ( $qv ) {
		if ( ! isset( $qv['ci_pw'] ) && ! isset( $qv['ci_ind'] ) ) {
			return $qv;
		}
		$p = cic_pp_base();
		// The variables are an address only as the rules above set them: one of them, a plain slug, on the Pathways
		// page. Tacked onto any other address (/jobs/?ci_pw=x), or sent as a list, they are dropped, so they can
		// neither show a Pathway's page somewhere else nor make a real page "not found".
		$pw  = $qv['ci_pw'] ?? '';
		$ind = $qv['ci_ind'] ?? '';
		$ok  = $p && (int) ( $qv['page_id'] ?? 0 ) === $p[0] && is_string( $pw ) && is_string( $ind ) && ( '' === $pw ) !== ( '' === $ind )
			&& preg_match( '/^[a-z0-9-]+$/', $pw . $ind ) && ! isset( $_GET['ci_pw'] ) && ! isset( $_GET['ci_ind'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only whether the variable was tacked on
		if ( ! $ok ) {
			unset( $qv['ci_pw'], $qv['ci_ind'] );
			return $qv;
		}
		$path  = '' !== $pw ? $pw : 'industries' . ( '-' === $ind ? '' : '/' . $ind );
		$child = get_page_by_path( $p[1] . '/' . $path );
		return $child && 'publish' === $child->post_status ? [ 'page_id' => $child->ID ] : $qv;
	}
);

/**
 * Whose page an address is. $current: [ slug => ID ] of the addresses in use; $old: [ slug => ID ] of addresses that
 * were once someone's. One in use wins; an old one is found as moved; anything else is nobody's.
 */
function cic_pp_resolve( string $slug, array $current, array $old ): array {
	if ( isset( $current[ $slug ] ) ) {
		return [
			'id'    => (int) $current[ $slug ],
			'moved' => false,
		];
	}
	return [
		'id'    => (int) ( $old[ $slug ] ?? 0 ),
		'moved' => isset( $old[ $slug ] ),
	];
}

/**
 * The Pathway or Industry this request's address is for: [ kind ('pathways', 'industries' or ''), id, moved (reached by
 * an old address), preview, found, index ]. found: it has a page, or the viewer can edit that entry and it is not in
 * the trash, when preview says the page is not shown to anyone else. index: the address was /industries/ alone.
 */
function cic_pp_requested(): array {
	static $r = null;
	if ( null !== $r ) {
		return $r;
	}
	$out  = [
		'kind'    => '',
		'id'      => 0,
		'moved'   => false,
		'preview' => false,
		'found'   => false,
		'index'   => false,
	];
	$pw   = (string) get_query_var( 'ci_pw' );
	$ind  = (string) get_query_var( 'ci_ind' );
	$type = '' !== $pw ? 'ci_pathway' : ( '' !== $ind ? 'ci_industry' : '' );
	if ( '' === $type ) {
		if ( did_action( 'wp' ) ) {
			$r = $out; // the answer for this request; before the request is read, ask again later
		}
		return $out;
	}
	$out['kind'] = CIC_PP_TYPES[ $type ];
	if ( '-' === $ind && '' === $pw ) {
		$out['index'] = true;
		$r            = $out;
		return $r;
	}
	$current = [];
	$old     = [];
	foreach ( get_posts(
		[
			'post_type'        => $type,
			'post_status'      => [ 'publish', 'future', 'draft', 'pending', 'private' ],
			'numberposts'      => -1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		]
	) as $id ) {
		$slug = (string) get_post_meta( $id, 'ci_slug_set', true );
		if ( '' !== $slug ) {
			$current[ $slug ] = (int) $id;
		}
		foreach ( (array) ( get_post_meta( $id, 'ci_old_slugs', true ) ?: [] ) as $o ) {
			$old[ (string) $o ] = $old[ (string) $o ] ?? (int) $id;
		}
	}
	$hit = cic_pp_resolve( '' !== $pw ? $pw : $ind, $current, $old );
	if ( $hit['id'] ) {
		$has            = cic_pp_has_page( $hit['id'] );
		$out['id']      = $hit['id'];
		$out['moved']   = $hit['moved'];
		$out['found']   = $has || current_user_can( 'edit_post', $hit['id'] ); // the preview is for those who can edit this entry
		$out['preview'] = ! $has && $out['found'];
	}
	$r = $out;
	return $r;
}

add_action(
	'template_redirect',
	function () {
		$q = cic_pp_requested();
		if ( '' === $q['kind'] ) {
			return;
		}
		$base = cic_pp_base();
		if ( $q['index'] && $base ) { // /industries/ alone: the Industries part of the Pathways page
			wp_safe_redirect( get_permalink( $base[0] ) . '#pw-industries', 302 );
			exit;
		}
		if ( $q['moved'] && cic_pp_has_page( $q['id'] ) ) {
			wp_safe_redirect( cic_pp_url( $q['id'] ), 301 );
			exit;
		}
		if ( ! $q['found'] ) { // nobody's address, or a page not shown: the same "not found" either way
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			cic_no_store();
		} elseif ( $q['preview'] ) {
			cic_no_store(); // a staff preview is never kept by a cache
		}
	},
	1
);

/* The address is the page's own: WordPress must not send it to the Pathways page's, and its canonical link is its own. */
add_filter(
	'redirect_canonical',
	function ( $to ) {
		return (string) get_query_var( 'ci_pw' ) !== '' || (string) get_query_var( 'ci_ind' ) !== '' ? false : $to;
	}
);
add_filter(
	'get_canonical_url',
	function ( $url ) {
		$q = cic_pp_requested();
		return $q['id'] && cic_pp_has_page( $q['id'] ) ? cic_pp_url( $q['id'] ) : $url;
	}
);
add_filter(
	'document_title_parts',
	function ( $parts ) {
		$q = cic_pp_requested();
		if ( $q['id'] && $q['found'] ) {
			$parts['title'] = cic_pathway_name( get_post( $q['id'] )->post_title );
		}
		return $parts;
	}
);

/* ---------- What a page shows ---------- */

/**
 * What a Pathway and an Industry have to do with each other is their Role Titles: $roles is
 * [ [ 'pathways' => [ major => Pathway ID ], 'industries' => int[] ], … ]. For $kind 'pathways', the Industries any Role
 * Title of Pathway $id works in; for 'industries', the Pathways of any Role Title that works in Industry $id. Once each,
 * in the order first met.
 */
function cic_pp_links( array $roles, string $kind, int $id ): array {
	$out = [];
	foreach ( $roles as $r ) {
		$pathways   = array_values( array_filter( array_map( 'intval', (array) ( $r['pathways'] ?? [] ) ) ) );
		$industries = array_values( array_filter( array_map( 'intval', (array) ( $r['industries'] ?? [] ) ) ) );
		if ( 'pathways' === $kind && in_array( $id, $pathways, true ) ) {
			$out = array_merge( $out, $industries );
		} elseif ( 'industries' === $kind && in_array( $id, $industries, true ) ) {
			$out = array_merge( $out, $pathways );
		}
	}
	return array_values( array_unique( $out ) );
}

/** A list staff typed one per line: the lines that hold something, trimmed. */
function cic_pp_lines( string $text ): array {
	return array_values( array_filter( array_map( 'trim', (array) preg_split( '/\R/u', $text ) ), fn( $l ) => '' !== $l ) );
}

/** Text staff typed as paragraphs: a blank line starts a new one; a single line break is a space. */
function cic_pp_paras( string $text ): array {
	$out = [];
	foreach ( (array) preg_split( '/\R\s*\R/u', $text ) as $para ) {
		$para = trim( (string) preg_replace( '/\s+/u', ' ', (string) $para ) );
		if ( '' !== $para ) {
			$out[] = $para;
		}
	}
	return $out;
}

/**
 * What a Pathway's or Industry's page shows (the theme's inc/pathway-page.php draws it). Both: kind, id, name, url,
 * home (the Pathways page), photo ([ url, alt ] or null), crumbs [ [ label, url ], … ], preview and edit (the staff
 * bar). A Pathway: summary, work (paragraphs), skills (lines), roles [ [ major, [ [ title, level ], … ] ], … ] and
 * industries [ [ name, url ], … ]. An Industry: blurb, about (paragraphs), pathways [ [ name, url ], … ] and orgs
 * [ [ name, url ], … ]: the Partner Organizations that are published, Listed and in it. A url is '' for one with no page.
 */
function cic_pp_view( int $id ): array {
	$p     = get_post( $id );
	$kind  = CIC_PP_TYPES[ $p->post_type ];
	$base  = cic_pp_base();
	$home  = $base ? get_permalink( $base[0] ) : home_url( '/' );
	$meta  = fn( string $k ) => (string) get_post_meta( $id, 'ci_' . $k, true );
	$thumb = get_post_thumbnail_id( $id );
	$img   = $thumb ? wp_get_attachment_image_url( $thumb, 'large' ) : '';
	$v     = [
		'kind'    => $kind,
		'id'      => $id,
		'name'    => cic_pathway_name( $p->post_title ),
		'url'     => cic_pp_address( $id ),
		'home'    => $home,
		'photo'   => $img ? [ $img, (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ] : null,
		'crumbs'  => [ [ 'Home', home_url( '/' ) ], [ $base ? get_the_title( $base[0] ) : 'Pathways', $home ] ],
		'preview' => ! cic_pp_has_page( $id ),
		'edit'    => (string) get_edit_post_link( $id, 'raw' ),
	];
	$roles = [];
	foreach ( cic_q( 'ci_role' ) as $r ) {
		$at = [];
		foreach ( array_keys( CIC_MAJORS ) as $m ) {
			$at[ $m ] = (int) get_post_meta( $r->ID, 'ci_pathway_' . $m, true );
		}
		$roles[] = [
			'title'      => $r->post_title,
			'level'      => (string) get_post_meta( $r->ID, 'ci_level', true ),
			'pathways'   => $at,
			'industries' => array_map( 'intval', (array) ( get_post_meta( $r->ID, 'ci_industries', true ) ?: [] ) ),
		];
	}
	// the published ones among $ids, in the Pathways page's order, each with its page's address ('' with none)
	$named = function ( string $type, array $ids ): array {
		$out = [];
		foreach ( cic_q( $type ) as $x ) {
			if ( in_array( $x->ID, $ids, true ) ) {
				$out[] = [ 'ci_pathway' === $type ? cic_pathway_name( $x->post_title ) : $x->post_title, cic_pp_url( $x->ID ) ];
			}
		}
		return $out;
	};
	if ( 'pathways' === $kind ) {
		$v['summary'] = trim( $meta( 'summary' ) );
		$v['work']    = cic_pp_paras( $meta( 'work' ) );
		$v['skills']  = cic_pp_lines( $meta( 'skills' ) );
		$v['roles']   = [];
		foreach ( CIC_MAJORS as $m => $label ) {
			$mine = array_values( array_filter( $roles, fn( $r ) => $r['pathways'][ $m ] === $id ) );
			if ( $mine && in_array( $m, cic_majors_of( $id ), true ) ) {
				$v['roles'][] = [ $label, array_map( fn( $r ) => [ $r['title'], $r['level'] ], $mine ) ];
			}
		}
		$v['industries'] = $named( 'ci_industry', cic_pp_links( $roles, 'pathways', $id ) );
		return $v;
	}
	$v['crumbs'][] = [ 'Industries', $home . '#pw-industries' ];
	$v['blurb']    = trim( $meta( 'blurb' ) );
	$v['about']    = cic_pp_paras( $meta( 'about' ) );
	$v['pathways'] = $named( 'ci_pathway', cic_pp_links( $roles, 'industries', $id ) );
	$v['orgs']     = [];
	foreach ( cic_orgs_all() as $o ) { // by name
		if ( ! $o || 'publish' !== get_post_status( (int) $o['id'] ) ) {
			continue;
		}
		if ( cic_org_is_prospect( (int) $o['id'] ) ) { // a Prospect is never public
			continue;
		}
		$d = cic_org_details( (int) $o['id'] );
		if ( $d['listed'] && in_array( $id, $d['industries'], true ) ) {
			$v['orgs'][] = [ (string) $o['name'], cic_org_page_url( (int) $o['id'] ) ];
		}
	}
	return $v;
}

/* ---------- The sitemap, and staff's links to a page ---------- */

/* The pages that are shown are in the site's sitemap (wp-sitemap-pathways-1.xml), and only those. */
add_action(
	'init',
	function () {
		if ( ! class_exists( 'WP_Sitemaps_Provider' ) || ! function_exists( 'wp_register_sitemap_provider' ) ) {
			return;
		}
		$provider = new class() extends WP_Sitemaps_Provider {
			public function __construct() {
				$this->name        = 'pathways';
				$this->object_type = 'pathways';
			}
			public function get_url_list( $page_num, $object_subtype = '' ) {
				$out = [];
				if ( 1 !== (int) $page_num ) {
					return $out;
				}
				foreach ( array_keys( CIC_PP_TYPES ) as $type ) {
					foreach ( cic_q( $type ) as $p ) {
						if ( cic_pp_has_page( $p->ID ) ) {
							$out[] = [
								'loc'     => cic_pp_url( $p->ID ),
								'lastmod' => wp_date( DATE_W3C, (int) get_post_modified_time( 'U', true, $p ) ),
							];
						}
					}
				}
				return $out;
			}
			public function get_max_num_pages( $object_subtype = '' ) {
				return $this->get_url_list( 1 ) ? 1 : 0;
			}
		};
		wp_register_sitemap_provider( 'pathways', $provider );
	}
);

/** For staff: [ label, address ] of a Pathway's or Industry's page ("View page"), or of its preview while it is off; null before it has an address. */
function cic_pp_staff_link( int $id ): ?array {
	$at = cic_pp_address( $id );
	if ( '' === $at || 'trash' === get_post_status( $id ) ) {
		return null;
	}
	return cic_pp_has_page( $id ) ? [ 'View page', $at ] : [ 'Preview page', $at ];
}
add_action(
	'edit_form_after_title',
	function ( $post ) {
		$link = isset( CIC_PP_TYPES[ $post->post_type ] ) ? cic_pp_staff_link( (int) $post->ID ) : null;
		if ( ! $link ) {
			return;
		}
		echo '<p class="cic-pp-link" style="margin:10px 0 0">' . ( 'View page' === $link[0]
			? 'Page: <a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[1] ) . '</a>'
			: 'The page is not shown yet. <a href="' . esc_url( $link[1] ) . '">Preview the page</a>' ) . '</p>';
	}
);
add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		$link = isset( CIC_PP_TYPES[ $post->post_type ] ) ? cic_pp_staff_link( (int) $post->ID ) : null;
		if ( $link ) {
			$actions['cic_page'] = '<a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a>';
		}
		return $actions;
	},
	10,
	2
);
