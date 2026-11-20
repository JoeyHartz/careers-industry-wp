<?php
/**
 * The one-time move from the old Employers, Community Partners and Alumni lists (post types no longer registered) to
 * Partner Organizations: Accounts › Organizations › Move, its handler, and the alumni CSV staff keep first. Once every
 * site has moved, this file can be deleted (with its require in careers-industry-core.php and its checks).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What moving one old Employers or Community entry onto an organization does. The move never takes anything away
 * from an organization: the entry fills each detail it doesn't have yet and never overwrites one; a published entry
 * makes it Listed (keeping an earlier Listed time) and a draft leaves Listed as it is; the entry's Partnership level
 * applies only when stronger than the organization's (so with several entries the strongest wins, in any order);
 * In the Strip and the studio tick ("Sponsored studio") are only ever added; the entry's image becomes the logo only
 * when there's none.
 *
 * @param array $entry kind, published, site, loc, summary, focus, level, strip, engaged, industries, majors, thumb.
 * @param array $org   The organization now: site, loc, summary, focus, industries, majors, level, listed (time or
 *                     0), strip, ticks, thumb.
 * @return array fill (details to set), level, listed (time, or 0), strip, ticks, thumb (an attachment id, or 0 to keep):
 *               the organization's values after the move.
 */
function cic_org_move_plan( array $entry, array $org, int $now ): array {
	$kind  = 'community' === ( $entry['kind'] ?? '' ) ? 'community' : 'employer';
	$empty = fn( $v ) => in_array( $v, [ '', [], null ], true );
	$fill  = [];
	foreach ( 'community' === $kind ? [ 'site', 'loc', 'summary', 'focus' ] : [ 'site', 'loc', 'summary', 'industries', 'majors' ] as $k ) {
		if ( $empty( $org[ $k ] ?? '' ) && ! $empty( $entry[ $k ] ?? '' ) ) {
			$fill[ $k ] = $entry[ $k ];
		}
	}
	$rank   = function ( $l ) {
		$i = array_search( (string) $l, CIC_ORG_LEVELS, true );
		return false === $i ? count( CIC_ORG_LEVELS ) : $i; // lower is stronger; none is weakest
	};
	$level  = (string) ( $org['level'] ?? '' );
	$level  = $rank( $entry['level'] ?? '' ) < $rank( $level ) ? (string) $entry['level'] : ( in_array( $level, CIC_ORG_LEVELS, true ) ? $level : '' );
	$listed = (int) ( $org['listed'] ?? 0 );
	$studio = in_array( 'Sponsored studio', (array) ( $entry['engaged'] ?? [] ), true ) ? [ 'studio' ] : [];
	return [
		'fill'   => $fill,
		'level'  => $level,
		'listed' => $listed ? $listed : ( empty( $entry['published'] ) ? 0 : $now ),
		'strip'  => ! empty( $org['strip'] ) || ! empty( $entry['strip'] ),
		'ticks'  => array_values( array_intersect( array_keys( CIC_ORG_TICKS ), array_merge( (array) ( $org['ticks'] ?? [] ), $studio ) ) ),
		'thumb'  => (int) ( $org['thumb'] ?? 0 ) ? 0 : (int) ( $entry['thumb'] ?? 0 ),
	];
}

/**
 * What moving this entry would cut or leave behind for good, whichever organization it goes to: text over the
 * organization's limits (location 100, summary 300, focus 80 characters), a website that isn't one, and the semesters
 * active (organizations don't keep them). One line each, for staff; empty when nothing is lost.
 *
 * @param array $entry kind, site, loc, summary, focus, semesters.
 * @return string[]
 */
function cic_org_move_cuts( array $entry ): array {
	$kind = 'community' === ( $entry['kind'] ?? '' ) ? 'community' : 'employer';
	$in   = [];
	foreach ( [ 'site', 'loc', 'summary', 'focus' ] as $k ) {
		if ( '' !== trim( (string) ( $entry[ $k ] ?? '' ) ) ) {
			$in[ $k ] = (string) $entry[ $k ];
		}
	}
	[ $clean, $errors ] = cic_org_clean_details( $in, $kind, [], [] );
	$out                = [];
	if ( isset( $errors['site'] ) ) {
		$out[] = 'Website dropped (not a web address): ' . $in['site'];
	}
	foreach ( [
		'loc'     => [ 'Location', 100 ],
		'summary' => [ 'Summary', 300 ],
		'focus'   => [ 'Focus area', 80 ],
	] as $k => [ $label, $max ] ) {
		if ( isset( $clean[ $k ] ) && mb_strlen( trim( $in[ $k ] ) ) > $max ) {
			$out[] = sprintf( '%s cut to %d characters (it has %d)', $label, $max, mb_strlen( trim( $in[ $k ] ) ) );
		}
	}
	if ( '' !== trim( (string) ( $entry['semesters'] ?? '' ) ) ) {
		$out[] = 'Semesters active not kept: ' . trim( (string) $entry['semesters'] );
	}
	return $out;
}

/** The old posts of these types, drafts included. Their post types aren't registered any more; the rows are still there. */
function cic_org_legacy_posts( array $types, int $limit = -1 ): array {
	return get_posts(
		[
			'post_type'     => $types,
			'post_status'   => [ 'publish', 'draft', 'pending', 'private' ],
			'numberposts'   => $limit,
			'orderby'       => 'title',
			'order'         => 'ASC',
			'no_found_rows' => true,
		]
	);
}

/** Whether any old Employers, Community Partners or Alumni entry is left. Remembered for ten minutes (it's asked on
 * every Careers & Industry screen and the Dashboard); the move forgets it. */
function cic_org_legacy_left(): bool {
	$c = get_transient( 'cic_org_legacy_left' );
	if ( 'y' === $c || 'n' === $c ) {
		return 'y' === $c;
	}
	$left = (bool) cic_org_legacy_posts( [ 'ci_employer', 'ci_community', 'ci_alumni' ], 1 );
	set_transient( 'cic_org_legacy_left', $left ? 'y' : 'n', 10 * MINUTE_IN_SECONDS );
	return $left;
}
function cic_org_legacy_forget(): void {
	delete_transient( 'cic_org_legacy_left' );
}

/** Whether staff still have to move the old lists: they haven't, and entries are left. */
function cic_org_move_pending(): bool {
	return ! get_option( 'cic_orgs_moved' ) && cic_org_legacy_left();
}

/*
 * Until the move, the Employers, Community and Alumni pages don't show the old entries: tell Administrators on the
 * Dashboard and every Careers & Industry screen (not the move screen itself).
 */
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$page   = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen this is
		$ours   = 0 === strpos( $page, 'cic-' ) || ( $screen && ( 'dashboard' === $screen->id || 'ci_org' === $screen->post_type ) );
		if ( ! $ours || ( 'cic-accounts' === $page && ! empty( $_GET['move'] ) ) || ! cic_org_move_pending() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		echo '<div class="notice notice-warning" id="cic-move-notice"><p><strong>Move the old partner lists.</strong> The Employers, Community and Alumni pages show Partner Organizations and Public Alumni Profiles now, and won’t show the entries in the old Employers, Community Partners and Alumni lists until you move them. <a href="' . esc_url( admin_url( 'admin.php?page=cic-accounts&tab=orgs&move=1' ) ) . '">Move them to Partner Organizations</a></p></div>';
	}
);

/** The old Employers and Community entries, as cic_org_match() and cic_org_move_plan() read them. */
function cic_org_legacy_entries(): array {
	$out = [];
	foreach ( [
		'ci_employer'  => 'employer',
		'ci_community' => 'community',
	] as $pt => $kind ) {
		foreach ( cic_org_legacy_posts( [ $pt ] ) as $p ) {
			$m     = fn( string $k ) => get_post_meta( $p->ID, 'ci_' . $k, true );
			$out[] = [
				'id'         => (int) $p->ID,
				'kind'       => $kind,
				'name'       => (string) $p->post_title,
				'status'     => (string) $p->post_status,
				'published'  => 'publish' === $p->post_status,
				'url'        => (string) $m( 'website' ),
				'site'       => (string) $m( 'website' ),
				'loc'        => (string) $m( 'location' ),
				'summary'    => (string) $m( 'summary' ),
				'focus'      => (string) $m( 'focus' ),
				'semesters'  => (string) $m( 'semesters' ),
				'level'      => (string) $m( 'level' ),
				'strip'      => 'employer' === $kind && 1 === (int) $m( 'marquee' ),
				'engaged'    => array_map( 'strval', (array) ( $m( 'engaged' ) ?: [] ) ),
				'industries' => array_map( 'intval', (array) ( $m( 'industries' ) ?: [] ) ),
				'majors'     => 'employer' === $kind ? cic_majors_of( $p->ID ) : [],
				'thumb'      => (int) get_post_meta( $p->ID, '_thumbnail_id', true ),
			];
		}
	}
	return $out;
}

/** Every organization, with the old entry an Expo linked it to (for cic_org_match()). */
function cic_org_move_orgs(): array {
	return array_map(
		fn( $o ) => $o + [ 'linked' => (int) get_post_meta( $o['id'], 'cic_org_employer', true ) ],
		array_values( array_filter( cic_orgs_all() ) )
	);
}

/** Delete one old entry for good: its Major links (WordPress no longer knows its taxonomies) and the post. Its images stay. */
function cic_org_legacy_delete( int $id ): bool {
	wp_delete_object_term_relationships( $id, 'ci_major' );
	return (bool) wp_delete_post( $id, true );
}

/** Apply one entry to its organization: see cic_org_move_plan(). Nothing is ever cleared. */
function cic_org_move_apply( array $entry, int $oid, int $now, array $industry_ids ): void {
	$org           = cic_org_details( $oid );
	$org['listed'] = (int) get_post_meta( $oid, 'cic_org_listed', true );
	$org['thumb']  = (int) get_post_meta( $oid, '_thumbnail_id', true );
	$plan          = cic_org_move_plan( $entry, $org, $now );
	[ $clean ]     = cic_org_clean_details( $plan['fill'], (string) ( cic_org_get( $oid )['type'] ?? 'employer' ), $industry_ids, array_keys( CIC_MAJORS ) );
	cic_org_save_details( $oid, array_filter( $clean, fn( $v ) => ! in_array( $v, [ '', [] ], true ) ) );
	if ( $plan['level'] ) {
		update_post_meta( $oid, 'cic_org_level', $plan['level'] );
	}
	if ( $plan['listed'] && $plan['listed'] !== $org['listed'] ) {
		update_post_meta( $oid, 'cic_org_listed', $plan['listed'] );
		delete_post_meta( $oid, 'cic_org_list_req' ); // Listed now: a waiting request to be listed is answered
	}
	if ( $plan['strip'] ) {
		update_post_meta( $oid, 'cic_org_strip', 1 );
	}
	if ( $plan['ticks'] ) {
		update_post_meta( $oid, 'cic_org_ticks', $plan['ticks'] );
	}
	if ( $plan['thumb'] && wp_attachment_is_image( $plan['thumb'] ) ) {
		update_post_meta( $oid, '_thumbnail_id', $plan['thumb'] );
		if ( (int) get_post_field( 'post_parent', $plan['thumb'] ) === (int) $entry['id'] ) {
			wp_update_post(
				[
					'ID'          => $plan['thumb'],
					'post_parent' => $oid, // the organization's now: removing the plugin removes it with the organization
				]
			);
		}
	}
}

/**
 * Move every old Employers and Community entry onto the organization chosen for it ($to: entry id => organization
 * id or 'new'; an entry with no choice takes cic_org_match()'s), delete the entries and the Alumni entries, drop the
 * old Expo links, and record the move. Runs once: under a lock, and only while cic_orgs_moved is unset; the option is
 * written only after everything is moved. Each entry is deleted as soon as it's moved, so a move that stops halfway
 * can be run again for the rest without making anything twice.
 *
 * @return array [ ok, message ].
 */
function cic_org_move_run( array $to, bool $alumni_ok ): array {
	global $wpdb;
	if ( ! cic_lock( 'orgs_move', 30 ) ) {
		return [ false, 'Another move is running. Try again in a minute.' ];
	}
	try {
		// read from the database, not the option cache: another request may have just finished the move
		if ( null !== $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'cic_orgs_moved' ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return [ false, 'The old lists were already moved. Nothing was done.' ];
		}
		$entries = cic_org_legacy_entries();
		$alumni  = wp_list_pluck( cic_org_legacy_posts( [ 'ci_alumni' ] ), 'ID' );
		if ( $alumni && ! $alumni_ok ) {
			return [ false, 'Tick “I’ve downloaded the alumni list” first: moving deletes the alumni entries.' ];
		}
		$orgs  = cic_org_move_orgs();
		$by_id = array_column( $orgs, null, 'id' );
		$plan  = [];
		foreach ( $entries as $e ) { // every choice is checked before anything changes
			$pick = isset( $to[ $e['id'] ] ) ? (string) $to[ $e['id'] ] : ( cic_org_match( $e, $orgs ) ?: 'new' );
			if ( 'new' !== $pick ) {
				$pick = absint( $pick );
				if ( ( $by_id[ $pick ]['type'] ?? '' ) !== $e['kind'] ) {
					return [ false, 'Choose an organization of the same type for ' . $e['name'] . ', or Create new. Nothing was moved.' ];
				}
			}
			$plan[] = [ $e, $pick ];
		}
		$now  = time();
		$inds = array_column( cic_org_industry_choices(), 0 );
		foreach ( $plan as [ $e, $pick ] ) {
			$oid = 'new' === $pick ? cic_org_create( $e['name'], $e['kind'] ) : $pick;
			if ( is_wp_error( $oid ) || ! $oid ) {
				return [ false, 'Couldn’t create ' . $e['name'] . '. The entries before it were moved; press Move again to finish.' ];
			}
			cic_org_move_apply( $e, (int) $oid, $now, $inds );
			$cuts = cic_org_move_cuts( $e );
			if ( $cuts ) { // the entry is deleted next: the activity log keeps what didn't make it
				cic_log( 'org_move_cut', (int) $oid, $e['name'] . ': ' . implode( '; ', $cuts ) );
			}
			if ( ! cic_org_legacy_delete( $e['id'] ) ) { // left in place, a second Move would make it again
				return [ false, 'Couldn’t remove the old entry ' . $e['name'] . ' after moving it. The entries before it were moved; nothing after it was. Check it, then press Move again.' ];
			}
		}
		foreach ( $alumni as $id ) {
			if ( ! cic_org_legacy_delete( (int) $id ) ) {
				return [ false, 'Couldn’t remove an old alumni entry. Every organization was moved; press Move again to finish.' ];
			}
		}
		delete_post_meta_by_key( 'cic_org_employer' ); // the old Expo links point at entries that are gone
		update_option( 'cic_orgs_moved', $now, false );
		cic_bust_site_data();
		cic_org_legacy_forget();
		do_action( 'cic_snapshots_stale', [ 'employers', 'community', 'alumni' ] ); // their snapshots show the old cards
		$n   = count( $plan );
		$a   = count( $alumni );
		$msg = sprintf( 'Moved %d %s; removed %d alumni %s.', $n, 1 === $n ? 'organization' : 'organizations', $a, 1 === $a ? 'entry' : 'entries' );
		cic_log( 'orgs_moved', 0, $msg );
		return [ true, $msg . ' Rebuild the Employers, Community and Alumni page snapshots in Appearance › Page snapshots.' ];
	} finally {
		cic_unlock( 'orgs_move' );
	}
}

/** The download link for the old Alumni entries. */
function cic_org_alumni_csv_url(): string {
	return add_query_arg(
		[
			'cic_orgs_alumni_csv' => 1,
			'_wpnonce'            => wp_create_nonce( 'cic_orgs_alumni_csv' ),
		],
		admin_url( 'admin.php?page=cic-accounts&tab=orgs&move=1' )
	);
}

/** The download link for every old Employers and Community entry, all fields. */
function cic_org_entries_csv_url(): string {
	return add_query_arg(
		[
			'cic_orgs_entries_csv' => 1,
			'_wpnonce'             => wp_create_nonce( 'cic_orgs_entries_csv' ),
		],
		admin_url( 'admin.php?page=cic-accounts&tab=orgs&move=1' )
	);
}

/** Organizations › Move the old lists: each entry with the organization it goes to, the alumni list, and Move. */
function cic_org_move_page(): void {
	echo '<p><a href="' . esc_url( cic_acct_url( [ 'tab' => 'orgs' ] ) ) . '">← Organizations</a></p><h2>Move the old partner lists</h2>';
	$moved = (int) get_option( 'cic_orgs_moved' );
	if ( $moved ) {
		echo '<p>The old Employers, Community Partners and Alumni lists were moved on ' . esc_html( cic_fmt_time( $moved ) ) . '. Logos and details are managed here in Organizations.</p>';
		return;
	}
	$entries = cic_org_legacy_entries();
	$alumni  = cic_org_legacy_posts( [ 'ci_alumni' ] );
	if ( ! $entries && ! $alumni ) {
		echo '<p>The old Employers, Community Partners and Alumni lists are empty. There’s nothing to move.</p>';
		return;
	}
	$orgs = cic_org_move_orgs();
	echo '<p style="max-width:820px">The public pages now show Partner Organizations. Choose the organization each entry from the old Employers, Community Partners and Alumni lists belongs to, then Move. Moving never takes anything away from an organization: an entry fills only the details it doesn’t have yet, a published entry makes it Listed, the entry’s Partnership level applies if it’s stronger, an entry in the old strip puts it In the Strip, and the entry’s image becomes the logo if there’s none. The old entries are then deleted. This happens once.</p>';
	echo '<form method="post" id="cic-move-form">';
	wp_nonce_field( 'cic_acct_do' );
	echo '<input type="hidden" name="cic_acct_do" value="orgs_move">';
	if ( $entries ) {
		echo '<table class="widefat striped" id="cic-move-orgs" style="max-width:1100px"><thead><tr><th>Entry</th><th>List</th><th>Status</th><th>Website</th><th>Moves to</th></tr></thead><tbody>';
		foreach ( $entries as $e ) {
			$match = cic_org_match( $e, $orgs );
			$sel   = '<select name="to[' . (int) $e['id'] . ']" aria-label="' . esc_attr( 'Organization for ' . $e['name'] ) . '"><option value="new">Create new</option>';
			foreach ( $orgs as $o ) {
				if ( $o['type'] === $e['kind'] ) {
					$sel .= '<option value="' . (int) $o['id'] . '"' . selected( $match, (int) $o['id'], false ) . '>' . esc_html( $o['name'] ) . '</option>';
				}
			}
			$sel .= '</select>';
			$cuts = cic_org_move_cuts( $e );
			$flag = $cuts ? '<br><span class="cic-move-cut" style="color:#b32d2e">' . implode( '<br>', array_map( 'esc_html', $cuts ) ) . '</span>' : '';
			echo '<tr><td><strong>' . esc_html( $e['name'] ) . '</strong>' . $flag . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $flag is built from escaped parts
			echo '<td>' . ( 'community' === $e['kind'] ? 'Community Partners' : 'Employers' ) . '</td><td>' . ( $e['published'] ? 'Published' : 'Draft' ) . '</td><td>' . esc_html( $e['site'] ) . '</td><td>' . $sel . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sel is built from escaped parts
		}
		echo '</tbody></table>';
		echo '<p>The notes under an entry’s name say what the move cuts or leaves behind. Keep a full copy of every entry first: <a href="' . esc_url( cic_org_entries_csv_url() ) . '">Download the Employers and Community entries (CSV)</a></p>';
	}
	if ( $alumni ) {
		$n = count( $alumni );
		echo '<h3>Alumni</h3><p>' . (int) $n . ' alumni ' . ( 1 === $n ? 'entry' : 'entries' ) . '. Alumni now show from their own Public Alumni Profiles, so moving deletes these. Keep a copy first: <a href="' . esc_url( cic_org_alumni_csv_url() ) . '">Download the alumni list (CSV)</a></p>';
		echo '<p><label><input type="checkbox" name="alumni_ok" value="1" required> I’ve downloaded the alumni list</label></p>';
	}
	echo '<p><button class="button button-primary">Move</button></p></form>';
}

/* The old Alumni entries as a CSV, for staff to keep before the move deletes them. */
add_action(
	'admin_init',
	function () {
		if ( empty( $_GET['cic_orgs_alumni_csv'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_orgs_alumni_csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="alumni-list-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Name', 'Program', 'Class year', 'Title', 'Company', 'Ways involved', 'Status' ] );
		foreach ( cic_org_legacy_posts( [ 'ci_alumni' ] ) as $p ) {
			$m = fn( string $k ) => get_post_meta( $p->ID, 'ci_' . $k, true );
			fputcsv(
				$out,
				array_map(
					'cic_csv_safe',
					[
						$p->post_title,
						implode( ', ', array_map( fn( $k ) => CIC_MAJORS[ $k ], cic_majors_of( $p->ID ) ) ),
						(string) $m( 'grad_year' ),
						(string) $m( 'job_title' ),
						(string) $m( 'company' ),
						implode( ', ', array_map( 'strval', (array) ( $m( 'ways' ) ?: [] ) ) ),
						'publish' === $p->post_status ? 'Published' : 'Draft',
					]
				)
			);
		}
		fclose( $out );
		exit;
	}
);

/* The old Employers and Community entries as a CSV, every field, for staff to keep before the move deletes them. */
add_action(
	'admin_init',
	function () {
		if ( empty( $_GET['cic_orgs_entries_csv'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_orgs_entries_csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="partner-entries-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Name', 'List', 'Status', 'Website', 'Location', 'Summary', 'Focus area', 'Semesters active', 'Partnership level', 'In the old strip', 'Ways engaged', 'Industries', 'Majors', 'Logo' ] );
		foreach ( cic_org_legacy_entries() as $e ) {
			fputcsv(
				$out,
				array_map(
					'cic_csv_safe',
					[
						$e['name'],
						'community' === $e['kind'] ? 'Community Partners' : 'Employers',
						$e['published'] ? 'Published' : 'Draft',
						$e['site'],
						$e['loc'],
						$e['summary'],
						$e['focus'],
						$e['semesters'],
						$e['level'],
						$e['strip'] ? 'Yes' : '',
						implode( ', ', $e['engaged'] ),
						implode( ', ', array_filter( array_map( fn( $id ) => $id ? get_the_title( $id ) : '', $e['industries'] ) ) ),
						implode( ', ', array_map( fn( $k ) => CIC_MAJORS[ $k ] ?? $k, $e['majors'] ) ),
						$e['thumb'] ? (string) wp_get_attachment_url( $e['thumb'] ) : '',
					]
				)
			);
		}
		fclose( $out );
		exit;
	}
);
