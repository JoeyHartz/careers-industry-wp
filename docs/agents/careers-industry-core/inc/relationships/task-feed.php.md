# careers-industry-core/inc/relationships/task-feed.php

Each staff member's private calendar link of their open tasks with due dates. The token kept in their user meta, the link made from it, what each task becomes in the calendar, and the answer to the link's address, which is never cached and is a plain 404 for anything that isn't right.

A Staff task with a due date belongs on a calendar. This file gives each staff member one private link they can subscribe to in Outlook, or any calendar app, to see their open tasks with due dates as all-day entries. Outlook checks the link every few hours, so the calendar follows My tasks.

Page: `/codebase/careers-industry-core/inc/relationships/task-feed/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-feed.mdx`)

Documented: 5. With facts: 5.

## `cic_task_feed_token`

- Id: `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_token`
- Page: `/codebase/careers-industry-core/inc/relationships/task-feed/#fn-cic_task_feed_token` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-feed.mdx`)

Gives a person their calendar token, making it the first time, or replacing it on request.

- Runs when:
  - test `dev/checks.php`: reads its body for wp_generate_password( 32, false ) and the user meta
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_feed`
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_url`
- Reads:
  - user-meta `cic_task_feed`
- Writes:
  - user-meta `cic_task_feed`: on first use, or when reset
- Assumes:
  - The token is kept as it is, as Reviewer tokens are, so the person can copy the link again.

## `cic_task_feed_url`

- Id: `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_url`
- Page: `/codebase/careers-industry-core/inc/relationships/task-feed/#fn-cic_task_feed_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-feed.mdx`)

Gives a person their calendar link, making their token the first time.

- Runs when:
  - test `dev/checks.php`: reads that the function exists; the end-to-end spec follows the link it makes
- Calls:
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_token`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_feed`

## `cic_task_feed_parse`

- Id: `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_parse`
- Page: `/codebase/careers-industry-core/inc/relationships/task-feed/#fn-cic_task_feed_parse` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-feed.mdx`)

Reads the `cic_tasks` value into a user ID and a token, or into nothing when it isn't the right shape.

- Runs when:
  - test `dev/checks.php`: lifted and run: 12- and 32 letters and digits, and every shape it must refuse
- Called by:
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`

## `cic_task_feed_entries`

- Id: `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_entries`
- Page: `/codebase/careers-industry-core/inc/relationships/task-feed/#fn-cic_task_feed_entries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-feed.mdx`)

Turns task rows into calendar entries: one all-day entry for each open task that has a due date.

- Runs when:
  - test `dev/checks.php`: lifted and run, then built into calendar text with the Site calendar's builders
- Calls:
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_about_line`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`
- Assumes:
  - The rows are cic_task_list() rows. The calendar builder adds the link to the end of each description and cuts it (the about line and the notes together) at 300 characters, so nothing here adds it. The rows carry `modified` (Unix time), which becomes the entry's DTSTAMP and LAST-MODIFIED.

## `cic_task_feed_serve`

- Id: `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`
- Page: `/codebase/careers-industry-core/inc/relationships/task-feed/#fn-cic_task_feed_serve` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-feed.mdx`)

Answers the calendar link's address with the person's calendar, or a plain 404 for anything that isn't right.

- Runs when:
  - hook `parse_request`: priority 1, for any address with ?cic_tasks=
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: signed out, with a wrong token, with the permission taken away and with the module off
- Calls:
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_parse`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_entries`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_entry`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_text`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_host`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_tasks`: {user ID}-{token}
  - user-meta `cic_task_feed`
- Sends:
  - response `404 "Not found." as text/plain, or 200 the calendar as text/calendar; charset=utf-8`
  - header `Cache-Control: no-store, private`: on both answers, with X-Robots-Tag: noindex
- Assumes:
  - The token is the credential: the address needs no sign-in, so the answer is the same 404 for a wrong token, a person who isn't staff and the module switched off.
