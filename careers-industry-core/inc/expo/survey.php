<?php
/**
 * Illinois Design Expo, phase 4: the Expo Survey's questions (R10) and the hourly job. Sending and answers come later.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- The questions (R10) ---------- */

/** The starting questions, in order. */
function cic_expo_survey_defaults(): array {
	$q = static fn( string $id, array $groups, string $type, string $label, bool $required ): array => [
		'id'       => $id,
		'groups'   => $groups,
		'type'     => $type,
		'label'    => $label,
		'options'  => [],
		'required' => $required,
	];
	return [
		$q( 'useful', [ 'student', 'faculty', 'alumni' ], 'rating', 'How useful was the Expo for you?', true ),
		$q( 'met', [ 'student' ], 'yesno', 'Did you talk with an Exhibitor about a job or internship?', false ),
		$q( 'students', [ 'exhibitor' ], 'rating', 'How well prepared were the students you met?', true ),
		$q( 'return', [ 'exhibitor' ], 'yesno', 'Would your organization come back next year?', true ),
		$q( 'presenting', [ 'presenter' ], 'rating', 'How well did presenting at the Expo work for you?', false ),
		$q( 'better', CIC_EXPO_SURVEY_GROUPS, 'long', 'What should we change next year?', false ),
	];
}

/** The global list: the option cic_expo_survey, or the starting questions. */
function cic_expo_survey_global(): array {
	$saved = get_option( 'cic_expo_survey', [] );
	return is_array( $saved ) && $saved ? array_values( $saved ) : cic_expo_survey_defaults();
}

/** This Expo's questions: its own list when it has one (settings.survey), else the global list. */
function cic_expo_survey_questions( array $expo ): array {
	$own = $expo['settings']['survey'] ?? null;
	return is_array( $own ) && $own ? array_values( $own ) : cic_expo_survey_global();
}

/** Are Program Items rated in this Expo's survey? On unless staff turned it off. */
function cic_expo_survey_rate( array $expo ): bool {
	return (bool) ( $expo['settings']['survey_rate'] ?? true );
}

/** Turn the editor's posted rows (q[key][field]) into the list cic_expo_survey_clean() takes, in the order they were sent. */
function cic_expo_survey_from_post( $rows ): array {
	$out = [];
	foreach ( is_array( $rows ) ? $rows : [] as $r ) {
		if ( is_array( $r ) ) {
			$out[] = [
				'id'       => (string) ( $r['id'] ?? '' ),
				'type'     => (string) ( $r['type'] ?? '' ),
				'label'    => (string) ( $r['label'] ?? '' ),
				'options'  => (string) ( $r['options'] ?? '' ),
				'required' => ! empty( $r['required'] ),
				'groups'   => is_array( $r['groups'] ?? null ) ? $r['groups'] : [],
			];
		}
	}
	return $out;
}

/** The key under which a failed save keeps staff's edits: one per person and Expo (0 = the global list). */
function cic_expo_survey_draft_key( int $expo_id ): string {
	return 'cic_expo_survey_draft_' . get_current_user_id() . '_' . $expo_id;
}

/** Clean posted rows; an empty list is an error too. Returns [ clean, errors ]. */
function cic_expo_survey_check( array $rows ): array {
	[ $clean, $err ] = cic_expo_survey_clean( cic_expo_survey_from_post( $rows ) );
	if ( ! $clean && ! $err ) {
		$err[] = 'Add at least one question.';
	}
	return [ $clean, $err ];
}

/** Save the global list (R10). Returns [ ok, message ]. On errors nothing is saved and staff's edits are kept for the screen. */
function cic_expo_do_survey_global( array $rows ): array {
	[ $clean, $err ] = cic_expo_survey_check( $rows );
	if ( $err ) {
		set_transient( cic_expo_survey_draft_key( 0 ), [ $clean, true ], 10 * MINUTE_IN_SECONDS );
		return [ false, 'Not saved. ' . implode( ' ', $err ) ];
	}
	if ( $clean === cic_expo_survey_defaults() ) {
		delete_option( 'cic_expo_survey' ); // back to the starting questions
	} else {
		update_option( 'cic_expo_survey', $clean, false );
	}
	return [ true, 'Saved. ' . count( $clean ) . ' questions. New Expos start with these.' ];
}

/**
 * Save one Expo's questions and whether Program Items are rated. Refused once the survey has gone out (settings.survey_sent,
 * checked under the Expo's lock) and for a cancelled Expo, which sends none. An Expo that is over can still be changed until
 * the survey is sent: it goes out after the day. Returns [ ok, message ].
 */
function cic_expo_do_survey_expo( int $expo_id, array $rows, bool $rate ): array {
	$res = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $rows, $rate ) {
			$e = cic_expo_get( $expo_id );
			if ( ! $e ) {
				return [ false, 'That Expo wasn’t found.' ];
			}
			if ( (int) ( $e['settings']['survey_sent'] ?? 0 ) > 0 ) {
				return [ false, CIC_EXPO_SURVEY_SENT ];
			}
			if ( 'cancelled' === $e['status'] ) {
				return [ false, CIC_EXPO_CANCELLED ];
			}
			[ $clean, $err ] = cic_expo_survey_check( $rows );
			if ( $err ) {
				set_transient( cic_expo_survey_draft_key( $expo_id ), [ $clean, $rate ], 10 * MINUTE_IN_SECONDS );
				return [ false, 'Not saved. ' . implode( ' ', $err ) ];
			}
			$saved = cic_expo_save(
				[
					'settings' => [
						'survey'      => $clean,
						'survey_rate' => $rate,
					],
				],
				$expo_id
			);
			return is_wp_error( $saved ) ? [ false, cic_expo_error_text( $saved ) ] : [ true, 'Saved. ' . count( $clean ) . ' questions.' ];
		}
	);
	return is_wp_error( $res ) ? [ false, $res->get_error_message() ] : $res;
}

/** What staff are told when they change the questions after the survey went out. */
const CIC_EXPO_SURVEY_SENT = 'The survey has gone out; its questions can’t change now.';

/* ---------- The editor ---------- */

/** The five groups' names in the editor. */
function cic_expo_survey_group_label( string $g ): string {
	return [
		'student'   => 'Students',
		'faculty'   => 'Faculty',
		'alumni'    => 'Alumni',
		'exhibitor' => 'Exhibitors',
		'presenter' => 'Presenters',
	][ $g ] ?? ucfirst( $g );
}

/** One row of the editor, with the same markup and data attributes as cic_rev_survey_row() so assets/admin.js drives it. */
function cic_expo_survey_row( string $k, array $q ): string {
	$n     = 'q[' . $k . ']';
	$types = [
		'rating' => 'Rating, 1 to 5',
		'yesno'  => 'Yes or no',
		'choice' => 'Pick one',
		'short'  => 'Short answer',
		'long'   => 'Long answer',
	];
	$h     = '<li class="cic-sv__row" data-cic-sv-row>';
	$h    .= '<input type="hidden" name="' . $n . '[id]" value="' . esc_attr( (string) $q['id'] ) . '">';
	$h    .= '<span class="cic-sv__grip" data-cic-sv-grip aria-hidden="true" title="Drag to reorder">⠿</span>';
	$h    .= '<div class="cic-sv__main"><p><label>Question wording<br><input type="text" class="large-text" maxlength="255" data-sv="label" name="' . $n . '[label]" value="' . esc_attr( (string) $q['label'] ) . '"></label></p>';
	$h    .= '<p class="cic-sv__fields"><label>Type <select data-sv="type" name="' . $n . '[type]">';
	foreach ( $types as $v => $t ) {
		$h .= '<option value="' . esc_attr( $v ) . '"' . selected( $q['type'], $v, false ) . '>' . esc_html( $t ) . '</option>';
	}
	$h .= '</select></label> ';
	$h .= '<label><input type="checkbox" name="' . $n . '[required]" value="1"' . checked( ! empty( $q['required'] ), true, false ) . '> Required</label></p>';
	$h .= '<fieldset class="cic-sv__groups"><legend>Asked of</legend>';
	foreach ( CIC_EXPO_SURVEY_GROUPS as $g ) {
		$h .= '<label style="margin-right:12px"><input type="checkbox" name="' . $n . '[groups][]" value="' . esc_attr( $g ) . '"' . checked( in_array( $g, (array) ( $q['groups'] ?? [] ), true ), true, false ) . '> ' . esc_html( cic_expo_survey_group_label( $g ) ) . '</label>';
	}
	$h .= '</fieldset>';
	$h .= '<p class="cic-sv__opts"' . ( 'choice' === $q['type'] ? '' : ' hidden' ) . '><label>Choices, one on each line (2 to 10)<br><textarea rows="4" class="large-text" data-sv="options" name="' . $n . '[options]">' . esc_textarea( implode( "\n", (array) ( $q['options'] ?? [] ) ) ) . '</textarea></label></p>';
	$h .= '</div><div class="cic-sv__btns"><button type="button" class="button" data-cic-sv-up aria-label="' . esc_attr( 'Move up: ' . $q['label'] ) . '">Move up</button> <button type="button" class="button" data-cic-sv-down aria-label="' . esc_attr( 'Move down: ' . $q['label'] ) . '">Move down</button>';
	$h .= ' <button type="button" class="button-link-delete button" data-cic-sv-del aria-label="' . esc_attr( 'Delete: ' . $q['label'] ) . '">Delete</button>';
	return $h . '</div></li>';
}

/** The editor's list, its "new question" template (all five groups ticked) and the Add button. Echoes. */
function cic_expo_survey_list_html( array $list ): void {
	echo '<ol class="cic-sv" data-cic-sv-list>';
	foreach ( array_values( $list ) as $i => $q ) {
		echo cic_expo_survey_row( 'r' . $i, $q ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built
	}
	echo '</ol>';
	$blank = [
		'id'       => '',
		'groups'   => CIC_EXPO_SURVEY_GROUPS,
		'type'     => 'short',
		'label'    => '',
		'options'  => [],
		'required' => false,
	];
	echo '<template id="cic-sv-new">' . cic_expo_survey_row( '__K__', $blank ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built
}

/** The edits a failed save kept: [ list, rate ], or null. Read once. */
function cic_expo_survey_draft( int $expo_id ): ?array {
	$key   = cic_expo_survey_draft_key( $expo_id );
	$draft = get_transient( $key );
	if ( ! is_array( $draft ) ) {
		return null;
	}
	delete_transient( $key );
	return is_array( $draft[0] ?? null ) ? [ $draft[0], ! empty( $draft[1] ) ] : null;
}

/** Expo › Expo Survey questions: the global list new Expos start with. */
function cic_expo_admin_survey_global(): void {
	$draft = cic_expo_survey_draft( 0 );
	$list  = $draft ? $draft[0] : cic_expo_survey_global();
	echo '<p><a href="' . esc_url( cic_expo_admin_url() ) . '">← All Expos</a></p><h2>Expo Survey questions</h2>';
	echo '<p class="description" style="max-width:820px">The questions a new Expo starts with. Each Expo keeps its own copy, which you can change on its screen until the survey goes out; changing this list doesn’t change Expos already made. Choose who each question is asked of. A question’s wording can change at any time; answers already given keep the wording they were given under.</p>';
	cic_expo_form( 'survey_global', 0, [], '', 'expo-survey-global', true );
	cic_expo_survey_list_html( $list );
	echo '<p><button type="button" class="button" data-cic-sv-add>Add question</button> <button class="button button-primary">Save survey</button></p></form>';
}

/** One Expo's section: its questions and the rating switch, editable until the survey goes out. */
function cic_expo_admin_survey( array $e ): void {
	$sent = (int) ( $e['settings']['survey_sent'] ?? 0 );
	$rate = cic_expo_survey_rate( $e );
	$list = cic_expo_survey_questions( $e );
	echo '<h3 style="margin-top:28px" id="expo-survey-h">Expo Survey</h3><div id="expo-survey" style="max-width:900px">';
	if ( $sent > 0 || 'cancelled' === $e['status'] ) {
		$why = $sent > 0 ? CIC_EXPO_SURVEY_SENT : CIC_EXPO_CANCELLED . ' No survey is sent.';
		echo '<div class="notice notice-info inline" id="expo-survey-sent"><p>' . esc_html( $why ) . '</p></div>';
		echo '<p>Program Items ' . ( $rate ? 'are' : 'aren’t' ) . ' rated.</p><ol>';
		foreach ( $list as $q ) {
			$of = implode( ', ', array_map( 'cic_expo_survey_group_label', (array) $q['groups'] ) );
			echo '<li>' . esc_html( $q['label'] . ' (' . $q['type'] . ( ! empty( $q['required'] ) ? ', required' : '' ) . '; ' . $of . ')' ) . '</li>';
		}
		echo '</ol></div>';
		return;
	}
	$draft = cic_expo_survey_draft( $e['id'] );
	if ( $draft ) {
		[ $list, $rate ] = $draft;
	}
	echo '<p class="description" style="max-width:820px">Sent the day after the Expo to Expo Attendees who checked in and to Representatives of tables that arrived. Staff can change these questions until it goes out.</p>';
	cic_expo_form( 'survey_save', $e['id'], [], '', 'expo-survey-form', true );
	echo '<p><label><input type="checkbox" name="rate" value="1"' . checked( $rate, true, false ) . '> ' . esc_html( 'Ask people to rate each Program Item on their My Expo' ) . '</label></p>';
	cic_expo_survey_list_html( $list );
	echo '<p><button type="button" class="button" data-cic-sv-add>Add question</button> <button class="button button-primary">Save survey</button></p></form></div>';
}

/**
 * The hourly job: the day-before reminder, the Expo Survey and its reminder. Returns what it sent.
 *
 * @param int $now Unix timestamp.
 */
function cic_expo_hourly_tick( int $now ): array {
	return [
		'day_before' => 0,
		'survey'     => 0,
		'reminder'   => 0,
	];
}

function cic_expo_hourly(): void {
	cic_expo_hourly_tick( time() );
}
add_action( 'cic_expo_hourly', 'cic_expo_hourly' );

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'cic_expo_hourly' ) ) {
			wp_schedule_event( time() + 600, 'hourly', 'cic_expo_hourly' );
		}
	}
);
