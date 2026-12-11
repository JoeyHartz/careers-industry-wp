<?php
/**
 * Relationships: the saved jobs report. Which students saved which postings, grouped by the Organization each posting
 * matches (a partner job's own Organization, then the company's name, then the apply link's host), and the employers in
 * today's job feed that aren't Organizations yet, which staff can add as Prospects. This file holds the rules and the
 * readers. Everything here is staff-only: the routes in rest.php need Manage relationships, and nothing here reaches a
 * public page, a feed, an email or the privacy export. Only accounts whose kind is student are counted (ruling 1).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Job sites, and shared hosting and form hosts: an apply link on one of these hosts (or a host ending in "." and one)
 * says nothing about the employer, so it never matches an Organization by its domain.
 */
const CIC_SJ_JOB_SITES = [
	'joinhandshake.com',
	'handshake.com',
	'greenhouse.io',
	'lever.co',
	'myworkdayjobs.com',
	'workday.com',
	'linkedin.com',
	'indeed.com',
	'smartrecruiters.com',
	'ashbyhq.com',
	'icims.com',
	'jobvite.com',
	'bamboohr.com',
	'workable.com',
	'glassdoor.com',
	'ziprecruiter.com',
	'wellfound.com',
	'applytojob.com',
	'recruitee.com',
	'breezy.hr',
	'taleo.net',
	'successfactors.com',
	'jazzhr.com',
	'paylocity.com',
	'ultipro.com',
	'dayforcehcm.com',
	'adp.com',
	'illinois.edu',
	'google.com',
	'forms.gle',
	'github.io',
	'office.com',
	'microsoft.com',
	'notion.site',
	'wixsite.com',
	'squarespace.com',
	'typeform.com',
	'airtable.com',
	'jotform.com',
	'dropbox.com',
	'box.com',
];

/* ---------- The rules ---------- */

/**
 * PURE. A posting's saved key, built as the job board builds it (site.js): link|title|company|location from the raw
 * feed values, a missing or empty one as ''.
 */
function cic_sj_key( array $p ): string {
	$part = function ( $v ): string {
		if ( is_string( $v ) ) {
			return $v;
		}
		return ( is_int( $v ) || is_float( $v ) ) && $v ? (string) $v : ''; // a number other than 0, as the job board's || keeps it
	};
	return implode( '|', [ $part( $p['link'] ?? '' ), $part( $p['title'] ?? '' ), $part( $p['company'] ?? '' ), $part( $p['location'] ?? '' ) ] );
}

/**
 * PURE. A saved key read back: [ link, title, company, location ]. The link is the first part, the location the last,
 * the company the second to last and the title every part between, joined with | (a title can hold one). A key with
 * fewer than four parts fills them in that order and leaves the rest ''; a key with no | is all title.
 */
function cic_sj_parse_key( string $key ): array {
	$out = [
		'link'     => '',
		'title'    => '',
		'company'  => '',
		'location' => '',
	];
	if ( '' === $key ) {
		return $out;
	}
	$parts = explode( '|', $key );
	$n     = count( $parts );
	if ( 1 === $n ) {
		$out['title'] = $key;
		return $out;
	}
	if ( $n < 4 ) {
		foreach ( array_keys( $out ) as $i => $field ) {
			$out[ $field ] = $parts[ $i ] ?? '';
		}
		return $out;
	}
	$out['link']     = $parts[0];
	$out['title']    = implode( '|', array_slice( $parts, 1, $n - 3 ) );
	$out['company']  = $parts[ $n - 2 ];
	$out['location'] = $parts[ $n - 1 ];
	return $out;
}

/** PURE. A web address's host, lowercased, a leading www. dropped; '' when it isn't an http or https address with a domain. */
function cic_sj_host( string $url ): string {
	$url = trim( $url );
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		return '';
	}
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! is_string( $host ) ) {
		return '';
	}
	$host = (string) preg_replace( '/^www\./', '', rtrim( strtolower( $host ), '.' ) );
	return preg_match( '/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $host ) ? $host : '';
}

/** PURE. Whether a host is a job site: one of CIC_SJ_JOB_SITES, or ends with "." and one. */
function cic_sj_job_site( string $host ): bool {
	$host = strtolower( $host );
	if ( '' === $host ) {
		return false;
	}
	foreach ( CIC_SJ_JOB_SITES as $site ) {
		if ( $host === $site || str_ends_with( $host, '.' . $site ) ) {
			return true;
		}
	}
	return false;
}

/**
 * PURE. The Organization a posting belongs to, 0 when none. Its own org (a partner job's) when that is in $look['ids'];
 * else the one Organization whose name key is the company's, then the one whose name key is the posting's alt (the
 * company's cleaned name key, set by cic_sj_postings() when cleaning changes it, as cic_org_create() stores a cleaned
 * name); else, when the link's host is not a job site, the one
 * Organization with that host, or with the nearest parent domain of it that any Organization has (jobs.acme.com, then
 * acme.com, down to two labels). Two or more candidates at a step count as none at that step (ruling 4).
 *
 * @param array $posting org, company, alt (optional), link.
 * @param array $look    cic_sj_look(): ids (id => true), name (name key => IDs), host (host => IDs).
 */
function cic_sj_match( array $posting, array $look ): int {
	$org = (int) ( $posting['org'] ?? 0 );
	if ( $org > 0 && isset( $look['ids'][ $org ] ) ) {
		return $org;
	}
	$one = function ( $ids ): int {
		$ids = array_values( array_unique( array_map( 'intval', (array) $ids ) ) );
		return 1 === count( $ids ) ? $ids[0] : 0;
	};
	foreach ( [ cic_imp_name_key( (string) ( $posting['company'] ?? '' ) ), (string) ( $posting['alt'] ?? '' ) ] as $name ) {
		if ( '' !== $name && isset( $look['name'][ $name ] ) ) {
			$id = $one( $look['name'][ $name ] );
			if ( $id ) {
				return $id;
			}
		}
	}
	$host = cic_sj_host( (string) ( $posting['link'] ?? '' ) );
	if ( '' === $host || cic_sj_job_site( $host ) ) {
		return 0;
	}
	$labels = explode( '.', $host );
	while ( count( $labels ) >= 2 ) {
		$h = implode( '.', $labels );
		if ( isset( $look['host'][ $h ] ) ) {
			return $one( $look['host'][ $h ] );
		}
		array_shift( $labels );
	}
	return 0;
}

/**
 * PURE. Saved postings grouped by Organization. Each saved key with at least one student is a posting: the one in
 * $postings with that key, or else the key read back (cic_sj_parse_key()), not live. Students stay IDs here.
 *
 * @param array $postings Postings (key, title, company, location, link, org, live).
 * @param array $saves    cic_sj_saves(): saved key => student IDs.
 * @param array $look     cic_sj_look().
 * @return array orgs: [ { id, students, postings: [ { title, company, location, live, students: [ IDs ] } ] } ], by
 *               students (descending), then ID; none: { students, postings, companies (distinct by name key, the first
 *               spelling, sorted), list (its postings) }; total: { students, postings }. Postings by student count
 *               (descending), then title.
 */
function cic_sj_group( array $postings, array $saves, array $look ): array {
	$by_key = [];
	foreach ( $postings as $p ) {
		if ( is_array( $p ) && isset( $p['key'] ) && ! isset( $by_key[ (string) $p['key'] ] ) ) {
			$by_key[ (string) $p['key'] ] = $p;
		}
	}
	$orgs      = [];
	$none      = [];
	$none_ids  = [];
	$companies = [];
	$all       = [];
	$count     = 0;
	foreach ( $saves as $key => $ids ) {
		$key = (string) $key;
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		if ( '' === $key || ! $ids ) {
			continue;
		}
		$p    = $by_key[ $key ] ?? array_merge(
			cic_sj_parse_key( $key ),
			[
				'key'  => $key,
				'org'  => 0,
				'live' => false,
			]
		);
		$item = [
			'title'    => (string) ( $p['title'] ?? '' ),
			'company'  => (string) ( $p['company'] ?? '' ),
			'location' => (string) ( $p['location'] ?? '' ),
			'live'     => ! empty( $p['live'] ),
			'students' => $ids,
		];
		++$count;
		foreach ( $ids as $id ) {
			$all[ $id ] = true;
		}
		$oid = cic_sj_match( $p, $look );
		if ( $oid ) {
			$orgs[ $oid ]['postings'][] = $item;
			foreach ( $ids as $id ) {
				$orgs[ $oid ]['ids'][ $id ] = true;
			}
			continue;
		}
		$none[] = $item;
		foreach ( $ids as $id ) {
			$none_ids[ $id ] = true;
		}
		$company = cic_imp_name_key( $item['company'] );
		if ( '' !== $company && ! isset( $companies[ $company ] ) ) {
			$companies[ $company ] = trim( $item['company'] );
		}
	}
	$by_count = function ( array $a, array $b ): int {
		return count( $b['students'] ) <=> count( $a['students'] ) ?: strnatcasecmp( $a['title'], $b['title'] );
	};
	$list     = [];
	foreach ( $orgs as $oid => $o ) {
		usort( $o['postings'], $by_count );
		$list[] = [
			'id'       => (int) $oid,
			'students' => count( $o['ids'] ),
			'postings' => $o['postings'],
		];
	}
	usort( $list, fn( $a, $b ) => $b['students'] <=> $a['students'] ?: $a['id'] <=> $b['id'] );
	usort( $none, $by_count );
	$companies = array_values( $companies );
	usort( $companies, 'strnatcasecmp' );
	return [
		'orgs'  => $list,
		'none'  => [
			'students'  => count( $none_ids ),
			'postings'  => count( $none ),
			'companies' => $companies,
			'list'      => $none,
		],
		'total' => [
			'students' => count( $all ),
			'postings' => $count,
		],
	];
}

/**
 * PURE. The employers in today's job feed that aren't Organizations yet. Live feed postings (not partner jobs, and not
 * ones with an empty company) are grouped by the company's name key; a group is listed when none of its postings
 * matches an Organization (cic_sj_match(), by the raw name key, then the posting's alt).
 *
 * @return array [ { name (the first spelling seen), domain (a non-job-site host of one of its links, '' when none),
 *               open (its postings), saves (distinct students who saved any of them) } ], by saves, then open (both
 *               descending), then name.
 */
function cic_sj_employers( array $postings, array $saves, array $look ): array {
	$groups = [];
	foreach ( $postings as $p ) {
		if ( ! is_array( $p ) || empty( $p['live'] ) || ! empty( $p['partner'] ) ) {
			continue;
		}
		$company = trim( (string) ( $p['company'] ?? '' ) );
		$name    = cic_imp_name_key( $company );
		if ( '' === $name ) {
			continue;
		}
		if ( ! isset( $groups[ $name ] ) ) {
			$groups[ $name ] = [
				'name'    => $company,
				'domain'  => '',
				'keys'    => [],
				'matched' => false,
			];
		}
		if ( cic_sj_match( $p, $look ) ) {
			$groups[ $name ]['matched'] = true;
		}
		$host = cic_sj_host( (string) ( $p['link'] ?? '' ) );
		if ( '' === $groups[ $name ]['domain'] && '' !== $host && ! cic_sj_job_site( $host ) ) {
			$groups[ $name ]['domain'] = $host;
		}
		$groups[ $name ]['keys'][ (string) ( $p['key'] ?? '' ) ] = true;
	}
	$rows = [];
	foreach ( $groups as $g ) {
		if ( $g['matched'] ) {
			continue;
		}
		$students = [];
		foreach ( array_keys( $g['keys'] ) as $key ) {
			foreach ( (array) ( $saves[ $key ] ?? [] ) as $id ) {
				$students[ (int) $id ] = true;
			}
		}
		$rows[] = [
			'name'   => $g['name'],
			'domain' => $g['domain'],
			'open'   => count( $g['keys'] ),
			'saves'  => count( $students ),
		];
	}
	usort( $rows, fn( $a, $b ) => $b['saves'] <=> $a['saves'] ?: $b['open'] <=> $a['open'] ?: strnatcasecmp( $a['name'], $b['name'] ) );
	return $rows;
}

/* ---------- The readers ---------- */

/**
 * Today's postings, keyed by saved key: approved partner jobs (cic_jobsub_public(), the Organization from the job
 * submission's cic_org meta, primed for every partner job in one update_meta_cache(), partner true) and the job feed (cic_jobs_fetch(), including its last good copy), each
 * live, each with alt: the company's name key after sanitize_text_field() (as cic_org_create() stores a name) when that
 * differs from its raw name key, else ''. A key both have keeps the partner job. The feed's state: failed when cic_jobs_fetch() is a WP_Error (partner
 * jobs still count); stale when it answers with postings while the option cic_jobs_last_error is set (a fetch failed
 * since the last good one, so this is the last good copy), as of the cic_jobs_stale option's time; else ok.
 *
 * @return array postings (key => posting), feed: { state, asOf ('M j, Y, g:i a', '' unless stale) }.
 */
function cic_sj_postings(): array {
	$out     = [];
	$put     = function ( array $j, int $org, bool $partner ) use ( &$out ): void {
		$key = cic_sj_key( $j );
		if ( isset( $out[ $key ] ) ) {
			return;
		}
		$co          = (string) ( $j['company'] ?? '' );
		$alt         = cic_imp_name_key( sanitize_text_field( $co ) );
		$out[ $key ] = [
			'key'      => $key,
			'title'    => (string) ( $j['title'] ?? '' ),
			'company'  => $co,
			'alt'      => cic_imp_name_key( $co ) === $alt ? '' : $alt,
			'location' => (string) ( $j['location'] ?? '' ),
			'link'     => (string) ( $j['link'] ?? '' ),
			'org'      => $org,
			'live'     => true,
			'partner'  => $partner,
		];
	};
	$partner = array_filter( (array) cic_jobsub_public(), 'is_array' );
	$pids    = [];
	foreach ( $partner as $i => $j ) {
		$pids[ $i ] = preg_match( '/^sub-(\d+)$/', (string) ( $j['id'] ?? '' ), $m ) ? (int) $m[1] : 0;
	}
	if ( array_filter( $pids ) ) {
		update_meta_cache( 'post', array_values( array_unique( array_filter( $pids ) ) ) ); // one query for every partner job's cic_org
	}
	foreach ( $partner as $i => $j ) {
		$put( $j, $pids[ $i ] ? (int) get_post_meta( $pids[ $i ], 'cic_org', true ) : 0, true );
	}
	$feed  = cic_jobs_fetch();
	$state = 'ok';
	$as_of = '';
	if ( is_wp_error( $feed ) ) {
		$state = 'failed';
	} else {
		foreach ( (array) $feed as $j ) {
			if ( is_array( $j ) ) {
				$put( $j, 0, false );
			}
		}
		if ( get_option( 'cic_jobs_last_error' ) ) {
			$state = 'stale';
			$copy  = get_option( 'cic_jobs_stale' );
			$time  = is_array( $copy ) ? (int) ( $copy['time'] ?? 0 ) : 0;
			$as_of = $time ? wp_date( 'M j, Y, g:i a', $time ) : '';
		}
	}
	return [
		'postings' => $out,
		'feed'     => [
			'state' => $state,
			'asOf'  => $as_of,
		],
	];
}

/**
 * What postings are matched against: every published Organization (any Relationship, Prospects too; never the Trash
 * or a draft). ids (id => true), name (name key => IDs), host (each cic_domains entry and the cic_org_site host, a
 * leading www. dropped => IDs).
 */
function cic_sj_look(): array {
	$look  = [
		'ids'  => [],
		'name' => [],
		'host' => [],
	];
	$posts = get_posts(
		[
			'post_type'     => 'ci_org',
			'post_status'   => 'publish',
			'numberposts'   => -1,
			'no_found_rows' => true,
		]
	); // full posts, so every Organization's meta loads in one query
	foreach ( $posts as $post ) {
		$id                 = (int) $post->ID;
		$look['ids'][ $id ] = true;
		$name               = cic_imp_name_key( wp_specialchars_decode( (string) $post->post_title, ENT_QUOTES ) ); // WordPress may store & as &amp;
		if ( '' !== $name ) {
			$look['name'][ $name ][] = $id;
		}
		$hosts = [];
		foreach ( (array) get_post_meta( $id, 'cic_domains', true ) as $d ) {
			$d = (string) preg_replace( '/^www\./', '', strtolower( trim( (string) $d ) ) );
			if ( '' !== $d ) {
				$hosts[] = $d;
			}
		}
		$site = cic_sj_host( (string) get_post_meta( $id, 'cic_org_site', true ) );
		if ( '' !== $site ) {
			$hosts[] = $site;
		}
		foreach ( array_unique( $hosts ) as $h ) {
			$look['host'][ $h ][] = $id;
		}
	}
	return $look;
}

/**
 * Who saved what: saved key => student IDs, over every account whose kind (cic_user_kind()) is student, from its
 * cic_saved. Each account counts once per key. Alumni, faculty, partners and staff are not counted (ruling 1).
 */
function cic_sj_saves(): array {
	$ids = array_map(
		'intval',
		get_users(
			[
				'role'     => 'ci_student',
				'meta_key' => 'cic_saved', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only accounts that saved a job; staff-only, opened rarely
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
		if ( 'student' !== cic_user_kind( $uid ) ) {
			continue;
		}
		foreach ( array_unique( array_map( 'strval', cic_umeta_arr( $uid, 'cic_saved' ) ) ) as $key ) {
			if ( '' !== $key ) {
				$out[ $key ][] = $uid;
			}
		}
	}
	return $out;
}

/**
 * Student rows for these IDs, each built once: id => { id, name (display name, decoded, as WordPress stores & < > as entities), program, year (0 when none), edit }.
 * Never an email. The accounts and their user meta are read in one go first; an account deleted since is left out.
 */
function cic_sj_students( array $ids ): array {
	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	if ( ! $ids ) {
		return [];
	}
	cache_users( $ids );
	update_meta_cache( 'user', $ids );
	$rows = [];
	foreach ( $ids as $id ) {
		$u = get_userdata( $id );
		if ( ! $u ) {
			continue;
		}
		$rows[ $id ] = [
			'id'      => $id,
			'name'    => wp_specialchars_decode( (string) $u->display_name, ENT_QUOTES ), // WordPress stores & < > as entities
			'program' => (string) cic_user_major_label( $id ),
			'year'    => (int) get_user_meta( $id, 'cic_grad_year', true ),
			'edit'    => (string) get_edit_user_link( $id ),
		];
	}
	return $rows;
}

/** PURE. Postings from cic_sj_group() with each posting's student IDs swapped for their rows (from cic_sj_students()), by name. */
function cic_sj_with_rows( array $postings, array $rows ): array {
	foreach ( $postings as $i => $p ) {
		$list = [];
		foreach ( (array) $p['students'] as $id ) {
			if ( isset( $rows[ (int) $id ] ) ) {
				$list[] = $rows[ (int) $id ];
			}
		}
		usort( $list, fn( $a, $b ) => strnatcasecmp( $a['name'], $b['name'] ) ?: $a['id'] <=> $b['id'] );
		$postings[ $i ]['students'] = $list;
	}
	return $postings;
}

/** PURE. Every student ID in these postings from cic_sj_group(), each once. */
function cic_sj_ids( array $postings ): array {
	$ids = [];
	foreach ( $postings as $p ) {
		foreach ( (array) $p['students'] as $id ) {
			$ids[ (int) $id ] = true;
		}
	}
	return array_keys( $ids );
}

/**
 * The report with every list the export needs: cic_sj_report()'s shape, and none.list (the postings that match no
 * Organization, with student rows). Each student's row is built once. Built on each call, with no cache (ruling 6).
 */
function cic_sj_data(): array {
	$postings = cic_sj_postings();
	$saves    = cic_sj_saves();
	$look     = cic_sj_look();
	$group    = cic_sj_group( $postings['postings'], $saves, $look );
	$all      = $group['none']['list'];
	foreach ( $group['orgs'] as $o ) {
		$all = array_merge( $all, $o['postings'] );
	}
	$rows = cic_sj_students( cic_sj_ids( $all ) );
	$orgs = [];
	foreach ( $group['orgs'] as $o ) {
		$orgs[] = [
			'id'       => $o['id'],
			'name'     => wp_specialchars_decode( cic_ptitle( $o['id'] ), ENT_QUOTES ), // WordPress may store & as &amp;
			'rel'      => cic_org_relationship( $o['id'] ),
			'students' => $o['students'],
			'postings' => cic_sj_with_rows( $o['postings'], $rows ),
		];
	}
	usort( $orgs, fn( $a, $b ) => $b['students'] <=> $a['students'] ?: strnatcasecmp( $a['name'], $b['name'] ) );
	$none         = $group['none'];
	$none['list'] = cic_sj_with_rows( $none['list'], $rows );
	return [
		'orgs'      => $orgs,
		'none'      => $none,
		'total'     => $group['total'],
		'feed'      => $postings['feed'],
		'employers' => cic_sj_employers( $postings['postings'], $saves, $look ),
	];
}

/**
 * The saved jobs report, as GET rel/saved answers it: orgs (id, name, rel, students, postings with student rows),
 * none (students, postings, companies), total (students, postings), feed (state, asOf) and employers (name, domain,
 * open, saves).
 */
function cic_sj_report(): array {
	$data = cic_sj_data();
	unset( $data['none']['list'] );
	return $data;
}

/**
 * One Organization's saved jobs, for its panel: students and postings, as the report has them (0 and [] when none).
 * Builds only what the panel needs: the postings, the saves, the lookups and the grouping, then student rows for this
 * Organization's students alone; no employer list.
 */
function cic_sj_for_org( int $oid ): array {
	$postings = cic_sj_postings();
	$group    = cic_sj_group( $postings['postings'], cic_sj_saves(), cic_sj_look() );
	foreach ( $group['orgs'] as $o ) {
		if ( (int) $o['id'] === $oid ) {
			return [
				'students' => $o['students'],
				'postings' => cic_sj_with_rows( $o['postings'], cic_sj_students( cic_sj_ids( $o['postings'] ) ) ),
			];
		}
	}
	return [
		'students' => 0,
		'postings' => [],
	];
}

/**
 * The report as a CSV file: [ filename (saved-jobs-{Y-m-d}.csv), rows (the number of data rows), csv ]. One row per
 * saved posting per student, in the screen's order, unmatched postings last with an empty organization. Columns:
 * organization, posting, company, location, student, program, class_year, report_date (Y-m-d, site time). Never an
 * email. Logged as saved_export by $by (ruling 7).
 */
function cic_sj_csv( int $by ): array {
	$data  = cic_sj_data();
	$today = wp_date( 'Y-m-d' );
	$rows  = [ [ 'organization', 'posting', 'company', 'location', 'student', 'program', 'class_year', 'report_date' ] ];
	$add   = function ( string $org, array $postings ) use ( &$rows, $today ): void {
		foreach ( $postings as $p ) {
			foreach ( $p['students'] as $s ) {
				$rows[] = [ $org, $p['title'], $p['company'], $p['location'], $s['name'], $s['program'], $s['year'] ? (string) $s['year'] : '', $today ];
			}
		}
	};
	foreach ( $data['orgs'] as $o ) {
		$add( $o['name'], $o['postings'] );
	}
	$add( '', $data['none']['list'] );
	$n = count( $rows ) - 1;
	cic_log( 'saved_export', 0, $n . ( 1 === $n ? ' row' : ' rows' ), $by );
	return [
		'filename' => 'saved-jobs-' . $today . '.csv',
		'rows'     => $n,
		'csv'      => cic_csv_write( $rows ),
	];
}

/* ---------- The writer ---------- */

/**
 * Add an employer from the job feed as a Prospect. $name is only a key: it is keyed as sent, not sanitized, as the list
 * keys the feed's raw names (so a name with < or %xx still matches), and also by its alt, the key of the name
 * cic_org_create() stores (sanitized). The employer is looked up in the server's own list (cic_sj_employers()) by
 * either key, and its own name and domain are used. Refused (400, under fields.name) when
 * an Organization (any Relationship, any status but the Trash) already has either name key, or when the employer is no
 * longer in the list, or when its name cleans to nothing (only tags or %xx sequences, which cic_org_create() would store
 * as an empty title). Otherwise an employer Organization is made (cic_org_create(), which logs org_created and starts
 * it Engaged) and made a Prospect with its website (cic_rel_org_save(), which logs org_relationship). A failure after
 * it is made returns that WP_Error and leaves the Organization: nothing deletes on its own. $by is the staff member;
 * the writers log the signed-in user, who is $by on the route.
 *
 * @return array|WP_Error [ id, name ], or a refusal.
 */
function cic_sj_add_prospect( string $name, int $by ) {
	$key      = cic_imp_name_key( $name );
	$alt      = cic_imp_name_key( sanitize_text_field( $name ) ); // the key of the name cic_org_create() stores
	$refuse   = fn( string $msg ) => cic_bad( $msg, [ 'name' => $msg ] );
	$existing = get_posts(
		[
			'post_type'              => 'ci_org',
			'post_status'            => 'any', // every status but the Trash and auto-drafts
			'numberposts'            => -1,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
		]
	); // full posts, so the titles come in one query
	foreach ( $existing as $post ) {
		$title = cic_imp_name_key( wp_specialchars_decode( (string) $post->post_title, ENT_QUOTES ) );
		if ( '' !== $title && ( $title === $key || $title === $alt ) ) {
			return $refuse( 'That employer is already an Organization.' );
		}
	}
	$postings = cic_sj_postings();
	$emp      = null;
	foreach ( cic_sj_employers( $postings['postings'], [], cic_sj_look() ) as $row ) {
		if ( '' !== $key && ( cic_imp_name_key( $row['name'] ) === $key || ( '' !== $alt && cic_imp_name_key( sanitize_text_field( $row['name'] ) ) === $alt ) ) ) {
			$emp = $row;
			break;
		}
	}
	if ( ! $emp ) {
		return $refuse( 'That employer isn’t in the job feed any more.' );
	}
	if ( '' === sanitize_text_field( $emp['name'] ) ) { // only tags or %xx: cic_org_create() would store an empty title
		return $refuse( 'That employer’s name has nothing an Organization can keep. Add it from Add organization with a name you choose.' );
	}
	$id = cic_org_create( $emp['name'], 'employer' );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$in = [ 'relationship' => 'prospect' ];
	if ( '' !== $emp['domain'] ) {
		$in['site'] = 'https://' . $emp['domain'];
	}
	$done = cic_rel_org_save( (int) $id, $in );
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	return [
		'id'   => (int) $id,
		'name' => $emp['name'],
	];
}
