<?php
/**
 * Everything the plugin stores, removed (1.26.0). Runs from uninstall.php when "Also delete all of its data" is on
 * (Settings › Personal data), so it doesn't rely on the rest of the plugin being loaded.
 *
 * Not removed: the theme's settings and the site's pages (they're the site's content), and WordPress user accounts
 * (only the plugin's roles go; people with them are given the Subscriber role).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The plugin's post types, roles, tables and cron hooks. */
const CIC_WIPE_POST_TYPES = [ 'ci_adv_request', 'ci_inquiry', 'ci_org', 'ci_job_sub', 'ci_proposal', 'ci_portfolio', 'ci_employer', 'ci_community', 'ci_alumni', 'ci_role', 'ci_industry' ];
const CIC_WIPE_ROLES      = [ 'ci_pending', 'ci_student', 'ci_faculty', 'ci_employer', 'ci_community', 'ci_alumni' ];
const CIC_WIPE_CAPS       = [ 'cic_manage_accounts', 'cic_events', 'cic_track_jobs', 'cic_submit_jobs', 'cic_propose', 'cic_directory', 'cic_invite' ];
const CIC_WIPE_TABLES     = [ 'cic_log', 'cic_consent', 'cic_signups', 'cic_mailq', 'cic_invites' ];
const CIC_WIPE_CRON       = [ 'cic_cron_feeds', 'cic_cron_advising', 'cic_acct_mailq', 'cic_acct_daily', 'cic_adv_refresh', 'cic_jobs_refresh', 'cic_ev_refresh' ];

/** The private files folders that exist (the same places files.php looks, without creating any). */
function cic_wipe_private_dirs() {
	$c = [];
	if ( defined( 'CIC_PRIVATE_DIR' ) ) {
		$c[] = rtrim( CIC_PRIVATE_DIR, '/\\' );
	}
	$c[] = dirname( untrailingslashit( ABSPATH ) ) . '/cic-private';
	$up  = wp_upload_dir( null, false );
	$c[] = $up['basedir'] . '/cic-private';
	return array_values( array_unique( array_filter( $c, 'is_dir' ) ) );
}
/** Delete a folder and what's in it. */
function cic_wipe_rmdir( $dir ) {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $it as $f ) {
		if ( $f->isDir() && ! $f->isLink() ) {
			@rmdir( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		} else {
			@unlink( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
	}
	@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
}

/**
 * Remove all of the plugin's data. With $dry, nothing is removed: returns what would be.
 *
 * @return array [ 'tables' => [], 'posts' => n, 'post_types' => [], 'terms' => n, 'roles' => [], 'options' => n, 'user_meta' => n, 'folders' => [], 'pages' => n ]
 */
function cic_uninstall_wipe( $dry = false ) {
	global $wpdb;
	$out = [];

	// Tables
	$out['tables'] = [];
	foreach ( CIC_WIPE_TABLES as $t ) {
		$name = $wpdb->prefix . $t;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) === $name ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$out['tables'][] = $name;
			if ( ! $dry ) {
				$wpdb->query( "DROP TABLE IF EXISTS `{$name}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.SchemaChange -- the plugin's own table
			}
		}
	}

	// Posts of the plugin's types, with their meta; the policy pages it created
	$ids               = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('" . implode( "','", array_map( 'esc_sql', CIC_WIPE_POST_TYPES ) ) . "')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- fixed list
	$pages             = array_filter( array_map( 'intval', (array) get_option( 'cic_policy_pages', [] ) ) );
	$out['post_types'] = CIC_WIPE_POST_TYPES;
	$out['posts']      = count( $ids );
	$out['pages']      = count( $pages );
	if ( ! $dry ) {
		foreach ( array_merge( $ids, $pages ) as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}

	// Majors (taxonomy)
	$terms        = $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", 'ci_major' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$out['terms'] = count( $terms );
	if ( ! $dry ) {
		foreach ( $terms as $t ) {
			wp_delete_term( (int) $t, 'ci_major' );
		}
	}

	// Roles and capabilities (anyone with a plugin role becomes a Subscriber)
	$out['roles'] = array_values( array_filter( CIC_WIPE_ROLES, fn( $r ) => (bool) get_role( $r ) ) );
	if ( ! $dry ) {
		foreach ( $out['roles'] as $r ) {
			foreach ( get_users(
				[
					'role'   => $r,
					'fields' => 'ID',
				]
			) as $uid ) {
				$u = new WP_User( $uid );
				$u->remove_role( $r );
				if ( ! $u->roles ) {
					$u->add_role( 'subscriber' );
				}
			}
			remove_role( $r );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( CIC_WIPE_CAPS as $cap ) {
				$admin->remove_cap( $cap );
			}
		}
	}

	// User meta, options and transients
	$out['user_meta'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", 'cic\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$out['options']   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", 'cic\_%', '\_transient\_%cic\_%', '\_site\_transient\_ci\_gh\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( ! $dry ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", 'cic\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", 'cic\_%', '\_transient\_%cic\_%', '\_site\_transient\_ci\_gh\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_flush();
	}

	// Scheduled tasks
	if ( ! $dry ) {
		foreach ( CIC_WIPE_CRON as $h ) {
			wp_clear_scheduled_hook( $h );
		}
	}

	// The private files folder (resumes, portfolios, photos)
	$out['folders'] = cic_wipe_private_dirs();
	if ( ! $dry ) {
		foreach ( $out['folders'] as $d ) {
			cic_wipe_rmdir( $d );
		}
	}

	// The compression and caching rules it added to .htaccess
	if ( ! $dry ) {
		$f = ( function_exists( 'get_home_path' ) ? get_home_path() : ABSPATH ) . '.htaccess';
		if ( function_exists( 'insert_with_markers' ) && is_file( $f ) && is_writable( $f ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
			insert_with_markers( $f, 'Careers & Industry', [] );
		}
	}
	return $out;
}
