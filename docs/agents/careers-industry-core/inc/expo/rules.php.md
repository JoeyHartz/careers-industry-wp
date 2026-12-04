# careers-industry-core/inc/expo/rules.php

The last part of rules.php. When check-in is open, when the day-before email, the Expo Survey and its reminder are due, who the survey is for and what it asks, how ratings are summed up, who gets a Return Invitation, and the early window for invited organizations.

Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Documented: 43. With facts: 43.

## `cic_expo_local_at`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_local_at`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_local_at` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

A local clock time on a day near a given time: for example, 09:00 on the day after the Expo ends.

- Runs when:
  - test `dev/checks.php`: lifted, and tested through the deadline rules
- Called by:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_checkin_open`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_day_before_due`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_day_before_reset`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_due`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_status`
- Assumes:
  - PURE. Midnight in `$tz` on the date of `$ts`, moved by `$days` calendar days, then set to `$hour`:00.

## `cic_expo_checkin_open`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_checkin_open`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_checkin_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Says whether staff may check people in: from midnight, local time, on the Expo's date, until the Expo Survey is sent.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_local_at`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_ok`
- Assumes:
  - PURE. Open from midnight in `$tz` on the start date; `$survey_sent` 0 means the survey hasn't gone out, else check-in closes at that time.

## `cic_expo_day_before_due`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_day_before_due`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_day_before_due` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Says whether the day-before email is due: from 09:00, local time, on the day before the Expo, until it starts.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_local_at`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
- Assumes:
  - PURE. From 09:00 in `$tz` the calendar day before the start, until the start. Whether it was already sent is the caller's to check (`settings.day_before_sent`).

## `cic_expo_day_before_reset`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_day_before_reset`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_day_before_reset` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Says whether moving the Expo means its day-before email should go out again: the new date is a later calendar day, and still to come.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_local_at`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
- Assumes:
  - PURE. True when the new start is still to come and on a later local date than the old one; the caller then clears `settings.day_before_sent`.

## `cic_expo_survey_due`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_survey_due`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_survey_due` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Says whether the Expo Survey is due: from 09:00, local time, the day after the Expo ends, for 7 days.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_local_at`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Assumes:
  - PURE. From 09:00 in `$tz` the day after the end, for 7 days (`7 * 86400` seconds). Whether it was already sent is the caller's to check.

## `cic_expo_survey_remind_due`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_survey_remind_due`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_survey_remind_due` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Says whether the survey's reminder is due: 3 days after the survey was sent, and only while it still takes answers.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_open`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`
- Assumes:
  - PURE. `$sent` 0 means not sent. Due from 3 days after sending, only while `cic_expo_survey_open` says the survey takes answers.

## `cic_expo_survey_open`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_survey_open`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_survey_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Says whether the survey still takes answers: for 30 days after it was sent.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_remind_due`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`
- Assumes:
  - PURE. Open from sending until 30 days (`30 * 86400` seconds) after; `$sent` 0 is never open.

## `cic_expo_survey_groups`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_survey_groups`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_survey_groups` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Works out which survey groups one person is in: their kind if they attended and checked in, `exhibitor` if they are a Representative of a table that arrived, and `presenter` on top of one of those.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Assumes:
  - PURE but for the constant `CIC_EXPO_SURVEY_GROUPS`, whose order the answer keeps.
  - `$p` has `attendee_kind` ('' when not attending), `checked_in`, `rep`, `arrived` and `presenter`. A presenter counts only on top of another group; no group means no survey.

## `cic_expo_survey_clean`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_survey_clean`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_survey_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Checks and cleans the Expo Survey's questions from the staff editor: up to 40, each with wording, at least one group, and, for a choice, 2 to 10 choices.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows_check`
- Assumes:
  - Not quite pure: a question with a bad, repeated or reserved ID gets a random one from `random_bytes`. It also uses WordPress's `sanitize_text_field` and the constants `CIC_EXPO_SURVEY_GROUPS` and `CIC_EXPO_SURVEY_TYPES`.
  - Questions of an unknown type are dropped; at most 40 are kept. A question with a problem is kept and the problem listed, so the editor can show it again; long wording or choices are reported, never cut.
  - The ID `item` is kept for a Program Item's rating and never given to a question.

## `cic_expo_survey_for`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_survey_for`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_survey_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Picks the questions one person sees: those meant for any of their groups, in order, each once.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_questions`
- Assumes:
  - PURE. A question is kept when its `groups` meet any of `$groups`; the questions' order is kept and each is listed once.

## `cic_expo_rating_summary`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_rating_summary`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_rating_summary` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Counts the ratings from 1 to 5 and averages them, to one decimal place, but only when there are enough of them.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_summary`
- Assumes:
  - PURE. Only a single digit 1 to 5 counts. The average, to one decimal, is `null` below `$min` ratings (never below 1); presenters' callers pass 3, staff's results 1.

## `cic_expo_return_group`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_return_group`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_return_group` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Works out which Return Invitation one person gets: `exhibitor`, `student`, `faculty`, `alumni`, or none.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
- Assumes:
  - PURE. `$f` has `kind`, `status`, `opted_out`, `member`, `attendee_kind` and `already`. Never for an account not approved, opted out, already taking part, or staff (`admin`).
  - A member of a Partner Organization is `exhibitor`; someone who attended is invited by their account's kind now, if that is student, faculty or alumni.

## `cic_expo_early_blocks`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_early_blocks`
- Page: `/codebase/careers-industry-core/inc/expo/rules/after-the-expo/#fn-cic_expo_early_blocks` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/after-the-expo.mdx`)

Says whether the early window keeps an organization from registering a table: while it is on, only invited organizations may register.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_early_on`
- Assumes:
  - PURE. `$from` 0 means there is no early window; inside `$from` ≤ now < `$to` an organization not invited is blocked. The caller asks first with `$invited` false, and looks the organization up only when the window is on.

## `cic_expo_attend_kind`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_attend_kind`
- Page: `/codebase/careers-industry-core/inc/expo/rules/attending/#fn-cic_expo_attend_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/attending.mdx`)

Says whether a person's account may sign up to attend: an empty string when it may, or `signin`, `not_attendee` or `inactive`.

- Runs when:
  - rest `GET /ci/v1/expo/me`: from the route callback, whose answer it hands to `cic_expo_attend_why`
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
- Assumes:
  - PURE. `''` for an approved student, faculty member or alum; `signin`, `not_attendee` or `inactive` otherwise. A pending account's kind is the one it asked for, from `cic_expo_kind`.

## `cic_expo_signup_close_default`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_signup_close_default`
- Page: `/codebase/careers-industry-core/inc/expo/rules/attending/#fn-cic_expo_signup_close_default` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/attending.mdx`)

Works out when sign-up to attend closes if staff don't choose a date: 11:59 pm on the day before the Expo starts.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_deadline_pick`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
- Assumes:
  - PURE. 23:59 in `$tz` on the calendar day before the start date; callers pass `cic_ev_tz()`.

## `cic_expo_students_over`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_students_over`
- Page: `/codebase/careers-industry-core/inc/expo/rules/attending/#fn-cic_expo_students_over` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/attending.mdx`)

Says whether the list of attending students is no longer shown to anyone but staff: once the Expo is cancelled, or 30 days after it ends.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`
- Assumes:
  - PURE. True once the Expo is cancelled or 30 days (`30 * DAY_IN_SECONDS`) after it ends.

## `cic_expo_rep_link_live`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_rep_link_live`
- Page: `/codebase/careers-industry-core/inc/expo/rules/attending/#fn-cic_expo_rep_link_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/attending.mdx`)

Says whether a Representative's own link still works: until 7 days after the Expo ends, and never once it is cancelled.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`
- Assumes:
  - PURE. A Representative's link works until 7 days (`7 * DAY_IN_SECONDS`) after the Expo ends, and never once it is cancelled.

## `cic_expo_attend_next`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_attend_next`
- Page: `/codebase/careers-industry-core/inc/expo/rules/attending/#fn-cic_expo_attend_next` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/attending.mdx`)

The status table of an Expo Attendee: signing up leads to `attending`, cancelling to `cancelled`, and any other move is `null` (PHP's word for "nothing"), not allowed.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
- Assumes:
  - PURE. `attend` from no row (`null`) or `cancelled` gives `attending`; `cancel` from `attending` gives `cancelled`; anything else is `null`.

## `cic_expo_attend_why`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_attend_why`
- Page: `/codebase/careers-industry-core/inc/expo/rules/attending/#fn-cic_expo_attend_why` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/attending.mdx`)

Says what the Expo page should tell a person about signing up: nothing when they may sign up or already have, or why not, in the same order the sign-up itself checks.

- Runs when:
  - rest `GET /ci/v1/expo/me`: from the route callback, as `attend` in its answer
  - test `dev/checks.php`: lifted and run by the checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `''` when already attending; else the kind code from `cic_expo_attend_kind`, then `over` when the Expo isn't open, then `closed` after `$close`.
  - It answers in the same order `cic_expo_attend` checks, so the page and the sign-up agree.

## `cic_expo_attend_message`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_attend_message`
- Page: `/codebase/careers-industry-core/inc/expo/rules/attending/#fn-cic_expo_attend_message` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/attending.mdx`)

Turns a refusal code about signing up or cancelling into the sentence a person reads, like "Sign-up has closed. Contact us and we’ll add you."

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
- Assumes:
  - PURE. One sentence for each code without its `cic_expo_` prefix; an unknown code gets "That didn’t work. Please try again."
  - The theme's expo-live.js has its own copy of "This Expo is over", without the full stop.

## `cic_expo_show_match`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_show_match`
- Page: `/codebase/careers-industry-core/inc/expo/rules/attending/#fn-cic_expo_show_match` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/attending.mdx`)

The "Show to" rule of the Expo page: whether a Group block meant for one audience, like students or partners, is shown to this visitor.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks, as the reference for site.js `ciShowMatch`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `$viewer` has `signed_in`, `kind`, `approved`, `alum_employer`, `exhibitor`, `attending` and `presenter`. Staff (`admin`) see every group; a pending account matches only `''`.
  - No plugin or theme code calls it: it is the PHP copy of `ciShowMatch` in the theme's site.js, which does the showing, and `dev/checks.php` compares the two.

Known quirks:

- **dead-code, open** (`expo-show-match-only-reference`, found batch 2 (Expo)): No plugin or theme code calls `cic_expo_show_match`; it exists only as the PHP reference for site.js `ciShowMatch`, tested by dev/checks.php.

  Evidence: careers-industry-core/inc/expo/rules.php:364-375 docblock describes it as the rule for a Group block's Show to; grep finds no caller outside dev/checks.php (lines 792-856, which also run ciShowMatch with node and compare); careers-industry/assets/js/site.js:1330-1332 ciShowMatch does the showing.

## `cic_expo_pitch_next`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_next`
- Page: `/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations/#fn-cic_expo_pitch_next` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations.mdx`)

The status table of a Program Pitch: given its status, an action, and whether staff are acting, it says the new status, or `null` when the move isn't allowed.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
- Assumes:
  - PURE. Staff: from `submitted` or `changes`, `approve` → approved, `decline` → declined, `changes` → changes (not from `changes`). Owner: `resubmit` from `changes` → submitted; `withdraw` from `submitted` or `changes` → declined. Anything else is `null`: approved and declined are final.

## `cic_expo_invite_next`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_invite_next`
- Page: `/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations/#fn-cic_expo_invite_next` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations.mdx`)

The status table of an invitation to be a Panelist: an invitation can be accepted once, and declined while it is invited or accepted.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
- Assumes:
  - PURE. `accept` from `invited` → accepted; `decline` from `invited` or `accepted` → declined; anything else, a second answer included, is `null`.

## `cic_expo_entry_visible`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_entry_visible`
- Page: `/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations/#fn-cic_expo_entry_visible` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations.mdx`)

Says whether a viewer may see a Schedule Entry: staff see every entry; anyone else must be taking part in the Expo and in the entry's audience.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
- Assumes:
  - PURE. Staff see every entry; anyone not `taking_part` sees none; otherwise `everyone`, or the matching flag for `exhibitors`, `presenters` and `reviewers`. A missing audience counts as `everyone`; `staff` and anything else are hidden from non-staff.

## `cic_expo_shift_ts`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_shift_ts`
- Page: `/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations/#fn-cic_expo_shift_ts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations.mdx`)

Moves one time with the Expo's start: by the same number of calendar days, keeping its local time of day, even across a change to or from daylight saving time.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`
- Assumes:
  - PURE. The days are counted between the two start dates at noon in `$tz`, rounded, so a change of clocks in between doesn't shift the result; the time keeps its local time of day.

## `cic_expo_pitch_close_default`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_close_default`
- Page: `/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations/#fn-cic_expo_pitch_close_default` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations.mdx`)

The default close of Program Pitches: 23:59, local time, 30 days before the day the Expo starts.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_deadline_pick`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
- Assumes:
  - PURE. 23:59 in `$tz`, 30 calendar days before the start date; callers pass `cic_ev_tz()`.

## `cic_expo_pitch_clean`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_clean`
- Page: `/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations/#fn-cic_expo_pitch_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/pitches-and-invitations.mdx`)

Checks and cleans the pitch form: the format, title, description, audience, length, up to four co-presenters, and what the pitcher needs.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
- Assumes:
  - PURE but for WordPress's `wp_strip_all_tags` and `is_email`.
  - Format `workshop` or `talk`; title 1 to 190 characters on one line; description 1 to 2000; audience up to 190; length 30, 45, 60 or 90 given as a whole number or digits; up to 4 co-presenters, each with a name and a valid email of up to 190; needs up to 1000. Control characters are removed; a co-presenter repeated in other capitals is dropped.
  - Co-presenters' emails are kept as typed; `cic_expo_person_add` lowercases them when an approval stores them.

## `cic_expo_overlaps`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_overlaps`
- Page: `/codebase/careers-industry-core/inc/expo/rules/schedule-and-places/#fn-cic_expo_overlaps` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/schedule-and-places.mdx`)

Says whether two stretches of time overlap. Two that only touch, one ending as the other starts, don't.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_held_clash`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_clashes`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_my_notes`
- Assumes:
  - PURE. Half-open ranges: two that only touch at an end don't overlap; a range of 0 to 0 never overlaps another.

## `cic_expo_clashes`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_clashes`
- Page: `/codebase/careers-industry-core/inc/expo/rules/schedule-and-places/#fn-cic_expo_clashes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/schedule-and-places.mdx`)

Finds the clashes in an Expo Schedule: two entries in one Space at once, one person in two entries at once, and a Workshop whose capacity is more than its Space holds.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_overlaps`
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`
- Assumes:
  - PURE. `$entries` have `id`, `start_ts`, `end_ts`, `space_id`, `capacity` (a Workshop's, else 0) and `space_capacity`; `$people_by_entry` maps an entry ID to its people as keys like `u:12` or `e:` and an email.
  - Each clash is listed once, in ID order: `capacity` (b 0), `space` (Space 0 never clashes) and `person` (with `who`). The caller, `cic_expo_schedule_clashes`, turns them into sentences.

## `cic_expo_place_decide`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_place_decide`
- Page: `/codebase/careers-industry-core/inc/expo/rules/schedule-and-places/#fn-cic_expo_place_decide` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/schedule-and-places.mdx`)

Says what choosing a Workshop gives: a plain choice when it holds no places, a Workshop Place when one is free and nobody is waiting, or a spot on its waitlist.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
- Assumes:
  - PURE. Capacity 0 gives `chosen`; a place only when one is free and nobody is waiting, else `waitlist`. The caller passes capacity 0 for anything but a Workshop with a capacity, and promotes the waitlist after.

## `cic_expo_promote_next`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_promote_next`
- Page: `/codebase/careers-industry-core/inc/expo/rules/schedule-and-places/#fn-cic_expo_promote_next` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/schedule-and-places.mdx`)

Picks who on a Workshop's waitlist goes next: the one who joined first, and of two who joined at the same moment, the lower ID.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
- Assumes:
  - PURE. The earliest `created` wins, then the lower `id`; `created` is compared as text, which orders MySQL's `Y-m-d H:i:s` times correctly. 0 when there is no row.
  - It must keep the same order as `cic_expo_wait_position`.

## `cic_expo_person_email`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
- Page: `/codebase/careers-industry-core/inc/expo/rules/schedule-and-places/#fn-cic_expo_person_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/schedule-and-places.mdx`)

Writes an email the one way the Program stores it: no spaces around it, all lowercase, and at most 190 characters.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`
  - `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Assumes:
  - PURE. Trimmed, lowercased with `mb_strtolower` (accented letters too) and cut to 190 characters, the length of `wp_cic_expo_people.email`.
  - Both sides of every match by email use it, so the stored and the looked-up forms are the same.

## `cic_expo_capacity_note`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_capacity_note`
- Page: `/codebase/careers-industry-core/inc/expo/rules/schedule-and-places/#fn-cic_expo_capacity_note` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/schedule-and-places.mdx`)

Writes what staff are told after saving a Workshop whose capacity is now below the places already held, or nothing.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
- Assumes:
  - PURE. Nothing when the capacity is 0 or the places held fit; otherwise the one sentence, which says nobody is bumped. Nothing here bumps anyone.

## `cic_expo_wait_position`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_wait_position`
- Page: `/codebase/careers-industry-core/inc/expo/rules/schedule-and-places/#fn-cic_expo_wait_position` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/schedule-and-places.mdx`)

Says where one row stands on a Workshop's waitlist: 1 for the first in line, 0 when it isn't on the list.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Assumes:
  - PURE. 1 plus the rows ahead (earlier `created`, then lower `id`), the order of `cic_expo_promote_next`; 0 when the ID isn't on the list.

## `cic_expo_my_notes`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_my_notes`
- Page: `/codebase/careers-industry-core/inc/expo/rules/schedule-and-places/#fn-cic_expo_my_notes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/schedule-and-places.mdx`)

Writes the notes on one person's My Expo: two of their own things at the same time, or anything at the same time as their portfolio review.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_overlaps`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
- Assumes:
  - PURE. Only entries whose `mine` is `chosen`, `place`, `waitlist`, `presenting`, `reviewing` or `review_session`, with both `start` and `end`, count; `fixed` and `table` (the career fair) never make a note.
  - A pair with the person's Review Session is `review_overlap`, the other entry first; any other pair is `overlaps`. Each pair is listed once.

## `cic_expo_pick_current`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_pick_current`
- Page: `/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables/#fn-cic_expo_pick_current` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables.mdx`)

Picks the one Expo the site's pages show now, out of every Expo staff have made.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front`
- Assumes:
  - PURE. `$expos` are rows with `status`, `start_ts`, `end_ts` and decoded `settings`, as `cic_expo_row` shapes them; `$now` is the time now, passed in.
  - The order of choice: the soonest Published Expo not over, else the soonest cancelled one not over, else the latest past (or ended Published) one, else the latest cancelled one. Drafts never count, and a cancelled Expo counts only when `settings.cancelled_from` is `published`.

## `cic_expo_front_ttl`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_front_ttl`
- Page: `/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables/#fn-cic_expo_front_ttl` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables.mdx`)

Works out how many seconds the saved copy of the Expo's public data may be kept: 10 minutes at most, and never past the moment an Expo ends.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front`
- Assumes:
  - PURE. `$expos` are rows with `end_ts`; the answer is at most 600 seconds (`10 * MINUTE_IN_SECONDS`), and never past the second after the next Expo end still to come.
  - Every change the public data shows is expected to clear the cache sooner, through `cic_expo_front_bust`.

## `cic_expo_reg_close_default`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_reg_close_default`
- Page: `/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables/#fn-cic_expo_reg_close_default` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables.mdx`)

Works out when Table Registration closes if staff don't choose a date: 11:59 pm, 21 days before the day the Expo starts.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_deadline_pick`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_close_ts`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
- Assumes:
  - PURE. 23:59 in `$tz`, 21 calendar days before the start date; callers pass `cic_ev_tz()` (America/Chicago).

## `cic_expo_pkg_left`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_pkg_left`
- Page: `/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables/#fn-cic_expo_pkg_left` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables.mdx`)

Says how many places a Sponsorship Package has left, or `null` when it has no limit.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
- Assumes:
  - PURE. `qty` 0 means no limit, answered as `null`; otherwise never below 0, even when more places are taken than `qty`.

## `cic_expo_reg_next`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_reg_next`
- Page: `/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables/#fn-cic_expo_reg_next` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables.mdx`)

The status table of a Table Registration: given its status, an action and who acts, it says which status comes next, or `null` when that move isn't allowed.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
- Assumes:
  - PURE. The Table Registration status table: pending → confirmed or declined (staff) or withdrawn (partner); confirmed → withdraw_req (partner); withdraw_req → withdrawn or confirmed (staff); declined or withdrawn → pending (staff, reopen). Anything else is `null`.

## `cic_expo_counts_toward_limit`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_counts_toward_limit`
- Page: `/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables/#fn-cic_expo_counts_toward_limit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables.mdx`)

Says whether a Table Registration in a given status holds a place in its package.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_taken`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
- Assumes:
  - PURE. `pending`, `confirmed` and `withdraw_req` hold a place in their package; `declined` and `withdrawn` don't.

## `cic_expo_reg_clean`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_reg_clean`
- Page: `/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables/#fn-cic_expo_reg_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables.mdx`)

Checks and cleans a Table Registration form: the package, what the organization is looking for, its disciplines, its website and its Representatives.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Assumes:
  - PURE but for WordPress's text functions (`wp_strip_all_tags`, `esc_url_raw`, `wp_parse_url`, `is_email`) and the constant `CIC_MAJORS`, the disciplines a registration may name.
  - `$pkgs` are the Expo's packages by ID (with `qty` and `active`), `$taken` the places taken by package ID (`cic_expo_taken`), and `$was` the stored registration being changed, or `null`.
  - Only a pending registration may change its package; a package unchanged may be inactive now. Between 1 and 6 Representatives, each with a name of up to 190 characters and an email `is_email` accepts; a repeated email is dropped. The email's length isn't capped here, though the Representatives' column holds 190.

Known quirks:

- **bug, open** (`expo-rep-email-not-capped`, found batch 2 (Expo)): A Representative's email is not capped at 190 characters, but the reps table's email column is varchar(190).

  An email over 190 characters that `is_email` accepts passes the form. WordPress's `$wpdb->insert` refuses a value longer than its column (its field-length check), and `cic_expo_reps_save` doesn't look at the result, so the registration saves while that Representative is silently left out: no row, no link, no email.

  Evidence: careers-industry-core/inc/expo/rules.php:196 checks only mb_strlen( $name ) > 190 || ! is_email( $email ); schema.php:98 reps email varchar(190); registrations.php cic_expo_reps_save inserts it with $wpdb->insert and never checks the result. The pitch co-presenter check at rules.php:710 does cap the email at 190, and dev/checks.php tests that ('pitch clean: a long co-presenter email is refused').

## `cic_expo_can_register`

- Id: `careers-industry-core/inc/expo/rules.php#cic_expo_can_register`
- Page: `/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables/#fn-cic_expo_can_register` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rules/which-expo-and-tables.mdx`)

Says whether a person may register a table now: an empty string when they may, or a short code saying why not.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
- Assumes:
  - PURE. The codes come in this order: `signin`, `not_partner` (not an employer or community partner, nor an alum with employer status), `inactive` (not approved), `no_org`, `closed` (after `$close`); `''` when allowed.
  - `cic_expo_can` in registrations.php gathers the facts; `$close` is `cic_expo_close_ts`.
