<?php
/**
 * Relationships: the app that draws Organizations' lists and pages, and its assets. Staff-only.
 *
 * The app is a shell (cic_rel_shell()), drawn inside Partners' tabs (cic_orgs_hub()), the Knowledge menu (cic_knowledge_hub()), Jobs › Saved and New prospects (cic_jobs_hub()) and Events › Plan templates: the search box, the bars for segments and filters, a count line, the list
 * region and an empty side panel. assets/relationships.js fills it from GET ci/v1/rel/index (inc/relationships/rest.php)
 * and assets/relationships-panel.js draws the panel, assets/relationships-tasks.js the Tasks tab and assets/relationships-import.js the Import and export tab and assets/relationships-plans.js the Plan templates tab and assets/relationships-people.js the Contacts tab's To link list and assets/relationships-saved.js Jobs › Saved and New prospects and assets/relationships-knowledge.js the Knowledge pages. Every Administrator sees the Organizations list and each
 * Organization's panel (without anything about relationships); the other tabs are for Manage relationships only.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tabs of Partners the Relationships app draws (2026-12-14, admin redesign step 3), each a page of its own in the
 * menu: tab => [ label, whether it needs Manage relationships ]. Organizations is the one list every Administrator
 * sees; the rest are relationship work. Plan templates is Events' tab (cic_events_hub()), and Knowledge is a menu of its
 * own since 2026-12-15 (cic_knowledge_hub(), the app's 'knowledge' tab), as is Jobs (cic_jobs_hub(): its Saved and New
 * prospects are the app's 'saved' tab). Proposals and Settings are Partners' other tabs, drawn in PHP (cic_orgs_hub()).
 */
const CIC_REL_APP_TABS = [
	'orgs'     => [ 'Organizations', false ],
	'contacts' => [ 'Contacts', true ],
	'tasks'    => [ 'Tasks', true ],
	'io'       => [ 'Import and export', true ],
];

/** Whether the screen showing is one the app draws: a tab of Partners in CIC_REL_APP_TABS, or, for Manage relationships, Knowledge, Jobs › Saved and New prospects, or Events › Plan templates. */
function cic_rel_app_here( string $hook ): bool {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which screen is showing
	$tab = sanitize_key( $_GET['tab'] ?? '' );
	if ( 'toplevel_page_cic-orgs' === $hook ) {
		return '' === $tab || isset( CIC_REL_APP_TABS[ $tab ] );
	}
	if ( 'toplevel_page_cic-knowledge' === $hook ) {
		return cic_rel_can();
	}
	if ( 'toplevel_page_cic-jobs' === $hook ) { // Jobs opens on Active (2026-12-15), so Saved has its tab in the address
		return cic_rel_can() && in_array( $tab, [ 'saved', 'prospects' ], true );
	}
	return 'toplevel_page_cic-events' === $hook && 'plans' === $tab && cic_rel_can();
}

/** What the script needs before it runs, as window.cicRel: the routes, the vocabularies, and for tasks the signed-in person (me), who can be assigned (staff), the Events and Expos a task can be about (events, expos), and feed, which is true (the calendar link route exists), trashUrl (the Organizations in the Trash) and bulkMax (the most one Bulk action takes), and plans (the self-ticking checks and the Plan templates as { id, title }), and for the Knowledge tab kp (the kinds, and the Events and Expos a page can link to). */
function cic_rel_page_config(): array {
	return [
		'rest'        => esc_url_raw( rest_url( 'ci/v1/' ) ),
		'nonce'       => wp_create_nonce( 'wp_rest' ),
		'today'       => wp_date( 'Y-m-d' ),
		'kinds'       => CIC_TP_KINDS,
		'rels'        => CIC_REL_VALUES,
		'degrees'     => CIC_ACCT_MAJORS,
		'types'       => [
			'employer'  => 'Employer',
			'community' => 'Community',
		],
		'editOrg'     => admin_url( 'post.php?action=edit&post=' ),
		'editContact' => admin_url( 'post.php?action=edit&post=' ),
		'me'          => get_current_user_id(),
		'staff'       => cic_task_staff(),
		'events'      => cic_task_events(),
		'expos'       => cic_task_expos(),
		'feed'        => true,
		'full'        => cic_rel_can(),
		'trashUrl'    => admin_url( 'edit.php?post_type=ci_org&post_status=trash' ),
		'bulkMax'     => cic_rel_bulk_max(),
		'plans'       => [
			'checks'    => CIC_PLAN_CHECKS,
			'templates' => array_map(
				fn( array $t ) => [
					'id'    => $t['id'],
					'title' => $t['title'],
				],
				cic_plan_templates()
			),
		],
		'io'          => [
			'kinds'   => CIC_IMP_KINDS,
			'columns' => cic_imp_columns(),
		],
		'kp'          => [
			'kinds'  => CIC_KP_KINDS,
			'events' => cic_kp_events(),
			'expos'  => cic_kp_expos(),
		],
	];
}

/** Loads the app's scripts (the lists, their Bulk actions, the side panel, Tasks, the Import and export tab, Plan templates, the To link list, Jobs › Saved and New prospects, then the Knowledge tab), style and config, on the screens the app draws (cic_rel_app_here()) only. */
function cic_rel_page_assets( string $hook ): void {
	if ( ! cic_rel_app_here( $hook ) ) {
		return;
	}
	wp_enqueue_style( 'cic-relationships', CIC_URL . 'assets/relationships.css', [], CIC_VERSION );
	wp_enqueue_script( 'cic-relationships', CIC_URL . 'assets/relationships.js', [], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-bulk', CIC_URL . 'assets/relationships-bulk.js', [ 'cic-relationships' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-panel', CIC_URL . 'assets/relationships-panel.js', [ 'cic-relationships' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-tasks', CIC_URL . 'assets/relationships-tasks.js', [ 'cic-relationships' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-import', CIC_URL . 'assets/relationships-import.js', [ 'cic-relationships' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-plans', CIC_URL . 'assets/relationships-plans.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-people', CIC_URL . 'assets/relationships-people.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-saved', CIC_URL . 'assets/relationships-saved.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-knowledge', CIC_URL . 'assets/relationships-knowledge.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true );
	wp_add_inline_script( 'cic-relationships', 'window.cicRel = ' . wp_json_encode( cic_rel_page_config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'cic_rel_page_assets' );

/**
 * The app's shell, drawn inside a tab of Partners (or Knowledge, Jobs › Saved and New prospects, or Events › Plan templates): the search box, the bars for
 * segments and filters, the Bulk actions bar and its notice (assets/relationships-bulk.js), a count line, the list region and an empty side panel, then a region for each of the other tabs.
 * The tab rows are the menu's and cic_hub_nav()'s, so the shell has none: relationships.js opens the tab the address
 * names. Without Manage relationships the search finds Organizations only.
 */
function cic_rel_shell(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html( 'Sorry, you are not allowed to access this page.' ), 403 );
	}
	$search = cic_rel_can() ? 'Search Organizations and Contacts by name, email or employer' : 'Search Organizations by name, email domain or member';
	?>
	<div class="cic-rel" id="cic-rel">
		<div class="cic-rel__body" id="cic-rel-body">
			<div class="cic-rel__search">
				<label for="cic-rel-q" class="screen-reader-text"><?php echo esc_html( $search ); ?></label>
				<input type="search" id="cic-rel-q" class="cic-rel__q" placeholder="<?php echo esc_attr( $search ); ?>" autocomplete="off" spellcheck="false">
			</div>
			<div class="cic-rel__bars" id="cic-rel-bars"></div>
			<div class="cic-rel__bulk" id="cic-rel-bulk" hidden></div>
			<div class="cic-rel__notice" id="cic-rel-notice" tabindex="-1" aria-live="polite" hidden></div>
			<p class="cic-rel__count" id="cic-rel-count" role="status"></p>
			<div class="cic-rel__list" id="cic-rel-list">
				<p class="cic-rel__empty" id="cic-rel-loading">Loading…</p>
				<noscript><p>This page needs JavaScript. Turn it on in your browser, then reload the page.</p></noscript>
			</div>
		</div>
		<div class="cic-rel__tasks" id="cic-rel-tasks" hidden>
			<div id="cic-rel-tasks-main"></div>
			<section id="cic-rel-feed" hidden></section>
		</div>
		<div class="cic-rel__io" id="cic-rel-io" hidden></div>
		<div class="cic-rel__plans" id="cic-rel-plans" hidden></div>
		<div class="cic-rel__saved" id="cic-rel-saved" hidden></div>
		<div class="cic-rel__knowledge" id="cic-rel-knowledge" hidden></div>
		<div class="cic-rel__scrim" id="cic-rel-scrim" hidden></div>
		<div class="cic-rel__panel" id="cic-rel-panel" role="dialog" aria-modal="true" aria-labelledby="cic-rel-p-name" hidden></div>
	</div>
	<?php
}
