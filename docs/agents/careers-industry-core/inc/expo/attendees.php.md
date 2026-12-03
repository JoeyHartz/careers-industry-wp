# careers-industry-core/inc/expo/attendees.php

Expo Attendees. Signing up to attend the Expo and cancelling, who attends and how many, and who may see the attending students.

An Expo Attendee is a student, faculty member or alum who signed up to attend an Expo. This file of the plugin keeps their sign-ups. It signs a person up, cancels a sign-up, lists who attends, counts them for staff, and decides who may see the attending students' cards.

Page: `/codebase/careers-industry-core/inc/expo/attendees/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Documented: 10. With facts: 10.

## `cic_expo_attendee_row`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_row`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_attendee_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Tidies one row read from the attendees table: its three ID numbers become real whole numbers.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
- Assumes:
  - PURE. The row has `id`, `expo_id` and `user_id`; every other column stays as the database gave it.

## `cic_expo_attendee`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_attendee` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Finds one person's sign-up row for one Expo, whatever its status, or nothing.

- Runs when:
  - rest `GET /ci/v1/expo/me`: for whether the signed-in person attends
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_row`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
- Reads:
  - table `wp_cic_expo_attendees`: the one row for this Expo and person, whatever its status

## `cic_expo_signup_close_ts`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_signup_close_ts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Works out when sign-up closes for an Expo: the date staff chose, or else 11:59 pm Chicago time on the day before the Expo.

- Runs when:
  - rest `GET /ci/v1/expo/me`: to say whether sign-up is still open
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_signup_close_default`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
- Assumes:
  - `settings.signup_close` is a timestamp staff set; 0 or missing means the default, 11:59 pm Chicago the day before the Expo starts.

## `cic_expo_attend`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_attend` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Signs a person up to attend an Expo, under the Expo's lock, then emails them the confirmation with a calendar file.

- Runs when:
  - rest `POST /ci/v1/expo/attend`: for the signed-in person and the current Expo, after the route's rate limit; answers 201 with the row
  - test `tests/e2e/mu-plugins/ci-e2e.php`: test-only routes sign people up as staff would
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_attend_message`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_attend_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_attend_next`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`
- Reads:
  - table `wp_cic_expo_expos`: the Expo under its lock: `status`, `end_ts`, `settings.signup_close`
  - table `wp_cic_expo_attendees`: the person's row under the lock, through `cic_expo_attendee`, before and after the write
  - user-meta `cic_prev_role, cic_req_role`: for a pending account's kind, through `cic_expo_kind`
  - user-meta `first_name`: for the email's greeting, through `cic_expo_attend_mail`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_attendees`: a new row, or a cancelled row set back to `attending`, with `kind`, `source` and `updated`
- Sends:
  - email `Expo Attendee signed up`: `expo_attend_confirmed`, sent at once after the lock with the Expo day's calendar file
  - response `the row with created true, or a WP_Error`: 403 `cic_expo_signin`, `cic_expo_inactive` or `cic_expo_not_attendee`; 409 `cic_expo_over`, `cic_expo_closed` or `cic_expo_already`; 503 `cic_expo_busy`; 500 `cic_expo_save`
- Assumes:
  - `source` `booking` and `$by_staff` skip only the sign-up deadline: the person must still be an approved student, faculty member or alum, and the Expo published and not over.

## `cic_expo_attend_cancel`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_attend_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Cancels a person's sign-up, then gives up their Workshop Places, cancels their reviews at the Expo, and emails them.

- Runs when:
  - rest `DELETE /ci/v1/expo/attend`: for the signed-in person and the current Expo, after the route's rate limit; the route adds `review_kept` to its answer
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_attend_message`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_attend_next`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_places`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_note`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the Expo under its lock: `status` and `end_ts`
  - table `wp_cic_expo_attendees`: the person's row, under the lock
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`; let go before the Workshop Places and reviews are dealt with
  - table `wp_cic_expo_attendees`: `status` `cancelled` and `updated`
  - table `wp_cic_expo_choices`: their Program Items taken off My Expo and Workshop Places passed on, through `cic_expo_release_places`
  - table `wp_cic_rev_sessions`: their booked Review Sessions still to come at the Expo's Review Event cancelled, through `cic_expo_review_cancel_for`
  - table `wp_cic_log`: `expo_review` for each review that stays booked, through `cic_expo_review_cancel_for`; `expo_places` when the Workshop Places stayed busy, through `cic_expo_release_places`
- Sends:
  - email `Expo Attendee sign-up cancelled`: `expo_attend_cancelled`, sent at once, with a `review_note` when a review stays booked
  - email `Expo sign-up cancelled with a review still booked (to staff)`: through `cic_expo_review_kept_alert`, only when a review stays booked
  - email `the `student_cancelled` Session Change's emails`: through `cic_expo_review_cancel_for` and `cic_rev_change`: each cancelled review's Reviewer is told
  - email `expo_place_promoted`: through `cic_expo_release_places`, to each person a released Workshop Place passes to
  - response `the row with review_kept, or a WP_Error`: `review_kept` is `{ when }` for the earliest review that stays booked, else null; 409 `cic_expo_over` or `cic_expo_not_attending`, 503 `cic_expo_busy`, 500 `cic_expo_save`

## `cic_expo_attendee_ids`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_ids`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_attendee_ids` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Lists the IDs of the people attending an Expo, in the order they signed up, all of them or one kind.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
- Reads:
  - table `wp_cic_expo_attendees`: `user_id` of the rows `attending`, of one `kind` or all, in id order

## `cic_expo_attend_counts`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_counts`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_attend_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Counts how many students, faculty and alumni attend an Expo. Only staff see these numbers.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: a test-only route reads the counts
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
- Reads:
  - table `wp_cic_expo_attendees`: a count of the rows `attending`, grouped by `kind`

## `cic_expo_students_viewer`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_students_viewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Decides whether a person may see the attending students' cards. It hands back `''` for yes, or a code that says why not.

- Runs when:
  - rest `GET /ci/v1/expo/me`: its code goes out as `students`
  - rest `GET /ci/v1/expo/attendees`: a code other than `''` is refused with 403 and `cic_expo_students_message`
  - test `dev/checks.php`: its source is read by an S19 check
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_students_over`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the Expo's `end_ts` and `status`, for anyone but staff
  - table `wp_cic_expo_attendees`: the viewer's own row
  - table `wp_cic_expo_regs`: whether the viewer's organization is a confirmed Exhibitor, through `cic_expo_is_exhibitor`
  - user-meta `cic_student_terms`: whether the viewer agreed to the student information terms, through `cic_dir_viewer`

Known quirks:

- **text-mismatch, open** (`expo-students-cancelled-says-30-days`, found batch 2 (Expo)): For a Cancelled Expo, anyone signed in who isn't staff gets `cic_expo_dir_over`. That code's message says students are shown until 30 days after the Expo, which is not why the list is hidden.

  On a cancelled Expo's page, every signed-in non-student who isn't staff (an Exhibitor's member, attending faculty or alumni, or anyone else, because this check comes before the who-may-look check) reads a sentence about the 30-day window, not about the cancellation.

  Evidence: cic_expo_students_viewer returns cic_expo_dir_over when cic_expo_students_over( end_ts, time(), status ) is true, which rules.php makes true for status 'cancelled'. This check runs before the Exhibitor and attending faculty/alum check. cic_expo_students_message gives 'Attending students are shown until 30 days after the Expo.' for that code. cic_expo_pick_current (rules.php) can make a cancelled Expo current (cancelled_from 'published'). In expo-live.js, attInner hides the box only for cic_expo_dir_not_yours and cic_expo_dir_signin, and otherwise prints ATT.err.message.

## `cic_expo_students_message`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_students_message`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_students_message` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Gives the sentence a person reads for each code `cic_expo_students_viewer` can hand back.

- Runs when:
  - rest `GET /ci/v1/expo/attendees`: the route sends its sentence with the 403 when `cic_expo_students_viewer` says no
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. An unknown code gives `''`.

## `cic_expo_students`

- Id: `careers-industry-core/inc/expo/attendees.php#cic_expo_students`
- Page: `/codebase/careers-industry-core/inc/expo/attendees/#fn-cic_expo_students` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/attendees.mdx`)

Makes the cards of the attending students who share something, sorted by name. Students who share nothing are left out without a trace.

- Runs when:
  - rest `GET /ci/v1/expo/attendees`: once `cic_expo_students_viewer` said yes; sent as `students`, not cached
- Calls:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_ids`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_shares`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_card`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_share`: what each attending student shares, through `cic_student_shares`
- Assumes:
  - The caller has checked the viewer may see students (`cic_expo_students_viewer`).
