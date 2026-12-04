# careers-industry-core/inc/privacy.php

The third part of privacy.php. Who an email address belongs to, how the groups become WordPress's exporters and erasers, what is erased when an account is deleted, and the plugin's part of the privacy policy guide.

Page: `/codebase/careers-industry-core/inc/privacy/connecting-to-wordpress/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/connecting-to-wordpress.mdx`)

Documented: 9. With facts: 9.

## `cic_priv_person`

- Id: `careers-industry-core/inc/privacy.php#cic_priv_person`
- Page: `/codebase/careers-industry-core/inc/privacy/connecting-to-wordpress/#fn-cic_priv_person` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/connecting-to-wordpress.mdx`)

Works out who an email address belongs to: it cleans the address and finds the account that uses it, if there is one.

- Runs when:
  - filter `wp_privacy_personal_data_exporters`: first thing in each exporter callback built by the closure in this file
  - filter `wp_privacy_personal_data_erasers`: first thing in each eraser callback built by the closure in this file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `users`: the account with that email, `get_user_by( 'email' )`
- Assumes:
  - Returns `[ sanitize_email( address ), WP_User|null ]`; an invalid address gives `[ '', null ]`.

## `cic_priv_posts`

- Id: `careers-industry-core/inc/privacy.php#cic_priv_posts`
- Page: `/codebase/careers-industry-core/inc/privacy/finding-records/#fn-cic_priv_posts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/finding-records.mdx`)

Finds every post of a kind that a person sent: those whose email field holds their address, or whose account field holds their account. Posts in the Trash count too.

- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - post `ci_adv_request, ci_inquiry, ci_job_sub, ci_proposal`: whatever `$type` the caller names, in every post status (Trash included), through `get_posts` with `suppress_filters`
  - post-meta `ci_email`: the default `$email_key`; empty turns off matching by address
  - post-meta `ci_user`: the default `$user_key`; the submissions group passes `cic_by`
- Assumes:
  - Returns `[]` when given neither an address (with an email key) nor an account, so it never lists every post of the type.
  - The address is compared as stored (`=` in a meta query), with the database's own case rules.

## `cic_priv_date`

- Id: `careers-industry-core/inc/privacy.php#cic_priv_date`
- Page: `/codebase/careers-industry-core/inc/privacy/finding-records/#fn-cic_priv_date` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/finding-records.mdx`)

Writes a timestamp as a date and time like `2027-02-09 14:30`. Anything else comes back as it is, as text.

- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Assumes:
  - A positive number (or numeric string) is a Unix timestamp, written `Y-m-d H:i` by `wp_date` in WordPress's time zone setting, not `cic_ev_tz()`; anything else is returned as a string unchanged.

## `cic_priv_val`

- Id: `careers-industry-core/inc/privacy.php#cic_priv_val`
- Page: `/codebase/careers-industry-core/inc/privacy/finding-records/#fn-cic_priv_val` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/finding-records.mdx`)

Turns any value into text an export can show: a list becomes JSON, true and false become Yes and No.

- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_pairs`
- Assumes:
  - PURE. Arrays and objects become JSON (unescaped Unicode and slashes), booleans `Yes`/`No`, everything else `(string)`.

## `cic_priv_pairs`

- Id: `careers-industry-core/inc/privacy.php#cic_priv_pairs`
- Page: `/codebase/careers-industry-core/inc/privacy/finding-records/#fn-cic_priv_pairs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/finding-records.mdx`)

Turns a list of names and values into the shape WordPress's export wants: a list of pairs, each with a `name` and a `value`. Empty values are left out.

- Calls:
  - `careers-industry-core/inc/privacy.php#cic_priv_val`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/privacy.php#cic_priv_rev_answer_pairs`
- Assumes:
  - PURE. Returns WordPress's exporter `data` shape, `[ [ 'name' => …, 'value' => … ], … ]`, dropping values that are empty after `trim`.

## `cic_priv_rev_sessions`

- Id: `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`
- Page: `/codebase/careers-industry-core/inc/privacy/finding-records/#fn-cic_priv_rev_sessions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/finding-records.mdx`)

Finds the IDs of the Review Sessions a person took part in, from one side: as the student, or as the Reviewer.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_cic_rev_sessions`: `student_id` for the student side, `reviewer_id IN (…)` for the Reviewer side
  - table `wp_cic_rev_reviewers`: the person's sign-ups by account or email, through `cic_rev_signups_of`
  - global `$wpdb`
- Assumes:
  - `$side` is `student` or `reviewer`; any other value is treated as `reviewer`.
  - The student side needs an account; the Reviewer side matches sign-ups by account or by email.

## `cic_priv_rev_answer_pairs`

- Id: `careers-industry-core/inc/privacy.php#cic_priv_rev_answer_pairs`
- Page: `/codebase/careers-industry-core/inc/privacy/finding-records/#fn-cic_priv_rev_answer_pairs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/finding-records.mdx`)

Turns one side's answers to a Session Survey into names and values for an export. When two questions have the same wording, the second gets a number after it.

- Calls:
  - `careers-industry-core/inc/privacy.php#cic_priv_pairs`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Assumes:
  - PURE. Each row has `q_label` and `value`; a repeated wording becomes `wording (2)`, `wording (3)`…

## `cic_privacy_settings`

- Id: `careers-industry-core/inc/privacy.php#cic_privacy_settings`
- Page: `/codebase/careers-industry-core/inc/privacy/settings/#fn-cic_privacy_settings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/settings.mdx`)

Draws the Personal data tab: a note on how to answer requests about personal data, and the form with the "Also delete all of its data" checkbox.

- Runs when:
  - admin `Settings › Personal data`: `admin.php?page=cic-settings&tab=data`, the `data` tab of `cic_settings_hub` in admin-menu.php (needs `manage_options`)
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - request `saved`: shows the Saved notice; not nonce-checked
  - option `cic_uninstall_wipe`
- Sends:
  - output `the Personal data tab`: links to export-personal-data.php and erase-personal-data.php, and a form to admin-post.php (`action=cic_privacy_save`, nonce `cic_privacy_save`, checkbox `wipe`)
- Assumes:
  - The form is saved by the `admin_post_cic_privacy_save` closure in this file, which checks `manage_options` and the nonce, saves `cic_uninstall_wipe` as 0 or 1 (not autoloaded) and redirects back with `saved=1`; uninstall.php reads it.

Known quirks:

- **text-mismatch, open** (`privacy-settings-list-leaves-out-groups`, found batch 4 (rest of the plugin)): Settings › Personal data says the export and erase tools cover "the account and profile, uploaded files, consent, event sign-ups, saved jobs, advising requests, inquiries, invitations, emails sent and the activity log". They also cover job postings and studio proposals, the four portfolio review groups and the Illinois Design Expo.

  Evidence: careers-industry-core/inc/privacy.php:1201 (the note); groups added in cic_priv_groups but not named there: cic-submissions (privacy.php:456), rev_answers (535), rev_reviewers (607), rev_sessions (674), rev_waitlist (738), cic-expo (771). The wp_privacy_personal_data_exporters and _erasers filters register every group.

## `cic_priv_groups`

- Id: `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Page: `/codebase/careers-industry-core/inc/privacy/the-groups/#fn-cic_priv_groups` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/privacy/the-groups.mdx`)

Builds every group of personal data the plugin keeps. Each group has a label, an export that lists the person's data, and an eraser that erases it.

- Runs when:
  - filter `wp_privacy_personal_data_exporters`: the closure in this file builds one exporter per group
  - filter `wp_privacy_personal_data_erasers`: the closure in this file builds one eraser per group
  - hook `delete_user`: priority 5: the closure in this file runs the erasers of cic-advising, cic-inquiries, cic-invites, rev_answers, rev_reviewers, rev_sessions, rev_waitlist, cic-expo, cic-email and cic-submissions with `$must` true (advising and inquiries skipped for a `manage_options` account; the address passed only when the account owns it)
  - test `tests/e2e/specs/16-privacy.spec.js`: runs every exporter and eraser through the `ci-e2e/v1/privacy/run` route
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/privacy.php#cic_priv_date`
  - `careers-industry-core/inc/privacy.php#cic_priv_pairs`
  - `careers-industry-core/inc/privacy.php#cic_priv_posts`
  - `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`
  - `careers-industry-core/inc/privacy.php#cic_priv_rev_answer_pairs`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_stored`
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_reqs_by`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`
  - `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`
  - `careers-industry-core/inc/advising.php#cic_adv_set_status`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_status_label`
  - `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_wait_position`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$wpdb`
  - other `WordPress roles`: each role's readable name, from `wp_roles()->role_names`, for "Account type"
  - user-meta `cic_profile, cic_files, cic_photo, cic_emp_req, cic_saved, cic_apps, cic_expo_no_invites`: in the exports
  - user-meta `the `cic_` keys of CIC_PRIV_LABELS`: cic_major, cic_major_other, cic_grad_year, cic_title, cic_company, cic_org_name, cic_alum_*, cic_public, cic_status, cic_req_role, cic_last_signin, cic_approved_at, cic_agreed_at, cic_student_terms_at
  - user-meta `cic_career_interests`: through `cic_ci_stored`
  - post `ci_pathway, ci_industry`: titles of the ticked Career Interests, by ID
  - post `ci_adv_request, ci_inquiry`: by `ci_email` or `ci_user`, through `cic_priv_posts`; an inquiry's content is its message
  - post-meta `ci_name, ci_email, ci_type, ci_org, ci_major, ci_year, ci_topic, ci_format, ci_notes, ci_start, ci_status, ci_reply`: advising requests
  - post-meta `ci_interest, ci_email, ci_inq_status`: inquiries
  - post `ci_job_sub, ci_proposal`: by `cic_by`; every plain-text `cic_` post meta is exported
  - post-meta `cic_org_list_req`: through `cic_org_list_reqs_by`
  - table `wp_cic_consent`
  - table `wp_cic_signups`
  - table `wp_cic_invites`
  - table `wp_cic_mailq`: by `to_addr` only
  - table `wp_cic_log`: `subject_id` or `actor_id`
  - table `wp_cic_rev_events`
  - table `wp_cic_rev_reviewers`
  - table `wp_cic_rev_sessions`
  - table `wp_cic_rev_answers`
  - table `wp_cic_rev_waitlist`
  - table `wp_cic_expo_expos`
  - table `wp_cic_expo_regs`
  - table `wp_cic_expo_reps`
  - table `wp_cic_expo_attendees`
  - table `wp_cic_expo_pitches`
  - table `wp_cic_expo_people`
  - table `wp_cic_expo_items`
  - table `wp_cic_expo_choices`
  - table `wp_cic_expo_surveys`
  - table `wp_cic_expo_answers`
  - table `wp_cic_expo_returns`
- Writes:
  - user-meta `every `cic_` key`: cic-account eraser: deleted unless in CIC_PRIV_KEEP_META or `cic_files`/`cic_photo`
  - user-meta `cic_files, cic_photo`: deleted with the files, through `cic_files_delete_all` and `cic_photo_remove`
  - file `the account's private upload folder`: every file and the folder deleted, through `cic_files_delete_all` and `cic_photo_remove`
  - post-meta `cic_org_list_req`: the person's waiting requests, through `cic_org_list_req_drop`
  - transient `cic_site_data`: deleted through `cic_bust_site_data`
  - table `wp_cic_consent`: rows of the account deleted
  - table `wp_cic_signups`: rows of the account deleted; freed places promoted through `cic_signup_promote_now`
  - post `ci_adv_request, ci_inquiry`: deleted with `wp_delete_post( …, true )`; an upcoming pending or confirmed advising request is first cancelled with `cic_adv_set_status`
  - post-meta `cic_by`: set to 0 on the person's ci_job_sub and ci_proposal posts
  - post-meta `cic_reply`: deleted from those posts
  - table `wp_cic_invites`: rows to the address or account deleted; rows the account sent get `inviter_id = 0, note = ''`
  - table `wp_cic_rev_answers`: the person's own side's answers (rev_answers); all answers of the student's sessions (rev_sessions)
  - table `wp_cic_rev_reviewers`: each sign-up marked withdrawn by its `reviewer_erased` Session Change (`cic_rev_change`), then deleted
  - table `wp_cic_rev_sessions`: upcoming ones cancelled through `cic_rev_change` (`student_erased`, `reviewer_erased`); the student's rows then deleted
  - table `wp_cic_rev_waitlist`: rows of the account deleted
  - table `wp_cic_expo_reps`: the person's rows deleted, under each Expo's lock
  - table `wp_cic_expo_attendees`: the account's rows deleted, under each Expo's lock
  - table `wp_cic_expo_regs`: `created_by` set to 0
  - table `wp_cic_expo_pitches, wp_cic_expo_people, wp_cic_expo_choices`: through `cic_expo_erase_person`
  - table `wp_cic_expo_surveys, wp_cic_expo_answers, wp_cic_expo_returns`: through `cic_expo_erase_after`
  - table `wp_cic_mailq`: rows to the address deleted
  - table `wp_cic_log`: a `rev_withdraw` row for each Reviewer sign-up withdrawn, written by `cic_rev_change`
  - table `wp_cic_log`: `detail` emptied for the account's rows and for rows whose detail contains the address; rows kept
- Sends:
  - email `advising request cancelled (to the person and the adviser)`: `adv_cancelled_student` and `adv_cancelled_adviser` (or its `_self` form), through `cic_adv_set_status`, for an upcoming pending or confirmed request; a confirmed one with a calendar cancellation
  - email `Review cancelled by the Reviewer (to the student)`: `rev_cancelled_reviewer`, through the `reviewer_erased` Session Change, with a calendar cancellation
  - email `Staff alert: a Reviewer withdrew`: through `cic_rev_change` (`reviewer_erased`), once per sign-up that was still active
  - email `Review cancelled by the student (to the Reviewer)`: `rev_cancelled_student`, through the `student_erased` Session Change, with a calendar cancellation
  - email `A review time opened (to the Review Event's waitlist)`: `rev_slot_open`, queued through `cic_rev_change` when a `reviewer_erased` or `student_erased` change cancelled a session
  - email `Exhibitor has no Representatives (to staff)`: `expo_alert_no_reps`, through `cic_expo_alert`, for a pending, confirmed or withdraw_req Table Registration left with no Representatives
  - email `Off the waitlist`: through `cic_signup_promote_now`, to whoever moves up for a freed Event place
  - response `export: a list of items `{ group_id, group_label, item_id, data }``: per group
  - response `erase: `[ removed, retained, messages, done? ]``: `done` false (with CIC_PRIV_REV_BUSY, CIC_PRIV_EXPO_BUSY or the advising message) when a Review Event, Expo or advising request was busy
- Assumes:
  - Building the groups reads and writes nothing; only running an export or eraser does.
  - Each eraser is handed `( email, WP_User|null, must )`; `$must` (account deletion) makes busy Review Events and Expos be waited for, then gone ahead with (Expos without the lock).
  - The account is never deleted by erasing; `CIC_PRIV_KEEP_META` (status, two-step sign-in, the Return Invitation opt-out and more) survives.
  - The `delete_user` closure indexes groups by ID (`$groups[ $id ][2]`), so a renamed group ID breaks it.
  - In rev_reviewers and rev_sessions, any `cic_rev_change` error other than `cic_rev_none` is treated as busy.

Known quirks:

- **bug, open** (`priv-expo-erasers-ignore-ownership-guard`, found batch 4 (rest of the plugin)): When an account that never proved it owns its address is deleted, the delete_user closure passes an empty address to the erasers on purpose. But the Expo's Program and Expo Survey erasers look up the account's own email anyway, so data matched by that address (Program roles, co-presenter entries, Expo Survey rows) is erased even though it may belong to the real owner of the address.

  The closure works out `$owns` (`cic_email_verified` and a status that is not unverified or declined) and passes `$owns ? $u->user_email : ''`. Its comment says an unconfirmed sign-up with someone else's address must not take that person's records. The `cic-expo` eraser forwards the empty address to `cic_expo_erase_person` and `cic_expo_erase_after`, but both add `get_userdata( $uid )->user_email` to the addresses they match. The user still exists at delete_user priority 5. `cic_acct_delete_user_data` (delete_user, priority 10) then calls both again with `$u->user_email`, unconditionally. The end-to-end test checks only inquiries for this case.

  Evidence: careers-industry-core/inc/privacy.php:1162-1173 (`$owns`, `$groups[ $id ][2]( $owns ? $u->user_email : '', $u, true )`); privacy.php:1012-1013 and 1018-1020 (the cic-expo eraser forwards `$email`); expo/program.php:445 (`$uid && get_userdata( $uid ) ? cic_expo_person_email( (string) get_userdata( $uid )->user_email ) : ''`); expo/survey.php:1010-1011 (the same for surveys); accounts/core.php:577-584 (passes `$u->user_email`); tests/e2e/specs/16-privacy.spec.js:53-62 checks inquiries only.
- **dead-code, open** (`priv-secret-meta-constant-unused`, found batch 4 (rest of the plugin)): Nothing reads CIC_PRIV_SECRET_META. Its comment ("erased, never exported") is only half true: cic_2fa, cic_2fa_secret, cic_2fa_step and cic_fails are also in CIC_PRIV_KEEP_META, so the account eraser keeps them.

  Secrets stay out of the export only because the account export reads just `cic_profile` and the `cic_` keys of CIC_PRIV_LABELS. The account eraser deletes every `cic_` user meta that is not in CIC_PRIV_KEEP_META (and is not `cic_files` or `cic_photo`), so of this list it erases only `cic_2fa_new`, `cic_ecode` and `cic_actas`. The end-to-end test expects `cic_2fa_secret` to survive erasing.

  Evidence: careers-industry-core/inc/privacy.php:15-16 (the constant and its comment); privacy.php:31-35 (the same keys in CIC_PRIV_KEEP_META); privacy.php:221-222 (the eraser's test uses only CIC_PRIV_KEEP_META); grep finds no other use of CIC_PRIV_SECRET_META in careers-industry, careers-industry-core, dev or tests; tests/e2e/specs/16-privacy.spec.js:38 (expects ['cic_2fa_secret', 'cic_status'] after erasing).
- **question, open** (`priv-export-mixes-utc-and-local-times`, found batch 4 (rest of the plugin)): Several export groups print stored UTC datetimes as they are, with no zone named (consent When, Event sign-up Signed up, invitation Sent, Reviewer sign-up Signed up, Review Session Booked, waitlist Joined, email Queued and Sent, activity When). The Expo group converts its UTC times to Chicago or the site's zone, so one export mixes clocks.

  The Expo part's comment (R6, R11, R14) says stored UTC times are shown in the site's zone, and the end-to-end test checks that for the Expo. The other groups' values are written with `current_time( 'mysql', true )` (UTC) and exported raw. `cic_priv_date` uses WordPress's zone for timestamps.

  Evidence: careers-industry-core/inc/privacy.php:253, 335, 514, 636, 698, 754, 1042-1043, 1072 (raw values) vs privacy.php:808, 824, 835-837, 911-912 (converted); accounts/core.php:344 (log `at`), 449 (mail queue `created`), 487 (`sent_at`); accounts/rest.php:618 (consent `at`); accounts/signups.php:336; reviews/reviewers.php:193 and 212; reviews/change.php:685 and 696; reviews/sessions.php:333 (waitlist); accounts/invites.php:265 (all `current_time( 'mysql', true )`).
- **question, open** (`priv-rev-erasers-count-failures-as-busy`, found batch 4 (rest of the plugin)): The rev_reviewers and rev_sessions erasers count any cic_rev_change error other than cic_rev_none as busy. So a failed write (cic_rev_save) or a data-rule error is reported to staff as CIC_PRIV_REV_BUSY. During account deletion ($must), rev_sessions then returns early and leaves the student's sessions in place, pointing at an account that is about to be deleted.

  With `force`, `cic_rev_with_event` never returns `cic_rev_busy`, so during account deletion only a real failure can reach this branch. The delete_user closure ignores the eraser's answer, so nothing runs it again.

  Evidence: careers-industry-core/inc/privacy.php:664-666 and 724-728 (`is_wp_error( $ok ) && 'cic_rev_none' !== $ok->get_error_code()` counts as busy; `return [ false, false, [ CIC_PRIV_REV_BUSY ], false ]`); privacy.php:1173 ignores the eraser's answer; reviews/change.php:50-52 (force skips the busy error) and 67-68 (cic_rev_change can return cic_rev_rule, cic_rev_cause or cic_rev_save, a rolled-back write).
- **question, open** (`priv-log-eraser-matches-substring`, found batch 4 (rest of the plugin)): The cic-log eraser blanks the detail of every activity log row whose detail contains the address anywhere, so erasing one address also empties rows about longer addresses that contain it (erasing `ann@…` also matches `joann@…`).

  Evidence: careers-industry-core/inc/privacy.php:1089-1090 (`UPDATE … SET detail = '' WHERE detail LIKE %s` with `'%' . $wpdb->esc_like( $email ) . '%'`).
