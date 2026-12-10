<?php
/**
 * The section generators (see convert.php): each writes one Careers & Industry section as ordinary blocks, from the
 * page's wording. $w( key ) is the wording (an edited value or the original), $w( key, 'html' ) the same as safe
 * inline HTML, $w( key, 'text' ) as escaped text; $num is the section's number (2.1…) where it shows one.
 *
 * Mirrors the section renderers in assets/js/site.js: keep the two in step when a section's wording changes.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** "[title] text" rows (site.js rows()). */
function ci_conv_rows( $list ) {
	$items = [];
	foreach ( (array) $list as $r ) {
		$items[] = '<strong>' . ci_conv_e( $r[0] ?? '' ) . '</strong> ' . ci_conv_h( $r[1] ?? '' );
	}
	return ci_b_list( $items, 'rows' );
}
/** Wording with paragraphs (<p>…</p>) as paragraph blocks. */
function ci_conv_paras( $html, $style = '' ) {
	$html = trim( (string) $html );
	if ( ! preg_match_all( '~<p[^>]*>(.*?)</p>~s', $html, $m ) ) {
		return $html === '' ? '' : ci_b_p( ci_conv_h( $html ), $style );
	}
	return implode( "\n\n", array_map( fn( $x ) => ci_b_p( ci_conv_h( $x ), $style ), $m[1] ) );
}
/** A row of buttons: [ label HTML, url, style, opts ]… */
function ci_conv_btns( ...$b ) {
	return ci_b_btns( array_map( fn( $x ) => ci_b_btn( $x[0], $x[1], $x[2] ?? '', $x[3] ?? [] ), array_filter( $b ) ) );
}
/**
 * Pathways' "Considering Illinois design?" (pathways.js, above the buttons): a heading, a line and one button to the
 * admissions site in a new tab. An empty link, or one esc_url() drops, draws no button, as on the site's own page.
 */
function ci_conv_pathways_admit( $w ) {
	$go = (string) $w( 'Pathways|Considering Illinois design? › Button link' );
	return ci_b_group(
		[
			ci_b_h( $w( 'Pathways|Considering Illinois design? › Heading', 'html' ) ),
			ci_b_p( $w( 'Pathways|Considering Illinois design? › Text', 'html' ) ),
			'' !== esc_url( $go ) ? ci_conv_btns( [ $w( 'Pathways|Considering Illinois design? › Button', 'html' ), $go, '', [ 'newtab' => true ] ] ) : '',
		],
		'',
		'wide',
		null,
		'',
		'ci-pw-admit'
	);
}
/**
 * Community's "Start a conversation" button under the intro (community.js, community.head): a main (hot) button to the
 * Contact page on the topic "Other", for ci_conv_head()'s $after. An empty label draws no button, as on the site's own page.
 */
function ci_conv_community_head_btn( $w ) {
	$btn = (string) $w( 'Community|Intro › Button', 'html' );
	return '' !== $btn ? ci_conv_btns( [ $btn, ci_conv_inquire( 'Other' ), 'hot' ] ) : '';
}
/** The ways-in tiles (site.js waysGrid()): {k, t, d, go, action|href, tone}. */
function ci_conv_tiles( $tiles, $style = '' ) {
	$cards = [];
	foreach ( (array) $tiles as $x ) {
		$x       = (array) $x;
		$url     = ! empty( $x['action'] ) ? ci_conv_inquire( (string) ( $x['interest'] ?? $x['action'] ) ) : ci_conv_url( (string) ( $x['href'] ?? '#contact' ) );
		$tone    = (string) ( $x['tone'] ?? '' );
		$go      = (string) ( $x['go'] ?? '' );
		$cards[] = ci_b_group(
			[
				ci_b_pc( ci_conv_e( $x['k'] ?? '' ), 'ci-k' ),
				ci_b_h( ci_conv_h( $x['t'] ?? '' ), 3 ),
				ci_b_pc( ci_conv_h( $x['d'] ?? '' ), 'ci-wd' ),
				$go !== '' ? ci_b_pc( '<a href="' . esc_url( $url ) . '">' . ci_conv_e( $go ) . ' →</a>', 'ci-go' ) : '',
			],
			'',
			'',
			[
				'type'        => 'flex',
				'orientation' => 'vertical',
			],
			'',
			ci_b_cls( 'ci-way', 'hot' === $tone ? 'ci-hot' : '', 'dark' === $tone ? 'ci-dark' : '' )
		);
	}
	return ci_b_group( $cards, $style, '', null, '', 'ci-ways' );
}

function ci_conv_generators_list() {
	$g = [];

	/* ---- Page headings ---- */
	$heads = [
		'jobs'      => [ '01', 'Open roles' ],
		'credit'    => [ '02', 'Internship credit' ],
		'events'    => [ '03', 'Fairs & events' ],
		'portfolio' => [ '04', 'Portfolio' ],
		'resume'    => [ '05', 'Resume' ],
		'advising'  => [ '06', 'Career advising' ],
		'pathways'  => [ '07', 'Pathways' ],
		'partners'  => [ '08', 'Partner with us' ],
		'contact'   => [ '09', 'Contact' ],
		'expo'      => [ 'Events', 'Illinois Design Expo' ],
		'employers' => [ null, 'Employers' ],
		'community' => [ null, 'Community' ],
		'alumni'    => [ null, 'Alumni' ],
	];
	foreach ( $heads as $view => [ $num, $grp ] ) {
		$g[ $view . '.head' ] = function ( $w ) use ( $num, $grp ) {
			$n = null === $num ? $w( $grp . '|Page label › Group' ) : $num;
			return ci_conv_head( (string) $n, $w( $grp . '|Page label', 'text' ), $w( $grp . '|Intro', 'text' ), 'Open roles' === $grp ? $w( 'Open roles|Intro, second paragraph', 'text' ) : '', 'Community' === $grp ? ci_conv_community_head_btn( $w ) : '' );
		};
	}
	$event_pages = [
		'workshops'   => 'Workshops',
		'speakers'    => 'Guest speakers',
		'exhibitions' => 'Exhibitions',
		'reviews'     => 'Portfolio reviews',
		'field-trips' => 'Field trips',
	];
	foreach ( $event_pages as $view => $name ) {
		$c                        = fn( $w ) => (array) $w( 'Event pages|' . $name );
		$g[ $view . '.head' ]     = fn( $w ) => ci_conv_head( 'Events', ci_conv_e( $c( $w )['aud'] ?? '' ), ci_conv_e( $c( $w )['lede'] ?? '' ) );
		$g[ $view . '.expect' ]   = function ( $w ) use ( $c, $view ) {
			if ( 'exhibitions' === $view || 'reviews' === $view ) {
				return null; // a projects gallery or the one-on-one box: kept as a section
			}
			return ci_b_split( $w( 'Event pages|Shared › What to expect eyebrow', 'html' ), $w( 'Event pages|Shared › What to expect heading', 'html' ), [ ci_conv_rows( $c( $w )['expect'] ?? [] ) ] );
		};
		$g[ $view . '.involved' ] = function ( $w ) use ( $c ) {
			$x    = $c( $w );
			$host = (array) ( $x['host'] ?? [] );
			return ci_b_split(
				$w( 'Event pages|Shared › Get involved eyebrow', 'html' ),
				ci_conv_h( ci_text_unitalic( $x['hostH'] ?? '' ) ), // a heading: never italic
				[ ci_b_p( ci_conv_h( $host[0] ?? '' ), 'lede' ), ci_conv_btns( [ ci_conv_e( $host[1] ?? '' ), ci_conv_inquire( (string) ( $host[2] ?? '' ) ), 'solid' ] ) ]
			);
		};
	}

	/* ---- A text section ---- */
	$g['any.text'] = function ( $w ) {
		$label = (string) $w( 'Text section|Button label' );
		$body  = [ ci_conv_paras( $w( 'Text section|Text' ), 'lede' ) ];
		if ( trim( $label ) !== '' ) {
			$body[] = ci_conv_btns( [ ci_conv_h( $label ), ci_conv_url( (string) ( $w( 'Text section|Button link' ) ?: '#contact' ) ), 'solid' ] );
		}
		return ci_b_split( $w( 'Text section|Eyebrow', 'html' ), $w( 'Text section|Heading', 'html' ), $body );
	};

	/* ---- Internship credit ---- */
	$g['credit.glance'] = function ( $w, $num ) {
		$facts = [];
		foreach ( (array) $w( 'Internship credit|At a glance › Facts' ) as $f ) {
			$f       = (array) $f;
			$facts[] = ci_b_group(
				[ ci_b_p( ci_conv_e( $f['v'] ?? '' ), 'big-number' ), ci_b_p( '<strong>' . ci_conv_e( $f['t'] ?? '' ) . '</strong>' ), ci_b_p( ci_conv_e( $f['d'] ?? '' ), 'muted' ) ],
			);
		}
		return ci_b_split( $num, $w( 'Internship credit|At a glance › Heading', 'html' ), [ ci_b_group( $facts, 'facts' ) ] );
	};
	$g['credit.steps']  = function ( $w, $num ) {
		$steps = array_map( fn( $s ) => '<strong>' . ci_conv_e( $s[0] ?? '' ) . '</strong> ' . ci_conv_e( $s[1] ?? '' ), (array) $w( 'Internship credit|How to apply › Steps' ) );
		$forms = ci_b_group(
			[
				ci_b_p( $w( 'Internship credit|How to apply › Forms text', 'html' ) ),
				ci_conv_btns(
					[ $w( 'Internship credit|How to apply › Undergraduate form button', 'html' ), (string) $w( 'Internship credit|How to apply › Undergraduate form link' ), 'hot', [ 'newtab' => true ] ],
					[ $w( 'Internship credit|How to apply › Graduate form button', 'html' ), (string) $w( 'Internship credit|How to apply › Graduate form link' ), 'light', [ 'newtab' => true ] ]
				),
			],
			'bar-navy'
		);
		return ci_b_split( $num, $w( 'Internship credit|How to apply › Heading', 'html' ), [ ci_b_list( $steps, 'steps', true ), $forms ] );
	};
	$g['credit.count']  = fn( $w, $num ) => ci_b_split( $num, $w( 'Internship credit|What can count › Heading', 'html' ), [ ci_b_list( array_map( 'ci_conv_e', (array) $w( 'Internship credit|What can count' ) ), 'pills' ) ] );
	$g['credit.faq']    = function ( $w, $num ) {
		$q = [];
		foreach ( array_values( (array) $w( 'Internship credit|Questions' ) ) as $i => $f ) {
			$q[] = ci_b_details( ci_conv_e( $f[0] ?? '' ), ci_conv_e( $f[1] ?? '' ), 0 === $i );
		}
		return ci_b_split( $num, $w( 'Internship credit|Questions › Heading', 'html' ), $q );
	};

	/* ---- Illinois Design Expo ---- */
	$g['expo.students']  = fn( $w ) => ci_b_split(
		$w( 'Illinois Design Expo|Students › Eyebrow', 'html' ),
		$w( 'Illinois Design Expo|Students › Heading', 'html' ),
		[
			ci_b_p( $w( 'Illinois Design Expo|Students › Text', 'html' ), 'lede' ),
			ci_conv_rows( $w( 'Illinois Design Expo|Students › Details' ) ),
			ci_conv_btns( [ $w( 'Illinois Design Expo|Students › Button 1', 'html' ), ci_conv_url( '#portfolio' ), 'hot' ], [ $w( 'Illinois Design Expo|Students › Button 2', 'html' ), ci_conv_url( '#reviews' ) ] ),
		]
	);
	$g['expo.employers'] = fn( $w ) => ci_b_split(
		$w( 'Illinois Design Expo|Employers › Eyebrow', 'html' ),
		$w( 'Illinois Design Expo|Employers › Heading', 'html' ),
		[
			ci_b_p( $w( 'Illinois Design Expo|Employers › Text', 'html' ), 'lede' ),
			ci_conv_rows( $w( 'Illinois Design Expo|Employers › Details' ) ),
			ci_conv_btns( [ $w( 'Illinois Design Expo|Employers › Button 1', 'html' ), ci_conv_inquire( 'Career fair' ), 'solid' ], [ $w( 'Illinois Design Expo|Employers › Button 2', 'html' ), ci_conv_url( '#partners/levels' ) ] ),
		]
	);
	$g['expo.posted']    = fn( $w ) => ci_b_split(
		$w( 'Illinois Design Expo|Stay posted › Eyebrow', 'html' ),
		$w( 'Illinois Design Expo|Stay posted › Heading', 'html' ),
		[ ci_b_p( $w( 'Illinois Design Expo|Stay posted › Text', 'html' ), 'lede' ), ci_conv_btns( [ $w( 'Illinois Design Expo|Stay posted › Button', 'html' ), ci_conv_inquire( 'Career fair' ), 'solid' ] ) ]
	);

	/* ---- Employers, community, alumni ---- */
	$g['employers.hire']    = fn( $w ) => ci_b_split( $w( 'Employers|Ways to hire › Eyebrow', 'html' ), $w( 'Employers|Ways to hire › Heading', 'html' ), [ ci_conv_tiles( $w( 'Employers|Ways to hire › Tiles' ) ) ] );
	$g['employers.further'] = fn( $w ) => ci_b_split(
		$w( 'Employers|Go further › Eyebrow', 'html' ),
		$w( 'Employers|Go further › Heading', 'html' ),
		[ ci_b_p( $w( 'Employers|Go further › Text', 'html' ), 'lede' ), ci_conv_btns( [ $w( 'Employers|Go further › Button 1', 'html' ), ci_conv_url( '#partners/levels' ) ], [ $w( 'Employers|Go further › Button 2', 'html' ), ci_conv_inquire( 'Recruiting' ), 'solid' ] ) ]
	);
	$g['community.why']     = fn( $w ) => ci_b_split(
		$w( 'Community|Good for both sides › Eyebrow', 'html' ),
		$w( 'Community|Good for both sides › Heading', 'html' ),
		[
			ci_b_cols(
				[
					[ ci_b_p( $w( 'Community|Good for both sides › For your organization, heading', 'html' ), 'eyebrow' ), ci_conv_rows( $w( 'Community|Good for both sides › For your organization' ) ) ],
					[ ci_b_p( $w( 'Community|Good for both sides › For students, heading', 'html' ), 'eyebrow' ), ci_conv_rows( $w( 'Community|Good for both sides › For students' ) ) ],
				],
				'',
				'',
				'ci-two-col'
			),
		]
	);
	$g['community.ways']    = fn( $w ) => ci_b_split( $w( 'Community|Work together › Eyebrow', 'html' ), $w( 'Community|Work together › Heading', 'html' ), [ ci_conv_tiles( $w( 'Community|Work together › Tiles' ) ) ] );
	$g['alumni.help']       = fn( $w ) => ci_b_split( $w( 'Alumni|Ways to help › Eyebrow', 'html' ), $w( 'Alumni|Ways to help › Heading', 'html' ), [ ci_conv_tiles( $w( 'Alumni|Ways to help › Tiles' ) ) ] );
	$g['alumni.touch']      = fn( $w ) => ci_b_split(
		$w( 'Alumni|Stay in touch › Eyebrow', 'html' ),
		$w( 'Alumni|Stay in touch › Heading', 'html' ),
		[ ci_b_p( $w( 'Alumni|Stay in touch › Text', 'html' ), 'lede' ), ci_conv_btns( [ $w( 'Alumni|Stay in touch › Button 1', 'html' ), ci_conv_inquire( 'Mentoring (alumni)' ), 'solid' ], [ $w( 'Alumni|Stay in touch › Button 2', 'html' ), ci_conv_url( '#pathways' ) ] ) ]
	);

	/* ---- Home: start here; Pathways: the buttons ---- */
	$g['home.start']       = fn( $w ) => ci_b_group(
		[
			ci_b_h( $w( 'Home|Start here › Heading', 'html' ), 2, 'section' ),
			ci_conv_btns(
				[ $w( 'Home|Start here › Button 1', 'html' ), ci_conv_url( '#jobs' ), 'big ci-hot' ],
				[ $w( 'Home|Start here › Button 2', 'html' ), ci_conv_url( '#partners' ), 'big ci-solid' ],
				[ $w( 'Home|Start here › Button 3', 'html' ), ci_conv_url( '#contact' ), 'big' ]
			),
		],
		'section',
		'wide',
		null,
		'',
		'ci-start'
	);
	$g['pathways.buttons'] = fn( $w ) => ci_conv_pathways_admit( $w ) . "\n\n" . ci_b_group(
		[
			ci_conv_btns(
				[ $w( 'Pathways|Buttons › Students', 'html' ), ci_conv_url( '#jobs' ), 'hot' ],
				[ $w( 'Pathways|Buttons › Advising', 'html' ), ci_conv_url( '#advising' ) ],
				[ $w( 'Pathways|Buttons › Employers', 'html' ), ci_conv_inquire( 'Recruiting' ), 'solid' ]
			),
		],
		'',
		'wide',
		null,
		'',
		'ci-buttons-row'
	);

	/* ---- Partner with us: the levels ---- */
	$g['partners.levels'] = function ( $w, $num ) {
		$cards = [];
		$tone  = [
			'lt' => 'card',
			'or' => 'card-orange',
			'dk' => 'card-navy',
		];
		foreach ( (array) $w( 'Partner with us|Partnership levels' ) as $t ) {
			$t       = (array) $t;
			$cards[] = ci_b_group(
				[
					ci_b_p( ci_conv_e( $t[1] ?? '' ), 'eyebrow' ),
					ci_b_h( ci_conv_e( $t[0] ?? '' ), 3, 'card-title' ),
					ci_b_p( ci_conv_e( $t[2] ?? '' ) ),
					ci_b_list( array_map( 'ci_conv_e', (array) ( $t[3] ?? [] ) ), 'rows' ),
					ci_conv_btns( [ $w( 'Partner with us|Partnership levels › Button', 'html' ), ci_conv_inquire( 'Sponsorship / giving' ) ] ),
				],
				$tone[ (string) ( $t[4] ?? 'lt' ) ] ?? 'card',
				'',
				[
					'type'        => 'flex',
					'orientation' => 'vertical',
				],
				'',
				'ci-tier'
			);
		}
		return ci_b_split( $num, $w( 'Partner with us|Partnership levels › Heading', 'html' ), [ ci_b_cols( array_map( fn( $c ) => [ $c ], $cards ) ) ] );
	};

	/* ---- Portfolio and resume: get feedback ---- */
	foreach ( [
		'portfolio' => [ 'Portfolio', 'Resume note', 'Resume link', '#resume' ],
		'resume'    => [ 'Resume', 'Portfolio note', 'Portfolio link', '#portfolio' ],
	] as $view => [ $grp, $note, $link, $href ] ) {
		$g[ $view . '.feedback' ] = fn( $w, $num ) => ci_b_split(
			$num,
			$w( $grp . '|Get feedback › Heading', 'html' ),
			[
				ci_b_group(
					[
						ci_b_h( $w( $grp . '|Get feedback › Promo heading', 'html' ), 3, 'card-title' ),
						ci_b_p( $w( $grp . '|Get feedback › Promo text', 'html' ) ),
						ci_conv_btns( [ $w( $grp . '|Get feedback › Promo button', 'html' ), ci_conv_url( '#advising' ), 'solid' ] ),
					],
					'promo',
					'',
					[
						'type'        => 'flex',
						'orientation' => 'vertical',
					],
					'',
					'ci-promo'
				),
				ci_b_p( $w( $grp . '|Get feedback › ' . $note, 'html' ) . ' <a href="' . esc_url( ci_conv_url( $href ) ) . '">' . $w( $grp . '|Get feedback › ' . $link, 'html' ) . ' →</a>', 'muted' ),
			]
		);
	}

	// sections with a live part: their heading and intro as blocks, the live part as a feature (convert-features.php)
	// and the animated or drawn ones as plain blocks (convert-drawn.php)
	return array_merge( $g, ci_conv_feature_generators(), ci_conv_drawn_generators() );
}
