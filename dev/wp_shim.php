<?php
/* Minimal WordPress stand-in for running the plugin/theme logic in PHP CLI. Not a full WP. */
define( 'ABSPATH', __DIR__ . '/' );
foreach ( [ 'MINUTE_IN_SECONDS' => 60, 'HOUR_IN_SECONDS' => 3600, 'DAY_IN_SECONDS' => 86400, 'WEEK_IN_SECONDS' => 604800, 'MB_IN_BYTES' => 1048576 ] as $k => $v ) define( $k, $v );
$GLOBALS['__opt'] = []; $GLOBALS['__tr'] = []; $GLOBALS['__hooks'] = []; $GLOBALS['__http'] = []; $GLOBALS['__mail'] = [];
class WP_Error { public $c, $m, $d; function __construct( $c = '', $m = '', $d = null ) { $this->c = $c; $this->m = $m; $this->d = $d; } function get_error_message() { return $this->m; } function get_error_code() { return $this->c; } }
class WP_REST_Response { public $data, $status; function __construct( $d = null, $s = 200 ) { $this->data = $d; $this->status = $s; } function header() {} }
class WP_REST_Request {}
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function add_action( $h, $cb, $p = 10, $n = 1 ) { $GLOBALS['__hooks'][ $h ][] = $cb; }
function add_filter( $h, $cb, $p = 10, $n = 1 ) { $GLOBALS['__hooks'][ $h ][] = $cb; }
function do_action( $h, ...$a ) { foreach ( $GLOBALS['__hooks'][ $h ] ?? [] as $cb ) $cb( ...$a ); }
function apply_filters( $h, $v ) { return $v; }
function has_action() { return false; }
function remove_action() {}
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['__opt'] ) ? $GLOBALS['__opt'][ $k ] : $d; }
function update_option( $k, $v ) { if ( ! empty( $GLOBALS['__upd_fail'] ) ) return false; $GLOBALS['__opt'][ $k ] = $v; return true; } // false while a check sets $GLOBALS['__upd_fail'], as WordPress's when the database refuses
function delete_option( $k ) { $had = array_key_exists( $k, $GLOBALS['__opt'] ); unset( $GLOBALS['__opt'][ $k ] ); return $had; } // true when there was one to delete, as WordPress's
function get_transient( $k ) { return $GLOBALS['__tr'][ $k ] ?? false; }
function set_transient( $k, $v ) { $GLOBALS['__tr'][ $k ] = $v; }
function delete_transient( $k ) { unset( $GLOBALS['__tr'][ $k ] ); }
function wp_parse_args( $a, $d ) { return array_merge( $d, (array) $a ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
// esc_url() and esc_url_raw() as WordPress's: spaces become %20, other unsafe characters go, text with no scheme gets http://, and a scheme it doesn't allow gives ''
function _shim_clean_url( $url, $display ) {
	$url = (string) $url;
	if ( '' === $url ) return '';
	$url = str_replace( ' ', '%20', ltrim( $url ) );
	$url = preg_replace( '|[^a-z0-9-~+_.?#=!&;,/:%@$\|*\'()\[\]\x80-\xff]|i', '', $url );
	if ( '' === $url ) return '';
	if ( 0 !== stripos( $url, 'mailto:' ) ) { do { $was = $url; $url = str_ireplace( [ '%0d', '%0a' ], '', $url ); } while ( $was !== $url ); }
	$url = str_replace( ';//', '://', $url );
	if ( false === strpos( $url, ':' ) && ! in_array( $url[0], [ '/', '#', '?' ], true ) && ! preg_match( '/^[a-z0-9-]+?\.php/i', $url ) ) $url = 'http://' . $url;
	if ( $display ) $url = str_replace( [ '&amp;', "'" ], [ '&#038;', '&#039;' ], preg_replace( '/&(?![a-z][a-z0-9]{1,7};|#[0-9]{1,7};|#x[0-9a-f]{1,6};)/i', '&#038;', $url ) );
	if ( '/' === $url[0] ) return $url;
	$p = preg_split( '/:|&#0*58;|&#x0*3a;/i', $url, 2 );
	$ok = [ 'http', 'https', 'ftp', 'ftps', 'mailto', 'news', 'irc', 'irc6', 'ircs', 'gopher', 'nntp', 'feed', 'telnet', 'mms', 'rtsp', 'sms', 'svn', 'tel', 'fax', 'xmpp', 'webcal', 'urn' ];
	if ( ! isset( $p[1] ) || preg_match( '%/\?%', $p[0] ) ) return $url;
	$good = strtolower( $p[0] ) . ':' . $p[1]; // WordPress writes an allowed scheme back in lower case (HTTP://x is http://x)
	return in_array( strtolower( $p[0] ), $ok, true ) && strtolower( $good ) === strtolower( $url ) ? $good : '';
}
function esc_url( $s ) { return _shim_clean_url( $s, true ); }
function esc_url_raw( $s ) { return _shim_clean_url( $s, false ); }
function esc_textarea( $s ) { return htmlspecialchars( (string) $s ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
// sanitize_email() and is_email() as WordPress's: no length limit on the local part, a domain of two or more labels
function sanitize_email( $email ) {
	$email = (string) $email;
	if ( strlen( $email ) < 6 || false === strpos( $email, '@', 1 ) ) return '';
	[ $local, $domain ] = explode( '@', $email, 2 );
	$local = preg_replace( '/[^a-zA-Z0-9!#$%&\'*+\/=?^_`{|}~\.-]/', '', $local );
	$domain = trim( preg_replace( '/\.{2,}/', '', $domain ), " \t\n\r\0\x0B." );
	if ( '' === $local || '' === $domain ) return '';
	$subs = [];
	foreach ( explode( '.', $domain ) as $sub ) { $sub = preg_replace( '/[^a-z0-9-]+/i', '', trim( $sub, " \t\n\r\0\x0B-" ) ); if ( '' !== $sub ) $subs[] = $sub; }
	return count( $subs ) < 2 ? '' : $local . '@' . implode( '.', $subs );
}
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function is_email( $email ) {
	$email = (string) $email;
	if ( strlen( $email ) < 6 || false === strpos( $email, '@', 1 ) ) return false;
	[ $local, $domain ] = explode( '@', $email, 2 );
	if ( ! preg_match( '/^[a-zA-Z0-9!#$%&\'*+\/=?^_`{|}~\.-]+$/', $local ) || preg_match( '/\.{2,}/', $domain ) || trim( $domain, " \t\n\r\0\x0B." ) !== $domain ) return false;
	$subs = explode( '.', $domain );
	if ( count( $subs ) < 2 ) return false;
	foreach ( $subs as $sub ) if ( trim( $sub, " \t\n\r\0\x0B-" ) !== $sub || ! preg_match( '/^[a-z0-9-]+$/i', $sub ) ) return false;
	return $email;
}
function absint( $n ) { return abs( (int) $n ); }
function wp_unslash( $s ) { return $s; }
function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); }
function wp_date( $fmt, $ts = null, $tz = null ) { $d = new DateTime( '@' . ( $ts ?? time() ) ); $d->setTimezone( $tz ?: new DateTimeZone( 'America/Chicago' ) ); return $d->format( $fmt ); }
function wp_timezone_string() { return 'America/Chicago'; }
function current_time( $t, $gmt = 0 ) { return time(); }
function home_url( $p = '/' ) { return 'http://localhost:8099' . $p; }
function admin_url( $p = '' ) { return 'http://localhost:8099/wp-admin/' . $p; }
function rest_url( $p = '' ) { return 'http://localhost:8099/wp-json/' . $p; }
function add_query_arg( ...$a ) { [ $q, $url ] = is_array( $a[0] ) ? [ http_build_query( $a[0] ), $a[1] ] : [ $a[0] . '=' . $a[1], $a[2] ]; return $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . $q; } // ( [ key => value ], url ) or, as WordPress also takes, ( key, value, url ), the value as given
function wp_salt() { return 'test-salt'; }
function wp_create_nonce() { return 'nonce'; }
function wp_remote_get( $url ) { return $GLOBALS['__http'][ $url ] ?? new WP_Error( 'http', 'No fixture for ' . $url ); }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function wp_mail( $to, $subj, $body, $h = [] ) { $GLOBALS['__mail'][] = compact( 'to', 'subj', 'body', 'h' ); return true; }
function get_posts( $a = [] ) { return []; }
function get_post( $id ) { return null; }
function get_post_meta( $id = 0, $k = '', $single = false ) { return $GLOBALS['__meta'][ (int) $id ][ $k ] ?? ''; } // a check may put meta in $GLOBALS['__meta']
function get_post_status( $id = 0 ) { return $GLOBALS['__post_status'][ (int) $id ] ?? false; } // a check sets $GLOBALS['__post_status'] = [ id => status ]
function get_permalink() { return ''; }
function wp_list_pluck( $l, $k ) { return array_column( $l, $k ); }
function wp_trim_words( $t, $n = 55, $m = '…' ) { $w = preg_split( '/\s+/', trim( $t ) ); return count( $w ) > $n ? implode( ' ', array_slice( $w, 0, $n ) ) . $m : implode( ' ', $w ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $s ) ) ); }
// like WordPress's: tags go, underscores stay, letters of other scripts are %-encoded
function sanitize_title( $s ) { $s = strtolower( strip_tags( (string) $s ) ); $s = preg_replace_callback( '/[\x80-\xff]/', fn( $m ) => '%' . bin2hex( $m[0] ), $s ); return trim( preg_replace( '/-+/', '-', preg_replace( '/[^%a-z0-9_-]+/', '-', $s ) ), '-' ); }
function size_format( $b ) { return round( $b / 1024 ) . ' KB'; }
function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function plugin_dir_url( $f ) { return 'http://localhost:8099/plugin/'; }
function get_template_directory() { return realpath( __DIR__ . '/../careers-industry' ); }
function get_template_directory_uri() { return 'http://localhost:8099/theme'; }
function register_activation_hook() {} function register_deactivation_hook() {}
function wp_next_scheduled( $h = "" ) { return $GLOBALS["__next"][ $h ] ?? true; } function wp_schedule_event() {} function wp_clear_scheduled_hook( $h = "" ) { $GLOBALS["__cleared"][] = $h; } // wp_next_scheduled: true (already scheduled) unless a check sets $GLOBALS["__next"][ hook ] = false or a time; a clear is recorded in $GLOBALS["__cleared"]
function nocache_headers() {} function status_header() {}
function is_front_page() { return $GLOBALS['__view'] === 'home'; }
function is_singular() { return true; }
function get_queried_object() { $v = $GLOBALS['__view']; return (object) [ 'ID' => 0, 'post_content' => '<!-- wp:ci/view {"view":"' . $v . '"} /-->', 'post_parent' => 0 ]; }
function get_the_title() { $d = ci_page_defs()[ $GLOBALS['__view'] ]; return str_replace( '&', '&#038;', $d[0] ); }
function has_excerpt() { return $GLOBALS['__view'] !== 'home'; }
function get_the_excerpt() { return ci_page_defs()[ $GLOBALS['__view'] ][1]; }
function wp_register_script() {} function wp_add_inline_script() {} function register_block_type() {} function register_post_type() {} function register_taxonomy() {} function register_post_meta() {} function register_rest_route( $ns = '', $r = '', $a = [] ) { $GLOBALS['__routes'][ $r ] = $a['callback'] ?? null; }
function add_post_type_support() {} function current_user_can() { return true; } function is_admin() { return false; }
function cic_site_data_fixture() { return null; }
function add_theme_support() {} function add_editor_style() {} function is_admin_bar_showing() { return false; }
function _prime_post_caches() {} function update_meta_cache() {} function cache_users() {} function update_post_thumbnail_cache() {}
function post_type_supports() { return false; } function is_preview() { return false; } function update_post_meta( $id = 0, $k = '', $v = '' ) { if ( ! empty( $GLOBALS['__meta_write'] ) ) $GLOBALS['__meta'][ (int) $id ][ $k ] = $v; return true; } // writes to $GLOBALS['__meta'] only while a check sets $GLOBALS['__meta_write']
function get_the_terms() { return false; } function get_post_type( $id = 0 ) { return $GLOBALS['__post_type'][ (int) $id ] ?? false; } // a check sets $GLOBALS['__post_type'] = [ id => type ]
function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; }
function is_ssl() { return false; } function wp_unique_id( $p = '' ) { static $n = 0; return $p . ++$n; } function is_user_logged_in() { return false; } function wp_get_current_user() { return (object) [ 'ID' => 0, 'display_name' => '' ]; } function get_current_user_id() { return 0; } function wp_logout_url( $r = '' ) { return '/logout'; } function wp_login_url( $r = '' ) { return '/login'; }
function get_nav_menu_locations() { return []; }
function wp_kses( $s ) { return (string) $s; }
