<?php
/**
 * Events on the site: the Details box and its save.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes_ci_event',
	function () {
		add_meta_box( 'cic_event_details', 'Details', 'cic_event_details_box', 'ci_event', 'normal', 'high' );
	}
);

/**
 * PURE. The Details box of a new Event opened with a preset (?cic_new=): 'review', from Add a Review Event on the staff
 * Review Events list, is a Portfolio Reviews Event with booking on (and so no ordinary sign-up). Only a new Event
 * ($post_status auto-draft) takes it, and only as what the form shows: nothing is saved until staff save.
 */
function cic_event_preset( array $facts, string $preset, string $post_status ): array {
	if ( 'review' !== $preset || 'auto-draft' !== $post_status ) {
		return $facts;
	}
	return array_merge(
		$facts,
		[
			'type'    => 'reviews',
			'booking' => true,
			'signup'  => false,
		]
	);
}

function cic_event_details_box( $post ) {
	$f     = cic_event_preset( cic_event_facts( (int) $post->ID ), sanitize_key( wp_unslash( $_GET['cic_new'] ?? '' ) ), (string) $post->post_status ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only fills the form of a new Event
	$tz    = cic_ev_tz();
	$state = cic_event_state( (string) $post->post_status, $f['end'], time(), $f['cancelled'] > 0 );
	$v     = cic_event_form_values( $f, $tz );
	$typed = get_post_meta( (int) $post->ID, '_cic_ev_refused_in', true );
	if ( is_array( $typed ) && $typed ) { // P12: a refused save shows what was typed until a save goes through
		$form = cic_event_form_typed( $f, $typed );
		$f    = $form['facts'];
		$v    = $form['values'];
	}
	wp_nonce_field( 'cic_event_details', 'cic_event_nonce' );
	echo '<p style="margin:8px 0 0"><a href="' . esc_url( cic_admin_url( 'cic-events', 'events' ) ) . '">← Back to all events</a></p>';
	cic_event_flash_show( true, (int) $post->ID ); // what Duplicate or Unlink said about this Event
	$refused = (string) get_post_meta( (int) $post->ID, '_cic_ev_refused', true );
	if ( '' !== $refused ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( $refused ) . '</p></div>';
	}
	$notice = '';
	if ( 'published' === $state ) { // an Event with a Review Event says who gets updated invites (B4), any other who is emailed
		$notice = cic_event_rev( (int) $post->ID ) ? cic_event_change_notice_rev( cic_event_people( (int) $post->ID ) ) : cic_event_change_notice( cic_event_people( (int) $post->ID ) );
	}
	if ( '' !== $notice ) {
		echo '<div class="notice notice-info inline"><p>' . esc_html( $notice ) . '</p></div>';
	}
	if ( 'cancelled' === $state ) {
		echo '<div class="notice notice-warning inline"><p>Cancelled on ' . esc_html( wp_date( 'F j, Y', $f['cancelled'], $tz ) ) . '. ' . esc_html( cic_event_mailed_says( $f['cancel_mailed'] ) ) . ' ';
		if ( cic_event_can_restore( true, $f['cancel_mailed'] ) ) {
			// the box sits inside the editor's own form, so the button submits a form printed after it, in the page's footer
			$GLOBALS['cic_event_restore_form'] = (int) $post->ID;
			echo '<button type="submit" class="button" form="cic-ev-restore-' . (int) $post->ID . '">Restore</button>';
		} else {
			echo esc_html( CIC_EVENT_NO_RESTORE );
		}
		echo '</p></div>';
	} elseif ( 'published' === $state ) {
		echo '<p><a href="' . esc_url( cic_admin_url( 'cic-events', 'events', [ 'cancel' => (int) $post->ID ] ) ) . '">Cancel this Event…</a></p>';
	}
	cic_event_series_box( $post, 'button' );
	echo '<table class="form-table" role="presentation"><tbody>';
	echo '<tr><th scope="row"><label for="cic-ev-date">Date</label></th><td><input type="date" id="cic-ev-date" name="cic_ev[date]" value="' . esc_attr( $v['date'] ) . '"> <label for="cic-ev-end-date">End date</label> <input type="date" id="cic-ev-end-date" name="cic_ev[end_date]" value="' . esc_attr( $v['end_date'] ) . '"> <span class="description">Optional, for an Event that runs more than one day.</span></td></tr>';
	echo '<tr><th scope="row"><label for="cic-ev-from">From</label></th><td><input type="time" id="cic-ev-from" name="cic_ev[from]" value="' . esc_attr( $v['from'] ) . '"> <label for="cic-ev-to">To</label> <input type="time" id="cic-ev-to" name="cic_ev[to]" value="' . esc_attr( $v['to'] ) . '"> <span class="description">Chicago time</span><br><label><input type="checkbox" name="cic_ev[allday]" value="1"' . checked( $f['allday'], true, false ) . '> All day</label></td></tr>';
	echo '<tr><th scope="row"><label for="cic-ev-loc">Place</label></th><td><input type="text" id="cic-ev-loc" name="cic_ev[loc]" class="regular-text" maxlength="200" value="' . esc_attr( $f['loc'] ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="cic-ev-desc">Description</label></th><td><textarea id="cic-ev-desc" name="cic_ev[desc]" rows="6" class="large-text" maxlength="5000">' . esc_textarea( $f['desc'] ) . '</textarea><p class="description">Plain text. A blank line starts a new paragraph.</p></td></tr>';
	echo '<tr><th scope="row"><label for="cic-ev-type">Event Type</label></th><td><select id="cic-ev-type" name="cic_ev[type]"><option value="">None</option>';
	foreach ( cic_ev_pages() as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['type'], $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></td></tr>';
	echo '<tr><th scope="row"><label for="cic-ev-aud">Audience</label></th><td><select id="cic-ev-aud" name="cic_ev[aud]">';
	foreach ( [
		'SP' => 'Students & partners',
		'S'  => 'Students',
		'P'  => 'Partners',
	] as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['aud'], $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></td></tr>';
	echo '<tr><th scope="row">Sign-up</th><td><label><input type="checkbox" name="cic_ev[signup]" value="1"' . checked( $f['signup'], true, false ) . '> People can sign up</label><br><label for="cic-ev-cap">Limit</label> <input type="number" id="cic-ev-cap" name="cic_ev[cap]" min="0" max="10000" class="small-text" value="' . esc_attr( $f['cap'] ? (string) $f['cap'] : '' ) . '"> <span class="description">0 or empty for no limit</span>';
	echo '<br><label><input type="checkbox" name="cic_ev[booking]" value="1"' . checked( $f['booking'], true, false ) . '> Students book Review Sessions (booking)</label> <span class="description">For a Portfolio Reviews Event. Replaces ordinary sign-up.</span>';
	if ( $f['signup'] && ! $f['booking'] && $f['start'] > 0 && 'draft' !== $state ) { // step 3: the Event's own sign-ups, linked rather than repeated
		$c = cic_signup_counts( cic_event_key( (int) $post->ID ), $f['start'] );
		echo '<br><a href="' . esc_url(
			cic_admin_url(
				'cic-events',
				'signups',
				[
					'key' => cic_event_key( (int) $post->ID ),
					'ts'  => $f['start'],
				]
			)
		) . '">' . esc_html( 'Sign-ups and check-in (' . (int) $c['confirmed'] . ' signed up)' ) . '</a>';
	}
	$row = $f['booking'] ? cic_event_rev( (int) $post->ID ) : null; // B1: a Draft has no Review Event yet
	if ( $row ) {
		echo '<br><a href="' . esc_url( cic_rev_admin_url( $row['id'] ) ) . '">Reviewers, Slots and settings</a>';
	} elseif ( $f['booking'] && 'draft' === $state ) {
		echo '<br><span class="description">Publish the Event to set up its Reviewers and Slots.</span>';
	}
	echo '</td></tr>';
	echo '<tr><th scope="row"><label for="cic-ev-link">Outside link</label></th><td><input type="url" id="cic-ev-link" name="cic_ev[link]" class="regular-text" value="' . esc_attr( $f['link'] ) . '"> <label for="cic-ev-link-label">Label</label> <input type="text" id="cic-ev-link-label" name="cic_ev[link_label]" maxlength="40" value="' . esc_attr( $f['link'] ? $f['link_label'] : '' ) . '" placeholder="More information"></td></tr>';
	cic_event_series_box( $post, 'series' );
	echo '</tbody></table>';
}

/**
 * PURE. P12: the Details box filled from the fields of a refused save, as typed ($in, strings; a checkbox left unticked
 * is absent), over the stored $facts. Returns the facts the box reads and its date and time values.
 *
 * @return array{facts: array, values: array}
 */
function cic_event_form_typed( array $facts, array $in ): array {
	$s   = fn( string $k ) => isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? (string) $in[ $k ] : '';
	$on  = fn( string $k ) => '' !== $s( $k ) && '0' !== $s( $k );
	$out = [
		'allday'  => $on( 'allday' ),
		'signup'  => $on( 'signup' ),
		'cap'     => max( 0, (int) $s( 'cap' ) ),
		'booking' => $on( 'booking' ),
	];
	foreach ( [ 'loc', 'desc', 'type', 'aud', 'link', 'link_label' ] as $k ) {
		$out[ $k ] = $s( $k );
	}
	return [
		'facts'  => $out + $facts,
		'values' => [
			'date'     => $s( 'date' ),
			'end_date' => $s( 'end_date' ),
			'from'     => $s( 'from' ),
			'to'       => $s( 'to' ),
		],
	];
}

/**
 * Save an Event's facts: the Details box's save, and the end-to-end tests' helper. $in holds the box's fields as strings
 * (date, end_date, from, to, allday, loc, desc, type, aud, signup, cap, link, link_label, booking), cleaned by
 * cic_event_clean(). R1: on a first publish (or a scheduled Event) whose facts are refused, the Event is put back to Draft, written straight
 * to the row so save_post is not entered again. An Event that was already Published stays Published with the facts it
 * had, so its page and its place in the lists are kept (cic_event_refusal()); its address still follows its title, which
 * the block editor saved in its first request, and the facts kept. A Draft may have no date yet. Sign-up cannot be turned
 * off while people are signed up (spec 32), and an Event that has passed cannot be given a date to come while people are
 * signed up for it (cic_event_redate_refusal()). Booking (a Portfolio Reviews Event's Review Sessions) cannot be turned off,
 * nor the Event Type changed, once its Review Event has a Reviewer or a Review Session, nor turned on while people are
 * signed up (cic_event_booking_refusal()); turned off with nothing attached, the Review Event goes (cic_event_rev_drop()).
 * A save that goes through gives a Published Event with booking on its Review Event (cic_event_rev_ensure(), B1).
 * Returns true, or a WP_Error saying what happened. What a refused save said is
 * kept on the Event (_cic_ev_refused), and what was typed (_cic_ev_refused_in, P12), until a save goes through (a Draft
 * saved with no date keeps the times typed there too, with no message: S2, a duplicate's time of day), so the
 * Details box and the block editor can show it: the editor saves the box in the background and never reloads to show an
 * admin notice.
 * P2: the facts before the save are read first; after a save that goes through, cic_event_after_save() moves the sign-ups
 * and queues the change emails. When the sign-ups could not be moved, the time and place stay as they were and staff are
 * told to save again (CIC_EVENT_MOVE_BUSY); the other facts stand. An Event's Review Event follows it the same way (B2):
 * when it was busy, the time and place stay as they were (cic_event_moved_says()).
 *
 * @return true|WP_Error
 */
function cic_event_apply( int $post_id, array $in ) {
	$post = get_post( $post_id );
	if ( ! $post || 'ci_event' !== $post->post_type ) {
		return new WP_Error( 'cic_event', 'No such Event.' );
	}
	$in         = array_map( fn( $v ) => is_scalar( $v ) ? (string) $v : '', $in );
	$first      = metadata_exists( 'post', $post_id, '_cic_ev_first' );
	$old        = cic_event_facts( $post_id );
	$old_title  = (string) $post->post_title;
	$old_state  = $first ? 'draft' : cic_event_state( (string) $post->post_status, $old['end'], time(), $old['cancelled'] > 0 ); // a first publish was a Draft until now
	$publishing = in_array( $post->post_status, [ 'publish', 'future' ], true );
	$dateless   = '' === trim( $in['date'] ?? '' );
	$clean      = cic_event_clean(
		$dateless && ! $publishing ? array_merge(
			$in,
			[
				'date'   => '2000-01-01',
				'allday' => '1',
			]
		) : $in,
		cic_ev_tz()
	);
	$live       = fn() => cic_signup_live( '' !== $old['key'] ? $old['key'] : cic_event_key( $post_id ) );
	$rev        = cic_event_rev( $post_id );
	$rev_n      = $rev ? cic_event_rev_counts( (string) $rev['id'] ) : [
		'reviewers' => 0,
		'sessions'  => 0,
	];
	if ( ! is_wp_error( $clean ) ) { // B5 and Review Focus 3: booking stays while anyone hangs off the Review Event, and cannot start over sign-ups
		$why = cic_event_booking_refusal(
			$old,
			$clean,
			$rev ? $rev_n : [],
			! $old['booking'] && ! empty( $clean['booking'] ) ? $live() : 0
		);
		if ( '' !== $why ) {
			$clean = new WP_Error( 'cic_event', $why );
		}
	}
	if ( ! is_wp_error( $clean ) && $old['signup'] && empty( $clean['signup'] ) && $live() > 0 ) {
		$clean = new WP_Error( 'cic_event', 'People are signed up, so sign-up cannot be turned off. Cancel the Event instead, or leave sign-up on.' );
	}
	$now = time();
	if ( ! is_wp_error( $clean ) && $old['end'] > 0 && $old['end'] <= $now && (int) $clean['end'] > $now ) { // a Past Event given a date to come (I1: its Review Event's people count too)
		$why = cic_event_redate_refusal( $old['end'], (int) $clean['end'], $now, $live(), $rev_n['reviewers'] + $rev_n['sessions'] );
		if ( '' !== $why ) {
			$clean = new WP_Error( 'cic_event', $why );
		}
	}
	if ( ! is_wp_error( $clean ) && $rev && empty( $clean['booking'] ) ) { // B5: booking off with nothing attached: the Review Event goes
		$why = cic_event_rev_drop( $post_id, $old, $clean );
		if ( '' !== $why ) {
			$clean = new WP_Error( 'cic_event', $why );
		}
	}
	$out = true;
	if ( is_wp_error( $clean ) ) {
		$no  = cic_event_refusal( (string) $post->post_status, $first, $clean->get_error_message() );
		$out = new WP_Error( 'cic_event', $no['message'] );
		if ( $no['draft'] ) {
			global $wpdb;
			$wpdb->update( $wpdb->posts, [ 'post_status' => 'draft' ], [ 'ID' => $post_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( $post_id );
			delete_post_meta( $post_id, '_cic_ev_first' );
		} else {
			cic_event_upkeep_slug( $post_id ); // a kept Published Event: the address matches the title and the facts it kept
		}
	} else {
		if ( $dateless && ! $publishing ) { // a Draft may have no date yet (R1)
			$clean['start']  = 0;
			$clean['end']    = 0;
			$clean['allday'] = ! empty( $in['allday'] ) && '0' !== $in['allday'];
		}
		cic_event_save_facts( $post_id, $clean );
		cic_event_upkeep_slug( $post_id );
		delete_post_meta( $post_id, '_cic_ev_first' ); // a save went through: from now on a refusal keeps it Published
		$moved = cic_event_after_save( $post_id, $old, $old_title, $old_state );
		if ( $moved < 0 ) {
			$out = new WP_Error( 'cic_event', cic_event_moved_says( $moved ) );
		}
		cic_event_rev_ensure( $post_id ); // B1: a Published Event with booking on has its Review Event from now on
	}
	if ( '' === (string) get_post_meta( $post_id, 'cic_ev_key', true ) ) {
		update_post_meta( $post_id, 'cic_ev_key', cic_event_key( $post_id ) );
	}
	if ( is_wp_error( $out ) ) {
		update_post_meta( $post_id, '_cic_ev_refused', $out->get_error_message() );
		update_post_meta( $post_id, '_cic_ev_refused_in', wp_slash( $in ) );
	} elseif ( '' !== cic_event_held( $post_id ) ) { // the same save's move out of Published was refused (P5): the Details went through, the move did not
		update_post_meta( $post_id, '_cic_ev_refused', cic_event_held( $post_id ) );
		delete_post_meta( $post_id, '_cic_ev_refused_in' );
	} else {
		delete_post_meta( $post_id, '_cic_ev_refused' );
		if ( $dateless && ! $publishing && empty( $clean['allday'] ) && '' !== trim( ( $in['from'] ?? '' ) . ( $in['to'] ?? '' ) ) ) {
			// S2: a Draft with no date yet keeps the times typed (a duplicate's) until it has one, over the facts as saved
			update_post_meta( $post_id, '_cic_ev_refused_in', wp_slash( cic_event_duplicate_form( $clean, cic_event_duplicate_times( $clean, $in, '', cic_ev_tz() ) ) ) );
		} else {
			delete_post_meta( $post_id, '_cic_ev_refused_in' );
		}
	}
	cic_ev_site_bust();
	return $out;
}

/**
 * PURE. What a refused save does to an Event (R1, narrowed by the final review). $status is its state as the save found
 * it; $first is true from the moment it became Published until a save of its facts went through (its first publish). A
 * first publish, or a scheduled Event, goes back to Draft. An Event already Published stays Published with the facts it
 * had, and staff are told so they can correct the form and save again. A Draft stays a Draft.
 *
 * @return array{draft: bool, message: string}
 */
function cic_event_refusal( string $status, bool $first, string $why ): array {
	if ( 'future' === $status || ( 'publish' === $status && $first ) ) {
		return [
			'draft'   => true,
			'message' => 'This Event was not published: ' . $why,
		];
	}
	return [
		'draft'   => false,
		'message' => 'The Details were not saved: ' . $why . ( 'publish' === $status ? ' The Event is still Published with the details it had.' : '' ),
	];
}

/**
 * Save the Details box. The block editor saves the post over REST and then posts the boxes to post.php, so this runs for
 * both and acts only on the request that carries the box (its nonce).
 */
add_action(
	'save_post_ci_event',
	function ( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! isset( $_POST['cic_event_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cic_event_nonce'] ) ), 'cic_event_details' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$in = isset( $_POST['cic_ev'] ) && is_array( $_POST['cic_ev'] ) ? wp_unslash( $_POST['cic_ev'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by cic_event_clean()
		cic_event_apply( (int) $post_id, $in ); // a refusal is shown by the Details box and the block editor (_cic_ev_refused)
	},
	10,
	2
);

/* What the last save of an Event refused, for the block editor (edit context only: staff). */
add_action(
	'rest_api_init',
	function () {
		register_rest_field(
			'ci_event',
			'cic_refused',
			[
				'get_callback' => fn( $p ) => (string) get_post_meta( (int) $p['id'], '_cic_ev_refused', true ),
				'schema'       => [
					'type'     => 'string',
					'context'  => [ 'edit' ],
					'readonly' => true,
				],
			]
		);
	}
);

/**
 * R1 in the block editor. It saves the post over REST, then posts the Details box in the background, so a publish the
 * box refuses would still read "Published" with an address from before the facts. When the box's save ends, the Event is
 * read again (its state and address as saved) and a refusal is shown as an editor notice, also on opening the Event.
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'ci_event' !== $screen->post_type ) {
			return;
		}
		wp_add_inline_script(
			'wp-edit-post',
			'(function (wp) {
	var data = wp.data, ID = "cic-event-refused", was = false, opened = false;
	function tell(msg) {
		var n = data.dispatch("core/notices");
		if (!msg) { n.removeNotice(ID); return; }
		n.removeNotice("editor-save"); n.removeNotice("SAVE_POST_NOTICE_ID"); // not "published" or "updated": the Details were refused
		n.createErrorNotice(msg, { id: ID });
	}
	data.subscribe(function () {
		var p = opened ? null : data.select("core/editor").getCurrentPost();
		if (p && p.id) { opened = true; tell(p.cic_refused || ""); } // on opening the Event
		var now = data.select("core/edit-post").isSavingMetaBoxes();
		if (was && !now) {
			wp.apiFetch({ path: "/wp/v2/ci_event/" + data.select("core/editor").getCurrentPostId() + "?context=edit" }).then(function (p) {
				data.dispatch("core").receiveEntityRecords("postType", "ci_event", p);
				data.select("core/notices").getNotices().forEach(function (x) { // "View" in the saved notice: the address as saved
					if ((x.id === "editor-save" || x.id === "SAVE_POST_NOTICE_ID") && x.actions && x.actions.length && p.link) {
						data.dispatch("core/notices").createNotice(x.status, x.content, { id: x.id, type: x.type, actions: x.actions.map(function (a) { return a.url ? Object.assign({}, a, { url: p.link }) : a; }) });
					}
				});
				tell(p.cic_refused || "");
			});
		}
		was = now;
	});
})(window.wp);'
		);
	}
);

/**
 * PURE. What the Sign-ups cell says: "3 / 10" (confirmed and limit), "3" with no limit, ", +2 waiting" when some wait,
 * and a dash when sign-up is off.
 */
function cic_event_signup_cell( array $counts, int $cap, bool $on ): string {
	if ( ! $on ) {
		return '—';
	}
	$confirmed = (int) ( $counts['confirmed'] ?? 0 );
	$waiting   = (int) ( $counts['waitlist'] ?? 0 );
	return $confirmed . ( $cap > 0 ? ' / ' . $cap : '' ) . ( $waiting > 0 ? ', +' . $waiting . ' waiting' : '' );
}

/** PURE. What the Sign-ups cell says for an Event with booking: its Reviewers and booked Review Sessions. */
function cic_event_booking_cell( int $reviewers, int $booked ): string {
	return 'Booking: ' . $reviewers . ' ' . ( 1 === $reviewers ? 'Reviewer' : 'Reviewers' ) . ', ' . $booked . ' booked';
}

/*
 * The editor's "back" (W) button and WordPress's own redirects after a trash or restore go to the post type's list; send
 * them to All events. The Trash list is let through, so a trashed Event can be restored. The block editor's Move to trash
 * comes here even when the trash was refused (P5), so All events says why the Event is still Published.
 */
add_action(
	'admin_init',
	function () {
		global $pagenow;
		if ( 'edit.php' === $pagenow && 'ci_event' === sanitize_key( $_GET['post_type'] ?? '' ) && 'trash' !== sanitize_key( $_GET['post_status'] ?? '' ) && current_user_can( 'manage_options' ) && ! wp_doing_ajax() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only redirect
			foreach ( isset( $_GET['trashed'] ) ? array_map( 'intval', explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ?? '' ) ) ) ) : [] as $id ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$why = 'ci_event' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ? cic_event_leave_refusal( $id, 'trash' ) : '';
				if ( '' !== $why ) {
					cic_event_flash( '“' . get_post_field( 'post_title', $id, 'raw' ) . '” was not moved to the Trash. ' . $why, false );
					break;
				}
			}
			wp_safe_redirect( cic_admin_url( 'cic-events', 'events' ) );
			exit;
		}
	}
);

/**
 * PURE. Paging for the All events list. $got is how many rows came back when one more than $per was asked for.
 * Returns the page (at least 1), how many rows to show, and whether Previous and Next links are wanted.
 */
function cic_event_page_window( int $page, int $got, int $per = 50 ): array {
	$page = max( 1, $page );
	return [
		'page'     => $page,
		'show'     => min( $got, $per ),
		'has_prev' => $page > 1,
		'has_next' => $got > $per,
	];
}

/**
 * The All events tab in Events: Upcoming (the default), Past, Drafts, Cancelled or All, one Event Type, and one Series
 * (?series=, from a row's Series cell). Each row offers Duplicate (cic_event_duplicate_button()). With
 * ?cancel=<ID> it is that Event's cancel confirmation instead (cic_event_cancel_screen()), and with ?delete=<ID> a
 * trashed Event's permanent delete confirmation (cic_event_delete_screen()).
 */
function cic_events_admin_page() {
	if ( isset( $_GET['cancel'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only screen; its form has its own nonce
		cic_event_cancel_screen();
		return;
	}
	if ( isset( $_GET['delete'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only screen; its form has its own nonce
		cic_event_delete_screen();
		return;
	}
	$views = [
		'upcoming'  => [ 'Upcoming', 'upcoming' ],
		'past'      => [ 'Past', 'past' ],
		'drafts'    => [ 'Drafts', 'draft' ],
		'cancelled' => [ 'Cancelled', 'cancelled' ],
		'all'       => [ 'All', 'all' ],
	];
	$view  = sanitize_key( $_GET['view'] ?? 'upcoming' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only list
	$view  = isset( $views[ $view ] ) ? $view : 'upcoming';
	$types = cic_ev_pages();
	$type  = sanitize_key( $_GET['type'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$type  = isset( $types[ $type ] ) ? $type : '';
	$ser   = sanitize_key( $_GET['series'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ser   = preg_match( '/^s\d+$/', $ser ) ? $ser : '';
	$tz    = cic_ev_tz();
	$now   = time();
	$args  = [ 'state' => $views[ $view ][1] ];
	if ( '' !== $type ) {
		$args['type'] = $type;
	}
	if ( '' !== $ser ) {
		$args['series'] = $ser;
	}
	$per    = 50;
	$page   = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$events = cic_events_query(
		$args + [
			'limit' => $per,
			'page'  => $page,
			'peek'  => true,
		]
	);
	$win    = cic_event_page_window( $page, count( $events ), $per );
	$events = array_slice( $events, 0, $win['show'] );
	$keep   = ( '' !== $type ? [ 'type' => $type ] : [] ) + ( '' !== $ser ? [ 'series' => $ser ] : [] );
	$tab    = fn( $v ) => cic_admin_url( 'cic-events', 'events', [ 'view' => $v ] + $keep );

	echo '<div class="cic-tabbody">';
	cic_event_flash_show();
	echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php?post_type=ci_event' ) ) . '">Add event</a></p>';
	echo '<ul class="subsubsub">';
	$links = [];
	foreach ( $views as $k => [ $label ] ) {
		$links[] = '<li><a href="' . esc_url( $tab( $k ) ) . '"' . ( $view === $k ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}
	$trashed = (int) ( wp_count_posts( 'ci_event' )->trash ?? 0 );
	if ( $trashed > 0 ) {
		$links[] = '<li><a href="' . esc_url( admin_url( 'edit.php?post_type=ci_event&post_status=trash' ) ) . '">Trash (' . $trashed . ')</a>';
	}
	echo implode( ' | </li>', $links ) . '</li></ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each link is escaped above
	echo '<form method="get" style="clear:both;margin:8px 0"><input type="hidden" name="page" value="cic-events"><input type="hidden" name="tab" value="events"><input type="hidden" name="view" value="' . esc_attr( $view ) . '">';
	echo '<label for="cic-ev-filter-type" class="screen-reader-text">Event Type</label><select id="cic-ev-filter-type" name="type"><option value="">All Event Types</option>';
	foreach ( $types as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $type, $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select> ';
	if ( '' !== $ser ) {
		echo '<input type="hidden" name="series" value="' . esc_attr( $ser ) . '">';
	}
	echo '<button class="button">Filter</button></form>';
	if ( '' !== $ser ) {
		echo '<p>Showing one Series. <a href="' . esc_url( cic_admin_url( 'cic-events', 'events', [ 'view' => $view ] + ( '' !== $type ? [ 'type' => $type ] : [] ) ) ) . '">Show every Event</a></p>';
	}

	echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:200px">Date</th><th>Title</th><th>Type</th><th>State</th><th>Sign-ups</th><th>Series</th></tr></thead><tbody>';
	$names = [
		'draft'     => 'Draft',
		'published' => 'Published',
		'past'      => 'Past',
		'cancelled' => 'Cancelled',
	];
	$sizes = []; // how many Events each Series on this page has
	foreach ( $events as $p ) {
		$f     = cic_event_facts( (int) $p->ID );
		$state = cic_event_state( (string) $p->post_status, $f['end'], $now, $f['cancelled'] > 0 );
		$when  = $f['start'] > 0 ? cic_event_when( $f['start'], max( $f['end'], $f['start'] ), $f['allday'], $now, $tz )['text'] : 'No date yet';
		$edit  = get_edit_post_link( $p->ID, 'raw' );
		$sign  = '—';
		$row   = $f['booking'] ? cic_event_rev( (int) $p->ID ) : null; // B1: a Draft has none yet
		if ( $row ) {
			$st   = cic_rev_stats( $row );
			$sign = '<a href="' . esc_url( cic_rev_admin_url( $row['id'] ) ) . '">' . esc_html( cic_event_booking_cell( $st['approved'], $st['booked'] ) ) . '</a>';
		} elseif ( $f['signup'] && $f['start'] > 0 ) {
			$sign = cic_event_signup_cell( cic_signup_counts( cic_event_key( (int) $p->ID ), $f['start'] ), $f['cap'], true );
			$sign = '<a href="' . esc_url(
				cic_admin_url(
					'cic-events',
					'signups',
					[
						'key' => cic_event_key( (int) $p->ID ),
						'ts'  => $f['start'],
					]
				)
			) . '">' . esc_html( $sign ) . '</a>';
		} else {
			$sign = esc_html( $sign );
		}
		$acts = [ '<a href="' . esc_url( $edit ) . '">Edit</a>' ];
		if ( 'publish' === $p->post_status ) {
			$acts[] = '<a href="' . esc_url( cic_event_url( $p ) ) . '">View</a>';
		}
		if ( 'published' === $state ) { // P6
			$acts[] = '<a href="' . esc_url( cic_admin_url( 'cic-events', 'events', [ 'cancel' => (int) $p->ID ] ) ) . '">Cancel</a>';
		} elseif ( 'cancelled' === $state && cic_event_can_restore( true, $f['cancel_mailed'] ) ) { // P7
			$acts[] = cic_event_restore_button( (int) $p->ID, 'button-link' );
		}
		$acts[] = cic_event_duplicate_button( (int) $p->ID, 'button-link' );
		$cell   = esc_html( '—' );
		if ( '' !== $f['series'] ) {
			$sizes[ $f['series'] ] = $sizes[ $f['series'] ] ?? count( cic_event_series_members( $f['series'] ) );
			$dates                 = cic_event_series_cell( $sizes[ $f['series'] ] );
			$only                  = cic_admin_url(
				'cic-events',
				'events',
				[
					'view'   => 'all',
					'series' => $f['series'],
				]
			);
			$cell                  = '—' === $dates ? esc_html( $dates ) : '<a href="' . esc_url( $only ) . '">' . esc_html( $dates ) . '</a>';
		}
		echo '<tr><td>' . esc_html( $when ) . '</td><td><strong><a href="' . esc_url( $edit ) . '">' . esc_html( '' !== $p->post_title ? $p->post_title : '(no title)' ) . '</a></strong><div class="row-actions" style="position:static">' . implode( ' | ', $acts ) . '</div></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each action is escaped above
		echo '<td>' . esc_html( $types[ $f['type'] ] ?? '—' ) . '</td><td>' . esc_html( $names[ $state ] ?? ucfirst( $state ) ) . '</td><td>' . $sign . '</td><td>' . $cell . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sign and $cell are escaped above
	}
	if ( ! $events ) {
		echo '<tr><td colspan="6">No events here. <a href="' . esc_url( admin_url( 'post-new.php?post_type=ci_event' ) ) . '">Add one</a>.</td></tr>';
	}
	echo '</tbody></table>';
	if ( $win['has_prev'] || $win['has_next'] ) {
		$keep = [ 'view' => $view ] + $keep;
		echo '<p class="tablenav-pages" style="margin-top:10px">';
		if ( $win['has_prev'] ) {
			echo '<a class="button" href="' . esc_url( cic_admin_url( 'cic-events', 'events', $keep + [ 'paged' => $page - 1 ] ) ) . '">← Previous</a> ';
		}
		if ( $win['has_next'] ) {
			echo '<a class="button" href="' . esc_url( cic_admin_url( 'cic-events', 'events', $keep + [ 'paged' => $page + 1 ] ) ) . '">Next →</a>';
		}
		echo '</p>';
	}
	echo '</div>';
}

/**
 * Cancel an Event (P6): the confirmation at ?cancel=<ID> on All events. It names the Event and when it is, and says how
 * many people cancelling emails (its live sign-ups, or B4's people of its Review Event: the count cic_event_cancel()
 * stores). The form posts to admin-post.php (cic_event_cancel), which redirects to All events with what happened.
 */
function cic_event_cancel_screen() {
	$id   = absint( $_GET['cancel'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only screen
	$post = $id ? get_post( $id ) : null;
	$back = cic_admin_url( 'cic-events', 'events' );
	echo '<div class="cic-tabbody" style="max-width:720px">';
	if ( ! $post || 'ci_event' !== $post->post_type ) {
		echo '<div class="notice notice-error inline"><p>No such Event.</p></div><p><a href="' . esc_url( $back ) . '">← Back to all events</a></p></div>';
		return;
	}
	$f     = cic_event_facts( $id );
	$tz    = cic_ev_tz();
	$state = cic_event_state( (string) $post->post_status, $f['end'], time(), $f['cancelled'] > 0 );
	$title = '' !== $post->post_title ? (string) $post->post_title : '(no title)';
	$when  = $f['start'] > 0 ? cic_event_when( $f['start'], max( $f['end'], $f['start'] ), $f['allday'], time(), $tz )['text'] : 'No date yet';
	echo '<h2>Cancel ' . esc_html( $title ) . '?</h2><p><strong>' . esc_html( $title ) . '</strong><br>' . esc_html( $when ) . '</p>';
	if ( 'published' !== $state ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( 'cancelled' === $state ? 'This Event is already Cancelled.' : 'Only a Published Event that has not passed can be cancelled.' ) . '</p></div>';
		echo '<p><a href="' . esc_url( $back ) . '">← Back to all events</a></p></div>';
		return;
	}
	echo '<p>' . esc_html( cic_event_cancel_sentence( cic_event_people( $id ), null !== cic_event_rev( $id ) ) ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cic_event_cancel"><input type="hidden" name="id" value="' . (int) $id . '">';
	wp_nonce_field( 'cic_event_cancel_' . $id );
	echo '<p><button type="submit" class="button button-primary">Cancel this Event</button> <a class="button" href="' . esc_url( $back ) . '">Keep it</a></p></form></div>';
}

/**
 * Delete a trashed Event permanently (P9): the confirmation at ?delete=<ID> on All events, reached from the Trash list's
 * Delete Permanently when the Event has sign-up records, or a Review Event with Reviewers or Review Sessions (B8). It
 * says how many go with it. The form posts to admin-post.php (cic_event_delete), which deletes it and its records and
 * goes back to the Trash list.
 */
function cic_event_delete_screen() {
	$id    = absint( $_GET['delete'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only screen
	$post  = $id ? get_post( $id ) : null;
	$trash = admin_url( 'edit.php?post_type=ci_event&post_status=trash' );
	echo '<div class="cic-tabbody" style="max-width:720px">';
	if ( ! $post || 'ci_event' !== $post->post_type ) {
		echo '<div class="notice notice-error inline"><p>No such Event.</p></div><p><a href="' . esc_url( cic_admin_url( 'cic-events', 'events' ) ) . '">← Back to all events</a></p></div>';
		return;
	}
	$title = '' !== $post->post_title ? (string) $post->post_title : '(no title)';
	echo '<h2>Delete ' . esc_html( $title ) . ' permanently?</h2>';
	if ( 'trash' !== $post->post_status ) {
		echo '<div class="notice notice-error inline"><p>Only an Event in the Trash can be deleted permanently.</p></div><p><a href="' . esc_url( cic_admin_url( 'cic-events', 'events' ) ) . '">← Back to all events</a></p></div>';
		return;
	}
	$c = cic_event_delete_counts( $id );
	echo '<p>' . esc_html( cic_event_delete_says( $title, $c['signups'], $c['reviewers'], $c['sessions'] ) ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cic_event_delete"><input type="hidden" name="id" value="' . (int) $id . '">';
	wp_nonce_field( 'cic_event_delete_' . $id );
	echo '<p><button type="submit" class="button button-primary">Delete permanently</button> <a class="button" href="' . esc_url( $trash ) . '">Keep it</a></p></form></div>';
}

/**
 * The hidden fields of a Restore form for a Cancelled Event nobody was told about (P7), posting to admin-post.php. The
 * nonce is written by hand: wp_nonce_field() gives it id="_wpnonce", which the editor's own form and every row repeat.
 */
function cic_event_restore_fields( int $id ): string {
	return '<input type="hidden" name="action" value="cic_event_restore"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'cic_event_restore_' . $id ) ) . '">';
}

/** A Restore button in a form of its own (All events' row). */
function cic_event_restore_button( int $id, string $class = 'button' ): string {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . cic_event_restore_fields( $id ) . '<button type="submit" class="' . esc_attr( $class ) . '">Restore</button></form>';
}

/* The Details box's Restore button submits this form, printed after the editor's own form (forms cannot nest). */
add_action(
	'admin_footer',
	function () {
		$id = (int) ( $GLOBALS['cic_event_restore_form'] ?? 0 );
		if ( $id ) {
			echo '<form id="cic-ev-restore-' . (int) $id . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" hidden>' . cic_event_restore_fields( $id ) . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the fields are escaped where they are built
		}
	}
);

/**
 * What the last cancel, restore, duplicate or unlink said, for the next All events page this person opens, or with $for
 * the next Details box of that Event (a duplicate's, an unlinked one's).
 */
function cic_event_flash( string $msg, bool $ok, int $for = 0 ): void {
	set_transient(
		'cic_ev_flash_' . get_current_user_id(),
		[
			'msg' => $msg,
			'ok'  => $ok,
			'for' => $for,
		],
		5 * MINUTE_IN_SECONDS
	);
}
function cic_event_flash_show( bool $inline = true, int $for = 0 ): void {
	$key   = 'cic_ev_flash_' . get_current_user_id();
	$flash = get_transient( $key );
	if ( is_array( $flash ) && '' !== (string) ( $flash['msg'] ?? '' ) && (int) ( $flash['for'] ?? 0 ) === $for ) {
		delete_transient( $key );
		echo '<div class="notice ' . ( ! empty( $flash['ok'] ) ? 'notice-success' : 'notice-error' ) . ( $inline ? ' inline' : ' is-dismissible' ) . '"><p>' . esc_html( (string) $flash['msg'] ) . '</p></div>';
	}
}

/* The Trash list is WordPress's own: what a permanent delete or Empty Trash said is shown at its top. */
add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'edit-ci_event' === $screen->id ) {
			cic_event_flash_show( false );
		}
	}
);

/* The three POSTs (P6, P7, P9): staff only, each with its own nonce; each goes back to a list, where what happened is shown. */
add_action(
	'admin_post_cic_event_cancel',
	function () {
		if ( 'POST' !== strtoupper( sanitize_key( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) { // an irreversible change: never from a link
			wp_die( 'Use the Cancel button to cancel an Event.', '', [ 'response' => 405 ] );
		}
		$id = absint( $_POST['id'] ?? 0 );
		check_admin_referer( 'cic_event_cancel_' . $id );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You can’t cancel Events.' );
		}
		$res = cic_event_cancel( $id );
		$was = is_wp_error( $res ) ? cic_event_facts( $id ) : null; // a second submit replaces the first's notice: keep the count
		cic_event_flash( is_wp_error( $res ) ? $res->get_error_message() . ( $was['cancelled'] > 0 ? ' ' . cic_event_mailed_says( $was['cancel_mailed'] ) : '' ) : 'Cancelled. ' . cic_event_mailed_says( $res ), ! is_wp_error( $res ) );
		wp_safe_redirect( cic_admin_url( 'cic-events', 'events', [ 'view' => 'cancelled' ] ) );
		exit;
	}
);
add_action(
	'admin_post_cic_event_restore',
	function () {
		if ( 'POST' !== strtoupper( sanitize_key( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) { // an irreversible change: never from a link
			wp_die( 'Use the Restore button to restore an Event.', '', [ 'response' => 405 ] );
		}
		$id = absint( $_POST['id'] ?? 0 );
		check_admin_referer( 'cic_event_restore_' . $id );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You can’t restore Events.' );
		}
		$res = cic_event_restore( $id );
		cic_event_flash( is_wp_error( $res ) ? $res->get_error_message() : 'Restored: ' . get_post_field( 'post_title', $id, 'raw' ) . '.', ! is_wp_error( $res ) );
		wp_safe_redirect( cic_admin_url( 'cic-events', 'events' ) );
		exit;
	}
);
add_action(
	'admin_post_cic_event_delete',
	function () {
		if ( 'POST' !== strtoupper( sanitize_key( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) { // an irreversible change: never from a link
			wp_die( 'Use the Delete permanently button to delete an Event.', '', [ 'response' => 405 ] );
		}
		$id = absint( $_POST['id'] ?? 0 );
		check_admin_referer( 'cic_event_delete_' . $id );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You can’t delete Events.' );
		}
		$post = get_post( $id );
		if ( ! $post || 'ci_event' !== $post->post_type ) {
			cic_event_flash( 'This Event has already been deleted.', false );
		} elseif ( 'trash' !== $post->post_status ) {
			cic_event_flash( 'Only an Event in the Trash can be deleted permanently.', false );
		} else {
			$c     = cic_event_delete_counts( $id );
			$parts = cic_event_delete_parts( $c['signups'], $c['reviewers'], $c['sessions'] );
			cic_event_delete_allowed( $id, true );
			$gone = wp_delete_post( $id, true );
			cic_event_flash( $gone ? 'Deleted “' . $post->post_title . '” permanently' . ( '' !== $parts ? ', with ' . $parts : '' ) . '.' : 'The Event could not be deleted. Try again.', (bool) $gone );
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=ci_event&post_status=trash' ) );
		exit;
	}
);
