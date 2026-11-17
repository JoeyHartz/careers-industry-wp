<?php
/**
 * Generators for the sections with a live part (1.29.0): the job board, forms, feeds, guides, lists from Careers &
 * Industry content. Each writes the section's eyebrow, heading and intro as ordinary blocks, and puts a feature in
 * place of the live part: the same section block with c = true, which draws only that part (site.js renderSection()).
 * So everything around a form or a feed can be edited, moved or removed like any other block.
 *
 * Each generator gets the section's block ($b) so the feature keeps the page's wording edits (t), guide steps and
 * layouts. See convert.php for $w and $num.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The feature block for a section: only its live part. Keeps its wording (t), steps (inner blocks) and layouts (l). */
function ci_conv_feature( $b ) {
	$b['blockName'] = 'ci/section';
	$attrs          = (array) ( $b['attrs'] ?? [] );
	unset( $attrs['num'], $attrs['h'] );
	$attrs['c'] = true;
	if ( empty( $attrs['t'] ) ) {
		unset( $attrs['t'] );
	}
	$b['attrs'] = $attrs;
	return serialize_block( $b );
}
/** A section with a pinned heading whose left side carries more than the heading ($left: blocks after it). */
function ci_b_split_x( $eyebrow, $heading, $left, $body ) {
	return ci_b_group( [ ci_b_cols( [ array_merge( [ $eyebrow !== '' ? ci_b_p( $eyebrow, 'eyebrow' ) : '', ci_b_h( $heading, 2, 'aside' ) ], (array) $left ), (array) $body ], 'split', 'wide' ) ], 'section', 'wide' );
}

function ci_conv_feature_generators() {
	$g = [];
	$f = 'ci_conv_feature';

	/* ---- A pinned heading on the left, the feature on the right ---- */
	$split = [
		// id => [ eyebrow key or '' for the section number, heading key ]
		'credit.apply'       => [ '', 'Internship credit|Can I apply? › Heading' ],
		'events.fair'        => [ '', 'Fairs & events|The spring fair › Heading' ],
		'portfolio.students' => [ '', 'Portfolio|Student portfolios › Heading' ],
		'advising.times'     => [ 'Career advising|Step 1 › Eyebrow', 'Career advising|Step 1 › Heading' ],
		'advising.form'      => [ 'Career advising|Step 2 › Eyebrow', 'Career advising|Step 2 › Heading' ],
		'employers.meet'     => [ 'Employers|Who you’ll meet › Eyebrow', 'Employers|Who you’ll meet › Heading' ],
		'employers.partners' => [ 'Employers|Partners › Eyebrow', 'Employers|Partners › Heading' ],
		'community.partners' => [ 'Community|Partners › Eyebrow', 'Community|Partners › Heading' ],
		'alumni.now'         => [ 'Alumni|Where they are now › Eyebrow', 'Alumni|Where they are now › Heading' ],
		'alumni.events'      => [ 'Alumni|Come back › Eyebrow', 'Alumni|Come back › Heading' ],
	];
	foreach ( array_keys( CI_EVENT_VIEWS ) as $v ) {
		$split[ $v . '.next' ]  = [ 'Event pages|Shared › Next up eyebrow', 'Event pages|Shared › Next up heading' ];
		$split[ $v . '.dates' ] = [ 'Event pages|Shared › This season eyebrow', 'Event pages|Shared › This season heading' ];
	}
	foreach ( $split as $id => $k ) {
		$g[ $id ] = fn( $w, $num, $post, $b ) => ci_b_split( $k[0] !== '' ? $w( $k[0], 'html' ) : $num, $w( $k[1], 'html' ), [ $f( $b ) ] );
	}

	/* the season: its help and calendar link stay on the left, under the heading */
	$g['events.season'] = fn( $w, $num, $post, $b ) => ci_b_split_x(
		$num,
		$w( 'Fairs & events|The season › Heading', 'html' ),
		[
			ci_b_p( $w( 'Fairs & events|The season › Help', 'html' ), 'muted' ),
			ci_b_p( '<a href="' . esc_url( function_exists( 'cic_ev_calendar_url' ) && cic_ev_calendar_url() ? cic_ev_calendar_url() : 'https://calendars.illinois.edu/' ) . '" target="_blank" rel="noreferrer noopener">' . $w( 'Fairs & events|The season › Calendar link', 'html' ) . '</a>' ),
		],
		[ $f( $b ) ]
	);
	/* the inquiry form: the note under the heading is a block; the email copy box and the form are the feature */
	$g['contact.form'] = fn( $w, $num, $post, $b ) => ci_b_split_x( $num, $w( 'Contact|Write to us › Heading', 'html' ), [ ci_b_p( $w( 'Contact|Write to us › Text', 'html' ), 'muted' ) ], [ $f( $b ) ] );

	/* ---- The heading as blocks above a full-width feature ---- */
	// the hero, as the site draws it (.hero): its second line bold, its third in orange italics; the intro and the
	// search box side by side
	$g['home.hero'] = fn( $w, $num, $post, $b ) => ci_b_group(
		[
			ci_b_p( $w( 'Home|Hero › Eyebrow', 'html' ), 'eyebrow' ),
			ci_b_h( $w( 'Home|Hero › Headline, line 1', 'html' ) . '<br><strong>' . $w( 'Home|Hero › Headline, line 2', 'html' ) . '</strong><br><em>' . $w( 'Home|Hero › Headline, line 3', 'html' ) . '</em>', 1 ),
			ci_b_group( [ ci_b_pc( $w( 'Home|Hero › Intro', 'html' ), 'lede' ), $f( $b ) ], '', '', null, '', 'hero-foot' ),
		],
		'',
		'wide',
		null,
		'',
		'ci-hero hero'
	);
	// the dates' heading, as the site draws it (.dates-head); the arrows stay with the cards they scroll
	$g['home.dates'] = fn( $w, $num, $post, $b ) => ci_b_group( [ ci_b_p( $num . ' — ' . $w( 'Home|Dates › Eyebrow', 'html' ), 'eyebrow' ), ci_b_h( $w( 'Home|Dates › Heading', 'html' ) ) ], '', 'wide', null, '', 'ci-dates-head' ) . "\n\n" . $f( $b );
	foreach ( [
		'portfolio' => 'Portfolio|Page by page',
		'resume'    => 'Resume|Section by section',
	] as $v => $k ) {
		// the guide's heading row, as the site draws it (.rg-head): number and heading, the intro on the right
		$g[ $v . '.guide' ] = fn( $w, $num, $post, $b ) => ci_b_group( [ ci_b_group( [ ci_b_group( [ ci_b_p( $num, 'eyebrow' ), ci_b_h( $w( $k . ' › Heading', 'html' ) ) ] ), ci_b_pc( $w( $k . ' › Intro', 'html' ), 'muted' ) ], '', '', null, '', 'rg-head' ) ], 'section', 'wide', null, '', 'ci-guide-head' ) . "\n\n" . $f( $b );
	}
	$g['pathways.strip'] = fn( $w, $num, $post, $b ) => ci_b_group( [ ci_b_p( $w( 'Pathways|Partner names strip label', 'html' ), 'eyebrow' ) ], '', 'wide', null, '', 'ci-strip-label' ) . "\n\n" . $f( $b );

	/* ---- Live from top to bottom: the feature alone ---- */
	foreach ( [ 'home.week', 'jobs.board', 'pathways.ladder', 'pathways.programs' ] as $id ) {
		$g[ $id ] = fn( $w, $num, $post, $b ) => $f( $b );
	}
	return $g;
}

/**
 * The wording each feature's heading and intro use: since those are blocks around the feature, its side panel leaves
 * them out (editor.js). Found by running each generator once and noting the keys it reads.
 */
function ci_conv_feature_framing() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out    = [];
	$fields = ci_text_fields();
	foreach ( ci_conv_feature_generators() as $id => $gen ) {
		$keys = [];
		$w    = function ( $k, $as = '' ) use ( &$keys, $fields ) {
			$keys[] = $k;
			$d      = $fields[ $k ]['d'] ?? '';
			return '' === $as ? $d : ( is_string( $d ) ? $d : '' );
		};
		$b    = [
			'blockName'    => 'ci/section',
			'attrs'        => [ 's' => $id ],
			'innerBlocks'  => [],
			'innerHTML'    => '',
			'innerContent' => [],
		];
		call_user_func( $gen, $w, '1.1', null, $b );
		$out[ $id ] = array_values( array_unique( $keys ) );
	}
	return $out;
}
add_filter(
	'ci_editor_data',
	function ( $d ) {
		$d['featureFraming'] = ci_conv_feature_framing();
		return $d;
	}
);
