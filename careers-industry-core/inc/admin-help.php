<?php
/**
 * The Help tab on each Careers & Industry screen (1.21.0): what the screen is for and how to do the common things,
 * so the forms themselves can stay short. Opens from "Help" at the top right of the screen.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Help for each screen: page => [ tab title => HTML ]. */
function cic_help_tabs() {
	$s = fn( $t ) => esc_url( cic_admin_url( 'cic-settings', $t ) );
	return [
		'cic-collections' => [
			'Home' => '<p><b>Needs attention</b> counts what’s waiting for you: Needs review (accounts, listings, jobs and proposals), Advising Requests to confirm, new Inquiries, and, while there are any, Review Events that need a look and Table Registrations. Each card opens the list.</p><p><b>Coming up</b> lists the next Events, with how many people each has, the Expo, and Advising appointments confirmed for the next three weeks. With Manage relationships, <b>My tasks</b> shows your Staff tasks that are overdue or due in the next 7 days.</p><p><b>Is everything working?</b> is one line while the job board feed, the advising calendar, email and updates all work; open it to see each. When one doesn’t, each shows, and the red line says what to fix and where. Pages and their wording are in Site Content.</p>',
		],
		'cic-accounts'    => [
			'Reviewing accounts' => '<p><b>Needs review</b> lists people waiting for an account. For each one, choose their role (and, for partners, their organization) and press <b>Approve</b> or <b>Decline</b>. An optional note goes into the email they get.</p><p>NetID students can be approved together: tick them and use <b>Approve selected</b>.</p>',
			'One person'         => '<p>Open someone from <b>All accounts</b> to change their role, major or organization, suspend them, reset their two-step verification, act on their behalf, set their own permissions, or see their activity.</p><p><b>Act as</b> signs you in as them (a banner shows the whole time). You can’t change their password, two-step verification or sharing, or delete them, that way.</p>',
			'Emails'             => '<p>The approval and decline emails, invitations and the rest are edited in <a href="' . $s( 'email' ) . '">Settings › Emails</a>.</p>',
		],
		'cic-advising'    => [
			'Requests'   => '<p>A student’s request holds the time as <b>pending</b> until you confirm or decline it, from here or from the buttons in the email you get. Confirming sends the calendar invite; declining lets you add a reply.</p><p>Unanswered requests are released automatically after the time set in <a href="' . esc_url( cic_admin_url( 'cic-advising', 'settings' ) ) . '">Advising › Settings</a>.</p>',
			'Settings'   => '<p>Weekly hours are one row per day. Add a second range for a break (for example 9:00–12:00 and 13:00–16:00). Leave a day empty when you’re not available.</p><p>The <b>calendar feed</b> is your Outlook calendar’s published ICS link (Outlook on the web: Settings › Calendar › Shared calendars › Publish a calendar, “Can view when I’m busy”).</p>',
			'Open times' => '<p>Open times are your weekly hours minus anything busy on your published Outlook calendar, minus requests already held. Change the hours, the calendar link and the booking rules in <a href="' . esc_url( cic_admin_url( 'cic-advising', 'settings' ) ) . '">Advising › Settings</a>.</p>',
		],
		'cic-events'      => [
			'Sign-ups and check-in'         => '<p>Everyone signed up for each upcoming event, with a search box and one-click check-in. <b>Download CSV</b> exports the list.</p>',
			'Illinois Design Expo'          => '<p>Each year’s Expo is made here; it is not an Event. <b>New Expo</b> can copy last year’s Sponsorship Packages. Open an Expo to change its details and packages, and to confirm or decline Table Registrations, mark them invoiced or paid, and give each a table. The organization’s members are emailed when their registration changes. <b>Download CSV</b> exports the registrations.</p>',
			'All events'                    => '<p>Every Event made on this site. <b>Upcoming</b>, <b>Past</b>, <b>Drafts</b>, <b>Cancelled</b> and <b>All</b> filter the list, and the Event Type menu narrows it to one kind. <b>Add event</b> opens the editor: write the title and description, then fill in the Details box (date, time, place, Event Type, who it’s for, sign-up and its limit). A Draft is only visible to staff; <b>Publish</b> puts it on the site. The Sign-ups column shows who has signed up out of the limit, and opens the list for check-in; for a Portfolio Reviews Event with booking it shows its Reviewers and booked reviews, and opens its Review Event. The Series column says how many dates the Event’s Series has.</p><p>Who is emailed: the person who signs up (a confirmation, a waitlist note, a note when a place opens, and the day-before reminder when reminders are on), and everyone signed up or on the waitlist when the time or place changes or the Event is cancelled. Making, publishing or duplicating an Event emails nobody. The wording is in <a href="' . $s( 'email' ) . '">Settings › Emails</a>, group Events.</p>',
			'Duplicate and Series'          => '<p>To run an Event again on another date, press <b>Duplicate</b> (in its Details box, or under its title here). The copy opens as a Draft with the same title, content, photo, place, description, Event Type, audience, sign-up and limit, outside link and booking, and the original’s times of day, but no date and nobody signed up. Give it its date and publish it. A copy of a Portfolio Reviews Event with booking gets the original’s booking settings once published, but no Reviewers, Review Sessions or Event Zoom Link.</p><p>An Event and its copies are a <b>Series</b>. On the site’s lists, the upcoming dates of a Series with the same Event Type and audience show as one entry with its dates, each linking to its own page, and signing up from that entry signs up for the first date. Each Event’s page lists the others under Other dates. Each Event still has its own page, sign-ups and emails, and changing one changes none of the others. <b>Unlink from this Series</b> in the Details box takes one out; duplicating it later starts a new Series.</p>',
			'Subscribe and Add to calendar' => '<p>The <b>Site calendar</b> (' . esc_html( function_exists( 'cic_event_cal_url' ) ? cic_event_cal_url() : home_url( '/site-calendar.ics' ) ) . ') holds every Published Event, Cancelled ones marked cancelled, and the Illinois Design Expo and its portfolio review: the title, time, place, the start of the description and the page’s address, never who signed up. Fairs &amp; Events ends with <b>Subscribe</b>, which adds it to a visitor’s calendar app, so changes and cancellations reach them on their app’s next check (about hourly), and <b>Copy the address</b>, which copies the address for an app that asks for one and says <i>Address copied.</i> An Event’s page has <b>Add to calendar</b>, which downloads that one Event.</p><p>The site neither reads from nor sends to the university’s Webtools calendar: enter an Event there by hand if you want campus reach. The Site calendar’s address can be added by hand to any other calendar that accepts a subscription address.</p>',
			'Portfolio reviews'             => '<p>Each Review Event belongs to a Portfolio Reviews Event with booking on, or is the Expo’s portfolio review. <b>Add a Review Event</b> opens a new Event with the Event Type and booking already set; publish it and its Review Event appears here, where you set its Slots and settings, approve Reviewers and run the day. Its date, time and place come from the Event: change them, or cancel it, on the Event (<b>Edit the Event</b>), and everyone booked gets an updated invite or is told. The Expo’s is moved and cancelled with the Expo.</p><p>A Reviewer on one date of a Series can press <b>Save and copy to the other dates</b>: they are signed up for the Series’ other dates that are Published, not Cancelled, still to come and have booking, offering the same times of day wherever those dates have them. An Event unlinked from the Series or Cancelled is left alone.</p>',
			'Changing and cancelling'       => '<p>While people are signed up for a Published Event that has not passed, the Details box says how many. Changing the date, time or place of such an Event emails each of them once, and their sign-ups move with it; changing only the title or the description emails nobody, and a change to a Draft, Past or Cancelled Event emails nobody. Raising the limit moves people off the waitlist. Sign-up can’t be turned off while people are signed up. An Event that has passed can’t be given a new date while people are signed up for it: make a new Event for the new date.</p><p><b>Cancel</b> asks first, saying how many people will be emailed, then emails each of them and takes the Event off the lists; its page stays and says Cancelled. <b>Restore</b> is offered only when nobody was emailed. A Published Event that has not passed and has people signed up can’t be switched to Draft or moved to the Trash: cancel it instead. A Past or Cancelled Event can be moved to the Trash. Deleting an Event with sign-up records permanently, from the Trash, asks first and deletes the records too.</p><p>For a Portfolio Reviews Event with booking, the people are those booked, reviewing or on the waitlist: a new time or place sends each booked student and their Reviewer an updated invite (one, when both change in one save), Cancel emails them, and while there are any it stays Published. While anyone is reviewing, booked or on its waitlist, booking stays on and the Event Type stays; once it has Reviewers or Review Sessions it can’t switch between all-day and set times, and once it has passed it can’t be given a new date: make a new Event for the new date. Deleting it permanently deletes its Review Event, Reviewers and Review Sessions too.</p>',
		],
		'cic-reports'     => [
			'Reports' => '<p>Counts of accounts, sign-ups, advising and inquiries for a date range, with a CSV download. The <b>Activity log</b> records approvals, edits and sign-ins, newest first.</p>',
		],
		'cic-jobs'        => [
			'Jobs'                 => '<p><b>Active</b> lists the jobs on the job board now: the job feed’s and, labeled Partner, the partner jobs you approved (manage those in Partners › Proposals). Each time the site reads the feed, a new posting is added, a changed one is updated, one that left the feed moves to <b>Closed</b> with the day it closed, and one that comes back is Active again. A failed or empty feed changes nothing. The text comes from the feed, so it can’t be edited here, but <b>Hide from the board</b> keeps a job off the board until you choose <b>Show on the board</b>. Closed jobs are kept.</p><p>With Manage relationships, <b>Saved</b> lists the jobs students saved from the job board, by Organization, with a CSV download, and <b>New prospects</b> lists the employers in today’s job feed that aren’t Organizations yet, each with <b>Add as prospect</b>. <b>Settings</b> is where the job board reads its postings: the GitHub repository and its feed file.</p>',
			'Application tracking' => '<p>What students are applying to, from the application tracker on their account page. <b>By job</b> lists each job with whether it is Active or Closed on the board, and how many students have it at each stage (Saved, Applied, Interviewing, Offer, Closed); open a job’s student count to see who, with their program, graduation year, stage and date. Roles students typed in themselves are grouped by company and role and marked <b>Added by students</b>. <b>By student</b> lists each student with how many applications they track and the furthest stage they reached. Alumni keep their tracker, so they are listed too, marked Alum. The search and the filters narrow both. Students’ notes are never shown.</p>',
		],
		'cic-pathways'    => [
			'Pathways' => '<p>Everything the public Pathways page shows, one major at a time. <b>Pathways and Role Titles</b> lists each Pathway in the page’s order: <b>▲</b> and <b>▼</b> move it, <b>Show Role Titles</b> lists its Role Titles for this major, and <b>Add a Role Title here</b> starts one already in that Pathway. <b>Industries</b> lists the major’s Industries. Choose any name to edit it. A Pathway with Role Titles can’t be deleted: move them to another Pathway first.</p>',
		],
		'cic-settings'    => [
			'Settings' => '<p>Settings for the whole site, one tab each: accounts and sign-in (Accounts), who the Administrators are and what each group may do (Administration), emails, analytics, personal data and the guides’ layouts. A feature’s own settings are with the feature: Advising › Settings, Inquiries › Settings, Jobs › Settings, Partners › Settings, and Portfolio reviews’ Expertise Areas and Session Survey.</p>',
			'Emails'   => '<p><b>Settings › Emails</b> lists every email the site sends. Open one to change its wording; click a placeholder like <code>{first}</code> to add it. <b>Preview</b> and <b>Send me a test</b> use the wording in the form; nothing changes for anyone until you press <b>Save</b>. <b>Back to the original</b> undoes your changes.</p><p>A blank line starts a paragraph, <code># </code> makes the heading, <code>**words**</code> are bold, <code>[words](address)</code> is a link, and a line of only links shows them as buttons.</p>',
		],
	];
}
add_action(
	'current_screen',
	function ( $screen ) {
		$page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen is open
		$tabs = cic_help_tabs()[ $page ] ?? null;
		if ( ! $tabs || ! is_admin() ) {
			return;
		}
		$i = 0;
		foreach ( $tabs as $title => $html ) {
			$screen->add_help_tab(
				[
					'id'      => 'cic-help-' . $page . '-' . ( $i++ ),
					'title'   => $title,
					'content' => $html,
				]
			);
		}
		$screen->set_help_sidebar( '<p><b>More help</b></p><p>The Careers &amp; Industry README files in the repository describe every screen.</p>' );
	}
);
