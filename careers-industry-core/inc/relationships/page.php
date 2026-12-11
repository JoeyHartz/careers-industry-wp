<?php
/**
 * Relationships: the Relationships page, its menu item and its assets. Staff-only.
 *
 * The page is a shell: a heading, the six tabs, the search box, the bars for segments and filters, a count line, the list
 * region and an empty side panel. assets/relationships.js fills it from GET ci/v1/rel/index (inc/relationships/rest.php)
 * and assets/relationships-panel.js draws the panel, assets/relationships-tasks.js the My tasks tab and assets/relationships-import.js the Import and export tab and assets/relationships-plans.js the Plan templates tab and assets/relationships-people.js the Contacts tab's To link list and assets/relationships-saved.js the Saved jobs tab. Only someone with cic_manage_relationships (an Administrator given
 * Manage relationships, with the module on) sees the menu item or can open the page.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Adds "Relationships" under Careers & Industry, for Manage relationships. admin-menu.php's $order puts it after Accounts. */
function cic_rel_page_menu(): void {
	add_submenu_page( 'cic-collections', 'Relationships', 'Relationships', 'cic_manage_relationships', 'cic-relationships', 'cic_rel_page' );
}
add_action( 'admin_menu', 'cic_rel_page_menu' );

/** What the script needs before it runs, as window.cicRel: the routes, the vocabularies, and for tasks the signed-in person (me), who can be assigned (staff), the Events and Expos a task can be about (events, expos), and feed, which is true (the calendar link route exists), and plans (the self-ticking checks and the Plan templates as { id, title }). */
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
	];
}

/** Loads the page's scripts (the lists, the side panel, My tasks, the Import and export tab, Plan templates, the To link list, then the Saved jobs tab), style and config, on the Relationships page only. */
function cic_rel_page_assets( string $hook ): void {
	if ( get_plugin_page_hook( 'cic-relationships', 'cic-collections' ) !== $hook ) {
		return;
	}
	wp_enqueue_style( 'cic-relationships', CIC_URL . 'assets/relationships.css', [], CIC_VERSION );
	// Prototype: the Knowledge tab's variants load first, and only while ?variant= is in the address.
	$proto = isset( $_GET['variant'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $proto ) {
		wp_enqueue_style( 'cic-relationships-prototype', CIC_URL . 'assets/relationships-prototype-knowledge.css', [ 'cic-relationships' ], CIC_VERSION );
		wp_enqueue_script( 'cic-relationships-prototype', CIC_URL . 'assets/relationships-prototype-knowledge.js', [], CIC_VERSION, true );
	}
	wp_enqueue_script( 'cic-relationships', CIC_URL . 'assets/relationships.js', $proto ? [ 'cic-relationships-prototype' ] : [], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-panel', CIC_URL . 'assets/relationships-panel.js', [ 'cic-relationships' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-tasks', CIC_URL . 'assets/relationships-tasks.js', [ 'cic-relationships' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-import', CIC_URL . 'assets/relationships-import.js', [ 'cic-relationships' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-plans', CIC_URL . 'assets/relationships-plans.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-people', CIC_URL . 'assets/relationships-people.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true );
	wp_enqueue_script( 'cic-relationships-saved', CIC_URL . 'assets/relationships-saved.js', [ 'cic-relationships', 'cic-relationships-panel' ], CIC_VERSION, true );
	wp_add_inline_script( 'cic-relationships', 'window.cicRel = ' . wp_json_encode( cic_rel_page_config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'cic_rel_page_assets' );

/** The page's shell. The lists and their counts are drawn by relationships.js. */
function cic_rel_page(): void {
	if ( ! current_user_can( 'cic_manage_relationships' ) ) {
		wp_die( esc_html( 'Sorry, you are not allowed to access this page.' ), 403 );
	}
	$search = 'Search Organizations and Contacts by name, email or employer';
	?>
	<div class="wrap cic-rel" id="cic-rel">
		<h1>Relationships</h1>
		<div class="nav-tab-wrapper cic-rel__tabs" role="tablist" aria-label="Lists">
			<button type="button" class="nav-tab" role="tab" id="cic-rel-tab-tasks" data-tab="tasks" aria-selected="false" aria-controls="cic-rel-tasks" tabindex="-1">My tasks</button>
			<button type="button" class="nav-tab nav-tab-active" role="tab" id="cic-rel-tab-orgs" data-tab="orgs" aria-selected="true" aria-controls="cic-rel-body">Organizations</button>
			<button type="button" class="nav-tab" role="tab" id="cic-rel-tab-contacts" data-tab="contacts" aria-selected="false" aria-controls="cic-rel-body" tabindex="-1">Contacts</button>
			<button type="button" class="nav-tab" role="tab" id="cic-rel-tab-io" data-tab="io" aria-selected="false" aria-controls="cic-rel-io" tabindex="-1">Import and export</button>
			<button type="button" class="nav-tab" role="tab" id="cic-rel-tab-plans" data-tab="plans" aria-selected="false" aria-controls="cic-rel-plans" tabindex="-1">Plan templates</button>
			<button type="button" class="nav-tab" role="tab" id="cic-rel-tab-saved" data-tab="saved" aria-selected="false" aria-controls="cic-rel-saved" tabindex="-1">Saved jobs</button>
			<?php if ( isset( $_GET['variant'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- prototype ?>
			<button type="button" class="nav-tab" role="tab" id="cic-rel-tab-knowledge" data-tab="knowledge" aria-selected="false" aria-controls="cic-rel-knowledge" tabindex="-1">Knowledge</button>
			<?php endif; ?>
		</div>
		<div class="cic-rel__body" id="cic-rel-body" role="tabpanel" aria-labelledby="cic-rel-tab-orgs">
			<div class="cic-rel__search">
				<label for="cic-rel-q" class="screen-reader-text"><?php echo esc_html( $search ); ?></label>
				<input type="search" id="cic-rel-q" class="cic-rel__q" placeholder="<?php echo esc_attr( $search ); ?>" autocomplete="off" spellcheck="false">
			</div>
			<div class="cic-rel__bars" id="cic-rel-bars"></div>
			<p class="cic-rel__count" id="cic-rel-count" role="status"></p>
			<div class="cic-rel__list" id="cic-rel-list">
				<p class="cic-rel__empty" id="cic-rel-loading">Loading…</p>
				<noscript><p>This page needs JavaScript. Turn it on in your browser, then reload the page.</p></noscript>
			</div>
		</div>
		<div class="cic-rel__tasks" id="cic-rel-tasks" role="tabpanel" aria-labelledby="cic-rel-tab-tasks" hidden>
			<div id="cic-rel-tasks-main"></div>
			<section id="cic-rel-feed" hidden></section>
		</div>
		<div class="cic-rel__io" id="cic-rel-io" role="tabpanel" aria-labelledby="cic-rel-tab-io" hidden></div>
		<div class="cic-rel__plans" id="cic-rel-plans" role="tabpanel" aria-labelledby="cic-rel-tab-plans" hidden></div>
		<div class="cic-rel__saved" id="cic-rel-saved" role="tabpanel" aria-labelledby="cic-rel-tab-saved" hidden></div>
		<div class="cic-rel__knowledge" id="cic-rel-knowledge" role="tabpanel" aria-labelledby="cic-rel-tab-knowledge" hidden></div><?php // prototype ?>
		<div class="cic-rel__scrim" id="cic-rel-scrim" hidden></div>
		<div class="cic-rel__panel" id="cic-rel-panel" role="dialog" aria-modal="true" aria-labelledby="cic-rel-p-name" hidden></div>
	</div>
	<?php
}
