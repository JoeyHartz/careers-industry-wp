# Jobs

## Jobs stored from the feed (IA phase 4, 2026-12-15)

- **Records:** each posting in the GitHub feed is a private post of type `ci_job` (`inc/jobs-store.php`): no public pages, no REST route, no WordPress screens. Meta: `cic_job` (the posting as `cic_jobs_clean()` left it, saved through `wp_slash`), `cic_job_key` (`cic_sj_key()`), `cic_job_state` (`active` or `closed`), `cic_job_first`, `cic_job_closed` and `cic_job_hidden`; `menu_order` is its place in the feed. The post title is a label only: read the posting from `cic_job`.
- **The import:** `cic_jobs_fetch()` hands each successful network read to `cic_jobs_import()`, which follows the pure `cic_jobs_import_plan()` (add, update, reopen, close, order) and saves its counts in the option `cic_jobs_import`. A failed read, a cached copy and an empty list import nothing. `cic_jobs_first_import()` runs it once on a site with no import yet.
- **Readers:** `cic_jobs_active()` (the board's `GET /ci/v1/jobs`, Jobs › Saved and New prospects, Home), kept in the transient `cic_jobs_active` until the next import or Hide; `cic_jobs_state()` (`ok`, `stale` after an import, `failed` with none); `cic_jobs_records()` for Jobs › Active and Closed (`inc/jobs-admin.php`).
- **Staff** can't edit a record's text; Hide from the board (`admin_post_cic_job_hide`, `manage_options`) keeps an Active job off the board. Closed jobs are kept for Trends; uninstall with "delete data" removes them (`CIC_WIPE_POST_TYPES`).
- Tests: the `jobs import:` and `jobs screens:` checks in `dev/checks.php`; `tests/e2e/specs/53-jobs-admin.spec.js`, with the `jobs-import` and `jobs-list` test routes (`sj-reset` and `sj-feed` clear the records with `ci_e2e_jobs_clear()`).

## Pay on submitted jobs

- **Meta on `ci_job_sub`:** `cic_pay_min`, `cic_pay_max` (`""` for one figure), `cic_pay_period` (`hour` or `year`) and `cic_benefits` (at most 200 characters). The old free-text `cic_pay` stays for jobs from before and is never written by the submit route; staff's review can still save it, only through the "Pay (as submitted)" box, which shows only for a job from before. Read a job only through `cic_job_data()`: it gives `payMin`, `payMax`, `payPeriod`, `benefits` and a `pay` line, falling back to `cic_pay` when a job has no `cic_pay_min`.
- **The rules are two pure functions** in `inc/accounts/submissions.php`, checked in `dev/checks.php`: `cic_pay_fields()` cleans and checks the four values (errors keyed `payMin`, `payMax`, `payPeriod`, `benefits`) and `cic_pay_text()` writes the line (`$24–28/hr`, `$60,000–75,000/yr`, `$24.50/hr`). `CIC_JOB_PAY_META` maps the REST keys to the meta keys.
- **Where they apply:** `POST /ci/v1/me/jobs` (`payMin`, `payPeriod` and `benefits` required, `payMax` optional) and approval in `cic_sub_decide()`, from Needs review's `e_pay_min`, `e_pay_max`, `e_pay_period` and `e_benefits` (the old `e_pay` shows only for a job from before). Declining never checks the pay.
- **The job feed** (`GET /ci/v1/jobs`) gives partner jobs `pay`, `pay_min`, `pay_max` (numbers or `null`), `pay_period` and `benefits`. The form's fields are `jb-payMin`, `jb-payMax`, `jb-payPeriod` and `jb-benefits` in `account.js`; the job drawer's `BENEFITS` row is in `site.js`.
- Tests: `tests/e2e/specs/40-job-pay.spec.js`, with the `job-pay-old`, `job-pay-approve` and `job-pay-reset` test routes.
