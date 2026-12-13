<?php
/**
 * Pass/fail checks for logic that can run without WordPress. CI runs this (php dev/checks.php); exit code 1 on any failure, any PHP warning or notice, or a run that stops before its summary line.
 * Functions are lifted out of the plugin files by name, so a check doesn't have to load a whole module and its dependencies.
 */
require __DIR__ . '/wp_shim.php';
define( 'CIC_TESTING', 1 );
$ROOT = dirname( __DIR__ );
$fails = 0; $n = 0; $summary = false;
function check( $label, $ok ) { global $fails, $n; $n++; if ( ! $ok ) { $fails++; echo "FAIL  $label\n"; } }
// A PHP warning or notice is a failure (one an @ silences is not), and a run that ends before the summary line (an exit or a fatal in a lifted function) exits 1.
error_reporting( E_ALL );
set_error_handler( function ( $no, $msg, $file, $line ) { global $fails; if ( ! ( error_reporting() & $no ) ) return false; $fails++; echo "FAIL  PHP: $msg (" . basename( $file ) . ":$line)\n"; return true; } );
register_shutdown_function( function () { if ( ! $GLOBALS['summary'] ) { echo "\nThe checks stopped before the summary: failed\n"; exit( 1 ); } } );

/**
 * Load one top-level function from a PHP file (brace-matched), unless it has been lifted from that file already or the file was loaded.
 * A function that exists for any other reason is a stand-in a check declared (or one lifted from another file): lifting it would test
 * the stand-in, so that stops the run. Declare a stand-in inside if ( ! function_exists( … ) ), after the checks that lift the real one.
 */
function lift( $file, $fn ) {
	static $lifted = [];
	if ( function_exists( $fn ) ) {
		$from = $lifted[ strtolower( $fn ) ] ?? ( new ReflectionFunction( $fn ) )->getFileName();
		if ( realpath( $from ) === realpath( $file ) ) return;
		throw new RuntimeException( "lift( $fn ): $fn already exists from " . basename( (string) $from ) . ', not ' . basename( $file ) . ', so a check would run the stand-in' );
	}
	$lifted[ strtolower( $fn ) ] = $file;
	$src = file_get_contents( $file );
	if ( ! preg_match( '/^function ' . preg_quote( $fn, '/' ) . '\s*\(/m', $src, $m, PREG_OFFSET_CAPTURE ) ) throw new RuntimeException( "$fn not found in $file" );
	$start = $m[0][1]; $i = strpos( $src, '{', $start ); $depth = 0;
	for ( $len = strlen( $src ); $i < $len; $i++ ) {
		if ( $src[ $i ] === '{' ) $depth++;
		elseif ( $src[ $i ] === '}' && --$depth === 0 ) break;
	}
	eval( substr( $src, $start, $i - $start + 1 ) );
}
/** True when $a and $b are both in $src and the first $a comes before the first $b (strpos() < strpos() alone is true when $a is missing). */
function before( $src, $a, $b ) {
	$i = strpos( (string) $src, $a ); $j = strpos( (string) $src, $b );
	return false !== $i && false !== $j && $i < $j;
}
/** True when every position is found (none is false) and each comes after the one before: in_order( strrpos( $s, $close ), strpos( $s, $x ) ) is "the first $x after the last $close". */
function in_order( ...$at ) {
	foreach ( $at as $k => $p ) if ( false === $p || ( $k && $p <= $at[ $k - 1 ] ) ) return false;
	return count( $at ) > 1;
}
/** From $head in $src through the bracket that closes the first $open at or after it ('' when $head isn't there): one block, call or array, however long. */
function block( $src, $head, $open = '{' ) {
	$src = (string) $src; $start = strpos( $src, $head ); $close = [ '{' => '}', '(' => ')', '[' => ']' ][ $open ];
	if ( false === $start || false === ( $i = strpos( $src, $open, $start ) ) ) return '';
	for ( $depth = 0, $len = strlen( $src ); $i < $len; $i++ ) {
		if ( $src[ $i ] === $open ) $depth++;
		elseif ( $src[ $i ] === $close && --$depth === 0 ) return substr( $src, $start, $i - $start + 1 );
	}
	return '';
}
$core = "$ROOT/careers-industry-core/inc";
$theme = "$ROOT/careers-industry/inc";
check( 'harness: before() needs both found, the first one first', before( 'a b', 'a', 'b' ) && ! before( 'b a', 'a', 'b' ) && ! before( 'b', 'a', 'b' ) && ! before( 'a', 'a', 'b' ) );
check( 'harness: in_order() needs every position found and rising', in_order( 0, 3, 7 ) && ! in_order( 0, false, 7 ) && ! in_order( 3, 3 ) && ! in_order( 5, 2 ) && ! in_order( false, 2 ) && ! in_order( 4 ) );
check( 'harness: block() is the whole block from its head, or nothing', "if ( x ) { a { b } }" === block( "z; if ( x ) { a { b } } c }", 'if ( x )' ) && '' === block( 'z', 'if ( x )' ) && "f( a, ( b ) )" === block( 'f( a, ( b ) ); g()', 'f(', '(' ) );

/* CSV cells can't start a spreadsheet formula. */
lift( "$core/helpers.php", 'cic_csv_safe' );
foreach ( [ '=1+1', '+A1', '-x', '@SUM(A1)', "\tx", "\rx" ] as $c ) check( "csv guards " . json_encode( $c ), cic_csv_safe( $c ) === "'" . $c );
foreach ( [ 'Ann', '-5', '3.25', '', 42 ] as $c ) check( "csv leaves " . json_encode( $c ), cic_csv_safe( $c ) === $c );

/* Calendar invite text can't start a new line (and so a new property). */
lift( "$core/advising.php", 'cic_ics_escape' );
$e = cic_ics_escape( "a\rATTENDEE:x;y,z\\w\r\nq\x01" );
check( 'ics escape has no raw CR or LF', strpbrk( $e, "\r\n" ) === false );
check( 'ics escape output', $e === 'a\\nATTENDEE:x\\;y\\,z\\\\w\\nq' );

/* Every inline script built from JSON escapes "<" so a "</script>" in the data can't end the tag. */
/** Each wp_add_inline_script( … ) call in a file, whole (it may span lines), with the line it starts on. */
function inline_script_calls( $file ) {
	return fn_calls( $file, 'wp_add_inline_script' );
}
/** Each call of $name in a file: [ line, its arguments in their parentheses ]. */
function fn_calls( $file, $name ) {
	$t = token_get_all( file_get_contents( $file ) ); $out = [];
	for ( $i = 0, $n = count( $t ); $i < $n; $i++ ) {
		if ( ! is_array( $t[ $i ] ) || $t[ $i ][0] !== T_STRING || $t[ $i ][1] !== $name ) continue;
		$line = $t[ $i ][2]; $src = ''; $depth = 0;
		for ( $j = $i + 1; $j < $n; $j++ ) {
			$x = is_array( $t[ $j ] ) ? $t[ $j ][1] : $t[ $j ]; $src .= $x;
			if ( $x === '(' ) $depth++;
			elseif ( $x === ')' && --$depth === 0 ) break;
		}
		$out[] = [ $line, $src ];
	}
	return $out;
}
$found = 0;
foreach ( glob( "$theme/*.php" ) as $f ) {
	foreach ( inline_script_calls( $f ) as [ $line, $call ] ) {
		if ( strpos( $call, 'wp_json_encode' ) === false ) continue;
		$found++;
		check( basename( $f ) . ':' . $line . ' inline JSON uses JSON_HEX_TAG', strpos( $call, 'JSON_HEX_TAG' ) !== false );
	}
}
check( 'found the inline JSON scripts (window.CI and the editor\'s CI_ED)', $found >= 2 );

/* No statement hiding inside a // comment (the /auth/resend rate limit once did). */
$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$ROOT/careers-industry-core/inc" ) );
foreach ( array_merge( iterator_to_array( $it ), array_map( fn( $f ) => new SplFileInfo( $f ), glob( "$theme/*.php" ) ) ) as $f ) {
	if ( $f->getExtension() !== 'php' ) continue;
	foreach ( file( $f->getPathname() ) as $i => $line ) {
		if ( preg_match( '#//[^\'"]*\bif \( .*\) return \$#', $line ) ) check( basename( $f->getPathname() ) . ':' . ( $i + 1 ) . ' has code inside a comment', false );
	}
}

/* The theme and the plugin ship the same updater. */
check( 'updater copies match', md5_file( "$theme/updater.php" ) === md5_file( "$core/updater.php" ) );

/* Every end-to-end spec has its row under "What's covered" in tests/e2e/README.md. */
$specRows = (string) file_get_contents( "$ROOT/tests/e2e/README.md" );
$specFiles = glob( "$ROOT/tests/e2e/specs/*.spec.js" );
check( 'e2e README: the specs are found', count( $specFiles ) >= 40 );
foreach ( $specFiles as $f ) {
	$spec = basename( $f, '.spec.js' );
	if ( strpos( $specRows, "\n| `$spec` | " ) === false ) check( "e2e README: $spec has a row under What's covered", false );
}

/* The calendar reader still reads a recurring Outlook event. */
require_once "$core/ics.php";
$ics = "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:w\r\nSUMMARY:Busy\r\nDTSTART;TZID=Central Standard Time:20261103T100000\r\nDTEND;TZID=Central Standard Time:20261103T113000\r\nRRULE:FREQ=WEEKLY;COUNT=4;BYDAY=TU\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
$tz = new DateTimeZone( 'America/Chicago' );
$occ = cic_ics_expand( cic_ics_parse( $ics ), ( new DateTime( '2026-11-01', $tz ) )->getTimestamp(), ( new DateTime( '2026-12-31', $tz ) )->getTimestamp() );
check( 'weekly event expands to 4 occurrences', count( $occ ) === 4 );

/* Inquiries and organizations: every capability is an Administrator's. */
lift( "$core/helpers.php", 'cic_admin_only_caps' );
$caps = cic_admin_only_caps( 'do_not_allow' );
check( 'admin-only caps: reading private posts needs manage_options', $caps['read_private_posts'] === 'manage_options' );
check( 'admin-only caps: nothing maps to an Editor capability', ! array_diff( array_values( array_diff_key( $caps, [ 'create_posts' => 1 ] ) ), [ 'manage_options' ] ) );
check( 'admin-only caps: create can be refused outright', $caps['create_posts'] === 'do_not_allow' );

/* Page snapshots: only people trusted with raw HTML may store one, and a capture renders without account data. */
$snap = file_get_contents( "$theme/snapshot.php" );
check( 'snapshots: storing needs unfiltered_html', (bool) preg_match( "/function ci_snapshot_can\\([^)]*\\)\\s*\\{\\s*return current_user_can\\( 'unfiltered_html' \\) &&/", $snap ) );
check( 'snapshots: the REST route checks ci_snapshot_can', (bool) preg_match( "/'permission_callback'\\s*=>\\s*function[^{]*\\{\\s*return ci_snapshot_can\\(/", $snap ) );
check( 'snapshots: a capture drops the signed-in person', strpos( $snap, "unset( \$data['me'] );" ) !== false );
check( 'snapshots: a stale snapshot is never printed', (bool) preg_match( "/\\\$s\\['sig'\\] === ci_snapshot_sig\\( \\\$post \\)/", $snap ) );

/* The booking lock: MySQL's GET_LOCK when there is one, otherwise a unique option row. */
if ( ! function_exists( 'add_option' ) ) { function add_option( $k, $v ) { if ( array_key_exists( $k, $GLOBALS['__opt'] ) || ! empty( $GLOBALS['__add_fail'] ) ) return false; $GLOBALS['__opt'][ $k ] = $v; return true; } }
foreach ( [ 'cic_lock', 'cic_unlock', 'cic_lock_name' ] as $fn ) lift( "$core/helpers.php", $fn );
$GLOBALS['wpdb'] = new class {
	public $prefix = 'wp_'; public $held = []; public $mysql = true;
	function suppress_errors( $s = true ) { return false; }
	function prepare( $q, ...$a ) { return [ $q, $a ]; }
	function get_var( $q ) { if ( ! $this->mysql ) return null; $n = $q[1][0]; if ( isset( $this->held[ $n ] ) ) return '0'; $this->held[ $n ] = 1; return '1'; }
	function query( $q ) { if ( $this->mysql ) unset( $this->held[ $q[1][0] ] ); }
};
check( 'GET_LOCK: first lock', cic_lock( 'x', 0 ) === true );
check( 'GET_LOCK: second lock waits and fails', cic_lock( 'x', 0 ) === false );
cic_unlock( 'x' );
check( 'GET_LOCK: lock again after unlock', cic_lock( 'x', 0 ) === true );
cic_unlock( 'x' );
$GLOBALS['wpdb']->mysql = false;
check( 'fallback: first lock', cic_lock( 'y', 0 ) === true );
check( 'fallback: second lock fails', cic_lock( 'y', 0 ) === false );
cic_unlock( 'y' );
check( 'fallback: lock again after unlock', cic_lock( 'y', 0 ) === true );
$GLOBALS['__opt'][ 'cic_lock_' . md5( 'y' ) ] = time() - 5; // left behind by a request that died
check( 'fallback: a stale lock is taken over', cic_lock( 'y', 0.3 ) === true );

/* wp-login.php: the count of wrong passwords is read, checked and raised under one lock, so parallel guesses can't all pass a count below 10. */
foreach ( [ 'cic_client_ip' ] as $fn ) lift( "$core/helpers.php", $fn );
foreach ( [ 'cic_login_key', 'cic_login_limit' ] as $fn ) lift( "$core/security.php", $fn );
$lk = cic_login_key();
$GLOBALS['__tr'][ $lk ] = 9;
$wrong = new WP_Error( 'incorrect_password', 'x' );
check( 'login limit: the 10th wrong password is answered as wrong, and counted', $wrong === cic_login_limit( $wrong, 'ann', 'guess' ) && 10 === $GLOBALS['__tr'][ $lk ] );
$who = (object) [ 'ID' => 5 ];
check( 'login limit: after 10, even the right password is refused for 15 minutes', 'cic_too_many' === ( cic_login_limit( $who, 'ann', 'right' )->c ?? '' ) && 10 === $GLOBALS['__tr'][ $lk ] );
$GLOBALS['__tr'][ $lk ] = 3;
check( 'login limit: under 10, a right password signs in and isn\'t counted', $who === cic_login_limit( $who, 'ann', 'right' ) && 3 === $GLOBALS['__tr'][ $lk ] );
check( 'login limit: an empty password (the form shown) isn\'t counted', $who === cic_login_limit( $who, '', '' ) && 3 === $GLOBALS['__tr'][ $lk ] );
cic_lock( 'lf_' . md5( $lk ), 0 ); // another sign-in holds the count
check( 'login limit: when the count can\'t be read under its lock, the try is refused, not let through', 'cic_too_many' === ( cic_login_limit( $who, 'ann', 'right' )->c ?? '' ) && 3 === $GLOBALS['__tr'][ $lk ] );
cic_unlock( 'lf_' . md5( $lk ) );
unset( $GLOBALS['__tr'][ $lk ] );

/* Deleting the plugin: uninstall.php does nothing unless WordPress is uninstalling it and the wipe was turned on, and the
   wipe knows every table, post type and role the plugin creates. */
$un = (string) file_get_contents( "$ROOT/careers-industry-core/uninstall.php" );
check( 'uninstall.php: first exits without WP_UNINSTALL_PLUGIN', (bool) preg_match( '/^<\?php\s*(\/\*\*.*?\*\/\s*)?if \( ! defined\( \'WP_UNINSTALL_PLUGIN\' \) \) \{\s*exit;\s*\}/s', $un ) );
check( 'uninstall.php: wipes only when cic_uninstall_wipe is on', strpos( $un, "if ( ! get_option( 'cic_uninstall_wipe' ) ) {\n\treturn;" ) !== false );
check( 'uninstall.php: no wipe while PostHog deletions wait (they are options the wipe would drop)', in_order( strpos( $un, 'if ( cic_wipe_waiting_erasures() ) {' ), strpos( $un, 'cic_uninstall_wipe();' ) ) );
lift( "$core/uninstall-wipe.php", 'cic_wipe_waiting_erasures' );
$GLOBALS['wpdb'] ??= null;
$un_db = $GLOBALS['wpdb'];
$GLOBALS['wpdb'] = new class() { public $options = 'wp_options'; public $q = ''; public $n = 0; function prepare( $sql, ...$a ) { return vsprintf( str_replace( '%s', "'%s'", $sql ), $a ); } function get_var( $sql ) { $this->q = $sql; return (string) $this->n; } };
$GLOBALS['wpdb']->n = 2;
check( 'uninstall wipe: counts the waiting PostHog deletions by their option names', 2 === cic_wipe_waiting_erasures() && str_contains( $GLOBALS['wpdb']->q, "LIKE 'cic\\_analytics\\_del\\_%'" ) );
$GLOBALS['wpdb']->n = 0;
check( 'uninstall wipe: ... and none waiting is 0', 0 === cic_wipe_waiting_erasures() );
$GLOBALS['wpdb'] = $un_db;
$wipe = (string) file_get_contents( "$core/uninstall-wipe.php" );
$list = function ( $const ) use ( $wipe ) {
	preg_match( '/const ' . $const . '\s*=\s*\[([^\]]*)\]/', $wipe, $m );
	preg_match_all( "/'([a-z0-9_]+)'/", $m[1] ?? '', $x );
	return $x[1];
};
$acct = (string) file_get_contents( "$core/accounts/core.php" );
preg_match_all( "/'[a-z]+'\s*=>\s*\\\$wpdb->prefix \. '(cic_[a-z_]+)'/", $acct . (string) file_get_contents( "$core/reviews/schema.php" ) . (string) file_get_contents( "$core/expo/schema.php" ), $tm );
check( 'uninstall wipe: every accounts, reviews and expo table', $tm[1] && ! array_diff( $tm[1], $list( 'CIC_WIPE_TABLES' ) ) );
$types = [];
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $core ) ) as $f ) {
	if ( substr( $f, -4 ) === '.php' && preg_match_all( "/register_post_type\(\s*'(ci_[a-z_]+)'/", (string) file_get_contents( $f ), $pm ) ) {
		$types = array_merge( $types, $pm[1] );
	}
}
foreach ( [ 'collections.php', 'accounts/submissions.php' ] as $cf ) { // these register their post types from a list: name => label or settings, before the loop that registers them
	$src = (string) file_get_contents( "$core/$cf" );
	$src = substr( $src, 0, (int) strpos( $src, 'register_post_type' ) );
	if ( preg_match_all( "/^\t+'(ci_[a-z_]+)'\s*=>\s*(?:'[A-Z]|\[\s*\n)/m", $src, $cm ) ) {
		$types = array_merge( $types, $cm[1] );
	}
}
$types = array_values( array_unique( $types ) );
check( 'uninstall wipe: every post type (' . implode( ', ', array_diff( $types, $list( 'CIC_WIPE_POST_TYPES' ) ) ) . ')', count( $types ) >= 5 && ! array_diff( $types, $list( 'CIC_WIPE_POST_TYPES' ) ) );
preg_match_all( "/^\t\t'(ci_[a-z]+)'\s*=>\s*\[/m", $acct, $rm ); // the roles list in cic_acct_install_roles()
check( 'uninstall wipe: every role', $rm[1] && ! array_diff( $rm[1], $list( 'CIC_WIPE_ROLES' ) ) );
// Every cron hook the plugin schedules is cleared on deactivation and on wipe. A schedule call's last
// quoted cic_ name is its hook (wp_schedule_event's recurrence, such as 'cic_5min', comes before it).
// cic_analytics_flush once shipped in neither list until a review caught it (pull request #90).
$hooks = [];
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( $core ) ) ) as $f ) {
	if ( substr( $f, -4 ) === '.php' && strpos( (string) $f, '/vendor/' ) === false && preg_match_all( '/wp_schedule_(?:single_)?event\s*\(([^;]*)\)\s*;/', (string) file_get_contents( $f ), $sm ) ) {
		foreach ( $sm[1] as $args ) {
			if ( preg_match_all( "/'(cic_[a-z0-9_]+)'/", $args, $hm ) ) {
				$hooks[] = end( $hm[1] );
			}
		}
	}
}
$hooks = array_values( array_unique( $hooks ) );
preg_match( '/function cic_deactivate\(\) \{\s*foreach \( \[([^\]]*)\]/', (string) file_get_contents( dirname( $core ) . '/careers-industry-core.php' ), $dm );
preg_match_all( "/'([a-z0-9_]+)'/", $dm[1] ?? '', $dh );
check( 'cron: every scheduled hook is cleared on deactivation (' . implode( ', ', array_diff( $hooks, $dh[1] ) ) . ')', count( $hooks ) >= 8 && ! array_diff( $hooks, $dh[1] ) );
check( 'cron: every scheduled hook is cleared on wipe (' . implode( ', ', array_diff( $hooks, $list( 'CIC_WIPE_CRON' ) ) ) . ')', count( $hooks ) >= 8 && ! array_diff( $hooks, $list( 'CIC_WIPE_CRON' ) ) );
unset( $hooks, $dm, $dh );

check( 'uninstall wipe: removes a files folder only with this site\'s mark, never a link', strpos( $wipe, "is_file( \$d . '/.cic-private' )" ) !== false && strpos( $wipe, '! is_link( $d )' ) !== false && strpos( (string) file_get_contents( "$core/accounts/files.php" ), "'/.cic-private'" ) !== false );
check( 'uninstall wipe: option patterns are the plugin\'s own prefixes', strpos( $wipe, "'\\_transient\\_%cic" ) === false && strpos( $wipe, "'cic\\_%'" ) !== false );

/* Portfolio reviews: identity, addresses */
foreach ( [ 'cic_rev_id', 'cic_rev_slug' ] as $fn ) lift( "$core/reviews/events.php", $fn );
foreach ( [ 'cic_ics_tzmap', 'cic_ics_tz', 'cic_ics_dt', 'cic_ics_wd', 'cic_ics_rrule_starts' ] as $fn ) lift( "$core/ics.php", $fn );
$tz = new DateTimeZone( 'America/Chicago' );
$t0 = ( new DateTimeImmutable( '2030-03-12 17:00', $tz ) )->getTimestamp();
check( 'rev id: same uid, same day, different time → same id', cic_rev_id( 'A@x', $t0, $tz ) === cic_rev_id( ' a@X ', $t0 + 7200, $tz ) );
check( 'rev id: same uid, next day → different id', cic_rev_id( 'a@x', $t0, $tz ) !== cic_rev_id( 'a@x', $t0 + 86400, $tz ) );
lift( "$core/events.php", 'cic_ev_tz' );
check( 'slug: title + date (spec 12)', cic_rev_slug( 'Portfolio Review Night!', $t0, $tz, [] ) === 'portfolio-review-night-' . wp_date( 'Y-m-d', $t0, $tz ) );
check( 'slug: taken gets -2', cic_rev_slug( 'Portfolio Review Night', $t0, $tz, [ 'portfolio-review-night-' . wp_date( 'Y-m-d', $t0, $tz ) ] ) === 'portfolio-review-night-' . wp_date( 'Y-m-d', $t0, $tz ) . '-2' );
$rev_schema = (string) file_get_contents( "$core/reviews/schema.php" );
check( 'reviews: all five tables are defined', preg_match_all( "/'(events|reviewers|sessions|waitlist|answers)'\s*=>\s*\\\$wpdb->prefix \. 'cic_rev_/", $rev_schema ) === 5 );

/* Portfolio reviews: Reviewer sign-up wording is cleaned (no line breaks into mail headers, only known Expertise Areas) */
foreach ( [ 'cic_rev_line', 'cic_rev_reviewer_clean' ] as $fn ) lift( "$core/reviews/reviewers.php", $fn );
[ $c, $e ] = cic_rev_reviewer_clean( [ 'name' => "Jo\r\nBcc: x@y", 'email' => 'jo@example.com', 'areas' => [ 'UI/UX', 'Nope' ], 'bio' => str_repeat( 'a', 700 ) ], [ 'UI/UX' ] );
check( 'reviewer clean: no line breaks in name', strpbrk( $c['name'], "\r\n" ) === false );
check( 'reviewer clean: unknown areas dropped', $c['areas'] === [ 'UI/UX' ] );
check( 'reviewer clean: bio capped at 600', strlen( $c['bio'] ) === 600 );
check( 'reviewer clean: a good sign-up has no errors', $e === [] );
[ , $e ] = cic_rev_reviewer_clean( [ 'name' => '', 'email' => 'x', 'areas' => [] ], [ 'UI/UX' ] );
check( 'reviewer clean: required fields reported', isset( $e['name'], $e['email'], $e['areas'] ) );
[ $c, $e ] = cic_rev_reviewer_clean( [ 'name' => 'Jo', 'email' => 'jo@example.com', 'areas' => [ 'UI/UX' ] ], [ 'UI/UX' ], 'hybrid' );
check( 'reviewer clean: hybrid needs a Reviewer Mode', isset( $e['mode'] ) );
[ $c, $e ] = cic_rev_reviewer_clean( [ 'name' => 'Jo', 'email' => 'jo@example.com', 'areas' => [ 'UI/UX' ], 'mode' => 'room' ], [ 'UI/UX' ], 'virtual' );
check( 'reviewer clean: a virtual event always uses Zoom', $c['mode'] === 'zoom' && ! isset( $e['mode'] ) );
[ $c ] = cic_rev_reviewer_clean( [ 'name' => '<b>Jo</b>', 'email' => 'jo@example.com', 'areas' => [ 'UI/UX' ], 'org' => str_repeat( 'o', 200 ) ], [ 'UI/UX' ] );
check( 'reviewer clean: markup stripped, lengths capped', $c['name'] === 'Jo' && strlen( $c['org'] ) === 120 && $c['mode'] === 'room' );

/* Portfolio reviews: a Review Event's Slots and the booking rules */
foreach ( [ 'cic_rev_slots', 'cic_rev_rank', 'cic_rev_book_check' ] as $fn ) lift( "$core/reviews/sessions.php", $fn );
$t = $t0;
check( 'slots: 2h of 20 min = 6', count( cic_rev_slots( $t, $t + 7200, false, 20, 0, $tz ) ) === 6 );
check( 'slots: gap 5 → 5 whole slots', count( cic_rev_slots( $t, $t + 7200, false, 20, 5, $tz ) ) === 5 );
check( 'slots: no end → 2 hours', count( cic_rev_slots( $t, 0, false, 20, 0, $tz ) ) === 6 );
check( 'slots: all day → 9 to 5', wp_date( 'H:i', cic_rev_slots( $t, $t, true, 30, 0, $tz )[0], $tz ) === '09:00' && count( cic_rev_slots( $t, $t, true, 30, 0, $tz ) ) === 16 );
check( 'slots: odd start kept', wp_date( 'i', cic_rev_slots( $t + 420, $t + 7200, false, 20, 0, $tz )[0], $tz ) === '07' );
$r = cic_rev_rank( [ [ 'name' => 'B', 'areas' => [ 'UI/UX' ], 'open' => 2 ], [ 'name' => 'A', 'areas' => [ 'UI/UX', 'Packaging' ], 'open' => 1 ], [ 'name' => 'C', 'areas' => [ 'UI/UX', 'Packaging' ], 'open' => 0 ] ], [ 'UI/UX', 'Packaging' ] );
check( 'rank: most matched first, full last', array_column( $r, 'name' ) === [ 'A', 'B', 'C' ] && $r[0]['match'] === 2 );
$r = cic_rev_rank( [ [ 'name' => 'Z', 'areas' => [ 'UI/UX' ], 'open' => 1 ], [ 'name' => 'Y', 'areas' => [ 'UI/UX' ], 'open' => 3 ], [ 'name' => 'X', 'areas' => [ 'UI/UX' ], 'open' => 3 ] ], [ 'UI/UX' ] );
check( 'rank: ties go by open Slots, then name', array_column( $r, 'name' ) === [ 'X', 'Y', 'Z' ] );
$ok = [ 'now' => $t - 2 * 86400, 'windows' => [ 'book_open' => $t - 604800, 'close' => $t - 86400 ], 'slot' => $t, 'len_min' => 20, 'reviewer' => [ 'status' => 'approved', 'slots' => [ $t, $t + 1200 ] ], 'taken' => [], 'mine' => [], 'per_student' => 2, 'has_portfolio' => true, 'note' => 'Case studies' ];
check( 'book check: ok', cic_rev_book_check( $ok ) === '' );
foreach ( [
	'not_open'  => [ 'now' => $t - 8 * 86400 ],
	'closed'    => [ 'now' => $t - 3600 ],
	'reviewer'  => [ 'reviewer' => [ 'status' => 'pending', 'slots' => [ $t ] ] ],
	'slot'      => [ 'slot' => $t + 2400 ],
	'taken'     => [ 'taken' => [ $t ] ],
	'limit'     => [ 'mine' => [ $t + 3600, $t + 4800 ] ],
	'overlap'   => [ 'mine' => [ $t + 600 ] ],
	'portfolio' => [ 'has_portfolio' => false ],
	'note'      => [ 'note' => '  ' ],
] as $code => $over ) check( "book check: $code", cic_rev_book_check( array_merge( $ok, $over ) ) === $code );

/* Staff booking (a walk-in): skips the opening, closing, limit, portfolio and note rules, never the Reviewer, Slot, taken or overlap ones */
foreach ( [ 'not_open' => [ 'now' => $t - 8 * 86400 ], 'closed' => [ 'now' => $t - 3600 ], 'limit' => [ 'mine' => [ $t + 3600, $t + 4800 ] ], 'portfolio' => [ 'has_portfolio' => false ], 'note' => [ 'note' => '  ' ] ] as $code => $over ) {
	check( "book check (staff): skips $code", cic_rev_book_check( array_merge( $ok, [ 'staff' => true ], $over ) ) === '' );
}
foreach ( [ 'reviewer' => [ 'reviewer' => [ 'status' => 'pending', 'slots' => [ $t ] ] ], 'slot' => [ 'slot' => $t + 2400 ], 'taken' => [ 'taken' => [ $t ] ], 'overlap' => [ 'mine' => [ $t + 600 ] ] ] as $code => $over ) {
	check( "book check (staff): still $code", cic_rev_book_check( array_merge( $ok, [ 'staff' => true ], $over ) ) === $code );
}
check( 'book check: no staff flag, no skipping', cic_rev_book_check( array_merge( $ok, [ 'now' => $t - 3600 ] ) ) === 'closed' );

/* Staff screens: the Review Event settings form */
lift( "$core/reviews/admin.php", 'cic_rev_settings_clean' );
lift( "$core/reviews/events.php", 'cic_rev_settings_defaults' ); // the real defaults, not a copy that could drift from them
[ $c, $e ] = cic_rev_settings_clean( [ 'format' => 'hybrid', 'len' => '25', 'gap' => '5', 'per_student' => '2', 'book_days' => '10', 'close_hours' => '12', 'approve_all' => '1' ], cic_rev_settings_defaults() );
check( 'settings: a valid form is kept', ! $e && $c === [ 'format' => 'hybrid', 'len' => 25, 'gap' => 5, 'per_student' => 2, 'book_days' => 10, 'close_hours' => 12, 'approve_all' => true ] );
[ $c, $e ] = cic_rev_settings_clean( [ 'format' => 'bogus', 'len' => '1', 'gap' => '-3', 'per_student' => '0', 'book_days' => 'x', 'close_hours' => '999' ], cic_rev_settings_defaults() );
check( 'settings: every bad field is reported by name', array_keys( $e ) === [ 'format', 'len', 'gap', 'per_student', 'book_days', 'close_hours' ] );
[ $c ] = cic_rev_settings_clean( [], [ 'kept' => 1 ] + cic_rev_settings_defaults() );
check( 'settings: an unticked box is off, and a key staff never see is kept', $c['approve_all'] === false && $c['kept'] === 1 );

/* Portfolio reviews: what a student is told, and booking takes the same lock as Reviewers' times */
lift( "$core/reviews/sessions.php", 'cic_rev_book_message' );
check( 'book message: taken', cic_rev_book_message( 'taken' ) === 'That time was just taken. Pick another.' );
check( 'book message: one review per student', preg_match( '/one review/', cic_rev_book_message( 'limit', 1 ) ) === 1 && preg_match( '/up to 3 reviews/', cic_rev_book_message( 'limit', 3 ) ) === 1 );
check( 'book message: every rule has its own words', count( array_unique( array_map( 'cic_rev_book_message', [ 'not_open', 'closed', 'reviewer', 'slot', 'taken', 'limit', 'overlap', 'portfolio', 'note' ] ) ) ) === 9 );
$rev_sessions_src = (string) file_get_contents( "$core/reviews/sessions.php" );
$rev_change_src   = (string) file_get_contents( "$core/reviews/change.php" );
$lock_uses = 0; // the lock's name in any form ('rev_book_' . $id, "rev_book_$id", …), but not cic_rev_book_check and the like
foreach ( [ $core, $theme ] as $dir ) foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir ) ) as $f ) {
	if ( $f->isFile() && substr( (string) $f, -4 ) === '.php' ) $lock_uses += preg_match_all( '/(?<!\w)rev_book_/', (string) file_get_contents( (string) $f ) );
}
check( 'a Review Event\'s lock is taken in one place only (cic_rev_with_event): every change goes through it', 1 === $lock_uses && false !== strpos( fn_body( "$core/reviews/change.php", 'cic_rev_with_event' ), "\$lock  = 'rev_book_' . \$event_id;" ) && strpos( $rev_change_src, 'cic_rev_change_facts( $cause, $what, $event_id ); // from here on' ) !== false && strpos( $rev_change_src, 'finally' ) !== false );
check( 'the Reviewer-without-account portfolio link is signed and the file route checks it', strpos( $rev_sessions_src, "'cic_file_anon_ok'" ) !== false && strpos( (string) file_get_contents( "$core/accounts/files.php" ), "'cic_file_anon_ok'" ) !== false );

/* The pages' sections (1.27.0): site.js keeps only the text section; every other is in the file inc/sections.php lists
   for its page, so ci_section_files() can load it. */
$site_js = (string) file_get_contents( "$ROOT/careers-industry/assets/js/site.js" );
preg_match_all( "/SECTION\\('([a-z-]+)\\./", $site_js, $sm );
check( 'site.js holds only the text section', array_unique( $sm[1] ) === [ 'any' ] );
preg_match( '/const CI_SECTION_FILES = \[(.*?)\n\];/s', (string) file_get_contents( "$theme/sections.php" ), $fm );
preg_match_all( "/'([a-z-]+)'\s*=>\s*\[([^\]]*)\]/", $fm[1] ?? '', $files, PREG_SET_ORDER );
$sec_ok = count( $files ) === 17;
foreach ( $files as $f ) {
	$js = (string) @file_get_contents( "$ROOT/careers-industry/assets/js/sections/{$f[1]}.js" );
	preg_match_all( "/SECTION\\('([a-z-]+)\\./", $js, $im );
	preg_match_all( "/'([a-z-]+)'/", $f[2], $views );
	$ids = $f[1] === 'event-pages' ? $views[1] : array_unique( $im[1] ); // the event pages register theirs in a loop
	$sec_ok = $sec_ok && $js !== '' && ! array_diff( $ids, $views[1] ) && strpos( $js, 'window.CI_SECS' ) !== false;
}
check( 'every section file is listed with the views it serves, and registers itself', $sec_ok );

/* 1.28.0: the placeholder art lives in guides.js (only pages with a guide or the student grid load it), and data only one
   page uses lives in that page's section file. */
$guides_js = (string) file_get_contents( "$ROOT/careers-industry/assets/js/guides.js" );
check( 'the placeholder art is in guides.js, not site.js', strpos( $site_js, 'function pgArt0(' ) === false && strpos( $guides_js, 'function pgArt0(' ) !== false && preg_match( '/\n\s+pgArt: pgArt,/', $guides_js ) );
$moved_ok = true;
foreach ( [ 'EVENT_PAGES' => 'event-pages', 'FAQS' => 'credit', 'CREDIT_FACTS' => 'credit', 'CREDIT_STEPS' => 'credit', 'TIERS' => 'partners', 'alumniCards' => 'alumni' ] as $name => $file ) {
	$js        = (string) @file_get_contents( "$ROOT/careers-industry/assets/js/sections/$file.js" );
	$moved_ok = $moved_ok && ! preg_match( '/\b' . $name . '\b/', $site_js ) && preg_match( '/(var|function) ' . $name . '\b/', $js );
}
check( 'single-page data is in its section file only', $moved_ok );
check( 'the student portfolio grid loads the guides (for its art)', strpos( (string) file_get_contents( "$theme/setup.php" ), "'portfolio.students'" ) !== false );

/* Features (1.29.0): every section with a live part has a generator that makes its heading and intro blocks, and the
   block knows the c attribute on both sides. */
$feat_php = (string) file_get_contents( "$theme/convert-features.php" );
$feat_ok  = true;
foreach ( [ 'home.hero', 'home.week', 'home.dates', 'jobs.board', 'credit.apply', 'events.fair', 'events.season', 'portfolio.guide', 'portfolio.students', 'resume.guide', 'advising.times', 'advising.form', 'pathways.ladder', 'pathways.programs', 'pathways.strip', 'contact.form', 'contact.meeting', 'employers.meet', 'employers.partners', 'community.partners', 'alumni.now', 'alumni.events' ] as $id ) {
	$feat_ok = $feat_ok && ( strpos( $feat_php, "'$id'" ) !== false || ( strpos( $id, '.guide' ) !== false && strpos( $feat_php, "\$v . '.guide'" ) !== false ) );
}
check( 'every section with a live part becomes blocks around a feature', $feat_ok && strpos( $feat_php, "\$split[ \$v . '.next' ]" ) !== false );
check( 'the section block has the feature attribute (c) in PHP and the editor', strpos( (string) file_get_contents( "$theme/sections.php" ), "'c'   => [" ) !== false && strpos( (string) file_get_contents( "$ROOT/careers-industry/assets/js/editor.js" ), "c: { type: 'boolean', default: false }" ) !== false );
$drawn_php = (string) file_get_contents( "$theme/convert-drawn.php" );
$drawn_ok  = true;
foreach ( [ 'home.path', 'home.partners', 'home.strip', 'partners.ways', 'partners.studios', 'expo.banner', 'expo.day', 'events.expo', 'community.example', 'exhibitions.expect', 'reviews.expect' ] as $id ) {
	$drawn_ok = $drawn_ok && strpos( $drawn_php, "'$id'" ) !== false;
}
check( 'every animated or drawn section becomes blocks (1.30.0)', $drawn_ok );
check( 'every section has a pattern, and the inserter offers features only (1.31.0)', strpos( (string) file_get_contents( "$theme/section-patterns.php" ), 'register_block_pattern(' ) !== false && strpos( (string) file_get_contents( "$ROOT/careers-industry/assets/js/editor.js" ), "scope: [], keywords" ) !== false && strpos( $feat_php, 'function ci_feature_list' ) !== false );
/* The Expo Survey and opt-out features (1.45.0): features like the others, in expo-live.js (still 17 section files). */
$sec_php  = (string) file_get_contents( "$theme/sections.php" );
$only     = preg_match( '/const CI_FEATURE_ONLY = \[([^\]]*)\]/', $sec_php, $om ) ? $om[1] : '';
$live_js  = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/expo-live.js" );
$after_ok = count( glob( "$ROOT/careers-industry/assets/js/sections/*.js" ) ) - count( glob( "$ROOT/careers-industry/assets/js/sections/*.min.js" ) ) === 17;
foreach ( [ 'expo.survey', 'expo.optout' ] as $id ) {
	$after_ok = $after_ok && strpos( $only, "'$id'" ) !== false && strpos( $feat_php, "[ '$id', " ) !== false && strpos( $site_js, "'$id': ['Illinois Design Expo|" ) !== false && strpos( $live_js, "SECTION('$id', " ) !== false;
}
check( 'the Expo Survey and opt-out are features in CI_FEATURE_ONLY, ci_feature_list, SEC_KEYS and expo-live.js; 17 section files', $after_ok );
check( 'My Expo gains the two features once, in the dashboard (ci_expo_my_v2)', (bool) preg_match( "/function ci_expo_my_v2\(\) \{\s*if \( ci_flag\( 'ci_expo_my_v2' \) \|\| ! \( is_admin\(\)/", (string) file_get_contents( "$theme/expo-pages.php" ) ) );
check( 'motion styles are registered and brought to life (1.32.0)', strpos( (string) file_get_contents( "$theme/block-styles.php" ), "'rising'" ) !== false && strpos( (string) file_get_contents( "$theme/block-styles.php" ), "'ciShapes'" ) !== false && strpos( (string) file_get_contents( "$ROOT/careers-industry/assets/js/site.js" ), 'function setupMotion(' ) !== false );
/* Page paths walk every parent (1.43.0): the Expo's pages sit two levels down. */
lift( "$theme/pages.php", 'ci_page_defs' );
lift( "$theme/pages.php", 'ci_page_path' );
check( 'page path: a grandchild', ci_page_path( 'expo-exhibitors', ci_page_defs() ) === 'events/illinois-design-expo/exhibitors' );
check( 'page path: the Program and My Expo (1.44.0)', ci_page_path( 'expo-program', ci_page_defs() ) === 'events/illinois-design-expo/program' && ci_page_path( 'expo-my', ci_page_defs() ) === 'events/illinois-design-expo/my-expo' );
check( 'page path: a child and a top-level page', ci_page_path( 'expo', ci_page_defs() ) === 'events/illinois-design-expo' && ci_page_path( 'jobs', ci_page_defs() ) === 'jobs' );
check( 'page path: an unknown view, and a loop, end', ci_page_path( 'nope', ci_page_defs() ) === '' && ci_page_path( 'a', [ 'a' => [ 'A', '', 'a', 'b' ], 'b' => [ 'B', '', 'b', 'a' ] ] ) === 'b/a' );
check( 'the five Expo pages are block pages under the Expo', ! array_diff( [ 'expo-exhibitors', 'expo-program', 'expo-partners', 'expo-students', 'expo-my' ], array_keys( array_filter( ci_page_defs(), fn( $d ) => ( $d[3] ?? '' ) === 'expo' && ( $d[4] ?? '' ) === 'blocks' ) ) ) );
check( 'new pages are saved slashed (guide steps keep their \\u003c)', strpos( (string) file_get_contents( "$theme/pages.php" ), "'post_content' => wp_slash(" ) !== false );

/* Personal data: every exporter group can also be erased (each group is [ label, export, erase ]). */
$priv = (string) file_get_contents( "$core/privacy.php" );
preg_match_all( "/\\\$g\['(cic-[a-z]+)'\] = \[/", $priv, $gm );
check( 'privacy: the groups are found', count( $gm[1] ) >= 8 );
check( 'privacy: exporters and erasers are registered from the same groups', substr_count( $priv, "foreach ( cic_priv_groups() as \$id => [ \$label, \$export ] )" ) === 1 && substr_count( $priv, "foreach ( cic_priv_groups() as \$id => [ \$label, , \$erase ] )" ) === 1 );

/* Analytics: the stored settings, the key check and the role map (PostHog, phase 1). */
require_once "$core/analytics.php";
if ( ! function_exists( 'add_settings_error' ) ) {
	function add_settings_error( $setting, $code, $message, $type = 'error' ) { $GLOBALS['__settings_errors'][] = [ $setting, $code, $message, $type ]; }
}
check( 'analytics key: a project API key passes', cic_analytics_key_ok( 'phc_AbC123xyz' ) );
foreach ( [ '', 'phx_abc', 'phc_', 'phc_a b' ] as $k ) check( 'analytics key: ' . json_encode( $k ) . ' fails', ! cic_analytics_key_ok( $k ) );
$GLOBALS['__settings_errors'] = [];
check( 'analytics clean: a good key is trimmed and the Project ID made a number', cic_analytics_clean( [ 'key' => ' phc_good1234 ', 'project' => '42' ], [ 'key' => '', 'project' => 0 ] ) === [ 'key' => 'phc_good1234', 'project' => 42 ] && ! $GLOBALS['__settings_errors'] );
check( 'analytics clean: a bad key keeps the old one and says why; a bad Project ID is 0', cic_analytics_clean( [ 'key' => 'nope', 'project' => 'x' ], [ 'key' => 'phc_old12345', 'project' => 7 ] ) === [ 'key' => 'phc_old12345', 'project' => 0 ] && [ [ 'cic_analytics', 'cic_analytics_key', 'That doesn’t look like a PostHog project API key. It starts with phc_ and is on your project’s settings page.', 'error' ] ] === $GLOBALS['__settings_errors'] );
$GLOBALS['__settings_errors'] = [];
check( 'analytics clean: an empty key turns analytics off, without an error', '' === cic_analytics_clean( [ 'key' => '' ], [ 'key' => 'phc_old12345', 'project' => 7 ] )['key'] && ! $GLOBALS['__settings_errors'] );
foreach ( [ 'student' => 'student', 'faculty' => 'faculty', 'alumni' => 'alumni', 'employer' => 'partner', 'community' => 'partner', 'pending' => 'pending', 'admin' => '', '' => '', 'bogus' => '' ] as $kind => $role ) check( "analytics role: \"$kind\" is \"$role\"", cic_analytics_role( $kind ) === $role );
check( 'analytics: empty settings are off, with an empty key and Project ID 0', [ 'key' => '', 'project' => 0 ] === cic_analytics_opts() && ! cic_analytics_on() && null === cic_analytics_front_config() && ! cic_analytics_personal_ready() );
$GLOBALS['__opt']['cic_analytics'] = [ 'key' => 'phc_e2etest', 'project' => 5 ];
check( 'analytics: on with a key; signed out, the front config carries no ID or role', cic_analytics_on() && [ 'key' => 'phc_e2etest', 'host' => 'https://us.i.posthog.com', 'assets' => 'https://us-assets.i.posthog.com', 'id' => null, 'role' => null ] === cic_analytics_front_config() );
check( 'analytics: without CI_POSTHOG_PERSONAL_KEY, erasure is not ready', ! cic_analytics_personal_ready() );
if ( ! function_exists( 'cic_acting_admin' ) ) {
	function cic_acting_admin() { return (int) ( $GLOBALS['__acting'] ?? 0 ); } // stand-in: the real one reads the session (inc/accounts/actas.php)
}
$GLOBALS['__acting'] = 1;
check( 'analytics: an Administrator acting as someone loads nothing from PostHog, as the server side sends nothing (cic_analytics_who)', null === cic_analytics_front_config() );
$GLOBALS['__acting'] = 0;
unset( $GLOBALS['__opt']['cic_analytics'] );
$anSrc = (string) file_get_contents( "$core/analytics.php" );
check( 'analytics settings form: the Erasure row names the person:write scope', str_contains( $anSrc, 'with the person:write scope' ) && str_contains( $anSrc, 'The key needs the person:write scope.' ) );
check( 'analytics.js: loaded resets a browser whose distinct ID is not the Analytics ID', (bool) preg_match( '/get_distinct_id\(\) !== A\.id\) ph\.reset\(\)/', (string) file_get_contents( "$ROOT/careers-industry/assets/js/analytics.js" ) ) );

/* Analytics, phase 2: what a server event may carry, the anonymous cookie's distinct ID, and the payload. */
check( 'analytics props: event_signed_up keeps its two keys and drops a name and an email address', cic_analytics_props( 'event_signed_up', [ 'event_type' => 'workshops', 'waitlisted' => true, 'name' => 'Ann', 'email' => 'a@b.c' ] ) === [ 'event_type' => 'workshops', 'waitlisted' => true ] );
check( 'analytics props: an event_type that isn\'t a lower-case slug is dropped', cic_analytics_props( 'event_signed_up', [ 'event_type' => 'Workshops!' ] ) === [] );
check( 'analytics props: an unknown request_type is dropped, the format kept', cic_analytics_props( 'advising_request_sent', [ 'request_type' => 'other', 'format' => 'virtual' ] ) === [ 'format' => 'virtual' ] );
check( 'analytics props: an interest that holds an email address is dropped', cic_analytics_props( 'inquiry_sent', [ 'interest' => 'a@b.c' ] ) === [] );
check( 'analytics props: an interest with a run of five digits, or past 80 characters, is dropped; a plain one is kept', cic_analytics_props( 'inquiry_sent', [ 'interest' => 'Call 21712' ] ) === [] && cic_analytics_props( 'inquiry_sent', [ 'interest' => str_repeat( 'a', 81 ) ] ) === [] && cic_analytics_props( 'inquiry_sent', [ 'interest' => 'Hire our students' ] ) === [ 'interest' => 'Hire our students' ] );
check( 'analytics props: a value of the wrong type is dropped', cic_analytics_props( 'event_signed_up', [ 'waitlisted' => 1 ] ) === [] && cic_analytics_props( 'review_session_booked', [ 'at_expo' => 'yes' ] ) === [] && cic_analytics_props( 'review_session_booked', [ 'at_expo' => false ] ) === [ 'at_expo' => false ] );
check( 'analytics props: account_created keeps via and requested_role from their lists', cic_analytics_props( 'account_created', [ 'via' => 'netid', 'requested_role' => 'partner' ] ) === [ 'via' => 'netid', 'requested_role' => 'partner' ] && cic_analytics_props( 'account_created', [ 'via' => 'google', 'requested_role' => 'student' ] ) === [] );
check( 'analytics props: job_saved carries nothing', cic_analytics_props( 'job_saved', [ 'link' => 'x' ] ) === [] );
check( 'analytics props: an unknown event carries nothing', cic_analytics_props( 'nope', [ 'a' => 1 ] ) === [] );
check( 'analytics cookie: the distinct ID in the PostHog cookie', cic_analytics_cookie_id( [ 'ph_phc_x_posthog' => rawurlencode( '{"distinct_id":"abc-1"}' ) ], 'phc_x' ) === 'abc-1' );
check( 'analytics cookie: a missing cookie is empty', cic_analytics_cookie_id( [], 'phc_x' ) === '' && cic_analytics_cookie_id( [ 'ph_phc_y_posthog' => rawurlencode( '{"distinct_id":"abc-1"}' ) ], 'phc_x' ) === '' );
check( 'analytics cookie: a cookie that isn\'t JSON is empty', cic_analytics_cookie_id( [ 'ph_phc_x_posthog' => 'not json' ], 'phc_x' ) === '' );
check( 'analytics cookie: a distinct ID with characters outside the list is empty', cic_analytics_cookie_id( [ 'ph_phc_x_posthog' => rawurlencode( '{"distinct_id":"<script>"}' ) ], 'phc_x' ) === '' && cic_analytics_cookie_id( [ 'ph_phc_x_posthog' => rawurlencode( '{"distinct_id":5}' ) ], 'phc_x' ) === '' && cic_analytics_cookie_id( [ 'ph_phc_x_posthog' => [ 'x' ] ], 'phc_x' ) === '' );
$ph_json = '{"distinct_id":"019a-anon","$initial_person_info":{"u":"https://site/?s=%22portfolio%22"}}';
check( 'analytics cookie: a value PHP already decoded, holding a %22 in the landing URL, still gives the ID', cic_analytics_cookie_id( [ 'ph_phc_x_posthog' => $ph_json ], 'phc_x' ) === '019a-anon' );
check( 'analytics cookie: the still-encoded form gives the ID too', cic_analytics_cookie_id( [ 'ph_phc_x_posthog' => rawurlencode( $ph_json ) ], 'phc_x' ) === '019a-anon' );
unset( $ph_json );
check( 'cron: the analytics flush is cleared on deactivation and on wipe', str_contains( (string) file_get_contents( dirname( $core ) . '/careers-industry-core.php' ), "'cic_analytics_flush'" ) && str_contains( (string) file_get_contents( "$core/uninstall-wipe.php" ), "'cic_analytics_flush'" ) );
$ph_v = cic_analytics_payload( 'inquiry_sent', 'anon-1', 'visitor', [ 'interest' => 'Other', 'email' => 'a@b.c' ], 1700000000, 'u-1' );
$ph_s = cic_analytics_payload( 'job_saved', 'id-2', 'student', [], 1700000000, 'u-2' );
check( 'analytics payload: a visitor makes no person profile; the props are filtered and the library named', $ph_v === [ 'event' => 'inquiry_sent', 'distinct_id' => 'anon-1', 'uuid' => 'u-1', 'timestamp' => gmdate( 'c', 1700000000 ), 'properties' => [ 'interest' => 'Other', 'role' => 'visitor', '$lib' => 'careers-industry', '$geoip_disable' => true, '$process_person_profile' => false ] ] );
check( 'analytics payload: a student\'s has the role and no $process_person_profile', 'student' === $ph_s['properties']['role'] && ! array_key_exists( '$process_person_profile', $ph_s['properties'] ) && gmdate( 'c', 1700000000 ) === $ph_s['timestamp'] );
unset( $ph_v, $ph_s );

/* Analytics, phase 2: one list of events, and the flush (bounded, locked, one DELETE per batch) against a stand-in $wpdb. */
$ph_seven = [ 'account_created', 'event_signed_up', 'review_session_booked', 'advising_request_sent', 'inquiry_sent', 'expo_registered', 'job_saved' ];
check( 'analytics events: one list, the seven events, each with its rules', function_exists( 'cic_analytics_events' ) && array_keys( cic_analytics_events() ) === $ph_seven && ! in_array( false, array_map( 'is_array', cic_analytics_events() ), true ) );
check( 'analytics events: capture and props both read cic_analytics_events(), and no event name is written in either', str_contains( fn_body( "$core/analytics.php", 'cic_analytics_capture' ), 'cic_analytics_events()' ) && str_contains( fn_body( "$core/analytics.php", 'cic_analytics_props' ), 'cic_analytics_events()' ) && ! preg_match( "/'(" . implode( '|', $ph_seven ) . ")'/", fn_body( "$core/analytics.php", 'cic_analytics_capture' ) . fn_body( "$core/analytics.php", 'cic_analytics_props' ) ) );
if ( ! function_exists( 'wp_generate_uuid4' ) ) { function wp_generate_uuid4() { static $n = 0; return 'u-' . ++$n; } }
$GLOBALS['__opt']['cic_analytics'] = [ 'key' => 'phc_e2etest', 'project' => 0 ];
$_COOKIE['ph_phc_e2etest_posthog'] = '{"distinct_id":"anon-9"}';
$ph_took = array_filter( $ph_seven, fn( $e ) => cic_analytics_capture( $e, 0 ) );
check( 'analytics events: every event capture accepts has a rules entry, and every rules entry is accepted; an unknown one is not', $ph_took === $ph_seven && array_keys( cic_analytics_events() ) === array_values( $ph_took ) && ! cic_analytics_capture( 'nope', 0 ) );
check( 'analytics who: a visitor is its cookie ID and the role visitor, with no anon key', [ 'id' => 'anon-9', 'role' => 'visitor' ] === cic_analytics_who( 0 ) );
foreach ( array_keys( $GLOBALS['__opt'] ) as $k ) if ( str_starts_with( $k, 'cic_analytics_q_' ) ) unset( $GLOBALS['__opt'][ $k ] );
unset( $_COOKIE['ph_phc_e2etest_posthog'], $ph_took );

// These four WordPress stand-ins stay defined for the rest of the run (PHP can't undefine a function). Each records into, or answers from, its own
// $GLOBALS entry (__cache_del, __posts, __post_res, __single), which nothing after this block reads, and none of them is defined by wp_shim.php or later.
if ( ! function_exists( 'maybe_unserialize' ) ) { function maybe_unserialize( $v ) { return is_string( $v ) && false !== ( $u = @unserialize( $v ) ) ? $u : $v; } }
if ( ! function_exists( 'wp_cache_delete' ) ) { function wp_cache_delete( $k, $g = '' ) { $GLOBALS['__cache_del'][] = [ $k, $g ]; return true; } }
if ( ! function_exists( 'wp_remote_post' ) ) { function wp_remote_post( $url, $a = [] ) { $GLOBALS['__posts'][] = [ $url, $a ]; return $GLOBALS['__post_res'] ?? [ 'code' => 200, 'body' => '' ]; } }
if ( ! function_exists( 'wp_schedule_single_event' ) ) { function wp_schedule_single_event( $ts, $hook ) { $GLOBALS['__single'][] = [ $ts, $hook ]; return true; } }
$ph_db = $GLOBALS['wpdb'];
$GLOBALS['wpdb'] = new class {
	public $prefix = 'wp_'; public $options = 'wp_options'; public $busy = false; public $del_fail = false; public $rows = []; public $asked = []; public $ran = []; public $held = 0;
	function suppress_errors( $s = true ) { return false; }
	function esc_like( $s ) { return addcslashes( $s, '_%\\' ); }
	function prepare( $q, ...$a ) { if ( 1 === count( $a ) && is_array( $a[0] ) ) $a = $a[0]; return [ $q, $a ]; }
	function get_var( $q ) { if ( $this->busy ) return '0'; $this->held++; return '1'; } // GET_LOCK
	function query( $q ) { if ( str_starts_with( $q[0], 'SELECT RELEASE_LOCK' ) ) { $this->held--; return 1; } $this->ran[] = $q; return $this->del_fail && str_starts_with( $q[0], 'DELETE' ) ? false : count( $q[1] ); }
	function get_results( $q ) { $this->asked[] = $q; return $this->rows; }
};
$ph_row = fn( $i, $age = 0 ) => (object) [ 'option_name' => "cic_analytics_q_$i", 'option_value' => serialize( [ 'event' => 'job_saved', 'uuid' => "u$i", 'timestamp' => gmdate( 'c', time() - $age ) ] ) ];
$ph_reset = function ( $rows, $res = null ) { $GLOBALS['wpdb']->rows = $rows; $GLOBALS['wpdb']->asked = []; $GLOBALS['wpdb']->ran = []; $GLOBALS['__posts'] = []; $GLOBALS['__single'] = []; $GLOBALS['__cache_del'] = []; $GLOBALS['__post_res'] = $res; $GLOBALS['__next']['cic_analytics_flush'] = false; };
$ph_del = fn() => array_values( array_filter( $GLOBALS['wpdb']->ran, fn( $q ) => str_starts_with( $q[0], 'DELETE FROM wp_options WHERE option_name IN (' ) ) );

$ph_reset( [ $ph_row( 1 ) ] );
$GLOBALS['wpdb']->busy = true;
cic_analytics_flush();
check( 'analytics flush: another flush holding the lock means this one reads and sends nothing', [] === $GLOBALS['wpdb']->asked && [] === $GLOBALS['__posts'] && [] === $GLOBALS['wpdb']->ran );
check( 'analytics flush: ... and, with no flush waiting, schedules one a minute on, so an event queued after the other one read is not left behind', 1 === count( $GLOBALS['__single'] ) && 'cic_analytics_flush' === $GLOBALS['__single'][0][1] && time() + 60 >= $GLOBALS['__single'][0][0] && time() + 59 <= $GLOBALS['__single'][0][0] );
$ph_reset( [ $ph_row( 1 ) ] );
$GLOBALS['__next']['cic_analytics_flush'] = true;
cic_analytics_flush();
check( 'analytics flush: with the lock held and a flush already waiting, it schedules nothing', [] === $GLOBALS['__single'] && [] === $GLOBALS['wpdb']->asked );
$GLOBALS['wpdb']->busy = false;

$ph_reset( array_map( $ph_row, range( 1, 3 ) ) );
cic_analytics_flush();
$ph_q = $GLOBALS['wpdb']->asked[0] ?? [ '', [] ];
check( 'analytics flush: reads at most 500 queued rows, oldest first', 1 === count( $GLOBALS['wpdb']->asked ) && str_contains( $ph_q[0], 'ORDER BY option_id LIMIT %d' ) && [ 'cic\_analytics\_q\_%', 500 ] === $ph_q[1] );
check( 'analytics flush: a sent batch is deleted in one prepared DELETE ... IN, its cache cleared, and the lock let go', 1 === count( $GLOBALS['__posts'] ) && [ [ 'DELETE FROM wp_options WHERE option_name IN (%s,%s,%s)', [ 'cic_analytics_q_1', 'cic_analytics_q_2', 'cic_analytics_q_3' ] ] ] === $ph_del() && 3 === count( $GLOBALS['__cache_del'] ) && 0 === $GLOBALS['wpdb']->held );
check( 'analytics flush: a run that read fewer than 500 schedules nothing', [] === $GLOBALS['__single'] );

$ph_reset( array_map( $ph_row, range( 1, 500 ) ) );
cic_analytics_flush();
check( 'analytics flush: 500 rows go as five batches, each deleted by its own DELETE', 5 === count( $GLOBALS['__posts'] ) && 5 === count( $ph_del() ) && 100 === count( $ph_del()[4][1] ) );
check( 'analytics flush: a full read that all sent schedules another run now', [ [ time(), 'cic_analytics_flush' ] ] === $GLOBALS['__single'] || [ [ time() - 1, 'cic_analytics_flush' ] ] === $GLOBALS['__single'] );
$ph_reset( array_map( $ph_row, range( 1, 500 ) ) );
$GLOBALS['__next']['cic_analytics_flush'] = true;
cic_analytics_flush();
check( 'analytics flush: ... unless one is already scheduled', [] === $GLOBALS['__single'] );

$ph_reset( array_map( $ph_row, range( 1, 500 ) ), [ 'code' => 503, 'body' => '' ] );
cic_analytics_flush();
check( 'analytics flush: a failed send keeps its batch, stops, retries in five minutes, and lets the lock go', 1 === count( $GLOBALS['__posts'] ) && [] === $ph_del() && 1 === count( $GLOBALS['__single'] ) && time() + 300 >= $GLOBALS['__single'][0][0] && time() + 299 <= $GLOBALS['__single'][0][0] && 0 === $GLOBALS['wpdb']->held );

$ph_reset( [ $ph_row( 1, 2 * DAY_IN_SECONDS ), $ph_row( 2 ), (object) [ 'option_name' => 'cic_analytics_q_3', 'option_value' => 'junk' ] ] );
cic_analytics_flush();
check( 'analytics flush: an event over a day old and a value that isn\'t one are deleted unsent, in one DELETE', 1 === count( $GLOBALS['__posts'] ) && [ 'u2' ] === array_column( json_decode( $GLOBALS['__posts'][0][1]['body'], true )['batch'], 'uuid' ) && [ [ 'cic_analytics_q_1', 'cic_analytics_q_3' ], [ 'cic_analytics_q_2' ] ] === array_column( $ph_del(), 1 ) );

$ph_reset( array_map( $ph_row, range( 1, 500 ) ) );
$GLOBALS['wpdb']->del_fail = true;
cic_analytics_flush();
check( 'analytics flush: a sent batch whose DELETE fails stops the run, retries in five minutes and never schedules one now', 1 === count( $GLOBALS['__posts'] ) && 1 === count( $ph_del() ) && 1 === count( $GLOBALS['__single'] ) && time() + 299 <= $GLOBALS['__single'][0][0] && time() + 300 >= $GLOBALS['__single'][0][0] && 0 === $GLOBALS['wpdb']->held );
$ph_reset( [ $ph_row( 1, 2 * DAY_IN_SECONDS ), $ph_row( 2 ) ] );
cic_analytics_flush();
check( 'analytics flush: a failed DELETE of old rows stops before sending, and retries in five minutes', [] === $GLOBALS['__posts'] && 1 === count( $GLOBALS['__single'] ) && time() + 299 <= $GLOBALS['__single'][0][0] && 0 === $GLOBALS['wpdb']->held );
$GLOBALS['wpdb']->del_fail = false;

unset( $GLOBALS['__opt']['cic_analytics'] );
$ph_reset( array_map( $ph_row, range( 1, 2 ) ) );
cic_analytics_flush();
check( 'analytics flush: with analytics off, the rows read are deleted in one DELETE and nothing is sent', [] === $GLOBALS['__posts'] && [ [ 'cic_analytics_q_1', 'cic_analytics_q_2' ] ] === array_column( $ph_del(), 1 ) && 0 === $GLOBALS['wpdb']->held );
/* Analytics, phase 3: Erasure and Account Deletion delete the account from PostHog (the deletion queue and its cron). */
$ph_has = function_exists( 'cic_analytics_forget' ) && function_exists( 'cic_analytics_erase' ) && function_exists( 'cic_analytics_erase_wait' ) && function_exists( 'cic_analytics_erase_request' );
check( 'analytics erase: the four phase 3 functions exist', $ph_has );
$ph_call = fn( string $f, ...$a ) => function_exists( $f ) ? $f( ...$a ) : null;
check( 'analytics erase wait: 0, 5 minutes, 30 minutes, 2 hours, then 6 hours, for 0 to 5 failed tries; below 0 is 0', array_map( fn( $n ) => $ph_call( 'cic_analytics_erase_wait', $n ), range( -1, 5 ) ) === [ 0, 0, 300, 1800, 7200, 21600, 21600 ] );
check( 'analytics erase request: PostHog\'s bulk delete for the project, the events and recordings with it', $ph_call( 'cic_analytics_erase_request', 'abc', 42 ) === [ 'url' => 'https://us.posthog.com/api/projects/42/persons/bulk_delete/', 'body' => [ 'distinct_ids' => [ 'abc' ], 'delete_events' => true, 'delete_recordings' => true ] ] );
$ph_src  = (string) file_get_contents( "$core/analytics.php" );
$ph_priv = (string) file_get_contents( "$core/privacy.php" );
$ph_acct = substr( $ph_priv, (int) strpos( $ph_priv, "\$g['cic-account'] = [" ), (int) strpos( $ph_priv, "\$g['cic-consent'] = [" ) - (int) strpos( $ph_priv, "\$g['cic-account'] = [" ) );
$ph_era  = substr( $ph_acct, (int) strpos( $ph_acct, 'return [ false, false, [] ];' ) );
check( 'analytics erase: the cic-account eraser calls cic_analytics_forget() (if it is there) before its delete_user_meta loop, and says so only when a deletion was queued', false !== strpos( $ph_era, "function_exists( 'cic_analytics_forget' ) && cic_analytics_forget( \$u->ID )" ) && before( $ph_era, 'cic_analytics_forget( $u->ID )', 'delete_user_meta( $u->ID, $k )' ) && false !== strpos( $ph_era, "'What PostHog holds about this account is being deleted from it. The activity log shows when it’s done.'" ) );
check( 'analytics erase: when no deletion was queued, the cic-account eraser\'s meta loop keeps cic_analytics_id, so a later Erasure can queue it', false !== strpos( $ph_era, "\$queued = function_exists( 'cic_analytics_forget' ) && cic_analytics_forget( \$u->ID );" ) && (bool) preg_match( "/if \\( \\\$queued \\) \\{\\s*\\+\\+\\\$n;/", $ph_era ) && false !== strpos( $ph_era, "&& ( \$queued || 'cic_analytics_id' !== \$k ) ) {" ) && before( $ph_era, '$queued = ', 'delete_user_meta( $u->ID, $k )' ) );
check( 'analytics erase: Account Deletion queues the deletion at delete_user priority 5, before WordPress deletes the user meta', false !== strpos( $ph_src, "add_action( 'delete_user', fn( \$uid ) => cic_analytics_forget( (int) \$uid ), 5 );" ) );
check( 'analytics erase: the cron hook runs cic_analytics_erase', false !== strpos( $ph_src, "add_action( 'cic_analytics_erase', 'cic_analytics_erase' );" ) );
check( 'cron: the analytics erase is cleared on deactivation and on wipe', (bool) preg_match( "/function cic_deactivate\(\) \{\s*foreach \( \[[^\]]*'cic_analytics_erase'/", (string) file_get_contents( dirname( $core ) . '/careers-industry-core.php' ) ) && (bool) preg_match( "/const CIC_WIPE_CRON\s*=\s*\[[^\]]*'cic_analytics_erase'/", (string) file_get_contents( "$core/uninstall-wipe.php" ) ) );
$ph_eb   = fn_body( "$core/analytics.php", 'cic_analytics_erase' );
$ph_kl   = array_values( array_filter( explode( "\n", $ph_eb ), fn( $l ) => false !== strpos( $l, 'CI_POSTHOG_PERSONAL_KEY' ) ) );
preg_match_all( '/cic_log\((?:[^;]*)\)\s*;/s', $ph_eb, $ph_lm );
check( 'analytics erase: the personal API key is read only into the Authorization header, and no cic_log() call holds it', 1 === count( $ph_kl ) && (bool) preg_match( "/^\t+'Authorization'\s*=> 'Bearer ' \. CI_POSTHOG_PERSONAL_KEY,$/", $ph_kl[0] ) && $ph_lm[0] && ! array_filter( $ph_lm[0], fn( $c ) => false !== strpos( $c, 'CI_POSTHOG_PERSONAL_KEY' ) ) );
// Global constraint 1: with the project API key empty, the server makes no request to PostHog. Phase 3's first
// cic_analytics_erase() sent with only the personal key and Project ID set, until a review caught it (pull request #92).
// Every function in analytics.php that makes a request tests cic_analytics_on() before its first wp_remote_ call.
function ph_ungated( string $src ): array {
	preg_match_all( '/^function (\w+)\s*\(.*?^}/ms', $src, $m, PREG_SET_ORDER );
	$out = [];
	foreach ( $m as [ $body, $name ] ) {
		$req = strpos( $body, 'wp_remote_' );
		$on  = strpos( $body, 'cic_analytics_on()' );
		if ( false !== $req && ( false === $on || $on > $req ) ) $out[] = $name;
	}
	return $out;
}
check( 'analytics gate: a request with no cic_analytics_on() before it is found', [ 'cic_x_send' ] === ph_ungated( "function cic_x_send(): void {\n\tif ( ! cic_analytics_personal_ready() ) {\n\t\treturn;\n\t}\n\twp_remote_post( 'https://us.posthog.com/x', [] );\n\tcic_analytics_on();\n}\nfunction cic_x_ok(): void {\n\tif ( ! cic_analytics_on() ) {\n\t\treturn;\n\t}\n\twp_remote_post( 'https://us.posthog.com/x', [] );\n}\n" ) );
check( 'analytics gate: every function in analytics.php that sends to PostHog tests cic_analytics_on() first (Global constraint 1)', [] === ph_ungated( $ph_src ) );
$ph_out = [];
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $ROOT . '/careers-industry-core', FilesystemIterator::SKIP_DOTS ) ) as $f ) {
	$s = $f->getExtension() === 'php' ? (string) file_get_contents( $f->getPathname() ) : '';
	if ( 'analytics.php' !== $f->getFilename() && str_contains( $s, 'wp_remote_' ) && preg_match( '/posthog\.com/i', $s ) ) $ph_out[] = $f->getFilename();
}
foreach ( glob( "$theme/*.php" ) as $f ) {
	$s = (string) file_get_contents( $f );
	if ( str_contains( $s, 'wp_remote_' ) && preg_match( '/posthog\.com/i', $s ) ) $ph_out[] = basename( $f );
}
check( 'analytics gate: no PHP file but analytics.php both names posthog.com and makes a request' . ( $ph_out ? ' (' . implode( ', ', $ph_out ) . ')' : '' ), [] === $ph_out );
check( 'analytics forget: takes the flush lock without waiting, so a person deleting their own account never waits on a flush', false !== strpos( fn_body( "$core/analytics.php", 'cic_analytics_forget' ), "cic_lock( 'analytics_flush', 0 )" ) );
$ph_sc = fn_body( dirname( $core ) . '/careers-industry-core.php', 'cic_schedule_cron' );
check( 'analytics erase: cic_schedule_cron re-arms the erase a minute on when a deletion waits and no run is scheduled', before( $ph_sc, "if ( ! wp_next_scheduled( 'cic_analytics_erase' ) ) {", "esc_like( 'cic_analytics_del_' )" ) && before( $ph_sc, "esc_like( 'cic_analytics_del_' )", "wp_schedule_single_event( time() + 60, 'cic_analytics_erase' );" ) );
unset( $ph_sc );
check( 'analytics erase: the pending deletion is a non-autoloaded option', (bool) preg_match( "/add_option\(\s*'cic_analytics_del_' \. \\\$id,\s*\[.*?\],\s*'',\s*false\s*\)/s", fn_body( "$core/analytics.php", 'cic_analytics_forget' ) ) );
lift( "$core/accounts/core.php", 'cic_log_label' );
$ph_sf = fn_body( "$core/analytics.php", 'cic_analytics_settings_form' );
check( 'analytics settings: the Erasure row is ready only with analytics on too; with the key empty it says Erasure waits', false !== strpos( $ph_sf, 'cic_status_line( $ready && $on, $erase )' ) && before( $ph_sf, "if ( \$ready && \$on ) {\n\t\t\$erase = 'Personal API key found in wp-config.php; Erasure deletes from PostHog. The key needs the person:write scope.';", "} elseif ( \$ready ) {" ) && false !== strpos( $ph_sf, "'Personal API key found in wp-config.php. Erasure waits while analytics is off: deletions go to PostHog once the project API key is saved again. The key needs the person:write scope.'" ) );
unset( $ph_sf );
check( 'analytics erase: the activity log names the three PostHog actions', 'Queued for deletion from PostHog' === cic_log_label( 'posthog_queued' ) && 'Deleted from PostHog' === cic_log_label( 'posthog_deleted' ) && 'Deletion from PostHog failed; trying again' === cic_log_label( 'posthog_failed' ) );
unset( $ph_src, $ph_priv, $ph_acct, $ph_era, $ph_eb, $ph_kl, $ph_lm );

// The queue and the cron against the stand-in $wpdb above. These three stand-ins stay defined for the rest of the run, guarded like the ones above;
// get_user_meta answers from $GLOBALS['__um'] as the relationships checks' stand-in does. cic_log is never lifted, so a stand-in can't hide the real one.
if ( ! function_exists( 'get_user_meta' ) ) { function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['__um'][ $u ][ $k ] ?? ''; } }
if ( ! function_exists( 'delete_user_meta' ) ) { function delete_user_meta( $u, $k ) { unset( $GLOBALS['__um'][ $u ][ $k ] ); return true; } }
if ( ! function_exists( 'cic_log' ) ) { function cic_log( $action, $subject_id = 0, $detail = '', $actor_id = null ) { $GLOBALS['__log'][] = [ $action, $subject_id, $detail, $actor_id ]; } }
$ph_q3 = fn( $i, $d ) => (object) [ 'option_name' => "cic_analytics_q_$i", 'option_value' => serialize( [ 'event' => 'job_saved', 'distinct_id' => $d ] ) ];
$ph_r3 = function ( $rows, $res = null ) use ( $ph_reset ) { $ph_reset( $rows, $res ); $GLOBALS['__log'] = []; $GLOBALS['__cleared'] = []; $GLOBALS['__next']['cic_analytics_erase'] = false; };

$GLOBALS['__um'][31] = [ 'cic_analytics_id' => 'aid-31', 'cic_other' => 'x' ];
$GLOBALS['__opt']['cic_analytics_q_a'] = unserialize( $ph_q3( 'a', 'aid-31' )->option_value );
$GLOBALS['__opt']['cic_analytics_q_b'] = unserialize( $ph_q3( 'b', 'aid-31x' )->option_value );
$ph_r3( [ $ph_q3( 'a', 'aid-31' ), $ph_q3( 'b', 'aid-31x' ) ] );
$ph_ok = $ph_call( 'cic_analytics_forget', 31 );
$ph_q  = $GLOBALS['wpdb']->asked[0] ?? [ '', [] ];
$ph_d  = $GLOBALS['__opt']['cic_analytics_del_aid-31'] ?? null;
check( 'analytics forget: finds the queued events that may be the account\'s by their value', 1 === count( $GLOBALS['wpdb']->asked ) && str_contains( $ph_q[0], 'option_value LIKE %s' ) && [ 'cic\_analytics\_q\_%', '%aid-31%' ] === $ph_q[1] );
check( 'analytics forget: deletes the queued event whose distinct_id is the Analytics ID, and keeps one that only holds it', ! isset( $GLOBALS['__opt']['cic_analytics_q_a'] ) && isset( $GLOBALS['__opt']['cic_analytics_q_b'] ) );
check( 'analytics forget: deletes the Analytics ID and queues one deletion, tries 0, due now, first pass', true === $ph_ok && ! isset( $GLOBALS['__um'][31]['cic_analytics_id'] ) && 'x' === $GLOBALS['__um'][31]['cic_other'] && is_array( $ph_d ) && [ 'aid-31', 31, 0, 1 ] === [ $ph_d['id'], $ph_d['uid'], $ph_d['tries'], $ph_d['pass'] ] && abs( $ph_d['at'] - time() ) <= 1 && abs( $ph_d['next'] - time() ) <= 1 );
check( 'analytics forget: logs posthog_queued for the account, as whoever is signed in, with no detail', [ [ 'posthog_queued', 31, '', null ] ] === $GLOBALS['__log'] );
check( 'analytics forget: schedules the erase a minute on (after any flush under way), makes no request, and lets the flush lock go', 1 === count( $GLOBALS['__single'] ) && 'cic_analytics_erase' === $GLOBALS['__single'][0][1] && abs( $GLOBALS['__single'][0][0] - ( time() + 60 ) ) <= 1 && [] === $GLOBALS['__posts'] && 0 === $GLOBALS['wpdb']->held );
$ph_r3( [] );
check( 'analytics forget: an account with no Analytics ID queues, logs and schedules nothing', false === $ph_call( 'cic_analytics_forget', 31 ) && [] === $GLOBALS['wpdb']->asked && [] === $GLOBALS['__log'] && [] === $GLOBALS['__single'] );
$GLOBALS['__um'][32] = [ 'cic_analytics_id' => 'aid-32' ];
$ph_r3( [] );
$GLOBALS['wpdb']->busy = true;
$GLOBALS['__next']['cic_analytics_erase'] = true;
check( 'analytics forget: when the flush lock stays held it goes on without it, and lets go of no lock it didn\'t take', true === $ph_call( 'cic_analytics_forget', 32 ) && isset( $GLOBALS['__opt']['cic_analytics_del_aid-32'] ) && 0 === $GLOBALS['wpdb']->held && [] === $GLOBALS['__single'] );
$GLOBALS['wpdb']->busy = false;
$GLOBALS['__um'][34] = [ 'cic_analytics_id' => 'aid-34' ];
$ph_r3( [] );
$GLOBALS['__next']['cic_analytics_erase'] = time() + HOUR_IN_SECONDS; // a run waiting an hour (the keys missing) or a day (a second pass)
check( 'analytics forget: a run scheduled more than a minute on is moved to a minute on, so only one is ever scheduled', true === $ph_call( 'cic_analytics_forget', 34 ) && [ 'cic_analytics_erase' ] === $GLOBALS['__cleared'] && 1 === count( $GLOBALS['__single'] ) && abs( $GLOBALS['__single'][0][0] - ( time() + 60 ) ) <= 1 );
$GLOBALS['__um'][34] = [ 'cic_analytics_id' => 'aid-34b' ];
$ph_r3( [] );
$GLOBALS['__next']['cic_analytics_erase'] = time() + 30;
check( 'analytics forget: ... and one due within the minute is kept as it is', true === $ph_call( 'cic_analytics_forget', 34 ) && [] === $GLOBALS['__cleared'] && [] === $GLOBALS['__single'] );
$GLOBALS['__um'][33] = [ 'cic_analytics_id' => 'aid-33' ];
$ph_r3( [] );
$GLOBALS['__add_fail'] = true; // the database refuses the pending deletion
check( 'analytics forget: when the pending deletion can\'t be stored, it keeps the Analytics ID for a later try, logs and schedules nothing, and says false', false === $ph_call( 'cic_analytics_forget', 33 ) && 'aid-33' === ( $GLOBALS['__um'][33]['cic_analytics_id'] ?? null ) && ! isset( $GLOBALS['__opt']['cic_analytics_del_aid-33'] ) && [] === $GLOBALS['__log'] && [] === $GLOBALS['__single'] && 0 === $GLOBALS['wpdb']->held );
unset( $GLOBALS['__add_fail'] );
$GLOBALS['__opt']['cic_analytics_del_aid-33'] = [ 'id' => 'aid-33', 'uid' => 33, 'tries' => 2, 'at' => 1 ];
$ph_r3( [] );
check( 'analytics forget: a deletion already queued for the same Analytics ID counts: the ID goes, the queued one is kept as it was', true === $ph_call( 'cic_analytics_forget', 33 ) && ! isset( $GLOBALS['__um'][33]['cic_analytics_id'] ) && 2 === $GLOBALS['__opt']['cic_analytics_del_aid-33']['tries'] && [ [ 'posthog_queued', 33, '', null ] ] === $GLOBALS['__log'] );
check( 'analytics forget: the pending deletion is stored before the Analytics ID is deleted', before( fn_body( "$core/analytics.php", 'cic_analytics_forget' ), "add_option(", "delete_user_meta( \$uid, 'cic_analytics_id' )" ) );
foreach ( [ 'cic_analytics_q_b', 'cic_analytics_del_aid-31', 'cic_analytics_del_aid-32', 'cic_analytics_del_aid-33', 'cic_analytics_del_aid-34', 'cic_analytics_del_aid-34b' ] as $k ) unset( $GLOBALS['__opt'][ $k ] );
unset( $GLOBALS['__um'][31], $GLOBALS['__um'][32], $GLOBALS['__um'][33], $GLOBALS['__um'][34] );

// the cron: a pending deletion as its row, kept in __opt too so the cron's delete_option and update_option reach it
// (with no 'next' or 'pass' unless $more gives them: the shape queued before they were kept, due now on its first pass)
$ph_del3 = function ( $id, $tries = 0, $raw = null, $more = [] ) {
	$v = array_merge( [ 'id' => $id, 'uid' => (int) substr( $id, 4 ), 'tries' => $tries, 'at' => time() - 60 ], $more );
	$GLOBALS['__opt'][ "cic_analytics_del_$id" ] = $raw ?? $v;
	return (object) [ 'option_name' => "cic_analytics_del_$id", 'option_value' => $raw ?? serialize( $v ) ];
};
$ph_pend = fn() => array_filter( $GLOBALS['__opt'], fn( $k ) => str_starts_with( $k, 'cic_analytics_del_' ), ARRAY_FILTER_USE_KEY );
$ph_wipe = function () use ( $ph_pend ) { foreach ( array_keys( $ph_pend() ) as $k ) unset( $GLOBALS['__opt'][ $k ] ); };
$ph_r3( [ $ph_del3( 'aid-41' ) ] );
$GLOBALS['wpdb']->busy = true;
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: another run holding the lock means this one reads and sends nothing, and tries again in a minute', [] === $GLOBALS['wpdb']->asked && [] === $GLOBALS['__posts'] && 1 === count( $GLOBALS['__single'] ) && 'cic_analytics_erase' === $GLOBALS['__single'][0][1] && time() + 59 <= $GLOBALS['__single'][0][0] && time() + 60 >= $GLOBALS['__single'][0][0] );
$GLOBALS['wpdb']->busy = false;
$GLOBALS['__opt']['cic_analytics'] = [ 'key' => 'phc_e2etest', 'project' => 0 ];
$ph_r3( [ $ph_del3( 'aid-41' ) ] );
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: without the personal API key and Project ID it sends and logs nothing, keeps the deletion, and tries again in an hour', [] === $GLOBALS['__posts'] && [] === $GLOBALS['__log'] && isset( $GLOBALS['__opt']['cic_analytics_del_aid-41'] ) && 1 === count( $GLOBALS['__single'] ) && time() + HOUR_IN_SECONDS - 1 <= $GLOBALS['__single'][0][0] && time() + HOUR_IN_SECONDS >= $GLOBALS['__single'][0][0] && 0 === $GLOBALS['wpdb']->held );
$ph_wipe();
$ph_r3( [] );
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: ... and with nothing waiting it schedules nothing', [] === $GLOBALS['__posts'] && [] === $GLOBALS['__single'] );

if ( ! defined( 'CI_POSTHOG_PERSONAL_KEY' ) ) define( 'CI_POSTHOG_PERSONAL_KEY', 'phx_checks_secret' ); // defined from here on: the check above that needs it missing has run
$GLOBALS['__opt']['cic_analytics'] = [ 'key' => '', 'project' => 42 ];
$ph_r3( [ $ph_del3( 'aid-41' ) ], [ 'code' => 202, 'body' => '' ] );
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: with analytics off (no project API key) it sends and logs nothing even with the personal key and Project ID, keeps the deletion, and tries again in an hour', [] === $GLOBALS['__posts'] && [] === $GLOBALS['__log'] && isset( $GLOBALS['__opt']['cic_analytics_del_aid-41'] ) && 1 === count( $GLOBALS['__single'] ) && time() + HOUR_IN_SECONDS - 1 <= $GLOBALS['__single'][0][0] && time() + HOUR_IN_SECONDS >= $GLOBALS['__single'][0][0] && 0 === $GLOBALS['wpdb']->held );
$ph_wipe();
$GLOBALS['__opt']['cic_analytics'] = [ 'key' => 'phc_e2etest', 'project' => 42 ];
$ph_r3( [ $ph_del3( 'aid-41' ), $ph_del3( 'aid-42' ) ], [ 'code' => 202, 'body' => '' ] );
$ph_call( 'cic_analytics_erase' );
$ph_q = $GLOBALS['wpdb']->asked[0] ?? [ '', [] ];
$ph_a = $GLOBALS['__posts'][0][1] ?? [];
check( 'analytics erase: reads at most 200 pending deletions, oldest first', 1 === count( $GLOBALS['wpdb']->asked ) && str_contains( $ph_q[0], 'ORDER BY option_id LIMIT %d' ) && [ 'cic\_analytics\_del\_%', 200 ] === $ph_q[1] );
check( 'analytics erase: one request per account to the bulk delete, with the personal API key as a Bearer token', 2 === count( $GLOBALS['__posts'] ) && 'https://us.posthog.com/api/projects/42/persons/bulk_delete/' === $GLOBALS['__posts'][0][0] && [ 'Authorization' => 'Bearer phx_checks_secret', 'Content-Type' => 'application/json' ] === ( $ph_a['headers'] ?? null ) && 10 === ( $ph_a['timeout'] ?? null ) && true === ( $ph_a['blocking'] ?? null ) && [ 'distinct_ids' => [ 'aid-41' ], 'delete_events' => true, 'delete_recordings' => true ] === json_decode( (string) ( $ph_a['body'] ?? '' ), true ) && [ 'aid-42' ] === json_decode( (string) ( $GLOBALS['__posts'][1][1]['body'] ?? '' ), true )['distinct_ids'] );
$ph_p = $ph_pend();
check( 'analytics erase: a 202 on the first pass logs posthog_deleted as the System and keeps the deletion for a second pass a day on, tries 0', 2 === count( $ph_p ) && 2 === ( $ph_p['cic_analytics_del_aid-41']['pass'] ?? null ) && 0 === ( $ph_p['cic_analytics_del_aid-41']['tries'] ?? null ) && abs( ( $ph_p['cic_analytics_del_aid-41']['next'] ?? 0 ) - ( time() + DAY_IN_SECONDS ) ) <= 1 && 'aid-42' === ( $ph_p['cic_analytics_del_aid-42']['id'] ?? null ) && 42 === ( $ph_p['cic_analytics_del_aid-42']['uid'] ?? null ) && [ [ 'posthog_deleted', 41, '', 0 ], [ 'posthog_deleted', 42, '', 0 ] ] === $GLOBALS['__log'] && 0 === $GLOBALS['wpdb']->held );
check( 'analytics erase: ... and the next run is when the second pass is due', 1 === count( $GLOBALS['__single'] ) && abs( $GLOBALS['__single'][0][0] - ( time() + DAY_IN_SECONDS ) ) <= 1 );
$GLOBALS['wpdb']->rows = array_map( fn( $k ) => (object) [ 'option_name' => $k, 'option_value' => serialize( $GLOBALS['__opt'][ $k ] ) ], array_keys( $ph_pend() ) );
$GLOBALS['__posts'] = []; $GLOBALS['__single'] = []; $GLOBALS['__log'] = [];
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: the second pass waits: a run before it is due sends nothing and schedules the next run for when it is', [] === $GLOBALS['__posts'] && 2 === count( $ph_pend() ) && [] === $GLOBALS['__log'] && 1 === count( $GLOBALS['__single'] ) && abs( $GLOBALS['__single'][0][0] - ( time() + DAY_IN_SECONDS ) ) <= 1 );
foreach ( array_keys( $ph_pend() ) as $k ) $GLOBALS['__opt'][ $k ]['next'] = time() - 1;
$GLOBALS['wpdb']->rows = array_map( fn( $k ) => (object) [ 'option_name' => $k, 'option_value' => serialize( $GLOBALS['__opt'][ $k ] ) ], array_keys( $ph_pend() ) );
$GLOBALS['__posts'] = []; $GLOBALS['__single'] = []; $GLOBALS['__log'] = [];
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: a 202 on the second pass sends the same request again, deletes the pending deletion, logs nothing and schedules nothing', 2 === count( $GLOBALS['__posts'] ) && [ 'aid-41' ] === json_decode( (string) ( $GLOBALS['__posts'][0][1]['body'] ?? '' ), true )['distinct_ids'] && [] === $ph_pend() && [] === $GLOBALS['__log'] && [] === $GLOBALS['__single'] && 0 === $GLOBALS['wpdb']->held );

$ph_r3( [ $ph_del3( 'aid-41' ), $ph_del3( 'aid-42', 2 ) ], [ 'code' => 403, 'body' => '' ] );
$ph_call( 'cic_analytics_erase' );
$ph_p = $ph_pend();
check( 'analytics erase: a failed send keeps each deletion with one more try, due again after its wait, and logs posthog_failed as the System', abs( ( $ph_p['cic_analytics_del_aid-41']['next'] ?? 0 ) - ( time() + 300 ) ) <= 1 && abs( ( $ph_p['cic_analytics_del_aid-42']['next'] ?? 0 ) - ( time() + 7200 ) ) <= 1 && 1 === ( $ph_p['cic_analytics_del_aid-41']['pass'] ?? null ) && 2 === count( $GLOBALS['__posts'] ) && 1 === ( $ph_p['cic_analytics_del_aid-41']['tries'] ?? null ) && 3 === ( $ph_p['cic_analytics_del_aid-42']['tries'] ?? null ) && 'aid-41' === ( $ph_p['cic_analytics_del_aid-41']['id'] ?? null ) && [ [ 'posthog_failed', 41, '', 0 ], [ 'posthog_failed', 42, '', 0 ] ] === $GLOBALS['__log'] );
check( 'analytics erase: ... and the next run is the soonest wait among them', 1 === count( $GLOBALS['__single'] ) && time() + 299 <= $GLOBALS['__single'][0][0] && time() + 300 >= $GLOBALS['__single'][0][0] && 0 === $GLOBALS['wpdb']->held );
check( 'analytics erase: the personal API key is in no log row and no option', false === strpos( serialize( [ $GLOBALS['__log'], $GLOBALS['__opt'] ] ), 'phx_checks_secret' ) );
$ph_wipe();
$ph_r3( [ $ph_del3( 'aid-43', 0, 'junk' ) ], new WP_Error( 'http_request_failed', 'timed out' ) );
$ph_call( 'cic_analytics_erase' );
$ph_p = $ph_pend();
check( 'analytics erase: a request that errors is a failure too, and a value that isn\'t one is still sent by the ID in its name and kept', 1 === count( $GLOBALS['__posts'] ) && [ 'aid-43' ] === json_decode( (string) ( $GLOBALS['__posts'][0][1]['body'] ?? '' ), true )['distinct_ids'] && 'aid-43' === ( $ph_p['cic_analytics_del_aid-43']['id'] ?? null ) && 1 === ( $ph_p['cic_analytics_del_aid-43']['tries'] ?? null ) && 'posthog_failed' === ( $GLOBALS['__log'][0][0] ?? '' ) );
$ph_wipe();
$ph_r3( array_map( fn( $i ) => $ph_del3( "aid-$i" ), range( 100, 105 ) ) );
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: sends at most 5 a run, and a run that left due ones unsent runs again now for the rest', 5 === count( $GLOBALS['__posts'] ) && 0 === ( $ph_pend()['cic_analytics_del_aid-105']['tries'] ?? null ) && ! isset( $ph_pend()['cic_analytics_del_aid-105']['pass'] ) && 2 === ( $ph_pend()['cic_analytics_del_aid-104']['pass'] ?? null ) && 1 === count( $GLOBALS['__single'] ) && abs( $GLOBALS['__single'][0][0] - time() ) <= 1 );
$ph_wipe();
$ph_r3( array_merge( array_map( fn( $i ) => $ph_del3( "aid-$i", 4, null, [ 'next' => time() + 21600, 'pass' => 1 ] ), range( 110, 114 ) ), [ $ph_del3( 'aid-115', 0, null, [ 'next' => time(), 'pass' => 1 ] ) ] ), [ 'code' => 202, 'body' => '' ] );
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: deletions still waiting after a failure are skipped, so a later due one behind them is sent', 1 === count( $GLOBALS['__posts'] ) && [ 'aid-115' ] === json_decode( (string) ( $GLOBALS['__posts'][0][1]['body'] ?? '' ), true )['distinct_ids'] && 4 === ( $ph_pend()['cic_analytics_del_aid-110']['tries'] ?? null ) && [ [ 'posthog_deleted', 115, '', 0 ] ] === $GLOBALS['__log'] );
check( 'analytics erase: ... and the next run is the earliest waiting one\'s time', 1 === count( $GLOBALS['__single'] ) && abs( $GLOBALS['__single'][0][0] - ( time() + 21600 ) ) <= 1 );
$ph_wipe();
$ph_r3( [ $ph_del3( 'aid-116', 0, null, [ 'next' => time() + 10, 'pass' => 2 ] ) ] );
$GLOBALS['__next']['cic_analytics_erase'] = time() + DAY_IN_SECONDS;
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: the next run is never sooner than a minute on, and a later one already scheduled is moved to it', [] === $GLOBALS['__posts'] && [ 'cic_analytics_erase' ] === $GLOBALS['__cleared'] && 1 === count( $GLOBALS['__single'] ) && abs( $GLOBALS['__single'][0][0] - ( time() + 60 ) ) <= 1 );
$ph_r3( [ $ph_del3( 'aid-116', 0, null, [ 'next' => time() + 10, 'pass' => 2 ] ) ] );
$GLOBALS['__next']['cic_analytics_erase'] = time() + 30;
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: ... and one already scheduled sooner is kept, so only one is ever scheduled', [] === $GLOBALS['__cleared'] && [] === $GLOBALS['__single'] );
$ph_wipe();
$ph_r3( array_map( fn( $i ) => $ph_del3( "aid-$i", 1 ), range( 100, 104 ) ), [ 'code' => 500, 'body' => '' ] );
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: 5 due that all fail wait for the soonest failure, never run again now', 5 === count( $GLOBALS['__posts'] ) && 5 === count( $ph_pend() ) && 1 === count( $GLOBALS['__single'] ) && time() + 1799 <= $GLOBALS['__single'][0][0] && time() + 1800 >= $GLOBALS['__single'][0][0] );
$ph_wipe();
$ph_r3( array_map( fn( $i ) => $ph_del3( "aid-$i", 1 ), range( 100, 105 ) ), [ 'code' => 500, 'body' => '' ] );
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: 6 due with a failed send leave the sixth for a run a minute on, never now', 5 === count( $GLOBALS['__posts'] ) && 6 === count( $ph_pend() ) && 1 === count( $GLOBALS['__single'] ) && abs( $GLOBALS['__single'][0][0] - ( time() + 60 ) ) <= 1 );
$ph_wipe();
$ph_rows = [ $ph_del3( 'aid-51', 0, null, [ 'next' => 0, 'pass' => 2 ] ), $ph_del3( 'aid-52', 0, null, [ 'next' => 0, 'pass' => 2 ] ) ];
unset( $GLOBALS['__opt']['cic_analytics_del_aid-51'] ); // read, but its delete_option will find nothing to delete: a delete that fails
$ph_r3( $ph_rows, [ 'code' => 202, 'body' => '' ] );
$ph_call( 'cic_analytics_erase' );
check( 'analytics erase: a delete that fails after a second pass\'s 2xx logs nothing, stops the run and tries again in five minutes', 1 === count( $GLOBALS['__posts'] ) && [] === $GLOBALS['__log'] && isset( $GLOBALS['__opt']['cic_analytics_del_aid-52'] ) && 1 === count( $GLOBALS['__single'] ) && time() + 299 <= $GLOBALS['__single'][0][0] && time() + 300 >= $GLOBALS['__single'][0][0] && 0 === $GLOBALS['wpdb']->held );
$ph_wipe();
$ph_r3( [ $ph_del3( 'aid-53' ), $ph_del3( 'aid-54' ) ], [ 'code' => 202, 'body' => '' ] );
$GLOBALS['__upd_fail'] = true; // the database refuses the second pass
$ph_call( 'cic_analytics_erase' );
unset( $GLOBALS['__upd_fail'] );
check( 'analytics erase: a second pass that can\'t be stored after a first pass\'s 2xx logs nothing, stops the run and tries again in five minutes', 1 === count( $GLOBALS['__posts'] ) && [] === $GLOBALS['__log'] && ! isset( $ph_pend()['cic_analytics_del_aid-53']['pass'] ) && 1 === count( $GLOBALS['__single'] ) && time() + 299 <= $GLOBALS['__single'][0][0] && time() + 300 >= $GLOBALS['__single'][0][0] && 0 === $GLOBALS['wpdb']->held );
$ph_wipe();
unset( $ph_rows );
unset( $GLOBALS['__opt']['cic_analytics'], $GLOBALS['__next']['cic_analytics_erase'], $GLOBALS['__log'], $GLOBALS['__cleared'], $ph_has, $ph_call, $ph_q3, $ph_r3, $ph_ok, $ph_d, $ph_del3, $ph_pend, $ph_wipe, $ph_a, $ph_p );
$GLOBALS['wpdb'] = $ph_db;
unset( $GLOBALS['__next']['cic_analytics_flush'], $GLOBALS['__post_res'], $GLOBALS['__posts'], $GLOBALS['__single'], $GLOBALS['__cache_del'], $ph_db, $ph_row, $ph_reset, $ph_del, $ph_q, $ph_seven );

/* Portfolio reviews: the calendar invite and where a session is held */
foreach ( [ 'cic_ics_param', 'cic_ics_fold' ] as $fn ) lift( "$core/advising.php", $fn );
lift( "$core/reviews/notify.php", 'cic_rev_where' );
lift( "$core/reviews/notify.php", 'cic_rev_ics' );
$rev_ev = [ 'title' => 'Portfolio Review Night', 'loc' => 'Art + Design 120', 'zoom' => '', 'settings' => [ 'len' => 20 ] ];
$rev_s  = [ 'id' => 7, 'slot_ts' => 1800000000, 'note' => 'a;b,c', 'student_name' => 'Ada Student', 'student_email' => 'ada@illinois.edu' ];
$rev_r  = [ 'name' => "Jo\r\nATTENDEE:evil", 'email' => 'jo@example.com', 'mode' => 'room', 'room' => 0, 'tbl' => 'Table 4' ];
$ics    = cic_rev_ics( $rev_ev, $rev_s, $rev_r, 'REQUEST' );
check( 'rev ics: one ATTENDEE line per person', substr_count( $ics, "\nATTENDEE" ) === 2 );
check( 'rev ics: METHOD:REQUEST and the booking UID', strpos( $ics, 'METHOD:REQUEST' ) !== false && strpos( $ics, 'UID:rev-7@localhost' ) !== false );
check( 'rev ics: a line break in a name starts no property', strpos( $ics, "\nATTENDEE:evil" ) === false && preg_match( '/^ATTENDEE:evil/m', $ics ) === 0 );
check( 'rev ics: text is escaped', strpos( $ics, 'a\\;b\\,c' ) !== false );
$cancel = cic_rev_ics( $rev_ev, $rev_s, $rev_r, 'CANCEL' );
check( 'rev ics: a first booking is SEQUENCE:0', strpos( $ics, 'SEQUENCE:0' ) !== false );
$rev_s2 = [ 'seq' => 2 ] + $rev_s;
check( 'rev ics: SEQUENCE is the session\'s seq, for an update and for the cancellation after it', strpos( cic_rev_ics( $rev_ev, $rev_s2, $rev_r, 'REQUEST' ), 'SEQUENCE:2' ) !== false && strpos( cic_rev_ics( $rev_ev, [ 'seq' => 3 ] + $rev_s, $rev_r, 'CANCEL' ), 'SEQUENCE:3' ) !== false );
check( 'rev ics: METHOD:CANCEL for a cancellation, same UID, cancelled', strpos( $cancel, 'METHOD:CANCEL' ) !== false && strpos( $cancel, 'UID:rev-7@localhost' ) !== false && strpos( $cancel, 'STATUS:CANCELLED' ) !== false );
check( 'rev ics: ends after the Slot length', strpos( $ics, 'DTEND:' . gmdate( 'Ymd\THis\Z', 1800000000 + 1200 ) ) !== false );
check( 'rev where: room mode is the place, then the table', cic_rev_where( $rev_ev, $rev_r ) === 'Art + Design 120 · Table 4' );
check( 'rev where: no table, just the place', cic_rev_where( $rev_ev, [ 'mode' => 'room', 'tbl' => '' ] + $rev_r ) === 'Art + Design 120' );
$rev_z = [ 'mode' => 'zoom', 'room' => 2, 'name' => 'Rae Viewer' ];
check( 'rev where: Zoom mode is the Event Zoom Link and the Reviewer Room', cic_rev_where( [ 'zoom' => 'https://illinois.zoom.us/j/9' ] + $rev_ev, $rev_z ) === 'https://illinois.zoom.us/j/9 · Reviewer Room 2 (Rae Viewer)' );
check( 'rev where: before staff add the link', strpos( cic_rev_where( $rev_ev, $rev_z ), 'Zoom link coming from staff' ) === 0 );
check( 'rev emails: seventeen, all in one group', preg_match_all( "/^cic_email_def\(\s*'rev_/m", (string) file_get_contents( "$core/reviews/notify.php" ) ) === 17 );

/* Session Survey questions */
foreach ( [ 'cic_rev_survey_defaults', 'cic_rev_survey_clean' ] as $fn ) lift( "$core/reviews/survey.php", $fn );
$old = cic_rev_survey_defaults();
check( 'survey: seven starting questions, notes is built in', count( $old ) === 7 && $old[5]['builtin'] === 'notes' && array_column( $old, 'builtin' ) === [ 'attend_student', '', '', 'attend_reviewer', '', 'notes', '' ] );
[ $c, $e ] = cic_rev_survey_clean( array_values( array_filter( $old, fn( $q ) => $q['builtin'] !== 'notes' ) ), $old );
check( 'survey: builtin notes cannot be deleted', in_array( 'notes', array_column( $c, 'builtin' ), true ) && $e );
check( 'survey: a deleted builtin goes back where it was', $c[5]['id'] === 'notes' );
$x = $old; $x[0]['type'] = 'short'; $x[0]['who'] = 'reviewer'; $x[0]['label'] = 'Did they come?';
[ $c ] = cic_rev_survey_clean( $x, $old );
check( 'survey: builtin keeps its type, takes new wording', $c[0]['type'] === 'yesno' && $c[0]['who'] === 'student' && $c[0]['label'] === 'Did they come?' );
$x = array_reverse( $old );
[ $c ] = cic_rev_survey_clean( $x, $old );
check( 'survey: reorder kept', array_column( $c, 'id' ) === array_column( $x, 'id' ) );
[ , $e ] = cic_rev_survey_clean( array_merge( $old, [ [ 'id' => '', 'who' => 'student', 'type' => 'choice', 'label' => 'Pick', 'options' => [ 'one' ], 'required' => false, 'builtin' => '' ] ] ), $old );
check( 'survey: choice needs 2 options', (bool) $e );
[ $c, $e ] = cic_rev_survey_clean( array_merge( $old, [ [ 'id' => '', 'who' => 'both', 'type' => 'choice', 'label' => 'Pick', 'options' => "a\n\n b \nc", 'required' => true ], [ 'id' => '', 'who' => 'both', 'type' => 'bogus', 'label' => 'x' ], [ 'id' => 'useful', 'who' => 'both', 'type' => 'short', 'label' => 'Dup' ] ] ), $old );
check( 'survey: new choice gets an id and trimmed options; unknown type dropped; duplicate id renamed', ! $e && count( $c ) === 9 && preg_match( '/^q[0-9a-f]{6}$/', $c[7]['id'] ) && $c[7]['options'] === [ 'a', 'b', 'c' ] && $c[8]['id'] !== 'useful' && count( array_unique( array_column( $c, 'id' ) ) ) === 9 );
[ , $e ] = cic_rev_survey_clean( array_merge( $old, [ [ 'id' => '', 'who' => 'both', 'type' => 'short', 'label' => '  ' ] ] ), $old );
check( 'survey: wording is required', (bool) $e );
$x = $old; $x[0]['required'] = false; $x[3]['required'] = false;
[ $c ] = cic_rev_survey_clean( $x, $old );
check( 'survey: both attendance answers stay required (No-show counts need them)', $c[0]['required'] === true && $c[3]['required'] === true );

/* Session Change (ADR 0003): one cause, one Review Event; the planner decides what is written and who is told, from facts and now. */
foreach ( [ 'cic_rev_change_plan' ] as $fn ) lift( "$core/reviews/change.php", $fn );
if ( ! defined( 'CIC_REV_PLACE_TOLD' ) && preg_match( "/^const CIC_REV_PLACE_TOLD = '([^']*)';/m", $rev_change_src, $ptm ) ) define( 'CIC_REV_PLACE_TOLD', $ptm[1] );
lift( "$core/events/booking.php", 'cic_event_rev_event_id' );
foreach ( [ 'cic_event_rev_live_for', 'cic_event_rev_live' ] as $fn ) { // B7: the lifecycle's gates ask it (true for any row not an Event's)
	try { lift( "$core/events/booking.php", $fn ); } catch ( Throwable $e ) { check( "$fn exists", false ); }
}
try { lift( "$core/reviews/events.php", 'cic_rev_next_id' ); } catch ( Throwable $e ) { check( 'cic_rev_next_id exists', false ); }
foreach ( [ 'cic_rev_takes_changes', 'cic_rev_is_bookable', 'cic_rev_is_listed', 'cic_rev_is_cancelled', 'cic_rev_timing', 'cic_rev_session_end', 'cic_rev_same_day' ] as $fn ) lift( "$core/reviews/lifecycle.php", $fn );
lift( "$core/reviews/sessions.php", 'cic_rev_slot_label' );
lift( "$core/reviews/reviewers.php", 'cic_rev_offered' );
$T  = $t0;
$sc = [
	'event'     => [ 'id' => 'e1', 'status' => 'active', 'title' => 'Review Night', 'start_ts' => $T, 'end_ts' => $T + 7200, 'new_start' => 0, 'new_end' => 0, 'settings' => [ 'len' => 20, 'gap' => 0, 'book_days' => 14, 'close_hours' => 24, 'per_student' => 1 ] ],
	'sessions'  => [ 7 => [ 'id' => 7, 'event_id' => 'e1', 'reviewer_id' => 3, 'student_id' => 55, 'student_name' => 'Pat Student', 'slot_ts' => $T, 'status' => 'booked', 'seq' => 2 ] ],
	'reviewers' => [ 3 => [ 'id' => 3, 'event_id' => 'e1', 'name' => 'Rae Reviewer', 'status' => 'approved', 'slots' => '[]' ] ],
	'waiting'   => [],
	'mine'      => [],
	'tz'        => $tz,
];
$before = $T - 2 * 86400; // booking is open, the event is two days off
$tpl    = fn( $p ) => array_map( fn( $m ) => $m['template'] . '>' . $m['to'] . ':' . $m['id'] . ( $m['method'] ? '/' . $m['method'] : '' ), $p['mail'] );

$p = cic_rev_change_plan( 'student_cancelled', [ 'session' => 7 ], $sc, $before );
check( 'change: a student cancels: the session is cancelled by them, one higher SEQUENCE', ! $p['error'] && $p['sessions'][7]['status'] === 'cancelled' && $p['sessions'][7]['cancelled_by'] === 'student' && $p['sessions'][7]['seq'] === 3 );
check( 'change: a student cancels: the Reviewer gets a calendar cancellation, staff aren\'t alerted, the waitlist hears', $tpl( $p ) === [ 'rev_cancelled_student>reviewer:3/CANCEL' ] && $p['mail'][0]['sessions'] === [ 7 ] && '' === $p['alert'] && $p['wait']['opened'] );
$p = cic_rev_change_plan( 'student_cancelled', [ 'session' => 7 ], $sc, $T - 3600 );
check( 'change: a student can\'t cancel after booking closes', 'closed' === $p['error']['rule'] && str_contains( $p['error']['message'], 'too late' ) && ! $p['sessions'] && ! $p['mail'] );
$x = $sc; $x['sessions'][7]['status'] = 'cancelled';
check( 'change: cancelling a cancelled session says so', 'already_cancelled' === cic_rev_change_plan( 'reviewer_cancelled', [ 'session' => 7 ], $x, $before )['error']['rule'] );
check( 'change: a started session can\'t be cancelled', 'started' === cic_rev_change_plan( 'staff_cancelled', [ 'session' => 7 ], $sc, $T + 60 )['error']['rule'] );
check( 'change: no such session', 'cic_rev_none' === cic_rev_change_plan( 'staff_cancelled', [ 'session' => 9 ], $sc, $before )['error']['code'] );

$p = cic_rev_change_plan( 'reviewer_cancelled', [ 'session' => 7 ], $sc, $T - 3600 );
check( 'change: a Reviewer cancels (after booking closes too): the student is told, staff alerted once', ! $p['error'] && $p['sessions'][7]['cancelled_by'] === 'reviewer' && $tpl( $p ) === [ 'rev_cancelled_reviewer>student:55/CANCEL' ] && str_contains( $p['alert'], 'Rae Reviewer cancelled their review with Pat Student' ) );
$x = $sc; $x['reviewers'][3]['slots'] = wp_json_encode( [ $T, $T + 1200 ] );
$p = cic_rev_change_plan( 'reviewer_cancelled', [ 'session' => 7 ], $x, $before );
check( 'change: a Reviewer cancels: that time is no longer offered, and the waitlist isn\'t told a time opened', [ 3 => [ 'slots' => wp_json_encode( [ $T + 1200 ] ) ] ] === $p['reviewers'] && ! $p['wait']['opened'] );
$p = cic_rev_change_plan( 'student_cancelled', [ 'session' => 7 ], $x, $before );
check( 'change: ... while a student\'s cancel leaves the Reviewer\'s times as they are', [] === $p['reviewers'] && $p['wait']['opened'] );
$p = cic_rev_change_plan( 'staff_cancelled', [ 'session' => 7 ], $sc, $before );
check( 'change: staff cancel one session: both people are told, no staff alert', $tpl( $p ) === [ 'rev_cancelled_staff>student:55/CANCEL', 'rev_cancelled_staff>reviewer:3/CANCEL' ] && '' === $p['alert'] && $p['sessions'][7]['cancelled_by'] === 'staff' );

$w = $sc;
$w['sessions'][8] = [ 'id' => 8, 'event_id' => 'e1', 'reviewer_id' => 3, 'student_id' => 56, 'student_name' => 'Sam Student', 'slot_ts' => $T + 1200, 'status' => 'booked', 'seq' => 0 ];
$p = cic_rev_change_plan( 'reviewer_withdrew', [ 'reviewer' => 3 ], $w, $T - 3600 );
check( 'change: a Reviewer withdraws: withdrawn, every upcoming session cancelled by them, each student told', ! $p['error'] && $p['reviewers'][3]['status'] === 'withdrawn' && $p['changed'] === [ 7, 8 ] && $p['sessions'][8]['seq'] === 1 && $tpl( $p ) === [ 'rev_cancelled_reviewer>student:55/CANCEL', 'rev_cancelled_reviewer>student:56/CANCEL' ] );
check( 'change: a withdrawal alerts staff once, with the count', str_contains( $p['alert'], 'Rae Reviewer withdrew from this event. 2 booked reviews were cancelled' ) );
$p = cic_rev_change_plan( 'reviewer_withdrew', [ 'reviewer' => 3 ], $w, $T + 1000 );
check( 'change: withdrawing mid-event leaves a started session alone', 'This event has already happened.' !== ( $p['error']['message'] ?? '' ) && $p['changed'] === [ 8 ] && str_contains( $p['alert'], '1 booked review was cancelled' ) );
$x = $w; $x['reviewers'][3]['status'] = 'withdrawn';
$p = cic_rev_change_plan( 'reviewer_withdrew', [ 'reviewer' => 3 ], $x, $before );
check( 'change: withdrawing twice does nothing', ! $p['error'] && ! $p['changed'] && ! $p['reviewers'] && ! $p['mail'] && '' === $p['alert'] );
check( 'change: a past event can\'t be withdrawn from', 'This event has already happened.' === cic_rev_change_plan( 'reviewer_withdrew', [ 'reviewer' => 3 ], $w, $T + 9000 )['error']['message'] );
$x = $w; $x['reviewers'][3]['status'] = 'declined';
check( 'change: a declined sign-up can\'t withdraw', 'This sign-up isn’t active.' === cic_rev_change_plan( 'reviewer_withdrew', [ 'reviewer' => 3 ], $x, $before )['error']['message'] );
$p = cic_rev_change_plan( 'reviewer_erased', [ 'reviewer' => 3 ], $w, $before );
check( 'change: erasing a Reviewer is a withdrawal', ! $p['error'] && $p['reviewers'][3]['status'] === 'withdrawn' && $p['changed'] === [ 7, 8 ] && str_contains( $p['alert'], 'withdrew from this event. 2 booked reviews' ) );
$p = cic_rev_change_plan( 'reviewer_erased', [ 'reviewer' => 3 ], $x, $before );
check( 'change: erasing a declined Reviewer doesn\'t alert staff (a student still booked is told)', ! $p['error'] && '' === $p['alert'] && count( $p['mail'] ) === 2 );
$p = cic_rev_change_plan( 'reviewer_erased', [ 'reviewer' => 3 ], $w, $T + 9000 );
check( 'change: erasing a Reviewer of a past event changes no session and tells no one', ! $p['error'] && ! $p['changed'] && '' === $p['alert'] );

$p = cic_rev_change_plan( 'student_erased', [ 'event' => 'e1', 'student' => 55 ], $w, $T - 3600 );
check( 'change: erasing a student cancels their upcoming sessions (after booking closes too) and tells the Reviewer', ! $p['error'] && $p['changed'] === [ 7 ] && $p['sessions'][7]['cancelled_by'] === 'student' && $tpl( $p ) === [ 'rev_cancelled_student>reviewer:3/CANCEL' ] && '' === $p['alert'] && $p['wait']['opened'] );

$e = $w;
$e['reviewers'][4] = [ 'id' => 4, 'event_id' => 'e1', 'name' => 'Pen Pending', 'status' => 'pending' ];
$e['reviewers'][5] = [ 'id' => 5, 'event_id' => 'e1', 'name' => 'Dee Declined', 'status' => 'declined' ];
$e['sessions'][9]  = [ 'id' => 9, 'event_id' => 'e1', 'reviewer_id' => 3, 'student_id' => 55, 'student_name' => 'Pat Student', 'slot_ts' => $T - 1200, 'status' => 'booked', 'seq' => 0 ];
$e['waiting']      = [ 55, 77 ];
$p = cic_rev_change_plan( 'event_cancelled', [ 'event' => 'e1' ], $e, $T - 600 );
check( 'change: cancelling a Review Event cancels it and every session still to come, by staff', ! $p['error'] && $p['event']['status'] === 'cancelled' && $p['changed'] === [ 7, 8 ] && $p['sessions'][7]['cancelled_by'] === 'staff' && ! isset( $p['sessions'][9] ) );
check( 'change: cancelling a Review Event emails each person once: students with their sessions, approved and pending Reviewers, the waitlist', $tpl( $p ) === [ 'rev_event_cancelled>student:55/CANCEL', 'rev_event_cancelled>student:56/CANCEL', 'rev_event_cancelled>reviewer:3/CANCEL', 'rev_event_cancelled>reviewer:4', 'rev_event_cancelled>user:77' ] && $p['mail'][2]['sessions'] === [ 7, 8 ] && '' === $p['alert'] && ! $p['wait']['opened'] );
$x = $e; $x['event']['status'] = 'cancelled';
$p = cic_rev_change_plan( 'event_cancelled', [ 'event' => 'e1' ], $x, $T - 600 );
check( 'change: cancelling a cancelled Review Event does nothing', ! $p['error'] && ! $p['event'] && ! $p['mail'] );

/* Session Change: booking and moving a session */
$b = $sc;
$b['reviewers'][3]['slots'] = wp_json_encode( [ $T, $T + 1200, $T + 2400 ] );
$b['reviewers'][6] = [ 'id' => 6, 'event_id' => 'e1', 'name' => 'Max Mover', 'status' => 'approved', 'slots' => wp_json_encode( [ $T, $T + 1200 ] ) ];
$b['mine'] = [];
$share = [ 'areas' => [ 'Motion' ], 'note' => 'Case studies', 'url' => 'https://example.com/me', 'pdf' => false ];
$p = cic_rev_change_plan( 'student_booked', [ 'reviewer' => 3, 'student' => 56, 'slot' => $T + 1200, 'share' => $share ], $b, $before );
check( 'change: a student books an offered, free Slot: one new session, both people emailed now with the invite', ! $p['error'] && $p['insert']['slot_ts'] === $T + 1200 && $p['insert']['student_id'] === 56 && $p['insert']['reviewer_id'] === 3 && $p['insert']['note'] === 'Case studies' && $tpl( $p ) === [ 'rev_booked_student>student:56/REQUEST', 'rev_booked_reviewer>reviewer:3/REQUEST' ] && 'now' === $p['mail'][0]['send'] && $p['wait']['leave'] === 56 );
check( 'change: a taken Slot can\'t be booked', 'taken' === cic_rev_change_plan( 'student_booked', [ 'reviewer' => 3, 'student' => 56, 'slot' => $T, 'share' => $share ], $b, $before )['error']['rule'] );
$x = $b; $x['mine'] = [ $T + 2400 ];
$p = cic_rev_change_plan( 'student_booked', [ 'reviewer' => 3, 'student' => 56, 'slot' => $T + 1200, 'share' => $share ], $x, $before );
check( 'change: one review per student, in the student\'s words', 'limit' === $p['error']['rule'] && str_contains( $p['error']['message'], 'one review' ) && ! $p['insert'] );
$p = cic_rev_change_plan( 'student_booked', [ 'reviewer' => 3, 'student' => 56, 'slot' => $T + 1200, 'share' => [ 'note' => '' ] + $share ], $b, $before );
check( 'change: a booking without a note says which field', 'note' === $p['error']['rule'] && isset( $p['error']['fields']['note'] ) );
$p = cic_rev_change_plan( 'student_booked', [ 'reviewer' => 3, 'student' => 56, 'slot' => $T + 1200, 'share' => [ 'note' => '', 'url' => '', 'pdf' => false ] + $share, 'walkin' => true ], $b, $T - 600 );
check( 'change: staff add a walk-in after booking closes, without a note or portfolio', ! $p['error'] && $p['insert']['slot_ts'] === $T + 1200 );
$x = $b; $x['event']['status'] = 'moved';
check( 'change: a Review Event waiting on a calendar change takes no bookings', 'This event isn’t taking bookings.' === cic_rev_change_plan( 'student_booked', [ 'reviewer' => 3, 'student' => 56, 'slot' => $T + 1200, 'share' => $share ], $x, $before )['error']['message'] );

$b['mine'] = [ $T ]; // Pat's own session (7, at $T with Rae)
$p = cic_rev_change_plan( 'staff_moved', [ 'session' => 7, 'reviewer' => 3, 'slot' => $T + 2400 ], $b, $T - 600 );
check( 'change: staff move a session to another time (after booking closes too): one higher SEQUENCE, both get an updated invite', ! $p['error'] && $p['sessions'][7]['slot_ts'] === $T + 2400 && $p['sessions'][7]['seq'] === 3 && ! isset( $p['sessions'][7]['reminded'] ) && $tpl( $p ) === [ 'rev_booked_student>student:55/REQUEST', 'rev_booked_reviewer>reviewer:3/REQUEST' ] && str_contains( $p['mail'][0]['changed'], 'Your review has moved' ) );
$p = cic_rev_change_plan( 'staff_moved', [ 'session' => 7, 'reviewer' => 6, 'slot' => $T + 1200 ], $b, $T - 600 );
check( 'change: moved to another Reviewer: the old one gets a cancellation for the old time, and each side is told what changed', ! $p['error'] && $p['sessions'][7]['reviewer_id'] === 6 && $tpl( $p ) === [ 'rev_booked_student>student:55/REQUEST', 'rev_booked_reviewer>reviewer:6/REQUEST', 'rev_cancelled_staff>reviewer:3/CANCEL' ] && $p['mail'][2]['was'] === [ 'reviewer' => 3, 'slot' => $T ] && str_contains( $p['mail'][0]['changed'], 'Your reviewer changed: it is now Max Mover' ) && str_contains( $p['mail'][1]['changed'], 'This review was moved to you: Pat Student' ) );
check( 'S4: the Reviewer a session moves to has a version of what changed without the student\'s name, for when they may not see it yet', 'rev_booked_reviewer' === $p['mail'][1]['template'] && str_contains( $p['mail'][1]['changed'], 'Pat Student' ) && isset( $p['mail'][1]['changed_hidden'] ) && ! str_contains( $p['mail'][1]['changed_hidden'], 'Pat' ) && str_contains( $p['mail'][1]['changed_hidden'], 'a student at' ) );
$p = cic_rev_change_plan( 'staff_moved', [ 'session' => 7, 'reviewer' => 3, 'slot' => $T + 86400 ], $b + [], $T - 600 );
check( 'change: a session can only move to an offered Slot', 'slot' === $p['error']['rule'] );
check( 'change: moving to the same cell is refused', 'Pick a different time.' === cic_rev_change_plan( 'staff_moved', [ 'session' => 7, 'reviewer' => 3, 'slot' => $T ], $b, $T - 600 )['error']['message'] );
$x = $b; $x['reviewers'][3]['slots'] = wp_json_encode( [ $T, $T + 86400 ] );
$p = cic_rev_change_plan( 'staff_moved', [ 'session' => 7, 'reviewer' => 3, 'slot' => $T + 86400 ], $x, $T - 600 );
check( 'change: a session moved to another day gets its reminder again', ! $p['error'] && 0 === $p['sessions'][7]['reminded'] );

/* Session Change: the Review Event moved on the calendar; the Event Zoom Link and a Reviewer's room changed */
$m = $w;
$m['event'] = [ 'id' => cic_rev_id( 'cal-1@illinois.edu', $T, $tz ), 'uid' => 'cal-1@illinois.edu', 'allday' => 0, 'zoom' => '', 'loc' => 'Room 120' ] + $m['event'];
$m['event']['status']    = 'moved';
$m['event']['new_start'] = $T + 3600;
$m['event']['new_end']   = $T + 3600 + 7200;
$m['reviewers'][3]['slots'] = wp_json_encode( [ $T, $T + 1200, $T + 2400 ] );
$m['clash'] = false;
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], $m, $before );
check( 'change: a moved Review Event takes its new time, and is active again', ! $p['error'] && $p['event']['start_ts'] === $T + 3600 && $p['event']['new_start'] === 0 && $p['event']['status'] === 'active' && '' === $p['rekey'] );
check( 'change: its sessions and Availability move with it, each by the same Slot of the day', $p['sessions'][7]['slot_ts'] === $T + 3600 && $p['sessions'][8]['slot_ts'] === $T + 4800 && $p['sessions'][7]['seq'] === 3 && json_decode( $p['reviewers'][3]['slots'], true ) === [ $T + 3600, $T + 4800, $T + 6000 ] );
check( 'change: everyone booked gets one updated invite, saying what moved', $tpl( $p ) === [ 'rev_booked_student>student:55/REQUEST', 'rev_booked_reviewer>reviewer:3/REQUEST', 'rev_booked_student>student:56/REQUEST', 'rev_booked_reviewer>reviewer:3/REQUEST' ] && str_contains( $p['mail'][0]['changed'], 'moved with the event' ) && '' === $p['alert'] );
$x = $m; $x['event']['new_start'] = $T; $x['event']['new_end'] = $T + 9000;
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], $x, $before );
check( 'change: only the end moved: no session changes, no one is told', ! $p['error'] && $p['event']['end_ts'] === $T + 9000 && ! $p['sessions'] && ! $p['mail'] );
$x = $m; $x['event']['new_start'] = $T + 86400; $x['event']['new_end'] = $T + 86400 + 7200;
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], $x, $before );
check( 'change: a move to another day gives the Review Event its new date\'s ID (ADR 0001) and the reminders again', ! $p['error'] && $p['rekey'] === cic_rev_id( 'cal-1@illinois.edu', $T + 86400, $tz ) && 0 === $p['sessions'][7]['reminded'] );
check( 'change: ... and each Reviewer\'s schedule for the day again', 0 === ( $p['reviewers'][3]['scheduled'] ?? null ) );
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], $m, $before );
check( 'change: a move within the day leaves the Reviewer\'s schedule as sent', ! array_key_exists( 'scheduled', $p['reviewers'][3] ) );
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], $x, $before );
check( 'change: it can\'t move onto another Review Event\'s date', str_contains( (string) cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], [ 'clash' => true ] + $x, $before )['error']['message'], 'Another Review Event is already on that date' ) );
$x = $m; $x['event']['status'] = 'active';
check( 'change: a Review Event the calendar didn\'t move can\'t be shifted', 'This Review Event isn’t waiting to be shifted.' === cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], $x, $before )['error']['message'] );
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], $m, $T + 4000 ); // Pat's session moves to before now, Sam's after
check( 'change: a session that already happened moves too, but no one is told about it', $p['sessions'][7]['slot_ts'] === $T + 3600 && ! isset( $p['sessions'][7]['seq'] ) && 2 === count( $p['mail'] ) );

/* Events phase 3, task 2 (B2): an Event's Review Event keeps its ID when it moves; the Expo's takes its new date's. */
if ( function_exists( 'cic_rev_next_id' ) ) {
	$ev7 = [ 'id' => 'k-event-7', 'uid' => 'event-7' ];
	check( 'next id: an Event\'s row keeps its own ID, whatever the start', 'k-event-7' === cic_rev_next_id( $ev7, $T, $tz ) && 'k-event-7' === cic_rev_next_id( $ev7, $T + 86400 * 30, $tz ) );
	$ex3 = [ 'id' => cic_rev_id( 'expo-3', $T, $tz ), 'uid' => 'expo-3' ];
	check( 'next id: the Expo\'s row takes its new date\'s ID (ADR 0001)', cic_rev_id( 'expo-3', $T + 86400, $tz ) === cic_rev_next_id( $ex3, $T + 86400, $tz ) && $ex3['id'] === cic_rev_next_id( $ex3, $T + 600, $tz ) );
}
$x = $m; $x['event']['id'] = 'k-event-7'; $x['event']['uid'] = 'event-7'; $x['event']['new_start'] = $T + 86400; $x['event']['new_end'] = $T + 86400 + 7200;
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'k-event-7' ], $x, $before );
check( 'change: an Event\'s Review Event moved to another day keeps its ID and re-points nothing (B2)', ! $p['error'] && '' === $p['rekey'] && $p['event']['start_ts'] === $T + 86400 && $p['sessions'][7]['slot_ts'] === $T + 86400 && 0 === $p['sessions'][7]['reminded'] && json_decode( $p['reviewers'][3]['slots'], true ) === [ $T + 86400, $T + 87600, $T + 88800 ] );

$z = $w;
$z['event'] += [ 'zoom' => '', 'loc' => 'Room 120' ];
$z['reviewers'][3]['mode'] = 'zoom'; $z['reviewers'][3]['room'] = 2;
$z['reviewers'][6] = [ 'id' => 6, 'event_id' => 'e1', 'name' => 'Rhi Room', 'status' => 'approved', 'mode' => 'room', 'room' => 0 ];
$z['sessions'][10] = [ 'id' => 10, 'event_id' => 'e1', 'reviewer_id' => 6, 'student_id' => 57, 'student_name' => 'Ola', 'slot_ts' => $T, 'status' => 'booked', 'seq' => 0 ];
$p = cic_rev_change_plan( 'zoom_changed', [ 'event' => 'e1', 'zoom' => 'https://zoom.us/j/1' ], $z, $before );
check( 'change: a new Event Zoom Link reaches every Zoom session: each student, each Reviewer once with all their invites', ! $p['error'] && $p['event']['zoom'] === 'https://zoom.us/j/1' && $tpl( $p ) === [ 'rev_link_changed>student:55/REQUEST', 'rev_link_changed>student:56/REQUEST', 'rev_link_changed>reviewer:3/REQUEST' ] && $p['mail'][2]['sessions'] === [ 7, 8 ] && array_keys( $p['sessions'] ) === [ 7, 8 ] && $p['sessions'][8]['seq'] === 1 );
$x = $z; $x['event']['zoom'] = 'https://zoom.us/j/1';
check( 'change: the same link again tells no one', ! cic_rev_change_plan( 'zoom_changed', [ 'event' => 'e1', 'zoom' => 'https://zoom.us/j/1' ], $x, $before )['mail'] );
$p = cic_rev_change_plan( 'zoom_changed', [ 'event' => 'e1', 'zoom' => '' ], $x, $before );
check( 'change: taking the link away tells no one', $p['event']['zoom'] === '' && ! $p['mail'] && ! $p['sessions'] );

/* Phase 3 final review I2 (spec 41): an Event's place changed: every in-person Review Session still to come gets an updated invite. */
$p = cic_rev_change_plan( 'event_place_changed', [ 'event' => 'e1', 'loc' => 'Room 300' ], $z, $before );
check( 'change: a new place reaches each in-person session still to come: its student and its Reviewer, one updated invite each', ! $p['error'] && [ 'loc' => 'Room 300' ] === $p['event'] && $tpl( $p ) === [ 'rev_booked_student>student:57/REQUEST', 'rev_booked_reviewer>reviewer:6/REQUEST' ] && $p['mail'][0]['sessions'] === [ 10 ] && [ 10 ] === array_keys( $p['sessions'] ) && 1 === $p['sessions'][10]['seq'] && [ 10 ] === $p['changed'] && str_contains( $p['mail'][0]['changed'], 'Where your review happens has changed' ) && $p['mail'][0]['changed'] === $p['mail'][1]['changed'] && '' === $p['alert'] && '' === $p['rekey'] );
check( 'change: a Zoom session is not told about the place (its Where is the link)', ! isset( $p['sessions'][7] ) && ! isset( $p['sessions'][8] ) );
$p = cic_rev_change_plan( 'event_place_changed', [ 'event' => 'e1', 'loc' => '  Room 120 ' ], $z, $before );
check( 'change: the same place but for spaces is written and tells no one', [ 'loc' => '  Room 120 ' ] === $p['event'] && ! $p['mail'] && ! $p['sessions'] );
check( 'change: the very same place writes nothing', ! cic_rev_change_plan( 'event_place_changed', [ 'event' => 'e1', 'loc' => 'Room 120' ], $z, $before )['event'] );
$p = cic_rev_change_plan( 'event_place_changed', [ 'event' => 'e1', 'loc' => 'Room 300' ], $z, $T + 60 );
check( 'change: a session that already started is not told about a new place', [ 'loc' => 'Room 300' ] === $p['event'] && ! $p['mail'] && ! $p['sessions'] );
$x = $z; $x['event']['status'] = 'cancelled';
$p = cic_rev_change_plan( 'event_place_changed', [ 'event' => 'e1', 'loc' => 'Room 300' ], $x, $before );
check( 'change: a Cancelled Review Event takes the place and tells no one', [ 'loc' => 'Room 300' ] === $p['event'] && ! $p['mail'] && ! $p['sessions'] );
check( 'change: event_place_changed is a cause that touches one Review Event', 1 === preg_match( "/^\\t'event_place_changed'\\s+=> 'event',$/m", $rev_change_src ) );
// time and place in one save: event_moved carries the place, so each person is told once, of both
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1', 'loc' => 'Room 300' ], $m, $before );
check( 'change: a move that also changes the place writes the place with the move and tells each person once, of both', ! $p['error'] && 'Room 300' === $p['event']['loc'] && $p['event']['start_ts'] === $T + 3600 && 4 === count( $p['mail'] ) && str_contains( $p['mail'][0]['changed'], 'moved with the event' ) && str_contains( $p['mail'][0]['changed'], 'Where it happens has changed too' ) && $p['sessions'][7]['seq'] === 3 );
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1' ], $m, $before );
check( 'change: a move without a place (the Expo\'s) leaves the place alone and says only the time', ! isset( $p['event']['loc'] ) && ! str_contains( $p['mail'][0]['changed'], 'Where' ) );
$x = $m; $x['event']['new_start'] = $T; $x['event']['new_end'] = $T + 9000;
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1', 'loc' => 'Room 300' ], $x, $before );
check( 'change: only the end moved but the place changed: sessions keep their time and are told of the place', ! $p['error'] && 'Room 300' === $p['event']['loc'] && ! isset( $p['sessions'][7]['slot_ts'] ) && $p['sessions'][7]['seq'] === 3 && 4 === count( $p['mail'] ) && str_contains( $p['mail'][0]['changed'], 'Where your review happens has changed' ) );
$p = cic_rev_change_plan( 'event_moved', [ 'event' => 'e1', 'loc' => 'Room 120' ], $x, $before );
check( 'change: only the end moved and the same place: still nobody is told', ! $p['sessions'] && ! $p['mail'] && ! isset( $p['event']['loc'] ) );

$p = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 3, 'set' => [ 'room' => 5 ] ], $z, $before );
check( 'change: a Reviewer\'s room changes: their sessions get an updated invite saying where', ! $p['error'] && $p['reviewers'][3]['room'] === 5 && array_keys( $p['sessions'] ) === [ 7, 8 ] && 4 === count( $p['mail'] ) && str_contains( $p['mail'][0]['changed'], 'Where your review happens has changed' ) );
$p = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 3, 'set' => [ 'public' => 1 ] ], $z, $before );
check( 'change: a change that isn\'t where tells no one', ! $p['error'] && $p['reviewers'][3]['public'] === 1 && ! $p['mail'] && ! $p['sessions'] );
// Q6: a Reviewer's own move to Zoom names no room; the room is chosen under the lock (facts next_room), or kept
$p = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 6, 'set' => [ 'mode' => 'zoom' ] ], [ 'next_room' => 4 ] + $z, $before );
check( 'Q6: a Reviewer moving to Zoom gets the next free Reviewer Room, read under the lock, and their students an updated invite', ! $p['error'] && [ 'mode' => 'zoom', 'room' => 4 ] === $p['reviewers'][6] && array_keys( $p['sessions'] ) === [ 10 ] && 2 === count( $p['mail'] ) && str_contains( $p['mail'][0]['changed'], 'Where your review happens has changed' ) );
$p = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 3, 'set' => [ 'mode' => 'zoom' ] ], [ 'next_room' => 4 ] + $z, $before );
check( 'Q6: a Reviewer already on Zoom keeps their room, and no one is told', ! $p['error'] && [ 'mode' => 'zoom', 'room' => 2 ] === $p['reviewers'][3] && ! $p['mail'] && ! $p['sessions'] );
$x = $z; $x['reviewers'][6]['room'] = 2; // a room left on an in-person row: Reviewer 3 has Reviewer Room 2
$p = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 6, 'set' => [ 'mode' => 'zoom' ] ], [ 'next_room' => 4 ] + $x, $before );
check( 'Q6: a Reviewer moving to Zoom from the room never keeps a room left on their row, so it cannot collide', ! $p['error'] && 4 === $p['reviewers'][6]['room'] );
// a room staff name is checked against the rooms taken, read under the lock (facts rooms), so two saves can't share one
$zr = [ 'next_room' => 4, 'rooms' => [ [ 'id' => 3, 'room' => 2, 'name' => 'Rae Reviewer' ] ] ] + $z;
$p  = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 6, 'set' => [ 'mode' => 'zoom', 'room' => 2 ] ], $zr, $before );
check( 'room: staff naming a Reviewer Room another Reviewer has is refused, and nothing is written', 'room_taken' === ( $p['error']['rule'] ?? '' ) && 'Reviewer Room 2 is already Rae Reviewer’s. Pick another number.' === $p['error']['message'] && ! $p['reviewers'] );
$p = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 3, 'set' => [ 'mode' => 'zoom', 'room' => 2 ] ], $zr, $before );
check( 'room: a Reviewer keeping their own Reviewer Room is not refused', ! $p['error'] && 2 === $p['reviewers'][3]['room'] );
$p = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 6, 'set' => [ 'mode' => 'zoom', 'room' => 5 ] ], $zr, $before );
check( 'room: a free Reviewer Room staff name is taken as it is', ! $p['error'] && 5 === $p['reviewers'][6]['room'] );
$p = cic_rev_change_plan( 'reviewer_room_changed', [ 'reviewer' => 6, 'set' => [ 'mode' => 'room', 'room' => 2 ] ], $zr, $before );
check( 'room: a room on an in-person row is not checked', ! $p['error'] );

/* The Review Event lifecycle: what a Review Event's status allows */
$row = [ 'id' => 'e1', 'status' => 'active', 'start_ts' => $T, 'end_ts' => $T + 7200, 'new_start' => 0, 'new_end' => 0, 'settings' => [ 'book_days' => 14, 'close_hours' => 24 ] ];
check( 'status: only an active Review Event takes bookings and changes', cic_rev_takes_changes( $row ) && ! cic_rev_takes_changes( [ 'status' => 'moved' ] + $row ) && ! cic_rev_takes_changes( [ 'status' => 'cancelled' ] + $row ) );
check( 'status: bookable inside the booking window only', cic_rev_is_bookable( $row, $before ) && ! cic_rev_is_bookable( $row, $T - 15 * 86400 ) && ! cic_rev_is_bookable( $row, $T - 3600 ) && ! cic_rev_is_bookable( [ 'status' => 'moved' ] + $row, $before ) );
check( 'status: listed while active or waiting on a move', cic_rev_is_listed( $row ) && cic_rev_is_listed( [ 'status' => 'moved' ] + $row ) && ! cic_rev_is_listed( [ 'status' => 'cancelled' ] + $row ) );

/* Review Event timing: every "when" about a Review Event and its sessions, from one place, at a given now */
foreach ( [ 'cic_rev_timing', 'cic_rev_session_end', 'cic_rev_same_day' ] as $fn ) lift( "$core/reviews/lifecycle.php", $fn );
$ev = [ 'status' => 'active', 'start_ts' => $T, 'end_ts' => $T + 7200, 'settings' => [ 'len' => 20, 'book_days' => 7, 'close_hours' => 24 ] ];
$tm = cic_rev_timing( $ev, $T - 2 * 86400 );
check( 'timing: the windows, from the start', $tm['book_open'] === $T - 7 * 86400 && $tm['close'] === $T - 86400 && $tm['ends'] === $T + 7200 );
check( 'timing: two days before: bookable, sign-up open, not past, no reminders yet', $tm['bookable'] && $tm['signup_open'] && ! $tm['closed'] && ! $tm['past'] && ! $tm['remind'] && ! $tm['schedule'] );
$tm = cic_rev_timing( $ev, $T - 3600 );
check( 'timing: an hour before: closed for booking and sign-up, reminders and the schedule due', ! $tm['bookable'] && ! $tm['signup_open'] && $tm['closed'] && $tm['remind'] && $tm['schedule'] );
check( 'timing: before booking opens: not bookable, sign-up open', ! cic_rev_timing( $ev, $T - 8 * 86400 )['bookable'] && cic_rev_timing( $ev, $T - 8 * 86400 )['signup_open'] );
check( 'timing: past only once it has ended', ! cic_rev_timing( $ev, $T + 3600 )['past'] && cic_rev_timing( $ev, $T + 7201 )['past'] );
check( 'timing: a moved or cancelled event is neither bookable nor open for sign-up', ! cic_rev_timing( [ 'status' => 'moved' ] + $ev, $T - 2 * 86400 )['bookable'] && ! cic_rev_timing( [ 'status' => 'cancelled' ] + $ev, $T - 2 * 86400 )['signup_open'] );
$late = [ 'settings' => [ 'close_hours' => 2 ] + $ev['settings'] ] + $ev;
check( 'timing: a student\'s reminder goes out a day before even when booking closes later; the Reviewer\'s schedule waits for booking to close', cic_rev_timing( $late, $T - 20 * 3600 )['remind'] && ! cic_rev_timing( $late, $T - 20 * 3600 )['schedule'] );
check( 'timing: a session ends one Slot after it starts', cic_rev_session_end( $ev, $T + 1200 ) === $T + 2400 );
check( 'timing: same day in the site\'s time zone', cic_rev_same_day( $T, $T + 3600, $tz ) && ! cic_rev_same_day( $T, $T + 86400, $tz ) );

/* Reviewer identity: which sign-ups are a person, a sign-up's private link, and who is acting on a session */
foreach ( [ 'cic_rev_person_where', 'cic_rev_token_ok', 'cic_rev_actor' ] as $fn ) lift( "$core/reviews/reviewers.php", $fn );
check( 'person: by account or by email (lower case)', cic_rev_person_where( 7, ' Rae@X.edu ' ) === [ '( r.user_id = %d OR r.email = %s )', [ 7, 'rae@x.edu' ] ] );
check( 'person: an account alone never matches sign-ups without one', cic_rev_person_where( 7, '' ) === [ '( r.user_id = %d )', [ 7 ] ] );
check( 'person: an email alone', cic_rev_person_where( 0, 'rae@x.edu', 'x' ) === [ '( x.email = %s )', [ 'rae@x.edu' ] ] );
check( 'person: nobody matches nothing', cic_rev_person_where( 0, '' )[0] === '0 = 1' );
check( 'token: only the sign-up\'s own token, never an empty one', cic_rev_token_ok( [ 'token' => 'abc' ], 'abc' ) && ! cic_rev_token_ok( [ 'token' => 'abc' ], 'abd' ) && ! cic_rev_token_ok( [ 'token' => '' ], '' ) && ! cic_rev_token_ok( [ 'token' => 'abc' ], '' ) );
$sess = [ 'student_id' => 55, 'reviewer_id' => 3 ];
check( 'actor: the session\'s student, else staff, else its Reviewer', 'student' === cic_rev_actor( $sess, 55, false ) && 'staff' === cic_rev_actor( $sess, 9, true ) && 'reviewer' === cic_rev_actor( $sess, 0, false ) && 'student' === cic_rev_actor( $sess, 55, true ) );

/* Expo rules */
if ( ! defined( 'CIC_MAJORS' ) ) define( 'CIC_MAJORS', [ 'id' => 'Industrial Design', 'gd' => 'Graphic Design' ] );
foreach ( [ 'cic_expo_pick_current', 'cic_expo_reg_close_default', 'cic_expo_pkg_left', 'cic_expo_reg_next', 'cic_expo_counts_toward_limit', 'cic_expo_reg_clean', 'cic_expo_can_register', 'cic_expo_attend_kind', 'cic_expo_signup_close_default', 'cic_expo_students_over', 'cic_expo_attend_next', 'cic_expo_attend_why', 'cic_expo_attend_message', 'cic_expo_show_match' ] as $f ) lift( "$core/expo/rules.php", $f );
$ex = [
  [ 'id' => 1, 'status' => 'past',      'start_ts' => 100,  'end_ts' => 200 ],
  [ 'id' => 2, 'status' => 'published', 'start_ts' => 1000, 'end_ts' => 1100 ],
  [ 'id' => 3, 'status' => 'draft',     'start_ts' => 900,  'end_ts' => 950 ],
  [ 'id' => 4, 'status' => 'cancelled', 'start_ts' => 800,  'end_ts' => 850, 'settings' => [ 'cancelled_from' => 'published' ] ],
];
check( 'expo current: next published', cic_expo_pick_current( $ex, 500 )['id'] === 2 );
check( 'expo current: during the day', cic_expo_pick_current( $ex, 1050 )['id'] === 2 );
check( 'expo current: after, latest ended', cic_expo_pick_current( $ex, 5000 )['id'] === 2 );
check( 'expo current: none (a draft is never shown)', cic_expo_pick_current( [ $ex[2] ], 0 ) === null );
// R17: a cancelled Expo stays on the pages until its day ends; a published one still wins; afterwards only when nothing else is there
check( 'expo current: cancelled, before its day ends, beats last year’s', cic_expo_pick_current( [ $ex[0], $ex[3] ], 500 )['id'] === 4 );
check( 'expo current: cancelled, during its day', cic_expo_pick_current( [ $ex[0], $ex[3] ], 850 )['id'] === 4 );
check( 'expo current: a published Expo beats a cancelled one', cic_expo_pick_current( $ex, 500 )['id'] === 2 && cic_expo_pick_current( [ $ex[3], [ 'id' => 5, 'status' => 'published', 'start_ts' => 9000, 'end_ts' => 9100 ] ], 500 )['id'] === 5 );
check( 'expo current: cancelled, after its day, gives way to last year’s', cic_expo_pick_current( [ $ex[0], $ex[3] ], 851 )['id'] === 1 );
check( 'expo current: cancelled, after its day, when nothing else is there', cic_expo_pick_current( [ $ex[2], $ex[3] ], 5000 )['id'] === 4 );
$draft_x = [ 'id' => 6, 'status' => 'cancelled', 'start_ts' => 800, 'end_ts' => 850, 'settings' => [ 'cancelled_from' => 'draft' ] ];
check( 'expo current: a cancelled draft, before its day, loses to last year’s', cic_expo_pick_current( [ $ex[0], $draft_x ], 500 )['id'] === 1 );
check( 'expo current: a cancelled draft is never shown, nor one cancelled before cancelled_from was kept', cic_expo_pick_current( [ $draft_x ], 500 ) === null && cic_expo_pick_current( [ [ 'id' => 7, 'status' => 'cancelled', 'start_ts' => 800, 'end_ts' => 850 ] ], 500 ) === null );
// R3: who hears that an Expo is cancelled — everyone taking part but staff, not someone who is only a Reviewer
lift( "$core/expo/day.php", 'cic_expo_cancel_recipients' );
$pp = [
	'att@x'   => [ 'attendee_id' => 3, 'member' => false, 'rep' => false, 'presenter' => false, 'reviewer' => true, 'staff' => false ],
	'mem@x'   => [ 'attendee_id' => 0, 'member' => true, 'rep' => false, 'presenter' => false, 'reviewer' => false, 'staff' => false ],
	'rep@x'   => [ 'attendee_id' => 0, 'member' => false, 'rep' => true, 'presenter' => false, 'reviewer' => false, 'staff' => false ],
	'pre@x'   => [ 'attendee_id' => 0, 'member' => false, 'rep' => false, 'presenter' => true, 'reviewer' => false, 'staff' => false ],
	'rev@x'   => [ 'attendee_id' => 0, 'member' => false, 'rep' => false, 'presenter' => false, 'reviewer' => true, 'staff' => false ],
	'staff@x' => [ 'attendee_id' => 0, 'member' => false, 'rep' => false, 'presenter' => true, 'reviewer' => false, 'staff' => true ],
];
check( 'cancel: attendees, members, Representatives and presenters hear; Reviewers only and staff don’t', array_keys( cic_expo_cancel_recipients( $pp ) ) === [ 'att@x', 'mem@x', 'rep@x', 'pre@x' ] );
$tz = new DateTimeZone( 'America/Chicago' );
$s  = ( new DateTime( '2027-04-16 10:00', $tz ) )->getTimestamp();
check( 'expo reg close default', cic_expo_reg_close_default( $s, $tz ) === ( new DateTime( '2027-03-26 23:59', $tz ) )->getTimestamp() );
check( 'pkg no limit', cic_expo_pkg_left( [ 'qty' => 0 ], 9 ) === null );
check( 'pkg left', cic_expo_pkg_left( [ 'qty' => 5 ], 3 ) === 2 );
check( 'pkg over-sold reads 0', cic_expo_pkg_left( [ 'qty' => 2 ], 3 ) === 0 );
check( 'reg: staff confirm', cic_expo_reg_next( 'pending', 'confirm', true ) === 'confirmed' );
check( 'reg: partner cannot confirm', cic_expo_reg_next( 'pending', 'confirm', false ) === null );
check( 'reg: confirmed withdraw is a request', cic_expo_reg_next( 'confirmed', 'withdraw', false ) === 'withdraw_req' );
check( 'reg: pending withdraw is immediate', cic_expo_reg_next( 'pending', 'withdraw', false ) === 'withdrawn' );
check( 'reg: refuse withdraw', cic_expo_reg_next( 'withdraw_req', 'refuse_withdraw', true ) === 'confirmed' );
check( 'reg: withdrawn cannot confirm', cic_expo_reg_next( 'withdrawn', 'confirm', true ) === null );
foreach ( [ 'cic_expo_overlaps', 'cic_expo_clashes', 'cic_expo_place_decide', 'cic_expo_promote_next', 'cic_expo_wait_position', 'cic_expo_my_notes', 'cic_expo_person_email', 'cic_expo_capacity_note', 'cic_expo_pitch_next', 'cic_expo_invite_next', 'cic_expo_entry_visible', 'cic_expo_shift_ts', 'cic_expo_pitch_close_default', 'cic_expo_pitch_clean' ] as $f ) lift( "$core/expo/rules.php", $f );
check( 'overlap: touching', ! cic_expo_overlaps( 0, 10, 10, 20 ) );
check( 'overlap: inside', cic_expo_overlaps( 0, 10, 5, 6 ) );
$en = [ [ 'id' => 1, 'start_ts' => 0, 'end_ts' => 60, 'space_id' => 7, 'capacity' => 40, 'space_capacity' => 30 ], [ 'id' => 2, 'start_ts' => 30, 'end_ts' => 90, 'space_id' => 7, 'capacity' => 0, 'space_capacity' => 30 ], [ 'id' => 3, 'start_ts' => 30, 'end_ts' => 90, 'space_id' => 8, 'capacity' => 0, 'space_capacity' => 0 ] ];
$cl = cic_expo_clashes( $en, [ 1 => [ 'u:5' ], 3 => [ 'u:5' ] ] );
check( 'clash: space', in_array( [ 'type' => 'space', 'a' => 1, 'b' => 2, 'who' => '' ], $cl, true ) );
check( 'clash: person', in_array( [ 'type' => 'person', 'a' => 1, 'b' => 3, 'who' => 'u:5' ], $cl, true ) );
check( 'clash: capacity', in_array( [ 'type' => 'capacity', 'a' => 1, 'b' => 0, 'who' => '' ], $cl, true ) );
check( 'place: open', cic_expo_place_decide( 0, 99 ) === 'chosen' );
check( 'place: room', cic_expo_place_decide( 2, 1 ) === 'place' );
check( 'place: full', cic_expo_place_decide( 2, 2 ) === 'waitlist' );
check( 'place: room, but someone waiting keeps their turn', cic_expo_place_decide( 2, 1, 1 ) === 'waitlist' && cic_expo_place_decide( 2, 1, 0 ) === 'place' );
check( 'promote: first', cic_expo_promote_next( [ [ 'id' => 9, 'created' => '2027-01-02' ], [ 'id' => 4, 'created' => '2027-01-01' ] ] ) === 4 );
$wl = [ [ 'id' => 9, 'created' => '2027-01-02' ], [ 'id' => 4, 'created' => '2027-01-01' ], [ 'id' => 5, 'created' => '2027-01-01' ] ];
check( 'waitlist: positions by created, then id', cic_expo_wait_position( $wl, 4 ) === 1 && cic_expo_wait_position( $wl, 5 ) === 2 && cic_expo_wait_position( $wl, 9 ) === 3 && cic_expo_wait_position( $wl, 7 ) === 0 );
$mn = cic_expo_my_notes( [
	[ 'key' => 'e1', 'title' => 'Fair', 'start' => 0, 'end' => 100, 'mine' => 'fixed' ],
	[ 'key' => 'e2', 'title' => 'Talk', 'start' => 10, 'end' => 34, 'mine' => 'chosen' ],
	[ 'key' => 'e3', 'title' => 'Panel', 'start' => 30, 'end' => 60, 'mine' => 'presenting' ],
	[ 'key' => 'r7', 'title' => 'Review', 'start' => 35, 'end' => 55, 'mine' => 'review_session' ],
	[ 'key' => 'e4', 'title' => 'Later', 'start' => null, 'end' => null, 'mine' => 'chosen' ],
] );
check( 'my notes: overlaps and review overlaps, never with Fixed Entries or untimed ones', array_map( fn( $x ) => [ $x['type'], $x['a'], $x['b'] ], $mn ) === [ [ 'overlaps', 'e2', 'e3' ], [ 'review_overlap', 'e3', 'r7' ] ] && 'Panel overlaps your portfolio review.' === $mn[1]['text'] );
check( 'people email: lowercased and trimmed', 'pat.doe@x.com' === cic_expo_person_email( "  Pat.Doe@X.COM \n" ) && 190 === mb_strlen( cic_expo_person_email( str_repeat( 'A', 200 ) ) ) );
$pe_src = '';
foreach ( glob( "$core/expo/*.php" ) as $pe_f ) {
	$pe_src .= (string) file_get_contents( $pe_f );
}
// people rows are written in one place (cic_expo_person_add, used by staff, pitch approval and Panel invitations), with
// the email through cic_expo_person_email(); the other writes change only status, role, user_id, invited or reminded
check( 'people email: the only insert stores it lowercased', 1 === preg_match_all( "/insert\(\s*cic_expo_tables\(\)\['people'\]/", $pe_src ) && str_contains( $pe_src, "'email'    => cic_expo_person_email( \$email )" ) && ! preg_match( "/update\([^;]*\['people'\][^;]*'email'/", $pe_src ) );
check( 'capacity note: only when fewer places than are held', '' === cic_expo_capacity_note( 2, 2 ) && '' === cic_expo_capacity_note( 0, 5 ) && '3 places are held, more than its capacity of 2; nobody is bumped — new choosers join the waitlist.' === cic_expo_capacity_note( 2, 3 ) );
check( 'people email: one lowercasing on both sides of the match', 'élan@x.com' === cic_expo_person_email( 'ÉLAN@X.COM' ) && ! preg_match( '/strtolower\(\s*\(string\)\s*\$(u->user_email|rep\[)/', (string) file_get_contents( "$core/expo/myexpo.php" ) . (string) file_get_contents( "$core/expo/program.php" ) ) );
check( 'pitch: staff approve', cic_expo_pitch_next( 'submitted', 'approve', true ) === 'approved' );
check( 'pitch: owner cannot approve', cic_expo_pitch_next( 'submitted', 'approve', false ) === null );
check( 'pitch: resubmit', cic_expo_pitch_next( 'changes', 'resubmit', false ) === 'submitted' );
check( 'invite: accept', cic_expo_invite_next( 'invited', 'accept' ) === 'accepted' );
check( 'invite: accept twice', cic_expo_invite_next( 'accepted', 'accept' ) === null );
check( 'invite: decline twice', cic_expo_invite_next( 'declined', 'decline' ) === null && cic_expo_invite_next( 'declined', 'accept' ) === null );
check( 'cron: the Expo\'s daily task is cleared on deactivation and on wipe', str_contains( (string) file_get_contents( dirname( $core ) . '/careers-industry-core.php' ), "'cic_expo_daily'" ) && str_contains( (string) file_get_contents( "$core/uninstall-wipe.php" ), "'cic_expo_daily'" ) );
$v = fn( $o ) => $o + [ 'staff' => false, 'taking_part' => true, 'exhibitor_member' => false, 'presenter' => false, 'reviewer' => false ];
check( 'entry: everyone', cic_expo_entry_visible( [ 'audience' => 'everyone' ], $v( [] ) ) );
check( 'entry: not taking part', ! cic_expo_entry_visible( [ 'audience' => 'everyone' ], $v( [ 'taking_part' => false ] ) ) );
check( 'entry: exhibitors', cic_expo_entry_visible( [ 'audience' => 'exhibitors' ], $v( [ 'exhibitor_member' => true ] ) ) && ! cic_expo_entry_visible( [ 'audience' => 'exhibitors' ], $v( [] ) ) );
check( 'entry: staff only', ! cic_expo_entry_visible( [ 'audience' => 'staff' ], $v( [ 'presenter' => true ] ) ) && cic_expo_entry_visible( [ 'audience' => 'staff' ], $v( [ 'staff' => true, 'taking_part' => false ] ) ) );
$o = ( new DateTime( '2027-03-10 10:00', $tz ) )->getTimestamp(); $nw = ( new DateTime( '2027-03-17 10:00', $tz ) )->getTimestamp();
check( 'shift: across DST keeps 12:00', cic_expo_shift_ts( ( new DateTime( '2027-03-10 12:00', $tz ) )->getTimestamp(), $o, $nw, $tz ) === ( new DateTime( '2027-03-17 12:00', $tz ) )->getTimestamp() );
check( 'pitch close default', cic_expo_pitch_close_default( ( new DateTime( '2027-04-16 10:00', $tz ) )->getTimestamp(), $tz ) === ( new DateTime( '2027-03-17 23:59', $tz ) )->getTimestamp() );
[ $c, $e ] = cic_expo_pitch_clean( [ 'format' => 'panel', 'title' => '', 'descr' => 'x', 'length' => 50, 'copresenters' => [ [ 'name' => 'A', 'email' => 'a@x.com' ], [ 'name' => 'B', 'email' => 'A@x.com' ] ] ] );
check( 'pitch clean errors', isset( $e['format'], $e['title'], $e['length'] ) && count( $c['copresenters'] ) === 1 );
foreach ( [ 30, 45, '60', 90 ] as $ok ) { [ $c, $e ] = cic_expo_pitch_clean( [ 'length' => $ok ] ); check( 'pitch clean: length ' . var_export( $ok, true ) . ' accepted', (int) $ok === $c['length'] && ! isset( $e['length'] ) ); }
foreach ( [ '60abc', 45.9, 45.0, true, '', ' 60', '-60', null, 50 ] as $bad ) { [ , $e ] = cic_expo_pitch_clean( [ 'length' => $bad ] ); check( 'pitch clean: length ' . var_export( $bad, true ) . ' refused', isset( $e['length'] ) ); }
[ $c, $e ] = cic_expo_pitch_clean( [ 'format' => 'talk', 'title' => "Hel\x00lo\n  there\x07", 'descr' => "a\x01b\nc", 'length' => 30, 'copresenters' => [ [ 'name' => 'A', 'email' => str_repeat( 'a', 190 ) . '@x.com' ] ] ] );
check( 'pitch clean: control characters stripped', 'Hello there' === preg_replace( '/ +/', ' ', $c['title'] ) && "ab\nc" === $c['descr'] && ! isset( $e['title'], $e['descr'] ) );
check( 'pitch clean: a long co-presenter email is refused', isset( $e['copresenters'] ) );
foreach ( [ 'cic_expo_schedule_default_rows', 'cic_expo_runofshow_grid' ] as $f ) lift( "$core/expo/schedule.php", $f );
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) define( 'MINUTE_IN_SECONDS', 60 );
if ( ! defined( 'HOUR_IN_SECONDS' ) ) define( 'HOUR_IN_SECONDS', 3600 );
$ds = ( new DateTime( '2027-04-16 10:00', $tz ) )->getTimestamp();
$dr = cic_expo_schedule_default_rows( $ds, $ds + 6 * 3600, $tz );
check( 'schedule defaults: check-in, fair, lunch', array_column( $dr, 'title' ) === [ 'Check-in', 'Career fair', 'Lunch' ] && $dr[0]['end_ts'] === $ds + 1800 && $dr[1]['kind'] === 'fair' && $dr[2]['start_ts'] === $ds + 7200 && ! in_array( 0, array_column( $dr, 'fixed' ), true ) );
check( 'schedule defaults: no lunch outside the hours', count( cic_expo_schedule_default_rows( $ds + 3 * 3600, $ds + 6 * 3600, $tz ) ) === 2 );
$g = cic_expo_runofshow_grid( [ [ 'id' => 1, 'start_ts' => 0, 'end_ts' => 3600, 'space_id' => 5 ], [ 'id' => 2, 'start_ts' => 1800, 'end_ts' => 2700, 'space_id' => 5 ], [ 'id' => 3, 'start_ts' => 3600, 'end_ts' => 4500, 'space_id' => 5 ], [ 'id' => 4, 'start_ts' => 600, 'end_ts' => 1200, 'space_id' => 99 ] ], [ 5, 6 ] );
check( 'run of show: 15-minute rows', count( $g['rows'] ) === 5 );
check( 'run of show: overlapping entries get a second lane; an unknown Space is No Space', $g['cols'] === [ [ 5, 0 ], [ 5, 1 ], [ 6, 0 ], [ 0, 0 ] ] );
check( 'run of show: spans', $g['cells'][5][0][0] === [ 'id' => 1, 'span' => 4 ] && $g['cells'][5][1][2] === [ 'id' => 2, 'span' => 1 ] && $g['cells'][5][0][4]['id'] === 3 && $g['cells'][0][0][0] === [ 'id' => 4, 'span' => 2 ] );
check( 'counts: withdraw_req holds its place', cic_expo_counts_toward_limit( 'withdraw_req' ) && ! cic_expo_counts_toward_limit( 'declined' ) );
$pk = [ 7 => [ 'id' => 7, 'qty' => 1, 'active' => 1 ], 8 => [ 'id' => 8, 'qty' => 0, 'active' => 0 ] ];
$ok = [ 'package_id' => 7, 'looking' => ' UX interns ', 'disciplines' => [ 'gd', 'zz' ], 'website' => 'javascript:alert(1)', 'reps' => [ [ 'name' => 'Emma', 'email' => 'E@x.com' ], [ 'name' => 'Dup', 'email' => 'e@x.com' ] ] ];
[ $c, $e ] = cic_expo_reg_clean( $ok, $pk, [], null );
check( 'clean ok', $e === [] && $c['looking'] === 'UX interns' && $c['disciplines'] === [ 'gd' ] && $c['website'] === '' && count( $c['reps'] ) === 1 );
[ , $e ] = cic_expo_reg_clean( $ok, $pk, [ 7 => 1 ], null );
check( 'clean sold out', isset( $e['package_id'] ) );
[ , $e ] = cic_expo_reg_clean( $ok, $pk, [ 7 => 1 ], [ 'package_id' => 7 ] );
check( 'clean keeps own place', ! isset( $e['package_id'] ) );
[ , $e ] = cic_expo_reg_clean( [ 'package_id' => 8 ] + $ok, $pk, [], null );
check( 'clean inactive package', isset( $e['package_id'] ) );
[ , $e ] = cic_expo_reg_clean( [ 'looking' => str_repeat( 'a', 401 ), 'reps' => [] ] + $ok, $pk, [], null );
check( 'clean looking and reps', isset( $e['looking'], $e['reps'] ) );
[ , $e ] = cic_expo_reg_clean( [ 'reps' => [ [ 'name' => 'Long', 'email' => str_repeat( 'a', 190 ) . '@x.com' ] ] ] + $ok, $pk, [], null );
check( 'clean: a Representative\'s email over 190 characters is refused', isset( $e['reps'] ) );
check( 'can: signin', cic_expo_can_register( '', '', false, 0, 0, 9 ) === 'signin' );
check( 'can: alum employer', cic_expo_can_register( 'alumni', 'approved', true, 5, 0, 9 ) === '' );
check( 'can: alum not employer', cic_expo_can_register( 'alumni', 'approved', false, 5, 0, 9 ) === 'not_partner' );
check( 'can: no org', cic_expo_can_register( 'employer', 'approved', false, 0, 0, 9 ) === 'no_org' );
check( 'can: closed', cic_expo_can_register( 'community', 'approved', false, 5, 10, 9 ) === 'closed' );
check( 'can: removed member', cic_expo_can_register( 'employer', 'removed', false, 5, 0, 9 ) === 'inactive' );
check( 'can: pending alum not employer → not_partner', cic_expo_can_register( 'alumni', 'pending', false, 5, 0, 9 ) === 'not_partner' );
check( 'can: pending student → not_partner', cic_expo_can_register( 'student', 'pending', false, 0, 0, 9 ) === 'not_partner' );
check( 'can: pending community → inactive', cic_expo_can_register( 'community', 'pending', false, 5, 0, 9 ) === 'inactive' );
check( 'can: pending alum employer → inactive', cic_expo_can_register( 'alumni', 'pending', true, 5, 0, 9 ) === 'inactive' );

check( 'expo current: a past row never beats a published one', cic_expo_pick_current( [ [ 'id' => 9, 'status' => 'past', 'start_ts' => 10, 'end_ts' => 9000 ], [ 'id' => 2, 'status' => 'published', 'start_ts' => 5000, 'end_ts' => 6000 ] ], 100 )['id'] === 2 );
$s2 = ( new DateTime( '2027-04-04 10:00', $tz ) )->getTimestamp();
check( 'expo reg close default across DST', cic_expo_reg_close_default( $s2, $tz ) === ( new DateTime( '2027-03-14 23:59', $tz ) )->getTimestamp() );
check( 'attend: signin', cic_expo_attend_kind( '', '' ) === 'signin' );
check( 'attend: student ok', cic_expo_attend_kind( 'student', 'approved' ) === '' );
check( 'attend: alumni ok', cic_expo_attend_kind( 'alumni', 'approved' ) === '' );
check( 'attend: faculty pending', cic_expo_attend_kind( 'faculty', 'pending' ) === 'inactive' );
check( 'attend: employer no', cic_expo_attend_kind( 'employer', 'approved' ) === 'not_attendee' );
check( 'attend: staff no', cic_expo_attend_kind( 'admin', 'approved' ) === 'not_attendee' );
check( 'attend: pending with no role no', cic_expo_attend_kind( 'pending', 'pending' ) === 'not_attendee' );
check( 'signup close default', cic_expo_signup_close_default( ( new DateTime( '2027-04-16 10:00', $tz ) )->getTimestamp(), $tz ) === ( new DateTime( '2027-04-15 23:59', $tz ) )->getTimestamp() );
check( 'signup close default across DST', cic_expo_signup_close_default( $s2, $tz ) === ( new DateTime( '2027-04-03 23:59', $tz ) )->getTimestamp() );
check( 'attending students: shown through 30 days after the Expo', ! cic_expo_students_over( 1000000, 1000000 + 30 * DAY_IN_SECONDS ) && cic_expo_students_over( 1000000, 1000000 + 30 * DAY_IN_SECONDS + 1 ) );
check( 'attend next: new', cic_expo_attend_next( null, 'attend' ) === 'attending' );
check( 'attend next: again', cic_expo_attend_next( 'cancelled', 'attend' ) === 'attending' );
check( 'attend next: cancel', cic_expo_attend_next( 'attending', 'cancel' ) === 'cancelled' );
check( 'attend next: double', cic_expo_attend_next( 'attending', 'attend' ) === null );
check( 'attend next: cancel none', cic_expo_attend_next( null, 'cancel' ) === null );
check( 'attend why: attending is never refused', cic_expo_attend_why( '', true, false, 99, 10 ) === '' );
check( 'attend why: open and before the deadline', cic_expo_attend_why( '', false, true, 5, 10 ) === '' );
check( 'attend why: the account comes first', cic_expo_attend_why( 'not_attendee', false, false, 99, 10 ) === 'not_attendee' && cic_expo_attend_why( 'signin', false, true, 5, 10 ) === 'signin' );
check( 'attend why: over before closed', cic_expo_attend_why( '', false, false, 99, 10 ) === 'over' );
check( 'attend why: closed after the deadline', cic_expo_attend_why( '', false, true, 11, 10 ) === 'closed' );
foreach ( [ 'signin', 'inactive', 'not_attendee', 'closed', 'over', 'already', 'not_attending' ] as $code ) {
	check( "attend message: $code has its own", cic_expo_attend_message( $code ) !== cic_expo_attend_message( 'zzz' ) );
}
check( 'attend message: closed says to contact Industry Relations', cic_expo_attend_message( 'closed' ) === 'Sign-up has closed. Contact Industry Relations to be added.' );
[ $c, $e ] = cic_expo_reg_clean( [ 'website' => 'https://x.org/a' ] + $ok, $pk, [], null );
check( 'clean keeps https website', $c['website'] === 'https://x.org/a' );
[ $c, $e ] = cic_expo_reg_clean( [ 'looking' => '<b>UX</b> <script>x</script>interns' ] + $ok, $pk, [], null );
check( 'clean strips tags from looking', strpos( $c['looking'], '<' ) === false && strpos( $c['looking'], 'UX' ) === 0 );

/* "Show to" on Group blocks: who each value shows a group to (mirrored by ciShowMatch() in site.js) */
$sv = [
	'signed out'          => [ 'signed_in' => false ],
	'student'             => [ 'signed_in' => true, 'kind' => 'student', 'approved' => true ],
	'alum (not employer)' => [ 'signed_in' => true, 'kind' => 'alumni', 'approved' => true ],
	'alum employer'       => [ 'signed_in' => true, 'kind' => 'alumni', 'approved' => true, 'alum_employer' => true ],
	'employer'            => [ 'signed_in' => true, 'kind' => 'employer', 'approved' => true ],
	'employer confirmed'  => [ 'signed_in' => true, 'kind' => 'employer', 'approved' => true, 'exhibitor' => true ],
	'attending student'   => [ 'signed_in' => true, 'kind' => 'student', 'approved' => true, 'attending' => true ],
	'presenter'           => [ 'signed_in' => true, 'kind' => 'faculty', 'approved' => true, 'attending' => true, 'presenter' => true ],
];
$sm = [ // one row per value, in the columns' order above
	''           => '11111111',
	'signed-out' => '10000000',
	'students'   => '01000010',
	'alumni'     => '00110000',
	'partners'   => '00011100',
	'exhibitors' => '00000100',
	'attendees'  => '00000011',
	'presenters' => '00000001',
];
foreach ( $sm as $show => $row ) {
	$got = implode( '', array_map( fn( $v ) => cic_expo_show_match( $show, $v ) ? '1' : '0', array_values( $sv ) ) );
	check( "show to '$show': $row", $got === $row );
}
check( 'show to faculty: faculty only', cic_expo_show_match( 'faculty', [ 'signed_in' => true, 'kind' => 'faculty', 'approved' => true ] ) && ! cic_expo_show_match( 'faculty', $sv['student'] ) );
check( 'show to community: a partner', cic_expo_show_match( 'partners', [ 'signed_in' => true, 'kind' => 'community', 'approved' => true ] ) );
$pend = [ 'signed_in' => true, 'kind' => 'student', 'approved' => false, 'attending' => true ];
check( 'show to: a pending account matches only everyone', cic_expo_show_match( '', $pend ) && ! array_filter( array_keys( $sm ), fn( $s ) => '' !== $s && cic_expo_show_match( $s, $pend ) ) );
$staff = [ 'signed_in' => true, 'kind' => 'admin', 'approved' => true ];
check( 'show to: staff see every group', ! array_filter( array_merge( array_keys( $sm ), [ 'faculty' ] ), fn( $s ) => ! cic_expo_show_match( (string) $s, $staff ) ) );
check( 'show to: an unknown value shows to nobody signed in', ! cic_expo_show_match( 'reviewers', $sv['employer confirmed'] ) );

/* site.js's ciShowMatch() gives the same answers as cic_expo_show_match() for every case above: run it with node */
$js_cases = [];
foreach ( array_merge( array_keys( $sm ), [ 'faculty' ] ) as $show ) {
	foreach ( array_merge( array_values( $sv ), [ [ 'signed_in' => true, 'kind' => 'faculty', 'approved' => true ], [ 'signed_in' => true, 'kind' => 'community', 'approved' => true ], $pend, $staff ] ) as $v ) {
		$js_cases[] = [ (string) $show, $v ];
	}
}
$site_js = file_get_contents( "$ROOT/careers-industry/assets/js/site.js" );
$js_fn   = '';
if ( preg_match( '/^\s*function ciShowMatch\s*\(/m', $site_js, $m, PREG_OFFSET_CAPTURE ) ) {
	$i = strpos( $site_js, '{', $m[0][1] ); $depth = 0;
	for ( $len = strlen( $site_js ); $i < $len; $i++ ) {
		if ( $site_js[ $i ] === '{' ) $depth++;
		elseif ( $site_js[ $i ] === '}' && --$depth === 0 ) break;
	}
	$js_fn = substr( $site_js, $m[0][1], $i - $m[0][1] + 1 );
}
check( 'show to: ciShowMatch() found in site.js', '' !== $js_fn );
$js_out = null;
$proc   = '' !== $js_fn ? @proc_open( [ 'node', '-' ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'pipe', 'w' ] ], $pipes ) : false;
if ( is_resource( $proc ) ) {
	// each case's viewer goes in as a JS object, so an empty PHP array is {} there, not []
	fwrite( $pipes[0], trim( $js_fn ) . "\nconst cases = " . json_encode( array_map( fn( $c ) => [ $c[0], (object) $c[1] ], $js_cases ) ) . ";\nprocess.stdout.write(JSON.stringify(cases.map(([s, v]) => ciShowMatch(s, v))));\n" );
	fclose( $pipes[0] );
	$js_out = json_decode( (string) stream_get_contents( $pipes[1] ), true );
	fclose( $pipes[1] ); fclose( $pipes[2] );
	proc_close( $proc );
}
check( 'show to: node ran ciShowMatch() (node is needed for this check)', is_array( $js_out ) && count( $js_out ) === count( $js_cases ) );
if ( is_array( $js_out ) ) {
	foreach ( $js_cases as $k => [ $show, $v ] ) {
		check( "show to: ciShowMatch( '$show', " . json_encode( $v ) . ' ) matches PHP', ( $js_out[ $k ] ?? null ) === cic_expo_show_match( $show, $v ) );
	}
}

/* Expo admin: the date fields, and the Table Registration deadline following the date */
foreach ( [ 'cic_expo_local_ts', 'cic_expo_deadline_pick', 'cic_expo_date_passed', 'cic_expo_deadline_ok' ] as $f ) lift( "$core/expo/admin.php", $f );
check( 'expo date passed: a day that ended is refused', cic_expo_date_passed( 100, 'published', 200 ) && cic_expo_date_passed( 100, 'draft', 200 ) );
check( 'expo date passed: allowed when marked past, or still to come', ! cic_expo_date_passed( 100, 'past', 200 ) && ! cic_expo_date_passed( 300, 'published', 200 ) && ! cic_expo_date_passed( 0, 'draft', 200 ) );
check( 'expo local ts', cic_expo_local_ts( '2027-04-16', '10:00', $tz ) === $s );
check( 'expo local ts refuses a date that rolls over', cic_expo_local_ts( '2027-02-30', '10:00', $tz ) === 0 && cic_expo_local_ts( '2027-04-16', '25:00', $tz ) === 0 && cic_expo_local_ts( '', '10:00', $tz ) === 0 );
$s3 = ( new DateTime( '2027-04-23 10:00', $tz ) )->getTimestamp();
$d1 = ( new DateTime( '2027-03-26 23:59', $tz ) )->getTimestamp();
$d2 = ( new DateTime( '2027-04-02 23:59', $tz ) )->getTimestamp();
check( 'deadline: empty is the default', cic_expo_deadline_pick( '', 0, $s, $tz ) === $d1 );
check( 'deadline: the old default follows a new date', cic_expo_deadline_pick( '2027-03-26', $s, $s3, $tz ) === $d2 );
check( 'deadline: empty follows a new date', cic_expo_deadline_pick( '', $s, $s3, $tz ) === $d2 );
check( 'deadline: a chosen date stays when the date moves', cic_expo_deadline_pick( '2027-03-20', $s, $s3, $tz ) === ( new DateTime( '2027-03-20 23:59', $tz ) )->getTimestamp() );
check( 'deadline: the default stays when the date does', cic_expo_deadline_pick( '2027-03-26', $s, $s, $tz ) === $d1 );
check( 'deadline: not a date', cic_expo_deadline_pick( 'soon', $s, $s, $tz ) === 0 );
check( 'deadline: before the Expo is fine', cic_expo_deadline_ok( $d1, $s ) && cic_expo_deadline_ok( $s - 1, $s ) );
check( 'deadline: at or after the start is refused', ! cic_expo_deadline_ok( $s, $s ) && ! cic_expo_deadline_ok( $s + 86400, $s ) && ! cic_expo_deadline_ok( 0, $s ) );
$sd1 = ( new DateTime( '2027-04-15 23:59', $tz ) )->getTimestamp();
check( 'signup deadline: empty is the day before', cic_expo_deadline_pick( '', 0, $s, $tz, 'cic_expo_signup_close_default' ) === $sd1 );
check( 'signup deadline: the old default follows a new date', cic_expo_deadline_pick( '2027-04-15', $s, $s3, $tz, 'cic_expo_signup_close_default' ) === ( new DateTime( '2027-04-22 23:59', $tz ) )->getTimestamp() );
check( 'signup deadline: a chosen date stays when the date moves', cic_expo_deadline_pick( '2027-04-10', $s, $s3, $tz, 'cic_expo_signup_close_default' ) === ( new DateTime( '2027-04-10 23:59', $tz ) )->getTimestamp() );
check( 'signup deadline: the table default is not the sign-up default', cic_expo_deadline_pick( '2027-03-26', $s, $s3, $tz, 'cic_expo_signup_close_default' ) === $d1 );
check( 'signup deadline: on the Expo day is refused', ! cic_expo_deadline_ok( cic_expo_deadline_pick( '2027-04-16', $s, $s, $tz, 'cic_expo_signup_close_default' ), $s ) );
$many = []; for ( $i = 0; $i < 7; $i++ ) $many[] = [ 'name' => "R$i", 'email' => "r$i@x.com" ];
[ , $e ] = cic_expo_reg_clean( [ 'reps' => $many ] + $ok, $pk, [], null );
check( 'clean more than 6 reps', isset( $e['reps'] ) );
[ , $e ] = cic_expo_reg_clean( [ 'reps' => [ [ 'name' => 'A', 'email' => 'nope' ] ] ] + $ok, $pk, [], null );
check( 'clean invalid email', isset( $e['reps'] ) );
[ $c, $e ] = cic_expo_reg_clean( [ 'disciplines' => [ [ 'x' ], 'id' ], 'reps' => [ [ 'name' => [ 'x' ], 'email' => 'a@x.com' ], 'junk', [ 'name' => 'Ok', 'email' => 'ok@x.com' ] ] ] + $ok, $pk, [], null );
check( 'clean skips nested arrays', $c['disciplines'] === [ 'id' ] && isset( $e['reps'] ) && count( $c['reps'] ) === 1 );
[ , $e ] = cic_expo_reg_clean( [ 'package_id' => 8 ] + $ok, $pk, [], [ 'package_id' => 8 ] );
check( 'clean keeps own package though now inactive', ! isset( $e['package_id'] ) );
[ , $e ] = cic_expo_reg_clean( [ 'package_id' => 8 ] + $ok, $pk, [], [ 'package_id' => 7 ] );
check( 'clean other inactive package still an error', isset( $e['package_id'] ) );
$pk2 = $pk + [ 9 => [ 'id' => 9, 'qty' => 0, 'active' => 1 ] ];
[ , $e ] = cic_expo_reg_clean( [ 'package_id' => 9 ] + $ok, $pk2, [], [ 'package_id' => 7, 'status' => 'pending' ] );
check( 'clean: a pending registration may change its package', ! isset( $e['package_id'] ) );
foreach ( [ 'confirmed', 'withdraw_req' ] as $st ) {
	[ , $e ] = cic_expo_reg_clean( [ 'package_id' => 9 ] + $ok, $pk2, [], [ 'package_id' => 7, 'status' => $st ] );
	check( "clean: a $st registration can't change its package", ( $e['package_id'] ?? '' ) === 'To change your Sponsorship Package, contact Industry Relations.' );
}
[ , $e ] = cic_expo_reg_clean( $ok, $pk2, [], [ 'package_id' => 7, 'status' => 'confirmed' ] );
check( 'clean: a confirmed registration keeps its own package', ! isset( $e['package_id'] ) );
[ $c, $e ] = cic_expo_reg_clean( [ 'package_id' => 0 ] + $ok, $pk2, [], [ 'package_id' => 8, 'status' => 'confirmed' ] );
check( 'clean: no package sent for a confirmed one keeps its (now inactive) package', ! isset( $e['package_id'] ) && 8 === $c['package_id'] );
[ $c, $e ] = cic_expo_reg_clean( array_diff_key( $ok, [ 'package_id' => 1 ] ), $pk2, [], [ 'package_id' => 7, 'status' => 'withdraw_req' ] );
check( 'clean: a missing package on a withdraw_req one keeps its package', ! isset( $e['package_id'] ) && 7 === $c['package_id'] );
[ , $e ] = cic_expo_reg_clean( [ 'package_id' => 0 ] + $ok, $pk2, [], [ 'package_id' => 7, 'status' => 'pending' ] );
check( 'clean: no package sent for a pending one is still an error', isset( $e['package_id'] ) );
foreach ( [ 'acme.com' => 'https://acme.com', 'www.acme.co.uk/jobs?x=1' => 'https://www.acme.co.uk/jobs?x=1', 'acme.com:8080' => 'https://acme.com:8080', 'http://acme.com' => 'http://acme.com', 'javascript:alert(1)' => '', 'JavaScript://acme.com/%0aalert(1)' => '', 'data:text/html,x' => '', 'ftp://acme.com' => '', 'not a site' => '' ] as $in => $want ) {
	[ $c, ] = cic_expo_reg_clean( [ 'website' => $in ] + $ok, $pk, [], null );
	check( "clean website: $in", $c['website'] === $want );
}

/* Table Registration email placeholders. */
lift( "$core/expo/notify.php", 'cic_expo_mail_vars' );
$mv = cic_expo_mail_vars(
	[ 'note' => 'Sorry, full.', 'package' => [ 'name' => 'Gold', 'price' => 2500, 'tables' => 2 ] ],
	[ 'title' => 'Illinois Design Expo', 'start_ts' => 1795219200 ], // Nov 20, 6 pm Chicago
	'Acme Co', 'Pat', 'https://example.com/events/illinois-design-expo/'
);
check( 'expo mail: expo is title and Chicago date', $mv['expo'] === 'Illinois Design Expo · Fri, Nov 20' );
check( 'expo mail: price formatted', $mv['price'] === '$2,500' && $mv['package'] === 'Gold' );
check( 'expo mail: names and links', $mv['first'] === 'Pat' && $mv['org'] === 'Acme Co' && $mv['expo_url'] === 'https://example.com/events/illinois-design-expo/' && $mv['note'] === 'Sorry, full.' );
check( 'expo mail: a paid package mentions the invoice', $mv['invoice'] === 'We’ll send an invoice separately.' );
check( 'expo mail: a free package mentions no invoice', cic_expo_mail_vars( [ 'package' => [ 'name' => 'Friend', 'price' => 0 ] ], [ 'title' => 'X', 'start_ts' => 0 ], 'A', 'B', '' )['invoice'] === '' );
check( 'expo mail: $0 is No charge', cic_expo_mail_vars( [ 'package' => [ 'name' => 'Friend', 'price' => 0 ] ], [ 'title' => 'X', 'start_ts' => 0 ], 'A', 'B', '' )['price'] === 'No charge' );

/* The Expo's own Review Event: found by its uid. */
lift( "$core/reviews/events.php", 'cic_rev_is_expo_uid' );
check( 'expo uid: only expo-<number>, any case and spaces', cic_rev_is_expo_uid( 'expo-3' ) && cic_rev_is_expo_uid( ' EXPO-12 ' ) && ! cic_rev_is_expo_uid( 'k-expo-3' ) && ! cic_rev_is_expo_uid( 'expo-night@x' ) && ! cic_rev_is_expo_uid( 'event-3' ) );
foreach ( [ 'cic_expo_review_uid', 'cic_expo_review_expo_id', 'cic_expo_review_text', 'cic_expo_review_kept_note', 'cic_expo_review_kept_why' ] as $f ) lift( "$core/expo/review.php", $f );
check( 'expo review: uid parse is the same rule', cic_expo_review_expo_id( ' EXPO-12 ' ) === 12 && cic_expo_review_expo_id( 'expo-night@x' ) === 0 );
check( 'expo review: kept note', cic_expo_review_kept_note( 'Thu, Apr 22 · 10:20 am' ) === 'Your portfolio review at Thu, Apr 22 · 10:20 am is still booked — it’s too late to cancel it online, so please write to Industry Relations.' );
check( 'expo review: a busy event is not too late', cic_expo_review_kept_note( 'Thu, Apr 22 · 10:20 am', 'busy' ) === 'Your portfolio review at Thu, Apr 22 · 10:20 am couldn’t be cancelled online right now — please write to Industry Relations.' );
check( 'expo review: staff words for each reason', cic_expo_review_kept_why( 'busy' ) === 'it couldn’t be cancelled (the review was busy)' && cic_expo_review_kept_why( 'closed' ) === 'it was too late to cancel it online' && cic_expo_review_kept_why() === cic_expo_review_kept_why( 'closed' ) );
check( 'expo review uid', cic_expo_review_uid( 7 ) === 'expo-7' );
check( 'expo review uid round trip', cic_expo_review_expo_id( cic_expo_review_uid( 42 ) ) === 42 );
check( 'expo review: a Webtools uid is no Expo', cic_expo_review_expo_id( 'abc@x' ) === 0 && cic_expo_review_expo_id( 'expo-3@x' ) === 0 && cic_expo_review_expo_id( 'expo-' ) === 0 );
$rt = cic_expo_review_text( [ 'title' => 'Illinois Design Expo 2027', 'venue' => 'Krannert Center', 'intro' => 'Meet the designers.' ], 'https://example.com/events/illinois-design-expo/' );
check( 'expo review text', $rt === [ 'title' => 'Portfolio reviews at Illinois Design Expo 2027', 'loc' => 'Krannert Center', 'descr' => 'Meet the designers.', 'url' => 'https://example.com/events/illinois-design-expo/' ] );
check( 'expo review: its id is the uid and the Expo\'s day', cic_rev_id( cic_expo_review_uid( 3 ), $t0, $tz ) === md5( 'expo-3|' . wp_date( 'Y-m-d', $t0, $tz ) ) );

/* Expo phase 4: check-in, survey, Return Invitation and early-window rules */
$rsrc = (string) file_get_contents( "$core/expo/rules.php" );
check( 'phase 4 constants declared', preg_match( "/^const CIC_EXPO_SURVEY_GROUPS = (\\[[^;]*\\]);/m", $rsrc, $m1 ) && preg_match( "/^const CIC_EXPO_SURVEY_TYPES = (\\[[^;]*\\]);/m", $rsrc, $m2 ) );
if ( ! empty( $m1 ) && ! empty( $m2 ) ) { define( 'CIC_EXPO_SURVEY_GROUPS', eval( 'return ' . $m1[1] . ';' ) ); define( 'CIC_EXPO_SURVEY_TYPES', eval( 'return ' . $m2[1] . ';' ) ); }
foreach ( [ 'cic_expo_local_at', 'cic_expo_checkin_open', 'cic_expo_day_before_due', 'cic_expo_day_before_reset', 'cic_expo_survey_due', 'cic_expo_survey_remind_due', 'cic_expo_survey_open', 'cic_expo_survey_groups', 'cic_expo_survey_clean', 'cic_expo_survey_for', 'cic_expo_rating_summary', 'cic_expo_return_group', 'cic_expo_early_blocks' ] as $f ) lift( "$core/expo/rules.php", $f );
$tz = new DateTimeZone( 'America/Chicago' ); $at = fn( $s ) => ( new DateTime( $s, $tz ) )->getTimestamp();
$st = $at( '2027-04-22 10:00' ); $en = $at( '2027-04-22 16:00' );
check( 'checkin: day before closed', ! cic_expo_checkin_open( $at( '2027-04-21 23:59' ), $st, 0, $tz ) );
check( 'checkin: midnight open', cic_expo_checkin_open( $at( '2027-04-22 00:00' ), $st, 0, $tz ) );
check( 'checkin: closed once sent', ! cic_expo_checkin_open( $at( '2027-04-24 10:00' ), $st, $at( '2027-04-23 09:05' ), $tz ) );
check( 'day before: 8:59 no', ! cic_expo_day_before_due( $at( '2027-04-21 08:59' ), $st, $tz ) );
check( 'day before: 9:00 yes', cic_expo_day_before_due( $at( '2027-04-21 09:00' ), $st, $tz ) );
check( 'day before: started no', ! cic_expo_day_before_due( $st, $st, $tz ) );
$now0 = $at( '2027-04-21 12:00' );
check( 'day before reset: later day to come', cic_expo_day_before_reset( $st, $at( '2027-04-29 10:00' ), $now0, $tz ) );
check( 'day before reset: same day, other time no', ! cic_expo_day_before_reset( $st, $at( '2027-04-22 08:00' ), $now0, $tz ) );
check( 'day before reset: earlier day no', ! cic_expo_day_before_reset( $st, $at( '2027-04-20 10:00' ), $at( '2027-04-01 12:00' ), $tz ) );
check( 'day before reset: later day already gone no', ! cic_expo_day_before_reset( $at( '2027-04-10 10:00' ), $at( '2027-04-12 10:00' ), $at( '2027-04-13 12:00' ), $tz ) );
check( 'survey due: 9:00 next day', cic_expo_survey_due( $at( '2027-04-23 09:00' ), $en, $tz ) && ! cic_expo_survey_due( $at( '2027-04-23 08:59' ), $en, $tz ) );
check( 'survey due: not 8 days on', ! cic_expo_survey_due( $at( '2027-05-01 09:00' ), $en, $tz ) );
check( 'remind: 3 days', cic_expo_survey_remind_due( 1000 + 3 * 86400, 1000 ) && ! cic_expo_survey_remind_due( 999 + 3 * 86400, 1000 ) && ! cic_expo_survey_remind_due( PHP_INT_MAX, 0 ) );
check( 'remind: never once the survey has closed', cic_expo_survey_remind_due( 1000 + 30 * 86400 - 1, 1000 ) && ! cic_expo_survey_remind_due( 1000 + 30 * 86400, 1000 ) && ! cic_expo_survey_remind_due( 1000 + 90 * 86400, 1000 ) );
check( 'survey open 30 days', cic_expo_survey_open( 1000 + 30 * 86400 - 1, 1000 ) && ! cic_expo_survey_open( 1000 + 30 * 86400, 1000 ) );
$g = fn( $o ) => cic_expo_survey_groups( $o + [ 'attendee_kind' => '', 'checked_in' => false, 'rep' => false, 'arrived' => false, 'presenter' => false ] );
check( 'groups: no-show', $g( [ 'attendee_kind' => 'student' ] ) === [] );
check( 'groups: checked in', $g( [ 'attendee_kind' => 'student', 'checked_in' => true ] ) === [ 'student' ] );
check( 'groups: rep, table not arrived', $g( [ 'rep' => true ] ) === [] );
check( 'groups: alum rep presenter', $g( [ 'attendee_kind' => 'alumni', 'checked_in' => true, 'rep' => true, 'arrived' => true, 'presenter' => true ] ) === [ 'alumni', 'exhibitor', 'presenter' ] );
check( 'groups: presenter alone', $g( [ 'presenter' => true ] ) === [] );
[ $c, $e ] = cic_expo_survey_clean( [ [ 'type' => 'rating', 'label' => ' How  useful? ', 'groups' => [ 'student', 'nope' ] ], [ 'type' => 'choice', 'label' => 'Pick', 'groups' => [], 'options' => "A" ], [ 'type' => 'essay', 'label' => 'x', 'groups' => [ 'student' ] ] ] );
check( 'survey clean', 2 === count( $c ) && 'How useful?' === $c[0]['label'] && [ 'student' ] === $c[0]['groups'] && 2 === count( $e ) );
[ $c, $e ] = cic_expo_survey_clean( [ [ 'type' => 'short', 'label' => str_repeat( 'é', 256 ), 'groups' => [ 'student' ] ], [ 'type' => 'choice', 'label' => 'Pick', 'groups' => [ 'student' ], 'options' => [ str_repeat( 'x', 101 ), 'b' ] ], [ 'type' => 'short', 'label' => str_repeat( 'é', 255 ), 'groups' => [ 'student' ] ] ] );
check( 'survey clean: a label over 255 and an option over 100 are errors, not cut', 3 === count( $c ) && 2 === count( $e ) && false !== strpos( implode( ' ', $e ), '255' ) && false !== strpos( implode( ' ', $e ), '100' ) );
[ , $e ] = cic_expo_survey_clean( [ [ 'type' => 'short', 'label' => str_repeat( 'é', 255 ), 'groups' => [ 'student' ] ], [ 'type' => 'choice', 'label' => 'Pick', 'groups' => [ 'student' ], 'options' => [ str_repeat( 'x', 100 ), 'b' ] ] ] );
check( 'survey clean: exactly 255 and 100 are fine', [] === $e );
[ $c ] = cic_expo_survey_clean( [ [ 'id' => 'item', 'type' => 'short', 'label' => 'Q', 'groups' => [ 'student' ] ], [ 'id' => 'ITEM', 'type' => 'short', 'label' => 'R', 'groups' => [ 'student' ] ] ] );
check( 'expo survey: id item is reserved (a fresh id)', 2 === count( $c ) && 'item' !== $c[0]['id'] && 'item' !== $c[1]['id'] && preg_match( '/^q[0-9a-f]{6}$/', $c[0]['id'] ) );
$qs = [ [ 'id' => 'a', 'groups' => [ 'student' ] ], [ 'id' => 'b', 'groups' => [ 'exhibitor', 'alumni' ] ], [ 'id' => 'c', 'groups' => [ 'presenter' ] ] ];
check( 'survey for: union, once', array_column( cic_expo_survey_for( $qs, [ 'alumni', 'exhibitor' ] ), 'id' ) === [ 'b' ] );
check( 'rating: under 3', cic_expo_rating_summary( [ '5', '4' ] ) === [ 'count' => 2, 'average' => null ] );
check( 'rating: average', cic_expo_rating_summary( [ '5', '4', '4', 'x', '9' ] ) === [ 'count' => 3, 'average' => 4.3 ] );
$r = fn( $o ) => cic_expo_return_group( $o + [ 'kind' => 'student', 'status' => 'approved', 'opted_out' => false, 'member' => false, 'attendee_kind' => 'student', 'already' => false ] );
check( 'return: still a student', 'student' === $r( [] ) );
check( 'return: now alumni', 'alumni' === $r( [ 'kind' => 'alumni' ] ) );
check( 'return: now employer, no org', '' === $r( [ 'kind' => 'employer' ] ) );
check( 'return: exhibitor first', 'exhibitor' === $r( [ 'kind' => 'alumni', 'member' => true ] ) );
check( 'return: never', '' === $r( [ 'opted_out' => true ] ) && '' === $r( [ 'status' => 'suspended' ] ) && '' === $r( [ 'already' => true ] ) && '' === $r( [ 'kind' => 'admin' ] ) );
check( 'early: off', ! cic_expo_early_blocks( 50, 0, 0, false ) );
check( 'early: blocks uninvited', cic_expo_early_blocks( 50, 10, 100, false ) && ! cic_expo_early_blocks( 50, 10, 100, true ) && ! cic_expo_early_blocks( 100, 10, 100, false ) );
lift( "$core/expo/returns.php", 'cic_expo_previous_of' );
$xs = [ [ 'id' => 1, 'start_ts' => 100, 'status' => 'past' ], [ 'id' => 2, 'start_ts' => 200, 'status' => 'published' ], [ 'id' => 3, 'start_ts' => 300, 'status' => 'cancelled' ], [ 'id' => 4, 'start_ts' => 350, 'status' => 'draft' ], [ 'id' => 5, 'start_ts' => 400, 'status' => 'published' ], [ 'id' => 6, 'start_ts' => 500, 'status' => 'past' ] ];
check( 'previous: latest earlier, drafts and cancelled skipped', 2 === ( cic_expo_previous_of( array_reverse( $xs ), $xs[4] )['id'] ?? 0 ) );
check( 'previous: none before the first', null === cic_expo_previous_of( $xs, $xs[0] ) );
check( 'previous: same start, the lower id', 1 === ( cic_expo_previous_of( [ $xs[0], [ 'id' => 7, 'start_ts' => 100, 'status' => 'published' ] ], [ 'id' => 7, 'start_ts' => 100 ] )['id'] ?? 0 ) );
lift( "$core/helpers.php", 'cic_mail_unsub_headers' );
check( 'unsubscribe headers: https gives both', cic_mail_unsub_headers( 'https://x.test/u' ) === [ 'List-Unsubscribe: <https://x.test/u>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click' ] );
check( 'unsubscribe headers: http and junk give none', [] === cic_mail_unsub_headers( 'http://x' ) && [] === cic_mail_unsub_headers( '' ) && [] === cic_mail_unsub_headers( "https://x.test/\r\nBcc: a@b.c" ) );

/* Organizations: public details */
if ( ! defined( 'CIC_ORG_LEVELS' ) && preg_match( '/^const CIC_ORG_LEVELS = (\[.*?\]);/ms', file_get_contents( "$core/accounts/org-public.php" ), $cm ) ) define( 'CIC_ORG_LEVELS', eval( 'return ' . $cm[1] . ';' ) );
if ( ! defined( 'CIC_ORG_TICKS' ) && preg_match( '/^const CIC_ORG_TICKS = (\[.*?\n\]);/ms', file_get_contents( "$core/accounts/org-public.php" ), $cm ) ) define( 'CIC_ORG_TICKS', eval( 'return ' . $cm[1] . ';' ) );
foreach ( [ 'cic_org_clean_details', 'cic_org_ways_since', 'cic_org_ways_labels', 'cic_org_compare', 'cic_org_match' ] as $f ) lift( "$core/accounts/org-public.php", $f );
[ $c, $e ] = cic_org_clean_details( [ 'site' => 'javascript:alert(1)', 'summary' => '<b>Hi</b>', 'level' => 'Program Partner', 'focus' => 'Food' ], 'employer', [ 7 ], [ 'gd', 'id' ] );
check( 'org details: javascript site refused, and no site key so the stored website is kept', isset( $e['site'] ) && ! array_key_exists( 'site', $c ) );
check( 'org details: html stripped', $c['summary'] === 'Hi' );
check( 'org details: level ignored', ! isset( $c['level'] ) );
check( 'org details: focus only for community', ! isset( $c['focus'] ) );
[ $c, $e ] = cic_org_clean_details( [ 'site' => 'acme.com' ], 'employer', [], [] );
check( 'org details: a bare host gets https://', ! $e && 'https://acme.com' === $c['site'] );
[ $c, $e ] = cic_org_clean_details( [ 'site' => 'www.acme.com/about?x=1' ], 'employer', [], [] );
check( 'org details: a bare host with a path gets https://', ! $e && 'https://www.acme.com/about?x=1' === $c['site'] );
[ $c, $e ] = cic_org_clean_details( [ 'site' => 'not a website' ], 'employer', [], [] );
check( 'org details: other junk is refused and the key dropped', isset( $e['site'] ) && ! array_key_exists( 'site', $c ) );
[ $c, $e ] = cic_org_clean_details( [ 'site' => '' ], 'employer', [], [] );
check( 'org details: an empty website clears it', ! $e && '' === $c['site'] );
[ $c ] = cic_org_clean_details( [ 'industries' => [ 7, 9, 'x' ], 'majors' => [ 'gd', 'zz' ] ], 'employer', [ 7 ], [ 'gd', 'id' ] );
check( 'org details: unknown industries and majors dropped', $c['industries'] === [ 7 ] && $c['majors'] === [ 'gd' ] );
$tz = new DateTimeZone( 'America/Chicago' ); $at = fn( $s ) => ( new DateTime( $s, $tz ) )->getTimestamp();
check( 'ways window: November', cic_org_ways_since( $at( '2026-11-20 12:00' ), $tz ) === $at( '2025-08-01 00:00' ) );
check( 'ways window: March', cic_org_ways_since( $at( '2027-03-01 12:00' ), $tz ) === $at( '2025-08-01 00:00' ) );
check( 'ways window: 1 August', cic_org_ways_since( $at( '2027-08-01 00:00' ), $tz ) === $at( '2026-08-01 00:00' ) );
check( 'ways labels: order', cic_org_ways_labels( [ 'hiring' => true, 'expo' => true, 'reviews' => false ], [ 'trip', 'studio' ] ) === [ 'Hiring', 'Illinois Design Expo', 'Sponsored studio', 'Field trip' ] );
$l = [ [ 'name' => 'beta', 'level' => '' ], [ 'name' => 'Zed', 'level' => 'Program Partner' ], [ 'name' => 'Alpha', 'level' => '' ], [ 'name' => 'Mid', 'level' => 'Supporter' ] ];
usort( $l, 'cic_org_compare' );
check( 'org order: level then name', array_column( $l, 'name' ) === [ 'Zed', 'Mid', 'Alpha', 'beta' ] );
$orgs = [ [ 'id' => 1, 'type' => 'employer', 'name' => 'ACME Labs', 'domains' => [ 'acme.com' ], 'linked' => 0 ], [ 'id' => 2, 'type' => 'employer', 'name' => 'Wilson', 'domains' => [], 'linked' => 55 ], [ 'id' => 3, 'type' => 'community', 'name' => 'Food Bank', 'domains' => [], 'linked' => 0 ] ];
check( 'match: old Expo link first', cic_org_match( [ 'id' => 55, 'kind' => 'employer', 'name' => 'Other', 'url' => '' ], $orgs ) === 2 );
check( 'match: website host', cic_org_match( [ 'id' => 9, 'kind' => 'employer', 'name' => 'X', 'url' => 'https://www.acme.com/about' ], $orgs ) === 1 );
check( 'match: normalized name', cic_org_match( [ 'id' => 9, 'kind' => 'employer', 'name' => 'acme labs!', 'url' => '' ], $orgs ) === 1 );
check( 'match: not a prefix', cic_org_match( [ 'id' => 9, 'kind' => 'employer', 'name' => 'Acme', 'url' => '' ], $orgs ) === 0 );
check( 'match: type must agree', cic_org_match( [ 'id' => 9, 'kind' => 'employer', 'name' => 'Food Bank', 'url' => '' ], $orgs ) === 0 );

/* Moving the old Employers and Community entries onto organizations: fill what's empty, never take anything away. */
lift( "$core/accounts/org-move.php", 'cic_org_move_plan' );
$ent = [ 'kind' => 'employer', 'published' => true, 'site' => 'https://www.acme.test', 'loc' => 'Chicago, IL', 'summary' => '', 'focus' => 'Food', 'level' => 'Studio Partner', 'strip' => true, 'engaged' => [ 'Hiring', 'Sponsored studio' ], 'industries' => [ 4 ], 'majors' => [ 'id' ], 'thumb' => 12 ];
$own = [ 'site' => 'https://acme.example', 'loc' => '', 'summary' => 'Ours', 'focus' => '', 'industries' => [], 'majors' => [ 'gd' ], 'ticks' => [ 'trip' ], 'thumb' => 0 ];
$mp  = cic_org_move_plan( $ent, $own, 1000 );
check( 'move: fills only empty fields', $mp['fill'] === [ 'loc' => 'Chicago, IL', 'industries' => [ 4 ] ] );
check( 'move: level, Listed at move time, In the Strip from the entry onto a bare organization', $mp['level'] === 'Studio Partner' && $mp['listed'] === 1000 && $mp['strip'] === true );
check( 'move: Sponsored studio becomes the studio tick, others kept', $mp['ticks'] === [ 'studio', 'trip' ] );
check( 'move: the entry image becomes the logo only when there is none', $mp['thumb'] === 12 && cic_org_move_plan( $ent, [ 'thumb' => 3 ] + $own, 1 )['thumb'] === 0 );
$mp  = cic_org_move_plan( [ 'kind' => 'community', 'published' => false, 'level' => 'Gold', 'strip' => false, 'focus' => 'Food access', 'industries' => [ 4 ], 'majors' => [ 'id' ] ] + $ent, [ 'site' => '', 'loc' => '', 'summary' => '', 'focus' => '', 'industries' => [], 'majors' => [], 'ticks' => [], 'thumb' => 0 ], 5 );
check( 'move: a draft community entry is not Listed; focus kept, industries and majors not', $mp['listed'] === 0 && $mp['strip'] === false && $mp['level'] === '' && ( $mp['fill']['focus'] ?? '' ) === 'Food access' && ! isset( $mp['fill']['industries'] ) && ! isset( $mp['fill']['majors'] ) );

$bare = [ 'site' => '', 'loc' => '', 'summary' => '', 'focus' => '', 'industries' => [], 'majors' => [], 'level' => '', 'listed' => 0, 'strip' => false, 'ticks' => [], 'thumb' => 0 ];
$mp  = cic_org_move_plan( [ 'published' => false, 'level' => '', 'strip' => false ] + $ent, [ 'level' => 'Supporter', 'listed' => 77, 'strip' => true ] + $bare, 1000 );
check( 'move: a draft entry with no level leaves a Listed org Listed, its level and its Strip', $mp['listed'] === 77 && $mp['level'] === 'Supporter' && $mp['strip'] === true );
check( 'move: a published entry keeps an earlier Listed time', cic_org_move_plan( $ent, [ 'listed' => 77 ] + $bare, 1000 )['listed'] === 77 );
$lv  = function ( array $levels ) use ( $ent, $bare ) {
	$o = $bare;
	foreach ( $levels as $l ) {
		$o['level'] = cic_org_move_plan( [ 'level' => $l ] + $ent, $o, 1 )['level'];
	}
	return $o['level'];
};
check( 'move: the strongest level wins, in either order', $lv( [ 'Supporter', 'Program Partner' ] ) === 'Program Partner' && $lv( [ 'Program Partner', 'Supporter' ] ) === 'Program Partner' );
check( 'move: a weaker entry level never lowers the organization\'s', cic_org_move_plan( [ 'level' => 'Supporter' ] + $ent, [ 'level' => 'Studio Partner' ] + $bare, 1 )['level'] === 'Studio Partner' );
lift( "$core/accounts/org-move.php", 'cic_org_move_cuts' );
$cuts = cic_org_move_cuts( [ 'kind' => 'community', 'site' => 'javascript:alert(1)', 'loc' => str_repeat( 'l', 120 ), 'summary' => str_repeat( 's', 400 ), 'focus' => 'Food', 'semesters' => 'Fall 2025' ] );
check( 'move cuts: website, location, summary and semesters flagged', $cuts === [ 'Website dropped (not a web address): javascript:alert(1)', 'Location cut to 100 characters (it has 120)', 'Summary cut to 300 characters (it has 400)', 'Semesters active not kept: Fall 2025' ] );
check( 'move cuts: nothing for an entry that fits', [] === cic_org_move_cuts( [ 'kind' => 'employer', 'site' => 'acme.com', 'loc' => 'Chicago, IL', 'summary' => str_repeat( 's', 300 ), 'focus' => str_repeat( 'f', 200 ) ] ) );

/* The three old collections are gone from the admin; the uninstall wipe still names them (R12). */
$coll_php = (string) file_get_contents( "$core/collections.php" );
check( 'collections: Employers, Community Partners and Alumni no longer registered', ! preg_match( "/'ci_(employer|community|alumni)'/", $coll_php ) );
check( 'uninstall wipe: the old post types stay listed', ! array_diff( [ 'ci_employer', 'ci_community', 'ci_alumni' ], $list( 'CIC_WIPE_POST_TYPES' ) ) );
$seed_php = (string) file_get_contents( "$core/seed.php" );
check( 'seed: the five partners are organizations, no alumni or community drafts', strpos( $seed_php, "cic_org_create(" ) !== false && ! preg_match( "/'ci_(employer|community|alumni)'/", $seed_php ) );

/* The public pages read Organizations: the strip is the In the Strip list, not a flag on each entry. */
$sd_php = (string) file_get_contents( "$core/site-data.php" );
check( 'site.js reads the strip from SITE.strip', strpos( $site_js, 'SITE.strip' ) !== false && strpos( $site_js, 'filter(function (p) { return p.marquee; })' ) === false );
check( 'site-data builds the lists from organizations, not the old post types', strpos( $sd_php, 'cic_org_public_lists()' ) !== false && strpos( $sd_php, "cic_q( 'ci_employer' )" ) === false && strpos( $sd_php, "cic_q( 'ci_community' )" ) === false );

/* A Prospect is on no public page: the lists, the strip, the Industry pages, the Expo's Exhibitors and the Program's labels skip it. */
$GLOBALS['__prospects'] = [ 3 ];
if ( ! function_exists( 'cic_org_is_prospect' ) ) { function cic_org_is_prospect( int $oid ): bool { return in_array( $oid, $GLOBALS['__prospects'], true ); } }
if ( ! function_exists( 'cic_org_ways_all' ) ) { function cic_org_ways_all(): array { return []; } }
if ( ! function_exists( 'cic_orgs_all' ) ) { function cic_orgs_all(): array { return [ [ 'id' => 1, 'name' => 'Alpha', 'type' => 'employer' ], [ 'id' => 2, 'name' => 'Beta Community', 'type' => 'community' ], [ 'id' => 3, 'name' => 'Prospect Co', 'type' => 'employer' ], [ 'id' => 4, 'name' => 'Unlisted', 'type' => 'employer' ], [ 'id' => 5, 'name' => 'Draft Co', 'type' => 'employer' ] ]; } }
$GLOBALS['__post_status'] = [ 1 => 'publish', 2 => 'publish', 3 => 'publish', 4 => 'publish', 5 => 'draft' ];
if ( ! function_exists( 'cic_org_details' ) ) { function cic_org_details( int $id ): array { return [ 'listed' => 4 !== $id, 'strip' => in_array( $id, [ 1, 3, 4 ], true ), 'site' => '', 'logo' => '', 'level' => '', 'focus' => '', 'loc' => '', 'summary' => '', 'majors' => [] ]; } }
lift( "$core/accounts/org-public.php", 'cic_org_public_lists' );
$pl = cic_org_public_lists();
check( 'prospects: a Listed, In the Strip Prospect is in neither the strip nor the lists', ! in_array( 'Prospect Co', $pl['strip'], true ) && [ 'Alpha' ] === array_column( $pl['employers'], 'name' ) && [ 'Beta Community' ] === array_column( $pl['community'], 'name' ) );
check( 'prospects: the others are unchanged (strip has In the Strip ones, a draft stays out)', [ 'Alpha', 'Unlisted' ] === $pl['strip'] );
$GLOBALS['__prospects'] = [];
$pl = cic_org_public_lists();
check( 'prospects: with no Prospect the same Organization is Listed and In the Strip', [ 'Alpha', 'Prospect Co' ] === array_column( $pl['employers'], 'name' ) && in_array( 'Prospect Co', $pl['strip'], true ) );
$skip = fn( $body ) => (bool) preg_match( '/if \( cic_org_is_prospect\( \(int\) \$[a-z]+\[\'(?:id|org_id)\'\] \) \) \{[^}]*\bcontinue;\s*\}/', $body );
$pv_body = fn_body( "$core/pathway-pages.php", 'cic_pp_view' );
check( 'prospects: the Industry pages skip a Prospect before the Listed test', $skip( $pv_body ) && in_order( strpos( $pv_body, 'cic_org_is_prospect(' ), strpos( $pv_body, "\$d['listed'] && in_array" ) ) );
$ex_body = fn_body( "$core/expo/registrations.php", 'cic_expo_exhibitors' );
check( 'prospects: the Expo Exhibitors skip a Prospect before building an entry', $skip( $ex_body ) && in_order( strpos( $ex_body, 'cic_org_is_prospect(' ), strpos( $ex_body, "'org'" ) ) );
$pg_body = fn_body( "$core/expo/program.php", 'cic_expo_program_front' );
check( 'prospects: the Program names no Prospect for a Representative', $skip( $pg_body ) && in_order( strpos( $pg_body, 'cic_org_is_prospect(' ), strpos( $pg_body, 'cic_expo_org_name(' ) ) );

/* Every activity the Organization code logs has a label in the activity log. */
lift( "$core/accounts/core.php", 'cic_log_label' );
$org_acts = [];
foreach ( array_merge( glob( "$core/accounts/org*.php" ), glob( "$core/relationships/*.php" ) ) as $f ) {
	preg_match_all( '/cic_log\(\s*(?:\$approve \? )?\'([a-z0-9_]+)\'(?: : \'([a-z0-9_]+)\')?/', (string) file_get_contents( $f ), $lm );
	$org_acts = array_merge( $org_acts, $lm[1], array_filter( $lm[2] ) );
}
$org_acts = array_unique( $org_acts );
check( 'org activity: the code logs the listing actions', ! array_diff( [ 'org_list_asked', 'org_list_approved', 'org_list_declined', 'org_unlisted', 'org_details_saved' ], $org_acts ) );
foreach ( $org_acts as $act ) check( "activity log label for $act", cic_log_label( $act ) !== $act );

/* Events on the site: rules */
$tz = new DateTimeZone( 'America/Chicago' );
$t = fn( $s ) => ( new DateTime( $s, $tz ) )->getTimestamp();
foreach ( [ 'cic_event_clean', 'cic_event_times', 'cic_event_slug', 'cic_event_state', 'cic_event_when', 'cic_event_path' ] as $fn ) lift( "$core/events/rules.php", $fn );
$ok = [ 'date' => '2027-02-09', 'from' => '16:00', 'to' => '17:00', 'type' => 'workshops', 'aud' => 'S', 'signup' => '1' ];
$c = cic_event_clean( $ok, $tz );
check( 'event: start and end in Chicago time', $c['start'] === $t( '2027-02-09 16:00' ) && $c['end'] === $t( '2027-02-09 17:00' ) && ! $c['allday'] );
check( 'event: no end time means one hour', cic_event_clean( [ 'to' => '' ] + $ok, $tz )['end'] === $t( '2027-02-09 17:00' ) );
check( 'event: 11:30 pm stays on its Chicago date', cic_event_slug( 'Late', cic_event_clean( [ 'from' => '23:30', 'to' => '' ] + $ok, $tz )['start'], $tz ) === 'late-2027-02-09' );
$ad = cic_event_clean( [ 'date' => '2027-03-14', 'allday' => '1' ], $tz ); // clocks change that day
check( 'event: all-day ends at the next local midnight', $ad['allday'] && $ad['start'] === $t( '2027-03-14 00:00' ) && $ad['end'] === $t( '2027-03-15 00:00' ) );
$run = cic_event_clean( [ 'date' => '2027-03-03', 'end_date' => '2027-04-11', 'allday' => '1' ], $tz );
check( 'event: a run of days', $run['end'] === $t( '2027-04-12 00:00' ) );
// Q22: a timed Event over several days keeps its end date; with no end time it is refused, not cut to one hour
check( 'event: a timed run of days ends on its end date', cic_event_clean( [ 'end_date' => '2027-02-11' ] + $ok, $tz )['end'] === $t( '2027-02-11 17:00' ) );
check( 'event: an end date the same as the date, with no end time, is still one hour', cic_event_clean( [ 'end_date' => '2027-02-09', 'to' => '' ] + $ok, $tz )['end'] === $t( '2027-02-09 17:00' ) );
foreach ( [ 'Give the event a date.' => [ 'date' => '' ] + $ok, 'The end date is before the start date.' => [ 'end_date' => '2027-02-08' ] + $ok, 'Give the event a start time, or tick All day.' => [ 'from' => '' ] + $ok, 'The end time is before the start time.' => [ 'to' => '15:00' ] + $ok, 'Give the event an end time, or clear the end date.' => [ 'end_date' => '2027-02-11', 'to' => '' ] + $ok ] as $msg => $in ) {
	$e = cic_event_clean( $in, $tz );
	check( "event refused: $msg", is_wp_error( $e ) && $e->get_error_message() === $msg );
}
$e = cic_event_clean( [ 'date' => '2027-02-30' ] + $ok, $tz );
check( 'event refused: an invalid calendar date', is_wp_error( $e ) && $e->get_error_message() === 'Give the event a date.' );
$e = cic_event_clean( [ 'from' => '25:00' ] + $ok, $tz );
check( 'event refused: an invalid time', is_wp_error( $e ) && $e->get_error_message() === 'Give the event a start time, or tick All day.' );
$d = cic_event_clean( [ 'type' => 'expo', 'aud' => 'X', 'cap' => '99999', 'link' => 'javascript:alert(1)', 'loc' => str_repeat( 'a', 300 ), 'desc' => "One <b>two</b>\n\n<script>x</script>three" ] + $ok, $tz );
check( 'event: unknown type and audience fall back', $d['type'] === '' && $d['aud'] === 'SP' );
check( 'event: limit, link and lengths are bounded', $d['cap'] === 10000 && $d['link'] === '' && strlen( $d['loc'] ) === 200 );
check( 'event: description is plain text with its paragraphs', $d['desc'] === "One two\n\nthree" );
check( 'event: link label defaults', cic_event_clean( [ 'link' => 'https://example.org/r' ] + $ok, $tz )['link_label'] === 'More information' );
check( 'event slug', cic_event_slug( 'Resume Clinic', $t( '2027-02-09 16:00' ), $tz ) === 'resume-clinic-2027-02-09' && cic_event_slug( '!!!', $t( '2027-02-09 16:00' ), $tz ) === 'event-2027-02-09' );
check( 'event slug: only what the address rule matches (no underscores or %-encoded letters)', cic_event_slug( '<script>window.__x=1</script>Clinic', $t( '2027-02-09 16:00' ), $tz ) === 'window-x-1clinic-2027-02-09' && cic_event_slug( '中文 Night_Owls', $t( '2027-02-09 16:00' ), $tz ) === 'night-owls-2027-02-09' && cic_event_slug( '中文', $t( '2027-02-09 16:00' ), $tz ) === 'event-2027-02-09' );
$now = $t( '2027-03-10 12:00' );
check( 'event state', cic_event_state( 'draft', 0, $now ) === 'draft' && cic_event_state( 'publish', $now + 1, $now ) === 'published' && cic_event_state( 'publish', $now - 1, $now ) === 'past' && cic_event_state( 'publish', $now - 1, $now, true ) === 'cancelled' && cic_event_state( 'trash', $now + 1, $now ) === 'draft' );
check( 'when: one day with times', cic_event_when( $t( '2027-03-16 16:00' ), $t( '2027-03-16 17:00' ), false, $now, $tz ) === [ 'text' => 'Tue, Mar 16 · 4–5 pm', 'on' => false ] );
check( 'when: across noon', cic_event_when( $t( '2027-03-16 10:00' ), $t( '2027-03-16 15:30' ), false, $now, $tz )['text'] === 'Tue, Mar 16 · 10 am–3:30 pm' );
check( 'when: all day', cic_event_when( $t( '2027-03-16 00:00' ), $t( '2027-03-17 00:00' ), true, $now, $tz )['text'] === 'Mar 16' );
check( 'when: a run not yet started', cic_event_when( $t( '2027-03-20 00:00' ), $t( '2027-04-12 00:00' ), true, $now, $tz )['text'] === 'Mar 20 – Apr 11' );
check( 'when: a run that is on', cic_event_when( $t( '2027-03-03 00:00' ), $t( '2027-04-12 00:00' ), true, $now, $tz ) === [ 'text' => 'On now, until Apr 11', 'on' => true ] );
check( 'when: timed across days', cic_event_when( $t( '2027-03-20 18:00' ), $t( '2027-03-21 10:00' ), false, $now, $tz )['text'] === 'Mar 20 – Mar 21' );
check( 'when: another year is named', cic_event_when( $t( '2028-01-05 00:00' ), $t( '2028-01-06 00:00' ), true, $now, $tz )['text'] === 'Jan 5, 2028' );
$bases = [ '' => 'events', 'workshops' => 'events/workshops' ];
check( 'event path', cic_event_path( 'workshops', 'a-2027-02-09', $bases ) === 'events/workshops/a-2027-02-09' && cic_event_path( '', 'a-2027-02-09', $bases ) === 'events/a-2027-02-09' && cic_event_path( 'speakers', 'a', $bases ) === 'events/a' );

/* Events: the record (Task 2). */
check( 'uninstall removes Events', in_array( 'ci_event', $list( 'CIC_WIPE_POST_TYPES' ), true ) );
lift( "$core/events/store.php", 'cic_event_key' );
lift( "$core/events/rules.php", 'cic_event_form_values' );
check( 'event key is 32 hex and stable', cic_event_key( 7 ) === md5( 'ci_event:7' ) );
$su = (string) file_get_contents( "$core/accounts/signups.php" );
check( 'sign-up settings come from the Event, not the old overrides', strpos( $su, 'cic_ev_over' ) === false && strpos( $su, 'cic_event_by_key' ) !== false );

/* Events: stored facts back into the Details box (fix round 1). */
$fv = fn( $d, $e, $ad ) => [ 'start' => $t( $d ), 'end' => $t( $e ), 'allday' => $ad ];
$one = $fv( '2027-03-14 00:00', '2027-03-15 00:00', true ); // the spring-forward day is 23 hours long
$run = $fv( '2027-03-03 00:00', '2027-04-12 00:00', true );
$tmd = $fv( '2027-02-09 16:00', '2027-02-09 17:00', false );
check( 'form values: all-day spring-forward day', cic_event_form_values( $one, $tz ) === [ 'date' => '2027-03-14', 'end_date' => '', 'from' => '', 'to' => '' ] );
check( 'form values: all-day run', cic_event_form_values( $run, $tz )['end_date'] === '2027-04-11' );
check( 'form values: timed', cic_event_form_values( $tmd, $tz ) === [ 'date' => '2027-02-09', 'end_date' => '', 'from' => '16:00', 'to' => '17:00' ] );
check( 'form values: no date', cic_event_form_values( [ 'start' => 0, 'end' => 0, 'allday' => false ], $tz ) === [ 'date' => '', 'end_date' => '', 'from' => '', 'to' => '' ] );
foreach ( [ 'spring-forward day' => $one, 'run' => $run, 'timed' => $tmd ] as $lbl => $fx ) {
	$rt = cic_event_clean( cic_event_form_values( $fx, $tz ) + [ 'allday' => $fx['allday'] ? '1' : '' ], $tz );
	check( "form values round-trip: $lbl", ! is_wp_error( $rt ) && $rt['start'] === $fx['start'] && $rt['end'] === $fx['end'] );
}

/* Events: addresses (Task 3). */
foreach ( [ 'cic_event_resolve', 'cic_event_next_slugs' ] as $fn ) lift( "$core/events/routes.php", $fn );
$cur = fn( $s ) => $s === 'b-2027-02-09' ? 5 : 0; $old = fn( $s ) => $s === 'a-2027-02-09' ? 5 : 0;
check( 'address: the current one resolves', cic_event_resolve( 'b-2027-02-09', $cur, $old ) === [ 'id' => 5, 'redirect' => false ] );
check( 'address: an old one redirects', cic_event_resolve( 'a-2027-02-09', $cur, $old ) === [ 'id' => 5, 'redirect' => true ] );
check( 'address: unknown', cic_event_resolve( 'zzz', $cur, $old ) === [ 'id' => 0, 'redirect' => false ] );
check( 'address: a retitle keeps the old one', cic_event_next_slugs( 'a-2027-02-09', 'b-2027-02-09', [] ) === [ 'slug' => 'b-2027-02-09', 'old' => [ 'a-2027-02-09' ] ] );
check( 'address: going back to an old one', cic_event_next_slugs( 'b-2027-02-09', 'a-2027-02-09', [ 'a-2027-02-09' ] ) === [ 'slug' => 'a-2027-02-09', 'old' => [ 'b-2027-02-09' ] ] );
check( 'address: unchanged', cic_event_next_slugs( 'a', 'a', [ 'x' ] ) === [ 'slug' => 'a', 'old' => [ 'x' ] ] );
check( 'address: no empty current and no repeat', cic_event_next_slugs( '', 'a', [ 'x' ] ) === [ 'slug' => 'a', 'old' => [ 'x' ] ] && cic_event_next_slugs( 'b', 'a', [ 'b' ] ) === [ 'slug' => 'a', 'old' => [ 'b' ] ] );

/* Events: the request decision (Task 3, fix round 1). */
lift( "$core/events/routes.php", 'cic_event_route_vars' );
$pg  = fn( $p ) => $p === 'events/workshops' ? 9 : 0;
$rv  = fn( $s ) => $s === 'rev-1';
$rs  = fn( $s ) => $s === 'b-2027-02-09' ? [ 'id' => 5, 'redirect' => false ] : ( $s === 'a-2027-02-09' ? [ 'id' => 5, 'redirect' => true ] : [ 'id' => 0, 'redirect' => false ] );
$so  = fn( $id ) => 'b-2027-02-09';
$ev  = [ 'ci_event' => 'b-2027-02-09', 'name' => 'b-2027-02-09', 'post_type' => 'ci_event' ];
$r1  = cic_event_route_vars( [ 'ci_event' => 'a-2027-02-09', 'name' => 'a-2027-02-09', 'post_type' => 'ci_event' ], 'events/a-2027-02-09', $pg, $rv, $rs, $so );
check( 'route: an old slug asks for the current Event and a redirect', $r1['qv'] == $ev && $r1['route'] === [ 'id' => 5, 'redirect' => true ] );
$r2 = cic_event_route_vars( [ 'page_id' => '4', 'ci_rev' => 'b-2027-02-09' ], 'events/reviews/b-2027-02-09', $pg, $rv, $rs, $so );
check( 'route: an Event under the Reviews base', $r2['qv'] == $ev && ! isset( $r2['qv']['ci_rev'] ) && ! isset( $r2['qv']['page_id'] ) && $r2['route']['id'] === 5 );
$q3 = [ 'page_id' => '4', 'ci_rev' => 'rev-1' ];
check( 'route: a Review Event is left alone', cic_event_route_vars( $q3, 'events/reviews/rev-1', $pg, $rv, $rs, $so )['qv'] === $q3 );
$r4 = cic_event_route_vars( [ 'ci_event' => 'workshops', 'name' => 'workshops', 'post_type' => 'ci_event', 'preview' => 'true' ], 'events/workshops', $pg, $rv, $rs, $so );
check( 'route: a real page wins, in preview too', $r4['qv'] === [ 'preview' => 'true', 'page_id' => 9 ] );
$q5 = [ 'ci_event' => 'zzz', 'name' => 'zzz', 'post_type' => 'ci_event' ];
check( 'route: an unknown slug is left alone', cic_event_route_vars( $q5, 'events/zzz', $pg, $rv, $rs, $so )['qv'] === $q5 );
$q6 = [ 'ci_event' => 'a-2027-02-09', 'preview' => 'true' ];
check( 'route: a preview of an Event is left alone', cic_event_route_vars( $q6, '', $pg, $rv, $rs, $so )['qv'] === $q6 );

/* Events: an Event's own address is not sent to itself, also when the home address is in a folder (final review 1). */
lift( "$core/events/routes.php", 'cic_event_needs_redirect' );
$own = 'https://x.test/events/workshops/a-2027-02-09/';
$sub = 'https://x.test/careers/events/workshops/a-2027-02-09/';
check( 'redirect: its own address at a root home stays', ! cic_event_needs_redirect( 'events/workshops/a-2027-02-09', $own, '', false ) );
check( 'redirect: its own address in a folder stays', ! cic_event_needs_redirect( 'events/workshops/a-2027-02-09', $sub, '/careers/', false ) && ! cic_event_needs_redirect( 'events/workshops/a-2027-02-09', $sub, 'careers', false ) );
check( 'redirect: the wrong base in a folder goes', cic_event_needs_redirect( 'events/a-2027-02-09', $sub, 'careers', false ) );
check( 'redirect: an old address goes', cic_event_needs_redirect( 'events/workshops/a-2027-02-09', $own, '', true ) );
check( 'redirect: ?ci_event= goes to the pretty address, root and folder', cic_event_needs_redirect( '', $own, '', false ) && cic_event_needs_redirect( '', $sub, 'careers', false ) );
check( 'redirect: plain permalinks stay, root and folder', ! cic_event_needs_redirect( '', 'https://x.test/?ci_event=a-2027-02-09', '', false ) && ! cic_event_needs_redirect( '', 'https://x.test/careers/?ci_event=a-2027-02-09', 'careers', false ) );
check( 'redirect: only a whole leading folder is taken off', cic_event_needs_redirect( 'events/a', 'https://x.test/careersx/events/a/', 'careers', false ) );
$rt = (string) file_get_contents( "$core/events/routes.php" );
check( 'redirect: template_redirect asks cic_event_needs_redirect with the home path', strpos( $rt, "cic_event_needs_redirect( \$have, \$to, (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), ! empty( \$GLOBALS['cic_event_route']['redirect'] ) )" ) !== false );

/* Events: the lists read Events; the feed is gone (Task 4). */
$now = $t( '2027-03-10 12:00' );
lift( "$core/events/rules.php", 'cic_event_row' );
$ev = [ 'key' => str_repeat( 'a', 32 ), 'title' => 'Clinic </script>', 'url' => 'https://x.test/events/workshops/clinic-2027-03-16/', 'img' => '', 'start' => $t( '2027-03-16 16:00' ), 'end' => $t( '2027-03-16 17:00' ), 'allday' => false, 'loc' => 'Room 145', 'desc' => str_repeat( 'word ', 60 ), 'type' => 'workshops', 'aud' => 'S', 'signup' => true ];
$r = cic_event_row( $ev, $now, $tz );
check( 'row: the keys the theme reads', array_keys( $r ) === [ 'id', 'date', 'ts', 'time', 't', 'loc', 'desc', 'aud', 'page', 'type', 'url', 'img', 'series', 'rev', 'signup', 'end', 'on' ] );
check( 'row: a one-day Event', $r['date'] === '2027-03-16' && $r['time'] === '4–5 pm' && $r['page'] === 'workshops' && $r['id'] === $ev['key'] && $r['signup'] === true && $r['on'] === false );
check( 'row: description is trimmed to 40 words', str_word_count( $r['desc'] ) === 40 );
$on = cic_event_row( [ 'start' => $t( '2027-03-03 00:00' ), 'end' => $t( '2027-04-12 00:00' ), 'allday' => true ] + $ev, $now, $tz );
check( 'row: an Event that is on is dated today and keeps its real start', $on['date'] === '2027-03-10' && $on['time'] === 'On now, until Apr 11' && $on['on'] === true && $on['ts'] === $t( '2027-03-03 00:00' ) );
$evphp = (string) file_get_contents( "$core/events.php" );
foreach ( [ 'calendars.illinois.edu', 'cic_ev_fetch', 'cic_ev_over', 'cic_ev_map', 'wp_remote_get' ] as $gone ) check( "events.php no longer has $gone", strpos( $evphp, $gone ) === false );
$all = ''; foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$ROOT/careers-industry-core" ) ) as $f ) if ( substr( (string) $f, -4 ) === '.php' && strpos( (string) $f, 'uninstall-wipe.php' ) === false ) $all .= file_get_contents( (string) $f );
foreach ( [ 'cic_ev_fetch', 'cic_ev_upcoming', 'cic_ev_key(', 'cic_rev_sync(', "'cic_rev_sync'", 'cic_ev_calendar_url' ] as $gone ) check( "the plugin no longer calls $gone", strpos( $all, $gone ) === false );

$store = (string) file_get_contents( "$core/events/store.php" );
preg_match( '/^function cic_events_v2_clear\(.*?^}/ms', $store, $clr );
$clr = $clr[0] ?? '';
check( 'one-time clear: guarded by cic_events_v, run early and on activation', strpos( $clr, "get_option( 'cic_events_v', 0 ) >= 2" ) !== false && strpos( $clr, "update_option( 'cic_events_v', 2" ) !== false && strpos( $store, "add_action( 'plugins_loaded', 'cic_events_v2_clear', 6 );" ) !== false && strpos( (string) file_get_contents( "$ROOT/careers-industry-core/careers-industry-core.php" ), 'cic_events_v2_clear();' ) !== false );
lift( "$core/events/store.php", 'cic_events_v2_stale_keys' );
lift( "$core/events/store.php", 'cic_events_v2_keeps_rev' );
$k1 = md5( 'ci_event:1' ); $k2 = md5( 'ci_event:2' ); $tk = md5( 'cic-test-event' ); $cal = md5( 'calendar-uid|x' );
check( 'one-time clear: only sign-ups of no Event go (and not the test event\'s)', cic_events_v2_stale_keys( [ $k1, $cal, $tk, $k2, $cal ], [ $k1, $k2 ], $tk ) === [ $cal ] );
check( 'one-time clear: with no Events every calendar sign-up goes', cic_events_v2_stale_keys( [ $cal, $tk ], [], $tk ) === [ $cal ] );
check( 'one-time clear: a second run over Events\' sign-ups removes nothing', cic_events_v2_stale_keys( [ $k1, $k2 ], [ $k1, $k2 ], $tk ) === [] );
check( 'one-time clear: the Expo\'s Review Event is kept', cic_events_v2_keeps_rev( 'expo-12', [], [] ) && cic_events_v2_keeps_rev( ' EXPO-3 ', [], [] ) );
check( 'one-time clear: a calendar Review Event goes', ! cic_events_v2_keeps_rev( 'abc@calendars.illinois.edu', [ $k1 ], [ 1 ] ) && ! cic_events_v2_keeps_rev( '', [ $k1 ], [ 1 ] ) );
check( 'one-time clear: a Review Event tied to an existing Event is kept (its key, or event-<ID>)', cic_events_v2_keeps_rev( $k1, [ $k1 ], [ 1 ] ) && cic_events_v2_keeps_rev( 'event-1', [ $k1 ], [ 1 ] ) && ! cic_events_v2_keeps_rev( 'event-9', [ $k1 ], [ 1 ] ) && ! cic_events_v2_keeps_rev( $k2, [ $k1 ], [ 1 ] ) );
check( 'one-time clear: no delete without a list of what goes', strpos( $clr, 'DELETE FROM $su"' ) === false && strpos( $clr, "NOT LIKE 'expo-%'" ) === false && substr_count( $clr, 'IN ( \$in )' ) === 6 && strpos( $clr, 'cic_events_v2_stale_keys(' ) !== false && strpos( $clr, 'cic_events_v2_keeps_rev(' ) !== false );
$r7 = [ "'cic_events'", "'cic_ev_over'", "'cic_ev_photos'", "'cic_ev_map'", "'cic_ev_stale'", "'cic_ev_log'", "'cic_rev_rewrite'", "wp_clear_scheduled_hook( 'cic_ev_refresh' )", 'cic\\\\_ev\\\\_%', 'cic\\\\_evimg\\\\_%' ];
check( 'one-time clear: the options, cached copies and schedule R7 lists', ! array_filter( $r7, fn( $x ) => strpos( $clr, $x ) === false ) );
check( 'the e2e Event helper saves through the Details box\'s save', strpos( (string) file_get_contents( "$core/events/admin.php" ), 'cic_event_apply( (int) $post_id, $in );' ) !== false && strpos( (string) file_get_contents( "$ROOT/tests/e2e/mu-plugins/ci-e2e.php" ), 'cic_event_apply( $id, $cur )' ) !== false );

/* Events: fix round 1. A Portfolio Reviews Event is an ordinary Event and may use ordinary sign-up (spec 38); an Event that ended since the list was cached is not listed. */
check( 'row: a Portfolio Reviews Event with sign-up on offers sign-up', cic_event_row( [ 'type' => 'reviews' ] + $ev, $now, $tz )['signup'] === true && cic_event_row( [ 'type' => 'reviews' ] + $ev, $now, $tz )['page'] === 'reviews' );
check( 'sign-up no longer refuses a Portfolio Reviews Event', strpos( (string) file_get_contents( "$core/accounts/signups.php" ), 'Book or volunteer for this one on its own page.' ) === false );
lift( "$core/events/rules.php", 'cic_event_rows_live' );
$lr = cic_event_rows_live( [ [ 'id' => 'a', 'end' => $now + 1 ], [ 'id' => 'b', 'end' => $now - 1 ], [ 'id' => 'c' ], [ 'id' => 'd', 'end' => $now ], [ 'id' => 'e', 'end' => $now + 99 ] ], $now );
check( 'live rows: ended dropped, still on kept, order kept', array_column( $lr, 'id' ) === [ 'a', 'c', 'e' ] );
check( 'live rows: applied to the cached list before the filter', strpos( (string) file_get_contents( "$core/events.php" ), "apply_filters( 'cic_events_for_site', cic_event_rows_live( (array) \$out, time() ) )" ) !== false );

/* Events: the Event page and the lists in the theme (task 5). */
lift( "$theme/event-page.php", 'ci_event_html' );
$v = [ 'title' => 'A <script>alert(1)</script>', 'state' => 'past', 'when' => 'Tue, Mar 16 · 4–5 pm', 'on' => false, 'loc' => '<b>Room</b>', 'aud' => 'S', 'desc' => "One\n\n</script>Two", 'img' => 'https://x.test/a.svg', 'img_alt' => '', 'type' => 'workshops', 'crumbs' => [ [ 'Home', 'https://x.test/' ], [ 'Workshops', 'https://x.test/events/workshops/' ] ], 'link' => [ 'https://example.org/r', 'Register' ] ];
$h = ci_event_html( $v, '<p>free area</p>' );
check( 'event page: facts are text, never markup', strpos( $h, '<script>' ) === false && strpos( $h, '<b>Room</b>' ) === false && strpos( $h, '&lt;b&gt;Room' ) !== false );
check( 'event page: one h1, the notice, the paragraphs, the link, then the free area', substr_count( $h, '<h1' ) === 1 && strpos( $h, 'This event has passed.' ) !== false && substr_count( $h, '<p class="ev-desc">' ) === 2 && strpos( $h, 'href="https://example.org/r"' ) !== false && before( $h, 'ev-desc', '<p>free area</p>' ) );
check( 'event page: students-only says so; both says nothing', strpos( $h, 'For students' ) !== false && strpos( ci_event_html( [ 'aud' => 'SP', 'state' => 'published' ] + $v, '' ), 'For students' ) === false );
check( 'event page: no passed notice on an upcoming Event', strpos( ci_event_html( [ 'state' => 'published' ] + $v, '' ), 'This event has passed.' ) === false );
check( 'event page: breadcrumb ends in the title, not a link', strpos( $h, '<span aria-current="page">A &lt;script&gt;' ) !== false && strpos( $h, '>Workshops</a>' ) !== false );
check( 'event page: partners line; no link when none', strpos( ci_event_html( [ 'aud' => 'P' ] + $v, '' ), 'For partners' ) !== false && strpos( ci_event_html( [ 'link' => null ] + $v, '' ), 'example.org' ) === false );
$js = (string) file_get_contents( "$ROOT/careers-industry/assets/js/site.js" ) . file_get_contents( "$ROOT/careers-industry/assets/js/sections/events.js" );
check( 'the theme no longer links to the Webtools calendar', strpos( $js, 'calendars.illinois.edu' ) === false && strpos( $js, 'Full Illinois calendar' ) === false );
check( 'the lists link to the Event\'s own page, in the same tab', strpos( $js, 'CAL_URL' ) === false && strpos( $js, 'opens the Illinois calendar' ) === false );
$all = [];
foreach ( [ 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips', 'default' ] as $k ) {
	$f = "$ROOT/careers-industry/assets/img/events/$k.svg";
	$svg = is_file( $f ) ? (string) file_get_contents( $f ) : '';
	check( "default image $k: small SVG, 3:2, site colours, no text, no script", $svg !== '' && strlen( $svg ) < 3000 && strpos( $svg, 'viewBox="0 0 600 400"' ) !== false && strpos( $svg, '#13294b' ) !== false && strpos( $svg, '#ff5f05' ) !== false && ! preg_match( '/<text|<script|<image|href=/i', $svg ) );
	$all[] = md5( $svg );
}
check( 'default images are each different', count( array_unique( $all ) ) === 6 );
$bl = (string) file_get_contents( "$ROOT/careers-industry/inc/blocks.php" );
check( 'the page area hands an Event to ci_render_event, before any snapshot', preg_match( '/ci_event.*?ci_render_event/s', $bl ) && before( $bl, 'ci_render_event', 'ci_is_section_page( $post )' ) );
check( 'snapshots are only read for pages, never the Event', strpos( (string) file_get_contents( "$ROOT/careers-industry/inc/snapshot.php" ), "'ci_event'" ) !== false || before( $bl, 'ci_render_event', 'ci_render_view( [' ) );
check( 'the plugin asks the theme for default images; the theme answers', preg_match( "/add_filter\(\s*'cic_event_default_img'/", (string) file_get_contents( "$ROOT/careers-industry/inc/event-page.php" ) ) && strpos( (string) file_get_contents( "$ROOT/careers-industry/functions.php" ), "inc/event-page.php" ) !== false && strpos( (string) file_get_contents( "$core/events/store.php" ), 'function cic_event_view( int $id ): array' ) !== false );

/* Staff screens: All events. */
$adm = ''; foreach ( [ 'admin-menu.php', 'admin-help.php', 'events/admin.php', 'accounts/signups.php', 'accounts/admin.php', 'accounts/dashboard.php' ] as $f ) $adm .= file_get_contents( "$core/$f" );
check( 'staff screens: the All events tab exists and the calendar screen is gone', strpos( $adm, 'cic_events_admin_page' ) !== false && strpos( $adm, 'cic_ev_settings_page' ) === false );
$said = 'The site neither reads from nor sends to the university’s Webtools calendar'; // the Help says so, once (1.51.0)
check( 'the Help says once that the site neither reads from nor sends to the Webtools calendar', 1 === substr_count( (string) file_get_contents( "$core/admin-help.php" ), $said ) && 1 === substr_count( $adm, $said ) );
check( 'staff wording no longer mentions Webtools or the calendar screen', stripos( str_replace( $said, '', $adm ), 'webtools' ) === false && strpos( $adm, 'Calendar and event pages' ) === false && strpos( $adm, 'tab=calendar' ) === false && stripos( $adm, 'Illinois calendar' ) === false );
foreach ( [ 'accounts/admin.php', 'accounts/perms.php', 'admin-menu.php' ] as $f ) check( "$f no longer says events are on or for the calendar", ! preg_match( '/(on|for) the calendar/', (string) file_get_contents( "$core/$f" ) ) );
lift( "$core/events/admin.php", 'cic_event_signup_cell' );
lift( "$core/events/admin.php", 'cic_event_page_window' );
$w = cic_event_page_window( 1, 51 ); check( 'paging: first page with more', $w['page'] === 1 && $w['show'] === 50 && ! $w['has_prev'] && $w['has_next'] );
$w = cic_event_page_window( 2, 51 ); check( 'paging: middle page', $w['show'] === 50 && $w['has_prev'] && $w['has_next'] );
$w = cic_event_page_window( 3, 7 ); check( 'paging: last page', $w['show'] === 7 && $w['has_prev'] && ! $w['has_next'] );
$w = cic_event_page_window( 1, 50 ); check( 'paging: exactly 50 rows has no Next', $w['show'] === 50 && ! $w['has_prev'] && ! $w['has_next'] );
$w = cic_event_page_window( 0, 0 ); check( 'paging: empty and page 0', $w['page'] === 1 && $w['show'] === 0 && ! $w['has_prev'] && ! $w['has_next'] );
check( 'sign-ups cell: off shows a dash', cic_event_signup_cell( [ 'confirmed' => 3, 'waitlist' => 1 ], 10, false ) === '—' );
check( 'sign-ups cell: no limit', cic_event_signup_cell( [ 'confirmed' => 3, 'waitlist' => 0 ], 0, true ) === '3' );
check( 'sign-ups cell: with a limit', cic_event_signup_cell( [ 'confirmed' => 3, 'waitlist' => 0 ], 10, true ) === '3 / 10' );
check( 'sign-ups cell: with waiting', cic_event_signup_cell( [ 'confirmed' => 10, 'waitlist' => 2 ], 10, true ) === '10 / 10, +2 waiting' );
check( 'sign-ups cell: none yet', cic_event_signup_cell( [ 'confirmed' => 0, 'waitlist' => 0 ], 0, true ) === '0' );

/* Events: found by the end-to-end tests (task 7). */
$adm7 = (string) file_get_contents( "$core/events/admin.php" );
check( 'a refused save is kept on the Event until one goes through, and shown in the Details box', strpos( $adm7, 'update_post_meta( $post_id, \'_cic_ev_refused\', $out->get_error_message() );' ) !== false && strpos( $adm7, 'delete_post_meta( $post_id, \'_cic_ev_refused\' );' ) !== false && strpos( $adm7, 'get_post_meta( (int) $post->ID, \'_cic_ev_refused\', true )' ) !== false );
check( 'the block editor reads the Event again after the Details box saves, and shows a refusal', strpos( $adm7, "'enqueue_block_editor_assets'" ) !== false && strpos( $adm7, 'isSavingMetaBoxes()' ) !== false && strpos( $adm7, 'createErrorNotice' ) !== false && preg_match( "/register_rest_field\(\s*'ci_event',\s*'cic_refused'/", $adm7 ) === 1 );
/* Events: a refused save of an Event that is already Published keeps its page (final review 2, R1 narrowed). */
lift( "$core/events/admin.php", 'cic_event_refusal' );
$why = 'Give the event a date.';
check( 'refusal: a first publish goes back to Draft and says so', cic_event_refusal( 'publish', true, $why ) === [ 'draft' => true, 'message' => 'This Event was not published: ' . $why ] );
check( 'refusal: a scheduled Event goes back to Draft', cic_event_refusal( 'future', false, $why )['draft'] === true && cic_event_refusal( 'future', true, $why )['draft'] === true );
$kept = cic_event_refusal( 'publish', false, $why );
check( 'refusal: an Event already Published stays Published and says its page keeps its details', $kept['draft'] === false && strpos( $kept['message'], 'The Details were not saved: ' . $why ) === 0 && strpos( $kept['message'], 'still Published' ) !== false );
check( 'refusal: a Draft stays a Draft', cic_event_refusal( 'draft', false, $why ) === [ 'draft' => false, 'message' => 'The Details were not saved: ' . $why ] );
check( 'refusal: cic_event_apply asks cic_event_refusal and keeps the address in step on a kept Event', strpos( $adm7, 'cic_event_refusal( (string) $post->post_status, $first, $clean->get_error_message() )' ) !== false && preg_match( '/\$no\[\'draft\'\].*?else \{\s*cic_event_upkeep_slug\( \$post_id \);/s', $adm7 ) === 1 );
$st7 = (string) file_get_contents( "$core/events/store.php" );
check( 'refusal: becoming Published from Draft marks a first publish; leaving Published or a save that goes through clears it', strpos( $st7, "update_post_meta( (int) \$post->ID, '_cic_ev_first', 1 );" ) !== false && strpos( $st7, "delete_post_meta( (int) \$post->ID, '_cic_ev_first' );" ) !== false && strpos( $adm7, "delete_post_meta( \$post_id, '_cic_ev_first' );" ) !== false );

check( 'a restored Event gets back the state it had (spec 11a)', preg_match( '/\'wp_untrash_post_status\',\s*function \( \$status, \$id, \$previous \) \{\s*return \'ci_event\' === get_post_type\( \$id \)/', (string) file_get_contents( "$core/events/store.php" ) ) === 1 );

/* Events phase 2, task 1: the rules for changes, cancelling and the guards; sign-ups follow an Event's start. */
foreach ( [ 'cic_event_change_mails', 'cic_event_guard', 'cic_event_can_restore', 'cic_event_signup_open' ] as $fn ) lift( "$core/events/rules.php", $fn );
$f0 = [ 'start' => $t( '2027-03-16 16:00' ), 'end' => $t( '2027-03-16 17:00' ), 'allday' => false, 'loc' => 'Room 1' ];
check( 'change mails: the start moved', cic_event_change_mails( $f0, [ 'start' => $f0['start'] + 1800 ] + $f0, 'published' ) === true );
check( 'change mails: the end moved', cic_event_change_mails( $f0, [ 'end' => $f0['end'] + 1800 ] + $f0, 'published' ) === true );
check( 'change mails: all day flipped', cic_event_change_mails( $f0, [ 'allday' => true ] + $f0, 'published' ) === true );
check( 'change mails: the same place with other spacing is no change', cic_event_change_mails( $f0, [ 'loc' => ' Room 1 ' ] + $f0, 'published' ) === false );
check( 'change mails: another place', cic_event_change_mails( $f0, [ 'loc' => 'Room 2' ] + $f0, 'published' ) === true );
check( 'change mails: nothing differs', cic_event_change_mails( $f0, $f0, 'published' ) === false );
foreach ( [ 'draft', 'past', 'cancelled' ] as $st ) check( "change mails: a $st Event emails nobody", ! cic_event_change_mails( $f0, [ 'start' => $f0['start'] + 1800, 'loc' => 'Room 2', 'allday' => true ] + $f0, $st ) );
check( 'guard: nobody signed up lets it leave Published', cic_event_guard( 'published', 0 ) === '' );
check( 'guard: one person', cic_event_guard( 'published', 1 ) === '1 person is signed up for this Event. Cancel it instead, so they are told.' );
check( 'guard: three people', cic_event_guard( 'published', 3 ) === '3 people are signed up for this Event. Cancel it instead, so they are told.' );
foreach ( [ 'past', 'cancelled', 'draft' ] as $st ) check( "guard: a $st Event may change status", cic_event_guard( $st, 3 ) === '' );
check( 'restore: Cancelled and nobody emailed', cic_event_can_restore( true, 0 ) === true );
check( 'restore: people were emailed', cic_event_can_restore( true, 2 ) === false );
check( 'restore: not Cancelled', cic_event_can_restore( false, 0 ) === false );
check( 'sign-up open: Published, on, in the future', cic_event_signup_open( 'published', true, $now + 60, $now ) === true );
check( 'sign-up open: not once it starts', cic_event_signup_open( 'published', true, $now, $now ) === false && cic_event_signup_open( 'published', true, $now - 60, $now ) === false );
check( 'sign-up open: not with sign-up off', cic_event_signup_open( 'published', false, $now + 60, $now ) === false );
foreach ( [ 'cancelled', 'past', 'draft' ] as $st ) check( "sign-up open: not for a $st Event", cic_event_signup_open( $st, true, $now + 60, $now ) === false );
check( 'event state: a Published Event still to come that is Cancelled is cancelled', cic_event_state( 'publish', $now + 3600, $now, true ) === 'cancelled' );

$st1 = (string) file_get_contents( "$core/events/store.php" );
preg_match( '/^function cic_events_query\(.*?^}/ms', $st1, $q1 );
$q1 = $q1[0] ?? '';
check( 'query: a cancelled view of Published Events holding cic_ev_cancelled', (bool) preg_match( "/'cancelled' === \\\$state.*?'key'\s*=>\s*'cic_ev_cancelled',\s*'compare'\s*=>\s*'EXISTS'/s", $q1 ) );
check( 'query: upcoming and past leave Cancelled Events out', substr_count( $q1, "'compare' => 'NOT EXISTS'" ) === 1 && (bool) preg_match( "/in_array\( \\\$state, \[ 'upcoming', 'past' \], true \)/", $q1 ) );
check( 'facts: cancelled and cancel_mailed, 0 when absent', strpos( $st1, "'cancelled'     => (int) \$get( 'cancelled', 0 )," ) !== false && strpos( $st1, "'cancel_mailed' => (int) \$get( 'cancel_mailed', 0 )," ) !== false );
preg_match( '/^function cic_event_view\(.*?^}/ms', $st1, $v1 );
$v1 = $v1[0] ?? '';
check( 'view: the state knows Cancelled, and sign-up is offered only when open', strpos( $v1, "\$facts['end'], \$now, (bool) \$facts['cancelled'] )" ) !== false && strpos( $v1, 'cic_event_signup_open( $state, $facts[\'signup\'], $facts[\'start\'], $now )' ) !== false && strpos( $v1, "'signup'  => \$signup," ) !== false );
check( 'site list: Cancelled Events are left out', (bool) preg_match( "/\\\$facts\['start'\] <= 0 \|\| \\\$facts\['cancelled'\]/", (string) file_get_contents( "$core/events.php" ) ) );

/* The sign-up table, against an in-memory table that keeps the unique key (event_key, event_ts, user_id). */
if ( ! function_exists( 'cic_acct_tables' ) ) { function cic_acct_tables() { return [ 'signups' => 'wp_cic_signups' ]; } }
foreach ( [ 'cic_signup_get', 'cic_signup_live', 'cic_signup_move', 'cic_signup_move_locked' ] as $fn ) lift( "$core/accounts/signups.php", $fn );
lift( "$core/events/store.php", 'cic_event_people' );
lift( "$core/events.php", 'cic_ev_site_bust' );
$GLOBALS['wpdb'] = new class {
	public $prefix = 'wp_'; public $rows = []; public $id = 0; public $held = []; public $locks = []; public $bad = []; public $need = 0;
	public $fail = ''; public $txn = null; public $log = []; // $fail: a write whose SQL holds this text fails, as a database error would
	function suppress_errors( $s = true ) { return false; }
	function prepare( $q, ...$a ) { return [ $q, $a ]; }
	function add( $key, $ts, $uid, $status, $more = [] ) { $this->rows[ ++$this->id ] = (object) ( [ 'id' => $this->id, 'event_key' => $key, 'event_ts' => $ts, 'user_id' => $uid, 'status' => $status, 'event_title' => 'Old', 'event_when' => 'Old when', 'event_loc' => 'Old loc', 'reminded' => 1, 'checked_in' => null, 'updated' => '' ] + $more ); return $this->id; }
	function where( $f ) { return array_values( array_filter( $this->rows, $f ) ); }
	function copy_rows() { return array_map( fn( $r ) => clone $r, $this->rows ); }
	function get_var( $q ) {
		if ( strpos( $q[0], 'GET_LOCK' ) !== false ) { $this->locks[] = $q[1][0]; if ( isset( $this->held[ $q[1][0] ] ) ) return '0'; $this->held[ $q[1][0] ] = 1; return '1'; }
		if ( strpos( $q[0], "COUNT(*)" ) !== false && strpos( $q[0], "status IN ('confirmed','waitlist')" ) !== false ) return (string) count( $this->where( fn( $r ) => $r->event_key === $q[1][0] && in_array( $r->status, [ 'confirmed', 'waitlist' ], true ) ) );
		if ( preg_match( '/^SELECT COUNT\(\*\) FROM \S+ WHERE event_key = %s AND event_ts = %d$/', $q[0] ) ) return (string) count( $this->where( fn( $r ) => $r->event_key === $q[1][0] && (int) $r->event_ts === (int) $q[1][1] ) );
		$this->bad[] = $q[0]; return null;
	}
	function wrote( $sql ) {
		if ( count( $this->held ) < $this->need ) $this->bad[] = 'write without the locks';
		if ( null === $this->txn ) $this->bad[] = 'write outside a transaction';
		return '' === $this->fail || strpos( $sql, $this->fail ) === false;
	}
	function query( $q ) {
		if ( is_string( $q ) && in_array( $q, [ 'START TRANSACTION', 'COMMIT', 'ROLLBACK' ], true ) ) {
			$this->log[] = $q;
			if ( 'START TRANSACTION' === $q ) { $this->txn = $this->copy_rows(); return true; }
			if ( '' !== $this->fail && strpos( $q, $this->fail ) !== false ) return false;
			if ( 'ROLLBACK' === $q && null !== $this->txn ) $this->rows = $this->txn;
			$this->txn = null; return true;
		}
		if ( is_array( $q ) && strpos( $q[0], 'RELEASE_LOCK' ) !== false ) { unset( $this->held[ $q[1][0] ] ); return; }
		$sets = [
			'/^UPDATE \S+ SET event_ts = %d, updated = %s WHERE event_key = %s AND event_ts = %d$/' => fn( $a ) => [ fn( $r ) => $r->event_key === $a[2] && (int) $r->event_ts === (int) $a[3], [ 'event_ts' => $a[0], 'updated' => $a[1] ] ],
			'/^UPDATE \S+ SET event_title = %s, event_when = %s, event_loc = %s, updated = %s WHERE event_key = %s AND event_ts = %d$/' => fn( $a ) => [ fn( $r ) => $r->event_key === $a[4] && (int) $r->event_ts === (int) $a[5], [ 'event_title' => $a[0], 'event_when' => $a[1], 'event_loc' => $a[2], 'updated' => $a[3] ] ],
			"/^UPDATE \\S+ SET reminded = 0 WHERE event_key = %s AND event_ts = %d AND status IN \\('confirmed','waitlist'\\)$/" => fn( $a ) => [ fn( $r ) => $r->event_key === $a[0] && (int) $r->event_ts === (int) $a[1] && in_array( $r->status, [ 'confirmed', 'waitlist' ], true ), [ 'reminded' => 0 ] ],
		];
		foreach ( $sets as $re => $mk ) {
			if ( ! is_array( $q ) || ! preg_match( $re, $q[0] ) ) continue;
			if ( ! $this->wrote( $q[0] ) ) return false;
			[ $match, $set ] = $mk( $q[1] ); $before = $this->copy_rows(); $n = 0;
			foreach ( $this->rows as $r ) if ( $match( $r ) ) { foreach ( $set as $k => $v ) $r->$k = $v; $n++; }
			if ( ! $this->unique_ok() ) { $this->rows = $before; $this->bad[] = 'duplicate entry'; return false; } // one statement is all or nothing
			return $n;
		}
		$this->bad[] = $q; return false;
	}
	function get_row( $q ) { $w = $this->where( fn( $r ) => $r->event_key === $q[1][0] && (int) $r->event_ts === (int) $q[1][1] && (int) $r->user_id === (int) $q[1][2] ); return $w ? clone $w[0] : null; }
	function get_results( $q ) {
		if ( preg_match( '/^SELECT \* FROM \S+ WHERE event_key = %s AND event_ts = %d ORDER BY id ASC$/', $q[0] ) ) return array_map( fn( $r ) => clone $r, $this->where( fn( $r ) => $r->event_key === $q[1][0] && (int) $r->event_ts === (int) $q[1][1] ) );
		$this->bad[] = $q[0]; return [];
	}
	function unique_ok() { $seen = []; foreach ( $this->rows as $r ) { $k = $r->event_key . '|' . $r->event_ts . '|' . $r->user_id; if ( isset( $seen[ $k ] ) ) return false; $seen[ $k ] = 1; } return true; }
	function update( $t, $set, $w ) { $this->bad[] = 'a row-by-row update'; return false; }
	function delete( $t, $w ) { if ( ! $this->wrote( 'DELETE' ) ) return false; if ( array_keys( $w ) !== [ 'id' ] ) { $this->bad[] = 'delete ' . json_encode( $w ); return false; } unset( $this->rows[ $w['id'] ] ); return 1; }
};
$db = $GLOBALS['wpdb'];
$ka = md5( 'ci_event:41' ); $kb = md5( 'ci_event:42' );
$t1 = $t( '2027-04-06 16:00' ); $t2 = $t( '2027-04-07 16:00' ); $t0 = $t( '2027-04-07 10:00' );
$db->add( $ka, $t1, 1, 'confirmed' ); $db->add( $ka, $t1, 2, 'waitlist' ); $db->add( $ka, $t1, 3, 'cancelled' );
$db->add( $ka, $t( '2026-01-01 10:00' ), 4, 'confirmed' ); $db->add( $kb, $t1, 5, 'confirmed' );
check( 'live sign-ups: confirmed and waitlist of the key, at any start', cic_signup_live( $ka ) === 3 && cic_signup_live( $kb ) === 1 && cic_signup_live( md5( 'none' ) ) === 0 );
if ( ! function_exists( 'cic_event_rev' ) ) { function cic_event_rev( int $id ): ?array { return $GLOBALS['__rev'][ $id ] ?? null; } } // stand-ins: an Event's Review Event and B4's people of it
if ( ! function_exists( 'cic_event_rev_counts' ) ) { function cic_event_rev_counts( string $rev_id ): array { return [ 'people' => $GLOBALS['__rev_people'][ $rev_id ] ?? 0 ]; } }
check( 'people of an Event: its live sign-ups', cic_event_people( 41 ) === 3 && cic_event_people( 42 ) === 1 );
$GLOBALS['__rev'][42] = [ 'id' => 'k42' ]; $GLOBALS['__rev_people']['k42'] = 4;
check( 'people of an Event: plus B4\'s people of its Review Event', cic_event_people( 42 ) === 5 && cic_event_people( 41 ) === 3 );
unset( $GLOBALS['__rev'][42] );
$GLOBALS['__tr']['cic_ev_site'] = [ 'cached' ];
$copy = [ 'title' => 'New title', 'when' => 'Wednesday, April 7 · 4–5 pm', 'loc' => 'Room 2' ];
$db->need = 2; $db->locks = [];
$moved = cic_signup_move( $ka, $t1, $t2, $copy, true );
$at = fn( $k, $ts ) => $db->where( fn( $r ) => $r->event_key === $k && (int) $r->event_ts === $ts );
check( 'move: every row at the old start moves, whatever its status', $moved === 3 && count( $at( $ka, $t1 ) ) === 0 && array_column( $at( $ka, $t2 ), 'status' ) === [ 'confirmed', 'waitlist', 'cancelled' ] );
check( 'move: the copies are refreshed and live rows re-armed', ! array_filter( $at( $ka, $t2 ), fn( $r ) => $r->event_title !== 'New title' || $r->event_when !== $copy['when'] || $r->event_loc !== 'Room 2' ) && array_column( $at( $ka, $t2 ), 'reminded' ) === [ 0, 0, 1 ] );
check( 'move: another Event\'s rows and other starts are untouched', $at( $kb, $t1 )[0]->event_title === 'Old' && count( $at( $ka, $t( '2026-01-01 10:00' ) ) ) === 1 );
check( 'move: takes both sign-up locks, earlier start first, and lets them go', $db->locks === [ cic_lock_name( 'signup_' . md5( $ka . '|' . $t1 ) ), cic_lock_name( 'signup_' . md5( $ka . '|' . $t2 ) ) ] && ! $db->held );
check( 'move: the list cache is cleared, so no sign-up arrives for the old start', ! isset( $GLOBALS['__tr']['cic_ev_site'] ) );
$db->locks = [];
$moved = cic_signup_move( $ka, $t2, $t0, $copy, false );
check( 'move: to an earlier start, locks in ascending order (the new one first)', $moved === 3 && $db->locks === [ cic_lock_name( 'signup_' . md5( $ka . '|' . $t0 ) ), cic_lock_name( 'signup_' . md5( $ka . '|' . $t2 ) ) ] );
check( 'move: without re-arming, reminded is kept', array_column( $at( $ka, $t0 ), 'reminded' ) === [ 0, 0, 1 ] );
$db->need = 1; $db->locks = [];
$copy2 = [ 'title' => 'Newer', 'when' => 'x', 'loc' => '' ];
$moved = cic_signup_move( $ka, $t0, $t0, $copy2, false );
check( 'move to the same start only refreshes the copies, under one lock', $moved === 3 && count( $at( $ka, $t0 ) ) === 3 && ! array_filter( $at( $ka, $t0 ), fn( $r ) => $r->event_title !== 'Newer' ) && count( $db->locks ) === 1 );
// Moved back and forth while people re-signed: rows already at the new start for the same person.
$kc = md5( 'ci_event:43' );
$a1 = $db->add( $kc, $t1, 10, 'confirmed' ); $b1 = $db->add( $kc, $t2, 10, 'cancelled' ); // live at old, left at new: keep the live one
$a2 = $db->add( $kc, $t1, 11, 'cancelled' ); $b2 = $db->add( $kc, $t2, 11, 'waitlist' );  // left at old, live at new: keep the live one
$a3 = $db->add( $kc, $t1, 12, 'confirmed' ); $b3 = $db->add( $kc, $t2, 12, 'confirmed' ); // live at both: one row stays
$a4 = $db->add( $kc, $t1, 13, 'cancelled' ); $b4 = $db->add( $kc, $t2, 13, 'cancelled' ); // left at both: one row stays
$db->need = 2;
$moved = cic_signup_move( $kc, $t1, $t2, $copy, true );
$got = []; foreach ( $at( $kc, $t2 ) as $r ) $got[ $r->user_id ] = $r->status;
ksort( $got );
check( 'move: a person with a row at both starts keeps one row, the live one', $got === [ 10 => 'confirmed', 11 => 'waitlist', 12 => 'confirmed', 13 => 'cancelled' ] && count( $at( $kc, $t1 ) ) === 0 && isset( $db->rows[ $a1 ] ) && isset( $db->rows[ $b2 ] ) );
check( 'move: the unique key never fails, every write under the locks', $db->unique_ok() && ! $db->bad && $moved === 8 );
$db->held[ cic_lock_name( 'signup_' . md5( $kc . '|' . $t2 ) ) ] = 1; // a sign-up for the later start holds its lock
$db->locks = []; $before = serialize( $db->rows );
$moved = cic_signup_move( $kc, $t2, $t0, $copy, true );
check( 'move: when a lock cannot be had nothing is written, the lock taken is let go, and it says so (-1)', $moved === -1 && serialize( $db->rows ) === $before && count( $db->locks ) === 2 && array_keys( $db->held ) === [ cic_lock_name( 'signup_' . md5( $kc . '|' . $t2 ) ) ] );
check( 'move: in one transaction, committed', ! in_array( 'ROLLBACK', $db->log, true ) && count( array_keys( $db->log, 'START TRANSACTION', true ) ) === 4 && count( array_keys( $db->log, 'COMMIT', true ) ) === 4 );
$db->held = [];
// A database error at any write: nothing is left half-moved, the caller is told (-1), the locks go and the cache stays.
$kd = md5( 'ci_event:44' );
$db->add( $kd, $t1, 20, 'confirmed' ); $db->add( $kd, $t1, 21, 'waitlist' ); $db->add( $kd, $t1, 22, 'cancelled' ); $db->add( $kd, $t2, 22, 'confirmed' );
foreach ( [ 'DELETE', 'SET event_ts', 'SET event_title', 'SET reminded', 'COMMIT' ] as $at_fail ) {
	$db->fail = $at_fail; $db->log = []; $db->bad = []; $before = serialize( $db->rows ); $GLOBALS['__tr']['cic_ev_site'] = [ 'cached' ];
	$moved = cic_signup_move( $kd, $t1, $t2, $copy, true );
	check( "move: a failed write ($at_fail) is undone and says so", $moved === -1 && serialize( $db->rows ) === $before && end( $db->log ) === 'ROLLBACK' && ! $db->held && isset( $GLOBALS['__tr']['cic_ev_site'] ) && ! $db->bad );
}
$db->fail = '';
$moved = cic_signup_move( $kd, $t1, $t2, $copy, true );
check( 'move: the same move goes through once the database is well', $moved === 4 && count( $at( $kd, $t1 ) ) === 0 && count( $at( $kd, $t2 ) ) === 3 && ! $db->bad );

/* Events phase 2, task 2: a change of time or place moves the sign-ups and emails them; a refused save keeps what was typed. */
$lc = "$core/events/lifecycle.php";
foreach ( [ 'cic_event_change_notice', 'cic_event_move_plan', 'cic_event_signup_copy' ] as $fn ) lift( $lc, $fn );
lift( "$core/events.php", 'cic_ev_tz' );
lift( "$core/events/rules.php", 'cic_event_row' );
lift( "$core/accounts/signups.php", 'cic_signup_when' );
check( 'change notice: nobody signed up says nothing', cic_event_change_notice( 0 ) === '' );
check( 'change notice: one person', cic_event_change_notice( 1 ) === '1 person is signed up and will be emailed about a change of time or place.' );
check( 'change notice: four people', cic_event_change_notice( 4 ) === '4 people are signed up and will be emailed about a change of time or place.' );
$p0 = [ 'start' => $t( '2027-03-16 16:00' ), 'end' => $t( '2027-03-16 17:00' ), 'allday' => false, 'loc' => 'Room 1' ];
$plan = fn( $new, $retitled = false, $pub = true ) => cic_event_move_plan( $p0, $new + $p0, $retitled, $pub, $tz );
check( 'move plan: a Published Event saved unchanged still refreshes the copies, on the same start, no re-arm', $plan( [] ) === [ 'move' => true, 'rearm' => false ] );
check( 'move plan: a later time the same day moves without re-arming the reminder (P3)', $plan( [ 'start' => $p0['start'] + 3600, 'end' => $p0['end'] + 3600 ] ) === [ 'move' => true, 'rearm' => false ] );
check( 'move plan: another day re-arms the reminder (P3)', $plan( [ 'start' => $p0['start'] + DAY_IN_SECONDS, 'end' => $p0['end'] + DAY_IN_SECONDS ] ) === [ 'move' => true, 'rearm' => true ] );
check( 'move plan: a Chicago date change near midnight re-arms (the date is Chicago\'s, not UTC\'s)', cic_event_move_plan( [ 'start' => $t( '2027-03-16 23:00' ) ] + $p0, [ 'start' => $t( '2027-03-17 00:30' ) ] + $p0, false, true, $tz )['rearm'] === true && cic_event_move_plan( [ 'start' => $t( '2027-03-16 18:00' ) ] + $p0, [ 'start' => $t( '2027-03-16 20:00' ) ] + $p0, false, true, $tz )['rearm'] === false );
check( 'move plan: a Draft whose copies say nothing new is left alone', $plan( [], false, false ) === [ 'move' => false, 'rearm' => false ] );
check( 'move plan: a Draft or Past Event still moves its rows when its start moves, and refreshes them when its title or place changes', $plan( [ 'start' => $p0['start'] + DAY_IN_SECONDS ], false, false )['move'] && $plan( [], true, false )['move'] && $plan( [ 'loc' => 'Room 2' ], false, false )['move'] );
check( 'move plan: without a start before and after there is nothing to move', cic_event_move_plan( [ 'start' => 0 ] + $p0, $p0, true, true, $tz )['move'] === false && cic_event_move_plan( $p0, [ 'start' => 0, 'end' => 0 ] + $p0, true, false, $tz )['move'] === false );
$cp = cic_event_signup_copy( 'Portfolio Night', [ 'start' => $t( '2027-03-16 18:00' ), 'end' => $t( '2027-03-16 20:00' ), 'allday' => false, 'loc' => 'Art + Design 140' ], $t( '2027-03-10 12:00' ), $tz );
check( 'sign-up copy: the title, the when a sign-up stores, and the place', $cp === [ 'title' => 'Portfolio Night', 'when' => 'Tuesday, March 16 · 6–8 pm', 'loc' => 'Art + Design 140' ] );

// the email: defined next to the other four, every placeholder described and sampled
foreach ( [ 'cic_email_def', 'cic_email_defs', 'cic_email_block' ] as $fn ) lift( "$core/emails.php", $fn );
// Edited wording keeps a percent-encoded character in a link (WordPress's cleaners remove "%" and two hex digits)
lift( "$core/emails.php", 'cic_email_clean' );
check( 'email edit: a link\'s %20 and %40 survive the cleaning, tags do not, and a stray \x01 is not turned into %', 'See [it](https://x.test/a%20b?to=a%40b.test) now' === cic_email_clean( "See [it](https://x.test/a%20b?to=a%40b.test) <b>now" ) && "a%2F\nb" === cic_email_clean( "a%2F\nb", true ) && 'ab' === cic_email_clean( "a\x01b" ) );
$em7 = (string) file_get_contents( "$core/emails.php" );
check( 'email edit: the form and cic_email_save clean with cic_email_clean, not WordPress\'s cleaners directly', 2 === substr_count( $em7, 'cic_email_clean( wp_unslash( $_POST[' ) && false !== strpos( fn_body( "$core/emails.php", 'cic_email_save' ), 'cic_email_clean( $body, true )' ) && 2 === substr_count( $em7, 'sanitize_text_field( $s )' ) + substr_count( $em7, 'sanitize_textarea_field( $s )' ) && false === strpos( $em7, "sanitize_textarea_field( wp_unslash( \$_POST['cic_email_body']" ) );
$ep7b = fn_body( "$core/emails.php", 'cic_email_edit_page' );
check( 'email edit: "not saved yet" shows only when the form holds this email\'s draft; a draft that is gone says so', false !== strpos( $ep7b, "if ( \$drafted && in_array( \$msg, [ 'draft', 'sent' ], true ) && ! \$err ) {" ) && before( $ep7b, '[ , $sub, $body, $err ] = $draft;', '$drafted                = true;' ) && false !== strpos( $ep7b, "} elseif ( ! \$drafted && 'draft' === \$msg ) {" ) );
check( 'email edit: a placeholder goes where the cursor is, the very start included (only a box never used falls back to the end)', false !== strpos( $ep7b, 's=used?ta.selectionStart:ta.value.length' ) && false === strpos( $ep7b, 'ta.selectionStart||' ) );
foreach ( fn_calls( "$core/accounts/signups.php", 'cic_email_def' ) as [ , $call ] ) eval( 'cic_email_def' . $call . ';' );
$ed = cic_email_defs()['event_changed'] ?? [];
$ev_vars = [ 'first', 'event', 'event_title', 'event_when', 'event_loc', 'old_when', 'old_loc', 'signups_url' ];
check( 'email event_changed: in Events, subject Changed: {event_title}', ( $ed['group'] ?? '' ) === 'Events' && ( $ed['subject'] ?? '' ) === 'Changed: {event_title}' );
check( 'email event_changed: every placeholder has a description and a sample', array_keys( $ed['vars'] ?? [] ) === $ev_vars && array_keys( $ed['sample'] ?? [] ) === $ev_vars && ! in_array( '', array_map( 'strval', $ed['vars'] ), true ) && ! in_array( '', array_map( 'strval', $ed['sample'] ), true ) );
$body = (string) ( $ed['body'] ?? '' );
check( 'email event_changed: the new details, then Before: {old_when} and the old place, then the sign-ups link', ( $a = strpos( $body, "\n\n{event}\n\n" ) ) !== false && before( $body, "\n\n{event}\n\n", 'Before: {old_when}' ) && before( $body, 'Before: {old_when}', '{old_loc}' ) && before( $body, '{old_loc}', '({signups_url})' ) );
check( 'email: the four sign-up emails are still there', count( array_intersect( [ 'event_confirmed', 'event_waitlist', 'event_promoted', 'event_reminder' ], array_keys( cic_email_defs() ) ) ) === 4 );
if ( ! function_exists( 'get_userdata' ) ) { function get_userdata( $id ) { return $GLOBALS['__users'][ $id ] ?? false; } }
lift( "$core/accounts/signin.php", 'cic_account_url' );
lift( "$core/accounts/signups.php", 'cic_signup_mail_args' );
$GLOBALS['__users'][7] = (object) [ 'user_email' => 'ada@example.com', 'first_name' => 'Ada', 'display_name' => 'Ada L' ];
$mrow = [ 'event_title' => 'Portfolio Night', 'event_when' => 'Tuesday, March 16 · 6–8 pm', 'event_loc' => 'Art + Design 140' ];
$m = cic_signup_mail_args( 7, $mrow, 'changed', 0, [ 'old_when' => 'Monday, March 15 · 6–8 pm', 'old_loc' => 'Room 1' ] );
check( 'mail args: event_changed to the person, with the old time and place passed through', $m[0] === 'event_changed' && $m[1] === 'ada@example.com' && $m[2]['old_when'] === 'Monday, March 15 · 6–8 pm' && $m[2]['old_loc'] === 'Room 1' && $m[2]['event_when'] === 'Tuesday, March 16 · 6–8 pm' && $m[2]['first'] === 'Ada' );
check( 'mail args: without extras the vars are as before', array_keys( cic_signup_mail_args( 7, $mrow, 'reminder' )[2] ) === [ 'first', 'position', 'event', 'event_title', 'event_when', 'event_loc', 'signups_url' ] );
check( 'mail args: no such account, no email', cic_signup_mail_args( 99, $mrow, 'changed', 0, [ 'old_when' => 'x' ] ) === null );

// P10: the reminder checks the Event
lift( "$core/accounts/signups.php", 'cic_signup_reminder_wanted' );
check( 'reminder: a Published Event that is not Cancelled', cic_signup_reminder_wanted( false, 'publish', false, true ) === true );
check( 'reminder: not for a Cancelled Event', cic_signup_reminder_wanted( false, 'publish', true, true ) === false );
foreach ( [ 'draft', 'pending', 'private', 'future', '' ] as $st ) check( "reminder: not for an Event that is \"$st\"", cic_signup_reminder_wanted( false, $st, false, true ) === false );
check( 'reminder: the test event is untouched', cic_signup_reminder_wanted( true, '', false, false ) === true );
check( 'reminder: not for a row at a start its Event no longer has (I2)', cic_signup_reminder_wanted( false, 'publish', false, false ) === false );
$su2 = (string) file_get_contents( "$core/accounts/signups.php" );
preg_match( '/^function cic_signup_queue_reminders\(.*?^}/ms', $su2, $qr );
check( 'reminder: the daily run asks cic_signup_reminder_wanted for each row, with whether it is at its Event\'s start, before queueing', ( $qa = strpos( $qr[0] ?? '', 'cic_signup_reminder_wanted(' ) ) !== false && before( $qr[0], 'cic_signup_reminder_wanted(', 'cic_email_queue(' ) && strpos( $qr[0], '(int) $r->event_ts === ' ) !== false );

// I1: a Past Event with live sign-ups is not given a date still to come
lift( "$core/events/rules.php", 'cic_event_redate_refusal' );
$i1 = 'This Event has passed and people were signed up for it. Make a new Event for the new date.';
check( 'redate: a Past Event with a live sign-up given a date to come is refused', cic_event_redate_refusal( $now - 60, $now + DAY_IN_SECONDS, $now, 1 ) === $i1 );
check( 'redate: an Event that ends exactly now has passed', cic_event_redate_refusal( $now, $now + 60, $now, 2 ) === $i1 );
check( 'redate: with nobody live it may be re-dated', cic_event_redate_refusal( $now - 60, $now + DAY_IN_SECONDS, $now, 0 ) === '' );
check( 'redate: a Past Event changed on its own past day is not refused', cic_event_redate_refusal( $now - 3600, $now - 60, $now, 3 ) === '' );
check( 'redate: an Event still to come may move', cic_event_redate_refusal( $now + 60, $now + DAY_IN_SECONDS, $now, 3 ) === '' );
check( 'redate: an Event with no date yet is not Past', cic_event_redate_refusal( 0, $now + DAY_IN_SECONDS, $now, 3 ) === '' );
// phase 3 final review I1: a Past Event's Reviewers and Review Sessions (any, past or future) count too, in their own words
$i1r = 'This Event has passed and has Reviewers or Review Sessions. Make a new Event for the new date.';
check( 'redate: a Past Event with a Reviewer or a Review Session given a date to come is refused', cic_event_redate_refusal( $now - 60, $now + DAY_IN_SECONDS, $now, 0, 1 ) === $i1r && cic_event_redate_refusal( $now - 60, $now + DAY_IN_SECONDS, $now, 0, 5 ) === $i1r );
check( 'redate: a Past Event whose Review Event has nobody may be re-dated', cic_event_redate_refusal( $now - 60, $now + DAY_IN_SECONDS, $now, 0, 0 ) === '' );
check( 'redate: a Past Event with Review Sessions changed on its own past day, or one still to come, is not refused', cic_event_redate_refusal( $now - 3600, $now - 60, $now, 0, 2 ) === '' && cic_event_redate_refusal( $now + 60, $now + DAY_IN_SECONDS, $now, 0, 2 ) === '' );
$adm1 = (string) file_get_contents( "$core/events/admin.php" );
preg_match( '/^function cic_event_apply\(.*?^}/ms', $adm1, $ap1 );
check( 'redate: cic_event_apply asks before it saves, through the refusal path', ( $ra = strpos( $ap1[0] ?? '', 'cic_event_redate_refusal(' ) ) !== false && before( $ap1[0], 'cic_event_redate_refusal(', 'cic_event_save_facts(' ) && before( $ap1[0], 'cic_event_redate_refusal(', 'cic_event_refusal(' ) );
check( 'redate: cic_event_apply counts the Review Event\'s Reviewers and Review Sessions, all of them (I1)', strpos( $ap1[0] ?? '', "cic_event_redate_refusal( \$old['end'], (int) \$clean['end'], \$now, \$live(), \$rev_n['reviewers'] + \$rev_n['sessions'] )" ) !== false && 1 === preg_match( "/\\\$rev_n\\s+= \\\$rev \\? cic_event_rev_counts\\( \\(string\\) \\\$rev\\['id'\\] \\) : \\[/", $ap1[0] ?? '' ) );

// I2: a sign-up is decided from the Event itself, not from the cached list
lift( "$core/events/rules.php", 'cic_event_signup_refusal' );
check( 'sign-up refusal: open', cic_event_signup_refusal( 'published', true, $now + 60, $now + 60, $now ) === '' );
check( 'sign-up refusal: a start the Event no longer has', cic_event_signup_refusal( 'published', true, $now + 120, $now + 60, $now ) === 'closed' );
foreach ( [ 'cancelled', 'draft', 'past' ] as $st ) check( "sign-up refusal: a $st Event", cic_event_signup_refusal( $st, true, $now + 60, $now + 60, $now ) === 'closed' );
check( 'sign-up refusal: started', cic_event_signup_refusal( 'published', true, $now - 60, $now - 60, $now ) === 'started' );
check( 'sign-up refusal: sign-up off', cic_event_signup_refusal( 'published', false, $now + 60, $now + 60, $now ) === 'off' );
foreach ( [ [ 'published', true, 60 ], [ 'published', false, 60 ], [ 'published', true, -60 ], [ 'cancelled', true, 60 ], [ 'past', true, 60 ] ] as [ $st, $on, $d ] ) {
	check( "sign-up refusal agrees with cic_event_signup_open ($st, " . ( $on ? 'on' : 'off' ) . ", $d)", ( '' === cic_event_signup_refusal( $st, $on, $now + $d, $now + $d, $now ) ) === cic_event_signup_open( $st, $on, $now + $d, $now ) );
}
preg_match( '/^function cic_signup_open_copy\(.*?^}/ms', $su2, $oc );
preg_match( '/^function cic_signup_add_locked\(.*?^}/ms', $su2, $al );
check( 'sign-up: an Event\'s key is read from the Event, the test event from its list', strpos( $oc[0] ?? '', 'cic_event_by_key(' ) !== false && strpos( $oc[0], 'cic_event_signup_refusal(' ) !== false && strpos( $oc[0], 'cic_test_event_key() === $key' ) !== false );
check( 'sign-up: decided under the lock, before anything is written', ( $oa = strpos( $al[0] ?? '', 'cic_signup_open_copy(' ) ) !== false && before( $al[0], 'cic_signup_open_copy(', '$wpdb->insert(' ) && strpos( $al[0], 'cic_signup_event(' ) === false );

// P12: a refused save keeps what was typed
lift( "$core/events/admin.php", 'cic_event_form_typed' );
$ff = [ 'allday' => false, 'loc' => 'Room 1', 'desc' => 'Old', 'type' => 'workshops', 'aud' => 'SP', 'signup' => true, 'cap' => 10, 'link' => '', 'link_label' => 'More information' ] + $p0;
$typed = [ 'date' => '2027-03-20', 'end_date' => '', 'from' => '09:00', 'to' => '', 'loc' => 'Room 9 <b>', 'desc' => 'New', 'type' => 'speakers', 'aud' => 'S', 'cap' => '5', 'link' => 'nope', 'link_label' => 'More' ];
$ft = cic_event_form_typed( $ff, $typed );
check( 'typed form: the dates and times as typed', $ft['values'] === [ 'date' => '2027-03-20', 'end_date' => '', 'from' => '09:00', 'to' => '' ] );
check( 'typed form: the other fields as typed; an unticked box is off', $ft['facts']['loc'] === 'Room 9 <b>' && $ft['facts']['desc'] === 'New' && $ft['facts']['type'] === 'speakers' && $ft['facts']['aud'] === 'S' && $ft['facts']['cap'] === 5 && $ft['facts']['link'] === 'nope' && $ft['facts']['link_label'] === 'More' && $ft['facts']['signup'] === false && $ft['facts']['allday'] === false );
check( 'typed form: ticked boxes are on', cic_event_form_typed( $ff, [ 'signup' => '1', 'allday' => '1' ] + $typed )['facts']['signup'] === true && cic_event_form_typed( $ff, [ 'signup' => '1', 'allday' => '1' ] + $typed )['facts']['allday'] === true );
$adm2 = (string) file_get_contents( "$core/events/admin.php" );
preg_match( '/^function cic_event_apply\(.*?^}/ms', $adm2, $ap );
$ap = $ap[0] ?? '';
check( 'apply: sign-up cannot be turned off while people are signed up', strpos( $ap, "'People are signed up, so sign-up cannot be turned off. Cancel the Event instead, or leave sign-up on.'" ) !== false && strpos( $ap, 'cic_signup_live(' ) !== false && before( $ap, 'cic_signup_live(', 'cic_event_save_facts(' ) );
check( 'apply: every refusal keeps the typed fields; a save that goes through drops them (P12)', strpos( $ap, "update_post_meta( \$post_id, '_cic_ev_refused_in', wp_slash( \$in ) );" ) !== false && strpos( $ap, "delete_post_meta( \$post_id, '_cic_ev_refused_in' );" ) !== false );
check( 'apply: the old facts are read before the save, and the sign-ups follow after it (P2)', preg_match( '/\$old\s+= cic_event_facts\( \$post_id \);/', $ap, $om, PREG_OFFSET_CAPTURE ) === 1 && before( $ap, $om[0][0], 'cic_event_save_facts(' ) && before( $ap, 'cic_event_save_facts(', 'cic_event_after_save(' ) );
preg_match( '/^function cic_event_details_box\(.*?^}/ms', $adm2, $bx );
$bx = $bx[0] ?? '';
check( 'details box: the typed fields of a refused save fill the form', strpos( $bx, "get_post_meta( (int) \$post->ID, '_cic_ev_refused_in', true )" ) !== false && strpos( $bx, 'cic_event_form_typed(' ) !== false );
check( 'details box: the change notice above the Date row, for a Published Event still to come', strpos( $bx, 'cic_event_change_notice( cic_event_people( (int) $post->ID ) )' ) !== false && strpos( $bx, "'published' === \$state" ) !== false && before( $bx, 'cic_event_change_notice(', 'for="cic-ev-date"' ) );
check( 'the plugin loads lifecycle.php after routes.php and before admin.php', ( $main = (string) file_get_contents( "$ROOT/careers-industry-core/careers-industry-core.php" ) ) && before( $main, "inc/events/routes.php", "inc/events/lifecycle.php" ) && before( $main, "inc/events/lifecycle.php", "inc/events/admin.php" ) );
$lcs = is_file( $lc ) ? (string) file_get_contents( $lc ) : '';
preg_match( '/^function cic_event_after_save\(.*?^}/ms', $lcs, $as );
$as = $as[0] ?? '';
check( 'after save: moves, then promotes, then queues the change emails (P2, P4)', ( $o1 = strpos( $as, 'cic_signup_move(' ) ) !== false && before( $as, 'cic_signup_move(', 'cic_signup_promote_now(' ) && before( $as, 'cic_signup_promote_now(', 'cic_email_queue(' ) && strpos( $as, 'cic_event_change_mails(' ) !== false );
check( 'after save: a move that did not happen is tried once more, then the time and place go back and nobody is emailed', substr_count( $as, 'cic_signup_move(' ) === 2 && strpos( $as, 'return -1;' ) !== false && before( $as, 'return -1;', 'cic_email_queue(' ) );

/* Events: cancel and restore (phase 2, task 3). */
$ec = cic_email_defs()['event_cancelled'] ?? [];
$ec_vars = [ 'first', 'event', 'event_title', 'event_when', 'event_loc' ];
check( 'email event_cancelled: in Events, subject Cancelled: {event_title}', ( $ec['group'] ?? '' ) === 'Events' && ( $ec['subject'] ?? '' ) === 'Cancelled: {event_title}' );
check( 'email event_cancelled: every placeholder has a description and a sample', array_keys( $ec['vars'] ?? [] ) === $ec_vars && array_keys( $ec['sample'] ?? [] ) === $ec_vars && ! in_array( '', array_map( 'strval', $ec['vars'] ?? [ '' ] ), true ) && ! in_array( '', array_map( 'strval', $ec['sample'] ?? [ '' ] ), true ) );
$ecb = (string) ( $ec['body'] ?? '' );
check( 'email event_cancelled: says it is cancelled and nothing needs doing, and shows the Event', stripos( $ecb, 'cancelled' ) !== false && strpos( $ecb, 'nothing' ) !== false && strpos( $ecb, "\n\n{event}" ) !== false );
check( 'mail args: event_cancelled to the person', cic_signup_mail_args( 7, $mrow, 'cancelled' )[0] === 'event_cancelled' );
$hc = ci_event_html( [ 'state' => 'cancelled' ] + $v, '' );
check( 'event page: a Cancelled Event says Cancelled, above the facts, and not that it has passed', strpos( $hc, '<p class="ev-notice ev-cancelled" role="status">Cancelled</p>' ) !== false && strpos( $hc, 'This event has passed.' ) === false && before( $hc, 'ev-cancelled', 'ev-facts' ) );
check( 'event page: a Past Event is unchanged', strpos( ci_event_html( $v, '' ), '<p class="ev-notice" role="status">This event has passed.</p>' ) !== false && strpos( ci_event_html( $v, '' ), 'ev-cancelled' ) === false );
check( 'event page: Cancelled is styled, stronger than the Past notice', preg_match( '/\.ev-notice\.ev-cancelled\s*\{[^}]*background:/', (string) file_get_contents( "$ROOT/careers-industry/assets/css/site.css" ) ) === 1 );
/* Events: sign up on the Event's own page (phase 2, task 5, P11). */
$vs = [ 'state' => 'published', 'signup' => [ 'key' => '0123456789abcdef0123456789abcdef', 'ts' => 1893456000 ] ] + $v;
$hs = ci_event_html( $vs, '' );
check( 'event page: a sign-up mount with the key and the start, before the outside link', strpos( $hs, '<p class="ev-signup" data-ev-signup data-key="0123456789abcdef0123456789abcdef" data-ts="1893456000"></p>' ) !== false && before( $hs, 'data-ev-signup', 'href="https://example.org/r"' ) );
check( 'event page: the mount\'s key is escaped', strpos( ci_event_html( [ 'signup' => [ 'key' => '"><script>', 'ts' => 5 ] ] + $vs, '' ), '<script>' ) === false );
check( 'event page: no mount without sign-up, or when Cancelled or Past', strpos( ci_event_html( [ 'signup' => null ] + $vs, '' ), 'data-ev-signup' ) === false && strpos( ci_event_html( [ 'state' => 'cancelled' ] + $vs, '' ), 'data-ev-signup' ) === false && strpos( ci_event_html( [ 'state' => 'past' ] + $vs, '' ), 'data-ev-signup' ) === false );
check( 'event page: the mount holds no button of its own (site.js draws the lists\' one)', strpos( $hs, 'Sign up' ) === false && strpos( $hs, 'ev-signup"' ) !== false );
$sjs = (string) file_get_contents( "$ROOT/careers-industry/assets/js/site.js" );
preg_match( '/function fillEvSignups\(\) \{.*?\n  \}/s', $sjs, $fe );
check( 'site.js: the page\'s mount is filled with the lists\' builder, on every draw', strpos( $fe[0] ?? '', "evSignup({ ekey: m.dataset.key, ts: +m.dataset.ts, signup: true }, 'btn solid')" ) !== false && strpos( $sjs, "if ($('[data-ev-signup]')) fillEvSignups();" ) !== false && substr_count( $sjs, 'Sign in to sign up' ) === 1 && substr_count( $sjs, 'data-action="ev-signup"' ) === 1 );
check( 'activity log: Event cancelled and Event restored', cic_log_label( 'event_cancelled' ) === 'Event cancelled' && cic_log_label( 'event_restored' ) === 'Event restored' );
foreach ( [ 'cic_event_cancel_says', 'cic_event_mailed_says' ] as $fn ) lift( $lc, $fn );
check( 'cancel screen: says how many will be emailed', cic_event_cancel_says( 4 ) === 'Cancelling emails 4 people who are signed up or on the waitlist. This cannot be undone once they are emailed.' && cic_event_cancel_says( 1 ) === 'Cancelling emails 1 person who is signed up or on the waitlist. This cannot be undone once they are emailed.' );
check( 'cancel screen: nobody signed up', cic_event_cancel_says( 0 ) === 'Nobody is signed up, so nobody will be emailed. You can restore the Event afterwards.' );
check( 'cancelled: how many were emailed', cic_event_mailed_says( 3 ) === '3 people were emailed.' && cic_event_mailed_says( 1 ) === '1 person was emailed.' && cic_event_mailed_says( 0 ) === '0 people were emailed.' );
$lcs = (string) file_get_contents( $lc );
preg_match( '/^function cic_event_cancel\(.*?^}/ms', $lcs, $cx );
$cx = $cx[0] ?? '';
check( 'cancel: one at a time per Event (event_cancel_<ID>), and it reads the Event again inside the lock', strpos( $cx, "cic_lock( 'event_cancel_' . \$id" ) !== false && before( $cx, "cic_lock( 'event_cancel_'", 'cic_event_facts(' ) );
check( 'cancel: refuses an Event already Cancelled, or not Published and still to come, before writing anything', before( $cx, "'This Event is already Cancelled.'", 'update_post_meta(' ) && before( $cx, "'Only a Published Event that has not passed can be cancelled.'", 'update_post_meta(' ) && before( $cx, "'This Event is already Cancelled.'", "'closed'" ) && before( $cx, "'Only a Published Event that has not passed can be cancelled.'", "'closed'" ) );
check( 'cancel: closes the live rows under the sign-up lock, stores the count, then queues the emails', ( $c1 = strpos( $cx, "'signup_' . md5(" ) ) !== false && before( $cx, "'signup_' . md5(", "status = 'closed'" ) && before( $cx, "status = 'closed'", "'cic_ev_cancel_mailed'" ) && before( $cx, "'cic_ev_cancel_mailed'", 'cic_email_queue(' ) && strpos( $cx, "'cancelled'" ) !== false && strpos( $cx, 'cic_ev_site_bust()' ) !== false && strpos( $cx, "cic_log( 'event_cancelled'" ) !== false );
preg_match( '/^function cic_event_restore\(.*?^}/ms', $lcs, $rx );
$rx = $rx[0] ?? '';
check( 'restore: only when nobody was emailed (P7), and it removes the two keys rather than zeroing them', strpos( $rx, 'cic_event_can_restore(' ) !== false && strpos( $rx, "delete_post_meta( \$id, 'cic_ev_cancelled' )" ) !== false && strpos( $rx, "delete_post_meta( \$id, 'cic_ev_cancel_mailed' )" ) !== false && strpos( $rx, "update_post_meta( \$id, 'cic_ev_cancel" ) === false && strpos( $rx, "cic_log( 'event_restored'" ) !== false );
check( 'restore: the P7 sentence', strpos( $lcs, "'People were emailed that this Event is cancelled, so it cannot be restored. Duplicate it to run it again.'" ) !== false );
$adm3 = (string) file_get_contents( "$core/events/admin.php" );
preg_match( '/^function cic_events_admin_page\(.*?^}/ms', $adm3, $lp );
$lp = $lp[0] ?? '';
check( 'All events: a Cancelled view after Drafts, and the State column knows Cancelled', preg_match( "/'drafts'\s*=> \[ 'Drafts', 'draft' \],\s*'cancelled' => \[ 'Cancelled', 'cancelled' \],/", $lp ) === 1 && strpos( $lp, "'cancelled' => 'Cancelled'" ) !== false && strpos( $lp, "cic_event_state( (string) \$p->post_status, \$f['end'], \$now, \$f['cancelled'] > 0 )" ) !== false );
check( 'All events: Cancel only per P6, Restore only per P7, and the confirmation at ?cancel=', strpos( $lp, "'published' === \$state" ) !== false && strpos( $lp, 'cic_event_can_restore(' ) !== false && strpos( $lp, 'cic_event_cancel_screen(' ) !== false );
preg_match( '/^function cic_event_details_box\(.*?^}/ms', $adm3, $bx3 );
$bx3 = $bx3[0] ?? '';
check( 'details box: Cancel this Event… only per P6; a Cancelled Event says when and how many were emailed, with Restore or the P7 sentence', strpos( $bx3, 'Cancel this Event…' ) !== false && strpos( $bx3, 'cic_event_mailed_says(' ) !== false && strpos( $bx3, 'CIC_EVENT_NO_RESTORE' ) !== false && strpos( $bx3, 'Cancelled on ' ) !== false );
preg_match( '/^function cic_event_cancel_screen\(.*?^}/ms', $adm3, $cs );
$cs = $cs[0] ?? '';
check( 'cancel screen: says how many, posts with its own nonce, and has a Keep it link', strpos( $cs, 'cic_event_cancel_sentence(' ) !== false && strpos( $cs, "'cic_event_cancel_' . \$id" ) !== false && strpos( $cs, 'Cancel this Event' ) !== false && strpos( $cs, 'Keep it' ) !== false && stripos( $cs, 'method="post"' ) !== false );
$e2e = (string) file_get_contents( "$ROOT/tests/e2e/mu-plugins/ci-e2e.php" );
check( 'e2e helpers: event-cancel and event-restore, through the functions', strpos( $e2e, "'/event-cancel'" ) !== false && strpos( $e2e, "'/event-restore'" ) !== false && strpos( $e2e, 'cic_event_cancel( ' ) !== false && strpos( $e2e, 'cic_event_restore( ' ) !== false );

/* Task 4: an Event with people signed up cannot leave Published (P5); a permanent delete confirms and takes its sign-ups (P9). */
lift( $lc, 'cic_event_leave_decision' );
$two = '2 people are signed up for this Event. Cancel it instead, so they are told.';
check( 'leave: Published to Draft with 2 people is refused', cic_event_leave_decision( 'publish', 'draft', 'published', 2 ) === $two );
check( 'leave: Published to the Trash is refused', cic_event_leave_decision( 'publish', 'trash', 'published', 2 ) === $two );
check( 'leave: Published to scheduled (a future date) is refused', cic_event_leave_decision( 'publish', 'future', 'published', 1 ) === '1 person is signed up for this Event. Cancel it instead, so they are told.' );
foreach ( [ 'pending', 'private' ] as $to ) check( "leave: Published to $to is refused", cic_event_leave_decision( 'publish', $to, 'published', 2 ) === $two );
check( 'leave: Published staying Published is allowed', cic_event_leave_decision( 'publish', 'publish', 'published', 2 ) === '' );
check( 'leave: a Draft may go to the Trash', cic_event_leave_decision( 'draft', 'trash', 'draft', 2 ) === '' );
check( 'leave: nobody signed up lets it go to Draft', cic_event_leave_decision( 'publish', 'draft', 'published', 0 ) === '' );
foreach ( [ 'past', 'cancelled' ] as $st ) check( "leave: a $st Event may go to Draft or the Trash", cic_event_leave_decision( 'publish', 'draft', $st, 4 ) === '' && cic_event_leave_decision( 'publish', 'trash', $st, 4 ) === '' );
foreach ( [ 'cic_event_delete_counts', 'cic_event_delete_count', 'cic_event_delete_parts', 'cic_event_delete_says' ] as $fn ) {
	try { lift( $lc, $fn ); } catch ( Throwable $e ) { check( "$fn exists", false ); }
}
$GLOBALS['wpdb'] = new class {
	public $prefix = 'wp_'; public $asked = [];
	function prepare( $q, ...$a ) { return [ $q, $a ]; }
	function get_var( $q ) { $this->asked[] = $q; return is_array( $q ) ? '3' : null; }
};
$dn = cic_event_delete_count( 5 );
$dq = $GLOBALS['wpdb']->asked[0] ?? [ '', [] ];
check( 'delete count: one prepared query, keyed by cic_event_key, every status', 3 === $dn && count( $GLOBALS['wpdb']->asked ) === 1 && is_array( $dq ) && $dq[1] === [ md5( 'ci_event:5' ) ] && preg_match( '/^SELECT COUNT\(\*\) FROM wp_cic_signups WHERE event_key = %s$/', $dq[0] ) === 1 );
check( 'delete screen: says how many sign-up records go', cic_event_delete_says( 'Clinic', 3 ) === 'Deleting "Clinic" permanently also deletes 3 sign-up records. This cannot be undone.' && cic_event_delete_says( 'Clinic', 1 ) === 'Deleting "Clinic" permanently also deletes 1 sign-up record. This cannot be undone.' );
lift( $lc, 'cic_event_kept_says' );
check( 'Empty Trash: says how many Events it kept, for sign-up or review records', cic_event_kept_says( 2 ) === '2 Events with sign-up or review records were kept. Delete each one from its row to confirm.' && cic_event_kept_says( 1 ) === '1 Event with sign-up or review records was kept. Delete it from its row to confirm.' );
lift( $lc, 'cic_event_bulk_delete_split' );
$bs = cic_event_bulk_delete_split( [
	7  => [ 'type' => 'page', 'status' => 'publish', 'records' => 0 ],
	8  => [ 'type' => 'ci_event', 'status' => 'publish', 'records' => 2 ],
	9  => [ 'type' => 'ci_event', 'status' => 'trash', 'records' => 3 ],
	10 => [ 'type' => 'ci_event', 'status' => 'trash', 'records' => 0 ],
	11 => [ 'type' => 'post', 'status' => 'trash', 'records' => 0 ],
	12 => [ 'type' => 'ci_event', 'status' => 'draft', 'records' => 0 ],
] );
check( 'bulk delete: only trashed Events; with records kept, without deleted; a page, a post or a Published Event is neither', $bs === [ 'delete' => [ 10 ], 'keep' => [ 9 ] ] );
check( 'bulk delete: nothing to keep leaves it to WordPress', cic_event_bulk_delete_split( [ 10 => [ 'type' => 'ci_event', 'status' => 'trash', 'records' => 0 ] ] ) === [ 'delete' => [ 10 ], 'keep' => [] ] );
$lc4 = (string) file_get_contents( $lc );
preg_match( "/'load-edit.php',.*?^\);/ms", $lc4, $le );
check( 'bulk delete: the takeover deletes only what cic_event_bulk_delete_split chose', strpos( $le[0] ?? '', "foreach ( \$split['delete'] as \$id )" ) !== false && strpos( $le[0] ?? '', 'array_diff(' ) === false );
foreach ( [ "'rest_pre_insert_ci_event'", "'wp_insert_post_data'", "'pre_trash_post'", "'rest_request_before_callbacks'", "'pre_delete_post'", "'before_delete_post'", "'post_row_actions'", "'load-edit.php'" ] as $h ) check( "guards: hooked on $h", strpos( $lc4, $h ) !== false );
check( 'guards: the REST refusals are 409s with the code cic_event_guard', substr_count( $lc4, "'cic_event_guard'" ) >= 2 && strpos( $lc4, "'status' => 409" ) !== false );
preg_match( '/^function cic_event_delete_screen\(.*?^}/ms', (string) file_get_contents( "$core/events/admin.php" ), $ds );
$ds = $ds[0] ?? '';
check( 'delete screen: only for a trashed Event, posts with its own nonce, and has Keep it', strpos( $ds, "'trash' !== \$post->post_status" ) !== false && strpos( $ds, "'cic_event_delete_' . \$id" ) !== false && strpos( $ds, 'Delete permanently' ) !== false && strpos( $ds, 'Keep it' ) !== false && stripos( $ds, 'method="post"' ) !== false && strpos( $ds, 'cic_event_delete_says(' ) !== false );

/* Phase 3: a Portfolio Reviews Event with booking owns its Review Event (B1, B5, Review Focus 3). */
$bk = "$core/events/booking.php";
$bok = [ 'date' => '2027-02-09', 'from' => '16:00', 'to' => '17:00', 'aud' => 'S', 'signup' => '1', 'cap' => '20' ];
$bc = cic_event_clean( [ 'type' => 'reviews', 'booking' => '1' ] + $bok, $tz );
check( 'booking: on for a Portfolio Reviews Event, which then takes no sign-ups and has no limit', ! is_wp_error( $bc ) && true === $bc['booking'] && 0 === $bc['signup'] && 0 === $bc['cap'] );
$bw = cic_event_clean( [ 'type' => 'workshops', 'booking' => '1' ] + $bok, $tz );
$bn = cic_event_clean( [ 'type' => '', 'booking' => '1' ] + $bok, $tz );
check( 'booking: off for any other Event Type, which keeps its sign-up as given', false === $bw['booking'] && 1 === $bw['signup'] && 20 === $bw['cap'] && false === $bn['booking'] && 1 === $bn['signup'] );
check( 'booking: absent is off', false === cic_event_clean( [ 'type' => 'reviews' ] + $bok, $tz )['booking'] && false === cic_event_clean( [ 'type' => 'reviews', 'booking' => '0' ] + $bok, $tz )['booking'] );
if ( ! defined( 'CIC_EVENT_REV_ALLDAY' ) && preg_match( "/^const CIC_EVENT_REV_ALLDAY = '([^']*)';/m", is_file( $bk ) ? (string) file_get_contents( $bk ) : '', $ad ) ) define( 'CIC_EVENT_REV_ALLDAY', $ad[1] );
foreach ( [ 'cic_event_rev_uid', 'cic_event_rev_event_id', 'cic_event_rev_copy', 'cic_event_booking_refusal', 'cic_event_rev_move_kind' ] as $fn ) {
	try { lift( $bk, $fn ); } catch ( Throwable $e ) { check( "booking: $fn exists", false ); }
}
if ( function_exists( 'cic_event_rev_uid' ) && function_exists( 'cic_event_rev_event_id' ) ) {
	check( 'booking: the uid of an Event\'s Review Event', 'event-42' === cic_event_rev_uid( 42 ) );
	check( 'booking: the Event a uid names', 42 === cic_event_rev_event_id( 'event-42' ) && 0 === cic_event_rev_event_id( 'expo-3' ) && 0 === cic_event_rev_event_id( 'event-' ) && 0 === cic_event_rev_event_id( 'event-4x' ) );
}
if ( function_exists( 'cic_event_rev_copy' ) ) {
	$cp = cic_event_rev_copy( str_repeat( 'T', 300 ), [ 'loc' => 'Room 9', 'desc' => 'Bring work.', 'allday' => true ], 'https://x.test/events/portfolio-reviews/r-2027-02-09/' );
	check( 'booking: the row copies the Event, its title cut to 255', 255 === mb_strlen( $cp['title'] ) && 'Room 9' === $cp['loc'] && 'Bring work.' === $cp['descr'] && 'https://x.test/events/portfolio-reviews/r-2027-02-09/' === $cp['url'] );
	check( 'booking: the row is all day when the Event is', 1 === (int) $cp['allday'] && 0 === (int) cic_event_rev_copy( 'R', [ 'loc' => '', 'desc' => '', 'allday' => false ], 'u' )['allday'] );
	check( 'booking: the row copies exactly title, loc, descr, url, allday', [ 'allday', 'descr', 'loc', 'title', 'url' ] === ( function ( $k ) { sort( $k ); return $k; } )( array_keys( $cp ) ) );
}
if ( function_exists( 'cic_event_booking_refusal' ) ) {
	$b5  = 'This Event has Reviewers, Review Sessions or people on its waitlist, so booking stays on and it stays a Portfolio Reviews Event. Cancel the Event instead.';
	$rf3 = 'People are signed up, so booking cannot be turned on. Cancel the Event instead, or leave it as it is.';
	$on  = [ 'booking' => true, 'type' => 'reviews' ];
	$off = [ 'booking' => false, 'type' => 'reviews' ];
	$z   = [ 'reviewers' => 0, 'sessions' => 0, 'upcoming' => 0, 'waitlist' => 0, 'people' => 0 ];
	check( 'booking refusal: turning booking off with a Reviewer (B5)', $b5 === cic_event_booking_refusal( $on, $off, [ 'reviewers' => 1 ] + $z, 0 ) );
	check( 'booking refusal: changing the Event Type with a Review Session (B5)', $b5 === cic_event_booking_refusal( $on, [ 'booking' => false, 'type' => 'workshops' ], [ 'sessions' => 1 ] + $z, 0 ) );
	check( 'booking refusal: turning booking off with nothing attached is allowed', '' === cic_event_booking_refusal( $on, $off, $z, 0 ) );
	check( 'booking refusal: turning booking off, or changing the type, with only someone on the waitlist (M1)', $b5 === cic_event_booking_refusal( $on, $off, [ 'waitlist' => 1, 'people' => 1 ] + $z, 0 ) && $b5 === cic_event_booking_refusal( $on, [ 'booking' => false, 'type' => '' ], [ 'waitlist' => 2, 'people' => 2 ] + $z, 0 ) );
	check( 'booking refusal: turning booking on with people signed up (Review Focus 3)', $rf3 === cic_event_booking_refusal( $off, $on, $z, 2 ) );
	check( 'booking refusal: turning booking on with nobody signed up is allowed', '' === cic_event_booking_refusal( $off, $on, $z, 0 ) );
	check( 'booking refusal: nothing changed', '' === cic_event_booking_refusal( $on, $on, [ 'reviewers' => 3, 'sessions' => 4 ] + $z, 5 ) );
	$adr = 'This Event has Reviewers or Review Sessions, so it cannot change between all-day and set times. Cancel it and make a new Event instead.';
	$ad1 = [ 'allday' => true ] + $on; $ad0 = [ 'allday' => false ] + $on;
	check( 'booking refusal: all day to set times with a Reviewer is refused (fix round 1)', defined( 'CIC_EVENT_REV_ALLDAY' ) && $adr === CIC_EVENT_REV_ALLDAY && $adr === cic_event_booking_refusal( $ad1, $ad0, [ 'reviewers' => 1 ] + $z, 0 ) );
	check( 'booking refusal: set times to all day with a Review Session is refused', $adr === cic_event_booking_refusal( $ad0, $ad1, [ 'sessions' => 1 ] + $z, 0 ) );
	check( 'booking refusal: either way with nobody attached is allowed', '' === cic_event_booking_refusal( $ad1, $ad0, $z, 0 ) && '' === cic_event_booking_refusal( $ad0, $ad1, [ 'waitlist' => 2, 'people' => 2 ] + $z, 0 ) );
	check( 'booking refusal: a plain change of time with people attached is not this rule', '' === cic_event_booking_refusal( [ 'start' => 100 ] + $ad0, [ 'start' => 86500 ] + $ad0, [ 'reviewers' => 2, 'sessions' => 3 ] + $z, 0 ) );
}
if ( function_exists( 'cic_event_rev_move_kind' ) ) {
	$mr = [ 'start_ts' => 1000, 'end_ts' => 2000, 'allday' => 0, 'status' => 'active' ];
	check( 'move kind: the same times and all day: nothing', 'none' === cic_event_rev_move_kind( $mr, [ 'allday' => 0 ], 1000, 2000 ) && 'none' === cic_event_rev_move_kind( $mr, [ 'allday' => 0 ], 0, 0 ) );
	check( 'move kind: a new time, the same all day: event_moved', 'move' === cic_event_rev_move_kind( $mr, [ 'allday' => 0 ], 5000, 6000 ) && 'move' === cic_event_rev_move_kind( [ 'allday' => 1 ] + $mr, [ 'allday' => 1 ], 87400, 88400 ) );
	check( 'move kind: between all day and set times the row only takes the new times (event_moved never sees a changed all day)', 'set' === cic_event_rev_move_kind( $mr, [ 'allday' => 1 ], 1000, 2000 ) && 'set' === cic_event_rev_move_kind( [ 'allday' => 1 ] + $mr, [ 'allday' => 0 ], 5000, 6000 ) );
	check( 'move kind: a Cancelled row only takes the new times', 'set' === cic_event_rev_move_kind( [ 'status' => 'cancelled' ] + $mr, [ 'allday' => 0 ], 5000, 6000 ) );
}
$bks = is_file( $bk ) ? (string) file_get_contents( $bk ) : '';
check( 'the plugin loads booking.php after lifecycle.php', before( $main, "inc/events/lifecycle.php", "inc/events/booking.php" ) );
preg_match( '/^function cic_event_rev_ensure\(.*?^}/ms', $bks, $en );
$en = $en[0] ?? '';
check( 'ensure: the row is keyed by the Event (id cic_event_key, uid event-<ID>), active, default (or carried) settings, its own address', strpos( $en, 'cic_event_key( $event_id )' ) !== false && strpos( $en, 'cic_event_rev_uid( $event_id )' ) !== false && strpos( $en, "'status'   => 'active'" ) !== false && strpos( $en, "'settings' => wp_json_encode( (object) \$set )" ) !== false && strpos( $en, 'cic_event_url(' ) !== false );
check( 'ensure: only a Published Event with booking on gets a row (B1)', strpos( $en, "'published' !== " ) !== false && strpos( $en, "['booking']" ) !== false );
preg_match( '/^function cic_event_apply\(.*?^}/ms', (string) file_get_contents( "$core/events/admin.php" ), $ap3 );
$ap3 = $ap3[0] ?? '';
check( 'apply: the booking refusal goes through the refusal path, before the save', strpos( $ap3, 'cic_event_booking_refusal(' ) !== false && before( $ap3, 'cic_event_booking_refusal(', 'cic_event_save_facts(' ) && before( $ap3, 'cic_event_booking_refusal(', 'cic_event_refusal(' ) );
check( 'apply: a save that goes through ensures the Review Event', before( $ap3, 'cic_event_save_facts(', 'cic_event_rev_ensure( $post_id )' ) );
preg_match( '/^function cic_event_details_box\(.*?^}/ms', (string) file_get_contents( "$core/events/admin.php" ), $bx3 );
$bx3 = $bx3[0] ?? '';
check( 'details box: the booking checkbox, its description, the Draft sentence and the link to the Review Event', strpos( $bx3, 'name="cic_ev[booking]"' ) !== false && strpos( $bx3, 'Students book Review Sessions (booking)' ) !== false && strpos( $bx3, 'For a Portfolio Reviews Event. Replaces ordinary sign-up.' ) !== false && strpos( $bx3, 'Publish the Event to set up its Reviewers and Slots.' ) !== false && strpos( $bx3, 'Reviewers, Slots and settings' ) !== false && strpos( $bx3, "cic_rev_admin_url( \$row['id'] )" ) !== false );
check( 'typed form: the booking box as typed', function_exists( 'cic_event_form_typed' ) && true === cic_event_form_typed( $ff, [ 'booking' => '1' ] + $typed )['facts']['booking'] && false === cic_event_form_typed( $ff, $typed )['facts']['booking'] );
$st3 = (string) file_get_contents( "$core/events/store.php" );
check( 'store: booking is a fact, stored as cic_ev_booking 1 or absent', strpos( $st3, "'booking'       => 'string'" ) !== false && strpos( $st3, "'booking'       => (bool) \$get( 'booking', false )" ) !== false && strpos( $st3, "update_post_meta( \$id, 'cic_ev_booking', 1 )" ) !== false && strpos( $st3, "delete_post_meta( \$id, 'cic_ev_booking' )" ) !== false );
preg_match( '/^function cic_rev_url\(.*?^}/ms', (string) file_get_contents( "$core/reviews/events.php" ), $ru );
check( 'cic_rev_url: an Event\'s row is at the Event\'s own address (B9)', strpos( $ru[0] ?? '', "cic_event_rev_event_id( (string) \$row['uid'] )" ) !== false && strpos( $ru[0] ?? '', 'cic_event_url(' ) !== false );
check( 'e2e helper: the Event route passes booking through', strpos( (string) file_get_contents( "$ROOT/tests/e2e/mu-plugins/ci-e2e.php" ), "'signup', 'cap', 'booking'" ) !== false );

/* Task 1 fix round 1: nothing can be added to a Review Event between the B5 count and the delete. */
preg_match( '/^function cic_rev_signup\(.*?^}/ms', (string) file_get_contents( "$core/reviews/reviewers.php" ), $rs );
$rs = $rs[0] ?? '';
check( 'reviewer sign-up: the event is read and the Reviewer written under the event\'s lock; the hook after it', strpos( $rs, 'cic_rev_with_event(' ) !== false && before( $rs, 'cic_rev_with_event(', 'cic_rev_event( $event_id )' ) && before( $rs, '$wpdb->insert(', "do_action( 'cic_rev_reviewer_added'" ) && in_order( strrpos( $rs, '},' ), strpos( $rs, "do_action( 'cic_rev_reviewer_added'" ) ) );
preg_match( '/^function cic_rev_wait_join\(.*?^}/ms', (string) file_get_contents( "$core/reviews/sessions.php" ), $wj );
$wj = substr( $wj[0] ?? '', (int) strpos( $wj[0] ?? '', 'cic_rev_with_event(' ) );
check( 'waitlist join: the event is read again inside the lock, before the insert', strpos( $wj, 'cic_rev_event( $event_id )' ) !== false && before( $wj, 'cic_rev_event( $event_id )', 'INSERT IGNORE' ) );

/* Events phase 3, task 2: the Details box's notice for an Event with a Review Event. */
try { lift( $lc, 'cic_event_change_notice_rev' ); } catch ( Throwable $e ) { check( 'cic_event_change_notice_rev exists', false ); }
if ( function_exists( 'cic_event_change_notice_rev' ) ) {
	check( 'rev notice: nobody says nothing', '' === cic_event_change_notice_rev( 0 ) );
	check( 'rev notice: one person', '1 person is booked or reviewing and will be sent an updated invite if the time or place changes.' === cic_event_change_notice_rev( 1 ) );
	check( 'rev notice: five people', '5 people are booked or reviewing and will be sent updated invites if the time or place changes.' === cic_event_change_notice_rev( 5 ) );
}
/* Phase 3 final review I2: a place change on an Event with a Review Event, and what a busy Review Event leaves unchanged. */
foreach ( [ 'cic_event_rev_place_told', 'cic_event_moved_says' ] as $fn ) {
	try { lift( $fn === 'cic_event_rev_place_told' ? $bk : $lc, $fn ); } catch ( Throwable $e ) { check( "$fn exists", false ); }
}
if ( function_exists( 'cic_event_rev_place_told' ) ) {
	check( 'place: a new place on a Published Event that is not Past tells the people booked', true === cic_event_rev_place_told( 'Room 1', 'Room 2', 'published', 'active' ) );
	check( 'place: the same place but for spaces, a Past, Cancelled or Draft Event, or a Cancelled row tells nobody', false === cic_event_rev_place_told( 'Room 1', ' Room 1 ', 'published', 'active' ) && false === cic_event_rev_place_told( 'Room 1', 'Room 2', 'past', 'active' ) && false === cic_event_rev_place_told( 'Room 1', 'Room 2', 'cancelled', 'active' ) && false === cic_event_rev_place_told( 'Room 1', 'Room 2', 'draft', 'active' ) && false === cic_event_rev_place_told( 'Room 1', 'Room 2', 'published', 'cancelled' ) );
	check( 'place: a first place, or a place taken away, is a change', true === cic_event_rev_place_told( '', 'Room 2', 'published', 'active' ) && true === cic_event_rev_place_told( 'Room 1', '', 'published', 'active' ) );
}
if ( function_exists( 'cic_event_moved_says' ) ) {
	foreach ( [ 'CIC_EVENT_MOVE_BUSY', 'CIC_EVENT_REV_BUSY', 'CIC_EVENT_REV_PLACE_BUSY', 'CIC_EVENT_REV_BOTH_BUSY', 'CIC_EVENT_REV_ALLDAY' ] as $cn ) {
		if ( ! defined( $cn ) && preg_match( "/^const $cn = '([^']*)';/m", (string) file_get_contents( $cn === 'CIC_EVENT_REV_ALLDAY' ? $bk : $lc ), $cm ) ) define( $cn, $cm[1] );
	}
	check( 'moved says: the place alone was not changed', 'The place was not changed: its Review Event is busy right now. Save again in a moment.' === cic_event_moved_says( -4 ) );
	check( 'moved says: time and place together were not changed', 'The time and place were not changed: its Review Event is busy right now. Save again in a moment.' === cic_event_moved_says( -5 ) );
	check( 'moved says: the time, all day and the sign-ups as before', CIC_EVENT_REV_BUSY === cic_event_moved_says( -2 ) && CIC_EVENT_REV_ALLDAY === cic_event_moved_says( -3 ) && CIC_EVENT_MOVE_BUSY === cic_event_moved_says( -1 ) && 'The time was not changed: its Review Event is busy right now. Save again in a moment.' === CIC_EVENT_REV_BUSY );
}

preg_match( '/^function cic_event_after_save\(.*?^}/ms', (string) file_get_contents( $lc ), $as3 );
$as3 = $as3[0] ?? '';
$bk3 = block( $as3, "if ( \$new['booking'] ) {" ); // the booking block alone: the first "return 0;" in the function is the ! $post guard
check( 'after save: an Event with booking on follows its Review Event, before (and instead of) the sign-up move and the change email (B2, B3)', false !== strpos( $bk3, 'cic_event_rev_follow( $id, $old )' ) && 1 === preg_match( '/\n\t\t\treturn 0;\n\t\t\}$/', $bk3 ) && false === strpos( $bk3, 'cic_event_move_plan(' ) && before( $as3, $bk3, 'cic_event_move_plan(' ) );
check( 'after save: a busy Review Event puts back what the save changed of the time and the place, and says -2, -4 or -5 (I2)', strpos( $as3, 'cic_event_put_time_back( $id, $old, $place )' ) !== false && strpos( $as3, "update_post_meta( \$id, 'cic_ev_loc', (string) \$old['loc'] )" ) !== false && strpos( $as3, 'return $place ? ( $time ? -5 : -4 ) : -2;' ) !== false && strpos( $as3, 'cic_event_put_time_back( $id, $old, true )' ) !== false );
check( 'apply: what a refused move says comes from cic_event_moved_says', strpos( (string) file_get_contents( "$core/events/admin.php" ), "new WP_Error( 'cic_event', cic_event_moved_says( \$moved ) )" ) !== false );
check( 'details box: an Event with a Review Event shows the updated-invite notice', strpos( $bx3, 'cic_event_rev( (int) $post->ID ) ? cic_event_change_notice_rev( cic_event_people( (int) $post->ID ) )' ) !== false );
preg_match( '/^function cic_event_rev_follow\(.*?^}/ms', (string) file_get_contents( $bk ), $fw );
$fw = $fw[0] ?? '';
check( 'follow: marks the move as the Expo does, asks event_moved (or event_place_changed), and on a refusal puts back only its own mark', strpos( $fw, "'status'    => 'moved'" ) !== false && before( $fw, "'status'    => 'moved'", "cic_rev_change( \$moved ? 'event_moved' : 'event_place_changed', \$ask )" ) && before( $fw, 'is_wp_error( $ok )', "AND status = 'moved' AND new_start = %d AND new_end = %d" ) );
check( 'follow: event_moved is asked only for a move with the same all day (all day is not copied before it; a change of all day is a set under the lock)', 1 === substr_count( $fw, "cic_rev_change(" ) && before( $fw, "\$moved = 'move' === \$kind;", "cic_rev_change( \$moved" ) && before( $fw, "unset( \$copy['allday'] )", 'array_diff_assoc(' ) && before( $fw, "if ( 'set' === \$kind )", "\$moved = 'move' === \$kind;" ) && strpos( $fw, 'CIC_EVENT_REV_ALLDAY' ) !== false );
check( 'follow: a place the people booked are told of is not copied straight to the row but asked with the change (I2)', strpos( $fw, "unset( \$copy['loc'] )" ) !== false && before( $fw, "unset( \$copy['loc'] )", 'array_diff_assoc(' ) && strpos( $fw, "[ 'loc' => \$loc ]" ) !== false && before( $fw, 'cic_event_rev_place_told(', "unset( \$copy['loc'] )" ) && strpos( $fw, "'place' => \$told" ) !== false );
check( 'follow: a move mark left on a row that already has the Event\'s times is cleared, under the Review Event\'s lock (M2)', strpos( $fw, "if ( 'none' === \$kind && 'moved' === (string) \$row['status'] )" ) !== false && before( $fw, "if ( 'none' === \$kind && 'moved'", "SET status = 'active', new_start = 0, new_end = 0" ) && 2 === substr_count( $fw, 'cic_rev_with_event(' ) && strpos( $fw, "'moved' === (string) \$now['status']" ) !== false );
check( 'after save: someone attached since the check turns a change of all day into -3', strpos( $as3, "if ( 'cic_event_allday' === \$followed->get_error_code() ) {\n\t\t\t\t\treturn -3;" ) !== false );
check( 'follow: a busy Review Event on the quiet set path says the time was not taken, so the save puts it back', before( $fw, "if ( 'set' === \$kind )", "'cic_rev_busy' === \$done->get_error_code()" ) && strpos( $fw, "new WP_Error( 'cic_rev_busy', \$done->get_error_message(), [ 'time' => true ] )" ) !== false );
foreach ( [ "$core/reviews/change.php", "$core/reviews/lifecycle.php", "$core/reviews/admin.php" ] as $f ) {
	check( 'next id: ' . basename( dirname( $f ) ) . '/' . basename( $f ) . ' asks cic_rev_next_id after a move', ! preg_match( "/cic_rev_id\\( \\\$(row|facts)\\[/", (string) file_get_contents( $f ) ) && strpos( (string) file_get_contents( $f ), 'cic_rev_next_id(' ) !== false );
}

/* Events phase 3, task 3: cancel, the guards, delete (B6, B8), and a Review Event open only while its Event is (B7). */
foreach ( [ 'cic_event_delete_parts', 'cic_event_cancel_sentence' ] as $fn ) {
	try { lift( $lc, $fn ); } catch ( Throwable $e ) { check( "$fn exists", false ); }
}
if ( function_exists( 'cic_event_delete_parts' ) ) {
	check( 'delete parts: sign-up records only', '2 sign-up records' === cic_event_delete_parts( 2, 0, 0 ) && '1 sign-up record' === cic_event_delete_parts( 1, 0, 0 ) );
	check( 'delete parts: Reviewers and Review Sessions only', '3 Reviewers and 5 Review Sessions' === cic_event_delete_parts( 0, 3, 5 ) );
	check( 'delete parts: one of each', '1 sign-up record, 1 Reviewer and 1 Review Session' === cic_event_delete_parts( 1, 1, 1 ) );
	check( 'delete parts: only the non-zero parts are named', '2 sign-up records and 4 Review Sessions' === cic_event_delete_parts( 2, 0, 4 ) && '1 Reviewer' === cic_event_delete_parts( 0, 1, 0 ) && '' === cic_event_delete_parts( 0, 0, 0 ) );
	check( 'delete screen: B8\'s sentence', 'Deleting "Clinic" permanently also deletes 3 Reviewers and 5 Review Sessions. This cannot be undone.' === cic_event_delete_says( 'Clinic', 0, 3, 5 ) && 'Deleting "Clinic" permanently also deletes 2 sign-up records. This cannot be undone.' === cic_event_delete_says( 'Clinic', 2 ) );
}
if ( function_exists( 'cic_event_cancel_sentence' ) ) {
	check( 'cancel sentence: without booking, phase 2\'s', cic_event_cancel_says( 4 ) === cic_event_cancel_sentence( 4, false ) && cic_event_cancel_says( 1 ) === cic_event_cancel_sentence( 1, false ) && cic_event_cancel_says( 0 ) === cic_event_cancel_sentence( 0, false ) );
	check( 'cancel sentence: with booking, B6\'s', 'Cancelling emails 5 people who are booked, reviewing or on the waitlist.' === cic_event_cancel_sentence( 5, true ) );
	check( 'cancel sentence: with booking, one person', 'Cancelling emails 1 person who is booked, reviewing or on the waitlist.' === cic_event_cancel_sentence( 1, true ) );
	check( 'cancel sentence: with booking and nobody, phase 2\'s "Nobody…"', 'Nobody is signed up, so nobody will be emailed. You can restore the Event afterwards.' === cic_event_cancel_sentence( 0, true ) );
}
if ( function_exists( 'cic_event_rev_live_for' ) ) {
	check( 'live: a row that is not an Event\'s', true === cic_event_rev_live_for( 0, '', false ) );
	check( 'live: a Published Event not Cancelled', true === cic_event_rev_live_for( 7, 'publish', false ) );
	check( 'live: not a Draft, a trashed or a Cancelled Event', false === cic_event_rev_live_for( 7, 'draft', false ) && false === cic_event_rev_live_for( 7, 'trash', false ) && false === cic_event_rev_live_for( 7, 'publish', true ) && false === cic_event_rev_live_for( 7, 'future', false ) && false === cic_event_rev_live_for( 7, 'pending', false ) );
	// S2 (audit 2026-11-22): booking needs a public Event, so not one with a password, whoever asks
	check( 'live: not a Published Event with a password', false === cic_event_rev_live_for( 7, 'publish', false, true ) && true === cic_event_rev_live_for( 7, 'publish', false, false ) && true === cic_event_rev_live_for( 0, '', false, true ) );
}
if ( function_exists( 'cic_event_rev_live' ) ) {
	check( 'live: a row with no Event uid (the Expo\'s) is live without asking WordPress', true === cic_event_rev_live( [ 'uid' => 'expo-3' ] ) && true === cic_event_rev_live( [] ) );
}
check( 'live: an Event\'s row asks whether the Event has a password, not whether this visitor gave it (S2)', false !== strpos( (string) file_get_contents( "$core/events/booking.php" ), "> 0, '' !== (string) \$post->post_password );" ) && false === strpos( (string) file_get_contents( "$core/events/booking.php" ), 'post_password_required(' ) );

/* A Reviewer's "Save and copy to the other dates": which Review Events are the other dates of one (cic_rev_other_dates_pick()). */
try { lift( "$core/reviews/reviewers.php", 'cic_rev_other_dates_pick' ); } catch ( Throwable $e ) { check( 'cic_rev_other_dates_pick exists', false ); }
if ( function_exists( 'cic_rev_other_dates_pick' ) ) {
	$od_now = 1900000000;
	$od_ev  = fn( $series, $status = 'publish', $cancelled = false, $booking = true ) => [ 'series' => $series, 'status' => $status, 'cancelled' => $cancelled, 'booking' => $booking ];
	$od_row = fn( $id, $uid, $start, $event = null, $status = 'active' ) => [ 'id' => $id, 'uid' => $uid, 'status' => $status, 'start_ts' => $start ] + ( $event ? [ 'event' => $event ] : [] );
	$od_me  = $od_row( 'a', 'event-10', $od_now + 100, $od_ev( 's10' ) );
	$od_all = [
		$od_me,
		$od_row( 'c', 'event-12', $od_now + 300, $od_ev( 's10' ) ),
		$od_row( 'b', 'event-11', $od_now + 200, $od_ev( 's10' ) ),
		$od_row( 'x', 'event-13', $od_now + 400, $od_ev( 's99' ) ),                  // another Series
		$od_row( 'd', 'event-14', $od_now + 500, $od_ev( '' ) ),                     // unlinked
		$od_row( 'e', 'event-15', $od_now + 600, $od_ev( 's10', 'publish', true ) ), // Cancelled
		$od_row( 'f', 'event-16', $od_now + 700, $od_ev( 's10', 'draft' ) ),         // a Draft
		$od_row( 'g', 'event-17', $od_now + 800, $od_ev( 's10', 'future' ) ),        // scheduled
		$od_row( 'h', 'event-18', $od_now + 900, $od_ev( 's10', 'publish', false, false ) ), // booking off
		$od_row( 'i', 'event-19', $od_now - 50, $od_ev( 's10' ) ),                    // already begun
		$od_row( 'j', 'event-20', $od_now + 950, $od_ev( 's10' ), 'cancelled' ),      // its Review Event cancelled
		$od_row( 'k', 'event-21', $od_now + 960 ),                                    // its Event gone
		$od_row( 'l', 'expo-3', $od_now + 970 ),                                      // not an Event's
	];
	check( 'other dates: an Event\'s are its Series\' other Published, not Cancelled, upcoming Events with booking, earliest first', [ 'b', 'c' ] === cic_rev_other_dates_pick( $od_me, $od_all, $od_now ) );
	check( 'other dates: an Event in no Series has none', [] === cic_rev_other_dates_pick( $od_row( 'a', 'event-10', $od_now + 100, $od_ev( '' ) ), $od_all, $od_now ) );
	check( 'other dates: an Event never counts itself, even under another row id', [ 'c' ] === cic_rev_other_dates_pick( $od_me, [ $od_row( 'z', 'event-10', $od_now + 150, $od_ev( 's10' ) ), $od_all[1] ], $od_now ) );
	$od_ex = $od_row( 'p', ' Expo-3 ', $od_now + 100 );
	$od_xs = [ $od_ex, $od_row( 'r', 'expo-3', $od_now + 300 ), $od_row( 'q', 'EXPO-3', $od_now + 200 ), $od_row( 's', 'expo-3', $od_now - 1 ), $od_row( 't', 'expo-3', $od_now + 400, null, 'cancelled' ), $od_row( 'u', 'expo-4', $od_now + 500 ), $od_row( 'v', 'event-3', $od_now + 600, $od_ev( 's10' ) ) ];
	check( 'other dates: a row not an Event\'s keeps matching by uid (trimmed, any case), active and upcoming only', [ 'q', 'r' ] === cic_rev_other_dates_pick( $od_ex, $od_xs, $od_now ) );
	check( 'other dates: a row with no uid has none', [] === cic_rev_other_dates_pick( $od_row( 'p', ' ', $od_now ), $od_xs, $od_now ) );
	check( 'other dates: an Event\'s never reach a uid-matched row, nor the reverse', [] === cic_rev_other_dates_pick( $od_row( 'a', 'event-3', $od_now, $od_ev( 's10' ) ), [ $od_row( 'm', 'event-3', $od_now + 9 ) ], $od_now ) );
	$od_src = file_get_contents( "$core/reviews/reviewers.php" );
	check( 'other dates: the page\'s count and the copy both ask cic_rev_series_targets(), which asks cic_rev_other_dates()', 1 === substr_count( $od_src, "'copies'   => count( cic_rev_series_targets( \$r ) )" ) && 1 === substr_count( $od_src, 'foreach ( cic_rev_series_targets( $r ) as $ev )' ) && 1 === substr_count( $od_src, 'foreach ( cic_rev_other_dates( $row ) as $ev )' ) );
	check( 'other dates: the copy signs up and saves Slots through cic_rev_signup() and cic_rev_set_slots(), never writing Slots itself', preg_match( '/function cic_rev_copy_slots\(.*?\n}\n/s', $od_src, $od_fn ) && str_contains( $od_fn[0], 'cic_rev_signup(' ) && str_contains( $od_fn[0], 'cic_rev_set_slots(' ) && ! str_contains( $od_fn[0], '$wpdb' ) && str_contains( $od_fn[0], 'cic_event_rev_live( $ev )' ) );
}
$gb = '3 people are booked, reviewing or on the waitlist for this Event. Cancel it instead, so they are told.';
check( 'guard: an Event with a Review Event names B4\'s people', $gb === cic_event_guard( 'published', 3, true ) && '1 person is booked, reviewing or on the waitlist for this Event. Cancel it instead, so they are told.' === cic_event_guard( 'published', 1, true ) && '' === cic_event_guard( 'published', 0, true ) && '' === cic_event_guard( 'cancelled', 3, true ) );
check( 'leave: the booking sentence reaches the refusal', $gb === cic_event_leave_decision( 'publish', 'draft', 'published', 3, true ) && $two === cic_event_leave_decision( 'publish', 'draft', 'published', 2 ) );
$lc5 = (string) file_get_contents( $lc );
check( 'guard tail: both P5 sentences end with it (a cancel clears either refusal)', preg_match( "/^const CIC_EVENT_GUARD_TAIL = '([^']*)';/m", $lc5, $gt ) === 1 && str_ends_with( $gb, $gt[1] ) && str_ends_with( $two, $gt[1] ) );
preg_match( '/^function cic_event_leave_refusal\(.*?^}/ms', $lc5, $lr );
check( 'leave refusal: the sentence is chosen by whether the Event has a Review Event', strpos( $lr[0] ?? '', 'null !== cic_event_rev( $id )' ) !== false );
preg_match( '/^function cic_event_cancel\(.*?^}/ms', $lc5, $cx5 );
$cx5 = $cx5[0] ?? '';
check( 'cancel (B6): the Review Event is cancelled after the sign-ups are closed and before the Event is marked, and when it is busy nothing is (the sign-ups are opened again)', ( $q1 = strpos( $cx5, "cic_rev_change( 'event_cancelled'" ) ) !== false && before( $cx5, "status = 'closed'", "cic_rev_change( 'event_cancelled'" ) && before( $cx5, 'CIC_EVENT_CANCEL_REV_BUSY', "update_post_meta( \$id, 'cic_ev_cancelled'" ) && before( $cx5, "'status' => 'closed',", 'CIC_EVENT_CANCEL_REV_BUSY' ) && before( $cx5, "cic_rev_change( 'event_cancelled'", "'status' => 'closed'," ) && before( $cx5, "cic_rev_change( 'event_cancelled'", "update_post_meta( \$id, 'cic_ev_cancelled'" ) && before( $cx5, "cic_rev_change( 'event_cancelled'", 'CIC_EVENT_CANCEL_REV_BUSY' ) );
check( 'cancel (B6): the count stored is the sign-ups plus B4\'s people, and only sign-ups get phase 2\'s email', strpos( $cx5, "cic_event_rev_counts( (string) \$row['id'] )['people']" ) !== false && strpos( $cx5, 'count( $rows ) + $rev_people' ) !== false && 1 === substr_count( $cx5, 'cic_signup_mail_args(' ) );
try { lift( $lc, 'cic_event_rev_told' ); } catch ( Throwable $e ) { check( 'cic_event_rev_told exists', false ); }
if ( function_exists( 'cic_event_rev_told' ) ) {
	check( 'told (fix 1): the people counted before, when nobody came in between', 2 === cic_event_rev_told( 2, 1, 1 ) && 0 === cic_event_rev_told( 0, 0, 0 ) );
	check( 'told (fix 1): someone who joined between the count and the lock is counted', 1 === cic_event_rev_told( 0, 1, 0 ) && 3 === cic_event_rev_told( 1, 2, 1 ) );
	check( 'told (fix 1): never fewer than the first count', 4 === cic_event_rev_told( 4, 0, 0 ) );
}
check( 'cancel (fix 1): the people are counted again after the Review Event\'s cancel, with the sessions it cancelled, and that is what is stored', ( $q3 = strpos( $cx5, 'cic_event_rev_told( $before, cic_event_rev_counts(' ) ) !== false && before( $cx5, "cic_rev_change( 'event_cancelled'", 'cic_event_rev_told( $before, cic_event_rev_counts(' ) && before( $cx5, "cic_rev_change( 'event_cancelled'", "\$done['sessions']" ) && before( $cx5, 'cic_event_rev_told( $before, cic_event_rev_counts(', "'cic_ev_cancel_mailed', \$mailed" ) );
preg_match( '/^function cic_event_restore\(.*?^}/ms', $lc5, $rx5 );
$rx5 = $rx5[0] ?? '';
check( 'restore (B6): a Review Event cancelled with its Event is made active again, before the keys go', ( $q2 = strpos( $rx5, "'status'  => 'active'" ) ) !== false && strpos( $rx5, 'cic_rev_with_event(' ) !== false && before( $rx5, "'status'  => 'active'", "delete_post_meta( \$id, 'cic_ev_cancelled' )" ) );
preg_match( "/'before_delete_post',.*?^\);/ms", $lc5, $bd );
check( 'delete (B8): an Event deleted permanently takes its Review Event and everything of it', strpos( $bd[0] ?? '', "cic_event_rev_delete( (string) \$row['id'] )" ) !== false );
preg_match( '/^function cic_event_rev_delete\(.*?^}/ms', $bks5 = (string) file_get_contents( $bk ), $rd );
$rd = $rd[0] ?? '';
check( 'delete (B8): answers, sessions, Reviewers, waitlist and the row go, under the Review Event\'s lock', strpos( $rd, 'cic_rev_with_event(' ) !== false && strpos( $rd, "'force' => true" ) !== false && before( $rd, "{\$t['answers']}", "\$t['sessions']," ) && strpos( $rd, "\$t['reviewers']," ) !== false && strpos( $rd, "\$t['waitlist']," ) !== false && strpos( $rd, "\$t['events']," ) !== false );
check( 'delete (B8): the count staff confirm includes the Review Event\'s Reviewers and Review Sessions', preg_match( '/^function cic_event_delete_counts\(.*?^}/ms', $lc5, $dc ) === 1 && strpos( $dc[0], 'cic_event_rev_counts(' ) !== false && strpos( $lc5, 'array_sum( cic_event_delete_counts( $id ) )' ) !== false );
$adm5 = (string) file_get_contents( "$core/events/admin.php" );
preg_match( '/^function cic_event_cancel_screen\(.*?^}/ms', $adm5, $cs5 );
check( 'cancel screen (B6): the sentence follows whether the Event has a Review Event', strpos( $cs5[0] ?? '', 'cic_event_cancel_sentence( cic_event_people( $id ), null !== cic_event_rev( $id ) )' ) !== false );
preg_match( '/^function cic_event_delete_screen\(.*?^}/ms', $adm5, $ds5 );
check( 'delete screen (B8): names the Reviewers and Review Sessions', strpos( $ds5[0] ?? '', 'cic_event_delete_counts( $id )' ) !== false && strpos( $adm5, "cic_event_delete_parts( \$c['signups'], \$c['reviewers'], \$c['sessions'] )" ) !== false );
$rlc = (string) file_get_contents( "$core/reviews/lifecycle.php" );
check( 'B7: booking and listing ask whether the Review Event\'s Event is live', preg_match( '/^function cic_rev_is_bookable\(.*?^}/ms', $rlc, $ib ) === 1 && strpos( $ib[0], 'cic_event_rev_live( $row )' ) !== false && preg_match( '/^function cic_rev_is_listed\(.*?^}/ms', $rlc, $il ) === 1 && strpos( $il[0], 'cic_event_rev_live( $row )' ) !== false );
$rev5 = (string) file_get_contents( "$core/reviews/events.php" );
check( 'B7: the old page address serves a row only while its Event is live', preg_match( '/^function cic_rev_requested\(.*?^}/ms', $rev5, $rq ) === 1 && strpos( $rq[0], 'cic_event_rev_live( $row )' ) !== false );
$rst5 = (string) file_get_contents( "$core/reviews/rest.php" );
check( 'B7: the public page data refuses a row whose Event is not live', preg_match( "#'/reviews/\(\?P<slug>.*?cic_rev_is_cancelled\( \\\$row \) \|\| ! cic_event_rev_live\( \\\$row \)#s", $rst5 ) === 1 );
check( 'B7: booking, and a Reviewer\'s or student\'s changes, refuse a Review Event whose Event is not live', substr_count( $rst5, 'cic_rev_rest_live(' ) >= 4 && preg_match( "#'/reviews/\(\?P<id>\[a-f0-9\]\{32\}\)/book'.*?cic_rev_rest_live\( \(string\) \\\$q\['id'\] \).*?cic_rev_book\(#s", $rst5 ) === 1 );
check( 'B7: Reviewer sign-up refuses a row that is not listed', strpos( (string) file_get_contents( "$core/reviews/reviewers.php" ), "cic_rev_is_cancelled( \$row ) || ! cic_rev_is_listed( \$row )" ) !== false );


/* Phase 3, task 4: the Event's page and the lists (B9, B10). */
$pn = ( new DateTimeImmutable( '2027-02-09 18:00', $tz ) )->getTimestamp();
check( 'slug (B9): Portfolio Night on 2027-02-09 is portfolio-night-2027-02-09', cic_rev_slug( 'Portfolio Night', $pn, $tz, [] ) === 'portfolio-night-2027-02-09' );
check( 'slug (B9): with that taken, -2', cic_rev_slug( 'Portfolio Night', $pn, $tz, [ 'portfolio-night-2027-02-09' ] ) === 'portfolio-night-2027-02-09-2' );
check( 'slug (B9): a long title is cut before the date, which always stays', preg_match( '/^[a-z0-9-]+-2027-02-09$/', $ls = cic_rev_slug( str_repeat( 'Long title ', 30 ), $pn, $tz, [] ) ) === 1 && strlen( $ls ) <= 141 && strpos( $ls, '--' ) === false );
$rid = '0123456789abcdef0123456789abcdef';
$vb  = [ 'state' => 'published', 'signup' => null, 'rev' => $rid, 'booking' => true ] + $v;
$hb  = ci_event_html( $vb, '' );
check( 'event page (task 4): a live Review Event gets the booking mount with its ID, and no sign-up mount', strpos( $hb, '<div class="ev-booking" data-ev-booking data-rev="' . $rid . '"></div>' ) !== false && strpos( $hb, 'data-ev-signup' ) === false );
check( 'event page (task 4): the booking mount wins over a sign-up the view should not have', strpos( ci_event_html( [ 'signup' => [ 'key' => $rid, 'ts' => 5 ] ] + $vb, '' ), 'data-ev-signup' ) === false );
check( 'event page (task 4): with rev empty, phase 2\'s page is unchanged', ci_event_html( [ 'rev' => '' ] + $vs, '' ) === ci_event_html( $vs, '' ) && ci_event_html( [ 'rev' => '' ] + $v, '<p>x</p>' ) === ci_event_html( $v, '<p>x</p>' ) );
check( 'event page (task 4): a Past Event keeps its booking area (surveys, own sessions: B7)', strpos( ci_event_html( [ 'state' => 'past' ] + $vb, '' ), 'data-rev="' . $rid . '"' ) !== false );
$hx = ci_event_html( [ 'state' => 'cancelled', 'rev' => '' ] + $vb, '' );
check( 'event page (B6): a Cancelled Event with booking says Cancelled and has no booking area, only a hidden place for "not available"', strpos( $hx, '>Cancelled</p>' ) !== false && strpos( $hx, '<div class="ev-booking" data-ev-booking data-rev="" hidden></div>' ) !== false && strpos( $hx, 'data-rev="' . $rid ) === false );
check( 'event page (task 4): the Review Event\'s ID is escaped', strpos( ci_event_html( [ 'rev' => '"><script>' ] + $vb, '' ), '<script>' ) === false );
$st4 = (string) file_get_contents( "$core/events/store.php" );
preg_match( '/^function cic_event_view\(.*?^}/ms', $st4, $ev4 );
$ev4 = $ev4[0] ?? '';
check( 'view (task 4): rev is the live row\'s ID, else empty; signup is null when rev is set', strpos( $ev4, "'rev'     => \$rev_id" ) !== false && strpos( $ev4, 'cic_event_rev_live( $row )' ) !== false && strpos( $ev4, "'cancelled' !== \$row['status']" ) !== false && preg_match( "/\\\$signup\s*=\s*''\s*===\s*\\\$rev_id\s*&&\s*cic_event_signup_open\(/", $ev4 ) === 1 && strpos( $ev4, "'booking' => (bool) \$facts['booking']" ) !== false );
$rv4 = (string) file_get_contents( "$core/reviews/events.php" );
preg_match( '/^function cic_rev_for_site\(.*?^}/ms', $rv4, $fs4 );
check( 'lists (B10): the Reviews page\'s own dates are the Review Events that are not an Event\'s (the Expo\'s)', strpos( $fs4[0] ?? '', "cic_event_rev_event_id( (string) \$r['uid'] ) > 0" ) !== false );
preg_match( '/^function cic_rev_requested\(.*?^}/ms', $rv4, $rq4 );
check( 'address (B9): the Reviews page address serves no Event\'s row', strpos( $rq4[0] ?? '', 'cic_rev_page_row( $slug )' ) !== false && preg_match( '/^function cic_rev_page_row\(.*?^}/ms', $rv4, $pr4 ) === 1 && strpos( $pr4[0], "cic_event_rev_event_id( (string) \$row['uid'] ) === 0" ) !== false && strpos( $pr4[0], "\$row['slug'] === \$slug" ) !== false );
check( 'address (B9): an Event under Portfolio Reviews is not mistaken for a Review Event by an Event row\'s slug', strpos( (string) file_get_contents( "$core/events/routes.php" ), 'fn( $slug ) => null !== cic_rev_page_row( $slug ),' ) !== false );
preg_match( '/^function cic_rev_front\(.*?^}/ms', $rv4, $fr4 );
check( 'page data (task 4): an Event page with booking gets its one Review Event, as the old page did', strpos( $fr4[0] ?? '', "is_singular( 'ci_event' )" ) !== false && strpos( $fr4[0], 'cic_event_view( $post )[\'rev\']' ) !== false && strpos( $fr4[0], 'cic_rev_public( $row ) + [' ) !== false );
check( 'no-cache (task 4): a survey link to an Event page is never cached', strpos( $rv4, "\$personal = isset( \$_GET['survey'] )" ) !== false && strpos( $rv4, "if ( \$personal && ( cic_rev_requested() || is_singular( 'ci_event' ) ) ) {\n\t\t\tcic_no_store();" ) !== false );
lift( "$core/events/store.php", 'cic_events_v3_slugs' );
$r3 = [
	[ 'id' => 'a', 'uid' => 'expo-4', 'slug' => wp_date( 'Y-m-d', $pn, $tz ) . '-portfolio-night', 'title' => 'Portfolio Night', 'start_ts' => $pn ],
	[ 'id' => 'b', 'uid' => 'event-9', 'slug' => 'event-9', 'title' => 'Portfolio Night', 'start_ts' => $pn ],
	[ 'id' => 'c', 'uid' => 'expo-5', 'slug' => 'old-c', 'title' => 'Portfolio Night', 'start_ts' => $pn ],
];
$s3 = cic_events_v3_slugs( $r3, $tz );
check( 're-slug (B9): Expo rows take the new form, an Event\'s row is left alone, a clash gets -2', $s3 === [ 'a' => 'portfolio-night-2027-02-09', 'c' => 'portfolio-night-2027-02-09-2' ] );
$r3b = array_map( fn( $r ) => isset( $s3[ $r['id'] ] ) ? [ 'slug' => $s3[ $r['id'] ] ] + $r : $r, $r3 );
check( 're-slug (B9): a second run changes nothing', cic_events_v3_slugs( $r3b, $tz ) === [] );
preg_match( '/^function cic_events_v3_reslug\(.*?^}/ms', $st4, $rs4 );
check( 're-slug (B9): a failed update leaves the option at 2, so it is tried again', strpos( $rs4[0] ?? '', "if ( \$failed ) {" ) !== false && before( $rs4[0], 'if ( $failed )', "update_option( 'cic_events_v', 3" ) );
check( 're-slug (B9): once, guarded by cic_events_v below 3, after the clear', strpos( $rs4[0] ?? '', "get_option( 'cic_events_v', 0 ) >= 3" ) !== false && strpos( $rs4[0], "update_option( 'cic_events_v', 3" ) !== false && strpos( $st4, "add_action( 'plugins_loaded', 'cic_events_v3_reslug', 7 );" ) !== false && strpos( (string) file_get_contents( "$ROOT/careers-industry-core/careers-industry-core.php" ), 'cic_events_v3_reslug();' ) !== false );
$re4 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/review-event.js" );
check( 'renderer (task 4): one renderer for the Expo\'s page and the Event\'s mount, its state kept per Review Event', strpos( $re4, "SECTION('reviews.event'" ) !== false && strpos( $re4, 'core: function (b)' ) !== false && preg_match( '/function scope\(id\) \{\s*if \(RS\.id !== id\)/', $re4 ) === 1 );
check( 'site.js (task 4): the Event page\'s booking mount is drawn by the Review Event section', strpos( $sjs, "if ($('[data-ev-booking]')) fillEvBooking();" ) !== false && strpos( $sjs, "renderSection({ s: 'reviews.event', c: 1, rev: m.getAttribute('data-rev') || '' })" ) !== false );
check( 'theme (task 4): an Event page with booking loads the Review Event script (its booking area, or a personal link\'s "not available")', strpos( (string) file_get_contents( "$theme/sections.php" ), "is_singular( 'ci_event' ) && function_exists( 'cic_event_view' ) && cic_event_view( (int) get_queried_object_id() )['booking']" ) !== false );
preg_match( '/^function cic_events_for_site_build\(.*?^}/ms', $ev5 = (string) file_get_contents( "$core/events.php" ), $sb4 );
check( 'lists (B10): an Event with a live Review Event links to its own page with the format', strpos( $sb4[0] ?? '', "'rev'    => cic_event_url( \$post )" ) !== false && strpos( $sb4[0], "'format' => cic_rev_format( \$row )" ) !== false );

/* Task 4, fix round 1: a redirect to an Event's own address keeps the visitor's query (personal links). */
lift( "$core/events/routes.php", 'cic_query_key_name' );
lift( "$core/events/routes.php", 'cic_event_redirect_to' );
$to4 = 'https://x.test/events/portfolio-reviews/night-2027-02-09/';
check( 'redirect query: none gives the bare address', cic_event_redirect_to( $to4, '' ) === $to4 && cic_event_redirect_to( $to4, '?' ) === $to4 );
check( 'redirect query: a Reviewer\'s link keeps r and t', cic_event_redirect_to( $to4, 'r=12&t=abc' ) === $to4 . '?r=12&t=abc' );
check( 'redirect query: internal routing variables are dropped', cic_event_redirect_to( $to4, 'ci_event=old-slug&survey=5&ci_rev=x&post_type=ci_event&name=n&page_id=3&p=4&preview=true&w=student' ) === $to4 . '?survey=5&w=student' && cic_event_redirect_to( $to4, 'ci_event=old-slug' ) === $to4 && cic_event_redirect_to( $to4, 'CI%5FEVENT=x&a=1' ) === $to4 . '?a=1' );
check( 'redirect query: encoded values, & and # inside values survive unchanged', cic_event_redirect_to( $to4, 't=a%26b%23c%2Bd%20e&w=x+y&u=%E2%9C%93' ) === $to4 . '?t=a%26b%23c%2Bd%20e&w=x+y&u=%E2%9C%93' );
check( 'redirect query: an address that is itself ?ci_event= gets & and keeps its #', cic_event_redirect_to( 'https://x.test/?ci_event=n', 'r=1' ) === 'https://x.test/?ci_event=n&r=1' && cic_event_redirect_to( $to4 . '#book', 'r=1' ) === $to4 . '?r=1#book' );
/* Fix round 2: a key PHP turns into a routing variable is dropped too (no redirect loop). */
try { lift( "$core/events/routes.php", 'cic_query_key_name' ); } catch ( Throwable $e ) { check( 'cic_query_key_name exists', false ); }
if ( function_exists( 'cic_query_key_name' ) ) {
	check( 'query key name: as PHP names it ( . space + and a lone [ become _ )', cic_query_key_name( 'ci.event' ) === 'ci_event' && cic_query_key_name( 'ci+event' ) === 'ci_event' && cic_query_key_name( 'ci%5Bevent' ) === 'ci_event' && cic_query_key_name( 'ci%2Eevent' ) === 'ci_event' && cic_query_key_name( 'ci%20event' ) === 'ci_event' && cic_query_key_name( '%20ci_event' ) === 'ci_event' );
	check( 'query key name: an array key is named by the part before [', cic_query_key_name( 'a[b]' ) === 'a' && cic_query_key_name( 'ci.event[x]' ) === 'ci_event' && cic_query_key_name( 'r' ) === 'r' );
}
foreach ( [ 'ci.event', 'ci+event', 'ci%5Bevent', 'ci%2Eevent', 'CI.Event', 'post.type', 'page.id', 'ci.event[0]' ] as $k4 ) {
	check( "redirect query: $k4= is dropped (PHP reads it as a routing variable)", cic_event_redirect_to( $to4, $k4 . '=old-slug&r=1' ) === $to4 . '?r=1' );
}
check( 'redirect query: a real array key is carried unchanged', cic_event_redirect_to( $to4, 'a[b]=1&a%5Bc%5D=2' ) === $to4 . '?a[b]=1&a%5Bc%5D=2' );
/* Fix round 3: the name is PHP's own (parse_str), so a NUL that cuts the name short cannot carry a routing variable on. */
foreach ( [ 'ci_event%00x', 'ci.event%00', 'ci_event%00', '%00ci_event', 'ci_event[%00]', 'a%00[b]' ] as $k5 ) {
	check( "redirect query: $k5= is dropped (a NUL in a key)", cic_event_redirect_to( $to4, $k5 . '=old-slug&r=1' ) === $to4 . '?r=1' );
}
check( 'query key name: from PHP\'s parser; a part naming nothing, or with a NUL in its key, names nothing', cic_query_key_name( 'ci_event%00x=1' ) === '' && cic_query_key_name( '=1' ) === '' && cic_query_key_name( 'ci[event=1' ) === 'ci_event' && cic_query_key_name( 'x=a%00b' ) === 'x' );
check( 'redirect query: r=33&t=abc and a[b]=1 are still carried, byte for byte; a part naming nothing is dropped', cic_event_redirect_to( $to4, 'r=33&t=abc&a[b]=1&=x' ) === $to4 . '?r=33&t=abc&a[b]=1' );
$rt4 = (string) file_get_contents( "$core/events/routes.php" );
check( 'redirect query: the 301 uses it, safely, and is not cached when it carries a query', strpos( $rt4, '$dest  = cic_event_redirect_to( $to, $query );' ) !== false && strpos( $rt4, "cic_no_store();\n\t\t\t}\n\t\t\twp_safe_redirect( \$dest, 301 );" ) !== false && substr_count( $rt4, 'wp_redirect(' ) === 0 );

/* Task 5: the staff screens point at the Event; what the calendar matching left goes (B11). */
foreach ( [ 'cic_event_booking_cell', 'cic_event_preset' ] as $fn ) {
	try { lift( "$core/events/admin.php", $fn ); } catch ( Throwable $e ) { check( "$fn exists", false ); }
}
if ( function_exists( 'cic_event_booking_cell' ) ) {
	check( 'booking cell: Reviewers and booked', cic_event_booking_cell( 3, 5 ) === 'Booking: 3 Reviewers, 5 booked' );
	check( 'booking cell: one Reviewer, none booked', cic_event_booking_cell( 1, 0 ) === 'Booking: 1 Reviewer, 0 booked' );
}
if ( function_exists( 'cic_event_preset' ) ) {
	$nf5 = [ 'type' => '', 'booking' => false, 'signup' => true, 'loc' => '' ];
	check( 'preset: a new Event opened with cic_new=review is a Portfolio Reviews Event with booking, sign-up off', cic_event_preset( $nf5, 'review', 'auto-draft' ) === [ 'type' => 'reviews', 'booking' => true, 'signup' => false, 'loc' => '' ] );
	check( 'preset: ignored on an existing Event, and for any other value', cic_event_preset( $nf5, 'review', 'draft' ) === $nf5 && cic_event_preset( $nf5, 'review', 'publish' ) === $nf5 && cic_event_preset( $nf5, '', 'auto-draft' ) === $nf5 && cic_event_preset( $nf5, 'other', 'auto-draft' ) === $nf5 );
}
try { lift( "$core/reviews/admin.php", 'cic_rev_admin_refusal' ); } catch ( Throwable $e ) { check( 'cic_rev_admin_refusal exists', false ); }
if ( function_exists( 'cic_rev_admin_refusal' ) ) {
	$own5 = 'Its date, time and place are the Event\'s. Change or cancel them there.';
	foreach ( [ 'shift', 'cancel_event' ] as $do5 ) {
		check( "staff screen: an Event's Review Event refuses $do5 (the Event owns it)", cic_rev_admin_refusal( $do5, [ 'uid' => 'event-12' ] ) === $own5 );
		check( "staff screen: the Expo's Review Event still takes $do5", cic_rev_admin_refusal( $do5, [ 'uid' => 'expo-3' ] ) === '' );
	}
	check( 'staff screen: an Event\'s Review Event keeps its settings, Reviewers and sessions', cic_rev_admin_refusal( 'settings', [ 'uid' => 'event-12' ] ) === '' && cic_rev_admin_refusal( 'move', [ 'uid' => 'event-12' ] ) === '' && cic_rev_admin_refusal( 'cancel', [ 'uid' => 'event-12' ] ) === '' );
}
$b11 = [ 'cic_rev_occurrences', 'cic_rev_sync_rows', 'cic_rev_calendar_decide', 'cic_rev_calendar_note', 'cic_rev_calendar_apply', 'cic_rev_keep', 'ci_e2e_rev_nosync' ];
$src5 = '';
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$ROOT/careers-industry-core", FilesystemIterator::SKIP_DOTS ) ) as $f5 ) {
	if ( substr( (string) $f5, -4 ) === '.php' && strpos( (string) $f5, '/vendor/' ) === false ) $src5 .= file_get_contents( (string) $f5 ) . "\n";
}
$src5 .= (string) file_get_contents( "$ROOT/tests/e2e/mu-plugins/ci-e2e.php" );
foreach ( $b11 as $fn ) check( "B11: $fn is gone (defined nowhere, called nowhere)", preg_match( '/\b' . preg_quote( $fn, '/' ) . '\b/', $src5 ) === 0 );
check( 'B11: no /shift-review helper', strpos( $src5, "'/shift-review" ) === false );
check( 'B11: no "missing" status, and no Keep decision, on the staff screens or in the lifecycle', strpos( (string) file_get_contents( "$core/reviews/admin.php" ) . file_get_contents( "$core/reviews/lifecycle.php" ), "'missing'" ) === false && strpos( $src5, "case 'keep':" ) === false );
/* Staff-facing words in inc/reviews/ never say Review Events come from a calendar (calendar invites and cancellations are another thing). */
$cal5 = [];
foreach ( glob( "$core/reviews/*.php" ) as $f5 ) {
	foreach ( token_get_all( (string) file_get_contents( $f5 ) ) as $tk ) {
		if ( is_array( $tk ) && in_array( $tk[0], [ T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE ], true ) && stripos( $tk[1], 'calendar' ) !== false ) {
			$left = preg_replace( '/VCALENDAR|calendar (invite|cancellation)s?|cancellation for the calendar/i', '', $tk[1] );
			if ( stripos( $left, 'calendar' ) !== false ) $cal5[] = basename( $f5 ) . ':' . $tk[2] . ' ' . substr( $tk[1], 0, 80 );
		}
	}
}
check( 'wording: no staff-facing string in inc/reviews/ says "calendar" for where Review Events come from' . ( $cal5 ? ' (' . implode( '; ', $cal5 ) . ')' : '' ), ! $cal5 );

/* Events phase 4, task 1: Duplicate makes a linked Draft copy; the copies are a Series (S1–S3). */
$se = "$core/events/series.php";
foreach ( [ 'cic_event_series_id', 'cic_event_duplicate_meta', 'cic_event_duplicate_times', 'cic_event_duplicate_form', 'cic_event_duplicate_rev_settings', 'cic_event_series_cell' ] as $fn ) {
	try { lift( $se, $fn ); } catch ( Throwable $e ) { check( "series: $fn exists", false ); }
}
if ( function_exists( 'cic_event_series_id' ) ) {
	check( 'series id: an Event in no Series starts one named after itself (S3)', 's412' === cic_event_series_id( 412, '' ) );
	check( 'series id: an Event already in a Series keeps it (S3)', 's412' === cic_event_series_id( 500, 's412' ) );
	check( 'series id: a new Series is new: s<original> carried by another Event names it after the copy', 's900' === cic_event_series_id( 412, '', true, 900 ) && 's412' === cic_event_series_id( 412, '', false, 900 ) );
	check( 'series id: an Event in a Series keeps it, whatever else carries s<itself>', 's300' === cic_event_series_id( 412, 's300', true, 900 ) );
}
$df = [ 'key' => str_repeat( 'a', 32 ), 'start' => 1801000000, 'end' => 1801003600, 'allday' => false, 'loc' => 'Room 1', 'desc' => 'Bring work.', 'type' => 'reviews', 'aud' => 'S', 'signup' => true, 'cap' => 12, 'link' => 'https://x.test/more', 'link_label' => 'Tickets', 'old_slugs' => [ 'a' ], 'cancelled' => 1700000000, 'cancel_mailed' => 3, 'booking' => true, 'series' => '' ];
if ( function_exists( 'cic_event_duplicate_meta' ) ) {
	$dm = cic_event_duplicate_meta( $df, 's412' );
	check( 'duplicate meta: no date (S2)', 0 === $dm['start'] && 0 === $dm['end'] );
	check( 'duplicate meta: the facts S1 copies', 12 === $dm['cap'] && true === $dm['signup'] && true === $dm['booking'] && 'reviews' === $dm['type'] && 'Room 1' === $dm['loc'] && 'Bring work.' === $dm['desc'] && 'S' === $dm['aud'] && 'https://x.test/more' === $dm['link'] && 'Tickets' === $dm['link_label'] && false === $dm['allday'] );
	check( 'duplicate meta: the Series as given', 's412' === $dm['series'] );
	check( 'duplicate meta: none of what S1 never copies', ! array_intersect( [ 'key', 'cancelled', 'cancel_mailed', 'old_slugs', 'first', 'refused', 'refused_in' ], array_keys( $dm ) ) );
	check( 'duplicate meta: exactly the allow-list', [ 'allday', 'aud', 'booking', 'cap', 'desc', 'end', 'link', 'link_label', 'loc', 'series', 'signup', 'start', 'type' ] === ( function ( $k ) { sort( $k ); return $k; } )( array_keys( $dm ) ) );
	check( 'duplicate meta: all day is copied', true === cic_event_duplicate_meta( [ 'allday' => true ] + $df, 's1' )['allday'] );
}
if ( function_exists( 'cic_event_duplicate_form' ) ) {
	lift( "$core/events/rules.php", 'cic_event_form_values' );
	$dform = cic_event_duplicate_form( $df, cic_event_duplicate_times( $df, null, '', $tz ) );
	check( 'duplicate form: the original\'s time of day, no date (S2)', '' === $dform['date'] && '' === $dform['end_date'] && wp_date( 'H:i', 1801000000, $tz ) === $dform['from'] && wp_date( 'H:i', 1801003600, $tz ) === $dform['to'] );
	check( 'duplicate form: the other fields as the form posts them', '' === $dform['allday'] && '1' === $dform['signup'] && '12' === $dform['cap'] && '1' === $dform['booking'] && 'Room 1' === $dform['loc'] && 'reviews' === $dform['type'] && 'S' === $dform['aud'] && 'Tickets' === $dform['link_label'] );
	check( 'duplicate form: an all-day Event has no times; unticked boxes are empty', ( $dfa = cic_event_duplicate_form( $dfa0 = [ 'allday' => true, 'signup' => false, 'booking' => false, 'cap' => 0 ] + $df, cic_event_duplicate_times( $dfa0, null, '', $tz ) ) ) && '1' === $dfa['allday'] && '' === $dfa['from'] && '' === $dfa['to'] && '' === $dfa['signup'] && '' === $dfa['booking'] && '' === $dfa['cap'] );
	check( 'duplicate form: no outside link, no label', '' === cic_event_duplicate_form( [ 'link' => '', 'link_label' => 'More information' ] + $df, [] )['link_label'] );
	$dl  = [ 'start' => 0, 'end' => 0 ] + $df; // an original with no date yet: a copy not yet given one
	$dty = [ 'from' => '16:00', 'to' => '17:30', 'allday' => '', 'loc' => 'Typed room', 'cap' => '99', 'date' => '2027-01-01' ];
	check( 'duplicate times: an original with a date gives its own (its form is not read)', [ 'from' => wp_date( 'H:i', 1801000000, $tz ), 'to' => wp_date( 'H:i', 1801003600, $tz ), 'allday' => false ] === cic_event_duplicate_times( $df, [ 'from' => '01:00' ] + $dty, '', $tz ) );
	check( 'duplicate times: one with no date gives the times its form keeps', [ 'from' => '16:00', 'to' => '17:30', 'allday' => false ] === cic_event_duplicate_times( $dl, $dty, '', $tz ) );
	check( 'duplicate times: nothing from a refused form (it is not a fact)', [ 'from' => '', 'to' => '', 'allday' => false ] === cic_event_duplicate_times( $dl, $dty, 'This Event was not published: Give the event a date.', $tz ) );
	check( 'duplicate times: no form, no times', [ 'from' => '', 'to' => '', 'allday' => false ] === cic_event_duplicate_times( $dl, '', '', $tz ) );
	check( 'duplicate times: all day as its form keeps it, with no times', [ 'from' => '', 'to' => '', 'allday' => true ] === cic_event_duplicate_times( $dl, [ 'allday' => '1' ] + $dty, '', $tz ) );
	check( 'duplicate times: a time that is not HH:MM is none', [ 'from' => '', 'to' => '17:30', 'allday' => false ] === cic_event_duplicate_times( $dl, [ 'from' => '4pm<script>' ] + $dty, '', $tz ) );
	$dlf = cic_event_duplicate_form( $dl, cic_event_duplicate_times( $dl, $dty, '', $tz ) );
	check( 'duplicate times: only the time of day comes from its form; the rest are the facts', '16:00' === $dlf['from'] && 'Room 1' === $dlf['loc'] && '12' === $dlf['cap'] && '' === $dlf['date'] );
	if ( function_exists( 'cic_event_form_typed' ) ) {
		$dt = cic_event_form_typed( cic_event_duplicate_meta( $df, 's1' ) + $df, $dform );
		check( 'duplicate form: the Details box reads it back as the copy\'s facts and times', $dt['values']['from'] === $dform['from'] && '' === $dt['values']['date'] && 12 === $dt['facts']['cap'] && true === $dt['facts']['booking'] && 'Room 1' === $dt['facts']['loc'] );
	}
}
if ( function_exists( 'cic_event_duplicate_rev_settings' ) ) {
	$rs1 = cic_event_duplicate_rev_settings( [ 'len' => '30', 'gap' => 5, 'format' => 'virtual', 'per_student' => 2, 'book_days' => 10, 'close_hours' => 12, 'approve_all' => 1, 'zoom' => 'https://zoom.us/j/1', 'signup_close' => 5 ] );
	check( 'duplicate settings: the seven booking settings, typed; nothing else (no Zoom link)', [ 'len' => 30, 'gap' => 5, 'format' => 'virtual', 'per_student' => 2, 'book_days' => 10, 'close_hours' => 12, 'approve_all' => true ] === $rs1 );
	check( 'duplicate settings: missing ones are left out (the defaults apply)', [ 'len' => 25 ] === cic_event_duplicate_rev_settings( [ 'len' => 25 ] ) );
}
if ( function_exists( 'cic_event_series_cell' ) ) {
	check( 'series cell: a dash when in no Series, or alone in it', '—' === cic_event_series_cell( 0 ) && '—' === cic_event_series_cell( 1 ) );
	check( 'series cell: N dates', '3 dates' === cic_event_series_cell( 3 ) && '2 dates' === cic_event_series_cell( 2 ) );
}
$ses = is_file( $se ) ? (string) file_get_contents( $se ) : '';
check( 'the plugin loads series.php after booking.php and before admin.php', ( $p4 = strpos( $main, "inc/events/series.php" ) ) !== false && before( $main, "inc/events/booking.php", "inc/events/series.php" ) && before( $main, "inc/events/series.php", "inc/events/admin.php" ) );
preg_match( '/^function cic_event_duplicate\(.*?^}/ms', $ses, $dup );
$dup = $dup[0] ?? '';
check( 'duplicate: staff only, Events only', strpos( $dup, "current_user_can( 'manage_options' )" ) !== false && strpos( $dup, "'ci_event' !== \$post->post_type" ) !== false );
check( 'duplicate: always a Draft, with the title, the free area and the same photo', strpos( $dup, "'post_status'  => 'draft'" ) !== false && strpos( $dup, 'post_content' ) !== false && strpos( $dup, 'set_post_thumbnail(' ) !== false );
check( 'duplicate: the meta comes from the allow-list, never from all the original\'s meta', strpos( $dup, 'cic_event_duplicate_meta(' ) !== false && strpos( $dup, 'get_post_meta( $id )' ) === false && strpos( $dup, 'get_post_custom' ) === false && strpos( $dup, 'cic_event_save_facts(' ) !== false );
check( 'duplicate: a new Series is new: whether s<original> is taken (any state, the Trash included) is asked, and the Series is set after the insert', strpos( $dup, "cic_event_series_taken( 's' . \$id, \$id )" ) !== false && before( $dup, 'wp_insert_post(', 'cic_event_series_id(' ) && preg_match( "/^function cic_event_series_taken\\(.*?^}/ms", $ses, $tk ) === 1 && strpos( $tk[0], "post_status" ) === false && strpos( $tk[0], "'ci_event'" ) !== false );
check( 'duplicate: the time of day of a dateless original from its form, only without a refusal', strpos( $dup, "cic_event_duplicate_times( \$facts, get_post_meta( \$id, '_cic_ev_refused_in', true ), (string) get_post_meta( \$id, '_cic_ev_refused', true )" ) !== false );
check( 'duplicate: the copy has its own key; the original joins the Series when it had none', strpos( $dup, "'cic_ev_key', cic_event_key( \$copy )" ) !== false && strpos( $dup, "update_post_meta( \$id, 'cic_ev_series'" ) !== false );
check( 'duplicate: the times go to the form\'s prefill, with no refusal message (S2)', strpos( $dup, "update_post_meta( \$copy, '_cic_ev_refused_in'" ) !== false && strpos( $dup, "update_post_meta( \$copy, '_cic_ev_refused'," ) === false );
check( 'duplicate: the Review Event\'s booking settings travel in _cic_ev_rev_settings', strpos( $dup, "'_cic_ev_rev_settings'" ) !== false && strpos( $dup, 'cic_event_duplicate_rev_settings(' ) !== false );
foreach ( [ 'duplicate' => 'Duplicate', 'unlink' => 'Unlink' ] as $a4 => $w4 ) {
	preg_match( "/'admin_post_cic_event_$a4',.*?^\\t\\}\\n\\);/ms", $ses, $h4 );
	$h4 = $h4[0] ?? '';
	check( "$a4: a POST only, with its per-Event nonce, staff only", strpos( $h4, "'POST' !== strtoupper(" ) !== false && strpos( $h4, "check_admin_referer( 'cic_event_{$a4}_' . \$id )" ) !== false && strpos( $h4, "current_user_can( 'manage_options' )" ) !== false );
}
check( 'duplicate: the notice on the copy\'s edit screen', strpos( $ses, "'Duplicated. Give this one its date, then publish it.'" ) !== false );
$bks4 = (string) file_get_contents( $bk );
preg_match( '/^function cic_event_rev_ensure\(.*?^}/ms', $bks4, $en4 );
$en4 = $en4[0] ?? '';
check( 'ensure: a new row takes the settings a duplicate carried, then they go', strpos( $en4, "get_post_meta( \$event_id, '_cic_ev_rev_settings', true )" ) !== false && strpos( $en4, "delete_post_meta( \$event_id, '_cic_ev_rev_settings' )" ) !== false );
$st5 = (string) file_get_contents( "$core/events/store.php" );
check( 'store: the Series is a fact, registered, \'\' when none', strpos( $st5, "'series'        => 'string'" ) !== false && strpos( $st5, "'series'        => (string) \$get( 'series', '' )" ) !== false );
check( 'query: the series argument', strpos( $st5, "'key'   => 'cic_ev_series'" ) !== false );
$adm6 = (string) file_get_contents( "$core/events/admin.php" );
preg_match( '/^function cic_events_admin_page\(.*?^}/ms', $adm6, $lp6 );
$lp6 = $lp6[0] ?? '';
check( 'All events: the Series column, the Duplicate row action and the series filter', strpos( $lp6, '<th>Series</th>' ) !== false && strpos( $lp6, 'cic_event_duplicate_button(' ) !== false && strpos( $lp6, "\$_GET['series']" ) !== false && strpos( $lp6, 'cic_event_series_cell(' ) !== false );
preg_match( '/^function cic_event_details_box\(.*?^}/ms', $adm6, $bx6 );
check( 'details box: Duplicate, the Series row, and the notice for this Event', strpos( $bx6[0] ?? '', 'cic_event_series_box(' ) !== false && strpos( $bx6[0] ?? '', 'cic_event_flash_show( true, (int) $post->ID )' ) !== false );
check( 'details box: Duplicate for any saved Event, the Series row with Unlink', strpos( $ses, '>Duplicate</button>' ) !== false && strpos( $ses, 'Unlink from this Series' ) !== false && strpos( $ses, 'No date yet' ) !== false );
preg_match( '/^function cic_event_apply\(.*?^}/ms', $adm6, $ap6 );
check( 'apply: a Draft saved with no date keeps the times typed, over the facts as saved, with no message (S2)', preg_match( "/if \\( \\\$dateless && ! \\\$publishing && empty\\( \\\$clean\\['allday'\\] \\).*?update_post_meta\\( \\\$post_id, '_cic_ev_refused_in', wp_slash\\( cic_event_duplicate_form\\( \\\$clean, cic_event_duplicate_times\\( \\\$clean, \\\$in, '', cic_ev_tz\\(\\) \\) \\) \\) \\);/s", $ap6[0] ?? '' ) === 1 );
check( 'e2e helper: event-duplicate', strpos( (string) file_get_contents( "$ROOT/tests/e2e/mu-plugins/ci-e2e.php" ), "'/event-duplicate'" ) !== false );

/* Events phase 4, task 2: a Series is one entry on a list (S4); Other dates on an Event's page (S5); the Expo on Fairs & Events (S11). */
$tz7 = new DateTimeZone( 'America/Chicago' );
$at7 = fn( string $d ) => ( new DateTime( $d . ' 16:00', $tz7 ) )->getTimestamp();
$ev7 = [ 'key' => str_repeat( 'b', 32 ), 'title' => 'Clinic', 'url' => 'https://x.test/events/workshops/clinic/', 'img' => '', 'start' => $at7( '2027-02-09' ), 'end' => $at7( '2027-02-09' ) + 3600, 'allday' => false, 'loc' => '', 'desc' => '', 'type' => 'workshops', 'aud' => 'S', 'signup' => true ];
check( 'row: series is the Series ID, \'\' when none', cic_event_row( $ev7, $at7( '2027-01-01' ), $tz7 )['series'] === '' && cic_event_row( [ 'series' => 's412' ] + $ev7, $at7( '2027-01-01' ), $tz7 )['series'] === 's412' );
lift( "$core/events/rules.php", 'cic_event_rows_folded' );
$rw7 = fn( string $id, string $d, string $series, string $page = 'workshops' ) => [ 'id' => $id, 'date' => $d, 'ts' => $at7( $d ), 't' => 'T ' . $id, 'page' => $page, 'series' => $series, 'url' => "https://x.test/e/$id/" ];
$f7  = cic_event_rows_folded( [ $rw7( 'a', '2027-02-09', 's1' ), $rw7( 'x', '2027-02-12', '' ), $rw7( 'b', '2027-02-16', 's1' ), $rw7( 'c', '2027-02-23', 's1' ), $rw7( 'd', '2027-03-02', 's1' ), $rw7( 'e', '2027-03-09', 's1' ) ], $tz7 );
check( 'fold: five of a Series and one other make two entries, in order, led by the first', array_column( $f7, 'id' ) === [ 'a', 'x' ] );
check(
	'fold: the Series entry has its first three dates, each with its own address, and 2 more',
	( $f7[0]['dates'] ?? null ) === [
		[ 'd' => 'Feb 9', 'url' => 'https://x.test/e/a/' ],
		[ 'd' => 'Feb 16', 'url' => 'https://x.test/e/b/' ],
		[ 'd' => 'Feb 23', 'url' => 'https://x.test/e/c/' ],
	] && 2 === ( $f7[0]['more'] ?? null ) && 'T a' === $f7[0]['t']
);
check( 'fold: a row in no Series is untouched, with no dates', ( $f7[1]['dates'] ?? null ) === [] && 0 === ( $f7[1]['more'] ?? null ) && $f7[1]['t'] === 'T x' );
$g7 = cic_event_rows_folded( [ $rw7( 'a', '2027-02-09', 's1' ), $rw7( 'b', '2027-02-16', 's1', 'speakers' ) ], $tz7 );
check( 'fold: the same Series on two pages is not folded', array_column( $g7, 'id' ) === [ 'a', 'b' ] && [] === $g7[0]['dates'] && [] === $g7[1]['dates'] );
$au7 = cic_event_rows_folded( [ [ 'aud' => 'S' ] + $rw7( 'a', '2027-02-09', 's1' ), [ 'aud' => 'P' ] + $rw7( 'b', '2027-02-16', 's1' ), [ 'aud' => 'S' ] + $rw7( 'c', '2027-02-23', 's1' ) ], $tz7 );
check(
	'fold: a member for another audience is its own entry; the others fold without its date',
	array_column( $au7, 'id' ) === [ 'a', 'b' ] && $au7[0]['dates'] === [
		[ 'd' => 'Feb 9', 'url' => 'https://x.test/e/a/' ],
		[ 'd' => 'Feb 23', 'url' => 'https://x.test/e/c/' ],
	] && 0 === $au7[0]['more'] && [] === $au7[1]['dates'] && 'P' === $au7[1]['aud']
);
$nw7 = $at7( '2027-02-10' );
$on7 = cic_event_rows_folded(
	[
		cic_event_row( [ 'series' => 's1', 'key' => 'k1', 'url' => 'https://x.test/e/1/', 'start' => $at7( '2027-02-03' ) - 16 * 3600, 'end' => $at7( '2027-02-13' ) - 16 * 3600, 'allday' => true ] + $ev7, $nw7, $tz7 ),
		cic_event_row( [ 'series' => 's1', 'key' => 'k2', 'url' => 'https://x.test/e/2/', 'start' => $at7( '2027-02-17' ) - 16 * 3600, 'end' => $at7( '2027-02-20' ) - 16 * 3600, 'allday' => true ] + $ev7, $nw7, $tz7 ),
	],
	$tz7
);
check( 'fold: an Event that is On now leads its Series, dated today, keeping its real start for sign-up', 1 === count( $on7 ) && 'k1' === $on7[0]['id'] && true === $on7[0]['on'] && '2027-02-10' === $on7[0]['date'] && $at7( '2027-02-03' ) - 16 * 3600 === $on7[0]['ts'] && [ 'Feb 10', 'Feb 17' ] === array_column( $on7[0]['dates'], 'd' ) );
$o7 = cic_event_rows_folded( [ $rw7( 'a', '2027-02-09', 's1' ) ], $tz7 );
check( 'fold: one Event of a Series is an ordinary entry', 1 === count( $o7 ) && [] === $o7[0]['dates'] && 0 === $o7[0]['more'] );
$h7 = cic_event_rows_folded( [ $rw7( 'a', '2027-02-09', 's1' ), $rw7( 'b', '2027-02-16', 's1' ) ], $tz7 );
check( 'fold: two of a Series, two dates and none more', 1 === count( $h7 ) && 2 === count( $h7[0]['dates'] ) && 0 === $h7[0]['more'] );
$vo7 = [ 'state' => 'published', 'others' => [ [ 'when' => 'Tue, Feb 16 · 4–5 pm', 'url' => 'https://x.test/e/b/?a=1&b=2' ], [ 'when' => 'Feb 23 <b>', 'url' => 'https://x.test/e/c/' ] ] ] + $v;
$ho7 = ci_event_html( $vo7, '<p>free area</p>' );
check( 'event page: Other dates, each linking to its page, escaped, after the free area', strpos( $ho7, '<section class="wrap ev-others"><h2>Other dates</h2><ul>' ) !== false && strpos( $ho7, 'href="https://x.test/e/b/?a=1' ) !== false && strpos( $ho7, '?a=1&b=2"' ) === false && strpos( $ho7, 'Tue, Feb 16 · 4–5 pm' ) !== false && strpos( $ho7, 'Feb 23 &lt;b&gt;' ) !== false && strpos( $ho7, '<b>' ) === false && before( $ho7, '<p>free area</p>', 'ev-others' ) );
$evp7 = (string) file_get_contents( "$core/events.php" );
check( 'lists: the page data, the editor and /ci/v1/events read the folded list with the Expo', strpos( (string) file_get_contents( "$theme/setup.php" ), "cic_events_for_lists()" ) !== false && strpos( (string) file_get_contents( "$theme/sections.php" ), "cic_events_for_lists()" ) !== false && strpos( $evp7, 'new WP_REST_Response( cic_events_for_lists() )' ) !== false && strpos( $evp7, 'return cic_event_rows_folded( $rows, cic_ev_tz() );' ) !== false );
lift( "$core/events/rules.php", 'cic_event_rows_with_expo' );
$xn7 = $at7( '2027-01-01' );
$xr7 = [ $rw7( 'a', '2027-02-09', '' ), $rw7( 'b', '2027-02-16', '' ), $rw7( 'c', '2027-02-23', '' ) ];
$xe7 = [ 'id' => 3, 'title' => 'Illinois Design Expo', 'venue' => 'Krannert Center', 'status' => 'published', 'start_ts' => $at7( '2027-02-16' ), 'end_ts' => $at7( '2027-02-16' ) + 6 * 3600 ];
$xo7 = cic_event_rows_with_expo( $xr7, $xe7, 'https://x.test/events/illinois-design-expo/', $xn7, $tz7 );
check( 'expo entry: a public Expo still to come lands in date order (after an Event at the same start)', array_column( $xo7, 'id' ) === [ 'a', 'b', '', 'c' ] && 'expo' === $xo7[2]['type'] );
check( 'expo entry: no id, no page, no sign-up, linking to the Expo page, its title, place and day', '' === $xo7[2]['id'] && '' === $xo7[2]['page'] && false === $xo7[2]['signup'] && 'https://x.test/events/illinois-design-expo/' === $xo7[2]['url'] && 'Illinois Design Expo' === $xo7[2]['t'] && 'Krannert Center' === $xo7[2]['loc'] && '2027-02-16' === $xo7[2]['date'] && '' === $xo7[2]['series'] );
check( 'expo entry: first on an empty list', array_column( cic_event_rows_with_expo( [], $xe7, '', $xn7, $tz7 ), 'type' ) === [ 'expo' ] );
check( 'expo entry: none for a Draft, a Cancelled, a past-status or a finished Expo, or none at all', cic_event_rows_with_expo( $xr7, [ 'status' => 'draft' ] + $xe7, '', $xn7, $tz7 ) === $xr7 && cic_event_rows_with_expo( $xr7, [ 'status' => 'cancelled' ] + $xe7, '', $xn7, $tz7 ) === $xr7 && cic_event_rows_with_expo( $xr7, [ 'status' => 'past' ] + $xe7, '', $xn7, $tz7 ) === $xr7 && cic_event_rows_with_expo( $xr7, $xe7, '', $xe7['end_ts'], $tz7 ) === $xr7 && cic_event_rows_with_expo( $xr7, null, '', $xn7, $tz7 ) === $xr7 );
check( 'expo entry: one that has started and is not over is still listed', 'expo' === ( cic_event_rows_with_expo( [], $xe7, '', $xe7['start_ts'] + 60, $tz7 )[0]['type'] ?? '' ) );
check( 'lists: the Expo decision is the pure one', strpos( $evp7, 'cic_event_rows_with_expo( (array) cic_events_for_site(), $expo, $url, time(), cic_ev_tz() )' ) !== false );
check( 'lists: sign-up, the account page and the staff Sign-ups screen keep one row per Event', strpos( (string) file_get_contents( "$core/accounts/signups.php" ), 'cic_events_for_lists' ) === false && strpos( (string) file_get_contents( "$core/accounts/manage.php" ), 'cic_events_for_lists' ) === false && strpos( (string) file_get_contents( "$core/accounts/admin.php" ), 'cic_events_for_lists' ) === false );
preg_match( '/^function cic_event_view\(.*?^}/ms', (string) file_get_contents( "$core/events/store.php" ), $vw7 );
check( 'view: others are the Series\' other Events that are Published, not Cancelled, not Past, at most 12', strpos( $vw7[0] ?? '', 'cic_event_series_members( $facts[\'series\'], $id )' ) !== false && strpos( $vw7[0] ?? '', "'published' !== cic_event_state(" ) !== false && strpos( $vw7[0] ?? '', 'count( $others ) >= 12' ) !== false && strpos( $vw7[0] ?? '', "'others'  => \$others" ) !== false );
$js7 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/site.js" );
check( 'theme: a folded entry draws its dates; the Expo entry stays off the home page and alumni lists', strpos( $js7, "x.dates || [], x.more || 0]" ) !== false && substr_count( $js7, "'</h3>' + evDates(e) + '" ) === 2 && strpos( $js7, "e.dt >= today && e.type !== 'expo'" ) !== false && strpos( (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/alumni.js" ), "e.type !== 'expo'" ) !== false );
check( 'event page: no Other dates when there are none', strpos( ci_event_html( [ 'others' => [] ] + $vo7, '' ), 'ev-others' ) === false && strpos( ci_event_html( $v, '' ), 'ev-others' ) === false );

/* Phase 4, task 3: the Site calendar (S6–S9) and Add to calendar (S10). */
lift( "$core/advising.php", 'cic_ics_fold' );
foreach ( [ 'cic_event_cal_utf8', 'cic_event_cal_stamp', 'cic_event_cal_plain', 'cic_event_cal_entry', 'cic_event_cal_text', 'cic_event_cal_window', 'cic_event_cal_expo_shown', 'cic_event_cal_path_ok', 'cic_event_cal_filename' ] as $fn ) {
	try { lift( "$core/events/calendar.php", $fn ); } catch ( Throwable $e ) { check( "calendar: $fn exists", false ); }
}
if ( function_exists( 'cic_event_cal_entry' ) && function_exists( 'cic_event_cal_text' ) ) {
	$tz8  = new DateTimeZone( 'America/Chicago' );
	$at8  = fn( $s ) => ( new DateTimeImmutable( $s, $tz8 ) )->getTimestamp();
	$e8   = [ 'uid' => 'k1@x.test', 'title' => 'Portfolio clinic', 'start' => $at8( '2027-02-09 16:00' ), 'end' => $at8( '2027-02-09 17:00' ), 'allday' => false, 'loc' => 'Room 145', 'desc' => 'Bring three pieces.', 'url' => 'https://x.test/events/workshops/clinic/', 'modified' => $at8( '2027-01-02 09:30' ), 'cancelled' => false, 'tz' => $tz8 ];
	$l8   = cic_event_cal_entry( $e8 );
	check( 'calendar entry: a timed Event in UTC, its UID and title', in_array( 'DTSTART:20270209T220000Z', $l8, true ) && in_array( 'DTEND:20270209T230000Z', $l8, true ) && in_array( 'UID:k1@x.test', $l8, true ) && in_array( 'SUMMARY:Portfolio clinic', $l8, true ) );
	check( 'calendar entry: BEGIN to END, the stamp and last change from the Event\'s last change, the place and the page', 'BEGIN:VEVENT' === $l8[0] && 'END:VEVENT' === end( $l8 ) && in_array( 'DTSTAMP:20270102T153000Z', $l8, true ) && in_array( 'LAST-MODIFIED:20270102T153000Z', $l8, true ) && in_array( 'LOCATION:Room 145', $l8, true ) && in_array( 'URL:https://x.test/events/workshops/clinic/', $l8, true ) && in_array( 'DESCRIPTION:Bring three pieces.\n\nhttps://x.test/events/workshops/clinic/', $l8, true ) );
	check( 'calendar entry: no attendee, organiser or alarm', ! preg_grep( '/^(ATTENDEE|ORGANIZER|BEGIN:VALARM)/', $l8 ) );
	$ad8 = cic_event_cal_entry( [ 'allday' => true, 'start' => $at8( '2027-03-03' ), 'end' => $at8( '2027-03-04' ) ] + $e8 );
	check( 'calendar entry: an all-day day is a DATE that ends the next day', in_array( 'DTSTART;VALUE=DATE:20270303', $ad8, true ) && in_array( 'DTEND;VALUE=DATE:20270304', $ad8, true ) && ! preg_grep( '/^DT(START|END):/', $ad8 ) );
	check( 'calendar entry: three all-day days end the day after the last', in_array( 'DTEND;VALUE=DATE:20270306', cic_event_cal_entry( [ 'allday' => true, 'start' => $at8( '2027-03-03' ), 'end' => $at8( '2027-03-06' ) ] + $e8 ), true ) );
	$dst8 = cic_event_cal_entry( [ 'allday' => true, 'start' => $at8( '2027-03-14' ), 'end' => $at8( '2027-03-15' ) ] + $e8 );
	check( 'calendar entry: all day on the day clocks change is still one day', in_array( 'DTSTART;VALUE=DATE:20270314', $dst8, true ) && in_array( 'DTEND;VALUE=DATE:20270315', $dst8, true ) );
	check( 'calendar entry: 11:30 pm Chicago is the next UTC day', in_array( 'DTSTART:20270210T053000Z', cic_event_cal_entry( [ 'start' => $at8( '2027-02-09 23:30' ), 'end' => $at8( '2027-02-10 00:30' ) ] + $e8 ), true ) );
	$h8 = cic_event_cal_entry( [ 'title' => "Meet, greet; repeat\\now\nEND:VEVENT", 'loc' => "A;B,\r\nBEGIN:VEVENT", 'desc' => '' ] + $e8 );
	check( 'calendar entry: a hostile title is one SUMMARY property, escaped', in_array( 'SUMMARY:Meet\, greet\; repeat\\\\now\nEND:VEVENT', $h8, true ) && 1 === count( array_keys( $h8, 'END:VEVENT', true ) ) && 1 === count( preg_grep( '/^SUMMARY:/', $h8 ) ) && ! preg_grep( "/[\r\n]/", $h8 ) );
	check( 'calendar entry: a hostile place cannot start an entry', in_array( 'LOCATION:A\;B\,\nBEGIN:VEVENT', $h8, true ) && 1 === count( array_keys( $h8, 'BEGIN:VEVENT', true ) ) );
	check( 'calendar entry: tags stripped and entities decoded from the text', in_array( 'SUMMARY:Tom & Jerry’s <b> night', cic_event_cal_entry( [ 'title' => 'Tom &amp; Jerry&#8217;s &lt;b&gt; <i>night</i><script>x()</script>' ] + $e8 ), true ) );
	check( 'calendar entry: Cancelled is STATUS:CANCELLED; otherwise not', in_array( 'STATUS:CANCELLED', cic_event_cal_entry( [ 'cancelled' => true ] + $e8 ), true ) && ! in_array( 'STATUS:CANCELLED', $l8, true ) );
	check( 'calendar entry: no place, no LOCATION', ! preg_grep( '/^LOCATION/', cic_event_cal_entry( [ 'loc' => '  ' ] + $e8 ) ) );
	$long8 = str_repeat( 'abcdefghij', 50 );
	$d8    = preg_grep( '/^DESCRIPTION:/', cic_event_cal_entry( [ 'desc' => $long8 ] + $e8 ) );
	check( 'calendar entry: the description is its first 300 characters, a blank line, then the page', [ 'DESCRIPTION:' . substr( $long8, 0, 300 ) . '\n\nhttps://x.test/events/workshops/clinic/' ] === array_values( $d8 ) );
	check( 'calendar entry: 300 characters, not bytes', in_array( 'DESCRIPTION:' . str_repeat( 'é', 300 ) . '\n\nhttps://x.test/events/workshops/clinic/', cic_event_cal_entry( [ 'desc' => str_repeat( 'é', 400 ) ] + $e8 ), true ) );
	check( 'calendar entry: a page address cannot carry a line break', in_array( 'URL:https://x.test/a/BEGIN:VEVENT', cic_event_cal_entry( [ 'url' => "https://x.test/a/\r\nBEGIN:VEVENT" ] + $e8 ), true ) );
	$t8 = cic_event_cal_text( [ cic_event_cal_entry( [ 'title' => str_repeat( 'Long title ✨ ', 16 ) ] + $e8 ) ], 'Careers & Industry events' );
	$ls8 = explode( "\r\n", $t8 );
	check( 'calendar text: begins and ends the calendar, ending CRLF', 0 === strpos( $t8, "BEGIN:VCALENDAR\r\n" ) && "END:VCALENDAR\r\n" === substr( $t8, -15 ) && '' === array_pop( $ls8 ) );
	check( 'calendar text: no line over 75 bytes; every line ends CRLF', ! array_filter( $ls8, fn( $x ) => strlen( $x ) > 75 ) && false === strpos( str_replace( "\r\n", '', $t8 ), "\n" ) && false === strpos( str_replace( "\r\n", '', $t8 ), "\r" ) );
	check( 'calendar text: a fold does not split a character', ! array_filter( $ls8, fn( $x ) => ! mb_check_encoding( $x, 'UTF-8' ) ) );
	check( 'calendar text: the header lines, in order', array_slice( $ls8, 0, 8 ) === [ 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Careers & Industry//Site calendar//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:Careers & Industry events', 'REFRESH-INTERVAL;VALUE=DURATION:PT1H', 'X-PUBLISHED-TTL:PT1H' ] );
	check( 'calendar text: the name is calendar text', false !== strpos( cic_event_cal_text( [], "A, B;\nC" ), "X-WR-CALNAME:A\\, B\;\\nC\r\n" ) );
	check( 'calendar text: a one-Event download has no name and asks for no refresh', false === strpos( cic_event_cal_text( [ $l8 ], 'x', false ), 'X-WR-CALNAME' ) && false === strpos( cic_event_cal_text( [ $l8 ], 'x', false ), 'REFRESH-INTERVAL' ) && 1 === substr_count( cic_event_cal_text( [ $l8 ], 'x', false ), 'BEGIN:VEVENT' ) );
	// read back with the plugin's own calendar reader
	$p8 = cic_ics_parse(
		cic_event_cal_text(
			[
				cic_event_cal_entry( [ 'title' => str_repeat( 'Long title ✨ ', 16 ) ] + $e8 ),
				cic_event_cal_entry( [ 'uid' => 'k2@x.test', 'title' => 'Day', 'allday' => true, 'start' => $at8( '2027-03-14' ), 'end' => $at8( '2027-03-15' ) ] + $e8 ),
				cic_event_cal_entry( [ 'uid' => 'k3@x.test', 'title' => 'Three days', 'allday' => true, 'start' => $at8( '2027-03-03' ), 'end' => $at8( '2027-03-06' ), 'cancelled' => true ] + $e8 ),
			],
			'x'
		)
	);
	check( 'calendar text: the plugin\'s reader reads every entry back with its start, end and title', 3 === count( $p8 ) && [ 'k1@x.test', 'k2@x.test', 'k3@x.test' ] === array_column( $p8, 'uid' ) && rtrim( str_repeat( 'Long title ✨ ', 16 ) ) === $p8[0]['summary'] && $e8['start'] === $p8[0]['start']->getTimestamp() && $e8['end'] === $p8[0]['end']->getTimestamp() && true === $p8[1]['allday'] && $at8( '2027-03-14' ) === $p8[1]['start']->getTimestamp() && $at8( '2027-03-15' ) === $p8[1]['end']->getTimestamp() && $at8( '2027-03-06' ) === $p8[2]['end']->getTimestamp() && true === $p8[2]['cancelled'] && false === $p8[1]['cancelled'] );
}
/* Task 3's review, the four Minors: a Restore is newer than its cancel, no DTEND at or before DTSTART, no stray byte reaches the folding, the Expo's UID is its own. */
if ( function_exists( 'cic_event_cal_entry' ) && function_exists( 'cic_event_cal_stamp' ) ) {
	$m9 = $at8( '2027-01-02 09:30' );
	$c9 = $at8( '2027-01-05 10:00' ); // cancelled
	$r9 = $at8( '2027-01-06 11:00' ); // restored: cic_ev_cancelled gone, _cic_ev_touched set
	$lm = fn( $lines ) => (string) current( preg_grep( '/^LAST-MODIFIED:/', $lines ) );
	$cancelled9 = cic_event_cal_entry( [ 'modified' => cic_event_cal_stamp( $m9, $c9, $c9 ), 'cancelled' => true ] + $e8 );
	$restored9  = cic_event_cal_entry( [ 'modified' => cic_event_cal_stamp( $m9, 0, $r9 ) ] + $e8 );
	check( 'calendar stamp: the latest of modified, cancelled and touched', cic_event_cal_stamp( 5, 9, 7 ) === 9 && cic_event_cal_stamp( 5, 0, 7 ) === 7 && cic_event_cal_stamp( 8, 0, 0 ) === 8 );
	check( 'calendar stamp: restored after cancelled is later than the cancelled entry', $lm( $restored9 ) > $lm( $cancelled9 ) && 'LAST-MODIFIED:' . gmdate( 'Ymd\THis\Z', $r9 ) === $lm( $restored9 ) && in_array( 'DTSTAMP:' . gmdate( 'Ymd\THis\Z', $r9 ), $restored9, true ) );
	$z9 = cic_event_cal_entry( [ 'end' => $e8['start'] ] + $e8 );
	$b9 = cic_event_cal_entry( [ 'end' => $e8['start'] - 3600 ] + $e8 );
	check( 'calendar entry: a timed end not after the start has no DTEND (RFC 5545), its DTSTART kept', ! preg_grep( '/^DTEND/', $z9 ) && ! preg_grep( '/^DTEND/', $b9 ) && in_array( 'DTSTART:20270209T220000Z', $z9, true ) && preg_grep( '/^DTEND:/', $l8 ) );
	check( 'calendar entry: an all-day end at its start still ends the next day', in_array( 'DTEND;VALUE=DATE:20270304', cic_event_cal_entry( [ 'allday' => true, 'start' => $at8( '2027-03-03' ), 'end' => $at8( '2027-03-03' ) ] + $e8 ), true ) );
	$bad9 = str_repeat( "\x80", 200 );
	$t9   = cic_event_cal_text( [ cic_event_cal_entry( [ 'uid' => $bad9, 'url' => $bad9, 'title' => $bad9, 'loc' => $bad9, 'desc' => $bad9 ] + $e8 ) ], $bad9 );
	check( 'calendar text: 200 bytes of 0x80 in every value give valid UTF-8 lines of at most 75 bytes, and return', (bool) preg_match( '//u', $t9 ) && ! array_filter( explode( "\r\n", $t9 ), fn( $x ) => strlen( $x ) > 75 ) && 1 === substr_count( $t9, 'BEGIN:VEVENT' ) );
	check( 'calendar utf8: valid text unchanged, a stray byte replaced', 'Café ✨' === cic_event_cal_utf8( 'Café ✨' ) && 'a?b' === cic_event_cal_utf8( "a\x80b" ) );
}
$cal9 = (string) @file_get_contents( "$core/events/calendar.php" );
check( 'routes: a change of type pages flushes the rules and clears the cached lists and Site calendar with them', 1 === preg_match( '/flush_rewrite_rules\( false \);\s*cic_ev_site_bust\(\);/', (string) @file_get_contents( "$core/events/routes.php" ) ) );
$lif9 = (string) @file_get_contents( "$core/events/lifecycle.php" );
try { lift( "$core/events/calendar.php", 'cic_event_cal_expo_uids' ); } catch ( Throwable $e ) { check( 'cic_event_cal_expo_uids exists', false ); }
if ( function_exists( 'cic_event_cal_expo_uids' ) ) {
	check( 'calendar: the Expo entry is site-expo-<id>, never the Attendee invite\'s expo-<id>', [ 'expo' => 'site-expo-12@ci.test', 'review' => 'site-expo-12-review@ci.test' ] === cic_event_cal_expo_uids( 12, 'ci.test' ) );
}
check( 'calendar: both Expo entries take their UIDs from cic_event_cal_expo_uids() (the Expo\'s ID), never the Review Event\'s row id', false !== strpos( $cal9, "'uid'       => \$uids['expo']," ) && false !== strpos( $cal9, "'uid'       => \$uids['review']," ) && false === strpos( $cal9, "\$row['id'] . '@'" ) && false === strpos( $cal9, "=> 'expo-' ." ) );
check( 'calendar: UID and URL go through cic_event_cal_utf8()', false !== strpos( $cal9, "cic_ics_escape( cic_event_cal_utf8( \$e['uid']" ) && false !== strpos( $cal9, "cic_event_cal_utf8( \$e['url']" ) );
check( 'calendar: an entry\'s stamp reads _cic_ev_touched; Cancel and Restore set it', false !== strpos( $cal9, "cic_event_cal_stamp(" ) && false !== strpos( $cal9, "'_cic_ev_touched'" ) && 2 === substr_count( $lif9, "update_post_meta( \$id, '_cic_ev_touched', time() )" ) );
check( 'duplicate: _cic_ev_touched is not a fact and is never copied', false === strpos( (string) @file_get_contents( "$core/events/series.php" ), '_cic_ev_touched' ) );
if ( function_exists( 'cic_event_cal_window' ) ) {
	$n8 = 1800000000;
	check( 'calendar window: ended 29 days ago, in; 31 days ago, out; upcoming, in', cic_event_cal_window( $n8 - 29 * 86400, 0, $n8 ) && ! cic_event_cal_window( $n8 - 31 * 86400, 0, $n8 ) && cic_event_cal_window( $n8 + 86400, 0, $n8 ) );
	check( 'calendar window: cancelled 29 days ago with its end next month, in; cancelled 31 days ago, out, whatever its end', cic_event_cal_window( $n8 + 30 * 86400, $n8 - 29 * 86400, $n8 ) && ! cic_event_cal_window( $n8 + 30 * 86400, $n8 - 31 * 86400, $n8 ) );
}
if ( function_exists( 'cic_event_cal_expo_shown' ) ) {
	$n8 = 1800000000;
	$x8 = [ 'id' => 3, 'status' => 'published', 'start_ts' => $n8 + 86400, 'end_ts' => $n8 + 90000 ];
	check( 'calendar Expo: a public one still to come, or over less than 30 days, is in', cic_event_cal_expo_shown( $x8, $n8 ) && cic_event_cal_expo_shown( [ 'start_ts' => $n8 - 29 * 86400 - 3600, 'end_ts' => $n8 - 29 * 86400 ] + $x8, $n8 ) && cic_event_cal_expo_shown( [ 'status' => 'past', 'start_ts' => $n8 - 86400, 'end_ts' => $n8 - 80000 ] + $x8, $n8 ) );
	check( 'calendar Expo: a Draft, a Cancelled, a dateless or long-over one, or none, is out', ! cic_event_cal_expo_shown( [ 'status' => 'draft' ] + $x8, $n8 ) && ! cic_event_cal_expo_shown( [ 'status' => 'cancelled' ] + $x8, $n8 ) && ! cic_event_cal_expo_shown( [ 'start_ts' => 0 ] + $x8, $n8 ) && ! cic_event_cal_expo_shown( [ 'start_ts' => $n8 - 40 * 86400, 'end_ts' => $n8 - 31 * 86400 ] + $x8, $n8 ) && ! cic_event_cal_expo_shown( null, $n8 ) );
}
if ( function_exists( 'cic_event_cal_path_ok' ) && function_exists( 'cic_event_cal_filename' ) ) {
	check( 'calendar address: only the home address or site-calendar.ics answers', cic_event_cal_path_ok( '' ) && cic_event_cal_path_ok( 'site-calendar.ics' ) && cic_event_cal_path_ok( '/site-calendar.ics/' ) && ! cic_event_cal_path_ok( 'about' ) && ! cic_event_cal_path_ok( 'events/workshops/clinic' ) );
	check( 'download name: letters, digits and hyphens of the slug, .ics', 'portfolio-clinic-2.ics' === cic_event_cal_filename( 'portfolio-clinic-2' ) && 'caf-night.ics' === cic_event_cal_filename( 'caf%c3%a9-night' ) && 'event.ics' === cic_event_cal_filename( '";=%20' ) && 'abc.ics' === cic_event_cal_filename( "a\"b\r\nc" ) );
}
$cal8 = (string) @file_get_contents( "$core/events/calendar.php" );
$plug8 = (string) file_get_contents( "$ROOT/careers-industry-core/careers-industry-core.php" );
check( 'calendar: loaded after series.php', false !== strpos( $plug8, "inc/events/calendar.php" ) && before( $plug8, "inc/events/series.php", "inc/events/calendar.php" ) );
check( 'calendar: served with its type, cache and robots headers; the download as an attachment', false !== strpos( $cal8, "'Content-Type: text/calendar; charset=utf-8'" ) && false !== strpos( $cal8, "'Cache-Control: public, max-age=900'" ) && false !== strpos( $cal8, "'X-Robots-Tag: noindex'" ) && false !== strpos( $cal8, "'X-Content-Type-Options: nosniff'" ) && false !== strpos( $cal8, 'Content-Disposition: attachment; filename="' ) );
check( 'calendar: Published Events only, never one with a password; the free area is never read', false !== strpos( $cal8, "'post_status'      => 'publish'" ) && false !== strpos( $cal8, "'has_password'     => false" ) && false === strpos( $cal8, 'post_content' ) && false === strpos( $cal8, 'cic_event_people' ) );
check( 'calendar: its rule is at site-calendar.ics, and the rules are flushed once for it', false !== strpos( $cal8, "add_rewrite_rule( '^site-calendar\\.ics$', 'index.php?ci_calendar=1', 'top' )" ) && false !== strpos( (string) file_get_contents( "$core/events/routes.php" ), "\$sig = 'cal1|' . implode(" ) );
check( 'calendar: every Event change clears its cache', (bool) preg_match( "/function cic_ev_site_bust\(\) \{[^}]*delete_transient\( 'cic_ev_cal' \)/", (string) file_get_contents( "$core/events.php" ) ) );
if ( function_exists( 'cic_event_redirect_to' ) ) {
	check( 'redirect query: ci_calendar is a routing variable; ics=1 is carried on', cic_event_redirect_to( 'https://x.test/e/', 'ci_calendar=1&ics=1' ) === 'https://x.test/e/?ics=1' );
}
preg_match( '/^function cic_event_view\(.*?^}/ms', (string) file_get_contents( "$core/events/store.php" ), $vw8 );
check( 'view: ics is the download address for a Published Event that is not Cancelled or Past, else empty', false !== strpos( $vw8[0] ?? '', "'ics'     => \$ics" ) && false !== strpos( $vw8[0] ?? '', "'published' === \$state" ) );
$va8 = [ 'state' => 'published', 'ics' => 'https://x.test/events/clinic/?ics=1&x="' ] + $v;
$ha8 = ci_event_html( $va8, '' );
check( 'event page: Add to calendar after the outside link, its address escaped (as esc_url() does: & as &#038;, the quote dropped)', false !== strpos( $ha8, '<a class="btn ghost" href="https://x.test/events/clinic/?ics=1&#038;x=">Add to calendar</a>' ) && before( $ha8, 'example.org/r', 'Add to calendar' ) );
check( 'event page: no Add to calendar without the address', false === strpos( ci_event_html( [ 'ics' => '' ] + $va8, '' ), 'Add to calendar' ) && false === strpos( ci_event_html( $v, '' ), 'Add to calendar' ) );
$evj8 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/events.js" );
check( 'Fairs & Events: Subscribe (webcal) and Copy the address end the list, in both forms of the section', 2 === substr_count( $evj8, "' + evSubscribe() + '" ) && false !== strpos( $evj8, "replace(/^https?:\\/\\//i, 'webcal://')" ) && false !== strpos( $evj8, "T('Fairs & events|The season › Subscribe', 'Subscribe in your calendar app')" ) && false !== strpos( $evj8, "T('Fairs & events|The season › Copy the address', 'Copy the address')" ) );
check( 'Fairs & Events: the page data carries the Site calendar\'s address', false !== strpos( (string) file_get_contents( "$theme/setup.php" ), "\$data['calendar'] = function_exists( 'cic_event_cal_url' ) ? cic_event_cal_url() : '';" ) );

/* A page or redirect carrying a personal link is never stored, on every supported WordPress: cic_no_store() sends WordPress's
	no-cache headers and then Cache-Control with no-store and private (WordPress 6.6 sends those only to signed-in people),
	and the personal and token-bearing responses use it, not nocache_headers() alone. */
preg_match( '/^function cic_no_store\(.*?^}/ms', (string) file_get_contents( "$core/helpers.php" ), $ns9 );
check( 'no-store helper: no-cache headers, then Cache-Control with no-store and private', false !== strpos( $ns9[0] ?? '', 'nocache_headers();' ) && false !== strpos( $ns9[0] ?? '', "header( 'Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private' );" ) && before( $ns9[0] ?? '', 'nocache_headers();', "header( 'Cache-Control:" ) );
$ns9_sites = [
	'reviews/events.php'    => [ 'unknown or closed Review Event page' => "status_header( 404 );\n\t\t\tcic_no_store();", 'survey and Reviewer links on a Review Event or Event page' => "if ( \$personal && ( cic_rev_requested() || is_singular( 'ci_event' ) ) ) {\n\t\t\tcic_no_store();" ],
	'events/routes.php'     => [ 'an Event\'s redirect that carries a query' => "if ( \$dest !== \$to ) {\n\t\t\t\tcic_no_store();" ],
	'reviews/rest.php'      => [ 'the Reviewer\'s portfolio redirect' => "cic_no_store();\n\t\t\t\t\twp_redirect( cic_rev_portfolio_link( \$s ) );" ],
	'expo/reps.php'         => [ 'Representative, Panel and signed Expo links' => "in_array( (int) \$page->ID, array_map( 'intval', get_post_ancestors( \$id ) ), true ) ) ) {\n\t\t\tcic_no_store();" ],
	'accounts/external.php' => [ 'the email confirmation link' => "\$t   = sanitize_text_field( wp_unslash( \$_GET['t'] ?? '' ) );\n\t\tcic_no_store();\n\t\t\$signin = function_exists", 'the two-step reset link' => "\$t   = sanitize_text_field( wp_unslash( \$_GET['t'] ?? '' ) );\n\t\tcic_no_store();\n\t\t\$signin = cic_signin_url();" ],
	'accounts/orgs.php'     => [ 'the organization email link' => "\$t   = sanitize_text_field( wp_unslash( \$_GET['t'] ?? '' ) );\n\t\tcic_no_store();" ],
	'accounts/convert.php'  => [ 'the personal email link' => "\$t   = sanitize_text_field( wp_unslash( \$_GET['t'] ?? '' ) );\n\t\tcic_no_store();" ],
	'accounts/files.php'    => [ 'the signed file link' => "\$sig   = sanitize_text_field( wp_unslash( \$_GET['s'] ?? '' ) );\n\t\tcic_no_store();" ],
];
foreach ( $ns9_sites as $f => $want ) {
	$src9 = (string) file_get_contents( "$core/$f" );
	foreach ( $want as $what => $needle ) check( "no-store: $what ($f) uses cic_no_store()", false !== strpos( $src9, $needle ) );
}
check( 'no-store: the survey and Reviewer link check reads survey, or r and t together', false !== strpos( (string) file_get_contents( "$core/reviews/events.php" ), "\$personal = isset( \$_GET['survey'] ) || ( isset( \$_GET['r'], \$_GET['t'] ) );" ) );

/* Audit 2026-11-22, accounts (task 1). */
/** The body of a top-level function in a file, or '' when it isn't there. */
function fn_body( $file, $fn ) {
	return preg_match( '/^function ' . preg_quote( $fn, '/' ) . '\s*\(.*?^}/ms', (string) file_get_contents( $file ), $m ) ? $m[0] : '';
}
$ext26 = (string) file_get_contents( "$core/accounts/external.php" );
// S8: a run of wrong passwords that stops for 15 minutes starts again from one, as an unknown email's count does
lift( "$core/accounts/external.php", 'cic_fails_next' );
$T1 = 1700000000;
$f1 = cic_fails_next( [], $T1 );
check( 'fails: the first wrong try counts one, no lock', 1 === $f1['n'] && 0 === $f1['until'] && $T1 === $f1['at'] );
$f4 = [ 'n' => 4, 'until' => 0, 'at' => $T1 ];
check( 'fails: a fifth try within 15 minutes of the last locks for 15 minutes', 5 === cic_fails_next( $f4, $T1 + 14 * 60 )['n'] && $T1 + 14 * 60 + 15 * 60 === cic_fails_next( $f4, $T1 + 14 * 60 )['until'] );
check( 'fails: four old tries and 16 minutes quiet: the next counts one', 1 === cic_fails_next( $f4, $T1 + 16 * 60 )['n'] && 0 === cic_fails_next( $f4, $T1 + 16 * 60 )['until'] );
check( 'fails: a count saved before the window (no time) starts again', 1 === cic_fails_next( [ 'n' => 4, 'until' => 0 ], $T1 )['n'] );
check( 'fails: after a lock ends, the next try counts one', 1 === cic_fails_next( [ 'n' => 5, 'until' => $T1 - 1, 'at' => $T1 - 900 ], $T1 )['n'] );
check( 'fails: during a lock, a try keeps it locked', cic_fails_next( [ 'n' => 5, 'until' => $T1 + 60, 'at' => $T1 - 60 ], $T1 )['n'] >= 5 );
// S9: a per-person bucket is the account's alone; a per-connection one is the client address's, through cic_client_ip
lift( "$core/helpers.php", 'cic_client_ip' );
lift( "$core/helpers.php", 'cic_rate_key' );
$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
$rk1 = cic_rate_key( 'file', 7 );
$rk3 = cic_rate_key( 'join' );
$_SERVER['REMOTE_ADDR'] = '192.0.2.2';
check( 'rate key: a per-person bucket doesn\'t change with the address', $rk1 === cic_rate_key( 'file', 7 ) && $rk1 !== cic_rate_key( 'file', 8 ) );
check( 'rate key: a per-connection bucket follows the address', $rk3 !== cic_rate_key( 'join' ) && cic_rate_key( 'join' ) === cic_rate_key( 'join' ) );
check( 'rate key: per-person and per-connection buckets never share a key', cic_rate_key( 'file', 7 ) !== cic_rate_key( 'file' ) );
check( 'client address: REMOTE_ADDR, through the cic_client_ip filter', '192.0.2.2' === cic_client_ip() && false !== strpos( fn_body( "$core/helpers.php", 'cic_client_ip' ), "apply_filters( 'cic_client_ip'" ) );
unset( $_SERVER['REMOTE_ADDR'] );
check( 'rate limits and the wp-login count read the client address from cic_client_ip()', false !== strpos( fn_body( "$core/helpers.php", 'cic_rate_key' ), 'cic_client_ip()' ) && false !== strpos( fn_body( "$core/security.php", 'cic_login_key' ), 'cic_client_ip()' ) && false === strpos( fn_body( "$core/security.php", 'cic_login_key' ), 'REMOTE_ADDR' ) );
$ha7 = fn_body( "$core/security.php", 'cic_htaccess_apply' );
check( 'htaccess: a write that fails records nothing (the Setup check doesn\'t claim compression is on)', false !== strpos( $ha7, "if ( ! insert_with_markers( \$f, 'Careers & Industry', \$on ? cic_htaccess_rules() : [] ) ) {\n\t\treturn false;" ) && before( $ha7, 'if ( ! insert_with_markers(', "'state' => \$on ? 'on' : 'off'," ) );
// S14: an invitation with an address works only for that address
if ( ! defined( 'CIC_INVITE_ROLE_LABELS' ) ) define( 'CIC_INVITE_ROLE_LABELS', [ 'employer' => 'Employer Partner', 'community' => 'Community Partner', 'alumni' => 'Alumni', 'student' => 'Student' ] );
lift( "$core/accounts/external.php", 'cic_email_domain' );
lift( "$core/accounts/invites.php", 'cic_invite_allows' );
$inv14 = (object) [ 'role' => 'alumni', 'org_id' => 0, 'email' => 'ada@example.com' ];
check( 'invite: another address is refused', '' !== cic_invite_allows( $inv14, [ 'role' => 'alumni', 'email' => 'eve@example.com' ] ) );
check( 'invite: the invited address is allowed, in any letter case', '' === cic_invite_allows( $inv14, [ 'role' => 'alumni', 'email' => 'Ada@Example.com' ] ) );
check( 'invite: one with no address still checks the role only', '' === cic_invite_allows( (object) [ 'role' => 'alumni', 'org_id' => 0, 'email' => '' ], [ 'role' => 'alumni', 'email' => 'eve@example.com' ] ) && '' !== cic_invite_allows( $inv14, [ 'role' => 'employer', 'email' => 'ada@example.com' ] ) );
// Bug fixes (accounts, A2)
check( 'invite: its message is plain text (the Join page shows it with textContent), so an & is not &amp;', false !== strpos( cic_invite_allows( (object) [ 'role' => 'alumni', 'org_id' => 0, 'email' => 'a&b@example.com' ], [ 'role' => 'alumni', 'email' => 'eve@example.com' ] ), 'for a&b@example.com.' ) && false === strpos( fn_body( "$core/accounts/invites.php", 'cic_invite_allows' ), 'esc_html(' ) );
$is_a2 = fn_body( "$core/accounts/invites.php", 'cic_invite_send' );
check( 'invite: the same-day duplicate check counts student invitations (saved as student) too', false !== strpos( $is_a2, "status IN ('sent','student') AND created > %s" ) && false !== strpos( $is_a2, "'status'     => \$role === 'student' ? 'student' : 'sent'," ) );
if ( ! defined( 'CIC_FREE_DOMAINS' ) && preg_match( '/^const CIC_FREE_DOMAINS = (\[.*?\]);$/m', $ext26, $fd_a2 ) ) define( 'CIC_FREE_DOMAINS', eval( 'return ' . $fd_a2[1] . ';' ) );
lift( "$core/accounts/external.php", 'cic_is_free_email' );
lift( "$core/accounts/orgs.php", 'cic_clean_domains' );
check( 'org domains: an item after ", " or in capitals loses its https://, www. or @', [ 'acme.com', 'beta.com', 'gamma.com', 'delta.com', 'zeta.com' ] === cic_clean_domains( explode( ',', 'acme.com, https://beta.com/jobs, www.gamma.com, @delta.com, HTTPS://WWW.Zeta.com, gmail.com' ) ) );
$sd_a2 = fn_body( "$core/accounts/submissions.php", 'cic_sub_decide' );
check( 'job decision: an edited note keeps its line breaks', false !== strpos( $sd_a2, "'note' === \$k ? sanitize_textarea_field( \$edits[ \$k ] ) : sanitize_text_field( \$edits[ \$k ] )" ) );
check( 'job decision: only a pending job or proposal is decided (a decline no longer passes for any job)', false !== strpos( $sd_a2, "if ( ( get_post_meta( \$pid, 'cic_status', true ) ?: 'pending' ) !== 'pending' ) {" ) && before( $sd_a2, "!== 'pending' ) {", 'if ( $job && $edits ) {' ) && false === strpos( $sd_a2, "'closed'" ) );
$sf_a2 = fn_body( "$core/accounts/submissions.php", 'cic_subs_for' );
check( 'account page: a record sent for an organization the person has left is not listed', false !== strpos( $sf_a2, "\$o = (int) get_post_meta( \$pid, 'cic_org', true );" ) && false !== strpos( $sf_a2, "return ! \$o || get_post_type( \$o ) !== 'ci_org' || \$o === \$org;" ) );
$sn_a2 = fn_body( "$core/accounts/seniors.php", 'cic_seniors_daily' );
check( 'seniors: the month is marked only when the email was queued', false !== strpos( $sn_a2, '$queued = cic_email_queue(' ) && before( $sn_a2, 'if ( $queued ) {', "update_user_meta( \$u->ID, 'cic_senior_mailed', \$month );" ) );
$rp_a2 = block( (string) file_get_contents( "$core/accounts/rest.php" ), "'/me/profile'", '[' );
$rp_tail = substr( $rp_a2, (int) strpos( $rp_a2, 'if ( $errs ) {' ) );
$rp_head = substr( $rp_a2, 0, (int) strpos( $rp_a2, 'if ( $errs ) {' ) );
check( 'profile: nothing is saved before every field has passed (a 400 changes nothing); faculty and partners, who have no checks, save in their own branch', '' !== $rp_a2 && false !== strpos( $rp_a2, '$meta = [];' ) && 2 === substr_count( $rp_head, 'update_user_meta(' ) && before( $rp_head, 'update_user_meta( $uid, $k, $v );', '$errs = [];' ) && before( $rp_tail, 'return cic_bad(', 'update_user_meta( $uid, $k, $v );' ) );
$su_a2 = (string) file_get_contents( "$core/accounts/signups.php" );
check( 'waitlist: ordered by when each joined (a sign-up again keeps its old row and id), in the promotion, the account page and the staff list', false !== strpos( fn_body( "$core/accounts/signups.php", 'cic_signup_promote' ), "status = 'waitlist' ORDER BY created ASC, id ASC LIMIT 1" ) && false !== strpos( fn_body( "$core/accounts/signups.php", 'cic_signup_list' ), "AND ( created < %s OR ( created = %s AND id < %d ) )" ) && false !== strpos( fn_body( "$core/accounts/signups.php", 'cic_signup_people' ), 'ORDER BY status ASC, created ASC, id ASC' ) && false !== strpos( fn_body( "$core/accounts/signups.php", 'cic_signup_add_locked' ), "'created'    => \$now," ) );
$pm_a2 = (string) file_get_contents( "$core/accounts/perms.php" );
check( 'permissions: a save with no overrides deletes the key, and the list reads only non-empty ones', false !== strpos( $pm_a2, "delete_user_meta( \$uid, 'cic_perm_over' );" ) && false !== strpos( $pm_a2, "'value'   => [ '', 'a:0:{}' ]," ) && false === strpos( $pm_a2, "'meta_compare' => 'EXISTS'" ) );
$og_a2 = (string) file_get_contents( "$core/accounts/orgs.php" );
check( 'organization: ticking Listed says why when the waiting request could not be approved', before( $og_a2, "\$res = cic_org_list_decide( \$id, true );", "cic_flash( 'warning', 'Not Listed: ' . \$res->get_error_message() );" ) );
$em_a2 = substr( $og_a2, (int) strpos( $og_a2, "if ( empty( \$_GET['cic_empmail'] ) ) {" ), 3000 );
check( 'work email link: opening it only asks; the button confirms and uses the link up', in_order( strpos( $em_a2, 'if ( ! cic_is_post() ) {' ), strpos( $em_a2, "cic_link_use( \$uid, 'empmail', \$t, false )" ), strpos( $em_a2, '<form method="post">' ), strpos( $em_a2, "cic_link_use( \$uid, 'empmail', \$t ) )" ), strpos( $em_a2, "\$r['status'] = 'pending';" ) ) );
$vf_a5 = substr( $ext26, (int) strpos( $ext26, "if ( empty( \$_GET['cic_verify'] ) ) {" ), 3000 );
check( 'email confirmation link: opening it only asks; the button confirms and uses the link up, so a mail scanner can\'t confirm a sign-up', in_order( strpos( $vf_a5, 'if ( ! cic_is_post() ) {' ), strpos( $vf_a5, "cic_link_use( \$uid, 'verify', \$t, false )" ), strpos( $vf_a5, '<form method="post">' ), strpos( $vf_a5, "cic_link_use( \$uid, 'verify', \$t ) )" ), strpos( $vf_a5, "update_user_meta( \$uid, 'cic_email_ok', time() );" ) ) );
$ed_a2 = fn_body( "$core/accounts/orgs.php", 'cic_emp_decide' );
check( 'Employer Partner decision: read and written under one lock, emailed after it', in_order( strpos( $ed_a2, 'cic_lock( $lock, 5 )' ), strpos( $ed_a2, '$r = cic_emp_req( $uid );' ), strpos( $ed_a2, 'cic_org_create(' ), strpos( $ed_a2, "update_user_meta( \$uid, 'cic_emp_req', \$r );" ), strpos( $ed_a2, 'cic_unlock( $lock );' ), strpos( $ed_a2, 'cic_email(' ) ) );
$ad_a2 = fn_body( "$core/accounts/core.php", 'cic_acct_decide' );
check( 'account decision: read and written under one lock, so a second press refuses instead of making a second organization; emailed after it', in_order( strpos( $ad_a2, 'cic_lock( $lock, 5 )' ), strpos( $ad_a2, "\$st = get_user_meta( \$uid, 'cic_status', true );" ), strpos( $ad_a2, "( \$approve ? 'approved' : 'declined' ) === \$st" ), strpos( $ad_a2, 'cic_org_create(' ), strpos( $ad_a2, "update_user_meta( \$uid, 'cic_status', 'approved' );" ), strpos( $ad_a2, 'cic_unlock( $lock );' ), strpos( $ad_a2, 'cic_acct_mail_decision(' ) ) );
/* Section fields an editor can type keep quotes (ci_text_plain() strips only tags), so none goes into an attribute as typed. */
$sj_a3 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/site.js" );
check( 'site.js: a ways tile\'s colour is only hot or dark, never the typed text, in its class', str_contains( $sj_a3, "(w.tone === 'hot' || w.tone === 'dark' ? ' ' + w.tone : '')" ) && ! str_contains( $sj_a3, "(w.tone ? ' ' + w.tone : '')" ) );
$cr_a3 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/credit.js" );
check( 'credit.js: a fact\'s count and decimal places are numbers before they go in data-count and data-dec', str_contains( $cr_a3, 'var c = parseFloat(f.c), dec = parseInt(f.dec, 10);' ) && ! str_contains( $cr_a3, "' data-count=\"' + f.c + '\"'" ) && ! str_contains( $cr_a3, "' data-dec=\"' + f.dec + '\"'" ) );
$ac_a4 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/account.js" );
check( 'account.js: the invitations list and the organization\'s members (other people\'s emails) are private screens for analytics', str_contains( $ac_a4, "sec('Your <i>invitations</i>', '', list, true)" ) && str_contains( block( $ac_a4, 'function orgTab() {' ), "Tell Industry Relations</a>.</p>', true)" ) );
// S26: a two-step key is never stored readable; one stored that way before still reads
lift( "$core/accounts/external.php", 'cic_seal' );
lift( "$core/accounts/external.php", 'cic_unseal' );
$sl = cic_seal( 'JBSWY3DPEHPK3PXP' );
check( 'seal: an authenticator key is encrypted and reads back', 0 === strpos( $sl, 'g:' ) && 'JBSWY3DPEHPK3PXP' === cic_unseal( $sl ) );
check( 'seal: a key stored unencrypted before still reads', 'JBSWY3DPEHPK3PXP' === cic_unseal( 'p:' . base64_encode( 'JBSWY3DPEHPK3PXP' ) ) );
$seal_src = fn_body( "$core/accounts/external.php", 'cic_seal' );
check( 'seal: without OpenSSL, or when encryption fails, it gives nothing rather than base64', false === strpos( $seal_src, "'p:'" ) && false !== strpos( $seal_src, "! function_exists( 'openssl_encrypt' )" ) && false !== strpos( $seal_src, 'false === $ct' ) );
$seal_calls = substr_count( $ext26, 'cic_seal( $secret )' );
check( 'seal: every place that seals an authenticator key refuses when it can\'t be sealed (setting up, switching, and confirming each)', 4 === $seal_calls && $seal_calls === preg_match_all( "/\\\$sealed = cic_seal\\( \\\$secret \\);\\n\\t+if \\( '' === \\\$sealed \\) \\{\\n\\t+return cic_bad\\( CIC_2FA_NO_SEAL \\);/", $ext26 ) );
// S1: WordPress's users route changes accounts only for people who manage them; an external account's changed email is unconfirmed
$sec1 = (string) file_get_contents( "$core/security.php" );
$s1   = block( $sec1, "add_filter(\n\t'rest_request_before_callbacks',", '(' );
check( 'users route: writes to /wp/v2/users need list_users and end in a refusal, reads stay open', '' !== $s1 && false !== strpos( $s1, "current_user_can( 'list_users' )" ) && false !== strpos( $s1, "'/wp/v2/users'" ) && false !== strpos( $s1, "[ 'GET', 'HEAD', 'OPTIONS' ]" ) && false !== strpos( $s1, "return new WP_Error( 'rest_forbidden'" ) );
check( 'users route: your own account takes only meta and locale (never email, password or any other field), not a delete or a sub-route', false !== strpos( $s1, "in_array( \$route, [ '/wp/v2/users/me', '/wp/v2/users/' . \$uid ], true )" ) && false !== strpos( $s1, "'DELETE' !== \$req->get_method()" ) && false !== strpos( $s1, "if ( \$own && ! array_diff( \$sent, [ 'meta', 'locale' ] ) ) {" ) && false !== strpos( $s1, "array_diff( array_keys( (array) \$req->get_query_params() + (array) \$req->get_body_params() + (array) \$req->get_json_params() ), [ '_locale', '_wpnonce', 'context', '_method', '_fields', '_envelope' ] )" ) );
$man1 = (string) file_get_contents( "$core/accounts/manage.php" );
$m1   = block( $man1, "add_action(\n\t'profile_update',", '(' );
check( 'profile_update: a partner\'s or alum\'s new email is no longer confirmed', '' !== $m1 && false !== strpos( $m1, "delete_user_meta( \$uid, 'cic_email_ok' )" ) && false !== strpos( $m1, 'cic_is_external( $u )' ) && false !== strpos( $m1, '$old->user_email' ) );
// S5: acting is a tagged, 4-hour session; the guards read the session, not a cookie; switching back is a POST and ends it
$aa5 = fn_body( "$core/accounts/actas.php", 'cic_acting_admin' );
$as5 = fn_body( "$core/accounts/actas.php", 'cic_actas_start' );
$ac5 = (string) file_get_contents( "$core/accounts/actas.php" );
check( 'acting: read from the current session token, never a cookie', false !== strpos( $aa5, 'wp_get_session_token()' ) && false !== strpos( $aa5, "\$s['cic_actas']" ) && false === strpos( $aa5, '$_COOKIE' ) );
check( 'acting: the session is tagged and lasts 4 hours', false !== strpos( $as5, "add_filter( 'attach_session_information', \$tag" ) && false !== strpos( $as5, "add_filter( 'auth_cookie_expiration', \$life" ) && false !== strpos( $as5, 'CIC_ACTAS_HOURS * HOUR_IN_SECONDS' ) && before( $as5, "add_filter( 'attach_session_information'", 'wp_set_auth_cookie(' ) );
check( 'acting: switching back is a POST with a nonce, and destroys the acting session', false === strpos( $ac5, "\$_GET['cic_switch_back']" ) && false !== strpos( $ac5, "check_admin_referer( 'cic_switch_back' )" ) && false !== strpos( $ac5, '->destroy( wp_get_session_token() )' ) && false !== strpos( $ac5, "wp_nonce_field( 'cic_switch_back'" ) );
$al_a6 = block( $ac5, "foreach ( [ '/ci/v1/me/password'", '[' );
check( 'acting: a public alumni listing and agreeing to the policies are the person\'s own (ADR 0004), so blocked while acting', str_contains( $al_a6, "'/ci/v1/me/public'" ) && str_contains( $al_a6, "'/ci/v1/me/agree'" ) );
check( 'acting: onboarding while acting records no agreement for the person', str_contains( (string) file_get_contents( "$core/accounts/rest.php" ), "if ( \$q->get_param( 'agree' ) && cic_user_needs_agreement( \$uid ) && ! cic_acting_admin() ) {" ) );
// S7: only an approved account manages a job or proposal, and an organization's only while a member
$so7 = fn_body( "$core/accounts/submissions.php", 'cic_sub_owner_ok' );
check( 'submissions: the approved check comes before the submitter or organization match', false !== strpos( $so7, "cic_user_status( \$uid ) !== 'approved'" ) && false !== strpos( $so7, "'cic_by'" ) && before( $so7, "cic_user_status( \$uid ) !== 'approved'", "'cic_by'" ) && false !== strpos( $so7, "'cic_org'" ) && before( $so7, "'cic_org'", "'cic_by'" ) );
check( 'S7 (final review 9): a record whose organization is gone is managed by its approved submitter, not by nobody', false !== strpos( $so7, "if ( \$org && get_post_type( \$org ) === 'ci_org' ) {" ) && false !== strpos( $so7, "\t\treturn cic_user_org( \$uid ) === \$org;\n\t}\n\treturn (int) get_post_meta( \$pid, 'cic_by', true ) === (int) \$uid;" ) );
// S10: the emailed code's tries and the sign-in count are taken under a lock
$ec10 = fn_body( "$core/accounts/external.php", 'cic_email_code_check' );
check( 'code check: counted under a lock', false !== strpos( $ec10, "cic_lock( '2fa_'" ) && false !== strpos( $ec10, "cic_umeta_arr( \$uid, 'cic_ecode' )" ) && before( $ec10, "cic_lock( '2fa_'", "cic_umeta_arr( \$uid, 'cic_ecode' )" ) && false !== strpos( $ec10, 'cic_unlock(' ) );
check( 'sign-in and verify: the lockout is read and counted under the address\'s lock', 2 === substr_count( $ext26, '$lk  = cic_fails_lock(' ) + substr_count( $ext26, '$lk = cic_fails_lock(' ) && 2 === substr_count( $ext26, 'cic_unlock( $lk );' ) );
// S11: a successful wp-login sign-in doesn't clear the wrong-password count
check( 'wp-login: the count isn\'t cleared on success', false === strpos( $sec1, 'delete_transient( cic_login_key() )' ) );
// S12: forgot password keeps a live link, is capped per address and goes through the queue; the queue keeps the site's address
$fg12 = block( $ext26, "'/auth/forgot',", '[' );
check( 'forgot: capped, keeps a live link, queued', '' !== $fg12 && false !== strpos( $fg12, "cic_send_cap( \$u->user_email, 'forgot' )" ) && false !== strpos( $fg12, "cic_umeta_arr( \$u->ID, 'cic_link_pw' )" ) && false !== strpos( $fg12, "cic_email_queue(\n\t\t\t\t\t\t\t'signin_password_reset'" ) );
// A1: the Join form's "you already have an account" email is capped per address, as resend and forgot are
$jn1 = block( $ext26, "'/auth/join',", '[' );
check( 'join: the already-have-an-account email is capped per address', '' !== $jn1 && before( $jn1, "cic_send_cap( \$d['email'], 'join' )", "cic_email( 'signin_already_have'" ) );
// A1: a reset link is used up once: the delete that uses it up decides, so a parallel request with the same link is refused
check( 'link use: using a link up answers whether this request deleted it', false !== strpos( fn_body( "$core/accounts/external.php", 'cic_link_use' ), "return (bool) delete_user_meta( \$uid, 'cic_link_' . \$purpose );" ) );
$rs1 = block( $ext26, "'/auth/reset',", '[' );
check( 'reset: the password is set only when this request used the link up', '' !== $rs1 && before( $rs1, 'if ( ! cic_link_use( $uid, $purpose, $t ) ) {', 'wp_set_password(' ) );
// A1: the current password on signed-in forms counts toward the sign-in lockout, under the same lock; email codes there are rate-limited
$cp1 = fn_body( "$core/accounts/external.php", 'cic_current_pw_check' );
check( 'current password: locked accounts refused, a wrong one counted, under the address\'s lock', '' !== $cp1 && in_order( strpos( $cp1, 'cic_lock( $lock )' ), strpos( $cp1, 'cic_lock_active( $u->ID )' ), strpos( $cp1, 'wp_check_password(' ), strpos( $cp1, 'cic_lock_hit( $u->ID );' ), strpos( $cp1, 'cic_unlock( $lock );' ) ) && false !== strpos( $cp1, 'cic_fails_lock( $u->user_email )' ) );
$mp1 = block( $ext26, "'/me/password',", '[' );
$m2f = block( $ext26, "'/me/2fa',", '[' );
check( 'signed-in password and 2FA forms check the current password through the lockout', false !== strpos( $mp1, 'cic_current_pw_check( $u,' ) && false === strpos( $mp1, 'wp_check_password(' ) && false !== strpos( $m2f, 'cic_current_pw_check( $u,' ) && false === strpos( $m2f, 'wp_check_password(' ) );
check( 'switching to email codes is rate-limited per account before a code is sent', before( $m2f, "cic_rate_ok( 'ecode', 5, HOUR_IN_SECONDS, \$u->ID )", "cic_email_code_send( \$u->ID, 'switch to email codes' )" ) );
check( 'resend: the confirmation link is queued', false !== strpos( $ext26, 'cic_send_verify_email( $u->ID, true );' ) );
check( 'mail queue: a system email is sent from the site\'s own address', false !== strpos( fn_body( "$core/accounts/core.php", 'cic_mailq_run' ), "! empty( \$a['system'] ) && function_exists( 'cic_mail_system' ) ? cic_mail_system(" ) );
// S13: the invite route counts first and doesn't say who has an account
$is13 = fn_body( "$core/accounts/invites.php", 'cic_invite_send' );
check( 'invite: counted first, and no "already has an account"', false !== strpos( $is13, "cic_rate_ok( 'invite'" ) && false !== strpos( $is13, "get_user_by( 'email'" ) && before( $is13, "cic_rate_ok( 'invite'", "get_user_by( 'email'" ) && before( $is13, "cic_rate_ok( 'invite'", 'cic_invite_roles_for(' ) && false === strpos( $is13, 'already has an account.\'' ) );
// S14: an invitation is used up by one request
check( 'invite: claimed with a conditional update, before the account is made', false !== strpos( fn_body( "$core/accounts/invites.php", 'cic_invite_claim' ), "WHERE id = %d AND status = 'sent'" ) && false !== strpos( $ext26, '! cic_invite_claim( $invite->id )' ) && before( $ext26, '! cic_invite_claim( $invite->id )', '$uid = cic_ext_create( $d );' ) );
// S15: the personal email link confirms only the address it was sent to
$cv15 = (string) file_get_contents( "$core/accounts/convert.php" );
$pr15 = fn_body( "$core/accounts/convert.php", 'cic_pemail_request' );
check( 'personal email: the link keeps its address, and a refused send removes the old link', false !== strpos( $pr15, "[ 'email' => strtolower( (string) \$email ) ]" ) && false !== strpos( $pr15, "delete_user_meta( \$uid, 'cic_link_pemail' )" ) && before( $pr15, "delete_user_meta( \$uid, 'cic_link_pemail' )", 'cic_link_make(' ) );
check( 'personal email: opening and confirming both compare the address', 2 === substr_count( $cv15, '! cic_pemail_link_matches( $uid )' ) );
// S16: a bad verify link always says expired
check( 'verify link: no answer that depends on the account', false === strpos( $ext26, "if ( \$uid && get_user_meta( \$uid, 'cic_email_ok', true ) ) {" ) );
// Q20: partners and alumni can't use the NetID first sign-in
$ob20 = (string) substr( (string) file_get_contents( "$core/accounts/rest.php" ), (int) strpos( (string) file_get_contents( "$core/accounts/rest.php" ), "'/me/onboard'" ), 3000 );
check( 'onboard: refuses external accounts before writing anything', false !== strpos( $ob20, 'cic_is_external( $uid )' ) && false !== strpos( $ob20, "update_user_meta( \$uid, 'cic_req_role'" ) && before( $ob20, 'cic_is_external( $uid )', "update_user_meta( \$uid, 'cic_req_role'" ) );
// Q21: the test event is for Administrators and site test accounts only
check( 'test event: not for partners and alumni', false !== strpos( fn_body( "$core/accounts/signups.php", 'cic_test_event_visible' ), 'cic_is_external( $uid )' ) );
// Q26: sign-in turns away every illinois.edu address, subdomains too, as Join does
check( 'sign-in: illinois.edu subdomains go to NetID too', false !== strpos( $ext26, "if ( preg_match( '/@([\\w-]+\\.)*illinois\\.edu$/i', \$email ) ) {" ) );
// Q4: a queued email that fails waits 5, 30 then 120 minutes, gives up after five tries, is claimed before it's sent, and is shown and cleared once it gives up
$core4 = (string) file_get_contents( "$core/accounts/core.php" );
if ( ! defined( 'CIC_MAILQ_TRIES' ) && preg_match( '/^const CIC_MAILQ_TRIES\s*=\s*(\d+);/m', $core4, $cm ) ) define( 'CIC_MAILQ_TRIES', (int) $cm[1] );
lift( "$core/accounts/core.php", 'cic_mailq_wait' );
check( 'mail queue: five tries', 5 === CIC_MAILQ_TRIES );
check( 'mail queue: tried again 5, 30, 120 and 120 minutes after each failure', [ 300, 1800, 7200, 7200 ] === array_map( 'cic_mailq_wait', [ 1, 2, 3, 4 ] ) );
check( 'mail queue: gives up after the fifth try', null === cic_mailq_wait( 5 ) && null === cic_mailq_wait( 6 ) );
$mr4 = fn_body( "$core/accounts/core.php", 'cic_mailq_run' );
$claim4 = 'WHERE id = %d AND sent_at IS NULL AND tries = %d';
check( 'mail queue: a row is claimed with a conditional update before it is sent, and only a claimed row is sent', false !== strpos( $mr4, $claim4 ) && false !== strpos( $mr4, 'if ( 1 !== (int) $claimed ) {' ) && false !== strpos( $mr4, 'cic_mail_system(' ) && before( $mr4, $claim4, 'if ( 1 !== (int) $claimed ) {' ) && before( $mr4, 'if ( 1 !== (int) $claimed ) {', 'cic_mail_system(' ) );
check( 'mail queue: picks only rows that are due and have tries left', false !== strpos( $mr4, 'sent_at IS NULL AND tries < %d AND ( next_try IS NULL OR next_try <= %s )' ) );
check( 'mail queue: the table has next_try', false !== strpos( fn_body( "$core/accounts/core.php", 'cic_acct_install_tables' ), 'next_try datetime NULL DEFAULT NULL,' ) );
check( 'mail queue: given-up rows are deleted on the sent rows\' 90 days', false !== strpos( fn_body( "$core/accounts/core.php", 'cic_acct_retention' ), 'WHERE sent_at IS NULL AND tries >= %d AND next_try < %s' ) );
$st4 = fn_body( "$core/accounts/admin.php", 'cic_accounts_settings' );
check( 'mail queue: the settings screen counts waiting and couldn\'t-be-sent apart', false !== strpos( $st4, 'sent_at IS NULL AND tries < %d' ) && false !== strpos( $st4, 'sent_at IS NULL AND tries >= %d' ) && false !== strpos( $st4, 'couldn’t be sent' ) );
// Final review 1: a sign-in email (a reset or confirmation link) is sent before the rest of the queue; a reset link lasts 2 hours, and one under 10 minutes old is kept
check( 'mail queue: the table has sys, added through the accounts schema version 8', false !== strpos( fn_body( "$core/accounts/core.php", 'cic_acct_install_tables' ), "next_try datetime NULL DEFAULT NULL,\n\t\tsys tinyint(1) unsigned NOT NULL DEFAULT 0," ) && (bool) preg_match( '/^const CIC_ACCT_DB\s*=\s*8;/m', $core4 ) );
check( 'mail queue: a row is marked sys when it is a sign-in email', false !== strpos( fn_body( "$core/accounts/core.php", 'cic_mailq_add' ), "'sys'     => empty( \$args['system'] ) ? 0 : 1," ) );
check( 'mail queue: sign-in emails are taken first, then the oldest', false !== strpos( $mr4, 'ORDER BY sys DESC, id ASC LIMIT %d' ) && false === strpos( $mr4, 'ORDER BY id ASC' ) );
if ( ! defined( 'CIC_PW_LINK_TTL' ) && preg_match( '/^const CIC_PW_LINK_TTL\s*=\s*(\d+) \* HOUR_IN_SECONDS;/m', $ext26, $pm1 ) ) define( 'CIC_PW_LINK_TTL', (int) $pm1[1] * HOUR_IN_SECONDS );
try { lift( "$core/accounts/external.php", 'cic_pw_link_keep' ); } catch ( Throwable $e ) { check( 'cic_pw_link_keep exists', false ); }
if ( function_exists( 'cic_pw_link_keep' ) && defined( 'CIC_PW_LINK_TTL' ) ) {
	$T1 = 1700000000;
	check( 'forgot: a reset link lasts 2 hours', 7200 === CIC_PW_LINK_TTL );
	check( 'forgot: no link, or a used one: a new one is sent', ! cic_pw_link_keep( [], $T1 ) && ! cic_pw_link_keep( [ 'h' => 'x' ], $T1 ) );
	check( 'forgot: a link made under 10 minutes ago is kept', cic_pw_link_keep( [ 'exp' => $T1 + CIC_PW_LINK_TTL ], $T1 ) && cic_pw_link_keep( [ 'exp' => $T1 + CIC_PW_LINK_TTL - 9 * 60 ], $T1 ) );
	check( 'forgot: a link 10 minutes old or more is renewed, as is an expired one', ! cic_pw_link_keep( [ 'exp' => $T1 + CIC_PW_LINK_TTL - 10 * 60 ], $T1 ) && ! cic_pw_link_keep( [ 'exp' => $T1 + 60 ], $T1 ) && ! cic_pw_link_keep( [ 'exp' => $T1 - 1 ], $T1 ) );
}
check( 'forgot: keeps a link through cic_pw_link_keep(), and makes a 2-hour one', '' !== $fg12 && false !== strpos( $fg12, '! cic_pw_link_keep( $live, time() ) && cic_send_cap(' ) && false !== strpos( $fg12, "cic_link_make( \$u->ID, 'pw', CIC_PW_LINK_TTL );" ) );
// P5: sign-up emails go after the sign-up lock is let go
$sa5 = fn_body( "$core/accounts/signups.php", 'cic_signup_add' );
$sl5 = fn_body( "$core/accounts/signups.php", 'cic_signup_add_locked' );
$sc5 = fn_body( "$core/accounts/signups.php", 'cic_signup_cancel' );
$sp5 = fn_body( "$core/accounts/signups.php", 'cic_signup_promote' );
$sn5 = fn_body( "$core/accounts/signups.php", 'cic_signup_promote_now' );
$after_unlock = fn( $b ) => false !== strpos( $b, 'cic_unlock( $lock );' ) && false !== strpos( $b, 'cic_signup_mail( ...' ) && before( $b, 'cic_unlock( $lock );', 'cic_signup_mail( ...' );
check( 'sign-up: the confirmation is returned from under the lock and sent after it', false === strpos( $sl5, 'cic_signup_mail(' ) && false !== strpos( $sl5, "'mail'     => [" ) && $after_unlock( $sa5 ) );
check( 'cancel: whoever moves up is emailed after the lock', false !== strpos( $sc5, 'cic_signup_cancel_locked( $uid, $key, $ts, $mails )' ) && $after_unlock( $sc5 ) && false !== strpos( fn_body( "$core/accounts/signups.php", 'cic_signup_cancel_locked' ), 'cic_signup_promote( $key, $ts, $mails );' ) );
check( 'promote: with a list, the emails are collected, not sent', false !== strpos( $sp5, '$mails[] = [ $next->user_id, (array) $next, \'promoted\' ];' ) && false !== strpos( $sp5, 'if ( null === $mails ) {' ) );
// Q12: a place freed by deleting or erasing an account is promoted under the sign-up lock
check( 'promote now: takes the sign-up lock, promotes, lets go, then emails', false !== strpos( $sn5, "\$lock = 'signup_' . md5( \$key . '|' . (int) \$ts );" ) && false !== strpos( $sn5, 'cic_lock( $lock, 10 )' ) && false !== strpos( $sn5, 'cic_signup_promote( $key, (int) $ts, $mails );' ) && before( $sn5, 'cic_lock( $lock, 10 )', 'cic_signup_promote( $key, (int) $ts, $mails );' ) && $after_unlock( $sn5 ) );
$pv12 = (string) file_get_contents( "$core/privacy.php" );
$du12 = fn_body( "$core/accounts/core.php", 'cic_acct_delete_user_data' );
check( 'deleting and erasing an account promote under the lock', false !== strpos( $du12, 'cic_signup_promote_now( $f->event_key' ) && false === strpos( $du12, 'cic_signup_promote( ' ) && false !== strpos( $pv12, 'cic_signup_promote_now( $f->event_key' ) && false === strpos( $pv12, 'cic_signup_promote( ' ) );
// Q24: a sign-up or cancel that isn't written says so, and nobody is emailed or promoted
check( 'sign-up: a failed write is refused before the log and the email', false !== strpos( $sl5, 'if ( false === $saved ) {' ) && false !== strpos( $sl5, '$saved = $wpdb->insert(' ) && false !== strpos( $sl5, '$saved = $wpdb->update(' ) && before( $sl5, 'if ( false === $saved ) {', "cic_log( 'signup'" ) );
$cl24 = fn_body( "$core/accounts/signups.php", 'cic_signup_cancel_locked' );
check( 'cancel: a failed write is refused before the promotion', false !== strpos( $cl24, 'if ( false === $done ) {' ) && before( $cl24, 'if ( false === $done ) {', 'cic_signup_promote(' ) );
check( 'promote: a failed write emails nobody', false !== strpos( $sp5, 'if ( false === $done ) {' ) && before( $sp5, 'if ( false === $done ) {', "cic_log( 'waitlist_promoted'" ) );
$rs24 = (string) file_get_contents( "$core/accounts/rest.php" );
check( 'the sign-up route returns a cancel\'s error too', false !== strpos( $rs24, "\$res = \$q->get_param( 'cancel' ) ? cic_signup_cancel( \$uid, \$key, \$ts ) : cic_signup_add( \$uid, \$key, \$ts );\n\t\t\t\t\tif ( is_wp_error( \$res ) ) {" ) );
// Q10: a job's apply-by date closes at the end of that day in the site's time, and an impossible date is refused
lift( "$core/accounts/submissions.php", 'cic_day_end' );
$tz10 = new DateTimeZone( 'America/Chicago' );
$e10  = cic_day_end( '2026-11-22', $tz10 );
check( 'apply by: open until 23:59:59 site time on the day', gmdate( 'Y-m-d H:i:s', (int) $e10 ) === '2026-11-23 05:59:59' );
check( 'apply by: still open at 6 pm Central on the day, closed at midnight', $e10 >= ( new DateTime( '2026-11-22 18:00:00', $tz10 ) )->getTimestamp() && $e10 < ( new DateTime( '2026-11-23 00:00:00', $tz10 ) )->getTimestamp() );
check( 'apply by: summer time too', gmdate( 'Y-m-d H:i:s', (int) cic_day_end( '2026-06-30', $tz10 ) ) === '2026-07-01 04:59:59' );
foreach ( [ '2026-99-99', '2026-13-45', '2026-02-30', '2026-13-01', '2026-00-10', '2026-2-3', 'soon', '' ] as $bad10 ) check( 'apply by: refuses ' . json_encode( $bad10 ), null === cic_day_end( $bad10, $tz10 ) );
check( 'apply by: a leap day is a real date', null !== cic_day_end( '2028-02-29', $tz10 ) );
$js10 = fn_body( "$core/accounts/submissions.php", 'cic_job_status' );
$jf10 = fn_body( "$core/accounts/submissions.php", 'cic_job_fields' );
check( 'apply by: the job board and the form use it in the site\'s zone', false !== strpos( $js10, 'cic_day_end( (string) $by, wp_timezone() )' ) && false === strpos( $js10, 'strtotime(' ) && false !== strpos( $jf10, 'cic_day_end( $by, wp_timezone() )' ) );
// Pay for submitted jobs: one pure set of rules for the form, the review queue and the pay line
lift( "$core/accounts/submissions.php", 'cic_pay_fields' );
lift( "$core/accounts/submissions.php", 'cic_pay_text' );
$pay_in = fn( array $o ) => array_merge( [ 'payMin' => '24', 'payMax' => '', 'payPeriod' => 'hour', 'benefits' => 'Health' ], $o );
check( 'pay: a good range is kept, the $ dropped', cic_pay_fields( [ 'payMin' => '$24', 'payMax' => '28', 'payPeriod' => 'hour', 'benefits' => 'Health' ], true ) === [ [ 'payMin' => '24', 'payMax' => '28', 'payPeriod' => 'hour', 'benefits' => 'Health' ], [] ] );
check( 'pay: commas and spaces go', cic_pay_fields( $pay_in( [ 'payMin' => ' 60,000 ', 'payPeriod' => 'year' ] ), true )[0]['payMin'] === '60000' );
check( 'pay: trailing zeros go', cic_pay_fields( $pay_in( [ 'payMin' => '24.50' ] ), true )[0]['payMin'] === '24.5' && cic_pay_fields( $pay_in( [ 'payMin' => '24.00' ] ), true )[0]['payMin'] === '24' );
check( 'pay: a leading zero goes, a bare trailing point is refused', cic_pay_fields( $pay_in( [ 'payMin' => '024' ] ), true )[0]['payMin'] === '24' && cic_pay_fields( $pay_in( [ 'payMin' => '24.' ] ), true )[1]['payMin'] === 'Write the pay as a number, like 24 or 60000.' );
check( 'pay: more than two decimals is refused', isset( cic_pay_fields( $pay_in( [ 'payMin' => '24.555' ] ), true )[1]['payMin'] ) );
foreach ( [ '0', '-5', 'abc', '24-28', '10000001' ] as $bad_pay ) check( 'pay: payMin ' . json_encode( $bad_pay ) . ' is not a number to pay', cic_pay_fields( $pay_in( [ 'payMin' => $bad_pay ] ), true )[1]['payMin'] === 'Write the pay as a number, like 24 or 60000.' );
check( 'pay: 10,000,000 is the most', ! isset( cic_pay_fields( $pay_in( [ 'payMin' => '10000000' ] ), true )[1]['payMin'] ) );
check( 'pay: payMax is checked as a number too', cic_pay_fields( $pay_in( [ 'payMax' => 'lots' ] ), true )[1]['payMax'] === 'Write the pay as a number, like 24 or 60000.' );
$pay_blank = cic_pay_fields( [], true )[1];
check( 'pay: required and blank asks for pay, period and benefits only', $pay_blank === [ 'payMin' => 'Add the pay (one figure, or the lowest of a range).', 'payPeriod' => 'Choose hourly or yearly.', 'benefits' => 'Describe the benefits, or write “None”.' ] );
check( 'pay: a maximum below the minimum is refused', cic_pay_fields( $pay_in( [ 'payMax' => '20' ] ), true )[1]['payMax'] === 'Make this at least the lowest pay, or leave it blank.' );
check( 'pay: a maximum equal to the minimum is one figure', cic_pay_fields( $pay_in( [ 'payMax' => '24.00' ] ), true )[0]['payMax'] === '' );
check( 'pay: the period must be hour or year', cic_pay_fields( $pay_in( [ 'payPeriod' => 'week' ] ), true )[1]['payPeriod'] === 'Choose hourly or yearly.' && cic_pay_fields( $pay_in( [ 'payPeriod' => 'week' ] ), true )[0]['payPeriod'] === '' );
check( 'pay: benefits lose tags and stop at 200 characters', cic_pay_fields( $pay_in( [ 'benefits' => '<b>Health</b> & dental' ] ), true )[0]['benefits'] === 'Health & dental' && mb_strlen( cic_pay_fields( $pay_in( [ 'benefits' => str_repeat( 'é', 250 ) ] ), true )[0]['benefits'] ) === 200 );
check( 'pay: not required and all blank is fine', cic_pay_fields( [], false ) === [ [ 'payMin' => '', 'payMax' => '', 'payPeriod' => '', 'benefits' => '' ], [] ] );
$pay_part = cic_pay_fields( [ 'benefits' => 'Health' ], false )[1];
check( 'pay: not required but part filled is checked in full', array_keys( $pay_part ) === [ 'payMin', 'payPeriod' ] );
check( 'pay line: the shapes', cic_pay_text( '24', '28', 'hour' ) === '$24–28/hr' && cic_pay_text( '25', '', 'hour' ) === '$25/hr' && cic_pay_text( '60000', '75000', 'year' ) === '$60,000–75,000/yr' && cic_pay_text( '24.5', '', 'hour' ) === '$24.50/hr' && cic_pay_text( '24', '24', 'hour' ) === '$24/hr' );
check( 'pay line: nothing without a figure or a period', cic_pay_text( '', '', 'hour' ) === '' && cic_pay_text( '24', '', '' ) === '' && cic_pay_text( '24', '', 'week' ) === '' );
check( 'pay: the job form requires it, through cic_pay_fields, and no longer reads the old pay', false !== strpos( $jf10, 'cic_pay_fields(' ) && preg_match( '/cic_pay_fields\(.*?\],\s*true\s*\)/s', $jf10 ) && false === strpos( $jf10, "'pay' ] as \$k" ) );
$jd_pay = fn_body( "$core/accounts/submissions.php", 'cic_job_data' );
check( 'pay: a job\'s pay line is built from its figures, the old pay only when there are none', false !== strpos( $jd_pay, 'cic_pay_text(' ) && before( $jd_pay, "'' !== \$min", "\$g( 'pay' )" ) );
$jp_pay = fn_body( "$core/accounts/submissions.php", 'cic_jobsub_public' );
check( 'pay: the job feed gives partner jobs pay_min, pay_max, pay_period and benefits, the figures as numbers', false !== strpos( $jp_pay, "'pay_min'" ) && false !== strpos( $jp_pay, "'pay_max'" ) && false !== strpos( $jp_pay, "'pay_period'" ) && false !== strpos( $jp_pay, "'benefits'" ) && false !== strpos( $jp_pay, '0 + ' ) );
$jr_pay = block( (string) file_get_contents( "$core/accounts/submissions.php" ), "'/me/jobs'," ); // the route that saves a new job
check( 'pay: a new job stores cic_pay_min, cic_pay_max, cic_pay_period and cic_benefits, never cic_pay', false !== strpos( $jr_pay, "'cic_' . ( CIC_JOB_PAY_META[ \$k ] ?? \$k )" ) && false !== strpos( $sub_src = (string) file_get_contents( "$core/accounts/submissions.php" ), "'payMin'    => 'pay_min'," ) && false !== strpos( $sub_src, "'benefits'  => 'benefits'," ) );
$sd_pay = fn_body( "$core/accounts/submissions.php", 'cic_sub_decide' );
check( 'pay: approving a job checks staff\'s pay edits through cic_pay_fields and refuses them before anything is written', false !== strpos( $sd_pay, 'cic_pay_fields(' ) && false !== strpos( $sd_pay, "new WP_Error( 'cic_invalid'," ) && before( $sd_pay, "new WP_Error( 'cic_invalid',", "update_post_meta( \$pid, 'cic_status'" ) && before( $sd_pay, "new WP_Error( 'cic_invalid',", 'wp_update_post(' ) && false !== strpos( $sd_pay, "'payMin'    => 'Pay from'" ) && false !== strpos( $sd_pay, "'benefits'  => 'Benefits'" ) && false !== strpos( $sd_pay, 'implode( \' \', $said )' ) );
$qj_pay = fn_body( "$core/accounts/admin.php", 'cic_queue_jobs' );
check( 'pay: the review queue edits the pay from, pay to, period and benefits, escaped', false !== strpos( $qj_pay, 'e_pay_min' ) && false !== strpos( $qj_pay, 'e_pay_max' ) && false !== strpos( $qj_pay, 'e_pay_period' ) && false !== strpos( $qj_pay, 'e_benefits' ) && false !== strpos( $qj_pay, "esc_attr( \$j['payMin'] )" ) && false !== strpos( $qj_pay, "esc_attr( \$j['benefits'] )" ) );
check( 'pay: the review queue shows the old pay only for a job from before', false !== strpos( $qj_pay, "'' === \$j['payMin'] && '' !== \$j['pay']" ) && false !== strpos( $qj_pay, 'Pay (as submitted)' ) );
check( 'pay: the Accounts screen passes the pay edits to cic_sub_decide', false !== strpos( $ae26_pay = fn_body( "$core/accounts/admin.php", 'cic_accounts_actions' ), "'e_pay_min'" ) && false !== strpos( $ae26_pay, "'payMin'" ) && false !== strpos( $ae26_pay, "'benefits'" ) );
// Q11: report ranges are days in the site's time, compared with post_date in the site's time; a bad date falls back
$rp11 = (string) file_get_contents( "$core/accounts/reports.php" );
$rr11 = fn_body( "$core/accounts/reports.php", 'cic_report_range' );
check( 'reports: the range is checked with cic_day_end, so an impossible date isn\'t fatal', 2 === substr_count( $rr11, 'if ( null === cic_day_end( $' ) && false === strpos( $rr11, "new DateTime( \$to . ' 23:59:59'" ) && false === strpos( $rr11, 'preg_match(' ) );
check( 'reports: date_query gets the site\'s time, not UTC', 3 === substr_count( $rp11, "'after'     => wp_date( 'Y-m-d H:i:s', \$a )," ) && 3 === substr_count( $rp11, "'before'    => wp_date( 'Y-m-d H:i:s', \$b )," ) && ! preg_match( "/'(after|before)'\\s+=> gmdate\\(/", $rp11 ) );
// Q25: All accounts is paged and counts every account, not the first 500
$aa25 = fn_body( "$core/accounts/admin.php", 'cic_accounts_all' );
check( 'all accounts: paged with the total', false !== strpos( $aa25, "'paged'    => \$paged," ) && false !== strpos( $aa25, "'count_total' => true" ) && 2 === substr_count( $aa25, 'cic_list_pager( $total, $per )' ) && false === strpos( $aa25, "'number'   => 500" ) && false === strpos( $aa25, 'count( $users )' ) );
check( 'list pager: Previous from a page past the end goes to the last page with rows', false !== strpos( fn_body( "$core/helpers.php", 'cic_list_pager' ), "add_query_arg( 'paged', min( \$paged - 1, \$pages ) )" ) && false === strpos( fn_body( "$core/helpers.php", 'cic_list_pager' ), "add_query_arg( 'paged', \$paged - 1 )" ) );
// Q26: the dashboard's queue shows the organization typed at sign-up; "—" for Organization takes the account out of it
check( 'dashboard queue: reads cic_org_name, which sign-up writes', false !== strpos( fn_body( "$core/accounts/dashboard.php", 'cic_dash_queue' ), "get_user_meta( \$u->ID, 'cic_org_name', true )" ) && false === strpos( (string) file_get_contents( "$core/accounts/dashboard.php" ), "'cic_company'" ) );
$ae26 = fn_body( "$core/accounts/admin.php", 'cic_accounts_actions' );
check( 'edit details: "—" for Organization unlinks it', false !== strpos( $ae26, '} elseif ( ! $org && $was ) {' ) && false !== strpos( $ae26, "delete_user_meta( \$uid, 'cic_org' );" ) && before( $ae26, '} elseif ( ! $org && $was ) {', "delete_user_meta( \$uid, 'cic_org' );" ) );
// A1: a refused decision on the Accounts screen comes back as a WP_Error, so it shows as an error, also on the hub screens
check( 'accounts actions: a refused decision stays a WP_Error', false === strpos( $ae26, 'is_wp_error( $res ) ? $res->get_error_message() :' ) && 5 === substr_count( $ae26, 'is_wp_error( $res ) ? $res :' ) );
check( 'settings hub: a refused form shows as an error', false !== strpos( fn_body( "$core/admin-menu.php", 'cic_hub' ), "if ( is_wp_error( \$msg ) ) {" ) );
// A1: moving a Member to another organization drops their waiting request to list the one they left
$ol1 = fn_body( "$core/accounts/orgs.php", 'cic_org_link' );
check( 'org link: a move drops the request to list the organization left', before( $ol1, "\$was = (int) get_user_meta( \$uid, 'cic_org', true );", "update_user_meta( \$uid, 'cic_org'," ) && false !== strpos( $ol1, 'cic_org_list_req_drop( (int) $uid, $was );' ) && false !== strpos( $ol1, '$was !== (int) $oid' ) );
// A1: activity the organization code logs under the organization's post ID is never read as an account's
$core1 = (string) file_get_contents( "$core/accounts/core.php" );
$org_log = preg_match( '/^const CIC_LOG_ORG_ACTIONS = (\[.*?\]);/m', $core1, $cm1 ) ? eval( 'return ' . $cm1[1] . ';' ) : [];
$org_subj = [];
foreach ( array_merge( glob( "$core/accounts/org*.php" ), glob( "$core/relationships/*.php" ) ) as $f ) {
	preg_match_all( '/cic_log\(\s*(?:\$approve \? )?\'([a-z0-9_]+)\'(?: : \'([a-z0-9_]+)\')?,\s*(?:\(int\) )?\$(?:oid|id)\b/', (string) file_get_contents( $f ), $lm );
	$org_subj = array_merge( $org_subj, $lm[1], array_filter( $lm[2] ) );
}
check( 'activity log: every action logged with an organization as subject is listed in CIC_LOG_ORG_ACTIONS', count( $org_subj ) >= 7 && ! array_diff( $org_subj, $org_log ) );
check( 'activity log: an account\'s Activity, the log table, the dashboard and personal data leave organization rows out', false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_one' ), "WHERE subject_id = %d AND \" . cic_log_acct_sql()" ) && false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_log_table' ), 'cic_log_subject( $r )' ) && false !== strpos( fn_body( "$core/accounts/dashboard.php", 'cic_dash_activity' ), 'cic_log_subject( $r )' ) && 2 === substr_count( (string) file_get_contents( "$core/privacy.php" ), '( subject_id = %d AND " . cic_log_acct_sql()' ) );
// A1: the daily clean-up asks only for accounts declined over 90 days ago, so 200 recent ones can't hold older ones back
$rt1 = fn_body( "$core/accounts/core.php", 'cic_acct_retention' );
check( 'retention: declined accounts are picked by cic_declined_at in the query', false !== strpos( $rt1, "'key'     => 'cic_declined_at'," ) && false !== strpos( $rt1, "'value'   => time() - 90 * DAY_IN_SECONDS," ) && false !== strpos( $rt1, "'type'    => 'NUMERIC'," ) && false === strpos( $rt1, "'meta_value' => 'declined'," ) );
// A1: "outside the web root" also compares with the server's document root (WordPress in a subfolder)
lift( "$core/accounts/files.php", 'cic_path_within' );
check( 'private folder: the folder beside WordPress in a subfolder of the web root is inside the document root', cic_path_within( '/home/u/public_html/cic-private', '/home/u/public_html' ) && ! cic_path_within( '/home/u/public_html/cic-private', '/home/u/public_html/wp' ) );
check( 'private folder: the root itself is within; one above it, or a sibling whose name starts the same, is not', cic_path_within( '/home/u/public_html/', '/home/u/public_html' ) && ! cic_path_within( '/home/u/cic-private', '/home/u/public_html' ) && ! cic_path_within( '/home/u/public_html-old/cic-private', '/home/u/public_html' ) && ! cic_path_within( '/home/u/x', '' ) );
$pw1 = fn_body( "$core/accounts/files.php", 'cic_private_dir_outside_web' );
check( 'private folder: "outside the web root" asks about both WordPress\'s folder and the document root', false !== strpos( $pw1, '$roots = [ ABSPATH ];' ) && false !== strpos( $pw1, "\$_SERVER['DOCUMENT_ROOT']" ) && false !== strpos( $pw1, 'cic_path_within( $d,' ) );
// A1: a first save of an alum's public detail adds the row, so the Alumni page's cache is cleared on added_user_meta too
$al1 = (string) file_get_contents( "$core/accounts/alumni.php" );
check( 'alumni: a public detail added or updated clears the cached site data', 2 === substr_count( $al1, "foreach ( [ 'updated_user_meta', 'added_user_meta' ] as \$cic_hook ) {" ) && before( $al1, "foreach ( [ 'updated_user_meta', 'added_user_meta' ] as \$cic_hook ) {", "'cic_alum_company', 'cic_alum_program', 'cic_alum_year' ]" ) && false === strpos( $al1, "add_action(\n\t'updated_user_meta'," ) );
// A1: the dashboard's Employer Partner request detail isn't trimmed by bytes; the test Event is left out before the 12 are taken
$dq1 = fn_body( "$core/accounts/dashboard.php", 'cic_dash_queue' );
check( 'dashboard queue: the request detail is built, not trimmed byte by byte', false === strpos( $dq1, "' ·' )" ) && false !== strpos( $dq1, "'detail' => ( '' !== (string) ( \$r['company'] ?? '' ) ? \$r['company'] . ' · ' : '' ) . 'alum'," ) );
$co1 = '©Acme'; $de1 = ( '' !== (string) $co1 ? $co1 . ' · ' : '' ) . 'alum';
check( 'dashboard queue: a company starting with © stays valid UTF-8 (trim would have cut a byte)', '©Acme · alum' === $de1 && 1 === preg_match( '//u', $de1 ) && 1 !== preg_match( '//u', trim( $co1 . ' · alum', ' ·' ) ) );
$de2 = fn_body( "$core/accounts/dashboard.php", 'cic_dash_events' );
check( 'dashboard events: the test Event is left out in the query, before LIMIT 12', false !== strpos( $de2, "AND ( %d = 1 OR event_key <> %s ) GROUP BY event_key, event_ts ORDER BY event_ts ASC LIMIT 12" ) && false === strpos( $de2, 'array_filter(' ) );
// A1: when the day's cap stops the personal email link, the save says so, and saving again asks again
check( 'personal email: the request answers whether it sent the link', false !== strpos( $pr15, "return false;\n\t}" ) && false !== strpos( $pr15, "cic_log( 'pemail_sent', \$uid, \$email, \$uid );\n\treturn true;" ) );
$rp1 = (string) file_get_contents( "$core/accounts/rest.php" );
check( 'profile save: a capped link is reported, and an unconfirmed address with no link asks again', false !== strpos( $rp1, "if ( ! cic_pemail_request( \$uid, \$pemail_new ) ) {" ) && false !== strpos( $rp1, "\$res['pemailUnsent'] = true;" ) && false !== strpos( $rp1, "! cic_pemail_confirmed( \$uid ) && ! cic_umeta_arr( \$uid, 'cic_link_pemail' )" ) && false !== strpos( (string) file_get_contents( "$ROOT/careers-industry/assets/js/account.js" ), 'd.pemailUnsent' ) );
// P21: the account's event list reads limits and counts only for the 30 it shows
$oe21 = fn_body( "$core/accounts/manage.php", 'cic_me_open_events' );
check( 'open events: stops at 30 before reading a limit or count', false !== strpos( $oe21, 'if ( count( $out ) >= 30 ) {' ) && false !== strpos( $oe21, 'cic_signup_counts(' ) && before( $oe21, 'if ( count( $out ) >= 30 ) {', 'cic_signup_counts(' ) && false === strpos( $oe21, 'array_slice(' ) );
// P16: the staff screens read members in one query, count rather than load, and don't build the review queue twice
$ms16 = (string) substr( $rp11 = (string) file_get_contents( "$core/accounts/reports.php" ), (int) strpos( $rp11, "case 'measures':" ), 4000 );
check( 'measures: one query for members, only ID and GD students, only accounts approved in the range', false !== strpos( $ms16, 'cic_members_by_org()' ) && false === strpos( $ms16, 'cic_org_members(' ) && false !== strpos( $ms16, "'value'   => [ 'id', 'gd' ]," ) && false !== strpos( $ms16, "'key'     => 'cic_approved_at'," ) && false === strpos( $ms16, '$users()' ) );
check( 'organizations tab: members from one query', false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_orgs' ), "\$mem_by[ \$o['id'] ] ?? []" ) && false === strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_orgs' ), 'cic_org_members(' ) );
$db16 = (string) file_get_contents( "$core/accounts/dashboard.php" );
check( 'dashboard: the review queue is built once, and new accounts are counted', false !== strpos( $db16, "'pendingCount' => count( \$queue )," ) && false === strpos( $db16, 'cic_pending_count()' ) && false !== strpos( fn_body( "$core/accounts/dashboard.php", 'cic_dash_accounts' ), "'count_total'  => true," ) );

/* Audit 2026-11-22, events (task 3). */
// S2: an Event with a password is in no list and has no sign-up; its page shows the password form in place of the facts
$fb2 = fn_body( "$core/events.php", 'cic_events_for_site_build' );
$eq2 = fn_body( "$core/events/store.php", 'cic_events_query' );
check( 'S2: the site\'s list asks for Events without a password, and the query leaves them out', false !== strpos( $fb2, "function cic_events_for_site_build( bool \$public = true ) {" ) && false !== strpos( $fb2, "'public' => \$public," ) && false !== strpos( fn_body( "$core/events.php", 'cic_events_for_site' ), "\$out = cic_events_for_site_build();\n\t\t\tset_transient( 'cic_ev_site'" ) && 1 === preg_match( "/if \\( ! empty\\( \\\$args\\['public'\\] \\) \\) \\{\\s*\\\$q\\['has_password'\\] = false;/", $eq2 ) && before( $eq2, "\$q['has_password'] = false;", 'return get_posts( $q );' ) );
check( 'S2: the staff screens still list every Event (All events; Sign-ups, built afresh with them)', false === strpos( fn_body( "$core/events/admin.php", 'cic_events_admin_page' ), "'public'" ) && false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_signups_page' ), '$events = (array) cic_events_for_site( true );' ) && 1 === preg_match( '/if \( \$staff \) \{[^\n]*\n\s*\$out = cic_events_for_site_build\( false \);/', fn_body( "$core/events.php", 'cic_events_for_site' ) ) );
check( 'S2: sign-up is closed for an Event with a password, from its own password', false !== strpos( fn_body( "$core/accounts/signups.php", 'cic_signup_open_copy' ), "if ( ! \$ev || '' !== (string) \$ev->post_password ) {" ) );
check( 'S2: the Event\'s page offers no sign-up when it has a password', false !== strpos( fn_body( "$core/events/store.php", 'cic_event_view' ), "cic_event_signup_open( \$state, \$facts['signup'], \$facts['start'], \$now ) && \$post && '' === (string) \$post->post_password ? [" ) );
check( 'S2: Other dates leave out a Series member with a password', false !== strpos( fn_body( "$core/events/store.php", 'cic_event_view' ), "|| '' !== (string) \$m->post_password ) {" ) );
$ps2 = fn_body( "$core/events/store.php", 'cic_event_password_shown' );
check( 'S2: the password form shows until the password is given, except to staff previewing', false !== strpos( $ps2, 'return post_password_required( $post ) && ! ( is_preview() && current_user_can( \'edit_post\', $post->ID ) );' ) );
$re2 = fn_body( "$ROOT/careers-industry/inc/event-page.php", 'ci_render_event' );
check( 'S2: the Event\'s page draws the password form before it reads the facts or the free area', ( $r1 = strpos( $re2, 'cic_event_password_shown( $post )' ) ) !== false && before( $re2, 'cic_event_password_shown( $post )', 'get_the_password_form( $post )' ) && before( $re2, 'get_the_password_form( $post )', 'cic_event_view(' ) && before( $re2, 'get_the_password_form( $post )', "apply_filters( 'the_content'" ) );
check( 'S2: no description or Review Event details behind the password form', false !== strpos( fn_body( "$ROOT/careers-industry/inc/setup.php", 'ci_meta_description' ), "! ( function_exists( 'cic_event_password_shown' ) && cic_event_password_shown( get_queried_object() ) )" ) && false !== strpos( fn_body( "$core/reviews/events.php", 'cic_rev_front' ), "\$ev && cic_event_password_shown( \$ev ) ? '' : cic_event_view( \$post )['rev']" ) );

// S20: /ci/v1/events is cached in shared caches only when it is the same for everyone (signed out)
check( 'S20: the Events route is private and not stored for a signed-in person', false !== strpos( (string) file_get_contents( "$core/events.php" ), "\$res->header( 'Cache-Control', is_user_logged_in() ? 'private, no-store' : 'public, max-age=300' );" ) );

// P17: the base pages are worked out once a request, a missed earlier address is remembered, the photos are read at once
$rt17 = (string) file_get_contents( "$core/events/routes.php" );
$eb17 = fn_body( "$core/events/routes.php", 'cic_event_bases' );
check( 'P17: the base pages are remembered for the request', ( $b1 = strpos( $eb17, "return \$GLOBALS['cic_event_bases'];" ) ) !== false && before( $eb17, "return \$GLOBALS['cic_event_bases'];", "get_option( 'ci_pages', [] )" ) && before( $eb17, "get_option( 'ci_pages', [] )", "\$GLOBALS['cic_event_bases'] = \$out;" ) );
check( 'P17: and worked out again after a page or the list of pages is saved', 1 === preg_match( "/'clean_post_cache',\\s*function \\( \\\$id, \\\$post = null \\) \\{\\s*if \\( \\\$post instanceof WP_Post && 'page' === \\\$post->post_type \\) \\{[^\\n]*\\n\\s*\\\$GLOBALS\\['cic_event_bases'\\] = null;/", $rt17 ) && false !== strpos( $rt17, "foreach ( [ 'add_option_ci_pages', 'update_option_ci_pages' ] as \$cic_hook ) {" ) );
$os17 = fn_body( "$core/events/routes.php", 'cic_event_id_by_old_slug' );
check( 'P17: an earlier address no Event had is answered from the misses, and a new miss is kept', ( $m1 = strpos( $os17, "if ( isset( \$miss[ \$slug ] ) ) {\n\t\treturn 0;" ) ) !== false && before( $os17, "if ( isset( \$miss[ \$slug ] ) ) {\n\t\treturn 0;", 'get_posts(' ) && before( $os17, 'get_posts(', "set_transient( 'cic_ev_old_miss', \$miss, 5 * MINUTE_IN_SECONDS );" ) && false !== strpos( $os17, 'count( $miss ) < 500' ) );
check( 'P17: an Event changed forgets the misses', false !== strpos( fn_body( "$core/events.php", 'cic_ev_site_bust' ), "delete_transient( 'cic_ev_old_miss' );" ) );
$fb17 = fn_body( "$core/events.php", 'cic_events_for_site_build' );
check( 'P17: the list reads every photo before its loop', ( $p1 = strpos( $fb17, 'update_post_thumbnail_cache( $prime );' ) ) !== false && before( $fb17, 'update_post_thumbnail_cache( $prime );', 'foreach ( $list as $post ) {' ) && false !== strpos( $fb17, '$prime->posts = $list;' ) );

// P5 (lifecycle.php): a save promotes the waitlist under the sign-up lock and emails whoever moved up after it
check( 'P5: a save promotes through cic_signup_promote_now(), never mailing under the lock itself', false !== strpos( $as, "cic_signup_promote_now( \$key, \$new['start'] );" ) && false === strpos( $as, 'cic_signup_promote( ' ) && false === strpos( $as, 'cic_lock(' ) );

// P10 (reviews): the keys the queries that run need, with the schema version raised so dbDelta adds them once
$rsc10 = (string) file_get_contents( "$core/reviews/schema.php" );
check( 'P10: Review Events have a uid key, Reviewers an email key, Review Sessions a status and Slot key; the schema version is 7', false !== strpos( $rsc10, "\t\tKEY uid (uid(191))\n" ) && false !== strpos( $rsc10, "\t\tKEY email (email)\n" ) && false !== strpos( $rsc10, "\t\tKEY status_slot (status,slot_ts)\n" ) && false !== strpos( $rsc10, 'const CIC_REV_DB = 7;' ) );

// S17: a duplicate Reviewer sign-up gets one answer, whatever the earlier sign-up's status
$su17 = fn_body( "$core/reviews/reviewers.php", 'cic_rev_signup' );
check( 'S17: one answer for every duplicate sign-up, never one that names a withdrawal', false !== strpos( $su17, "return new WP_Error( 'cic_rev_dupe', CIC_REV_DUPE, [ 'status' => 400 ] );" ) && false === strpos( $su17, "\$dupe['status']" ) && false === stripos( (string) file_get_contents( "$core/reviews/reviewers.php" ), 'You withdrew from this review' ) );

// S3: a Reviewer's private link works only while the sign-up is pending or approved, has no account, and until 14 days after the Review Event
if ( ! defined( 'CIC_REV_PORTFOLIO_DAYS' ) && preg_match( '/^const CIC_REV_PORTFOLIO_DAYS = (\d+);/m', $rev_sessions_src, $pdm ) ) define( 'CIC_REV_PORTFOLIO_DAYS', (int) $pdm[1] );
try { lift( "$core/reviews/reviewers.php", 'cic_rev_token_live' ); } catch ( Throwable $e ) { check( 'cic_rev_token_live exists', false ); }
if ( function_exists( 'cic_rev_token_live' ) ) {
	$tl = [ 'user_id' => 0, 'status' => 'approved' ];
	check( 'S3: the link works for an approved or pending sign-up, up to 14 days after the end', cic_rev_token_live( $tl, $T, $T - 86400 ) && cic_rev_token_live( [ 'status' => 'pending' ] + $tl, $T, $T + 14 * 86400 ) );
	check( 'S3: and not after that', ! cic_rev_token_live( $tl, $T, $T + 14 * 86400 + 1 ) );
	check( 'S3: not for a declined or withdrawn sign-up', ! cic_rev_token_live( [ 'status' => 'declined' ] + $tl, $T, $T - 86400 ) && ! cic_rev_token_live( [ 'status' => 'withdrawn' ] + $tl, $T, $T - 86400 ) );
	check( 'S3: not once an account has claimed the sign-up', ! cic_rev_token_live( [ 'user_id' => 9 ] + $tl, $T, $T - 86400 ) );
}
$rc3 = fn_body( "$core/reviews/reviewers.php", 'cic_rev_reviewer_can' );
check( 'S3: the token path asks cic_rev_token_live() with the Review Event\'s end', false !== strpos( $rc3, 'cic_rev_token_ok( $r, (string) $token ) && cic_rev_token_live( $r, cic_rev_token_ends( $row ), time() )' ) );
$cl3 = fn_body( "$core/reviews/reviewers.php", 'cic_rev_claim' );
check( 'S3: claiming a sign-up blanks its token', ( $c1 = strpos( $cl3, "'user_id' => (int) \$uid," ) ) !== false && false !== strpos( $cl3, "'token'   => ''," ) && false !== strpos( $cl3, "\$r['token']   = '';" ) );

// S4: a Reviewer without an account who has not agreed to the student information terms is emailed no student's details
if ( ! defined( 'CIC_STUDENT_TERMS_VERSION' ) ) define( 'CIC_STUDENT_TERMS_VERSION', '2026-01' );
lift( "$core/reviews/sessions.php", 'cic_rev_terms_ok' );
try { lift( "$core/reviews/notify.php", 'cic_rev_hides_students' ); } catch ( Throwable $e ) { check( 'cic_rev_hides_students exists', false ); }
if ( function_exists( 'cic_rev_hides_students' ) ) {
	check( 'S4: no account and the terms not agreed: students are hidden; agreed, or with an account, they are not', cic_rev_hides_students( [ 'user_id' => 0, 'terms' => '' ] ) && cic_rev_hides_students( [ 'user_id' => 0, 'terms' => 'old' ] ) && ! cic_rev_hides_students( [ 'user_id' => 0, 'terms' => CIC_STUDENT_TERMS_VERSION ] ) && ! cic_rev_hides_students( [ 'user_id' => 4, 'terms' => '' ] ) );
}
$ics4  = cic_rev_ics( $rev_ev, $rev_s, $rev_r, 'REQUEST', true );
check( 'S4: the hidden invite has no student name, email or note, and the Reviewer still attends', false === strpos( $ics4, 'Ada' ) && false === strpos( $ics4, 'ada@illinois.edu' ) && false === strpos( $ics4, 'a\\;b' ) && 1 === substr_count( $ics4, "\nATTENDEE" ) && false !== strpos( $ics4, 'mailto:jo@example.com' ) && false !== strpos( $ics4, 'UID:rev-7@localhost' ) );
check( 'S4: the invite for everyone else is unchanged', cic_rev_ics( $rev_ev, $rev_s, $rev_r, 'REQUEST' ) === cic_rev_ics( $rev_ev, $rev_s, $rev_r, 'REQUEST', false ) && false !== strpos( cic_rev_ics( $rev_ev, $rev_s, $rev_r, 'REQUEST' ), 'ada@illinois.edu' ) );
$vr4 = fn_body( "$core/reviews/notify.php", 'cic_rev_vars_reviewer' );
check( 'S4: the booking email to such a Reviewer names no student and shares no note or portfolio, and says to open their link', false !== strpos( $vr4, 'if ( cic_rev_hides_students( $c[\'rv\'] ) ) {' ) && false !== strpos( $vr4, "'student'        => 'A student'," ) && false !== strpos( $vr4, "'note'           => cic_email_note( CIC_REV_HIDDEN_TOLD )," ) && false !== strpos( $vr4, "'portfolio_link' => cic_rev_manage_link( \$c['rv'], \$c['row'] )," ) );
$cm4 = fn_body( "$core/reviews/change.php", 'cic_rev_change_mail' );
check( 'S4: every invite a Session Change sends such a Reviewer is the hidden one', false !== strpos( $cm4, "\$hide = 'reviewer' === \$m['to'] && \$rv && cic_rev_hides_students( \$rv );" ) && false !== strpos( $cm4, "cic_rev_ical_args( \$c, \$m['method'], \$hide ) : cic_rev_ical_many( \$ctx, \$m['method'], \$hide )" ) );
$sh4 = fn_body( "$core/reviews/notify.php", 'cic_rev_schedule_html' );
check( 'S4: the schedule email to such a Reviewer lists times and where, and says to open their link', false !== strpos( fn_body( "$core/reviews/notify.php", 'cic_rev_remind_run' ), 'cic_rev_schedule_html( $list, cic_rev_hides_students( $rv ) )' ) && ( $h1 = strpos( $sh4, 'if ( $hide ) {' ) ) !== false && before( $sh4, 'if ( $hide ) {', 'esc_html( $c[\'stu\']->display_name )' ) && false !== strpos( $sh4, 'CIC_REV_HIDDEN_TOLD' ) );
// Final review 2: the Session Survey page and its questions name the student to such a Reviewer no more than its email does
try { lift( "$core/reviews/survey.php", 'cic_rev_survey_other' ); } catch ( Throwable $e ) { check( 'cic_rev_survey_other exists', false ); }
if ( function_exists( 'cic_rev_survey_other' ) && function_exists( 'cic_rev_hides_students' ) ) {
	$so2 = [ 'rv' => [ 'user_id' => 0, 'terms' => '', 'name' => 'Jo Reviewer' ], 'stu' => (object) [ 'display_name' => 'Ada Student' ] ];
	check( 'S4: the survey asks such a Reviewer about "a student"', 'a student' === cic_rev_survey_other( $so2, 'reviewer' ) );
	check( 'S4: a Reviewer who agreed, or has an account, is asked about the student by name', 'Ada Student' === cic_rev_survey_other( [ 'rv' => [ 'terms' => CIC_STUDENT_TERMS_VERSION ] + $so2['rv'] ] + $so2, 'reviewer' ) && 'Ada Student' === cic_rev_survey_other( [ 'rv' => [ 'user_id' => 5 ] + $so2['rv'] ] + $so2, 'reviewer' ) );
	check( 'S4: the student is asked about the Reviewer by name', 'Jo Reviewer' === cic_rev_survey_other( $so2, 'student' ) );
}
$sv2 = fn_body( "$core/reviews/survey.php", 'cic_rev_survey_view' );
$ss2 = fn_body( "$core/reviews/survey.php", 'cic_rev_survey_save' );
check( 'S4: the survey page and its save take the other person\'s name from cic_rev_survey_other()', false !== strpos( $sv2, '$other = $c ? cic_rev_survey_other( $c, $who ) : \'\';' ) && false !== strpos( $ss2, '$other  = cic_rev_survey_other( $c, $who );' ) && false === strpos( $sv2 . $ss2, "'student' === \$who ? (string) \$c['rv']['name']" ) );

// Q6: a Reviewer's own change of mode is a Session Change, and the room is chosen inside it
$sp6 = fn_body( "$core/reviews/reviewers.php", 'cic_rev_set_profile' );
check( 'Q6: the profile save sends mode and room through reviewer_room_changed and writes neither itself', false !== strpos( $sp6, "cic_rev_change(\n\t\t\t'reviewer_room_changed'," ) && false === strpos( $sp6, "'mode'    =>" ) && false === strpos( $sp6, "'room'    =>" ) && false === strpos( $sp6, 'cic_rev_next_room(' ) && false !== strpos( fn_body( "$core/reviews/change.php", 'cic_rev_change_facts' ), "\$facts['next_room'] = cic_rev_next_room( \$event_id );" ) );
check( 'Q6 (final review 8): a mode change that fails after the details are saved says the details were saved', false !== strpos( block( $sp6, 'if ( is_wp_error( $ok ) ) {' ), "return new WP_Error( \$ok->get_error_code(), 'Your details were saved, but whether you’ll be in the room or on Zoom wasn’t changed. ' . \$ok->get_error_message()" ) && false === strpos( $sp6, "if ( is_wp_error( \$ok ) ) {\n\t\t\treturn \$ok;" ) );
check( 'Q6: the profile is written before the Session Change, so its invites carry the new name', ( $o1 = strpos( $sp6, "'name'    => \$clean['name']," ) ) !== false && before( $sp6, "'name'    => \$clean['name'],", "cic_rev_change(\n\t\t\t'reviewer_room_changed'," ) );
// The room a format change or staff's save gives a Reviewer is picked, and checked, inside the Session Change, under the lock
$sm8 = fn_body( "$core/reviews/admin.php", 'cic_rev_sync_modes' );
$dr8 = fn_body( "$core/reviews/admin.php", 'cic_rev_do_reviewer' );
check( 'room: a format change moving Reviewers to Zoom names no room, so each gets the next free one under the lock', false !== strpos( $sm8, "'zoom' === \$mode ? [ 'mode' => 'zoom' ] :" ) && false === strpos( $sm8, 'cic_rev_next_room(' ) );
check( 'room: staff\'s save picks and checks no room outside the lock', false === strpos( $dr8, 'cic_rev_next_room(' ) && false === strpos( $dr8, 'cic_rev_reviewers_of(' ) && false !== strpos( $dr8, "unset( \$set['room'] );" ) && false !== strpos( fn_body( "$core/reviews/change.php", 'cic_rev_change_facts' ), "\$facts['rooms']" ) );
// The settings save says what wasn't saved: a Reviewer's mode, or the Event Zoom Link
$ds8 = fn_body( "$core/reviews/admin.php", 'cic_rev_do_settings' );
check( 'settings: the save checks each mode change and the Event Zoom Link, and says which wasn\'t changed', false !== strpos( $ds8, "\$ok = cic_rev_zoom_set( \$event_id, \$zoom );" ) && false !== strpos( $ds8, "\$ok = cic_rev_change(\n\t\t\t'reviewer_room_changed'," ) && false !== strpos( $ds8, "'The settings were saved, but '" ) );
check( 'settings: cic_rev_zoom_set returns the Session Change\'s answer', false !== strpos( fn_body( "$core/reviews/notify.php", 'cic_rev_zoom_set' ), "return cic_rev_change(\n\t\t'zoom_changed'," ) && false === strpos( fn_body( "$core/reviews/notify.php", 'cic_rev_zoom_set' ), '): void' ) );
// Shift and Cancel this Review Event say why they failed, not always "busy"
$aa8 = fn_body( "$core/reviews/admin.php", 'cic_rev_admin_actions' );
check( 'admin: a failed Shift or cancel shows the Session Change\'s own message', 2 === substr_count( $aa8, "\$res = [ false, \$ok->get_error_message() . ' Nothing was changed.' ];" ) && false === strpos( $aa8, 'This Review Event is busy right now' ) && false !== strpos( fn_body( "$core/reviews/lifecycle.php", 'cic_rev_cancel_event' ), 'return is_wp_error( $ok ) ? $ok : true;' ) );
check( 'admin: the alert of a moved all-day Review Event shows its new time as all day', false !== strpos( fn_body( "$core/reviews/admin.php", 'cic_rev_admin_alert' ), "'allday'   => \$row['allday'] ?? 0," ) );
// A sign-up found only by an unverified email shows nothing (S17)
check( 'S17: the viewer\'s own sign-up and the Portfolio reviews tab match by email only once it is verified', false !== strpos( fn_body( "$core/reviews/reviewers.php", 'cic_rev_mine' ), 'cic_email_verified( $u ) ? (string) $u->user_email : \'\'' ) && false !== strpos( fn_body( "$core/reviews/reviewers.php", 'cic_rev_reviewing' ), 'cic_email_verified( $u ) ? (string) $u->user_email : \'\'' ) );
check( 'profile: areas not sent keep the saved ones, even ones no longer on the list', false !== strpos( $sp6, "if ( ! array_key_exists( 'areas', \$in ) ) {" ) && false !== strpos( $sp6, 'cic_rev_reviewer_clean( array_intersect_key( $in, $now ) + $now, $areas,' ) );
check( 'profile: a PATCH that saved times and then failed on the details says the times were saved', false !== strpos( (string) file_get_contents( "$core/reviews/rest.php" ), "'Your times were saved, but your details weren’t. '" ) );
check( 'portfolio: a Reviewer with an account is given the link only when the file route would open it', false !== strpos( fn_body( "$core/reviews/sessions.php", 'cic_rev_reviewer_sessions' ), "if ( \$open && \$uid > 0 && \$terms && 'approved' === \$r['status'] && cic_rev_account_ok( \$uid ) )" ) );
// The survey: a busy lock is not read as already answered, and a short answer is cut by characters
check( 'survey: a busy save answers 503, and the page takes only cic_rev_survey_done as already answered', false !== strpos( fn_body( "$core/reviews/survey.php", 'cic_rev_survey_save' ), "'cic_rev_busy', 'Please try again.', [ 'status' => 503 ]" ) && false !== strpos( (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/review-event.js" ), "if (er.data && er.data.code === 'cic_rev_survey_done') {" ) );
try { lift( "$core/reviews/survey.php", 'cic_rev_survey_value' ); } catch ( Throwable $e ) { check( 'cic_rev_survey_value exists', false ); }
if ( function_exists( 'cic_rev_survey_value' ) ) {
	$sv8 = cic_rev_survey_value( [ 'type' => 'short' ], str_repeat( 'a', 299 ) . 'é' . 'b' );
	check( 'survey: a short answer is cut at 300 characters, never inside one', 'UTF-8' === mb_detect_encoding( $sv8, 'UTF-8', true ) && 300 === mb_strlen( $sv8 ) && str_ends_with( $sv8, 'é' ) );
}
// The invite names no Reviewer with no working email
$ics8 = cic_rev_ics( $rev_ev, $rev_s, [ 'email' => '' ] + $rev_r, 'REQUEST' );
check( 'rev ics: a Reviewer with no email gets no ATTENDEE line; the student keeps theirs', 1 === substr_count( $ics8, "\nATTENDEE" ) && false === strpos( $ics8, "mailto:\r" ) && false !== strpos( $ics8, 'mailto:ada@illinois.edu' ) );

// Q16, P14: what is read again under the lock is checked before use; the waitlist is told after the lock
$ss16 = fn_body( "$core/reviews/reviewers.php", 'cic_rev_set_slots' );
check( 'Q16: saving times checks the Reviewer and the Review Event read again under the lock before using them', ( $q1 = strpos( $ss16, "if ( ! \$row || \$row['id'] !== \$event_id ) {" ) ) !== false && before( $ss16, "if ( ! \$row || \$row['id'] !== \$event_id ) {", 'cic_rev_event_slots( $row )' ) && before( $ss16, 'cic_rev_with_event(', "if ( ! \$row || \$row['id'] !== \$event_id ) {" ) );
check( 'P14: new Availability is told after the lock is let go', in_order( strrpos( $ss16, "\t\t}\n\t);" ), strpos( $ss16, "do_action( 'cic_rev_slots_added'" ) ) );
$ds16 = fn_body( "$core/reviews/admin.php", 'cic_rev_do_settings' );
check( 'Q16: saving the settings checks the Review Event read again under the lock', ( $q3 = strpos( $ds16, "if ( ! \$row || \$row['id'] !== \$event_id || cic_rev_is_cancelled( \$row ) ) {" ) ) !== false && before( $ds16, "if ( ! \$row || \$row['id'] !== \$event_id || cic_rev_is_cancelled( \$row ) ) {", "\$row['settings']['len']" ) && before( $ds16, 'cic_rev_with_event(', "if ( ! \$row || \$row['id'] !== \$event_id || cic_rev_is_cancelled( \$row ) ) {" ) );

// Q15: staff's decision on a Reviewer is read again and written under the Review Event's lock, the decline's check with it
$st15 = fn_body( "$core/reviews/reviewers.php", 'cic_rev_set_status' );
$st15e = strrpos( $st15, "\t\t}\n\t);" );
check( 'Q15: the status is checked and written inside cic_rev_with_event(), and the email goes after it', ( $w1 = strpos( $st15, 'cic_rev_with_event(' ) ) !== false && before( $st15, 'cic_rev_with_event(', "if ( 'declined' === \$status && cic_rev_reviewer_upcoming( (int) \$r['id'] ) > 0 ) {" ) && false !== ( $w3 = strpos( $st15, '$wpdb->update(' ) ) && before( $st15, "if ( 'declined' === \$status && cic_rev_reviewer_upcoming( (int) \$r['id'] ) > 0 ) {", '$wpdb->update(' ) && in_order( $w3, $st15e, strpos( $st15, 'cic_email_queue(' ) ) && false === strpos( fn_body( "$core/reviews/admin.php", 'cic_rev_do_status' ), 'cic_rev_reviewer_upcoming(' ) );

// Q14: a Session Change's writes are one transaction: every write is checked, and a failed one rolls them all back
$cw14 = fn_body( "$core/reviews/change.php", 'cic_rev_change_write' );
check( 'Q14: the writes are in one transaction, each checked, rolled back on a failure, committed at the end', ( $x1 = strpos( $cw14, "\$wpdb->query( 'START TRANSACTION' );" ) ) !== false && before( $cw14, "\$wpdb->query( 'START TRANSACTION' );", '$wpdb->insert(' ) && 4 === substr_count( $cw14, 'false === $wpdb->update(' ) && in_order( strrpos( $cw14, 'false === $wpdb->update(' ), strrpos( $cw14, "false === \$wpdb->query( 'COMMIT' )" ) ) && false !== strpos( $cw14, "\$wpdb->query( 'ROLLBACK' );" ) );

// Q17: the portfolio link issued from a Reviewer's private link works whether or not the visitor is signed in
check( 'Q17: the file route asks cic_file_anon_ok for a vouched link, signed in or not', false !== strpos( (string) file_get_contents( "$core/accounts/files.php" ), "\$anon = isset( \$_GET['rs'] ) && apply_filters( 'cic_file_anon_ok'," ) );

// P4: a Review Event's page data reads its bookings once, not once per Reviewer
$vd4 = fn_body( "$core/reviews/reviewers.php", 'cic_rev_viewer_data' );
check( 'P4: the page data reads the bookings once and counts open and offered times from the same rows', 1 === substr_count( $vd4, 'cic_rev_booked_at(' ) && 1 === substr_count( $vd4, 'cic_rev_approved(' ) && false === strpos( $vd4, 'cic_rev_event_open(' ) && false === strpos( $vd4, 'cic_rev_event_offered(' ) && false !== strpos( $vd4, 'cic_rev_card( $r, $booked )' ) && false !== strpos( $vd4, 'cic_rev_open( $r, $booked )' ) );
check( 'P4: the open count (signed out too) is two queries', false !== strpos( fn_body( "$core/reviews/reviewers.php", 'cic_rev_event_open' ), "cic_rev_open( \$r, \$by[ (int) \$r['id'] ] ?? [] )" ) && false !== strpos( fn_body( "$core/reviews/reviewers.php", 'cic_rev_open' ), "\$booked ?? cic_rev_booked( (int) \$r['id'] )" ) );

// P15: the survey answers on the staff screen read the Reviewers and students once, not per answer
$as15 = fn_body( "$core/reviews/admin.php", 'cic_rev_admin_survey' );
check( 'P15: the survey answers use the Review Event\'s Reviewers read once and the students cached before the loop', ( $s1 = strpos( $as15, "\$rvs = array_column( cic_rev_reviewers_of( \$row['id'] ), null, 'id' );" ) ) !== false && before( $as15, "\$rvs = array_column( cic_rev_reviewers_of( \$row['id'] ), null, 'id' );", 'cache_users(' ) && before( $as15, 'cache_users(', 'foreach ( $rows as $a ) {' ) && false === strpos( $as15, 'cic_rev_reviewer(' ) );

/* Audit 2026-11-22, Expo registrations, public data and staff screens (task 5). */
// T6: a website must have a host with a dot once esc_url_raw() has had it (WordPress gives "not a site" a scheme)
foreach ( [ 'http://not a site', 'http://not%20a%20site', 'https://intranet', 'https://localhost:8080/x', 'http://.', 'http://acme.', 'https://' ] as $in ) {
	[ $c, ] = cic_expo_reg_clean( [ 'website' => $in ] + $ok, $pk, [], null );
	check( "T6: clean website refuses a host with no dot: $in", '' === $c['website'] );
	[ $c, $e ] = cic_org_clean_details( [ 'site' => $in ], 'employer', [], [] );
	check( "T6: org details refuse a host with no dot: $in", isset( $e['site'] ) && ! array_key_exists( 'site', $c ) );
}
foreach ( [ 'https://acme.com', 'http://www.acme.co.uk/jobs?x=1', 'https://acme.com:8080/', 'https://xn--bcher-kva.de' ] as $in ) {
	[ $c, ] = cic_expo_reg_clean( [ 'website' => $in ] + $ok, $pk, [], null );
	check( "T6: clean website keeps $in", $in === $c['website'] );
	[ $c, $e ] = cic_org_clean_details( [ 'site' => $in ], 'employer', [], [] );
	check( "T6: org details keep $in", ! $e && $in === $c['site'] );
}
// S18: a Representative's link works until 7 days after the Expo, and never once it is cancelled
lift( "$core/expo/rules.php", 'cic_expo_rep_link_live' );
check( 'S18: a Representative link works before and on the day', cic_expo_rep_link_live( 'published', 1000000, 900000 ) && cic_expo_rep_link_live( 'published', 1000000, 1000000 ) );
check( 'S18: a Representative link works through 7 days after the Expo, then stops', cic_expo_rep_link_live( 'past', 1000000, 1000000 + 7 * DAY_IN_SECONDS ) && ! cic_expo_rep_link_live( 'past', 1000000, 1000000 + 7 * DAY_IN_SECONDS + 1 ) && ! cic_expo_rep_link_live( 'published', 1000000, 1000000 + 7 * DAY_IN_SECONDS + 1 ) );
check( 'S18: a cancelled Expo\'s Representative links stop at once', ! cic_expo_rep_link_live( 'cancelled', 1000000, 900000 ) );
$rp18 = (string) file_get_contents( "$core/expo/reps.php" );
check( 'S18: the link\'s registration and Expo are refused once the link is no longer live', false !== strpos( fn_body( "$core/expo/reps.php", 'cic_expo_rep_context' ), "cic_expo_rep_link_live( (string) \$expo['status'], (int) \$expo['end_ts'], time() )" ) );
check( 'S18: GET /expo/rep asks the limiter before it looks at the token', ( $l18 = strpos( $rp18, "get_transient( cic_rate_key( 'expo_rep_bad' ) ) >= 30" ) ) !== false && ( $t18 = strpos( $rp18, 'cic_expo_rep_by_token( (int) $q->get_param' ) ) !== false && before( $rp18, "get_transient( cic_rate_key( 'expo_rep_bad' ) ) >= 30", 'cic_expo_rep_by_token( (int) $q->get_param' ) );
// S19: a cancelled Expo's attending students are not shown
check( 'S19: a cancelled Expo\'s attending students are over at once', cic_expo_students_over( 1000000, 900000, 'cancelled' ) && ! cic_expo_students_over( 1000000, 900000, 'published' ) && ! cic_expo_students_over( 1000000, 900000 ) );
check( 'S19: who may see the attending students asks with the Expo\'s status', false !== strpos( fn_body( "$core/expo/attendees.php", 'cic_expo_students_viewer' ), "cic_expo_students_over( (int) \$expo['end_ts'], time(), (string) \$expo['status'] )" ) );

// S27: a logo over 4000 pixels a side is refused before its sizes are made
$ls27 = fn_body( "$core/accounts/org-public.php", 'cic_org_logo_store' );
check( 'S27: the logo upload refuses more than 4000 pixels a side, before media_handle_sideload()', ( $p27 = strpos( $ls27, '(int) $size[0] > 4000 || (int) $size[1] > 4000' ) ) !== false && before( $ls27, '(int) $size[0] > 4000 || (int) $size[1] > 4000', 'media_handle_sideload(' ) );

// Q18: registering again on a withdrawn row clears the Space and arrival staff set, and sends the kept Representatives their links again
$rc18 = fn_body( "$core/expo/registrations.php", 'cic_expo_reg_create' );
check( 'Q18: the withdrawn row starts over without its Space or arrival', false !== strpos( $rc18, "'space_id' => 0," ) && false !== strpos( $rc18, "'arrived'  => null," ) );
check( 'Q18: its kept Representatives are marked unsent, after they are saved', ( $s18 = strpos( $rc18, "\$wpdb->update( cic_expo_tables()['reps'], [ 'sent' => 0 ], [ 'reg_id' => \$rid ] );" ) ) !== false && before( $rc18, "cic_expo_reps_save( \$rid, \$clean['reps'] );", "\$wpdb->update( cic_expo_tables()['reps'], [ 'sent' => 0 ], [ 'reg_id' => \$rid ] );" ) );

// S9: registering again on a withdrawn row is capped at 3 a day per organization and Expo, before anything is written
check( 'S9: re-registration is capped per organization and Expo before the row is written', ( $c9 = strpos( $rc18, "if ( \$was && ! cic_rate_ok( 'expo_rereg_' . \$expo['id'], 3, DAY_IN_SECONDS, \$org ) ) {" ) ) !== false && before( $rc18, "if ( \$was && ! cic_rate_ok( 'expo_rereg_' . \$expo['id'], 3, DAY_IN_SECONDS, \$org ) ) {", '$wpdb->update(' ) && before( $rc18, 'return cic_expo_invalid( $errors );', "if ( \$was && ! cic_rate_ok( 'expo_rereg_' . \$expo['id'], 3, DAY_IN_SECONDS, \$org ) ) {" ) );

// Q24: a failed write is an error, not "Saved." or "already registered"
check( 'Q24: saving an Expo or a package checks the update', false !== strpos( fn_body( "$core/expo/expos.php", 'cic_expo_save' ), "if ( false === \$wpdb->update( \$t, \$row, [ 'id' => \$id ] ) ) {" ) && false !== strpos( fn_body( "$core/expo/expos.php", 'cic_expo_package_save' ), "if ( false === \$wpdb->update( \$t, \$row, [ 'id' => \$id ] ) ) {" ) );
$rc24 = fn_body( "$core/expo/registrations.php", 'cic_expo_reg_create' );
check( 'Q24: a registration\'s failed insert is "already registered" only when the row is there', false !== strpos( $rc24, "if ( ! \$ok && cic_expo_reg_for_org( \$expo['id'], \$org ) ) {" ) && 2 === substr_count( $rc24, "'Your registration couldn’t be saved. Please try again.'" ) && false !== strpos( $rc24, 'if ( false === $ok ) {' ) );
check( 'Q24: changing a registration and moving its status check the update', false !== strpos( fn_body( "$core/expo/registrations.php", 'cic_expo_reg_update' ), "if ( false === \$wpdb->update( cic_expo_tables()['regs'], cic_expo_reg_cols( \$clean ), [ 'id' => \$rid ] ) ) {" ) && false !== strpos( fn_body( "$core/expo/registrations.php", 'cic_expo_reg_act' ), "if ( false === \$wpdb->update( cic_expo_tables()['regs'], \$set, [ 'id' => \$rid ] ) ) {" ) );
check( 'Q24: the Expo\'s Review Event that couldn\'t be written warns staff', false !== strpos( fn_body( "$core/expo/review.php", 'cic_expo_review_move' ), "if ( false === \$wpdb->update( cic_rev_tables()['events']," ) );

// Q19: a published Expo whose Review Event has Reviewers or booked Review Sessions can't go back to draft
$iu19 = fn_body( "$core/expo/review.php", 'cic_expo_review_in_use' );
check( 'Q19: in use means pending or approved Reviewers, or booked Review Sessions, of a Review Event not cancelled', false !== strpos( $iu19, "if ( ! \$row || cic_rev_is_cancelled( \$row ) ) {" ) && false !== strpos( $iu19, "status IN ( 'pending', 'approved' )" ) && false !== strpos( $iu19, "status = 'booked'" ) );
check( 'Q19: saving a published Expo as a draft is refused while its Review Event is in use, saying to cancel', false !== strpos( fn_body( "$core/expo/expos.php", 'cic_expo_save' ), "\$was && 'published' === \$was['status'] && 'draft' === \$status && function_exists( 'cic_expo_review_in_use' ) && cic_expo_review_in_use( \$id )" ) && false !== strpos( fn_body( "$core/expo/expos.php", 'cic_expo_save' ), 'Cancel the Expo instead.' ) );

// P10 (Expo): the expo_id keys on choices and answers, with the schema version raised; a package's count of registrations uses expo_org
$esc10 = fn_body( "$core/expo/schema.php", 'cic_expo_install_tables' );
check( 'P10: Expo choices and answers have an expo_id key; the schema version is 6', ( $ch10 = strpos( $esc10, "CREATE TABLE {\$t['choices']}" ) ) !== false && ( $an10 = strpos( $esc10, "CREATE TABLE {\$t['answers']}" ) ) !== false && false !== strpos( substr( $esc10, $ch10, strpos( $esc10, ') $c;', $ch10 ) - $ch10 ), "KEY expo_id (expo_id)" ) && false !== strpos( substr( $esc10, $an10, strpos( $esc10, ') $c;', $an10 ) - $an10 ), "KEY expo_id (expo_id)" ) && false !== strpos( (string) file_get_contents( "$core/expo/schema.php" ), 'const CIC_EXPO_DB = 6;' ) );
check( 'P10: deleting a package counts its registrations within its Expo', false !== strpos( fn_body( "$core/expo/expos.php", 'cic_expo_package_delete' ), 'WHERE expo_id = %d AND package_id = %d", $pkg[\'expo_id\'], $id )' ) );

// P11: the staff lists read the Representatives of all their registrations in one query, and their packages once
lift( "$core/expo/schema.php", 'cic_expo_tables' );
if ( ! defined( 'ARRAY_A' ) ) define( 'ARRAY_A', 'ARRAY_A' );
foreach ( [ 'cic_expo_reps_of', 'cic_expo_reps', 'cic_expo_reg_row' ] as $f ) lift( "$core/expo/registrations.php", $f );
$GLOBALS['wpdb'] = new class {
	public $prefix = 'wp_'; public $asked = [];
	function prepare( $q, ...$a ) { return [ $q, $a ]; }
	function get_results( $q, $o = null ) { $this->asked[] = $q; return [ [ 'id' => '2', 'reg_id' => '9', 'name' => 'Bo', 'email' => 'bo@x.test', 'user_id' => '0' ], [ 'id' => '4', 'reg_id' => '7', 'name' => 'Al', 'email' => 'al@x.test', 'user_id' => '5' ], [ 'id' => '6', 'reg_id' => '9', 'name' => 'Cy', 'email' => 'cy@x.test', 'user_id' => '0' ] ]; }
};
$ro11 = cic_expo_reps_of( [ 7, '9', 11 ] );
check( 'P11: the Representatives of three registrations are one query', 1 === count( $GLOBALS['wpdb']->asked ) && false !== strpos( (string) $GLOBALS['wpdb']->asked[0], 'WHERE reg_id IN (7,9,11) ORDER BY id' ) );
check( 'P11: each registration gets its own Representatives in order, and one with none an empty list', [ 7, 9, 11 ] === array_keys( $ro11 ) && [] === $ro11[11] && [ 'Bo', 'Cy' ] === array_column( $ro11[9], 'name' ) && 5 === $ro11[7][0]['user_id'] );
$rr11 = cic_expo_reg_row( [ 'id' => '9', 'expo_id' => '1', 'org_id' => '3', 'package_id' => '5', 'created_by' => '0', 'disciplines' => 'gd,id' ], $ro11[9], [ 5 => [ 'id' => 5, 'name' => 'Gold', 'price' => 100, 'tables' => 1 ] ] );
check( 'P11: a registration row built from what the list read asks nothing more', 1 === count( $GLOBALS['wpdb']->asked ) && 'Gold' === $rr11['package']['name'] && [ 'Bo', 'Cy' ] === array_column( $rr11['reps'], 'name' ) && [ 'gd', 'id' ] === $rr11['disciplines'] );
check( 'P11: a package the Expo no longer has shows as none', 0 === cic_expo_reg_row( [ 'id' => '9', 'expo_id' => '1', 'org_id' => '3', 'package_id' => '8', 'created_by' => '0', 'disciplines' => '' ], [], [] )['package']['id'] );
$ro11 = fn_body( "$core/expo/admin.php", 'cic_expo_regs_of' );
check( 'P11: the staff lists pass the Representatives and packages they read once', false !== strpos( $ro11, 'cic_expo_reps_of( array_column( $rows, \'id\' ) )' ) && false !== strpos( $ro11, 'cic_expo_packages( $expo_id )' ) && false !== strpos( $ro11, 'cic_expo_reg_row( $r, $reps[ (int) $r[\'id\'] ] ?? [], $pkgs )' ) );
$ao11 = fn_body( "$core/expo/admin.php", 'cic_expo_attendees_of' );
check( 'P11: the Expo Attendees\' accounts are read in one query before the loop', ( $cu11 = strpos( $ao11, 'cache_users(' ) ) !== false && before( $ao11, 'cache_users(', 'get_userdata(' ) );

// P12: an email to every member of an organization, and a Representative's link, go through the mail queue
$em12 = fn_body( "$core/expo/notify.php", 'cic_expo_mail' );
check( 'P12: the organization\'s members are emailed through the queue (only who registered hears at once)', false !== strpos( $em12, "\$send = 'expo_reg_received' === \$id ? 'cic_email' : 'cic_email_queue';" ) && false !== strpos( $em12, '$send( $id, $u->user_email,' ) && false === strpos( $em12, 'cic_email( $id' ) );
$rm12 = fn_body( "$core/expo/reps.php", 'cic_expo_reps_mail' );
check( 'P12: a Representative\'s link goes through the queue, after the claim', ( $q12 = strpos( $rm12, "cic_email_queue( 'expo_rep_confirmed'" ) ) !== false && before( $rm12, 'SET sent = 1 WHERE id = %d AND sent = 0', "cic_email_queue( 'expo_rep_confirmed'" ) && false === strpos( $rm12, "cic_email( 'expo_rep_confirmed'" ) );

// P1: how long the cached public data may be kept: 10 minutes at most, never past the moment an Expo ends (the current one
// changes then, and an ended one lists no Exhibitors)
lift( "$core/expo/rules.php", 'cic_expo_front_ttl' );
$ex1 = [ [ 'end_ts' => 1300 ], [ 'end_ts' => 1100 ], [ 'end_ts' => 900 ] ];
check( 'P1: the cache ends the second after the next Expo ends', 101 === cic_expo_front_ttl( $ex1, 1000 ) && 200 === cic_expo_front_ttl( $ex1, 1101 ) );
check( 'P1: the cache lasts at most 10 minutes', 600 === cic_expo_front_ttl( [ [ 'end_ts' => 100000 ] ], 1000 ) && 600 === cic_expo_front_ttl( [], 1000 ) && 600 === cic_expo_front_ttl( $ex1, 1301 ) );
check( 'P1: an Expo ending this second still gets a moment', 1 === cic_expo_front_ttl( [ [ 'end_ts' => 1000 ] ], 1000 ) );

// P1: the public data is built once and kept until a write clears it; the two getters are remembered for the request
foreach ( [ 'cic_expo_memo_reset', 'cic_expo_front_bust', 'cic_expo_front', 'cic_expo_get', 'cic_expo_current', 'cic_expo_row' ] as $f ) lift( "$core/expo/expos.php", $f );
lift( "$core/expo/rules.php", 'cic_expo_pick_current' );
$GLOBALS['p1_built'] = 0;
$GLOBALS['p1_rows']  = [ [ 'id' => '3', 'start_ts' => (string) ( time() + 900 ), 'end_ts' => (string) ( time() + 1800 ), 'status' => 'published', 'settings' => '{}' ] ];
if ( ! function_exists( 'cic_expo_all' ) ) { function cic_expo_all() { return array_map( 'cic_expo_row', $GLOBALS['p1_rows'] ); } }
if ( ! function_exists( 'cic_expo_front_build' ) ) { function cic_expo_front_build( $e ) { $GLOBALS['p1_built']++; return $e ? [ 'id' => $e['id'], 'n' => $GLOBALS['p1_built'] ] : null; } }
unset( $GLOBALS['__tr']['cic_expo_front'] );
$f1a = cic_expo_front();
$f1b = cic_expo_front();
check( 'P1: the public data is built once and then read from the transient', 1 === $GLOBALS['p1_built'] && $f1a === $f1b && 3 === $f1a['id'] );
cic_expo_front_bust();
check( 'P1: after cic_expo_front_bust() it is built again', 2 === cic_expo_front()['n'] && 2 === $GLOBALS['p1_built'] );
$GLOBALS['p1_rows'] = [];
cic_expo_front_bust();
check( 'P1: no Expo is kept too (null), not built on every view', null === cic_expo_front() && null === cic_expo_front() && 3 === $GLOBALS['p1_built'] );
$GLOBALS['wpdb'] = new class {
	public $prefix = 'wp_'; public $rows = 0;
	function prepare( $q, ...$a ) { return [ $q, $a ]; }
	function get_row( $q, $o = null ) { $this->rows++; return [ 'id' => '7', 'start_ts' => '1', 'end_ts' => '2', 'status' => 'draft', 'settings' => '' ]; }
};
cic_expo_memo_reset();
cic_expo_get( 7 );
cic_expo_get( 7 );
check( 'P1: cic_expo_get() reads an Expo once a request', 1 === $GLOBALS['wpdb']->rows );
cic_expo_memo_reset();
cic_expo_get( 7 );
check( 'P1: cic_expo_memo_reset() forgets it', 2 === $GLOBALS['wpdb']->rows );
$GLOBALS['p1_rows'] = [ [ 'id' => '4', 'start_ts' => (string) ( time() + 900 ), 'end_ts' => (string) ( time() + 1800 ), 'status' => 'published', 'settings' => '{}' ] ];
cic_expo_memo_reset();
$c1 = cic_expo_current();
$GLOBALS['p1_rows'] = [];
check( 'P1: cic_expo_current() is remembered until reset', $c1 === cic_expo_current() && 4 === $c1['id'] );
cic_expo_front_bust();
check( 'P1: a bust forgets the current Expo too', null === cic_expo_current() );
$lk1 = fn_body( "$core/expo/registrations.php", 'cic_expo_locked' );
check( 'P1: what runs under the Expo\'s lock reads the Expos again', ( $m1 = strpos( $lk1, 'cic_expo_memo_reset();' ) ) !== false && before( $lk1, 'cic_lock( $lock, 10 )', 'cic_expo_memo_reset();' ) && before( $lk1, 'cic_expo_memo_reset();', 'return $fn();' ) );
$ex1s = (string) file_get_contents( "$core/expo/expos.php" );
foreach ( [ 'delete_transient_cic_ev_site', 'delete_transient_cic_site_data', 'save_post_ci_org', 'set_user_role', 'deleted_user' ] as $h1 ) check( "P1: the public data is cleared on $h1", false !== strpos( $ex1s, "add_action( '$h1', 'cic_expo_front_bust' );" ) );
check( 'P1: the public data is cleared when an account\'s organization changes', false !== strpos( $ex1s, "foreach ( [ 'added_user_meta', 'updated_user_meta', 'deleted_user_meta' ] as \$cic_hook ) {" ) && false !== strpos( $ex1s, "if ( 'cic_org' === \$key ) {" ) );
// every writer of what the public data shows clears it: [ file, function, how many calls ]
foreach ( [
	[ 'expo/expos.php', 'cic_expo_save', 2 ], [ 'expo/expos.php', 'cic_expo_package_save', 2 ], [ 'expo/expos.php', 'cic_expo_package_delete', 1 ],
	[ 'expo/registrations.php', 'cic_expo_reg_create', 1 ], [ 'expo/registrations.php', 'cic_expo_reg_update', 1 ], [ 'expo/registrations.php', 'cic_expo_reg_act', 1 ],
	[ 'expo/review.php', 'cic_expo_review_create', 1 ], [ 'expo/review.php', 'cic_expo_review_move', 1 ], [ 'accounts/org-public.php', 'cic_org_logo_store', 1 ],
	[ 'expo/program.php', 'cic_expo_item_save', 1 ], [ 'expo/program.php', 'cic_expo_person_add', 1 ], [ 'expo/program.php', 'cic_expo_person_remove', 1 ], [ 'expo/program.php', 'cic_expo_erase_person', 1 ],
	[ 'expo/program.php', 'cic_expo_person_set_moderator', 1 ], [ 'expo/program.php', 'cic_expo_item_cancel', 1 ], [ 'expo/program.php', 'cic_expo_invite_apply', 1 ],
	[ 'expo/myexpo.php', 'cic_expo_promote_locked', 1 ], [ 'expo/myexpo.php', 'cic_expo_places_from_choices', 1 ], [ 'expo/myexpo.php', 'cic_expo_choose', 1 ], [ 'expo/myexpo.php', 'cic_expo_unchoose', 1 ], [ 'expo/myexpo.php', 'cic_expo_release_try', 1 ],
] as [ $f1, $fn1, $k1 ] ) {
	check( "P1: $fn1 clears the public data", $k1 === substr_count( fn_body( "$core/$f1", $fn1 ), 'cic_expo_front_bust();' ) );
}

// S4, fix round 1: every other email to such a Reviewer withholds the student's name and says to open their link
$cm4b = fn_body( "$core/reviews/change.php", 'cic_rev_change_mail' );
check( 'S4: the Reviewer\'s copy of a cancellation names no student when they may not see it, and carries their link', false !== strpos( $cm4b, "'student'     => \$hide ? 'A student' : \$c['stu']->display_name," ) && false !== strpos( $cm4b, "'reviewer'    => 'reviewer' === \$m['to'] ? ( \$hide ? 'a student' : \$c['stu']->display_name ) : \$c['rv']['name']," ) && 2 === substr_count( $cm4b, "'hidden'      => \$hide ? cic_rev_hidden_block( \$rv, \$row ) : cic_email_block( '' )," ) && false !== strpos( $cm4b, "\$said = \$hide && isset( \$m['changed_hidden'] )" ) );
$sm4 = fn_body( "$core/reviews/survey.php", 'cic_rev_survey_mail' );
check( 'S4: the Session Survey to such a Reviewer names no student and carries their link', false !== strpos( $sm4, "\$hide  = 'reviewer' === \$who && cic_rev_hides_students( \$c['rv'] );" ) && false !== strpos( $sm4, "( \$hide ? 'a student' : (string) \$c['stu']->display_name )" ) && false !== strpos( $sm4, "'hidden'      => \$hide ? cic_rev_hidden_block( \$c['rv'], \$c['row'] ) : cic_email_block( '' )," ) );
$nt4 = (string) file_get_contents( "$core/reviews/notify.php" );
$hb4 = fn_body( "$core/reviews/notify.php", 'cic_rev_hidden_block' );
check( 'S4: the cancellation and survey emails have the {hidden} block, which says to open their link only to such a Reviewer', 4 === substr_count( $nt4, '\n\n{hidden}\n\n' ) && false !== strpos( $hb4, "if ( ! cic_rev_hides_students( \$rv ) ) {\n\t\treturn cic_email_block( '' );" ) && false !== strpos( $hb4, 'CIC_REV_HIDDEN_WHO' ) && false !== strpos( $hb4, 'cic_rev_manage_link( $rv, $row )' ) );

/* Audit 2026-11-22, Expo Program, My Expo, surveys and mailings (task 6). */
// P9: waitlist promotion reads the waitlist once, and the waiting people's places and their times in two queries
foreach ( [ 'cic_expo_held_clash', 'cic_expo_places_held' ] as $f ) lift( "$core/expo/myexpo.php", $f );
$en9 = [ 'start_ts' => 1000, 'end_ts' => 2000 ];
check( 'P9: a place at the same time clashes; one that only touches, or has no time, does not', cic_expo_held_clash( [ 5 => [ 1500, 2500 ] ], 9, $en9 ) && ! cic_expo_held_clash( [ 5 => [ 2000, 3000 ] ], 9, $en9 ) && ! cic_expo_held_clash( [ 5 => [ 0, 0 ] ], 9, $en9 ) );
check( 'P9: the item\'s own place never clashes, and an item with no time clashes with nothing', ! cic_expo_held_clash( [ 9 => [ 1000, 2000 ] ], 9, $en9 ) && ! cic_expo_held_clash( [ 5 => [ 1000, 2000 ] ], 9, [ 'start_ts' => 0, 'end_ts' => 0 ] ) && ! cic_expo_held_clash( [ 5 => [ 1000, 2000 ] ], 9, null ) && ! cic_expo_held_clash( [], 9, $en9 ) );
$GLOBALS['wpdb'] = new class {
	public $prefix = 'wp_'; public $asked = [];
	function prepare( $q, ...$a ) { return vsprintf( str_replace( [ '%d', '%s' ], [ '%d', "'%s'" ], $q ), $a ); }
	function get_results( $q, $o = null ) {
		$this->asked[] = $q;
		if ( false !== strpos( $q, 'wp_cic_expo_choices' ) ) return [ [ 'user_id' => '3', 'item_id' => '5' ], [ 'user_id' => '3', 'item_id' => '6' ], [ 'user_id' => '4', 'item_id' => '5' ], [ 'user_id' => '4', 'item_id' => '8' ] ];
		return [ [ 'item_id' => '5', 'start_ts' => '1000', 'end_ts' => '2000' ], [ 'item_id' => '6', 'start_ts' => '0', 'end_ts' => '0' ], [ 'item_id' => '5', 'start_ts' => '7000', 'end_ts' => '8000' ] ];
	}
};
$ph9 = cic_expo_places_held( 2, [ 3, '4', 3, 0 ] );
check( 'P9: the waiting people\'s places and times are two queries, for the Expo, its places and those people', 2 === count( $GLOBALS['wpdb']->asked ) && false !== strpos( $GLOBALS['wpdb']->asked[0], "expo_id = 2 AND status = 'place' AND user_id IN ( 3,4 )" ) && false !== strpos( $GLOBALS['wpdb']->asked[1], "kind = 'item' AND item_id IN ( 5,6,8 ) ORDER BY id" ) );
check( 'P9: each person gets their places with the item\'s first entry\'s time; a place with no entry is left out', [ 3 => [ 5 => [ 1000, 2000 ], 6 => [ 0, 0 ] ], 4 => [ 5 => [ 1000, 2000 ] ] ] === $ph9 );
$GLOBALS['wpdb']->asked = [];
check( 'P9: no one waiting asks nothing', [] === cic_expo_places_held( 2, [] ) && [] === $GLOBALS['wpdb']->asked );
$pl9 = fn_body( "$core/expo/myexpo.php", 'cic_expo_promote_locked' );
check( 'P9: promotion reads the waitlist and the places once, before its loop, and asks nothing inside it', ( $w9 = strpos( $pl9, '$rows  = cic_expo_waitlist( $item_id );' ) ) !== false && before( $pl9, '$rows  = cic_expo_waitlist( $item_id );', 'cic_expo_places_held(' ) && false !== ( $l9 = strpos( $pl9, 'while ( $taken < $item[\'capacity\'] ) {' ) ) && before( $pl9, 'cic_expo_places_held(', 'while ( $taken < $item[\'capacity\'] ) {' ) && 1 === substr_count( $pl9, 'cic_expo_waitlist(' ) && false === strpos( $pl9, 'cic_expo_place_clash(' ) && false !== strpos( substr( $pl9, $l9 ), 'cic_expo_held_clash( $held[ $who ] ?? [], $item_id, $entry )' ) );
$pc9 = fn_body( "$core/expo/myexpo.php", 'cic_expo_places_from_choices' );
check( 'P9: an open Workshop given places reads its choosers\' places once, not per chooser', ( $h9 = strpos( $pc9, 'cic_expo_places_held(' ) ) !== false && before( $pc9, 'cic_expo_places_held(', 'foreach ( $rows as $r ) {' ) && false === strpos( $pc9, 'cic_expo_place_clash(' ) );
// P13: who takes part is worked out once per person and Expo in a request, and again after a change
$GLOBALS['who13'] = 0;
// stand-ins, declared here (not hoisted to the top of the run) and only when nothing has the name; lift() refuses them from here on
foreach ( [ 'cic_expo_verified_email', 'cic_expo_attendee', 'cic_expo_member_reg', 'cic_expo_roles', 'cic_expo_is_reviewer' ] as $fn ) check( "P13: $fn is the check's stand-in, not one already loaded", ! function_exists( $fn ) );
if ( ! function_exists( 'cic_expo_verified_email' ) ) { function cic_expo_verified_email( $uid ) { return 'p@x.test'; } }
if ( ! function_exists( 'cic_expo_attendee' ) ) { function cic_expo_attendee( $e, $uid ) { $GLOBALS['who13']++; return [ 'status' => 'attending' ]; } }
if ( ! function_exists( 'cic_expo_member_reg' ) ) { function cic_expo_member_reg( $uid, $e ) { return null; } }
if ( ! function_exists( 'cic_expo_roles' ) ) { function cic_expo_roles( $e, $uid, $m ) { return []; } }
if ( ! function_exists( 'cic_expo_is_reviewer' ) ) { function cic_expo_is_reviewer( $e, $uid, $m ) { return false; } }
if ( ! function_exists( 'user_can' ) ) { function user_can( $u, $c ) { return in_array( $u, $GLOBALS["__admins"] ?? [], true ); } } // false unless a check names Administrators in $GLOBALS["__admins"]
lift( "$core/expo/myexpo.php", 'cic_expo_who' );
cic_expo_memo_reset();
$w13 = cic_expo_who( 7, [ 'id' => 2 ] );
check( 'P13: the second ask for the same person and Expo is remembered', $w13 === cic_expo_who( 7, [ 'id' => 2 ] ) && 1 === $GLOBALS['who13'] && $w13['viewer']['taking_part'] && $w13['attending'] );
cic_expo_who( 8, [ 'id' => 2 ] );
cic_expo_who( 7, [ 'id' => 3 ] );
check( 'P13: another person or another Expo is worked out on its own', 3 === $GLOBALS['who13'] );
cic_expo_front_bust();
cic_expo_who( 7, [ 'id' => 2 ] );
check( 'P13: a change (cic_expo_front_bust(), or the Expo\'s lock taken) forgets it', 4 === $GLOBALS['who13'] );
// P7: what each person rates is read for the whole Expo in two queries, not by building each person's My Expo
lift( "$core/expo/survey.php", 'cic_expo_survey_chosen' );
lift( "$core/expo/survey.php", 'cic_expo_survey_items' );
$GLOBALS['wpdb'] = new class {
	public $prefix = 'wp_'; public $asked = [];
	function prepare( $q, ...$a ) { return vsprintf( $q, $a ); }
	function get_results( $q, $o = null ) {
		$this->asked[] = $q;
		if ( false !== strpos( $q, 'FROM wp_cic_expo_choices' ) ) return [ [ 'user_id' => '3', 'item_id' => '5' ], [ 'user_id' => '3', 'item_id' => '6' ], [ 'user_id' => '3', 'item_id' => '5' ], [ 'user_id' => '4', 'item_id' => '6' ], [ 'user_id' => '4', 'item_id' => '7' ], [ 'user_id' => '5', 'item_id' => '7' ] ];
		return [ [ 'item_id' => '6', 'user_id' => '3', 'email' => 'c@x.test' ], [ 'item_id' => '7', 'user_id' => '0', 'email' => 'P@x.test' ], [ 'item_id' => '5', 'user_id' => '9', 'email' => 'p@x.test' ] ];
	}
};
$sc7 = cic_expo_survey_chosen( 2 );
check( 'P7: two queries for the whole Expo: the chosen and placed published items with an entry, in My Expo order, and who presents', 2 === count( $GLOBALS['wpdb']->asked ) && false !== strpos( $GLOBALS['wpdb']->asked[0], "c.expo_id = 2 AND i.status = 'published' AND c.status IN ( 'chosen', 'place' )" ) && false !== strpos( $GLOBALS['wpdb']->asked[0], "JOIN wp_cic_expo_entries e ON e.kind = 'item' AND e.item_id = c.item_id" ) && false !== strpos( $GLOBALS['wpdb']->asked[0], 'ORDER BY e.start_ts = 0, e.start_ts, e.end_ts, e.id' ) && false !== strpos( $GLOBALS['wpdb']->asked[1], "i.expo_id = 2 AND i.status = 'published' AND ( p.role = 'presenter' OR ( p.role IN ( 'panelist', 'moderator' ) AND p.status = 'accepted' ) )" ) );
check( 'P7: each item once; not what they present, by account or by their verified email on a row with no account', [ 3 => [ 5 ], 4 => [ 6 ] ] === $sc7 );
check( 'P7: a person gets their own list, and a Representative without an account none', [ 5 ] === cic_expo_survey_items( [ 'user_id' => 3 ], $sc7 ) && [] === cic_expo_survey_items( [ 'user_id' => 5 ], $sc7 ) && [] === cic_expo_survey_items( [ 'user_id' => 0 ], $sc7 ) );
// Q5: the Expo Survey, its reminder and the Return Invitations are queued in the locked step that claims them, in one transaction with the claim
$mc5 = fn_body( "$core/expo/survey.php", 'cic_expo_milestone_claim' );
check( 'Q5: a milestone\'s inside work and its claim are one transaction: begun before, committed after the save, rolled back otherwise', ( $b5 = strpos( $mc5, "\$wpdb->query( 'START TRANSACTION' );" ) ) !== false && before( $mc5, "\$wpdb->query( 'START TRANSACTION' );", '$inside( $e )' ) && before( $mc5, '$inside( $e )', 'cic_expo_save( [ \'settings\' => [ $key => $now ] + (array) $more ], $expo_id )' ) && before( $mc5, 'cic_expo_save( [ \'settings\' => [ $key => $now ] + (array) $more ], $expo_id )', "\$wpdb->query( 'COMMIT' )" ) && false !== strpos( $mc5, "\$wpdb->query( 'ROLLBACK' );" ) );
$ss5 = fn_body( "$core/expo/survey.php", 'cic_expo_survey_send' );
check( 'Q5: a failed survey send or Return Invitation send is logged after its transaction is rolled back, so the log is kept', ( $l5 = strpos( $ss5, "cic_log( 'expo_survey_failed'" ) ) !== false && before( $ss5, 'if ( ! $e ) {', "cic_log( 'expo_survey_failed'" ) && ( $l5 = strpos( $rs5b = fn_body( "$core/expo/returns.php", 'cic_expo_return_send' ), "cic_log( 'expo_returns_failed'" ) ) !== false && before( $rs5b, "\$wpdb->query( 'ROLLBACK' );", "cic_log( 'expo_returns_failed'" ) );
check( 'Q5: the survey is queued inside the claim\'s locked step, after its rows are made, and not after the lock', ( $p5 = strpos( $ss5, "cic_expo_survey_mail( 'expo_survey', \$row, \$claimed )" ) ) !== false && before( $ss5, 'INSERT IGNORE INTO', "cic_expo_survey_mail( 'expo_survey', \$row, \$claimed )" ) && before( $ss5, "cic_expo_survey_mail( 'expo_survey', \$row, \$claimed )", "return is_array( \$own ) && \$own ? [] : [ 'survey' => cic_expo_survey_global() ];" ) && 1 === substr_count( $ss5, 'cic_expo_survey_mail(' ) );
$sr5 = fn_body( "$core/expo/survey.php", 'cic_expo_survey_remind' );
check( 'Q5: the reminder is queued inside the claim\'s locked step, after the rows are marked, and not after the lock', ( $p5 = strpos( $sr5, "cic_expo_survey_mail( 'expo_survey_reminder', \$row, \$x )" ) ) !== false && before( $sr5, 'UPDATE $t SET reminded', "cic_expo_survey_mail( 'expo_survey_reminder', \$row, \$x )" ) && before( $sr5, "cic_expo_survey_mail( 'expo_survey_reminder', \$row, \$x )", "\t\t\treturn [];\n\t\t}\n\t);" ) && 1 === substr_count( $sr5, 'cic_expo_survey_mail(' ) );
$rs5 = fn_body( "$core/expo/returns.php", 'cic_expo_return_send' );
check( 'Q5: Return Invitations are queued under the lock, then returns_sent is saved last, before the one transaction commits (final review 7)', ( $b5 = strpos( $rs5, "\$wpdb->query( 'START TRANSACTION' );" ) ) !== false && before( $rs5, "\$wpdb->query( 'START TRANSACTION' );", "cic_email_queue( 'expo_return_invite'" ) && before( $rs5, "cic_email_queue( 'expo_return_invite'", "cic_expo_save( [ 'settings' => [ 'returns_sent' => time() ] ], \$expo_id )" ) && before( $rs5, "cic_expo_save( [ 'settings' => [ 'returns_sent' => time() ] ], \$expo_id )", "\$wpdb->query( 'COMMIT' )" ) && 1 === substr_count( $rs5, 'cic_expo_save(' ) && before( $rs5, "\$wpdb->query( 'COMMIT' )", 'if ( is_wp_error( $res ) ) {' ) && 1 === substr_count( $rs5, 'cic_email_queue(' ) && false !== ( $r5 = strpos( $rs5, "\$wpdb->query( 'ROLLBACK' );" ) ) && before( $rs5, "\$wpdb->query( 'COMMIT' )", "\$wpdb->query( 'ROLLBACK' );" ) && false !== strpos( substr( $rs5, $b5, $r5 - $b5 ), '} finally {' ) );
check( 'Q5: the rows a failed Return Invitation send left are cleared under the lock before the transaction starts, so a failed attempt\'s rollback does not put them back (CI run 45085879405)', false !== strpos( $rs5, 'DELETE FROM $t WHERE expo_id = %d' ) && before( $rs5, '$t = cic_expo_tables()[\'returns\'];', 'DELETE FROM $t WHERE expo_id = %d' ) && before( $rs5, 'DELETE FROM $t WHERE expo_id = %d', "\$wpdb->query( 'START TRANSACTION' );" ) );
// Final review 3: a queued email that couldn't be written is a failure the caller sees; the survey, its reminder and the Return Invitations then claim nothing
check( 'mail queue: the add says whether the row was written, and cic_email_queue() passes it on', false !== strpos( fn_body( "$core/accounts/core.php", 'cic_mailq_add' ), 'return false !== $wpdb->insert(' ) && false !== strpos( fn_body( "$core/emails.php", 'cic_email_queue' ), 'return cic_mailq_add( $to, $subject, $html, $args );' ) );
$sm3 = fn_body( "$core/expo/survey.php", 'cic_expo_survey_mail' );
check( 'Q5: a survey email the queue refused is null, not "no address"', false !== strpos( $sm3, 'function cic_expo_survey_mail( string $id, array $row, array $expo ): ?bool {' ) && false !== strpos( $sm3, 'return false === cic_email_queue(' ) && false !== strpos( $sm3, '? null : true;' ) );
check( 'Q5: the survey send fails (claims nothing, its rows removed) when an email isn\'t queued', in_order( strpos( $ss5, "\$q = cic_expo_survey_mail( 'expo_survey', \$row, \$claimed );" ), strpos( $ss5, "\$fail = 'an email couldn’t be queued';" ), strpos( $ss5, "if ( '' !== \$fail ) {" ), strpos( $ss5, "return new WP_Error( 'cic_expo_survey_failed', \$fail );" ) ) );
check( 'Q5: the reminder fails (claims nothing) when an email isn\'t queued', in_order( strpos( $sr5, "\$q = cic_expo_survey_mail( 'expo_survey_reminder', \$row, \$x );" ), strpos( $sr5, "return new WP_Error( 'cic_expo_survey_failed', 'a reminder couldn’t be queued' );" ), strrpos( $sr5, "\t\t\treturn [];" ) ) );
check( 'Q5: a Return Invitation the queue refused fails the send', false !== strpos( $rs5, "if ( \$u && false === cic_email_queue( 'expo_return_invite'" ) && in_order( strpos( $rs5, "false === cic_email_queue( 'expo_return_invite'" ), strpos( $rs5, '$fail = ' , strpos( $rs5, "false === cic_email_queue( 'expo_return_invite'" ) ), strpos( $rs5, "\$wpdb->query( 'COMMIT' )" ) ) && false !== strpos( $rs5, "if ( '' === \$fail && \$saved && ! is_wp_error( \$saved ) ) {" ) );
// Final review 7: the public data is read again after a claim's transaction ends, committed or rolled back, in both places that save inside one
$fb7 = "\t\t\t\t}\n\t\t\t\tcic_expo_front_bust(); // the save cleared the cache before it committed: read the Expo again either way\n\t\t\t}";
foreach ( [ 'survey' => $mc5, 'returns' => $rs5 ] as $k7 => $b7 ) check( "P1: the $k7 claim clears the public data in its finally, after the rollback", 1 === substr_count( $b7, 'cic_expo_front_bust();' ) && in_order( strpos( $b7, '} finally {' ), strpos( $b7, "\$wpdb->query( 'ROLLBACK' );" ), strpos( $b7, $fb7 ) ) );
// P8: the Return Invitation list primes its accounts once, looks up with flipped arrays, and lists no one once they were sent
$rl8 = fn_body( "$core/expo/returns.php", 'cic_expo_return_list' );
check( 'P8: the members\' and Expo Attendees\' accounts and meta are cached in one go, before the loops that read them', ( $c8 = strpos( $rl8, 'cache_users( $ids );' ) ) !== false && before( $rl8, 'cic_org_members(', 'cache_users( $ids );' ) && before( $rl8, 'cache_users( $ids );', 'cic_expo_return_member(' ) && before( $rl8, 'cache_users( $ids );', 'get_userdata( $uid )' ) );
check( 'P8: already registered or attending is a key lookup, not a search', false === strpos( $rl8, 'in_array(' ) && false !== strpos( $rl8, 'isset( $here[ $uid ] ) || ( $org && isset( $taken[ $org ] ) )' ) );
check( 'P8: once Return Invitations were sent, the people are not worked out (only the organizations with no members left are shown)', false !== strpos( $rl8, "\$atts  = \$done ? [] :" ) && false !== strpos( $rl8, 'foreach ( $done ? [] : $who as $uid => [ $oid, $att_kind ] ) {' ) );
// P12: a move's and a Program change's emails read their accounts once; Program Pitches are capped and staff's alert is queued
$am12 = fn_body( "$core/expo/notify.php", 'cic_expo_attend_moved_mail' );
check( 'P12: an Expo move caches every Expo Attendee\'s account before building their emails', ( $c12 = strpos( $am12, 'cache_users( $ids );' ) ) !== false && before( $am12, 'cache_users( $ids );', 'foreach ( $ids as $uid ) {' ) );
$ir12 = fn_body( "$core/expo/program.php", 'cic_expo_item_recipients' );
check( 'P12: a Program Item\'s people and choosers are read and cached in one go, before the loops that read their accounts', ( $c12 = strpos( $ir12, 'cache_users( $all );' ) ) !== false && before( $ir12, 'get_col(', 'cache_users( $all );' ) && before( $ir12, 'cache_users( $all );', 'get_userdata(' ) && 2 === substr_count( $ir12, 'get_userdata(' ) );
lift( "$core/expo/pitches.php", 'cic_expo_pitch_room' );
check( 'P12: a person may have at most 5 pitches undecided (submitted or changes asked for) per Expo', cic_expo_pitch_room( [] ) && cic_expo_pitch_room( [ 'submitted', 'changes', 'submitted', 'changes', 'approved', 'declined', 'declined' ] ) && ! cic_expo_pitch_room( [ 'submitted', 'changes', 'submitted', 'changes', 'submitted' ] ) && ! cic_expo_pitch_room( array_fill( 0, 6, 'submitted' ) ) );
$pc12 = fn_body( "$core/expo/pitches.php", 'cic_expo_pitch_create' );
check( 'P12: the cap is asked before an alum is signed up, and again under the lock before the pitch is written', ( $a12 = strpos( $pc12, 'cic_expo_pitch_full( $uid, (int) $expo[\'id\'] )' ) ) !== false && before( $pc12, 'cic_expo_pitch_full( $uid, (int) $expo[\'id\'] )', "cic_expo_attend( (int) \$expo['id'], \$uid, 'signup' )" ) && in_order( strpos( $pc12, 'cic_expo_locked(' ), strrpos( $pc12, 'cic_expo_pitch_full( $uid, (int) $expo[\'id\'] )' ), strpos( $pc12, '$wpdb->insert(' ) ) );
check( 'P12: staff\'s pitch alert goes through the mail queue', false !== strpos( $pa12 = fn_body( "$core/expo/notify.php", 'cic_expo_pitch_alert' ), "cic_email_queue( 'expo_alert_pitch', cic_notify_to( 'expo' ), \$vars );" ) && false === strpos( $pa12, "cic_email( 'expo_alert_pitch'" ) );
// Q24 (Program and Schedule): a failed write is an error, and nothing that follows it (a promotion, an email) runs
$is24 = fn_body( "$core/expo/program.php", 'cic_expo_item_save' );
check( 'Q24: saving a Program Item checks its update before its choices change', ( $u24 = strpos( $is24, "if ( false === \$wpdb->update( \$t['items'], \$row, [ 'id' => \$id ] ) ) {" ) ) !== false && before( $is24, "if ( false === \$wpdb->update( \$t['items'], \$row, [ 'id' => \$id ] ) ) {", "UPDATE {\$t['choices']} SET status = 'chosen'" ) && before( $is24, "if ( false === \$wpdb->update( \$t['items'], \$row, [ 'id' => \$id ] ) ) {", 'cic_expo_promote_locked( $id )' ) );
check( 'Q24: a new title its Schedule Entry couldn\'t take is an error, and places already given out are still emailed', false !== strpos( $is24, "if ( \$entry && \$entry['title'] !== \$row['title'] && false === \$wpdb->update( \$t['entries'], [ 'title' => \$row['title'] ], [ 'id' => \$entry['id'] ] ) ) {" ) && false !== strpos( $is24, "if ( ( \$promoted || \$converted ) && function_exists( 'cic_expo_place_mail' ) ) { // after the lock, even when a later write failed: these places are given" ) && false !== strpos( $is24, '$item = cic_expo_item( $id );' ) );
$ia24 = fn_body( "$core/expo/program.php", 'cic_expo_invite_apply' );
check( 'Q24: an answer to a Panel invitation that couldn\'t be written is an error, before the cache is cleared and staff are alerted', ( $u24 = strpos( $ia24, "if ( false === \$wpdb->update( cic_expo_tables()['people'], \$row, [ 'id' => \$cur['id'] ] ) ) {" ) ) !== false && before( $ia24, "if ( false === \$wpdb->update( cic_expo_tables()['people'], \$row, [ 'id' => \$cur['id'] ] ) ) {", 'cic_expo_front_bust();' ) );
check( 'Q24: saving a Space checks its update', false !== strpos( fn_body( "$core/expo/schedule.php", 'cic_expo_space_save' ), "if ( false === \$wpdb->update( \$t, \$row, [ 'id' => \$id ] ) ) {" ) );
$es24 = fn_body( "$core/expo/schedule.php", 'cic_expo_entry_save' );
check( 'Q24: saving a Schedule Entry checks its update before it promotes anyone', ( $u24 = strpos( $es24, "if ( false === \$wpdb->update( cic_expo_tables()['entries'], \$set, [ 'id' => \$id ] ) ) {" ) ) !== false && before( $es24, "if ( false === \$wpdb->update( cic_expo_tables()['entries'], \$set, [ 'id' => \$id ] ) ) {", 'cic_expo_promote_locked( $row[\'item_id\'] )' ) );
// Group C fixes (Expo): a failed write stops what follows it, and an Expo that's over changes nothing
$ic = fn_body( "$core/expo/program.php", 'cic_expo_item_cancel' );
check( 'Q24: cancelling a Program Item checks its update before its entry and choices are deleted', before( $ic, "if ( false === \$wpdb->update( \$t['items'], \$set, [ 'id' => \$id ] ) ) {", "\$wpdb->delete( \$t['entries'], [ 'item_id' => \$id ] );" ) );
check( 'Q24: cancelling a Program Item that is already cancelled is refused, not "Cancelled"', before( $dic = fn_body( "$core/expo/admin.php", 'cic_expo_do_item_cancel' ), "if ( 'cancelled' === \$it['status'] ) {", 'cic_expo_item_cancel( $item_id );' ) );
check( 'Q24: publishing a Program Item whose Schedule Entry couldn\'t be added is an error', false !== strpos( $is24, "\$put = cic_expo_entry_put(" ) && false !== strpos( $is24, "if ( ! \$put ) {" ) );
check( 'Q24: a Panel reminder that couldn\'t be queued isn\'t counted sent', false !== strpos( fn_body( "$core/expo/program.php", 'cic_expo_invite_send' ), "return (bool) cic_email_queue( 'expo_panel_reminder', \$to, \$vars );" ) );
check( 'an answer to a Panel invitation reads the Panel again under the lock', in_order( strpos( $ia24, 'cic_expo_locked(' ), strpos( $ia24, "if ( 'cancelled' === ( cic_expo_item( \$p['item_id'] )['status'] ?? 'cancelled' ) ) {" ), strpos( $ia24, '$wpdb->update(' ) ) );
check( 'an entry\'s start has its own am or pm when it differs from the end\'s', false !== strpos( $ew = fn_body( "$core/expo/program.php", 'cic_expo_entry_when' ), "wp_date( 'a', (int) \$en['start_ts'], \$tz ) === wp_date( 'a', (int) \$en['end_ts'], \$tz ) ? 'g:i' : 'g:i a'" ) && false !== strpos( $ew, "wp_date( \$half, (int) \$en['start_ts'], \$tz )" ) );
check( 'a Representative\'s link adds its query with add_query_arg', false !== strpos( fn_body( "$core/expo/reps.php", 'cic_expo_rep_link' ), 'add_query_arg(' ) );
check( 'the Expo page found at its usual address must be published', false !== strpos( fn_body( "$core/expo/notify.php", 'cic_expo_page' ), "return \$p instanceof WP_Post && 'publish' === \$p->post_status ? \$p : null;" ) );
$db5 = fn_body( "$core/expo/day.php", 'cic_expo_day_before_send' );
check( 'Q5: the day-before emails are queued inside the claim, and one not queued claims nothing', in_order( strpos( $db5, 'cic_expo_milestone_claim(' ), strpos( $db5, "if ( ! cic_email_queue( 'expo_day_before', \$p['email'], \$vars, \$args ) ) {" ), strpos( $db5, "return new WP_Error( 'cic_expo_day_before_failed'" ), strpos( $db5, "cic_log( 'expo_day_before_failed'" ) ) );
check( 'Q24: a pitch resubmitted or moved checks its update before it is logged or emailed', false !== strpos( fn_body( "$core/expo/pitches.php", 'cic_expo_pitch_update' ), "if ( false === \$wpdb->update( cic_expo_tables()['pitches'], \$set, [ 'id' => \$pid ] ) ) {" ) && false !== strpos( fn_body( "$core/expo/pitches.php", 'cic_expo_pitch_act' ), "if ( false === \$wpdb->update( cic_expo_tables()['pitches'], \$set, [ 'id' => \$pid ] ) ) {" ) );
check( 'Q24: a registration\'s payment checks its update, and staff see why it failed', false !== strpos( fn_body( "$core/expo/registrations.php", 'cic_expo_reg_set_pay' ), "if ( false === \$wpdb->update( cic_expo_tables()['regs'], \$set, [ 'id' => \$rid ] ) ) {" ) && false !== strpos( fn_body( "$core/expo/admin.php", 'cic_expo_do_pay' ), 'return [ false, $set->get_error_message() ];' ) );
check( 'Q24: a waitlist promotion or a choice made a place checks its update before it counts', before( $pl = fn_body( "$core/expo/myexpo.php", 'cic_expo_promote_locked' ), "if ( false === \$wpdb->update( cic_expo_tables()['choices'], [ 'status' => 'place' ], [ 'id' => \$next ] ) ) {", '$out[] = $who;' ) && before( $pc = fn_body( "$core/expo/myexpo.php", 'cic_expo_places_from_choices' ), "if ( false === \$wpdb->update( \$t, [ 'status' => \$status ], [ 'id' => (int) \$r['id'] ] ) ) {", '$out[] = [ $who, $status, (int) $r[\'id\'] ];' ) );
check( 'taking an item off My Expo is refused once the Expo is over or cancelled, under the lock', in_order( strpos( $uc = fn_body( "$core/expo/myexpo.php", 'cic_expo_unchoose' ), 'cic_expo_locked(' ), strpos( $uc, "if ( ! cic_expo_open_for_changes( cic_expo_get( \$item['expo_id'] ) ) ) {" ), strpos( $uc, '$wpdb->delete(' ) ) );
check( 'releasing places at an Expo that is over or cancelled promotes nobody', false !== strpos( $rt = fn_body( "$core/expo/myexpo.php", 'cic_expo_release_try' ), '$open = cic_expo_open_for_changes( cic_expo_get( $expo_id ) );' ) && false !== strpos( $rt, "if ( \$open && 'place' === \$c['status'] ) {" ) );
check( 'Q24: moving the Expo Schedule counts only the entries whose update was written', before( $sf = fn_body( "$core/expo/schedule.php", 'cic_expo_schedule_follow' ), "if ( false === \$wpdb->update( cic_expo_tables()['entries'], \$set, [ 'id' => \$en['id'] ] ) ) {", '++$n;' ) && false !== strpos( $sf, "couldn’t move to the new date: save the details again.' );" ) );
// P1 (places): the public Program counts every capped Workshop's places in one GROUP BY, not a COUNT per Workshop
$pf1 = fn_body( "$core/expo/program.php", 'cic_expo_program_front' );
check( 'P1: the public Program counts Workshop Places in one query, before its loop over items', ( $g1 = strpos( $pf1, "SELECT item_id, COUNT(*) AS n FROM {\$t['choices']} WHERE item_id IN ( \$capped ) AND status = 'place' GROUP BY item_id" ) ) !== false && before( $pf1, "SELECT item_id, COUNT(*) AS n FROM {\$t['choices']} WHERE item_id IN ( \$capped ) AND status = 'place' GROUP BY item_id", 'foreach ( $items as $it ) {' ) && false === strpos( $pf1, 'cic_expo_places_taken(' ) && false !== strpos( $pf1, "max( 0, \$it['capacity'] - ( \$taken[ \$it['id'] ] ?? 0 ) )" ) );
check( 'P7: the survey send reads them once, before its loop over people', ( $c7 = strpos( $ss7 = fn_body( "$core/expo/survey.php", 'cic_expo_survey_send' ), 'cic_expo_survey_chosen( (int) $x[\'id\'] )' ) ) !== false && before( $ss7, 'cic_expo_survey_chosen( (int) $x[\'id\'] )', 'foreach ( cic_expo_people( (int) $x[\'id\'] ) as $p ) {' ) && false === strpos( fn_body( "$core/expo/survey.php", 'cic_expo_survey_items' ), 'cic_expo_my(' ) );

/* Audit 2026-11-22, plugin core (task 7). */
// S23: no checksum, no install; the token never follows a redirect; the download goes only to GitHub's asset hosts
$up7 = (string) file_get_contents( "$core/updater.php" );
$rel7 = substr( $up7, (int) strpos( $up7, 'public static function release(' ), (int) strpos( $up7, 'private static function update_for(' ) - (int) strpos( $up7, 'public static function release(' ) );
check( 'S23: the release check follows no redirect', false !== strpos( $rel7, "'redirection' => 0," ) && false !== strpos( $rel7, "'Authorization'        => 'Bearer '" ) );
check( 'S23: the download host is one of GitHub\'s release asset hosts exactly', false !== strpos( $up7, "const ASSET_HOSTS          = [ 'release-assets.githubusercontent.com', 'objects.githubusercontent.com' ];" ) && false !== strpos( $up7, '! in_array( $host, self::ASSET_HOSTS, true )' ) && false === strpos( $up7, 'githubusercontent\\.com|' ) );
$ver7 = substr( $up7, (int) strpos( $up7, 'private static function verified(' ), (int) strpos( $up7, 'public static function plugin_info(' ) - (int) strpos( $up7, 'private static function verified(' ) );
check( 'S23: with no checksum the zip is deleted and an error returned', ( $e7 = strpos( $ver7, "if ( \$want === '' ) {\n\t\t\t\twp_delete_file( \$file );\n\t\t\t\treturn new WP_Error(" ) ) !== false && before( $ver7, "if ( \$want === '' ) {\n\t\t\t\twp_delete_file( \$file );\n\t\t\t\treturn new WP_Error(", 'hash_equals(' ) );
/* The inquiry confirmation goes to any address the form is given, so it never repeats a typed link or address (the relay confirm_copy is off for). */
lift( "$core/contact.php", 'cic_inquiry_confirm_fill' );
$icf = fn( $first, $name = '', $org = '' ) => cic_inquiry_confirm_fill( "Thanks, {first_name}. From {name} at {organization}, about {topic}.", [ 'first_name' => $first, 'name' => $name, 'organization' => $org, 'topic' => 'Other', 'followup' => 'soon' ] );
check( 'inquiry confirmation: a name is filled in', 'Thanks, Ann. From Ann Lee at Acme Inc., about Other.' === $icf( 'Ann', 'Ann Lee', 'Acme Inc.' ) );
check( 'inquiry confirmation: names with accents, hyphens and apostrophes are names', 'Thanks, Zoë-Ann. From Zoë-Ann O’Neil at J.R. Studio, about Other.' === $icf( 'Zoë-Ann', 'Zoë-Ann O’Neil', 'J.R. Studio' ) );
foreach ( [ 'https://netid-verify.example/login?u=you', 'netid-verify.example', 'www.x', 'me@x.edu', 'a/b', str_repeat( 'a', 41 ) ] as $bad ) {
	check( 'inquiry confirmation: ' . json_encode( substr( $bad, 0, 24 ) ) . ' as a first name is left out, with its comma', 'Thanks. From Ann Lee at Acme, about Other.' === $icf( $bad, 'Ann Lee', 'Acme' ) );
}
check( 'inquiry confirmation: a link as the name or organization is left out too', 'Thanks, Ann. From  at , about Other.' === $icf( 'Ann', 'Ann https://x.example', 'go to x.example/now' ) );
// Q26 (contact.php): a message keeps its backslashes
$ct7 = (string) file_get_contents( "$core/contact.php" );
check( 'Q26: an inquiry is slashed before wp_insert_post(), so its backslashes stay', false !== strpos( $ct7, "wp_insert_post(\n\t\t\t\t\t\twp_slash(\n\t\t\t\t\t\t\t[\n\t\t\t\t\t\t\t\t'post_type'    => 'ci_inquiry'," ) );
// Q1: ci_user is written by the site's forms only; an Administrator's account deletion takes no inquiries or advising requests
$rs7 = (string) file_get_contents( "$core/accounts/rest.php" );
check( 'Q1: no save hook ties an inquiry or advising request to whoever saves it', false === strpos( $rs7, 'save_post_ci_adv_request' ) && false === strpos( $rs7, "'ci_user', get_current_user_id()" ) );
check( 'Q1: the inquiry form and the booking form tie the record to the signed-in account', false !== strpos( $ct7, "'meta_input'   => is_user_logged_in() ? [ 'ci_user' => get_current_user_id() ] : []," ) && false !== strpos( fn_body( "$core/advising.php", 'cic_adv_create_locked' ), "if ( is_user_logged_in() ) {\n\t\t\$meta['user'] = get_current_user_id();" ) );
$pv7 = (string) file_get_contents( "$core/privacy.php" );
check( 'Q1: deleting an Administrator skips the advising and inquiry groups', ( $s7 = strpos( $pv7, "if ( \$admin && in_array( \$id, [ 'cic-advising', 'cic-inquiries' ], true ) ) {" ) ) !== false && false !== strpos( $pv7, "\$admin  = user_can( \$u, 'manage_options' );" ) && before( $pv7, "if ( \$admin && in_array( \$id, [ 'cic-advising', 'cic-inquiries' ], true ) ) {", "\$groups[ \$id ][2]( \$owns ? \$u->user_email : '', \$u, true );" ) );
// Deleting an account that never proved its address: the Expo's erasers match only the address they are given, and the accounts step gives it only when proved
$ep7 = fn_body( "$core/expo/program.php", 'cic_expo_erase_person' );
$ea7 = fn_body( "$core/expo/survey.php", 'cic_expo_erase_after' );
$du7 = fn_body( "$core/accounts/core.php", 'cic_acct_delete_user_data' );
check( 'privacy: the Expo erasers never add the account\'s own address to the one given', '' !== $ep7 && '' !== $ea7 && false === strpos( $ep7, 'user_email' ) && false === strpos( $ea7, 'user_email' ) && false === strpos( $ep7, 'get_userdata(' ) && false === strpos( $ea7, 'get_userdata(' ) );
check( 'privacy: deleting an account passes its address to the Expo erasers only when it proved it owns it', false !== strpos( $du7, "cic_email_verified( \$u ) && ! in_array( (string) get_user_meta( \$u->ID, 'cic_status', true ), [ 'unverified', 'declined' ], true ) ? (string) \$u->user_email : '';" ) && false !== strpos( $du7, 'cic_expo_erase_person( $mail, (int) $uid, true );' ) && false !== strpos( $du7, 'cic_expo_erase_after( $mail, (int) $uid, true );' ) );
// Q13: erasing a person cancels their advising requests still to come (emails and a calendar cancellation) before deleting them
check( 'Q13: an upcoming advising request is cancelled before it is deleted', ( $c13 = strpos( $pv7, "\$res = cic_adv_set_status( \$p->ID, 'cancelled' );" ) ) !== false && before( $pv7, "\$res = cic_adv_set_status( \$p->ID, 'cancelled' );", '$n += wp_delete_post( $p->ID, true ) ? 1 : 0;' ) );
// Q2: a blocked date must be a real date (2026-13-01 matches the pattern, and parsing it throws)
lift( "$core/advising.php", 'cic_adv_date_ok' );
check( 'Q2: real dates pass', cic_adv_date_ok( '2026-11-25' ) && cic_adv_date_ok( '2028-02-29' ) );
check( 'Q2: impossible dates fail', ! cic_adv_date_ok( '2026-13-01' ) && ! cic_adv_date_ok( '2026-02-30' ) && ! cic_adv_date_ok( '2027-02-29' ) && ! cic_adv_date_ok( '0000-01-01' ) && ! cic_adv_date_ok( '2026-1-1' ) );
// Q2: a saved line with an impossible date is skipped, not a fatal error on the booking page and the settings screen
foreach ( [ 'cic_adv_opts', 'cic_adv_tz' ] as $fn ) check( "Q2: $fn is the check's stand-in, not one already loaded", ! function_exists( $fn ) ); // lift() refuses them from here on
if ( ! function_exists( 'cic_adv_opts' ) ) { function cic_adv_opts() { return [ 'blocked' => $GLOBALS['blk7'] ]; } }
if ( ! function_exists( 'cic_adv_tz' ) ) { function cic_adv_tz() { return new DateTimeZone( 'America/Chicago' ); } }
lift( "$core/advising.php", 'cic_adv_blocked_dates' );
$GLOBALS['blk7'] = "2026-13-01\n2026-11-25 to 2026-11-27\n2026-02-30 to 2026-03-02\n2026-12-24";
check( 'Q2: blocked dates skip the impossible lines and keep the rest', array_keys( cic_adv_blocked_dates() ) === [ '2026-11-25', '2026-11-26', '2026-11-27', '2026-12-24' ] );
$adv7 = (string) file_get_contents( "$core/advising.php" );
check( 'Q2: the settings refuse a line with an impossible date', false !== strpos( $adv7, "if ( array_filter( \$m[0], fn( \$x ) => ! cic_adv_date_ok( \$x ) ) ) {" ) );
// Q3: a feed's last good copy is used only for the same address and only while it is young enough
lift( "$core/helpers.php", 'cic_feed_copy' );
$T7 = 1700000000;
$cp7 = [ 'key' => 'k1', 'time' => $T7 - 3600, 'data' => [ [ 1, 2, 'BUSY' ] ] ];
check( 'Q3: a copy for this address within its age is used', cic_feed_copy( $cp7, 'k1', 6 * 3600, $T7 ) === [ [ 1, 2, 'BUSY' ] ] );
check( 'Q3: a copy of another address is not used', null === cic_feed_copy( $cp7, 'k2', 6 * 3600, $T7 ) );
check( 'Q3: a copy older than its limit is not used', null === cic_feed_copy( $cp7, 'k1', 3599, $T7 ) );
check( 'Q3: a copy exactly at its limit is still used', [ [ 1, 2, 'BUSY' ] ] === cic_feed_copy( $cp7, 'k1', 3600, $T7 ) );
check( 'Q3: a copy saved before 1.x (a bare list, no address or time) is not used', null === cic_feed_copy( [ [ 1, 2, 'BUSY' ] ], 'k1', 6 * 3600, $T7 ) && null === cic_feed_copy( false, 'k1', 6 * 3600, $T7 ) );
check( 'Q3: an empty calendar is a good copy too', [] === cic_feed_copy( [ 'key' => 'k1', 'time' => $T7, 'data' => [] ], 'k1', 60, $T7 ) );
// Q26: the time zone named in an appointment's time is the advising setting's
lift( "$core/advising.php", 'cic_adv_tz_label' );
check( 'Q26: Chicago is Central, New York Eastern, Los Angeles Pacific', 'Central' === cic_adv_tz_label( 'America/Chicago' ) && 'Eastern' === cic_adv_tz_label( 'America/New_York' ) && 'Pacific' === cic_adv_tz_label( 'America/Los_Angeles' ) );
check( 'Q26: another zone is named by its city', 'Kuala Lumpur time' === cic_adv_tz_label( 'Asia/Kuala_Lumpur' ) && 'UTC' === cic_adv_tz_label( 'UTC' ) );
// P6: a pending request past its release time no longer holds its slot, before cron marks it expired
lift( "$core/advising.php", 'cic_adv_past_release' );
$ro7 = [ 'expiry' => 48, 'release' => 2 ];
check( 'P6: a fresh request far from its slot is held', ! cic_adv_past_release( $T7 - 3600, $T7 + 5 * 86400, $ro7, $T7 ) );
check( 'P6: unanswered for longer than the expiry, it is released', cic_adv_past_release( $T7 - 49 * 3600, $T7 + 5 * 86400, $ro7, $T7 ) );
check( 'P6: within the release hours before its slot, it is released', cic_adv_past_release( $T7 - 3600, $T7 + 3600, $ro7, $T7 ) );
// Q26 (ics): a repeating event with a rule part the reader doesn't handle is reported, not placed on the wrong days
foreach ( [ 'cic_ics_rrule_unsupported', 'cic_ics_unsupported' ] as $fn ) lift( "$core/ics.php", $fn );
$ics7 = fn( $rule, $busy = 'BUSY', $dt = '20261103T100000' ) => "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:u\r\nSUMMARY:Staff meeting\r\nDTSTART;TZID=Central Standard Time:$dt\r\nDTEND;TZID=Central Standard Time:$dt\r\nRRULE:$rule\r\nX-MICROSOFT-CDO-BUSYSTATUS:$busy\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
$un7 = fn( $rule, $busy = 'BUSY', $dt = '20261103T100000' ) => cic_ics_unsupported( cic_ics_parse( $ics7( $rule, $busy, $dt ) ), $T7 );
foreach ( [ 'FREQ=WEEKLY;COUNT=4;BYDAY=TU', 'FREQ=WEEKLY;INTERVAL=2;BYDAY=TU;WKST=SU', 'FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,TU;WKST=MO', 'FREQ=DAILY;INTERVAL=2', 'FREQ=MONTHLY;BYDAY=2TU', 'FREQ=MONTHLY;BYMONTHDAY=3', 'FREQ=YEARLY', 'FREQ=YEARLY;BYMONTH=11;BYMONTHDAY=3' ] as $r ) check( "Q26 ics: $r is read", [] === $un7( $r ) );
foreach ( [ 'FREQ=YEARLY;BYDAY=1TU;BYMONTH=11', 'FREQ=YEARLY;BYMONTH=12', 'FREQ=MONTHLY;BYSETPOS=-1;BYDAY=MO,TU,WE,TH,FR', 'FREQ=DAILY;BYDAY=MO,TU', 'FREQ=WEEKLY;INTERVAL=2;BYDAY=SU,TU;WKST=SU', 'FREQ=HOURLY', 'FREQ=WEEKLY;BYHOUR=9' ] as $r ) check( "Q26 ics: $r is reported", 1 === count( $un7( $r ) ) && false !== strpos( $un7( $r )[0], 'Staff meeting' ) );
check( 'Q26 ics: a Free repeating event is never reported (it blocks nothing)', [] === $un7( 'FREQ=YEARLY;BYMONTH=12', 'FREE' ) );
check( 'Q26 ics: a series that ended before the window is not reported', [] === $un7( 'FREQ=YEARLY;BYMONTH=12;UNTIL=20200101T000000Z', 'BUSY', '20101103T100000' ) );
// Q26 ics (fix round 1): a week start other than Monday matters only when the days (and DTSTART's) fall on both sides of it
foreach ( [ 'FREQ=WEEKLY;INTERVAL=2;BYDAY=TU,TH;WKST=SU', 'FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,TU,WE,TH,FR;WKST=SU', 'FREQ=WEEKLY;INTERVAL=3;BYDAY=TU,FR;WKST=TU' ] as $r ) check( "Q26 ics: $r is read", [] === $un7( $r ) );
foreach ( [ [ 'FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,TH;WKST=WE', '20261103T100000' ], [ 'FREQ=WEEKLY;INTERVAL=2;BYDAY=TU,TH;WKST=SU', '20261101T100000' ] ] as [ $r, $dt ] ) check( "Q26 ics: $r from $dt is reported", 1 === count( $un7( $r, 'BUSY', $dt ) ) );
$w7 = cic_ics_rrule_starts( cic_ics_parse( $ics7( 'FREQ=WEEKLY;INTERVAL=2;BYDAY=TU,TH;WKST=SU' ) )[0], ( new DateTime( '2026-11-01', new DateTimeZone( 'America/Chicago' ) ) )->getTimestamp(), ( new DateTime( '2026-11-30', new DateTimeZone( 'America/Chicago' ) ) )->getTimestamp() );
check( 'Q26 ics: every 2 weeks on Tue and Thu (WKST=SU) falls on Nov 3, 5, 17 and 19', array_map( fn( $t ) => wp_date( 'Y-m-d H:i', $t, new DateTimeZone( 'America/Chicago' ) ), $w7 ) === [ '2026-11-03 10:00', '2026-11-05 10:00', '2026-11-17 10:00', '2026-11-19 10:00' ] );
$d7 = cic_ics_rrule_starts( cic_ics_parse( $ics7( 'FREQ=DAILY', 'BUSY', '20101103T100000' ) )[0], ( new DateTime( '2026-11-01', new DateTimeZone( 'America/Chicago' ) ) )->getTimestamp(), ( new DateTime( '2026-11-08', new DateTimeZone( 'America/Chicago' ) ) )->getTimestamp() );
check( 'Q26 ics: a daily event that began 16 years ago still has this week\'s occurrences', 7 === count( $d7 ) );
// ics (group B fixes): a yearly list is reported; a leap-day yearly entry stays on 29 February; a quoted colon in a parameter
foreach ( [ 'FREQ=YEARLY;BYMONTH=11,12', 'FREQ=YEARLY;BYMONTHDAY=3,10', 'FREQ=YEARLY;BYMONTH=11;BYMONTHDAY=3,4' ] as $r ) check( "ics: $r is reported (a list the reader would place only on the start's date)", 1 === count( $un7( $r ) ) );
$lp7 = cic_ics_rrule_starts( cic_ics_parse( "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:l\r\nSUMMARY:Leap\r\nDTSTART;VALUE=DATE:20240229\r\nDTEND;VALUE=DATE:20240301\r\nRRULE:FREQ=YEARLY\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n" )[0], ( new DateTime( '2024-01-01', new DateTimeZone( 'America/Chicago' ) ) )->getTimestamp(), ( new DateTime( '2029-01-01', new DateTimeZone( 'America/Chicago' ) ) )->getTimestamp() );
check( 'ics: a yearly entry from 29 February falls on 29 February in leap years only, never on 1 March', array_map( fn( $t ) => wp_date( 'Y-m-d', $t, new DateTimeZone( 'America/Chicago' ) ), $lp7 ) === [ '2024-02-29', '2028-02-29' ] );
$qc7 = cic_ics_parse( "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:q\r\nSUMMARY:Quoted\r\nDTSTART;TZID=\"(UTC-06:00) Central Time (US & Canada)\":20261103T100000\r\nDTEND;TZID=\"(UTC-06:00) Central Time (US & Canada)\":20261103T110000\r\nEND:VEVENT\r\nBEGIN:VEVENT\r\nUID:p\r\nSUMMARY:Plain\r\nDTSTART;TZID=Central Standard Time:20261104T100000\r\nDTEND;TZID=Central Standard Time:20261104T110000\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n" );
check( 'ics: a quoted parameter holding a colon is read, and its zone named', 2 === count( $qc7 ) && '2026-11-03 10:00 America/Chicago' === $qc7[0]['start']->format( 'Y-m-d H:i e' ) );
// P6: the booking lock holds no email, no feed fetch and no expiry pass; one open request per email is checked under it
$cr7 = fn_body( "$core/advising.php", 'cic_adv_create' );
check( 'P6: a booking\'s emails go after the lock is released', ( $u7 = strpos( $cr7, "cic_unlock( 'adv_book' );" ) ) !== false && ( $m7 = strpos( $cr7, 'cic_adv_mail_new( $id );' ) ) !== false && before( $cr7, "cic_unlock( 'adv_book' );", 'cic_adv_mail_new( $id );' ) );
$cl7 = fn_body( "$core/advising.php", 'cic_adv_create_locked' );
check( 'P6: nothing is emailed under the lock', '' !== $cl7 && false === strpos( $cl7, 'cic_adv_mail_' ) );
check( 'P6: one open request per email is checked under the lock, before the request is written', ( $d7 = strpos( $cl7, "! empty( \$in['one_open'] ) && cic_adv_open_for( \$in['email'] )" ) ) !== false && ( $w7 = strpos( $cl7, 'wp_insert_post(' ) ) !== false && before( $cl7, "! empty( \$in['one_open'] ) && cic_adv_open_for( \$in['email'] )", 'wp_insert_post(' ) && 1 === substr_count( $adv7, "'cic_dupe'" ) && false !== strpos( $adv7, "'one_open' => true," ) );
check( 'Q3: a booking is refused while the calendar counts as failed (busy times are unknown)', ( $f7 = strpos( $cl7, "if ( ! \$sl['feed_ok'] ) {" ) ) !== false && before( $cl7, "if ( ! \$sl['feed_ok'] ) {", "foreach ( \$sl['days'] as \$d ) {" ) );
check( 'P6: working out the slots releases nothing (and so sends no expiry email)', '' !== ( $sl7 = fn_body( "$core/advising.php", 'cic_adv_slots' ) ) && false === strpos( $sl7, 'cic_adv_expire_pending' ) );
check( 'P6: a pending request past its release holds no slot', false !== strpos( fn_body( "$core/advising.php", 'cic_adv_holds' ), "'pending' === \$status && cic_adv_past_release(" ) );
// P6 (group B fixes): a pending request past its release is not confirmed (its time may be someone else's): it expires
$sl6b = fn_body( "$core/advising.php", 'cic_adv_set_status_locked' );
check( 'P6: confirming a request past its release expires it and refuses, before anything is written', false !== strpos( $sl6b, "if ( 'confirmed' === \$status && cic_adv_past_release( \$r['created'], \$r['start'], cic_adv_opts(), time() ) ) {" ) && before( $sl6b, "cic_adv_past_release(", "update_post_meta( \$id, 'ci_status', \$status );" ) && before( $sl6b, "cic_adv_set_status_locked( \$id, 'expired' );", "'This request is already expired.'" ) );
check( 'advising: the email-link pages are never stored (cic_no_store, not only nocache_headers)', false !== strpos( fn_body( "$core/advising.php", 'cic_adv_page' ), 'cic_no_store();' ) && false === strpos( fn_body( "$core/advising.php", 'cic_adv_page' ), 'nocache_headers()' ) );
check( 'advising: the note given when confirming is sent in the confirmed email ({reply})', false !== strpos( fn_body( "$core/advising.php", 'cic_adv_mail_confirmed' ), "'reply'      => cic_email_note( \$r['reply'], true )," ) && 2 === substr_count( $adv7, "Accept the attached invite to add it to your calendar.\\n\\n{reply}\\n\\n{details}" ) );
check( 'advising: the email previews\' sample time is 9 am in the advising zone, not UTC', false !== strpos( fn_body( "$core/advising.php", 'cic_adv_sample_details' ), "new DateTime( 'next tuesday 9:00', cic_adv_tz() )" ) && false !== strpos( fn_body( "$core/advising.php", 'cic_mtg_sample_details' ), "new DateTime( 'next tuesday 9:00', cic_adv_tz() )" ) );
$fe7 = fn_body( "$core/advising.php", 'cic_adv_fetch' );
check( 'P6: outside wp-admin the calendar is never fetched while a visitor waits: the background task reads it', ( $a7 = strpos( $fe7, 'if ( null !== $stale || ! is_admin() ) {' ) ) !== false && ( $h7 = strpos( $fe7, 'cic_http_get(' ) ) !== false && before( $fe7, 'if ( null !== $stale || ! is_admin() ) {', 'cic_http_get(' ) && false !== strpos( $fe7, "return \$stale ?? new WP_Error( 'cic_adv_feed'" ) );
// Q3: both feeds keep their last good copy with its address and time, and use it only within the limit
check( 'Q3: the calendar\'s copy is saved with its address and time, and read through cic_feed_copy()', 2 === substr_count( $fe7, "cic_feed_copy( get_option( 'cic_adv_stale' ), \$key, CIC_ADV_STALE_MAX, time() )" ) && false !== strpos( $fe7, "'key'  => \$key," ) && false !== strpos( $adv7, 'const CIC_ADV_STALE_MAX = 6 * HOUR_IN_SECONDS;' ) );
$jf7 = fn_body( "$core/jobs.php", 'cic_jobs_fetch' );
check( 'Q3: the job feed\'s copy is saved with its address and time, and read through cic_feed_copy()', 2 === substr_count( $jf7, "cic_feed_copy( get_option( 'cic_jobs_stale' ), \$key, CIC_JOBS_STALE_MAX, time() )" ) && false !== strpos( $jf7, "'key'  => \$key," ) && false !== strpos( (string) file_get_contents( "$core/jobs.php" ), 'const CIC_JOBS_STALE_MAX = DAY_IN_SECONDS;' ) );
check( 'Q3: the health row says when a feed is served from its last good copy', false !== strpos( $hl7 = fn_body( "$core/admin-menu.php", 'cic_dashboard_health' ), "count( \$jobs ) . ' postings' . \$jnow" ) && false !== strpos( $hl7, "'Busy times are being read' . \$anow" ) );
// Q26 (ics, advising): an unreadable repeating event fails the feed; the time zone name is the setting's
check( 'Q26 ics: the calendar fetch counts a repeating event it can\'t read as a failed read', false !== strpos( $fe7, '} elseif ( $unread = cic_ics_unsupported( $events = cic_ics_parse( $body, $o[\'tz\'] ), time() - DAY_IN_SECONDS ) ) {' ) );
check( 'Q26: an appointment\'s time names the advising time zone, not always Central', false === strpos( fn_body( "$core/advising.php", 'cic_adv_when' ), '(Central)' ) && false !== strpos( fn_body( "$core/advising.php", 'cic_adv_when' ), 'cic_adv_tz_label( $tz->getName() )' ) );
check( 'Q26: a request\'s name, major and year are capped', false !== strpos( $cl7, "\$name = mb_substr( sanitize_text_field( (string) \$in['name'] ), 0, 120 );" ) && false !== strpos( $cl7, "'major'   => mb_substr(" ) && false !== strpos( $cl7, "'year'    => mb_substr(" ) );

/* Audit 2026-11-22, theme PHP (task 8). */
// P2: a page's CI.site holds only the site data its section files read (CI_SECTION_SITE, next to CI_SECTION_FILES)
$sec8 = (string) file_get_contents( "$theme/sections.php" );
preg_match( '/const CI_SECTION_SITE = (\[.*?\n\]);/s', $sec8, $cs8 );
if ( ! defined( 'CI_SECTION_SITE' ) && isset( $cs8[1] ) ) {
	eval( 'const CI_SECTION_SITE = ' . $cs8[1] . ';' );
}
lift( "$theme/sections.php", 'ci_site_keys' );
check( 'P2: no section file, no site data', [] === ci_site_keys( [] ) && [] === ci_site_keys( [ 'jobs', 'credit', 'events' ] ) );
check( 'P2: the home page gets the strip only', [ 'strip' ] === ci_site_keys( [ 'home' ] ) );
check( 'P2: keys from several files, once each', [ 'strip', 'pathways', 'pathwayPick', 'employers' ] === ci_site_keys( [ 'home', 'pathways', 'employers' ] ) );
// every read of the site data in the scripts is covered: a section file's reads by its own entry, site.js's and the guides' by the files that use them
$alias8 = [ 'OUTCOMES' => 'pathways', 'PARTNERS' => 'strip', 'marquee' => 'strip', 'EMPLOYERS' => 'employers', 'COMMUNITY' => 'community', 'ALUMNI' => 'alumni', 'INTERESTS' => 'interests', 'HINTS' => 'hints', 'FOLLOWUP' => 'followup' ];
$cov8   = true;
$miss8  = [];
foreach ( glob( "$ROOT/careers-industry/assets/js/sections/*.js" ) as $f8 ) {
	if ( substr( $f8, -7 ) === '.min.js' ) {
		continue;
	}
	$js8  = (string) file_get_contents( $f8 );
	$file = basename( $f8, '.js' );
	$need = [];
	preg_match_all( '/\bA\.(' . implode( '|', array_keys( $alias8 ) ) . ')\b/', $js8, $am8 );
	foreach ( $am8[1] as $a8 ) {
		$need[] = $alias8[ $a8 ];
	}
	preg_match_all( '/\b(?:A\.SITE|CI\.site)\.([a-zA-Z]+)/', $js8, $sm8 );
	$need = array_merge( $need, $sm8[1] );
	if ( false !== strpos( $js8, 'sp-grid' ) ) {
		$need[] = 'portfolios'; // the student portfolio grid (renderSP() in site.js)
	}
	foreach ( array_diff( array_unique( $need ), ci_site_keys( [ $file ] ) ) as $k8 ) {
		$miss8[] = "$file: $k8";
	}
}
preg_match_all( '/\bCI\.site\.([a-z]+)/', $guides_js, $gm8 );
foreach ( array_unique( $gm8[1] ) as $k8 ) {
	foreach ( [ 'resume', 'portfolio' ] as $file ) {
		if ( ! in_array( $k8, ci_site_keys( [ $file ] ), true ) ) {
			$miss8[] = "guides.js ($file): $k8";
		}
	}
}
preg_match_all( '/\bSITE\.([a-z]+)/', $site_js, $ss8 );
$known8 = array_merge( array_values( $alias8 ), [ 'portfolios' ] );
foreach ( array_diff( array_unique( $ss8[1] ), $known8 ) as $k8 ) {
	$miss8[] = "site.js reads SITE.$k8 itself";
}
check( 'P2: every site data read in the scripts is in CI_SECTION_SITE (' . implode( ', ', $miss8 ) . ')', ! $miss8 && count( $ss8[1] ) >= 9 );
check( 'P2: window.CI carries only the site data of the page\'s section files', false !== strpos( fn_body( "$theme/setup.php", 'ci_front_data' ), "array_intersect_key( cic_site_data(), array_flip( ci_site_keys( ci_section_files() ) ) )" ) && false === strpos( fn_body( "$theme/setup.php", 'ci_front_data' ), "\$data['site']    = cic_site_data();" ) );
// Q9: the REST nonce is printed only for someone signed in, and no script sends X-WP-Nonce without one
$fd8 = fn_body( "$theme/setup.php", 'ci_front_data' );
check( 'Q9: window.CI\'s nonce only when signed in', 1 === substr_count( $fd8, "wp_create_nonce( 'wp_rest' )" ) && (bool) preg_match( "/if \( is_user_logged_in\(\) \) \{\s*\\\$data\['nonce'\] = wp_create_nonce\( 'wp_rest' \);\s*\}/", $fd8 ) );
$nh8 = true;
foreach ( array_merge( glob( "$ROOT/careers-industry/assets/js/*.js" ), glob( "$ROOT/careers-industry/assets/js/sections/*.js" ) ) as $f8 ) {
	if ( substr( $f8, -7 ) === '.min.js' ) {
		continue;
	}
	foreach ( file( $f8 ) as $l8 ) {
		if ( false !== strpos( $l8, "'X-WP-Nonce'" ) && ! preg_match( "/if \((A\.)?CI\.nonce\) h\['X-WP-Nonce'\] = (A\.)?CI\.nonce;/", $l8 ) ) {
			$nh8 = false;
		}
	}
}
check( 'Q9: every X-WP-Nonce header is sent only when there is a nonce', $nh8 );
// P18: the section patterns are registered only for people who can edit
$sp8  = (string) file_get_contents( "$theme/section-patterns.php" );
$sp8i = (string) substr( $sp8, (int) strpos( $sp8, "add_action(\n\t'init'," ) );
$sp8c = strpos( $sp8i, "if ( ! current_user_can( 'edit_posts' ) ) {\n\t\t\treturn;" );
$sp8p = strpos( $sp8i, 'foreach ( ci_section_patterns() as' );
check( 'P18: patterns are built and registered only for someone who can edit', false !== strpos( $sp8, "add_action(\n\t'init'," ) && false !== $sp8c && false !== $sp8p && before( $sp8i, "if ( ! current_user_can( 'edit_posts' ) ) {\n\t\t\treturn;", 'foreach ( ci_section_patterns() as' ) );
// P19: a page view reads the section keys from their own cache, not the whole site-text.json, and parses the page's blocks once
$sk8  = fn_body( "$theme/sections.php", 'ci_section_keys' );
$sk8t = strpos( $sk8, "\$c   = get_transient( 'ci_section_keys' );" );
$sk8j = strpos( $sk8, "ci_sections_json()['sectionKeys']" );
check( 'P19: the section keys come from their cache, site-text.json only when it changed', false !== $sk8t && false !== $sk8j && before( $sk8, "\$c   = get_transient( 'ci_section_keys' );", "ci_sections_json()['sectionKeys']" ) && false !== strpos( $sk8, "( \$c['sig'] ?? '' ) === \$sig" ) && false !== strpos( $sk8, "filemtime( CI_THEME_DIR . 'inc/site-text.json' )" ) );
check( 'P19: the page view\'s block checks share one parse', false !== strpos( fn_body( "$theme/sections.php", 'ci_is_section_page_check' ), 'ci_parsed_blocks( $post )' ) && false !== strpos( fn_body( "$theme/shared-text.php", 'ci_shared_borrowed_check' ), 'ci_parsed_blocks( $post )' ) && false !== strpos( fn_body( "$theme/sections.php", 'ci_parsed_blocks' ), 'static $memo' ) );
// P20: the "done once" flags are autoloaded (ci_flag() switches one saved before), so checking them costs no query
$fl8 = fn_body( "$theme/setup.php", 'ci_flag' );
check( 'P20: ci_flag reads the autoloaded options, and switches an old flag to autoload', false !== strpos( $fl8, '$all = wp_load_alloptions();' ) && false !== strpos( $fl8, 'wp_set_option_autoload( $name, true );' ) );
$fl8ok = true;
foreach ( [ 'menus.php' => [ 'ci_menus_seeded', 'ci_expo_menu_seeded', 'ci_expo_menu_v2' ], 'expo-pages.php' => [ 'ci_expo_my_v2' ], 'snippet.php' => [ 'ci_snippet_v1' ] ] as $f8 => $names ) {
	$src8 = (string) file_get_contents( "$theme/$f8" );
	foreach ( $names as $o8 ) {
		$fl8ok = $fl8ok && false !== strpos( $src8, "ci_flag( '$o8' )" ) && false === strpos( $src8, "get_option( '$o8' )" ) && (bool) preg_match( "/update_option\( '$o8', [^;]*, true \);/", $src8 ) && ! preg_match( "/update_option\( '$o8', [^;]*, false \);/", $src8 );
	}
}
check( 'P20: each done flag is read with ci_flag() and saved autoloaded', $fl8ok );
// Q7: the Portfolio guide's history builds each revision's blocks from its own content (ci_page_blocks() answers [] for a revision)
$gh8 = fn_body( "$theme/guide-layout.php", 'ci_gl_history' );
check( 'Q7: guide history reads wording and steps from the revision\'s content', false !== strpos( $gh8, 'foreach ( ci_page_blocks_build( $rv ) as $b ) {' ) && false === strpos( $gh8, 'ci_page_blocks( $rv )' ) );
// P3: a snapshot's HTML lives in its own post (type ci_snap, a child of the page), not in post meta; one stored in meta moves the first time it's read
$sn8 = (string) file_get_contents( "$theme/snapshot.php" );
$cv8 = (string) file_get_contents( "$theme/convert-admin.php" );
foreach ( [ 'CI_SNAP_META' => $sn8, 'CI_SNAP_TYPE' => $sn8, 'CI_CONV_BEFORE' => $cv8, 'CI_CONV_TYPE' => $cv8 ] as $c8 => $src8 ) {
	if ( ! defined( $c8 ) && preg_match( '/^const ' . $c8 . '\s+= (\'[a-z_]+\');/m', $src8, $cm8 ) ) {
		eval( "const $c8 = {$cm8[1]};" );
	}
}
if ( preg_match( '/^function &ci_snapshot_memo\(\) \{.*?^}/ms', $sn8, $mm8 ) && ! function_exists( 'ci_snapshot_memo' ) ) {
	eval( $mm8[0] );
}
foreach ( [ 'ci_snapshot_get', 'ci_snapshot_posts', 'ci_snapshot_read_post', 'ci_snapshot_load', 'ci_snapshot_put', 'ci_snapshot_delete' ] as $fn8 ) {
	lift( "$theme/snapshot.php", $fn8 );
}
foreach ( [ 'ci_conv_before_posts', 'ci_conv_before_get', 'ci_conv_before_put', 'ci_conv_before_delete' ] as $fn8 ) {
	lift( "$theme/convert-admin.php", $fn8 );
}
if ( ! function_exists( 'delete_post_meta' ) ) {
	function delete_post_meta( $id, $k ) { unset( $GLOBALS['__meta'][ (int) $id ][ $k ] ); return true; }
}
if ( ! function_exists( 'clean_post_cache' ) ) {
	function clean_post_cache( $id ) {}
}
if ( ! function_exists( 'wp_insert_post' ) ) {
	function wp_insert_post( $a, $err = false ) { $id = ++$GLOBALS['wpdb']->next; $GLOBALS['wpdb']->rows[ $id ] = [ 'type' => $a['post_type'], 'parent' => (int) $a['post_parent'], 'content' => '', 'status' => $a['post_status'] ]; return $id; }
}
if ( ! function_exists( 'wp_delete_post' ) ) {
	function wp_delete_post( $id, $force = false ) { unset( $GLOBALS['wpdb']->rows[ (int) $id ] ); return true; }
}
$wpdb_before8    = $GLOBALS['wpdb'];
$GLOBALS['wpdb'] = new class {
	public $posts = 'wp_posts'; public $rows = []; public $next = 100; public $onget = null; public $gets = 0;
	function prepare( $q, ...$a ) { return [ $q, $a ]; }
	private function match( $q ) { $out = []; foreach ( $this->rows as $id => $r ) { if ( $r['type'] === $q[1][0] && $r['parent'] === $q[1][1] ) $out[ $id ] = $r; } krsort( $out ); return $out; }
	function get_var( $q ) { ++$this->gets; if ( $this->onget ) ( $this->onget )( $this->gets ); $m = $this->match( $q ); return $m && false !== strpos( $q[0], 'SELECT post_content' ) ? reset( $m )['content'] : null; }
	function get_col( $q ) { return array_keys( $this->match( $q ) ); }
	function update( $t, $d, $w ) { if ( ! isset( $this->rows[ $w['ID'] ] ) ) return false; $this->rows[ $w['ID'] ]['content'] = $d['post_content']; return 1; }
};
$old8                         = [ 'html' => '<p>a\\b “c”</p>', 'mounts' => [ 2 => '<i>x</i>' ], 'sig' => 'S', 'v' => '1.0', 'at' => 5 ];
$GLOBALS['__meta'][7]['_ci_snapshot'] = $old8;
$g8  = ci_snapshot_get( 7 );
$ps8 = array_values( $GLOBALS['wpdb']->rows );
check( 'P3: a snapshot in post meta is read, moved to its own private post under the page, and the meta deleted', $g8 === $old8 && 1 === count( $ps8 ) && 'ci_snap' === $ps8[0]['type'] && 7 === $ps8[0]['parent'] && 'private' === $ps8[0]['status'] && ! isset( $GLOBALS['__meta'][7]['_ci_snapshot'] ) );
$mem8 = &ci_snapshot_memo();
$mem8 = [];
$g8b  = ci_snapshot_get( 7 );
check( 'P3: read back from its post as it was stored (backslashes, quotes, numbered mounts)', $g8b == $old8 && '<p>a\\b “c”</p>' === $g8b['html'] && '<i>x</i>' === ( $g8b['mounts'][2] ?? null ) );
$new8 = [ 'sig' => 'stale' ] + $old8;
check( 'P3: storing again updates the same post', ci_snapshot_put( 7, $new8 ) && 1 === count( $GLOBALS['wpdb']->rows ) && 'stale' === ci_snapshot_get( 7 )['sig'] );
$mem8 = [];
check( 'P3: a page with no snapshot has none, and nothing is made for it', null === ci_snapshot_get( 8 ) && 1 === count( $GLOBALS['wpdb']->rows ) );
ci_snapshot_delete( 7 );
$mem8 = [];
check( 'P3: deleting the snapshot removes its post', [] === $GLOBALS['wpdb']->rows && null === ci_snapshot_get( 7 ) );
// two first stores at once made two posts: the next store keeps the newest and deletes the older one
$GLOBALS['wpdb']->rows = [ 201 => [ 'type' => 'ci_snap', 'parent' => 9, 'content' => '', 'status' => 'private' ], 202 => [ 'type' => 'ci_snap', 'parent' => 9, 'content' => '', 'status' => 'private' ], 203 => [ 'type' => 'ci_snap', 'parent' => 10, 'content' => '', 'status' => 'private' ] ];
check( 'P3 (fix 1): a duplicate snapshot post is deleted once a store succeeds, and only that page\'s', ci_snapshot_put( 9, $old8 ) && [ 202, 203 ] === array_keys( $GLOBALS['wpdb']->rows ) && '' !== $GLOBALS['wpdb']->rows[202]['content'] );
// a signed-out view read the old meta while a capture stored a new snapshot: the new one is kept, not overwritten
$GLOBALS['wpdb']->rows = [];
$mem8                  = [];
$GLOBALS['__meta'][11]['_ci_snapshot'] = $old8;
$cap8                  = [ 'sig' => 'NEW' ] + $old8;
$GLOBALS['wpdb']->gets  = 0;
$GLOBALS['wpdb']->onget = function ( $n ) use ( $cap8 ) {
	if ( 2 === $n ) { // after the first read found no post, before the move is written
		$GLOBALS['wpdb']->rows[300] = [ 'type' => 'ci_snap', 'parent' => 11, 'content' => json_encode( $cap8 ), 'status' => 'private' ];
	}
};
$g8c                    = ci_snapshot_get( 11 );
$GLOBALS['wpdb']->onget = null;
check( 'P3 (fix 1): moving an old snapshot never overwrites one a capture stored meanwhile', 'NEW' === ( $g8c['sig'] ?? '' ) && 1 === count( $GLOBALS['wpdb']->rows ) && 'NEW' === json_decode( $GLOBALS['wpdb']->rows[300]['content'], true )['sig'] );
// Q32: a converted page's content from before is kept in a private post of its own (ci_conv_before), never in meta a menu loads
$GLOBALS['wpdb']->rows = [];
$GLOBALS['__meta']     = [];
$pc8                   = "<!-- wp:ci/section {\"s\":\"home.hero\",\"t\":{\"x\":\"a\\\\u003cb\"}} /-->";
check( 'Q32: the content from before is kept as is in a ci_conv_before post under the page, and read back', ci_conv_before_put( 5, $pc8 ) && 1 === count( $GLOBALS['wpdb']->rows ) && 'ci_conv_before' === reset( $GLOBALS['wpdb']->rows )['type'] && 5 === reset( $GLOBALS['wpdb']->rows )['parent'] && $pc8 === ci_conv_before_get( 5 ) && [] === ( $GLOBALS['__meta'][5] ?? [] ) );
check( 'Q32: it is never taken for a snapshot, nor a snapshot for it', null === ci_snapshot_get( 5 ) && 1 === count( $GLOBALS['wpdb']->rows ) && ci_snapshot_put( 5, $old8 ) && $pc8 === ci_conv_before_get( 5 ) );
ci_conv_before_delete( 5 );
check( 'Q32: deleting it leaves the snapshot', '' === ci_conv_before_get( 5 ) && 1 === count( $GLOBALS['wpdb']->rows ) && 'ci_snap' === reset( $GLOBALS['wpdb']->rows )['type'] );
$GLOBALS['wpdb']->rows = [];
$GLOBALS['__meta'][6]['_ci_conv_before'] = $pc8;
check( 'Q32: content kept in _ci_conv_before meta at first is read and moved to its post', $pc8 === ci_conv_before_get( 6 ) && ! isset( $GLOBALS['__meta'][6]['_ci_conv_before'] ) && 1 === count( $GLOBALS['wpdb']->rows ) && $pc8 === ci_conv_before_get( 6 ) );
unset( $mem8 );
$GLOBALS['wpdb']   = $wpdb_before8;
$GLOBALS['__meta'] = [];
$ca8  = fn_body( "$theme/convert-admin.php", 'ci_conv_apply' );
$cr8  = fn_body( "$theme/convert-admin.php", 'ci_conv_restore' );
$cr8m = strpos( $cr8, '$before = ci_conv_before_get( $post_id );' );
$cr8r = strpos( $cr8, 'wp_restore_post_revision( $rev )' );
check( 'Q32: converting keeps the content from before in its post, not in post meta', false !== strpos( $ca8, 'ci_conv_before_put( $post_id, $post->post_content );' ) && false === strpos( $cv8, 'update_post_meta( $post_id, CI_CONV_BEFORE' ) );
check( 'Q32: Restore reads the kept content first, then the revision, and removes it after', false !== $cr8m && false !== $cr8r && before( $cr8, '$before = ci_conv_before_get( $post_id );', 'wp_restore_post_revision( $rev )' ) && false !== strpos( $cr8, "'post_content' => wp_slash( \$before )," ) && false !== strpos( $cr8, 'ci_conv_before_delete( $post_id );' ) );
check( 'Q32 (final review 4): Restore checks the page may be edited before reading the kept content, which can move it', before( $cr8, "if ( ! current_user_can( 'edit_page', \$post_id ) ) {", '$before = ci_conv_before_get( $post_id );' ) );
check( 'Q32: deleting a page deletes it, the post type is private and never queried, and the data wipe removes it', (bool) preg_match( "/'before_delete_post',\s*function \( \\\$post_id \) \{\s*if \( 'page' === get_post_type\( \\\$post_id \) \) \{\s*ci_conv_before_delete\( \\\$post_id \);/", $cv8 ) && (bool) preg_match( "/register_post_type\(\s*CI_CONV_TYPE,\s*\[[^\]]*'public'\s*=> false,[^\]]*'query_var'\s*=> false,/s", $cv8 ) && in_array( 'ci_conv_before', $list( 'CIC_WIPE_POST_TYPES' ), true ) );
check( 'P3: nothing stores snapshot HTML in post meta any more, and the REST route stores it in its post', false === strpos( $sn8, 'update_post_meta( $id, CI_SNAP_META' ) && false === strpos( $sn8, "update_post_meta(\n\t\t\t\t\t\t\$id,\n\t\t\t\t\t\tCI_SNAP_META" ) && false !== strpos( $sn8, "\$stored = ci_snapshot_put(\n\t\t\t\t\t\t\$id," ) && false !== strpos( fn_body( "$theme/snapshot.php", 'ci_snapshot_mark_stale' ), 'ci_snapshot_put( $id, $s );' ) );
check( 'P3: deleting a page deletes its snapshot, and the data wipe removes ci_snap posts', (bool) preg_match( "/'before_delete_post',\s*function \( \\\$post_id \) \{\s*if \( 'page' === get_post_type\( \\\$post_id \) \) \{\s*ci_snapshot_delete\( \\\$post_id \);/", $sn8 ) && in_array( 'ci_snap', $list( 'CIC_WIPE_POST_TYPES' ), true ) );
check( 'P3: the snapshot post type is private and never queried', (bool) preg_match( "/register_post_type\(\s*CI_SNAP_TYPE,\s*\[[^\]]*'public'\s*=> false,[^\]]*'query_var'\s*=> false,/s", $sn8 ) );
check( 'P3, Q32 (fix 1): the data wipe removes the snapshot record and the old snapshot and content-before meta from pages', ! array_diff( [ '_ci_snapshot_info', '_ci_snapshot', '_ci_conv_before' ], $list( 'CIC_WIPE_PAGE_META' ) ) && false !== strpos( $wipe, "\$wpdb->query( \"DELETE FROM {\$wpdb->postmeta} WHERE meta_key IN ('\" . implode( \"','\", array_map( 'esc_sql', CIC_WIPE_PAGE_META ) ) . \"')\" );" ) && before( $wipe, "if ( ! \$dry ) {\n\t\t// revisions and attachments", 'CIC_WIPE_PAGE_META ) )' ) );
check( 'uninstall wipe: a policy page the site already had (adopted, not created) is not deleted', false !== strpos( fn_body( "$core/accounts/policies.php", 'cic_policy_pages_install' ), "update_post_meta( \$existing->ID, '_cic_policy_adopted', 1 );" ) && false !== strpos( $wipe, "! get_post_meta( \$id, '_cic_policy_adopted', true )" ) && before( $wipe, "'_cic_policy_adopted', true )", 'CIC_WIPE_PAGE_META ) )' ) && in_array( '_cic_policy_adopted', $list( 'CIC_WIPE_PAGE_META' ), true ) );
// fix round 1: no screen offers times while the calendar counts as failed, and a move is refused before anything is cancelled
check( 'Q3: the public times are empty while the calendar counts as failed', false !== strpos( fn_body( "$core/advising.php", 'cic_adv_public' ), "foreach ( \$sl['feed_ok'] ? \$sl['days'] : [] as \$d ) {" ) );
$mv7 = (string) file_get_contents( "$core/accounts/manage.php" );
$mv7 = substr( $mv7, (int) strpos( $mv7, "'/me/advising/move'" ), (int) strpos( $mv7, "'/me/inquiry/followup'" ) - (int) strpos( $mv7, "'/me/advising/move'" ) );
check( 'Q3: a move is refused while the calendar counts as failed, before the old time is cancelled', ( $f7 = strpos( $mv7, "if ( ! \$sl['feed_ok'] ) {" ) ) !== false && ( $x7 = strpos( $mv7, "cic_adv_set_status( \$id, 'cancelled'" ) ) !== false && before( $mv7, "if ( ! \$sl['feed_ok'] ) {", "cic_adv_set_status( \$id, 'cancelled'" ) );
check( 'Q3: a move holds the new time before it cancels the old one', ( $n7 = strpos( $mv7, '$new = cic_adv_create(' ) ) !== false && false !== ( $x7 = strpos( $mv7, "cic_adv_set_status( \$id, 'cancelled'" ) ) && before( $mv7, '$new = cic_adv_create(', "cic_adv_set_status( \$id, 'cancelled'" ) );

// Final review 6: a move lets go of the new time only when the old one was busy; one already declined, expired or cancelled keeps the new one and says so
$mb6 = block( $mv7, 'if ( is_wp_error( $res ) ) {' );
check( 'Q3 (final review 6): a move rolls back the new time only on cic_busy, and logs a rollback that fails', '' !== $mb6 && in_order( strpos( $mb6, "if ( 'cic_busy' === \$res->get_error_code() ) {" ), strpos( $mb6, "\$back = cic_adv_set_status( \$new, 'cancelled' );" ), strpos( $mb6, "cic_log( 'advising_move_undo_failed', \$uid," ), strpos( $mb6, "' Your appointment is unchanged.'" ) ) );
check( 'Q3 (final review 6): otherwise the new time is kept, is the person\'s, and the answer says the earlier one had already ended', false !== strpos( block( $mb6, "if ( 'cic_busy' === \$res->get_error_code() ) {" ), "' Your appointment is unchanged.' );" ) && 1 === substr_count( $mv7, "' Your appointment is unchanged.' );" ) - substr_count( $mv7, "\$new->get_error_message() . ' Your appointment is unchanged.' );" ) && in_order( strpos( $mv7, "' Your appointment is unchanged.' );", (int) strpos( $mv7, "if ( 'cic_busy'" ) ), strpos( $mv7, '$note = $old ?' ), strpos( $mv7, "update_post_meta( \$new, 'ci_user', \$uid );" ) ) && false !== strpos( $mv7, "\$out['moved_note'] = \$note;" ) && false !== strpos( (string) file_get_contents( "$ROOT/careers-industry/assets/js/account.js" ), "(d.moved_note ? ' ' + esc(d.moved_note) : '')" ) );
check( 'Q3 (final review 6): the old appointment\'s cancellation says the email about the new time has gone already', false !== strpos( $mv7, ' at your request. We’ve sent you a separate email about the new time.\' );' ) && false === strpos( $mv7, 'You’ll get a separate email' ) );

/* Theme scripts (audit S6, S21, Q31): their pure helpers run with node, the way ciShowMatch() is checked above */
function js_fn_src( $src, $name ) { // a top-level `function name(` in a script, up to its closing brace (no braces in its strings)
	if ( ! preg_match( '/^\s*function ' . preg_quote( $name, '/' ) . '\s*\(/m', $src, $m, PREG_OFFSET_CAPTURE ) ) return '';
	$i = strpos( $src, '{', $m[0][1] ); $depth = 0;
	for ( $len = strlen( $src ); $i < $len; $i++ ) {
		if ( $src[ $i ] === '{' ) $depth++;
		elseif ( $src[ $i ] === '}' && --$depth === 0 ) break;
	}
	return trim( substr( $src, $m[0][1], $i - $m[0][1] + 1 ) );
}
function js_run( $code ) { // runs $code with node; it prints one JSON value, which comes back decoded (null when node can't run)
	$proc = @proc_open( [ 'node', '-' ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'pipe', 'w' ] ], $pipes );
	if ( ! is_resource( $proc ) ) return null;
	fwrite( $pipes[0], $code );
	fclose( $pipes[0] );
	$out = json_decode( (string) stream_get_contents( $pipes[1] ), true );
	fclose( $pipes[1] ); fclose( $pipes[2] );
	proc_close( $proc );
	return $out;
}
$sj9 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/site.js" );
$aj9 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/account.js" );
$xj9 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/expo-live.js" );
$rj9 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/review-event.js" );

// S6: a browser's saved roles go into an account only when they were saved signed out; a signed-out page after a signed-in one clears them
$sl9 = js_fn_src( $sj9, 'savedLoad' );
check( 'S6: savedLoad() found in site.js', '' !== $sl9 );
$sl9_cases = [ // [ account's list (null: signed out), this browser's list, who saved it, the account signed in (0: none) ] => [ list to use, bring it into the account, who now ]
	[ [ null, [ 'a' ], '', 0 ], [ [ 'a' ], false, '' ] ],
	[ [ null, [ 'a' ], 'anon', 0 ], [ [ 'a' ], false, 'anon' ] ],
	[ [ null, [ 'a' ], 'acct', 0 ], [ [], false, '' ] ],
	[ [ [ 'b' ], [ 'a' ], 'anon', 7 ], [ [ 'b' ], false, 'acct' ] ],
	[ [ [], [ 'a' ], 'anon', 7 ], [ [ 'a' ], true, 'pend:7' ] ], // 'pend:<account>' until syncSaved() has succeeded
	[ [ [], [ 'a' ], 'pend:7', 7 ], [ [ 'a' ], true, 'pend:7' ] ], // the post failed: the same account tries again
	[ [ [], [ 'a' ], 'pend:7', 8 ], [ [], false, 'acct' ] ], // final review 5: another account signed in with no signed-out page between: cleared, not imported
	[ [ [ 'b' ], [ 'a' ], 'pend:7', 8 ], [ [ 'b' ], false, 'acct' ] ],
	[ [ [], [ 'a' ], 'pend', 7 ], [ [], false, 'acct' ] ], // a marker with no account is nobody's
	[ [ null, [ 'a' ], 'pend:7', 0 ], [ [], false, '' ] ], // signed out before it succeeded: cleared, as for 'acct'
	[ [ [], [], 'anon', 7 ], [ [], false, 'acct' ] ],
	[ [ [], [ 'a' ], 'acct', 7 ], [ [], false, 'acct' ] ],
	[ [ [], [ 'a' ], '', 7 ], [ [], false, 'acct' ] ],
];
$sl9_out = '' === $sl9 ? null : js_run( $sl9 . "\nconst cases = " . json_encode( array_column( $sl9_cases, 0 ) ) . ";\nprocess.stdout.write(JSON.stringify(cases.map(([a, l, w, id]) => { const r = savedLoad(a, l, w, id); return [r.saved, r.sync, r.who]; })));\n" );
check( 'S6: node ran savedLoad() (node is needed for this check)', is_array( $sl9_out ) && count( $sl9_out ) === count( $sl9_cases ) );
foreach ( $sl9_cases as $k => [ $in, $want ] ) {
	check( 'S6: savedLoad( ' . json_encode( $in[0] ) . ', ' . json_encode( $in[1] ) . ", '{$in[2]}', {$in[3]} ) gives " . json_encode( $want ), is_array( $sl9_out ) && ( $sl9_out[ $k ] ?? null ) === $want );
}
// fix round 1: the post that brings the roles in fails, so the next signed-in page tries again; once it succeeds the list is the account's
$sl9_seq = '' === $sl9 ? null : js_run( $sl9 . "\nconst a = savedLoad([], ['a'], 'anon', 7), b = savedLoad([], a.saved, a.who, 7), c = savedLoad(['a'], b.saved, 'acct', 7), d = savedLoad(null, c.saved, c.who, 0), e = savedLoad(null, b.saved, b.who, 0), f = savedLoad([], b.saved, b.who, 8);\nprocess.stdout.write(JSON.stringify([a, b, c, d, e, f].map((r) => [r.saved, r.sync, r.who])));\n" );
check( 'S6: a failed post into the account is tried again on the same account\'s next signed-in page, and not on another\'s; signed out, the list is cleared whether it succeeded or not', $sl9_seq === [ [ [ 'a' ], true, 'pend:7' ], [ [ 'a' ], true, 'pend:7' ], [ [ 'a' ], false, 'acct' ], [ [], false, '' ], [ [], false, '' ], [ [], false, 'acct' ] ] );
check( 'S6: the account owns the list only once syncSaved() has succeeded', false !== strpos( js_fn_src( $sj9, 'syncSaved' ), ".then(function () { store.set('ci-saved-roles-who', 'acct'); })" ) );
check( 'S6: the page start goes through savedLoad() with the account signed in, and a role saved signed out marks the list as saved signed out', false !== strpos( $sj9, "var was = store.get('ci-saved-roles-who', ''), st = savedLoad(ME ? ME.saved : null, S.saved.filter(Boolean), was, ME ? ME.id : 0);" ) && false !== strpos( $sj9, "if (!ME) store.set('ci-saved-roles-who', 'anon');" ) );

// S21: the sign-in link's way back drops a Reviewer's link (?r=&t=) and a Session Survey link's (?survey=&w=&t=)
$sb9 = js_fn_src( $sj9, 'signinBack' );
check( 'S21: signinBack() found in site.js', '' !== $sb9 );
$sb9_cases = [
	'https://x.test/events/portfolio-reviews/fall-2027-10-01/?r=12&t=abc' => 'https://x.test/events/portfolio-reviews/fall-2027-10-01/',
	'https://x.test/r/?survey=3&w=student&t=sig&keep=1#book'              => 'https://x.test/r/?keep=1#book',
	'https://x.test/jobs/?q=a%20b'                                        => 'https://x.test/jobs/?q=a%20b',
	'https://x.test/?page_id=4&r=1&t=z'                                   => 'https://x.test/?page_id=4',
];
$sb9_out = '' === $sb9 ? null : js_run( $sb9 . "\nprocess.stdout.write(JSON.stringify(" . json_encode( array_keys( $sb9_cases ) ) . ".map(signinBack)));\n" );
check( 'S21: node ran signinBack()', is_array( $sb9_out ) && count( $sb9_out ) === count( $sb9_cases ) );
foreach ( array_values( $sb9_cases ) as $k => $want ) {
	check( 'S21: signinBack( ' . array_keys( $sb9_cases )[ $k ] . " ) is $want", ( $sb9_out[ $k ] ?? null ) === $want );
}
check( 'S21: signinHref() carries signinBack( location.href )', false !== strpos( js_fn_src( $sj9, 'signinHref' ), "'to=' + encodeURIComponent(signinBack(location.href))" ) );

// Q31: a REST path with its own query is joined to the REST base, which with plain permalinks has one already (?rest_route=)
$ru9 = js_fn_src( $sj9, 'ciRestUrl' );
check( 'Q31: ciRestUrl() found in site.js', '' !== $ru9 );
$ru9_cases = [
	[ [ 'https://x.test/wp-json/ci/v1/', 'expo/rep?rep=1&t=2' ], 'https://x.test/wp-json/ci/v1/expo/rep?rep=1&t=2' ],
	[ [ 'https://x.test/?rest_route=/ci/v1/', 'expo/rep?rep=1&t=2' ], 'https://x.test/?rest_route=/ci/v1/expo/rep&rep=1&t=2' ],
	[ [ 'https://x.test/?rest_route=/ci/v1/', 'me' ], 'https://x.test/?rest_route=/ci/v1/me' ],
	[ [ 'https://x.test/wp-json/ci/v1/', 'me' ], 'https://x.test/wp-json/ci/v1/me' ],
];
$ru9_out = '' === $ru9 ? null : js_run( $ru9 . "\nprocess.stdout.write(JSON.stringify(" . json_encode( array_column( $ru9_cases, 0 ) ) . ".map(([b, p]) => ciRestUrl(b, p))));\n" );
check( 'Q31: node ran ciRestUrl()', is_array( $ru9_out ) && count( $ru9_out ) === count( $ru9_cases ) );
foreach ( $ru9_cases as $k => [ $in, $want ] ) {
	check( "Q31: ciRestUrl( '{$in[0]}', '{$in[1]}' ) is $want", ( $ru9_out[ $k ] ?? null ) === $want );
}
check( 'Q31: every REST call joins its path with ciRestUrl()', false !== strpos( js_fn_src( $sj9, 'api' ), 'fetch(ciRestUrl(REST, path),' ) && false !== strpos( js_fn_src( $aj9, 'api' ), 'fetch(window.ciRestUrl(REST, path),' ) && false !== strpos( js_fn_src( $xj9, 'rest' ), 'fetch(A.restUrl(path),' ) && false !== strpos( js_fn_src( $xj9, 'saveIcs' ), 'fetch(A.restUrl(path),' ) && false !== strpos( js_fn_src( $rj9, 'rest' ), 'fetch(A.restUrl(path),' ) );
check( 'Q31: no theme script joins a query to CI.rest by hand any more', false === strpos( $sj9 . $aj9 . $xj9 . $rj9, 'REST.indexOf(\'?\')' ) && ! preg_match( '/fetch\((A\.)?CI\.rest \+/', $sj9 . $aj9 . $xj9 . $rj9 ) );
check( 'Q31: nothing handles the remind and advisor actions nothing draws', false === strpos( $sj9, "case 'remind':" ) && false === strpos( $sj9, "case 'advisor':" ) );
check( 'Q31: the QR wrapper escapes its aria-label', false === strpos( (string) file_get_contents( "$ROOT/careers-industry/assets/js/qr.js" ), "aria-label=\"'+(opts.label||'QR code')+'\"" ) );

// S22: plain wording put in an attribute is escaped at each sink, and the text section's button link must be a safe address
$hj9 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/home.js" ) . file_get_contents( "$ROOT/careers-industry/assets/js/sections/jobs.js" ) . file_get_contents( "$ROOT/careers-industry/assets/js/sections/pathways.js" ) . file_get_contents( "$ROOT/careers-industry/assets/js/sections/partners.js" );
// S22 fix round 1: safeUrl() sees the address the way a browser parses it (tab, newline and CR anywhere, control characters and
// spaces at the ends), and a value starting with two slashes or backslashes in any mix falls back; site.js and account.js agree
$su9_cases = [
	"java\tscript:alert(1)"   => '',
	"java\nscript:alert(1)"   => '',
	"java\rscript:alert(1)"   => '',
	' javascript:alert(1)'    => '',
	"\x01javascript:alert(1)" => '',
	'JaVaScRiPt:alert(1)'     => '',
	'\\\\evil.test/x'        => '',
	'/\\evil.test/x'         => '',
	'\\/evil.test/x'         => '',
	'//evil.test/x'           => '',
	'#contact'                => '#contact',
	'mailto:a@b.c'            => 'mailto:a@b.c',
	'contact/'                => 'contact/',
	'/x'                      => '/x',
	'https://x.test/a?b=1'    => 'https://x.test/a?b=1',
	' https://x.test/a '      => 'https://x.test/a',
	''                        => '',
];
foreach ( [ 'site.js' => $sj9, 'account.js' => $aj9 ] as $f9 => $src9 ) {
	$su9 = js_fn_src( $src9, 'safeUrl' );
	$su9_out = '' === $su9 ? null : js_run( $su9 . "\nprocess.stdout.write(JSON.stringify(" . json_encode( array_map( 'strval', array_keys( $su9_cases ) ) ) . ".map(safeUrl)));\n" );
	check( "S22: node ran $f9's safeUrl()", is_array( $su9_out ) && count( $su9_out ) === count( $su9_cases ) );
	foreach ( array_values( $su9_cases ) as $k => $want ) {
		check( "S22: $f9 safeUrl( " . json_encode( (string) array_keys( $su9_cases )[ $k ] ) . ' ) is ' . json_encode( $want ), is_array( $su9_out ) && ( $su9_out[ $k ] ?? null ) === $want );
	}
}
// plain(): a line break saved while a field took HTML becomes one space, as ci_text_plain() does
$pl9 = preg_match( "/^\s*var plain = function \(v\) \{.*?\};/m", $sj9, $pl9m ) ? trim( $pl9m[0] ) : '';
$pl9_out = '' === $pl9 ? null : js_run( $pl9 . "\nprocess.stdout.write(JSON.stringify([plain('The path,<br>year by year.'), plain('a <br/> b'), plain('a<BR />b'), plain('<b>x</b>')]));\n" );
check( 'plain(): a <br> in any form becomes one space, and <b> is unwrapped', $pl9_out === [ 'The path, year by year.', 'a b', 'a b', 'x' ] );
// plain(): the inline tags <b>, <strong>, <i>, <em> (any case, no attributes) saved while a field took HTML are unwrapped, keeping the words, as ci_text_plain() strips them; anything else stays escaped
$pl9b_cases = [
	'<b>Live feed.</b> 5 open roles'              => 'Live feed. 5 open roles',
	'<STRONG>a</STRONG> <Em>b</Em> <i>c</i>'      => 'a b c',
	'a < b'                                       => 'a &lt; b',
	'<script>x</script>'                          => '&lt;script&gt;x&lt;/script&gt;',
	'<b class="q">x</b>'                          => '&lt;b class="q"&gt;x',
	'<<b>script>alert(1)<</b>/script>'            => '&lt;script&gt;alert(1)&lt;/script&gt;',
];
$pl9b_out = '' === $pl9 ? null : js_run( $pl9 . "\nprocess.stdout.write(JSON.stringify(" . json_encode( array_keys( $pl9b_cases ) ) . ".map(plain)));\n" );
check( 'plain(): <b>, <strong>, <i> and <em> are unwrapped (any case, keeping the words); a lone <, a script, a tag with attributes and a tag rebuilt from pieces stay escaped', $pl9b_out === array_values( $pl9b_cases ) );
// the hero search box's typed examples each lead to at least one Quick find suggestion (matchIntents: every word in label, page or audience)
$ph9 = preg_match( "/var phrases = (\[[^\]]*\]);/", $sj9, $ph9m ) ? $ph9m[1] : '';
$in9 = preg_match( "/var INTENTS = TD\('Quick find\|Suggestions on the home page', (\[[\s\S]*?\n  \]), \[/", $sj9, $in9m ) ? $in9m[1] : '';
$ph9_out = ( '' === $ph9 || '' === $in9 ) ? null : js_run( "const P = $ph9, I = $in9;\nprocess.stdout.write(JSON.stringify(P.map((p) => { const w = p.replace(/^Try “|”$/g, '').toLowerCase().split(/\s+/); return [p, I.filter((it) => { const s = (it[0] + ' ' + it[1] + ' ' + it[2]).toLowerCase(); return w.every((x) => s.indexOf(x) > -1); }).length]; })));\n" );
check( 'typewriter: every example phrase matches a Quick find suggestion', is_array( $ph9_out ) && count( $ph9_out ) === 5 && [] === array_filter( $ph9_out, function ( $r ) { return $r[1] < 1; } ) );
// attr(): wording put in an attribute is escaped once, whether or not plain() has already turned < and > into entities
$at9 = js_fn_src( $sj9, 'attr' );
$es9 = js_fn_src( $sj9, 'esc' );
$at9_out = '' === $at9 ? null : js_run( $es9 . "\n" . $at9 . "\nconst plain = (v) => v.replace(/</g, '&lt;').replace(/>/g, '&gt;');\nprocess.stdout.write(JSON.stringify([attr('a < b & \"c\"'), attr(plain('a < b & \"c\"')), attr(plain('x > y')), attr(null)]));\n" );
check( 'S22: attr() escapes a value once, plain() or not', $at9_out === [ 'a &lt; b &amp; &quot;c&quot;', 'a &lt; b &amp; &quot;c&quot;', 'x &gt; y', '' ] );
$cj9 = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/credit.js" );
check( "S22: credit.js's form links go through attr(safeUrl())", 2 === substr_count( $cj9, "href=\"' + A.attr(A.safeUrl(T('Internship credit|How to apply › " ) && ! preg_match( "/href=\"' \+\s*T\(/", $cj9 ) );
check( 'S22: no wording goes straight into an attribute in the named sections', ! preg_match( "/(placeholder|aria-label|href|class)=\"' \+\s*(T|TR)\(/", $hj9 . $rj9 ) && ! preg_match( "/(placeholder|aria-label|href|class)=\"' \+\s*(T|TR)\(/", $cj9 ) );
check( 'S22: the named sinks escape through attr(), not esc() on wording plain() has already escaped', ! preg_match( "/esc\((T|TR)\(/", $hj9 . $rj9 . $cj9 ) && false !== strpos( $hj9, "href=\"#' + attr(p[4]) + '\"" ) && false !== strpos( $hj9, "'<div class=\"tier ' + attr(t[4]) + '\">" ) && false !== strpos( $sj9, "aria-label=\"' + attr(label) + '\"" ) && false !== strpos( $sj9, "data-r=\"' + attr(it[1]) + '\"" ) && false !== strpos( $sj9, "attr(safeUrl(bh) || '#contact')" ) );
// Q27, Q30, Q8, Q28: the section scripts get initials(); Tab stays in an account dialog; the Session Survey keeps its answers; an unchanged Expo box isn't written
check( 'Q27: initials() is passed to the section scripts', (bool) preg_match( '/\n\s+initials: initials,/', $sj9 ) );
check( 'Q30: trapTab() covers the account pages\' dialog', false !== strpos( js_fn_src( $sj9, 'trapTab' ), "\$('#ac-modal [role=dialog]')" ) );
check( 'Q8: the Session Survey draws its fields from SS.draft, filled before the answers are checked', false !== strpos( js_fn_src( $rj9, 'svQuestion' ), 'SS.draft[q.id]' ) && false !== strpos( $rj9, "SS.draft[q.id] = v;\n      v = v.trim();" ) );
check( 'Q28: an Expo box is written only when its HTML changed, keeping focus', false !== strpos( js_fn_src( $xj9, 'drawAll' ), 'if (box.ciHtml !== html) { var fk = focusOf(box); box.innerHTML = html; box.ciHtml = html; focusBack(box, fk); }' ) );

/* Pathways: the Pathway record (step 1) */
foreach ( [ 'cic_pathway_key', 'cic_pathway_plan', 'cic_pathway_similar' ] as $fn ) lift( "$core/pathways.php", $fn );
check( 'pathway key: capitals and spacing do not matter', 'brand & identity' === cic_pathway_key( "  Brand  &\tIdentity " ) && '' === cic_pathway_key( '   ' ) );
$pp = cic_pathway_plan( [
	[ 'id' => 1, 'areas' => [ 'gd' => 'Brand & identity' ] ],
	[ 'id' => 2, 'areas' => [ 'id' => 'Product design', 'gd' => 'brand &  Identity' ] ],
	[ 'id' => 3, 'areas' => [ 'id' => 'Leadership', 'gd' => 'Leadership' ] ],
	[ 'id' => 4, 'areas' => [ 'gd' => 'Type', 'id' => ' ' ] ],
], [ 'id', 'gd' ] );
check( 'pathway plan: one Pathway per label, first spelling kept', [ 'Brand & identity', 'Product design', 'Leadership', 'Type' ] === array_column( $pp['pathways'], 'name' ) );
check( 'pathway plan: order runs from 0', [ 0, 1, 2, 3 ] === array_column( $pp['pathways'], 'order' ) );
check( 'pathway plan: a label under both majors is one Pathway in both', [ 'id', 'gd' ] === $pp['pathways'][2]['majors'] && [ 'gd' ] === $pp['pathways'][0]['majors'] );
check( 'pathway plan: each Role Title points at its keys; an empty label is none', [ 'id' => 'product design', 'gd' => 'brand & identity' ] === $pp['roles'][2] && [ 'gd' => 'type' ] === $pp['roles'][4] );
// Review Focus 1: each major keeps its own order when both can be kept
$seq = fn( $plan, $m ) => array_values( array_column( array_filter( $plan['pathways'], fn( $p ) => in_array( $m, $p['majors'], true ) ), 'name' ) );
check( 'pathway plan: ID order kept', [ 'Product design', 'Leadership' ] === $seq( $pp, 'id' ) );
check( 'pathway plan: GD order kept', [ 'Brand & identity', 'Leadership', 'Type' ] === $seq( $pp, 'gd' ) );
$cx = cic_pathway_plan( [
	[ 'id' => 1, 'areas' => [ 'id' => 'A', 'gd' => 'B' ] ],
	[ 'id' => 2, 'areas' => [ 'id' => 'B', 'gd' => 'A' ] ],
], [ 'id', 'gd' ] );
check( 'pathway plan: orders that cannot both be kept: the first major wins', [ 'A', 'B' ] === array_column( $cx['pathways'], 'name' ) );
check( 'pathway similar: a typo is a pair, different names are not', [ [ 'Brand & identity', 'Brand & identty' ] ] === cic_pathway_similar( [ 'Brand & identity', 'Product design', 'Brand & identty' ] ) );
check( 'pathway similar: the same name twice is not a pair', [] === cic_pathway_similar( [ 'Type', 'type ' ] ) );
$seedJ = json_decode( (string) file_get_contents( "$ROOT/careers-industry-core/data/pathways.json" ), true );
$sr = []; $so = 0; // as cic_seed_pathways() orders Role Titles: by first appearance in the file
foreach ( $seedJ as $m ) foreach ( $m['groups'] as $g ) foreach ( $g['roles'] as $r ) { $sr[ $r ]['order'] ??= $so++; $sr[ $r ]['areas'][ $m['major'] ] = $g['area']; }
uasort( $sr, fn( $a, $b ) => $a['order'] <=> $b['order'] );
$sroles = []; $i = 0; foreach ( $sr as $t => $x ) $sroles[] = [ 'id' => ++$i, 'title' => $t, 'areas' => $x['areas'] ];
$sp = cic_pathway_plan( $sroles, [ 'id', 'gd' ] );
check( 'pathway plan, shipped data: 20 Pathways, one in both majors', 20 === count( $sp['pathways'] ) && 1 === count( array_filter( $sp['pathways'], fn( $p ) => 2 === count( $p['majors'] ) ) ) );
foreach ( [ 'id', 'gd' ] as $mj ) {
	$today = []; foreach ( $sroles as $r ) { $a = $r['areas'][ $mj ] ?? ''; if ( '' !== $a && ! in_array( $a, $today, true ) ) $today[] = $a; }
	check( "pathway plan, shipped data: $mj keeps today's order", $today === $seq( $sp, $mj ) );
}
check( 'pathway plan, shipped data: GD is the file\'s order; ID has Leadership second, as today', array_column( $seedJ[0]['groups'], 'area' ) === $seq( $sp, 'gd' ) && 'Leadership & independent work' === $seq( $sp, 'id' )[1] );
check( 'pathway similar, shipped data: none', [] === cic_pathway_similar( array_column( $sp['pathways'], 'name' ) ) );

lift( "$core/pathways.php", 'cic_pathway_name' );
check( 'pathway name: a title WordPress stored as HTML text is the plain name', 'Brand & identity' === cic_pathway_name( 'Brand &amp; identity' ) && 'Brand & identity' === cic_pathway_name( 'Brand & identity' ) && "Kids' goods" === cic_pathway_name( 'Kids&#039; goods' ) );
check( 'site data gives the Pathways page plain names', str_contains( (string) file_get_contents( "$core/site-data.php" ), "cic_pathway_name( \$p->post_title )" ) );
lift( "$core/pathways.php", 'cic_pathway_groups' );
$gp = [ [ 'id' => 9, 'name' => 'Type', 'majors' => [ 'gd' ], 'order' => 1 ], [ 'id' => 7, 'name' => 'Brand', 'majors' => [ 'gd', 'id' ], 'order' => 0 ], [ 'id' => 8, 'name' => 'Empty', 'majors' => [ 'gd' ], 'order' => 2 ] ];
$gr = [ [ 'title' => 'Typographer', 'pathways' => [ 'gd' => 9 ] ], [ 'title' => 'Brand designer', 'pathways' => [ 'gd' => 7 ] ], [ 'title' => 'Lost', 'pathways' => [ 'gd' => 99 ] ], [ 'title' => 'Wrong major', 'pathways' => [ 'id' => 9 ] ], [ 'title' => 'Strategist', 'pathways' => [ 'gd' => 7, 'id' => 7 ] ] ];
check( 'pathway groups: by Pathway order, Role Titles in their order, empty ones left out', [ [ 'Brand', [ 'Brand designer', 'Strategist' ] ], [ 'Type', [ 'Typographer' ] ] ] === cic_pathway_groups( $gp, $gr, 'gd' ) );
check( 'pathway groups: a Pathway without the major shows nothing for it', [ [ 'Brand', [ 'Strategist' ] ] ] === cic_pathway_groups( $gp, $gr, 'id' ) );
// No visible change: the old grouping (by label, in order of the first Role Title) equals the new one on the shipped data
$ids = []; foreach ( $sp['pathways'] as $k => $p ) $ids[ $p['key'] ] = 100 + $k;
$np  = array_map( fn( $p ) => [ 'id' => $ids[ $p['key'] ], 'name' => $p['name'], 'majors' => $p['majors'], 'order' => $p['order'] ], $sp['pathways'] );
$nr  = array_map( fn( $r ) => [ 'title' => $r['title'], 'pathways' => array_map( fn( $k ) => $ids[ $k ], $sp['roles'][ $r['id'] ] ) ], $sroles );
foreach ( [ 'id', 'gd' ] as $mj ) {
	$old = []; foreach ( $sroles as $r ) { $a = trim( (string) ( $r['areas'][ $mj ] ?? '' ) ); if ( '' !== $a ) $old[ $a ][] = $r['title']; }
	check( "pathway groups, shipped data: $mj is what the page shows today", array_map( null, array_keys( $old ), array_values( $old ) ) === cic_pathway_groups( $np, $nr, $mj ) );
}
check( 'site data is not cached while the labels are still being converted', (bool) preg_match( "/if \\( get_option\\( 'cic_pathways_v' \\) === '1' \\) \\{\\s+set_transient\\(\\s*'cic_site_data'/", (string) file_get_contents( "$core/site-data.php" ) ) );
check( 'the sign-in line on the Pathways page waits for accounts to be live', str_contains( (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/pathways.js" ), '!A.ME && !A.CI.editor && A.ACCT.visible' ) );
check( 'site data builds the Pathways groups from records', str_contains( (string) file_get_contents( "$core/site-data.php" ), 'cic_pathway_groups(' ) && ! str_contains( (string) file_get_contents( "$core/site-data.php" ), 'ci_area_' ) );
/* Career Interests (Pathways step 2) */
lift( "$core/accounts/career-interests.php", 'cic_ci_clean' );
check( 'career interests: only allowed IDs are kept, once each, in page order', [ 'pathways' => [ 7, 9 ], 'industries' => [ 30 ] ] === cic_ci_clean( [ 'pathways' => [ '9', 7, 9, 99, 30 ], 'industries' => [ 30, 7 ] ], [ 7, 8, 9 ], [ 30, 31 ] ) );
check( 'career interests: nothing sensible sent is nothing saved', [ 'pathways' => [], 'industries' => [] ] === cic_ci_clean( 'x', [ 7 ], [ 30 ] ) && [ 'pathways' => [], 'industries' => [] ] === cic_ci_clean( [ 'pathways' => [ [ 7 ], 'seven', null ], 'industries' => 30 ], [ 7 ], [ 30 ] ) );
check( 'career interests: an Industry ID is not a Pathway', [ 'pathways' => [], 'industries' => [] ] === cic_ci_clean( [ 'pathways' => [ 30 ], 'industries' => [ 7 ] ], [ 7 ], [ 30 ] ) );
$pol = (string) file_get_contents( "$core/accounts/policies.php" );
check( 'sharing: Career Interests are the fifth item, last, and the consent wording is dated', (bool) preg_match( "/'profile'\\s+=> 'My profile details[^\\n]+\\n\\s+'career_interests' => 'My career interests',\\n\\];/", $pol ) && str_contains( $pol, "const CIC_CONSENT_VERSION = '2026-11-24';" ) );
check( 'privacy notice: says who sees career interests', str_contains( $pol, '<strong>Career interests</strong> a student ticks (the Pathways and Industries they want to work in) are seen by Industry Relations staff, and by faculty, partners and alumni only if the student chooses to share them.' ) && str_contains( $pol, 'the Pathways and Industries you tick as career interests' ) );
check( 'privacy notice: nobody is asked to agree again', str_contains( $pol, "get_option( 'cic_policy_version', '2026-11-11' )" ) );
/* The privacy notice says what PostHog collects (PostHog analytics, Decision 14, word for word) */
$ph14 = fn_body( "$core/accounts/policies.php", 'cic_policy_privacy_html' );
foreach (
	[
		'intro'    => 'This notice explains what we collect when you visit this site or have an account on it, who can see it, how long we keep it and the choices you have.',
		'row'      => "[ 'Everyone who visits', 'The pages you visit, what you click, the forms you send, your browser and device, and roughly where you are from your IP address. This is recorded by PostHog (see Services we use).' ],",
		'service'  => '\'PostHog, an analytics service, records how people use the site so we can make it better: pages visited, clicks, forms sent and recordings of what happens on the page. What you type is hidden in recordings. If you’re signed in, PostHog gets a random ID for your account and your role, such as student or partner, but never your name, email address or NetID. PostHog stores this in the United States (<a href="https://posthog.com/privacy">PostHog privacy policy</a>).\',' . "\n\t\t\t]",
		'cookies'  => "cic_policy_p( 'The site uses cookies to keep you signed in, to remember settings such as dark mode, and to count visits for PostHog. It doesn’t use advertising cookies.' )",
		'kept'     => "[ 'Analytics in PostHog', 'Events for 1 year, recordings for 30 days' ],\n\t\t\t]",
		'choices'  => "'You can delete your account from your profile. This also deletes what PostHog holds about your account. A partner’s organization submissions stay with the organization.',",
	] as $k => $s
) {
	check( "privacy notice (PostHog): the $k wording is Decision 14's", '' !== $ph14 && 1 === substr_count( $ph14, $s ) );
}
check( 'privacy notice (PostHog): everyone who visits is the first row of What we collect', '' !== $ph14 && in_order( strpos( $ph14, "[ 'Who', 'What we collect' ]" ), strpos( $ph14, "[ 'Everyone who visits'," ), strpos( $ph14, "[ 'Everyone with an account'," ) ) );
check( 'privacy notice (PostHog): the old intro, cookies sentence and delete bullet are gone', '' !== $ph14 && ! str_contains( $ph14, 'when you have an account on this site' ) && ! str_contains( $ph14, 'to keep you signed in and to remember settings such as dark mode. It' ) && ! str_contains( $ph14, "'You can delete your account from your profile. A partner’s" ) );
$ij = (string) @file_get_contents( "$ROOT/careers-industry/assets/js/interests.js" );
$ci = js_run( 'var window = {}; ' . $ij . '; var I = window.CI_INTERESTS; var a = { pathways: [1], industries: [] };
  var sent = [], land = []; var api = function (p, o) { sent.push([p, o.method, o.body.kind, o.body.id, o.body.on]); return new Promise(function (ok, no) { land.push([ok, no]); }); };
  var change = I.sender(api), got = [], early = 0, busy = [];
  change("pathways", 7, true).then(function (r) { got.push("a:" + r.n); }, function () { got.push("a:failed"); });
  change("pathways", 8, true).then(function (r) { got.push("b:" + r.n); }, function (e) { got.push("b:failed:" + e.message); });
  change("industries", 30, false).then(function (r) { got.push("c:" + r.n); }, function () { got.push("c:failed"); });
  busy.push(change.busy());
  var step = function (f) { setTimeout(f, 5); };
  step(function () { early = sent.length; land[0][0]({ n: 1 }); step(function () { busy.push(change.busy()); land[1][1](new Error("no")); step(function () { land[2][0]({ n: 3 }); step(function () {
    busy.push(change.busy());
    console.log(JSON.stringify({ limits: I.LIMITS, note: I.NOTE, over: [I.over({ pathways: [1,2,3,4,5], industries: [1,2,3,4,5,6,7,8] }), I.over({ pathways: [1,2,3,4,5,6], industries: [] }), I.over({ pathways: [], industries: [1,2,3,4,5,6,7,8,9] })],
      on: I.toggle(a, "pathways", 2, true), twice: I.toggle(a, "pathways", 1, true), off: I.toggle(a, "pathways", 1, false), same: a,
      sent: sent, got: got, early: early, busy: busy, saver: typeof I.saver, order: [I.order([["A",0,0,0,0,"id"],["B",0,0,0,0,"gd"]], "gd").map(function (o) { return o[5]; }), I.order([["A",0,0,0,0,"id"],["B",0,0,0,0,"gd"]], "other").map(function (o) { return o[5]; })] }));
  }); }); }); });' );
check( 'interests.js: the limits and the note', [ 'pathways' => 5, 'industries' => 8 ] === ( $ci['limits'] ?? null ) && 'The fewer you pick, the more useful this is to the people helping you.' === ( $ci['note'] ?? '' ) );
check( 'interests.js: over only above 5 Pathways or 8 Industries', [ false, true, true ] === ( $ci['over'] ?? null ) );
check( 'interests.js: toggle adds once, removes, and leaves the list it was given alone', [ 1, 2 ] === ( $ci['on']['pathways'] ?? null ) && [ 1 ] === ( $ci['twice']['pathways'] ?? null ) && [] === ( $ci['off']['pathways'] ?? null ) && [ 1 ] === ( $ci['same']['pathways'] ?? null ) );
check( 'interests.js: each change is sent on its own, as a POST, one at a time and in order', [ [ 'me/career-interests', 'POST', 'pathways', 7, true ], [ 'me/career-interests', 'POST', 'pathways', 8, true ], [ 'me/career-interests', 'POST', 'industries', 30, false ] ] === ( $ci['sent'] ?? null ) && 1 === ( $ci['early'] ?? null ) );
check( 'interests.js: a change that fails fails alone: the ones before and after it are saved', [ 'a:1', 'b:failed:no', 'c:3' ] === ( $ci['got'] ?? null ) );
check( 'interests.js: busy() counts the changes not yet answered', [ 3, 2, 0 ] === ( $ci['busy'] ?? null ) );
check( 'interests.js: nothing sends the whole list any more (a stale page would wipe ticks made elsewhere)', 'undefined' === ( $ci['saver'] ?? '' ) );
check( 'interests.js: the student\'s own program comes first; Other leaves the order', [ [ 'gd', 'id' ], [ 'id', 'gd' ] ] === ( $ci['order'] ?? null ) );
lift( "$core/accounts/career-interests.php", 'cic_ci_tally' );
$tn = [ 'pathways' => [ 7 => 'Brand', 9 => 'Type' ], 'industries' => [ 30 => 'Toys' ] ];
$tp = [
	[ 'major' => 'Graphic Design', 'year' => 2027, 'pathways' => [ 9, 7 ], 'industries' => [ 30 ] ],
	[ 'major' => 'Graphic Design', 'year' => 2027, 'pathways' => [ 7 ], 'industries' => [] ],
	[ 'major' => 'Graphic Design', 'year' => 2028, 'pathways' => [], 'industries' => [] ],
	[ 'major' => 'Industrial Design', 'year' => 2027, 'pathways' => [ 404 ], 'industries' => [] ],
];
check( 'career interests report: per Pathway and Industry by major and class, then who ticked nothing, then everyone', [
	[ 'Pathway', 'Brand', 'Graphic Design', 2027, 2 ],
	[ 'Pathway', 'Type', 'Graphic Design', 2027, 1 ],
	[ 'Industry', 'Toys', 'Graphic Design', 2027, 1 ],
	[ 'No interests ticked', '', 'Graphic Design', 2028, 1 ],
	[ 'No interests ticked', '', 'Industrial Design', 2027, 1 ],
	[ 'All students', '', 'Graphic Design', 2027, 2 ],
	[ 'All students', '', 'Graphic Design', 2028, 1 ],
	[ 'All students', '', 'Industrial Design', 2027, 1 ],
] === cic_ci_tally( $tp, $tn ) );
check( 'career interests report: nobody at all is no rows', [] === cic_ci_tally( [], $tn ) );
/* Pathway and Industry pages (Pathways step 3) */
lift( "$core/pathway-pages.php", 'cic_pp_slug' );
check( 'page address: from what was typed, cleaned', 'brand-identity' === cic_pp_slug( ' Brand & Identity ', 'x', [], [] ) && 'cafe-design' === cic_pp_slug( 'Cafe  Design!', '', [], [] ) );
check( 'page address: from the name when nothing usable was typed, and never empty', 'type-lettering' === cic_pp_slug( '', 'Type & lettering', [], [] ) && 'type-lettering' === cic_pp_slug( '!!!', 'Type & lettering', [], [] ) && 'page' === cic_pp_slug( '', '&&', [], [] ) );
check( 'page address: cut to 80 characters, never ending in a hyphen (nor --2 when taken)', str_repeat( 'a', 79 ) === cic_pp_slug( str_repeat( 'a', 79 ) . ' bcd', '', [], [] ) && str_repeat( 'a', 79 ) . '-2' === cic_pp_slug( str_repeat( 'a', 79 ) . ' bcd', '', [ str_repeat( 'a', 79 ) ], [] ) );
check( 'page address: one that is taken gets a number', 'brand-2' === cic_pp_slug( 'brand', '', [ 'brand' ], [] ) && 'brand-3' === cic_pp_slug( 'brand', '', [ 'brand', 'brand-2' ], [] ) );
check( 'page address: a Pathway can never be "industries"', 'industries-2' === cic_pp_slug( 'Industries', '', [], [ 'industries' ] ) && 'industries-3' === cic_pp_slug( 'industries', '', [ 'industries-2' ], [ 'industries' ] ) );
lift( "$core/pathway-pages.php", 'cic_pp_resolve' );
check( 'page request: a current address is found, an old one is found as moved, anything else is not', [ 'id' => 7, 'moved' => false ] === cic_pp_resolve( 'brand', [ 'brand' => 7 ], [ 'old-brand' => 7 ] ) && [ 'id' => 7, 'moved' => true ] === cic_pp_resolve( 'old-brand', [ 'brand' => 7 ], [ 'old-brand' => 7 ] ) && [ 'id' => 0, 'moved' => false ] === cic_pp_resolve( 'nope', [ 'brand' => 7 ], [ 'old-brand' => 7 ] ) );
check( 'page request: an address someone has now beats the same address in another\'s past', [ 'id' => 9, 'moved' => false ] === cic_pp_resolve( 'type', [ 'type' => 9 ], [ 'type' => 7 ] ) );
foreach ( [ 'cic_pp_links', 'cic_pp_lines', 'cic_pp_paras' ] as $fn ) lift( "$core/pathway-pages.php", $fn );
$pr = [ [ 'pathways' => [ 'gd' => 7 ], 'industries' => [ 30, 31 ] ], [ 'pathways' => [ 'gd' => 7, 'id' => 8 ], 'industries' => [ 31, 32 ] ], [ 'pathways' => [ 'id' => 9 ], 'industries' => [] ], [ 'pathways' => [ 'gd' => 0 ], 'industries' => [ 33 ] ] ];
check( 'page links: the Industries a Pathway\'s Role Titles work in, once each', [ 30, 31, 32 ] === cic_pp_links( $pr, 'pathways', 7 ) && [ 31, 32 ] === cic_pp_links( $pr, 'pathways', 8 ) && [] === cic_pp_links( $pr, 'pathways', 9 ) );
check( 'page links: the Pathways that lead into an Industry', [ 7, 8 ] === cic_pp_links( $pr, 'industries', 31 ) && [ 7 ] === cic_pp_links( $pr, 'industries', 30 ) && [] === cic_pp_links( $pr, 'industries', 33 ) );
check( 'page text: one per line, blank lines and stray spaces dropped', [ 'Typography', 'Layout & grids' ] === cic_pp_lines( "  Typography \r\n\r\n   \nLayout & grids\n" ) && [] === cic_pp_lines( " \n " ) );
check( 'page text: blank lines make paragraphs; a single line break is a space', [ 'One line and the next.', 'A second.' ] === cic_pp_paras( "One line\r\nand the next.\n\n \n A second. \n" ) && [] === cic_pp_paras( "\n \n" ) );
lift( "$theme/pathway-page.php", 'ci_pathway_page_html' );
$pv = [ 'kind' => 'pathways', 'id' => 7, 'name' => 'Brand & <identity>', 'url' => 'http://x/pathways/brand/', 'home' => 'http://x/pathways/', 'photo' => null, 'crumbs' => [ [ 'Home', 'http://x/' ], [ 'Pathways', 'http://x/pathways/' ] ], 'preview' => false, 'edit' => '',
	'summary' => 'How <b>brands</b> look.', 'work' => [ 'First & foremost.', '<script>alert(1)</script>' ], 'skills' => [ 'Typography', 'Systems' ],
	'roles' => [ [ 'Graphic Design', [ [ 'Brand designer', 'Entry' ], [ 'Brand strategist', '' ] ] ] ], 'industries' => [ [ 'Toys', 'http://x/pathways/industries/toys/' ], [ 'Food', '' ] ] ];
$ph = ci_pathway_page_html( $pv );
check( 'pathway page: every fact is escaped text', str_contains( $ph, '<h1>Brand &amp; &lt;identity&gt;</h1>' ) && str_contains( $ph, 'How &lt;b&gt;brands&lt;/b&gt; look.' ) && str_contains( $ph, '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>' ) && ! str_contains( $ph, '<script' ) );
check( 'pathway page: its parts, in order', in_order( strpos( $ph, '<h1>' ), strpos( $ph, 'class="lede"' ), strpos( $ph, 'data-ci-tick' ), strpos( $ph, '<h2>What the work is</h2>' ), strpos( $ph, '<h2>Skills</h2>' ), strpos( $ph, '<h2>Role titles</h2>' ), strpos( $ph, '<h2>Industries</h2>' ), strpos( $ph, 'class="pp-back"' ) ) );
check( 'pathway page: the tick names what it is for', str_contains( $ph, 'data-ci-tick data-kind="pathways" data-id="7"' ) );
check( 'pathway page: a level is shown when set; one major has no major heading', str_contains( $ph, '<li>Brand designer <span class="pp-level">Entry</span></li>' ) && str_contains( $ph, '<li>Brand strategist</li>' ) && ! str_contains( $ph, '<h3>' ) );
check( 'pathway page: an Industry with a page is a link, one without is its name', str_contains( $ph, '<li><a href="http://x/pathways/industries/toys/">Toys</a></li>' ) && str_contains( $ph, '<li>Food</li>' ) );
$pe = ci_pathway_page_html( [ 'summary' => '', 'work' => [], 'skills' => [], 'roles' => [], 'industries' => [] ] + $pv );
check( 'pathway page: a part with nothing in it is left out, heading and all', ! str_contains( $pe, 'class="lede"' ) && ! str_contains( $pe, '<h2>' ) && str_contains( $pe, '<h1>' ) && str_contains( $pe, 'data-ci-tick' ) );
$pt = ci_pathway_page_html( [ 'roles' => [ [ 'Graphic Design', [ [ 'A', '' ] ] ], [ 'Industrial Design', [ [ 'B', '' ] ] ] ], 'preview' => true, 'edit' => 'http://x/wp-admin/post.php?post=7&action=edit', 'photo' => [ 'http://x/p.jpg', 'A "studio"' ] ] + $pv );
check( 'pathway page: two majors get a heading each; the preview bar and the photo', str_contains( $pt, '<h3>Graphic Design</h3>' ) && str_contains( $pt, '<h3>Industrial Design</h3>' ) && str_contains( $pt, 'Only staff can see this page.' ) && str_contains( $pt, 'alt="A &quot;studio&quot;"' ) && before( $pt, 'pp-preview', '<h1>' ) );
$iv = [ 'kind' => 'industries', 'id' => 30, 'name' => 'Toys', 'url' => 'http://x/pathways/industries/toys/', 'home' => 'http://x/pathways/', 'photo' => null, 'crumbs' => [ [ 'Home', 'http://x/' ], [ 'Pathways', 'http://x/pathways/' ], [ 'Industries', 'http://x/pathways/#pw-industries' ] ], 'preview' => false, 'edit' => '',
	'blurb' => 'Play, made.', 'about' => [ 'Toys & games.' ], 'pathways' => [ [ 'Brand', 'http://x/pathways/brand/' ] ], 'orgs' => [ [ 'Acme & Co', 'http://x/employers/' ] ] ];
$ih = ci_pathway_page_html( $iv );
check( 'industry page: its parts, in order', in_order( strpos( $ih, '<h1>Toys</h1>' ), strpos( $ih, 'Play, made.' ), strpos( $ih, 'data-ci-tick data-kind="industries" data-id="30"' ), strpos( $ih, '<h2>About this industry</h2>' ), strpos( $ih, '<h2>Pathways into it</h2>' ), strpos( $ih, '<h2>Who works in it</h2>' ) ) && str_contains( $ih, '<a href="http://x/employers/">Acme &amp; Co</a>' ) );
check( 'industry page: with no organizations, that part is left out', ! str_contains( ci_pathway_page_html( [ 'orgs' => [] ] + $iv ), 'Who works in it' ) );
check( 'a one-time notice is taken by one screen only: shown by the request whose delete removed it', (bool) preg_match( "/if \\( is_array\\( \\\$f \\) && delete_transient\\( 'cic_flash_' \\. get_current_user_id\\(\\) \\) \\) \\{\\s+echo '<div class=\"notice/", (string) file_get_contents( "$core/helpers.php" ) ) );

// Group G fixes (theme): wording, menus, the guide, converting
lift( "$theme/site-text.php", 'ci_text_clean' );
lift( "$theme/site-text.php", 'ci_text_plain' );
lift( "$theme/site-text.php", 'ci_text_unitalic' );
check( 'site text: a list cleaned against a default with names reads no [0] (no warning), and keeps its items', [ 1, 2 ] === ci_text_clean( [ 1, 2 ], false, [ 'a' => 1 ] ) );
check( 'site text: italics are dropped from a plain heading value, keeping the words', 'Get feedback' === ci_text_clean( 'Get <i>feedback</i>', false, 'Get feedback' ) );
check( 'site text: the inline tags <b>, <strong>, <i> and <em> in a plain value are dropped, keeping the words, as plain() in site.js unwraps them', 'Live feed. 5 open roles' === ci_text_plain( '<b>Live feed.</b> 5 open roles' ) && 'a b c' === ci_text_plain( '<STRONG>a</STRONG> <Em>b</Em> <i>c</i>' ) );
check( 'site text: a plain value still loses a lone angle bracket, a script with its contents, and a tag rebuilt from pieces (unchanged by the inline-tag rule)', 'a  b' === ci_text_plain( 'a < b' ) && '' === ci_text_plain( '<script>x</script>' ) && false === strpbrk( ci_text_plain( '<<b>script>alert(1)<</b>/script>' ), '<>' ) );
check( 'site text: a <br> in a plain value becomes one space (any form), so the words don\'t run together', 'The path, year by year.' === ci_text_clean( 'The path,<br><i>year by year.</i>', false, 'Your path, year by year' ) && 'a b c' === ci_text_clean( 'a <br/> b<BR />c', false, 'x' ) );
check( 'site text: italics are dropped from a heading that has tags, other tags stay', 'The path,<br>year by <b>year</b>.' === ci_text_unitalic( 'The path,<br><i>year by <b>year</b>.</i>' ) && [ 'a x', 'b' ] === ci_text_unitalic( [ 'a <em class="q">x</em>', 'b' ] ) );
if ( ! defined( 'CI_THEME_DIR' ) ) {
	define( 'CI_THEME_DIR', "$ROOT/careers-industry/" );
}
if ( ! defined( 'CI_TEXT_OPT' ) ) {
	define( 'CI_TEXT_OPT', 'ci_site_text' );
	define( 'CI_TEXT_HIST', 'ci_site_text_hist' );
}
lift( "$theme/sections.php", 'ci_sections_json' );
foreach ( [ 'ci_text_fields', 'ci_text_is_html', 'ci_text_plain', 'ci_text_saved', 'ci_text_save', 'ci_text_allowed_html' ] as $fnG ) {
	lift( "$theme/site-text.php", $fnG );
}
check( 'site text: heading, headline and eyebrow fields are marked, others are not', ! empty( ci_text_fields()['Home|The path, year by year › Heading']['h'] ) && ! empty( ci_text_fields()['Home|Hero › Headline, line 1']['h'] ) && empty( ci_text_fields()['Home|Hero › Intro']['h'] ) );
// The italic-heading checks run on check-local copies (named *_fx) of ci_text_fields(), ci_text_saved(), ci_text_save() and, below,
// ci_conv_wording(): the same code, with ci_sections_json() pointed at a fixture field list, so no real default has to keep italics for them.
$cpG = function ( $file, $fn, array $swap ) {
	$src = fn_body( $file, $fn );
	foreach ( [ $fn => "{$fn}_fx" ] + $swap as $from => $to ) {
		$src = preg_replace( '/\b' . preg_quote( $from, '/' ) . '(?=\s*\()/', $to, $src );
	}
	if ( '' === $src || function_exists( "{$fn}_fx" ) ) throw new RuntimeException( "copy of $fn: not found, or already made" );
	eval( $src );
};
$hG  = 'Fixture|Our section › Heading';
$tG  = 'Fixture|Our section › Text';
$GLOBALS['__fxG'] = [ 'fields' => [ [ 'k' => $hG, 'd' => 'Our <i>own</i> section' ], [ 'k' => $tG, 'd' => 'Words with <i>emphasis</i>.' ] ] ];
eval( 'function ci_sections_json_fx() { return $GLOBALS["__fxG"]; }' ); // the fixture (eval: not a unit of the theme)
$cpG( "$theme/site-text.php", 'ci_text_fields', [ 'ci_sections_json' => 'ci_sections_json_fx' ] );
$cpG( "$theme/site-text.php", 'ci_text_saved', [ 'ci_text_fields' => 'ci_text_fields_fx' ] );
$cpG( "$theme/site-text.php", 'ci_text_save', [ 'ci_text_fields' => 'ci_text_fields_fx', 'ci_text_saved' => 'ci_text_saved_fx' ] );
check( 'site text: the fixture heading is marked a heading with HTML, its text is not a heading, and no real default backs either', ! empty( ci_text_fields_fx()[ $hG ]['h'] ) && ! empty( ci_text_fields_fx()[ $hG ]['html'] ) && empty( ci_text_fields_fx()[ $tG ]['h'] ) && ! isset( ci_text_fields()[ $hG ] ) && ! isset( ci_text_fields()[ $tG ] ) );
$GLOBALS['__opt']['ci_site_text'] = [];
$nH = ci_text_save_fx( [ $hG => ci_text_fields_fx()[ $hG ]['d'] ] );
check( 'site text: a heading whose original has italics, saved unchanged, is not stored as an edit', 'Our own section' === ci_text_unitalic( ci_text_fields_fx()[ $hG ]['d'] ) && 0 === $nH && [] === $GLOBALS['__opt']['ci_site_text'] );
$GLOBALS['__opt']['ci_site_text'] = [ $hG => 'My own heading' ];
$nH = ci_text_save_fx( [ $hG => ci_text_fields_fx()[ $hG ]['d'] ] );
check( 'site text: saving such a heading\'s original over an edit goes back to the original', 1 === $nH && [] === $GLOBALS['__opt']['ci_site_text'] );
unset( $GLOBALS['__opt']['ci_site_text'], $GLOBALS['__opt']['ci_site_text_hist'] );
foreach ( [ 'ci_conv_kses', 'ci_conv_wording' ] as $fnG ) {
	lift( "$theme/convert.php", $fnG );
}
foreach ( [ 'ci_b_attrs', 'ci_b_cls', 'ci_b_p', 'ci_b_group', 'ci_conv_head' ] as $fnG ) {
	lift( "$theme/convert.php", $fnG );
}
check( 'converting: a page head with no second paragraph draws one lede, with one draws two in order', 1 === substr_count( ci_conv_head( '', 'For students', 'First.' ), '<p class="is-style-lede">' ) && 2 === substr_count( ci_conv_head( '', 'For students', 'First.', 'Second.' ), '<p class="is-style-lede">' ) && before( ci_conv_head( '', 'For students', 'First.', 'Second.' ), '>First.</p>', '>Second.</p>' ) );
check( 'converting: a page head\'s $after markup (Community\'s intro button) sits inside the head group, after the lede', in_order( strpos( ci_conv_head( '', 'For community partners', 'A line.', '', '<!-- wp:buttons /-->' ), '>A line.</p>' ), strpos( ci_conv_head( '', 'For community partners', 'A line.', '', '<!-- wp:buttons /-->' ), '<!-- wp:buttons /-->' ), strrpos( ci_conv_head( '', 'For community partners', 'A line.', '', '<!-- wp:buttons /-->' ), '</div>' ) ) );
check( 'converting: a page head without $after is unchanged', "<!-- wp:group {\"align\":\"wide\",\"className\":\"ci-phead\"} -->\n<div class=\"wp-block-group alignwide ci-phead\"><!-- wp:ci/breadcrumbs /-->\n\n<!-- wp:paragraph {\"className\":\"is-style-eyebrow\"} -->\n<p class=\"is-style-eyebrow\">For community partners</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:post-title {\"level\":1} /-->\n\n<!-- wp:paragraph {\"className\":\"is-style-lede\"} -->\n<p class=\"is-style-lede\">A line.</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->" === ci_conv_head( '', 'For community partners', 'A line.' ) && ci_conv_head( '', 'For community partners', 'A line.' ) === ci_conv_head( '', 'For community partners', 'A line.', '', '' ) );
foreach ( [ 'ci_b_h', 'ci_b_btn', 'ci_b_btns' ] as $fnG ) {
	lift( "$theme/convert.php", $fnG );
}
foreach ( [ 'ci_conv_btns', 'ci_conv_pathways_admit' ] as $fnG ) {
	lift( "$theme/convert-sections.php", $fnG );
}
$paG = fn( $link ) => ci_conv_pathways_admit( fn( $k, $as = '' ) => str_ends_with( $k, '› Button link' ) ? $link : ( str_ends_with( $k, '› Heading' ) ? 'Considering Illinois design?' : ( str_ends_with( $k, '› Button' ) ? 'Visit admissions' : 'A line.' ) ) );
check( 'converting: Pathways\' "Considering Illinois design?" draws a heading, a line and its button to the link in a new tab', false !== strpos( $paG( 'https://art.illinois.edu/' ), '<h2 class="wp-block-heading">Considering Illinois design?</h2>' ) && false !== strpos( $paG( 'https://art.illinois.edu/' ), 'href="https://art.illinois.edu/" target="_blank" rel="noreferrer noopener">Visit admissions</a>' ) );
check( 'converting: an empty "Considering Illinois design?" link (or one that isn\'t a web address) draws no button, the heading and line stay', ! preg_match( '/wp:buttons?\b/', $paG( '' ) ) && ! preg_match( '/wp:buttons?\b/', $paG( 'javascript:alert(1)' ) ) && false !== strpos( $paG( '' ), 'Considering Illinois design?</h2>' ) && false !== strpos( $paG( '' ), '>A line.</p>' ) );
lift( "$theme/convert-sections.php", 'ci_conv_community_head_btn' );
lift( "$theme/convert.php", 'ci_conv_inquire' );
lift( "$theme/pages.php", 'ci_page_url' );
$cbG = fn( $label ) => ci_conv_community_head_btn( fn( $k, $as = '' ) => 'Community|Intro › Button' === $k ? $label : 'unexpected key ' . $k );
check( 'converting: Community\'s head button is a hot button to the Contact page on "Other"', 1 === substr_count( $cbG( 'Start a conversation' ), '<!-- wp:button ' ) && false !== strpos( $cbG( 'Start a conversation' ), '<div class="wp-block-button is-style-hot"><a class="wp-block-button__link wp-element-button" href="' . home_url( '/contact/' ) . '?interest=Other">Start a conversation</a></div>' ) );
check( 'converting: an empty Community head button label draws no button', '' === $cbG( '' ) );
check( 'community.js: the drawn head draws its button only when the label isn\'t empty, a hot button on "Other" passed as pageHead()\'s after', (bool) preg_match( "/var btn = T\\('Community\\|Intro › Button', 'Start a conversation'\\);.*?, '', btn \\? '<div class=\"phead-btns\"><button class=\"btn hot\" type=\"button\" data-action=\"inquire\" data-interest=\"Other\">' \\+ btn \\+ ' ' \\+ A\\.ARR \\+ '<\\/button><\\/div>' : ''\\);/su", (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/community.js" ) ) );
check( 'converting: only the Community page head passes the button to ci_conv_head() (the helper is defined once and called once)', 2 === substr_count( (string) file_get_contents( "$theme/convert-sections.php" ), 'ci_conv_community_head_btn(' ) && false !== strpos( (string) file_get_contents( "$theme/convert-sections.php" ), "'Community' === \$grp ? ci_conv_community_head_btn( \$w ) : ''" ) );
lift( "$theme/sections.php", 'ci_section_blocks' );
if ( ! function_exists( 'get_post_field' ) ) {
	eval( 'function get_post_field( $f, $p ) { return ""; }' ); // stand-ins (eval: WordPress's, not a unit of the theme)
}
if ( ! function_exists( 'parse_blocks' ) ) {
	eval( 'function parse_blocks( $c ) { return []; }' );
}
$wG = ci_conv_wording( 0 );
$cpG( "$theme/convert.php", 'ci_conv_wording', [ 'ci_text_fields' => 'ci_text_fields_fx' ] );
$wfG = ci_conv_wording_fx( 0 );
check( 'converting: a heading\'s original wording comes out without italics, wording that isn\'t a heading keeps them', 'Our own section' === $wfG( $hG, 'html' ) && 'Our own section' === $wfG( $hG ) && 'Words with <i>emphasis</i>.' === $wfG( $tG ) );
check( 'converting: wording that isn\'t a heading is unchanged', ci_conv_kses( ci_text_fields()['Home|Hero › Intro']['d'] ) === $wG( 'Home|Hero › Intro', 'html' ) );
$kG = '';
foreach ( ci_text_fields() as $k => $f ) {
	if ( 0 === strpos( $k, 'Messages|' ) && is_string( $f['d'] ) && ! $f['html'] && ! preg_match( '#^(https?://|mailto:)#', $f['d'] ) ) {
		$kG = $k;
		break;
	}
}
$GLOBALS['__opt']['ci_site_text'] = [ 'Header & footer|Header › Menu button' => 'Browse', 'Gone|Old key' => 'x' ];
$nG = ci_text_save( [ $kG => 'A new message' ] );
check( 'site text: a save keeps the old Header & footer wording (pre-1.24 templates read it) and drops other unknown keys', '' !== $kG && 1 === $nG && [ $kG => 'A new message', 'Header & footer|Header › Menu button' => 'Browse' ] === $GLOBALS['__opt']['ci_site_text'] );
ci_text_save( [ $kG => null ] );
check( 'site text: going back to the original still keeps the Header & footer wording', [ 'Header & footer|Header › Menu button' => 'Browse' ] === $GLOBALS['__opt']['ci_site_text'] );
unset( $GLOBALS['__opt']['ci_site_text'], $GLOBALS['__opt']['ci_site_text_hist'] );
$fpG = fn_body( "$theme/site-text.php", 'ci_footer_page' );
check( 'site messages: a Save button comes first in the form, so Enter saves rather than pressing "Back to the original"', before( $fpG, '<form method="post">', 'class="ci-sw-default"' ) && before( $fpG, 'class="ci-sw-default"', 'name="ci_reset"' ) );
lift( "$theme/guide-layout.php", 'ci_gl_clean_master' );
$mG = ci_gl_clean_master( [ 'name' => str_repeat( 'é', 100 ) ] );
check( 'guide master: the name is cut to 80 letters, never through a letter', 80 === mb_strlen( $mG['name'] ) && mb_check_encoding( $mG['name'], 'UTF-8' ) );
$ghG = fn_body( "$theme/guide-layout.php", 'ci_gl_history' );
check( 'guide history: reads the newest 200 revisions (DESC), oldest first after that', false !== strpos( $ghG, "'order'          => 'DESC'," ) && false === strpos( $ghG, "'order'          => 'ASC'," ) && before( $ghG, 'array_reverse(', 'wp_get_post_revisions(' ) );
if ( ! function_exists( 'ci_menu_tree' ) ) {
	eval( 'function ci_menu_tree( $loc ) { return $GLOBALS["__menu_tree"] ?? []; }' ); // a stand-in (eval: not a unit of this file)
}
lift( "$theme/menus.php", 'ci_header_groups' );
$GLOBALS['__menu_tree'] = array_map( fn( $l ) => [ 'label' => $l, 'sub' => '', 'kids' => [] ], [ 'Students', 'Students!', 'Students?', 'Partners' ] );
check( 'header groups: two labels with the same slug get keys of their own', [ 'students', 'students-2', 'students-3', 'partners' ] === array_column( ci_header_groups(), 0 ) );
unset( $GLOBALS['__menu_tree'] );
check( 'shared text: a borrowing section inside a group or columns is seen', false !== strpos( fn_body( "$theme/shared-text.php", 'ci_shared_borrowed_check' ), 'ci_section_blocks( ci_parsed_blocks( $post ) )' ) );
$cpG = fn_body( "$theme/convert.php", 'ci_conv_page' );
check( 'converting: a section kept with a number keeps it, and the ones after it count on from it', false !== strpos( $cpG, "\$had = (string) ( \$b['attrs']['num'] ?? '' );" ) && false !== strpos( $cpG, '$sec_n = max( $sec_n, (int) $m[1] );' ) && false !== strpos( $cpG, '$home_n = max( $home_n, (int) $had );' ) );
$ebG = (string) file_get_contents( "$theme/sections.php" );
check( 'editor canvas: gets Inter Tight\'s own @font-face rules when its files are there', (bool) preg_match( "/'enqueue_block_assets',.*?if \( ci_has_local_inter\(\) \) \{\s*wp_add_inline_style\( 'ci-fonts', ci_local_inter_css\(\) \);/s", $ebG ) );

// ---------- Relationships: the module and Manage relationships ----------
$relMain = (string) file_get_contents( "$ROOT/careers-industry-core/careers-industry-core.php" );
$rpA = strpos( $relMain, "'inc/accounts/' . \$cic_part" );
$rpC = strpos( $relMain, "'inc/relationships/' . \$cic_part" );
check( 'relationships: the plugin loads inc/relationships/ after inc/accounts/', in_order( $rpA, $rpC ) );
check( 'relationships: the module loads core, relationship, contacts, connect, touchpoints, tasks, task-mail, task-feed, plans, plan-follow, people, saved, knowledge, csv, import, admin, contacts-admin, rest, then page', (bool) preg_match( "/foreach \( \[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'tasks', 'task-mail', 'task-feed', 'plans', 'plan-follow', 'people', 'saved', 'knowledge', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' \] as \\\$cic_part \) \{\s*require_once CIC_DIR \. 'inc\/relationships\/'/", $relMain ) );
lift( "$core/relationships/core.php", 'cic_rel_on' );
lift( "$core/relationships/core.php", 'cic_rel_can' );
if ( ! function_exists( 'get_option' ) ) {
	eval( 'function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS["__opt"] ?? [] ) ? $GLOBALS["__opt"][ $k ] : $d; }' );
}
if ( ! function_exists( 'get_user_meta' ) ) {
	eval( 'function get_user_meta( $u, $k, $s = false ) { return $GLOBALS["__um"][ $u ][ $k ] ?? ""; }' );
}
$GLOBALS['__opt'] = []; $GLOBALS['__admins'] = [ 5, 6 ]; $GLOBALS['__um'] = [ 5 => [ 'cic_rel_manage' => '1' ], 7 => [ 'cic_rel_manage' => '1' ] ];
check( 'relationships: no stored switch means on', true === cic_rel_on() );
$GLOBALS['__opt']['cic_rel_on'] = '0';
check( 'relationships: the switch stored as 0 means off', false === cic_rel_on() );
$GLOBALS['__opt']['cic_rel_on'] = '1';
check( 'relationships: a ticked Administrator can', true === cic_rel_can( 5 ) );
$GLOBALS['__opt']['cic_rel_on'] = '0';
check( 'relationships: a ticked Administrator can\'t with the module off', false === cic_rel_can( 5 ) );
$GLOBALS['__opt']['cic_rel_on'] = '1';
check( 'relationships: an Administrator who isn\'t ticked can\'t', false === cic_rel_can( 6 ) );
check( 'relationships: a ticked person without manage_options can\'t', false === cic_rel_can( 7 ) );
check( 'relationships: nobody signed in can\'t', false === cic_rel_can() );
unset( $GLOBALS['__opt'], $GLOBALS['__admins'], $GLOBALS['__um'] );
$relSet = fn_body( "$core/relationships/core.php", 'cic_rel_set_permission' );
check( 'relationships: giving it refuses anyone without manage_options and logs rel_permission only on a change', before( $relSet, "user_can( \$uid, 'manage_options' )", 'update_user_meta' ) && before( $relSet, 'delete_user_meta', "cic_log( 'rel_permission'" ) && before( $relSet, '=== $has', "cic_log( 'rel_permission'" ) );
$relRole = fn_body( "$core/relationships/core.php", 'cic_rel_role_changed' );
$relCoreSrc = (string) file_get_contents( "$core/relationships/core.php" );
check( 'relationships: losing manage_options takes Manage relationships away (set_user_role and remove_user_role) and logs it', before( $relRole, "user_can( \$uid, 'manage_options' )", 'delete_user_meta' ) && before( $relRole, 'delete_user_meta', "cic_log( 'rel_permission', \$uid, 'taken away' )" ) && false !== strpos( $relCoreSrc, "add_action( 'set_user_role', 'cic_rel_role_changed' )" ) && false !== strpos( $relCoreSrc, "add_action( 'remove_user_role', 'cic_rel_role_changed' )" ) );
check( 'relationships: the activity log\'s Filter list has the four Relationships actions', 4 === count( array_filter( [ 'rel_switch', 'rel_permission', 'rel_upgrade', 'org_relationship' ], fn( $a ) => false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'$a'" ) ) ) );
check( 'relationships: cic_rel_can doesn\'t ask cic_can() (every Administrator passes that)', false === strpos( fn_body( "$core/relationships/core.php", 'cic_rel_can' ), 'cic_can(' ) );
$relSave = fn_body( "$core/relationships/admin.php", 'cic_rel_settings_save' );
check( 'relationships: the switch handler checks manage_options and its nonce before it writes', in_order( strpos( $relSave, "current_user_can( 'manage_options' )" ), strpos( $relSave, "check_admin_referer( 'cic_rel_settings' )" ), strpos( $relSave, 'update_option(' ) ) );
$relPerm = fn_body( "$core/relationships/admin.php", 'cic_rel_perm_save' );
check( 'relationships: the permission handler checks manage_options and its nonce before it writes', in_order( strpos( $relPerm, "current_user_can( 'manage_options' )" ), strpos( $relPerm, "check_admin_referer( 'cic_rel_perm' )" ), strpos( $relPerm, 'cic_rel_set_permission(' ) ) );
check( 'relationships: the Permissions section prints nothing with the module off', false !== strpos( fn_body( "$core/relationships/admin.php", 'cic_rel_perm_section' ), '! cic_rel_on()' ) );
$relHub = fn_body( "$core/admin-menu.php", 'cic_settings_hub' );
check( 'relationships: Settings has a Relationships tab after Permissions', in_order( strpos( $relHub, "'perms'" ), strpos( $relHub, "'relationships' => [ 'Relationships', 'cic_rel_settings_page' ]" ) ) );
check( 'relationships: Settings › Permissions ends with the Manage relationships section', false !== strpos( fn_body( "$core/accounts/perms.php", 'cic_accounts_perms' ), 'cic_rel_perm_section();' ) );
$relLab = fn_body( "$core/accounts/core.php", 'cic_log_label' );
check( 'relationships: the activity log has labels for the switch and the permission', false !== strpos( $relLab, "'rel_switch'" ) && false !== strpos( $relLab, 'Relationships module switched' ) && false !== strpos( $relLab, "'rel_permission'" ) && false !== strpos( $relLab, 'Manage relationships changed' ) );
check( 'relationships: an erased account keeps cic_rel_manage', false !== strpos( block( (string) file_get_contents( "$core/privacy.php" ), 'const CIC_PRIV_KEEP_META', '[' ), "'cic_rel_manage'" ) );

// ---------- Relationships: the rules ----------
$relFile = "$core/relationships/relationship.php";
$relSrc  = (string) @file_get_contents( $relFile );
if ( ! defined( 'CIC_REL_VALUES' ) && preg_match( '/^const CIC_REL_VALUES = (\[.*?\]);/ms', $relSrc, $rvm ) ) {
	define( 'CIC_REL_VALUES', eval( 'return ' . $rvm[1] . ';' ) );
}
check( 'relationships: CIC_REL_VALUES is Prospect, Engaged, Partner, Dormant in that order', defined( 'CIC_REL_VALUES' ) && [ 'prospect' => 'Prospect', 'engaged' => 'Engaged', 'partner' => 'Partner', 'dormant' => 'Dormant' ] === CIC_REL_VALUES );
$relLab = fn_body( "$core/accounts/core.php", 'cic_log_label' );
check( 'relationships: CIC_LOG_ORG_ACTIONS lists org_relationship, not rel_upgrade', in_array( 'org_relationship', $org_log, true ) && ! in_array( 'rel_upgrade', $org_log, true ) );
check( 'relationships: the activity log has labels for org_relationship and rel_upgrade', (bool) preg_match( "/'org_relationship'\\s+=> 'Relationship changed'/", $relLab ) && (bool) preg_match( "/'rel_upgrade'\\s+=> 'Relationships added to Organizations'/", $relLab ) );
$relAct = fn_body( "$ROOT/careers-industry-core/careers-industry-core.php", 'cic_activate' );
check( 'relationships: activation runs the upgrade after the seed', before( $relAct, 'cic_seed_all();', 'cic_rel_upgrade();' ) );
check( 'relationships: the log table and the dashboard print the detail through cic_log_detail', false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_log_table' ), 'esc_html( cic_log_detail( $r ) )' ) && false === strpos( fn_body( "$core/accounts/admin.php", 'cic_log_table' ), 'esc_html( $r->detail )' ) && false !== strpos( fn_body( "$core/accounts/dashboard.php", 'cic_dash_activity' ), "'detail' => cic_log_detail( \$r )," ) );
check( 'relationships: a line logged as the System (actor 0) doesn\'t ask who is acting for whom', 0 === strpos( trim( block( fn_body( "$core/accounts/core.php", 'cic_log' ), 'if ( 0 !== $actor_id', '(' ) ), 'if ( 0 !== $actor_id && function_exists( \'cic_acting_admin\' )' ) && false !== strpos( fn_body( $relFile, 'cic_rel_upgrade' ), ' organizations\' ), 0 );' ) );
check( 'relationships: the Relationship rules never ask the switch (they run with the module off)', '' !== $relSrc && false === strpos( $relSrc, 'cic_rel_on(' ) && false === strpos( $relSrc, 'cic_rel_can(' ) );
$relPriv = block( (string) file_get_contents( "$core/privacy.php" ), "'Account activity',", '{' );
check( 'relationships: the privacy export leaves every Relationships action (CIC_LOG_REL_ACTIONS) out entirely', in_order( strpos( $relPriv, 'SELECT id, at, action, detail' ), strpos( $relPriv, "if ( in_array( \$r->action, CIC_LOG_REL_ACTIONS, true ) ) {\n\t\t\t\t\tcontinue;" ), strpos( $relPriv, "'group_id'    => 'cic-log'," ) ) && false === strpos( $relPriv, "'org_relationship' === \$r->action" ) );
$relNoLeak = [];
foreach ( [ 'site-data.php', 'accounts/rest.php', 'accounts/org-public.php', 'accounts/orgs.php', 'privacy.php', 'emails.php' ] as $rf ) {
	if ( false !== strpos( (string) file_get_contents( "$core/$rf" ), 'cic_relationship' ) ) $relNoLeak[] = $rf;
}
check( 'relationships: cic_relationship is in none of the public, REST, privacy or email files (' . implode( ', ', $relNoLeak ) . ')', ! $relNoLeak );
lift( $relFile, 'cic_rel_resolve' );
lift( $relFile, 'cic_rel_clean_choice' );
foreach ( [
	[ '', '', 'engaged' ], [ 'prospect', '', 'prospect' ], [ 'dormant', '', 'dormant' ], [ 'partner', '', 'engaged' ], [ 'nonsense', '', 'engaged' ],
	[ 'prospect', 'Supporter', 'partner' ], [ 'dormant', 'Program Partner', 'partner' ], [ '', 'Studio Partner', 'partner' ],
] as [ $rs, $rl, $rw ] ) {
	check( "relationships: stored \"$rs\" with level \"$rl\" reads $rw", $rw === cic_rel_resolve( $rs, $rl ) );
}
foreach ( [
	[ 'dormant', '', 0, 'dormant' ], [ 'prospect', '', 0, 'prospect' ], [ 'prospect', '', 2, '' ], [ 'partner', '', 0, '' ], [ 'PROSPECT ', '', 0, '' ], [ 'engaged', 'Supporter', 0, 'partner' ],
] as [ $rc, $rl, $rm, $rw ] ) {
	check( "relationships: staff choosing \"$rc\" with level \"$rl\" and $rm Members stores \"$rw\"", $rw === cic_rel_clean_choice( $rc, $rl, $rm ) );
}
$relSetW = fn_body( $relFile, 'cic_rel_set' );
check( 'relationships: cic_rel_set refuses what isn\'t an Organization or a Relationship, and an unchanged value, before it writes', before( $relSetW, "'ci_org'", 'update_post_meta(' ) && before( $relSetW, 'CIC_REL_VALUES', 'update_post_meta(' ) && before( $relSetW, '=== $value', 'update_post_meta(' ) );
check( 'relationships: cic_rel_set logs org_relationship with the Organization as subject, the empty old value as none', false !== strpos( $relSetW, "cic_log( 'org_relationship', \$oid," ) && false !== strpos( $relSetW, "'none'" ) && false !== strpos( $relSetW, ' → ' ) );
check( 'relationships: the logged detail starts with the Organization\'s name, like the other Organization actions', false !== strpos( $relSetW, "cic_log( 'org_relationship', \$oid, cic_ptitle( \$oid ) . ': ' ." ) );
check( 'relationships: entering or leaving Prospect clears the site data and the snapshots', false !== strpos( $relSetW, "'prospect' === \$old || 'prospect' === \$value" ) && before( $relSetW, "'prospect' === \$old", 'cic_bust_site_data();' ) && false !== strpos( $relSetW, "do_action( 'cic_snapshots_stale', [ 'employers', 'community', 'home', 'pathways' ] )" ) );
$relLv = fn_body( $relFile, 'cic_rel_level_changed' );
$relLd = fn_body( $relFile, 'cic_rel_level_deleted' );
$relMj = fn_body( $relFile, 'cic_rel_member_joined' );
check( 'relationships: the level hooks act only on cic_org_level of an Organization', false !== strpos( $relLv, "'cic_org_level' !== \$key" ) && false !== strpos( $relLd, "'cic_org_level' !== \$key" ) && false !== strpos( $relLv, "'ci_org' !== get_post_type( \$oid )" ) && false !== strpos( $relLd, "'ci_org' !== get_post_type( \$oid )" ) );
check( 'relationships: a level makes it Partner; none left turns a stored Partner Engaged', false !== strpos( $relLv, "cic_rel_set( \$oid, 'partner' )" ) && false !== strpos( $relLv, "cic_rel_set( \$oid, 'engaged' )" ) && false !== strpos( $relLd, "cic_rel_set( \$oid, 'engaged' )" ) && 2 === substr_count( $relLv . $relLd, "'partner' === get_post_meta( \$oid, 'cic_relationship', true )" ) );
foreach ( [ 'added_post_meta' => 'cic_rel_level_changed', 'updated_post_meta' => 'cic_rel_level_changed', 'deleted_post_meta' => 'cic_rel_level_deleted', 'added_user_meta' => 'cic_rel_member_joined', 'updated_user_meta' => 'cic_rel_member_joined' ] as $rh => $rf ) {
	check( "relationships: $rf is hooked on $rh with all four arguments", false !== strpos( $relSrc, "add_action( '$rh', '$rf', 10, 4 );" ) );
}
check( 'relationships: a Member joining a Prospect makes it Engaged (only cic_org)', false !== strpos( $relMj, "'cic_org' !== \$key" ) && before( $relMj, "'prospect' === cic_org_relationship(", "cic_rel_set( \$oid, 'engaged' )" ) );
check( 'relationships: an Organization saved with nothing stored becomes Engaged, after the screen\'s own saves', false !== strpos( $relSrc, "add_action( 'save_post_ci_org', 'cic_rel_default', 20 );" ) && before( fn_body( $relFile, 'cic_rel_default' ), "'' === get_post_meta( \$oid, 'cic_relationship', true )", "cic_rel_set( \$oid, 'engaged' )" ) );
check( 'relationships: cic_org_relationship reads both metas through the rule', false !== strpos( fn_body( $relFile, 'cic_org_relationship' ), "cic_rel_resolve( (string) get_post_meta( \$oid, 'cic_relationship', true ), (string) get_post_meta( \$oid, 'cic_org_level', true ) )" ) && false !== strpos( fn_body( $relFile, 'cic_org_is_prospect' ), "'prospect' === cic_org_relationship( \$oid )" ) );
$relUp = fn_body( $relFile, 'cic_rel_upgrade' );
check( 'relationships: the upgrade runs once (version guard first, version written last)', before( $relUp, "get_option( 'cic_rel_v', 0 ) >= 1", 'update_post_meta(' ) && before( $relUp, 'update_post_meta(', "update_option( 'cic_rel_v', 1 )" ) && false !== strpos( $relSrc, "add_action( 'plugins_loaded', 'cic_rel_upgrade', 8 );" ) );
check( 'relationships: the upgrade gives Partner with a level, else Engaged, and logs one rel_upgrade', false !== strpos( $relUp, "? 'partner' : 'engaged'" ) && 1 === substr_count( $relUp, 'cic_log(' ) && false !== strpos( $relUp, "cic_log( 'rel_upgrade', 0," ) && false === strpos( $relUp, 'cic_rel_set(' ) );
check( 'relationships: the upgrade takes Organizations of every status', false === strpos( $relUp, 'post_status' ) && false !== strpos( $relUp, "post_type = 'ci_org'" ) );
if ( ! defined( 'CIC_LOG_REL_ACTIONS' ) && preg_match( '/^const CIC_LOG_REL_ACTIONS = (\[.*?\]);/m', $core1, $crm ) ) {
	define( 'CIC_LOG_REL_ACTIONS', eval( 'return ' . $crm[1] . ';' ) );
}
check( 'relationships: CIC_LOG_REL_ACTIONS is the Relationship change, the four Contact actions, the three deletes from the Relationships page, imports and exports, deleting and applying a plan template, who took part logged, saved jobs exported and a knowledge page deleted', defined( 'CIC_LOG_REL_ACTIONS' ) && [ 'org_relationship', 'contact_connected', 'contact_invited', 'contact_deleted', 'contact_erased', 'touchpoint_deleted', 'note_deleted', 'task_deleted', 'rel_import', 'rel_export', 'plan_template_deleted', 'plan_template_applied', 'people_logged', 'saved_export', 'knowledge_deleted' ] === CIC_LOG_REL_ACTIONS );
$conPriv = block( (string) file_get_contents( "$core/privacy.php" ), "cic-contacts'] =", '[' );
check( 'relationships: cic_priv_groups has the cic-contacts group, labelled Contacts', false !== strpos( (string) file_get_contents( "$core/privacy.php" ), "\$g['cic-contacts'] = [\n\t\t'Contacts'," ) );
check( 'relationships: the Contacts export names no staff-only field (tags, kept, maybe, not, invitation)', '' !== $conPriv && 0 === count( array_filter( [ 'cic_contact_kept', 'cic_contact_maybe', 'cic_contact_not', 'cic_contact_invite', 'ci_contact_tag', "'tags'", "'kept'", "'maybe'", "'not'", "'invite'", "'connected'" ], fn( $n ) => false !== strpos( $conPriv, $n ) ) ) );
check( 'relationships: the Contacts eraser deletes for good, marked as an Erasure, and finds the trash too', false !== strpos( $conPriv, 'wp_delete_post( $p->ID, true )' ) && in_order( strpos( $conPriv, "\$GLOBALS['cic_contact_erasing'] = true;" ), strpos( $conPriv, 'wp_delete_post(' ), strpos( $conPriv, "\$GLOBALS['cic_contact_erasing'] = false;" ) ) && false !== strpos( $conPriv, "cic_priv_posts( 'ci_contact'" ) );
check( 'relationships: deleting an account doesn\'t run the cic-contacts eraser', false === strpos( block( (string) file_get_contents( "$core/privacy.php" ), "foreach ( [ 'cic-advising', 'cic-inquiries'", '[' ), 'cic-contacts' ) );
check( 'relationships: cic_log_detail hides the details of CIC_LOG_REL_ACTIONS, not just org_relationship', false !== strpos( fn_body( "$core/accounts/core.php", 'cic_log_detail' ), 'in_array( $r->action, CIC_LOG_REL_ACTIONS, true )' ) && false === strpos( fn_body( "$core/accounts/core.php", 'cic_log_detail' ), "'org_relationship' ===" ) );
lift( "$core/accounts/core.php", 'cic_log_detail' );
$relRow = (object) [ 'action' => 'org_relationship', 'detail' => 'prospect → engaged' ];
$GLOBALS['__opt']['cic_rel_on'] = '1'; $GLOBALS['__um'][5]['cic_rel_manage'] = '1'; $GLOBALS['__um'][9] = []; $GLOBALS['__admins'] = [ 5, 9 ];
check( 'relationships: a Relationship change\'s detail is hidden without the permission', '' === cic_log_detail( $relRow, 9 ) && 'x' === cic_log_detail( (object) [ 'action' => 'org_created', 'detail' => 'x' ], 9 ) );
check( 'relationships: a Relationship change\'s detail shows with the permission', 'prospect → engaged' === cic_log_detail( $relRow, 5 ) );
check( 'relationships: a Contact action\'s detail is hidden without the permission and shows with it', '' === cic_log_detail( (object) [ 'action' => 'contact_deleted', 'detail' => 'Ada' ], 9 ) && 'Ada' === cic_log_detail( (object) [ 'action' => 'contact_deleted', 'detail' => 'Ada' ], 5 ) );
// Relationships: the box and the column on the staff screens
$relAdm = "$core/relationships/admin.php";
$relAdmSrc = (string) file_get_contents( $relAdm );
$relBox = fn_body( $relAdm, 'cic_rel_box' );
$relBoxSave = fn_body( $relAdm, 'cic_rel_box_save' );
check( 'relationships: the box is added to ci_org, in the side, only behind cic_rel_can()', false !== strpos( $relAdmSrc, "add_action( 'add_meta_boxes_ci_org', 'cic_rel_box_add' )" ) && before( fn_body( $relAdm, 'cic_rel_box_add' ), 'cic_rel_can()', "add_meta_box(" ) && false !== strpos( fn_body( $relAdm, 'cic_rel_box_add' ), "'cic-rel'" ) && false !== strpos( fn_body( $relAdm, 'cic_rel_box_add' ), "'side'" ) );
check( 'relationships: the box prints its nonce, escapes its output and marks the choice with selected()', false !== strpos( $relBox, "wp_nonce_field( 'cic_rel_save', 'cic_rel_nonce' )" ) && false !== strpos( $relBox, 'selected(' ) && false !== strpos( $relBox, 'esc_html(' ) && false !== strpos( $relBox, 'name="cic_relationship"' ) );
check( 'relationships: the box shows the Partner line instead of the select, and leaves Prospect out with Members', false !== strpos( $relBox, 'Partner, because it has a Partnership level.' ) && false !== strpos( $relBox, 'Prospects are never shown on the site, even when Listed or In the Strip.' ) && false !== strpos( $relBox, 'It has Members, so it can’t be a Prospect.' ) );
check( 'relationships: the save runs at priority 5 for ci_org', false !== strpos( $relAdmSrc, "add_action( 'save_post_ci_org', 'cic_rel_box_save', 5 );" ) );
check( 'relationships: the save checks the nonce, cic_rel_can(), autosave and revision before it stores through cic_rel_set()', in_order( strpos( $relBoxSave, 'DOING_AUTOSAVE' ), strpos( $relBoxSave, 'wp_is_post_revision' ), strpos( $relBoxSave, "'cic_rel_save'" ), strpos( $relBoxSave, 'cic_rel_can()' ), strpos( $relBoxSave, 'cic_rel_clean_choice(' ), strpos( $relBoxSave, 'cic_rel_set(' ) ) && false !== strpos( $relBoxSave, 'cic_rel_nonce' ) );
check( 'relationships: the save judges the level the main box is about to save, else the stored one', false !== strpos( $relBoxSave, 'cic_org_nonce' ) && false !== strpos( $relBoxSave, 'CIC_ORG_LEVELS' ) && false !== strpos( $relBoxSave, "'cic_org_level'" ) && false !== strpos( $relBoxSave, 'count( cic_org_members(' ) );
$relCol = fn_body( "$core/accounts/admin.php", 'cic_accounts_orgs' );
check( 'relationships: the Organizations list prints the Relationship column only behind cic_rel_can()', false !== strpos( $relCol, '<th>Relationship</th>' ) && false !== strpos( $relCol, 'cic_rel_can()' ) && before( $relCol, 'cic_rel_can()', '<th>Relationship</th>' ) && false !== strpos( $relCol, 'cic_org_relationship(' ) && false !== strpos( $relCol, 'esc_html( CIC_REL_VALUES[' ) );

// ---------- Relationships: Contacts ----------
$ctFile = "$core/relationships/contacts.php";
$ctSrc  = (string) @file_get_contents( $ctFile );
check( 'contacts: inc/relationships/contacts.php exists', '' !== $ctSrc );
if ( '' !== $ctSrc ) {
	if ( ! defined( 'CIC_ACCT_MAJORS' ) && preg_match( '/^const CIC_ACCT_MAJORS = (\[.*?\]);/ms', $core1, $cmj ) ) {
		define( 'CIC_ACCT_MAJORS', eval( 'return ' . $cmj[1] . ';' ) );
	}
	if ( ! defined( 'CIC_CONTACT_ACCOUNT_FIELDS' ) && preg_match( '/^const CIC_CONTACT_ACCOUNT_FIELDS = (\[.*?\]);/m', $ctSrc, $caf ) ) {
		define( 'CIC_CONTACT_ACCOUNT_FIELDS', eval( 'return ' . $caf[1] . ';' ) );
	}
	check( 'contacts: CIC_CONTACT_ACCOUNT_FIELDS is the seven profile fields an account owns', defined( 'CIC_CONTACT_ACCOUNT_FIELDS' ) && [ 'name', 'email', 'phone', 'title', 'org', 'class_year', 'degree' ] === CIC_CONTACT_ACCOUNT_FIELDS );
	foreach ( [ 'cic_contact_email_key', 'cic_contact_year_ok', 'cic_contact_past', 'cic_contact_clean', 'cic_contact_grant_cap' ] as $ctFn ) {
		lift( $ctFile, $ctFn );
	}
	// the email key
	check( 'contacts: an email key is lowercased and trimmed', 'ada@example.com' === cic_contact_email_key( ' Ada@Example.COM ' ) );
	check( 'contacts: something that isn\'t an email has no key', '' === cic_contact_email_key( 'nope' ) && '' === cic_contact_email_key( '' ) );
	// the class year
	$ctLate = 'Class year: use a year no later than 2026. Current students can’t be Contacts.';
	$ctFour = 'Class year: use a four-digit year from 1950.';
	foreach ( [ [ '', '' ], [ '2026', '' ], [ '1950', '' ], [ '2027', $ctLate ], [ '1949', $ctFour ], [ '26', $ctFour ], [ 'abcd', $ctFour ] ] as [ $cy, $cw ] ) {
		check( "contacts: class year \"$cy\" in 2026 gives \"$cw\"", $cw === cic_contact_year_ok( $cy, 2026 ) );
	}
	// past Organizations
	foreach ( [ [ [ 3 ], 5, 7, [ 5, 3 ] ], [ [ 5, 3 ], 7, 5, [ 7, 3 ] ], [ [], 0, 4, [] ], [ [ 4 ], 4, 4, [ 4 ] ], [ [ 9 ], 5, 9, [ 5 ] ] ] as [ $cp, $co, $cn, $cw ] ) {
		check( 'contacts: past ' . json_encode( $cp ) . " moving $co → $cn gives " . json_encode( $cw ), $cw === cic_contact_past( $cp, $co, $cn ) );
	}
	// cleaning the edit box's fields
	$ctAll = [ 'email' => ' Ada@Example.com ', 'phone' => str_repeat( '5', 50 ), 'linkedin' => 'https://www.linkedin.com/in/ada', 'title' => 'Head of Design', 'org' => '12', 'class_year' => '2010', 'degree' => 'gd', 'street' => '1 Main St', 'city' => 'Urbana', 'region' => 'IL', 'postcode' => '61801', 'country' => 'USA' ];
	[ $ctF, $ctE ] = cic_contact_clean( $ctAll, [], 2026 );
	check( 'contacts: a clean form gives no errors', [] === $ctE );
	check( 'contacts: the email is stored lowercased and trimmed', 'ada@example.com' === ( $ctF['email'] ?? null ) );
	check( 'contacts: a linkedin.com address is kept', 'https://www.linkedin.com/in/ada' === ( $ctF['linkedin'] ?? null ) );
	check( 'contacts: the phone is cut to 40 characters', 40 === mb_strlen( (string) ( $ctF['phone'] ?? '' ) ) );
	check( 'contacts: the Organization is an integer, the year and degree kept', 12 === ( $ctF['org'] ?? null ) && '2010' === ( $ctF['class_year'] ?? null ) && 'gd' === ( $ctF['degree'] ?? null ) );
	check( 'contacts: the address keys come back under address', [ 'street' => '1 Main St', 'city' => 'Urbana', 'region' => 'IL', 'postcode' => '61801', 'country' => 'USA' ] === ( $ctF['address'] ?? null ) && ! isset( $ctF['street'] ) && ! isset( $ctF['city'] ) );
	foreach ( [ 'http://linkedin.com/in/x', 'https://evil.com/linkedin.com', 'https://notlinkedin.com/in/x' ] as $cl ) {
		[ , $ctE ] = cic_contact_clean( [ 'linkedin' => $cl ], [], 2026 );
		check( "contacts: LinkedIn \"$cl\" is refused", [ 'LinkedIn: use a linkedin.com address.' ] === $ctE );
	}
	[ $ctF, $ctE ] = cic_contact_clean( [ 'degree' => 'phd' ], [], 2026 );
	check( 'contacts: an unknown degree is stored empty, with no error', '' === ( $ctF['degree'] ?? null ) && [] === $ctE );
	[ , $ctE ] = cic_contact_clean( [ 'email' => 'nope' ], [], 2026 );
	check( 'contacts: an email that isn\'t one is refused', [ 'Email: that isn’t an email address.' ] === $ctE );
	[ $ctF, $ctE ] = cic_contact_clean( [ 'email' => 'nope', 'class_year' => '2099', 'phone' => '555' ], [ 'email', 'class_year' ], 2026 );
	check( 'contacts: locked fields are left out and never give errors', [] === $ctE && ! array_key_exists( 'email', $ctF ) && ! array_key_exists( 'class_year', $ctF ) && '555' === ( $ctF['phone'] ?? null ) );
	// the capability
	$GLOBALS['__opt']['cic_rel_on'] = '1'; $GLOBALS['__um'][5]['cic_rel_manage'] = '1'; $GLOBALS['__um'][9] = []; $GLOBALS['__admins'] = [ 5, 9 ];
	$ctCap = fn( $uid, $caps = [ 'cic_manage_relationships' ] ) => ! empty( cic_contact_grant_cap( [ 'read' => true ], $caps, [ $caps[0], $uid ], (object) [ 'ID' => $uid ] )['cic_manage_relationships'] );
	check( 'contacts: an Administrator with Manage relationships gets cic_manage_relationships', $ctCap( 5 ) );
	check( 'contacts: an Administrator without it doesn\'t', ! $ctCap( 9 ) );
	$GLOBALS['__opt']['cic_rel_on'] = '0';
	check( 'contacts: nobody gets it with the module off', ! $ctCap( 5 ) );
	$GLOBALS['__opt']['cic_rel_on'] = '1';
	check( 'contacts: a role that has it is still refused without Manage relationships', empty( cic_contact_grant_cap( [ 'cic_manage_relationships' => true ], [ 'cic_manage_relationships' ], [], (object) [ 'ID' => 9 ] )['cic_manage_relationships'] ) );
	check( 'contacts: other capabilities are left alone', [ 'read' => true ] === cic_contact_grant_cap( [ 'read' => true ], [ 'manage_options' ], [], (object) [ 'ID' => 5 ] ) );
	check( 'contacts: the grant asks cic_rel_can', false !== strpos( fn_body( $ctFile, 'cic_contact_grant_cap' ), 'cic_rel_can(' ) && false !== strpos( $ctSrc, "add_filter( 'user_has_cap', 'cic_contact_grant_cap', 10, 4 );" ) );
	// WordPress's daily Trash emptying (cron) never deletes a Contact for good; staff still can
	lift( $ctFile, 'cic_contact_keep_trash' );
	if ( ! function_exists( 'wp_doing_cron' ) ) {
		function wp_doing_cron() { return ! empty( $GLOBALS['__cron'] ); } // a stand-in: a check sets $GLOBALS['__cron']
	}
	$GLOBALS['__cron'] = true;
	check( 'contacts: cron can\'t delete a Contact for good (the Trash emptying)', false === cic_contact_keep_trash( null, (object) [ 'post_type' => 'ci_contact' ] ) );
	check( 'contacts: cron still deletes other posts', null === cic_contact_keep_trash( null, (object) [ 'post_type' => 'ci_event' ] ) );
	$GLOBALS['__cron'] = false;
	$GLOBALS['__cron'] = true;
	check( 'contacts: cron still deletes an auto-draft Contact (WordPress\'s own cleanup)', null === cic_contact_keep_trash( null, (object) [ 'post_type' => 'ci_contact', 'post_status' => 'auto-draft' ] ) );
	check( 'contacts: cron can\'t delete a trashed Contact either', false === cic_contact_keep_trash( null, (object) [ 'post_type' => 'ci_contact', 'post_status' => 'trash' ] ) );
	$GLOBALS['__cron'] = false;
	check( 'contacts: staff deleting a Contact for good is left alone', null === cic_contact_keep_trash( null, (object) [ 'post_type' => 'ci_contact' ] ) );
	unset( $GLOBALS['__cron'] );
	check( 'contacts: the Trash guard is on pre_delete_post with both arguments', false !== strpos( $ctSrc, "add_filter( 'pre_delete_post', 'cic_contact_keep_trash', 10, 2 );" ) );
	// the post type and taxonomy
	$ctReg = fn_body( $ctFile, 'cic_contact_register' );
	$ctPt  = preg_replace( "/\s+/", " ", block( $ctReg, "register_post_type(\n\t\t'ci_contact'", "(" ) );
	$ctTx  = preg_replace( "/\s+/", " ", block( $ctReg, "register_taxonomy(\n\t\t'ci_contact_tag'", "(" ) );
	foreach ( [ "'public'              => false", "'publicly_queryable'  => false", "'exclude_from_search' => true", "'show_in_rest'        => false", "'show_in_nav_menus'   => false", "'has_archive'         => false", "'rewrite'             => false", "'query_var'           => false", "'show_ui'             => true", "'show_in_menu'        => 'cic-collections'", "'supports'            => [ 'title' ]", "'delete_with_user'    => false", "'can_export'          => false", "'map_meta_cap'        => true", "'capability_type'     => [ 'cic_contact', 'cic_contacts' ]", "'name'          => 'Contacts'", "'singular_name' => 'Contact'", "'add_new_item'  => 'Add Contact'", "'cic_title_placeholder' => 'Name'" ] as $ctNeed ) {
		check( "contacts: ci_contact is registered with $ctNeed", false !== strpos( $ctPt, preg_replace( "/\s+/", " ", $ctNeed ) ) );
	}
	foreach ( [ "'public'             => false", "'publicly_queryable' => false", "'show_ui'            => true", "'show_in_rest'       => false", "'show_tagcloud'      => false", "'show_in_nav_menus'  => false", "'show_admin_column'  => true", "'rewrite'            => false", "'query_var'          => false", "'hierarchical'       => false", "'name'          => 'Tags'", "'singular_name' => 'Tag'" ] as $ctNeed ) {
		check( "contacts: ci_contact_tag is registered with $ctNeed", false !== strpos( $ctTx, preg_replace( "/\s+/", " ", $ctNeed ) ) );
	}
	check( 'contacts: every primitive capability of ci_contact is cic_manage_relationships', 11 === count( array_filter( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts' ], fn( $c ) => false !== strpos( $ctReg, "'$c'" ) ) ) && false !== strpos( $ctReg, "= 'cic_manage_relationships';" ) && false !== strpos( $ctPt, "'capabilities' => \$caps" ) );
	check( 'contacts: every capability of ci_contact_tag is cic_manage_relationships', 4 === count( array_filter( [ 'manage_terms', 'edit_terms', 'delete_terms', 'assign_terms' ], fn( $c ) => false !== strpos( $ctTx, "'$c' => 'cic_manage_relationships'" ) ) ) );
	check( 'contacts: uninstalling removes Contacts and their Tags', false !== strpos( (string) file_get_contents( "$core/uninstall-wipe.php" ), "WHERE taxonomy IN ( %s, %s )\", 'ci_major', 'ci_contact_tag' )" ) );
	check( 'contacts: the post type and taxonomy are registered on init', false !== strpos( $ctSrc, "add_action( 'init', 'cic_contact_register' );" ) );
	// cic_manage_relationships: only the grant and the registration name it
	$ctCapIn = [];
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$ROOT/careers-industry-core", FilesystemIterator::SKIP_DOTS ) ) as $cf ) {
		if ( 'php' === $cf->getExtension() && false !== strpos( (string) file_get_contents( (string) $cf ), 'cic_manage_relationships' ) ) {
			$ctCapIn[] = basename( (string) $cf );
		}
	}
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$ROOT/careers-industry", FilesystemIterator::SKIP_DOTS ) ) as $cf ) {
		if ( in_array( $cf->getExtension(), [ 'php', 'js' ], true ) && false !== strpos( (string) file_get_contents( (string) $cf ), 'cic_manage_relationships' ) ) {
			$ctCapIn[] = basename( (string) $cf );
		}
	}
	check( 'contacts: cic_manage_relationships is named only in contacts.php, touchpoints.php, tasks.php, plans.php, knowledge.php, the Tags menu item in admin-menu.php and the Relationships page (' . implode( ', ', $ctCapIn ) . ')', [ 'admin-menu.php', 'contacts.php', 'knowledge.php', 'page.php', 'plans.php', 'tasks.php', 'touchpoints.php' ] === ( sort( $ctCapIn ) ? $ctCapIn : [] ) );
	check( 'contacts: in contacts.php only the registration and the grant name cic_manage_relationships', substr_count( $ctSrc, 'cic_manage_relationships' ) === substr_count( $ctReg, 'cic_manage_relationships' ) + substr_count( fn_body( $ctFile, 'cic_contact_grant_cap' ), 'cic_manage_relationships' ) );
	// the log
	foreach ( [ 'contact_connected' => 'Contact connected to an account', 'contact_invited' => 'Contact invited to sign up', 'contact_deleted' => 'Contact deleted', 'contact_erased' => 'Contact erased' ] as $ca => $cl ) {
		check( "contacts: $ca is in CIC_LOG_ORG_ACTIONS and CIC_LOG_REL_ACTIONS", in_array( $ca, $org_log, true ) && defined( 'CIC_LOG_REL_ACTIONS' ) && in_array( $ca, CIC_LOG_REL_ACTIONS, true ) );
		check( "contacts: $ca is labelled \"$cl\"", $cl === cic_log_label( $ca ) );
		check( "contacts: the activity log's Filter list has $ca", false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'$ca'" ) );
	}
	check( 'contacts: CIC_LOG_ORG_ACTIONS says its subject is an Organization or a Contact', false !== strpos( $core1, "/** Activity log actions whose subject is a post ID: an Organization or a Contact. */\nconst CIC_LOG_ORG_ACTIONS" ) );
	// deleting
	$ctDel = fn_body( $ctFile, 'cic_contact_deleting' );
	check( 'contacts: deleting a Contact logs contact_deleted with its name, or contact_erased during an Erasure', false !== strpos( $ctSrc, "add_action( 'before_delete_post', 'cic_contact_deleting' );" ) && false !== strpos( $ctDel, "'ci_contact' !== get_post_type( \$id )" ) && before( $ctDel, "\$GLOBALS['cic_contact_erasing']", "cic_log( 'contact_erased', \$id, '' )" ) && false !== strpos( $ctDel, "cic_log( 'contact_deleted', \$id, cic_ptitle( \$id ) )" ) );
	// readers and the writer
	$ctSave = fn_body( $ctFile, 'cic_contact_save_fields' );
	check( 'contacts: saving the Organization applies the past-Organizations rule', false !== strpos( $ctSave, 'cic_contact_past(' ) && false !== strpos( $ctSave, "'cic_contact_past_orgs'" ) );
	check( 'contacts: saving never deletes the post', false === strpos( $ctSave, 'wp_delete_post' ) && false === strpos( $ctSrc, 'wp_delete_post' ) );
	$ctVal = fn_body( $ctFile, 'cic_contact_validate' );
	check( 'contacts: the duplicate-email check includes the trash, so restoring can\'t make two', false !== strpos( fn_body( $ctFile, 'cic_contact_validate' ), 'cic_contact_by_email( $email, $cid, true )' ) && false !== strpos( fn_body( $ctFile, 'cic_contact_by_email' ), 'bool $trashed' ) && false !== strpos( fn_body( $ctFile, 'cic_contact_by_email' ), '$trashed ? [ \'auto-draft\' ]' ) );
	check( 'contacts: deleting or erasing a Contact drops its ID from the told list', false !== strpos( fn_body( $ctFile, 'cic_contact_deleting' ), "'cic_contact_told'" ) && before( fn_body( $ctFile, 'cic_contact_deleting' ), "'cic_contact_told'", "\$GLOBALS['cic_contact_erasing']" ) );
	check( 'contacts: the context checks refuse a student\'s email, another Contact\'s and an Organization that isn\'t one', false !== strpos( $ctVal, 'cic_contact_is_student_user(' ) && false !== strpos( $ctVal, 'cic_contact_by_email(' ) && false !== strpos( $ctVal, "'ci_org' !== get_post_type(" ) && false !== strpos( $ctVal, 'belongs to a student account. Current students can’t be Contacts.' ) && false !== strpos( $ctVal, 'Email: the Contact ' ) && false !== strpos( $ctVal, 'Organization: choose one from the list.' ) );
	$ctStu = fn_body( $ctFile, 'cic_contact_is_student_user' );
	check( 'contacts: a student account is a student, or pending having asked for student', false !== strpos( $ctStu, '$k = cic_user_kind( $u );' ) && false !== strpos( $ctStu, "'student' === \$k" ) && false !== strpos( $ctStu, "'cic_req_role'" ) && false !== strpos( $ctStu, "'pending'" ) );
	check( 'contacts: finding a Contact by email uses the email key and skips the trash', false !== strpos( fn_body( $ctFile, 'cic_contact_by_email' ), 'cic_contact_email_key(' ) && false !== strpos( fn_body( $ctFile, 'cic_contact_by_email' ), "'trash'" ) );
	check( 'contacts: cic_contact_get answers only for a ci_contact', false !== strpos( fn_body( $ctFile, 'cic_contact_get' ), "'ci_contact' !== " ) );
	foreach ( [ 'id', 'name', 'email', 'phone', 'linkedin', 'title', 'org', 'past_orgs', 'class_year', 'degree', 'address', 'tags', 'user', 'connected', 'kept', 'maybe', 'not', 'invite' ] as $ck ) {
		check( "contacts: cic_contact_get gives $ck", false !== strpos( fn_body( $ctFile, 'cic_contact_get' ), "'$ck'" ) );
	}
}
// ---------- Relationships: the Contacts screens ----------
$caFile = "$core/relationships/contacts-admin.php";
$caSrc  = (string) @file_get_contents( $caFile );
check( 'contacts screens: inc/relationships/contacts-admin.php exists', '' !== $caSrc );
if ( '' !== $caSrc ) {
	$caSave = fn_body( $caFile, 'cic_contact_box_save' );
	check( 'contacts screens: the box save checks the nonce, edit_post, autosave and revisions before writing', before( $caSave, "'cic_contact_nonce'", 'cic_contact_save_fields(' ) && before( $caSave, "'cic_contact_save'", 'cic_contact_save_fields(' ) && before( $caSave, "current_user_can( 'edit_post'", 'cic_contact_save_fields(' ) && before( $caSave, 'DOING_AUTOSAVE', 'cic_contact_save_fields(' ) && false !== strpos( $caSave, 'wp_is_post_revision(' ) );
	check( 'contacts screens: a connected Contact locks the fields its account supplies (cic_contact_locked), otherwise nothing', false !== strpos( $caSave, 'cic_contact_locked( $post_id )' ) && false !== strpos( fn_body( "$core/relationships/connect.php", 'cic_contact_locked' ), "'cic_contact_user'" ) && before( $caSave, 'cic_contact_clean(', 'cic_contact_validate(' ) );
	check( 'contacts screens: errors save nothing from the box and flash them joined by a space', before( $caSave, 'cic_flash( false', 'cic_contact_save_fields(' ) && false !== strpos( $caSave, "implode( ' '," ) && false !== strpos( $caSave, "do_action( 'cic_contact_saved', \$post_id )" ) );
	check( 'contacts screens: the hooks are on', false !== strpos( $caSrc, "add_action( 'save_post_ci_contact', 'cic_contact_box_save', 10 );" ) && false !== strpos( $caSrc, "add_action( 'add_meta_boxes_ci_contact', 'cic_contact_boxes' );" ) && false !== strpos( $caSrc, "add_filter( 'wp_insert_post_data', 'cic_contact_keep_title', 10, 2 );" ) && false !== strpos( $caSrc, "add_action( 'admin_notices', 'cic_contact_told_notice' );" ) );
	check( 'contacts screens: the Account box offers the action Task 3 hooks', false !== strpos( fn_body( $caFile, 'cic_contact_account_box' ), "do_action( 'cic_contact_account_box_after', \$post )" ) );
	check( 'contacts screens: the told notice is on the Contacts list for people with Manage relationships only', false !== strpos( fn_body( $caFile, 'cic_contact_told_notice' ), "'edit-ci_contact'" ) && false !== strpos( fn_body( $caFile, 'cic_contact_told_notice' ), 'cic_rel_can()' ) && false !== strpos( fn_body( $caFile, 'cic_contact_told_notice' ), 'cic_contact_told_seen' ) );
	check( 'contacts screens: the told notice prints nothing when none of the listed Contacts still exist', false !== strpos( fn_body( $caFile, 'cic_contact_told_notice' ), 'ob_start()' ) && false !== strpos( fn_body( $caFile, 'cic_contact_told_notice' ), 'if ( ! $items )' ) );
	check( 'privacy: the wipe description names Contacts', false !== strpos( file_get_contents( __DIR__ . '/../careers-industry-core/inc/privacy.php' ), 'the partner and alumni lists, Contacts and their Tags, the policy pages' ) );
	check( 'contacts screens: the title of a connected Contact is kept', false !== strpos( fn_body( $caFile, 'cic_contact_keep_title' ), "'cic_contact_user'" ) );
	$caRaw = [];
	foreach ( preg_split( '/\R/', $caSrc ) as $caLn => $caL ) {
		if ( preg_match( '/\becho\s+\$|\bprint\s+\$|<\?=/', $caL ) ) {
			$caRaw[] = $caLn + 1;
		}
	}
	check( 'contacts screens: no echo of a raw variable (lines ' . implode( ',', $caRaw ) . ')', ! $caRaw );
	check( 'contacts screens: every echo that holds a variable has an escaper on it', 0 === count( array_filter( preg_split( '/\R/', $caSrc ), fn( $l ) => preg_match( '/^\s*echo\s.*\$/', $l ) && ! preg_match( '/esc_html\(|esc_attr\(|esc_url\(|wp_kses/', $l ) && false === strpos( $l, 'phpcs:ignore' ) ) ) );
}
// ---------- Relationships: connecting a Contact and an account ----------
$cnFile = "$core/relationships/connect.php";
$cnSrc  = (string) @file_get_contents( $cnFile );
check( 'connect: inc/relationships/connect.php exists', '' !== $cnSrc );
if ( '' !== $cnSrc ) {
	lift( $cnFile, 'cic_contact_differs' );
	lift( $cnFile, 'cic_contact_is_near' );
	// what differs: staff's non-empty values the account has differently
	check( 'connect: only a differing name is kept (the email differs only in case, the phone is empty on staff\'s side)', [ 'name' => [ 'staff' => 'Ada L', 'account' => 'Ada Lovelace' ] ] === cic_contact_differs( [ 'name' => 'Ada L', 'email' => 'ada@x.com', 'phone' => '' ], [ 'name' => 'Ada Lovelace', 'email' => 'ADA@x.com', 'phone' => '555' ] ) );
	check( 'connect: an empty staff value never differs', [] === cic_contact_differs( [ 'title' => '', 'phone' => '  ' ], [ 'title' => 'Director', 'phone' => '555' ] ) );
	check( 'connect: a field the account doesn\'t supply never differs', [] === cic_contact_differs( [ 'class_year' => '2010', 'org' => '12' ], [ 'name' => 'Ada' ] ) );
	check( 'connect: values are compared trimmed', [] === cic_contact_differs( [ 'phone' => ' 555 ' ], [ 'phone' => '555' ] ) );
	// the near-match rule
	$cnNear = fn( $cn, $ce, $an, $ae ) => cic_contact_is_near( [ 'name' => $cn, 'email' => $ce ], [ 'name' => $an, 'email' => $ae ] );
	check( 'connect: dots and a +tag in the local part, different domains, are near', $cnNear( 'Ada', 'a.da+cic@gmail.com', 'Bob', 'ada@illinois.edu' ) );
	check( 'connect: the same name with different emails is near', $cnNear( 'Ada  Lovelace', 'ada@x.com', ' ada lovelace', 'bob@y.com' ) );
	check( 'connect: emails within two edits are near', $cnNear( 'A', 'ada@exmaple.com', 'B', 'ada@example.com' ) );
	check( 'connect: different names and emails are not near', ! $cnNear( 'Bob', 'bob@x.com', 'Ada', 'ada@y.com' ) );
	check( 'connect: equal emails are not near (that is the exact match)', ! $cnNear( 'Ada', 'Ada@X.com ', 'Ada', 'ada@x.com' ) );
	check( 'connect: empty names don\'t count as equal', ! $cnNear( '', 'bob@x.com', ' ', 'ada@y.com' ) );
	check( 'connect: the same local part after dots and a +tag on the same domain is near', $cnNear( 'A', 'ada.l@gmail.com', 'B', 'adal+work@gmail.com' ) );
	// connecting
	$cnConn = fn_body( $cnFile, 'cic_contact_connect' );
	check( 'connect: connecting asks cic_contact_can_connect before any write', before( $cnConn, 'cic_contact_can_connect(', 'update_post_meta(' ) && before( $cnConn, 'cic_contact_can_connect(', 'cic_contact_copy(' ) && before( $cnConn, 'cic_contact_can_connect(', 'cic_log(' ) );
	check( 'connect: connecting never deletes a Contact or a kept value', false === strpos( $cnConn, 'wp_delete_post' ) && ! preg_match( "/delete_post_meta\(\s*\\\$cid,\s*'cic_contact_kept'/", $cnSrc ) && false === strpos( $cnSrc, 'wp_delete_post' ) );
	check( 'connect: connecting appends to the kept values, sets the account and logs contact_connected with the actor', false !== strpos( $cnConn, 'cic_contact_differs(' ) && false !== strpos( $cnConn, "'cic_contact_kept'" ) && false !== strpos( $cnConn, "'cic_contact_user'" ) && false !== strpos( $cnConn, "'cic_contact_connected'" ) && false !== strpos( $cnConn, "delete_post_meta( \$cid, 'cic_contact_maybe' )" ) && false !== strpos( $cnConn, "cic_log( 'contact_connected', \$cid," ) && false !== strpos( $cnConn, ', $by )' ) );
	$cnCan = fn_body( $cnFile, 'cic_contact_can_connect' );
	check( 'connect: eligibility refuses students and Administrators', false !== strpos( $cnCan, 'cic_contact_is_student_user(' ) && false !== strpos( $cnCan, "'manage_options'" ) && false !== strpos( $cnCan, "cic_user_status( \$u )" ) );
	foreach ( [ 'Students can’t be connected to a Contact.', 'That account is already connected to the Contact ', 'This Contact is already connected to an account.', 'That account isn’t approved yet.' ] as $cnMsg ) {
		check( "connect: eligibility can refuse with \"$cnMsg\"", false !== strpos( $cnCan, $cnMsg ) );
	}
	// matching
	foreach ( [ "add_action( 'set_user_role', 'cic_contact_role_set' );", "add_action( 'profile_update', 'cic_contact_profile_updated', 10, 2 );", "add_action( 'updated_user_meta', 'cic_contact_meta_changed', 10, 3 );", "add_action( 'added_user_meta', 'cic_contact_meta_changed', 10, 3 );", "add_action( 'cic_contact_saved', 'cic_contact_match_contact' );", "add_action( 'deleted_user', 'cic_contact_user_deleted' );", "add_action( 'admin_post_cic_contact_connect', 'cic_contact_connect_post' );", "add_action( 'admin_post_cic_contact_not', 'cic_contact_not_post' );", "add_action( 'admin_post_cic_contact_told_seen', 'cic_contact_told_seen_post' );" ] as $cnHook ) {
		check( "connect: $cnHook", false !== strpos( $cnSrc, $cnHook ) );
	}
	check( 'connect: a role change matches the account (or syncs a connected one)', false !== strpos( fn_body( $cnFile, 'cic_contact_role_set' ), 'cic_contact_match_account(' ) && false !== strpos( fn_body( $cnFile, 'cic_contact_role_set' ), 'cic_contact_sync(' ) );
	check( 'connect: a profile update matches only when the email changed', before( fn_body( $cnFile, 'cic_contact_profile_updated' ), 'user_email', 'cic_contact_match_account(' ) );
	$cnMA = fn_body( $cnFile, 'cic_contact_match_account' );
	check( 'connect: matching an account tries the invitation, then the exact email, then near', in_order( strpos( $cnMA, 'cic_contact_for_invite(' ), strpos( $cnMA, "'invitation'" ), strpos( $cnMA, 'cic_contact_by_email(' ), strpos( $cnMA, "'email'" ), strpos( $cnMA, 'cic_contact_is_near(' ) ) );
	// invite from a Contact
	$cnInv = fn_body( $cnFile, 'cic_contact_invite_post' );
	check( 'connect: the invite handler is hooked and checks the nonce, then the permission, before cic_invite_send', false !== strpos( $cnSrc, "add_action( 'admin_post_cic_contact_invite', 'cic_contact_invite_post' );" ) && in_order( strpos( $cnInv, "check_admin_referer( 'cic_contact_invite_'" ), strpos( $cnInv, "current_user_can( 'edit_post'" ), strpos( $cnInv, 'cic_invite_send(' ) ) );
	check( 'connect: the invite role is one of alumni, employer or community', false !== strpos( $cnInv, "[ 'alumni', 'employer', 'community' ]" ) );
	check( 'connect: the invite handler refuses a Contact or an email that has an account, and stores and logs the invitation', false !== strpos( $cnInv, "get_user_by( 'email'" ) && false !== strpos( $cnInv, "'cic_contact_invite'" ) && false !== strpos( $cnInv, "'contact_invited'" ) && before( $cnInv, "get_user_by( 'email'", 'cic_invite_send(' ) );
	check( 'connect: cic_contact_for_invite reads the invites table by user_id', false !== strpos( fn_body( $cnFile, 'cic_contact_for_invite' ), "cic_acct_tables()['invites']" ) && false !== strpos( fn_body( $cnFile, 'cic_contact_for_invite' ), "'cic_contact_invite'" ) );
	$cnForm = fn_body( "$core/relationships/contacts-admin.php", 'cic_contact_invite_form' );
	check( 'contacts admin: the invite form is on the Account box with the three roles, "Invite to sign up" and the has-an-account line', false !== strpos( $cnForm, 'Invite to sign up' ) && false !== strpos( $cnForm, 'has an account.' ) && false !== strpos( $cnForm, "'cic_contact_invite_'" ) && false !== strpos( file_get_contents( "$core/relationships/contacts-admin.php" ), "add_action( 'cic_contact_account_box_after', 'cic_contact_invite_form' );" ) );
	check( 'connect: an automatic email connection tells staff', false !== strpos( $cnMA, 'cic_contact_tell(' ) && false !== strpos( fn_body( $cnFile, 'cic_contact_match_contact' ), 'cic_contact_tell(' ) && false !== strpos( fn_body( $cnFile, 'cic_contact_tell' ), "'cic_contact_told'" ) );
	check( 'connect: a near match skips the accounts staff said aren\'t this person', false !== strpos( fn_body( $cnFile, 'cic_contact_add_maybe' ), "['not']" ) );
	$cnMeta = fn_body( $cnFile, 'cic_contact_meta_changed' );
	foreach ( [ 'cic_title', 'cic_profile', 'cic_org', 'cic_alum_year', 'cic_alum_program' ] as $cnK ) {
		check( "connect: a change to $cnK syncs the connected Contact", false !== strpos( $cnMeta, "'$cnK'" ) );
	}
	check( 'connect: the sync writes the title through the keep-title bypass', in_order( strpos( fn_body( $cnFile, 'cic_contact_copy' ), "\$GLOBALS['cic_contact_syncing'] = true;" ), strpos( fn_body( $cnFile, 'cic_contact_copy' ), 'wp_update_post(' ), strpos( fn_body( $cnFile, 'cic_contact_copy' ), "unset( \$GLOBALS['cic_contact_syncing'] );" ) ) && false !== strpos( fn_body( $caFile, 'cic_contact_keep_title' ), "\$GLOBALS['cic_contact_syncing']" ) );
	$cnDel = fn_body( $cnFile, 'cic_contact_disconnect' );
	check( 'connect: deleting an account keeps its Contact and takes away the connection', false !== strpos( fn_body( $cnFile, 'cic_contact_user_deleted' ), 'cic_contact_disconnect(' ) && false === strpos( $cnDel, 'wp_delete_post' ) && false !== strpos( $cnDel, "'cic_contact_user'" ) && false !== strpos( $cnDel, "'cic_contact_connected'" ) && false === strpos( $cnDel, 'cic_log(' ) );
	// the trash: a trashed Contact still holds its account (restoring it must not give the account two Contacts)
	$cnAny = fn_body( $cnFile, 'cic_contact_ids_for_user' );
	check( 'connect: the Contacts holding an account are found in every status, the trash included', false !== strpos( $cnAny, "'post_status' => array_keys( get_post_stati() )" ) && false !== strpos( $cnAny, "'cic_contact_user'" ) );
	check( 'connect: disconnecting reaches trashed Contacts too', false !== strpos( $cnDel, 'cic_contact_ids_for_user(' ) && false === strpos( $cnDel, 'cic_contact_for_user(' ) );
	check( 'connect: eligibility refuses an account a trashed Contact holds', false !== strpos( $cnCan, 'cic_contact_ids_for_user(' ) && false === strpos( $cnCan, 'cic_contact_for_user(' ) );
	check( 'connect: matching skips an account a trashed Contact holds', false !== strpos( $cnMA, 'cic_contact_ids_for_user( $uid )' ) && false === strpos( $cnMA, 'cic_contact_for_user(' ) );
	// an account that becomes an Administrator is disconnected
	$cnRole = fn_body( $cnFile, 'cic_contact_role_set' );
	check( 'connect: a role change that makes the account an Administrator disconnects it, before any sync or match', in_order( strpos( $cnRole, "user_can( \$uid, 'manage_options' )" ), strpos( $cnRole, 'cic_contact_disconnect( $uid )' ), strpos( $cnRole, 'cic_contact_sync(' ) ) );
	// a removed value syncs
	check( 'connect: deleting one of the synced user meta keys syncs the Contact', false !== strpos( $cnSrc, "add_action( 'deleted_user_meta', 'cic_contact_meta_changed', 10, 3 );" ) );
	check( 'connect: a deleted account is disconnected on delete_user, before its meta goes (so the emptied values never sync)', false !== strpos( $cnSrc, "add_action( 'delete_user', 'cic_contact_user_deleted' );" ) );
	// the handlers
	foreach ( [ 'cic_contact_connect_post' => "'cic_contact_connect_' . \$cid", 'cic_contact_not_post' => "'cic_contact_not_' . \$cid" ] as $cnH => $cnN ) {
		$cnB = fn_body( $cnFile, $cnH );
		check( "connect: $cnH checks its nonce and edit_post first", in_order( strpos( $cnB, "check_admin_referer( $cnN )" ), strpos( $cnB, "current_user_can( 'edit_post', \$cid )" ), strpos( $cnB, 'cic_flash(' ), strpos( $cnB, 'cic_flash_back()' ) ) );
	}
	check( 'connect: the Connect handler checks before it connects, as staff (confirmed)', in_order( strpos( fn_body( $cnFile, 'cic_contact_connect_post' ), 'check_admin_referer(' ), strpos( fn_body( $cnFile, 'cic_contact_connect_post' ), "cic_contact_connect( \$cid, \$uid, 'confirmed', get_current_user_id() )" ) ) );
	$cnT = fn_body( $cnFile, 'cic_contact_told_seen_post' );
	check( 'connect: Got it checks its nonce and Manage relationships, then clears the told list', in_order( strpos( $cnT, "check_admin_referer( 'cic_contact_told' )" ), strpos( $cnT, 'cic_rel_can()' ), strpos( $cnT, "delete_option( 'cic_contact_told' )" ), strpos( $cnT, 'cic_flash_back()' ) ) );
	// the screens use the fields the account supplies
	check( 'connect: the locked fields are the ones the account supplies', false !== strpos( fn_body( $cnFile, 'cic_contact_locked' ), 'cic_contact_account_values(' ) && false !== strpos( fn_body( $caFile, 'cic_contact_box_save' ), 'cic_contact_locked( $post_id )' ) && false !== strpos( fn_body( $caFile, 'cic_contact_box' ), 'cic_contact_locked(' ) );
	$cnAV = fn_body( $cnFile, 'cic_contact_account_values' );
	check( 'connect: the account supplies org only when it has one, and class year and degree only for alumni', false !== strpos( $cnAV, 'cic_user_org(' ) && false !== strpos( $cnAV, "'alumni' === cic_user_kind( \$u )" ) && false !== strpos( $cnAV, "'cic_alum_year'" ) && false !== strpos( $cnAV, "'cic_alum_program'" ) && false !== strpos( $cnAV, "'cic_title'" ) && false !== strpos( $cnAV, "cic_profile( \$u->ID )['phone']" ) );
	// the near-match list on the Account box
	$cnML = fn_body( $caFile, 'cic_contact_maybe_list' );
	check( 'contacts screens: the Account box lists near matches with Connect and Not this person', false !== strpos( $caSrc, "add_action( 'cic_contact_account_box_after', 'cic_contact_maybe_list' );" ) && false !== strpos( $cnML, "'cic_contact_connect_' . " ) && false !== strpos( $cnML, "'cic_contact_not_' . " ) && false !== strpos( $cnML, '>Connect<' ) && false !== strpos( $cnML, '>Not this person<' ) );
	check( 'contacts screens: a connected Contact\'s edit screen has no Name input', false !== strpos( fn_body( $caFile, 'cic_contact_boxes' ), "remove_post_type_support( 'ci_contact', 'title' )" ) && before( fn_body( $caFile, 'cic_contact_boxes' ), "'cic_contact_user'", 'remove_post_type_support(' ) );
}
// The Organization select keeps a stored Organization that is now in the trash, and the save accepts it unchanged
$cnBox = fn_body( $caFile, 'cic_contact_box' );
check( 'contacts screens: a stored Organization in the trash stays in the select, chosen, marked "(in the trash)"', false !== strpos( $cnBox, "'trash' === get_post_status(" ) && false !== strpos( $cnBox, ' (in the trash)' ) );
check( 'contacts: the context checks accept the stored Organization even when it is in the trash', false !== strpos( fn_body( $ctFile, 'cic_contact_validate' ), "(int) get_post_meta( \$cid, 'cic_contact_org', true )" ) );
$caMenu = (string) file_get_contents( "$core/admin-menu.php" );
check( 'contacts screens: the menu order has Contacts then Tags after Accounts and Relationships', (bool) preg_match( "/'cic-accounts', 'cic-relationships', 'edit\.php\?post_type=ci_contact', 'edit-tags\.php\?taxonomy=ci_contact_tag&post_type=ci_contact', 'cic-advising'/", $caMenu ) );
check( 'contacts screens: Tags is a submenu under Collections for Manage relationships', false !== strpos( $caMenu, "'cic_manage_relationships', 'edit-tags.php?taxonomy=ci_contact_tag&post_type=ci_contact'" ) );
check( 'contacts screens: the Tags screen opens the Collections menu', false !== strpos( $caMenu, "'ci_contact_tag'" ) );
// No Contact data in the site's data, the REST routes, the directory, the Alumni page or emails
$ctNoLeak = [];
foreach ( [ 'site-data.php', 'accounts/rest.php', 'accounts/directory.php', 'accounts/alumni.php', 'emails.php' ] as $cf ) {
	$cs = (string) file_get_contents( "$core/$cf" );
	if ( false !== strpos( $cs, 'cic_contact' ) || false !== strpos( $cs, 'ci_contact' ) ) $ctNoLeak[] = $cf;
}
check( 'contacts: no Contact in the site data, REST, directory, Alumni or email files (' . implode( ', ', $ctNoLeak ) . ')', ! $ctNoLeak );
$GLOBALS['__admins'] = [];

// ---------- Relationships: touchpoints and notes ----------
$tpFile = "$core/relationships/touchpoints.php";
$tpSrc  = (string) @file_get_contents( $tpFile );
check( 'touchpoints: inc/relationships/touchpoints.php exists', '' !== $tpSrc );
if ( '' !== $tpSrc ) {
	if ( ! defined( 'CIC_TP_KINDS' ) && preg_match( '/^const CIC_TP_KINDS = (\[.*?\]);/ms', $tpSrc, $tpk ) ) {
		define( 'CIC_TP_KINDS', eval( 'return ' . $tpk[1] . ';' ) );
	}
	check( 'touchpoints: CIC_TP_KINDS is the 16 kinds in order, Email first', defined( 'CIC_TP_KINDS' ) && [ 'email' => 'Email', 'call' => 'Call', 'meeting' => 'Meeting', 'studio_visit' => 'Studio visit', 'campus_visit' => 'Campus visit', 'portfolio_review' => 'Portfolio review', 'career_fair' => 'Career fair', 'guest_critique' => 'Guest critique', 'guest_lecture' => 'Guest lecture', 'mentoring' => 'Mentoring', 'sponsored_project' => 'Sponsored project', 'community_project' => 'Community project', 'event' => 'Event', 'gift' => 'Gift or donation', 'thank_you' => 'Thank-you', 'other' => 'Other' ] === CIC_TP_KINDS );
	lift( $tpFile, 'cic_tp_text' );
	lift( $tpFile, 'cic_tp_clean' );
	lift( $tpFile, 'cic_note_clean' );
	if ( ! function_exists( 'wp_check_invalid_utf8' ) ) {
		function wp_check_invalid_utf8( $s, $strip = false ) { return mb_check_encoding( (string) $s, 'UTF-8' ) ? (string) $s : ( $strip ? (string) @iconv( 'UTF-8', 'UTF-8//IGNORE', (string) $s ) : '' ); } // a stand-in: WordPress's drops invalid bytes with $strip
	}
	// the text is kept as written: nothing but trimming, line endings, invalid UTF-8 and the length cut
	$tpBody = fn_body( $tpFile, 'cic_tp_text' ) . fn_body( $tpFile, 'cic_tp_clean' ) . fn_body( $tpFile, 'cic_note_clean' );
	check( 'touchpoints: the cleaners take nothing out of the text (no sanitize_*_field, kses or tag stripping)', '' !== $tpBody && ! array_filter( [ 'sanitize_text', 'sanitize_textarea', 'strip_tags', 'wp_strip_all_tags', 'wp_kses', 'esc_' ], fn( $f ) => false !== strpos( $tpBody, $f ) ) && false !== strpos( fn_body( $tpFile, 'cic_tp_text' ), 'wp_check_invalid_utf8( $text, true )' ) );
	foreach ( [ 'Budget under <5k, call back', 'Emailed Dana <dana@acme.com>', 'a%20b', '<b>x</b>', 'AT&T &amp; co' ] as $tpRaw ) {
		[ $tpF, $tpE ] = cic_tp_clean( [ 'kind' => 'email', 'summary' => $tpRaw ], '2026-12-07' );
		[ $tpN, $tpNE ] = cic_note_clean( [ 'text' => $tpRaw ] );
		check( "touchpoints: \"$tpRaw\" is kept exactly, as a summary and as a note", $tpRaw === $tpF['summary'] && [] === $tpE && $tpRaw === $tpN['text'] && [] === $tpNE );
	}
	check( 'touchpoints: CRLF and CR line endings become LF', "a\nb\nc" === cic_tp_clean( [ 'kind' => 'email', 'summary' => "a\r\nb\rc" ], '2026-12-07' )[0]['summary'] && "a\nb" === cic_note_clean( [ 'text' => "a\r\nb" ] )[0]['text'] );
	check( 'touchpoints: invalid UTF-8 is dropped, the rest kept', 'ab' === cic_tp_text( "a\xC3b", 100 ) );
	check( 'touchpoints: whitespace only is still refused, markup only is not', [ 'text' => 'Write the note first.' ] === cic_note_clean( [ 'text' => "  \r\n\t" ] )[1] && [] === cic_note_clean( [ 'text' => '<img src=x>' ] )[1] );
	$tpLate = 'Date: use a date no later than today.';
	$tpReal = 'Date: use a real date.';
	[ $tpF, $tpE ] = cic_tp_clean( [ 'date' => '', 'kind' => 'email', 'summary' => ' Hi ' ], '2026-12-07' );
	check( 'touchpoints: an empty date is today, the summary is trimmed, and there are no errors', [ 'date' => '2026-12-07', 'kind' => 'email', 'summary' => 'Hi' ] === $tpF && [] === $tpE );
	[ $tpF, $tpE ] = cic_tp_clean( [ 'date' => '2026-12-07', 'kind' => 'call', 'summary' => 'x' ], '2026-12-07' );
	check( 'touchpoints: today is allowed', '2026-12-07' === $tpF['date'] && [] === $tpE );
	foreach ( [ [ '2026-12-08', $tpLate ], [ '2026-02-30', $tpReal ], [ '12/01/2026', $tpReal ], [ '1949-12-31', $tpReal ], [ '1950-01-01', null ] ] as [ $td, $tw ] ) {
		[ , $tpE ] = cic_tp_clean( [ 'date' => $td, 'kind' => 'email', 'summary' => 'x' ], '2026-12-07' );
		check( "touchpoints: the date \"$td\" gives " . ( $tw ?? 'no error' ), ( $tw ?? null ) === ( $tpE['date'] ?? null ) );
	}
	[ , $tpE ] = cic_tp_clean( [ 'date' => '', 'kind' => 'nope', 'summary' => 'x' ], '2026-12-07' );
	check( 'touchpoints: an unknown kind gives the Type text', [ 'kind' => 'Type: choose one from the list.' ] === $tpE );
	[ , $tpE ] = cic_tp_clean( [ 'date' => '', 'kind' => 'email', 'summary' => '  ' ], '2026-12-07' );
	check( 'touchpoints: an empty summary gives "Add a line about what happened."', [ 'summary' => 'Add a line about what happened.' ] === $tpE );
	[ $tpF, $tpE ] = cic_tp_clean( [ 'date' => '', 'kind' => 'email', 'summary' => str_repeat( 'a', 2500 ) ], '2026-12-07' );
	check( 'touchpoints: a 2,500-character summary is cut to 2,000, with no error', 2000 === mb_strlen( $tpF['summary'] ) && [] === $tpE );
	[ $tpF, $tpE ] = cic_tp_clean( [], '2026-12-07' );
	check( 'touchpoints: nothing given gives the kind and summary errors and no PHP notice', [ 'kind', 'summary' ] === array_keys( $tpE ) && [ 'date', 'kind', 'summary' ] === array_keys( $tpF ) );
	[ $tpF, $tpE ] = cic_note_clean( [ 'text' => '  ' ] );
	check( 'notes: an empty note gives "Write the note first."', [ 'text' => 'Write the note first.' ] === $tpE );
	[ $tpF, $tpE ] = cic_note_clean( [ 'text' => str_repeat( 'b', 6000 ) ] );
	check( 'notes: 6,000 characters are cut to 5,000, with no error', 5000 === mb_strlen( $tpF['text'] ) && [] === $tpE );
	[ $tpF, $tpE ] = cic_note_clean( [ 'text' => " Line one\nLine two " ] );
	check( 'notes: a note keeps its line breaks and is trimmed', [ 'text' => "Line one\nLine two" ] === $tpF && [] === $tpE );
	// the post types
	$tpReg = fn_body( $tpFile, 'cic_tp_register' );
	foreach ( [ 'ci_touchpoint' => [ "[ 'cic_touchpoint', 'cic_touchpoints' ]", 'Touchpoints', 'Touchpoint' ], 'ci_rel_note' => [ "[ 'cic_rel_note', 'cic_rel_notes' ]", 'Notes', 'Note' ] ] as $tpT => [ $tpCt, $tpPl, $tpSg ] ) {
		$tpPt = preg_replace( "/\s+/", " ", block( $tpReg, "register_post_type(\n\t\t'$tpT'", "(" ) );
		foreach ( [ "'public' => false", "'publicly_queryable' => false", "'exclude_from_search' => true", "'show_in_rest' => false", "'show_in_nav_menus' => false", "'has_archive' => false", "'rewrite' => false", "'query_var' => false", "'show_ui' => false", "'show_in_menu' => false", "'supports' => [ 'editor', 'author' ]", "'delete_with_user' => false", "'can_export' => false", "'map_meta_cap' => true", "'capability_type' => $tpCt", "'name' => '$tpPl'", "'singular_name' => '$tpSg'", "'capabilities' => \$caps" ] as $tpNeed ) {
			check( "touchpoints: $tpT is registered with $tpNeed", false !== strpos( preg_replace( '/ +/', ' ', $tpPt ), $tpNeed ) );
		}
	}
	check( 'touchpoints: every primitive capability of both post types is cic_manage_relationships', 12 === count( array_filter( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts', 'read' ], fn( $c ) => false !== strpos( $tpReg, "'$c'" ) ) ) && false !== strpos( $tpReg, "= 'cic_manage_relationships';" ) );
	check( 'touchpoints: the post types are registered on init', false !== strpos( $tpSrc, "add_action( 'init', 'cic_tp_register' );" ) );
	check( 'touchpoints: in touchpoints.php only the registration names cic_manage_relationships', substr_count( $tpSrc, 'cic_manage_relationships' ) === substr_count( $tpReg, 'cic_manage_relationships' ) );
	// deleting
	foreach ( [ 'cic_tp_delete' => [ 'ci_touchpoint', 'touchpoint_deleted' ], 'cic_note_delete' => [ 'ci_rel_note', 'note_deleted' ] ] as $tpFn => [ $tpT, $tpA ] ) {
		$tpB = fn_body( $tpFile, $tpFn );
		check( "touchpoints: $tpFn refuses anything not a $tpT, deletes for good, returns the 500 when that failed, and only then logs $tpA as \$by", in_order( strpos( $tpB, "'$tpT' !== get_post_type(" ), strpos( $tpB, 'if ( ! wp_delete_post( $id, true ) ) {' ), strpos( $tpB, 'return cic_tp_not_deleted();' ), strpos( $tpB, "cic_log( '$tpA'," ) ) && false !== strpos( $tpB, ', $by )' ) );
	}
	lift( $tpFile, 'cic_tp_not_deleted' );
	$tpNd = cic_tp_not_deleted();
	check( 'touchpoints: a failed delete is a 500 cic_rel_not_deleted that says to reload', 'cic_rel_not_deleted' === $tpNd->c && 'That couldn’t be deleted. Reload the page and try again.' === $tpNd->m && 500 === ( $tpNd->d['status'] ?? 0 ) );
	check( 'touchpoints: touchpoint_deleted\'s detail is the kind\'s label and the date', false !== strpos( fn_body( $tpFile, 'cic_tp_delete' ), ". ', ' ." ) && false !== strpos( fn_body( $tpFile, 'cic_tp_delete' ), 'CIC_TP_KINDS[' ) );
	check( 'touchpoints: note_deleted has no detail', false !== strpos( fn_body( $tpFile, 'cic_note_delete' ), "cic_log( 'note_deleted', \$subject, '', \$by )" ) );
	$tpDelFns = [ 'cic_tp_delete', 'cic_note_delete', 'cic_tp_erase_for_contact', 'cic_tp_contact_deleting' ];
	$tpDelIn  = array_sum( array_map( fn( $f ) => substr_count( fn_body( $tpFile, $f ), 'wp_delete_post' ), $tpDelFns ) );
	check( 'touchpoints: wp_delete_post is only in cic_tp_delete, cic_note_delete, cic_tp_erase_for_contact and cic_tp_contact_deleting', $tpDelIn >= 4 && substr_count( $tpSrc, 'wp_delete_post' ) === $tpDelIn );
	$tpIds = fn_body( $tpFile, 'cic_tp_ids_for_contact' );
	check( 'touchpoints: cic_tp_ids_for_contact finds touchpoints and notes by their contact meta in any status, and with $alone keeps those with no Organization', false !== strpos( $tpIds, "'ci_touchpoint' => 'cic_tp_'" ) && false !== strpos( $tpIds, "'ci_rel_note'   => 'cic_note_'" ) && false !== strpos( $tpIds, "\$prefix . 'contact'" ) && false !== strpos( $tpIds, 'get_post_stati()' ) && false !== strpos( $tpIds, "! \$alone || ! (int) get_post_meta( (int) \$id, \$prefix . 'org', true )" ) );
	$tpEr = fn_body( $tpFile, 'cic_tp_erase_for_contact' );
	check( 'touchpoints: the Erasure deletes every touchpoint and note of the Contact for good, those about an Organization too, and logs nothing', false !== strpos( $tpEr, 'cic_tp_ids_for_contact( $cid, false )' ) && false !== strpos( $tpEr, 'wp_delete_post( $id, true )' ) && false === strpos( $tpEr, 'cic_log(' ) );
	$tpCd = fn_body( $tpFile, 'cic_tp_contact_deleting' );
	check( 'touchpoints: deleting a Contact for good deletes its touchpoints and notes about it alone, not during an Erasure, and logs nothing', false !== strpos( $tpSrc, "add_action( 'before_delete_post', 'cic_tp_contact_deleting' );" ) && false !== strpos( $tpCd, "'ci_contact' !== get_post_type( \$id )" ) && false !== strpos( $tpCd, "'auto-draft' === get_post_status( \$id )" ) && in_order( strpos( $tpCd, "\$GLOBALS['cic_contact_erasing']" ), strpos( $tpCd, 'cic_tp_ids_for_contact( $id, true )' ), strpos( $tpCd, 'wp_delete_post( $tp, true )' ) ) && false === strpos( $tpCd, 'cic_log(' ) );
	// the rules that need WordPress, by their source
	$tpAb = fn_body( $tpFile, 'cic_tp_about' );
	check( 'touchpoints: cic_tp_about checks each record is a ci_org or ci_contact not in the Trash, and fills the Organization only with $fill', false !== strpos( $tpAb, "'ci_org'" ) && false !== strpos( $tpAb, "'ci_contact'" ) && false !== strpos( $tpAb, "'trash'" ) && false !== strpos( $tpAb, 'if ( $fill' ) && false !== strpos( $tpAb, 'cic_contact_get(' ) && false !== strpos( $tpAb, "'Choose an Organization or a Contact for this.'" ) && false !== strpos( $tpAb, "'cic_invalid'" ) );
	check( 'touchpoints: the last dates come from one query, not one per record', 1 === substr_count( fn_body( $tpFile, 'cic_tp_last_dates' ), '$wpdb->get_results(' ) && false !== strpos( fn_body( $tpFile, 'cic_tp_last_dates' ), 'MAX(' ) && false !== strpos( fn_body( $tpFile, 'cic_tp_last_dates' ), "'publish'" ) );
	foreach ( [ 'cic_tp_row' => [ 'id', 'date', 'kind', 'kindLabel', 'summary', 'org', 'orgName', 'contact', 'contactName', 'by' ], 'cic_note_row' => [ 'id', 'text', 'at', 'edited', 'org', 'contact', 'by' ] ] as $tpFn => $tpKeys ) {
		check( "touchpoints: $tpFn gives " . implode( ', ', $tpKeys ), ! array_filter( $tpKeys, fn( $k ) => false === strpos( fn_body( $tpFile, $tpFn ), "'$k'" ) ) );
	}
	check( 'touchpoints: a row names a gone author "A former staff member" and a gone record "a deleted …"', false !== strpos( $tpSrc, "'A former staff member'" ) && false !== strpos( $tpSrc, "'a deleted Organization'" ) && false !== strpos( $tpSrc, "'a deleted Contact'" ) );
	check( 'touchpoints: saving keeps the text as written (kses doesn\'t re-encode it) and puts the filters back', false !== strpos( $tpSrc, 'kses_remove_filters();' ) && false !== strpos( $tpSrc, 'kses_init_filters();' ) );
	foreach ( [ 'cic_tp_add', 'cic_note_add' ] as $tpFn ) {
		check( "touchpoints: $tpFn saves a published post", false !== strpos( fn_body( $tpFile, $tpFn ), "'post_status'  => 'publish'" ) );
	}
}
// the log
foreach ( [ 'touchpoint_deleted' => 'Touchpoint deleted', 'note_deleted' => 'Note deleted' ] as $tpA => $tpL ) {
	check( "touchpoints: $tpA is in CIC_LOG_ORG_ACTIONS and CIC_LOG_REL_ACTIONS", in_array( $tpA, $org_log, true ) && false !== strpos( (string) block( $core1, 'const CIC_LOG_ORG_ACTIONS', '[' ), "'$tpA'" ) && defined( 'CIC_LOG_REL_ACTIONS' ) && in_array( $tpA, CIC_LOG_REL_ACTIONS, true ) );
	check( "touchpoints: $tpA is labelled \"$tpL\"", $tpL === cic_log_label( $tpA ) );
	check( "touchpoints: the activity log's Filter list has $tpA", false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'$tpA'" ) );
}
// privacy and the wipe
$tpPriv = block( (string) file_get_contents( "$core/privacy.php" ), "cic-contacts'] =", '[' );
$tpExp  = block( $tpPriv, 'function ( $email, $u ) {', '{' );
$tpErs  = block( $tpPriv, 'function ( $email, $u, $must = false ) {', '{' );
check( 'touchpoints: the cic-contacts eraser erases the Contact\'s touchpoints and notes before the Contact', in_order( strpos( $tpErs, 'cic_tp_erase_for_contact( $p->ID )' ), strpos( $tpErs, 'wp_delete_post(' ) ) );
check( 'touchpoints: the cic-contacts exporter names neither post type nor their meta', '' !== $tpExp && false === strpos( $tpExp, 'ci_touchpoint' ) && false === strpos( $tpExp, 'ci_rel_note' ) && false === strpos( $tpExp, 'cic_tp_' ) && false === strpos( $tpExp, 'cic_note_' ) );
check( 'touchpoints: uninstalling removes touchpoints and notes', in_array( 'ci_touchpoint', $list( 'CIC_WIPE_POST_TYPES' ), true ) && in_array( 'ci_rel_note', $list( 'CIC_WIPE_POST_TYPES' ), true ) );
$tpNoLeak = [];
foreach ( [ 'site-data.php', 'accounts/rest.php', 'accounts/directory.php', 'accounts/alumni.php', 'emails.php' ] as $tf ) {
	$ts = (string) file_get_contents( "$core/$tf" );
	if ( false !== strpos( $ts, 'ci_touchpoint' ) || false !== strpos( $ts, 'ci_rel_note' ) ) $tpNoLeak[] = $tf;
}
check( 'touchpoints: no touchpoint or note in the site data, REST, directory, Alumni or email files (' . implode( ', ', $tpNoLeak ) . ')', ! $tpNoLeak );
$tpLoop = block( $relMain, "foreach ( [ 'core', 'relationship'", '[' );
check( 'touchpoints: the module loads touchpoints after connect and before admin', in_order( strpos( $tpLoop, "'connect'" ), strpos( $tpLoop, "'touchpoints'" ), strpos( $tpLoop, "'admin'" ) ) );

// ---------- Relationships: staff tasks ----------
$tkFile = "$core/relationships/tasks.php";
$tkSrc  = (string) @file_get_contents( $tkFile );
check( 'tasks: inc/relationships/tasks.php exists', '' !== $tkSrc );
if ( '' !== $tkSrc ) {
	foreach ( [ 'cic_task_clean', 'cic_task_clean_checklist', 'cic_task_clean_links', 'cic_task_next_due', 'cic_task_repeat_label', 'cic_task_ap_date', 'cic_task_due_line', 'cic_task_with_day' ] as $tkFn ) {
		lift( $tkFile, $tkFn );
	}
	// cleaning
	[ , $tkE ] = cic_task_clean( [], true );
	check( 'tasks: nothing given refuses the title with "Give the task a title."', [ 'title' => 'Give the task a title.' ] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'title' => '  Call Dana ', 'due' => '2026-02-30' ], true );
	check( 'tasks: a title is trimmed, and 2026-02-30 is refused with "Use a date such as 2026-12-07."', 'Call Dana' === $tkF['title'] && [ 'due' => 'Use a date such as 2026-12-07.' ] === $tkE );
	foreach ( [ [ '12/07/2026', false ], [ '1949-12-31', false ], [ '2101-01-01', false ], [ '1950-01-01', true ], [ '2100-12-31', true ], [ '', true ] ] as [ $tkD, $tkOk ] ) {
		[ $tkF, $tkE ] = cic_task_clean( [ 'title' => 'x', 'due' => $tkD ], true );
		check( "tasks: the due date \"$tkD\" is " . ( $tkOk ? 'taken' : 'refused' ), $tkOk ? ( [] === $tkE && $tkD === $tkF['due'] ) : isset( $tkE['due'] ) );
	}
	[ $tkF, $tkE ] = cic_task_clean( [ 'title' => str_repeat( 'a', 250 ) ], true );
	check( 'tasks: a 250-character title is cut to 200, with no error', 200 === mb_strlen( $tkF['title'] ) && [] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'title' => 'x', 'notes' => " Line one\r\nLine two <b>x</b> " . str_repeat( 'n', 6000 ) ], true );
	check( 'tasks: notes are kept as written, with line breaks, cut to 5,000', 0 === strpos( $tkF['notes'], "Line one\nLine two <b>x</b> " ) && 5000 === mb_strlen( $tkF['notes'] ) && [] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'title' => 'x' ], true );
	check( 'tasks: a new task with only a title has no due date, no notes, no repeat, no checklist and no links', [ 'title' => 'x', 'due' => '', 'notes' => '', 'repeat' => [], 'checklist' => [], 'links' => [] ] === $tkF && [] === $tkE );
	[ , $tkE ] = cic_task_clean( [ 'title' => 'x', 'repeat_unit' => 'week' ], true );
	check( 'tasks: a repeat with no due date is refused with "A repeating task needs a due date."', [ 'repeat' => 'A repeating task needs a due date.' ] === $tkE );
	foreach ( [ '0', '53', 'two' ] as $tkEv ) {
		[ , $tkE ] = cic_task_clean( [ 'title' => 'x', 'due' => '2026-12-07', 'repeat_unit' => 'week', 'repeat_every' => $tkEv ], true );
		check( "tasks: repeat_every \"$tkEv\" is refused with \"Repeat every 1 to 52 weeks or months.\"", [ 'repeat' => 'Repeat every 1 to 52 weeks or months.' ] === $tkE );
	}
	[ , $tkE ] = cic_task_clean( [ 'title' => 'x', 'due' => '2026-12-07', 'repeat_unit' => 'day' ], true );
	check( 'tasks: a unit that isn\'t week or month is refused with "Repeat every 1 to 52 weeks or months."', [ 'repeat' => 'Repeat every 1 to 52 weeks or months.' ] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'title' => 'x', 'due' => '2026-12-07', 'repeat_unit' => 'month', 'repeat_every' => '3' ], true );
	check( 'tasks: a repeat every 3 months is [ every 3, unit month, from due ] (from the due date by default)', [ 'every' => 3, 'unit' => 'month', 'from' => 'due' ] === $tkF['repeat'] && [] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'title' => 'x', 'due' => '2026-12-07', 'repeat_unit' => 'week', 'repeat_from' => 'done' ], true );
	check( 'tasks: a weekly repeat from when it\'s done is every 1 by default', [ 'every' => 1, 'unit' => 'week', 'from' => 'done' ] === $tkF['repeat'] && [] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'title' => 'x', 'repeat_unit' => '' ], true );
	check( 'tasks: repeat_unit \'\' is no repeat, and needs no due date', [] === $tkF['repeat'] && [] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'notes' => 'n' ], false );
	check( 'tasks: a change cleans only the keys given: notes alone have no title error and no other field', [ 'notes' => 'n' ] === $tkF && [] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'title' => ' ' ], false );
	check( 'tasks: a change that empties the title is refused', [ 'title' => 'Give the task a title.' ] === $tkE );
	[ $tkF, $tkE ] = cic_task_clean( [ 'due' => '' ], false );
	check( 'tasks: a change can clear the due date', [ 'due' => '' ] === $tkF && [] === $tkE );
	$tkBody = fn_body( $tkFile, 'cic_task_clean' );
	check( 'tasks: the cleaner takes nothing out of the text (cic_tp_text(), no sanitize_*_field, kses or tag stripping)', 2 === substr_count( $tkBody, 'cic_tp_text(' ) && ! array_filter( [ 'sanitize_text', 'sanitize_textarea', 'strip_tags', 'wp_strip_all_tags', 'wp_kses', 'esc_' ], fn( $f ) => false !== strpos( $tkBody, $f ) ) );
	// the next due date
	$tkW = fn( $every, $from = 'due' ) => [ 'every' => $every, 'unit' => 'week', 'from' => $from, 'day' => 1 ];
	$tkM = fn( $every, $day, $from = 'due' ) => [ 'every' => $every, 'unit' => 'month', 'from' => $from, 'day' => $day ];
	check( 'tasks: weekly from a due date a week ago is the next one after today', '2026-12-08' === cic_task_next_due( '2026-12-01', $tkW( 1 ), '2026-12-07', '2026-12-07' ) );
	check( 'tasks: every 2 weeks from 2026-11-16, today 2026-12-07, is 2026-12-14', '2026-12-14' === cic_task_next_due( '2026-11-16', $tkW( 2 ), '2026-12-07', '2026-12-07' ) );
	check( 'tasks: a due date today steps once, to next week', '2026-12-14' === cic_task_next_due( '2026-12-07', $tkW( 1 ), '2026-12-07', '2026-12-07' ) );
	check( 'tasks: weekly from when it\'s done steps from the day it was done', '2026-12-14' === cic_task_next_due( '2026-11-02', $tkW( 1, 'done' ), '2026-12-07', '2026-12-07' ) );
	check( 'tasks: monthly on day 31 from 2027-01-31 is 2027-02-28', '2027-02-28' === cic_task_next_due( '2027-01-31', $tkM( 1, 31 ), '2027-01-31', '2027-01-31' ) );
	check( 'tasks: then from 2027-02-28 (day 31) is 2027-03-31, not the 28th', '2027-03-31' === cic_task_next_due( '2027-02-28', $tkM( 1, 31 ), '2027-02-28', '2027-02-28' ) );
	check( 'tasks: and from 2027-03-31 is 2027-04-30', '2027-04-30' === cic_task_next_due( '2027-03-31', $tkM( 1, 31 ), '2027-03-31', '2027-03-31' ) );
	check( 'tasks: every 3 months from 2026-11-30 (day 30), today 2026-12-07, is 2027-02-28', '2027-02-28' === cic_task_next_due( '2026-11-30', $tkM( 3, 30 ), '2026-12-07', '2026-12-07' ) );
	check( 'tasks: monthly from Dec. 15 crosses the year to 2027-01-15', '2027-01-15' === cic_task_next_due( '2026-12-15', $tkM( 1, 15 ), '2026-12-07', '2026-12-07' ) );
	check( 'tasks: monthly from a due date months ago is the first one after today', '2026-12-10' === cic_task_next_due( '2026-03-10', $tkM( 1, 10 ), '2026-12-07', '2026-12-07' ) && '2027-01-05' === cic_task_next_due( '2026-03-05', $tkM( 1, 5 ), '2026-12-07', '2026-12-07' ) );
	$tkFar = cic_task_next_due( '1950-01-02', $tkW( 1 ), '2026-12-07', '2026-12-07' );
	check( 'tasks: a due date far in the past still gives a date after today, a week\'s step from it', '2026-12-07' < $tkFar && $tkFar <= '2026-12-14' && 0 === ( ( new DateTimeImmutable( '1950-01-02' ) )->diff( new DateTimeImmutable( $tkFar ) )->days % 7 ) );
	$tkFarM = cic_task_next_due( '1950-01-31', $tkM( 1, 31 ), '2026-12-07', '2026-12-07' );
	check( 'tasks: a monthly due date far in the past gives 2026-12-31', '2026-12-31' === $tkFarM );
	check( 'tasks: the stepping is bounded at 500 steps', false !== strpos( fn_body( $tkFile, 'cic_task_next_due' ), '500' ) );
	// the repeat's day of the month
	$tkR = [ 'every' => 1, 'unit' => 'month', 'from' => 'due' ];
	check( 'tasks: a new repeat takes its day from the due date', $tkR + [ 'day' => 31 ] === cic_task_with_day( $tkR, '2027-01-31' ) && $tkR + [ 'day' => 31 ] === cic_task_with_day( $tkR, '2027-01-31', [], '' ) );
	check( 'tasks: re-saving a task due Feb. 28 that repeats on the 31st keeps the 31st (same due date, same unit)', $tkR + [ 'day' => 31 ] === cic_task_with_day( $tkR, '2027-02-28', $tkR + [ 'day' => 31 ], '2027-02-28' ) && [ 'every' => 2, 'unit' => 'month', 'from' => 'done', 'day' => 31 ] === cic_task_with_day( [ 'every' => 2, 'unit' => 'month', 'from' => 'done' ], '2027-02-28', $tkR + [ 'day' => 31 ], '2027-02-28' ) );
	check( 'tasks: a new due date, or a new unit, takes the new due date\'s day', $tkR + [ 'day' => 15 ] === cic_task_with_day( $tkR, '2027-03-15', $tkR + [ 'day' => 31 ], '2027-02-28' ) && [ 'every' => 1, 'unit' => 'week', 'from' => 'due', 'day' => 28 ] === cic_task_with_day( [ 'every' => 1, 'unit' => 'week', 'from' => 'due' ], '2027-02-28', $tkR + [ 'day' => 31 ], '2027-02-28' ) );
	check( 'tasks: no repeat, or no due date, stores no repeat', [] === cic_task_with_day( [], '2027-01-31' ) && [] === cic_task_with_day( $tkR, '' ) );
	// the words
	check( 'tasks: repeat labels "Every week", "Every 2 weeks", "Every month, from when it’s done", "Every 3 months", and none for no repeat', 'Every week' === cic_task_repeat_label( [ 'every' => 1, 'unit' => 'week', 'from' => 'due' ] ) && 'Every 2 weeks' === cic_task_repeat_label( [ 'every' => 2, 'unit' => 'week', 'from' => 'due' ] ) && 'Every month, from when it’s done' === cic_task_repeat_label( [ 'every' => 1, 'unit' => 'month', 'from' => 'done' ] ) && 'Every 3 months' === cic_task_repeat_label( [ 'every' => 3, 'unit' => 'month', 'from' => 'due' ] ) && '' === cic_task_repeat_label( [] ) );
	// the repeat as a CSV cell (the import and export)
	foreach ( [ 'cic_task_repeat_cell', 'cic_task_repeat_parse' ] as $tkFn ) {
		if ( preg_match( '/^function ' . $tkFn . '\s*\(/m', $tkSrc ) ) {
			lift( $tkFile, $tkFn );
		}
	}
	check( 'tasks: tasks.php defines cic_task_repeat_cell and cic_task_repeat_parse', function_exists( 'cic_task_repeat_cell' ) && function_exists( 'cic_task_repeat_parse' ) );
	if ( function_exists( 'cic_task_repeat_cell' ) && function_exists( 'cic_task_repeat_parse' ) ) {
		$tkCells = [
			'every week'                      => [ 'every' => 1, 'unit' => 'week', 'from' => 'due' ],
			'every 2 weeks'                   => [ 'every' => 2, 'unit' => 'week', 'from' => 'due' ],
			'every month'                     => [ 'every' => 1, 'unit' => 'month', 'from' => 'due' ],
			'every 3 months from completion'  => [ 'every' => 3, 'unit' => 'month', 'from' => 'done' ],
			'every week from completion'      => [ 'every' => 1, 'unit' => 'week', 'from' => 'done' ],
			'every 52 weeks'                  => [ 'every' => 52, 'unit' => 'week', 'from' => 'due' ],
		];
		$tkBad = [];
		foreach ( $tkCells as $tkCell => $tkRep ) {
			if ( cic_task_repeat_cell( $tkRep ) !== $tkCell || cic_task_repeat_parse( $tkCell ) !== $tkRep || cic_task_repeat_cell( $tkRep + [ 'day' => 31 ] ) !== $tkCell ) $tkBad[] = $tkCell;
		}
		check( 'tasks: a repeat cell round-trips every shape: every week, every 2 weeks, every month, every 3 months from completion (' . implode( ', ', $tkBad ) . ')', ! $tkBad );
		check( 'tasks: no repeat is an empty cell, and "none" reads as no repeat', '' === cic_task_repeat_cell( [] ) && [] === cic_task_repeat_parse( 'none' ) && [] === cic_task_repeat_parse( ' None ' ) );
		check( 'tasks: a repeat cell ignores case and extra spaces, and takes singular and plural units and "every 1 week"', [ 'every' => 2, 'unit' => 'week', 'from' => 'due' ] === cic_task_repeat_parse( 'Every  2 Week' ) && [ 'every' => 1, 'unit' => 'month', 'from' => 'done' ] === cic_task_repeat_parse( 'EVERY 1 MONTHS FROM COMPLETION' ) && [ 'every' => 1, 'unit' => 'week', 'from' => 'due' ] === cic_task_repeat_parse( 'every week' ) );
		check( 'tasks: an unreadable repeat cell is null: fortnightly, weekly, every day, every 2, every -1 weeks; and an empty cell is never "none"', null === cic_task_repeat_parse( 'fortnightly' ) && null === cic_task_repeat_parse( 'weekly' ) && null === cic_task_repeat_parse( 'every day' ) && null === cic_task_repeat_parse( 'every 2' ) && null === cic_task_repeat_parse( 'every -1 weeks' ) && null === cic_task_repeat_parse( '' ) );
		check( 'tasks: a repeat cell out of range is read as written, for cic_task_clean() to refuse', [ 'every' => 60, 'unit' => 'week', 'from' => 'due' ] === cic_task_repeat_parse( 'every 60 weeks' ) );
	}
	check( 'tasks: AP dates: "Sept. 9" this year, "March 3, 2027" another, "Dec. 7", "May 1", and \'\' for no date', 'Sept. 9' === cic_task_ap_date( '2026-09-09', '2026-12-07' ) && 'March 3, 2027' === cic_task_ap_date( '2027-03-03', '2026-12-07' ) && 'Dec. 7' === cic_task_ap_date( '2026-12-07', '2026-12-07' ) && 'May 1' === cic_task_ap_date( '2026-05-01', '2026-12-07' ) && '' === cic_task_ap_date( '', '2026-12-07' ) );
	check( 'tasks: the due lines "Due today", "Due tomorrow", "Due Dec. 20", "Overdue since Dec. 3", "No due date", "Done Dec. 5"', 'Due today' === cic_task_due_line( '2026-12-07', 'open', '', '2026-12-07' ) && 'Due tomorrow' === cic_task_due_line( '2026-12-08', 'open', '', '2026-12-07' ) && 'Due Dec. 20' === cic_task_due_line( '2026-12-20', 'open', '', '2026-12-07' ) && 'Overdue since Dec. 3' === cic_task_due_line( '2026-12-03', 'open', '', '2026-12-07' ) && 'No due date' === cic_task_due_line( '', 'open', '', '2026-12-07' ) && 'Done Dec. 5' === cic_task_due_line( '2026-12-03', 'done', '2026-12-05', '2026-12-07' ) );
	check( 'tasks: "Due tomorrow" crosses the year, and a due date next year has its year', 'Due tomorrow' === cic_task_due_line( '2027-01-01', 'open', '', '2026-12-31' ) && 'Due Jan. 2, 2027' === cic_task_due_line( '2027-01-02', 'open', '', '2026-12-31' ) );
	// the post type
	$tkReg = preg_replace( '/ +/', ' ', preg_replace( "/\s+/", ' ', fn_body( $tkFile, 'cic_task_register' ) ) );
	foreach ( [ "'public' => false", "'publicly_queryable' => false", "'exclude_from_search' => true", "'show_in_rest' => false", "'show_in_nav_menus' => false", "'has_archive' => false", "'rewrite' => false", "'query_var' => false", "'show_ui' => false", "'show_in_menu' => false", "'supports' => [ 'title', 'editor', 'author' ]", "'delete_with_user' => false", "'can_export' => false", "'map_meta_cap' => true", "'capability_type' => [ 'cic_task', 'cic_tasks' ]", "'name' => 'Staff tasks'", "'singular_name' => 'Staff task'", "'capabilities' => \$caps", "register_post_type( 'ci_task'" ] as $tkNeed ) {
		check( "tasks: ci_task is registered with $tkNeed", false !== strpos( $tkReg, $tkNeed ) );
	}
	check( 'tasks: every primitive capability of ci_task is cic_manage_relationships', 12 === count( array_filter( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts', 'read' ], fn( $c ) => false !== strpos( $tkReg, "'$c'" ) ) ) && false !== strpos( $tkReg, "= 'cic_manage_relationships';" ) );
	check( 'tasks: ci_task is registered on init', false !== strpos( $tkSrc, "add_action( 'init', 'cic_task_register' );" ) );
	check( 'tasks: in tasks.php only the registration names cic_manage_relationships', substr_count( $tkSrc, 'cic_manage_relationships' ) === substr_count( fn_body( $tkFile, 'cic_task_register' ), 'cic_manage_relationships' ) );
	// writing
	foreach ( [ 'cic_task_add', 'cic_task_spawn' ] as $tkFn ) {
		$tkB = fn_body( $tkFile, $tkFn );
		check( "tasks: $tkFn saves a published ci_task through cic_tp_insert() with meta_input", false !== strpos( $tkB, 'cic_tp_insert(' ) && false !== strpos( $tkB, "'post_status'  => 'publish'" ) && false !== strpos( $tkB, "'post_type'    => 'ci_task'" ) && false !== strpos( $tkB, "'meta_input'" ) && false === strpos( $tkB, 'wp_insert_post' ) );
	}
	$tkAdd = fn_body( $tkFile, 'cic_task_add' );
	check( 'tasks: cic_task_add checks what it is about (404 first), the owner is staff, refuses with the fields, and the author is $by', in_order( strpos( $tkAdd, 'cic_task_about_ok(' ), strpos( $tkAdd, 'cic_task_owner_ok(' ), strpos( $tkAdd, "cic_bad( 'Not saved. Check the fields marked below.', \$errors )" ), strpos( $tkAdd, 'cic_tp_insert(' ) ) && false !== strpos( $tkAdd, "'post_author'  => \$by" ) && false !== strpos( $tkSrc, "'Choose a staff member with Manage relationships.'" ) );
	$tkAb = fn_body( $tkFile, 'cic_task_about_ok' );
	check( 'tasks: cic_task_about_ok refuses a dead or trashed Event, Organization or Contact with cic_rel_missing()', false !== strpos( $tkAb, "'ci_event'" ) && false !== strpos( $tkAb, "'ci_org'" ) && false !== strpos( $tkAb, "'ci_contact'" ) && false !== strpos( $tkAb, 'cic_rel_is(' ) && false !== strpos( $tkAb, 'return cic_rel_missing();' ) );
	$tkUp = fn_body( $tkFile, 'cic_task_update' );
	check( 'tasks: cic_task_update refuses anything not a ci_task, sets done_on and done_by on finishing and spawns only with $spawn, and reopening removes both', false !== strpos( $tkUp, "'ci_task' !== get_post_type( \$id )" ) && in_order( strpos( $tkUp, "'cic_task_done_on', wp_date( 'Y-m-d' )" ), strpos( $tkUp, "'cic_task_done_by', \$by" ), strpos( $tkUp, 'if ( $spawn && ' ), strpos( $tkUp, 'cic_task_spawn( $id )' ) ) && false !== strpos( $tkUp, "delete_post_meta( \$id, 'cic_task_done_on' )" ) && false !== strpos( $tkUp, "delete_post_meta( \$id, 'cic_task_done_by' )" ) );
	check( 'tasks: changing the due date clears cic_task_overdue_mailed, and the owner is checked only when it changes', false !== strpos( $tkUp, "delete_post_meta( \$id, 'cic_task_overdue_mailed' )" ) && false !== strpos( $tkUp, 'cic_task_owner_ok(' ) );
	check( 'tasks: cic_task_update checks an Event, Organization or Contact only when it differs from the stored one, so a task about a trashed or deleted Event can be edited', in_order( strpos( $tkUp, "(int) get_post_meta( \$id, 'cic_task_' . \$k, true ) ? 0 : \$v" ), strpos( $tkUp, 'cic_task_about_ok( $moved[' ) ) && false === strpos( $tkUp, 'cic_task_about_ok( $about[' ) );
	check( 'tasks: a row calls an Event "a deleted Event" through cic_rel_is(), so a trashed one gets no link, and gives its modified time', false !== strpos( $tkRowSrc = fn_body( $tkFile, 'cic_task_row' ), "cic_rel_is( \$event, 'ci_event' )" ) && false !== strpos( $tkRowSrc, "'modified'" ) );
	check( 'tasks: the writers store the repeat through cic_task_with_day(), a change passing the stored repeat and due date', false !== strpos( $tkAdd, "cic_task_with_day( \$fields['repeat'], \$fields['due'] )" ) && false !== strpos( $tkUp, "cic_task_with_day( \$fields['repeat'], \$fields['due'] ?? \$due, \$repeat, \$due )" ) );
	$tkSp = fn_body( $tkFile, 'cic_task_spawn' );
	check( 'tasks: cic_task_spawn claims the option cic_task_spawn_{id} with a fixed value before anything else, re-reads cic_task_next from the database, and makes the copy only then', in_order( strpos( $tkSp, "\$claim  = 'cic_task_spawn_' . \$id;" ), strpos( $tkSp, "! add_option( \$claim, '1', '', false )" ), strpos( $tkSp, "wp_cache_delete( \$id, 'post_meta' );" ), strpos( $tkSp, "metadata_exists( 'post', \$id, 'cic_task_next' )" ), strpos( $tkSp, 'cic_tp_insert(' ) ) && false === strpos( $tkSp, 'add_post_meta(' ) );
	check( 'tasks: cic_task_spawn records cic_task_next, keeps the series, and lets the claim go on every path after it took it', false !== strpos( $tkSp, "update_post_meta( \$id, 'cic_task_next', (int) \$new );" ) && false !== strpos( $tkSp, "'cic_task_series'" ) && 2 === substr_count( $tkSp, 'delete_option( $claim );' ) && 2 === substr_count( $tkSp, 'return ' ) - 1 && in_order( strpos( $tkSp, "update_post_meta( \$id, 'cic_task_next'" ), strrpos( $tkSp, 'delete_option( $claim );' ) ) );
	check( 'tasks: cic_task_spawn makes nothing when there is no next due date', false !== strpos( $tkSp, "'' === \$due" ) && in_order( strpos( $tkSp, "'' === \$due" ), strpos( $tkSp, 'cic_tp_insert(' ) ) );
	// deleting
	$tkDel = fn_body( $tkFile, 'cic_task_delete' );
	check( 'tasks: cic_task_delete refuses anything not a ci_task, deletes for good, returns the 500 when that failed, and only then logs task_deleted with the title as $by', in_order( strpos( $tkDel, "'ci_task' !== get_post_type(" ), strpos( $tkDel, 'if ( ! wp_delete_post( $id, true ) ) {' ), strpos( $tkDel, 'return cic_tp_not_deleted();' ), strpos( $tkDel, "cic_log( 'task_deleted', " ) ) && false !== strpos( $tkDel, ', $by )' ) && false !== strpos( $tkDel, "cic_tp_subject( \$id, 'cic_task_' )" ) );
	$tkDelIn = array_sum( array_map( fn( $f ) => substr_count( fn_body( $tkFile, $f ), 'wp_delete_post' ), [ 'cic_task_delete', 'cic_task_erase_for_contact', 'cic_task_contact_deleting' ] ) );
	check( 'tasks: wp_delete_post is only in cic_task_delete, cic_task_erase_for_contact and cic_task_contact_deleting', 3 === $tkDelIn && substr_count( $tkSrc, 'wp_delete_post' ) === $tkDelIn );
	$tkEr = fn_body( $tkFile, 'cic_task_erase_for_contact' );
	$tkIds = fn_body( $tkFile, 'cic_task_ids_for_contact' );
	check( 'tasks: cic_task_ids_for_contact finds tasks by cic_task_contact in any status, and with $alone keeps those with no Organization and no Event', false !== strpos( $tkIds, "'cic_task_contact'" ) && false !== strpos( $tkIds, 'get_post_stati()' ) && false !== strpos( $tkIds, "! \$alone || ( ! (int) get_post_meta( \$id, 'cic_task_org', true ) && ! (int) get_post_meta( \$id, 'cic_task_event', true ) )" ) );
	check( 'tasks: the Erasure deletes every task about the Contact for good, those about an Organization or Event too, and logs nothing', false !== strpos( $tkEr, 'cic_task_ids_for_contact( $cid, false )' ) && false !== strpos( $tkEr, 'wp_delete_post( $id, true )' ) && false === strpos( $tkEr, 'cic_log(' ) );
	$tkCd = fn_body( $tkFile, 'cic_task_contact_deleting' );
	check( 'tasks: deleting a Contact for good deletes its tasks about it alone, not during an Erasure, and logs nothing', false !== strpos( $tkSrc, "add_action( 'before_delete_post', 'cic_task_contact_deleting' );" ) && false !== strpos( $tkCd, "'ci_contact' !== get_post_type( \$id )" ) && false !== strpos( $tkCd, "'auto-draft' === get_post_status( \$id )" ) && in_order( strpos( $tkCd, "\$GLOBALS['cic_contact_erasing']" ), strpos( $tkCd, 'cic_task_ids_for_contact( $id, true )' ), strpos( $tkCd, 'wp_delete_post( $task, true )' ) ) && false === strpos( $tkCd, 'cic_log(' ) );
	// reading
	$tkRow = fn_body( $tkFile, 'cic_task_row' );
	foreach ( [ 'id', 'title', 'due', 'status', 'doneOn', 'overdue', 'owner', 'ownerName', 'ownerOk', 'notes', 'repeat', 'repeatLabel', 'event', 'eventName', 'eventDate', 'eventEdit', 'org', 'orgName', 'contact', 'contactName', 'by', 'next' ] as $tkK ) {
		check( "tasks: cic_task_row gives $tkK", false !== strpos( $tkRow, "'$tkK'" ) );
	}
	check( 'tasks: a row names a gone owner or author through cic_tp_by(), a gone record "a deleted …", and the Event\'s date in cic_ev_tz()', 2 === substr_count( $tkRow, 'cic_tp_by(' ) && false !== strpos( $tkSrc, "'a deleted Event'" ) && false !== strpos( $tkRow, 'cic_tp_name(' ) && false !== strpos( $tkRow, 'cic_ev_tz()' ) && false !== strpos( $tkRow, "'ownerOk'     => cic_task_owner_ok( \$owner )," ) && false === strpos( $tkRow, 'cic_rel_can(' ) );
	check( 'tasks: the open counts come from one query, of open published tasks', 1 === substr_count( fn_body( $tkFile, 'cic_task_open_counts' ), '$wpdb->get_results(' ) && false !== strpos( fn_body( $tkFile, 'cic_task_open_counts' ), "'open'" ) && false !== strpos( fn_body( $tkFile, 'cic_task_open_counts' ), "'publish'" ) );
	$tkLs = fn_body( $tkFile, 'cic_task_list' );
	check( 'tasks: cic_task_list keeps done tasks of the last 30 days, at most 50, and "none" means an owner who isn\'t staff', false !== strpos( $tkLs, '30' ) && false !== strpos( $tkLs, '50' ) && false !== strpos( $tkLs, "( ! empty( \$q['none'] ) && ( 'open' !== \$row['status'] || \$row['ownerOk'] ) )" ) );
	$tkEvs = fn_body( $tkFile, 'cic_task_events' );
	check( 'tasks: cic_task_events lists Events not in the Trash, starting at most 90 days ago or with no start, at most 200', false !== strpos( $tkEvs, "'ci_event'" ) && false !== strpos( $tkEvs, "'cic_ev_start'" ) && false !== strpos( $tkEvs, '90 * DAY_IN_SECONDS' ) && false !== strpos( $tkEvs, '200' ) && false !== strpos( $tkEvs, "'trash'" ) );
	check( 'tasks: staff are the Administrators with Manage relationships', false !== strpos( fn_body( $tkFile, 'cic_task_staff' ), 'cic_rel_admins()' ) && false !== strpos( fn_body( $tkFile, 'cic_task_staff' ), 'cic_rel_can(' ) && false !== strpos( fn_body( $tkFile, 'cic_task_owner_ok' ), 'cic_rel_can( $uid )' ) );
}
// the log
check( 'tasks: task_deleted is in CIC_LOG_ORG_ACTIONS and CIC_LOG_REL_ACTIONS', in_array( 'task_deleted', $org_log, true ) && defined( 'CIC_LOG_REL_ACTIONS' ) && in_array( 'task_deleted', CIC_LOG_REL_ACTIONS, true ) );
check( 'tasks: task_deleted is labelled "Staff task deleted"', 'Staff task deleted' === cic_log_label( 'task_deleted' ) );
check( 'tasks: the activity log\'s Filter list has task_deleted', false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'task_deleted'" ) );
// privacy, the wipe and the loop
check( 'tasks: the cic-contacts eraser erases the Contact\'s tasks before the Contact', in_order( strpos( $tpErs, 'cic_task_erase_for_contact( $p->ID )' ), strpos( $tpErs, 'wp_delete_post(' ) ) );
check( 'tasks: the cic-contacts exporter names no task', false === strpos( $tpExp, 'ci_task' ) && false === strpos( $tpExp, 'cic_task_' ) );
check( 'tasks: uninstalling removes tasks', in_array( 'ci_task', $list( 'CIC_WIPE_POST_TYPES' ), true ) );
$tkNoLeak = [];
foreach ( [ 'site-data.php', 'accounts/rest.php', 'accounts/directory.php', 'accounts/alumni.php', 'emails.php' ] as $tf ) {
	if ( false !== strpos( (string) file_get_contents( "$core/$tf" ), 'ci_task' ) ) $tkNoLeak[] = $tf;
}
check( 'tasks: no task in the site data, REST, directory, Alumni or email files (' . implode( ', ', $tkNoLeak ) . ')', ! $tkNoLeak );
check( 'tasks: the module loads tasks right after touchpoints', false !== strpos( $tpLoop, "'touchpoints', 'tasks', " ) );
check( 'task mail: the module loads task-mail right after tasks', false !== strpos( $tpLoop, "'tasks', 'task-mail', " ) );
$tmFile = "$core/relationships/task-mail.php";
$tmSrc  = (string) @file_get_contents( $tmFile );
check( 'task mail: inc/relationships/task-mail.php exists', '' !== $tmSrc );
if ( '' !== $tmSrc ) {
	foreach ( [ 'cic_task_about_line', 'cic_task_mail_list' ] as $tmFn ) lift( $tmFile, $tmFn );
	foreach ( [ 'cic_email_def', 'cic_email_defs', 'cic_email_block' ] as $tmFn ) lift( "$core/emails.php", $tmFn );
	foreach ( fn_calls( $tmFile, 'cic_email_def' ) as [ , $tmCall ] ) eval( 'cic_email_def' . $tmCall . ';' );
	$tmDefs = cic_email_defs();
	$tmW    = $tmDefs['task_weekly'] ?? [];
	$tmO    = $tmDefs['task_overdue'] ?? [];
	check( 'task mail: both emails are in the group Staff tasks, with the subjects "Your tasks this week" and "Overdue: {task}"', 'Staff tasks' === ( $tmW['group'] ?? '' ) && 'Staff tasks' === ( $tmO['group'] ?? '' ) && 'Your tasks this week' === ( $tmW['subject'] ?? '' ) && 'Overdue: {task}' === ( $tmO['subject'] ?? '' ) && 'Tasks this week' === ( $tmW['label'] ?? '' ) && 'Task overdue' === ( $tmO['label'] ?? '' ) );
	foreach ( [ [ $tmW, [ 'name', 'sunday', 'tasks', 'link' ], [ 'tasks', 'link' ] ], [ $tmO, [ 'name', 'task', 'due', 'about', 'link' ], [ 'task', 'link' ] ] ] as [ $tmD, $tmV, $tmR ] ) {
		check( 'task mail: ' . implode( ', ', $tmV ) . ' each have a description and a sample, and ' . implode( ' and ', $tmR ) . ' are required', array_keys( $tmD['vars'] ?? [] ) === $tmV && array_keys( $tmD['sample'] ?? [] ) === $tmV && ! in_array( '', array_map( 'strval', $tmD['vars'] ?? [ '' ] ), true ) && ( $tmD['required'] ?? [] ) === $tmR );
	}
	check( 'task mail: the Monday email says what is due by Sunday, lists {tasks} alone on a line, has the My tasks button and the quiet line', false !== strpos( (string) ( $tmW['body'] ?? '' ), "# Your tasks this week\n\nHi {name}, here’s what’s due by Sunday, {sunday}, and anything overdue.\n\n{tasks}\n\n[Open My tasks]({link})\n\n~ You get this on Mondays when you have tasks due." ) );
	check( 'task mail: the overdue email names the task and the due date and has the one-email quiet line', false !== strpos( (string) ( $tmO['body'] ?? '' ), "# {task} is overdue\n\nHi {name}, this was due {due}.{about}\n\n[Open the task]({link})\n\n~ You get one email the morning a task becomes overdue." ) );
	check( 'task mail: a title that is only markup is queued as "Untitled task", so the overdue subject is never empty', false !== strpos( fn_body( $tmFile, 'cic_task_tick' ), "'' === trim( wp_strip_all_tags( \$row['title'] ) ) ? 'Untitled task'" ) );
	check( 'task panels: an owner who is no longer staff reads " (no longer staff)" in My tasks and in the panel', false !== strpos( (string) file_get_contents( "$core/../assets/relationships-panel.js" ), "' (no longer staff)'" ) && false !== strpos( (string) file_get_contents( "$core/../assets/relationships-tasks.js" ), "' (no longer staff)'" ) && false === strpos( (string) file_get_contents( "$core/../assets/relationships-panel.js" ), 'It needs a new owner' ) );
	check( 'task mail: the wording has no straight apostrophes', false === strpos( $tmSrc, "here's" ) && false === strpos( $tmSrc, "It's about" ) && false === strpos( $tmSrc, "what's due" ) );
	$tmRows = [
		[ 'title' => 'Later <img src=x onerror=alert(1)>', 'due' => '2026-12-10', 'status' => 'open', 'doneOn' => '', 'eventName' => '', 'orgName' => 'Acme "Corp"', 'contactName' => '' ],
		[ 'title' => 'Late one', 'due' => '2026-12-03', 'status' => 'open', 'doneOn' => '', 'eventName' => 'Fall Fair', 'orgName' => 'Acme', 'contactName' => 'Dana' ],
	];
	$tmHtml = cic_task_mail_list( $tmRows, '2026-12-07' );
	check( 'task mail: the list is a <ul> with one <li> per task, overdue first, then the due line and what it is about', 1 === substr_count( $tmHtml, '<ul' ) && 2 === substr_count( $tmHtml, '<li' ) && strpos( $tmHtml, 'Late one' ) < strpos( $tmHtml, 'Later' ) && false !== strpos( $tmHtml, 'Overdue since Dec. 3 · Fall Fair, Acme, Dana' ) && false !== strpos( $tmHtml, 'Due Dec. 10 · Acme &quot;Corp&quot;' ) );
	check( 'task mail: markup and quotes in a title are escaped in the list', false === strpos( $tmHtml, '<img' ) && false !== strpos( $tmHtml, '&lt;img src=x onerror=alert(1)&gt;' ) );
	check( 'task mail: the about line is " It’s about {names}." or nothing, as plain text (the email escapes its own values)', ' It’s about Fall Fair, Acme, Dana.' === cic_task_about_line( $tmRows[1] ) && ' It’s about Acme "Corp".' === cic_task_about_line( $tmRows[0] ) && false === strpos( fn_body( $tmFile, 'cic_task_about_line' ), 'esc_html' ) && '' === cic_task_about_line( [ 'eventName' => '', 'orgName' => '', 'contactName' => '' ] ) );
	$tmTick = fn_body( $tmFile, 'cic_task_tick' );
	check( 'task mail: cic_task_tick returns zeros before anything else unless cic_rel_on()', in_order( strpos( $tmTick, 'if ( ! cic_rel_on() )' ), strpos( $tmTick, 'cic_task_staff()' ) ) && in_order( strpos( $tmTick, 'if ( ! cic_rel_on() )' ), strpos( $tmTick, 'cic_email_queue(' ) ) );
	check( 'task mail: the Monday email is for a Monday, once per ISO week, and stamps cic_task_week_mailed only after a true queue', false !== strpos( $tmTick, "'1' === wp_date( 'N', \$now )" ) && false !== strpos( $tmTick, "'cic_task_week_mailed'" ) && false !== strpos( $tmTick, "wp_date( 'o-\\WW', \$now )" ) && in_order( strpos( $tmTick, "cic_email_queue(\n\t\t\t\t'task_weekly'" ), strpos( $tmTick, "update_user_meta( \$u['id'], 'cic_task_week_mailed'" ) ) );
	check( 'task mail: the overdue email is for a due date from 7 days ago to yesterday not yet mailed, to a staff owner, and stamps the task only after a true queue', false !== strpos( $tmTick, "'cic_task_overdue_mailed'" ) && false !== strpos( $tmTick, '-7 days' ) && false !== strpos( $tmTick, 'cic_task_owner_ok(' ) && in_order( strpos( $tmTick, "cic_email_queue(\n\t\t\t'task_overdue'" ), strpos( $tmTick, "update_post_meta( \$row['id'], 'cic_task_overdue_mailed'" ) ) );
	check( 'task mail: the links are My tasks and My tasks#task-{id}', false !== strpos( $tmSrc, "admin_url( 'admin.php?page=cic-relationships&tab=tasks' )" ) && false !== strpos( $tmSrc, "'#task-'" ) );
	$tmDaily = block( (string) file_get_contents( "$core/accounts/core.php" ), "add_action(\n\t'cic_acct_daily'", '(' );
	check( 'task mail: the daily run calls cic_task_tick( time() ) behind function_exists, after cic_rev_remind()', in_order( strpos( $tmDaily, 'cic_rev_remind();' ), strpos( $tmDaily, "function_exists( 'cic_task_tick' )" ), strpos( $tmDaily, 'cic_task_tick( time() );' ), strpos( $tmDaily, 'cic_acct_retention();' ) ) );
}
$tmE2e = (string) file_get_contents( "$ROOT/tests/e2e/mu-plugins/ci-e2e.php" );
check( 'task mail: the ci-e2e task-tick route runs cic_task_tick( at )', false !== strpos( $tmE2e, "'/task-tick'" ) && false !== strpos( $tmE2e, 'cic_task_tick(' ) );

// ---------- Relationships: tasks for Expos, checklists and links ----------
if ( '' !== $tkSrc ) {
	foreach ( [ 'cic_task_clean_checklist', 'cic_task_clean_links' ] as $txFn ) {
		lift( $tkFile, $txFn );
	}
	check( 'task extras: a checklist is trimmed, empty items dropped, strings and { t, done } both taken, done a bool', [ [ 't' => 'Book room', 'done' => false ], [ 't' => 'Order food', 'done' => true ] ] === cic_task_clean_checklist( [ ' Book room ', '', [ 't' => 'Order food', 'done' => 1 ] ] ) );
	check( 'task extras: a checklist keeps at most 30 items', 30 === count( cic_task_clean_checklist( array_map( fn( $i ) => "Item $i", range( 1, 35 ) ) ) ) );
	$txLong = cic_task_clean_checklist( [ str_repeat( 'a', 250 ) ] );
	check( 'task extras: a 250-character checklist item is cut to 200', 200 === mb_strlen( $txLong[0]['t'] ?? '' ) );
	check( 'task extras: a checklist that isn\'t an array, or done as "false" or 0, is no checklist or not done', [] === cic_task_clean_checklist( 'x' ) && [ [ 't' => 'A', 'done' => false ], [ 't' => 'B', 'done' => false ] ] === cic_task_clean_checklist( [ [ 't' => 'A', 'done' => 'false' ], [ 't' => 'B', 'done' => 0 ] ] ) );
	[ $txL, $txE ] = cic_task_clean_links( [ [ 'url' => 'https://a.example/x', 'label' => ' Form ' ], [ 'url' => '' ] ] );
	check( 'task extras: a link keeps its web address and trimmed label, an empty url is dropped, no error', [ [ 'url' => 'https://a.example/x', 'label' => 'Form' ] ] === $txL && '' === $txE );
	[ $txL, $txE ] = cic_task_clean_links( [ [ 'url' => 'javascript:alert(1)' ] ] );
	check( 'task extras: a javascript: link is refused with "Use web addresses that start with http:// or https://."', 'Use web addresses that start with http:// or https://.' === $txE );
	foreach ( [ 'example.com', 'ftp://example.com/f', 'data:text/html,x', 'mailto:a@b.example' ] as $txU ) {
		[ , $txE ] = cic_task_clean_links( [ [ 'url' => $txU ] ] );
		check( "task extras: the link \"$txU\" is refused", 'Use web addresses that start with http:// or https://.' === $txE );
	}
	[ $txL, $txE ] = cic_task_clean_links( array_map( fn( $i ) => [ 'url' => "http://a.example/$i" ], range( 1, 12 ) ) );
	check( 'task extras: links keep at most 10, a missing label is \'\'', 10 === count( $txL ) && '' === $txE && '' === $txL[0]['label'] && 'http://a.example/1' === $txL[0]['url'] );
	[ $txL ] = cic_task_clean_links( [ [ 'url' => 'https://a.example/', 'label' => str_repeat( 'b', 150 ) ] ] );
	check( 'task extras: a link\'s label is cut to 100', 100 === mb_strlen( $txL[0]['label'] ) );
	[ $txF, $txE ] = cic_task_clean( [ 'title' => 'x', 'checklist' => [ 'A' ], 'links' => [ [ 'url' => 'https://a.example/' ] ] ], true );
	check( 'task extras: cic_task_clean takes checklist and links through the cleaners', [ [ 't' => 'A', 'done' => false ] ] === ( $txF['checklist'] ?? null ) && [ [ 'url' => 'https://a.example/', 'label' => '' ] ] === ( $txF['links'] ?? null ) && [] === $txE );
	[ $txF, $txE ] = cic_task_clean( [ 'links' => [ [ 'url' => 'javascript:alert(1)' ] ] ], false );
	check( 'task extras: a refused link is the error links', [ 'links' => 'Use web addresses that start with http:// or https://.' ] === $txE );
	[ $txF ] = cic_task_clean( [ 'notes' => 'n' ], false );
	check( 'task extras: a change without checklist or links leaves them out', ! array_key_exists( 'checklist', $txF ) && ! array_key_exists( 'links', $txF ) );
	// the source
	$txAb = fn_body( $tkFile, 'cic_task_about_ok' );
	check( 'task extras: cic_task_about_ok takes $expo and refuses an Expo cic_expo_get() doesn\'t find', false !== strpos( $txAb, 'function cic_task_about_ok( int $event, int $org, int $contact, int $expo = 0 )' ) && false !== strpos( $txAb, 'cic_expo_get( $expo )' ) );
	$txUp = fn_body( $tkFile, 'cic_task_update' );
	check( 'task extras: cic_task_update checks an Expo only when it changes', false !== strpos( $txUp, "[ 'event', 'org', 'contact', 'expo' ]" ) && false !== strpos( $txUp, "\$moved['expo'] ?? 0" ) );
	$txAdd = fn_body( $tkFile, 'cic_task_add' );
	check( 'task extras: cic_task_add stores the Expo, checklist and links as meta, each only when there is one', false !== strpos( $txAdd, "'cic_task_expo'" ) && false !== strpos( $txAdd, "'cic_task_checklist'" ) && false !== strpos( $txAdd, "'cic_task_links'" ) );
	check( 'task extras: the checklist and links are slashed before every meta write, so a backslash in them is kept', false !== strpos( $txAdd, "wp_slash( \$fields['checklist'] )" ) && false !== strpos( $txAdd, "wp_slash( \$fields['links'] )" ) && false !== strpos( $txUp, "update_post_meta( \$id, 'cic_task_' . \$k, wp_slash( \$fields[ \$k ] ) )" ) && 2 === substr_count( fn_body( $tkFile, 'cic_task_spawn' ), 'wp_slash(' ) - 2 );
	check( 'task extras: cic_task_update deletes the checklist or links meta when it is emptied', false !== strpos( $txUp, "delete_post_meta( \$id, 'cic_task_' . \$k )" ) && false !== strpos( $txUp, "[ 'checklist', 'links' ]" ) );
	$txRow = fn_body( $tkFile, 'cic_task_row' );
	foreach ( [ 'expo', 'expoName', 'expoDate', 'expoEdit', 'checklist', 'links', 'auto', 'plan' ] as $txK ) {
		check( "task extras: cic_task_row gives $txK", false !== strpos( $txRow, "'$txK'" ) );
	}
	check( 'task extras: a row names a gone Expo "a deleted Expo", a gone template "a deleted template", and reads CIC_PLAN_CHECKS only when defined', false !== strpos( $txRow, "'a deleted Expo'" ) && false !== strpos( $txRow, "'a deleted template'" ) && false !== strpos( $txRow, "defined( 'CIC_PLAN_CHECKS' )" ) && false !== strpos( $txRow, "'ci_plan_tpl' === get_post_type(" ) && false !== strpos( $txRow, 'cic_expo_admin_url( $expo )' ) );
	foreach ( [ 'tpl', 'step', 'offset', 'check' ] as $txK ) {
		check( "task extras: a row's plan reads cic_task_$txK", false !== strpos( $txRow, "\$meta( '$txK' )" ) );
	}
	check( 'task extras: cic_task_list filters by expo like event', false !== strpos( fn_body( $tkFile, 'cic_task_list' ), "[ 'owner', 'event', 'expo', 'org', 'contact' ]" ) );
	$txEx = fn_body( $tkFile, 'cic_task_expos' );
	check( 'task extras: cic_task_expos lists Expos not past or cancelled, or started in the last 90 days, at most 50, with id, title and date', false !== strpos( $txEx, 'cic_expo_all()' ) && false !== strpos( $txEx, "'past'" ) && false !== strpos( $txEx, "'cancelled'" ) && false !== strpos( $txEx, '90 * DAY_IN_SECONDS' ) && false !== strpos( $txEx, '50' ) && false !== strpos( $txEx, "'date'" ) && false !== strpos( $txEx, 'cic_ev_tz()' ) );
	$txSp = fn_body( $tkFile, 'cic_task_spawn' );
	check( 'task extras: a repeat\'s next task keeps the Expo, the links and the checklist with nothing done', false !== strpos( $txSp, "'cic_task_expo'" ) && false !== strpos( $txSp, "'cic_task_links'" ) && false !== strpos( $txSp, "'done' => false" ) );
	$txRest = (string) file_get_contents( "$core/relationships/rest.php" );
	check( 'task extras: CIC_REL_TASK_KEYS has checklist and links', preg_match( '/^const CIC_REL_TASK_KEYS = \[([^\]]*)\]/m', $txRest, $txM ) && false !== strpos( $txM[1], "'checklist'" ) && false !== strpos( $txM[1], "'links'" ) );
	check( 'task extras: the task routes take expo (an integer), checklist and links (arrays of objects, checklist items strings too)', false !== strpos( $txRest, "'event', 'expo', 'org', 'contact', 'from_id' ]" ) && false !== strpos( $txRest, "\$task_in['checklist']" ) && false !== strpos( $txRest, "\$task_in['links']" ) && false !== strpos( $txRest, "'type'       => [ 'object', 'string' ]" ) );
	check( 'task extras: GET rel/tasks, POST rel/tasks and POST rel/tasks/{id} take expo', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_tasks' ), "'expo'  => (int) \$r['expo']" ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_task_add' ), "'expo'    => (int) \$r['expo']" ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_task_save' ), "'status', 'event', 'org', 'contact', 'expo'" ) );
	check( 'task extras: window.cicRel has expos (cic_task_expos())', false !== strpos( fn_body( "$core/relationships/page.php", 'cic_rel_page_config' ), "'expos'       => cic_task_expos()," ) );
}

// ---------- Relationships: plan templates ----------
$plFile = "$core/relationships/plans.php";
$plSrc  = (string) @file_get_contents( $plFile );
check( 'plan templates: inc/relationships/plans.php exists', '' !== $plSrc );
check( 'plan templates: the module loads plans right after task-feed', false !== strpos( $tpLoop, "'task-feed', 'plans', " ) );
if ( '' !== $plSrc ) {
	if ( ! defined( 'CIC_PLAN_CHECKS' ) && preg_match( '/^const CIC_PLAN_CHECKS = (\[.*?\]);/ms', $plSrc, $plM ) ) {
		define( 'CIC_PLAN_CHECKS', eval( 'return ' . $plM[1] . ';' ) );
	}
	check( 'plan templates: CIC_PLAN_CHECKS is Registration opens, Exhibitors are confirmed, Reviewers are confirmed', defined( 'CIC_PLAN_CHECKS' ) && [ 'reg_open' => 'Registration opens', 'exhibitors' => 'Exhibitors are confirmed', 'reviewers' => 'Reviewers are confirmed' ] === CIC_PLAN_CHECKS );
	lift( "$core/relationships/touchpoints.php", 'cic_tp_text' );
	foreach ( [ 'cic_task_clean_checklist', 'cic_task_clean_links' ] as $plFn ) {
		lift( $tkFile, $plFn );
	}
	foreach ( [ 'cic_plan_clean_title', 'cic_plan_clean_steps', 'cic_plan_new_owners', 'cic_plan_ymd', 'cic_plan_due', 'cic_plan_shift', 'cic_plan_day_delta' ] as $plFn ) {
		lift( $plFile, $plFn );
	}
	if ( ! function_exists( 'wp_generate_password' ) ) {
		function wp_generate_password( $length = 12, $special = true ) { // a stand-in: letters and digits
			$abc = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
			$out = '';
			for ( $i = 0; $i < $length; $i++ ) $out .= $abc[ random_int( 0, 61 ) ];
			return $out;
		}
	}
	// steps
	[ $plS, $plE ] = cic_plan_clean_steps( [ [ 'title' => ' Book room ', 'offset' => '-14', 'checklist' => "Call\n\nConfirm", 'links' => 'https://a.example/f Room form' ] ] );
	$plOne         = $plS[0] ?? [];
	check( 'plan templates: a step is trimmed, its offset an int, its checklist one item per line, its links "url label" lines, no check, no error', [] === $plE && 1 === count( $plS ) && 'Book room' === ( $plOne['title'] ?? '' ) && -14 === ( $plOne['offset'] ?? null ) && [ 'Call', 'Confirm' ] === ( $plOne['checklist'] ?? null ) && [ [ 'url' => 'https://a.example/f', 'label' => 'Room form' ] ] === ( $plOne['links'] ?? null ) && '' === ( $plOne['check'] ?? null ) && 0 === ( $plOne['owner'] ?? null ) && '' === ( $plOne['notes'] ?? null ) );
	check( 'plan templates: a new step gets an 8-character key of lowercase letters and digits', (bool) preg_match( '/^[a-z0-9]{8}$/', (string) ( $plOne['key'] ?? '' ) ) );
	check( 'plan templates: a step keeps the fields in order key, title, offset, owner, notes, checklist, links, check', [ 'key', 'title', 'offset', 'owner', 'notes', 'checklist', 'links', 'check' ] === array_keys( $plOne ) );
	[ $plS ] = cic_plan_clean_steps( [ [ 'key' => 'abcd1234', 'title' => 'A' ], [ 'key' => 'ABCD1234', 'title' => 'B' ], [ 'key' => 'abcd1234', 'title' => 'C' ] ] );
	check( 'plan templates: a step keeps a valid key; an invalid one, or one already used above, gets a new one', 'abcd1234' === $plS[0]['key'] && 'ABCD1234' !== $plS[1]['key'] && (bool) preg_match( '/^[a-z0-9]{8}$/', $plS[1]['key'] ) && 'abcd1234' !== $plS[2]['key'] && 3 === count( array_unique( array_column( $plS, 'key' ) ) ) );
	[ $plS, $plE ] = cic_plan_clean_steps( [ [ 'title' => 'A', 'offset' => '' ], [ 'title' => 'B', 'offset' => null ], [ 'title' => 'C', 'offset' => 730 ], [ 'title' => 'D', 'offset' => '-730' ], [ 'title' => 'E', 'offset' => '0' ] ] );
	check( 'plan templates: an offset \'\' or null is none, -730 to 730 is kept as an int', [] === $plE && [ null, null, 730, -730, 0 ] === array_column( $plS, 'offset' ) );
	foreach ( [ '1.5', '800', '-731', 'soon', 1.5 ] as $plO ) {
		[ , $plE ] = cic_plan_clean_steps( [ [ 'title' => 'A', 'offset' => $plO ] ] );
		check( 'plan templates: the offset ' . var_export( $plO, true ) . ' is refused', [ 'steps' => 'Days from the event must be a whole number from -730 to 730.' ] === $plE );
	}
	[ , $plE ] = cic_plan_clean_steps( [ [ 'title' => '  ' ], [ 'title' => '' ], [ 'title' => 'x', 'offset' => '900' ] ] );
	check( 'plan templates: an empty title is "Give every step a title.", each message once, joined', [ 'steps' => 'Give every step a title. Days from the event must be a whole number from -730 to 730.' ] === $plE );
	[ $plS ] = cic_plan_clean_steps( [ [ 'title' => 'A', 'check' => 'nope' ], [ 'title' => 'B', 'check' => 'reviewers' ] ] );
	check( 'plan templates: a check not in CIC_PLAN_CHECKS is \'\'', '' === $plS[0]['check'] && 'reviewers' === $plS[1]['check'] );
	[ , $plE ] = cic_plan_clean_steps( array_fill( 0, 101, [ 'title' => 'A' ] ) );
	check( 'plan templates: 101 steps is "A template can have at most 100 steps."', [ 'steps' => 'A template can have at most 100 steps.' ] === $plE );
	[ $plS, $plE ] = cic_plan_clean_steps( array_fill( 0, 100, [ 'title' => 'A' ] ) );
	check( 'plan templates: 100 steps are taken', [] === $plE && 100 === count( $plS ) );
	[ , $plE ] = cic_plan_clean_steps( [ [ 'title' => 'A', 'links' => [ [ 'url' => 'javascript:alert(1)' ] ] ] ] );
	check( 'plan templates: a javascript: link is refused with the tasks\' wording', [ 'steps' => 'Use web addresses that start with http:// or https://.' ] === $plE );
	[ , $plE ] = cic_plan_clean_steps( [ [ 'title' => 'A', 'links' => "https://a.example/ ok\nftp://b.example/ no" ] ] );
	check( 'plan templates: a bad line among link lines refuses them', [ 'steps' => 'Use web addresses that start with http:// or https://.' ] === $plE );
	[ $plS ] = cic_plan_clean_steps( [ [ 'title' => '<img src=x onerror=alert(1)> "Q"', 'notes' => " Bring <b>it</b>\r\nnow ", 'owner' => '7', 'checklist' => [ 'One', [ 't' => 'Two', 'done' => true ] ], 'links' => [ [ 'url' => 'https://a.example/', 'label' => 'A' ] ] ] ] );
	check( 'plan templates: a step\'s title and notes are kept as written (markup and quotes too), the owner an int, a checklist array of strings or { t } is text only, links as given', '<img src=x onerror=alert(1)> "Q"' === $plS[0]['title'] && "Bring <b>it</b>\nnow" === $plS[0]['notes'] && 7 === $plS[0]['owner'] && [ 'One', 'Two' ] === $plS[0]['checklist'] && [ [ 'url' => 'https://a.example/', 'label' => 'A' ] ] === $plS[0]['links'] );
	[ $plS ] = cic_plan_clean_steps( [ [ 'title' => 'A', 'links' => "https://a.example/\n\nhttps://b.example/x   Two  words " ] ] );
	check( 'plan templates: a link line without a label has label \'\', blank lines are skipped, the label is the rest of the line', [ [ 'url' => 'https://a.example/', 'label' => '' ], [ 'url' => 'https://b.example/x', 'label' => 'Two  words' ] ] === $plS[0]['links'] );
	[ $plS ] = cic_plan_clean_steps( [ [ 'title' => str_repeat( 'a', 250 ), 'notes' => str_repeat( 'n', 6000 ), 'owner' => -3 ] ] );
	check( 'plan templates: a title is cut to 200, notes to 5,000, a negative owner is 0', 200 === mb_strlen( $plS[0]['title'] ) && 5000 === mb_strlen( $plS[0]['notes'] ) && 0 === $plS[0]['owner'] );
	check( 'plan templates: cic_plan_clean_steps doesn\'t check owners (cic_plan_save does)', false === strpos( fn_body( $plFile, 'cic_plan_clean_steps' ), 'cic_task_owner_ok' ) );
	// owners checked only when new or changed
	$plStored = [ [ 'key' => 'aaaa1111', 'owner' => 7 ], [ 'key' => 'bbbb2222', 'owner' => 0 ], [ 'key' => 'cccc3333', 'owner' => 9 ] ];
	check( 'plan templates: cic_plan_new_owners leaves out an owner a stored step with the same key already has', [] === cic_plan_new_owners( [ [ 'key' => 'aaaa1111', 'owner' => 7 ], [ 'key' => 'cccc3333', 'owner' => 9 ] ], $plStored ) );
	check( 'plan templates: cic_plan_new_owners lists an owner on a new step, a changed owner and an owner given to an unowned step, once each', [ 7, 8, 5 ] === cic_plan_new_owners( [ [ 'key' => 'dddd4444', 'owner' => 7 ], [ 'key' => 'aaaa1111', 'owner' => 8 ], [ 'key' => 'bbbb2222', 'owner' => 5 ], [ 'key' => 'eeee5555', 'owner' => 7 ] ], $plStored ) );
	check( 'plan templates: cic_plan_new_owners never lists owner 0, and with nothing stored lists every owner', [ 9 ] === cic_plan_new_owners( [ [ 'key' => 'aaaa1111', 'owner' => 0 ], [ 'key' => 'ffff6666', 'owner' => 9 ] ], [] ) );
	check( 'plan templates: cic_plan_save checks only cic_plan_new_owners() against the stored steps', false !== strpos( fn_body( $plFile, 'cic_plan_save' ), 'cic_plan_new_owners( $steps, ' ) && 1 === substr_count( fn_body( $plFile, 'cic_plan_save' ), 'cic_task_owner_ok(' ) );
	// the name
	check( 'plan templates: a name is trimmed and cut to 120; none is "Give the template a name."', [ 'Workshop', '' ] === cic_plan_clean_title( '  Workshop ' ) && [ '', 'Give the template a name.' ] === cic_plan_clean_title( '   ' ) && 120 === mb_strlen( cic_plan_clean_title( str_repeat( 'x', 130 ) )[0] ) );
	// dates
	check( 'plan templates: cic_plan_due is the event day plus the offset, \'\' without either', '2027-03-27' === cic_plan_due( '2027-04-10', -14 ) && '' === cic_plan_due( '', -14 ) && '' === cic_plan_due( '2027-04-10', null ) && '2027-04-10' === cic_plan_due( '2027-04-10', 0 ) && '2028-03-01' === cic_plan_due( '2028-02-28', 2 ) );
	check( 'plan templates: cic_plan_shift moves a date by days, \'\' stays \'\'', '2027-04-03' === cic_plan_shift( '2027-03-27', 7 ) && '2027-03-20' === cic_plan_shift( '2027-03-27', -7 ) && '' === cic_plan_shift( '', 7 ) && '' === cic_plan_shift( 'soon', 7 ) );
	check( 'plan templates: cic_plan_day_delta counts days either way, across a daylight-saving change too', 7 === cic_plan_day_delta( '2027-04-10', '2027-04-17' ) && -7 === cic_plan_day_delta( '2027-04-17', '2027-04-10' ) && 10 === cic_plan_day_delta( '2027-03-10', '2027-03-20' ) && 0 === cic_plan_day_delta( '2027-03-10', '2027-03-10' ) && 0 === cic_plan_day_delta( '', '2027-03-10' ) );
	// the post type
	$plReg = fn_body( $plFile, 'cic_plan_register' );
	foreach ( [ "'public'              => false", "'publicly_queryable'  => false", "'exclude_from_search' => true", "'show_in_rest'        => false", "'show_ui'             => false", "'query_var'           => false", "'rewrite'             => false", "'delete_with_user'    => false", "'can_export'          => false", "'map_meta_cap'        => true", "'capability_type'     => [ 'cic_plan_tpl', 'cic_plan_tpls' ]", "'supports'            => [ 'title', 'author' ]", "'name'          => 'Plan templates'", "'singular_name' => 'Plan template'", "\$caps[ \$k ] = 'cic_manage_relationships';" ] as $plArg ) {
		check( "plan templates: ci_plan_tpl is registered with $plArg", false !== strpos( $plReg, $plArg ) );
	}
	check( 'plan templates: ci_plan_tpl is registered on init', false !== strpos( $plReg, "'ci_plan_tpl'," ) && false !== strpos( $plSrc, "add_action( 'init', 'cic_plan_register' );" ) );
	check( 'plan templates: uninstalling removes templates', in_array( 'ci_plan_tpl', $list( 'CIC_WIPE_POST_TYPES' ), true ) );
	// saving and deleting
	$plSave = fn_body( $plFile, 'cic_plan_save' );
	check( 'plan templates: cic_plan_save checks each non-zero step owner with cic_task_owner_ok(), refusing under steps before it writes', false !== strpos( $plSave, 'cic_task_owner_ok(' ) && false !== strpos( $plSave, "'Choose a staff member with Manage relationships.'" ) && in_order( strpos( $plSave, 'cic_task_owner_ok(' ), strpos( $plSave, 'return cic_bad(' ), strpos( $plSave, 'cic_tp_insert(' ) ) );
	check( 'plan templates: cic_plan_save writes with cic_tp_insert(), always publish, the steps slashed into cic_tpl_steps', false !== strpos( $plSave, "'post_status' => 'publish'" ) && false !== strpos( $plSave, "'post_type'   => 'ci_plan_tpl'" ) && 2 === substr_count( $plSave, "wp_slash( \$steps )" ) && false !== strpos( $plSave, "'cic_tpl_steps'" ) );
	check( 'plan templates: cic_plan_save refuses a template that isn\'t there with cic_rel_missing()', in_order( strpos( $plSave, 'cic_plan_template( $id )' ), strpos( $plSave, 'return cic_rel_missing();' ) ) );
	$plDel = fn_body( $plFile, 'cic_plan_delete' );
	check( 'plan templates: cic_plan_delete refuses anything not a ci_plan_tpl, deletes for good, returns the 500 when that failed, and only then logs plan_template_deleted with the name as $by against 0', in_order( strpos( $plDel, "'ci_plan_tpl' !== get_post_type(" ), strpos( $plDel, 'if ( ! wp_delete_post( $id, true ) ) {' ), strpos( $plDel, 'return cic_tp_not_deleted();' ), strpos( $plDel, "cic_log( 'plan_template_deleted', 0, \$title, \$by );" ) ) );
	$plUses = fn_body( $plFile, 'cic_plan_uses' );
	check( 'plan templates: cic_plan_uses finds the tasks with cic_task_tpl, groups by cic_task_event and cic_task_expo, and keeps the upcoming ones', false !== strpos( $plUses, "'cic_task_tpl'" ) && false !== strpos( $plUses, "'cic_task_event'" ) && false !== strpos( $plUses, "'cic_task_expo'" ) && false !== strpos( $plUses, 'cic_plan_upcoming(' ) );
	$plUp = fn_body( $plFile, 'cic_plan_upcoming' );
	check( 'plan templates: upcoming is an Event not in the Trash or Cancelled, with no start or a day from today; an Expo not past or cancelled, from today', false !== strpos( $plUp, "cic_rel_is( \$id, 'ci_event' )" ) && false !== strpos( $plUp, "'cic_ev_cancelled'" ) && false !== strpos( $plUp, "[ 'past', 'cancelled' ]" ) && false !== strpos( $plUp, 'cic_plan_event_day(' ) && false !== strpos( $plUp, '>= $today' ) );
	$plDay = fn_body( $plFile, 'cic_plan_event_day' );
	check( 'plan templates: the event day is cic_ev_start or start_ts in cic_ev_tz(), \'\' with none', false !== strpos( $plDay, "'cic_ev_start'" ) && false !== strpos( $plDay, "'start_ts'" ) && false !== strpos( $plDay, "wp_date( 'Y-m-d', \$start, cic_ev_tz() )" ) );
	check( 'plan templates: no template, step or plan in the site data, REST, directory, Alumni or email files', ! array_filter( [ 'site-data.php', 'accounts/rest.php', 'accounts/directory.php', 'accounts/alumni.php', 'emails.php' ], fn( $f ) => false !== strpos( (string) file_get_contents( "$core/$f" ), 'ci_plan_tpl' ) || false !== strpos( (string) file_get_contents( "$core/$f" ), 'cic_tpl_steps' ) ) );
}
// the log
foreach ( [ 'plan_template_deleted' => 'Plan template deleted', 'plan_template_applied' => 'Plan template applied' ] as $plA => $plL ) {
	check( "plan templates: $plA is in CIC_LOG_REL_ACTIONS and not CIC_LOG_ORG_ACTIONS (its subject is 0)", defined( 'CIC_LOG_REL_ACTIONS' ) && in_array( $plA, CIC_LOG_REL_ACTIONS, true ) && ! in_array( $plA, $org_log, true ) );
	check( "plan templates: $plA is labelled \"$plL\"", $plL === cic_log_label( $plA ) );
	check( "plan templates: the activity log's Filter list has $plA", false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'$plA'" ) );
}
// the routes
$plRest = (string) file_get_contents( "$core/relationships/rest.php" );
foreach ( [ [ '/rel/templates', 'GET', 'cic_rel_rest_templates' ], [ '/rel/templates', 'POST', 'cic_rel_rest_template_add' ], [ '/rel/templates/(?P<id>\d+)', 'POST', 'cic_rel_rest_template_save' ], [ '/rel/templates/(?P<id>\d+)', 'DELETE', 'cic_rel_rest_template_delete' ] ] as [ $plPath, $plM, $plCb ] ) {
	check( "plan templates: $plM $plPath is registered with cic_rel_rest_can and $plCb", (bool) preg_match( '#\'' . preg_quote( $plPath, '#' ) . "',\\s*\\[.*?'methods'             => '$plM',\\s*'permission_callback' => 'cic_rel_rest_can',\\s*'callback'            => '$plCb',#s", $plRest ) && 1 === substr_count( $plRest, "'$plCb'" ) );
	check( "plan templates: $plCb answers only through cic_rel_private()", '' !== fn_body( "$core/relationships/rest.php", $plCb ) && substr_count( fn_body( "$core/relationships/rest.php", $plCb ), 'return ' ) === substr_count( fn_body( "$core/relationships/rest.php", $plCb ), 'return cic_rel_private(' ) );
}
$plArgs = block( $plRest, '= [ // each step an object', '[' );
check( 'plan templates: the template routes take steps as an array of objects', false !== strpos( $plRest, "\$tpl_in['steps']" ) && false !== strpos( $plArgs, "'type'  => 'array'" ) && false !== strpos( $plArgs, "'type'       => 'object'" ) );
check( 'plan templates: a step\'s checklist and links take a string before a list, so WordPress doesn\'t split the string at spaces', 2 === substr_count( $plArgs, "'type'  => [ 'string', 'array' ]" ) && false === strpos( $plArgs, "[ 'array', 'string' ]" ) );
check( 'plan templates: a template answers cic_plan_template() and uses, the count of cic_plan_uses()', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_template_answer' ), 'cic_plan_template( $id )' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_template_answer' ), "'uses' => count( cic_plan_uses( \$id ) )" ) );
check( 'plan templates: the routes write as the signed-in staff member', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_template_add' ), 'cic_plan_save( 0, ' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_template_save' ), 'get_current_user_id()' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_template_delete' ), 'cic_rel_deleted( cic_plan_delete(' ) );

// ---------- Relationships: starting an Event plan from a template ----------
$psAdm   = "$core/relationships/admin.php";
$psAdSrc = (string) file_get_contents( $psAdm );
$psAdd   = fn_body( $psAdm, 'cic_task_event_box_add' );
check( 'plan start: the Event box cic-tasks is titled Plan, calls cic_plan_box, in the side, only behind cic_rel_can(); cic_task_event_box is gone', before( $psAdd, 'cic_rel_can()', 'add_meta_box(' ) && false !== strpos( $psAdd, "add_meta_box( 'cic-tasks', 'Plan', 'cic_plan_box', 'ci_event', 'side'" ) && '' === fn_body( $psAdm, 'cic_task_event_box' ) );
$psSave = fn_body( $psAdm, 'cic_plan_box_save' );
check( 'plan start: cic_plan_box_save is hooked to save_post_ci_event after the Details box (priority 20)', false !== strpos( $psAdSrc, "add_action( 'save_post_ci_event', 'cic_plan_box_save', 20 );" ) );
check( 'plan start: cic_plan_box_save skips autosaves and revisions, then checks the cic_plan_box nonce and cic_rel_can() before it starts a plan', in_order( strpos( $psSave, 'DOING_AUTOSAVE' ), strpos( $psSave, 'wp_is_post_revision(' ), strpos( $psSave, "'cic_plan_box' )" ), strpos( $psSave, 'cic_rel_can()' ), strpos( $psSave, 'cic_plan_start(' ) ) && false !== strpos( $psSave, 'wp_verify_nonce(' ) );
check( 'plan start: cic_plan_box_save starts a plan only for a template, on an Event with none', in_order( strpos( $psSave, 'cic_plan_template(' ), strpos( $psSave, "cic_plan_of( 'event', " ), strpos( $psSave, "cic_plan_start( \$tpl, 'event', " ) ) );
$psBox = fn_body( $psAdm, 'cic_plan_box' ) . fn_body( $psAdm, 'cic_plan_lines' ) . fn_body( $psAdm, 'cic_plan_select' );
foreach ( [ 'Start a plan from a template', 'No plan', 'The steps are added when you save the Event.', 'No plan templates yet. Make one under ', 'Plan from ', 'Ticked by the site', 'Other tasks', 'Due dates are set when the ', 'Change the plan in My tasks', "wp_nonce_field( 'cic_plan_box', 'cic_plan_box_nonce' )" ] as $psW ) {
	check( "plan start: the Plan box has \"$psW\"", false !== strpos( $psBox, $psW ) );
}
check( 'plan start: the Plan box preselects the template of another Event in its Series', false !== strpos( $psBox, "'cic_ev_series'" ) && false !== strpos( $psBox, 'cic_event_series_members(' ) );
check( 'plan start: the plan lines escape every title and name', false !== strpos( $psBox, "esc_html( \$t['title'] )" ) && false === strpos( $psBox, 'echo $t' ) );
$psSec = fn_body( $psAdm, 'cic_plan_expo_section' );
check( 'plan start: the Expo screen\'s Plan section prints nothing without cic_rel_can(), and has the heading, "Start plan" and the admin-post form with its nonce', before( $psSec, 'if ( ! cic_rel_can() ) {', 'echo' ) && false !== strpos( $psSec, '>Plan</h3>' ) && false !== strpos( $psSec, 'Start plan' ) && false !== strpos( $psSec, "wp_nonce_field( 'cic_plan_start' )" ) && false !== strpos( $psSec, 'value="cic_plan_start"' ) && false !== strpos( $psSec, 'name="cic_plan_expo"' ) );
$psExpoAdm = "$core/expo/admin.php";
$psExpo    = fn_body( $psExpoAdm, 'cic_expo_admin_expo' );
check( 'plan start: cic_expo_admin_expo calls cic_plan_expo_section right after Details, before the portfolio review', in_order( strpos( $psExpo, '>Details</h3>' ), strpos( $psExpo, "if ( function_exists( 'cic_plan_expo_section' ) ) {\n\t\tcic_plan_expo_section( \$e );\n\t}" ), strpos( $psExpo, 'cic_expo_admin_review( $e );' ) ) );
$psNew = fn_body( $psExpoAdm, 'cic_expo_do_new' );
check( 'plan start: cic_expo_do_new fires cic_expo_saved with $was [] and the Expo read again, last', in_order( strpos( $psNew, 'cic_expo_memo_reset();' ), strpos( $psNew, "do_action( 'cic_expo_saved', \$id, [], cic_expo_get( \$id ) );" ), strrpos( $psNew, 'return [ true, $msg, $id ];' ) ) );
$psNewForm = fn_body( $psExpoAdm, 'cic_expo_admin_new' );
check( 'plan start: the new Expo form prints the cic_expo_new_fields action inside its form', in_order( strpos( $psNewForm, "cic_expo_form( 'new_expo'" ), strpos( $psNewForm, "do_action( 'cic_expo_new_fields' );" ), strpos( $psNewForm, 'Create Expo</button></p></form>' ) ) );
check( 'plan start: the new-Expo field is "Plan template" with "No plan", only for staff', false !== strpos( $psAdSrc, "add_action( 'cic_expo_new_fields', 'cic_plan_new_expo_field' );" ) && before( fn_body( $psAdm, 'cic_plan_new_expo_field' ), 'cic_rel_can()', 'echo' ) && false !== strpos( fn_body( $psAdm, 'cic_plan_new_expo_field' ), 'Plan template' ) && false !== strpos( fn_body( $psAdm, 'cic_plan_new_expo_field' ), 'No plan' ) );
$psMade = fn_body( $psAdm, 'cic_plan_expo_created' );
check( 'plan start: cic_plan_expo_created listens to cic_expo_saved and starts a plan only for a new Expo, staff, and a template', false !== strpos( $psAdSrc, "add_action( 'cic_expo_saved', 'cic_plan_expo_created', 10, 3 );" ) && in_order( strpos( $psMade, 'if ( $was ' ), strpos( $psMade, 'cic_rel_can()' ), strpos( $psMade, 'cic_plan_template(' ), strpos( $psMade, "cic_plan_start( \$tpl, 'expo', \$id, get_current_user_id() )" ) ) );
$psPost = fn_body( $psAdm, 'cic_plan_start_post' );
check( 'plan start: cic_plan_start_post is the admin-post handler, checks the cic_plan_start nonce and cic_rel_can() before it starts', false !== strpos( $psAdSrc, "add_action( 'admin_post_cic_plan_start', 'cic_plan_start_post' );" ) && in_order( strpos( $psPost, "check_admin_referer( 'cic_plan_start' );" ), strpos( $psPost, 'cic_rel_can()' ), strpos( $psPost, 'cic_plan_start(' ) ) );
$psStart = fn_body( $plFile, 'cic_plan_start' );
$psAdd   = fn_body( $plFile, 'cic_plan_add_step' );
$psGone  = fn_body( $plFile, 'cic_plan_gone' );
check( 'plan start: cic_plan_start refuses a gone template (cic_plan_gone(): cic_rel_missing, fields.template), a gone Event or Expo, and one with a plan, before it writes', in_order( strpos( $psStart, 'cic_plan_template( $tpl )' ), strpos( $psStart, 'cic_plan_gone()' ), strpos( $psStart, 'cic_rel_missing()' ), strpos( $psStart, 'cic_plan_of( $kind, $id )' ), strpos( $psStart, 'cic_plan_add_step(' ) ) && false !== strpos( $psStart, "'This Event already has a plan.'" ) && false !== strpos( $psStart, "'This Expo already has a plan.'" ) && false !== strpos( $psGone, 'cic_rel_missing()' ) && false !== strpos( $psGone, 'That template isn’t there any more.' ) );
check( 'plan start: each step becomes a task with cic_task_add() in cic_plan_add_step(), its plan meta written after, never through cic_task_update()', in_order( strpos( $psAdd, 'cic_task_add(' ), strpos( $psAdd, "'cic_task_tpl'" ), strpos( $psAdd, "'cic_task_step'" ) ) && false !== strpos( $psAdd, "'cic_task_offset'" ) && false !== strpos( $psAdd, "'cic_task_check'" ) && false === strpos( $psAdd . $psStart, 'cic_task_update(' ) );
check( 'plan start: a step\'s due is cic_plan_due() of the event day, its owner the step\'s when staff, else $by', false !== strpos( $psAdd, 'cic_plan_due( $day, ' ) && false !== strpos( $psStart, 'cic_plan_event_day( $kind, $id )' ) && false !== strpos( $psAdd, 'cic_task_owner_ok(' ) );
check( 'plan start: cic_plan_start ends by calling cic_plan_verify() when it exists', in_order( strpos( $psStart, 'cic_plan_add_step(' ), strpos( $psStart, "if ( function_exists( 'cic_plan_verify' ) ) {" ), strpos( $psStart, 'cic_plan_verify( $kind, $id );' ) ) );
check( 'plan start: a template with no steps is refused under fields.template, before the Event is checked', in_order( strpos( $psStart, 'cic_plan_template( $tpl )' ), strpos( $psStart, "if ( ! \$t['steps'] ) {" ), strpos( $psStart, "'This template has no steps yet.'" ), strpos( $psStart, 'cic_plan_of( $kind, $id )' ) ) && false !== strpos( $psStart, "[ 'template' => 'This template has no steps yet.' ]" ) );
$psBoxFn = fn_body( $psAdm, 'cic_plan_box' );
check( 'plan start: the Plan box skips the Series preselect once declined, and says what it preselected in cic_plan_offered', false !== strpos( $psBoxFn, "'1' !== get_post_meta( \$id, '_cic_plan_declined', true )" ) && before( $psBoxFn, '_cic_plan_declined', 'cic_event_series_members(' ) && false !== strpos( $psBoxFn, 'name="cic_plan_offered" value="\' . (int) $sel' ) );
check( 'plan start: saving "No plan" over a preselect records _cic_plan_declined \'1\', after the nonce and permission checks', in_order( strpos( $psSave, 'wp_verify_nonce(' ), strpos( $psSave, "absint( \$_POST['cic_plan_offered'] ?? 0 )" ), strpos( $psSave, "update_post_meta( \$post_id, '_cic_plan_declined', '1' );" ), strpos( $psSave, 'cic_plan_start(' ) ) );
$psOf = fn_body( $plFile, 'cic_plan_of' );
check( 'plan start: cic_plan_of reads cic_task_tpl of any task about the Event or Expo', false !== strpos( $psOf, "'cic_task_tpl'" ) && false !== strpos( $psOf, "'cic_task_' . \$kind" ) && false !== strpos( $psOf, "'EXISTS'" ) );
$psRest = fn_body( "$core/relationships/rest.php", 'cic_rel_rest_plan_start' );
check( 'plan start: POST /rel/plans is registered with cic_rel_rest_can and cic_rel_rest_plan_start, and answers only through cic_rel_private(), 201 when made', (bool) preg_match( "#'/rel/plans',\\s*\\[\\s*'methods'             => 'POST',\\s*'permission_callback' => 'cic_rel_rest_can',\\s*'callback'            => 'cic_rel_rest_plan_start',#s", $plRest ) && '' !== $psRest && substr_count( $psRest, 'return ' ) === substr_count( $psRest, 'return cic_rel_private(' ) && false !== strpos( $psRest, ', 201 )' ) && false !== strpos( $psRest, 'get_current_user_id()' ) );

// ---------- Relationships: plans that follow ----------
$pfFile = "$core/relationships/plan-follow.php";
if ( is_file( $pfFile ) ) {
	lift( $pfFile, 'cic_plan_check_met' );
}
$pfMet = fn( string $c, array $f ) => function_exists( 'cic_plan_check_met' ) && cic_plan_check_met( $c, $f + [ 'kind' => 'expo', 'reg_open' => false, 'confirmed' => 0, 'pending' => 0, 'approved' => 0, 'waiting' => 0, 'has_review' => false ] );
check( 'plan follow: reg_open is met when registration is open, and not otherwise', $pfMet( 'reg_open', [ 'reg_open' => true ] ) && ! $pfMet( 'reg_open', [] ) && $pfMet( 'reg_open', [ 'kind' => 'event', 'reg_open' => true ] ) );
check( 'plan follow: exhibitors on an Expo is met with 2 confirmed and none pending', $pfMet( 'exhibitors', [ 'confirmed' => 2 ] ) );
check( 'plan follow: exhibitors is not met with one pending, or none confirmed', ! $pfMet( 'exhibitors', [ 'confirmed' => 2, 'pending' => 1 ] ) && ! $pfMet( 'exhibitors', [ 'confirmed' => 0 ] ) );
check( 'plan follow: exhibitors on an Event is never met', ! $pfMet( 'exhibitors', [ 'kind' => 'event', 'confirmed' => 2 ] ) );
check( 'plan follow: reviewers is met with 1 approved, none waiting and a Review Event', $pfMet( 'reviewers', [ 'approved' => 1, 'has_review' => true ] ) && $pfMet( 'reviewers', [ 'kind' => 'event', 'approved' => 1, 'has_review' => true ] ) );
check( 'plan follow: reviewers is not met with one waiting, or no Review Event, or none approved', ! $pfMet( 'reviewers', [ 'approved' => 1, 'waiting' => 1, 'has_review' => true ] ) && ! $pfMet( 'reviewers', [ 'approved' => 1 ] ) && ! $pfMet( 'reviewers', [ 'has_review' => true ] ) );
check( 'plan follow: no check, or one not in CIC_PLAN_CHECKS, is never met', ! $pfMet( '', [ 'reg_open' => true, 'confirmed' => 2, 'approved' => 1, 'has_review' => true ] ) && ! $pfMet( 'other', [ 'reg_open' => true ] ) );
check( 'plan follow: the module loads plan-follow right after plans', false !== strpos( $relMain, "'plans', 'plan-follow'," ) );
$pfAfter = fn_body( "$core/events/lifecycle.php", 'cic_event_after_save' );
check( 'plan follow: cic_event_after_save fires cic_event_saved with the facts read again, after its last cic_event_put_time_back()', in_order( strrpos( $pfAfter, 'cic_event_put_time_back(' ), strpos( $pfAfter, "do_action( 'cic_event_saved', \$id, \$old, cic_event_facts( \$id ) );" ) ) );
$pfSave = fn_body( "$core/expo/admin.php", 'cic_expo_do_save' );
check( 'plan follow: cic_expo_do_save fires cic_expo_saved with the Expo read again after a memo reset', in_order( strpos( $pfSave, 'cic_expo_locked(' ), strrpos( $pfSave, 'cic_expo_memo_reset();' ), strpos( $pfSave, "do_action( 'cic_expo_saved', \$expo_id, \$was, cic_expo_get( \$expo_id ) );" ) ) );
$pfAct = fn_body( "$core/expo/registrations.php", 'cic_expo_reg_act' );
check( 'plan follow: cic_expo_reg_act fires cic_expo_reg_changed after the status is written', in_order( strpos( $pfAct, '$wpdb->update(' ), strpos( $pfAct, "do_action( 'cic_expo_reg_changed', (int) \$out['expo_id'] );" ) ) );
$pfDaily = block( (string) file_get_contents( "$core/accounts/core.php" ), "'cic_acct_daily',\n\tfunction" );
check( 'plan follow: the daily run calls cic_plan_tick( time() ) before cic_task_tick, guarded by function_exists, so a step it ticks is not emailed that run', in_order( strpos( $pfDaily, "if ( function_exists( 'cic_plan_tick' ) ) {" ), strpos( $pfDaily, 'cic_plan_tick( time() );' ), strpos( $pfDaily, "if ( function_exists( 'cic_task_tick' ) ) {" ), strpos( $pfDaily, 'cic_task_tick( time() );' ) ) );
$pfVerify = is_file( $pfFile ) ? fn_body( $pfFile, 'cic_plan_verify' ) : '';
check( 'plan follow: cic_plan_verify ticks through cic_task_update() as the site (by 0, $spawn false), then marks cic_task_auto', (bool) preg_match( "/cic_task_update\\( \\\$t, \\[ 'status' => 'done' \\], 0, false \\)/", $pfVerify ) && in_order( strpos( $pfVerify, 'cic_task_update(' ), strpos( $pfVerify, "update_post_meta( \$t, 'cic_task_auto', '1' );" ) ) );
$pfMoved = is_file( $pfFile ) ? fn_body( $pfFile, 'cic_plan_moved' ) : '';
$pfOpen  = is_file( $pfFile ) ? fn_body( $pfFile, 'cic_plan_open_steps' ) : '';
check( 'plan follow: cic_plan_open_steps reads only open tasks with cic_task_tpl about the Event or Expo', false !== strpos( $pfOpen, "'cic_task_tpl'" ) && false !== strpos( $pfOpen, "'cic_task_' . \$kind" ) && (bool) preg_match( "/'key'\s+=> 'cic_task_status',\s*'value' => 'open',/", $pfOpen ) );
check( 'plan follow: cic_plan_moved changes only open plan steps, through cic_task_update() with $spawn false', false !== strpos( $pfMoved, 'cic_plan_open_steps( $kind, $id )' ) &&(bool) preg_match( '/cic_task_update\( \$t, \[ \'due\' => \$due \], 0, false \)/', $pfMoved ) );
check( 'plan follow: a staff reopen clears cic_task_auto', false !== strpos( fn_body( "$core/relationships/tasks.php", 'cic_task_update' ), "delete_post_meta( \$id, 'cic_task_auto' );" ) );
$pfStatus = is_file( $pfFile ) ? fn_body( $pfFile, 'cic_plan_on_event_status' ) : '';
check( 'plan follow: a first publish (_cic_ev_first) is not verified on the transition, only once its Details save goes through (R-T4-13)', in_order( strpos( $pfStatus, "metadata_exists( 'post', (int) \$post->ID, '_cic_ev_first' )" ), strpos( $pfStatus, 'return;', (int) strpos( $pfStatus, '_cic_ev_first' ) ), strpos( $pfStatus, "cic_plan_verify( 'event', " ) ) );
check( 'plan follow: events/store.php marks a first publish at transition_post_status priority 10, before the plan listener (30)', false !== strpos( (string) file_get_contents( "$core/events/store.php" ), "update_post_meta( (int) \$post->ID, '_cic_ev_first', 1 );" ) && (bool) preg_match( "/update_post_meta\\( \\(int\\) \\\$post->ID, '_cic_ev_first', 1 \\);.*?\\},\\s*10,\\s*3\\s*\\);/s", (string) file_get_contents( "$core/events/store.php" ) ) );
$pfSrc = is_file( $pfFile ) ? (string) file_get_contents( $pfFile ) : '';
foreach ( [ "add_action( 'cic_event_saved', 'cic_plan_on_event_saved', 10, 3 );", "add_action( 'cic_expo_saved', 'cic_plan_on_expo_saved', 20, 3 );", "add_action( 'cic_expo_reg_changed', 'cic_plan_on_reg_changed' );", "add_action( 'cic_rev_reviewer_status', 'cic_plan_on_reviewer_status', 20, 2 );", "add_action( 'transition_post_status', 'cic_plan_on_event_status', 30, 3 );" ] as $pfHook ) {
	check( "plan follow: plan-follow.php has $pfHook", false !== strpos( $pfSrc, $pfHook ) );
}

// ---------- Relationships: Apply to upcoming Events ----------
if ( '' !== $plSrc && preg_match( '/^function cic_plan_diff\s*\(/m', $plSrc ) ) {
	lift( $plFile, 'cic_plan_diff' );
}
$apStep = fn( array $s = [] ) => $s + [ 'key' => 'aaaa1111', 'title' => 'Book the room', 'offset' => -14, 'owner' => 0, 'notes' => 'Ask facilities.', 'checklist' => [ 'A', 'B' ], 'links' => [ [ 'url' => 'https://example.com/', 'label' => 'Rooms' ] ], 'check' => '' ];
$apRow  = fn( int $id, array $s, string $due, array $r = [] ) => $r + [ 'id' => $id, 'title' => $s['title'], 'notes' => $s['notes'], 'status' => 'open', 'due' => $due, 'owner' => 5, 'checklist' => array_map( fn( $t ) => [ 't' => $t, 'done' => false ], $s['checklist'] ), 'links' => $s['links'], 'plan' => [ 'step' => $s['key'], 'offset' => $s['offset'], 'check' => $s['check'] ] ];
$apDiff = fn( array $steps, array $tasks, string $day ) => function_exists( 'cic_plan_diff' ) ? cic_plan_diff( $steps, $tasks, $day ) : null;
$apNone = [ 'update' => [], 'add' => [] ];
$apS    = $apStep();
$apOld  = $apRow( 7, $apS, '2027-03-27' );
check( 'apply: cic_plan_diff exists in plans.php', function_exists( 'cic_plan_diff' ) );
check( 'apply: an unchanged step yields no entry', $apNone === $apDiff( [ $apS ], [ $apOld ], '2027-04-10' ) );
check( 'apply: a step changed in title, with an open task, is one update with only title', [ 'update' => [ 7 => [ 'title' => 'Book the hall' ] ], 'add' => [] ] === $apDiff( [ $apStep( [ 'title' => 'Book the hall' ] ) ], [ $apOld ], '2027-04-10' ) );
check( 'apply: the same with the task done yields nothing', $apNone === $apDiff( [ $apStep( [ 'title' => 'Book the hall' ] ) ], [ $apRow( 7, $apS, '2027-03-27', [ 'status' => 'done' ] ) ], '2027-04-10' ) );
$apNew = $apStep( [ 'key' => 'bbbb2222', 'title' => 'Order food' ] );
check( 'apply: a new step key is one add, the step as it is', [ 'update' => [], 'add' => [ $apNew ] ] === $apDiff( [ $apS, $apNew ], [ $apOld ], '2027-04-10' ) );
check( 'apply: a done task still counts as its step being there (no add)', $apNone === $apDiff( [ $apS ], [ $apRow( 7, $apS, '2027-03-27', [ 'status' => 'done', 'title' => 'Old' ] ) ], '2027-04-10' ) );
check( 'apply: a task whose key isn\'t in the steps yields nothing', $apNone === $apDiff( [ $apS ], [ $apOld, $apRow( 8, $apStep( [ 'key' => 'zzzz9999', 'title' => 'Gone' ] ), '' ) ], '2027-04-10' ) );
check( 'apply: offset -14 to -7 on event day 2027-04-10 updates offset -7 and due 2027-04-03', [ 'update' => [ 7 => [ 'offset' => -7, 'due' => '2027-04-03' ] ], 'add' => [] ] === $apDiff( [ $apStep( [ 'offset' => -7 ] ) ], [ $apOld ], '2027-04-10' ) );
check( 'apply: with no event day the offset changes and due stays out', [ 'update' => [ 7 => [ 'offset' => -7 ] ], 'add' => [] ] === $apDiff( [ $apStep( [ 'offset' => -7 ] ) ], [ $apRow( 7, $apS, '' ) ], '' ) );
check( 'apply: a due staff moved is put back to the event day plus the offset (ruling 10)', [ 'update' => [ 7 => [ 'due' => '2027-03-27' ] ], 'add' => [] ] === $apDiff( [ $apS ], [ $apRow( 7, $apS, '2027-03-30' ) ], '2027-04-10' ) );
check( 'apply: an offset removed takes the due date away', [ 'update' => [ 7 => [ 'offset' => null, 'due' => '' ] ], 'add' => [] ] === $apDiff( [ $apStep( [ 'offset' => null ] ) ], [ $apOld ], '2027-04-10' ) );
check( 'apply: a step with no offset takes away a due date staff set (no offset, no due date; ruling 10)', [ 'update' => [ 7 => [ 'due' => '' ] ], 'add' => [] ] === $apDiff( [ $apStep( [ 'offset' => null ] ) ], [ $apRow( 7, $apStep( [ 'offset' => null ] ), '2027-03-30' ) ], '2027-04-10' ) );
$apDone = $apRow( 7, $apS, '2027-03-27', [ 'checklist' => [ [ 't' => 'A', 'done' => true ], [ 't' => 'B', 'done' => false ] ] ] );
check( 'apply: checklist A, B to A, C with A done is A done, C not', [ 'update' => [ 7 => [ 'checklist' => [ [ 't' => 'A', 'done' => true ], [ 't' => 'C', 'done' => false ] ] ] ], 'add' => [] ] === $apDiff( [ $apStep( [ 'checklist' => [ 'A', 'C' ] ] ) ], [ $apDone ], '2027-04-10' ) );
check( 'apply: an unchanged checklist with an item done yields no entry', $apNone === $apDiff( [ $apS ], [ $apDone ], '2027-04-10' ) );
check( 'apply: owner 0 in the step never yields owner', $apNone === $apDiff( [ $apS ], [ $apRow( 7, $apS, '2027-03-27', [ 'owner' => 9 ] ) ], '2027-04-10' ) );
check( 'apply: a step owner who differs yields owner; the same owner doesn\'t', [ 'update' => [ 7 => [ 'owner' => 3 ] ], 'add' => [] ] === $apDiff( [ $apStep( [ 'owner' => 3 ] ) ], [ $apOld ], '2027-04-10' ) && $apNone === $apDiff( [ $apStep( [ 'owner' => 5 ] ) ], [ $apOld ], '2027-04-10' ) );
check( 'apply: notes, links and check that differ each yield their key only', [ 'update' => [ 7 => [ 'notes' => 'N', 'links' => [], 'check' => 'reg_open' ] ], 'add' => [] ] === $apDiff( [ $apStep( [ 'notes' => 'N', 'links' => [], 'check' => 'reg_open' ] ) ], [ $apOld ], '2027-04-10' ) );
$apFn = '' !== $plSrc && preg_match( '/^function cic_plan_apply\s*\(/m', $plSrc ) ? fn_body( $plFile, 'cic_plan_apply' ) : '';
check( 'apply: cic_plan_apply writes through cic_task_update() with $spawn false, adds through cic_plan_add_step(), logs plan_template_applied, then verifies each', in_order( strpos( $apFn, 'cic_plan_uses( $tpl )' ), strpos( $apFn, 'cic_plan_diff(' ), strpos( $apFn, ', $by, false )' ), strpos( $apFn, 'cic_plan_add_step(' ), strpos( $apFn, "cic_log( 'plan_template_applied', 0, " ), strpos( $apFn, 'cic_plan_verify(' ) ) && false === strpos( $apFn, 'wp_delete_post' ) );
check( 'apply: only a staff step owner reaches the diff', false !== strpos( $apFn, 'cic_task_owner_ok(' ) && before( $apFn, 'cic_task_owner_ok(', 'cic_plan_diff(' ) );
check( 'apply: a step whose key is in $dropped (deleted from this plan) is never added; another new step still is', [ 'update' => [], 'add' => [ $apNew ] ] === ( function_exists( 'cic_plan_diff' ) ? cic_plan_diff( [ $apS, $apNew, $apStep( [ 'key' => 'cccc3333', 'title' => 'Gone' ] ) ], [ $apOld ], '2027-04-10', [ 'cccc3333' ] ) : null ) && $apNone === ( function_exists( 'cic_plan_diff' ) ? cic_plan_diff( [ $apS ], [], '2027-04-10', [ 'aaaa1111' ] ) : null ) );
check( 'apply: cic_plan_apply passes each plan\'s cic_plan_dropped() to the diff', false !== strpos( $apFn, "cic_plan_diff( \$steps, array_map( 'cic_task_row', cic_plan_tasks( \$tpl, \$u['kind'], \$u['id'] ) ), \$day, cic_plan_dropped( \$tpl, \$u['kind'], \$u['id'] ) )" ) );
$apDrop = '' !== $plSrc && preg_match( '/^function cic_plan_drop\s*\(/m', $plSrc ) ? fn_body( $plFile, 'cic_plan_drop' ) : '';
check( 'apply: cic_plan_drop keeps the deleted steps on the template, in cic_tpl_dropped by "{kind}:{id}", each key once, and an empty key forgets the plan\'s', false !== strpos( $apDrop, "'ci_plan_tpl' !== get_post_type( \$tpl )" ) && false !== strpos( $apDrop, "\$kind . ':' . \$id" ) && false !== strpos( $apDrop, "update_post_meta( \$tpl, 'cic_tpl_dropped', \$all )" ) && false !== strpos( $apDrop, 'unset( $all[ $plan ] )' ) && false !== strpos( $apDrop, 'in_array( $key, ' ) );
$apStart = '' !== $plSrc ? fn_body( $plFile, 'cic_plan_start' ) : '';
check( 'apply: starting a plan forgets the steps once deleted from that Event\'s or Expo\'s plan, before adding any', in_order( strpos( $apStart, 'cic_plan_of( $kind, $id )' ), strpos( $apStart, "cic_plan_drop( \$tpl, \$kind, \$id, '' );" ), strpos( $apStart, 'cic_plan_add_step(' ) ) );
$apDel = fn_body( "$core/relationships/tasks.php", 'cic_task_delete' );
check( 'apply: cic_task_delete remembers a deleted plan step (cic_task_tpl and cic_task_step) on its Event, else its Expo, only once WordPress deleted it', in_order( strpos( $apDel, "get_post_meta( \$id, 'cic_task_tpl', true )" ), strpos( $apDel, 'wp_delete_post( $id, true )' ), strpos( $apDel, 'cic_plan_drop( $tpl, $plan[0], $plan[1], $step );' ), strpos( $apDel, "cic_log( 'task_deleted'" ) ) && false !== strpos( $apDel, "\$event ? [ 'event', \$event ] : [ 'expo', " ) );
check( 'apply: cic_tpl_dropped lives only on ci_plan_tpl, which uninstall wipes', false !== strpos( (string) file_get_contents( "$core/uninstall-wipe.php" ), "'ci_plan_tpl'" ) );
$apUpd = fn_body( "$core/relationships/tasks.php", 'cic_task_update' );
check( 'tasks (phase 7): cic_task_update refuses an event or expo that differs from a plan step\'s, under that field, before the about checks', in_order( strpos( $apUpd, "if ( (int) get_post_meta( \$id, 'cic_task_tpl', true ) ) {" ), strpos( $apUpd, "\$about[ \$k ] !== (int) get_post_meta( \$id, 'cic_task_' . \$k, true )" ), strpos( $apUpd, "'This step belongs to a plan, so it stays with its Event or Expo.'" ), strpos( $apUpd, 'cic_task_about_ok(' ) ) );
check( 'import (phase 7): a tasks row changing a plan step\'s Event is a problem with the same words', false !== strpos( fn_body( "$core/relationships/import.php", 'cic_imp_plan_task' ), "isset( \$changes['event'] ) && (int) get_post_meta( \$id, 'cic_task_tpl', true )" ) && false !== strpos( fn_body( "$core/relationships/import.php", 'cic_imp_plan_task' ), "'This step belongs to a plan, so it stays with its Event or Expo.'" ) );
check( 'plans: the loops over task IDs read their meta in one query (cic_plan_uses, cic_plan_tick, cic_plan_open_steps) or their posts and meta (cic_plan_tasks, cic_plan_step_rows, cic_plan_templates)', in_order( strpos( fn_body( $plFile, 'cic_plan_uses' ), 'update_meta_cache( \'post\', $tasks );' ), strpos( fn_body( $plFile, 'cic_plan_uses' ), 'foreach ( $tasks as $t )' ) ) && in_order( strpos( fn_body( "$core/relationships/plan-follow.php", 'cic_plan_tick' ), 'update_meta_cache( \'post\', $ids );' ), strpos( fn_body( "$core/relationships/plan-follow.php", 'cic_plan_tick' ), 'foreach ( $ids as $t )' ) ) && false !== strpos( fn_body( "$core/relationships/plan-follow.php", 'cic_plan_open_steps' ), 'update_meta_cache( \'post\', $ids );' ) && false !== strpos( fn_body( $plFile, 'cic_plan_tasks' ), '_prime_post_caches( $ids, false, true );' ) && false !== strpos( fn_body( "$core/relationships/admin.php", 'cic_plan_step_rows' ), '_prime_post_caches( $ids, false, true );' ) && false !== strpos( fn_body( $plFile, 'cic_plan_templates' ), '_prime_post_caches( $ids, false, true );' ) );
$apDup = fn_body( "$core/events/series.php", 'cic_event_duplicate' );
$apBox = fn_body( "$core/relationships/admin.php", 'cic_plan_box' );
check( 'plans: a duplicate records the Event it was copied from (_cic_ev_dup_of), and the Plan box preselects that Event\'s template first, while it is still in the Series', false !== strpos( $apDup, "update_post_meta( \$copy, '_cic_ev_dup_of', \$id );" ) && in_order( strpos( $apBox, "get_post_meta( \$id, '_cic_ev_dup_of', true )" ), strpos( $apBox, "get_post_meta( \$dup, 'cic_ev_series', true ) === \$series" ), strpos( $apBox, 'cic_event_series_members( $series, $id )' ) ) );
$apRest = fn_body( "$core/relationships/rest.php", 'cic_rel_rest_template_apply' );
check( 'apply: POST /rel/templates/{id}/apply is registered with cic_rel_rest_can and answers through cic_rel_private()', (bool) preg_match( "#'/rel/templates/\(\?P<id>\\\\d\+\)/apply',\s*\[\s*'methods'\s*=> 'POST',\s*'permission_callback' => 'cic_rel_rest_can',\s*'callback'\s*=> 'cic_rel_rest_template_apply',#", (string) file_get_contents( "$core/relationships/rest.php" ) ) && false !== strpos( $apRest, 'cic_rel_private(' ) && false !== strpos( $apRest, 'cic_plan_apply( (int) $r[\'id\'], get_current_user_id() )' ) );

// ---------- Relationships: the private calendar link of a person's tasks ----------
$tfFile = "$core/relationships/task-feed.php";
$tfSrc  = (string) @file_get_contents( $tfFile );
check( 'task feed: the module loads task-feed right after task-mail', false !== strpos( $tpLoop, "'task-mail', 'task-feed', " ) );
check( 'task feed: inc/relationships/task-feed.php exists', '' !== $tfSrc );
if ( '' !== $tfSrc ) {
	foreach ( [ 'cic_task_feed_parse', 'cic_task_feed_entries' ] as $tfFn ) lift( $tfFile, $tfFn );
	lift( "$core/relationships/task-mail.php", 'cic_task_about_line' );
	lift( "$core/events.php", 'cic_ev_tz' );
	if ( ! function_exists( 'admin_url' ) ) eval( 'function admin_url( $p = "" ) { return "https://example.com/wp-admin/" . $p; }' );
	$tfTok = str_repeat( 'aB3', 10 ) . 'xy';
	check( 'task feed: parse accepts {digits}-{32 letters and digits}', [ 12, $tfTok ] === cic_task_feed_parse( '12-' . $tfTok ) );
	check( 'task feed: parse refuses a short token, a long one, extra parts, a non-numeric user, a bad character and nothing', [ 0, '' ] === cic_task_feed_parse( '12-' . substr( $tfTok, 1 ) ) && [ 0, '' ] === cic_task_feed_parse( '12-' . $tfTok . 'z' ) && [ 0, '' ] === cic_task_feed_parse( '12-' . $tfTok . '-x' ) && [ 0, '' ] === cic_task_feed_parse( 'ab-' . $tfTok ) && [ 0, '' ] === cic_task_feed_parse( '12-' . substr( $tfTok, 1 ) . '!' ) && [ 0, '' ] === cic_task_feed_parse( '' ) && [ 0, '' ] === cic_task_feed_parse( '-' . $tfTok ) && [ 0, '' ] === cic_task_feed_parse( "12-$tfTok\n" ) );
	$tfRows = [
		[ 'id' => 7, 'title' => 'Call Dana, re: "portfolio"; then', 'due' => '2026-12-09', 'status' => 'open', 'notes' => "first line\nsecond line", 'eventName' => '', 'orgName' => 'Acme', 'contactName' => 'Dana' ],
		[ 'id' => 8, 'title' => 'Done one', 'due' => '2026-12-09', 'status' => 'done', 'notes' => '', 'eventName' => '', 'orgName' => '', 'contactName' => '' ],
		[ 'id' => 9, 'title' => 'No date', 'due' => '', 'status' => 'open', 'notes' => '', 'eventName' => '', 'orgName' => '', 'contactName' => '' ],
	];
	$tfEnt = cic_task_feed_entries( $tfRows, 'careers.example' );
	check( 'task feed: entries skip done rows and rows without a due date', 1 === count( $tfEnt ) && 'task-7@careers.example' === $tfEnt[0]['uid'] );
	$tfE = $tfEnt[0] ?? [];
	check( 'task feed: an entry is all day on the due date in the site\'s zone, with the task\'s title and link', ! empty( $tfE['allday'] ) && '2026-12-09 12:00' === ( new DateTimeImmutable( '@' . ( $tfE['start'] ?? 0 ) ) )->setTimezone( cic_ev_tz() )->format( 'Y-m-d H:i' ) && $tfE['title'] === $tfRows[0]['title'] && $tfE['tz'] instanceof DateTimeZone && false !== strpos( (string) ( $tfE['url'] ?? '' ), 'page=cic-relationships&tab=tasks#task-7' ) );
	check( 'task feed: the description is the about line, then the notes, trimmed (the calendar entry adds the link)', "It’s about Acme, Dana.\n\nfirst line\nsecond line" === ( $tfE['desc'] ?? '' ) );
	$tfIcs = cic_event_cal_text( array_map( 'cic_event_cal_entry', $tfEnt ), 'My tasks · Careers & Industry' );
	check( 'task feed: the calendar text escapes commas, semicolons and line breaks, and dates the entry', false !== strpos( $tfIcs, 'SUMMARY:Call Dana\, re: "portfolio"\; then' ) && false !== strpos( $tfIcs, 'first line\nsecond line' ) && false !== strpos( $tfIcs, 'DTSTART;VALUE=DATE:20261209' ) && false !== strpos( $tfIcs, 'DTEND;VALUE=DATE:20261210' ) && false === strpos( $tfIcs, 'Done one' ) );
	$tfMod = cic_task_feed_entries( [ [ 'id' => 5, 'title' => 'T', 'due' => '2026-12-09', 'status' => 'open', 'modified' => 1796000000 ] ], 'careers.example' );
	check( 'task feed: an entry carries the task\'s modified time, so DTSTAMP and LAST-MODIFIED are not the due date', 1796000000 === ( $tfMod[0]['modified'] ?? 0 ) && false !== strpos( cic_event_cal_text( array_map( 'cic_event_cal_entry', $tfMod ), 'x' ), 'LAST-MODIFIED:' . gmdate( 'Ymd\THis\Z', 1796000000 ) ) );
	$tfServe = fn_body( $tfFile, 'cic_task_feed_serve' );
	check( 'task feed: serve acts only for cic_tasks, compares with hash_equals, and asks cic_rel_on() and cic_rel_can()', '' !== $tfServe && in_order( strpos( $tfServe, "isset( \$_GET['cic_tasks'] )" ), strpos( $tfServe, 'hash_equals(' ), strpos( $tfServe, 'cic_rel_can(' ) ) && false !== strpos( $tfServe, 'cic_rel_on()' ) );
	check( 'task feed: serve answers 404 "Not found." as text/plain, never cached, and the calendar 200 no-store, private with noindex', false !== strpos( $tfServe, 'status_header( 404 )' ) && false !== strpos( $tfServe, 'Not found.' ) && false !== strpos( $tfServe, 'Content-Type: text/plain' ) && false !== strpos( $tfServe, 'text/calendar; charset=utf-8' ) && 2 <= substr_count( $tfServe, 'Cache-Control: no-store, private' ) && false !== strpos( $tfServe, 'X-Robots-Tag: noindex' ) );
	check( 'task feed: nothing here uses the public sender cic_event_cal_send()', false === strpos( $tfSrc, 'cic_event_cal_send(' ) );
	check( 'task feed: serve is on parse_request at priority 1 and exits', (bool) preg_match( "/add_action\( 'parse_request', 'cic_task_feed_serve', 1 \);/", $tfSrc ) && false !== strpos( $tfServe, 'exit;' ) );
	check( 'task feed: the token is wp_generate_password( 32, false ) in the cic_task_feed user meta, and there is a url function', false !== strpos( fn_body( $tfFile, 'cic_task_feed_token' ), 'wp_generate_password( 32, false )' ) && false !== strpos( fn_body( $tfFile, 'cic_task_feed_token' ), "'cic_task_feed'" ) && false !== strpos( $tfSrc, 'function cic_task_feed_url(' ) );
}
$tfRest = (string) file_get_contents( "$core/relationships/rest.php" );
check( 'task feed: GET and POST /rel/tasks/feed are registered with cic_rel_rest_can and cic_rel_rest_task_feed', (bool) preg_match( "#'/rel/tasks/feed',\s*\[\s*\[\s*'methods'             => 'GET',\s*'permission_callback' => 'cic_rel_rest_can',\s*'callback'            => 'cic_rel_rest_task_feed',\s*'args'                => \[\],\s*\],\s*\[\s*'methods'             => 'POST',\s*'permission_callback' => 'cic_rel_rest_can',\s*'callback'            => 'cic_rel_rest_task_feed',\s*'args'                => \[\],#", $tfRest ) );
check( 'task feed: the route answers { url } through cic_rel_private(), resetting only on POST', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_task_feed' ), "'POST' === \$r->get_method()" ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_task_feed' ), "cic_rel_private( [ 'url' => " ) );
check( 'task feed: window.cicRel.feed is true', false !== strpos( fn_body( "$core/relationships/page.php", 'cic_rel_page_config' ), "'feed'        => true" ) );
$tfJs = (string) file_get_contents( "$ROOT/careers-industry-core/assets/relationships-tasks.js" );
check( 'task feed: My tasks draws the calendar section into #cic-rel-feed with its wording', false !== strpos( $tfJs, 'cic-rel-feed' ) && false !== strpos( $tfJs, 'Your calendar link' ) && false !== strpos( $tfJs, 'Subscribe to this link in Outlook to see your open tasks with due dates on your calendar. Outlook checks it every few hours. Anyone with the link can see your tasks, so keep it to yourself.' ) && false !== strpos( $tfJs, 'Copy link' ) && false !== strpos( $tfJs, 'Copied.' ) && false !== strpos( $tfJs, 'Reset the link' ) && false !== strpos( $tfJs, 'Reset your calendar link? The old link stops working, and you’ll need to subscribe to the new one.' ) && false !== strpos( $tfJs, 'Reset. Subscribe to the new link in Outlook.' ) && false !== strpos( $tfJs, 'rel/tasks/feed' ) );

// ---------- Relationships: CSV ----------
$csvFile = "$core/relationships/csv.php";
$csvSrc  = (string) @file_get_contents( $csvFile );
check( 'csv: inc/relationships/csv.php exists', '' !== $csvSrc );
if ( '' !== $csvSrc ) {
	foreach ( [ 'CIC_IMP_KINDS', 'CIC_IMP_MAX_ROWS', 'CIC_IMP_MAX_BYTES' ] as $csvC ) {
		if ( ! defined( $csvC ) && preg_match( '/^const ' . $csvC . '\s*=\s*(.*?);/ms', $csvSrc, $csvM ) ) define( $csvC, eval( 'return ' . $csvM[1] . ';' ) );
	}
	foreach ( [ 'cic_imp_columns', 'cic_csv_unsafe', 'cic_csv_parse', 'cic_csv_write', 'cic_imp_header', 'cic_imp_list', 'cic_imp_flag', 'cic_imp_date', 'cic_imp_choice', 'cic_imp_name_key', 'cic_imp_merge', 'cic_imp_offset_cell' ] as $csvFn ) lift( $csvFile, $csvFn );
	check( 'csv: the kinds are Organizations, Contacts, Touchpoints, Staff tasks, Plan template steps in order, and the limits are 2000 rows and 3000000 bytes', defined( 'CIC_IMP_KINDS' ) && [ 'orgs' => 'Organizations', 'contacts' => 'Contacts', 'touchpoints' => 'Touchpoints', 'tasks' => 'Staff tasks', 'steps' => 'Plan template steps' ] === CIC_IMP_KINDS && defined( 'CIC_IMP_MAX_ROWS' ) && 2000 === CIC_IMP_MAX_ROWS && defined( 'CIC_IMP_MAX_BYTES' ) && 3000000 === CIC_IMP_MAX_BYTES );
	$csvBom = "\xEF\xBB\xBF";
	$csvBad = "That file can't be read as CSV. Save it as CSV UTF-8 and try again.";
	check( 'csv: parse strips a BOM, keeps spreadsheet row numbers, skips blank rows, reads quotes, commas and line breaks in quotes', [ [ 1 => [ 'name', 'website' ], 2 => [ 'Acme', 'https://acme.com' ], 4 => [ 'Smith, Jones', "line1\nline2" ] ], [], '' ] === cic_csv_parse( $csvBom . "name,website\r\nAcme,https://acme.com\r\n\r\n\"Smith, Jones\",\"line1\nline2\"\r\n" ) );
	check( 'csv: parse reads LF and CR line endings', [ 1 => [ 'a', 'b' ], 2 => [ 'c', 'd' ] ] === cic_csv_parse( "a,b\nc,d" )[0] && [ 1 => [ 'a', 'b' ], 2 => [ 'c', 'd' ] ] === cic_csv_parse( "a,b\rc,d" )[0] );
	check( 'csv: parse reads doubled quotes', [ 1 => [ 'a' ], 2 => [ 'say "hi"' ] ] === cic_csv_parse( "a\n\"say \"\"hi\"\"\"" )[0] );
	check( 'csv: parse splits on a semicolon header', [ 1 => [ 'name', 'email' ], 2 => [ 'Dana', 'dana@acme.com' ] ] === cic_csv_parse( "name;email\nDana;dana@acme.com" )[0] );
	check( 'csv: parse splits on a tab header', [ 1 => [ 'name', 'email' ], 2 => [ 'Dana', 'dana@acme.com' ] ] === cic_csv_parse( "name\temail\nDana\tdana@acme.com" )[0] );
	check( 'csv: parse takes the delimiter from the header (not the data, not inside quotes), and a comma on a tie', [ 1 => [ 'name', 'note' ], 2 => [ 'Dana', 'a,b,c' ] ] === cic_csv_parse( "name;note\nDana;a,b,c" )[0] && [ 1 => [ 'a;b', 'c' ] ] === cic_csv_parse( "\"a;b\",c" )[0] && [ 1 => [ 'a', 'b;c' ] ] === cic_csv_parse( "a,b;c" )[0] );
	[ $csvR, $csvN, $csvE ] = cic_csv_parse( "name\nJos\xE9" );
	check( 'csv: parse reads Windows-1252 and says so', 'José' === ( $csvR[2][0] ?? '' ) && [ "The file wasn't saved as UTF-8, so it was read as Windows-1252. Check accented letters in the preview." ] === $csvN && '' === $csvE );
	check( 'csv: parse of UTF-8 has no note', [] === cic_csv_parse( "name\nJos\xC3\xA9" )[1] );
	check( 'csv: parse removes the guard apostrophe only before = + - @, tab or return', '+1 217-555-0100' === ( cic_csv_parse( "name\n'+1 217-555-0100" )[0][2][0] ?? '' ) && "'hello" === ( cic_csv_parse( "name\n'hello" )[0][2][0] ?? '' ) && '=1' === ( cic_csv_parse( "name\n'=1" )[0][2][0] ?? '' ) );
	check( 'csv: parse trims cells', [ 1 => [ 'a', 'b' ], 2 => [ 'c d', 'e' ] ] === cic_csv_parse( " a , b \n c d ,e " )[0] );
	check( 'csv: parse of nothing, or only a blank line, is the read error', [ [], [], $csvBad ] === cic_csv_parse( '' ) && [ [], [], $csvBad ] === cic_csv_parse( "\r\n" ) && $csvBad === cic_csv_parse( $csvBom )[2] );
	$csvRows = [ [ 'name', 'note' ], [ '=SUM(1)', '@x' ], [ '-y', '+1 217' ], [ '-5', 'a "quote"' ], [ "two\nlines", '<img src=x onerror=alert(1)>' ], [ 'Smith, Jones', 'ünï' ] ];
	$csvOut  = cic_csv_write( $csvRows );
	check( 'csv: a round trip gives the rows back', array_combine( range( 1, count( $csvRows ) ), $csvRows ) === cic_csv_parse( $csvOut )[0] );
	check( 'csv: write starts with the BOM, guards formulas, ends each line with CRLF', str_starts_with( $csvOut, $csvBom ) && ( false !== strpos( $csvOut, "\"'=SUM(1)\"" ) || false !== strpos( $csvOut, "'=SUM(1)" ) ) && "\r\n" === substr( $csvOut, -2 ) && 6 === substr_count( $csvOut, "\r\n" ) );
	check( 'csv: write of nothing is only the BOM', $csvBom === cic_csv_write( [] ) );
	[ $csvMap, $csvUnk, $csvMiss ] = cic_imp_header( 'contacts', [ 'Name', 'E-mail', 'Class Year', 'shoe size', 'name' ] );
	check( 'csv: the header maps names ignoring case and spaces, lists unknown names as written, and a repeat keeps the first', [ 0 => 'name', 2 => 'class_year' ] === $csvMap && [ 'E-mail', 'shoe size' ] === $csvUnk && [] === $csvMiss );
	check( 'csv: the header maps hyphens, spaces and underscores alike', [ 0 => 'past_organizations' ] === cic_imp_header( 'contacts', [ 'Past-Organizations' ] )[0] && [ 0 => 'past_organizations', 1 => 'name' ] === cic_imp_header( 'contacts', [ 'past organizations', ' NAME ' ] )[0] );
	check( 'csv: a header lists the required columns it lacks', [ 'kind', 'summary' ] === cic_imp_header( 'touchpoints', [ 'date' ] )[2] && [ 'name' ] === cic_imp_header( 'orgs', [ 'id' ] )[2] );
	check( 'csv: a list splits on semicolons, and commas when asked, trimmed and without repeats', [ 'acme.com', 'b.org' ] === cic_imp_list( 'acme.com, Acme.com; b.org', true ) && [ 'Smith, Jones', 'Acme' ] === cic_imp_list( 'Smith, Jones; Acme', false ) && [] === cic_imp_list( ' ; ,', true ) );
	check( 'csv: a flag reads yes y true 1, no n false 0 and empty, and nothing else', true === cic_imp_flag( 'Yes' ) && true === cic_imp_flag( ' Y ' ) && true === cic_imp_flag( 'TRUE' ) && true === cic_imp_flag( '1' ) && false === cic_imp_flag( 'no' ) && false === cic_imp_flag( '0' ) && false === cic_imp_flag( '' ) && null === cic_imp_flag( 'maybe' ) );
	check( 'csv: a date is Y-m-d, or n/j/Y, or n/j/y in the 2000s; anything else is unchanged', '2026-12-07' === cic_imp_date( '12/7/2026' ) && '2026-01-02' === cic_imp_date( '1/2/26' ) && '2026-12-07' === cic_imp_date( '2026-12-07' ) && '7 Dec' === cic_imp_date( '7 Dec' ) && '2/30/2026' === cic_imp_date( '2/30/2026' ) );
	check( 'csv: a choice matches the key or the label, ignoring case, spaces and underscores', 'studio_visit' === cic_imp_choice( 'Studio Visit', CIC_TP_KINDS ) && 'studio_visit' === cic_imp_choice( 'studio_visit', CIC_TP_KINDS ) && 'gd' === cic_imp_choice( 'Graphic design', CIC_ACCT_MAJORS ) && 'gift' === cic_imp_choice( 'gift or donation', CIC_TP_KINDS ) && '' === cic_imp_choice( 'nope', CIC_TP_KINDS ) && '' === cic_imp_choice( '', CIC_TP_KINDS ) );
	check( 'csv: a name key is lowercased with whitespace collapsed', 'acme studio' === cic_imp_name_key( "  Acme \t STUDIO\n" ) && 'école' === cic_imp_name_key( 'École' ) );
	$csvCur = [ 'website' => '', 'location' => 'Chicago', 'tags' => 'A; b' ];
	$csvIn  = [ 'website' => 'https://x.com', 'location' => 'Urbana', 'tags' => 'B; a', 'phone' => '' ];
	check( 'csv: a merge without Overwrite fills the empty field, keeps the different one, and leaves lists that match and empty cells alone', [ [ 'website' => [ 'from' => '', 'to' => 'https://x.com' ] ], [ 'location' ] ] === cic_imp_merge( $csvCur, $csvIn, false, [ 'tags' => true ] ) );
	[ $csvCh, $csvKp ] = cic_imp_merge( $csvCur, $csvIn, true, [ 'tags' => true ] );
	check( 'csv: a merge with Overwrite replaces the different value, and still never touches lists that match or empty cells', [ 'website', 'location' ] === array_keys( $csvCh ) && [ 'from' => 'Chicago', 'to' => 'Urbana' ] === $csvCh['location'] && [] === $csvKp );
	check( 'csv: a list that differs as a set changes, and a column missing from the record counts as empty', [ [ 'tags' => [ 'from' => 'A', 'to' => 'A; c' ] ], [] ] === cic_imp_merge( [ 'tags' => 'A' ], [ 'tags' => 'A; c' ], true, [ 'tags' => true ] ) && [ [ 'city' => [ 'from' => '', 'to' => 'X' ] ], [] ] === cic_imp_merge( [], [ 'city' => 'X' ], false, [] ) );
	check( 'csv: a list that takes no commas compares on semicolons only, so "Smith, Jones" is one name and differs from "Smith; Jones"', [ 'past_organizations' ] === array_keys( cic_imp_merge( [ 'past_organizations' => 'Smith; Jones' ], [ 'past_organizations' => 'Smith, Jones' ], true, [ 'past_organizations' => false ] )[0] ) && [ [], [] ] === cic_imp_merge( [ 'past_organizations' => 'Acme; Smith, Jones' ], [ 'past_organizations' => 'smith, jones; ACME' ], true, [ 'past_organizations' => false ] ) );
	check( 'csv: a list that takes commas still compares "a, b" and "b; a" as the same set', [ [], [] ] === cic_imp_merge( [ 'tags' => 'a, b' ], [ 'tags' => 'B; A' ], true, [ 'tags' => true ] ) );
	$csvCols = cic_imp_columns();
	check( 'csv: the columns are the five kinds in order', [ 'orgs', 'contacts', 'touchpoints', 'tasks', 'steps' ] === array_keys( $csvCols ) && array_keys( CIC_IMP_KINDS ) === array_keys( $csvCols ) );
	check( 'csv: the organization columns', [ 'id', 'name', 'type', 'relationship', 'website', 'location', 'domains' ] === array_keys( $csvCols['orgs'] ?? [] ) );
	check( 'csv: the contact columns', [ 'id', 'name', 'email', 'phone', 'linkedin', 'title', 'organization', 'past_organizations', 'tags', 'alumni', 'class_year', 'degree', 'street', 'city', 'region', 'postcode', 'country' ] === array_keys( $csvCols['contacts'] ?? [] ) );
	check( 'csv: the touchpoint columns', [ 'id', 'date', 'kind', 'summary', 'organization', 'contact' ] === array_keys( $csvCols['touchpoints'] ?? [] ) );
	check( 'csv: the staff task columns', [ 'id', 'title', 'due', 'assigned_to', 'status', 'repeat', 'notes', 'event', 'organization', 'contact' ] === array_keys( $csvCols['tasks'] ?? [] ) );
	$csvTk = [
		'title'        => [ 'What needs doing.', 'Text, up to 200 characters. Required.' ],
		'due'          => [ "The day it's due.", 'A date such as 2026-12-07 (or 12/7/2026), or empty for no due date.' ],
		'assigned_to'  => [ 'The staff member who does it.', 'The email of a staff account with Manage relationships. Empty means you, for a new task.' ],
		'status'       => [ "Whether it's done.", 'open or done. Empty means open for a new task.' ],
		'repeat'       => [ "How often it comes back after it's done.", 'every 2 weeks, every month, every 3 months from completion, or none. A repeat needs a due date.' ],
		'notes'        => [ 'Details for whoever does it.', 'Text, up to 5,000 characters.' ],
		'event'        => [ "The Event it's for.", "An Event's exact title on this site, or empty." ],
		'organization' => [ "The Organization it's about.", "An Organization's exact name on this site, or empty." ],
		'contact'      => [ "The Contact it's about.", "The Contact's email, or their exact name if they have no email." ],
	];
	$csvTkBad = array_keys( array_filter( $csvTk, fn( $w, $c ) => [ $w[0], $w[1] ] !== [ $csvCols['tasks'][ $c ]['meaning'] ?? '', $csvCols['tasks'][ $c ]['allowed'] ?? '' ], ARRAY_FILTER_USE_BOTH ) );
	check( 'csv: the staff task guide wording, with straight apostrophes as the other kinds\' guide (' . implode( ', ', $csvTkBad ) . ')', ! $csvTkBad && ( $csvCols['orgs']['id'] ?? 0 ) === ( $csvCols['tasks']['id'] ?? 1 ) );
	check( 'csv: the plan template step columns', [ 'id', 'template', 'title', 'days_from_event', 'assigned_to', 'notes', 'checklist', 'links', 'ticks_when' ] === array_keys( $csvCols['steps'] ?? [] ) );
	$csvSt    = [
		'id'              => [ "The step's ID, as exported ({template ID}-{step key}). Leave empty for a new step.", 'An ID from an export, such as 412-k3m9q2xa, or empty.' ],
		'template'        => [ "The template's exact name. A new name makes a new template.", 'Text, up to 120 characters. Required.' ],
		'title'           => [ 'The step.', 'Text, up to 200 characters. Required on a new step.' ],
		'days_from_event' => [ 'Whole days from the event: -14 is two weeks before, 0 the day itself.', 'A whole number from -730 to 730. Empty for no due date.' ],
		'assigned_to'     => [ 'The staff member who does it.', "A staff member's email. Empty for whoever starts the plan." ],
		'notes'           => [ 'Details for whoever does it.', 'Text, up to 5,000 characters.' ],
		'checklist'       => [ 'Things to tick off along the way.', 'Items separated by semicolons.' ],
		'links'           => [ 'Web pages that help with the step.', 'Web addresses separated by semicolons, each optionally followed by a space and a label.' ],
		'ticks_when'      => [ 'What ticks the step by itself.', 'Registration opens, Exhibitors are confirmed or Reviewers are confirmed (or their keys, such as reg_open). Empty means "Staff tick it": staff mark the step done.' ],
	];
	$csvStBad = array_keys( array_filter( $csvSt, fn( $w, $c ) => [ $w[0], $w[1] ] !== [ $csvCols['steps'][ $c ]['meaning'] ?? '', $csvCols['steps'][ $c ]['allowed'] ?? '' ], ARRAY_FILTER_USE_BOTH ) );
	check( 'csv: the plan template step guide wording, with straight apostrophes (' . implode( ', ', $csvStBad ) . ')', ! $csvStBad );
	$csvOffBad = 'days_from_event: use a whole number from -730 to 730, such as -14.';
	check( 'csv: an offset cell is a whole number of days from -730 to 730, empty for none, and anything else is refused', [ -14, '' ] === cic_imp_offset_cell( '-14' ) && [ null, '' ] === cic_imp_offset_cell( '' ) && [ null, '' ] === cic_imp_offset_cell( '  ' ) && [ 3, '' ] === cic_imp_offset_cell( '+3' ) && [ 0, '' ] === cic_imp_offset_cell( '0' ) && [ 730, '' ] === cic_imp_offset_cell( ' 730 ' ) && [ null, $csvOffBad ] === cic_imp_offset_cell( '2.5' ) && [ null, $csvOffBad ] === cic_imp_offset_cell( '731' ) && [ null, $csvOffBad ] === cic_imp_offset_cell( 'two weeks' ) && [ null, $csvOffBad ] === cic_imp_offset_cell( '-' ) );
	$csvReq   = [];
	$csvEmpty = [];
	foreach ( $csvCols as $csvK => $csvCs ) {
		foreach ( $csvCs as $csvName => $csvInfo ) {
			if ( ! empty( $csvInfo['required'] ) ) $csvReq[] = "$csvK.$csvName";
			if ( '' === trim( $csvInfo['meaning'] ?? '' ) || '' === trim( $csvInfo['allowed'] ?? '' ) ) $csvEmpty[] = "$csvK.$csvName";
		}
	}
	$csvDoc  = (string) @file_get_contents( "$ROOT/docs/editing.md" );
	$csvFrom = strpos( $csvDoc, "\n### Importing and exporting relationships\n" );
	$csvSec  = false === $csvFrom ? '' : substr( $csvDoc, $csvFrom + 1, strpos( $csvDoc . "\n## ", "\n## ", $csvFrom ) - $csvFrom );
	$csvMiss = [];
	foreach ( $csvCols as $csvK => $csvCs ) {
		foreach ( $csvCs as $csvName => $csvInfo ) {
			if ( false === strpos( $csvSec, "`$csvName`" ) || false === strpos( $csvSec, (string) $csvInfo['allowed'] ) || false === strpos( $csvSec, (string) $csvInfo['meaning'] ) ) $csvMiss[] = "$csvK.$csvName";
		}
	}
	check( 'csv: docs/editing.md "Importing and exporting relationships" has every column name with its meaning and allowed text from cic_imp_columns() (' . implode( ', ', $csvMiss ) . ')', '' !== $csvSec && ! $csvMiss );
	check( 'csv: required is exactly orgs name, contacts name, touchpoints date, kind and summary, tasks title, steps template', [ 'orgs.name', 'contacts.name', 'touchpoints.date', 'touchpoints.kind', 'touchpoints.summary', 'tasks.title', 'steps.template' ] === $csvReq );
	check( 'csv: every column has a meaning and an allowed (' . implode( ', ', $csvEmpty ) . ')', ! $csvEmpty && $csvCols );
	check( 'csv: the touchpoint kind guide lists every kind label and the keys hint', 'Email, Call, Meeting, Studio visit, Campus visit, Portfolio review, Career fair, Guest critique, Guest lecture, Mentoring, Sponsored project, Community project, Event, Gift or donation, Thank-you, Other (or their keys, such as studio_visit).' === ( $csvCols['touchpoints']['kind']['allowed'] ?? '' ) );
	check( 'csv: the guide wording for id, relationship, alumni, degree and region', "The record's number on this site. Leave it empty for a new record." === ( $csvCols['orgs']['id']['meaning'] ?? '' ) && "Prospect, Engaged or Dormant. Partner comes from a Partnership level and can't be set here. Empty means Prospect for a new Organization." === ( $csvCols['orgs']['relationship']['allowed'] ?? '' ) && 'yes or no. Empty means no.' === ( $csvCols['contacts']['alumni']['allowed'] ?? '' ) && 'gd, id or other (or Graphic Design, Industrial Design, Other).' === ( $csvCols['contacts']['degree']['allowed'] ?? '' ) && 'Their mailing address: state or region.' === ( $csvCols['contacts']['region']['meaning'] ?? '' ) );
	$csvLoop = block( $relMain, "foreach ( [ 'core', 'relationship'", '[' );
	check( 'csv: the module loads csv after touchpoints and before admin', in_order( strpos( $csvLoop, "'touchpoints'" ), strpos( $csvLoop, "'csv'" ), strpos( $csvLoop, "'admin'" ) ) );
	$csvCalls = [];
	foreach ( [ '/\b(get_|update_|add_|delete_|wp_)[a-z_]*\s*\(/', '/\$wpdb/' ] as $csvRe ) if ( preg_match( $csvRe, $csvSrc, $csvHit ) ) $csvCalls[] = $csvHit[0];
	check( 'csv: csv.php calls no get_, update_, add_, delete_ or wp_ function and no $wpdb (' . implode( ', ', $csvCalls ) . ')', ! $csvCalls );
}

// ---------- Relationships: import and export ----------
$impFile = "$core/relationships/import.php";
$impSrc  = (string) @file_get_contents( $impFile );
check( 'import: inc/relationships/import.php exists', '' !== $impSrc );
$impLoop = block( $relMain, "foreach ( [ 'core', 'relationship'", '[' );
check( 'import: the module loads import after csv and before admin', in_order( strpos( $impLoop, "'csv'" ), strpos( $impLoop, "'import'" ), strpos( $impLoop, "'admin'" ) ) );
$impDel = array_filter( [ 'wp_delete_post', 'wp_trash_post', 'delete_post_meta', 'wp_remove_object_terms' ], fn( $f ) => false !== strpos( $impSrc, $f ) );
check( 'import: import.php never deletes or trashes a record, a meta or a tag (' . implode( ', ', $impDel ) . ')', '' !== $impSrc && ! $impDel );
foreach ( [ 'rel_import' => 'Relationships imported', 'rel_export' => 'Relationships exported' ] as $impA => $impL ) {
	check( "import: $impA is in CIC_LOG_REL_ACTIONS and not CIC_LOG_ORG_ACTIONS (its subject is 0)", defined( 'CIC_LOG_REL_ACTIONS' ) && in_array( $impA, CIC_LOG_REL_ACTIONS, true ) && ! in_array( $impA, $org_log, true ) );
	check( "import: $impA is labelled \"$impL\"", $impL === cic_log_label( $impA ) );
	check( "import: the activity log's Filter list has $impA", false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'$impA'" ) );
}
if ( '' !== $impSrc ) {
	$impIds = fn_body( $impFile, 'cic_imp_ids' );
	check( 'import: cic_imp_ids takes Organizations from cic_orgs_all(), Contacts in every status the Relationships page lists (cic_rel_contact_stati()), published touchpoints only, every staff task (always published), in ascending order', false !== strpos( $impIds, 'cic_orgs_all()' ) && false !== strpos( $impIds, "'contacts'    => [ 'ci_contact', cic_rel_contact_stati() ]" ) && false !== strpos( $impIds, "'touchpoints' => [ 'ci_touchpoint', 'publish' ]" ) && false !== strpos( $impIds, "'tasks'       => [ 'ci_task', 'publish' ]" ) && false !== strpos( $impIds, "'post_status'   => \$types[ \$kind ][1]" ) && false !== strpos( $impIds, 'sort( $ids, SORT_NUMERIC )' ) );
	$impVal = fn_body( $impFile, 'cic_imp_values' );
	check( 'import: cic_imp_values keys every column of the kind, in order, as strings', false !== strpos( $impVal, 'cic_imp_columns()[ $kind ]' ) && false !== strpos( $impVal, '(string) ( $v[ $column ] ?? \'\' )' ) );
	check( 'import: cic_imp_values reads the Relationship through cic_org_relationship() as its label, the website and location through cic_org_details()', false !== strpos( $impVal, 'CIC_REL_VALUES[ cic_org_relationship( $id ) ]' ) && false !== strpos( $impVal, "\$details['site']" ) && false !== strpos( $impVal, "\$details['loc']" ) );
	check( 'import: cic_imp_values joins lists with "; " and writes alumni yes for a class year', 3 <= substr_count( $impVal, "implode( '; '," ) && false !== strpos( $impVal, "'' !== \$c['class_year'] ? 'yes' : ''" ) );
	check( 'import: a touchpoint\'s and a task\'s contact is the Contact\'s email, or its name when it has none (cic_imp_contact_cell())', false !== strpos( fn_body( $impFile, 'cic_imp_contact_cell' ), "'' !== \$c['email'] ? \$c['email'] : wp_specialchars_decode( \$c['name'], ENT_QUOTES )" ) && 2 === substr_count( $impVal, 'cic_imp_contact_cell(' ) );
	$impExp = fn_body( $impFile, 'cic_imp_export' );
	check( 'import: cic_imp_export writes the header row, then a row per record, through cic_csv_write()', in_order( strpos( $impExp, '= [ $columns ];' ), strpos( $impExp, 'cic_imp_ids( $kind )' ), strpos( $impExp, 'cic_csv_write( $rows )' ) ) );
	check( 'import: cic_imp_export logs rel_export "{Kind label}: {n} rows" about nothing, as $by', false !== strpos( $impExp, "cic_log( 'rel_export', 0, CIC_IMP_KINDS[ \$kind ] . ': ' . \$n . ' rows', \$by );" ) );
	check( 'import: an export\'s file is named {kind label lowercased, spaces as hyphens}-{Y-m-d}.csv', false !== strpos( $impExp, "str_replace( ' ', '-', strtolower( CIC_IMP_KINDS[ \$kind ] ) ) . '-' . wp_date( 'Y-m-d' ) . '.csv'" ) );
	check( 'import: the kind refusal is cic_bad with the caller\'s lead sentence and fields.kind', false !== strpos( fn_body( $impFile, 'cic_imp_bad_kind' ), "cic_bad( \$lead, [ 'kind' => 'Choose what the file holds: Organizations, Contacts, Touchpoints, Staff tasks or Plan template steps.' ] )" ) );
}
$impRest = (string) @file_get_contents( "$core/relationships/rest.php" );
check( 'import: GET /rel/export is registered with cic_rel_rest_can, cic_rel_rest_export and a kind string', (bool) preg_match( "#'/rel/export',\s*\[\s*'methods'             => 'GET',\s*'permission_callback' => 'cic_rel_rest_can',\s*'callback'            => 'cic_rel_rest_export',\s*'args'                => cic_rel_args\( \[ 'kind' \] \),#", $impRest ) );
$impRx = fn_body( "$core/relationships/rest.php", 'cic_rel_rest_export' );
check( 'import: cic_rel_rest_export refuses an unknown kind ("Not exported. …") before it exports, as the signed-in staff member', in_order( strpos( $impRx, 'isset( CIC_IMP_KINDS[ $kind ] )' ), strpos( $impRx, "cic_imp_bad_kind( 'Not exported. Check the fields marked below.' )" ), strpos( $impRx, 'cic_imp_export( $kind, get_current_user_id() )' ) ) );

// the import: plan, preview and apply
if ( '' !== $impSrc ) {
	check( 'import: import.php defines cic_imp_plan, cic_imp_apply, cic_imp_write and cic_imp_set_past', '' !== fn_body( $impFile, 'cic_imp_plan' ) && '' !== fn_body( $impFile, 'cic_imp_apply' ) && '' !== fn_body( $impFile, 'cic_imp_write' ) && '' !== fn_body( $impFile, 'cic_imp_set_past' ) );
	$impAp = fn_body( $impFile, 'cic_imp_apply' );
	check( 'import: cic_imp_apply plans again and compares the token before it writes anything', in_order( strpos( $impAp, 'cic_imp_plan(' ), strpos( $impAp, "\$plan['token']" ), strpos( $impAp, 'cic_imp_write(' ) ) );
	check( 'import: a token that differs is 409 cic_rel_import_changed with the plan\'s message', false !== strpos( $impAp, "new WP_Error( 'cic_rel_import_changed', 'Something changed since the preview. Check the new preview, then import.', [ 'status' => 409 ] )" ) );
	check( 'import: cic_imp_apply writes only added and updated rows', false !== strpos( $impAp, "[ 'added', 'updated' ]" ) );
	check( 'import: rel_import is logged once in import.php, by cic_imp_apply after its write loop', 1 === substr_count( $impSrc, "cic_log( 'rel_import'" ) && in_order( strpos( $impAp, 'cic_imp_write(' ), strpos( $impAp, "cic_log( 'rel_import'" ) ) );
	check( 'import: the log detail is "{Kind label}, {name}: {a} added, {u} updated, {s} skipped, {p} with problems", plus ", overwriting"', false !== strpos( $impAp, "' added, '" ) && false !== strpos( $impAp, "' updated, '" ) && false !== strpos( $impAp, "' skipped, '" ) && false !== strpos( $impAp, "' with problems'" ) && false !== strpos( $impAp, "', overwriting'" ) );
	$impWr = fn_body( $impFile, 'cic_imp_write' );
	$impLk = array_filter( [ 'cic_contact_name', 'cic_contact_email', 'cic_contact_phone', 'cic_contact_title', 'cic_contact_org', 'cic_contact_class_year', 'cic_contact_degree', 'cic_contact_user' ], fn( $k ) => false !== strpos( $impWr, "'$k'" ) );
	check( 'import: cic_imp_write never writes a Contact\'s account fields itself; it goes through cic_rel_contact_save (' . implode( ', ', $impLk ) . ')', '' !== $impWr && ! $impLk && false === strpos( $impWr, 'update_post_meta' ) && false !== strpos( $impWr, 'cic_rel_contact_save(' ) );
	check( 'import: cic_imp_write adds an Organization through cic_org_create() and edits it through cic_rel_org_save(), a touchpoint through cic_tp_add() with cic_tp_about( …, false )', false !== strpos( $impWr, 'cic_org_create(' ) && false !== strpos( $impWr, 'cic_rel_org_save(' ) && false !== strpos( $impWr, 'cic_tp_add(' ) && false !== strpos( $impWr, ', false )' ) && false !== strpos( $impWr, 'cic_imp_set_past(' ) );
	check( 'import: cic_imp_set_past writes only cic_contact_past_orgs', false !== strpos( fn_body( $impFile, 'cic_imp_set_past' ), "update_post_meta( \$cid, 'cic_contact_past_orgs'," ) && 1 === substr_count( $impSrc, 'update_post_meta(' ) );
	$impPl = fn_body( $impFile, 'cic_imp_plan' );
	check( 'import: cic_imp_plan refuses a file over the byte or row limit with the plan\'s message', false !== strpos( $impSrc, 'That file is too big. Split it into files of 2,000 rows or fewer.' ) && false !== strpos( $impPl, 'CIC_IMP_MAX_BYTES' ) && false !== strpos( $impPl, 'CIC_IMP_MAX_ROWS' ) );
	check( 'import: the plan\'s token is md5 of the kind, overwrite and the rows as JSON', false !== strpos( $impSrc, 'md5( $kind . (int) $overwrite . wp_json_encode( $rows ) )' ) );
	check( 'import: the plan reads through the real cleaners', ! array_filter( [ 'cic_org_clean_details(', 'cic_clean_domains(', 'cic_contact_clean(', 'cic_contact_validate(', 'cic_tp_clean(', 'cic_imp_merge(', 'cic_imp_header(', 'cic_csv_parse(', 'cic_rel_clean_choice(' ], fn( $f ) => false === strpos( $impSrc, $f ) ) );
	check( 'import: past Organizations compare on semicolons only; tags and domains take commas too', false !== strpos( $impSrc, "'past_organizations' => false" ) && false !== strpos( $impSrc, "'tags'               => true" ) && false !== strpos( $impSrc, "'domains' => true" ) );
	check( 'import: a tag\'s name is decoded from WordPress\'s entities (&amp;) in a record\'s values', false !== strpos( $impVal, 'wp_specialchars_decode(' ) );
	// staff tasks (phase 6)
	$impWt = fn_body( $impFile, 'cic_imp_write_task' );
	check( 'import: cic_imp_write hands a task row to cic_imp_write_task() before the touchpoint writer', in_order( strpos( $impWr, "if ( 'tasks' === \$kind ) {" ), strpos( $impWr, 'return cic_imp_write_task( $row, $in, $by );' ), strpos( $impWr, 'cic_tp_add(' ) ) );
	check( 'import: cic_imp_write_task adds a task through cic_task_add() and changes one through cic_task_update() with $spawn false every time, so an import never makes a next task', false !== strpos( $impWt, 'cic_task_add(' ) && 2 <= substr_count( $impWt, 'cic_task_update(' ) && substr_count( $impWt, 'cic_task_update(' ) === preg_match_all( '/cic_task_update\(\s*[^;]*?,\s*\$by,\s*false\s*\)/', $impWt ) && false === strpos( $impSrc, 'cic_task_spawn(' ) && false === strpos( $impWt, 'update_post_meta' ) );
	check( 'import: a new task marked done is added, then finished with cic_task_update( …, [ status done ], $by, false ), keeping its ID if that is refused', in_order( strpos( $impWt, 'cic_task_add(' ), strpos( $impWt, "[ 'status' => 'done' ], \$by, false )" ), strpos( $impWt, 'cic_imp_made( $done, (int) $id )' ) ) );
	check( 'import: cic_imp_plan dispatches each kind by name: touchpoints with an elseif, tasks to cic_imp_plan_task()', false !== strpos( $impPl, "} elseif ( 'touchpoints' === \$kind ) {\n\t\t\t\$planned = cic_imp_plan_tp( \$in, \$look );" ) && false !== strpos( $impPl, "} elseif ( 'tasks' === \$kind ) {\n\t\t\t\$planned = cic_imp_plan_task( \$in, \$overwrite, \$look );" ) );
	$impPk = fn_body( $impFile, 'cic_imp_plan_task' );
	check( 'import: cic_imp_plan_task keeps the repeat from the clean judged against the due date it will have (the row\'s, else the task\'s), so a repeat in a row with no due cell is not lost', false !== strpos( $impPk, '[ $judged, $errors ] = cic_task_clean( $clean, true );' ) && false !== strpos( $impPk, '$fields[\'repeat\']    = $judged[\'repeat\'];' ) && strpos( $impPk, '$clean[\'due\'] = $current[\'due\'];' ) < strpos( $impPk, '[ $judged, $errors ]' ) );
	check( 'import: cic_imp_plan_task cleans through cic_task_clean(), reads the repeat with cic_task_repeat_parse(), and compares through cic_imp_merge()', false !== strpos( $impPk, 'cic_task_clean(' ) && false !== strpos( $impPk, 'cic_task_repeat_parse(' ) && false !== strpos( $impPk, 'cic_imp_merge(' ) );
	check( 'import: a task row\'s problems: a non-staff assigned_to, an unreadable repeat, an unknown status', false !== strpos( $impPk, "' isn\\'t a staff account with Manage relationships.'" ) && false !== strpos( $impPk, "'repeat: use every 2 weeks, every month, or none.'" ) && false !== strpos( $impPk, "'status: use open or done.'" ) );
	check( 'import: cic_imp_values writes a task\'s owner as their email, its repeat through cic_task_repeat_cell(), its Event as the Event\'s title', false !== strpos( $impVal, 'user_email' ) && false !== strpos( $impVal, 'cic_task_repeat_cell(' ) && false !== strpos( $impVal, 'cic_imp_event_name(' ) );
	$impTl = fn_body( $impFile, 'cic_imp_task_lookups' );
	$impSf = fn_body( $impFile, 'cic_imp_staff' );
	check( 'import: a task\'s lookups (cic_imp_task_lookups()) add Events by name key, staff by lowercased email (cic_imp_staff(): cic_task_staff()), and the same key of each task', false !== strpos( fn_body( $impFile, 'cic_imp_lookups' ), "if ( 'tasks' === \$kind ) {\n\t\treturn cic_imp_task_lookups( \$look );" ) && false !== strpos( $impTl, "\$look['staff'] = cic_imp_staff();" ) && false !== strpos( $impSf, 'cic_task_staff()' ) && false !== strpos( $impTl, "\$look['events']['key']" ) && false !== strpos( $impSf, "strtolower( (string) \$u->user_email )" ) && false !== strpos( $impTl, "\$look['tasks']['same']" ) && false !== strpos( $impTl, 'cic_imp_task_key(' ) );
	// plan template steps (phase 7)
	$impSl = fn_body( $impFile, 'cic_imp_step_lookups' );
	$impPs = fn_body( $impFile, 'cic_imp_plan_step' );
	$impWs = fn_body( $impFile, 'cic_imp_write_step' );
	check( 'import: a steps file\'s lookups (cic_imp_step_lookups()) come before any Organization is read, with the staff (cic_imp_staff()) and the templates (cic_plan_templates()) by name key', in_order( strpos( fn_body( $impFile, 'cic_imp_lookups' ), "if ( 'steps' === \$kind ) {\n\t\treturn cic_imp_step_lookups();" ), strpos( fn_body( $impFile, 'cic_imp_lookups' ), 'cic_orgs_all()' ) ) && false !== strpos( $impSl, 'cic_imp_staff()' ) && false !== strpos( $impSl, 'cic_plan_templates()' ) && false !== strpos( $impSl, 'cic_imp_name_key(' ) );
	check( 'import: cic_imp_ids lists plan template steps as {template ID}-{step key}, templates by name (cic_plan_templates()) and steps in order, before the numeric sort', in_order( strpos( $impIds, "if ( 'steps' === \$kind ) {" ), strpos( $impIds, 'cic_plan_templates()' ), strpos( $impIds, "\$t['id'] . '-' . \$s['key']" ), strpos( $impIds, 'sort( $ids, SORT_NUMERIC )' ) ) );
	check( 'import: cic_imp_values writes a step\'s template by name, owner as their email, checklist and links joined with "; ", and its check as its CIC_PLAN_CHECKS label', in_order( strpos( $impVal, "} elseif ( 'steps' === \$kind ) {" ), strpos( $impVal, 'cic_imp_step_find( (string) $id, $tpls )' ), strpos( $impVal, "wp_specialchars_decode( \$tpl['title'], ENT_QUOTES )" ), strpos( $impVal, "implode( '; ', \$step['checklist'] )" ), strpos( $impVal, 'cic_imp_link_cell(' ), strpos( $impVal, "CIC_PLAN_CHECKS[ \$step['check'] ] ?? ''" ) ) );
	check( 'import: cic_imp_plan dispatches steps to cic_imp_plan_step() with the rows already claimed', false !== strpos( $impPl, "} elseif ( 'steps' === \$kind ) {\n\t\t\t\$planned = cic_imp_plan_step( \$in, \$overwrite, \$look, \$claimed );" ) );
	check( 'import: cic_imp_plan_step reads the offset with cic_imp_offset_cell(), the check with cic_imp_choice( …, CIC_PLAN_CHECKS ), cleans through cic_plan_clean_title() and cic_plan_clean_steps(), and compares through cic_imp_merge()', false !== strpos( $impPs, 'cic_imp_offset_cell(' ) && false !== strpos( $impPs, 'CIC_PLAN_CHECKS )' ) && false !== strpos( $impPs, 'cic_plan_clean_title(' ) && false !== strpos( $impPs, 'cic_plan_clean_steps(' ) && false !== strpos( $impPs, 'cic_imp_merge(' ) );
	check( 'import: cic_imp_plan_step matches by id, then by template and title among the steps no earlier row claimed', in_order( strpos( $impPs, 'cic_imp_step_find(' ), strpos( $impPs, "isset( \$claimed[ 'id:' . \$try ] )" ) ) );
	check( 'import: cic_imp_write hands a step row to cic_imp_write_step() before the touchpoint writer', in_order( strpos( $impWr, "if ( 'steps' === \$kind ) {" ), strpos( $impWr, 'return cic_imp_write_step( $row, $in, $by );' ), strpos( $impWr, 'cic_tp_add(' ) ) );
	check( 'import: cic_imp_write_step writes a template only through cic_plan_save(), with the whole list of steps, so no step is dropped', '' !== $impWs && 2 <= substr_count( $impWs, 'cic_plan_save(' ) && false !== strpos( $impWs, "[ 'steps' => \$steps ]" ) && false === strpos( $impWs, 'update_post_meta' ) && false === strpos( $impWs, 'wp_insert_post' ) && false === strpos( $impWs, 'unset(' ) && false === strpos( $impWs, 'array_splice' ) );
	check( 'import: a step id cell is {template ID}-{8 lowercase letters and digits}', false !== strpos( fn_body( $impFile, 'cic_imp_step_find' ), "'/^(\\d+)-([a-z0-9]{8})\$/'" ) );
	// task 8 fix round
	check( 'import: cic_imp_plan_step reads a matched step\'s values from the templates already loaded (cic_imp_values( \'steps\', $id, $tpls ))', false !== strpos( $impPs, "cic_imp_values( 'steps', \$id, \$tpls )" ) && false !== strpos( $impVal, 'cic_imp_step_find( (string) $id, $tpls )' ) );
	check( 'import: a step row\'s name joins the template and step with " › " and never trims bytes off them', false !== strpos( $impPs, "implode( ' › ', array_filter(" ) && false === strpos( $impPs, "' ›' )" ) );
	check( 'import: the preview refuses a step that would take its template past 100 steps, counting the steps earlier rows add', false !== strpos( $impPs, "'A template can have at most 100 steps.'" ) && false !== strpos( $impPs, "\$look['tpls']['adds'][ \$slot ]" ) && false !== strpos( $impPl, "if ( 'steps' === \$kind && 'added' === \$status ) {" ) );
	// review fix round 1
	$impAddr = "[ 'street', 'city', 'region', 'postcode', 'country' ]";
	check( 'import: a changed address field sends all five, the unchanged ones from the record, since a save replaces the whole address', false !== strpos( $impWr, $impAddr ) && false !== strpos( $impWr, "cic_imp_values( 'contacts', \$id )" ) );
	$impPc = fn_body( $impFile, 'cic_imp_plan_contact' );
	check( 'import: a changed Organization plans the past Organizations the save will make (cic_contact_past()), merged with the row\'s', in_order( strpos( $impPc, "isset( \$changes['organization'] )" ), strpos( $impPc, 'cic_contact_past(' ), strpos( $impPc, 'cic_imp_merge(', strpos( $impPc, 'cic_contact_past(' ) ) ) );
	check( 'import: a changed Organization writes the planned past Organizations after the save', in_order( strpos( $impWr, 'cic_rel_contact_save(' ), strpos( $impWr, 'cic_imp_set_past(' ) ) && false !== strpos( $impWr, "isset( \$in['past_ids'] )" ) );
	check( 'import: names are compared and written decoded: an Organization\'s and a Contact\'s title, and the cell a name is found by', false !== strpos( fn_body( $impFile, 'cic_imp_find' ), 'wp_specialchars_decode( $cell, ENT_QUOTES )' ) && false !== strpos( fn_body( $impFile, 'cic_imp_org_name' ), 'wp_specialchars_decode(' ) && false !== strpos( $impVal, "wp_specialchars_decode( \$o['name'], ENT_QUOTES )" ) && false !== strpos( $impVal, "wp_specialchars_decode( \$c['name'], ENT_QUOTES )" ) );
	check( 'import: an Organization made before a later write is refused keeps its id in the result, counted as added', false !== strpos( $impWr, 'return cic_imp_made( $done, (int) $id );' ) && false !== strpos( fn_body( $impFile, 'cic_imp_made' ), "[ 'created' => \$id ]" ) && false !== strpos( $impAp, "\$data['created']" ) );
	check( 'import: the header no longer claims an import deletes no value', false === strpos( $impSrc, 'Nothing here deletes a record, a value or a tag.' ) );
	// final review fixes
	$impBt = fn_body( $impFile, 'cic_imp_batch' );
	check( 'import: cic_imp_batch raises the time limit to 300 seconds where set_time_limit exists, and the memory limit', false !== strpos( $impBt, "if ( function_exists( 'set_time_limit' ) )" ) && false !== strpos( $impBt, 'set_time_limit( 300 );' ) && false !== strpos( $impBt, "wp_raise_memory_limit( 'admin' );" ) );
	check( 'import: cic_imp_batch defers term counting around the writes and turns it back on in finally', in_order( strpos( $impBt, 'wp_defer_term_counting( true );' ), strpos( $impBt, 'return $writes();' ), strpos( $impBt, 'finally' ), strpos( $impBt, 'wp_defer_term_counting( false );' ) ) );
	check( 'import: cic_imp_batch holds the cic_snapshots_stale listeners aside, puts them back, then marks the views stale once', in_order( strpos( $impBt, "\$listeners = \$wp_filter['cic_snapshots_stale'] ?? null;" ), strpos( $impBt, 'return $writes();' ), strpos( $impBt, "\$wp_filter['cic_snapshots_stale'] = \$listeners;" ), strpos( $impBt, "do_action( 'cic_snapshots_stale', array_values( array_unique( \$views ) ) );" ) ) );
	check( 'import: cic_imp_apply writes inside cic_imp_batch, after the token check', in_order( strpos( $impAp, 'hash_equals(' ), strpos( $impAp, 'cic_imp_batch(' ), strpos( $impAp, 'cic_imp_write(' ) ) );
	check( 'import: a Contact row keeps its own Organization and past Organizations by name (cic_imp_own()) before looking the name up', in_order( strpos( $impPc, "cic_imp_own( trim( \$in['organization'] ), [ (int) \$stored['org'] ] )" ), strpos( $impPc, "cic_imp_find( trim( \$in['organization'] )" ) ) && in_order( strpos( $impPc, "cic_imp_own( \$cell, \$stored['past_orgs'] )" ), strpos( $impPc, "cic_imp_find( \$cell, \$look['orgs']['key']" ) ) );
	$impPt = fn_body( $impFile, 'cic_imp_plan_tp' );
	check( 'import: a touchpoint row keeps its own Organization and Contact by name, and looks a Contact\'s name up among those with no email', false !== strpos( $impPt, "\$is_own( \$org_cell, \$current['organization'] )" ) && false !== strpos( $impPt, "\$is_own( \$contact_cell, \$current['contact'] )" ) && false !== strpos( $impPt, "cic_imp_find( \$contact_cell, \$look['contacts']['no_email'], 'Contact' )" ) && false === strpos( $impPt, "cic_imp_find( \$contact_cell, \$look['contacts']['key']" ) );
	check( 'import: a touchpoint row with a shared name can still be the same as a published touchpoint', false !== strpos( $impPt, "isset( \$look['tps']['same'][ \$try ] )" ) && false !== strpos( $impPt, '$shared  = [];' ) );
	$impPo = fn_body( $impFile, 'cic_imp_plan_org' );
	foreach ( [ 'cic_imp_plan_org' => $impPo, 'cic_imp_plan_contact' => $impPc ] as $impFn => $impBody ) {
		check( "import: $impFn compares and matches the name decoded, and writes it as sanitize_text_field() leaves it", false !== strpos( $impBody, "sanitize_text_field( \$in['name'] ?? '' );" ) && false !== strpos( $impBody, 'wp_specialchars_decode( $written, ENT_QUOTES );' ) && (bool) preg_match( "/'name'\s+=> \\\$written,/", $impBody ) );
	}
	check( 'import: a Contact row\'s tags are compared decoded', false !== strpos( $impPc, "array_map( fn( \$t ) => wp_specialchars_decode( \$t, ENT_QUOTES ), \$tags )" ) );
}
check( 'import: POST /rel/import/preview is registered with cic_rel_rest_can, cic_rel_rest_import_preview, kind and csv strings and an overwrite of 0 or 1', (bool) preg_match( "#'/rel/import/preview',\s*\[\s*'methods'             => 'POST',\s*'permission_callback' => 'cic_rel_rest_can',\s*'callback'            => 'cic_rel_rest_import_preview',\s*'args'                => cic_rel_args\( \[ 'kind', 'csv' \] \) \+ \\\$overwrite,#", $impRest ) );
check( 'import: POST /rel/import is registered with cic_rel_rest_can, cic_rel_rest_import, kind, csv, token and name strings and an overwrite of 0 or 1', (bool) preg_match( "#'/rel/import',\s*\[\s*'methods'             => 'POST',\s*'permission_callback' => 'cic_rel_rest_can',\s*'callback'            => 'cic_rel_rest_import',\s*'args'                => cic_rel_args\( \[ 'kind', 'csv', 'token', 'name' \] \) \+ \\\$overwrite,#", $impRest ) );
foreach ( [ 'cic_rel_rest_import_preview' => 'cic_imp_plan(', 'cic_rel_rest_import' => 'cic_imp_apply(' ] as $impCb => $impCall ) {
	$impB = fn_body( "$core/relationships/rest.php", $impCb );
	check( "import: $impCb refuses an unknown kind (\"Not imported. …\") before it reads the file", in_order( strpos( $impB, 'isset( CIC_IMP_KINDS[ $kind ] )' ), strpos( $impB, "cic_imp_bad_kind( 'Not imported. Check the fields marked below.' )" ), strpos( $impB, $impCall ) ) );
}
check( 'import: overwrite is an integer of 0 or 1 on both import routes', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_routes' ), "\$overwrite = [\n\t\t'overwrite' => [\n\t\t\t'type'    => 'integer',\n\t\t\t'minimum' => 0,\n\t\t\t'maximum' => 1,\n\t\t],\n\t];" ) );
check( 'import: the import is written as the signed-in staff member', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_import' ), 'get_current_user_id()' ) );

// ---------- Relationships: the staff routes (ci/v1/rel/…) ----------
$rrFile = "$core/relationships/rest.php";
$rrSrc  = (string) @file_get_contents( $rrFile );
check( 'rel routes: inc/relationships/rest.php exists', '' !== $rrSrc );
if ( '' !== $rrSrc ) {
	lift( $rrFile, 'cic_rel_find' );
	check( 'rel routes: cic_rel_find lowercases, drops empty parts and collapses spaces', 'acme studio dana@acme.com' === cic_rel_find( [ 'Acme  Studio', '', 'DANA@Acme.com' ] ) );
	check( 'rel routes: cic_rel_find keeps non-ASCII letters, lowercased, and trims tabs and line breaks', 'école ñandú 2019' === cic_rel_find( [ "  École\tÑandú\n", 2019, '   ' ] ) );
	check( 'rel routes: cic_rel_find of nothing is empty', '' === cic_rel_find( [] ) && '' === cic_rel_find( [ '', ' ' ] ) );
	// every route: the one permission callback, a named callback, and every answer through cic_rel_private()
	preg_match_all( '/register_rest_route\(/', $rrSrc, $rrM, PREG_OFFSET_CAPTURE );
	$rrRoutes = [];
	$rrCbs    = [];
	foreach ( $rrM[0] as [ , $rrAt ] ) {
		$rrB        = block( substr( $rrSrc, $rrAt ), 'register_rest_route(', '(' );
		$rrRoutes[] = $rrB;
		if ( preg_match_all( "/'callback'\s*=> '(cic_rel_rest_[a-z_]+)'/", $rrB, $rrC ) ) {
			$rrCbs = array_merge( $rrCbs, $rrC[1] );
		}
	}
	check( 'rel routes: there are twenty-five route paths, each under /rel/ in ci/v1', 25 === count( $rrRoutes ) && 25 === count( array_filter( $rrRoutes, fn( $b ) => (bool) preg_match( "/register_rest_route\(\s*\\\$ns,\s*'\/rel\//", $b ) ) ) && false !== strpos( fn_body( $rrFile, 'cic_rel_rest_routes' ), "\$ns      = 'ci/v1';" ) );
	check( 'rel routes: every method of every route uses permission_callback cic_rel_rest_can', 35 === count( $rrCbs ) && substr_count( $rrSrc, "'permission_callback' => 'cic_rel_rest_can'" ) === count( $rrCbs ) && substr_count( $rrSrc, "'permission_callback'" ) === count( $rrCbs ) );
	$rrCan = fn_body( $rrFile, 'cic_rel_rest_can' );
	check( 'rel routes: cic_rel_rest_can asks cic_rel_can(), 401 "Sign in first." signed out, 403 cic_rel_forbidden otherwise', false !== strpos( $rrCan, 'cic_rel_can()' ) && false !== strpos( $rrCan, "'rest_forbidden', 'Sign in first.', [ 'status' => 401 ]" ) && false !== strpos( $rrCan, "'cic_rel_forbidden', 'You need Manage relationships for this.', [ 'status' => 403 ]" ) );
	$rrBad = array_filter( array_unique( $rrCbs ), fn( $cb ) => '' === fn_body( $rrFile, $cb ) || substr_count( fn_body( $rrFile, $cb ), 'return ' ) !== substr_count( fn_body( $rrFile, $cb ), 'return cic_rel_private(' ) );
	check( 'rel routes: every callback answers only through cic_rel_private() (' . implode( ', ', $rrBad ) . ')', ! $rrBad );
	$rrDel = fn_body( $rrFile, 'cic_rel_deleted' );
	check( 'rel routes: a delete answers { deleted: true }, the 404 for a missing record and the failed delete\'s own 500 otherwise', false !== strpos( $rrDel, "'cic_rel_missing' === \$done->get_error_code() ? cic_rel_missing() : \$done" ) && false !== strpos( $rrDel, "[ 'deleted' => true ]" ) && 3 === substr_count( $rrSrc, 'cic_rel_private( cic_rel_deleted( cic_' ) );
	check( 'rel routes: cic_rel_private answers no-store, private, errors too', false !== strpos( fn_body( $rrFile, 'cic_rel_private' ), "header( 'Cache-Control', 'no-store, private' )" ) && false !== strpos( fn_body( $rrFile, 'cic_rel_private' ), 'rest_convert_error_to_response(' ) );
	check( 'rel routes: the routes are registered on rest_api_init', false !== strpos( $rrSrc, "add_action( 'rest_api_init', 'cic_rel_rest_routes' );" ) );
	$rrCs = fn_body( $rrFile, 'cic_rel_contact_save' );
	check( 'rel routes: cic_rel_contact_save runs the Contact box\'s order: locked, clean, validate, save the fields, then cic_contact_saved', in_order( strpos( $rrCs, 'cic_contact_locked(' ), strpos( $rrCs, 'cic_contact_clean(' ), strpos( $rrCs, 'cic_contact_validate(' ), strpos( $rrCs, 'cic_contact_save_fields(' ), strpos( $rrCs, "wp_set_object_terms(" ), strpos( $rrCs, "do_action( 'cic_contact_saved'" ) ) );
	check( 'rel routes: cic_rel_contact_save refuses everything on any error before it writes anything', in_order( strpos( $rrCs, 'cic_contact_validate(' ), strpos( $rrCs, 'return cic_bad(' ), strpos( $rrCs, 'wp_insert_post(' ), strpos( $rrCs, 'cic_contact_save_fields(' ) ) );
	check( 'rel routes: cic_rel_contact_save takes the name only when it isn\'t locked', false !== strpos( $rrCs, "! in_array( 'name', \$locked, true )" ) );
	$rrOs = fn_body( $rrFile, 'cic_rel_org_save' );
	check( 'rel routes: cic_rel_org_save cleans the Relationship with cic_rel_clean_choice() before cic_rel_set()', in_order( strpos( $rrOs, 'cic_rel_clean_choice(' ), strpos( $rrOs, 'cic_rel_set(' ) ) );
	check( 'rel routes: cic_rel_org_save never names the Partnership level, Listed, In the Strip or type', '' !== $rrOs && ! array_filter( [ 'cic_org_level', 'cic_org_listed', 'cic_org_strip', 'cic_type' ], fn( $k ) => false !== strpos( $rrOs, $k ) ) );
	check( 'rel routes: cic_rel_org_save gives cic_org_clean_details() only site and loc, and refuses before it saves', false !== strpos( $rrOs, "array_intersect_key( \$in, array_flip( [ 'site', 'loc' ] ) )" ) && in_order( strpos( $rrOs, 'return cic_bad(' ), strpos( $rrOs, 'wp_update_post(' ) ) && in_order( strpos( $rrOs, 'return cic_bad(' ), strpos( $rrOs, 'cic_org_save_details(' ) ) );
	check( 'rel routes: cic_rel_org_save uses the Relationship box\'s refusal texts', false !== strpos( $rrOs, "'It has Members, so it can’t be a Prospect.'" ) && false !== strpos( $rrOs, "'Partner, because it has a Partnership level.'" ) );
	check( 'rel routes: a missing record is 404 cic_rel_missing "That record isn’t there any more."', false !== strpos( $rrSrc, "new WP_Error( 'cic_rel_missing', 'That record isn’t there any more.', [ 'status' => 404 ] )" ) );
	$rrAb = fn_body( $rrFile, 'cic_rel_about' );
	check( 'rel routes: cic_rel_about answers 404 cic_rel_missing for an org or contact that was sent and isn\'t a live record, before cic_tp_about()', in_order( strpos( $rrAb, "cic_rel_is( \$org, 'ci_org' )" ), strpos( $rrAb, 'return cic_rel_missing()' ), strpos( $rrAb, 'cic_tp_about(' ) ) && false !== strpos( $rrAb, "cic_rel_is( \$contact, 'ci_contact' )" ) );
	check( 'rel routes: cic_rel_about puts "Choose an Organization or a Contact for this." under fields.org when the body names no record', false !== strpos( $rrAb, "'org' => \$msg ] + \$errors" ) );
	check( 'rel routes: adding a touchpoint or a note goes through cic_rel_about, never cic_tp_about() directly', false !== strpos( fn_body( $rrFile, 'cic_rel_rest_tp_add' ), 'cic_rel_about(' ) && false !== strpos( fn_body( $rrFile, 'cic_rel_rest_note_add' ), 'cic_rel_about(' ) && 1 === substr_count( $rrSrc, 'cic_tp_about( $' ) );
	check( 'rel routes: rest.php never names the Contacts capability (cic_rel_can() is the gate)', false === strpos( $rrSrc, 'cic_manage_relationships' ) );
	lift( $rrFile, 'cic_rel_args' );
	check( 'rel routes: cic_rel_args makes each text a string and each ID a non-negative integer, so a forged array is refused', [ 'a' => [ 'type' => 'string' ], 'b' => [ 'type' => 'integer', 'minimum' => 0 ] ] === cic_rel_args( [ 'a' ], [ 'b' ] ) );
	check( 'rel routes: every method but GET /rel/index, GET /rel/people, GET /rel/saved, GET /rel/saved/export and GET /rel/knowledge has args, from cic_rel_args, arrays only for a task\'s checklist and links and a template\'s steps', 30 === substr_count( $rrSrc, "'args'                => " ) && false === strpos( $rrSrc, "'type' => 'array'" ) && 3 === substr_count( $rrSrc, "'type'  => 'array'," ) );
	// staff tasks (phase 6): four routes, tasks in both panels, counts in the index
	foreach ( [ 'GET' => 'cic_rel_rest_tasks', 'POST' => 'cic_rel_rest_task_add', 'DELETE' => 'cic_rel_rest_task_delete' ] as $trM => $trCb ) {
		check( "rel routes: $trM /rel/tasks… is registered with cic_rel_rest_can and $trCb", (bool) preg_match( "#'/rel/tasks[^']*',.*?'methods'             => '$trM',\\s*'permission_callback' => 'cic_rel_rest_can',\\s*'callback'            => '$trCb',#s", $rrSrc ) );
		check( "rel routes: $trCb answers only through cic_rel_private()", '' !== fn_body( $rrFile, $trCb ) && substr_count( fn_body( $rrFile, $trCb ), 'return ' ) === substr_count( fn_body( $rrFile, $trCb ), 'return cic_rel_private(' ) );
	}
	check( 'rel routes: POST /rel/tasks/{id} is registered with cic_rel_rest_can and cic_rel_rest_task_save', (bool) preg_match( "#'/rel/tasks/\\(\\?P<id>\\\\d\\+\\)',.*?'callback'            => 'cic_rel_rest_task_save',#s", $rrSrc ) && 1 === substr_count( $rrSrc, "'cic_rel_rest_task_save'" ) );
	check( 'rel routes: the task routes limit status, repeat_unit and repeat_from to their choices, and who to me, all, none or digits', false !== strpos( $rrSrc, "'enum' => [ 'open', 'done' ]" ) && false !== strpos( $rrSrc, "'enum' => [ '', 'week', 'month' ]" ) && false !== strpos( $rrSrc, "'enum' => [ 'due', 'done' ]" ) && false !== strpos( $rrSrc, "'cic_rel_valid_who'" ) );
	foreach ( [ 'cic_rel_rest_task_add', 'cic_rel_rest_task_save' ] as $trCb ) {
		check( "rel routes: $trCb writes through cic_task_add() or cic_task_update() as the signed-in staff member, keeping no rule of its own", (bool) preg_match( '/cic_task_(add|update)\\(/', fn_body( $rrFile, $trCb ) ) && false !== strpos( fn_body( $rrFile, $trCb ), 'get_current_user_id()' ) && false === strpos( fn_body( $rrFile, $trCb ), 'cic_task_owner_ok' ) );
	}
	check( 'rel routes: DELETE /rel/tasks/{id} deletes with cic_task_delete() as the signed-in staff member, through cic_rel_deleted()', false !== strpos( fn_body( $rrFile, 'cic_rel_rest_task_delete' ), 'cic_rel_deleted( cic_task_delete(' ) && false !== strpos( fn_body( $rrFile, 'cic_rel_rest_task_delete' ), 'get_current_user_id()' ) );
	check( 'rel routes: a task answers the panel it was made from when from is org or contact, else its own row', false !== strpos( fn_body( $rrFile, 'cic_rel_task_answer' ), 'cic_rel_from_panel(' ) && 4 === substr_count( $rrSrc, 'cic_rel_task_answer(' ) );
	check( 'rel routes: both panels list their tasks with cic_task_list() (open, then done)', false !== strpos( fn_body( $rrFile, 'cic_rel_org_panel' ), "cic_task_list( [ 'org' => \$oid ] )" ) && false !== strpos( fn_body( $rrFile, 'cic_rel_contact_panel' ), "cic_task_list( [ 'contact' => \$cid ] )" ) && false !== strpos( fn_body( $rrFile, 'cic_rel_org_panel' ), "'tasks'       =>" ) && false !== strpos( fn_body( $rrFile, 'cic_rel_contact_panel' ), "'tasks'       =>" ) );
	check( 'rel routes: the index counts open tasks with one cic_task_open_counts() call, not one per row', 1 === substr_count( fn_body( $rrFile, 'cic_rel_index_data' ), 'cic_task_open_counts()' ) && 2 === substr_count( fn_body( $rrFile, 'cic_rel_index_data' ), "'tasks'" ) );
}
$rrIn = [];
foreach ( [ "$ROOT/careers-industry-core", "$ROOT/careers-industry" ] as $rrDir ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $rrDir, FilesystemIterator::SKIP_DOTS ) ) as $cf ) {
		if ( 'php' === $cf->getExtension() && preg_match( "#'/rel/#", (string) file_get_contents( (string) $cf ) ) ) {
			$rrIn[] = substr( (string) $cf, strlen( "$ROOT/" ) );
		}
	}
}
check( 'rel routes: the /rel/ routes are registered only in inc/relationships/rest.php (' . implode( ', ', $rrIn ) . ')', [ 'careers-industry-core/inc/relationships/rest.php' ] === $rrIn );

// ---------- Relationships: the Relationships page (lists and search) ----------
$rpFile = "$core/relationships/page.php";
$rpSrc  = (string) @file_get_contents( $rpFile );
$rpJs   = (string) @file_get_contents( "$ROOT/careers-industry-core/assets/relationships.js" );
check( 'rel page: inc/relationships/page.php, assets/relationships.js and assets/relationships.css exist', '' !== $rpSrc && '' !== $rpJs && is_file( "$ROOT/careers-industry-core/assets/relationships.css" ) );
check( 'rel page: the module loads core, relationship, contacts, connect, touchpoints, tasks, task-mail, task-feed, plans, plan-follow, people, saved, knowledge, csv, import, admin, contacts-admin, rest, then page', (bool) preg_match( "/foreach \( \[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'tasks', 'task-mail', 'task-feed', 'plans', 'plan-follow', 'people', 'saved', 'knowledge', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' \] as \\\$cic_part \) \{/", $relMain ) );
$rpMenu = (string) file_get_contents( "$core/admin-menu.php" );
check( 'rel page: the menu order has Relationships after Accounts and before Contacts', (bool) preg_match( "/'cic-accounts', 'cic-relationships', 'edit\.php\?post_type=ci_contact'/", $rpMenu ) );
$rpM = fn_body( $rpFile, 'cic_rel_page_menu' );
check( 'rel page: the menu item is "Relationships" under Collections, slug cic-relationships, for cic_manage_relationships', false !== strpos( $rpM, "add_submenu_page( 'cic-collections', 'Relationships', 'Relationships', 'cic_manage_relationships', 'cic-relationships', 'cic_rel_page' )" ) && false !== strpos( $rpSrc, "add_action( 'admin_menu', 'cic_rel_page_menu' );" ) );
$rpA = fn_body( $rpFile, 'cic_rel_page_assets' );
check( 'rel page: the assets load only on the page\'s own hook', false !== strpos( $rpSrc, "add_action( 'admin_enqueue_scripts', 'cic_rel_page_assets' );" ) && in_order( strpos( $rpA, "get_plugin_page_hook( 'cic-relationships', 'cic-collections' ) !== \$hook" ), strpos( $rpA, 'return;' ), strpos( $rpA, 'wp_enqueue_script(' ) ) );
check( 'rel page: script and style handles cic-relationships, versioned with CIC_VERSION', false !== strpos( $rpA, "wp_enqueue_script( 'cic-relationships', CIC_URL . 'assets/relationships.js', [], CIC_VERSION, true )" ) && false !== strpos( $rpA, "wp_enqueue_style( 'cic-relationships', CIC_URL . 'assets/relationships.css', [], CIC_VERSION )" ) );
check( 'rel page: window.cicRel comes before the script, with JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE', false !== strpos( $rpA, "wp_add_inline_script( 'cic-relationships', 'window.cicRel = ' . wp_json_encode( cic_rel_page_config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' )" ) );
$rpC = fn_body( $rpFile, 'cic_rel_page_config' );
check( 'rel page: the config has rest, nonce, today, kinds, rels, degrees, types, editOrg, editContact, io, me, staff and events', 13 === count( array_filter( [ 'rest', 'nonce', 'today', 'kinds', 'rels', 'degrees', 'types', 'editOrg', 'editContact', 'io', 'me', 'staff', 'events' ], fn( $k ) => false !== strpos( $rpC, "'$k'" ) ) ) && false !== strpos( $rpC, "esc_url_raw( rest_url( 'ci/v1/' ) )" ) && false !== strpos( $rpC, "wp_create_nonce( 'wp_rest' )" ) && false !== strpos( $rpC, "wp_date( 'Y-m-d' )" ) );
$rpP = fn_body( $rpFile, 'cic_rel_page' );
check( 'rel page: the io config key is the import kinds and cic_imp_columns()', false !== strpos( $rpC, "'io'" ) && false !== strpos( $rpC, "'kinds'   => CIC_IMP_KINDS" ) && false !== strpos( $rpC, "'columns' => cic_imp_columns()" ) );
check( 'rel page: the script cic-relationships-import loads after cic-relationships, versioned with CIC_VERSION', false !== strpos( $rpA, "wp_enqueue_script( 'cic-relationships-import', CIC_URL . 'assets/relationships-import.js', [ 'cic-relationships' ], CIC_VERSION, true )" ) && strpos( $rpA, "'cic-relationships-panel'" ) < strpos( $rpA, "'cic-relationships-import'" ) );
check( 'rel page: the shell has the first tab My tasks and its hidden panel, with the calendar section left hidden for later', false !== strpos( $rpP, 'id="cic-rel-tab-tasks" data-tab="tasks" aria-selected="false" aria-controls="cic-rel-tasks"' ) && false !== strpos( $rpP, '>My tasks</button>' ) && strpos( $rpP, 'id="cic-rel-tab-tasks"' ) < strpos( $rpP, 'id="cic-rel-tab-orgs"' ) && false !== strpos( $rpP, '<div class="cic-rel__tasks" id="cic-rel-tasks" role="tabpanel" aria-labelledby="cic-rel-tab-tasks" hidden>' ) && false !== strpos( $rpP, '<section id="cic-rel-feed" hidden></section>' ) && false !== strpos( $rpP, 'class="nav-tab nav-tab-active" role="tab" id="cic-rel-tab-orgs"' ) );
check( 'rel page: the script cic-relationships-tasks loads after cic-relationships-panel, before the import script, versioned with CIC_VERSION', false !== strpos( $rpA, "wp_enqueue_script( 'cic-relationships-tasks', CIC_URL . 'assets/relationships-tasks.js', [ 'cic-relationships' ], CIC_VERSION, true )" ) && strpos( $rpA, "'cic-relationships-panel'" ) < strpos( $rpA, "'cic-relationships-tasks'" ) && strpos( $rpA, "'cic-relationships-tasks'" ) < strpos( $rpA, "'cic-relationships-import'" ) );
check( 'rel page: the shell has the third tab and the hidden Import and export panel', false !== strpos( $rpP, 'id="cic-rel-tab-io" data-tab="io" aria-selected="false" aria-controls="cic-rel-io"' ) && false !== strpos( $rpP, '>Import and export</button>' ) && false !== strpos( $rpP, '<div class="cic-rel__io" id="cic-rel-io" role="tabpanel" aria-labelledby="cic-rel-tab-io" hidden></div>' ) );
check( 'rel page: the shell has the heading, the tabs, the search box, the count line as the only live region and the empty panel', false !== strpos( $rpP, '<h1>Relationships</h1>' ) && false !== strpos( $rpP, 'role="tablist"' ) && false !== strpos( $rpP, 'Search Organizations and Contacts by name, email or employer' ) && false !== strpos( $rpP, 'id="cic-rel-count" role="status"' ) && false === strpos( $rpP, 'aria-live' ) && 1 === substr_count( $rpP, 'role="status"' ) && false !== strpos( $rpP, 'id="cic-rel-panel"' ) && false !== strpos( $rpP, 'id="cic-rel-scrim"' ) );
check( 'rel page: the page refuses without the capability, even when called', false !== strpos( $rpP, "current_user_can( 'cic_manage_relationships' )" ) );
// the pure helpers of relationships.js, lifted and run in node
$rpFns = '';
foreach ( [ 'relEsc', 'relMatch', 'relDays', 'relSince', 'relDate', 'relQuiet', 'relClassLine' ] as $rpName ) {
	$rpOne = js_fn_src( $rpJs, $rpName );
	check( "rel page: $rpName() is a top-level function in relationships.js", '' !== $rpOne );
	$rpFns .= $rpOne . "\n";
}
$rpD   = fn( $n ) => gmdate( 'Y-m-d', strtotime( "2026-12-07 -$n days UTC" ) );
$rpOut = js_run(
	$rpFns . 'var T = "2026-12-07"; console.log(JSON.stringify({'
	. 'esc: relEsc("<img src=x onerror=\"a\">&\'"),'
	. 'm1: relMatch("e2e acme studio dana@acme.com design director", "  DANA@acm "), m2: relMatch("dana lee", "lee dana"), m3: relMatch("dana lee", "dana x"), m4: relMatch("dana lee", ""),'
	. 's0: relSince("", T), s1: relSince(T, T), s2: relSince("' . $rpD( 1 ) . '", T), s3: relSince("' . $rpD( 59 ) . '", T), s4: relSince("' . $rpD( 100 ) . '", T), s5: relSince("' . $rpD( 800 ) . '", T),'
	. 'dst: relDays("2026-03-01", "2026-03-15"), dstS: relSince("2026-03-01", "2026-03-15"), dstB: relDays("2026-10-25", "2026-11-08"),'
	. 'd1: relDate("2026-12-04"), d2: relDate("2026-09-09"), d3: relDate("2026-06-01"), d4: relDate("2026-03-03"),'
	. 'q90: relQuiet({ rel: "engaged", last: "' . $rpD( 90 ) . '" }, T), q89: relQuiet({ rel: "engaged", last: "' . $rpD( 89 ) . '" }, T), qNone: relQuiet({ rel: "engaged", last: "" }, T), qPartner: relQuiet({ rel: "partner", last: "" }, T),'
	. 'qProspect: relQuiet({ rel: "prospect", last: "" }, T), qDormant: relQuiet({ rel: "dormant", last: "" }, T),'
	. 'c1: relClassLine({ classYear: "2019", degree: "gd" }), c2: relClassLine({ classYear: "2019", degree: "" }), c3: relClassLine({ classYear: "", degree: "gd" }), c4: relClassLine({ classYear: "2005", degree: "id" })'
	. '}));'
);
check( 'rel page: node ran the helpers', is_array( $rpOut ) );
$rpOut = is_array( $rpOut ) ? $rpOut : [];
check( 'rel page: relEsc leaves no < > " or \'', isset( $rpOut['esc'] ) && ! preg_match( '/[<>"\']/', $rpOut['esc'] ) && false !== strpos( $rpOut['esc'], '&amp;' ) );
check( 'rel page: relMatch ignores case and extra spaces and matches part of an email', true === ( $rpOut['m1'] ?? null ) );
check( 'rel page: relMatch takes the words in any order, needs every one, and an empty search matches', true === ( $rpOut['m2'] ?? null ) && false === ( $rpOut['m3'] ?? null ) && true === ( $rpOut['m4'] ?? null ) );
check( 'rel page: relSince says "No touchpoints yet", "today" and "1 day ago"', 'No touchpoints yet' === ( $rpOut['s0'] ?? '' ) && 'Last touchpoint today' === ( $rpOut['s1'] ?? '' ) && 'Last touchpoint 1 day ago' === ( $rpOut['s2'] ?? '' ) );
check( 'rel page: relSince counts days under 60, months under 730, then years', 'Last touchpoint 59 days ago' === ( $rpOut['s3'] ?? '' ) && 'Last touchpoint 3 months ago' === ( $rpOut['s4'] ?? '' ) && 'Last touchpoint 2 years ago' === ( $rpOut['s5'] ?? '' ) );
check( 'rel page: relDays counts whole days across the clock changes', 14 === ( $rpOut['dst'] ?? null ) && 'Last touchpoint 14 days ago' === ( $rpOut['dstS'] ?? '' ) && 14 === ( $rpOut['dstB'] ?? null ) );
check( 'rel page: relDate writes AP dates', 'Dec. 4, 2026' === ( $rpOut['d1'] ?? '' ) && 'Sept. 9, 2026' === ( $rpOut['d2'] ?? '' ) && 'June 1, 2026' === ( $rpOut['d3'] ?? '' ) && 'March 3, 2026' === ( $rpOut['d4'] ?? '' ) );
check( 'rel page: relQuiet is Partner or Engaged with no touchpoint in 90 days or none', true === ( $rpOut['q90'] ?? null ) && false === ( $rpOut['q89'] ?? null ) && true === ( $rpOut['qNone'] ?? null ) && true === ( $rpOut['qPartner'] ?? null ) && false === ( $rpOut['qProspect'] ?? null ) && false === ( $rpOut['qDormant'] ?? null ) );
check( 'rel page: relClassLine is "GD ’19", "Class of 2019" or nothing', 'GD ’19' === ( $rpOut['c1'] ?? '' ) && 'Class of 2019' === ( $rpOut['c2'] ?? '' ) && '' === ( $rpOut['c3'] ?? null ) && 'ID ’05' === ( $rpOut['c4'] ?? '' ) );
// markup goes through relEsc(): no property of a record is joined into a string without it (a heuristic; spec 43's markup test is the real guard)
check( 'rel page: relationships.js builds its markup with relEsc()', substr_count( $rpJs, 'relEsc(' ) > 10 && false !== strpos( $rpJs, '.innerHTML = ' ) );
preg_match_all( "/'\s*\+\s*(?!relEsc\()[A-Za-z_$][\w$]*\.[A-Za-z_$]/", $rpJs, $rpRaw1 );
preg_match_all( "/[A-Za-z_$][\w$]*\.[A-Za-z_$][\w$]*\s*\+\s*'/", $rpJs, $rpRaw2 );
check( 'rel page: no property is joined into a string without relEsc() (' . implode( ' | ', array_merge( $rpRaw1[0], $rpRaw2[0] ) ) . ')', ! $rpRaw1[0] && ! $rpRaw2[0] );
check( 'rel page: the API sends the nonce, JSON, same-origin credentials and no-store', false !== strpos( $rpJs, "'X-WP-Nonce'" ) && false !== strpos( $rpJs, "credentials: 'same-origin'" ) && false !== strpos( $rpJs, "cache: 'no-store'" ) );
check( 'rel page: the search waits 150 ms after typing', (bool) preg_match( '/setTimeout\(function \(\) \{[^}]*\}, 150\)/', $rpJs ) );

// ---------- Relationships: the side panel ----------
$rsJs = (string) @file_get_contents( "$ROOT/careers-industry-core/assets/relationships-panel.js" );
check( 'rel panel: assets/relationships-panel.js exists', '' !== $rsJs );
check( 'rel panel: the script is enqueued as cic-relationships-panel after cic-relationships, versioned with CIC_VERSION', false !== strpos( $rpA, "wp_enqueue_script( 'cic-relationships-panel', CIC_URL . 'assets/relationships-panel.js', [ 'cic-relationships' ], CIC_VERSION, true )" ) );
check( 'rel panel: the panel is a modal dialog labelled by its name heading', false !== strpos( $rpP, 'id="cic-rel-panel" role="dialog" aria-modal="true" aria-labelledby="cic-rel-p-name"' ) && false !== strpos( $rsJs, 'id="cic-rel-p-name"' ) );
check( 'rel panel: the panel has its own status line', false !== strpos( $rsJs, 'class="cic-rel-p__status" role="status"' ) );
$rsFns = '';
foreach ( [ 'relFoldOpen', 'relTpLine', 'relFoldSummary', 'relConnected' ] as $rsName ) {
	$rsOne = js_fn_src( $rsJs, $rsName );
	check( "rel panel: $rsName() is a top-level function in relationships-panel.js", '' !== $rsOne );
	$rsFns .= $rsOne . "\n";
}
$rsOut = js_run(
	js_fn_src( $rpJs, 'relDate' ) . "\n" . $rsFns . 'var five = ["Ana", "Ben", "Cy", "Di", "Ed"].map(function (n) { return { name: n }; }); console.log(JSON.stringify({'
	. 'f1: relFoldOpen({ "org:details": true }, "org", "details", false), f2: relFoldOpen({}, "org", "details", false), f3: relFoldOpen({ "org:details": false }, "org", "details", true), f4: relFoldOpen(null, "contact", "notes", true), f5: relFoldOpen({ "org:details": "yes" }, "org", "details", false),'
	. 't1: relTpLine({ kindLabel: "Email", contactName: "Dana Lee", orgName: "Acme Studio" }, "org"), t2: relTpLine({ kindLabel: "Email", contactName: "Dana Lee", orgName: "Acme Studio" }, "contact"), t3: relTpLine({ kindLabel: "Email", contactName: "", orgName: "" }, "org"), t4: relTpLine({ kindLabel: "Call", contactName: "", orgName: "" }, "contact"),'
	. 'u1: relFoldSummary("touchpoints", { touchpoints: [ { date: "2026-12-04" }, { date: "2026-11-02" } ] }), u2: relFoldSummary("touchpoints", { touchpoints: [] }), u3: relFoldSummary("contacts", { contacts: five }), u4: relFoldSummary("contacts", { contacts: five.slice(0, 2) }), u5: relFoldSummary("contacts", { contacts: [] }),'
	. 'u6: relFoldSummary("notes", { notes: [ {}, {}, {} ] }), u7: relFoldSummary("notes", { notes: [] }), u8: relFoldSummary("members", { members: [ {} ] }), u9: relFoldSummary("members", { members: [] }),'
	. 'u10: relFoldSummary("log", {}), u11: relFoldSummary("details", { kind: "org" }), u12: relFoldSummary("details", { kind: "contact" }),'
	. 'c1: relConnected("Dana Lee", "dana@acme.com", ["name", "email", "phone", "title", "class_year", "degree"]), c2: relConnected("Sam Ortiz", "sam@acme.com", ["org", "title", "phone", "email", "name"]), c3: relConnected("Ana", "ana@x.com", []), c4: relConnected("Ana", "ana@x.com", ["degree", "org", "name", "email", "phone", "title", "class_year"])'
	. '}));'
);
check( 'rel panel: node ran the panel helpers', is_array( $rsOut ) );
$rsOut = is_array( $rsOut ) ? $rsOut : [];
check( 'rel panel: relFoldOpen takes a remembered true or false over the default, and the default otherwise', true === ( $rsOut['f1'] ?? null ) && false === ( $rsOut['f2'] ?? null ) && false === ( $rsOut['f3'] ?? null ) && true === ( $rsOut['f4'] ?? null ) && false === ( $rsOut['f5'] ?? null ) );
check( 'rel panel: relTpLine says "Email with Dana Lee" on an Organization, "Email at Acme Studio" on a Contact, else the kind', 'Email with Dana Lee' === ( $rsOut['t1'] ?? '' ) && 'Email at Acme Studio' === ( $rsOut['t2'] ?? '' ) && 'Email' === ( $rsOut['t3'] ?? '' ) && 'Call' === ( $rsOut['t4'] ?? '' ) );
check( 'rel panel: the Touchpoints summary is "2, latest Dec. 4, 2026" or "None yet"', '2, latest Dec. 4, 2026' === ( $rsOut['u1'] ?? '' ) && 'None yet' === ( $rsOut['u2'] ?? '' ) );
check( 'rel panel: the Contacts summary is the first three names and " +{n}", or "None"', 'Ana, Ben, Cy +2' === ( $rsOut['u3'] ?? '' ) && 'Ana, Ben' === ( $rsOut['u4'] ?? '' ) && 'None' === ( $rsOut['u5'] ?? '' ) );
check( 'rel panel: the Notes and Members summaries are the count, or "None yet" and "None"', '3' === ( $rsOut['u6'] ?? '' ) && 'None yet' === ( $rsOut['u7'] ?? '' ) && '1' === ( $rsOut['u8'] ?? '' ) && 'None' === ( $rsOut['u9'] ?? '' ) );
check( 'rel panel: the Log and Details summaries are fixed', 'Date, type, what happened' === ( $rsOut['u10'] ?? '' ) && 'Name, website, location and email domains' === ( $rsOut['u11'] ?? '' ) && 'Profile, work, contact and address' === ( $rsOut['u12'] ?? '' ) );
check( 'rel panel: relConnected names an alumna\'s locked fields: name, email, phone, job title, class year and degree', 'Connected to Dana Lee’s account (dana@acme.com). Their name, email, phone, job title, class year and degree come from their account and only they can change them.' === ( $rsOut['c1'] ?? '' ) );
check( 'rel panel: relConnected names an employer Member\'s locked fields, Organization included, in the form\'s order', 'Connected to Sam Ortiz’s account (sam@acme.com). Their name, email, phone, job title and Organization come from their account and only they can change them.' === ( $rsOut['c2'] ?? '' ) );
check( 'rel panel: relConnected with nothing locked is the first sentence alone; with all seven, all in order', 'Connected to Ana’s account (ana@x.com).' === ( $rsOut['c3'] ?? '' ) && 'Connected to Ana’s account (ana@x.com). Their name, email, phone, job title, Organization, class year and degree come from their account and only they can change them.' === ( $rsOut['c4'] ?? '' ) );
check( 'rel panel: the connected line is built from the panel\'s locked list', false !== strpos( $rsJs, 'relEsc(relConnected(who, email, lock))' ) );
check( 'rel panel: Escape, Close and the scrim go through leave()', (bool) preg_match( "/ev\.key === 'Escape'[^\n]*leave\(\)/", $rsJs ) && false !== strpos( $rsJs, "if (p === 'close') return leave();" ) && false !== strpos( $rsJs, "scrim.addEventListener('click', leave)" ) );
$rsLeave = js_fn_src( $rsJs, 'leave' );
check( 'rel panel: leave() asks "Close without saving? What you typed will be lost." when something is typed, and Cancel keeps the panel and the focus', false !== strpos( $rsJs, "'Close without saving? What you typed will be lost.'" ) && false !== strpos( $rsLeave, 'typed() && !window.confirm(LOSE)' ) && false !== strpos( $rsLeave, 'at.focus()' ) && before( $rsLeave, 'window.confirm(LOSE)', 'close()' ) );
$rsTyped = js_fn_src( $rsJs, 'typed' );
check( 'rel panel: typed() compares each form field with how it was drawn (defaultValue, the option drawn selected)', false !== strpos( $rsTyped, 'f.defaultValue' ) && false !== strpos( $rsTyped, 'o.defaultSelected' ) && false !== strpos( $rsTyped, '[data-form] input' ) );
$rsRedraw = js_fn_src( $rsJs, 'redraw' );
check( 'rel panel: redraw() draws the open record again, keeping what was typed, but not while a save is out', false !== strpos( $rsRedraw, 'P.data && !P.busy' ) && false !== strpos( $rsRedraw, 'drawBody()' ) && false !== strpos( $rsJs, 'P.busy++;' ) && 2 === substr_count( $rsJs, 'P.busy--;' ) );
check( 'rel page: the index redraws the open panel when its Organizations change, the first load included', (bool) preg_match( '/if \(orgs !== orgsWere && R\.panel[^\n]*R\.panel\.redraw\(\);/', $rpJs ) );
check( 'rel panel: the Relationship select is off while it saves', (bool) preg_match( '/s\.disabled = true;[^\n]*\n\s*send\([^\n]*\n\s*s\.disabled = false;/', $rsJs ) );
check( 'rel panel: a save answered after staff moved to another record still refreshes the lists', (bool) preg_match( '/if \(n === P\.seq\) return d;\s*R\.refresh\(\);/', $rsJs ) );
$rsClose = js_fn_src( $rsJs, 'close' );
check( 'rel panel: closing gives the focus back to what opened the panel', '' !== $rsClose && false !== strpos( $rsClose, '.focus(' ) && false !== strpos( $rsClose, 'opener' ) );
check( 'rel panel: fold memory is localStorage cicRelFolds', false !== strpos( $rsJs, "'cicRelFolds'" ) && false !== strpos( $rsJs, 'localStorage' ) );
check( 'rel panel: relationships-panel.js defines cicRel.panel with open, close and redraw', false !== strpos( $rsJs, 'R.panel = { open: open, close: close, redraw: redraw }' ) );
check( 'rel panel: saves refresh the lists, and a gone record says so', substr_count( $rsJs, 'R.refresh()' ) >= 1 && false !== strpos( $rsJs, 'That record isn’t there any more.' ) );
// markup goes through relEsc() (a heuristic; spec 43's markup tests are the real guard)
check( 'rel panel: relationships-panel.js builds its markup with relEsc()', substr_count( $rsJs, 'relEsc(' ) > 20 && false !== strpos( $rsJs, '.innerHTML = ' ) );
preg_match_all( "/'\s*\+\s*(?!relEsc\()[A-Za-z_$][\w$]*\.[A-Za-z_$]/", $rsJs, $rsRaw1 );
preg_match_all( "/[A-Za-z_$][\w$]*\.[A-Za-z_$][\w$]*\s*\+\s*'/", $rsJs, $rsRaw2 );
check( 'rel panel: no property is joined into a string without relEsc() (' . implode( ' | ', array_merge( $rsRaw1[0], $rsRaw2[0] ) ) . ')', ! $rsRaw1[0] && ! $rsRaw2[0] );
check( 'rel page: a failed index load is said in the count line too, so it is announced', false !== strpos( $rpJs, 'countEl.textContent = FAIL;' ) );


// ---------- Relationships: tasks on the side panel and the Open tasks segment ----------
check( 'rel tasks: the config carries me (get_current_user_id()), staff (cic_task_staff()) and events (cic_task_events())', false !== strpos( $rpC, "'me'" ) && false !== strpos( $rpC, 'get_current_user_id()' ) && false !== strpos( $rpC, "'staff'" ) && false !== strpos( $rpC, 'cic_task_staff()' ) && false !== strpos( $rpC, "'events'" ) && false !== strpos( $rpC, 'cic_task_events()' ) );
check( 'rel tasks: the Organization folds are log, tasks, touchpoints, saved, notes, knowledge, contacts, members, details and the Contact folds log, tasks, touchpoints, notes, details', false !== strpos( $rsJs, "org: ['log', 'tasks', 'touchpoints', 'saved', 'notes', 'knowledge', 'contacts', 'members', 'details'], contact: ['log', 'tasks', 'touchpoints', 'notes', 'details']" ) && false !== strpos( $rsJs, "tasks: 'Tasks'" ) );
check( 'rel tasks: the Organization segments are Active, Partners, Prospects, Quiet 90+ days, Open tasks, Dormant, All, and Open tasks is tasks > 0', false !== strpos( $rpJs, "orgs: [['active', 'Active'], ['partners', 'Partners'], ['prospects', 'Prospects'], ['quiet', 'Quiet 90+ days'], ['tasks', 'Open tasks'], ['dormant', 'Dormant'], ['all', 'All']]" ) && (bool) preg_match( "/seg === 'tasks'[^\n]*x\.tasks/", $rpJs ) );
check( 'rel tasks: the head\'s buttons are Log touchpoint, Add task, Add note, in that order', before( $rsJs, "btn('Log touchpoint', 'log', 0, 'button button-primary')", "btn('Add task', 'task')" ) && before( $rsJs, "btn('Add task', 'task')", "btn('Add note', 'note')" ) );
$rtFns = '';
foreach ( [ 'relDays', 'relDate', 'relTaskDate', 'relDueLine' ] as $rtName ) {
	$rtOne = js_fn_src( $rpJs, $rtName );
	check( "rel tasks: $rtName() is a top-level function in relationships.js", '' !== $rtOne );
	$rtFns .= $rtOne . "\n";
}
foreach ( [ 'relTaskForm', 'relTaskBody', 'relTaskRepeat' ] as $rtName ) {
	$rtOne = js_fn_src( $rsJs, $rtName );
	check( "rel tasks: $rtName() is a top-level function in relationships-panel.js", '' !== $rtOne );
	$rtFns .= $rtOne . "\n";
}
$rtFns .= js_fn_src( $rpJs, 'relEsc' ) . "\n" . js_fn_src( $rsJs, 'relFoldSummary' ) . "\n" . js_fn_src( $rsJs, 'relPlanLines' ) . "\n" . js_fn_src( $rsJs, 'relPlanLinks' ) . "\n" . js_fn_src( (string) @file_get_contents( "$ROOT/careers-industry-core/assets/relationships-tasks.js" ), 'relTaskDetail' ) . "\n";
$rtCases = [ // [ due, status, done on, today ]: the five cases of cic_task_due_line() in task 1, the year crossings and a done task with no date
	[ '2026-12-07', 'open', '', '2026-12-07' ], [ '2026-12-08', 'open', '', '2026-12-07' ], [ '2026-12-20', 'open', '', '2026-12-07' ], [ '2026-12-03', 'open', '', '2026-12-07' ],
	[ '', 'open', '', '2026-12-07' ], [ '2026-12-03', 'done', '2026-12-05', '2026-12-07' ], [ '2027-01-01', 'open', '', '2026-12-31' ], [ '2027-01-02', 'open', '', '2026-12-31' ],
	[ '2025-11-30', 'open', '', '2026-01-02' ], [ '2026-03-01', 'done', '2025-12-30', '2026-01-02' ], [ '2026-12-03', 'done', '', '2026-12-07' ],
];
$rtWant = array_map( fn( $c ) => cic_task_due_line( $c[0], $c[1], $c[2], $c[3] ), $rtCases );
$rtOut  = js_run(
	$rtFns . 'var cases = ' . json_encode( $rtCases ) . '; var five = [ { status: "open", due: "2026-12-12" }, { status: "open", due: "2026-12-09" }, { status: "open", due: "" }, { status: "done", due: "2026-11-01", doneOn: "2026-12-01" } ];'
	. 'console.log(JSON.stringify({ due: cases.map(function (c) { return relDueLine({ due: c[0], status: c[1], doneOn: c[2] }, c[3]); }),'
	. 's1: relFoldSummary("tasks", { tasks: [ { status: "open", due: "2026-12-09" } ] }), s2: relFoldSummary("tasks", { tasks: five }), s3: relFoldSummary("tasks", { tasks: [ { status: "done", due: "" } ] }), s4: relFoldSummary("tasks", { tasks: [] }), s5: relFoldSummary("tasks", {}),'
	. 's6: relFoldSummary("tasks", { tasks: [ { status: "open", due: "" }, { status: "open", due: "" } ] }),'
	. 'form: relTaskForm(null, { form: "task", id: "x", me: 7, staff: [ { id: 7, name: "Me" }, { id: 9, name: "Ann <b>" } ], submit: "Add task" }),'
	. 'edit: relTaskForm({ id: 5, title: "E2E Task <img src=x onerror=alert(1)>", due: "2026-12-09", owner: 9, ownerName: "Ann", repeat: { every: 2, unit: "month", from: "done" }, notes: "a \"b\"", event: 0 }, { form: "task-edit", id: "y", me: 7, staff: [ { id: 7, name: "Me" } ], events: [ { id: 3, title: "Expo", date: "2026-12-10" } ], submit: "Save task" }),'
	. 'x: relTaskForm({ id: 6, title: "t", expo: 4, expoName: "Spring", checklist: [ { t: "A <img src=x onerror=alert(1)>", done: true } ], links: [ { url: "https://example.com", label: "Form" } ] }, { form: "task-edit", id: "z", me: 7, staff: [ { id: 7, name: "Me" } ], expos: [ { id: 4, title: "Spring", date: "2027-03-04" } ], submit: "Save task" }),'
	. 'step: relTaskForm({ id: 8, title: "s", event: 3, eventName: "Expo", plan: { template: 1 } }, { form: "task-edit", id: "w", me: 7, staff: [ { id: 7, name: "Me" } ], events: [ { id: 3, title: "Expo", date: "2026-12-10" } ], expos: [ { id: 4, title: "Spring", date: "2027-03-04" } ], submit: "Save task" }),'
	. 'detail: relTaskDetail({ id: 5, plan: { templateName: "E2E Plan Workshop", checkLabel: "Registration opens" }, auto: true, checklist: [ { t: "A", done: false }, { t: "B <b>", done: true } ], links: [ { url: "https://example.com", label: "Form" }, { url: "javascript:alert(1)", label: "x" } ] })'
	. '}));'
);
check( 'rel tasks: node ran the task helpers', is_array( $rtOut ) );
$rtOut = is_array( $rtOut ) ? $rtOut : [];
check( 'rel tasks: relDueLine says what cic_task_due_line() says, on every case (' . implode( ' | ', $rtWant ) . ')', ( $rtOut['due'] ?? null ) === $rtWant );
check( 'rel tasks: the Tasks summary is "None open", "1 open", "{n} open", with ", next due {date}" for the soonest open task that has one', 'None open' === ( $rtOut['s4'] ?? '' ) && 'None open' === ( $rtOut['s5'] ?? '' ) && 'None open' === ( $rtOut['s3'] ?? '' ) && '1 open, next due Dec. 9, 2026' === ( $rtOut['s1'] ?? '' ) && '3 open, next due Dec. 9, 2026' === ( $rtOut['s2'] ?? '' ) && '2 open' === ( $rtOut['s6'] ?? '' ) );
$rtForm = (string) ( $rtOut['form'] ?? '' );
$rtEdit = (string) ( $rtOut['edit'] ?? '' );
check( 'rel tasks: the add form has Task, Due, Assigned to (the signed-in person selected), Repeats, Every, Counted from, Notes and "Add task", and no Event', 8 === count( array_filter( [ '>Task</label>', '>Due</label>', '>Assigned to</label>', '>Repeats</label>', '>Every</label>', '>Counted from</label>', '>Notes</label>', '>Add task</button>' ], fn( $x ) => false !== strpos( $rtForm, $x ) ) ) && false !== strpos( $rtForm, '<option value="7" selected>Me</option>' ) && false === strpos( $rtForm, '>Event</label>' ) && false !== strpos( $rtForm, 'data-form="task"' ) );
check( 'rel tasks: the Repeats choices are Doesn’t repeat, Weekly and Monthly, and Every and Counted from stay hidden until one is chosen', false !== strpos( $rtForm, '>Doesn’t repeat</option>' ) && false !== strpos( $rtForm, '>Weekly</option>' ) && false !== strpos( $rtForm, '>Monthly</option>' ) && (bool) preg_match( '/data-repeat hidden/', $rtForm ) && false !== strpos( $rtForm, '>The due date</option>' ) && false !== strpos( $rtForm, '>When it’s done</option>' ) );
check( 'rel tasks: the edit form is filled from the task, shows its Event select when the caller gives Events, and keeps a former staff member as an option', false !== strpos( $rtEdit, 'data-form="task-edit"' ) && false !== strpos( $rtEdit, 'data-id="5"' ) && false !== strpos( $rtEdit, 'value="2026-12-09"' ) && false !== strpos( $rtEdit, '<option value="month" selected>' ) && false !== strpos( $rtEdit, '<option value="done" selected>' ) && false !== strpos( $rtEdit, 'value="2"' ) && false !== strpos( $rtEdit, '>Event</label>' ) && false !== strpos( $rtEdit, '>No Event</option>' ) && false !== strpos( $rtEdit, '<option value="9" selected>Ann (not staff)</option>' ) && false === strpos( $rtEdit, 'data-repeat hidden' ) );
check( 'rel tasks: markup in a title, name or notes is escaped in the forms', ! preg_match( '/<img|<b>/', $rtForm . $rtEdit ) && false !== strpos( $rtEdit, '&lt;img src=x onerror=alert(1)&gt;' ) && false !== strpos( $rtForm, 'Ann &lt;b&gt;' ) && false !== strpos( $rtEdit, 'a &quot;b&quot;' ) );
check( 'rel tasks: a new task is sent through send() with about(), a saved one with from and from_id (about() would clear what the task is about)', false !== strpos( $rsJs, "send(form, path('tasks'), about(relTaskBody(form)))" ) && false !== strpos( $rsJs, "path('tasks', id)" ) && false !== strpos( $rsJs, 'from: P.kind, from_id: P.id' ) );
check( 'rel tasks: deleting a task asks "Delete this task? This can’t be undone." first', false !== strpos( $rsJs, "'Delete this task? This can’t be undone.'" ) );
check( 'rel tasks: "Mark done" has the accessible name "Mark “{title}” done"', false !== strpos( $rsJs, "['Mark “', t.title, '” done']" ) );
check( 'rel tasks: finishing a repeating task says "Done. The next one is due {date}."', false !== strpos( $rsJs, "'Done. The next one is due '" ) );
check( 'rel tasks: the Log a touchpoint form has an "Add a follow-up task" button (aria-expanded) with "Follow-up task" and "Due", which toggles to "No follow-up"', false !== strpos( $rsJs, "'Add a follow-up task'" ) && false !== strpos( $rsJs, "'No follow-up'" ) && false !== strpos( $rsJs, "'Follow-up task'" ) && false !== strpos( $rsJs, 'data-p="fu"' ) && false !== strpos( $rsJs, 'Touchpoint logged, with a follow-up task.' ) );
$rtTp = fn_body( "$core/relationships/rest.php", 'cic_rel_rest_tp_add' );
check( 'rel tasks: a touchpoint with task_title or task_due checks the task with cic_task_clean() before cic_tp_add(), then adds it with cic_task_add() for the signed-in person', false !== strpos( $rtTp, 'cic_task_clean(' ) && before( $rtTp, 'cic_task_clean(', 'cic_tp_add(' ) && before( $rtTp, 'cic_tp_add(', 'cic_task_add(' ) && false !== strpos( $rtTp, "'task_title'" ) && false !== strpos( $rtTp, "'task_due'" ) && false !== strpos( $rtTp, 'Follow up with ' ) && false !== strpos( $rtTp, 'get_current_user_id()' ) );
check( 'rel tasks: the touchpoint route takes task_title and task_due as strings', (bool) preg_match( "/'\/rel\/touchpoints',.*?cic_rel_args\( \[[^\]]*'task_title'[^\]]*'task_due'/s", $rrSrc ) );
$rtX = (string) ( $rtOut['x'] ?? '' );
check( 'rel tasks (phase 7): relTaskForm() has the Expo select ("No Expo"), Checklist and Links, and relTaskBody() sends expo, checklist (items done stay done, by text) and links', false !== strpos( js_fn_src( $rsJs, 'relTaskForm' ), "'No Expo'" ) && false !== strpos( js_fn_src( $rsJs, 'relTaskForm' ), "'Checklist'" ) && false !== strpos( js_fn_src( $rsJs, 'relTaskForm' ), "'Links'" ) && false !== strpos( js_fn_src( $rsJs, 'relTaskBody' ), 'body.expo' ) && false !== strpos( js_fn_src( $rsJs, 'relTaskBody' ), 'body.checklist' ) && false !== strpos( js_fn_src( $rsJs, 'relTaskBody' ), 'relPlanLinks(' ) && false !== strpos( $rtX, '>Expo</label>' ) && false !== strpos( $rtX, '>No Expo</option>' ) && false !== strpos( $rtX, '>Checklist</label>' ) && false !== strpos( $rtX, '>Links</label>' ) && false !== strpos( $rtX, 'https://example.com Form' ) && false === strpos( $rtX, '<img' ) && false !== strpos( $rtX, '&lt;img src=x onerror=alert(1)&gt;' ) );
$rtStep = (string) ( $rtOut['step'] ?? '' );
check( 'rel tasks (phase 7): a plan step\'s form has its Event and Expo selects disabled, described by "This step belongs to a plan, so it stays with its Event or Expo."; other forms have neither', 2 === substr_count( $rtStep, ' disabled aria-describedby="w-plan-help"' ) && false !== strpos( $rtStep, '<p class="description" id="w-plan-help">This step belongs to a plan, so it stays with its Event or Expo.</p>' ) && false === strpos( $rtEdit . $rtX . $rtForm, 'disabled' ) && false === strpos( $rtEdit . $rtX . $rtForm, 'belongs to a plan' ) );
check( 'rel tasks (phase 7): relTaskBody() leaves out a disabled Event or Expo select', false !== strpos( js_fn_src( $rsJs, 'relTaskBody' ), 'if (form.elements.event && !form.elements.event.disabled)' ) && false !== strpos( js_fn_src( $rsJs, 'relTaskBody' ), 'if (form.elements.expo && !form.elements.expo.disabled)' ) );
$rtD = (string) ( $rtOut['detail'] ?? '' );
check( 'rel tasks (phase 7): relTaskDetail() shows the plan line, the check line, "Ticked by the site", the checklist as labelled checkboxes and links that open in a new tab, all escaped, and refuses a link that is not http(s)', false !== strpos( $rtD, 'Step in the E2E Plan Workshop plan' ) && false !== strpos( $rtD, 'Ticks itself when registration opens.' ) && false !== strpos( $rtD, 'Ticked by the site' ) && false !== strpos( $rtD, 'data-check="5" data-i="1" checked> B &lt;b&gt;' ) && false !== strpos( $rtD, 'rel="noopener noreferrer" target="_blank">Form</a>' ) && false === strpos( $rtD, 'javascript:' ) && false === strpos( $rtD, '<b>' ) );
check( 'rel tasks: relationships-panel.js still joins no property into a string without relEsc()', ! $rsRaw1[0] && ! $rsRaw2[0] );

// ---------- Relationships: the Import and export tab ----------
$riJs = (string) @file_get_contents( "$ROOT/careers-industry-core/assets/relationships-import.js" );
check( 'rel import: assets/relationships-import.js exists', '' !== $riJs );
$riFns = '';
foreach ( [ 'relImpCounts', 'relCsvHeader', 'relImpDecode', 'relImpChange', 'relImpButton' ] as $riName ) {
	$riOne = js_fn_src( $riJs, $riName );
	check( "rel import: $riName() is a top-level function in relationships-import.js", '' !== $riOne );
	$riFns .= $riOne . "\n";
}
$riOut = js_run(
	$riFns . 'var cols = { id: {}, name: {}, email: {} };'
	. 'console.log(JSON.stringify({'
	. 'p: relImpCounts({ added: 3, updated: 1, skipped: 40, problems: 2 }, false), d: relImpCounts({ added: 3, updated: 1, skipped: 40, problems: 2 }, true),'
	. 'z: relImpCounts({}, false), zd: relImpCounts({ added: 0, updated: 0, skipped: 0, problems: 0 }, true), one: relImpCounts({ problems: 1 }, true),'
	. 'h: relCsvHeader(cols), ha: relCsvHeader(["id", "name"]), he: relCsvHeader(null),'
	. 'u: relImpDecode(new Uint8Array([0x4a, 0x6f, 0x73, 0xc3, 0xa9])), w: relImpDecode(new Uint8Array([0x4a, 0x6f, 0x73, 0xe9])), bom: relImpDecode(new Uint8Array([0xef, 0xbb, 0xbf, 0x61])),'
	. 'c1: relImpChange({ column: "website", from: "https://old.test", to: "https://new.test" }), c2: relImpChange({ column: "city", from: "", to: "Urbana" }),'
	. 'b0: relImpButton({ added: 0, updated: 0 }), b1: relImpButton({ added: 1, updated: 0 }), b2: relImpButton({ added: 1, updated: 1 })'
	. '}));'
);
check( 'rel import: node ran the helpers', is_array( $riOut ) );
$riOut = is_array( $riOut ) ? $riOut : [];
check( 'rel import: relImpCounts reads "3 to add, 1 to update, 40 to skip, 2 with problems" and the done form', '3 to add, 1 to update, 40 to skip, 2 with problems' === ( $riOut['p'] ?? '' ) && '3 added, 1 updated, 40 skipped, 2 with problems' === ( $riOut['d'] ?? '' ) );
check( 'rel import: relImpCounts gives zeros for nothing and keeps "1 with problems" as written', '0 to add, 0 to update, 0 to skip, 0 with problems' === ( $riOut['z'] ?? '' ) && '0 added, 0 updated, 0 skipped, 0 with problems' === ( $riOut['zd'] ?? '' ) && '0 added, 0 updated, 0 skipped, 1 with problems' === ( $riOut['one'] ?? '' ) );
check( 'rel import: relCsvHeader is a byte-order mark, the names joined by commas, then CRLF', "\xEF\xBB\xBFid,name,email\r\n" === ( $riOut['h'] ?? '' ) && "\xEF\xBB\xBFid,name\r\n" === ( $riOut['ha'] ?? '' ) && "\xEF\xBB\xBF\r\n" === ( $riOut['he'] ?? '' ) );
check( 'rel import: relImpDecode reads UTF-8, falls back to Windows-1252 and says so', [ 'text' => 'José', 'fallback' => false ] === ( $riOut['u'] ?? null ) && [ 'text' => 'José', 'fallback' => true ] === ( $riOut['w'] ?? null ) && 'a' === ( $riOut['bom']['text'] ?? '' ) );
check( 'rel import: relImpChange and relImpButton word a change and the button', 'website: https://old.test → https://new.test' === ( $riOut['c1'] ?? '' ) && 'city: (empty) → Urbana' === ( $riOut['c2'] ?? '' ) && 'Import 0 changes' === ( $riOut['b0'] ?? '' ) && 'Import 1 change' === ( $riOut['b1'] ?? '' ) && 'Import 2 changes' === ( $riOut['b2'] ?? '' ) );
check( 'rel import: the file is read as UTF-8 with a fatal decoder, then as Windows-1252, and the note is the server\'s', false !== strpos( $riJs, "new TextDecoder('utf-8', { fatal: true })" ) && false !== strpos( $riJs, "new TextDecoder('windows-1252')" ) && false !== strpos( $riJs, "The file wasn't saved as UTF-8, so it was read as Windows-1252. Check accented letters in the preview." ) && false !== strpos( $riJs, 'n !== ENCODING' ) );
check( 'rel import: the import sends the preview\'s text, overwrite, token and the file\'s name', false !== strpos( $riJs, "{ kind: sent.kind, csv: sent.csv, overwrite: sent.overwrite, token: plan.token, name: sent.name }" ) && false !== strpos( $riJs, "{ kind: sent.kind, csv: sent.csv, overwrite: sent.overwrite }" ) );
check( 'rel import: a 409 runs the preview again with its message, and a finished import refreshes the lists', false !== strpos( $riJs, 'e.status === 409' ) && false !== strpos( $riJs, 'return preview(e.message)' ) && false !== strpos( $riJs, 'R.refresh();' ) );
check( 'rel import: relationships.js hides the list and shows #cic-rel-io for the io tab and calls cicRel.io.show()', false !== strpos( $rpJs, "var TABS = ['tasks', 'orgs', 'contacts', 'io', 'plans', 'saved', 'knowledge'];" ) && false !== strpos( $rpJs, 'ioEl.hidden = !io;' ) && false !== strpos( $rpJs, 'R.io.show()' ) );
check( 'rel import: relationships-import.js defines cicRel.io with show', false !== strpos( $riJs, 'R.io = { kinds: KINDS, columns: COLUMNS, show: show };' ) );
check( 'rel import: relationships-import.js builds its markup with relEsc()', substr_count( $riJs, 'relEsc(' ) > 15 && false !== strpos( $riJs, '.innerHTML = ' ) );
preg_match_all( "/'\s*\+\s*(?!relEsc\()[A-Za-z_$][\w$]*\.[A-Za-z_$]/", $riJs, $riRaw1 );
preg_match_all( "/[A-Za-z_$][\w$]*\.[A-Za-z_$][\w$]*\s*\+\s*'/", $riJs, $riRaw2 );
check( 'rel import: no property is joined into a string without relEsc() (' . implode( ' | ', array_merge( $riRaw1[0], $riRaw2[0] ) ) . ')', ! $riRaw1[0] && ! $riRaw2[0] );
check( 'rel import: the export buttons come from the kinds, with touchpoints, staff tasks and plan template steps lowercased after "Export"', false !== strpos( $riJs, "var exports = Object.keys(KINDS).map(" ) && false !== strpos( $riJs, "var word = k === 'touchpoints' || k === 'tasks' || k === 'steps' ? label(k).toLowerCase() : label(k);" ) );
check( 'rel import: the template is named {kind label lowercased, spaces as hyphens}-template.csv, as the export names its file', false !== strpos( $riJs, "download(label(S.kind).toLowerCase().replace(/ /g, '-') + '-template.csv'" ) );
check( 'rel import: the tab says Overwrite replaces whole lists, an import never deletes a record, and a big export has to be split', false !== strpos( $riJs, 'With Overwrite, a list in the file (tags, domains, past Organizations, or a step\\\'s checklist or links) replaces the whole list. An import never deletes a record, and empty cells change nothing.' ) && false !== strpos( $riJs, 'An import takes up to ' . number_format( CIC_IMP_MAX_ROWS ) . ' rows, so split a bigger export into smaller files first.' ) && false === strpos( $riJs, 'It never deletes anything' ) );
check( 'rel import: the counts line is one live region drawn with the tab, filled after the rest, and focused after a preview and an import', 1 === substr_count( $riJs, 'role="status"' ) && false !== strpos( $riJs, '<p class="cic-rel__count" id="cic-io-count" role="status" tabindex="-1"></p>' ) && in_order( strpos( $riJs, 'rest.innerHTML = html;' ), strpos( $riJs, 'count.textContent = said;' ) ) && 2 === substr_count( $riJs, "\$('#cic-io-count').focus();" ) );
check( 'rel import: every value in an innerHTML string comes through relEsc() (names, details, notes, messages)', false !== strpos( $riJs, 'relEsc(row.name)' ) && false !== strpos( $riJs, 'relEsc(relImpChange(ch))' ) && false !== strpos( $riJs, 'relEsc(p)' ) && false !== strpos( $riJs, 'relEsc(S.lead)' ) && false !== strpos( $riJs, 'relEsc(n)' ) );

// ---------- Relationships: My tasks, and the Tasks box on an Event ----------
$rkJs = (string) @file_get_contents( "$ROOT/careers-industry-core/assets/relationships-tasks.js" );
check( 'rel my tasks: assets/relationships-tasks.js exists and relTaskGroup() is a top-level function in it', '' !== $rkJs && '' !== js_fn_src( $rkJs, 'relTaskGroup' ) );
$rkCases = [ // [ due, today ]: Wednesday 2026-12-09, Saturday 2026-12-12, Sunday 2026-12-13
	[ '2026-12-08', '2026-12-09' ], [ '2026-12-09', '2026-12-09' ], [ '2026-12-13', '2026-12-09' ], [ '2026-12-14', '2026-12-09' ], [ '', '2026-12-09' ],
	[ '2026-12-13', '2026-12-12' ], [ '2026-12-14', '2026-12-12' ], [ '2026-12-13', '2026-12-13' ], [ '2026-12-14', '2026-12-13' ], [ '2026-12-20', '2026-12-13' ], [ '2027-01-01', '2026-12-31' ],
];
$rkOut  = js_run(
	js_fn_src( $rpJs, 'relDays' ) . "\n" . js_fn_src( $rkJs, 'relTaskGroup' ) . "\nvar cases = " . json_encode( $rkCases ) . ';'
	. 'console.log(JSON.stringify(cases.map(function (c) { return relTaskGroup({ due: c[0] }, c[1]); })));'
);
check( 'rel my tasks: relTaskGroup is overdue, today, week (by the coming Sunday), later (the Monday after) and none', [ 'overdue', 'today', 'week', 'later', 'none', 'week', 'later', 'today', 'later', 'later', 'week' ] === $rkOut );
foreach ( [ 'relClearErrors', 'relShowErrors', 'relFormValues' ] as $rkName ) {
	check( "rel my tasks: $rkName() is a top-level function in relationships-panel.js, used by both scripts", '' !== js_fn_src( $rsJs, $rkName ) && false !== strpos( $rkJs, "$rkName(" ) );
}
check( 'rel my tasks: the tab keeps no copy of the panel\'s error plumbing, and a #task-{id} address loads everyone\'s tasks', false === strpos( $rkJs, 'function showErrors' ) && false === strpos( $rkJs, 'function clearErrors' ) && false === strpos( $rkJs, 'function typed' ) && false !== strpos( $rkJs, "S.who = 'all'; // a link to a task" ) );
check( 'rel my tasks: relationships.js shows #cic-rel-tasks for the tasks tab and calls cicRel.tasks.show()', false !== strpos( $rpJs, "tasksEl.hidden = !tasks;" ) && false !== strpos( $rpJs, 'R.tasks.show()' ) && false !== strpos( $rpJs, "tasksEl = \$('#cic-rel-tasks')" ) );
check( 'rel my tasks: relationships-tasks.js defines cicRel.tasks with show, and opens when the address named the tab', false !== strpos( $rkJs, 'R.tasks = { show: show };' ) && false !== strpos( $rkJs, 'if (!el.hidden) show();' ) );
check( 'rel my tasks: the tab draws the shared relTaskForm with the Event select and reads it with relTaskBody', substr_count( $rkJs, 'relTaskForm(' ) >= 2 && false !== strpos( $rkJs, 'events: R.events || []' ) && false !== strpos( $rkJs, 'relTaskBody(form)' ) && 2 <= substr_count( $rkJs, 'relTaskRepeat(' ) );
check( 'rel my tasks: the groups, the empty lines and the Done fold are worded as planned', false !== strpos( $rkJs, "[['overdue', 'Overdue'], ['today', 'Today'], ['week', 'This week'], ['later', 'Later'], ['none', 'No due date']]" ) && false !== strpos( $rkJs, 'Nothing due. Tasks assigned to you show here.' ) && false !== strpos( $rkJs, 'No open tasks here.' ) && false !== strpos( $rkJs, 'Done in the last 30 days' ) && false !== strpos( $rkJs, "'Needs a new owner'" ) && false !== strpos( $rkJs, '(no longer staff)' ) && false !== strpos( $rkJs, 'Delete this task? This can’t be undone.' ) && false !== strpos( $rkJs, "'Done. The next one is due '" ) );
check( 'rel my tasks (phase 7): the tab reads expo from the address, filters rel/tasks by it, says "Showing tasks for {Expo}." with "Show tasks for every Expo", and ticking a checklist item posts the whole checklist', false !== strpos( $rkJs, "get('expo')" ) && false !== strpos( $rkJs, "'&expo='" ) && false !== strpos( $rkJs, 'Show tasks for every Expo' ) && false !== strpos( $rkJs, "'rel/tasks/' + id, 'POST', { checklist: list }" ) && false !== strpos( $rkJs, 'expos: R.expos || []' ) );
check( 'rel my tasks: relationships-tasks.js builds its markup with relEsc()', substr_count( $rkJs, 'relEsc(' ) > 20 && false !== strpos( $rkJs, '.innerHTML = ' ) );
preg_match_all( "/'\\s*\\+\\s*(?!relEsc\\()[A-Za-z_$][\\w$]*\\.[A-Za-z_$]/", $rkJs, $rkRaw1 );
preg_match_all( "/[A-Za-z_$][\\w$]*\\.[A-Za-z_$][\\w$]*\\s*\\+\\s*'/", $rkJs, $rkRaw2 );
check( 'rel my tasks: no property is joined into a string without relEsc() (' . implode( ' | ', array_merge( $rkRaw1[0], $rkRaw2[0] ) ) . ')', ! $rkRaw1[0] && ! $rkRaw2[0] );
$rkAdm = "$core/relationships/admin.php";
$rkSrc = (string) file_get_contents( $rkAdm );
$rkAdd = fn_body( $rkAdm, 'cic_task_event_box_add' );
check( 'rel my tasks: the box (now Plan, phase 7) is added to ci_event on add_meta_boxes_ci_event', false !== strpos( $rkSrc, "add_action( 'add_meta_boxes_ci_event', 'cic_task_event_box_add' )" ) && false !== strpos( $rkAdd, "add_meta_box( 'cic-tasks', " ) );
$rkBox = fn_body( $rkAdm, 'cic_plan_lines' );
check( 'rel my tasks: the box lists the Event\'s open tasks and links to My tasks for it, all escaped', false !== strpos( $rkBox, "cic_task_list( [ \$kind => \$id ] )['open']" ) && false !== strpos( $rkBox, 'Add and change tasks in My tasks' ) && false !== strpos( $rkBox, "esc_url( admin_url( 'admin.php?page=cic-relationships&tab=tasks&' . \$kind . '=' . \$id ) )" ) && false !== strpos( $rkBox, "esc_html( \$t['title'] )" ) && false !== strpos( $rkBox, 'cic_task_due_line(' ) && false === strpos( $rkBox, 'echo $t' ) );

// the Plan templates tab (phase 7, task 6)
$rlJs = (string) @file_get_contents( "$ROOT/careers-industry-core/assets/relationships-plans.js" );
check( 'rel plans: assets/relationships-plans.js exists with relPlanUse() and relPlanResult() as top-level functions, and relationships-panel.js has relPlanLines() and relPlanLinks()', '' !== $rlJs && '' !== js_fn_src( $rlJs, 'relPlanUse' ) && '' !== js_fn_src( $rlJs, 'relPlanResult' ) && '' !== js_fn_src( $rsJs, 'relPlanLines' ) && '' !== js_fn_src( $rsJs, 'relPlanLinks' ) );
$rlOut = js_run(
	js_fn_src( $rsJs, 'relPlanLines' ) . "\n" . js_fn_src( $rsJs, 'relPlanLinks' ) . "\n" . js_fn_src( $rlJs, 'relPlanUse' ) . "\n" . js_fn_src( $rlJs, 'relPlanResult' ) . "\n"
	. 'console.log(JSON.stringify({'
	. 'l1: relPlanLines("  one \r\n\n two\n   \nthree"), l2: relPlanLines(""), l3: relPlanLines(null),'
	. 'k1: relPlanLinks("https://a.example/f Room form\n\nhttps://b.example"), k2: relPlanLinks("https://a.example/f   A  longer label "), k3: relPlanLinks(""),'
	. 'r1: relPlanResult({ events: 1, changed: 1, added: 0 }), r2: relPlanResult({ events: 3, changed: 5, added: 2 }), r3: relPlanResult({ events: 0, changed: 0, added: 1 }), r4: relPlanResult({ events: 2, changed: 0, added: 1 }),'
	. 'u1: relPlanUse({ steps: [ {}, {} ], uses: 0 }), u2: relPlanUse({ steps: [ {} ], uses: 1 }), u3: relPlanUse({ steps: [], uses: 4 }), u4: relPlanUse({ steps: [ {}, {}, {} ], uses: 2 })'
	. '}));'
);
check( 'rel plans: relPlanLines trims and drops empty lines', [ 'one', 'two', 'three' ] === ( $rlOut['l1'] ?? null ) && [] === ( $rlOut['l2'] ?? null ) && [] === ( $rlOut['l3'] ?? null ) );
check( 'rel plans: relPlanLinks splits each line at its first space into a web address and a label', [ [ 'url' => 'https://a.example/f', 'label' => 'Room form' ], [ 'url' => 'https://b.example', 'label' => '' ] ] === ( $rlOut['k1'] ?? null ) && [ [ 'url' => 'https://a.example/f', 'label' => 'A  longer label' ] ] === ( $rlOut['k2'] ?? null ) && [] === ( $rlOut['k3'] ?? null ) );
check( 'rel plans: relPlanResult words the Apply result, singular for 1 step and 1 Event or Expo', 'Changed 1 step and added 0 on 1 Event or Expo.' === ( $rlOut['r1'] ?? '' ) && 'Changed 5 steps and added 2 on 3 Events and Expos.' === ( $rlOut['r2'] ?? '' ) && 'Changed 0 steps and added 1 on 0 Events and Expos.' === ( $rlOut['r3'] ?? '' ) && 'Changed 0 steps and added 1 on 2 Events and Expos.' === ( $rlOut['r4'] ?? '' ) );
check( 'rel plans: relPlanUse words the list line', '2 steps · not used by any upcoming Event or Expo' === ( $rlOut['u1'] ?? '' ) && '1 step · used by 1 upcoming Event or Expo' === ( $rlOut['u2'] ?? '' ) && '0 steps · used by 4 upcoming Events and Expos' === ( $rlOut['u3'] ?? '' ) && '3 steps · used by 2 upcoming Events and Expos' === ( $rlOut['u4'] ?? '' ) );
check( 'rel plans: the tab is the fifth in relationships.js, shown with #cic-rel-plans and cicRel.plans.show()', false !== strpos( $rpJs, "var TABS = ['tasks', 'orgs', 'contacts', 'io', 'plans', 'saved', 'knowledge'];" ) && false !== strpos( $rpJs, 'plansEl.hidden = !plans;' ) && false !== strpos( $rpJs, 'R.plans.show()' ) && false !== strpos( $rpJs, "plansEl = \$('#cic-rel-plans')" ) );
check( 'rel plans: the script cic-relationships-plans loads after the tasks script, depends on the lists and the panel, versioned with CIC_VERSION', false !== strpos( $rpA, "wp_enqueue_script( 'cic-relationships-plans', CIC_URL . 'assets/relationships-plans.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true )" ) && strpos( $rpA, "'cic-relationships-tasks'" ) < strpos( $rpA, "'cic-relationships-plans'" ) );
check( 'rel plans: the shell has the fifth tab, Plan templates, and its hidden panel', false !== strpos( $rpP, 'id="cic-rel-tab-plans" data-tab="plans" aria-selected="false" aria-controls="cic-rel-plans"' ) && false !== strpos( $rpP, '>Plan templates</button>' ) && false !== strpos( $rpP, '<div class="cic-rel__plans" id="cic-rel-plans" role="tabpanel" aria-labelledby="cic-rel-tab-plans" hidden></div>' ) );
check( 'rel plans: the config has plans, the checks and the templates as { id, title }', false !== strpos( $rpC, "'plans'" ) && false !== strpos( $rpC, "'checks'    => CIC_PLAN_CHECKS" ) && false !== strpos( $rpC, 'cic_plan_templates()' ) && false !== strpos( $rpC, "'title' => \$t['title']" ) );
check( 'rel plans: the tab is worded as planned', false !== strpos( $rlJs, "'Delete this template? Plans already made from it keep their steps.'" ) && false !== strpos( $rlJs, "' made from this template? Finished steps stay as they are.'" ) && false !== strpos( $rlJs, 'Save the template first.' ) && false !== strpos( $rlJs, 'Use a minus sign for days before, such as -14. Leave empty for no due date.' ) && false !== strpos( $rlJs, "'One item per line. Up to 30 items.'" ) && false !== strpos( $rlJs, 'One per line: the web address, then a space and a label if you like. Up to 10 links.' ) && false !== strpos( $rlJs, 'Whoever starts the plan' ) && false !== strpos( $rlJs, 'Staff tick it' ) && false !== strpos( $rlJs, 'Ticks itself when' ) && false !== strpos( $rlJs, 'Days from the event' ) && false !== strpos( $rlJs, 'Template name' ) && false !== strpos( $rlJs, 'Apply to upcoming Events' ) );
check( 'rel plans: the tab shares the panel\'s error plumbing, defines cicRel.plans.show and opens when the address named the tab', false !== strpos( $rlJs, 'relShowErrors(' ) && false !== strpos( $rlJs, 'relClearErrors(' ) && false === strpos( $rlJs, 'function showErrors' ) && false !== strpos( $rlJs, 'R.plans.show = show;' ) && false !== strpos( $rlJs, 'if (!el.hidden) show();' ) );
check( 'rel plans: relationships-plans.js builds its markup with relEsc()', substr_count( $rlJs, 'relEsc(' ) > 20 && false !== strpos( $rlJs, '.innerHTML = ' ) );
preg_match_all( "/'\\s*\\+\\s*(?!relEsc\\()[A-Za-z_$][\\w$]*\\.[A-Za-z_$]/", $rlJs, $rlRaw1 );
preg_match_all( "/[A-Za-z_$][\\w$]*\\.[A-Za-z_$][\\w$]*\\s*\\+\\s*'/", $rlJs, $rlRaw2 );
check( 'rel plans: no property is joined into a string without relEsc() (' . implode( ' | ', array_merge( $rlRaw1[0], $rlRaw2[0] ) ) . ')', ! $rlRaw1[0] && ! $rlRaw2[0] );

// ---------- Relationships: people the site knows ----------
$plFile = "$core/relationships/people.php";
$plSrc  = is_file( $plFile ) ? (string) file_get_contents( $plFile ) : '';
foreach ( [ 'CIC_PEOPLE_DAYS', 'CIC_PEOPLE_ROLES' ] as $plC ) {
	if ( ! defined( $plC ) && preg_match( '/^const ' . $plC . ' = (.*?);$/ms', $plSrc, $plM ) ) {
		define( $plC, eval( 'return ' . $plM[1] . ';' ) );
	}
}
check( 'people: CIC_PEOPLE_DAYS is 30 and CIC_PEOPLE_ROLES names Reviewer, Panelist, Moderator and Representative', defined( 'CIC_PEOPLE_DAYS' ) && 30 === CIC_PEOPLE_DAYS && defined( 'CIC_PEOPLE_ROLES' ) && [ 'reviewer' => 'Reviewer', 'panelist' => 'Panelist', 'moderator' => 'Moderator', 'rep' => 'Representative' ] === CIC_PEOPLE_ROLES );
if ( $plSrc ) {
	foreach ( [ 'cic_people_event_key', 'cic_people_key', 'cic_people_why', 'cic_people_summary', 'cic_people_org_summary', 'cic_people_in_window', 'cic_people_counts' ] as $plFn ) {
		lift( $plFile, $plFn );
	}
}
$plHas = function_exists( 'cic_people_key' ) && function_exists( 'cic_people_why' ) && function_exists( 'cic_people_summary' ) && function_exists( 'cic_people_org_summary' ) && function_exists( 'cic_people_in_window' ) && function_exists( 'cic_people_event_key' );
check( 'people: cic_people_event_key is rev-{Review Event id} or expo-{Expo id}', $plHas && 'rev-0123456789abcdef0123456789abcdef' === cic_people_event_key( 'rev', '0123456789abcdef0123456789abcdef' ) && 'expo-7' === cic_people_event_key( 'expo', '7' ) );
check( 'people: a person key ignores the email\'s case and is the event key plus 12 hex', $plHas && cic_people_key( 'expo-7', 'Dana@X.com' ) === cic_people_key( 'expo-7', 'dana@x.com' ) && (bool) preg_match( '/^expo-7-[a-f0-9]{12}$/', cic_people_key( 'expo-7', 'Dana@X.com' ) ) && cic_people_key( 'expo-7', 'dana@x.com' ) !== cic_people_key( 'expo-8', 'dana@x.com' ) );
$plWhy = fn( $pn, $pe, $cn, $ce ) => $plHas ? cic_people_why( [ 'name' => $pn, 'email' => $pe ], [ 'name' => $cn, 'email' => $ce ] ) : null;
check( 'people: why is "Same email apart from dots or a +tag" for dana.okafor+expo@x.com and danaokafor@x.com', 'Same email apart from dots or a +tag' === $plWhy( 'Dana Okafor', 'dana.okafor+expo@x.com', 'D. Okafor', 'danaokafor@x.com' ) );
check( 'people: why is "Email a letter or two apart" for marcus@lumenstudo.com and marcus@lumenstudio.com', 'Email a letter or two apart' === $plWhy( 'Marcus Lee', 'marcus@lumenstudo.com', 'Marcus J. Lee', 'marcus@lumenstudio.com' ) );
check( 'people: why is "Same email before the @" for jane.doe@gmail.com and janedoe@acme.com (the same local part at another domain)', 'Same email before the @' === $plWhy( 'Jane Doe', 'janedoe@acme.com', 'J. Doe', 'jane.doe@gmail.com' ) && 'Same email before the @' === $plWhy( 'Ada', 'a.da+cic@gmail.com', 'Bob', 'ada@illinois.edu' ) );
// every Contact the near-match rule accepts gets a reason, or cic_people_sugg() drops it and the run makes a second Contact
lift( "$core/relationships/connect.php", 'cic_contact_is_near' );
$plNearPairs = [
	[ 'Jane Doe', 'janedoe@acme.com', 'J. Doe', 'jane.doe@gmail.com' ],
	[ 'Ada', 'a.da+cic@gmail.com', 'Bob', 'ada@illinois.edu' ],
	[ 'Dana', 'dana.okafor+expo@x.com', 'D. Okafor', 'danaokafor@x.com' ],
	[ 'Marcus Lee', 'marcus@lumenstudo.com', 'Marcus J. Lee', 'marcus@lumenstudio.com' ],
	[ 'Ana  Ruiz', 'ana@one.example', 'ana ruiz', 'aruiz@two.example' ],
	[ 'Ana Ruiz', '', 'ana ruiz', 'aruiz@two.example' ],
	[ 'Kim', 'kim@a.example', 'Lee', 'kim@b.example' ],
	[ 'Kim', 'k.i.m@a.example', 'Lee', 'kim+x@b.example' ],
];
$plNoWhy = array_filter( $plNearPairs, fn( $q ) => ! cic_contact_is_near( [ 'name' => $q[2], 'email' => $q[3] ], [ 'name' => $q[0], 'email' => $q[1] ] ) || '' === $plWhy( ...$q ) );
check( 'people: every near pair (cic_contact_is_near) has a reason from cic_people_why (' . implode( '; ', array_map( fn( $q ) => $q[1] . ' / ' . $q[3], $plNoWhy ) ) . ')', $plHas && ! $plNoWhy );
check( 'people: why is "Same name" for equal names (case and spaces aside) with unrelated emails', 'Same name' === $plWhy( 'Ana  Ruiz', 'ana@one.example', 'ana ruiz', 'aruiz@two.example' ) );
check( 'people: why prefers the email reasons to the name, and is \'\' for an equal email or no reason', 'Same email apart from dots or a +tag' === $plWhy( 'Dana', 'd.ana@x.com', 'Dana', 'dana@x.com' ) && '' === $plWhy( 'Dana', 'dana@x.com', 'Dana', 'Dana@X.com' ) && '' === $plWhy( 'Dana', 'dana@x.com', 'Rob', 'rob@elsewhere.example' ) );
check( 'people: the counts say "1 new Contact" for one and "{n} new Contacts" otherwise', function_exists( 'cic_people_counts' ) && '2 linked, 1 new Contact, 0 to link' === cic_people_counts( [ 'linked' => 2, 'created' => 1, 'held' => 0 ] ) && '0 linked, 0 new Contacts, 3 to link' === cic_people_counts( [ 'linked' => 0, 'created' => 0, 'held' => 3 ] ) && '1 linked, 4 new Contacts, 1 to link' === cic_people_counts( [ 'linked' => 1, 'created' => 4, 'held' => 1 ] ) );
check( 'people: the people_logged row and the Log who took part now flash both say the counts through cic_people_counts()', false !== strpos( fn_body( $plFile, 'cic_people_run' ), "\$title . ': ' . cic_people_counts( \$n )" ) && false !== strpos( fn_body( "$core/relationships/admin.php", 'cic_people_run_post' ), "'Logged who took part: ' . cic_people_counts( \$n ) . '.'" ) );
check( 'people: the touchpoint summary joins the role labels with " and "', $plHas && 'Representative and Reviewer at Expo 2027.' === cic_people_summary( [ 'rep', 'reviewer' ], 'Expo 2027' ) && 'Reviewer at Spring Reviews.' === cic_people_summary( [ 'reviewer' ], 'Spring Reviews' ) );
check( 'people: the Organization summary is Exhibitor at {title}. or Took part in {title}.', $plHas && 'Exhibitor at X.' === cic_people_org_summary( true, 'X' ) && 'Took part in Spring Reviews.' === cic_people_org_summary( false, 'Spring Reviews' ) );
$plNow = 1800000000;
check( 'people: in the window 29 days after the end, not 31, not before it ends', $plHas && cic_people_in_window( $plNow - 29 * DAY_IN_SECONDS, $plNow ) && ! cic_people_in_window( $plNow - 31 * DAY_IN_SECONDS, $plNow ) && ! cic_people_in_window( $plNow + 3600, $plNow ) );
check( 'people: the module loads people right after plan-follow', false !== strpos( $relMain, "'plans', 'plan-follow', 'people', 'saved'" ) );
$plExpo = $plSrc ? fn_body( $plFile, 'cic_people_of_expo' ) : '';
$plRvs  = $plSrc ? fn_body( $plFile, 'cic_people_reviewers' ) : '';
check( 'people: cic_people_of_expo reads accepted Panelists and moderators on published items, and never presenters', false !== strpos( $plExpo, "p.role IN ( 'panelist', 'moderator' ) AND p.status = 'accepted'" ) && false !== strpos( $plExpo, "i.status = 'published'" ) && false === strpos( $plExpo, "'presenter'" ) );
check( 'people: cic_people_of_expo reads Representatives of confirmed Table Registrations and approved Reviewers of the Expo\'s own Review Event unless it is cancelled', false !== strpos( $plExpo, "r.status = 'confirmed'" ) && false !== strpos( $plExpo, 'cic_expo_review( ' ) && false !== strpos( $plExpo, 'cic_rev_is_cancelled( ' ) && false !== strpos( $plExpo, 'cic_people_reviewers( ' ) && false !== strpos( $plRvs, "status = 'approved'" ) );
$plRev = $plSrc ? fn_body( $plFile, 'cic_people_of_review' ) : '';
check( 'people: cic_people_of_review reads approved Reviewers, only of a past Review Event that is not cancelled and not the Expo\'s', false !== strpos( $plRev, 'cic_people_reviewers(' ) && false !== strpos( $plRvs, "status = 'approved'" ) && false !== strpos( $plRev, 'cic_rev_is_cancelled( ' ) && false !== strpos( $plRev, "['past']" ) && false !== strpos( $plRev, 'cic_rev_is_expo_uid( ' ) );
$plReaders = $plSrc ? implode( "\n", array_map( fn( $f ) => fn_body( $plFile, $f ), [ 'cic_people_put', 'cic_people_reviewers', 'cic_people_of_review', 'cic_people_of_expo', 'cic_people_events' ] ) ) : '';
check( 'people: the readers only read (no insert, update, delete or option write)', '' !== $plReaders && ! preg_match( '/\$wpdb->(insert|update|delete|replace|query)\(|update_option\(|add_option\(|delete_option\(/', $plReaders ) );
// the run: link, create, hold and log
$plLockFn = $plSrc ? fn_body( $plFile, 'cic_people_lock' ) : '';
check( 'people: every take of the people lock goes through cic_people_lock(), which forgets the cached held and done rows (run, Link, Create, Not now, Erasure)', 1 === substr_count( $plSrc, "! cic_lock( 'people'" ) && false === strpos( $plSrc, "= cic_lock( 'people'" ) && false !== strpos( $plLockFn, "cic_lock( 'people', 10 )" ) && false !== strpos( $plLockFn, 'wp_cache_delete( $o, \'options\' )' ) && ! array_filter( [ 'cic_people_run', 'cic_people_link', 'cic_people_create', 'cic_people_later', 'cic_people_erase' ], fn( $f ) => false === strpos( fn_body( $plFile, $f ), 'cic_people_lock()' ) ) );
$plRunFns = [ 'cic_people_run', 'cic_people_resolve', 'cic_people_log_tp', 'cic_people_link', 'cic_people_create', 'cic_people_later', 'cic_people_tick', 'cic_people_erase', 'cic_people_held_rows', 'cic_people_held_count' ];
check( 'people: the run\'s functions are there (' . implode( ', ', array_filter( $plRunFns, fn( $f ) => '' === fn_body( $plFile, $f ) ) ) . ')', '' !== $plSrc && ! array_filter( $plRunFns, fn( $f ) => '' === fn_body( $plFile, $f ) ) );
check( 'people: nothing in people.php deletes a post or post meta (nothing deletes on its own)', '' !== $plSrc && false === strpos( $plSrc, 'wp_delete_post' ) && false === strpos( $plSrc, 'delete_post_meta' ) && false === strpos( $plSrc, 'wp_trash_post' ) );
$plLog = $plSrc ? fn_body( $plFile, 'cic_people_log_tp' ) : '';
$plSrcs = $plSrc ? fn_body( $plFile, 'cic_people_sources' ) : '';
check( 'people: cic_people_log_tp looks up the event\'s sources (read once, primed) before cic_tp_add, and records the source after', in_order( strpos( $plLog, 'cic_people_sources( $ev )' ), strpos( $plLog, 'cic_tp_add(' ), strpos( $plLog, "update_post_meta( \$id, 'cic_tp_source', \$source )" ) ) && false !== strpos( $plSrcs, "m.meta_key = 'cic_tp_source'" ) && false !== strpos( $plSrcs, "isset( \$GLOBALS['cic_people_memo']['tp'][ \$event_key ] )" ) && false === strpos( $plLog, 'get_posts(' ) );
check( 'people: every touchpoint the run, Link and Create write has the site as its author (0)', false !== strpos( $plLog, 'cic_tp_add( $fields, $about, 0 )' ) && 1 === preg_match_all( '/cic_tp_add\( \$/', $plSrc ) && false === strpos( $plSrc, "'by'      =>" ) );
$plOrg = $plSrc ? fn_body( $plFile, 'cic_people_org_tp' ) : '';
check( 'people: an Organization\'s touchpoint is written once: its source is a done key, checked first and saved after the touchpoint', in_order( strpos( $plOrg, "\$src  = 'o:' . \$event_key . '-' . \$org;" ), strpos( $plOrg, 'if ( ! empty( $done[ $src ] ) )' ), strpos( $plOrg, 'cic_people_log_tp(' ), strpos( $plOrg, 'if ( $tp )' ), strpos( $plOrg, '$done[ $src ] = $tp;' ) ) );
$plRes = $plSrc ? fn_body( $plFile, 'cic_people_resolve' ) : '';
check( 'people: resolve skips done keys, students and Administrators, then tries the account\'s Contact, the email\'s, near ones, and creates last', in_order( strpos( $plRes, "isset( \$done[ \$key ] )" ), strpos( $plRes, 'cic_contact_is_student_user( $u )' ), strpos( $plRes, 'cic_contact_for_user(' ), strpos( $plRes, 'cic_contact_by_email( $email )' ), strpos( $plRes, 'cic_people_sugg( $person )' ), strpos( $plRes, 'cic_people_create_contact( $person )' ) ) && false !== strpos( $plRes, "user_can( \$u, 'manage_options' )" ) && false !== strpos( fn_body( $plFile, 'cic_people_create_contact' ), "cic_rel_contact_save(\n\t\t0," ) );
$plFill = $plSrc ? fn_body( $plFile, 'cic_people_fill' ) : '';
check( 'people: filling a Contact sends only empty title and org, never a locked field, through cic_rel_contact_save( $cid, $in, false )', false !== strpos( $plFill, 'cic_contact_locked( $cid )' ) && false !== strpos( $plFill, "'' === \$c['title']" ) && false !== strpos( $plFill, "! \$c['org']" ) && false !== strpos( $plFill, 'cic_rel_contact_save( $cid, $in, false )' ) );
$plFin = $plSrc ? fn_body( $plFile, 'cic_people_finish' ) : '';
check( 'people: a person\'s key is marked done only after their touchpoint is written', in_order( strpos( $plFin, 'cic_people_log_tp(' ), strpos( $plFin, 'if ( ! $tp )' ), strpos( $plFin, "\$done[ \$person['key'] ] = \$cid;" ) ) );
$plRun = $plSrc ? fn_body( $plFile, 'cic_people_run' ) : '';
check( 'people: the run gates each event on the $now it is given, and logs people_logged with subject 0', false !== strpos( $plRun, "cic_rev_timing( \$rev, \$now )['past']" ) && false !== strpos( $plRun, "(int) \$e['end_ts'] < \$now" ) && false !== strpos( $plRun, "cic_log( 'people_logged', 0, " ) );
$plTick = $plSrc ? fn_body( $plFile, 'cic_people_tick' ) : '';
check( 'people: the daily run does nothing while the module is off, and runs only events in the window', in_order( strpos( $plTick, 'if ( ! cic_rel_on() )' ), strpos( $plTick, 'cic_people_events( $now )' ), strpos( $plTick, 'cic_people_in_window(' ), strpos( $plTick, 'cic_people_run(' ) ) );
$plDaily = block( (string) file_get_contents( "$core/accounts/core.php" ), "add_action(\n\t'cic_acct_daily'", '(' );
check( 'people: the daily closure calls cic_people_tick( time() ) behind function_exists, after cic_plan_tick and before cic_task_tick', in_order( strpos( $plDaily, 'cic_plan_tick( time() );' ), strpos( $plDaily, "function_exists( 'cic_people_tick' )" ), strpos( $plDaily, 'cic_people_tick( time() );' ), strpos( $plDaily, "function_exists( 'cic_task_tick' )" ) ) );
check( 'people: people_logged is in CIC_LOG_REL_ACTIONS, not CIC_LOG_ORG_ACTIONS (its subject is 0), labelled "Who took part logged", and in the activity log\'s Filter list', defined( 'CIC_LOG_REL_ACTIONS' ) && in_array( 'people_logged', CIC_LOG_REL_ACTIONS, true ) && ! in_array( 'people_logged', $org_log, true ) && 'Who took part logged' === cic_log_label( 'people_logged' ) && false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'people_logged'" ) );
$plWipe = (string) file_get_contents( "$core/uninstall-wipe.php" );
check( 'people: the uninstall wipe removes cic_people_held and cic_people_done (its option list, the cic_ prefix, covers both)', preg_match( "/^const CIC_WIPE_OPTION_LIKE = \[[^\]]*'cic\\\\_%'/m", $plWipe ) && false !== strpos( $plSrc, "'cic_people_held'" ) && false !== strpos( $plSrc, "'cic_people_done'" ) );
$plErase = block( (string) file_get_contents( "$core/privacy.php" ), "cic-contacts'] =", '[' );
check( 'people: the cic-contacts eraser calls cic_people_erase, and its exporter never reads the held rows or done keys', false !== strpos( $plErase, 'cic_people_erase( $email )' ) && false === strpos( $plErase, 'cic_people_held' ) && false === strpos( $plErase, 'cic_people_done' ) );
check( 'people: the held and done options are saved with autoload off', preg_match_all( "/update_option\\( 'cic_people_(held|done)', /", $plSrc ) >= 2 && preg_match_all( "/update_option\\( 'cic_people_(held|done)', /", $plSrc ) === preg_match_all( "/update_option\\( 'cic_people_(held|done)', \\$\\w+, false \\);/", $plSrc ) );
$plRestSrc = (string) file_get_contents( "$core/relationships/rest.php" );
check( 'people: GET /rel/people and POST /rel/people/{key} are registered with cic_rel_rest_can, the key a [a-z0-9-]+ pattern', (bool) preg_match( "#'/rel/people',\\s*\\[\\s*'methods'             => 'GET',\\s*'permission_callback' => 'cic_rel_rest_can',\\s*'callback'            => 'cic_rel_rest_people',#s", $plRestSrc ) && (bool) preg_match( "#'/rel/people/\\(\\?P<key>\\[a-z0-9-\\]\\+\\)',\\s*\\[\\s*'methods'             => 'POST',\\s*'permission_callback' => 'cic_rel_rest_can',\\s*'callback'            => 'cic_rel_rest_people_act',#s", $plRestSrc ) && false !== strpos( $plRestSrc, "'pattern' => '^[a-z0-9-]+\$'," ) );
$plRAct = fn_body( "$core/relationships/rest.php", 'cic_rel_rest_people_act' );
check( 'people: POST /rel/people/{key} runs link, create and later as the signed-in staff member and answers only through cic_rel_private()', false !== strpos( $plRAct, 'cic_people_link( $key, (int) $r[\'contact\'], get_current_user_id() )' ) && false !== strpos( $plRAct, 'cic_people_create( $key, get_current_user_id() )' ) && false !== strpos( $plRAct, 'cic_people_later( $key )' ) && 1 === substr_count( $plRAct, 'return ' ) && false !== strpos( $plRAct, 'return cic_rel_private( $done )' ) );
check( 'people: GET /rel/people answers only through cic_rel_private(), and GET /rel/index gains toLink', 1 === substr_count( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_people' ), 'return ' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_people' ), 'return cic_rel_private( [ \'events\' => $events ] )' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_index_data' ), "'toLink'   => cic_people_held_count()" ) );
$plE2e = (string) file_get_contents( "$ROOT/tests/e2e/mu-plugins/ci-e2e.php" );
check( 'people: the ci-e2e helper routes people-reset, people-seed, people-run and people-state are there', ! array_filter( [ 'people-reset', 'people-seed', 'people-run', 'people-state' ], fn( $r ) => false === strpos( $plE2e, "'/$r'" ) ) );

// the To link list on the Relationships page (phase 8, task 4)
$plJsFile = "$ROOT/careers-industry-core/assets/relationships-people.js";
$plJs     = (string) @file_get_contents( $plJsFile );
check( 'people list: assets/relationships-people.js exists with relPeopleCount(), relPeopleLine(), relPeopleSame() and relPeopleDone() as top-level functions', '' !== $plJs && ! array_filter( [ 'relPeopleCount', 'relPeopleLine', 'relPeopleSame', 'relPeopleDone' ], fn( $f ) => '' === js_fn_src( $plJs, $f ) ) );
$plNode = '' !== $plJs ? @proc_open( [ 'node', '--check', $plJsFile ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'pipe', 'w' ] ], $plPipes ) : false;
if ( is_resource( $plNode ) ) {
	fclose( $plPipes[0] );
	$plNodeErr = trim( (string) stream_get_contents( $plPipes[2] ) );
	fclose( $plPipes[1] );
	fclose( $plPipes[2] );
	check( 'people list: relationships-people.js passes node --check' . ( $plNodeErr ? " ($plNodeErr)" : '' ), 0 === proc_close( $plNode ) );
} else {
	check( 'people list: relationships-people.js passes node --check (node or the file is missing)', false );
}
$plOut = '' === $plJs ? null : js_run(
	js_fn_src( $plJs, 'relPeopleCount' ) . "\n" . js_fn_src( $plJs, 'relPeopleLine' ) . "\n" . js_fn_src( $plJs, 'relPeopleSame' ) . "\n" . js_fn_src( $plJs, 'relPeopleDone' ) . "\n"
	. 'console.log(JSON.stringify({'
	. 'c0: relPeopleCount(0), c1: relPeopleCount(1), c2: relPeopleCount(62),'
	. 'l1: relPeopleLine({ roles: ["Representative", "Reviewer"], org: "Acme" }), l2: relPeopleLine({ roles: ["Panelist"], org: "" }), l3: relPeopleLine({ roles: [], org: "Typed Co" }),'
	. 's1: relPeopleSame(" Dana@Example.com ", "dana@example.com"), s2: relPeopleSame("", ""), s3: relPeopleSame("Acme", "Acme Studio"), s4: relPeopleSame(null, ""),'
	. 'd1: relPeopleDone("linked", "Dana Lee"), d2: relPeopleDone("created", "Sam Reyes"), d3: relPeopleDone("later", "Priya Nand")'
	. '}));'
);
check( 'people list: relPeopleCount words the count line: "1 person to link", "{n} people to link", "Nobody to link."', 'Nobody to link.' === ( $plOut['c0'] ?? '' ) && '1 person to link' === ( $plOut['c1'] ?? '' ) && '62 people to link' === ( $plOut['c2'] ?? '' ) );
check( 'people list: relPeopleLine joins the roles with " and ", then " · " and the Organization when there is one', 'Representative and Reviewer · Acme' === ( $plOut['l1'] ?? '' ) && 'Panelist' === ( $plOut['l2'] ?? '' ) && 'Typed Co' === ( $plOut['l3'] ?? '' ) );
check( 'people list: relPeopleSame matches two values ignoring case and spaces at the ends, never two empty ones', true === ( $plOut['s1'] ?? null ) && false === ( $plOut['s2'] ?? null ) && false === ( $plOut['s3'] ?? null ) && false === ( $plOut['s4'] ?? null ) );
check( 'people list: relPeopleDone words the row\'s status after Link, Create and Not now', 'Linked to Dana Lee. Touchpoint logged.' === ( $plOut['d1'] ?? '' ) && 'Created a Contact for Sam Reyes. Touchpoint logged.' === ( $plOut['d2'] ?? '' ) && 'Not now. Priya Nand comes back after the next run.' === ( $plOut['d3'] ?? '' ) );
check( 'people list: the script cic-relationships-people loads after the panel, depending on cic-relationships and cic-relationships-panel, versioned with CIC_VERSION', false !== strpos( $rpA, "wp_enqueue_script( 'cic-relationships-people', CIC_URL . 'assets/relationships-people.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true )" ) && strpos( $rpA, "'cic-relationships-panel'" ) < strpos( $rpA, "'cic-relationships-people'" ) );
check( 'people list: relationships.js has the To link segment, counts it from toLink, opens it from &seg=tolink and hands the list to cicRel.people.show()', false !== strpos( $rpJs, "contacts: [['all', 'All'], ['alumni', 'Alumni'], ['account', 'With an account'], ['tolink', 'To link']]" ) && false !== strpos( $rpJs, 'S.data.toLink' ) && false !== strpos( $rpJs, "toLink: d.toLink || 0" ) && false !== strpos( $rpJs, "get('seg')" ) && false !== strpos( $rpJs, 'R.people.show(listEl, countEl)' ) );
check( 'people list: relationships-people.js defines cicRel.people with show, reads GET rel/people and posts to rel/people/{key}', false !== strpos( $plJs, 'R.people = { show: show };' ) && false !== strpos( $plJs, "R.api('rel/people')" ) && false !== strpos( $plJs, "R.api('rel/people/' + " ) );
check( 'people list: the rows are worded as planned', ! array_filter( [ "'Might be:'", "'Link to '", "'Create a new Contact'", "'Not now'", "'Compare'", "' (same)'", "'Name'", "'Email'", "'Works at'", "'Job title'", 'role="status"', "'button button-primary'" ], fn( $w ) => false === strpos( $plJs, $w ) ) );
check( 'people list: after an action the focus moves to the row\'s status line, which is a live region', false !== strpos( $plJs, 'role="status" tabindex="-1"' ) && false !== strpos( $plJs, 'said.focus()' ) );
check( 'people list: relationships-people.js builds its markup with relEsc()', substr_count( $plJs, 'relEsc(' ) > 15 && false !== strpos( $plJs, '.innerHTML = ' ) );
preg_match_all( "/'\\s*\\+\\s*(?!relEsc\\()[A-Za-z_$][\\w$]*\\.[A-Za-z_$]/", $plJs, $plRaw1 );
preg_match_all( "/[A-Za-z_$][\\w$]*\\.[A-Za-z_$][\\w$]*\\s*\\+\\s*'/", $plJs, $plRaw2 );
check( 'people list: no property is joined into a string without relEsc() (' . implode( ' | ', array_merge( $plRaw1[0], $plRaw2[0] ) ) . ')', '' !== $plJs && ! $plRaw1[0] && ! $plRaw2[0] );
$plCss = (string) file_get_contents( "$ROOT/careers-industry-core/assets/relationships.css" );
check( 'people list: the styles are under cic-rel-pl__, keep every control at least 24 px and stack the row below 782 px', false !== strpos( $plCss, '.cic-rel-pl__acts' ) && false !== strpos( $plCss, 'min-height: 24px' ) && (bool) preg_match( '/@media[^{]*max-width: 782px\)\s*\{[^}]*\.cic-rel-pl__acts/s', $plCss ) );

/* People who took part on the Expo and Review Event screens: the section, the button and its handler. */
$pxPost = fn_body( $psAdm, 'cic_people_run_post' );
check( 'people screens: cic_people_run_post is the admin-post handler, checks the cic_people_run nonce before cic_rel_can(), and both before it runs', false !== strpos( $psAdSrc, "add_action( 'admin_post_cic_people_run', 'cic_people_run_post' );" ) && in_order( strpos( $pxPost, "check_admin_referer( 'cic_people_run' );" ), strpos( $pxPost, 'cic_rel_can()' ), strpos( $pxPost, 'cic_people_run( $kind, $id )' ) ) );
check( 'people screens: the handler refuses an event that is not over, cancelled or gone before it runs, and says what the run did', in_order( strpos( $pxPost, 'cic_expo_is_over( $e )' ), strpos( $pxPost, 'cic_rev_timing( $e, time() )[\'past\']' ), strpos( $pxPost, 'cic_people_run( $kind, $id )' ) ) && false !== strpos( $pxPost, "'Logged who took part: '" ) && false !== strpos( $pxPost, "'#people-h'" ) );
$pxSec = fn_body( $psAdm, 'cic_people_section' );
check( 'people screens: the section prints nothing without cic_rel_can(), and has the heading, the waiting sentence, the To link link and the button', before( $pxSec, 'if ( ! cic_rel_can() ) {', 'echo' ) && false !== strpos( $pxSec, '>People who took part</h3>' ) && false !== strpos( $pxSec, 'Once this event is over, the people who took part are linked to Contacts and logged as touchpoints.' ) && false !== strpos( $pxSec, 'admin.php?page=cic-relationships&tab=contacts&seg=tolink' ) && false !== strpos( $pxSec, 'Link them on the Relationships page' ) && false !== strpos( $pxSec, 'Log who took part now' ) && false !== strpos( $pxSec, "wp_nonce_field( 'cic_people_run' )" ) );
check( 'people screens: the Expo section skips a cancelled Expo, the Review Event section the Expo\'s own Review Event and a cancelled one', false !== strpos( fn_body( $psAdm, 'cic_people_expo_section' ), "'cancelled' ===" ) && false !== strpos( fn_body( $psAdm, 'cic_people_rev_section' ), 'cic_rev_is_expo_uid(' ) && false !== strpos( fn_body( $psAdm, 'cic_people_rev_section' ), 'cic_rev_is_cancelled(' ) );
check( 'people screens: the Expo screen calls the section after the Plan and before the portfolio review, guarded by function_exists', in_order( strpos( $psExpo, "cic_plan_expo_section( \$e );" ), strpos( $psExpo, "if ( function_exists( 'cic_people_expo_section' ) ) {\n\t\tcic_people_expo_section( \$e );\n\t}" ), strpos( $psExpo, 'cic_expo_admin_review( $e );' ) ) );
$pxRev = fn_body( "$core/reviews/admin.php", 'cic_rev_admin_event' );
check( 'people screens: the Review Event screen calls the section after the Reviewers and before the grid, guarded by function_exists', in_order( strpos( $pxRev, 'cic_rev_admin_reviewers( $row );' ), strpos( $pxRev, "if ( function_exists( 'cic_people_rev_section' ) ) {\n\t\tcic_people_rev_section( \$row );\n\t}" ), strpos( $pxRev, 'cic_rev_admin_grid( $row );' ) ) );

// ---------- Relationships: saved jobs ----------
$sjFile = "$core/relationships/saved.php";
$sjSrc  = is_file( $sjFile ) ? (string) file_get_contents( $sjFile ) : '';
check( 'saved jobs: inc/relationships/saved.php exists', '' !== $sjSrc );
if ( ! defined( 'CIC_SJ_JOB_SITES' ) && preg_match( '/^const CIC_SJ_JOB_SITES = (.*?);$/ms', $sjSrc, $sjM ) ) {
	define( 'CIC_SJ_JOB_SITES', eval( 'return ' . $sjM[1] . ';' ) );
}
check( 'saved jobs: CIC_SJ_JOB_SITES lists the 28 job-site hosts, Handshake first and illinois.edu 28th, then the 13 shared hosting and form hosts', defined( 'CIC_SJ_JOB_SITES' ) && 41 === count( CIC_SJ_JOB_SITES ) && 'joinhandshake.com' === CIC_SJ_JOB_SITES[0] && 'illinois.edu' === CIC_SJ_JOB_SITES[27] && [ 'google.com', 'forms.gle', 'github.io', 'office.com', 'microsoft.com', 'notion.site', 'wixsite.com', 'squarespace.com', 'typeform.com', 'airtable.com', 'jotform.com', 'dropbox.com', 'box.com' ] === array_slice( CIC_SJ_JOB_SITES, 28 ) && ! array_diff( [ 'greenhouse.io', 'lever.co', 'myworkdayjobs.com', 'linkedin.com', 'indeed.com', 'breezy.hr', 'taleo.net', 'adp.com' ], CIC_SJ_JOB_SITES ) );
lift( "$core/relationships/csv.php", 'cic_imp_name_key' );
if ( '' !== $sjSrc ) {
	foreach ( [ 'cic_sj_key', 'cic_sj_parse_key', 'cic_sj_host', 'cic_sj_job_site', 'cic_sj_match', 'cic_sj_group', 'cic_sj_employers', 'cic_sj_with_rows', 'cic_sj_ids' ] as $sjFn ) {
		if ( preg_match( '/^function ' . $sjFn . '\s*\(/m', $sjSrc ) ) { // a missing one fails its own check below
			lift( $sjFile, $sjFn );
		}
	}
}
$sjHas = function_exists( 'cic_sj_key' ) && function_exists( 'cic_sj_parse_key' ) && function_exists( 'cic_sj_host' ) && function_exists( 'cic_sj_job_site' ) && function_exists( 'cic_sj_match' ) && function_exists( 'cic_sj_group' ) && function_exists( 'cic_sj_employers' );
check( 'saved jobs: cic_sj_key joins link, title, company and location with |, a missing field as \'\'', $sjHas && 'https://x.co/1|Intern|Acme|Remote' === cic_sj_key( [ 'link' => 'https://x.co/1', 'title' => 'Intern', 'company' => 'Acme', 'location' => 'Remote' ] ) && '|Intern||' === cic_sj_key( [ 'title' => 'Intern' ] ) && '|||' === cic_sj_key( [] ) );
$sjPk = $sjHas ? cic_sj_parse_key( 'https://x.co/1|UX | UI Intern|Acme|Remote' ) : [];
check( 'saved jobs: cic_sj_parse_key takes the link first, the location last, the company second to last and the title from every part between', [ 'link' => 'https://x.co/1', 'title' => 'UX | UI Intern', 'company' => 'Acme', 'location' => 'Remote' ] === $sjPk );
check( 'saved jobs: cic_sj_parse_key gives a key without | as the title, and \'\' four empty fields', $sjHas && [ 'link' => '', 'title' => 'job-abc', 'company' => '', 'location' => '' ] === cic_sj_parse_key( 'job-abc' ) && [ 'link' => '', 'title' => '', 'company' => '', 'location' => '' ] === cic_sj_parse_key( '' ) );
check( 'saved jobs: cic_sj_parse_key reads back what cic_sj_key built', $sjHas && [ 'link' => 'https://k.com/a', 'title' => 'Designer', 'company' => 'Kestrel', 'location' => '' ] === cic_sj_parse_key( cic_sj_key( [ 'link' => 'https://k.com/a', 'title' => 'Designer', 'company' => 'Kestrel' ] ) ) );
check( 'saved jobs: cic_sj_host lowercases the host and drops a leading www.; not a web address is \'\'', $sjHas && 'acme.com' === cic_sj_host( 'https://www.Acme.com/jobs?x=1' ) && 'jobs.acme.com' === cic_sj_host( 'http://jobs.acme.com' ) && '' === cic_sj_host( 'not a url' ) && '' === cic_sj_host( 'javascript:alert(1)' ) && '' === cic_sj_host( '' ) );
check( 'saved jobs: cic_sj_job_site is true for a job site or a host ending in . plus one, false otherwise', $sjHas && cic_sj_job_site( 'acme.wd5.myworkdayjobs.com' ) && cic_sj_job_site( 'boards.greenhouse.io' ) && cic_sj_job_site( 'illinois.edu' ) && ! cic_sj_job_site( 'acme.com' ) && ! cic_sj_job_site( 'notgreenhouse.io' ) && ! cic_sj_job_site( '' ) );
$sjLook = [ 'ids' => [ 5 => true, 6 => true, 7 => true ], 'name' => [ 'acme labs' => [ 5 ], 'twin studio' => [ 6, 7 ] ], 'host' => [ 'acme.com' => [ 5 ], 'shared.com' => [ 6, 7 ] ] ];
$sjM5 = fn( array $p ) => $sjHas ? cic_sj_match( $p + [ 'org' => 0, 'company' => '', 'link' => '' ], $sjLook ) : -1;
check( 'saved jobs: a partner job matches its own Organization', 5 === $sjM5( [ 'org' => 5, 'company' => 'Someone else' ] ) );
check( 'saved jobs: an Organization not in the lookup (trashed, a draft) is not matched; the company\'s name key is', 5 === $sjM5( [ 'org' => 9, 'company' => 'Acme  Labs' ] ) && 0 === $sjM5( [ 'org' => 9, 'company' => 'Nobody' ] ) );
check( 'saved jobs: a link host matches an Organization\'s domain, a subdomain its parent', 5 === $sjM5( [ 'company' => 'Other', 'link' => 'https://jobs.acme.com/1' ] ) && 5 === $sjM5( [ 'company' => 'Other', 'link' => 'https://www.acme.com/1' ] ) );
check( 'saved jobs: a job site\'s host never matches', 0 === $sjM5( [ 'company' => 'Other', 'link' => 'https://boards.greenhouse.io/acme/1' ] ) && 0 === $sjM5( [ 'company' => 'Other', 'link' => 'https://acme.com.greenhouse.io/1' ] ) );
$sjAltLook = [ 'ids' => [ 9 => true, 10 => true, 11 => true ], 'name' => [ 'wren co' => [ 9 ], 'kite' => [ 10 ], 'twin' => [ 10, 11 ] ], 'host' => [] ];
check( 'saved jobs: cic_sj_match tries the raw company key first, then alt (the cleaned key), each needing exactly one Organization', $sjHas && 9 === cic_sj_match( [ 'org' => 0, 'company' => 'Wren <Labs> %41 Co', 'alt' => 'wren co', 'link' => '' ], $sjAltLook ) && 10 === cic_sj_match( [ 'org' => 0, 'company' => 'Kite', 'alt' => 'wren co', 'link' => '' ], $sjAltLook ) && 0 === cic_sj_match( [ 'org' => 0, 'company' => 'Wren <Labs> %41 Co', 'link' => '' ], $sjAltLook ) && 0 === cic_sj_match( [ 'org' => 0, 'company' => 'Twin <b>', 'alt' => 'twin', 'link' => '' ], $sjAltLook ) && 0 === cic_sj_match( [ 'org' => 0, 'company' => 'Nobody', 'alt' => '', 'link' => '' ], [ 'ids' => [], 'name' => [ '' => [ 9 ] ], 'host' => [] ] ) );
$sjAltE = $sjHas ? cic_sj_employers( [ [ 'key' => 'w1', 'title' => 'A', 'company' => 'Wren <Labs> %41 Co', 'alt' => 'wren co', 'location' => '', 'link' => '', 'org' => 0, 'live' => true ], [ 'key' => 'w2', 'title' => 'B', 'company' => 'Finch <x>', 'alt' => 'finch', 'location' => '', 'link' => '', 'org' => 0, 'live' => true ] ], [ 'w1' => [ 1 ] ], $sjAltLook ) : [];
check( 'saved jobs: cic_sj_employers leaves out an employer whose alt is an Organization\'s name key, and keeps its raw spelling for one that isn\'t', [ 'Finch <x>' ] === array_column( $sjAltE, 'name' ) );
check( 'saved jobs: a link on a shared hosting or form host (docs.google.com, a github.io site) never credits the Organization owning that domain', $sjHas && 0 === cic_sj_match( [ 'org' => 0, 'company' => 'Tiny Studio', 'link' => 'https://docs.google.com/forms/d/1/viewform' ], [ 'ids' => [ 8 => true ], 'name' => [ 'google' => [ 8 ] ], 'host' => [ 'google.com' => [ 8 ], 'github.io' => [ 8 ] ] ] ) && 0 === cic_sj_match( [ 'org' => 0, 'company' => 'Tiny Studio', 'link' => 'https://tiny.github.io/jobs' ], [ 'ids' => [ 8 => true ], 'name' => [], 'host' => [ 'github.io' => [ 8 ] ] ] ) );
check( 'saved jobs: two Organizations with one name key or one host count as no match', 0 === $sjM5( [ 'company' => 'Twin Studio' ] ) && 0 === $sjM5( [ 'company' => 'Other', 'link' => 'https://shared.com/1' ] ) );
$sjP = [
	[ 'key' => 'k1', 'title' => 'Big', 'company' => 'Acme Labs', 'location' => '', 'link' => '', 'org' => 5, 'live' => true ],
	[ 'key' => 'k2', 'title' => 'Small', 'company' => 'Acme Labs', 'location' => '', 'link' => '', 'org' => 5, 'live' => true ],
	[ 'key' => 'k3', 'title' => 'Lone', 'company' => 'Lone Studio', 'location' => 'Remote', 'link' => '', 'org' => 0, 'live' => true ],
];
$sjG = $sjHas ? cic_sj_group( $sjP, [ 'k2' => [ 2 ], 'k1' => [ 1, 2 ], 'k3' => [ 3 ] ], $sjLook ) : [];
check( 'saved jobs: cic_sj_group gives Organization 5 two distinct students and its postings by student count', 1 === count( $sjG['orgs'] ?? [] ) && 5 === ( $sjG['orgs'][0]['id'] ?? 0 ) && 2 === ( $sjG['orgs'][0]['students'] ?? 0 ) && [ 'Big', 'Small' ] === array_column( $sjG['orgs'][0]['postings'] ?? [], 'title' ) && [ 1, 2 ] === ( $sjG['orgs'][0]['postings'][0]['students'] ?? [] ) );
check( 'saved jobs: cic_sj_group counts the unmatched save under none with its company, and the totals over all', [ 1, 1, [ 'Lone Studio' ] ] === [ $sjG['none']['students'] ?? 0, $sjG['none']['postings'] ?? 0, $sjG['none']['companies'] ?? [] ] && [ 'students' => 3, 'postings' => 3 ] === ( $sjG['total'] ?? [] ) );
$sjG2 = $sjHas ? cic_sj_group( [], [ 'https://gone.example/1|Old role|Gone Co|Remote' => [ 4, 4 ], 'https://gone.example/2|Other|gone  co|' => [ 4 ] ], $sjLook ) : [];
check( 'saved jobs: a saved key no longer in the feed still counts, parsed, not live, a student once, a company by its first spelling', [ 1, 2, [ 'Gone Co' ] ] === [ $sjG2['none']['students'] ?? 0, $sjG2['none']['postings'] ?? 0, $sjG2['none']['companies'] ?? [] ] && false === ( $sjG2['none']['list'][0]['live'] ?? null ) && 'Old role' === ( $sjG2['none']['list'][0]['title'] ?? '' ) && [ 4 ] === ( $sjG2['none']['list'][0]['students'] ?? [] ) );
$sjFeed = [
	[ 'key' => 'e1', 'title' => 'A', 'company' => 'Kestrel Mobility', 'location' => '', 'link' => 'https://boards.greenhouse.io/kestrel/1', 'org' => 0, 'live' => true ],
	[ 'key' => 'e2', 'title' => 'B', 'company' => 'Kestrel  mobility', 'location' => '', 'link' => 'https://www.kestrel.com/jobs/2', 'org' => 0, 'live' => true ],
	[ 'key' => 'e3', 'title' => 'C', 'company' => 'Acme Labs', 'location' => '', 'link' => '', 'org' => 0, 'live' => true ],
	[ 'key' => 'e4', 'title' => 'D', 'company' => '', 'location' => '', 'link' => 'https://nameless.com/1', 'org' => 0, 'live' => true ],
	[ 'key' => 'e5', 'title' => 'E', 'company' => 'Gone Co', 'location' => '', 'link' => '', 'org' => 0, 'live' => false ],
	[ 'key' => 'e6', 'title' => 'F', 'company' => 'Bluebird', 'location' => '', 'link' => '', 'org' => 0, 'live' => true ],
	[ 'key' => 'e7', 'title' => 'G', 'company' => 'Corvid', 'location' => '', 'link' => '', 'org' => 0, 'live' => true ],
	[ 'key' => 'e8', 'title' => 'H', 'company' => 'Corvid', 'location' => '', 'link' => '', 'org' => 0, 'live' => true ],
	[ 'key' => 'e9', 'title' => 'I', 'company' => 'Partner Co', 'location' => '', 'link' => '', 'org' => 0, 'live' => true, 'partner' => true ],
];
$sjE = $sjHas ? cic_sj_employers( $sjFeed, [ 'e1' => [ 1, 2 ], 'e2' => [ 2, 3 ], 'e3' => [ 9 ] ], $sjLook ) : [];
check( 'saved jobs: cic_sj_employers groups the feed by name key, takes a non-job-site host, counts open postings and distinct saves', [ 'name' => 'Kestrel Mobility', 'domain' => 'kestrel.com', 'open' => 2, 'saves' => 3 ] === ( $sjE[0] ?? null ) );
check( 'saved jobs: cic_sj_employers leaves out matched employers, an empty company, postings no longer live and partner jobs, and orders by saves, then open, then name', [ 'Kestrel Mobility', 'Corvid', 'Bluebird' ] === array_column( $sjE, 'name' ) && [ 'name' => 'Bluebird', 'domain' => '', 'open' => 1, 'saves' => 0 ] === ( $sjE[2] ?? null ) );
$sjRows = [ 4 => [ 'id' => 4, 'name' => 'Zoe' ], 2 => [ 'id' => 2, 'name' => 'ana' ], 3 => [ 'id' => 3, 'name' => 'Bo' ] ];
$sjWr   = function_exists( 'cic_sj_with_rows' ) ? cic_sj_with_rows( [ [ 'title' => 'A', 'students' => [ 4, 2, 9 ] ], [ 'title' => 'B', 'students' => [ 3, 4 ] ] ], $sjRows ) : [];
check( 'saved jobs: cic_sj_with_rows swaps each posting\'s student IDs for the rows built once, by name, leaving out an account that is gone', [ [ 2, 4 ], [ 3, 4 ] ] === array_map( fn( $p ) => array_column( $p['students'], 'id' ), $sjWr ) && $sjRows[4] === ( $sjWr[1]['students'][1] ?? null ) );
check( 'saved jobs: cic_sj_ids lists every student in the postings once', function_exists( 'cic_sj_ids' ) && [ 4, 2, 9, 3 ] === cic_sj_ids( [ [ 'students' => [ 4, 2, 9 ] ], [ 'students' => [ 3, 4 ] ] ] ) );
$sjData = '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_data' ) : '';
$sjStu  = '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_students' ) : '';
$sjOrg  = '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_for_org' ) : '';
check( 'saved jobs: a student row\'s name is the display name decoded (WordPress stores & < > as entities); escaping stays the screen\'s job', false !== strpos( $sjStu, "'name'    => wp_specialchars_decode( (string) \$u->display_name, ENT_QUOTES )," ) );
check( 'saved jobs: the report builds student rows once, for every student at once, primed with cache_users() and update_meta_cache()', 1 === substr_count( $sjData, 'cic_sj_students(' ) && false !== strpos( $sjData, 'cic_sj_students( cic_sj_ids( $all ) )' ) && in_order( strpos( $sjStu, 'cache_users( $ids );' ), strpos( $sjStu, "update_meta_cache( 'user', \$ids );" ), strpos( $sjStu, 'get_userdata(' ) ) );
check( 'saved jobs: an Organization\'s panel builds only its own group and students: no employer list and no whole report', '' !== $sjOrg && false === strpos( $sjOrg, 'cic_sj_employers(' ) && false === strpos( $sjOrg, 'cic_sj_report(' ) && false === strpos( $sjOrg, 'cic_sj_data(' ) && false !== strpos( $sjOrg, 'cic_sj_students( cic_sj_ids( $o[\'postings\'] ) )' ) );
$sjDec = "wp_specialchars_decode( (string) \$post->post_title, ENT_QUOTES )";
check( 'saved jobs: an Organization title is decoded (WordPress may store & as &amp;) before its name key, in the lookups and in Add as prospect, and the report shows the decoded name', false !== strpos( '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_look' ) : '', "cic_imp_name_key( $sjDec )" ) && false !== strpos( '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_add_prospect' ) : '', "cic_imp_name_key( $sjDec )" ) && false !== strpos( $sjData, "'name'     => wp_specialchars_decode( cic_ptitle( \$o['id'] ), ENT_QUOTES )" ) && 0 === preg_match( '/cic_imp_name_key\( \(string\) \$post->post_title \)/', $sjSrc ) );
check( 'saved jobs: the module loop loads saved right after people', (bool) preg_match( "/'people', 'saved', /", (string) file_get_contents( "$ROOT/careers-industry-core/careers-industry-core.php" ) ) );
check( 'saved jobs: saved.php deletes nothing and writes no user meta', '' !== $sjSrc && ! array_filter( [ 'wp_delete_post', 'delete_post_meta', 'update_user_meta', 'delete_user_meta', 'wp_trash_post' ], fn( $f ) => false !== strpos( $sjSrc, $f ) ) );
$sjSaves = '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_saves' ) : '';
check( 'saved jobs: cic_sj_saves reads students with cic_saved in one get_users() and counts only those whose kind is student', false !== strpos( $sjSaves, "'role'     => 'ci_student'" ) && 1 === substr_count( $sjSaves, 'get_users(' ) && false !== strpos( $sjSaves, "'student' !== cic_user_kind(" ) && false !== strpos( $sjSaves, "cic_umeta_arr( \$uid, 'cic_saved' )" ) );
$sjAdd = '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_add_prospect' ) : '';
check( 'saved jobs: Add as prospect refuses an existing Organization before one no longer in the feed, then creates an employer and makes it a Prospect', in_order( strpos( $sjAdd, 'That employer is already an Organization.' ), strpos( $sjAdd, 'That employer isn’t in the job feed any more.' ), strpos( $sjAdd, "cic_org_create( \$emp['name'], 'employer' )" ), strpos( $sjAdd, "'relationship' => 'prospect'" ) ) );
lift( "$core/accounts/core.php", 'cic_log_label' );
check( 'saved jobs: saved_export is in CIC_LOG_REL_ACTIONS, not CIC_LOG_ORG_ACTIONS (its subject is 0), labelled "Saved jobs exported", and in the activity log\'s Filter list', defined( 'CIC_LOG_REL_ACTIONS' ) && in_array( 'saved_export', CIC_LOG_REL_ACTIONS, true ) && ! in_array( 'saved_export', $org_log, true ) && 'Saved jobs exported' === cic_log_label( 'saved_export' ) && false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'saved_export'" ) );
$sjPost = '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_postings' ) : '';
check( 'saved jobs: the feed is stale when cic_jobs_fetch() answers while cic_jobs_last_error is set, as of the cic_jobs_stale option\'s time, and failed on a WP_Error', in_order( strpos( $sjPost, "\$state = 'failed';" ), strpos( $sjPost, "if ( get_option( 'cic_jobs_last_error' ) ) {" ), strpos( $sjPost, "\$state = 'stale';" ), strpos( $sjPost, "get_option( 'cic_jobs_stale' )" ) ) && false === strpos( $sjPost, 'cic_jobs_fail' ) );
check( 'saved jobs: Add as prospect keys the name as sent (not sanitized first), as the list keys the feed\'s raw names, so a name with < or %xx still matches', false !== strpos( $sjAdd, '$key      = cic_imp_name_key( $name );' ) && 1 === substr_count( $sjAdd, 'sanitize_text_field( $name )' ) && false !== strpos( $sjAdd, '$alt      = cic_imp_name_key( sanitize_text_field( $name ) );' ) && cic_imp_name_key( 'Ada <Labs> %41 Co' ) === cic_imp_name_key( '  ada  <labs> %41 co ' ) );
check( 'saved jobs: Add as prospect refuses, after finding the employer and before making anything, a name that cleans to nothing (only tags or %xx)', in_order( strpos( $sjAdd, 'That employer isn’t in the job feed any more.' ), strpos( $sjAdd, "if ( '' === sanitize_text_field( \$emp['name'] ) ) {" ), strpos( $sjAdd, 'That employer’s name has nothing an Organization can keep. Add it from Add organization with a name you choose.' ), strpos( $sjAdd, "cic_org_create( \$emp['name']" ) ) && '' === sanitize_text_field( '<E2E SJ>' ) );
check( 'saved jobs: Add as prospect finds the employer by the raw key or its alt, and refuses when an Organization\'s decoded title key is either', false !== strpos( $sjAdd, "( \$title === \$key || \$title === \$alt )" ) && false !== strpos( $sjAdd, "cic_imp_name_key( sanitize_text_field( \$row['name'] ) ) === \$alt" ) );
check( 'saved jobs: cic_sj_postings gives each posting alt, the cleaned name key when cleaning changes it, else \'\'', false !== strpos( $sjPost, "\$alt         = cic_imp_name_key( sanitize_text_field( \$co ) );" ) && false !== strpos( $sjPost, "'alt'      => cic_imp_name_key( \$co ) === \$alt ? '' : \$alt," ) );
check( 'saved jobs: partner jobs\' cic_org is primed for every sub-{ID} at once with update_meta_cache() before the loop that reads it', in_order( strpos( $sjPost, "preg_match( '/^sub-(\\d+)$/'" ), strpos( $sjPost, "update_meta_cache( 'post'," ), strpos( $sjPost, "get_post_meta( \$pids[ \$i ], 'cic_org', true )" ) ) && 1 === substr_count( $sjPost, 'get_post_meta(' ) );
check( 'saved jobs: the export logs saved_export with its rows', false !== strpos( '' !== $sjSrc ? fn_body( $sjFile, 'cic_sj_csv' ) : '', "cic_log( 'saved_export', 0," ) );
check( 'saved jobs: no student email is read into the report', '' !== $sjSrc && false === strpos( $sjSrc, 'user_email' ) );
$sjRest = (string) file_get_contents( "$core/relationships/rest.php" );
foreach ( [ [ '/rel/saved', 'GET', 'cic_rel_rest_saved', '' ], [ '/rel/saved/export', 'GET', 'cic_rel_rest_saved_export', '' ], [ '/rel/saved/prospect', 'POST', 'cic_rel_rest_saved_prospect', "\s*'args'                => cic_rel_args\( \[ 'name' \] \)," ] ] as [ $sjPath, $sjMethod, $sjCb, $sjArgs ] ) {
	check( "saved jobs: $sjMethod $sjPath is registered with cic_rel_rest_can and $sjCb", (bool) preg_match( "#'" . preg_quote( $sjPath, '#' ) . "',\s*\[\s*'methods'             => '$sjMethod',\s*'permission_callback' => 'cic_rel_rest_can',\s*'callback'            => '$sjCb',$sjArgs#", $sjRest ) );
	$sjBody = fn_body( "$core/relationships/rest.php", $sjCb );
	check( "saved jobs: $sjCb answers only through cic_rel_private()", '' !== $sjBody && 1 === substr_count( $sjBody, 'return ' ) && 1 === substr_count( $sjBody, 'return cic_rel_private(' ) );
}
check( 'saved jobs: the routes call the readers and the writer, the export and Add as prospect as the signed-in staff member', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_saved' ), 'cic_sj_report()' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_saved_export' ), 'cic_sj_csv( get_current_user_id() )' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_saved_prospect' ), "cic_sj_add_prospect( (string) \$r['name'], get_current_user_id() )" ) );
check( 'saved jobs: Add as prospect answers 201 with "Added {name} as a Prospect."', (bool) preg_match( "/'message' => 'Added ' \. \\\$done\['name'\] \. ' as a Prospect\.'.*201 \)/s", fn_body( "$core/relationships/rest.php", 'cic_rel_rest_saved_prospect' ) ) );
check( 'saved jobs: the Organization panel has saved from cic_sj_for_org()', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_org_panel' ), "'saved'       => cic_sj_for_org( \$oid )," ) );

// the Saved jobs tab and the panel's Saved jobs fold (phase 9, task 3)
$sjJsFile = "$ROOT/careers-industry-core/assets/relationships-saved.js";
$sjJs     = (string) @file_get_contents( $sjJsFile );
check( 'saved jobs tab: assets/relationships-saved.js exists with relSjCount(), relSjEmpCount(), relSjFeedLine(), relSjKey(), relSjStudent() and relSjPostings() as top-level functions', '' !== $sjJs && ! array_filter( [ 'relSjCount', 'relSjEmpCount', 'relSjFeedLine', 'relSjKey', 'relSjStudent', 'relSjPostings' ], fn( $f ) => '' === js_fn_src( $sjJs, $f ) ) );
$sjNode = '' !== $sjJs ? @proc_open( [ 'node', '--check', $sjJsFile ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'pipe', 'w' ] ], $sjPipes ) : false;
if ( is_resource( $sjNode ) ) {
	fclose( $sjPipes[0] );
	$sjNodeErr = trim( (string) stream_get_contents( $sjPipes[2] ) );
	fclose( $sjPipes[1] );
	fclose( $sjPipes[2] );
	check( 'saved jobs tab: relationships-saved.js passes node --check' . ( $sjNodeErr ? " ($sjNodeErr)" : '' ), 0 === proc_close( $sjNode ) );
} else {
	check( 'saved jobs tab: relationships-saved.js passes node --check (node or the file is missing)', false );
}
$sjOut = '' === $sjJs ? null : js_run(
	js_fn_src( $rpJs, 'relEsc' ) . "\n" . js_fn_src( $sjJs, 'relSjCount' ) . "\n" . js_fn_src( $sjJs, 'relSjEmpCount' ) . "\n" . js_fn_src( $sjJs, 'relSjFeedLine' ) . "\n" . js_fn_src( $sjJs, 'relSjKey' ) . "\n" . js_fn_src( $sjJs, 'relSjStudent' ) . "\n" . js_fn_src( $sjJs, 'relSjPostings' ) . "\n"
	. 'console.log(JSON.stringify({'
	. 'c1: relSjCount({ total: { students: 1, postings: 2 } }), c2: relSjCount({ total: { students: 3, postings: 1 } }), c3: relSjCount({ total: { students: 0, postings: 0 } }), c4: relSjCount({}),'
	. 'e1: relSjEmpCount({ employers: [ {}, {} ] }), e2: relSjEmpCount({ employers: [ {} ] }), e3: relSjEmpCount({ employers: [] }), e4: relSjEmpCount({ employers: [], feed: { state: "failed", asOf: "" } }), e5: relSjEmpCount({ employers: [ {} ], feed: { state: "failed" } }), e6: relSjEmpCount({ employers: [], feed: { state: "stale", asOf: "x" } }),'
	. 'f1: relSjFeedLine({ state: "stale", asOf: "Dec 11, 2026, 8:05 am" }), f2: relSjFeedLine({ state: "failed", asOf: "" }), f3: relSjFeedLine({ state: "ok", asOf: "" }),'
	. 's1: relSjStudent({ name: "<b>A</b>", program: "Graphic Design", year: 2027, edit: "u" }), s2: relSjStudent({ name: "B", program: "", year: 0, edit: "v?a=1&b=2" }), s3: relSjStudent({ name: "C", program: "", year: 2028, edit: "w" }),'
	. 'k1: relSjKey("  E2E SJ   Corvid "), k2: relSjKey(null),'
	. 'p1: relSjPostings([ { title: "<i>T</i>", live: false, students: [ { name: "A", program: "", year: 0, edit: "u" } ] }, { title: "U", live: true, students: [ {}, {} ] } ], "x")'
	. '}));'
);
check( 'saved jobs tab: relSjCount words the Report\'s count line: "1 student saved 2 postings.", "No saved jobs yet."', '1 student saved 2 postings.' === ( $sjOut['c1'] ?? '' ) && '3 students saved 1 posting.' === ( $sjOut['c2'] ?? '' ) && 'No saved jobs yet.' === ( $sjOut['c3'] ?? '' ) && 'No saved jobs yet.' === ( $sjOut['c4'] ?? '' ) );
check( 'saved jobs tab: relSjEmpCount words Not yet Organizations\' count line', '2 employers in the job feed aren’t Organizations yet.' === ( $sjOut['e1'] ?? '' ) && '1 employer in the job feed isn’t an Organization yet.' === ( $sjOut['e2'] ?? '' ) && 'Every employer in the job feed is an Organization.' === ( $sjOut['e3'] ?? '' ) );
check( 'saved jobs tab: relSjEmpCount is empty when the feed failed (the feed line says it all), never "Every employer in the job feed is an Organization."', '' === ( $sjOut['e4'] ?? null ) && '' === ( $sjOut['e5'] ?? null ) && 'Every employer in the job feed is an Organization.' === ( $sjOut['e6'] ?? '' ) );
check( 'saved jobs tab: relSjFeedLine says the stale feed\'s date, the failed line, and nothing when the feed is ok', 'From the job feed as of Dec 11, 2026, 8:05 am.' === ( $sjOut['f1'] ?? '' ) && 'The job feed couldn’t be read, so this list is empty for now. The report still counts saved jobs.' === ( $sjOut['f2'] ?? '' ) && '' === ( $sjOut['f3'] ?? null ) );
check( 'saved jobs tab: relSjKey keys an employer by its name lowercased, spaces at the ends dropped and runs made one', 'e2e sj corvid' === ( $sjOut['k1'] ?? '' ) && '' === ( $sjOut['k2'] ?? null ) );
check( 'saved jobs tab: relSjStudent links the escaped name to the account, then the program and class year that are present', '<a href="u">&lt;b&gt;A&lt;/b&gt;</a> <span class="cic-rel-sj__more">Graphic Design, 2027</span>' === ( $sjOut['s1'] ?? '' ) && '<a href="v?a=1&amp;b=2">B</a>' === ( $sjOut['s2'] ?? '' ) && '<a href="w">C</a> <span class="cic-rel-sj__more">2028</span>' === ( $sjOut['s3'] ?? '' ) );
$sjP1 = (string) ( $sjOut['p1'] ?? '' );
check( 'saved jobs tab: relSjPostings draws each posting as a button with aria-expanded, " (no longer in the job feed)" when not live, opening its students one per line', false !== strpos( $sjP1, 'aria-expanded="false" aria-controls="x-0"' ) && false !== strpos( $sjP1, '&lt;i&gt;T&lt;/i&gt; (no longer in the job feed) · 1 student</button>' ) && false !== strpos( $sjP1, 'U · 2 students</button>' ) && false !== strpos( $sjP1, '<ul class="cic-rel-sj__students" id="x-0" hidden><li><a href="u">A</a></li></ul>' ) && false === strpos( $sjP1, '<details' ) );
check( 'saved jobs tab: the script cic-relationships-saved loads after cic-relationships-people, depending on cic-relationships and cic-relationships-panel, versioned with CIC_VERSION', false !== strpos( $rpA, "wp_enqueue_script( 'cic-relationships-saved', CIC_URL . 'assets/relationships-saved.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true )" ) && strpos( $rpA, "'cic-relationships-people'" ) < strpos( $rpA, "'cic-relationships-saved'" ) );
check( 'saved jobs tab: the shell has the sixth tab, Saved jobs, after Plan templates, and its hidden panel', false !== strpos( $rpP, '<button type="button" class="nav-tab" role="tab" id="cic-rel-tab-saved" data-tab="saved" aria-selected="false" aria-controls="cic-rel-saved" tabindex="-1">Saved jobs</button>' ) && strpos( $rpP, 'id="cic-rel-tab-plans"' ) < strpos( $rpP, 'id="cic-rel-tab-saved"' ) && false !== strpos( $rpP, '<div class="cic-rel__saved" id="cic-rel-saved" role="tabpanel" aria-labelledby="cic-rel-tab-saved" hidden></div>' ) );
check( 'saved jobs tab: relationships.js has saved after plans in TABS, shows #cic-rel-saved with cicRel.saved.show() and reads &seg=employers', false !== strpos( $rpJs, "var TABS = ['tasks', 'orgs', 'contacts', 'io', 'plans', 'saved', 'knowledge'];" ) && false !== strpos( $rpJs, "savedEl = \$('#cic-rel-saved')" ) && false !== strpos( $rpJs, 'savedEl.hidden = !saved;' ) && false !== strpos( $rpJs, 'R.saved.show()' ) && false !== strpos( $rpJs, "if (start === 'saved' && startSeg === 'employers') R.savedSeg = 'employers';" ) );
check( 'saved jobs tab: relationships-saved.js defines cicRel.saved with show, reads GET rel/saved and the export, and posts to rel/saved/prospect', false !== strpos( $sjJs, 'R.saved = { show: show };' ) && false !== strpos( $sjJs, "R.api('rel/saved')" ) && false !== strpos( $sjJs, "R.api('rel/saved/export')" ) && false !== strpos( $sjJs, "R.api('rel/saved/prospect', { body: { name: e.name } })" ) );
check( 'saved jobs tab: the tab is worded as planned', ! array_filter( [ '>Report</button>', 'Not yet Organizations <span class="cic-rel__n">', '>Export CSV</button>', 'Postings and students</button>', '<strong>Not an Organization yet</strong>', 'Add them from <button type="button" class="cic-rel__link" data-sj-seg="employers">Not yet Organizations</button>.', 'Add as prospect<span class="screen-reader-text"> ', "'Loading…'", "'Couldn’t load saved jobs. Reload the page to try again.'", "'Couldn’t export. Try again.'", "'Show ', Math.min(rest, PAGE), ' more'", "count(parseInt(e.open, 10) || 0, 'open posting', 'open postings')", "count(parseInt(e.saves, 10) || 0, 'save', 'saves')" ], fn( $w ) => false === strpos( $sjJs, $w ) ) );
check( 'saved jobs tab: openers are buttons with aria-expanded, never details', false !== strpos( $sjJs, 'data-sj-toggle aria-expanded="false" aria-controls="' ) && false === strpos( $sjJs, '<details' ) );
check( 'saved jobs tab: 25 rows at a time; only the count line is a live region; the row\'s status line takes the focus after Add', false !== strpos( $sjJs, 'var PAGE = 25;' ) && 1 === substr_count( $sjJs, 'role="status"' ) && false !== strpos( $sjJs, 'class="cic-rel__count" id="cic-rel-sj-count" role="status"' ) && false !== strpos( $sjJs, '<p class="cic-rel-sj__said' ) && false !== strpos( $sjJs, "\" tabindex=\"-1\">' + msg + '</p>" ) &&false !== strpos( $sjJs, "if (focus && li) $('.cic-rel-sj__said', li).focus();" ) );
$sjAddJs = (string) substr( $sjJs, (int) strpos( $sjJs, 'function add(b) {' ) );
check( 'saved jobs tab: Add as prospect is off while its request is out, busy and its result kept by the employer\'s key (not its place), and the row drawn again from that state', '' !== $sjAddJs && in_order( strpos( $sjAddJs, 'if (!e || S.busy[key]) return;' ), strpos( $sjAddJs, 'S.busy[key] = true;' ), strpos( $sjAddJs, 'b.disabled = true;' ), strpos( $sjAddJs, "R.api('rel/saved/prospect'" ), strpos( $sjAddJs, 'S.said[key] = { ok: true,' ), strpos( $sjAddJs, 'redrawRow(e, true);' ) ) && false === strpos( $sjAddJs, 'S.busy[i]' ) && false === strpos( $sjAddJs, 'said.innerHTML' ) );
$sjEmpRow = (string) substr( $sjJs, (int) strpos( $sjJs, 'function empRow(e) {' ), 1500 );
check( 'saved jobs tab: an employer\'s row is drawn from S.said and S.busy by its key, and draw() keeps added employers in the list', false !== strpos( $sjEmpRow, 'said = S.said[key], busy = !!S.busy[key]' ) && false !== strpos( $sjEmpRow, "(busy ? ' disabled' : '')" ) && false !== strpos( $sjJs, 'S.emp = employers(d);' ) );
// every value put into markup goes through relEsc(): in the markup helpers and the tab's code, a string is only joined to
// relEsc(), another markup helper, a markup variable or a parenthesised choice (whose own joins are checked the same way)
$sjMarkup = '' === $sjJs ? '' : js_fn_src( $sjJs, 'relSjStudent' ) . js_fn_src( $sjJs, 'relSjPostings' ) . (string) substr( $sjJs, (int) strpos( $sjJs, '(function () {' ) );
preg_match_all( "/'\\s*\\+\\s*([^\\s'(][\\w$.]*\\(?|\\()/", $sjMarkup, $sjJoins );
$sjRaw = array_values( array_diff( array_unique( $sjJoins[1] ), [ 'relEsc(', 'relSjStudent(', 'relSjPostings(', 'more(', 'html', 'items', 'people', 'msg', '(' ] ) );
preg_match_all( "/[A-Za-z_$][\\w$]*\\.[A-Za-z_$][\\w$]*\\s*\\+\\s*'/", $sjMarkup, $sjRaw2 );
check( 'saved jobs tab: every value joined into markup goes through relEsc() (' . implode( ' | ', array_merge( $sjRaw, $sjRaw2[0] ) ) . ')', '' !== $sjMarkup && ! $sjRaw && ! $sjRaw2[0] && substr_count( $sjJs, 'relEsc(' ) > 20 );
$sjCss = (string) file_get_contents( "$ROOT/careers-industry-core/assets/relationships.css" );
check( 'saved jobs tab: the styles are under cic-rel-sj__, keep the tab\'s buttons at least 24 px and stack below 782 px', false !== strpos( $sjCss, '.cic-rel-sj__toggle' ) && false !== strpos( $sjCss, 'min-height: 24px' ) && (bool) preg_match( '/@media[^{]*max-width: 782px\)\s*\{[^}]*\.cic-rel-sj__/s', $sjCss ) );
check( 'saved jobs fold: the panel\'s Organization folds have saved right after touchpoints, titled "Saved jobs" and closed by default', false !== strpos( $rsJs, "org: ['log', 'tasks', 'touchpoints', 'saved', 'notes', 'knowledge', 'contacts', 'members', 'details']" ) && false !== strpos( $rsJs, "saved: 'Saved jobs'" ) && false !== strpos( $rsJs, "if (fold === 'saved') return false;" ) );
$sjFold = js_run( js_fn_src( $rpJs, 'relDate' ) . "\n" . js_fn_src( $rsJs, 'relFoldSummary' ) . "\nconsole.log(JSON.stringify({ a: relFoldSummary('saved', { saved: { students: 3, postings: [ {}, {} ] } }), b: relFoldSummary('saved', { saved: { students: 1, postings: [ {} ] } }), c: relFoldSummary('saved', { saved: { students: 0, postings: [] } }), d: relFoldSummary('saved', {}) }));" );
check( 'saved jobs fold: the closed summary is "{n} students, {m} postings" or "None yet"', '3 students, 2 postings' === ( $sjFold['a'] ?? '' ) && '1 student, 1 posting' === ( $sjFold['b'] ?? '' ) && 'None yet' === ( $sjFold['c'] ?? '' ) && 'None yet' === ( $sjFold['d'] ?? '' ) );
check( 'saved jobs fold: the body says how many students saved how many postings and lists them with relSjPostings(), or the empty line', false !== strpos( $rsJs, "' saved ', m, ' of its postings.'" ) && false !== strpos( $rsJs, "relSjPostings(s.postings, 'cic-rel-p-sj')" ) && false !== strpos( $rsJs, 'No student has saved this Organization’s postings yet.' ) );

// ---------- Relationships: staff knowledge pages (phase 10, task 1) ----------
$kpFile = "$core/relationships/knowledge.php";
$kpSrc  = is_file( $kpFile ) ? (string) file_get_contents( $kpFile ) : '';
$kpBody = fn( $fn ) => preg_match( '/^function ' . preg_quote( $fn, '/' ) . '\s*\(.*?^}/ms', $kpSrc, $m ) ? $m[0] : '';
check( 'knowledge: inc/relationships/knowledge.php exists', '' !== $kpSrc );
if ( ! defined( 'CIC_KP_KINDS' ) && preg_match( '/^const CIC_KP_KINDS = (\[.*?\]);/ms', $kpSrc, $kpM ) ) {
	define( 'CIC_KP_KINDS', eval( 'return ' . $kpM[1] . ';' ) );
}
check( 'knowledge: CIC_KP_KINDS is How-to, Policy and Event wrap-up, in that order', defined( 'CIC_KP_KINDS' ) && [ 'howto' => 'How-to', 'policy' => 'Policy', 'wrapup' => 'Event wrap-up' ] === CIC_KP_KINDS );
lift( "$core/relationships/touchpoints.php", 'cic_tp_text' );
foreach ( [ 'cic_kp_ids', 'cic_kp_clean', 'cic_kp_sort' ] as $kpFn ) {
	if ( preg_match( '/^function ' . $kpFn . '\s*\(/m', $kpSrc ) ) { // a missing one fails the checks below
		lift( $kpFile, $kpFn );
	}
}
$kpHas = function_exists( 'cic_kp_ids' ) && function_exists( 'cic_kp_clean' ) && defined( 'CIC_KP_KINDS' );
[ $kpF, $kpE ] = $kpHas ? cic_kp_clean( [ 'title' => '  Gifts  ', 'kind' => 'policy', 'text' => "a\r\nb" ], true ) : [ [], [ 'x' ] ];
check( 'knowledge: cic_kp_clean trims the title, keeps the kind, makes line endings \n and gives three empty link lists, with no errors', [ 'title' => 'Gifts', 'kind' => 'policy', 'text' => "a\nb", 'events' => [], 'expos' => [], 'orgs' => [] ] === $kpF && [] === $kpE );
$kpErr = fn( array $in ) => $kpHas ? cic_kp_clean( $in + [ 'title' => 'T', 'kind' => 'howto' ], true )[1] : [];
check( 'knowledge: an empty title is "Title: give the page a title."', 'Title: give the page a title.' === ( $kpErr( [ 'title' => '   ' ] )['title'] ?? '' ) );
check( 'knowledge: a kind not in CIC_KP_KINDS is "Kind: choose How-to, Policy or Event wrap-up."', 'Kind: choose How-to, Policy or Event wrap-up.' === ( $kpErr( [ 'kind' => 'faq' ] )['kind'] ?? '' ) && 'Kind: choose How-to, Policy or Event wrap-up.' === ( $kpErr( [ 'kind' => '' ] )['kind'] ?? '' ) );
check( 'knowledge: a text of 50,001 characters is refused ("Text: keep it under 50,000 characters."), not cut; 50,000 passes', 'Text: keep it under 50,000 characters.' === ( $kpErr( [ 'text' => str_repeat( 'é', 50001 ) ] )['text'] ?? '' ) && [] === $kpErr( [ 'text' => str_repeat( 'é', 50000 ) ] ) );
$kpRaw = '<script>x</script> & <b>y</b>';
check( 'knowledge: the title and text are kept as written (cic_tp_text()): tags and & stay for the screens to escape', $kpHas && $kpRaw === cic_kp_clean( [ 'title' => $kpRaw, 'kind' => 'howto', 'text' => $kpRaw ], true )[0]['title'] && $kpRaw === cic_kp_clean( [ 'title' => 'T', 'kind' => 'howto', 'text' => $kpRaw ], true )[0]['text'] );
check( 'knowledge: cic_kp_ids reads a comma-separated string, dropping repeats, non-numbers, 0 and negatives', $kpHas && [ 3, 7 ] === cic_kp_ids( '3, 3,x,0,-2,7', 50 ) );
check( 'knowledge: cic_kp_ids reads a list of IDs, ints or strings, once each', $kpHas && [ 4, 9 ] === cic_kp_ids( [ 4, '4', 9 ], 50 ) && [] === cic_kp_ids( '', 50 ) && [] === cic_kp_ids( null, 50 ) && [ 5 ] === cic_kp_ids( [ [ 1 ], 5, 4.5, true ], 50 ) );
check( 'knowledge: cic_kp_ids stops at $max + 1, so the caller can tell a list was too long', $kpHas && range( 1, 51 ) === cic_kp_ids( range( 1, 80 ), 50 ) );
foreach ( [ 'events' => 'Events', 'expos' => 'Expos', 'orgs' => 'Organizations' ] as $kpK => $kpL ) {
	check( "knowledge: 51 $kpK is \"$kpL: choose at most 50.\" and 50 pass", "$kpL: choose at most 50." === ( $kpErr( [ $kpK => range( 1, 51 ) ] )[ $kpK ] ?? '' ) && [] === $kpErr( [ $kpK => implode( ',', range( 1, 50 ) ) ] ) && $kpHas && range( 1, 50 ) === cic_kp_clean( [ 'title' => 'T', 'kind' => 'howto', $kpK => range( 1, 50 ) ], true )[0][ $kpK ] );
}
$kpSorted = function_exists( 'cic_kp_sort' ) ? cic_kp_sort( [ [ 'id' => 4, 'title' => 'b', 'at' => '2026-12-01' ], [ 'id' => 9, 'title' => 'A', 'at' => '2026-12-01' ], [ 'id' => 2, 'title' => 'A', 'at' => '2026-12-01' ], [ 'id' => 7, 'title' => 'z', 'at' => '2026-12-09' ] ] ) : [];
check( 'knowledge: cic_kp_sort orders newest at first, then title ignoring case, then ID', [ 7, 2, 9, 4 ] === array_column( $kpSorted, 'id' ) );
check( 'knowledge: with $create false cic_kp_clean cleans only the keys present', $kpHas && [ [ 'kind' => 'howto' ], [] ] === cic_kp_clean( [ 'kind' => 'howto' ], false ) && [ [ 'orgs' => [ 2 ] ], [] ] === cic_kp_clean( [ 'orgs' => '2' ], false ) );
check( 'knowledge: cic_kp_clean and cic_kp_ids are pure (no WordPress reads or writes)', '' !== $kpBody( 'cic_kp_clean' ) && ! array_filter( [ 'get_post', 'get_option', 'update_', 'delete_', 'wp_insert', '$wpdb', 'sanitize_', 'wp_kses', 'strip_tags' ], fn( $f ) => false !== strpos( $kpBody( 'cic_kp_clean' ) . $kpBody( 'cic_kp_ids' ), $f ) ) );
$kpReg = $kpBody( 'cic_kp_register' );
check( 'knowledge: cic_kp_register registers ci_knowledge never public, not queryable, out of search, REST and exports, kept when its author is deleted', false !== strpos( $kpReg, "register_post_type(\n\t\t'ci_knowledge'," ) && ! array_filter( [ "'public'              => false,", "'publicly_queryable'  => false,", "'show_in_rest'        => false,", "'exclude_from_search' => true,", "'query_var'           => false,", "'can_export'          => false,", "'delete_with_user'    => false,", "'show_ui'             => false,", "'show_in_menu'        => false,", "'show_in_nav_menus'   => false,", "'has_archive'         => false,", "'rewrite'             => false,", "'map_meta_cap'        => true,", "'capability_type'     => [ 'cic_knowledge', 'cic_knowledges' ],", "'supports'            => [ 'title', 'editor', 'author' ]," ], fn( $s ) => false === strpos( $kpReg, $s ) ) );
check( 'knowledge: every capability of ci_knowledge, read included, maps to cic_manage_relationships', false !== strpos( $kpReg, "foreach ( [ 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'create_posts', 'read' ] as \$k ) {\n\t\t\$caps[ \$k ] = 'cic_manage_relationships';" ) && false !== strpos( $kpReg, "'capabilities'        => \$caps," ) && false !== strpos( $kpSrc, "add_action( 'init', 'cic_kp_register' );" ) );
check( 'knowledge: a page is written private, never published', false !== strpos( $kpBody( 'cic_kp_add' ), "'post_status'  => 'private'," ) && false === strpos( $kpSrc, "'publish'" ) );
check( 'knowledge: the readers query only private pages', false !== strpos( $kpBody( 'cic_kp_list' ), "'post_status' => 'private'," ) && false !== strpos( $kpBody( 'cic_kp_for' ), "'post_status' => 'private'," ) && false !== strpos( $kpBody( 'cic_kp_for' ), "'key'   => 'cic_kp_' . \$kind," ) );
check( 'knowledge: the update writes the post every time, so Updated is the last save', false !== strpos( $kpBody( 'cic_kp_update' ), "cic_tp_insert( [ 'ID' => \$id ] + \$post )" ) && 0 === preg_match( '/if \( \$post \)/', $kpBody( 'cic_kp_update' ) ) );
check( 'knowledge: cic_kp_delete deletes for good first, then logs knowledge_deleted with subject 0 and the title (Ruling 13)', in_order( strpos( $kpBody( 'cic_kp_delete' ), 'if ( ! wp_delete_post( $id, true ) ) {' ), strpos( $kpBody( 'cic_kp_delete' ), "cic_log( 'knowledge_deleted', 0, \$title, \$by );" ) ) );
check( 'knowledge: nothing but cic_kp_delete deletes a page, and nothing trashes one', 1 === substr_count( $kpSrc, 'wp_delete_post(' ) && false === strpos( $kpSrc, 'wp_trash_post' ) );
check( 'knowledge: knowledge_deleted is in CIC_LOG_REL_ACTIONS, not CIC_LOG_ORG_ACTIONS (its subject is 0), labelled "Knowledge page deleted", and in the activity log\'s Filter list', defined( 'CIC_LOG_REL_ACTIONS' ) && in_array( 'knowledge_deleted', CIC_LOG_REL_ACTIONS, true ) && ! in_array( 'knowledge_deleted', $org_log, true ) && 'Knowledge page deleted' === cic_log_label( 'knowledge_deleted' ) && false !== strpos( fn_body( "$core/accounts/admin.php", 'cic_accounts_activity' ), "'saved_export', 'knowledge_deleted'" ) );
check( 'knowledge: uninstalling removes knowledge pages', in_array( 'ci_knowledge', $list( 'CIC_WIPE_POST_TYPES' ), true ) );
check( 'knowledge: privacy.php never names ci_knowledge (no export, no erasure: the School\'s record about no one)', false === strpos( (string) file_get_contents( "$core/privacy.php" ), 'ci_knowledge' ) );
check( 'knowledge: the module loop loads knowledge right after saved', false !== strpos( $relMain, "'saved', 'knowledge'," ) );
check( 'knowledge: links added are checked live; links already stored are kept as they are', false !== strpos( $kpBody( 'cic_kp_update' ), 'cic_kp_links_ok( $fields, $id )' ) && false !== strpos( $kpBody( 'cic_kp_add' ), 'cic_kp_links_ok( $fields, 0 )' ) && false !== strpos( $kpBody( 'cic_kp_links_ok' ), 'array_diff(' ) );
check( 'knowledge: the readers prime the pages\' meta in one go', false !== strpos( $kpBody( 'cic_kp_list' ), "update_meta_cache( 'post', \$ids );" ) && false !== strpos( $kpBody( 'cic_kp_for' ), "update_meta_cache( 'post', \$ids );" ) );
// Task 2: the routes, the panel's knowledge, the Event box and the Expo section
$kpRest = (string) file_get_contents( "$core/relationships/rest.php" );
$kpArgs = "cic_rel_args( [ 'title', 'kind', 'text', 'events', 'expos', 'orgs' ]";
foreach ( [ [ '/rel/knowledge', 'GET', 'cic_rel_rest_kp_list', '' ], [ '/rel/knowledge', 'POST', 'cic_rel_rest_kp_add', "\s*'args'                => " . preg_quote( $kpArgs . ' ),', '#' ) ], [ '/rel/knowledge/(?P<id>\d+)', 'POST', 'cic_rel_rest_kp_update', "\s*'args'                => \\\$id \+ " . preg_quote( $kpArgs . ' ),', '#' ) ], [ '/rel/knowledge/(?P<id>\d+)', 'DELETE', 'cic_rel_rest_kp_delete', "\s*'args'                => \\\$id," ] ] as [ $kpPath, $kpMethod, $kpCb, $kpA ] ) {
	check( "knowledge routes: $kpMethod $kpPath is registered with cic_rel_rest_can and $kpCb" . ( '' === $kpA ? '' : ', args from cic_rel_args()' ), (bool) preg_match( "#'" . preg_quote( $kpPath, '#' ) . "',\s*\[.*?'methods'             => '$kpMethod',\s*'permission_callback' => 'cic_rel_rest_can',\s*'callback'            => '$kpCb',$kpA#s", $kpRest ) && 1 === substr_count( $kpRest, "'$kpCb'" ) );
	$kpCbBody = fn_body( "$core/relationships/rest.php", $kpCb );
	check( "knowledge routes: $kpCb answers only through cic_rel_private()", '' !== $kpCbBody && substr_count( $kpCbBody, 'return ' ) === substr_count( $kpCbBody, 'return cic_rel_private(' ) );
}
check( 'knowledge routes: the list is { pages: cic_kp_list() }', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_kp_list' ), "[ 'pages' => cic_kp_list() ]" ) );
check( 'knowledge routes: adding writes through cic_kp_add() as the signed-in staff member and answers 201 { page }', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_kp_add' ), 'cic_kp_add( cic_rel_body( $r, CIC_REL_KP_KEYS ), get_current_user_id() )' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_kp_add' ), "[ 'page' => cic_kp_row( \$id ) ], 201" ) );
check( 'knowledge routes: an update sends cic_kp_update() only the keys the request has (cic_rel_body()), as the signed-in staff member', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_kp_update' ), 'cic_kp_update( (int) $r[\'id\'], cic_rel_body( $r, CIC_REL_KP_KEYS ), get_current_user_id() )' ) && false !== strpos( $kpRest, "const CIC_REL_KP_KEYS = [ 'title', 'kind', 'text', 'events', 'expos', 'orgs' ];" ) );
check( 'knowledge routes: a delete runs cic_kp_delete() as the signed-in staff member (which logs it) and answers { deleted: id }', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_kp_delete' ), 'cic_kp_delete( $id, get_current_user_id() )' ) && false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_rest_kp_delete' ), "[ 'deleted' => \$id ]" ) && false === strpos( $kpRest, "'knowledge_deleted'" ) );
check( 'knowledge routes: the Organization panel has knowledge from cic_kp_for( \'org\', $oid )', false !== strpos( fn_body( "$core/relationships/rest.php", 'cic_rel_org_panel' ), "'knowledge'   => cic_kp_for( 'org', \$oid )," ) );
foreach ( [ 'cic_kp_event_box_add', 'cic_kp_event_box', 'cic_kp_expo_section' ] as $kpFn ) {
	check( "knowledge screens: $kpFn starts with if ( ! cic_rel_can() )", 1 === preg_match( '/^function ' . $kpFn . '\([^)]*\)[^{]*\{\s*if \( ! cic_rel_can\(\) \) \{\s*return;/m', $kpSrc ) );
}
check( 'knowledge screens: the Event box is cic-knowledge "Knowledge pages" on ci_event, side, added on add_meta_boxes_ci_event', false !== strpos( $kpBody( 'cic_kp_event_box_add' ), "add_meta_box( 'cic-knowledge', 'Knowledge pages', 'cic_kp_event_box', 'ci_event', 'side', 'default' );" ) && false !== strpos( $kpSrc, "add_action( 'add_meta_boxes_ci_event', 'cic_kp_event_box_add' );" ) );
check( 'knowledge screens: the Event box and the Expo section list through cic_kp_box_list(), the box with no Add a page while the Event is an auto-draft', false !== strpos( $kpBody( 'cic_kp_event_box' ), "cic_kp_box_list( 'event', (int) \$post->ID, 'auto-draft' !== \$post->post_status )" ) && false !== strpos( $kpBody( 'cic_kp_box_list' ), "if ( ! \$add ) {" ) && false !== strpos( $kpBody( 'cic_kp_expo_section' ), "cic_kp_box_list( 'expo', (int) \$e['id'] )" ) );
$kpBox = $kpBody( 'cic_kp_box_list' );
check( 'knowledge screens: cic_kp_expos lists every Expo, a Cancelled one with " (cancelled)" after its title (Ruling 17)', false !== strpos( $kpBody( 'cic_kp_expos' ), "( 'cancelled' === \$e['status'] ? ' (cancelled)' : '' )" ) && false === strpos( $kpBody( 'cic_kp_expos' ), 'continue;' ) );
check( 'knowledge screens: cic_kp_box_list links each title to the tab at #kn-{id} and ends with Add a page, escaped', false !== strpos( $kpBox, "cic_kp_for( \$kind, \$id )" ) && false !== strpos( $kpBox, "'admin.php?page=cic-relationships&tab=knowledge#kn-' . \$p['id']" ) && false !== strpos( $kpBox, "'admin.php?page=cic-relationships&tab=knowledge&kp_' . \$kind . '=' . \$id" ) && false !== strpos( $kpBox, "htmlspecialchars( \$p['title'], ENT_QUOTES, 'UTF-8', true )" ) && false === strpos( $kpBox, "esc_html( \$p['title'] )" ) && 2 === substr_count( $kpBox, 'esc_url( admin_url(' ) && false !== strpos( $kpBox, '>Add a page</a>' ) );
check( 'knowledge screens: the empty lines name the Event or the Expo', false !== strpos( $kpBox, "'No knowledge pages about this ' . ( 'event' === \$kind ? 'Event' : 'Expo' ) . ' yet.'" ) );
check( 'knowledge screens: the Expo section is called right after the People section, guarded as it is', false !== strpos( (string) file_get_contents( "$core/expo/admin.php" ), "if ( function_exists( 'cic_people_expo_section' ) ) {\n\t\tcic_people_expo_section( \$e );\n\t}\n\tif ( function_exists( 'cic_kp_expo_section' ) ) {\n\t\tcic_kp_expo_section( \$e );\n\t}" ) );
check( 'knowledge screens: the Expo section heading is Knowledge pages', false !== strpos( $kpBody( 'cic_kp_expo_section' ), '>Knowledge pages</h3>' ) );
// Task 3: the Knowledge tab (assets/relationships-knowledge.js) and the Organization panel's Knowledge pages fold
$kpJsFile = "$ROOT/careers-industry-core/assets/relationships-knowledge.js";
$kpJs     = (string) @file_get_contents( $kpJsFile );
check( 'knowledge tab: assets/relationships-knowledge.js exists with relKpFormat(), relKpLinkLine(), relKpUpdated(), relKpCount() and relKpMatch() as top-level functions', '' !== $kpJs && ! array_filter( [ 'relKpFormat', 'relKpLinkLine', 'relKpUpdated', 'relKpCount', 'relKpMatch' ], fn( $f ) => '' === js_fn_src( $kpJs, $f ) ) );
$kpNode = '' !== $kpJs ? @proc_open( [ 'node', '--check', $kpJsFile ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'pipe', 'w' ] ], $kpPipes ) : false;
if ( is_resource( $kpNode ) ) {
	fclose( $kpPipes[0] );
	$kpNodeErr = trim( (string) stream_get_contents( $kpPipes[2] ) );
	fclose( $kpPipes[1] );
	fclose( $kpPipes[2] );
	check( 'knowledge tab: relationships-knowledge.js passes node --check' . ( $kpNodeErr ? " ($kpNodeErr)" : '' ), 0 === proc_close( $kpNode ) );
} else {
	check( 'knowledge tab: relationships-knowledge.js passes node --check (node or the file is missing)', false );
}
$kpOut = '' === $kpJs ? null : js_run(
	js_fn_src( $rpJs, 'relEsc' ) . "\n" . js_fn_src( $rpJs, 'relDate' ) . "\n" . js_fn_src( $kpJs, 'relKpFormat' ) . "\n" . js_fn_src( $kpJs, 'relKpLinkLine' ) . "\n" . js_fn_src( $kpJs, 'relKpUpdated' ) . "\n" . js_fn_src( $kpJs, 'relKpCount' ) . "\n" . js_fn_src( $kpJs, 'relKpMatch' ) . "\n"
	. 'var pg = { title: "Loading dock", text: "Open early", events: [ { title: "Spring EXPO 2026" } ], expos: [], orgs: [ { name: "Acme" } ] };'
	. 'console.log(JSON.stringify({'
	. 'f1: relKpFormat("## Next time\n- Book the dock\n- Open early\n\nSee https://example.edu/a."), f2: relKpFormat("<b>x</b> javascript:alert(1)"), f3: relKpFormat("##no space"), f4: relKpFormat("one\ntwo\n\n\nthree"), f5: relKpFormat(""), f6: relKpFormat("Go to http://a.edu/x?y=1&z=2), then <stop>"), f7: relKpFormat("- a\nb\n## c"),'
	. 'l1: relKpLinkLine({ events: [ { title: "Spring Expo 2026" } ], expos: [ { gone: true } ], orgs: [ { name: "Acme" } ] }), l2: relKpLinkLine({ events: [ { id: 1, title: "", gone: true } ], expos: [ { title: "Fair" } ], orgs: [ { name: "", gone: true } ] }), l3: relKpLinkLine({}),'
	. 'u1: relKpUpdated({ at: "2026-05-02", by: "Dana Lee" }), d1: relDate("2026-05-02"),'
	. 'c1: relKpCount(1, ""), c2: relKpCount(4, ""), c3: relKpCount(3, "dock"), c4: relKpCount(1, "dock"), c5: relKpCount(0, " dock "), c6: relKpCount(0, "  "),'
	. 'm1: relKpMatch(pg, [ "dock", "expo" ]), m2: relKpMatch(pg, [ "DOCK", "acme" ]), m3: relKpMatch(pg, [ "early" ]), m4: relKpMatch(pg, [ "dock", "zebra" ]), m5: relKpMatch(pg, [])'
	. '}));'
);
check( 'knowledge tab: node ran the helpers', is_array( $kpOut ) );
check( 'knowledge tab: relKpFormat draws a ## heading, a run of - lines as one list, and a web address as a link that opens apart, with the trailing full stop left out', '<h3>Next time</h3><ul><li>Book the dock</li><li>Open early</li></ul><p>See <a href="https://example.edu/a" target="_blank" rel="noopener noreferrer">https://example.edu/a</a>.</p>' === ( $kpOut['f1'] ?? '' ) );
check( 'knowledge tab: relKpFormat escapes everything else: <b> shows as typed and javascript: stays text', '<p>&lt;b&gt;x&lt;/b&gt; javascript:alert(1)</p>' === ( $kpOut['f2'] ?? '' ) );
check( 'knowledge tab: relKpFormat makes "##no space" a paragraph, joins a block\'s lines with <br>, splits blocks on blank lines and draws nothing for no text', '<p>##no space</p>' === ( $kpOut['f3'] ?? '' ) && '<p>one<br>two</p><p>three</p>' === ( $kpOut['f4'] ?? '' ) && '' === ( $kpOut['f5'] ?? null ) );
check( 'knowledge tab: relKpFormat ends an address before a space or <, leaves out a trailing ), and escapes the & in it', '<p>Go to <a href="http://a.edu/x?y=1&amp;z=2" target="_blank" rel="noopener noreferrer">http://a.edu/x?y=1&amp;z=2</a>), then &lt;stop&gt;</p>' === ( $kpOut['f6'] ?? '' ) && '<ul><li>a</li></ul><p>b</p><h3>c</h3>' === ( $kpOut['f7'] ?? '' ) );
check( 'knowledge tab: relKpLinkLine lists Events, then Expos, then Organizations, a gone one as "a deleted Event", "a deleted Expo" or "a deleted Organization"', 'Spring Expo 2026, a deleted Expo, Acme' === ( $kpOut['l1'] ?? '' ) && 'a deleted Event, Fair, a deleted Organization' === ( $kpOut['l2'] ?? '' ) && '' === ( $kpOut['l3'] ?? null ) );
check( 'knowledge tab: relKpUpdated is "Updated {relDate(at)} by {by}"', 'Updated ' . ( $kpOut['d1'] ?? 'x' ) . ' by Dana Lee' === ( $kpOut['u1'] ?? '' ) && 'May 2, 2026' === ( $kpOut['d1'] ?? '' ) );
check( 'knowledge tab: relKpCount words the count line, with and without a search', '1 knowledge page.' === ( $kpOut['c1'] ?? '' ) && '4 knowledge pages.' === ( $kpOut['c2'] ?? '' ) && '3 pages match “dock”.' === ( $kpOut['c3'] ?? '' ) && '1 page matches “dock”.' === ( $kpOut['c4'] ?? '' ) && '0 pages match “dock”.' === ( $kpOut['c5'] ?? '' ) && '0 knowledge pages.' === ( $kpOut['c6'] ?? '' ) );
check( 'knowledge tab: relKpMatch needs every word in the title, the text or the link line, case-insensitive', true === ( $kpOut['m1'] ?? null ) && true === ( $kpOut['m2'] ?? null ) && true === ( $kpOut['m3'] ?? null ) && false === ( $kpOut['m4'] ?? null ) && true === ( $kpOut['m5'] ?? null ) );
// every value put into markup goes through relEsc() or relKpFormat(): a string is only joined to relEsc(), relKpFormat(), a
// markup helper of the script, a markup variable or a parenthesised choice (whose own joins are checked the same way)
$kpMarkup = '' === $kpJs ? '' : js_fn_src( $kpJs, 'relKpFormat' ) . (string) substr( $kpJs, (int) strpos( $kpJs, '(function () {' ) );
preg_match_all( "/'\\s*\\+\\s*([^\\s'(][\\w$.]*\\(?|\\()/", $kpMarkup, $kpJoins );
$kpRaw3 = array_values( array_diff( array_unique( $kpJoins[1] ), [ 'relEsc(', 'relKpFormat(', 'inline(', 'opt(', 'picker(', 'row(', 'segs(', 'links(', 'more(', 'field(', 'html', 'chips', 'options', 'kinds', 'control', 'rows', '(' ] ) );
preg_match_all( "/[A-Za-z_$][\\w$]*\\.[A-Za-z_$][\\w$]*\\s*\\+\\s*'/", $kpMarkup, $kpRaw4 );
check( 'knowledge tab: every value joined into markup goes through relEsc() or relKpFormat() (' . implode( ' | ', array_merge( $kpRaw3, $kpRaw4[0] ) ) . ')', '' !== $kpMarkup && ! $kpRaw3 && ! $kpRaw4[0] && substr_count( $kpJs, 'relEsc(' ) > 20 );
check( 'knowledge tab: relationships.js has knowledge last in TABS and shows #cic-rel-knowledge with cicRel.kp.show()', false !== strpos( $rpJs, "var TABS = ['tasks', 'orgs', 'contacts', 'io', 'plans', 'saved', 'knowledge'];" ) && false !== strpos( $rpJs, "kpEl = \$('#cic-rel-knowledge')" ) && false !== strpos( $rpJs, 'kpEl.hidden = !kp;' ) && false !== strpos( $rpJs, 'R.kp.show()' ) );
check( 'knowledge tab: leaving the tab, or choosing it again (which draws it afresh), asks first when the form has typed changes (cicRel.kp.leave())', false !== strpos( $rpJs, "if (S.tab === 'knowledge' && R.kp && typeof R.kp.leave === 'function' && !R.kp.leave()) return;" ) );
check( 'knowledge tab: closing the Organization panel puts back the tab\'s #kn-{id} (cicRel.kp.hash())', false !== strpos( $kpJs, "R.kp.hash = hash;" ) && false !== strpos( $kpJs, "return !el.hidden && S.cur ? ['#kn-', S.cur].join('') : '';" ) && false !== strpos( $rsJs, "history.replaceState(history.state, '', location.pathname + location.search + kn)" ) );
check( 'knowledge tab: All knowledge pages focuses Add a page when no row takes the focus (showList() says whether one did)', false !== strpos( $kpJs, "if (!showList(S.last)) $('#cic-rel-kp-add').focus();" ) && false !== strpos( $kpJs, "    if (b) b.focus();\n    return !!b;" ) );
check( 'knowledge tab: a failed save gives the focus back to the button that had it, and a 404 (the page or a new link gone) loads the list again rather than dropping the page; Delete on a page gone shows the list saying so', false !== strpos( $kpJs, 'if (had && had.isConnected && buttons.indexOf(had) !== -1) had.focus();' ) && false !== strpos( $kpJs, 'if (e.status === 404) { say(e.message); load(); } else say(FAIL);' ) && false === strpos( $kpJs, 'drop(S.cur)' ) && false !== strpos( $kpJs, 'if (e.status === 404) { gone(GONE); return; }' ) && false !== strpos( $kpJs, 'if (b) { b.disabled = false; b.focus(); }' ) );
check( 'knowledge tab: the script cic-relationships-knowledge loads after cic-relationships-saved, depending on cic-relationships and cic-relationships-panel, versioned with CIC_VERSION', false !== strpos( $rpA, "wp_enqueue_script( 'cic-relationships-knowledge', CIC_URL . 'assets/relationships-knowledge.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true )" ) && strpos( $rpA, "'cic-relationships-saved'" ) < strpos( $rpA, "'cic-relationships-knowledge'" ) );
check( 'knowledge tab: the config has kp: { kinds: CIC_KP_KINDS, events: cic_kp_events(), expos: cic_kp_expos() }', (bool) preg_match( "/'kp'\s*=> \[\s*'kinds'\s*=> CIC_KP_KINDS,\s*'events' => cic_kp_events\(\),\s*'expos'\s*=> cic_kp_expos\(\),\s*\]/", $rpC ) );
check( 'knowledge tab: the shell has the Knowledge tab last and its hidden panel', false !== strpos( $rpP, '<button type="button" class="nav-tab" role="tab" id="cic-rel-tab-knowledge" data-tab="knowledge" aria-selected="false" aria-controls="cic-rel-knowledge" tabindex="-1">Knowledge</button>' ) && strpos( $rpP, 'id="cic-rel-tab-saved"' ) < strpos( $rpP, 'id="cic-rel-tab-knowledge"' ) && false !== strpos( $rpP, '<div class="cic-rel__knowledge" id="cic-rel-knowledge" role="tabpanel" aria-labelledby="cic-rel-tab-knowledge" hidden></div>' ) );
check( 'knowledge tab: relationships-knowledge.js keeps the config and adds show() and leave() to cicRel.kp, reads GET rel/knowledge and writes through rel/knowledge and rel/knowledge/{id}', false !== strpos( $kpJs, 'R.kp.show = show;' ) && false !== strpos( $kpJs, 'R.kp.leave = leave;' ) && false !== strpos( $kpJs, "R.api('rel/knowledge')" ) && false !== strpos( $kpJs, "R.api(S.cur ? ['rel/knowledge', S.cur].join('/') : 'rel/knowledge', { body: body })" ) && false !== strpos( $kpJs, "R.api(['rel/knowledge', id].join('/'), { method: 'DELETE' })" ) );
check( 'knowledge tab: the tab is worded as planned', ! array_filter( [ 'Search knowledge pages by title, text, Event or Organization', "['all', 'All']", '>Add a page</button>', 'No knowledge pages yet.', 'No knowledge pages match.', 'All knowledge pages', '>Edit</button>', '>Delete</button>', '>Linked to</h3>', "'Event: '", "'Expo: '", "'Organization: '", 'Not linked to an Event, Expo or Organization.', "'Saved.'", "'Page deleted.'", "['Delete “', p.title, '”? This can’t be undone.'].join('')", "p ? ['Edit', p.title].join(' ') : 'Add a page'", 'A blank line starts a new paragraph. Start a line with ## for a heading, or - for a list. Web addresses become links.', 'Choose…', '>Add</button>', "['Remove', name].join(' ')", '>Remove</button>', '>Save page</button>', '>Cancel</button>', 'Leave without saving? What you typed will be lost.', 'Not saved. Check the fields marked below.', "['Title', 'title']", "['Kind', 'kind']", "['Text', 'text']", "'Events'", "'Expos'", "'Organizations'", 'a deleted Event', 'a deleted Expo', 'a deleted Organization' ], fn( $s ) => false === strpos( $kpJs, $s ) ) );
check( 'knowledge tab: 25 rows, then "Show {n} more"; two live regions only (the count line and the reading view\'s status line)', false !== strpos( $kpJs, 'var PAGE = 25;' ) && false !== strpos( $kpJs, "['Show ', Math.min(rest, PAGE), ' more'].join('')" ) && 2 === substr_count( $kpJs, 'role="status"' ) && false !== strpos( $kpJs, 'class="cic-rel__count" id="cic-rel-kp-count" role="status"' ) && false !== strpos( $kpJs, 'class="cic-rel-kp__status" id="cic-rel-kp-status" role="status"' ) && false === strpos( $kpJs, 'aria-live' ) );
check( 'knowledge tab: the segments are buttons with aria-pressed and a count; the open row is marked aria-current', false !== strpos( $kpJs, 'data-kp-seg="' ) && false !== strpos( $kpJs, "setAttribute('aria-pressed'" ) && false !== strpos( $kpJs, ' aria-current="true"' ) );
check( 'knowledge tab: the page\'s heading takes the focus (tabindex -1); the address keeps #kn-{id} and reads its own &kp_event, &kp_expo and &kp_org (never My tasks\' &event and &expo)', false !== strpos( $kpJs, 'id="cic-rel-kp-title" tabindex="-1"' ) && false !== strpos( $kpJs, "['#kn-', id].join('')" ) && false !== strpos( $kpJs, '/^#kn-(\d+)$/' ) && false !== strpos( $kpJs, "[['kp_event', 'events'], ['kp_expo', 'expos'], ['kp_org', 'orgs']]" ) && false !== strpos( $kpJs, 'sp.get(k[0])' ) && false !== strpos( $kpJs, "['kp_event', 'kp_expo', 'kp_org'].forEach" ) && false === strpos( $kpJs, "['event', 'expo', 'org']" ) );
check( 'knowledge tab: the Organizations picker reads cicRel.data.orgs; Events and Expos read cicRel.kp', false !== strpos( $kpJs, 'R.data && R.data.orgs' ) && false !== strpos( $kpJs, 'KP.events' ) && false !== strpos( $kpJs, 'KP.expos' ) );
check( 'knowledge tab: the lists go to the routes as comma-separated IDs', false !== strpos( $kpJs, "events: d.events.join(',')" ) && false !== strpos( $kpJs, "expos: d.expos.join(',')" ) && false !== strpos( $kpJs, "orgs: d.orgs.join(',')" ) );
$kpCss = (string) file_get_contents( "$ROOT/careers-industry-core/assets/relationships.css" );
check( 'knowledge tab: the styles are under cic-rel-kp__; the reading text sits in a white box at most 720px wide', false !== strpos( $kpCss, '.cic-rel-kp__page' ) && (bool) preg_match( '/\.cic-rel-kp__page[^{]*\{[^}]*max-width: 720px;[^}]*background: #fff;/', $kpCss ) && (bool) preg_match( '/@media[^{]*max-width: 782px\)\s*\{[^}]*\.cic-rel-kp__/s', $kpCss ) );
check( 'knowledge fold: the panel\'s Organization folds have knowledge right after notes, titled "Knowledge pages", open when it has any pages', false !== strpos( $rsJs, "org: ['log', 'tasks', 'touchpoints', 'saved', 'notes', 'knowledge', 'contacts', 'members', 'details']" ) && false !== strpos( $rsJs, "knowledge: 'Knowledge pages'" ) && false !== strpos( $rsJs, "if (fold === 'knowledge') return (d.knowledge || []).length > 0;" ) );
$kpFold = js_run( js_fn_src( $rsJs, 'relFoldSummary' ) . "\nconsole.log(JSON.stringify({ a: relFoldSummary('knowledge', { knowledge: [ {}, {}, {} ] }), b: relFoldSummary('knowledge', { knowledge: [] }), c: relFoldSummary('knowledge', {}) }));" );
check( 'knowledge fold: the closed summary is the count or "None yet"', '3' === ( $kpFold['a'] ?? '' ) && 'None yet' === ( $kpFold['b'] ?? '' ) && 'None yet' === ( $kpFold['c'] ?? '' ) );
check( 'knowledge fold: each row links its title to &tab=knowledge#kn-{id} with "{Kind}, updated {date} by {by}", or the empty line; then Add a page to &tab=knowledge&kp_org={id}', false !== strpos( $rsJs, "'admin.php?page=cic-relationships&tab=knowledge'" ) && false !== strpos( $rsJs, "[KP, '#kn-', k.id].join('')" ) && false !== strpos( $rsJs, "[KP, '&kp_org=', d.id].join('')" ) && false !== strpos( $rsJs, "[KPK[k.kind] || k.kind, ', updated ', relDate(k.at), ' by ', k.by].join('')" ) && false !== strpos( $rsJs, 'No knowledge pages about this Organization yet.' ) && false !== strpos( $rsJs, '>Add a page</a>' ) );

/* The one-time copy migration (1.55.0): saved wording that still equals an old default moves to the new one; anything edited by hand stays. */
$cmFile = "$theme/copy-migration.php";
foreach ( [ 'ci_copy_same', 'ci_copy_attrs', 'ci_copy_pairs', 'ci_copy_html', 'ci_copy_eyebrow', 'ci_copy_eyebrow_labels', 'ci_copy_step', 'ci_copy_migrate_blocks', 'ci_copy_migrate_option', 'ci_copy_should_run' ] as $cmFn ) lift( $cmFile, $cmFn );
$cmOld = [ [ 'n' => 'Start', 'h' => 'Crafting an <i>effective</i> resume', 'secs' => [], 'body' => [ '<p>Old start advice.</p>' ] ], [ 'n' => 'Introduce yourself', 'h' => 'Introducing <i>yourself</i>', 'secs' => [ 'header' ], 'body' => [ '<p>Old intro advice.</p>' ] ] ];
$cmNew = [ [ 'n' => 'Start', 'h' => 'Writing your resume', 'secs' => [], 'body' => [ '<p>New start advice.</p>' ] ], [ 'n' => 'Introduce yourself', 'h' => 'Your name and contact information', 'secs' => [ 'header' ], 'body' => [ '<p>New intro advice.</p>' ] ] ];
$cmMap = [
	'version' => 'test',
	'fields'  => [
		'Text section|Heading' => [ 'old' => 'A new <i>section</i>', 'new' => 'A new section', 'text' => [ [ 'Twenty-five characters ok', 'The new twenty-five characters', ], [ "Joey's design reviews are here", 'Design reviews are here now' ] ] ],
		'Buttons|Remove'       => [ 'old' => 'Remove', 'new' => 'Delete', 'text' => [ [ 'Remove', 'Delete' ] ] ],
		'Resume guide|Steps'   => [ 'old' => $cmOld, 'new' => $cmNew ],
	],
];
$cmSec  = fn( $t ) => '<!-- wp:ci/section ' . ci_copy_attrs( [ 's' => 'any.text', 't' => $t ] ) . ' /-->';
$cmStep = fn( $st ) => '<!-- wp:ci/guide-step ' . ci_copy_attrs( [ 'kind' => 'resume', 'step' => $st ] ) . ' /-->';
$cmPara = fn( $x ) => "<!-- wp:paragraph -->\n<p>$x</p>\n<!-- /wp:paragraph -->";
check( 'copy migration: block attributes are written as WordPress writes them (no <, >, & or -- in the comment)', str_replace( 'U', chr( 92 ) . 'u', '{"s":"aU003cbU003e U0026 U002dU002d U0022qU0022 ’"}' ) === ci_copy_attrs( [ 's' => 'a<b> & -- "q" ’' ] ) );
[ $cm1, $cmN1 ] = ci_copy_migrate_blocks( $cmSec( [ 'Text section|Heading' => 'A new <i>section</i>' ] ), $cmMap );
check( 'copy migration: a section field saved with the old default loses that key, so the new default shows', '<!-- wp:ci/section {"s":"any.text"} /-->' === $cm1 && 1 === $cmN1 );
[ $cm2, $cmN2 ] = ci_copy_migrate_blocks( $cmSec( [ 'Text section|Heading' => 'Joey’s <i>own</i> heading', 'Text section|Eyebrow' => 'Mine' ] ), $cmMap );
check( 'copy migration: a section field with Joey\'s own text keeps it', $cmSec( [ 'Text section|Heading' => 'Joey’s <i>own</i> heading', 'Text section|Eyebrow' => 'Mine' ] ) === $cm2 && 0 === $cmN2 );
[ $cm3 ] = ci_copy_migrate_blocks( $cmSec( [ 'Text section|Heading' => 'A new <i>section</i>', 'Text section|Eyebrow' => 'Mine' ] ), $cmMap );
check( 'copy migration: only the field equal to the old default goes; the section\'s other edits stay', $cmSec( [ 'Text section|Eyebrow' => 'Mine' ] ) === $cm3 );
$cmEdited = array_merge( $cmOld[1], [ 'h' => 'My own <i>intro</i>' ] );
[ $cm4, $cmN4 ] = ci_copy_migrate_blocks( "<!-- wp:ci/section {\"s\":\"resume.guide\"} -->\n" . $cmStep( $cmOld[0] ) . "\n" . $cmStep( $cmEdited ) . "\n<!-- /wp:ci/section -->", $cmMap );
check( 'copy migration: a guide step equal to the old step gets the new one', false !== strpos( $cm4, $cmStep( $cmNew[0] ) ) && false === strpos( $cm4, $cmStep( $cmOld[0] ) ) );
check( 'copy migration: in a guide step Joey edited, the fields still equal to the old step move and his own field stays', false !== strpos( $cm4, $cmStep( array_merge( $cmNew[1], [ 'h' => 'My own <i>intro</i>' ] ) ) ) && 2 === $cmN4 );
// a list whose length changes (2 steps become 3): steps without k are matched by their name, or by the tool's pairing
$cmNew3 = [ [ 'n' => 'Start', 'h' => 'Writing your resume', 'secs' => [], 'body' => [ '<p>New start advice.</p>' ] ], [ 'n' => 'Contact', 'h' => 'Your contact details', 'secs' => [], 'body' => [ '<p>Added step.</p>' ] ], $cmNew[1] ];
$cmMap3 = [ 'version' => 'test', 'fields' => [ 'Resume guide|Steps' => [ 'old' => $cmOld, 'new' => $cmNew3 ] ] ];
[ $cm3a, $cmN3a ] = ci_copy_migrate_blocks( $cmStep( $cmOld[0] ) . "\n" . $cmStep( $cmOld[1] ), $cmMap3 );
check( 'copy migration: when a step is added (2 steps become 3), each untouched step still moves, matched by its name', $cmStep( $cmNew3[0] ) . "\n" . $cmStep( $cmNew[1] ) === $cm3a && 2 === $cmN3a );
$cmMap3['fields']['Resume guide|Steps']['steps'] = [ 0, null ];
[ $cm3b, $cmN3b ] = ci_copy_migrate_blocks( $cmStep( $cmOld[0] ) . "\n" . $cmStep( $cmOld[1] ), $cmMap3 );
check( 'copy migration: the map\'s steps pairing decides (null: a step removed on purpose stays as it is)', $cmStep( $cmNew3[0] ) . "\n" . $cmStep( $cmOld[1] ) === $cm3b && 1 === $cmN3b );
$cmRen = [ array_merge( $cmNew3[0], [ 'n' => 'Begin' ] ), $cmNew3[1], $cmNew[1] ];
[ , $cmN3c ] = ci_copy_migrate_blocks( $cmStep( $cmOld[0] ), [ 'version' => 'test', 'fields' => [ 'Resume guide|Steps' => [ 'old' => $cmOld, 'new' => $cmRen, 'steps' => [ 0, 2 ] ] ] ] );
check( 'copy migration: with the pairing, a renamed step in a longer list still moves', 1 === $cmN3c );
[ $cm3d, $cmN3d ] = ci_copy_migrate_blocks( '<!-- wp:ci/guide-step ' . ci_copy_attrs( [ 'step' => $cmOld[0] ] ) . ' /-->', [ 'version' => 'test', 'fields' => [ 'Portfolio guide|Steps' => [ 'old' => [ $cmOld[0] ], 'new' => [ array_merge( $cmNew[0], [ 'body' => [ '<p>Portfolio advice.</p>' ] ] ) ] ], 'Resume guide|Steps' => [ 'old' => $cmOld, 'new' => $cmNew ] ] ] );
check( 'copy migration: a guide step saved without kind is a resume step (the attribute\'s default, which the editor leaves out), so only the resume guide\'s lists are searched', $cmStep( $cmNew[0] ) === str_replace( '{"step"', '{"kind":"resume","step"', $cm3d ) && 1 === $cmN3d );
$cmTool = (string) file_get_contents( "$ROOT/tools/copy-migration.js" );
check( 'copy migration: the tool pairs steps without k and stops when an old step has no new one it can name', false !== strpos( $cmTool, 'STEP_MATCH' ) && false !== strpos( $cmTool, 'process.exit(1)' ) && false !== strpos( $cmTool, 'has no matching new step' ) );
[ $cm5, $cmN5 ] = ci_copy_migrate_blocks( $cmPara( 'Before. Twenty-five characters ok. After.' ), $cmMap );
check( 'copy migration: a core paragraph holding a 25-character old string gets the new one', $cmPara( 'Before. The new twenty-five characters. After.' ) === $cm5 && 1 === $cmN5 );
[ $cm6, $cmN6 ] = ci_copy_migrate_blocks( $cmPara( 'Remove the old page.' ), $cmMap );
check( 'copy migration: a core paragraph holding a 6-character old string ("Remove") is unchanged', $cmPara( 'Remove the old page.' ) === $cm6 && 0 === $cmN6 );
[ $cm7 ] = ci_copy_migrate_blocks( $cmPara( 'Joey&#039;s design reviews are here' ) . "\n" . $cmPara( "Joey's design reviews are here" ), $cmMap );
check( 'copy migration: an old string is found as converted pages save it (escaped) and as typed', $cmPara( 'Design reviews are here now' ) . "\n" . $cmPara( 'Design reviews are here now' ) === $cm7 );
[ $cm8 ] = ci_copy_migrate_blocks( '<!-- wp:heading {"content":"Twenty-five characters ok"} -->' . "\n<h2>Hi</h2>\n<!-- /wp:heading -->", $cmMap );
check( 'copy migration: text in a block\'s attributes is left alone (only its HTML changes)', '<!-- wp:heading {"content":"Twenty-five characters ok"} -->' . "\n<h2>Hi</h2>\n<!-- /wp:heading -->" === $cm8 );
$cmAll = $cmSec( [ 'Text section|Heading' => 'A new <i>section</i>' ] ) . "\n\n" . "<!-- wp:ci/section {\"s\":\"resume.guide\"} -->\n" . $cmStep( $cmOld[0] ) . "\n<!-- /wp:ci/section -->\n\n" . $cmPara( 'Twenty-five characters ok' );
[ $cmOnce, $cmNOnce ] = ci_copy_migrate_blocks( $cmAll, $cmMap );
[ $cmTwice, $cmNTwice ] = ci_copy_migrate_blocks( $cmOnce, $cmMap );
check( 'copy migration: running it twice changes nothing the second time', $cmNOnce === 3 && $cmTwice === $cmOnce && 0 === $cmNTwice );
$cmEye = fn( $x ) => "<!-- wp:paragraph {\"className\":\"is-style-eyebrow\"} -->\n<p class=\"is-style-eyebrow\">$x</p>\n<!-- /wp:paragraph -->";
[ $cmE1, $cmNE1 ] = ci_copy_migrate_blocks( $cmEye( '01 — For students' ) . "\n" . $cmEye( '2.3 — Resume' ), [ 'version' => 'test', 'fields' => [] ] );
check( 'copy migration: a converted eyebrow\'s em-dash after a section number ("01 — For students") becomes a middle dot', $cmEye( '01 · For students' ) . "\n" . $cmEye( '2.3 · Resume' ) === $cmE1 && 2 === $cmNE1 );
[ $cmE2, $cmNE2 ] = ci_copy_migrate_blocks( $cmEye( 'Illinois Design Expo — Exhibitors' ) . "\n" . $cmEye( 'Events — Illinois Design Expo' ), $cmMap );
check( 'copy migration: an Expo page\'s eyebrow ("Illinois Design Expo — Exhibitors") and the Expo pattern\'s ("Events — Illinois Design Expo") take the middle dot too', $cmEye( 'Illinois Design Expo · Exhibitors' ) . "\n" . $cmEye( 'Events · Illinois Design Expo' ) === $cmE2 && 2 === $cmNE2 );
$cmNotEye = $cmPara( '01 — For students' ) . "\n" . $cmEye( 'Spring — Chicago' ) . "\n" . $cmSec( [ 'Text section|Eyebrow' => '01 — Mine' ] );
[ $cmE3, $cmNE3 ] = ci_copy_migrate_blocks( $cmNotEye, $cmMap );
check( 'copy migration: an em-dash in a paragraph that isn\'t an eyebrow, after other words in an eyebrow, or in a section block is left alone', $cmNotEye === $cmE3 && 0 === $cmNE3 );
[ $cmE4, $cmNE4 ] = ci_copy_migrate_blocks( $cmE1 . "\n" . $cmE2, $cmMap );
check( 'copy migration: the eyebrow rule changes nothing the second time', $cmE1 . "\n" . $cmE2 === $cmE4 && 0 === $cmNE4 );
check( 'copy migration: core-block pairs are old => new, without short ones or a new string that holds its old one (it would grow on every run)', [ 'another twenty chars' => 'x' ] === ci_copy_pairs( [ 'fields' => [ 'A|B' => [ 'old' => 'a', 'new' => 'b', 'text' => [ [ 'twenty characters!!!', 'twenty characters!!! and more' ], [ 'Short', 'Brief' ] ] ], 'A|C' => [ 'old' => 'c', 'new' => 'd', 'text' => [ [ 'another twenty chars', 'x' ] ] ] ] ] ) );
check( 'copy migration: the ci_site_text option loses wording equal to its old default and keeps the rest', [ 'Text section|Eyebrow' => 'Mine', 'Buttons|Remove' => 'Take out' ] === ci_copy_migrate_option( [ 'Text section|Heading' => 'A new <i>section</i>', 'Text section|Eyebrow' => 'Mine', 'Buttons|Remove' => 'Take out', 'Resume guide|Steps' => $cmOld ], $cmMap ) );
check( 'copy migration: deep equality ignores the order of an object\'s keys, not of a list', ci_copy_same( [ 'a' => 1, 'b' => [ 2, 3 ] ], [ 'b' => [ 2, 3 ], 'a' => 1 ] ) && ! ci_copy_same( [ 2, 3 ], [ 3, 2 ] ) && ! ci_copy_same( '1', 1 ) );
$cmSrc = (string) file_get_contents( $cmFile );
$cmRun = fn_body( $cmFile, 'ci_copy_migrate_run' );
$cmFinal = [ 'version' => '2026-12', 'final' => true, 'fields' => [ 'A|B' => [ 'old' => 'a', 'new' => 'b' ] ] ];
check( 'copy migration: it runs for a final map with fields whose version the site hasn\'t run', ci_copy_should_run( $cmFinal, false ) && ci_copy_should_run( $cmFinal, '2026-11' ) );
check( 'copy migration: a map that isn\'t final (a later phase\'s partial map) never runs, so it can\'t mark the site migrated', ! ci_copy_should_run( array_merge( $cmFinal, [ 'final' => false ] ), false ) && ! ci_copy_should_run( array_diff_key( $cmFinal, [ 'final' => 1 ] ), false ) && ! ci_copy_should_run( array_merge( $cmFinal, [ 'final' => 'true' ] ), false ) );
check( 'copy migration: an empty map, one without a version, or one already run never runs', ! ci_copy_should_run( array_merge( $cmFinal, [ 'fields' => [] ] ), false ) && ! ci_copy_should_run( array_merge( $cmFinal, [ 'version' => '' ] ), false ) && ! ci_copy_should_run( $cmFinal, '2026-12' ) );
$cmHook = substr( $cmSrc, (int) strpos( $cmSrc, "add_action(\n\t'init'" ) );
check( 'copy migration: on init, a site already migrated (ci_copy_v equals CI_COPY_VERSION) returns before the map is read; otherwise ci_copy_should_run() decides, and ci_copy_v is set before the run', preg_match( "~^const CI_COPY_VERSION = '([^']+)';~m", $cmSrc, $cmVer ) && before( $cmHook, "get_option( 'ci_copy_v' )", 'ci_copy_map()' ) && false !== strpos( $cmHook, 'CI_COPY_VERSION === $done' ) && before( $cmHook, 'ci_copy_map()', 'ci_copy_should_run(' ) && before( $cmHook, 'ci_copy_should_run(', "update_option( 'ci_copy_v'" ) && before( $cmHook, "update_option( 'ci_copy_v'", 'ci_copy_migrate_run( $map )' ) );
check( 'copy migration: it saves every page (any status) with the kses filters off, and logs each changed page', false !== strpos( $cmRun, "'post_status' => 'any'" ) && before( $cmRun, 'kses_remove_filters()', 'wp_update_post(' ) && before( $cmRun, 'wp_update_post(', 'kses_init_filters()' ) && false !== strpos( $cmRun, "cic_log( 'copy_migrated'" ) && false !== strpos( $cmRun, 'ci_copy_migrate_option(' ) );
check( 'copy migration: functions.php loads it', false !== strpos( (string) file_get_contents( "$ROOT/careers-industry/functions.php" ), "require_once CI_THEME_DIR . 'inc/copy-migration.php';" ) );
$cmJson = json_decode( (string) @file_get_contents( "$theme/copy-migration.json" ), true );
check( 'copy migration: copy-migration.json is built (version 2026-12, the same as CI_COPY_VERSION) and says whether it is the final map', is_array( $cmJson ) && '2026-12' === ( $cmJson['version'] ?? '' ) && ( $cmVer[1] ?? '' ) === $cmJson['version'] && is_bool( $cmJson['final'] ?? null ) && is_array( $cmJson['fields'] ?? null ) );
$cmTiles = array_column( $cmJson['fields']['Community|Work together › Tiles']['text'] ?? [], 1, 0 );
check( 'copy migration: a list of tiles pairs old and new tiles by headline (t), not by place: the Community tiles were reordered, and each old tile\'s text goes to its own new tile', 'A student works with your team for a semester or a summer. We encourage paid internships. Students can also earn course credit for an internship. Contact Industry Relations to talk through what fits.' === ( $cmTiles['Students can earn course credit for internships with nonprofits and public organizations.'] ?? '' ) && 'Propose a community challenge for a studio course. Fall proposals due April 1, spring proposals due Nov. 1.' === ( $cmTiles['Propose a community challenge for a studio course. Fall proposals due April 1, spring proposals due November 1.'] ?? '' ) && 'Talk about hosting an intern' === ( $cmTiles['Internships for credit'] ?? '' ) && ! in_array( 'How studios work', $cmTiles, true ) );
check( 'copy migration: the tool pairs a list\'s items by their t when every item carries one and they are unique on both sides, else by place', false !== strpos( $cmTool, 'byHeadline' ) );
check( 'copy migration: the tool reads final from CI_COPY_FINAL in the PHP (it has no flag of its own) and writes it, and its --check compares CI_COPY_VERSION with the map\'s version', 1 === preg_match( '~^const CI_COPY_FINAL = (true|false);~m', $cmSrc ) && false === strpos( $cmTool, 'FINAL_MAP' ) && false !== strpos( $cmTool, 'CI_COPY_FINAL' ) && false !== strpos( $cmTool, 'final: FINAL' ) && false !== strpos( $cmTool, 'CI_COPY_VERSION' ) );
check( 'copy migration: on init, a site whose map is not final returns before the map is read (CI_COPY_FINAL is tested before ci_copy_map())', false !== strpos( $cmHook, '! CI_COPY_FINAL' ) && before( $cmHook, '! CI_COPY_FINAL', 'ci_copy_map()' ) );
check( 'copy migration: the map is final (CI_COPY_FINAL is true and the map says "final": true)', 1 === preg_match( '~^const CI_COPY_FINAL = true;~m', $cmSrc ) && true === ( $cmJson['final'] ?? null ) );
$cmBanner = $cmJson['fields']['Illinois Design Expo|Banner › Headline'] ?? [];
check( 'copy migration: a converted page\'s italic-free heading has a pair', is_string( $cmBanner['new'] ?? null ) && in_array( [ 'One day in Chicago. Every door.', $cmBanner['new'] ], (array) ( $cmBanner['text'] ?? [] ), true ) );
$cmPath = $cmJson['fields']['Home|The path, year by year › Heading'] ?? [];
check( 'copy migration: a heading with a line break has its flattened pair, as a converted page saves a plain field (<br> a space, tags removed)', is_string( $cmPath['new'] ?? null ) && in_array( [ 'The path, year by year.', $cmPath['new'] ], (array) ( $cmPath['text'] ?? [] ), true ) && false !== strpos( $cmTool, "'flattened pairs: '" ) );
// the tool's unitalic() and flatten() give what ci_text_unitalic() and ci_text_plain() save, for every old default string with a tag and no entity (flatten keeps entities as typed); a pair the PHP never saves would never move
$cmTags = [];
$cmOldFields = array_column( (array) ( json_decode( (string) file_get_contents( "$ROOT/tools/data/site-text-before-copy-2026-12.json" ), true )['fields'] ?? [] ), 'd', 'k' );
array_walk_recursive( $cmOldFields, function ( $s ) use ( &$cmTags ) {
	if ( is_string( $s ) && false !== strpos( $s, '<' ) && false === strpos( $s, '&' ) ) {
		$cmTags[] = $s;
	}
} );
$cmMirror = [];
foreach ( [ 'unitalic', 'flatten' ] as $cmFn ) {
	$cmMirror[ $cmFn ] = preg_match( '~^const ' . $cmFn . ' = \(s\) => .*;$~m', $cmTool, $cmM ) ? $cmM[0] : '';
}
$cmJsOut = ( '' !== $cmMirror['unitalic'] && '' !== $cmMirror['flatten'] ) ? js_run( $cmMirror['unitalic'] . "\n" . $cmMirror['flatten'] . "\nconst t = " . json_encode( $cmTags ) . ";\nprocess.stdout.write(JSON.stringify(t.map((s) => [unitalic(s), flatten(s)])));" ) : null;
check( 'copy migration: node ran the tool\'s unitalic() and flatten() on the old defaults\' tagged strings (node is needed for this check)', count( $cmTags ) > 10 && is_array( $cmJsOut ) && count( $cmJsOut ) === count( $cmTags ) );
$cmDrift = [];
foreach ( $cmTags as $cmI => $cmS ) {
	if ( ( $cmJsOut[ $cmI ][0] ?? null ) !== ci_text_unitalic( $cmS ) || ( $cmJsOut[ $cmI ][1] ?? null ) !== ci_text_plain( $cmS ) ) {
		$cmDrift[] = $cmS;
	}
}
check( 'copy migration: the tool\'s unitalic() matches ci_text_unitalic() and its flatten() matches ci_text_plain() on every tagged old default' . ( $cmDrift ? ' (differs on: ' . implode( ' | ', array_slice( $cmDrift, 0, 3 ) ) . ')' : '' ), is_array( $cmJsOut ) && [] === $cmDrift );
$cmSharedNew =[ $cmJson['fields']['Partner with us|Sponsored studios › Eyebrow (dates)']['new'] ?? null ];
foreach ( (array) ( $cmJson['fields']['Employers|Ways to hire › Tiles']['new'] ?? [] ) as $cmTile ) {
	if ( false !== strpos( (string) ( $cmTile['k'] ?? '' ), 'Proposals due' ) ) {
		$cmSharedNew[] = $cmTile['k'];
	}
}
$cmHasShared = false;
foreach ( $cmJson['fields'] ?? [] as $cmF ) {
	$cmHasShared = $cmHasShared || in_array( [ 'Proposals due Apr 1 / Nov 1', 'Proposals due Apr. 1 / Nov. 1' ], (array) ( $cmF['text'] ?? [] ), true );
}
check( 'copy migration: an old string two fields share moves when both fields move it to the same new text', [ 'Proposals due Apr. 1 / Nov. 1', 'Proposals due Apr. 1 / Nov. 1' ] === $cmSharedNew && $cmHasShared );
$cmLabels = ci_copy_eyebrow_labels( [ 'eyebrows' => [ 'Partners', 3 ] ], [ 'Employers|Page label › Group' => 'Friends & partners', 'Employers|Page label' => 'Not a group' ] );
check( 'copy migration: the eyebrow labels are the map\'s "eyebrows" and any "› Group" value saved in ci_site_text, nothing else', [ 'Partners', 'Friends & partners' ] === $cmLabels );
[ $cmE5, $cmNE5 ] = ci_copy_migrate_blocks( $cmEye( 'Partners — For employers' ) . "\n" . $cmEye( 'Friends &amp; partners — For employers' ) . "\n" . $cmEye( 'Mine — For employers' ), [ 'version' => 'test', 'eyebrows' => $cmLabels, 'fields' => [] ] );
check( 'copy migration: a converted Employers, Community or Alumni eyebrow ("Partners — For employers") takes the middle dot after its group label, as typed or escaped; an eyebrow starting with other words keeps its dash', $cmEye( 'Partners · For employers' ) . "\n" . $cmEye( 'Friends &amp; partners · For employers' ) . "\n" . $cmEye( 'Mine — For employers' ) === $cmE5 && 2 === $cmNE5 );
check( 'copy migration: the map lists "Partners" in "eyebrows" (the old default of the "› Group" keys)', [ 'Partners' ] === ( $cmJson['eyebrows'] ?? null ) );
$cmBad   = '<p class="is-style-eyebrow">01 — For students ' . chr( 255 ) . '</p>';
$cmNBad  = 0;
$cmEBad  = ci_copy_eyebrow( $cmBad, $cmNBad );
$cmNBad2 = 0;
$cmLimit = ini_get( 'pcre.backtrack_limit' );
ini_set( 'pcre.backtrack_limit', '1' ); // the pattern fails (preg_replace_callback() returns null)
$cmEBad2 = ci_copy_eyebrow( $cmBad, $cmNBad2 );
ini_set( 'pcre.backtrack_limit', (string) $cmLimit );
check( 'copy migration: the eyebrow rule never erases HTML: a piece with invalid UTF-8 still moves its dash, and when the pattern fails the piece comes back as it was, uncounted', '<p class="is-style-eyebrow">01 · For students ' . chr( 255 ) . '</p>' === $cmEBad && 1 === $cmNBad && $cmBad === $cmEBad2 && 0 === $cmNBad2 );
$cmMeet = false;
foreach ( $cmJson['fields'] ?? [] as $cmF ) {
	foreach ( (array) ( $cmF['text'] ?? [] ) as $cmP ) {
		$cmMeet = $cmMeet || 'Meet Illinois designers' === ( $cmP[0] ?? null );
	}
}
check( 'copy migration: the map holds no pair whose old string is "Meet Illinois designers" (the For partners page\'s own intro, inc/pages.php, starts with it), and the tool skips an old string the theme writes into pages itself', ! $cmMeet && false !== strpos( $cmTool, 'inTheme(a)' ) && false !== strpos( $cmTool, "'careers-industry/inc/pages.php'" ) );
$cmPairs   = ci_copy_pairs( (array) $cmJson );
$cmAllRun  = true;
$cmPairN   = 0;
foreach ( $cmJson['fields'] ?? [] as $cmF ) {
	foreach ( (array) ( $cmF['text'] ?? [] ) as $cmP ) {
		$cmPairN++;
		$cmAllRun = $cmAllRun && is_array( $cmP ) && isset( $cmP[0], $cmP[1] ) && ( $cmPairs[ $cmP[0] ] ?? null ) === $cmP[1];
	}
}
check( 'copy migration: every text pair runs', $cmPairN > 0 && $cmAllRun );

/* The voice check: wording defaults that break docs/voice.md fail, except the ones dev/voice-baseline.json lists (each task that fixes one removes it there). */
require_once __DIR__ . '/voice.php';
foreach ( [
	'accent'  => [ 'A|Heading', 'Get <i>feedback</i>' ],
	'staff'   => [ 'A|Intro', 'Contact Careers staff.' ],
	'time'    => [ 'A|When', '10 am – 3 pm' ],
	'thanks'  => [ 'A|Note', 'Thanks: done' ],
	'caps'    => [ 'A|Label', 'PROGRAM' ],
	'phone'   => [ 'A|Call', 'Phone (123) 456-7890' ],
	'tick'    => [ 'A|Help', 'Tick the box' ],
	'tba'     => [ 'A|Date', 'Date [TBA].' ],
	'emdash'  => [ 'A|Dash', 'One — two' ],
	'dorm'    => [ 'A|Housing', 'Live in the dorms' ],
] as $vr => [ $vk, $vd ] ) {
	check( "voice: $vr is found", [ $vk => [ $vr ] ] === ci_voice_problems( [ [ 'k' => $vk, 'd' => $vd ] ] ) );
}
check( 'voice: an acronym in a longer default is fine', [] === ci_voice_problems( [ [ 'k' => 'A|Body', 'd' => 'IDSA members' ] ] ) );
check( 'voice: italics are fine outside headings', [] === ci_voice_problems( [ [ 'k' => 'A|Body', 'd' => 'Get <i>feedback</i>' ] ] ) );
check( 'voice: a guide step\'s h may not use italics', [ 'Guide|Steps' => [ 'accent' ] ] === ci_voice_problems( [ [ 'k' => 'Guide|Steps', 'd' => [ [ 'n' => 'Start', 'h' => 'An <i>effective</i> start', 'body' => [ '<p>Fine</p>' ] ] ] ] ] ) );
check( 'voice: an Event page\'s Get involved heading (hostH) may not use italics', [ 'Event pages|Workshops' => [ 'accent' ] ] === ci_voice_problems( [ [ 'k' => 'Event pages|Workshops', 'd' => [ 'title' => 'Workshops', 'hostH' => 'Teach a <i>workshop</i>', 'lede' => 'Fine' ] ] ] ) );
check( 'voice: a portfolio example\'s stage title (a stage\'s third item) may not use italics', [ 'Portfolio guide|Branding example' => [ 'accent' ] ] === ci_voice_problems( [ [ 'k' => 'Portfolio guide|Branding example', 'd' => [ 'intro' => 'Fine', 'stages' => [ [ 'brief', 'The brief', 'Start with the <i>brief</i>', [ 'Fine' ] ] ] ] ] ] ) );
check( 'voice: italics elsewhere in those defaults are fine (only hostH and the stage titles are headings)', [] === ci_voice_problems( [ [ 'k' => 'Event pages|Workshops', 'd' => [ 'hostH' => 'Teach a workshop', 'lede' => 'A <i>hands-on</i> session' ] ], [ 'k' => 'Portfolio guide|Branding example', 'd' => [ 'intro' => 'A <i>graphic</i> designer', 'stages' => [ [ 'brief', 'The <i>brief</i>', 'Start with the brief', [ 'Use <i>one</i> page' ] ] ] ] ], [ 'k' => 'Other|Thing', 'd' => [ 'stages' => [ [ 'a', 'b', 'Not <i>a</i> heading' ] ] ] ] ] ) );
check( 'voice: nested text is read', [ 'A|List' => [ 'tick' ] ] === ci_voice_problems( [ [ 'k' => 'A|List', 'd' => [ 'x' => [ 'fine', 'Tick it' ] ] ] ] ) );
check( 'voice: a clean default has no problems', [] === ci_voice_problems( [ [ 'k' => 'A|Body', 'd' => 'Ask Industry Relations at 10 a.m.' ] ] ) );
$vf = json_decode( (string) file_get_contents( "$theme/site-text.json" ), true )['fields'];
$vb = json_decode( (string) file_get_contents( __DIR__ . '/voice-baseline.json' ), true ) ?: [];
$vp = ci_voice_problems( $vf );
foreach ( $vp as $vk => $vrs ) foreach ( $vrs as $vr ) check( "new voice problem: $vk $vr", in_array( $vk, $vb[ $vr ] ?? [], true ) );
foreach ( $vb as $vr => $vks ) foreach ( $vks as $vk ) check( "fixed, remove from dev/voice-baseline.json: $vk $vr", in_array( $vr, $vp[ $vk ] ?? [], true ) );
check( 'voice baseline: dev/voice-baseline.json lists nothing (every rule\'s list is empty)', [] === array_merge( [], ...array_values( array_map( 'array_values', $vb ) ) ) );

/* Copy expectations: each page's copy revision pins the defaults it applies, read from site-text.json by key and path. */
function ci_copy_expect_at( $d, array $path ) {
	foreach ( $path as $step ) {
		if ( ! is_array( $d ) || ! array_key_exists( $step, $d ) ) return null;
		$d = $d[ $step ];
	}
	return $d;
}
check( 'copy expect: a path reads into lists and objects', 'b' === ci_copy_expect_at( [ [ 'x' => 'a' ], [ 'x' => 'b' ] ], [ 1, 'x' ] ) && null === ci_copy_expect_at( [ 'a' ], [ 3 ] ) );
$ci_copy_def    = array_column( $vf, 'd', 'k' );
$ci_copy_expect = function ( string $page, array $rows ) use ( $ci_copy_def ) {
	foreach ( $rows as [ $key, $path, $want ] ) {
		check( "copy $page: {$key}[" . implode( ',', $path ) . ']', array_key_exists( $key, $ci_copy_def ) && $want === ci_copy_expect_at( $ci_copy_def[ $key ], $path ) );
	}
};
$ci_copy_expect( 'home', [
	[ 'Home|Hero › Headline, line 1', [], 'Your design' ],
	[ 'Home|Hero › Headline, line 2', [], 'career,' ],
	[ 'Home|Hero › Headline, line 3', [], 'step by step.' ],
	[ 'Home|Hero › Intro', [], 'Guides, advising and events to help Industrial Design and Graphic Design students find internships and jobs. Employers, community partners and alumni can work with students here too.' ],
	[ 'Home|Hero › Finder placeholder', [], 'Try “internship credit” or “portfolio”' ],
	[ 'Home|This week › Calendar tile when empty', [], 'No events scheduled yet.' ],
	[ 'Home|This week › Calendar tile when empty, detail', [], 'Workshops, portfolio reviews and fairs are added through the year.' ],
	[ 'Home|This week › Expo tile text', [], 'A daytime employer fair and an evening reception. Date to be announced.' ],
	[ 'Home|This week › Expo tile link', [], 'About the Expo' ],
	[ 'Home|The path, year by year › Heading', [], 'Your path, year by year' ],
	[ 'Home|The path, year by year › Years', [ 0, 1 ], 'Explore.' ],
	[ 'Home|The path, year by year › Years', [ 0, 2 ], 'Book a career advising appointment to talk through your interests. See what designers do day to day on Pathways, and go to a guest speaker talk.' ],
	[ 'Home|The path, year by year › Years', [ 1, 1 ], 'Build your portfolio.' ],
	[ 'Home|The path, year by year › Years', [ 1, 2 ], 'Use the portfolio and resume guides for your program, then get feedback at a portfolio review with faculty and working designers.' ],
	[ 'Home|The path, year by year › Years', [ 2, 1 ], 'Get an internship.' ],
	[ 'Home|The path, year by year › Years', [ 2, 2 ], 'Find one on the job board, and earn up to 4 credit hours for it with a faculty supervisor.' ],
	[ 'Home|The path, year by year › Years', [ 3, 1 ], 'Meet employers.' ],
	[ 'Home|The path, year by year › Years', [ 3, 2 ], 'Go to the FAA Spring Career & Internship Fair and the Illinois Design Expo in Chicago, and check the job board, updated every weekday.' ],
	[ 'Home|The path, year by year › Years', [ 4, 1 ], 'Stay involved.' ],
	[ 'Home|The path, year by year › Years', [ 4, 2 ], 'Send us an update, review portfolios, speak on a panel, mentor students or hire new graduates.' ],
	[ 'Home|The path, year by year › Years', [ 4, 3 ], 'Ways to help' ],
	[ 'Home|The path, year by year › Years', [ 4, 4 ], 'alumni' ],
	[ 'Home|For partners › Heading', [], 'Ways to work with our students' ],
	[ 'Home|Dates › Heading', [], 'Upcoming dates' ],
	[ 'Home|Dates › When there are no dates', [], 'No dates scheduled yet. New ones are added through the year.' ],
	[ 'Home|Start here › Heading', [], 'Where to start' ],
	[ 'Home|Start here › Button 3', [], 'Contact Industry Relations' ],
	[ 'Quick find|Suggestions on the home page', [ 4 ], [ 'Book a one-on-one portfolio review', 'advising', 'Student' ] ],
	[ 'Quick find|Suggestions on the home page', [ 18 ], [ 'Find a portfolio review night', 'reviews', 'Student' ] ],
	[ 'Quick find|Suggestions on the home page', [ 6 ], [ 'Improve my resume', 'resume', 'Student' ] ],
	[ 'Quick find|Suggestions on the home page', [ 3 ], [ 'Prepare for a career fair', 'events', 'Student' ] ],
	[ 'Quick find|Suggestions on the home page', [ 14 ], [ 'Learn about the Illinois Design Expo', 'expo', 'Anyone' ] ],
	[ 'Quick find|Suggestions on the home page', [ 9 ], [ 'Post a role', 'contact', 'Partner', 'Recruiting' ] ],
	[ 'Quick find|Suggestions on the home page', [ 20 ], [ 'Host an intern at a nonprofit', 'community', 'Partner' ] ],
	[ 'Quick find|Suggestions on the home page', [ 21 ], [ 'Send an alumni update', 'alumni', 'Alumni' ] ],
	[ 'Quick find|Suggestions on the home page', [ 22 ], [ 'Contact Industry Relations', 'contact', 'Anyone' ] ],
] );
$ci_copy_expect( 'jobs', [
	[ 'Open roles|Intro', [], 'Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students, including UI/UX and digital product roles, in the US and abroad. The list is updated every weekday morning. Each listing links to the employer’s posting or the job board it came from.' ],
	[ 'Open roles|Intro, second paragraph', [], 'Entry-level design roles are competitive. Apply widely, and search for every version of the title you want.' ],
	[ 'Open roles|Filters › Program', [], 'Program' ],
	[ 'Open roles|Filters › Type', [], 'Type' ],
	[ 'Open roles|Filters › Where', [], 'Location' ],
	[ 'Open roles|Filters › Search', [], 'Search' ],
	[ 'Open roles|Disclaimer', [], 'Listings come from an automated search and can close without notice. Check dates, pay and eligibility on the employer’s site. International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position. For roles outside the US, also check visa requirements with the employer.' ],
	[ 'Open roles|No saved roles › Text', [], 'Select the bookmark on any role to save it here.' ],
	[ 'Open roles|No matches › Heading', [], 'No roles match these filters.' ],
	[ 'Open roles|Job details › Internship credit note', [], 'This internship may count for course credit, up to 4 credit hours. Submit your proposal before you start. See <a href="#credit">Internships for Credit</a>.' ],
] );

$ci_copy_expect( 'credit', [
	[ 'Internship credit|Intro', [], 'Earn course credit for work with an outside partner or sponsor, such as an internship, commission, fellowship or exhibition. Faculty in your program decide whether an activity qualifies.' ],
	[ 'Internship credit|At a glance › Heading', [], 'Requirements at a glance' ],
	[ 'Internship credit|At a glance › Facts', [ 4, 'd' ], 'Graded Satisfactory or Unsatisfactory (S/U) only, not a letter grade.' ],
	[ 'Internship credit|What can count', [ 5 ], 'Exhibitions and expositions' ],
	[ 'Internship credit|How to apply › Steps', [ 5 ], [ 'Finish and report', 'Before the next semester starts, your faculty supervisor files a short report based on your partner’s evaluation.' ] ],
	[ 'Internship credit|Questions', [ 6 ], [ 'I’m an international student. What do I need to know?', 'Check your work authorization (CPT or OPT) with Illinois International before you accept a position.' ] ],
	[ 'Internship credit|Can I apply? › Result: yes, button', [], 'Book career advising' ],
	[ 'Internship credit|Can I apply? › Result: not yet, help', [], 'Not sure? Your academic advisor can check your record with you.' ],
	[ 'Internship credit|Can I apply? › Heading', [], 'Can I apply?' ],
	[ 'Internship credit|How to apply › Heading', [], 'How to apply' ],
	[ 'Internship credit|What can count › Heading', [], 'What can count' ],
] );
$ci_copy_expect( 'portfolio-resume-advising', [
	[ 'Portfolio|Intro', [], 'Build your portfolio one project at a time, with examples for your program, then get feedback at a portfolio review.' ],
	[ 'Portfolio|Page by page › Heading', [], 'Your portfolio, page by page' ],
	[ 'Portfolio|Student portfolios › Heading', [], 'Student portfolios' ],
	[ 'Portfolio|Student portfolios › Intro', [], 'Portfolios from recent graduates, shared with their permission. Filter by major, then open one to see how each designer presents their process.' ],
	[ 'Portfolio|Get feedback › Heading', [], 'Get feedback' ],
	[ 'Portfolio|Get feedback › Promo heading', [], 'Get feedback on your portfolio' ],
	[ 'Portfolio|Get feedback › Promo text', [], 'Bring your portfolio to a portfolio review night with faculty and visiting designers, or book a 30-minute one-on-one review.' ],
	[ 'Portfolio|Get feedback › Resume note', [], 'Employers read your resume and portfolio together.' ],
	[ 'Resume|Intro', [], 'Build your design resume one section at a time with the workshop template, then get feedback on it.' ],
	[ 'Resume|Section by section › Heading', [], 'Your resume, section by section' ],
	[ 'Resume|Section by section › Intro', [], 'Pick your program, then scroll through each section of the workshop template. The example fills in as you go.' ],
	[ 'Resume|Get feedback › Heading', [], 'Get feedback' ],
	[ 'Resume|Get feedback › Promo heading', [], 'Get feedback on your resume' ],
	[ 'Resume|Get feedback › Promo text', [], 'Bring your resume and portfolio to a portfolio review night, or book a 30-minute career advising appointment.' ],
	[ 'Resume|Get feedback › Portfolio note', [], 'Your resume should link to your portfolio.' ],
	[ 'Career advising|Intro', [], 'Book a one-on-one appointment with Joey Hartz in Industry Relations & Careers to talk about your resume, portfolio, internship credit, job search or an offer.' ],
	[ 'Career advising|Step 1 › Heading', [], 'Pick a time' ],
	[ 'Career advising|Step 2 › Heading', [], 'Tell us about you' ],
	[ 'Career advising|For faculty › Label', [], 'For faculty' ],
	[ 'Career advising|For faculty › Text', [], 'Send students here to book a one-on-one appointment. To reach Industry Relations yourself, email jhartz4@illinois.edu.' ],
	[ 'Career advising|For partners › Label', [], 'For partners and alumni' ],
	[ 'Career advising|For partners › Text', [], 'Employers, community partners and alumni can book a meeting with Industry Relations instead.' ],
	[ 'Career advising|Request sent › Heading', [], 'Request sent' ],
	[ 'Career advising|Request sent › What happens next', [], 'You’ll get a calendar invite at your illinois.edu email when it’s confirmed, usually within one business day.' ],
	[ 'Career advising|Form › Notes hint', [], 'Add links to your portfolio or resume if you’d like feedback on them.' ],
	[ 'Career advising|Form › Note under the button', [], 'We’ll hold this time for you. You’ll get an email now, and a calendar invite once it’s confirmed.' ],
	[ 'Career advising|Times unavailable › Text', [], 'Open times couldn’t load. You can still book on Microsoft Bookings.' ],
	[ 'Career advising|Step 1 › No open times', [], 'No open times in the next {days} days. Check back in a few days, or try Microsoft Bookings.' ],
] );
$ci_copy_expect( 'pathways', [
	[ 'Pathways|Page label', [], 'For students, families and employers' ],
	[ 'Pathways|Intro', [], 'Roles and industries that Graphic Design and Industrial Design graduates work in. Entry-level design roles are competitive. Apply widely, and search for every version of the title you want.' ],
	[ 'Pathways|How titles grow › Eyebrow', [], 'How job titles change as you advance' ],
	[ 'Pathways|Interests › Nothing ticked yet', [], 'Select the roles and industries you’re interested in.' ],
	[ 'Pathways|Industries › Text after the program name', [], ' graduates work in many industries, including:' ],
	[ 'Pathways|Buttons › Students', [], 'Browse open roles' ],
	[ 'Pathways|Buttons › Advising', [], 'Book career advising' ],
	[ 'Pathways|Buttons › Employers', [], 'Recruit Illinois design students' ],
	[ 'Pathways|Considering Illinois design? › Heading', [], 'Considering Illinois design?' ],
	[ 'Pathways|Considering Illinois design? › Text', [], 'Industrial Design and Graphic Design students at Illinois work on sponsored studio projects, meet employers at the Illinois Design Expo in Chicago, and get career advising from their first year.' ],
	[ 'Pathways|Considering Illinois design? › Button', [], 'Visit School of Art &amp; Design admissions' ],
	[ 'Pathways|Considering Illinois design? › Button link', [], 'https://art.illinois.edu/' ],
] );
$ci_copy_expect( 'resume-guide', [
	[ 'Resume guide|Steps', [ 0, 'h' ], 'Writing your resume' ],
	[ 'Resume guide|Steps', [ 0, 'lead' ], 'A one-page summary of your experience that leads a reader to your portfolio.' ],
	[ 'Resume guide|Steps', [ 0, 'body', 0 ], '<p>A design resume works alongside your portfolio. Its main job is to get a reader to open your portfolio. Entry-level design roles are competitive, so tailor a version to each posting.</p>' ],
	[ 'Resume guide|Steps', [ 0, 'body', 1 ], '<p>Keep the layout clean and single-column, so applicant tracking systems and busy reviewers can read it. Show your craft through typography and spacing instead of graphics.</p>' ],
	[ 'Resume guide|Steps', [ 1, 'h' ], 'Your name and contact information' ],
	[ 'Resume guide|Steps', [ 1, 'body', 0 ], '<p>Start with your name and contact information: portfolio, phone number, email and LinkedIn.</p>' ],
	[ 'Resume guide|Steps', [ 1, 'body', 2 ], '<p>Use a professional email, like your illinois.edu address. Leave out personal details (home address, age, gender, race, ethnicity, photo) and a personal statement.</p>' ],
	[ 'Resume guide|Steps', [ 2, 'h' ], 'Education &amp; certifications' ],
	[ 'Resume guide|Steps', [ 2, 'body', 0 ], '<p>Make the university, degree and graduation date the easiest things to find.[degrees: List your current degree first, then earlier ones.]</p>' ],
	[ 'Resume guide|Steps', [ 3, 'h' ], 'Professional experience' ],
	[ 'Resume guide|Steps', [ 3, 'body', 0 ], '<p>Make your role, the company, the dates and what you did easy to tell apart. <b>Tailor this section</b> to each role you apply for.</p>' ],
	[ 'Resume guide|Steps', [ 4, 'h' ], 'Show your impact' ],
	[ 'Resume guide|Steps', [ 5, 'h' ], 'Projects &amp; research' ],
	[ 'Resume guide|Steps', [ 6, 'h' ], 'Awards' ],
	[ 'Resume guide|Steps', [ 6, 'body', 0 ], '<p>List design awards and college academic awards. For {label}, that could be {awardsTip}.</p>' ],
	[ 'Resume guide|Steps', [ 6, 'body', 1 ], '<p>Shortlisted, finalist and “selected for” all count. Leave out awards from before college. A short list is fine.</p>' ],
	[ 'Resume guide|Steps', [ 7, 'h' ], 'Skills' ],
	[ 'Resume guide|Steps', [ 7, 'body', 0 ], '<p>Your skills are the keywords that applicant tracking systems (ATS) search for, and they show a reader what you can do. Group them by category, with both hard and soft skills: {skillsTip}.</p>' ],
	[ 'Resume guide|Steps', [ 7, 'body', 2 ], '<p><b>Don’t rate your skills.</b> Skill bars and star ratings take up space and don’t tell the reader what you can do.</p>' ],
	[ 'Resume guide|Steps', [ 8, 'n' ], 'Leadership & volunteer' ],
	[ 'Resume guide|Steps', [ 8, 'h' ], 'Leadership and volunteer work' ],
	[ 'Resume guide|Steps', [ 8, 'body', 0 ], '<p>Leadership and volunteer roles show how you work with others and what you’ve learned outside class.</p>' ],
	[ 'Resume guide|Steps', [ 9, 'h' ], 'Get feedback' ],
	[ 'Resume guide|Steps', [ 9, 'body', 2 ], '<p>Want feedback? Bring it to a portfolio review, or book a career advising appointment.</p>' ],
	[ 'Resume guide|Example resume › Phone', [], '123-456-7890' ],
	[ 'Resume guide|Industrial Design example', [ 'ex', 1, 1, 0, 1 ], 'Designed and manufactured a modular desk caddy for residence hall rooms' ],
	[ 'Resume guide|Industrial Design example', [ 'ex', 2, 1, 0, 1 ], 'Designed and manufactured a modular desk caddy for residence hall rooms' ],
	[ 'Resume guide|Graphic Design example', [ 'ex', 2, 1, 4, 1 ], 'by surveying 60 shoppers, testing 3 label systems and building print-ready dielines the client uses in-house' ],
] );
// the rewrite keeps every {token} and [pdf: …]-style block of the old steps, apart from {contactEmail} (Ruling 3); no step is renamed and the migration pairs them in order
$rgTok    = function ( $steps ) {
	preg_match_all( '/\{[A-Za-z]+\}|\[(?:pdf|web|degrees|exhibitions): [^\]]*\]/', (string) json_encode( $steps, JSON_UNESCAPED_UNICODE ), $m );
	$t = array_values( array_unique( array_diff( $m[0], [ '{contactEmail}' ] ) ) );
	sort( $t );
	return $t;
};
$rgOld    = array_column( json_decode( (string) file_get_contents( "$ROOT/tools/data/site-text-before-copy-2026-12.json" ), true )['fields'], 'd', 'k' )['Resume guide|Steps'] ?? [];
$rgNew    = $ci_copy_def['Resume guide|Steps'] ?? [];
check( 'copy resume-guide: the new steps keep the old steps\' {tokens} and bracket blocks, apart from {contactEmail}', $rgOld && $rgTok( $rgOld ) === $rgTok( $rgNew ) );
check( 'copy resume-guide: no step is renamed, and copy-migration.json pairs the steps in order', array_column( $rgOld, 'n' ) === array_column( $rgNew, 'n' ) && range( 0, count( $rgOld ) - 1 ) === ( $cmJson['fields']['Resume guide|Steps']['steps'] ?? null ) );
check( 'copy resume-guide: a new guide step\'s default heading is "A new step", with no italics', 1 === preg_match( "/const CI_STEP_DEFAULT = \\[\\s*'n'    => 'New step',\\s*'h'    => 'A new step',/", (string) file_get_contents( "$theme/sections.php" ) ) );
// the editors' JS copies of the new step (editor.js: the resume guide's add button and block default; guide-editor.js: the portfolio guide's) match CI_STEP_DEFAULT's label and heading, and editor.js's its first line (retro of #68)
$stepJs = function ( $file ) use ( $ROOT ) {
	preg_match_all( "/\\bn: 'New step', h: '([^']*)', body: \\['([^']*)'\\]/", (string) file_get_contents( "$ROOT/careers-industry/assets/js/$file" ), $m, PREG_SET_ORDER );
	return $m;
};
preg_match( "/const CI_STEP_DEFAULT = \\[\\s*'n'    => '([^']*)',\\s*'h'    => '([^']*)',\\s*'body' => \\[ '([^']*)' \\],/", (string) file_get_contents( "$theme/sections.php" ), $stepPhp );
$stepEd = $stepJs( 'editor.js' );
$stepGe = $stepJs( 'guide-editor.js' );
check( 'copy resume-guide: editor.js and guide-editor.js add a new step with CI_STEP_DEFAULT\'s label and heading', 4 === count( $stepPhp ) && 'New step' === $stepPhp[1] && 2 === count( $stepEd ) && 1 === count( $stepGe ) && [ $stepPhp[2] ] === array_values( array_unique( array_column( array_merge( $stepEd, $stepGe ), 1 ) ) ) && [ $stepPhp[3] ] === array_values( array_unique( array_column( $stepEd, 2 ) ) ) );
$ci_copy_expect( 'portfolio-guide', [
	[ 'Portfolio guide|Opening steps', [ 0, 'h' ], 'Building your portfolio' ],
	[ 'Portfolio guide|Opening steps', [ 0, 'body', 0 ], '<p>Your resume gets someone to open your portfolio, and your portfolio is what gets you an interview. Reviewers want to see your best work and the process behind it.</p>' ],
	[ 'Portfolio guide|Opening steps', [ 1, 'h' ], 'Website or PDF' ],
	[ 'Portfolio guide|Opening steps', [ 2, 'h' ], 'Choose your best work' ],
	[ 'Portfolio guide|Opening steps', [ 2, 'body', 0 ], '<p>Show {count}. A few detailed projects tell a reviewer more than many short ones.</p>' ],
	[ 'Portfolio guide|Opening steps', [ 3, 'h' ], 'Open each project with a summary' ],
	[ 'Portfolio guide|Closing steps', [ 0, 'h' ], 'Show the outcome' ],
	[ 'Portfolio guide|Closing steps', [ 1, 'h' ], 'Introduce yourself' ],
	[ 'Portfolio guide|Closing steps', [ 2, 'h' ], 'Get it ready to send' ],
	[ 'Portfolio guide|Closing steps', [ 2, 'body', 2 ], '<p>Want feedback? Bring it to a portfolio review, or book a career advising appointment.</p>' ],
	[ 'Portfolio guide|Example pages › Closing heading', [], 'Thank you' ],
	[ 'Portfolio guide|Example pages › Closing contact', [], 'See more at <b>yourname.com</b><br>yourname@illinois.edu<br>123-456-7890' ],
	[ 'Portfolio guide|Product Design example', [ 'sum' ], 'A modular desk caddy for small residence hall desks, designed, manufactured and sold by a four-person studio team in one semester.' ],
	[ 'Portfolio guide|Product Design example', [ 'stages', 0, 4, 'blocks', 0, 'text' ], 'Residence hall desks are small, and everything lands on them: laptop, chargers, keys, pens and snacks.' ],
	[ 'Portfolio guide|Product Design example', [ 'stages', 5, 4, 'blocks', 1, 'items', 0, 1 ], 'In context: a residence hall desk' ],
	[ 'Portfolio guide|Branding example', [ 'meta', 2, 1 ], 'Local bakery, 6 employees' ],
	[ 'Portfolio guide|Branding example', [ 'stages', 6, 4, 'blocks', 0, 'list', 1 ], 'Set up label templates the bakery prints in-house' ],
	[ 'Portfolio guide|UI/UX example', [ 'reflect' ], 'Next: test with dining hall workers, who update the menus.' ],
	[ 'Portfolio guide|Service Design example', [ 'meta', 2, 1 ], '2 classmates, facilities team' ],
	[ 'Portfolio guide|Service Design example', [ 'stages', 0, 4, 'blocks', 0, 'text' ], 'Bikes blocked ramps and doorways at three buildings, putting wheelchair users and delivery workers at risk.' ],
	[ 'Portfolio guide|Service Design example', [ 'stages', 1, 4, 'blocks', 0, 'list', 0 ], 'Riders, facilities workers, disability services and delivery drivers' ],
	[ 'Portfolio guide|Service Design example', [ 'stages', 2, 4, 'blocks', 0, 'items', 2, 1 ], 'Interviews with facilities workers' ],
	[ 'Portfolio guide|Service Design example', [ 'stages', 2, 4, 'blocks', 1, 'list', 0 ], 'Interviewed 18 riders and 6 facilities workers' ],
] );
$ci_copy_expect( 'events', [
	[ 'Fairs & events|Intro', [], 'Career fairs, the Illinois Design Expo in Chicago, workshops, guest speakers, exhibitions, portfolio reviews and field trips.' ],
	[ 'Fairs & events|The spring fair › Heading', [], 'Spring career fair' ],
	[ 'Fairs & events|The spring fair › Time and place', [], '10 a.m. to 3 p.m. · Illini Union, Rooms A–C · Open to all College of Fine & Applied Arts students' ],
	[ 'Fairs & events|The spring fair › Student checklist', [ 0, 0 ], 'Before' ],
	[ 'Fairs & events|The spring fair › Student checklist', [ 0, 1, 2 ], 'Get feedback at a portfolio review' ],
	[ 'Fairs & events|The spring fair › Student checklist', [ 1, 0 ], 'At the fair' ],
	[ 'Fairs & events|The spring fair › Student checklist', [ 1, 1, 1 ], 'Prepare a 30-second introduction about yourself and your work' ],
	[ 'Fairs & events|The spring fair › Student checklist', [ 1, 1, 2 ], 'Ask whether the internship could count for course credit' ],
	[ 'Fairs & events|The spring fair › Student checklist', [ 1, 1, 3 ], 'International students: ask whether the employer can hire with CPT or OPT' ],
	[ 'Fairs & events|Chicago Expo › Heading', [], 'Illinois Design Expo' ],
	[ 'Fairs & events|Chicago Expo › Text', [], 'A daytime employer fair and evening reception in Chicago for Industrial Design and Graphic Design students, with portfolio reviews from visiting designers. Date to be announced.' ],
	[ 'Fairs & events|The season › Heading', [], 'Event calendar' ],
	[ 'Fairs & events|The season › Subscribe', [], 'Subscribe in your calendar app' ],
	[ 'Fairs & events|The season › No events', [], 'No events for this audience yet. New ones are added through the year.' ],
] );
$ci_copy_expect( 'event-pages', [
	[ 'Event pages|Workshops', [ 'lede' ], 'Short, hands-on workshops on resumes, LinkedIn, internship credit and job offers. Bring a draft to work on.' ],
	[ 'Event pages|Workshops', [ 'expect', 3, 1 ], 'Sign up on each workshop’s page. Spots can be limited.' ],
	[ 'Event pages|Workshops', [ 'host', 0 ], 'Employers and alumni can teach a workshop on a skill students need, such as interviewing, pricing freelance work or presenting a portfolio.' ],
	[ 'Event pages|Workshops', [ 'hostH' ], 'Teach a workshop' ],
	[ 'Event pages|Guest speakers', [ 'expect', 3 ], null ],
	[ 'Event pages|Guest speakers', [ 'expect', 2, 0 ], 'Open to' ],
	[ 'Event pages|Guest speakers', [ 'host', 0 ], 'Alumni and partners can talk to students about their work and career path, in person or online.' ],
	[ 'Event pages|Guest speakers', [ 'host', 2 ], 'Other' ],
	[ 'Event pages|Guest speakers', [ 'hostH' ], 'Give a talk' ],
	[ 'Event pages|Exhibitions', [ 'host', 0 ], 'Sponsor a show, display student work in your space, or bring your team to an opening.' ],
	[ 'Event pages|Exhibitions', [ 'hostH' ], 'Support an exhibition' ],
	[ 'Event pages|Portfolio reviews', [ 'host', 0 ], 'Alumni and industry designers can join a review night and give students specific feedback before they meet employers.' ],
	[ 'Event pages|Portfolio reviews', [ 'hostH' ], 'Volunteer as a reviewer' ],
	[ 'Event pages|Field trips', [ 'expect', 1 ], [ 'Where', 'Design studios and companies, mostly in Chicago.' ] ],
	[ 'Event pages|Field trips', [ 'expect', 2 ], [ 'Cost', 'Each listing gives the cost, if there is one.' ] ],
	[ 'Event pages|Field trips', [ 'host', 0 ], 'Host students at your studio or office for an afternoon. Give a short tour, show some current work, and leave time for questions.' ],
	[ 'Event pages|Field trips', [ 'host', 2 ], 'Other' ],
	[ 'Event pages|Field trips', [ 'hostH' ], 'Host a visit' ],
	[ 'Event pages|Shared › Next up heading', [], 'Next date' ],
	[ 'Event pages|Shared › What to expect heading', [], 'What to expect' ],
	[ 'Event pages|Shared › This season heading', [], 'All dates' ],
	[ 'Event pages|Shared › No next date, detail', [], 'No date is scheduled yet. New dates are added through the year.' ],
	[ 'Event pages|Portfolio reviews › One-on-one box, text', [], 'Book a 30-minute one-on-one review on the Career Advising page.' ],
] );
$ci_copy_expect( 'review-events', [
	[ 'Review event|Availability hint', [], 'Select the times you can meet students. Each time is one short review.' ],
	[ 'Review event|How it works › Reviewer 1', [], 'Volunteer for this event and select the times you can meet students.' ],
	[ 'Review event|Terms tick', [], 'Check the box to agree.' ],
	[ 'Review event|Student link', [], 'Portfolio link' ],
	[ 'Review event|Reviewer, thanks', [], 'Thanks for signing up. Industry Relations will review it and email you.' ],
	[ 'Review event|Reviewer, waiting', [], 'Thanks for signing up. Industry Relations will review it and email you.' ],
	[ 'Review event|Inactive, message', [], 'Your account can’t book or give portfolio reviews right now. Contact Industry Relations to fix this.' ],
	[ 'Review event|Reviewer, not active', [], 'Your sign-up for this event isn’t active. If you think this is a mistake, contact Industry Relations.' ],
	[ 'Review event|Not available, detail', [], 'It may have been canceled. If you think this is a mistake, contact Industry Relations.' ],
	[ 'Review event|Entry, reviewers text', [], 'Give students feedback on their portfolios at times that work for you.' ],
	[ 'Review event|Reviewers intro', [], 'Faculty, designers, partners and alumni give students one-on-one feedback on their portfolios.' ],
	[ 'Review event|Student heading', [], 'Book your review' ],
	[ 'Review event|Pending heading', [], 'Waiting for approval' ],
	[ 'Review event|Inactive heading', [], 'Account not active' ],
	[ 'Review event|Visitor heading', [], 'Book a review or volunteer' ],
	[ 'Review event|Reviewers heading, big', [], 'Review portfolios' ],
	[ 'Review event|How it works heading', [], 'How it works' ],
	[ 'Review event|About heading', [], 'About this review' ],
	[ 'Survey|Bad link', [], 'This survey link doesn’t work. Open the full link from your email again. If it still doesn’t work, contact Industry Relations.' ],
	[ 'Survey|Eyebrow', [], 'Review survey' ],
	[ 'Survey|Heading', [], 'How did your review go?' ],
	[ 'Survey|Fix', [], 'Answer the questions marked required, then send again.' ],
] );
$ciRevRest = (string) file_get_contents( "$ROOT/careers-industry-core/inc/reviews/rest.php" );
$ciRevSurvey = (string) file_get_contents( "$ROOT/careers-industry-core/inc/reviews/survey.php" );
check( 'review events: the agree route answers "Check the box to agree."', false !== strpos( $ciRevRest, "'Check the box to agree.'" ) && false === strpos( $ciRevRest, "'Tick the box to agree.'" ) );
check( 'review events: the survey answers "Answer the questions marked required, then send again."', false !== strpos( $ciRevSurvey, "'Answer the questions marked required, then send again.'" ) && false === strpos( $ciRevSurvey, "'Please answer the questions marked required.'" ) );
$ciRevReviewers = (string) file_get_contents( "$ROOT/careers-industry-core/inc/reviews/reviewers.php" );
check( 'review events: the starting survey questions name Industry Relations, not Careers staff', false !== strpos( $ciRevSurvey, 'Anything you’d like Industry Relations to know?' ) && false !== strpos( $ciRevSurvey, 'Notes for the student (they’ll see these; Industry Relations won’t)' ) && false === strpos( $ciRevSurvey, 'Careers staff' ) && false === strpos( $ciRevSurvey, 'staff won’t' ) );
check( 'review events: the duplicate sign-up message says "contact Industry Relations"', false !== strpos( $ciRevReviewers, 'use the link in your email, or contact Industry Relations.' ) && false === strpos( $ciRevReviewers, 'Careers staff' ) );
$ci_copy_expect( 'expo', [
	[ 'Illinois Design Expo|Intro', [], 'A one-day employer fair and networking event in Chicago for Industrial Design and Graphic Design students, with portfolio reviews during the day and a reception in the evening.' ],
	[ 'Illinois Design Expo|At a glance', [ 0, 2 ], 'Date to be announced' ],
	[ 'Illinois Design Expo|At a glance', [ 1, 2 ], 'Venue to be announced' ],
	[ 'Illinois Design Expo|Banner › Headline', [], 'Meet design employers in Chicago' ],
	[ 'Illinois Design Expo|How it runs › Times note', [], ' · Times to be announced' ],
	[ 'Illinois Design Expo|How it runs › Heading', [], 'The day' ],
	[ 'Illinois Design Expo|Students › Heading', [], 'Prepare for the Expo' ],
	[ 'Illinois Design Expo|Students › Text', [], 'Bring your portfolio and a one-page resume. Student sign-up opens on this page once the date is set.' ],
	[ 'Illinois Design Expo|Students › Details', [ 0, 0 ], 'Portfolio' ],
	[ 'Illinois Design Expo|Students › Details', [ 2, 1 ], 'Travel details will be posted here.' ],
	[ 'Illinois Design Expo|Students › Details', [ 3, 0 ], 'Work authorization' ],
	[ 'Illinois Design Expo|Students › Details', [ 3, 1 ], 'International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position.' ],
	[ 'Illinois Design Expo|Employers › Heading', [], 'Meet Illinois design students' ],
	[ 'Illinois Design Expo|Employers › Text', [], 'Host a table, recruit for internships and full-time roles, and review student portfolios. Space is limited to 20 to 35 employers. Sponsorship Packages and registration open on this page.' ],
	[ 'Illinois Design Expo|Employers › Details', [ 0, 1 ], 'Meet Industrial Design and Graphic Design students and recent graduates in one day, through one contact.' ],
	[ 'Illinois Design Expo|Stay posted › Heading', [], 'Get updates' ],
	[ 'Illinois Design Expo|Stay posted › Text', [], 'The date and venue will be announced on this page first. For questions, contact Industry Relations. We reply within three business days.' ],
] );
$ci_copy_expect( 'expo-live', [
	[ 'Illinois Design Expo|Date › Heading', [], 'Save the date' ],
	[ 'Illinois Design Expo|Date › Days', [], 'Days' ],
	[ 'Illinois Design Expo|Date › Hours', [], 'Hours' ],
	[ 'Illinois Design Expo|Date › Minutes', [], 'Minutes' ],
	[ 'Illinois Design Expo|Date › Seconds', [], 'Seconds' ],
	[ 'Illinois Design Expo|Packages › Heading', [], 'Sponsorship Packages' ],
	[ 'Illinois Design Expo|Table registration › Heading', [], 'Register a table' ],
	[ 'Illinois Design Expo|Exhibitors › Heading', [], 'Who’s coming' ],
	[ 'Illinois Design Expo|Attending students › Heading', [], 'Who’s attending' ],
	[ 'Illinois Design Expo|Program › Heading', [], 'Workshops, talks and panels' ],
	[ 'Illinois Design Expo|Status › Heading', [], 'Your status' ],
	[ 'Illinois Design Expo|Sign-up › Eyebrow', [], 'Attend' ],
	[ 'Illinois Design Expo|Sign-up › Heading', [], 'Sign up to attend' ],
	[ 'Illinois Design Expo|Sign-up › Closed', [], 'Sign-up has closed. Contact Industry Relations to be added.' ],
	[ 'Illinois Design Expo|Table registration › Inactive account', [], 'Your account isn’t active. If you think this is a mistake, contact Industry Relations.' ],
	[ 'Illinois Design Expo|Table registration › No organization', [], 'Your account isn’t linked to an organization yet. Contact Industry Relations to link it.' ],
	[ 'Illinois Design Expo|Table registration › Package locked', [], 'To change your Sponsorship Package, contact Industry Relations.' ],
	[ 'Illinois Design Expo|Table registration › Received', [], 'Thanks. We received your registration and emailed you a copy. Industry Relations will contact you once it’s reviewed.' ],
	[ 'Illinois Design Expo|Program Pitch › Received', [], 'Thanks. We received your pitch and emailed you a copy. Industry Relations will contact you once it’s reviewed.' ],
	[ 'Illinois Design Expo|Program Pitch › Resent', [], 'Thanks. Your updated pitch has been sent for review.' ],
	[ 'Illinois Design Expo|Sign-up › Review kept, end', [], 'is still booked. Contact Industry Relations to cancel it.' ],
	[ 'Illinois Design Expo|Expo Survey › Bad link', [], 'This survey link doesn’t work. Open the full link from your email again. If it still doesn’t work, contact Industry Relations.' ],
	[ 'Illinois Design Expo|Table registration › Representatives hint', [], 'Who will be at your table, up to 6.' ],
	[ 'Illinois Design Expo|Status › Staff', [], 'You’re viewing as Industry Relations.' ],
	[ 'Illinois Design Expo|Program Pitch › Status, submitted', [], 'Waiting for review' ],
	[ 'Illinois Design Expo|My Expo › Heading', [], 'Your day' ],
	[ 'Illinois Design Expo|Program Pitch › Heading', [], 'Pitch a workshop or talk' ],
	[ 'Illinois Design Expo|Panel invitations › Heading', [], 'Your invitation' ],
	[ 'Illinois Design Expo|Expo Survey › Heading', [], 'How did the Expo go?' ],
	[ 'Illinois Design Expo|Expo invitations › Heading', [], 'Future Expos' ],
] );
$ciExpoLiveSrc = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/expo-live.js" );
preg_match_all( "/T\\('(Illinois Design Expo\\|[^']*(?:Heading|Headline|Eyebrow))', '((?:[^'\\\\]|\\\\.)*)'/u", $ciExpoLiveSrc, $ciExpoLiveHeads, PREG_SET_ORDER );
check( 'expo-live: no heading, headline or eyebrow default holds <i>', count( $ciExpoLiveHeads ) > 10 && ! array_filter( $ciExpoLiveHeads, function ( $m ) { return false !== strpos( $m[2], '<i>' ); } ) );
$ciExpoRegSrc     = (string) file_get_contents( "$ROOT/careers-industry-core/inc/expo/registrations.php" );
$ciExpoPitchSrc   = (string) file_get_contents( "$ROOT/careers-industry-core/inc/expo/pitches.php" );
check( 'expo-live: the no_org server message matches the page and says "Contact Industry Relations to link it."', false !== strpos( $ciExpoRegSrc, "'Your account isn’t linked to an organization yet. Contact Industry Relations to link it.'" ) && false === strpos( $ciExpoRegSrc, 'Contact us and we’ll set it up' ) );
check( 'expo-live: the pitch errors name Industry Relations, not staff', false !== strpos( $ciExpoPitchSrc, 'or wait for Industry Relations to answer, before you pitch another.' ) && false !== strpos( $ciExpoPitchSrc, 'only be changed when Industry Relations has asked for changes.' ) && false === strpos( $ciExpoPitchSrc, 'wait for staff' ) && false === strpos( $ciExpoPitchSrc, 'when staff have asked' ) );
$ciExpoPagesSrc = (string) file_get_contents( "$ROOT/careers-industry/inc/expo-pages.php" );
$ciPagesSrc     = (string) file_get_contents( "$ROOT/careers-industry/inc/pages.php" );
check( 'expo: the block pages hold no <em> in a heading', false === strpos( $ciExpoPagesSrc, '<em>' ) );
check( 'expo: the page list excerpt is the new Intro', false !== strpos( $ciPagesSrc, 'A one-day employer fair and networking event in Chicago for Industrial Design and Graphic Design students, with portfolio reviews during the day and a reception in the evening.' ) && false === strpos( $ciPagesSrc, 'Our Chicago employer fair and networking event' ) );
// the Expo pattern copies the page's headings: each <h2> in it is a current Illinois Design Expo default, apart from the pattern's own sections, so a changed default can't leave the pattern on the old words
function ci_pattern_stale_headings( string $html, array $defaults, string $group, array $own ): array {
	$words = [];
	$add   = function ( $v ) use ( &$words ) {
		if ( is_string( $v ) ) $words[ trim( html_entity_decode( $v, ENT_QUOTES, 'UTF-8' ) ) ] = true;
	};
	foreach ( $defaults as $k => $d ) {
		if ( 0 !== strpos( $k, "$group|" ) ) continue;
		is_array( $d ) ? array_walk_recursive( $d, $add ) : $add( $d );
	}
	preg_match_all( '#<h2\b[^>]*>(.*?)</h2>#s', $html, $m );
	$stale = [];
	foreach ( $m[1] as $h ) {
		$h = trim( html_entity_decode( $h, ENT_QUOTES, 'UTF-8' ) );
		if ( ! isset( $words[ $h ] ) && ! in_array( $h, $own, true ) ) $stale[] = $h;
	}
	return array_values( array_unique( $stale ) );
}
check( 'expo pattern: a heading that is no longer a default is found', [ 'How it <em>runs</em>' ] === ci_pattern_stale_headings( '<h2 class="x">The day</h2><h2>How it <em>runs</em></h2><h2>Good to know</h2>', [ 'Illinois Design Expo|How it runs › Heading' => 'The day', 'Other|Heading' => 'How it <em>runs</em>' ], 'Illinois Design Expo', [ 'Good to know' ] ) );
check( 'expo pattern: list defaults count, entities match either way, and a clean pattern has nothing stale', [] === ci_pattern_stale_headings( '<h2>Who’s coming</h2><h2>Tables &amp; packages</h2><h2>Q & A</h2>', [ 'Illinois Design Expo|List' => [ [ 'a', 'Who’s coming' ] ], 'Illinois Design Expo|H' => 'Tables & packages', 'Illinois Design Expo|Q' => 'Q &amp; A' ], 'Illinois Design Expo', [] ) );
check( 'expo pattern: every <h2> in page-expo.php is a current Illinois Design Expo default (or the pattern\'s own Last year in photos and Good to know)', [] === ci_pattern_stale_headings( (string) file_get_contents( "$ROOT/careers-industry/patterns/page-expo.php" ), $ci_copy_def, 'Illinois Design Expo', [ 'Last year in photos', 'Good to know' ] ) );
$ci_copy_expect( 'partners', [
	[ 'Partner with us|Intro', [], 'Work with Industrial Design and Graphic Design students in the way that fits your time, from posting one role to a multi-year partnership.' ],
	[ 'Partner with us|Every way in, by time › Heading', [], 'Ways to work with us' ],
	[ 'Partner with us|Every way in, by time › Help', [], 'Options are listed from the smallest time commitment to the largest.' ],
	[ 'Partner with us|Every way in, by time', [ 0, 1 ], 'A few minutes' ],
	[ 'Partner with us|Every way in, by time', [ 0, 2 ], 'Post a role.' ],
	[ 'Partner with us|Every way in, by time', [ 1, 2 ], 'Host a table at a fair.' ],
	[ 'Partner with us|Every way in, by time', [ 1, 3 ], 'The College of Fine & Applied Arts (FAA) Spring Career & Internship Fair on campus, or the Illinois Design Expo in Chicago.' ],
	[ 'Partner with us|Every way in, by time', [ 2, 2 ], 'Sponsor a studio project.' ],
	[ 'Partner with us|Every way in, by time', [ 2, 3 ], 'Bring a brief to a semester-long studio course. Receive 10 to 16 researched concepts, a final presentation and a process book.' ],
	[ 'Partner with us|Every way in, by time', [ 3, 2 ], 'Become a Studio Partner.' ],
	[ 'Partner with us|Every way in, by time', [ 3, 3 ], 'One sponsored studio project a year, first choice of fair tables, and invitations to critique student work.' ],
	[ 'Partner with us|Every way in, by time', [ 4, 1 ], 'Several years' ],
	[ 'Partner with us|Every way in, by time', [ 4, 2 ], 'Become a Program Partner.' ],
	[ 'Partner with us|Every way in, by time', [ 4, 3 ], 'Fund a named scholarship or lab, collaborate on research over several years, and work with one contact in Industry Relations.' ],
	[ 'Partner with us|Every way in, by time', [ 4, 5 ], 'Sponsorship / giving' ],
	[ 'Partner with us|Sponsored studios › Heading', [], 'Sponsored studio projects' ],
	[ 'Partner with us|Sponsored studios › Partners receive', [ 2 ], 'Time with students before they go on the job market' ],
	[ 'Partner with us|Sponsored studios › Eyebrow (dates)', [], 'Proposals due Apr. 1 / Nov. 1' ],
	[ 'Partner with us|Partnership levels › Heading', [], 'Partnership levels' ],
	[ 'Partner with us|Partnership levels', [ 0, 1 ], 'Annual gift' ],
	[ 'Partner with us|Partnership levels', [ 0, 2 ], 'Pays for student travel, materials and exhibition costs.' ],
	[ 'Partner with us|Partnership levels', [ 1, 1 ], 'Annual' ],
	[ 'Partner with us|Partnership levels', [ 1, 2 ], 'A sponsored studio project every year.' ],
	[ 'Partner with us|Partnership levels', [ 1, 3, 2 ], 'First choice of career fair tables' ],
	[ 'Partner with us|Partnership levels', [ 2, 2 ], 'A multi-year collaboration with Industrial Design or Graphic Design.' ],
] );
$ciPatternsPy = (string) file_get_contents( "$ROOT/tools/patterns.py" );
check( 'partners: the navy band pattern\'s heading is "Ways to work with our students", not "Start small."', false === strpos( $ciPatternsPy, 'Start small.' ) && false !== strpos( $ciPatternsPy, 'Ways to work with our students' ) );
check( 'partners: the page list excerpt is the new Intro', false !== strpos( $ciPagesSrc, 'Work with Industrial Design and Graphic Design students in the way that fits your time, from posting one role to a multi-year partnership.' ) && false === strpos( $ciPagesSrc, 'there’s a way to engage at every scale' ) );
$ci_copy_expect( 'employers', [
	[ 'Employers|Intro', [], 'Recruit Industrial Design and Graphic Design students and recent graduates, sponsor a studio project, and meet students at career fairs. Start by posting a role. It takes a few minutes.' ],
	[ 'Employers|Ways to hire › Heading', [], 'Ways to hire Illinois design students' ],
	[ 'Employers|Ways to hire › Tiles', [ 0, 'd' ], 'Send us a job or internship, and we’ll share it with Industrial Design and Graphic Design students. We encourage paid internships.' ],
	[ 'Employers|Ways to hire › Tiles', [ 0, 'action' ], 'Recruiting' ],
	[ 'Employers|Ways to hire › Tiles', [ 1, 'k' ], 'Each spring · Campus' ],
	[ 'Employers|Ways to hire › Tiles', [ 1, 'd' ], 'Host a table at the College of Fine & Applied Arts Spring Career & Internship Fair.' ],
	[ 'Employers|Ways to hire › Tiles', [ 2, 'd' ], 'A one-day fair and evening reception in Chicago for 20 to 35 employers. Date to be announced.' ],
	[ 'Employers|Ways to hire › Tiles', [ 3, 'k' ], 'Proposals due Apr. 1 / Nov. 1' ],
	[ 'Employers|Ways to hire › Tiles', [ 3, 'd' ], 'Bring a brief to a semester-long studio course and give feedback at kickoff, midterm and final reviews.' ],
	[ 'Employers|Who you’ll meet › Heading', [], 'Who you’ll meet' ],
	[ 'Employers|Who you’ll meet › Note', [], 'Typical first roles for our graduates. See <a href="#pathways">Pathways</a> for more.' ],
	[ 'Employers|Partners › Heading', [], 'Organizations we work with' ],
	[ 'Employers|Go further › Heading', [], 'Annual partnership' ],
	[ 'Employers|Go further › Text', [], 'An annual partnership lets you sponsor a studio project every year and choose your fair table first, and it supports the programs.' ],
] );
check( 'employers: the page list excerpt is the new Intro', false !== strpos( $ciPagesSrc, 'Recruit Industrial Design and Graphic Design students and recent graduates, sponsor a studio project, and meet students at career fairs. Start by posting a role. It takes a few minutes.' ) && false === strpos( $ciPagesSrc, 'Recruit Illinois designers' ) );
$ci_copy_expect( 'community', [
	[ 'Community|Intro', [], 'Nonprofits and public organizations in Champaign-Urbana and Champaign County can host a design student as an intern or work with a class on a local need. Tell us what your organization needs, and we’ll help you find what fits.' ],
	[ 'Community|Intro › Button', [], 'Start a conversation' ],
	[ 'Community|Good for both sides › Heading', [], 'What each side gets' ],
	[ 'Community|Good for both sides › For your organization', [], [ [ 'Design help', 'Students work on something you need, such as a campaign, signage, a service or a product.' ], [ 'Local designers', 'Get to know design students who study and live in your community.' ] ] ],
	[ 'Community|Good for both sides › For students', [ 1 ], [ 'Local impact', 'Students see their work used in their own community.' ] ],
	[ 'Community|Work together › Heading', [], 'Ways to work together' ],
	[ 'Community|Work together › Tiles', [ 0, 'k' ], 'Internships' ],
	[ 'Community|Work together › Tiles', [ 0, 't' ], 'Host an intern' ],
	[ 'Community|Work together › Tiles', [ 0, 'd' ], 'A student works with your team for a semester or a summer. We encourage paid internships. Students can also earn course credit for an internship. Contact Industry Relations to talk through what fits.' ],
	[ 'Community|Work together › Tiles', [ 0, 'go' ], 'Talk about hosting an intern' ],
	[ 'Community|Work together › Tiles', [ 0, 'action' ], 'Other' ],
	[ 'Community|Work together › Tiles', [ 0, 'tone' ], 'hot' ],
	[ 'Community|Work together › Tiles', [ 1, 'k' ], 'Studio course' ],
	[ 'Community|Work together › Tiles', [ 1, 't' ], 'Bring a project' ],
	[ 'Community|Work together › Tiles', [ 1, 'd' ], 'Propose a community challenge for a studio course. Fall proposals due April 1, spring proposals due Nov. 1.' ],
	[ 'Community|Work together › Tiles', [ 1, 'href' ], '#partners/studios' ],
	[ 'Community|Work together › Tiles', [ 2, 'k' ], 'Each spring' ],
	[ 'Community|Work together › Tiles', [ 2, 't' ], 'Meet students' ],
	[ 'Community|Work together › Tiles', [ 2, 'd' ], 'Host a table at the spring career fair. Nonprofit and public-sector rates are available.' ],
	[ 'Community|Work together › Tiles', [ 3, 't' ], 'Start a conversation' ],
	[ 'Community|Work together › Tiles', [ 3, 'action' ], 'Other' ],
	[ 'Community|Work together › Tiles', [ 3, 'tone' ], 'dark' ],
	[ 'Community|Partners › Heading', [], 'Organizations we work with' ],
	[ 'Community|Recent work › Heading', [], 'Recent work' ],
] );
check( 'community: the Host an intern tile opens the Contact form (no href), and the Bring a project tile has no tone', ! array_key_exists( 'href', $ci_copy_def['Community|Work together › Tiles'][0] ?? [ 'href' => 1 ] ) && ! array_key_exists( 'tone', $ci_copy_def['Community|Work together › Tiles'][1] ?? [ 'tone' => 1 ] ) );
check( 'community: the page list excerpt is the new Intro', false !== strpos( $ciPagesSrc, 'Nonprofits and public organizations in Champaign-Urbana and Champaign County can host a design student as an intern or work with a class on a local need. Tell us what your organization needs, and we’ll help you find what fits.' ) && false === strpos( $ciPagesSrc, 'working with students on real community needs' ) );
$ci_copy_expect( 'alumni', [
	[ 'Alumni|Intro', [], 'Stay connected to the School of Art & Design and help current students start their careers. Start by telling us where you are now.' ],
	[ 'Alumni|Stay in touch › Heading', [], 'Tell us where you are' ],
	[ 'Alumni|Stay in touch › Text', [], 'Changed jobs, started a studio or moved cities? We’d like to hear. Your updates help students see where an Illinois design degree can lead.' ],
	[ 'Alumni|Ways to help › Heading', [], 'Ways to help' ],
	[ 'Alumni|Ways to help › Tiles', [ 0, 'd' ], 'Answer questions, look at student work and talk about your own career path.' ],
	[ 'Alumni|Ways to help › Tiles', [ 1, 'd' ], 'Join a portfolio review and give students feedback before the career fair, in person or on Zoom.' ],
	[ 'Alumni|Where they are now › Heading', [], 'Where alumni are now' ],
	[ 'Alumni|Come back › Heading', [], 'Alumni events' ],
] );
$ciAlumniSecs = array_values( array_filter( array_column( json_decode( (string) file_get_contents( "$theme/site-text.json" ), true )['sections'], 0 ), function ( $id ) { return 0 === strpos( $id, 'alumni.' ); } ) );
check( 'alumni: new pages get the sections in the new order (head, touch, help, now, events)', [ 'alumni.head', 'alumni.touch', 'alumni.help', 'alumni.now', 'alumni.events' ] === $ciAlumniSecs );
check( 'alumni: the page list excerpt is the new Intro', false !== strpos( $ciPagesSrc, 'Stay connected to the School of Art & Design and help current students start their careers. Start by telling us where you are now.' ) && false === strpos( $ciPagesSrc, 'help the next class of designers find their way in' ) );
$ci_copy_expect( 'contact', [
	[ 'Contact|Page label', [], 'For partners and alumni' ],
	[ 'Contact|Intro', [], 'Tell us what you’re looking for. Industry Relations replies within three business days.' ],
	[ 'Contact|For faculty › Label', [], 'For faculty' ],
	[ 'Contact|For faculty › Heading', [], 'This form is for partners and alumni' ],
	[ 'Contact|For faculty › Text', [], 'Email Industry Relations at jhartz4@illinois.edu, or submit an event from your account.' ],
	[ 'Contact|For students › Heading', [], 'This form is for partners and alumni' ],
	[ 'Contact|For students › Text', [], 'Book a career advising appointment for help with your resume, portfolio, internship credit, job search or an offer.' ],
	[ 'Contact|Write to us › Heading', [], 'Write to us' ],
	[ 'Contact|Write to us › Text', [], 'For employers, community partners and alumni.' ],
	[ 'Contact|Meeting › Heading', [], 'Book a meeting' ],
	[ 'Contact|Meeting › Text', [], 'Prefer to talk? Book a meeting with Joey Hartz in Industry Relations about recruiting, sponsored projects, internships, the career fair, giving or mentoring.' ],
	[ 'Contact|Meeting › Notes hint', [], 'Add a role, a project idea or links if you have them.' ],
	[ 'Contact|Meeting sent › Heading', [], 'Request sent' ],
	[ 'Contact|Meeting sent › What happens next', [], 'You’ll get a calendar invite by email when it’s confirmed, usually within one business day.' ],
] );
check( 'contact: the page list excerpt is the new Intro', false !== strpos( $ciPagesSrc, 'Tell us what you’re looking for. Industry Relations replies within three business days.' ) && false === strpos( $ciPagesSrc, 'follows up within three business days' ) );
$ciSentH = preg_match( '~<h2>\' \+ T\(\'Contact\|Sent › Heading start\'.*?</h2>~u', (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/contact.js" ), $ciSentM ) ? $ciSentM[0] : '';
check( 'contact: the sent heading reads "Thanks, <name>." with no italic accent (no <i> in a heading)', '' !== $ciSentH && false === stripos( $ciSentH, '<i>' ) && false === stripos( $ciSentH, '</i>' ) && false !== strpos( $ciSentH, "' ' + esc(A.S.sent.first) + '.</h2>" ) );
// No heading a section draws wraps words in <i>, keyed or typed into the code (pull request #74's Contact "Thanks, <i>name.</i>" was typed; the voice check reads only keyed defaults).
$ciItalicH = [];
foreach ( glob( "$ROOT/careers-industry/assets/js/sections/*.js" ) as $ciSecF ) {
	if ( '.min.js' === substr( $ciSecF, -7 ) ) continue;
	if ( preg_match_all( '~<h[1-6][^>]*>(?:(?!</h[1-6]>).)*?<i[ >]~su', (string) file_get_contents( $ciSecF ), $ciItM ) ) {
		foreach ( $ciItM[0] as $ciIt ) $ciItalicH[] = basename( $ciSecF ) . ': ' . mb_substr( $ciIt, 0, 60 );
	}
}
check( 'sections: no heading a section draws has an italic accent (<i> inside <h1>–<h6>)' . ( $ciItalicH ? ': ' . implode( '; ', $ciItalicH ) : '' ), [] === $ciItalicH );
$ci_copy_expect( 'messages', [
	[ 'Messages|Saved jobs › Couldn’t save', [], 'Couldn’t save this role. Try again, and if it keeps happening, contact Industry Relations.' ],
	[ 'Messages|Tracker › Couldn’t add', [], 'Couldn’t add this to your tracker. Try again, and if it keeps happening, contact Industry Relations.' ],
	[ 'Messages|Event sign-up › Couldn’t sign up', [], 'Couldn’t sign you up. Try again, and if it keeps happening, contact Industry Relations.' ],
	[ 'Messages|Event sign-up › Cancelled', [], 'Sign-up canceled.' ],
	[ 'Messages|Forms › Try again', [], 'Try again. If it still doesn’t send, email jhartz4@illinois.edu.' ],
	[ 'Messages|Advising › Pick a topic', [], 'Choose a topic to continue.' ],
	[ 'Messages|Job feed › Couldn’t load', [], '<b>The job list couldn’t load.</b> Refresh the page, or try again in a few minutes.' ],
	[ 'Messages|Job feed › Sample listings', [], '<b>These are sample listings.</b> The live job list couldn’t load. Refresh the page to try again.' ],
	[ 'Messages|Job feed › Live', [], '{count} open roles{new} · updated every weekday' ],
	[ 'Messages|Copy › Selected', [], 'Selected. Press Ctrl+C (or Command+C on a Mac) to copy.' ],
	[ 'Messages|Saved jobs › Removed', [], 'Removed from saved roles.' ],
	[ 'Not found|Text', [], 'We couldn’t find that page. It may have moved. Try one of these instead.' ],
	[ 'Not found|Button 3', [], 'Go to the home page' ],
] );
$ciAdvisingSrc = (string) file_get_contents( "$core/advising.php" );
check( 'messages: the advising topic error is "Choose a topic to continue."', false !== strpos( $ciAdvisingSrc, "\$errs['topic'] = 'Choose a topic to continue.';" ) && false === strpos( $ciAdvisingSrc, "'Pick a topic.'" ) );
$ci_copy_expect( 'text-section', [
	[ 'Text section|Heading', [], 'A new section' ],
] );
// a section-number eyebrow joins the number and the words with " · ", never an em-dash (drawn, converted and the Expo pattern)
$ciEyeSrc = [ 'careers-industry/assets/js/site.js', 'careers-industry/assets/js/sections/home.js', 'careers-industry/inc/convert.php', 'careers-industry/inc/convert-drawn.php', 'careers-industry/inc/convert-features.php', 'tools/patterns.py' ];
$ciEyeBad = [];
foreach ( $ciEyeSrc as $ciEyeF ) {
	if ( preg_match( "/(?:num|HN\(\)|\\\$num|ci_conv_e\( \\\$num \)) \. ?\+? ?' \u{2014} '|(?:num|HN\(\)) \+ ' \u{2014} '|\\\$num \. ' \u{2014} '|ci_conv_e\( \\\$num \) \. ' \u{2014} '|Events \u{2014} Illinois Design Expo|\d\d \u{2014} For everyone/u", (string) file_get_contents( "$ROOT/$ciEyeF" ) ) ) $ciEyeBad[] = $ciEyeF;
}
check( 'eyebrows: no section-number eyebrow or the Expo pattern eyebrow uses an em-dash' . ( $ciEyeBad ? ': ' . implode( ', ', $ciEyeBad ) : '' ), [] === $ciEyeBad );
// visitor wording is capitalised by CSS (text-transform), not by toUpperCase() in the code (initials, a major's short code and editor labels stay)
$ciCapBad = [];
$ciCapHome = (string) file_get_contents( "$ROOT/careers-industry/assets/js/sections/home.js" );
if ( false !== strpos( $ciCapHome, '>FIRST YEAR<' ) ) $ciCapBad[] = 'sections/home.js: FIRST YEAR';
foreach ( [ 'sections/partners.js', 'sections/home.js', 'sections/event-pages.js', 'site.js' ] as $ciCapF ) {
	foreach ( file( "$ROOT/careers-industry/assets/js/$ciCapF" ) as $ciCapN => $ciCapL ) {
		if ( false !== strpos( $ciCapL, 'toUpperCase()' ) && false === strpos( $ciCapL, 'function initials(' ) ) $ciCapBad[] = "$ciCapF:" . ( $ciCapN + 1 );
	}
}
check( 'caps: partners.js, home.js, event-pages.js and site.js call no toUpperCase() on wording' . ( $ciCapBad ? ': ' . implode( ', ', $ciCapBad ) : '' ), [] === $ciCapBad );
$ci_copy_expect( 'expo-sign-up', [
	[ 'Illinois Design Expo|Sign-up › Cancelled', [], 'Your sign-up is canceled.' ],
	[ 'Illinois Design Expo|Sign-up › Cancel confirm', [], 'Cancel your sign-up for the Expo? Any portfolio review you booked at the Expo is canceled too.' ],
	[ 'Illinois Design Expo|Sign-up › Review kept', [], 'Your sign-up is canceled, but your portfolio review at' ],
] );
// each page's copy expectations are described on the checks page (docs/review-standards.md: a new check gets its paragraph), named there as `$ci_copy_expect( '<page>', … )`
$ciCopyDoc = (string) file_get_contents( "$ROOT/docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx" );
preg_match_all( "/^\\\$ci_copy_expect\\( '([a-z-]+)'/m", (string) file_get_contents( __FILE__ ), $ciCopyCalls );
check( 'copy expect: the run makes the copy calls it is meant to', count( $ciCopyCalls[1] ) >= 10 );
foreach ( $ciCopyCalls[1] as $ciCopyPage ) {
	check( "copy expect: the checks page describes \$ci_copy_expect( '$ciCopyPage', … )", false !== strpos( $ciCopyDoc, "`\$ci_copy_expect( '$ciCopyPage', … )`" ) );
}
// the opening and closing steps keep the old steps' {tokens} and bracket blocks (apart from {contactEmail}, Ruling 3), their names and keys in order; steps with a k pair by it, so copy-migration.json carries both lists and no "steps" pairing
$pgOldDef = array_column( json_decode( (string) file_get_contents( "$ROOT/tools/data/site-text-before-copy-2026-12.json" ), true )['fields'], 'd', 'k' );
foreach ( [ 'Opening steps', 'Closing steps' ] as $pgPart ) {
	$pgOld = $pgOldDef[ "Portfolio guide|$pgPart" ] ?? [];
	$pgNew = $ci_copy_def[ "Portfolio guide|$pgPart" ] ?? [];
	check( "copy portfolio-guide: the new $pgPart keep the old steps' {tokens} and bracket blocks, apart from {contactEmail}", $pgOld && $rgTok( $pgOld ) === $rgTok( $pgNew ) );
	check( "copy portfolio-guide: no step in $pgPart is renamed or rekeyed, and copy-migration.json pairs the steps in order by k", array_column( $pgOld, 'n' ) === array_column( $pgNew, 'n' ) && array_column( $pgOld, 'k' ) === array_column( $pgNew, 'k' ) && count( $pgOld ) === count( array_column( $pgOld, 'k' ) ) && array_column( $cmJson['fields'][ "Portfolio guide|$pgPart" ]['new'] ?? [], 'k' ) === array_column( $pgNew, 'k' ) && ! isset( $cmJson['fields'][ "Portfolio guide|$pgPart" ]['steps'] ) );
}
// the example portfolios are sample content: apart from the Wording replacements for "staff" and "dorm", only the <i> in each stage title (a stage's third item) goes
$pgFix = [
	'small dorm desks'                         => 'small residence hall desks',
	'Dorm desks are small'                     => 'Residence hall desks are small',
	'In context: a dorm desk'                  => 'In context: a residence hall desk',
	'2 classmates, facilities staff'           => '2 classmates, facilities team',
	'delivery staff at risk'                   => 'delivery workers at risk',
	'Interviewed 18 riders and 6 staff'        => 'Interviewed 18 riders and 6 facilities workers',
	'Interviews with staff'                    => 'Interviews with facilities workers',
	'Local bakery, 6 staff'                    => 'Local bakery, 6 employees',
	'test with dining staff'                   => 'test with dining hall workers',
	'Riders, facilities staff,'                => 'Riders, facilities workers,',
	'label templates the staff print in-house' => 'label templates the bakery prints in-house',
];
foreach ( [ 'Product Design', 'Branding', 'CMF', 'Marketing', 'UI/UX', 'Service Design' ] as $pgType ) {
	$pgEx = $pgOldDef[ "Portfolio guide|$pgType example" ] ?? null;
	if ( is_array( $pgEx ) ) {
		foreach ( $pgEx['stages'] as $pgI => $pgSt ) $pgEx['stages'][ $pgI ][2] = str_replace( [ '<i>', '</i>' ], '', $pgSt[2] );
		$pgEx = json_decode( strtr( (string) json_encode( $pgEx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), $pgFix ), true );
	}
	check( "copy portfolio-guide: the $pgType example changes only by the staff and dorm wording and its stage titles' italics", null !== $pgEx && $pgEx === ( $ci_copy_def[ "Portfolio guide|$pgType example" ] ?? false ) );
}
$summary = true;
echo $fails ? "\n$fails of $n checks failed\n" : "All $n checks passed\n";
exit( $fails ? 1 : 0 );
