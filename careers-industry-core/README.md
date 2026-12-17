# Careers & Industry Core (plugin)

This plugin holds the data and logic for the Careers & Industry site. Pair it with the **Careers & Industry** theme.
Everything is under **Careers & Industry** in the WordPress admin menu.

**Database:** MySQL 5.7 or later, or MariaDB 10.0.2 or later. Some changes, such as moving an Event's sign-ups to a new start, hold more than one named lock at a time (`GET_LOCK`, nested), which older versions can't do.

## Where things are in WordPress

The program's menus come first, in the order of the work, then a divider and WordPress's own menus. Posts and Comments are hidden: the site publishes neither.

- **Home**: what needs you today. **Needs attention**: a card for each list that waits for staff (Needs review, Advising Requests, new Inquiries, and while there are any, Review Events that need a look and Table Registrations), each opening the list. **Coming up**: the next Events with how many people each has, the Expo and Advising appointments; beside it **My tasks** (for people with Manage relationships: their Staff tasks overdue or due this week). **Is everything working?**: the job feed, the advising calendar, email and updates, one line while all of them work. Editors without the Administrator role see a link to Site Content. An Administrator's account page on the site opens on the same Needs attention, Coming up and My tasks, from the same data.
- **Accounts**: All accounts (where the menu opens) · Needs review · Invitations · Graduating.
- **Partners**: Organizations (one list for every Administrator; each Organization opens its own page) · Proposals (jobs and proposals Organizations send) · Settings (the switch for the Relationships module). Contacts, Tasks and Import and export join it for people with Manage relationships, and the list and each Organization's page then show the relationship too.
- **Knowledge** (for people with Manage relationships): the Knowledge pages.
- **Jobs**: Active (the jobs on the job board now: the job feed's, with Hide from the board for each, and the approved partner jobs) · Closed (the feed's jobs that left it, with the day each closed) · Saved (the jobs students saved from the job board, by Organization, with CSV) · New prospects (employers in today's job feed that aren't Organizations yet, each with Add as prospect), both for people with Manage relationships · Application tracking (what students are applying to, from their application trackers: by job, with how many at each stage and who, or by student; never their notes) · Trends (Skills, Timing and Pay: what employers ask for, when they hire and what the jobs pay, read from the job board feed repository's report files, filtered by program and industry) · Settings (where the job board reads its postings). Without Manage relationships, Jobs is Active, Closed, Application tracking, Trends and Settings.
- **Events**: All events (make and change Events: see Events below) · Sign-ups and check-in · Portfolio reviews (with Expertise Areas and Session Survey under it) · Illinois Design Expo (each year's Expo, its Sponsorship Packages and Table Registrations: confirm or decline, payment, table, CSV; the logo shows from the organization) · Plan templates (for people with Manage relationships).
- **Advising**: Requests (waiting to confirm, upcoming appointments and open times) · Settings (hours, calendar link, booking rules).
- **Inquiries**: Inbox (messages from the contact form) · Settings (recipients, topics, confirmation email).
- **Site Content** (what the pages show): Overview (its screens, Edit the site: a link to each page's editor and the site-wide wording, the Collections, and Recently changed) · Pages · Featured portfolios · Pathways (one screen, by major, for the Pathways with their Role Titles and the Industries: Move up and Move down set the Pathways page's order, and Add a Role Title here starts one in that Pathway; `inc/pathways-admin.php`) · Majors · Menus, and the theme's Site messages, Page snapshots and Convert pages.
- **Reports**: Reports (with CSV) · Activity log.
- **Settings** (for the whole site): Accounts (accounts and sign-in) · Administration (Administrators and Permissions) · Emails · Analytics · Personal data · Guides (when the theme is on).

Menus are registered in `inc/admin-menu.php`. Old addresses (`cic-signups`, `cic-site`, the Accounts, Partners and Settings tabs that moved, and the theme's old Appearance pages) redirect to the new ones. So do the Pathways, Role Titles and Industries lists when opened with nothing but their post type in the address (`edit.php?post_type=ci_pathway`, `ci_role`, `ci_industry`): they open Site Content › Pathways. With more in the address (the Trash, a search) the list stays. The header's account menu on the site lists the same tabs as the person's account page (`cic_account_tabs()` in `inc/accounts/rest.php`).

## Feeds

| Settings page | What it reads | Notes |
|---|---|---|
| **Job Board** | `postings.json` from `github.com/JoeyHartz/design-job-board-feed` | Accepts a repo link, a GitHub file link, or a direct JSON link. Refreshed every 10 min in the background and cached. Keeps a last good copy of the same feed address for up to a day if GitHub is down. Each good read is imported: every posting is stored as a private `ci_job` record, Active while it is in the feed and Closed (kept, with the date) once it leaves; a failed or empty read changes nothing, so the board keeps its jobs while GitHub is down. The stored Active jobs are served at `/wp-json/ci/v1/jobs`. |
| **Advising** | Your published Outlook calendar (ICS, busy times only) | See below. |

## Events

Events are made and kept on the site (1.48.0); nothing is read from the university's Webtools calendar any more. Each is a post of the private type `ci_event`, edited in the block editor: its facts in the **Details** box, its free area in the content, its photo as the featured image. Staff do this in **Events › All events** (Add event, Upcoming, Past, Drafts, Cancelled, All, a filter by Event Type, a Series column and filter, Duplicate on each row, and a Trash link while any is trashed). How to use it is in [docs/editing.md](../docs/editing.md#events).

- **Details:** date (and end date), from and to in Chicago time or all day, place, description, Event Type (Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips or none), audience (students, partners or both), sign-up on or off and its limit, booking (a Portfolio Reviews Event only, 1.50.0), and an outside link. Publishing with Details that are refused (no date, an end before the start) keeps the Event a Draft and says why, in the Details box and as an editor notice.
- **States:** a **Draft** only staff see; **Published** on the lists and its own page; **Past** once it has ended: its page stays, it leaves the lists and takes no sign-ups; **Cancelled** (1.49.0) once staff cancel it: its page stays and says *Cancelled*, it leaves the lists and takes no sign-ups (Cancelled wins over Past). A trashed Event's page is not found; restoring it brings it back as it was.
- **Lists:** every upcoming Published Event without a password (cached for 10 minutes, and cleared whenever an Event or its photo changes), as the lists show it at `/wp-json/ci/v1/events`: the Events of a Series with the same Event Type and audience as one entry, under the earliest, with its first three dates and how many more; and the current Expo, while it is public and still to come, as one entry linking to its page with no sign-up. Fairs & Events lists them all (the Expo only there); each type page lists its Event Type. An Event's page lists the other dates of its Series that are Published, to come and without a password, under *Other dates*. An Event with a password is in no list and has no sign-up, and its page shows WordPress's password form in place of its details until the password is given. Sign-up, the account page and the staff screens read one row per Event. The Portfolio Reviews page lists the Expo's Review Event first; an Event with booking is listed once, as its Event.
- **Pages and addresses:** `<Event Type's page>/<title>-<YYYY-MM-DD>/` (directly under Fairs & Events with no Event Type); the same title on the same day gets `-2`. A new title, date or Event Type changes the address, and every earlier one redirects to it (301). A real page at that path wins. Without pretty permalinks, `/?ci_event=<address>`.
- **Sign-up:** any approved account allowed to sign up for events (Settings › Administration) can sign up from the lists, or on the Event's own page with the same button (1.49.0), until the Event starts; a full Event takes a waitlist.
- **Changing an Event people signed up for (1.49.0):** for a Published Event that has not passed, the Details box says how many will be emailed. A new date, time, all-day or place on a Published Event that has not passed moves their sign-ups with it and emails each once (*Changed:*, new and old details); a new title or anything else emails nobody, but their account shows it. A Draft, Past or Cancelled Event emails nobody. A higher limit moves the waitlist up; sign-up can't be turned off while people are signed up. An Event that has passed can't be given a date still to come while people are signed up for it (*This Event has passed and people were signed up for it. Make a new Event for the new date.*); with nobody signed up it can. A refused save shows what was typed until a save goes through.
- **Cancelling (1.49.0):** **Cancel** on a Published Event that has not passed opens a confirmation naming the Event, its date and how many people will be emailed; it emails each once (*Cancelled:*) and closes their sign-ups. **Restore** only when it emailed nobody. A Published Event that has not passed and has people signed up can't leave Published any other way (Draft, Pending, Private, scheduling, Trash): staff are told to cancel it. A Past or Cancelled Event can be moved to the Trash. **Delete Permanently** of an Event with sign-up records asks first and deletes them with it; Empty Trash keeps such Events (and those with Reviewers or Review Sessions) and says how many (*N Events with sign-up or review records were kept.*).
- **Booking (1.50.0):** a Portfolio Reviews Event with **Students book Review Sessions (booking)** on owns a Review Event (Reviewers, Slots, Review Sessions, waitlist), made when it is Published (**Add a Review Event** on Events › Portfolio reviews starts one). Booking replaces sign-up, and its booking area is on the Event's page. The Review Event takes the Event's title, place, description and time and keeps its ID when the Event moves, so every booking and personal link stays good; when the time or the place changes, booked students and their Reviewers get updated invites (one each when both change in one save; a new title emails nobody). With a Reviewer, a Review Session or anyone on its waitlist, booking stays on and the Event Type stays (*This Event has Reviewers, Review Sessions or people on its waitlist, so booking stays on and it stays a Portfolio Reviews Event. Cancel the Event instead.*); with a Reviewer or Review Session all-day can't be switched, and once it has passed it can't be given a date to come (*This Event has passed and has Reviewers or Review Sessions. Make a new Event for the new date.*); while people are booked, reviewing or waiting, the Event can't leave Published, and **Cancel** emails them through the Portfolio review cancellation. Delete Permanently deletes the Review Event and its records too. A Reviewer's **Save and copy to the other dates** signs them up for the Review Events of the Series' other Events that are Published, not Cancelled, still to come and have booking, at the same times of day where those dates have such a Slot (the Expo's Review Event keeps matching its other dates by uid). How to use it is in [docs/editing.md](../docs/editing.md#portfolio-reviews).
- **Duplicate and Series (1.51.0):** **Duplicate** (the Details box, or a row of All events; staff only) makes a Draft copy with the same title, content, photo, place, description, Event Type, audience, sign-up and limit, outside link and booking, the original's times of day already in the form, no date, nobody signed up and its own key; it publishes only once given a date. A copy of an Event with booking gets the original's booking settings (not its Event Zoom Link) when its Review Event is made on publishing, and none of its people. An Event and its copies are a **Series** (post meta `cic_ev_series`); **Unlink from this Series** takes one out, and duplicating an unlinked Event starts a new Series. Each Event keeps its own page, sign-ups and emails.
- **The Site calendar (1.51.0):** `<home>/site-calendar.ics` (`/?ci_calendar=1` without pretty permalinks; a real page or file there wins) is one calendar for everyone: every Published Event until 30 days after its end, a Cancelled one with `STATUS:CANCELLED` for 30 days after it was cancelled (the others carry `STATUS:CONFIRMED`), and the current Expo from when it is public until 30 days after it (all day, linking to the Expo page) with its Review Event at its own times. Each entry has a fixed `UID` (`<Event key>@<host>`; the Expo `site-expo-<id>@<host>` and its Review Event `site-expo-<id>-review@<host>`, which stay when the Expo moves), so an edit updates subscribers' copies; the title, times (UTC, or dates for all day), place, the first 300 characters of the description and the page's address; no people, no free area. Never a Draft, scheduled, private or trashed Event. Sent with `Cache-Control: public, max-age=900` and rebuilt after any Event changes or a type page moves; it asks calendar apps to check hourly. Fairs & Events ends with **Subscribe** (`webcal://`) and **Copy the address** (a link to its https address that copies it to the clipboard and says *Address copied.*; without a clipboard it opens the address). An Event's page, while Published and neither Cancelled nor Past, has **Add to calendar**: `<its address>?ics=1` downloads that one Event as `<slug>.ics` (the address answers for any Published Event and is not found for any other, staff included). Nothing is sent to the Webtools calendar.
- **Upgrading to 1.48.0** clears, once, what the Webtools calendar left: every event sign-up, every Review Event made from it with its records (the Expo's stay), and the calendar's settings, cached copies and refresh task.

## Advising scheduler

How it works:

- **Open times:** students see open times for the next 14 days, built from your published Outlook calendar and the weekly hours you set.
- **Blocking statuses:** Busy, Away and Tentative block time by default. Free never does.
- **A request:**
  1. Holds the time as **pending**.
  2. Emails you **Confirm** and **Decline** links (signed, single-use).
  3. Emails the student that it isn't confirmed yet.
- **On confirm:** you and the student both get a **calendar invite**. Accept yours so the time shows as busy.
- **Release:** requests nobody answers are released automatically, after 48 hours or 2 hours before the slot.
- **One at a time:** an email address can have one request waiting for confirmation; the check runs inside the booking lock, so two sent at once can't both get through. The emails go out once the lock is released.
- **If the calendar can't be read:** the last good copy of the same calendar address stands in for up to 6 hours; after that (or with none) students see the backup Bookings link and the Overview shows the feed as failed. A repeating event whose rule the reader doesn't follow (for example a yearly event on "the first Tuesday of November", or a monthly one with BYSETPOS) counts as a failed read and is named in the status, rather than being put on the wrong days. A visitor's page never reads the calendar itself; the background task does.
- **Admin page:** shows a 14-day grid (open / busy / pending / confirmed) and the request list, with Confirm, Decline and Cancel buttons.

**Settings:**

- calendar link and refresh time
- which statuses block time
- weekly hours per day, e.g. `9:00-12:00, 1pm-4pm`
- blocked dates (a line with a date that doesn't exist, like `2026-13-01`, isn't saved, and you're told which)
- length, start interval, buffer, lead time, window, daily limit
- in-person room, virtual meeting link
- topics, and whether bookings are limited to @illinois.edu emails
- meeting topics

**Who books what:**

- **Career advising** (the Career Advising page) is for students, and for anyone signed out with an @illinois.edu email. Signed-in faculty are refused, and employer partners, community partners and alumni are refused and pointed to meetings.
- **Meetings** (the Start an Inquiry page, in their own numbered section, **Book a meeting**, under Write to us) are for signed-in employer partners, community partners and alumni only. They work exactly like advising: the same open times, hold, Confirm / Decline links, invites, release and account controls, from any email address and with the person's organization. Meetings and advising share the hours and the daily limit, so the two can't double-book. They're marked **Meeting** in the request list, and their 11 emails are their own group, **Meetings**, in Settings › Emails. Signed out, the inquiry page offers to sign in instead.
- **Inquiries** are for signed-out visitors, employer partners, community partners and alumni. Signed-in students and faculty see a note instead of the form (students get a link to career advising), the server refuses their inquiries, and their accounts have no inquiries list.
- Who may book which is `cic_adv_can_book()` (inc/advising.php); who may send inquiries is `cic_inquiry_allowed()` (inc/contact.php).
- email names and addresses
- the backup Bookings link
- how long requests are kept

**Invites:** set *Invites come from* to a shared or site mailbox, not your own address. Then use **Send me a test invite** to check delivery.

**Virtual meetings:** WordPress can't create a new Teams meeting without a Microsoft login. Virtual meetings use your fixed personal meeting link instead.

## Collections

Each collection uses a simple form, not the block editor.

| Collection | Shows on | Fields |
|---|---|---|
| Featured portfolios | Portfolio › Student portfolios | name, Major, year, link, format, length, featured work, cover (featured image) |
| Pathways | Pathways, and its own page | name, Major (one or both), order; for its page: Show its page, Page address, summary, What the work is, skills, photo |
| Role Titles | Pathways | title, Pathway for ID, Pathway for GD (these set the Major), level, industries |
| Industries | Pathways, and its own page | name, Major, one-line description; for its page: Show its page, Page address, longer description, photo |

**Starter content:**

- Pathways, Role Titles and Industries come pre-filled with those from the site.
- A Pathway that still has Role Titles can't be moved to the trash or deleted: move its Role Titles to another Pathway first.
- **Pathway and Industry pages:** each can have a public page under the Pathways page, shown once "Show its page" is on. It adds the Role Titles, the linked Industries or Pathways (from each Role Title's Related industries) and, for an Industry, the Listed organizations in it (a Prospect is skipped). Names link to the page wherever they appear, and students can tick "I'm interested" on it.
- The five current partners are added as Organizations that are Listed and In the Strip, with no Members.
- A sample draft is added for Featured portfolios. Drafts never appear on the site: replace its details, then publish once you have the person's consent by email.

Employers, Community Partners and Alumni are no longer collections. Those pages are built from **Organizations** (Organizations) and Public Alumni Profiles. See "Organizations on the public pages" below.

## Other

- **Inquiries:** the "Start an inquiry" form emails the address in **Inquiries › Settings** and saves a copy in **Inquiries › Inbox**. It has spam protection (a hidden field and a rate limit).
  - Each inquiry has a status (**New**, **Replied**, **Closed**). The menu shows how many are New. The list shows who wrote and about what, filters by status, and has **Reply by email** and **Mark replied/closed** on each row (and as bulk actions). Opening one shows its details and message.
- **Inquiries › Settings:** the public contact email, where inquiries go, the inquiry topics, and the confirmation email.
- **Portfolio reviews › Expertise Areas** and **Portfolio reviews › Session Survey:** the areas Reviewers and students pick from, and the short survey after a Portfolio review.
- **Settings › Emails:** the "From" name and address, who gets notified, and every email's wording (see Emails below).
- **Home:** what needs attention, the status of the job feed and the advising calendar, and a check that email (SMTP) is set up.

## Security

- **Headers** on every page: no framing by other sites, no content-type guessing, a strict referrer policy, camera, microphone and location off, and HSTS on https.
- **XML-RPC is off**, and anonymous visitors can't list user names (`/wp-json/wp/v2/users`, `?author=`, the user sitemap and oEmbed author fields). Only people who can list users (Administrators) can change an account through `/wp-json/wp/v2/users`; everyone else changes their details on their account page, and may write only `meta` or `locale` to their own account there (the block editor saves its preferences that way). A partner's or alum's email changed any other way has to be confirmed again.
- **wp-login.php:** after 10 wrong passwords from one connection, sign-in pauses for 15 minutes (signing in successfully doesn't reset the count); a wrong user name and a wrong password get the same message.
- **Rate limits** count per account where a person is signed in, and per connection otherwise. A connection is the visitor's address as the web server sees it (`REMOTE_ADDR`); forwarded headers are never trusted on their own. Behind a reverse proxy or CDN every visitor would share the proxy's address, so set the real one in one place with the `cic_client_ip` filter, trusting the header only from your proxy, for example in a small must-use plugin:

  ```php
  add_filter( 'cic_client_ip', function ( $ip ) {
  	// Only when the request came through your proxy (its address here). Take the LAST X-Forwarded-For entry: your
  	// proxy appends the address it saw to whatever the visitor sent, so the earlier entries are the visitor's own
  	// words and trusting them would give anyone a fresh limit per made-up header. (Behind two proxies, the
  	// second-to-last; behind a CDN, use the CDN's own header, trusted only from the CDN's addresses.)
  	if ( $ip === '10.0.0.5' && ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
  		$hops = array_map( 'trim', explode( ',', $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
  		return end( $hops );
  	}
  	return $ip;
  } );
  ```
  The wp-login.php limit, the sign-up, sign-in and reset limits and the Turnstile check all read it.
- **Site sign-in** (partners and alumni) doesn't reveal which emails have accounts: Illinois addresses are sent to NetID from the address alone, and other staff accounts are only told to use the site-account sign-in after the right password.
- **Public forms** can't be used to flood someone's inbox: the inquiry confirmation goes to one address at most 2 times a day (100 a day site-wide), and advising requests 3 times a day per address (60 site-wide), on top of the per-connection limits.
- **Advising email links:** Confirm, Decline and Cancel each open a page with a button, so a mail scanner opening the link can't act on it.
- **Links from feeds and saved content** are drawn only if they're web, email, phone or same-site addresses (never `javascript:`). Feeds are fetched with `wp_safe_remote_get`, which refuses local and private addresses.
- **Compression and caching (.htaccess):** on Apache and LiteSpeed the plugin adds a marked block (gzip, browser caching for fonts, images, scripts and styles, and `xmlrpc.php` denied) the first time an Administrator opens the dashboard after an update. It checks that the home page still loads and takes the block out if not. **Settings › Accounts › Setup check** shows its state and turns it on or off.
- **Setup check** also flags `DISALLOW_FILE_EDIT`; add `define( 'DISALLOW_FILE_EDIT', true );` to wp-config.php.
- Secrets (GitHub token, Turnstile secret) live only in wp-config.php.

## Accounts (Illinois NetID)

Students and faculty sign in with their NetID through the **Shibboleth** plugin. Settings: **Settings › Accounts**.

- **Shibboleth plugin settings:** username and email = `eppn`; **User › Automatically Create Accounts** on; **Update User Roles** off. The setup check on the Settings tab confirms these.
- **New accounts:** anyone with a NetID can sign in. Their account starts as **Pending**; they choose Student (with major and graduation year) or Faculty and agree to the privacy notice and terms of use. Industry Relations gets an email, and approves or declines on the **Needs review** tab. People are emailed either way.
- **Roles:** `ci_pending`, `ci_student`, `ci_faculty`, plus WordPress Administrator. Only Administrators can open the WordPress dashboard; everyone else goes to **Your Account**.
- **Preview mode:** until **Accounts** is switched on in Settings, visitors don't see Sign in. Anyone already signed in sees everything, so you can test.
- **Coming Soon mode:** Settings › Accounts › **Coming soon** (off by default). While it's on, only Approved accounts, Administrators and Editors can use the site; everyone else gets a coming-soon page with a link to sign in, or, signed in and waiting for approval, a line saying so and Sign out. Sign In, Create an Account, the privacy notice and terms of use, a signed-in person's own account page, and the links the site emails to one person, once their token checks out, stay open; the open pages and the account page carry none of the site's data (no Expo, Events, site data or menu in their `window.CI`), and only when their address asks for nothing else (`?p=`, `?page_id=` and the like get the coming-soon page). Turn it off to open the site to everyone. The site's REST routes are closed too, except the ones sign-in, sign-up and the one-person links use (a table in `cic_soon_rest_routes()`, where a new route under `ci/` starts closed), and WordPress's feeds, embeds, sitemaps and oEmbed links are closed. Developer notes: [docs/developing/coming-soon.md](../docs/developing/coming-soon.md).
- **Students:** profile, resume and portfolio PDFs, sharing consent (recorded with date and wording version), saved jobs, application tracker, deleting their account, and managing what they've sent:
  - **Events:** sign up, join a waitlist, or cancel, right on the Events tab.
  - **Advising** (students; meetings for partners and alumni): change the time (the old time is cancelled and the new one waits for your confirmation) or cancel.
  - **Inquiries** (partners and alumni): read what they sent and add a follow-up, which is emailed to the inquiry address with Reply-To set to them.
- **Private files:** stored outside the web folder (`cic-private` next to the WordPress folder; set `CIC_PRIVATE_DIR` in `wp-config.php` to choose another place). Links last 10 minutes, work only for the owner and Administrators, and every opening by someone else is logged.
- **Event sign-ups:** set a limit or turn sign-up off (while nobody is signed up) in each Event's Details box (Events › All events). Full events take a waitlist; when someone cancels, or the limit is raised, the next person moves up and is emailed. Reminders go out the day before (not for a Cancelled Event). A change of time or place, and a cancellation, email everyone signed up (see Events above). **Event Sign-ups** lists people, check-in and a CSV.
- **Seniors** (graduating this year) are asked to add a personal email: a banner, and an email in March, April and May.
- **Privacy notice and terms of use** are the pages `/privacy-notice/` and `/terms-of-use/`. After changing them, use **Ask everyone to agree again** in Settings.
- **Activity:** sign-ups, approvals, file views and changes are logged; logs and declined accounts are deleted after 90 days.

## Partners, alumni and faculty tools (stage 2)

- **Partner and alumni sign-up** (Join page, `/join/`): email and password, then they confirm their email (link works 24 hours), set up two-step verification (an authenticator app, or a code by email), and wait for approval. They always sign in on the Sign in page; wp-login.php refuses them, so 2FA can't be skipped.
- **Invitation only until you switch it on:** Settings › Accounts › Partner and alumni sign-up. While it's off, the Join page works only from an invitation link.
- **Bot check:** sign-up, sign-in and password reset use Cloudflare Turnstile once `define( 'CI_TURNSTILE_SECRET', '…' );` is in wp-config.php, plus a hidden trap field and attempt limits. Five wrong passwords or codes within 15 minutes of each other lock an account for 15 minutes.
- **Analytics (PostHog):** off until you enter a project API key in Settings › Analytics, after the university approves it in writing. To switch it on, in this order:
  1. Create the project in PostHog's US region.
  2. In the project's settings, keep events for 1 year and recordings for 30 days (the privacy notice says so).
  3. Paste its project API key (starts with phc_) and Project ID in Settings › Analytics, and add `define( 'CI_POSTHOG_PERSONAL_KEY', '…' );` to wp-config.php: a personal API key with the person:write scope, so that Erasure and deleting an account delete the person from PostHog too.
  4. Edit the live Privacy page (Pages › Privacy Notice) to the new wording: the plugin writes that wording only on a new site, so a site that already has the page keeps the old one until you edit it. The six changes to paste are in `docs/editing.md`, "Add the PostHog wording to the Privacy Notice by hand".
  5. Settings › Accounts › **Ask everyone to agree again**.
- **Passwords:** 12+ characters with a capital, a lowercase letter, a number and a symbol (shown as people type). Reset links last 2 hours and go out through the mail queue ahead of other mail (within a few minutes), at most 3 a day to one address; asking again within 10 minutes of a link sends nothing new, so nobody can void a link on its way, and after that a new link replaces the old one. A lost 2FA device is reset by an emailed link (30 minutes, once), and the owner is told.
- **Organizations** (Organizations): partners belong to one; colleagues must use one of its email domains; every member manages its jobs and proposals; "Left the organization" removes access and keeps what it submitted. Sign-ups with a personal email (Gmail and so on) are linked to an organization by you.
- **Alumni → Employer Partner:** alumni confirm a work email and you approve it a second time; then they can post jobs and propose sponsored projects.
- **Invitations:** faculty invite employers, community partners, alumni and students; partners invite colleagues at their domain; alumni invite alumni. The inviter is emailed when the person joins and when they're approved. A link works once, and only for the address it was sent to. Inviting someone who already has an account looks the same to the inviter, but sends them nothing.
- **Jobs:** faculty and partners submit jobs; once approved they join the job board feed until their apply-by date or until closed. Every job needs its pay (one figure, or from and to), whether it is hourly or yearly, and a benefits line ("None" is fine); in Needs review staff can fix each of them, and cannot approve a job without them. Jobs submitted before this was required keep their old pay line, which staff can still edit.
- **Proposals:** upcoming events (faculty), event ideas (everyone but students) and sponsored project ideas (partners). An accepted event still needs making as an Event (Events › All events).
- **Student directory:** faculty, partners and alumni see only students who chose to share, after agreeing to the student information terms. Opening a profile is logged (Activity › Student profile viewed).
- **Needs review:** one screen for new accounts, Employer Partner requests, jobs and proposals; the Accounts menu shows how many are waiting.

## Permissions

**Settings › Administration** sets what each group (Faculty, Employer Partners, Community Partners, Alumni, Students) can do: sign up for events, save and track jobs, post jobs, submit events, propose event ideas and sponsored projects, see the student directory, and whom they can invite. Each account page has a Permissions section to allow or block a feature for one person. Every change is logged. Fixed in code and not switchable: only Administrators reach the dashboard; student information needs the student's opt-in and the viewer's agreement to the terms, and views are logged; students can't be given the directory; partners and alumni use 2FA; every account and submission needs approval.

**Manage relationships** is a permission of its own at the end of Settings › Administration: one checkbox for each Administrator. Being an Administrator is not enough to have it; only the people ticked there will see the Relationship on Organizations, and every change is logged (the activity log shows a Relationship change's detail only to them). Partners › Settings turns the module on or off (on unless switched off; the section above is hidden while it is off). The switch hides screens, not rules: an Organization with a Partnership level is always Partner, and a Prospect that gets a Member becomes Engaged, either way.

**Relationships module** (`inc/relationships/`: `core.php` the switch and permission, `relationship.php` the rules and the upgrade, `contacts.php` the Contact record (a private post type only people with Manage relationships can list or open), `trash.php` the Trash rules (an Organization with Members isn't moved to the Trash, nothing in the Trash is deleted on its own, a restored Organization or Contact comes back as it was), `connect.php` connecting a Contact to an account (matching, invitations, the sync), `admin.php` the Settings tab, the Permissions section and the edit-screen box, `contacts-admin.php` the Contacts screens, `touchpoints.php` touchpoints and notes, `csv.php` reading and writing CSV, `import.php` the CSV export and the import (with a preview) of Organizations, Contacts and touchpoints, `rest.php` the `ci/v1/rel/` routes the Relationships app uses (two of them, the Organizations list and an Organization's page, for every Administrator, without the relationship), `bulk.php` the Bulk actions routes `ci/v1/rel/bulk` and `ci/v1/rel/untrash` (every Administrator, each record checked for its own capability), `page.php` the app's frame, drawn as the tabs of Partners, the Knowledge menu and Events › Plan templates, with `assets/relationships.js` (lists and search), `assets/relationships-bulk.js` (the Organizations and Contacts lists' Bulk actions, row actions and Undo), `assets/relationships-panel.js` (the side panel), `assets/relationships-tasks.js` (the Tasks tab), `assets/relationships-import.js` (the Import and export tab) and `assets/relationships.css`). See [Relationship and Prospects](../docs/editing.md#relationship-and-prospects), [Contacts](../docs/editing.md#contacts) and [Organizations and their pages](../docs/editing.md#organizations-and-their-pages).

## Alumni, conversion and reporting (stage 3)

- **Public alumni profiles:** alumni upload a photo (cropped square, stored privately) and switch on "Show my profile on the Alumni page" once name, program, graduation year and photo are in. They choose whether to show job title and company, about, and a portfolio link, plus ways they can help. Public profiles appear on the Alumni page. An alum who is a Member of an organization shows the organization's name as their company, and can't change it. An alum's photo is the same one every Approved account can add (below), and is served to everyone only while the profile is public.
- **Profile photos:** every Approved account (students, faculty, partners and alumni) can upload one photo from the Profile tab. It is cropped square, re-saved as a JPEG and stored privately, and shows in place of their initials at the top of their own account page and on the header's account button, which only they see. Only the account and Administrators can open it, except an alum's public profile photo. Accounts waiting for approval can't upload one.
- **Career Interests:** students tick the Pathways and Industries they want to work in (on the Pathways page, in their account, and on one optional screen after setting up). Staff see every student's on the account screen and in Reports; faculty, partners and alumni see them only when the student shares "My career interests". Only the student changes them. At conversion they are kept for staff.
- **June conversion** (Accounts › Graduating, and June alumni conversion in Settings › Accounts): on or after June 1 (configurable), every student whose graduation year is this year and who has a personal email becomes an Alumni account. Profile, files, saved jobs and tracker carry over; sharing with partners ends; they're emailed a 14-day link to choose a password, then set up 2FA at first sign-in. Their NetID keeps working through Illinois Login until it expires. Seniors without a personal email stay students. The Graduating tab previews both lists and can convert one person early (for a test) or everyone.
- **Act on behalf:** "Act as" on any non-Administrator account. A banner shows throughout; the log records the Administrator and the person; password, 2FA, deleting the account, sharing, the public alumni profile, and agreeing to the student information terms or to the privacy notice and terms are blocked; "Switch back" (the banner's button) ends the acting sign-in and returns to the account page. The acting sign-in is its own session, marked as acting, and ends after 4 hours.
- **Administrators** (Settings › Administration): make someone an Administrator by NetID (promotes an existing account or pre-creates one that links at first NetID sign-in), or remove one. You can't remove yourself or the last Administrator.
- **Reports** (the Reports menu): measures of success, new accounts and approval time, profiles and sharing by major and year, Career Interests (students per Pathway and Industry, by major and class), events and attendance, jobs, proposals, who viewed student profiles (last 90 days), invitations and advising, for any date range, each with a CSV download.

## Working in wp-admin

- **Look:** the Careers & Industry screens use the website's look (`inc/admin-ui.php`, `assets/admin-ui.css`); WordPress's own screens and the block editor keep WordPress's. Each Administrator gets the navy **Careers & Industry** color scheme once, and can pick another under Users › Profile › Admin Color Scheme. **Light or dark** on the same profile screen sets Match my device (the default), Light or Dark for the Careers & Industry screens; WordPress's own screens stay light.
- **Help:** Home, Accounts, Partners, Advising, Events, Reports and Settings each have a **Help** tab (top right) that explains what the screen is for and how to do the common things.
- **Home:** what needs attention (accounts to review, advising requests, new inquiries, event sign-ups), whether everything's working, a link to every page's editor (and the header, footer and messages, menus and emails), and what was changed recently.
- **Buttons that do something** (approve, confirm, refresh a feed, send a test) come back to the same screen with a one-time notice; refreshing the page doesn't do it again.
- **Advising requests** can be filtered (Upcoming, Waiting for you, Past, Declined, Cancelled, All), searched by name or email, and are shown 25 a page.
- **Partner and alumni requests** can be approved or declined together: tick them and use **Approve selected** or **Decline selected**. Each person gets the role, organization and note chosen on their row. NetID students have **Approve selected as chosen**.
- **Weekly advising hours** (Advising › Settings) are time pickers: **Add a range** for each block you're available, a second for a break.
- **All events** (Events) shows 50 Events a page: Upcoming, Past, Drafts or All, narrowed to one Event Type.
- **Activity log** (Reports › Activity log) shows 100 entries a page.

## Organizations on the public pages

The Employers page, the Community page and the partner strip come from Organizations (Organizations). There is no separate collection to keep in step.

- **Listed:** an Organization appears on its page only when staff tick **Listed**. A draft or private organization never shows, and neither does a Prospect, even when Listed or In the Strip.
- **In the Strip:** tick it to add the organization's name to the strip on the home and Pathways pages (names, not logos).
- **Partnership level:** Program Partner, Studio Partner, Supporter or none. Pages show Program Partners first, then Studio Partners, Supporters and the rest, each group by name.
- **Details:** website, location, summary, logo, focus area (community), industries and majors (employers). Staff and Members can edit them.
- **Ways engaged:** shown as tags: Hiring, Illinois Design Expo, Portfolio reviews, Sponsored studio, Field trip. They count the last two academic years (from 1 August of the previous academic year).
  - **Hiring:** a job the organization posted that went live in that time.
  - **Illinois Design Expo:** a confirmed Table Registration (or one asking to withdraw) for an Expo that has started.
  - **Portfolio reviews:** an approved Reviewer from the organization at a Review Event that has started.
  - **Sponsored studio, Field trip:** staff tick these by hand, and untick them when they're stale.
  - Tags can lag by up to 12 hours. Saving an organization updates them at once.
- **Members:** an approved Member edits the details and logo on the account page's **Organization** tab. They can't change level, Listed, In the Strip, the ticks, type or domains.
  - **Ask to be listed** waits in Needs review. Staff get the email `org_listing_request`; the Member gets `org_listing_approved` or `org_listing_declined`. If staff tick **Listed** while a request waits, that counts as approving it.
  - **Remove us** takes the organization off the pages at once. Staff get the email `org_unlisted` for information.
- **Table Registrations:** confirming one for an organization that isn't Listed suggests listing it. Nothing else changes.

**One-time move (the move screen under Organizations, `admin.php?page=cic-orgs&move=1`):** moves the old Employers, Community Partners and Alumni entries to Organizations, then deletes them.

- Download the alumni list (CSV) first. The Move button waits for you to tick that you have.
- Staff confirm each match (or choose Create new). The move never takes anything away from an organization: a published entry makes it Listed (a draft never unlists it), the level is only raised, In the Strip is only added, and empty fields are filled but nothing is overwritten.
- It runs once. The code is `inc/accounts/org-move.php` and can be removed in a later release.

## Emails

Every automatic email (118 of them: accounts, sign-in, partners, invitations, jobs and proposals, alumni, advising, meetings, events, inquiries, Portfolio reviews) is listed in **Settings › Emails**, grouped by area, with a search box.

- **Open one** to change its subject and wording. Click a placeholder such as `{first}` to insert it; it's filled in when the email is sent. **Preview** shows it with example details, **Send me a test** sends that version to you, and **Back to the original** undoes your changes. Nothing changes for recipients until you press **Save**.
- **Wording format:** a blank line starts a new paragraph; `# ` makes the heading; `**words**` are bold; `[words](address)` is a link, and a paragraph of only links shows them as buttons; `~ ` makes a small grey line.
- **Emails that need a link or code** (sign-in codes, verification, password and two-step resets, invitations, advising confirm/cancel links) can't be saved without it.
- **Who gets notified:** separate addresses for *new accounts to review* and *jobs and proposals to review*, and *Portfolio reviews* (a Reviewer cancels a review or withdraws) (empty: the advising address, as before). Advising and inquiry recipients stay on their own tabs.
- **The frame** around every email (the heading and footer) stays in code. The inquiry confirmation is edited on **Inquiries › Settings**.
- **For developers:** each email is defined next to the code that sends it with `cic_email_def()` and sent with `cic_email()` (`inc/emails.php` explains the fields).

## Background tasks (WordPress Cron)

- **Every 10 minutes:** the job feed refreshes.
- **Every 5 minutes:** the advising calendar refreshes, unanswered requests are released, and queued account emails go out in batches.
- **Every hour:** Portfolio reviews: Session Surveys (and their one reminder) go out, and review reminders go out (each student once; each Reviewer's schedule once, after booking has closed).
- **Daily at 7 am:** event reminders, senior reminders, the same Portfolio review reminders, the June alumni conversion (once a year), and clearing out old logs.

These run through WordPress Cron, which needs no server setup but only runs when the site gets a visit. The site doesn't rely on it alone:
- **Feeds:** each feed refreshes itself when its cached copy runs out (the calendar in the background, never while a visitor waits).
- **Unanswered requests:** a pending request past its release time stops holding its time at once, and they're also released whenever the Advising admin page is opened.

A quiet stretch never shows visitors out-of-date times or keeps a stale hold.

The mail queue, the advising calendar and the jobs feed need WordPress Cron to run: emails wait in the queue, and the calendar and feed go stale, while it doesn't. If `DISABLE_WP_CRON` is set in `wp-config.php`, a server cron job must call `wp-cron.php` every 5 minutes. Otherwise a server cron job is optional, and makes the timing exact on a site that gets very little traffic.

## Personal data and uninstalling (1.26.0)

- **Export and erase:** WordPress's Tools › Export Personal Data and Erase Personal Data cover everything this plugin keeps about a person, found by email address. That includes the account and profile, files, consent, event sign-ups, saved jobs, advising requests, inquiries, job postings and proposals, invitations, Contacts (the person's profile only), Portfolio review sign-ups, sessions, waitlists and survey answers, emails sent and the activity log. Erasing keeps the account itself; details are in [docs/editing.md](../docs/editing.md#personal-data-and-removing-the-plugin). The code is in `inc/privacy.php`.
- **Deleting an account** also removes its advising requests, inquiries, invitations, Portfolio review records and queued emails. Upcoming reviews and advising requests are cancelled first (through the normal cancellation), so the other person is emailed. An Administrator's account keeps the advising requests and inquiries: an advising request or inquiry belongs to an account only when it was sent from the site's form while signed in, never because staff saved it in wp-admin. Job postings stay with their organization, no longer linked to the person.
- **Privacy policy guide:** Settings › Privacy › Policy Guide has the plugin's summary.
- **Uninstall:** deleting the plugin keeps its data unless Settings › **Personal data** › *Also delete all of its data* is on. When it's on, `uninstall.php` removes the plugin's tables, posts, roles, options, files folder, scheduled tasks and `.htaccess` rules (`inc/uninstall-wipe.php`), and the theme's page snapshots (taken again from Site Content › Page snapshots). User accounts and the site's pages stay. While a PostHog deletion is still waiting, nothing is removed, so the deletion isn't lost; Settings › Personal data shows how many are waiting.

