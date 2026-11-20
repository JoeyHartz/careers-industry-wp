<?php
/**
 * Everything the theme needs from the collections, shaped for the front end and cached.
 * The theme calls cic_site_data(); the cache clears whenever a collection entry or setting changes.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cic_bust_site_data() {
	delete_transient( 'cic_site_data' );
}

function cic_thumb( $id, $size = 'medium_large' ) {
	$u = get_the_post_thumbnail_url( $id, $size );
	return $u ?: '';
}

function cic_majors_of( $id ) {
	$t = get_the_terms( $id, 'ci_major' ); // cached: cic_q() loads every entry's terms in one query
	return ( ! $t || is_wp_error( $t ) ) ? [] : array_values( array_intersect( wp_list_pluck( $t, 'slug' ), array_keys( CIC_MAJORS ) ) );
}

function cic_q( $pt ) {
	$posts = get_posts(
		[
			'post_type'     => $pt,
			'post_status'   => 'publish',
			'numberposts'   => -1,
			'no_found_rows' => true,
			'orderby'       => [
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			],
		]
	);
	if ( $posts && post_type_supports( $pt, 'thumbnail' ) ) {
		$q        = new WP_Query();
		$q->posts = $posts;
		update_post_thumbnail_cache( $q ); } // logos and photos in one query, not one each
	return $posts;
}

/**
 * What the front end needs, cached for 12 hours. The cache is stamped with the plugin's version: data cached by another
 * version (an update changes its shape, and nothing else clears it then) counts as no cache.
 */
function cic_site_data() {
	$c = get_transient( 'cic_site_data' );
	if ( is_array( $c ) && CIC_VERSION === ( $c['v'] ?? null ) && is_array( $c['data'] ?? null ) ) {
		return $c['data'];
	}

	/* Majors */
	$majors = [];
	foreach ( CIC_MAJORS as $slug => $name ) {
		$t               = get_term_by( 'slug', $slug, 'ci_major' );
		$majors[ $slug ] = [
			'label'   => $name,
			'short'   => strtoupper( $slug ),
			'degree'  => $t ? ( get_term_meta( $t->term_id, 'ci_degree', true ) ?: 'BFA' ) : 'BFA',
			'summary' => $t ? array_values( array_filter( array_map( 'trim', explode( '·', (string) $t->description ) ) ) ) : [],
		];
	}

	/* Pathways: roles grouped by area per major, industries per major (prototype OUTCOMES shape) */
	$roles      = cic_q( 'ci_role' );
	$inds       = cic_q( 'ci_industry' );
	$ind_majors = [];
	foreach ( $inds as $p ) {
		$ind_majors[ $p->ID ] = cic_majors_of( $p->ID );
	}
	$pathways = [];
	foreach ( CIC_MAJORS as $slug => $name ) {
		$groups = [];
		foreach ( $roles as $p ) {
			$area = trim( (string) get_post_meta( $p->ID, 'ci_area_' . $slug, true ) );
			if ( $area === '' ) {
				continue;
			}
			$groups[ $area ][] = $p->post_title;
		}
		$ind = [];
		foreach ( $inds as $p ) {
			if ( in_array( $slug, $ind_majors[ $p->ID ], true ) ) {
				$ind[] = $p->post_title;
			}
		}
		$pathways[] = [ $name, $majors[ $slug ]['degree'], $majors[ $slug ]['summary'], array_map( null, array_keys( $groups ), array_values( $groups ) ), $ind, $slug ];
	}

	/* Partners: Partner Organizations that are Listed; the strip is the ones In the Strip; Alumni are public profiles */
	$orgs       = cic_org_public_lists();
	$portfolios = array_map(
		function ( $p ) {
			$m = cic_majors_of( $p->ID );
			return [
				'name'   => $p->post_title,
				'major'  => $m[0] ?? '',
				'year'   => get_post_meta( $p->ID, 'ci_grad_year', true ),
				'url'    => get_post_meta( $p->ID, 'ci_url', true ),
				'format' => trim( get_post_meta( $p->ID, 'ci_format', true ) . ( get_post_meta( $p->ID, 'ci_length', true ) ? ' · ' . get_post_meta( $p->ID, 'ci_length', true ) : '' ) ),
				'focus'  => get_post_meta( $p->ID, 'ci_focus', true ),
				'cover'  => cic_thumb( $p->ID, 'medium_large' ),
			];
		},
		cic_q( 'ci_portfolio' )
	);

	$site = cic_site_opts();
	$data = [
		'majors'     => $majors,
		'pathways'   => $pathways,
		'employers'  => $orgs['employers'],
		'community'  => $orgs['community'],
		'strip'      => $orgs['strip'],
		'alumni'     => function_exists( 'cic_alumni_public' ) ? cic_alumni_public() : [], // alumni who made their account profile public
		'portfolios' => $portfolios,
		'interests'  => cic_interests(),
		'hints'      => cic_interest_map(),
		'followup'   => $site['followup'],
		'email'      => $site['public_email'],
		'calendar'   => cic_ev_calendar_url(),
	];
	set_transient(
		'cic_site_data',
		[
			'v'    => CIC_VERSION,
			'data' => $data,
		],
		12 * HOUR_IN_SECONDS
	);
	return $data;
}
