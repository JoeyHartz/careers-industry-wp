# careers-industry-core/inc/accounts/signin.php

Signing in with a NetID through Illinois Login, where people land after signing in and out, who may open the WordPress dashboard, and the account facts every page of the site receives.

Students and faculty sign in with their NetID, their university sign-in name. The site doesn't check the password itself. A separate plugin, the WordPress Shibboleth plugin, sends them to the university's Illinois Login page and back. The first time a NetID signs in, that plugin makes a WordPress account for it.

Page: `/codebase/careers-industry-core/inc/accounts/signin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Documented: 8. With facts: 8.

## `cic_netid_analytics`

- Id: `careers-industry-core/inc/accounts/signin.php#cic_netid_analytics`
- Page: `/codebase/careers-industry-core/inc/accounts/signin/#fn-cic_netid_analytics` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Queues the analytics event `account_created` for a new NetID account, once per account, and not when staff or someone else is signed in.

- Runs when:
  - hook `user_register`: through a closure in this file, right after it logs `account_created`
  - hook `set_user_role`: through a closure in this file, right after it logs `account_created`
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_capture`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - other `analytics event `account_created``: `via` `netid`; queued once per account in a request, not from wp-admin and not while another person is signed in
- Assumes:
  - The caller has just logged `account_created` for this account. A static list of IDs keeps both hooks from sending it twice in one request.

## `cic_netid_login_url`

- Id: `careers-industry-core/inc/accounts/signin.php#cic_netid_login_url`
- Page: `/codebase/careers-industry-core/inc/accounts/signin/#fn-cic_netid_login_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Makes the address that starts a NetID sign-in through Illinois Login and comes back to a page of your choice, the account page unless you say otherwise.

- Runs when:
  - filter `login_message`: through a closure in this file (added with `add_action`), for the NetID link above WordPress's sign-in form when the address has no `action`
- Calls:
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
- Called by:
  - `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
- Assumes:
  - The Shibboleth plugin answers `wp-login.php?action=shibboleth` and returns to `redirect_to`; `$to` is encoded once with `rawurlencode`, since `add_query_arg` does not encode values.
  - An empty `$to` means the account page.

## `cic_account_url`

- Id: `careers-industry-core/inc/accounts/signin.php#cic_account_url`
- Page: `/codebase/careers-industry-core/inc/accounts/signin/#fn-cic_account_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Gives the address of the account page, where signed-in people see and change everything that is theirs.

- Runs when:
  - filter `login_redirect`: through a closure in this file (priority 20): where everyone but Administrators lands after signing in
  - hook `admin_init`: through a closure in this file: where someone without `manage_options` or `edit_posts` is sent from the dashboard
  - test `dev/checks.php`: lifted so `cic_signup_mail_args` can be checked
- Calls:
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_event`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
  - `careers-industry-core/inc/accounts/signin.php#cic_netid_login_url`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
- Reads:
  - option `ci_pages`: through the theme's `ci_page_url`, for the `account` page; `/account/` when the theme is not active

Known quirks:

- **comment-mismatch, open** (`signin-dashboard-open-to-edit-posts`, found batch 3 (Accounts)): The file header and the `admin_init` comment say only Administrators reach the WordPress dashboard, but the code also lets in anyone with `edit_posts` (WordPress's Editor, Author and Contributor roles), and shows them the admin bar; yet `login_redirect` still sends those accounts to the account page after sign-in, because it only spares `manage_options`.

  The note sits on `cic_account_url`, the redirect target, because the hook functions are anonymous. No role this plugin creates has `edit_posts`. perms.php's file header makes the same claim. Question for the owner: is the `edit_posts` allowance intended (then fix the comments), and should an Editor land on the dashboard after signing in?

  Evidence: careers-industry-core/inc/accounts/signin.php:4 and 121 (comments), 128 (`current_user_can( 'manage_options' ) || current_user_can( 'edit_posts' )`), 142 (admin bar), 108 (login_redirect uses cic_is_admin_user = manage_options, careers-industry-core/inc/accounts/core.php:241-242); core.php:123-125; careers-industry-core/inc/admin-menu.php:57 (menus for edit_posts) and careers-industry-core/inc/helpers.php:257-258 (mentions Editors and Authors).

## `cic_signin_url`

- Id: `careers-industry-core/inc/accounts/signin.php#cic_signin_url`
- Page: `/codebase/careers-industry-core/inc/accounts/signin/#fn-cic_signin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Gives the address of the site's own Sign in page, where students choose NetID and partners and alumni sign in with an email and password.

- Runs when:
  - filter `authenticate`: through a closure in external.php: a partner or alum on WordPress's sign-in form is pointed to the Sign in page
  - filter `lostpassword_errors`: through a closure in external.php: partners and alumni reset their password on the Sign in page
  - hook `template_redirect`: through closures in external.php (email-confirm and two-step reset links) and files.php (a signed-out visitor asking for a private file)
  - rest `POST /ci/v1/auth/join`: through the route callback in external.php, for the `signin_already_have` email
  - rest `POST /ci/v1/auth/forgot`: through the route callback in external.php, for the reset link in the password-reset email
- Calls:
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_wp_reset_redirect`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
- Reads:
  - option `ci_pages`: through the theme's `ci_page_url`, for the `signin` page; `/sign-in/` when the theme is not active

## `cic_shib_active`

- Id: `careers-industry-core/inc/accounts/signin.php#cic_shib_active`
- Page: `/codebase/careers-industry-core/inc/accounts/signin/#fn-cic_shib_active` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Says whether the Shibboleth plugin, which runs Illinois Login, is switched on.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
- Assumes:
  - Only asks whether `shibboleth_authenticate_user` or `shibboleth_session_active` is defined: an active but unconfigured Shibboleth plugin counts as active.

## `cic_is_netid_signup`

- Id: `careers-industry-core/inc/accounts/signin.php#cic_is_netid_signup`
- Page: `/codebase/careers-industry-core/inc/accounts/signin/#fn-cic_is_netid_signup` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Says whether a new account is a NetID account, so WordPress's "new user" emails can be left out for it.

- Runs when:
  - filter `wp_send_new_user_notification_to_admin`: through a closure in this file, which returns false when this says yes
  - filter `wp_send_new_user_notification_to_user`: through a closure in this file, which returns false when this says yes
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - `$user` is a `WP_User`. Yes for the `ci_pending` role, or for a non-Administrator whose `user_login` ends in `@illinois.edu` (the Shibboleth plugin asks before it sets the role).

## `cic_me_front`

- Id: `careers-industry-core/inc/accounts/signin.php#cic_me_front`
- Page: `/codebase/careers-industry-core/inc/accounts/signin/#fn-cic_me_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Gathers the facts about the signed-in person that the site's scripts need on every page: who they are, what kind of account they have, what they saved and signed up for, and what they may do.

- Runs when:
  - page-load `every theme page`: through the theme's `ci_front_data` (careers-industry/inc/setup.php), printed as `window.CI.me` before `site.js`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_map`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/orgs.php#cic_is_alum_employer`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - other `the signed-in user`: `wp_get_current_user()`: ID, display name, first name, email, roles
  - user-meta `cic_org_name`: for `org` when no Organization is linked
  - user-meta `cic_alum_company`: for `org`, after `cic_org_name`
  - user-meta `cic_major`: added to `careerInterests`
  - user-meta `cic_saved`
  - user-meta `cic_apps`: for `tracked` and `trackedIds`
  - table `wp_cic_signups`: through `cic_signup_map`
- Assumes:
  - Returns null for a visitor who is not signed in.
  - Each call into another accounts file is guarded by `function_exists`, with a simpler stand-in (for `canTrack` and `canEvents`) when it is missing.
  - The result is printed into the person's own page, so it must hold nothing they may not see.

## `cic_acct_front`

- Id: `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
- Page: `/codebase/careers-industry-core/inc/accounts/signin/#fn-cic_acct_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/signin.mdx`)

Gathers the settings and addresses the site's scripts need for signing in and for accounts: whether accounts are shown, whether Coming Soon mode is on, the sign-in, sign-out and account addresses, and the rules for joining.

- Runs when:
  - page-load `every theme page`: through the theme's `ci_front_data` (careers-industry/inc/setup.php), printed as `window.CI.acct`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_visible`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/accounts/signin.php#cic_netid_login_url`
  - `careers-industry-core/inc/accounts/external.php#cic_join_url`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_open`
  - `careers-industry-core/inc/accounts/external.php#cic_turnstile_ready`
  - `careers-industry-core/inc/accounts/external.php#cic_password_rules`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
  - `careers-industry-core/inc/accounts/signin.php#cic_signin_url`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_url`
  - `careers-industry-core/inc/accounts/signin.php#cic_shib_active`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_on`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - option `cic_acct`: `live`, through `cic_acct_opts`, and `soon`, through `cic_soon_on`
  - global `CIC_TS_SITEKEY`: the bot check's public key, only when `cic_turnstile_ready()`
  - global `CIC_EXT_ROLES`: when defined
  - global `CIC_ACCT_MAJORS`
- Assumes:
  - Everything in it is public: it is printed into every page for every visitor.
  - Functions from `external.php` are guarded by `function_exists`, so a missing file gives empty values.
