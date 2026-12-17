<?php
/**
 * Relationships: the Trash rules for Organizations and Contacts.
 *
 * An Organization with Members is never moved to the Trash, from any screen or the API (cic_org_trash_refusal(), on
 * pre_trash_post); in wp-admin the reason is said. Delete permanently is left as WordPress does it. Nothing deletes on
 * its own: a trashed Organization stays in the Trash until staff delete it there (cic_org_keep_trash(), the twin of
 * cic_contact_keep_trash()). A restored Organization or Contact gets back the state it had rather than WordPress's
 * Draft (cic_rel_untrash_status()).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Why an Organization with $k Members can't be moved to the Trash: 'has 1 Member: …' or 'has {k} Members: …'. */
function cic_org_members_reason( int $k ): string {
	return ( 1 === $k ? 'has 1 Member' : 'has ' . $k . ' Members' ) . ': move or remove them first';
}

/** Why an Organization (a post or ID) can't be moved to the Trash, or '' when it can: it still has Members. '' for anything but an Organization. */
function cic_org_trash_refusal( $post ): string {
	$post = get_post( $post );
	if ( ! $post || 'ci_org' !== $post->post_type ) {
		return '';
	}
	$k = count( cic_org_members( $post->ID ) );
	return $k > 0 ? cic_org_members_reason( $k ) : '';
}

/* An Organization with Members isn't moved to the Trash, from any screen or the API; in wp-admin the reason is said. */
add_filter(
	'pre_trash_post',
	function ( $check, $post ) {
		$why = cic_org_trash_refusal( $post );
		if ( '' === $why ) {
			return $check;
		}
		if ( is_admin() && ! wp_doing_ajax() ) {
			wp_die(
				esc_html( 'Not moved to the Trash: “' . cic_ptitle( get_post( $post )->ID ) . '” ' . $why . '.' ),
				'',
				[
					'response'  => 409,
					'back_link' => true,
				]
			);
		}
		return false;
	},
	10,
	2
);

/**
 * Nothing deletes on its own: WordPress's daily emptying of the Trash (wp_scheduled_delete, run by cron) would delete
 * a trashed Organization for good. Refused for an Organization during cron, except an auto-draft (WordPress's own cleanup
 * of unsaved Add Organization visits); trashed Organizations stay until staff delete them.
 */
function cic_org_keep_trash( $delete, $post ) {
	if ( $post && 'ci_org' === $post->post_type && 'auto-draft' !== ( $post->post_status ?? '' ) && wp_doing_cron() ) {
		return false;
	}
	return $delete;
}
add_filter( 'pre_delete_post', 'cic_org_keep_trash', 10, 2 );

/** Restoring a trashed Organization or Contact gives back the state it had; WordPress would restore it as a Draft. */
function cic_rel_untrash_status( $status, $id, $previous ) {
	return in_array( get_post_type( $id ), [ 'ci_org', 'ci_contact' ], true ) && in_array( $previous, [ 'publish', 'future', 'draft', 'pending', 'private' ], true ) ? $previous : $status;
}
add_filter( 'wp_untrash_post_status', 'cic_rel_untrash_status', 10, 3 );
