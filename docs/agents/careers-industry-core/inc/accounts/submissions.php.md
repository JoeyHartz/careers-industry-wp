# careers-industry-core/inc/accounts/submissions.php

Proposals that faculty, partners and alumni send in, how they wait for an Administrator's decision, and how approved jobs reach the job board.

Faculty, partners and alumni can send things in from their account page. There are two kinds. A job is a posting for students, like an internship. A proposal is one of three things: an upcoming event (from faculty), an event idea (from faculty, partners or alumni), or an idea for a sponsored student project (from partners).

Page: `/codebase/careers-industry-core/inc/accounts/submissions/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Documented: 12. With facts: 12.

## `cic_sub_owner_ok`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_sub_owner_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Says whether a person may manage a job or proposal: their organization's while they are a Member, or their own when it belongs to no organization.

- Runs when:
  - rest `POST /ci/v1/me/jobs/close`: from the route callback in this file
  - rest `POST /ci/v1/me/proposals/withdraw`: from the route callback in this file
  - test `dev/checks.php`: its source is read by the S7 checks
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_job_sub`: or `ci_proposal`: its post type
  - post-meta `cic_org`
  - post-meta `cic_by`
  - post `ci_org`: whether the record's organization still exists
  - user-meta `cic_org`: the person's organization, through `cic_user_org`
  - user-meta `cic_status`: through `cic_user_status`

## `cic_day_end`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_day_end`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_day_end` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Works out the last second of a given day in a given time zone, or says the date isn't real.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "apply by" checks
- Called by:
  - `careers-industry-core/inc/accounts/reports.php#cic_report_range`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_fields`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_status`
- Assumes:
  - PURE. Accepts only `YYYY-MM-DD` with a real month and day; anything else gives `null`.

## `cic_job_status`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_job_status`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_job_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Gives a job's status, treating a live job whose apply-by day has ended as closed.

- Runs when:
  - rest `POST /ci/v1/me/jobs/close`: from the route callback in this file
  - test `dev/checks.php`: its source is read by an "apply by" check
- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_day_end`
- Called by:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
  - `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
- Reads:
  - post-meta `cic_status`
  - post-meta `cic_apply_by`: only for a live job
  - option `timezone_string`: the site's time zone (or `gmt_offset` when none is set), through `wp_timezone`
- Assumes:
  - Only a `live` job turns `closed` when its day ends, and nothing is saved; a `pending` job past its date stays `pending`.

Known quirks:

- **question, open** (`expired-pending-job-can-be-approved`, found batch 3 (Accounts)): A pending job whose apply-by date passes while it waits can still be approved: it is saved as `live` and its sender is told "Your job is live", but `cic_job_status` reports it `closed` at once, so it never appears on the job board.

  The form refuses a past date only when the job is sent (`cic_job_fields`). `cic_job_status` turns only `live` jobs into `closed` by date, so the queue still shows the expired job as pending (with "by <date>"), and `cic_sub_decide` approves it without looking at the date, sending `job_live` with ", until its apply-by date". Question for the owner: should the queue mark or refuse such jobs?

  Evidence: careers-industry-core/inc/accounts/submissions.php:80-87, 280-281, 630, 649; careers-industry-core/inc/accounts/admin.php:511.

## `cic_job_data`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_job_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Gathers everything about one job into a single list: what was typed, its pay, its status, staff's reply, when it was sent, who sent it and their organization.

- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_status`
  - `careers-industry-core/inc/accounts/submissions.php#cic_pay_text`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_jobs`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
  - `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
- Reads:
  - post `ci_job_sub`: its title and date
  - post-meta `cic_company`: and `cic_location`, `cic_region`, `cic_program`, `cic_type`, `cic_term`, `cic_pay_min`, `cic_pay_max`, `cic_pay_period`, `cic_benefits`, `cic_link`, `cic_apply_by`, `cic_note`, `cic_reply`, `cic_by`, `cic_org`; `cic_pay` (the old pay line) only when `cic_pay_min` is empty
  - other `the sending account`: its display name, through `get_userdata`
  - post `ci_org`: the organization's title

## `cic_prop_data`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_prop_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Gathers everything about one proposal into a single list, in the same way as a job.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_props`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
- Reads:
  - post `ci_proposal`: its title and date
  - post-meta `cic_kind`: and `cic_details`, `cic_when`, `cic_where`, `cic_program`, `cic_format`, `cic_status`, `cic_reply`, `cic_by`, `cic_org`
  - other `the sending account`: its display name, through `get_userdata`
  - post `ci_org`: the organization's title

## `cic_subs_for`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_subs_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Lists the jobs, or the proposals, that a person sent or that belong to their organization, newest first. One they sent for an organization they have since left is not listed.

- Runs when:
  - test `dev/checks.php`: reads the filter on each record's `cic_org`
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
  - `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - post `ci_job_sub`: or `ci_proposal`, any status, newest 200
  - post-meta `cic_by`
  - post-meta `cic_org`: in the query when the person belongs to an organization
  - post-meta `cic_org`: each found record's, to leave out one for an organization the person has left
  - user-meta `cic_org`: through `cic_user_org`
- Assumes:
  - A record sent for an organization that still exists is listed only while it is the person's organization (as `cic_sub_owner_ok`), so a former Member no longer sees it; one with no organization, or a deleted one, stays with its sender.

## `cic_jobsub_public`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_jobsub_public` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Builds the list of live jobs in the same shape as the automated job feed, so the job board can show both together, and keeps it for an hour.

- Runs when:
  - rest `GET /ci/v1/jobs`: from the route callback in `inc/jobs.php`, which puts this list before the automated feed
- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_status`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_boards`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
- Reads:
  - transient `cic_jobsub_public`
  - post `ci_job_sub`: up to 300 whose `cic_status` is `live`
  - post-meta `cic_by`: to load the senders' accounts in one go
  - post-meta `cic_live_at`: for `found`
- Writes:
  - transient `cic_jobsub_public`: for an hour; this file's hooks delete it whenever a job's post meta changes, a job is saved or one is deleted
- Sends:
  - response `the partner jobs for GET /ci/v1/jobs`: each with `pay`, and `pay_min` and `pay_max` as numbers or `null`, `pay_period` and `benefits`
- Assumes:
  - A job whose apply-by day ends can stay in the kept list for up to an hour.

## `cic_pay_fields`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_pay_fields`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_pay_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Cleans and checks the pay a partner gives for a job: the lowest pay, an optional highest pay, whether it is hourly or yearly, and the benefits.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "pay" checks
- Called by:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_fields`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
- Assumes:
  - PURE. Uses only `sanitize_text_field`, `mb_substr` and PHP built-ins.

## `cic_pay_text`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_pay_text`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_pay_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Writes a job's pay as one line, like `$24–28/hr` or `$60,000–75,000/yr`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "pay line" checks
- Called by:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
- Assumes:
  - PURE. The caller passes numbers as `cic_pay_fields` cleans them.

## `cic_job_fields`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_job_fields`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_job_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Cleans every field of the job form, the pay included, and lists what needs fixing, with a message for each field.

- Runs when:
  - rest `POST /ci/v1/me/jobs`: from the route callback in this file
  - test `dev/checks.php`: its source is read by the "apply by" and "pay" checks
- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_day_end`
  - `careers-industry-core/inc/accounts/submissions.php#cic_pay_fields`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `title`: and `company`, `location`, `term` (200 characters each), `note` (400), `program`, `type`, `region`, `link`, `applyBy`, `payMin`, `payMax`, `payPeriod`, `benefits` (the last four through `cic_pay_fields`, with pay required)
  - option `timezone_string`: the site's time zone (or `gmt_offset` when none is set), through `wp_timezone` and `wp_date`
- Assumes:
  - Returns `[ fields, errors ]`; the caller refuses the job when `errors` isn't empty. Error keys match the form's field names (`applyBy`, not `apply_by`).
  - The pay's fields are keyed `payMin`, `payMax`, `payPeriod`, `benefits`; the caller maps them to the meta keys `cic_pay_min`, `cic_pay_max`, `cic_pay_period`, `cic_benefits`.

## `cic_notify_ir`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_notify_ir`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_notify_ir` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Emails Industry Relations about a new job or proposal, with a link to Accounts › Needs review.

- Runs when:
  - rest `POST /ci/v1/me/jobs`: from the route callback in this file
  - rest `POST /ci/v1/me/proposals`: from the route callback in this file
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_notify`: the `submissions` address, through `cic_notify_to`; with none set, the advising notification address from `cic_adv_opts`, or the option `admin_email`
- Sends:
  - email `New job to review (to you)`: `job_to_review`, to Industry Relations
  - email `New proposal to review (to you)`: `job_proposal_to_review`, to Industry Relations

## `cic_sub_decide`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_sub_decide` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Staff's decision on a job or proposal: approve it (a job goes live, a proposal is accepted) or decline it, save an optional note, and email the person who sent it.

- Runs when:
  - test `dev/checks.php`: reads its body: pending only, the note through `sanitize_textarea_field`, and the pay checked through `cic_pay_fields` before the status is written
  - test `tests/e2e/specs/40-job-pay.spec.js`: approves jobs through Accounts › Needs review, and through the `job-pay-approve` helper in `tests/e2e/mu-plugins/ci-e2e.php`
- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_pay_fields`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Reads:
  - post `ci_job_sub`: or `ci_proposal`
  - post-meta `cic_status`
  - post-meta `cic_pay_min`: through `cic_job_data`, when approving a job with pay edits: pay is required once a job has figures
  - post-meta `cic_by`
  - post-meta `cic_apply_by`: for a job's email
  - post-meta `cic_kind`: for a proposal's email
  - other `the sending account`: its email address
- Writes:
  - post `ci_job_sub`: the title, when staff edited it
  - post-meta `cic_company`: and `cic_location`, `cic_term`, `cic_pay` (only when the old pay line is sent), `cic_note`: staff's edits to a job, through `sanitize_text_field` (the note through `sanitize_textarea_field`, keeping its line breaks)
  - post-meta `cic_pay_min`: and `cic_pay_max`, `cic_pay_period`, `cic_benefits`: staff's pay edits as `cic_pay_fields` cleaned them, only when a job is approved and they aren't all blank
  - post-meta `cic_status`: `live`, `accepted` or `declined`
  - post-meta `cic_reply`: staff's note, as given
  - post-meta `cic_decided`
  - post-meta `cic_live_at`: when a job goes live
  - transient `cic_jobsub_public`: deleted by this file's post meta hooks, for a job
  - table `wp_cic_log`: `job_decided` or `proposal_decided`, through `cic_log`
- Sends:
  - response `WP_Error cic_invalid`: the first pay field's message, when approving a job whose pay edits break a rule; nothing is written
  - email `Job approved (live)`: `job_live`
  - email `Job declined`: `job_declined`
  - email `Proposal accepted`: `job_proposal_accepted`
  - email `Proposal declined`: `job_proposal_declined`
- Assumes:
  - The caller checked the Administrator's capability and nonce, and cleaned `$note` and `$edits` (all but the four pay edits, which `cic_pay_fields` cleans here).
  - Only `pending` may be decided; a job or proposal withdrawn, decided or live since the queue was opened gets "This has already been reviewed." and is left as it is.
