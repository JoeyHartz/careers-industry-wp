<?php
/**
 * Portfolio guide layout data (1.12.0). The example pages are drawn from frames: the defaults ship as
 * assets/data/pg-layout-<type>.json (measured by tools/guide-capture.js), and changed pages are saved on the
 * Portfolio page in the post meta _ci_guide_layout, which keeps revisions and only Administrators can write.
 * The "Guide layouts" setting (Careers & Industry › Settings › Guides) can switch back to drawing by code alone.
 * Format: inc/guide-layout.md.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CI_GL_META  = '_ci_guide_layout';
const CI_GL_OPT   = 'ci_guide_layouts';
const CI_GL_TYPES = [ 'image', 'drawing', 'text', 'list', 'quote', 'stat', 'color', 'smart', 'table', 'group' ];

function ci_gl_mode() {
	return get_option( CI_GL_OPT, 'layout' ) === 'classic' ? 'classic' : 'layout'; }

/** A design type's default layout, from its shipped file. */
function ci_gl_default( $type ) {
	$type = preg_replace( '/[^a-z0-9]/', '', (string) $type );
	$f    = CI_THEME_DIR . 'assets/data/pg-layout-' . $type . '.json';
	if ( ! $type || ! is_readable( $f ) ) {
		return null;
	}
	$d = json_decode( (string) file_get_contents( $f ), true );
	return is_array( $d ) ? $d : null;
}

/** HTML a frame may hold: the site's simple tags, plus figures, images, tables and drawing placeholders. */
function ci_gl_allowed_html( $rich = true ) {
	if ( ! $rich ) {
		return [
			'b'      => [],
			'strong' => [],
			'i'      => [],
			'em'     => [],
			'br'     => [],
		];
	}
	$a = ci_text_allowed_html();
	$c = [
		'class'  => true,
		'style'  => true,
		'data-k' => true,
	];
	foreach ( [ 'div', 'span', 'p', 'h3', 'h4', 'h5', 'figure', 'figcaption', 'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'blockquote', 'b', 'i', 'small', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td' ] as $t ) {
		$a[ $t ] = ( $a[ $t ] ?? [] ) + $c;
	}
	$a['i']['data-art']  = true;
	$a['td']['colspan']  = true;
	$a['th']['colspan']  = true;
	$a['img']            = [ 'data-ci' => true ];
	$a['div']['data-pf'] = true;
	foreach ( [ 'p', 'h3', 'h5', 'figure', 'ul', 'blockquote', 'dl', 'table' ] as $t ) {
		$a[ $t ]['data-pf'] = true;
	}
	return $a;
}
function ci_gl_url( $u ) {
	$u = esc_url_raw( (string) $u, [ 'http', 'https' ] );
	return $u; }
/** An image: an attachment's address, its sizes, focal point, zoom and fit. */
function ci_gl_clean_img( $c ) {
	$sizes = [];
	foreach ( array_slice( (array) ( $c['sizes'] ?? [] ), 0, 12 ) as $x ) {
		$u = ci_gl_url( $x['u'] ?? '' );
		if ( $u && (int) ( $x['w'] ?? 0 ) > 0 ) {
			$sizes[] = [
				'u' => $u,
				'w' => (int) $x['w'],
			];
		}
	}
	return [
		'k'     => 'image',
		'id'    => (int) ( $c['id'] ?? 0 ),
		'url'   => ci_gl_url( $c['url'] ?? '' ),
		'sizes' => $sizes,
		'alt'   => sanitize_text_field( (string) ( $c['alt'] ?? '' ) ),
		'fit'   => ( $c['fit'] ?? '' ) === 'contain' ? 'contain' : 'cover',
		'fx'    => max( 0, min( 100, round( (float) ( $c['fx'] ?? 50 ), 2 ) ) ),
		'fy'    => max( 0, min( 100, round( (float) ( $c['fy'] ?? 50 ), 2 ) ) ),
		'z'     => max( 1, min( 4, round( (float) ( $c['z'] ?? 1 ), 3 ) ) ),
	];
}
/** A frame's own content (c), cleaned by kind. */
function ci_gl_clean_content( $c ) {
	if ( ! is_array( $c ) ) {
		return null;
	}
	$k = (string) ( $c['k'] ?? '' );
	$h = fn( $v, $rich = false ) => wp_kses( (string) $v, ci_gl_allowed_html( $rich ) );
	$o = [ 'k' => $k ];
	foreach ( [
		'st'  => [ 'heading', 'label', 'lead', 'body', 'caption' ],
		'al'  => [ 'left', 'center', 'right' ],
		'col' => [ 'navy', 'orange', 'tint', 'mist', 'paper', 'white', 'rust' ],
	] as $key => $ok ) {
		if ( in_array( $c[ $key ] ?? '', $ok, true ) ) {
			$o[ $key ] = $c[ $key ];
		}
	}
	if ( ! empty( $c['inv'] ) ) {
		$o['inv'] = 1;
	}
	if ( isset( $c['cap'] ) && $c['cap'] !== '' ) {
		$o['cap'] = $h( $c['cap'] );
	}
	switch ( $k ) {
		case 'text':
		case 'quote':
			$o['html'] = $h( $c['html'] ?? '' );
			break;
		case 'stat':
			$o['html'] = $h( $c['html'] ?? '' );
			$o['num']  = $h( $c['num'] ?? '' );
			if ( isset( $c['pct'] ) && $c['pct'] !== '' && is_numeric( $c['pct'] ) ) {
				$o['pct'] = max( 0, min( 100, round( (float) $c['pct'], 1 ) ) );
			} break;
		case 'list':
			$o['items'] = array_values( array_map( $h, array_slice( (array) ( $c['items'] ?? [] ), 0, 40 ) ) );
			break;
		case 'color':
			break;
		case 'smart':
			if ( ! in_array( $c['s'] ?? '', [ 'prog', 'tl', 'qr' ], true ) ) {
				return null;
			} $o['s'] = $c['s'];
			// its own settings (1.17.0): a sketch progression's counts and captions, a timeline's items, a QR code's address
			if ( $c['s'] === 'prog' ) {
				if ( isset( $c['caps'] ) && is_array( $c['caps'] ) ) {
					$o['caps'] = array_map( $h, array_slice( array_values( $c['caps'] ), 0, 3 ) );
				}
				if ( ! empty( $c['nr'] ) ) {
					$o['nr'] = max( 1, min( 24, (int) $c['nr'] ) );
				}
				if ( ! empty( $c['nm'] ) ) {
					$o['nm'] = max( 1, min( 6, (int) $c['nm'] ) );
				}
			}
			if ( $c['s'] === 'tl' && isset( $c['items'] ) && is_array( $c['items'] ) ) {
				foreach ( array_slice( $c['items'], 0, 8 ) as $it ) {
					$o['items'][] = array_map( $h, array_slice( array_pad( array_values( (array) $it ), 3, '' ), 0, 3 ) );
				}
			}
			if ( $c['s'] === 'qr' && ! empty( $c['url'] ) ) {
				$u = esc_url_raw( (string) $c['url'], [ 'http', 'https', 'mailto' ] );
				if ( $u ) {
					$o['url'] = $u;
				}
			}
			break;
		case 'art':
			$o['art'] = preg_replace( '/[^a-z0-9]/', '', (string) ( $c['art'] ?? '' ) );
			if ( isset( $c['n'] ) && $c['n'] !== '' && $c['n'] !== null ) {
				$o['n'] = (int) $c['n'];
			}
			if ( isset( $c['items'] ) && is_array( $c['items'] ) ) {
				$o['items'] = array_map( fn( $x ) => sanitize_text_field( (string) $x ), array_slice( array_values( $c['items'] ), 0, 8 ) ); // a journey map's stages
			}
			break;
		case 'image':
			$o = ci_gl_clean_img( $c ) + $o;
			break;
		case 'html':
			// images inside a copied block are kept as <img data-ci="…">, their settings as URL-encoded JSON
			$html      = preg_replace_callback(
				'/<img data-ci="([^"]*)"\s*\/?>/',
				function ( $m ) {
					$j = json_decode( rawurldecode( $m[1] ), true );
					return is_array( $j ) ? '<img data-ci="' . rawurlencode( wp_json_encode( ci_gl_clean_img( $j ) ) ) . '">' : '';
				},
				(string) ( $c['html'] ?? '' )
			);
			$o['html'] = wp_kses( $html, ci_gl_allowed_html( true ) );
			break;
		default:
			return null;
	}
	return $o;
}
/** One page of frames, cleaned: known keys, numbers in range, short ids. Returns null if it isn't a page. */
function ci_gl_clean_page( $p ) {
	if ( ! is_array( $p ) || empty( $p['id'] ) ) {
		return null;
	}
	$num = fn( $v, $lo, $hi ) => max( $lo, min( $hi, round( (float) $v, 4 ) ) );
	$id  = preg_replace( '/[^a-z0-9_~-]/i', '', (string) $p['id'] );
	if ( ! empty( $p['del'] ) ) {
		return [
			'id'  => $id,
			'del' => 1,
		];
	}
	if ( ! is_array( $p['frames'] ?? null ) ) {
		return null;
	}
	$out = [
		'id'     => $id,
		'h'      => $num( $p['h'] ?? 0, 0, 20000 ),
		'frames' => [],
	];
	if ( isset( $p['w'] ) ) {
		$out['w'] = $num( $p['w'], 0, 5000 );
	}
	if ( ! empty( $p['add'] ) ) {
		$out['add'] = 1;
		$out['sec'] = preg_replace( '/[^a-z0-9_-]/i', '', (string) ( $p['sec'] ?? '' ) ); }
	if ( ! empty( $p['rep'] ) ) {
		$out['rep'] = 1; // replaced with a page copied from another example (1.17.0): only its own frames are drawn
	}
	if ( isset( $p['nm'] ) && in_array( (string) $p['nm'], [ '0', '1' ], true ) ) {
		$out['nm'] = (int) $p['nm']; // the master's footer: 1 off, 0 on
	}
	if ( isset( $p['cls'] ) && is_string( $p['cls'] ) ) {
		$out['cls'] = preg_replace( '/[^a-z0-9 _-]/i', '', $p['cls'] ); // an added page's classes, or a step's own page's
	}
	if ( isset( $p['kids'] ) && is_array( $p['kids'] ) ) {
		foreach ( $p['kids'] as $k => $n ) {
			if ( preg_match( '/^[0-9.]{0,40}$/', (string) $k ) ) {
						$out['kids'][ (string) $k ] = (int) $n;
			}
		}
	}
	foreach ( array_slice( $p['frames'], 0, 200 ) as $f ) {
		if ( ! is_array( $f ) ) {
			continue;
		}
		$src = (string) ( $f['src'] ?? '' );
		$c   = isset( $f['c'] ) ? ci_gl_clean_content( $f['c'] ) : null;
		if ( $src !== '' && ! preg_match( '/^\d+(\.\d+){0,8}$/', $src ) ) {
			continue;
		}
		if ( $src === '' && ! $c ) {
			continue;
		}
		$x = [
			'id'   => substr( preg_replace( '/[^a-z0-9_~-]/i', '', (string) ( $f['id'] ?? '' ) ), 0, 40 ),
			'type' => in_array( $f['type'] ?? '', CI_GL_TYPES, true ) ? $f['type'] : 'group',
			'role' => substr( preg_replace( '/[^a-z0-9_-]/i', '', (string) ( $f['role'] ?? '' ) ), 0, 30 ),
			'x'    => $num( $f['x'] ?? 0, -100, 200 ),
			'y'    => $num( $f['y'] ?? 0, -100, 200 ),
			'w'    => $num( $f['w'] ?? 0, 0, 300 ),
			'h'    => $num( $f['h'] ?? 0, 0, 300 ),
			'z'    => max( 0, min( 99, (int) ( $f['z'] ?? 0 ) ) ),
		];
		if ( $src !== '' ) {
			$x = [ 'src' => $src ] + $x;
		}
		if ( $src === '' && preg_match( '/^\d+(\.\d+){0,8}$/', (string) ( $f['near'] ?? '' ) ) ) {
			$x['near'] = (string) $f['near'];
		}
		if ( $c ) {
			$x['c'] = $c;
		}
		if ( in_array( $f['g'] ?? '', [ 'up', 'mid' ], true ) ) {
			$x['g'] = $f['g'];
		}
		foreach ( [ 'fit', 'lock', 'hide', 'del' ] as $b ) {
			if ( ! empty( $f[ $b ] ) ) {
				$x[ $b ] = 1;
			}
		}
		$out['frames'][] = $x;
	}
	return $out['frames'] || ! empty( $out['add'] ) || isset( $out['nm'] ) ? $out : null;
}
/** A master (1.17.0): the footer line on every page of a format. */
function ci_gl_clean_master( $m ) {
	$o = [];
	foreach ( [ 'on', 'nm', 'pj', 'pn' ] as $k ) {
		if ( isset( $m[ $k ] ) ) {
			$o[ $k ] = empty( $m[ $k ] ) ? 0 : 1;
		}
	}
	if ( isset( $m['name'] ) && is_string( $m['name'] ) ) {
		$o['name'] = mb_substr( sanitize_text_field( $m['name'] ), 0, 80 );
	}
	if ( in_array( $m['pos'] ?? '', [ 'bl', 'bc', 'br', 'tl', 'tc', 'tr' ], true ) ) {
		$o['pos'] = $m['pos'];
	}
	return $o;
}
/** Saved changes: [ type => [ web|pdf => [ pages => [ page id => page ], order => [ page ids ] ] ], _master => [ web|pdf => master ] ]. */
function ci_gl_clean_saved( $v ) {
	$out = [];
	if ( is_array( $v ) && isset( $v['_master'] ) && is_array( $v['_master'] ) ) {
		foreach ( [ 'web', 'pdf' ] as $fmt ) {
			if ( isset( $v['_master'][ $fmt ] ) && is_array( $v['_master'][ $fmt ] ) ) {
						$m = ci_gl_clean_master( $v['_master'][ $fmt ] );
				if ( $m ) {
					$out['_master'][ $fmt ] = $m;
				}
			}
		}
	}
	foreach ( (array) $v as $type => $fmts ) {
		if ( ! preg_match( '/^[a-z0-9]{1,12}$/', (string) $type ) || ! is_array( $fmts ) ) {
			continue;
		}
		foreach ( [ 'web', 'pdf' ] as $fmt ) {
			foreach ( (array) ( $fmts[ $fmt ]['pages'] ?? [] ) as $id => $p ) {
				$c = ci_gl_clean_page( $p );
				if ( $c && $c['id'] === (string) $id ) {
					$out[ $type ][ $fmt ]['pages'][ $c['id'] ] = $c;
				}
			}
			if ( ! empty( $fmts[ $fmt ]['order'] ) && is_array( $fmts[ $fmt ]['order'] ) ) {
				$out[ $type ][ $fmt ]['order'] = array_values( array_filter( array_map( fn( $id ) => preg_replace( '/[^a-z0-9_~-]/i', '', (string) $id ), array_slice( $fmts[ $fmt ]['order'], 0, 80 ) ) ) );
			}
		}
	}
	return $out;
}

add_action(
	'init',
	function () {
		register_post_meta(
			'page',
			CI_GL_META,
			[
				'single'            => true,
				'type'              => 'object',
				'default'           => [],
				'revisions_enabled' => true,
				'sanitize_callback' => 'ci_gl_clean_saved',
				'auth_callback'     => fn() => current_user_can( 'manage_options' ),
				'show_in_rest'      => [
					'schema' => [
						'type'                 => 'object',
						'additionalProperties' => true,
						'context'              => [ 'edit' ],
					],
				],
			]
		);
	}
);

/** The other design types' examples (1.17.0): [ [ k, key, ex ] ], from assets/data/pg-examples.json. */
function ci_pg_words() {
	static $w = null;
	if ( $w !== null ) {
		return $w;
	}
	$j = json_decode( (string) @file_get_contents( CI_THEME_DIR . 'assets/data/pg-examples.json' ), true );
	$w = [];
	foreach ( (array) ( $j['types'] ?? [] ) as $x ) {
		if ( isset( $x['k'], $x['key'], $x['ex'] ) && preg_match( '/^[a-z0-9]{1,12}$/', $x['k'] ) ) {
			$w[] = [
				'k'   => $x['k'],
				'key' => $x['key'],
				'ex'  => $x['ex'],
			];
		}
	}
	return $w;
}
/** A design type added in the layout editor keeps its example in the section's wording under this key. */
function ci_pg_added_key( $k ) {
	return preg_match( '/^Portfolio guide\|Example: ([a-z][a-z0-9]{0,11})$/', (string) $k ) ? true : false; }

/** What site.js gets: the mode, where the files are, the first type's layout inline, and any saved changes. */
/** The saved layouts, cleaned. Cleaning runs wp_kses over every frame, so the result is kept until the layouts change. */
function ci_gl_saved_clean_cached( $post_id ) {
	$raw = get_post_meta( $post_id, CI_GL_META, true );
	if ( ! $raw ) {
		return [];
	}
	$sig = md5( serialize( $raw ) . '|' . CI_THEME_VERSION );
	$c   = get_post_meta( $post_id, '_ci_gl_clean_cache', true );
	if ( is_array( $c ) && ( $c['sig'] ?? '' ) === $sig && isset( $c['v'] ) ) {
		return $c['v'];
	}
	$v = ci_gl_clean_saved( $raw );
	update_post_meta(
		$post_id,
		'_ci_gl_clean_cache',
		[
			'sig' => $sig,
			'v'   => $v,
		]
	);
	return $v;
}

function ci_gl_front( $post_id, $all = false ) {
	$d = [
		'mode' => ci_gl_mode(),
		'url'  => trailingslashit( CI_THEME_URI . 'assets/data' ),
		'v'    => CI_THEME_VERSION,
		'ex'   => (object) [],
	];
	if ( $d['mode'] === 'classic' ) {
		return $d;
	}
	$types = $all ? array_map( fn( $f ) => preg_replace( '/^pg-layout-|\.json$/', '', basename( $f ) ), (array) glob( CI_THEME_DIR . 'assets/data/pg-layout-*.json' ) ) : [ 'id' ];
	$ex    = [];
	foreach ( $types as $t ) {
		$x = ci_gl_default( $t );
		if ( $x ) {
			$ex[ $t ] = $x;
		}
	}
	$d['ex'] = (object) $ex;
	$saved   = $post_id ? ci_gl_saved_clean_cached( $post_id ) : [];
	if ( $saved ) {
		$d['saved'] = $saved;
	}
	return $d;
}
add_filter(
	'ci_front_data',
	function ( $data ) {
		if ( ! is_singular() ) {
			return $data;
		}
		$portfolio = ( $data['view'] ?? '' ) === 'portfolio';
		if ( $portfolio ) {
			$data['pgLayout'] = ci_gl_front( get_queried_object_id() );
		}
		// the design types' examples, wherever the portfolio guide is shown
		if ( $portfolio || strpos( (string) get_post_field( 'post_content', get_queried_object_id() ), 'portfolio.guide' ) !== false ) {
			$data['pgWords'] = ci_pg_words();
		}
		return $data;
	},
	20
);

/* ---------- History (1.17.0): the published versions of the Portfolio guide ---------- */
/** The page's revisions, newest first, each where the guide changed: its layouts, the section's wording and its steps. */
function ci_gl_history( WP_REST_Request $r ) {
	$id   = (int) $r['id'];
	$post = get_post( $id );
	if ( ! $post || $post->post_type !== 'page' ) {
		return new WP_Error( 'ci_not_found', 'No such page.', [ 'status' => 404 ] );
	}
	// the newest 200, oldest first, so each is compared with the one before it
	$revs = array_filter(
		array_reverse(
			wp_get_post_revisions(
				$id,
				[
					'order'          => 'DESC',
					'orderby'        => 'date ID',
					'posts_per_page' => 200,
				]
			)
		),
		fn( $x ) => ! wp_is_post_autosave( $x )
	);
	$out  = [];
	$prev = null;
	foreach ( $revs as $rv ) {
		$lay   = ci_gl_clean_saved( get_metadata( 'post', $rv->ID, CI_GL_META, true ) );
		$t     = (object) [];
		$steps = [];
		// built from the revision's own content: ci_page_blocks() answers [] for anything but a page (Q7)
		foreach ( ci_page_blocks_build( $rv ) as $b ) {
			if ( $b['s'] === 'portfolio.guide' ) {
				$t     = $b['t'];
				$steps = $b['steps'] ?? [];
				break; }
		}
		$sig = md5( wp_json_encode( [ $lay, $t, $steps ] ) );
		if ( $sig === $prev ) {
			continue;
		} $prev = $sig;
		$n      = 0;
		foreach ( $lay as $k => $fm ) {
			if ( $k !== '_master' ) {
				foreach ( [ 'web', 'pdf' ] as $f ) {
					$n += count( $fm[ $f ]['pages'] ?? [] );
				}
			}
		}
		$out[] = [
			'id'     => $rv->ID,
			'date'   => get_post_time( 'c', true, $rv ),
			'who'    => get_the_author_meta( 'display_name', $rv->post_author ) ?: 'Someone',
			'pages'  => $n,
			'layout' => $lay ?: (object) [],
			't'      => $t,
			'steps'  => $steps,
		];
	}
	return array_slice( array_reverse( $out ), 0, 40 );
}
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/guide-history/(?P<id>\d+)',
			[
				'methods'             => 'GET',
				'callback'            => 'ci_gl_history',
				'permission_callback' => fn( $r ) => current_user_can( 'manage_options' ) && current_user_can( 'edit_post', (int) $r['id'] ),
			]
		);
	}
);

/* ---------- Settings › Guides ---------- */
function ci_guide_settings_form() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$m = ci_gl_mode();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="max-width:760px">';
	wp_nonce_field( 'ci_guide_layouts' );
	echo '<input type="hidden" name="action" value="ci_guide_layouts"><h2>Portfolio guide layouts</h2>';
	echo '<p>The portfolio guide’s example pages are drawn from layout data, which Edit layouts on the Portfolio page changes. If something on those pages ever looks wrong, switch back to the original drawing while it’s fixed.</p><fieldset>';
	foreach ( [
		'layout'  => [ 'Layout data', 'Draw the example pages from their layouts (recommended).' ],
		'classic' => [ 'Classic', 'Draw them the way the theme did before 1.12.0. Saved layout changes are ignored, not lost.' ],
	] as $k => [ $l, $h ] ) {
		echo '<p><label><input type="radio" name="mode" value="' . esc_attr( $k ) . '"' . checked( $m, $k, false ) . '> <b>' . esc_html( $l ) . '</b> — ' . esc_html( $h ) . '</label></p>';
	}
	echo '</fieldset>';
	submit_button( 'Save' );
	echo '</form>';
}
add_action(
	'admin_post_ci_guide_layouts',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ci_guide_layouts' );
		update_option( CI_GL_OPT, sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) ) === 'classic' ? 'classic' : 'layout', false );
		wp_safe_redirect( add_query_arg( 'settings-updated', 1, wp_get_referer() ?: admin_url() ) );
		exit;
	}
);
