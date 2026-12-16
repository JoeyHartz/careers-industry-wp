# careers-industry-core/inc/jobs-trends.php

Jobs › Trends, the job board feed's Skills, Timing and Pay figures, read from the feed repository's report files and counted the way the feed's own Trends pages count them.

The job board feed is a separate repository on GitHub. Besides the postings, it publishes three report files with each build: `reports/skills-dashboard.json`, `reports/timing.json` and `reports/pay.json`. Each holds one anonymous row of numbers per posting it counted, with the lists of names those numbers point to. The feed's public Trends pages are drawn from them.

Page: `/codebase/careers-industry-core/inc/jobs-trends/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Documented: 26. With facts: 26.

## `cic_trends_views`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_views`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_views` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Lists the three views, each key with the name staff see: Skills, Timing and Pay.

- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_line`
- Assumes:
  - PURE.
  - The keys are the kinds in `CIC_TRENDS_FILES`: `skills`, `timing`, `pay`.

## `cic_trends_base`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_base`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_base` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Works out the web address the report files sit under, from the feed setting in Jobs › Settings, or gives an empty text when that setting names no GitHub repository.

- Runs when:
  - test `dev/checks.php`: the `trends` checks, which lift it and run it on repository, file, raw and direct JSON addresses
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_copy`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_due`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_last`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_line`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_read`
- Assumes:
  - PURE. `$o` is `cic_jobs_opts()`: its `repo` and `branch`.
  - A raw GitHub address or a `github.com/…/blob/…` link names its own branch; a `github.com/owner/repo` link uses the Branch setting, or `main`; a trailing `.git` is dropped.
  - Any other `.json` address, an empty setting, or an address without `http://` or `https://` gives `''`: no Trends.

## `cic_trends_valid`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_valid`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_valid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Says whether some data is a report file of a given kind that the screen can draw, down to the names it prints.

- Runs when:
  - test `dev/checks.php`: the `trends` checks: each of the feed's three files reads as its own kind and not as the others; a three-number row is refused
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_copy`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_read`
- Assumes:
  - PURE.
  - Checks only that `date` is a string, that each list the kind needs is a plain list, and that every row has at least 5 (Skills), 9 (Timing) or 7 (Pay) values; the items inside the lists (a skill's `name` and `category`, a program's `id` and `label`, an industry's `id` and `name`) are not checked.

## `cic_trends_read`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_read`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_read` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Reads the three report files from GitHub, keeps each good one, and records how the read went.

- Runs when:
  - cron `cic_trends_read`: a single event scheduled by `cic_trends_due`; the anonymous function this file adds to the hook calls it without `$force`
  - admin `Refresh feed now (POST `cic_jobs_refresh` at `admin_init`)`: in `jobs.php`, with `$force = true`, before `cic_jobs_fetch( true )`; the flashed message adds " Trends read." or " Trends couldn’t be read:" and the first failure
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test route `POST /ci-e2e/v1/trends-read`, which sets the GitHub stand-in's mode (`ci_e2e_trends`) first; forced unless `force` is false
  - test `dev/checks.php`: the `trends` checks that the hourly test comes before the request and a file is kept only after `cic_trends_valid` (they read the code; they don't run it)
  - test `tests/e2e/specs/55-trends.spec.js`: good, failing (`down`) and partly missing (`missing`) reads, and Refresh feed now
- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_base`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_valid`
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
  - `careers-industry-core/inc/helpers.php#cic_http_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_trends_read`: the last read's record; unless `$force`, it goes back unchanged when it is from the same address and under `CIC_TRENDS_EVERY` (an hour) old
  - option `cic_jobs`: the feed's repository and branch, through `cic_jobs_opts`
- Writes:
  - option `cic_trends_skills, cic_trends_timing, cic_trends_pay`: `{time, base, data}` for each file that answered 200 and passed `cic_trends_valid`, not autoloaded; a missing or failed file leaves its copy as it was
  - option `cic_trends_read`: `{time, base, ok: [kinds], missing: [kinds], failed: {kind: message}}`, not autoloaded, written on every read that isn't skipped, even when the address is `''`
- Sends:
  - http `GET <base>reports/skills-dashboard.json, reports/timing.json, reports/pay.json`: through `cic_http_get`, `Accept: application/json`, 12-second timeout, one after another; none when the address is `''`
- Assumes:
  - A 404 means the feed doesn't publish that file yet (`missing`); any other code but 200, no answer, or a file `cic_trends_valid` refuses is `failed`.
  - The time is recorded even when every file failed, so the next unforced read waits an hour.

## `cic_trends_due`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_due`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_due` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

After a job import, asks WordPress to read the report files in the background, when a read is due.

- Runs when:
  - test `dev/checks.php`: the `trends` check that `cic_jobs_fetch` calls it right after the import and that it schedules the event (they read the code)
- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_base`
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
- Called by:
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
- Reads:
  - option `cic_trends_read`: the last read's address and time
  - option `cron`: `wp_next_scheduled( 'cic_trends_read' )`
- Writes:
  - option `cron`: a single `cic_trends_read` event for now, when a read is due and none is waiting
- Assumes:
  - Only called after a successful feed fetch and import; a failed fetch doesn't schedule a read.

## `cic_trends_copy`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_copy`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_copy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Hands out the kept copy of one report file, or nothing when there is none or it came from a repository no longer set.

- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_base`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_valid`
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_line`
- Reads:
  - option `cic_trends_skills, cic_trends_timing, cic_trends_pay`: by `$kind`
  - option `cic_jobs`: through `cic_jobs_opts`, to compare the copy's address with the current one
- Assumes:
  - A copy read from another repository or branch than the one set now is never handed out.

## `cic_trends_median`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_median`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_median` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Finds the median of a list of numbers: the middle one once they are sorted, or halfway between the two middle ones.

- Runs when:
  - test `dev/checks.php`: the `trends` checks: `[]` → `null`, `[4]` → 4, `[1, 2]` → 1.5, `[3, 1, 2]` → 2, `[1, 2, 4, 9]` → 3
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_pay`
- Assumes:
  - PURE. The feed site's `median()`.

## `cic_trends_rows`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_rows`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Keeps the rows that match the Program and Industry choice.

- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_pay`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_skills`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_timing`
- Assumes:
  - PURE.
  - A row's first value holds its programs as bits, in the order of the file's `programs`; -1 for `$bit` or `$ind` matches every row.

## `cic_trends_choice`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_choice`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_choice` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Turns a program id and an industry id into their places in a report file's lists.

- Runs when:
  - test `dev/checks.php`: through `cic_trends_pay`: an unknown program and industry count as all
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_pay`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_skills`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_timing`
- Assumes:
  - PURE. Matches the program's and industry's `id` exactly; an id the file doesn't have is -1, all.

## `cic_trends_stat`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_stat`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_stat` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Puts a count together with what it is out of, and a whole percent unless the group is too small.

- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_skills`
- Assumes:
  - PURE. `pct` is a whole percent, or `null` when the group is empty or under `$small`.

## `cic_trends_skills`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_skills`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_skills` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Counts the Skills view's figures for a choice: how many postings, which skills they ask for, which kinds of skill, and month by month.

- Runs when:
  - test `dev/checks.php`: the `trends skills` checks, against the feed page's figures of 2026-12-15 (579 postings; 62%, 57% and 74%; Photoshop first)
- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_choice`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_rows`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_stat`
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Assumes:
  - PURE. Counts as the feed's `skills_dashboard.html` does.
  - `smallSampleBelow` defaults to 20; the industry is in column 2.
  - A posting counts once per skill and once per kind of skill; skills whose place isn't in the list are ignored.
  - The Kind of skill choice narrows `top`, `trend` and `table`, not `n`, the tiles or `kinds`.
  - Every skill in `skills` has a `name` and a `category` (read without a default in the line it builds).

## `cic_trends_typical`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_typical`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_typical` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

For each group of numbers, gives its name, its size and its median, or no median when the group is too small.

- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_pay`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_timing`
- Assumes:
  - PURE. Groups with no values are left out; a group under `$min` has a `null` median.

## `cic_trends_timing`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_timing`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_timing` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Counts the Timing view's figures for a choice: when jobs are posted for each hiring cycle, how long they stay up, what is open now, and which employers post most.

- Runs when:
  - test `dev/checks.php`: the `trends timing` checks, against the feed page's figures of 2026-12-15 (355 dated, 96 by the employer; 18 days from 93; 295 open of 579)
- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_choice`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_rows`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_typical`
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Assumes:
  - PURE. Counts as the feed's `site_timing.html` does.
  - `minForMedian` defaults to 5 and `minForEmployerRow` to 3; the industry is in column 1.
  - A month of -1 leaves a job out of the timing counts; days up of -1 means not measured; a cycle of -1 or one not in the list is "Not stated".
  - Industries with the same number of measured jobs keep the file's order.

## `cic_trends_pay`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_pay`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_pay` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Counts the Pay view's figures for a choice: typical pay per hour and per year, how pay is spread, and how often jobs say what they pay.

- Runs when:
  - test `dev/checks.php`: the `trends pay` checks, against the feed page's figures of 2026-12-15 ($25.13/hr from 168; $70,000 from 78; 337 of 579 say)
- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_choice`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_rows`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_median`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_typical`
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Assumes:
  - PURE. Counts as the feed's `site_pay.html` does.
  - A job counts at the midpoint of its low and high ends; basis 0 is per hour, 1 per year, -1 not comparable.
  - Hourly spans start at 0, 18, 22, 26, 30 and 40; yearly ones at 0, 50,000, 60,000, 70,000, 85,000 and 100,000; the last has no end.
  - Only `hourlyTypes` get an hourly by-type list; yearly has none.

## `cic_trends_money`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_money`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_money` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Writes an amount of pay the feed's way: per hour to the cent, per year to the hundred.

- Runs when:
  - test `dev/checks.php`: 25.125 → "$25.13/hr", 25 → "$25/hr", 35.5 → "$35.50/hr", 70049 → "$70,000", 120250 → "$120,300"
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Assumes:
  - PURE. Basis 0 is per hour; anything else is per year.

## `cic_trends_days`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_days`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_days` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Writes a number of days the feed's way: "18 days", "16.5 days", "1 day".

- Runs when:
  - test `dev/checks.php`: 18 → "18 days", 16.5 → "16.5 days", 1 → "1 day"
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Assumes:
  - PURE.

## `cic_trends_month`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_month`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_month` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Writes a month like "2026-11" as "Nov 2026".

- Runs when:
  - test `dev/checks.php`: "2026-11" → "Nov 2026"
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_grid`
- Assumes:
  - PURE. Anything but a real `YYYY-MM` month comes back as it was.

## `cic_trends_bars`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_bars`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_bars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Builds a list of labeled bars, each with its figure written out, so the list reads the same without the bars.

- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_typical_bars`
- Sends:
  - output `HTML`: a `dl.cic-trends-bars` list, or `p.cic-trends-none` with `$empty`; handed back, not printed
- Assumes:
  - Every item has four parts: label, value (or `null`), figure, rest.
  - The largest value fills 60%; any value, 0 included, gets at least a 1% bar.

## `cic_trends_typical_bars`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_typical_bars`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_typical_bars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Builds the bars for a list of typical figures, saying "too few to say" for a group too small for one.

- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_bars`
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Assumes:
  - `$groups` comes from `cic_trends_typical`; a `null` median shows "too few to say".

## `cic_trends_grid`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_grid`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_grid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Builds a table of counts by month, each cell shaded by its size, with a Total column.

- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_month`
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Sends:
  - output `HTML`: a `table.cic-trends-grid` in a `.cic-trends-scroll` box, with a screen-reader caption, cells shaded `h1` to `h3`, and a Total column; handed back, not printed

## `cic_trends_tiles`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_tiles`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_tiles` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Builds the row of tiles at the top of each view: a label, a big figure, a line under it, and sometimes a meter.

- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Sends:
  - output `HTML`: a `ul.cic-trends-tiles` list, with a `.cic-trends-meter` for a tile with a share; handed back, not printed

## `cic_trends_panel`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_panel`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_panel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Wraps a part of the screen in a section with a heading and a line under it.

- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Sends:
  - output `HTML`: a `section.cic-trends-panel` with an `h2`; handed back, not printed
- Assumes:
  - `$body` is already escaped: it goes in as it is.

## `cic_trends_n`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_n`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_n` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Writes a count with its noun: "1 job", "3 jobs".

- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Assumes:
  - PURE. Adds "s" unless the number is 1.

## `cic_trends_last`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_last`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_last` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Hands back how the last read went, but only when it was of the repository and branch set now.

- Runs when:
  - test `dev/checks.php`: the `trends` check that a read of a repository no longer set counts as no read, on the screen and in Settings
  - test `tests/e2e/specs/55-trends.spec.js`: after the branch changes, the old failed read no longer shows
- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_base`
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
- Called by:
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_line`
- Reads:
  - option `cic_trends_read`: the last read's note `{time, base, ok, missing, failed}`
  - option `cic_jobs`: through `cic_jobs_opts`
- Assumes:
  - A read counts only while its `base` is the address the settings make now, as `cic_trends_copy` does for the kept copies.

## `cic_trends_line`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_trends_line`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_trends_line` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Writes the Trends row of Jobs › Settings: when the files were last read, whether that went well, which views have figures, and which files the feed doesn't publish yet.

- Runs when:
  - test `tests/e2e/specs/55-trends.spec.js`: the `#cic-jobs-trends` row before a read, after a good, failed and partly missing read, after Refresh feed now, with a direct JSON link as the feed, and after the branch changes
- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_last`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_base`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_views`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_copy`
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
  - `careers-industry-core/inc/helpers.php#cic_status_line`
- Called by:
  - `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
- Reads:
  - option `cic_trends_read`: the last read's time, failures and missing files (through `cic_trends_last`: only a read of the repository and branch set now)
  - option `cic_jobs`: through `cic_jobs_opts`
- Sends:
  - output `HTML`: a `cic_status_line` (✓ Read or ✕ Couldn’t read / Trends needs a GitHub repository) or "Not read yet", the views with figures and the skills file's date, and a line for files not published yet; handed back, not printed
- Assumes:
  - Shows only the first failure's message, after the names of every failed view.

## `cic_jobs_trends_page`

- Id: `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
- Page: `/codebase/careers-industry-core/inc/jobs-trends/#fn-cic_jobs_trends_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/jobs-trends.mdx`)

Draws Jobs › Trends: the view links, where the figures come from, any problem with the last read, the Program, Industry and Kind of skill choice, and the chosen view.

- Runs when:
  - admin `Jobs › Trends`: `admin.php?page=cic-jobs&tab=trends`, through `cic_jobs_tabs` and `cic_jobs_hub`
  - test `tests/e2e/specs/55-trends.spec.js`
  - test `tests/e2e/specs/07-admin-look.spec.js`: light and dark
  - test `dev/checks.php`: the `trends` checks that it needs `manage_options` and that the file loads nothing from outside (they read the code)
- Calls:
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_last`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_views`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_copy`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_base`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_skills`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_timing`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_pay`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_median`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_tiles`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_bars`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_typical_bars`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_grid`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_panel`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_n`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_month`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_days`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_money`
  - `careers-industry-core/inc/jobs.php#cic_jobs_opts`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
  - request `$_GET['view'], $_GET['program'], $_GET['industry'], $_GET['kind']`: a view, program, industry or kind the file doesn't have is ignored; `industry` through `sanitize_key`, `program` and `kind` through `sanitize_text_field`
  - option `cic_trends_read`: for the failed and missing notes (through `cic_trends_last`: only a read of the repository and branch set now)
  - option `cic_trends_skills, cic_trends_timing, cic_trends_pay`: through `cic_trends_copy`
- Sends:
  - output `HTML`: the view links (`.cic-trends-views`), the source line, WordPress notices (`.cic-trends-note`), the Program links and Industry / Kind of skill form, then the chosen view's tiles and panels
- Assumes:
  - Prints nothing for anyone without `manage_options`.
  - Counts the kept copy each time it opens; nothing is cached.
  - Without a GitHub repository, or without a file for the view, it stops after the notes.
