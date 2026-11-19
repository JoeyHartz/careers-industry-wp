<?php
/**
 * The Illinois Design Expo's pages (1.43.0).
 *
 *  - The landing page (view expo): what Appearance › Convert pages makes of it, in the order of spec 47: the Photo
 *    hero with the date and the viewer's status, My Expo (drawn only for people taking part), the Representative's table, the Expo menu, how the day runs, the
 *    Exhibitors, a "For students" part, the sign-up, a "For partners" part (each part once for its people and once
 *    for signed-out visitors, with "Show to"), the attending students (drawn only for those allowed to see them), the
 *    recap, questions and "Stay posted".
 *  - Exhibitors, Program, For partners, For students and My Expo (views expo-exhibitors, expo-program, expo-partners,
 *    expo-students, expo-my): block pages from the start (ci_page_defs()' 'blocks'), so they're never offered on
 *    Appearance › Convert pages. Each starts with the page heading and the Expo menu. Their wording is a starting point
 *    for editors.
 *
 * Built from core blocks and features only (the ci_b_* helpers, convert*.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The features the landing page places itself (any already on the page are put in their places). */
const CI_EXPO_LANDING_FEATURES = [ 'expo.when', 'expo.status', 'expo.my', 'expo.rep', 'expo.menu', 'expo.exhibitors', 'expo.signup', 'expo.packages', 'expo.register', 'expo.attendees' ];
/** The landing page's own sections, converted (each is placed once, in the landing order). */
const CI_EXPO_LANDING_SECTIONS = [ 'expo.head', 'expo.banner', 'expo.day', 'expo.students', 'expo.employers', 'expo.posted' ];

/** A group shown only to $who ("Show to", CI_SHOW_TO), as wide as the page's sections. */
function ci_b_show_to( $who, $inner ) {
	return ci_b_group( $inner, '', 'wide', [ 'type' => 'constrained' ], '', '', [ 'ciShowTo' => $who ] );
}
/** The Expo menu feature, under the page heading. */
function ci_expo_menu_block( $feature = '' ) {
	return ci_b_group( [ $feature ?: ci_b_feature( 'expo.menu' ) ], '', 'wide', null, '', 'ci-expo-menu-wrap' );
}
/** A feature beside its heading (the eyebrow and heading it draws on its own, as blocks): $key e.g. 'Exhibitors'. */
function ci_expo_feature_split( $w, $key, $feature ) {
	return ci_b_split( $w( 'Illinois Design Expo|' . $key . ' › Eyebrow', 'html' ), $w( 'Illinois Design Expo|' . $key . ' › Heading', 'html' ), [ $feature ] );
}
/** Questions that open to show their answers: [ [ question, answer ] ] (plain text). */
function ci_expo_faq( $eyebrow, $heading, $qa ) {
	$q = [];
	foreach ( array_values( $qa ) as $i => [ $a, $b ] ) {
		$q[] = ci_b_details( esc_html( $a ), esc_html( $b ), 0 === $i );
	}
	return ci_b_split( $eyebrow, $heading, $q );
}
/** A big number with its label and a line (patterns.py fact()). */
function ci_expo_fact( $v, $label, $text ) {
	return ci_b_group(
		[ ci_b_p( $v, 'big-number' ), ci_b_p( '<strong>' . $label . '</strong>' ), ci_b_p( $text, 'muted' ) ],
		'ruled',
		'',
		[
			'type'        => 'flex',
			'orientation' => 'vertical',
		]
	);
}
/** Placeholder alt texts for $n photos: "Describe photo 1"… */
function ci_expo_alts( $n ) {
	return array_map( fn( $i ) => 'Describe photo ' . $i, range( 1, $n ) );
}
/** The Recap pattern: last year's photos and figures, typed in by editors (spec 50). */
function ci_expo_recap() {
	return ci_b_group(
		[
			ci_b_p( 'Recap', 'eyebrow' ),
			ci_b_h( 'Last year in <em>photos</em>', 2, 'section' ),
			ci_b_gallery( ci_expo_alts( 6 ), 'mosaic' ),
			ci_b_cols( [ [ ci_expo_fact( '20–35', 'Exhibitors', 'Studios, brands and companies at their tables.' ) ], [ ci_expo_fact( 'ID + GD', 'Students', 'Industrial Design and Graphic Design, with their portfolios.' ) ], [ ci_expo_fact( '1 day', 'In Chicago', 'A fair by day and a reception by evening.' ) ] ], '', 'wide' ),
		],
		'section',
		'wide'
	);
}

/**
 * The landing page from its converted parts: $out the page's blocks in order, $from the section each came from ('' for
 * other blocks, 'id*' for a feature). Blocks the landing doesn't place stay, after it.
 */
function ci_conv_expo_landing( $w, $from, $out ) {
	$sec  = [];
	$feat = [];
	$rest = [];
	foreach ( $out as $i => $html ) {
		$s = (string) ( $from[ $i ] ?? '' );
		$f = '*' === substr( $s, -1 ) ? substr( $s, 0, -1 ) : '';
		if ( in_array( $s, CI_EXPO_LANDING_SECTIONS, true ) && ! isset( $sec[ $s ] ) ) {
			$sec[ $s ] = $html;
		} elseif ( in_array( $f, CI_EXPO_LANDING_FEATURES, true ) ) {
			$feat[ $f ] = $feat[ $f ] ?? $html; // keeps its wording edits
		} else {
			$rest[] = $html;
		}
	}
	$s = fn( $id ) => $sec[ $id ] ?? '';
	$f = fn( $id ) => $feat[ $id ] ?? ci_b_feature( $id );
	// the hero's date and status: those already on the page (with their wording edits) in place of new ones
	$hero = $s( 'expo.banner' );
	$top  = [];
	foreach ( [ 'expo.when', 'expo.status' ] as $id ) {
		if ( ! isset( $feat[ $id ] ) ) {
			continue;
		}
		if ( '' !== $hero && false !== strpos( $hero, ci_b_feature( $id ) ) ) {
			$hero = str_replace( ci_b_feature( $id ), $feat[ $id ], $hero );
		} else {
			$top[] = $feat[ $id ]; // no banner to hold it: under the page heading
		}
	}
	// "For students" and "For partners": once for their people, once for signed-out visitors (a sign-in in place of the forms).
	// Table registration is placed once, after both: in each group, a partner would get two live forms (Show to only hides).
	$students = array_filter( [ $s( 'expo.students' ) ] );
	$partners = array_filter( [ $s( 'expo.employers' ), ci_expo_feature_split( $w, 'Packages', $f( 'expo.packages' ) ) ] );
	$landing  = array_merge(
		[ $s( 'expo.head' ) ],
		$top,
		[
			$hero,
			// My Expo first for people taking part (spec 38): on the landing it draws nothing for anyone else (expo-live.js)
			ci_expo_feature_split( $w, 'My Expo', $f( 'expo.my' ) ),
			$f( 'expo.rep' ),
			ci_expo_menu_block( $f( 'expo.menu' ) ),
			$s( 'expo.day' ),
			ci_expo_feature_split( $w, 'Exhibitors', $f( 'expo.exhibitors' ) ),
			$students ? ci_b_show_to( 'students', $students ) : '',
			$students ? ci_b_show_to( 'signed-out', $students ) : '',
			// sign-up for everyone: it draws nothing for partners, staff or after the Expo (and its heading hides with it)
			ci_expo_feature_split( $w, 'Sign-up', $f( 'expo.signup' ) ),
			ci_b_show_to( 'partners', $partners ),
			ci_b_show_to( 'signed-out', $partners ),
			// for everyone: the form for partners who may register, a sign-in for signed-out visitors, nothing for others
			ci_expo_feature_split( $w, 'Table registration', $f( 'expo.register' ) ),
			// attending students: drawn only for those allowed to see them (confirmed Exhibitors, attending faculty and alumni, staff)
			ci_expo_feature_split( $w, 'Attending students', $f( 'expo.attendees' ) ),
			ci_expo_recap(),
			ci_expo_faq(
				'Questions',
				'Good to <em>know</em>',
				[
					[ 'Who can come?', 'Industrial Design and Graphic Design students, faculty and alumni of the School of Art & Design sign up to attend. Employer and community partners register a table.' ],
					[ 'Does it cost anything to attend?', 'No. Attending is free for students, faculty and alumni. Partners choose a Sponsorship Package, and we invoice them after we confirm their table.' ],
					[ 'Where is it?', 'In Chicago. The venue, the address and the hours are at the top of this page, and in the email you get when you sign up.' ],
					[ 'Can I get feedback on my portfolio?', 'Yes. Visiting designers and faculty review portfolios throughout the day: once you’re signed up, book a time from For students.' ],
				]
			),
			$s( 'expo.posted' ),
		]
	);
	return array_values( array_filter( array_merge( $landing, $rest ), fn( $x ) => '' !== trim( (string) $x ) ) );
}

/** A new page's content (ci_create_pages(), for the views whose definition says 'blocks'). */
function ci_page_blocks_for( $view ) {
	$d = ci_page_defs()[ $view ] ?? null;
	if ( ! $d ) {
		return '';
	}
	$w    = ci_pat_wording();
	$head = ci_conv_head( 'Illinois Design Expo', esc_html( $d[0] ), esc_html( $d[1] ) );
	$menu = ci_expo_menu_block();
	switch ( $view ) {
		case 'expo-exhibitors':
			$b = [
				ci_b_split(
					'This year',
					'Who’s <em>coming</em>',
					[
						ci_b_p( 'Studios, consultancies, in-house design teams and community organizations come to Chicago to meet Illinois designers. Here are the ones with a confirmed table so far.', 'lede' ),
						ci_b_p( 'The list grows as tables are confirmed, so check back before the day. Students: pick the tables you most want to visit, and bring work that speaks to what they do.' ),
					]
				),
				ci_b_group( [ ci_b_feature( 'expo.exhibitors' ) ], '', 'wide' ),
				ci_b_show_to(
					'partners',
					[
						ci_b_split(
							'Partners',
							'Reserve your <em>table</em>',
							[
								ci_b_p( 'Want your studio or company on this list? Pick a Sponsorship Package and register your table. We’ll confirm it and be in touch.', 'lede' ),
								ci_conv_btns( [ 'Register a table', ci_page_url( 'expo-partners' ), 'solid' ] ),
							]
						),
					]
				),
			];
			break;
		case 'expo-program':
			$b = [
				ci_b_split(
					'The Program',
					'Learn something <em>new</em>',
					[
						ci_b_p( 'Alongside the tables, designers, alumni and faculty lead Workshops, give Talks and sit on Panels about their work and how they got there.', 'lede' ),
						ci_b_list(
							[
								'<strong>Workshops</strong> Hands-on and small. Places are limited: if one is full, join its waitlist.',
								'<strong>Talks</strong> Designers and alumni on their work and how they do it, with time for questions.',
								'<strong>Panels</strong> A conversation between Panelists from studios, companies and the School.',
							],
							'rows'
						),
						ci_b_p( 'Signed up for the Expo? Add the ones you want, and you’ll see when and where each one happens on My Expo.' ),
					]
				),
				ci_b_group( [ ci_b_feature( 'expo.program' ) ], '', 'wide' ),
				// a Program Pitch, for partners and alumni: the feature draws only for people who may pitch now (or whose pitch
				// staff sent back), and its heading hides with it. Not in "Show to" groups: two copies of the form would be drawn.
				ci_b_split(
					'Pitch',
					'Pitch a <em>workshop or talk</em>',
					[
						ci_b_p( 'Have something to teach or a story to tell? Pitch a Workshop or a Talk for the Program, and Industry Relations will be in touch.', 'lede' ),
						ci_b_feature( 'expo.pitch' ),
					]
				),
			];
			break;
		case 'expo-my':
			$b = [
				ci_b_group( [ ci_b_feature( 'expo.my' ) ], '', 'wide' ),
				// Panel invitations: drawn only for someone with one to answer (its heading hides with it)
				ci_b_split( 'Panels', 'Your <em>invitations</em>', [ ci_b_feature( 'expo.panel' ) ] ),
				// the Expo Survey and the opt-out (1.45.0): drawn from their emails' links (and a presenter's averages, signed
				// in), and nothing otherwise, so their headings hide with them
				ci_expo_my_v2_block( 'expo.survey' ),
				ci_expo_my_v2_block( 'expo.optout' ),
				ci_b_split(
					'How it works',
					'What’s on <em>My Expo</em>',
					[
						ci_b_p( 'My Expo is your own day at the Illinois Design Expo, in time order, for everyone taking part: students, faculty and alumni who signed up, Exhibitors and their Representatives, presenters, Panelists and Reviewers.', 'lede' ),
						ci_b_list(
							[
								'<strong>The day itself</strong> Check-in, the career fair and lunch are on everyone’s day.',
								'<strong>What you chose</strong> The Workshops, Talks and Panels you added from the <a href="' . esc_url( ci_page_url( 'expo-program' ) ) . '">Program</a>, with your Workshop Places and waitlist positions.',
								'<strong>Your part</strong> Your table, your portfolio review, and anything you present or are a Panelist for.',
								'<strong>Your calendar</strong> Add the whole day to your calendar in one file. If a time or a Space changes, we’ll email you.',
							],
							'rows'
						),
					]
				),
			];
			break;
		case 'expo-partners':
			$b = [
				ci_b_split(
					'Why come',
					'Meet the next <em>class</em> of designers',
					[
						ci_b_p( 'One day in Chicago with Industrial Design and Graphic Design students from Illinois: portfolios on the table, conversations that turn into internships, and a reception to finish.', 'lede' ),
						ci_b_list(
							[
								'<strong>Recruit</strong> Meet students and recent graduates looking for internships and full-time roles.',
								'<strong>Review</strong> Sit in on portfolio reviews and see the work up close.',
								'<strong>Be seen</strong> Your name on the Exhibitors list, and at your table on the day.',
							],
							'rows'
						),
					]
				),
				ci_expo_feature_split( $w, 'Packages', ci_b_feature( 'expo.packages' ) ),
				ci_expo_feature_split( $w, 'Table registration', ci_b_feature( 'expo.register' ) ),
				// the Photo and figures pattern
				ci_b_group(
					[
						ci_b_cols(
							[
								[ ci_b_img( 'Describe the photo for people who can’t see it', '', 'soft' ) ],
								[ ci_b_p( '20–35', 'big-number' ), ci_b_p( '<strong>Exhibitors</strong>' ), ci_b_p( 'ID + GD', 'big-number' ), ci_b_p( '<strong>Programs</strong>' ), ci_b_p( '1 day', 'big-number' ), ci_b_p( '<strong>In Chicago</strong>' ) ],
							],
							'',
							'wide'
						),
					],
					'section',
					'wide'
				),
				ci_b_show_to(
					'partners',
					[
						ci_expo_faq(
							'Details',
							'Before you <em>register</em>',
							[
								[ 'What does a package include?', 'Each Sponsorship Package above lists its tables and benefits, and how many are left. Pick the one that fits; you can change your registration until we confirm it.' ],
								[ 'Who comes to our table?', 'Add each Representative when you register. Each one gets an email with the Expo’s details and a link to your table.' ],
								[ 'When do we pay?', 'We invoice you after we confirm your table. A free table is never invoiced.' ],
								[ 'What if we can’t come?', 'Withdraw your registration on this page. Once your table is confirmed, ask to withdraw and Industry Relations will be in touch.' ],
							]
						),
					]
				),
				ci_b_show_to(
					'signed-out',
					[
						ci_expo_faq(
							'Details',
							'Before you <em>register</em>',
							[
								[ 'Do we need an account?', 'Yes. Create a partner account; once it’s approved, sign in here to register a table and add your Representatives.' ],
								[ 'Who can have a table?', 'Studios, companies and community organizations that hire or work with designers. Space is limited, and Industry Relations confirms each table.' ],
								[ 'What does it cost?', 'It depends on the Sponsorship Package: each one shows its price above. We invoice you after we confirm your table.' ],
							]
						),
					]
				),
			];
			break;
		case 'expo-students':
			$b = [
				ci_b_split(
					'Students',
					'A day in <em>Chicago</em>',
					[ ci_b_p( 'Meet the studios and companies hiring Illinois designers, show your work and get feedback on it, all in one day. Students, faculty and alumni of the School of Art & Design are welcome.', 'lede' ) ]
				),
				ci_expo_feature_split( $w, 'Sign-up', ci_b_feature( 'expo.signup' ) ),
				ci_b_split(
					'Get ready',
					'How to <em>prepare</em>',
					[
						ci_b_list(
							[
								'<strong>Your resume</strong> One page, shaped for the roles you want. <a href="' . esc_url( ci_page_url( 'resume' ) ) . '">Work through the resume guide</a>.',
								'<strong>Your portfolio</strong> Three to five projects that show how you think. <a href="' . esc_url( ci_page_url( 'portfolio' ) ) . '">Work through the portfolio guide</a>.',
								'<strong>Your introduction</strong> Thirty seconds on who you are and what you’re looking for.',
								'<strong>Your list</strong> Look through the <a href="' . esc_url( ci_page_url( 'expo-exhibitors' ) ) . '">Exhibitors</a> and pick the tables you most want to visit.',
							],
							'rows'
						),
					]
				),
				// the portfolio review band: its button goes to the Expo's Review Event once there is one (expo-live.js)
				ci_b_group(
					[
						ci_b_group(
							[
								ci_b_p( 'Portfolio reviews', 'eyebrow' ),
								ci_b_h( 'Get a <em>second look</em>', 2, 'section' ),
								ci_b_p( 'Visiting designers and faculty review portfolios throughout the day. Sign up for the Expo, then book a time.', 'lede' ),
								ci_conv_btns( [ 'Book a portfolio review', ci_page_url( 'reviews' ), 'hot' ] ),
							],
							'',
							'wide'
						),
					],
					'band-navy',
					'full',
					[ 'type' => 'constrained' ],
					'',
					'ci-expo-review'
				),
				// the Photo strip pattern
				ci_b_group( [ ci_b_h( 'Around the <em>Expo</em>', 2, 'section' ), ci_b_gallery( ci_expo_alts( 5 ), 'strip' ) ], 'section', 'wide' ),
			];
			break;
		default:
			return '';
	}
	return implode( "\n\n", array_merge( [ $head, $menu ], $b ) );
}

/** The features a My Expo page made before 1.45.0 lacks (ci_expo_my_v2()): feature => [ eyebrow, heading ]. */
const CI_EXPO_MY_V2 = [
	'expo.survey' => [ 'Expo Survey', 'How did the <em>Expo</em> go?' ],
	'expo.optout' => [ 'Invitations', 'Future <em>Expos</em>' ],
];

/** One of those features in its section, with its heading: the same markup on a new My Expo page and a migrated one. */
function ci_expo_my_v2_block( $s ) {
	[ $eyebrow, $heading ] = CI_EXPO_MY_V2[ $s ];
	return ci_b_split( $eyebrow, $heading, [ ci_b_feature( $s ) ] );
}

/**
 * The Expo Survey and opt-out on a My Expo page made before them (1.45.0, R15): their links open My Expo. Once the page
 * is published, each of the two features its content lacks is added at its end, in its section with its heading (as
 * on a new page: ci_expo_my_v2_block()), with wp_update_post() (which keeps a revision). Done once (option ci_expo_my_v2), so a feature an editor removes doesn't come back. Only in the dashboard.
 */
function ci_expo_my_v2() {
	if ( get_option( 'ci_expo_my_v2' ) || ! ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) ) {
		return;
	}
	$id = (int) ( ( (array) get_option( 'ci_pages', [] ) )['expo-my'] ?? 0 );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return; // not yet: once the page exists
	}
	update_option( 'ci_expo_my_v2', 1, false );
	$content = (string) get_post_field( 'post_content', $id, 'raw' );
	$add     = '';
	foreach ( array_keys( CI_EXPO_MY_V2 ) as $s ) {
		if ( false === strpos( $content, '"s":"' . $s . '"' ) ) {
			$add .= "\n\n" . ci_expo_my_v2_block( $s ); // in its section, with its heading, as on a new page
		}
	}
	if ( '' !== $add ) {
		wp_update_post(
			[
				'ID'           => $id,
				'post_content' => wp_slash( $content . $add ),
			]
		);
	}
}
add_action(
	'admin_init',
	function () {
		if ( current_user_can( 'edit_theme_options' ) ) { // as the Expo menu's migrations (menus.php)
			ci_expo_my_v2();
		}
	}
);
