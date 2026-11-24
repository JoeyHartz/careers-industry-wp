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

/** The published Pathways and Industries, in the Pathways page's order: [ 'pathways' => [ [ id, name, majors, url ], … ], 'industries' => [ … ] ]. url is its page's address, '' while it has none. */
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
				'url'    => function_exists( 'cic_pp_url' ) ? cic_pp_url( $p->ID ) : '',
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

/**
 * The Career Interests report's rows, [ kind, name, major, class, students ]: each Pathway then each Industry that
 * anyone ticked (page order, then major, then class), then who ticked nothing, then everyone, per major and class.
 *
 * $people: [ [ 'major' => label, 'year' => int|string, 'pathways' => int[], 'industries' => int[] ], … ].
 * $names: [ 'pathways' => [ id => name ], 'industries' => [ id => name ] ] in page order. An ID not in it is ignored,
 * so someone with only such IDs ticked nothing.
 */
function cic_ci_tally( array $people, array $names ): array {
	$by    = []; // kind => id => "major|year" => n
	$none  = [];
	$all   = [];
	$split = fn( string $k ) => explode( '|', $k, 2 );
	$class = function ( string $a, string $b ) use ( $split ) {
		[ $ma, $ya ] = $split( $a );
		[ $mb, $yb ] = $split( $b );
		return [ $ma, (int) $ya, $ya ] <=> [ $mb, (int) $yb, $yb ];
	};
	foreach ( $people as $p ) {
		$k         = $p['major'] . '|' . $p['year'];
		$all[ $k ] = ( $all[ $k ] ?? 0 ) + 1;
		$any       = false;
		foreach ( [ 'pathways', 'industries' ] as $kind ) {
			foreach ( array_unique( array_map( 'intval', (array) ( $p[ $kind ] ?? [] ) ) ) as $id ) {
				if ( isset( $names[ $kind ][ $id ] ) ) {
					$by[ $kind ][ $id ][ $k ] = ( $by[ $kind ][ $id ][ $k ] ?? 0 ) + 1;
					$any                      = true;
				}
			}
		}
		if ( ! $any ) {
			$none[ $k ] = ( $none[ $k ] ?? 0 ) + 1;
		}
	}
	$year = fn( string $y ) => ctype_digit( $y ) ? (int) $y : $y;
	$rows = [];
	foreach ( [
		'pathways'   => 'Pathway',
		'industries' => 'Industry',
	] as $kind => $label ) {
		foreach ( $names[ $kind ] ?? [] as $id => $name ) {
			$g = $by[ $kind ][ $id ] ?? [];
			uksort( $g, $class );
			foreach ( $g as $k => $n ) {
				[ $m, $y ] = $split( (string) $k );
				$rows[]    = [ $label, $name, $m, $year( $y ), $n ];
			}
		}
	}
	foreach ( [
		'No interests ticked' => $none,
		'All students'        => $all,
	] as $label => $g ) {
		uksort( $g, $class );
		foreach ( $g as $k => $n ) {
			[ $m, $y ] = $split( (string) $k );
			$rows[]    = [ $label, '', $m, $year( $y ), $n ];
		}
	}
	return $rows;
}

/** Reports › Career Interests: [ title, description, headers, rows ]. Approved students, and the classes that became alumni. */
function cic_ci_report(): array {
	$o      = cic_ci_options();
	$names  = [
		'pathways'   => array_column( $o['pathways'], 'name', 'id' ),
		'industries' => array_column( $o['industries'], 'name', 'id' ),
	];
	$people = [];
	$ids    = array_merge(
		get_users(
			[
				'role'   => 'ci_student',
				'fields' => 'ID',
				'number' => -1,
			]
		),
		get_users(
			[
				'role'         => 'ci_alumni',
				'meta_key'     => 'cic_converted', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a staff report
				'meta_compare' => 'EXISTS',
				'fields'       => 'ID',
				'number'       => -1,
			]
		)
	);
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $uid ) {
		$people[] = [
			'major' => cic_user_major_label( $uid ) ?: '—',
			'year'  => (int) get_user_meta( $uid, 'cic_grad_year', true ) ?: '—',
		] + cic_ci_stored( $uid );
	}
	return [
		'Career Interests',
		'What students want to go into: students per Pathway and Industry, by major and class. Approved students and past classes; every student counts, shared or not. The dates above don’t apply.',
		[ 'Kind', 'Name', 'Major', 'Class of', 'Students' ],
		cic_ci_tally( $people, $names ),
	];
}

/** How many people who can still change their list (students, and students awaiting approval) ticked each Pathway and Industry. */
function cic_ci_counts(): array {
	$out = [
		'pathways'   => [],
		'industries' => [],
	];
	foreach ( get_users(
		[
			'role__in'     => [ 'ci_student', 'ci_pending' ],
			'meta_key'     => 'cic_career_interests', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- the Pathways and Industries screens only
			'meta_compare' => 'EXISTS',
			'fields'       => 'ID',
			'number'       => -1,
		]
	) as $uid ) {
		if ( ! cic_ci_can_edit( (int) $uid ) ) {
			continue;
		}
		foreach ( cic_ci_stored( (int) $uid ) as $kind => $ids ) {
			foreach ( $ids as $id ) {
				$out[ $kind ][ $id ] = ( $out[ $kind ][ $id ] ?? 0 ) + 1;
			}
		}
	}
	return $out;
}

/**
 * The staff account screen's Career Interests: what a student ticked and whether they share it; for someone who was
 * converted to alumni, what they had ticked as a student. Nothing here changes them: only the student does.
 */
function cic_ci_admin_rows( int $uid ): void {
	$kind = cic_user_kind( $uid );
	$alum = $kind === 'alumni' && get_user_meta( $uid, 'cic_converted', true );
	if ( ! cic_ci_can_edit( $uid ) && ! $alum ) {
		return;
	}
	$n = cic_ci_names( $uid );
	if ( $alum && ! $n['pathways'] && ! $n['industries'] ) {
		return;
	}
	$said = [];
	if ( $n['pathways'] ) {
		$said[] = 'Pathways: ' . implode( ', ', $n['pathways'] );
	}
	if ( $n['industries'] ) {
		$said[] = 'Industries: ' . implode( ', ', $n['industries'] );
	}
	$note = $alum ? '(as a student; kept for staff)' : ( $said ? ( in_array( 'career_interests', cic_student_shares( $uid ), true ) ? '(shared)' : '(not shared)' ) : '' );
	echo '<table class="form-table" role="presentation"><tr><th>Career Interests</th><td>' . ( $said ? implode( '<br>', array_map( 'esc_html', $said ) ) : 'None ticked' ) . ( $note ? ' <span class="description">' . esc_html( $note ) . '</span>' : '' ) . '</td></tr></table>';
}

/*
 * Before a Pathway or Industry that students ticked goes to the trash, staff are told how many (WordPress trashes in
 * one click, with no screen of its own to say it on). An entry nobody ticked is trashed as always.
 */
add_action(
	'admin_footer',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$kind   = $screen && in_array( $screen->base, [ 'edit', 'post' ], true ) ? ( [
			'ci_pathway'  => 'pathways',
			'ci_industry' => 'industries',
		][ $screen->post_type ] ?? '' ) : '';
		if ( ! $kind ) {
			return;
		}
		$counts = cic_ci_counts()[ $kind ];
		if ( ! $counts ) {
			return;
		}
		?>
		<script>
		( function () {
			var n = <?php echo wp_json_encode( (object) $counts ); ?>;
			document.addEventListener( 'click', function ( e ) {
				var a = e.target && e.target.closest ? e.target.closest( 'a.submitdelete' ) : null;
				if ( ! a || ! /[?&]action=trash(&|$)/.test( a.href ) ) { return; }
				var m = /[?&]post=(\d+)/.exec( a.href ), c = m ? n[ m[1] ] : 0;
				if ( c && ! window.confirm( ( c === 1 ? '1 student' : c + ' students' ) + ' ticked this as a Career Interest. In the trash it is hidden from their lists and comes back if you restore it. Deleting it permanently removes it from their lists. Move it to the trash?' ) ) {
					e.preventDefault();
				}
			} );
		} )();
		</script>
		<?php
	}
);

add_action(
	'rest_api_init',
	function () {
		/* A student's Career Interests: one tick or untick at a time, or the whole list from the screen after setting up. Nothing is logged: the list as it stands is what matters. */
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
					$o    = cic_ci_options();
					$now  = [
						'pathways'   => array_column( $o['pathways'], 'id' ),
						'industries' => array_column( $o['industries'], 'id' ),
					];
					$kept = cic_ci_stored( $uid );
					$kind = (string) $q->get_param( 'kind' );
					if ( isset( $now[ $kind ] ) ) {
						// One tick or untick (the Pathways page, My interests): applied to the list as it is stored now, so a
						// page that loaded an older list can't undo what was ticked elsewhere since.
						$id = (int) $q->get_param( 'id' );
						$on = rest_sanitize_boolean( $q->get_param( 'on' ) );
						if ( $on && in_array( $id, $now[ $kind ], true ) && ! in_array( $id, $kept[ $kind ], true ) ) {
							$kept[ $kind ][] = $id;
							update_user_meta( $uid, 'cic_career_interests', $kept );
						} elseif ( ! $on && in_array( $id, $kept[ $kind ], true ) ) {
							$kept[ $kind ] = array_values( array_diff( $kept[ $kind ], [ $id ] ) );
							update_user_meta( $uid, 'cic_career_interests', $kept );
						}
					} elseif ( is_array( $q->get_param( 'pathways' ) ) && is_array( $q->get_param( 'industries' ) ) ) {
						// The whole list (the screen after setting up): both lists must be sent, so a request with one missing
						// never empties the other.
						$new = cic_ci_clean(
							[
								'pathways'   => $q->get_param( 'pathways' ),
								'industries' => $q->get_param( 'industries' ),
							],
							$now['pathways'],
							$now['industries']
						);
						foreach ( $new as $k => $ids ) {
							// one in draft or in the trash isn't on the page to be unticked: its tick waits for it to come back
							$new[ $k ] = array_values( array_merge( $ids, array_diff( $kept[ $k ], $now[ $k ] ) ) );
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
