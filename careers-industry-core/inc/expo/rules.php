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
 * Pick the current Expo: the soonest published Expo not yet over, else the soonest cancelled one not yet over (R17: the
 * pages say it's cancelled instead of quietly showing last year's), else the latest published or past one that ended,
 * else the latest cancelled one. Drafts are never shown, nor is an Expo cancelled while it was a draft (only one with
 * settings.cancelled_from 'published' was ever on the pages).
 *
 * @param array $expos Rows with status, start_ts and end_ts.
 * @param int   $now   Unix timestamp.
 * @return array|null
 */
function cic_expo_pick_current( array $expos, int $now ): ?array {
	$next = [
		'published' => null,
		'cancelled' => null,
	];
	$last = [
		'past'      => null,
		'cancelled' => null,
	];
	foreach ( $expos as $e ) {
		$s = (string) $e['status'];
		if ( ! in_array( $s, array( 'published', 'past', 'cancelled' ), true ) ) {
			continue;
		}
		if ( 'cancelled' === $s && 'published' !== ( $e['settings']['cancelled_from'] ?? '' ) ) {
			continue;
		}
		if ( 'past' !== $s && (int) $e['end_ts'] >= $now ) {
			if ( null === $next[ $s ] || (int) $e['start_ts'] < (int) $next[ $s ]['start_ts'] ) {
				$next[ $s ] = $e;
			}
			continue;
		}
		$k = 'cancelled' === $s ? 'cancelled' : 'past'; // a published Expo whose day has ended counts as past
		if ( null === $last[ $k ] || (int) $e['end_ts'] > (int) $last[ $k ]['end_ts'] ) {
			$last[ $k ] = $e;
		}
	}
	return $next['published'] ?? $next['cancelled'] ?? $last['past'] ?? $last['cancelled'];
}

/**
 * How long the cached public data (cic_expo_front()) may be kept, in seconds: 10 minutes at most, and never past the
 * second after an Expo ends, when cic_expo_pick_current() may pick another and an ended Expo lists no Exhibitors. Every
 * change of what it shows clears it sooner (cic_expo_front_bust()); the 10 minutes bound what changes without one.
 *
 * @param array $expos Rows with end_ts.
 * @param int   $now   Unix timestamp.
 * @return int
 */
function cic_expo_front_ttl( array $expos, int $now ): int {
	$ttl = 10 * MINUTE_IN_SECONDS;
	foreach ( $expos as $e ) {
		if ( (int) $e['end_ts'] >= $now ) {
			$ttl = min( $ttl, (int) $e['end_ts'] + 1 - $now );
		}
	}
	return $ttl;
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
		$errors['package_id'] = 'To change your Sponsorship Package, contact Industry Relations.';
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
	if ( ! preg_match( '#^https?://#i', $site ) || ! preg_match( '/^[a-z0-9\x80-\xff-]+(?:\.[a-z0-9\x80-\xff-]+)+$/i', (string) wp_parse_url( $site, PHP_URL_HOST ) ) ) { // a host with a dot: WordPress makes "not a site" http://not%20a%20site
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
		if ( mb_strlen( $name ) < 1 || mb_strlen( $name ) > 190 || mb_strlen( $email ) > 190 || ! is_email( $email ) ) {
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
 * Whether attending students are no longer shown (to anyone but staff): 30 days after the Expo ends, or once it is
 * cancelled.
 *
 * @param int    $end_ts The Expo's end.
 * @param int    $now    The time now.
 * @param string $status The Expo's status ('' when not known).
 * @return bool
 */
function cic_expo_students_over( int $end_ts, int $now, string $status = '' ): bool {
	return 'cancelled' === $status || $now > $end_ts + 30 * DAY_IN_SECONDS;
}

/**
 * Whether a Representative's link still works for its Expo: until 7 days after the Expo ends, and never once the Expo is
 * cancelled.
 *
 * @param string $status The Expo's status.
 * @param int    $end_ts The Expo's end.
 * @param int    $now    The time now.
 * @return bool
 */
function cic_expo_rep_link_live( string $status, int $end_ts, int $now ): bool {
	return 'cancelled' !== $status && $now <= $end_ts + 7 * DAY_IN_SECONDS;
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
		'closed'        => 'Sign-up has closed. Contact Industry Relations to be added.',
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
 * @param string $show   '', 'signed-out', 'students', 'faculty', 'alumni', 'partners', 'exhibitors', 'attendees' or 'presenters'.
 * @param array  $viewer [ 'signed_in', 'kind', 'approved', 'alum_employer', 'exhibitor', 'attending', 'presenter' ]: exhibitor is
 *                       cic_expo_is_exhibitor() (an approved partner whose organization's Table Registration is
 *                       confirmed; GET /expo/me's exhibitor); attending is an Expo Attendee; presenter is a Presenter (GET /expo/me's presenter).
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
		case 'presenters':
			return ! empty( $viewer['presenter'] );
	}
	return false;
}

/** Whether two half-open time ranges overlap: ranges that only touch at an end don't. */
function cic_expo_overlaps( int $a_start, int $a_end, int $b_start, int $b_end ): bool {
	return $a_start < $b_end && $b_start < $a_end;
}

/**
 * The clashes in an Expo Schedule: two entries in the same Space at once, one person in two entries at once, and a
 * Workshop whose capacity is more than its Space holds. Each clash is listed once.
 *
 * @param array $entries         Rows with id, start_ts, end_ts, space_id, capacity and space_capacity.
 * @param array $people_by_entry Entry id => list of person keys ('u:<user id>' or 'e:<email>').
 * @return array List of [ type (space, person or capacity), a (entry id), b (entry id, or 0), who (person key, or '') ].
 */
function cic_expo_clashes( array $entries, array $people_by_entry ): array {
	$rows = array_values( array_filter( $entries, 'is_array' ) );
	usort(
		$rows,
		function ( $x, $y ) {
			return (int) ( $x['id'] ?? 0 ) <=> (int) ( $y['id'] ?? 0 );
		}
	);
	$out = array();
	$n   = count( $rows );
	for ( $i = 0; $i < $n; $i++ ) {
		$a   = $rows[ $i ];
		$aid = (int) ( $a['id'] ?? 0 );
		$cap = (int) ( $a['capacity'] ?? 0 );
		$sc  = (int) ( $a['space_capacity'] ?? 0 );
		if ( $cap > 0 && $sc > 0 && $cap > $sc ) {
			$out[] = array(
				'type' => 'capacity',
				'a'    => $aid,
				'b'    => 0,
				'who'  => '',
			);
		}
		for ( $j = $i + 1; $j < $n; $j++ ) {
			$b   = $rows[ $j ];
			$bid = (int) ( $b['id'] ?? 0 );
			if ( ! cic_expo_overlaps( (int) ( $a['start_ts'] ?? 0 ), (int) ( $a['end_ts'] ?? 0 ), (int) ( $b['start_ts'] ?? 0 ), (int) ( $b['end_ts'] ?? 0 ) ) ) {
				continue;
			}
			$space = (int) ( $a['space_id'] ?? 0 );
			if ( $space > 0 && $space === (int) ( $b['space_id'] ?? 0 ) ) {
				$out[] = array(
					'type' => 'space',
					'a'    => $aid,
					'b'    => $bid,
					'who'  => '',
				);
			}
			$pa = is_array( $people_by_entry[ $aid ] ?? null ) ? $people_by_entry[ $aid ] : array();
			$pb = is_array( $people_by_entry[ $bid ] ?? null ) ? $people_by_entry[ $bid ] : array();
			foreach ( array_unique( array_filter( $pa, 'is_scalar' ) ) as $key ) {
				if ( '' !== (string) $key && in_array( $key, array_filter( $pb, 'is_scalar' ), true ) ) {
					$out[] = array(
						'type' => 'person',
						'a'    => $aid,
						'b'    => $bid,
						'who'  => (string) $key,
					);
				}
			}
		}
	}
	return $out;
}

/** What a Workshop choice becomes: chosen (no places held), place (one is free) or waitlist. */
function cic_expo_place_decide( int $capacity, int $taken, int $waiting = 0 ): string {
	if ( $capacity <= 0 ) {
		return 'chosen';
	}
	return $taken < $capacity && $waiting <= 0 ? 'place' : 'waitlist'; // with anyone waiting, join the waitlist; promotion then gives the places in turn
}

/** The id of the waitlist row to promote: the earliest by created, then id; 0 when there is none. */
function cic_expo_promote_next( array $waitlist_rows ): int {
	$best = null;
	foreach ( $waitlist_rows as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		if ( null === $best || array( (string) ( $r['created'] ?? '' ), (int) ( $r['id'] ?? 0 ) ) < array( (string) ( $best['created'] ?? '' ), (int) ( $best['id'] ?? 0 ) ) ) {
			$best = $r;
		}
	}
	return $best ? (int) ( $best['id'] ?? 0 ) : 0;
}

/** A person's email as stored on a Program Item (cic_expo_people.email): trimmed, lowercased, at most 190 characters. */
function cic_expo_person_email( string $email ): string {
	return mb_substr( mb_strtolower( trim( $email ) ), 0, 190 );
}

/** What staff are told after saving a Workshop whose capacity is now below the places already held; '' otherwise. */
function cic_expo_capacity_note( int $capacity, int $held ): string {
	if ( $capacity <= 0 || $held <= $capacity ) {
		return '';
	}
	return $held . ' places are held, more than its capacity of ' . $capacity . '; nobody is bumped — new choosers join the waitlist.';
}

/** A waitlist row's place in the queue: 1 + the rows ahead of it (earlier by created, then id); 0 when it isn't there. */
function cic_expo_wait_position( array $waitlist_rows, int $id ): int {
	$me = null;
	foreach ( $waitlist_rows as $r ) {
		if ( is_array( $r ) && (int) ( $r['id'] ?? 0 ) === $id ) {
			$me = $r;
		}
	}
	if ( ! $me ) {
		return 0;
	}
	$key = array( (string) ( $me['created'] ?? '' ), $id );
	$n   = 1;
	foreach ( $waitlist_rows as $r ) {
		if ( is_array( $r ) && array( (string) ( $r['created'] ?? '' ), (int) ( $r['id'] ?? 0 ) ) < $key ) {
			++$n;
		}
	}
	return $n;
}

/**
 * The notes on one person's My Expo: an `overlaps` note for two of their own entries at once (items they chose or
 * present, the Review Event they review at), and a `review_overlap` note for anything at the same time as their own
 * Review Session. Fixed Entries never make a note (the career fair spans the day). Each pair is listed once.
 *
 * @param array $entries Rows with key, title, start, end (null when not set) and mine.
 * @return array[] type, a (key), b (key), text
 */
function cic_expo_my_notes( array $entries ): array {
	$own  = array( 'chosen', 'place', 'waitlist', 'presenting', 'reviewing', 'review_session' );
	$rows = array_values(
		array_filter(
			$entries,
			fn( $en ) => is_array( $en ) && in_array( $en['mine'] ?? '', $own, true ) && ! empty( $en['start'] ) && ! empty( $en['end'] )
		)
	);
	$out  = array();
	$n    = count( $rows );
	for ( $i = 0; $i < $n; $i++ ) {
		for ( $j = $i + 1; $j < $n; $j++ ) {
			$a = $rows[ $i ];
			$b = $rows[ $j ];
			if ( ! cic_expo_overlaps( (int) $a['start'], (int) $a['end'], (int) $b['start'], (int) $b['end'] ) ) {
				continue;
			}
			$review = 'review_session' === $a['mine'] || 'review_session' === $b['mine'];
			if ( 'review_session' === $a['mine'] ) {
				list( $a, $b ) = array( $b, $a ); // the other entry first: "<it> overlaps your portfolio review"
			}
			$out[] = array(
				'type' => $review ? 'review_overlap' : 'overlaps',
				'a'    => (string) $a['key'],
				'b'    => (string) $b['key'],
				'text' => $review ? $a['title'] . ' overlaps your portfolio review.' : $a['title'] . ' and ' . $b['title'] . ' overlap.',
			);
		}
	}
	return $out;
}

/**
 * The status table for a Program Pitch: where an action takes it, or null when the move isn't allowed.
 *
 * @param string $status submitted, changes, approved or declined.
 * @param string $action approve, decline, changes, resubmit or withdraw.
 * @param bool   $staff  Whether staff are acting (else the owner).
 */
function cic_expo_pitch_next( string $status, string $action, bool $staff ): ?string {
	if ( $staff ) {
		if ( in_array( $status, array( 'submitted', 'changes' ), true ) ) {
			$to = array(
				'approve' => 'approved',
				'decline' => 'declined',
				'changes' => 'changes',
			);
			if ( 'changes' === $status && 'changes' === $action ) {
				return null;
			}
			return $to[ $action ] ?? null;
		}
		return null;
	}
	if ( 'changes' === $status && 'resubmit' === $action ) {
		return 'submitted';
	}
	if ( in_array( $status, array( 'submitted', 'changes' ), true ) && 'withdraw' === $action ) {
		return 'declined';
	}
	return null;
}

/** The status table for an invitation to be a Panelist: where an action takes it, or null. */
function cic_expo_invite_next( string $status, string $action ): ?string {
	if ( 'invited' === $status && 'accept' === $action ) {
		return 'accepted';
	}
	if ( in_array( $status, array( 'invited', 'accepted' ), true ) && 'decline' === $action ) {
		return 'declined';
	}
	return null;
}

/**
 * Whether a viewer may see an Expo Schedule entry. Staff see all; otherwise the viewer must be taking part and in the
 * entry's audience (everyone, exhibitors, presenters or reviewers; staff never matches for anyone else).
 *
 * @param array $entry  Has audience.
 * @param array $viewer Booleans: staff, taking_part, exhibitor_member, presenter, reviewer.
 */
function cic_expo_entry_visible( array $entry, array $viewer ): bool {
	if ( ! empty( $viewer['staff'] ) ) {
		return true;
	}
	if ( empty( $viewer['taking_part'] ) ) {
		return false;
	}
	switch ( (string) ( $entry['audience'] ?? 'everyone' ) ) {
		case 'everyone':
			return true;
		case 'exhibitors':
			return ! empty( $viewer['exhibitor_member'] );
		case 'presenters':
			return ! empty( $viewer['presenter'] );
		case 'reviewers':
			return ! empty( $viewer['reviewer'] );
	}
	return false;
}

/** A time moved with the Expo's start: the same local time of day, shifted by the calendar days between the two start dates. */
function cic_expo_shift_ts( int $ts, int $old_start, int $new_start, DateTimeZone $tz ): int {
	$old  = new DateTime( '@' . $old_start );
	$new  = new DateTime( '@' . $new_start );
	$old  = new DateTime( $old->setTimezone( $tz )->format( 'Y-m-d' ) . ' 12:00', $tz );
	$new  = new DateTime( $new->setTimezone( $tz )->format( 'Y-m-d' ) . ' 12:00', $tz );
	$days = (int) round( ( $new->getTimestamp() - $old->getTimestamp() ) / 86400 );
	$d    = new DateTime( '@' . $ts );
	$d->setTimezone( $tz );
	$d->modify( ( $days >= 0 ? '+' : '' ) . $days . ' days' );
	return $d->getTimestamp();
}

/** The default close of Program Pitches: 23:59 local, 30 days before the Expo starts. */
function cic_expo_pitch_close_default( int $start_ts, DateTimeZone $tz ): int {
	$d = new DateTime( '@' . $start_ts );
	$d->setTimezone( $tz );
	$d->modify( '-30 days' )->setTime( 23, 59, 0 );
	return $d->getTimestamp();
}

/**
 * Check and clean a Program Pitch form.
 *
 * @param array $in format, title, descr, audience, length, copresenters (list of name and email), needs.
 * @return array [ clean values, errors keyed by field ].
 */
function cic_expo_pitch_clean( array $in ): array {
	$clean  = array();
	$errors = array();
	// control characters never belong in a pitch; a single-line field also loses its line breaks and tabs
	$text = function ( $k, bool $multi = false ) use ( $in ) {
		$v = is_scalar( $in[ $k ] ?? null ) ? trim( wp_strip_all_tags( (string) $in[ $k ] ) ) : '';
		$v = $multi ? $v : preg_replace( '/[\r\n\t]+/', ' ', $v );
		return trim( (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string) $v ) );
	};

	$clean['format'] = is_scalar( $in['format'] ?? null ) ? (string) $in['format'] : '';
	if ( ! in_array( $clean['format'], array( 'workshop', 'talk' ), true ) ) {
		$errors['format'] = 'Choose Workshop or Talk.';
	}
	$clean['title'] = $text( 'title' );
	if ( mb_strlen( $clean['title'] ) < 1 || mb_strlen( $clean['title'] ) > 190 ) {
		$errors['title'] = 'Give it a title, in 190 characters or fewer.';
	}
	$clean['descr'] = $text( 'descr', true );
	if ( mb_strlen( $clean['descr'] ) < 1 || mb_strlen( $clean['descr'] ) > 2000 ) {
		$errors['descr'] = 'Describe it, in 2000 characters or fewer.';
	}
	$clean['audience'] = $text( 'audience' );
	if ( mb_strlen( $clean['audience'] ) > 190 ) {
		$errors['audience'] = 'Say who it is for in 190 characters or fewer.';
	}
	$len             = $in['length'] ?? null; // a whole number, or the digits of one: "60abc" and 45.9 are not lengths
	$clean['length'] = is_int( $len ) || ( is_string( $len ) && ctype_digit( $len ) ) ? (int) $len : 0;
	if ( ! in_array( $clean['length'], array( 30, 45, 60, 90 ), true ) ) {
		$errors['length'] = 'Choose 30, 45, 60 or 90 minutes.';
	}

	$cps  = array();
	$seen = array();
	foreach ( is_array( $in['copresenters'] ?? null ) ? $in['copresenters'] : array() as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		$name  = is_scalar( $r['name'] ?? null ) ? trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/', '', wp_strip_all_tags( (string) $r['name'] ) ) ) : '';
		$email = is_scalar( $r['email'] ?? null ) ? trim( (string) $r['email'] ) : '';
		$key   = strtolower( $email );
		if ( '' === $name && '' === $email ) {
			continue;
		}
		if ( mb_strlen( $name ) < 1 || mb_strlen( $name ) > 190 || mb_strlen( $email ) > 190 || ! is_email( $email ) ) {
			$errors['copresenters'] = 'Each co-presenter needs a name and a valid email.';
			continue;
		}
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$cps[]        = array(
			'name'  => $name,
			'email' => $email,
		);
	}
	if ( count( $cps ) > 4 ) {
		$errors['copresenters'] = 'Add up to 4 co-presenters.';
	}
	$clean['copresenters'] = $cps;

	$clean['needs'] = $text( 'needs', true );
	if ( mb_strlen( $clean['needs'] ) > 1000 ) {
		$errors['needs'] = 'Keep what you need to 1000 characters or fewer.';
	}
	return array( $clean, $errors );
}

/* ---------- Phase 4: check-in, the Expo Survey, Return Invitations, the early window ---------- */

/** Who an Expo Survey is for, in this order. */
const CIC_EXPO_SURVEY_GROUPS = [ 'student', 'faculty', 'alumni', 'exhibitor', 'presenter' ];
/** The Expo Survey's question types (the Session Survey's). */
const CIC_EXPO_SURVEY_TYPES = [ 'rating', 'yesno', 'choice', 'short', 'long' ];

/** 00:00 local on the date of $ts, shifted by $days calendar days, at $hour o'clock. */
function cic_expo_local_at( int $ts, int $days, int $hour, DateTimeZone $tz ): int {
	$d = ( new DateTime( '@' . $ts ) )->setTimezone( $tz );
	$d->setTime( 0, 0, 0 );
	if ( $days ) {
		$d->modify( ( $days > 0 ? '+' : '' ) . $days . ' day' );
	}
	$d->setTime( $hour, 0, 0 );
	return $d->getTimestamp();
}

/** Check-in is open from 00:00 local on the Expo's date until the survey is sent (0 = not sent). */
function cic_expo_checkin_open( int $now, int $start_ts, int $survey_sent, DateTimeZone $tz ): bool {
	return $now >= cic_expo_local_at( $start_ts, 0, 0, $tz ) && ( 0 === $survey_sent || $now < $survey_sent );
}

/** The day-before reminder is due from 09:00 local the calendar day before the Expo's start, until it starts. */
function cic_expo_day_before_due( int $now, int $start_ts, DateTimeZone $tz ): bool {
	return $now >= cic_expo_local_at( $start_ts, -1, 9, $tz ) && $now < $start_ts;
}

/**
 * Whether moving the Expo from $was_start to $new_start clears its day-before milestone: the new date is a later
 * calendar day (local) and still to come, so the new date gets its own day-before email.
 */
function cic_expo_day_before_reset( int $was_start, int $new_start, int $now, DateTimeZone $tz ): bool {
	return $new_start > $now && cic_expo_local_at( $new_start, 0, 0, $tz ) > cic_expo_local_at( $was_start, 0, 0, $tz );
}

/** The Expo Survey is due from 09:00 local the day after the Expo ends, for 7 days (so an old Expo is never surveyed). */
function cic_expo_survey_due( int $now, int $end_ts, DateTimeZone $tz ): bool {
	$from = cic_expo_local_at( $end_ts, 1, 9, $tz );
	return $now >= $from && $now < $from + 7 * 86400;
}

/** The reminder is due 3 days after the survey was sent, while the survey still takes answers (never after it closes). */
function cic_expo_survey_remind_due( int $now, int $sent ): bool {
	return $sent > 0 && $now >= $sent + 3 * 86400 && cic_expo_survey_open( $now, $sent );
}

/** Survey links accept answers for 30 days after sending. */
function cic_expo_survey_open( int $now, int $sent ): bool {
	return $sent > 0 && $now < $sent + 30 * 86400;
}

/**
 * The survey groups one person is in (R5): attending and checked in gives their kind; a Representative of a table that
 * arrived is an exhibitor; a presenter only counts on top of one of those.
 *
 * @param array $p attendee_kind ('' when not attending), checked_in, rep, arrived, presenter.
 * @return string[] In CIC_EXPO_SURVEY_GROUPS order, or [] when they don't qualify.
 */
function cic_expo_survey_groups( array $p ): array {
	$out = [];
	if ( in_array( $p['attendee_kind'] ?? '', [ 'student', 'faculty', 'alumni' ], true ) && ! empty( $p['checked_in'] ) ) {
		$out[] = $p['attendee_kind'];
	}
	if ( ! empty( $p['rep'] ) && ! empty( $p['arrived'] ) ) {
		$out[] = 'exhibitor';
	}
	if ( $out && ! empty( $p['presenter'] ) ) {
		$out[] = 'presenter';
	}
	return array_values( array_intersect( CIC_EXPO_SURVEY_GROUPS, $out ) );
}

/**
 * Clean the Expo Survey's questions from an editor. Unknown types are dropped; a question with a problem is kept (so the
 * editor can show it) and the problem is listed.
 *
 * @return array [ $clean, $errors ]
 */
function cic_expo_survey_clean( array $new ): array {
	$errors = [];
	$clean  = [];
	$seen   = [];
	foreach ( $new as $q ) {
		if ( ! is_array( $q ) ) {
			continue;
		}
		$type = is_scalar( $q['type'] ?? null ) ? (string) $q['type'] : '';
		if ( ! in_array( $type, CIC_EXPO_SURVEY_TYPES, true ) ) {
			continue;
		}
		if ( count( $clean ) >= 40 ) {
			$errors[] = 'Keep the survey to 40 questions.';
			break;
		}
		$id = is_scalar( $q['id'] ?? null ) ? strtolower( (string) $q['id'] ) : '';
		while ( ! preg_match( '/^[a-z0-9_]{1,24}$/', $id ) || isset( $seen[ $id ] ) || 'item' === $id ) { // 'item' is a Program Item rating's q_id
			$id = 'q' . bin2hex( random_bytes( 3 ) );
		}
		$seen[ $id ] = true;
		$label       = is_scalar( $q['label'] ?? null ) ? trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $q['label'] ) ) ) : '';
		$groups      = array_values( array_intersect( CIC_EXPO_SURVEY_GROUPS, array_map( 'strval', array_filter( (array) ( $q['groups'] ?? [] ), 'is_scalar' ) ) ) );
		$options     = [];
		if ( 'choice' === $type ) {
			$raw = $q['options'] ?? [];
			$raw = is_array( $raw ) ? $raw : preg_split( '/\R/', (string) $raw );
			foreach ( $raw as $o ) {
				$o = is_scalar( $o ) ? trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $o ) ) ) : '';
				if ( '' !== $o ) {
					$options[] = $o;
				}
			}
		}
		$shown = '' !== $label ? '“' . ( mb_strlen( $label ) > 60 ? mb_substr( $label, 0, 60 ) . '…' : $label ) . '”' : 'A question';
		if ( '' === $label ) {
			$errors[] = 'Every question needs wording.';
		}
		if ( ! $groups ) {
			$errors[] = $shown . ' needs at least one group.';
		}
		if ( mb_strlen( $label ) > 255 ) {
			$errors[] = $shown . ' is longer than 255 characters.';
		}
		foreach ( $options as $o ) {
			if ( mb_strlen( $o ) > 100 ) {
				$errors[] = $shown . ' has a choice longer than 100 characters.';
				break;
			}
		}
		if ( 'choice' === $type && ( count( $options ) < 2 || count( $options ) > 10 ) ) {
			$errors[] = $shown . ' needs 2 to 10 choices, one on each line.';
		}
		$clean[] = [
			'id'       => $id,
			'groups'   => $groups,
			'type'     => $type,
			'label'    => $label,
			'options'  => $options,
			'required' => ! empty( $q['required'] ),
		];
	}
	return [ $clean, $errors ];
}

/** The questions that meet any of $groups, in order, each once. */
function cic_expo_survey_for( array $questions, array $groups ): array {
	$out = [];
	foreach ( $questions as $q ) {
		if ( array_intersect( (array) ( $q['groups'] ?? [] ), $groups ) ) {
			$out[] = $q;
		}
	}
	return $out;
}

/** Count and average of 1–5 ratings; the average (one decimal) is null below $min ratings. */
function cic_expo_rating_summary( array $values, int $min = 3 ): array {
	$n   = 0;
	$sum = 0;
	foreach ( $values as $v ) {
		if ( is_scalar( $v ) && preg_match( '/^[1-5]$/', trim( (string) $v ) ) ) {
			++$n;
			$sum += (int) $v;
		}
	}
	return [
		'count'   => $n,
		'average' => $n >= max( 1, $min ) ? round( $sum / $n, 1 ) : null,
	];
}

/**
 * The Return Invitation group for one person (R11): '' for nobody, else exhibitor, student, faculty or alumni.
 *
 * @param array $f kind, status, opted_out, member, attendee_kind ('' when not attending), already.
 */
function cic_expo_return_group( array $f ): string {
	$kind = (string) ( $f['kind'] ?? '' );
	if ( 'approved' !== ( $f['status'] ?? '' ) || ! empty( $f['opted_out'] ) || ! empty( $f['already'] ) || 'admin' === $kind ) {
		return '';
	}
	if ( ! empty( $f['member'] ) ) {
		return 'exhibitor';
	}
	if ( '' !== ( $f['attendee_kind'] ?? '' ) && in_array( $kind, [ 'student', 'faculty', 'alumni' ], true ) ) {
		return $kind;
	}
	return '';
}

/** While the early window is on ($from > 0, $from <= $now < $to), an organization that wasn't invited is blocked. */
function cic_expo_early_blocks( int $now, int $from, int $to, bool $invited ): bool {
	return $from > 0 && $now >= $from && $now < $to && ! $invited;
}
