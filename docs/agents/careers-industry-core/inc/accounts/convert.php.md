# careers-industry-core/inc/accounts/convert.php

Confirming a student's personal email, the June change of graduating students into Alumni accounts, and staff's Graduating screen.

Students sign in with their NetID, their university sign-in name, and it stops working about a year after they graduate. So a student can add a personal email to their profile, and in June of the year they graduate, their account becomes an Alumni account that signs in with that email and a password. Their profile, files, saved jobs and application tracker stay.

Page: `/codebase/careers-industry-core/inc/accounts/convert/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Documented: 8. With facts: 8.

## `cic_seniors`

- Id: `careers-industry-core/inc/accounts/convert.php#cic_seniors`
- Page: `/codebase/careers-industry-core/inc/accounts/convert/#fn-cic_seniors` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Lists the students who graduate in a given year, in two groups: those ready to become alumni, with a confirmed personal email, and the rest.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`
- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_run`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
- Reads:
  - other `users with the role ci_student`: `get_users` with `cic_grad_year` equal to the year, all of them, sorted by display name
  - user-meta `cic_grad_year`: the query's filter
  - user-meta `cic_profile`: `personal_email`, through `cic_profile`
  - user-meta `cic_pemail_ok`: through `cic_pemail_confirmed`
- Assumes:
  - `$year` 0 means this year by `wp_date( 'Y' )` (the site's time zone).
  - `ready` needs a valid personal email that `cic_pemail_confirmed` accepts; `missing` holds everyone else, including those with an unconfirmed address.

Known quirks:

- **comment-mismatch, open** (`seniors-docblock-omits-confirmation`, found batch 3 (Accounts)): The file header and cic_seniors' docblock say a senior with a personal email is converted ("ready"), but cic_seniors and cic_convert_to_alumni also require the personal email to be confirmed.

  Addresses saved before confirmation existed (no `cic_pemail_ok` meta) still count as confirmed, by design (`cic_pemail_confirmed`).

  Evidence: convert.php header: "In June, every senior with a personal email becomes an Alumni account ... Seniors without a personal email stay as students"; cic_seniors docblock: "split into ready (personal email) and missing". Code: ready only when `cic_pemail_confirmed( $u->ID )`; cic_convert_to_alumni returns WP_Error "They haven't confirmed their personal email yet".

## `cic_convert_to_alumni`

- Id: `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
- Page: `/codebase/careers-industry-core/inc/accounts/convert/#fn-cic_convert_to_alumni` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Changes one student's account into an Alumni account: the confirmed personal email becomes the sign-in, sharing with partners ends, and the email with a link to choose a password goes into the mail queue.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the e2e helper route that makes a test account an alum (`as` = `alumni`)
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
  - `careers-industry-core/inc/accounts/external.php#cic_link_make`
  - `careers-industry-core/inc/accounts/signin.php#cic_signin_url`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_run`
- Reads:
  - user-meta `cic_profile`: `personal_email`
  - user-meta `cic_pemail_ok`: through `cic_pemail_confirmed`
  - user-meta `cic_major, cic_grad_year, cic_share`
  - other `the account`: `get_userdata` (role, `user_email`, first and display name) and `get_user_by( 'email' )` for another account with the personal email
- Writes:
  - other `wp_users.user_email`: `wp_update_user`: the personal email becomes the account's email
  - other `the account's role`: `set_role( 'ci_alumni' )`
  - user-meta `cic_ext, cic_status, cic_req_role, cic_alum_program, cic_alum_year, cic_netid_email, cic_converted, cic_approved_at`: 1, `approved`, `alumni`, the major or `other`, the graduation year, the old email, and the time twice
  - user-meta `cic_email_ok, cic_2fa, cic_2fa_secret`: deleted
  - user-meta `cic_share`: only when it was not empty: `items` [], `at` now, `version` `CIC_CONSENT_VERSION` or ''
  - user-meta `cic_profile`: `personal_email` cleared
  - other `the account's password`: `wp_set_password` with a random 32-character one, which also ends existing sign-ins
  - user-meta `cic_link_welcome`: through `cic_link_make`: the welcome link, 14 days
  - table `wp_cic_mailq`: through `cic_email_queue`
  - table `wp_cic_log`: `converted`, through `cic_log`
- Sends:
  - email `Alumni account ready (choose a password)`: `alumni_welcome`, queued, to the personal email, with the sign-in page `?m=welcome&u=…&t=…`
  - email `WordPress's email-changed notice`: sent by WordPress's `wp_update_user` to the old (NetID) address, directly, not through the queue; nothing in the plugin turns it off
- Assumes:
  - Only a `student` by `cic_user_kind` converts; the grad year is not checked, so staff's Convert now works on any student.
  - The personal email must be valid, confirmed, and not another account's email.
  - The caller decided it should happen: nothing in the site undoes it.

Known quirks:

- **question, open** (`convert-wp-email-change-notice`, found batch 3 (Accounts)): Changing the account's email with `wp_update_user` makes WordPress send its own "Email Changed" notice to the old NetID address at every conversion, directly and outside the mail queue; nothing in the plugin turns `send_email_change_email` off. Is that wanted?

  In June the conversion run sends one such WordPress email per converted senior synchronously, besides the queued `alumni_welcome`.

  Evidence: careers-industry-core/inc/accounts/convert.php:81-86 (`wp_update_user( [ 'ID' => $uid, 'user_email' => $email ] )`); `grep -rn 'send_email_change_email' careers-industry careers-industry-core` finds nothing (only the e2e mu-plugin hooks `pre_wp_mail`).

## `cic_convert_run`

- Id: `careers-industry-core/inc/accounts/convert.php#cic_convert_run`
- Page: `/codebase/careers-industry-core/inc/accounts/convert/#fn-cic_convert_run` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Converts every ready senior of this year, records how it went, and hands back how many were converted and why any were skipped.

- Runs when:
  - cron `cic_acct_daily`: through a closure in this file at priority 20: in June, on or after `convert_day`, when `convert` is on and `cic_convert_last.year` is not this year
- Calls:
  - `careers-industry-core/inc/accounts/convert.php#cic_seniors`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
- Writes:
  - option `cic_convert_last`: `year`, `at`, `done`, `skipped`, `missing`; not autoloaded
  - table `wp_cic_log`: `conversion_run`
  - transient `cic_site_data`: deleted through `cic_bust_site_data`
- Assumes:
  - Records the year even when nobody converted, and whoever started it (the daily code or staff's Convert all), so the daily code runs at most once a year and not at all after an earlier staff run; later-confirmed seniors need staff.
  - The log's "without a personal email" count also includes unconfirmed addresses.

Known quirks:

- **question, open** (`convert-runs-once-a-year`, found batch 3 (Accounts)): `cic_convert_last` records the year on every run, even when nobody converted and whoever started it, so the daily June code converts at most once a year, and not at all in a year when staff pressed "Convert all" earlier; seniors who confirm their personal email afterwards stay students until staff convert them. Is that intended?

  The file's header says seniors without a personal email stay students so an Administrator can handle them later, which may cover the late-confirmer case, but not the early staff run cancelling June.

  Evidence: careers-industry-core/inc/accounts/convert.php:158-168 (option saved with `year` always); convert.php:190-194 (daily code returns when `$last['year'] === $y`); convert.php:210-211 (staff's `all` calls the same `cic_convert_run`); convert.php:264 ('Normally this runs by itself in June. Run it early only if you’re sure') does not say the June run is then skipped.

## `cic_convert_actions`

- Id: `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
- Page: `/codebase/careers-industry-core/inc/accounts/convert/#fn-cic_convert_actions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Handles the three buttons on the Graduating tab: convert one student now, convert everyone ready now, and email a reminder to everyone missing a confirmed personal email.

- Runs when:
  - call `careers-industry-core/inc/admin-menu.php`: the `admin_init` code, for any form sent by someone with `manage_options`; it flashes the answer and redirects back
- Calls:
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_run`
  - `careers-industry-core/inc/accounts/convert.php#cic_seniors`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
- Reads:
  - request `cic_conv_do`: `one`, `all` or `remind`
  - request `_wpnonce`: checked against `cic_conv_do`
  - request `user`: for `one`
- Writes:
  - table `wp_cic_mailq`: `remind`: one reminder per missing senior
  - table `wp_cic_log`: `conversion_reminder`, and what the conversion functions log
- Sends:
  - email `Add a personal email (seniors)`: `alumni_add_personal_email`, queued to each missing senior's NetID email on `remind`; no cap and `cic_senior_mailed` is not set
  - response `a sentence for staff`: or '' when the form isn't `cic_conv_do` or the person lacks `manage_options`
- Assumes:
  - `check_admin_referer` stops the request on a bad nonce.

Known quirks:

- **question, open** (`graduating-remind-no-limit`, found batch 3 (Accounts)): "Email them a reminder now" queues `alumni_add_personal_email` to every missing senior on each press, with no cap and without setting `cic_senior_mailed`, so repeated presses (or a press the same month as the cron reminder) email students again.

  Evidence: careers-industry-core/inc/accounts/convert.php:213-228 (loop over `cic_seniors()['missing']`, `cic_email_queue` each time); compare seniors.php:54-68 `cic_seniors_daily`, which skips anyone whose `cic_senior_mailed` is this month and sets it after sending.

## `cic_accounts_graduating`

- Id: `careers-industry-core/inc/accounts/convert.php#cic_accounts_graduating`
- Page: `/codebase/careers-industry-core/inc/accounts/convert/#fn-cic_accounts_graduating` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Draws the Graduating tab of Careers & Industry › Accounts: who is ready to become an alum, who is missing a confirmed personal email, and the buttons to convert or remind them.

- Calls:
  - `careers-industry-core/inc/accounts/convert.php#cic_seniors`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
- Reads:
  - option `cic_acct`: `convert` and `convert_day`, through `cic_acct_opts`
  - option `cic_convert_last`
- Sends:
  - output `Accounts › Graduating`: the intro, the last run, the Ready to convert table with Convert now forms, the missing list with the reminder form, and the Convert all form
- Assumes:
  - The caller (`cic_accounts_page`) has checked `manage_options`.

Known quirks:

- **text-mismatch, open** (`graduating-missing-includes-unconfirmed`, found batch 3 (Accounts)): The Graduating tab heads the `missing` list "No personal email yet" and says everyone "with a personal email" converts, but `missing` also holds students whose personal email is not confirmed, and only confirmed ones convert; the run's log line, the Settings label and the reminder email say the same.

  Staff could think a listed senior has never added an email when they only need to open the confirmation link, and the "Email them a reminder now" button (`cic_convert_actions`, `remind`) sends those seniors a reminder to add an address they already added.

  Evidence: careers-industry-core/inc/accounts/convert.php:30 (ready needs `cic_pemail_confirmed`), convert.php:236 ('everyone with a personal email becomes an Alumni account automatically'), convert.php:253 ('No personal email yet'), convert.php:169 ('without a personal email'); admin.php:894 ('Convert graduating seniors with a personal email'); the reminder `alumni_add_personal_email` (seniors.php:35) says 'Add a personal email'.

## `cic_pemail_confirmed`

- Id: `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`
- Page: `/codebase/careers-industry-core/inc/accounts/convert/#fn-cic_pemail_confirmed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Says whether the personal email in a student's profile is confirmed: the link sent to that exact address was used.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_to_alumni`
  - `careers-industry-core/inc/accounts/convert.php#cic_seniors`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/seniors.php#cic_seniors_missing_email`
- Reads:
  - user-meta `cic_profile`: `personal_email`
  - user-meta `cic_pemail_ok`: missing altogether means confirmed (saved before 1.18.2)
- Assumes:
  - Compares in lowercase; an empty personal email is never confirmed.

## `cic_pemail_request`

- Id: `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`
- Page: `/codebase/careers-industry-core/inc/accounts/convert/#fn-cic_pemail_request` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Marks a newly saved personal email as not confirmed and emails it a link to confirm it, unless that address has had too many such emails today.

- Runs when:
  - rest `POST /ci/v1/me/profile`: from the route callback in `rest.php`, when the personal email changed
  - test `dev/checks.php`: reads its body: the link keeps its address, and a refused send removes the old link
  - test `tests/e2e/specs/04-accounts.spec.js`: "a student confirms their personal email"
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_send_cap`
  - `careers-industry-core/inc/accounts/external.php#cic_link_make`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `cic_sc_pemail_…`: the per-address and site-wide daily counts, through `cic_send_cap` (3 and 300)
  - other `the account`: `get_userdata`: the display name for the email
- Writes:
  - user-meta `cic_pemail_ok`: set to ''
  - user-meta `cic_link_pemail`: deleted when capped; otherwise a 7-day link with `email` kept, through `cic_link_make`
  - transient `cic_sc_pemail_…`: counted, through `cic_send_cap`
  - table `wp_cic_mailq`: through `cic_email_queue`
  - table `wp_cic_log`: `pemail_sent`, with the student as actor
- Sends:
  - email `Confirm personal email`: `alumni_confirm_personal_email`, queued, to the new address, with `/?cic_pemail=<id>&t=<token>`; not sent when capped, and nothing tells the student

Known quirks:

- **bug, open** (`pemail-capped-send-silent`, found batch 3 (Accounts)): When the daily send cap for the address is reached, no confirmation email is sent and the old link is deleted, but nothing tells the student: the profile save answers OK, the toast says "We emailed a link to …", and the hint says "use the link we emailed to it".

  A student who changes their address a fourth time in a day (or anyone once 300 were sent site-wide) is left with an unconfirmed address and no link, and is told one was emailed.

  Evidence: careers-industry-core/inc/accounts/convert.php:313-317 (sets cic_pemail_ok '', then on `! cic_send_cap( $email, 'pemail', 3, 300 )` deletes cic_link_pemail and returns); rest.php:541-545 returns `cic_ok( $uid )` regardless; careers-industry/assets/js/account.js:842-843 (hint 'Not confirmed yet: use the link we emailed to it' and toast ' We emailed a link to ' + address).

## `cic_pemail_link_matches`

- Id: `careers-industry-core/inc/accounts/convert.php#cic_pemail_link_matches`
- Page: `/codebase/careers-industry-core/inc/accounts/convert/#fn-cic_pemail_link_matches` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/convert.mdx`)

Says whether the personal email link waiting for this account was sent to the address the profile holds now.

- Runs when:
  - hook `template_redirect`: through a closure in this file, when the address has `cic_pemail`: on opening and on Confirm
  - test `dev/checks.php`: checks the closure asks it twice
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_link_pemail`: its `email`
  - user-meta `cic_profile`: `personal_email`
- Assumes:
  - A link stored without an `email` never matches.
