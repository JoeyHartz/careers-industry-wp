# Account dashboard phase 1: Home's lists on the account page's Overview

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** An Administrator's account page Overview shows the same Needs attention tiles, Coming up rows and My tasks as WordPress Home, built from the same functions, so the two pages always agree.

**Architecture:**
- `careers-industry-core/inc/admin-menu.php`: Home's three sections are split into data functions (`cic_home_attention_cards()`, `cic_home_coming_rows()` extended, `cic_home_task_rows()`) and Home's drawing (`cic_home_attention()`, `cic_home_coming()`, `cic_home_tasks()`), which now only turn that data into the same HTML as today.
- `careers-industry-core/inc/accounts/dashboard.php`: the `GET ci/v1/me/admin` callback adds `attention`, `coming` and `tasks` from those data functions; `tasks` is `null` without `cic_rel_can()`.
- `careers-industry/assets/js/account.js` `adminTab()` overview branch: redrawn in the Design's order with `stat()`, `sec()`, `empty()`, `.ac-item`, `.ac-two`, `.ac-pill`; `careers-industry/assets/css/account.css` adds the tile's orange edge.
- `tests/e2e/specs/60-account-overview.spec.js`: new spec comparing the account page with Home.

**Tech stack:** PHP 8.0–8.3 / WordPress, plain JavaScript (no build step besides `tools/build-assets.sh` at release), Playwright end-to-end, `dev/checks.php`.

**Test seams:** WordPress Home's HTML (spec `51-home`, unchanged), the REST route `GET /wp-json/ci/v1/me/admin`, and the account page's rendered Overview (new spec `60-account-overview`). `dev/checks.php` source checks for the split (pure `fn_body()` checks).

**Safe because:** Home's drawing functions keep their names, are called only from `cic_dashboard_page()` and print the same HTML from the same values; the route only adds keys (`account.js` is its only reader). Callers searched up to: `grep -rn "cic_home_\|me/admin" careers-industry careers-industry-core dev tests` (callers: `cic_dashboard_page()`, `dev/checks.php:7425` reading `cic_home_attention`'s body, `account.js` `loadAdmin()`; no stored data).

**Spec:** docs/superpowers/specs/2026-12-17-account-dashboard-design.md, phase 1, and Global constraints. Progress log: docs/superpowers/specs/2026-12-17-account-dashboard-progress.md (no earlier phase).

## Global Constraints

Copied word for word from the brief:

1. Every new or changed string a visitor reads follows `docs/voice.md`; strings shared with Home keep Home's wording.
2. WordPress Home's HTML, wording and links stay as they are; `51-home` passes without changes to its assertions.
3. `GET ci/v1/me/admin` stays Administrators only (`manage_options`), makes no network calls, and sends Staff tasks only to people with Manage relationships.
4. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").
5. WCAG 2.2 AA: every new section has a heading; tiles and rows are links with names that say where they go.

This phase's own constraints:

- **Names fixed by this plan.**
  - PHP (in `careers-industry-core/inc/admin-menu.php`): `cic_home_attention_cards( ?array $queue = null, ?array $adv = null ): array`, `cic_home_coming_rows( $max = 8, ?array $adv = null )` (existing, one optional parameter added), `cic_home_task_rows( $max = 6 ): array`. `$queue` / `$adv` let the route pass the `cic_dash_queue()` / `cic_dash_advising()` it already read, so nothing is queried twice; `null` means read them.
  - Route keys added to `GET ci/v1/me/admin`: `attention`, `coming`, `tasks`. Existing keys stay as they are (`inquiries.month` stays in this phase; phase 2 removes it).
  - JS: `stat( v, label, sub, href, due )` (fifth parameter added; `due` true adds class `is-due`), new `comingRow( r )` and `taskRow( t )` in `account.js`.
  - CSS: `.ac-stat.is-due` in `careers-industry/assets/css/account.css`.
  - Section ids: `ac-attn` (Needs attention, heading id `ac-attn-h`), `ac-coming` (Coming up), `ac-tasks` (My tasks).
  - Test file: `tests/e2e/specs/60-account-overview.spec.js`; test data: Event titles `Account soon …` (with `uniq()`), task titles `E2E Task Account …` (so `task-reset` removes them).
- **Data shapes.**
  - `cic_home_attention_cards()` returns a list, in Home's order (To review, Advising Requests, New Inquiries, then Portfolio reviews only while `cic_rev_dash()['events']`, then Table Registrations only while `cic_expo_dash()['expo']`), of `[ 'key' => 'review'|'advising'|'inquiries'|'reviews'|'expo' (string), 'n' => int, 'label' => string, 'sub' => string, 'url' => string (Home's WordPress link, unchanged), 'tab' => string ('review' for To review; 'advising' for Advising Requests and New Inquiries; '' for the others) ]`. Labels, subs and urls are exactly the ones `cic_home_attention()` builds today.
  - `cic_home_coming_rows()` rows gain `'day'` (string, `wp_date( 'D, M j', ts, cic_ev_tz() )`) and `'time'` (string, `wp_date( 'g:i a', ts, cic_ev_tz() )`, `''` when `allday`), so both pages show the same text. Existing keys (`ts`, `allday`, `title`, `kind`, `people` int|null, `url`) unchanged.
  - `cic_home_task_rows( 6 )` returns `[ 'rows' => list (at most $max) of [ 'id' => int, 'title' => string, 'about' => string ('' when none; Organization, else Event, else Expo, else Contact name), 'line' => string (cic_task_due_line()), 'urgency' => 'overdue'|'today'|'later', 'url' => admin_url( 'admin.php?page=cic-orgs&tab=tasks#task-' . $id ) ], 'due' => int (every task overdue or due within 7 days, before the cut), 'all' => cic_admin_url( 'cic-orgs', 'tasks' ) ]`. Rows soonest first, as `cic_task_list()` sorts.
  - Route: `attention` = `cic_home_attention_cards( $queue, $advising )`; `coming` = `[ 'rows' => cic_home_coming_rows( 8, $advising ), 'all' => cic_admin_url( 'cic-events' ) ]`; `tasks` = `cic_rel_can() ? cic_home_task_rows() : null`.
- **Wording.** Shared with Home, unchanged: tile labels and subs (from the data); "Coming up"; "No Events, Expo or Advising appointments coming up."; "All events"; "My tasks"; "Nothing due this week."; "All my tasks", with " ({n} due)" when `due` > 6; task due lines from the data. New, account page only: the screen-reader heading "Needs attention"; a Coming up row's people line "{n} people" / "1 person" (shown only when `people` is not null); arrows (`ARR`) after "All events" and "All my tasks" links, as the page's other "… →" links have.
- **The rules.**
  - Overview order (Design, overview.ready): (1) `#ac-attn` tiles; (2) `.ac-two` with Needs your decision (unchanged) and Coming up; (3) My tasks full width, only when `A.tasks` is not null; (4) `.ac-two` Accounts and Measures of success (unchanged); (5) Recent activity (unchanged); (6) Shortcuts (unchanged). The old four totals and This week go.
  - A tile's href is `'#' + tab` when `tab` is not empty, else `url`. It gets `is-due` when `n > 0`. `stat()`'s other callers keep their look (they pass no `due`).
  - Coming up row: `.ac-item`; meta `<b>{day}{ · time when not empty}</b><span class="muted">{kind}</span>`; `<h3><a class="link" href="{url}">{title}</a></h3>`; people line `<p class="muted">` only when counted. Under the list, `All events →` linking `coming.all`. Empty: `empty( 'No Events, Expo or Advising appointments coming up.', '', '<a class="btn" href="{all}">All events →</a>' )`.
  - My tasks row: `.ac-item`; meta `<span class="ac-pill {pending|confirmed|closed}">{line}</span>` for overdue / today / later, then `<span class="muted">{about}</span>` when not empty; `<h3><a class="link" href="{url}">{title}</a></h3>`. Under it `All my tasks ({n} due) →` (the count only when `due` > 6). Empty: `empty( 'Nothing due this week.', '', '<a class="btn" href="{all}">All my tasks →</a>' )`.
  - `.ac-stat.is-due`: an orange edge, `box-shadow: inset 4px 0 0 var(--orange-ink)` with `padding-left: 14px` so the number doesn't touch it. `--orange-ink` already has light and dark values in `tokens.css`.
  - Every string from the route goes through `esc()`.

## Rulings (to go in the progress log)

1. Ruling: `tasks` is sent as `null` (not left out) without Manage relationships — the JS can test one value, and nothing about anyone's tasks is sent — cost if wrong: none; the brief's "the route sends no tasks" holds either way.
2. Ruling: the route sends Home's formatted `day` and `time` strings rather than a timestamp for the JS to format — the account page's own date helpers write a different style, and the brief wants the same rows as Home — cost if wrong: times read "7:00 am" (Home's style) rather than AP "7 a.m."; changing both pages is a later decision.
3. Ruling: the `dev/checks.php` check at line 7425 (To review opens Needs review) follows the To review link into `cic_home_attention_cards()` — the same assertion on the function that now builds the link, not a weaker one — cost if wrong: none.
4. Ruling: the Needs attention heading is screen-reader only (Builder's call 2) — the tiles' labels say what each is, and the Overview had no visible heading over its totals before — cost if wrong: a one-line change to show it.
5. Ruling: phase 1 keeps `inquiries.month` in the route and on the Advising & inquiries tab — phase 2 replaces it (Decision 11) — cost if wrong: none.

## Review Focus

1. **Home's HTML after the split:** byte-for-byte the same cards, rows, wording, links and escaping, including the `phpcs:ignore` comments' reasons, and `cic_dash_card()` unchanged. Tests: `51-home` unchanged, Task 1.
2. **An Administrator without Manage relationships:** `tasks` is `null` in the route and no My tasks section on the account page, while Home also shows none. Tests in Task 3 (and Task 2's route check).
3. **Markup in titles** (an Event, task or Organization named with `<b>` or `"`): escaped on both pages. Tests in Task 3 (an Event title with `&` and `<i>`).
4. **More than 6 tasks due:** six rows and "All my tasks (n due)" on both pages. Tests in Task 3.
5. **No double reads:** the route reads `cic_dash_queue()` and `cic_dash_advising()` once each and makes no network call. Checked by review in Task 2.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/admin-menu.php | Modify | Home's data functions and drawing |
| dev/checks.php | Modify | source checks for the split and the route |
| careers-industry-core/inc/accounts/dashboard.php | Modify | route keys `attention`, `coming`, `tasks` |
| careers-industry/assets/js/account.js | Modify | Overview redraw |
| careers-industry/assets/css/account.css | Modify | `.ac-stat.is-due` |
| tests/e2e/specs/60-account-overview.spec.js | Create | the Overview against Home |
| .claude/project.md | Modify | Accounts feature's specs list adds 60-account-overview |

## Parallel groups

None: tasks run in order.

---

### Task 1: Split Home's sections into data and drawing

**Model:** strongest, because Home's HTML must not change by a byte.

**Files:**
- Modify: careers-industry-core/inc/admin-menu.php
- Test: dev/checks.php

**Interfaces:**
- Consumes: `cic_dash_queue()`, `cic_dash_advising()` (careers-industry-core/inc/accounts/dashboard.php), `cic_inq_new_count()`, `cic_rev_dash()`, `cic_expo_dash()`, `cic_task_list()`, `cic_task_due_line()`, `cic_dash_card()`.
- Produces: `cic_home_attention_cards( ?array $queue = null, ?array $adv = null ): array`, `cic_home_coming_rows( $max = 8, ?array $adv = null )` with `day`/`time`, `cic_home_task_rows( $max = 6 ): array`, shapes as in Global Constraints.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, next to the check at line 7425, add source checks with `fn_body()`: `cic_home_attention_cards` exists and contains `'tab'`; `cic_home_attention` calls `cic_home_attention_cards(` and no longer calls `cic_dash_queue(`; `cic_home_tasks` calls `cic_home_task_rows(`; `cic_home_task_rows` contains `#task-`; `cic_home_coming` uses `$r['day']`. Move the existing 7425 assertion's `fn_body(…, 'cic_home_attention')` to `'cic_home_attention_cards'` (Ruling 3).
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail (functions missing).
- [ ] **Step 3: Implement.** Move each value Home builds into the data functions, unchanged; Home's three functions keep their names and print from the data (pill class: overdue `is-bad`, today `is-warn`, later `is-info`; Home's task rows stay plain text, no link). `cic_home_coming()` prints `$r['day']` and `$r['time']` where it now calls `wp_date()`. Keep `cic_dash_card()` and the `phpcs:ignore` comments. Docblocks on each new function saying what it returns.
- [ ] **Step 4: Run** `php -l careers-industry-core/inc/admin-menu.php`, `vendor/bin/phpcs careers-industry-core/inc/admin-menu.php`, `php dev/checks.php`, then `npx playwright test --config tests/e2e/playwright.config.js 51-home 07-admin-look` (start the site with `npm run e2e:start` if needed). Expected: pass, with no change to `51-home`.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `refactor(home): split Needs attention, Coming up and My tasks into data and drawing`.

### Task 2: The route sends Home's lists

**Model:** mid-tier, because it adds three keys following the callback's own pattern.

**Files:**
- Modify: careers-industry-core/inc/accounts/dashboard.php
- Test: dev/checks.php

**Interfaces:**
- Consumes: Task 1's three data functions; `cic_rel_can()` (careers-industry-core/inc/relationships/core.php:18).
- Produces: `GET ci/v1/me/admin` keys `attention`, `coming` (`{ rows, all }`), `tasks` (`{ rows, due, all }` or `null`).

- [ ] **Step 1: Failing check.** `dev/checks.php` source check on the `/me/admin` callback (find it by `fn_body`-style search of `dashboard.php` text, as other route checks there do): it contains `cic_home_attention_cards( $queue, $advising )`, `cic_home_coming_rows( 8, $advising )` and `cic_rel_can() ? cic_home_task_rows() : null`, and reads `cic_dash_advising()` once.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: fails.
- [ ] **Step 3: Implement.** Read `$advising = cic_dash_advising()` once in the callback and pass it to both `advising` and the new keys. `cic_home_*` live in `admin-menu.php`; it is loaded on every request, REST included (checked: careers-industry-core/careers-industry-core.php:47, unconditional `require_once`).
- [ ] **Step 4: Run** `php -l`, `vendor/bin/phpcs careers-industry-core/inc/accounts/dashboard.php`, `php dev/checks.php`. Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(accounts): the admin dashboard route sends Home's Needs attention, Coming up and My tasks`.

### Task 3: Overview draws Home's lists, with end-to-end coverage

**Model:** strongest, because it fixes wording, accessibility and the spec that proves the pages agree.

**Files:**
- Modify: careers-industry/assets/js/account.js, careers-industry/assets/css/account.css, .claude/project.md (Accounts row's Specs: add `60-account-overview`)
- Create/Test: tests/e2e/specs/60-account-overview.spec.js

**Interfaces:**
- Consumes: Task 2's route keys; `stat()`, `sec()`, `empty()`, `esc()`, `ARR`, `ago()` in account.js.
- Produces: the Overview markup in Global Constraints (`#ac-attn`, `#ac-coming`, `#ac-tasks`, `.ac-stat.is-due`).

- [ ] **Step 1: Failing check.** Write `60-account-overview.spec.js` (serial, like `51-home`; helpers `login`, `day`, `uniq`, `ourPhpErrors`, `R = '/wp-json/ci-e2e/v1/'` fixtures `event`, `relp-mark`, `relp-force-delete`, `task-make`, `task-reset`; `givePermission()` as in `51-home`; `afterAll` runs `task-reset`). Tests:
  1. Without Manage relationships (`task-reset` first): read each Home `.cic-card`'s label and `.n`; on `/account/` (wait for the `me/admin` response) `#ac-attn` has the same labels in the same order with the same numbers; To review's href ends `#review`, Advising Requests' and New Inquiries' `#advising`; a tile with n > 0 has class `is-due`, with 0 not; the section has a heading named "Needs attention"; no "My tasks" heading; the route (fetched in the page with its nonce) returns `tasks: null`; the old "This week" heading and "Event sign-ups" tile are gone.
  2. Coming up: make a Published Event `Account soon <uniq> & <i>co</i>` tomorrow 07:00 (and mark it); the account page's `#ac-coming` rows' titles equal Home's Coming up titles in the same order; the Event's row link has the Event's name as text (markup shown as text) and href `post.php?post={id}&action=edit`; its meta shows `7:00 am`; "All events" links `page=cic-events`. Delete the Event in `finally`.
  3. My tasks with Manage relationships: make 8 tasks `E2E Task Account …` (one overdue, one today, six in 1–5 days) and one in 30 days; `#ac-tasks` shows 6 rows whose titles equal Home's My tasks rows in order; the overdue row's pill has class `pending` and text starting "Overdue since", today's `confirmed` "Due today", a later one `closed`; each title links to `page=cic-orgs&tab=tasks#task-{id}` (id from `task-make`); "All my tasks (8 due)" is shown on both pages; following the overdue task's link opens Partners › Tasks with that task's row (`#task-{id}`) present. Then axe (as in `51-home`'s last test) on `/account/` Overview in light and dark: no WCAG 2 AA violations.
  4. `ourPhpErrors` is empty at the end of each test.
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 60-account-overview`. Expected: fails (no `#ac-attn`).
- [ ] **Step 3: Implement.** Redraw the overview branch of `adminTab()` per the rules; leave the other tabs and Overview's unchanged sections as they are. Add `.ac-stat.is-due` beside the `.ac-stat` rules. Add `60-account-overview` to the Accounts row in `.claude/project.md`. Leave `tests/e2e/shard.sh` as is (shard 6 picks up a new spec).
- [ ] **Step 4: Run** `node --check careers-industry/assets/js/account.js`, `bash tools/build-assets.sh`, then `npx playwright test --config tests/e2e/playwright.config.js 60-account-overview 51-home 04-accounts 29-expo-day 07-accessibility`. Expected: pass.
- [ ] **Step 5: Docs.** none outside the living docs (close-out task).
- [ ] **Step 6: Commit** `feat(account): Overview shows Home's Needs attention, Coming up and My tasks`.

### Task 4: Docs close-out and the full suite

Call the Skill tool with `living-docs` once, and again at most 3 times, committing the files each run hands back before the next. It covers AGENTS.md's four steps: entries, facts and stamps for `cic_home_attention_cards`, `cic_home_task_rows`, the changed `cic_home_*`, the route and `adminTab()`; the sweep of `docs/site/src/content/docs/`, `glossary.json`, `docs/*.md`, `docs/developing/`, READMEs and CONTEXT.md for "This week", the four Overview totals and Home's split; `npm run agents`. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. Then the full suite (`npm run e2e:stop && npm run e2e:start && npm run e2e`) once, since this phase opens no pull request and CI won't run it until phase 2.
