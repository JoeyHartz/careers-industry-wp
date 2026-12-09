<?php
/**
 * Relationships: importing and exporting Organizations, Contacts, touchpoints, staff tasks and plan template steps as CSV
 * files. Staff-only.
 *
 * An export writes every record of a kind as a row of the kind's columns (cic_imp_columns()), each value in the form an
 * import accepts (cic_imp_values()), so a file exported and imported again changes nothing. An import is planned first
 * (cic_imp_plan(): each row matched, cleaned by the same cleaners as the Relationships page and compared with the
 * record), shown as a preview, then planned again and written (cic_imp_apply()) only when the plan is still the one the
 * preview showed. Imports and exports are logged (rel_import, rel_export: Relationships actions, so the detail is
 * staff-only and out of every privacy export). An import never deletes a record, and an empty cell or a missing column
 * never clears a value; Overwrite replaces values, a Contact's tags, an Organization's domains and past Organizations.
 * An import never makes the next task of a repeating one: it writes tasks with cic_task_update()'s $spawn false. Plan
 * template steps are rows of a template's steps, not records of their own: their id is {template ID}-{step key}, and a
 * template is only ever written through cic_plan_save() with its whole list of steps, so an import never drops one.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The refusal of an import or export route for a kind that isn't one of CIC_IMP_KINDS: 400 with $lead as the message, and fields.kind. */
function cic_imp_bad_kind( string $lead ): WP_Error {
	return cic_bad( $lead, [ 'kind' => 'Choose what the file holds: Organizations, Contacts, Touchpoints, Staff tasks or Plan template steps.' ] );
}

/** An Organization's title for a cell, decoded (WordPress may store & as &amp;): '' for 0, a post that isn't an Organization, or one in the Trash. */
function cic_imp_org_name( int $oid ): string {
	if ( $oid < 1 || 'ci_org' !== get_post_type( $oid ) || in_array( get_post_status( $oid ), [ 'trash', 'auto-draft' ], true ) ) {
		return '';
	}
	return wp_specialchars_decode( cic_ptitle( $oid ), ENT_QUOTES );
}

/** An Event's title for a cell, decoded as cic_imp_org_name() decodes: '' for 0, a post that isn't an Event, or one in the Trash. */
function cic_imp_event_name( int $eid ): string {
	return cic_rel_is( $eid, 'ci_event' ) ? wp_specialchars_decode( cic_ptitle( $eid ), ENT_QUOTES ) : '';
}

/** A Contact as a cell names it: their email, or their name (decoded) when they have none; '' for 0, a post that isn't a Contact, or one in the Trash. */
function cic_imp_contact_cell( int $cid ): string {
	if ( ! $cid || 'trash' === get_post_status( $cid ) ) {
		return '';
	}
	$c = cic_contact_get( $cid );
	return $c ? ( '' !== $c['email'] ? $c['email'] : wp_specialchars_decode( $c['name'], ENT_QUOTES ) ) : '';
}

/**
 * The IDs an export of $kind writes, in ascending order: every Organization cic_orgs_all() returns, every Contact in a
 * status the Relationships page lists (cic_rel_contact_stati(): all but the Trash and auto-drafts), and the published
 * touchpoints, and every staff task (always published). Plan template steps are {template ID}-{step key} strings,
 * templates by name (cic_plan_templates()) and each template's steps in their order. An unknown kind has none.
 */
function cic_imp_ids( string $kind ): array {
	if ( 'steps' === $kind ) {
		$ids = [];
		foreach ( cic_plan_templates() as $t ) {
			foreach ( $t['steps'] as $s ) {
				$ids[] = $t['id'] . '-' . $s['key'];
			}
		}
		return $ids;
	}
	$types = [
		'contacts'    => [ 'ci_contact', cic_rel_contact_stati() ],
		'touchpoints' => [ 'ci_touchpoint', 'publish' ],
		'tasks'       => [ 'ci_task', 'publish' ],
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
 * is gone or in the Trash left out), alumni "yes" for a Contact with a class year. A staff task's owner as their
 * account's email ('' when the account is gone), its status open or done, its repeat as cic_task_repeat_cell() writes
 * it and its Event by title (cic_imp_event_name()). A plan template step ($id {template ID}-{step key}) with its
 * template by name, its offset as a whole number ('' for none), its owner's email ('' for none or a gone account), its
 * checklist joined with "; ", its links as cic_imp_link_cell() writes them and its check as its CIC_PLAN_CHECKS label.
 * [] for an unknown kind or an ID that isn't a record of it.
 *
 * @param int|string $id   A record's ID; for steps, {template ID}-{step key}.
 * @param array|null $tpls For steps, the templates already read (cic_imp_step_lookups()'s, by ID); null reads the one.
 */
function cic_imp_values( string $kind, int|string $id, ?array $tpls = null ): array {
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
		$row = cic_tp_row( $p );
		$v   = [
			'id'           => $id,
			'date'         => $row['date'],
			'kind'         => $row['kindLabel'],
			'summary'      => $row['summary'],
			'organization' => cic_imp_org_name( $row['org'] ),
			'contact'      => cic_imp_contact_cell( $row['contact'] ),
		];
	} elseif ( 'tasks' === $kind ) {
		$p = get_post( $id );
		if ( ! $p || 'ci_task' !== $p->post_type ) {
			return [];
		}
		$meta  = fn( string $k ) => get_post_meta( $id, 'cic_task_' . $k, true );
		$owner = get_userdata( (int) $meta( 'owner' ) );
		$v     = [
			'id'           => $id,
			'title'        => (string) $p->post_title,
			'due'          => (string) $meta( 'due' ),
			'assigned_to'  => $owner ? (string) $owner->user_email : '',
			'status'       => 'done' === $meta( 'status' ) ? 'done' : 'open',
			'repeat'       => cic_task_repeat_cell( (array) $meta( 'repeat' ) ),
			'notes'        => (string) $p->post_content,
			'event'        => cic_imp_event_name( (int) $meta( 'event' ) ),
			'organization' => cic_imp_org_name( (int) $meta( 'org' ) ),
			'contact'      => cic_imp_contact_cell( (int) $meta( 'contact' ) ),
		];
	} elseif ( 'steps' === $kind ) {
		$found = cic_imp_step_find( (string) $id, $tpls );
		if ( ! $found ) {
			return [];
		}
		[ $tpl, $step ] = $found;
		$owner          = (int) ( $step['owner'] ?? 0 ) ? get_userdata( (int) $step['owner'] ) : false;
		$step          += [
			'offset'    => null,
			'notes'     => '',
			'checklist' => [],
			'links'     => [],
			'check'     => '',
		];
		$v              = [
			'id'              => $tpl['id'] . '-' . $step['key'],
			'template'        => wp_specialchars_decode( $tpl['title'], ENT_QUOTES ),
			'title'           => (string) $step['title'],
			'days_from_event' => null === $step['offset'] ? '' : (string) (int) $step['offset'],
			'assigned_to'     => $owner ? (string) $owner->user_email : '',
			'notes'           => (string) $step['notes'],
			'checklist'       => implode( '; ', $step['checklist'] ),
			'links'           => cic_imp_link_cell( (array) $step['links'] ),
			'ticks_when'      => CIC_PLAN_CHECKS[ $step['check'] ] ?? '',
		];
	}
	$out = [];
	foreach ( $columns as $column ) {
		$out[ $column ] = (string) ( $v[ $column ] ?? '' );
	}
	return $v ? $out : [];
}

/**
 * The step an id cell names: [ template (cic_plan_template()), step ] when the cell is {template ID}-{step key} (the key
 * 8 lowercase letters and digits) and that template has that step, else []. $tpls, when given, is template ID =>
 * template, read once by the caller; otherwise the template is read.
 */
function cic_imp_step_find( string $cell, ?array $tpls = null ): array {
	if ( ! preg_match( '/^(\d+)-([a-z0-9]{8})$/', trim( $cell ), $m ) ) {
		return [];
	}
	$tpl = null === $tpls ? cic_plan_template( (int) $m[1] ) : ( $tpls[ (int) $m[1] ] ?? [] );
	foreach ( $tpl['steps'] ?? [] as $step ) {
		if ( ( $step['key'] ?? '' ) === $m[2] ) {
			return [ $tpl, $step ];
		}
	}
	return [];
}

/** A step's links as a cell: each web address, then a space and its label when it has one, joined with "; ". Pure. */
function cic_imp_link_cell( array $links ): string {
	return implode( '; ', array_map( fn( $l ) => trim( (string) ( $l['url'] ?? '' ) . ' ' . (string) ( $l['label'] ?? '' ) ), $links ) );
}

/**
 * Every record of $kind as a CSV file: [ kind, filename ({kind label lowercased, spaces as hyphens}-{Y-m-d}.csv), rows (the number of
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
		'filename' => str_replace( ' ', '-', strtolower( CIC_IMP_KINDS[ $kind ] ) ) . '-' . wp_date( 'Y-m-d' ) . '.csv',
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

/** A record of $kind as a problem names it: Organization, Contact, touchpoint, task or step. */
function cic_imp_noun( string $kind ): string {
	$nouns = [
		'orgs'        => 'Organization',
		'contacts'    => 'Contact',
		'touchpoints' => 'touchpoint',
		'tasks'       => 'task',
		'steps'       => 'step',
	];
	return $nouns[ $kind ] ?? '';
}

/** What makes two touchpoints the same: their date, kind, summary, organization and contact cells, as cic_imp_values() writes them. */
function cic_imp_tp_key( array $v ): string {
	return implode( "\x1F", [ $v['date'] ?? '', $v['kind'] ?? '', $v['summary'] ?? '', $v['organization'] ?? '', $v['contact'] ?? '' ] );
}

/**
 * What makes two staff tasks the same: their title (as a name key), due date, and Event, Organization and Contact cells
 * as cic_imp_values() writes them, the names decoded and as name keys and an email lowercased, so a row typed in another
 * case is the same task.
 */
function cic_imp_task_key( array $v ): string {
	$name    = fn( string $c ): string => cic_imp_name_key( wp_specialchars_decode( $c, ENT_QUOTES ) );
	$contact = (string) ( $v['contact'] ?? '' );
	$email   = cic_contact_email_key( $contact );
	return implode( "\x1F", [ cic_imp_name_key( (string) ( $v['title'] ?? '' ) ), (string) ( $v['due'] ?? '' ), $name( (string) ( $v['event'] ?? '' ) ), $name( (string) ( $v['organization'] ?? '' ) ), '' !== $email ? $email : $name( $contact ) ] );
}

/**
 * What a plan of $kind looks records up in, read once. Organizations (the live ones, from cic_orgs_all()): name by ID,
 * IDs by name key and by domain. For Contacts and touchpoints, Contacts (one query, the Trash included): the ID for each
 * email (the lowest, as cic_contact_by_email() finds it), and for the live ones their cell (email, or name when they
 * have none) and IDs by name key, and by name key among those with no email. For touchpoints, the published ones' IDs
 * and the first ID of each cic_imp_tp_key(). For staff tasks, Events (not in the Trash): title by ID and IDs by name key;
 * the staff (cic_task_staff()) by lowercased email, each [ id, email ]; and every task's ID and the first ID of each
 * cic_imp_task_key(). A file of plan template steps reads only cic_imp_step_lookups().
 */
function cic_imp_lookups( string $kind ): array {
	if ( 'steps' === $kind ) {
		return cic_imp_step_lookups();
	}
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
		'events'   => [
			'name' => [],
			'key'  => [],
		],
		'staff'    => [],
		'tasks'    => [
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
	if ( 'tasks' === $kind ) {
		return cic_imp_task_lookups( $look );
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
 * cic_imp_lookups() for staff tasks: $look (the Organizations and Contacts already read) with the Events, the staff and
 * the tasks added.
 */
function cic_imp_task_lookups( array $look ): array {
	$events = get_posts(
		[
			'post_type'     => 'ci_event',
			'post_status'   => array_values( array_diff( array_keys( get_post_stati() ), [ 'trash', 'auto-draft' ] ) ),
			'numberposts'   => -1,
			'orderby'       => 'ID',
			'order'         => 'ASC',
			'no_found_rows' => true,
		]
	);
	foreach ( $events as $p ) {
		$eid                            = (int) $p->ID;
		$look['events']['name'][ $eid ] = wp_specialchars_decode( (string) $p->post_title, ENT_QUOTES );
		$look['events']['key'][ cic_imp_name_key( $look['events']['name'][ $eid ] ) ][] = $eid;
	}
	$look['staff'] = cic_imp_staff();
	$tasks         = get_posts(
		[
			'post_type'     => 'ci_task',
			'post_status'   => 'publish',
			'numberposts'   => -1,
			'orderby'       => 'ID',
			'order'         => 'ASC',
			'no_found_rows' => true,
		]
	);
	foreach ( $tasks as $p ) {
		$tid                          = (int) $p->ID;
		$look['tasks']['ids'][ $tid ] = true;
		$key                          = cic_imp_task_key(
			[
				'title'        => (string) $p->post_title,
				'due'          => (string) get_post_meta( $tid, 'cic_task_due', true ),
				'event'        => $look['events']['name'][ (int) get_post_meta( $tid, 'cic_task_event', true ) ] ?? '',
				'organization' => $look['orgs']['name'][ (int) get_post_meta( $tid, 'cic_task_org', true ) ] ?? '',
				'contact'      => $look['contacts']['cell'][ (int) get_post_meta( $tid, 'cic_task_contact', true ) ] ?? '',
			]
		);
		if ( ! isset( $look['tasks']['same'][ $key ] ) ) {
			$look['tasks']['same'][ $key ] = $tid;
		}
	}
	return $look;
}

/** The staff (cic_task_staff()) with an email, by lowercased email: each [ id, email ]. */
function cic_imp_staff(): array {
	$staff = [];
	foreach ( cic_task_staff() as $s ) {
		$u = get_userdata( (int) $s['id'] );
		if ( $u && '' !== (string) $u->user_email ) {
			$staff[ strtolower( (string) $u->user_email ) ] = [
				'id'    => (int) $u->ID,
				'email' => (string) $u->user_email,
			];
		}
	}
	return $staff;
}

/**
 * cic_imp_lookups() for plan template steps: the staff (cic_imp_staff()) and the templates (cic_plan_templates()), each
 * by ID under tpls.all and their IDs by name key (decoded) under tpls.key.
 */
function cic_imp_step_lookups(): array {
	$look = [
		'staff' => cic_imp_staff(),
		'tpls'  => [
			'all' => [],
			'key' => [],
		],
	];
	foreach ( cic_plan_templates() as $t ) {
		$look['tpls']['all'][ (int) $t['id'] ] = $t;
		$look['tpls']['key'][ cic_imp_name_key( wp_specialchars_decode( $t['title'], ENT_QUOTES ) ) ][] = (int) $t['id'];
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
 * The Organizations among $ids (a record's own, as stored) that a name cell names: those that are live (cic_imp_org_name())
 * and whose name has the cell's name key, decoded as cic_imp_find() decodes it. Lets a row keep an Organization another
 * one shares a name with, since the name is already the record's.
 */
function cic_imp_own( string $cell, array $ids ): array {
	$key = cic_imp_name_key( wp_specialchars_decode( $cell, ENT_QUOTES ) );
	$own = [];
	foreach ( array_map( 'intval', $ids ) as $oid ) {
		$name = cic_imp_org_name( $oid );
		if ( '' !== $name && cic_imp_name_key( $name ) === $key ) {
			$own[] = $oid;
		}
	}
	return array_values( array_unique( $own ) );
}

/**
 * The record an id cell names: [ ID, '' ] for a live record of $kind (the right type, not in the Trash and not an
 * auto-draft; for touchpoints, a published one; for tasks, any task), [ 0, '' ] for an empty cell, and [ 0, the problem ]
 * for anything else.
 */
function cic_imp_by_id( string $kind, string $cell, array $look ): array {
	$cell = trim( $cell );
	if ( '' === $cell ) {
		return [ 0, '' ];
	}
	$id = ctype_digit( $cell ) ? (int) $cell : 0;
	if ( 'touchpoints' === $kind ) {
		$ok = isset( $look['tps']['ids'][ $id ] );
	} elseif ( 'tasks' === $kind ) {
		$ok = isset( $look['tasks']['ids'][ $id ] );
	} else {
		$ok = cic_rel_is( $id, 'orgs' === $kind ? 'ci_org' : 'ci_contact' );
	}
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
	$written  = sanitize_text_field( $in['name'] ?? '' ); // written; WordPress may hold < and & as entities
	$name     = wp_specialchars_decode( $written, ENT_QUOTES ); // compared and matched, as cic_imp_values() reads names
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
		'name'         => $written,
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
 * changed, only kept. cic_contact_validate() judges the email and Organization only when they would be written. An
 * organization or past Organization the matched Contact already has keeps it by name (cic_imp_own()), even when another
 * Organization shares the name; the name is compared decoded and written as sanitize_text_field() leaves it, and each tag
 * as WordPress stores a term name (sanitize_term_field()).
 */
function cic_imp_plan_contact( array $in, bool $overwrite, array $look ): array {
	$problems   = [];
	$written    = sanitize_text_field( $in['name'] ?? '' ); // written; WordPress may hold < and & as entities
	$name       = wp_specialchars_decode( $written, ENT_QUOTES ); // compared and matched, as cic_imp_values() reads names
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
	// a name the record already has is its own Organization, even one another Organization shares; any other is looked up
	$stored = $id ? cic_contact_get( $id ) : [];
	$org    = 0;
	if ( '' !== trim( $in['organization'] ?? '' ) ) {
		$own = $stored ? cic_imp_own( trim( $in['organization'] ), [ (int) $stored['org'] ] ) : [];
		if ( $own ) {
			$org = $own[0];
		} else {
			[ $org, $bad ] = cic_imp_find( trim( $in['organization'] ), $look['orgs']['key'], 'Organization' );
			if ( '' !== $bad ) {
				$problems[] = $bad;
			}
		}
	}
	$past = [];
	foreach ( cic_imp_list( $in['past_organizations'] ?? '', false ) as $cell ) {
		$own = $stored ? cic_imp_own( $cell, $stored['past_orgs'] ) : [];
		if ( ! $own ) {
			[ $oid, $bad ] = cic_imp_find( $cell, $look['orgs']['key'], 'Organization' );
			if ( '' !== $bad ) {
				$problems[] = $bad;
				continue;
			}
			$own = [ $oid ];
		}
		$past = array_values( array_unique( array_merge( $past, $own ) ) );
	}
	// each tag as WordPress stores a term name (its pre_term_name filters, which since 7.2 also complete a bare &amp into
	// &amp;), so a tag is compared with what was saved and an unchanged file changes nothing
	$tags = array_values( array_unique( array_filter( array_map( fn( $t ) => wp_unslash( sanitize_term_field( 'name', sanitize_text_field( $t ), 0, 'ci_contact_tag', 'db' ) ), cic_imp_list( $in['tags'] ?? '', true ) ), 'strlen' ) ) );

	$address = (array) ( $fields['address'] ?? [] );
	$write   = [
		'name'               => $written,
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
	$incoming['name']               = $name;
	$incoming['organization']       = $org ? ( $look['orgs']['name'][ $org ] ?? cic_imp_org_name( $org ) ) : '';
	$incoming['past_organizations'] = implode( '; ', array_map( fn( $oid ) => $look['orgs']['name'][ $oid ] ?? cic_imp_org_name( $oid ), $past ) );
	$incoming['tags']               = implode( '; ', array_map( fn( $t ) => wp_specialchars_decode( $t, ENT_QUOTES ), $tags ) );

	[ $changes, $kept ] = cic_imp_merge( $current, $incoming, $overwrite, cic_imp_lists( 'contacts' ) );
	foreach ( array_keys( $changes ) as $column ) {
		if ( in_array( 'organization' === $column ? 'org' : $column, $locked, true ) ) { // the account owns it
			unset( $changes[ $column ] );
			$kept[] = $column;
		}
	}
	if ( isset( $changes['organization'] ) ) {
		// the save moves the old Organization into the past ones (cic_contact_past()); the row's list is merged with that
		$c       = $stored;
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
 * Organization or a Contact. The Organization is named by its name and the Contact by email, or by name when it has no
 * email, and nothing is filled in from the Contact. A row matches by id, or by being the same as a published touchpoint
 * (cic_imp_tp_key(), tried with each record a shared name names); a matched touchpoint is never changed: what differs is
 * kept, and only a cell that is there and wrong is a problem. On a row matched by id, a name the touchpoint already has
 * is its own Organization or Contact, even when another record shares it.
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

	// On a row matched by id, a name the touchpoint already has is its own Organization or Contact, even one another
	// record shares; any other name is looked up, and must name one record (a Contact by name: one with no email).
	$current      = $id ? cic_imp_values( 'touchpoints', $id ) : [];
	$stored       = $id ? cic_tp_row( get_post( $id ) ) : [];
	$is_own       = fn( string $cell, string $have ): bool => '' !== $have && cic_imp_name_key( wp_specialchars_decode( $cell, ENT_QUOTES ) ) === cic_imp_name_key( $have );
	$by_name      = fn( string $cell, array $by_key ): array => $by_key[ cic_imp_name_key( wp_specialchars_decode( $cell, ENT_QUOTES ) ) ] ?? [];
	$orgs         = []; // the records a cell could name: one, or several when they share the name
	$contacts     = [];
	$shared       = []; // the problems of a shared name, which a row the same as a published touchpoint doesn't have
	$org_cell     = trim( $in['organization'] ?? '' );
	$contact_cell = trim( $in['contact'] ?? '' );
	if ( '' !== $org_cell ) {
		if ( $stored && $is_own( $org_cell, $current['organization'] ) ) {
			$orgs = [ (int) $stored['org'] ];
		} else {
			$orgs      = $by_name( $org_cell, $look['orgs']['key'] );
			[ , $bad ] = cic_imp_find( $org_cell, $look['orgs']['key'], 'Organization' );
			if ( count( $orgs ) > 1 ) {
				$shared[] = $bad;
			} elseif ( '' !== $bad ) {
				$problems[] = $bad;
			}
		}
	}
	if ( '' !== $contact_cell ) {
		$email = cic_contact_email_key( $contact_cell );
		if ( '' !== $email ) {
			$cid      = (int) ( $look['contacts']['email'][ $email ] ?? 0 );
			$contacts = isset( $look['contacts']['cell'][ $cid ] ) ? [ $cid ] : [];
			if ( ! $contacts ) {
				$problems[] = 'No Contact with the email ' . $contact_cell . ' here. Import it first, or fix the email.';
			}
		} elseif ( $stored && $is_own( $contact_cell, $current['contact'] ) ) {
			$contacts = [ (int) $stored['contact'] ];
		} else {
			$contacts  = $by_name( $contact_cell, $look['contacts']['no_email'] );
			[ , $bad ] = cic_imp_find( $contact_cell, $look['contacts']['no_email'], 'Contact' );
			if ( ! $contacts && $by_name( $contact_cell, $look['contacts']['key'] ) ) {
				$bad = '"' . $contact_cell . '" has an email here. Use their email to name them.';
			}
			if ( count( $contacts ) > 1 ) {
				$shared[] = $bad;
			} elseif ( '' !== $bad ) {
				$problems[] = $bad;
			}
		}
	} elseif ( '' === $org_cell && ! $id ) {
		$problems[] = 'Choose an Organization or a Contact for this.';
	}

	$org      = 1 === count( $orgs ) ? (int) $orgs[0] : 0;
	$contact  = 1 === count( $contacts ) ? (int) $contacts[0] : 0;
	$cells    = fn( int $o, int $c ): array => [
		'organization' => $o ? ( $look['orgs']['name'][ $o ] ?? cic_imp_org_name( $o ) ) : '',
		'contact'      => $c ? ( $look['contacts']['cell'][ $c ] ?? '' ) : '',
	];
	$incoming = [
		'date'    => $fields['date'],
		'kind'    => CIC_TP_KINDS[ $fields['kind'] ] ?? '',
		'summary' => $fields['summary'],
	];
	$key      = cic_imp_tp_key( array_merge( $incoming, $cells( $org, $contact ) ) );
	if ( '' !== $miss ) {
		$problems[] = $miss;
	} elseif ( ! $id && ! $problems ) { // the same as a published touchpoint, with any of the records a shared name names
		foreach ( $orgs ? $orgs : [ 0 ] as $o ) {
			foreach ( $contacts ? $contacts : [ 0 ] as $c ) {
				$try = cic_imp_tp_key( array_merge( $incoming, $cells( (int) $o, (int) $c ) ) );
				if ( ! $id && isset( $look['tps']['same'][ $try ] ) ) {
					$id      = (int) $look['tps']['same'][ $try ];
					$matched = 'same';
					$org     = (int) $o;
					$contact = (int) $c;
					$key     = $try;
					$shared  = [];
				}
			}
		}
		$current = $id ? cic_imp_values( 'touchpoints', $id ) : [];
	}
	$problems           = array_merge( $problems, $shared );
	$incoming           = array_merge( $incoming, $cells( $org, $contact ) );
	$write              = [
		'date'         => $fields['date'],
		'kind'         => $fields['kind'],
		'summary'      => $fields['summary'],
		'organization' => $org,
		'contact'      => $contact,
	];
	[ $changes, $kept ] = cic_imp_merge( $current, $incoming, false, [] );
	if ( $id ) { // touchpoints are only ever added
		$kept    = array_merge( array_keys( $changes ), $kept );
		$changes = [];
	}
	$shown = $current ? $current : $incoming;
	return [ $id, trim( $shown['date'] . ' · ' . $shown['kind'], ' ·' ), $matched, $changes, $kept, $problems, $write, $id ? [] : [ 'same:' . $key ] ];
}

/**
 * One staff task row planned, in cic_imp_plan_org()'s shape. Cleaned by cic_task_clean() (the title, due date, notes and
 * repeat; the repeat judged against the row's due date, else the task's), with the repeat read by
 * cic_task_repeat_parse() and the status open or done. A row matches by id, or by being the same as a task
 * (cic_imp_task_key(): title, due date, Event, Organization and Contact). On a match assigned_to, status, repeat and
 * notes fill or overwrite; a row matched by id fills or overwrites the title, due date, Event, Organization and Contact
 * too, while on a row matched as the same task they made the match, so they are left out. A cell naming what the task
 * already has (its owner's email, its Event, Organization or Contact) keeps it without a lookup, so a former staff member
 * or a shared name round-trips; any other is looked up: assigned_to among the staff, the Event and Organization by exact
 * name, the Contact by email or, with none, by name among those with no email. An empty cell changes nothing, and
 * "none" takes a repeat off. A change of Event on a plan step (cic_task_tpl) is a problem, "This step belongs to a plan,
 * so it stays with its Event or Expo.", as cic_task_update() would refuse it.
 */
function cic_imp_plan_task( array $in, bool $overwrite, array $look ): array {
	$problems      = [];
	$cell          = fn( string $column ): string => trim( (string) ( $in[ $column ] ?? '' ) );
	[ $id, $miss ] = cic_imp_by_id( 'tasks', $in['id'] ?? '', $look );
	$matched       = $id ? 'id' : '';
	$current       = $id ? cic_imp_values( 'tasks', $id ) : [];

	$repeat = null; // null: the cell is empty, so the repeat doesn't change
	if ( '' !== $cell( 'repeat' ) ) {
		$repeat = cic_task_repeat_parse( $cell( 'repeat' ) );
		if ( null === $repeat ) {
			$problems[] = 'repeat: use every 2 weeks, every month, or none.';
		}
	}
	$status = '';
	if ( '' !== $cell( 'status' ) ) {
		$status = cic_imp_choice(
			$cell( 'status' ),
			[
				'open' => 'open',
				'done' => 'done',
			]
		);
		if ( '' === $status ) {
			$problems[] = 'status: use open or done.';
		}
	}
	$due_cell = cic_imp_date( $cell( 'due' ) );
	$clean    = [
		'title' => $in['title'] ?? '',
		'due'   => $due_cell,
		'notes' => $in['notes'] ?? '',
	];
	if ( $repeat ) {
		$clean += [
			'repeat_unit'  => $repeat['unit'],
			'repeat_every' => (string) $repeat['every'],
			'repeat_from'  => $repeat['from'],
		];
	}
	[ $fields ] = cic_task_clean( $clean, true );

	// the same as a task: what the row's cells say, before any name is looked up
	$key = cic_imp_task_key(
		[
			'title'        => $fields['title'],
			'due'          => $fields['due'],
			'event'        => $cell( 'event' ),
			'organization' => $cell( 'organization' ),
			'contact'      => $cell( 'contact' ),
		]
	);
	if ( '' !== $miss ) {
		$problems[] = $miss;
	} elseif ( ! $id && '' !== $fields['title'] && isset( $look['tasks']['same'][ $key ] ) ) {
		$id      = (int) $look['tasks']['same'][ $key ];
		$matched = 'same';
		$current = cic_imp_values( 'tasks', $id );
	}

	// cleaned again with the task's due date when the row has none, so a repeat is judged against the due date it will
	// have, and kept from that run (the first one drops a repeat with no due date)
	if ( '' === $due_cell && '' !== ( $current['due'] ?? '' ) ) {
		$clean['due'] = $current['due'];
	}
	[ $judged, $errors ] = cic_task_clean( $clean, true );
	$fields['repeat']    = $judged['repeat'];
	if ( $id ) { // an empty cell changes nothing on a match, but a new task needs a title
		unset( $errors['title'] );
	}
	$problems = array_merge( $problems, array_values( $errors ) );

	// what the task is about, and who does it: a cell naming what the task already has keeps it
	$same_as = fn( string $column, string $a ): bool => '' !== ( $current[ $column ] ?? '' ) && cic_imp_task_key( [ $column => $a ] ) === cic_imp_task_key( [ $column => $current[ $column ] ] );
	$stored  = fn( string $k ): int => $id ? (int) get_post_meta( $id, 'cic_task_' . $k, true ) : 0;
	$ids     = [
		'event'   => 0,
		'org'     => 0,
		'contact' => 0,
	];
	if ( '' !== $cell( 'event' ) ) {
		if ( $same_as( 'event', $cell( 'event' ) ) ) {
			$ids['event'] = $stored( 'event' );
		} else {
			[ $ids['event'], $bad ] = cic_imp_find( $cell( 'event' ), $look['events']['key'], 'Event' );
			if ( '' !== $bad ) {
				$problems[] = str_replace( ' Import it first, or fix the name.', ' Use its exact title.', $bad ); // Events aren't imported
			}
		}
	}
	if ( '' !== $cell( 'organization' ) ) {
		if ( $same_as( 'organization', $cell( 'organization' ) ) ) {
			$ids['org'] = $stored( 'org' );
		} else {
			[ $ids['org'], $bad ] = cic_imp_find( $cell( 'organization' ), $look['orgs']['key'], 'Organization' );
			if ( '' !== $bad ) {
				$problems[] = $bad;
			}
		}
	}
	$contact_cell = $cell( 'contact' );
	if ( '' !== $contact_cell ) {
		$email = cic_contact_email_key( $contact_cell );
		if ( $same_as( 'contact', $contact_cell ) ) {
			$ids['contact'] = $stored( 'contact' );
		} elseif ( '' !== $email ) {
			$cid            = (int) ( $look['contacts']['email'][ $email ] ?? 0 );
			$ids['contact'] = isset( $look['contacts']['cell'][ $cid ] ) ? $cid : 0;
			if ( ! $ids['contact'] ) {
				$problems[] = 'No Contact with the email ' . $contact_cell . ' here. Import it first, or fix the email.';
			}
		} else {
			[ $ids['contact'], $bad ] = cic_imp_find( $contact_cell, $look['contacts']['no_email'], 'Contact' );
			if ( ! $ids['contact'] && ( $look['contacts']['key'][ cic_imp_name_key( wp_specialchars_decode( $contact_cell, ENT_QUOTES ) ) ] ?? [] ) ) {
				$bad = '"' . $contact_cell . '" has an email here. Use their email to name them.';
			}
			if ( '' !== $bad ) {
				$problems[] = $bad;
			}
		}
	}
	$owner       = 0; // 0: the importer, for a new task
	$owner_email = '';
	$owner_cell  = $cell( 'assigned_to' );
	if ( '' !== $owner_cell ) {
		if ( '' !== ( $current['assigned_to'] ?? '' ) && strtolower( $owner_cell ) === strtolower( $current['assigned_to'] ) ) {
			$owner       = $stored( 'owner' );
			$owner_email = $current['assigned_to'];
		} elseif ( isset( $look['staff'][ strtolower( $owner_cell ) ] ) ) {
			$owner       = $look['staff'][ strtolower( $owner_cell ) ]['id'];
			$owner_email = $look['staff'][ strtolower( $owner_cell ) ]['email'];
		} else {
			$problems[] = 'assigned_to: ' . $owner_cell . ' isn\'t a staff account with Manage relationships.';
		}
	}

	$repeat_cell = '';
	if ( [] === $repeat ) {
		$repeat_cell = 'none';
	} elseif ( $repeat && $fields['repeat'] ) {
		$repeat_cell = cic_task_repeat_cell( $fields['repeat'] );
	}
	$incoming = [
		'title'        => $fields['title'],
		'due'          => $fields['due'],
		'assigned_to'  => $owner_email,
		'status'       => $status,
		'repeat'       => $repeat_cell,
		'notes'        => $fields['notes'],
		'event'        => $ids['event'] ? ( $current && $ids['event'] === $stored( 'event' ) ? $current['event'] : ( $look['events']['name'][ $ids['event'] ] ?? '' ) ) : '',
		'organization' => $ids['org'] ? ( $current && $ids['org'] === $stored( 'org' ) ? $current['organization'] : ( $look['orgs']['name'][ $ids['org'] ] ?? '' ) ) : '',
		'contact'      => $ids['contact'] ? ( $look['contacts']['cell'][ $ids['contact'] ] ?? '' ) : '',
	];
	if ( 'same' === $matched ) { // they made the match
		$incoming = array_diff_key( $incoming, array_flip( [ 'title', 'due', 'event', 'organization', 'contact' ] ) );
	}
	$compare = $current;
	if ( 'none' === $repeat_cell && '' === ( $compare['repeat'] ?? '' ) ) { // none on a task that doesn't repeat changes nothing
		$compare['repeat'] = 'none';
	}
	[ $changes, $kept ] = cic_imp_merge( $compare, $incoming, $overwrite, [] );
	if ( $id && isset( $changes['event'] ) && (int) get_post_meta( $id, 'cic_task_tpl', true ) ) {
		$problems[] = 'This step belongs to a plan, so it stays with its Event or Expo.';
	}

	$write = [
		'title'   => $fields['title'],
		'due'     => $fields['due'],
		'notes'   => $fields['notes'],
		'owner'   => $owner,
		'status'  => $status,
		'repeat'  => $repeat ? $fields['repeat'] : [],
		'event'   => $ids['event'],
		'org'     => $ids['org'],
		'contact' => $ids['contact'],
	];
	return [ $id, $current ? $current['title'] : $fields['title'], $matched, $changes, $kept, $problems, $write, $id ? [] : [ 'same:' . $key ] ];
}

/**
 * One plan template step row planned, in cic_imp_plan_org()'s shape, its id {template ID}-{step key} ('' for a new step).
 * A row matches by id (cic_imp_step_find()); its template cell, when given, must name that step's template. Otherwise
 * the template cell finds the template by name (cic_plan_clean_title(), then name key), and the title finds the first
 * step of it with the same name key that no earlier row claimed ($claimed, cic_imp_plan()'s); a title that matches none,
 * or a template no one has, adds a step (a new template is made by the first row that names it). The title, notes,
 * checklist (items between semicolons) and links (between semicolons, each the web address, then a space and a label)
 * are cleaned by cic_plan_clean_steps(); the offset is read by cic_imp_offset_cell(), the check by cic_imp_choice() among
 * CIC_PLAN_CHECKS, and assigned_to looked up among the staff (a cell naming the step's own owner keeps them). On a match
 * each field fills or overwrites through cic_imp_merge(); on a row matched by title the title made the match, so it is
 * left out. An empty cell changes nothing. A new step needs a template and a title, and its template room for it: at
 * most 100 steps, counting those earlier rows add ($look['tpls']['adds'], which cic_imp_plan() keeps by the write's slot).
 * The row's name is "{template} › {step}", either left out when empty.
 */
function cic_imp_plan_step( array $in, bool $overwrite, array $look, array $claimed ): array {
	$problems = [];
	$cell     = fn( string $column ): string => trim( (string) ( $in[ $column ] ?? '' ) );
	$name_of  = fn( array $t ): string => wp_specialchars_decode( (string) $t['title'], ENT_QUOTES );
	$tpls     = $look['tpls']['all'];
	$id       = '';
	$matched  = '';
	$tpl      = [];
	$step     = [];

	[ $tpl_name ] = cic_plan_clean_title( $cell( 'template' ) );
	$tpl_key      = cic_imp_name_key( wp_specialchars_decode( $tpl_name, ENT_QUOTES ) );
	if ( '' !== $cell( 'id' ) ) {
		$found = cic_imp_step_find( $cell( 'id' ), $tpls );
		if ( ! $found ) {
			$problems[] = 'No step has id ' . $cell( 'id' ) . ' here. Leave id empty to add it.';
		} else {
			[ $tpl, $step ] = $found;
			$id             = $tpl['id'] . '-' . $step['key'];
			$matched        = 'id';
			if ( '' !== $tpl_name && cic_imp_name_key( $name_of( $tpl ) ) !== $tpl_key ) {
				$problems[] = 'template: this step is in "' . $name_of( $tpl ) . '". A step can\'t move to another template.';
			}
		}
	} elseif ( '' === $tpl_name ) {
		$problems[] = 'template: name the template the step is in.';
	} else {
		$ids = $look['tpls']['key'][ $tpl_key ] ?? [];
		if ( count( $ids ) > 1 ) {
			$problems[] = '"' . $tpl_name . '" matches ' . count( $ids ) . ' templates. Use one that\'s unique.';
		} elseif ( $ids ) {
			$tpl = $tpls[ $ids[0] ];
		}
	}

	$links = [];
	foreach ( explode( ';', $cell( 'links' ) ) as $part ) {
		$part = preg_split( '/\s+/', trim( $part ), 2 );
		if ( '' !== $part[0] ) {
			$links[] = [
				'url'   => $part[0],
				'label' => $part[1] ?? '',
			];
		}
	}
	[ $cleaned ] = cic_plan_clean_steps(
		[
			[
				'title'     => $in['title'] ?? '',
				'notes'     => $in['notes'] ?? '',
				'checklist' => explode( ';', $cell( 'checklist' ) ),
				'links'     => $links,
			],
		]
	);
	$clean       = $cleaned[0];
	if ( '' !== cic_task_clean_links( $links )[1] ) {
		$problems[] = 'links: use web addresses that start with http:// or https://.';
	}

	// the same step by title: the first of the template's steps with this title that no earlier row is about
	if ( ! $id && $tpl && '' !== $clean['title'] ) {
		foreach ( $tpl['steps'] as $s ) {
			$try = $tpl['id'] . '-' . $s['key'];
			if ( cic_imp_name_key( (string) $s['title'] ) === cic_imp_name_key( $clean['title'] ) && ! isset( $claimed[ 'id:' . $try ] ) ) {
				$id      = $try;
				$step    = $s;
				$matched = 'name';
				break;
			}
		}
	}
	if ( ! $id && '' === $clean['title'] && '' === $cell( 'id' ) ) {
		$problems[] = 'Give the step a title.';
	}
	$current = $id ? cic_imp_values( 'steps', $id, $tpls ) : [];
	// a template has at most 100 steps (cic_plan_clean_steps()): the ones it has, and those earlier rows add
	$slot = $tpl ? 'id:' . $tpl['id'] : 'name:' . $tpl_key;
	if ( ! $id && ( $tpl || '' !== $tpl_name ) && count( $tpl['steps'] ?? [] ) + ( $look['tpls']['adds'][ $slot ] ?? 0 ) >= 100 ) {
		$problems[] = 'A template can have at most 100 steps.';
	}

	[ $offset, $bad ] = cic_imp_offset_cell( $cell( 'days_from_event' ) );
	if ( '' !== $bad ) {
		$problems[] = $bad;
	}
	$check = '';
	if ( '' !== $cell( 'ticks_when' ) ) {
		$check = cic_imp_choice( $cell( 'ticks_when' ), CIC_PLAN_CHECKS );
		if ( '' === $check ) {
			$labels     = array_values( CIC_PLAN_CHECKS );
			$problems[] = 'ticks_when: use ' . implode( ', ', array_slice( $labels, 0, -1 ) ) . ' or ' . $labels[ count( $labels ) - 1 ] . ', or leave it empty.';
		}
	}
	$owner       = 0; // 0: whoever starts the plan
	$owner_email = '';
	$owner_cell  = $cell( 'assigned_to' );
	if ( '' !== $owner_cell ) {
		if ( '' !== ( $current['assigned_to'] ?? '' ) && strtolower( $owner_cell ) === strtolower( $current['assigned_to'] ) ) {
			$owner       = (int) $step['owner'];
			$owner_email = $current['assigned_to'];
		} elseif ( isset( $look['staff'][ strtolower( $owner_cell ) ] ) ) {
			$owner       = $look['staff'][ strtolower( $owner_cell ) ]['id'];
			$owner_email = $look['staff'][ strtolower( $owner_cell ) ]['email'];
		} else {
			$problems[] = 'assigned_to: ' . $owner_cell . ' isn\'t a staff account with Manage relationships.';
		}
	}

	$incoming = [
		'title'           => $clean['title'],
		'days_from_event' => null === $offset ? '' : (string) $offset,
		'assigned_to'     => $owner_email,
		'notes'           => $clean['notes'],
		'checklist'       => implode( '; ', $clean['checklist'] ),
		'links'           => cic_imp_link_cell( $clean['links'] ),
		'ticks_when'      => CIC_PLAN_CHECKS[ $check ] ?? '',
	];
	if ( 'name' === $matched ) { // the title made the match
		unset( $incoming['title'] );
	}
	[ $changes, $kept ] = cic_imp_merge( $current, $incoming, $overwrite, [] );

	$write = [
		'tpl'       => $tpl ? (int) $tpl['id'] : 0,
		'template'  => $tpl_name,
		'key'       => (string) ( $step['key'] ?? '' ),
		'title'     => $clean['title'],
		'offset'    => $offset,
		'owner'     => $owner,
		'notes'     => $clean['notes'],
		'checklist' => $clean['checklist'],
		'links'     => $clean['links'],
		'check'     => $check,
		'slot'      => $slot,
	];
	$name  = implode( ' › ', array_filter( [ $tpl ? $name_of( $tpl ) : $tpl_name, $current ? $current['title'] : $clean['title'] ], 'strlen' ) );
	return [ $id, $name, $matched, $changes, $kept, $problems, $write, [] ];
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
		} elseif ( 'touchpoints' === $kind ) {
			$planned = cic_imp_plan_tp( $in, $look );
		} elseif ( 'tasks' === $kind ) {
			$planned = cic_imp_plan_task( $in, $overwrite, $look );
		} elseif ( 'steps' === $kind ) {
			$planned = cic_imp_plan_step( $in, $overwrite, $look, $claimed );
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
		if ( 'steps' === $kind && 'added' === $status ) { // the steps a template gets, for the 100-step limit
			$look['tpls']['adds'][ $write['slot'] ] = ( $look['tpls']['adds'][ $write['slot'] ] ?? 0 ) + 1;
		}
		$list = [];
		foreach ( $changes as $column => $change ) {
			$list[] = [ 'column' => (string) $column ] + $change;
		}
		$rows[]   = [
			'row'      => (int) $number,
			'status'   => $status,
			'id'       => 'steps' === $kind ? (string) $id : (int) $id,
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
 * Organizations the plan showed ($in['past_ids']) after the save. A staff task is added with cic_task_add() (assigned to
 * the row's staff member, else $by), then finished when its row says done; a changed one goes through cic_task_update().
 * Both pass $spawn false, so an import never makes the next task of a repeating one. A plan template step goes to
 * cic_imp_write_step().
 *
 * @return int|string|WP_Error The record's ID ({template ID}-{step key} for a step), or the writer's refusal.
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
	if ( 'tasks' === $kind ) {
		return cic_imp_write_task( $row, $in, $by );
	}
	if ( 'steps' === $kind ) {
		return cic_imp_write_step( $row, $in, $by );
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
 * cic_imp_write() for a staff task row. An added row: cic_task_add() with the row's title, due date, notes, repeat and
 * owner (none: $by), about its Event, Organization and Contact; then, for a row marked done, cic_task_update( …, [
 * status done ], $by, false ), whose refusal keeps the new ID (cic_imp_made()). An updated row: cic_task_update() with
 * only the changed columns, $spawn false. A repeat of none is sent as an empty repeat_unit, which takes the repeat off.
 *
 * @return int|WP_Error The task's ID, or the writer's refusal.
 */
function cic_imp_write_task( array $row, array $in, int $by ) {
	$repeat = fn( array $r ): array => [
		'repeat_unit'  => (string) ( $r['unit'] ?? '' ),
		'repeat_every' => (string) ( $r['every'] ?? '1' ),
		'repeat_from'  => (string) ( $r['from'] ?? 'due' ),
	];
	if ( 'added' === $row['status'] ) {
		$body = [
			'title' => $in['title'],
			'due'   => $in['due'],
			'notes' => $in['notes'],
		] + $repeat( (array) $in['repeat'] );
		if ( $in['owner'] ) {
			$body['owner'] = $in['owner'];
		}
		$id = cic_task_add(
			$body,
			[
				'event'   => $in['event'],
				'org'     => $in['org'],
				'contact' => $in['contact'],
			],
			$by
		);
		if ( is_wp_error( $id ) || 'done' !== $in['status'] ) {
			return $id;
		}
		$done = cic_task_update( (int) $id, [ 'status' => 'done' ], $by, false );
		return is_wp_error( $done ) ? cic_imp_made( $done, (int) $id ) : (int) $id;
	}
	$keys = [
		'title'        => 'title',
		'due'          => 'due',
		'notes'        => 'notes',
		'assigned_to'  => 'owner',
		'status'       => 'status',
		'event'        => 'event',
		'organization' => 'org',
		'contact'      => 'contact',
	];
	$body = [];
	foreach ( array_column( $row['changes'], 'column' ) as $column ) {
		if ( 'repeat' === $column ) {
			$body += $repeat( (array) $in['repeat'] );
		} elseif ( isset( $keys[ $column ] ) ) {
			$body[ $keys[ $column ] ] = $in[ $keys[ $column ] ];
		}
	}
	$done = cic_task_update( (int) $row['id'], $body, $by, false );
	return is_wp_error( $done ) ? $done : (int) $row['id'];
}

/**
 * cic_imp_write() for a plan template step row, always through cic_plan_save() with the template's whole list of steps
 * (each keeping its key), so no step is dropped. An added row is appended to its template: the one the plan found, else
 * the one an earlier row of the file made under the same name (name key), else a new template of that name made with
 * this step. An updated row changes only the fields in its changes on the step with its key; a step no longer there is
 * cic_rel_missing().
 *
 * @return string|WP_Error The step's ID ({template ID}-{step key}), or cic_plan_save()'s refusal.
 */
function cic_imp_write_step( array $row, array $in, int $by ) {
	$tpl = $in['tpl'] ? cic_plan_template( (int) $in['tpl'] ) : [];
	if ( ! $tpl && ! $in['tpl'] ) { // a template no one had when the file was planned: an earlier row may have made it
		$key = cic_imp_name_key( wp_specialchars_decode( $in['template'], ENT_QUOTES ) );
		foreach ( cic_plan_templates() as $t ) {
			if ( cic_imp_name_key( wp_specialchars_decode( $t['title'], ENT_QUOTES ) ) === $key ) {
				$tpl = $t;
				break;
			}
		}
	}
	$new  = [
		'title'     => $in['title'],
		'offset'    => $in['offset'],
		'owner'     => $in['owner'],
		'notes'     => $in['notes'],
		'checklist' => $in['checklist'],
		'links'     => $in['links'],
		'check'     => $in['check'],
	];
	$last = function ( int $id ): string {
		$steps = cic_plan_template( $id )['steps'] ?? [];
		return $id . '-' . (string) ( end( $steps )['key'] ?? '' );
	};
	if ( 'added' === $row['status'] && ! $tpl ) {
		if ( $in['tpl'] ) {
			return cic_rel_missing();
		}
		$made = cic_plan_save(
			0,
			[
				'title' => $in['template'],
				'steps' => [ $new ],
			],
			$by
		);
		return is_wp_error( $made ) ? $made : $last( (int) $made );
	}
	if ( ! $tpl ) {
		return cic_rel_missing();
	}
	$steps = $tpl['steps'];
	if ( 'added' === $row['status'] ) {
		$steps[] = $new; // no key: cic_plan_clean_steps() gives it one
	} else {
		$fields = [
			'title'           => 'title',
			'days_from_event' => 'offset',
			'assigned_to'     => 'owner',
			'notes'           => 'notes',
			'checklist'       => 'checklist',
			'links'           => 'links',
			'ticks_when'      => 'check',
		];
		$at     = array_search( $in['key'], array_column( $steps, 'key' ), true );
		if ( false === $at ) {
			return cic_rel_missing();
		}
		foreach ( array_column( $row['changes'], 'column' ) as $column ) {
			if ( isset( $fields[ $column ] ) ) {
				$steps[ $at ][ $fields[ $column ] ] = $in[ $fields[ $column ] ];
			}
		}
	}
	$done = cic_plan_save( (int) $tpl['id'], [ 'steps' => $steps ], $by );
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	return 'added' === $row['status'] ? $last( (int) $tpl['id'] ) : $tpl['id'] . '-' . $in['key'];
}

/**
 * Runs $writes (an import's writes) and returns what it returns, as one batch: up to 300 seconds and the admin memory
 * limit for a big file, term counts updated once at the end (wp_defer_term_counting()), and the page snapshots marked
 * stale once at the end, for every view a write asked for (cic_snapshots_stale), rather than once per record. The
 * snapshots' listeners are held aside while $writes runs and put back even if it throws.
 */
function cic_imp_batch( callable $writes ) {
	global $wp_filter;
	if ( function_exists( 'set_time_limit' ) ) { // a function in disable_functions doesn't exist on PHP 8
		set_time_limit( 300 );
	}
	wp_raise_memory_limit( 'admin' );
	$listeners = $wp_filter['cic_snapshots_stale'] ?? null;
	unset( $wp_filter['cic_snapshots_stale'] );
	$views = [];
	add_action(
		'cic_snapshots_stale',
		function ( $asked ) use ( &$views ) {
			$views = array_merge( $views, (array) $asked );
		}
	);
	wp_defer_term_counting( true );
	try {
		return $writes();
	} finally {
		wp_defer_term_counting( false );
		unset( $wp_filter['cic_snapshots_stale'] );
		if ( $listeners ) {
			$wp_filter['cic_snapshots_stale'] = $listeners; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- putting back what was there
		}
		if ( $views ) {
			do_action( 'cic_snapshots_stale', array_values( array_unique( $views ) ) );
		}
	}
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
	$plan['rows']   = cic_imp_batch(
		function () use ( $kind, $plan, $writes, $by ): array {
			$rows = $plan['rows'];
			foreach ( $rows as $i => $row ) {
				if ( ! in_array( $row['status'], [ 'added', 'updated' ], true ) ) {
					continue;
				}
				$done = cic_imp_write( $kind, $row, $writes[ $i ], $by );
				if ( is_wp_error( $done ) ) {
					$data = $done->get_error_data();
					$made = is_array( $data ) ? (int) ( $data['created'] ?? 0 ) : 0;
					if ( $made ) { // the Organization was made, so the row stays added, with the refusal of the rest
						$rows[ $i ]['id'] = $made;
					} else {
						$rows[ $i ]['status']  = 'problem';
						$rows[ $i ]['changes'] = [];
					}
					$rows[ $i ]['problems'][] = cic_imp_error_text( $done );
				} else {
					$rows[ $i ]['id'] = is_string( $done ) ? $done : (int) $done;
				}
			}
			return $rows;
		}
	);
	$plan['counts'] = cic_imp_counts( $plan['rows'] );
	$c              = $plan['counts'];
	$file           = sanitize_text_field( $name );
	cic_log( 'rel_import', 0, CIC_IMP_KINDS[ $kind ] . ', ' . ( '' !== $file ? $file : 'a file' ) . ': ' . $c['added'] . ' added, ' . $c['updated'] . ' updated, ' . $c['skipped'] . ' skipped, ' . $c['problems'] . ' with problems' . ( $overwrite ? ', overwriting' : '' ), $by );
	$plan['logged'] = true;
	return $plan;
}
