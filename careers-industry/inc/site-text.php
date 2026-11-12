<?php
/**
 * Site Text: the wording on the theme's pages, edited in WordPress (Careers & Industry › Site Text).
 *
 * The default wording stays in the code next to where it's used (site.js T()/TD(), PHP ci_t()); tools/site-text.js
 * collects it into inc/site-text.json. Only edits are saved (option ci_site_text), so a theme update that changes a
 * default still shows the new default anywhere nobody has edited. The last five versions of each edited field are
 * kept (option ci_site_text_hist) so a change can be undone.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const CI_TEXT_OPT  = 'ci_site_text';
const CI_TEXT_HIST = 'ci_site_text_hist';

/** Every editable field: key => [ 'd' => default, 'm' => labels/help, 'html' => bool ]. */
function ci_text_fields() {
	static $f = null;
	if ( $f !== null ) return $f;
	$f = [];
	$j = json_decode( (string) @file_get_contents( CI_THEME_DIR . 'inc/site-text.json' ), true );
	foreach ( (array) ( $j['fields'] ?? [] ) as $x ) {
		if ( empty( $x['k'] ) ) continue;
		$f[ $x['k'] ] = [ 'd' => $x['d'], 'm' => $x['m'] ?? null, 'html' => ci_text_is_html( $x['d'] ) ];
	}
	return $f;
}
/** A field takes HTML (and is stored with entities) if its default wording uses any. */
function ci_text_is_html( $v ) {
	if ( is_string( $v ) ) return (bool) preg_match( '/<[a-z\/]|&[a-z#][a-z0-9]*;/i', $v );
	if ( is_array( $v ) ) { foreach ( $v as $x ) if ( ci_text_is_html( $x ) ) return true; }
	return false;
}

/** Saved edits (only the fields someone changed). */
function ci_text_saved() {
	$o = get_option( CI_TEXT_OPT, [] );
	return is_array( $o ) ? array_intersect_key( $o, ci_text_fields() ) : [];
}

/** PHP-side wording: ci_t( 'Group|Label', 'Default' ). */
function ci_t( $key, $default ) {
	static $s = null; if ( $s === null ) $s = ci_text_saved();
	return isset( $s[ $key ] ) && is_string( $s[ $key ] ) ? $s[ $key ] : $default;
}

/* Hand edits to the site script. */
add_filter( 'ci_front_data', function ( $data ) { $data['text'] = (object) ci_text_saved(); return $data; } );

/* ---------- Saving ---------- */
function ci_text_allowed_html() {
	$c = [ 'class' => true ];
	return [
		'i' => $c, 'b' => $c, 'em' => $c, 'strong' => $c, 'u' => $c, 'br' => [], 'small' => $c, 'sup' => [], 'sub' => [], 'code' => $c, 'span' => $c, 'p' => $c,
		'ul' => $c, 'ol' => $c, 'li' => $c, 'dl' => $c, 'dt' => $c, 'dd' => $c, 'blockquote' => $c,
		'a' => [ 'href' => true, 'class' => true, 'target' => true, 'rel' => true, 'title' => true ],
		'button' => [ 'type' => true, 'class' => true, 'data-*' => true ],
	];
}
/** Clean one value the way its field takes it. Returns null if it isn't a usable value. */
function ci_text_clean( $v, $html, $default, $depth = 0 ) {
	if ( $depth > 12 ) return null;
	if ( is_string( $v ) ) {
		$v = str_replace( "\r\n", "\n", $v );
		if ( is_string( $default ) && preg_match( '#^(https?://|mailto:)#', $default ) ) { $u = esc_url_raw( trim( $v ) ); return $u === '' && trim( $v ) !== '' ? null : $u; } // a link that isn't safe keeps the old one
		return $html ? wp_kses( $v, ci_text_allowed_html() ) : strip_tags( preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $v ) ); // no trimming: some fields start or end with a space
	}
	if ( is_bool( $v ) || is_int( $v ) || is_float( $v ) ) return $v;
	if ( $v === null ) return null;
	if ( is_array( $v ) ) {
		$out = []; $list = $v === [] || array_keys( $v ) === range( 0, count( $v ) - 1 );
		foreach ( $v as $k => $x ) {
			if ( ! $list && ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,30}$/', (string) $k ) ) continue;
			$d = is_array( $default ) ? ( $default[ $k ] ?? ( $list && $default ? $default[0] : null ) ) : null;
			$c = ci_text_clean( $x, $html, $d, $depth + 1 );
			if ( $c === null ) continue;
			if ( $list ) $out[] = $c; else $out[ $k ] = $c;
		}
		return $out;
	}
	return null;
}
/** Save edits: [ key => value | null to go back to the default ]. Returns the number of fields changed. */
function ci_text_save( array $changes ) {
	$fields = ci_text_fields(); $saved = ci_text_saved(); $hist = (array) get_option( CI_TEXT_HIST, [] ); $n = 0;
	$who = wp_get_current_user()->display_name;
	foreach ( $changes as $k => $v ) {
		if ( ! isset( $fields[ $k ] ) ) continue;
		$f = $fields[ $k ];
		if ( $v !== null ) {
			$v = ci_text_clean( $v, $f['html'], $f['d'] );
			if ( $v === null || gettype( $v ) !== gettype( $f['d'] ) ) continue;
		}
		$was = array_key_exists( $k, $saved ) ? $saved[ $k ] : $f['d'];
		if ( $v === null || $v === $f['d'] ) { if ( ! array_key_exists( $k, $saved ) ) continue; unset( $saved[ $k ] ); }
		elseif ( $v === $was ) continue;
		else $saved[ $k ] = $v;
		$h = (array) ( $hist[ $k ] ?? [] );
		array_unshift( $h, [ 'v' => $was, 't' => time(), 'u' => $who ] );
		$hist[ $k ] = array_slice( $h, 0, 5 );
		$n++;
	}
	if ( $n ) { update_option( CI_TEXT_OPT, $saved, true ); update_option( CI_TEXT_HIST, $hist, false ); }
	return $n;
}

/* ---------- Admin screen ---------- */
/** Which page shows each group, for "View on the site". */
function ci_text_group_view( $g ) {
	$m = [ 'Home' => 'home', 'Quick find' => 'home', 'Header & footer' => 'home', 'Open roles' => 'jobs', 'Internship credit' => 'credit', 'Fairs & events' => 'events',
		'Portfolio' => 'portfolio', 'Portfolio guide' => 'portfolio', 'Resume' => 'resume', 'Resume guide' => 'resume', 'Career advising' => 'advising', 'Pathways' => 'pathways',
		'Partner with us' => 'partners', 'Contact' => 'contact', 'Event pages' => 'workshops', 'Illinois Design Expo' => 'expo', 'Employers' => 'employers', 'Community' => 'community', 'Alumni' => 'alumni' ];
	return $m[ $g ] ?? 'home';
}
/** Tab order: the site's own order, then anything new. */
function ci_text_groups() {
	$order = [ 'Home', 'Header & footer', 'Quick find', 'Open roles', 'Internship credit', 'Portfolio', 'Portfolio guide', 'Resume', 'Resume guide', 'Career advising', 'Pathways',
		'Partner with us', 'Employers', 'Community', 'Alumni', 'Contact', 'Fairs & events', 'Event pages', 'Illinois Design Expo' ];
	$g = [];
	foreach ( array_keys( ci_text_fields() ) as $k ) $g[ strstr( $k, '|', true ) ] = true;
	return array_values( array_unique( array_merge( array_values( array_intersect( $order, array_keys( $g ) ) ), array_keys( $g ) ) ) );
}

add_action( 'admin_menu', function () {
	$parent = isset( $GLOBALS['admin_page_hooks']['cic-collections'] ) ? 'cic-collections' : 'themes.php';
	add_submenu_page( $parent, 'Site Text', 'Site Text', 'edit_theme_options', 'ci-site-text', 'ci_text_page' );
}, 30 );

add_action( 'admin_init', function () {
	if ( empty( $_POST['ci_text_save'] ) || ! current_user_can( 'edit_theme_options' ) ) return;
	check_admin_referer( 'ci_text_save' );
	$changes = json_decode( wp_unslash( (string) ( $_POST['ci_text_changes'] ?? '' ) ), true );
	$n = is_array( $changes ) ? ci_text_save( $changes ) : 0;
	wp_safe_redirect( add_query_arg( [ 'page' => 'ci-site-text', 'g' => sanitize_text_field( wp_unslash( $_POST['g'] ?? '' ) ), 'saved' => $n ], admin_url( 'admin.php' ) ) ); exit;
} );

function ci_text_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) return;
	$fields = ci_text_fields(); $saved = ci_text_saved(); $hist = (array) get_option( CI_TEXT_HIST, [] ); $groups = ci_text_groups();
	$g = sanitize_text_field( wp_unslash( $_GET['g'] ?? '' ) ); if ( ! in_array( $g, $groups, true ) ) $g = $groups[0] ?? '';
	$views = []; foreach ( $groups as $x ) $views[ $x ] = ci_page_url( ci_text_group_view( $x ) );
	$data = [ 'fields' => [], 'groups' => $groups, 'group' => $g, 'views' => $views ];
	foreach ( $fields as $k => $f ) {
		$h = array_map( fn( $e ) => [ 'v' => $e['v'], 'when' => wp_date( 'M j, Y g:i a', (int) $e['t'] ), 'u' => (string) ( $e['u'] ?? '' ) ], (array) ( $hist[ $k ] ?? [] ) );
		$data['fields'][] = [ 'k' => $k, 'd' => $f['d'], 'm' => $f['m'], 'html' => $f['html'], 'v' => $saved[ $k ] ?? null, 'h' => $h ];
	}
	echo '<div class="wrap ci-text"><h1>Site Text</h1>';
	if ( isset( $_GET['saved'] ) ) { $n = (int) $_GET['saved']; echo '<div class="notice notice-success is-dismissible"><p>' . ( $n ? 'Saved ' . $n . ' change' . ( $n === 1 ? '' : 's' ) . '. It’s live on the site now.' : 'Nothing changed.' ) . '</p></div>'; }
	echo '<p class="ci-text-intro">The wording on every page. Change a field and save; leave it alone and it keeps the theme’s wording. <b>Back to the original</b> undoes your edit, and <b>Earlier versions</b> keeps your last five.</p>';
	echo '<details class="ci-text-else"><summary>Edited somewhere else</summary><ul>'
		. '<li><b>Page titles and intro paragraphs:</b> <a href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">Pages</a> (the title, and the Excerpt for the intro).</li>'
		. '<li><b>Header menus and footer links:</b> <a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">Appearance › Menus</a>.</li>'
		. ( function_exists( 'cic_site_data' ) ? '<li><b>Employers, community partners, alumni, student portfolios, pathways, contact topics and the inquiry email:</b> the other screens under Careers &amp; Industry.</li><li><b>Events:</b> the Illinois calendar (Careers &amp; Industry › Events Calendar). <b>Advising topics and formats:</b> Careers &amp; Industry › Advising.</li>' : '' )
		. '</ul></details>';
	echo '<form method="post" id="ci-text-form">'; wp_nonce_field( 'ci_text_save' );
	echo '<input type="hidden" name="ci_text_save" value="1"><input type="hidden" name="g" id="ci-text-g" value="' . esc_attr( $g ) . '"><input type="hidden" name="ci_text_changes" id="ci-text-changes" value="">';
	echo '<div class="ci-text-app" id="ci-text-app"><p>Loading…</p></div></form>';
	echo '<script type="application/json" id="ci-text-data">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script></div>';
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( strpos( (string) $hook, 'ci-site-text' ) === false ) return;
	$v = CI_THEME_VERSION . '.' . ( @filemtime( CI_THEME_DIR . 'assets/js/site-text-admin.js' ) ?: 0 );
	wp_enqueue_script( 'ci-site-text', CI_THEME_URI . 'assets/js/site-text-admin.js', [], $v, true );
	wp_enqueue_style( 'ci-site-text', CI_THEME_URI . 'assets/css/site-text-admin.css', [], $v );
} );
