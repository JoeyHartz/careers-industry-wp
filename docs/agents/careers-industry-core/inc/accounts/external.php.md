# careers-industry-core/inc/accounts/external.php

The first part of external.php. Whether an account is a partner's or an alum's, the Join page's address, system emails, the check that a form came from a person, and the password rules.

Page: `/codebase/careers-industry-core/inc/accounts/external/basics/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Documented: 40. With facts: 40.

## `cic_is_external`

- Id: `careers-industry-core/inc/accounts/external.php#cic_is_external`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_is_external` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Says whether an account is a partner's or an alum's: one made with an email and password on the Join page, rather than a NetID.

- Runs when:
  - hook `template_redirect`: the email confirmation link and the two-step reset link, in this file
  - filter `authenticate`: priority 100, in this file
  - filter `wp_is_application_passwords_available_for_user`
  - filter `lostpassword_errors`
  - rest `POST /ci/v1/auth/resend`: from the route callback
  - rest `POST /ci/v1/auth/reset`: from the route callback
  - rest `POST /ci/v1/me/password`: from the route callback
  - rest `POST /ci/v1/me/2fa`: from the route callback
  - rest `POST /ci/v1/auth/signin`: after the password is right, to turn away staff and NetID accounts
  - rest `POST /ci/v1/me/onboard`: in `careers-industry-core/inc/accounts/rest.php`
  - hook `profile_update`: in `careers-industry-core/inc/accounts/manage.php`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_row_meta`
  - `careers-industry-core/inc/accounts/admin.php#cic_role_choices`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_wp_reset_redirect`
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_visible`
- Reads:
  - user-meta `cic_ext`
- Assumes:
  - Returns a boolean: `true` only when the account exists and its `cic_ext` meta is truthy.

## `cic_join_url`

- Id: `careers-industry-core/inc/accounts/external.php#cic_join_url`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_join_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Makes the address of the Join page, with any extra parts added, like an invitation.

- Calls:
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
- Assumes:
  - Falls back to `home_url( '/join/' )` when the theme (and `ci_page_url`) is not loaded.

## `cic_ext_open`

- Id: `careers-industry-core/inc/accounts/external.php#cic_ext_open`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_ext_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Says whether anyone can use the Join page, or only people with an invitation.

- Runs when:
  - rest `POST /ci/v1/auth/join`: refuses with 403 `cic_closed` when closed and there is no invitation
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
- Called by:
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
- Reads:
  - option `cic_acct`: its `external` key, default 0

## `cic_mail_system`

- Id: `careers-industry-core/inc/accounts/external.php#cic_mail_system`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_mail_system` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Sends one of the site's system emails, like a sign-in code, as an HTML email in the site's design.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_mail_wrap`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_run`
  - `careers-industry-core/inc/emails.php#cic_email`
- Sends:
  - email `any system email`: `wp_mail` with only a Content-Type header: no From or Reply-To, so the sender is WordPress's default unless a mail plugin or a `wp_mail_from` filter outside this repository sets one

Known quirks:

- **question, open** (`system-emails-reply-without-reply-to`, found batch 3 (Accounts)): Several system emails tell the owner to "reply to this email", but `cic_mail_system` sets no From or Reply-To header. A reply goes to whatever sender WordPress or a mail plugin on the server uses, which may not reach Industry Relations.

  `cic_mail_system` passes only `Content-Type` to `wp_mail`, and nothing in the repository filters `wp_mail_from`. Without a mail plugin that forces a From address, WordPress's default sender is used. (The dashboard recommends an SMTP plugin such as WP Mail SMTP, which may set one.) `signin_password_changed`, `signin_password_changed_account`, `signin_2fa_changed` and `signin_2fa_was_reset` all ask the owner to reply if it wasn't them, and all are sent with `system => true`. Only `signin_2fa_was_reset` also gives an address (`{ir_email}`).

  Evidence: careers-industry-core/inc/accounts/external.php:38-40 (cic_mail_system); external.php:524, 817, 833, 843 (the bodies that say to reply); careers-industry-core/inc/emails.php:155-156 (system emails go to cic_mail_system); careers-industry-core/inc/helpers.php:133-138 (cic_mail adds From, cic_mail_system doesn't); careers-industry-core/inc/admin-menu.php:477; grep for wp_mail_from finds nothing.

## `cic_mail_h`

- Id: `careers-industry-core/inc/accounts/external.php#cic_mail_h`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_mail_h` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Wraps some text as a large heading for an email.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

Known quirks:

- **dead-code, open** (`mail-heading-helper-unused`, found batch 3 (Accounts)): `cic_mail_h` is never called. The emails get their headings from a paragraph that starts with `# `, which `emails.php` styles the same way.

  Evidence: grep for `cic_mail_h` across careers-industry, careers-industry-core, dev, tests and tools finds only its definition at careers-industry-core/inc/accounts/external.php:41. careers-industry-core/inc/emails.php:121-122 makes the identical heading.

## `cic_mail_p`

- Id: `careers-industry-core/inc/accounts/external.php#cic_mail_p`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_mail_p` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Wraps some text as a paragraph for an email.

- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
- Facts: checked, nothing to record.

## `cic_turnstile_ready`

- Id: `careers-industry-core/inc/accounts/external.php#cic_turnstile_ready`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_turnstile_ready` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Says whether Cloudflare Turnstile, the robot check, is set up: whether its secret key is in the site's settings file.

- Runs when:
  - hook `wp_enqueue_scripts`: in `careers-industry/inc/setup.php`, to load Cloudflare's script on the sign-in and join pages
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/accounts/external.php#cic_turnstile_check`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
- Reads:
  - other `CI_TURNSTILE_SECRET`: a constant defined in `wp-config.php`

## `cic_bot_check`

- Id: `careers-industry-core/inc/accounts/external.php#cic_bot_check`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_bot_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Checks that a form was sent by a person, not a program: the hidden trap field must be empty, this connection must not have sent too many, and the Turnstile check must pass.

- Runs when:
  - rest `POST /ci/v1/auth/join`: bucket `join`, 8 an hour
  - rest `POST /ci/v1/auth/resend`: bucket `resend`, 6 an hour, no Turnstile
  - rest `POST /ci/v1/auth/signin`: bucket `signin`, 30 an hour
  - rest `POST /ci/v1/auth/forgot`: bucket `forgot`, 6 an hour
  - rest `POST /ci/v1/auth/reset`: bucket `reset`, 10 an hour
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
  - `careers-industry-core/inc/accounts/external.php#cic_turnstile_check`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `website`: the hidden trap field
- Writes:
  - transient `cic_rl_<bucket>_<md5 of the client address>`: through `cic_rate_ok`, for an hour
- Sends:
  - response `WP_Error 400 `cic_bot` or 429 `cic_rate``: returned for the route to send
- Assumes:
  - The limit is per connection (client address), not per account.

## `cic_turnstile_check`

- Id: `careers-industry-core/inc/accounts/external.php#cic_turnstile_check`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_turnstile_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Asks Cloudflare whether the Turnstile answer sent with a form is real and was solved on this site.

- Runs when:
  - rest `POST /ci/v1/advising/request`: in `careers-industry-core/inc/advising.php`, only for visitors not signed in
  - rest `POST /ci/v1/inquiry`: in `careers-industry-core/inc/contact.php`, only for visitors not signed in
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`: in `careers-industry-core/inc/reviews/reviewers.php`
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_turnstile_ready`
  - `careers-industry-core/inc/helpers.php#cic_client_ip`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_bot_check`
- Reads:
  - request `turnstile`
  - other `CI_TURNSTILE_SECRET`: constant in `wp-config.php`
- Sends:
  - http `POST https://challenges.cloudflare.com/turnstile/v0/siteverify`: 10-second timeout
  - response `WP_Error 400 `cic_bot``: returned; with `fields.turnstile` when no answer was sent
- Assumes:
  - Passes (returns `true`) when no secret key is set, or when Cloudflare can't be reached.
  - An answer Cloudflare says was solved on another host is refused.

## `cic_password_rules`

- Id: `careers-industry-core/inc/accounts/external.php#cic_password_rules`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_password_rules` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Gives the password rules: at least 12 characters, with a capital letter, a lowercase letter, a number and a symbol.

- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_password_problem`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
- Sends:
  - event `cic_password_rules`: a filter; nothing in the repository adds to it

## `cic_password_problem`

- Id: `careers-industry-core/inc/accounts/external.php#cic_password_problem`
- Page: `/codebase/careers-industry-core/inc/accounts/external/basics/#fn-cic_password_problem` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/basics.mdx`)

Checks a new password against the rules and says what it is missing, in one sentence, or that it contains the email address.

- Runs when:
  - rest `POST /ci/v1/auth/join`: from the route callback
  - rest `POST /ci/v1/auth/reset`: from the route callback
  - rest `POST /ci/v1/me/password`: from the route callback
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_password_rules`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Any character that is not a letter or a digit, a space included, counts as the symbol.
  - The email check applies only when the part before `@` is 4 characters or more, and only after the character rules pass.

Known quirks:

- **question, open** (`password-symbol-rule-counts-space`, found batch 3 (Accounts)): The symbol rule accepts any character that is not a letter or a digit, so a space (or an emoji) counts as "a symbol". The section comment says the rules match Password Policy Manager's defaults, and nothing in the repository can confirm that.

  Evidence: careers-industry-core/inc/accounts/external.php:100 (comment), 129 (`/[^\p{L}\d]/u`).

## `cic_link_make`

- Id: `careers-industry-core/inc/accounts/external.php#cic_link_make`
- Page: `/codebase/careers-industry-core/inc/accounts/external/links-and-joining/#fn-cic_link_make` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/links-and-joining.mdx`)

Makes a new one-time link's token, stores its hash and when it stops working, and hands the token back to go in an email.

- Runs when:
  - rest `POST /ci/v1/auth/lost-2fa`: purpose `2fa`, 30 minutes
  - rest `POST /ci/v1/auth/forgot`: purpose `pw`, `CIC_PW_LINK_TTL`
  - rest `POST /ci/v1/me/emp-request`: in `careers-industry-core/inc/accounts/orgs.php`, purpose `empmail`
- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`
  - `careers-industry-core/inc/accounts/external.php#cic_send_verify_email`
- Reads:
  - other `auth salt`: `wp_salt( 'auth' )`, for the token's HMAC
- Writes:
  - user-meta `cic_link_<purpose>`: `h` (HMAC-SHA256 of the token), `exp`, plus `$more`; replaces any earlier link of that purpose

Known quirks:

- **comment-mismatch, open** (`link-section-comment-reset-30-min`, found batch 3 (Accounts)): The section comment above the one-time link functions says a password reset link lasts 30 minutes, but reset links last `CIC_PW_LINK_TTL`, which is 2 hours.

  The comment reads "One-time links (email verification 24 h, 2FA reset 30 min, password reset 30 min)". `/auth/forgot` calls `cic_link_make( $u->ID, 'pw', CIC_PW_LINK_TTL )`, and `dev/checks.php` checks that `CIC_PW_LINK_TTL` is 7200. The `/auth/forgot` route's comment ("2 hours, works once") and the email `signin_password_reset` ("The link works once, for 2 hours.") agree with the constant, whose own comment explains the 2 hours (long enough to arrive through the mail queue). The 24 h and 2FA 30 min parts of the section comment are right.

  Evidence: careers-industry-core/inc/accounts/external.php:300 (comment), 315 (CIC_PW_LINK_TTL = 2 hours), 798 (email body), 1330 (cic_link_make with CIC_PW_LINK_TTL); dev/checks.php:2415.
- **question, open** (`reset-link-can-expire-in-mail-queue`, found batch 9 (Learn lessons: parts 1–4 and 6)): A password reset link lasts 2 hours from when `/auth/forgot` makes it, but its email waits in the mail queue until WP-Cron runs. On a site with no visits and no server cron, the email can arrive after the link has expired.

  `/auth/forgot` (an anonymous route callback) calls `cic_link_make( $u->ID, 'pw', CIC_PW_LINK_TTL )`, which sets `exp` to time() + 2 hours, then queues `signin_password_reset` with `cic_email_queue`. The constant's comment says 2 hours is "long enough to arrive through the mail queue behind other mail", which holds only while WP-Cron runs. The plugin README calls a server cron optional unless `DISABLE_WP_CRON` is set ("makes the timing exact on a site that gets very little traffic"). Worth asking whether low-traffic hours (overnight) matter here.

  Evidence: careers-industry-core/inc/accounts/external.php:302-315 (cic_link_make, CIC_PW_LINK_TTL), 1329-1346 (/auth/forgot queues the email); careers-industry-core/inc/accounts/core.php:493-510 (cic_acct_mailq every 5 minutes via WP-Cron); careers-industry-core/README.md:251.

## `cic_pw_link_keep`

- Id: `careers-industry-core/inc/accounts/external.php#cic_pw_link_keep`
- Page: `/codebase/careers-industry-core/inc/accounts/external/links-and-joining/#fn-cic_pw_link_keep` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/links-and-joining.mdx`)

Decides whether asking for a password reset again keeps the link already sent, rather than sending a new one: only when that link was made under 10 minutes ago.

- Runs when:
  - rest `POST /ci/v1/auth/forgot`: from the route callback
  - test `dev/checks.php`: lifted and run by the checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `$live['exp']` was set as made-time + `CIC_PW_LINK_TTL`.

## `cic_link_use`

- Id: `careers-industry-core/inc/accounts/external.php#cic_link_use`
- Page: `/codebase/careers-industry-core/inc/accounts/external/links-and-joining/#fn-cic_link_use` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/links-and-joining.mdx`)

Checks a one-time link's token, and uses it up unless asked only to check.

- Runs when:
  - hook `template_redirect`: the email confirmation link and the two-step reset link in this file; the `cic_empmail` link in `orgs.php`; the `cic_pemail` link in `convert.php`
  - rest `POST /ci/v1/auth/reset`: first without using it up, then using it up
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_link_<purpose>`
  - other `auth salt`: `wp_salt( 'auth' )`
- Writes:
  - user-meta `cic_link_<purpose>`: deleted when `$consume`

Known quirks:

- **bug, open** (`reset-link-use-result-ignored`, found batch 3 (Accounts)): `/auth/reset` ignores the result of the `cic_link_use` call that uses the link up. Two requests sent at the same moment with one reset link can both pass the earlier check and both set a password, so the link isn't strictly once-only.

  The route first checks with `cic_link_use( …, false )`, then checks the password, then calls `cic_link_use( $uid, $purpose, $t )` and calls `wp_set_password` whatever that returned. No lock covers the two calls.

  Evidence: careers-industry-core/inc/accounts/external.php:1369 (check without using it up), 1376 (use it up, result ignored), 1377 (wp_set_password).

## `cic_send_verify_email`

- Id: `careers-industry-core/inc/accounts/external.php#cic_send_verify_email`
- Page: `/codebase/careers-industry-core/inc/accounts/external/links-and-joining/#fn-cic_send_verify_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/links-and-joining.mdx`)

Emails a new account its confirmation link: at once, or through the mail queue.

- Runs when:
  - rest `POST /ci/v1/auth/resend`: queued
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_link_make`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_create`
- Writes:
  - user-meta `cic_link_verify`: through `cic_link_make`, 24 hours
  - table `wp_cic_mailq`: when `$queue`, through `cic_email_queue`
- Sends:
  - email `Confirm email (new account)`: `signin_confirm_email`, a system email, at once or through the mail queue
- Assumes:
  - The account exists; `$u` is not checked.

## `cic_email_domain`

- Id: `careers-industry-core/inc/accounts/external.php#cic_email_domain`
- Page: `/codebase/careers-industry-core/inc/accounts/external/links-and-joining/#fn-cic_email_domain` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/links-and-joining.mdx`)

Takes the part of an email address after the `@`, in lowercase.

- Runs when:
  - test `dev/checks.php`: lifted and run for the invitation checks
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_emp`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_external`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/external.php#cic_is_free_email`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_allows`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`
- Assumes:
  - PURE. Returns '' when there is no `@`.

## `cic_is_free_email`

- Id: `careers-industry-core/inc/accounts/external.php#cic_is_free_email`
- Page: `/codebase/careers-industry-core/inc/accounts/external/links-and-joining/#fn-cic_is_free_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/links-and-joining.mdx`)

Says whether an address is a personal one from a free email service, like Gmail, rather than a company's own.

- Runs when:
  - rest `POST /ci/v1/me/emp-request`: in `careers-industry-core/inc/accounts/orgs.php`, which refuses a personal address
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_create`
  - `careers-industry-core/inc/accounts/orgs.php#cic_clean_domains`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`
- Sends:
  - event `cic_free_domains`: a filter over `CIC_FREE_DOMAINS`; nothing in the repository adds to it

## `cic_ext_create`

- Id: `careers-industry-core/inc/accounts/external.php#cic_ext_create`
- Page: `/codebase/careers-industry-core/inc/accounts/external/links-and-joining/#fn-cic_ext_create` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/links-and-joining.mdx`)

Makes a partner's or alum's account from the Join form, with the role Pending and the status `unverified`, and emails them the link to confirm their address.

- Runs when:
  - rest `POST /ci/v1/auth/join`: after the form is checked, no account has the address and any invitation is claimed
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_is_free_email`
  - `careers-industry-core/inc/accounts/external.php#cic_send_verify_email`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/policies.php#cic_record_agreement`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_attach`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `a WordPress user`: `wp_insert_user`: login and email the address, role `ci_pending`
  - global `$GLOBALS['cic_ext_creating']`: set around `wp_insert_user` so the `user_register` and `set_user_role` code in `signin.php` skips this account
  - user-meta `cic_ext`
  - user-meta `cic_req_role`
  - user-meta `cic_status`: `unverified`
  - user-meta `cic_title`
  - user-meta `cic_org_name`
  - user-meta `cic_alum_program`
  - user-meta `cic_alum_year`
  - user-meta `cic_personal_email`: 1 for a partner (not an alum) with a free email domain
  - user-meta `cic_agreed`: through `cic_record_agreement`
  - user-meta `cic_agreed_at`: through `cic_record_agreement`
  - table `wp_cic_invites`: with an invitation: `status` joined and `user_id`, through `cic_invite_attach`
  - user-meta `cic_invite_org`: with an invitation for an organization, through `cic_invite_attach`
  - user-meta `cic_invited_by`: with an invitation, through `cic_invite_attach`
  - table `wp_cic_log`: "agreed" (through `cic_record_agreement`) and "account_created" (through `cic_log`)
- Sends:
  - email `Confirm email (new account)`: through `cic_send_verify_email`, at once
- Assumes:
  - The caller has checked the form: `role` is a key of `CIC_EXT_ROLES` and the email is valid and has no account.

Known quirks:

- **security, open** (`join-already-have-email-not-send-capped`, found batch 3 (Accounts)): The Join route's "You already have an account" email has no per-address cap from `cic_send_cap`, unlike the resend and forgot-password emails. So the Join form can send it to an existing account's address 8 times an hour from each connection.

  The only limits are `cic_bot_check( $q, 'join', 8 )`, per client address, and Turnstile once its secret key is set. `/auth/resend` and `/auth/forgot` both also call `cic_send_cap` (3 a day per address, 150 a day across the site) before they send to a typed address. This email is also sent at once, not queued.

  Evidence: careers-industry-core/inc/accounts/external.php:867, 931-941 (join sends signin_already_have with no send cap); external.php:980 and 1329 (resend and forgot use cic_send_cap); careers-industry-core/inc/helpers.php:118-130.
- **question, open** (`join-login-is-email-length-and-cleaning`, found batch 3 (Accounts)): The account's login name is its email address, but Join checks only `is_email`. `wp_insert_user` refuses a login over 60 characters, and the visitor then sees "Your account couldn’t be created. Username may not be longer than 60 characters." That message is about a username they never chose.

  `wp_insert_user` refuses a `user_login` over 60 characters with `user_login_too_long`, and the route adds WordPress's message after its own. WordPress also cleans the login strictly (`sanitize_user( …, true )` keeps only letters, digits, space, `_`, `.`, `-` and `@`), so an address with `+` gets a login without it. If that cleaned login already belongs to another account, the visitor sees "Sorry, that username already exists!". That answer also tells them that the other address has an account, which is the thing the duplicate check tries to hide.

  Evidence: careers-industry-core/inc/accounts/external.php:391 (user_login = email), 897 (is_email only), 947-952 (the error message is added to the answer).
- **question, open** (`join-invite-role-error-on-email-field`, found batch 3 (Accounts)): When an invitation is for a different kind of account, the Join route shows `cic_invite_allows`' message ("This invitation is for a … account.") under the email field, not the role field.

  Evidence: careers-industry-core/inc/accounts/external.php:925-927 (`$e['email'] = $why` for any invitation mismatch); careers-industry-core/inc/accounts/invites.php:44-46 (the role mismatch message).

## `cic_ext_ready_for_review`

- Id: `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
- Page: `/codebase/careers-industry-core/inc/accounts/external/links-and-joining/#fn-cic_ext_ready_for_review` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/links-and-joining.mdx`)

Once a new account's email is confirmed and two-step verification is set up, moves it into the review queue and emails Industry Relations.

- Runs when:
  - hook `template_redirect`: the email confirmation link, in this file
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_2fa_method`
  - `careers-industry-core/inc/accounts/external.php#cic_mail_p`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_event`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`
- Reads:
  - user-meta `cic_status`
  - user-meta `cic_email_ok`
  - user-meta `cic_2fa`: through `cic_2fa_method`
  - user-meta `cic_req_role`
  - user-meta `cic_org_name`
  - user-meta `cic_personal_email`
  - option `cic_notify`: through `cic_notify_to( 'accounts' )`
- Writes:
  - user-meta `cic_status`: `pending`
  - user-meta `cic_onboarded`
  - table `wp_cic_invites`: status `accepted`, through `cic_invite_event`
  - table `wp_cic_log`: "ready_for_review"; also "invite_accepted" through `cic_invite_event` when there is an invitation
- Sends:
  - email `New partner or alum account to approve (to you)`: `partner_new_request`, to Industry Relations; not a system email, so it goes through `cic_mail`
  - email `Invitation accepted`: `invite_accepted`, to the person who sent the invitation, through `cic_invite_event`, when there is one
- Assumes:
  - Does nothing unless the status is `unverified`, the email is confirmed and a 2FA method is set, so it acts once.

Known quirks:

- **question, open** (`confirmed-without-2fa-never-cleaned`, found batch 3 (Accounts)): An account that confirmed its email but never set up two-step verification stays `unverified` for good. The daily clean-up deletes only unconfirmed accounts, and it looks at only the first 200 `unverified` accounts, so these accounts can crowd out older unconfirmed sign-ups.

  The `cic_acct_daily` callback asks `get_users` for 200 IDs with role `ci_pending` and status `unverified`, in the default order (by login). It deletes only those with no `cic_email_ok` that joined more than 7 days ago. Confirmed accounts with no two-step verification are never deleted and never reach `pending`. Once 200 or more of them sort first, the unconfirmed sign-ups after them are never looked at.

  Evidence: careers-industry-core/inc/accounts/external.php:1527-1550 (the clean-up); external.php:458 (ready_for_review needs a 2FA method).

## `cic_seal`

- Id: `careers-industry-core/inc/accounts/external.php#cic_seal`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_seal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Locks an authenticator app's key with encryption before it is stored, or gives nothing when it can't.

- Runs when:
  - rest `POST /ci/v1/auth/setup`: from the route callback
  - rest `POST /ci/v1/auth/setup/confirm`: from the route callback
  - rest `POST /ci/v1/me/2fa`: twice: starting and confirming a switch to an app
  - test `dev/checks.php`: lifted and run by the checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `secure_auth salt`: `wp_salt( 'secure_auth' )`, the encryption key's source
- Assumes:
  - Returns '' (never the key unencrypted) without OpenSSL or when encryption fails; every caller refuses with `CIC_2FA_NO_SEAL`.

## `cic_unseal`

- Id: `careers-industry-core/inc/accounts/external.php#cic_unseal`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_unseal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Unlocks a stored authenticator key. It also reads the older, unencrypted form.

- Runs when:
  - rest `POST /ci/v1/auth/verify`: from the route callback
  - rest `POST /ci/v1/auth/setup/confirm`: from the route callback
  - rest `POST /ci/v1/me/2fa`: from the route callback
  - test `dev/checks.php`: lifted and run by the checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `secure_auth salt`: `wp_salt( 'secure_auth' )`
- Assumes:
  - A `p:` value is an older unencrypted key and is read back as base64.
  - Calls `openssl_decrypt` without checking it exists, for a `g:` value.

## `cic_b32_encode`

- Id: `careers-industry-core/inc/accounts/external.php#cic_b32_encode`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_b32_encode` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Writes random bytes as base32: capital letters and the digits 2 to 7, the form authenticator apps expect a key in.

- Runs when:
  - rest `POST /ci/v1/auth/setup`: 20 random bytes
  - rest `POST /ci/v1/me/2fa`: 20 random bytes
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_b32_decode`

- Id: `careers-industry-core/inc/accounts/external.php#cic_b32_decode`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_b32_decode` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Turns a base32 key back into bytes, ignoring spaces and letter case.

- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_totp_code`
- Assumes:
  - Characters outside A–Z, a–z and 2–7 are dropped; a final group under 8 bits is dropped as padding.

## `cic_totp_code`

- Id: `careers-industry-core/inc/accounts/external.php#cic_totp_code`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_totp_code` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Works out the six-digit code an authenticator app shows for one 30-second step.

- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_b32_decode`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_totp_check`
- Assumes:
  - RFC 6238 with SHA-1, 6 digits; `$step` is the 30-second step number.

## `cic_totp_check`

- Id: `careers-industry-core/inc/accounts/external.php#cic_totp_check`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_totp_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Checks an app code against the current 30-second step and the steps either side, and refuses a step already used.

- Runs when:
  - rest `POST /ci/v1/auth/verify`: with the stored `cic_2fa_step`
  - rest `POST /ci/v1/auth/setup/confirm`: from the route callback
  - rest `POST /ci/v1/me/2fa`: from the route callback
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_totp_code`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Accepts the step before, the current one and the one after; only a step greater than `$after_step`.

## `cic_totp_uri`

- Id: `careers-industry-core/inc/accounts/external.php#cic_totp_uri`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_totp_uri` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Makes the `otpauth://` address that the QR code holds, which tells an authenticator app the key, the site's name and the account.

- Runs when:
  - rest `POST /ci/v1/auth/setup`: from the route callback
  - rest `POST /ci/v1/me/2fa`: from the route callback
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_2fa_method`

- Id: `careers-industry-core/inc/accounts/external.php#cic_2fa_method`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_2fa_method` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Says how an account gets its codes: `app`, `email`, or `''` when two-step verification isn't set up.

- Runs when:
  - rest `POST /ci/v1/auth/signin`: from the route callback
  - rest `POST /ci/v1/auth/verify`: from the route callback
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - user-meta `cic_2fa`

## `cic_email_code_send`

- Id: `careers-industry-core/inc/accounts/external.php#cic_email_code_send`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_email_code_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Picks a random six-digit code, keeps a scrambled copy for 10 minutes, and emails the code.

- Runs when:
  - rest `POST /ci/v1/auth/signin`: for an account that uses email codes
  - rest `POST /ci/v1/auth/email-code`: from the route callback
  - rest `POST /ci/v1/auth/setup`: method email
  - rest `POST /ci/v1/me/2fa`: starting a switch to email codes
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - user-meta `cic_ecode`: `h` (the code through `wp_hash_password`), `exp` (10 minutes), `tries` 0
- Sends:
  - email `Sign-in code`: `signin_code`, sent at once as a system email

## `cic_email_code_check`

- Id: `careers-industry-core/inc/accounts/external.php#cic_email_code_check`
- Page: `/codebase/careers-industry-core/inc/accounts/external/two-step/#fn-cic_email_code_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/two-step.mdx`)

Checks a code typed in against the emailed one. It counts every try, and a code stops working after 10 minutes, five tries, or one right answer.

- Runs when:
  - rest `POST /ci/v1/auth/verify`: from the route callback
  - rest `POST /ci/v1/auth/setup/confirm`: from the route callback
  - rest `POST /ci/v1/me/2fa`: from the route callback
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_ecode`
- Writes:
  - user-meta `cic_ecode`: `tries` + 1 before comparing; deleted on a right code
- Assumes:
  - Returns false when the lock `2fa_<uid>` can't be had.

## `cic_ext_wp_reset_redirect`

- Id: `careers-industry-core/inc/accounts/external.php#cic_ext_wp_reset_redirect`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_ext_wp_reset_redirect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

When WordPress's own "choose a new password" page opens for a partner or alum with a working reset key, sends them to the site's own reset instead.

- Runs when:
  - hook `login_form_rp`
  - hook `login_form_resetpass`
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/accounts/signin.php#cic_signin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `login`
  - request `key`
- Sends:
  - redirect `the Sign in page with `m=forgot` and the email`: only for an external account with a key `check_password_reset_key` accepts

## `cic_lc_get`

- Id: `careers-industry-core/inc/accounts/external.php#cic_lc_get`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_lc_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Reads the half-finished sign-in that belongs to this browser: who typed their password, and what's left to do.

- Runs when:
  - rest `POST /ci/v1/auth/verify`: from the route callback
  - rest `POST /ci/v1/auth/email-code`: from the route callback
  - rest `POST /ci/v1/auth/setup`: from the route callback
  - rest `POST /ci/v1/auth/setup/confirm`: from the route callback
  - rest `POST /ci/v1/auth/lost-2fa`: from the route callback
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_lc_end`
- Reads:
  - cookie `cic_lc`
  - transient `cic_lc_<sha256 of the token>`

## `cic_lc_put`

- Id: `careers-industry-core/inc/accounts/external.php#cic_lc_put`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_lc_put` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Saves the half-finished sign-in for 15 minutes and gives the browser its cookie.

- Runs when:
  - rest `POST /ci/v1/auth/signin`: after a right password
  - rest `POST /ci/v1/auth/setup`: from the route callback
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - transient `cic_lc_<sha256 of the token>`: 15 minutes; `exp` kept from the first save
  - cookie `cic_lc`: 15 minutes, httponly, SameSite Lax, secure on HTTPS
- Sends:
  - header `Set-Cookie: cic_lc`

## `cic_lc_end`

- Id: `careers-industry-core/inc/accounts/external.php#cic_lc_end`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_lc_end` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Ends the half-finished sign-in: deletes what was saved and tells the browser to drop its cookie.

- Runs when:
  - rest `POST /ci/v1/auth/lost-2fa`: from the route callback
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_lc_get`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`
- Writes:
  - transient `cic_lc_<sha256 of the token>`: deleted
  - cookie `cic_lc`: expired
- Sends:
  - header `Set-Cookie: cic_lc`: empty, an hour in the past

## `cic_fails_next`

- Id: `careers-industry-core/inc/accounts/external.php#cic_fails_next`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_fails_next` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Works out an account's count of wrong tries after one more: a fifth in a row locks it for 15 minutes.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_lock_hit`
- Assumes:
  - PURE. A count of 5 or more is stale once `until` has passed; a lower count is stale 15 minutes after `at`.

## `cic_lock_hit`

- Id: `careers-industry-core/inc/accounts/external.php#cic_lock_hit`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_lock_hit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Counts one wrong password or code against an account, and writes to the log when that locks it.

- Runs when:
  - rest `POST /ci/v1/auth/signin`: after a wrong password
  - rest `POST /ci/v1/auth/verify`: after a wrong code
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_fails_next`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_fails`
- Writes:
  - user-meta `cic_fails`
  - table `wp_cic_log`: "locked", on exactly the fifth failure
- Assumes:
  - The caller holds the address's lock from `cic_fails_lock`.

Known quirks:

- **security, open** (`signed-in-password-check-not-limited`, found batch 3 (Accounts)): The current-password check on `/me/password` and on `/me/2fa` (step start) has no rate limit and doesn't count toward the lockout, so a signed-in session can try passwords without limit.

  Only `/auth/signin` and `/auth/verify` call `cic_lock_hit`. The two signed-in routes compare `current` with `wp_check_password` and answer 400 on a mismatch, with no count, no `cic_rate_ok` and no lock. Starting a switch to email codes also sends a code every time the password is right, with no per-account limit.

  Evidence: careers-industry-core/inc/accounts/external.php:1401-1403 (/me/password), 1446-1448 and 1459 (/me/2fa); cic_lock_hit is called only at 1030 and 1128.

## `cic_dummy_hash`

- Id: `careers-industry-core/inc/accounts/external.php#cic_dummy_hash`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_dummy_hash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Gives a scrambled password that belongs to nobody, so a sign-in with an unknown address can take as long to check as one with a real account.

- Runs when:
  - rest `POST /ci/v1/auth/signin`: when no account has the address
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_dummy_hash`
- Writes:
  - option `cic_dummy_hash`: made when missing or when `wp_password_needs_rehash` says so; not autoloaded

## `cic_fails_lock`

- Id: `careers-industry-core/inc/accounts/external.php#cic_fails_lock`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_fails_lock` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Gives the name of the lock that one address's sign-in tries are counted under.

- Runs when:
  - rest `POST /ci/v1/auth/signin`: from the route callback
  - rest `POST /ci/v1/auth/verify`: from the route callback
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. The lock is by address, so an address with no account waits the same way.

## `cic_lock_active`

- Id: `careers-industry-core/inc/accounts/external.php#cic_lock_active`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_lock_active` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Says whether an account is locked right now.

- Runs when:
  - rest `POST /ci/v1/auth/signin`: from the route callback
  - rest `POST /ci/v1/auth/verify`: from the route callback
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_fails`

## `cic_lock_clear`

- Id: `careers-industry-core/inc/accounts/external.php#cic_lock_clear`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_lock_clear` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Clears an account's count of wrong tries.

- Runs when:
  - rest `POST /ci/v1/auth/reset`: from the route callback
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`
- Writes:
  - user-meta `cic_fails`: deleted

## `cic_ext_signin_done`

- Id: `careers-industry-core/inc/accounts/external.php#cic_ext_signin_done`
- Page: `/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout/#fn-cic_ext_signin_done` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/external/wp-login-and-lockout.mdx`)

Finishes a partner's or alum's sign-in: ends the challenge, clears the wrong tries, signs them in with WordPress, and sends the page to their account.

- Runs when:
  - rest `POST /ci/v1/auth/verify`: from the route callback
  - rest `POST /ci/v1/auth/setup/confirm`: from the route callback
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_lc_end`
  - `careers-industry-core/inc/accounts/external.php#cic_lock_clear`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_status`: only `unverified` asks `cic_ext_ready_for_review`
- Writes:
  - global `CIC_EXT_LOGIN`: a constant defined so the `authenticate` filter allows this sign-in
  - user-meta `cic_last_signin`
  - cookie `WordPress auth cookies`: `wp_set_auth_cookie`, with "Remember me" as given
  - table `wp_cic_log`: "signed_in"
- Sends:
  - response `200 { ok, to }`: `to` is the account page's address
