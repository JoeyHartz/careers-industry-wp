<?php
/**
 * Portfolio reviews: the emails and calendar invites. Each email is defined here and sent with cic_email() (the two
 * booking confirmations, at once, like sign-ups) or cic_email_queue() (everything else), so staff can edit the wording in
 * Settings › Email (see inc/emails.php). Also: the day-before reminders and the Reviewer's schedule (cic_rev_remind),
 * staff alerts, and the notice when the Event Zoom Link changes.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

cic_email_def(
	'rev_reviewer_received',
	[
		'group'   => 'Portfolio reviews',
		'label'   => 'Reviewer sign-up received (to the Reviewer)',
		'to'      => 'The person who signed up to review, without an account',
		'subject' => 'Portfolio review: we got your sign-up',
		'body'    => "# Thanks for offering to review.\n\nHi {first}, we got your sign-up for {event_title} ({event_when}). Staff will look at it and email you when it’s approved.\n\n{event}\n\n[See the Review Event]({event_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'event'       => 'The Review Event’s name, time and place',
			'event_title' => 'The Review Event’s name',
			'event_when'  => 'When it is',
			'event_url'   => 'The Review Event’s page',
		],
		'sample'  => [
			'first'       => 'Pat',
			'event'       => 'Portfolio Review Night · Thu, Dec 3 · 5–7 pm · Art + Design 120',
			'event_title' => 'Portfolio Review Night',
			'event_when'  => 'Thu, Dec 3 · 5–7 pm',
			'event_url'   => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/',
		],
	]
);

cic_email_def(
	'rev_reviewer_approved',
	[
		'group'   => 'Portfolio reviews',
		'label'   => 'Reviewer approved (to the Reviewer)',
		'to'      => 'The person who signed up to review, when staff approve them',
		'subject' => 'Portfolio review: you’re reviewing at {event_title}',
		'body'    => "# You’re in.\n\nHi {first}, thanks for offering to review at {event_title} ({event_when}). Choose the times you can meet students with the link below. You can change them any time, and the same link works until the event.\n\n{event}\n\n[Choose your times]({manage_link})\n\n~ Keep this email: the link is how you manage your sign-up.",
		'vars'    => [
			'first'       => 'Their first name',
			'event'       => 'The Review Event’s name, time and place',
			'event_title' => 'The Review Event’s name',
			'event_when'  => 'When it is',
			'event_url'   => 'The Review Event’s page',
			'manage_link' => 'Their own link to choose times (it opens the Review Event’s page)',
		],
		'sample'  => [
			'first'       => 'Pat',
			'event'       => 'Portfolio Review Night · Thu, Dec 3 · 5–7 pm · Art + Design 120',
			'event_title' => 'Portfolio Review Night',
			'event_when'  => 'Thu, Dec 3 · 5–7 pm',
			'event_url'   => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/',
			'manage_link' => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/?r=12&t=0123456789abcdef',
		],
	]
);

cic_email_def(
	'rev_reviewer_declined',
	[
		'group'   => 'Portfolio reviews',
		'label'   => 'Reviewer not accepted (to the Reviewer)',
		'to'      => 'The person who signed up to review, when staff decline them',
		'subject' => 'Portfolio review: your sign-up for {event_title}',
		'body'    => "# Thanks for offering.\n\nHi {first}, we can’t use your sign-up for {event_title} ({event_when}) this time. We’re grateful you offered, and we hope you’ll sign up for another one.\n\n[See the Review Event]({event_url})",
		'vars'    => [
			'first'       => 'Their first name',
			'event_title' => 'The Review Event’s name',
			'event_when'  => 'When it is',
			'event_url'   => 'The Review Event’s page',
		],
		'sample'  => [
			'first'       => 'Pat',
			'event_title' => 'Portfolio Review Night',
			'event_when'  => 'Thu, Dec 3 · 5–7 pm',
			'event_url'   => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/',
		],
	]
);

cic_email_def(
	'rev_cancelled_reviewer',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review cancelled by the Reviewer (to the student)',
		'to'       => 'The student, when their Reviewer cancels or withdraws',
		'subject'  => 'Portfolio review: {reviewer} cancelled your review',
		'body'     => "# Your review was cancelled.\n\nHi {first}, {reviewer} can’t meet you at {when} for {event_title}. We’re sorry about that. Pick another time and book again.\n\n[Book another time]({rebook_link})",
		'vars'     => [
			'first'       => 'The student’s first name',
			'reviewer'    => 'The Reviewer’s name',
			'when'        => 'The time that was booked',
			'event_title' => 'The Review Event’s name',
			'rebook_link' => 'The Review Event’s page, at the times to book',
		],
		'required' => [ 'rebook_link' ],
		'sample'   => [
			'first'       => 'Ada',
			'reviewer'    => 'Rae Viewer',
			'when'        => 'Thu, Dec 3 · 5:20 pm',
			'event_title' => 'Portfolio Review Night',
			'rebook_link' => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/#book',
		],
	]
);

cic_email_def(
	'rev_slot_open',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'A time opened (to the waitlist)',
		'to'       => 'Students on a full Review Event’s waitlist, when a time opens (at most once an hour each)',
		'subject'  => 'Portfolio review: a time opened at {event_title}',
		'body'     => "# A time opened.\n\nHi {first}, a time just opened at {event_title} ({event_when}). Times go quickly, so book it soon.\n\n[See the open times]({event_link})\n\n~ You’re getting this because you joined the waitlist. You can leave it on the event’s page.",
		'vars'     => [
			'first'       => 'The student’s first name',
			'event_title' => 'The Review Event’s name',
			'event_when'  => 'When it is',
			'event_link'  => 'The Review Event’s page, at the times to book',
		],
		'required' => [ 'event_link' ],
		'sample'   => [
			'first'       => 'Ada',
			'event_title' => 'Portfolio Review Night',
			'event_when'  => 'Thu, Dec 3 · 5–7 pm',
			'event_link'  => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/#book',
		],
	]
);

cic_email_def(
	'rev_booked_student',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review booked (to the student)',
		'to'       => 'The student, when they book a time (sent at once, with a calendar invite)',
		'subject'  => 'Portfolio review: you’re booked with {reviewer}',
		'body'     => "# You’re booked.\n\n{changed}\n\nHi {first}, your portfolio review at {event_title} is set.\n\nWith: {reviewer}\nWhen: {when}\nWhere: {where}\n\n[See the Review Event]({event_link})\n\n~ A calendar invite is attached. You can change what you share, or cancel, from your account until booking closes.",
		'vars'     => [
			'changed'     => 'What changed, when this is an updated booking (empty for a first booking)',
			'first'       => 'The student’s first name',
			'reviewer'    => 'The Reviewer’s name',
			'when'        => 'The time booked',
			'where'       => 'Where it happens (for a Zoom review: the Event Zoom Link and the Reviewer Room)',
			'event_title' => 'The Review Event’s name',
			'event_link'  => 'The Review Event’s page',
		],
		'required' => [ 'reviewer', 'when', 'where', 'event_link' ],
		'sample'   => [
			'changed'     => 'Your review has moved: it is now at Thu, Dec 3 · 5:40 pm, not Thu, Dec 3 · 5:20 pm.',
			'first'       => 'Ada',
			'reviewer'    => 'Rae Viewer',
			'when'        => 'Thu, Dec 3 · 5:20 pm',
			'where'       => 'Art and Design Building, Room 120 · Table 4',
			'event_title' => 'Portfolio Review Night',
			'event_link'  => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/',
		],
	]
);

cic_email_def(
	'rev_booked_reviewer',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review booked (to the Reviewer)',
		'to'       => 'The Reviewer, when a student books a time with them (sent at once, with a calendar invite)',
		'subject'  => 'Portfolio review: {student} booked a time with you',
		'body'     => "# A student booked a time with you.\n\n{changed}\n\nHi {first}, {student} booked a review with you at {event_title}.\n\nWhen: {when}\nWhere: {where}\n\nWhat they’re sharing:\n\n{note}\n\n[Open the portfolio]({portfolio_link})\n\n~ A calendar invite is attached.",
		'vars'     => [
			'changed'        => 'What changed, when this is an updated booking (empty for a first booking)',
			'first'          => 'The Reviewer’s first name',
			'student'        => 'The student’s name',
			'when'           => 'The time booked',
			'where'          => 'Where it happens (for a Zoom review: the Event Zoom Link and the Reviewer Room)',
			'note'           => 'The note the student wrote',
			'portfolio_link' => 'Where to open the student’s portfolio: their link, or your page for the event',
			'event_title'    => 'The Review Event’s name',
		],
		'required' => [ 'student', 'when', 'note', 'portfolio_link' ],
		'sample'   => [
			'changed'        => 'Your review has moved: it is now at Thu, Dec 3 · 5:40 pm, not Thu, Dec 3 · 5:20 pm.',
			'first'          => 'Rae',
			'student'        => 'Ada Student',
			'when'           => 'Thu, Dec 3 · 5:20 pm',
			'where'          => 'Art and Design Building, Room 120 · Table 4',
			'note'           => 'A packaging case study. I’d like to know how to show the process.',
			'portfolio_link' => 'https://example.com/portfolio',
			'event_title'    => 'Portfolio Review Night',
		],
	]
);

cic_email_def(
	'rev_cancelled_student',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review cancelled by the student (to the Reviewer)',
		'to'       => 'The Reviewer, when a student cancels (with a calendar cancellation)',
		'subject'  => 'Portfolio review: {student} cancelled',
		'body'     => "# A review was cancelled.\n\nHi {first}, {student} cancelled their review with you at {when} ({event_title}). The time is open again for other students.\n\n~ A calendar cancellation is attached.",
		'vars'     => [
			'first'       => 'The Reviewer’s first name',
			'student'     => 'The student’s name',
			'when'        => 'The time that was booked',
			'event_title' => 'The Review Event’s name',
		],
		'required' => [ 'student', 'when' ],
		'sample'   => [
			'first'       => 'Rae',
			'student'     => 'Ada Student',
			'when'        => 'Thu, Dec 3 · 5:20 pm',
			'event_title' => 'Portfolio Review Night',
		],
	]
);

cic_email_def(
	'rev_cancelled_staff',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review cancelled by staff (to the student and the Reviewer)',
		'to'       => 'The student and the Reviewer, when staff cancel one review (or move it to another Reviewer, for the one it leaves), with a calendar cancellation',
		'subject'  => 'Portfolio review: your review with {reviewer} was cancelled',
		'body'     => "# A review was cancelled.\n\nHi {first}, Careers staff cancelled the portfolio review with {reviewer} at {event_title} ({when}). The time is open again.\n\n[See the Review Event]({rebook_link})\n\n~ A calendar cancellation is attached. Open times can be booked from the Review Event’s page while booking is open.",
		'vars'     => [
			'first'       => 'Their first name',
			'reviewer'    => 'The other person in the review: the Reviewer’s name for a student, the student’s name for a Reviewer',
			'when'        => 'The time that was booked',
			'event_title' => 'The Review Event’s name',
			'rebook_link' => 'The Review Event’s page, at the times to book',
		],
		'required' => [ 'reviewer', 'when', 'rebook_link' ],
		'sample'   => [
			'first'       => 'Ada',
			'reviewer'    => 'Rae Viewer',
			'when'        => 'Thu, Dec 3 · 5:20 pm',
			'event_title' => 'Portfolio Review Night',
			'rebook_link' => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/#book',
		],
	]
);

cic_email_def(
	'rev_reminder_student',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review tomorrow (reminder to the student)',
		'to'       => 'The student, the day before their review',
		'subject'  => 'Reminder: your portfolio review is tomorrow',
		'body'     => "# Your portfolio review is tomorrow.\n\nHi {first}, a reminder about your review at {event_title}.\n\nWith: {reviewer}\nWhen: {when}\nWhere: {where}\n\nHave your portfolio ready to share.\n\n[See the Review Event]({event_link})",
		'vars'     => [
			'first'       => 'The student’s first name',
			'reviewer'    => 'The Reviewer’s name',
			'when'        => 'The time booked',
			'where'       => 'Where it happens (for a Zoom review: the Event Zoom Link and the Reviewer Room)',
			'event_title' => 'The Review Event’s name',
			'event_link'  => 'The Review Event’s page',
		],
		'required' => [ 'reviewer', 'when', 'where' ],
		'sample'   => [
			'first'       => 'Ada',
			'reviewer'    => 'Rae Viewer',
			'when'        => 'Thu, Dec 3 · 5:20 pm',
			'where'       => 'Art and Design Building, Room 120 · Table 4',
			'event_title' => 'Portfolio Review Night',
			'event_link'  => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/',
		],
	]
);

cic_email_def(
	'rev_schedule_reviewer',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Your reviews tomorrow (to the Reviewer)',
		'to'       => 'The Reviewer, the day before: everyone they are meeting, with each student’s note and portfolio link',
		'subject'  => 'Your reviews tomorrow: {event_title}',
		'body'     => "# Your reviews tomorrow.\n\nHi {first}, here is who you are meeting at {event}.\n\n{schedule}\n\n[See the Review Event]({event_link})",
		'vars'     => [
			'first'       => 'The Reviewer’s first name',
			'event'       => 'The Review Event’s name, time and place',
			'event_title' => 'The Review Event’s name',
			'schedule'    => 'The list of their reviews: time, student, where, note and portfolio link',
			'event_link'  => 'The Review Event’s page',
		],
		'required' => [ 'event', 'schedule' ],
		'sample'   => [
			'first'       => 'Rae',
			'event'       => 'Portfolio Review Night · Thu, Dec 3 · 5–7 pm · Art + Design 120',
			'event_title' => 'Portfolio Review Night',
			'schedule'    => '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 12px;border-top:2px solid #13294B;"><tr><td style="padding:8px 12px 8px 0;border-bottom:1px solid #CDD2DA;vertical-align:top;white-space:nowrap;"><b>5:20 pm</b></td><td style="padding:8px 0;border-bottom:1px solid #CDD2DA;"><b>Ada Student</b><br>Art and Design Building, Room 120 · Table 4<br>A packaging case study.<br><a href="https://example.com/portfolio">Open the portfolio</a></td></tr></table>',
			'event_link'  => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/',
		],
	]
);

cic_email_def(
	'rev_link_changed',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Zoom link changed (to students and Reviewers)',
		'to'       => 'Everyone with a Zoom review at the Review Event, when staff change its Event Zoom Link',
		'subject'  => 'Portfolio review: the Zoom link changed',
		'body'     => "# The Zoom link changed.\n\nHi {first}, the Zoom link for {event} changed. Use this one:\n\n{where}\n\n[See the Review Event]({event_link})",
		'vars'     => [
			'first'      => 'Their first name',
			'event'      => 'The Review Event’s name, time and place',
			'where'      => 'The new Event Zoom Link and the Reviewer Room',
			'event_link' => 'The Review Event’s page',
		],
		'required' => [ 'event', 'where' ],
		'sample'   => [
			'first'      => 'Ada',
			'event'      => 'Virtual Portfolio Reviews · Tue, Dec 8 · 6–8 pm',
			'where'      => 'https://illinois.zoom.us/j/999 · Reviewer Room 1 (Rae Viewer)',
			'event_link' => 'https://example.com/events/portfolio-reviews/2026-12-08-virtual-portfolio-reviews/',
		],
	]
);

cic_email_def(
	'rev_event_cancelled',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review Event cancelled (to students and Reviewers)',
		'to'       => 'Everyone booked, and the approved Reviewers, when staff cancel a Review Event',
		'subject'  => 'Portfolio review: {event_title} was cancelled',
		'body'     => "# This Review Event was cancelled.\n\nHi {first}, {event} ({when}) was cancelled. Any review booked for it is cancelled too. We’re sorry about that.\n\n~ We’ll let you know about the next one.",
		'vars'     => [
			'first'       => 'Their first name',
			'event'       => 'The Review Event’s name',
			'event_title' => 'The Review Event’s name',
			'when'        => 'When it was',
		],
		'required' => [ 'event', 'when' ],
		'sample'   => [
			'first'       => 'Ada',
			'event'       => 'Portfolio Review Night',
			'event_title' => 'Portfolio Review Night',
			'when'        => 'Thu, Dec 3 · 5–7 pm',
		],
	]
);

cic_email_def(
	'rev_staff_alert',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review Event alert (to staff)',
		'to'       => 'Industry Relations (Settings › Email › Who gets notified), when an event moves or leaves the calendar, or a Reviewer cancels or withdraws',
		'subject'  => 'Portfolio reviews: staff alert, {event_title}',
		'body'     => "# A Review Event needs a look.\n\n{what}\n\n{event}\n\n[Open it in Portfolio reviews]({admin_link})",
		'vars'     => [
			'event'       => 'The Review Event’s name, time and place',
			'event_title' => 'The Review Event’s name',
			'what'        => 'What happened',
			'admin_link'  => 'The Review Event in the staff screen',
		],
		'required' => [ 'event', 'what', 'admin_link' ],
		'sample'   => [
			'event'       => 'Portfolio Review Night · Thu, Dec 3 · 5–7 pm · Art + Design 120',
			'event_title' => 'Portfolio Review Night',
			'what'        => 'The calendar now shows this event at 5:30–7:30 pm, not 5–7 pm. Nothing has changed here yet: shift every time to match, or cancel the event.',
			'admin_link'  => 'https://example.com/wp-admin/admin.php?page=cic-events&tab=reviews',
		],
	]
);

cic_email_def(
	'rev_survey',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Session Survey (to the student and the Reviewer)',
		'to'       => 'Both people, an hour after a Review Session’s Slot ends (not for a cancelled session)',
		'subject'  => 'How was your portfolio review with {other}?',
		'body'     => "# How did it go?\n\nHi {first}, thanks for taking part in {event_title}. Your review with {other} was {when}. It takes about a minute to tell us how it went.\n\n[Answer the survey]({survey_link})\n\n~ This link is only for you: please don’t forward it.",
		'vars'     => [
			'first'       => 'Their first name',
			'when'        => 'The time of the review',
			'other'       => 'The other person’s name (the Reviewer, for a student; the student, for a Reviewer)',
			'event_title' => 'The Review Event’s name',
			'survey_link' => 'Their own link to the survey',
		],
		'required' => [ 'survey_link' ],
		'sample'   => [
			'first'       => 'Ada',
			'when'        => 'Thu, Dec 3 · 5:20 pm',
			'other'       => 'Rae Viewer',
			'event_title' => 'Portfolio Review Night',
			'survey_link' => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/?survey=12&w=student&t=0123456789abcdef',
		],
	]
);

cic_email_def(
	'rev_survey_reminder',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Session Survey reminder (to whoever hasn’t answered)',
		'to'       => 'The student or the Reviewer who hasn’t answered, a day after the survey (once)',
		'subject'  => 'Reminder: how was your portfolio review with {other}?',
		'body'     => "# A quick reminder.\n\nHi {first}, we haven’t heard how your review with {other} went ({when}, {event_title}). It takes about a minute, and it helps us run better reviews.\n\n[Answer the survey]({survey_link})\n\n~ This is the only reminder we’ll send.",
		'vars'     => [
			'first'       => 'Their first name',
			'when'        => 'The time of the review',
			'other'       => 'The other person’s name',
			'event_title' => 'The Review Event’s name',
			'survey_link' => 'Their own link to the survey',
		],
		'required' => [ 'survey_link' ],
		'sample'   => [
			'first'       => 'Ada',
			'when'        => 'Thu, Dec 3 · 5:20 pm',
			'other'       => 'Rae Viewer',
			'event_title' => 'Portfolio Review Night',
			'survey_link' => 'https://example.com/events/portfolio-reviews/2026-12-03-portfolio-review-night/?survey=12&w=student&t=0123456789abcdef',
		],
	]
);

cic_email_def(
	'rev_notes_ready',
	[
		'group'    => 'Portfolio reviews',
		'label'    => 'Review Notes ready (to the student)',
		'to'       => 'The student, when their Reviewer leaves Review Notes in the survey',
		'subject'  => 'Portfolio review: notes from {reviewer}',
		'body'     => "# Your review notes are ready.\n\nHi {first}, {reviewer} left you notes after your review at {event_title}. You can read them in your account.\n\n[Read your notes]({account_link})\n\n~ Only you can see these notes.",
		'vars'     => [
			'first'        => 'The student’s first name',
			'reviewer'     => 'The Reviewer’s name',
			'event_title'  => 'The Review Event’s name',
			'account_link' => 'The Portfolio reviews tab of their account, where the notes are',
		],
		'required' => [ 'account_link' ],
		'sample'   => [
			'first'        => 'Ada',
			'reviewer'     => 'Rae Viewer',
			'event_title'  => 'Portfolio Review Night',
			'account_link' => 'https://example.com/account/#reviews',
		],
	]
);

/* ---------- Where, and the calendar invite ---------- */

/**
 * Where a Review Session happens, for emails and invites. In-person: the event's place, then the table. On Zoom: the Event
 * Zoom Link and the Reviewer's Room. This is the only place the link is shown: pages use cic_rev_where_page().
 *
 * @param array $event    The Review Event (loc, zoom).
 * @param array $reviewer The Reviewer (name, mode, room, tbl).
 */
function cic_rev_where( array $event, array $reviewer ): string {
	if ( 'zoom' === ( $reviewer['mode'] ?? 'room' ) ) {
		$link = trim( (string) ( $event['zoom'] ?? '' ) );
		return ( '' !== $link ? $link : 'Zoom link coming from staff' ) . ' · Reviewer Room ' . max( 1, (int) ( $reviewer['room'] ?? 0 ) ) . ' (' . $reviewer['name'] . ')';
	}
	$loc = trim( (string) ( $event['loc'] ?? '' ) );
	$tbl = trim( (string) ( $reviewer['tbl'] ?? '' ) );
	return ( '' !== $loc ? $loc : 'In person' ) . ( '' !== $tbl ? ' · ' . $tbl : '' );
}

/**
 * The calendar invite for a Review Session, for both people. $method is 'REQUEST' (a booking or an update) or 'CANCEL' (the
 * same UID). SEQUENCE is the session's seq: it goes up with every update and the cancellation, never down. Every text field goes through cic_ics_escape() and every name through cic_ics_param().
 *
 * @param array  $event    The Review Event (title, loc, zoom, settings.len).
 * @param array  $session  The Review Session (id, slot_ts, note, seq) with student_name and student_email.
 * @param array  $reviewer The Reviewer (name, email, mode, room, tbl).
 * @param string $method   'REQUEST' or 'CANCEL'.
 */
function cic_rev_ics( array $event, array $session, array $reviewer, string $method ): string {
	$cancel = 'CANCEL' === $method;
	$host   = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'careers.local';
	$org    = function_exists( 'cic_notify_to' ) ? cic_notify_to( 'reviews' ) : get_option( 'admin_email' );
	$org    = is_email( $org ) ? $org : 'noreply@' . $host;
	$start  = (int) $session['slot_ts'];
	$end    = $start + max( 1, (int) ( $event['settings']['len'] ?? 20 ) ) * 60;
	$where  = cic_rev_where( $event, $reviewer );
	$desc   = 'Portfolio review at ' . $event['title'] . "\nReviewer: " . $reviewer['name'] . "\nStudent: " . $session['student_name'] . "\nWhere: " . $where . ( '' !== trim( (string) $session['note'] ) ? "\nNote: " . $session['note'] : '' );
	$u      = fn( $ts ) => gmdate( 'Ymd\THis\Z', $ts );
	$lines  = [
		'BEGIN:VCALENDAR',
		'PRODID:-//Careers & Industry//Portfolio reviews//EN',
		'VERSION:2.0',
		'CALSCALE:GREGORIAN',
		'METHOD:' . $method,
		'BEGIN:VEVENT',
		'UID:rev-' . (int) $session['id'] . '@' . $host,
		'SEQUENCE:' . max( 0, (int) ( $session['seq'] ?? 0 ) ), // each change the session goes through is one higher, so a calendar keeps the latest
		'DTSTAMP:' . $u( time() ),
		'DTSTART:' . $u( $start ),
		'DTEND:' . $u( $end ),
		'SUMMARY:' . cic_ics_escape( 'Portfolio review: ' . $session['student_name'] . ' + ' . $reviewer['name'] ),
		'LOCATION:' . cic_ics_escape( $where ),
		'DESCRIPTION:' . cic_ics_escape( $desc ),
		'ORGANIZER;CN=' . cic_ics_param( 'Industry Relations' ) . ':mailto:' . $org,
		'ATTENDEE;CN=' . cic_ics_param( $reviewer['name'] ) . ';ROLE=REQ-PARTICIPANT;PARTSTAT=NEEDS-ACTION;RSVP=FALSE:mailto:' . $reviewer['email'],
		'ATTENDEE;CN=' . cic_ics_param( $session['student_name'] ) . ';ROLE=REQ-PARTICIPANT;PARTSTAT=NEEDS-ACTION;RSVP=FALSE:mailto:' . $session['student_email'],
		'STATUS:' . ( $cancel ? 'CANCELLED' : 'CONFIRMED' ),
		'TRANSP:OPAQUE',
		'END:VEVENT',
		'END:VCALENDAR',
	];
	return implode( "\r\n", array_map( 'cic_ics_fold', $lines ) ) . "\r\n";
}

/* ---------- Who and what a Review Session is, for the emails ---------- */

/** A first name for a greeting. */
function cic_rev_first( $name ): string {
	return (string) ( strtok( trim( (string) $name ), ' ' ) ?: 'there' );
}

/** A Reviewer's email address: the sign-up's, or their account's. */
function cic_rev_reviewer_email( array $rv ): string {
	$to = (string) $rv['email'];
	if ( ! is_email( $to ) && (int) $rv['user_id'] > 0 ) {
		$u  = get_userdata( (int) $rv['user_id'] );
		$to = $u ? (string) $u->user_email : '';
	}
	return is_email( $to ) ? $to : '';
}

/**
 * Everything the emails about one Review Session need: session (with the student's name and email, for the invite), event,
 * Reviewer (with a working email), the student, and where. Null when any part is gone.
 */
function cic_rev_mail_ctx( $sid ): ?array {
	$s   = cic_rev_session( (int) $sid );
	$row = $s ? cic_rev_event( $s['event_id'] ) : null;
	$rv  = $s ? cic_rev_reviewer( (int) $s['reviewer_id'] ) : null;
	$stu = $s ? get_userdata( (int) $s['student_id'] ) : null;
	if ( ! $s || ! $row || ! $rv || ! $stu ) {
		return null;
	}
	$rv['email'] = cic_rev_reviewer_email( $rv );
	$s          += [
		'student_name'  => $stu->display_name,
		'student_email' => $stu->user_email,
	];
	return [
		's'     => $s,
		'row'   => $row,
		'rv'    => $rv,
		'stu'   => $stu,
		'when'  => cic_rev_slot_label( $s['slot_ts'] ),
		'where' => cic_rev_where( $row, $rv ),
	];
}

/** The mail arguments that attach a calendar invite. */
function cic_rev_ical_args( array $c, string $method ): array {
	return [
		'ical'        => cic_rev_ics( $c['row'], $c['s'], $c['rv'], $method ),
		'ical_method' => $method,
	];
}

/** The mail arguments for one email that carries the invites of several Review Sessions (each keeps its own UID). */
function cic_rev_ical_many( array $contexts, string $method ): array {
	$ics = array_map( fn( $c ) => cic_rev_ics( $c['row'], $c['s'], $c['rv'], $method ), array_values( $contexts ) );
	return [
		'ical'        => (string) array_shift( $ics ),
		'ical_method' => $method,
		'ical_more'   => $ics,
	];
}

/** What the student's booking email says (the same words for a new booking and for an updated invite). */
function cic_rev_vars_student( array $c ): array {
	return [
		'changed'     => cic_email_block( '' ),
		'first'       => cic_rev_first( $c['stu']->display_name ),
		'reviewer'    => $c['rv']['name'],
		'when'        => $c['when'],
		'where'       => $c['where'],
		'event_title' => $c['row']['title'],
		'event_link'  => cic_rev_url( $c['row'] ),
	];
}

/** What the Reviewer's booking email says. */
function cic_rev_vars_reviewer( array $c ): array {
	return [
		'changed'        => cic_email_block( '' ),
		'first'          => cic_rev_first( $c['rv']['name'] ),
		'student'        => $c['stu']->display_name,
		'when'           => $c['when'],
		'where'          => $c['where'],
		'note'           => cic_email_note( $c['s']['note'] ),
		'portfolio_link' => cic_rev_mail_portfolio( $c['s'], $c['rv'], $c['row'] ),
		'event_title'    => $c['row']['title'],
	];
}

/** One more change an invite has gone through (the next REQUEST or CANCEL for this session outranks every earlier one). */
function cic_rev_bump_seq( int $sid ): void {
	global $wpdb;
	$t = cic_rev_tables()['sessions'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$wpdb->query( $wpdb->prepare( "UPDATE $t SET seq = seq + 1 WHERE id = %d", $sid ) );
}

/**
 * A booked Review Session changed time or place (staff moved it, shifted the event, or changed the Reviewer's room or table):
 * both people get the booking email again, queued, with an updated invite (REQUEST, the same UID and a higher SEQUENCE, so
 * their calendars update the entry instead of adding one). $changed says what changed, as the email's first line: one text
 * for both people, or [ the student's, the Reviewer's ].
 */
function cic_rev_notify_update( int $sid, $changed = '' ): void {
	if ( ! function_exists( 'cic_email_queue' ) ) {
		return;
	}
	cic_rev_bump_seq( $sid );
	$c = cic_rev_mail_ctx( $sid );
	if ( ! $c || 'booked' !== $c['s']['status'] ) {
		return;
	}
	$ical = cic_rev_ical_args( $c, 'REQUEST' );
	$for  = is_array( $changed ) ? $changed : [ $changed, $changed ];
	if ( is_email( $c['stu']->user_email ) ) {
		cic_email_queue( 'rev_booked_student', $c['stu']->user_email, [ 'changed' => cic_email_note( (string) $for[0], true ) ] + cic_rev_vars_student( $c ), $ical );
	}
	if ( '' !== $c['rv']['email'] ) {
		cic_email_queue( 'rev_booked_reviewer', $c['rv']['email'], [ 'changed' => cic_email_note( (string) $for[1], true ) ] + cic_rev_vars_reviewer( $c ), $ical );
	}
}

/**
 * Staff cancelled one Review Session: tell the student and the Reviewer, each with a cancellation for their calendar (same
 * UID). Called by the staff screen and the staff cancel route; cancelling a whole Review Event emails everyone once instead.
 */
function cic_rev_mail_staff_cancel( int $sid ): void {
	$c = cic_rev_mail_ctx( $sid );
	if ( ! $c || ! function_exists( 'cic_email_queue' ) ) {
		return;
	}
	$ical = cic_rev_ical_args( $c, 'CANCEL' );
	$link = cic_rev_rebook_url( $sid );
	if ( is_email( $c['stu']->user_email ) ) {
		cic_email_queue(
			'rev_cancelled_staff',
			$c['stu']->user_email,
			[
				'first'       => cic_rev_first( $c['stu']->display_name ),
				'reviewer'    => $c['rv']['name'],
				'when'        => $c['when'],
				'event_title' => $c['row']['title'],
				'rebook_link' => $link,
			],
			$ical
		);
	}
	if ( '' !== $c['rv']['email'] ) {
		cic_email_queue(
			'rev_cancelled_staff',
			$c['rv']['email'],
			[
				'first'       => cic_rev_first( $c['rv']['name'] ),
				'reviewer'    => $c['stu']->display_name,
				'when'        => $c['when'],
				'event_title' => $c['row']['title'],
				'rebook_link' => $link,
			],
			$ical
		);
	}
}

/** Staff moved a session: both people get an updated invite, and a Reviewer it moved away from gets a cancellation. */
add_action(
	'cic_rev_moved',
	function ( $sid, $old_reviewer, $old_slot ) {
		$now  = cic_rev_mail_ctx( (int) $sid ); // after the move: the new Reviewer and Slot
		$what = '';
		if ( $now ) {
			$was  = cic_rev_slot_label( (int) $old_slot );
			$prev = (int) $now['rv']['id'] !== (int) $old_reviewer ? cic_rev_reviewer( (int) $old_reviewer ) : null;
			$what = $prev
				? [
					'Your reviewer changed: it is now ' . $now['rv']['name'] . ' at ' . $now['when'] . ', not ' . $prev['name'] . ' at ' . $was . '.',
					'This review was moved to you: ' . $now['stu']->display_name . ' at ' . $now['when'] . ' (it was with ' . $prev['name'] . ' at ' . $was . ').',
				]
				: 'Your review has moved: it is now at ' . $now['when'] . ', not ' . $was . '.';
		}
		cic_rev_notify_update( (int) $sid, $what );
		$c   = cic_rev_mail_ctx( (int) $sid );
		$old = $c && (int) $c['rv']['id'] !== (int) $old_reviewer ? cic_rev_reviewer( (int) $old_reviewer ) : null;
		if ( ! $old || ! function_exists( 'cic_email_queue' ) ) {
			return;
		}
		$old['email'] = cic_rev_reviewer_email( $old );
		if ( '' === $old['email'] ) {
			return;
		}
		$was = [
			'rv' => $old,
			's'  => [ 'slot_ts' => (int) $old_slot ] + $c['s'],
		] + $c;
		cic_email_queue(
			'rev_cancelled_staff',
			$old['email'],
			[
				'first'       => cic_rev_first( $old['name'] ),
				'reviewer'    => $c['stu']->display_name,
				'when'        => cic_rev_slot_label( (int) $old_slot ),
				'event_title' => $c['row']['title'],
				'rebook_link' => cic_rev_url( $c['row'] ),
			],
			cic_rev_ical_args( $was, 'CANCEL' )
		);
	},
	10,
	3
);

/** Both confirmations go out at once, each with the invite (like sign-up confirmations). */
add_action(
	'cic_rev_booked',
	function ( $sid ) {
		$c = cic_rev_mail_ctx( (int) $sid );
		if ( ! $c || ! function_exists( 'cic_email' ) ) {
			return;
		}
		$ical = cic_rev_ical_args( $c, 'REQUEST' );
		if ( is_email( $c['stu']->user_email ) ) {
			cic_email( 'rev_booked_student', $c['stu']->user_email, cic_rev_vars_student( $c ), $ical );
		}
		if ( '' !== $c['rv']['email'] ) {
			cic_email( 'rev_booked_reviewer', $c['rv']['email'], cic_rev_vars_reviewer( $c ), $ical );
		}
	}
);

/** Where a Reviewer's email sends them for a student's portfolio: the link the student shared, otherwise the Reviewer's own page for the event (it opens the PDF, after the terms). */
function cic_rev_mail_portfolio( array $s, array $rv, array $row ): string {
	return '' !== (string) $s['url'] ? (string) $s['url'] : cic_rev_manage_link( $rv, $row );
}

/**
 * A Review Session was cancelled. By the Reviewer: tell the student, with a link to book another time. By the student:
 * tell the Reviewer. Either way the calendar entry is cancelled (same UID). Staff's own cancellations send nothing here:
 * cancelling one session emails through cic_rev_mail_staff_cancel(), and cancelling a whole Review Event emails everyone
 * once (rev_event_cancelled).
 */
add_action(
	'cic_rev_cancelled',
	function ( $sid, $by ) {
		if ( ! in_array( $by, [ 'reviewer', 'student' ], true ) || ! function_exists( 'cic_email_queue' ) ) {
			return;
		}
		$c = cic_rev_mail_ctx( (int) $sid );
		if ( ! $c ) {
			return;
		}
		$ical = cic_rev_ical_args( $c, 'CANCEL' );
		if ( 'reviewer' === $by ) {
			if ( is_email( $c['stu']->user_email ) ) {
				cic_email_queue(
					'rev_cancelled_reviewer',
					$c['stu']->user_email,
					[
						'first'       => cic_rev_first( $c['stu']->display_name ),
						'reviewer'    => $c['rv']['name'],
						'when'        => $c['when'],
						'event_title' => $c['row']['title'],
						'rebook_link' => cic_rev_rebook_url( (int) $sid ),
					],
					$ical
				);
			}
		} elseif ( '' !== $c['rv']['email'] ) {
			cic_email_queue(
				'rev_cancelled_student',
				$c['rv']['email'],
				[
					'first'       => cic_rev_first( $c['rv']['name'] ),
					'student'     => $c['stu']->display_name,
					'when'        => $c['when'],
					'event_title' => $c['row']['title'],
				],
				$ical
			);
		}
		// a Reviewer cancelling is news for staff, once: a withdrawal alerts once for all its sessions (cic_rev_withdrawn)
		if ( 'reviewer' === $by && 'withdrawn' !== $c['rv']['status'] ) {
			cic_rev_staff_alert( $c['row'], $c['rv']['name'] . ' cancelled their review with ' . $c['stu']->display_name . ' at ' . $c['when'] . '. The student was emailed a link to book another time.' );
		}
	},
	10,
	2
);

/* ---------- Staff alerts ---------- */

/** Queue the staff alert for a Review Event (to Settings › Email › Who gets notified › Portfolio reviews). */
function cic_rev_staff_alert( array $row, string $what ): void {
	if ( ! function_exists( 'cic_email_queue' ) ) {
		return;
	}
	cic_email_queue(
		'rev_staff_alert',
		cic_notify_to( 'reviews' ),
		[
			'what'        => $what,
			'admin_link'  => cic_admin_url( 'cic-events', 'reviews', [ 'ev' => $row['id'] ] ),
			'event_title' => $row['title'],
		] + cic_rev_event_mail( $row )
	);
}

/**
 * A Review Event moved on the calendar, or left it: tell staff (cic_rev_sync fires this once per change).
 * 'moved_applied' is an FYI (the change was applied; $info has the times it moved from and how many were booked);
 * 'moved' means it couldn't be applied yet; 'missing' needs a decision.
 */
add_action(
	'cic_rev_alert',
	function ( $id, $kind, $info = [] ) {
		$row = cic_rev_event( (string) $id );
		if ( ! $row ) {
			return;
		}
		if ( 'moved_applied' === $kind ) {
			$was = cic_rev_time( $info );
			$now = cic_rev_time( $row );
			$day = wp_date( 'D, M j', (int) $row['start_ts'], cic_ev_tz() );
			$n   = (int) ( $info['booked'] ?? 0 );
			if ( (int) $info['start_ts'] === (int) $row['start_ts'] ) {
				cic_rev_staff_alert( $row, 'The calendar changed this event’s end time: it now ends at ' . $now . ' (it was ' . $was . '). Every session starts when it did, so no one was emailed. Nothing for you to do.' );
				return;
			}
			cic_rev_staff_alert( $row, 'This event moved to ' . $day . ' · ' . $now . ' (it was ' . $was . ') to match the calendar. Availability and booked reviews moved with it, and everyone booked was emailed an updated invite' . ( $n ? ' (' . $n . ' ' . ( 1 === $n ? 'review' : 'reviews' ) . ')' : ' (no one was booked)' ) . '. Nothing for you to do.' );
		} elseif ( 'moved' === $kind ) {
			$was = cic_rev_time( $row );
			$now = cic_rev_time(
				[
					'start_ts' => $row['new_start'],
					'end_ts'   => $row['new_end'],
				] + $row
			);
			$day = wp_date( 'D, M j', (int) $row['new_start'], cic_ev_tz() );
			cic_rev_staff_alert( $row, 'The calendar moved this event: it now shows ' . $day . ' · ' . $now . ', not ' . $was . '. Nothing has changed here yet. Shift every time to match, or cancel the event.' );
		} elseif ( 'missing' === $kind ) {
			cic_rev_staff_alert( $row, 'This event is no longer on the calendar. Nothing has been cancelled: decide whether to cancel it or keep it.' );
		}
	},
	10,
	3
);

/** A Reviewer withdrew: staff are told once, however many reviews it cancelled. */
add_action(
	'cic_rev_withdrawn',
	function ( $reviewer_id ) {
		global $wpdb;
		$rv  = cic_rev_reviewer( (int) $reviewer_id );
		$row = $rv ? cic_rev_event( $rv['event_id'] ) : null;
		if ( ! $row ) {
			return;
		}
		$t = cic_rev_tables()['sessions'];
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE reviewer_id = %d AND status = 'cancelled' AND cancelled_by = 'reviewer'", (int) $reviewer_id ) );
		cic_rev_staff_alert( $row, $rv['name'] . ' withdrew from this event. ' . ( $n ? $n . ( 1 === $n ? ' booked review was' : ' booked reviews were' ) . ' cancelled and the students were emailed a link to book another time.' : 'No reviews were booked with them.' ) );
	}
);

/* ---------- The day before ---------- */

/** How far ahead of a Slot a reminder may go out. */
const CIC_REV_REMIND_AHEAD = 36 * HOUR_IN_SECONDS;

/**
 * Reminders, run every hour (cic_rev_hourly) and at 7 am (cic_acct_daily); the claims make each send happen once.
 * - Student: a booked Review Session starting within 36 hours, once its Review Event is near enough that booking has
 *   closed (or is a day away, if booking closes later than that). A booking made after the 7 am run is reminded by the next
 *   hourly one. Each session is claimed first (reminded 0 to 1 in one query) and only what a run claimed is sent.
 * - Reviewer: their schedule for the Review Event, once, after booking has closed (so the list is final). Claimed per
 *   Reviewer (scheduled 0 to 1).
 */
function cic_rev_remind(): void {
	// one run at a time (never waits): an overlapping run would send each Reviewer a partial schedule
	if ( ! cic_lock( 'rev_daily', 0 ) ) {
		return;
	}
	try {
		cic_rev_remind_run();
	} finally {
		cic_unlock( 'rev_daily' );
	}
}

/** The work of cic_rev_remind(), under its lock. */
function cic_rev_remind_run(): void {
	global $wpdb;
	if ( function_exists( 'cic_acct_opts' ) && empty( cic_acct_opts()['reminders'] ) ) {
		return;
	}
	$now = time();
	$ts  = cic_rev_tables()['sessions'];
	$te  = cic_rev_tables()['events'];
	$tr  = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT s.id FROM $ts s JOIN $te e ON e.id = s.event_id WHERE s.status = 'booked' AND s.reminded = 0 AND e.status <> 'cancelled' AND s.slot_ts > %d AND s.slot_ts <= %d ORDER BY s.slot_ts", $now, $now + CIC_REV_REMIND_AHEAD ) ) );
	foreach ( $ids as $sid ) {
		$s   = cic_rev_session( $sid );
		$row = $s ? cic_rev_event( $s['event_id'] ) : null;
		if ( ! $row ) {
			continue;
		}
		$start = (int) $row['start_ts'];
		if ( $now < min( $start - (int) $row['settings']['close_hours'] * HOUR_IN_SECONDS, $start - DAY_IN_SECONDS ) ) {
			continue; // people can still book: remind once that is settled
		}
		// claim first: only the run that flips reminded 0 -> 1 sends, so a crash or an overlapping run never sends twice
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
		if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "UPDATE $ts SET reminded = 1 WHERE id = %d AND reminded = 0", $sid ) ) ) {
			continue;
		}
		$c = cic_rev_mail_ctx( $sid );
		if ( $c && is_email( $c['stu']->user_email ) ) {
			cic_email_queue(
				'rev_reminder_student',
				$c['stu']->user_email,
				[
					'first'       => cic_rev_first( $c['stu']->display_name ),
					'reviewer'    => $c['rv']['name'],
					'when'        => $c['when'],
					'where'       => $c['where'],
					'event_title' => $c['row']['title'],
					'event_link'  => cic_rev_url( $c['row'] ),
				]
			);
		}
	}
	// Reviewers: Review Events that start soon (or are on now) and whose booking has closed
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
	$events = (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $te WHERE status <> 'cancelled' AND end_ts > %d AND start_ts <= %d", $now, $now + CIC_REV_REMIND_AHEAD ) );
	foreach ( $events as $eid ) {
		$row = cic_rev_event( $eid );
		if ( ! $row || $now < (int) $row['start_ts'] - (int) $row['settings']['close_hours'] * HOUR_IN_SECONDS ) {
			continue; // still open: the list isn't final
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
		$rids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT r.id FROM $tr r WHERE r.event_id = %s AND r.scheduled = 0 AND EXISTS ( SELECT 1 FROM $ts s WHERE s.reviewer_id = r.id AND s.status = 'booked' ) ORDER BY r.id", $eid ) ) );
		foreach ( $rids as $rid ) {
			// claim first: only the run that flips scheduled 0 -> 1 sends
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
			if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "UPDATE $tr SET scheduled = 1 WHERE id = %d AND scheduled = 0", $rid ) ) ) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table
			$sids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $ts WHERE reviewer_id = %d AND status = 'booked' ORDER BY slot_ts", $rid ) ) );
			$list = [];
			foreach ( $sids as $sid ) {
				$c = cic_rev_mail_ctx( $sid );
				if ( $c ) {
					$list[] = $c;
				}
			}
			if ( ! $list || '' === $list[0]['rv']['email'] ) {
				continue;
			}
			$rv = $list[0]['rv'];
			cic_email_queue(
				'rev_schedule_reviewer',
				$rv['email'],
				[
					'first'      => cic_rev_first( $rv['name'] ),
					'event_link' => cic_rev_manage_link( $rv, $row ),
					'schedule'   => cic_email_block( cic_rev_schedule_html( $list ) ),
				] + cic_rev_event_mail( $row )
			);
		}
	}
}

add_action( 'cic_rev_hourly', 'cic_rev_remind' );

/** One Reviewer's day as an email table: the time, the student, where, their note and portfolio link. */
function cic_rev_schedule_html( array $list ): string {
	$h = '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 12px;border-top:2px solid #13294B;">';
	foreach ( $list as $c ) {
		$time = wp_date( 'g:i a', (int) $c['s']['slot_ts'], cic_ev_tz() );
		$link = cic_rev_mail_portfolio( $c['s'], $c['rv'], $c['row'] );
		$h   .= '<tr><td style="padding:8px 12px 8px 0;border-bottom:1px solid #CDD2DA;vertical-align:top;white-space:nowrap;"><b>' . esc_html( $time ) . '</b></td><td style="padding:8px 0;border-bottom:1px solid #CDD2DA;"><b>' . esc_html( $c['stu']->display_name ) . '</b><br>' . esc_html( $c['where'] ) . '<br>' . nl2br( esc_html( (string) $c['s']['note'] ) ) . '<br><a href="' . esc_url( $link ) . '" style="color:#C84500;">Open the portfolio</a></td></tr>';
	}
	return $h . '</table>';
}

/* ---------- The Event Zoom Link ---------- */

/**
 * Save a Review Event's Event Zoom Link (staff add it by hand: there is no Zoom API). When it changes to a new link and the
 * event has upcoming Zoom reviews, everyone with one is emailed the new link with an updated invite (REQUEST, the session's
 * own UID): each student, and each Reviewer once (one invite for each of their sessions). Clearing the link tells no one.
 */
function cic_rev_zoom_set( string $event_id, string $url ): void {
	global $wpdb;
	$row = cic_rev_event( $event_id );
	$url = trim( $url );
	$new = '' === $url ? '' : esc_url_raw( $url, [ 'https' ] );
	if ( ! $row || ( '' !== $url && '' === $new ) || $new === (string) $row['zoom'] ) {
		return;
	}
	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		cic_rev_tables()['events'],
		[
			'zoom'    => $new,
			'updated' => current_time( 'mysql', true ),
		],
		[ 'id' => $row['id'] ]
	);
	if ( '' === $new ) {
		return; // taken away: there is no new link to send
	}
	$row['zoom'] = $new;
	$ts          = cic_rev_tables()['sessions'];
	$tr          = cic_rev_tables()['reviewers'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own tables
	$ids  = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT s.id FROM $ts s JOIN $tr r ON r.id = s.reviewer_id WHERE s.event_id = %s AND s.status = 'booked' AND s.slot_ts > %d AND r.mode = 'zoom' ORDER BY s.id", $row['id'], time() ) ) );
	$list = [];
	foreach ( $ids as $sid ) {
		cic_rev_bump_seq( $sid ); // the updated invite outranks the one sent before
		$c = cic_rev_mail_ctx( $sid );
		if ( ! $c ) {
			continue;
		}
		$vars = cic_rev_event_mail( $row ) + [
			'where'      => $c['where'],
			'event_link' => cic_rev_url( $row ),
		];
		if ( is_email( $c['stu']->user_email ) ) {
			cic_email_queue( 'rev_link_changed', $c['stu']->user_email, [ 'first' => cic_rev_first( $c['stu']->display_name ) ] + $vars, cic_rev_ical_args( $c, 'REQUEST' ) );
		}
		$list[ (int) $c['rv']['id'] ][] = [ $c, $vars ];
	}
	foreach ( $list as $mine ) {
		[ $c, $vars ] = $mine[0];
		if ( '' !== $c['rv']['email'] ) {
			cic_email_queue( 'rev_link_changed', $c['rv']['email'], [ 'first' => cic_rev_first( $c['rv']['name'] ) ] + $vars, cic_rev_ical_many( array_column( $mine, 0 ), 'REQUEST' ) );
		}
	}
}

/** A time opened at a full Review Event: tell the students waiting for one. */
add_action(
	'cic_rev_notify_wait',
	function ( $event_id, $user_ids ) {
		$row = cic_rev_event( (string) $event_id );
		if ( ! $row || ! function_exists( 'cic_email_queue' ) ) {
			return;
		}
		$mail = cic_rev_event_mail( $row );
		foreach ( (array) $user_ids as $uid ) {
			$u = get_userdata( (int) $uid );
			if ( ! $u ) {
				continue;
			}
			cic_email_queue(
				'rev_slot_open',
				$u->user_email,
				[
					'first'       => strtok( $u->display_name, ' ' ),
					'event_title' => $mail['event_title'],
					'event_when'  => $mail['event_when'],
					'event_link'  => cic_rev_url( $row ) . '#book',
				]
			);
		}
	},
	10,
	2
);
