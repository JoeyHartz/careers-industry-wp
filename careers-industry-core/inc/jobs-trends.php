<?php
/**
 * Jobs › Trends (IA phase 5b, 2026-12-16): Skills, Timing and Pay, the same figures as the job board feed's public
 * Trends pages, for every Administrator.
 *
 *  Where the numbers come from  the feed repository commits the data its three Trends pages embed, with each feed build:
 *                               reports/skills-dashboard.json, reports/timing.json and reports/pay.json (its
 *                               scripts/trends_reports.py). Each is one anonymous row of numbers per counted posting,
 *                               with the names the numbers point to. This site reads them from the repository and
 *                               branch set in Jobs › Settings (cic_trends_base()), at most once an hour after a job
 *                               import (a cron event, so no visitor waits on it) and whenever "Refresh feed now" is
 *                               used. Each file's last good copy is kept (option cic_trends_<kind>), and how the last
 *                               read went is option cic_trends_read.
 *  How the figures are worked out  cic_trends_skills(), cic_trends_timing() and cic_trends_pay() count the rows that
 *                               match the Program and Industry choice exactly as the feed site's pages do (its
 *                               skills_dashboard.html, site_timing.html and site_pay.html), so the rules (medians, the
 *                               small-sample limit, what timing leaves out, pay conversion) stay the feed's.
 *  The screen                   three views sharing one Program and Industry choice (Skills adds Kind of skill),
 *                               drawn as plain HTML and CSS bars and tables, light and dark, nothing loaded from
 *                               outside. Until the feed publishes a file, its view says it isn't available yet.
 *
 * Phase 4's Closed job records are not what Trends reads: the feed's files go back to October 2026 and carry the
 * skills, industry and pay details this site doesn't import (the owner's decision 3, 2026-12-15).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The three report files, by view, in the feed repository. */
const CIC_TRENDS_FILES = [
	'skills' => 'reports/skills-dashboard.json',
	'timing' => 'reports/timing.json',
	'pay'    => 'reports/pay.json',
];

/** Read the files at most this often after a job import (seconds); "Refresh feed now" reads them at once. */
const CIC_TRENDS_EVERY = HOUR_IN_SECONDS;

/** The views' names. */
function cic_trends_views(): array {
	return [
		'skills' => 'Skills',
		'timing' => 'Timing',
		'pay'    => 'Pay',
	];
}

/**
 * PURE. The address the report files sit under ("https://raw.githubusercontent.com/owner/repo/branch/"), from Jobs ›
 * Settings ($o: cic_jobs_opts()), or '' when the setting names no GitHub repository (a direct link to some other JSON
 * file). A repository link uses the Branch setting; a link to a file on GitHub, or its raw address, names its own branch.
 */
function cic_trends_base( array $o ): string {
	$repo = trim( (string) ( $o['repo'] ?? '' ) );
	if ( preg_match( '#^https?://raw\.githubusercontent\.com/([^/]+)/([^/]+)/([^/]+)/#i', $repo, $m )
		|| preg_match( '#^https?://(?:www\.)?github\.com/([^/]+)/([^/]+)/blob/([^/]+)/#i', $repo, $m ) ) {
		return 'https://raw.githubusercontent.com/' . $m[1] . '/' . $m[2] . '/' . $m[3] . '/';
	}
	if ( preg_match( '#\.json(\?.*)?$#i', $repo ) ) {
		return '';
	}
	if ( preg_match( '~^https?://(?:www\.)?github\.com/([^/]+)/([^/#?]+)~i', $repo, $m ) ) {
		$name = preg_replace( '#\.git$#', '', $m[2] );
		return 'https://raw.githubusercontent.com/' . $m[1] . '/' . $name . '/' . rawurlencode( (string) ( $o['branch'] ?? '' ) ?: 'main' ) . '/';
	}
	return '';
}

/**
 * PURE. Whether $d is a report file of this kind that the screen can draw: its rows, and the lists their numbers point
 * to, are there and are lists, and each program, industry and skill has the names the screen prints.
 */
function cic_trends_valid( string $kind, $d ): bool {
	if ( ! is_array( $d ) || ! is_string( $d['date'] ?? null ) ) {
		return false;
	}
	$lists = [
		'skills' => [ 'rows', 'programs', 'industries', 'months', 'skills', 'categories', 'proposedSkills' ],
		'timing' => [ 'rows', 'programs', 'industries', 'types', 'cycles', 'months', 'employers' ],
		'pay'    => [ 'rows', 'programs', 'industries', 'types', 'hourlyTypes' ],
	];
	if ( ! isset( $lists[ $kind ] ) ) {
		return false;
	}
	foreach ( $lists[ $kind ] as $k ) {
		if ( ! is_array( $d[ $k ] ?? null ) || array_values( $d[ $k ] ) !== $d[ $k ] ) {
			return false;
		}
	}
	// the named lists the screen prints from: each item has its names as text
	$named = [
		'programs'   => [ 'id', 'label' ],
		'industries' => [ 'id', 'name' ],
		'skills'     => [ 'name', 'category' ],
	];
	foreach ( $named as $k => $fields ) {
		foreach ( (array) ( $d[ $k ] ?? [] ) as $item ) {
			foreach ( $fields as $f ) {
				if ( ! is_array( $item ) || ! is_string( $item[ $f ] ?? null ) ) {
					return false;
				}
			}
		}
	}
	foreach ( $d['rows'] as $r ) {
		if ( ! is_array( $r ) || count( $r ) < [
			'skills' => 5,
			'timing' => 9,
			'pay'    => 7,
		][ $kind ] ) {
			return false;
		}
	}
	return true;
}

/**
 * Read the three report files from GitHub. Without $force, only when the last read is older than CIC_TRENDS_EVERY or
 * was from another repository. A good file replaces its kept copy; a missing one (404: the feed doesn't publish it yet)
 * or a failed one leaves the copy as it was. Returns how the read went, also kept as option cic_trends_read:
 * { time, base, ok: [kinds], missing: [kinds], failed: { kind: message } }.
 */
function cic_trends_read( bool $force = false ): array {
	$base = cic_trends_base( cic_jobs_opts() );
	$last = get_option( 'cic_trends_read' );
	if ( ! $force && is_array( $last ) && ( $last['base'] ?? null ) === $base && time() - (int) ( $last['time'] ?? 0 ) < CIC_TRENDS_EVERY ) {
		return $last;
	}
	$out = [
		'time'    => time(),
		'base'    => $base,
		'ok'      => [],
		'missing' => [],
		'failed'  => [],
	];
	if ( '' !== $base ) {
		foreach ( CIC_TRENDS_FILES as $kind => $path ) {
			$r = cic_http_get( $base . $path, 'application/json', 12 );
			if ( is_wp_error( $r ) ) {
				$out['failed'][ $kind ] = $r->get_error_message();
				continue;
			}
			$code = (int) wp_remote_retrieve_response_code( $r );
			if ( 404 === $code ) {
				$out['missing'][] = $kind;
				continue;
			}
			$d = 200 === $code ? json_decode( wp_remote_retrieve_body( $r ), true ) : null;
			if ( 200 !== $code ) {
				$out['failed'][ $kind ] = 'GitHub answered HTTP ' . $code . '.';
			} elseif ( ! cic_trends_valid( $kind, $d ) ) {
				$out['failed'][ $kind ] = 'The file isn’t a Trends report this site can read.';
			} else {
				update_option(
					'cic_trends_' . $kind,
					[
						'time' => time(),
						'base' => $base,
						'data' => $d,
					],
					false
				);
				$out['ok'][] = $kind;
			}
		}
	}
	update_option( 'cic_trends_read', $out, false );
	return $out;
}
add_action(
	'cic_trends_read',
	function () {
		cic_trends_read();
	}
);
/** After a job import: read the report files in the background when they are due (cic_jobs_fetch() calls this). */
function cic_trends_due() {
	$last = get_option( 'cic_trends_read' );
	if ( is_array( $last ) && ( $last['base'] ?? null ) === cic_trends_base( cic_jobs_opts() ) && time() - (int) ( $last['time'] ?? 0 ) < CIC_TRENDS_EVERY ) {
		return;
	}
	if ( ! wp_next_scheduled( 'cic_trends_read' ) ) {
		wp_schedule_single_event( time(), 'cic_trends_read' );
	}
}

/** A kept copy of one report file, { time, data }, or null: none yet, or it came from a repository no longer set. */
function cic_trends_copy( string $kind ): ?array {
	$c = get_option( 'cic_trends_' . $kind );
	if ( ! is_array( $c ) || ( $c['base'] ?? null ) !== cic_trends_base( cic_jobs_opts() ) || ! cic_trends_valid( $kind, $c['data'] ?? null ) ) {
		return null;
	}
	return $c;
}

/* ---------- Counting (PURE): the feed site's pages, in PHP ---------- */

/** PURE. The median of a list of numbers, or null for none (the feed site's median()). */
function cic_trends_median( array $v ) {
	sort( $v );
	$n = count( $v );
	if ( ! $n ) {
		return null;
	}
	return $n % 2 ? $v[ ( $n - 1 ) / 2 ] : ( $v[ $n / 2 - 1 ] + $v[ $n / 2 ] ) / 2;
}

/**
 * PURE. The rows that match the choice: $bit is the program's place in the file's programs list (-1 for all), $ind the
 * industry's place in its industries list (-1 for all); $icol is the column the industry index is in.
 */
function cic_trends_rows( array $rows, int $bit, int $ind, int $icol ): array {
	return array_values(
		array_filter(
			$rows,
			fn( $r ) => ( $bit < 0 || ( ( (int) $r[0] >> $bit ) & 1 ) ) && ( $ind < 0 || (int) $r[ $icol ] === $ind )
		)
	);
}

/** PURE. The places of a program id and an industry id in a report file's lists: [ bit, industry ], -1 for all or unknown. */
function cic_trends_choice( array $R, string $program, string $industry ): array {
	$bit = array_search( $program, array_column( (array) $R['programs'], 'id' ), true );
	$ind = array_search( $industry, array_column( (array) $R['industries'], 'id' ), true );
	return [ false === $bit ? -1 : (int) $bit, false === $ind ? -1 : (int) $ind ];
}

/** PURE. A count out of a group, the feed's way: { count, of, pct } where pct is a whole percent, or null below $small. */
function cic_trends_stat( int $count, int $of, int $small ): array {
	return [
		'count' => $count,
		'of'    => $of,
		'pct'   => $of && $of >= $small ? (int) round( $count / $of * 100 ) : null,
	];
}

/**
 * PURE. Trends › Skills for a choice ($kind: a kind of skill, '' for all), as the feed's skills_dashboard.html counts
 * it: { n, req, tagged, any (stats), top: up to 15 [ name, kind, stat ], kinds: [ name, skills, stat ], months: the
 * months with enough postings [ YYYY-MM, n ], skipped (months left out), trend: the first 5 skills [ name, [ stat per
 * month ] ], table: every skill shown [ name, kind, stat, [ stat per month in the file ] ], allMonths, proposed }.
 */
function cic_trends_skills( array $R, string $program, string $industry, string $kind ): array {
	$small         = (int) ( $R['smallSampleBelow'] ?? 20 );
	[ $bit, $ind ] = cic_trends_choice( $R, $program, $industry );
	$rows          = cic_trends_rows( (array) $R['rows'], $bit, $ind, 2 );
	$months        = (array) $R['months'];
	$skills        = (array) $R['skills'];
	$n             = count( $rows );
	$req           = 0;
	$tagged        = 0;
	$any           = 0;
	$per_month     = array_fill( 0, count( $months ), 0 );
	$per_skill     = array_fill( 0, count( $skills ), 0 );
	$skill_month   = array_fill( 0, count( $skills ), $per_month );
	$per_kind      = array_fill_keys( array_map( 'strval', (array) $R['categories'] ), 0 );
	foreach ( $rows as $r ) {
		$mi = (int) $r[1];
		if ( isset( $per_month[ $mi ] ) ) {
			++$per_month[ $mi ];
		}
		$req    += (int) $r[3] & 1 ? 1 : 0;
		$tagged += (int) $r[3] & 2 ? 1 : 0;
		$list    = array_values( array_filter( (array) $r[4], fn( $si ) => isset( $skills[ (int) $si ] ) ) );
		$any    += $list ? 1 : 0;
		$kinds   = [];
		foreach ( $list as $si ) {
			++$per_skill[ (int) $si ];
			if ( isset( $skill_month[ (int) $si ][ $mi ] ) ) {
				++$skill_month[ (int) $si ][ $mi ];
			}
			$kinds[ (string) ( $skills[ (int) $si ]['category'] ?? '' ) ] = 1;
		}
		foreach ( array_keys( $kinds ) as $k ) {
			if ( isset( $per_kind[ $k ] ) ) {
				++$per_kind[ $k ];
			}
		}
	}
	// the skills shown: of the chosen kind, asked for at least once, most asked-for first
	$shown = [];
	foreach ( $skills as $i => $s ) {
		if ( ( '' === $kind || ( $s['category'] ?? '' ) === $kind ) && $per_skill[ $i ] > 0 ) {
			$shown[] = $i;
		}
	}
	usort( $shown, fn( $a, $b ) => $per_skill[ $b ] <=> $per_skill[ $a ] ?: strnatcasecmp( (string) $skills[ $a ]['name'], (string) $skills[ $b ]['name'] ) );
	$valid  = array_keys( array_filter( $months, fn( $m ) => (bool) preg_match( '/^\d{4}-\d{2}$/', (string) $m ) ) );
	$enough = array_values( array_filter( $valid, fn( $mi ) => $per_month[ $mi ] >= $small ) );
	$row    = fn( $i ) => [ (string) $skills[ $i ]['name'], (string) $skills[ $i ]['category'], cic_trends_stat( $per_skill[ $i ], $n, $small ) ];
	return [
		'n'         => $n,
		'req'       => cic_trends_stat( $req, $n, $small ),
		'tagged'    => cic_trends_stat( $tagged, $n, $small ),
		'any'       => cic_trends_stat( $any, $n, $small ),
		'top'       => array_map( $row, array_slice( $shown, 0, 15 ) ),
		'kinds'     => array_map(
			fn( $k ) => [ $k, count( array_filter( $skills, fn( $s ) => ( $s['category'] ?? '' ) === $k ) ), cic_trends_stat( $per_kind[ $k ], $n, $small ) ],
			array_keys( $per_kind )
		),
		'months'    => array_map( fn( $mi ) => [ (string) $months[ $mi ], $per_month[ $mi ] ], $enough ),
		'skipped'   => count( $valid ) - count( $enough ),
		'trend'     => array_map(
			fn( $i ) => [ (string) $skills[ $i ]['name'], array_map( fn( $mi ) => cic_trends_stat( $skill_month[ $i ][ $mi ], $per_month[ $mi ], $small ), $enough ) ],
			array_slice( $shown, 0, 5 )
		),
		'allMonths' => array_map( fn( $mi ) => (string) $months[ $mi ], $valid ),
		'table'     => array_map(
			fn( $i ) => array_merge( $row( $i ), [ array_map( fn( $mi ) => cic_trends_stat( $skill_month[ $i ][ $mi ], $per_month[ $mi ], $small ), $valid ) ] ),
			$shown
		),
		'proposed'  => array_values( array_filter( (array) $R['proposedSkills'], 'is_array' ) ),
	];
}

/** PURE. For each group, [ name, n, median or null when n is under $min ], groups with nothing measured left out. */
function cic_trends_typical( array $groups, int $min ): array {
	$out = [];
	foreach ( $groups as [ $name, $values ] ) {
		if ( $values ) {
			$out[] = [ $name, count( $values ), count( $values ) >= $min ? cic_trends_median( $values ) : null ];
		}
	}
	return $out;
}

/**
 * PURE. Trends › Timing for a choice, as the feed's site_timing.html counts it: { n, timed, byEmployer, upDays, open,
 * cycles: [ name, [ count per month ] ] (cycles with jobs), hist: [ name, count ], byType, byProgram, byIndustry
 * (cic_trends_typical()), openBy: [ industry, n, [ count per type ] ], employers: [ name, [ count per month ] ] }.
 * Row: [ program bits, industry, type, cycle, month (-1: left out of timing), dated by the employer, open now, days up
 * (-1: not measured), employer ].
 */
function cic_trends_timing( array $R, string $program, string $industry ): array {
	[ $bit, $ind ] = cic_trends_choice( $R, $program, $industry );
	$rows          = cic_trends_rows( (array) $R['rows'], $bit, $ind, 1 );
	$min           = (int) ( $R['minForMedian'] ?? 5 );
	$months        = (array) $R['months'];
	$timed         = array_values( array_filter( $rows, fn( $r ) => (int) $r[4] >= 0 ) );
	$up            = array_values( array_filter( $rows, fn( $r ) => (int) $r[7] >= 0 ) );
	$open          = array_values( array_filter( $rows, fn( $r ) => (bool) $r[6] ) );
	$days          = array_map( fn( $r ) => (int) $r[7], $up );
	$zero          = array_fill( 0, count( $months ), 0 );

	$cycles = array_merge( array_map( 'strval', (array) $R['cycles'] ), [ 'Not stated' ] );
	$grid   = array_fill( 0, count( $cycles ), $zero );
	foreach ( $timed as $r ) {
		$c  = (int) $r[3] < 0 || ! isset( $R['cycles'][ (int) $r[3] ] ) ? count( $cycles ) - 1 : (int) $r[3];
		$mi = (int) $r[4];
		if ( isset( $grid[ $c ][ $mi ] ) ) {
			++$grid[ $c ][ $mi ];
		}
	}
	$cycle_rows = [];
	foreach ( $cycles as $i => $name ) {
		if ( array_sum( $grid[ $i ] ) ) {
			$cycle_rows[] = [ $name, $grid[ $i ] ];
		}
	}

	$hist = [];
	foreach ( [ [ 0, 7, 'Up to a week' ], [ 8, 14, '8 to 14 days' ], [ 15, 21, '15 to 21 days' ], [ 22, 28, '22 to 28 days' ], [ 29, PHP_INT_MAX, 'More than 4 weeks' ] ] as [ $lo, $hi, $name ] ) {
		$hist[] = [ $name, count( array_filter( $days, fn( $d ) => $d >= $lo && $d <= $hi ) ) ];
	}
	$of = fn( array $list, callable $keep ) => array_map( fn( $r ) => (int) $r[7], array_values( array_filter( $list, $keep ) ) );

	$by_industry = [];
	foreach ( (array) $R['industries'] as $i => $x ) {
		$by_industry[] = [ (string) $x['name'], $of( $up, fn( $r ) => (int) $r[1] === $i ) ];
	}
	// most measured first; ties keep the file's order, as the feed's sort does
	$order = array_keys( $by_industry );
	usort( $order, fn( $a, $b ) => count( $by_industry[ $b ][1] ) <=> count( $by_industry[ $a ][1] ) ?: $a <=> $b );

	$types   = array_map( 'strval', (array) $R['types'] );
	$open_by = [];
	foreach ( (array) $R['industries'] as $i => $x ) {
		$in = array_values( array_filter( $open, fn( $r ) => (int) $r[1] === $i ) );
		if ( $in ) {
			$open_by[] = [ (string) $x['name'], count( $in ), array_map( fn( $ti ) => count( array_filter( $in, fn( $r ) => (int) $r[2] === $ti ) ), array_keys( $types ) ) ];
		}
	}
	usort( $open_by, fn( $a, $b ) => $b[1] <=> $a[1] ?: strnatcasecmp( $a[0], $b[0] ) );

	$per = [];
	foreach ( $timed as $r ) {
		$e = (int) $r[8];
		if ( isset( $R['employers'][ $e ] ) ) {
			$per[ $e ] = $per[ $e ] ?? $zero;
			if ( isset( $per[ $e ][ (int) $r[4] ] ) ) {
				++$per[ $e ][ (int) $r[4] ];
			}
		}
	}
	$emps = [];
	foreach ( $per as $e => $counts ) {
		if ( array_sum( $counts ) >= (int) ( $R['minForEmployerRow'] ?? 3 ) ) {
			$emps[] = [ (string) $R['employers'][ $e ], $counts ];
		}
	}
	usort( $emps, fn( $a, $b ) => array_sum( $b[1] ) <=> array_sum( $a[1] ) ?: strnatcasecmp( $a[0], $b[0] ) );

	return [
		'n'          => count( $rows ),
		'timed'      => count( $timed ),
		'byEmployer' => count( array_filter( $timed, fn( $r ) => (bool) $r[5] ) ),
		'upDays'     => $days,
		'open'       => count( $open ),
		'cycles'     => $cycle_rows,
		'hist'       => $hist,
		'byType'     => cic_trends_typical( array_map( fn( $ti ) => [ $types[ $ti ], $of( $up, fn( $r ) => (int) $r[2] === $ti ) ], array_keys( $types ) ), $min ),
		'byProgram'  => cic_trends_typical( array_map( fn( $pi ) => [ (string) $R['programs'][ $pi ]['label'], $of( $up, fn( $r ) => ( ( (int) $r[0] >> $pi ) & 1 ) === 1 ) ], array_keys( (array) $R['programs'] ) ), $min ),
		'byIndustry' => cic_trends_typical( array_map( fn( $i ) => $by_industry[ $i ], $order ), $min ),
		'openBy'     => $open_by,
		'employers'  => $emps,
	];
}

/**
 * PURE. Trends › Pay for a choice, as the feed's site_pay.html counts it: { n, says, hourly, yearly (each: { n, typical,
 * hist: [ name, count ], byType, byProgram, byIndustry }), stated: [ type, says, of ] }. A job counts at the midpoint of
 * its range. Row: [ program bits, industry, type, basis (0 per hour, 1 per year, -1 not comparable), low, high, says
 * something about pay ].
 */
function cic_trends_pay( array $R, string $program, string $industry ): array {
	[ $bit, $ind ] = cic_trends_choice( $R, $program, $industry );
	$rows          = cic_trends_rows( (array) $R['rows'], $bit, $ind, 1 );
	$min           = (int) ( $R['minForMedian'] ?? 5 );
	$types         = array_map( 'strval', (array) $R['types'] );
	$mid           = fn( $r ) => ( (float) $r[4] + (float) $r[5] ) / 2;
	$side          = function ( int $basis, array $edges, array $type_names ) use ( $rows, $min, $types, $mid, $R ) {
		$in   = array_values( array_filter( $rows, fn( $r ) => (int) $r[3] === $basis ) );
		$mids = array_map( $mid, $in );
		$hist = [];
		foreach ( $edges as $i => $lo ) {
			$hi     = $edges[ $i + 1 ] ?? INF;
			$hist[] = [ $lo, $hi, count( array_filter( $mids, fn( $v ) => $v >= $lo && $v < $hi ) ) ];
		}
		$group  = fn( callable $keep ) => array_map( $mid, array_values( array_filter( $in, $keep ) ) );
		$by_ind = [];
		foreach ( (array) $R['industries'] as $i => $x ) {
			$by_ind[] = [ (string) $x['name'], $group( fn( $r ) => (int) $r[1] === $i ) ];
		}
		$order = array_keys( $by_ind );
		usort( $order, fn( $a, $b ) => count( $by_ind[ $b ][1] ) <=> count( $by_ind[ $a ][1] ) ?: $a <=> $b );
		return [
			'n'          => count( $in ),
			'typical'    => count( $in ) >= $min ? cic_trends_median( $mids ) : null,
			'hist'       => $mids ? $hist : [],
			'byType'     => cic_trends_typical(
				array_map( fn( $ti ) => [ $types[ $ti ], $group( fn( $r ) => (int) $r[2] === $ti ) ], array_keys( array_filter( $types, fn( $t ) => in_array( $t, $type_names, true ) ) ) ),
				$min
			),
			'byProgram'  => cic_trends_typical( array_map( fn( $pi ) => [ (string) $R['programs'][ $pi ]['label'], $group( fn( $r ) => ( ( (int) $r[0] >> $pi ) & 1 ) === 1 ) ], array_keys( (array) $R['programs'] ) ), $min ),
			'byIndustry' => cic_trends_typical( array_map( fn( $i ) => $by_ind[ $i ], $order ), $min ),
		];
	};
	$stated        = [];
	foreach ( $types as $ti => $t ) {
		$in = array_values( array_filter( $rows, fn( $r ) => (int) $r[2] === $ti ) );
		if ( $in ) {
			$stated[] = [ $t, count( array_filter( $in, fn( $r ) => (bool) $r[6] ) ), count( $in ) ];
		}
	}
	return [
		'n'      => count( $rows ),
		'says'   => count( array_filter( $rows, fn( $r ) => (bool) $r[6] ) ),
		'hourly' => $side( 0, [ 0, 18, 22, 26, 30, 40 ], array_map( 'strval', (array) $R['hourlyTypes'] ) ),
		'yearly' => $side( 1, [ 0, 50000, 60000, 70000, 85000, 100000 ], [] ),
		'stated' => $stated,
	];
}

/** PURE. Money the feed's way: per hour to the cent ("$25.13/hr", "$25/hr"), per year to the hundred ("$70,000"). */
function cic_trends_money( $v, int $basis ): string {
	if ( 0 === $basis ) {
		return '$' . preg_replace( '/\.00$/', '', number_format( round( (float) $v, 2 ), 2, '.', '' ) ) . '/hr';
	}
	return '$' . number_format( round( (float) $v / 100 ) * 100 );
}

/** PURE. Days the feed's way: "18 days", "16.5 days", "1 day". */
function cic_trends_days( $v ): string {
	$v = round( (float) $v, 1 );
	$t = rtrim( rtrim( number_format( $v, 1, '.', '' ), '0' ), '.' );
	return $t . ( 1.0 === $v ? ' day' : ' days' );
}

/** PURE. "2026-11" as "Nov 2026". */
function cic_trends_month( string $m ): string {
	if ( ! preg_match( '/^(\d{4})-(\d{2})$/', $m, $x ) || (int) $x[2] < 1 || (int) $x[2] > 12 ) {
		return $m;
	}
	return [ 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ][ (int) $x[2] - 1 ] . ' ' . $x[1];
}

/* ---------- Drawing ---------- */

/**
 * A list of bars: $items [ label, value (null: no bar), shown figure, the rest of the line ]. Bars are scaled to the
 * largest value; the figures are text, so the list reads the same without the bars.
 */
function cic_trends_bars( array $items, string $empty ): string {
	if ( ! $items ) {
		return '<p class="cic-trends-none">' . esc_html( $empty ) . '</p>';
	}
	$max = max( array_map( fn( $i ) => (float) ( $i[1] ?? 0 ), $items ) ) ?: 1;
	$out = '<dl class="cic-trends-bars">';
	foreach ( $items as [ $label, $value, $figure, $rest ] ) {
		$out .= '<dt>' . esc_html( $label ) . '</dt><dd>';
		$out .= null === $value ? '' : '<i aria-hidden="true" style="width:' . esc_attr( (string) ( $value > 0 ? max( 1, round( (float) $value / $max * 60, 1 ) ) : 0 ) ) . '%"></i>';
		$out .= ( null === $value ? '<em>' . esc_html( $figure ) . '</em>' : '<b>' . esc_html( $figure ) . '</b>' ) . ( '' !== $rest ? ' <span>' . esc_html( $rest ) . '</span>' : '' ) . '</dd>';
	}
	return $out . '</dl>';
}

/** Typical-figure bars (cic_trends_typical()'s groups). $fmt draws the figure, $noun counts the group ("closed job"). */
function cic_trends_typical_bars( array $groups, callable $fmt, string $noun, string $empty ): string {
	return cic_trends_bars(
		array_map( fn( $g ) => [ $g[0], $g[2], null === $g[2] ? 'too few to say' : $fmt( $g[2] ), $g[1] . ' ' . $noun . ( 1 === $g[1] ? '' : 's' ) ], $groups ),
		$empty
	);
}

/** A table of counts by month, shaded by size: $rows [ name, [ count per month ] ], with a Total column. */
function cic_trends_grid( string $corner, array $months, array $rows, string $caption ): string {
	$max = 1;
	foreach ( $rows as [ , $counts ] ) {
		$max = $counts ? max( $max, ...$counts ) : $max;
	}
	$out = '<div class="cic-trends-scroll"><table class="cic-trends-grid"><caption class="screen-reader-text">' . esc_html( $caption ) . '</caption><thead><tr><th scope="col">' . esc_html( $corner ) . '</th>';
	foreach ( $months as $m ) {
		$out .= '<th scope="col" class="num">' . esc_html( cic_trends_month( (string) $m ) ) . '</th>';
	}
	$out .= '<th scope="col" class="num">Total</th></tr></thead><tbody>';
	foreach ( $rows as [ $name, $counts ] ) {
		$out .= '<tr><th scope="row">' . esc_html( $name ) . '</th>';
		foreach ( $counts as $v ) {
			$heat = ! $v ? '' : ( $v * 3 >= $max * 2 ? ' h3' : ( $v * 3 >= $max ? ' h2' : ' h1' ) );
			$out .= '<td class="num' . $heat . '">' . ( $v ? (int) $v : '' ) . '</td>';
		}
		$out .= '<td class="num"><b>' . (int) array_sum( $counts ) . '</b></td></tr>';
	}
	return $out . '</tbody></table></div>';
}

/** Tiles: [ label, figure, line under it, share for a meter (0-100) or null ]. */
function cic_trends_tiles( array $tiles ): string {
	$out = '<ul class="cic-trends-tiles">';
	foreach ( $tiles as [ $label, $figure, $line, $meter ] ) {
		$out .= '<li><span>' . esc_html( $label ) . '</span><b>' . esc_html( $figure ) . '</b><small>' . esc_html( $line ) . '</small>';
		if ( null !== $meter ) {
			$out .= '<span class="cic-trends-meter" aria-hidden="true"><i style="width:' . esc_attr( (string) round( $meter, 1 ) ) . '%"></i></span>';
		}
		$out .= '</li>';
	}
	return $out . '</ul>';
}

/** A section of the screen: a heading, a line under it, and its body (built escaped). */
function cic_trends_panel( string $title, string $note, string $body ): string {
	return '<section class="cic-trends-panel"><h2>' . esc_html( $title ) . '</h2>' . ( '' !== $note ? '<p>' . esc_html( $note ) . '</p>' : '' ) . $body . '</section>';
}

/** "1 job" or "3 jobs". */
function cic_trends_n( int $n, string $noun ): string {
	return $n . ' ' . $noun . ( 1 === $n ? '' : 's' );
}

/** How the last read went ({ time, base, ok, missing, failed }), or null: none yet, or it was of a repository no longer set. */
function cic_trends_last(): ?array {
	$last = get_option( 'cic_trends_read' );
	return is_array( $last ) && ( $last['base'] ?? null ) === cic_trends_base( cic_jobs_opts() ) ? $last : null;
}

/** How the last read went, as one line for Jobs › Settings. */
function cic_trends_line(): string {
	$last = cic_trends_last();
	if ( '' === cic_trends_base( cic_jobs_opts() ) ) {
		return cic_status_line( false, 'Trends needs a GitHub repository: set one above.' );
	}
	if ( ! is_array( $last ) ) {
		return '<span class="description">Not read yet. Trends is read after the next job import.</span>';
	}
	$when  = wp_date( 'M j, g:i a', (int) $last['time'] );
	$names = cic_trends_views();
	$have  = [];
	foreach ( array_keys( $names ) as $k ) {
		$c = cic_trends_copy( $k );
		if ( $c ) {
			$have[] = $names[ $k ];
		}
	}
	$skills = cic_trends_copy( 'skills' );
	$asof   = $skills ? ', figures as of ' . wp_date( 'M j, Y', strtotime( $skills['data']['date'] . ' 12:00:00' ) ) : '';
	$out    = ! empty( $last['failed'] )
		? cic_status_line( false, 'Couldn’t read ' . implode( ', ', array_map( fn( $k ) => $names[ $k ] ?? $k, array_keys( $last['failed'] ) ) ) . ' on ' . $when . ': ' . reset( $last['failed'] ) )
		: cic_status_line( true, 'Read ' . $when );
	if ( $have ) {
		$out .= ' · ' . esc_html( implode( ', ', $have ) . $asof );
	}
	if ( ! empty( $last['missing'] ) ) {
		$out .= '<br><span class="description">' . esc_html( implode( ' and ', array_map( fn( $k ) => $names[ $k ] ?? $k, $last['missing'] ) ) . ( 1 === count( $last['missing'] ) ? ' isn’t' : ' aren’t' ) . ' published by the feed yet.' ) . '</span>';
	}
	return $out;
}

/** Jobs › Trends. */
function cic_jobs_trends_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$names = cic_trends_views();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- which view and filters to show
	$view     = sanitize_key( wp_unslash( $_GET['view'] ?? '' ) );
	$view     = isset( $names[ $view ] ) ? $view : 'skills';
	$program  = sanitize_text_field( wp_unslash( $_GET['program'] ?? '' ) );
	$industry = sanitize_key( wp_unslash( $_GET['industry'] ?? '' ) );
	$kind     = sanitize_text_field( wp_unslash( $_GET['kind'] ?? '' ) );
	// phpcs:enable
	$copies     = array_map( 'cic_trends_copy', array_combine( array_keys( $names ), array_keys( $names ) ) );
	$any        = array_values( array_filter( $copies ) );
	$R          = $copies[ $view ]['data'] ?? null;
	$names_from = $R ?: ( $any[0]['data'] ?? null ); // the choice's lists, from this view's file or any other
	$programs   = $names_from ? (array) $names_from['programs'] : [];
	$industries = $names_from ? (array) $names_from['industries'] : [];
	$program    = in_array( $program, array_column( $programs, 'id' ), true ) ? $program : '';
	$industry   = in_array( $industry, array_column( $industries, 'id' ), true ) ? $industry : '';
	$kinds      = 'skills' === $view && $R ? array_map( 'strval', (array) $R['categories'] ) : [];
	$kind       = in_array( $kind, $kinds, true ) ? $kind : '';
	$keep       = array_filter(
		[
			'program'  => $program,
			'industry' => $industry,
		],
		'strlen'
	);
	$base       = cic_admin_url( 'cic-jobs', 'trends' );
	$last       = cic_trends_last();

	// the views, carrying the choice
	echo '<nav class="cic-track-views cic-trends-views" aria-label="Trends">';
	foreach ( $names as $k => $label ) {
		echo '<a href="' . esc_url( add_query_arg( [ 'view' => $k ] + $keep, $base ) ) . '"' . ( $k === $view ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}
	echo '</nav>';

	// where the figures come from, and anything wrong with the last read
	$settings = '<a href="' . esc_url( cic_admin_url( 'cic-jobs', 'settings' ) ) . '">Jobs › Settings</a>';
	if ( $R ) {
		$board = (string) ( $copies['skills']['data']['boardName'] ?? 'job board' );
		echo '<p class="cic-trends-source"><span>' . esc_html( 'Figures as of ' . wp_date( 'M j, Y', strtotime( $R['date'] . ' 12:00:00' ) ) . ', from the ' . $board . '’s daily report' ) . '</span>';
		echo '<span>' . esc_html( 'Read from GitHub ' . wp_date( 'M j, g:i a', (int) $copies[ $view ]['time'] ) ) . '</span>' . $settings . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	}
	$note = function ( string $kind_of, string $strong, string $rest, bool $link = false ) use ( $settings ) {
		echo '<div class="notice notice-' . esc_attr( $kind_of ) . ' inline cic-trends-note"><p><b>' . esc_html( $strong ) . '</b> ' . esc_html( $rest ) . ( $link ? ' ' . $settings : '' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	};
	if ( '' === cic_trends_base( cic_jobs_opts() ) ) {
		$note( 'warning', 'Trends needs a GitHub repository.', 'Jobs › Settings points at a direct link to a file, not a GitHub repository, so there are no reports to read. Set a repository and branch there to see Trends.' );
		return;
	}
	if ( is_array( $last ) && isset( $last['failed'][ $view ] ) ) {
		$note(
			'warning',
			'Trends couldn’t be read from GitHub ' . wp_date( 'M j, g:i a', (int) $last['time'] ) . '.',
			$R ? 'These are the figures read ' . wp_date( 'M j, Y \a\t g:i a', (int) $copies[ $view ]['time'] ) . '.' : (string) $last['failed'][ $view ],
			true
		);
	}
	if ( ! $R ) {
		$missing = is_array( $last ) ? array_values( array_filter( (array) $last['missing'], fn( $k ) => ! $copies[ $k ] ) ) : [];
		if ( in_array( $view, $missing, true ) ) {
			$label = implode( ' and ', array_map( fn( $k ) => $names[ $k ], $missing ) );
			$fine  = array_map( fn( $k ) => $names[ $k ], array_keys( array_filter( $copies ) ) );
			$note( 'info', $label . ( 1 === count( $missing ) ? ' isn’t' : ' aren’t' ) . ' available yet.', 'The job board’s feed doesn’t publish ' . ( 1 === count( $missing ) ? 'it' : 'them' ) . '.' . ( $fine ? ' ' . implode( ' and ', $fine ) . ( 1 === count( $fine ) ? ' is' : ' are' ) . ' up to date.' : '' ) );
		} elseif ( ! isset( $last['failed'][ $view ] ) ) {
			$note( 'info', 'No figures yet.', 'Trends is read after the next job import.' );
		}
		return;
	}

	// the choice: Program as buttons that keep the rest, Industry (and Kind of skill) as a form
	echo '<div class="cic-trends-filters">';
	echo '<span class="cic-trends-lab" id="cic-trends-program">Program</span><span class="cic-trends-seg" role="group" aria-labelledby="cic-trends-program">';
	$args = array_filter(
		[
			'view'     => $view,
			'industry' => $industry,
			'kind'     => $kind,
		],
		'strlen'
	);
	foreach ( array_merge(
		[
			[
				'id'    => '',
				'label' => 'All',
			],
		],
		$programs
	) as $p ) {
		echo '<a href="' . esc_url( add_query_arg( array_filter( [ 'program' => (string) $p['id'] ], 'strlen' ) + $args, $base ) ) . '"' . ( (string) $p['id'] === $program ? ' aria-current="true"' : '' ) . '>' . esc_html( (string) $p['label'] ) . '</a>';
	}
	echo '</span>';
	echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="cic-jobs"><input type="hidden" name="tab" value="trends"><input type="hidden" name="view" value="' . esc_attr( $view ) . '">';
	if ( '' !== $program ) {
		echo '<input type="hidden" name="program" value="' . esc_attr( $program ) . '">';
	}
	echo '<label for="cic-trends-industry">Industry</label> <select id="cic-trends-industry" name="industry"><option value="">All industries</option>';
	foreach ( $industries as $x ) {
		echo '<option value="' . esc_attr( (string) $x['id'] ) . '"' . selected( (string) $x['id'], $industry, false ) . '>' . esc_html( (string) $x['name'] ) . '</option>';
	}
	echo '</select> ';
	if ( $kinds ) {
		echo '<label for="cic-trends-kind">Kind of skill</label> <select id="cic-trends-kind" name="kind"><option value="">All kinds</option>';
		foreach ( $kinds as $k ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $k, $kind, false ) . '>' . esc_html( $k ) . '</option>';
		}
		echo '</select> ';
	}
	echo '<button class="button">Show</button></form></div>';

	$prog_name = '' === $program ? 'all programs' : (string) $programs[ array_search( $program, array_column( $programs, 'id' ), true ) ]['label'];
	$scope     = $prog_name . ( '' === $industry ? '' : ', ' . (string) $industries[ array_search( $industry, array_column( $industries, 'id' ), true ) ]['name'] );
	$pct       = fn( array $st ) => null === $st['pct'] ? 'small sample' : $st['pct'] . '%';

	echo '<div class="cic-trends" id="cic-trends-' . esc_attr( $view ) . '">';
	if ( 'skills' === $view ) {
		$S     = cic_trends_skills( $R, $program, $industry, $kind );
		$small = (int) ( $R['smallSampleBelow'] ?? 20 );
		echo '<p class="cic-trends-lede"><b>Skills employers ask for.</b> Entry-level, internship and co-op design postings on the board, open and closed.</p>';
		echo '<p class="cic-trends-caveat">' . esc_html( 'These counts come from what was written up or tagged for each posting, not the full posting text, so read them as “at least this many”. A posting open to more than one program counts toward each. A group under ' . $small . ' postings shows counts without percentages.' ) . '</p>';
		$first      = $S['allMonths'][0] ?? substr( (string) $R['date'], 0, 7 );
		$tile       = fn( string $label, array $st, string $rest ) => [ $label, null === $st['pct'] ? (string) $st['count'] : $st['pct'] . '%', ( null === $st['pct'] ? 'of ' . $st['of'] : $st['count'] . ' of ' . $st['of'] ) . $rest, $st['of'] ? $st['count'] / $st['of'] * 100 : null ];
		echo cic_trends_tiles( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			[
				[ 'Postings counted', (string) $S['n'], 'open and closed, since ' . cic_trends_month( $first ), null ],
				$tile( 'With written-up requirements', $S['req'], '' ),
				$tile( 'With skill tags', $S['tagged'], ', read and tagged by the routine' ),
				$tile( 'With at least one skill', $S['any'], '' ),
			]
		);
		$skill_bars = fn( array $list ) => cic_trends_bars( array_map( fn( $s ) => [ $s[0], $s[2]['count'], (string) $s[2]['count'], $pct( $s[2] ) ], $list ), 'Nothing matched for this choice.' );
		echo '<div class="cic-trends-two">';
		echo cic_trends_panel( 'Most asked-for skills', 'Postings that ask for each skill, out of ' . $S['n'] . ', ' . $scope . '. A posting counts once per skill.' . ( $S['n'] < $small ? ' Fewer than ' . $small . ' postings: a small sample, so no percentages.' : '' ), $skill_bars( $S['top'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
		echo cic_trends_panel( 'Kinds of skill', 'Postings that ask for at least one skill of each kind, ' . $scope . '.', $skill_bars( array_map( fn( $k ) => [ $k[0], '', $k[2] ], $S['kinds'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
		echo '</div>';
		// month by month: the top skills' share of each month's postings, months with enough postings only
		$mm = 'Share of ' . $scope . ' postings first found each month that ask for the skill.' . ( $S['skipped'] ? ' ' . cic_trends_n( $S['skipped'], 'month' ) . ' with fewer than ' . $small . ' postings left out.' : '' ) . ' Requirements were first written up in November 2026, so earlier months undercount: don’t read a rise from then as a trend.';
		if ( ! $S['months'] || ! $S['trend'] ) {
			$body = '<p class="cic-trends-none">' . esc_html( $S['months'] ? 'Nothing matched for this choice.' : 'Not enough postings per month yet for this choice.' ) . '</p>';
		} else {
			$body = '<div class="cic-trends-scroll"><table class="cic-trends-months"><thead><tr><th scope="col">Skill</th>';
			foreach ( $S['months'] as [ $m, $n ] ) {
				$body .= '<th scope="col" class="num">' . esc_html( cic_trends_month( $m ) ) . ' <small>(' . (int) $n . ')</small></th>';
			}
			$body .= '</tr></thead><tbody>';
			foreach ( $S['trend'] as [ $name, $stats ] ) {
				$body .= '<tr><th scope="row">' . esc_html( $name ) . '</th>';
				foreach ( $stats as $st ) {
					$share = $st['of'] ? $st['count'] / $st['of'] * 100 : 0;
					$body .= '<td class="num"><span class="cic-trends-cell"><i aria-hidden="true" style="width:' . esc_attr( (string) round( $share * 1.2, 1 ) ) . 'px"></i>' . (int) round( $share ) . '%</span></td>';
				}
				$body .= '</tr>';
			}
			$body .= '</tbody></table></div><p class="cic-trends-small">The ' . esc_html( cic_trends_n( count( $S['trend'] ), 'most asked-for skill' ) ) . ' for this choice. Every skill is in All the numbers.</p>';
		}
		echo cic_trends_panel( 'Month by month', $mm, $body ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
		// every number
		$table = '<div class="cic-trends-scroll"><table class="widefat striped cic-trends-table"><thead><tr><th scope="col">Skill</th><th scope="col">Kind</th><th scope="col" class="num">Postings</th><th scope="col" class="num">Share</th>';
		foreach ( $S['allMonths'] as $m ) {
			$table .= '<th scope="col" class="num">' . esc_html( cic_trends_month( $m ) ) . '</th>';
		}
		$table .= '</tr></thead><tbody>';
		foreach ( $S['table'] as [ $name, $k, $st, $months ] ) {
			$table .= '<tr><td>' . esc_html( $name ) . '</td><td>' . esc_html( $k ) . '</td><td class="num">' . (int) $st['count'] . ' of ' . (int) $st['of'] . '</td><td class="num">' . esc_html( $pct( $st ) ) . '</td>';
			foreach ( $months as $ms ) {
				$table .= '<td class="num">' . (int) $ms['count'] . ' of ' . (int) $ms['of'] . '</td>';
			}
			$table .= '</tr>';
		}
		$table .= '</tbody></table></div>';
		echo '<section class="cic-trends-panel"><details><summary>' . esc_html( 'All the numbers: ' . $scope ) . '</summary>' . ( $S['table'] ? $table : '<p class="cic-trends-none">Nothing matched for this choice.</p>' ) . '</details></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
		$prop = $S['proposed'] ? '<ul class="cic-trends-proposed">' . implode( '', array_map( fn( $p ) => '<li>' . esc_html( (string) ( $p['name'] ?? '' ) . ' (' . (int) ( $p['count'] ?? 0 ) . ')' ) . '</li>', $S['proposed'] ) ) . '</ul>' : '<p class="cic-trends-none">None right now.</p>';
		echo cic_trends_panel( 'Proposed skills', 'Skills and tools postings asked for that aren’t in the skills list yet, with the number of postings. Someone adds or rejects each one in the feed repository’s “Skills to review” issue.', $prop ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	} elseif ( 'timing' === $view ) {
		$T     = cic_trends_timing( $R, $program, $industry );
		$min   = (int) ( $R['minForMedian'] ?? 5 );
		$small = (int) ( $R['smallSampleBelow'] ?? 20 );
		echo '<p class="cic-trends-lede"><b>When employers hire.</b> When internships, co-ops and entry-level design jobs are posted, and how long they stay up.</p>';
		echo '<p class="cic-trends-caveat">' . esc_html( (string) ( $R['caveat'] ?? '' ) ) . '</p>';
		echo cic_trends_tiles( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			[
				[ 'Jobs with a usable date', (string) $T['timed'], $T['byEmployer'] . ' dated by the employer, ' . ( $T['timed'] - $T['byEmployer'] ) . ' by the day the board found them', null ],
				[ 'Typical time up', count( $T['upDays'] ) >= $min ? cic_trends_days( cic_trends_median( $T['upDays'] ) ) : 'Too few', cic_trends_n( count( $T['upDays'] ), 'closed job' ) . ' measured', null ],
				[ 'Open now', (string) $T['open'], 'of ' . $T['n'] . ' jobs counted', null ],
			]
		);
		echo cic_trends_panel( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			'When each hiring cycle’s jobs appear',
			'Jobs for ' . $scope . ', by the month they were posted and the cycle they hire for. Read across a row to see when that cycle’s jobs come out.',
			$T['cycles'] ? cic_trends_grid( 'Hiring cycle', (array) $R['months'], $T['cycles'], 'Jobs by hiring cycle and month posted' ) : '<p class="cic-trends-none">No dated jobs for this choice yet.</p>'
		);
		$none = 'No closed jobs to measure for this choice yet.';
		$up   = count( $T['upDays'] );
		$hist = $up ? array_map( fn( $h ) => [ $h[0], $h[1], (string) $h[1], $up >= $small ? (int) round( $h[1] / $up * 100 ) . '%' : '' ], $T['hist'] ) : [];
		$body = '<div class="cic-trends-cols"><div><h3>Days from posting to closing</h3>' . cic_trends_bars( $hist, $none )
			. '<h3>Typical days up, by program</h3>' . cic_trends_typical_bars( $T['byProgram'], 'cic_trends_days', 'closed job', $none ) . '</div>'
			. '<div><h3>Typical days up, by type</h3>' . cic_trends_typical_bars( $T['byType'], 'cic_trends_days', 'closed job', $none )
			. '<h3>Typical days up, by industry</h3>' . cic_trends_typical_bars( $T['byIndustry'], 'cic_trends_days', 'closed job', $none ) . '</div></div>';
		echo cic_trends_panel( 'How long jobs stay up', 'For closed jobs, the days between the job appearing and it coming down, for ' . $scope . '. A typical figure is the median, shown only when at least ' . $min . ' closed jobs can be measured. ' . (string) ( $R['upCaveat'] ?? '' ), $body ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
		// open now, by industry and type: stacked bars, each part also written out
		$types = array_map( 'strval', (array) $R['types'] );
		$max   = max( array_merge( [ 1 ], array_column( $T['openBy'], 1 ) ) );
		$body  = '<p class="cic-trends-legend" aria-hidden="true">';
		foreach ( $types as $ti => $t ) {
			$body .= '<span class="t' . (int) ( $ti % 3 ) . '">' . esc_html( $t ) . '</span>';
		}
		$body .= '</p>';
		if ( ! $T['openBy'] ) {
			$body .= '<p class="cic-trends-none">No open jobs for this choice.</p>';
		} else {
			$body .= '<dl class="cic-trends-bars">';
			foreach ( $T['openBy'] as [ $name, $n, $parts ] ) {
				$body .= '<dt>' . esc_html( $name ) . '</dt><dd><span class="cic-trends-stack" aria-hidden="true" style="width:' . esc_attr( (string) round( $n / $max * 60, 1 ) ) . '%">';
				foreach ( $parts as $ti => $c ) {
					$body .= $c ? '<i class="t' . (int) ( $ti % 3 ) . '" style="flex:' . (int) $c . '"></i>' : '';
				}
				$body .= '</span><b>' . (int) $n . '</b> <span>' . esc_html( implode( ', ', array_map( fn( $ti ) => $parts[ $ti ] . ' ' . strtolower( $types[ $ti ] ), array_keys( $types ) ) ) ) . '</span></dd>';
			}
			$body .= '</dl>';
		}
		echo cic_trends_panel( 'What’s open now', $T['open'] . ' open jobs for ' . $scope . ', by industry and type.', $body ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
		$emin = (int) ( $R['minForEmployerRow'] ?? 3 );
		echo cic_trends_panel( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			'Employers by month',
			$T['employers'] ? 'Employers with at least ' . $emin . ' dated jobs for ' . $scope . ', by the month each job was posted. Counts only: these are small numbers.' : 'No employer has ' . $emin . ' or more dated jobs for this choice yet.',
			$T['employers'] ? cic_trends_grid( 'Employer', (array) $R['months'], $T['employers'], 'Jobs by employer and month posted' ) : ''
		);
	} else {
		$P     = cic_trends_pay( $R, $program, $industry );
		$min   = (int) ( $R['minForMedian'] ?? 5 );
		$small = (int) ( $R['smallSampleBelow'] ?? 20 );
		echo '<p class="cic-trends-lede"><b>What the jobs pay.</b> What internships, co-ops and entry-level design jobs say they pay.</p>';
		echo '<p class="cic-trends-caveat">' . esc_html( (string) ( $R['caveat'] ?? '' ) ) . '</p>';
		$typ  = fn( array $side, int $basis ) => null === $side['typical'] ? 'Too few' : cic_trends_money( $side['typical'], $basis );
		echo cic_trends_tiles( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			[
				[ 'Typical internship or co-op', $typ( $P['hourly'], 0 ), cic_trends_n( $P['hourly']['n'], 'job' ) . ' with comparable pay', null ],
				[ 'Typical entry-level job', $typ( $P['yearly'], 1 ), cic_trends_n( $P['yearly']['n'], 'job' ) . ' with comparable pay', null ],
				[ 'Jobs that say what they pay', $P['n'] >= $small && $P['n'] > 0 ? (int) round( $P['says'] / $P['n'] * 100 ) . '%' : (string) $P['says'], $P['says'] . ' of ' . $P['n'] . ' jobs; ' . ( $P['hourly']['n'] + $P['yearly']['n'] ) . ' give a figure that can be compared', null ],
			]
		);
		$none = 'No jobs with comparable pay for this choice yet.';
		$hist = function ( array $side, int $basis ) use ( $small, $none ) {
			$plain = fn( $v ) => str_replace( '/hr', '', cic_trends_money( $v, $basis ) );
			$total = $side['n'];
			return cic_trends_bars(
				array_map(
					fn( $h ) => [ 0 === (int) $h[0] ? 'Under ' . $plain( $h[1] ) : ( INF === $h[1] ? $plain( $h[0] ) . ' or more' : $plain( $h[0] ) . ' to ' . $plain( $h[1] ) ), $h[2], (string) $h[2], $total >= $small ? (int) round( $h[2] / $total * 100 ) . '%' : '' ],
					$side['hist']
				),
				$none
			);
		};
		$hr   = fn( $v ) => cic_trends_money( $v, 0 );
		$yr   = fn( $v ) => cic_trends_money( $v, 1 );
		$h    = $P['hourly'];
		echo cic_trends_panel( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			'Internships and co-ops: pay per hour',
			$h['n'] . ' internships and co-ops for ' . $scope . ' state pay that can be compared. A job that gives a range counts at its midpoint. ' . (string) ( $R['hourCaveat'] ?? '' ),
			'<div class="cic-trends-cols"><div><h3>How many jobs pay what</h3>' . $hist( $h, 0 ) . '<h3>Typical hourly pay, by program</h3>' . cic_trends_typical_bars( $h['byProgram'], $hr, 'job', $none ) . '</div>'
			. '<div><h3>Typical hourly pay, by type</h3>' . cic_trends_typical_bars( $h['byType'], $hr, 'job', $none ) . '<h3>Typical hourly pay, by industry</h3>' . cic_trends_typical_bars( $h['byIndustry'], $hr, 'job', $none ) . '</div></div>'
		);
		$y = $P['yearly'];
		echo cic_trends_panel( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			'Entry-level jobs: pay per year',
			$y['n'] . ' entry-level jobs for ' . $scope . ' state pay that can be compared. A job that gives a range counts at its midpoint. ' . (string) ( $R['yearCaveat'] ?? '' ),
			'<div class="cic-trends-cols"><div><h3>How many jobs pay what</h3>' . $hist( $y, 1 ) . '<h3>Typical annual pay, by industry</h3>' . cic_trends_typical_bars( $y['byIndustry'], $yr, 'job', $none ) . '</div>'
			. '<div><h3>Typical annual pay, by program</h3>' . cic_trends_typical_bars( $y['byProgram'], $yr, 'job', $none ) . '</div></div>'
		);
		echo cic_trends_panel( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
			'How often pay is stated',
			'The share of jobs for ' . $scope . ' that say anything about pay, including “paid” with no figure.',
			cic_trends_bars( array_map( fn( $s ) => [ $s[0], $s[1] / $s[2] * 100, (string) $s[1], 'of ' . $s[2] . ' · ' . ( $s[2] >= $small ? (int) round( $s[1] / $s[2] * 100 ) . '%' : 'small sample' ) ], $P['stated'] ), 'No jobs for this choice.' )
		);
	}
	echo '</div>';
}
