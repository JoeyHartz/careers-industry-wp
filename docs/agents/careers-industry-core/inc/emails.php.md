# careers-industry-core/inc/emails.php

Every automatic email the site sends. How each email's wording is registered, saved when staff edit it, turned into a finished email and sent, who gets staff alerts, and the Settings › Email screens where staff edit, preview and test the wording.

The site sends many automatic emails: a sign-in code, a booking confirmation, a reminder the day before, an alert to staff. Staff want to change their wording without asking a developer. This file makes that possible.

Page: `/codebase/careers-industry-core/inc/emails/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Documented: 19. With facts: 19.

## `cic_email_def`

- Id: `careers-industry-core/inc/emails.php#cic_email_def`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_def` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Registers one email: its id, where it is listed, who gets it, its default subject and wording, and its placeholders.

- Runs when:
  - call `careers-industry-core/inc/advising.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/convert.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/core.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/external.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/invites.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/manage.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/org-public.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/orgs.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/reports.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/seniors.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/signups.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/accounts/submissions.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/contact.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/expo/notify.php`: top-level code, as the file loads
  - call `careers-industry-core/inc/reviews/notify.php`: top-level code, as the file loads
  - test `dev/checks.php`: lifted and run by the checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS[cic_email_defs]`: the email under its id, missing keys filled with defaults (group `Other`, the id as label, empty `to`, `subject`, `body`, `vars`, `required`, `sample`)
- Assumes:
  - A second call with the same id replaces the first whole.
  - Registered on every request, before anything sends; lives only for that request.

## `cic_email_defs`

- Id: `careers-industry-core/inc/emails.php#cic_email_defs`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_defs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Hands back every registered email, by id.

- Runs when:
  - call `careers-industry-core/inc/advising.php`: top-level code reads the `adv_` emails to define the matching `mtg_` ones
  - hook `admin_init`: the Settings › Email edit form's handler checks that the posted `cic_email_id` is registered
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_check`
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/emails.php#cic_email_sample_vars`
  - `careers-industry-core/inc/emails.php#cic_email_save`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
  - `careers-industry-core/inc/emails.php#cic_email_text`
- Reads:
  - global `$GLOBALS[cic_email_defs]`
- Assumes:
  - Only emails whose files have loaded are listed.

## `cic_email_saved`

- Id: `careers-industry-core/inc/emails.php#cic_email_saved`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_saved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Hands back staff's edits to the emails, by id.

- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
  - `careers-industry-core/inc/emails.php#cic_email_save`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
  - `careers-industry-core/inc/emails.php#cic_email_text`
- Reads:
  - option `cic_emails`: `[ id => {subject, body, at, by} ]`; anything not an array reads as empty

## `cic_email_text`

- Id: `careers-industry-core/inc/emails.php#cic_email_text`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Picks the wording in use for one email: staff's edit where there is one, the default otherwise.

- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/emails.php#cic_email_saved`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
  - `careers-industry-core/inc/emails.php#cic_email_render`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
- Reads:
  - option `cic_emails`: through `cic_email_saved`
- Assumes:
  - An unknown id gives `[ '', '' ]`.
  - Subject and body are chosen separately: a saved part that is empty or only spaces falls back to the default.

## `cic_email_block`

- Id: `careers-industry-core/inc/emails.php#cic_email_block`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_block` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Wraps ready-made HTML so it can be put into an email as a block, in place of a placeholder that stands alone on its line.

- Runs when:
  - rest `POST /ci/v1/inquiry`: the inquiry emails' `details` and `message` blocks, in contact.php
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/advising.php#cic_adv_sample_details`
  - `careers-industry-core/inc/advising.php#cic_mtg_sample_details`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry-core/inc/emails.php#cic_email_sample_vars`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_hidden_block`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_student`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
- Assumes:
  - PURE. The HTML is trusted and inserted as it is: the caller escapes anything a person typed.

## `cic_email_note`

- Id: `careers-industry-core/inc/emails.php#cic_email_note`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_note` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Makes a highlighted box for a message someone wrote, like an adviser's reply or a student's note to their Reviewer, or nothing when the message is empty.

- Runs when:
  - rest `POST /ci/v1/me/proposals`: the submitted proposal's details, in accounts/submissions.php
  - rest `POST /ci/v1/me/inquiry/followup`: the follow-up message, in accounts/manage.php
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_block`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_decision`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_declined`
  - `careers-industry-core/inc/emails.php#cic_email_sample_vars`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_vars_reviewer`
- Assumes:
  - PURE. The text is escaped with `esc_html` and its line breaks kept; empty or whitespace-only text gives an empty block.

Known quirks:

- **comment-mismatch, open** (`email-note-comment-names-reviewer-message`, found batch 4 (rest of the plugin)): The comment gives 'a reviewer's message' as an example, but no caller passes a Reviewer's message. In the review emails the note is the student's booking note, the fixed CIC_REV_HIDDEN_TOLD text, or a description of what changed.

  Evidence: careers-industry-core/inc/emails.php:65 vs the callers: reviews/notify.php:648 (`CIC_REV_HIDDEN_TOLD`) and :659 (`$c['s']['note']`, the student's note from reviews/sessions.php:132), and reviews/change.php:804 (`$m['changed']`).

## `cic_email_fill`

- Id: `careers-industry-core/inc/emails.php#cic_email_fill`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_fill` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Replaces each `{placeholder}` in a line with its value, as plain text.

- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_inline`
  - `careers-industry-core/inc/emails.php#cic_email_render_text`
  - `careers-industry-core/inc/emails.php#cic_email_text_html`
- Assumes:
  - PURE. Does not escape, whatever its comment says: callers escape.
  - A placeholder with no value stays as written, braces and all; a block used inline becomes its HTML with the tags stripped.

Known quirks:

- **comment-mismatch, open** (`email-fill-comment-says-escaped`, found batch 4 (rest of the plugin)): The comment says text placeholders are 'escaped', but `cic_email_fill` returns values raw. Its callers do the escaping: `cic_email_text_html` with `esc_html`, `cic_email_inline` with `esc_url`/`esc_html`, and the subject with `wp_strip_all_tags`.

  Evidence: careers-industry-core/inc/emails.php:71 ('Text placeholders in one line: escaped.') vs :80, which returns `(string) $v` with no escaping.

## `cic_email_inline`

- Id: `careers-industry-core/inc/emails.php#cic_email_inline`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_inline` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Turns one line of wording into HTML: links first, then the text around them, with placeholders, bold and escaping.

- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_text_html`
  - `careers-industry-core/inc/emails.php#cic_email_fill`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_render_text`
- Assumes:
  - PURE. A link's address is filled raw, then passed through `esc_url`; an address `esc_url` refuses leaves only the escaped label.
  - `$links` is replaced with this line's `[url, label]` pairs.

## `cic_email_text_html`

- Id: `careers-industry-core/inc/emails.php#cic_email_text_html`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_text_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Turns a piece of wording with no links into HTML: fills its placeholders, escapes it, then makes `**words**` bold.

- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_fill`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_inline`
- Assumes:
  - PURE. Bold is applied after the values are filled and escaped, so `**` inside a value is made bold too.

## `cic_email_render_text`

- Id: `careers-industry-core/inc/emails.php#cic_email_render_text`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_render_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Turns a subject and wording into a finished subject line and the HTML of the email's body, paragraph by paragraph.

- Runs when:
  - hook `admin_init`: the Settings › Email edit form's Send me a test, with the form's wording and `cic_email_sample_vars`; the test then always goes through `cic_mail`, even for an email that is really sent with `system`
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_fill`
  - `careers-industry-core/inc/emails.php#cic_email_inline`
  - `careers-industry-core/inc/helpers.php#cic_mail_button`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
  - `careers-industry-core/inc/emails.php#cic_email_render`
- Assumes:
  - Hands back `[ subject, html ]`; the HTML is the inner body, wrapped later by `cic_mail_wrap`.
  - A paragraph that is only a placeholder whose value is a block inserts the block's HTML; a quiet (`~ `) paragraph of only links stays a line, not buttons.

## `cic_email_render`

- Id: `careers-industry-core/inc/emails.php#cic_email_render`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_render` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Renders one email by its id, with the wording in use.

- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_text`
  - `careers-industry-core/inc/emails.php#cic_email_render_text`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Reads:
  - option `cic_emails`: through `cic_email_text`

## `cic_email`

- Id: `careers-industry-core/inc/emails.php#cic_email`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Sends one registered email now: renders it and hands it to WordPress.

- Runs when:
  - rest `POST /ci/v1/inquiry`: in contact.php
  - rest `POST /ci/v1/me/emp-request`: in accounts/orgs.php
  - hook `template_redirect`: `?cic_empmail=` in accounts/orgs.php and `?cic_2fa_reset=` in accounts/external.php
  - rest `POST /ci/v1/me/inquiry/followup`: in accounts/manage.php
  - rest `POST /ci/v1/auth/join`: in accounts/external.php
  - rest `POST /ci/v1/auth/lost-2fa`: in accounts/external.php
  - rest `POST /ci/v1/auth/reset`: in accounts/external.php
  - rest `POST /ci/v1/me/password`: in accounts/external.php
  - rest `POST /ci/v1/me/2fa`: in accounts/external.php
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/emails.php#cic_email_render`
  - `careers-industry-core/inc/helpers.php#cic_mail`
  - `careers-industry-core/inc/accounts/external.php#cic_mail_system`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_decision`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`
  - `careers-industry-core/inc/accounts/external.php#cic_email_code_send`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
  - `careers-industry-core/inc/accounts/external.php#cic_send_verify_email`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_event`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail`
  - `careers-industry-core/inc/accounts/submissions.php#cic_notify_ir`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_declined`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_expired`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_new`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
- Reads:
  - option `cic_emails`: through `cic_email_render`
- Sends:
  - email `the email registered under `$id``: with `$args['system']` through `cic_mail_system` (the other args ignored), otherwise through `cic_mail` with `reply_to`, `from`, `ical` and the rest
- Assumes:
  - An unregistered id sends nothing and hands back false, with no log.
  - Hands back whether `wp_mail` accepted the email.

## `cic_email_queue`

- Id: `careers-industry-core/inc/emails.php#cic_email_queue`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_queue` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Renders one registered email and puts it in the mail queue, which a cron task sends in batches.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: in reviews/reviewers.php
  - hook `cic_rev_notify_wait`: a closure in reviews/notify.php
  - rest `POST /ci/v1/auth/forgot`: in accounts/external.php
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/emails.php#cic_email_render`
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_add`
- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`
  - `careers-industry-core/inc/accounts/external.php#cic_send_verify_email`
  - `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_cancel_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
- Reads:
  - option `cic_emails`: through `cic_email_render`
- Writes:
  - table `wp_cic_mailq`: one row with the finished subject and body, the `$args` as JSON, and `sys` = 1 when `$args['system']` is set (the queue sends those first, through `cic_mail_system`), through `cic_mailq_add`
- Assumes:
  - The email is rendered now and stored finished, so a wording edit saved later does not reach it.
  - Hands back false for an unknown id or a row that couldn't be written.

## `cic_notify_to`

- Id: `careers-industry-core/inc/emails.php#cic_notify_to`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_notify_to` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Gives Industry Relations' address for one kind of staff alert, as set under "Who gets notified".

- Runs when:
  - hook `template_redirect`: `?cic_empmail=`, in accounts/orgs.php, for the `accounts` alert
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
  - `careers-industry-core/inc/accounts/submissions.php#cic_notify_ir`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
- Reads:
  - option `cic_notify`: `accounts`, `submissions`, `reviews` or `expo`
  - option `cic_adv`: the advising `notify` address, through `cic_adv_opts`, when no valid address is set for the kind
  - option `admin_email`: only when `cic_adv_opts` is not loaded
- Assumes:
  - Any kind name is accepted; one with no valid address falls back to the advising Notify address (itself the site admin email when empty).

Known quirks:

- **comment-mismatch, open** (`notify-to-docblock-omits-expo`, found batch 2 (Expo)): `cic_notify_to`'s docblock lists only the keys accounts, submissions and reviews, but the code also passes 'expo', and Settings › Email has an Illinois Design Expo field for it.

  Found while checking review.php and notify.php. The code works, and only the comment is out of date.

  Evidence: The docblock of cic_notify_to in careers-industry-core/inc/emails.php names accounts, submissions and reviews. The Who gets notified loop in emails.php (around lines 230 and 322) has 'expo' => [ 'Illinois Design Expo', ... ]. cic_notify_to( 'expo' ) is called in review.php (cic_expo_review_kept_alert), notify.php, program.php and myexpo.php.

## `cic_email_check`

- Id: `careers-industry-core/inc/emails.php#cic_email_check`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Checks an edit before it is saved or tried: every placeholder the email needs is still there.

- Runs when:
  - hook `admin_init`: the Settings › Email edit form, for every action except `reset`
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_defs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE apart from the registry. A required placeholder counts when it appears in the subject or the body.

Known quirks:

- **comment-mismatch, open** (`email-required-placeholders-subject-counts`, found batch 9 (Learn lessons: parts 1–4 and 6)): The file's header says required placeholders must stay in the body (a sign-in link or code), but cic_email_check also accepts one that appears only in the subject, and many required placeholders are neither links nor codes.

  Either the comment should say "in the subject or the body" and drop or widen "(a sign-in link or code)", or the check should look in the body only.

  Evidence: emails.php header: "required  placeholders that must stay in the body (a sign-in link or code), so an edit can't break it". cic_email_check searches `strpos( $subject . "\n" . $body, '{' . $v . '}' )`, so an edit that moves `{cancel_url}` (advising.php, required) or `{rebook_link}` (reviews/notify.php) from the body into the one-line plain-text subject passes the check, and the body loses its link. Also, required lists include non-link names such as `reviewer`, `when`, `where`, `event`, `schedule` (reviews/notify.php).

## `cic_email_save`

- Id: `careers-industry-core/inc/emails.php#cic_email_save`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Saves staff's wording for one email, or removes the edit when the wording is back to the default.

- Runs when:
  - hook `admin_init`: the Settings › Email edit form: `save`, and `reset` (with empty subject and body)
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_saved`
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_emails`: through `cic_email_saved`
- Writes:
  - option `cic_emails`: the edit `{subject, body, at, by}`, a part equal to the default stored empty; removed when both parts are empty or default; not autoloaded
  - table `wp_cic_log`: `email_edited` with the email's label, through `cic_log`, when it is loaded
- Assumes:
  - The id is registered (the caller checks).
  - Cleans again with `sanitize_text_field` and `sanitize_textarea_field`, which strip tags and remove `%` followed by two hex digits.

Known quirks:

- **bug, open** (`email-save-strips-percent-encoding`, found batch 4 (rest of the plugin)): Edited wording goes through `sanitize_text_field` and `sanitize_textarea_field`, which remove every `%` followed by two hex digits. A link typed with an encoded character (`%20`, `%40`, `%2F`) changes when it is saved.

  The preview and the test use the same cleaned text, so staff see the broken link only if they look closely. Both cleaners also strip anything that looks like a tag, which is intended.

  Evidence: careers-industry-core/inc/emails.php:246-247 (the admin_init handler) and :194-195 (`cic_email_save`). WordPress's `_sanitize_text_fields` strips `/%[a-f0-9]{2}/i` in a loop.

## `cic_email_sample_vars`

- Id: `careers-industry-core/inc/emails.php#cic_email_sample_vars`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_sample_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Makes the example values for an email's preview and test, from the samples its registration gives.

- Runs when:
  - hook `admin_init`: Send me a test on the Settings › Email edit form
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry-core/inc/advising.php#cic_adv_sample_details`
  - `careers-industry-core/inc/advising.php#cic_mtg_sample_details`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
- Assumes:
  - The id is registered.
  - A sample that is a string starting with `cic_` and naming an existing function is called (in this repository `cic_adv_sample_details` and `cic_mtg_sample_details`); one for a placeholder alone on a line of the default body becomes a block (`wp_kses_post` HTML when it contains `<`, else a note).

## `cic_email_settings_page`

- Id: `careers-industry-core/inc/emails.php#cic_email_settings_page`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_settings_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Draws Settings › Email: the sender, who gets staff alerts, and the list of every email, grouped and searchable. With `?email=` in the address, it draws that one email's screen instead.

- Runs when:
  - test `tests/e2e/specs/10-emails.spec.js`
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/emails.php#cic_email_saved`
  - `careers-industry-core/inc/emails.php#cic_email_text`
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
  - `careers-industry-core/inc/admin.php#cic_site_settings_page`
- Reads:
  - request `$_GET[email]`
  - option `cic_mail_from`
  - option `cic_notify`
  - option `cic_emails`: through `cic_email_saved`
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
  - option `cic_adv`: the advising `notify` address the alert fields fall back to, through `cic_adv_opts`
  - option `admin_email`: only when `cic_adv_opts` is not loaded
- Sends:
  - output `HTML`: the Sending and Who gets notified form (posts to `options.php`, group `cic_site`), the emails grouped and sorted by group, the Inquiry confirmation row in the Inquiries group, and an inline script that filters rows on `input` in `#cic-em-q`
- Assumes:
  - Prints nothing for anyone without `manage_options`.
  - With a registered `?email=`, draws that email's screen instead.

## `cic_email_edit_page`

- Id: `careers-industry-core/inc/emails.php#cic_email_edit_page`
- Page: `/codebase/careers-industry-core/inc/emails/#fn-cic_email_edit_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/emails.mdx`)

Draws one email's screen: the subject and wording to edit, the buttons, its placeholders, and a preview with example details.

- Runs when:
  - test `tests/e2e/specs/10-emails.spec.js`
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/emails.php#cic_email_text`
  - `careers-industry-core/inc/emails.php#cic_email_saved`
  - `careers-industry-core/inc/emails.php#cic_email_render_text`
  - `careers-industry-core/inc/emails.php#cic_email_sample_vars`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/helpers.php#cic_mail_wrap`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
- Reads:
  - transient `cic_email_draft_<user id>`: `[id, subject, body, error]`, used after `msg` `draft`, `sent` or `notsent` when it is for this email
  - request `$_GET[msg]`
  - option `cic_emails`: through `cic_email_text` and `cic_email_saved`
  - other `the signed-in user's email`: `wp_get_current_user()->user_email`, named in the Test sent message
- Sends:
  - output `HTML`: the edit form (`cic_email_edit` nonce, `cic_email_id`, `cic_email_act` set by each button's `onclick`), the placeholders, a sandboxed `iframe` preview, and an inline script that inserts a placeholder at the cursor on `click`
- Assumes:
  - The id is registered and the caller checked `manage_options`.
  - Shows "These changes aren’t saved yet" for `msg` `draft` or `sent` without an error even when the draft has expired.
  - The placeholder buttons' script treats a cursor at position 0 as no cursor and inserts at the end.

Known quirks:

- **bug, open** (`email-editor-placeholder-at-start-goes-to-end`, found batch 4 (rest of the plugin)): Clicking a placeholder while the cursor is at the very start of the text box inserts the placeholder at the end instead.

  The fallback probably exists for a text box that was never clicked, where browsers also report 0. The script can't tell those two cases apart.

  Evidence: careers-industry-core/inc/emails.php:410: `s=ta.selectionStart||ta.value.length` treats a cursor position of 0 as no cursor (`ta.selectionEnd||s` does the same).
- **bug, open** (`email-editor-unsaved-notice-without-draft`, found batch 4 (rest of the plugin)): 'These changes aren’t saved yet' shows for `msg=draft` or `msg=sent` even when the draft transient has expired or belongs to another email. The form then shows the saved wording under that notice. A refused save whose draft expired shows this notice instead of its error.

  Evidence: careers-industry-core/inc/emails.php:363 uses the draft only when it exists and matches the id, but :375 decides on the notice from `$msg` and `$err` alone. The draft lives 10 minutes (:258, :269).
- **question, open** (`email-test-uses-other-sender`, found batch 4 (rest of the plugin)): Send me a test always sends through `cic_mail`, with the 'Emails come from' sender. Real sign-in emails go out through `cic_mail_system` (`system`), which uses the SMTP plugin's address. So a test of a sign-in email comes from a different sender than the real one.

  Evidence: careers-industry-core/inc/emails.php:272 (`cic_mail( wp_get_current_user()->user_email, '[Test] ' . $s, $h )`, in the admin_init handler behind this screen's Send me a test button) vs :155-157 in `cic_email` (`$args['system']` → `cic_mail_system`). The Sending help text at :316 says sign-in emails use the SMTP plugin's address.
