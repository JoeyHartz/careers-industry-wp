<?php
/**
 * Appearance › Convert pages (1.25.0): see each page made of sections as ordinary blocks before converting it, convert
 * one page or all of them, and put a page back the way it was.
 *
 *  Preview  opens the page drawn from its converted blocks, without saving anything (?ci_conv_preview=).
 *  Convert  saves the converted blocks as the page's content. The content before is kept with the page (in a private
 *           post of its own, ci_conv_before, so revision limits can't remove it) and as a revision.
 *  Restore  puts back that content (or, for a page converted before it was kept, that revision).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CI_CONV_FROM   = '_ci_conv_from'; // the revision a converted page was converted from
const CI_CONV_BEFORE = '_ci_conv_before'; // where its content from before was kept at first (Q32): read once, moved to its post
const CI_CONV_TYPE   = 'ci_conv_before'; // the private post holding a converted page's content from before (post_parent: the page)

/* Its own post type, like the page snapshots' but never one of them: private, never shown, queried, exported or listed. */
add_action(
	'init',
	function () {
		register_post_type(
			CI_CONV_TYPE,
			[
				'label'            => 'Content before conversion',
				'public'           => false,
				'rewrite'          => false,
				'query_var'        => false,
				'can_export'       => false,
				'delete_with_user' => false,
				'supports'         => false,
			]
		);
	}
);

/** The ids of the page's content-before posts, newest first. */
function ci_conv_before_posts( $post_id ) {
	global $wpdb;
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_parent = %d ORDER BY ID DESC", CI_CONV_TYPE, (int) $post_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a page's own record, on Convert and Restore
}
/** The page's content from before it was converted, or ''. One kept in post meta at first is moved to its post. */
function ci_conv_before_get( $post_id ) {
	global $wpdb;
	$raw = $wpdb->get_var( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE post_type = %s AND post_parent = %d ORDER BY ID DESC LIMIT 1", CI_CONV_TYPE, (int) $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a page's own record, on Restore
	if ( null !== $raw && '' !== $raw ) {
		return (string) $raw;
	}
	$old = get_post_meta( $post_id, CI_CONV_BEFORE, true );
	if ( ! is_string( $old ) || '' === $old ) {
		return '';
	}
	ci_conv_before_put( $post_id, $old );
	return $old;
}
/** Keep the page's content from before in its own post (written as is: no content filter), and drop the old meta. */
function ci_conv_before_put( $post_id, $content ) {
	global $wpdb;
	$post_id = (int) $post_id;
	$id      = ci_conv_before_posts( $post_id )[0] ?? 0;
	if ( ! $id ) {
		$id = wp_insert_post(
			[
				'post_type'   => CI_CONV_TYPE,
				'post_status' => 'private',
				'post_parent' => $post_id,
				'post_title'  => 'Page ' . $post_id . ' before conversion',
			],
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return false;
		}
	}
	$ok = false !== $wpdb->update( $wpdb->posts, [ 'post_content' => (string) $content ], [ 'ID' => (int) $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- its own post, written as is
	clean_post_cache( (int) $id );
	if ( ! $ok ) {
		return false;
	}
	foreach ( ci_conv_before_posts( $post_id ) as $other ) {
		if ( $other < (int) $id ) {
			wp_delete_post( $other, true );
		}
	}
	delete_post_meta( $post_id, CI_CONV_BEFORE );
	return true;
}
/** Remove the page's content from before (after Restore, or with the page). */
function ci_conv_before_delete( $post_id ) {
	foreach ( ci_conv_before_posts( $post_id ) as $id ) {
		wp_delete_post( $id, true );
	}
	delete_post_meta( (int) $post_id, CI_CONV_BEFORE );
}
/* A page deleted for good takes it with it. */
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'page' === get_post_type( $post_id ) ) {
			ci_conv_before_delete( $post_id );
		}
	}
);

/**
 * Can this page be converted? A page made of sections, or (1.29.0) a page built from blocks that still holds whole
 * sections that can now become blocks: a page converted before the live parts became features, say.
 */
function ci_conv_can( $post ) {
	if ( ci_is_section_page( $post ) ) {
		return true;
	}
	return has_block( 'ci/section', $post ) && ! empty( ci_conv_page( $post )['converted'] );
}
/** Pages that can be converted (made of sections, or with sections left to convert). Pages already converted. */
function ci_conv_candidates() {
	$out = [
		'todo' => [],
		'done' => [],
	];
	foreach ( get_pages( [ 'post_status' => 'publish,private,draft' ] ) as $p ) {
		if ( ci_conv_can( $p ) ) {
			$out['todo'][] = $p;
		}
		if ( get_post_meta( $p->ID, CI_CONV_FROM, true ) ) {
			$out['done'][] = $p;
		}
	}
	return $out;
}

/* ---------- Preview: the page drawn from its converted blocks, nothing saved ---------- */
function ci_conv_preview_url( $post_id ) {
	$args = [ 'ci_conv_preview' => wp_create_nonce( 'ci_conv_preview_' . $post_id ) ];
	if ( 'publish' !== get_post_status( $post_id ) ) {
		$args['preview'] = 'true'; // WordPress shows an unpublished page only as a preview
	}
	return add_query_arg( $args, get_permalink( $post_id ) );
}
function ci_conv_preview_request() {
	static $id = null;
	if ( null !== $id ) {
		return $id;
	}
	$id = 0;
	if ( empty( $_GET['ci_conv_preview'] ) || ! is_singular( 'page' ) ) {
		return $id;
	}
	$pid = get_queried_object_id();
	if ( current_user_can( 'edit_page', $pid ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['ci_conv_preview'] ) ), 'ci_conv_preview_' . $pid ) ) {
		$id = $pid;
	}
	return $id;
}
add_action(
	'wp',
	function () {
		$id = ci_conv_preview_request();
		if ( ! $id ) {
			return;
		}
		global $wp_query;
		$q = get_queried_object();
		if ( $q instanceof WP_Post && ci_conv_can( $q ) ) {
			// this request only: every copy of the page the template draws from (the queried object, the main query's post)
			$content         = ci_conv_page( $q )['content'];
			$q->post_content = $content;
			foreach ( (array) $wp_query->posts as $p ) {
				if ( $p instanceof WP_Post && (int) $p->ID === $id ) {
					$p->post_content = $content;
				}
			}
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
	},
	1
);
/* A note on the preview, so it isn't mistaken for the live page */
add_action(
	'wp_footer',
	function () {
		if ( ci_conv_preview_request() ) {
			echo '<div class="ci-conv-note" role="status">Preview of this page converted to blocks. Nothing is saved. <a href="' . esc_url( admin_url( 'themes.php?page=ci-convert' ) ) . '">Back to Convert pages</a></div>';
		}
	},
	2
);

/* ---------- Converting and restoring ---------- */
/** Convert a page: save its converted blocks, keeping the version before as a revision. Returns true or an error message. */
function ci_conv_apply( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'page' !== $post->post_type || ! ci_conv_can( $post ) ) {
		return 'This page has no sections left to convert.';
	}
	if ( ! current_user_can( 'edit_page', $post_id ) ) {
		return 'You can’t edit this page.';
	}
	// shared wording this page owns (the partnership options, the example projects) keeps its edits for the pages that show it
	if ( function_exists( 'ci_shared_freeze' ) ) {
		ci_shared_freeze( $post );
	}
	$conv = ci_conv_page( $post );
	$rev  = wp_save_post_revision( $post_id ); // the version before (null when the latest revision already matches it)
	if ( ! $rev ) {
		$revs = wp_get_post_revisions(
			$post_id,
			[
				'posts_per_page' => 1,
				'fields'         => 'ids',
			]
		);
		$rev  = $revs ? (int) reset( $revs ) : 0;
	}
	if ( ! $rev ) {
		return 'The page’s current version couldn’t be kept as a revision (are revisions turned off?), so it wasn’t converted.';
	}
	$r = wp_update_post(
		[
			'ID'           => $post_id,
			'post_content' => wp_slash( $conv['content'] ),
		],
		true
	);
	if ( is_wp_error( $r ) ) {
		return $r->get_error_message();
	}
	update_post_meta( $post_id, CI_CONV_FROM, (int) $rev );
	ci_conv_before_put( $post_id, $post->post_content ); // its own post, not post meta a menu would load (Q32)
	return true;
}
function ci_conv_restore( $post_id ) {
	if ( ! current_user_can( 'edit_page', $post_id ) ) {
		return 'There’s no version to put back.';
	}
	$rev    = (int) get_post_meta( $post_id, CI_CONV_FROM, true );
	$before = ci_conv_before_get( $post_id ); // may move content kept in meta to its post: only for someone who may edit the page
	if ( is_string( $before ) && '' !== $before ) { // the content kept when it was converted
		$r = wp_update_post(
			[
				'ID'           => $post_id,
				'post_content' => wp_slash( $before ),
			],
			true
		);
		if ( is_wp_error( $r ) ) {
			return 'The version before couldn’t be restored.';
		}
	} elseif ( ! $rev || (int) wp_get_post_parent_id( $rev ) !== (int) $post_id ) { // converted before the content was kept: its revision, if it's still there
		return 'There’s no version to put back.';
	} elseif ( ! wp_restore_post_revision( $rev ) ) {
		return 'The version before couldn’t be restored.';
	}
	delete_post_meta( $post_id, CI_CONV_FROM );
	ci_conv_before_delete( $post_id );
	// its owner sections are back: the shared wording kept when it was converted is theirs again
	$view   = ci_view_for_page( $post_id );
	$frozen = (array) get_option( 'ci_shared_frozen', [] );
	foreach ( CI_SHARED_TEXT as $k => $owner ) {
		if ( strstr( $owner, '.', true ) === $view ) {
			unset( $frozen[ $k ] );
		}
	}
	update_option( 'ci_shared_frozen', $frozen, true );
	return true;
}

add_action(
	'admin_post_ci_convert',
	function () {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ci_convert' );
		$do  = sanitize_key( $_POST['do'] ?? '' );
		$c   = ci_conv_candidates();
		$ids = 'all' === $do ? wp_list_pluck( $c['todo'], 'ID' ) : ( 'restore_all' === $do ? wp_list_pluck( $c['done'], 'ID' ) : [ absint( $_POST['id'] ?? 0 ) ] );
		$ok  = 0;
		$err = [];
		foreach ( $ids as $id ) {
			$r = in_array( $do, [ 'restore', 'restore_all' ], true ) ? ci_conv_restore( $id ) : ci_conv_apply( $id );
			if ( true === $r ) {
				++$ok;
			} else {
				$err[] = get_the_title( $id ) . ': ' . $r;
			}
		}
		set_transient( 'ci_conv_msg_' . get_current_user_id(), [ $do, $ok, $err ], 60 );
		wp_safe_redirect( admin_url( 'themes.php?page=ci-convert' ) );
		exit;
	}
);

/* ---------- The screen ---------- */
add_action(
	'admin_menu',
	function () {
		add_theme_page( 'Convert pages to blocks', 'Convert pages', 'edit_pages', 'ci-convert', 'ci_conv_screen' );
	}
);
function ci_conv_screen() {
	$c   = ci_conv_candidates();
	$msg = get_transient( 'ci_conv_msg_' . get_current_user_id() );
	delete_transient( 'ci_conv_msg_' . get_current_user_id() );
	$names = ci_sections_json()['sections'] ?? [];
	$label = [];
	foreach ( (array) $names as $x ) {
		$label[ $x[0] ] = $x[1];
	}
	$form = function ( $do, $id, $text, $class = 'button' ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . wp_nonce_field( 'ci_convert', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="ci_convert"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) $id . '"><button class="' . esc_attr( $class ) . '"' . ( in_array( $do, [ 'restore', 'restore_all' ], true ) ? ' onclick="return confirm(\'Put back the version from before it was converted?\')"' : '' ) . '>' . esc_html( $text ) . '</button></form>';
	};
	echo '<div class="wrap ci-convert"><h1>Convert pages to blocks</h1>';
	if ( is_array( $msg ) ) {
		[ $do, $ok, $err ] = $msg;
		if ( $ok ) {
			$restored = in_array( $do, [ 'restore', 'restore_all' ], true );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( ( $restored ? 'Restored ' : 'Converted ' ) . $ok . ( 1 === $ok ? ' page.' : ' pages.' ) ) . ( current_user_can( 'unfiltered_html' ) ? ' <a href="' . esc_url( admin_url( 'themes.php?page=ci-snapshots' ) ) . '">Rebuild page snapshots</a> so search engines see the live parts too.' : '' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
		}
		foreach ( $err as $e ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $e ) . '</p></div>';
		}
	}
	echo '<p style="max-width:760px">A converted page is edited like any page built from blocks: its headings, text, lists, buttons and cards are ordinary blocks in the design system’s styles, so you can change, move, restyle or remove any of them, and add patterns. Parts that show live information or need a script (the job board, events, forms, guides, the home page’s path…) stay Careers &amp; Industry section blocks, edited in their side panel as before.</p>';
	echo '<p style="max-width:760px"><strong>Preview</strong> shows the page converted, without saving. <strong>Convert</strong> saves it; the version before is kept, and <strong>Restore</strong> puts it back.</p>';
	if ( $c['todo'] ) {
		echo '<h2>To convert</h2><p style="max-width:760px">Pages made of sections, and pages converted before 1.29.0 whose job board, forms, feeds and lists were left whole: their headings and intros become blocks too, and each live part becomes a feature.</p><table class="widefat striped"><thead><tr><th>Page</th><th>Becomes blocks</th><th>Stays a section</th><th></th></tr></thead><tbody>';
		foreach ( $c['todo'] as $p ) {
			$r    = ci_conv_page( $p );
			$name = fn( $ids ) => esc_html( implode( ', ', array_map( fn( $s ) => $label[ $s ] ?? $s, $ids ) ) ?: '—' );
			echo '<tr><td><strong>' . esc_html( get_the_title( $p ) ) . '</strong></td><td>' . $name( $r['converted'] ) . '</td><td>' . $name( $r['kept'] ) . '</td><td style="white-space:nowrap"><a class="button" target="_blank" rel="noopener" href="' . esc_url( ci_conv_preview_url( $p->ID ) ) . '">Preview</a> ' . $form( 'convert', $p->ID, 'Convert', 'button button-primary' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
		}
		echo '</tbody></table><p>' . $form( 'all', 0, 'Convert all ' . count( $c['todo'] ) . ' pages', 'button' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
	} else {
		echo '<p><strong>Every page is built from blocks.</strong></p>';
	}
	if ( $c['done'] ) {
		echo '<h2>Converted</h2><table class="widefat striped"><tbody>';
		foreach ( $c['done'] as $p ) {
			echo '<tr><td><strong>' . esc_html( get_the_title( $p ) ) . '</strong></td><td style="text-align:right;white-space:nowrap"><a class="button" href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">Edit</a> <a class="button" target="_blank" rel="noopener" href="' . esc_url( get_permalink( $p ) ) . '">View</a> ' . $form( 'restore', $p->ID, 'Restore' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
		}
		echo '</tbody></table>';
		if ( count( $c['done'] ) > 1 ) {
			echo '<p>' . $form( 'restore_all', 0, 'Restore all ' . count( $c['done'] ) . ' pages' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
		}
	}
	echo '</div>';
}
