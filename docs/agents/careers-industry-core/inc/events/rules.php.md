# careers-industry-core/inc/events/rules.php

The rules of Events. Pure functions that clean an Event's facts and work out its address, its state, its dates as visitors read them, and its entry in the lists.

This file holds the rules of Events: what counts as a good date, what an Event's address is, whether it is a Draft, Published, Past or Cancelled, and how its date reads on the site.

Page: `/codebase/careers-industry-core/inc/events/rules/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Documented: 17. With facts: 17.

## `cic_event_clean`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_clean`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Checks and cleans what staff typed into an Event's Details box. It hands back the Event's facts ready to save, or a message saying what to fix.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Assumes:
  - `$in` is what the Details box posted (`cic_ev[...]`), as strings; a missing key counts as empty.
  - The caller stores the result (`cic_event_save_facts`) only when it is not a `WP_Error`; this function writes nothing.
  - Only a Portfolio Reviews Event (`type` `reviews`) can have `booking`; with it on, `signup` is 0 and `cap` 0.

## `cic_event_slug`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_slug`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Makes the last part of an Event's web address from its title and its start date, like `resume-clinic-2027-02-09`.

- Runs when:
  - test `dev/checks.php`: several checks call it with literal titles and dates
- Called by:
  - `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Assumes:
  - The caller makes the result unique: two Events with the same title and start date get the same string here. `cic_event_upkeep_slug` passes it through WordPress's `wp_unique_post_slug`.
  - The caller chooses the time zone: the date at the end is the start's calendar date in `$tz`.

Known quirks:

- **question, open** (`event-slug-check-expects-stand-in-output`, found pilot (Events)): One check in `dev/checks.php` expects `window-x-1clinic-2027-02-09` for the title `<script>window.__x=1</script>Clinic`, but on a real site this function gives `window-x1clinic-2027-02-09`.

  The checks run without WordPress, against the simpler `sanitize_title` stand-in in `dev/wp_shim.php`, which turns `=` into a hyphen where WordPress removes it. The function is fine; only that check's expected value differs from what a real site makes.

## `cic_event_state`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_state`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_state` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Says which of four states an Event is in: `draft`, `published`, `past` or `cancelled`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`
  - `careers-industry-core/inc/events/series.php#cic_event_series_box`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
- Assumes:
  - Any `post_status` but `publish` (scheduled, private, pending, trash) is `draft`.
  - `$end` is the stored end; an end of 0 on a Published Event reads as `past` (or `cancelled`).

## `cic_event_change_mails`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_change_mails`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_change_mails` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Decides whether a save emails the people signed up for an Event: yes only when a Published Event's time or place changed.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_move_plan`
- Assumes:
  - `$state` is the Event's state before the save (a first publish is passed as `draft`); `cic_event_move_plan` passes `published` to ask only whether the time or place changed.
  - Only start, end, all-day and the place (trimmed) count; a new title, description or link emails nobody.

## `cic_event_guard`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_guard`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_guard` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Gives the sentence that stops a Published Event with people signed up from being taken out of Published, or empty text when it may go.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_decision`
- Assumes:
  - `$people` is already counted by the caller (`cic_event_people`): live sign-ups plus the Review Event's people.

## `cic_event_can_restore`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_can_restore`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_can_restore` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Says whether a Cancelled Event can be restored: only when cancelling it emailed nobody.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
- Assumes:
  - `$mailed` is the stored `cic_ev_cancel_mailed` count of the cancellation.

## `cic_event_signup_open`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_signup_open`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_signup_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Says whether an Event itself takes sign-ups now: Published, sign-up on, and not yet started.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/store.php#cic_event_view`
- Assumes:
  - Only the Event's part of P11: whether the visitor's account may sign up, a password (S2) and a Review Event are the caller's to check.

## `cic_event_redate_refusal`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_redate_refusal`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_redate_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Stops staff from giving an Event that has passed a new date still to come while people signed up for it, or were reviewed at it. It hands back the sentence that refuses the save, or empty text.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Assumes:
  - `$old_end` is the stored end before the save (0: no date yet), and `$live` and `$reviews` are counted by the caller.

## `cic_event_signup_refusal`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_signup_refusal`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_signup_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Says why a sign-up for an Event is refused (`closed`, `started` or `off`), or gives empty text when it may be taken.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
- Assumes:
  - `$state` and `$start` are read from the stored Event by the caller; `$ts` is the start the sign-up asked for.

## `cic_event_times`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_times`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_times` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Writes an Event's time of day the short way: `4–5 pm`, `10 am–3:30 pm` or `4 pm`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/rules.php#cic_event_when`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
- Assumes:
  - An end that is not after the start, or 24 hours or more after it, gives the start time alone.

## `cic_event_when`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_when`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_when` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Writes when an Event is, as visitors read it, such as `Tue, Mar 16 · 4–5 pm` or `Mar 20 – Apr 11`, and says whether it is happening now.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/rules.php#cic_event_times`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/rules.php#cic_event_row`
  - `careers-industry-core/inc/events/series.php#cic_event_series_box`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
- Assumes:
  - An all-day `$end` is the midnight after the last day; a timed `$end` is the last moment itself, so a timed Event ending at midnight shows as two days.
  - The year is left out of a date in the same calendar year as `$now` (in `$tz`).

## `cic_event_path`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_path`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_path` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Joins the page an Event sits under and its slug into its path, like `events/workshops/resume-clinic-2027-02-09`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
- Assumes:
  - `$bases` is `cic_event_bases()`'s answer; with neither `$type` nor `''` in it the path is the slug alone, and `cic_event_url` uses the plain `?ci_event=` form before it gets here.

## `cic_event_form_values`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_form_values`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_form_values` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Turns an Event's saved start and end back into what the Details box shows: a date, an end date, a from time and a to time.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_times`
- Assumes:
  - A start of 0 (a Draft with no date) gives four empty strings.

## `cic_event_row`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_row`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Shapes one Event into the entry the site's lists read, with the short names the theme's JavaScript expects.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/rules.php#cic_event_when`
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_signup_copy`
  - `careers-industry-core/inc/events/rules.php#cic_event_rows_with_expo`
- Assumes:
  - `$ev` holds the facts plus `key`, `title`, `url` and `img`; `type` is always `''` and `rev` always `''` here, set later by the caller (the Expo row, a Review Event).

## `cic_event_rows_live`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_rows_live`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_rows_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Drops the entries of Events that have ended since the list was saved, keeping the rest in order.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_site`

## `cic_event_rows_folded`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_rows_folded`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_rows_folded` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Shows each Series once on a list: its Events for the same Event Type and audience become one entry, led by the earliest, with its first three dates.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_lists`
- Assumes:
  - Each row's `date` is a `Y-m-d` list date (`cic_event_row`); the fold keys on `series`, `page` and `aud` together.

## `cic_event_rows_with_expo`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_rows_with_expo`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_rows_with_expo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Adds the current Illinois Design Expo to the list as one entry, in date order, while it is public and not yet over.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/rules.php#cic_event_row`
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_lists`
- Assumes:
  - `$rows` are already in start order (`ts`); the Expo's row goes after every row starting at or before its start.
