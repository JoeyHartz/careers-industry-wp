# careers-industry-core/inc/reviews/admin.php

The second part of admin.php. What happens when staff press a button on a Review Event's screen or a Settings page, from check-in to the settings save, and the one function that receives every form.

Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Documented: 40. With facts: 40.

## `cic_rev_checkin`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_checkin`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_checkin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Marks a booked student as checked in at their Review Session, or takes the mark away. It says whether anything changed.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Writes:
  - table `wp_cic_rev_sessions`: `checked_in` set to now (UTC) or to NULL, only on a `booked` session not already in that state
- Assumes:
  - A conditional `UPDATE` without the event's lock; it does not check which Review Event the session belongs to.
  - The caller has checked `manage_options` and the nonce (`cic_rev_admin_actions` does).

## `cic_rev_sync_modes`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_sync_modes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Works out which Reviewers must move to Zoom or into the room after a Review Event's Event Format changes, and the Reviewer Room each one gets.

- Calls:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
- Reads:
  - table `wp_cic_rev_reviewers`
- Assumes:
  - Hybrid changes no one; otherwise each pending or approved Reviewer in the other mode moves to `zoom` (virtual) or `room` (in person).
  - It only works out the changes; it writes nothing. A Reviewer moving to Zoom keeps their room number, or gets `cic_rev_next_room`, read before any change is saved.

Known quirks:

- **bug, open** (`rev-sync-modes-same-next-room`, found batch 1 (Reviews)): When a format change moves several Reviewers who have no room to Zoom, they can all be given the same Reviewer Room number.

  `cic_rev_next_room` reads the database once for each Reviewer, but nothing is saved until `cic_rev_do_settings` runs the `reviewer_room_changed` Session Changes after the loop. So every Reviewer without a room gets the same 'next free' number. The Session Change does not work the room out again, because it only does that when `set['room']` is missing, and here it is always set.

  Evidence: careers-industry-core/inc/reviews/admin.php:205-213, admin.php:266-274; careers-industry-core/inc/reviews/reviewers.php:157-166; careers-industry-core/inc/reviews/change.php:576-577.

## `cic_rev_do_settings`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_settings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Saves a Review Event's settings form and its Event Zoom Link. It refuses a change of Slot length or gap while Review Sessions are booked, and moves Reviewers to Zoom or into the room when the Event Format changes.

- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_settings_clean`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Reads:
  - table `wp_cic_rev_events`: the row, before the lock and again inside it
  - table `wp_cic_rev_sessions`: how many are booked, through `cic_rev_booked_count`
  - table `wp_cic_rev_reviewers`: every sign-up's offered times and mode, inside the lock
  - request `format, len, gap, per_student, book_days, close_hours, approve_all, zoom`: the settings form
- Writes:
  - table `wp_cic_rev_events`: `settings` (as JSON) and `updated`, under the event's lock
  - table `wp_cic_rev_reviewers`: each Reviewer's `slots`, trimmed to the new grid when the length or gap changed
  - table `wp_cic_rev_reviewers`: `mode` and `room` of Reviewers who must follow a new format, through the Session Change `reviewer_room_changed`
  - table `wp_cic_rev_events`: `zoom`, through `cic_rev_zoom_set`
  - transient `cic_ev_site`: deleted, with `cic_ev_cal` and `cic_ev_old_miss`, through `cic_ev_site_bust`
- Sends:
  - email `updated invites`: for the Reviewers whose place changed, and the new Event Zoom Link, sent by the Session Changes
- Assumes:
  - The caller has checked `manage_options` and the nonce (`cic_rev_admin_actions` does).
  - The length and the gap cannot change while any session is booked (past ones included).
  - The format changes and the Zoom link are separate Session Changes after the lock is let go; their results are not checked, so the answer is "Saved." even if one failed.

Known quirks:

- **bug, open** (`rev-settings-save-always-saved`, found batch 1 (Reviews)): The settings save always answers "Saved.", even when the Event Zoom Link or a Reviewer's new mode or room was not saved.

  `cic_rev_zoom_set` returns nothing, and it does not pass on what `cic_rev_change( 'zoom_changed' )` returns. The `reviewer_room_changed` results in the loop are ignored too. If the event is busy, or a change is refused, the link or the mode is not saved, but staff are told it was.

  Evidence: careers-industry-core/inc/reviews/admin.php:266-277; careers-industry-core/inc/reviews/notify.php:828-842.

## `cic_rev_do_reviewer`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_reviewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Saves one Reviewer's row of the Reviewers table: in the room or on Zoom, their Reviewer Room, their table and whether they are listed.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_line`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Reads:
  - table `wp_cic_rev_reviewers`: the sign-up, the event's other sign-ups' rooms, and `cic_rev_next_room`
  - table `wp_cic_rev_events`: the Review Event, for its format
  - request `mode, room, tbl, public`: the Reviewer's row of the form
- Writes:
  - table `wp_cic_rev_reviewers`: `mode`, `room`, `tbl`, `public`, through the Session Change `reviewer_room_changed`
- Sends:
  - email `updated invites`: to the Reviewer's booked students when where they review changed, sent by the Session Change
- Assumes:
  - The caller has checked `manage_options` and the nonce (`cic_rev_admin_actions` does).
  - A virtual event forces `zoom` and an in-person one `room`; only a hybrid one takes the form's `mode`.
  - The check that the room is not another pending or approved Reviewer's runs before the lock, not inside it.

Known quirks:

- **bug, open** (`rev-reviewer-room-check-outside-lock`, found batch 1 (Reviews)): The check that a Reviewer Room is not already taken runs outside the event's lock, and the Session Change does not check it again.

  The room, or `cic_rev_next_room` when none is given, is picked before `cic_rev_change` takes the lock. It is then passed in as `set['room']`, which the Session Change uses as it is. So two saves at the same moment can give two Reviewers one room.

  Evidence: careers-industry-core/inc/reviews/admin.php:294-305, admin.php:306-317; careers-industry-core/inc/reviews/change.php:576-577.
- **dead-code, open** (`rev-do-reviewer-unused-wpdb`, found batch 1 (Reviews)): It declares `global $wpdb` but never uses it.

  Evidence: careers-industry-core/inc/reviews/admin.php:282.

## `cic_rev_do_status`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Approves, declines or reinstates a Reviewer, and says they have been emailed.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Reads:
  - table `wp_cic_rev_reviewers`: the sign-up
  - table `wp_cic_rev_events`: whether the Review Event was cancelled
- Writes:
  - table `wp_cic_rev_reviewers`: `status`, through `cic_rev_set_status`
- Sends:
  - email `the approved or declined email`: queued by `cic_rev_set_status` (`cic_email_queue`) only when the status changes to `approved` or `declined`
- Assumes:
  - The caller has checked `manage_options` and the nonce (`cic_rev_admin_actions` does).
  - `approve` and `reinstate` both set `approved`; `decline` sets `declined`. Nothing here sets a sign-up back to `pending`.
  - The message says they were emailed even when the status was already that one and `cic_rev_set_status` sent nothing.

Known quirks:

- **text-mismatch, open** (`rev-status-message-says-emailed-when-unchanged`, found batch 1 (Reviews)): The message says "They’ve been emailed." even when the status was already the one asked for and no email went out.

  When the status does not change, `cic_rev_set_status` returns `true` and queues no email (its locked closure returns `null`). That is not a `WP_Error`, so the success message is still shown, for example after the same button is pressed twice in two tabs.

  Evidence: careers-industry-core/inc/reviews/admin.php:335-342; careers-industry-core/inc/reviews/reviewers.php:467-468, reviewers.php:484-486.
- **question, open** (`rev-status-no-action-back-to-pending`, found batch 1 (Reviews)): No staff action sets a Reviewer's sign-up back to pending, though `cic_rev_set_status` accepts `pending`.

  Only `approve`, `reinstate` and `decline` are taken, and the Reviewers table only offers those buttons.

  Evidence: careers-industry-core/inc/reviews/admin.php:327-342, admin.php:720-725; careers-industry-core/inc/reviews/reviewers.php:455.

## `cic_rev_reviewer_upcoming`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewer_upcoming`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_reviewer_upcoming` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Counts a Reviewer's booked Review Sessions that are still to come.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
- Reads:
  - table `wp_cic_rev_sessions`: `booked` sessions of the sign-up whose Slot starts after now

## `cic_rev_do_move`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_move`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_move` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Moves a booked Review Session to another open cell of the grid: another time, another Reviewer, or both.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_move`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Writes:
  - table `wp_cic_rev_sessions`: the session's Reviewer and Slot, through `cic_rev_move` (the Session Change `staff_moved`)
- Sends:
  - email `the updated invites`: to the student and the Reviewer, sent by the Session Change
- Assumes:
  - The caller has checked `manage_options` and the nonce (`cic_rev_admin_actions` does).
  - `$to` must be two runs of digits joined by `|`; whether that cell is offered and free is checked by the Session Change.

## `cic_rev_do_cancel`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Cancels one Review Session for staff, and says the student and the Reviewer were emailed.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Reads:
  - other `current user`: `get_current_user_id()`, passed as the staff member cancelling
- Writes:
  - table `wp_cic_rev_sessions`: cancelled, through `cic_rev_cancel` (the Session Change `staff_cancelled`)
- Sends:
  - email `the cancellation emails`: to the student and the Reviewer, sent by the Session Change
- Assumes:
  - The caller has checked `manage_options` and the nonce (`cic_rev_admin_actions` does).

## `cic_rev_do_walkin`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_walkin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Adds a student, found by their email address, to an open cell of the grid: a walk-in.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Reads:
  - other `users`: the account with that email, through `get_user_by`
- Writes:
  - table `wp_cic_rev_sessions`: a booked session, through `cic_rev_book` with `$staff` true
- Sends:
  - email `the booking emails`: sent by the Session Change `student_booked`, through `cic_rev_book`
- Assumes:
  - The caller has checked `manage_options` and the nonce (`cic_rev_admin_actions` does).
  - The walk-in shares no areas, note, link or PDF.

## `cic_rev_do_areas`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_areas` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Saves the list of Expertise Areas from Settings › Expertise Areas, one per line, without blanks or repeats.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_line`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas_default`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Writes:
  - option `cic_rev_areas`: the list, not autoloaded; deleted when the list is empty or the same as the starting list
- Assumes:
  - The caller has checked `manage_options` and the nonce (`cic_rev_admin_actions` does).
  - Each line is cut to 40 characters by `cic_rev_line`; repeats (any case) are dropped; more than 40 areas is refused.

## `cic_rev_admin_actions`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_admin_actions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Receives every staff form of Portfolio reviews. It checks who sent it and its nonce, runs the action, keeps the message for the next screen, and sends staff back.

- Runs when:
  - hook `admin_init`: every admin request; it acts only when `$_POST['cic_rev_do']` is set
- Calls:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_refusal`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_move`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_checkin`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_next_id`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_delta_text`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_rev_do`: which action
  - request `_wpnonce`: checked against `cic_rev_<action>`
  - request `ev, id, what, to, undo, slot, email, q, areas`: the action's fields
- Writes:
  - transient `cic_flash_<user ID>`: the message shown on the next screen, through `cic_flash`
- Sends:
  - redirect `the screen it came from`: the Review Event's screen (after a Shift, under its new ID), or Settings › Session Survey or Settings › Expertise Areas
- Assumes:
  - Only `manage_options` may post (`wp_die` 403 otherwise); a bad nonce stops at `check_admin_referer`.
  - A Shift or Cancel event that comes back false is always reported as busy.

Known quirks:

- **bug, open** (`rev-admin-actions-any-failure-says-busy`, found batch 1 (Reviews)): When a Shift or a Cancel this Review Event fails for any reason, staff are told the Review Event is busy.

  `cic_rev_shift` and `cic_rev_cancel_event` return `false` for any `WP_Error` from the Session Change, including `cic_rev_none` and a rule refusal. Both cases show "This Review Event is busy right now…".

  Evidence: careers-industry-core/inc/reviews/admin.php:467-468, admin.php:476-477; careers-industry-core/inc/reviews/lifecycle.php:100-117.

## `cic_rev_settings_clean`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_settings_clean`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_settings_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Checks a Review Event's settings form. It keeps what makes sense, writes a message for each field that doesn't, and keeps every setting the form doesn't show.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
- Assumes:
  - Keys of `$cur` the form does not have are kept.
  - Ranges: len 5–180, gap 0–120, per_student 1–10, book_days 0–90, close_hours 0–168, each a whole number of up to 4 digits; format `''`, `in-person`, `virtual` or `hybrid`; `approve_all` is true only when sent and not empty.
  - A field in error keeps its value from `$cur`.

## `cic_rev_admin_url`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_admin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Makes the address of the Portfolio reviews screen: the list, or one Review Event's screen.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_form`
- Assumes:
  - The list when `$event_id` is empty, otherwise `admin.php?page=cic-events&tab=reviews&ev=<ID>`, plus `$args`.

## `cic_rev_get_ev`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_get_ev`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_get_ev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Reads which Review Event the address asks for, keeping only the characters a Review Event's ID can have.

- Runs when:
  - admin `Events › Portfolio reviews › Print run-of-show`: the `admin_init` closure in this file, for `?page=cic-events&tab=reviews&print=1&ev=<ID>`
  - admin `admin_post_cic_rev_csv`: the Download CSV closure in this file (nonce `cic_rev_csv`)
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_page`
- Reads:
  - request `ev`: `$_GET['ev']`, lowercased, with everything but `a-f0-9` removed
- Assumes:
  - It is not a check that the Review Event exists; callers compare the row's `id` with it.

## `cic_rev_admin_refusal`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_refusal`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_admin_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Says why staff can't do something on a Review Event's screen, or `''` when they can. An Event's Review Event can't be shifted or cancelled here, because those belong to its Event.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
- Assumes:
  - Only `shift` and `cancel_event` are refused, and only for an Event's Review Event (uid `event-<ID>`).

## `cic_rev_admin_event_link`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_admin_event_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Makes the "Edit the Event" link for an Event's Review Event, or `''` for the Expo's, or when the Event is gone.

- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
- Reads:
  - post `ci_event`: the Event's edit link, `get_edit_post_link`
- Assumes:
  - `''` for a row that is not an Event's, an Event that is gone, or a user who may not edit it (`get_edit_post_link` is empty).

## `cic_rev_clock`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_clock`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_clock` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Writes a time of day in Chicago time, like "5:20 pm".

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Nothing in the repository calls it.

Known quirks:

- **dead-code, open** (`rev-clock-never-called`, found batch 1 (Reviews)): Nothing in the repository calls `cic_rev_clock`.

  Evidence: careers-industry-core/inc/reviews/admin.php:85-87 (a repository-wide search finds only its definition).

## `cic_rev_delta_text`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_delta_text`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_delta_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Says how far a time moved, in words: "30 minutes later", "1 day 2 hours earlier".

- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`
- Assumes:
  - Days, hours and minutes, each only when not zero; seconds are dropped. Zero (or under a minute) gives `no time later`.

## `cic_rev_format_label`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_format_label`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_format_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Turns an Event Format into the words staff read: In person, Virtual or Hybrid.

- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_settings`
- Assumes:
  - Any value other than `virtual` or `hybrid` reads `In person`.

## `cic_rev_status_label`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_status_label`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_status_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Turns a Reviewer's sign-up status into the words staff read, like "Waiting for approval".

- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`
- Assumes:
  - An unknown status is shown with its first letter capitalised.

## `cic_rev_booked_count`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_booked_count` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Counts the booked Review Sessions at a Review Event: all of them, or only those still to come.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`
- Reads:
  - table `wp_cic_rev_sessions`: `booked` sessions of the event, only those whose Slot starts after now when `$upcoming`

## `cic_rev_reviewers_of`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_reviewers_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Reads every Reviewer of a Review Event, whatever their status, with the ones waiting for approval first.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
- Reads:
  - table `wp_cic_rev_reviewers`: every sign-up of the event, pending first, then approved, declined, withdrawn, each by name

## `cic_rev_sessions_of`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_sessions_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Reads a Review Event's booked Review Sessions, soonest first.

- Runs when:
  - admin `admin_post_cic_rev_csv`: the Download CSV closure in this file (nonce `cic_rev_csv`)
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`
- Reads:
  - table `wp_cic_rev_sessions`: `booked` sessions of the event, by Slot then ID

## `cic_rev_stats`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_stats` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Counts what the lists show of one Review Event: Reviewers approved and waiting, Review Sessions booked, and Slots offered.

- Calls:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
- Reads:
  - table `wp_cic_rev_sessions`
  - table `wp_cic_rev_reviewers`
- Assumes:
  - `offered` counts only approved Reviewers' offered Slots; `booked` counts every booked session, past ones too.

## `cic_rev_form`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_form`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_form` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Prints the start of a form that sends one staff action: the form's opening tag and its hidden fields. The caller adds the button and closes the form.

- Calls:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_settings`
- Sends:
  - output `an opening `<form>``: posting to the Review Event's screen, with `_wpnonce` for `cic_rev_<do>`, `cic_rev_do`, `ev` and the hidden fields; `$confirm` adds an `onsubmit` confirm()
- Assumes:
  - The caller prints the fields, the button and `</form>`.

## `cic_rev_run_rows`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/run-of-show/#fn-cic_rev_run_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/run-of-show.mdx`)

Turns a Review Event's booked Review Sessions into rows for the run-of-show and the CSV, in the order they happen: by time, then by Reviewer Room or table.

- Runs when:
  - admin `admin_post_cic_rev_csv`: the Download CSV closure in this file (nonce `cic_rev_csv`)
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_print`
- Reads:
  - table `wp_cic_rev_sessions`
  - table `wp_cic_rev_reviewers`
  - other `users`: each student's name and email
- Assumes:
  - Sorted by Slot, then Reviewer Room (Zoom) or table or name, then Reviewer name.

## `cic_rev_print`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_print`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/run-of-show/#fn-cic_rev_print` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/run-of-show.mdx`)

Prints the run-of-show: a plain page with no dashboard around it, listing each Review Session by time, where it happens, the Reviewer, the student, and a box to tick when the student arrives.

- Runs when:
  - admin `Events › Portfolio reviews › Print run-of-show`: the `admin_init` closure in this file, for `?page=cic-events&tab=reviews&print=1&ev=<ID>`
- Calls:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - header `Cache-Control (nocache_headers) and Content-Type: text/html; charset=utf-8`
  - output `the run-of-show page`: a whole HTML page with no admin around it
- Assumes:
  - The caller has checked `manage_options` and that the row exists, and exits after it.

## `cic_rev_admin_page`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_page`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the Portfolio reviews tab: one Review Event's screen when the address names one, otherwise the list.

- Runs when:
  - admin `Events › Portfolio reviews`: the `reviews` tab of the `cic-events` screen
- Calls:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_get_ev`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the tab's HTML`: one Review Event when `?ev=` names one, else the list
- Assumes:
  - It prints nothing for a user without `manage_options`.

## `cic_rev_admin_list`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the list of Review Events: the upcoming ones with their counts and alerts, then up to 20 past and Cancelled ones.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_settings_defaults`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_format_label`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_page`
- Reads:
  - table `wp_cic_rev_events`: upcoming (not cancelled, and ended no more than 2 hours ago) and up to 20 past or cancelled, newest first
  - table `wp_cic_rev_reviewers`: each upcoming event's sign-ups, through `cic_rev_stats`
  - table `wp_cic_rev_sessions`: each upcoming event's booked count, through `cic_rev_stats`
- Sends:
  - output `the list's HTML`: `#rev-events` and `#rev-past`

## `cic_rev_admin_event`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws one Review Event's screen: its heading and links, then each part of the screen in turn, and Cancel this Review Event when that is allowed here.

- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_format_label`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_refusal`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_takes_changes`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_form`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_page`
- Sends:
  - output `one Review Event's screen`: heading, links (public page, run-of-show, CSV with nonce `cic_rev_csv`), alert, settings, Reviewers, grid, survey, and the Cancel form for the Expo's
- Assumes:
  - A cancelled Review Event shows only its notice.

## `cic_rev_survey_rows`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_survey_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Reads the Session Survey answers for a Review Event that staff may see: every answer except the Review Notes.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`
- Reads:
  - table `wp_cic_rev_answers`: every answer but the Review Notes
  - table `wp_cic_rev_sessions`: joined: the session's Slot, student and Reviewer

## `cic_rev_admin_survey`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_survey` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the Session Survey part of a Review Event's screen: the No-show counts, then a table of every answer staff may see.

- Calls:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
- Reads:
  - table `wp_cic_rev_answers`: every answer but the Review Notes, through `cic_rev_survey_rows` and `cic_rev_noshows`
  - table `wp_cic_rev_sessions`: joined to the answers: each one's Slot, student and Reviewer
  - table `wp_cic_rev_reviewers`
  - other `users`: the students' display names, cached once
- Sends:
  - output `the Session Survey part`: `#rev-survey-results`: No-show counts and the answers

## `cic_rev_admin_alert`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the alert of a Review Event marked as moved. An Event's says to save the Event. The Expo's says how far it moved, with Shift every time and Cancel buttons.

- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_is_expo_uid`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_delta_text`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_form`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
- Sends:
  - output ``#rev-alert``: only for a row marked `moved`: for an Event's, a note to save the Event; for the Expo's, Shift (when not blocked) and Cancel forms
- Assumes:
  - The new time is shown with `cic_rev_time` on `new_start` and `new_end` alone, without `allday`, so an all-day Review Event's new time shows as times, not "All day".

Known quirks:

- **bug, open** (`rev-admin-alert-allday-new-time-as-clock`, found batch 1 (Reviews)): For an all-day Review Event marked moved, the alert shows the new time as clock times, not "All day".

  The new time is built with `cic_rev_time` from an array that has only `start_ts` and `end_ts`. Without `allday`, `cic_rev_time` always formats times. The 'was' time beside it uses the full row and says "All day".

  Evidence: careers-industry-core/inc/reviews/admin.php:646-652; careers-industry-core/inc/reviews/events.php:252-253.

## `cic_rev_admin_settings`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_settings`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_settings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws a Review Event's settings form: the Event Format, the five numbers, Approval, and the Event Zoom Link.

- Calls:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_form`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_format_label`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
- Sends:
  - output `the settings form`: `#rev-settings`, posting `settings`, with the stored Event Zoom Link in its field

## `cic_rev_admin_reviewers`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_reviewers` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the Reviewers table: each Reviewer's details and status, a form for where they review, and the Approve, Decline or Reinstate buttons their status allows.

- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_status_label`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_form`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
- Reads:
  - table `wp_cic_rev_reviewers`: twice: once for the rows, once to see whether there are none
- Sends:
  - output ``#rev-reviewers``: each sign-up with its email, a `reviewer` form, and `status` forms: Approve and Decline for pending, Decline for approved, Reinstate for declined or withdrawn

Known quirks:

- **performance, open** (`rev-admin-reviewers-reads-twice`, found batch 1 (Reviews)): It reads the Reviewers a second time only to see whether there are none.

  Evidence: careers-industry-core/inc/reviews/admin.php:700, admin.php:741.

## `cic_rev_admin_grid`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_grid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the grid of Reviewers against Slots. Each cell is booked, open or not offered, with the buttons that fit: check in, move and cancel a booked one, or add a walk-in to an open one.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_takes_changes`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_where_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_form`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
- Reads:
  - table `wp_cic_rev_reviewers`: approved Reviewers
  - table `wp_cic_rev_sessions`: booked sessions
  - other `users`: each booked student's display name
- Sends:
  - output ``#rev-grid``: Reviewers × Slots, with check-in, move, cancel and walk-in forms; move and walk-in only while the event takes changes
- Assumes:
  - The columns are the event's Slots plus any booked Slot start not on the grid; cells carry `data-label` with the time, which the end-to-end tests use to find them.

## `cic_rev_areas_page`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_areas_page`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/settings-pages/#fn-cic_rev_areas_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/settings-pages.mdx`)

Draws Settings › Expertise Areas: one box holding the list, one area per line, and a Save areas button.

- Runs when:
  - admin `Settings › Expertise Areas`: the `review-areas` tab of the `cic-settings` screen
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the Expertise Areas form`: posting `cic_rev_do=areas` with nonce `cic_rev_areas`

## `cic_rev_survey_row`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_row`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/settings-pages/#fn-cic_rev_survey_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/settings-pages.mdx`)

Builds the HTML of one question in the Session Survey editor: its wording, its type, who is asked, whether it is required, its choices, and its Move up, Move down and Delete buttons.

- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
- Sends:
  - output `one `<li>` of the survey editor (returned, not printed)`: fields named `q[<k>][…]` and the `data-cic-sv-*` hooks `assets/admin.js` drives
- Assumes:
  - A built-in question (`builtin` not empty) has its type and who disabled and no Delete button.

## `cic_rev_survey_page`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/settings-pages/#fn-cic_rev_survey_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/settings-pages.mdx`)

Draws Settings › Session Survey: every question as an editable row, Add question, and Save survey. After a save with errors, it shows what staff typed rather than the saved list.

- Runs when:
  - admin `Settings › Session Survey`: the `review-survey` tab of the `cic-settings` screen
- Calls:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_row`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `cic_rev_survey_draft_<user ID>`: the edits from a save that had errors, deleted once read
- Writes:
  - transient `cic_rev_survey_draft_<user ID>`: deleted
- Sends:
  - output `the survey editor`: `#cic-sv`, posting `cic_rev_do=survey` with nonce `cic_rev_survey`, and a `<template id="cic-sv-new">` for a new row

## `cic_rev_dash`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/settings-pages/#fn-cic_rev_dash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/settings-pages.mdx`)

Counts what the dashboard's Portfolio reviews card shows: upcoming Review Events, how many moved, how many have Reviewers waiting for approval, and how many need staff for either reason.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_events`: upcoming, not cancelled
  - table `wp_cic_rev_reviewers`: events with a pending sign-up
- Assumes:
  - `people` counts upcoming Review Events with a Reviewer waiting, not Reviewers; `need` counts events that are moved or have one waiting.
