<?php
/**
 * Pathways. A Pathway (ci_pathway) is a kind of design work a graduate can go into, e.g. "Brand & identity". It
 * belongs to one major or both (the ci_major taxonomy) and groups Role Titles (ci_role), which point at it with one
 * meta value per major: ci_pathway_<major key>, a Pathway's post ID (ci_pathway_id is the Pathway for Industrial
 * Design, not "the Pathway's ID").
 *
 * Until 1.53.0 a Role Title carried a typed label per major instead (ci_area_<major key>); cic_pathways_convert()
 * turns those labels into Pathways once.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** What makes two labels the same Pathway: capitals and spacing don't count. '' for an empty label. */
function cic_pathway_key( string $label ): string {
	return mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', $label ) ) );
}

/**
 * The Pathways a set of labelled Role Titles needs, and which one each Role Title points at.
 *
 * $roles: [ [ 'id' => int, 'areas' => [ major key => label ] ], … ] in the Pathways page's order (order, then title).
 * $majors: the major keys, in CIC_MAJORS order.
 * Returns [ 'pathways' => [ [ 'key', 'name' (the first spelling met), 'majors', 'order' (0, 1, 2…) ], … ] sorted by
 * order, 'roles' => [ role ID => [ major key => key ] ] ].
 *
 * The order keeps what the page showed: under each major, Pathways in the order of the first Role Title that uses
 * each. A Pathway under both majors has one order, so the majors' sequences are merged: the first major's is laid
 * down, and each later major's new Pathways go in directly after the one before them in that major. Both sequences
 * are kept whenever they agree; where they can't both be, the earlier major's stands.
 */
function cic_pathway_plan( array $roles, array $majors ): array {
	$names  = [];
	$in     = [];
	$seqs   = [];
	$points = [];
	foreach ( $majors as $m ) {
		$seqs[ $m ] = [];
	}
	foreach ( $roles as $r ) {
		foreach ( $majors as $m ) {
			$label = trim( (string) ( $r['areas'][ $m ] ?? '' ) );
			$key   = cic_pathway_key( $label );
			if ( '' === $key ) {
				continue;
			}
			$names[ $key ]            = $names[ $key ] ?? (string) preg_replace( '/\s+/u', ' ', $label );
			$in[ $key ][ $m ]         = true;
			$seqs[ $m ][ $key ]       = true;
			$points[ $r['id'] ][ $m ] = $key;
		}
	}
	$merged = [];
	foreach ( $majors as $m ) {
		$prev = null;
		foreach ( array_keys( $seqs[ $m ] ) as $key ) {
			$key = (string) $key; // a label made of digits comes back from array_keys() as an integer
			if ( ! in_array( $key, $merged, true ) ) {
				$at = null === $prev ? 0 : array_search( $prev, $merged, true ) + 1;
				array_splice( $merged, $at, 0, [ $key ] );
			}
			$prev = $key;
		}
	}
	$pathways = [];
	foreach ( $merged as $order => $key ) {
		$pathways[] = [
			'key'    => $key,
			'name'   => $names[ $key ],
			'majors' => array_values( array_filter( $majors, fn( $m ) => isset( $in[ $key ][ $m ] ) ) ),
			'order'  => $order,
		];
	}
	return [
		'pathways' => $pathways,
		'roles'    => $points,
	];
}

/** Pairs of names that are nearly the same (85% alike or more) without being the same Pathway: likely typos for staff to look at. */
function cic_pathway_similar( array $names ): array {
	$names = array_values( array_map( 'strval', $names ) );
	$pairs = [];
	foreach ( $names as $i => $a ) {
		for ( $j = $i + 1, $n = count( $names ); $j < $n; $j++ ) {
			$ka = cic_pathway_key( $a );
			$kb = cic_pathway_key( $names[ $j ] );
			if ( $ka === $kb ) {
				continue;
			}
			similar_text( $ka, $kb, $pct );
			if ( $pct >= 85 ) {
				$pairs[] = [ $a, $names[ $j ] ];
			}
		}
	}
	return $pairs;
}

/**
 * One major's Pathways for the Pathways page: [ [ name, [ Role Titles ] ], … ].
 *
 * $pathways: [ [ 'id', 'name', 'majors', 'order' ], … ] in any order. $roles: [ [ 'title', 'pathways' => [ major key => Pathway ID ] ], … ]
 * in the page's order. Pathways come by order then name, each with the Role Titles that point at it for this major; a
 * Pathway nothing points at is left out, and so is a Role Title pointing at no Pathway or at one without this major.
 */
function cic_pathway_groups( array $pathways, array $roles, string $major ): array {
	$pathways = array_values( array_filter( $pathways, fn( $p ) => in_array( $major, (array) $p['majors'], true ) ) );
	usort( $pathways, fn( $a, $b ) => [ (int) $a['order'], (string) $a['name'] ] <=> [ (int) $b['order'], (string) $b['name'] ] );
	$titles = [];
	foreach ( $roles as $r ) {
		$id = (int) ( $r['pathways'][ $major ] ?? 0 );
		if ( $id ) {
			$titles[ $id ][] = $r['title'];
		}
	}
	$out = [];
	foreach ( $pathways as $p ) {
		if ( ! empty( $titles[ (int) $p['id'] ] ) ) {
			$out[] = [ $p['name'], $titles[ (int) $p['id'] ] ];
		}
	}
	return $out;
}
