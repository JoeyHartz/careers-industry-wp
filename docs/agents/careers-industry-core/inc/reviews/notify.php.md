# careers-industry-core/inc/reviews/notify.php

The first part of notify.php. Each Portfolio reviews email's wording, the gaps it fills in, the gaps staff may not remove, and the example details for its preview, and which code sends it.

Page: `/codebase/careers-industry-core/inc/reviews/notify/emails/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/emails.mdx`)

Documented: 17. With facts: 0.

## `cic_rev_staff_alert`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/the-day-before/#fn-cic_rev_staff_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/the-day-before.mdx`)

Puts the staff alert for a Review Event in the email waiting list: what happened, and a link to the Review Event in the staff screens.

- Facts: none recorded yet.

## `cic_rev_remind`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/the-day-before/#fn-cic_rev_remind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/the-day-before.mdx`)

Runs the day-before emails, but only if no other run is already doing so.

- Facts: none recorded yet.

## `cic_rev_remind_run`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/the-day-before/#fn-cic_rev_remind_run` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/the-day-before.mdx`)

Sends what is due the day before: a reminder for each booked review starting soon, and a schedule to each Reviewer whose Review Event's booking has closed. Each goes out once.

- Facts: none recorded yet.

## `cic_rev_schedule_html`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_schedule_html`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/the-day-before/#fn-cic_rev_schedule_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/the-day-before.mdx`)

Writes one Reviewer's day as a table for an email: the time, the student, where, the student's note and a link to their portfolio. For a Reviewer who may not see the students yet, only the times and where, and their own link.

- Facts: none recorded yet.

## `cic_rev_hidden_block`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_hidden_block`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_hidden_block` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Makes the `{hidden}` paragraph of an email to a Reviewer: for one who may not see the student yet, a note with their own link; for everyone else, nothing.

- Facts: none recorded yet.

## `cic_rev_hides_students`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_hides_students` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Says whether a Reviewer may not be told who their students are yet: true for one without an account who hasn't agreed to the student information terms.

- Facts: none recorded yet.

## `cic_rev_first`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_first`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_first` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Takes a first name for a greeting from a full name: `Ada Student` becomes `Ada`, and an empty name becomes `there`, so the email says "Hi there".

- Facts: none recorded yet.

## `cic_rev_reviewer_email`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_reviewer_email`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_reviewer_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Finds the address to email a Reviewer at: the one on their sign-up, or else their account's.

- Facts: none recorded yet.

## `cic_rev_mail_ctx`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_mail_ctx` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Gathers everything the emails about one Review Session need: the session, the Review Event, the Reviewer with a working address, the student, the time and the place. It hands back nothing when any of them is gone.

- Facts: none recorded yet.

## `cic_rev_ical_args`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_ical_args`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_ical_args` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Makes the settings that attach one calendar invite to an email.

- Facts: none recorded yet.

## `cic_rev_ical_many`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_ical_many`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_ical_many` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Makes the settings that attach several invites to one email, one for each Review Session, each keeping its own identity in the calendar.

- Facts: none recorded yet.

## `cic_rev_vars_student`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_student`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_vars_student` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Fills the gaps of the student's booking email: their first name, the Reviewer, the time, the place and the Review Event's page.

- Facts: none recorded yet.

## `cic_rev_vars_reviewer`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_vars_reviewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Fills the gaps of the Reviewer's booking email. A Reviewer who may see the student gets their name, note and portfolio link. One who may not gets "A student" and their own link instead.

- Facts: none recorded yet.

## `cic_rev_mail_portfolio`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_portfolio`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say/#fn-cic_rev_mail_portfolio` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/what-the-emails-say.mdx`)

Picks where a Reviewer's email sends them to see a student's portfolio: the link the student shared, or else the Reviewer's own page for the Review Event, where an uploaded PDF opens.

- Facts: none recorded yet.

## `cic_rev_where`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_where`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/where-and-invites/#fn-cic_rev_where` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/where-and-invites.mdx`)

Writes one line saying where a Review Session happens: the place and the table, or the Event Zoom Link and the Reviewer Room.

- Facts: none recorded yet.

## `cic_rev_ics`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/where-and-invites/#fn-cic_rev_ics` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/where-and-invites.mdx`)

Writes the calendar invite for one Review Session: a booking or an update that puts it in a calendar, or a cancellation that takes it out.

- Facts: none recorded yet.

## `cic_rev_zoom_set`

- Id: `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`
- Page: `/codebase/careers-industry-core/inc/reviews/notify/zoom-and-waitlist/#fn-cic_rev_zoom_set` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/notify/zoom-and-waitlist.mdx`)

Saves a Review Event's Event Zoom Link. When it is a new link, everyone with a Zoom review still to come is emailed it, with an updated invite. Clearing the link tells nobody.

- Facts: none recorded yet.
