<?php
/**
 * A Pathway's or an Industry's own page. The facts come from the plugin (cic_pp_view()); this file draws them. Every
 * fact is text, escaped here. Not part of page snapshots: ci_render_page_area() hands the request here first.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The page's HTML from a view (see cic_pp_view()). Pure: no WordPress state. A part with nothing in it is left out. */
function ci_pathway_page_html( array $v ): string {
	$h = '';
	if ( ! empty( $v['preview'] ) ) {
		$h .= '<p class="wrap pp-preview" role="status">Only staff can see this page. Turn on “Show its page” to show it to everyone.'
			. ( ! empty( $v['edit'] ) ? ' <a href="' . esc_url( (string) $v['edit'] ) . '">Edit</a>' : '' ) . '</p>';
	}
	$h .= '<section class="wrap phead pp-head"><div class="crumbs">';
	foreach ( (array) ( $v['crumbs'] ?? [] ) as $c ) {
		$h .= '<a href="' . esc_url( (string) $c[1] ) . '">' . esc_html( (string) $c[0] ) . '</a><span aria-hidden="true">/</span>';
	}
	$h .= '<span aria-current="page">' . esc_html( (string) ( $v['name'] ?? '' ) ) . '</span></div>';
	$h .= '<h1>' . esc_html( (string) ( $v['name'] ?? '' ) ) . '</h1>';
	$h .= '</section>';
	return $h;
}

function ci_render_pathway_page(): string {
	$q    = cic_pp_requested();
	$html = ci_pathway_page_html( cic_pp_view( (int) $q['id'] ) );
	return '<main id="view" class="ci-generic pp" tabindex="-1">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by ci_pathway_page_html(), which escapes every fact
}
