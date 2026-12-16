# careers-industry-core/careers-industry-core.php

The plugin's main file. WordPress reads the plugin's name and version from its top comment; then it loads every code file in inc/, in a fixed order, and says what happens when staff turn the plugin on or off.

This is where the plugin starts. WordPress opens one file for each plugin that is turned on, on every request, and for Careers & Industry Core this is that file.

Page: `/codebase/careers-industry-core/careers-industry-core/` (`docs/site/src/content/docs/codebase/careers-industry-core/careers-industry-core.mdx`)

Documented: 3. With facts: 3.

## `cic_activate`

- Id: `careers-industry-core/careers-industry-core.php#cic_activate`
- Page: `/codebase/careers-industry-core/careers-industry-core/#fn-cic_activate` (`docs/site/src/content/docs/codebase/careers-industry-core/careers-industry-core.mdx`)

Gets a site ready the moment staff turn the plugin on: makes the plugin's tables and roles, adds the starter content once, schedules the background tasks, makes the policy pages, and reads the feeds once.

- Runs when:
  - hook `activate_careers-industry-core/careers-industry-core.php`: `register_activation_hook`: staff press Activate on the Plugins screen, or `wp plugin activate careers-industry-core` (as `tests/e2e/setup.sh` does). Never on a one-click update.
- Calls:
  - `careers-industry-core/inc/collections.php#cic_register_collections`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_install_tables`
  - `careers-industry-core/inc/seed.php#cic_seed_all`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_upgrade`
  - `careers-industry-core/careers-industry-core.php#cic_schedule_cron`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_install_roles`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_pages_install`
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
  - `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
  - `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_seeded`: read first, before seeding: no value means a site the plugin has never been activated on
- Writes:
  - option `cic_adv_v`: `'2'`, autoloaded, only on a never-seeded site, so advising.php's one-time copy of the first adviser's settings never runs there
  - option `rewrite_rules`: rebuilt by `flush_rewrite_rules`, without the plugin's own address rules: they are added at `init`, which ran before the plugin was loaded on this request
  - option `cic_activated_at`: the time, not autoloaded; nothing in the repository reads it
- Sends:
  - http `the job board feed and the advising calendar`: through `cic_jobs_fetch( true )` and `cic_adv_fetch( true )`, which skip the cached copy (the calendar only when a calendar link is set)
- Assumes:
  - The accounts tables exist before seeding: `cic_seed_all` makes Organizations through `cic_org_create`, which writes to the activity log.
  - Expo tables are not made here: `inc/expo/schema.php` makes them on the first request after the plugin loads.

Known quirks:

- **dead-code, open** (`activated-at-option-unread`, found batch 4 (rest of the plugin)): `cic_activate` writes the option `cic_activated_at` on every activation, but nothing in the repository reads it.

  Evidence: careers-industry-core/careers-industry-core.php:86; `grep -rn cic_activated_at` over the repository (outside docs/) finds only that line. (The constant `CIC_FILE`, :20, is likewise defined and never read.)
- **question, open** (`activate-flush-drops-plugin-rewrites`, found batch 4 (rest of the plugin)): `flush_rewrite_rules()` in `cic_activate` saves WordPress's address rules without the plugin's own (Event pages, Pathway and Industry pages, Review Event pages, `/site-calendar.ics`), and on a re-activation nothing in the plugin saves them again, so those addresses appear to stop working until a permalink save or a base change.

  Not confirmed in a running WordPress. If it holds, clearing those three options in `cic_activate` (or in `cic_deactivate`) instead of flushing would make the next request save the full set. A first activation on a new site is unaffected, because the options are empty then.

  Evidence: careers-industry-core/careers-industry-core.php:80. The rules are added only in `init` callbacks: inc/events/routes.php:171-178 and :180-190 (flush only when option `cic_event_rewrite` differs from its signature), inc/events/calendar.php:310, inc/pathway-pages.php:184-197 (`cic_pp_rewrite`), inc/reviews/events.php:122-134 (`cic_rev_rewrite`). On the activation request the plugin's file is included after `init` (and `wp_loaded`) has fired, so none of those rules are registered when `flush_rewrite_rules` rebuilds and saves `rewrite_rules`; the collections' post types and `ci_major` have `rewrite => false` (inc/collections.php:140-190). `cic_deactivate` does not clear `cic_event_rewrite`, `cic_pp_rewrite` or `cic_rev_rewrite`, so after Deactivate then Activate the signatures still match and no later request flushes.

## `cic_deactivate`

- Id: `careers-industry-core/careers-industry-core.php#cic_deactivate`
- Page: `/codebase/careers-industry-core/careers-industry-core/#fn-cic_deactivate` (`docs/site/src/content/docs/codebase/careers-industry-core/careers-industry-core.mdx`)

Stops the plugin's background tasks when staff turn it off.

- Runs when:
  - hook `deactivate_careers-industry-core/careers-industry-core.php`: `register_deactivation_hook`: Deactivate on the Plugins screen
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - option `cron`: every scheduled `cic_cron_feeds`, `cic_cron_advising`, `cic_acct_mailq`, `cic_acct_daily`, `cic_expo_daily`, `cic_expo_hourly`, `cic_rev_hourly`, `cic_adv_refresh`, `cic_jobs_refresh`, `cic_trends_read`, `cic_analytics_flush` and `cic_analytics_erase` removed (`wp_clear_scheduled_hook`)
- Assumes:
  - Each task is put back when the plugin runs again: `cic_schedule_cron` at activation and `admin_init`, the others by their own `init` code; `cic_trends_read` by the next job import (`cic_trends_due`); `cic_analytics_flush` by the next `cic_analytics_capture`; `cic_analytics_erase` by `cic_schedule_cron` when a deletion waits, or by the next `cic_analytics_forget`.

## `cic_schedule_cron`

- Id: `careers-industry-core/careers-industry-core.php#cic_schedule_cron`
- Page: `/codebase/careers-industry-core/careers-industry-core/#fn-cic_schedule_cron` (`docs/site/src/content/docs/codebase/careers-industry-core/careers-industry-core.mdx`)

Makes sure the two background tasks this file runs are scheduled: the feeds every 10 minutes, the advising calendar every 5. When deletions from PostHog are waiting with no run planned, it plans one a minute on.

- Runs when:
  - hook `admin_init`: every dashboard page, so a task lost in a move is put back
  - test `dev/checks.php`: the `analytics erase:` source check that it re-arms `cic_analytics_erase`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Reads:
  - option `cron`: `wp_next_scheduled` for each of the two hooks, and for `cic_analytics_erase`
  - option `cic_analytics_del_<Analytics ID>`: whether any exists (`LIMIT 1`), only when `cic_analytics_erase` isn't scheduled
- Writes:
  - option `cron`: `cic_cron_feeds` every 10 minutes (`cic_10min`), first in 60 seconds; `cic_cron_advising` every 5 minutes (`cic_5min`), first in 90 seconds; each only when not already scheduled; `cic_analytics_erase` once, 60 seconds on, when a deletion waits and none is scheduled
- Assumes:
  - The `cic_5min` and `cic_10min` schedules exist: this file's `cron_schedules` filter adds them as it loads.

Known quirks:

- **comment-mismatch, open** (`readme-says-jobs-refresh-every-10-min`, found batch 4 (rest of the plugin)): README.md says the job board feed refreshes every 10 minutes, but the 10-minute task reads the feed only when `cic_jobs_fresh()` is false, i.e. once the cached copy has outlived the Job Board's "Refresh every" time (15 minutes by default) or the last read failed, so with no visitors it is read about every 20 minutes.

  A visitor's request after the copy expires also schedules an immediate one-off refresh (`cic_jobs_refresh`) when a last good copy exists, so on a busy site it is closer to the cache time.

  Evidence: careers-industry-core/careers-industry-core.php:97 (`cic_cron_feeds` on `cic_10min`) and :124-126 (`if ( ! cic_jobs_fresh() ) cic_jobs_fetch( true );`); careers-industry-core/inc/jobs.php:15 (`'cache' => 15`), :52-53 (`cic_jobs_fresh`), :108 (transient lifetime = cache minutes). careers-industry-core/README.md Feeds table ("Refreshed every 10 min in the background") and Background tasks ("Every 10 minutes: the job feed refreshes").
