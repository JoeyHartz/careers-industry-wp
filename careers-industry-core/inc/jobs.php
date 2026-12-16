<?php
/**
 * Jobs & Internships feed: reads postings.json from a public GitHub repository (updated every weekday).
 * Ported from the illinois-ad-careers theme, plus a last-good copy on the server.
 * Each successful read is imported as job records (inc/jobs-store.php, 2026-12-15), and the board reads those.
 * Its settings are Jobs › Settings (cic_jobs_settings_page()). Served at /wp-json/ci/v1/jobs.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_JOBS_DEFAULTS = [
	'repo'   => 'https://github.com/JoeyHartz/design-job-board-feed',
	'branch' => 'main',
	'path'   => 'postings.json',
	'cache'  => 15,
];

function cic_jobs_opts() {
	return wp_parse_args( (array) get_option( 'cic_jobs', [] ), CIC_JOBS_DEFAULTS );
}

/** Accepts github.com/owner/repo, a github.com/…/blob/… file link, or any direct JSON URL. */
function cic_jobs_feed_url( $o = null ) {
	$o    = $o ?: cic_jobs_opts();
	$repo = trim( (string) $o['repo'] );
	if ( preg_match( '#^https?://raw\.githubusercontent\.com/#i', $repo ) ) {
		return $repo;
	}
	if ( preg_match( '#github\.com/([^/]+)/([^/]+)/blob/([^/]+)/(.+)$#i', $repo, $m ) ) {
		return "https://raw.githubusercontent.com/{$m[1]}/{$m[2]}/{$m[3]}/{$m[4]}";
	}
	if ( preg_match( '#\.json(\?.*)?$#i', $repo ) ) {
		return $repo;
	}
	if ( preg_match( '~github\.com/([^/]+)/([^/#?]+)~i', $repo, $m ) ) {
		$name = preg_replace( '#\.git$#', '', $m[2] );
		return 'https://raw.githubusercontent.com/' . $m[1] . '/' . $name . '/' . rawurlencode( $o['branch'] ?: 'main' ) . '/' . ltrim( $o['path'] ?: 'postings.json', '/' );
	}
	return $repo;
}

/** How long the last good copy of the job feed stands in while the feed fails; past that the feed counts as failed (seconds). */
const CIC_JOBS_STALE_MAX = DAY_IN_SECONDS;

/**
 * Fetch + cache. On failure, returns the last good copy of this address (if any, up to a day old) so the board
 * survives a GitHub outage. Returns array of postings or WP_Error.
 */
function cic_jobs_key() {
	return 'cic_jobs_' . md5( cic_jobs_feed_url( cic_jobs_opts() ) ); }
/**
 * The decoded feed as a list of postings, or null when it isn't a JSON list (an object, such as an error answer, is
 * not). Each posting's text fields are text: a number is written as text, anything else is empty, so one odd row
 * can't break the board's sorting. Other fields are kept as they are; an item that isn't a posting is dropped.
 */
function cic_jobs_clean( $data ) {
	if ( ! is_array( $data ) || array_values( $data ) !== $data ) {
		return null;
	}
	$out = [];
	foreach ( $data as $p ) {
		if ( ! is_array( $p ) ) {
			continue;
		}
		foreach ( [ 'title', 'company', 'location', 'link', 'program', 'type', 'region', 'term', 'pay', 'benefits', 'note', 'found', 'apply_by' ] as $k ) {
			if ( array_key_exists( $k, $p ) ) {
				$p[ $k ] = is_scalar( $p[ $k ] ) && ! is_bool( $p[ $k ] ) ? (string) $p[ $k ] : '';
			}
		}
		$out[] = $p;
	}
	return $out;
}
/** Whether the cached copy is still within its "Refresh every" time. */
function cic_jobs_fresh() {
	return get_transient( cic_jobs_key() ) !== false && ! get_transient( 'cic_jobs_fail' ); }

function cic_jobs_fetch( $force = false ) {
	$o   = cic_jobs_opts();
	$url = cic_jobs_feed_url( $o );
	$key = cic_jobs_key();
	if ( ! $force ) {
		if ( ( $c = get_transient( $key ) ) !== false ) {
			return $c;
		}
		$stale = cic_feed_copy( get_option( 'cic_jobs_stale' ), $key, CIC_JOBS_STALE_MAX, time() );
		if ( $stale ) {
			if ( ! wp_next_scheduled( 'cic_jobs_refresh' ) ) {
				wp_schedule_single_event( time(), 'cic_jobs_refresh' );
			}
			return $stale;
		}
		// the feed failed a moment ago and there's nothing saved: answer with that error instead of waiting on it again
		$fail = get_transient( 'cic_jobs_fail' );
		if ( $fail ) {
			return new WP_Error( 'cic_jobs_http', (string) $fail );
		}
	}
	$r   = cic_http_get( $url, 'application/json', 12 );
	$err = null;
	if ( is_wp_error( $r ) ) {
		$err = $r;
	} elseif ( ( $code = wp_remote_retrieve_response_code( $r ) ) !== 200 ) {
		$err = new WP_Error( 'cic_jobs_http', 'The feed returned HTTP ' . $code . '.' );
	} else {
		$data = cic_jobs_clean( json_decode( wp_remote_retrieve_body( $r ), true ) );
		if ( null === $data ) {
			$err = new WP_Error( 'cic_jobs_json', 'The feed isn\'t a JSON list of postings.' );
		}
	}
	if ( $err ) {
		update_option(
			'cic_jobs_last_error',
			[
				'time' => time(),
				'msg'  => $err->get_error_message(),
			],
			false
		);
		$stale = cic_feed_copy( get_option( 'cic_jobs_stale' ), $key, CIC_JOBS_STALE_MAX, time() );
		if ( $stale ) {
			set_transient( $key, $stale, 5 * MINUTE_IN_SECONDS ); // retry soon
			return $stale;
		}
		delete_transient( $key ); // a copy from before is past its day too
		set_transient( 'cic_jobs_fail', $err->get_error_message(), 5 * MINUTE_IN_SECONDS );
		return $err;
	}
	delete_transient( 'cic_jobs_fail' );
	set_transient( $key, $data, max( 1, (int) $o['cache'] ) * MINUTE_IN_SECONDS );
	update_option(
		'cic_jobs_stale',
		[
			'key'  => $key,
			'time' => time(),
			'data' => $data,
		],
		false
	);
	update_option( 'cic_jobs_last_ok', time(), false );
	delete_option( 'cic_jobs_last_error' );
	cic_jobs_import( $data ); // the records follow the feed; an empty feed changes nothing
	cic_trends_due(); // and Jobs › Trends reads the feed's report files, at most hourly, in the background
	return $data;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/jobs',
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					// the feed's jobs as stored (inc/jobs-store.php)
					$jobs = cic_jobs_active();
					// Jobs that faculty and partners submitted, once approved, sit beside the automated feed.
					$subs              = function_exists( 'cic_jobsub_public' ) ? cic_jobsub_public() : [];
					[ $state, , $err ] = cic_jobs_state();
					if ( 'failed' === $state && ! $subs && ! $jobs ) {
						return new WP_REST_Response( [ 'error' => (string) $err['msg'] ], 502 );
					}
					$d   = array_merge( $subs, $jobs );
					$res = new WP_REST_Response( $d );
					$res->header( 'Cache-Control', 'public, max-age=300' );
					return $res;
				},
			]
		);
	}
);

add_action(
	'cic_jobs_refresh',
	function () {
		cic_jobs_fetch( true );
	}
);

/** What an import changed (cic_jobs_import()'s note), as one sentence. */
function cic_jobs_import_line( $imp ): string {
	if ( ! is_array( $imp ) ) {
		return '';
	}
	$n = fn( $k ) => (int) ( $imp[ $k ] ?? 0 );
	return sprintf( '%d active: %d added, %d updated, %d closed, %d back.', $n( 'active' ), $n( 'added' ), $n( 'updated' ), $n( 'closed' ), $n( 'reopened' ) );
}

/* ---------- Settings ---------- */
add_action(
	'admin_init',
	function () {
		register_setting(
			'cic_jobs',
			'cic_jobs',
			[
				'type'              => 'array',
				'default'           => CIC_JOBS_DEFAULTS,
				'sanitize_callback' => function ( $v ) {
					$v   = (array) $v;
					$out = [
						'repo'   => esc_url_raw( trim( $v['repo'] ?? '' ) ) ?: CIC_JOBS_DEFAULTS['repo'],
						'branch' => sanitize_text_field( $v['branch'] ?? '' ) ?: 'main',
						'path'   => ltrim( sanitize_text_field( $v['path'] ?? '' ), '/' ) ?: 'postings.json',
						'cache'  => min( 1440, max( 1, (int) ( $v['cache'] ?? 15 ) ) ),
					];
					delete_transient( 'cic_jobs_' . md5( cic_jobs_feed_url( $out ) ) );
					delete_transient( 'cic_jobs_fail' );
					return $out;
				},
			]
		);
	}
);


add_action(
	'admin_init',
	function () {
		if ( isset( $_POST['cic_jobs_refresh'] ) && current_user_can( 'manage_options' ) && check_admin_referer( 'cic_jobs_refresh' ) ) {
			$tr     = cic_trends_read( true ); // first, so the feed read's own hourly check finds it done
			$t      = cic_jobs_fetch( true );
			$trends = '' === $tr['base'] ? '' : ( $tr['failed'] ? ' Trends couldn’t be read: ' . reset( $tr['failed'] ) : ' Trends read.' );
			cic_flash( ! is_wp_error( $t ), ( is_wp_error( $t ) ? $t->get_error_message() : 'Feed refreshed: ' . count( $t ) . ' postings loaded. ' . cic_jobs_import_line( get_option( 'cic_jobs_import' ) ) ) . $trends );
			// back to Jobs › Settings: the form posts to its own address, which wp_get_referer() doesn't count, so
			// cic_flash_back() would land on the Dashboard
			wp_safe_redirect( cic_admin_url( 'cic-jobs', 'settings' ) );
			exit;
		}
	}
);
function cic_jobs_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o    = cic_jobs_opts();
	$feed = cic_jobs_feed_url( $o );
	$test = cic_jobs_fetch();
	$err  = get_option( 'cic_jobs_last_error' );
	$ok   = get_option( 'cic_jobs_last_ok' );
	$imp  = get_option( 'cic_jobs_import' );
	?>
	<div class="wrap">
		<h1>Job Board</h1>
		<p>The Jobs &amp; Internships board reads its postings from a GitHub repository that's updated every weekday. Change the repository here if the feed moves.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'cic_jobs' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="cic-repo">Repository link</label></th>
					<td><input id="cic-repo" class="regular-text code" type="url" name="cic_jobs[repo]" value="<?php echo esc_attr( $o['repo'] ); ?>" style="width:100%;max-width:560px">
					<p class="description">A GitHub repository (<code>https://github.com/owner/repo</code>), a link to the file on GitHub, or a direct link to a JSON file.</p></td></tr>
				<tr><th scope="row"><label for="cic-branch">Branch</label></th>
					<td><input id="cic-branch" class="regular-text code" name="cic_jobs[branch]" value="<?php echo esc_attr( $o['branch'] ); ?>">
					<p class="description">Used only for repository links. Usually <code>main</code>.</p></td></tr>
				<tr><th scope="row"><label for="cic-path">File in repository</label></th>
					<td><input id="cic-path" class="regular-text code" name="cic_jobs[path]" value="<?php echo esc_attr( $o['path'] ); ?>">
					<p class="description">Used only for repository links. Default <code>postings.json</code>.</p></td></tr>
				<tr><th scope="row"><label for="cic-cache">Refresh every</label></th>
					<td><input id="cic-cache" type="number" min="1" max="1440" name="cic_jobs[cache]" value="<?php echo (int) $o['cache']; ?>" style="width:80px"> minutes
					<p class="description">How long the site keeps a copy before checking the feed again. A background task fetches the new copy, so visitors don’t wait on it.</p></td></tr>
				<tr><th scope="row">Feed being read</th>
					<td><code style="word-break:break-all"><?php echo esc_html( $feed ); ?></code><br>
					<?php
					if ( is_wp_error( $test ) ) {
						echo cic_status_line( false, $test->get_error_message() );
					} else {
						echo cic_status_line( true, count( $test ) . ' postings' . ( $err ? ' (showing the last good copy)' : '' ) );
					}
					if ( $ok ) {
						echo '<br><span class="description">Last successful load: ' . esc_html( wp_date( 'M j, g:i a', $ok ) ) . '</span>';
					}
					if ( $err ) {
						echo '<br><span class="description cic-is-bad">Last error ' . esc_html( wp_date( 'M j, g:i a', $err['time'] ) ) . ': ' . esc_html( $err['msg'] ) . '</span>';
					}
					?></td></tr>
				<tr><th scope="row">Last import</th>
					<td id="cic-jobs-import"><?php echo esc_html( is_array( $imp ) ? wp_date( 'M j, g:i a', (int) $imp['time'] ) . ': ' . cic_jobs_import_line( $imp ) : 'None yet. The job board shows postings once the feed has been read.' ); ?>
					<p class="description">Each read of the feed updates the jobs stored on this site. A job that leaves the feed moves to Jobs › Closed; one that comes back is Active again. A failed or empty feed changes nothing.</p></td></tr>
				<tr><th scope="row">Trends</th>
					<td id="cic-jobs-trends"><?php echo cic_trends_line(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped ?>
					<p class="description">Jobs › Trends reads the feed repository’s report files (<code>reports/skills-dashboard.json</code>, <code>timing.json</code> and <code>pay.json</code>) from the same repository and branch, at most once an hour after a job import, and keeps the last good copy of each. <b>Refresh feed now</b> reads them at once.</p></td></tr>
			</table>
			<?php submit_button( 'Save settings' ); ?>
		</form>
		<form method="post"><?php wp_nonce_field( 'cic_jobs_refresh' ); ?><input type="hidden" name="cic_jobs_refresh" value="1"><?php submit_button( 'Refresh feed now', 'secondary', 'submit', false ); ?></form>
	</div>
	<?php
}
