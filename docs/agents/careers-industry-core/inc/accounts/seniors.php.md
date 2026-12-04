# careers-industry-core/inc/accounts/seniors.php

Reminding graduating students to add a personal email before their NetID stops working, by email each month from March to May.

A student signs in with their NetID, their university sign-in name. It stops working about a year after they graduate. In June, the site turns each graduating student's account into an Alumni account, but only if it has a confirmed personal email address to sign in with afterwards.

Page: `/codebase/careers-industry-core/inc/accounts/seniors/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/seniors.mdx`)

Documented: 2. With facts: 2.

## `cic_seniors_missing_email`

- Id: `careers-industry-core/inc/accounts/seniors.php#cic_seniors_missing_email`
- Page: `/codebase/careers-industry-core/inc/accounts/seniors/#fn-cic_seniors_missing_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/seniors.mdx`)

Finds every student graduating this year who has no personal email, or hasn't confirmed it yet.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`
- Called by:
  - `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`
- Reads:
  - user-meta `cic_grad_year`: every account in the `ci_student` role whose graduation year is this year, by `wp_date( 'Y' )`
  - user-meta `cic_profile`: its `personal_email`, through `cic_profile`
- Assumes:
  - No limit on how many accounts it reads. It does not look at the month.

Known quirks:

- **question, open** (`seniors-missing-query-duplicated`, found batch 3 (Accounts)): This function repeats the query and the test of cic_seniors() in convert.php (its 'missing' list), so the two can drift apart. The daily email could use cic_seniors()['missing'] instead.

  Evidence: careers-industry-core/inc/accounts/seniors.php:11-26 (get_users role ci_student, meta cic_grad_year = wp_date('Y'), kept when ! is_email( personal_email ) || ! cic_pemail_confirmed) vs convert.php:17-41 (the same get_users arguments plus orderby display_name, and the same test split into ready and missing).

## `cic_seniors_daily`

- Id: `careers-industry-core/inc/accounts/seniors.php#cic_seniors_daily`
- Page: `/codebase/careers-industry-core/inc/accounts/seniors/#fn-cic_seniors_daily` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/seniors.mdx`)

Each day in March, April and May, queues the "Add a personal email" email for every senior still missing one who hasn't had it this month.

- Runs when:
  - cron `cic_acct_daily`: through a closure in `core.php`, each morning
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: runs the cron event `cic_acct_daily` through the test-only routes
  - test `dev/checks.php`: reads its body: the month is marked only when the email was queued
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_opts`
  - `careers-industry-core/inc/accounts/seniors.php#cic_seniors_missing_email`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_acct`: the `seniors` switch, through `cic_acct_opts`
  - user-meta `cic_senior_mailed`: the year and month it last queued the email for this person
- Writes:
  - user-meta `cic_senior_mailed`: this year and month, like `2027-03`, only when the email was queued
- Sends:
  - email `Add a personal email (seniors)`: `alumni_add_personal_email`, through the mail queue, at most once a month in March, April and May
- Assumes:
  - The month is in WordPress's time zone setting (`wp_date`). When `cic_email_queue` hands back false (the queue couldn't take it), `cic_senior_mailed` is not set, so the next morning tries again.

Known quirks:

- **question, open** (`senior-reminder-manual-and-daily-overlap`, found batch 3 (Accounts)): Staff's "send reminders" button in Accounts › Graduating sends the same email without reading or setting `cic_senior_mailed`, so a senior can get the manual reminder and the automatic one in the same month, or on the same day.

  The two also greet people differently: the button uses `first_name` or the whole display name, while the daily run uses `first_name`, else the first word of the display name, else "there".

  Evidence: careers-industry-core/inc/accounts/convert.php:213-229 (cic_convert_actions 'remind': cic_email_queue( 'alumni_add_personal_email', … ) for each cic_seniors()['missing'], no meta written; convert.php:216 the greeting) vs seniors.php:56 and :69 (the daily run's monthly mark, now written only when the email was queued) and seniors.php:59 (its greeting).
- **comment-mismatch, open** (`seniors-comment-says-conversion-later`, found batch 3 (Accounts)): The file's top comment says "The June conversion to Alumni comes in stage 3", but the conversion now exists in convert.php.

  Evidence: careers-industry-core/inc/accounts/seniors.php:5; convert.php:2-10 and cic_convert_run (convert.php:146).
