# careers-industry-core/inc/accounts/core.php

The base of accounts. Its tables and roles, the account settings, who an account belongs to and whether it is approved, the activity log, the mail queue, the daily clean-up, and staff's approve, decline and suspend.

Everyone who uses the site's accounts passes through this file. It makes the database tables accounts keep their records in, and the roles (Pending, Student, Faculty, Employer Partner, Community Partner, Alumni) that decide what each account can do. It answers the questions every other accounts file asks: what kind of account is this, is it approved, what are the settings.

Page: `/codebase/careers-industry-core/inc/accounts/core/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Documented: 28. With facts: 28.

## `cic_acct_tables`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_tables` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Gives the full names of the five accounts tables, keyed by a short name: the log, consents, Event sign-ups, the mail queue and invitations.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_invites`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_retention`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_add`
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_run`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_attach`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_claim`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_event`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_find`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_unclaim`
  - `careers-industry-core/inc/accounts/invites.php#cic_invites_by`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_checkin`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_get`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_list`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_live`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_map`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_move_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_people`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`
  - `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - global `$wpdb`: its table prefix
- Assumes:
  - Each name is `$wpdb->prefix` plus `cic_log`, `cic_consent`, `cic_signups`, `cic_mailq` or `cic_invites`, keyed `log`, `consent`, `signups`, `mailq`, `invites`; it does not check that the tables exist.

## `cic_acct_install_tables`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_install_tables` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Makes the five accounts tables, or brings them up to date, then marks the queued emails the old queue gave up on and saves the tables' version.

- Runs when:
  - hook `plugins_loaded`: priority 5, through a closure in this file, only while the option `cic_acct_db` is below `CIC_ACCT_DB` (8)
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Writes:
  - table `wp_cic_log`: created or brought up to date by `dbDelta`
  - table `wp_cic_consent`: created or brought up to date by `dbDelta`
  - table `wp_cic_signups`: created or brought up to date by `dbDelta`
  - table `wp_cic_mailq`: created or brought up to date by `dbDelta`; then unsent rows with 3 or more tries and no `next_try` get `tries` = `CIC_MAILQ_TRIES` and `next_try` = `created`, so they stay given up
  - table `wp_cic_invites`: created or brought up to date by `dbDelta`
  - option `cic_acct_db`: set to `CIC_ACCT_DB`, autoloaded, whether or not `dbDelta` succeeded
- Assumes:
  - Every table change comes with a higher `CIC_ACCT_DB`; otherwise sites that already ran it never run it again.

## `cic_acct_install_roles`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_install_roles`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_install_roles` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Makes the six account roles with their capabilities, gives Administrators the plugin's capabilities, and saves the roles' version.

- Runs when:
  - hook `plugins_loaded`: priority 5, through a closure in this file, only while the option `cic_acct_roles` is below `CIC_ACCT_ROLES` (3)
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Writes:
  - option `wp_user_roles`: the roles `ci_pending`, `ci_student`, `ci_faculty`, `ci_employer`, `ci_community` and `ci_alumni` are removed and added again with their capabilities, and seven `cic_` capabilities are added to `administrator`, through `remove_role`, `add_role` and `add_cap`
  - option `cic_acct_roles`: set to `CIC_ACCT_ROLES`, not autoloaded
- Assumes:
  - Every role or capability change comes with a higher `CIC_ACCT_ROLES`.
  - Removing and adding a role again keeps the people who have it: WordPress stores the role's name on each account, not the role itself.

Known quirks:

- **dead-code, open** (`kind-capabilities-never-checked`, found batch 3 (Accounts)): The capabilities cic_student, cic_faculty, cic_partner and cic_alumni, and the Administrator's cic_manage_accounts, are granted, but nothing in the theme or plugin ever checks them.

  The kind of account comes from the role, through `cic_user_kind`. `cic_manage_accounts` is also in the uninstall list `CIC_WIPE_CAPS`, which removes it and does not check it. The other six capabilities (`cic_events`, `cic_track_jobs`, `cic_submit_jobs`, `cic_propose`, `cic_directory`, `cic_invite`) are checked in rest.php, perms.php, directory.php, invites.php, external.php and events/store.php.

  Evidence: Granted at careers-industry-core/inc/accounts/core.php:129, 137, 148, 159, 170 and 184. `grep -rn "'cic_student'\|'cic_faculty'\|'cic_partner'\|'cic_alumni'\|cic_manage_accounts" careers-industry careers-industry-core tests dev` finds cic_student, cic_faculty, cic_partner and cic_alumni only in core.php; cic_manage_accounts also in inc/uninstall-wipe.php:20.

## `cic_umeta_arr`

- Id: `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_umeta_arr` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Reads a user meta value that should be an array, and gives an empty array when there is nothing there or it isn't an array.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo`
  - `careers-industry-core/inc/accounts/alumni.php#cic_public_prefs`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_stored`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_link_matches`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_shares`
  - `careers-industry-core/inc/accounts/external.php#cic_email_code_check`
  - `careers-industry-core/inc/accounts/external.php#cic_link_use`
  - `careers-industry-core/inc/accounts/external.php#cic_lock_active`
  - `careers-industry-core/inc/accounts/external.php#cic_lock_hit`
  - `careers-industry-core/inc/accounts/files.php#cic_files`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_overrides`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_people`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_saves`
- Reads:
  - user-meta `$key`: whichever key the caller names
- Assumes:
  - Anything stored that is not an array (missing, text, a number) comes back as an empty array.

## `cic_ptitle`

- Id: `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_ptitle` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Reads a post's title as it is saved, without the "Private:" WordPress puts in front of a private post's title.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_invites`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_listing`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_inquiries`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_link`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
  - `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
  - `careers-industry-core/inc/admin-menu.php#cic_org_admin_link`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_name`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_copy`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_column`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_deleting`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_event_name`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_name`
- Reads:
  - post `any post type`: the raw `post_title` field, which never has the "Private:" prefix `get_the_title` adds
- Assumes:
  - A missing post gives an empty string. The title is not escaped: callers escape it for HTML.

## `cic_acct_opts`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_opts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Reads the account settings, with each missing setting at its default value.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_visible`
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_run`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_open`
  - `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_visible`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_on`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
- Reads:
  - option `cic_acct`: filled out with `CIC_ACCT_DEFAULTS` for each missing key

## `cic_acct_visible`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_visible`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_visible` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Says whether this visitor should see sign-in and account features: yes when the setting `live` is on, and always for someone signed in.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
- Called by:
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
  - `careers-industry/inc/chrome.php#ci_account_button`
- Reads:
  - option `cic_acct`: the `live` setting, through `cic_acct_opts`
  - other `whether anyone is signed in`: `is_user_logged_in`
- Assumes:
  - True when the `live` setting is on or anyone is signed in; it does not look at who.

## `cic_is_admin_user`

- Id: `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_is_admin_user` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Says whether an account is an Administrator's: one that can change the site's settings.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_visible`
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
- Reads:
  - user-meta `wp_capabilities`: whether the account has `manage_options`, through `user_can`
- Assumes:
  - An Administrator is anyone with the `manage_options` capability. `$u` may be a user object or an ID; an empty one gives false.

## `cic_user_kind`

- Id: `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_user_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Says what kind of account this is, as one word the whole site uses: `admin`, `student`, `faculty`, `employer`, `community`, `alumni`, `pending`, or nothing.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_decision`
  - `careers-industry-core/inc/accounts/core.php#cic_is_senior`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_shares`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/orgs.php#cic_is_alum_employer`
  - `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
  - `careers-industry-core/inc/advising.php#cic_adv_can_book`
  - `careers-industry-core/inc/analytics.php#cic_analytics_front_config`
  - `careers-industry-core/inc/analytics.php#cic_analytics_who`
  - `careers-industry-core/inc/contact.php#cic_inquiry_allowed`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_people`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_is_student_user`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_saves`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_account_ok`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
  - `careers-industry/inc/chrome.php#ci_account_button`
- Reads:
  - user-meta `wp_capabilities`: the account's roles, through `$u->roles`
- Assumes:
  - Returns `admin`, `student`, `faculty`, `employer`, `community`, `alumni`, `pending` or `''`; with several roles, the first in that order wins.

Known quirks:

- **comment-mismatch, open** (`user-kind-docblock-misses-kinds`, found batch 3 (Accounts)): The docblock says the function returns admin, student, faculty, pending or '', but it also returns employer, community and alumni.

  Evidence: careers-industry-core/inc/accounts/core.php:244 (docblock) vs core.php:260-268 (returns 'employer', 'community', 'alumni').

## `cic_user_status`

- Id: `careers-industry-core/inc/accounts/core.php#cic_user_status`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_user_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Says where an account stands: `approved`, or for an account in the Pending role, why it is there (`pending`, `declined`, `unverified`, `suspended` or `removed`).

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_can_edit`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
  - `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_lets_in`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_account_ok`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
- Reads:
  - user-meta `cic_status`: only when the account has none of the approved roles
- Assumes:
  - Any approved role (or Administrator) means `approved`, whatever `cic_status` says. Otherwise it returns `declined`, `unverified`, `suspended` or `removed` from `cic_status`, and `pending` for anything else; `''` when there is no such account.

Known quirks:

- **comment-mismatch, open** (`user-status-docblock-misses-statuses`, found batch 3 (Accounts)): The docblock says pending | approved | declined, but the function also returns unverified, suspended and removed from `cic_status`, and '' when there is no such account.

  Evidence: careers-industry-core/inc/accounts/core.php:275 (docblock) vs core.php:279 (return '') and core.php:287 (in_array( $s, [ 'declined', 'unverified', 'suspended', 'removed' ] )).

## `cic_user_netid`

- Id: `careers-industry-core/inc/accounts/core.php#cic_user_netid`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_user_netid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Gives an account's NetID: its sign-in name in lowercase, without `@illinois.edu` at the end.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_declined`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_netid`
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_admins`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - other `user_login`: the account's sign-in name
- Assumes:
  - Only a final `@illinois.edu` is removed, after lowercasing: for a partner or alumni account, whose sign-in name is its email, the whole email comes back.

## `cic_user_major_label`

- Id: `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_user_major_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Gives a student's major in words: Graphic Design, Industrial Design, or what they typed for Other.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_row_meta`
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`
  - `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_card`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_people`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_students`
- Reads:
  - user-meta `cic_major`
  - user-meta `cic_major_other`: only when `cic_major` is `other`
- Assumes:
  - A major that is not a key of `CIC_ACCT_MAJORS` gives `''`; `other` with nothing typed gives `Other`.

## `cic_is_senior`

- Id: `careers-industry-core/inc/accounts/core.php#cic_is_senior`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_is_senior` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Says whether a student is a senior: their expected graduation year is this year, and it is still January to June.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - user-meta `cic_grad_year`
- Assumes:
  - The year and month come from `wp_date`, in WordPress's time zone setting. A senior is a student whose graduation year is this year, from January to June only.

## `cic_profile`

- Id: `careers-industry-core/inc/accounts/core.php#cic_profile`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_profile` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Reads an account's profile (about, experience, education, portfolio link, phone and personal email), with an empty string for each part that isn't filled in.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`
  - `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_link_matches`
  - `careers-industry-core/inc/accounts/convert.php#cic_seniors`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_card`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/seniors.php#cic_seniors_missing_email`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
- Reads:
  - user-meta `cic_profile`: filled out with empty `about`, `experience`, `education`, `portfolio`, `phone` and `personal_email`

## `cic_log_acct_sql`

- Id: `careers-industry-core/inc/accounts/core.php#cic_log_acct_sql`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_log_acct_sql` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Gives the piece of a database query that keeps only the activity log lines about an account, leaving out the lines about an Organization.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
- Assumes:
  - The action names in `CIC_LOG_ORG_ACTIONS` are constants, so they go into the SQL without `prepare`.

## `cic_log_subject`

- Id: `careers-industry-core/inc/accounts/core.php#cic_log_subject`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_log_subject` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Gives the account one activity log line is about, or nothing when it is about no account, a deleted one, or an Organization.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_log_table`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`
- Reads:
  - other `the account in `subject_id``: `get_userdata`, unless the action is in `CIC_LOG_ORG_ACTIONS`

## `cic_log_detail`

- Id: `careers-industry-core/inc/accounts/core.php#cic_log_detail`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_log_detail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Gives an activity log line's detail as a staff screen shows it. The detail of a Relationships action (a Relationship change, or anything done to a Contact) shows only to people with Manage relationships; everyone else sees it empty.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: the rules" checks
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_log_table`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`
- Assumes:
  - The row's label is still shown; only the detail of a row whose action is in `CIC_LOG_REL_ACTIONS` (`org_relationship` and the four `contact_` actions) is emptied, for anyone without Manage relationships.

## `cic_log`

- Id: `careers-industry-core/inc/accounts/core.php#cic_log`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_log` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Writes one line in the activity log: what happened, to whom, by whom and the details. While an Administrator is acting for someone, it records the Administrator and says so.

- Runs when:
  - hook `delete_user`: through a closure in this file, which logs `deleted` for the account
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`
- Called by:
  - `careers-industry-core/inc/accounts/actas.php#cic_actas_start`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_run`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_create`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`
  - `careers-industry-core/inc/accounts/external.php#cic_lock_hit`
  - `careers-industry-core/inc/accounts/files.php#cic_file_remove`
  - `careers-industry-core/inc/accounts/files.php#cic_file_store`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_event`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_link`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
  - `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`
  - `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel_locked`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_checkin`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase`
  - `careers-industry-core/inc/analytics.php#cic_analytics_forget`
  - `careers-industry-core/inc/emails.php#cic_email_save`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_booked`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_deleting`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_role_changed`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_set_permission`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_apply`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_export`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_delete`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_delete`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_upgrade`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_csv`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_delete`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_delete`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`
- Writes:
  - table `wp_cic_log`: one row: `at` (UTC), `actor_id`, `subject_id`, `action` (cut to 40 characters) and `detail` (text, or JSON for anything else)
- Assumes:
  - `$actor_id` null means the signed-in user (0 for cron and visitors). While an Administrator is acting for someone, the Administrator is recorded as the actor and "(done by … on behalf of …)" is added to the detail, except for `acting_start` and `acting_end` and when another actor is named.
  - The write's result is not checked: a failed insert is silent.

Known quirks:

- **dead-code, open** (`log-detail-encoded-twice`, found batch 3 (Accounts)): The first line of the function already turns `$detail` into a string, so the second `is_string( $detail ) ? $detail : wp_json_encode( $detail )` in the insert always takes its first branch.

  It does no harm, and one of the two can go.

  Evidence: careers-industry-core/inc/accounts/core.php:336 ($detail = is_string( $detail ) ? $detail : wp_json_encode( $detail );) and core.php:348 (the same test again).

## `cic_log_label`

- Id: `careers-industry-core/inc/accounts/core.php#cic_log_label`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_log_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Turns an activity log key, like `approved`, into the words staff see, like "Approved".

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`
  - `careers-industry-core/inc/accounts/admin.php#cic_log_table`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`
- Assumes:
  - PURE. An action with no label comes back as its own key.

Known quirks:

- **text-mismatch, open** (`log-actions-without-labels`, found batch 3 (Accounts)): Several actions that other files log have no label, so the Activity log, its filter and the dashboard show staff the raw key. Examples: rev_shift, rev_event, advising_move_undo_failed, expo_survey_sent, expo_survey_reminded, expo_survey_failed, expo_returns_sent, expo_returns_failed, expo_cancelled, expo_day_before, expo_review, expo_places, expo_reg_create, expo_reg_update, expo_pitch_create and expo_pitch_resubmit, plus the expo_reg_*, expo_reg_pay_* and expo_pitch_* keys built at run time.

  For example, the advising move route writes `advising_move_undo_failed` when it can't release its new time, and `cic_log_label` has only `advising_cancelled` and `advising_moved` among the advising keys, so `?? $action` falls back to the key, which the account dashboard then shows. `dev/checks.php` checks labels only for the actions the org*.php files log.

  Evidence: The labels are at careers-industry-core/inc/accounts/core.php:375-473, and the function falls back to the key at :474. Unlabeled keys are logged in reviews/lifecycle.php:106 and expo/review.php:250 (rev_shift), events/booking.php:98, 214, 224, 318 and events/lifecycle.php:640 (rev_event, rev_shift), accounts/manage.php:208 (advising_move_undo_failed), expo/survey.php, expo/returns.php, expo/day.php, expo/myexpo.php, expo/registrations.php and expo/pitches.php. accounts/dashboard.php:238 shows the label. dev/checks.php:1078-1086.

## `cic_mailq_add`

- Id: `careers-industry-core/inc/accounts/core.php#cic_mailq_add`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_mailq_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Puts one email in the mail queue, to be sent by the next run of `cic_mailq_run`. Says whether it was saved.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Writes:
  - table `wp_cic_mailq`: one row: `to_addr`, `subject`, `body`, `args` (JSON), `created` (UTC), and `sys` 1 when `$args['system']` is set
- Assumes:
  - The address, subject and body are already final; nothing is checked here.

## `cic_mailq_wait`

- Id: `careers-industry-core/inc/accounts/core.php#cic_mailq_wait`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_mailq_wait` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Says how long a queued email waits before its next try after a failed one: 5 minutes, then 30, then 2 hours, and no more tries after the fifth.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_run`
- Assumes:
  - PURE. 300 seconds after the first failed try, 1800 after the second, 7200 after the third and fourth, and `null` from the fifth (`CIC_MAILQ_TRIES`).

## `cic_mailq_run`

- Id: `careers-industry-core/inc/accounts/core.php#cic_mailq_run`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_mailq_run` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Sends the next batch of queued emails: sign-in emails first, then the oldest. Each email is claimed before it is sent, so two runs at once never send it twice.

- Runs when:
  - cron `cic_acct_mailq`: every 5 minutes (`cic_5min`), scheduled on `init` in this file
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only route that runs a cron event, which many specs use to send the queue (`runCron( request, 'cic_acct_mailq' )`)
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_wait`
  - `careers-industry-core/inc/accounts/external.php#cic_mail_system`
  - `careers-industry-core/inc/helpers.php#cic_mail`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Reads:
  - option `cic_acct`: the `batch` setting, through `cic_acct_opts`
  - table `wp_cic_mailq`: up to `batch` (1 to 100) unsent rows with tries left and due now, sign-in emails (`sys`) first, then oldest
- Writes:
  - table `wp_cic_mailq`: claims each row by raising `tries` and setting `next_try` before sending; sets `sent_at` when the send worked
- Sends:
  - email `each queued email`: from the site's own address when its `args` say `system`, otherwise through `cic_mail` with its `args`
- Assumes:
  - A send that reports success is done for good; a failed one waits for its `next_try` and is tried again by a later run.

## `cic_acct_retention`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_retention`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_retention` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

The daily clean-up: deletes log lines and sent or given-up emails after 90 days, and deletes accounts that were declined more than 90 days ago.

- Runs when:
  - cron `cic_acct_daily`: through a closure in this file, last after the reminders
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: runs the cron event `cic_acct_daily` through the test-only routes
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_status`: up to 200 accounts in the `ci_pending` role with `declined`
  - user-meta `cic_declined_at`: in the query (`NUMERIC`, over 90 days ago), and again for each account
- Writes:
  - table `wp_cic_log`: rows older than 90 days deleted
  - table `wp_cic_mailq`: sent rows 90 days after sending, and given-up rows 90 days after their last try, deleted
  - other `WordPress accounts`: a declined account whose `cic_declined_at` is over 90 days old is deleted with `wp_delete_user`
- Sends:
  - event `delete_user`: fired by `wp_delete_user` for each account it deletes
- Assumes:
  - Deletes at most 200 declined accounts a day; only accounts declined over 90 days ago are asked for, so more wait for the next day.
  - `wp_delete_user` fires `delete_user`, whose closure in this file calls `cic_acct_delete_user_data` a second time.

Known quirks:

- **performance, open** (`retention-deletes-user-data-twice`, found batch 3 (Accounts)): For each expired declined account, the clean-up calls cic_acct_delete_user_data itself and then wp_delete_user. wp_delete_user fires delete_user, whose closure in this file calls cic_acct_delete_user_data again, so all its deletes and both Expo erasers run twice per account. The direct first call also deletes the Expo Attendee rows before inc/privacy.php's delete_user function can take them under each Expo's lock.

  WordPress's `wp_delete_user` calls `do_action( 'delete_user', … )` before deleting. The second pass finds nothing to delete, but `cic_expo_erase_person` and `cic_expo_erase_after` look up and lock each Expo again. The comment in the `delete_user` closure says the privacy eraser takes the attendee rows under the lock first. That holds for other deletions, because privacy.php hooks `delete_user` at priority 5, but not here.

  Evidence: careers-industry-core/inc/accounts/core.php:572-573 (cic_acct_delete_user_data( $uid ); wp_delete_user( $uid );), core.php:597 (the comment), core.php:611-617 (add_action( 'delete_user', … cic_acct_delete_user_data( $uid ); cic_log( 'deleted', $uid ); )); expo/program.php:446 (cic_expo_erase_person); expo/survey.php:1006 (cic_expo_erase_after); privacy.php:1154-1173.
- **question, open** (`acct-daily-drifts-after-daylight-saving`, found batch 9 (Learn lessons: parts 1–4 and 6)): `cic_acct_daily` is first scheduled for 7:00 am Chicago time, then repeats on WordPress's fixed `daily` interval of 86,400 seconds. After a daylight-saving change, the daily task (Event reminders, senior reminders, `cic_rev_remind`, retention) runs at 6:00 or 8:00 am Central until it is scheduled again. Is the 7 am time meant to hold?

  The scheduler is an anonymous `init` function, so this note sits on `cic_acct_retention`, which the daily task runs. Its comment ("7:00 am Central tomorrow (or today if still before 7)") describes only the first run. The Expo's daily task does the same, but its doc comment already says "WordPress's daily interval can drift from it".

  Evidence: careers-industry-core/inc/accounts/core.php:504-519 (wp_schedule_event( $d->getTimestamp(), 'daily', 'cic_acct_daily' )), 523-538 (the cic_acct_daily handler); careers-industry-core/inc/expo/program.php:1142, 1151-1163.

## `cic_acct_delete_user_data`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_delete_user_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Removes what the accounts system holds for one person: their files, Event sign-ups (moving the next person up each waitlist), consents, a waiting request to list an organization, and their Expo records.

- Runs when:
  - hook `delete_user`: through a closure in this file, which then logs `deleted`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_retention`
- Reads:
  - table `wp_cic_signups`: the account's confirmed sign-ups for Events still to come
  - other `the account's email`: `user_email`, passed to the two Expo erasers only when the account proved it owns it (`cic_email_verified`, status not `unverified` or `declined`)
  - user-meta `cic_status`
- Writes:
  - table `wp_cic_signups`: every row of the account deleted
  - table `wp_cic_consent`: every row of the account deleted
  - table `wp_cic_expo_attendees`: every row of the account deleted, without the Expo's lock
- Assumes:
  - The account still exists when it runs (WordPress fires `delete_user` before deleting), so its email and status can be read; otherwise the Expo erasers get `''`.
  - The activity log is not touched: its rows go with the 90-day clean-up.
  - `inc/privacy.php`'s own function on `delete_user` (priority 5) has already erased the Expo Attendee rows under each Expo's lock; this deletes any left without it. When `cic_acct_retention` calls it directly, it runs before that function instead.

## `cic_acct_mail_decision`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_mail_decision`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_mail_decision` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Emails a person staff's decision on their account: "Account approved", with what their kind of account can do, or "Account request declined". Either carries staff's note.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
- Sends:
  - email `Account approved`: `acct_approved`, sent at once, when `$approved`
  - email `Account request declined`: `acct_declined`, sent at once, otherwise
- Assumes:
  - The account's role is already set, since the wording comes from `cic_user_kind`. Nothing is sent when the account has no valid email.

## `cic_acct_decide`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_decide` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Staff approve or decline an account. Approving gives it its role (linking a partner to their Organization first); declining moves it to Pending. Either way it is logged, the person is emailed, and whoever invited them is told. An account already approved can't be approved again, and one already declined can't be declined again.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_link`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_decision`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_event`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Reads:
  - user-meta `cic_req_role`: the role when none is given
  - user-meta `cic_status`: read under the lock: the same decision again is refused (`already approved` / `already declined`); a partner or alumni account still `unverified` is refused on approval
  - user-meta `cic_org_name`: the new organization's name, for `$org` `new`
  - user-meta `cic_personal_email`: when set, the new organization gets no email domain
- Writes:
  - user-meta `wp_capabilities`: the role, `ci_<role>` when approved, `ci_pending` when declined
  - user-meta `cic_status`: `approved` or `declined`
  - user-meta `cic_approved_at`: when approved
  - user-meta `cic_declined_at`: set when declined, removed when approved
  - user-meta `cic_decision_note`
- Sends:
  - event `set_user_role`: fired by `WP_User::set_role` when the role changes
- Assumes:
  - The caller has checked that the person asking is an Administrator and checked the nonce.
  - Only the same decision again is refused: a declined account can be approved and an approved one declined; it works on any account that is not an Administrator's.
  - The status is read and the decision written under the lock `acct_decide_<uid>` (waits up to 5 seconds, else refused); the email and the invitation event come after the lock.

## `cic_acct_suspend`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_suspend` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Staff suspend an account (it loses all access and is signed out, and nothing is deleted) or reactivate it with the role it had.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST route that sets an account's kind
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Reads:
  - user-meta `cic_prev_role`: when reactivating
- Writes:
  - user-meta `wp_capabilities`: `ci_pending` when suspending, the saved role when reactivating
  - user-meta `cic_prev_role`: saved when suspending (unless the role was already `ci_pending`), removed when reactivating
  - user-meta `cic_status`: `suspended` or `approved`
  - user-meta `session_tokens`: every signed-in session of the account ended, when suspending
  - user-meta `cic_decision_note`
- Sends:
  - event `set_user_role`: fired by `WP_User::set_role` when the role changes
- Assumes:
  - The caller has checked that the person asking is an Administrator and checked the nonce. No email is sent either way.

## `cic_acct_mail_new_request`

- Id: `careers-industry-core/inc/accounts/core.php#cic_acct_mail_new_request`
- Page: `/codebase/careers-industry-core/inc/accounts/core/#fn-cic_acct_mail_new_request` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/core.mdx`)

Emails Industry Relations that a new NetID account is waiting for approval, with the person's name, NetID and what they asked for.

- Runs when:
  - rest `POST /ci/v1/me/onboard`: from the route's callback in `rest.php`, the first time a Pending NetID account sends its details
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_req_role`
  - user-meta `cic_grad_year`: for a student
- Sends:
  - email `New account to approve (to you)`: `acct_new_request`, sent at once to `cic_notify_to( 'accounts' )`
- Assumes:
  - Anything but a `student` request is described as Faculty: the route only takes NetID accounts.
