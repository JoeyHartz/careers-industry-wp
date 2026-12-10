<?php
/**
 * The one-time copy migration (1.55.0): moves saved wording that still equals an old default to the new default.
 *
 * A new default reaches a field nobody edited by itself, except where the page saved the wording: a section field
 * saved in the block's t, a guide step (each ci/guide-step block holds its whole step), a page converted to core blocks
 * (its wording is the blocks' HTML) and the ci_site_text option. Wording edited by hand differs from the old default and
 * is never changed.
 *
 * The map is inc/copy-migration.json, built by tools/copy-migration.js from tools/data/site-text-before-copy-2026-12.json
 * (the defaults before the copy revision) and inc/site-text.json:
 *   { "version": "2026-12", "final": true, "eyebrows": [ … ], "fields": { key: { "old": <default>, "new": <default>, "text": [ [ old, new ], … ] } } }
 * "final" is CI_COPY_FINAL below, which the tool writes into the map: this is the release's map, so it is true. The maps
 * earlier phases of the copy revision committed held only the defaults changed so far and were false, so a site never ran
 * one of those and counted itself migrated.
 * "text" lists the strings a converted page may hold: only those of 20 characters or more that occur once in the old
 * defaults (or more than once, when every copy moves to the same new string), so a short word such as "Remove" is never
 * replaced across a page. An old string with italics also has its italic-free pair, for a heading a page saved without
 * them, and one with a line break its flattened pair (the break a space, tags removed), for a plain field a converted
 * page saved that way. The tool adds those pairs; this file only replaces strings, plus one rule of its own: the em-dash
 * an eyebrow paragraph saved after a section number, "Illinois Design Expo", "Events" or a page's group label becomes
 * " · " (ci_copy_eyebrow()). The group labels are the map's "eyebrows" (the old defaults of the "› Group" keys, such as
 * "Partners", which converted Employers, Community and Alumni pages wrote first) and any saved in ci_site_text.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The map's version, so a site already migrated (ci_copy_v) never reads the map. tools/copy-migration.js --check fails when it differs from the map's. */
const CI_COPY_VERSION = '2026-12';

/**
 * True: this is the release's map. Phase 6 of the copy revision set it, then ran npm run copy-map, which writes it into the map's "final".
 * While it was false the init hook returned before reading the map, so a site on a partial map cost nothing per request.
 */
const CI_COPY_FINAL = true;

/** The map in inc/copy-migration.json ([] when it's missing or unreadable). */
function ci_copy_map() {
	$m = json_decode( (string) @file_get_contents( CI_THEME_DIR . 'inc/copy-migration.json' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	return is_array( $m ) ? $m : [];
}
/** True when two saved values are the same wording: the same text, or lists and objects with the same contents (an object's keys in any order). */
function ci_copy_same( $a, $b ) {
	$norm = function ( $v ) use ( &$norm ) {
		if ( ! is_array( $v ) ) {
			return $v;
		}
		$v = array_map( $norm, $v );
		if ( array_values( $v ) !== $v ) { // an object, not a list
			ksort( $v );
		}
		return $v;
	};
	return $norm( $a ) === $norm( $b );
}
/** Block attributes as WordPress writes them in a block's comment (serialize_block_attributes()). */
function ci_copy_attrs( array $attrs ) {
	$s = (string) wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	return str_replace( [ '--', '<', '>', '&', '\\"' ], [ '\\u002d\\u002d', '\\u003c', '\\u003e', '\\u0026', '\\u0022' ], $s );
}
/**
 * The strings to replace in core blocks' HTML, old => new, from the map's "text" lists. A pair is skipped when its old
 * string is under 20 characters or its new string holds the old one (each run would add to it again).
 */
function ci_copy_pairs( array $map ) {
	$out = [];
	foreach ( (array) ( $map['fields'] ?? [] ) as $f ) {
		foreach ( (array) ( $f['text'] ?? [] ) as $p ) {
			if ( is_array( $p ) && isset( $p[0], $p[1] ) && is_string( $p[0] ) && is_string( $p[1] ) && mb_strlen( $p[0] ) >= 20 && false === strpos( $p[1], $p[0] ) ) {
				$out[ $p[0] ] = $p[1];
			}
		}
	}
	return $out;
}
/**
 * Replaces each old string in a piece of block HTML, as typed and as a converted page saved plain text (escaped:
 * &amp;, &#039;, &quot;). Adds the number of replacements to $n.
 */
function ci_copy_html( $html, array $pairs, &$n ) {
	foreach ( $pairs as $old => $new ) {
		$forms = [ $old => $new ];
		if ( false === strpos( $old, '<' ) ) {
			$plain = htmlspecialchars_decode( $old, ENT_QUOTES );
			$to    = false === strpos( $new, '<' ) ? htmlspecialchars_decode( $new, ENT_QUOTES ) : null;
			foreach ( [ ENT_QUOTES, ENT_NOQUOTES ] as $q ) {
				$forms += [ htmlspecialchars( $plain, $q ) => null === $to ? $new : htmlspecialchars( $to, $q ) ]; // a form already listed keeps its first replacement
			}
		}
		foreach ( $forms as $from => $to ) {
			$c = substr_count( $html, $from );
			if ( $c ) {
				$html = str_replace( $from, $to, $html );
				$n   += $c;
			}
		}
	}
	return $html;
}
/**
 * The eyebrow separator: in a paragraph whose class holds is-style-eyebrow, an em-dash right after what the converters
 * wrote first at the start of its text becomes a middle dot ("01 · For students"), as the converters, the Expo pages and
 * the patterns now write it. That first part is a section number ("01 — ", "2.3 — "), "Illinois Design Expo", "Events",
 * or one of $labels: the group labels converted Employers, Community and Alumni pages wrote first ("Partners — For
 * employers"), as typed or escaped. A page converted, made from a pattern or created as an Expo page before 1.55.0 saved
 * the dash. Other paragraphs, other eyebrows and an em-dash anywhere else are left alone (an eyebrow typed by hand keeps
 * its dash). HTML the pattern can't be run on comes back unchanged. Adds the number of changes to $n.
 */
function ci_copy_eyebrow( $html, &$n, array $labels = [] ) {
	if ( false === strpos( $html, 'is-style-eyebrow' ) ) {
		return $html;
	}
	$first = [ '\d+(?:\.\d+)*', 'Illinois Design Expo', 'Events' ];
	foreach ( $labels as $l ) {
		if ( is_string( $l ) && '' !== trim( $l ) ) {
			$plain = htmlspecialchars_decode( $l, ENT_QUOTES );
			foreach ( [ $l, $plain, htmlspecialchars( $plain, ENT_QUOTES ), htmlspecialchars( $plain, ENT_NOQUOTES ) ] as $form ) {
				$first[] = preg_quote( $form, '~' );
			}
		}
	}
	$c   = 0;
	$out = preg_replace_callback(
		'~(<p\b[^>]*\bclass="[^"]*\bis-style-eyebrow\b[^"]*"[^>]*>\s*)(' . implode( '|', array_unique( $first ) ) . ') (?:—|&mdash;|&#8212;) ~',
		function ( $m ) use ( &$c ) {
			++$c;
			return $m[1] . $m[2] . ' · ';
		},
		$html
	);
	if ( null === $out ) {
		return $html;
	}
	$n += $c;
	return $out;
}
/**
 * The group labels a converted page may have written first in its eyebrow: the map's "eyebrows" (the old defaults of the
 * "› Group" keys, which tools/copy-migration.js writes) and any value saved for a "› Group" key in the ci_site_text
 * option ($saved), which the converter wrote in their place.
 */
function ci_copy_eyebrow_labels( array $map, array $saved ): array {
	$out = array_values( array_filter( (array) ( $map['eyebrows'] ?? [] ), 'is_string' ) );
	foreach ( $saved as $k => $v ) {
		if ( is_string( $v ) && preg_match( '~ › Group$~', (string) $k ) ) {
			$out[] = $v;
		}
	}
	return array_values( array_unique( $out ) );
}
/**
 * A guide step with its old wording moved to the new. The matching old step is the one with the same k (the portfolio
 * guide's steps have one), or else the one sharing the most fields with this step. The new step is the one with the same k;
 * for a step without k, the one the map's "steps" pairing names (tools/copy-migration.js writes it), or without one the
 * new step with the same name (n), or the one at the same place when the old and new lists are as long. A step equal to the old one becomes the new one; otherwise
 * each field equal to the old step's becomes the new step's. Adds the number of changes to $n.
 */
function ci_copy_step( array $step, $kind, array $map, &$n ) {
	$group = $kind ? ucfirst( (string) $kind ) . ' guide|' : '';
	$best  = null;
	$score = 0;
	$ties  = 0;
	foreach ( (array) ( $map['fields'] ?? [] ) as $key => $f ) {
		if ( ( $group && strpos( (string) $key, $group ) !== 0 ) || ! is_array( $f['old'] ?? null ) || array_values( $f['old'] ) !== $f['old'] || ! is_array( $f['new'] ?? null ) ) {
			continue;
		}
		foreach ( $f['old'] as $i => $o ) {
			if ( ! is_array( $o ) || array_values( $o ) === $o ) { // a step is an object
				continue;
			}
			if ( isset( $o['k'], $step['k'] ) ) {
				$s = $o['k'] === $step['k'] ? 1000 : 0;
			} else {
				$s = 0;
				foreach ( $o as $fk => $fv ) {
					$s += ( '' !== $fv && [] !== $fv && array_key_exists( $fk, $step ) && ci_copy_same( $step[ $fk ], $fv ) ) ? 1 : 0;
				}
			}
			if ( $s > $score ) {
				[ $best, $score, $ties ] = [ [ $o, $f['new'], $i, count( $f['old'] ), $f['steps'] ?? null ], $s, 1 ];
			} elseif ( $s && $s === $score ) {
				++$ties;
			}
		}
	}
	if ( ! $best || $ties > 1 ) {
		return $step; // no old step matches, or two match as well
	}
	[ $o, $list, $i, $len, $pair ] = $best;
	$new                           = null;
	if ( isset( $o['k'] ) ) {
		foreach ( $list as $x ) {
			if ( is_array( $x ) && ( $x['k'] ?? null ) === $o['k'] ) {
				$new = $x;
			}
		}
	} elseif ( is_array( $pair ) ) {
		$j   = $pair[ $i ] ?? null; // the tool's pairing: the new step's place, or null for a step removed on purpose
		$new = is_int( $j ) && is_array( $list[ $j ] ?? null ) ? $list[ $j ] : null;
	} else {
		$same = isset( $o['n'] ) ? array_keys( array_filter( $list, fn( $x ) => is_array( $x ) && ( $x['n'] ?? null ) === $o['n'] ) ) : [];
		if ( 1 === count( $same ) ) {
			$new = $list[ $same[0] ]; // the step with the same name
		} elseif ( ! $same && count( $list ) === $len && is_array( $list[ $i ] ?? null ) ) {
			$new = $list[ $i ];
		}
	}
	if ( ! $new ) {
		return $step;
	}
	$rest = $step;
	unset( $rest['process'] );
	if ( ci_copy_same( $rest, $o ) ) {
		if ( ci_copy_same( $o, $new ) ) {
			return $step;
		}
		++$n;
		return $new + ( isset( $step['process'] ) ? [ 'process' => $step['process'] ] : [] );
	}
	foreach ( $o as $fk => $fv ) {
		if ( array_key_exists( $fk, $step ) && array_key_exists( $fk, $new ) && ci_copy_same( $step[ $fk ], $fv ) && ! ci_copy_same( $fv, $new[ $fk ] ) ) {
			$step[ $fk ] = $new[ $fk ];
			++$n;
		}
	}
	return $step;
}
/**
 * A page's content with its old wording moved to the new: [ content, number of changes ]. In ci/section blocks a t value
 * equal to its key's old default is removed, so the new default shows; ci/guide-step blocks go through ci_copy_step();
 * in other blocks' HTML each of the map's text pairs is replaced (ci_copy_html()) and an eyebrow's em-dash separator
 * becomes a middle dot (ci_copy_eyebrow()). Block comments are rewritten only when they change, and other blocks'
 * attributes are never touched.
 */
function ci_copy_migrate_blocks( string $content, array $map ): array {
	$n      = 0;
	$fields = (array) ( $map['fields'] ?? [] );
	$pairs  = ci_copy_pairs( $map );
	$labels = (array) ( $map['eyebrows'] ?? [] );
	$parts  = preg_split( '~(<!--.*?-->)~s', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
	$in     = 0; // inside a ci/section block (its inner HTML is the section's, not a core block's)
	foreach ( $parts as $i => $part ) {
		if ( 0 === $i % 2 ) {
			if ( ! $in && '' !== $part ) {
				$parts[ $i ] = ci_copy_eyebrow( $pairs ? ci_copy_html( $part, $pairs, $n ) : $part, $n, $labels );
			}
			continue;
		}
		if ( preg_match( '~^<!--\s+/wp:ci/section\s+-->$~', $part ) ) {
			$in = max( 0, $in - 1 );
			continue;
		}
		if ( ! preg_match( '~^<!--\s+wp:ci/(section|guide-step)\s+(\{.*\})\s+(/)?-->$~s', $part, $m ) ) {
			continue;
		}
		if ( 'section' === $m[1] && empty( $m[3] ) ) {
			++$in;
		}
		$a = json_decode( $m[2], true );
		if ( ! is_array( $a ) ) {
			continue;
		}
		$was = $n;
		if ( 'section' === $m[1] && is_array( $a['t'] ?? null ) ) {
			foreach ( $a['t'] as $k => $v ) {
				if ( isset( $fields[ $k ] ) && array_key_exists( 'old', (array) $fields[ $k ] ) && ci_copy_same( $v, $fields[ $k ]['old'] ) ) {
					unset( $a['t'][ $k ] );
					++$n;
				}
			}
			if ( ! $a['t'] ) {
				unset( $a['t'] );
			}
		} elseif ( 'guide-step' === $m[1] && is_array( $a['step'] ?? null ) ) {
			$a['step'] = ci_copy_step( $a['step'], (string) ( $a['kind'] ?? 'resume' ), $map, $n ); // kind's default (sections.php), which the editor doesn't save
		}
		if ( $n > $was ) {
			$parts[ $i ] = '<!-- wp:ci/' . $m[1] . ' ' . ci_copy_attrs( $a ) . ' ' . ( empty( $m[3] ) ? '' : '/' ) . '-->';
		}
	}
	return [ implode( '', $parts ), $n ];
}
/** The ci_site_text option without the wording that equals its key's old default, so the new default shows. */
function ci_copy_migrate_option( array $saved, array $map ): array {
	foreach ( (array) ( $map['fields'] ?? [] ) as $k => $f ) {
		if ( array_key_exists( $k, $saved ) && array_key_exists( 'old', (array) $f ) && ci_copy_same( $saved[ $k ], $f['old'] ) ) {
			unset( $saved[ $k ] );
		}
	}
	return $saved;
}
/**
 * Runs the migration with a map over the ci_site_text option and every page (any status), saving the pages that change
 * with the kses filters off (as ci_fix_unslashed_steps() does: the wording is cleaned when it's shown) and logging one line
 * for each when the plugin is on. Returns [ page id => number of changes ].
 */
function ci_copy_migrate_run( array $map ): array {
	$saved = (array) get_option( CI_TEXT_OPT, [] );
	$now   = ci_copy_migrate_option( $saved, $map );
	if ( $now !== $saved ) {
		update_option( CI_TEXT_OPT, $now, true );
	}
	$map['eyebrows'] = ci_copy_eyebrow_labels( $map, $saved ); // read before the option loses its old defaults
	$out             = [];
	foreach ( get_posts(
		[
			'post_type'   => 'page',
			'post_status' => 'any',
			'numberposts' => -1,
		]
	) as $p ) {
		[ $c, $k ] = ci_copy_migrate_blocks( (string) $p->post_content, $map );
		if ( ! $k || $c === $p->post_content ) {
			continue;
		}
		$had = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters();
		wp_update_post(
			[
				'ID'           => $p->ID,
				'post_content' => wp_slash( $c ),
			]
		);
		if ( $had ) {
			kses_init_filters();
		}
		$out[ $p->ID ] = $k;
		if ( function_exists( 'cic_log' ) ) {
			cic_log( 'copy_migrated', 0, sprintf( '“%s” (page %d): %d wording %s moved to the new defaults', $p->post_title, $p->ID, $k, 1 === $k ? 'change' : 'changes' ), 0 );
		}
	}
	return $out;
}
/**
 * True when the init hook should run the migration with this map: a final map (the release's, not a phase's partial one)
 * with a version and fields, which the site hasn't run ($done: the ci_copy_v option). An empty map must not mark the
 * site as migrated either.
 */
function ci_copy_should_run( array $map, $done ): bool {
	return true === ( $map['final'] ?? null ) && ! empty( $map['fields'] ) && ! empty( $map['version'] ) && $done !== $map['version'];
}
/*
 * Once per map version: a site whose map is not final, or already migrated, returns before reading the map; otherwise
 * ci_copy_should_run() decides.
 * The option is set first, so a run that fails partway doesn't start again on every request.
 * After ci_fix_unslashed_steps() (priority 30), so guide steps are read with their backslashes.
 */
add_action(
	'init',
	function () {
		$done = get_option( 'ci_copy_v' );
		if ( ! CI_COPY_FINAL || CI_COPY_VERSION === $done ) {
			return;
		}
		$map = ci_copy_map();
		if ( ! ci_copy_should_run( $map, $done ) ) {
			return;
		}
		update_option( 'ci_copy_v', $map['version'], true );
		ci_copy_migrate_run( $map );
	},
	40
);
