# careers-industry-core/inc/reviews/notify.php

The first part of notify.php. Each Portfolio reviews email's wording, the gaps it fills in, the gaps staff may not remove, and the example details for its preview, and which code sends it.

Page: `/codebase/careers-industry-core/inc/reviews/notify/emails/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/emails.mdx`)

Documented: 17. With facts: 17.

## `cic_rev_staff_alert`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/the-day-before/#fn-cic_rev_staff_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/the-day-before.mdx`)

Puts the staff alert for a Review Event in the email waiting list: what happened, and a link to the Review Event in the staff screens.

- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
- Reads:
  - option `cic_notify`: the `reviews` address, through `cic_notify_to`
  - option `cic_adv`: `notify`, through `cic_notify_to` and `cic_adv_opts`, when the `reviews` address is not set or not an email (then `admin_email` when that is empty too)
  - option `admin_email`: the last fallback inside `cic_notify_to`
- Writes:
  - table `wp_cic_mailq`: the queued email, through `cic_email_queue`
- Sends:
  - email `Review Event alert (to staff)`: `rev_staff_alert`, queued, with `what`, `admin_link` (the event in Events › Reviews) and the event's name, time and place
- Assumes:
  - Does nothing when `cic_email_queue` is not loaded.
  - `$what` is the finished sentence; only `cic_rev_change_tell` sends one (a Reviewer's cancel or withdrawal).

## `cic_rev_remind`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/the-day-before/#fn-cic_rev_remind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/the-day-before.mdx`)

Runs the day-before emails, but only if no other run is already doing so.

- Runs when:
  - cron `cic_rev_hourly`: `add_action( 'cic_rev_hourly', 'cic_rev_remind' )`; the event is scheduled hourly in reviews/events.php
  - cron `cic_acct_daily`: the daily handler in accounts/core.php calls it (7 am)
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `rev_daily`: a lock through `cic_lock` with no wait: a MySQL `GET_LOCK`, or an option `cic_lock_<md5>`; when another run holds it, this run does nothing

Known quirks:

- **comment-mismatch, open** (`rev-daily-lock-comment-reason-wrong`, found batch 1 (Reviews)): The comment on the `rev_daily` lock says an overlapping run would send each Reviewer a partial schedule. But each Reviewer is claimed (`scheduled` 0 to 1) before their list is read, so only one run ever sends a given Reviewer's schedule, even without the lock.

  Only the run whose `UPDATE ... SET scheduled = 1 WHERE ... scheduled = 0` changes the row goes on to read that Reviewer's booked sessions and send. Student reminders are claimed the same way. The lock still saves duplicate work, but the reason the comment gives does not hold.

  Evidence: careers-industry-core/inc/reviews/notify.php:702-705,766-772.

## `cic_rev_remind_run`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/the-day-before/#fn-cic_rev_remind_run` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/the-day-before.mdx`)

Sends what is due the day before: a reminder for each booked review starting soon, and a schedule to each Reviewer whose Review Event's booking has closed. Each goes out once.

- Runs when:
  - test `dev/checks.php`: its source is read by an S4 check
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_first`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_schedule_html`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
- Called by:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind`
- Reads:
  - option `cic_acct`: `reminders`, through `cic_acct_opts`: when it is off, nothing is sent (the same switch as Event reminders)
  - table `wp_cic_rev_sessions`: booked, not yet reminded sessions whose Slot starts in the next 36 hours (`CIC_REV_REMIND_AHEAD`) at an event that is not cancelled; and each Reviewer's booked sessions
  - table `wp_cic_rev_events`: events not cancelled that have not ended and start within 36 hours
  - table `wp_cic_rev_reviewers`: Reviewers of such an event not yet sent their schedule (`scheduled = 0`) with at least one booked session
- Writes:
  - table `wp_cic_rev_sessions`: `reminded` 0 to 1, claimed in one `UPDATE` before the email; only once the event's timing says `remind`
  - table `wp_cic_rev_reviewers`: `scheduled` 0 to 1, claimed in one `UPDATE` before the email; only once timing says `schedule` (booking has closed)
  - table `wp_cic_mailq`: the queued emails, through `cic_email_queue`
- Sends:
  - email `Review tomorrow (reminder to the student)`: `rev_reminder_student`, queued, when the claim worked and the student's email is an email
  - email `Your reviews tomorrow (to the Reviewer)`: `rev_schedule_reviewer`, queued, with `cic_rev_schedule_html` (the hidden form for a Reviewer who may not see the students); skipped, still claimed, when the Reviewer has no working email
- Assumes:
  - It runs under `cic_rev_remind`'s `rev_daily` lock.
  - A claim that fails (another run got it) skips that session or Reviewer; a claimed one whose context is gone is never retried.

Known quirks:

- **text-mismatch, open** (`rev-reminders-setting-label-omits-reviews`, found batch 1 (Reviews)): The "Event reminders" setting ("Email people the day before an event they signed up for") also turns off the students' Portfolio review reminders and the Reviewers' schedules, but its label says nothing about Portfolio reviews.

  `cic_rev_remind_run` returns at once when `cic_acct_opts()['reminders']` is empty. The Session Survey and its reminder (`cic_rev_survey_tick`) do not read the setting.

  Evidence: careers-industry-core/inc/reviews/notify.php:716-718; careers-industry-core/inc/accounts/admin.php:895; careers-industry-core/inc/reviews/survey.php:227-231.
- **text-mismatch, open** (`rev-student-reminder-can-be-two-days-early`, found batch 1 (Reviews)): When a Review Event's booking closes more than 24 hours before it starts, a student's reminder can go out up to 36 hours ahead, two calendar days early, but the email says "Your portfolio review is tomorrow".

  `cic_rev_timing`'s `remind` is `now >= min( close, start - 86400 )`, so with `close_hours` over 24 (staff can set up to 168) it is true from close. The query then takes every booked session starting within `CIC_REV_REMIND_AHEAD` (36 hours), and the hourly run sends as soon as a session enters that window. Example: with `close_hours` 48, a 9 am Monday review is reminded at about 9 pm on Saturday. With the default `close_hours` of 24, the reminder waits until 24 hours before the event starts.

  Evidence: careers-industry-core/inc/reviews/notify.php:257-260,691,724,731; careers-industry-core/inc/reviews/lifecycle.php:36; careers-industry-core/inc/reviews/admin.php:36; careers-industry-core/inc/reviews/events.php:50.

## `cic_rev_schedule_html`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_schedule_html`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/the-day-before/#fn-cic_rev_schedule_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/the-day-before.mdx`)

Writes one Reviewer's day as a table for an email: the time, the student, where, the student's note and a link to their portfolio. For a Reviewer who may not see the students yet, only the times and where, and their own link.

- Runs when:
  - test `dev/checks.php`: its source is read by an S4 check
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_portfolio`
- Called by:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
- Sends:
  - output `an email table`: returned HTML, one row per session: the time (`g:i a`, Event time zone), the student's name, where, their note and an Open the portfolio link; with `$hide`, only the time and where, then `CIC_REV_HIDDEN_TOLD` and the first context's Reviewer link
- Assumes:
  - Every context in `$list` is from `cic_rev_mail_ctx` and belongs to one Reviewer at one Review Event; every text is escaped here.

## `cic_rev_hidden_block`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_hidden_block`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_hidden_block` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Makes the `{hidden}` paragraph of an email to a Reviewer: for one who may not see the student yet, a note with their own link; for everyone else, nothing.

- Runs when:
  - test `dev/checks.php`: its source is read by an S4 check
- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
- Assumes:
  - `$rv` is the Reviewer row and `$row` its Review Event; the returned block is empty HTML for a Reviewer who may see the student.

## `cic_rev_hides_students`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_hides_students` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Says whether a Reviewer may not be told who their students are yet: true for one without an account who hasn't agreed to the student information terms.

- Runs when:
  - test `dev/checks.php`: lifted and run by the S4 checks
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hidden_block`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_other`
- Assumes:
  - `$rv` has `user_id`; `cic_rev_terms_ok` is reached only for a Reviewer without an account, where it compares `terms` with `CIC_STUDENT_TERMS_VERSION` and reads nothing.

## `cic_rev_first`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_first`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_first` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Takes a first name for a greeting from a full name: `Ada Student` becomes `Ada`, and an empty name becomes `there`, so the email says "Hi there".

- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_student`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
- Assumes:
  - The first word of the trimmed name, or `there` when it is empty.

## `cic_rev_reviewer_email`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_reviewer_email`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_reviewer_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Finds the address to email a Reviewer at: the one on their sign-up, or else their account's.

- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
- Reads:
  - other `user's user_email`: through `get_userdata`, only when the sign-up's own `email` is not an email and the sign-up has an account (`user_id` > 0)
- Assumes:
  - Returns `''` when neither the sign-up's email nor the account's is an email.

## `cic_rev_mail_ctx`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_mail_ctx` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Gathers everything the emails about one Review Session need: the session, the Review Event, the Reviewer with a working address, the student, the time and the place. It hands back nothing when any of them is gone.

- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_reviewer_email`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_where`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Reads:
  - table `wp_cic_rev_sessions`: the session, through `cic_rev_session` (any status)
  - table `wp_cic_rev_events`: through `cic_rev_event`
  - table `wp_cic_rev_reviewers`: through `cic_rev_reviewer`
  - other `the student's user`: `display_name` and `user_email`, through `get_userdata( student_id )`
- Assumes:
  - Returns null when the session, its event, its Reviewer or the student's account is gone; it does not check the session's status.
  - `rv.email` is replaced by `cic_rev_reviewer_email`, so it is a working address or `''`; the student's email is not checked here.

## `cic_rev_ical_args`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_ical_args`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_ical_args` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Makes the settings that attach one calendar invite to an email.

- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
- Assumes:
  - `$c` is a context from `cic_rev_mail_ctx`. Returns the `ical` and `ical_method` mail arguments.

## `cic_rev_ical_many`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_ical_many`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_ical_many` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Makes the settings that attach several invites to one email, one for each Review Session, each keeping its own identity in the calendar.

- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
- Assumes:
  - `$contexts` are contexts from `cic_rev_mail_ctx`: the first invite is `ical` and the rest are `ical_more`, each with its own UID; an empty list gives `ical` `''`.

## `cic_rev_vars_student`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_student`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_vars_student` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Fills the gaps of the student's booking email: their first name, the Reviewer, the time, the place and the Review Event's page.

- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_first`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
- Assumes:
  - `changed` is always an empty block here; the caller fills it for an updated booking.

## `cic_rev_vars_reviewer`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_vars_reviewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Fills the gaps of the Reviewer's booking email. A Reviewer who may see the student gets their name, note and portfolio link. One who may not gets "A student" and their own link instead.

- Runs when:
  - test `dev/checks.php`: its source is read by the S4 checks
- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_first`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_portfolio`
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
- Assumes:
  - For a Reviewer who may not see the student (S4): `student` is `A student`, `note` is `CIC_REV_HIDDEN_TOLD`, and `portfolio_link` is their own link; otherwise the student's name, note and portfolio link.

## `cic_rev_mail_portfolio`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_portfolio`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_mail_portfolio` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Picks where a Reviewer's email sends them to see a student's portfolio: the link the student shared, or else the Reviewer's own page for the Review Event, where an uploaded PDF opens.

- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_link`
- Called by:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_schedule_html`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
- Assumes:
  - The session's `url` (the link the student shared) when it is not empty, otherwise the Reviewer's own link to the Review Event's page; it does not check whether the Reviewer may see the student.

## `cic_rev_where`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_where`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/where-and-invites/#fn-cic_rev_where` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/where-and-invites.mdx`)

Writes one line saying where a Review Session happens: the place and the table, or the Event Zoom Link and the Reviewer Room.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `rev where` checks
- Called by:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
- Assumes:
  - `$reviewer['name']` is set when the mode is `zoom`; `mode` defaults to `room` when missing.
  - This is the only place the Event Zoom Link is put into words for people: pages use `cic_rev_where_page()` and never show it.

## `cic_rev_ics`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/where-and-invites/#fn-cic_rev_ics` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/where-and-invites.mdx`)

Writes the calendar invite for one Review Session: a booking or an update that puts it in a calendar, or a cancellation that takes it out.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `rev ics` and S4 checks
- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_where`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
  - `careers-industry-core/inc/advising.php#cic_ics_escape`
  - `careers-industry-core/inc/advising.php#cic_ics_param`
  - `careers-industry-core/inc/advising.php#cic_ics_fold`
- Called by:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ical_args`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ical_many`
- Reads:
  - option `cic_notify`: the `reviews` address, through `cic_notify_to`, as the ORGANIZER; when it is not an email, `noreply@<site host>`
  - option `cic_adv`: `notify`, through `cic_notify_to` and `cic_adv_opts`, when the `reviews` address is not set or not an email (then `admin_email` when that is empty too)
  - option `admin_email`: when `cic_notify_to` is not loaded, or as the last fallback inside it
- Sends:
  - other `iCalendar text`: the returned VCALENDAR with one VEVENT: `UID:rev-<session id>@<site host>`, `SEQUENCE` the session's `seq` (never below 0), `METHOD` and `STATUS` (CONFIRMED, or CANCELLED for `CANCEL`), CRLF line ends, every line folded
- Assumes:
  - `$session` has `id`, `slot_ts`, `note`, `student_name` and `student_email` (as `cic_rev_mail_ctx` builds it); `$reviewer` has `name` and `email`.
  - With `$hide`, the student is `A student` with no email and no note, and there is no student ATTENDEE line; the Reviewer's ATTENDEE line is always there, even when their email is empty.
  - The length is `settings.len` minutes (20 when missing, at least 1).

Known quirks:

- **bug, open** (`rev-ics-empty-reviewer-attendee`, found batch 1 (Reviews)): The Reviewer's ATTENDEE line is always written, even when the Reviewer has no working email, which gives `...:mailto:` with no address in the invite.

  `cic_rev_mail_ctx` sets `rv.email` to `''` when neither the sign-up's email nor the account's is an email, and `cic_rev_ics` adds the Reviewer's ATTENDEE line without checking it. The student's invite still carries it. An empty address after `mailto:` is not a valid iCalendar address.

  Evidence: careers-industry-core/inc/reviews/notify.php:522,572-579,593.

## `cic_rev_zoom_set`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/zoom-and-waitlist/#fn-cic_rev_zoom_set` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/zoom-and-waitlist.mdx`)

Saves a Review Event's Event Zoom Link. When it is a new link, everyone with a Zoom review still to come is emailed it, with an updated invite. Clearing the link tells nobody.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the test-only `POST ci-e2e/v1/rev-zoom/<id>` route
- Calls:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
- Writes:
  - table `wp_cic_rev_events`: its `zoom`, through the `zoom_changed` Session Change, only when the link differs from the saved one
  - table `wp_cic_rev_sessions`: each upcoming booked Zoom session's `seq` goes up by one, through the Session Change, when there is a new link
- Sends:
  - email `Zoom link changed (to students and Reviewers)`: `rev_link_changed`, through the Session Change, to everyone with an upcoming booked Zoom review, with an updated invite; not when the link is cleared
- Assumes:
  - A link that is not `https` (after `esc_url_raw`) is dropped without saving or telling anyone; an empty one clears the link. `cic_rev_do_settings` refuses such a link with an error before calling, so only the test route reaches the silent drop.
  - The caller has checked permission. What `cic_rev_change` returns (a busy event, an error) is not passed back.

Known quirks:

- **bug, open** (`rev-zoom-set-drops-change-result`, found batch 1 (Reviews)): `cic_rev_zoom_set` drops what `cic_rev_change` returns, so when the Review Event is busy (or the change fails) the new Event Zoom Link is not saved and nobody is emailed, but `cic_rev_do_settings` still tells staff "Saved."

  `cic_rev_change` returns a `WP_Error` (`cic_rev_busy` 503, `cic_rev_save` 500 and others) and changes nothing. `cic_rev_zoom_set` returns `void`. `cic_rev_do_settings` calls it after saving the other settings and always returns `[ true, 'Saved.' ]`. (A link that is not `https` is also dropped without a word inside `cic_rev_zoom_set`, but `cic_rev_do_settings` refuses such a link with an error before it gets there, so only the test route reaches that case.)

  Evidence: careers-industry-core/inc/reviews/notify.php:828-841; careers-industry-core/inc/reviews/admin.php:225-231,275-277; careers-industry-core/inc/reviews/change.php:39-51.
