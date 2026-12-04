<?php
// Reads PHP source on stdin, prints a JSON list of {name, kind, start, end}.
// Names are `function` or `Class::method`. Closures are not units.
$src    = stream_get_contents( STDIN );
$tokens = token_get_all( $src );
$n      = count( $tokens );

$out     = array();
$stack   = array(); // frames: type = class|anon|func|block.
$pending = null;    // function or class waiting for its opening brace.
$prev    = null;    // previous significant token id or char.
$line    = 1;

function next_sig( $tokens, $i, $n ) {
	for ( $j = $i + 1; $j < $n; $j++ ) {
		$t = $tokens[ $j ];
		if ( is_array( $t ) && in_array( $t[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
			continue;
		}
		return array( $j, $t );
	}
	return array( $n, null );
}

for ( $i = 0; $i < $n; $i++ ) {
	$t    = $tokens[ $i ];
	$text = is_array( $t ) ? $t[1] : $t;
	$id   = is_array( $t ) ? $t[0] : $t;
	if ( is_array( $t ) ) {
		$line = $t[2];
	}
	$tok_end_line = $line + substr_count( $text, "\n" );

	if ( is_array( $t ) && in_array( $id, array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
		$line = $tok_end_line;
		continue;
	}

	if ( T_FUNCTION === $id && T_USE !== $prev && T_DOUBLE_COLON !== $prev ) {
		list( $j, $nt ) = next_sig( $tokens, $i, $n );
		// PHP 8.1+ tokenizes the & of `function &name` as an array token, older PHP as the string '&'.
		if ( '&' === $nt || ( is_array( $nt ) && '&' === $nt[1] ) ) {
			list( $j, $nt ) = next_sig( $tokens, $j, $n );
		}
		if ( is_array( $nt ) && preg_match( '/^[A-Za-z_]\w*$/', $nt[1] ) ) {
			$cls = null;
			for ( $k = count( $stack ) - 1; $k >= 0; $k-- ) {
				if ( 'block' === $stack[ $k ]['type'] ) {
					continue;
				}
				if ( 'class' === $stack[ $k ]['type'] ) {
					$cls = $stack[ $k ]['name'];
				} elseif ( 'anon' === $stack[ $k ]['type'] ) {
					$cls = false;
				}
				break;
			}
			if ( false !== $cls ) {
				$pending = array(
					'type'  => 'func',
					'name'  => null === $cls ? $nt[1] : $cls . '::' . $nt[1],
					'kind'  => null === $cls ? 'function' : 'method',
					'start' => $line,
				);
			} else {
				$pending = array( 'type' => 'func', 'name' => null, 'start' => $line );
			}
		}
	} elseif ( in_array( $id, array( T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM ), true ) && T_DOUBLE_COLON !== $prev ) {
		list( , $nt ) = next_sig( $tokens, $i, $n );
		if ( is_array( $nt ) && T_STRING === $nt[0] && T_NEW !== $prev ) {
			$pending = array( 'type' => 'class', 'name' => $nt[1] );
		} else {
			$pending = array( 'type' => 'anon', 'name' => null );
		}
	} elseif ( '{' === $id || T_CURLY_OPEN === $id || T_DOLLAR_OPEN_CURLY_BRACES === $id ) {
		if ( null !== $pending && '{' === $id ) {
			$pending['bline'] = $line;
			$stack[]          = $pending;
			$pending          = null;
		} else {
			$stack[] = array( 'type' => 'block' );
		}
	} elseif ( '}' === $id ) {
		$frame = array_pop( $stack );
		if ( $frame && 'func' === $frame['type'] && null !== $frame['name'] ) {
			$out[] = array(
				'name'  => $frame['name'],
				'kind'  => $frame['kind'],
				'start' => $frame['start'],
				'end'   => $line,
			);
		}
	} elseif ( ';' === $id && null !== $pending && 'func' === $pending['type'] ) {
		if ( null !== $pending['name'] ) {
			$out[] = array(
				'name'  => $pending['name'],
				'kind'  => $pending['kind'],
				'start' => $pending['start'],
				'end'   => $line,
			);
		}
		$pending = null;
	}

	$prev = $id;
	$line = $tok_end_line;
}

usort(
	$out,
	function ( $a, $b ) {
		return $a['start'] <=> $b['start'];
	}
);
echo json_encode( $out );
