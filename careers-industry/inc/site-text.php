<?php
/**
 * The site's wording: defaults and cleaning.
 *
 * The default wording stays in the code next to where it's used (site.js T()/TD(), PHP ci_t()); tools/site-text.js
 * collects it into inc/site-text.json. Page wording is saved in each page's section blocks (sections.php). The
 * footer's wording is saved in the option ci_site_text and edited in Appearance › Footer.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CI_TEXT_OPT  = 'ci_site_text';
const CI_TEXT_HIST = 'ci_site_text_hist';

/** Every editable field: key => [ 'd' => default, 'm' => labels/help, 'html' => bool ]. */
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
		return $html ? wp_kses( $v, ci_text_allowed_html() ) : html_entity_decode( strip_tags( preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $v ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // no trimming: some fields start or end with a space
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
			$d = is_array( $default ) ? ( $default[ $k ] ?? ( $list && $default ? $default[0] : null ) ) : null;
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
			if ( $v === null || gettype( $v ) !== gettype( $f['d'] ) ) {
				continue;
			}
		}
		$was = array_key_exists( $k, $saved ) ? $saved[ $k ] : $f['d'];
		if ( $v === null || $v === $f['d'] ) {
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
		update_option( CI_TEXT_OPT, $saved, true );
		update_option( CI_TEXT_HIST, $hist, false ); }
	return $n;
}

/* ---------- Appearance › Footer ---------- */
add_action(
	'admin_menu',
	function () {
		// With the Core plugin, the footer sits in Site Content next to Menus; otherwise under Appearance.
		if ( ! empty( $GLOBALS['admin_page_hooks']['cic-content'] ) ) {
			add_submenu_page( 'cic-content', 'Footer', 'Footer', 'edit_theme_options', 'ci-footer', 'ci_footer_page' );
		} else {
			add_theme_page( 'Footer', 'Footer', 'edit_theme_options', 'ci-footer', 'ci_footer_page' );
		}
	},
	20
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
			if ( strpos( $k, 'Header & footer|' ) !== 0 || ! isset( $in[ md5( $k ) ] ) ) {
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
function ci_footer_page() {
	$saved = ci_text_saved();
	echo '<div class="wrap"><h1>Footer</h1>';
	if ( isset( $_GET['saved'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>Saved.</p></div>';
	}
	echo '<p style="max-width:720px">The wording in the band above the footer and in the footer itself. Footer links are in <a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">Menus</a>. The page sections are edited on each page. Leave a box empty to use the original wording.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'ci_footer_save' );
	echo '<input type="hidden" name="ci_footer_save" value="1"><table class="form-table" role="presentation"><tbody>';
	foreach ( ci_text_fields() as $k => $f ) {
		if ( strpos( $k, 'Header & footer|' ) !== 0 ) {
			continue;
		}
		$v     = isset( $saved[ $k ] ) ? $saved[ $k ] : $f['d'];
		$id    = md5( $k );
		$shown = $f['html'] ? str_replace( '&amp;', '&', $v ) : $v;
		echo '<tr><th scope="row"><label for="f-' . esc_attr( $id ) . '">' . esc_html( str_replace( ' › ', ': ', substr( $k, strlen( 'Header & footer|' ) ) ) ) . '</label></th><td>';
		echo '<input class="large-text" id="f-' . esc_attr( $id ) . '" name="ci_f[' . esc_attr( $id ) . ']" value="' . esc_attr( $shown ) . '">';
		if ( $f['html'] ) {
			echo '<p class="description">&lt;i&gt;italic&lt;/i&gt; and &lt;b&gt;bold&lt;/b&gt; work here.</p>';
		}
		if ( isset( $saved[ $k ] ) ) {
			echo ' <button class="button-link" name="ci_reset" value="' . esc_attr( $id ) . '">Back to the original</button>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
	submit_button( 'Save' );
	echo '</form></div>';
}
