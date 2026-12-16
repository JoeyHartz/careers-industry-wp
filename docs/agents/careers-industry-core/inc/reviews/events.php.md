# careers-industry-core/inc/reviews/events.php

Review Events themselves. Their IDs and addresses, their settings, reading one from the database, the Expo's Review Event page under Portfolio Reviews, and the details the Reviews page and an Event's page show.

A Review Event is one row in the plugin's own Review Events table. This file is about that row: how its ID and its address are made, what its settings are when staff haven't changed them, and how the rest of the code reads it.

Page: `/codebase/careers-industry-core/inc/reviews/events/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Documented: 15. With facts: 15.

## `cic_rev_id`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_id`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Makes the ID of a new Review Event that isn't an Event's, from where it came from and the day it starts on.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_next_id`
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`
- Assumes:
  - The ID is `md5( strtolower( trim( $uid ) ) . '|' . <local date Y-m-d in $tz> )`: the same UID on the same local day gives the same ID at any time of day.

## `cic_rev_next_id`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_next_id`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_next_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Says what a Review Event's ID will be once it starts at a new time: an Event's keeps its own for life, the Expo's takes its new day's.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_id`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`
- Assumes:
  - `$row` has `uid` and `id`. A row whose uid is `event-<ID>` keeps its `id`; any other takes the ID of its UID on the new start's date.

## `cic_rev_is_expo_uid`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_is_expo_uid`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_is_expo_uid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Says whether a Review Event's `uid` is the kind the site makes for the Expo: `expo-` followed by a number.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_expo_id`
  - `careers-industry-core/inc/relationships/admin.php#cic_people_rev_section`
  - `careers-industry-core/inc/relationships/people.php#cic_people_events`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_review`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
- Assumes:
  - Only `expo-<digits>` counts, in any case and with spaces around it.

## `cic_rev_slug`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_slug`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Makes the address of a Review Event's page under Portfolio Reviews: its title, then its date, then `-2`, `-3` and so on when that address is taken.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/store.php#cic_events_v3_slugs`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`
- Assumes:
  - `$taken` holds every slug already used by another Review Event (the slug column is UNIQUE); the result is the first of `<title>-<date>`, `-2`, `-3`… not in it.
  - The title part is `sanitize_title` cut to 119 bytes with hyphens trimmed, so the date always fits; a title that cleans to nothing gives the date alone.

Known quirks:

- **question, open** (`rev-slug-non-latin-percent-codes`, found batch 1 (Reviews)): Unconfirmed: a title with non-Latin letters keeps `sanitize_title`'s percent codes (like `%e4%b8%ad`), and the rewrite rule only matches `[a-z0-9-]+`, so that Review Event's address might never be reached.

  The 119-byte cut can also split a percent code in half. This has not been tried on a running site.

  Evidence: careers-industry-core/inc/reviews/events.php:33, events.php:128.

## `cic_rev_settings_defaults`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_settings_defaults`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_settings_defaults` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The settings a Review Event has until staff change them: 20-minute Slots with no gap, one Review Session per student, booking open 7 days before and closed 24 hours before.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`
- Assumes:
  - Defaults: format `''` (from the location), len 20, gap 0, per_student 1, book_days 7, close_hours 24, approve_all false.

## `cic_rev_event`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_event`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Reads one Review Event from the database, by its ID or its address, with its settings filled in.

- Runs when:
  - rest `GET /ci/v1/reviews/(?P<slug>[a-z0-9-]+)`: the public Review Event route, in `reviews/rest.php`
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: the Reviewer sign-up route, in `reviews/reviewers.php`
  - hook `cic_rev_notify_wait`: the closure in `reviews/notify.php` that emails waiting students
  - admin `Events › Portfolio reviews: Print run-of-show and Download CSV`: the `admin_init` and `admin_post_cic_rev_csv` closures in `reviews/admin.php`
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_settings_defaults`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_reviewer_status`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_front`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_page_row`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_open`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_rebook_url`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Reads:
  - table `wp_cic_rev_events`: one row whose `id` or `slug` is the value given
- Assumes:
  - It matches either column, so a caller that needs one (the ID, or the slug) compares the row's `id` or `slug` itself.
  - `settings` comes back decoded and merged over `cic_rev_settings_defaults()`; `zoom` comes back as stored, not decoded.

Known quirks:

- **comment-mismatch, open** (`rev-event-docblock-says-zoom-decoded`, found batch 1 (Reviews)): The docblock says the Event Zoom Link is decoded, but only `settings` is decoded; `zoom` comes back as it is stored.

  Evidence: careers-industry-core/inc/reviews/events.php:55, events.php:64.

## `cic_rev_page`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_page`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Finds the Portfolio Reviews page: its ID and its path, like `events/portfolio-reviews`, or nothing when it isn't published.

- Runs when:
  - hook `init`: priority 20, the closure in this file that adds the rewrite rule for Review Event addresses and saves `cic_rev_rewrite`
  - filter `request`: the closure in this file that serves a real page under the Reviews page instead of a Review Event address
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_link_ok`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Reads:
  - option `ci_pages`: its `reviews` entry
  - post `page`: the Portfolio Reviews page's status and path (`get_page_uri`)
- Assumes:
  - Null when the page is not set, not Published, or has no path.

## `cic_rev_url`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The full web address of a Review Event's page: an Event's is the Event's own page, the Expo's is under Portfolio Reviews.

- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
  - `careers-industry/inc/pages.php#ci_page_url`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_page`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_front`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_student`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_rebook_url`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`
- Reads:
  - post `ci_event`: the Event named by a uid `event-<ID>`
- Assumes:
  - An Event's Review Event's address is its Event's page; any other is `<Reviews page>/<slug>/`, or `/events/portfolio-reviews/<slug>/` under the home URL when the theme's `ci_page_url` or the Reviews page is missing.
  - It does not check that the row is live or not cancelled.

## `cic_rev_format`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_format`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_format` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Says how a Review Event is held, its Event Format: `in-person`, `virtual` or `hybrid`. Staff's choice when they made one, otherwise a guess from the place.

- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_public`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
- Assumes:
  - Staff's `settings['format']` wins when it is `in-person`, `virtual` or `hybrid`; otherwise a location matching `zoom.us`, `teams.microsoft` or exactly `online` (any case) is `virtual`, and anything else `in-person`.

## `cic_rev_page_row`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_page_row`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_page_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Finds the Review Event whose page is at this address under Portfolio Reviews. Only a Review Event that isn't an Event's has a page there.

- Runs when:
  - call `careers-industry-core/inc/events/routes.php`: the closure that decides whether a path under Portfolio Reviews is a Review Event's
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
- Called by:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_requested`
- Assumes:
  - Only a row whose `slug` is exactly `$slug` and that is not an Event's (uid not `event-<ID>`) is returned; it does not check the status or whether it is live.

## `cic_rev_requested`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_requested`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_requested` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The Review Event this page is for, when the address asks for one that may be shown: known, not an Event's, not cancelled, and open to the public.

- Runs when:
  - hook `template_redirect`: three closures in this file: the 404 for an unknown address (priority 1), the no-store for personal links (priority 1), and the page content swap (priority 2)
  - filter `document_title_parts`: a closure in this file sets the title to the Review Event's
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_page_row`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_link_ok`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_front`
- Reads:
  - request `ci_rev`: the query var the rewrite rule in this file sets
- Assumes:
  - It is not cached: each call reads the row again.

Known quirks:

- **performance, open** (`rev-requested-not-cached`, found batch 1 (Reviews)): It is not cached, so a Review Event page runs the same query up to five times in one request.

  Each call reads the row again through `cic_rev_page_row` and `cic_rev_event`. It is called by three `template_redirect` closures, the `document_title_parts` filter and `cic_rev_front`.

  Evidence: careers-industry-core/inc/reviews/events.php:159-160, events.php:176, events.php:193, events.php:206, events.php:230, events.php:291.
- **dead-code, open** (`rev-requested-live-check-always-true`, found batch 1 (Reviews)): The `cic_event_rev_live( $row )` check can never be false here.

  `cic_rev_page_row` only returns rows that are not an Event's (`cic_event_rev_event_id(...) === 0`), and `cic_event_rev_live` returns `true` for every such row.

  Evidence: careers-industry-core/inc/reviews/events.php:160, events.php:170; careers-industry-core/inc/events/booking.php:340-344.

## `cic_rev_upcoming_rows`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_upcoming_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Every Review Event still to come that the lists may show, soonest first, with settings filled in.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_settings_defaults`
- Called by:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
- Reads:
  - table `wp_cic_rev_events`: rows not cancelled that end (or start, when `end_ts` is not after `start_ts`) no more than 2 hours ago, soonest first
- Assumes:
  - `cic_rev_is_listed` decides which statuses show and drops an Event's row whose Event is not live.

## `cic_rev_time`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_time`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_time` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

One line saying a Review Event's times in Chicago, like `6–8 pm`, or `All day`.

- Calls:
  - `careers-industry-core/inc/events/rules.php#cic_event_times`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_print`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_front`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
- Assumes:
  - `All day` when `allday` is set and not empty; a row without the key is treated as timed.

## `cic_rev_for_site`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_for_site` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The dates the Reviews page lists: one entry for each upcoming Review Event that isn't an Event's, each with its own page.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - table `wp_cic_rev_events`: through `cic_rev_upcoming_rows`
- Assumes:
  - Only Review Events that are not an Event's (the Expo's) are listed; an Event's is listed as its Event elsewhere.

## `cic_rev_front`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_front`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The details of the one Review Event this page shows, for the theme: the Expo's on its page under Portfolio Reviews, or an Event's own on the Event's page while it is open to the public.

- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_requested`
  - `careers-industry-core/inc/events/store.php#cic_event_password_shown`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_public`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - post `ci_event`: the Event page being shown, when it is not a Review Event address
  - global `static $on_event`: the Review Event found for each Event page in this request
- Assumes:
  - On an Event page whose password form shows, it returns null: nothing of the Review Event is given.
  - It returns only the public fields (`cic_rev_public`) plus `date` and `time`; never the Event Zoom Link.

Known quirks:

- **comment-mismatch, open** (`rev-front-comment-lists-callers-that-do-not-call`, found batch 1 (Reviews)): The comment says the result is asked for by "the page data, the section scripts and the no-cache check", but only the page data (`ci_front_data`) calls it.

  The no-cache check in this file uses `cic_rev_requested` and `is_singular( 'ci_event' )`. No section script calls this PHP function, and `ci_front_data` is called once per request (careers-industry/inc/setup.php:135).

  Evidence: careers-industry-core/inc/reviews/events.php:294, events.php:193; careers-industry/inc/setup.php:135, setup.php:260.
