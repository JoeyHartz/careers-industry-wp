<?php
require __DIR__ . '/wp_shim.php';
function get_site_transient( $k ) { return get_transient( $k ); } function set_site_transient( $k, $v ) { set_transient( $k, $v ); } function delete_site_transient( $k ) { delete_transient( $k ); }
function wp_remote_retrieve_header( $r, $h ) { return $r['headers'][ $h ] ?? ''; }
function download_url( $u ) { return '/tmp/downloaded-from:' . $u; }
define( 'CI_GITHUB_TOKEN', 'test' );
require __DIR__ . '/../careers-industry-core/inc/updater.php';
$api = 'https://api.github.com/repos/JoeyHartz/careers-industry-wp/releases/latest';
$GLOBALS['__http'][ $api ] = [ 'code' => 200, 'body' => json_encode( [ 'tag_name' => 'v1.1.1', 'html_url' => 'https://github.com/x', 'body' => 'Fixes', 'published_at' => '2026-11-10', 'assets' => [ [ 'name' => 'careers-industry.zip', 'url' => 'https://api.github.com/repos/JoeyHartz/careers-industry-wp/releases/assets/11' ], [ 'name' => 'careers-industry-core.zip', 'url' => 'https://api.github.com/repos/JoeyHartz/careers-industry-wp/releases/assets/12' ] ] ] ) ];
$GLOBALS['__http']['https://api.github.com/repos/JoeyHartz/careers-industry-wp/releases/assets/12'] = [ 'code' => 302, 'body' => '', 'headers' => [ 'location' => 'https://objects.githubusercontent.com/signed' ] ];
CI_GitHub_Updater::register( 'plugin', 'careers-industry-core/careers-industry-core.php', 'careers-industry-core.zip', '1.1.0', 'Core' );
CI_GitHub_Updater::register( 'theme', 'careers-industry', 'careers-industry.zip', '1.1.0', 'Theme' );
$p = CI_GitHub_Updater::inject_plugins( (object) [ 'response' => [], 'no_update' => [] ] );
$t = CI_GitHub_Updater::inject_themes( (object) [ 'response' => [], 'no_update' => [] ] );
echo 'plugin update: ', $p->response['careers-industry-core/careers-industry-core.php']->new_version ?? 'none', ' pkg=', $p->response['careers-industry-core/careers-industry-core.php']->package ?? '', "\n";
echo 'theme update: ', $t->response['careers-industry']['new_version'] ?? 'none', "\n";
echo 'download: ', CI_GitHub_Updater::download( false, 'https://api.github.com/repos/JoeyHartz/careers-industry-wp/releases/assets/12', null ), "\n";
echo 'other pkg untouched: ', var_export( CI_GitHub_Updater::download( false, 'https://downloads.wordpress.org/x.zip', null ), true ), "\n";
// same version → no update
delete_transient( 'ci_gh_release' );
$GLOBALS['__http'][ $api ]['body'] = str_replace( 'v1.1.1', 'v1.1.0', $GLOBALS['__http'][ $api ]['body'] );
$p = CI_GitHub_Updater::inject_plugins( (object) [ 'response' => [], 'no_update' => [] ] );
echo 'same version → response: ', count( $p->response ), ' no_update: ', count( $p->no_update ), "\n";
echo 'status: ', implode( ' | ', array_map( 'strval', CI_GitHub_Updater::status() ) ), "\n";
