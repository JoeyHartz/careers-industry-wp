<?php
/** Illinois Design Expo: emails to the members of a Table Registration's organization and to Expo Attendees, and alerts to staff. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The placeholders every Illinois Design Expo email shares. Pure: the senders look the rows up and pass them in.
 *
 * @param array  $reg      The Table Registration (with its 'package': name, price, tables).
 * @param array  $expo     The Expo (title, start_ts).
 * @param string $org_name The Exhibitor's name.
 * @param string $first    The reader's first name.
 * @param string $expo_url The Expo page's permalink.
 */
function cic_expo_mail_vars( array $reg, array $expo, string $org_name, string $first, string $expo_url ): array {
	$price = (int) ( $reg['package']['price'] ?? 0 );
	return [
		'first'    => $first,
		'org'      => $org_name,
		'expo'     => trim( (string) ( $expo['title'] ?? '' ) ) . ' · ' . wp_date( 'D, M j', (int) ( $expo['start_ts'] ?? 0 ), cic_ev_tz() ),
		'package'  => (string) ( $reg['package']['name'] ?? '' ),
		'price'    => $price > 0 ? '$' . number_format( $price ) : 'No charge',
		'invoice'  => $price > 0 ? 'We’ll send an invoice separately.' : '', // a free table is never invoiced
		'expo_url' => $expo_url,
		'note'     => (string) ( $reg['note'] ?? '' ),
	];
}

/** The shared placeholder help and sample values. */
function cic_expo_mail_def( string $label, string $to, string $subject, string $body, array $more = [] ): array {
	return [
		'group'   => 'Illinois Design Expo',
		'label'   => $label,
		'to'      => $to,
		'subject' => $subject,
		'body'    => $body,
		'vars'    => [
			'first'    => 'Their first name',
			'org'      => 'The Exhibitor’s name',
			'expo'     => 'The Expo’s name and date',
			'package'  => 'The Sponsorship Package',
			'price'    => 'Its price, or “No charge”',
			'invoice'  => '“We’ll send an invoice separately.”, or nothing for a free package',
			'expo_url' => 'The Expo’s page',
		] + ( $more['vars'] ?? [] ),
		'sample'  => [
			'first'    => 'Pat',
			'org'      => 'Acme Design Co.',
			'expo'     => 'Illinois Design Expo · Thu, Apr 23',
			'package'  => 'Gold',
			'price'    => '$2,500',
			'invoice'  => 'We’ll send an invoice separately.',
			'expo_url' => 'https://example.com/events/illinois-design-expo/',
		] + ( $more['sample'] ?? [] ),
	];
}

$cic_expo_to_reps   = 'Every approved member of the organization';
$cic_expo_note_more = [
	'vars'   => [ 'note' => 'What staff wrote, if anything' ],
	'sample' => [ 'note' => 'We are full for this year.' ],
];

cic_email_def(
	'expo_reg_received',
	cic_expo_mail_def(
		'Table Registration received (to the member of the organization who registered)',
		'The member of the organization who made the registration',
		'Illinois Design Expo: we got your table registration',
		"# Thanks for registering.\n\nHi {first}, we got {org}’s table registration for {expo}: {package} ({price}). Staff will look at it and confirm it. {invoice}\n\n[See your registration]({expo_url})"
	)
);
cic_email_def(
	'expo_reg_confirmed',
	cic_expo_mail_def(
		'Table Registration confirmed',
		$cic_expo_to_reps,
		'Illinois Design Expo: your table is confirmed',
		"# You’re confirmed.\n\nHi {first}, {org} has a table at {expo}: {package} ({price}). {invoice}\n\n[See your registration]({expo_url})"
	)
);
cic_email_def(
	'expo_rep_confirmed',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'Table confirmed (to each Representative)',
		'to'      => 'Each Representative of the table, with or without an account',
		'subject' => 'Illinois Design Expo: your table at {expo}',
		'body'    => "# Your table is confirmed.\n\nHi {first}, you’re down as a Representative for {org} at {expo}. Your own link shows your table and the Expo’s details. Keep it handy: anyone who has it can open it.\n\n[See your table]({rep_url})\n\n{account_line}\n\n[Create an account]({join_url})",
		'vars'    => [
			'first'        => 'Their first name',
			'org'          => 'The Exhibitor’s name',
			'expo'         => 'The Expo’s name and date',
			'rep_url'      => 'Their own link to their table',
			'account_line' => 'An invitation to create an account, or nothing when their email already has one',
			'join_url'     => 'The Create an Account page, or nothing when their email already has an account',
		],
		'sample'  => [
			'first'        => 'Pat',
			'org'          => 'Acme Design Co.',
			'expo'         => 'Illinois Design Expo · Thu, Apr 23',
			'rep_url'      => 'https://example.com/events/illinois-design-expo/?rep=1&t=0123456789abcdef0123456789abcdef',
			'account_line' => 'Want to see more of the Expo? You can create an account with this email address.',
			'join_url'     => 'https://example.com/join/',
		],
	]
);
cic_email_def(
	'expo_reg_declined',
	cic_expo_mail_def(
		'Table Registration declined',
		$cic_expo_to_reps,
		'Illinois Design Expo: about your table registration',
		"# We couldn’t confirm your table.\n\nHi {first}, we weren’t able to confirm {org}’s table registration for {expo} ({package}).\n\n{note}\n\nIf you have questions, just reply to this email.\n\n[See the Expo]({expo_url})",
		$cic_expo_note_more
	)
);
cic_email_def(
	'expo_reg_withdrawn',
	cic_expo_mail_def(
		'Table Registration withdrawn',
		$cic_expo_to_reps,
		'Illinois Design Expo: your registration is withdrawn',
		"# Your registration is withdrawn.\n\nHi {first}, {org}’s table registration for {expo} ({package}) is withdrawn. If that wasn’t what you meant, you can register again while registration is open.\n\n[See the Expo]({expo_url})"
	)
);
cic_email_def(
	'expo_reg_withdraw_refused',
	cic_expo_mail_def(
		'Withdrawal request refused',
		$cic_expo_to_reps,
		'Illinois Design Expo: your table registration stands',
		"# Your registration stands.\n\nHi {first}, we weren’t able to withdraw {org}’s table registration for {expo} ({package}), so it stays as it is.\n\n{note}\n\nIf you have questions, just reply to this email.\n\n[See your registration]({expo_url})",
		$cic_expo_note_more
	)
);
cic_email_def(
	'expo_reg_invoiced',
	cic_expo_mail_def(
		'Table Registration invoiced',
		$cic_expo_to_reps,
		'Illinois Design Expo: your invoice is on its way',
		"# Your invoice is on its way.\n\nHi {first}, we’ve invoiced {org} for {expo}: {package} ({price}). It comes from our business office separately.\n\n[See your registration]({expo_url})"
	)
);
cic_email_def(
	'expo_reg_paid',
	cic_expo_mail_def(
		'Table Registration paid',
		$cic_expo_to_reps,
		'Illinois Design Expo: thank you, we got your payment',
		"# Thank you.\n\nHi {first}, we’ve got {org}’s payment for {expo}: {package} ({price}). See you there.\n\n[See your registration]({expo_url})"
	)
);
cic_email_def(
	'expo_alert_new',
	cic_expo_mail_def(
		'New Table Registration (to staff)',
		'Industry Relations (Settings › Emails › Who gets notified › Illinois Design Expo)',
		'Illinois Design Expo: {org} registered for a table',
		"# A new table registration.\n\n{org} registered for {expo}: {package} ({price}). It’s waiting for you to confirm or decline.\n\n[Review it]({admin_url})",
		[
			'vars'   => [ 'admin_url' => 'The Expo’s page in wp-admin' ],
			'sample' => [ 'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=expo&expo=12' ],
		]
	)
);
cic_email_def(
	'expo_alert_withdraw',
	cic_expo_mail_def(
		'Withdrawal request (to staff)',
		'Industry Relations (Settings › Emails › Who gets notified › Illinois Design Expo)',
		'Illinois Design Expo: {org} asks to withdraw',
		"# A withdrawal request.\n\n{org} asks to withdraw its table registration for {expo} ({package}, {price}). It’s waiting for your answer.\n\n[Review it]({admin_url})",
		[
			'vars'   => [ 'admin_url' => 'The Expo’s page in wp-admin' ],
			'sample' => [ 'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=expo&expo=12' ],
		]
	)
);
cic_email_def(
	'expo_alert_no_reps',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'Exhibitor has no Representatives (to staff)',
		'to'      => 'Industry Relations',
		'subject' => 'Illinois Design Expo: {org} has no Representatives',
		'body'    => "# No one to reach.\n\n{org} has no Representatives after a data erasure, so we can’t email anyone about its Table Registration for {expo}.\n\n[Review it]({admin_url})",
		'vars'    => [
			'org'       => 'The Exhibitor’s name',
			'expo'      => 'The Expo’s name and date',
			'admin_url' => 'The Expo’s page in wp-admin',
		],
		'sample'  => [
			'org'       => 'Acme Design Co.',
			'expo'      => 'Illinois Design Expo · Thu, Apr 23',
			'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=expo&expo=12',
		],
	]
);
unset( $cic_expo_to_reps, $cic_expo_note_more );

/* ---------- Expo Attendees ---------- */

/**
 * The placeholders of the emails to an Expo Attendee. Pure: the sender looks the rows up and passes them in.
 *
 * @param array  $expo     The Expo (title, start_ts, end_ts, venue, address).
 * @param string $first    The reader's first name.
 * @param string $expo_url The Expo page's permalink.
 */
function cic_expo_attend_vars( array $expo, string $first, string $expo_url ): array {
	$tz = cic_ev_tz();
	return [
		'first'       => $first,
		'expo'        => trim( (string) ( $expo['title'] ?? '' ) ),
		'expo_when'   => wp_date( 'l, F j', (int) ( $expo['start_ts'] ?? 0 ), $tz ) . ', ' . wp_date( 'g:i a', (int) ( $expo['start_ts'] ?? 0 ), $tz ) . ' – ' . wp_date( 'g:i a', (int) ( $expo['end_ts'] ?? 0 ), $tz ),
		'venue'       => trim( trim( (string) ( $expo['venue'] ?? '' ) ) . ', ' . trim( (string) ( $expo['address'] ?? '' ) ), ', ' ),
		'expo_url'    => $expo_url,
		'review_note' => '', // expo_attend_cancelled: a portfolio review that stays booked
	];
}

/** An Expo Attendee email's definition: the shared placeholder help and samples. */
function cic_expo_attend_def( string $label, string $subject, string $body, array $more = [] ): array {
	return [
		'group'   => 'Illinois Design Expo',
		'label'   => $label,
		'to'      => 'The student, faculty member or alum',
		'subject' => $subject,
		'body'    => $body,
		'vars'    => [
			'first'     => 'Their first name',
			'expo'      => 'The Expo’s name',
			'expo_when' => 'The Expo’s day and hours',
			'venue'     => 'Where it is',
			'expo_url'  => 'The Expo’s page',
		] + ( $more['vars'] ?? [] ),
		'sample'  => [
			'first'     => 'Pat',
			'expo'      => 'Illinois Design Expo 2027',
			'expo_when' => 'Thursday, April 22, 10:00 am – 4:00 pm',
			'venue'     => 'Krannert Center, 500 S Goodwin Ave, Urbana',
			'expo_url'  => 'https://example.com/events/illinois-design-expo/',
		] + ( $more['sample'] ?? [] ),
	];
}

cic_email_def(
	'expo_attend_confirmed',
	cic_expo_attend_def(
		'Expo Attendee signed up',
		'Illinois Design Expo: you’re signed up',
		"# You’re signed up.\n\nHi {first}, you’re signed up to attend {expo}: {expo_when}, at {venue}. The calendar file attached adds the day to your calendar.\n\nIf you can’t come after all, cancel your sign-up on the Expo page.\n\n[See the Expo]({expo_url})"
	)
);
cic_email_def(
	'expo_attend_cancelled',
	cic_expo_attend_def(
		'Expo Attendee sign-up cancelled',
		'Illinois Design Expo: your sign-up is cancelled',
		"# Your sign-up is cancelled.\n\nHi {first}, you’re no longer signed up to attend {expo} ({expo_when}). If you added it to your calendar, you can remove it. Changed your mind? Sign up again on the Expo page while sign-up is open.\n\n{review_note}\n\n[See the Expo]({expo_url})",
		[
			'vars'   => [ 'review_note' => 'When a portfolio review at the Expo stays booked (too late to cancel online, or couldn’t be cancelled right now): what to do; otherwise nothing' ],
			'sample' => [ 'review_note' => 'Your portfolio review at Thu, Apr 22 · 10:20 am is still booked — it’s too late to cancel it online, so please write to Industry Relations.' ],
		]
	)
);
cic_email_def(
	'expo_alert_review_kept',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'Expo sign-up cancelled with a review still booked (to staff)',
		'to'      => 'Industry Relations (Settings › Emails › Who gets notified › Illinois Design Expo)',
		'subject' => 'Illinois Design Expo: {student}’s portfolio review is still booked',
		'body'    => "# A review is still booked.\n\n{student} cancelled their sign-up for {expo}, but their portfolio review at {when} is still booked: {why}. Cancel it from Portfolio reviews if they won’t come.\n\n[Open it in Portfolio reviews]({admin_url})",
		'vars'    => [
			'student'   => 'The student’s name',
			'when'      => 'The review’s time',
			'why'       => 'Why it stays booked (too late to cancel it online, or it couldn’t be cancelled because the review was busy)',
			'expo'      => 'The Expo’s name',
			'admin_url' => 'The Expo’s Review Event in wp-admin',
		],
		'sample'  => [
			'student'   => 'Ada Student',
			'when'      => 'Thu, Apr 22 · 10:20 am',
			'why'       => 'it was too late to cancel it online',
			'expo'      => 'Illinois Design Expo 2027',
			'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=reviews&ev=0123456789abcdef0123456789abcdef',
		],
	]
);
cic_email_def(
	'expo_attend_moved',
	cic_expo_attend_def(
		'Expo moved (to every Expo Attendee)',
		'Illinois Design Expo: new date or time',
		"# The Expo has moved.\n\nHi {first}, {expo} is now on {expo_when}, at {venue}. The calendar file attached updates the day in your calendar. You’re still signed up.\n\nIf you can’t come now, cancel your sign-up on the Expo page.\n\n[See the Expo]({expo_url})"
	)
);

cic_email_def(
	'expo_cancelled',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'Expo cancelled (to everyone taking part)',
		'to'      => 'Each Expo Attendee, member of a registered organization, Representative, presenter and accepted Panelist, once',
		'subject' => 'Illinois Design Expo: {expo} is cancelled',
		'body'    => "# The Expo is cancelled.\n\nHi {first}, we’re sorry: {expo} ({expo_when}) is cancelled and won’t take place. If you added it to your calendar, you can remove it.\n\n{payment_note}\n\nIf you have questions, just reply to this email.",
		'vars'    => [
			'first'        => 'Their first name',
			'expo'         => 'The Expo’s name',
			'expo_when'    => 'The Expo’s day and hours',
			'payment_note' => '“We’ll be in touch about any payment.” for members of a registered organization and Representatives, otherwise nothing',
		],
		'sample'  => [
			'first'        => 'Pat',
			'expo'         => 'Illinois Design Expo 2027',
			'expo_when'    => 'Thursday, April 22, 10:00 am – 4:00 pm',
			'payment_note' => 'We’ll be in touch about any payment.',
		],
	]
);

/**
 * The calendar file for the Expo day, sent to one Expo Attendee. UID expo-<id>@<host>; SEQUENCE is the Expo's
 * settings.seq, which goes up when its day or hours change. Text goes through cic_ics_escape(), names through
 * cic_ics_param(). $cancel: the file that takes the day out of their calendar (METHOD:CANCEL, STATUS:CANCELLED, one
 * SEQUENCE higher).
 *
 * @param array   $expo   The Expo.
 * @param WP_User $u      The Expo Attendee.
 * @param bool    $cancel The Expo is cancelled.
 */
function cic_expo_ics( array $expo, WP_User $u, bool $cancel = false ): string {
	$host  = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'careers.local';
	$org   = cic_notify_to( 'expo' );
	$org   = is_email( $org ) ? $org : 'noreply@' . $host;
	$where = trim( trim( (string) $expo['venue'] ) . ', ' . trim( (string) $expo['address'] ), ', ' );
	$url   = cic_expo_page_url();
	$u8    = fn( $ts ) => gmdate( 'Ymd\THis\Z', $ts );
	$lines = [
		'BEGIN:VCALENDAR',
		'PRODID:-//Careers & Industry//Illinois Design Expo//EN',
		'VERSION:2.0',
		'CALSCALE:GREGORIAN',
		'METHOD:' . ( $cancel ? 'CANCEL' : 'REQUEST' ),
		'BEGIN:VEVENT',
		'UID:expo-' . (int) $expo['id'] . '@' . $host,
		'SEQUENCE:' . ( max( 0, (int) ( $expo['settings']['seq'] ?? 0 ) ) + ( $cancel ? 1 : 0 ) ),
		'DTSTAMP:' . $u8( time() ),
		'DTSTART:' . $u8( (int) $expo['start_ts'] ),
		'DTEND:' . $u8( (int) $expo['end_ts'] ),
		'SUMMARY:' . cic_ics_escape( (string) $expo['title'] ),
		'LOCATION:' . cic_ics_escape( $where ),
		'DESCRIPTION:' . cic_ics_escape( trim( (string) $expo['intro'] . ( '' !== $url ? "\n" . $url : '' ) ) ),
		'ORGANIZER;CN=' . cic_ics_param( 'Industry Relations' ) . ':mailto:' . $org,
		'ATTENDEE;CN=' . cic_ics_param( $u->display_name ) . ';ROLE=REQ-PARTICIPANT;PARTSTAT=ACCEPTED;RSVP=FALSE:mailto:' . $u->user_email,
		'STATUS:' . ( $cancel ? 'CANCELLED' : 'CONFIRMED' ),
		'TRANSP:OPAQUE',
		'END:VEVENT',
		'END:VCALENDAR',
	];
	if ( '' !== $url ) {
		array_splice( $lines, -4, 0, [ 'URL:' . $url ] );
	}
	return implode( "\r\n", array_map( 'cic_ics_fold', $lines ) ) . "\r\n";
}

/**
 * Email one Expo Attendee about their sign-up: expo_attend_confirmed or expo_attend_moved (each with the calendar file),
 * or expo_attend_cancelled. $queue sends it through the mail queue (one email to every Expo Attendee); $extra overrides
 * placeholders (review_note).
 */
function cic_expo_attend_mail( string $id, int $expo_id, int $uid, bool $queue = false, array $extra = [] ): void {
	$expo = cic_expo_get( $expo_id );
	$u    = get_userdata( $uid );
	if ( ! $expo || ! $u || ! is_email( $u->user_email ) ) {
		return;
	}
	$first = trim( (string) get_user_meta( $uid, 'first_name', true ) ) ?: (string) $u->display_name;
	$args  = in_array( $id, [ 'expo_attend_confirmed', 'expo_attend_moved' ], true ) ? [
		'ical'        => cic_expo_ics( $expo, $u ),
		'ical_method' => 'REQUEST',
	] : [];
	$send  = $queue ? 'cic_email_queue' : 'cic_email';
	$send( $id, $u->user_email, $extra + cic_expo_attend_vars( $expo, $first, cic_expo_page_url() ), $args );
}

/**
 * Tell one person taking part that the Expo is cancelled (expo_cancelled, through the queue). $p is a cic_expo_people()
 * row: members and Representatives hear that staff will be in touch about payment; an Expo Attendee gets the calendar file
 * that takes the day out of their calendar.
 */
function cic_expo_cancel_mail( array $expo, array $p ): void {
	if ( ! is_email( $p['email'] ) ) {
		return;
	}
	$u    = ! empty( $p['attendee_id'] ) && ! empty( $p['user_id'] ) ? get_userdata( (int) $p['user_id'] ) : null;
	$vars = [
		'first'        => '' !== (string) $p['first'] ? (string) $p['first'] : 'there',
		'payment_note' => ! empty( $p['member'] ) || ! empty( $p['rep'] ) ? 'We’ll be in touch about any payment.' : '',
	] + cic_expo_attend_vars( $expo, '', cic_expo_page_url() );
	$args = $u ? [
		'ical'        => cic_expo_ics( $expo, $u, true ),
		'ical_method' => 'CANCEL',
	] : [];
	cic_email_queue( 'expo_cancelled', $p['email'], $vars, $args );
}

/** The Expo's day or hours changed: every Expo Attendee gets the new time and an updated calendar file, through the queue. */
function cic_expo_attend_moved_mail( int $expo_id ): void {
	$ids = array_map( 'intval', cic_expo_attendee_ids( $expo_id ) );
	if ( $ids ) {
		cache_users( $ids ); // their accounts and meta in two queries, not two each, in staff's Save
	}
	foreach ( $ids as $uid ) {
		cic_expo_attend_mail( 'expo_attend_moved', $expo_id, $uid, true );
	}
}

/**
 * The Expo page: the one the theme's page list (the ci_pages option, as ci_page_url( 'expo' ) reads it) names when it
 * is published, else the page at its usual address when it is published. Null when there's none.
 */
function cic_expo_page(): ?WP_Post {
	$ids = (array) get_option( 'ci_pages', [] );
	$id  = (int) ( $ids['expo'] ?? 0 );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		$p = get_post( $id );
		if ( $p instanceof WP_Post ) {
			return $p;
		}
	}
	$p = get_page_by_path( 'events/illinois-design-expo' );
	return $p instanceof WP_Post && 'publish' === $p->post_status ? $p : null;
}

/** The Expo page's permalink ('' when the page isn't there). */
function cic_expo_page_url(): string {
	$p = cic_expo_page();
	return $p ? (string) get_permalink( $p ) : '';
}

/**
 * The My Expo page's permalink: the page the theme's page list names for 'expo-my' when it is published, else the page
 * at its usual address, else the Expo page ('' when none is there). Panel invitation links open it: it holds the
 * invitation (expo.panel).
 */
function cic_expo_my_page_url(): string {
	$ids = (array) get_option( 'ci_pages', [] );
	$id  = (int) ( $ids['expo-my'] ?? 0 );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return (string) get_permalink( $id );
	}
	$p = get_page_by_path( 'events/illinois-design-expo/my-expo' );
	if ( $p instanceof WP_Post && 'publish' === $p->post_status ) {
		return (string) get_permalink( $p );
	}
	return cic_expo_page_url();
}

/** The Expo and Exhibitor rows an email is about: [ expo, org name ], or null when the Expo can't be found. */
function cic_expo_mail_context( array $reg ): ?array {
	$expo = function_exists( 'cic_expo_get' ) ? cic_expo_get( (int) ( $reg['expo_id'] ?? 0 ) ) : null;
	if ( ! $expo ) {
		return null;
	}
	$org = function_exists( 'cic_org_get' ) ? cic_org_get( (int) ( $reg['org_id'] ?? 0 ) ) : null;
	return [ $expo, (string) ( $org['name'] ?? '' ) ];
}

/**
 * Email about one Table Registration: every approved member of its organization, through the mail queue (up to 500
 * members), or, for expo_reg_received, only the member of the organization who registered, at once. $extra overrides
 * placeholders (e.g. a note).
 */
function cic_expo_mail( string $id, array $reg, array $extra = [] ): void {
	$ctx = cic_expo_mail_context( $reg );
	if ( ! $ctx ) {
		return;
	}
	[ $expo, $org_name ] = $ctx;
	if ( 'expo_reg_received' === $id ) {
		$u    = get_userdata( (int) ( $reg['created_by'] ?? 0 ) );
		$reps = $u ? [ $u ] : [];
	} else {
		$reps = cic_org_members( (int) ( $reg['org_id'] ?? 0 ) );
	}
	$url  = cic_expo_page_url();
	$send = 'expo_reg_received' === $id ? 'cic_email' : 'cic_email_queue'; // not one email per member inside the request
	foreach ( $reps as $u ) {
		if ( 'approved' !== cic_user_status( $u->ID ) || ! is_email( $u->user_email ) ) {
			continue;
		}
		$first = trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name;
		$send( $id, $u->user_email, $extra + cic_expo_mail_vars( $reg, $expo, $org_name, $first, $url ) );
	}
}

/** Alert staff (Settings › Emails › Who gets notified › Illinois Design Expo). */
function cic_expo_alert( string $id, array $reg ): void {
	$ctx = cic_expo_mail_context( $reg );
	if ( ! $ctx ) {
		return;
	}
	[ $expo, $org_name ] = $ctx;
	$vars                = cic_expo_mail_vars( $reg, $expo, $org_name, '', cic_expo_page_url() );
	$vars['admin_url']   = admin_url( 'admin.php?page=cic-events&tab=expo&expo=' . (int) $reg['expo_id'] );
	cic_email( $id, cic_notify_to( 'expo' ), $vars );
}

/* ---------- The Program ---------- */

/** A Program email's definition: the shared placeholder help and samples. */
function cic_expo_program_def( string $label, string $subject, string $body, array $more = [] ): array {
	return [
		'group'   => 'Illinois Design Expo',
		'label'   => $label,
		'to'      => 'Its presenters and accepted Panelists, and everyone who chose it',
		'subject' => $subject,
		'body'    => $body,
		'vars'    => [
			'first'    => 'Their first name',
			'title'    => 'The Program Item’s title',
			'format'   => 'Workshop, Talk or Panel',
			'expo'     => 'The Expo’s name',
			'expo_url' => 'The Expo’s page',
		] + ( $more['vars'] ?? [] ),
		'sample'  => [
			'first'    => 'Pat',
			'title'    => 'Prototyping with cardboard',
			'format'   => 'Workshop',
			'expo'     => 'Illinois Design Expo 2027',
			'expo_url' => 'https://example.com/events/illinois-design-expo/',
		] + ( $more['sample'] ?? [] ),
	];
}

cic_email_def(
	'expo_program_changed',
	cic_expo_program_def(
		'Program Item moved (new time or Space)',
		'Illinois Design Expo: {title} has moved',
		"# {title} has moved.\n\nHi {first}, the {format} {title} at {expo} is now on {when}. {was}\n\nYour My Expo and calendar file show the new time.\n\n[See the Expo]({expo_url})",
		[
			'vars'   => [
				'when' => 'Its new day, time and Space',
				'was'  => 'Where it was before, or that the Expo moved to a new date',
			],
			'sample' => [
				'when' => 'Thursday, April 22, 1:00 – 2:00 pm, Room 101',
				'was'  => 'It was Thursday, April 22, 11:00 am – 12:00 pm, Room 101.',
			],
		]
	)
);
cic_email_def(
	'expo_program_cancelled',
	cic_expo_program_def(
		'Program Item cancelled',
		'Illinois Design Expo: {title} is cancelled',
		"# {title} is cancelled.\n\nHi {first}, we’re sorry: the {format} {title} at {expo} won’t take place. It’s gone from the Program and from your My Expo, and any Workshop Place you held is released.\n\n[See the rest of the Program]({expo_url})"
	)
);

/* ---------- Workshop Places ---------- */

/** A Workshop Place email's definition: the Program placeholders, its time and the waitlist position. */
function cic_expo_place_def( string $label, string $subject, string $body ): array {
	return [ 'to' => 'The Expo Attendee who chose the Workshop' ] + cic_expo_program_def(
		$label,
		$subject,
		$body,
		[
			'vars'   => [
				'when'     => 'Its day, time and Space, or “time to be announced”',
				'position' => 'Their number on the waitlist',
			],
			'sample' => [
				'when'     => 'Thursday, April 22, 1:00 – 2:00 pm, Room 101',
				'position' => '3',
			],
		]
	);
}

cic_email_def(
	'expo_place_reserved',
	cic_expo_place_def(
		'Workshop Place reserved',
		'Illinois Design Expo: your place in {title}',
		"# Your Workshop Place is reserved.\n\nHi {first}, you have a place in the {format} {title} at {expo}: {when}. It’s on your My Expo.\n\nIf you can’t come after all, remove it from My Expo so the next person on the waitlist gets your place.\n\n[See the Expo]({expo_url})"
	)
);
cic_email_def(
	'expo_place_waitlisted',
	cic_expo_place_def(
		'On a Workshop’s waitlist',
		'Illinois Design Expo: you’re on the waitlist for {title}',
		"# You’re on the waitlist.\n\nHi {first}, the {format} {title} at {expo} ({when}) is full, so you’re number {position} on its waitlist. If a place opens up, it’s yours: we’ll reserve it for you and email you.\n\nChanged your mind? Remove it from My Expo.\n\n[See the Expo]({expo_url})"
	)
);
cic_email_def(
	'expo_place_promoted',
	cic_expo_place_def(
		'Workshop Place opened up (from the waitlist)',
		'Illinois Design Expo: a place opened up in {title}',
		"# A place opened up.\n\nHi {first}, a place opened up in the {format} {title} at {expo} ({when}), and we’ve reserved it for you. It’s on your My Expo.\n\nIf you can’t come, remove it from My Expo so the next person on the waitlist gets it.\n\n[See the Expo]({expo_url})"
	)
);

cic_email_def(
	'expo_alert_places_busy',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'Workshop Places not released (to staff)',
		'to'      => 'Industry Relations (Settings › Emails › Who gets notified › Illinois Design Expo)',
		'subject' => 'Illinois Design Expo: Program choices are still held',
		'body'    => "# Program choices are still held.\n\nThese people are no longer signed up for {expo}, but their Program choices and any Workshop Places couldn’t be released because the Expo was busy, so those Workshops’ waitlists haven’t moved up yet: {people}.\n\nThe Expo’s daily task tries again tomorrow morning.\n\n[Open the Expo]({admin_url})",
		'vars'    => [
			'people'    => 'Who still holds them: each name and email address',
			'expo'      => 'The Expo’s name',
			'admin_url' => 'The Expo’s Program in wp-admin',
		],
		'sample'  => [
			'people'    => 'Ada Student (ada@example.com)',
			'expo'      => 'Illinois Design Expo 2027',
			'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=expo&expo=12#expo-program-h',
		],
	]
);

cic_email_def(
	'expo_alert_panel_empty',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'Panel has no Panelists (to staff)',
		'to'      => 'Industry Relations (Settings › Emails › Who gets notified › Illinois Design Expo)',
		'subject' => 'Illinois Design Expo: {title} has no Panelists',
		'body'    => '# A Panel has no Panelists.

{title} is published for {expo}, but its last accepted Panelist was removed after a data erasure. It shows no one until you invite more Panelists or cancel it.

[Open the Program]({admin_url})',
		'vars'    => [
			'title'     => 'The Panel’s title',
			'expo'      => 'The Expo’s name',
			'admin_url' => 'The Expo’s Program in wp-admin',
		],
		'sample'  => [
			'title'     => 'Careers in motion design',
			'expo'      => 'Illinois Design Expo 2027',
			'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=expo&expo=12#expo-program-h',
		],
	]
);

/** Tell staff a published Panel has no accepted Panelists left. */
function cic_expo_panel_empty_alert( array $item ): void {
	$expo = cic_expo_get( (int) $item['expo_id'] );
	cic_email(
		'expo_alert_panel_empty',
		cic_notify_to( 'expo' ),
		[
			'title'     => (string) $item['title'],
			'expo'      => $expo ? trim( (string) $expo['title'] ) : 'Expo #' . (int) $item['expo_id'],
			'admin_url' => admin_url( 'admin.php?page=cic-events&tab=expo&expo=' . (int) $item['expo_id'] . '#expo-program-h' ),
		]
	);
}

cic_email_def(
	'expo_alert_item_no_presenter',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'Program Item has no presenters (to staff)',
		'to'      => 'Industry Relations (Settings › Emails › Who gets notified › Illinois Design Expo)',
		'subject' => 'Illinois Design Expo: {title} has no presenters',
		'body'    => "# A Program Item has no presenters.\n\n{title} is published for {expo}, but its last presenter was removed after a data erasure. It shows no one until you add a presenter or cancel it.\n\n[Open the Program]({admin_url})",
		'vars'    => [
			'title'     => 'The Program Item’s title',
			'expo'      => 'The Expo’s name',
			'admin_url' => 'The Expo’s Program in wp-admin',
		],
		'sample'  => [
			'title'     => 'Cardboard prototyping',
			'expo'      => 'Illinois Design Expo 2027',
			'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=expo&expo=12#expo-program-h',
		],
	]
);

/** Tell staff a published Workshop or Talk has no presenters left. */
function cic_expo_item_no_presenter_alert( array $item ): void {
	$expo = cic_expo_get( (int) $item['expo_id'] );
	cic_email(
		'expo_alert_item_no_presenter',
		cic_notify_to( 'expo' ),
		[
			'title'     => (string) $item['title'],
			'expo'      => $expo ? trim( (string) $expo['title'] ) : 'Expo #' . (int) $item['expo_id'],
			'admin_url' => admin_url( 'admin.php?page=cic-events&tab=expo&expo=' . (int) $item['expo_id'] . '#expo-program-h' ),
		]
	);
}

/* ---------- Panels ---------- */

/** A Panel invitation email's definition: the shared placeholder help and samples. */
function cic_expo_panel_def( string $label, string $subject, string $body ): array {
	return cic_expo_attend_def(
		$label,
		$subject,
		$body,
		[
			'vars'   => [
				'title'       => 'The Panel’s title',
				'accept_url'  => 'Their own link to accept',
				'decline_url' => 'Their own link to decline',
			],
			'sample' => [
				'title'       => 'Careers in design',
				'accept_url'  => 'https://example.com/events/illinois-design-expo/my-expo/?panel=7&do=accept&sig=0123456789abcdef',
				'decline_url' => 'https://example.com/events/illinois-design-expo/my-expo/?panel=7&do=decline&sig=0123456789abcdef',
			],
		]
	);
}

cic_email_def(
	'expo_panel_invite',
	[ 'to' => 'The person invited to be a Panelist (a Representative of an Exhibitor, or an alum or faculty member coming to the Expo)' ] + cic_expo_panel_def(
		'Panelist invitation',
		'Illinois Design Expo: will you be a Panelist on {title}?',
		"# Join us on a Panel.\n\nHi {first}, we’d like you to be a Panelist on {title} at {expo}: {expo_when}, at {venue}. Will you join us?\n\n[Accept]({accept_url})\n\n[Decline]({decline_url})\n\nEach link asks you to confirm before anything changes. These links are yours: please don’t forward this email. If you have questions, just reply.\n\n[See the Expo]({expo_url})"
	)
);
cic_email_def(
	'expo_panel_reminder',
	[ 'to' => 'A person invited to be a Panelist who hasn’t answered after 5 days' ] + cic_expo_panel_def(
		'Panelist invitation reminder (after 5 days)',
		'Illinois Design Expo: a reminder about the Panel {title}',
		"# We haven’t heard back.\n\nHi {first}, we’d like you to be a Panelist on {title} at {expo}: {expo_when}, at {venue}. Will you join us?\n\n[Accept]({accept_url})\n\n[Decline]({decline_url})\n\nEach link asks you to confirm before anything changes. These links are yours: please don’t forward this email. If you have questions, just reply.\n\n[See the Expo]({expo_url})"
	)
);
cic_email_def(
	'expo_alert_panel_declined',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'Panelist declined (to staff)',
		'to'      => 'Industry Relations (Settings › Emails › Who gets notified › Illinois Design Expo)',
		'subject' => 'Illinois Design Expo: {name} declined the Panel {title}',
		'body'    => "# A Panelist declined.\n\n{name} declined the invitation to be a Panelist on {title} at {expo}. You can invite someone else.\n\n[Open the Panel]({admin_url})",
		'vars'    => [
			'name'      => 'Who declined',
			'title'     => 'The Panel’s title',
			'expo'      => 'The Expo’s name',
			'admin_url' => 'The Panel in wp-admin',
		],
		'sample'  => [
			'name'      => 'Pat Doe',
			'title'     => 'Careers in design',
			'expo'      => 'Illinois Design Expo 2027',
			'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=expo&expo=12&item=7#expo-program-h',
		],
	]
);

/* ---------- Program Pitches ---------- */

/** A Program Pitch email's definition: the shared placeholder help and samples. */
function cic_expo_pitch_def( string $label, string $to, string $subject, string $body, array $more = [] ): array {
	return [
		'group'   => 'Illinois Design Expo',
		'label'   => $label,
		'to'      => $to,
		'subject' => $subject,
		'body'    => $body,
		'vars'    => [
			'first'    => 'Their first name',
			'title'    => 'The pitch’s title',
			'format'   => 'Workshop or Talk',
			'length'   => 'How long it runs, in minutes',
			'expo'     => 'The Expo’s name',
			'expo_url' => 'The Expo’s page',
		] + ( $more['vars'] ?? [] ),
		'sample'  => [
			'first'    => 'Pat',
			'title'    => 'Prototyping with cardboard',
			'format'   => 'Workshop',
			'length'   => '60',
			'expo'     => 'Illinois Design Expo 2027',
			'expo_url' => 'https://example.com/events/illinois-design-expo/',
		] + ( $more['sample'] ?? [] ),
	];
}

cic_email_def(
	'expo_pitch_received',
	cic_expo_pitch_def(
		'Program Pitch received (to the person who pitched)',
		'The person who made the pitch',
		'Illinois Design Expo: we got your pitch',
		"# Thanks for your pitch.\n\nHi {first}, we got your pitch for a {format}, {title} ({length} minutes), for {expo}. Staff will look at it and write back: they may approve it, ask for changes or decline it.\n\n[See the Expo]({expo_url})"
	)
);
cic_email_def(
	'expo_pitch_approved',
	cic_expo_pitch_def(
		'Program Pitch approved',
		'The person who made the pitch',
		'Illinois Design Expo: your pitch is approved',
		"# Your pitch is approved.\n\nHi {first}, we’d love to have {title} at {expo}. You’re down as a presenter. {copresenters_line}Staff will schedule it and write to you with its time and place.\n\n[See the Expo]({expo_url})",
		[
			'vars'   => [ 'copresenters_line' => 'Who the co-presenters are, or nothing when there are none' ],
			'sample' => [ 'copresenters_line' => 'Your co-presenters, Cora Presenter, are down as presenters too. ' ],
		]
	)
);
cic_email_def(
	'expo_pitch_declined',
	cic_expo_pitch_def(
		'Program Pitch declined',
		'The person who made the pitch',
		'Illinois Design Expo: about your pitch',
		"# We can’t take this one.\n\nHi {first}, we aren’t able to add {title} to the Program at {expo}.\n\n{note}\n\nIf you have questions, just reply to this email.\n\n[See the Expo]({expo_url})",
		[
			'vars'   => [ 'note' => 'What staff wrote, if anything' ],
			'sample' => [ 'note' => 'We already have a Workshop on this.' ],
		]
	)
);
cic_email_def(
	'expo_pitch_changes',
	cic_expo_pitch_def(
		'Program Pitch: staff ask for changes',
		'The person who made the pitch',
		'Illinois Design Expo: changes to your pitch',
		"# A few changes, please.\n\nHi {first}, we’d like to change something about {title} before we can add it to the Program at {expo}.\n\n{note}\n\nChange your pitch on the Expo page and send it again.\n\n[See the Expo]({expo_url})",
		[
			'vars'   => [ 'note' => 'What staff would like changed' ],
			'sample' => [ 'note' => 'Could it run 45 minutes instead of 60?' ],
		]
	)
);
cic_email_def(
	'expo_alert_pitch',
	cic_expo_pitch_def(
		'New Program Pitch (to staff)',
		'Industry Relations (Settings › Emails › Who gets notified › Illinois Design Expo)',
		'Illinois Design Expo: a new pitch, {title}',
		"# A pitch is waiting.\n\n{who} pitched a {format}, {title} ({length} minutes), for {expo}. It’s waiting for you to approve it, ask for changes or decline it.\n\n[Review it]({admin_url})",
		[
			'vars'   => [
				'who'       => 'Who pitched, and for which organization',
				'admin_url' => 'The Expo’s page in wp-admin',
			],
			'sample' => [
				'who'       => 'Emma Ployer (Acme Labs)',
				'admin_url' => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=expo&expo=12',
			],
		]
	)
);

/** The placeholders of a Program Pitch email. */
function cic_expo_pitch_vars( array $p, array $expo, string $first ): array {
	return [
		'first'             => $first,
		'title'             => $p['title'],
		'format'            => cic_expo_format_label( $p['format'] ),
		'length'            => (string) $p['length'],
		'copresenters_line' => $p['copresenters'] ? 'Your co-presenters, ' . implode( ', ', array_column( $p['copresenters'], 'name' ) ) . ', are down as presenters too. ' : '',
		'expo'              => trim( (string) $expo['title'] ),
		'expo_url'          => cic_expo_page_url(),
		'note'              => '',
	];
}

/** Email the person who pitched. $extra overrides placeholders (the note). */
function cic_expo_pitch_mail( string $id, array $p, array $extra = [] ): void {
	$expo = cic_expo_get( $p['expo_id'] );
	$u    = get_userdata( $p['user_id'] );
	if ( ! $expo || ! $u || ! is_email( $u->user_email ) ) {
		return;
	}
	$first = trim( (string) get_user_meta( $u->ID, 'first_name', true ) ) ?: (string) $u->display_name;
	cic_email( $id, $u->user_email, $extra + cic_expo_pitch_vars( $p, $expo, $first ) );
}

/** Alert staff to a pitch waiting for them, through the mail queue. */
function cic_expo_pitch_alert( array $p ): void {
	$expo = cic_expo_get( $p['expo_id'] );
	$u    = get_userdata( $p['user_id'] );
	if ( ! $expo || ! $u ) {
		return;
	}
	$org               = $p['org_id'] ? cic_expo_org_name( $p['org_id'] ) : '';
	$vars              = cic_expo_pitch_vars( $p, $expo, '' );
	$vars['who']       = $u->display_name . ( '' !== $org ? ' (' . $org . ')' : '' );
	$vars['admin_url'] = admin_url( 'admin.php?page=cic-events&tab=expo&expo=' . (int) $p['expo_id'] . '#expo-pitches-h' );
	cic_email_queue( 'expo_alert_pitch', cic_notify_to( 'expo' ), $vars );
}

/* ---------- The day before and the Expo Survey (phase 4) ---------- */

cic_email_def(
	'expo_day_before',
	[
		'group'   => 'Illinois Design Expo',
		'label'   => 'The day before the Expo (to everyone taking part)',
		'to'      => 'Each Expo Attendee, Representative, presenter and accepted Panelist, once, at 9:00 the day before',
		'subject' => 'Illinois Design Expo: see you tomorrow',
		'body'    => "# See you tomorrow.\n\nHi {first}, {expo} is tomorrow: {expo_when}, at {venue}. The calendar file attached has your day in it.\n\nYour My Expo has your day as it stands, with any change made since.\n\n[See your day]({my_url}) [Your table, as a Representative]({rep_url})",
		'vars'    => [
			'first'     => 'Their first name',
			'expo'      => 'The Expo’s name',
			'expo_when' => 'The Expo’s day and hours',
			'venue'     => 'Where it is',
			'my_url'    => 'Their My Expo: the My Expo page, or a Representative’s own link',
			'rep_url'   => 'A Representative’s own link, for someone who also attends or presents with an account; otherwise empty, and its button is left out',
		],
		'sample'  => [
			'first'     => 'Pat',
			'expo'      => 'Illinois Design Expo 2027',
			'expo_when' => 'Thursday, April 22, 10:00 am – 4:00 pm',
			'venue'     => 'Krannert Center, 500 S Goodwin Ave, Urbana',
			'my_url'    => 'https://example.com/events/illinois-design-expo/my-expo/',
			'rep_url'   => 'https://example.com/events/illinois-design-expo/?rep=12&t=abcdefabcdefabcdefabcdefabcdefab',
		],
	]
);

/** An Expo Survey email's definition: the shared placeholders. */
function cic_expo_survey_def( string $label, string $subject, string $body ): array {
	return [
		'group'    => 'Illinois Design Expo',
		'label'    => $label,
		'to'       => 'Each Expo Attendee who checked in and each Representative of a table that arrived, once',
		'subject'  => $subject,
		'body'     => $body,
		'vars'     => [
			'first'      => 'Their first name',
			'expo'       => 'The Expo’s name',
			'survey_url' => 'Their own link to the Expo Survey',
			'closes'     => 'The last day the survey takes answers (30 days after it was sent)',
		],
		'required' => [ 'survey_url' ],
		'sample'   => [
			'first'      => 'Pat',
			'expo'       => 'Illinois Design Expo 2027',
			'survey_url' => 'https://example.com/events/illinois-design-expo/my-expo/?survey=12&sig=0123456789abcdef',
			'closes'     => 'Saturday, May 22',
		],
	];
}

cic_email_def(
	'expo_survey',
	cic_expo_survey_def(
		'Expo Survey (the day after)',
		'Illinois Design Expo: how did it go?',
		"# How did it go?\n\nHi {first}, thank you for being part of {expo}. Tell us how it went in the Expo Survey: it takes a few minutes, and what you say shapes next year’s Expo.\n\n[Answer the survey]({survey_url})\n\n~ The survey is open until {closes}."
	)
);
cic_email_def(
	'expo_survey_reminder',
	cic_expo_survey_def(
		'Expo Survey reminder (three days on, if unanswered)',
		'Illinois Design Expo: a minute for our survey?',
		"# A minute for our survey?\n\nHi {first}, we’d still love to hear how {expo} went for you. The Expo Survey takes a few minutes.\n\n[Answer the survey]({survey_url})\n\n~ The survey is open until {closes}."
	)
);

/* ---------- Return Invitations (R11, R12, R14) ---------- */

cic_email_def(
	'expo_return_invite',
	[
		'group'    => 'Illinois Design Expo',
		'label'    => 'Return Invitation (staff send it from the new Expo)',
		'to'       => 'Each person taking part in last year’s Expo whom staff invite, once',
		'subject'  => 'You’re invited to {expo}',
		'body'     => "# You’re invited to {expo}\n\nHi {first}, thank you for being part of last year’s Illinois Design Expo. This year’s is on {expo_when} at {venue}, and we’d love to see you there again.\n\n[{action}]({action_url})\n\n~ Don’t invite me to future Expos: {optout_url}",
		'vars'     => [
			'first'      => 'Their first name',
			'expo'       => 'The Expo’s name',
			'expo_when'  => 'The Expo’s day and hours',
			'venue'      => 'Where it is',
			'action'     => '“Register a table” for Exhibitors, “Sign up to attend” for everyone else',
			'action_url' => 'Where they register or sign up: For partners, For students or the Expo page',
			'optout_url' => 'Their own link to stop Return Invitations',
		],
		'required' => [ 'action_url', 'optout_url' ],
		'sample'   => [
			'first'      => 'Pat',
			'expo'       => 'Illinois Design Expo 2027',
			'expo_when'  => 'Friday, April 23, 10:00 am – 4:00 pm',
			'venue'      => 'Krannert Center, 500 S Goodwin Ave, Urbana',
			'action'     => 'Sign up to attend',
			'action_url' => 'https://example.com/events/illinois-design-expo/for-students/',
			'optout_url' => 'https://example.com/events/illinois-design-expo/my-expo/?optout=12&sig=0123456789abcdef',
		],
	]
);
