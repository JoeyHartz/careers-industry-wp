# careers-industry-core/inc/jobs.php

The Jobs & Internships feed. It reads the list of postings from a GitHub repository, keeps a copy so the board survives an outage, serves it at /wp-json/ci/v1/jobs, and draws the Job board feed settings screen.

The Jobs & Internships board on the site doesn't keep its postings in WordPress. They come from a file called `postings.json`, kept in a public repository on GitHub that is updated every weekday. The file is written in JSON, a plain-text way to write a list.

Page: `/codebase/careers-industry-core/inc/jobs/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs.mdx`)

Documented: 6. With facts: 6.

## `cic_jobs_opts`

- Id: `careers-industry-core/inc/jobs.php#cic_jobs_opts`
- Page: `/codebase/careers-industry-core/inc/jobs/#fn-cic_jobs_opts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs.mdx`)

Reads the job feed's settings, with the defaults filling any gap.

- Called by:
  - `careers-industry-core/inc/jobs.php#cic_jobs_feed_url`
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
  - `careers-industry-core/inc/jobs.php#cic_jobs_key`
  - `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
- Reads:
  - option `cic_jobs`: each missing key filled from `CIC_JOBS_DEFAULTS`
- Assumes:
  - Hands back `repo`, `branch`, `path` and `cache` (minutes); a saved option is not checked again here, only by the setting's sanitize callback when it is saved.

## `cic_jobs_feed_url`

- Id: `careers-industry-core/inc/jobs.php#cic_jobs_feed_url`
- Page: `/codebase/careers-industry-core/inc/jobs/#fn-cic_jobs_feed_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs.mdx`)

Turns whatever link staff typed into the address of the raw JSON file to fetch.

- Runs when:
  - filter `sanitize_option_cic_jobs`: the `register_setting` sanitize callback at `admin_init` calls it with the cleaned settings, to delete that address's saved copy
- Calls:
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
- Called by:
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
  - `careers-industry-core/inc/jobs.php#cic_jobs_key`
  - `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - option `cic_jobs`: through `cic_jobs_opts`, only when no settings are passed
- Assumes:
  - PURE when settings are passed.
  - A `raw.githubusercontent.com` link, any link ending in `.json` (with or without a query) and anything unrecognized are used as typed; a `github.com/…/blob/…` link becomes its raw address; a plain `github.com/owner/repo` link is joined with `branch` (default `main`) and `path` (default `postings.json`).

## `cic_jobs_key`

- Id: `careers-industry-core/inc/jobs.php#cic_jobs_key`
- Page: `/codebase/careers-industry-core/inc/jobs/#fn-cic_jobs_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs.mdx`)

Makes the name the saved copy of the feed is kept under: `cic_jobs_` and a code made from the feed's address.

- Calls:
  - `careers-industry-core/inc/jobs.php#cic_jobs_feed_url`
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
- Called by:
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
  - `careers-industry-core/inc/jobs.php#cic_jobs_fresh`
- Reads:
  - option `cic_jobs`: through `cic_jobs_opts`
- Assumes:
  - Each feed address has its own transient name, so changing the address never serves the old feed's copy.

Known quirks:

- **comment-mismatch, open** (`jobs-key-carries-fetch-docblock`, found batch 4 (rest of the plugin)): The docblock above `cic_jobs_key` describes `cic_jobs_fetch` (fetch, cache, last good copy, returns postings or WP_Error), not this function.

  Evidence: careers-industry-core/inc/jobs.php:45-48: the comment 'Fetch + cache. On failure, returns the last good copy…' sits directly above `function cic_jobs_key()` at :49. `cic_jobs_fetch` at :55 has no comment of its own.

## `cic_jobs_fresh`

- Id: `careers-industry-core/inc/jobs.php#cic_jobs_fresh`
- Page: `/codebase/careers-industry-core/inc/jobs/#fn-cic_jobs_fresh` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs.mdx`)

Says whether the saved copy is still within its "Refresh every" time and the last fetch didn't fail.

- Runs when:
  - cron `cic_cron_feeds`: every 10 minutes, from the closure in `careers-industry-core.php`, which fetches with `cic_jobs_fetch( true )` when this is false
- Calls:
  - `careers-industry-core/inc/jobs.php#cic_jobs_key`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `cic_jobs_<md5 of the feed address>`
  - transient `cic_jobs_fail`
- Assumes:
  - True only while the copy's transient exists and no failure is recorded; after a failed fetch that fell back to the last good copy, the 5-minute copy also counts as fresh.

## `cic_jobs_fetch`

- Id: `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
- Page: `/codebase/careers-industry-core/inc/jobs/#fn-cic_jobs_fetch` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs.mdx`)

Hands back the list of postings: the saved copy when there is one, otherwise a fresh fetch from GitHub, falling back to the last good copy when the fetch fails.

- Runs when:
  - rest `GET /ci/v1/jobs`: public; the closure merges approved submitted jobs (`cic_jobsub_public`) before the feed's postings, answers 502 with `{error}` only when the feed failed and there are none, and sends `Cache-Control: public, max-age=300`
  - cron `cic_jobs_refresh`: a single event this function schedules; the closure calls it with `$force = true`
  - cron `cic_cron_feeds`: from the closure in `careers-industry-core.php`, with `$force = true`, when `cic_jobs_fresh()` is false
  - admin `Refresh feed now (POST `cic_jobs_refresh` at `admin_init`)`: `manage_options` and the `cic_jobs_refresh` nonce; forced; the result is flashed with `cic_flash` and `cic_flash_back`
  - cli `tests/e2e/setup.sh`: `wp eval 'cic_jobs_fetch( true ); …'`
  - test `tests/e2e/specs/01-public.spec.js`: through `GET /wp-json/ci/v1/jobs`
- Calls:
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
  - `careers-industry-core/inc/jobs.php#cic_jobs_feed_url`
  - `careers-industry-core/inc/jobs.php#cic_jobs_key`
  - `careers-industry-core/inc/helpers.php#cic_feed_copy`
  - `careers-industry-core/inc/helpers.php#cic_http_get`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
- Reads:
  - transient `cic_jobs_<md5 of the feed address>`: skipped when `$force`
  - option `cic_jobs_stale`: the last good copy `{key, time, data}`, used through `cic_feed_copy` while under `CIC_JOBS_STALE_MAX` (one day) old and for the same key
  - transient `cic_jobs_fail`: skipped when `$force`
  - option `cron`: `wp_next_scheduled( 'cic_jobs_refresh' )`
  - option `cic_jobs`: through `cic_jobs_opts`
- Writes:
  - transient `cic_jobs_<md5 of the feed address>`: the list for `cache` minutes (at least 1) on success; the last good copy for 5 minutes after a failure; deleted after a failure with no usable copy
  - transient `cic_jobs_fail`: the error message for 5 minutes when a fetch fails with no usable copy; deleted on success
  - option `cic_jobs_stale`: `{key, time, data}` on success, not autoloaded
  - option `cic_jobs_last_ok`: the time of the success, not autoloaded
  - option `cic_jobs_last_error`: `{time, msg}` on failure, not autoloaded; deleted on success
  - option `cron`: a single `cic_jobs_refresh` event for now, when an old copy is handed out and none is waiting
- Sends:
  - http `GET <feed address>`: through `cic_http_get`, `Accept: application/json`, 12-second timeout; only when no copy can be used, or when forced
- Assumes:
  - Hands back an array of postings or a `WP_Error` (`cic_jobs_http` or `cic_jobs_json`).
  - Any JSON array is accepted, including an empty list or an object: only its array-valued items are kept, renumbered from 0.

Known quirks:

- **question, open** (`jobs-fetch-accepts-any-json-array`, found batch 4 (rest of the plugin)): Any JSON array counts as a good feed, including an empty list, an object or a list of non-objects. It replaces the last good copy.

  If the feed briefly publishes `[]`, or an object such as `{"postings": [...]}` or `{"message":"x"}`, the board shows that. An object keeps only its array-valued members, so it becomes an empty list or one odd posting. The day-old fallback copy (`cic_jobs_stale`) is also overwritten, so the board can't fall back to the real postings, and shows only partners' jobs until the feed returns real postings. The error message at :85 says "isn't a JSON list of postings", but an object is accepted. Should an empty or non-list answer count as a failure that keeps the last good copy?

  Evidence: careers-industry-core/inc/jobs.php:83-86 checks only `is_array( $data )`. Then :106-119 deletes `cic_jobs_fail`, keeps only array-valued items (:107), saves the list as the current copy and as `cic_jobs_stale`, and deletes `cic_jobs_last_error`.

## `cic_jobs_settings_page`

- Id: `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
- Page: `/codebase/careers-industry-core/inc/jobs/#fn-cic_jobs_settings_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs.mdx`)

Draws Careers & Industry › Settings › Job board feed: the four settings, which address is being read, whether it works, and a button to fetch now.

- Calls:
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
  - `careers-industry-core/inc/jobs.php#cic_jobs_feed_url`
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
  - `careers-industry-core/inc/helpers.php#cic_status_line`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - option `cic_jobs`
  - option `cic_jobs_last_error`
  - option `cic_jobs_last_ok`
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
- Sends:
  - output `HTML`: the Job Board settings form (posts to `options.php` with `settings_fields( 'cic_jobs' )`), the feed being read and its status, and a separate Refresh feed now form with the `cic_jobs_refresh` nonce
- Assumes:
  - Prints nothing for anyone without `manage_options`.
  - Calls `cic_jobs_fetch()` unforced, so it can wait up to 12 seconds on the feed when no copy is saved.

Known quirks:

- **comment-mismatch, open** (`jobs-header-names-old-settings-path`, found batch 4 (rest of the plugin)): The file's header says the screen is at Settings › Careers & Industry › Job Board. It is really the Job board feed tab of Careers & Industry › Settings, and its heading says Job Board.

  Evidence: careers-industry-core/inc/jobs.php:5 ('Settings › Careers & Industry › Job Board'); careers-industry-core/inc/admin-menu.php:296 (`'jobs' => [ 'Job board feed', 'cic_jobs_settings_page' ]` in `cic_settings_hub`); jobs.php:205 (`<h1>Job Board</h1>`).
