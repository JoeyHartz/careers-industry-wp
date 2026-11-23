<?php
/**
 * An Event's own page. The facts come from the plugin (cic_event_view()); this file draws them. Every fact is text,
 * escaped here; the Event's free area is ordinary blocks, drawn by WordPress. Not part of page snapshots: those are
 * read for pages only (ci_render_page_area hands an Event here first), so an Event never shows a stale state.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The page's HTML from a view (see cic_event_view()) and the free area's HTML. Pure: no WordPress state. */
function ci_event_html( array $v, string $content ): string {
	$h = '<section class="wrap phead ev-head"><div class="crumbs">';
	foreach ( (array) ( $v['crumbs'] ?? [] ) as $c ) {
		$h .= '<a href="' . esc_url( (string) $c[1] ) . '">' . esc_html( (string) $c[0] ) . '</a><span aria-hidden="true">/</span>';
	}
	$h .= '<span aria-current="page">' . esc_html( (string) ( $v['title'] ?? '' ) ) . '</span></div>';
	$h .= '<h1>' . esc_html( (string) ( $v['title'] ?? '' ) ) . '</h1>';
	if ( 'cancelled' === ( $v['state'] ?? '' ) ) { // Cancelled wins over Past (P8)
		$h .= '<p class="ev-notice ev-cancelled" role="status">Cancelled</p>';
	} elseif ( 'past' === ( $v['state'] ?? '' ) ) {
		$h .= '<p class="ev-notice" role="status">This event has passed.</p>';
	}
	$aud   = (string) ( $v['aud'] ?? 'SP' );
	$parts = array_filter(
		[
			(string) ( $v['when'] ?? '' ),
			(string) ( $v['loc'] ?? '' ),
			'S' === $aud ? 'For students' : ( 'P' === $aud ? 'For partners' : '' ),
		],
		fn( $p ) => '' !== $p
	);
		if ( $parts ) {
			$h .= '<p class="ev-facts">';
			foreach ( array_values( $parts ) as $i => $p ) {
				$h .= ( $i ? '<span aria-hidden="true">·</span> ' : '' ) . '<span>' . esc_html( $p ) . '</span> ';
			}
			$h = rtrim( $h ) . '</p>';
		}
		$h .= '</section><div class="wrap ev-body">';
		if ( ! empty( $v['img'] ) ) {
			$h .= '<figure class="ev-photo"><img src="' . esc_url( (string) $v['img'] ) . '" alt="' . esc_attr( (string) ( $v['img_alt'] ?? '' ) ) . '" width="600" height="400" decoding="async"></figure>';
		}
		$h .= '<div class="ev-text">';
		foreach ( preg_split( '/\R{2,}/', trim( (string) ( $v['desc'] ?? '' ) ) ) as $para ) {
			if ( '' !== trim( $para ) ) {
				$h .= '<p class="ev-desc">' . nl2br( esc_html( trim( $para ) ), false ) . '</p>';
			}
		}
		$su  = $v['signup'] ?? null;
		$rev = (string) ( $v['rev'] ?? '' );
		if ( '' !== $rev ) { // its Review Event's booking area, drawn by site.js with the Review Event section (Past too: surveys, own sessions)
			$h .= '<div class="ev-booking" data-ev-booking data-rev="' . esc_attr( $rev ) . '"></div>';
		} elseif ( ! empty( $v['booking'] ) ) { // B6: no booking area; a personal link that arrives here is told it is not available
			$h .= '<div class="ev-booking" data-ev-booking data-rev="" hidden></div>';
		} elseif ( is_array( $su ) && ! in_array( $v['state'] ?? '', [ 'cancelled', 'past' ], true ) ) { // P11: site.js draws the lists' button here; empty without scripts
			$h .= '<p class="ev-signup" data-ev-signup data-key="' . esc_attr( (string) ( $su['key'] ?? '' ) ) . '" data-ts="' . (int) ( $su['ts'] ?? 0 ) . '"></p>';
		}
		if ( ! empty( $v['link'] ) ) {
			$h .= '<p><a class="btn" href="' . esc_url( (string) $v['link'][0] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) $v['link'][1] ) . ' <span class="arr" aria-hidden="true">↗</span></a></p>';
		}
		if ( ! empty( $v['ics'] ) ) { // S10: this one Event as a calendar file
			$h .= '<p><a class="btn ghost" href="' . esc_url( (string) $v['ics'] ) . '">Add to calendar</a></p>';
		}
		$h .= '</div></div>';
		if ( '' !== trim( $content ) ) {
			$h .= '<div class="wrap ci-prose ev-free">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content of the Event, filtered by WordPress
		}
		$others = (array) ( $v['others'] ?? [] );
		if ( $others ) { // S5: the other dates of its Series, each linking to its page
			$h .= '<section class="wrap ev-others"><h2>Other dates</h2><ul>';
			foreach ( $others as $o ) {
				$h .= '<li><a href="' . esc_url( (string) ( $o['url'] ?? '' ) ) . '">' . esc_html( (string) ( $o['when'] ?? '' ) ) . '</a></li>';
			}
			$h .= '</ul></section>';
		}
		return $h;
}

/** The Event's page, in the same <main> the other pages use. */
function ci_render_event( WP_Post $post ): string {
	if ( ! function_exists( 'cic_event_view' ) ) {
		return '<main id="view" class="ci-generic" tabindex="-1">' . ci_phead( '', ci_plain( get_the_title( $post ) ) ) . '</main>';
	}
	if ( function_exists( 'cic_event_password_shown' ) && cic_event_password_shown( $post ) ) { // S2: WordPress's password form in place of the facts and the free area
		return '<main id="view" class="ci-generic" tabindex="-1">' . ci_phead( '', ci_plain( get_the_title( $post ) ) ) . '<div class="wrap ci-prose">' . get_the_password_form( $post ) . '</div></main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ci_phead() escapes; the form is WordPress's own
	}
	$html = ci_event_html( cic_event_view( (int) $post->ID ), (string) apply_filters( 'the_content', $post->post_content ) );
	return '<main id="view" class="ci-native ci-event" tabindex="-1">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by ci_event_html(), which escapes every fact
}

/** The default image for an Event with no photo: one of six shipped with the theme. */
function ci_event_default_img( string $type = '' ): string {
	$known = [ 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips' ];
	return CI_THEME_URI . 'assets/img/events/' . ( in_array( $type, $known, true ) ? $type : 'default' ) . '.svg';
}
add_filter(
	'cic_event_default_img',
	function ( $img, $type = '' ) {
		return ci_event_default_img( (string) $type );
	},
	10,
	2
);
