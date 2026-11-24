<?php
/**
 * Career Interests: the Pathways and Industries a student has ticked as work they want to go into. Kept on the account
 * as user meta cic_career_interests = [ 'pathways' => int[], 'industries' => int[] ] (post IDs, so a rename keeps every
 * tick). Read them with cic_career_interests(), which leaves out anything not published now: a Pathway or Industry in
 * draft or in the trash hides its ticks, and they come back with it. Only the student changes them; staff see every
 * student's; faculty, partners and alumni see them only when the student shares 'career_interests' (directory.php).
 *
 * "Interests" on its own is the contact form's topics (contact.php); this is always career interests, cic_ci_*.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a request sent, as a list to store: only IDs that are in the two allowed lists, each once, in those lists'
 * order. Anything else sent gives empty lists.
 */
function cic_ci_clean( $in, array $pathway_ids, array $industry_ids ): array {
	$out = [];
	foreach ( [
		'pathways'   => $pathway_ids,
		'industries' => $industry_ids,
	] as $kind => $allowed ) {
		$sent         = is_array( $in ) && is_array( $in[ $kind ] ?? null ) ? $in[ $kind ] : [];
		$sent         = array_map( 'intval', array_filter( $sent, fn( $v ) => is_int( $v ) || ( is_string( $v ) && ctype_digit( $v ) ) ) );
		$out[ $kind ] = array_values( array_filter( array_map( 'intval', $allowed ), fn( $id ) => in_array( $id, $sent, true ) ) );
	}
	return $out;
}

/** The published Pathways and Industries, in the Pathways page's order: [ 'pathways' => [ [ id, name, majors ], … ], 'industries' => [ … ] ]. */
function cic_ci_options(): array {
	$out = [
		'pathways'   => [],
		'industries' => [],
	];
	foreach ( [
		'pathways'   => 'ci_pathway',
		'industries' => 'ci_industry',
	] as $kind => $pt ) {
		foreach ( cic_q( $pt ) as $p ) {
			$out[ $kind ][] = [
				'id'     => $p->ID,
				'name'   => $kind === 'pathways' ? cic_pathway_name( $p->post_title ) : $p->post_title,
				'majors' => cic_majors_of( $p->ID ),
			];
		}
	}
	return $out;
}

/** Everything kept for a person, hidden ones included: [ 'pathways' => int[], 'industries' => int[] ]. */
function cic_ci_stored( int $uid ): array {
	$v = cic_umeta_arr( $uid, 'cic_career_interests' );
	return [
		'pathways'   => array_values( array_unique( array_map( 'intval', (array) ( $v['pathways'] ?? [] ) ) ) ),
		'industries' => array_values( array_unique( array_map( 'intval', (array) ( $v['industries'] ?? [] ) ) ) ),
	];
}

/** A person's Career Interests as they stand now: the stored IDs that are published, in page order. */
function cic_career_interests( int $uid ): array {
	$o = cic_ci_options();
	return cic_ci_clean( cic_ci_stored( $uid ), array_column( $o['pathways'], 'id' ), array_column( $o['industries'], 'id' ) );
}

/** The same, as names. */
function cic_ci_names( int $uid ): array {
	$o   = cic_ci_options();
	$has = cic_career_interests( $uid );
	$out = [];
	foreach ( [ 'pathways', 'industries' ] as $kind ) {
		$out[ $kind ] = array_values( array_column( array_filter( $o[ $kind ], fn( $x ) => in_array( $x['id'], $has[ $kind ], true ) ), 'name' ) );
	}
	return $out;
}

/**
 * Who has Career Interests to change: a student, and a student still awaiting approval (they are asked straight after
 * setting up). Not a declined, suspended or removed account, which sits in the same Pending role; not staff, faculty,
 * partners or alumni.
 */
function cic_ci_can_edit( int $uid ): bool {
	$kind = cic_user_kind( $uid );
	if ( $kind === 'student' ) {
		return true;
	}
	return $kind === 'pending'
		&& get_user_meta( $uid, 'cic_req_role', true ) === 'student'
		&& get_user_meta( $uid, 'cic_onboarded', true )
		&& ! ( function_exists( 'cic_is_external' ) && cic_is_external( $uid ) )
		&& in_array( (string) get_user_meta( $uid, 'cic_status', true ), [ '', 'pending' ], true );
}

/** A deleted Pathway or Industry leaves everyone's list ($kind: 'pathways' or 'industries'). Returns how many people had it. */
function cic_ci_forget( string $kind, int $id ): int {
	$n = 0;
	foreach ( get_users(
		[
			'meta_key'     => 'cic_career_interests', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only when staff delete a Pathway or Industry for good
			'meta_compare' => 'EXISTS',
			'fields'       => 'ID',
		]
	) as $uid ) {
		$v = cic_ci_stored( (int) $uid );
		if ( in_array( $id, $v[ $kind ] ?? [], true ) ) {
			$v[ $kind ] = array_values( array_diff( $v[ $kind ], [ $id ] ) );
			update_user_meta( (int) $uid, 'cic_career_interests', $v );
			++$n;
		}
	}
	return $n;
}
add_action(
	'deleted_post',
	function ( $post_id, $post = null ) {
		$kind = [
			'ci_pathway'  => 'pathways',
			'ci_industry' => 'industries',
		][ $post ? $post->post_type : '' ] ?? '';
		if ( $kind ) {
			cic_ci_forget( $kind, (int) $post_id );
		}
	},
	10,
	2
);

add_action(
	'rest_api_init',
	function () {
		/* The student's whole list, replaced on each change. Nothing is logged: the list as it stands is what matters. */
		register_rest_route(
			'ci/v1',
			'/me/career-interests',
			[
				'methods'             => 'POST',
				'permission_callback' => cic_rest_user(),
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					if ( ! cic_ci_can_edit( $uid ) ) {
						return cic_bad( 'Career interests are for student accounts.' );
					}
					if ( $q->has_param( 'pathways' ) || $q->has_param( 'industries' ) || ! $q->get_param( 'asked' ) ) {
						$o    = cic_ci_options();
						$now  = [
							'pathways'   => array_column( $o['pathways'], 'id' ),
							'industries' => array_column( $o['industries'], 'id' ),
						];
						$new  = cic_ci_clean(
							[
								'pathways'   => $q->get_param( 'pathways' ),
								'industries' => $q->get_param( 'industries' ),
							],
							$now['pathways'],
							$now['industries']
						);
						$kept = cic_ci_stored( $uid );
						foreach ( $new as $kind => $ids ) {
							// one in draft or in the trash isn't on the page to be unticked: its tick waits for it to come back
							$new[ $kind ] = array_values( array_merge( $ids, array_diff( $kept[ $kind ], $now[ $kind ] ) ) );
						}
						update_user_meta( $uid, 'cic_career_interests', $new );
					}
					if ( $q->get_param( 'asked' ) ) {
						update_user_meta( $uid, 'cic_ci_asked', time() );
					}
					return cic_ok( $uid );
				},
			]
		);
	}
);
