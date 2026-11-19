<?php
/**
 * Illinois Design Expo: the pure rules (which Expo is current, deadlines, places left, the status table, the form's
 * checks, who may register). They take facts and return answers, with no database or clock, and are checked in
 * dev/checks.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pick the current Expo: the soonest published Expo not yet over, else the latest one that ended.
 *
 * @param array $expos Rows with status, start_ts and end_ts.
 * @param int   $now   Unix timestamp.
 * @return array|null
 */
function cic_expo_pick_current( array $expos, int $now ): ?array {
	$next = null;
	$last = null;
	foreach ( $expos as $e ) {
		if ( ! in_array( $e['status'], array( 'published', 'past' ), true ) ) {
			continue;
		}
		if ( 'published' === $e['status'] && (int) $e['end_ts'] >= $now ) {
			if ( null === $next || (int) $e['start_ts'] < (int) $next['start_ts'] ) {
				$next = $e;
			}
		} elseif ( null === $last || (int) $e['end_ts'] > (int) $last['end_ts'] ) {
			$last = $e;
		}
	}
	return $next ?? $last;
}

/**
 * Default close of Table Registration: 23:59 local time, 21 days before the Expo's start date.
 *
 * @param int          $start_ts Expo start.
 * @param DateTimeZone $tz       Display zone.
 * @return int
 */
function cic_expo_reg_close_default( int $start_ts, DateTimeZone $tz ): int {
	$d = new DateTime( '@' . $start_ts );
	$d->setTimezone( $tz );
	$d->modify( '-21 days' );
	$d->setTime( 23, 59, 0 );
	return $d->getTimestamp();
}

/**
 * Places left in a Sponsorship Package; null when it has no limit.
 *
 * @param array $pkg   Package row with qty (0 = no limit).
 * @param int   $taken Registrations that count toward the limit.
 * @return int|null
 */
function cic_expo_pkg_left( array $pkg, int $taken ): ?int {
	$qty = (int) ( $pkg['qty'] ?? 0 );
	return 0 === $qty ? null : max( 0, $qty - $taken );
}

/**
 * Next status of a Table Registration for an action, or null when the move isn't allowed.
 *
 * @param string $status Current status.
 * @param string $action Action name.
 * @param bool   $staff  True when staff acts, false for the partner.
 * @return string|null
 */
function cic_expo_reg_next( string $status, string $action, bool $staff ): ?string {
	$map = array(
		'pending|confirm|1'               => 'confirmed',
		'pending|decline|1'               => 'declined',
		'pending|withdraw|0'              => 'withdrawn',
		'confirmed|withdraw|0'            => 'withdraw_req',
		'withdraw_req|approve_withdraw|1' => 'withdrawn',
		'withdraw_req|refuse_withdraw|1'  => 'confirmed',
		'declined|reopen|1'               => 'pending',
		'withdrawn|reopen|1'              => 'pending',
	);
	return $map[ $status . '|' . $action . '|' . ( $staff ? 1 : 0 ) ] ?? null;
}

/**
 * Whether a Table Registration in this status uses up a place in its package.
 *
 * @param string $status Registration status.
 * @return bool
 */
function cic_expo_counts_toward_limit( string $status ): bool {
	return in_array( $status, array( 'pending', 'confirmed', 'withdraw_req' ), true );
}

/**
 * Clean and check a Table Registration form.
 *
 * @param array      $in     Raw input.
 * @param array      $pkgs   Packages by id (id, qty, active).
 * @param array      $taken  Counted registrations by package id.
 * @param array|null $was    The saved registration being edited, if any (its package_id and status: only a pending
 *                           one may change its package).
 * @return array [ clean, errors ]
 */
function cic_expo_reg_clean( array $in, array $pkgs, array $taken, ?array $was ): array {
	$clean  = array();
	$errors = array();

	$pid    = (int) ( $in['package_id'] ?? 0 );
	$locked = $was && 'pending' !== (string) ( $was['status'] ?? 'pending' );
	if ( $locked && 0 === $pid ) { // no package sent for a confirmed one (its package may be inactive now): it stays as it is
		$pid = (int) ( $was['package_id'] ?? 0 );
	}
	$pkg                 = $pkgs[ $pid ] ?? null;
	$clean['package_id'] = $pid;
	$same                = $was && (int) ( $was['package_id'] ?? 0 ) === $pid;
	if ( $locked && ! $same ) {
		// once staff have confirmed it (and maybe invoiced it), the package is staff's to change
		$errors['package_id'] = 'To change your package, contact us.';
	} elseif ( ! $pkg || ( empty( $pkg['active'] ) && ! $same ) ) {
		$errors['package_id'] = 'Choose a Sponsorship Package.';
	} elseif ( ! $same ) {
		$qty = (int) ( $pkg['qty'] ?? 0 );
		if ( $qty > 0 && (int) ( $taken[ $pid ] ?? 0 ) >= $qty ) {
			$errors['package_id'] = 'That package is sold out.';
		}
	}

	$looking          = trim( wp_strip_all_tags( (string) ( $in['looking'] ?? '' ) ) );
	$clean['looking'] = $looking;
	$len              = mb_strlen( $looking );
	if ( $len < 1 || $len > 400 ) {
		$errors['looking'] = 'Say what you are looking for, in 400 characters or fewer.';
	}

	$disc                 = is_array( $in['disciplines'] ?? null ) ? $in['disciplines'] : array();
	$clean['disciplines'] = array_values( array_intersect( array_keys( CIC_MAJORS ), array_map( 'strval', array_filter( $disc, 'is_scalar' ) ) ) );

	$site = trim( is_scalar( $in['website'] ?? null ) ? (string) $in['website'] : '' );
	if ( preg_match( '#^(?:www\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)+(?:[:/?\#]|$)#i', $site ) ) { // "acme.com": a host with no scheme
		$site = 'https://' . $site;
	}
	$site = esc_url_raw( $site );
	if ( ! preg_match( '#^https?://#i', $site ) ) {
		$site = '';
	}
	$clean['website'] = $site;

	$reps = array();
	$seen = array();
	foreach ( is_array( $in['reps'] ?? null ) ? $in['reps'] : array() as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		$name  = is_scalar( $r['name'] ?? null ) ? trim( wp_strip_all_tags( (string) $r['name'] ) ) : '';
		$email = is_scalar( $r['email'] ?? null ) ? trim( (string) $r['email'] ) : '';
		$key   = strtolower( $email );
		if ( '' === $name && '' === $email ) {
			continue;
		}
		if ( mb_strlen( $name ) < 1 || mb_strlen( $name ) > 190 || ! is_email( $email ) ) {
			$errors['reps'] = 'Each Representative needs a name and a valid email.';
			continue;
		}
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$reps[]       = array(
			'name'  => $name,
			'email' => $email,
		);
	}
	if ( ! $reps && ! isset( $errors['reps'] ) ) {
		$errors['reps'] = 'Add at least one Representative.';
	} elseif ( count( $reps ) > 6 ) {
		$errors['reps'] = 'Add no more than 6 Representatives.';
	}
	$clean['reps'] = $reps;

	return array( $clean, $errors );
}

/**
 * Whether this person may register a table now; '' when allowed, else why not.
 *
 * @param string $kind          Account kind ('' when signed out).
 * @param string $status        Account status.
 * @param bool   $alum_employer True when an alumnus is flagged as an employer.
 * @param int    $org_id        Organization id (0 = none).
 * @param int    $now           Unix timestamp.
 * @param int    $close         Registration close timestamp.
 * @return string
 */
function cic_expo_can_register( string $kind, string $status, bool $alum_employer, int $org_id, int $now, int $close ): string {
	if ( '' === $kind ) {
		return 'signin';
	}
	// someone who can never be a partner (a student, faculty, an alum without employer status) is told so whatever
	// their account's status, so a pending account is never promised a table it can't register
	if ( ! in_array( $kind, array( 'employer', 'community' ), true ) && ! ( 'alumni' === $kind && $alum_employer ) ) {
		return 'not_partner';
	}
	if ( 'approved' !== $status ) {
		return 'inactive';
	}
	if ( 0 === $org_id ) {
		return 'no_org';
	}
	return $now > $close ? 'closed' : '';
}

/**
 * Whether this person may sign up to attend an Expo now; '' when allowed, else why not. An Expo Attendee is an approved
 * student, faculty member or alumnus/alumna.
 *
 * @param string $kind   Account kind ('' when signed out; a pending account's asked-for kind from cic_expo_kind()).
 * @param string $status Account status.
 * @return string '', 'signin', 'inactive' or 'not_attendee'.
 */
function cic_expo_attend_kind( string $kind, string $status ): string {
	if ( '' === $kind ) {
		return 'signin';
	}
	if ( ! in_array( $kind, array( 'student', 'faculty', 'alumni' ), true ) ) {
		return 'not_attendee';
	}
	return 'approved' === $status ? '' : 'inactive';
}

/**
 * Default close of Expo sign-up: 23:59 local time on the day before the Expo's start date.
 *
 * @param int          $start_ts Expo start.
 * @param DateTimeZone $tz       Display zone.
 * @return int
 */
function cic_expo_signup_close_default( int $start_ts, DateTimeZone $tz ): int {
	$d = new DateTime( '@' . $start_ts );
	$d->setTimezone( $tz );
	$d->modify( '-1 day' );
	$d->setTime( 23, 59, 0 );
	return $d->getTimestamp();
}

/**
 * Whether attending students are no longer shown (to anyone but staff): 30 days after the Expo ends.
 *
 * @param int $end_ts The Expo's end.
 * @param int $now    The time now.
 * @return bool
 */
function cic_expo_students_over( int $end_ts, int $now ): bool {
	return $now > $end_ts + 30 * DAY_IN_SECONDS;
}

/**
 * Next status of an Expo Attendee for an action, or null when the move isn't allowed.
 *
 * @param string|null $status Current status (null when never signed up).
 * @param string      $action 'attend' or 'cancel'.
 * @return string|null
 */
function cic_expo_attend_next( ?string $status, string $action ): ?string {
	if ( 'attend' === $action && ( null === $status || 'cancelled' === $status ) ) {
		return 'attending';
	}
	if ( 'cancel' === $action && 'attending' === $status ) {
		return 'cancelled';
	}
	return null;
}

/**
 * What GET /expo/me says about signing up to attend: '' when the person may sign up now or is attending already, else
 * why not, in the order cic_expo_attend() checks.
 *
 * @param string $kind_why  cic_expo_attend_kind()'s answer.
 * @param bool   $attending Whether they're attending.
 * @param bool   $open      Whether the Expo is published and its day hasn't ended.
 * @param int    $now       Unix timestamp.
 * @param int    $close     When sign-up closes.
 * @return string '', a cic_expo_attend_kind() code, 'over' or 'closed'.
 */
function cic_expo_attend_why( string $kind_why, bool $attending, bool $open, int $now, int $close ): string {
	if ( $attending ) {
		return '';
	}
	if ( '' !== $kind_why ) {
		return $kind_why;
	}
	if ( ! $open ) {
		return 'over';
	}
	return $now > $close ? 'closed' : '';
}

/**
 * What a person is told when they can't sign up or cancel: one short sentence for each refusal code (without the
 * cic_expo_ prefix).
 */
function cic_expo_attend_message( string $code ): string {
	return array(
		'signin'        => 'Sign in to sign up.',
		'inactive'      => 'Your account is waiting for approval.',
		'not_attendee'  => 'The Expo sign-up is for students, faculty and alumni.',
		'closed'        => 'Sign-up has closed. Contact us and we’ll add you.',
		'over'          => 'This Expo is over.',
		'already'       => 'You’re already signed up.',
		'not_attending' => 'You’re not signed up.',
	)[ $code ] ?? 'That didn’t work. Please try again.';
}

/**
 * Whether a Group block's "Show to" setting (the ciShowTo block option) shows it to this viewer. Page tailoring, not
 * access control: the theme's site.js mirrors this rule exactly (ciShowMatch()) and reveals or hides the group. A
 * pending (not approved) account matches only everyone; staff see every group.
 *
 * @param string $show   '', 'signed-out', 'students', 'faculty', 'alumni', 'partners', 'exhibitors' or 'attendees'.
 * @param array  $viewer [ 'signed_in', 'kind', 'approved', 'alum_employer', 'exhibitor', 'attending' ]: exhibitor is
 *                       cic_expo_is_exhibitor() (an approved partner whose organization's Table Registration is
 *                       confirmed; GET /expo/me's exhibitor); attending is an Expo Attendee.
 * @return bool
 */
function cic_expo_show_match( string $show, array $viewer ): bool {
	$in   = ! empty( $viewer['signed_in'] );
	$kind = (string) ( $viewer['kind'] ?? '' );
	if ( '' === $show || ( $in && 'admin' === $kind ) ) {
		return true;
	}
	if ( 'signed-out' === $show ) {
		return ! $in;
	}
	if ( ! $in || empty( $viewer['approved'] ) ) {
		return false;
	}
	switch ( $show ) {
		case 'students':
			return 'student' === $kind;
		case 'faculty':
			return 'faculty' === $kind;
		case 'alumni':
			return 'alumni' === $kind;
		case 'partners':
			return in_array( $kind, array( 'employer', 'community' ), true ) || ( 'alumni' === $kind && ! empty( $viewer['alum_employer'] ) );
		case 'exhibitors':
			return ! empty( $viewer['exhibitor'] );
		case 'attendees':
			return ! empty( $viewer['attending'] );
	}
	return false;
}
