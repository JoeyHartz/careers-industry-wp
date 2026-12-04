<?php
/**
 * Illinois Design Expo, phase 4: the Expo Survey's questions (R10), sending it and its reminder (R5–R7, R9), the hourly
 * job that also sends the day-before email (R1), answering it by its signed link (R6, R9), the results and CSV for staff,
 * and presenters' averages (R8).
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

/** What staff are told when they change the questions after the survey went out. */
const CIC_EXPO_SURVEY_SENT = 'The survey has gone out; its questions can’t change now.';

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
function cic_expo_survey_rows_check( array $rows ): array {
	[ $clean, $err ] = cic_expo_survey_clean( cic_expo_survey_from_post( $rows ) );
	if ( ! $clean && ! $err ) {
		$err[] = 'Add at least one question.';
	}
	return [ $clean, $err ];
}

/** Save the global list (R10). Returns [ ok, message ]. On errors nothing is saved and staff's edits are kept for the screen. */
function cic_expo_do_survey_global( array $rows ): array {
	[ $clean, $err ] = cic_expo_survey_rows_check( $rows );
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
			[ $clean, $err ] = cic_expo_survey_rows_check( $rows );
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
	$res  = $sent > 0 ? cic_expo_survey_results( (int) $e['id'] ) : null;
	echo '<h3 style="margin-top:28px" id="expo-survey-h">Expo Survey</h3><div id="expo-survey" style="max-width:900px">';
	if ( 'cancelled' !== $e['status'] ) {
		echo '<p id="expo-survey-status"><strong>' . esc_html( cic_expo_survey_status( $e, $res ) ) . '</strong></p>';
	}
	if ( $sent > 0 || 'cancelled' === $e['status'] ) {
		$why = $sent > 0 ? CIC_EXPO_SURVEY_SENT : CIC_EXPO_CANCELLED . ' No survey is sent.';
		echo '<div class="notice notice-info inline" id="expo-survey-sent"><p>' . esc_html( $why ) . '</p></div>';
		echo '<p>Program Items ' . ( $rate ? 'are' : 'aren’t' ) . ' rated.</p><ol>';
		foreach ( $list as $q ) {
			echo '<li>' . esc_html( $q['label'] . ' (' . $q['type'] . ( ! empty( $q['required'] ) ? ', required' : '' ) . '; ' . cic_expo_survey_groups_text( (array) $q['groups'] ) . ')' ) . '</li>';
		}
		echo '</ol>';
		if ( $res ) {
			cic_expo_admin_survey_results( $e, $res );
		}
		echo '</div>';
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

/* ---------- Sending (R1, R5–R7, R9) ---------- */

/**
 * Claim one of an Expo's one-off milestones (settings[$key], a Unix time) under its lock: only for a published or past
 * Expo whose milestone is unset and whose rule ($due, given the Expo as read inside the lock) says it's due. $inside runs
 * in the same lock, before the claim is saved, and returns more settings to save with it, or a WP_Error to claim nothing. Of two runs at once, only one
 * claims; a run that finds the Expo busy claims nothing, and the next hourly run tries again. Never call it holding the
 * reviews lock. What $inside writes (the survey's rows, the emails it queues) and the claim are one transaction: kept
 * together, or, when $inside or the save fails or the run dies midway, none of it, so a milestone is never claimed with
 * its emails unqueued (Q5).
 *
 * @return array|null The Expo as claimed (read again after saving), or null.
 */
function cic_expo_milestone_claim( int $expo_id, string $key, int $now, callable $due, ?callable $inside = null ): ?array {
	$res = cic_expo_locked(
		$expo_id,
		function () use ( $expo_id, $key, $now, $due, $inside ) {
			global $wpdb;
			$e = cic_expo_get( $expo_id );
			if ( ! $e || ! in_array( $e['status'], [ 'published', 'past' ], true ) || (int) ( $e['settings'][ $key ] ?? 0 ) > 0 || ! $due( $e ) ) {
				return null;
			}
			$ok = false;
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- this claim's transaction
			$wpdb->query( 'START TRANSACTION' );
			try {
				$more = $inside ? $inside( $e ) : [];
				// $inside failed: nothing is claimed, and the next hourly run tries again
				$saved = is_wp_error( $more ) ? $more : cic_expo_save( [ 'settings' => [ $key => $now ] + (array) $more ], $expo_id );
				$ok    = ! is_wp_error( $saved ) && false !== $wpdb->query( 'COMMIT' );
			} finally {
				if ( ! $ok ) {
					$wpdb->query( 'ROLLBACK' );
				}
				cic_expo_front_bust(); // the save cleared the cache before it committed: read the Expo again either way
			}
			// phpcs:enable
			return $ok ? cic_expo_get( $expo_id ) : null;
		}
	);
	return is_array( $res ) ? $res : null;
}

/**
 * What each account rates (R7), for the whole Expo at once: user id => the ids of the Program Items on their My Expo,
 * published, that they chose or have a Workshop Place in, in their My Expo's order. Not the waitlist, and not what they
 * present (as cic_expo_roles() matches it: by account, or by their verified email on a row with none). Two queries.
 *
 * @return array<int,int[]>
 */
function cic_expo_survey_chosen( int $expo_id ): array {
	global $wpdb;
	$t = cic_expo_tables();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT c.user_id, c.item_id FROM {$t['choices']} c JOIN {$t['items']} i ON i.id = c.item_id JOIN {$t['entries']} e ON e.kind = 'item' AND e.item_id = c.item_id WHERE c.expo_id = %d AND i.status = 'published' AND c.status IN ( 'chosen', 'place' ) ORDER BY e.start_ts = 0, e.start_ts, e.end_ts, e.id", $expo_id ), ARRAY_A );
	$roles = (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.item_id, p.user_id, p.email FROM {$t['people']} p JOIN {$t['items']} i ON i.id = p.item_id WHERE i.expo_id = %d AND i.status = 'published' AND ( p.role = 'presenter' OR ( p.role IN ( 'panelist', 'moderator' ) AND p.status = 'accepted' ) )", $expo_id ), ARRAY_A );
	// phpcs:enable
	$by_uid  = [];
	$by_mail = [];
	foreach ( $roles as $r ) {
		if ( (int) $r['user_id'] ) {
			$by_uid[ (int) $r['user_id'] ][ (int) $r['item_id'] ] = true;
		} elseif ( '' !== (string) $r['email'] ) {
			$by_mail[ cic_expo_person_email( (string) $r['email'] ) ][ (int) $r['item_id'] ] = true;
		}
	}
	$mail = [];
	$out  = [];
	foreach ( $rows as $r ) {
		$uid = (int) $r['user_id'];
		$iid = (int) $r['item_id'];
		if ( isset( $by_uid[ $uid ][ $iid ] ) ) {
			continue; // they present it
		}
		if ( $by_mail && ! isset( $mail[ $uid ] ) ) {
			$mail[ $uid ] = cic_expo_verified_email( $uid );
		}
		if ( '' !== ( $mail[ $uid ] ?? '' ) && isset( $by_mail[ $mail[ $uid ] ][ $iid ] ) ) {
			continue;
		}
		$out[ $uid ][ $iid ] = $iid; // each item once (an item can have more than one entry)
	}
	return array_map( 'array_values', $out );
}

/**
 * The Program Items one person rates (R7), from cic_expo_survey_chosen(). A Representative without an account has none.
 *
 * @param array $person A cic_expo_people() row.
 * @param array $chosen cic_expo_survey_chosen() of their Expo.
 * @return int[]
 */
function cic_expo_survey_items( array $person, array $chosen ): array {
	return empty( $person['user_id'] ) ? [] : ( $chosen[ (int) $person['user_id'] ] ?? [] );
}

/** A survey row's own link (R15): the My Expo page with ?survey=<id>&sig=, signed over the id and the address. */
function cic_expo_survey_link( array $row ): string {
	$id = (int) $row['id'];
	return add_query_arg(
		[
			'survey' => $id,
			'sig'    => cic_sign( 'expo-survey|' . $id . '|' . $row['email'] ),
		],
		cic_expo_my_page_url()
	);
}

/** The first name a survey email greets: the account's, else the first word of the name given, else "there". */
function cic_expo_survey_first( array $row ): string {
	$u = ! empty( $row['user_id'] ) ? get_userdata( (int) $row['user_id'] ) : null;
	if ( $u ) {
		return trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name;
	}
	$first = trim( (string) strtok( trim( (string) $row['name'] ), ' ' ) );
	return '' !== $first ? $first : 'there';
}

/** Queue one survey email (expo_survey or expo_survey_reminder) to a survey row: true, false when the row has no address, null when the queue couldn't take it. */
function cic_expo_survey_mail( string $id, array $row, array $expo ): ?bool {
	if ( ! is_email( $row['email'] ) ) {
		return false;
	}
	$sent = (int) ( $expo['settings']['survey_sent'] ?? 0 );
	return false === cic_email_queue(
		$id,
		$row['email'],
		[
			'first'      => cic_expo_survey_first( $row ),
			'expo'       => trim( (string) $expo['title'] ),
			'survey_url' => cic_expo_survey_link( $row ),
			'closes'     => wp_date( 'l, F j', $sent + 30 * DAY_IN_SECONDS, cic_ev_tz() ),
		]
	) ? null : true;
}

/** An Expo's survey rows: id, user_id, rep_id, email, name. $unanswered: only those with no answer yet. */
function cic_expo_survey_rows( int $expo_id, bool $unanswered = false ): array {
	global $wpdb;
	$t = cic_expo_tables()['surveys'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, user_id, rep_id, email, name FROM $t WHERE expo_id = %d" . ( $unanswered ? ' AND answered IS NULL' : '' ) . ' ORDER BY id', $expo_id ), ARRAY_A );
}

/**
 * Send the Expo Survey (R5–R7, R9), once. Under the Expo's lock: survey_sent is claimed (unset, and due: from 9:00 Chicago
 * the day after, for 7 days), the questions are frozen (settings.survey, the global list when the Expo has none) and one
 * row is made per person cic_expo_people() returns who is in a survey group, with the items they rate ([] when rating is
 * off). If a row can't be written, this attempt's rows are removed and nothing is claimed (the next hourly run tries
 * again). In the same locked step, and the claim's transaction, each row gets one expo_survey through the mail queue, so
 * the survey is never marked sent with its emails unqueued. Returns how many were queued.
 */
function cic_expo_survey_send( array $expo, int $now ): int {
	$n    = 0;
	$fail = ''; // why this attempt's rows couldn't be written, logged once its transaction is rolled back
	$e    = cic_expo_milestone_claim(
		(int) $expo['id'],
		'survey_sent',
		$now,
		fn( $x ) => cic_expo_survey_due( $now, (int) $x['end_ts'], cic_ev_tz() ),
		function ( $x ) use ( $now, &$n, &$fail ) {
			global $wpdb;
			$t    = cic_expo_tables()['surveys'];
			$rate = cic_expo_survey_rate( $x );
			$made = []; // the rows this attempt inserted, removed again if one fails
			$sup  = $wpdb->suppress_errors( true );
			// what each person rates, read once for everyone
			$chosen = $rate ? cic_expo_survey_chosen( (int) $x['id'] ) : [];
			foreach ( cic_expo_people( (int) $x['id'] ) as $p ) {
				$groups = cic_expo_survey_groups( $p );
				if ( ! $groups ) {
					continue;
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; one row per address (UNIQUE expo_email): a duplicate is ignored (0 rows), anything else fails
				$ok = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $t ( expo_id, user_id, rep_id, email, name, grps, items, sent ) VALUES ( %d, %d, %d, %s, %s, %s, %s, %s )", (int) $x['id'], (int) $p['user_id'], (int) $p['rep_id'], cic_expo_person_email( $p['email'] ), mb_substr( (string) $p['name'], 0, 190 ), implode( ',', $groups ), wp_json_encode( $rate ? cic_expo_survey_items( $p, $chosen ) : [] ), gmdate( 'Y-m-d H:i:s', $now ) ) );
				if ( false === $ok ) {
					$fail = '' !== (string) $wpdb->last_error ? (string) $wpdb->last_error : 'insert failed';
					break;
				}
				if ( $ok > 0 ) {
					$made[] = (int) $wpdb->insert_id;
				}
			}
			$wpdb->suppress_errors( $sup );
			if ( '' === $fail ) {
				$claimed                            = $x;
				$claimed['settings']['survey_sent'] = $now; // the date the email's closing date counts from
				foreach ( cic_expo_survey_rows( (int) $x['id'] ) as $row ) {
					$q = cic_expo_survey_mail( 'expo_survey', $row, $claimed );
					if ( null === $q ) { // an email not queued is a failed send: the transaction takes back the ones queued
						$fail = 'an email couldn’t be queued';
						break;
					}
					$n += $q ? 1 : 0;
				}
			}
			if ( '' !== $fail ) { // survey_sent isn't claimed: the next hourly run tries again from clean
				if ( $made ) {
					$wpdb->query( "DELETE FROM $t WHERE id IN ( " . implode( ',', $made ) . ' )' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- own table; the ids are ints
				}
				return new WP_Error( 'cic_expo_survey_failed', $fail );
			}
			$own = $x['settings']['survey'] ?? null;
			return is_array( $own ) && $own ? [] : [ 'survey' => cic_expo_survey_global() ];
		}
	);
	if ( ! $e ) {
		if ( '' !== $fail ) {
			cic_log( 'expo_survey_failed', 0, 'Expo #' . (int) $expo['id'] . ': ' . $fail );
		}
		return 0;
	}
	cic_log( 'expo_survey_sent', 0, $e['title'] . ' (Expo #' . $e['id'] . '): ' . $n . ' emailed' );
	return $n;
}

/**
 * Send the survey's reminder (R9), once, 3 days after it went out: survey_reminded is claimed under the Expo's lock and
 * the rows with no answer are marked reminded; in the same locked step, and the claim's transaction, each gets one
 * expo_survey_reminder through the mail queue. Returns how many were queued.
 */
function cic_expo_survey_remind( array $expo, int $now ): int {
	$n = 0;
	$e = cic_expo_milestone_claim(
		(int) $expo['id'],
		'survey_reminded',
		$now,
		fn( $x ) => cic_expo_survey_remind_due( $now, (int) ( $x['settings']['survey_sent'] ?? 0 ) ),
		function ( $x ) use ( $now, &$n ) {
			global $wpdb;
			$rows = cic_expo_survey_rows( (int) $x['id'], true );
			if ( $rows ) {
				$t   = cic_expo_tables()['surveys'];
				$ids = implode( ',', array_map( 'intval', array_column( $rows, 'id' ) ) );
				$wpdb->query( $wpdb->prepare( "UPDATE $t SET reminded = %s WHERE id IN ( $ids )", gmdate( 'Y-m-d H:i:s', $now ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; ids are ints
			}
			foreach ( $rows as $row ) {
				$q = cic_expo_survey_mail( 'expo_survey_reminder', $row, $x );
				if ( null === $q ) { // not queued: nothing is claimed, and the next hourly run tries again
					return new WP_Error( 'cic_expo_survey_failed', 'a reminder couldn’t be queued' );
				}
				$n += $q ? 1 : 0;
			}
			return [];
		}
	);
	if ( ! $e ) {
		return 0;
	}
	cic_log( 'expo_survey_reminded', 0, $e['title'] . ' (Expo #' . $e['id'] . '): ' . $n . ' emailed' );
	return $n;
}

/* ---------- Answering (R6, R9) ---------- */

/**
 * One survey row: id, expo_id, user_id, rep_id, email, name, groups (in CIC_EXPO_SURVEY_GROUPS order), items (the item
 * ids snapshotted when it was sent) and sent, reminded and answered as Unix times (0 = not yet). Null when there's none.
 */
function cic_expo_survey_row_get( int $id ): ?array {
	global $wpdb;
	$t = cic_expo_tables()['surveys'];
	$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
	if ( ! $r ) {
		return null;
	}
	$ts    = static fn( $v ): int => $v ? (int) strtotime( $v . ' UTC' ) : 0;
	$items = json_decode( (string) $r['items'], true );
	return [
		'id'       => (int) $r['id'],
		'expo_id'  => (int) $r['expo_id'],
		'user_id'  => (int) $r['user_id'],
		'rep_id'   => (int) $r['rep_id'],
		'email'    => (string) $r['email'],
		'name'     => (string) $r['name'],
		'groups'   => array_values( array_intersect( CIC_EXPO_SURVEY_GROUPS, explode( ',', (string) $r['grps'] ) ) ),
		'items'    => is_array( $items ) ? array_values( array_map( 'intval', $items ) ) : [],
		'sent'     => $ts( $r['sent'] ),
		'reminded' => $ts( $r['reminded'] ),
		'answered' => $ts( $r['answered'] ),
	];
}

/**
 * The survey row a signed link is for, or the WP_Error every bad link gets: the same 403 (cic_expo_survey_bad) for an
 * unknown id and a wrong signature. A valid link always works; each failure counts against this IP, and once 30 have
 * failed in an hour the answer is 429 (cic_expo_slow) instead.
 *
 * @return array|WP_Error
 */
function cic_expo_survey_find( int $id, string $sig ) {
	$row = $id > 0 ? cic_expo_survey_row_get( $id ) : null;
	if ( $row && cic_verify( 'expo-survey|' . $row['id'] . '|' . $row['email'], $sig ) ) {
		return $row;
	}
	return cic_expo_survey_bad( ! cic_rate_ok( 'expo_survey_bad', 30, HOUR_IN_SECONDS ) );
}

/** The survey row a signed link is for, or null (cic_expo_survey_find() without the error; a failure still counts). */
function cic_expo_survey_check( int $id, string $sig ): ?array {
	$row = cic_expo_survey_find( $id, $sig );
	return is_wp_error( $row ) ? null : $row;
}

/** What a bad survey link gets: 403, or 429 once this IP's tries are used up ($slow). */
function cic_expo_survey_bad( bool $slow = false ): WP_Error {
	if ( $slow ) {
		return new WP_Error( 'cic_expo_slow', 'Too many tries. Try again later.', [ 'status' => 429 ] );
	}
	return new WP_Error( 'cic_expo_survey_bad', 'That survey link isn’t valid. Use the link in your email.', [ 'status' => 403 ] );
}

/** The Program Items a survey row rates, as they are now: { id, title, format }, published items of its Expo only. */
function cic_expo_survey_row_items( array $row ): array {
	$out = [];
	foreach ( $row['items'] as $iid ) {
		$it = cic_expo_item( (int) $iid );
		if ( $it && $it['expo_id'] === (int) $row['expo_id'] && 'published' === $it['status'] ) {
			$out[] = [
				'id'     => $it['id'],
				'title'  => (string) $it['title'],
				'format' => (string) $it['format'],
			];
		}
	}
	return $out;
}

/** The questions a survey row is asked: its Expo's (frozen when sent) that meet its groups, each once. */
function cic_expo_survey_row_questions( array $row, array $expo ): array {
	return cic_expo_survey_for( cic_expo_survey_questions( $expo ), $row['groups'] );
}

/**
 * What the survey page needs (GET changes nothing): expo (its title), name, done, closed (30 days after sending), and
 * the questions ({ id, type, label, options, required }) and items to rate ({ id, title, format }); both are empty once
 * it's done or closed.
 */
function cic_expo_survey_view( array $row ): array {
	$expo   = cic_expo_get( (int) $row['expo_id'] );
	$done   = (int) $row['answered'] > 0;
	$closed = ! cic_expo_survey_open( time(), (int) $row['sent'] );
	$open   = $expo && ! $done && ! $closed;
	return [
		'expo'      => (string) ( $expo['title'] ?? '' ),
		'name'      => (string) $row['name'],
		'done'      => $done,
		'closed'    => $closed,
		'questions' => $open ? array_map(
			static fn( array $q ): array => [
				'id'       => (string) $q['id'],
				'type'     => (string) $q['type'],
				'label'    => (string) $q['label'],
				'options'  => array_values( (array) ( $q['options'] ?? [] ) ),
				'required' => ! empty( $q['required'] ),
			],
			cic_expo_survey_row_questions( $row, $expo )
		) : [],
		'items'     => $open ? cic_expo_survey_row_items( $row ) : [],
	];
}

/**
 * Save one survey's answers, once, under its lock: an answers row for each question answered (with its wording and type
 * as they are now) and one for each Program Item rated (q_id item, q_type rating, the item's title as the wording); then
 * the row is marked answered. Each value goes through cic_rev_survey_value(); ratings are kept only for the row's own
 * items, as 1–5. Returns true, or a WP_Error: 409 cic_expo_survey_done once answered, 410 cic_expo_survey_closed 30 days
 * after sending, 400 with the required questions left out, 503 cic_expo_busy when the lock stayed busy, 500
 * cic_expo_survey_failed when a write failed (then nothing is kept and the row stays unanswered).
 *
 * @param array $answers question id => value.
 * @param array $ratings item id => 1–5.
 * @return true|WP_Error
 */
function cic_expo_survey_save( array $row, array $answers, array $ratings ) {
	global $wpdb;
	$key = 'expo_survey_' . (int) $row['id'];
	if ( ! cic_lock( $key, 5 ) ) {
		return new WP_Error( 'cic_expo_busy', 'Try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		$cur  = cic_expo_survey_row_get( (int) $row['id'] );
		$expo = $cur ? cic_expo_get( $cur['expo_id'] ) : null;
		if ( ! $cur || ! $expo ) {
			return cic_expo_survey_bad();
		}
		if ( $cur['answered'] > 0 ) {
			return new WP_Error( 'cic_expo_survey_done', 'You’ve already sent your answers. Thank you.', [ 'status' => 409 ] );
		}
		if ( ! cic_expo_survey_open( time(), $cur['sent'] ) ) {
			return new WP_Error( 'cic_expo_survey_closed', 'This survey closed 30 days after it was sent, so it takes no more answers.', [ 'status' => 410 ] );
		}
		$keep   = [];
		$fields = [];
		foreach ( cic_expo_survey_row_questions( $cur, $expo ) as $q ) {
			$v = cic_rev_survey_value( $q, $answers[ $q['id'] ] ?? '' );
			if ( null === $v ) {
				if ( ! empty( $q['required'] ) ) {
					$fields[ $q['id'] ] = 'Please answer this one.';
				}
				continue;
			}
			$keep[] = [ (string) $q['id'], (string) $q['label'], (string) $q['type'], 0, $v ];
		}
		if ( $fields ) {
			return cic_bad( 'Please answer the questions marked required.', $fields );
		}
		foreach ( cic_expo_survey_row_items( $cur ) as $it ) {
			$v = cic_rev_survey_value( [ 'type' => 'rating' ], $ratings[ $it['id'] ] ?? '' );
			if ( null !== $v ) {
				$keep[] = [ 'item', $it['title'], 'rating', $it['id'], $v ];
			}
		}
		// All or nothing: the answers and `answered` in one transaction. If a write fails, nothing is kept (the rows already
		// written are deleted too, for a table without transactions) and the person can send again.
		$t   = cic_expo_tables();
		$now = current_time( 'mysql', true );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
		$wpdb->query( 'START TRANSACTION' );
		try {
			$ok = true;
			foreach ( $keep as [ $qid, $label, $type, $item, $v ] ) {
				$ok = false !== $wpdb->insert(
					$t['answers'],
					[
						'expo_id'   => $cur['expo_id'],
						'survey_id' => $cur['id'],
						'q_id'      => substr( $qid, 0, 24 ),
						'q_label'   => mb_substr( $label, 0, 255 ),
						'q_type'    => $type,
						'item_id'   => $item,
						'value'     => $v,
						'at'        => $now,
					]
				);
				if ( ! $ok ) {
					break;
				}
			}
			$ok = $ok && 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$t['surveys']} SET answered = %s WHERE id = %d AND answered IS NULL", $now, $cur['id'] ) );
		} catch ( Throwable $ex ) {
			$ok = false; // anything unexpected mid-way is a failed save too: rolled back below
		}
		if ( ! $ok ) {
			$wpdb->query( 'ROLLBACK' );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t['answers']} WHERE survey_id = %d", $cur['id'] ) ); // unanswered until now: every row is this attempt's
			return new WP_Error( 'cic_expo_survey_failed', 'Your answers couldn’t be saved. Please send them again.', [ 'status' => 500 ] );
		}
		$wpdb->query( 'COMMIT' );
		// phpcs:enable
		return true;
	} finally {
		cic_unlock( $key );
	}
}

/** Every 1–5 rating one Program Item was given in its Expo's survey. */
function cic_expo_item_ratings( int $expo_id, int $item_id ): array {
	global $wpdb;
	$t = cic_expo_tables()['answers'];
	return (array) $wpdb->get_col( $wpdb->prepare( "SELECT value FROM $t WHERE expo_id = %d AND q_id = 'item' AND item_id = %d", $expo_id, $item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table
}

/**
 * A presenter's averages (R8): each published Program Item they present (cic_expo_roles(): presenters, and Panelists and
 * moderators who accepted) as { id, title, format, count, average }, the average only from 3 ratings. [] until the
 * survey has gone out.
 */
function cic_expo_presenter_ratings( int $uid, array $expo ): array {
	if ( ! $uid || (int) ( $expo['settings']['survey_sent'] ?? 0 ) <= 0 ) {
		return [];
	}
	$out = [];
	foreach ( array_keys( cic_expo_roles( (int) $expo['id'], $uid, cic_expo_verified_email( $uid ) ) ) as $iid ) {
		$it = cic_expo_item( (int) $iid );
		if ( $it ) {
			$out[] = [
				'id'     => $it['id'],
				'title'  => (string) $it['title'],
				'format' => (string) $it['format'],
			] + cic_expo_rating_summary( cic_expo_item_ratings( (int) $expo['id'], $it['id'] ), 3 );
		}
	}
	return $out;
}

/* ---------- Results, for staff ---------- */

/** One answer's summary for staff: the average for ratings, counts for yes/no and choice, null for text. */
function cic_expo_survey_summary( array $q, array $values ) {
	switch ( $q['type'] ) {
		case 'rating':
			return cic_expo_rating_summary( $values, 1 )['average'];
		case 'yesno':
			$opts = [ 'yes', 'no' ];
			break;
		case 'choice':
			$opts = (array) ( $q['options'] ?? [] );
			break;
		default:
			return null;
	}
	$out = array_fill_keys( $opts, 0 );
	foreach ( $values as $v ) {
		if ( isset( $out[ $v ] ) ) {
			++$out[ $v ];
		}
	}
	return $out;
}

/**
 * An Expo's survey results: sent (rows), answered, reminded_at (Unix, or null), questions ({ id, label, type, n,
 * summary }, in the Expo's order), items ({ id, title, count, average }, averages from 1 rating) and rows (every answer:
 * name, email, groups, question, item, answer, at), by person then as answered.
 */
function cic_expo_survey_results( int $expo_id ): array {
	global $wpdb;
	$expo = cic_expo_get( $expo_id );
	$t    = cic_expo_tables();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own tables
	$surveys = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, items, answered FROM {$t['surveys']} WHERE expo_id = %d", $expo_id ), ARRAY_A );
	$answers = (array) $wpdb->get_results( $wpdb->prepare( "SELECT a.q_id, a.q_label, a.q_type, a.item_id, a.value, a.at, s.name, s.email, s.grps FROM {$t['answers']} a JOIN {$t['surveys']} s ON s.id = a.survey_id WHERE a.expo_id = %d ORDER BY s.name, s.id, a.id", $expo_id ), ARRAY_A );
	// phpcs:enable
	$by_q    = [];
	$by_item = []; // item id => [ title as rated, ratings ]
	foreach ( $surveys as $s ) {
		foreach ( (array) json_decode( (string) $s['items'], true ) as $iid ) {
			$by_item[ (int) $iid ] = $by_item[ (int) $iid ] ?? [ '', [] ];
		}
	}
	$rows = [];
	foreach ( $answers as $a ) {
		$iid = (int) $a['item_id'];
		if ( 'item' === $a['q_id'] && $iid ) {
			$by_item[ $iid ]      = $by_item[ $iid ] ?? [ '', [] ];
			$by_item[ $iid ][0]   = (string) $a['q_label'];
			$by_item[ $iid ][1][] = (string) $a['value'];
		} else {
			$by_q[ $a['q_id'] ][] = (string) $a['value'];
		}
		$rows[] = [
			'name'     => (string) $a['name'],
			'email'    => (string) $a['email'],
			'groups'   => array_values( array_intersect( CIC_EXPO_SURVEY_GROUPS, explode( ',', (string) $a['grps'] ) ) ),
			'question' => 'item' === $a['q_id'] && $iid ? 'Program Item rating' : (string) $a['q_label'],
			'item'     => 'item' === $a['q_id'] && $iid ? (string) $a['q_label'] : '',
			'answer'   => (string) $a['value'],
			'at'       => (int) strtotime( $a['at'] . ' UTC' ),
		];
	}
	$questions = [];
	foreach ( $expo ? cic_expo_survey_questions( $expo ) : [] as $q ) {
		$vals        = $by_q[ $q['id'] ] ?? [];
		$questions[] = [
			'id'      => (string) $q['id'],
			'label'   => (string) $q['label'],
			'type'    => (string) $q['type'],
			'n'       => count( $vals ),
			'summary' => cic_expo_survey_summary( $q, $vals ),
		];
	}
	$items = [];
	foreach ( $by_item as $iid => [ $title, $vals ] ) {
		$it      = cic_expo_item( $iid );
		$items[] = [
			'id'    => $iid,
			'title' => $it ? (string) $it['title'] : ( '' !== $title ? $title : '(removed item)' ),
		] + cic_expo_rating_summary( $vals, 1 );
	}
	usort( $items, static fn( $a, $b ) => strcasecmp( $a['title'], $b['title'] ) );
	$reminded = (int) ( $expo['settings']['survey_reminded'] ?? 0 );
	return [
		'sent'        => count( $surveys ),
		'answered'    => count( array_filter( array_column( $surveys, 'answered' ) ) ),
		'reminded_at' => $reminded > 0 ? $reminded : null,
		'questions'   => $questions,
		'items'       => $items,
		'rows'        => $rows,
	];
}

/** A question's summary as staff read it: "Average 4.3", "Yes 3 · No 1", "Lunch 2 · Coffee 0", or '' for text. */
function cic_expo_survey_summary_text( array $q ): string {
	$s = $q['summary'];
	if ( 'rating' === $q['type'] ) {
		return null === $s ? '' : 'Average ' . number_format_i18n( (float) $s, 1 );
	}
	if ( ! is_array( $s ) ) {
		return '';
	}
	$parts = [];
	foreach ( $s as $opt => $n ) {
		$parts[] = ( 'yesno' === $q['type'] ? ucfirst( (string) $opt ) : (string) $opt ) . ' ' . (int) $n;
	}
	return implode( ' · ', $parts );
}

/** The groups of a person as staff read them: "Alumni, Exhibitors, Presenters". */
function cic_expo_survey_groups_text( array $groups ): string {
	return implode( ', ', array_map( 'cic_expo_survey_group_label', $groups ) );
}

/**
 * The status line of an Expo's survey: "Goes out <date> 9:00 am" before it's sent (or that it won't go out, once the
 * week it could go out in has passed), then "Sent <date> to n · m answered · reminder <date>" (the reminder's date, sent
 * or due).
 */
function cic_expo_survey_status( array $e, ?array $r = null ): string {
	$tz   = cic_ev_tz();
	$sent = (int) ( $e['settings']['survey_sent'] ?? 0 );
	if ( $sent <= 0 ) {
		$from = cic_expo_local_at( (int) $e['end_ts'], 1, 9, $tz );
		return time() < $from + 7 * DAY_IN_SECONDS ? 'Goes out ' . wp_date( 'D, M j', $from, $tz ) . ' 9:00 am' : 'Not sent: the week after the Expo when it could go out has passed.';
	}
	$r        = $r ?? cic_expo_survey_results( (int) $e['id'] );
	$reminder = (int) ( $e['settings']['survey_reminded'] ?? 0 );
	$reminder = $reminder > 0 ? $reminder : $sent + 3 * DAY_IN_SECONDS;
	return 'Sent ' . wp_date( 'D, M j', $sent, $tz ) . ' to ' . $r['sent'] . ' · ' . $r['answered'] . ' answered · reminder ' . wp_date( 'D, M j', $reminder, $tz );
}

/** The results under a sent survey: each question's summary, the item ratings, every answer, and the CSV. Echoes. */
function cic_expo_admin_survey_results( array $e, array $r ): void {
	$tz  = cic_ev_tz();
	$csv = wp_nonce_url(
		add_query_arg(
			[
				'action' => 'cic_expo_survey_csv',
				'expo'   => $e['id'],
			],
			admin_url( 'admin-post.php' )
		),
		'cic_expo_survey_csv'
	);
	echo '<h4>Answers by question</h4><div style="overflow-x:auto"><table class="widefat striped" id="expo-survey-questions"><thead><tr><th>Question</th><th>Answers</th><th>Summary</th></tr></thead><tbody>';
	foreach ( $r['questions'] as $q ) {
		echo '<tr><th scope="row">' . esc_html( $q['label'] ) . '</th><td>' . esc_html( $q['n'] . ( 1 === $q['n'] ? ' answer' : ' answers' ) ) . '</td><td>' . esc_html( cic_expo_survey_summary_text( $q ) ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
	echo '<h4>Program Item ratings</h4><div style="overflow-x:auto"><table class="widefat striped" id="expo-survey-items"><thead><tr><th>Program Item</th><th>Ratings</th><th>Average</th></tr></thead><tbody>';
	foreach ( $r['items'] as $it ) {
		echo '<tr><th scope="row">' . esc_html( $it['title'] ) . '</th><td>' . (int) $it['count'] . '</td><td>' . esc_html( null === $it['average'] ? '—' : number_format_i18n( (float) $it['average'], 1 ) ) . '</td></tr>';
	}
	if ( ! $r['items'] ) {
		echo '<tr><td colspan="3">No Program Items to rate.</td></tr>';
	}
	echo '</tbody></table></div>';
	echo '<h4>Every answer</h4><div style="overflow-x:auto"><table class="widefat striped" id="expo-survey-answers"><thead><tr><th>Name</th><th>Email</th><th>Groups</th><th>Question</th><th>Program Item</th><th>Answer</th><th>Answered at</th></tr></thead><tbody>';
	foreach ( $r['rows'] as $a ) {
		echo '<tr><td>' . esc_html( $a['name'] ) . '</td><td>' . esc_html( $a['email'] ) . '</td><td>' . esc_html( cic_expo_survey_groups_text( $a['groups'] ) ) . '</td><td>' . esc_html( $a['question'] ) . '</td><td>' . esc_html( $a['item'] ) . '</td><td style="white-space:pre-wrap">' . esc_html( $a['answer'] ) . '</td><td>' . esc_html( wp_date( 'M j, g:i a', $a['at'], $tz ) ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
	if ( ! $r['rows'] ) {
		echo '<p>No answers yet.</p>';
	}
	echo '<p><a class="button" id="expo-survey-csv" href="' . esc_url( $csv ) . '">Download answers CSV</a></p>';
}

/** Download answers CSV: one row per answer (item ratings included), with a BOM, every cell through cic_csv_safe(). */
function cic_expo_survey_csv( int $expo_id ): void {
	$e = cic_expo_get( $expo_id );
	if ( ! $e ) {
		return;
	}
	$tz = cic_ev_tz();
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="illinois-design-expo-survey-' . wp_date( 'Y-m-d', $e['start_ts'], $tz ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // so a spreadsheet reads it as UTF-8
	fputcsv( $out, [ 'Name', 'Email', 'Groups', 'Question', 'Program Item', 'Answer', 'Answered at' ] );
	foreach ( cic_expo_survey_results( $expo_id )['rows'] as $a ) {
		fputcsv( $out, array_map( 'cic_csv_safe', [ $a['name'], $a['email'], cic_expo_survey_groups_text( $a['groups'] ), $a['question'], $a['item'], $a['answer'], wp_date( 'Y-m-d H:i', $a['at'], $tz ) ] ) );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output
}

add_action(
	'admin_post_cic_expo_survey_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_expo_survey_csv' );
		$id = absint( $_GET['expo'] ?? 0 );
		if ( ! cic_expo_get( $id ) ) {
			wp_die( 'No such Expo.', 'Careers &amp; Industry', [ 'response' => 404 ] );
		}
		cic_expo_survey_csv( $id );
		exit;
	}
);

/**
 * The hourly job: for each published or past Expo, the day-before email, the Expo Survey and its reminder, each when its
 * rule is due and its milestone unset (each sender claims it again under the Expo's lock, so overlapping runs send once).
 * Returns how many Expos each went out for.
 *
 * @param int $now Unix timestamp.
 */
function cic_expo_hourly_tick( int $now ): array {
	$out = [
		'day_before' => 0,
		'survey'     => 0,
		'reminder'   => 0,
	];
	$tz  = cic_ev_tz();
	foreach ( cic_expo_all() as $e ) {
		if ( ! in_array( $e['status'], [ 'published', 'past' ], true ) ) {
			continue;
		}
		$s = $e['settings'];
		if ( empty( $s['day_before_sent'] ) && cic_expo_day_before_due( $now, (int) $e['start_ts'], $tz ) && cic_expo_day_before_send( $e, $now ) > 0 ) {
			++$out['day_before'];
		}
		if ( empty( $s['survey_sent'] ) && cic_expo_survey_due( $now, (int) $e['end_ts'], $tz ) && cic_expo_survey_send( $e, $now ) > 0 ) {
			++$out['survey'];
		}
		if ( ! empty( $s['survey_sent'] ) && empty( $s['survey_reminded'] ) && cic_expo_survey_remind_due( $now, (int) $s['survey_sent'] ) && cic_expo_survey_remind( $e, $now ) > 0 ) {
			++$out['reminder'];
		}
	}
	return $out;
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

/* ---------- Personal data (R14) ---------- */

/**
 * Erase one person's Expo Survey rows (answers first, then the rows) and Return Invitation rows, by account and by
 * $email, lowercased (never by the account's own address, which the caller leaves out when it was never proved). Each Expo is changed under its own lock, one at a time. $must (account deletion) goes ahead past a
 * busy Expo; otherwise a busy Expo is left as it was and $busy is set. The opt-out meta is not touched.
 *
 * @return int Rows removed (surveys and returns).
 */
function cic_expo_erase_after( string $email, int $uid, bool $must = false, ?bool &$busy = null ): int {
	global $wpdb;
	$t     = cic_expo_tables();
	$busy  = false;
	$mails = array_values( array_filter( [ cic_expo_person_email( $email ) ] ) ); // only the address given: '' when the account never proved it owns its own
	$in    = implode( ',', array_fill( 0, max( 1, count( $mails ) ), '%s' ) );
	$args  = array_merge( [ $uid, $uid ], $mails ? $mails : [ '' ] );
	$where = "( %d > 0 AND user_id = %d ) OR ( email <> '' AND email IN ( $in ) )";
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- own tables
	$ids = array_map(
		'intval',
		array_unique(
			array_merge(
				(array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT expo_id FROM {$t['surveys']} WHERE $where", $args ) ),
				$uid ? (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT expo_id FROM {$t['returns']} WHERE user_id = %d", $uid ) ) : []
			)
		)
	);
	$n   = 0;
	foreach ( $ids as $expo_id ) {
		$work = function () use ( $wpdb, $t, $expo_id, $where, $args, $uid, &$n ) {
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t['surveys']} WHERE expo_id = %d AND ( $where )", array_merge( [ $expo_id ], $args ) ) ) as $sid ) {
				$wpdb->delete( $t['answers'], [ 'survey_id' => (int) $sid ] );
				$n += (int) $wpdb->delete( $t['surveys'], [ 'id' => (int) $sid ] );
			}
			if ( $uid ) {
				$n += (int) $wpdb->delete(
					$t['returns'],
					[
						'expo_id' => $expo_id,
						'user_id' => $uid,
					]
				);
			}
			return true;
		};
		$done = cic_expo_locked( $expo_id, $work );
		if ( is_wp_error( $done ) ) {
			if ( $must ) {
				$work();
			} else {
				$busy = true;
			}
		}
	}
	// phpcs:enable
	return $n;
}
