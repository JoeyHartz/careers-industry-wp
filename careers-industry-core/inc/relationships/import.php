<?php
/**
 * Relationships: importing and exporting Organizations, Contacts and touchpoints as CSV files. Staff-only.
 *
 * An export writes every record of a kind as a row of the kind's columns (cic_imp_columns()), each value in the form an
 * import accepts (cic_imp_values()), so a file exported and imported again changes nothing. Exports are logged
 * (rel_export, a Relationships action, so the detail is staff-only and out of every privacy export). Nothing here
 * deletes a record, a value or a tag.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The refusal of an import or export route for a kind that isn't one of CIC_IMP_KINDS: 400 with $lead as the message, and fields.kind. */
function cic_imp_bad_kind( string $lead ): WP_Error {
	return cic_bad( $lead, [ 'kind' => 'Choose what the file holds: Organizations, Contacts or Touchpoints.' ] );
}

/** An Organization's title for a cell: '' for 0, a post that isn't an Organization, or one in the Trash. */
function cic_imp_org_name( int $oid ): string {
	if ( $oid < 1 || 'ci_org' !== get_post_type( $oid ) || in_array( get_post_status( $oid ), [ 'trash', 'auto-draft' ], true ) ) {
		return '';
	}
	return cic_ptitle( $oid );
}

/**
 * The IDs an export of $kind writes, in ascending order: every Organization cic_orgs_all() returns, every Contact in a
 * status the Relationships page lists (cic_rel_contact_stati(): all but the Trash and auto-drafts), and the published
 * touchpoints. An unknown kind has none.
 */
function cic_imp_ids( string $kind ): array {
	$types = [
		'contacts'    => [ 'ci_contact', cic_rel_contact_stati() ],
		'touchpoints' => [ 'ci_touchpoint', 'publish' ],
	];
	if ( 'orgs' === $kind ) {
		$ids = array_map( fn( $o ) => (int) $o['id'], array_filter( cic_orgs_all() ) );
	} elseif ( isset( $types[ $kind ] ) ) {
		// full posts, not IDs, so their meta loads in one query
		$ids = wp_list_pluck(
			get_posts(
				[
					'post_type'     => $types[ $kind ][0],
					'post_status'   => $types[ $kind ][1],
					'numberposts'   => -1,
					'orderby'       => 'ID',
					'order'         => 'ASC',
					'no_found_rows' => true,
				]
			),
			'ID'
		);
	} else {
		return [];
	}
	$ids = array_map( 'intval', $ids );
	sort( $ids, SORT_NUMERIC );
	return $ids;
}

/**
 * A record's values keyed by every column of $kind (cic_imp_columns()), in order, as strings in the form an import
 * accepts: Relationship and touchpoint kind as their labels, lists joined with "; ", Organizations by title (one that
 * is gone or in the Trash left out), alumni "yes" for a Contact with a class year. [] for an unknown kind or an ID
 * that isn't a record of it.
 */
function cic_imp_values( string $kind, int $id ): array {
	$columns = array_keys( cic_imp_columns()[ $kind ] ?? [] );
	$v       = [];
	if ( 'orgs' === $kind ) {
		$o = cic_org_get( $id );
		if ( ! $o ) {
			return [];
		}
		$details = cic_org_details( $id );
		$v       = [
			'id'           => $id,
			'name'         => $o['name'],
			'type'         => $o['type'],
			'relationship' => CIC_REL_VALUES[ cic_org_relationship( $id ) ] ?? '',
			'website'      => $details['site'],
			'location'     => $details['loc'],
			'domains'      => implode( '; ', $o['domains'] ),
		];
	} elseif ( 'contacts' === $kind ) {
		$c = cic_contact_get( $id );
		if ( ! $c ) {
			return [];
		}
		$v = [
			'id'                 => $id,
			'name'               => $c['name'],
			'email'              => $c['email'],
			'phone'              => $c['phone'],
			'linkedin'           => $c['linkedin'],
			'title'              => $c['title'],
			'organization'       => cic_imp_org_name( $c['org'] ),
			'past_organizations' => implode( '; ', array_filter( array_map( 'cic_imp_org_name', $c['past_orgs'] ), 'strlen' ) ),
			'tags'               => implode( '; ', $c['tags'] ),
			'alumni'             => '' !== $c['class_year'] ? 'yes' : '',
			'class_year'         => $c['class_year'],
			'degree'             => $c['degree'],
		] + $c['address'];
	} elseif ( 'touchpoints' === $kind ) {
		$p = get_post( $id );
		if ( ! $p || 'ci_touchpoint' !== $p->post_type ) {
			return [];
		}
		$row     = cic_tp_row( $p );
		$contact = '';
		if ( $row['contact'] && 'trash' !== get_post_status( $row['contact'] ) ) {
			$c       = cic_contact_get( $row['contact'] );
			$contact = $c ? ( '' !== $c['email'] ? $c['email'] : $c['name'] ) : '';
		}
		$v = [
			'id'           => $id,
			'date'         => $row['date'],
			'kind'         => $row['kindLabel'],
			'summary'      => $row['summary'],
			'organization' => cic_imp_org_name( $row['org'] ),
			'contact'      => $contact,
		];
	}
	$out = [];
	foreach ( $columns as $column ) {
		$out[ $column ] = (string) ( $v[ $column ] ?? '' );
	}
	return $v ? $out : [];
}

/**
 * Every record of $kind as a CSV file: [ kind, filename ({kind label lowercased}-{Y-m-d}.csv), rows (the number of
 * records), csv (cic_csv_write(): the header row of the kind's columns, then one row per record) ], logged as
 * rel_export by $by. [] for an unknown kind.
 */
function cic_imp_export( string $kind, int $by ): array {
	if ( ! isset( CIC_IMP_KINDS[ $kind ] ) ) {
		return [];
	}
	$columns = array_keys( cic_imp_columns()[ $kind ] );
	$rows    = [ $columns ];
	foreach ( cic_imp_ids( $kind ) as $id ) {
		$values = cic_imp_values( $kind, $id );
		if ( $values ) {
			$rows[] = array_values( $values );
		}
	}
	$n = count( $rows ) - 1;
	cic_log( 'rel_export', 0, CIC_IMP_KINDS[ $kind ] . ': ' . $n . ' rows', $by );
	return [
		'kind'     => $kind,
		'filename' => strtolower( CIC_IMP_KINDS[ $kind ] ) . '-' . wp_date( 'Y-m-d' ) . '.csv',
		'rows'     => $n,
		'csv'      => cic_csv_write( $rows ),
	];
}
