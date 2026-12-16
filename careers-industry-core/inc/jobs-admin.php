<?php
/**
 * Jobs › Active and Jobs › Closed (IA phase 4, 2026-12-15): the jobs stored from the feed (inc/jobs-store.php).
 *
 *  Active   the feed's jobs on the board now, with the approved partner jobs (labeled Partner, linking to Partners ›
 *           Proposals, where they are managed), and Hide from the board or Show on the board for a feed job
 *  Closed   the feed's jobs that left it, newest closed first, with the date each closed
 *
 * Both: title (linking to the posting), company (linking to its Organization when there is one), program, type,
 * location, date found, apply by, and how many students saved it; a search and a program filter; 50 to a page.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Rows on a page of Jobs › Active or Closed. */
const CIC_JOBS_PER_PAGE = 50;

/**
 * PURE. The rows that match a search and a program, in order. $rows: [ data (a posting), … ]; $s: words found in the
 * title, company or location (any letter case); $program: the posting's program exactly ('' for all).
 */
function cic_jobs_filter( array $rows, string $s, string $program ): array {
	$s = strtolower( trim( $s ) );
	return array_values(
		array_filter(
			$rows,
			function ( $r ) use ( $s, $program ) {
				$d = $r['data'];
				if ( '' !== $program && (string) ( $d['program'] ?? '' ) !== $program ) {
					return false;
				}
				if ( '' === $s ) {
					return true;
				}
				$hay = strtolower( implode( ' ', [ (string) ( $d['title'] ?? '' ), (string) ( $d['company'] ?? '' ), (string) ( $d['location'] ?? '' ) ] ) );
				return str_contains( $hay, $s );
			}
		)
	);
}

/** Jobs › Active. */
function cic_jobs_active_page() {
	cic_jobs_list_page( 'active' );
}

/** Jobs › Closed. */
function cic_jobs_closed_page() {
	cic_jobs_list_page( 'closed' );
}

/**
 * One of the two tables. Active adds the partner jobs first (cic_jobsub_public()) and a Hide or Show button for each
 * feed job; Closed lists the newest closed first and adds the date each closed.
 */
function cic_jobs_list_page( string $state ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$active = 'active' === $state;
	cic_jobs_first_import();
	$rows = cic_jobs_records( $state );
	if ( ! $active ) {
		usort( $rows, fn( $a, $b ) => $b['closed'] <=> $a['closed'] ?: $a['order'] <=> $b['order'] );
	}
	if ( $active ) {
		$partner = [];
		foreach ( (array) cic_jobsub_public() as $j ) {
			if ( is_array( $j ) ) {
				$partner[] = [
					'id'      => 0,
					'key'     => cic_sj_key( $j ),
					'data'    => $j,
					'partner' => true,
					'hidden'  => false,
				];
			}
		}
		$rows = array_merge( $partner, $rows );
	}
	$programs = array_values( array_unique( array_filter( array_map( fn( $r ) => (string) ( $r['data']['program'] ?? '' ), $rows ) ) ) );
	sort( $programs, SORT_NATURAL | SORT_FLAG_CASE );
	[ $paged, $s ] = cic_list_q();
	$program       = sanitize_text_field( wp_unslash( $_GET['program'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which program to list
	$program       = in_array( $program, $programs, true ) ? $program : '';
	$shown         = cic_jobs_filter( $rows, $s, $program );
	$total         = count( $shown );
	$shown         = array_slice( $shown, ( min( $paged, max( 1, (int) ceil( $total / CIC_JOBS_PER_PAGE ) ) ) - 1 ) * CIC_JOBS_PER_PAGE, CIC_JOBS_PER_PAGE );
	$saves         = cic_sj_saves();
	$look          = cic_sj_look();
	$nonce         = wp_create_nonce( 'cic_job_hide' );

	[ $jstate, $time, $err ] = cic_jobs_state();
	if ( 'ok' !== $jstate ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html(
			'failed' === $jstate
				? 'The job feed couldn’t be read, so no jobs are stored yet. See Jobs › Settings.'
				: 'The job feed couldn’t be read since ' . wp_date( 'M j, g:i a', $time ) . ', so these jobs are as of then. See Jobs › Settings.'
		) . '</p></div>';
	}
	echo '<div class="cic-jobs-tools">';
	echo cic_list_search( 'Title, company or location' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	if ( $programs ) {
		echo '<form method="get" class="cic-jobs-program" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="cic-jobs"><input type="hidden" name="tab" value="' . esc_attr( $state ) . '">';
		if ( '' !== $s ) {
			echo '<input type="hidden" name="s" value="' . esc_attr( $s ) . '">';
		}
		echo '<label for="cic-jobs-program">Program</label> <select id="cic-jobs-program" name="program"><option value="">All programs</option>';
		foreach ( $programs as $p ) {
			echo '<option value="' . esc_attr( $p ) . '"' . selected( $p, $program, false ) . '>' . esc_html( $p ) . '</option>';
		}
		echo '</select> <button class="button">Show</button></form>';
	}
	echo '</div>';
	echo cic_list_pager( $total, CIC_JOBS_PER_PAGE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped
	if ( ! $shown ) {
		echo '<p class="cic-jobs-none">' . esc_html( '' !== $s || '' !== $program ? 'No jobs match.' : ( $active ? 'No active jobs.' : 'No closed jobs yet. A job moves here when it leaves the feed.' ) ) . '</p>';
		return;
	}
	$head = [ 'Job', 'Company', 'Program', 'Type', 'Location', 'Found', 'Apply by' ];
	$head = array_merge( $head, $active ? [] : [ 'Closed' ], [ 'Saved by' ], $active ? [ '<span class="screen-reader-text">Board</span>' ] : [] );
	echo '<table class="widefat striped cic-jobs-table"><thead><tr>';
	foreach ( $head as $h ) {
		echo '<th scope="col">' . wp_kses( $h, [ 'span' => [ 'class' => [] ] ] ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $shown as $r ) {
		$d     = $r['data'];
		$title = (string) ( $d['title'] ?? '' );
		$link  = (string) ( $d['link'] ?? '' );
		$co    = (string) ( $d['company'] ?? '' );
		$org   = cic_sj_match( $d, $look );
		$n     = count( $saves[ $r['key'] ] ?? [] );
		$pills = '';
		if ( ! empty( $r['partner'] ) ) {
			$pills .= ' <a class="cic-pill is-info" href="' . esc_url( cic_admin_url( 'cic-orgs', 'subs' ) ) . '">Partner</a>';
		}
		if ( $r['hidden'] ) {
			$pills .= ' <span class="cic-pill is-warn">Hidden from the board</span>';
		}
		echo '<tr' . ( $r['id'] ? ' id="job-' . (int) $r['id'] . '"' : '' ) . '>';
		echo '<td><b>' . ( wp_http_validate_url( $link ) ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $title ) . '<span class="screen-reader-text"> (opens in a new tab)</span></a>' : esc_html( $title ) ) . '</b>' . $pills . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $pills is built escaped
		echo '<td>' . cic_org_admin_link( $org, $co ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cic_org_admin_link() escapes
		foreach ( [ 'program', 'type', 'location', 'found', 'apply_by' ] as $k ) {
			$v = (string) ( $d[ $k ] ?? '' );
			echo '<td>' . esc_html( '' !== $v ? $v : '—' ) . '</td>';
		}
		if ( ! $active ) {
			echo '<td>' . esc_html( $r['closed'] ? wp_date( 'Y-m-d', $r['closed'] ) : '—' ) . '</td>';
		}
		echo '<td>' . esc_html( 1 === $n ? '1 student' : $n . ' students' ) . '</td>';
		if ( $active ) {
			echo '<td>';
			if ( $r['id'] ) {
				// the nonce without wp_nonce_field()'s id, which every row would repeat
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( $nonce ) . '">';
				echo '<input type="hidden" name="action" value="cic_job_hide"><input type="hidden" name="id" value="' . (int) $r['id'] . '">';
				if ( $r['hidden'] ) {
					echo '<button type="submit" class="button-link" aria-label="' . esc_attr( 'Show ' . $title . ' on the board' ) . '">Show on the board</button>';
				} else {
					echo '<input type="hidden" name="hide" value="1"><button type="submit" class="button-link" aria-label="' . esc_attr( 'Hide ' . $title . ' from the board' ) . '">Hide from the board</button>';
				}
				echo '</form>';
			}
			echo '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
}
