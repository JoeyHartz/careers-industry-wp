<?php
/**
 * Every page on the site: its view (the coded section the theme renders), title, lede (the page excerpt),
 * slug, parent and, for a page made of blocks from the start, 'blocks' (its content is ci_page_blocks_for( view ),
 * in inc/expo-pages.php). ci_create_pages() makes any that are missing when the theme is activated; it never
 * overwrites a page you have edited.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ci_page_defs() {
	return [
		'home'            => [ 'Home', '', 'home', '' ],
		'jobs'            => [ 'Jobs & Internships', 'Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students, including UI/UX and digital product roles, in the US and abroad. The list is updated every weekday morning. Each listing links to the employer’s posting or the job board it came from.', 'jobs', '' ],
		'credit'          => [ 'Internships for Credit', 'Earn course credit for work with an outside partner or sponsor, such as an internship, commission, fellowship or exhibition. Faculty in your program decide whether an activity qualifies.', 'internship-credit', '' ],
		'portfolio'       => [ 'Portfolio', 'Build your portfolio one project at a time, with examples for your program, then get feedback at a portfolio review.', 'portfolio', '' ],
		'resume'          => [ 'Resume', 'Build your design resume one section at a time with the workshop template, then get feedback on it.', 'resume', '' ],
		'advising'        => [ 'Career Advising', 'Book a one-on-one appointment with Joey Hartz in Industry Relations & Careers to talk about your resume, portfolio, internship credit, job search or an offer.', 'advising', '' ],
		'pathways'        => [ 'Pathways', 'Roles and industries that Graphic Design and Industrial Design graduates work in. Entry-level design roles are competitive. Apply widely, and search for every version of the title you want.', 'pathways', '' ],
		'partners'        => [ 'Partner With Us', 'Work with Industrial Design and Graphic Design students in the way that fits your time, from posting one role to a multi-year partnership.', 'partners', '' ],
		'employers'       => [ 'Employers', 'Recruit Industrial Design and Graphic Design students and recent graduates, sponsor a studio project, and meet students at career fairs. Start by posting a role. It takes a few minutes.', 'employers', '' ],
		'community'       => [ 'Community', 'Nonprofits and public organizations in Champaign-Urbana and Champaign County can host a design student as an intern or work with a class on a local need. Tell us what your organization needs, and we’ll help you find what fits.', 'community', '' ],
		'alumni'          => [ 'Alumni', 'Stay connected to the School of Art & Design and help current students start their careers. Start by telling us where you are now.', 'alumni', '' ],
		'contact'         => [ 'Start an Inquiry', 'Tell us what you’re looking for. Industry Relations follows up within three business days.', 'contact', '' ],
		'events'          => [ 'Fairs & Events', 'Career fairs, the Illinois Design Expo in Chicago, workshops, guest speakers, exhibitions, portfolio reviews and field trips.', 'events', '' ],
		'workshops'       => [ 'Workshops', 'Short, hands-on workshops on resumes, LinkedIn, internship credit and job offers. Bring a draft to work on.', 'workshops', 'events' ],
		'speakers'        => [ 'Guest Speakers', 'Designers, alumni and industry leaders talk about their work, their paths, and what they look for in new designers.', 'guest-speakers', 'events' ],
		'exhibitions'     => [ 'Exhibitions', 'Showcases, open studios and senior shows where students present their work, and where partners meet them before they graduate.', 'exhibitions', 'events' ],
		'reviews'         => [ 'Portfolio Reviews', 'Get feedback on your portfolio from faculty and visiting designers, at review nights and in one-on-one appointments.', 'portfolio-reviews', 'events' ],
		'field-trips'     => [ 'Field Trips', 'Visits to design studios and companies, to see how design work happens day to day and who does it.', 'field-trips', 'events' ],
		'account'         => [ 'Your Account', 'Your saved jobs, applications, events and profile, in one place.', 'account', '' ],
		'signin'          => [ 'Sign In', 'Students and faculty sign in with their Illinois NetID.', 'sign-in', '' ],
		'join'            => [ 'Create an Account', 'Accounts for employer partners, community partners and School of Art & Design alumni.', 'join', '' ],
		'expo'            => [ 'Illinois Design Expo', 'A one-day employer fair and networking event in Chicago for Industrial Design and Graphic Design students, with portfolio reviews during the day and a reception in the evening.', 'illinois-design-expo', 'events' ],
		// the Expo's own pages (1.43.0): block pages from the start, kept from year to year
		'expo-exhibitors' => [ 'Exhibitors', 'The studios, companies and organizations with a table at this year’s Illinois Design Expo, and what each is looking for.', 'exhibitors', 'expo', 'blocks' ],
		// the Program (1.44.0)
		'expo-program'    => [ 'Program', 'Workshops, Talks and Panels at this year’s Illinois Design Expo, led by designers, alumni and faculty. Add the ones you want to My Expo.', 'program', 'expo', 'blocks' ],
		'expo-partners'   => [ 'For partners', 'Meet Illinois designers in Chicago: pick a Sponsorship Package, register your table and tell us who’s coming.', 'for-partners', 'expo', 'blocks' ],
		'expo-students'   => [ 'For students', 'Sign up for the Illinois Design Expo, get your resume and portfolio ready, and book a portfolio review on the day.', 'for-students', 'expo', 'blocks' ],
		// My Expo (1.44.0): one person's day
		'expo-my'         => [ 'My Expo', 'Your day at the Illinois Design Expo in one place: what you chose from the Program, what you present, your table or portfolio review, and when each one happens.', 'my-expo', 'expo', 'blocks' ],
	];
}

/** A view's page path from the site root, through every parent: 'events/illinois-design-expo/exhibitors'. */
function ci_page_path( string $view, array $defs ): string {
	$parts = [];
	$seen  = [];
	while ( isset( $defs[ $view ] ) && empty( $seen[ $view ] ) ) {
		$seen[ $view ] = true;
		array_unshift( $parts, (string) $defs[ $view ][2] );
		$view = (string) ( $defs[ $view ][3] ?? '' );
	}
	return implode( '/', $parts );
}

/** URL of a view's page (falls back to the expected path before pages exist). */
function ci_page_url( $view ) {
	static $cache = [];
	if ( isset( $cache[ $view ] ) ) {
		return $cache[ $view ];
	}
	$ids = (array) get_option( 'ci_pages', [] );
	if ( ! empty( $ids[ $view ] ) && get_post_status( $ids[ $view ] ) === 'publish' ) {
		return $cache[ $view ] = get_permalink( $ids[ $view ] );
	}
	$d = ci_page_defs()[ $view ] ?? null;
	if ( ! $d ) {
		return home_url( '/' );
	}
	if ( $view === 'home' ) {
		return $cache[ $view ] = home_url( '/' );
	}
	return $cache[ $view ] = home_url( '/' . ci_page_path( $view, ci_page_defs() ) . '/' );
}

/** Which view the current page renders (from its ci/view block), or ''. */
function ci_current_view() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( ! is_singular() ) {
		return '';
	}
	// a Pathway's or Industry's own page is served through the Pathways page, but is not that page's view: the server
	// draws it (inc/pathway-page.php), so no section script may draw over it
	if ( function_exists( 'cic_pp_requested' ) && cic_pp_requested()['kind'] !== '' ) {
		return '';
	}
	$post = get_queried_object();
	if ( $post && function_exists( 'ci_view_for_page' ) && ( $v = ci_view_for_page( $post->ID ) ) ) {
		return $v;
	}
	if ( $post && preg_match( '/<!--\s*wp:ci\/view\s+(\{[^}]*\})/', (string) $post->post_content, $m ) ) {
		$a = json_decode( $m[1], true );
		return is_array( $a ) ? (string) ( $a['view'] ?? '' ) : '';
	}
	return '';
}

function ci_create_pages() {
	$ids  = (array) get_option( 'ci_pages', [] );
	$defs = ci_page_defs();
	// parents first (a page's depth is the number of slashes in its path)
	$all = $defs;
	uksort( $defs, fn( $a, $b ) => substr_count( ci_page_path( $a, $all ), '/' ) <=> substr_count( ci_page_path( $b, $all ), '/' ) );
	$order = 0;
	foreach ( $defs as $view => $d ) {
		[ $title, $lede, $slug, $parent ] = $d;
		$order++;
		if ( ! empty( $ids[ $view ] ) && get_post( $ids[ $view ] ) && get_post_status( $ids[ $view ] ) !== 'trash' ) {
			continue;
		}
		$parent_id = $parent ? (int) ( $ids[ $parent ] ?? 0 ) : 0;
		// under the parent page wherever it is now (an editor may have renamed or moved it), else the expected path
		$existing = get_page_by_path( $parent_id ? get_page_uri( $parent_id ) . '/' . $slug : ci_page_path( $view, $all ) );
		if ( $existing ) {
			$ids[ $view ] = $existing->ID;
			continue; }
		$id = wp_insert_post(
			[
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_parent'  => $parent_id,
				'post_excerpt' => $lede,
				'menu_order'   => $order,
				// slashed: WordPress unslashes what it saves, which would turn the steps' \u003c into "u003c" (fixed in 1.29.0)
				'post_content' => wp_slash( 'blocks' === ( $d[4] ?? '' ) ? ci_page_blocks_for( $view ) : ( ( function_exists( 'ci_view_to_sections' ) ? ci_view_to_sections( $view, null ) : '' ) ?: '<!-- wp:ci/view {"view":"' . $view . '"} /-->' ) ),
			]
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $view ] = $id;
		}
	}
	update_option( 'ci_pages', $ids );
	if ( function_exists( 'ci_expo_menu_seed' ) ) {
		ci_expo_menu_seed(); // the Expo menu, once its pages exist
		ci_expo_menu_v2(); // and the Program and My Expo in a menu made before them (in the dashboard only)
	}
	if ( ! empty( $ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	if ( get_option( 'blogname' ) === 'My WordPress Website' || get_option( 'blogname' ) === '' ) {
		update_option( 'blogname', 'Careers & Industry' );
	}
	if ( in_array( get_option( 'blogdescription' ), [ '', 'Just another WordPress site' ], true ) ) {
		update_option( 'blogdescription', 'Industry Relations & Careers · School of Art & Design · Illinois' );
	}
	if ( get_option( 'timezone_string' ) === '' ) {
		update_option( 'timezone_string', 'America/Chicago' );
	}
	// Remove the default "Sample Page" on a fresh install.
	$sample = get_page_by_path( 'sample-page' );
	if ( $sample && strpos( $sample->post_content, 'wp:ci/' ) === false && (int) $sample->post_author === 1 && $sample->post_modified === $sample->post_date ) {
		wp_trash_post( $sample->ID );
	}
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'ci_create_pages' );
/* Pages added in a later theme version (e.g. Your Account, Sign In) are created after an update. */
add_action(
	'init',
	function () {
		if ( get_option( 'ci_pages_v' ) === CI_THEME_VERSION ) {
			return;
		}
		$ids = (array) get_option( 'ci_pages', [] );
		if ( $ids && array_diff( array_keys( ci_page_defs() ), array_keys( $ids ) ) ) {
			ci_create_pages();
		}
		update_option( 'ci_pages_v', CI_THEME_VERSION );
	},
	30
);

/* Pages need excerpts (the lede under each page title). */
add_action(
	'init',
	function () {
		add_post_type_support( 'page', 'excerpt' );
	}
);
