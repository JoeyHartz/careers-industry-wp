<?php
/**
 * Relationships: the Contacts screens. The Contact edit boxes, the list's columns and the notice for Contacts connected
 * by matching email. Staff-only: the capability is granted only through cic_rel_can() (contacts.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The fields' labels in the "To review" box. */
const CIC_CONTACT_FIELD_LABELS = [
	'name'       => 'Name',
	'email'      => 'Email',
	'phone'      => 'Phone',
	'title'      => 'Job title',
	'org'        => 'Organization',
	'class_year' => 'Class year',
	'degree'     => 'Degree',
];

/**
 * The boxes on the Contact edit screen: Contact, Account (side) and, when values were kept at connecting, To review.
 * A connected Contact's screen has no Name input.
 */
function cic_contact_boxes( $post ): void {
	add_meta_box( 'cic-contact', 'Contact', 'cic_contact_box', 'ci_contact', 'normal', 'high' );
	add_meta_box( 'cic-contact-account', 'Account', 'cic_contact_account_box', 'ci_contact', 'side', 'default' );
	// A connected Contact's name is its account's: no Name input (the Contact box's first line names them).
	if ( get_post_meta( (int) $post->ID, 'cic_contact_user', true ) ) {
		remove_post_type_support( 'ci_contact', 'title' );
	}
	if ( ( cic_contact_get( (int) $post->ID )['kept'] ?? [] ) ) {
		add_meta_box( 'cic-contact-kept', 'To review', 'cic_contact_kept_box', 'ci_contact', 'normal', 'default' );
	}
}
add_action( 'add_meta_boxes_ci_contact', 'cic_contact_boxes' );

/** The Contact box: the fields. Those an account owns show as text once the Contact is connected. */
function cic_contact_box( $post ): void {
	$c      = cic_contact_get( (int) $post->ID ) ?: [
		'email'      => '',
		'phone'      => '',
		'linkedin'   => '',
		'title'      => '',
		'org'        => 0,
		'past_orgs'  => [],
		'class_year' => '',
		'degree'     => '',
		'address'    => array_fill_keys( [ 'street', 'city', 'region', 'postcode', 'country' ], '' ),
		'user'       => 0,
	];
	$u      = $c['user'] ? get_userdata( (int) $c['user'] ) : false;
	$locked = $c['user'] ? cic_contact_locked( (int) $post->ID ) : [];
	wp_nonce_field( 'cic_contact_save', 'cic_contact_nonce' );
	if ( $u ) {
		echo '<p>' . esc_html( 'Connected to ' . $u->display_name . '’s account (' . $u->user_email . '). Their name, email, phone, job title, class year and degree come from their account and only they can change them.' ) . '</p>';
	}
	$orgs = get_posts(
		[
			'post_type'   => 'ci_org',
			'post_status' => 'any',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
		]
	);
	// Each cell is built from esc_html()/esc_attr()/selected() parts only.
	$cell  = function ( $key, $label, $html ) {
		echo '<tr><th scope="row"><label for="cic-contact-f-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $html is built from escaped parts
	};
	$input = function ( $key, $type, $value, $locked_key = '' ) use ( $locked ) {
		if ( '' !== $locked_key && in_array( $locked_key, $locked, true ) ) {
			return '<span id="cic-contact-f-' . esc_attr( $key ) . '">' . ( '' === $value ? '—' : esc_html( $value ) ) . '</span>';
		}
		return '<input type="' . esc_attr( $type ) . '" class="regular-text" id="cic-contact-f-' . esc_attr( $key ) . '" name="cic_contact_f[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '">';
	};
	echo '<table class="form-table" role="presentation">';
	$cell( 'email', 'Email', $input( 'email', 'email', $c['email'], 'email' ) );
	$cell( 'phone', 'Phone', $input( 'phone', 'text', $c['phone'], 'phone' ) );
	$cell( 'linkedin', 'LinkedIn', $input( 'linkedin', 'url', $c['linkedin'] ) );
	$cell( 'title', 'Job title', $input( 'title', 'text', $c['title'], 'title' ) );
	if ( in_array( 'org', $locked, true ) ) {
		$org_html = '<span id="cic-contact-f-org">' . ( $c['org'] ? esc_html( cic_ptitle( (int) $c['org'] ) ) : '—' ) . '</span>';
	} else {
		$org_html = '<select id="cic-contact-f-org" name="cic_contact_f[org]"><option value="0">None</option>';
		foreach ( $orgs as $o ) {
			$org_html .= '<option value="' . (int) $o->ID . '"' . selected( (int) $c['org'], (int) $o->ID, false ) . '>' . esc_html( get_the_title( $o ) ) . '</option>';
		}
		// The stored Organization went to the trash: kept as a choice, so saving the box doesn't clear it.
		if ( $c['org'] && 'trash' === get_post_status( (int) $c['org'] ) ) {
			$org_html .= '<option value="' . (int) $c['org'] . '" selected="selected">' . esc_html( cic_ptitle( (int) $c['org'] ) . ' (in the trash)' ) . '</option>';
		}
		$org_html .= '</select>';
	}
	$cell( 'org', 'Organization', $org_html );
	$past = array_map( fn( $id ) => esc_html( cic_ptitle( (int) $id ) ), $c['past_orgs'] );
	$cell( 'past', 'Past organizations', '<span id="cic-contact-f-past">' . ( $past ? implode( ', ', $past ) : '—' ) . '</span>' );
	$cell( 'class_year', 'Class year', $input( 'class_year', 'text', $c['class_year'], 'class_year' ) . ( in_array( 'class_year', $locked, true ) ? '' : '<p class="description">' . esc_html( 'For alumni. Current students can’t be Contacts.' ) . '</p>' ) );
	if ( in_array( 'degree', $locked, true ) ) {
		$deg = '<span id="cic-contact-f-degree">' . esc_html( CIC_ACCT_MAJORS[ $c['degree'] ] ?? '—' ) . '</span>';
	} else {
		$deg = '<select id="cic-contact-f-degree" name="cic_contact_f[degree]"><option value="">None</option>';
		foreach ( CIC_ACCT_MAJORS as $k => $label ) {
			$deg .= '<option value="' . esc_attr( $k ) . '"' . selected( $c['degree'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$deg .= '</select>';
	}
	$cell( 'degree', 'Degree', $deg );
	foreach ( [
		'street'   => 'Street',
		'city'     => 'City',
		'region'   => 'State or region',
		'postcode' => 'Postal code',
		'country'  => 'Country',
	] as $k => $label ) {
		$cell( $k, $label, $input( $k, 'text', (string) ( $c['address'][ $k ] ?? '' ) ) );
	}
	echo '</table>';
}

/** The Account box: whether the Contact is connected. Near matches (cic_contact_maybe_list()) and the invitation follow it. */
function cic_contact_account_box( $post ): void {
	$c = cic_contact_get( (int) $post->ID );
	if ( $c && $c['user'] ) {
		$how = [
			'invitation' => 'by invitation',
			'email'      => 'by email',
			'confirmed'  => 'confirmed by staff',
		][ (string) ( $c['connected']['how'] ?? '' ) ] ?? '';
		$at  = (int) ( $c['connected']['at'] ?? 0 );
		echo '<p>' . esc_html( 'Connected' . ( $at ? ' ' . wp_date( get_option( 'date_format' ), $at ) : '' ) . ( '' !== $how ? ', ' . $how : '' ) . '.' ) . '</p>';
	} else {
		echo '<p>Not connected.</p>';
	}
	do_action( 'cic_contact_account_box_after', $post );
}

/**
 * In the Account box of an unconnected Contact: each near-match account waiting for staff, "{name} ({email})", with
 * "Connect" and "Not this person". Links, not forms, because the box sits inside the post's own form.
 */
function cic_contact_maybe_list( $post ): void {
	$c = cic_contact_get( (int) $post->ID );
	if ( ! $c || $c['user'] || ! $c['maybe'] ) {
		return;
	}
	echo '<ul class="cic-contact-maybe">';
	foreach ( $c['maybe'] as $uid ) {
		$u = get_userdata( (int) $uid );
		if ( ! $u ) {
			continue;
		}
		$args = [
			'cid' => (int) $post->ID,
			'uid' => (int) $uid,
		];
		$conn = wp_nonce_url( add_query_arg( array_merge( [ 'action' => 'cic_contact_connect' ], $args ), admin_url( 'admin-post.php' ) ), 'cic_contact_connect_' . (int) $post->ID );
		$not  = wp_nonce_url( add_query_arg( array_merge( [ 'action' => 'cic_contact_not' ], $args ), admin_url( 'admin-post.php' ) ), 'cic_contact_not_' . (int) $post->ID );
		echo '<li>' . esc_html( $u->display_name . ' (' . $u->user_email . ')' ) . '<br><a class="button button-small" href="' . esc_url( $conn ) . '">Connect</a> <a class="button button-small" href="' . esc_url( $not ) . '">Not this person</a></li>';
	}
	echo '</ul>';
}
add_action( 'cic_contact_account_box_after', 'cic_contact_maybe_list' );

/**
 * In the Account box of an unconnected Contact with an email: a role select and "Invite to sign up", or "{email} has an
 * account." when one has that email. The box sits inside the post's own form, so the controls join an empty form of
 * their own (printed in the footer) through their form attribute instead of nesting one.
 */
function cic_contact_invite_form( $post ): void {
	$c = cic_contact_get( (int) $post->ID );
	if ( ! $c || $c['user'] || '' === $c['email'] ) {
		return;
	}
	if ( get_user_by( 'email', $c['email'] ) ) {
		echo '<p>' . esc_html( $c['email'] . ' has an account.' ) . '</p>';
		return;
	}
	echo '<p><label for="cic-contact-invite-role">Invite as</label><br><select id="cic-contact-invite-role" name="role" form="cic-contact-invite-form">';
	foreach ( [ 'alumni', 'employer', 'community' ] as $k ) {
		echo '<option value="' . esc_attr( $k ) . '">' . esc_html( CIC_INVITE_ROLE_LABELS[ $k ] ) . '</option>';
	}
	echo '</select></p>';
	echo '<input type="hidden" form="cic-contact-invite-form" name="cid" value="' . esc_attr( (string) (int) $post->ID ) . '">';
	echo '<input type="hidden" form="cic-contact-invite-form" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'cic_contact_invite_' . (int) $post->ID ) ) . '">';
	echo '<p><button type="submit" class="button" form="cic-contact-invite-form">Invite to sign up</button></p>';
	$GLOBALS['cic_contact_invite_form'] = true;
}
add_action( 'cic_contact_account_box_after', 'cic_contact_invite_form' );

/** The empty form the invite controls belong to, outside the post's own form. */
function cic_contact_invite_form_footer(): void {
	if ( ! empty( $GLOBALS['cic_contact_invite_form'] ) ) {
		echo '<form id="cic-contact-invite-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cic_contact_invite"></form>';
	}
}
add_action( 'admin_footer', 'cic_contact_invite_form_footer' );

/** The To review box: staff's values that differed from the account's when the Contact connected. */
function cic_contact_kept_box( $post ): void {
	$c = cic_contact_get( (int) $post->ID );
	echo '<p>' . esc_html( 'These were the Contact’s details when it connected to the account, where they differed:' ) . '</p><ul>';
	foreach ( $c['kept'] ?? [] as $k ) {
		$when = wp_date( get_option( 'date_format' ), (int) ( $k['at'] ?? 0 ) );
		foreach ( (array) ( $k['values'] ?? [] ) as $field => $v ) {
			echo '<li>' . esc_html( $when . ': ' . ( CIC_CONTACT_FIELD_LABELS[ $field ] ?? $field ) . ': ' . ( $v['staff'] ?? '' ) . ' (account: ' . ( $v['account'] ?? '' ) . ')' ) . '</li>';
		}
	}
	echo '</ul>';
}

/**
 * Saves the Contact box. Any refusal saves nothing from the box (WordPress still saves the title) and is shown in one
 * error notice. Fields an account owns are never read from the form once the Contact is connected.
 */
function cic_contact_box_save( $post_id ): void {
	$post_id = (int) $post_id;
	if ( ! isset( $_POST['cic_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cic_contact_nonce'] ) ), 'cic_contact_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$in                  = wp_unslash( (array) ( $_POST['cic_contact_f'] ?? [] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value goes through cic_contact_clean()
	$locked              = cic_contact_locked( $post_id );
	[ $fields, $errors ] = cic_contact_clean( $in, $locked, (int) wp_date( 'Y' ) );
	$errors              = array_merge( $errors, cic_contact_validate( $post_id, $fields ) );
	if ( $errors ) {
		cic_flash( false, implode( ' ', $errors ) );
		return;
	}
	cic_contact_save_fields( $post_id, $fields );
	do_action( 'cic_contact_saved', $post_id );
}
add_action( 'save_post_ci_contact', 'cic_contact_box_save', 10 );

/** A connected Contact's name is its account's: a save from the screen keeps the stored title. */
function cic_contact_keep_title( array $data, array $postarr ): array {
	$id = (int) ( $postarr['ID'] ?? 0 );
	if ( ! empty( $GLOBALS['cic_contact_syncing'] ) ) {
		return $data; // cic_contact_copy() writing the account's name
	}
	if ( 'ci_contact' === ( $data['post_type'] ?? '' ) && $id && get_post_meta( $id, 'cic_contact_user', true ) ) {
		$data['post_title'] = (string) get_post_field( 'post_title', $id, 'raw' );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'cic_contact_keep_title', 10, 2 );

/** The Contacts list's columns: Name, Email, Organization, Class year, Tags and Account. */
function cic_contact_columns( array $cols ): array {
	return [
		'cb'                      => $cols['cb'] ?? '<input type="checkbox">',
		'title'                   => 'Name',
		'cic_email'               => 'Email',
		'cic_org'                 => 'Organization',
		'cic_class_year'          => 'Class year',
		'taxonomy-ci_contact_tag' => 'Tags',
		'cic_account'             => 'Account',
	];
}
add_filter( 'manage_ci_contact_posts_columns', 'cic_contact_columns' );

/** One cell of the list. */
function cic_contact_column( $col, $post_id ): void {
	$c = cic_contact_get( (int) $post_id );
	if ( ! $c ) {
		return;
	}
	if ( 'cic_email' === $col ) {
		echo esc_html( '' === $c['email'] ? '—' : $c['email'] );
	} elseif ( 'cic_org' === $col ) {
		echo esc_html( $c['org'] ? cic_ptitle( $c['org'] ) : '—' );
	} elseif ( 'cic_class_year' === $col ) {
		echo esc_html( '' === $c['class_year'] ? '—' : $c['class_year'] );
	} elseif ( 'cic_account' === $col ) {
		echo esc_html( $c['user'] ? 'Connected' : ( $c['maybe'] ? 'To confirm' : '—' ) );
	}
}
add_action( 'manage_ci_contact_posts_custom_column', 'cic_contact_column', 10, 2 );

/**
 * On the Contacts list (Organizations › Contacts, or the WordPress table behind it): the Contacts connected by matching
 * email that staff haven't seen yet, and the button to say so.
 */
function cic_contact_told_notice(): void {
	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which screen is showing
	$here = $s && ( 'edit-ci_contact' === $s->id || ( 'toplevel_page_cic-orgs' === $s->id && 'contacts' === sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) ) ) );
	if ( ! $here || ! cic_rel_can() ) {
		return;
	}
	$told = array_values( array_filter( array_map( 'intval', (array) get_option( 'cic_contact_told', [] ) ) ) );
	if ( ! $told ) {
		return;
	}
	ob_start();
	foreach ( $told as $id ) {
		$c = cic_contact_get( $id );
		if ( ! $c ) {
			continue;
		}
		echo '<li><a href="' . esc_url( get_edit_post_link( $id, 'raw' ) ) . '">' . esc_html( 'Connected by matching email: ' . $c['name'] . ' (' . $c['email'] . ')' ) . '</a></li>';
	}
	$items = ob_get_clean();
	if ( ! $items ) {
		return; // every listed Contact is gone: nothing to tell
	}
	echo '<div class="notice notice-info"><ul>' . $items . '</ul><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cic_contact_told_seen">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wp_nonce_field( 'cic_contact_told' );
	echo '<p><button class="button">Got it</button></p></form></div>';
}
add_action( 'admin_notices', 'cic_contact_told_notice' );
