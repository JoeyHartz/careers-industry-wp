# careers-industry-core/inc/jobs-store.php

Jobs stored in WordPress. Each posting in the job feed is kept as a private record. Each good read of the feed is imported, a job that leaves the feed is Closed, and the job board reads the Active ones.

The job board's postings come from a list on GitHub that `jobs.php` reads. Until 15 December 2026 the board showed that list as it was read. Since step 4 of the admin's new menus, every posting is also kept in WordPress, as a private record this file looks after. Staff can list those records on Jobs › Active and Jobs › Closed (drawn by `jobs-admin.php`) and keep a job off the board.

Page: `/codebase/careers-industry-core/inc/jobs-store/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Documented: 8. With facts: 8.

## `cic_jobs_import_plan`

- Id: `careers-industry-core/inc/jobs-store.php#cic_jobs_import_plan`
- Page: `/codebase/careers-industry-core/inc/jobs-store/#fn-cic_jobs_import_plan` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Works out what an import changes: which postings are new, which changed, which came back, which left, and which moved.

- Runs when:
  - test `dev/checks.php`: the `jobs import` checks, which lift it and run it with made-up feeds and records
- Called by:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_import`
- Assumes:
  - PURE.
  - An empty feed gives an empty plan, so nothing closes.
  - A posting counts as changed when it isn't identical (`!==`), field order included.
  - A Closed record not in the feed is left alone; only Active ones close.

## `cic_jobs_by_key`

- Id: `careers-industry-core/inc/jobs-store.php#cic_jobs_by_key`
- Page: `/codebase/careers-industry-core/inc/jobs-store/#fn-cic_jobs_by_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Keys the feed's postings by their saved key, keeping the first when the feed repeats one.

- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_key`
- Called by:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_import`
- Assumes:
  - PURE apart from `cic_sj_key`.
  - Items that aren't arrays are dropped; a repeated key keeps the first posting.

## `cic_jobs_stored`

- Id: `careers-industry-core/inc/jobs-store.php#cic_jobs_stored`
- Page: `/codebase/careers-industry-core/inc/jobs-store/#fn-cic_jobs_stored` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Lists every record by its saved key, in the shape the import plan needs.

- Calls:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
- Called by:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_import`
- Reads:
  - post `ci_job`: every published record, through `cic_jobs_records`

## `cic_jobs_import`

- Id: `careers-industry-core/inc/jobs-store.php#cic_jobs_import`
- Page: `/codebase/careers-industry-core/inc/jobs-store/#fn-cic_jobs_import` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Brings the stored jobs in line with one good read of the feed, and notes what changed.

- Runs when:
  - rest `POST /ci-e2e/v1/jobs-import`: test site only
  - rest `POST /ci-e2e/v1/sj-feed`: test site only, for `ok` and `stale`
- Calls:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_by_key`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_import_plan`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_stored`
- Called by:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_first_import`
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
- Reads:
  - post `ci_job`: every record, through `cic_jobs_stored`
- Writes:
  - post `ci_job`: one published post per new posting (`wp_insert_post`), titled with its title as a label; `menu_order` set to its place, and changed with `wp_update_post` when it moves
  - post-meta `cic_job`: the posting, through `wp_slash`; set when new, replaced when the feed changed it
  - post-meta `cic_job_key`: its saved key, when new
  - post-meta `cic_job_state`: `active` when new or back in the feed; `closed` when it left
  - post-meta `cic_job_first`: the time, when new
  - post-meta `cic_job_closed`: the time when it closes; deleted when it comes back
  - transient `cic_jobs_active`: deleted
  - option `cic_jobs_import`: `{time, added, updated, closed, reopened, active}`, not autoloaded
- Assumes:
  - An empty list (or one with no arrays) does nothing, writes no note and hands back `null`.
  - A record's title is never updated after it is made; everything reads `cic_job`.
  - `active` in the note is how many distinct postings the feed had.

## `cic_jobs_records`

- Id: `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
- Page: `/codebase/careers-industry-core/inc/jobs-store/#fn-cic_jobs_records` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Reads the stored jobs, Active, Closed or both, in the feed's order.

- Runs when:
  - rest `GET /ci-e2e/v1/jobs-list`: test site only
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_active`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_stored`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_boards`
- Reads:
  - post `ci_job`: every published record, ordered by `menu_order` then ID, filtered by `cic_job_state` when a state is given
  - post-meta `cic_job`
  - post-meta `cic_job_key`
  - post-meta `cic_job_state`
  - post-meta `cic_job_first`
  - post-meta `cic_job_closed`
  - post-meta `cic_job_hidden`
- Assumes:
  - A state that isn't `closed` reads as `active`; a posting that isn't an array reads as `[]`.
  - Reads every record of the state at once (marked as a shortcut in the code).

## `cic_jobs_first_import`

- Id: `careers-industry-core/inc/jobs-store.php#cic_jobs_first_import`
- Page: `/codebase/careers-industry-core/inc/jobs-store/#fn-cic_jobs_first_import` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Runs the first import on a site that has none yet.

- Calls:
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_import`
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_active`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Reads:
  - option `cic_jobs_import`
- Sends:
  - http `GET <feed address>`: through `cic_jobs_fetch`, only when no copy is saved
- Assumes:
  - Does nothing once an import has been noted.
  - Imports the saved copy or the last good copy too, not only a fresh read.

## `cic_jobs_active`

- Id: `careers-industry-core/inc/jobs-store.php#cic_jobs_active`
- Page: `/codebase/careers-industry-core/inc/jobs-store/#fn-cic_jobs_active` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Hands back the postings the board shows from the feed: the Active jobs, in the feed's order, without the hidden ones.

- Runs when:
  - rest `GET /ci/v1/jobs`: the closure in `jobs.php`
  - test `tests/e2e/specs/53-jobs-admin.spec.js`: through `GET /wp-json/ci/v1/jobs`
- Calls:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_first_import`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_records`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
- Reads:
  - transient `cic_jobs_active`
  - post `ci_job`: the Active records, when the transient is gone
- Writes:
  - transient `cic_jobs_active`: the list for a day; deleted by each import and each Hide or Show
- Assumes:
  - Leaves out hidden jobs and records with no posting.
  - Hands back the postings as the feed gave them, in the feed's order.

## `cic_jobs_state`

- Id: `careers-industry-core/inc/jobs-store.php#cic_jobs_state`
- Page: `/codebase/careers-industry-core/inc/jobs-store/#fn-cic_jobs_state` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-store.mdx`)

Says how the stored jobs stand: ok, stale (the feed failed after the last import) or failed (it never imported).

- Runs when:
  - rest `GET /ci/v1/jobs`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
- Reads:
  - option `cic_jobs_import`
  - option `cic_jobs_last_error`
- Assumes:
  - `failed`: an error and no import; `stale`: an error after an import; else `ok`.
  - Hands back `[state, time of the last import or 0, {time, msg} or null]`.
