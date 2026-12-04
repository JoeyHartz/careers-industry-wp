# careers-industry-core/inc/reviews/reviewers.php

Staff's decision on a Reviewer, a Reviewer withdrawing, saving the times a Reviewer offers, and changing their profile, each made safe against a booking landing at the same moment.

Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

Documented: 43. With facts: 43.

## `cic_rev_set_status`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/#fn-cic_rev_set_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

Carries out staff's decision on a sign-up: approved, declined or pending. It refuses to decline a Reviewer who still has reviews booked, and emails the Reviewer when they are approved or declined.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewer_upcoming`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
- Reads:
  - table `wp_cic_rev_reviewers`: before and again under the event's lock
  - table `wp_cic_rev_sessions`: the Reviewer's booked sessions still to come, before a decline
  - table `wp_cic_rev_events`
- Writes:
  - table `wp_cic_rev_reviewers`: `status` and `updated`, under the lock
- Sends:
  - email `rev_reviewer_approved`: queued, after the lock, when the status changed to approved
  - email `rev_reviewer_declined`: queued, after the lock, when the status changed to declined
  - event `cic_rev_reviewer_status`: a WordPress action, when the status changed (`sessions.php` tells the waitlist on an approval)
- Assumes:
  - It does not check who is asking: its callers are staff's admin action (`cic_rev_do_status`) and `cic_rev_copy_slots`, which approves a copy only when the original sign-up is approved.
  - A status that is already the one asked for returns `true` with nothing written and nobody emailed, so `true` does not mean an email went out.

## `cic_rev_withdraw`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/#fn-cic_rev_withdraw` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

A Reviewer withdraws from a Review Event: they can no longer be booked, their upcoming Review Sessions are cancelled, each student is told and can book again, and staff are told once.

- Runs when:
  - rest `DELETE /ci/v1/reviews/reviewer/(?P<rid>\d+)`: from the route callback
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_reviewers`
- Writes:
  - table `wp_cic_rev_reviewers`: status `withdrawn`, through the Session Change `reviewer_withdrew`; and a claim through `cic_rev_reviewer_can` → `cic_rev_claim`
  - table `wp_cic_rev_sessions`: each of their booked sessions still to come set `cancelled` (`cancelled_by` `reviewer`), through the Session Change
  - table `wp_cic_log`: a `rev_withdraw` line, through the Session Change
- Sends:
  - email `rev_cancelled_reviewer`: queued to each student whose session was cancelled, through the Session Change
  - email `rev_staff_alert`: queued once, through the Session Change
  - email `rev_slot_open`: to the waitlist, through the Session Change, when a session was cancelled and booking is open
  - response `cic_rev_forbidden`: `This link doesn’t work.` (401 without an account, else 403) when the asker may not change the sign-up; any `WP_Error` of the Session Change is passed back
- Assumes:
  - The Session Change `reviewer_withdrew` refuses a sign-up that is not pending or approved, or whose Review Event is past; this function checks only who is asking.

## `cic_rev_set_slots`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/#fn-cic_rev_set_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

Saves the times a Reviewer offers. It keeps only real Slots of the Review Event, refuses to drop a time a student has booked, and tells the waitlist when a new time appears.

- Runs when:
  - rest `PATCH /ci/v1/reviews/reviewer/(?P<rid>\d+)`: from the route callback, when `slots` is an array
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
- Reads:
  - table `wp_cic_rev_reviewers`: before and again under the event's lock
  - table `wp_cic_rev_events`
  - table `wp_cic_rev_sessions`: the Reviewer's booked Slot starts
- Writes:
  - table `wp_cic_rev_reviewers`: `slots` (only Slots of the event) and `updated`
- Sends:
  - event `cic_rev_slots_added`: a WordPress action, after the lock, when a time was added (`sessions.php` tells the waitlist)
- Assumes:
  - The caller has checked who is asking; it does not look at the sign-up's status, so a declined or withdrawn sign-up's times can still be saved.

Known quirks:

- **question, open** (`rev-set-slots-declined-reviewer-can-save`, found batch 1 (Reviews)): A declined or withdrawn Reviewer with an account can still save their times: `cic_rev_reviewer_can` lets the owner through whatever the sign-up's status, and `cic_rev_set_slots` doesn't check it either.

  Only the token path checks the status (`cic_rev_token_live`). Students can't book such a Reviewer, because the lists use `cic_rev_approved`. But the save still fires `cic_rev_slots_added`, which can email the waitlist when other approved Reviewers have open times.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:428, careers-industry-core/inc/reviews/reviewers.php:524-569, careers-industry-core/inc/reviews/rest.php:115-128.

## `cic_rev_set_profile`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/changes/#fn-cic_rev_set_profile` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/changes.mdx`)

Saves a change to a Reviewer's profile: name, organization, job title, bio, areas, whether they are listed, and their Reviewer Mode. The email address can't change.

- Runs when:
  - rest `PATCH /ci/v1/reviews/reviewer/(?P<rid>\d+)`: from the route callback, when the body has any of name, org, title, bio, areas, public or mode
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_clean`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_reviewers`
  - table `wp_cic_rev_events`
- Writes:
  - table `wp_cic_rev_reviewers`: name, org, title, bio, areas, public and `updated`, outside the event's lock; mode and room only through the Session Change `reviewer_room_changed`
  - table `wp_cic_rev_sessions`: `seq` + 1 on each of their booked sessions still to come, through the Session Change, when the mode change moves where those sessions happen
- Sends:
  - email `rev_booked_student, rev_booked_reviewer`: updated invites (queued), through the Session Change `reviewer_room_changed`, when where the sessions happen changed
  - response `WP_Error`: `cic_bad` with the field errors; or, when only the mode change failed, the Session Change's error with `Your details were saved, but…` before its message
- Assumes:
  - The caller has checked who is asking; the email is never changed.
  - Fields not sent keep their saved values, but the whole profile is cleaned again against today's Expertise Areas and the event's format.

Known quirks:

- **bug, open** (`rev-set-profile-removed-areas-block-save`, found batch 1 (Reviews)): `cic_rev_set_profile` re-checks the whole profile against today's Expertise Areas. A Reviewer whose areas were all removed from the list can't save any change, not even a name fix, until they pick a current area.

  Fields not sent are filled from the saved row (`array_intersect_key( $in, $now ) + $now`). `cic_rev_reviewer_clean` keeps only areas that are in `cic_rev_areas()`, and having none left gives the error `Choose at least one area.`

  Evidence: careers-industry-core/inc/reviews/reviewers.php:583-596, careers-industry-core/inc/reviews/reviewers.php:39, careers-industry-core/inc/reviews/reviewers.php:57-59.
- **bug, open** (`rev-patch-reviewer-times-saved-before-profile-error`, found batch 1 (Reviews)): When one `PATCH /ci/v1/reviews/reviewer/<rid>` carries both `slots` and profile fields, the route saves the times first. A profile error then comes back after the times are already saved, and the answer doesn't say so.

  The problem is in the route callback in `rest.php`, which is not a function of its own, so the note is attached to the profile save. `cic_rev_set_profile` itself says "Your details were saved, but…" when only its mode change fails. The route has no such message for the times.

  Evidence: careers-industry-core/inc/reviews/rest.php:123-135, careers-industry-core/inc/reviews/reviewers.php:623-625.

## `cic_rev_other_dates_pick`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_pick`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_other_dates_pick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

From a list of Review Events, picks the other dates of one: those still to come that belong to the same Series (or, for a Review Event that isn't an Event's, have the same `uid`), earliest first.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
- Assumes:
  - For an Event's Review Event each row in `$rows` carries `event` (from `cic_rev_other_dates_event`); a row without it is never picked.

## `cic_rev_other_dates_event`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_event`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_other_dates_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

Gathers the four facts about an Event that `cic_rev_other_dates_pick` needs: its Series, its post status, whether it is Cancelled, and whether booking is on.

- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
- Reads:
  - post-meta `cic_ev_*`: through `cic_event_facts`: the Series, Cancelled and booking

## `cic_rev_other_dates`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_other_dates` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

Reads the other dates of a Review Event as full rows: for an Event's, the Review Events of the other Events in its Series; for any other, the Review Events with the same `uid`.

- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_event`
  - `careers-industry-core/inc/events/series.php#cic_event_series_members`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_pick`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
- Reads:
  - post `ci_event`: the row's Event and the other members of its Series
  - table `wp_cic_rev_events`: for a row that is not an Event's: the other rows with the same `uid` (trimmed, any case); for an Event's: each Series member's Review Event, through `cic_event_rev`

## `cic_rev_series_targets`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_series_targets` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

Lists the other dates a Reviewer could still join: open to the public, still taking Reviewer sign-ups, and not joined with this email address yet.

- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
- Reads:
  - table `wp_cic_rev_reviewers`: whether the sign-up's email already signed up at each other date, whatever that sign-up's status

## `cic_rev_copy_slots`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/other-dates/#fn-cic_rev_copy_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/other-dates.mdx`)

Signs a Reviewer up for every other date they could join, with the same profile and the same times of day, and approves each copy if staff already approved them.

- Runs when:
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/copy`: from the route callback
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_clean`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_rev_reviewers`: a new sign-up per other date, through `cic_rev_signup`, its times through `cic_rev_set_slots`, and an approval through `cic_rev_set_status` when the original is approved and that date's `approve_all` is off
- Sends:
  - email `rev_reviewer_approved`: through `cic_rev_set_status`, for a copy it approves that was still pending
  - email `rev_slot_open`: to that date's waitlist, through the actions `cic_rev_slots_added` (`cic_rev_set_slots`) and `cic_rev_reviewer_status` (`cic_rev_set_status`), when booking is open there and a time is open
  - event `cic_rev_reviewer_added`: per new sign-up, through `cic_rev_signup`
- Assumes:
  - The caller has checked who is asking; the original sign-up's status is not checked, so a declined or withdrawn sign-up can be copied.
  - A date whose profile does not clean (for example, none of its areas is in today's list) or whose sign-up fails is skipped without saying so.

Known quirks:

- **question, open** (`rev-copy-slots-declined-reviewer-can-copy`, found batch 1 (Reviews)): A declined or withdrawn Reviewer with an account can copy their sign-up to the Series' other dates. At any date where `approve_all` is off, the copy is approved at once.

  Neither `cic_rev_reviewer_can` nor `cic_rev_copy_slots` checks the original sign-up's status. `cic_rev_signup` approves an account that passes `cic_rev_account_ok` whenever that date's `approve_all` is empty. The same person could also sign up at each date through the form and be approved the same way, so this may be acceptable: staff's decline applies to one Review Event only.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:740-781, careers-industry-core/inc/reviews/reviewers.php:192, careers-industry-core/inc/reviews/reviewers.php:428.

## `cic_rev_mine`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_mine` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Finds a signed-in person's own sign-up at a Review Event and gives what they see of it, or nothing when they haven't signed up there.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: from the route callback, for a signed-in sign-up's answer
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Reads:
  - table `wp_cic_rev_reviewers`: the account's first sign-up at the event, by account or by the account's email
- Writes:
  - table `wp_cic_rev_reviewers`: through `cic_rev_claim`: a sign-up made with the account's verified email becomes the account's
- Assumes:
  - A sign-up found by email but not claimed (the email is not verified) is still returned, without the times to manage (`cic_rev_manage_view( $r, false )`).

Known quirks:

- **security, open** (`rev-mine-shows-unverified-email-signups`, found batch 1 (Reviews)): `cic_rev_mine` finds sign-ups by the account's email even when that email isn't verified, and returns the sign-up's card, email and status. This tells an unverified account whether that address signed up as a Reviewer.

  `cic_rev_signups_of` matches `user_id` OR `email`. `cic_rev_claim` refuses an unverified email (its comment says "An unverified email gains nothing"), but `cic_rev_mine` still returns `cic_rev_manage_view( $r, false )`: name, title, org, bio, areas, mode, room, email, status and public. It runs for any signed-in visitor of `GET /ci/v1/reviews/<slug>` (through `cic_rev_viewer_data`). `cic_email_verified` is false only for an external account (`cic_ext`) whose address hasn't been confirmed. Such an account, opened with someone else's address, learns whether that address signed up and with what profile. S17's single answer for every duplicate exists to stop exactly this.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:331-342, careers-industry-core/inc/reviews/reviewers.php:345-352, careers-industry-core/inc/reviews/reviewers.php:377-386, careers-industry-core/inc/reviews/reviewers.php:153, careers-industry-core/inc/accounts/manage.php:28-37.

## `cic_rev_claim`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_claim` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Hands a sign-up made without an account to the account with the same email address, once that address is proven to be theirs. The private link stops working.

- Calls:
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
- Writes:
  - table `wp_cic_rev_reviewers`: `user_id` set and `token` blanked, only where `user_id` is still 0 (`updated` is not stamped)
- Assumes:
  - `$r` is passed by reference and is updated even when the database update matched no row.

## `cic_rev_manage_view`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_manage_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Builds what a Reviewer sees of their own sign-up. With the times grid, it adds every Slot of the Review Event, which ones they offer and which are booked, their booked Review Sessions, and how many other dates they could copy to.

- Runs when:
  - rest `GET, PATCH, DELETE /ci/v1/reviews/reviewer/(?P<rid>\d+)`: from the route callbacks
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/copy`: from the route callback
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/terms`: from the route callback
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_card`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_terms_html`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`
- Reads:
  - table `wp_cic_rev_events`: the sign-up's Review Event
  - table `wp_cic_rev_sessions`: the Reviewer's booked sessions
- Assumes:
  - `$r` is a sign-up row: the REST routes pass `cic_rev_reviewer()` after their permission check, so it exists.
  - `terms` is filled only for a sign-up without an account, and only when `cic_student_terms_html` exists; else it is null.

## `cic_rev_event_mail`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_event_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Gives a Review Event's name, time, place and page address in the form the Reviewer emails show them.

- Runs when:
  - hook `cic_rev_notify_wait`: the listener in `notify.php`
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: from the route callback, for the `rev_reviewer_received` email
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
- Assumes:
  - `$row` is a Review Event row with `title`, `start_ts` and `loc`.

## `cic_rev_reviewer_can`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_reviewer_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Says whether someone may see or change a sign-up: staff, the account it belongs to, or whoever holds its token while the token still works.

- Runs when:
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/terms`: from the route callback, token only (account 0)
  - rest `GET /ci/v1/reviews/session/(?P<sid>\d+)/portfolio`: from its permission callback, token only (account 0)
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ok`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_live`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ends`
- Called by:
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`
- Reads:
  - table `wp_cic_rev_reviewers`
  - table `wp_cic_rev_events`: only on the token path
- Writes:
  - table `wp_cic_rev_reviewers`: through `cic_rev_claim`, when a signed-in account's verified email matches an unclaimed sign-up
- Assumes:
  - An account that owns the sign-up, or staff (`manage_options`), passes whatever the sign-up's status: only the token path checks it (`cic_rev_token_live`).

Known quirks:

- **question, open** (`rev-reviewer-can-claims-on-permission-check`, found batch 1 (Reviews)): `cic_rev_reviewer_can` is a permission check, and it runs even for GET requests, but it can write to the database: through `cic_rev_claim` it links an unclaimed sign-up to the signed-in account and blanks its token.

  It is the `permission_callback`, through `cic_rev_rest_can` and `cic_rev_rest_session_can`, of `GET /ci/v1/reviews/reviewer/(?P<rid>\d+)` and the other sign-up and session routes. It is surprising for a permission check to change who owns a row and switch off the private link. `cic_rev_mine` and `cic_rev_reviewing` also claim when they only read.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:428, careers-industry-core/inc/reviews/reviewers.php:348-370, careers-industry-core/inc/reviews/rest.php:109.

## `cic_rev_manage_link`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up/#fn-cic_rev_manage_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/own-sign-up.mdx`)

Makes a Reviewer's own link to choose their times: the Review Event's page, with the sign-up's ID and token added for a Reviewer without an account.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Called by:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hidden_block`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_portfolio`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_schedule_html`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
- Assumes:
  - A sign-up with an empty token (it has an account) gets the plain page address; it does not check the token is still live.

## `cic_rev_areas`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_areas` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

Gives the list of Expertise Areas a Reviewer can pick: the one staff saved, or the starting list when they haven't saved one.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: from the route callback, the list a sign-up is cleaned against
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas_default`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_areas_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_public`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_share_clean`
- Reads:
  - option `cic_rev_areas`: blank entries are dropped; an empty list gives the defaults

## `cic_rev_areas_default`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas_default`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_areas_default` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

The twelve Expertise Areas a new site starts with, from Industrial Design to Grad school.

- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Facts: checked, nothing to record.

## `cic_rev_line`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_line`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_line` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

Cleans a piece of text down to one plain line: no markup, no line breaks, no hidden control characters, and no longer than a given length.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_clean`
- Assumes:
  - `$max` counts characters (`mb_substr`), after `sanitize_text_field` and after every control character or run of whitespace became one space.

## `cic_rev_reviewer_clean`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_clean`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_reviewer_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

Cleans and checks a Reviewer sign-up. It hands back the cleaned profile and a list of problems, one for each field that needs fixing.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: from the route callback
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_line`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
- Assumes:
  - `$areas` is the list allowed now (callers pass `cic_rev_areas()`): any other area is dropped without an error, and none left is the `areas` error.
  - It checks the email's shape only (`is_email`), lowercased; whether it already signed up is `cic_rev_signup`'s check.
  - `public` is on unless the input is `false`, `'false'`, `0`, `'0'` or `''`; `mode` is forced to `zoom` for a virtual event and to `room` for an in-person one, and asked for only at a hybrid one.

## `cic_rev_account_ok`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_account_ok`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form/#fn-cic_rev_account_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/sign-up-form.mdx`)

Says whether an account is one that may review: an approved faculty, employer, community or alumni account.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`
- Assumes:
  - Only the account's kind (faculty, employer, community or alumni) and its status `approved` count: a student or staff account is never `true`.

## `cic_rev_next_room`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/signing-up/#fn-cic_rev_next_room` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/signing-up.mdx`)

Finds the lowest Reviewer Room number not yet taken by a Reviewer on Zoom at a Review Event.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`
- Reads:
  - table `wp_cic_rev_reviewers`: the `room` of every pending or approved Reviewer on Zoom at the event
- Assumes:
  - It takes no lock: only a caller inside the event's lock (`cic_rev_with_event`) that writes the room before letting go gets a number nobody else holds.

## `cic_rev_signup`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/signing-up/#fn-cic_rev_signup` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/signing-up.mdx`)

Saves a new Reviewer at a Review Event, approved or pending, and hands back their ID.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: from the route callback
- Calls:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_account_ok`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
- Reads:
  - table `wp_cic_rev_events`: the Review Event, again under its lock
  - table `wp_cic_rev_reviewers`: an earlier sign-up with the same event and email, whatever its status
- Writes:
  - table `wp_cic_rev_reviewers`: the new row: `approved` for an account that passes `cic_rev_account_ok` unless the event's `approve_all` is set, else `pending`; a 64-character hex `token` only without an account; a Reviewer Room only for `zoom`; `slots` `[]`
- Sends:
  - event `cic_rev_reviewer_added`: a WordPress action, after the lock, with the new ID and the event ID; nothing in the repository listens to it
  - response `WP_Error`: `cic_rev_none` (404) when the event is gone, `cic_rev_dupe` (400, the same message whatever the earlier sign-up's status), `cic_rev_save` (500), or `cic_rev_busy` (503) when the lock was not got
- Assumes:
  - `$clean` came from `cic_rev_reviewer_clean`; the caller has checked that the Review Event is listed and its sign-up open.
  - It sends no email: the caller does.

Known quirks:

- **dead-code, open** (`rev-reviewer-added-action-has-no-listener`, found batch 1 (Reviews)): `cic_rev_signup` fires the `cic_rev_reviewer_added` action, but nothing in the repository listens to it. So a sign-up made with an account gets no email, and staff get no email about any new sign-up.

  The only email at sign-up is `rev_reviewer_received`, and the sign-up route queues it only when `! $uid` (no account). A person with an account who signs up and is left `pending` (because the Review Event's `approve_all` is on, or the account doesn't pass `cic_rev_account_ok`) hears nothing until staff decide. `git grep cic_rev_reviewer_added` finds only the `do_action`.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:226, careers-industry-core/inc/reviews/reviewers.php:929-935.
- **question, open** (`rev-received-email-has-no-manage-link`, found batch 1 (Reviews)): The `rev_reviewer_received` email has no manage link, even though a pending no-account sign-up's private link already works.

  `cic_rev_signup` gives a no-account sign-up its token at once, and `cic_rev_token_live` accepts `pending` as well as `approved`, so the Reviewer could already choose times (`PATCH /ci/v1/reviews/reviewer/<rid>`). The received email's body and vars carry only `event_url`, so the first link they get is in `rev_reviewer_approved`. Is waiting for approval meant?

  Evidence: careers-industry-core/inc/reviews/reviewers.php:211, careers-industry-core/inc/reviews/reviewers.php:122-124, careers-industry-core/inc/reviews/notify.php:12-35, careers-industry-core/inc/reviews/reviewers.php:929-935.

## `cic_rev_reviewer`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/signing-up/#fn-cic_rev_reviewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/signing-up.mdx`)

Reads one Reviewer's row by its ID, or nothing when there is no such row.

- Runs when:
  - rest `GET, PATCH, DELETE /ci/v1/reviews/reviewer/(?P<rid>\d+)`: from the route callbacks
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/copy`: from the route callback
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/terms`: from the route callback
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/book`: from the route callback
  - rest `GET /ci/v1/reviews/session/(?P<sid>\d+)/portfolio`: from its permission callback
  - hook `cic_rev_reviewer_status`: the listener in `sessions.php`, for an approval
  - filter `cic_file_anon_ok`: the listener in `sessions.php`
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Reads:
  - table `wp_cic_rev_reviewers`: one row by ID, `areas` and `slots` still JSON

## `cic_rev_approved`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/signing-up/#fn-cic_rev_approved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/signing-up.mdx`)

Reads every approved Reviewer at a Review Event, in order of name.

- Runs when:
  - admin `admin_post_cic_rev_csv`: the CSV download in `admin.php`
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_offered`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Reads:
  - table `wp_cic_rev_reviewers`: status `approved` at the event, by name

## `cic_rev_event_areas`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_event_areas` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Lists the Expertise Areas a Review Event offers: every area any of its approved Reviewers picked, once each.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Called by:
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_public`
- Reads:
  - table `wp_cic_rev_reviewers`: through `cic_rev_approved`
- Assumes:
  - Areas no longer in the list (a Reviewer picked them before staff removed them) are kept, after the listed ones.

## `cic_rev_card`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_card`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_card` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Picks what a signed-in visitor is shown of one Reviewer: their name, job, organization, bio, areas, how they take part, and how many times are open.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_open`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Assumes:
  - Without `$booked` it reads the Reviewer's booked sessions itself (one query per card).

## `cic_rev_open`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_open`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Lists a Reviewer's open times: the Slots they offer that no student has booked.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_card`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Assumes:
  - `$booked` (when given) is this Reviewer's booked Slot starts; null makes it read them.

## `cic_rev_offered`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_offered` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Reads a Reviewer's Availability: the Slot starts they offer, each once, earliest first.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_offered`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_open`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Assumes:
  - `slots` is the sign-up's JSON list as stored; it is not checked against the event's Slots.

## `cic_rev_event_open`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_event_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Counts the open times at a Review Event: every approved Reviewer's offered Slots that aren't booked.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_open`
- Called by:
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_public`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Reads:
  - table `wp_cic_rev_sessions`: booked sessions, through `cic_rev_booked_at`
  - table `wp_cic_rev_reviewers`: approved Reviewers, through `cic_rev_approved`

## `cic_rev_event_offered`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_offered`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_event_offered` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Counts every time the approved Reviewers offer at a Review Event, booked or not. 0 means nobody has offered a time yet.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_reviewers`: through `cic_rev_approved`

Known quirks:

- **dead-code, open** (`rev-event-offered-never-called`, found batch 1 (Reviews)): `cic_rev_event_offered` is never called. The only other mention is a `dev/checks.php` check that `cic_rev_viewer_data` does not call it.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:297-303, dev/checks.php:2587.

## `cic_rev_booked_at`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_booked_at` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Reads every booked Slot at a Review Event in one query, grouped by Reviewer.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Reads:
  - table `wp_cic_rev_sessions`: `reviewer_id` and `slot_ts` of the event's booked sessions

## `cic_rev_booked`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_booked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Reads the booked Slot starts of one Reviewer, straight from the Review Sessions.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_open`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
- Reads:
  - table `wp_cic_rev_sessions`: `slot_ts` of the Reviewer's booked sessions, past ones included

## `cic_rev_event_slots`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/times/#fn-cic_rev_event_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/times.mdx`)

Lists every Slot start of a Review Event, from its times and its Slot length and gap.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slots`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ends`
- Assumes:
  - `$row` has its settings decoded (`len` at least 1 minute, `gap` at least 0 are enforced here).

## `cic_rev_reviewing`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/what-people-see/#fn-cic_rev_reviewing` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/what-people-see.mdx`)

Lists every sign-up a person has made as a Reviewer, with their account or its email address, soonest Review Event first, as the account's Portfolio reviews tab shows them.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - table `wp_cic_rev_reviewers`: the account's sign-ups, by account or by its email
  - table `wp_cic_rev_events`: each sign-up's Review Event, read twice
- Writes:
  - table `wp_cic_rev_reviewers`: through `cic_rev_claim`
- Assumes:
  - A sign-up found only by email (not claimed) is still listed with its event, status and number of times; only its `sessions` are left empty.

Known quirks:

- **security, open** (`rev-reviewing-lists-unverified-email-signups`, found batch 1 (Reviews)): `cic_rev_reviewing` lists every sign-up made with the account's email, verified or not, with its Review Event, status and number of times. Only `sessions` are held back until the sign-up is claimed.

  This is the same issue as in `cic_rev_mine`. The Portfolio reviews tab (`cic_account_tabs`, `cic_me_data`) asks for it only for an account that passes `cic_rev_account_ok`. So an approved external account whose address is unconfirmed sees the Reviewer sign-ups made with that address.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:784-820, careers-industry-core/inc/reviews/reviewers.php:101-110, careers-industry-core/inc/accounts/rest.php:77, careers-industry-core/inc/accounts/rest.php:159.

## `cic_rev_viewer_data`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/what-people-see/#fn-cic_rev_viewer_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/what-people-see.mdx`)

Builds what only a signed-in person gets on a Review Event's page: the Reviewers they may see, best match first, and their own sign-up. A student also gets their Review Sessions, the times they could book with each Reviewer, and whether booking is open.

- Runs when:
  - rest `GET /ci/v1/reviews/(?P<slug>[a-z0-9-]+)`: from the route callback, only for a signed-in visitor; the answer then carries `Cache-Control: no-store, private`
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_open`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_card`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_rank`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_has`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_reviewers`: the approved Reviewers, and the viewer's own sign-up
  - table `wp_cic_rev_sessions`: the event's booked sessions, and an approved student's own
  - table `wp_cic_rev_waitlist`: through `cic_rev_wait_has`, for an approved student
  - post `ci_event`: an Event's Review Event: whether its Event is live (B7), through `cic_rev_is_bookable` → `cic_event_rev_live`
- Writes:
  - table `wp_cic_rev_reviewers`: through `cic_rev_mine` → `cic_rev_claim`
- Assumes:
  - `$uid` is a signed-in account; the result is personal and must never be cached.
  - Staff and approved students see every approved Reviewer; anyone else only those with `public` set.

## `cic_rev_person_where`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_person_where`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_person_where` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Writes the part of a SQL search that finds one person's Reviewer sign-ups: those with their account, or with their email address.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`
- Assumes:
  - The query names the Reviewers table with the alias `$a` (default `r`). With no account and no email it returns `0 = 1`, which matches nothing.

## `cic_rev_signups_of`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_signups_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Reads one person's Reviewer sign-ups, found by their account or their email, at one Review Event or at all of them, oldest first.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_person_where`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
- Reads:
  - table `wp_cic_rev_reviewers`: every column of the rows whose `user_id` is the account or whose `email` is the address, oldest first
- Assumes:
  - It matches by email whether or not that email is verified: deciding what the person may see or change is the caller's.

## `cic_rev_token_ok`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ok`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_token_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Says whether a token someone sent is this sign-up's own token.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
- Assumes:
  - An empty token, on the sign-up or in the request, never matches; the comparison is `hash_equals`. Whether the link still works is `cic_rev_token_live`'s.

## `cic_rev_token_live`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_live`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_token_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Says whether a sign-up's private link still works: it has no account, it is pending or approved, and its Review Event ended no more than 14 days ago.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (S3)
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
- Assumes:
  - `$ends` is the Review Event's end from `cic_rev_token_ends`; the window after it is `CIC_REV_PORTFOLIO_DAYS` days (14), a constant defined in `sessions.php`.
  - Only `user_id` and `status` of the sign-up are read: a sign-up with an account, or one declined or withdrawn, is never live.

Known quirks:

- **text-mismatch, open** (`rev-approved-email-link-lifetime-wrong`, found batch 1 (Reviews)): The `rev_reviewer_approved` email says the link "works until the event", but a no-account Reviewer's link works until 14 days after the Review Event ends.

  `cic_rev_token_live` allows `$now <= $ends + CIC_REV_PORTFOLIO_DAYS * DAY_IN_SECONDS` (14 days). `$ends` is the event's end, or its last Slot's end (`cic_rev_token_ends`). For an account holder the manage link is the plain page address, which never stops working.

  Evidence: careers-industry-core/inc/reviews/notify.php:44, careers-industry-core/inc/reviews/reviewers.php:122-124, careers-industry-core/inc/reviews/sessions.php:402.

## `cic_rev_token_ends`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_token_ends`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_token_ends` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Works out when a Review Event ends, for its Reviewers' private links: its own end, or the end of its last Slot when that is later.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_session_end`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
- Assumes:
  - `$row` is a Review Event as `cic_rev_event` returns it (settings decoded).

## `cic_rev_actor`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_actor`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_actor` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Says who is acting on a Review Session: its student, staff, or its Reviewer.

- Runs when:
  - rest `DELETE /ci/v1/reviews/session/(?P<sid>\d+)`: from the route callback, to say who cancels
  - test `dev/checks.php`: lifted and run by the checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The permission check (`cic_rev_rest_session_can`) has already passed: anyone who is not the session's student and not staff is taken to be its Reviewer, signed in or not.

## `cic_rev_session_can`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_session_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Says whether someone may act on a Review Session: its student, its Reviewer (by account or token), or staff.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
- Called by:
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`
- Reads:
  - table `wp_cic_rev_sessions`: the session's `student_id` and `reviewer_id`
- Writes:
  - table `wp_cic_rev_reviewers`: through `cic_rev_reviewer_can`, which can claim a sign-up for the account (`cic_rev_claim`)
- Assumes:
  - Staff pass through `cic_rev_reviewer_can` (`manage_options`), not through a check of their own.

## `cic_rev_agree_terms`

- Id: `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`
- Page: `/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is/#fn-cic_rev_agree_terms` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/reviewers/who-a-reviewer-is.mdx`)

Records that a Reviewer without an account agreed to the student information terms, and writes it to the activity log.

- Runs when:
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/terms`: from the route callback, once `agree` is set
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_rev_reviewers`: `terms` set to `CIC_STUDENT_TERMS_VERSION` (`updated` is not stamped)
  - table `wp_cic_log`: a `student_terms` line, actor 0
- Assumes:
  - The route has checked that the sign-up has no account, is approved and that the request's token is live; this only writes.
