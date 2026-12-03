# careers-industry-core/inc/events/calendar.php

The Site calendar that people subscribe to in their calendar app, and each Event's Add to calendar download. How a calendar file is written, line by line.

People can follow the site's Events in their own calendar app. This file answers two addresses with a calendar file:

Page: `/codebase/careers-industry-core/inc/events/calendar/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Functions: 18. Documented: 18. With facts: 0.

## `cic_event_cal_plain`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_plain`
- Lines: 11–16, hash `53fc914a1a`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_plain` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Turns text into plain text a calendar can show: no HTML tags, no script or style inside them, and codes like `&amp;` turned back into the letters they stand for.

- Facts: none recorded yet.

## `cic_event_cal_utf8`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_utf8`
- Lines: 22–24, hash `3417a3596b`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_utf8` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Makes sure text is valid UTF-8, the character encoding calendar files use, by replacing each broken byte with "?".

- Facts: none recorded yet.

## `cic_event_cal_stamp`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_stamp`
- Lines: 30–32, hash `fbcd2b37f5`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_stamp` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Works out when an Event's calendar entry last changed: the latest of its last edit, its cancel and its last Cancel or Restore.

- Facts: none recorded yet.

## `cic_event_cal_entry`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_entry`
- Lines: 40–76, hash `30d4de4d9e`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_entry` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Writes one entry of a calendar file, from `BEGIN:VEVENT` to `END:VEVENT`: its UID, times, title, place, description, address and whether it is cancelled.

- Facts: none recorded yet.

## `cic_event_cal_text`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_text`
- Lines: 83–97, hash `f16ce941ff`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Writes a whole calendar file: its header, every entry's lines, each line cut to the allowed length, and each ended the way calendar files need.

- Facts: none recorded yet.

## `cic_event_cal_window`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_window`
- Lines: 103–106, hash `b176bc3e29`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_window` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Says whether an Event belongs in the Site calendar. An Event that isn't Cancelled is in while it is still to come or ended in the last 30 days. For a Cancelled Event only the cancel date counts: it is in while it was cancelled in the last 30 days, whenever it ends.

- Facts: none recorded yet.

## `cic_event_cal_expo_shown`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo_shown`
- Lines: 112–117, hash `6b75ffb360`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_expo_shown` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Says whether the current Expo belongs in the Site calendar: public, with a date, and not over more than 30 days ago.

- Facts: none recorded yet.

## `cic_event_cal_path_ok`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_path_ok`
- Lines: 120–122, hash `8551273d44`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_path_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Says whether an address is one the Site calendar answers at: `site-calendar.ics`, or the home address with `?ci_calendar=1`.

- Facts: none recorded yet.

## `cic_event_cal_filename`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_filename`
- Lines: 125–128, hash `09e7c6286f`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_filename` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Names an Add to calendar download after the Event's address, like `portfolio-night-2027-03-16.ics`.

- Facts: none recorded yet.

## `cic_event_cal_url`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_url`
- Lines: 131–133, hash `c819b52aed`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Gives the Site calendar's address: the home address and `/site-calendar.ics`, or `/?ci_calendar=1` on a site without friendly addresses.

- Facts: none recorded yet.

## `cic_event_cal_host`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_host`
- Lines: 136–138, hash `e2bddbb42b`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_host` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Gives the site's host name, like `careers.illinois.edu`, which every UID ends with.

- Facts: none recorded yet.

## `cic_event_cal_name`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_name`
- Lines: 141–143, hash `4e7c43b74b`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Names the Site calendar: the site's name and " events".

- Facts: none recorded yet.

## `cic_event_cal_input`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`
- Lines: 146–160, hash `9ba2b00ab6`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_input` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Gathers one Published Event's facts in the form `cic_event_cal_entry` takes.

- Facts: none recorded yet.

## `cic_event_cal_events`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`
- Lines: 167–216, hash `567611f7f9`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Finds the Events of the Site calendar, earliest first: Published Events with no password, from the last 30 days on. It keeps the answer for an hour.

- Facts: none recorded yet.

## `cic_event_cal_expo_uids`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo_uids`
- Lines: 226–231, hash `805653792a`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_expo_uids` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Makes the UIDs of the current Expo's two entries: the Expo's own and its Review Event's, both from the Expo's ID.

- Facts: none recorded yet.

## `cic_event_cal_expo`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
- Lines: 238–274, hash `5011bce865`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_expo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Makes the current Expo's entries: the Expo as one all-day entry linking to the Expo page, and its Review Event at its own times.

- Facts: none recorded yet.

## `cic_event_cal_entries`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_entries`
- Lines: 277–281, hash `128ec10aec`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_entries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Puts all the Site calendar's entries together, earliest first: the Events and the Expo, each with the time zone its days are in.

- Facts: none recorded yet.

## `cic_event_cal_send`

- Id: `careers-industry-core/inc/events/calendar.php#cic_event_cal_send`
- Lines: 284–296, hash `55f1004c62`
- Page: `/codebase/careers-industry-core/inc/events/calendar/#fn-cic_event_cal_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/calendar.mdx`)

Sends a calendar file to whoever asked, with the right headers, and stops there.

- Facts: none recorded yet.
