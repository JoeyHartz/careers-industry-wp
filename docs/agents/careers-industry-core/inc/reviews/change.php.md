# careers-industry-core/inc/reviews/change.php

Session Changes. The one road every change to Review Sessions takes, from booking and cancelling to moving a whole Review Event, and how it decides who is emailed.

A Review Session changes for many reasons. A student books or cancels. A Reviewer cancels, withdraws or moves to Zoom. Staff move a session or cancel the whole Review Event. The Review Event's Event moves, or its place changes. Someone asks for their data to be erased. Each of these is one Session Change, and this file carries out every one of them.

Page: `/codebase/careers-industry-core/inc/reviews/change/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/index.mdx`)

Documented: 9. With facts: 9.

## `cic_rev_with_event`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_with_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Runs a piece of code while holding one Review Event's lock, so no other change to that Review Event can happen in between. If the lock stays busy, it runs nothing and says so.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Writes:
  - other `rev_book_<event id>`: the event's lock, through `cic_lock`: a MySQL `GET_LOCK`, or an option `cic_lock_<md5>` where `GET_LOCK` is missing; let go in `finally`, only when it was got
- Sends:
  - response `cic_rev_busy`: a `WP_Error` (503) with the `busy` message, when the lock was not got within `wait` seconds (default 10) and `force` is off; `$fn` is not run
- Assumes:
  - `$fn` reads again, inside, everything it acts on.
  - With `force`, `$fn` runs without the lock after the wait, and the lock is not let go (it was never got).

## `cic_rev_change`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_change` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Carries out one Session Change from start to end: finds the Review Event, takes its lock, reads the facts, plans, writes, lets go, then emails and tells.

- Calls:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_none`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_move`
- Reads:
  - table `wp_cic_rev_events`: the event again after the lock, when the plan changed it (its new ID after a rekey), so the emails show it as it is now
- Writes:
  - table `wp_cic_rev_sessions`: through `cic_rev_change_write`, under the event's lock
  - table `wp_cic_rev_reviewers`: through `cic_rev_change_write`
  - table `wp_cic_rev_events`: through `cic_rev_change_write`
  - table `wp_cic_rev_waitlist`: its `event_id` on a rekey, through `cic_rev_change_write`; a booking student's row is deleted through `cic_rev_change_tell`
  - table `wp_cic_log`: the plan's `log` line, after the lock, through `cic_rev_change_tell`
  - transient `cic_ev_site`: deleted with `cic_ev_cal` and `cic_ev_old_miss` when the plan changed the event row, through `cic_rev_change_tell`
- Sends:
  - response `[ sessions, event ]`: the changed Review Session IDs and the event's ID (its new one after a rekey); or a `WP_Error`: `cic_rev_cause` (500), `cic_rev_none` (404), `cic_rev_busy` (503), the plan's own error (`cic_rev_rule` 400 with `rule` and `fields`, or `cic_rev_none`), `cic_rev_save` (500)
  - email `the plan's emails`: after the lock, through `cic_rev_change_tell` → `cic_rev_change_mail`; also `rev_staff_alert` when the plan has an `alert`, and `rev_slot_open` to the waitlist when a time opened
- Assumes:
  - The caller has checked permission: the change trusts it. Rules (too late, already started, already cancelled) are the planner's.
  - The erase causes wait 3 seconds for the lock unless `force` is set; every other cause waits 10.

Known quirks:

- **comment-mismatch, open** (`rev-change-docblock-omits-event`, found batch 1 (Reviews)): `cic_rev_change`'s docblock says it returns `[ 'sessions' => … ]`, but it also returns `event`: the Review Event's ID, or its new ID after a rekey.

  Evidence: careers-industry-core/inc/reviews/change.php:67-68, careers-industry-core/inc/reviews/change.php:114-117.

## `cic_rev_change_event_id`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_change_event_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Finds which Review Event a change touches, from the session, sign-up or Review Event it names, before the lock is taken.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Reads:
  - table `wp_cic_rev_sessions`: for a session cause
  - table `wp_cic_rev_reviewers`: for a reviewer cause
  - table `wp_cic_rev_events`: for an event cause (by ID or slug)
- Assumes:
  - `$cause` is a key of `CIC_REV_CAUSES`; it is read before the lock, so the facts are read again inside it.

## `cic_rev_change_none`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_none`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_change_none` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Picks the message for a change that names something that doesn't exist: "No such review.", "No such sign-up." or "No such review event."

- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Assumes:
  - `$cause` is a key of `CIC_REV_CAUSES` (`cic_rev_change` checks it first).

## `cic_rev_change_facts`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_change_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Reads, under the lock, everything the plan needs to decide a change: the Review Event, the sessions involved, their Reviewers, the waitlist and the student's own bookings.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_next_id`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Reads:
  - table `wp_cic_rev_events`: the event, and for `event_moved` whether another row has the new date's ID (`clash`)
  - table `wp_cic_rev_sessions`: by cause: the one session; for `staff_moved` also the target Reviewer's booked ones; a Reviewer's or an erased student's booked ones; for the other event causes every booked one; and the student's booked Slot starts at the event (`cic_rev_student_slots`), for `student_booked` or a session cause
  - table `wp_cic_rev_reviewers`: the Reviewers of those sessions; for the event causes every Reviewer of the event; for `reviewer_room_changed` the next free room and every room taken on Zoom (`rooms`)
  - table `wp_cic_rev_waitlist`: the user IDs waiting, for every event cause except `student_erased` (only `event_cancelled` uses them)
  - other `users`: each session's student's `display_name` (`get_userdata`), else `A student`
- Assumes:
  - It runs inside the event's lock (`cic_rev_change`), so what it reads is what the plan acts on.

Known quirks:

- **performance, open** (`rev-change-facts-reads-waitlist-for-every-cause`, found batch 1 (Reviews)): `cic_rev_change_facts` reads the waitlist for every event cause (`event_cancelled`, `event_moved`, `zoom_changed`, `event_place_changed`), but only `event_cancelled` uses `waiting`.

  Evidence: careers-industry-core/inc/reviews/change.php:173-177, careers-industry-core/inc/reviews/change.php:682-686.

## `cic_rev_change_plan`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
- Page: `/codebase/careers-industry-core/inc/reviews/change/the-plan/#fn-cic_rev_change_plan` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/the-plan.mdx`)

Decides what one Session Change does, from the facts and the time: refuse it with a reason, or list what to write to the Review Event, its Reviewers and its Review Sessions, and who to email.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_takes_changes`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book_check`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_offered`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book_message`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_same_day`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slots`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_next_id`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_where`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Assumes:
  - PURE: it reads only `$cause`, `$what`, `$facts` and `$now`, and writes nothing; `cic_rev_change_write` and `cic_rev_change_tell` carry out what it returns.
  - `$facts` is from `cic_rev_change_facts`, read under the event's lock.
  - A cancellation and every updated invite raise the session's `seq` by one; a move to another day sets the session's `reminded` back to 0, and an `event_moved` to another day sets every Reviewer's `scheduled` back to 0.
  - A `reviewer_cancelled` takes the session's time out of the Reviewer's offered `slots` and leaves `wait.opened` false; a student's or staff's cancel sets `wait.opened` and leaves the Reviewer's times as they are.
  - For `reviewer_room_changed`, a room the caller names for a Reviewer on Zoom is refused (`room_taken`) when another Reviewer has it in `$facts['rooms']`; a room the plan picks itself (their own, or `next_room`) is not checked.

Known quirks:

- **text-mismatch, open** (`rev-cancelled-email-to-text-misses-pending-and-waitlist`, found batch 1 (Reviews)): The `rev_event_cancelled` email's "to" text says "Everyone booked, and the approved Reviewers", but the plan also emails pending Reviewers and the students on the waitlist.

  Evidence: careers-industry-core/inc/reviews/notify.php:336, careers-industry-core/inc/reviews/change.php:677-686.

## `cic_rev_change_write`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`
- Page: `/codebase/careers-industry-core/inc/reviews/change/writing-and-telling/#fn-cic_rev_change_write` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/writing-and-telling.mdx`)

Saves a plan to the database as one transaction: a new session, the Review Event, its Reviewers and its sessions, and a new ID if it has one. If any write fails, every write before it is undone.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Writes:
  - table `wp_cic_rev_sessions`: the plan's new booking (insert, with `created` and `updated`) and its session columns, each with `updated`; on a rekey `event_id`
  - table `wp_cic_rev_events`: the plan's event columns with `updated`; on a rekey its `id`
  - table `wp_cic_rev_reviewers`: the plan's Reviewer columns with `updated`; on a rekey `event_id`
  - table `wp_cic_rev_waitlist`: `event_id`, on a rekey
- Sends:
  - response `cic_rev_save`: a `WP_Error` (500) after `ROLLBACK`, when the insert, an update (returning `false`) or the `COMMIT` fails
- Assumes:
  - It runs inside the event's lock, in one `START TRANSACTION` … `COMMIT`; the tables support transactions (the result of `START TRANSACTION` is not checked).
  - An update that matches no row (returns 0) counts as success.

Known quirks:

- **question, open** (`rev-change-write-transaction-unchecked`, found batch 1 (Reviews)): `cic_rev_change_write` doesn't check that `START TRANSACTION` worked, and it counts an update that matched no row (0) as success. Its rekey updates also don't set `updated`.

  Each update is checked only for `false`. If the tables ever didn't support transactions, `ROLLBACK` would undo nothing. The four rekey updates set only `id` or `event_id`.

  Evidence: careers-industry-core/inc/reviews/change.php:691, careers-industry-core/inc/reviews/change.php:710-733.

## `cic_rev_change_tell`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
- Page: `/codebase/careers-industry-core/inc/reviews/change/writing-and-telling/#fn-cic_rev_change_tell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/writing-and-telling.mdx`)

After the lock is let go, carries out the telling part of a plan: each email, the staff alert, the waitlist, the log, and fresh lists for the site.

- Calls:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_leave`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Writes:
  - table `wp_cic_rev_waitlist`: the booking student's row deleted (`wait.leave`), through `cic_rev_wait_leave`; when a time opened (`wait.opened`), the waiting students it tells get `notified` stamped, through `cic_rev_slot_opened`
  - table `wp_cic_log`: the plan's `log` line
  - transient `cic_ev_site`: deleted with `cic_ev_cal` and `cic_ev_old_miss` (`cic_ev_site_bust`), when the plan changed the event row
- Sends:
  - email `rev_staff_alert`: queued, through `cic_rev_staff_alert`, when the plan has an `alert`
  - email `the plan's emails`: one `cic_rev_change_mail` per entry of `mail`
  - email `rev_slot_open`: to waiting students, through `cic_rev_slot_opened` and its `cic_rev_notify_wait` action, when a time opened (`wait.opened`) and booking is open
  - event `cic_rev_notify_wait`: through `cic_rev_slot_opened`, when a time opened, booking is open and someone waiting has not been told in the last hour
- Assumes:
  - It runs after the lock was let go and after the writes committed.

## `cic_rev_change_mail`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
- Page: `/codebase/careers-industry-core/inc/reviews/change/writing-and-telling/#fn-cic_rev_change_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/writing-and-telling.mdx`)

Sends one email of a plan: finds who it goes to, fills in its words, adds a calendar invite or cancellation for its sessions, and sends it at once or puts it in the waiting list.

- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_reviewer_email`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_first`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_student`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hidden_block`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_rebook_url`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ical_args`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ical_many`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
- Reads:
  - table `wp_cic_rev_sessions`: each of the email's sessions again, through `cic_rev_mail_ctx` (with its event, Reviewer and student)
  - other `users`: a student's or waiting user's email and `display_name` (`get_userdata`)
- Sends:
  - email `rev_booked_student, rev_booked_reviewer, rev_cancelled_student, rev_cancelled_reviewer, rev_cancelled_staff, rev_link_changed, rev_event_cancelled`: the template the plan names, sent at once (`send` `now`, a booking) or queued, with a calendar invite or cancellation per session when `method` is set
- Assumes:
  - Nothing is sent when `cic_email_queue` does not exist, when the address is not an email, or when the email names sessions and none of them can be read any more.
  - A Reviewer who may not see students yet (`cic_rev_hides_students`) gets no student's name in the words or the invite.
