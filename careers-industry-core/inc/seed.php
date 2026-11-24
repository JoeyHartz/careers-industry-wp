<?php
/**
 * One-time starter content, run on activation. Each part runs once and never overwrites edits:
 * Majors, the Pathways with their Role Titles and the Industries (from the site prototype), the five current partners as Partner
 * Organizations (Listed and In the Strip, with no Members), and clearly labelled sample Student Portfolio drafts.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cic_seed_all() {
	cic_ensure_majors();
	$done = (array) get_option( 'cic_seeded', [] );
	foreach ( [ 'majors', 'pathways', 'employers', 'samples' ] as $part ) {
		if ( ! empty( $done[ $part ] ) ) {
			continue;
		}
		call_user_func( 'cic_seed_' . $part );
		$done[ $part ] = time();
	}
	update_option( 'cic_seeded', $done, false );
	cic_bust_site_data();
}

function cic_seed_data() {
	$f = CIC_DIR . 'data/pathways.json';
	return file_exists( $f ) ? json_decode( file_get_contents( $f ), true ) : [];
}

function cic_seed_majors() {
	foreach ( cic_seed_data() as $m ) {
		$t = get_term_by( 'slug', $m['major'], 'ci_major' );
		if ( ! $t ) {
			continue;
		}
		wp_update_term( $t->term_id, 'ci_major', [ 'description' => implode( ' · ', $m['summary'] ) ] );
		update_term_meta( $t->term_id, 'ci_degree', $m['degree'] );
	}
}

function cic_seed_post( $pt, $title, $meta = [], $majors = [], $status = 'publish', $order = 0 ) {
	$existing = get_posts(
		[
			'post_type'   => $pt,
			'title'       => $title,
			'post_status' => 'any',
			'numberposts' => 1,
			'fields'      => 'ids',
		]
	);
	$id       = $existing ? $existing[0] : wp_insert_post(
		[
			'post_type'   => $pt,
			'post_title'  => $title,
			'post_status' => $status,
			'menu_order'  => $order,
		]
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, 'ci_' . $k, $v );
	}
	if ( $majors ) {
		wp_set_object_terms( $id, array_values( array_unique( array_merge( cic_majors_of( $id ), $majors ) ) ), 'ci_major' );
	}
	return $id;
}

function cic_seed_pathways() {
	$order     = 0;
	$ind_order = 0;
	$roles     = [];
	$inds      = [];
	foreach ( cic_seed_data() as $m ) {
		foreach ( $m['groups'] as $g ) {
			foreach ( $g['roles'] as $r ) {
				$roles[ $r ]['order']                = $roles[ $r ]['order'] ?? $order++;
				$roles[ $r ]['areas'][ $m['major'] ] = $g['area'];
			}
		}
		foreach ( $m['industries'] as $i ) {
			$inds[ $i ]['order']    = $inds[ $i ]['order'] ?? $ind_order++;
			$inds[ $i ]['majors'][] = $m['major'];
		}
	}
	foreach ( $inds as $name => $x ) {
		cic_seed_post( 'ci_industry', $name, [], $x['majors'], 'publish', $x['order'] );
	}
	// the Pathways the file's areas make (one per area; an area under both majors is one Pathway), then each Role Title pointing at its own
	$list = [];
	foreach ( $roles as $name => $x ) {
		$list[] = [
			'id'    => $name,
			'areas' => $x['areas'],
		];
	}
	$plan = cic_pathway_plan( $list, array_keys( CIC_MAJORS ) );
	$ids  = [];
	foreach ( $plan['pathways'] as $p ) {
		$ids[ $p['key'] ] = cic_seed_post( 'ci_pathway', $p['name'], [], $p['majors'], 'publish', $p['order'] );
	}
	foreach ( $roles as $name => $x ) {
		$meta = [];
		foreach ( $plan['roles'][ $name ] ?? [] as $major => $key ) {
			if ( ! empty( $ids[ $key ] ) ) {
				$meta[ 'pathway_' . $major ] = $ids[ $key ];
			}
		}
		$id = cic_seed_post( 'ci_role', $name, $meta, [], 'publish', $x['order'] );
		if ( $id ) {
			cic_role_sync_majors( $id );
		}
	}
}

function cic_seed_employers() {
	$list = [
		[ 'MillerKnoll', 'Zeeland, MI', [ 'id' ] ],
		[ 'TricorBraun', 'Chicago, IL', [ 'id', 'gd' ] ],
		[ 'Fortune Brands Innovations', 'Deerfield, IL', [ 'id' ] ],
		[ 'Wilson Sporting Goods', 'Chicago, IL', [ 'id', 'gd' ] ],
		[ 'Innovative Marketing Solutions', 'Champaign, IL', [ 'gd' ] ],
	];
	foreach ( $list as [ $name, $loc, $maj ] ) {
		$oid = cic_org_create( $name, 'employer' );
		if ( is_wp_error( $oid ) ) {
			continue;
		}
		update_post_meta( $oid, 'cic_org_loc', $loc );
		update_post_meta( $oid, 'cic_org_majors', $maj );
		update_post_meta( $oid, 'cic_org_listed', time() );
		update_post_meta( $oid, 'cic_org_strip', 1 );
	}
}

function cic_seed_samples() {
	$sp = [
		[ 'id', 2025, 'PDF', '28 pages', 'Product design, sketching' ],
		[ 'id', 2025, 'PDF', '32 pages', 'Product design, manufacturing' ],
		[ 'id', 2025, 'PDF', '26 pages', 'CMF, trend research' ],
		[ 'gd', 2025, 'Website', '', 'Branding, packaging' ],
		[ 'gd', 2024, 'Website · PDF', '', 'Branding, editorial' ],
		[ 'gd', 2025, 'Website', '', 'Marketing, social' ],
		[ 'gd', 2025, 'Website', '', 'UI/UX, apps' ],
		[ 'id', 2024, 'PDF', '30 pages', 'UI/UX, product design' ],
	];
	foreach ( $sp as $i => [ $maj, $yr, $fmt, $len, $focus ] ) {
		cic_seed_post(
			'ci_portfolio',
			'Sample student ' . ( $i + 1 ) . ' (replace)',
			[
				'grad_year' => $yr,
				'format'    => $fmt,
				'length'    => $len,
				'focus'     => $focus,
				'url'       => '',
			],
			[ $maj ],
			'draft',
			$i
		);
	}
}
