# careers-industry-core/inc/jobs-tracking.php

Jobs › Application tracking, what students are applying to, built from their application trackers, by job and by student.

Students keep an application tracker on their account page: each role they applied to (or mean to), with its company, a stage and a date. This file draws Jobs › Application tracking, which puts every tracker together for staff:

Page: `/codebase/careers-industry-core/inc/jobs-tracking/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Documented: 11. With facts: 11.

## `cic_track_stages`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_stages`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_stages` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Lists the tracker's five stages, in its order, with the names people see.

- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_counts`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_entries`
- Assumes:
  - PURE.
  - The same five stages, in the same order, as the account page's tracker (`STAGES` in `account.js`) and the save in `POST /ci/v1/me/apps`.

## `cic_track_entries`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_entries`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_entries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Turns everyone's trackers into one flat list of entries, each knowing whose it is and that person's program, without the notes.

- Runs when:
  - test `dev/checks.php`: the `application tracking` checks, which lift it and run it with made-up trackers
- Calls:
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_stages`
- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Assumes:
  - PURE.
  - An entry with no role is skipped; an unknown stage reads as Applied, as the tracker's save does.
  - The notes are never copied.

## `cic_track_filter`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_filter`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_filter` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Keeps the entries that match the search, the program and the stage.

- Runs when:
  - test `dev/checks.php`: the `application tracking` checks, which lift it and run it with made-up trackers
- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Assumes:
  - PURE.
  - The search matches the role or company in any letter case; the program and stage must match exactly; an empty one matches all.

## `cic_track_counts`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_counts`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Counts the entries at each stage, listing every stage even when none are there.

- Calls:
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_stages`
- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_by_job`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_by_student`
- Assumes:
  - PURE.
  - Every entry's stage is one of the five (`cic_track_entries` makes it so).

## `cic_track_furthest`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_furthest`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_furthest` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Picks the furthest stage from a list: Offer, then Interviewing, Applied, Saved and Closed.

- Runs when:
  - test `dev/checks.php`: the `application tracking` checks, which lift it and run it with made-up trackers
- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_by_student`
- Assumes:
  - PURE.
  - Offer, then Interviewing, Applied, Saved, Closed.
  - The tracker keeps no stage history, so this is the furthest stage among the entries now.

## `cic_track_by_job`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_by_job`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_by_job` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Groups the entries by job, with each job's place on the board, its count at each stage and how many students have it, the most students first.

- Runs when:
  - test `dev/checks.php`: the `application tracking` checks, which lift it and run it with made-up trackers
- Calls:
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_counts`
- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Assumes:
  - PURE.
  - Entries with a saved key group by key; typed roles group by company and role, folded to lower case with spaces collapsed.
  - A saved key missing from `$boards` is `off`; an entry with no key is `typed`.
  - The most students first, then by role, then by company.

## `cic_track_by_student`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_by_student`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_by_student` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Sums up each person's entries: their count at each stage, how many in all, and the furthest stage.

- Runs when:
  - test `dev/checks.php`: the `application tracking` checks, which lift it and run it with made-up trackers
- Calls:
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_counts`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_furthest`
- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Assumes:
  - PURE.

## `cic_track_people`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_people`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Finds the students and alumni who have tracker entries, with what the screen shows about each.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Reads:
  - user-meta `cic_apps`: the tracker; only accounts with the role `ci_student` or `ci_alumni` that have it
  - user-meta `cic_major, cic_grad_year`: a student's, through `cic_user_major_label` and directly
  - user-meta `cic_alum_program, cic_alum_year`: an alum's
- Assumes:
  - Accounts whose kind is no longer student or alumni, or whose tracker is empty, are left out.

## `cic_track_boards`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_boards`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_boards` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Says where each saved key is on the job board: an Active or Closed stored job, or an approved partner job.

- Calls:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
  - `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_key`
- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Reads:
  - post `ci_job`: every stored job's key and state
- Assumes:
  - A stored job wins over a partner job with the same key.

## `cic_track_date`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_track_date`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_track_date` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Writes a tracker date like "Dec 3, 2026", or a dash when it isn't a date.

- Called by:
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Assumes:
  - Anything but `YYYY-MM-DD` becomes a dash.

## `cic_jobs_tracking_page`

- Id: `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Page: `/codebase/careers-industry-core/inc/jobs-tracking/#fn-cic_jobs_tracking_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-tracking.mdx`)

Draws Jobs › Application tracking: the summary, the search and filters, and the By job or By student table.

- Runs when:
  - admin `Jobs › Application tracking`: `admin.php?page=cic-jobs&tab=tracking`, through `cic_jobs_tabs` and `cic_jobs_hub`
  - test `tests/e2e/specs/54-application-tracking.spec.js`
  - test `tests/e2e/specs/07-admin-look.spec.js`: light and dark
- Calls:
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_stages`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_people`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_entries`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_filter`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_counts`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_by_job`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_boards`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_by_student`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_date`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_first_import`
  - `careers-industry-core/inc/helpers.php#cic_list_q`
  - `careers-industry-core/inc/helpers.php#cic_list_search`
  - `careers-industry-core/inc/helpers.php#cic_list_pager`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/admin-menu.php#cic_org_admin_link`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_match`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_jobs_tabs`
- Reads:
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
  - request `$_GET['program'], $_GET['stage'], $_GET['view']`: a program or stage no entry has is ignored; any view but `student` is By job
  - request `$_GET['s'], $_GET['paged']`: through `cic_list_q`
- Sends:
  - output `HTML`: the `.cic-track-sum` summary, the search, program and stage form, the By job and By student links, the pager, and the `.cic-track-table` table; By job's students in a `details` list
- Assumes:
  - Prints nothing for anyone without `manage_options`.
  - Students' notes are never shown.
  - Alumni are listed, marked Alum.
