# careers-industry-core/inc/reviews/lifecycle.php

What a Review Event's status allows and when each of its windows opens and closes, and staff's Shift and Cancel for a whole Review Event.

A Review Event is always in one of three statuses: `active`, `moved` or `cancelled`. `active` is the usual one. `moved` means its Event or the Expo has a new time that the Review Event hasn't taken yet. `cancelled` means staff cancelled it.

Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Documented: 10. With facts: 10.

## `cic_rev_timing`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_timing` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Works out every "when" about a Review Event at one moment: when booking opens and closes, whether it is bookable now, whether it is over, and whether reminders are due.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: from the route callback, to refuse a sign-up after `signup_open`
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_takes_changes`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_public`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ends`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Assumes:
  - PURE. `$row['settings']` has `book_days` and `close_hours` (as `cic_rev_event` decodes them); days and hours are counted as 86400 and 3600 seconds, not calendar days.
  - `bookable` and `signup_open` are false unless the row is active; `closed`, `past`, `remind` and `schedule` do not look at the status.

## `cic_rev_session_end`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_session_end`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_session_end` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Works out when a Review Session ends: one Slot after it starts.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ends`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_open`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Assumes:
  - PURE. The Slot length is `settings.len` minutes, at least 1.

## `cic_rev_same_day`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_same_day`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_same_day` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether two moments fall on the same calendar day in a given time zone.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
- Assumes:
  - PURE. The day is the calendar day in `$tz`; its callers pass `cic_ev_tz()` (America/Chicago), not WordPress's time zone setting.

## `cic_rev_takes_changes`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_takes_changes`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_takes_changes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether a Review Event takes bookings and changes that add or move Review Sessions. Only an `active` one does.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Assumes:
  - PURE. Only status `active` takes changes: `moved` and `cancelled` do not.

Known quirks:

- **comment-mismatch, open** (`rev-lifecycle-only-file-comparing-status-untrue`, found batch 1 (Reviews)): lifecycle.php's top comment says "Only this file compares a Review Event's status", but other files compare it too.

  For example: the `event_moved` plan in change.php (`'moved'`), `cic_rev_other_dates_pick` (`'active'`), admin.php (`'moved'`) and `events/booking.php` (`'moved'`).

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:4-5, careers-industry-core/inc/reviews/change.php:457, careers-industry-core/inc/reviews/reviewers.php:649, careers-industry-core/inc/reviews/admin.php:636, careers-industry-core/inc/events/booking.php:180.

## `cic_rev_is_bookable`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_is_bookable` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether students can book a Review Event right now: booking is open, and an Event's Review Event only while its Event is open to the public.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Reads:
  - post `ci_event`: an Event's Review Event: its Event's status, password and `cic_ev_cancelled`, through `cic_event_rev_live`

## `cic_rev_is_listed`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_is_listed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether a Review Event shows in the lists: while it is `active` or waiting on a move, and an Event's only while its Event is open to the public.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: from the route callback (B7)
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_front`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`
- Reads:
  - post `ci_event`: through `cic_event_rev_live`, for an Event's Review Event

## `cic_rev_is_cancelled`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_is_cancelled` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether staff cancelled a Review Event.

- Runs when:
  - rest `GET /ci/v1/reviews/(?P<slug>[a-z0-9-]+)`: from the route callback
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: from the route callback
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow_entry`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Assumes:
  - PURE. It compares the row's `status` with `cancelled` and nothing else.

## `cic_rev_shift_blocked`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_shift_blocked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says why staff can't Shift a moved Review Event to its new time, or gives an empty string when they can.

- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_next_id`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
- Reads:
  - table `wp_cic_rev_events`: whether a row already has the new date's ID
- Assumes:
  - It reads outside the event's lock: the Session Change `event_moved` checks the same two things again inside it.

## `cic_rev_shift`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_shift` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Staff's Shift: moves a moved Review Event to its new time, with every Reviewer's offered times and every booked Review Session, through the Session Change `event_moved`.

- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_delta_text`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Reads:
  - table `wp_cic_rev_events`
- Writes:
  - table `wp_cic_rev_events`: through the Session Change `event_moved` (and the Reviewers, sessions and waitlist with it)
  - table `wp_cic_log`: a `rev_shift` line, after a move
- Sends:
  - email `rev_booked_student, rev_booked_reviewer`: updated invites, through the Session Change
- Assumes:
  - The caller has checked the person is staff.
  - Any `WP_Error` from the Session Change (busy, a rule such as a clash, a failed save) becomes `false`: the reason is dropped.

Known quirks:

- **question, open** (`rev-shift-every-error-is-false`, found batch 1 (Reviews)): `cic_rev_shift` turns every `WP_Error` from the Session Change into `false`, so staff's Shift action reports every failure as "busy".

  This includes a clash or not-moved refusal that appeared after `cic_rev_shift_blocked` was checked outside the lock, and a failed save (`cic_rev_save`). The admin action checks `cic_rev_shift_blocked` first, so a rule refusal here needs a change to land between that check and the lock.

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:100-108, careers-industry-core/inc/reviews/admin.php:458-469.

## `cic_rev_cancel_event`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_cancel_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Staff cancel a whole Review Event, through the Session Change `event_cancelled`: every session still to come is cancelled and everyone it touched is emailed once.

- Calls:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Called by:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Writes:
  - table `wp_cic_rev_events`: status `cancelled`, through the Session Change `event_cancelled` (and every session still to come)
  - table `wp_cic_rev_sessions`: every booked session still to come set `cancelled` (`cancelled_by` `staff`, `seq` + 1), through the Session Change
  - table `wp_cic_log`: a `rev_event_cancelled` line, through the Session Change
- Sends:
  - email `rev_event_cancelled`: through the Session Change: once to each student with a session still to come, each pending or approved Reviewer and each Reviewer with a session still to come, and each student on the waitlist (queued, with calendar cancellations for the sessions)
- Assumes:
  - The caller has checked the person is staff (or is the Expo's own follow-up code).
  - Any `WP_Error` becomes `false`, not only a busy event.

Known quirks:

- **comment-mismatch, open** (`rev-cancel-event-docblock-says-busy-only`, found batch 1 (Reviews)): `cic_rev_cancel_event`'s docblock says it "Returns false when the event was busy", but it returns false for any `WP_Error`, including `cic_rev_none` and `cic_rev_save`, and the admin action then reports each of them as busy.

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:110-116, careers-industry-core/inc/reviews/change.php:67-68, careers-industry-core/inc/reviews/admin.php:476-478.
