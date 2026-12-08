<?php
/**
 * Events on the site: Duplicate and the Series. Duplicate makes a Draft copy of an Event (S1), with no date but the
 * original's time of day in its form (S2); the original and its copies share a Series ID, cic_ev_series (S3).
 */
defined( 'ABSPATH' ) || exit;

/**
 * PURE. S3: the Series an Event's copy joins: the Event's own ($current) when it has one, else a new one named after the
 * Event, s<$post_id>. A new Series must be new: when another Event (in any state, the Trash included) already carries
 * s<$post_id> ($taken: the Event was unlinked from the Series it started), it is named after the copy, s<$copy_id>,
 * which nothing can carry yet.
 */
function cic_event_series_id( int $post_id, string $current, bool $taken = false, int $copy_id = 0 ): string {
	if ( '' !== $current ) {
		return $current;
	}
	return $taken && $copy_id > 0 ? 's' . $copy_id : 's' . $post_id;
}

/** Whether any Event but $except, in any state, the Trash included, carries the Series ID $series. */
function cic_event_series_taken( string $series, int $except ): bool {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'cic_ev_series' AND m.meta_value = %s AND p.post_type = 'ci_event' AND p.ID <> %d LIMIT 1", $series, $except ) );
}

/**
 * PURE. S2: the time of day a copy's form shows: from, to (H:i in $tz, '' for none) and allday. An original with a date
 * gives its own. One with no date yet (a copy not yet given one) gives the times its form keeps ($typed, its
 * _cic_ev_refused_in), only when it carries no refusal message ($refused): a refused form is not a fact. Nothing else is
 * ever taken from $typed, and a time that is not HH:MM is none.
 *
 * @return array{from: string, to: string, allday: bool}
 */
function cic_event_duplicate_times( array $facts, $typed, string $refused, DateTimeZone $tz ): array {
	if ( (int) ( $facts['start'] ?? 0 ) > 0 || '' !== $refused || ! is_array( $typed ) || ! $typed ) {
		$v = cic_event_form_values( $facts, $tz );
		return [
			'from'   => $v['from'],
			'to'     => $v['to'],
			'allday' => ! empty( $facts['allday'] ),
		];
	}
	$hm     = fn( string $k ) => isset( $typed[ $k ] ) && is_scalar( $typed[ $k ] ) && preg_match( '/^\d{2}:\d{2}$/', (string) $typed[ $k ] ) ? (string) $typed[ $k ] : '';
	$allday = isset( $typed['allday'] ) && is_scalar( $typed['allday'] ) && '' !== (string) $typed['allday'] && '0' !== (string) $typed['allday'];
	return [
		'from'   => $allday ? '' : $hm( 'from' ),
		'to'     => $allday ? '' : $hm( 'to' ),
		'allday' => $allday,
	];
}

/**
 * PURE. S1: the facts a copy gets, keyed without the cic_ev_ prefix, from the original's (cic_event_facts()): no date
 * (S2), the facts S1 copies and the Series. An allow-list: nothing else of the original (its key, Cancelled mark, earlier
 * addresses, refusals) can reach the copy. In the shape cic_event_save_facts() takes, plus series.
 */
function cic_event_duplicate_meta( array $facts, string $series ): array {
	return [
		'start'      => 0,
		'end'        => 0,
		'allday'     => ! empty( $facts['allday'] ),
		'loc'        => (string) ( $facts['loc'] ?? '' ),
		'desc'       => (string) ( $facts['desc'] ?? '' ),
		'type'       => (string) ( $facts['type'] ?? '' ),
		'aud'        => (string) ( $facts['aud'] ?? 'SP' ),
		'signup'     => ! empty( $facts['signup'] ),
		'cap'        => (int) ( $facts['cap'] ?? 0 ),
		'link'       => (string) ( $facts['link'] ?? '' ),
		'link_label' => (string) ( $facts['link_label'] ?? '' ),
		'booking'    => ! empty( $facts['booking'] ),
		'series'     => $series,
	];
}

/**
 * PURE. S2: what the copy's Details box shows, as the form posts it (the fields cic_event_form_typed() reads): no date,
 * the time of day $times (cic_event_duplicate_times()) and the other facts it was given. Kept in _cic_ev_refused_in
 * without a refusal message, so the box is filled and says nothing is wrong.
 *
 * @param array $times from, to, allday.
 */
function cic_event_duplicate_form( array $facts, array $times ): array {
	$on = fn( string $k ) => ! empty( $facts[ $k ] ) ? '1' : '';
	return [
		'date'       => '',
		'end_date'   => '',
		'from'       => (string) ( $times['from'] ?? '' ),
		'to'         => (string) ( $times['to'] ?? '' ),
		'allday'     => ! empty( $times['allday'] ) ? '1' : '',
		'loc'        => (string) ( $facts['loc'] ?? '' ),
		'desc'       => (string) ( $facts['desc'] ?? '' ),
		'type'       => (string) ( $facts['type'] ?? '' ),
		'aud'        => (string) ( $facts['aud'] ?? 'SP' ),
		'signup'     => $on( 'signup' ),
		'cap'        => (int) ( $facts['cap'] ?? 0 ) > 0 ? (string) (int) $facts['cap'] : '',
		'booking'    => $on( 'booking' ),
		'link'       => (string) ( $facts['link'] ?? '' ),
		'link_label' => '' !== (string) ( $facts['link'] ?? '' ) ? (string) ( $facts['link_label'] ?? '' ) : '',
	];
}

/**
 * PURE. S1: the booking settings of a Review Event that a copy carries (_cic_ev_rev_settings) until its own is made:
 * Slot length, gap, Event Format, reviews per student, when booking opens and closes, and approval, typed. Those it does
 * not have are left out (the defaults apply). Never the Event Zoom Link, which is each Review Event's own.
 */
function cic_event_duplicate_rev_settings( array $settings ): array {
	$out = [];
	foreach ( [ 'len', 'gap', 'format', 'per_student', 'book_days', 'close_hours', 'approve_all' ] as $k ) {
		if ( ! array_key_exists( $k, $settings ) ) {
			continue;
		}
		if ( 'format' === $k ) {
			$out[ $k ] = (string) $settings[ $k ];
		} elseif ( 'approve_all' === $k ) {
			$out[ $k ] = ! empty( $settings[ $k ] );
		} else {
			$out[ $k ] = (int) $settings[ $k ];
		}
	}
	return $out;
}

/** PURE. The Series cell on All events: how many dates the Series has, or a dash for an Event in none or alone in one (S3). */
function cic_event_series_cell( int $count ): string {
	return $count > 1 ? $count . ' dates' : '—';
}

/**
 * Duplicate an Event (S1–S3): a Draft with its title, free area and photo (the same attachment), the facts S1 copies and
 * no date, its own sign-up key, in the original's Series (the original joins one named after it when it had none), and
 * the original's ID in _cic_ev_dup_of (the Plan box preselects its plan's template). Its
 * Details box shows the original's time of day (S2). With booking on, it has no Review Event until it is Published (B1);
 * the original's booking settings travel with it. Staff only. Returns the copy's ID.
 *
 * @return int|WP_Error
 */
function cic_event_duplicate( int $id ) {
	$post = get_post( $id );
	if ( ! $post || 'ci_event' !== $post->post_type || in_array( $post->post_status, [ 'trash', 'auto-draft' ], true ) ) {
		return new WP_Error( 'cic_event', 'No such Event.' );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'cic_event', 'You can’t duplicate Events.' );
	}
	$facts = cic_event_facts( $id );
	$copy  = wp_insert_post(
		wp_slash(
			[
				'post_type'    => 'ci_event',
				'post_status'  => 'draft',
				'post_title'   => (string) $post->post_title,
				'post_content' => (string) $post->post_content,
				'post_author'  => get_current_user_id(),
			]
		),
		true
	);
	if ( is_wp_error( $copy ) || ! $copy ) {
		return new WP_Error( 'cic_event', 'The Event could not be duplicated. Try again.' );
	}
	$copy   = (int) $copy;
	$series = cic_event_series_id( $id, $facts['series'], '' === $facts['series'] && cic_event_series_taken( 's' . $id, $id ), $copy ); // known once the copy has its ID
	$times  = cic_event_duplicate_times( $facts, get_post_meta( $id, '_cic_ev_refused_in', true ), (string) get_post_meta( $id, '_cic_ev_refused', true ), cic_ev_tz() );
	cic_event_save_facts( $copy, cic_event_duplicate_meta( $facts, $series ) );
	update_post_meta( $copy, 'cic_ev_series', $series );
	update_post_meta( $copy, 'cic_ev_key', cic_event_key( $copy ) );
	update_post_meta( $copy, '_cic_ev_dup_of', $id ); // the Plan box preselects this Event's plan template first
	update_post_meta( $copy, '_cic_ev_refused_in', wp_slash( cic_event_duplicate_form( $facts, $times ) ) );
	$thumb = (int) get_post_thumbnail_id( $post );
	if ( $thumb > 0 ) {
		set_post_thumbnail( $copy, $thumb );
	}
	if ( $facts['booking'] ) {
		$row = cic_event_rev( $id );
		$set = $row ? (array) $row['settings'] : get_post_meta( $id, '_cic_ev_rev_settings', true ); // a copy not yet Published passes on what it carries
		$set = is_array( $set ) ? cic_event_duplicate_rev_settings( $set ) : [];
		if ( $set ) {
			update_post_meta( $copy, '_cic_ev_rev_settings', $set );
		}
	}
	if ( '' === $facts['series'] ) {
		update_post_meta( $id, 'cic_ev_series', $series );
	}
	cic_log( 'event_duplicated', 0, (string) $post->post_title . ' (#' . $id . ') as #' . $copy . ', Series ' . $series );
	cic_ev_site_bust();
	return $copy;
}

/** Take one Event out of its Series (S3). The others stay in it; a Series left with one Event is just that Event. */
function cic_event_series_unlink( int $id ): void {
	if ( 'ci_event' !== get_post_type( $id ) ) {
		return;
	}
	delete_post_meta( $id, 'cic_ev_series' );
	cic_ev_site_bust();
}

/**
 * The Events of a Series, in any state but the Trash, earliest first and those with no date yet last; without $except.
 *
 * @return WP_Post[]
 */
function cic_event_series_members( string $series, int $except = 0 ): array {
	if ( ! preg_match( '/^s\d+$/', $series ) ) {
		return [];
	}
	$posts = get_posts(
		[
			'post_type'      => 'ci_event',
			'post_status'    => [ 'publish', 'future', 'draft', 'pending', 'private' ],
			'posts_per_page' => -1,
			'meta_key'       => 'cic_ev_series', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $series, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'post__not_in'   => $except > 0 ? [ $except ] : [],
			'no_found_rows'  => true,
		]
	);
	$start = fn( WP_Post $p ) => (int) get_post_meta( (int) $p->ID, 'cic_ev_start', true );
	usort( $posts, fn( $a, $b ) => [ 0 === $start( $a ), $start( $a ), (int) $a->ID ] <=> [ 0 === $start( $b ), $start( $b ), (int) $b->ID ] );
	return $posts;
}

/**
 * The hidden fields of a Duplicate or Unlink form ($action duplicate|unlink), posting to admin-post.php. The nonce is
 * written by hand, as the Restore form's is: wp_nonce_field() would repeat the editor's id="_wpnonce".
 */
function cic_event_series_fields( string $action, int $id ): string {
	return '<input type="hidden" name="action" value="cic_event_' . esc_attr( $action ) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'cic_event_' . $action . '_' . $id ) ) . '">';
}

/** A Duplicate button in a form of its own (All events' row). */
function cic_event_duplicate_button( int $id, string $class = 'button' ): string {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . cic_event_series_fields( 'duplicate', $id ) . '<button type="submit" class="' . esc_attr( $class ) . '">Duplicate</button></form>';
}

/**
 * In the Details box: the Duplicate button (any saved Event) and, for an Event in a Series, the Series row: the other
 * Events of it (the title when it differs, when, state, a link to edit) and Unlink from this Series. The box sits inside
 * the editor's own form, so the buttons submit forms printed in the page's footer.
 */
function cic_event_series_box( WP_Post $post, string $part ): void {
	$id = (int) $post->ID;
	if ( 'auto-draft' === $post->post_status || 'trash' === $post->post_status ) {
		return;
	}
	if ( 'button' === $part ) {
		$GLOBALS['cic_event_series_forms']['duplicate'] = $id;
		echo '<p><button type="submit" class="button" form="cic-ev-duplicate-' . (int) $id . '">Duplicate</button> <span class="description">A Draft copy with no date, in the same Series.</span></p>';
		return;
	}
	$series = (string) get_post_meta( $id, 'cic_ev_series', true );
	if ( '' === $series ) {
		return;
	}
	$GLOBALS['cic_event_series_forms']['unlink'] = $id;
	$tz    = cic_ev_tz();
	$now   = time();
	$items = [];
	foreach ( cic_event_series_members( $series, $id ) as $m ) {
		$f       = cic_event_facts( (int) $m->ID );
		$when    = $f['start'] > 0 ? cic_event_when( $f['start'], max( $f['end'], $f['start'] ), $f['allday'], $now, $tz )['text'] : 'No date yet';
		$title   = (string) $m->post_title !== (string) $post->post_title ? ( '' !== $m->post_title ? $m->post_title : '(no title)' ) . ', ' : '';
		$state   = ucfirst( cic_event_state( (string) $m->post_status, $f['end'], $now, $f['cancelled'] > 0 ) );
		$items[] = '<li><a href="' . esc_url( (string) get_edit_post_link( $m->ID, 'raw' ) ) . '">' . esc_html( $title . $when ) . '</a> · ' . esc_html( $state ) . '</li>';
	}
	echo '<tr><th scope="row">Series</th><td>';
	echo $items ? '<ul style="margin:0 0 8px">' . implode( '', $items ) . '</ul>' : '<p class="description">No other Events are in this Series.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each item is escaped above
	echo '<button type="submit" class="button" form="cic-ev-unlink-' . (int) $id . '">Unlink from this Series</button></td></tr>';
}

/* The Details box's Duplicate and Unlink buttons submit these forms, printed after the editor's own form (forms cannot nest). */
add_action(
	'admin_footer',
	function () {
		foreach ( (array) ( $GLOBALS['cic_event_series_forms'] ?? [] ) as $action => $id ) {
			echo '<form id="cic-ev-' . esc_attr( $action ) . '-' . (int) $id . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" hidden>' . cic_event_series_fields( (string) $action, (int) $id ) . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the fields are escaped where they are built
		}
	}
);

/* Duplicate and Unlink: POSTs, staff only, each with its own nonce per Event. */
add_action(
	'admin_post_cic_event_duplicate',
	function () {
		if ( 'POST' !== strtoupper( sanitize_key( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) { // a new Event each time: never from a link
			wp_die( 'Use the Duplicate button to duplicate an Event.', '', [ 'response' => 405 ] );
		}
		$id = absint( $_POST['id'] ?? 0 );
		check_admin_referer( 'cic_event_duplicate_' . $id );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You can’t duplicate Events.' );
		}
		$copy = cic_event_duplicate( $id );
		if ( is_wp_error( $copy ) ) {
			cic_event_flash( $copy->get_error_message(), false );
			wp_safe_redirect( cic_admin_url( 'cic-events', 'events' ) );
			exit;
		}
		cic_event_flash( 'Duplicated. Give this one its date, then publish it.', true, $copy );
		wp_safe_redirect( (string) get_edit_post_link( $copy, 'raw' ) );
		exit;
	}
);
add_action(
	'admin_post_cic_event_unlink',
	function () {
		if ( 'POST' !== strtoupper( sanitize_key( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			wp_die( 'Use the Unlink from this Series button.', '', [ 'response' => 405 ] );
		}
		$id = absint( $_POST['id'] ?? 0 );
		check_admin_referer( 'cic_event_unlink_' . $id );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You can’t change Events.' );
		}
		if ( 'ci_event' !== get_post_type( $id ) ) {
			cic_event_flash( 'No such Event.', false );
			wp_safe_redirect( cic_admin_url( 'cic-events', 'events' ) );
			exit;
		}
		cic_event_series_unlink( $id );
		cic_event_flash( 'Unlinked from its Series.', true, $id );
		wp_safe_redirect( (string) get_edit_post_link( $id, 'raw' ) );
		exit;
	}
);
