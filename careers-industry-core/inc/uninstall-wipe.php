<?php
/**
 * Everything the plugin stores, removed (1.26.0). Runs from uninstall.php when "Also delete all of its data" is on
 * (Settings › Personal data), so it doesn't rely on the rest of the plugin being loaded: posts, terms and roles are
 * removed with direct queries (the plugin's post types and taxonomy aren't registered then).
 *
 * Not removed: the theme's settings and the site's pages (they're the site's content), and WordPress user accounts
 * (only the plugin's roles go; people with them are given the Subscriber role). The theme's page snapshots (posts of
 * type ci_snap, theme inc/snapshot.php) and a converted page's content from before (ci_conv_before, theme
 * inc/convert-admin.php) go with the plugin's posts, and their records in the pages' meta (CIC_WIPE_PAGE_META) too:
 * a snapshot is a copy of a drawn page, taken again, and Restore still has the page's revision.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The plugin's post types (and the theme's page snapshots and content from before conversion), roles, tables and cron hooks. */
const CIC_WIPE_POST_TYPES = [ 'ci_adv_request', 'ci_inquiry', 'ci_org', 'ci_job_sub', 'ci_proposal', 'ci_portfolio', 'ci_employer', 'ci_community', 'ci_alumni', 'ci_pathway', 'ci_role', 'ci_industry', 'ci_event', 'ci_snap', 'ci_conv_before', 'ci_contact', 'ci_touchpoint', 'ci_rel_note', 'ci_task', 'ci_plan_tpl', 'ci_knowledge', 'ci_job' ];
const CIC_WIPE_ROLES      = [ 'ci_pending', 'ci_student', 'ci_faculty', 'ci_employer', 'ci_community', 'ci_alumni' ];
const CIC_WIPE_CAPS       = [ 'cic_manage_accounts', 'cic_events', 'cic_track_jobs', 'cic_submit_jobs', 'cic_propose', 'cic_directory', 'cic_invite' ];
const CIC_WIPE_TABLES     = [ 'cic_log', 'cic_consent', 'cic_signups', 'cic_mailq', 'cic_invites', 'cic_rev_events', 'cic_rev_reviewers', 'cic_rev_sessions', 'cic_rev_waitlist', 'cic_rev_answers', 'cic_expo_expos', 'cic_expo_packages', 'cic_expo_regs', 'cic_expo_reps', 'cic_expo_attendees', 'cic_expo_spaces', 'cic_expo_entries', 'cic_expo_items', 'cic_expo_people', 'cic_expo_pitches', 'cic_expo_choices', 'cic_expo_surveys', 'cic_expo_answers', 'cic_expo_returns' ];
const CIC_WIPE_CRON       = [ 'cic_cron_feeds', 'cic_cron_advising', 'cic_acct_mailq', 'cic_acct_daily', 'cic_expo_daily', 'cic_expo_hourly', 'cic_rev_hourly', 'cic_adv_refresh', 'cic_jobs_refresh', 'cic_trends_read', 'cic_ev_refresh', 'cic_analytics_flush', 'cic_analytics_erase' ];
/** The meta those posts leave on the site's pages: a snapshot's record, and the old places of a snapshot and of the content from before. */
const CIC_WIPE_PAGE_META = [ '_ci_snapshot_info', '_ci_snapshot', '_ci_conv_before', '_cic_policy_adopted' ];
/** Option names the plugin uses (LIKE patterns, underscores escaped): its settings, its transients, the shared updater's. */
const CIC_WIPE_OPTION_LIKE = [ 'cic\_%', '\_transient\_cic\_%', '\_transient\_timeout\_cic\_%', '\_site\_transient\_ci\_gh\_%', '\_site\_transient\_timeout\_ci\_gh\_%' ];

/**
 * The private files folder this site used: the one files.php recorded, only if it still carries this site's mark
 * (so a folder shared with another site, or one an administrator pointed somewhere else, is never removed) and isn't
 * a link. An empty list when there's nothing safe to remove.
 */
function cic_wipe_private_dirs() {
	$mark = 'careers-industry-core ' . md5( (string) get_option( 'siteurl' ) );
	$dirs = array_filter( [ (string) get_option( 'cic_private_dir_used' ) ] );
	if ( ! $dirs ) { // recorded nowhere (a site that hasn't opened wp-admin since 1.26): the usual places, by their mark
		if ( defined( 'CIC_PRIVATE_DIR' ) ) {
			$dirs[] = rtrim( CIC_PRIVATE_DIR, '/\\' );
		}
		$dirs[] = dirname( untrailingslashit( ABSPATH ) ) . '/cic-private';
		$up     = wp_upload_dir( null, false );
		$dirs[] = $up['basedir'] . '/cic-private';
	}
	$out = [];
	foreach ( array_unique( $dirs ) as $d ) {
		if ( is_dir( $d ) && ! is_link( $d ) && is_file( $d . '/.cic-private' ) && (string) file_get_contents( $d . '/.cic-private' ) === $mark ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local marker file
			$out[] = $d;
		}
	}
	return $out;
}
/** Delete a folder and what's in it (links inside are removed, never followed). */
function cic_wipe_rmdir( $dir ) {
	try {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $it as $f ) {
			if ( $f->isDir() && ! $f->isLink() ) {
				@rmdir( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			} else {
				@unlink( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
	} catch ( Exception $e ) {
		return false; // an unreadable folder: leave what's left
	}
	return @rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
}
/**
 * How many PostHog deletions are still waiting (cic_analytics_forget(), inc/analytics.php). They are options the wipe
 * would remove, so uninstall.php doesn't wipe while any waits: the data stays, and a reinstall finishes the deletions.
 */
function cic_wipe_waiting_erasures() {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s", 'cic\_analytics\_del\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a count of the plugin's own options
}
/** WHERE clause matching the plugin's option names. */
function cic_wipe_option_where() {
	global $wpdb;
	return implode( ' OR ', array_map( fn( $p ) => $wpdb->prepare( 'option_name LIKE %s', $p ), CIC_WIPE_OPTION_LIKE ) );
}

/**
 * Remove all of the plugin's data. With $dry, nothing is removed: returns what would be.
 *
 * @return array [ 'tables' => [], 'posts' => n, 'post_types' => [], 'terms' => n, 'roles' => [], 'options' => n, 'user_meta' => n, 'folders' => [], 'pages' => n ]
 */
function cic_uninstall_wipe( $dry = false ) {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- the plugin's own data, by fixed lists
	if ( ! $dry ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a large site's data in one go
		}
		wp_raise_memory_limit( 'admin' );
	}
	$out = [];

	// Tables
	$out['tables'] = [];
	foreach ( CIC_WIPE_TABLES as $t ) {
		$name = $wpdb->prefix . $t;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) === $name ) {
			$out['tables'][] = $name;
			if ( ! $dry ) {
				$wpdb->query( "DROP TABLE IF EXISTS `{$name}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
			}
		}
	}

	// Posts of the plugin's types, with their meta and term links; the policy pages it created
	$types             = "'" . implode( "','", array_map( 'esc_sql', CIC_WIPE_POST_TYPES ) ) . "'";
	$pages             = array_filter( array_map( 'intval', (array) get_option( 'cic_policy_pages', [] ) ), fn( $id ) => $id > 0 && ! get_post_meta( $id, '_cic_policy_adopted', true ) ); // a page the site already had was adopted, not created: it stays
	$out['post_types'] = CIC_WIPE_POST_TYPES;
	$out['posts']      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ($types)" );
	$out['pages']      = count( $pages );
	if ( ! $dry ) {
		// revisions and attachments of these posts go too (their parent)
		$ids = "SELECT ID FROM (SELECT ID FROM {$wpdb->posts} WHERE post_type IN ($types) OR post_parent IN (SELECT ID FROM {$wpdb->posts} WHERE post_type IN ($types)) AND post_type = 'revision') x";
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ($ids)" );
		$wpdb->query( "DELETE FROM {$wpdb->term_relationships} WHERE object_id IN ($ids)" );
		$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID IN ($ids)" );
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ('" . implode( "','", array_map( 'esc_sql', CIC_WIPE_PAGE_META ) ) . "')" );
		foreach ( $pages as $id ) {
			wp_delete_post( (int) $id, true ); // ordinary pages: WordPress removes them its own way
		}
		clean_post_cache( 0 );
	}

	// Majors and Contact tags (taxonomies ci_major and ci_contact_tag: not registered while uninstalling, so removed directly)
	$tt           = $wpdb->get_results( $wpdb->prepare( "SELECT term_taxonomy_id, term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy IN ( %s, %s )", 'ci_major', 'ci_contact_tag' ) );
	$out['terms'] = count( $tt );
	if ( ! $dry && $tt ) {
		$ttids = implode( ',', array_map( fn( $r ) => (int) $r->term_taxonomy_id, $tt ) );
		$tids  = implode( ',', array_map( fn( $r ) => (int) $r->term_id, $tt ) );
		$wpdb->query( "DELETE FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN ($ttids)" );
		$wpdb->query( "DELETE FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id IN ($ttids)" );
		// a term is removed only if no other taxonomy still uses it
		$wpdb->query( "DELETE t FROM {$wpdb->terms} t LEFT JOIN {$wpdb->term_taxonomy} x ON x.term_id = t.term_id WHERE t.term_id IN ($tids) AND x.term_id IS NULL" );
		$wpdb->query( "DELETE m FROM {$wpdb->termmeta} m LEFT JOIN {$wpdb->terms} t ON t.term_id = m.term_id WHERE m.term_id IN ($tids) AND t.term_id IS NULL" );
		wp_cache_delete( 'last_changed', 'terms' );
	}

	// Roles and capabilities (anyone with a plugin role becomes a Subscriber), a batch at a time
	$out['roles'] = array_values( array_filter( CIC_WIPE_ROLES, fn( $r ) => (bool) get_role( $r ) ) );
	if ( ! $dry ) {
		foreach ( $out['roles'] as $r ) {
			do {
				$batch = get_users(
					[
						'role'        => $r,
						'fields'      => 'ID',
						'number'      => 200,
						'count_total' => false,
					]
				);
				foreach ( $batch as $uid ) {
					$u = new WP_User( $uid );
					$u->remove_role( $r );
					if ( ! $u->roles ) {
						$u->add_role( 'subscriber' );
					}
				}
			} while ( count( $batch ) === 200 );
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
	$where            = cic_wipe_option_where();
	$out['user_meta'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", 'cic\_%' ) );
	$out['options']   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE $where" );
	$folders          = cic_wipe_private_dirs(); // read before the options that record the folder go
	if ( ! $dry ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", 'cic\_%' ) );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE $where" );
		wp_cache_flush();
	}
	// phpcs:enable

	// Scheduled tasks
	if ( ! $dry ) {
		foreach ( CIC_WIPE_CRON as $h ) {
			wp_clear_scheduled_hook( $h );
		}
	}

	// The private files folder (resumes, portfolios, photos): only this site's, by its mark
	$out['folders'] = $folders;
	if ( ! $dry ) {
		foreach ( $folders as $d ) {
			cic_wipe_rmdir( $d );
		}
	}

	// The compression and caching rules it added to .htaccess (the same file security.php writes)
	if ( ! $dry ) {
		$f = ABSPATH . '.htaccess';
		if ( function_exists( 'insert_with_markers' ) && is_file( $f ) && is_writable( $f ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
			insert_with_markers( $f, 'Careers & Industry', [] );
		}
	}
	return $out;
}
