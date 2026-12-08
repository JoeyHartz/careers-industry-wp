<?php
/**
 * Careers & Industry theme.
 * Design + templates + the coded page sections. Data (jobs, events, advising, collections) comes from
 * the Careers & Industry Core plugin.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CI_THEME_VERSION', '1.5.1' );
define( 'CI_THEME_DIR', get_template_directory() . '/' );
define( 'CI_THEME_URI', get_template_directory_uri() . '/' );

require_once CI_THEME_DIR . 'inc/pages.php';
require_once CI_THEME_DIR . 'inc/site-text.php';
require_once CI_THEME_DIR . 'inc/menus.php';
require_once CI_THEME_DIR . 'inc/sections.php';
require_once CI_THEME_DIR . 'inc/copy-migration.php';
require_once CI_THEME_DIR . 'inc/snippet.php';
require_once CI_THEME_DIR . 'inc/block-styles.php';
require_once CI_THEME_DIR . 'inc/shared-text.php';
require_once CI_THEME_DIR . 'inc/guide-layout.php';
require_once CI_THEME_DIR . 'inc/chrome.php';
require_once CI_THEME_DIR . 'inc/parts.php';
require_once CI_THEME_DIR . 'inc/convert.php';
require_once CI_THEME_DIR . 'inc/convert-sections.php';
require_once CI_THEME_DIR . 'inc/convert-features.php';
require_once CI_THEME_DIR . 'inc/convert-drawn.php';
require_once CI_THEME_DIR . 'inc/expo-pages.php';
require_once CI_THEME_DIR . 'inc/section-patterns.php';
require_once CI_THEME_DIR . 'inc/convert-admin.php';
require_once CI_THEME_DIR . 'inc/blocks.php';
require_once CI_THEME_DIR . 'inc/event-page.php';
require_once CI_THEME_DIR . 'inc/pathway-page.php';
require_once CI_THEME_DIR . 'inc/setup.php';
require_once CI_THEME_DIR . 'inc/snapshot.php';
require_once CI_THEME_DIR . 'inc/updater.php';
CI_GitHub_Updater::register( 'theme', get_template(), 'careers-industry.zip', wp_get_theme( get_template() )->get( 'Version' ), 'Careers & Industry' );
