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

function cic_event_details_box( $post ) {
	$f  = cic_event_facts( (int) $post->ID );
	$tz = cic_ev_tz();
	$v  = cic_event_form_values( $f, $tz );
	wp_nonce_field( 'cic_event_details', 'cic_event_nonce' );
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
	echo '<tr><th scope="row">Sign-up</th><td><label><input type="checkbox" name="cic_ev[signup]" value="1"' . checked( $f['signup'], true, false ) . '> People can sign up</label><br><label for="cic-ev-cap">Limit</label> <input type="number" id="cic-ev-cap" name="cic_ev[cap]" min="0" max="10000" class="small-text" value="' . esc_attr( $f['cap'] ? (string) $f['cap'] : '' ) . '"> <span class="description">0 or empty for no limit</span></td></tr>';
	echo '<tr><th scope="row"><label for="cic-ev-link">Outside link</label></th><td><input type="url" id="cic-ev-link" name="cic_ev[link]" class="regular-text" value="' . esc_attr( $f['link'] ) . '"> <label for="cic-ev-link-label">Label</label> <input type="text" id="cic-ev-link-label" name="cic_ev[link_label]" maxlength="40" value="' . esc_attr( $f['link'] ? $f['link_label'] : '' ) . '" placeholder="More information"></td></tr>';
	echo '</tbody></table>';
}

/**
 * Save an Event's facts: the Details box's save, and the end-to-end tests' helper. $in holds the box's fields as strings
 * (date, end_date, from, to, allday, loc, desc, type, aud, signup, cap, link, link_label), cleaned by cic_event_clean().
 * R1: a Published (or scheduled) Event whose facts are refused is put back to Draft, written straight to the row so
 * save_post is not entered again; a Draft may have no date yet. Returns true, or a WP_Error saying what happened.
 *
 * @return true|WP_Error
 */
function cic_event_apply( int $post_id, array $in ) {
	$post = get_post( $post_id );
	if ( ! $post || 'ci_event' !== $post->post_type ) {
		return new WP_Error( 'cic_event', 'No such Event.' );
	}
	$in         = array_map( fn( $v ) => is_scalar( $v ) ? (string) $v : '', $in );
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
	$out        = true;
	if ( is_wp_error( $clean ) ) {
		if ( $publishing ) {
			global $wpdb;
			$wpdb->update( $wpdb->posts, [ 'post_status' => 'draft' ], [ 'ID' => $post_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( $post_id );
			$out = new WP_Error( 'cic_event', 'This Event was not published: ' . $clean->get_error_message() );
		} else {
			$out = new WP_Error( 'cic_event', 'The Details were not saved: ' . $clean->get_error_message() );
		}
	} else {
		if ( $dateless && ! $publishing ) { // a Draft may have no date yet (R1)
			$clean['start']  = 0;
			$clean['end']    = 0;
			$clean['allday'] = ! empty( $in['allday'] ) && '0' !== $in['allday'];
		}
		cic_event_save_facts( $post_id, $clean );
		cic_event_upkeep_slug( $post_id );
	}
	if ( '' === (string) get_post_meta( $post_id, 'cic_ev_key', true ) ) {
		update_post_meta( $post_id, 'cic_ev_key', cic_event_key( $post_id ) );
	}
	cic_ev_site_bust();
	return $out;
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
		$in  = isset( $_POST['cic_ev'] ) && is_array( $_POST['cic_ev'] ) ? wp_unslash( $_POST['cic_ev'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by cic_event_clean()
		$res = cic_event_apply( (int) $post_id, $in );
		if ( is_wp_error( $res ) ) {
			cic_flash( false, $res->get_error_message() );
		}
	},
	10,
	2
);
