<?php
/**
 * The voice check: finds wording defaults in site-text.json that break docs/voice.md.
 * Used by dev/checks.php, with dev/voice-baseline.json listing the problems not yet fixed.
 */

/** Groups about screens only staff see, where the word "staff" is allowed. None today. */
const CI_VOICE_STAFF_GROUPS = [];

/** Every string inside a default (strings, arrays and objects), in order. */
function ci_voice_texts( $d ): array {
	if ( is_string( $d ) ) return [ $d ];
	$out = [];
	if ( is_array( $d ) ) foreach ( $d as $v ) $out = array_merge( $out, ci_voice_texts( $v ) );
	return $out;
}

/** Every guide step's `h` (a heading) anywhere inside a default. */
function ci_voice_step_heads( $d ): array {
	$out = [];
	if ( is_array( $d ) ) foreach ( $d as $k => $v ) $out = array_merge( $out, 'h' === $k && is_string( $v ) ? [ $v ] : ci_voice_step_heads( $v ) );
	return $out;
}

/**
 * The voice problems in wording fields, as [ key => [ rule, … ] ]. $fields are site-text.json's `fields`: [ 'k' => 'Group|Label', 'd' => default ].
 * Rules: staff, tba, tick, emdash, accent, caps, time, phone, thanks, dorm.
 */
function ci_voice_problems( array $fields ): array {
	$found = [];
	foreach ( $fields as $f ) {
		$key   = (string) ( $f['k'] ?? '' );
		$texts = ci_voice_texts( $f['d'] ?? '' );
		$all   = implode( "\n", $texts );
		[ $group, $label ] = array_pad( explode( '|', $key, 2 ), 2, '' );
		$rules = [];
		if ( preg_match( '/Careers staff/', $all ) || ( ! in_array( $group, CI_VOICE_STAFF_GROUPS, true ) && preg_match( '/\bstaff\b/i', $all ) ) ) $rules[] = 'staff';
		if ( false !== strpos( $all, '[TBA]' ) ) $rules[] = 'tba';
		if ( preg_match( '/\btick(ed)?\b/i', $all ) ) $rules[] = 'tick';
		if ( false !== strpos( $all, '—' ) ) $rules[] = 'emdash';
		$heading = preg_match( '/Heading|Headline|Eyebrow|heading|headline/', $label );
		if ( ( $heading && false !== strpos( $all, '<i>' ) ) || array_filter( ci_voice_step_heads( $f['d'] ?? '' ), fn( $h ) => false !== strpos( $h, '<i>' ) ) ) $rules[] = 'accent';
		if ( is_string( $f['d'] ?? null ) && preg_match( '/^\p{Lu}{4,}$/u', trim( $f['d'] ) ) ) $rules[] = 'caps';
		if ( preg_match( '/\d\s?(am|pm)\b/i', $all ) ) $rules[] = 'time';
		if ( preg_match( '/\(\d{3}\)\s?\d{3}-\d{4}/', $all ) ) $rules[] = 'phone';
		if ( false !== strpos( $all, 'Thanks:' ) ) $rules[] = 'thanks';
		if ( preg_match( '/\bdorms?\b/i', $all ) ) $rules[] = 'dorm';
		if ( $rules ) $found[ $key ] = $rules;
	}
	return $found;
}
