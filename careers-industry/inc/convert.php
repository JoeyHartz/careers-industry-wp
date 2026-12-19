<?php
/**
 * Converting a page made of Careers & Industry sections into ordinary blocks (1.25.0).
 *
 * Each section that's only wording and layout has a generator (ci_conv_generators()) that writes it as core blocks in
 * the design system's styles (inc/block-styles.php), with the page's own wording. A section that needs live data or a
 * script (the job board, events, forms, guides…) stays a Careers & Industry section block: on a page built from blocks
 * it fills its place (sections.php), keeps its wording in its side panel, and keeps its number.
 *
 * Nothing is converted until someone presses Convert on Site Content › Convert pages (convert-admin.php); the page's
 * previous version stays in its revisions.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Block markup, exactly as the block editor saves it (tools/patterns.py writes the same) ---------- */
function ci_b_attrs( $a ) {
	if ( ! $a ) {
		return '';
	}
	return ' ' . str_replace( '--', '\\u002d\\u002d', wp_json_encode( $a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
}
function ci_b_cls( ...$c ) {
	return implode( ' ', array_filter( $c ) );
}
/**
 * A section's id kept on the group a generator wrote, as the block attribute ciSec (1.43.0, Site tour): the theme draws
 * it as data-sec when the page is shown, so the tour finds the section as it did before Convert pages. Only output that
 * starts with a group block takes it, and not one that holds that section's own live feature (which draws it);
 * anything else is returned as it was.
 */
function ci_conv_sec_attr( string $html, string $sec ): string {
	if ( ! preg_match( '/^[a-z0-9-]+\.[a-z0-9-]+$/', $sec ) || ! preg_match( '/^(\s*)<!-- wp:group(?: (\{.*?\}))? -->/s', $html, $m ) ) {
		return $html;
	}
	// the section's own live feature inside it draws the data-sec: one per section
	if ( preg_match_all( '/<!-- wp:ci\/section (\{.*?\}) (?:\/)?-->/s', $html, $f ) ) {
		foreach ( $f[1] as $j ) {
			$b = json_decode( $j, true );
			if ( is_array( $b ) && ( $b['s'] ?? null ) === $sec && true === ( $b['c'] ?? null ) ) {
				return $html;
			}
		}
	}
	$a = '' === ( $m[2] ?? '' ) ? [] : json_decode( $m[2], true );
	if ( ! is_array( $a ) ) {
		return $html;
	}
	$a['ciSec'] = $sec;
	return $m[1] . '<!-- wp:group' . ci_b_attrs( $a ) . ' -->' . substr( $html, strlen( $m[0] ) );
}
/** A paragraph. $text is HTML. $extra: block attributes (align → text alignment). */
function ci_b_p( $text, $style = '', $extra = [] ) {
	$a = $style ? [ 'className' => 'is-style-' . $style ] : [];
	$a = array_merge( $a, $extra );
	$c = ci_b_cls( $style ? 'is-style-' . $style : '', isset( $extra['align'] ) ? 'has-text-align-' . $extra['align'] : '' );
	return '<!-- wp:paragraph' . ci_b_attrs( $a ) . " -->\n<p" . ( $c ? ' class="' . $c . '"' : '' ) . '>' . $text . "</p>\n<!-- /wp:paragraph -->";
}
/** A paragraph with a class of its own (Advanced › Additional CSS classes). */
function ci_b_pc( $text, $class ) {
	return '<!-- wp:paragraph' . ci_b_attrs( [ 'className' => $class ] ) . " -->\n<p class=\"$class\">" . $text . "</p>\n<!-- /wp:paragraph -->";
}
function ci_b_h( $text, $level = 2, $style = '' ) {
	$a = [];
	if ( 2 !== $level ) {
		$a['level'] = $level;
	}
	if ( $style ) {
		$a['className'] = 'is-style-' . $style;
	}
	return '<!-- wp:heading' . ci_b_attrs( $a ) . " -->\n<h$level class=\"" . ci_b_cls( 'wp-block-heading', $style ? 'is-style-' . $style : '' ) . "\">$text</h$level>\n<!-- /wp:heading -->";
}
/** A button. $label is HTML; $url is escaped here. $opts: newtab, noarrow. */
function ci_b_btn( $label, $url, $style = '', $opts = [] ) {
	$a = [];
	if ( ! empty( $opts['noarrow'] ) ) {
		$a['ciNoArrow'] = true;
	}
	if ( $style ) {
		$a['className'] = 'is-style-' . $style;
	}
	$t = ! empty( $opts['newtab'] ) ? ' target="_blank" rel="noreferrer noopener"' : '';
	return '<!-- wp:button' . ci_b_attrs( $a ) . " -->\n<div class=\"" . ci_b_cls( 'wp-block-button', $style ? 'is-style-' . $style : '' ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . "\"$t>$label</a></div>\n<!-- /wp:button -->";
}
function ci_b_btns( $buttons, $layout = null ) {
	$a = $layout ? [ 'layout' => $layout ] : [];
	return '<!-- wp:buttons' . ci_b_attrs( $a ) . " -->\n<div class=\"wp-block-buttons\">" . implode( "\n\n", array_filter( (array) $buttons ) ) . "</div>\n<!-- /wp:buttons -->";
}
function ci_b_group( $inner, $style = '', $align = '', $layout = null, $tag = '', $class = '', $extra = [] ) {
	$a = [];
	if ( $tag ) {
		$a['tagName'] = $tag;
	}
	if ( $align ) {
		$a['align'] = $align;
	}
	$c = ci_b_cls( $style ? 'is-style-' . $style : '', $class );
	if ( $c ) {
		$a['className'] = $c;
	}
	if ( $layout ) {
		$a['layout'] = $layout;
	}
	$a = array_merge( $a, $extra );
	$t = $tag ?: 'div';
	return '<!-- wp:group' . ci_b_attrs( $a ) . " -->\n<$t class=\"" . ci_b_cls( 'wp-block-group', $align ? 'align' . $align : '', $c ) . '">' . implode( "\n\n", array_filter( (array) $inner ) ) . "</$t>\n<!-- /wp:group -->";
}
/** Columns: $columns is a list of lists of blocks. */
function ci_b_cols( $columns, $style = '', $align = '', $class = '' ) {
	$a = [];
	if ( $align ) {
		$a['align'] = $align;
	}
	if ( $style || $class ) {
		$a['className'] = ci_b_cls( $style ? 'is-style-' . $style : '', $class );
	}
	$inner = '';
	foreach ( $columns as $c ) {
		$inner .= "<!-- wp:column -->\n<div class=\"wp-block-column\">" . implode( "\n\n", array_filter( (array) $c ) ) . "</div>\n<!-- /wp:column -->\n\n";
	}
	return '<!-- wp:columns' . ci_b_attrs( $a ) . " -->\n<div class=\"" . ci_b_cls( 'wp-block-columns', $align ? 'align' . $align : '', $style ? 'is-style-' . $style : '', $class ) . '">' . rtrim( $inner ) . "</div>\n<!-- /wp:columns -->";
}
/** A list: $items are HTML. */
function ci_b_list( $items, $style = '', $ordered = false ) {
	$a = [];
	if ( $ordered ) {
		$a['ordered'] = true;
	}
	if ( $style ) {
		$a['className'] = 'is-style-' . $style;
	}
	$t  = $ordered ? 'ol' : 'ul';
	$li = '';
	foreach ( $items as $i ) {
		$li .= "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->\n\n";
	}
	return '<!-- wp:list' . ci_b_attrs( $a ) . " -->\n<$t class=\"" . ci_b_cls( 'wp-block-list', $style ? 'is-style-' . $style : '' ) . '">' . rtrim( $li ) . "</$t>\n<!-- /wp:list -->";
}
function ci_b_details( $summary, $answer_html, $open = false ) {
	$a = [ 'className' => 'is-style-faq' ];
	if ( $open ) {
		$a = [ 'showContent' => true ] + $a;
	}
	return '<!-- wp:details' . ci_b_attrs( $a ) . " -->\n<details class=\"wp-block-details is-style-faq\"" . ( $open ? ' open' : '' ) . "><summary>$summary</summary>" . ci_b_p( $answer_html ) . "</details>\n<!-- /wp:details -->";
}
/** A section with a pinned heading: eyebrow + heading on the left, $body blocks on the right. */
function ci_b_split( $eyebrow, $heading, $body ) {
	return ci_b_group( [ ci_b_cols( [ [ $eyebrow !== '' ? ci_b_p( $eyebrow, 'eyebrow' ) : '', ci_b_h( $heading, 2, 'aside' ) ], $body ], 'split', 'wide' ) ], 'section', 'wide' );
}

/* ---------- A page's wording ---------- */
/** Inline HTML allowed in wording that takes it. */
function ci_conv_kses( $html ) {
	// HTML comments are dropped first: kept, one could carry a block comment into the converted page
	$html = preg_replace( '/<!--.*?(-->|$)/s', '', (string) $html );
	$html = str_replace( [ '<!--', '-->' ], '', $html );
	return wp_kses(
		$html,
		[
			'i'      => [],
			'em'     => [],
			'b'      => [],
			'strong' => [],
			'br'     => [],
			'a'      => [ 'href' => true ],
		]
	);
}
/**
 * The wording a page shows: the theme's original, then the page's own edits (every section's t), then wording it
 * shows from another page, without italics in a heading, headline or eyebrow. Returns a reader: $w( key ) => value;
 * $w( key, 'html' ) => safe HTML; $w( key, 'text' ) => escaped text.
 */
function ci_conv_wording( $post ) {
	$f   = ci_text_fields();
	$own = [];
	foreach ( ci_section_blocks( parse_blocks( (string) get_post_field( 'post_content', $post ) ) ) as $b ) {
		$own = array_merge( $own, ci_clean_t( $b['attrs']['t'] ?? [] ) );
	}
	$own = array_merge( $own, function_exists( 'ci_shared_text_for' ) ? ci_shared_text_for( $post ) : [] );
	return function ( $k, $as = '' ) use ( $f, $own ) {
		$v = array_key_exists( $k, $own ) ? $own[ $k ] : ( $f[ $k ]['d'] ?? '' );
		$v = empty( $f[ $k ]['h'] ) ? $v : ci_text_unitalic( $v ); // headings are never italic (the hero's <em> line is added around its wording)
		if ( 'html' === $as ) {
			return ci_conv_kses( $v );
		}
		if ( 'text' === $as ) {
			return esc_html( wp_specialchars_decode( (string) $v ) );
		}
		return $v;
	};
}
/** Wording that takes HTML, or plain text escaped: as a block's inner HTML. */
function ci_conv_h( $v ) {
	return ci_conv_kses( $v );
}
function ci_conv_e( $v ) {
	return esc_html( wp_specialchars_decode( (string) $v ) );
}
/** A link in the site's own form (#jobs, #partners/levels) as the page's address. */
function ci_conv_url( $href ) {
	$href = (string) $href;
	if ( preg_match( '~^#([a-z-]+)(?:/([a-z0-9-]+))?$~', $href, $m ) ) {
		$u = ci_page_url( 'outcomes' === $m[1] ? 'pathways' : $m[1] );
		return $u ? $u . ( ! empty( $m[2] ) ? '#' . $m[2] : '' ) : home_url( '/' );
	}
	return $href;
}
/** The contact page with an interest chosen (what an "inquire" button does). */
function ci_conv_inquire( $interest = '' ) {
	$u = ci_page_url( 'contact' );
	return $interest !== '' ? add_query_arg( 'interest', rawurlencode( $interest ), $u ) : $u;
}

/* ---------- Section numbers ---------- */
/** The page numbers in section eyebrows (2.1, 2.2…), as site.js's PAGE_NUMS. */
const CI_CONV_PAGE_NUMS = [
	'jobs'      => '01',
	'credit'    => '02',
	'events'    => '03',
	'portfolio' => '04',
	'resume'    => '05',
	'advising'  => '06',
	'pathways'  => '07',
	'partners'  => '08',
	'contact'   => '09',
];
/** Sections whose eyebrow is the section number (SN() in site.js), and the home page's numbered ones (HN()). */
const CI_CONV_SN = [ 'credit.glance', 'credit.apply', 'credit.steps', 'credit.count', 'credit.faq', 'events.fair', 'events.expo', 'events.season', 'portfolio.guide', 'portfolio.students', 'portfolio.feedback', 'resume.guide', 'resume.feedback', 'partners.ways', 'partners.studios', 'partners.levels', 'contact.form', 'contact.meeting' ];
const CI_CONV_HN = [ 'home.path', 'home.partners', 'home.dates' ];

/* ---------- Converting a page ---------- */
/**
 * A page's content written as blocks: [ 'content' => markup, 'converted' => [ids], 'kept' => [ids] ].
 * Sections without a generator are kept as section blocks, with their number fixed (attribute num). A section that
 * already has a num (kept by an earlier conversion) keeps it, and the sections after it are numbered on from there.
 */
function ci_conv_page( $post ) {
	$post   = get_post( $post );
	$w      = ci_conv_wording( $post );
	$view   = ci_view_for_page( $post->ID );
	$page_n = CI_CONV_PAGE_NUMS[ $view ] ?? '';
	$sec_n  = 0;
	$home_n = 0;
	$gens   = ci_conv_generators();
	$out    = [];
	$from   = []; // the section each part of $out came from ('' for other blocks; 'expo.when*' for a feature)
	$done   = [];
	$kept   = [];
	foreach ( parse_blocks( (string) $post->post_content ) as $b ) {
		if ( 'ci/section' !== ( $b['blockName'] ?? '' ) ) {
			if ( trim( serialize_block( $b ) ) !== '' ) {
				$out[]  = serialize_block( $b );
				$from[] = '';
			}
			continue;
		}
		if ( ! empty( $b['attrs']['c'] ) ) { // a feature (only a live part) is already as it should be
			$out[]  = serialize_block( $b );
			$from[] = (string) ( $b['attrs']['s'] ?? '' ) . '*';
			continue;
		}
		$s   = (string) ( $b['attrs']['s'] ?? 'any.text' );
		$num = '';
		$had = (string) ( $b['attrs']['num'] ?? '' ); // a section kept by an earlier conversion keeps its number
		if ( in_array( $s, CI_CONV_SN, true ) && $page_n !== '' ) {
			if ( preg_match( '/^\d+\.(\d+)$/', $had, $m ) ) {
				$num   = $had;
				$sec_n = max( $sec_n, (int) $m[1] );
			} else {
				$num = (int) $page_n . '.' . ( ++$sec_n );
			}
		} elseif ( in_array( $s, CI_CONV_HN, true ) ) {
			if ( preg_match( '/^\d+$/', $had ) ) {
				$num    = $had;
				$home_n = max( $home_n, (int) $had );
			} else {
				$num = str_pad( (string) ( ++$home_n ), 2, '0', STR_PAD_LEFT );
			}
		}
		$t      = ci_clean_t( $b['attrs']['t'] ?? [] );
		$wb     = function ( $k, $as = '' ) use ( $w, $t ) {
			if ( array_key_exists( $k, $t ) ) {
				$v = $t[ $k ];
				return 'html' === $as ? ci_conv_kses( $v ) : ( 'text' === $as ? ci_conv_e( $v ) : $v );
			}
			return $w( $k, $as );
		};
		$html   = isset( $gens[ $s ] ) && empty( $b['attrs']['h'] ) ? call_user_func( $gens[ $s ], $wb, $num, $post, $b ) : null;
		$from[] = $s;
		if ( is_string( $html ) && '' !== $html ) {
			$out[]  = ci_conv_sec_attr( $html, $s );
			$done[] = $s;
		} else {
			if ( $num !== '' ) {
				$b['attrs']['num'] = $num;
			}
			$out[]  = serialize_block( $b );
			$kept[] = $s;
		}
	}
	if ( 'expo' === $view && $done && function_exists( 'ci_conv_expo_landing' ) ) {
		$out = ci_conv_expo_landing( $w, $from, $out ); // the Expo's landing order (1.43.0)
	}
	return [
		'content'   => implode( "\n\n", $out ),
		'converted' => $done,
		'kept'      => $kept,
	];
}

/* ---------- The generators: section id => fn( $w, $num, $post ) => block markup ---------- */
function ci_conv_generators() {
	static $g = null;
	if ( null !== $g ) {
		return $g;
	}
	$g = apply_filters( 'ci_conv_generators', ci_conv_generators_list() );
	return $g;
}

/** The page heading: breadcrumbs, eyebrow ("02 · For students"), the page title, the intro and, when $lede2 isn't empty, a second intro paragraph; $after is block markup appended after them (Community's intro button). */
function ci_conv_head( $num, $aud, $lede, $lede2 = '', $after = '' ) {
	return ci_b_group(
		[
			'<!-- wp:ci/breadcrumbs /-->',
			ci_b_p( ( $num !== '' ? ci_conv_e( $num ) . ' · ' : '' ) . $aud, 'eyebrow' ),
			'<!-- wp:post-title {"level":1} /-->',
			$lede !== '' ? ci_b_p( $lede, 'lede' ) : '',
			$lede2 !== '' ? ci_b_p( $lede2, 'lede' ) : '',
			$after,
		],
		'',
		'wide',
		null,
		'',
		'ci-phead'
	);
}
