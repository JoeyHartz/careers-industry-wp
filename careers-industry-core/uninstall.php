<?php
/**
 * Deleting the plugin (Plugins › Delete). Its data stays unless Settings › Personal data ›
 * "Also delete all of its data" was turned on; then everything it stored is removed (inc/uninstall-wipe.php), unless
 * a PostHog deletion is still waiting.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
if ( ! get_option( 'cic_uninstall_wipe' ) ) {
	return;
}
require_once __DIR__ . '/inc/uninstall-wipe.php';
if ( cic_wipe_waiting_erasures() ) {
	return; // PostHog deletions still wait: wiping would drop them, so the data stays and a reinstall finishes them
}
cic_uninstall_wipe();
