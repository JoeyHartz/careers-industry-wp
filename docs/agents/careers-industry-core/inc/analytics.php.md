# careers-industry-core/inc/analytics.php

The site's PostHog analytics settings. It keeps the project API key and Project ID, checks the key, gives each account a random Analytics ID and a role PostHog may see, tells the theme whether a page may load PostHog, queues the named events the server sends and sends them from a background task, and, after an Erasure or Account Deletion, asks PostHog to delete the person.

PostHog is an analytics service: it counts which pages people open and what they click, and can record a visit to play back later. This file holds the site's side of it on the server. It keeps two settings, the project API key and the Project ID. It checks that a key typed in looks like a PostHog project API key. It also decides what PostHog may know about a person.

Page: `/codebase/careers-industry-core/inc/analytics/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Documented: 20. With facts: 20.

## `cic_analytics_opts`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_opts`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_opts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Reads the analytics settings, with the empty ones filled in: no key and Project ID 0.

- Runs when:
  - filter `sanitize_option_cic_analytics`: the `register_setting` sanitize callback at `admin_init` reads the saved settings to hand to `cic_analytics_clean`
  - test `dev/checks.php`: the `analytics:` checks
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase`
  - `careers-industry-core/inc/analytics.php#cic_analytics_flush`
  - `careers-industry-core/inc/analytics.php#cic_analytics_front_config`
  - `careers-industry-core/inc/analytics.php#cic_analytics_on`
  - `careers-industry-core/inc/analytics.php#cic_analytics_personal_ready`
  - `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`
  - `careers-industry-core/inc/analytics.php#cic_analytics_who`
- Reads:
  - option `cic_analytics`: missing keys filled with `key` `''` and `project` `0`
- Assumes:
  - Hands back `key` as a string and `project` as a whole number; a saved key is not checked again here, only by `cic_analytics_clean` when the form saves it.

## `cic_analytics_key_ok`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_key_ok`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_key_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Says whether a key looks like a PostHog project API key: `phc_` and then 4 to 200 letters, digits, `_` or `-`.

- Runs when:
  - test `dev/checks.php`: the `analytics key:` checks
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_clean`
- Assumes:
  - PURE. Checks the shape only (`/^phc_[A-Za-z0-9_-]{4,200}$/`); it never asks PostHog whether the key works.

## `cic_analytics_clean`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_clean`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Cleans the analytics settings before they are saved. An empty key turns analytics off; a key that isn't a project API key keeps the one saved before and shows an error; the Project ID becomes a whole number.

- Runs when:
  - filter `sanitize_option_cic_analytics`: the `register_setting` sanitize callback at `admin_init`, with `cic_analytics_opts()` as `$old`
  - test `dev/checks.php`: the `analytics clean:` checks
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_key_ok`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - other `settings error `cic_analytics_key``: through `add_settings_error( 'cic_analytics', … )`, only for a key that is not empty and fails `cic_analytics_key_ok`; skipped when `add_settings_error` doesn't exist (`dev/checks.php`)
- Assumes:
  - A bad key keeps `$old['key']`, or `''` when that fails `cic_analytics_key_ok` too; a missing or non-numeric Project ID becomes `0`, not the old one.

## `cic_analytics_on`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_on`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_on` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Says whether analytics is on: a project API key is saved.

- Runs when:
  - test `dev/checks.php`: the `analytics:` checks
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_opts`
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_capture`
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase`
  - `careers-industry-core/inc/analytics.php#cic_analytics_flush`
  - `careers-industry-core/inc/analytics.php#cic_analytics_front_config`
  - `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`
- Reads:
  - option `cic_analytics`: through `cic_analytics_opts`

## `cic_analytics_personal_ready`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_personal_ready`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_personal_ready` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Says whether the site has what it needs to delete a person's data from PostHog: the personal API key in `wp-config.php` and a Project ID.

- Runs when:
  - test `dev/checks.php`: the `analytics:` checks, without the constant
  - test `dev/checks.php`: the `analytics erase:` checks, through `cic_analytics_erase`, with no Project ID
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_opts`
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase`
  - `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`
- Reads:
  - other `CI_POSTHOG_PERSONAL_KEY`: a constant in `wp-config.php`; only tested here for being defined and not empty, never read out (only `cic_analytics_erase` reads its value)
  - option `cic_analytics`: `project`, through `cic_analytics_opts`

## `cic_analytics_role`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_role`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_role` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Turns the kind of account into the role PostHog sees. Employers and community members are both `partner`; Administrators and anything unknown get `''`, which means PostHog sees nothing of them.

- Runs when:
  - test `dev/checks.php`: the `analytics role:` checks
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_create`
  - `careers-industry-core/inc/analytics.php#cic_analytics_front_config`
  - `careers-industry-core/inc/analytics.php#cic_analytics_who`
- Assumes:
  - PURE. `employer` and `community` are both `partner`; `admin` and any kind not listed are `''`, which keeps PostHog away from that account.

## `cic_analytics_id`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_id`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Gives an account its Analytics ID: a random code made the first time it's needed and kept until an Erasure or Account Deletion deletes it.

- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_front_config`
  - `careers-industry-core/inc/analytics.php#cic_analytics_who`
- Reads:
  - user-meta `cic_analytics_id`
- Writes:
  - user-meta `cic_analytics_id`: a new `wp_generate_uuid4()`, only when there was none; never changed once saved (only `cic_analytics_forget` deletes it)
- Assumes:
  - The caller passes a real account's ID.

## `cic_analytics_front_config`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_front_config`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_front_config` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Says what the browser needs to load PostHog on this page, or `null` when the page must load nothing from it.

- Runs when:
  - call `careers-industry/inc/setup.php`: the `wp_enqueue_scripts` callback, once for each front-end page, before it loads `analytics.js`
  - test `dev/checks.php`: the `analytics:` checks, off, signed out and while acting
  - test `tests/e2e/specs/50-analytics.spec.js`: `Loading`: no key, signed out, a student, an Administrator, an Administrator acting as a student
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_on`
  - `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`
  - `careers-industry-core/inc/analytics.php#cic_analytics_role`
  - `careers-industry-core/inc/analytics.php#cic_analytics_id`
  - `careers-industry-core/inc/analytics.php#cic_analytics_opts`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_analytics`: through `cic_analytics_opts`
  - user-meta `cic_analytics_id`: through `cic_analytics_id`, signed in only
- Writes:
  - user-meta `cic_analytics_id`: through `cic_analytics_id`, the first time a signed-in account PostHog may see needs one
- Assumes:
  - `null` with analytics off, in wp-admin, while an Administrator acts as someone (`cic_acting_admin`), for anyone signed in with `manage_options`, or for a role that maps to `''`; signed out, `id` and `role` are both `null`.

## `cic_analytics_settings_form`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_settings_form` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Draws the Analytics tab of Settings: whether analytics is on, whether Erasure can delete from PostHog, and the two fields, Project API key and Project ID.

- Runs when:
  - admin `Settings › Analytics`: listed as the `analytics` tab by `cic_settings_hub`; an Administrator opens it
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_opts`
  - `careers-industry-core/inc/analytics.php#cic_analytics_on`
  - `careers-industry-core/inc/analytics.php#cic_analytics_personal_ready`
  - `careers-industry-core/inc/helpers.php#cic_status_line`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_tabs`
- Reads:
  - option `cic_analytics`: through `cic_analytics_opts`
  - other `CI_POSTHOG_PERSONAL_KEY`: a constant in `wp-config.php`; only tested for being defined and not empty
- Sends:
  - output `HTML`: `settings_errors( 'cic_analytics' )`, the Status and Erasure rows (Erasure marked ready only when `cic_analytics_personal_ready()` and analytics is on; ready with analytics off, it says Erasure waits until the project API key is saved again) and the form posting to `options.php`
- Assumes:
  - Only tests that `CI_POSTHOG_PERSONAL_KEY` is defined and not empty; it never prints it.

## `cic_analytics_events`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_events`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

The one list of server events: the twelve event names, each with the details it may carry and the test each detail's value must pass.

- Runs when:
  - test `dev/checks.php`: the `analytics events:` checks
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_capture`
  - `careers-industry-core/inc/analytics.php#cic_analytics_props`
- Assumes:
  - PURE. The one list of server event names: `cic_analytics_capture` queues only its keys and `cic_analytics_props` keeps only its allowed keys. `inquiry_sent`'s `interest` is only checked to be a string of at most 80 characters with no `@` and no run of 5 or more digits: the caller resolves it to one of `cic_interests()` or `'Other'`.

## `cic_analytics_props`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_props`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_props` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Keeps only the details a server event is allowed to carry. Each event has its own short list of allowed keys in `cic_analytics_events`, each with the kind of value it may hold; everything else is dropped, so nothing about a person reaches PostHog.

- Runs when:
  - test `dev/checks.php`: the `analytics props:` checks
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_events`
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_payload`
- Assumes:
  - PURE. An unknown event hands back `[]`; the rules are `cic_analytics_events()`'s.

## `cic_analytics_cookie_id`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_cookie_id`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_cookie_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Reads the anonymous ID that PostHog's browser library keeps in its cookie, so a signed-out visitor's server events join their visits. Hands back `''` when there is no usable ID.

- Runs when:
  - test `dev/checks.php`: the `analytics cookie:` checks
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_who`
- Reads:
  - cookie `ph_<project API key>_posthog`: from the `$cookies` array it is given (`$_COOKIE` in `cic_analytics_who`)
- Assumes:
  - PURE. Reads the value as JSON as it is first (PHP has already URL-decoded `$_COOKIE`), and only if that fails after one `rawurldecode`. Never throws: a missing cookie, a value that isn't a string or JSON, or a `distinct_id` that doesn't match `/^[A-Za-z0-9._:-]{1,200}$/` gives `''`.

## `cic_analytics_payload`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_payload`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_payload` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Builds one event the way PostHog's batch address takes it: the name, who it is, a unique ID, the time, and the allowed details with the role.

- Runs when:
  - test `dev/checks.php`: the `analytics payload:` checks
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_props`
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_capture`
- Assumes:
  - PURE. `properties` is the filtered details + `role`, `$lib` `careers-industry` and `$geoip_disable` `true`, + `$process_person_profile` `false` only for the role `visitor`; the details can't replace those keys.

## `cic_analytics_who`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_who`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_who` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Says who PostHog sees for a server event: an account's Analytics ID and role, or a signed-out visitor's cookie ID. Hands back `null` when the event must not be sent.

- Runs when:
  - test `dev/checks.php`: `analytics who:`, signed out with a cookie
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_role`
  - `careers-industry-core/inc/analytics.php#cic_analytics_id`
  - `careers-industry-core/inc/analytics.php#cic_analytics_cookie_id`
  - `careers-industry-core/inc/analytics.php#cic_analytics_opts`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_capture`
- Reads:
  - cookie `ph_<project API key>_posthog`: signed out only, through `cic_analytics_cookie_id`
  - user-meta `cic_analytics_id`: through `cic_analytics_id`, for an account
- Writes:
  - user-meta `cic_analytics_id`: through `cic_analytics_id`, the first time an account PostHog may see needs one
- Assumes:
  - Runs in the person's own request: the cookie it reads is that request's. Hands back `[ 'id', 'role' ]`; a visitor is the role `visitor`. `null` for a missing user, `manage_options`, an admin acting as someone (when `cic_acting_admin` exists) or a role of `''`; signed out, `null` with no usable cookie.

## `cic_analytics_capture`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_capture`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_capture` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Queues one server event and asks the background tasks to send it soon. It never contacts PostHog itself and never stops with an error, so it can't slow or break what the person was doing.

- Runs when:
  - rest `POST /ci/v1/inquiry`: `inquiry_sent`, after `wp_insert_post` handed back a post ID, before the 201
  - rest `POST /ci/v1/advising/request`: `advising_request_sent`, after `cic_adv_create` handed back a request ID
  - rest `POST /ci/v1/expo/attend`: `expo_registered`, after `cic_expo_attend` succeeded, from the route callback in `expo/rest.php`; not for staff adds or a booking's own sign-up
  - rest `POST /ci/v1/me/saved`: `job_saved`, once for each key not in the old `cic_saved` list (at most 20), from the route callback in `accounts/rest.php`
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`
  - test `dev/checks.php`: the `analytics events:` checks, signed out with a cookie
- Calls:
  - `careers-industry-core/inc/analytics.php#cic_analytics_on`
  - `careers-industry-core/inc/analytics.php#cic_analytics_events`
  - `careers-industry-core/inc/analytics.php#cic_analytics_who`
  - `careers-industry-core/inc/analytics.php#cic_analytics_payload`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_ext_create`
  - `careers-industry-core/inc/accounts/signin.php#cic_netid_analytics`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
- Writes:
  - option `cic_analytics_q_<uuid>`: the payload, added with autoload off
- Sends:
  - other `cron `cic_analytics_flush``: a single event at `time()`, unless one is already scheduled
- Assumes:
  - Never makes an HTTP request and never throws: any error inside hands back `false`. Only the keys of `cic_analytics_events()` are queued.

## `cic_analytics_flush`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_flush`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_flush` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Sends the queued server events to PostHog, oldest first: at most 500 a run, 100 to a request. Events more than a day old are dropped unsent; a failed request, or a delete that failed, stops the run and tries again in five minutes, and a run that read 500 and sent and deleted them all runs again at once for the rest. With analytics off, it empties the queue and sends nothing. Only one runs at a time; a run that finds another going tries again in a minute.

- Runs when:
  - cron `cic_analytics_flush`: scheduled by `cic_analytics_capture`; by itself again 60 seconds on when it found the lock held, 300 seconds on after a failed send or delete, and at `time()` after a run that read 500 and sent and deleted them all
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`, through `phEvents` and the test site's cron address
  - test `dev/checks.php`: the `analytics flush:` checks, with a stand-in `$wpdb`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/analytics.php#cic_analytics_on`
  - `careers-industry-core/inc/analytics.php#cic_analytics_opts`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_analytics_q_<uuid>`: at most 500, by a `$wpdb` query ordered by `option_id` with `LIMIT 500`
  - option `cic_analytics`: through `cic_analytics_on` and `cic_analytics_opts`
- Writes:
  - option `cic_analytics_q_<uuid>`: deleted by one prepared `DELETE … WHERE option_name IN (…)` per set, each one's `options` cache entry cleared: the rows read with analytics off, any more than 24 hours old or not an event, and each batch PostHog answered 2xx. A DELETE that hands back `false` stops the run
  - other `analytics_flush`: a lock through `cic_lock` with no wait: a MySQL `GET_LOCK`, or an option `cic_lock_<md5>`; when another run holds it, this run reads and sends nothing and schedules a retry 60 seconds on; let go in `finally`
- Sends:
  - http `POST https://us.i.posthog.com/batch/`: JSON `{ api_key, historical_migration: false, batch }`, at most 100 events, `timeout` 5, `blocking`
  - other `cron `cic_analytics_flush``: at `time() + 60` when the lock was held, `time() + 300` after a failed send or delete, or `time()` after a full read of 500 all sent and deleted, each unless one is already scheduled
- Assumes:
  - Runs in cron, never in a person's request. One run at a time, under the lock. A `WP_Error`, a code outside 200–299 or a failed DELETE keeps that batch and the rest, schedules a retry unless one is waiting, and stops; only a run whose deletes all worked schedules one at `time()`. Writes nothing to the activity log.

## `cic_analytics_forget`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_forget`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_forget` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Queues the deletion of an account's Analytics ID from PostHog. It drops the account's events still waiting in the queue, deletes the Analytics ID, keeps one pending deletion, due now, and asks cron to run a minute later. It never contacts PostHog itself, never waits and never stops with an error.

- Runs when:
  - hook `delete_user`: priority 5, through the arrow function this file adds, before WordPress deletes the user meta (Account Deletion: an Administrator, the person's own `POST /ci/v1/me/delete`, or the accounts' cron clean-ups)
  - test `dev/checks.php`: the `analytics forget:` checks, with a stand-in `$wpdb`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - user-meta `cic_analytics_id`
  - option `cic_analytics_q_<uuid>`: those whose value holds the Analytics ID (`option_value LIKE`), by a `$wpdb` query
  - option `cic_analytics_del_<Analytics ID>`: read back with `get_option` after `add_option`, to know it is stored
- Writes:
  - option `cic_analytics_q_<uuid>`: deleted with `delete_option` when the unserialized payload's `distinct_id` is exactly the Analytics ID
  - user-meta `cic_analytics_id`: deleted, only after the pending deletion is stored (`add_option`, then read back with `get_option`); kept when it couldn't be
  - option `cic_analytics_del_<Analytics ID>`: added, not autoloaded: `[ 'id', 'uid', 'tries' => 0, 'at' => time(), 'next' => time(), 'pass' => 1 ]`; one already there for the ID is left as it was and counts as queued
  - table `wp_cic_log`: `posthog_queued`, subject the account, actor whoever is signed in, empty detail
  - other `analytics_flush`: the flush's lock, through `cic_lock` with no wait; goes on without it when a flush holds it, and lets go only a lock it took
- Sends:
  - other `cron `cic_analytics_erase``: at `time() + 60`, so a flush under way finishes first; a run already scheduled within the minute is kept, a later one is cleared (`wp_clear_scheduled_hook`) and replaced, so only one is ever scheduled
- Assumes:
  - Returns `false` and does nothing when the account has no Analytics ID, and returns `false` keeping the Analytics ID, logging and scheduling nothing, when the pending deletion couldn't be stored. Runs whether or not analytics is on now. Can run in a person's own request, so it never waits, makes no request, and catches every error (`false`).

## `cic_analytics_erase_wait`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_erase_wait`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_erase_wait` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Says how long the erase cron waits before trying a failed deletion again: 5 minutes after the first failure, 30 minutes after the second, 2 hours after the third, then every 6 hours.

- Runs when:
  - test `dev/checks.php`: the `analytics erase wait:` check, -1 to 5
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase`
- Assumes:
  - Pure: `0` for 0 or less, then 300, 1800, 7200, and 21600 for 4 or more.

## `cic_analytics_erase_request`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_erase_request`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_erase_request` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Builds PostHog's request to delete one person, with their events and recordings: the address and the body, without the key.

- Runs when:
  - test `dev/checks.php`: the `analytics erase request:` check, `'abc'` and `42`
- Called by:
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase`
- Assumes:
  - Pure. Holds no key: `cic_analytics_erase` adds the `Authorization` header.

## `cic_analytics_erase`

- Id: `careers-industry-core/inc/analytics.php#cic_analytics_erase`
- Page: `/codebase/careers-industry-core/inc/analytics/#fn-cic_analytics_erase` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx`)

Sends the pending deletions that are due to PostHog, at most 5 a run, one request each, and writes the outcome to the activity log. Each Analytics ID is deleted twice, a day apart. A deletion that fails is kept and tried again later without holding up the others; none is ever dropped.

- Runs when:
  - cron `cic_analytics_erase`: scheduled by `cic_analytics_forget` (60 seconds on) and `cic_schedule_cron` (60 seconds on, when a deletion waits and none is scheduled); by itself again 60 seconds on when it found the lock held, 300 seconds on when saving or deleting after a 2xx failed, an hour on when analytics is off or not ready and a deletion waits, at `time()` when due deletions were left unsent (60 seconds on when a send failed in that run), and otherwise at the soonest remaining `next`, at least 60 seconds on
  - test `dev/checks.php`: the `analytics erase:` checks, with a stand-in `$wpdb`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/analytics.php#cic_analytics_on`
  - `careers-industry-core/inc/analytics.php#cic_analytics_personal_ready`
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase_request`
  - `careers-industry-core/inc/analytics.php#cic_analytics_opts`
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase_wait`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_analytics_del_<Analytics ID>`: up to 200, by a `$wpdb` query ordered by `option_id` with `LIMIT 200`; due when `next` is now or earlier (a missing `next` is 0 and a missing `pass` 1); at most 5 due ones sent a run
  - other `CI_POSTHOG_PERSONAL_KEY`: a constant in `wp-config.php`; its value goes only into the `Authorization` header
  - option `cic_analytics`: `key` through `cic_analytics_on` and `project` through `cic_analytics_personal_ready` and `cic_analytics_opts`
- Writes:
  - option `cic_analytics_del_<Analytics ID>`: after a 2xx on pass 1, saved as `pass` 2, `tries` 0, `next` a day on; after a 2xx on pass 2, deleted; a save or delete that fails there stops the run, logs nothing and retries in 300 seconds; after anything else saved with `tries` one higher and `next` `cic_analytics_erase_wait( tries )` on (autoload off)
  - table `wp_cic_log`: `posthog_deleted` after pass 1's 2xx, once pass 2 is stored (nothing after pass 2), or `posthog_failed`; subject the account, actor 0 (the System), empty detail
  - other `analytics_erase`: a lock through `cic_lock` with no wait; let go in `finally`
- Sends:
  - http `POST https://us.posthog.com/api/projects/<Project ID>/persons/bulk_delete/`: one per due pending deletion, at most 5 a run, each ID twice (pass 1, then pass 2 a day on); headers `Authorization: Bearer <CI_POSTHOG_PERSONAL_KEY>` and `Content-Type: application/json`; JSON `{ distinct_ids: [ id ], delete_events: true, delete_recordings: true }`; `timeout` 10, `blocking`; never while analytics is off or not ready
  - other `cron `cic_analytics_erase``: one run scheduled at a time (a sooner one is kept, a later one cleared and moved): `time() + 60` when the lock was held, `time() + 300` after a failed save or delete, `time() + HOUR_IN_SECONDS` when off or not ready and a deletion waits, `time()` when more than 5 were due and none failed (`time() + 60` when one failed), else `max( time() + 60, soonest next )` while any remains
- Assumes:
  - Runs in cron, never in a person's request. One run at a time, under the lock. Any 2xx is a success (PostHog answers 202); a `WP_Error` or any other code is a failure. A pending deletion is never dropped, and a failing one never holds up a due one behind it; a value that isn't an array is sent by the ID in its option name. With analytics off (no project API key), or without `CI_POSTHOG_PERSONAL_KEY` or a Project ID, it sends and logs nothing.
