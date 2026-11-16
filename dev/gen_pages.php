<?php
require __DIR__ . '/wp_shim.php';
$T = realpath( __DIR__ . '/../careers-industry' ) . '/';
define( 'CI_THEME_VERSION', 't' ); define( 'CI_THEME_DIR', $T ); define( 'CI_THEME_URI', '/theme/' );
require $T . 'inc/pages.php'; require $T . 'inc/site-text.php'; require $T . 'inc/menus.php'; require $T . 'inc/sections.php'; require $T . 'inc/guide-layout.php'; require $T . 'inc/chrome.php'; require $T . 'inc/blocks.php'; require $T . 'inc/setup.php'; require $T . 'inc/snapshot.php';
// fixture site data in the plugin's shape
$pw = json_decode( file_get_contents( __DIR__ . '/../careers-industry-core/data/pathways.json' ), true );
$pathways = array_map( fn( $m ) => [ $m['name'], $m['degree'], $m['summary'], array_map( fn( $g ) => [ $g['area'], $g['roles'] ], $m['groups'] ), $m['industries'], $m['major'] ], $pw );
$site = [
	'majors' => [ 'id' => [ 'label' => 'Industrial Design', 'short' => 'ID', 'degree' => 'BFA', 'summary' => [] ], 'gd' => [ 'label' => 'Graphic Design', 'short' => 'GD', 'degree' => 'BFA', 'summary' => [] ] ],
	'pathways' => $pathways,
	'employers' => array_map( fn( $n ) => [ 'name' => $n[0], 'url' => 'https://example.com', 'logo' => '', 'level' => $n[1], 'loc' => $n[2], 'engaged' => [ 'Hiring' ], 'majors' => [ 'id' ], 'marquee' => true ], [ [ 'MillerKnoll', 'Studio Partner', 'Zeeland, MI' ], [ 'TricorBraun', '', 'Chicago, IL' ], [ 'Fortune Brands Innovations', '', 'Deerfield, IL' ], [ 'Wilson Sporting Goods', 'Supporter', 'Chicago, IL' ], [ 'Innovative Marketing Solutions', '', 'Champaign, IL' ] ] ),
	'community' => [ [ 'name' => 'Urbana Free Library', 'url' => '', 'logo' => '', 'focus' => 'Libraries', 'loc' => 'Urbana, IL', 'summary' => 'Wayfinding for the children’s floor.', 'when' => 'Fall 2026' ] ],
	'alumni' => [ [ 'name' => 'Sam Rivera', 'photo' => '', 'year' => '2019', 'title' => 'Senior Industrial Designer', 'company' => 'Shure', 'ways' => [ 'Mentoring', 'Portfolio reviews' ], 'majors' => [ 'id' ] ] ],
	'portfolios' => [ [ 'name' => 'Jordan Lee', 'major' => 'id', 'year' => '2025', 'url' => 'https://example.com', 'format' => 'PDF · 28 pages', 'focus' => 'Product design, sketching', 'cover' => '' ], [ 'name' => 'Priya Shah', 'major' => 'gd', 'year' => '2025', 'url' => '', 'format' => 'Website', 'focus' => 'Branding, packaging', 'cover' => '' ] ],
	'interests' => [ 'Recruiting', 'Sponsored studio project', 'Career fair', 'Sponsorship / giving', 'Mentoring (alumni)', 'Other' ],
	'email' => 'careers@illinois.edu',
	'calendar' => 'https://calendars.illinois.edu/list/8214?listType=list',
];
$tz = new DateTimeZone( 'America/Chicago' );
$ev = [];
foreach ( [ [ 3, '4–5:30 pm', 'Resume & LinkedIn Lab', 'Art & Design Building 145', 'workshops', 'Conference/Workshop' ], [ 9, '5–6 pm', 'Alumni Panel: Life in a Product Studio', 'Online', 'speakers', 'Lectures' ], [ 16, '12–1 pm', 'Sponsored Project Showcase', 'Atrium', 'exhibitions', 'Exhibition' ], [ 30, '6–8 pm', 'Portfolio Review Night', 'Room 302', 'reviews', 'Meeting' ], [ 45, 'All day', 'Holiday closure', '', '', 'Other' ] ] as $i => $e ) {
	$d = new DateTime( "today +{$e[0]} day", $tz );
	$ev[] = [ 'id' => md5( $e[2] ), 'date' => $d->format( 'Y-m-d' ), 'ts' => $d->getTimestamp(), 'time' => $e[1], 't' => $e[2], 'loc' => $e[3], 'desc' => 'Sample description for ' . $e[2] . '.', 'aud' => $i % 2 ? 'S' : 'SP', 'page' => $e[4], 'type' => $e[5], 'url' => 'https://calendars.illinois.edu/', 'img' => '', 'series' => false ];
}
foreach ( array_keys( ci_page_defs() ) as $view ) {
	$GLOBALS['__view'] = $view; $GLOBALS['ci_view_rendered'] = null;
	$routes = []; foreach ( array_keys( ci_page_defs() ) as $v ) $routes[ $v ] = '/p/' . $v . '.html';
	$data = [ 'routes' => $routes, 'rest' => '/wp-json/ci/v1/', 'nonce' => 'n', 'site' => $site, 'feedRaw' => '/feed/postings.json', 'events' => $ev, 'advisingBackup' => 'https://bookings.cloud.microsoft/bookwithme/example' ];
	if ( $view !== 'home' ) $data['page'] = [ 'title' => ci_plain( get_the_title() ), 'lede' => ci_plain( get_the_excerpt() ) ];
	$html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( get_the_title() ) . ' – Careers & Industry</title>'
		. '<link rel="stylesheet" href="/theme/assets/css/fonts.css"><style>' . ci_local_inter_css() . '</style><link rel="stylesheet" href="/theme/assets/css/site.css">' . ( in_array( $view, [ 'resume', 'portfolio' ], true ) ? '<link rel="stylesheet" href="/theme/assets/css/guide.css">' : '' ) . '<link rel="stylesheet" href="/theme/assets/css/wp.css"></head><body><div class="wp-site-blocks">'
		. ci_render_header() . ci_render_view( [ 'view' => $view ] ) . ci_render_footer()
		. '</div><script>window.CI=' . json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';</script>' . ( in_array( $view, [ 'resume', 'portfolio' ], true ) ? '<script src="/theme/assets/js/guides.js" defer></script>' : '' ) . '<script src="/theme/assets/js/site.js" defer></script></body></html>';
	// header/footer links point at real permalinks in WP; map to the test pages
	$html = preg_replace( '#http://localhost:8099/(?:events/)?([a-z-]+)/#', '/p/$1.html', $html );
	file_put_contents( __DIR__ . "/pages/$view.html", $html );
}
echo count( ci_page_defs() ), " pages\n";
