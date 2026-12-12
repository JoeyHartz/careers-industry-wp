# careers-industry-core/inc/expo/review.php

The Expo's own Review Event. Finding and creating it, keeping it on the Expo's day and words, cancelling a student's reviews when they cancel their sign-up, and signing up a student who books a review.

Each Expo can have one Review Event of its own: portfolio reviews held during the Expo. Staff create it from the Expo's screen. After that it is a Review Event like any other, run from Portfolio reviews, and the code in `careers-industry-core/inc/reviews/` does the booking.

Page: `/codebase/careers-industry-core/inc/expo/review/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Documented: 15. With facts: 15.

## `cic_expo_review_uid`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_uid`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_uid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Makes the `uid` of an Expo's Review Event: `expo-` and the Expo's number.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `expo review` checks
  - test `tests/e2e/mu-plugins/ci-e2e.php`: a test-only route counts an Expo's Review Events by it
- Called by:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
- Assumes:
  - PURE.

## `cic_expo_review_expo_id`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_expo_id`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_expo_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Reads the Expo's number back out of a Review Event's `uid`, or 0 when the Review Event isn't an Expo's.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `expo review` checks
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_is_expo_uid`
- Called by:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
- Assumes:
  - PURE. Letter case and spaces around the uid don't matter; anything but `expo-` and digits gives 0.

## `cic_expo_review_kept_note`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_note`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_kept_note` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Writes the sentence a student reads when their Expo sign-up is cancelled but a review at a given time stays booked.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `expo review` checks
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
- Assumes:
  - PURE. Any `$why` but `busy` gets the too-late wording.

## `cic_expo_review_kept_why`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_why`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_kept_why` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Writes the reason staff read in their alert when a review stays booked.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `expo review` checks
- Called by:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
- Assumes:
  - PURE. Any `$why` but `busy` gets the too-late wording.

## `cic_expo_review_text`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_text`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Makes the Review Event's words from the Expo's: its title, place, description and link.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `expo review` checks
- Called by:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
- Assumes:
  - PURE. The title, place and link are cut to the Review Event table's column sizes (255, 255 and 500 characters).

## `cic_expo_review`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Finds an Expo's Review Event by its `uid`, whatever its status, or nothing when staff haven't created it.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: test-only routes read the Expo's Review Event
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_uid`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
- Called by:
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow_entry`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_front`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
- Reads:
  - table `wp_cic_rev_events`: the row with uid `expo-<id>` and the latest start, whatever its status

## `cic_expo_review_in_use`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_in_use` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Says whether the Expo's Review Event, if it isn't cancelled, has Reviewers or booked Review Sessions. While it does, the Expo can't go back to Draft.

- Runs when:
  - test `dev/checks.php`: its source is read by a Q19 check
- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
- Reads:
  - table `wp_cic_rev_reviewers`: a count of the `pending` and `approved` ones
  - table `wp_cic_rev_sessions`: a count of the `booked` ones

## `cic_expo_review_front`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_front`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Gives the Expo pages a link to the Expo's Review Event, while it is listed, or nothing.

- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`

## `cic_expo_review_create`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_create` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Creates the Expo's Review Event at the Expo's hours, place and introduction, with the usual settings, and gives it a Schedule Entry.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: a test-only route creates it
  - test `dev/checks.php`: named in a list the checks read the source of
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_uid`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_id`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_text`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_slug`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`
- Reads:
  - table `wp_cic_expo_expos`: the Expo under its lock
  - table `wp_cic_rev_events`: whether it exists already, and every slug in use
  - table `wp_cic_expo_entries`: whether the Expo has a `review` entry
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_rev_events`: the new row: id from the uid and the Expo's day, uid `expo-<id>`, a free slug, the Expo's hours, status `active`, settings `{}`, and the title, place, description and link
  - table `wp_cic_expo_entries`: a `review` Schedule Entry at the Expo's hours, for Reviewers, fixed, when there is none
  - table `wp_cic_log`: `expo_review`, actor the person, subject 0
  - transient `cic_ev_site, cic_ev_cal, cic_ev_old_miss`: deleted by `cic_ev_site_bust`
  - transient `cic_expo_front`: deleted by `cic_expo_front_bust`
- Sends:
  - response `the new Review Event, or a WP_Error`: 403 `cic_expo_forbidden`, 404 `cic_expo_none`, 409 `cic_expo_review_exists` or `cic_expo_review_closed`, 503 `cic_expo_busy`, 500 `cic_expo_db`

Known quirks:

- **question, open** (`expo-review-create-cancelled-says-publish`, found batch 2 (Expo)): A Cancelled Expo whose day hasn't ended gets the refusal "Publish the Expo before creating its portfolio review.", which tells staff to publish a cancelled Expo, though a Cancelled Expo can't be published again.

  Minor: normal use never shows it. In `cic_expo_review_create`, any status other than 'published' gets 'This Expo is over.' only when the status is 'past' or `end_ts` has passed; every other status, 'cancelled' included, gets the publish message. `cic_expo_admin_review` (admin.php) draws the Create button only when `cic_expo_is_closed()` is false, which it isn't for 'cancelled', so only a hand-made request to `cic_expo_do_review_create` reaches the refusal. (Found from both sides: admin.php's `cic_expo_do_review_create` passes the message on unchanged.)

  Evidence: careers-industry-core/inc/expo/review.php, cic_expo_review_create (status checks); careers-industry-core/inc/expo/admin.php, cic_expo_admin_review (button drawn only for an open Published Expo) and cic_expo_do_review_create.

## `cic_expo_review_follow`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_follow` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

After staff save the Expo, brings its Review Event along: cancels it with a cancelled Expo, or moves it to its new time and words.

- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`
- Reads:
  - table `wp_cic_expo_entries`: the Expo's `review` entry, whose times win over the Expo's
- Writes:
  - table `wp_cic_rev_events`: cancelled (the `event_cancelled` Session Change) when the Expo is, else through `cic_expo_review_move`
  - table `wp_cic_rev_sessions`: every session still to come cancelled by `event_cancelled` when the Expo is cancelled; moved by `event_moved` through `cic_expo_review_move`
- Sends:
  - email `the `event_cancelled` or `event_moved` Session Change's emails`: sent by `cic_rev_change`, through `cic_rev_cancel_event` or `cic_expo_review_move`
  - response `'' or a warning for staff`: the caller adds it to staff's message

## `cic_expo_review_follow_entry`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_follow_entry`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_follow_entry` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

After staff change the Review Event's Schedule Entry, moves the Review Event to the entry's times.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
- Sends:
  - response `'' or a warning for staff`: the caller keeps it for staff's message

## `cic_expo_review_move`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_move` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Brings the Expo's Review Event to a start, an end and the Expo's words. It writes what changed, then asks for the Session Change that moves every session.

- Runs when:
  - test `dev/checks.php`: its source is read by a Q24 check and a list the checks read
- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_text`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow_entry`
- Writes:
  - table `wp_cic_rev_events`: only the words that differ (`title`, `loc`, `descr`, `url`) and, for a move, `status` `moved`, `new_start` and `new_end`; with `updated`
  - table `wp_cic_rev_sessions`: moved by the `event_moved` Session Change (`cic_rev_change`), which also moves Reviewers' times and sends updated invites
  - table `wp_cic_log`: `rev_shift` once the move is done
  - transient `cic_ev_site, cic_ev_cal, cic_ev_old_miss, cic_expo_front`: deleted after any change
- Sends:
  - email `the `event_moved` Session Change's emails`: sent by `cic_rev_change`: everyone booked gets an updated invite
  - response `'' or a warning for staff`: `$busy` plus why, and to shift every time in Portfolio reviews

## `cic_expo_review_cancel_for`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_cancel_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

When a student cancels their Expo sign-up, cancels each of their booked reviews still to come at the Expo, as if they had cancelled it themselves. It hands back the ones that stay booked.

- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
- Reads:
  - table `wp_cic_rev_sessions`: the student's `booked` sessions at the Expo's Review Event whose Slot is still to come
- Writes:
  - table `wp_cic_rev_sessions`: each cancelled by a `student_cancelled` Session Change
  - table `wp_cic_log`: `expo_review` for each session that stays booked, with why
- Sends:
  - email `the `student_cancelled` Session Change's emails`: sent by `cic_rev_change`: the Reviewer is told

## `cic_expo_review_kept_alert`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_kept_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

Emails staff that a student who cancelled their Expo sign-up still has a review booked, with a link to it.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_why`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
- Reads:
  - table `wp_cic_expo_expos`: the Expo's title, through `cic_expo_get`
  - table `wp_cic_rev_events`: the Review Event, for its staff link, through `cic_expo_review`
  - option `cic_notify`: who gets the Illinois Design Expo alerts, through `cic_notify_to( 'expo' )`; the advising address when it is empty
- Sends:
  - email `Expo sign-up cancelled with a review still booked (to staff)`: `expo_alert_review_kept`, sent at once with `student`, `when`, `why`, `expo` and `admin_url`

## `cic_expo_review_booked`

- Id: `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`
- Page: `/codebase/careers-industry-core/inc/expo/review/#fn-cic_expo_review_booked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/review.mdx`)

When a student books a review at the Expo's Review Event, signs them up to attend the Expo. Already attending is fine.

- Runs when:
  - hook `cic_rev_booked`: fired by `cic_rev_book` after the Review Event's lock, with the session id, the student and the Review Event's id
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_expo_id`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_expo_attendees`: the student signed up with `source` `booking`, through `cic_expo_attend`
  - table `wp_cic_log`: `expo_review` when the sign-up failed for any reason but already attending
- Sends:
  - email `Expo Attendee signed up`: through `cic_expo_attend`, when the sign-up is new or reopened
