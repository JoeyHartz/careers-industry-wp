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
/** A feature by its section id, with the original wording: <!-- wp:ci/section {"s":"expo.when","c":true} /--> */
function ci_b_feature( $s ) {
	return ci_conv_feature(
		[
			'blockName'    => 'ci/section',
			'attrs'        => [ 's' => (string) $s ],
			'innerBlocks'  => [],
			'innerHTML'    => '',
			'innerContent' => [],
		]
	);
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
	/* booking a meeting (1.39.0): laid out like Write to us; the booker is the feature */
	$g['contact.meeting'] = fn( $w, $num, $post, $b ) => ci_b_split_x( $num, $w( 'Contact|Meeting › Heading', 'html' ), [ ci_b_p( $w( 'Contact|Meeting › Text', 'html' ), 'muted' ) ], [ $f( $b ) ] );

	/* ---- The heading as blocks above a full-width feature ---- */
	// the hero, as the site draws it (.hero): its second line bold, its third in orange italics; the intro and the
	// search box side by side
	$g['home.hero'] = fn( $w, $num, $post, $b ) => ci_b_group(
		[
			ci_b_p( $w( 'Home|Hero › Eyebrow', 'html' ), 'eyebrow' ),
			ci_b_h( $w( 'Home|Hero › Headline, line 1', 'html' ) . '<br><strong>' . $w( 'Home|Hero › Headline, line 2', 'html' ) . '</strong><br><em>' . $w( 'Home|Hero › Headline, line 3', 'html' ) . '</em>', 1, 'rising' ),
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

/**
 * The features offered in the block inserter (1.31.0): [ id, name, what it shows ]. Whole sections aren't offered any
 * more; their patterns are (inc/section-patterns.php), with the feature where the live part goes.
 */
function ci_feature_list() {
	$f = [
		[ 'jobs.board', 'Job board', 'The open roles feed, with its filters and search.' ],
		[ 'home.hero', 'Job finder', 'The search box that suggests pages and roles as you type.' ],
		[ 'home.week', 'This week', 'Tiles with the newest roles, the next event and the Expo.' ],
		[ 'home.dates', 'Upcoming dates', 'The next events as cards you scroll through.' ],
		[ 'events.season', 'Event calendar', 'Every upcoming event, with the audience filter.' ],
		[ 'events.fair', 'Fair countdown', 'The spring fair with its countdown and tabs for students and partners.' ],
		[ 'credit.apply', 'Eligibility check', 'Checkboxes that tell a student whether they can apply for credit.' ],
		[ 'advising.times', 'Advising times', 'Open advising times to pick from.' ],
		[ 'advising.form', 'Advising booking form', 'The form that books the picked time.' ],
		[ 'contact.form', 'Inquiry form', 'The contact form, with its interest choices.' ],
		[ 'contact.meeting', 'Meeting booking', 'Open times and the form employer partners, community partners and alumni book a meeting with.' ],
		[ 'resume.guide', 'Resume guide', 'The step-by-step resume guide.' ],
		[ 'portfolio.guide', 'Portfolio guide', 'The step-by-step portfolio guide.' ],
		[ 'portfolio.students', 'Student portfolios', 'Student portfolios from Careers & Industry content, with the program filter.' ],
		[ 'pathways.ladder', 'Role search', 'The career ladder and the role and industry search.' ],
		[ 'pathways.programs', 'Programs and roles', 'Each program’s roles and industries (filtered by the role search).' ],
		[ 'pathways.strip', 'Partner strip', 'Partner names moving across the page.' ],
		[ 'home.strip', 'Partner strip (with label)', 'Partner names moving across the page, with its label.' ],
		[ 'employers.meet', 'Program cards', 'The programs employers can recruit from.' ],
		[ 'employers.partners', 'Employer logos', 'Employers from Careers & Industry content.' ],
		[ 'community.partners', 'Community partner logos', 'Community partners from Careers & Industry content.' ],
		[ 'alumni.now', 'Alumni cards', 'Alumni from Careers & Industry content.' ],
		[ 'alumni.events', 'Alumni events', 'Upcoming events for alumni.' ],
		[ 'expo.when', 'Expo date and countdown', 'The next Expo’s date, hours, venue and a countdown to it.' ],
		[ 'expo.packages', 'Sponsorship packages', 'The Expo’s packages, with prices, benefits and what’s left.' ],
		[ 'expo.register', 'Table registration', 'Partners register a table and see their registration.' ],
		[ 'expo.exhibitors', 'Exhibitors', 'The organizations with a confirmed table.' ],
		[ 'expo.status', 'Expo status', 'The viewer’s next step for the Expo, or where they stand.' ],
		[ 'expo.signup', 'Expo sign-up', 'Students, faculty and alumni sign up to attend, or cancel.' ],
		[ 'expo.attendees', 'Attending students', 'Attending students who share their information, for confirmed Exhibitors, attending faculty and alumni, and staff.' ],
		[ 'expo.menu', 'Expo menu', 'Links to the Expo’s pages, with the current one marked.' ],
		[ 'expo.rep', 'Representative’s table', 'What a Representative’s own link shows: their table and the Expo’s details.' ],
		[ 'expo.program', 'Program', 'The Expo’s Workshops, Talks and Panels; people taking part see times and add them to My Expo.' ],
		[ 'expo.my', 'My Expo', 'The viewer’s own day at the Expo, in time order, with a calendar file.' ],
		[ 'expo.pitch', 'Program Pitch', 'Partners with a table, and alumni, pitch a Workshop or Talk and follow their pitches.' ],
		[ 'expo.panel', 'Panel invitations', 'A Panelist answers their invitation, from its email link or signed in.' ],
		[ 'expo.survey', 'Expo Survey', 'The Expo Survey, from its email link; signed in, presenters see how people rated what they presented.' ],
		[ 'expo.optout', 'Expo invitations', 'From the link in a Return Invitation, people stop invitations to future Expos, or undo that.' ],
	];
	foreach ( CI_EVENT_VIEWS as $v => $name ) {
		$f[] = [ $v . '.next', 'Next event: ' . $name, 'The next ' . strtolower( $name ) . ' date.' ];
		$f[] = [ $v . '.dates', 'Event dates: ' . $name, 'Every ' . strtolower( $name ) . ' date this season.' ];
	}
	return $f;
}
add_filter(
	'ci_editor_data',
	function ( $d ) {
		$d['features'] = ci_feature_list();
		return $d;
	}
);
