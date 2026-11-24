<?php
/**
 * A Pathway's or an Industry's own page. The facts come from the plugin (cic_pp_view()); this file draws them. Every
 * fact is text, escaped here. Not part of page snapshots: ci_render_page_area() hands the request here first.
 * The same HTML goes to every viewer (so a cache may keep it): the "I'm interested" tick is an empty place the site
 * script fills in for a student (site.js). Only the staff preview differs, and that is never a public address.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The page's HTML from a view (see cic_pp_view()). Pure: no WordPress state. A part with nothing in it is left out. */
function ci_pathway_page_html( array $v ): string {
	$kind  = (string) ( $v['kind'] ?? 'pathways' );
	$part  = fn( string $title, string $inner ): string => '' === $inner ? '' : '<section class="pp-part"><h2>' . esc_html( $title ) . '</h2>' . $inner . '</section>';
	$paras = fn( $list ): string => implode( '', array_map( fn( $p ) => '<p>' . esc_html( (string) $p ) . '</p>', (array) $list ) );
	// names that link to their page when they have one
	$links = function ( $list, string $cls = '' ): string {
		$li = '';
		foreach ( (array) $list as $x ) {
			$name = esc_html( (string) ( $x[0] ?? '' ) );
			$li  .= '<li>' . ( ! empty( $x[1] ) ? '<a href="' . esc_url( (string) $x[1] ) . '">' . $name . '</a>' : $name ) . '</li>';
		}
		return '' === $li ? '' : '<ul class="pp-links' . ( $cls ? ' ' . $cls : '' ) . '">' . $li . '</ul>';
	};

	$h = '';
	if ( ! empty( $v['preview'] ) ) {
		$h .= '<p class="wrap pp-preview" role="status">Only staff can see this page. Turn on “Show its page” to show it to everyone.'
			. ( ! empty( $v['edit'] ) ? ' <a href="' . esc_url( (string) $v['edit'] ) . '">Edit</a>' : '' ) . '</p>';
	}
	$h .= '<section class="wrap phead pp-head"><div class="crumbs">';
	foreach ( (array) ( $v['crumbs'] ?? [] ) as $c ) {
		$h .= '<a href="' . esc_url( (string) $c[1] ) . '">' . esc_html( (string) $c[0] ) . '</a><span aria-hidden="true">/</span>';
	}
	$h   .= '<span aria-current="page">' . esc_html( (string) ( $v['name'] ?? '' ) ) . '</span></div>';
	$h   .= '<h1>' . esc_html( (string) ( $v['name'] ?? '' ) ) . '</h1>';
	$lede = trim( (string) ( 'industries' === $kind ? ( $v['blurb'] ?? '' ) : ( $v['summary'] ?? '' ) ) );
	if ( '' !== $lede ) {
		$h .= '<p class="lede">' . esc_html( $lede ) . '</p>';
	}
	// a student's "I'm interested" tick (or a visitor's way to sign in): filled in by the site script, empty for anyone else
	$h .= '<div class="pp-tick" data-ci-tick data-kind="' . esc_attr( $kind ) . '" data-id="' . (int) ( $v['id'] ?? 0 ) . '"></div>';
	$h .= '</section><div class="wrap pp-body">';
	if ( ! empty( $v['photo'][0] ) ) {
		$h .= '<img class="pp-photo" src="' . esc_url( (string) $v['photo'][0] ) . '" alt="' . esc_attr( (string) ( $v['photo'][1] ?? '' ) ) . '" loading="lazy">';
	}
	if ( 'industries' === $kind ) {
		$h .= $part( 'About this industry', $paras( $v['about'] ?? [] ) );
		$h .= $part( 'Pathways into it', $links( $v['pathways'] ?? [] ) );
		$h .= $part( 'Who works in it', $links( $v['orgs'] ?? [], 'pp-orgs' ) );
	} else {
		$h     .= $part( 'What the work is', $paras( $v['work'] ?? [] ) );
		$skills = implode( '', array_map( fn( $s ) => '<li>' . esc_html( (string) $s ) . '</li>', (array) ( $v['skills'] ?? [] ) ) );
		$h     .= $part( 'Skills', '' === $skills ? '' : '<ul class="pp-skills">' . $skills . '</ul>' );
		$groups = array_values( array_filter( (array) ( $v['roles'] ?? [] ), fn( $g ) => ! empty( $g[1] ) ) );
		$roles  = '';
		foreach ( $groups as $g ) {
			$li = '';
			foreach ( (array) $g[1] as $r ) {
				$li .= '<li>' . esc_html( (string) ( $r[0] ?? '' ) ) . ( ! empty( $r[1] ) ? ' <span class="pp-level">' . esc_html( (string) $r[1] ) . '</span>' : '' ) . '</li>';
			}
			$roles .= ( count( $groups ) > 1 ? '<h3>' . esc_html( (string) $g[0] ) . '</h3>' : '' ) . '<ul class="pp-roles">' . $li . '</ul>';
		}
		$h .= $part( 'Role titles', $roles );
		$h .= $part( 'Industries', $links( $v['industries'] ?? [] ) );
	}
	if ( ! empty( $v['home'] ) ) {
		$h .= '<p class="pp-back"><a class="btn" href="' . esc_url( (string) $v['home'] ) . '">All Pathways</a></p>';
	}
	return $h . '</div>';
}

function ci_render_pathway_page(): string {
	$q    = cic_pp_requested();
	$html = ci_pathway_page_html( cic_pp_view( (int) $q['id'] ) );
	return '<main id="view" class="ci-generic pp" tabindex="-1">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by ci_pathway_page_html(), which escapes every fact
}
