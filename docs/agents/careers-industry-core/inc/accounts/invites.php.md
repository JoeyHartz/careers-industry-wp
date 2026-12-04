# careers-industry-core/inc/accounts/invites.php

Who may invite whom, sending an invitation, using its link to join, and emailing the person who invited when the account is accepted and approved.

People with an account can invite others to make one: faculty can invite partners, alumni and students, a Member of a Partner Organization can invite colleagues, alumni can invite other alumni, and Administrators can invite anyone. Those are the starting choices: staff can change who may invite which kind in Settings › Permissions.

Page: `/codebase/careers-industry-core/inc/accounts/invites/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Documented: 10. With facts: 10.

## `cic_invite_roles_for`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_roles_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Lists the kinds of account a person may invite, from employer, community, alumni and student.

- Calls:
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
- Called by:
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - option `cic_perms`: `invite_employer`, `invite_community`, `invite_alumni`, `invite_student` for the person's kind, through `cic_can`
  - user-meta `cic_perm_over`: per-person overrides, through `cic_can`
  - other `the account`: its role and status, through `cic_can`
- Assumes:
  - An Administrator may invite every kind; an account that isn't approved may invite none (both through `cic_can`). An alum who works at a partner follows the employer settings for `invite_employer`.

## `cic_invite_hash`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_hash`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_hash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Turns an invitation link's token into the hash the table keeps.

- Called by:
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_find`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
- Assumes:
  - PURE apart from `wp_salt( 'auth' )`: HMAC-SHA256 keyed with the auth salt plus `|invite`, so changing the salts voids every outstanding invitation.

## `cic_invite_find`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_find`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_find` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Finds a usable invitation by its link's token: one still `sent` and under 30 days old. Otherwise it hands back nothing.

- Runs when:
  - rest `GET /ci/v1/auth/invite`: from the route callback in this file
  - rest `POST /ci/v1/auth/join`: from the route callback in `external.php`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_hash`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_invites`: the row whose `token` is the hash
  - global `$wpdb`
- Assumes:
  - A token is exactly 32 letters or digits; usable means status `sent` and `created` (UTC) under `CIC_INVITE_DAYS` (30) days ago.

## `cic_invite_allows`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_allows`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_allows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Checks a Join form against its invitation: the same kind of account, the invited email, and an email at the organization's domain. It hands back an empty string when all is well, or a sentence saying what is wrong.

- Runs when:
  - rest `POST /ci/v1/auth/join`: from the route callback in `external.php`; its answer becomes the `email` field's error
  - test `dev/checks.php`: lifted and run: another address refused, the invited one allowed in any case, and no address checks the role only
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_org`: the invitation's organization and its `cic_domains`, through `cic_org_get`
- Assumes:
  - `$d['role']` and `$d['email']` are already cleaned by the join route.
  - The messages are HTML-escaped (`esc_html`), though the Join page puts them in as plain text (`textContent`).

Known quirks:

- **bug, open** (`invite-allows-double-escaped`, found batch 3 (Accounts)): The messages pass the invited address and the organization's name through `esc_html`, but the Join page puts field errors in with `textContent`, so an `&` (or `<`, `'`) shows as an entity such as `&amp;`.

  Evidence: careers-industry-core/inc/accounts/invites.php:48 and :53 (`esc_html( $inv->email )`, `esc_html( $o['name'] )`); external.php:925-927 puts it in the `email` field; careers-industry/assets/js/account.js:55 (`showBad` sets `.textContent = fields[k]`).

## `cic_invite_claim`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_claim`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_claim` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Uses up an invitation before its account is made, in one database step that only one request can win. It says whether this request won.

- Runs when:
  - rest `POST /ci/v1/auth/join`: from the route callback in `external.php`, before `cic_ext_create`
  - test `dev/checks.php`: reads its body for the conditional `UPDATE`, and the join route's order
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_invites`: `status` `sent` → `joined` and `updated`, only while `sent`
- Assumes:
  - The caller found the invitation usable with `cic_invite_find`; this does not check its age.

## `cic_invite_unclaim`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_unclaim`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_unclaim` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Gives a claimed invitation back when its account couldn't be made, so the link works again.

- Runs when:
  - rest `POST /ci/v1/auth/join`: from the route callback in `external.php`, when `cic_ext_create` fails
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_invites`: `status` back to `sent`, only while `joined` with `user_id` 0; `updated` is left as it was

## `cic_invite_attach`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_attach`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_attach` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Links a new account to the invitation it came from, and remembers on the account who invited them and for which organization.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_create`
- Reads:
  - table `wp_cic_invites`: the row, read back after the update
- Writes:
  - table `wp_cic_invites`: `status` `joined`, `user_id`, `updated`
  - user-meta `cic_invite_org`: when the invitation names an organization
  - user-meta `cic_invited_by`

## `cic_invite_event`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_event`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Records what became of an invited account (accepted, approved or declined) and emails the person who invited, except for a decline.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/external.php#cic_ext_ready_for_review`
- Reads:
  - table `wp_cic_invites`: the newest row with this `user_id`
  - other `the inviter's and the new person's accounts`: `get_userdata`
- Writes:
  - table `wp_cic_invites`: `status` = `$what` (`accepted`, `approved` or `declined`) and `updated`
  - table `wp_cic_log`: `invite_accepted`, for `accepted` only
- Sends:
  - email `Invitation accepted`: `invite_accepted`, sent at once to the inviter, for `accepted`
  - email `Invited account approved`: `invite_approved`, sent at once to the inviter, for `approved`
- Assumes:
  - Nothing is sent for `declined`, or when the account was not invited or either account is gone.

## `cic_invite_send`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invite_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Sends one invitation: checks the sender may invite that kind of account at that address, saves it, and emails the invited person, unless the address already has an account.

- Runs when:
  - rest `POST /ci/v1/me/invite`: from the route callback in this file, for the signed-in person
  - test `dev/checks.php`: reads its body: counted before any other check, and no "already has an account"
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_hash`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/accounts/signin.php#cic_signin_url`
  - `careers-industry-core/inc/accounts/external.php#cic_join_url`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Reads:
  - transient `cic_rl_invite_u<id>`: the sender's daily count, through `cic_rate_ok` (25 a day)
  - user-meta `cic_org`: the sender's organization, through `cic_user_org`
  - post `ci_org`: its name and `cic_domains`, through `cic_org_get` and `cic_ptitle`
  - other `an account with the email`: `get_user_by( 'email' )`, never told to the sender
  - table `wp_cic_invites`: a `sent` invitation to the same email in the last day, by anyone
  - other `the sender's account`: `get_userdata`: display name, and `user_email` for Reply-To; kind through `cic_user_kind`
- Writes:
  - transient `cic_rl_invite_u<id>`: counted, through `cic_rate_ok`
  - table `wp_cic_invites`: a new row: token hash, email, role, org_id, inviter_id, note, status `student` or `sent`, created and updated in UTC
  - table `wp_cic_log`: `invite_sent`
- Sends:
  - email `Invitation`: `invite_join`, sent at once, with the Join link `?invite=<token>`; reply-to the sender
  - email `Invitation (student)`: `invite_student`, sent at once, with the sign-in page; reply-to the sender
  - response `true or WP_Error`: 429 `cic_rate`; 400 `cic_invalid` with `fields` (`role`, `email`); true also when the address has an account and nothing is emailed
- Assumes:
  - `$from_uid` is a real account (its display name and email are read without a check).
  - The same-day duplicate check looks only at status `sent`, so student invitations (status `student`) are never treated as duplicates.

Known quirks:

- **bug, open** (`invite-student-not-deduplicated`, found batch 3 (Accounts)): The same-day duplicate check only looks at invitations with status `sent`, but student invitations are saved with status `student`, so the same student (whose address has no account yet) can be invited and emailed any number of times a day, up to the sender's 25.

  Every other kind of invitation gets "Someone already invited that person today."; a student invitation never does.

  Evidence: careers-industry-core/inc/accounts/invites.php:260 (`... WHERE email = %s AND status = 'sent' AND created > %s`) and invites.php:275 (`'status' => $role === 'student' ? 'student' : 'sent'`); invites.php:297-298 sends `invite_student` with `cic_email` at once.

## `cic_invites_by`

- Id: `careers-industry-core/inc/accounts/invites.php#cic_invites_by`
- Page: `/codebase/careers-industry-core/inc/accounts/invites/#fn-cic_invites_by` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/invites.mdx`)

Lists the newest 100 invitations a person sent, each with the address, the kind of account, its status and when it was sent.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - table `wp_cic_invites`: the newest 100 with this `inviter_id`
- Assumes:
  - `expired` is worked out here (a `sent` row over 30 days old); it is never stored.
