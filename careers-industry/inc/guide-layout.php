<?php
/**
 * Portfolio guide layout data (1.12.0). The example pages are drawn from frames: the defaults ship as
 * assets/data/pg-layout-<type>.json (measured by tools/guide-capture.js), and changed pages are saved on the
 * Portfolio page in the post meta _ci_guide_layout, which keeps revisions and only Administrators can write.
 * The "Guide layouts" setting (Careers & Industry › Settings › Guides) can switch back to drawing by code alone.
 * Format: inc/guide-layout.md.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const CI_GL_META = '_ci_guide_layout';
const CI_GL_OPT  = 'ci_guide_layouts';
const CI_GL_TYPES = [ 'image', 'drawing', 'text', 'list', 'quote', 'stat', 'color', 'smart', 'table', 'group' ];

function ci_gl_mode() { return get_option( CI_GL_OPT, 'layout' ) === 'classic' ? 'classic' : 'layout'; }

/** A design type's default layout, from its shipped file. */
function ci_gl_default( $type ) {
	$type = preg_replace( '/[^a-z0-9]/', '', (string) $type );
	$f = CI_THEME_DIR . 'assets/data/pg-layout-' . $type . '.json';
	if ( ! $type || ! is_readable( $f ) ) return null;
	$d = json_decode( (string) file_get_contents( $f ), true );
	return is_array( $d ) ? $d : null;
}

/** HTML a frame may hold: the site's simple tags, plus figures, images, tables and drawing placeholders. */
function ci_gl_allowed_html( $rich = true ) {
	if ( ! $rich ) return [ 'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'br' => [] ];
	$a = ci_text_allowed_html(); $c = [ 'class' => true, 'style' => true, 'data-k' => true ];
	foreach ( [ 'div', 'span', 'p', 'h3', 'h4', 'h5', 'figure', 'figcaption', 'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'blockquote', 'b', 'i', 'small', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td' ] as $t ) $a[ $t ] = ( $a[ $t ] ?? [] ) + $c;
	$a['i']['data-art'] = true; $a['td']['colspan'] = true; $a['th']['colspan'] = true;
	$a['img'] = [ 'data-ci' => true ]; $a['div']['data-pf'] = true; foreach ( [ 'p', 'h3', 'h5', 'figure', 'ul', 'blockquote', 'dl', 'table' ] as $t ) $a[ $t ]['data-pf'] = true;
	return $a;
}
function ci_gl_url( $u ) { $u = esc_url_raw( (string) $u, [ 'http', 'https' ] ); return $u; }
/** An image: an attachment's address, its sizes, focal point, zoom and fit. */
function ci_gl_clean_img( $c ) {
	$sizes = [];
	foreach ( array_slice( (array) ( $c['sizes'] ?? [] ), 0, 12 ) as $x ) { $u = ci_gl_url( $x['u'] ?? '' ); if ( $u && (int) ( $x['w'] ?? 0 ) > 0 ) $sizes[] = [ 'u' => $u, 'w' => (int) $x['w'] ]; }
	return [ 'k' => 'image', 'id' => (int) ( $c['id'] ?? 0 ), 'url' => ci_gl_url( $c['url'] ?? '' ), 'sizes' => $sizes, 'alt' => sanitize_text_field( (string) ( $c['alt'] ?? '' ) ),
		'fit' => ( $c['fit'] ?? '' ) === 'contain' ? 'contain' : 'cover', 'fx' => max( 0, min( 100, round( (float) ( $c['fx'] ?? 50 ), 2 ) ) ), 'fy' => max( 0, min( 100, round( (float) ( $c['fy'] ?? 50 ), 2 ) ) ), 'z' => max( 1, min( 4, round( (float) ( $c['z'] ?? 1 ), 3 ) ) ) ];
}
/** A frame's own content (c), cleaned by kind. */
function ci_gl_clean_content( $c ) {
	if ( ! is_array( $c ) ) return null;
	$k = (string) ( $c['k'] ?? '' ); $h = fn( $v, $rich = false ) => wp_kses( (string) $v, ci_gl_allowed_html( $rich ) );
	$o = [ 'k' => $k ];
	foreach ( [ 'st' => [ 'heading', 'label', 'lead', 'body', 'caption' ], 'al' => [ 'left', 'center', 'right' ], 'col' => [ 'navy', 'orange', 'tint', 'mist', 'paper', 'white', 'rust' ] ] as $key => $ok ) if ( in_array( $c[ $key ] ?? '', $ok, true ) ) $o[ $key ] = $c[ $key ];
	if ( ! empty( $c['inv'] ) ) $o['inv'] = 1;
	if ( isset( $c['cap'] ) && $c['cap'] !== '' ) $o['cap'] = $h( $c['cap'] );
	switch ( $k ) {
		case 'text': case 'quote': $o['html'] = $h( $c['html'] ?? '' ); break;
		case 'stat': $o['html'] = $h( $c['html'] ?? '' ); $o['num'] = $h( $c['num'] ?? '' ); break;
		case 'list': $o['items'] = array_values( array_map( $h, array_slice( (array) ( $c['items'] ?? [] ), 0, 40 ) ) ); break;
		case 'color': break;
		case 'smart': if ( ! in_array( $c['s'] ?? '', [ 'prog', 'tl', 'qr' ], true ) ) return null; $o['s'] = $c['s']; break;
		case 'art': $o['art'] = preg_replace( '/[^a-z0-9]/', '', (string) ( $c['art'] ?? '' ) ); if ( isset( $c['n'] ) && $c['n'] !== '' && $c['n'] !== null ) $o['n'] = (int) $c['n']; break;
		case 'image': $o = ci_gl_clean_img( $c ) + $o; break;
		case 'html':
			// images inside a copied block are kept as <img data-ci="…">, their settings as URL-encoded JSON
			$html = preg_replace_callback( '/<img data-ci="([^"]*)"\s*\/?>/', function ( $m ) { $j = json_decode( rawurldecode( $m[1] ), true ); return is_array( $j ) ? '<img data-ci="' . rawurlencode( wp_json_encode( ci_gl_clean_img( $j ) ) ) . '">' : ''; }, (string) ( $c['html'] ?? '' ) );
			$o['html'] = wp_kses( $html, ci_gl_allowed_html( true ) ); break;
		default: return null;
	}
	return $o;
}
/** One page of frames, cleaned: known keys, numbers in range, short ids. Returns null if it isn't a page. */
function ci_gl_clean_page( $p ) {
	if ( ! is_array( $p ) || empty( $p['id'] ) ) return null;
	$num = fn( $v, $lo, $hi ) => max( $lo, min( $hi, round( (float) $v, 4 ) ) );
	$id = preg_replace( '/[^a-z0-9_~-]/i', '', (string) $p['id'] );
	if ( ! empty( $p['del'] ) ) return [ 'id' => $id, 'del' => 1 ];
	if ( ! is_array( $p['frames'] ?? null ) ) return null;
	$out = [ 'id' => $id, 'h' => $num( $p['h'] ?? 0, 0, 20000 ), 'frames' => [] ];
	if ( isset( $p['w'] ) ) $out['w'] = $num( $p['w'], 0, 5000 );
	if ( ! empty( $p['add'] ) ) { $out['add'] = 1; $out['sec'] = preg_replace( '/[^a-z0-9_-]/i', '', (string) ( $p['sec'] ?? '' ) ); }
	if ( isset( $p['cls'] ) && is_string( $p['cls'] ) ) $out['cls'] = preg_replace( '/[^a-z0-9 _-]/i', '', $p['cls'] ); // an added page's classes, or a step's own page's
	if ( isset( $p['kids'] ) && is_array( $p['kids'] ) ) foreach ( $p['kids'] as $k => $n ) if ( preg_match( '/^[0-9.]{0,40}$/', (string) $k ) ) $out['kids'][ (string) $k ] = (int) $n;
	foreach ( array_slice( $p['frames'], 0, 200 ) as $f ) {
		if ( ! is_array( $f ) ) continue;
		$src = (string) ( $f['src'] ?? '' ); $c = isset( $f['c'] ) ? ci_gl_clean_content( $f['c'] ) : null;
		if ( $src !== '' && ! preg_match( '/^\d+(\.\d+){0,8}$/', $src ) ) continue;
		if ( $src === '' && ! $c ) continue;
		$x = [
			'id'   => substr( preg_replace( '/[^a-z0-9_~-]/i', '', (string) ( $f['id'] ?? '' ) ), 0, 40 ),
			'type' => in_array( $f['type'] ?? '', CI_GL_TYPES, true ) ? $f['type'] : 'group',
			'role' => substr( preg_replace( '/[^a-z0-9_-]/i', '', (string) ( $f['role'] ?? '' ) ), 0, 30 ),
			'x' => $num( $f['x'] ?? 0, -100, 200 ), 'y' => $num( $f['y'] ?? 0, -100, 200 ), 'w' => $num( $f['w'] ?? 0, 0, 300 ), 'h' => $num( $f['h'] ?? 0, 0, 300 ),
			'z' => max( 0, min( 99, (int) ( $f['z'] ?? 0 ) ) ),
		];
		if ( $src !== '' ) $x = [ 'src' => $src ] + $x;
		if ( $src === '' && preg_match( '/^\d+(\.\d+){0,8}$/', (string) ( $f['near'] ?? '' ) ) ) $x['near'] = (string) $f['near'];
		if ( $c ) $x['c'] = $c;
		if ( in_array( $f['g'] ?? '', [ 'up', 'mid' ], true ) ) $x['g'] = $f['g'];
		foreach ( [ 'fit', 'lock', 'hide', 'del' ] as $b ) if ( ! empty( $f[ $b ] ) ) $x[ $b ] = 1;
		$out['frames'][] = $x;
	}
	return $out['frames'] || ! empty( $out['add'] ) ? $out : null;
}
/** Saved changes: [ type => [ web|pdf => [ pages => [ page id => page ], order => [ page ids ] ] ] ]. */
function ci_gl_clean_saved( $v ) {
	$out = [];
	foreach ( (array) $v as $type => $fmts ) {
		if ( ! preg_match( '/^[a-z0-9]{1,12}$/', (string) $type ) || ! is_array( $fmts ) ) continue;
		foreach ( [ 'web', 'pdf' ] as $fmt ) {
			foreach ( (array) ( $fmts[ $fmt ]['pages'] ?? [] ) as $id => $p ) { $c = ci_gl_clean_page( $p ); if ( $c && $c['id'] === (string) $id ) $out[ $type ][ $fmt ]['pages'][ $c['id'] ] = $c; }
			if ( ! empty( $fmts[ $fmt ]['order'] ) && is_array( $fmts[ $fmt ]['order'] ) ) $out[ $type ][ $fmt ]['order'] = array_values( array_filter( array_map( fn( $id ) => preg_replace( '/[^a-z0-9_~-]/i', '', (string) $id ), array_slice( $fmts[ $fmt ]['order'], 0, 80 ) ) ) );
		}
	}
	return $out;
}

add_action( 'init', function () {
	register_post_meta( 'page', CI_GL_META, [
		'single' => true, 'type' => 'object', 'default' => [], 'revisions_enabled' => true,
		'sanitize_callback' => 'ci_gl_clean_saved',
		'auth_callback' => fn() => current_user_can( 'manage_options' ),
		'show_in_rest' => [ 'schema' => [ 'type' => 'object', 'additionalProperties' => true, 'context' => [ 'edit' ] ] ],
	] );
} );

/** What site.js gets: the mode, where the files are, the first type's layout inline, and any saved changes. */
function ci_gl_front( $post_id, $all = false ) {
	$d = [ 'mode' => ci_gl_mode(), 'url' => trailingslashit( CI_THEME_URI . 'assets/data' ), 'v' => CI_THEME_VERSION, 'ex' => (object) [] ];
	if ( $d['mode'] === 'classic' ) return $d;
	$types = $all ? array_map( fn( $f ) => preg_replace( '/^pg-layout-|\.json$/', '', basename( $f ) ), (array) glob( CI_THEME_DIR . 'assets/data/pg-layout-*.json' ) ) : [ 'id' ];
	$ex = []; foreach ( $types as $t ) { $x = ci_gl_default( $t ); if ( $x ) $ex[ $t ] = $x; }
	$d['ex'] = (object) $ex;
	$saved = $post_id ? ci_gl_clean_saved( get_post_meta( $post_id, CI_GL_META, true ) ) : [];
	if ( $saved ) $d['saved'] = $saved;
	return $d;
}
add_filter( 'ci_front_data', function ( $data ) {
	if ( ( $data['view'] ?? '' ) === 'portfolio' && is_singular() ) $data['pgLayout'] = ci_gl_front( get_queried_object_id() );
	return $data;
}, 20 );

/* ---------- Settings › Guides ---------- */
function ci_guide_settings_form() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$m = ci_gl_mode();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="max-width:760px">';
	wp_nonce_field( 'ci_guide_layouts' );
	echo '<input type="hidden" name="action" value="ci_guide_layouts"><h2>Portfolio guide layouts</h2>';
	echo '<p>The portfolio guide’s example pages are drawn from layout data, which the upcoming layout editor will change. If something on those pages ever looks wrong, switch back to the original drawing while it’s fixed.</p><fieldset>';
	foreach ( [ 'layout' => [ 'Layout data', 'Draw the example pages from their layouts (recommended).' ], 'classic' => [ 'Classic', 'Draw them the way the theme did before 1.12.0. Saved layout changes are ignored, not lost.' ] ] as $k => [ $l, $h ] )
		echo '<p><label><input type="radio" name="mode" value="' . esc_attr( $k ) . '"' . checked( $m, $k, false ) . '> <b>' . esc_html( $l ) . '</b> — ' . esc_html( $h ) . '</label></p>';
	echo '</fieldset>';
	submit_button( 'Save' );
	echo '</form>';
}
add_action( 'admin_post_ci_guide_layouts', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );
	check_admin_referer( 'ci_guide_layouts' );
	update_option( CI_GL_OPT, ( $_POST['mode'] ?? '' ) === 'classic' ? 'classic' : 'layout', false );
	wp_safe_redirect( add_query_arg( 'settings-updated', 1, wp_get_referer() ?: admin_url() ) ); exit;
} );
