<?php
/**
 * Site Content › Pathways (IA phase 3, 2026-12-15): one screen for everything the public Pathways page shows, by major.
 * It took the place of three menu items, Pathways, Role Titles and Industries (the post types' own lists).
 *
 *  Pathways and Role Titles   each Pathway of the major in the public page's order (order, then name), with Move up and
 *                             Move down, its Role Titles for that major behind Show Role Titles, and a link to add one
 *  Industries                 the major's Industries: name, one-line description, majors, page
 *
 * Names link to the same edit forms as before. The lists themselves still open from an address with anything more
 * than the post type (the Trash, a search, the message after a trash or restore), so the Trash and its Undo still work.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The states an entry shows in on this screen: everything but the Trash. */
const CIC_PW_STATUSES = [ 'publish', 'future', 'draft', 'pending', 'private' ];

/** The screen's address for a major and a tab ('' for Pathways and Role Titles, 'industries'). */
function cic_pw_admin_url( string $major = '', string $tab = '' ): string {
	return cic_admin_url( 'cic-pathways', $tab, $major ? [ 'major' => $major ] : [] );
}

/** Every entry of a post type that isn't in the Trash, by order then name (the Pathways page's order). */
function cic_pw_entries( string $pt ): array {
	$posts = get_posts(
		[
			'post_type'              => $pt,
			'post_status'            => CIC_PW_STATUSES,
			'numberposts'            => -1,
			'orderby'                => [
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			],
			'update_post_term_cache' => true,
		]
	);
	// the same order as cic_pathway_groups(): by order, then the plain name
	usort( $posts, fn( $a, $b ) => [ (int) $a->menu_order, cic_pathway_name( $a->post_title ) ] <=> [ (int) $b->menu_order, cic_pathway_name( $b->post_title ) ] );
	return $posts;
}

/** One major's Pathways, in order. */
function cic_pw_pathways( string $major ): array {
	return array_values( array_filter( cic_pw_entries( 'ci_pathway' ), fn( $p ) => in_array( $major, cic_majors_of( $p->ID ), true ) ) );
}

/**
 * Where a moved Pathway goes: the whole order of every Pathway after $id moves one place up or down among $major's
 * Pathways. $all: every Pathway ID in order; $mine: the major's, in the same order. Its neighbor in the major keeps
 * its place; the moved one goes directly before it (up) or after it (down), so the other major's order is kept.
 * Returns the new order, or [] when it can't move (the first going up, the last going down, or not in the major).
 * Pure, so dev/checks.php tests it.
 */
function cic_pw_move_order( array $all, array $mine, int $id, string $dir ): array {
	$at = array_search( $id, $mine, true );
	if ( false === $at || ! in_array( $dir, [ 'up', 'down' ], true ) ) {
		return [];
	}
	$next = $mine[ 'up' === $dir ? $at - 1 : $at + 1 ] ?? null;
	if ( null === $next ) {
		return [];
	}
	$out = array_values( array_diff( $all, [ $id ] ) );
	$pos = array_search( $next, $out, true );
	array_splice( $out, 'up' === $dir ? $pos : $pos + 1, 0, [ $id ] );
	return $out;
}

/* Move up and Move down: renumber every Pathway's Order (0, 1, 2…) in the new order. */
add_action(
	'admin_post_cic_pathway_move',
	function () {
		check_admin_referer( 'cic_pathway_move' );
		$id    = absint( $_POST['id'] ?? 0 );
		$major = sanitize_key( wp_unslash( $_POST['major'] ?? '' ) );
		$dir   = sanitize_key( wp_unslash( $_POST['dir'] ?? '' ) );
		$back  = cic_pw_admin_url( $major ) . '#pw-' . $id;
		if ( ! isset( CIC_MAJORS[ $major ] ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( 'You can’t do that.', '', [ 'response' => 403 ] );
		}
		$all   = cic_pw_entries( 'ci_pathway' );
		$order = cic_pw_move_order( wp_list_pluck( $all, 'ID' ), wp_list_pluck( cic_pw_pathways( $major ), 'ID' ), $id, $dir );
		$was   = wp_list_pluck( $all, 'menu_order', 'ID' );
		foreach ( $order as $n => $pid ) {
			if ( (int) $was[ $pid ] !== $n && ! current_user_can( 'edit_post', $pid ) ) {
				wp_die( 'You can’t reorder Pathways you can’t edit.', '', [ 'response' => 403 ] );
			}
		}
		foreach ( $order as $n => $pid ) {
			if ( (int) $was[ $pid ] !== $n ) {
				wp_update_post(
					[
						'ID'         => $pid,
						'menu_order' => $n,
					]
				);
			}
		}
		wp_safe_redirect( $back );
		exit;
	}
);

/** A pill. */
function cic_pw_pill( string $text, string $kind = '', string $url = '' ): string {
	$pill = '<span class="cic-pill' . ( $kind ? ' ' . esc_attr( $kind ) : '' ) . '">' . esc_html( $text ) . '</span>';
	return $url ? '<a class="cic-pw__pill-link" href="' . esc_url( $url ) . '">' . $pill . '</a>' : $pill;
}

/** "Draft", "Scheduled"…: an entry that isn't published says so. */
function cic_pw_state( WP_Post $p ): string {
	if ( 'publish' === $p->post_status ) {
		return '';
	}
	$o = get_post_status_object( $p->post_status );
	return ' ' . cic_pw_pill( $o ? $o->label : $p->post_status, 'is-warn' );
}

/** A link to an entry's edit form, its plain name shown. */
function cic_pw_edit_link( WP_Post $p, string $class = '' ): string {
	$name = cic_pathway_name( $p->post_title ) ?: '(no name)';
	$url  = get_edit_post_link( $p->ID, 'raw' );
	return $url ? '<a' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
}

/** "1 Role Title", "3 Role Titles". */
function cic_pw_n( int $n, string $one, string $many ): string {
	return $n . ' ' . ( 1 === $n ? $one : $many );
}

/** The screen. */
function cic_pathways_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads which major and tab to show
	$major = sanitize_key( $_GET['major'] ?? '' );
	$tab   = 'industries' === sanitize_key( $_GET['tab'] ?? '' ) ? 'industries' : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( ! isset( CIC_MAJORS[ $major ] ) ) {
		$major = (string) array_key_first( CIC_MAJORS ); // the public page's first
	}
	echo '<div class="wrap cic-admin cic-pw"><h1 class="wp-heading-inline">Pathways</h1>';
	foreach ( [
		'ci_pathway'  => 'Add Pathway',
		'ci_role'     => 'Add Role Title',
		'ci_industry' => 'Add Industry',
	] as $pt => $label ) {
		$o = get_post_type_object( $pt );
		if ( $o && current_user_can( $o->cap->create_posts ) ) {
			echo ' <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . $pt ) ) . '">' . esc_html( $label ) . '</a>';
		}
	}
	echo '<hr class="wp-header-end">';
	echo '<p class="description" style="max-width:820px">Everything the public Pathways page shows, by major: each Pathway with its Role Titles, then the Industries. Choose a name to edit it.</p>';

	echo '<nav class="cic-pw__majors" aria-label="Major"><ul>';
	foreach ( CIC_MAJORS as $k => $name ) {
		echo '<li><a href="' . esc_url( cic_pw_admin_url( $k, $tab ) ) . '"' . ( $k === $major ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a></li>';
	}
	echo '</ul></nav>';
	echo '<nav class="nav-tab-wrapper" aria-label="Pathways sections">';
	foreach ( [
		''           => 'Pathways and Role Titles',
		'industries' => 'Industries',
	] as $k => $label ) {
		echo '<a class="nav-tab' . ( $k === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( cic_pw_admin_url( $major, $k ) ) . '"' . ( $k === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}
	echo '</nav>';
	if ( 'industries' === $tab ) {
		cic_pw_industries( $major );
	} else {
		cic_pw_pathways_list( $major );
	}
	echo '</div>';
}

/** Pathways and Role Titles. */
function cic_pw_pathways_list( string $major ) {
	$name     = CIC_MAJORS[ $major ];
	$pathways = cic_pw_pathways( $major );
	$ids      = array_flip( wp_list_pluck( $pathways, 'ID' ) );
	$under    = [];
	$loose    = [];
	foreach ( cic_pw_entries( 'ci_role' ) as $r ) {
		$at  = (int) get_post_meta( $r->ID, 'ci_pathway_' . $major, true );
		$any = false;
		foreach ( array_keys( CIC_MAJORS ) as $m ) {
			$any = $any || (int) get_post_meta( $r->ID, 'ci_pathway_' . $m, true ) > 0;
		}
		if ( $at && isset( $ids[ $at ] ) ) {
			$under[ $at ][] = $r;
		} elseif ( $at || ! $any ) {
			$loose[] = $r; // pointing at a Pathway that isn't this major's (or is gone), or at none for either major
		}
	}
	$roles = array_sum( array_map( 'count', $under ) );
	echo '<p class="cic-pw__count">' . esc_html( cic_pw_n( count( $pathways ), 'Pathway', 'Pathways' ) . ', ' . cic_pw_n( $roles, 'Role Title', 'Role Titles' ) . ' for ' . $name . ', in the order the public page shows them.' ) . '</p>';
	if ( ! $pathways ) {
		echo '<p>No Pathways for ' . esc_html( $name ) . ' yet.</p>';
	}
	$can_role = current_user_can( get_post_type_object( 'ci_role' )->cap->create_posts ?? 'edit_posts' );
	echo '<ol class="cic-pw__list">';
	$last = count( $pathways ) - 1;
	foreach ( $pathways as $i => $p ) {
		$rs    = $under[ $p->ID ] ?? [];
		$pname = cic_pathway_name( $p->post_title ) ?: '(no name)';
		$sub   = cic_pw_n( count( $rs ), 'Role Title', 'Role Titles' ) . ( count( cic_majors_of( $p->ID ) ) > 1 ? ' · both majors' : '' );
		$page  = cic_pp_url( $p->ID );
		$box   = 'cic-pw-roles-' . $p->ID;
		echo '<li class="cic-pw__row" id="pw-' . (int) $p->ID . '"><div class="cic-pw__head">';
		if ( current_user_can( 'edit_post', $p->ID ) ) {
			echo '<form class="cic-pw__move" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'cic_pathway_move' );
			echo '<input type="hidden" name="action" value="cic_pathway_move"><input type="hidden" name="id" value="' . (int) $p->ID . '"><input type="hidden" name="major" value="' . esc_attr( $major ) . '">';
			echo '<button type="submit" class="button" name="dir" value="up" aria-label="' . esc_attr( 'Move ' . $pname . ' up' ) . '"' . disabled( 0 === $i, true, false ) . '>▲</button>';
			echo '<button type="submit" class="button" name="dir" value="down" aria-label="' . esc_attr( 'Move ' . $pname . ' down' ) . '"' . disabled( $last === $i, true, false ) . '>▼</button>';
			echo '</form>';
		}
		echo '<div class="cic-pw__name"><b>' . cic_pw_edit_link( $p ) . '</b>' . cic_pw_state( $p ) . '<small>' . esc_html( $sub ) . '</small></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
		echo $page ? cic_pw_pill( 'Page', 'is-ok', $page ) : cic_pw_pill( 'No page yet' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
		echo '<button type="button" class="button cic-pw__toggle" aria-expanded="false" aria-controls="' . esc_attr( $box ) . '" data-show="Show Role Titles" data-hide="Hide Role Titles">Show Role Titles</button>';
		echo '</div><ul class="cic-pw__roles" id="' . esc_attr( $box ) . '" hidden>';
		foreach ( $rs as $r ) {
			echo '<li>' . cic_pw_edit_link( $r ) . cic_pw_state( $r ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
		}
		if ( $can_role ) {
			echo '<li class="cic-pw__add"><a href="' . esc_url( admin_url( 'post-new.php?post_type=ci_role&cic_pathway_' . $major . '=' . (int) $p->ID ) ) . '">+ Add a Role Title here</a></li>';
		}
		echo '</ul></li>';
	}
	echo '</ol>';
	if ( $loose ) {
		echo '<p class="cic-pw__loose">Not in a Pathway for ' . esc_html( $name ) . ' yet, so not on the public page: ' . implode( ', ', array_map( fn( $p ) => cic_pw_edit_link( $p ) . cic_pw_state( $p ), $loose ) ) . '. Open one to choose its Pathway.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
	} else {
		echo '<p class="cic-pw__loose">Every Role Title is in a Pathway.</p>';
	}
}

/** Industries. */
function cic_pw_industries( string $major ) {
	$name  = CIC_MAJORS[ $major ];
	$all   = cic_pw_entries( 'ci_industry' );
	$inds  = array_values( array_filter( $all, fn( $p ) => in_array( $major, cic_majors_of( $p->ID ), true ) ) );
	$loose = array_values( array_filter( $all, fn( $p ) => ! cic_majors_of( $p->ID ) ) );
	echo '<p class="cic-pw__count">' . esc_html( cic_pw_n( count( $inds ), 'Industry', 'Industries' ) . ' for ' . $name . '.' ) . '</p>';
	echo '<table class="widefat striped cic-pw__table"><thead><tr><th scope="col">Industry</th><th scope="col">One-line description</th><th scope="col">Majors</th><th scope="col">Page</th></tr></thead><tbody>';
	if ( ! $inds ) {
		echo '<tr><td colspan="4">No Industries for ' . esc_html( $name ) . ' yet.</td></tr>';
	}
	foreach ( $inds as $p ) {
		$blurb  = trim( (string) get_post_meta( $p->ID, 'ci_blurb', true ) );
		$majors = cic_majors_of( $p->ID );
		$page   = cic_pp_url( $p->ID );
		echo '<tr><td>' . cic_pw_edit_link( $p ) . cic_pw_state( $p ) . '</td><td>' . ( '' === $blurb ? '—' : esc_html( $blurb ) ) . '</td><td>' . esc_html( count( $majors ) > 1 ? 'Both' : $name ) . '</td><td>' . ( $page ? '<a href="' . esc_url( $page ) . '">On</a>' : 'Off' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
	}
	echo '</tbody></table>';
	if ( $loose ) {
		echo '<p class="cic-pw__loose">Not under a major yet, so not on the public page: ' . implode( ', ', array_map( fn( $p ) => cic_pw_edit_link( $p ) . cic_pw_state( $p ), $loose ) ) . '. Open one and set its Major.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts
	}
}

/*
 * The three lists, opened as the menu used to open them (edit.php?post_type=… and nothing else), are this screen now.
 * With anything more in the address (the Trash, a search, the message after a trash or restore) the list stays.
 */
function cic_pathways_lists_moved() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which screen is asked for
	$pt = sanitize_key( wp_unslash( $_GET['post_type'] ?? '' ) );
	if ( in_array( $pt, [ 'ci_pathway', 'ci_role', 'ci_industry' ], true ) && [ 'post_type' ] === array_keys( $_GET ) && current_user_can( 'edit_posts' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as above
		wp_safe_redirect( cic_pw_admin_url( '', 'ci_industry' === $pt ? 'industries' : '' ) );
		exit;
	}
}
add_action( 'load-edit.php', 'cic_pathways_lists_moved' );
