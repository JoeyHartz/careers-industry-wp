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
		return substr( trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ), 0, 80 );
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
		}
	},
	20, // after the Details box's fields are stored (collections.php, 10)
	2
);
