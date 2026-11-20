<?php
/**
 * The Search snippet (1.46.0): the only text search results and link previews show for a page (the meta description;
 * ci_meta_description() in setup.php). The page's intro and excerpt never stand in for it, so a page can't be published
 * without one, and the Pages list shows which pages lack one. It is the page meta _ci_snippet (CI_SNIPPET_META,
 * registered in sections.php), edited in the editor's Search snippet panel (assets/js/editor.js).
 *
 * @package careers-industry
 */

defined( 'ABSPATH' ) || exit;

/** A page's Search snippet, trimmed ('' when it has none). */
function ci_snippet( $post_id ) {
	return trim( (string) get_post_meta( (int) $post_id, CI_SNIPPET_META, true ) );
}

/**
 * Publishing a page, or saving a published one, needs a Search snippet. Drafts can be saved without. The filter
 * ci_snippet_required can turn the check off (the e2e site does, except for the requests that test it).
 */
add_filter(
	'rest_pre_insert_page',
	function ( $prepared, $request ) {
		if ( ! apply_filters( 'ci_snippet_required', true ) ) {
			return $prepared;
		}
		$id     = (int) ( $prepared->ID ?? 0 );
		$status = $prepared->post_status ?? ( $id ? get_post_status( $id ) : 'draft' );
		if ( ! in_array( $status, [ 'publish', 'future' ], true ) ) {
			return $prepared;
		}
		$meta = $request['meta'];
		$snip = is_array( $meta ) && array_key_exists( CI_SNIPPET_META, $meta ) ? trim( (string) $meta[ CI_SNIPPET_META ] ) : ( $id ? ci_snippet( $id ) : '' );
		if ( '' === $snip ) {
			return new WP_Error( 'ci_snippet_required', 'Add a search snippet (in the page’s settings) before publishing: it’s what search results and link previews show.', [ 'status' => 400 ] );
		}
		return $prepared;
	},
	10,
	2
);

/**
 * Once, on upgrading to 1.46.0: each page with an excerpt and no Search snippet gets its excerpt as its snippet, so
 * search results keep showing what they did. Pages with neither are left for staff (the Pages list marks them).
 */
function ci_snippet_from_excerpts() {
	if ( get_option( 'ci_snippet_v1' ) ) {
		return;
	}
	foreach ( get_pages( [ 'post_status' => 'publish,future,draft,pending,private' ] ) as $p ) {
		$ex = trim( ci_plain( (string) $p->post_excerpt ) );
		if ( '' !== $ex && '' === ci_snippet( $p->ID ) ) {
			update_post_meta( $p->ID, CI_SNIPPET_META, sanitize_textarea_field( $ex ) );
		}
	}
	update_option( 'ci_snippet_v1', time(), false );
}
add_action( 'admin_init', 'ci_snippet_from_excerpts' );

/* Pages list: a Search snippet column, "Missing" when a page has none. */
add_filter(
	'manage_page_posts_columns',
	function ( $cols ) {
		$cols['ci_snippet'] = 'Search snippet';
		return $cols;
	}
);
add_action(
	'manage_page_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'ci_snippet' !== $col ) {
			return;
		}
		$s = ci_snippet( $post_id );
		if ( '' === $s ) {
			echo '<strong style="color:#b32d2e">Missing</strong>';
			return;
		}
		echo esc_html( mb_strlen( $s ) > 90 ? rtrim( mb_substr( $s, 0, 87 ) ) . '…' : $s );
	},
	10,
	2
);
