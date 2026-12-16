# careers-industry-core/inc/jobs-admin.php

Jobs › Active and Jobs › Closed, the two tables of stored jobs, with a search, a program filter, and Hide from the board.

Since 15 December 2026 (step 4 of the admin's new menus), the job feed's postings are kept in WordPress by `jobs-store.php`. This file draws the two tabs that list them, the first two tabs of the Jobs menu:

Page: `/codebase/careers-industry-core/inc/jobs-admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-admin.mdx`)

Documented: 4. With facts: 4.

## `cic_jobs_filter`

- Id: `careers-industry-core/inc/jobs-admin.php#cic_jobs_filter`
- Page: `/codebase/careers-industry-core/inc/jobs-admin/#fn-cic_jobs_filter` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-admin.mdx`)

Keeps the rows that match a search and a program, in their order.

- Runs when:
  - test `dev/checks.php`: the `jobs screens` checks, which lift it and run it with made-up rows
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
- Assumes:
  - PURE.
  - The search matches anywhere in the title, company and location, in any letter case; the program must match exactly; an empty one matches all.

## `cic_jobs_active_page`

- Id: `careers-industry-core/inc/jobs-admin.php#cic_jobs_active_page`
- Page: `/codebase/careers-industry-core/inc/jobs-admin/#fn-cic_jobs_active_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-admin.mdx`)

Draws Jobs › Active.

- Runs when:
  - admin `Jobs › Active`: `admin.php?page=cic-jobs`, the Jobs menu's first tab, through `cic_jobs_tabs` and `cic_jobs_hub`
- Calls:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_jobs_tabs`

## `cic_jobs_closed_page`

- Id: `careers-industry-core/inc/jobs-admin.php#cic_jobs_closed_page`
- Page: `/codebase/careers-industry-core/inc/jobs-admin/#fn-cic_jobs_closed_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-admin.mdx`)

Draws Jobs › Closed.

- Runs when:
  - admin `Jobs › Closed`: `admin.php?page=cic-jobs&tab=closed`, through `cic_jobs_tabs` and `cic_jobs_hub`
- Calls:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_jobs_tabs`

## `cic_jobs_list_page`

- Id: `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
- Page: `/codebase/careers-industry-core/inc/jobs-admin/#fn-cic_jobs_list_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-admin.mdx`)

Draws one of the two tables: Active, with the partner jobs and the Hide buttons, or Closed, with the day each closed.

- Runs when:
  - test `tests/e2e/specs/53-jobs-admin.spec.js`
  - test `tests/e2e/specs/07-admin-look.spec.js`: both tabs, light and dark
- Calls:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_filter`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_first_import`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_state`
  - `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_key`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_saves`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_match`
  - `careers-industry-core/inc/admin-menu.php#cic_org_admin_link`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/helpers.php#cic_list_q`
  - `careers-industry-core/inc/helpers.php#cic_list_search`
  - `careers-industry-core/inc/helpers.php#cic_list_pager`
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_active_page`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_closed_page`
- Reads:
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
  - request `$_GET['program']`: ignored unless one of the rows has that program
  - request `$_GET['s'], $_GET['paged']`: through `cic_list_q`
  - post `ci_job`: the records of the state
- Sends:
  - output `HTML`: a warning when the feed is stale or failed, the search and program filter, the pager, and the `.cic-jobs-table` table; on Active, a form per stored job posting `cic_job_hide` to `admin-post.php` with the `cic_job_hide` nonce
- Assumes:
  - Prints nothing for anyone without `manage_options`.
  - On Closed, the most recently closed first; on Active, partner jobs first, then the feed's order.
  - Partner rows have no Hide button; their Partner label links to Partners › Proposals.
  - The nonce field is written by hand, with no id, so rows don't repeat one.
