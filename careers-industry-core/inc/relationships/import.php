<?php
/**
 * Relationships: importing and exporting Organizations, Contacts and touchpoints as CSV files. Staff-only.
 *
 * An export writes every record of a kind as a row of the kind's columns (cic_imp_columns()), each value in the form an
 * import accepts (cic_imp_values()), so a file exported and imported again changes nothing. An import is planned first
 * (cic_imp_plan(): each row matched, cleaned by the same cleaners as the Relationships page and compared with the
 * record), shown as a preview, then planned again and written (cic_imp_apply()) only when the plan is still the one the
 * preview showed. Imports and exports are logged (rel_import, rel_export: Relationships actions, so the detail is
 * staff-only and out of every privacy export). An import never deletes a record, and an empty cell or a missing column
 * never clears a value; Overwrite replaces values, a Contact's tags, an Organization's domains and past Organizations.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The refusal of an import or export route for a kind that isn't one of CIC_IMP_KINDS: 400 with $lead as the message, and fields.kind. */
function cic_imp_bad_kind( string $lead ): WP_Error {
	return cic_bad( $lead, [ 'kind' => 'Choose what the file holds: Organizations, Contacts or Touchpoints.' ] );
}

/** An Organization's title for a cell, decoded (WordPress may store & as &amp;): '' for 0, a post that isn't an Organization, or one in the Trash. */
function cic_imp_org_name( int $oid ): string {
	if ( $oid < 1 || 'ci_org' !== get_post_type( $oid ) || in_array( get_post_status( $oid ), [ 'trash', 'auto-draft' ], true ) ) {
		return '';
	}
	return wp_specialchars_decode( cic_ptitle( $oid ), ENT_QUOTES );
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
			'name'         => wp_specialchars_decode( $o['name'], ENT_QUOTES ),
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
			'name'               => wp_specialchars_decode( $c['name'], ENT_QUOTES ),
			'email'              => $c['email'],
			'phone'              => $c['phone'],
			'linkedin'           => $c['linkedin'],
			'title'              => $c['title'],
			'organization'       => cic_imp_org_name( $c['org'] ),
			'past_organizations' => implode( '; ', array_filter( array_map( 'cic_imp_org_name', $c['past_orgs'] ), 'strlen' ) ),
			'tags'               => implode( '; ', array_map( fn( $t ) => wp_specialchars_decode( $t, ENT_QUOTES ), $c['tags'] ) ), // WordPress stores a tag's & as &amp;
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
			$contact = $c ? ( '' !== $c['email'] ? $c['email'] : wp_specialchars_decode( $c['name'], ENT_QUOTES ) ) : '';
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

/** The refusal of a file the import can't use: 400 with $msg under fields.csv. */
function cic_imp_bad_file( string $msg ): WP_Error {
	return cic_bad( 'Not imported. Check the fields marked below.', [ 'csv' => $msg ] );
}

/** The list columns of $kind, each => whether its cells split on commas as well as semicolons (Organization names can hold commas). */
function cic_imp_lists( string $kind ): array {
	$lists = [
		'orgs'     => [ 'domains' => true ],
		'contacts' => [
			'past_organizations' => false,
			'tags'               => true,
		],
	];
	return $lists[ $kind ] ?? [];
}

/** A record of $kind as a problem names it: Organization, Contact or touchpoint. */
function cic_imp_noun( string $kind ): string {
	$nouns = [
		'orgs'        => 'Organization',
		'contacts'    => 'Contact',
		'touchpoints' => 'touchpoint',
	];
	return $nouns[ $kind ] ?? '';
}

/** What makes two touchpoints the same: their date, kind, summary, organization and contact cells, as cic_imp_values() writes them. */
function cic_imp_tp_key( array $v ): string {
	return implode( "\x1F", [ $v['date'] ?? '', $v['kind'] ?? '', $v['summary'] ?? '', $v['organization'] ?? '', $v['contact'] ?? '' ] );
}

/**
 * What a plan of $kind looks records up in, read once. Organizations (the live ones, from cic_orgs_all()): name by ID,
 * IDs by name key and by domain. For Contacts and touchpoints, Contacts (one query, the Trash included): the ID for each
 * email (the lowest, as cic_contact_by_email() finds it), and for the live ones their cell (email, or name when they
 * have none) and IDs by name key, and by name key among those with no email. For touchpoints, the published ones' IDs
 * and the first ID of each cic_imp_tp_key().
 */
function cic_imp_lookups( string $kind ): array {
	$look = [
		'orgs'     => [
			'name'   => [],
			'key'    => [],
			'domain' => [],
		],
		'contacts' => [
			'email'    => [],
			'cell'     => [],
			'key'      => [],
			'no_email' => [],
		],
		'tps'      => [
			'ids'  => [],
			'same' => [],
		],
	];
	foreach ( array_filter( cic_orgs_all() ) as $o ) {
		$oid                           = (int) $o['id'];
		$look['orgs']['name'][ $oid ]  = wp_specialchars_decode( (string) $o['name'], ENT_QUOTES );
		$key                           = cic_imp_name_key( $look['orgs']['name'][ $oid ] );
		$look['orgs']['key'][ $key ][] = $oid;
		foreach ( $o['domains'] as $d ) {
			$look['orgs']['domain'][ strtolower( (string) $d ) ][] = $oid;
		}
	}
	if ( 'orgs' === $kind ) {
		return $look;
	}
	$contacts = get_posts(
		[
			'post_type'     => 'ci_contact',
			'post_status'   => array_values( array_diff( array_keys( get_post_stati() ), [ 'auto-draft' ] ) ),
			'numberposts'   => -1,
			'orderby'       => 'ID',
			'order'         => 'ASC',
			'no_found_rows' => true,
		]
	);
	foreach ( $contacts as $p ) {
		$cid   = (int) $p->ID;
		$email = (string) get_post_meta( $cid, 'cic_contact_email', true );
		$ekey  = cic_contact_email_key( $email );
		if ( '' !== $ekey && ! isset( $look['contacts']['email'][ $ekey ] ) ) {
			$look['contacts']['email'][ $ekey ] = $cid;
		}
		if ( 'trash' === $p->post_status ) {
			continue;
		}
		$title                             = wp_specialchars_decode( (string) $p->post_title, ENT_QUOTES );
		$key                               = cic_imp_name_key( $title );
		$look['contacts']['cell'][ $cid ]  = '' !== $email ? $email : $title;
		$look['contacts']['key'][ $key ][] = $cid;
		if ( '' === $email ) {
			$look['contacts']['no_email'][ $key ][] = $cid;
		}
	}
	if ( 'touchpoints' !== $kind ) {
		return $look;
	}
	$tps = get_posts(
		[
			'post_type'     => 'ci_touchpoint',
			'post_status'   => 'publish',
			'numberposts'   => -1,
			'orderby'       => 'ID',
			'order'         => 'ASC',
			'no_found_rows' => true,
		]
	);
	foreach ( $tps as $p ) {
		$tid                        = (int) $p->ID;
		$look['tps']['ids'][ $tid ] = true;
		$tkind                      = (string) get_post_meta( $tid, 'cic_tp_kind', true );
		$key                        = cic_imp_tp_key(
			[
				'date'         => (string) get_post_meta( $tid, 'cic_tp_date', true ),
				'kind'         => CIC_TP_KINDS[ $tkind ] ?? CIC_TP_KINDS['other'],
				'summary'      => (string) $p->post_content,
				'organization' => $look['orgs']['name'][ (int) get_post_meta( $tid, 'cic_tp_org', true ) ] ?? '',
				'contact'      => $look['contacts']['cell'][ (int) get_post_meta( $tid, 'cic_tp_contact', true ) ] ?? '',
			]
		);
		if ( ! isset( $look['tps']['same'][ $key ] ) ) {
			$look['tps']['same'][ $key ] = $tid;
		}
	}
	return $look;
}

/**
 * The one record a name in a cell names: [ ID, '' ], or [ 0, the problem ] when $by_key (name key => IDs) has none or
 * several. $noun is Organization or Contact. The cell is decoded, so "Smith &amp; Sons" finds Smith & Sons too.
 */
function cic_imp_find( string $cell, array $by_key, string $noun ): array {
	$ids = $by_key[ cic_imp_name_key( wp_specialchars_decode( $cell, ENT_QUOTES ) ) ] ?? [];
	if ( ! $ids ) {
		return [ 0, 'No ' . $noun . ' named "' . $cell . '" here. Import it first, or fix the name.' ];
	}
	if ( count( $ids ) > 1 ) {
		return [ 0, '"' . $cell . '" matches ' . count( $ids ) . ' ' . $noun . "s. Use one that's unique." ];
	}
	return [ (int) $ids[0], '' ];
}

/**
 * The record an id cell names: [ ID, '' ] for a live record of $kind (the right type, not in the Trash and not an
 * auto-draft; for touchpoints, a published one), [ 0, '' ] for an empty cell, and [ 0, the problem ] for anything else.
 */
function cic_imp_by_id( string $kind, string $cell, array $look ): array {
	$cell = trim( $cell );
	if ( '' === $cell ) {
		return [ 0, '' ];
	}
	$id = ctype_digit( $cell ) ? (int) $cell : 0;
	$ok = 'touchpoints' === $kind ? isset( $look['tps']['ids'][ $id ] ) : cic_rel_is( $id, 'orgs' === $kind ? 'ci_org' : 'ci_contact' );
	return $ok ? [ $id, '' ] : [ 0, 'No ' . cic_imp_noun( $kind ) . ' has id ' . $cell . ' here. Leave id empty to add it.' ];
}

/**
 * One Organization row planned: [ id, name, matched, changes (column => [ from, to ]), kept, problems, write (column =>
 * value to write), keys (what a new Organization claims in the file) ]. Matched by id, then by any domain, then by
 * name; a domain and a name that point at different Organizations, or several, are a problem. The type is used only
 * for a new Organization, and Partner only when the Partnership level already makes it Partner.
 */
function cic_imp_plan_org( array $in, bool $overwrite, array $look ): array {
	$problems = [];
	$name     = sanitize_text_field( $in['name'] ?? '' );
	$types    = [
		'employer'  => 'Employer',
		'community' => 'Community organization',
	];
	$type     = cic_imp_choice( $in['type'] ?? '', $types );
	if ( '' !== trim( $in['type'] ?? '' ) && '' === $type ) {
		$problems[] = 'type: use employer or community.';
	}
	$rel = cic_imp_choice( $in['relationship'] ?? '', CIC_REL_VALUES );
	if ( '' !== trim( $in['relationship'] ?? '' ) && '' === $rel ) {
		$problems[] = 'relationship: use Prospect, Engaged or Dormant.';
	}
	$domains = [];
	foreach ( cic_imp_list( $in['domains'] ?? '', true ) as $d ) {
		$clean = cic_clean_domains( [ $d ] );
		if ( $clean ) {
			$domains = array_values( array_unique( array_merge( $domains, $clean ) ) );
		} else {
			$problems[] = 'domains: "' . $d . '" can\'t be used. Use a domain such as acme.com, not a free email one.';
		}
	}
	$part              = array_filter(
		[
			'site' => trim( $in['website'] ?? '' ),
			'loc'  => trim( $in['location'] ?? '' ),
		],
		'strlen'
	);
	[ $details, $bad ] = $part ? cic_org_clean_details( $part, $type ? $type : 'employer', [], [] ) : [ [], [] ];
	$problems          = array_merge( $problems, array_values( $bad ) );

	[ $id, $miss ] = cic_imp_by_id( 'orgs', $in['id'] ?? '', $look );
	$matched       = $id ? 'id' : '';
	if ( '' !== $miss ) {
		$problems[] = $miss;
	} elseif ( ! $id ) {
		$by_domain = [];
		foreach ( $domains as $d ) {
			foreach ( $look['orgs']['domain'][ $d ] ?? [] as $oid ) {
				$by_domain[ $oid ] = true;
			}
		}
		$by_name = '' !== $name ? ( $look['orgs']['key'][ cic_imp_name_key( $name ) ] ?? [] ) : [];
		if ( count( $by_domain ) > 1 ) {
			$problems[] = 'Its domains match ' . count( $by_domain ) . ' Organizations. Add the id from an export to choose one.';
		} elseif ( $by_domain ) {
			$id      = (int) array_key_first( $by_domain );
			$matched = 'domain';
			if ( $by_name && ! in_array( $id, $by_name, true ) ) {
				$problems[] = 'Its domain matches ' . $look['orgs']['name'][ $id ] . ', but its name matches another Organization. Add the id from an export to choose one.';
			}
		} elseif ( count( $by_name ) > 1 ) {
			$problems[] = '"' . $name . '" matches ' . count( $by_name ) . ' Organizations by name. Add the id from an export to choose one.';
		} elseif ( $by_name ) {
			$id      = (int) $by_name[0];
			$matched = 'name';
		}
	}
	if ( ! $id && '' === $name ) { // an empty cell changes nothing on a match, but a new record needs a name
		$problems[] = 'Name: add a name.';
	}
	if ( 'partner' === $rel && ( ! $id || 'partner' !== cic_org_relationship( $id ) ) ) {
		$problems[] = 'Partner comes from a Partnership level. Use Prospect, Engaged or Dormant.';
	}

	$write = [
		'name'         => $name,
		'type'         => $type,
		'relationship' => $rel,
		'website'      => (string) ( $details['site'] ?? '' ),
		'location'     => (string) ( $details['loc'] ?? '' ),
		'domains'      => $domains,
	];
	if ( ! $id ) { // a new Organization is an employer and a Prospect unless its row says otherwise
		$write['type']         = $type ? $type : 'employer';
		$write['relationship'] = $rel ? $rel : 'prospect';
	}
	$incoming = [
		'name'         => $name,
		'type'         => $write['type'],
		'relationship' => $write['relationship'] ? CIC_REL_VALUES[ $write['relationship'] ] : '',
		'website'      => $write['website'],
		'location'     => $write['location'],
		'domains'      => implode( '; ', $domains ),
	];
	$current  = $id ? cic_imp_values( 'orgs', $id ) : [];

	[ $changes, $kept ] = cic_imp_merge( $current, $incoming, $overwrite, cic_imp_lists( 'orgs' ) );
	if ( $id && isset( $changes['type'] ) ) { // set only when the import adds the Organization
		unset( $changes['type'] );
		$kept[] = 'type';
	}
	if ( $id && isset( $changes['relationship'] ) && 'partner' !== $rel ) {
		$level   = cic_org_details( $id )['level'];
		$members = 'prospect' === $rel ? count( cic_org_members( $id ) ) : 0;
		if ( cic_rel_clean_choice( $rel, $level, $members ) !== $rel ) {
			$problems[] = '' !== $level ? 'relationship: it has a Partnership level, so it stays Partner.' : "relationship: it has Members, so it can't be a Prospect.";
		}
	}
	$keys = [];
	if ( ! $id ) {
		$keys[] = 'name:' . cic_imp_name_key( $name );
		foreach ( $domains as $d ) {
			$keys[] = 'domain:' . $d;
		}
	}
	return [ $id, $current ? $current['name'] : $name, $matched, $changes, $kept, $problems, $write, $keys ];
}

/**
 * One Contact row planned, in cic_imp_plan_org()'s shape. Matched by id, then by email (never a Contact in the Trash:
 * cic_contact_validate() then refuses the email), then, for a row with no email, by name among the Contacts with no
 * email. Cleaned by cic_contact_clean(), leaving out the refusals of fields the account owns; those fields are never
 * changed, only kept. cic_contact_validate() judges the email and Organization only when they would be written.
 */
function cic_imp_plan_contact( array $in, bool $overwrite, array $look ): array {
	$problems   = [];
	$name       = sanitize_text_field( $in['name'] ?? '' );
	$email_cell = trim( $in['email'] ?? '' );
	$email      = cic_contact_email_key( $email_cell );

	[ $id, $miss ] = cic_imp_by_id( 'contacts', $in['id'] ?? '', $look );
	$matched       = $id ? 'id' : '';
	if ( '' !== $miss ) {
		$problems[] = $miss;
	} elseif ( ! $id && '' !== $email ) {
		$hit = $look['contacts']['email'][ $email ] ?? 0;
		if ( $hit && isset( $look['contacts']['cell'][ $hit ] ) ) {
			$id      = $hit;
			$matched = 'email';
		}
	} elseif ( ! $id && '' === $email_cell && '' !== $name ) {
		$same = $look['contacts']['no_email'][ cic_imp_name_key( $name ) ] ?? [];
		if ( count( $same ) > 1 ) {
			$problems[] = '"' . $name . '" matches ' . count( $same ) . ' Contacts by name. Add the id from an export to choose one.';
		} elseif ( $same ) {
			$id      = (int) $same[0];
			$matched = 'name';
		}
	}
	if ( ! $id && '' === $name ) { // an empty cell changes nothing on a match, but a new record needs a name
		$problems[] = 'Name: add a name.';
	}
	$current = $id ? cic_imp_values( 'contacts', $id ) : [];
	$locked  = $id ? cic_contact_locked( $id ) : [];

	$keys         = [ 'email', 'phone', 'linkedin', 'title', 'class_year', 'street', 'city', 'region', 'postcode', 'country' ];
	$raw          = array_filter( array_map( 'trim', array_intersect_key( $in, array_flip( $keys ) ) ), 'strlen' );
	$now          = (int) wp_date( 'Y' );
	[ $fields ]   = cic_contact_clean( $raw, [], $now );
	[ , $errors ] = cic_contact_clean( $raw, $locked, $now ); // a field the account owns is never written, so its value isn't judged
	$problems     = array_merge( $problems, $errors );
	$degree       = cic_imp_choice( $in['degree'] ?? '', CIC_ACCT_MAJORS );
	if ( '' !== trim( $in['degree'] ?? '' ) && '' === $degree ) {
		$problems[] = 'degree: use gd, id or other.';
	}
	$alum = cic_imp_flag( $in['alumni'] ?? '' );
	if ( null === $alum ) {
		$problems[] = 'alumni: use yes or no.';
	} elseif ( $alum && '' === trim( $in['class_year'] ?? '' ) && '' === ( $current['class_year'] ?? '' ) ) {
		$problems[] = 'Alumni rows need a class year.';
	}
	$org = 0;
	if ( '' !== trim( $in['organization'] ?? '' ) ) {
		[ $org, $bad ] = cic_imp_find( trim( $in['organization'] ), $look['orgs']['key'], 'Organization' );
		if ( '' !== $bad ) {
			$problems[] = $bad;
		}
	}
	$past = [];
	foreach ( cic_imp_list( $in['past_organizations'] ?? '', false ) as $cell ) {
		[ $oid, $bad ] = cic_imp_find( $cell, $look['orgs']['key'], 'Organization' );
		if ( '' !== $bad ) {
			$problems[] = $bad;
		} elseif ( ! in_array( $oid, $past, true ) ) {
			$past[] = $oid;
		}
	}
	$tags = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', cic_imp_list( $in['tags'] ?? '', true ) ), 'strlen' ) ) );

	$address = (array) ( $fields['address'] ?? [] );
	$write   = [
		'name'               => $name,
		'email'              => (string) ( $fields['email'] ?? '' ),
		'phone'              => (string) ( $fields['phone'] ?? '' ),
		'linkedin'           => (string) ( $fields['linkedin'] ?? '' ),
		'title'              => (string) ( $fields['title'] ?? '' ),
		'organization'       => $org,
		'past_organizations' => $past,
		'tags'               => $tags,
		'class_year'         => (string) ( $fields['class_year'] ?? '' ),
		'degree'             => $degree,
	];
	foreach ( [ 'street', 'city', 'region', 'postcode', 'country' ] as $k ) {
		$write[ $k ] = (string) ( $address[ $k ] ?? '' );
	}
	$incoming                       = $write;
	$incoming['organization']       = $org ? $look['orgs']['name'][ $org ] : '';
	$incoming['past_organizations'] = implode( '; ', array_map( fn( $oid ) => $look['orgs']['name'][ $oid ], $past ) );
	$incoming['tags']               = implode( '; ', $tags );

	[ $changes, $kept ] = cic_imp_merge( $current, $incoming, $overwrite, cic_imp_lists( 'contacts' ) );
	foreach ( array_keys( $changes ) as $column ) {
		if ( in_array( 'organization' === $column ? 'org' : $column, $locked, true ) ) { // the account owns it
			unset( $changes[ $column ] );
			$kept[] = $column;
		}
	}
	if ( isset( $changes['organization'] ) ) {
		// the save moves the old Organization into the past ones (cic_contact_past()); the row's list is merged with that
		$c       = $id ? cic_contact_get( $id ) : [];
		$expect  = cic_contact_past( $c['past_orgs'] ?? [], (int) ( $c['org'] ?? 0 ), $org );
		$names   = fn( array $ids ): string => implode( '; ', array_filter( array_map( 'cic_imp_org_name', $ids ), 'strlen' ) );
		$set     = function ( string $v ): array {
			$items = array_map( 'mb_strtolower', cic_imp_list( $v, false ) );
			sort( $items );
			return $items;
		};
		$planned = $names( $expect );
		unset( $changes['past_organizations'] );
		$kept                 = array_values( array_diff( $kept, [ 'past_organizations' ] ) );
		[ $fill, $past_kept ] = cic_imp_merge( [ 'past_organizations' => $planned ], [ 'past_organizations' => $incoming['past_organizations'] ], $overwrite, cic_imp_lists( 'contacts' ) );
		$kept                 = array_merge( $kept, $past_kept );
		$to                   = $fill ? $incoming['past_organizations'] : $planned;
		$from                 = (string) ( $current['past_organizations'] ?? '' );
		$write['past_ids']    = $fill ? $past : $expect;
		if ( $set( $from ) !== $set( $to ) ) {
			$changes['past_organizations'] = [
				'from' => $from,
				'to'   => $to,
			];
		}
	}
	$check = [];
	if ( isset( $changes['email'] ) ) {
		$check['email'] = $write['email'];
	}
	if ( isset( $changes['organization'] ) ) {
		$check['org'] = $org;
	}
	if ( $check ) {
		$problems = array_merge( $problems, cic_contact_validate( $id, $check ) );
	}
	$keys = $id ? [] : [ '' !== $email ? 'email:' . $email : 'name:' . cic_imp_name_key( $name ) ];
	return [ $id, $current ? $current['name'] : $name, $matched, $changes, $kept, $problems, $write, $keys ];
}

/**
 * One touchpoint row planned, in cic_imp_plan_org()'s shape. A new one needs a date, a kind, a summary and an
 * Organization or a Contact. The Organization is named by its name and the Contact by email or name, and nothing is
 * filled in from the Contact. A row matches by id, or by being the same as a published touchpoint (cic_imp_tp_key());
 * a matched touchpoint is never changed: what differs is kept, and only a cell that is there and wrong is a problem.
 */
function cic_imp_plan_tp( array $in, array $look ): array {
	$problems            = [];
	[ $id, $miss ]       = cic_imp_by_id( 'touchpoints', $in['id'] ?? '', $look );
	$matched             = $id ? 'id' : '';
	$date_cell           = trim( $in['date'] ?? '' );
	$kind_cell           = trim( $in['kind'] ?? '' );
	$kind                = cic_imp_choice( $kind_cell, CIC_TP_KINDS );
	[ $fields, $errors ] = cic_tp_clean(
		[
			'date'    => cic_imp_date( $date_cell ),
			'kind'    => '' !== $kind ? $kind : $kind_cell,
			'summary' => $in['summary'] ?? '',
		],
		wp_date( 'Y-m-d' )
	);
	if ( '' === $date_cell ) { // cic_tp_clean() would make it today, which changes every day
		unset( $errors['date'] );
		$fields['date'] = '';
		$problems[]     = "Use the touchpoint's date, such as 2026-12-07.";
	}
	$problems = array_merge( $problems, array_values( $errors ) );
	if ( $id ) { // nothing is written to a matched touchpoint, so only a value that is there and wrong is a problem
		$problems = array_values(
			array_intersect_key(
				$errors,
				array_filter(
					[
						'date'    => $date_cell,
						'kind'    => $kind_cell,
						'summary' => trim( $in['summary'] ?? '' ),
					],
					'strlen'
				)
			)
		);
	}

	$org      = 0;
	$contact  = 0;
	$org_cell = trim( $in['organization'] ?? '' );
	if ( '' !== $org_cell ) {
		[ $org, $bad ] = cic_imp_find( $org_cell, $look['orgs']['key'], 'Organization' );
		if ( '' !== $bad ) {
			$problems[] = $bad;
		}
	}
	$contact_cell = trim( $in['contact'] ?? '' );
	if ( '' !== $contact_cell ) {
		$email = cic_contact_email_key( $contact_cell );
		if ( '' !== $email ) {
			$contact = (int) ( $look['contacts']['email'][ $email ] ?? 0 );
			$contact = isset( $look['contacts']['cell'][ $contact ] ) ? $contact : 0;
			if ( ! $contact ) {
				$problems[] = 'No Contact with the email ' . $contact_cell . ' here. Import it first, or fix the email.';
			}
		} else {
			[ $contact, $bad ] = cic_imp_find( $contact_cell, $look['contacts']['key'], 'Contact' );
			if ( '' !== $bad ) {
				$problems[] = $bad;
			}
		}
	} elseif ( '' === $org_cell && ! $id ) {
		$problems[] = 'Choose an Organization or a Contact for this.';
	}

	$write    = [
		'date'         => $fields['date'],
		'kind'         => $fields['kind'],
		'summary'      => $fields['summary'],
		'organization' => $org,
		'contact'      => $contact,
	];
	$incoming = [
		'date'         => $fields['date'],
		'kind'         => CIC_TP_KINDS[ $fields['kind'] ] ?? '',
		'summary'      => $fields['summary'],
		'organization' => $org ? $look['orgs']['name'][ $org ] : '',
		'contact'      => $contact ? $look['contacts']['cell'][ $contact ] : '',
	];
	$key      = cic_imp_tp_key( $incoming );
	if ( '' !== $miss ) {
		$problems[] = $miss;
	} elseif ( ! $id && ! $problems && isset( $look['tps']['same'][ $key ] ) ) {
		$id      = (int) $look['tps']['same'][ $key ];
		$matched = 'same';
	}
	$current            = $id ? cic_imp_values( 'touchpoints', $id ) : [];
	[ $changes, $kept ] = cic_imp_merge( $current, $incoming, false, [] );
	if ( $id ) { // touchpoints are only ever added
		$kept    = array_merge( array_keys( $changes ), $kept );
		$changes = [];
	}
	$shown = $current ? $current : $incoming;
	return [ $id, trim( $shown['date'] . ' · ' . $shown['kind'], ' ·' ), $matched, $changes, $kept, $problems, $write, $id ? [] : [ 'same:' . $key ] ];
}

/** The counts of a plan's rows: added, updated, skipped, problems. */
function cic_imp_counts( array $rows ): array {
	$counts = [
		'added'    => 0,
		'updated'  => 0,
		'skipped'  => 0,
		'problems' => 0,
	];
	foreach ( $rows as $row ) {
		++$counts[ 'problem' === $row['status'] ? 'problems' : $row['status'] ];
	}
	return $counts;
}

/**
 * What importing $csv as $kind would do, writing nothing: { kind, overwrite, token, counts, notes, rows }, each row
 * { row, status, id, name, matched, changes [ { column, from, to } ], kept, problems }. $writes, when given, gets each
 * row's values to write, in the same order as rows (for cic_imp_apply()). A row about a record an earlier row is about
 * (or, for a new record, its email, domain, name or touchpoint) is a problem. The token is a hash of the kind,
 * overwrite and rows, so the import can tell that the plan is still the preview's.
 *
 * @return array|WP_Error cic_bad() with fields.kind for an unknown kind, or with fields.csv for a file that is too big,
 *                        can't be read, or lacks a required column.
 */
function cic_imp_plan( string $kind, string $csv, bool $overwrite, ?array &$writes = null ) {
	if ( ! isset( CIC_IMP_KINDS[ $kind ] ) ) {
		return cic_imp_bad_kind( 'Not imported. Check the fields marked below.' );
	}
	$too_big = 'That file is too big. Split it into files of 2,000 rows or fewer.';
	if ( strlen( $csv ) > CIC_IMP_MAX_BYTES ) {
		return cic_imp_bad_file( $too_big );
	}
	[ $cells, $notes, $error ] = cic_csv_parse( $csv );
	if ( '' !== $error ) {
		return cic_imp_bad_file( $error );
	}
	if ( count( $cells ) - 1 > CIC_IMP_MAX_ROWS ) {
		return cic_imp_bad_file( $too_big );
	}
	[ $map, $unknown, $missing ] = cic_imp_header( $kind, $cells[1] );
	if ( $missing ) {
		return cic_imp_bad_file( 'The file has no ' . implode( ', ', $missing ) . ' column. Start from the template, which has every column.' );
	}
	if ( $unknown ) {
		$notes[] = "These columns aren't import columns, so they were ignored: " . implode( ', ', $unknown ) . '.';
	}
	unset( $cells[1] );

	$look    = cic_imp_lookups( $kind );
	$noun    = cic_imp_noun( $kind );
	$claimed = [];
	$rows    = [];
	$writes  = [];
	foreach ( $cells as $number => $line ) {
		$in = [];
		foreach ( $map as $i => $column ) {
			$in[ $column ] = (string) ( $line[ $i ] ?? '' );
		}
		if ( 'orgs' === $kind ) {
			$planned = cic_imp_plan_org( $in, $overwrite, $look );
		} elseif ( 'contacts' === $kind ) {
			$planned = cic_imp_plan_contact( $in, $overwrite, $look );
		} else {
			$planned = cic_imp_plan_tp( $in, $look );
		}
		[ $id, $name, $matched, $changes, $kept, $problems, $write, $keys ] = $planned;
		// the record a row is about belongs to the first row about it
		$claims = $id ? [ 'id:' . $id ] : $keys;
		foreach ( $claims as $key ) {
			if ( isset( $claimed[ $key ] ) ) {
				$problems[] = 'Same ' . $noun . ' as row ' . $claimed[ $key ] . '.';
				break;
			}
		}
		foreach ( $claims as $key ) {
			$claimed[ $key ] = $claimed[ $key ] ?? $number;
		}
		if ( $problems ) {
			$status  = 'problem';
			$changes = [];
		} elseif ( ! $id ) {
			$status = 'added';
		} else {
			$status = $changes ? 'updated' : 'skipped';
		}
		$list = [];
		foreach ( $changes as $column => $change ) {
			$list[] = [ 'column' => (string) $column ] + $change;
		}
		$rows[]   = [
			'row'      => (int) $number,
			'status'   => $status,
			'id'       => (int) $id,
			'name'     => (string) $name,
			'matched'  => $matched,
			'changes'  => $list,
			'kept'     => array_values( array_unique( $kept ) ),
			'problems' => array_values( array_unique( $problems ) ),
		];
		$writes[] = $write;
	}
	return [
		'kind'      => $kind,
		'overwrite' => $overwrite,
		'token'     => md5( $kind . (int) $overwrite . wp_json_encode( $rows ) ),
		'counts'    => cic_imp_counts( $rows ),
		'notes'     => $notes,
		'rows'      => $rows,
	];
}

/** A writer's refusal as one row problem: its field messages (data.fields) joined, or else its message. */
function cic_imp_error_text( WP_Error $e ): string {
	$data   = $e->get_error_data();
	$fields = is_array( $data ) && isset( $data['fields'] ) ? array_filter( array_map( 'strval', array_values( (array) $data['fields'] ) ), 'strlen' ) : [];
	return $fields ? implode( ' ', $fields ) : $e->get_error_message();
}

/** Stores a Contact's past Organizations as planned (IDs, in order; none is an empty list). */
function cic_imp_set_past( int $cid, array $org_ids ): void {
	update_post_meta( $cid, 'cic_contact_past_orgs', array_values( array_unique( array_map( 'intval', $org_ids ) ) ) );
}

/** A writer's refusal after the Organization was made: the refusal, with the new ID as data 'created'. */
function cic_imp_made( WP_Error $e, int $id ): WP_Error {
	$data = $e->get_error_data();
	$e->add_data( array_merge( is_array( $data ) ? $data : [], [ 'created' => $id ] ) );
	return $e;
}

/**
 * Writes one planned row ($row from cic_imp_plan(), $in its values to write) through the writers the Relationships
 * page uses, and only the columns in its changes (for an added row, every column with a value). A new Organization's
 * Relationship is saved straight after it is made, before anything that could be refused; a later refusal carries the
 * new ID (cic_imp_made()). A changed address field sends all five, and a changed Organization writes the past
 * Organizations the plan showed ($in['past_ids']) after the save.
 *
 * @return int|WP_Error The record's ID, or the writer's refusal.
 */
function cic_imp_write( string $kind, array $row, array $in, int $by ) {
	$add  = 'added' === $row['status'];
	$cols = array_column( $row['changes'], 'column' );
	$id   = (int) $row['id'];
	if ( 'orgs' === $kind ) {
		if ( $add ) {
			$id = cic_org_create( $in['name'], $in['type'] );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$done = cic_rel_org_save( (int) $id, [ 'relationship' => $in['relationship'] ] );
			if ( is_wp_error( $done ) ) {
				return cic_imp_made( $done, (int) $id );
			}
			$cols = array_diff( $cols, [ 'name', 'type', 'relationship' ] );
		}
		$keys = [
			'name'         => 'name',
			'relationship' => 'relationship',
			'website'      => 'site',
			'location'     => 'loc',
			'domains'      => 'domains',
		];
		$body = [];
		foreach ( array_intersect( $cols, array_keys( $keys ) ) as $column ) {
			$body[ $keys[ $column ] ] = 'domains' === $column ? implode( ', ', $in['domains'] ) : $in[ $column ];
		}
		$done = $body ? cic_rel_org_save( (int) $id, $body ) : true;
		if ( is_wp_error( $done ) ) {
			return $add ? cic_imp_made( $done, (int) $id ) : $done;
		}
		return (int) $id;
	}
	if ( 'contacts' === $kind ) {
		$body = [];
		foreach ( array_diff( $cols, [ 'past_organizations' ] ) as $column ) {
			$body[ 'organization' === $column ? 'org' : $column ] = 'tags' === $column ? implode( ', ', $in['tags'] ) : $in[ $column ];
		}
		$address = [ 'street', 'city', 'region', 'postcode', 'country' ];
		if ( ! $add && array_intersect( $cols, $address ) ) { // a save replaces the whole address, so the unchanged parts go too
			$body += array_intersect_key( cic_imp_values( 'contacts', $id ), array_flip( $address ) );
		}
		if ( $add || $body ) {
			$id = cic_rel_contact_save( $id, $body, $add );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
		}
		if ( isset( $in['past_ids'] ) ) { // a changed Organization: the past Organizations the plan showed
			cic_imp_set_past( (int) $id, $in['past_ids'] );
		} elseif ( in_array( 'past_organizations', $cols, true ) ) {
			cic_imp_set_past( (int) $id, $in['past_organizations'] );
		}
		return (int) $id;
	}
	$about = cic_tp_about( (int) $in['organization'], (int) $in['contact'], false );
	if ( is_wp_error( $about ) ) {
		return $about;
	}
	return cic_tp_add(
		[
			'date'    => $in['date'],
			'kind'    => $in['kind'],
			'summary' => $in['summary'],
		],
		$about,
		$by
	);
}

/**
 * Imports $csv as $kind: plans it again and refuses with 409 when the plan's token isn't $token (something changed
 * since the preview), then writes each added and updated row in file order (cic_imp_write()). A row a writer refuses
 * becomes a problem with the writer's message, unless its Organization was already made: that row stays added, with
 * its new id and the message; the rows already written stay. Logs rel_import once, as $by, with the
 * final counts and $name (the file's name). Returns the plan with each new record's id, the final counts and
 * logged: true.
 *
 * @return array|WP_Error
 */
function cic_imp_apply( string $kind, string $csv, bool $overwrite, string $token, string $name, int $by ) {
	$writes = [];
	$plan   = cic_imp_plan( $kind, $csv, $overwrite, $writes );
	if ( is_wp_error( $plan ) ) {
		return $plan;
	}
	if ( ! hash_equals( $plan['token'], $token ) ) {
		return new WP_Error( 'cic_rel_import_changed', 'Something changed since the preview. Check the new preview, then import.', [ 'status' => 409 ] );
	}
	foreach ( $plan['rows'] as $i => $row ) {
		if ( ! in_array( $row['status'], [ 'added', 'updated' ], true ) ) {
			continue;
		}
		$done = cic_imp_write( $kind, $row, $writes[ $i ], $by );
		if ( is_wp_error( $done ) ) {
			$data = $done->get_error_data();
			$made = is_array( $data ) ? (int) ( $data['created'] ?? 0 ) : 0;
			if ( $made ) { // the Organization was made, so the row stays added, with the refusal of the rest
				$plan['rows'][ $i ]['id'] = $made;
			} else {
				$plan['rows'][ $i ]['status']  = 'problem';
				$plan['rows'][ $i ]['changes'] = [];
			}
			$plan['rows'][ $i ]['problems'][] = cic_imp_error_text( $done );
		} else {
			$plan['rows'][ $i ]['id'] = (int) $done;
		}
	}
	$plan['counts'] = cic_imp_counts( $plan['rows'] );
	$c              = $plan['counts'];
	$file           = sanitize_text_field( $name );
	cic_log( 'rel_import', 0, CIC_IMP_KINDS[ $kind ] . ', ' . ( '' !== $file ? $file : 'a file' ) . ': ' . $c['added'] . ' added, ' . $c['updated'] . ' updated, ' . $c['skipped'] . ' skipped, ' . $c['problems'] . ' with problems' . ( $overwrite ? ', overwriting' : '' ), $by );
	$plan['logged'] = true;
	return $plan;
}
