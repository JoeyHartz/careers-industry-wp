# PostHog analytics phase 3: Erasure, Account Deletion and the privacy notice

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** An Erasure or Account Deletion also deletes the person, their events and their recordings from PostHog, by Analytics ID, retried until it succeeds and written to the activity log; an Erasure gives the account a new Analytics ID and resets PostHog in the browser on the next visit. The privacy notice says what PostHog collects (Decision 14, word for word), and the docs and README hold the owner's launch steps (Decision 13).

**Architecture:**
- `careers-industry-core/inc/analytics.php` gains the deletion queue: `cic_analytics_forget()` (called during an Erasure and an Account Deletion) clears the account's Analytics ID, drops its queued server events and stores one pending deletion per Analytics ID as a non-autoloaded option; the cron `cic_analytics_erase` sends each to PostHog's private API with the personal API key, with backoff, and logs the outcome.
- `careers-industry-core/inc/privacy.php`'s `cic-account` eraser calls `cic_analytics_forget()` before it deletes user meta; `analytics.php` hooks `delete_user` for Account Deletion.
- `careers-industry-core/inc/accounts/core.php`'s `cic_log_label()` gets three labels; the cron hook joins the deactivation list (`careers-industry-core.php`) and `CIC_WIPE_CRON` (`uninstall-wipe.php`).
- `careers-industry/assets/js/analytics.js`'s `loaded()` resets a browser that is identified as another Analytics ID before it identifies.
- `careers-industry-core/inc/accounts/policies.php`'s `cic_policy_privacy_html()` takes Decision 14's wording.
- The e2e stand-in in `tests/e2e/mu-plugins/ci-e2e.php` answers `us.posthog.com` too, and can define `CI_POSTHOG_PERSONAL_KEY` for a test; `tests/e2e/specs/50-analytics.spec.js` and `16-privacy.spec.js` hold the end-to-end tests.

**Tech stack:** PHP 8.0–8.3 / WordPress, plain JavaScript, `dev/checks.php` (no WordPress), Playwright end-to-end, the Learn site docs (`docs/site`).

**Spec:** docs/superpowers/specs/2026-12-11-posthog-analytics-design.md, phase 3, and Global constraints. Progress log: docs/superpowers/specs/2026-12-11-posthog-analytics-progress.md (read phase 2's "For the next phase").

## Global Constraints

Copied word for word from the brief:

1. With the Project API key empty, the site makes no request to PostHog, from the browser or the server.
2. No event sent to PostHog holds a name, email address, NetID, WordPress user ID, typed text, or a record ID that leads to a person, or a query string beyond `utm_*`; accounts are known only by Analytics ID and role.
3. PostHog is never loaded for Administrators or in wp-admin, and autocapture and replay pause on every screen in Decision 6.
4. Replay masks every input.
5. A slow, failing or unreachable PostHog never slows, breaks or changes the outcome of anything a person does on the site.
6. The Personal API key is never sent to a browser, printed on a screen, written to a log or included in an Export.
7. Every new string a visitor reads follows docs/voice.md; the privacy notice wording is Decision 14, word for word.
8. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").

This phase's own constraints:

- **Names fixed by this plan.**
  - Functions in `careers-industry-core/inc/analytics.php`: `cic_analytics_forget( int $uid ): bool` (queue the deletion of the account's Analytics ID; true when one was queued), `cic_analytics_erase(): void` (the cron callback), `cic_analytics_erase_wait( int $tries ): int` (pure: seconds before the next try), `cic_analytics_erase_request( string $id, int $project ): array` (pure: `[ 'url' => string, 'body' => array ]`).
  - Cron hook: `cic_analytics_erase` (`add_action( 'cic_analytics_erase', 'cic_analytics_erase' )`). Lock: `cic_lock( 'analytics_erase', 0 )`.
  - Option per pending deletion: `cic_analytics_del_<Analytics ID>`, non-autoloaded.
  - Activity log actions (subject = the account's user ID, actor 0 = System for the cron's rows; the queuing row uses the current user as actor): `posthog_queued`, `posthog_deleted`, `posthog_failed`. Labels in `cic_log_label()`: `'posthog_queued' => 'Queued for deletion from PostHog'`, `'posthog_deleted' => 'Deleted from PostHog'`, `'posthog_failed' => 'Deletion from PostHog failed; trying again'`.
  - PostHog delete endpoint: `POST https://us.posthog.com/api/projects/<Project ID>/persons/bulk_delete/`, header `Authorization: Bearer <CI_POSTHOG_PERSONAL_KEY>`, `Content-Type: application/json`, timeout 10. Personal API key scope: `person:write`.
  - e2e: option `ci_e2e_ph_personal` (when truthy, the mu-plugin defines `CI_POSTHOG_PERSONAL_KEY` as `phx_e2e_personal` at load, if not already defined); `POST /wp-json/ci-e2e/v1/posthog` accepts `{ personal: bool }` beside `{ down }`; `DELETE /wp-json/ci-e2e/v1/posthog` also deletes `cic_analytics_del_%` options and unschedules `cic_analytics_erase`; `cic_analytics_erase` joins the e2e cron route's allow list; `POST /wp-json/ci-e2e/v1/privacy/run?what=aid&email=` returns `{ aid }` after `cic_analytics_id()` (makes one if missing); `what=state` gains `aid` (the stored meta, '' when none), `phPending` (the total count of `cic_analytics_del_%` options) and `logActions` (the account's activity log action names, oldest first); `what=queue` queues `job_saved` for the account with `cic_analytics_capture()` and returns `{ queued: bool }`. Helpers in `tests/e2e/helpers.js`: `phDeletes(request)` (runs the `cic_analytics_erase` cron, then returns every recorded request whose `url` contains `/persons/bulk_delete/`) and `phPersonal(request, on)`.
  - Test data: privacy/setup's throwaway students (`priv.<n>@illinois.edu`); the spec section is `test.describe('Erasure and Account Deletion', …)` in `50-analytics.spec.js`, serial.
- **Data shapes.**
  - Pending deletion option value: `[ 'id' => string (the Analytics ID, a UUID), 'uid' => int (the account's user ID, for the log), 'tries' => int (failed sends so far, 0 at first), 'at' => int (Unix time queued) ]`.
  - Delete request body (JSON): `{ "distinct_ids": [ "<Analytics ID>" ], "delete_events": true, "delete_recordings": true }`. Success is any 2xx (PostHog answers 202 and deletes in the background); anything else, or a WP_Error, is a failure.
  - The stand-in's record per request gains `url` (the full URL) and `auth` (bool: the Authorization header is exactly `Bearer ` plus the defined key). The key itself is never stored or returned.
- **Wording.**
  - Analytics tab, Erasure row: the missing-key text changes "a personal API key: add define(…" to "a personal API key with the person:write scope: add define(…" in all variants; the ready text becomes `Personal API key found in wp-config.php; Erasure deletes from PostHog. The key needs the person:write scope.` Update phase 1's assertions in `50-analytics.spec.js` to match.
  - Eraser message from the `cic-account` eraser, only when a deletion was queued: `What PostHog holds about this account is being deleted from it. The activity log shows when it’s done.`
  - Privacy notice: Decision 14 exactly, all six changes, with `’` (U+2019) apostrophes as written there. The new table row's first cell is the plain text `Everyone who visits` (the existing rows are plain text, not bold); the new "How long we keep it" row is `Analytics in PostHog` | `Events for 1 year, recordings for 30 days`.
- **The rules.**
  - `cic_analytics_forget( $uid )`: reads user meta `cic_analytics_id`; when empty returns false and does nothing else. Otherwise, holding `cic_lock( 'analytics_flush', 10 )` (go on without it when it times out), deletes every `cic_analytics_q_%` option whose unserialized payload's `distinct_id` equals the ID (find candidates with `option_value LIKE %<id>%`, then confirm by unserializing), unlocks; deletes the user meta; `add_option( 'cic_analytics_del_<id>', [ id, uid, tries 0, at time() ], '', false )`; logs `posthog_queued` for the uid with empty detail; schedules `cic_analytics_erase` at `time()` unless one is already scheduled. Runs whether or not analytics is on now (the ID only exists if it was on once). Never throws (try/catch, false on error); never makes a request.
  - Erasure: the `cic-account` eraser in `privacy.php` calls `cic_analytics_forget( $u->ID )` (guarded with `function_exists`) before its user-meta loop, and adds the message above when it returns true. Administrators are already refused before erasers run.
  - Account Deletion: `add_action( 'delete_user', fn( $uid ) => cic_analytics_forget( (int) $uid ), 5 )` in `analytics.php` — WordPress deletes user meta after this action.
  - `cic_analytics_erase()`: takes `cic_lock( 'analytics_erase', 0 )`, else reschedules in 60 s and returns. When `cic_analytics_personal_ready()` is false: sends nothing, logs nothing, reschedules in `HOUR_IN_SECONDS` while any deletion waits. Otherwise reads up to 20 pending options, oldest first (by `option_id`), and for each sends the request; on 2xx deletes the option and logs `posthog_deleted` (actor 0); on failure increments `tries`, saves it, logs `posthog_failed` (actor 0). After the run: when any failed, schedules the next run in `cic_analytics_erase_wait( min tries among the failures )`; when 20 were read and none failed, schedules again at once. Never drops a pending deletion. The personal key goes only into the Authorization header: never into a log, an option, an error message or a response.
  - `cic_analytics_erase_wait( $tries )`: 1 → 300, 2 → 1800, 3 → 7200, 4 or more → 21600; 0 or less → 0.
  - Browser (Decision 16): in `loaded()`, when `A.id` is set, `ph.get_property('$user_state') === 'identified'` and `ph.get_distinct_id() !== A.id`, call `ph.reset()` before `ph.identify(A.id, { role: A.role })`.
  - Cron cleanup: `cic_analytics_erase` is cleared on deactivation (`careers-industry-core.php`'s list) and uninstall (`CIC_WIPE_CRON`). Its options already match `CIC_WIPE_OPTION_LIKE`'s `cic\_%`.

## Rulings (to go in the progress log)

1. Ruling: the delete call is `POST https://us.posthog.com/api/projects/<Project ID>/persons/bulk_delete/` with `distinct_ids`, `delete_events: true` and `delete_recordings: true` — PostHog's data-deletion guide documents it as the one call that deletes a person by distinct ID together with their events and recordings, and answers 202 — cost if wrong: deletions fail and stay queued, visible as "Deletion from PostHog failed" in the activity log
2. Ruling: the personal API key needs the `person:write` scope — PostHog's guide names only "a personal API key"; the persons reference page couldn't be read here, and person:write is the scope for changing persons — cost if wrong: every deletion answers 403 and is retried; the owner's staging check should erase one test account
3. Ruling: one request per Analytics ID, at most 20 a run — a failure then touches one person only, and an Erasure is rare — cost if wrong: none
4. Ruling: retries back off 5 minutes, 30 minutes, 2 hours, then every 6 hours, forever; each failure is logged — Decision 9 says retried until it succeeds; the log keeps 90 days — cost if wrong: a long outage adds four log rows a day per waiting person
5. Ruling: with no personal key or Project ID, a deletion is still queued and waits (checked hourly), and nothing is sent — the Analytics ID only exists if analytics was on, so the data is in PostHog and must go once the key is added — cost if wrong: none; the queue holds only Analytics IDs
6. Ruling: the activity log rows carry no detail; the outcome is in the action name — the Erasure blanks log details, and an Analytics ID must not reach an Export — cost if wrong: none
7. Ruling: queued server events for the old ID are deleted under the flush lock before the deletion is queued — the phase 2 log asked for this, so a later flush can't recreate data in PostHog — cost if wrong: none
8. Ruling: an Erasure with no Analytics ID on the account queues nothing and logs nothing — cost if wrong: none
9. Ruling: the browser is reset when it is identified as a different Analytics ID than the page's — posthog-js would otherwise keep the old device and session — cost if wrong: none
10. Ruling: the policy version and "Effective" date aren't changed — Decision 13 makes asking everyone to agree again an owner step after editing the live page — cost if wrong: none
11. Ruling: the new "What we collect" row's first cell is plain `Everyone who visits` — the brief's bold marks the cell, and the other rows are plain — cost if wrong: one cell's weight
12. Ruling: the Analytics tab names the scope in the Erasure row's text (Builder's call 7), extending the Design's wording — cost if wrong: one sentence to reword
13. Ruling: a browser tab the person left open can still send events under the old ID after the deletion — the site can't reach that tab; the next page load resets it — cost if wrong: a few events kept under an ID nobody holds any more

## Review Focus

1. **An Erasure run twice, or an Erasure then an Account Deletion:** the second finds no Analytics ID (or a new one) and queues only what exists; no duplicate option for one ID (`add_option` refuses). Tests in Task 1 (checks) and Task 2 (end-to-end).
2. **PostHog failing or slow:** the Erasure and the account deletion finish at once (no request in them); the cron keeps the deletion, logs the failure, and the next run deletes it. Tests in Task 2.
3. **No personal key:** nothing is sent, nothing is dropped, and adding the key later sends it. Tests in Task 2.
4. **The personal key's secrecy:** it appears only in the Authorization header; not in log rows, options, the stand-in's records or any screen. Tests in Task 1 (source check) and Task 2 (records hold `auth` only).
5. **Queued server events for the erased ID:** deleted before the next flush; other people's queued events stay. Tests in Task 2.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/analytics.php | Modify | the deletion queue, its cron, the delete_user hook, the Erasure row's scope wording |
| careers-industry-core/inc/privacy.php | Modify | the account eraser calls cic_analytics_forget() |
| careers-industry-core/inc/accounts/core.php | Modify | three activity log labels |
| careers-industry-core/careers-industry-core.php | Modify | clear the new cron on deactivation |
| careers-industry-core/inc/uninstall-wipe.php | Modify | CIC_WIPE_CRON gains the new cron |
| careers-industry/assets/js/analytics.js (+ built .min) | Modify | reset a browser identified as another ID |
| careers-industry-core/inc/accounts/policies.php | Modify | Decision 14's wording |
| dev/checks.php | Modify | pure rules and source checks |
| tests/e2e/mu-plugins/ci-e2e.php, tests/e2e/helpers.js | Modify | the stand-in for us.posthog.com, personal key switch, routes |
| tests/e2e/specs/50-analytics.spec.js, 16-privacy.spec.js | Modify | end-to-end tests |
| careers-industry-core/README.md, docs/developing.md | Modify | launch steps and the key's scope |
| docs/site/** , docs/agents/** | Modify | entries, facts, notes, regenerated agent docs |

## Parallel groups

None: tasks run in order.

---

### Task 1: The deletion queue and its cron (server)

**Model:** strongest, because it is the Erasure promise and handles a secret.

**Files:**
- Modify: careers-industry-core/inc/analytics.php, careers-industry-core/inc/privacy.php, careers-industry-core/inc/accounts/core.php, careers-industry-core/careers-industry-core.php, careers-industry-core/inc/uninstall-wipe.php
- Test: dev/checks.php

**Interfaces:**
- Consumes: `cic_analytics_id( int $uid ): string`, `cic_analytics_opts()`, `cic_analytics_personal_ready()`, `cic_lock()/cic_unlock()`, `cic_log( $action, $subject_id, $detail, $actor_id )`, the `cic_analytics_q_<uuid>` queue from phase 2.
- Produces: `cic_analytics_forget( int $uid ): bool`, `cic_analytics_erase(): void`, `cic_analytics_erase_wait( int $tries ): int`, `cic_analytics_erase_request( string $id, int $project ): array`, the cron hook `cic_analytics_erase`, the option `cic_analytics_del_<id>`, log actions `posthog_queued|posthog_deleted|posthog_failed`.

- [ ] **Step 1: Failing check.** In dev/checks.php (follow how the phase 2 analytics checks load pure functions from analytics.php): `cic_analytics_erase_wait()` gives 0, 300, 1800, 7200, 21600, 21600 for 0..5; `cic_analytics_erase_request( 'abc', 42 )` gives url `https://us.posthog.com/api/projects/42/persons/bulk_delete/` and body `[ 'distinct_ids' => [ 'abc' ], 'delete_events' => true, 'delete_recordings' => true ]`; source checks: the `cic-account` eraser calls `cic_analytics_forget(` before its `delete_user_meta` loop; `delete_user` is hooked to `cic_analytics_forget` at priority 5; `cic_analytics_erase` is in the deactivation list and `CIC_WIPE_CRON`; `CI_POSTHOG_PERSONAL_KEY` appears in `cic_analytics_erase`'s body only inside the `Authorization` header line, and never in a `cic_log(` call; the three labels exist in `cic_log_label()`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement** the rules in Global Constraints. Copy the flush's patterns (`$later`, lock, `$wpdb` direct queries with phpcs comments). The request goes with `wp_remote_post` (`blocking` true, timeout 10). Keep the file's header comment true (it says this file never reads the key out: now it reads it for the header only — say so).
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l` on changed files, `vendor/bin/phpcs` on them. Expected: pass.
- [ ] **Step 5: Docs.** Page entries for the new functions in `docs/site/src/content/docs/codebase/careers-industry-core/inc/analytics.mdx` (and changed ones in privacy.mdx, core.mdx), facts in `docs/site/src/data/facts/careers-industry-core/inc/analytics.php.json` where that file exists; mark code note `analytics-id-erasure-not-built` `"status": "fixed"`. Stamping is left to the close-out.
- [ ] **Step 6: Commit** `feat(analytics): delete a person from PostHog on Erasure and Account Deletion`.

### Task 2: End-to-end: Erasure and Account Deletion reach PostHog

**Model:** strongest, because the test stand-in must never record the secret and the tests prove the Erasure promise.

**Files:**
- Modify: tests/e2e/mu-plugins/ci-e2e.php, tests/e2e/helpers.js, tests/e2e/specs/50-analytics.spec.js, tests/e2e/README.md (if it lists helpers or routes)

**Interfaces:**
- Consumes: Task 1's functions, option and log actions; the existing `ci-e2e/v1/posthog` routes, `privacy/setup`, `privacy/run`, `runCron`, `phEvents`, `phClear`, `phDown`.
- Produces: the e2e names in Global Constraints (`ci_e2e_ph_personal`, `{ personal }`, `what=aid|queue`, `state.aid|phPending|logActions`, `phDeletes`, `phPersonal`).

- [ ] **Step 1: Failing check.** In `50-analytics.spec.js`, `test.describe('Erasure and Account Deletion')`, serial, with project key `phc_e2etest` and Project ID 42 saved (the existing `setKey`-style helper, extended for the Project ID if needed) and the personal key on; afterAll empties the key, turns the personal key off and calls `phClear`. Tests:
  1. Erasure: a privacy/setup student, `what=aid` gives ID A, `what=queue` queues an event; `erase`; `state.aid` is '' and `logActions` contains `posthog_queued`; `phDeletes` gives exactly one request, url `https://us.posthog.com/api/projects/42/persons/bulk_delete/`, body `{ distinct_ids: [A], delete_events: true, delete_recordings: true }`, `auth` true; `phEvents` holds no event with distinct_id A; `logActions` now contains `posthog_deleted`; `what=aid` gives a new UUID ≠ A; `state.phPending` is 0. The erase result's `cic-account` messages contain the eraser message.
  2. Account Deletion: same student shape, `delete`; `phDeletes` gives one request for its ID.
  3. Failure and retry: `phDown(true)`, erase, `phDeletes` records one failed request and `logActions` has `posthog_failed`, `phPending` 1; `phDown(false)`, `phDeletes` again (the next cron run) sends it, `posthog_deleted` logged, `phPending` 0.
  4. No personal key: `phPersonal(false)`, erase a student with an ID: `state.aid` '' and `posthog_queued` logged, `phDeletes` gives none and `phPending` 1; `phPersonal(true)`, `phDeletes` sends it.
  5. Nothing called with no key: with the project key, Project ID and personal key all empty, an erased student who never had an ID queues nothing and no request is recorded.
  Also update the Analytics tab test's Erasure row strings to the new wording (person:write) and add the browser-reset test: with `window.__phState = 'identified'` and a fake `get_distinct_id` returning `'old-id'`, a student's page calls `reset` before `identify` with the student's ID (extend the fake's method list with `get_distinct_id`, answering `window.__phDistinct`).
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 50-analytics` (start the site with `npm run e2e:start` if needed). Expected: the new tests fail (routes or behaviour missing; the browser reset fails until Task 3).
- [ ] **Step 3: Implement** the stand-in and routes as named. The stand-in answers `us.posthog.com` like `us.i.posthog.com` (202 and `{"persons_queued_for_deletion":1}` when up; WP_Error when down) and records `url` and `auth`, never the header's value.
- [ ] **Step 4: Run** the spec and `16-privacy`. Expected: Erasure tests pass; the browser-reset test may wait for Task 3.
- [ ] **Step 5: Docs.** Entries for changed mu-plugin routes and helpers in their codebase pages; tests/e2e/README.md if it documents helpers.
- [ ] **Step 6: Commit** `test(analytics): Erasure and Account Deletion call PostHog's delete endpoint`.

### Task 3: The browser reset and the Analytics tab's scope wording

**Model:** mid-tier, because both follow existing patterns.

**Files:**
- Modify: careers-industry/assets/js/analytics.js (and its built file via `bash tools/build-assets.sh`), careers-industry-core/inc/analytics.php (`cic_analytics_settings_form()` only)
- Test: tests/e2e/specs/50-analytics.spec.js (already written in Task 2), dev/checks.php

**Interfaces:**
- Consumes: Task 2's browser-reset test and fake.
- Produces: nothing new.

- [ ] **Step 1: Failing check.** dev/checks.php: the settings form source holds `with the person:write scope` and `The key needs the person:write scope.`; `analytics.js`'s `loaded` calls `ph.reset()` when `get_distinct_id() !== A.id`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: fail.
- [ ] **Step 3: Implement** per the Rules and Wording.
- [ ] **Step 4: Run** `php dev/checks.php`, `node --check careers-industry/assets/js/analytics.js`, `bash tools/build-assets.sh`, `npx playwright test --config tests/e2e/playwright.config.js 50-analytics`. Expected: pass.
- [ ] **Step 5: Docs.** analytics.js and analytics.php entries for `loaded` and `cic_analytics_settings_form`.
- [ ] **Step 6: Commit** `feat(analytics): reset a browser identified as an erased Analytics ID; name the key's scope`.

### Task 4: The privacy notice and the launch steps

**Model:** strongest, because the spec fixes the wording word for word.

**Files:**
- Modify: careers-industry-core/inc/accounts/policies.php, dev/checks.php, tests/e2e/specs/16-privacy.spec.js, careers-industry-core/README.md, docs/developing.md

**Interfaces:**
- Consumes: none.
- Produces: none.

- [ ] **Step 1: Failing check.** dev/checks.php: `cic_policy_privacy_html()`'s source contains each of Decision 14's six strings exactly (as PHP string literals: `&amp;` unchanged where the existing text uses it; the PostHog link `<a href="https://posthog.com/privacy">PostHog privacy policy</a>`) and no longer contains "when you have an account on this site", the old cookies sentence or the old delete bullet. 16-privacy: a test loads `/privacy-notice/` signed out and expects each new sentence (as rendered text) and the two new table rows.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: fail.
- [ ] **Step 3: Implement** Decision 14 exactly: intro sentence; first row `[ 'Everyone who visits', 'The pages you visit, what you click, the forms you send, your browser and device, and roughly where you are from your IP address. This is recorded by PostHog (see Services we use).' ]`; last Services bullet; Cookies paragraph; last "How long" row; the Your choices delete bullet.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l`, phpcs, `npx playwright test --config tests/e2e/playwright.config.js 16-privacy`. Expected: pass.
- [ ] **Step 5: Docs.** careers-industry-core/README.md's Analytics bullet becomes the launch steps in Decision 13, in order (create the project in PostHog's US region; set retention to 1 year for events and 30 days for recordings; enter the project API key and Project ID in Settings › Analytics and add `CI_POSTHOG_PERSONAL_KEY` with the person:write scope to wp-config.php; edit the live Privacy page to the new wording, since the plugin's page doesn't update itself on existing sites; then Accounts › Settings › Ask everyone to agree again). docs/developing.md names the delete endpoint, the scope, the cron and the e2e switches. Mark code note `privacy-notice-omits-posthog` fixed; update the policies.mdx entry.
- [ ] **Step 6: Commit** `feat(privacy): the privacy notice says what PostHog collects`.

### Task 5: Docs close-out and the full suite

Call the Skill tool with `living-docs` once, and again at most 3 times, committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. Sweep CONTEXT.md (Analytics ID), docs/adr/0006, `docs/site/src/data/glossary.json` and the Learn site for "phase 3", "not built yet" and Erasure/PostHog wording. Then the specs this phase touches plus the smoke specs (verify picks them).
