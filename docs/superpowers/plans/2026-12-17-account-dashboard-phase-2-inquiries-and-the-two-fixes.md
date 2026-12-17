# Account dashboard phase 2: Inquiries and the two fixes

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** On an Administrator's account page, the Advising & inquiries tab lists New inquiries first, oldest first, each with a New pill, under "{n} not answered yet…" with the same number as Home's New Inquiries; new partner accounts in the To review queue read "Employer Partner" and "Community Partner"; an Event whose sign-ups were all cancelled isn't on the Event sign-ups tab.

**Architecture:**
- `careers-industry-core/inc/accounts/dashboard.php`: `cic_dash_inquiries()` returns the New count (`cic_inq_new_count()`, Home's function) and Decision 11's list; `cic_dash_role_label()` capitalizes Partner; `cic_dash_events()` counts only confirmed and waiting sign-ups in its query; a new `cic_dash_decode()` replaces the route's two ways of decoding titles (phase 1's parked item).
- `careers-industry/assets/js/account.js`: `inqRow()` adds the New pill; the `t === 'advising'` branch of `adminTab()` writes the new intro.
- `tests/e2e/mu-plugins/ci-e2e.php`: endpoints `inq-make` and `inq-reset` for test inquiries with a status and an age.
- `tests/e2e/specs/61-account-tabs.spec.js`: new spec for the three changes.

**Tech stack:** PHP 8.0–8.3 / WordPress, plain JavaScript, Playwright end-to-end, `dev/checks.php`.

**Test seams:** the REST route `GET /wp-json/ci/v1/me/admin`, the account page's rendered tabs (new spec `61-account-tabs`), WordPress Home's New Inquiries card (read, not changed), and `dev/checks.php` pure checks (`cic_dash_role_label()` is pure and can be called directly; the others by `fn_body()` source checks).

**Safe because:** the three functions are read only by the route, and the route only by `account.js`; nothing stores their output. Callers searched up to: `grep -rn "cic_dash_inquiries\|cic_dash_events\|cic_dash_role_label\|inquiries\.month\|inquiries\.recent" careers-industry careers-industry-core dev tests` (callers: the route in `dashboard.php`, `cic_dash_queue()` for the label, `account.js` lines 466–467, `dev/checks.php:3064`'s source check of `cic_dash_events`).

**Spec:** docs/superpowers/specs/2026-12-17-account-dashboard-design.md, phase 2, and Global constraints. Progress log: docs/superpowers/specs/2026-12-17-account-dashboard-progress.md (read phase 1's "For the next phase").

## Global Constraints

Copied word for word from the brief:

1. Every new or changed string a visitor reads follows `docs/voice.md`; strings shared with Home keep Home's wording.
2. WordPress Home's HTML, wording and links stay as they are; `51-home` passes without changes to its assertions.
3. `GET ci/v1/me/admin` stays Administrators only (`manage_options`), makes no network calls, and sends Staff tasks only to people with Manage relationships.
4. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").
5. WCAG 2.2 AA: every new section has a heading; tiles and rows are links with names that say where they go.

This phase's own constraints:

- **Names fixed by this plan.**
  - PHP (in `careers-industry-core/inc/accounts/dashboard.php`): `cic_dash_decode( $s ): string` (`html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' )`), used for Coming up's titles, My tasks' titles and about (inside `cic_dash_task_rows_decoded()`, which keeps its name), and inquiry titles. `cic_dash_inquiries()`, `cic_dash_events()`, `cic_dash_role_label()` keep their names and signatures.
  - Route key `inquiries` keeps its name; inside it `month` goes and `new` comes.
  - JS: `inqRow( q )` keeps its name.
  - e2e endpoints (in `tests/e2e/mu-plugins/ci-e2e.php`, namespace `ci-e2e/v1`, `$open` permission as the others): `POST inq-make` with JSON `{ title, status ('new'|'replied'|'closed', default 'new'), ago (days, default 0) }` → `{ id }`; `POST inq-reset` → `{ removed }`, deleting for good every `ci_inquiry` whose title starts `E2E Inquiry Account `.
  - Test file: `tests/e2e/specs/61-account-tabs.spec.js`; test data: inquiry titles `E2E Inquiry Account …`, Event titles `Account cancelled …` / `Account live …` (with `uniq()`).
  - `.claude/project.md`: the Accounts feature's specs list adds `61-account-tabs`.
- **Data shapes.**
  - `cic_dash_inquiries()` returns `[ 'recent' => list (at most 8) of [ 'title' => string (cic_dash_decode( cic_ptitle( $id ) )), 'at' => int (post time, GMT Unix), 'url' => string (get_edit_post_link( $id, 'raw' )), 'new' => bool ], 'new' => int (cic_inq_new_count()) ]`. Empty: `[ 'recent' => [], 'new' => 0 ]`.
  - `cic_dash_events()` keeps its row shape; only which Events appear changes.
  - `cic_dash_role_label()`: `'employer' => 'Employer Partner'`, `'community' => 'Community Partner'`; the others unchanged.
- **Wording.**
  - Recent inquiries intro: `{n} not answered yet. Replies go by email; these open the full message.` where `{n}` is `inquiries.new` as a number (`0 not answered yet. …` when none; the brief fixes this wording).
  - The New pill: `New`.
  - Heading `Recent <i>inquiries</i>`, the empty line `No inquiries yet.` and the row's `Open` chip unchanged; the chip gains `aria-label="Open {title}"` so its name says where it goes (Global constraint 5; the visible "Open" starts the name, WCAG 2.5.3).
  - Queue labels `Employer Partner`, `Community Partner`.
- **The rules.**
  - An inquiry is New exactly as `cic_inq_new_count()` counts it: `post_type = 'ci_inquiry'`, `post_status IN ('private','publish')`, and no `ci_inq_status` meta or meta `'new'`. Answered: the same type and statuses, with meta present and not `'new'` (Replied, Closed). Trash, drafts and other statuses are in neither (the old `'any'` query is gone).
  - The list: the New ones, oldest first (`post_date ASC, ID ASC`), at most 8; then, when fewer than 8, the answered ones newest first (`post_date DESC, ID DESC`) to fill 8. `new` is true for the first group only.
  - `cic_dash_events()`'s query adds `status IN ('confirmed','waitlist')` to `WHERE`, before `GROUP BY` and `LIMIT 12`, so an Event with only cancelled rows has no group and doesn't take one of the 12. Keep the substring `AND ( %d = 1 OR event_key <> %s ) GROUP BY event_key, event_ts ORDER BY event_ts ASC LIMIT 12` (the `dev/checks.php:3064` check reads it): put the new condition right after `event_ts >= %d`.
  - Every string from the route goes through `esc()` in `account.js`, once; titles are decoded once, in PHP.

## Rulings (to go in the progress log)

1. Ruling: "answered" means every inquiry not New by `cic_inq_new_count()`'s rule (Replied and Closed alike) — the brief says "answered" and the count is the one Home shows — cost if wrong: Closed ones would leave the list, a one-line change.
2. Ruling: the list reads only `private` and `publish` inquiries, as the count does, instead of `'any'` — so the number and the New rows can't disagree — cost if wrong: an inquiry saved as a draft or pending would leave the list (the contact form saves them `private`).
3. Ruling: the New pill uses `.ac-pill.pending` (orange) — Decision 13 makes orange "waiting on you" on this page — cost if wrong: a class name.
4. Ruling: `cic_dash_decode()` replaces the inline `array_map` and the two `html_entity_decode` calls (phase 1's parked "decode two ways") — phase 2 changes the route anyway — cost if wrong: none; output is the same.
5. Ruling: "Community Partner" is checked by `dev/checks.php` only; the end-to-end site has no community partner account to put in the queue — cost if wrong: none, the label is a pure lookup.
6. Ruling: `account.js`'s own `KIND_LABEL` ("Employer partner", "Community partner") and the Organization section's type line stay lowercase — Decision 8 names `cic_dash_role_label()` only — cost if wrong: a later copy sweep; parked.
7. Ruling: the inquiries' Open chip gets an `aria-label` — Global constraint 5 asks rows to name where they go, and the row is redrawn here — cost if wrong: none.

## Review Focus

1. **More than 8 New inquiries:** the 8 oldest New, no answered rows, and the intro's number is the true total (more than 8). Covered by review of the query in Task 1 and the spec's count comparison in Task 2.
2. **An inquiry whose `ci_inq_status` is `''` or an unknown value:** it is answered for both the count and the list (the count's SQL treats only missing or `'new'` as New), so the number and the pills agree. Task 1 (source check that the list's New condition is the count's).
3. **A title with `&`, quotes or `<b>`:** shows as typed, escaped once. Tests in Task 2 (an inquiry titled with `&` and `<b>`).
4. **An Event with one cancelled and one waiting sign-up:** stays, with 0 confirmed and 1 waiting; only cancelled: gone. Tests in Task 2 (the all-cancelled Event and a live control Event).
5. **The New count's 5-minute transient:** test inquiries are made through `wp_insert_post` and `cic_inq_set_status()`, which clear it, so Home's tile and the tab read the same fresh number. Task 2's endpoint.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/accounts/dashboard.php | Modify | inquiries data, the label fix, the events fix, `cic_dash_decode()` |
| dev/checks.php | Modify | pure and source checks for the three changes |
| careers-industry/assets/js/account.js | Modify | Recent inquiries' intro and New pill |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | `inq-make`, `inq-reset` |
| tests/e2e/specs/61-account-tabs.spec.js | Create | the three changes on the account page |
| .claude/project.md | Modify | Accounts specs add 61-account-tabs |

## Parallel groups

None: tasks run in order.

---

### Task 1: The route's inquiries, the capital P and Events with live sign-ups

**Model:** strongest, because the inquiry query must match the count's rule exactly.

**Files:**
- Modify: `careers-industry-core/inc/accounts/dashboard.php`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_inq_new_count(): int` (`careers-industry-core/inc/inquiries-admin.php:42`, the SQL to match), `cic_ptitle( $id ): string` (`careers-industry-core/inc/accounts/core.php:225`), `cic_home_coming_rows()`, `cic_home_task_rows()`.
- Produces: `cic_dash_decode( $s ): string`; `cic_dash_inquiries()` in the shape above; route `inquiries` = `cic_dash_inquiries()`.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, near the other dashboard checks (around line 3060): `cic_dash_role_label( 'employer' ) === 'Employer Partner'` and `cic_dash_role_label( 'community' ) === 'Community Partner'` (require `dashboard.php` the way neighbouring pure checks load their files, or fall back to a source check if it can't load without WordPress); `fn_body( dashboard.php, 'cic_dash_events' )` contains `status IN ('confirmed','waitlist')` before `GROUP BY`; `fn_body( dashboard.php, 'cic_dash_inquiries' )` contains `cic_inq_new_count()`, `'new'`, `ASC` and `DESC`, contains `( m.meta_value IS NULL OR m.meta_value = 'new' )` (the count's New condition, word for word), and no `'month'` and no `'any'`; the route body calls `cic_dash_decode(` and no longer `html_entity_decode(` outside `cic_dash_decode`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** As the Global Constraints' shapes and rules say. The inquiry lists are two `$wpdb->get_col( $wpdb->prepare(...) )` queries on `{$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'ci_inq_status'`, with the count's `WHERE` (checked: `careers-industry-core/inc/inquiries-admin.php:46-48`), carrying the same `phpcs:ignore` reasons the repo uses for direct queries. Update the file docblock and each function's docblock ("Recent inquiries: New ones first…", "Upcoming events with at least one confirmed or waiting sign-up…").
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l careers-industry-core/inc/accounts/dashboard.php`, `vendor/bin/phpcs -q careers-industry-core/inc/accounts/dashboard.php dev/checks.php`. Expected: pass.
- [ ] **Step 5: Docs.** None outside the living docs (close-out).
- [ ] **Step 6: Commit** `fix(accounts): the admin dashboard counts New inquiries, capitalizes Partner and skips Events with only cancelled sign-ups`.

### Task 2: Recent inquiries on the account page, and the end-to-end checks

**Model:** mid-tier, because it follows `inqRow()` and spec 60's patterns.

**Files:**
- Modify: `careers-industry/assets/js/account.js`, `tests/e2e/mu-plugins/ci-e2e.php`, `.claude/project.md`
- Create: `tests/e2e/specs/61-account-tabs.spec.js`

**Interfaces:**
- Consumes: route `inquiries` `{ recent: [ { title, at, url, new } ], new }` (Task 1); e2e endpoints `event`, `event-signups` (POST `{ id, rows: [ { login, status } ] }`), `relp-mark`, `relp-force-delete`, `pending-account` (as `tests/e2e/specs/60-account-overview.spec.js` and `34-event-sign-ups.spec.js` use them).
- Produces: `inq-make`, `inq-reset` endpoints; spec `61-account-tabs`.

- [ ] **Step 1: Failing check.** Endpoints `inq-make` (inserts a `private` `ci_inquiry` with `post_title` as given and `post_date`/`post_date_gmt` `ago` days back, then `cic_inq_set_status( $id, $status )`; for `'new'` it sets the meta to `'new'`) and `inq-reset`. Spec `61-account-tabs.spec.js`, serial, `inq-reset` in `beforeAll` and `afterAll`, signed in as admin (`login` from `../helpers`):
  1. *Recent inquiries:* make `E2E Inquiry Account oldest` (new, 400 days), `E2E Inquiry Account middle & <b>bold</b>` (new, 300 days), `E2E Inquiry Account newest` (new, 200 days), `E2E Inquiry Account answered` (replied, 0 days). Read Home's `New Inquiries` card number (`/wp-admin/admin.php?page=cic-collections`, as `51-home` finds cards). Open `/account/#advising`: the Recent inquiries section's intro starts `{that number} not answered yet. Replies go by email; these open the full message.`; its first three rows' titles are oldest, middle (with `& <b>bold</b>` shown as typed), newest, each with a `New` pill; every row with a New pill comes before every row without; when the number is under 8, the answered row is there without a pill; each row's Open link has the name `Open {title}` and opens the inquiry's edit screen.
  2. *The capital P:* `pending-account` employer5 on; `/account/#review` has a row whose detail starts `Employer Partner`; employer5 back off in a `finally`.
  3. *All cancelled:* make Event `Account cancelled {uniq}` with one `cancelled` sign-up (student) and Event `Account live {uniq}` with one `waitlist` sign-up (student2), both a few days ahead; `/account/#events` lists `Account live …` and not `Account cancelled …`; both Events removed at the end as spec 60 does (`relp-mark`, `relp-force-delete`).
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 61-account-tabs`. Expected: test 1 fails on the intro (still "in the last 30 days") — tests 2 and 3 already pass with Task 1's PHP, which is fine; say so in the report.
- [ ] **Step 3: Implement.** In `account.js`: `inqRow(q)` puts `<span class="ac-pill pending">New</span>` before the age when `q.new`, and the chip gets `aria-label="Open ' + esc(q.title) + '"`; the intro becomes `esc(String(A.inquiries.new)) + ' not answered yet. Replies go by email; these open the full message.'`. Add `61-account-tabs` to the Accounts row of `.claude/project.md`'s Features table.
- [ ] **Step 4: Run** `node --check careers-industry/assets/js/account.js`, `php -l tests/e2e/mu-plugins/ci-e2e.php`, `vendor/bin/phpcs -q tests/e2e/mu-plugins/ci-e2e.php` (if phpcs covers it), then `npx playwright test --config tests/e2e/playwright.config.js 61-account-tabs 60-account-overview 51-home 04-accounts 11-admin-workflow`. Expected: pass.
- [ ] **Step 5: Docs.** None outside the living docs (close-out).
- [ ] **Step 6: Commit** `feat(account): Recent inquiries lists New ones first with a New pill and Home's count`.

### Task 3: Docs close-out and the full suite

Call the Skill tool with `living-docs` once, and again at most 3 times, committing what each run hands back. It covers: Codebase entries and facts for `cic_dash_decode`, `cic_dash_inquiries`, `cic_dash_events`, `cic_dash_role_label`, the route, `inqRow`, `adminTab`, the new endpoints and spec `61-account-tabs`; code notes `dash-role-labels-lowercase-partner` and `dash-events-lists-all-cancelled` to `"status": "fixed"` and stamped; the prose sweep (the Administrator dashboard page's walkthrough step "the number of inquiries in the last 30 days", `docs/developing/`, CONTEXT.md); `npm run agents`. Done when its report shows `Docs check: pass`. Then the full suite (`npm run e2e` on a freshly restarted site), unless time rules it out, in which case CI's `e2e (passed)` is the full-suite check and the report says so.
