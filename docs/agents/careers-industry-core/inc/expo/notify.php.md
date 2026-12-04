# careers-industry-core/inc/expo/notify.php

The last part of notify.php. The "see you tomorrow" email, the Expo Survey and its reminder, and the Return Invitation, with the function that writes the two survey emails' definitions.

Page: `/codebase/careers-industry-core/inc/expo/notify/after-the-expo/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/after-the-expo.mdx`)

Documented: 24. With facts: 24.

## `cic_expo_survey_def`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_survey_def`
- Page: `/codebase/careers-industry-core/inc/expo/notify/after-the-expo/#fn-cic_expo_survey_def` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/after-the-expo.mdx`)

Writes an Expo Survey email's definition: who it goes to, its four gaps with their help and samples, and the one gap staff may not remove, the survey link.

- Runs when:
  - file-load `careers-industry-core/inc/expo/notify.php`: the top-level `cic_email_def` calls for `expo_survey` and `expo_survey_reminder`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `required` is `[ 'survey_url' ]`, which `cic_email_check` enforces on staff's edits.

## `cic_expo_attend_vars`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_attend_vars`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_attend_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Fills in the gaps of an email to an Expo Attendee: their first name, the Expo's name, its day and hours, where it is, and the Expo page.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`
- Assumes:
  - PURE but for `wp_date`. `expo_when` writes the start's date once and both times, so it takes the Expo to end on the day it starts.
  - `review_note` is always `''`; only `expo_attend_cancelled`'s sender passes one over it.

## `cic_expo_attend_def`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_attend_def`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_attend_def` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Writes most of the definition of an email to an Expo Attendee: its group, who it goes to, the help line for each shared gap, and the sample values for the preview.

- Runs when:
  - file-load `careers-industry-core/inc/expo/notify.php`: the top-level `cic_email_def` calls for `expo_attend_confirmed`, `expo_attend_cancelled` and `expo_attend_moved`
- Called by:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_panel_def`
- Assumes:
  - PURE. Its `to` is always "The student, faculty member or alum"; a caller that wants another puts its own `to` first with `+`.

## `cic_expo_ics`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_ics` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Writes the calendar file for the Expo's day, for one Expo Attendee: an invitation to add it, or, for a cancelled Expo, the file that takes it out of their calendar.

- Calls:
  - `careers-industry-core/inc/emails.php#cic_notify_to`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/advising.php#cic_ics_escape`
  - `careers-industry-core/inc/advising.php#cic_ics_param`
  - `careers-industry-core/inc/advising.php#cic_ics_fold`
- Called by:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`
- Reads:
  - option `home`: the site's address, through `home_url`, for the host in UID and the fallback ORGANIZER
  - option `cic_notify`: the `expo` address, through `cic_notify_to`, as the ORGANIZER; when it is not an email, `noreply@<site host>`
  - option `cic_adv`: `notify`, through `cic_notify_to`, when the `expo` address is not set or not an email
  - option `ci_pages`: the Expo page, through `cic_expo_page_url`, for DESCRIPTION and URL
- Assumes:
  - UID is `expo-<id>@<host>`; SEQUENCE is `settings.seq` (raised by `cic_expo_save` when the day or hours change), plus 1 for the cancelling file.
  - METHOD and STATUS are REQUEST/CONFIRMED, or CANCEL/CANCELLED when `$cancel`. The ATTENDEE's address is `$u->user_email` as it is; the callers have checked it.
  - The URL line is added only when there is an Expo page, before STATUS.

## `cic_expo_attend_mail`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_attend_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Emails one Expo Attendee about their sign-up: signed up, moved (each with the calendar file) or cancelled. It sends at once, or through the mail queue when asked.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_vars`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, through `cic_expo_get`
  - other `users`: the account's `user_email` and `display_name`, through `get_userdata`
  - user-meta `first_name`
- Writes:
  - table `wp_cic_mailq`: the queued email, through `cic_email_queue`, when `$queue`
- Sends:
  - email `Expo Attendee signed up`: `expo_attend_confirmed`, with the calendar file (`ical_method` REQUEST)
  - email `Expo Attendee sign-up cancelled`: `expo_attend_cancelled`, with no calendar file; `review_note` from `$extra`
  - email `Expo moved (to every Expo Attendee)`: `expo_attend_moved`, with the calendar file, queued by its caller
- Assumes:
  - Nothing is sent when the Expo or the account is missing, or the account's address is not an email.
  - `$extra` wins over the usual gaps (`+`).

## `cic_expo_cancel_mail`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_cancel_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Tells one person taking part that the Expo is cancelled, through the mail queue. Members and Representatives also hear that staff will be in touch about payment, and an Expo Attendee gets the file that takes the day out of their calendar.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_vars`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`
- Reads:
  - other `users`: the Expo Attendee's account, through `get_userdata`, only when the row has `attendee_id` and `user_id`
- Writes:
  - table `wp_cic_mailq`: the queued email, through `cic_email_queue`
- Sends:
  - email `Expo cancelled (to everyone taking part)`: `expo_cancelled`, queued; with the cancelling calendar file (`ical_method` CANCEL) for an Expo Attendee with an account
- Assumes:
  - `$p` is a `cic_expo_people()` row. `first` falls back to `there`; `payment_note` is set for a Member or a Representative, whatever their registration's status or price.
  - The return value of `cic_email_queue` is not looked at.

## `cic_expo_attend_moved_mail`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_attend_moved_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Tells every Expo Attendee that the Expo has a new day or new hours, with an updated calendar file, through the mail queue.

- Runs when:
  - test `dev/checks.php`: its source is read by a P12 check (`cache_users` before the loop)
- Calls:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_ids`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
- Reads:
  - table `wp_cic_expo_attendees`: the attending accounts, through `cic_expo_attendee_ids`
  - other `users`: every attending account and its meta, primed by `cache_users`
- Writes:
  - table `wp_cic_mailq`: one queued email each, through `cic_expo_attend_mail`
- Sends:
  - email `Expo moved (to every Expo Attendee)`: `expo_attend_moved`, queued, with the updated calendar file

## `cic_expo_page`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_page`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Finds the Expo page: the page the theme's list of pages names for the Expo, when it is published, or else the page at its usual address.

- Runs when:
  - call `careers-industry-core/inc/expo/reps.php`: the `template_redirect` code that marks the Expo page `no-store` when it carries a token or signature
- Called by:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Reads:
  - option `ci_pages`: the theme's page list: the `expo` ID
  - post `page`: that page when its status is `publish`; else the page at `events/illinois-design-expo`, through `get_page_by_path`, whose status is not checked

Known quirks:

- **bug, open** (`expo-page-fallback-not-published-checked`, found batch 2 (Expo)): The fallback page lookup doesn't check that the page is published, so emails and links can point to a draft or private Expo page.

  WordPress's `get_page_by_path` matches on `post_name` and `post_type` only, so it returns a page of any status. A draft page at that path would be handed out as `{expo_url}`, a Representative's link and the Panel invitation links, and the callers' 'the Expo page isn't published' guards would pass. `cic_expo_my_page_url` falls back to `cic_expo_page_url`, so it inherits this.

  Evidence: careers-industry-core/inc/expo/notify.php:436-437 falls back to get_page_by_path('events/illinois-design-expo') with no post_status check. cic_expo_my_page_url (notify.php:457-458) does check it. Callers treat '' as 'not published' (admin.php:1311, 1324; program.php:1057, 1080).

## `cic_expo_page_url`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_page_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Gives the Expo page's address, or an empty string when there is no Expo page.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page`
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_lists`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_vars`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_link`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
- Reads:
  - option `ci_pages`: through `cic_expo_page`
  - post `page`: the Expo page, through `cic_expo_page`
- Assumes:
  - `''` when there is no Expo page; several callers treat that as "don't send" (the Panel invitations) or "not published".

## `cic_expo_my_page_url`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_my_page_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Gives the My Expo page's address: the page the theme's list names for it, or the page at its usual address, or, when neither is published, the Expo page.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_link`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_link`
- Reads:
  - option `ci_pages`: the `expo-my` ID
  - post `page`: that page when published; else the page at `events/illinois-design-expo/my-expo` when published; else the Expo page

## `cic_expo_mail_context`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_mail_context` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Reads the two things a Table Registration email needs besides the registration: its Expo, and its organization's name.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
- Called by:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
- Reads:
  - table `wp_cic_expo_expos`: the registration's Expo, through `cic_expo_get`
  - post `ci_org`: the organization's title, through `cic_org_get`
- Assumes:
  - Null only when the Expo is missing; a missing organization gives an empty name.

## `cic_expo_mail`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Sends an email about one Table Registration: to every approved Member of its organization through the mail queue, or, for "we got your registration", only to the Member who made it, at once.

- Runs when:
  - test `dev/checks.php`: its source is read by a P12 check (Members through the queue)
- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_vars`
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`
- Reads:
  - table `wp_cic_expo_expos`: through `cic_expo_mail_context`
  - post `ci_org`: the organization's name, through `cic_expo_mail_context`
  - other `users`: the account in `created_by` for `expo_reg_received`; otherwise up to 500 accounts whose `cic_org` is the organization, through `cic_org_members`
  - user-meta `cic_status`: through `cic_user_status`: only `approved` accounts are emailed
  - user-meta `first_name`
- Writes:
  - table `wp_cic_mailq`: one queued email per approved Member, for every email but `expo_reg_received`
- Sends:
  - email `Table Registration received (to the member of the organization who registered)`: `expo_reg_received`, at once, only to `created_by`
  - email `Table Registration confirmed`: `expo_reg_confirmed`, queued, to every approved Member; likewise `expo_reg_declined`, `expo_reg_withdrawn`, `expo_reg_withdraw_refused`, `expo_reg_invoiced` and `expo_reg_paid`
- Assumes:
  - `$extra` (staff's `note`) wins over the usual gaps.
  - Members past the first 500 that `cic_org_members` returns are not emailed.

## `cic_expo_alert`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
- Page: `/codebase/careers-industry-core/inc/expo/notify/expo-attendees/#fn-cic_expo_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/expo-attendees.mdx`)

Sends staff an alert about one Table Registration, with a link to the Expo's screen in the dashboard.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_vars`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_cic_expo_expos`: through `cic_expo_mail_context`
  - post `ci_org`: through `cic_expo_mail_context`
  - option `cic_notify`: the `expo` address, through `cic_notify_to` (falling back to `cic_adv` `notify`, then `admin_email`)
- Sends:
  - email `New Table Registration (to staff)`: `expo_alert_new`, at once; likewise `expo_alert_withdraw` and `expo_alert_no_reps`, each with `admin_url` to the Expo's screen

## `cic_expo_panel_def`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_panel_def`
- Page: `/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches/#fn-cic_expo_panel_def` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches.mdx`)

Writes a Panel invitation email's definition: an Expo Attendee email's definition, with three more gaps, the Panel's title and the person's own Accept and Decline links.

- Runs when:
  - file-load `careers-industry-core/inc/expo/notify.php`: the top-level `cic_email_def` calls for `expo_panel_invite` and `expo_panel_reminder`
- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_def`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. The callers put their own `to` in front with `+`.

## `cic_expo_pitch_def`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_def`
- Page: `/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches/#fn-cic_expo_pitch_def` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches.mdx`)

Writes most of a Program Pitch email's definition: its group, label, recipients and wording as given, the help for each shared gap, and the sample values for the preview.

- Runs when:
  - file-load `careers-industry-core/inc/expo/notify.php`: the top-level `cic_email_def` calls for the five Program Pitch emails
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Extra gaps are added with `+`.

## `cic_expo_pitch_vars`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_vars`
- Page: `/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches/#fn-cic_expo_pitch_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches.mdx`)

Fills in the gaps of a Program Pitch email: the reader's first name, the pitch's title, format and length, a line naming the co-presenters, the Expo's name and page, and an empty note.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`
- Reads:
  - option `ci_pages`: the Expo page, through `cic_expo_page_url`
- Assumes:
  - `$p` is a `cic_expo_pitch_row()` row: `copresenters` is a list of `{ name, … }`. The co-presenter sentence always says "co-presenters", even for one.

## `cic_expo_pitch_mail`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`
- Page: `/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches/#fn-cic_expo_pitch_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches.mdx`)

Emails the person who made a Program Pitch, at once.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_vars`
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
- Reads:
  - table `wp_cic_expo_expos`: the pitch's Expo
  - other `users`: the account that pitched (`user_id`)
  - user-meta `first_name`
- Sends:
  - email `Program Pitch received (to the person who pitched)`: `expo_pitch_received`, at once; likewise `expo_pitch_approved`, `expo_pitch_declined` and `expo_pitch_changes`, with staff's `note` from `$extra`
- Assumes:
  - Nothing is sent when the Expo or account is missing, or its address is not an email.

## `cic_expo_pitch_alert`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
- Page: `/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches/#fn-cic_expo_pitch_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/panels-and-pitches.mdx`)

Tells staff a Program Pitch is waiting for them, through the mail queue, with who pitched and a link to the Expo's pitches in the dashboard.

- Runs when:
  - test `dev/checks.php`: its source is read by a P12 check (queued, never `cic_email`)
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_vars`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
- Reads:
  - table `wp_cic_expo_expos`: the pitch's Expo
  - other `users`: the account that pitched, for `who`
  - post `ci_org`: the organization's name, through `cic_expo_org_name`, when the pitch has `org_id`
  - option `cic_notify`: the `expo` address, through `cic_notify_to`
- Writes:
  - table `wp_cic_mailq`: the queued alert
- Sends:
  - email `New Program Pitch (to staff)`: `expo_alert_pitch`, queued, with `admin_url` to the Expo's pitches (`#expo-pitches-h`)

## `cic_expo_program_def`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_program_def`
- Page: `/codebase/careers-industry-core/inc/expo/notify/program-and-places/#fn-cic_expo_program_def` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/program-and-places.mdx`)

Writes most of a Program email's definition: its group, who it goes to, the help line for each shared gap, and the sample values for the preview.

- Runs when:
  - file-load `careers-industry-core/inc/expo/notify.php`: the top-level `cic_email_def` calls for `expo_program_changed` and `expo_program_cancelled`
- Called by:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_place_def`
- Assumes:
  - PURE. Extra gaps are added with `+`, so they can't replace a shared one.

## `cic_expo_place_def`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_place_def`
- Page: `/codebase/careers-industry-core/inc/expo/notify/program-and-places/#fn-cic_expo_place_def` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/program-and-places.mdx`)

Writes a Workshop Place email's definition: the Program email's, with its own recipient, the item's time, and the waitlist position.

- Runs when:
  - file-load `careers-industry-core/inc/expo/notify.php`: the top-level `cic_email_def` calls for the three Workshop Place emails
- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_program_def`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Its own `to` comes first in the `+`, so it wins over `cic_expo_program_def`'s.

## `cic_expo_panel_empty_alert`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`
- Page: `/codebase/careers-industry-core/inc/expo/notify/program-and-places/#fn-cic_expo_panel_empty_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/program-and-places.mdx`)

Tells staff that a published Panel has no accepted Panelists left, with a link to the Expo's Program in the dashboard.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
- Reads:
  - table `wp_cic_expo_expos`: the item's Expo, for its title
  - option `cic_notify`: the `expo` address, through `cic_notify_to`
- Sends:
  - email `Panel has no Panelists (to staff)`: `expo_alert_panel_empty`, at once, with `admin_url` to the Expo's Program (`#expo-program-h`)
- Assumes:
  - The caller has found the Panel published with no accepted Panelist left, after releasing the Expo's lock.

## `cic_expo_item_no_presenter_alert`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`
- Page: `/codebase/careers-industry-core/inc/expo/notify/program-and-places/#fn-cic_expo_item_no_presenter_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/program-and-places.mdx`)

Tells staff that a published Workshop or Talk has no presenters left, with a link to the Expo's Program in the dashboard.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
- Reads:
  - table `wp_cic_expo_expos`: the item's Expo, for its title
  - option `cic_notify`: the `expo` address, through `cic_notify_to`
- Sends:
  - email `Program Item has no presenters (to staff)`: `expo_alert_item_no_presenter`, at once, with `admin_url` to the Expo's Program
- Assumes:
  - The caller has found the Workshop or Talk published with no presenter left, after releasing the Expo's lock.

## `cic_expo_mail_vars`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_mail_vars`
- Page: `/codebase/careers-industry-core/inc/expo/notify/table-registrations/#fn-cic_expo_mail_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/table-registrations.mdx`)

Fills in the gaps every Table Registration email shares: the reader's first name, the organization, the Expo's name and date, the package, its price, the invoice sentence, the Expo page and staff's note.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `expo mail` checks
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
- Assumes:
  - PURE but for `wp_date`. The callers read the registration (with its `package`), the Expo and the organization's name and pass them in.
  - `expo` is the title, ` · ` and the start date in America/Chicago (`D, M j`); `price` is `$` and `number_format` for a price above 0, else `No charge`; `invoice` is empty for a free package.

## `cic_expo_mail_def`

- Id: `careers-industry-core/inc/expo/notify.php#cic_expo_mail_def`
- Page: `/codebase/careers-industry-core/inc/expo/notify/table-registrations/#fn-cic_expo_mail_def` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/notify/table-registrations.mdx`)

Writes most of a Table Registration email's definition: its group, the help line for each shared gap, and the sample values the preview shows, so each email only gives its own label, recipients and wording.

- Runs when:
  - file-load `careers-industry-core/inc/expo/notify.php`: the top-level `cic_email_def` calls for the Table Registration emails and staff's two registration alerts
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `$more['vars']` and `$more['sample']` are added with `+`, so they can't replace a shared gap's help or sample.
