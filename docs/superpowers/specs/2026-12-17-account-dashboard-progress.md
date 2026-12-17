# The Administrator's account dashboard catches up with Home: progress

Brief: docs/superpowers/specs/2026-12-17-account-dashboard-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: Home's lists on the account page's Overview

- Date: 2026-12-17
- Pull request: pending (the program's single pull request opens at the end of phase 2)
- Status: DONE

### Shipped

- An Administrator's account page Overview shows WordPress Home's Needs attention tiles (same labels, numbers and order; To review opens `#review`, Advising Requests and New Inquiries `#advising`, Portfolio reviews and Table Registrations Home's WordPress screens; an orange edge when something waits), Coming up (Home's rows, each opening its own screen, and All events) and My tasks (Home's tasks with overdue/today/later pills, each opening its row in Partners › Tasks; only with Manage relationships). The four totals and This week are gone (checked at d4d423b: `60-account-overview`, 3 tests, on a fresh site).
- WordPress Home draws the same HTML from the new data functions `cic_home_attention_cards()`, `cic_home_coming_rows()` (now with `day` and `time`) and `cic_home_task_rows()` in `careers-industry-core/inc/admin-menu.php` (checked: `51-home` unchanged and passing; byte comparison in the Task 1 report, not re-checked).
- `GET ci/v1/me/admin` sends `attention`, `coming` `{ rows, all }` (titles HTML-decoded) and `tasks` (`cic_dash_task_rows_decoded()`, titles and about decoded; `null` without Manage relationships), and reads `cic_dash_advising()` once.
- Docs: Codebase entries, facts and stamps for every changed unit; `docs/agents/` regenerated (checked at ee7c183: docs check passes, coverage 100%).

### Rulings

- Ruling: `tasks` is sent as `null` (not left out) without Manage relationships — the JS tests one value, and nothing about anyone's tasks is sent — cost if wrong: none.
- Ruling: the route sends Home's formatted `day` and `time` strings — the brief wants the same rows as Home — cost if wrong: times read "7:00 am" (Home's style), not AP "7 a.m."; changing both is a later decision.
- Ruling: the `dev/checks.php` check that To review opens Needs review now reads `cic_home_attention_cards()` — the same assertion on the function that builds the link — cost if wrong: none.
- Ruling: the Needs attention heading is screen-reader only (Builder's call 2) — the tiles' labels say what each is — cost if wrong: a one-line change.
- Ruling: phase 1 keeps `inquiries.month` — phase 2 replaces it (Decision 11) — cost if wrong: none.
- Ruling: Task 2 built in the controller's session, reviewed with Task 1 by one fresh reviewer — three route keys cost less than a dispatch — cost if wrong: none.
- Ruling: titles are decoded in the route, not in Home's data functions — `get_the_title()` writes `&` as `&#038;`, which Home's `esc_html()` leaves alone but `account.js`'s `esc()` would escape again; decoding in the data functions would change Home's bytes — cost if wrong: none.
- Ruling: the italic accent words in `Coming <i>up</i>` and `My <i>tasks</i>` stay — every `sec()` heading on the account page uses them and the CSS draws them upright; voice.md's "no italic accent words" is a site-wide sweep outside this program — cost if wrong: a later sweep of the account page's headings.
- Ruling: the whole-branch review ran as one fresh reviewer over every lens, not one per lens — each task already had its own full-lens review — cost if wrong: a finding one focused lens would have caught.

### Parked or left over

- Nice: `dashboard.php` decodes titles two ways (an inline `array_map` for Coming up, `cic_dash_task_rows_decoded()` for My tasks). Unify when phase 2 changes the route.
- Nice: `account.js` `A.attention || []` and `A.coming || {…}` fallbacks would hide a missing route key; `tk.due > 6` repeats PHP's `$max` (could be `tk.due > tk.rows.length`).
- Nice: no spec exercises coming.empty or tasks.empty ("Nothing due this week.").
- Nice: the `dev/checks.php` route check counts `cic_dash_advising()` to the end of `dashboard.php`, so a later route there that calls it would fail the check falsely.
- Minor: Windows forced-colors mode drops the tile's `box-shadow` edge; the number still says something waits.
- Full suite on one local site: 914 passed, 2 failed (`56-coming-soon` waited for a mail, `59-profile-photos` met another spec's leftover portfolio file). Both pass on a fresh site with spec 60 (30 passed); CI runs shards on fresh sites.

### For the next phase

- Phase 2 changes `cic_dash_inquiries()` and the Advising & inquiries tab's Recent inquiries (`inqRow()` and the `t === 'advising'` branch of `adminTab()`), so `inquiries.month` goes then; the New Inquiries tile already counts `cic_inq_new_count()` through `cic_home_attention_cards()`, so the tab's "{n} not answered yet" can use the same function.
- The route's titles go through `html_entity_decode()` before `account.js` escapes them (docs/review-standards.md); do the same for inquiry titles from `cic_ptitle()`.
- `.ac-pill.pending` / `confirmed` / `closed` are the urgency pills; the New pill on inquiries can reuse them.
- `60-account-overview.spec.js` has helpers `givePermission`, `openOverview`, `pending` (employer5 waiting/approved), `texts`; reuse them or copy their pattern. `task-reset` in `afterAll` removes the admin's Manage relationships.
- A full local suite on one site shows leftover-data failures in specs 56 and 59; restart the site (`npm run e2e:stop && npm run e2e:start`) and rerun a failing spec alone before blaming the change.
- The parked Nice items above sit in files phase 2 touches anyway.

### Resume

- Branch: claude/affectionate-darwin-whfndl
- Plan: docs/superpowers/plans/2026-12-17-account-dashboard-phase-1-homes-lists-on-overview.md
- Base: 4e6416240683007091c76d193e5c6de775b86a14
- Pull request: none
- Task 1: complete (4e64162..454bed8, review clean)
- Task 2: complete (454bed8..a090cf6, review clean after 2 fixes)
- Task 3: complete (dc34e61..d4d423b, review clean after 1 fix round and the branch review's fix)
- Task 4: complete (0d9870e..ee7c183, docs check pass)
- Checked at ee7c183: `php dev/checks.php` — All 4393 checks passed; `vendor/bin/phpcs -q` — exit 0; the `site` job's commands — pass; docs check — pass
- Next: phase 2 (this phase opens no pull request)

## Phase 2: Inquiries and the two fixes

- Date: 2026-12-17
- Pull request: pending
- Status: DONE

### Shipped

- The Advising & inquiries tab's Recent inquiries lists up to 8: every New inquiry first, oldest first, each with a `New` pill (`.ac-pill.pending`), then the newest answered ones; the intro reads "{n} not answered yet. Replies go by email; these open the full message." with `cic_inq_new_count()`, Home's New Inquiries number; each Open link is named "Open {title}" (checked at 18abb67: `61-account-tabs` with 60, 51, 04, 11, 34, 44 passed).
- To review's labels read "Employer Partner" and "Community Partner" (`cic_dash_role_label()`); code note `dash-role-labels-lowercase-partner` fixed (checked: `61-account-tabs` test 2, `dev/checks.php`).
- An Event whose sign-ups were all cancelled leaves the Event sign-ups tab and doesn't take one of its 12 places (`cic_dash_events()` counts only confirmed and waiting rows in its query); code note `dash-events-lists-all-cancelled` fixed (checked: `61-account-tabs` test 3).
- `GET ci/v1/me/admin`'s `inquiries` is `{ recent: [ { title, at, url, new } ], new }`; `month` is gone. `cic_dash_decode()` is the route's one way of decoding titles (phase 1's parked item).
- A delete for good of an inquiry (privacy erasure) clears the New count's cache (`deleted_post` in `inquiries-admin.php`), so Home's number and the tab's pills agree at once (from the branch review).
- Docs: entries, facts, stamps, a page for spec 61, `docs/agents/` regenerated (checked at 89bd71a: docs check passes, coverage 100%).
- Release 1.69.0 (minor); Accounts 1.3.0, Editing and admin 1.0.5.

### Rulings

- Ruling: small plan — run in the controller's session — two pattern-following tasks; one fresh reviewer read the whole branch — cost if wrong: a finding a per-task reviewer would have caught.
- Ruling: "answered" means every inquiry not New by `cic_inq_new_count()`'s rule (Replied and Closed alike) — the brief's word, and Home's count — cost if wrong: Closed ones would leave the list.
- Ruling: the list reads only `private` and `publish` inquiries, as the count does, instead of `'any'` — the number and the New rows can't disagree — cost if wrong: an inquiry saved as a draft leaves the list.
- Ruling: the New pill is `.ac-pill.pending` (orange, Decision 13's "waiting on you") — cost if wrong: a class name.
- Ruling: `cic_dash_decode()` replaces the route's inline decoding — phase 2 changed the route anyway — cost if wrong: none.
- Ruling: "Community Partner" is checked by `dev/checks.php` only — the test site has no community partner account — cost if wrong: none, a pure lookup.
- Ruling: `account.js`'s own `KIND_LABEL` and the Organization type line stay lowercase "partner" — Decision 8 names `cic_dash_role_label()` only — cost if wrong: a later copy sweep.
- Ruling: the inquiries' Open chip gets `aria-label="Open {title}"` — Global constraint 5 — cost if wrong: none.
- Ruling: the branch review's Should (a delete for good left the New count's 5-minute cache stale) is fixed in `inquiries-admin.php`, outside the plan's files — it only makes Home's number fresher, Home's HTML is unchanged — cost if wrong: none.

### Parked or left over

- Minor: a post with two `ci_inq_status` meta rows would be counted twice and listed in both groups (the count has the same join); `update_post_meta` keeps one row, so left as is.
- Nice: `account.js` `KIND_LABEL` "Employer partner" / "Community partner" and the Organization section's type line use a lowercase p.
- Nice (from phase 1, still open): `A.attention || []` fallbacks; `tk.due > 6` repeats PHP's `$max`; no spec for coming.empty or tasks.empty; the route check in `dev/checks.php` counts `cic_dash_advising()` to the end of `dashboard.php`.

### For the next phase

- None: this is the program's last phase.

### Resume

- Branch: claude/affectionate-darwin-whfndl
- Plan: docs/superpowers/plans/2026-12-17-account-dashboard-phase-2-inquiries-and-the-two-fixes.md
- Base: 60100826bfab1044c4b03603f8e4742c5deb7c34
- Pull request: none
- Task 1: complete (6010082..bffcc6b)
- Task 2: complete (bffcc6b..7bd63fb)
- Branch review: 0 Must, 1 Should fixed (f8e0a1d), 2 Nice fixed
- Task 3: complete (5e951ad..89bd71a, docs check pass)
- Next: ship
