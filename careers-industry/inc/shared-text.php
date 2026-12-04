<?php
/**
 * Wording one page owns and other pages show.
 *
 * A few lists appear on more than one page (the partnership options on Home and Partner with us, the sponsored-studio
 * projects on Partner with us, Community and Exhibitions). Each is edited in one place, its owner section; every other
 * page shows the owner's wording, and its side panel says where to edit it. Owner pages are the ones where the wording
 * is the subject of the page.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Shared wording: key => the section that edits it. */
const CI_SHARED_TEXT = [
	'Partner with us|Every way in, by time'                => 'partners.ways',
	'Partner with us|Sponsored studios › Example projects' => 'partners.studios',
];

/** Does this section show this wording? (Its wording prefixes, as in the editor's side panel.) */
function ci_section_reads( $section, $key ) {
	foreach ( (array) ( ci_section_keys()[ $section ] ?? [] ) as $p ) {
		if ( ! $p || $p === '-' ) {
			continue;
		}
		if ( substr( $p, -1 ) === '=' ? $key === substr( $p, 0, -1 ) : strpos( $key, $p ) === 0 ) {
			return true;
		}
	}
	return false;
}

/** Shared wording as edited in its owner section: [ key => value ], only what was changed. */
function ci_shared_text() {
	static $out = null;
	if ( $out !== null ) {
		return $out;
	}
	$out    = [];
	$ids    = (array) get_option( 'ci_pages', [] );
	$frozen = (array) get_option( 'ci_shared_frozen', [] );
	foreach ( CI_SHARED_TEXT as $k => $sec ) {
		$pid = (int) ( $ids[ strstr( $sec, '.', true ) ] ?? 0 );
		if ( ! $pid || get_post_status( $pid ) !== 'publish' ) {
			continue;
		}
		$owner = null;
		foreach ( ci_page_blocks( $pid ) as $b ) {
			if ( $b['s'] === $sec ) {
				$owner = (array) $b['t'];
				break;
			}
		}
		if ( null !== $owner ) { // the owner section is on its page: its wording (or the original) is the one shown
			if ( array_key_exists( $k, $owner ) ) {
				$out[ $k ] = $owner[ $k ];
			}
		} elseif ( array_key_exists( $k, $frozen ) ) {
			$out[ $k ] = $frozen[ $k ]; // its owner page was converted to blocks (convert-admin.php): its wording as it was then
		}
	}
	return $out;
}

/**
 * Before a page that owns shared wording is converted to blocks, keep that wording's edits: the pages that show it
 * still show them (and a section block of its owner, if one is kept, still edits it).
 */
function ci_shared_freeze( $post ) {
	$post = get_post( $post );
	$view = $post ? ci_view_for_page( $post->ID ) : '';
	$keep = (array) get_option( 'ci_shared_frozen', [] );
	foreach ( CI_SHARED_TEXT as $k => $owner ) {
		if ( $view !== strstr( $owner, '.', true ) ) {
			continue;
		}
		foreach ( ci_page_blocks( $post ) as $b ) {
			if ( $b['s'] === $owner && array_key_exists( $k, (array) $b['t'] ) ) {
				$keep[ $k ] = ( (array) $b['t'] )[ $k ];
			}
		}
	}
	update_option( 'ci_shared_frozen', $keep, true ); // small, and read on pages that show shared wording
}

/** The shared wording a page shows but doesn't own: [ key => owner section ]. */
function ci_shared_borrowed( $post ) {
	static $memo = [];
	$post        = get_post( $post );
	if ( ! $post ) {
		return [];
	}
	$key = $post->ID . ':' . md5( $post->post_content );
	if ( ! isset( $memo[ $key ] ) ) {
		$memo[ $key ] = ci_shared_borrowed_check( $post );
	}
	return $memo[ $key ];
}
function ci_shared_borrowed_check( $post ) {
	$view = function_exists( 'ci_view_for_page' ) ? ci_view_for_page( $post->ID ) : '';
	$secs = [];
	foreach ( ci_section_blocks( ci_parsed_blocks( $post ) ) as $b ) { // inside groups and columns too, as they're drawn
		$secs[] = (string) ( $b['attrs']['s'] ?? '' );
	}
	$out = [];
	foreach ( CI_SHARED_TEXT as $k => $owner ) {
		if ( $view === strstr( $owner, '.', true ) ) {
			continue; // this is the owner page
		}
		foreach ( $secs as $s ) {
			if ( $s !== $owner && ci_section_reads( $s, $k ) ) {
				$out[ $k ] = $owner;
				break;
			}
		}
	}
	return $out;
}

/** The owner's edits of the shared wording a page shows: [ key => value ]. */
function ci_shared_text_for( $post ) {
	$borrowed = ci_shared_borrowed( $post );
	return $borrowed ? array_intersect_key( ci_shared_text(), $borrowed ) : []; // most pages borrow nothing: no need to read the owner page
}

/* The site: a page that shows shared wording gets the owner's edits (site.js applies them over the page's own). */
add_filter(
	'ci_front_data',
	function ( $data ) {
		if ( is_singular() ) {
			$t = ci_shared_text_for( get_queried_object() );
			if ( $t ) {
				$data['text'] = (object) array_merge( (array) ( $data['text'] ?? [] ), $t );
			}
		}
		return $data;
	}
);

/* The editor: which wording is shown from another page, where it's edited, and its current text. */
add_filter(
	'ci_editor_data',
	function ( $ed, $post_id ) {
		$ids  = (array) get_option( 'ci_pages', [] );
		$defs = ci_page_defs();
		// on the owner page: where else its shared wording appears
		$view = function_exists( 'ci_view_for_page' ) ? ci_view_for_page( $post_id ) : '';
		$to   = [];
		foreach ( CI_SHARED_TEXT as $k => $owner ) {
			if ( $view && strstr( $owner, '.', true ) === $view ) {
				foreach ( $ids as $v => $pid ) {
					if ( (int) $pid !== (int) $post_id && isset( ci_shared_borrowed( (int) $pid )[ $k ] ) ) {
						$to[ $k ][] = ci_plain( get_the_title( (int) $pid ) );
					}
				}
			}
		}
		if ( $to ) {
			$ed['sharedTo'] = $to;
		}
		$borrowed = ci_shared_borrowed( $post_id );
		if ( ! $borrowed ) {
			return $ed;
		}
		$where = [];
		foreach ( $borrowed as $k => $owner ) {
			$v           = strstr( $owner, '.', true );
			$pid         = (int) ( $ids[ $v ] ?? 0 );
			$where[ $k ] = [
				'page' => $pid ? ci_plain( get_the_title( $pid ) ) : ( $defs[ $v ][0] ?? $v ),
				'edit' => $pid ? get_edit_post_link( $pid, 'raw' ) : '',
			];
		}
		$ed['shared']     = (object) ci_shared_text_for( $post_id );
		$ed['sharedFrom'] = $where;
		return $ed;
	},
	10,
	2
);

/*
 * Before 1.19.0 each page kept its own copy. Once: where a page other than the owner had edited shared wording and
 * the owner hadn't, the owner takes that edit (the most recently changed page's), so nothing visible changes.
 */
function ci_shared_migrate() {
	$ids = (array) get_option( 'ci_pages', [] );
	foreach ( CI_SHARED_TEXT as $k => $owner ) {
		$opid = (int) ( $ids[ strstr( $owner, '.', true ) ] ?? 0 );
		$op   = $opid ? get_post( $opid ) : null;
		if ( ! $op || ! has_block( 'ci/section', $op ) ) {
			continue;
		}
		$blocks = parse_blocks( $op->post_content );
		$at     = null;
		foreach ( $blocks as $i => $b ) {
			if ( ( $b['blockName'] ?? '' ) === 'ci/section' && ( $b['attrs']['s'] ?? '' ) === $owner ) {
				$at = $i;
				break;
			}
		}
		if ( $at === null || array_key_exists( $k, (array) ( $blocks[ $at ]['attrs']['t'] ?? [] ) ) ) {
			continue; // no owner section, or it has its own edit
		}
		$found = null;
		foreach ( $ids as $view => $pid ) {
			$p = get_post( (int) $pid );
			if ( ! $p || (int) $pid === $opid || ! has_block( 'ci/section', $p ) ) {
				continue;
			}
			foreach ( parse_blocks( $p->post_content ) as $b ) {
				$t = (array) ( $b['attrs']['t'] ?? [] );
				if ( ( $b['blockName'] ?? '' ) === 'ci/section' && array_key_exists( $k, $t ) && ( ! $found || $p->post_modified_gmt > $found[0] ) ) {
					$found = [ $p->post_modified_gmt, $t[ $k ] ];
				}
			}
		}
		if ( ! $found ) {
			continue;
		}
		$t                           = (array) ( $blocks[ $at ]['attrs']['t'] ?? [] );
		$t[ $k ]                     = $found[1];
		$blocks[ $at ]['attrs']['t'] = $t;
		$had                         = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters(); // the wording is cleaned when it's shown; don't let the save re-encode it
		wp_update_post(
			[
				'ID'           => $opid,
				'post_content' => wp_slash( serialize_blocks( $blocks ) ),
			]
		);
		if ( $had ) {
			kses_init_filters();
		}
	}
}
add_action(
	'init',
	function () {
		if ( get_option( 'ci_shared_v' ) === '1' || get_option( 'ci_sections_v' ) !== '1' ) {
			return;
		}
		update_option( 'ci_shared_v', '1', true );
		ci_shared_migrate();
	},
	41
);
