# careers-industry-core/inc/accounts/submissions.php

Jobs and proposals that faculty, partners and alumni send in, how they wait for an Administrator's decision, and how approved jobs reach the job board.

Faculty, partners and alumni can send things in from their account page. There are two kinds. A job is a posting for students, like an internship. A proposal is one of three things: an upcoming event (from faculty), an event idea (from faculty, partners or alumni), or an idea for a sponsored student project (from partners).

Page: `/codebase/careers-industry-core/inc/accounts/submissions/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Documented: 10. With facts: 10.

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

Gathers everything about one job into a single list: what was typed, its status, staff's reply, when it was sent, who sent it and their organization.

- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_status`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_jobs`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
  - `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
- Reads:
  - post `ci_job_sub`: its title and date
  - post-meta `cic_company`: and `cic_location`, `cic_region`, `cic_program`, `cic_type`, `cic_term`, `cic_pay`, `cic_link`, `cic_apply_by`, `cic_note`, `cic_reply`, `cic_by`, `cic_org`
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

Lists the jobs, or the proposals, that a person sent or that belong to their organization, newest first.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
  - `careers-industry-core/inc/accounts/submissions.php#cic_prop_data`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - post `ci_job_sub`: or `ci_proposal`, any status, newest 200
  - post-meta `cic_by`
  - post-meta `cic_org`: only when the person belongs to an organization
  - user-meta `cic_org`: through `cic_user_org`
- Assumes:
  - Matches `cic_by` whatever the record's organization, so a former Member still sees records they sent for their old organization.

Known quirks:

- **bug, open** (`former-member-sees-org-submissions`, found batch 3 (Accounts)): A former Member's account page still lists the jobs and proposals they sent for their old organization, with Close or Withdraw buttons, but `cic_sub_owner_ok` refuses them and the routes answer "That job wasn't found."

  `cic_subs_for` matches `cic_by` = the person whatever the record's `cic_org`, while `cic_sub_owner_ok` lets only current Members manage a record whose organization still exists. `cic_me_data` asks for the jobs whenever the person may still submit jobs or now belongs to an organization (another one included), and for proposals whenever they have `cic_propose`. `account.js` shows Close/Withdraw for any `live` or `pending` job and any `pending` proposal. The file's header says partners' submissions belong to their organization and stay when someone leaves.

  Evidence: careers-industry-core/inc/accounts/submissions.php:143-158, 63-66, 406-407, 501-502; careers-industry-core/inc/accounts/rest.php:174-175; careers-industry/assets/js/account.js:1230, 1257.

## `cic_jobsub_public`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_jobsub_public` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Builds the list of live jobs in the same shape as the automated job feed, so the job board can show both together, and keeps it for an hour.

- Runs when:
  - rest `GET /ci/v1/jobs`: from the route callback in `inc/jobs.php`, which puts this list before the automated feed
- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_status`
  - `careers-industry-core/inc/accounts/submissions.php#cic_job_data`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `cic_jobsub_public`
  - post `ci_job_sub`: up to 300 whose `cic_status` is `live`
  - post-meta `cic_by`: to load the senders' accounts in one go
  - post-meta `cic_live_at`: for `found`
- Writes:
  - transient `cic_jobsub_public`: for an hour; this file's hooks delete it whenever a job's post meta changes, a job is saved or one is deleted
- Assumes:
  - A job whose apply-by day ends can stay in the kept list for up to an hour.

## `cic_job_fields`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_job_fields`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_job_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Cleans every field of the job form and lists what needs fixing, with a message for each field.

- Runs when:
  - rest `POST /ci/v1/me/jobs`: from the route callback in this file
  - test `dev/checks.php`: its source is read by an "apply by" check
- Calls:
  - `careers-industry-core/inc/accounts/submissions.php#cic_day_end`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `title`: and `company`, `location`, `term`, `pay` (200 characters each), `note` (400), `program`, `type`, `region`, `link`, `applyBy`
  - option `timezone_string`: the site's time zone (or `gmt_offset` when none is set), through `wp_timezone` and `wp_date`
- Assumes:
  - Returns `[ fields, errors ]`; the caller refuses the job when `errors` isn't empty. Error keys match the form's field names (`applyBy`, not `apply_by`).

## `cic_notify_ir`

- Id: `careers-industry-core/inc/accounts/submissions.php#cic_notify_ir`
- Page: `/codebase/careers-industry-core/inc/accounts/submissions/#fn-cic_notify_ir` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`)

Emails Industry Relations about a new job or proposal, with a link to the review queue.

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

- Calls:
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
  - post-meta `cic_by`
  - post-meta `cic_apply_by`: for a job's email
  - post-meta `cic_kind`: for a proposal's email
  - other `the sending account`: its email address
- Writes:
  - post `ci_job_sub`: the title, when staff edited it
  - post-meta `cic_company`: and `cic_location`, `cic_term`, `cic_pay`, `cic_note`: staff's edits to a job, each through `sanitize_text_field`
  - post-meta `cic_status`: `live`, `accepted`, `closed` or `declined`
  - post-meta `cic_reply`: staff's note, as given
  - post-meta `cic_decided`
  - post-meta `cic_live_at`: when a job goes live
  - transient `cic_jobsub_public`: deleted by this file's post meta hooks, for a job
  - table `wp_cic_log`: `job_decided` or `proposal_decided`, through `cic_log`
- Sends:
  - email `Job approved (live)`: `job_live`
  - email `Job declined`: `job_declined`, unless a live job was closed (a withdrawn, declined or closed job declined again is emailed again)
  - email `Proposal accepted`: `job_proposal_accepted`
  - email `Proposal declined`: `job_proposal_declined`
- Assumes:
  - The caller checked the Administrator's capability and nonce, and cleaned `$note` and `$edits`.
  - Only `pending` may be decided, except that a job can be declined in any status: a live one becomes `closed` without an email, any other becomes `declined` and is emailed again.

Known quirks:

- **bug, open** (`job-note-loses-line-breaks-on-decision`, found batch 3 (Accounts)): A job's note loses its line breaks when staff decide it from the Review queue. The queue always sends the note's textarea as e_note, and cic_sub_decide saves every edited field with sanitize_text_field, which removes the line breaks that sanitize_textarea_field kept.

  `cic_job_fields` cleans the submitter's note with `sanitize_textarea_field` (keeps line breaks), and `cic_accounts_actions` cleans the `e_note` edit with `sanitize_textarea_field` too, but `cic_sub_decide` runs every edited field, the note included, through `sanitize_text_field` before saving. It happens on approve and decline alike, even when staff didn't touch the note, because the field is always in the form.

  Evidence: careers-industry-core/inc/accounts/admin.php:510-511 (e_note textarea), :288-291 (sanitize_textarea_field, passed on as edits['note']); careers-industry-core/inc/accounts/submissions.php:624-628 (sanitize_text_field on every edit); careers-industry-core/inc/accounts/submissions.php:241 (the note was saved with sanitize_textarea_field at submission).
- **bug, open** (`job-decline-ignores-status`, found batch 3 (Accounts)): Any job that isn't pending can still be declined: a withdrawn, declined or closed job becomes `declined` and its sender is emailed "We weren't able to post" again, and declining a live job closes it with no email while staff's screen still says the person was emailed.

  The guard is `status !== 'pending' && ! ( $job && ! $approve )`, so every decline of a job passes it, and staff's edits are saved too. The new status is then `closed` for a stored-`live` job and `declined` for any other, and the email goes out unless the status is `closed`. The review queue lists only pending jobs (`cic_pending_subs`), and the jobs list offers only Close (`sub_close`, which doesn't call this), so this happens when staff press Decline on a queue page opened before the submitter withdrew the job or before another Administrator approved or declined it. `cic_accounts_actions` shows "Done. The person who submitted it has been emailed." whenever this returns `true`.

  Evidence: careers-industry-core/inc/accounts/submissions.php:612, 630, 639-641, 652; careers-industry-core/inc/accounts/admin.php:294, 401, 956.
