<?php
/**
 * Portfolio reviews: the Session Survey's questions.
 *
 * The saved list is the option cic_rev_survey; until staff save a change, the defaults below are used. Three questions are
 * built in (the attendance answers and the Review Notes): staff can reword and move them, never delete them or change
 * what they ask. Settings › Session Survey (admin.php) edits the list.
 *
 * @package CareersIndustryCore
 */

defined( 'ABSPATH' ) || exit;

/** The starting questions, in order. */
function cic_rev_survey_defaults(): array {
	$q = static function ( string $id, string $who, string $type, string $label, bool $required = false, string $builtin = '' ): array {
		return [
			'id'       => $id,
			'who'      => $who,
			'type'     => $type,
			'label'    => $label,
			'options'  => [],
			'required' => $required,
			'builtin'  => $builtin,
		];
	};
	return [
		$q( 'attend_student', 'student', 'yesno', 'Did your reviewer attend?', true, 'attend_student' ),
		$q( 'useful', 'student', 'rating', 'How useful was your review?', true ),
		$q( 'staff_s', 'student', 'long', 'Anything you’d like Careers staff to know?' ),
		$q( 'attend_reviewer', 'reviewer', 'yesno', 'Did the student attend?', true, 'attend_reviewer' ),
		$q( 'prepared', 'reviewer', 'rating', 'How prepared was the student?', true ),
		$q( 'notes', 'reviewer', 'long', 'Notes for the student (they’ll see these; staff won’t)', false, 'notes' ),
		$q( 'staff_r', 'reviewer', 'long', 'Anything you’d like Careers staff to know?' ),
	];
}

/** The questions now in use: the saved list, or the starting ones. */
function cic_rev_survey_questions(): array {
	$saved = get_option( 'cic_rev_survey', [] );
	return is_array( $saved ) && $saved ? array_values( $saved ) : cic_rev_survey_defaults();
}

/**
 * Clean a submitted list of questions. $old is the list now in use (it says which questions are built in).
 * Returns [ clean list, errors ]. A list with errors shouldn't be saved; it is still returned so staff keep their edits.
 */
function cic_rev_survey_clean( array $new, array $old ): array {
	$errors = [];
	$olds   = [];
	foreach ( $old as $i => $q ) {
		$olds[ $q['id'] ] = [ 'pos' => $i ] + $q;
	}
	$clean = [];
	$seen  = [];
	foreach ( $new as $q ) {
		if ( ! is_array( $q ) ) {
			continue;
		}
		$id   = sanitize_key( (string) ( $q['id'] ?? '' ) );
		$was  = '' !== $id && isset( $olds[ $id ] ) && '' !== $olds[ $id ]['builtin'] ? $olds[ $id ] : null;
		$type = $was ? $was['type'] : (string) ( $q['type'] ?? '' );
		if ( ! in_array( $type, [ 'rating', 'yesno', 'choice', 'short', 'long' ], true ) ) {
			continue; // an unknown kind of question is dropped
		}
		if ( $was ) {
			if ( isset( $seen[ $id ] ) ) {
				continue;
			}
			$who = $was['who'];
		} else {
			$who = in_array( $q['who'] ?? '', [ 'student', 'reviewer', 'both' ], true ) ? $q['who'] : 'both';
			while ( '' === $id || isset( $seen[ $id ] ) || isset( $olds[ $id ] ) && '' !== $olds[ $id ]['builtin'] ) {
				$id = 'q' . bin2hex( random_bytes( 3 ) );
			}
		}
		$seen[ $id ] = true;
		$label       = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) ( $q['label'] ?? '' ) ) ) );
		$label       = function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 255 ) : substr( $label, 0, 255 );
		$options     = [];
		if ( 'choice' === $type ) {
			$raw = $q['options'] ?? [];
			$raw = is_array( $raw ) ? $raw : preg_split( '/\R/', (string) $raw );
			foreach ( $raw as $o ) {
				$o = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $o ) ) );
				if ( '' !== $o ) {
					$options[] = function_exists( 'mb_substr' ) ? mb_substr( $o, 0, 100 ) : substr( $o, 0, 100 );
				}
			}
		}
		$shown = '' !== $label ? '“' . $label . '”' : 'A question';
		if ( '' === $label ) {
			$errors[] = 'Every question needs wording.';
		}
		if ( 'choice' === $type && ( count( $options ) < 2 || count( $options ) > 10 ) ) {
			$errors[] = $shown . ' needs 2 to 10 choices, one on each line.';
		}
		$clean[] = [
			'id'       => $id,
			'who'      => $who,
			'type'     => $type,
			'label'    => $label,
			'options'  => $options,
			'required' => ! empty( $q['required'] ),
			'builtin'  => $was ? $was['builtin'] : '',
		];
	}
	// A built-in question can't be deleted: it goes back where it was.
	foreach ( $old as $i => $q ) {
		if ( '' === $q['builtin'] || isset( $seen[ $q['id'] ] ) ) {
			continue;
		}
		array_splice( $clean, min( $i, count( $clean ) ), 0, [ $q ] );
		$errors[] = '“' . $q['label'] . '” can’t be deleted';
	}
	if ( count( $clean ) > 40 ) {
		$errors[] = 'Keep the survey to 40 questions or fewer.';
	}
	return [ $clean, array_values( array_unique( $errors ) ) ];
}

/** Turn the editor's posted rows (q[key][field]) into the list cic_rev_survey_clean() takes, in the order they were sent. */
function cic_rev_survey_from_post( $rows ): array {
	$out = [];
	foreach ( is_array( $rows ) ? $rows : [] as $r ) {
		if ( is_array( $r ) ) {
			$out[] = [
				'id'       => (string) ( $r['id'] ?? '' ),
				'who'      => (string) ( $r['who'] ?? '' ),
				'type'     => (string) ( $r['type'] ?? '' ),
				'label'    => (string) ( $r['label'] ?? '' ),
				'options'  => (string) ( $r['options'] ?? '' ),
				'required' => ! empty( $r['required'] ),
			];
		}
	}
	return $out;
}

/** Save the editor's rows. Returns [ ok, message ]. On errors nothing is saved and the rows are kept for the screen. */
function cic_rev_do_survey( array $rows ): array {
	$old             = cic_rev_survey_questions();
	[ $clean, $err ] = cic_rev_survey_clean( cic_rev_survey_from_post( $rows ), $old );
	if ( $err ) {
		set_transient( 'cic_rev_survey_draft_' . get_current_user_id(), $clean, 10 * MINUTE_IN_SECONDS );
		return [ false, 'Not saved. ' . implode( ' ', $err ) ];
	}
	if ( $clean === cic_rev_survey_defaults() ) {
		delete_option( 'cic_rev_survey' ); // back to the starting questions
	} else {
		update_option( 'cic_rev_survey', $clean, false );
	}
	return [ true, 'Saved. ' . count( $clean ) . ' questions.' ];
}
