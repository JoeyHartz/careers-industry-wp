<?php
/**
 * Relationships: reading and writing CSV, the part of an import and an export that touches no records. The columns each
 * kind of file has (and the guide staff read for them), the reader that turns a file's text into rows, the writer that
 * turns rows into a file, and the small functions that read one cell: a list, a yes or no, a date, a choice, a name to
 * match, and what a row would change on a record. Nothing here reads or writes WordPress, so import.php and the export
 * build on it and the checks run it on its own.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** What a file can hold, in the order the Import tab lists them. */
const CIC_IMP_KINDS = [
	'orgs'        => 'Organizations',
	'contacts'    => 'Contacts',
	'touchpoints' => 'Touchpoints',
	'tasks'       => 'Staff tasks',
	'steps'       => 'Plan template steps',
];

/** The most data rows (not counting the header) and bytes one file can have. */
const CIC_IMP_MAX_ROWS  = 2000;
const CIC_IMP_MAX_BYTES = 3000000;

/**
 * Every column of each kind of file, in the order of the template and the export: kind => column => meaning (what it is),
 * allowed (what may go in it) and required (an import file needs it). The one place a column is added.
 */
function cic_imp_columns(): array {
	$col  = fn( string $meaning, string $allowed, bool $required = false ): array => [
		'meaning'  => $meaning,
		'allowed'  => $allowed,
		'required' => $required,
	];
	$id   = $col( "The record's number on this site. Leave it empty for a new record.", 'A number from an export, or empty.' );
	$addr = 'Text, up to 120 characters.';
	$kind = implode( ', ', CIC_TP_KINDS ) . ' (or their keys, such as studio_visit).';
	$who  = "The Contact's email, or their exact name if they have no email.";
	$tick = array_values( CIC_PLAN_CHECKS );
	$tick = implode( ', ', array_slice( $tick, 0, -1 ) ) . ' or ' . $tick[ count( $tick ) - 1 ] . ' (or their keys, such as ' . array_key_first( CIC_PLAN_CHECKS ) . '). Empty means "Staff tick it": staff mark the step done.';

	return [
		'orgs'        => [
			'id'           => $id,
			'name'         => $col( "The Organization's name.", 'Text. Required.', true ),
			'type'         => $col( 'Employer or community organization. Used only when the import adds the Organization.', 'employer or community. Empty means employer.' ),
			'relationship' => $col( 'Where things stand.', "Prospect, Engaged or Dormant. Partner comes from a Partnership level and can't be set here. Empty means Prospect for a new Organization." ),
			'website'      => $col( "The Organization's website.", 'A web address, such as https://example.com.' ),
			'location'     => $col( 'City and state, or where it is.', 'Text, up to 100 characters.' ),
			'domains'      => $col( 'Email domains its people use. Used to match the Organization.', 'Domains separated by semicolons, such as acme.com; acme.co.uk.' ),
		],
		'contacts'    => [
			'id'                 => $id,
			'name'               => $col( "The person's full name.", 'Text. Required.', true ),
			'email'              => $col( 'Their email. Used to match the Contact.', 'One email address.' ),
			'phone'              => $col( 'Their phone number.', 'Text, up to 40 characters.' ),
			'linkedin'           => $col( 'Their LinkedIn profile.', 'A linkedin.com address.' ),
			'title'              => $col( 'Their job title.', 'Text, up to 120 characters.' ),
			'organization'       => $col( 'Where they work now.', "An Organization's exact name on this site, or empty." ),
			'past_organizations' => $col( 'Where they worked before.', 'Exact Organization names separated by semicolons.' ),
			'tags'               => $col( 'Roles and groups, such as Advisory committee.', 'Tags separated by semicolons.' ),
			'alumni'             => $col( 'Whether the person is an alum. An alum needs a class year.', 'yes or no. Empty means no.' ),
			'class_year'         => $col( 'The year they graduated.', 'A four-digit year from 1950 to this year.' ),
			'degree'             => $col( 'The program they graduated from.', 'gd, id or other (or Graphic Design, Industrial Design, Other).' ),
			'street'             => $col( 'Their mailing address: street.', $addr ),
			'city'               => $col( 'Their mailing address: city.', $addr ),
			'region'             => $col( 'Their mailing address: state or region.', $addr ),
			'postcode'           => $col( 'Their mailing address: ZIP or postal code.', $addr ),
			'country'            => $col( 'Their mailing address: country.', $addr ),
		],
		'touchpoints' => [
			'id'           => $id,
			'date'         => $col( 'The day it happened.', 'A date such as 2026-12-07 (or 12/7/2026), no later than today.', true ),
			'kind'         => $col( 'What kind of touchpoint it was.', $kind, true ),
			'summary'      => $col( 'What happened, in a line or two.', 'Text, up to 2,000 characters. Required.', true ),
			'organization' => $col( 'The Organization it was with.', "An Organization's exact name on this site. Give this, a contact or both." ),
			'contact'      => $col( 'The Contact it was with.', $who ),
		],
		'tasks'       => [
			'id'           => $id,
			'title'        => $col( 'What needs doing.', 'Text, up to 200 characters. Required.', true ),
			'due'          => $col( "The day it's due.", 'A date such as 2026-12-07 (or 12/7/2026), or empty for no due date.' ),
			'assigned_to'  => $col( 'The staff member who does it.', 'The email of a staff account with Manage relationships. Empty means you, for a new task.' ),
			'status'       => $col( "Whether it's done.", 'open or done. Empty means open for a new task.' ),
			'repeat'       => $col( "How often it comes back after it's done.", 'every 2 weeks, every month, every 3 months from completion, or none. A repeat needs a due date.' ),
			'notes'        => $col( 'Details for whoever does it.', 'Text, up to 5,000 characters.' ),
			'event'        => $col( "The Event it's for.", "An Event's exact title on this site, or empty." ),
			'organization' => $col( "The Organization it's about.", "An Organization's exact name on this site, or empty." ),
			'contact'      => $col( "The Contact it's about.", $who ),
		],
		'steps'       => [
			'id'              => $col( "The step's ID, as exported ({template ID}-{step key}). Leave empty for a new step.", 'An ID from an export, such as 412-k3m9q2xa, or empty.' ),
			'template'        => $col( "The template's exact name. A new name makes a new template.", 'Text, up to 120 characters. Required.', true ),
			'title'           => $col( 'The step.', 'Text, up to 200 characters. Required on a new step.' ),
			'days_from_event' => $col( 'Whole days from the event: -14 is two weeks before, 0 the day itself.', 'A whole number from -730 to 730. Empty for no due date.' ),
			'assigned_to'     => $col( 'The staff member who does it.', "A staff member's email. Empty for whoever starts the plan." ),
			'notes'           => $col( 'Details for whoever does it.', 'Text, up to 5,000 characters.' ),
			'checklist'       => $col( 'Things to tick off along the way.', 'Items separated by semicolons.' ),
			'links'           => $col( 'Web pages that help with the step.', 'Web addresses separated by semicolons, each optionally followed by a space and a label.' ),
			'ticks_when'      => $col( 'What ticks the step by itself.', $tick ),
		],
	];
}

/** A cell as a person typed it: removes the one ' that cic_csv_safe() puts before a leading = + - @, tab or return. */
function cic_csv_unsafe( string $c ): string {
	return preg_match( "/^'[=+\\-@\\t\\r]/", $c ) ? substr( $c, 1 ) : $c;
}

/**
 * The text of a CSV file as rows: [ $rows, $notes, $error ]. $rows is spreadsheet row number => cell strings, row 1 the
 * header, blank rows left out. $error is empty unless there is no header row or the text is empty.
 */
function cic_csv_parse( string $text ): array {
	$unreadable = "That file can't be read as CSV. Save it as CSV UTF-8 and try again.";
	$notes      = [];
	if ( str_starts_with( $text, "\xEF\xBB\xBF" ) ) {
		$text = substr( $text, 3 );
	}
	if ( '' === $text ) {
		return [ [], [], $unreadable ];
	}
	if ( ! mb_check_encoding( $text, 'UTF-8' ) ) {
		$text    = mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' );
		$notes[] = "The file wasn't saved as UTF-8, so it was read as Windows-1252. Check accented letters in the preview.";
	}
	$text = str_replace( [ "\r\n", "\r" ], "\n", $text );

	// The delimiter is the one the header row uses most outside quotes: a comma on a tie.
	$count = array_fill_keys( [ ',', ';', "\t" ], 0 );
	$quote = false;
	for ( $i = 0, $n = strlen( $text ); $i < $n; $i++ ) {
		$ch = $text[ $i ];
		if ( '"' === $ch ) {
			$quote = ! $quote;
		} elseif ( ! $quote && "\n" === $ch ) {
			break;
		} elseif ( ! $quote && isset( $count[ $ch ] ) ) {
			++$count[ $ch ];
		}
	}
	$delimiter = ',';
	foreach ( [ ';', "\t" ] as $try ) {
		if ( $count[ $try ] > $count[ $delimiter ] ) {
			$delimiter = $try;
		}
	}

	$stream = fopen( 'php://temp', 'r+' );
	fwrite( $stream, $text );
	rewind( $stream );
	$rows = [];
	$row  = 0;
	// phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
	while ( false !== ( $cells = fgetcsv( $stream, 0, $delimiter, '"', '' ) ) ) {
		++$row;
		$cells = array_map( fn( $c ) => trim( cic_csv_unsafe( (string) $c ) ), $cells );
		if ( '' !== implode( '', $cells ) ) {
			$rows[ $row ] = $cells;
		}
	}
	fclose( $stream );
	if ( ! isset( $rows[1] ) ) {
		return [ [], $notes, $unreadable ];
	}
	return [ $rows, $notes, '' ];
}

/** Rows as the text of a CSV file: a byte-order mark, every cell through cic_csv_safe(), quoted where needed, CRLF line endings. */
function cic_csv_write( array $rows ): string {
	$out = "\xEF\xBB\xBF";
	foreach ( $rows as $cells ) {
		// fputcsv()'s own line ending argument needs PHP 8.1, so each row is written alone and its final "\n" (never one inside a quoted cell) becomes CRLF.
		$stream = fopen( 'php://temp', 'r+' );
		fputcsv( $stream, array_map( fn( $c ) => (string) cic_csv_safe( $c ), array_values( $cells ) ), ',', '"', '' );
		rewind( $stream );
		$out .= substr( (string) stream_get_contents( $stream ), 0, -1 ) . "\r\n";
		fclose( $stream );
	}
	return $out;
}

/**
 * Which column each cell of a header row is: [ $map (cell index => column), $unknown (names as written), $missing
 * (required columns not there) ]. Names ignore case, spaces and hyphens; a repeated column keeps its first.
 */
function cic_imp_header( string $kind, array $header ): array {
	$columns = cic_imp_columns()[ $kind ] ?? [];
	$map     = [];
	$unknown = [];
	foreach ( $header as $i => $name ) {
		$name = trim( (string) $name );
		if ( '' === $name ) {
			continue;
		}
		$key = (string) preg_replace( '/[\s-]+/u', '_', mb_strtolower( $name ) );
		if ( ! isset( $columns[ $key ] ) ) {
			$unknown[] = $name;
		} elseif ( ! in_array( $key, $map, true ) ) {
			$map[ $i ] = $key;
		}
	}
	$missing = [];
	foreach ( $columns as $column => $info ) {
		if ( $info['required'] && ! in_array( $column, $map, true ) ) {
			$missing[] = $column;
		}
	}
	return [ $map, $unknown, $missing ];
}

/** A cell holding a list: split on semicolons (and commas when $commas), trimmed, with empty parts and repeats (any case) dropped. */
function cic_imp_list( string $cell, bool $commas ): array {
	$out = [];
	foreach ( (array) preg_split( $commas ? '/[;,]/' : '/;/', $cell ) as $part ) {
		$part = trim( $part );
		$key  = mb_strtolower( $part );
		if ( '' !== $part && ! isset( $out[ $key ] ) ) {
			$out[ $key ] = $part;
		}
	}
	return array_values( $out );
}

/** A yes or no cell: true for yes, y, true or 1; false for no, n, false, 0 or empty; null for anything else. */
function cic_imp_flag( string $cell ): ?bool {
	$cell = strtolower( trim( $cell ) );
	if ( in_array( $cell, [ 'yes', 'y', 'true', '1' ], true ) ) {
		return true;
	}
	return in_array( $cell, [ '', 'no', 'n', 'false', '0' ], true ) ? false : null;
}

/** A date cell as Y-m-d when it is written n/j/Y or n/j/y (the 2000s) and is a real day; anything else comes back unchanged. */
function cic_imp_date( string $cell ): string {
	if ( preg_match( '#^\s*(\d{1,2})/(\d{1,2})/(\d{4}|\d{2})\s*$#', $cell, $m ) ) {
		$year = (int) $m[3];
		if ( 2 === strlen( $m[3] ) ) {
			$year += 2000;
		}
		if ( checkdate( (int) $m[1], (int) $m[2], $year ) ) {
			return sprintf( '%04d-%02d-%02d', $year, (int) $m[1], (int) $m[2] );
		}
	}
	return $cell;
}

/** The key of $options whose key or label is $cell, ignoring case and treating spaces and underscores alike; empty when none. */
function cic_imp_choice( string $cell, array $options ): string {
	$norm = fn( string $s ): string => (string) preg_replace( '/[\s_]+/u', '_', mb_strtolower( trim( $s ) ) );
	$cell = $norm( $cell );
	if ( '' === $cell ) {
		return '';
	}
	foreach ( $options as $key => $label ) {
		if ( $norm( (string) $key ) === $cell || $norm( (string) $label ) === $cell ) {
			return (string) $key;
		}
	}
	return '';
}

/**
 * A days_from_event cell: [ $offset, $error ]. Empty is [ null, '' ] (no due date); a whole number of days from -730 to
 * 730, with an optional sign, is that number; anything else, such as 2.5, is [ null, the refusal ]. Pure.
 */
function cic_imp_offset_cell( string $v ): array {
	$v = trim( $v );
	if ( '' === $v ) {
		return [ null, '' ];
	}
	if ( preg_match( '/^[-+]?\d+$/', $v ) && abs( (int) $v ) <= 730 ) {
		return [ (int) $v, '' ];
	}
	return [ null, 'days_from_event: use a whole number from -730 to 730, such as -14.' ];
}

/** A name as matched: lowercased, inner whitespace collapsed to one space, trimmed. */
function cic_imp_name_key( string $name ): string {
	return mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', $name ) ) );
}

/**
 * What a row would do to a record: [ $changes, $kept ]. Only incoming columns with a value count. The same value (lists in
 * $lists as case-insensitive sets, the rest as strings) changes nothing; an empty current value is filled; a different one
 * is replaced when $overwrite is set and otherwise kept. $lists is column => whether its cells split on commas as well as
 * semicolons (cic_imp_list()), so an Organization named "Smith, Jones" stays one item. $changes is column => [ from, to ],
 * $kept a list of columns.
 */
function cic_imp_merge( array $current, array $incoming, bool $overwrite, array $lists ): array {
	$changes = [];
	$kept    = [];
	$set     = function ( string $v, bool $commas ): array {
		$items = array_map( 'mb_strtolower', cic_imp_list( $v, $commas ) );
		sort( $items );
		return $items;
	};
	foreach ( $incoming as $column => $to ) {
		$to   = (string) $to;
		$from = (string) ( $current[ $column ] ?? '' );
		if ( '' === trim( $to ) ) {
			continue;
		}
		$same = array_key_exists( $column, $lists ) ? $set( $from, (bool) $lists[ $column ] ) === $set( $to, (bool) $lists[ $column ] ) : $from === $to;
		if ( $same ) {
			continue;
		}
		if ( '' === trim( $from ) || $overwrite ) {
			$changes[ $column ] = [
				'from' => $from,
				'to'   => $to,
			];
		} else {
			$kept[] = $column;
		}
	}
	return [ $changes, $kept ];
}
