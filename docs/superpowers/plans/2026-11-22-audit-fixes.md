# Audit fixes — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development to implement this plan task-by-task.

**Goal:** Fix the findings of the 22 November 2026 audit without changing anything the audit did not name.

**Spec:** `docs/audit-2026-11-22.md`. Each finding there has an ID (S1–S27, P1–P22, Q1–Q32, T1–T29), the files and lines, the trigger and a suggested fix. A task below lists finding IDs; **the finding's text in the spec is the requirement.** Read each finding you are given in full before touching code.

**Tech stack:** WordPress 6.6+ / PHP 8.0+, custom tables through `$wpdb`, vanilla ES5-style JS, plain-PHP checks (`dev/checks.php`), Playwright end-to-end tests in Docker.

## Global Constraints

**Verify before fixing.** The audit was done by reading code. For each finding, first trace it yourself in the current code. Then one of:
- **Fixed** — it is real; fix it.
- **Not a defect** — the audit was wrong, or a documented design choice covers it. Change nothing and say why in your report, with the file and line that shows it.
- **Deferred** — a correct fix needs a decision or information you do not have. Change nothing and say exactly what is needed.
Never "fix" a finding you could not reproduce in the code by reading it.

**Smallest change that fixes the finding.** No refactoring, renaming or reformatting beyond the fix. Keep function names, REST routes, option names, meta keys and table names as they are unless the finding requires a change. Follow the patterns of the file you are in.

**PHP 8.0.** No syntax or functions newer than PHP 8.0 (no enums, readonly, `never`, first-class callable syntax, `array_is_list`, pure intersection types, `new` in initializers).

**The gates, all of which must pass before every commit** (run from the repository root):
```bash
find careers-industry careers-industry-core -name '*.php' -print0 | xargs -0 -n1 php -l | grep -v '^No syntax' ; true
```
```bash
vendor/bin/phpcs
```
```bash
php dev/checks.php
```
```bash
for f in careers-industry/assets/js/*.js careers-industry/assets/js/sections/*.js careers-industry-core/assets/*.js tools/*.js; do node --check "$f"; done
```
```bash
node tools/prune-sections.js --check && node tools/site-text.js --check && node tools/guide-capture.js --validate
```
```bash
diff careers-industry/inc/updater.php careers-industry-core/inc/updater.php
```
`vendor/` and `node_modules/` are installed (if `node tools/…` cannot find a module, run `npm ci --ignore-scripts --no-audit --no-fund` once). The first command prints nothing when all files are clean. `phpcs` prints nothing but a progress line when clean. `php dev/checks.php` ends with `All N checks passed`.

**The end-to-end suite cannot be run here** (no Docker). Do not claim it passes. Where a task asks for end-to-end tests, write them to match the suite's existing patterns exactly (read a neighbouring spec and `tests/e2e/helpers.js` first), run `node --check` on the file, and say in the report that they are unrun.

**Tests.**
- A fix to a **pure rule** (a function that takes facts and returns an answer, with no database or clock) gets checks in `dev/checks.php`, written first and seen to fail (TDD): the harness "lifts" production functions, so read how nearby checks do it.
- A fix that needs the database or HTTP gets a source check in `dev/checks.php` only if it can be made robust (slice out the function's body first; require both operands of an order comparison to be found). Do not add a check that would pass with the fix removed.
- Do not weaken, skip or delete an existing check or test to make a gate pass. If a check is wrong, say so in the report.

**Wording.** Use the glossary in `CONTEXT.md` for anything a person reads (Event, Review Session, Reviewer, Partner Organization, Member, Expo Attendee, …). Messages follow the tone of the file's existing ones. After changing any `T(`/`TD(`/`TR(` wording key or default in the theme's scripts, run `node tools/site-text.js` to rebuild `careers-industry/inc/site-text.json` and commit it.

**Schema changes.** A new index goes in the table's `CREATE TABLE` in its `schema.php` (or `accounts/core.php`), and the schema version constant or option that triggers `dbDelta` for that group is raised by one, the way earlier schema changes in that file did it. Never run `dbDelta` on every request.

**Coding standards.** `.phpcs.xml.dist` is enforced. A deliberate exception carries a `phpcs:ignore` with the reason after `--`, as elsewhere in the code. All SQL goes through `$wpdb->prepare()` except table names and int-cast ID lists.

**Do not change:** `VERSION` and the version headers (a release is the owner's decision); `docs/audit-2026-11-22.md` (Task 13 only); `.phpcs.xml.dist`; anything under `docs/adr/`.

**Docs.** When a fix changes behaviour that `docs/developing.md`, a package `README.md` or `tests/e2e/README.md` describes, change that sentence in the same commit.

**Commits.** One commit per finding or per tightly related group, message `fix(<area>): <what changed> (audit <ID>[, <ID>])`, on the current branch. Do not push. Do not amend earlier commits.

**Report.** For every finding ID in your task, one line: `ID — Fixed (commit) | Not a defect (why, file:line) | Deferred (what is needed)`. Then the gate outputs' last lines.

---

### Task 1: Accounts — sign-in, identity and access

Files: `careers-industry-core/inc/security.php`, `inc/helpers.php`, `inc/accounts/{manage,actas,external,invites,convert,submissions,rest,signups}.php`, `dev/checks.php`.

Findings: **S1, S5, S7, S8, S9 (the helper only: `cic_rate_key()` and its callers' keys), S10, S11, S12, S13, S14, S15, S16, S26, Q20, Q21**, and from **Q26** the two `accounts/external.php` and `accounts/rest.php` items (join vs sign-in domain match; `/me/saved` check).

Rulings:
- **S1:** refuse `POST`/`PUT`/`PATCH`/`DELETE` on `/wp/v2/users*` for anyone without `list_users` (a `rest_pre_dispatch` or `rest_request_before_callbacks` filter in `security.php`; GET `/wp/v2/users/me` must keep working, the tests use it), **and** clear `cic_email_ok` on `profile_update` when an external account's email changes. Do both: the second covers other ways an email can change.
- **S5:** tag the session token as acting with `attach_session_information`, give the acting session a 4-hour life, make `cic_acting_admin()` read the tag from the current session token (the cookie may stay as a convenience but must not be what the guards trust), and destroy that token on switching back. Switching back becomes a POST with a nonce; keep the banner's control working.
- **S9:** a "per person" bucket is keyed on the user ID alone. Per-IP buckets keep `REMOTE_ADDR`; do not start trusting `X-Forwarded-For`. Add a filter `cic_client_ip` (default `REMOTE_ADDR`) so a site behind a proxy can set it in one place, and document it in `careers-industry-core/README.md`.
- **S10:** use the existing `cic_lock()` helper.
- **S14:** consume atomically; also require the invited email when the invite has one.
- **S26:** when OpenSSL is missing or encryption fails, refuse to enable two-factor by authenticator app with a clear message rather than store the secret unencrypted. Existing unsealed values must still read.

---

### Task 2: Accounts — records, reports and the mail queue

Files: `careers-industry-core/inc/accounts/{submissions,reports,core,admin,dashboard,org-move,manage,signups,rest}.php`, `inc/privacy.php` (the promote call only), `dev/checks.php`.

Findings: **Q4, Q10, Q11, Q12, Q25, P5, P16, P21**, from **Q24** the `accounts/signups.php` and `accounts/rest.php` items, and from **Q26** the `dashboard.php`, `admin.php`, `reports.php` and `org-move.php` items.

Rulings:
- **Q4:** back off (a row is retried no sooner than 5, 30 and 120 minutes after its first, second and third failure, up to 5 tries; store what is needed in the existing table, adding a column through the schema version if required), claim rows atomically before sending, count rows that gave up in a separate "couldn't be sent" figure on the screen that shows "waiting to send", and purge given-up rows on the same retention as sent ones.
- **P5:** collect what to mail inside the lock, send after `cic_unlock()`.
- **Q10/Q11:** validate with `checkdate()`; build the deadline in `wp_timezone()`. Put the date parsing in a small pure function and check it in `dev/checks.php` (last day stays open until 23:59:59 site time; `2026-99-99` is refused).

---

### Task 3: Events

Files: `careers-industry-core/inc/events.php`, `inc/events/{store,rules,routes,admin}.php`, `careers-industry/inc/event-page.php`, `dev/checks.php`.

Findings: **S2, S20, Q22, Q23, P17**.

Rulings:
- **S2:** a password-protected Event is left out of every public list, `/ci/v1/events`, `CI.events` and sign-up, and its page shows WordPress's password form in place of the facts and content until the password is given. Staff previews are unchanged.
- **Q23:** refuse in `rest_pre_insert_ci_event` a change to `publish` or `future` when the stored facts have no start, with the Details box's own wording for a missing date. The normal editor flow (REST save, then the Details box's post) must still be able to publish a new Event: read `docs/developing.md` › Events › Saving and `cic_event_apply()` first, and if the first-publish order makes this refusal break the normal flow, mark Q23 **Deferred** and explain.
- **P17:** per-request memo for `cic_event_bases()` (reset when a base page is saved); a short negative cache for old-slug misses, cleared by `cic_ev_site_bust()`; prime thumbnails before the list loop. Leave the meta query's shape alone.

---

### Task 4: Portfolio reviews

Files: `careers-industry-core/inc/reviews/*.php`, `inc/accounts/files.php` (Q17 only), `dev/checks.php`.

Findings: **S3, S4, S17, Q6, Q14, Q15, Q16, Q17, P4, P14, P15**, and from **P10** the two `reviews/schema.php` indexes and the `uid` index.

Rulings:
- Read `docs/adr/0002`, `0003` and `docs/developing.md` › Portfolio reviews first. Every write to a session's status, Slot or SEQUENCE stays inside `cic_rev_change()`; the lock is named only in `cic_rev_with_event()`.
- **S3:** the token works only while the sign-up is `pending` or `approved` and until 14 days after the Review Event's end (the PDF's existing window); it is blanked when an account claims the sign-up. The survey link is separate and unchanged.
- **S4:** a Reviewer with no account who has not agreed to the terms gets the booking and schedule emails with no student name, note, portfolio link or student email in the invite; the email says to open their link to see who they are meeting.
- **S17:** one neutral answer for both duplicate cases.
- **Q6:** a Reviewer's own mode change goes through `cic_rev_change( 'reviewer_room_changed', … )`, as staff's does.
- **Q14:** a transaction around the planner's writes, rolled back on a failed write.

---

### Task 5: Expo — registrations, public data and staff screens

Files: `careers-industry-core/inc/expo/{expos,registrations,reps,attendees,review,admin,rest,schema,rules,day}.php`, `inc/accounts/org-public.php`, `careers-industry/inc/setup.php` (P1 only), `dev/checks.php`.

Findings: **S18, S19, S27, Q18, Q19, P1, P11**, from **P10** the Expo indexes, from **P12** the `reps.php`/`notify.php:474` item, from **Q24** the `expos.php`, `registrations.php` and `review.php` items, the **S9** concrete case (cap re-registrations: at most 3 per organization per Expo per day), and the product half of **T6** (a website with no dot-host is refused in `expo/rules.php` and `accounts/org-public.php`; do not touch `dev/wp_shim.php`, Task 10 does).

Rulings:
- **P1:** cache `cic_expo_front()`'s payload in a transient cleared wherever an Expo, registration, package, Program Item, Program person, Workshop Place or logo changes (find every writer; a missed one shows stale places left). Places left must never be served stale to the code that *decides* a registration or a place: that code reads the tables under the lock as now. Memoize `cic_expo_current()` and `cic_expo_get()` per request with a reset on write. Leave which pages receive `CI.expo` as it is (the date feature may be on any page).
- **Q19:** refuse putting a published Expo back to draft while its Review Event has Reviewers or booked Review Sessions, with a sentence saying to cancel instead.

---

### Task 6: Expo — Program, My Expo, surveys and mailings

Files: `careers-industry-core/inc/expo/{program,schedule,myexpo,notify,survey,pitches,returns}.php`, `dev/checks.php`.

Findings: **Q5, P7, P8, P9, P13**, the rest of **P12** (`notify.php:413-417`, `program.php:615, 733`, `pitches.php`), and from **Q24** the `program.php` and `schedule.php` items.

Rulings:
- Task 5 added a cache for the public Expo data with a bust function; call it from any writer in these files that changes what the public Program shows (the Task 5 report names the function).
- **Q5:** queue each person's email inside the same locked step that claims the send, so "sent" and "queued" cannot differ; if that would hold the lock too long, add a per-row mailed mark drained by the existing cron instead. Say which you chose.
- **P12 pitches:** at most 5 pending Program Pitches per person per Expo; the staff alert goes through the queue.

---

### Task 7: Plugin core — advising, feeds, privacy, updater

Files: `careers-industry-core/inc/{advising,jobs,privacy,contact,ics,admin-menu,updater}.php`, `careers-industry/inc/updater.php` (must stay identical to the plugin's), `inc/accounts/rest.php` (Q1 only), `dev/checks.php`.

Findings: **Q1, Q2, Q3, Q13, P6, S23**, and from **Q26** the `advising.php`, `contact.php` and `ics.php` items. **S25 is Deferred by ruling:** do not remove the hardcoded addresses (whether the live site has run that migration is not known here); say so in the report.

Rulings:
- **Q1:** `ci_user` is set only when the record is created by the site's own form for a signed-in person, never on a wp-admin save; the `delete_user` hook skips the inquiry and advising groups' user and email match for a user who can `manage_options`.
- **Q3:** a stale copy is used for at most 6 hours for the calendar and 24 hours for the jobs feed, is keyed to the feed address, and past that the feed counts as failed (the health row says so and, for advising, the backup link shows).
- **P6:** mail after unlocking; the one-open-request check inside the lock; no mail or remote fetch inside a visitor's GET.
- **S23:** no digest means no install, with a message on the Updates screen; `redirection => 0` in `release()`; the redirect host list is the exact hosts GitHub uses for release assets.
- **Q26 ics:** an event whose RRULE has a part the parser does not support is not silently mis-placed: log the reason and count the feed as failed for the health check (so the backup link shows). Raise the DAILY cap only if trivial.

---

### Task 8: Theme PHP

Files: `careers-industry/inc/{setup,snapshot,menus,section-patterns,shared-text,sections,site-text,guide-layout,convert-admin,expo-pages,snippet}.php`, `dev/checks.php`.

Findings: **P2, P3, P18, P19, P20, Q7, Q9, Q32**.

Rulings:
- **P2:** include in `window.CI` only the parts of `cic_site_data()` that the page's own view and the sections in its content read; the mapping of section → data keys lives next to `CI_SECTION_FILES`. The editor gets everything. If a script reads a key on a page that no longer gets it, that is a regression: grep `assets/js` for every `SITE.`/`CI.site.` read before deciding the mapping.
- **P3:** move snapshot HTML out of post meta into its own storage that the menu's meta priming does not load (a child post of a private, non-public post type holding the HTML in `post_content` is the suggested shape), keeping `_ci_snapshot_info` in meta. Migrate existing snapshots lazily (read old meta when the new storage is empty, write new, delete old). Uninstall and the page's deletion must remove the new storage. If you cannot do this safely without running WordPress, mark P3 **Deferred** and explain; do not ship a half migration.
- **Q9:** print `nonce` only for a signed-in visitor; check `site.js` sends no `X-WP-Nonce` header without it and that every signed-out REST call the site makes is to a route that works without a nonce.
- **Q32:** keep the pre-conversion content in its own protected meta at conversion; Restore reads it, falling back to the revision for pages converted before.

---

### Task 9: Theme scripts and styles

Files: `careers-industry/assets/js/**`, `careers-industry/assets/css/site.css`, `careers-industry/inc/site-text.json` (regenerated), `dev/checks.php`.

Findings: **S6, S21, S22, Q8, Q27, Q28, Q29, Q30, Q31, P22**.

Rulings:
- **S22:** `esc()` at every named sink and `safeUrl()` on the text section's button link. Do not change `plain()` itself.
- **Q28:** per box, skip the write when the HTML is unchanged, and keep focus and caret across a redraw the way `review-event.js` does.
- **Q31:** remove the dead `remind` and `advisor` actions only if a grep of the theme and plugin confirms nothing emits them; fix the plain-permalink query joins with one shared helper. The built-and-discarded values in `event-pages.js` and `pathways.js` are Task 10's (the tool removes them); leave them.
- **P22:** debounce the two keystroke redraws (about 150 ms), stop the typewriter when off-screen or the tab is hidden, throttle the resize handlers with `requestAnimationFrame`. Leave the CSS transitions alone (the audit calls them negligible): mark that part **Not a defect**.
- `qr.js` is third-party: change only the local wrapper's `aria-label`.

---

### Task 10: `dev/` and `tools/`

Files: `dev/checks.php`, `dev/wp_shim.php`, `tools/*`, `careers-industry/assets/js/sections/{event-pages,pathways,review-event}.js`, `careers-industry/inc/site-text.json`, `.github/workflows/ci.yml` (only to add a check step).

Findings: **T6 (the shim and the checks), T7, T8, T9, T21, T22, T23, T24**.

Rulings:
- **T6:** the stand-ins behave as WordPress does for the cases the checks use (`esc_url_raw` prefixes `http://` to scheme-less text and encodes spaces; `is_email` accepts what WordPress accepts). Task 5 already made the two product rules refuse a host with no dot; the checks must now pass because of the product code.
- **T7:** add a `before( $src, $a, $b )` helper that fails when either is missing, and use it for every order check in the file; slice out the right block for the check at `:1719`.
- **T8:** `error_reporting( E_ALL )`, an error handler that records a failure, and a shutdown function that exits 1 unless the summary line was reached. If that turns up existing warnings, fix their cause.
- **T9:** fix `reads()`, then run `node tools/prune-sections.js` (write mode) and commit what it removes; check each removal by eye for a dropped side effect.
- **T21:** accept double-quoted keys; rebuild `site-text.json`.
- **T24:** add `--check` to `tools/patterns.py` (regenerate to a temp folder and compare; also fail on a pattern file with no generator), give `open()` an explicit `encoding='utf-8'`, and add the check to `ci.yml` beside the other tool checks. Leave `fonts/build.py` and the `esbuild` fallback: mark those parts **Not a defect** (local-only tools).

---

### Task 11: End-to-end infrastructure and workflows

Files: `tests/e2e/{global-teardown.js,global-setup.js,playwright.config.js,helpers.js,docker-compose.yml,setup.sh,shard.sh,README.md}`, `tests/e2e/mu-plugins/ci-e2e.php`, `.github/workflows/{e2e,release}.yml`.

Findings: **T1, T3, T5, T16, T17, T18, T19, T20, S24**. **T4 is Deferred by ruling** (whether to build a PHP 8.0 image or raise `Requires PHP` is the owner's decision): document the gap in `tests/e2e/README.md` and `docs/developing.md` in one sentence each, and say so in the report.

Rulings:
- **T1:** the teardown throws when the log has PHP problems from the theme or plugin. Verify with a throwaway Playwright project outside the repository that a throwing global teardown makes a passing run exit non-zero (Playwright is installed at `/opt/node-tools/node_modules`; `require('playwright/test')`), and put the command and exit code in the report.
- **T3:** bind `127.0.0.1`; add `DISALLOW_FILE_MODS`.
- **T5:** every direct insert in the helper plugin returns a 500 with the database error when the write fails; `/rev-session` refuses an unknown Reviewer. Do not rewrite the staff-action helpers (Task 12 adds screen-driven tests).
- **T16:** sign each fixture user in once in global setup, save a `storageState` per user under the results folder (git-ignored), and make `login()` reuse it, falling back to the form. Remove the fixed 300 ms sleep. Tests that sign out or need a fresh session must still get one: read how `login()` is used before changing its contract, and keep its signature.
- **T17:** also require `wp_get_environment_type()` to be `local` or `development` and a `localhost`/`127.0.0.1` home host; set the environment type in `docker-compose.yml`.
- **T18:** pin `mariadb` and the WP-CLI image by digest only if you can obtain the digests; otherwise mark **Deferred** (no registry access is not a reason to guess).
- **T19:** document the order dependence in the README; do not reorder shards.
- **T20:** store each captured message as its own row or option so a new message does not rewrite the rest; `waitForMail` asks only for messages after an index.
- **S24:** `--ignore-scripts` on the release's `npm ci`, `persist-credentials: false` on its checkout if nothing later in the job needs the token through git (the release is made with `gh` and `GH_TOKEN`: check).

---

### Task 12: End-to-end specs

Files: `tests/e2e/specs/*.spec.js`, `tests/e2e/helpers.js`, `tests/e2e/playwright.config.js`, `tests/e2e/mu-plugins/ci-e2e.php` (new helper routes only if a test needs one).

Findings: **T2, T10, T11, T12, T13, T14, T15, T25, T26, T27, T28, T29**, and new tests for the four rows of "Product findings with no test" (S1, S2, S3, S5), written against the behaviour Tasks 1, 3 and 4 implemented (read those tasks' reports in the plan's workspace folder for the exact responses).

Rulings:
- **T2:** `failOnFlakyTests: !!process.env.CI` in the config, and force overlap in each named race test with the hold helpers where one exists for that lock; where none exists, set `retries: 0` on that test and say so.
- **T15:** close contexts in `afterAll`/`finally`; for spec 22 add restoring `afterAll`s where state is changed and never restored. Do not split spec 22.
- **T26:** tighten each loose refusal to the exact status the production code returns (read the route to find it; never guess), and add "nothing changed" where the audit names it.
- **T28:** move the shared helpers into `helpers.js` and import them; this is the one place a wide mechanical edit is wanted. Do it in its own commit, after the behavioural fixes.
- **T29:** move fixture accounts to a reserved domain only if nothing in the product treats `@illinois.edu` specially for those tests (it does: NetID sign-in). If so, mark **Not a defect** and keep them, adding a line to the README that the suite must never run against a site that sends mail.
- All of this is unrun. Keep each change small and mechanical enough to review by eye, and list in the report every spec touched.

---

### Task 13: Record the outcome

Files: `docs/audit-2026-11-22.md`, `docs/developing.md`.

- Add a section "Status, as fixed" at the top of the audit, after "How it was done": one table row per finding ID with `Fixed` / `Not a defect` / `Deferred` and the commit or the reason, taken from the reports of Tasks 1–12 in the plan's workspace folder (the controller gives the paths). Do not edit the findings' own text.
- Add to `docs/developing.md` a short "Audit fixes (November 2026)" entry listing behaviour a developer must now know: the `cic_client_ip` filter, the acting-session tag, the Expo front cache and its bust function, the snapshot storage, the mail queue's back-off, the feeds' maximum stale age, the harness's failure-on-warning, and the teardown gate. One line each, with the function or file.
- Gates: none but `git diff --check`.
