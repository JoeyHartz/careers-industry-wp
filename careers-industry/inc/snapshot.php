<?php
/**
 * Page snapshots: server-rendered page content.
 *
 * Every page is drawn by site.js, so without a snapshot <main> is empty until the script runs. A snapshot is the HTML
 * site.js drew for the page, captured in a browser and stored with the page, so the server can print real content
 * (for search engines, link previews, screen readers and anyone whose script fails). site.js replaces it as soon as it runs.
 *
 * Where it's kept (P3): its HTML in a private post of its own (type ci_snap, a child of the page, the HTML in its
 * content), so the page's post meta, which a menu loads for every page it links to, stays small; only its record
 * (_ci_snapshot_info) is post meta. A snapshot stored in post meta (_ci_snapshot) before then moves the first time
 * it's read. Deleting the page deletes it; so does the Core plugin's "delete all of its data".
 *
 * How a snapshot is made: the page is opened (in a hidden frame, by the block editor after a save or by
 * Appearance › Page snapshots) with ?ci_snapshot=<nonce>. The page then renders as an anonymous visitor would see it
 * (no account data, nothing from the browser's storage), and site.js posts the HTML it drew to /ci/v1/snapshot.
 *
 * Trust: only people who may post unfiltered HTML (Administrators and Editors on a single site, Super Admins on a
 * network) can store a snapshot, the same people WordPress already lets put any HTML in a page. A snapshot is printed
 * only while it matches the page's current content; live lists in it (jobs, events, open advising times) show what
 * they were when it was taken.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CI_SNAP_META = '_ci_snapshot'; // where a snapshot was kept before P3: read once, moved to its own post
const CI_SNAP_INFO = '_ci_snapshot_info'; // [ sig, v, at ]: what the checks need, without the snapshot's HTML
const CI_SNAP_MAX  = 2 * MB_IN_BYTES;
const CI_SNAP_TYPE = 'ci_snap'; // the private post holding a page's snapshot (its post_parent is the page)

/* The snapshots' own post type: private, never shown, queried, exported or listed anywhere. */
add_action(
	'init',
	function () {
		register_post_type(
			CI_SNAP_TYPE,
			[
				'label'            => 'Page snapshots',
				'public'           => false,
				'rewrite'          => false,
				'query_var'        => false,
				'can_export'       => false,
				'delete_with_user' => false,
				'supports'         => false,
			]
		);
	}
);

/** What a snapshot must match to be printed: the page's content, title and excerpt, and wording it shows from another page. */
function ci_snapshot_sig( $post ) {
	static $memo = [];
	$post        = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$key = $post->ID . ':' . md5( $post->post_content . '|' . $post->post_title . '|' . $post->post_excerpt ); // each section's place asks
	if ( isset( $memo[ $key ] ) ) {
		return $memo[ $key ];
	}
	$shared              = function_exists( 'ci_shared_text_for' ) ? ci_shared_text_for( $post ) : [];
	return $memo[ $key ] = md5( $post->post_content . '|' . $post->post_title . '|' . $post->post_excerpt . ( $shared ? '|' . wp_json_encode( $shared ) : '' ) );
}

/** Who may take snapshots. */
function ci_snapshot_can( $post_id ) {
	return current_user_can( 'unfiltered_html' ) && current_user_can( 'edit_post', $post_id );
}

/** The page's stored snapshot: [ html, mounts, sig, v (theme version), at ] or null. Read once per request. */
function ci_snapshot_get( $post_id ) {
	$post_id = (int) $post_id;
	$memo    = &ci_snapshot_memo();
	if ( ! array_key_exists( $post_id, $memo ) ) {
		$memo[ $post_id ] = ci_snapshot_load( $post_id );
	}
	return $memo[ $post_id ];
}
/** The snapshots read or written in this request: [ page id => snapshot or null ]. */
function &ci_snapshot_memo() {
	static $memo = [];
	return $memo;
}
/** The ids of the page's snapshot posts, newest first (one, unless two requests stored its first at once). */
function ci_snapshot_posts( $post_id ) {
	global $wpdb;
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_parent = %d ORDER BY ID DESC", CI_SNAP_TYPE, (int) $post_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a page's snapshot posts, when one is stored or deleted
}
/** The snapshot in the page's newest snapshot post, or null. */
function ci_snapshot_read_post( $post_id ) {
	global $wpdb;
	$raw = $wpdb->get_var( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE post_type = %s AND post_parent = %d ORDER BY ID DESC LIMIT 1", CI_SNAP_TYPE, (int) $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one row, read once per request (ci_snapshot_get)
	$s   = null !== $raw ? json_decode( (string) $raw, true ) : null;
	return is_array( $s ) && isset( $s['html'], $s['sig'] ) ? $s : null;
}
/** Read the page's snapshot from its post; one still in post meta (stored before P3) is moved there first. */
function ci_snapshot_load( $post_id ) {
	$s = ci_snapshot_read_post( $post_id );
	if ( $s ) {
		return $s;
	}
	$s = get_post_meta( $post_id, CI_SNAP_META, true );
	if ( ! is_array( $s ) || ! isset( $s['html'], $s['sig'] ) ) {
		return null;
	}
	// a capture may have stored a new snapshot since this request read the old meta: that one wins, never overwritten
	$now = ci_snapshot_read_post( $post_id );
	if ( $now ) {
		return $now;
	}
	ci_snapshot_put( $post_id, $s ); // moved: its own post, and the meta deleted
	return $s;
}
/**
 * Store the page's snapshot ([ html, mounts, sig, v, at ]) in its own post, and drop one left in post meta. The HTML is
 * written to the post's content directly, so no content filter can change it. True when it was stored.
 */
function ci_snapshot_put( $post_id, $s ) {
	global $wpdb;
	$post_id = (int) $post_id;
	$json    = wp_json_encode( $s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	if ( ! $post_id || ! is_string( $json ) ) {
		return false;
	}
	$id = ci_snapshot_posts( $post_id )[0] ?? 0;
	if ( ! $id ) {
		$id = wp_insert_post(
			[
				'post_type'   => CI_SNAP_TYPE,
				'post_status' => 'private',
				'post_parent' => $post_id,
				'post_title'  => 'Snapshot of page ' . $post_id,
			],
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return false;
		}
	}
	$ok = false !== $wpdb->update( $wpdb->posts, [ 'post_content' => $json ], [ 'ID' => (int) $id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the snapshot's own post, written as is
	clean_post_cache( (int) $id );
	if ( ! $ok ) {
		return false;
	}
	// two first stores at once each made a post: the older ones go (only older, so two requests never delete each other's)
	foreach ( ci_snapshot_posts( $post_id ) as $old ) {
		if ( $old < (int) $id ) {
			wp_delete_post( $old, true );
		}
	}
	delete_post_meta( $post_id, CI_SNAP_META );
	$memo             = &ci_snapshot_memo();
	$memo[ $post_id ] = $s;
	return true;
}
/** Delete the page's snapshot: its posts, and one left in post meta. */
function ci_snapshot_delete( $post_id ) {
	foreach ( ci_snapshot_posts( $post_id ) as $id ) {
		wp_delete_post( $id, true );
	}
	delete_post_meta( (int) $post_id, CI_SNAP_META );
	$memo = &ci_snapshot_memo();
	unset( $memo[ (int) $post_id ] );
}
/* A page deleted for good takes its snapshot with it (WordPress deletes only its revisions and meta). */
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'page' === get_post_type( $post_id ) ) {
			ci_snapshot_delete( $post_id );
		}
	}
);

/** fresh, outdated (made by an older theme version: still printed), stale (the page changed since: not printed) or missing. */
function ci_snapshot_state( $post_id, $info = null ) {
	$s = is_array( $info ) ? $info : ci_snapshot_get( $post_id );
	if ( ! $s ) {
		return 'missing';
	}
	if ( $s['sig'] !== ci_snapshot_sig( $post_id ) ) {
		return 'stale';
	}
	return ( $s['v'] ?? '' ) === CI_THEME_VERSION ? 'fresh' : 'outdated';
}

/** The HTML to print inside <main> for this page, or '' when there's no usable snapshot. */
function ci_snapshot_html( $post ) {
	$post = get_post( $post );
	if ( ! $post || get_query_var( 'ci_rev' ) !== '' || is_preview() || ci_snapshot_request() || in_array( (int) $post->ID, ci_snapshot_skip_ids(), true ) ) {
		return '';
	}
	$s = ci_snapshot_get( $post->ID );
	return $s && $s['sig'] === ci_snapshot_sig( $post ) ? (string) $s['html'] : '';
}

/** On a page built from blocks: what the section numbered $n drew in its place, or ''. */
function ci_snapshot_mount( $post, $n ) {
	$post = get_post( $post );
	if ( ! $post || get_query_var( 'ci_rev' ) !== '' || is_preview() || ci_snapshot_request() ) {
		return '';
	}
	$s = ci_snapshot_get( $post->ID );
	return $s && $s['sig'] === ci_snapshot_sig( $post ) && isset( $s['mounts'][ $n ] ) ? (string) $s['mounts'][ $n ] : '';
}

/**
 * The page id when this request is a snapshot capture (a valid ?ci_snapshot= nonce from someone allowed to take one),
 * otherwise 0.
 */
function ci_snapshot_request() {
	static $id = null;
	if ( null !== $id ) {
		return $id;
	}
	$id = 0;
	if ( empty( $_GET['ci_snapshot'] ) || ! is_singular() || get_query_var( 'ci_rev' ) !== '' ) { // a Review Event's page is never captured
		return $id;
	}
	$pid = get_queried_object_id();
	if ( ! in_array( (int) $pid, ci_snapshot_skip_ids(), true ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['ci_snapshot'] ) ), 'ci_snapshot' ) && ci_snapshot_can( $pid ) ) {
		$id = $pid;
	}
	return $id;
}

/* A capture renders as an anonymous visitor: no account details in the page data, and never cached or indexed. */
add_filter(
	'ci_front_data',
	function ( $data ) {
		$id = ci_snapshot_request();
		if ( ! $id ) {
			return $data;
		}
		unset( $data['me'] );
		$data['snapshot'] = [ 'id' => $id ];
		return $data;
	},
	99
);
add_action(
	'template_redirect',
	function () {
		if ( ci_snapshot_request() ) {
			nocache_headers();
			header( 'X-Robots-Tag: noindex, nofollow' );
		}
	}
);

/* The capture posts what site.js drew. */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/snapshot',
			[
				'methods'             => 'POST',
				'permission_callback' => function ( WP_REST_Request $q ) {
					return ci_snapshot_can( (int) $q->get_param( 'id' ) );
				},
				'callback'            => function ( WP_REST_Request $q ) {
					$id     = (int) $q->get_param( 'id' );
					$html   = (string) $q->get_param( 'html' );
					$mounts = [];
					// a page built from blocks: what each section drew in its place, by its number on the page
					foreach ( (array) $q->get_param( 'mounts' ) as $n => $m ) {
						if ( is_numeric( $n ) && is_string( $m ) && '' !== trim( $m ) ) {
							$mounts[ (int) $n ] = $m;
						}
					}
					$post = get_post( $id );
					if ( ! $post || 'page' !== $post->post_type ) {
						return new WP_Error( 'ci_snapshot', 'No such page.', [ 'status' => 404 ] );
					}
					$size = strlen( $html ) + array_sum( array_map( 'strlen', $mounts ) );
					// a page built from blocks whose sections all drew nothing (a partner list with no partners yet) has
					// an empty snapshot that is still right: WordPress draws the rest of the page
					$blocks = is_array( $q->get_param( 'mounts' ) );
					if ( ( '' === trim( $html ) && ! $mounts && ! $blocks ) || $size > CI_SNAP_MAX ) {
						return new WP_Error( 'ci_snapshot', 'The snapshot is empty or too large.', [ 'status' => 400 ] );
					}
					$stored = ci_snapshot_put(
						$id,
						[
							'html'   => $html,
							'mounts' => $mounts,
							'sig'    => ci_snapshot_sig( $post ),
							'v'      => CI_THEME_VERSION,
							'at'     => time(),
						]
					);
					if ( ! $stored ) {
						return new WP_Error( 'ci_snapshot', 'The snapshot couldn’t be stored.', [ 'status' => 500 ] );
					}
					update_post_meta(
						$id,
						CI_SNAP_INFO,
						[
							'sig' => ci_snapshot_sig( $post ),
							'v'   => CI_THEME_VERSION,
							'at'  => time(),
						]
					);
					delete_transient( 'ci_snap_due' );
					return new WP_REST_Response(
						[
							'ok'    => true,
							'bytes' => $size,
						],
						200
					);
				},
			]
		);
	}
);

/**
 * Pages that never get a snapshot: Your Account, Sign In and Create an Account are drawn by account.js for the person
 * using them, so there's nothing site.js draws to save, and nothing on them for search engines.
 */
const CI_SNAP_SKIP_VIEWS = [ 'account', 'signin', 'join' ];
function ci_snapshot_skip_ids() {
	$ids = (array) get_option( 'ci_pages', [] );
	return array_values( array_filter( array_map( fn( $v ) => (int) ( $ids[ $v ] ?? 0 ), CI_SNAP_SKIP_VIEWS ) ) );
}

/** The pages that can have a snapshot: published pages drawn from sections (or the old single-view block). */
function ci_snapshot_pages() {
	$out  = [];
	$skip = ci_snapshot_skip_ids();
	foreach ( get_pages( [ 'post_status' => 'publish' ] ) as $p ) {
		if ( in_array( (int) $p->ID, $skip, true ) ) {
			continue;
		}
		if ( has_block( 'ci/section', $p ) || has_block( 'ci/view', $p ) ) { // a page built from blocks only needs one for the sections among its blocks
			$out[] = $p;
		}
	}
	return $out;
}

/** A capture link for a page (a hidden frame opens it). */
function ci_snapshot_url( $post_id ) {
	return add_query_arg( 'ci_snapshot', wp_create_nonce( 'ci_snapshot' ), get_permalink( $post_id ) );
}

/* ---------- Appearance › Page snapshots ---------- */
add_action(
	'admin_menu',
	function () {
		add_theme_page( 'Page snapshots', 'Page snapshots', 'unfiltered_html', 'ci-snapshots', 'ci_snapshots_page' );
	}
);

function ci_snapshots_page() {
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		wp_die( 'Not allowed.' );
	}
	$labels = [
		'fresh'    => 'Up to date',
		'outdated' => 'From an older theme version',
		'stale'    => 'Page changed since (not shown)',
		'missing'  => 'None yet',
	];
	$rows   = '';
	$jobs   = [];
	foreach ( ci_snapshot_pages() as $p ) {
		$st = ci_snapshot_state( $p->ID );
		$s  = ci_snapshot_get( $p->ID );
		if ( 'fresh' !== $st ) {
			$jobs[] = [
				'id'  => $p->ID,
				'url' => ci_snapshot_url( $p->ID ),
			];
		}
		$rows .= '<tr data-id="' . (int) $p->ID . '"><td><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></td>'
			. '<td class="st">' . esc_html( $labels[ $st ] ) . '</td><td>' . ( $s ? esc_html( wp_date( 'M j, Y g:i a', (int) $s['at'] ) ) : '—' ) . '</td></tr>';
	}
	$all = array_map(
		fn( $p ) => [
			'id'  => $p->ID,
			'url' => ci_snapshot_url( $p->ID ),
		],
		ci_snapshot_pages()
	);
	echo '<div class="wrap"><h1>Page snapshots</h1>';
	echo '<p style="max-width:760px">Each page is drawn in the browser by the site’s script. A snapshot is a saved copy of that drawing, printed by the server so the page has its content before the script runs (for search engines, link previews and screen readers). Saving a page in the editor takes a new one. After a theme update, rebuild them here.</p>';
	echo '<p><button type="button" class="button button-primary" id="ci-snap-stale"' . ( $jobs ? '' : ' disabled' ) . '>Rebuild the ' . count( $jobs ) . ' that need it</button> <button type="button" class="button" id="ci-snap-all">Rebuild all ' . count( $all ) . '</button> <span id="ci-snap-msg" aria-live="polite"></span></p>';
	echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Page</th><th>Snapshot</th><th>Taken</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above
	// One page at a time in a hidden frame; each page posts its own snapshot, then says so.
	?>
	<script>
	(function () {
		var NEED = <?php echo wp_json_encode( $jobs, JSON_HEX_TAG | JSON_HEX_AMP ); ?>, ALL = <?php echo wp_json_encode( $all, JSON_HEX_TAG | JSON_HEX_AMP ); ?>;
		var msg = document.getElementById('ci-snap-msg'), busy = false;
		function run(list) {
			if (busy || !list.length) return; busy = true;
			var i = 0, ok = 0;
			(function next() {
				if (i >= list.length) { busy = false; msg.textContent = 'Done: ' + ok + ' of ' + list.length + ' rebuilt.'; return; }
				var job = list[i++], f = document.createElement('iframe'), done = false;
				msg.textContent = 'Rebuilding ' + i + ' of ' + list.length + '…';
				f.style.cssText = 'position:absolute;left:-9999px;width:1280px;height:900px;border:0';
				function finish(good) {
					if (done) return; done = true; window.removeEventListener('message', onMsg); f.remove();
					var row = document.querySelector('tr[data-id="' + job.id + '"] .st'); if (row) row.textContent = good ? 'Up to date' : 'Couldn’t take one: open the page to check it';
					if (good) ok++; next();
				}
				function onMsg(e) { if (e.origin === location.origin && e.data && e.data.ciSnapshot && e.data.id === job.id) finish(e.data.ciSnapshot === 'ok' || e.data.ciSnapshot === 'skip'); }
				window.addEventListener('message', onMsg);
				setTimeout(function () { finish(false); }, 30000);
				f.src = job.url; document.body.appendChild(f);
			})();
		}
		document.getElementById('ci-snap-stale').addEventListener('click', function () { run(NEED); });
		document.getElementById('ci-snap-all').addEventListener('click', function () { run(ALL); });
	})();
	</script>
	<?php
}

/* After a theme update, a reminder on the dashboard and the Pages list until the snapshots are rebuilt. */
add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, [ 'dashboard', 'edit-page' ], true ) || ! current_user_can( 'unfiltered_html' ) ) {
			return;
		}
		$n = get_transient( 'ci_snap_due' );
		if ( false === $n || ! is_array( $n ) || ( $n['v'] ?? '' ) !== CI_THEME_VERSION ) {
			$pages = ci_snapshot_pages();
			$info  = ci_snapshot_infos( wp_list_pluck( $pages, 'ID' ) );
			$due   = 0;
			foreach ( $pages as $p ) {
				if ( 'fresh' !== ci_snapshot_state( $p->ID, $info[ $p->ID ] ?? null ) ) {
					++$due;
				}
			}
			$n = [
				'n' => $due,
				'v' => CI_THEME_VERSION,
			];
			set_transient( 'ci_snap_due', $n, HOUR_IN_SECONDS );
		}
		$n = (int) $n['n'];
		if ( $n ) {
			echo '<div class="notice notice-info"><p>' . esc_html( $n . ( 1 === $n ? ' page needs' : ' pages need' ) . ' a new snapshot, so search engines and visitors without JavaScript see its current content.' ) . ' <a href="' . esc_url( admin_url( 'themes.php?page=ci-snapshots' ) ) . '">Rebuild page snapshots</a></p></div>';
		}
	}
);

/**
 * The small snapshot records of several pages, in one query (reading post meta the usual way would load all of each
 * page's meta too). Pages whose snapshot is older than this record are looked up the usual way.
 */
function ci_snapshot_infos( $ids ) {
	global $wpdb;
	$ids = array_filter( array_map( 'intval', (array) $ids ) );
	if ( ! $ids ) {
		return [];
	}
	$in   = implode( ',', $ids );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id IN ($in)", CI_SNAP_INFO ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer ids
	$out  = [];
	foreach ( (array) $rows as $r ) {
		$v = maybe_unserialize( $r->meta_value );
		if ( is_array( $v ) && isset( $v['sig'] ) ) {
			$out[ (int) $r->post_id ] = $v;
		}
	}
	foreach ( array_diff( $ids, array_keys( $out ) ) as $id ) {
		$s = ci_snapshot_get( $id );
		if ( $s ) {
			$out[ $id ] = [
				'sig' => $s['sig'],
				'v'   => $s['v'] ?? '',
			];
		}
	}
	return $out;
}
/* The "pages need a new snapshot" count is worked out again when a page or the theme changes. */
foreach ( [ 'save_post_page', 'deleted_post', 'switch_theme', 'upgrader_process_complete', 'update_option_ci_shared_frozen' ] as $ci_hook ) {
	add_action( $ci_hook, fn() => delete_transient( 'ci_snap_due' ) );
}

/**
 * Mark the snapshots of these pages (ci_pages keys, such as 'employers') stale, so they aren't printed until rebuilt:
 * for when what a page's lists draw changed for good although the page didn't (the plugin fires
 * cic_snapshots_stale, for example after moving the old partner lists). Returns how many were marked.
 */
function ci_snapshot_mark_stale( $views ) {
	$ids = (array) get_option( 'ci_pages', [] );
	$n   = 0;
	foreach ( (array) $views as $v ) {
		$id = (int) ( $ids[ $v ] ?? 0 );
		$s  = $id ? ci_snapshot_get( $id ) : null;
		if ( ! $s ) {
			continue;
		}
		$s['sig'] = 'stale';
		ci_snapshot_put( $id, $s );
		$info        = get_post_meta( $id, CI_SNAP_INFO, true );
		$info        = is_array( $info ) ? $info : [];
		$info['sig'] = 'stale';
		update_post_meta( $id, CI_SNAP_INFO, $info );
		++$n;
	}
	delete_transient( 'ci_snap_due' );
	return $n;
}
add_action( 'cic_snapshots_stale', 'ci_snapshot_mark_stale' );
