# careers-industry-core/inc/accounts/admin.php

The fourth part of accounts/admin.php. The All accounts list, one account's page from top to bottom, the activity table, Reports › Activity log, and Settings › Accounts and sign-in.

Page: `/codebase/careers-industry-core/inc/accounts/admin/account-screens/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/account-screens.mdx`)

Documented: 31. With facts: 31.

## `cic_accounts_all`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/account-screens/#fn-cic_accounts_all` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/account-screens.mdx`)

Draws the All accounts tab: filter buttons, a search box, the total, and a table of accounts 100 to a page.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_list_q`
  - `careers-industry-core/inc/helpers.php#cic_list_pager`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Reads:
  - request `f, s, paged`: from the address
  - other `accounts`: `WP_User_Query`, 100 a page with `count_total`
  - user-meta `cic_alum_program, cic_alum_year, cic_grad_year`
- Sends:
  - output `the All accounts tab`

## `cic_accounts_one`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/account-screens/#fn-cic_accounts_one` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/account-screens.mdx`)

Draws one account's page: who they are and what they chose, the decision or reactivation, Edit details, Access, their profile and files, their permissions, sign-ups and activity, and Delete account.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the student's Portfolio review No-shows row
  - test `tests/e2e/specs/38-career-interests.spec.js`: the Sharing and Consent record rows
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: saves a permission on the account page
  - test `tests/e2e/specs/08-security.spec.js`: starts acting on a student’s behalf from the account page
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/external.php#cic_2fa_method`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_row_meta`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_mysql`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`
  - `careers-industry-core/inc/accounts/admin.php#cic_org_select`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
  - `careers-industry-core/inc/accounts/admin.php#cic_role_choices`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/accounts/files.php#cic_files`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
  - `careers-industry-core/inc/accounts/files.php#cic_file_url`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`
  - `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
  - `careers-industry-core/inc/accounts/actas.php#cic_actas_button`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`
  - `careers-industry-core/inc/accounts/alumni.php#cic_public_prefs`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`
  - `careers-industry-core/inc/accounts/admin.php#cic_log_table`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Reads:
  - request `user`: the ID, through `cic_accounts_page`
  - user-meta `cic_email_ok, cic_title, cic_req_role, cic_alum_program, cic_alum_year, cic_last_signin, cic_agreed_at, cic_invite_org, cic_org_name, cic_personal_email, cic_decision_note, cic_major, cic_major_other, cic_grad_year, cic_share`
  - table `wp_cic_consent`: the newest 20 rows for the account
  - table `wp_cic_signups`: the newest 50 by `event_ts`
  - table `wp_cic_log`: the newest 50 with `subject_id` = the account
- Sends:
  - output `one account's page`: forms: reset_2fa, reactivate, approve/decline, edit, suspend/org_remove, the alumni conversion (`cic_conv_do`), and delete
- Assumes:
  - For an Administrator it stops after the facts table.
  - The Activity heading says "last 90 days" but the query stops at 50 rows.
  - Log rows whose `subject_id` is an organization's ID show on the account with the same number.
  - Status labels use the classes `cic-st` and `cic-st--<status>`, which no stylesheet styles.

Known quirks:

- **bug, open** (`account-activity-mixes-org-log-rows`, found batch 3 (Accounts)): An account's Activity section picks log rows by subject_id, but several actions log a Partner Organization's post ID as subject_id. So an account whose user ID equals an organization's post ID shows that organization's log lines, and cic_log_table labels them with that account.

  User IDs and post IDs are separate sequences, so small numbers collide routinely. On Reports › Activity log the same rows show the colliding account's name, or "Deleted account", in the Account column.

  Evidence: careers-industry-core/inc/accounts/admin.php:825 (WHERE subject_id = %d), :842-844 (cic_log_table reads subject_id as a user); careers-industry-core/inc/accounts/org-public.php:582, :631, :670, :726; careers-industry-core/inc/accounts/orgs.php:354; careers-industry-core/inc/accounts/org-move.php:270 (cic_log with $oid or $id as subject_id).
- **text-mismatch, open** (`account-activity-capped-at-50`, found batch 3 (Accounts)): The heading 'Activity (last 90 days)' sits over a query that stops at the newest 50 lines. A busy account's older lines within the 90 days are not shown, and the page doesn't say so.

  The same pattern was fixed for All accounts (the comment there says it "stopped at 500 before, without saying so").

  Evidence: careers-industry-core/inc/accounts/admin.php:825-826 (LIMIT 50, heading 'Activity (last 90 days)'); admin.php:582.
- **question, open** (`status-label-classes-unstyled`, found batch 3 (Accounts)): The status labels on the account screens use the classes cic-st and cic-st--<status>, but no stylesheet has a rule for them. The badges they seem meant to be show as plain text.

  The pages describe the labels without colors because of this. Either add the rules to admin.css or drop the classes.

  Evidence: careers-industry-core/inc/accounts/admin.php:387 ('Personal email'), :651 (All accounts status), :668 (status beside the name), :1073 (checked-in tick); `grep -rn cic-st` finds the classes only in admin.php; careers-industry-core/assets/admin.css has no rule for them.

## `cic_log_table`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_log_table`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/account-screens/#fn-cic_log_table` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/account-screens.mdx`)

Draws a table of activity log lines: when, what, which account, the details, and who did it.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_mysql`
  - `careers-industry-core/inc/accounts/core.php#cic_log_label`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
- Reads:
  - other `the accounts in `subject_id` and `actor_id``: `get_userdata`
- Sends:
  - output `the activity table`: or "Nothing yet."
- Assumes:
  - Treats `subject_id` as an account ID, though some actions log an organization's ID there.

## `cic_accounts_activity`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/account-screens/#fn-cic_accounts_activity` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/account-screens.mdx`)

Draws Reports › Activity log: a filter by kind of action and the log, newest first, 100 lines to a page.

- Runs when:
  - admin `Reports › Activity log`: the `activity` tab of the `cic-reports` screen
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/helpers.php#cic_list_q`
  - `careers-industry-core/inc/helpers.php#cic_list_pager`
  - `careers-industry-core/inc/accounts/core.php#cic_log_label`
  - `careers-industry-core/inc/accounts/admin.php#cic_log_table`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_reports_hub`
- Reads:
  - request `act, paged`: from the address
  - table `wp_cic_log`: a count and 100 rows a page, newest first
- Sends:
  - output `the Activity log tab`: a filter form to `page=cic-reports&tab=activity` and the table
- Assumes:
  - The filter offers 40 actions written out by hand; other logged actions show only under All activity.

Known quirks:

- **question, open** (`activity-filter-misses-actions`, found batch 3 (Accounts)): The Activity log's filter lists 40 actions by hand. It leaves out actions the plugin logs, including ones this file writes (details_changed, org_left, job_closed) and reactivated, org_linked, emp_decided, org_list_approved and waitlist_promoted. Those can be seen only under All activity.

  Building the list from `cic_log_label`'s keys would keep it complete.

  Evidence: careers-industry-core/inc/accounts/admin.php:860 (the list); :218, :237, :243, :299 (this file's cic_log actions); careers-industry-core/inc/accounts/core.php:772 (reactivated); careers-industry-core/inc/accounts/orgs.php:128 (org_linked), :592 (emp_decided); careers-industry-core/inc/accounts/org-public.php:670; careers-industry-core/inc/accounts/signups.php:466.

## `cic_accounts_settings`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/account-screens/#fn-cic_accounts_settings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/account-screens.mdx`)

Draws Settings › Accounts and sign-in: a setup check with a green tick or red cross for each thing the accounts need, the switches for accounts, and a button to ask everyone to agree to the privacy notice and terms again.

- Runs when:
  - admin `Settings › Accounts and sign-in`: the `accounts` tab of the `cic-settings` screen
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir`
  - `careers-industry-core/inc/accounts/signin.php#cic_shib_active`
  - `careers-industry-core/inc/helpers.php#cic_status_line`
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir_outside_web`
  - `careers-industry-core/inc/accounts/external.php#cic_turnstile_ready`
  - `careers-industry-core/inc/security.php#cic_htaccess_status_html`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - option `cic_acct`: through `cic_acct_opts`
  - table `wp_cic_mailq`: waiting and given-up counts
  - option `shibboleth_create_accounts`: through `shibboleth_getoption`, when the Shibboleth plugin is loaded
  - other `DISALLOW_FILE_EDIT and CI_TURNSTILE_SECRET`: constants from `wp-config.php`
- Sends:
  - output `the Accounts and sign-in tab`: the setup check, the `cic_acct` form to `options.php`, and the `mailq` and `reagree` forms

## `cic_accounts_actions`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/actions/#fn-cic_accounts_actions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/actions.mdx`)

Receives a form sent from the Accounts screens, does the action it names, and hands back the message to show.

- Runs when:
  - call `careers-industry-core/inc/admin-menu.php`: the `admin_init` code, for any form sent by someone with `manage_options`; it flashes the answer and redirects back
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: "several partners are approved at once, each with the choices on their row" (`bulk_ext`)
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: approving and declining a request to be Listed (`list_approve`, `list_decline`)
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/accounts/admin.php#cic_role_choices`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_link`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_run`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_suspend`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
- Reads:
  - request `cic_acct_do`: which action
  - request `_wpnonce`: checked against `cic_acct_do`
  - request `user, users[], role, org, note, ext[], bulk_decision, major, major_other, grad_year, title, confirm, to, alumni_ok, sub, e_title, e_company, e_location, e_term, e_pay, e_note, email`: the action's fields
  - user-meta `cic_req_role, cic_status`: for the bulk approvals
- Writes:
  - user-meta `cic_status`: `edit`: `pending` or `approved` with the role
  - user-meta `cic_major, cic_major_other, cic_grad_year, cic_title`: `edit`
  - user-meta `cic_org`: `edit` with "—": deleted
  - user-meta `cic_2fa, cic_2fa_secret, cic_2fa_step`: `reset_2fa`: deleted
  - option `cic_policy_version`: `reagree`: `wp_date( 'Y-m-d-His' )`
  - post-meta `cic_status`: `sub_close`: `closed`
  - other `the account's role`: `edit`: `set_role`
  - other `the account`: `delete`: `wp_delete_user`
  - table `wp_cic_log`: `role_changed`, `org_left`, `details_changed`, `settings`, `job_closed`, `2fa_reset`, through `cic_log`
  - transient `cic_flash_<user ID>`: `orgs_move` only, through `cic_flash`
- Sends:
  - redirect `Accounts › All accounts`: after `delete`, with `msg=deleted`
  - redirect `Accounts › Organizations`: after `orgs_move`, with `move=1` when it failed
  - email `the account, Employer Partner, listing, job or proposal decision, and the invitation`: sent by the functions it calls, not here
- Assumes:
  - Only `manage_options` gets past the first line; a bad nonce stops at `check_admin_referer`.
  - Every refusal except `list_approve` and `list_decline` is handed back as plain text, the same as a success.
  - `edit` changes the role without any email and without `cic_approved_at`; it does nothing for an Administrator or a missing account and then returns `''`.
  - An unknown action, `sub_close` on a non-job and `reset_2fa` on a NetID account return `''`.

Known quirks:

- **bug, open** (`accounts-refusals-shown-as-success`, found batch 3 (Accounts)): Most refused decisions come back as plain text, so the admin_init code in admin-menu.php shows them in a green success notice. Only a refused decision on a request to be Listed comes back as a WP_Error and shows in red.

  Example: approving a partner with no organization chosen makes `cic_acct_decide` return `WP_Error( 'Choose the organization they belong to.' )`. `cic_accounts_actions` turns it into a string, and admin-menu.php flashes it as a success. The function's own docblock says it returns a WP_Error when a decision was refused, which is true only for `list_approve` and `list_decline`, so it is also a comment mismatch.

  Evidence: careers-industry-core/inc/accounts/admin.php:144 (docblock: 'a WP_Error when a decision was refused'), :158, :273, :294, :303, :317 (the error is turned into its message string) vs :285 (the WP_Error is kept); careers-industry-core/inc/admin-menu.php:270-278 (is_wp_error -> cic_flash(false); any other non-empty value -> cic_flash(true)).
- **question, open** (`edit-role-skips-approval-facts`, found batch 3 (Accounts)): Edit details can move an account from Pending (waiting, declined, suspended or removed) to an approved role, with status 'approved', without setting cic_approved_at and without an organization for Employer or Community Partner, unlike cic_acct_decide.

  An account approved this way is missing from the Reports measures and from the dashboard's "new accounts" count, and a partner can hold `ci_employer` with no organization. A suspended or removed account moved back this way also keeps its `cic_prev_role`, which Reactivate (`cic_acct_suspend`) deletes and `cic_expo_kind` still reads. The screen says the change sends no email, so the silence is intended. The missing facts may not be.

  Evidence: careers-industry-core/inc/accounts/admin.php:212-219; careers-industry-core/inc/accounts/core.php:718-730 (cic_acct_decide requires an organization for partner roles and sets cic_approved_at); careers-industry-core/inc/accounts/reports.php:422 and careers-industry-core/inc/accounts/dashboard.php:211 (count by cic_approved_at).
- **bug, open** (`move-member-keeps-list-request`, found batch 3 (Accounts)): When staff move a Member straight to a different organization, the Member's waiting request to list the old organization is kept, so approving it later emails someone who no longer belongs to it.

  Only the "no organization" branch and `cic_org_remove_member` drop the request ("nobody to tell any more"). `cic_org_link` only writes `cic_org` and the log. `cic_org_list_req_drop`'s docblock says a request for an organization they left is removed "so nobody should be emailed about it on their behalf", and `cic_org_list_decide` emails the request's `by`. Calling `cic_org_list_req_drop( (int) $uid, $was )` in the move branch too (when `$was`) would match the stated rule. The e2e test "a Member who leaves takes their waiting request with them" unlinks rather than moves, so it doesn't catch this.

  Evidence: careers-industry-core/inc/accounts/admin.php:230-238 (`if ( $org && $org !== $was … ) { cic_org_link( $uid, $org ); } elseif ( ! $org && $was ) { …; cic_org_list_req_drop( (int) $uid, $was ); … }`); orgs.php:126-129 (cic_org_link), orgs.php:138-139 (cic_org_remove_member drops it); org-public.php:461-464 (cic_org_list_req_drop docblock), org-public.php:671-684 (cic_org_list_decide emails `by`).

## `cic_pending_users`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_pending_users`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_pending_users` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Finds the accounts waiting for a first decision: the oldest 500 that are Pending and not declined, suspended or removed.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_count`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
- Reads:
  - user-meta `cic_status`: `pending` or missing
  - other `users with the role `ci_pending``: `get_users`, oldest 500 by registration
- Assumes:
  - Returns at most 500 accounts and says nothing about the rest.
  - An account that is `declined`, `unverified`, `suspended` or `removed` is left out by its `cic_status`.

## `cic_emp_requests`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_emp_requests`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_emp_requests` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Finds the Alumni accounts asking to become Employer Partners whose request is still waiting.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_count`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
- Reads:
  - other `users with the role `ci_alumni``: `get_users`, up to 500 that have `cic_emp_req`
  - user-meta `cic_emp_req`: kept when its `status` is `pending`
- Assumes:
  - The 500 limit applies before the filter, so it counts alumni with any request, not only waiting ones.

## `cic_pending_subs`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_pending_subs`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_pending_subs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Finds the jobs, or the proposals, waiting for a decision: up to 200 IDs, oldest first.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_count`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
- Reads:
  - post `ci_job_sub or ci_proposal`: the type given, any post status but `trash` and `auto-draft`, up to 200 IDs, oldest first
  - post-meta `cic_status`: `pending`

## `cic_pending_count`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_pending_count`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_pending_count` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Counts everything waiting for a decision: accounts, Employer Partner requests, jobs, proposals and requests to be Listed.

- Runs when:
  - call `careers-industry-core/inc/admin-menu.php`: the `admin_menu` code, for the count beside Accounts, kept in the transient `cic_menu_counts` for a minute
- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_users`
  - `careers-industry-core/inc/accounts/admin.php#cic_emp_requests`
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_subs`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Assumes:
  - Each list is read in full to be counted, each capped (500, 500, 200, 200, 200).

## `cic_members_by_org`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_members_by_org`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_members_by_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Lists every account linked to a Partner Organization, grouped by organization, with one query.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_orgs`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
- Reads:
  - table `wp_usermeta`: rows with the key `cic_org`, joined to `wp_users` for `ID` and `display_name`
- Assumes:
  - Lists every account with `cic_org`, whatever its role or status, including suspended and removed ones.
  - Keys are organization IDs as whole numbers; it does not check they are still `ci_org` posts.

## `cic_count_by_org`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_count_by_org`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_count_by_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Counts how many posts of one type each Partner Organization has, with one query.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_orgs`
- Reads:
  - table `wp_postmeta`: rows with the key `cic_org`, joined to `wp_posts` of the given type, not `trash` or `auto-draft`
- Assumes:
  - An organization with none of that type is missing from the result, not 0.

## `cic_role_choices`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_role_choices`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_role_choices` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Says which roles an account may be given on its page: Student or Faculty for a NetID account, the partner and alumni roles for a partner or alumni account, and all five for any other account.

- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
- Reads:
  - user-meta `cic_ext`: through `cic_is_external`
- Assumes:
  - A login ending `@illinois.edu` (any case) is a NetID account: Student or Faculty only.
  - Any other non-external account gets all five roles; `pending` is added by the callers.

## `cic_acct_url`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_acct_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Makes the address of the Accounts screen, with any extra settings added to it.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_invites`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_orgs`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
  - `careers-industry-core/inc/accounts/admin.php#cic_log_table`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_declined`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_emp`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_external`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_netid`
  - `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_links`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
  - `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
  - `careers-industry-core/inc/admin-menu.php#cic_content_page`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Assumes:
  - PURE apart from `admin_url`: `admin.php?page=cic-accounts` plus `$args`, not escaped.

## `cic_fmt_time`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_fmt_time` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Prints a moment kept as a timestamp the way the staff screens show dates, like "Mar 4, 2027 2:30 pm", in the site's time zone.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_declined`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_jobs`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_props`
  - `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
- Assumes:
  - `''` for an empty or 0 timestamp; otherwise `M j, Y g:i a` in the site's time zone.

## `cic_fmt_mysql`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_fmt_mysql`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/helpers/#fn-cic_fmt_mysql` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/helpers.mdx`)

Prints a time kept in the database as UTC text the same way as cic_fmt_time, in the site's time zone.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_invites`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_log_table`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_external`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_netid`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
- Assumes:
  - The text is a UTC `Y-m-d H:i:s` time; `''` when empty.

## `cic_accounts_orgs`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_orgs`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/orgs-jobs-invites/#fn-cic_accounts_orgs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/orgs-jobs-invites.mdx`)

Draws the Organizations tab: a table of every Partner Organization with its type, domains, Members, jobs, proposals, whether it is Listed and whether it is In the Strip.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: an organization's row says Listed and ✓
- Calls:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_count_by_org`
  - `careers-industry-core/inc/accounts/admin.php#cic_members_by_org`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Reads:
  - request `move`: shows the move screen instead
  - post-meta `cic_org_listed, cic_org_list_req, cic_org_strip`
- Sends:
  - output `the Organizations tab`

## `cic_accounts_subs`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/orgs-jobs-invites/#fn-cic_accounts_subs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/orgs-jobs-invites.mdx`)

Draws the Jobs and proposals tab: up to 200 jobs with their status and a Close button for each live one, then up to 200 proposals with their details.

- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
  - `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Reads:
  - post `ci_job_sub`: up to 200, any status
  - post `ci_proposal`: up to 200, any status
- Sends:
  - output `the Jobs and proposals tab`: a `sub_close` form for each live job

## `cic_accounts_invites`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_invites`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/orgs-jobs-invites/#fn-cic_accounts_invites` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/orgs-jobs-invites.mdx`)

Draws the Invitations tab: a form to invite someone, and the newest 300 invitations with who sent them and how far each got.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_mysql`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Reads:
  - table `wp_cic_invites`: the newest 300
- Sends:
  - output `the Invitations tab`: the `invite` form and the table
- Assumes:
  - Expired is worked out on display: `sent` and older than `CIC_INVITE_DAYS`; the row is not changed.

## `cic_accounts_page`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_accounts_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Draws Careers & Industry › Accounts: any message, the Preview mode notice, the row of tabs, and the tab or account that was chosen.

- Runs when:
  - admin `Careers & Industry › Accounts`: `add_submenu_page` for `cic-accounts` in admin-menu.php
  - test `tests/e2e/specs/06-admin.spec.js`: opens the page and each of its tabs
- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
  - `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_count`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_orgs`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_invites`
  - `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_admins`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `tab, user, msg`: from the address
  - option `cic_acct`: `live`, through `cic_acct_opts`
- Sends:
  - output `the Accounts page`: notices, the seven tabs, and the chosen tab or account
- Assumes:
  - It prints nothing for a user without `manage_options`.
  - An unknown tab draws the Review queue.

## `cic_acct_row_meta`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_acct_row_meta`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_acct_row_meta` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Writes one line saying what a person chose when they set up their account: their role and, for a student, their major and class; for a partner, their title and organization; for an alum, their program and year.

- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_external`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_netid`
- Reads:
  - user-meta `cic_req_role, cic_alum_program, cic_alum_year, cic_title, cic_org_name, cic_personal_email, cic_grad_year`
- Assumes:
  - Returns escaped HTML.

## `cic_accounts_queue`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_accounts_queue` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Draws the Review queue: each section that has something waiting, in a set order, then the declined requests.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_users`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/accounts/admin.php#cic_emp_requests`
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_subs`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_external`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_emp`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_listing`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_jobs`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_props`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_netid`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_declined`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Sends:
  - output `the Review queue`: "All caught up." when every list is empty, then each non-empty section and the declined list

## `cic_org_select`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_org_select`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_org_select` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Builds a drop-down list of every Partner Organization, with an extra first choice to create a new one from the name the person typed.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_emp`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_external`
- Reads:
  - post `ci_org`: every organization, through `cic_orgs_all`
- Assumes:
  - The `new` choice appears only when `$typed` is not empty, and is chosen when `$selected` is 0.

## `cic_queue_external`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_queue_external`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_queue_external` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Draws the Review queue's "Partner and alumni accounts" section: a row per person with a role, an organization, a note and Approve and Decline, and with two or more people, buttons to decide on the ticked ones together.

- Runs when:
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: ticks two partners and presses Approve selected
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_row_meta`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_mysql`
  - `careers-industry-core/inc/accounts/admin.php#cic_org_select`
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Reads:
  - user-meta `cic_req_role, cic_personal_email, cic_invite_org, cic_invited_by, cic_org_name`
- Sends:
  - output `the partner and alumni section`: a form per row (nonce `cic_acct_do`), and with two or more people the `bulk_ext` form and its script
- Assumes:
  - The bulk form works only with JavaScript: its `submit` listener copies each ticked row's `role`, `org` and `note` into `ext[<ID>][…]` fields.

## `cic_queue_emp`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_queue_emp`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_queue_emp` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Draws the Review queue's "Alumni asking to be Employer Partners" section: who they are, where they work, and an organization, a note, Approve and Decline.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_org_select`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Reads:
  - user-meta `cic_emp_req`
- Sends:
  - output `the Employer Partner requests section`: a form per alum with `emp_approve` and `emp_decline`

## `cic_queue_listing`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_queue_listing`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_queue_listing` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Draws the Review queue's "Asking to be listed" section: each Partner Organization a Member asked to have Listed, who asked and when, and Approve and Decline.

- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Reads:
  - post `ci_org`: its title, status and edit link
- Sends:
  - output `the Asking to be listed section`: a form per organization with `list_approve` and `list_decline`; Enter in the note is ignored

## `cic_queue_jobs`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_queue_jobs`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_queue_jobs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Draws the Review queue's "Jobs" section: a card for each waiting job, with its wording in boxes staff can tidy, and Approve and post or Decline.

- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Sends:
  - output `the Jobs section`: a card form per job with editable `e_` fields, `sub_approve` and `sub_decline`

## `cic_queue_props`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_queue_props`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_queue_props` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Draws the Review queue's "Events and proposals" section: a card for each waiting proposal with its details, and Accept or Decline.

- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Sends:
  - output `the Events and proposals section`: a card form per proposal with `sub_approve` (Accept) and `sub_decline`

## `cic_queue_netid`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_queue_netid`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_queue_netid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Draws the Review queue's "NetID accounts" section: a row per student or faculty member with a role, a note, Approve and Decline, and a button to approve the ticked ones with the role each chose.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_row_meta`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_mysql`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Reads:
  - user-meta `cic_req_role`
- Sends:
  - output `the NetID accounts section`: the `cic-bulk` form (shown with a button only for two or more finished), tick boxes as `users[]`, and a form per row

## `cic_queue_declined`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_queue_declined`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/review-queue/#fn-cic_queue_declined` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/review-queue.mdx`)

Lists up to 100 declined requests, each linked to its page, with when it was declined.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
- Reads:
  - user-meta `cic_status`: `declined`, with the role `ci_pending`, up to 100
  - user-meta `cic_declined_at`
- Sends:
  - output `the Declined list`: nothing when there are none

## `cic_signups_page`

- Id: `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
- Page: `/codebase/careers-industry-core/inc/accounts/admin/signups/#fn-cic_signups_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/admin/signups.mdx`)

Draws Events › Sign-ups and check-in: the upcoming Events with their counts, or, for one Event, its people with a Check in button each. A check-in sent from that screen is saved first.

- Runs when:
  - admin `Events › Sign-ups and check-in`: the `signups` tab of the `cic-events` screen
  - test `tests/e2e/specs/33-site-events.spec.js`: an Event with a password is still listed
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_checkin`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_event`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_people`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
  - `careers-industry-core/inc/events.php#cic_events_for_site`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_events_hub`
- Reads:
  - request `key, ts`: which Event
  - request `cic_checkin, undo, _wpnonce`: a check-in form, nonce `cic_checkin`
  - table `wp_cic_signups`: the Event's title when it is no longer upcoming
- Writes:
  - table `wp_cic_signups`: `checked_in`, through `cic_signup_checkin`
  - table `wp_cic_log`: `checked_in` on each check-in, through `cic_signup_checkin`
- Sends:
  - output `the Sign-ups and check-in tab`: the list of upcoming Events, or one Event's people with check-in forms and the CSV link (nonce `cic_signups_csv`)
- Assumes:
  - It prints nothing for a user without `manage_options`.
  - The check-in is saved while the page is drawn; it does not check that the sign-up belongs to the Event on screen.
  - The check-in form is handled while the page is drawn, not redirected, so refreshing after Check in sends it again and saves a new time.

Known quirks:

- **question, open** (`checkin-resubmits-on-refresh`, found batch 3 (Accounts)): The Check in and Undo forms are handled while the page is drawn, not redirected with a one-time notice like the other staff forms. Refreshing the page after Check in sends the form again, saves a new check-in time and writes another checked_in log line.

  It does little harm, since the person stays checked in, but the time changes and the log gets a duplicate line.

  Evidence: careers-industry-core/inc/accounts/admin.php:1048-1050 (handled in the page, no redirect); careers-industry-core/inc/accounts/signups.php:730-733 (overwrites checked_in, logs again); careers-industry-core/inc/helpers.php:276-279 and careers-industry-core/inc/admin-menu.php:261-264 (the 1.21.0 pattern that stops a refresh from repeating an action).
