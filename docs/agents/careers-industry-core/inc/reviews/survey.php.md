# careers-industry-core/inc/reviews/survey.php

The Session Survey of Portfolio reviews. Its questions and how staff edit them, sending it and its one reminder, the signed link and the answers it takes, the Review Notes, and the No-show counts.

After each Review Session, the student and the Reviewer each get a short questionnaire, the Session Survey. This file of the plugin holds all of it: the questions and the rules for editing them, the emails that send it, the private link each person answers through, and saving the answers.

Page: `/codebase/careers-industry-core/inc/reviews/survey/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Documented: 19. With facts: 19.

## `cic_rev_survey_defaults`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_defaults`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_defaults` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

The starting questions of the Session Survey, in order, used until staff save a change of their own.

- Runs when:
  - test `dev/checks.php`: lifted and run by the survey editor checks
- Called by:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`
- Assumes:
  - Seven questions; three are built in: `attend_student` and `attend_reviewer` (yes/no, required) and `notes` (long, the Reviewer's Review Notes). Each built-in question's `id` equals its `builtin`.

## `cic_rev_survey_questions`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_questions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

The questions in use now: the list staff saved, or the starting ones. The two attendance questions always come back required.

- Calls:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_defaults`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_for`
- Reads:
  - option `cic_rev_survey`: the saved list; the defaults when it is missing, empty or not a list
- Assumes:
  - The two attendance questions come back required whatever was saved, because the No-show counts depend on them.

## `cic_rev_survey_clean`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_clean`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Checks and cleans a list of questions staff sent from the editor. It keeps the built-in questions safe, gives new questions their own IDs, and lists anything staff must fix.

- Runs when:
  - test `dev/checks.php`: lifted and run by the survey editor checks
- Called by:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`
- Assumes:
  - `$old` is the list now in use, with `builtin` on every question: it decides which IDs are built in.
  - A built-in question keeps its `id`, `who`, `type` and `builtin` whatever is posted; only its wording, place and (for `notes`) required can change. One left out is put back at its old place, with an error.
  - A new question gets a random `q` + 6 hex ID when its posted ID is empty, repeated or a built-in one; `who` not student, reviewer or both becomes both; an unknown `type` drops the question with no error.
  - Returns `[ list, errors ]`; errors cover missing wording, a choice question without 2 to 10 choices, a deleted built-in, and more than 40 questions.

## `cic_rev_survey_from_post`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_from_post`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_from_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Turns the editor's sent rows into the list of questions `cic_rev_survey_clean` takes, in the order they were sent.

- Called by:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`
- Assumes:
  - `$rows` is the editor's posted `q[key][field]` array; anything not an array gives `[]`, and each row's `options` stays one text with a line per choice.

## `cic_rev_do_survey`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_do_survey` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Saves staff's edits to the Session Survey, or keeps them for the screen and says what to fix.

- Calls:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_clean`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_from_post`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_defaults`
- Called by:
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Reads:
  - option `cic_rev_survey`: the list now in use, through `cic_rev_survey_questions`
- Writes:
  - option `cic_rev_survey`: the clean list, not autoloaded; deleted instead when the list is exactly the defaults
  - transient `cic_rev_survey_draft_<user id>`: the cleaned rows for 10 minutes when there are errors, so the editor shows them again; nothing is saved then
- Sends:
  - response `[ ok, message ]`: `[ true, 'Saved. N questions.' ]` or `[ false, 'Not saved. ' + the errors ]`
- Assumes:
  - The caller (`cic_rev_admin_actions`) has checked the nonce and the capability.

## `cic_rev_builtin_id`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_builtin_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Finds the ID of a built-in question, which is the name its answers are saved under.

- Calls:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`
- Reads:
  - option `cic_rev_survey`: through `cic_rev_survey_questions`
- Assumes:
  - Returns the name itself when no question in use has that `builtin`.

## `cic_rev_survey_link`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Makes one person's survey link: the Review Event's page, with the session, the side and a signature added, like `…?survey=12&w=student&t=…`.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: a test-only route returns the student's survey link
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry-core/inc/helpers.php#cic_sign`
- Called by:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
- Reads:
  - table `wp_cic_rev_sessions`: through `cic_rev_session`
  - table `wp_cic_rev_events`: through `cic_rev_event`; `/events/portfolio-reviews/` when the event is gone
- Assumes:
  - The link carries `survey`, `w` and `t` = an HMAC of `rev-survey|<sid>|<who>`; it never expires.

## `cic_rev_survey_done`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_done` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Says whether one side of a Review Session has already sent its answers.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Reads:
  - table `wp_cic_rev_answers`: whether any row exists for the session and side

## `cic_rev_survey_mail`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Puts the survey email, or its reminder, to one side of a Review Session in the email waiting list.

- Runs when:
  - test `dev/checks.php`: its source is read by an S4 check
- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_first`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hidden_block`
  - `careers-industry-core/inc/emails.php#cic_email_block`
- Called by:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Writes:
  - table `wp_cic_mailq`: the queued email, through `cic_email_queue`
- Sends:
  - email `Session Survey (to the student and the Reviewer)`: `rev_survey`, or `rev_survey_reminder` (Session Survey reminder), whichever `$id` names; queued only when the address is an email
- Assumes:
  - `$c` is from `cic_rev_mail_ctx`, so the Reviewer's `email` is already a working address or `''`.
  - To a Reviewer who may not see the student (S4), `other` is `a student` and `hidden` is their link block.

## `cic_rev_survey_tick`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_tick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Sends what is due each hour: the survey to both people an hour after a booked review ends, and a day later one reminder to whoever hasn't answered. Each goes out once.

- Runs when:
  - cron `cic_rev_hourly`: a closure added in this file calls it with `time()`
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_session_end`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_sessions`: up to 500 booked sessions with `survey = 0` whose Slot started at least 65 minutes ago, by ID; then up to 500 booked with `survey = 1` and `updated` a day or more ago
  - table `wp_cic_rev_events`: each session's event, through `cic_rev_event`
  - table `wp_cic_rev_answers`: whether each side has answered, through `cic_rev_survey_done`
- Writes:
  - table `wp_cic_rev_sessions`: `survey` 0 to 1 (an hour after the Slot ends, event not cancelled) and later 1 to 2, each claimed in one `UPDATE` that also sets `updated`; only the run whose claim worked sends
  - table `wp_cic_mailq`: the queued emails, through `cic_rev_survey_mail`
- Sends:
  - email `Session Survey (to the student and the Reviewer)`: `rev_survey` to both sides
  - email `Session Survey reminder (to whoever hasn’t answered)`: `rev_survey_reminder`, once, to each side with no answers yet
- Assumes:
  - Does nothing when `cic_email_queue` is not loaded. It does not look at the `reminders` setting and takes no lock: the claims stop double sends.
  - A session not yet due, or at a cancelled or missing event, is skipped without being claimed and is looked at again next hour.

Known quirks:

- **question, open** (`rev-survey-tick-skipped-rows-block-limit`, found batch 1 (Reviews)): The first survey query takes at most 500 rows, lowest ID first, and rows skipped without a claim stay `survey = 0` forever. Example: a booked session at a cancelled event (the event cancel leaves past sessions `booked`). If more than 500 of these pile up, sessions that are due would never be surveyed.

  Rows at a cancelled or missing event are `continue`d before the claim, so they are read again every hour and keep their place at the front of `ORDER BY id LIMIT 500`. `event_cancelled` only cancels sessions still to come, so a session that ended less than an hour before the cancel stays `booked` with `survey = 0`. Rows whose real end is later than the 5-minute bound are only skipped for a while.

  Evidence: careers-industry-core/inc/reviews/survey.php:236-242; careers-industry-core/inc/reviews/change.php:638-652.

## `cic_rev_str`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_str`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_str` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Reads a value from a request as text. A list, sent where text was expected, counts as nothing.

- Runs when:
  - rest `GET, POST /ci/v1/reviews/survey/(?P<sid>\d+)`: the route's permission check and callback, for `w` and `t`
  - rest `GET, POST /ci/v1/expo/survey`: the `sig` parameter (expo/rest.php)
  - rest `GET, POST /ci/v1/expo/optout`: the `sig` parameter (expo/rest.php)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_rev_survey_ok`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Says whether a survey link is genuine: a booked Review Session, a real side, and the right signature for them.

- Runs when:
  - rest `GET, POST /ci/v1/reviews/survey/(?P<sid>\d+)`: the permission check: false gives 403 `cic_rev_forbidden`
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/helpers.php#cic_verify`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_sessions`: the session must exist and be `booked`
  - request `w`: passed in as `$who`: `student` or `reviewer`
  - request `t`: passed in as `$t`, the signature
- Assumes:
  - It does not check whether the survey was sent yet or whether the session's Slot has passed; the signature is the whole permission.

## `cic_rev_survey_for`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_for`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Picks the questions one side is asked, with `{other}` in their wording replaced by the other person's name.

- Calls:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`
- Called by:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Reads:
  - option `cic_rev_survey`: through `cic_rev_survey_questions`
- Assumes:
  - `{other}` in a label is replaced with `$other` as given; questions for `both` are asked of either side.

## `cic_rev_survey_value`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_value`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_value` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Cleans one answer to one question. It hands back the answer, or nothing when it is blank or not an answer that kind of question allows.

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
- Assumes:
  - `rating` takes 1 to 5, `yesno` yes or no, `choice` one of the options exactly; `short` is cleaned with `sanitize_text_field` and cut to 300 bytes with `substr` (which can split a multibyte character); anything else is a long answer, cleaned with `sanitize_textarea_field` and cut to 3000 characters. A list, or a blank, is null.
  - Used by both the Session Survey (`cic_rev_survey_save`) and the Expo Survey (`cic_expo_survey_save`).

Known quirks:

- **bug, open** (`rev-survey-short-answer-byte-cut`, found batch 1 (Reviews)): A `short` answer is cut with byte-based `substr( $v, 0, 300 )`, which can split a multibyte character; use `mb_substr` as the long-answer branch does.

  On the site's utf8mb4 tables, `$wpdb->insert` refuses a value with invalid UTF-8 (its charset check strips the broken bytes, sees the value changed and returns false). `cic_rev_survey_save` does not check its inserts, so that answer would be lost while the person is told their answers were sent. The Expo Survey uses the same function (`cic_expo_survey_save`), so its short answers are cut the same way.

  Evidence: careers-industry-core/inc/reviews/survey.php:318-320,390-401; careers-industry-core/inc/expo/survey.php:653.

## `cic_rev_survey_other`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_other`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_other` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

The name the questions use for the other person: the Reviewer's name for a student, and the student's name for a Reviewer, or `a student` for one who may not see it yet.

- Runs when:
  - test `dev/checks.php`: lifted and run by the S4 checks
- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hides_students`
- Called by:
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Assumes:
  - `$c` is from `cic_rev_mail_ctx`; any `$who` but `student` is treated as the Reviewer.

## `cic_rev_survey_view`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Gathers what the survey page shows: who is asking about whom, the Review Event and time, and the questions, or none once this side has answered.

- Runs when:
  - rest `GET, POST /ci/v1/reviews/survey/(?P<sid>\d+)`: what the route answers (after a POST's save too)
  - test `dev/checks.php`: its source is read by an S4 check
- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_other`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_for`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_answers`: through `cic_rev_survey_done`
  - option `cic_rev_survey`: through `cic_rev_survey_for`
- Sends:
  - response `{ done, who, other, event, when, questions }`: the route sends it with `ok: true` and `Cache-Control: no-store, private` (`cic_rev_private`); `questions` (id, type, label, options, required) is empty once this side has answered
- Assumes:
  - The route's permission check (`cic_rev_survey_ok`) has run. When the context is gone, `other`, `event` and `when` are empty but the questions are still listed.

## `cic_rev_survey_save`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Saves one side's answers: one row per question answered, with the question's wording and kind as they are now. Review Notes send the student an email.

- Runs when:
  - rest `POST /ci/v1/reviews/survey/(?P<sid>\d+)`: with `answers` from the JSON or form body (`[]` when it is not a list)
  - test `dev/checks.php`: its source is read by an S4 check
- Calls:
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_other`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_for`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_value`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_first`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `answers`: passed in as `$in`, keyed by question ID
  - table `wp_cic_rev_sessions`: the session, its event, Reviewer and student, through `cic_rev_mail_ctx`; 403 when any is gone
  - option `cic_rev_survey`: the questions this side is asked, through `cic_rev_survey_for`
  - table `wp_cic_rev_answers`: whether this side has answered, through `cic_rev_survey_done`, under the lock
- Writes:
  - other `rev_survey_<sid><who>`: a lock through `cic_lock`, waiting up to 5 seconds; let go in `finally`
  - table `wp_cic_rev_answers`: one row per answered question: session, side, `q_id` (cut to 24 characters), the wording and kind as they are now, the value, and the time in UTC
  - table `wp_cic_mailq`: through `cic_email_queue`, for the notes email
- Sends:
  - email `Review Notes ready (to the student)`: `rev_notes_ready`, queued, when the Reviewer answered the built-in `notes` question and the student's email is an email
  - response `true or WP_Error`: 403 `cic_rev_forbidden` (context gone), 409 `cic_rev_busy` (lock not got), 409 `cic_rev_survey_done`, 400 through `cic_bad` with a message for each required question left blank
- Assumes:
  - The route's permission check (`cic_rev_survey_ok`) has run; `$who` is `student` or `reviewer`.
  - The inserts are not in a transaction and their results are not checked.

Known quirks:

- **bug, open** (`rev-survey-busy-409-reads-as-answered`, found batch 2 (Expo)): A busy survey lock answers 409, the same status as "already answered", and the survey page treats every 409 as answered: it can show "You've already sent your answers" when nothing was saved.

  `cic_rev_survey_save` returns `cic_rev_busy` with status 409 when `cic_lock( 'rev_survey_' . $sid . $who, 5 )` fails, and `cic_rev_survey_done` with status 409 when the side has answered. The survey `submit` listener in `review-event.js` checks only `er.data.data.status === 409`, then sets `SS.data.done = true` and empties the questions, so the person sees the "already sent" message and has no form left. This happens when the same side's answers are sent twice at once (two tabs, or a double send) and the send holding the lock then ends without saving, for example refused for a missing required answer: the second send was told "already sent" although nothing is saved.

  Evidence: careers-industry-core/inc/reviews/survey.php:363-369; careers-industry/assets/js/sections/review-event.js:445-449.

## `cic_rev_notes_for`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_notes_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Finds the Review Notes Reviewers wrote for a list of Review Sessions, for the student's own account. Staff never see them.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`
- Called by:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Reads:
  - table `wp_cic_rev_answers`: the Reviewer's answers to the built-in `notes` question for the given sessions; the last one per session wins
  - option `cic_rev_survey`: the `notes` question's ID, through `cic_rev_builtin_id`
- Assumes:
  - The caller shows these only to the session's own student: it does not check who is asking (`cic_rev_student_sessions` skips it for staff acting as the student).

## `cic_rev_noshows`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_noshows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Counts No-shows from the attendance answers: one student No-show each time a Reviewer says the student didn't come, and one Reviewer No-show each time a student says the Reviewer didn't. It counts for one Review Event or for one person.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_person_where`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`
- Reads:
  - table `wp_cic_rev_answers`: `no` answers to the two attendance questions, joined to `wp_cic_rev_sessions` and `wp_cic_rev_reviewers`
  - option `cic_rev_survey`: the attendance questions' IDs, through `cic_rev_builtin_id`
  - other `user by email`: `get_user_by( 'email' )`, when the filter has an email and no user ID
- Assumes:
  - `$filter` has one of `event_id`, `user_id` or `email`; with `event_id` both counts are for that event, otherwise the student count is by account and the Reviewer count by `cic_rev_person_where`.
  - Each `no` answer counts once; it does not look at the session's status.
