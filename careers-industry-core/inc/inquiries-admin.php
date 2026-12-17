<?php
/**
 * Inquiries in wp-admin (1.21.0): the list shows who wrote, about what, and whether it's been answered; each inquiry
 * has a status (New, Replied, Closed), a Reply by email action and a details box instead of raw text.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_INQ_STATUS = [
	'new'     => 'New',
	'replied' => 'Replied',
	'closed'  => 'Closed',
];

/** An inquiry's fields, read from what the contact form saved: [ Interest, Name, Organization, Email, message ]. */
function cic_inq_fields( $post ) {
	$post = get_post( $post );
	$out  = [
		'Interest'     => '',
		'Name'         => '',
		'Organization' => '',
		'Email'        => '',
		'message'      => '',
	];
	if ( ! $post ) {
		return $out;
	}
	$parts = preg_split( '/\R\R/', (string) $post->post_content, 2 );
	foreach ( preg_split( '/\R/', $parts[0] ) as $line ) {
		if ( preg_match( '/^(Interest|Name|Organization|Email): ?(.*)$/', $line, $m ) ) {
			$out[ $m[1] ] = trim( $m[2] );
		}
	}
	$out['message'] = trim( (string) ( $parts[1] ?? '' ) );
	return $out;
}
function cic_inq_status( $id ) {
	$s = (string) get_post_meta( $id, 'ci_inq_status', true );
	return isset( CIC_INQ_STATUS[ $s ] ) ? $s : 'new';
}
function cic_inq_new_count() {
	$n = get_transient( 'cic_inq_new' );
	if ( $n === false ) {
		global $wpdb;
		$n = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'ci_inq_status'
			 WHERE p.post_type = 'ci_inquiry' AND p.post_status IN ('private','publish') AND ( m.meta_value IS NULL OR m.meta_value = 'new' )"
		);
		set_transient( 'cic_inq_new', $n, 5 * MINUTE_IN_SECONDS );
	}
	return (int) $n;
}
function cic_inq_set_status( $id, $status ) {
	if ( isset( CIC_INQ_STATUS[ $status ] ) && get_post_type( $id ) === 'ci_inquiry' ) {
		update_post_meta( $id, 'ci_inq_status', $status );
		delete_transient( 'cic_inq_new' );
	}
}
add_action( 'save_post_ci_inquiry', fn() => delete_transient( 'cic_inq_new' ) );
// a delete for good (privacy erasure) fires no save_post, so the New count is cleared here too
add_action(
	'deleted_post',
	function ( $id, $post ) {
		if ( $post && 'ci_inquiry' === $post->post_type ) {
			delete_transient( 'cic_inq_new' );
		}
	},
	10,
	2
);

/* Before 1.21.0 inquiries had no status: older than two weeks counts as closed, newer as new. */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'cic_inq_v' ) === '1' ) {
			return;
		}
		update_option( 'cic_inq_v', '1', true );
		foreach ( get_posts(
			[
				'post_type'   => 'ci_inquiry',
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'date_query'  => [ [ 'before' => '14 days ago' ] ],
			]
		) as $id ) {
			if ( ! get_post_meta( $id, 'ci_inq_status', true ) ) {
				update_post_meta( $id, 'ci_inq_status', 'closed' );
			}
		}
		delete_transient( 'cic_inq_new' );
	}
);

/* Menu badge: new inquiries, on the Inquiries menu and its Inbox. */
add_action(
	'admin_menu',
	function () {
		global $menu, $submenu;
		$n = current_user_can( 'manage_options' ) ? cic_inq_new_count() : 0;
		if ( ! $n ) {
			return;
		}
		foreach ( $menu as &$top ) {
			if ( ( $top[2] ?? '' ) === 'edit.php?post_type=ci_inquiry' ) {
				$top[0] .= cic_menu_badge( $n );
			}
		}
		unset( $top );
		if ( empty( $submenu['edit.php?post_type=ci_inquiry'] ) ) {
			return;
		}
		// by reference on the menu itself: looping over a copy (`?? []`) would change nothing
		foreach ( $submenu['edit.php?post_type=ci_inquiry'] as &$item ) {
			if ( ( $item[2] ?? '' ) === 'edit.php?post_type=ci_inquiry' ) {
				$item[0] .= cic_menu_badge( $n );
			}
		}
		unset( $item );
	},
	99
);

/* ---------- The list ---------- */
add_filter(
	'manage_ci_inquiry_posts_columns',
	fn( $c ) => [
		'cb'        => $c['cb'] ?? '',
		'title'     => 'Inquiry',
		'ci_from'   => 'From',
		'ci_topic'  => 'Topic',
		'ci_status' => 'Status',
		'date'      => 'Received',
	]
);
add_action(
	'manage_ci_inquiry_posts_custom_column',
	function ( $col, $id ) {
		$f = cic_inq_fields( $id );
		if ( $col === 'ci_from' ) {
			echo esc_html( $f['Name'] ) . ( $f['Organization'] ? '<br><span class="description">' . esc_html( $f['Organization'] ) . '</span>' : '' ) . ( $f['Email'] ? '<br><a href="mailto:' . esc_attr( $f['Email'] ) . '">' . esc_html( $f['Email'] ) . '</a>' : '' );
		} elseif ( $col === 'ci_topic' ) {
			echo esc_html( $f['Interest'] );
		} elseif ( $col === 'ci_status' ) {
			$s = cic_inq_status( $id );
			echo '<span class="cic-inq-s cic-inq-' . esc_attr( $s ) . '">' . esc_html( CIC_INQ_STATUS[ $s ] ) . '</span>';
		}
	},
	10,
	2
);
// row actions: reply, and change status in one click
add_filter(
	'post_row_actions',
	function ( $a, $post ) {
		if ( $post->post_type !== 'ci_inquiry' ) {
			return $a;
		}
		$f = cic_inq_fields( $post );
		unset( $a['inline hide-if-no-js'], $a['view'] );
		$out = [];
		if ( is_email( $f['Email'] ) ) {
			$out['reply'] = '<a href="' . esc_url( 'mailto:' . $f['Email'] . '?subject=' . rawurlencode( 'Re: ' . $f['Interest'] . ' (Careers & Industry)' ) ) . '">Reply by email</a>';
		}
		foreach ( CIC_INQ_STATUS as $k => $label ) {
			if ( $k !== cic_inq_status( $post->ID ) ) {
				$out[ 'mark-' . $k ] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cic_inq_status&id=' . $post->ID . '&s=' . $k ), 'cic_inq_status_' . $post->ID ) ) . '">Mark ' . esc_html( strtolower( $label ) ) . '</a>';
			}
		}
		return $out + $a;
	},
	10,
	2
);
add_action(
	'admin_post_cic_inq_status',
	function () {
		$id = absint( $_GET['id'] ?? 0 );
		check_admin_referer( 'cic_inq_status_' . $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			wp_die( 'You can’t change that inquiry.' );
		}
		cic_inq_set_status( $id, sanitize_key( wp_unslash( $_GET['s'] ?? '' ) ) );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=ci_inquiry' ) );
		exit;
	}
);
// bulk: mark several at once
add_filter(
	'bulk_actions-edit-ci_inquiry',
	function ( $a ) {
		foreach ( CIC_INQ_STATUS as $k => $label ) {
			$a[ 'cic_mark_' . $k ] = 'Mark ' . strtolower( $label );
		}
		return $a;
	}
);
add_filter(
	'handle_bulk_actions-edit-ci_inquiry',
	function ( $to, $action, $ids ) {
		if ( strpos( $action, 'cic_mark_' ) !== 0 ) {
			return $to;
		}
		$s = substr( $action, 9 );
		foreach ( $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) ) {
				cic_inq_set_status( (int) $id, $s );
			}
		}
		return add_query_arg( 'cic_marked', count( $ids ), $to );
	},
	10,
	3
);
// status filter links above the list: All | New | Replied | Closed
add_filter(
	'views_edit-ci_inquiry',
	function ( $views ) {
		$cur  = sanitize_key( wp_unslash( $_GET['inq_status'] ?? '' ) );
		$base = admin_url( 'edit.php?post_type=ci_inquiry' );
		$out  = [ 'all' => '<a href="' . esc_url( $base ) . '"' . ( $cur ? '' : ' class="current"' ) . '>All</a>' ];
		foreach ( CIC_INQ_STATUS as $k => $label ) {
			$n         = $k === 'new' ? ' <span class="count">(' . cic_inq_new_count() . ')</span>' : '';
			$out[ $k ] = '<a href="' . esc_url( add_query_arg( 'inq_status', $k, $base ) ) . '"' . ( $cur === $k ? ' class="current"' : '' ) . '>' . esc_html( $label ) . $n . '</a>';
		}
		return $out;
	}
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || $q->get( 'post_type' ) !== 'ci_inquiry' ) {
			return;
		}
		$s = sanitize_key( wp_unslash( $_GET['inq_status'] ?? '' ) );
		if ( $s === 'new' ) {
			$q->set(
				'meta_query',
				[
					'relation' => 'OR',
					[
						'key'     => 'ci_inq_status',
						'compare' => 'NOT EXISTS',
					],
					[
						'key'   => 'ci_inq_status',
						'value' => 'new',
					],
				]
			);
		} elseif ( isset( CIC_INQ_STATUS[ $s ] ) ) {
			$q->set( 'meta_key', 'ci_inq_status' );
			$q->set( 'meta_value', $s );
		}
	}
);
add_action(
	'admin_notices',
	function () {
		$n = absint( $_GET['cic_marked'] ?? 0 );
		if ( $n && ( get_current_screen()->id ?? '' ) === 'edit-ci_inquiry' ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( '%d %s updated.', $n, $n === 1 ? 'inquiry' : 'inquiries' ) ) . '</p></div>';
		}
	}
);

/* ---------- One inquiry: its details and status, instead of raw text ---------- */
add_action(
	'admin_init',
	function () {
		remove_post_type_support( 'ci_inquiry', 'editor' );
	}
);
add_action(
	'add_meta_boxes_ci_inquiry',
	function () {
		add_meta_box(
			'cic-inq',
			'Inquiry',
			function ( $post ) {
				$f = cic_inq_fields( $post );
				wp_nonce_field( 'cic_inq_save', 'cic_inq_nonce' );
				echo '<table class="form-table" role="presentation">';
				foreach ( [ 'Name', 'Organization', 'Email', 'Interest' ] as $k ) {
					if ( $f[ $k ] !== '' ) {
						$v = $k === 'Email' && is_email( $f[ $k ] ) ? '<a href="mailto:' . esc_attr( $f[ $k ] ) . '">' . esc_html( $f[ $k ] ) . '</a>' : esc_html( $f[ $k ] );
						echo '<tr><th scope="row">' . esc_html( $k === 'Interest' ? 'Topic' : $k ) . '</th><td>' . $v . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
					}
				}
				echo '<tr><th scope="row">Message</th><td>' . ( $f['message'] !== '' ? '<div style="white-space:pre-wrap;max-width:720px">' . esc_html( $f['message'] ) . '</div>' : '<span class="description">No message.</span>' ) . '</td></tr>';
				echo '<tr><th scope="row">Status</th><td>';
				foreach ( CIC_INQ_STATUS as $k => $label ) {
					echo '<label style="margin-right:16px"><input type="radio" name="cic_inq_status" value="' . esc_attr( $k ) . '"' . checked( cic_inq_status( $post->ID ), $k, false ) . '> ' . esc_html( $label ) . '</label>';
				}
				echo '</td></tr></table>';
				if ( is_email( $f['Email'] ) ) {
					echo '<p><a class="button button-primary" href="' . esc_url( 'mailto:' . $f['Email'] . '?subject=' . rawurlencode( 'Re: ' . $f['Interest'] . ' (Careers & Industry)' ) ) . '">Reply by email</a> <span class="description">Then mark it Replied.</span></p>';
				}
			},
			'ci_inquiry',
			'normal',
			'high'
		);
	}
);
add_action(
	'save_post_ci_inquiry',
	function ( $id ) {
		if ( ! isset( $_POST['cic_inq_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cic_inq_nonce'] ) ), 'cic_inq_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		cic_inq_set_status( $id, sanitize_key( wp_unslash( $_POST['cic_inq_status'] ?? '' ) ) );
	},
	20
);
