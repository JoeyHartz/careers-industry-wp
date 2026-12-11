# PostHog analytics phase 1: Settings and the browser library

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** Staff can switch PostHog on from Settings › Analytics. With a key set, every front-end page sends pageviews, autocapture and masked session replay to PostHog's US cloud, with signed-in accounts known only by Analytics ID and role. Nothing loads with no key, for Administrators, or in wp-admin, and recording and autocapture pause wherever someone sees another person's Personal Data.

**Architecture:**
- `careers-industry-core/inc/analytics.php` (new) owns the stored settings, the key check, the Analytics ID, the role map and the one function the theme asks: `cic_analytics_front_config()`.
- The Analytics tab is a new entry in `cic_settings_hub()` (`careers-industry-core/inc/admin-menu.php`). Its form copies `cic_inquiry_settings_form()` (`careers-industry-core/inc/contact.php`) and its status rows use `cic_status_line()` (`careers-industry-core/inc/helpers.php`), as the Turnstile row in `careers-industry-core/inc/accounts/admin.php` does.
- The theme's `careers-industry/inc/setup.php` enqueues `careers-industry/assets/js/analytics.js` only when `cic_analytics_front_config()` returns an array, with the config inlined as `window.CIAnalytics`.
- `analytics.js` loads PostHog's standard snippet from `https://us-assets.i.posthog.com`, initialises it, identifies or resets, strips query strings in `before_send`, counts hash changes as pageviews, and pauses while a `[data-ci-private]` element is on the page.
- `account.js` and `sections/expo-live.js` mark the three private containers with `data-ci-private` and the class `ph-no-capture`.

**Tech stack:** PHP 8.0–8.3 / WordPress (plugin and block theme), vanilla JS, `php dev/checks.php` for pure rules, Playwright end-to-end specs.

**Spec:** docs/superpowers/specs/2026-12-11-posthog-analytics-design.md, phase 1, Design, and Global constraints. Progress log: docs/superpowers/specs/2026-12-11-posthog-analytics-progress.md (empty: this is the first phase).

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
  - File `careers-industry-core/inc/analytics.php`, required from `careers-industry-core/careers-industry-core.php` right after `inc/privacy.php`.
  - Option `cic_analytics`, settings group `cic_analytics`.
  - Constant `CI_POSTHOG_PERSONAL_KEY` (read only, never defined by the code).
  - User meta `cic_analytics_id`.
  - PHP functions:
    - `cic_analytics_opts(): array`
    - `cic_analytics_key_ok( string $key ): bool`
    - `cic_analytics_clean( $input, array $old ): array`
    - `cic_analytics_on(): bool`
    - `cic_analytics_personal_ready(): bool`
    - `cic_analytics_role( string $kind ): string`
    - `cic_analytics_id( int $uid ): string`
    - `cic_analytics_front_config(): ?array`
    - `cic_analytics_settings_form(): void`
  - Hub tab key `analytics`, label `Analytics`, placed right after `email` in `cic_settings_hub()`.
  - Script handle `ci-analytics`, file `careers-industry/assets/js/analytics.js` (served through `ci_asset()`, so `analytics.min.js` comes from `tools/build-assets.sh` like the rest).
  - Inline global `window.CIAnalytics`; the cleaner is exposed as `window.CIAnalytics.clean` for tests.
  - Marker attribute `data-ci-private` plus class `ph-no-capture`.
  - End-to-end spec `tests/e2e/specs/49-analytics.spec.js`; test data prefix `Analytics e2e`.
  - The fake key the tests use is `phc_e2etest`.
- **Data shapes.**
  - `cic_analytics` option: `[ 'key' => string, 'project' => int ]`. Empty is `[ 'key' => '', 'project' => 0 ]` (`cic_analytics_opts()` fills these defaults with `wp_parse_args`).
  - `key`: trimmed, `sanitize_text_field`. Either `''` or a value that passes `cic_analytics_key_ok()`: it matches `/^phc_[A-Za-z0-9_-]{4,200}$/`.
  - `project`: `absint`; `0` means empty.
  - `cic_analytics_id` meta: a `wp_generate_uuid4()` string, made on first need and never changed in this phase.
  - `cic_analytics_front_config()` returns `null`, or `[ 'key' => string, 'host' => 'https://us.i.posthog.com', 'assets' => 'https://us-assets.i.posthog.com', 'id' => string|null, 'role' => string|null ]`. `id` and `role` are both null when signed out.
- **Wording** (wp-admin, read by staff; from the brief's Design, word for word):
  - Status row 1, off: `Analytics is off. The site loads nothing from PostHog.` (`cic_status_line( false, … )`)
  - Status row 1, on: `Analytics is on. Recordings and events go to PostHog’s US cloud.` (`cic_status_line( true, … )`)
  - Status row 2, ready: `Personal API key found in wp-config.php; Erasure deletes from PostHog` (`cic_status_line( true, … )`).
  - Status row 2, not ready:
    - Key and project both missing: `Erasure can’t delete from PostHog until you add a personal API key: add define( 'CI_POSTHOG_PERSONAL_KEY', '…' ); to wp-config.php, and the Project ID.`
    - Only the key missing: `Erasure can’t delete from PostHog until you add a personal API key: add define( 'CI_POSTHOG_PERSONAL_KEY', '…' ); to wp-config.php.`
    - Only the Project ID missing: `Erasure can’t delete from PostHog until you add the Project ID.`
  - Row headings: `Status` and `Erasure`.
  - Field labels: `Project API key`, `Project ID`. Help texts as the brief's Design fields 1 and 2.
  - Button: `Save analytics settings`.
  - Settings error (via `add_settings_error( 'cic_analytics', 'cic_analytics_key', …, 'error' )`): `That doesn’t look like a PostHog project API key. It starts with phc_ and is on your project’s settings page.`
- **The rules.**
  - `cic_analytics_on()` is true when `cic_analytics_opts()['key'] !== ''`.
  - `cic_analytics_personal_ready()` is true when `CI_POSTHOG_PERSONAL_KEY` is defined and non-empty, and `project > 0`.
  - `cic_analytics_role()` maps:
    - `student`, `faculty` and `alumni` as they are
    - `employer` and `community` to `partner`
    - `pending` to `pending`
    - `admin` and anything else to `''`
  - `cic_analytics_front_config()` returns null when any of these holds:
    - analytics is off
    - `is_admin()`
    - the person is signed in and `current_user_can( 'manage_options' )`
    - the person is signed in and their role maps to `''`

    Otherwise, signed in: `id` is `cic_analytics_id()` and `role` is the mapped role. Signed out: both null.
  - `analytics.js` init options:
    - `api_host`: the config's host
    - `persistence: 'cookie'`
    - `autocapture: true`
    - `capture_pageview: true`
    - `capture_pageleave: true`
    - `disable_session_recording: false`
    - `session_recording: { maskAllInputs: true }`
    - `before_send`: the cleaner
  - After init: when the config has an `id`, call `posthog.identify( id, { role } )`. When it has none and `posthog.get_property('$user_state') === 'identified'`, call `posthog.reset()`, so a signed-out browser stops using the account's ID.
  - On `hashchange`, call `posthog.capture('$pageview')`.
  - The cleaner (`CIAnalytics.clean(event)`):
    - In `properties.$current_url`, `$referrer`, `$initial_referrer` and `$pathname`, and in every `attr__href` and every `href="…"` inside `$elements_chain`, it drops every query parameter except names starting `utm_`.
    - It drops the hash unless the hash matches `/^#[a-z-]+$/`.
    - While paused, it returns `null` for `$autocapture` events.
    - It never throws: on any error it returns the event with those URL properties set to `''`.
  - The pause:
    - A `MutationObserver` on `document.body` checks whether any `[data-ci-private]` element is in the document.
    - On entering that state: `posthog.stopSessionRecording()` and paused = true.
    - On leaving it: `posthog.startSessionRecording()` and paused = false.
    - It also checks once after init.
  - The three marked containers:
    - the account screen's Students tab section (the element holding `#ax-dir` and its filters, in `studentsTab()`)
    - the Reviewer's `.rev-booked` block (`reviewsTab()`)
    - the Attending students list's outer element (`attInner()` in `sections/expo-live.js`)

## Rulings (to go in the progress log)

1. Ruling: the browser library is PostHog's standard snippet from `us-assets.i.posthog.com`, not a vendored copy — a vendored ~150 KB file would land in the docs coverage scope (as `qr.js` already does) and need manual updates — cost if wrong: one more third-party host on every page, already named in the privacy notice (phase 3).
2. Ruling: the end-to-end spec fulfils the snippet's library request with a small fake `posthog` that records `init`, `identify`, `reset`, `capture`, `stopSessionRecording` and `startSessionRecording` calls into `window.__ph`, and runs the cleaner directly. It never contacts PostHog — CI has no PostHog project and specs must not send data off-site — cost if wrong: whether the real library honours `before_send` and `maskAllInputs` is unproven until the owner's first run with a real key. Phase 1's pull request lists that check for the owner.
3. Ruling: the phase's "Done when" (requests "whose bodies hold the Analytics ID and role…") is checked on the calls to the fake library and on the cleaner's output, not on network bodies — follows from Ruling 2 — cost if wrong: same as Ruling 2.
4. Ruling: the pause uses one generic marker (`data-ci-private`) plus PostHog's own `ph-no-capture` class, rather than tab-name checks — Decision 6 says "wherever one person sees another person's Personal Data", and a marker keeps that true for future screens — cost if wrong: a new private screen that forgets the marker is recorded; the docs entry for `analytics.js` says to add it.
5. Ruling: the hash is kept only when it is a plain tab name (`#students`, `#reviews`) — `#app-<id>` holds an application's ID — cost if wrong: hash tabs with digits lose their name in PostHog.
6. Ruling: the Analytics ID is not added to an Export in this phase — it is a random value with no meaning outside PostHog, and the brief keeps PostHog out of the Export — cost if wrong: an Export misses one user meta value; phase 3 revisits it with Erasure.
7. Ruling: the Analytics tab goes right after Email in Settings — it sits with the other site-wide service settings — cost if wrong: a one-line reorder.
8. Ruling: the status rows for the Personal API key are built now, though phase 3 uses the key — the brief's phase 1 text asks for the whole tab — cost if wrong: none.

## Review Focus

1. **An Administrator browsing the public site:** no `ci-analytics` script and no request to any `posthog.com` host. Tests in Task 3.
2. **A visitor who signed out after being signed in:** the next page calls `posthog.reset()` and never `identify`. Tests in Task 3.
3. **A URL with a private-link token and a hash with an ID** (`/reviews/?r=5&t=abc&utm_source=mail#app-12`): the cleaned `$current_url` is `/reviews/?utm_source=mail`. Tests in Task 1 (PHP-free JS rule tested in the browser in Task 3).
4. **A partner opening a student's profile through `?student=<id>#students`:** recording stops while the tab is open, autocapture events are dropped, and `student=` never appears in a sent URL. Tests in Task 4.
5. **Saving a wrong key over a working one:** the working key stays, and the error shows once. Saving an empty key turns analytics off. Tests in Task 2.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/analytics.php | Create | settings, key check, role map, Analytics ID, front config, the Analytics tab |
| careers-industry-core/careers-industry-core.php | Modify | require analytics.php |
| careers-industry-core/inc/admin-menu.php | Modify | `analytics` tab in `cic_settings_hub()` |
| careers-industry/inc/setup.php | Modify | enqueue `ci-analytics` with `window.CIAnalytics` |
| careers-industry/assets/js/analytics.js | Create | snippet, init, identify/reset, cleaner, hash pageviews, pause |
| careers-industry/assets/js/account.js | Modify | mark the Students tab and `.rev-booked` |
| careers-industry/assets/js/sections/expo-live.js | Modify | mark the Attending students list |
| dev/checks.php | Modify | pure rules for analytics.php |
| tests/e2e/specs/49-analytics.spec.js | Create | the tab, loading rules, cleaner, pause |
| docs/site/…, docs/agents/, docs/developing.md | Modify | entries and facts for the new code; the setup steps |

## Parallel groups

None: tasks run in order.

---

### Task 1: Analytics settings, ID and role (plugin)

**Model:** strongest, because it fixes the data shape and the privacy rules every later task relies on.

**Files:**
- Create: `careers-industry-core/inc/analytics.php`
- Modify: `careers-industry-core/careers-industry-core.php`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_user_kind( int $uid ): string` (`careers-industry-core/inc/accounts/core.php`); `register_setting`, `add_settings_error`, `wp_generate_uuid4`.
- Produces: every PHP function in Names except `cic_analytics_settings_form()`, with the shapes above. `register_setting( 'cic_analytics', 'cic_analytics', [ 'type' => 'array', 'default' => [], 'sanitize_callback' => fn( $v ) => cic_analytics_clean( $v, cic_analytics_opts() ) ] )` on `admin_init`.

- [ ] **Step 1: Failing check.** In `dev/checks.php` (require `"$core/analytics.php"` beside the other requires; stub what the shim lacks):
  - `cic_analytics_key_ok`: `'phc_AbC123xyz'` → true; `''`, `'phx_abc'`, `'phc_'` and `'phc_a b'` → false.
  - `cic_analytics_clean`:
    - `[ 'key' => ' phc_good1234 ', 'project' => '42' ]` with old `[ 'key' => '', 'project' => 0 ]` → `[ 'key' => 'phc_good1234', 'project' => 42 ]`.
    - `[ 'key' => 'nope', 'project' => 'x' ]` with old `[ 'key' => 'phc_old12345', 'project' => 7 ]` → `[ 'key' => 'phc_old12345', 'project' => 0 ]`.
    - `[ 'key' => '' ]` → key `''`.
  - `cic_analytics_role`:
    - `student`, `faculty` and `alumni` map to themselves.
    - `employer` and `community` → `partner`.
    - `pending` → `pending`.
    - `admin`, `''` and `'bogus'` → `''`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail (functions missing).
- [ ] **Step 3: Implement.** `cic_analytics_clean()` calls `add_settings_error()` only when the key was non-empty and failed `cic_analytics_key_ok()`; guard with `function_exists` so checks.php runs. `cic_analytics_id()` reads the meta and, when it's empty, saves a new `wp_generate_uuid4()` and returns it. `cic_analytics_front_config()` follows The rules exactly. Never read or echo `CI_POSTHOG_PERSONAL_KEY` beyond the `defined && ''!==` test (Global constraint 6).
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l` on the new file, `vendor/bin/phpcs careers-industry-core/inc/analytics.php`. Expected: pass.
- [ ] **Step 5: Docs.** New page entry for `careers-industry-core/inc/analytics.php` (one `<Function>` per function), and its facts file. Add `cic_analytics_id` to `docs/site/src/data/glossary.json` only if that file lists user meta (check first). Stamping is left to Task 5.
- [ ] **Step 6: Commit** `feat(analytics): settings, Analytics ID and role map`.

### Task 2: The Analytics tab

**Model:** mid-tier, because it copies the Inquiries tab's form pattern with fixed wording.

**Files:**
- Modify: `careers-industry-core/inc/analytics.php` (add `cic_analytics_settings_form()`), `careers-industry-core/inc/admin-menu.php`
- Test: `tests/e2e/specs/49-analytics.spec.js` (create; first `test.describe('Analytics tab')`)

**Interfaces:**
- Consumes: `cic_analytics_opts()`, `cic_analytics_on()`, `cic_analytics_personal_ready()`, `cic_status_line()`, `cic_hub()`.
- Produces: `cic_analytics_settings_form(): void`; tab `analytics` at `cic_admin_url( 'cic-settings', 'analytics' )`.

- [ ] **Step 1: Failing check.** Spec, as admin on `/wp-admin/admin.php?page=cic-settings&tab=analytics`:
  - The tab shows `Analytics is off. The site loads nothing from PostHog.`
  - Save `phc_e2etest`: the page shows `Settings saved.` and `Analytics is on.`, and the Erasure row's not-ready text names both the key and the Project ID.
  - Save `wrong`: the error text shows once, and the field still holds `phc_e2etest`.
  - Save an empty key: off again.
  - A `finally` always clears the option (reset via the form with an empty key) so other specs never load PostHog.
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 49-analytics`. Expected: fails, no tab.
- [ ] **Step 3: Implement.** Copy `cic_inquiry_settings_form()`'s structure:
  - A `form-table`, `settings_fields( 'cic_analytics' )`, and `submit_button( 'Save analytics settings' )`.
  - Status rows first (`Status`, `Erasure`), then the two fields: `id="cic-ph-key"` type text class `regular-text`, and `id="cic-ph-project"` type number min 0.
  - Call `settings_errors( 'cic_analytics' )` at the top only if the hub doesn't already print them (check `cic_hub()`).
  - Add `'analytics' => [ 'Analytics', 'cic_analytics_settings_form' ]` after `email`.
- [ ] **Step 4: Run** the spec, `php -l`, and `vendor/bin/phpcs` on both files. Expected: pass.
- [ ] **Step 5: Docs.** The entry for `cic_analytics_settings_form()`; update `cic_settings_hub()`'s entry to list the new tab; add the setup steps (create project in the US region, retention, key, Project ID, `CI_POSTHOG_PERSONAL_KEY` in wp-config.php) to `docs/developing.md` beside the Turnstile setup, if it is described there (grep `CI_TURNSTILE_SECRET` in `docs/`).
- [ ] **Step 6: Commit** `feat(analytics): Settings › Analytics tab`.

### Task 3: Loading PostHog in the browser

**Model:** strongest, because it is the privacy boundary (who loads it, what leaves the browser).

**Files:**
- Create: `careers-industry/assets/js/analytics.js`
- Modify: `careers-industry/inc/setup.php`
- Test: `tests/e2e/specs/49-analytics.spec.js` (second `describe('Loading')`)

**Interfaces:**
- Consumes: `cic_analytics_front_config()` (guarded with `function_exists`), `ci_asset()`.
- Produces: `window.CIAnalytics` (the config plus `clean( event ): object|null` and `paused(): bool`), and script handle `ci-analytics`.

- [ ] **Step 1: Failing check.** A helper sets the key through the tab and clears it in `finally`. `page.route('https://us-assets.i.posthog.com/**')` fulfils with a fake library: `window.posthog` with methods that push `[name, args]` to `window.__ph`, `get_property` returning `window.__phState`, and `init` keeping the config. `page.route('https://*.posthog.com/**')` counts any other request.
  - No key: home, as a student, has no `script#ci-analytics-js`, and zero PostHog requests.
  - Key set, signed out: `init` is called with `api_host: 'https://us.i.posthog.com'`, `persistence: 'cookie'` and `session_recording.maskAllInputs: true`. There is no `identify`.
  - Key set, as a student on the account screen: `identify` is called with a UUID and `{ role: 'student' }`. The page HTML doesn't contain the student's email, name or user ID next to `CIAnalytics`.
  - Key set, as admin: no script on the home page and none in wp-admin.
  - Key set, signed out with `window.__phState = 'identified'` set before load (via `addInitScript`): `reset` is called.
  - `CIAnalytics.clean`:
    - `{ event: '$pageview', properties: { $current_url: 'https://x/reviews/?r=5&t=abc&utm_source=mail#app-12', $referrer: 'https://x/?student=9#students' } }` → `$current_url` is `https://x/reviews/?utm_source=mail`, and `$referrer` is `https://x/#students`.
    - An `$elements_chain` holding `href="/a/?token=z"` becomes `href="/a/"`.
  - A `hashchange` captures `$pageview`.
- [ ] **Step 2: Run** the spec. Expected: the Loading tests fail.
- [ ] **Step 3: Implement.** In `setup.php`, in the same `wp_enqueue_scripts` callback as `ci-site`:
  - When the config is an array, `wp_enqueue_script( 'ci-analytics', ci_asset( 'assets/js/analytics.js' )[0], [], ci_asset(…)[1], [ 'in_footer' => true, 'strategy' => 'defer' ] )`.
  - Then `wp_add_inline_script( 'ci-analytics', 'window.CIAnalytics = ' . wp_json_encode( $cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ';', 'before' )`.

  In `analytics.js`:
  - An IIFE with a `/*! … */` header like the other files.
  - PostHog's standard snippet stub, loading `<assets>/static/array.js`.
  - Then the init and the rules above. Everything sits in `try/catch`, so a PostHog failure never breaks the page (Global constraint 5).
  - `clean` is pure and is exposed before init.
- [ ] **Step 4: Run** the spec, `node --check careers-industry/assets/js/analytics.js`, `bash tools/build-assets.sh`, and `npx playwright test --config tests/e2e/playwright.config.js 17-scripts 01-public`. Expected: pass.
- [ ] **Step 5: Docs.** Entries and facts for `analytics.js` (every function, with the note "a new screen that shows another person's Personal Data adds `data-ci-private` and `ph-no-capture`"), and the changed enqueue callback in `setup.php`.
- [ ] **Step 6: Commit** `feat(analytics): load PostHog on front-end pages`.

### Task 4: Pause on private screens

**Model:** mid-tier, because it adds a marker to three known containers and tests them.

**Files:**
- Modify: `careers-industry/assets/js/account.js`, `careers-industry/assets/js/sections/expo-live.js`
- Test: `tests/e2e/specs/49-analytics.spec.js` (third `describe('Private screens')`)

**Interfaces:**
- Consumes: `CIAnalytics.paused()`, the fake library from Task 3 (move it into a shared helper inside the spec file).
- Produces: `data-ci-private` and `ph-no-capture` on the three containers.

- [ ] **Step 1: Failing check.** With the key set:
  - A partner who agreed to the student information terms opens `#students`: `stopSessionRecording` is called, `CIAnalytics.paused()` is true, and `clean({ event: '$autocapture', properties: {} })` returns null. On `#overview`, `startSessionRecording` is called.
  - Opening `?student=<id>#students` gives the same, and no `student=` appears in any `$current_url` passed to `capture`.
  - A Reviewer with a booked Review Session opens `#reviews`: paused.
  - An Exhibitor on the Expo page with the Attending students list: paused.

  Reuse the setup helpers from `22-portfolio-reviews`, `26-…`/`28-…` (Expo specs) and `42-contacts` for creating those people; data prefix `Analytics e2e`.
- [ ] **Step 2: Run** the spec. Expected: Private screens tests fail.
- [ ] **Step 3: Implement.** Add `data-ci-private class="ph-no-capture"` (merging with existing classes) on the three outer elements named in The rules. No other markup changes.
- [ ] **Step 4: Run** the spec, `node --check` on both files, `bash tools/build-assets.sh`, `node tools/site-text.js --check`, and the specs those files' features map to: `22-portfolio-reviews`, `24-expo-registrations` through `31-expo-return`, `04-accounts`. Expected: pass.
- [ ] **Step 5: Docs.** Update the entries of `studentsTab()`, `reviewsTab()` and `attInner()` to say they are marked private for analytics.
- [ ] **Step 6: Commit** `feat(analytics): pause on screens that show other people's data`.

### Task 5: Docs close-out and the full suite

Call the Skill tool with `living-docs` once, and again at most 3 times (the config's fix rounds), committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`.

Sweep the prose no hash covers:
- grep `docs/site/src/content/docs/`, `docs/*.md`, the READMEs and `CONTEXT.md` for `Settings hub`, `Turnstile` and `third-party`
- update the sentences that list the Settings tabs or the services the site uses

Then run `php dev/checks.php`, `vendor/bin/phpcs`, the `site` job's commands, and the full suite (`npm run e2e:stop && npm run e2e:start && npm run e2e`). When Docker is unavailable, say the suite didn't run.

The pull request lists for the owner: "With a real key on a staging site, check once in PostHog that a recording masks inputs and that URLs arrive without query strings (Ruling 2)."
