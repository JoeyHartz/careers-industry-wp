<?php
/**
 * The site's wording: defaults and cleaning.
 *
 * The default wording stays in the code next to where it's used (site.js T()/TD(), PHP ci_t()); tools/site-text.js
 * collects it into inc/site-text.json. Page wording is saved in each page's section blocks (sections.php). The
 * page-not-found page's and the site's messages' wording is saved in the option ci_site_text and edited in Site Content ›
 * Site messages. The header and footer are template parts (parts.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CI_TEXT_OPT  = 'ci_site_text';
const CI_TEXT_HIST = 'ci_site_text_hist';

/** Every editable field: key => [ 'd' => default, 'm' => labels/help, 'html' => bool, 'h' => bool ]. */
function ci_text_fields() {
	static $f = null;
	if ( $f !== null ) {
		return $f;
	}
	$f = [];
	foreach ( (array) ( ci_sections_json()['fields'] ?? [] ) as $x ) { // one read of site-text.json per request, shared with the sections code
		if ( empty( $x['k'] ) ) {
			continue;
		}
		// the resume guide's wording is all edited with bold, italic and links in its window
		$rich         = strpos( $x['k'], 'Resume guide|' ) === 0 || strpos( $x['k'], 'Resume|Section by section' ) === 0;
		$f[ $x['k'] ] = [
			'd'    => $x['d'],
			'm'    => $x['m'] ?? null,
			'html' => $rich || ci_text_is_html( $x['d'] ),
			'h'    => (bool) preg_match( '/Heading|Headline|Eyebrow/i', (string) substr( strstr( $x['k'], '|' ), 1 ) ), // a heading, headline or eyebrow: never italic
		];
	}
	return $f;
}
/** A field takes HTML (and is stored with entities) if its default wording uses any. */
function ci_text_is_html( $v ) {
	if ( is_string( $v ) ) {
		return (bool) preg_match( '/<[a-z\/]|&[a-z#][a-z0-9]*;/i', $v );
	}
	if ( is_array( $v ) ) {
		foreach ( $v as $x ) {
			if ( ci_text_is_html( $x ) ) {
				return true;
			}
		}
	}
	return false;
}

/** Wording without italic tags (<i>, <em>): their text stays. Headings are never italic (site.js does the same in T()). */
function ci_text_unitalic( $v ) {
	if ( is_string( $v ) ) {
		return preg_replace( '@</?(?:i|em)(?:\\s[^>]*)?>@i', '', $v );
	}
	if ( is_array( $v ) ) {
		return array_map( 'ci_text_unitalic', $v );
	}
	return $v;
}

/** Saved edits (only the fields someone changed). */
function ci_text_saved() {
	$o = get_option( CI_TEXT_OPT, [] );
	return is_array( $o ) ? array_intersect_key( $o, ci_text_fields() ) : [];
}

/** PHP-side wording: ci_t( 'Group|Label', 'Default' ). */
function ci_t( $key, $default ) {
	// reads the saved edits directly: keys come from the code, so there's no need to load the 150 KB field list here
	static $s = null;
	if ( $s === null ) {
		$s = get_option( CI_TEXT_OPT, [] );
		if ( ! is_array( $s ) ) {
			$s = [];
		}
	}
	return isset( $s[ $key ] ) && is_string( $s[ $key ] ) ? $s[ $key ] : $default;
}

/* ---------- Saving ---------- */
function ci_text_allowed_html() {
	$c = [ 'class' => true ];
	return [
		'i'          => $c,
		'b'          => $c,
		'em'         => $c,
		'strong'     => $c,
		'u'          => $c,
		'br'         => [],
		'small'      => $c,
		'sup'        => [],
		'sub'        => [],
		'code'       => $c,
		'span'       => $c,
		'p'          => $c,
		'ul'         => $c,
		'ol'         => $c,
		'li'         => $c,
		'dl'         => $c,
		'dt'         => $c,
		'dd'         => $c,
		'blockquote' => $c,
		'a'          => [
			'href'   => true,
			'class'  => true,
			'target' => true,
			'rel'    => true,
			'title'  => true,
		],
		'button'     => [
			'type'   => true,
			'class'  => true,
			'data-*' => true,
		],
	];
}
/**
 * Plain wording: text only. Entities are decoded before tags are stripped, again until nothing changes, so an encoded
 * tag (&lt;img …&gt;) can't come back as a real one; any angle bracket left is dropped. site.js draws wording as HTML,
 * so plain wording must never be able to form a tag. A line break (<br>) becomes one space first, so the words on
 * either side of it, saved while the field still took HTML, don't run together.
 */
function ci_text_plain( $v ) {
	$v = preg_replace( '@[ \t]*<br\s*/?>[ \t]*@i', ' ', (string) $v );
	$v = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $v );
	for ( $i = 0; $i < 5; $i++ ) {
		$was = $v;
		$v   = strip_tags( html_entity_decode( $v, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( $v === $was ) {
			break;
		}
	}
	return str_replace( [ '<', '>' ], '', $v );
}
/** Clean one value the way its field takes it. Returns null if it isn't a usable value. */
function ci_text_clean( $v, $html, $default, $depth = 0 ) {
	if ( $depth > 12 ) {
		return null;
	}
	if ( is_string( $v ) ) {
		$v = str_replace( "\r\n", "\n", $v );
		if ( is_string( $default ) && preg_match( '#^(https?://|mailto:)#', $default ) ) {
			$u = esc_url_raw( trim( $v ) );
			return $u === '' && trim( $v ) !== '' ? null : $u; } // a link that isn't safe keeps the old one
		return $html ? wp_kses( $v, ci_text_allowed_html() ) : ci_text_plain( $v ); // no trimming: some fields start or end with a space
	}
	if ( is_bool( $v ) || is_int( $v ) || is_float( $v ) ) {
		return $v;
	}
	if ( $v === null ) {
		return null;
	}
	if ( is_array( $v ) ) {
		$out  = [];
		$list = $v === [] || array_keys( $v ) === range( 0, count( $v ) - 1 );
		foreach ( $v as $k => $x ) {
			if ( ! $list && ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,30}$/', (string) $k ) ) {
				continue;
			}
			$d = is_array( $default ) ? ( $default[ $k ] ?? ( $list && $default ? ( $default[0] ?? null ) : null ) ) : null;
			$c = ci_text_clean( $x, $html, $d, $depth + 1 );
			if ( $c === null ) {
				continue;
			}
			if ( $list ) {
				$out[] = $c;
			} else {
				$out[ $k ] = $c;
			}
		}
		return $out;
	}
	return null;
}
/** Save edits: [ key => value | null to go back to the default ]. Returns the number of fields changed. */
function ci_text_save( array $changes ) {
	$fields = ci_text_fields();
	$saved  = ci_text_saved();
	$hist   = (array) get_option( CI_TEXT_HIST, [] );
	$n      = 0;
	$who    = wp_get_current_user()->display_name;
	foreach ( $changes as $k => $v ) {
		if ( ! isset( $fields[ $k ] ) ) {
			continue;
		}
		$f = $fields[ $k ];
		if ( $v !== null ) {
			$v = ci_text_clean( $v, $f['html'], $f['d'] );
			$v = $f['h'] ? ci_text_unitalic( $v ) : $v;
			if ( $v === null || gettype( $v ) !== gettype( $f['d'] ) ) {
				continue;
			}
		}
		$was = array_key_exists( $k, $saved ) ? $saved[ $k ] : $f['d'];
		if ( $v === null || $v === $f['d'] || ( $f['h'] && $v === ci_text_unitalic( $f['d'] ) ) ) { // a heading's original, saved as shown (without its italics), is the original
			if ( ! array_key_exists( $k, $saved ) ) {
				continue;
			} unset( $saved[ $k ] );
		} elseif ( $v === $was ) {
			continue;
		} else {
			$saved[ $k ] = $v;
		}
			$h = (array) ( $hist[ $k ] ?? [] );
			array_unshift(
				$h,
				[
					'v' => $was,
					't' => time(),
					'u' => $who,
				]
			);
		$hist[ $k ] = array_slice( $h, 0, 5 );
		$n++;
	}
	if ( $n ) {
		// keep the old Header & footer wording: header and footer blocks placed straight in a template customized before 1.24 read it (parts.php)
		$all = get_option( CI_TEXT_OPT, [] );
		$old = is_array( $all ) ? array_filter( $all, fn( $k ) => strpos( (string) $k, 'Header & footer|' ) === 0 && ! isset( $fields[ $k ] ), ARRAY_FILTER_USE_KEY ) : [];
		update_option( CI_TEXT_OPT, $saved + $old, true );
		update_option( CI_TEXT_HIST, $hist, false ); }
	return $n;
}

/* ---------- Site Content's tools (Appearance without the plugin) ---------- */
/** Adds one of the theme's admin tools: under Site Content with the Core plugin, under Appearance without it. */
function ci_admin_tool_page( $title, $menu, $cap, $slug, $fn ) {
	if ( ! empty( $GLOBALS['admin_page_hooks']['cic-content'] ) ) {
		add_submenu_page( 'cic-content', $title, $menu, $cap, $slug, $fn );
	} else {
		add_theme_page( $title, $menu, $cap, $slug, $fn );
	}
}
/** The address of one of the theme's admin tools, in whichever menu it sits. */
function ci_admin_tool_url( $slug, $args = [] ) {
	return add_query_arg( array_merge( [ 'page' => $slug ], $args ), admin_url( function_exists( 'cic_admin_url' ) ? 'admin.php' : 'themes.php' ) );
}
add_action(
	'admin_menu',
	function () {
		ci_admin_tool_page( 'Site messages', 'Site messages', 'edit_theme_options', 'ci-footer', 'ci_footer_page' );
	},
	20
);
/* The tools used to sit under Appearance: their old addresses there open them in Site Content (before WordPress checks the page). */
add_action(
	'admin_menu',
	function () {
		$page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen to open
		if ( 'themes.php' === ( $GLOBALS['pagenow'] ?? '' ) && in_array( $page, [ 'ci-footer', 'ci-snapshots', 'ci-convert' ], true ) && ! empty( $GLOBALS['admin_page_hooks']['cic-content'] ) && 'get' === sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) ) {
			wp_safe_redirect( ci_admin_tool_url( $page, array_diff_key( wp_unslash( $_GET ), [ 'page' => 1 ] ) ) );
			exit;
		}
	},
	PHP_INT_MAX
);
add_action(
	'admin_init',
	function () {
		if ( empty( $_POST['ci_footer_save'] ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		check_admin_referer( 'ci_footer_save' );
		$in      = (array) wp_unslash( $_POST['ci_f'] ?? [] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value goes through ci_text_clean() for its field
		$changes = [];
		foreach ( ci_text_fields() as $k => $f ) {
			if ( ! ci_text_sitewide( $k ) || ! isset( $in[ md5( $k ) ] ) ) {
				continue;
			}
			$v             = (string) $in[ md5( $k ) ];
			$changes[ $k ] = ( ! empty( $_POST['ci_reset'] ) && $_POST['ci_reset'] === md5( $k ) ) || trim( $v ) === '' ? null : ( $f['html'] ? str_replace( '&', '&amp;', str_replace( '&amp;', '&', $v ) ) : $v );
		}
		$n = ci_text_save( $changes );
		wp_safe_redirect(
			add_query_arg(
				[
					'page'  => 'ci-footer',
					'saved' => $n,
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
);
/** Wording that isn't part of any page, edited on the Site messages screen: group => heading. (The header and footer are template parts: parts.php.) */
const CI_SITEWIDE_TEXT = [
	'Not found' => 'Page not found',
	'Messages'  => 'Messages (pop-ups and status lines)',
	'Site tour' => 'Site tour',
];
function ci_text_sitewide( $key ) {
	return isset( CI_SITEWIDE_TEXT[ strstr( (string) $key, '|', true ) ] );
}
function ci_footer_page() {
	$saved = ci_text_saved();
	echo '<div class="wrap ci-sitewide"><h1>Site messages</h1>';
	if ( isset( $_GET['saved'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>Saved.</p></div>';
	}
	$part = fn( $slug ) => admin_url( 'site-editor.php?postType=wp_template_part&postId=' . rawurlencode( get_stylesheet() . '//' . $slug ) . '&canvas=edit' );
	echo '<p style="max-width:720px">Wording that isn’t part of a single page: the page-not-found page, and the short messages the site shows (for example after saving a job). Each page’s own wording is edited on that page. Leave a box empty to use the original wording.</p>';
	echo '<p style="max-width:720px"><strong>The header and footer</strong> are edited in the Site Editor: <a href="' . esc_url( $part( 'header' ) ) . '">Header</a> · <a href="' . esc_url( $part( 'footer' ) ) . '">Footer</a>. Their links are in <a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">Menus</a>.</p>';
	echo '<p><label class="screen-reader-text" for="ci-sw-q">Find wording</label><input type="search" id="ci-sw-q" class="regular-text" placeholder="Find wording…"> <span class="description" id="ci-sw-n"></span></p>';
	echo '<form method="post">';
	wp_nonce_field( 'ci_footer_save' );
	echo '<input type="hidden" name="ci_footer_save" value="1">';
	// the form's first submit button, so Enter in a box saves rather than pressing the first "Back to the original"
	echo '<button type="submit" class="ci-sw-default" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">Save</button>';
	$fields = ci_text_fields();
	foreach ( CI_SITEWIDE_TEXT as $group => $heading ) {
		echo '<h2 class="ci-sw-g">' . esc_html( $heading ) . '</h2><table class="form-table" role="presentation"><tbody>';
		foreach ( $fields as $k => $f ) {
			if ( strpos( $k, $group . '|' ) !== 0 ) {
				continue;
			}
			$v     = isset( $saved[ $k ] ) ? $saved[ $k ] : $f['d'];
			$id    = md5( $k );
			$shown = $f['html'] ? str_replace( '&amp;', '&', $v ) : $v;
			$label = str_replace( ' › ', ': ', substr( $k, strlen( $group ) + 1 ) );
			echo '<tr class="ci-sw-row" data-q="' . esc_attr( strtolower( $label . ' ' . wp_strip_all_tags( $shown ) ) ) . '"><th scope="row"><label for="f-' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
			echo '<input class="large-text" id="f-' . esc_attr( $id ) . '" name="ci_f[' . esc_attr( $id ) . ']" value="' . esc_attr( $shown ) . '">';
			$notes = [];
			if ( $f['html'] ) {
				$notes[] = '&lt;i&gt;italic&lt;/i&gt; and &lt;b&gt;bold&lt;/b&gt; work here.';
			}
			if ( preg_match_all( '/\{(\w+)\}/', (string) $f['d'], $m ) ) {
				$notes[] = 'Keep ' . esc_html( implode( ', ', array_map( fn( $x ) => '{' . $x . '}', array_unique( $m[1] ) ) ) ) . ': filled in when it’s shown.';
			}
			if ( $notes ) {
				echo '<p class="description">' . implode( ' ', $notes ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed text and escaped names above
			}
			if ( isset( $saved[ $k ] ) ) {
				echo ' <button type="submit" class="button-link" name="ci_reset" value="' . esc_attr( $id ) . '">Back to the original</button>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
	submit_button( 'Save' );
	echo '</form></div>';
	echo "<script>(function(){var q=document.getElementById('ci-sw-q'),n=document.getElementById('ci-sw-n');q.addEventListener('input',function(){var v=q.value.trim().toLowerCase(),c=0;document.querySelectorAll('.ci-sw-row').forEach(function(r){var on=!v||r.dataset.q.indexOf(v)>-1;r.hidden=!on;if(on)c++;});document.querySelectorAll('.form-table').forEach(function(t){var any=t.querySelector('.ci-sw-row:not([hidden])');t.hidden=!any;t.previousElementSibling.hidden=!any;});n.textContent=v?c+(c===1?' match':' matches'):'';});})();</script>";
}
