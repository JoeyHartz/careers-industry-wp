# careers-industry-core/inc/events/calendar.php

The Site calendar that people subscribe to in their calendar app, and each Event's Add to calendar download. How a calendar file is written, line by line.

People can follow the site's Events in their own calendar app. This file answers two addresses with a calendar file:

Page: `/codebase/careers-industry-core/inc/events/calendar/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Documented: 18. With facts: 18.

## `cic_event_cal_plain`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_plain`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_plain` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Turns text into plain text a calendar can show: no HTML tags, no script or style inside them, and codes like `&amp;` turned back into the letters they stand for.

- Calls:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_utf8`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_entry`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_name`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_text`

## `cic_event_cal_utf8`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_utf8`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_utf8` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Makes sure text is valid UTF-8, the character encoding calendar files use, by replacing each broken byte with "?".

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_entry`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_plain`

## `cic_event_cal_stamp`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_stamp`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_stamp` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Works out when an Event's calendar entry last changed: the latest of its last edit, its cancel and its last Cancel or Restore.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`

## `cic_event_cal_entry`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_entry`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_entry` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Writes one entry of a calendar file, from `BEGIN:VEVENT` to `END:VEVENT`: its UID, times, title, place, description, address and whether it is cancelled.

- Runs when:
  - test `dev/checks.php`
  - hook `parse_request`: the `parse_request` hook that answers the Site calendar (in `calendar.php`)
  - hook `template_redirect`: the `template_redirect` hook (priority 2) that answers `?ics=1` on an Event's page (in `calendar.php`)
- Calls:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_utf8`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_plain`
  - `careers-industry-core/inc/advising.php#cic_ics_escape`
- Called by:
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`
- Assumes:
  - `$e['tz']` is a `DateTimeZone`; without it the days are Chicago's.

## `cic_event_cal_text`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_text`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Writes a whole calendar file: its header, every entry's lines, each line cut to the allowed length, and each ended the way calendar files need.

- Runs when:
  - test `dev/checks.php`
  - hook `parse_request`: the `parse_request` hook that answers the Site calendar (in `calendar.php`)
  - hook `template_redirect`: the `template_redirect` hook (priority 2) that answers `?ics=1` on an Event's page (in `calendar.php`)
- Calls:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_plain`
  - `careers-industry-core/inc/advising.php#cic_ics_escape`
  - `careers-industry-core/inc/advising.php#cic_ics_fold`
- Called by:
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`
- Assumes:
  - Each entry's lines are already escaped (`cic_event_cal_entry`).

## `cic_event_cal_window`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_window`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_window` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Says whether an Event belongs in the Site calendar. An Event that isn't Cancelled is in while it is still to come or ended in the last 30 days. For a Cancelled Event only the cancel date counts: it is in while it was cancelled in the last 30 days, whenever it ends.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo_shown`

## `cic_event_cal_expo_shown`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo_shown`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_expo_shown` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Says whether the current Expo belongs in the Site calendar: public, with a date, and not over more than 30 days ago.

- Runs when:
  - test `dev/checks.php`
- Calls:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_window`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`

## `cic_event_cal_path_ok`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_path_ok`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_path_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Says whether an address is one the Site calendar answers at: `site-calendar.ics`, or the home address with `?ci_calendar=1`.

- Runs when:
  - test `dev/checks.php`
  - hook `parse_request`: the `parse_request` hook that answers the Site calendar (in `calendar.php`)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_event_cal_filename`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_filename`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_filename` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Names an Add to calendar download after the Event's address, like `portfolio-night-2027-03-16.ics`.

- Runs when:
  - test `dev/checks.php`
  - hook `template_redirect`: the `template_redirect` hook (priority 2) that answers `?ics=1` on an Event's page (in `calendar.php`)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_event_cal_url`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_url`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Gives the Site calendar's address: the home address and `/site-calendar.ics`, or `/?ci_calendar=1` on a site without friendly addresses.

- Called by:
  - `careers-industry-core/inc/admin-help.php#cic_help_tabs`
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - option `permalink_structure`

## `cic_event_cal_host`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_host`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_host` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Gives the site's host name, like `careers.illinois.edu`, which every UID ends with.

- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`
- Reads:
  - option `home`: through `home_url()`

## `cic_event_cal_name`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_name`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Names the Site calendar: the site's name and " events".

- Runs when:
  - hook `parse_request`: the `parse_request` hook that answers the Site calendar (in `calendar.php`)
  - hook `template_redirect`: the `template_redirect` hook (priority 2) that answers `?ics=1` on an Event's page (in `calendar.php`)
- Calls:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_plain`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `blogname`: through `get_bloginfo( 'name' )`

## `cic_event_cal_input`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_input` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Gathers one Published Event's facts in the form `cic_event_cal_entry` takes.

- Runs when:
  - hook `template_redirect`: the `template_redirect` hook (priority 2) that answers `?ics=1` on an Event's page (in `calendar.php`)
- Calls:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_stamp`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_host`
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`
- Reads:
  - post-meta `_cic_ev_touched`
- Assumes:
  - `$facts` are the Event's, from `cic_event_facts`.

## `cic_event_cal_events`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Finds the Events of the Site calendar, earliest first: Published Events with no password, from the last 30 days on. It keeps the answer for an hour.

- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_window`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_entries`
- Reads:
  - transient `cic_ev_cal`
  - post `ci_event`: Published, no password, ended or cancelled within 30 days, ordered by `cic_ev_start`
- Writes:
  - transient `cic_ev_cal`: for an hour; `cic_ev_site_bust` clears it

## `cic_event_cal_expo_uids`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo_uids`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_expo_uids` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Makes the UIDs of the current Expo's two entries: the Expo's own and its Review Event's, both from the Expo's ID.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`

## `cic_event_cal_expo`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_expo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Makes the current Expo's entries: the Expo as one all-day entry linking to the Expo page, and its Review Event at its own times.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo_shown`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo_uids`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_host`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_window`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_entries`
- Reads:
  - table `wp_cic_rev_events`: the current Expo's Review Event, through `cic_expo_review`
  - other `the current Expo`: through `cic_expo_current`, read each time, never cached here

## `cic_event_cal_entries`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_entries`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_entries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Puts all the Site calendar's entries together, earliest first: the Events and the Expo, each with the time zone its days are in.

- Runs when:
  - hook `parse_request`: the `parse_request` hook that answers the Site calendar (in `calendar.php`)
- Calls:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_event_cal_send`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_send`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Sends a calendar file to whoever asked, with the right headers, and stops there.

- Runs when:
  - hook `parse_request`: the `parse_request` hook that answers the Site calendar (in `calendar.php`)
  - hook `template_redirect`: the `template_redirect` hook (priority 2) that answers `?ics=1` on an Event's page (in `calendar.php`)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - header `status 200`: `status_header( 200 )`
  - header `Content-Type: text/calendar; charset=utf-8`
  - header `Cache-Control: public, max-age=900`
  - header `X-Robots-Tag: noindex`
  - header `X-Content-Type-Options: nosniff`
  - header `Content-Disposition: attachment`: only with `$file`
  - header `Content-Length`: the body's length in bytes
  - output `the calendar text`: then `exit`
- Assumes:
  - `$file` holds only letters, digits, hyphens and `.ics` (`cic_event_cal_filename`): it goes into the header unescaped.
