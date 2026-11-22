<?php
/**
 * A pattern for every section (1.31.0): each of the site's sections, as the converter writes it (ordinary blocks, with
 * a feature where there's a live part), with the original wording. They're starting points: insert one, then change,
 * move or delete anything in it. Grouped by page ("Careers & Industry: Internship credit"…).
 *
 * Built from the converter, so they follow its output and the wording defaults; kept until the theme or its wording
 * list changes.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The original wording, read the way the converter reads a page's ($w( key ), $w( key, 'html' ), $w( key, 'text' )). */
function ci_pat_wording() {
	$f = ci_text_fields();
	return function ( $k, $as = '' ) use ( $f ) {
		$v = $f[ $k ]['d'] ?? '';
		if ( 'html' === $as ) {
			return ci_conv_kses( $v );
		}
		if ( 'text' === $as ) {
			return ci_conv_e( $v );
		}
		return $v;
	};
}

/** [ name => [ title, category, content ] ] for every section with a generator. */
function ci_section_patterns() {
	$key = 'ci_sec_patterns_' . md5( CI_THEME_VERSION . '|' . (int) @filemtime( CI_THEME_DIR . 'inc/site-text.json' ) . '|' . (int) @filemtime( __FILE__ ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	$out = get_transient( $key );
	if ( is_array( $out ) ) {
		return $out;
	}
	$out    = [];
	$gens   = ci_conv_generators();
	$w      = ci_pat_wording();
	$titles = [];
	foreach ( (array) ( ci_sections_json()['sections'] ?? [] ) as $x ) {
		$titles[ $x[0] ] = $x[1];
	}
	$pages = function_exists( 'ci_page_defs' ) ? ci_page_defs() : [];
	foreach ( ci_page_sections() + [ 'any' => [ 'any.text' ] ] as $view => $ids ) {
		$event = isset( CI_EVENT_VIEWS[ $view ] );
		$cat   = $event ? 'event-pages' : $view;
		$page  = $event ? CI_EVENT_VIEWS[ $view ] : ( 'any' === $view ? 'Any page' : ( $pages[ $view ][0] ?? ucfirst( $view ) ) );
		$n     = CI_CONV_PAGE_NUMS[ $view ] ?? '';
		$sec_n = 0;
		$hn    = 0;
		foreach ( $ids as $id ) {
			if ( ! isset( $gens[ $id ] ) ) {
				continue;
			}
			// the number a section shows on its own page (2.1…, or 01 on the home page): change or delete it
			$num  = in_array( $id, CI_CONV_SN, true ) && $n !== '' ? (int) $n . '.' . ( ++$sec_n ) : ( in_array( $id, CI_CONV_HN, true ) ? str_pad( (string) ( ++$hn ), 2, '0', STR_PAD_LEFT ) : '' );
			$b    = [
				'blockName'    => 'ci/section',
				'attrs'        => [ 's' => $id ],
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			];
			$html = call_user_func( $gens[ $id ], $w, $num, null, $b );
			if ( ! is_string( $html ) || '' === trim( $html ) ) {
				continue;
			}
			$name         = 'careers-industry/section-' . str_replace( '.', '-', $id );
			$out[ $name ] = [
				'title'    => ( $event ? $page . ' › ' : '' ) . ( $titles[ $id ] ?? ( 'head' === substr( $id, -4 ) ? 'Page heading' : $id ) ),
				'category' => 'careers-industry-' . $cat,
				'catLabel' => 'Careers & Industry: ' . ( $event ? 'Event pages' : $page ),
				'content'  => $html,
				'keywords' => [ $id, $page ],
			];
		}
	}
	set_transient( $key, $out, WEEK_IN_SECONDS );
	return $out;
}

add_action(
	'init',
	function () {
		if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! wp_is_json_request() && false === strpos( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/wp-json/' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only
			return; // patterns are for the editor
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			return; // and for people who can edit (P18): not a signed-out call to /ci/v1/, which would also rebuild them
		}
		$cats = [];
		foreach ( ci_section_patterns() as $name => $p ) {
			if ( ! isset( $cats[ $p['category'] ] ) ) {
				register_block_pattern_category( $p['category'], [ 'label' => $p['catLabel'] ] );
				$cats[ $p['category'] ] = 1;
			}
			register_block_pattern(
				$name,
				[
					'title'         => $p['title'],
					'categories'    => [ $p['category'] ],
					'content'       => $p['content'],
					'keywords'      => $p['keywords'],
					'viewportWidth' => 1360,
				]
			);
		}
	},
	30
);
