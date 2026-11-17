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
