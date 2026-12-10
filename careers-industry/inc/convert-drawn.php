<?php
/**
 * Generators for the sections that were animated or drawn (1.30.0): the home page's path and partner cards, the ways
 * to partner, the sponsored studios, the Expo banner and day, the events page's Expo promo, the community example
 * project and the event pages' galleries. Each becomes ordinary blocks: their motion (scroll-stacking cards, the year
 * meter, the timeline) becomes the site's simple fade-in and lift, and drawn artwork becomes an image block with a
 * placeholder to replace with a real photo. See convert.php for $w and $num.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** An image block with the patterns' placeholder (assets/patterns/placeholder.svg). $caption is HTML. */
function ci_b_img( $alt, $caption = '', $style = '' ) {
	$a = [ 'sizeSlug' => 'large' ];
	if ( $style ) {
		$a['className'] = 'is-style-' . $style;
	}
	$cap = $caption !== '' ? '<figcaption class="wp-element-caption">' . $caption . '</figcaption>' : '';
	return '<!-- wp:image' . ci_b_attrs( $a ) . " -->\n<figure class=\"" . ci_b_cls( 'wp-block-image', 'size-large', $style ? 'is-style-' . $style : '' ) . '"><img src="' . esc_url( get_theme_file_uri( 'assets/patterns/placeholder.svg' ) ) . '" alt="' . esc_attr( $alt ) . '"/>' . $cap . "</figure>\n<!-- /wp:image -->";
}
/** A gallery of placeholder images (patterns.py gallery()): $alts, one per photo; $style e.g. 'strip' or 'mosaic'. */
function ci_b_gallery( $alts, $style ) {
	$src = esc_url( get_theme_file_uri( 'assets/patterns/placeholder.svg' ) );
	$n   = '';
	foreach ( (array) $alts as $alt ) {
		$n .= "<!-- wp:image {\"sizeSlug\":\"large\",\"linkDestination\":\"none\"} -->\n<figure class=\"wp-block-image size-large\"><img src=\"$src\" alt=\"" . esc_attr( $alt ) . "\"/></figure>\n<!-- /wp:image -->";
	}
	return '<!-- wp:gallery' . ci_b_attrs(
		[
			'linkTo'    => 'none',
			'className' => 'is-style-' . $style,
		]
	) . " -->\n<figure class=\"wp-block-gallery has-nested-images columns-default is-cropped is-style-$style\">" . $n . "</figure>\n<!-- /wp:gallery -->";
}
/** A full-width Cover over the placeholder photo (patterns.py cover()): $inner blocks, $style e.g. 'photo-hero'. */
function ci_b_cover( $inner, $style = '', $dim = 70 ) {
	$src = esc_url( get_theme_file_uri( 'assets/patterns/placeholder.svg' ) );
	$a   = [
		'url'      => $src,
		'dimRatio' => $dim,
		'align'    => 'full',
	];
	if ( $style ) {
		$a['className'] = 'is-style-' . $style;
	}
	$a['layout'] = [ 'type' => 'constrained' ];
	return '<!-- wp:cover' . ci_b_attrs( $a ) . " -->\n<div class=\"" . ci_b_cls( 'wp-block-cover', 'alignfull', $style ? 'is-style-' . $style : '' ) . "\"><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim-$dim has-background-dim\"></span>"
		. "<img class=\"wp-block-cover__image-background\" alt=\"\" src=\"$src\" data-object-fit=\"cover\"/><div class=\"wp-block-cover__inner-container\">" . implode( "\n\n", array_filter( (array) $inner ) ) . "</div></div>\n<!-- /wp:cover -->";
}
/** Project cards (the sponsored studios' example projects): a placeholder image, the project and its studio. */
function ci_conv_projects( $projects ) {
	$cols = [];
	foreach ( (array) $projects as $p ) {
		$p      = (array) $p;
		$cols[] = [ ci_b_img( (string) ( $p[0] ?? '' ), '<strong>' . ci_conv_e( $p[0] ?? '' ) . '</strong><br>' . ci_conv_e( $p[1] ?? '' ), 'framed' ) ];
	}
	return $cols ? ci_b_cols( $cols, '', '', 'ci-projects' ) : '';
}
/** The ways to partner, smallest commitment first (the stacking cards): tiles that open the contact form on their topic. */
function ci_conv_ways( $ways ) {
	$tiles = [];
	foreach ( array_values( (array) $ways ) as $i => $x ) {
		$x       = (array) $x;
		$tiles[] = [
			'k'        => trim( (string) ( $x[1] ?? '' ) ) . ' · ' . sprintf( 'commitment %d of 5', (int) ( $x[0] ?? 1 ) ),
			't'        => (string) ( $x[2] ?? '' ),
			'd'        => (string) ( $x[3] ?? '' ),
			'go'       => (string) ( $x[4] ?? '' ),
			'action'   => 'inquire',
			'interest' => (string) ( $x[5] ?? '' ),
			'tone'     => 0 === $i ? 'hot' : ( count( (array) $ways ) - 1 === $i ? 'dark' : '' ),
		];
	}
	return ci_conv_tiles( $tiles, 'stack' ); // they stack on scroll, smallest commitment first (1.32.0)
}

function ci_conv_drawn_generators() {
	$g = [];

	/* ---- Home ---- */
	// the path, a chapter per year: when, headline, text and its button, ruled one under the other
	$g['home.path'] = function ( $w, $num ) {
		$ch = [];
		foreach ( array_values( (array) $w( 'Home|The path, year by year › Years' ) ) as $i => $p ) {
			$p    = (array) $p;
			$ch[] = ci_b_group(
				[
					ci_b_p( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) . ' · ' . ci_conv_e( $p[0] ?? '' ), 'eyebrow' ),
					ci_b_h( ci_conv_e( $p[1] ?? '' ), 3, 'card-title' ),
					ci_b_p( ci_conv_e( $p[2] ?? '' ) ),
					( $p[3] ?? '' ) !== '' ? ci_conv_btns( [ ci_conv_e( $p[3] ), ci_conv_url( '#' . ( $p[4] ?? '' ) ) ] ) : '',
				],
				'ruled',
				'',
				null,
				'',
				'ci-chapter'
			);
		}
		// year by year (1.32.0): the left column gets the sticky meter, built from each chapter's eyebrow
		return ci_b_group( [ ci_b_cols( [ [ ci_b_p( $num . ' · ' . $w( 'Home|The path, year by year › Eyebrow', 'html' ), 'eyebrow' ), ci_b_h( $w( 'Home|The path, year by year › Heading', 'html' ), 2, 'aside' ) ], $ch ], 'path', 'wide' ) ], 'section', 'wide' );
	};
	// the partner cards: the ways in stacking on a navy band under the heading, as on the site (1.32.1)
	$g['home.partners'] = fn( $w, $num ) => ci_b_group(
		[
			ci_b_group(
				[
					ci_b_p( $num . ' · ' . $w( 'Home|For partners › Eyebrow', 'html' ), 'eyebrow' ),
					ci_b_h( $w( 'Home|For partners › Heading', 'html' ) ),
					ci_conv_ways( $w( 'Partner with us|Every way in, by time' ) ),
				],
				'',
				'wide'
			),
		],
		'band-navy',
		'full',
		[ 'type' => 'constrained' ],
		'',
		'ci-band'
	);

	/* ---- Partner with us ---- */
	$g['partners.ways']    = fn( $w, $num ) => ci_b_split_x( $num, $w( 'Partner with us|Every way in, by time › Heading', 'html' ), [ ci_b_p( $w( 'Partner with us|Every way in, by time › Help', 'html' ), 'muted' ) ], [ ci_conv_ways( $w( 'Partner with us|Every way in, by time' ) ) ] );
	$g['partners.studios'] = function ( $w, $num ) {
		// a timeline (1.32.0): "when" and the step in bold, then its text
		$steps = array_map( fn( $s ) => '<strong>' . ci_conv_e( $s[0] ?? '' ) . '</strong> <strong>' . ci_conv_e( $s[1] ?? '' ) . '</strong> ' . ci_conv_e( $s[2] ?? '' ), (array) $w( 'Partner with us|Sponsored studios › Timeline' ) );
		$list  = fn( $k ) => ci_b_list( array_map( 'ci_conv_e', (array) $w( $k ) ) );
		return ci_b_split(
			$num . ' · ' . $w( 'Partner with us|Sponsored studios › Eyebrow (dates)', 'html' ),
			$w( 'Partner with us|Sponsored studios › Heading', 'html' ),
			[
				ci_b_list( $steps, 'timeline' ),
				ci_b_cols(
					[
						[ ci_b_p( $w( 'Partner with us|Sponsored studios › Partners provide, heading', 'html' ), 'eyebrow' ), $list( 'Partner with us|Sponsored studios › Partners provide' ) ],
						[ ci_b_p( $w( 'Partner with us|Sponsored studios › Partners receive, heading', 'html' ), 'eyebrow' ), $list( 'Partner with us|Sponsored studios › Partners receive' ) ],
					],
					'',
					'',
					'ci-two-col'
				),
				ci_conv_projects( $w( 'Partner with us|Sponsored studios › Example projects' ) ),
			]
		);
	};

	/* ---- Illinois Design Expo ---- */
	// the banner (1.43.0): a Photo hero (a placeholder photo under a navy overlay) with its headline, the Expo's date
	// and countdown and the viewer's status, then the figures
	$g['expo.banner'] = function ( $w ) {
		$facts = [];
		foreach ( (array) $w( 'Illinois Design Expo|At a glance' ) as $f ) {
			$f       = (array) $f;
			$facts[] = ci_b_group( [ ci_b_p( ci_conv_h( $f[0] ?? '' ), 'eyebrow' ), ci_b_p( ci_conv_h( $f[1] ?? '' ), 'big-number' ), ci_b_p( ci_conv_h( $f[2] ?? '' ), 'muted' ) ] );
		}
		return ci_b_cover(
			[
				ci_b_p( $w( 'Illinois Design Expo|Banner › Eyebrow', 'html' ), 'eyebrow' ),
				ci_b_h( $w( 'Illinois Design Expo|Banner › Headline', 'html' ), 2, 'display' ),
				ci_b_cols( [ [ ci_b_feature( 'expo.when' ) ], [ ci_b_feature( 'expo.status' ) ] ], '', '', 'ci-expo-hero-live' ),
				$facts ? ci_b_group( $facts, 'facts' ) : '',
			],
			'photo-hero'
		);
	};
	$g['expo.day']    = function ( $w ) {
		$note = (string) $w( 'Illinois Design Expo|How it runs › Times note', 'text' );
		$day  = array_map( fn( $d ) => '<strong>' . ci_conv_h( $d[1] ?? '' ) . '</strong> ' . ci_conv_h( $d[0] ?? '' ) . $note . '. ' . ci_conv_h( $d[2] ?? '' ), (array) $w( 'Illinois Design Expo|How it runs › Parts of the day' ) );
		return ci_b_split( $w( 'Illinois Design Expo|How it runs › Eyebrow', 'html' ), $w( 'Illinois Design Expo|How it runs › Heading', 'html' ), [ ci_b_list( $day, 'steps', true ) ] );
	};

	/* ---- Fairs & events: the Expo promo ---- */
	$g['events.expo'] = fn( $w, $num ) => ci_b_split(
		$num . ' · ' . $w( 'Fairs & events|Chicago Expo › Eyebrow', 'html' ),
		$w( 'Fairs & events|Chicago Expo › Heading', 'html' ),
		[
			ci_b_group(
				[
					ci_b_h( $w( 'Fairs & events|Chicago Expo › Name', 'html' ), 3, 'card-title' ),
					ci_b_p( $w( 'Fairs & events|Chicago Expo › Text', 'html' ) ),
					ci_conv_btns( [ $w( 'Fairs & events|Chicago Expo › Button', 'html' ), ci_conv_url( '#expo' ), 'hot' ] ),
				],
				'card-navy',
				'',
				null,
				'',
				'',
				[ 'ciShapes' => true ]
			),
		]
	);

	/* ---- Community: an example project ---- */
	$g['community.example'] = function ( $w ) {
		$projects = array_values( (array) $w( 'Partner with us|Sponsored studios › Example projects' ) );
		$ex       = $projects[0] ?? [ '', '', 0 ];
		foreach ( $projects as $p ) {
			if ( preg_match( '/Community/', ( $p[0] ?? '' ) . ( $p[1] ?? '' ) ) ) {
				$ex = $p;
				break;
			}
		}
		return ci_b_split( $w( 'Community|Recent work › Eyebrow', 'html' ), $w( 'Community|Recent work › Heading', 'html' ), [ ci_b_img( (string) ( $ex[0] ?? '' ), '<strong>' . ci_conv_e( $ex[0] ?? '' ) . '</strong><br>' . ci_conv_e( $ex[1] ?? '' ), 'framed' ) ] );
	};

	/* ---- Event pages: what to expect, with the exhibitions' gallery and the reviews' one-on-one box ---- */
	$expect                  = fn( $w, $name ) => (array) ( ( (array) $w( 'Event pages|' . $name ) )['expect'] ?? [] );
	$g['exhibitions.expect'] = fn( $w ) => ci_b_split(
		$w( 'Event pages|Shared › What to expect eyebrow', 'html' ),
		$w( 'Event pages|Shared › What to expect heading', 'html' ),
		[ ci_conv_rows( $expect( $w, 'Exhibitions' ) ), ci_conv_projects( $w( 'Partner with us|Sponsored studios › Example projects' ) ) ]
	);
	$g['reviews.expect']     = fn( $w ) => ci_b_split(
		$w( 'Event pages|Shared › What to expect eyebrow', 'html' ),
		$w( 'Event pages|Shared › What to expect heading', 'html' ),
		[
			ci_conv_rows( $expect( $w, 'Portfolio reviews' ) ),
			ci_b_group(
				[
					ci_b_group(
						[
							ci_b_p( $w( 'Event pages|Portfolio reviews › One-on-one box, eyebrow', 'html' ), 'eyebrow' ),
							ci_b_p( '<strong>' . $w( 'Event pages|Portfolio reviews › One-on-one box, heading', 'html' ) . '</strong>' ),
							ci_b_p( $w( 'Event pages|Portfolio reviews › One-on-one box, text', 'html' ), 'muted' ),
						]
					),
					ci_conv_btns( [ $w( 'Event pages|Portfolio reviews › One-on-one box, button', 'html' ), ci_conv_url( '#advising' ) ] ),
				],
				'callout',
				'',
				[
					'type'           => 'flex',
					'flexWrap'       => 'wrap',
					'justifyContent' => 'space-between',
				]
			),
		]
	);

	/* ---- The home page's partner strip lists partners from Careers & Industry content: a feature, like the pathways' ---- */
	$g['home.strip'] = fn( $w, $num, $post, $b ) => ci_conv_feature( $b );
	return $g;
}
