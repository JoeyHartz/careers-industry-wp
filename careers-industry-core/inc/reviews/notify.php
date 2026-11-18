<?php
/**
 * Portfolio reviews: the emails. Each is defined here and sent with cic_email() or cic_email_queue(), so staff can edit
 * the wording in Settings › Email (see inc/emails.php). More are added as the parts that send them are built.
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

/** The Reviewer cancelled (or withdrew): tell the student, with a link to book another time. */
add_action(
	'cic_rev_cancelled',
	function ( $sid, $by ) {
		if ( 'reviewer' !== $by || ! function_exists( 'cic_email_queue' ) ) {
			return;
		}
		$s   = cic_rev_session( (int) $sid );
		$stu = $s ? get_userdata( (int) $s['student_id'] ) : null;
		$rv  = $s ? cic_rev_reviewer( (int) $s['reviewer_id'] ) : null;
		$row = $s ? cic_rev_event( $s['event_id'] ) : null;
		if ( ! $stu || ! $rv || ! $row ) {
			return;
		}
		cic_email_queue(
			'rev_cancelled_reviewer',
			$stu->user_email,
			[
				'first'       => strtok( $stu->display_name, ' ' ),
				'reviewer'    => $rv['name'],
				'when'        => cic_rev_slot_label( $s['slot_ts'] ),
				'event_title' => $row['title'],
				'rebook_link' => cic_rev_rebook_url( (int) $sid ),
			]
		);
	},
	10,
	2
);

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
