# tests/e2e/mu-plugins/ci-e2e.php

The first part of ci-e2e.php. The checks that keep the file shut on any site but the test site, a stand-in personal API key for PostHog, three small switches for the tests, and the database filters that keep the Expo's data fresh and make chosen writes fail on purpose.

Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/guards-and-switches/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/guards-and-switches.mdx`)

Documented: 9. With facts: 9.

## `ci_e2e_ics_time`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ics_time`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_ics_time` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Writes a moment as an iCal date and time in UTC: so many days from today, at a given hour on the clock in Chicago.

- Called by:
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_outlook_ics`
- Assumes:
  - PURE apart from the clock. "Today" and the hour are read in America/Chicago; the result is the same moment in UTC, written `Ymd\THis\Z` (iCal's UTC form, like `20270209T150000Z`).
  - `$days` and `$hour` are whole numbers; `$min` defaults to 0.

Known quirks:

- **comment-mismatch, open** (`ci-e2e-stale-comments`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Stale comments. The header says wp-env and lists only mail and background tasks. The expo-act and rev-zoom comments describe staff screens as not yet existing or not yet calling the function. The ci-person comment says the password comes back only for a throwaway account.

  The test site is tests/e2e/docker-compose.yml (its only wp-env trace is the x-wp-env YAML anchor). The file now registers 102 routes, not only reading and clearing mail and running background tasks. The Expo admin screens exist and already call cic_expo_reg_act, and the Staff screen already calls cic_rev_zoom_set. POST /ci-person with as=alumni also answers with a new password, not only who=new. The note is anchored to ci_e2e_ics_time because the header and the route closures have no named unit of their own.

  Evidence: tests/e2e/mu-plugins/ci-e2e.php header ("Loaded only in the wp-env test site"); the expo-act comment ("until the Expo admin screens exist"); the rev-zoom comment ("the Staff screen will call the same function"); the ci-person comment ("the password only for a throwaway") while its `case 'alumni'` also sets $pass with wp_set_password and returns it. careers-industry-core/inc/expo/admin.php calls cic_expo_reg_act; careers-industry-core/inc/reviews/admin.php calls cic_rev_zoom_set.

## `ci_e2e_db_error`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_db_error`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_db_error` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Makes the error a test route answers with when it couldn't write a row: a server error that carries the database's own message.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1` route callbacks that write rows straight into a table (`privacy/setup`, `event-rev-seed`, `event-signups`, `expo-returns-fail`, `expo-surveys`, `expo-priv-seed`, `org-activity`, `expo-attendee`, `rev-session`, `rev-answer`, `rev-wait`) return it when `$wpdb` answers `false`
- Called by:
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`
- Reads:
  - global `$wpdb`: `last_error`, the database's message for the last query ("no error given" when it is empty)
- Assumes:
  - The caller returns the `WP_Error` from a REST callback, so WordPress answers HTTP 500 with code `ci_e2e_db` and the message.

## `ci_e2e_seed_rev_events`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_seed_rev_events` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Makes the three test Review Events the Portfolio reviews tests book against, writing them straight into the Review Events table. Any that is already there is left as it is.

- Runs when:
  - rest `POST /ci-e2e/v1/rev-seed`: after it deletes the `cic_rev_survey` option
  - rest `GET /ci-e2e/v1/rev-event`: only when no active, non-Expo Review Event starts more than two days from now
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_id`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_slug`
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_db_error`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_events`: whether a row with the ID is there, and every `slug` (so the new one is unique)
- Writes:
  - table `wp_cic_rev_events`: up to three `active` rows: Portfolio Review Night (uid `e2e-review@e2e`, in 3 days at 17:00 Chicago) and Virtual Portfolio Reviews (uid `e2e-vreview@e2e`, in 6 and 13 days at 18:00), each two hours long, `settings` `{}`
  - transient `cic_ev_site`: deleted, with `cic_ev_cal` and `cic_ev_old_miss`, through `cic_ev_site_bust`; deleting it also runs `cic_expo_front_bust` (hooked to `delete_transient_cic_ev_site` in `expo/expos.php`), which deletes `cic_expo_front`
- Assumes:
  - A row is found by its ID, which `cic_rev_id` makes from the uid and the Chicago date, so a run on a later day adds new rows rather than finding the old ones.
  - It writes straight into the table: no Session Change, lock or email.

## `ci_e2e_outlook_ics`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_outlook_ics`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_outlook_ics` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Makes the adviser's pretend Outlook calendar: busy tomorrow from 9 to 11 in the morning, free the rest of the time.

- Runs when:
  - filter `pre_http_request`: this file's callback answers any request to the host `outlook.e2e.test` with it (setup.sh sets the advising calendar feed to `https://outlook.e2e.test/calendar.ics`)
- Calls:
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ics_time`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - One busy event (UID `busy1@e2e`) tomorrow from 9:00 to 11:00 Chicago, marked `X-MICROSOFT-CDO-BUSYSTATUS:BUSY`; every other time is free.

## `ci_e2e_jobs_clear`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_jobs_clear`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_jobs_clear` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Deletes every stored job, with the note of the last import and the board's saved list, as if the feed had never been imported.

- Runs when:
  - rest `POST /ci-e2e/v1/sj-reset`
  - rest `POST /ci-e2e/v1/sj-feed`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `ci_job`: every record, in any status, deleted for good with its meta
  - option `cic_jobs_import`: deleted
  - transient `cic_jobs_active`: deleted

## `ci_e2e_mail_list`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_mail_list`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_mail_list` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Reads the test mailbox: every email the site has "sent", oldest first, or only those after a given one.

- Runs when:
  - rest `GET /ci-e2e/v1/mail`: `?after=<i>` passes `i`; without it, every message
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_e2e_m_<i>`: every option whose name starts `ci_e2e_m_`, read in one query, ordered by the number after the prefix
- Assumes:
  - Each value is a serialized array of `i`, `to`, `subject`, `message`, `headers`, `attachments` and `at`, as the `pre_wp_mail` callback stores it; anything that unserializes to something else is dropped.
  - With `$after`, only messages whose number is greater than `$after` come back (it asks for `>= after + 1`).

## `ci_e2e_mail_clear`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_mail_clear`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_mail_clear` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Empties the test mailbox. The counter that numbers emails is kept, so a number is never used twice.

- Runs when:
  - rest `DELETE /ci-e2e/v1/mail`
  - cli `wp eval 'ci_e2e_mail_clear();'`: the last WP-CLI step of `tests/e2e/setup.sh` (only the debug log's removal follows), so the tests start with an empty mailbox
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - option `ci_e2e_m_<i>`: every one deleted, with one SQL `DELETE` (not `delete_option`, so WordPress's option cache is not told)
- Assumes:
  - The counter `ci_e2e_mail_next` is left alone, so a message's number is never used twice.

## `ci_e2e_ph_list`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ph_list`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_ph_list` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Reads the requests the server sent to PostHog, events and deletions, which the test site kept instead of sending, oldest first.

- Runs when:
  - rest `GET /ci-e2e/v1/posthog`: answered as `{ requests: [...] }`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_e2e_ph_<i>`: every option named `ci_e2e_ph_` and digits only (`REGEXP`), so not `ci_e2e_ph_next`, `ci_e2e_ph_down` or `ci_e2e_ph_personal`; ordered by the number
- Assumes:
  - Each value is `[ 'url' => string, 'body' => decoded JSON, 'ok' => bool, 'auth' => bool ]`, as the `pre_http_request` callback stores it for the hosts `us.i.posthog.com` (event batches) and `us.posthog.com` (deletions); anything else is dropped.
  - `auth` is only whether the Authorization header was exactly `Bearer ` and the stand-in personal API key: the header itself is never stored or answered.

## `ci_e2e_ph_clear`

- Id: `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_ph_clear`
- Page: `/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail/#fn-ci_e2e_ph_clear` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/mu-plugins/ci-e2e/outside-requests-and-mail.mdx`)

Forgets the kept PostHog requests, the server events still waiting in the site's queue and the deletions still waiting to be sent, with the erase task's next run, so a test starts from none.

- Runs when:
  - rest `DELETE /ci-e2e/v1/posthog`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - option `ci_e2e_ph_<i>`: deleted, every one
  - option `cic_analytics_q_<uuid>`: deleted, every one: the server events still waiting
  - option `cic_analytics_del_<Analytics ID>`: deleted, every one: the deletions still waiting to be sent to PostHog
  - option `cron`: every scheduled `cic_analytics_erase` removed (`wp_clear_scheduled_hook`)
- Assumes:
  - Leaves the counter `ci_e2e_ph_next` and the switches `ci_e2e_ph_down` and `ci_e2e_ph_personal` as they are, and any scheduled `cic_analytics_flush`, which then finds nothing to send.
