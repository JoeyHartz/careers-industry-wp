<?php
/**
 * Coming Soon mode: while it is on (Accounts › Settings › Coming soon, option cic_acct['soon']), only Approved accounts,
 * Administrators and Editors can use the site. Everyone else sees a coming-soon page with a link to sign in.
 *
 * This file holds the setting's reader, the rule for who is let in, and the rules for the addresses that carry a token
 * (which to strip before an address is passed on, and which link kind a request is).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** PURE. Whether Coming Soon mode is on in the account settings $opts (cic_acct_opts()). */
function cic_soon_is_on( array $opts ): bool {
	return ! empty( $opts['soon'] );
}

/** Whether Coming Soon mode is on. */
function cic_soon_on(): bool {
	return cic_soon_is_on( cic_acct_opts() );
}

/** PURE. Whether an account with status $status (cic_user_status()) is let in: Approved, or able to edit posts (Editors). */
function cic_soon_admits( string $status, bool $can_edit ): bool {
	return 'approved' === $status || $can_edit;
}

/**
 * Whether $user (a WP_User, a user id, or null/0 for no one) is let in while Coming Soon mode is on: an Approved account
 * (Administrators are always Approved) or one that can edit posts. No user is never let in.
 */
function cic_soon_lets_in( $user ): bool {
	if ( $user instanceof WP_User ) {
		$u = $user;
	} elseif ( is_numeric( $user ) && (int) $user > 0 ) {
		$u = get_userdata( (int) $user );
	} else {
		$u = null;
	}
	if ( ! $u ) {
		return false;
	}
	return cic_soon_admits( (string) cic_user_status( $u ), (bool) user_can( $u, 'edit_posts' ) );
}

/**
 * PURE. $url without its fragment and without any parameter that carries a token or a private link's identity (r, t,
 * survey, w, sig, rep, panel, optout, do, rs, rv, s, e, slot, ci_snapshot, and every name starting cic_), so the
 * address can be passed on through sign-in (S21). Every other parameter is kept as written. A parameter's name is read
 * as PHP reads it into $_GET (by parse_str: t[] is t, cic.x and cic[x are cic_x, a NUL ends it), so no spelling of a
 * token parameter survives.
 * $url comes back unchanged when it can't be parsed.
 */
function cic_soon_back( string $url ): string {
	$p = wp_parse_url( $url );
	if ( ! is_array( $p ) ) {
		return $url;
	}
	$out = '';
	if ( isset( $p['scheme'] ) ) {
		$out .= $p['scheme'] . ':';
	}
	if ( isset( $p['host'] ) ) {
		$out .= '//';
		if ( isset( $p['user'] ) ) {
			$out .= $p['user'] . ( isset( $p['pass'] ) ? ':' . $p['pass'] : '' ) . '@';
		}
		$out .= $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	}
	$out .= $p['path'] ?? '';
	$drop = [ 'r', 't', 'survey', 'w', 'sig', 'rep', 'panel', 'optout', 'do', 'rs', 'rv', 's', 'e', 'slot', 'ci_snapshot' ];
	$keep = [];
	foreach ( explode( '&', (string) ( $p['query'] ?? '' ) ) as $pair ) {
		if ( '' === $pair ) {
			continue;
		}
		parse_str( $pair, $one ); // the name PHP gives this pair in $_GET (t[], t%00, cic.x and cic[x all count)
		$name = (string) array_key_first( $one );
		if ( in_array( $name, $drop, true ) || 0 === strpos( $name, 'cic_' ) ) {
			continue;
		}
		$keep[] = $pair;
	}
	return $keep ? $out . '?' . implode( '&', $keep ) : $out;
}

/**
 * PURE. Whether the query $get ($_GET) is one of the links the emails build on the home page, each checked by its own
 * handler: cic_verify, cic_pemail, cic_empmail, cic_2fa_reset, cic_adv or cic_file with a value.
 */
function cic_soon_handler_link( array $get ): bool {
	foreach ( [ 'cic_verify', 'cic_pemail', 'cic_empmail', 'cic_2fa_reset', 'cic_adv', 'cic_file' ] as $k ) {
		if ( ! empty( $get[ $k ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * PURE. Which page-drawn private link the query $get ($_GET) is: 'reviewer' (r and t), 'rev-survey' (survey, w and t),
 * 'expo-survey' (survey and sig, no w), 'rep' (rep and t), 'panel' (panel, do and sig), 'optout' (optout and sig), or ''.
 * rev-survey is tested before reviewer, since both carry t.
 */
function cic_soon_link_kind( array $get ): string {
	$has = function ( array $keys ) use ( $get ): bool {
		foreach ( $keys as $k ) {
			if ( ! isset( $get[ $k ] ) ) {
				return false;
			}
		}
		return true;
	};
	if ( $has( [ 'survey', 'w', 't' ] ) ) {
		return 'rev-survey';
	}
	if ( $has( [ 'r', 't' ] ) ) {
		return 'reviewer';
	}
	if ( $has( [ 'survey', 'sig' ] ) && ! isset( $get['w'] ) ) {
		return 'expo-survey';
	}
	if ( $has( [ 'rep', 't' ] ) ) {
		return 'rep';
	}
	if ( $has( [ 'panel', 'do', 'sig' ] ) ) {
		return 'panel';
	}
	if ( $has( [ 'optout', 'sig' ] ) ) {
		return 'optout';
	}
	return '';
}

/** The Industry Relations email address on the coming-soon page: Advising's notify address, else the site's admin email. */
function cic_soon_ir_email(): string {
	if ( function_exists( 'cic_adv_opts' ) ) {
		$n = (string) ( cic_adv_opts()['notify'] ?? '' );
		if ( '' !== $n ) {
			return $n;
		}
	}
	return (string) get_option( 'admin_email' );
}
