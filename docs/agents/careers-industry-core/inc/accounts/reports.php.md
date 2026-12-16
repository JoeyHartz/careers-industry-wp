# careers-industry-core/inc/accounts/reports.php

Making and removing Administrators, and the ten activity reports in Reports, each with a CSV download.

This file does two jobs for Industry Relations staff. The first is the Administrators part of Settings › Administration: who has full access to the site, a form to make someone an Administrator by their NetID (their university sign-in name), and a Remove button for each of the others.

Page: `/codebase/careers-industry-core/inc/accounts/reports/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/reports.mdx`)

Documented: 5. With facts: 5.

## `cic_admins_actions`

- Id: `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`
- Page: `/codebase/careers-industry-core/inc/accounts/reports/#fn-cic_admins_actions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/reports.mdx`)

Handles the two forms on the Administrators tab: making someone an Administrator by their NetID, and removing an Administrator. It hands back a message for staff.

- Runs when:
  - call `careers-industry-core/inc/admin-menu.php`: the `admin_init` code, for any form sent by someone with `manage_options`; it flashes the answer and redirects back
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/accounts/signin.php#cic_netid_login_url`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
- Reads:
  - request `cic_adm_do`: `add` or `remove`
  - request `_wpnonce`: checked against `cic_adm_do`
  - request `netid, first, last`: `add`
  - request `user`: `remove`
  - table `wp_users`: `add`: an account whose login or email is `<netid>@illinois.edu`
  - user-meta `wp_capabilities`: `remove`: how many accounts have the administrator role
  - user-meta `cic_prev_role`: `remove`: the role to give back
- Writes:
  - table `wp_users`: `add` with no account yet: a new one, login and email `<netid>@illinois.edu`, a random 40-character password
  - user-meta `wp_capabilities`: `add`: `administrator`. `remove`: the saved role, or `ci_faculty`
  - user-meta `cic_prev_role`: `add`: the account's first role, when it had one. `remove`: deleted
  - user-meta `cic_status`: `add`: `approved`
  - user-meta `first_name, last_name`: `add` with no account yet
  - table `wp_cic_log`: `admin_created` ("NetID …") or `admin_removed` ("Now <role name>")
- Sends:
  - email `admin_added`: "Made an Administrator", to the account's email, with who added them and the NetID sign-in link that returns to the dashboard
  - response `a message for staff`: success or a reason, such as "Enter a NetID (letters and numbers, without @illinois.edu).", "You can’t remove yourself. Ask another Administrator." or "The site needs at least one Administrator."; an empty string when the form wasn't this one
- Assumes:
  - `check_admin_referer` stops the request with WordPress's "link has expired" page when the nonce is wrong.
  - A NetID is a letter, then 1 to 15 letters or digits, after `@illinois.edu` is cut off and it is lowercased.
  - `remove` counts accounts with the `administrator` role and refuses when there are fewer than two; it does not end the removed person's sessions.

Known quirks:

- **question, open** (`admin-promotion-overwrites-prev-role`, found batch 3 (Accounts)): Making a suspended account an Administrator overwrites the role suspension saved in cic_prev_role, and removing them later gives back the Pending role with status approved, which reads as Pending.

  An edge case (promoting a suspended or Pending account), but the account's original role is lost and it lands back in Needs review rather than in its old group. The two features share one meta key without knowing about each other.

  Evidence: careers-industry-core/inc/accounts/reports.php:47-52 saves `reset( $u->roles )` (here `ci_pending`) to `cic_prev_role` and sets `cic_status` to `approved`; core.php:753-758 suspension keeps the real role in the same `cic_prev_role` key; reports.php:103-106 restores `ci_pending` because it is a real role; core.php:281-287 `cic_user_status` gives `pending` for the Pending role with status `approved`.

## `cic_accounts_admins`

- Id: `careers-industry-core/inc/accounts/reports.php#cic_accounts_admins`
- Page: `/codebase/careers-industry-core/inc/accounts/reports/#fn-cic_accounts_admins` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/reports.mdx`)

Draws the Administrators part of Settings › Administration: a table of every Administrator with how they sign in and a Remove button, and the form to make someone an Administrator.

- Runs when:
  - test `tests/e2e/specs/06-admin.spec.js`: opens Settings › Administration and checks the Administrators heading
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_team`
- Reads:
  - user-meta `wp_capabilities`: every account with the `administrator` role, by display name
- Sends:
  - output `the Administrators part of Settings › Administration`: a table with a Remove form (nonce `cic_adm_do`) for every other Administrator while there are two or more, and the Make Administrator form
- Assumes:
  - Its caller has checked `manage_options`; both forms are handled by `cic_admins_actions`.

## `cic_report_range`

- Id: `careers-industry-core/inc/accounts/reports.php#cic_report_range`
- Page: `/codebase/careers-industry-core/inc/accounts/reports/#fn-cic_report_range` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/reports.mdx`)

Reads the report's date range from the address, puts today in place of a missing or impossible end date and the date 12 months ago in place of a missing or impossible start date, and works out the first and last moments of the range.

- Runs when:
  - test `dev/checks.php`: its source is read by the Q11 "reports" check
- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_day_end`
- Called by:
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`
- Reads:
  - request `from, to`: from the address, as `YYYY-MM-DD`
  - option `timezone_string`: WordPress's time zone, through `wp_timezone`
- Assumes:
  - A missing or impossible `to` becomes today, and a missing or impossible `from` becomes the date 12 months before today (whatever `to` is), both in the site's time zone. It does not check that `from` comes before `to`.
  - Returns `[ from, to, start of from, 23:59:59 on to ]`, the last two as timestamps.

## `cic_report`

- Id: `careers-industry-core/inc/accounts/reports.php#cic_report`
- Page: `/codebase/careers-industry-core/inc/accounts/reports/#fn-cic_report` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/reports.mdx`)

Builds one report for a range of dates: its title, a sentence saying what it counts, the column headings and the rows. There are ten.

- Runs when:
  - admin `admin_post_cic_report_csv`: the closure in this file that sends a report as a CSV file
  - test `tests/e2e/specs/38-career-interests.spec.js`: the `sharing` and `interests` reports
  - test `dev/checks.php`: its source is read by the Q11 (`date_query` in the site's time) and P16 (`measures`) checks
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
  - `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/files.php#cic_files`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_shares`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_mysql`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_members_by_org`
  - `careers-industry-core/inc/accounts/convert.php#cic_seniors`
- Called by:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_measures`
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`
- Reads:
  - table `wp_users`: names in `views` and `invites`; a missing account shows as "Deleted account"
  - user-meta `wp_capabilities`: accounts by role: the six `ci_` roles (`accounts`, `measures`), `ci_student` (`sharing`, `measures`)
  - user-meta `cic_req_role, cic_approved_at, cic_onboarded, cic_converted`: `accounts` and `measures`
  - user-meta `cic_grad_year, cic_major`: `sharing`; `cic_major` also picks the ID and GD students in `measures`
  - user-meta `cic_profile, cic_files, cic_share, cic_org`: through `cic_profile`, `cic_files`, `cic_student_shares`, `cic_user_org` and `cic_members_by_org`
  - post `ci_job_sub`: `jobs` and `measures`: submitted in the range, by `post_date` in the site's time
  - post-meta `cic_live_at`: a job that went live
  - post `ci_proposal`: `proposals`: submitted in the range
  - post `ci_adv_request`: `advising`: `ci_start` in the range
  - post-meta `ci_start, ci_status`: `advising`
  - post `ci_org`: `measures`, through `cic_orgs_all`
  - table `wp_cic_signups`: `events` and `measures`: rows whose `event_ts` is in the range
  - table `wp_cic_log`: `views`: `profile_viewed` and `file_viewed` in the range, newest first, at most 5000
  - table `wp_cic_invites`: `invites`: `created` in the range (UTC)
- Assumes:
  - `$a` and `$b` are timestamps. Returns `[ title, description, column headings, rows ]` for the ten report keys, or `null` for any other key.
  - `interests` ignores the range: it hands back `cic_ci_report()` as it is. `sharing`, the student and senior measures and "Students converted to Alumni" count today's accounts, not the range.
  - `events` counts any sign-up status other than `confirmed` and `waitlist` as cancelled.
  - The caller has checked `manage_options`.

Known quirks:

- **text-mismatch, open** (`report-org-member-not-approved`, found batch 3 (Accounts)): The measure "Organizations with an approved member" counts organizations with any linked account, approved or not.

  An organization whose only linked account is suspended or still Pending is counted. The label promises an approved member.

  Evidence: careers-industry-core/inc/accounts/reports.php:394 counts `cic_members_by_org()` keys that are organizations; admin.php:65-73 `cic_members_by_org` reads every `cic_org` user meta with no status or role check; core.php:758-759 suspending sets the role to `ci_pending` and status `suspended` but keeps `cic_org`; admin.php:230-233 staff can link any account, a Pending one too, to an organization; reports.php:459 (the label).
- **question, open** (`report-jobs-approved-by-submission-date`, found batch 3 (Accounts)): "Partner and faculty jobs approved" counts jobs submitted in the range that later went live, not jobs approved in the range, and includes jobs from any submitter.

  A job submitted before the range and approved inside it is not counted; one submitted at the end of the range and approved later is. `cic_live_at` holds the approval time and could be compared instead. Alumni approved as Employer Partners can also submit jobs (`CIC_ALUM_EMPLOYER_FEATURES`), so the count isn't only partners and faculty.

  Evidence: careers-industry-core/inc/accounts/reports.php:395-413: `ci_job_sub` posts with `cic_live_at` EXISTS and a `date_query` on `post_date` (the submission date); reports.php:460 labels it "Partner and faculty jobs approved" with a per-month rate over the range; submissions.php:634-636 sets `cic_live_at` to the approval time.
- **question, open** (`profile-views-report-capped-5000`, found batch 3 (Accounts)): The "Who viewed student profiles" report and its CSV stop at the newest 5000 views without saying so.

  For a busy 90 days the table and the downloaded CSV would be silently incomplete for the older part of the range.

  Evidence: careers-industry-core/inc/accounts/reports.php:313 `... ORDER BY id DESC LIMIT 5000`; reports.php:320 the description mentions only the 90-day log limit.
- **question, open** (`approval-time-negative-waits`, found batch 3 (Accounts)): The two approval-time figures differ: `accounts` floors each wait at 0 days, `measures` does not, so the measure can average in negative waits.

  When `cic_onboarded` is later than `cic_approved_at`, the Measures of success average (and the dashboard's copy of it, kept for an hour in the transient `cic_dash_measures`) is pulled down, while the New accounts report shows 0 for the same account.

  Evidence: careers-industry-core/inc/accounts/reports.php:185 `max( 0, ( $ap - $st ) / DAY_IN_SECONDS )` in `accounts`; reports.php:433 `$d[] = ( $ap - $s0 ) / DAY_IN_SECONDS;` in `measures`.

## `cic_accounts_reports`

- Id: `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`
- Page: `/codebase/careers-industry-core/inc/accounts/reports/#fn-cic_accounts_reports` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/reports.mdx`)

Draws the Reports tab: the date range, a button for each report, the chosen report as a table, and its Download CSV link.

- Runs when:
  - admin `Reports, Reports tab`: the `reports` tab of `cic_reports_hub` in admin-menu.php
  - test `tests/e2e/specs/06-admin.spec.js`: opens the Reports page and its tabs
  - test `tests/e2e/specs/38-career-interests.spec.js`: reads the `sharing` and `interests` tables
- Calls:
  - `careers-industry-core/inc/accounts/reports.php#cic_report_range`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_reports_hub`
- Reads:
  - request `r`: the report key; anything not in `CIC_REPORTS` becomes `measures`
  - request `from, to`: through `cic_report_range`
- Sends:
  - output `the Reports tab`: the date form, a button per report, the report's title and description, a Download CSV link (nonce `cic_report_csv`), and the table or "Nothing in this date range."
- Assumes:
  - Its caller has checked `manage_options`. Every cell is escaped as text.
