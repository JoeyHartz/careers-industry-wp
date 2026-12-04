# careers-industry-core/inc/accounts/signups.php

Signing up for Events on the site. Sign-up limits and waitlists, the emails that confirm, promote, remind and tell people of changes, check-in, and a test Event staff can try it all with.

An approved account can sign up for an upcoming Event on the site. Each sign-up is one row in a table of the database, `wp_cic_signups`: one person, one Event, one start time. An Event can have a sign-up limit. When it is full, people join a waitlist, and the first in line moves up when a place opens.

Page: `/codebase/careers-industry-core/inc/accounts/signups/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Documented: 27. With facts: 27.

## `cic_test_event_key`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_test_event_key`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_test_event_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Gives the test Event's key, which stands in for an Event's key in sign-up rows.

- Runs when:
  - filter `cic_events_for_site`: through a closure in this file, for the test Event's `id`
  - rest `GET, POST /ci-e2e/v1/event-signups`: test-only route in tests/e2e/mu-plugins/ci-e2e.php, for the test Event's rows
- Called by:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
  - `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Assumes:
  - The key is `md5( 'cic-test-event' )`, the same on every site; a real Event's key is `md5( 'ci_event:' . ID )`.

## `cic_test_event_ts`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_test_event_ts`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_test_event_ts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Gives the test Event's start time, and moves it to three days from now, at 4 pm, once it has passed or when staff turn the test Event on.

- Runs when:
  - filter `cic_events_for_site`: through a closure in this file, when the test Event is added to the list
  - admin `Settings › Accounts and sign-in`: the `cic_acct` setting's sanitize callback in admin.php calls it with `$renew` true when the test Event is on
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_test_event_ts`
- Writes:
  - option `cic_test_event_ts`: not autoloaded; set to three days from now at 4 pm Chicago when it has passed, or on renew unless it is more than a day away
- Assumes:
  - Sign-up rows at a start it moves away from are left as they are.

## `cic_test_event_visible`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_test_event_visible`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_test_event_visible` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Says whether the person looking sees the test Event: only when staff turned it on, and only for Administrators and the site's own test accounts.

- Runs when:
  - filter `cic_events_for_site`: through a closure in this file, which adds the test Event only when this says yes
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_acct`: `test`
  - user-meta `shibboleth_account`: set by the Shibboleth plugin on NetID accounts
- Assumes:
  - Any signed-in account that is not a NetID account (no `shibboleth_account`) and not external counts as a site test account, whatever its role.

## `cic_signup_cap`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_cap` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Gives an Event's sign-up limit: how many people can be confirmed before the rest join the waitlist. 0 means no limit.

- Calls:
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_key`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/events/store.php#cic_event_by_key`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
  - `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`
- Reads:
  - option `cic_acct`: `test_cap`, for the test Event
  - post `ci_event`: the Event with this key, in any status but trash
  - post-meta `cic_ev_cap`: through `cic_event_facts`; 0 when absent
- Assumes:
  - 0 means no limit; a key that is no Event's has no limit.

## `cic_signup_enabled`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_enabled` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Says whether sign-up is switched on for an Event. When it is off, the site shows no Sign up button.

- Runs when:
  - filter `cic_events_for_site`: through a closure in this file, for the test Event's `signup`
- Calls:
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_key`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/events/store.php#cic_event_by_key`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
- Reads:
  - option `cic_acct`: `test_off`, for the test Event
  - post `ci_event`
  - post-meta `cic_ev_signup`: through `cic_event_facts`; on when absent
- Assumes:
  - Only the switch: it does not look at the Event's state (Draft, Past, Cancelled) or its password.

## `cic_signup_event`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_event`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Finds an upcoming Event in the site's list by its key and start time.

- Calls:
  - `careers-industry-core/inc/events.php#cic_events_for_site`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
- Reads:
  - transient `cic_ev_site`: through `cic_events_for_site`, the cached list (up to ten minutes old), with the `cic_events_for_site` filter applied for the current user
- Assumes:
  - Matches both the key and the start; only upcoming Events the current user's list holds are found.

## `cic_signup_counts`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Counts how many people are confirmed and how many are on the waitlist for one Event at one start.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Reads:
  - table `wp_cic_signups`: counts by status for the key and start; only `confirmed` and `waitlist` are kept
- Assumes:
  - Takes no lock: callers that act on the counts hold the sign-up lock.

## `cic_signup_get`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_get`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Reads one person's sign-up row for one Event at one start, whatever its status.

- Runs when:
  - test `dev/checks.php`: lifted and run against an in-memory table
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_move_locked`
- Reads:
  - table `wp_cic_signups`: the one row of the key, start and user, any status (unique key `one_per_user`)

## `cic_signup_live`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_live`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Counts the live sign-ups of an Event, confirmed or on the waitlist, at any start.

- Runs when:
  - test `dev/checks.php`: lifted and run against an in-memory table
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/store.php#cic_event_people`
- Reads:
  - table `wp_cic_signups`: rows of the key with status `confirmed` or `waitlist`, at any start

## `cic_signup_move`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_move`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_move` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Moves an Event's sign-ups to its new start when staff change its time, and refreshes each row's copy of the title, time and place. It takes the locks, and hands the writing to `cic_signup_move_locked`.

- Runs when:
  - test `dev/checks.php`: lifted and run against an in-memory table with locks and transactions
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_move_locked`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
- Writes:
  - table `wp_cic_signups`: through `cic_signup_move_locked`
  - transient `cic_ev_site`: deleted by `cic_ev_site_bust` (with `cic_ev_cal` and `cic_ev_old_miss`) when the start changed and the move worked, before the locks are let go
- Assumes:
  - Takes the lock `signup_<md5(key|ts)>` of each distinct start in ascending order, 10 seconds each; returns -1 having changed nothing when one cannot be had.
  - On -1 the caller must not act as if the rows moved (`cic_event_after_save` tries once more, then puts the Event's time back).

## `cic_signup_move_locked`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_move_locked`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_move_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Does the writing of a move, all in one transaction: removes each person's second row, moves the rest to the new start, refreshes the copy, and sets the reminder to go again when asked.

- Runs when:
  - test `dev/checks.php`: lifted, run through `cic_signup_move`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_get`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_move`
- Reads:
  - table `wp_cic_signups`: rows at the old start, each person's row at the new start, and the count at the new start
- Writes:
  - table `wp_cic_signups`: in one transaction: deletes the lower-ranked of a person's two rows, moves the rest to `$new_ts`, refreshes `event_title`/`event_when`/`event_loc` and `updated`, and with `$rearm` sets `reminded` to 0 on live rows; ROLLBACK and -1 on any failed write or COMMIT
- Assumes:
  - The caller holds the sign-up locks of both starts.
  - The table supports transactions (the result of `START TRANSACTION` is not checked).
  - Returns the rows at the new start plus the rows deleted. Two confirmed rows merged can leave more confirmed than the limit; nobody is removed.

## `cic_signup_map`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_map`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_map` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Lists a person's live sign-ups, as a lookup from "key:start" to `confirmed` or `waitlist`, for the site's scripts.

- Runs when:
  - rest `POST /ci/v1/signups`: the route callback in rest.php answers with it after a sign-up or cancel
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
- Reads:
  - table `wp_cic_signups`: the user's `confirmed` and `waitlist` rows starting later than a day ago
- Assumes:
  - Returned as an object (`{}` when empty), keyed `key:ts`.

## `cic_signup_list`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_list`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Lists a person's live sign-ups for their account page, soonest first, with their place on any waitlist.

- Runs when:
  - rest `POST /ci/v1/signups`: the route callback in rest.php answers with it after a sign-up or cancel
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - table `wp_cic_signups`: the user's live rows, earliest start first, plus one count per waitlisted row for its place in line
- Assumes:
  - A waitlist place is 1 + waitlisted rows of the same key and start with a smaller `id`; `past` is a start more than six hours ago.

## `cic_signup_when`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_when`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_when` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Writes when an Event is, as people read it in their account and emails: "Tuesday, March 16 · 6–8 pm".

- Runs when:
  - test `dev/checks.php`: lifted; checked through `cic_event_signup_copy` ("Tuesday, March 16 · 6–8 pm")
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_signup_copy`
- Assumes:
  - `$e` has `ts` and `time` (an Event list entry); the date is written `l, F j` in Chicago.

Known quirks:

- **text-mismatch, open** (`signup-email-samples-short-dates`, found batch 3 (Accounts)): The sample values of the six sign-up emails (seen by staff in Settings › Email) write the time as "Thu, Dec 3 · 6–8 pm", but the real `event_when` from cic_signup_when is "Thursday, December 3 · 6–8 pm"; and event_reminder's `to` points at "Settings › Accounts › Reminders", while the setting is "Event reminders" on Settings › Accounts and sign-in.

  Only the preview is affected; real emails use the stored copy.

  Evidence: careers-industry-core/inc/accounts/signups.php:250 (format 'l, F j'), 495-497, 523-525, 549-551, 575-577, 603-608, 630-632 (samples); 562 (event_reminder `to`); careers-industry-core/inc/accounts/admin.php:895 (the setting's label "Event reminders"); careers-industry-core/inc/admin-menu.php:289 ("Accounts and sign-in"); dev/checks.php:1473 expects "Tuesday, March 16 · 6–8 pm".

## `cic_signup_add`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_add`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Signs a person up for an Event at one start: takes the lock, lets `cic_signup_add_locked` decide and save, lets go, then sends the email.

- Runs when:
  - rest `POST /ci/v1/signups`: from the route callback in rest.php when `cancel` is empty
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: Sign up on the Event page
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_signups`: through `cic_signup_add_locked`
  - table `wp_cic_log`: `signup`, through the function it calls
- Sends:
  - email `event_confirmed`: when confirmed; sent at once after the lock is let go
  - email `event_waitlist`: when waitlisted, with the place in line; sent at once after the lock is let go
- Assumes:
  - Returns a `WP_Error` (503) when the lock `signup_<md5(key|ts)>` cannot be had in 10 seconds.
  - The route has checked that someone is signed in, and passes the current user's ID.

## `cic_signup_open_copy`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_open_copy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Decides whether an Event takes a sign-up for a given start right now, and gives the copy of its title, time and place the row will keep. Or the reason it refuses.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: a sign-up for a closed Event gets the closed answer and writes nothing
- Calls:
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_key`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_event`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_when`
  - `careers-industry-core/inc/events/store.php#cic_event_by_key`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/rules.php#cic_event_signup_refusal`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_signup_copy`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
- Reads:
  - post `ci_event`: status, password and title of the Event with this key
  - post-meta `cic_ev_start`: with the Event's other facts (`end`, `cancelled`, `signup`, `loc`, `allday`), through `cic_event_facts`
  - transient `cic_ev_site`: for the test Event only, through `cic_signup_event`
- Assumes:
  - Called under the sign-up lock of `$ts`.
  - Returns `WP_Error`s with code `cic_signup`: 404 "That event isn’t open for sign-up.", 409 "That event has already started." or 409 "Sign-ups aren’t open for this event."

Known quirks:

- **dead-code, open** (`signup-test-event-started-unreachable`, found batch 3 (Accounts)): For the test Event the `started` refusal can't happen: the list it is found in always gives the test Event a start still to come, because cic_test_event_ts moves a passed start three days ahead, so a started test Event is not found and gets the 404 "isn’t open" answer instead.

  Harmless (bar a race of under a second). Noted so nobody relies on the 409 for the test Event.

  Evidence: careers-industry-core/inc/accounts/signups.php:284-288 (lookup in the list, then `(int) $e['ts'] < time() ? 'started'`), 21-26 (cic_test_event_ts renews a start that has passed), 43 (the filter builds the entry from cic_test_event_ts()).

## `cic_signup_add_locked`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_add_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Takes a sign-up under the lock: checks the account and the Event, decides confirmed or waitlist, saves the row, logs it, and hands back the email for the caller to send.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_get`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add`
- Reads:
  - table `wp_cic_signups`: the person's row and the counts
  - user-meta `cic_status`: through `cic_user_status`
- Writes:
  - table `wp_cic_signups`: inserts a row, or reuses the person's cancelled row (same `id`) with a new status, `created`, `reminded` 0 and `checked_in` NULL
  - table `wp_cic_log`: `signup`, through `cic_log`
- Assumes:
  - The caller holds the sign-up lock and sends the returned `mail` after letting go.
  - Returns `WP_Error`s with code `cic_signup`: 403 when not approved or without the `events` permission, 500 when the write failed.
  - An existing live row is left as it is and returned with position 0 and no email.

Known quirks:

- **bug, open** (`signup-rejoin-keeps-old-place-in-line`, found batch 3 (Accounts)): Signing up again reuses the person's cancelled row with its old `id`, and the waitlist is ordered by `id`, so someone who cancelled and signs up again goes ahead of everyone who joined the waitlist after their first sign-up, while their email gives a place at the back.

  The unique key `one_per_user` forces reuse of the row, but the code resets `created` and keeps `id`. Example: A signs up (id 5) and cancels; B and C join the waitlist (ids 9, 10); A signs up again while full. A is told "number 3", but the account page says 1 and `cic_signup_promote` moves A up first. Ordering by `created` (or giving the row a new id) would match the email.

  Evidence: careers-industry-core/inc/accounts/signups.php:348-356 (update of the existing row by its id), 364 (position = waitlist count + 1), 451 (promote: ORDER BY id ASC), 232 (account page place: waitlisted rows with smaller id), 720 (staff list: ORDER BY status, id); core.php:74 (one_per_user).

## `cic_signup_cancel`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Cancels a person's sign-up: takes the lock, lets `cic_signup_cancel_locked` cancel and move the next person up, lets go, then emails whoever moved up.

- Runs when:
  - rest `POST /ci/v1/signups`: from the route callback in rest.php when `cancel` is set
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_signups`: through `cic_signup_cancel_locked`
  - table `wp_cic_log`: `signup_cancel` and `waitlist_promoted`, through `cic_signup_cancel_locked`
- Sends:
  - email `event_promoted`: to each person moved up, sent at once after the lock is let go
- Assumes:
  - Returns a `WP_Error` (503) when the lock cannot be had in 10 seconds.

## `cic_signup_cancel_locked`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_cancel_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Cancels under the lock: marks the row cancelled, logs it and, if it was confirmed, moves people up from the waitlist.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_get`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel`
- Reads:
  - table `wp_cic_signups`
- Writes:
  - table `wp_cic_signups`: status `cancelled` and `updated`; promotions through `cic_signup_promote`
  - table `wp_cic_log`: `signup_cancel`, through `cic_log`; `waitlist_promoted` through `cic_signup_promote`
- Assumes:
  - The caller holds the sign-up lock and sends the emails added to `$mails`.
  - Returns true when there was nothing live to cancel.

## `cic_signup_promote_now`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_promote_now` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Moves people up from an Event's waitlist when a place was freed outside a sign-up or a cancel, under the same lock, and emails them after.

- Runs when:
  - admin `Tools › Erase Personal Data`: the Event sign-ups eraser in inc/privacy.php, for each upcoming Event where the person was confirmed
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Writes:
  - table `wp_cic_signups`: through `cic_signup_promote`
  - table `wp_cic_log`: `waitlist_promoted`, through `cic_signup_promote`
- Sends:
  - email `event_promoted`: to each person moved up, after the lock is let go
- Assumes:
  - When the lock cannot be had in 10 seconds nobody moves up now; a later cancel or save of the Event promotes.

## `cic_signup_promote`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_promote` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Moves people from the waitlist to confirmed, first in line first, while there is room.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`
- Reads:
  - table `wp_cic_signups`: the counts, then the waitlisted row with the smallest `id`, one at a time
- Writes:
  - table `wp_cic_signups`: status `confirmed` and `updated` on each row moved up
  - table `wp_cic_log`: `waitlist_promoted`, through `cic_log`
- Sends:
  - email `event_promoted`: only when called without `$mails`; otherwise each email is added to `$mails` for the caller
- Assumes:
  - The caller holds the sign-up lock of `$ts`.
  - Does nothing for a start that has passed; stops at the first failed update.

Known quirks:

- **text-mismatch, open** (`signup-promoted-email-says-someone-cancelled`, found batch 3 (Accounts)): The "Off the waitlist" email (event_promoted) says "someone cancelled, so you’ve moved off the waitlist", but people also move up when staff raise the limit, when an account is deleted, and when a person's data is erased.

  Staff can reword it under Settings › Email, but the default wording is wrong when a place opens because the limit was raised.

  Evidence: careers-industry-core/inc/accounts/signups.php:538 (body); careers-industry-core/inc/events/lifecycle.php:157-158 (promote after a save, e.g. a higher limit); careers-industry-core/inc/accounts/core.php:563-569; careers-industry-core/inc/privacy.php:346-351; tests/e2e/specs/34-event-sign-ups.spec.js:616 ("raising the limit moves the next person off the waitlist and sends them the usual email").
- **dead-code, open** (`signup-promote-send-now-path-unused`, found batch 3 (Accounts)): The send-at-once path (no `$mails` list) is never used: both callers pass `$mails`, so promotion emails always go after the lock.

  The docblock still offers it. Sending under the lock is what P5 avoids, so a future caller using it would bring the problem back.

  Evidence: careers-industry-core/inc/accounts/signups.php:412 (cic_signup_cancel_locked passes $mails), 429 (cic_signup_promote_now passes $mails), 467-468 (the unused branch); grep for cic_signup_promote( finds no other caller in careers-industry-core, careers-industry, dev or tests.

## `cic_signup_mail_args`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_mail_args` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Prepares one of the six sign-up emails for one person: which email, to which address, and the words to fill its placeholders with.

- Runs when:
  - test `dev/checks.php`: lifted and run with a stand-in account
- Calls:
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
  - `careers-industry-core/inc/emails.php#cic_email_block`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
- Reads:
  - other `the user`: `get_userdata`: email, first name, display name
- Assumes:
  - `$row` has `event_title`, `event_when` and `event_loc` (a sign-up row as an array).
  - Returns `[ 'event_' . $kind, email, vars ]`, or null when the account does not exist; the address is not checked here.

## `cic_signup_mail`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_mail`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Sends one sign-up email to one person straight away.

- Calls:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`
  - `careers-industry-core/inc/emails.php#cic_email`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`
- Sends:
  - email `event_<kind>`: sent at once through `cic_email` (not the queue) when the address passes `is_email`: `event_confirmed`, `event_waitlist` or `event_promoted` from this file's callers
- Assumes:
  - A failed send is not retried or reported.

## `cic_signup_reminder_wanted`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_reminder_wanted`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_reminder_wanted` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Says whether a sign-up should get its day-before reminder: always for the test Event, and for a real Event only while it is Published, not Cancelled, and still at the row's start.

- Runs when:
  - test `dev/checks.php`: lifted and run for each case (P10, I2)
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
- Assumes:
  - PURE. `$event_status` is '' when the key is no Event's (one in the Trash included).

## `cic_signup_queue_reminders`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_queue_reminders` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Each morning, puts a reminder in the mail queue for everyone confirmed for an Event tomorrow, if the Event is still on.

- Runs when:
  - cron `cic_acct_daily`: through a closure in `core.php`, each morning
  - rest `POST /ci-e2e/v1/signup-reminders`: test-only route in tests/e2e/mu-plugins/ci-e2e.php
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: The day before
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_key`
  - `careers-industry-core/inc/events/store.php#cic_event_by_key`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_reminder_wanted`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_acct`: `reminders`; stops when off
  - table `wp_cic_signups`: `confirmed` rows with `reminded` 0 starting tomorrow (Chicago)
  - post `ci_event`: each row's Event, once per key, for its status
  - post-meta `cic_ev_cancelled`: through `cic_event_facts`
  - post-meta `cic_ev_start`: through `cic_event_facts`: whether the row is at the Event's stored start
- Writes:
  - table `wp_cic_signups`: `reminded` = 1 on each row it does not skip, whether or not an email was queued
  - table `wp_cic_mailq`: through `cic_email_queue`
- Sends:
  - email `event_reminder`: queued, sent later by the mail queue
- Assumes:
  - A skipped row is left unmarked, so an Event Published again before its day still reminds.
  - Waitlisted people are not reminded.

Known quirks:

- **question, open** (`signup-reminder-marked-when-not-queued`, found batch 3 (Accounts)): Each row that is not skipped is marked `reminded = 1` even when no reminder was queued (no account, an invalid address, or `cic_email_queue` returning false), so a reminder that failed to queue is never tried again.

  For a deleted account this is harmless. For a queue insert that failed, the person silently gets no reminder. Question for the owner: mark only when queued?

  Evidence: careers-industry-core/inc/accounts/signups.php:707-711 (the update runs outside the `if ( $m && is_email( $m[1] ) )` and ignores cic_email_queue's result); careers-industry-core/inc/emails.php:161-167 (cic_email_queue can return false).

## `cic_signup_people`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_people`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Lists everyone signed up for one Event at one start: confirmed first, then the waitlist, each in the order they signed up.

- Runs when:
  - admin `admin_post_cic_signups_csv`: the sign-ups CSV download, through a closure in admin.php
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
- Reads:
  - table `wp_cic_signups`: `confirmed` then `waitlist` rows of the key and start, by `id`

## `cic_signup_checkin`

- Id: `careers-industry-core/inc/accounts/signups.php#cic_signup_checkin`
- Page: `/codebase/careers-industry-core/inc/accounts/signups/#fn-cic_signup_checkin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signups.mdx`)

Checks a person in at the door, or undoes it.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
- Reads:
  - table `wp_cic_signups`: the row by `id`
- Writes:
  - table `wp_cic_signups`: `checked_in`: the UTC time, or NULL for Undo
  - table `wp_cic_log`: `checked_in` on a check-in only
- Assumes:
  - The caller has checked `manage_options` and the `cic_checkin` nonce (`cic_signups_page` does); the row's status is not checked.
