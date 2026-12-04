# careers-industry-core/inc/accounts/dashboard.php

The Administrator's own account page. What waits for a decision, advising requests, recent inquiries, upcoming Event sign-ups, account totals, recent activity, the measures of success and shortcuts, all from one address.

When an Administrator, someone from Industry Relations, opens their account page on the site, they see a dashboard instead of a student's or partner's tabs. This file gathers what that dashboard shows: everything waiting for a decision, advising requests, the latest inquiries from the contact form, upcoming Events that have sign-ups, how many accounts of each kind there are, the latest lines of the activity log, the measures of success for this academic year, and a list of shortcuts into the WordPress screens.

Page: `/codebase/careers-industry-core/inc/accounts/dashboard/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Documented: 9. With facts: 9.

## `cic_dash_role_label`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_role_label`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_role_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Turns the kind of account someone asked for, like `employer`, into words for the queue, like "Employer partner".

- Called by:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
- Assumes:
  - PURE. Knows `student`, `faculty`, `employer`, `community` and `alumni`; anything else, an empty string included, is `Account`.

Known quirks:

- **text-mismatch, open** (`dash-role-labels-lowercase-partner`, found batch 3 (Accounts)): The queue labels say "Employer partner" and "Community partner" with a lowercase p. `CIC_EXT_ROLES`, the reports' `CIC_KIND_LABELS` and the queue's own "Employer Partner request" capitalize it: "Employer Partner" and "Community Partner".

  Evidence: careers-industry-core/inc/accounts/dashboard.php:15-16 and 38; careers-industry-core/inc/accounts/external.php:17-21 (`CIC_EXT_ROLES`); careers-industry-core/inc/accounts/reports.php:154-155 (`CIC_KIND_LABELS`).

## `cic_dash_queue`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_queue` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Lists everything waiting for staff to decide, oldest first: new accounts, alumni asking to become Employer Partners, requests to be Listed, and jobs and proposals to review.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, for Administrators only (`manage_options`)
- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_users`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_role_label`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_emp_requests`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_subs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_status`: which accounts wait, through `cic_pending_users` (Pending role, status `pending` or none, at most 500)
  - user-meta `cic_ext`: through `cic_is_external`: a partner or alum account rather than a NetID one
  - user-meta `cic_org_name`: the organization typed at sign-up
  - user-meta `cic_req_role`
  - user-meta `cic_onboarded`: `since`; the account's `user_registered` (UTC) when missing
  - user-meta `cic_emp_req`: alumni's Employer Partner requests, through `cic_emp_requests` and `cic_emp_req`: `company`, `at`, `status`
  - post-meta `cic_org_list_req`: requests to be Listed, through `cic_org_list_requests` (organizations not yet `cic_org_listed`)
  - post `ci_org`: the organization's title
  - post `ci_job_sub`: with `cic_status` `pending`, through `cic_pending_subs`: title, author and date
  - post `ci_proposal`: with `cic_status` `pending`, through `cic_pending_subs`: title, author and date
  - other `users`: each waiting account’s `display_name`, `user_email` and `user_registered`, and the name of whoever asked or sent
- Assumes:
  - Each list is read in full every time; nothing is cached. Entries are sorted by `since` only, so ties keep the order the five lists were read in.

Known quirks:

- **bug, open** (`dash-queue-trim-splits-middle-dot`, found batch 3 (Accounts)): `trim( … , ' ·' )` treats its character list as bytes, so it trims the middle dot's two UTF-8 bytes one by one. A company name that begins with a character whose first byte is 0xC2 (such as ©, ®, °, «, or a non-breaking space) loses that byte, and the detail becomes invalid UTF-8.

  PHP's `trim` reads its character list byte by byte, and `·` is 0xC2 0xB7. With an empty company it works as intended ("alum"). The case is rare, but the broken string can make `wp_json_encode` fail in the `me/admin` answer, or show as a replacement character on the WordPress Dashboard.

  Evidence: careers-industry-core/inc/accounts/dashboard.php:40 (`'detail' => trim( ( $r['company'] ?? '' ) . ' · alum', ' ·' )`).

## `cic_dash_advising`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_advising` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Lists advising requests still waiting for staff to confirm them, and confirmed appointments in the next three weeks.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, for Administrators only (`manage_options`)
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_req`
  - `careers-industry-core/inc/advising.php#cic_adv_when`
  - `careers-industry-core/inc/advising.php#cic_adv_link`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_adv_request`: private posts, at most 60, soonest first
  - post-meta `ci_start`: must not have passed; also the sort order
  - post-meta `ci_status`: `pending` or `confirmed`
  - post-meta `ci_created`: through `cic_adv_link`, to sign the confirm and decline links
  - option `cic_adv`: the advising time zone, through `cic_adv_when`
- Assumes:
  - Returns empty lists when `advising.php` is not loaded (`cic_adv_req` missing). A confirmed appointment more than 21 days away is left out.

## `cic_dash_inquiries`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_inquiries`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_inquiries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Lists the eight newest inquiries sent through the contact form, and counts how many came in over the last 30 days.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, for Administrators only (`manage_options`)
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_inquiry`: the 8 newest of any status but the Trash, and a count of those made in the last 30 days

## `cic_dash_events`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Lists up to 12 upcoming Events that people signed up for on the site, with how many are confirmed and how many wait.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, for Administrators only (`manage_options`)
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_key`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_signups`: grouped by `event_key` and `event_ts`, starting no more than 6 hours ago, first 12 by start: confirmed and waitlist counts
  - option `cic_acct`: through `cic_acct_opts`: `test` and `test_off`, to keep or drop the test Event
  - post `ci_event`: the limit, through `cic_signup_cap`
  - option `cic_acct`: `test_cap`, the test Event’s limit, through `cic_signup_cap`
- Assumes:
  - `LIMIT 12` is applied before the test Event's row is dropped, so the list can hold fewer than 12.
  - An Event whose sign-ups were all cancelled is still listed, with 0 confirmed and 0 waiting.

Known quirks:

- **bug, open** (`dash-events-limit-before-test-filter`, found batch 3 (Accounts)): The query keeps the first 12 rows before it filters out the test Event. When the test Event has sign-ups but is switched off, the dashboard shows 11 Events even when more are coming.

  Evidence: careers-industry-core/inc/accounts/dashboard.php:173 (`… ORDER BY event_ts ASC LIMIT 12`), 175-177 (the test Event is dropped afterwards). The WordPress Dashboard card's "N upcoming events" (careers-industry-core/inc/admin-menu.php:314, 321, `cic_dashboard_page`) counts the same list.
- **comment-mismatch, open** (`dash-events-lists-all-cancelled`, found batch 3 (Accounts)): The docblock says "Upcoming events that have sign-ups", but an Event whose sign-ups were all cancelled is still listed, with 0 confirmed and 0 waiting, and it counts toward the WordPress Dashboard's "N upcoming events".

  Evidence: careers-industry-core/inc/accounts/dashboard.php:169 (docblock), 173 (no `status` filter in `WHERE`; only the `SUM`s look at status). careers-industry-core/inc/accounts/signups.php:399-405 (cancelling updates the row to `cancelled` instead of deleting it).

## `cic_dash_accounts`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_accounts`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_accounts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Counts the accounts of each kind, and how many were approved in the last 30 days.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, for Administrators only (`manage_options`)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `accounts per role`: WordPress's `count_users`: `ci_student`, `ci_faculty`, `ci_employer` plus `ci_community`, `ci_alumni`
  - user-meta `cic_approved_at`: counted (not loaded) for the last 30 days

## `cic_dash_activity`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_activity`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_activity` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Reads the ten newest lines of the activity log, leaving out sign-ins and views, and writes each in words.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, for Administrators only (`manage_options`)
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_log_label`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_log`: the 10 newest rows except `signed_in`, `file_viewed` and `profile_viewed`; `at` is read as UTC
  - other `users`: the subject’s and actor’s `display_name`, through `get_userdata`

## `cic_dash_measures`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_measures`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_measures` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Gives the measures of success for this academic year, from August 1, and keeps them for an hour so the dashboard doesn't rebuild them on every visit.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, for Administrators only (`manage_options`)
- Calls:
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `cic_dash_measures`: used when its `a` is this academic year's August 1
- Writes:
  - transient `cic_dash_measures`: `{ a, v }` for an hour
- Assumes:
  - The academic year starts at midnight on August 1 in WordPress's time zone setting (`wp_timezone`). The numbers can be up to an hour old; `asOf` says when they were made.

## `cic_dash_links`

- Id: `careers-industry-core/inc/accounts/dashboard.php#cic_dash_links`
- Page: `/codebase/careers-industry-core/inc/accounts/dashboard/#fn-cic_dash_links` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/dashboard.mdx`)

Lists twelve shortcuts into the WordPress screens staff use most, each with a name, a line saying what it is for, and its address.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, for Administrators only (`manage_options`)
- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The twelve addresses are written by hand; nothing checks the screens and tabs exist.
