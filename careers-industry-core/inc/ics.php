<?php
/**
 * iCalendar reader with recurrence expansion, used by the advising scheduler to read a published
 * Outlook calendar. Handles Windows time zone names, all-day events, RRULE (DAILY/WEEKLY/MONTHLY/YEARLY,
 * INTERVAL, COUNT, UNTIL, BYDAY, BYMONTHDAY; a rule with any other part is reported by cic_ics_unsupported()), EXDATE, RECURRENCE-ID overrides and Outlook busy status.
 * Pure PHP with no WordPress calls, so it can be tested on its own.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( 'CIC_TESTING' ) ) {
	exit;
}

/** Windows (Outlook/Exchange) time zone names → IANA. */
function cic_ics_tzmap() {
	return [
		'Central Standard Time'          => 'America/Chicago',
		'Central America Standard Time'  => 'America/Guatemala',
		'Central Standard Time (Mexico)' => 'America/Mexico_City',
		'Canada Central Standard Time'   => 'America/Regina',
		'Eastern Standard Time'          => 'America/New_York',
		'US Eastern Standard Time'       => 'America/Indianapolis',
		'Mountain Standard Time'         => 'America/Denver',
		'US Mountain Standard Time'      => 'America/Phoenix',
		'Pacific Standard Time'          => 'America/Los_Angeles',
		'Alaskan Standard Time'          => 'America/Anchorage',
		'Hawaiian Standard Time'         => 'Pacific/Honolulu',
		'Atlantic Standard Time'         => 'America/Halifax',
		'Newfoundland Standard Time'     => 'America/St_Johns',
		'UTC'                            => 'UTC',
		'Coordinated Universal Time'     => 'UTC',
		'GMT Standard Time'              => 'Europe/London',
		'Greenwich Standard Time'        => 'Atlantic/Reykjavik',
		'W. Europe Standard Time'        => 'Europe/Berlin',
		'Romance Standard Time'          => 'Europe/Paris',
		'Central Europe Standard Time'   => 'Europe/Budapest',
		'Central European Standard Time' => 'Europe/Warsaw',
		'E. Europe Standard Time'        => 'Europe/Chisinau',
		'FLE Standard Time'              => 'Europe/Kiev',
		'GTB Standard Time'              => 'Europe/Bucharest',
		'Russian Standard Time'          => 'Europe/Moscow',
		'Israel Standard Time'           => 'Asia/Jerusalem',
		'Arabian Standard Time'          => 'Asia/Dubai',
		'India Standard Time'            => 'Asia/Kolkata',
		'SE Asia Standard Time'          => 'Asia/Bangkok',
		'China Standard Time'            => 'Asia/Shanghai',
		'Singapore Standard Time'        => 'Asia/Singapore',
		'Taipei Standard Time'           => 'Asia/Taipei',
		'Tokyo Standard Time'            => 'Asia/Tokyo',
		'Korea Standard Time'            => 'Asia/Seoul',
		'AUS Eastern Standard Time'      => 'Australia/Sydney',
		'New Zealand Standard Time'      => 'Pacific/Auckland',
		'E. South America Standard Time' => 'America/Sao_Paulo',
		'SA Pacific Standard Time'       => 'America/Bogota',
		'CST'                            => 'America/Chicago',
		'CDT'                            => 'America/Chicago',
		'US/Central'                     => 'America/Chicago',
	] + [
		// a display-style name some calendar programs write (quoted: it holds a colon)
		'(UTC-06:00) Central Time (US & Canada)' => 'America/Chicago',
	];
}

function cic_ics_tz( $name, DateTimeZone $fallback ) {
	$name = trim( (string) $name, '"' );
	if ( $name === '' ) {
		return $fallback;
	}
	$map = cic_ics_tzmap();
	try {
		return new DateTimeZone( $map[ $name ] ?? $name );
	} catch ( Exception $e ) {
		return $fallback; }
}

/** Parse a DATE or DATE-TIME value. Returns [DateTimeImmutable, allday]. */
function cic_ics_dt( $val, $params, DateTimeZone $default ) {
	$val = trim( $val );
	$tz  = $default;
	if ( preg_match( '/TZID=("[^"]+"|[^;:]+)/', $params, $m ) ) {
		$tz = cic_ics_tz( $m[1], $default );
	}
	$allday = ( stripos( $params, 'VALUE=DATE' ) !== false && stripos( $params, 'VALUE=DATE-TIME' ) === false ) || preg_match( '/^\d{8}$/', $val );
	if ( $allday ) {
		$d = DateTimeImmutable::createFromFormat( '!Ymd', substr( $val, 0, 8 ), $default );
		return [ $d ?: null, true ];
	}
	if ( preg_match( '/^(\d{8}T\d{4})(Z?)$/', $val, $mm ) ) {
		$val = $mm[1] . '00' . $mm[2];
	}
	if ( substr( $val, -1 ) === 'Z' ) {
		$d = DateTimeImmutable::createFromFormat( 'Ymd\THis\Z', $val, new DateTimeZone( 'UTC' ) );
	} else {
		$d = DateTimeImmutable::createFromFormat( 'Ymd\THis', substr( $val, 0, 15 ), $tz );
	}
	return [ $d ?: null, false ];
}

/**
 * Parse VEVENTs. Each: uid, start/end (DateTimeImmutable), allday, rrule (array), exdates (int[]),
 * rid (int|null, RECURRENCE-ID), busy (BUSY|FREE|TENTATIVE|OOF|WORKINGELSEWHERE), cancelled, summary.
 */
function cic_ics_parse( $raw, $tzname = 'America/Chicago' ) {
	$default = cic_ics_tz( $tzname, new DateTimeZone( 'America/Chicago' ) );
	$raw     = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $raw );
	$raw     = str_replace( "\r\n", "\n", $raw );
	$raw     = preg_replace( "/\n[ \t]/", '', $raw ); // unfold
	$out     = [];
	if ( ! preg_match_all( '/BEGIN:VEVENT\n(.*?)END:VEVENT/s', $raw, $blocks ) ) {
		return $out;
	}
	foreach ( $blocks[1] as $chunk ) {
		$e = [
			'uid'       => '',
			'summary'   => '',
			'start'     => null,
			'end'       => null,
			'allday'    => false,
			'rrule'     => null,
			'exdates'   => [],
			'rid'       => null,
			'busy'      => '',
			'transp'    => '',
			'cancelled' => false,
		];
		foreach ( explode( "\n", $chunk ) as $line ) {
			// a quoted parameter value may hold a colon (TZID="(UTC-06:00) Central Time (US & Canada)"): the value starts after the first colon outside quotes
			if ( ! preg_match( '/^([A-Z0-9-]+)((?:;(?:[^:"]|"[^"]*")*)?):(.*)$/', rtrim( $line ), $m ) ) {
				continue;
			}
			[ , $k, $p, $v ] = $m;
			switch ( $k ) {
				case 'UID':
					$e['uid'] = trim( $v );
					break;
				case 'SUMMARY':
					$e['summary'] = trim( $v );
					break;
				case 'DTSTART':
					[ $e['start'], $e['allday'] ] = cic_ics_dt( $v, $p, $default );
					break;
				case 'DTEND':
					[ $e['end'] ] = cic_ics_dt( $v, $p, $default );
					break;
				case 'DURATION':
					$e['_dur'] = trim( $v );
					break;
				case 'RRULE':
					$r = [];
					foreach ( explode( ';', trim( $v ) ) as $kv ) {
						$x = explode( '=', $kv, 2 );
						if ( count( $x ) === 2 ) {
							$r[ strtoupper( $x[0] ) ] = $x[1];
						}
					}
					$r['_params'] = $p;
					$e['rrule']   = $r;
					break;
				case 'EXDATE':
					foreach ( explode( ',', $v ) as $x ) {
						[ $d ] = cic_ics_dt( $x, $p, $default );
						if ( $d ) {
							$e['exdates'][] = $d->getTimestamp();
						}
					}
					break;
				case 'RECURRENCE-ID':
					[ $d ]    = cic_ics_dt( $v, $p, $default );
					$e['rid'] = $d ? $d->getTimestamp() : null;
					break;
				case 'X-MICROSOFT-CDO-BUSYSTATUS':
					$e['busy'] = strtoupper( trim( $v ) );
					break;
				case 'TRANSP':
					$e['transp'] = strtoupper( trim( $v ) );
					break;
				case 'STATUS':
					if ( strtoupper( trim( $v ) ) === 'CANCELLED' ) {
						$e['cancelled'] = true;
					} break;
			}
		}
		if ( ! $e['start'] ) {
			continue;
		}
		if ( ! $e['end'] ) {
			if ( ! empty( $e['_dur'] ) ) {
				try {
					$e['end'] = $e['start']->add( new DateInterval( ltrim( $e['_dur'], '+' ) ) );
				} catch ( Exception $ex ) {
					$e['end'] = null; }
			}
			if ( ! $e['end'] ) {
				$e['end'] = $e['allday'] ? $e['start']->modify( '+1 day' ) : $e['start'];
			}
		}
		if ( $e['busy'] === '' ) {
			$e['busy'] = $e['transp'] === 'TRANSPARENT' ? 'FREE' : 'BUSY';
		}
		unset( $e['_dur'] );
		$out[] = $e;
	}
	return $out;
}

/** Day-of-week codes → ISO-8601 numbers (MO=1 … SU=7). */
function cic_ics_wd( $code ) {
	return [
		'MO' => 1,
		'TU' => 2,
		'WE' => 3,
		'TH' => 4,
		'FR' => 5,
		'SA' => 6,
		'SU' => 7,
	][ strtoupper( $code ) ] ?? null;
}

/**
 * Expand events into concrete occurrences overlapping [$from, $to) (Unix timestamps).
 * Returns list of [ 'start' => ts, 'end' => ts, 'busy' => status, 'allday' => bool, 'uid' => string ] sorted by start.
 */
function cic_ics_expand( array $events, $from, $to ) {
	// Overrides (RECURRENCE-ID) replace the generated instance with the same original start.
	$overridden = [];
	foreach ( $events as $e ) {
		if ( $e['rid'] !== null ) {
			$overridden[ $e['uid'] ][ $e['rid'] ] = true;
		}
	}

	$occ = [];
	foreach ( $events as $e ) {
		if ( $e['cancelled'] ) {
			continue;
		}
		$dur = $e['end']->getTimestamp() - $e['start']->getTimestamp();
		if ( $e['rid'] !== null || empty( $e['rrule'] ) ) {
			$s = $e['start']->getTimestamp();
			if ( $s < $to && $s + max( $dur, 1 ) > $from ) {
				$occ[] = [
					'start'  => $s,
					'end'    => $s + $dur,
					'busy'   => $e['busy'],
					'allday' => $e['allday'],
					'uid'    => $e['uid'],
				];
			}
			continue;
		}
		foreach ( cic_ics_rrule_starts( $e, $from - max( $dur, 0 ), $to ) as $s ) {
			if ( in_array( $s, $e['exdates'], true ) ) {
				continue;
			}
			if ( isset( $overridden[ $e['uid'] ][ $s ] ) ) {
				continue;
			}
			$occ[] = [
				'start'  => $s,
				'end'    => $s + $dur,
				'busy'   => $e['busy'],
				'allday' => $e['allday'],
				'uid'    => $e['uid'],
			];
		}
	}
	usort( $occ, fn( $a, $b ) => $a['start'] <=> $b['start'] );
	return $occ;
}

/**
 * The part of a recurring event's RRULE that cic_ics_rrule_starts() doesn't follow, or '' when it follows all of it.
 * Such an event would be put on the wrong days (and its real busy time offered as open), so the feed reports it instead.
 */
function cic_ics_rrule_unsupported( array $e ) {
	$r    = (array) $e['rrule'];
	$freq = strtoupper( $r['FREQ'] ?? '' );
	if ( ! in_array( $freq, [ 'DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY' ], true ) ) {
		return 'FREQ=' . ( $r['FREQ'] ?? '' );
	}
	foreach ( [ 'BYSETPOS', 'BYYEARDAY', 'BYWEEKNO', 'BYHOUR', 'BYMINUTE', 'BYSECOND' ] as $k ) {
		if ( isset( $r[ $k ] ) ) {
			return $k . '=' . $r[ $k ];
		}
	}
	$days = [];
	foreach ( isset( $r['BYDAY'] ) ? explode( ',', $r['BYDAY'] ) : [] as $bd ) {
		if ( ! preg_match( '/^([+-]?\d{1,2})?(MO|TU|WE|TH|FR|SA|SU)$/i', trim( $bd ), $m ) ) {
			return 'BYDAY=' . $r['BYDAY'];
		}
		$days[ strtoupper( $m[2] ) ] = true;
	}
	$start = $e['start'];
	// a yearly rule repeats on DTSTART's date, so its BYMONTH and BYMONTHDAY are only followed when they are that date
	if ( 'YEARLY' === $freq ) {
		if ( isset( $r['BYDAY'] ) ) {
			return 'BYDAY=' . $r['BYDAY'];
		}
		// one value, and that one the start's: a list (BYMONTH=11,12) has other dates the reader would not place
		if ( isset( $r['BYMONTH'] ) && ( ! preg_match( '/^\d{1,2}$/', trim( $r['BYMONTH'] ) ) || (int) $r['BYMONTH'] !== (int) $start->format( 'n' ) ) ) {
			return 'BYMONTH=' . $r['BYMONTH'];
		}
		if ( isset( $r['BYMONTHDAY'] ) && ( ! preg_match( '/^\d{1,2}$/', trim( $r['BYMONTHDAY'] ) ) || (int) $r['BYMONTHDAY'] !== (int) $start->format( 'j' ) ) ) {
			return 'BYMONTHDAY=' . $r['BYMONTHDAY'];
		}
		return '';
	}
	if ( isset( $r['BYMONTH'] ) ) {
		return 'BYMONTH=' . $r['BYMONTH'];
	}
	if ( 'DAILY' === $freq && isset( $r['BYDAY'] ) ) {
		return 'BYDAY=' . $r['BYDAY'];
	}
	if ( isset( $r['BYMONTHDAY'] ) && ( 'MONTHLY' !== $freq || isset( $r['BYDAY'] ) ) ) {
		return 'BYMONTHDAY=' . $r['BYMONTHDAY'];
	}
	// Weeks are counted from Monday. With another week start (WKST) and every 2nd or later week, the grouping differs
	// only when the days (with DTSTART's) fall on both sides of it: a WKST week holds the days from WKST to Sunday of one
	// Monday week and those before WKST of the next (WKST=SU: Sunday with any other day). Otherwise every day is placed right.
	$wkst = cic_ics_wd( (string) ( $r['WKST'] ?? 'MO' ) );
	if ( 'WEEKLY' === $freq && (int) ( $r['INTERVAL'] ?? 1 ) > 1 && $wkst && $wkst > 1 ) {
		$nums = array_merge( array_map( 'cic_ics_wd', array_keys( $days ) ), [ (int) $start->format( 'N' ) ] );
		if ( min( $nums ) < $wkst && max( $nums ) >= $wkst ) {
			return 'WKST=' . $r['WKST'];
		}
	}
	return '';
}

/**
 * Recurring events that could block time from $from on and whose rule isn't followed (see cic_ics_rrule_unsupported()),
 * as "summary: rule part". Free and cancelled events block nothing, and a series that ended before $from doesn't matter.
 */
function cic_ics_unsupported( array $events, $from ) {
	$out = [];
	foreach ( $events as $e ) {
		if ( empty( $e['rrule'] ) || null !== $e['rid'] || $e['cancelled'] || 'FREE' === $e['busy'] ) {
			continue;
		}
		if ( ! empty( $e['rrule']['UNTIL'] ) ) {
			[ $u ] = cic_ics_dt( $e['rrule']['UNTIL'], '', $e['start']->getTimezone() );
			if ( $u && $u->getTimestamp() < $from ) {
				continue;
			}
		}
		$why = cic_ics_rrule_unsupported( $e );
		if ( '' !== $why ) {
			$out[] = ( '' !== $e['summary'] ? $e['summary'] : $e['uid'] ) . ': ' . $why;
		}
	}
	return $out;
}

/** Generate occurrence start timestamps for a recurring event, from its DTSTART up to $to (only those >= $from are returned). */
function cic_ics_rrule_starts( array $e, $from, $to ) {
	$r     = $e['rrule'];
	$start = $e['start'];
	$tz    = $start->getTimezone();
	$freq  = strtoupper( $r['FREQ'] ?? '' );
	$int   = max( 1, (int) ( $r['INTERVAL'] ?? 1 ) );
	$count = isset( $r['COUNT'] ) ? (int) $r['COUNT'] : 0;
	$until = null;
	if ( ! empty( $r['UNTIL'] ) ) {
		[ $u, $uall ] = cic_ics_dt( $r['UNTIL'], '', $tz );
		if ( $u ) {
			$until = $uall ? $u->setTime( 23, 59, 59 )->getTimestamp() : $u->getTimestamp();
		}
	}
	$byday = [];
	if ( ! empty( $r['BYDAY'] ) ) {
		foreach ( explode( ',', $r['BYDAY'] ) as $bd ) {
			if ( preg_match( '/^([+-]?\d{1,2})?(MO|TU|WE|TH|FR|SA|SU)$/i', trim( $bd ), $m ) ) {
				$byday[] = [ $m[1] === '' ? 0 : (int) $m[1], cic_ics_wd( $m[2] ) ];
			}
		}
	}
	$bymd = ! empty( $r['BYMONTHDAY'] ) ? array_map( 'intval', explode( ',', $r['BYMONTHDAY'] ) ) : [];
	$h    = (int) $start->format( 'G' );
	$i    = (int) $start->format( 'i' );
	$sec  = (int) $start->format( 's' );
	$out  = [];
	$n    = 0;
	$s0   = $start->getTimestamp();

	$emit = function ( DateTimeImmutable $d ) use ( &$out, &$n, $s0, $count, $until, $from, $to ) {
		$ts = $d->getTimestamp();
		if ( $ts < $s0 ) {
			return true;            // before DTSTART: ignore, keep going
		}
		if ( $until !== null && $ts > $until ) {
			return false;
		}
		if ( $count && $n >= $count ) {
			return false;
		}
		$n++;
		if ( $ts >= $to ) {
			return false;
		}
		if ( $ts >= $from ) {
			$out[] = $ts;
		}
		return true;
	};

	$guard = 0;
	switch ( $freq ) {
		case 'DAILY':
			for ( $d = $start; $guard++ < 20000; $d = $d->modify( '+' . $int . ' day' ) ) { // 20,000 days: a daily event begun 54 years ago
				if ( ! $emit( $d ) ) {
					break;
				}
			}
			break;
		case 'WEEKLY':
			$days = $byday ? array_unique( array_map( fn( $x ) => $x[1], $byday ) ) : [ (int) $start->format( 'N' ) ];
			sort( $days );
			$week = $start->modify( '-' . ( (int) $start->format( 'N' ) - 1 ) . ' day' )->setTime( $h, $i, $sec ); // Monday of DTSTART's week
			for ( ; $guard++ < 3000; $week = $week->modify( '+' . $int . ' week' ) ) {
				foreach ( $days as $wd ) {
					$d = $week->modify( '+' . ( $wd - 1 ) . ' day' )->setTime( $h, $i, $sec );
					if ( ! $emit( $d ) ) {
						break 2;
					}
				}
			}
			break;
		case 'MONTHLY':
			$month = $start->modify( 'first day of this month' )->setTime( $h, $i, $sec );
			for ( ; $guard++ < 1200; $month = $month->modify( 'first day of +' . $int . ' month' )->setTime( $h, $i, $sec ) ) {
				$cands = [];
				$dim   = (int) $month->format( 't' );
				if ( $bymd ) {
					foreach ( $bymd as $md ) {
						$day = $md > 0 ? $md : $dim + $md + 1;
						if ( $day >= 1 && $day <= $dim ) {
							$cands[] = $month->setDate( (int) $month->format( 'Y' ), (int) $month->format( 'n' ), $day );
						}
					}
				} elseif ( $byday ) {
					foreach ( $byday as [ $nth, $wd ] ) {
						$all = [];
						for ( $day = 1; $day <= $dim; $day++ ) {
							$c = $month->setDate( (int) $month->format( 'Y' ), (int) $month->format( 'n' ), $day );
							if ( (int) $c->format( 'N' ) === $wd ) {
								$all[] = $c;
							}
						}
						if ( $nth === 0 ) {
							$cands = array_merge( $cands, $all );
						} elseif ( $nth > 0 && isset( $all[ $nth - 1 ] ) ) {
							$cands[] = $all[ $nth - 1 ];
						} elseif ( $nth < 0 && isset( $all[ count( $all ) + $nth ] ) ) {
							$cands[] = $all[ count( $all ) + $nth ];
						}
					}
				} else {
					$day = (int) $start->format( 'j' );
					if ( $day <= $dim ) {
						$cands[] = $month->setDate( (int) $month->format( 'Y' ), (int) $month->format( 'n' ), $day );
					}
				}
				usort( $cands, fn( $a, $b ) => $a <=> $b );
				foreach ( $cands as $c ) {
					if ( ! $emit( $c ) ) {
						break 2;
					}
				}
			}
			break;
		case 'YEARLY':
			// each year from DTSTART's own date, not the year before's: 29 February is skipped in a year without one (RFC 5545), not moved to 1 March
			for ( $k = 0; $guard++ < 200; $k += $int ) {
				$d = $start->setDate( (int) $start->format( 'Y' ) + $k, (int) $start->format( 'n' ), (int) $start->format( 'j' ) );
				if ( $d->format( 'n-j' ) !== $start->format( 'n-j' ) ) {
					continue;
				}
				if ( ! $emit( $d ) ) {
					break;
				}
			}
			break;
		default:
			$emit( $start );
	}
	return $out;
}
