<?php
/**
 * Jobs › Application tracking (IA phase 5a, 2026-12-15): what students are applying to, from their application
 * trackers (user meta cic_apps, saved by POST ci/v1/me/apps). Reads only; stores nothing.
 *
 *  Summary     how many students track at least one application, and how many applications are at each stage
 *  By job      one row per job: its company, whether it's Active or Closed on the board (the stored jobs, by saved
 *              key), how many at each stage, and its students (name, program, graduation year, stage, date). Roles a
 *              student typed in by hand are grouped by company and role, labeled "Added by students".
 *  By student  one row per student: program, graduation year, how many applications, and the furthest stage reached
 *
 * A search (role or company), a program filter and a stage filter narrow every part. Alumni keep their tracker when
 * they graduate, so they are listed too, marked Alum. Students' notes are never read here: they write them for
 * themselves (the owner's decision, 2026-12-15).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** PURE. The tracker's stages, in its order, with their names (assets/js/account.js STAGES). */
function cic_track_stages(): array {
	return [
		'saved'     => 'Saved',
		'applied'   => 'Applied',
		'interview' => 'Interviewing',
		'offer'     => 'Offer',
		'closed'    => 'Closed',
	];
}

/**
 * PURE. Every tracker entry of every person, flat: [ uid, key, title, company, link, stage, date, program ]. $people:
 * [ uid => [ 'program' => …, 'apps' => cic_apps ] ]. An entry with no role is skipped and an unknown stage reads as
 * Applied, as the tracker saves them; the notes are left behind.
 */
function cic_track_entries( array $people ): array {
	$stages = cic_track_stages();
	$out    = [];
	foreach ( $people as $uid => $p ) {
		foreach ( (array) ( $p['apps'] ?? [] ) as $a ) {
			$a     = (array) $a;
			$title = trim( (string) ( $a['title'] ?? '' ) );
			if ( '' === $title ) {
				continue;
			}
			$stage = (string) ( $a['stage'] ?? '' );
			$out[] = [
				'uid'     => (int) $uid,
				'key'     => (string) ( $a['key'] ?? '' ),
				'title'   => $title,
				'company' => trim( (string) ( $a['company'] ?? '' ) ),
				'link'    => (string) ( $a['link'] ?? '' ),
				'stage'   => isset( $stages[ $stage ] ) ? $stage : 'applied',
				'date'    => (string) ( $a['date'] ?? '' ),
				'program' => (string) ( $p['program'] ?? '' ),
			];
		}
	}
	return $out;
}

/**
 * PURE. The entries that match: $s, words in the role or company (any letter case); $program, the person's program
 * exactly; $stage, the stage's key. '' matches everything.
 */
function cic_track_filter( array $entries, string $s, string $program, string $stage ): array {
	$s = mb_strtolower( trim( $s ) );
	return array_values(
		array_filter(
			$entries,
			fn( $e ) => ( '' === $program || $e['program'] === $program )
				&& ( '' === $stage || $e['stage'] === $stage )
				&& ( '' === $s || str_contains( mb_strtolower( $e['title'] . ' ' . $e['company'] ), $s ) )
		)
	);
}

/** PURE. How many entries at each stage, every stage listed: [ stage => n ]. */
function cic_track_counts( array $entries ): array {
	$out = array_fill_keys( array_keys( cic_track_stages() ), 0 );
	foreach ( $entries as $e ) {
		++$out[ $e['stage'] ];
	}
	return $out;
}

/** PURE. The furthest stage among some stages: Offer, then Interviewing, Applied, Saved, Closed. '' for none. */
function cic_track_furthest( array $stages ): string {
	foreach ( [ 'offer', 'interview', 'applied', 'saved', 'closed' ] as $s ) {
		if ( in_array( $s, $stages, true ) ) {
			return $s;
		}
	}
	return '';
}

/**
 * PURE. The entries grouped by job. An entry with a saved key joins its job; one typed in by hand joins the others
 * with the same company and role (any letter case and spacing). $boards: [ saved key => active | closed | partner ].
 * Each group: [ group, title, company, link, board (active, closed, partner, off: a job no longer stored, typed: added
 * by hand), counts, students (how many people), entries ], the most students first, then by role.
 */
function cic_track_by_job( array $entries, array $boards ): array {
	$fold   = fn( string $v ): string => mb_strtolower( (string) preg_replace( '/\s+/u', ' ', trim( $v ) ) );
	$groups = [];
	foreach ( $entries as $e ) {
		$g = '' !== $e['key'] ? 'k:' . $e['key'] : 't:' . $fold( $e['company'] ) . '|' . $fold( $e['title'] );
		if ( ! isset( $groups[ $g ] ) ) {
			$groups[ $g ] = [
				'group'   => $g,
				'title'   => $e['title'],
				'company' => $e['company'],
				'link'    => $e['link'],
				'board'   => '' === $e['key'] ? 'typed' : ( $boards[ $e['key'] ] ?? 'off' ),
				'entries' => [],
			];
		}
		$groups[ $g ]['entries'][] = $e;
	}
	foreach ( $groups as &$g ) {
		$g['counts']   = cic_track_counts( $g['entries'] );
		$g['students'] = count( array_unique( array_column( $g['entries'], 'uid' ) ) );
	}
	unset( $g );
	$groups = array_values( $groups );
	usort( $groups, fn( $a, $b ) => $b['students'] <=> $a['students'] ?: strnatcasecmp( $a['title'], $b['title'] ) ?: strnatcasecmp( $a['company'], $b['company'] ) );
	return $groups;
}

/** PURE. The entries by person: [ uid => [ counts, total, furthest ] ], in the order people first appear. */
function cic_track_by_student( array $entries ): array {
	$by = [];
	foreach ( $entries as $e ) {
		$by[ $e['uid'] ][] = $e;
	}
	$out = [];
	foreach ( $by as $uid => $list ) {
		$out[ $uid ] = [
			'counts'   => cic_track_counts( $list ),
			'total'    => count( $list ),
			'furthest' => cic_track_furthest( array_column( $list, 'stage' ) ),
		];
	}
	return $out;
}

/**
 * Students and alumni with a tracker entry: [ uid => [ name, kind (student or alumni), program, year, edit, apps ] ].
 * Program and year are a student's major and expected graduation year, or an alum's program and graduation year.
 */
function cic_track_people(): array {
	$ids = array_map(
		'intval',
		get_users(
			[
				'role__in' => [ 'ci_student', 'ci_alumni' ],
				'meta_key' => 'cic_apps', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only accounts with a tracker; staff-only, opened rarely
				'fields'   => 'ID',
			]
		)
	);
	if ( ! $ids ) {
		return [];
	}
	cache_users( $ids );
	update_meta_cache( 'user', $ids );
	$out = [];
	foreach ( $ids as $uid ) {
		$kind = cic_user_kind( $uid );
		$apps = cic_umeta_arr( $uid, 'cic_apps' );
		if ( ! $apps || ! in_array( $kind, [ 'student', 'alumni' ], true ) ) {
			continue;
		}
		$alum        = 'alumni' === $kind;
		$out[ $uid ] = [
			'name'    => wp_specialchars_decode( (string) get_userdata( $uid )->display_name, ENT_QUOTES ), // WordPress stores & < > as entities
			'kind'    => $kind,
			'program' => $alum ? ( CIC_ACCT_MAJORS[ (string) get_user_meta( $uid, 'cic_alum_program', true ) ] ?? '' ) : (string) cic_user_major_label( $uid ),
			'year'    => (int) get_user_meta( $uid, $alum ? 'cic_alum_year' : 'cic_grad_year', true ),
			'edit'    => (string) get_edit_user_link( $uid ),
			'apps'    => $apps,
		];
	}
	return $out;
}

/** Where each saved key is on the board: [ key => active | closed | partner ], from the stored jobs and the partner jobs. */
function cic_track_boards(): array {
	$out = [];
	foreach ( cic_jobs_records() as $r ) {
		$out[ $r['key'] ] = $r['state'];
	}
	foreach ( (array) cic_jobsub_public() as $j ) {
		if ( is_array( $j ) ) {
			$out[ cic_sj_key( $j ) ] ??= 'partner';
		}
	}
	return $out;
}

/** A tracker date (YYYY-MM-DD) as "Dec 3, 2026", or '—'. */
function cic_track_date( string $d ): string {
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? wp_date( 'M j, Y', strtotime( $d . ' 12:00:00' ) ) : '—';
}

/** Jobs › Application tracking. */
function cic_jobs_tracking_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	cic_jobs_first_import();
	$stages = cic_track_stages();
	$people = cic_track_people();
	$all    = cic_track_entries( $people );

	$programs = array_values( array_unique( array_filter( array_column( $all, 'program' ) ) ) );
	sort( $programs, SORT_NATURAL | SORT_FLAG_CASE );
	[ $paged, $s ] = cic_list_q();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- which view and filters to show
	$program = sanitize_text_field( wp_unslash( $_GET['program'] ?? '' ) );
	$program = in_array( $program, $programs, true ) ? $program : '';
	$stage   = sanitize_key( wp_unslash( $_GET['stage'] ?? '' ) );
	$stage   = isset( $stages[ $stage ] ) ? $stage : '';
	$view    = 'student' === sanitize_key( wp_unslash( $_GET['view'] ?? '' ) ) ? 'student' : 'job';
	// phpcs:enable
	$entries  = cic_track_filter( $all, $s, $program, $stage );
	$filtered = '' !== $s || '' !== $program || '' !== $stage;

	// the summary: how many people, and the count at each stage
	$counts = cic_track_counts( $entries );
	$n      = count( array_unique( array_column( $entries, 'uid' ) ) );
	echo '<ul class="cic-track-sum" aria-label="' . esc_attr( $filtered ? 'Summary of the applications that match' : 'Summary' ) . '">';
	echo '<li><b>' . (int) $n . '</b> ' . esc_html( 1 === $n ? 'student tracking' : 'students tracking' ) . '</li>';
	foreach ( $stages as $k => $label ) {
		echo '<li><b>' . (int) $counts[ $k ] . '</b> ' . esc_html( $label ) . '</li>';
	}
	echo '</ul>';

	// the tools: search, program and stage, and the two views
	$base = cic_admin_url( 'cic-jobs', 'tracking' );
	echo '<div class="cic-jobs-tools">';
	echo cic_list_search( 'Role or company' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	echo '<form method="get" class="cic-jobs-program" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="cic-jobs"><input type="hidden" name="tab" value="tracking">';
	if ( 'student' === $view ) {
		echo '<input type="hidden" name="view" value="student">';
	}
	if ( '' !== $s ) {
		echo '<input type="hidden" name="s" value="' . esc_attr( $s ) . '">';
	}
	if ( $programs ) {
		echo '<label for="cic-track-program">Program</label> <select id="cic-track-program" name="program"><option value="">All programs</option>';
		foreach ( $programs as $p ) {
			echo '<option value="' . esc_attr( $p ) . '"' . selected( $p, $program, false ) . '>' . esc_html( $p ) . '</option>';
		}
		echo '</select> ';
	}
	echo '<label for="cic-track-stage">Stage</label> <select id="cic-track-stage" name="stage"><option value="">All stages</option>';
	foreach ( $stages as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $k, $stage, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select> <button class="button">Show</button></form>';
	$keep = array_filter(
		[
			's'       => $s,
			'program' => $program,
			'stage'   => $stage,
		],
		'strlen'
	);
	echo '<nav class="cic-track-views" aria-label="View"><a href="' . esc_url( add_query_arg( $keep, $base ) ) . '"' . ( 'job' === $view ? ' aria-current="page"' : '' ) . '>By job</a>';
	echo '<a href="' . esc_url( add_query_arg( [ 'view' => 'student' ] + $keep, $base ) ) . '"' . ( 'student' === $view ? ' aria-current="page"' : '' ) . '>By student</a></nav>';
	echo '</div>';

	$rows  = 'job' === $view ? cic_track_by_job( $entries, cic_track_boards() ) : cic_track_by_student( $entries );
	$total = count( $rows );
	echo cic_list_pager( $total, CIC_JOBS_PER_PAGE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	if ( ! $rows ) {
		echo '<p class="cic-jobs-none">' . esc_html( $filtered ? 'No applications match.' : 'No applications yet. They appear here as students add them to their application tracker.' ) . '</p>';
		return;
	}
	$from  = ( min( $paged, max( 1, (int) ceil( $total / CIC_JOBS_PER_PAGE ) ) ) - 1 ) * CIC_JOBS_PER_PAGE;
	$who   = function ( int $uid ) use ( $people ): string {
		$p    = $people[ $uid ];
		$name = '' !== trim( $p['name'] ) ? $p['name'] : 'Account ' . $uid;
		$out  = $p['edit'] ? '<a href="' . esc_url( $p['edit'] ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
		return $out . ( 'alumni' === $p['kind'] ? ' <span class="cic-pill">Alum</span>' : '' );
	};
	$facts = function ( int $uid ) use ( $people ): array {
		$p = $people[ $uid ];
		return [ '' !== $p['program'] ? $p['program'] : '—', $p['year'] ? (string) $p['year'] : '—' ];
	};

	if ( 'student' === $view ) {
		$uids = array_keys( $rows );
		usort( $uids, fn( $a, $b ) => strnatcasecmp( $people[ $a ]['name'], $people[ $b ]['name'] ) ?: $a <=> $b );
		echo '<table class="widefat striped cic-jobs-table cic-track-table"><thead><tr>';
		foreach ( [ 'Student', 'Program', 'Graduation year', 'Applications', 'Furthest stage' ] as $h ) {
			echo '<th scope="col">' . esc_html( $h ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( array_slice( $uids, $from, CIC_JOBS_PER_PAGE ) as $uid ) {
			$r = $rows[ $uid ];
			echo '<tr><td><b>' . $who( (int) $uid ) . '</b></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			foreach ( $facts( (int) $uid ) as $v ) {
				echo '<td>' . esc_html( $v ) . '</td>';
			}
			echo '<td>' . (int) $r['total'] . '</td><td>' . esc_html( $stages[ $r['furthest'] ] ?? '—' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		return;
	}

	$boards = [
		'active'  => [ 'Active', 'is-ok' ],
		'closed'  => [ 'Closed', '' ],
		'partner' => [ 'Partner', 'is-info' ],
		'off'     => [ 'Not on the board', '' ],
		'typed'   => [ 'Added by students', 'is-warn' ],
	];
	$look   = cic_sj_look();
	echo '<table class="widefat striped cic-jobs-table cic-track-table"><thead><tr>';
	foreach ( array_merge( [ 'Job', 'Company', 'Board' ], array_values( $stages ), [ 'Students' ] ) as $h ) {
		echo '<th scope="col">' . esc_html( $h ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( array_slice( $rows, $from, CIC_JOBS_PER_PAGE ) as $g ) {
		$title       = $g['title'];
		$link        = 'typed' === $g['board'] ? '' : $g['link'];
		[ $bl, $bc ] = $boards[ $g['board'] ];
		echo '<tr>';
		echo '<td><b>' . ( wp_http_validate_url( $link ) ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $title ) . '<span class="screen-reader-text"> (opens in a new tab)</span></a>' : esc_html( $title ) ) . '</b></td>';
		$org = cic_sj_match(
			[
				'company' => $g['company'],
				'link'    => $link,
			],
			$look
		);
		echo '<td>' . cic_org_admin_link( $org, $g['company'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cic_org_admin_link() escapes
		echo '<td><span class="cic-pill' . ( $bc ? ' ' . esc_attr( $bc ) : '' ) . '">' . esc_html( $bl ) . '</span></td>';
		foreach ( $g['counts'] as $c ) {
			echo '<td>' . ( $c ? (int) $c : '<span aria-hidden="true">–</span><span class="screen-reader-text">0</span>' ) . '</td>';
		}
		// the students, behind a disclosure: name, program, graduation year, stage and date (never the notes)
		$list = $g['entries'];
		usort( $list, fn( $a, $b ) => strnatcasecmp( $people[ $a['uid'] ]['name'], $people[ $b['uid'] ]['name'] ) ?: strcmp( $b['date'], $a['date'] ) );
		echo '<td><details class="cic-track-who"><summary>' . esc_html( 1 === $g['students'] ? '1 student' : $g['students'] . ' students' ) . '<span class="screen-reader-text">' . esc_html( ' tracking ' . $title ) . '</span></summary><ul>';
		foreach ( $list as $e ) {
			$p    = $people[ $e['uid'] ];
			$bits = array_filter( [ $p['program'], $p['year'] ? 'Class of ' . $p['year'] : '', $stages[ $e['stage'] ], cic_track_date( $e['date'] ) ], fn( $v ) => '' !== $v && '—' !== $v );
			echo '<li>' . $who( $e['uid'] ) . ' · ' . esc_html( implode( ' · ', $bits ) ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $who() is built escaped
		}
		echo '</ul></details></td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
}
