# careers-industry-core/inc/expo/day.php

The Expo's own day. Who is taking part, cancelling an Expo, check-in and tables that arrived, the report and its CSV, and the day-before email.

This file is about the Expo as a day that happens. It answers five questions:

Page: `/codebase/careers-industry-core/inc/expo/day/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Documented: 16. With facts: 16.

## `cic_expo_people_blank`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_people_blank`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_people_blank` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Makes one empty row for the list of people taking part: the email address, and every other part set to "nothing known yet".

- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
- Assumes:
  - PURE. Every row of `cic_expo_people()` has these 14 keys.

## `cic_expo_people`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_people`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Makes the list of everyone taking part in an Expo, one row per email address, saying in what ways each person takes part.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people_blank`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_cancel`
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, through `cic_expo_get`
  - table `wp_cic_expo_attendees`: rows with status `attending`: id, user_id, kind, checked_in
  - table `wp_cic_expo_regs`: every registration of the Expo: id, org_id, status, arrived
  - table `wp_cic_expo_reps`: the Representatives of each confirmed registration, through `cic_expo_reps`
  - table `wp_cic_expo_people`: presenters, and accepted Panelists and moderators, of the Expo's published items (joined with `wp_cic_expo_items`)
  - table `wp_cic_expo_items`: only items with status `published`, in the join
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review`
  - table `wp_cic_rev_reviewers`: its Reviewers with status `approved`: user_id, email, name
  - other `users`: each account's `user_email`, `display_name` and `manage_options`; the organization's accounts through `cic_org_members` (up to 500)
  - user-meta `first_name`
  - user-meta `cic_org`: through `cic_user_org` and `cic_org_members`
- Assumes:
  - Keyed by the lowercased address: an account's own address when the row has one, else the address on the row. Rows without a working address are left out.
  - Members are the accounts of an organization whose registration is `pending`, `confirmed` or `withdraw_req` that still belong to it and for whom `cic_expo_can` gives `''` or `closed`.
  - A Representative's account is used only when its address is the one on the Representative's row; otherwise they are a row of their own at that address.
  - Later facts are merged over earlier ones (`array_merge`), so a person on two registrations keeps the last `rep_id`.

## `cic_expo_cancel_recipients`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_cancel_recipients`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_cancel_recipients` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Picks, from the list of people taking part, who hears that the Expo is cancelled: everyone but staff, and not someone who is only a Reviewer.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `cancel` check
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_cancel`
- Assumes:
  - PURE. Keeps rows that are not staff and are an Expo Attendee, a Member, a Representative or a presenter; a row that is only a Reviewer is left out.

## `cic_expo_cancel`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_cancel`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Cancels an Expo under its lock: it refuses one already cancelled or over, reads who to tell, and saves the Expo as cancelled with the time it happened.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_over`
  - `careers-industry-core/inc/expo/day.php#cic_expo_cancel_recipients`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, read inside the lock
  - table `wp_cic_expo_attendees`: and the other tables `cic_expo_people` reads
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (`cic_lock`, waiting up to 10 seconds)
  - table `wp_cic_expo_expos`: status `cancelled`, and `settings.cancelled_at` (now) and `settings.cancelled_from` (the old status), through `cic_expo_save`
  - transient `cic_expo_front`: deleted by `cic_expo_save`
- Assumes:
  - Refuses 404 `cic_expo_none`, 409 `cic_expo_cancelled`, 409 `cic_expo_over`; 503 `cic_expo_busy` from the lock. Returns `[ $before, $after, $recipients ]`.
  - It sends nothing: the caller does, after the lock.

## `cic_expo_do_cancel`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_do_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Does everything that staff's Cancel this Expo asks: cancels the Expo, makes its Review Event follow, emails everyone taking part, and says what happened.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: staff cancel the Expo; pressing Cancel again; a cancelled draft emails no one
- Calls:
  - `careers-industry-core/inc/expo/day.php#cic_expo_cancel`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review_follow`
- Writes:
  - table `wp_cic_expo_expos`: through `cic_expo_cancel`
  - table `wp_cic_rev_events`: the Review Event cancelled through `cic_rev_cancel_event` (the `event_cancelled` Session Change), inside `cic_expo_review_follow`
  - table `wp_cic_mailq`: one `expo_cancelled` per recipient, through `cic_expo_cancel_mail`
  - table `wp_cic_log`: `expo_cancelled`, through `cic_log`
  - transient `cic_ev_site`: deleted with `cic_ev_cal` and `cic_ev_old_miss`, through `cic_ev_site_bust`
- Sends:
  - email `Expo cancelled (to everyone taking part)`: `expo_cancelled`, queued, unless the Expo was a draft (`cancelled_from`)
  - email `event_cancelled`: the Review Event's own cancellation emails to its students and Reviewers, through `cic_expo_review_follow` (`cic_rev_cancel_event`)
  - response `[ ok, message ] for cic_flash`: `true`, `'warning'` (with `cic_expo_review_follow`'s sentence) or `false` with the error's message

## `cic_expo_checkin_ok`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_checkin_ok`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_checkin_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Says whether check-in is open for an Expo right now: only for a Published or Past Expo, from midnight in Chicago on its date until the Expo Survey is sent.

- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_checkin_open`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/day.php#cic_expo_arrived`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`
- Assumes:
  - Only `published` or `past`; open from 00:00 America/Chicago on the start's date until `settings.survey_sent` (0 = not sent). Uses `time()`.

## `cic_expo_checkin_closed`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_checkin_closed`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_checkin_closed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Makes the refusal for a check-in change while check-in isn't open.

- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_arrived`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin`
- Assumes:
  - PURE. `WP_Error( 'cic_expo_checkin_closed', CIC_EXPO_CHECKIN_CLOSED, [ 'status' => 409 ] )`.

## `cic_expo_checkin`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_checkin`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_checkin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Checks an Expo Attendee in, or undoes it, under the Expo's lock. Only a row that isn't already that way changes.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_ok`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_closed`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, inside the lock
- Writes:
  - other `expo_<id>`: the Expo's lock
  - table `wp_cic_expo_attendees`: `checked_in` set to now (UTC) only where it is NULL, or back to NULL only where it is set, on the `attending` row of this Expo and account
- Assumes:
  - Returns whether a row changed; false also for no attending row. The caller has checked staff's rights and nonce.

## `cic_expo_arrived`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_arrived`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_arrived` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Marks a confirmed Table Registration's table as arrived, or undoes it, under its Expo's lock, in the same window as check-in.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_ok`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_closed`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`
- Reads:
  - table `wp_cic_expo_regs`: the registration, for its Expo
  - table `wp_cic_expo_expos`: the Expo, inside the lock
- Writes:
  - other `expo_<id>`: the registration's Expo's lock
  - table `wp_cic_expo_regs`: `arrived` set to now (UTC) only where it is NULL, or back to NULL only where it is set, only while the registration is `confirmed`
- Assumes:
  - 404 `cic_expo_none` when the registration is missing; returns whether a row changed.

## `cic_expo_checkin_add`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_checkin_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Add and check in: someone who walks in without signing up is added as an Expo Attendee, emailed as if they had signed up, and checked in. Someone already attending is checked in.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: Add and check in: a walk-in is added and checked in
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_ok`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, for the check-in window (and again inside `cic_expo_checkin`'s lock)
  - other `users`: the account with that address, through `get_user_by( 'email' )`
  - table `wp_cic_expo_attendees`: the account's row for this Expo, through `cic_expo_attendee`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_checkin` (and the add's own write through `cic_expo_do_attend_add`)
  - table `wp_cic_expo_attendees`: a new or renewed `attending` row through `cic_expo_do_attend_add`, then `checked_in` through `cic_expo_checkin`
- Sends:
  - email `Expo Attendee signed up`: `expo_attend_confirmed`, through `cic_expo_do_attend_add`, only when it adds them
  - response `[ ok, message ] for cic_flash`
- Assumes:
  - The first check of the window is outside the lock; `cic_expo_checkin` checks it again inside it.

## `cic_expo_report`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_report`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_report` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Counts how the Expo went: Expo Attendees signed up and checked in by group, tables confirmed and arrived, interest in each Program Item, which tables didn't arrive, and Program Pitches by status.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the report: groups, interest against check-ins, tables that didn’t arrive
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_report`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`
- Reads:
  - table `wp_cic_expo_attendees`: `attending` rows counted by kind, with how many have `checked_in`; joined to the choices for check-ins
  - table `wp_cic_expo_choices`: choices with status `chosen` or `place`, counted per item
  - table `wp_cic_expo_regs`: `confirmed` registrations: org_id, arrived
  - table `wp_cic_expo_pitches`: every pitch's status and note
  - table `wp_cic_expo_items`: the published items, through `cic_expo_items`
  - post `ci_org`: names of organizations whose table didn't arrive, through `cic_expo_org_name`
- Assumes:
  - `chose` counts every `chosen` or `place` choice, even one whose chooser is no longer attending; `chose_checked_in` counts only attending, checked-in choosers.
  - A pitch `declined` with the note `CIC_EXPO_PITCH_WITHDRAWN` counts as `withdrawn`; statuses outside the five keys are not counted.

## `cic_expo_report_pitch_label`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_report_pitch_label`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_report_pitch_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Gives a pitch count's name as staff read it in the report: "Withdrawn", or the usual words for a pitch's status.

- Calls:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_status_label`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_report`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`
- Assumes:
  - PURE. `withdrawn` is `Withdrawn`; any other key goes to `cic_expo_pitch_status_label`.

## `cic_expo_report_csv`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_report_csv` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Sends the report as a CSV download, four columns wide, made safe for a spreadsheet.

- Runs when:
  - admin `admin_post_cic_expo_report_csv`: the anonymous function in this file, after `manage_options`, `check_admin_referer( 'cic_expo_report_csv' )` and the Expo in `expo`; it calls `exit` after
  - test `tests/e2e/specs/30-expo-after.spec.js`: the report CSV: four columns, and formulas are defused
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_group_label`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_pitch_label`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/helpers.php#cic_csv_safe`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the Expo, for the file name's date
  - request `expo`: read by the `admin_post` code (`absint( $_GET['expo'] )`), which passes it in
- Sends:
  - header `Cache-Control: no-cache, must-revalidate, max-age=0`: and the rest of `nocache_headers()`
  - header `Content-Type: text/csv; charset=utf-8`
  - header `Content-Disposition: attachment; filename="illinois-design-expo-report-<Y-m-d>.csv"`: the Expo's start date in America/Chicago
  - output `the CSV`: a UTF-8 BOM, then `Section,Label,Count,Checked in` and the Attendees, Tables, Interest, Not arrived and Pitches rows, every cell through `cic_csv_safe`
- Assumes:
  - The caller has checked `manage_options` and the nonce. Nothing is sent for a missing Expo.

## `cic_expo_rep_row`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_rep_row`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_rep_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Reads one Representative's row, with the token their own link needs.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
- Reads:
  - table `wp_cic_expo_reps`: one row by id: id, reg_id, user_id, name, email, token

## `cic_expo_day_before_for`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_day_before_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Works out what one person gets in the day-before email: which link is their day, whether they also get their Representative link, and the calendar file of their day. Some people get nothing.

- Calls:
  - `careers-industry-core/inc/expo/day.php#cic_expo_rep_row`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_link`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_day_ics`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
- Reads:
  - table `wp_cic_expo_reps`: the Representative's row and token, through `cic_expo_rep_row`
  - table `wp_cic_expo_regs`: their registration, through `cic_expo_reg_get`
  - table `wp_cic_expo_entries`: the Expo Schedule, for the person's day, through `cic_expo_day_ics` or `cic_expo_my_for`
  - table `wp_cic_expo_items`: the published Program Items, through the same
  - table `wp_cic_expo_choices`: the person's choices, through the same
  - table `wp_cic_expo_spaces`: Space names, through the same
  - option `ci_pages`: the My Expo and Expo pages, through `cic_expo_my_page_url` and `cic_expo_rep_link`
- Assumes:
  - An account that attends or presents gets `[ My Expo page, Representative link or '', their My Expo's calendar file ]`; a Representative who is nothing else gets `[ their link, '', their link's day ]`; anyone else, and a Representative with no link (no registration or no Expo page), gets null.

Known quirks:

- **text-mismatch, open** (`expo-day-before-recipients-promise-more`, found batch 2 (Expo)): The `expo_day_before` definition tells staff each presenter and accepted Panelist gets the email at 9:00. Presenters and Panelists with no account who aren't Representatives get nothing, and the email goes at the first hourly run after 9:00.

  The Settings › Email recipients line staff read promises more than the code sends. A presenter row with no `user_id` is never matched to an account by its address in `cic_expo_people`, so even someone whose account uses that address gets nothing unless they are also an Expo Attendee or a Representative.

  Evidence: careers-industry-core/inc/expo/notify.php:914 (the definition's `to`) against careers-industry-core/inc/expo/day.php:485-490 (null for anyone who is neither an account attending or presenting nor a Representative with a link). cic_expo_day_before_send runs only from cic_expo_hourly_tick (survey.php:970), a WordPress 'hourly' cron event (survey.php:992).

## `cic_expo_day_before_send`

- Id: `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
- Page: `/codebase/careers-industry-core/inc/expo/day/#fn-cic_expo_day_before_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/day.mdx`)

Sends the day-before email, once per Expo: it claims the job under the Expo's lock, then queues one "see you tomorrow" email for each person who gets one, with the calendar file of their day.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the day before: nothing at 8:59; two runs at 9:05 send one email each; a later tick sends nothing
- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_day_before_due`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_vars`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, again inside the claim's lock
  - table `wp_cic_expo_attendees`: and the other tables `cic_expo_people` reads
  - option `ci_pages`: the Expo page for `{expo_url}`, through `cic_expo_page_url`, and the links `cic_expo_day_before_for` reads
- Writes:
  - other `expo_<id>`: the Expo's lock, taken by `cic_expo_milestone_claim`
  - table `wp_cic_expo_expos`: `settings.day_before_sent` set to `$now`, in a transaction, by `cic_expo_milestone_claim`, before any email
  - transient `cic_expo_front`: deleted by the claim's `cic_expo_save` and `cic_expo_front_bust`
  - table `wp_cic_mailq`: one `expo_day_before` per person who gets one
  - table `wp_cic_log`: `expo_day_before` and the count
- Sends:
  - email `The day before the Expo (to everyone taking part)`: `expo_day_before`, queued, with that person's calendar file (`ical_method` PUBLISH)
- Assumes:
  - Returns 0 when the claim fails (another run claimed it, it is no longer due, or the Expo is not published or past).
  - Once claimed, nothing is retried: a run that stops halfway, or a queue insert that fails, leaves those people without the email. The return value of `cic_email_queue` is not looked at, so `$n` counts them anyway.

Known quirks:

- **bug, open** (`expo-day-before-claimed-before-queue`, found batch 2 (Expo)): The milestone is claimed before any email is queued and the return value of `cic_email_queue` is ignored, so a failed queue insert, or a run that stops partway, leaves people without the email for good while the log counts them as sent.

  `settings.day_before_sent` is committed before the loop, so the hourly job never retries anyone. The day-before send doesn't use the `$inside` path the survey uses, so the Q5 promise in the claim's comment doesn't hold for this milestone.

  Evidence: careers-industry-core/inc/expo/day.php:500-505 claims day_before_sent through cic_expo_milestone_claim with no $inside; day.php:525-526 calls cic_email_queue and increments $n without checking it. reps.php:123 checks the same call for false. cic_expo_milestone_claim's doc comment (survey.php:262-266) says the claim and the emails it queues are one transaction 'so a milestone is never claimed with its emails unqueued (Q5)', and cic_expo_survey_send passes its emails as $inside (survey.php:446).
