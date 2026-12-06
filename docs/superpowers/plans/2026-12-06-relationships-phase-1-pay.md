# Relationships phase 1: Pay on submitted jobs. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A partner can't submit a job through the site without its pay (a minimum and maximum, or one figure), its period (hourly or yearly) and a short benefits description; the new fields show wherever jobs show pay and travel in the job feed, while jobs submitted before keep showing their free-text pay.

**Architecture:** Two pure functions in `careers-industry-core/inc/accounts/submissions.php` decide everything: `cic_pay_fields()` cleans and checks the four values (used by the submission route and by staff's edits in review) and `cic_pay_text()` turns them into the one line of pay jobs already show (`$24–28/hr`). New jobs store four meta keys; `cic_job_data()` gives `pay` from them, or from the old `cic_pay` when a job has none. The feed keeps its `pay` string, so the job board, cards and drawer need no other source, and adds the structured fields beside it.

**Tech Stack:** PHP (plugin `careers-industry-core`), plain JavaScript (`careers-industry/assets/js/account.js`, `site.js`), `dev/checks.php` with `dev/wp_shim.php`, Playwright in Docker (`tests/e2e`), the Learn docs site (`docs/site`).

**Spec:** [`docs/superpowers/specs/2026-12-06-relationships-design.md`](../specs/2026-12-06-relationships-design.md), phase 1 and "Other" (first bullet). Progress log: [`2026-12-06-relationships-progress.md`](../specs/2026-12-06-relationships-progress.md).

## Global Constraints

Copied verbatim from the brief:

- **Staff-only means staff-only.** Contacts, touchpoints, notes, Relationship, staff tasks, plans, knowledge pages and the saved jobs report are never on a public page, in a feed, in the public REST routes, in search or in an email to anyone but the assigned staff member. Tests check each, not just the screens.
- **Nothing public changes by accident.** Listed, In the Strip, the Employers and Community pages, Expo pages and the job feed look exactly as before for every existing Organization.
- **The person owns their own profile.** Once a Contact is connected to an account, staff can't edit the person's profile fields, and nothing staff-only is shown to them, including in their privacy export of their account (staff notes are the School's record; check `privacy.php`'s existing policy and follow it, flagging any conflict in the pull request).
- **No current students as Contacts**, and no student named in a touchpoint, task or note created by the site itself.
- **Nothing deletes on its own.** Imports, connecting, template updates and repeats never delete a record; deleting stays a deliberate staff action, logged.
- **Follow the repo.** `AGENTS.md`, `CONTEXT.md`'s words, the WordPress coding and security standards (escaped output, sanitized input, nonces on forms), and documentation in the same pull request. No Claude API calls and no new external services.
- **When the code and this brief disagree,** the code is the truth: don't bend the code to the brief. Make a ruling, record it in the ledger and the progress log, and flag it in the pull request for Joey.

This phase's own constraints:

- **Names fixed by this plan.**
  - Post meta on `ci_job_sub`: `cic_pay_min`, `cic_pay_max` (numbers stored as strings, e.g. `"24"`, `"24.5"`, `"60000"`; `cic_pay_max` is `""` for one figure), `cic_pay_period` (`hour` or `year`), `cic_benefits` (plain text, at most 200 characters). The old `cic_pay` stays as it is and is never written for a new job.
  - REST parameters on `POST /ci/v1/me/jobs` and keys in `cic_job_data()`: `payMin`, `payMax`, `payPeriod`, `benefits` (camel case, as `applyBy`).
  - Job feed (`GET /ci/v1/jobs`, partner jobs only): `pay` (string, as before), plus `pay_min` (number or `null`), `pay_max` (number or `null`), `pay_period` (`hour`, `year` or `""`), `benefits` (string).
  - Form field ids in `account.js`: `jb-payMin`, `jb-payMax`, `jb-payPeriod`, `jb-benefits`. Review queue inputs in `admin.php`: `e_pay_min`, `e_pay_max`, `e_pay_period`, `e_benefits`.
- **Wording fixed by this plan.**
  - Form labels: "Pay from" (hint "A number: $24 or $60,000"), "Pay to" (hint "Leave blank for one figure"), "Paid" (a select: "Hourly", "Yearly"; first option empty, "Choose…"), "Benefits" (hint "A short line, e.g. Health insurance, paid time off. Write “None” if there are none.").
  - Errors (keyed by the REST parameter): `payMin` missing: "Add the pay (one figure, or the lowest of a range)."; `payMin` or `payMax` not a number above 0 and at most 10,000,000: "Write the pay as a number, like 24 or 60000."; `payMax` below `payMin`: "Make this at least the lowest pay, or leave it blank."; `payPeriod` missing or not `hour`/`year`: "Choose hourly or yearly."; `benefits` missing: "Describe the benefits, or write “None”."
  - Pay line (`cic_pay_text()`): `$` + the figure, en dash (`–`) between minimum and maximum, then `/hr` or `/yr`; thousands with commas; cents only when not whole (`$24.50`). Examples: `$24–28/hr`, `$25/hr`, `$60,000–75,000/yr`, `$24.50/hr`. A maximum equal to the minimum shows one figure.
  - The drawer's new row is labelled `BENEFITS`, after `PAY`.
- Read a job's fields only through `cic_job_data()`; never read `cic_pay` directly outside it.
- Run before every commit: `php dev/checks.php` (summary line, exit 0), `vendor/bin/phpcs`, `node tools/site-text.js --check`. After changing a script run `npm run build` before end-to-end tests.
- Every task updates the docs for exactly what it changed (AGENTS.md "Every code change updates the docs", steps 1–2 for its own functions): page entries and walkthrough steps under `docs/site/src/content/docs/codebase/`, facts in `docs/site/src/data/facts/`, then `node scripts/stamp.mjs <page.mdx>` from `docs/site/` for each page touched. The task reviewer checks this.
- Do not change `VERSION`. Commit messages follow the repository's style (`feat(jobs): …`).

## Rulings (to go in the progress log)

1. **Benefits are required**, like pay and period, since the brief lists them in what pay is; a partner with none writes "None".
2. **Partner jobs keep a `pay` string in the feed and in `cic_job_data()`,** made by `cic_pay_text()` from the new fields, so the cards, drawer and anything reading the Design Job Board shape show it unchanged; the structured fields are added beside it. The external feed's jobs are untouched.
3. **Jobs from before keep their free text.** `cic_job_data()` uses `cic_pay` only when a job has no `cic_pay_min`. Their feed entries carry `pay_min`/`pay_max` `null`, `pay_period` and `benefits` `""`.
4. **Staff in review** see the four new inputs. For a job with structured pay, pay and period stay required (staff can change them, not remove them); for a job from before with no structured pay, staff may leave all four blank (the old free-text `e_pay` input still shows for it) or fill them in, and then the same checks apply. A failed check refuses the approval with the field's message.
5. **Numbers**: `$`, commas and spaces are ignored; up to two decimals; above 0 and at most 10,000,000. No currency other than dollars.
6. **The privacy export** lists the new keys as it lists every `cic_*` string on a person's job (`Pay min`, `Pay max`, `Pay period`, `Benefits`), following its existing policy; no change to `privacy.php`.
7. **No email changes:** no job email showed pay before.

## Review Focus

1. **Pay typed the way people type it** (`$24`, `60,000`, ` 24.50 `, `24.5`, `24-28` in one box, `0`, `-5`, `abc`). Expect: the first four accepted and stored clean; the rest refused with the number message on that field. Tests in Task 1.
2. **A maximum below the minimum, or equal to it.** Expect: below is refused on `payMax`; equal is stored and shown as one figure. Tests in Task 1.
3. **A job from before the change** (only `cic_pay`, or nothing) in the feed, the drawer and the review queue. Expect: its old pay shows as before, nothing says "undefined" or `$0`, and staff can approve it without adding pay. Tests in Tasks 2 and 3.
4. **Staff clearing a submitted job's pay in review.** Expect: approval refused with "Add the pay (one figure, or the lowest of a range)."; nothing saved. Test in Task 3.
5. **Markup in benefits** (`<b>Health</b> & dental`). Expect: stored as text without tags, shown escaped in the drawer and the queue. Tests in Tasks 1 and 4.

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/accounts/submissions.php` | Modify | `cic_pay_fields()`, `cic_pay_text()`; `cic_job_fields()`, the `me/jobs` route's saving, `cic_job_data()`, `cic_jobsub_public()`, `cic_sub_decide()`. |
| `careers-industry-core/inc/accounts/admin.php` | Modify | `cic_queue_jobs()` inputs; `cic_accounts_actions()` passes them. |
| `careers-industry/assets/js/account.js` | Modify | `jobsTab()` fields; the `ax-job` submit's checks and body. |
| `careers-industry/assets/js/site.js` | Modify | `normalize()` carries `benefits`; `openDrawer()` shows it. |
| `dev/checks.php` | Modify | Runs the pure functions; source checks. |
| `tests/e2e/specs/40-job-pay.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php` | Create / Modify | End to end. |
| Docs (`docs/site/...`, `docs/agents/`, `docs/developing.md`, `careers-industry-core/README.md`) | Modify | As each task and the close-out say. |

---

### Task 1: The pay rules (pure)

**Files:**
- Modify: `careers-industry-core/inc/accounts/submissions.php` (new functions near `cic_job_fields()`)
- Test: `dev/checks.php` (a new block near the existing submissions checks, ~:2509)
- Docs: `docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`, `docs/site/src/data/facts/careers-industry-core/inc/accounts/submissions.php.json`

**Interfaces:**
- Produces:
  - `cic_pay_fields( array $in, bool $required ): array` returning `[ $f, $e ]`. `$in` has keys `payMin`, `payMax`, `payPeriod`, `benefits` (any may be missing; values are raw strings). `$f` has the same four keys: `payMin`/`payMax` as normalized number strings (`"24"`, `"24.5"`, `"60000"`; `payMax` `""` when blank or equal to `payMin`), `payPeriod` `hour`|`year`|`""`, `benefits` text via `sanitize_text_field` cut to 200 characters with `mb_substr`. `$e` maps a key to the exact message in Global Constraints. When `$required` is false and all four are blank, returns all-blank `$f` and no errors; when false but any is non-blank, it checks as if true. Uses only `sanitize_text_field`, `mb_substr` and PHP built-ins (it must run under `dev/wp_shim.php`).
  - `cic_pay_text( string $min, string $max, string $period ): string`. The pay line per Global Constraints; `''` when `$min` is `''` or `$period` is not `hour`/`year`.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`: `lift()` both functions from `$core/accounts/submissions.php` and assert, at least:
  - `cic_pay_fields( [ 'payMin' => '$24', 'payMax' => '28', 'payPeriod' => 'hour', 'benefits' => 'Health' ], true )` → `[ [ 'payMin' => '24', 'payMax' => '28', 'payPeriod' => 'hour', 'benefits' => 'Health' ], [] ]`
  - `' 60,000 '` → `'60000'`; `'24.50'` → `'24.5'`; `'24.555'` → error on `payMin` (more than two decimals)
  - `'0'`, `'-5'`, `'abc'`, `'24-28'`, `'10000001'` on `payMin` → `$e['payMin'] === 'Write the pay as a number, like 24 or 60000.'`
  - all blank, `$required` true → `$e` has exactly `payMin`, `payPeriod`, `benefits` with their messages
  - `payMax` `'20'` with `payMin` `'24'` → `$e['payMax'] === 'Make this at least the lowest pay, or leave it blank.'`; `payMax` `'24'` with `payMin` `'24'` → `$f['payMax'] === ''`
  - `payPeriod` `'week'` → `$e['payPeriod'] === 'Choose hourly or yearly.'`
  - benefits `'<b>Health</b> & dental'` → `'Health & dental'`; 250 characters → 200
  - all blank, `$required` false → no errors; only `benefits` given, `$required` false → errors for `payMin` and `payPeriod`
  - `cic_pay_text( '24', '28', 'hour' ) === '$24–28/hr'`, `( '25', '', 'hour' ) === '$25/hr'`, `( '60000', '75000', 'year' ) === '$60,000–75,000/yr'`, `( '24.5', '', 'hour' ) === '$24.50/hr'`, `( '', '', 'hour' ) === ''`, `( '24', '', '' ) === ''`

- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail (function not found by `lift`), exit 1.
- [ ] **Step 3: Implement** both functions in `submissions.php`. Number parsing: strip `$`, `,` and spaces, then require `^\d+(\.\d{1,2})?$`, then `> 0` and `<= 10000000`; normalize by trimming trailing zeros and a trailing dot. `cic_pay_text()` formats with `number_format( $n, $n == floor( $n ) ? 0 : 2 )`.
- [ ] **Step 4: Run** `php dev/checks.php` and `vendor/bin/phpcs careers-industry-core/inc/accounts/submissions.php`. Expected: all checks pass, no PHPCS errors.
- [ ] **Step 5: Docs.** Add entries for `cic_pay_fields` and `cic_pay_text` to `submissions.mdx` and their facts; `cd docs/site && npm run index && npm run coverage` shows nothing missing for them; `node scripts/stamp.mjs src/content/docs/codebase/careers-industry-core/inc/accounts/submissions.mdx`.
- [ ] **Step 6: Commit** `feat(jobs): pay rules for submitted jobs`.

### Task 2: Pay required on the submission route, stored, read and in the feed

**Files:**
- Modify: `careers-industry-core/inc/accounts/submissions.php`: `cic_job_fields()`, the `POST /me/jobs` callback (the meta loop ~:382), `cic_job_data()`, `cic_jobsub_public()`
- Test: `dev/checks.php`; create `tests/e2e/specs/40-job-pay.spec.js`; `tests/e2e/mu-plugins/ci-e2e.php` (helper routes)
- Docs: `submissions.mdx` entries for these four, `jobs.mdx` (the feed's fields), facts; `docs/agents` is regenerated only in Task 5

**Interfaces:**
- Consumes: `cic_pay_fields()`, `cic_pay_text()` (Task 1).
- Produces:
  - `cic_job_fields()` calls `cic_pay_fields( [ four params from $q ], true )`, merges its `$f` into its own `$f` (replacing the old `pay` key, which it no longer reads) and its `$e` into its errors. The route's existing response is unchanged: `cic_bad( 'Check the highlighted fields.', $e )`, so the 400's `data.fields` names each missing field.
  - The route stores `cic_pay_min`, `cic_pay_max`, `cic_pay_period`, `cic_benefits` from `payMin`, `payMax`, `payPeriod`, `benefits` (map camel keys to meta keys explicitly; do not write `cic_pay`).
  - `cic_job_data()` adds `payMin`, `payMax`, `payPeriod`, `benefits` (strings, `''` when absent), and `pay` becomes `cic_pay_text( payMin, payMax, payPeriod )` when `payMin` is not `''`, else the stored `cic_pay`.
  - `cic_jobsub_public()` adds `pay_min` (`(float)` or `null` when `''`; use `0 + $s` so whole numbers stay integers in JSON), `pay_max` (same), `pay_period`, `benefits`; `pay` comes from `cic_job_data()`.
  - Test routes in `ci-e2e.php` (follow the file's existing pattern and permission for helper routes): `job-pay-old` creates a live `ci_job_sub` for employer2's Organization with only the old fields and `cic_pay` = `$18/hr` and returns its id; `job-pay-reset` deletes the `ci_job_sub` posts this spec made (mark them with meta `cic_e2e_job_pay`) and clears the transient `cic_jobsub_public`.

- [ ] **Step 1: Failing checks.** `dev/checks.php`: `fn_body` of `cic_job_fields` contains `cic_pay_fields(` and `, true )`; `fn_body` of `cic_job_data` contains `cic_pay_text(`; `submissions.php` source no longer contains `'pay' ] as $k` in `cic_job_fields`. Spec `40-job-pay.spec.js` (signed in as employer2, using the REST nonce the way other specs call `ci/v1/me/*`):
  - `POST me/jobs` with the required non-pay fields and no pay → 400, `data.fields` has `payMin`, `payPeriod`, `benefits` with the exact messages.
  - with `payMin: '24', payPeriod: 'week', benefits: 'Health'` → 400, only `payPeriod` in `data.fields`.
  - with `payMin: '$24', payMax: '28', payPeriod: 'hour', benefits: '<b>Health</b> & dental'` → 200.
  - approve it (as an administrator through the queue form, or an existing helper if one approves submissions), then `GET /wp-json/ci/v1/jobs` has an entry with `source: 'partner'`, `pay: '$24–28/hr'`, `pay_min: 24`, `pay_max: 28`, `pay_period: 'hour'`, `benefits: 'Health & dental'`.
  - `job-pay-old`'s job is in the feed with `pay: '$18/hr'`, `pay_min: null`, `pay_max: null`, `pay_period: ''`, `benefits: ''`.
  - an external feed job (fixture) keeps exactly its fixture keys (no `pay_min` added).
  - `afterAll` calls `job-pay-reset`.
- [ ] **Step 2: Run** `php dev/checks.php` (new checks fail) and `npm run build && npx playwright test --config tests/e2e/playwright.config.js 40-job-pay` (fails). The stack is already up at http://localhost:8888; if not, `npm run e2e:start`.
- [ ] **Step 3: Implement** as in Interfaces.
- [ ] **Step 4: Run** both again plus PHPCS; expected all pass.
- [ ] **Step 5: Docs** for the four functions changed and the feed's fields (`jobs.mdx` entry for the `/jobs` route mentions the partner fields); facts; stamp each page.
- [ ] **Step 6: Commit** `feat(jobs): pay, period and benefits required on submitted jobs, and in the job feed`.

### Task 3: Staff edit pay in review

**Files:**
- Modify: `careers-industry-core/inc/accounts/admin.php`: `cic_queue_jobs()` (~:502-515), `cic_accounts_actions()` sub_approve/sub_decline branch (~:286-294); `careers-industry-core/inc/accounts/submissions.php`: `cic_sub_decide()` (~:614-667)
- Test: `dev/checks.php`; `tests/e2e/specs/40-job-pay.spec.js`
- Docs: `review-queue.mdx`, `actions.mdx`, `submissions.mdx` (`cic_sub_decide`), facts

**Interfaces:**
- Consumes: `cic_pay_fields()`, `cic_job_data()`'s new keys (Tasks 1–2).
- Produces:
  - `cic_queue_jobs()`: where `e_pay` was, inputs `e_pay_min` (placeholder "Pay from", `aria-label` "Pay from"), `e_pay_max` ("Pay to"), a `select` `e_pay_period` (options `''` "Paid…", `hour` "Hourly", `year` "Yearly", selected from `payPeriod`), and `e_benefits` ("Benefits"), all values `esc_attr`'d from `cic_job_data()`. The old `e_pay` input shows only when the job's `payMin` is `''` and its stored `cic_pay` is not empty (value from `pay`), labelled "Pay (as submitted)".
  - `cic_accounts_actions()` reads the four new inputs (unslashed, raw strings) into `$edits` under the keys `payMin`, `payMax`, `payPeriod`, `benefits`, keeping `pay` from `e_pay` when sent.
  - `cic_sub_decide()`, for a job being **approved**, when any of the four keys is in `$edits`: runs `cic_pay_fields( $those, '' !== the job's stored cic_pay_min )`; on errors returns `new WP_Error( 'cic_invalid', <the first error's message> )` before changing anything (status, reply or any meta); otherwise writes the four meta keys (an all-blank result on a job from before writes nothing). On **decline**, pay edits are ignored (nothing checked, nothing written). It keeps saving `pay` into `cic_pay` when sent.

- [ ] **Step 1: Failing checks.** `dev/checks.php`: `fn_body` of `cic_sub_decide` contains `cic_pay_fields(` and returns its error before `cic_status` is written (`before()`); `fn_body` of `cic_queue_jobs` contains `e_pay_min`, `e_pay_period`, `e_benefits` and `esc_attr`. Spec additions:
  - a pending job submitted with pay shows the four inputs filled in the queue (Accounts › review screen, as the existing admin specs open it); clearing "Pay from" and pressing "Approve and post" shows "Add the pay (one figure, or the lowest of a range)." and the job is still pending.
  - changing "Pay to" to 30 and approving puts `pay: '$24–30/hr'` in the feed.
  - a pending job from before (helper `job-pay-old` with an `status` argument `pending`) shows "Pay (as submitted)" with `$18/hr`, and approves with the pay inputs left blank.
- [ ] **Step 2: Run** checks and the spec; new ones fail.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** checks, PHPCS and `40-job-pay`; all pass.
- [ ] **Step 5: Docs** and stamp.
- [ ] **Step 6: Commit** `feat(jobs): staff edit pay, period and benefits in review`.

### Task 4: The form and the job drawer

**Files:**
- Modify: `careers-industry/assets/js/account.js`: `jobsTab()` (~:1224-1245) and the `ax-job` submit (~:1466-1473); `careers-industry/assets/js/site.js`: `normalize()` (~:125), `openDrawer()` (~:1592)
- Test: `tests/e2e/specs/40-job-pay.spec.js`; `dev/checks.php` only if a source check is the repo's way for these scripts (look for existing `account.js` checks)
- Docs: `partner-tabs.mdx`, `partner-actions.mdx`, `jobs-feed-and-accounts.mdx`, `clicks-forms-and-dialogs.mdx`, facts for `account.js` and `site.js`; `node tools/site-text.js --check` (run `node tools/site-text.js` to update the wording list if the check asks for it)

**Interfaces:**
- Consumes: the REST parameters and errors (Task 2), the feed's `benefits` (Task 2).
- Produces:
  - `jobsTab()`: replaces the optional `jb-pay` field with `jb-payMin` (`req:1`, `inputmode="decimal"`), `jb-payMax`, a select `jb-payPeriod` (`req:1`; options `''` "Choose…", `hour` "Hourly", `year` "Yearly", built like the program select), and `jb-benefits` (`req:1`), with the labels and hints in Global Constraints, placed where `jb-pay` was.
  - The submit sends `payMin`, `payMax`, `payPeriod`, `benefits` instead of `pay`. Its client check adds the missing-field messages for `jb-payMin`, `jb-payPeriod`, `jb-benefits` (the same wording as the server's, not "Required."); the server's `fields` keep mapping onto `jb-<key>` as now.
  - `normalize()` adds `benefits: p.benefits || ''`. `openDrawer()` adds `['BENEFITS', j.benefits]` right after `['PAY', j.pay]` (empty rows are already hidden; values go through the drawer's existing escaping).
- [ ] **Step 1: Failing spec additions** (employer2 in the account's Jobs tab, as other account specs open tabs): pressing "Post a job" (the `job-new` action) and submitting with every non-pay field filled shows the three pay messages under their fields and sends no request; filling "Pay from" `abc` and the rest gets the server's number message under "Pay from"; a valid submit shows "Sent for review."; on `/jobs/`, after approval, the partner job's card shows `$24–28/hr` and its drawer shows `BENEFITS` with `Health & dental` as text (no `<b>` element).
- [ ] **Step 2: Run** `npm run build && npx playwright test --config tests/e2e/playwright.config.js 40-job-pay`; the new tests fail.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** the spec, `php dev/checks.php`, `node tools/site-text.js --check`; all pass. Also run `01-public 19-features` (they read the feed).
- [ ] **Step 5: Docs** and stamp.
- [ ] **Step 6: Commit** `feat(jobs): pay fields on the job form and benefits in the job drawer`.

### Task 5: Documentation close-out

**Files:** anything the sweep finds; `docs/agents/` (generated); `docs/developing.md`, `careers-industry-core/README.md` if they describe job submission or the feed.

- [ ] **Step 1:** `cd docs/site && npm run index && npm run coverage`; fix every missing, orphan or stale entry, Learn walkthrough and note it lists, stamping each (`node scripts/stamp.mjs <page.mdx>`, `npm run stamp-notes -- <id>`), until it lists nothing.
- [ ] **Step 2: Prose sweep** (AGENTS.md step 3): grep `docs/site/src/content/docs/`, `docs/site/src/data/glossary.json`, `docs/*.md`, the READMEs and `CONTEXT.md` for `cic_pay`, `jb-pay`, `e_pay`, `cic_job_fields`, `cic_job_data`, `cic_jobsub_public`, `cic_sub_decide`, `cic_queue_jobs`, "pay" near "job", and "Optional, but students look for it"; make every sentence describe the new code (pay is required, the four fields, the feed's new keys). Check the Learn lessons `learn/03-php-basics/04-safe-input-and-output.mdx` and `learn/05-features/07-partners.mdx` and `checking-and-shipping/tests/e2e/specs/` (add a page for `40-job-pay.spec.js` if specs have pages). Add `40-job-pay` to the shard comment only if needed (it falls to shard 4 automatically).
- [ ] **Step 3:** `npm run agents`, commit `docs/agents/`; then `npm run check` passes.
- [ ] **Step 4:** `php dev/checks.php`, `vendor/bin/phpcs`, `node tools/site-text.js --check`, `python3 tools/patterns.py --check`; then the full end-to-end suite: `npm run build && npx playwright test --config tests/e2e/playwright.config.js` (or shard by shard with `$(bash tests/e2e/shard.sh N)`); all pass, or failures shown to be unrelated by running them on `origin/main`.
- [ ] **Step 5: Commit** `docs: pay on submitted jobs`.
