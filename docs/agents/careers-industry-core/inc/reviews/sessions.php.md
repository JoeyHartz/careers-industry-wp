# careers-industry-core/inc/reviews/sessions.php

Review Sessions. The Slots of a Review Event, the rules for booking one, booking, editing, cancelling and moving a session, the waitlist, who may open a student's portfolio, and what each side is shown of its sessions.

A Review Session is one student meeting one Reviewer for one Slot. This file holds the rules and the doors for them. It works out a Review Event's Slots, says whether a student may book one, and takes a student's booking, edit or cancel. It keeps the waitlist of a full Review Event, decides who may open a student's portfolio, and builds the list of sessions each side sees on their page.

Page: `/codebase/careers-industry-core/inc/reviews/sessions/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Documented: 28. With facts: 28.

## `cic_rev_slots`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_slots`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Lists the start of every Slot in a Review Event: from its start, one Slot length plus the gap apart, keeping only Slots that end in time.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
  - test `tests/e2e/mu-plugins/ci-e2e.php`: one of its test-only REST routes
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
- Assumes:
  - An all-day event's Slots run 09:00 to 17:00 on its start date in `$tz`; a timed one with no end (end not after start) lasts 7200 seconds.
  - Slots step by `max(1, len) + max(0, gap)` minutes from the start, and a Slot is kept only when it ends by the end.

## `cic_rev_rank`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_rank`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_rank` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Puts Reviewers in the order a student sees them: most matching Expertise Areas first, then most open times, then by name. Reviewers with no open time go last.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Assumes:
  - Each Reviewer has `name`, `areas` and `open`; it adds `match` (how many of `$areas` they share) and sorts: Reviewers with an open Slot first, then most matches, most open Slots, then name A to Z.

## `cic_rev_book_check`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_book_check`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_book_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Checks every rule for booking a Slot, in order, and names the first one broken. An empty answer means the booking may go ahead.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
- Assumes:
  - It returns the first rule broken in this order: not_open, closed, reviewer, slot, taken, limit, overlap, portfolio, note; or `''`.
  - With `staff` set it skips not_open, closed, limit, portfolio and note, never reviewer, slot, taken or overlap.
  - `mine` holds the student's other booked Slot starts at this event, `taken` the Reviewer's booked ones; two Slots overlap when their starts are less than `len_min` minutes apart.

## `cic_rev_book_message`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_book_message`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_book_message` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Turns each answer of `cic_rev_book_check` into the sentence a student reads, like "That time overlaps another review you booked."

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_share_clean`
- Assumes:
  - An unknown code gives "That time can’t be booked."; `limit`'s wording uses `$per_student` (at least 1).

## `cic_rev_has_portfolio_file`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_has_portfolio_file` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a student has a portfolio PDF uploaded to their account.

- Calls:
  - `careers-industry-core/inc/accounts/files.php#cic_files`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_share_clean`
- Reads:
  - user-meta `cic_files`: its `portfolio` entry's `file`, through `cic_files`
- Assumes:
  - It checks only that a file is recorded, not that it is on disk.

## `cic_rev_share_clean`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_share_clean`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_share_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Cleans and checks what a student shares with their Reviewer: their Expertise Areas, a note, a link to their portfolio, and whether to share their portfolio PDF.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book_message`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`
- Called by:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`
- Assumes:
  - Areas not in today's Expertise Areas are dropped silently; the note is required and at most 1,000 characters; a link must be https and at most 500 characters.
  - Asking to share a PDF the student no longer has is turned into sharing the link when a valid link is given; with neither a PDF nor a link the error is `portfolio`.

## `cic_rev_session`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_session` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Reads one Review Session from the database by its ID.

- Runs when:
  - rest `PATCH /ci/v1/reviews/session/(?P<sid>\d+)`: in `reviews/rest.php`
  - rest `DELETE /ci/v1/reviews/session/(?P<sid>\d+)`: in `reviews/rest.php`
  - rest `GET /ci/v1/reviews/session/(?P<sid>\d+)/portfolio`: its permission check and callback, in `reviews/rest.php`
  - filter `cic_file_anon_ok`: the closure in this file that lets a signed-out Reviewer open a portfolio with a signed link
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_rebook_url`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Reads:
  - table `wp_cic_rev_sessions`: one row by `id`

## `cic_rev_student_slots`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_student_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Lists the Slot starts of a student's booked sessions at one Review Event.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
- Reads:
  - table `wp_cic_rev_sessions`: `slot_ts` of the student's `booked` sessions at the event

## `cic_rev_is_student`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_is_student` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a person is an approved student, the only kind of account that books a Review Session.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_student`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Assumes:
  - Only an account of kind `student` with status `approved` counts.

## `cic_rev_book`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_book` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Books a Slot with a Reviewer for a student. It checks who is booking and cleans what they share, then hands the booking to a Session Change, so two students choosing the same Slot at once get exactly one booking.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/book`: in `reviews/rest.php`
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_share_clean`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`
- Writes:
  - table `wp_cic_rev_sessions`: a new `booked` session, through the Session Change `student_booked`
- Sends:
  - event `cic_rev_booked`: a WordPress action, `( $sid, $student_id, $event_id )`, after the event's lock (the Expo signs the student up to attend)
  - email `the booking emails`: sent by the Session Change, not here
- Assumes:
  - The rules (open, closed, approved Reviewer, offered and free Slot, limit, overlap) are checked by the Session Change under the event's lock, not here.
  - With `$staff`, a missing portfolio and an empty note are allowed; a note that is given is still checked.
  - The caller has checked that the Review Event is live (the REST route does, with `cic_rev_rest_live`).

## `cic_rev_session_update`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_session_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Changes what a student shares with their Reviewer in a booked session: areas, note, link and PDF. Only the session's own student may, and only until the Slot starts.

- Runs when:
  - rest `PATCH /ci/v1/reviews/session/(?P<sid>\d+)`: in `reviews/rest.php`
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_share_clean`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_rev_sessions`: the session's `areas`, `note`, `url`, `pdf` and `updated`
- Assumes:
  - Only its own student may change a `booked` session, and only before its Slot starts.
  - It writes outside the event's lock and without a Session Change, so nobody is emailed, and it returns `true` whatever `$wpdb->update` returned.
  - The caller has checked the Review Event is live (the REST route does).

Known quirks:

- **question, open** (`rev-session-update-outside-lock`, found batch 1 (Reviews)): Changing what a student shares writes to the sessions table outside the event's lock, and returns `true` whatever the update did.

  The docblock of `cic_rev_with_event` calls it "the one lock every change to a Review Event, its Reviewers' times or its sessions takes". This update touches no time or status, so going without the lock may be on purpose. `$wpdb->update`'s result is not checked either.

  Evidence: careers-industry-core/inc/reviews/sessions.php:249-260; careers-industry-core/inc/reviews/change.php:36-37.

## `cic_rev_cancel`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Cancels a Review Session for its student, its Reviewer or staff. It checks that the person asking is allowed, then hands the cancel to a Session Change.

- Runs when:
  - rest `DELETE /ci/v1/reviews/session/(?P<sid>\d+)`: in `reviews/rest.php`
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`
- Writes:
  - table `wp_cic_rev_sessions`: through the Session Change `student_cancelled`, `reviewer_cancelled` or `staff_cancelled`
- Sends:
  - email `the cancellation emails`: sent by the Session Change
- Assumes:
  - `$by` is `student`, `reviewer` or `staff`; any other value is refused (403, or 401 with no account).
  - Staff means `manage_options`; a Reviewer is checked by `cic_rev_reviewer_can` (account or token).

## `cic_rev_rebook_url`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_rebook_url`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_rebook_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

The link a student follows to book another time after their Reviewer cancelled: the Review Event's page, at its booking part.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Assumes:
  - `''` when the session or its Review Event is gone; otherwise the Review Event's page with `#book`.

## `cic_rev_wait_has`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_has`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_wait_has` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a student is on a Review Event's waitlist.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Reads:
  - table `wp_cic_rev_waitlist`

## `cic_rev_wait_join`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_wait_join` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Puts a student on a full Review Event's waitlist, so they hear when a time opens. Only while booking is open and no time is free.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist`: in `reviews/rest.php`
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_takes_changes`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_events`: before the lock and again inside it
  - table `wp_cic_rev_reviewers`: approved Reviewers' Availability, through `cic_rev_event_open`
  - table `wp_cic_rev_sessions`: booked Slots, through `cic_rev_event_open`
- Writes:
  - table `wp_cic_rev_waitlist`: `INSERT IGNORE`, so joining twice keeps one row
  - table `wp_cic_log`: `rev_wait`, through `cic_log`
- Assumes:
  - Whether booking is open, and (for an Event's Review Event) whether its Event is live, is checked by `cic_rev_is_bookable` before the lock only; inside the lock it checks again that the event is `active` and has no open Slot.

## `cic_rev_wait_leave`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_leave`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_wait_leave` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Takes a student off a Review Event's waitlist.

- Runs when:
  - rest `DELETE /ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist`: in `reviews/rest.php`
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
- Writes:
  - table `wp_cic_rev_waitlist`: deletes the student's row for the event
- Assumes:
  - It checks nothing about the event and returns nothing; leaving a waitlist you are not on does nothing.

## `cic_rev_slot_opened`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_slot_opened` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

When a time may have opened at a Review Event, tells the students on its waitlist, at most once an hour each.

- Runs when:
  - hook `cic_rev_slots_added`: a closure in this file, after a Reviewer adds Availability
  - hook `cic_rev_reviewer_status`: a closure in this file, only when the new status is `approved`
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
- Reads:
  - table `wp_cic_rev_events`: the Review Event, through `cic_rev_event`
  - table `wp_cic_rev_reviewers`: approved Reviewers' Availability, through `cic_rev_event_open`
  - table `wp_cic_rev_waitlist`: people not told in the last hour, in the order they joined
  - table `wp_cic_rev_sessions`: booked Slots, through `cic_rev_event_open`, and each waiting student's booked Slots, to skip anyone at their limit
- Writes:
  - table `wp_cic_rev_waitlist`: `notified` set to now for everyone told
- Sends:
  - event `cic_rev_notify_wait`: a WordPress action with the event ID and the user IDs; `reviews/notify.php` emails them
- Assumes:
  - Nothing happens unless booking is open and at least one Slot is open; every eligible person is told at once, not one per open Slot.
  - It runs outside the event's lock.

## `cic_rev_portfolio_open`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_open`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_portfolio_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a session still shares the student's portfolio PDF: it is booked, the student chose to share the PDF, and its Slot ended no more than 14 days ago or is still to come.

- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_session_end`
- Called by:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_token_portfolio_ok`
- Assumes:
  - True only for a `booked` session with `pdf` set whose Review Event still exists, until 14 days (`CIC_REV_PORTFOLIO_DAYS`) after the Slot ends.

## `cic_rev_terms_ok`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_terms_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a Reviewer has agreed to the current version of the student information terms: through their account, or once on their sign-up when they have no account.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/accounts/directory.php#cic_student_terms_ok`
- Called by:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_token_portfolio_ok`
- Reads:
  - user-meta `cic_student_terms`: for a Reviewer with an account, through `cic_student_terms_ok`
  - other `CIC_STUDENT_TERMS_VERSION`: the constant compared with a no-account sign-up's `terms`
- Assumes:
  - A Reviewer with an account is judged by their account's terms; one without by the sign-up's `terms` matching the current version. Either is false when the terms code is not loaded.

## `cic_rev_token_portfolio_ok`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_token_portfolio_ok`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_token_portfolio_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a Reviewer without an account may open the portfolio of a student booked with them.

- Runs when:
  - filter `cic_file_anon_ok`: the closure in this file that lets a signed-out Reviewer open a portfolio with a signed link
  - rest `GET /ci/v1/reviews/session/(?P<sid>\d+)/portfolio`: its permission check, in `reviews/rest.php`
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_open`
- Called by:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
- Assumes:
  - Only a sign-up with no account, a token, status `approved` and the terms agreed; it does not check the token given matches (the callers do, with `cic_rev_reviewer_can` or a signature), nor that the session is that Reviewer's.

## `cic_rev_can_view_portfolio`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_can_view_portfolio` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says whether a signed-in Reviewer may open a student's portfolio: the student booked them, shared the PDF, the window is open, and the Reviewer agreed to the student information terms.

- Runs when:
  - filter `cic_file_can_view`: a closure in this file, for the `portfolio` slot only
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_account_ok`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_terms_ok`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_open`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_sessions`: booked sessions of the student with `pdf = 1`
  - table `wp_cic_rev_reviewers`: joined: sign-ups of the viewer with status `approved`
  - user-meta `cic_student_terms`: the viewer's, through `cic_student_terms_ok`
- Assumes:
  - The viewer must pass `cic_rev_account_ok` and have agreed to the student information terms.

## `cic_rev_portfolio_link`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_link`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_portfolio_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Makes a link, good for 10 minutes, that opens a session's student's portfolio for its Reviewer without an account.

- Runs when:
  - rest `GET /ci/v1/reviews/session/(?P<sid>\d+)/portfolio`: its callback redirects to this link, in `reviews/rest.php`
- Calls:
  - `careers-industry-core/inc/accounts/files.php#cic_file_url`
  - `careers-industry-core/inc/helpers.php#cic_sign`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - It takes the expiry `e` from the file link `cic_file_url` makes and signs `filerev|<session>|<student>|<e>` as `rv`, with the session as `rs`; the `cic_file_anon_ok` filter in this file checks it.

## `cic_rev_slot_label`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_slot_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Writes a Slot's start as a short line in Chicago time, like `Thu, Dec 3 · 5:20 pm`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Assumes:
  - Shaped like "Thu, Dec 3 · 5:20 pm", in the site's time zone.

## `cic_rev_where_page`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_where_page`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_where_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Says where a Review Session happens, as pages show it: on Zoom in the Reviewer's room, or at the Review Event's place. It never holds the Event Zoom Link.

- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Assumes:
  - `On Zoom, Reviewer Room <n>` (at least 1) for a Reviewer on Zoom, else the event's location or `In person`; never the Event Zoom Link.

## `cic_rev_zoom_for`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_zoom_for`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_zoom_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

The Event Zoom Link for one person's own session on Zoom, or nothing for a session in the room.

- Called by:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Assumes:
  - The caller shows it only to a person in the session, on a page or answer that is not cached.

## `cic_rev_student_sessions`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_student_sessions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

A student's own Review Sessions, soonest first, as their pages show them: the booked ones, and the upcoming ones a Reviewer cancelled, so they can see why and book another time.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/book`: in `reviews/rest.php`
  - rest `PATCH /ci/v1/reviews/session/(?P<sid>\d+)`: in `reviews/rest.php`
  - rest `DELETE /ci/v1/reviews/session/(?P<sid>\d+)`: in `reviews/rest.php`
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`
  - `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_session_end`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_rebook_url`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_where_page`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_zoom_for`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
- Reads:
  - table `wp_cic_rev_sessions`: the student's booked sessions, and upcoming ones their Reviewer cancelled
  - table `wp_cic_rev_events`
  - table `wp_cic_rev_reviewers`
  - table `wp_cic_rev_answers`: the Review Notes their Reviewers wrote for these sessions, through `cic_rev_notes_for`, unless an Administrator is acting as the student
- Assumes:
  - A Reviewer-cancelled session is left out when the student has booked another at the same event.
  - `zoom` is the Event Zoom Link, given only for a booked session that has not ended.

## `cic_rev_reviewer_sessions`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_reviewer_sessions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

The booked sessions of one Reviewer's sign-up, as the Reviewer sees them: each student's name, what they share, and a link to their portfolio when it is the Reviewer's to open.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_terms_ok`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_open`
  - `careers-industry-core/inc/accounts/files.php#cic_file_url`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_token_portfolio_ok`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_zoom_for`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
- Reads:
  - table `wp_cic_rev_sessions`: the sign-up's booked sessions
  - table `wp_cic_rev_events`: for a Reviewer with an account, for the Event Zoom Link
  - other `users`: each student's display name
  - user-meta `cic_student_terms`: a Reviewer with an account's, through `cic_student_terms_ok`
- Assumes:
  - A no-account Reviewer who has not agreed to the terms gets `[]`.
  - For a Reviewer with an account the portfolio link is the plain file link, given when the session shares and their account has agreed to the terms; the sign-up's status and `cic_rev_account_ok` are not checked here.
  - `zoom` is given only while the sign-up is `approved`.

Known quirks:

- **bug, open** (`rev-reviewer-sessions-portfolio-link-skips-route-checks`, found batch 1 (Reviews)): A Reviewer with an account is shown a portfolio link without the checks the file route makes (sign-up `approved`, `cic_rev_account_ok`), so the link can be refused.

  Here the link only needs the session to share its PDF (`cic_rev_portfolio_open`) and the account's terms to be agreed. The `cic_file_can_view` filter uses `cic_rev_can_view_portfolio`, which also needs `r.status = 'approved'` and `cic_rev_account_ok( $viewer )`.

  Evidence: careers-industry-core/inc/reviews/sessions.php:580-583, sessions.php:430-438, sessions.php:447-454.
- **comment-mismatch, open** (`rev-reviewer-sessions-phpcs-ignore-misplaced`, found batch 1 (Reviews)): The `phpcs:ignore` for the direct database query is four lines above the query, on the `if` that comes before it.

  Evidence: careers-industry-core/inc/reviews/sessions.php:568-572.

## `cic_rev_move`

- Id: `careers-industry-core/inc/reviews/sessions.php#cic_rev_move`
- Page: `/codebase/careers-industry-core/inc/reviews/sessions/#fn-cic_rev_move` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/sessions.mdx`)

Moves a booked session to another free cell of the staff grid: another time, another Reviewer, or both. A Session Change does the checking and the emails.

- Calls:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_move`
- Writes:
  - table `wp_cic_rev_sessions`: through the Session Change `staff_moved`
- Sends:
  - email `the updated invites`: to the student and the Reviewer, sent by the Session Change
- Assumes:
  - The caller has checked the person is staff; it checks nothing itself.
