# active-memory handoff: Careers & Industry admin redesign

**Handoff #7** · 2026-12-16 · Lineage: #1 (2026-12-14): proposal written and approved; step 1 (navigation) and step 2 (admin design system, light and dark) built and pushed; #2 (2026-12-14/15): step 3 (one Organizations list, Contacts merged, linked record pages) built, tested (843/843 on a fresh site), documented and pushed; #3 (2026-12-15): step 4 (Home) built, PR #101 merged, v1.63.0 released; new information-architecture (IA) plan approved (5 phases); IA phase 1 (renames and moves) built, tested, documented and pushed; #4 (2026-12-15): IA phase 2 (Jobs menu fed by GitHub) and IA phase 3 (one Pathways screen, mockup approved) built, tested, documented and pushed; phase 4 spec drafted; the user set the hand-off rule (rule 11); #5 (2026-12-15): phase 4 spec approved with its three recommended decisions; IA phase 4 (jobs stored in WordPress, Jobs › Active and Closed) built, tested, documented and pushed; #6 (2026-12-15): phase 5 spec written and approved (decision 2 changed by the owner: students are not told), split into 5a and 5b; IA phase 5a (Jobs › Application tracking) built, tested, documented and pushed; #7 (2026-12-16): IA phase 5b (Jobs › Trends) mockup approved, built in both repos, tested, documented and pushed; the user changed the test rule (rule 13: affected specs plus smoke, the full suite runs in CI) and dropped the Convert pages removal

## 0. Instructions for Claude (read first)

You are continuing work from a previous chat. That chat is gone; this file is the complete context and the source of truth.

1. Read this whole file before replying.
2. Follow sections 3 (Style), 4 (Hard rules) and 5 (Corrections) in every reply, for the rest of this chat. They override your defaults.
3. Use the values in section 8 exactly. Never round, re-estimate, or "correct" them.
4. Do not suggest anything listed in section 7 (Changed / rejected) again unless the user brings it up.
5. Code word: None active. If the user types /amcodeword, start every reply with the phrase they choose (default "Yes Boss!").
6. Your first reply: at most 5 lines covering the goal, the current state, and the next step (section 11). Mention any files from section 13 that were not attached. Ask the questions in section 12 if there are any. End with "Ready to continue with <next step>?" Then wait for the user's go.
7. This session builds ONE phase, then hands off to a fresh session (rule 11). Do not start the phase after yours.

## 1. Mission
- **Goal:** Reorganize the WordPress dashboard (wp-admin) of the Careers & Industry website into the user's target information architecture (section 8, "Target menu"), in 5 approved phases, after the 4-step admin redesign (done).
- **User's words (IA request):** "I'd like to make some changes to the information architecture of the WordPress dashboard. See below for what I want it to look like - anything that should change is indicated by ->, followed by what it should be instead. Confirm the plan with me before making any changes."
- **Done looks like:** each phase built, tested (the affected specs plus the smoke spec, rule 13; the full suite runs in CI), documented per AGENTS.md, pushed; each phase is its own minor release; PR only when the user asks.
- **Earlier redesign plan file:** `docs/superpowers/specs/2026-12-14-admin-redesign-design.md` (steps 1-4, all built).

## 2. About the user (as relevant to this work)
- Owner of the repository `JoeyHartz/careers-industry-wp` (WordPress block theme `careers-industry/` + plugin `careers-industry-core/`).
- Makes product decisions; delegates building, testing and docs to Claude. Approves work phase by phase and asks for PRs, PR watching and version bumps explicitly ("Open pull request", "Watch the PR", "Bump version").
- The site publishes no posts and takes no comments. Gets feedback from others (e.g. on the Portfolio guide page).

## 3. Style & communication
- **Language:** English, American spelling. Domain words per `CONTEXT.md`; visitor-facing words per `docs/voice.md` (sentence-case headings).
- **Tone:** plain, direct, short. Say clearly what is happening and why.
- **Reply length:** full report at the end of a phase (what changed, exact test numbers, what was left out on purpose), otherwise short; brief progress updates while working.
- **Formatting:** bold headings, bullets, short sentences; end a report with one question about the next step.
- **Working style:** confirm a plan before making changes; one phase at a time; wait for the user's go.
- **Avoid:** claiming tests passed that didn't run ("did not run" ≠ passed); vague next steps; showing secrets; doc claims not checked against the code.

## 4. Hard rules (word for word)
1. AGENTS.md: "Every change to the theme, plugin, tests, tools or workflows updates the documentation in the same pull request: the change is done when the docs describe the new code." Steps: `cd docs/site && npm run index && npm run coverage`; update/stamp (`node scripts/stamp.mjs <page.mdx>`, `npm run stamp-notes -- <note-id>`); sweep prose (`docs/site/src/content/docs/`, glossary, `docs/*.md`, `docs/developing/`, READMEs, `CONTEXT.md`); `npm run agents`, commit, then `npm run check`.
2. AGENTS.md: "When the code disagrees with a page, a comment or the site's own wording, the code is the truth: add a code note (WRITING.md, section 10)".
3. House rules: "no force push, no deleting a branch with unmerged work, no merge around the required checks, no probe or exploit against a live site"; "lose no work"; "never weaken a test to pass"; "The owner's decisions stand"; "claim only what this session's output shows"; "Formats a script parses stay exact". Read `.claude/project.md` before running any dev-skills skill.
4. Push only to the branch the new session's system instructions name (handoff #7's session used `claude/zealous-volta-p5p9v8` in both repos; it holds every phase so far. Earlier phases are also on `claude/vibrant-lovelace-35ncm6` and `claude/admiring-curie-sb61qr`). Do NOT create a pull request unless the user explicitly asks. Never approve or merge.
5. No model identifiers in commits, PRs or code. Commit messages end with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>` and `Claude-Session: <the session URL the new chat's system reminder gives>` (the last chat: `https://claude.ai/code/session_01585vKMNBR1tmAYLSs11m2E`). PR bodies end with "🤖 Generated with [Claude Code](https://claude.com/claude-code)" and the session link.
6. A Stop hook requires everything committed and pushed at the end of each turn.
7. Keep the user's email private. Test site admin password is a secret: write "[secret removed]".
8. Never run any end-to-end test while another Playwright run is going. Run playwright only with `--config tests/e2e/playwright.config.js` and `--trace off`. Before a run that needs a clean site: `npm run e2e:stop && npm run e2e:start`.
9. Don't bump VERSION unless the user asks. Each IA phase is its own minor release.
10. "Confirm the plan with me before making any changes." (applies to new phases: mock up / spec first where the plan says so)
11. User (2026-12-15): "As is procedure with chaining, you will be handing off Phase 4 to a fresh session." and "Make sure that in the phase 4 spec, that session, and all that follow, hand off to new sessions until all work is completed." So: each session finishes its one phase (code → specs → full suite on a fresh site → docs → commit/push → report), then rewrites this file as the next handoff (same format, this rule kept word for word), commits and pushes it, and stops. Repeat until all work in section 10 is done.
12. User (phase 2 approval): "I won't open a PR until all of the phases are done." No PR before then; open one only when the user asks.
13. User (2026-12-16): "I made changes to dev-skills that don't require the whole e2e suite to be ran, just the impacted e2e tests and smoke tests. The whole e2e suite happens in CI." So: run the specs a change affects plus the smoke spec, never the whole suite locally. This replaces "full suite on a fresh site" in rule 11's steps. The repo has no `.claude/project.md` yet, so no smoke specs are named; phase 5b used `01-public` (dev-skills' own example).

## 5. Corrections log
| # | Claude did | The user wanted |
|---|---|---|
| 1 | Worked without clear progress (user asked "What is going on") | Clear explanation of what is happening |
| 2 | Ran a spec while the full suite ran | Never (self-caught) |
| 3 | Counted "did not run" tests after a serial failure as passed | Rerun the whole spec (self-caught) |
| 4 | Wrote docs partly from memory | Check every claim against the code (self-caught) |
| 5 | A test took Manage relationships away without giving it back | End with `givePermission(page)` |
| 6 | Ran playwright without `--config` | Always pass `--config` |
| 7 | Bulk rename produced "Partners › Partners › Move" | "Partners › Organizations › Move" (self-caught) |
| 8 | Changed Collections "Shows on" to "Portfolio › Featured portfolios" | Kept "Portfolio › Student portfolios": it names the public section (self-caught) |
| 9 | Bulk "My tasks"→"Tasks" also hit Home's own "My tasks" and "1 in People" | Home's "My tasks" stays; reverted (self-caught) |
| 10 | Long background run piped through `tail` lost all output when killed at 30 min | Log to a file in the scratchpad, `timeout` up to 7200000 (self-caught) |
| 11 | Redirected old Knowledge links to `cic-knowledge` for everyone; admins without Manage relationships got 404 | Send them to Partners (`cic-orgs`) instead (fixed in 178014d) |
| 12 | Phase 3: the "not in a Pathway" line left out the Draft pill | Fixed in the code, not the test (self-caught by spec 52) |
| 13 | A failed spec run left a test Role Title behind, breaking the next run | Spec 52 cleans up in `finally` (self-caught) |
| 14 | Planned to start phase 4 in the same session | Hand off each phase to a fresh session (rule 11) |
| 15 | Phase 4: imported postings lost their backslashes (WordPress unslashes what it saves), so every import "updated" them again | `wp_slash` on insert and update; spec 53 imports a posting with `\`, quotes, `&` and markup twice (self-caught while documenting, fixed in `4707eff2`) |
| 16 | Phase 4: `npm run check` also runs the docs site's own Playwright tests; they ran while the WP full suite ran | Run `npm run check` before or after the full suite, not during it |
| 17 | Phase 5 spec recommended a line telling students staff can see their tracker | User: "Don't tell students anything." No wording on the account page or privacy notice |
| 18 | Phase 5a: the student list inside a `.widefat` table failed WCAG contrast in dark mode (WordPress gives such lists a fixed gray) | `color: inherit` on `.cic-track-who ul` (self-caught by spec 54's dark-mode axe test) |
| 19 | Phase 5a: PHPCS reported "Referenced sniff does not exist" | Run `vendor/bin/phpcs --runtime-set installed_paths "$PWD/vendor/wp-coding-standards/wpcs,$PWD/vendor/phpcsstandards/phpcsutils,$PWD/vendor/phpcsstandards/phpcsextra"` (self-caught) |
| 20 | Phase 5b: started the whole e2e suite locally | Only the affected specs and the smoke spec; the full suite runs in CI (rule 13) |
| 21 | Phase 5b: Trends showed the old repository's read note (or nothing) after the feed's branch changed | `cic_trends_last()` counts a read only for the current repository; spec 55 tests it (caught by a docs helper, fixed in `9759a99`) |
| 22 | Phase 5b: `phpcbf` realigned `$tabs['trends']   = [`, breaking a `dev/checks.php` string match | Match the check to the formatted code (self-caught) |

## 6. Decisions
| Decision | Why |
|---|---|
| Five-phase IA plan (section 11) | user: "Yes, the five-phase plan works." |
| Keep Events as is | user answer 1 |
| Proposals holds jobs partners submit and proposals; rename only | user answer 2 |
| Tasks is a rename; filter still defaults to "Assigned to Me", option to see others | user answer 3 |
| All accounts first; the Accounts menu opens it | user answer 4 ("Yes") |
| Sentence case labels: All accounts, Needs review, Featured portfolios, New prospects, Application tracking; keep Activity log, Import and export, Site messages, Page snapshots, Personal data | user answer 5 |
| Featured portfolios = "the portfolios staff choose to feature… we should feature any portfolio we want students to look at, which may include past student portfolios." | user answer 6 |
| Application Tracking "should track students' applications to saved jobs, based on what they put into their tracker." | user answer 7 |
| Settings › Guides stays | user answer 8 |
| Convert pages removal is its own step, only after the user confirms the live Convert pages screen lists nothing; then setup must build block pages directly | Claude's plan, accepted with the five phases |
| All IA phases go out as one release, 1.64.0 (not 1.64.0-1.69.0) | user (2026-12-16): "Bump the version to 1.64, since this is all going in as one update. Once that is done, open the PR" |
| Convert pages stays: no removal | user (2026-12-16): "I'm not going to remove the convert pages screen." |
| Page slugs kept (`cic-accounts`, `cic-orgs`); only Knowledge got a new address `cic-knowledge` | built in phase 1 |
| Old email links `page=cic-accounts` open All accounts (shows Needs review tab with count); new emails link `&tab=pending` | built in phase 1 |
| Home's "My tasks" section, the calendar name "My tasks · Careers & Industry", and the public "Student portfolios" heading stay | personal / stored staff-editable wording |
| `CIC_HTACCESS_REV` raised 1 → 2 (the rules' comment now names Settings › Accounts) | the file's own rule: raise it with any change |
| Phase 2: Jobs menu `cic-jobs` (the job board settings' old address): Saved, New prospects (Manage relationships; drawn by the Relationships app), Settings (every Administrator) | user approved the plan ("Approve") |
| Phase 2: old Saved jobs addresses redirect to Jobs › Saved; `&seg=employers` to Jobs › New prospects; Settings › Job board feed → Jobs › Settings | built |
| Phase 2: no count badge on New prospects | left out on purpose |
| Phase 3: one screen Site Content › Pathways (`cic-pathways`, `edit_posts`), by major (Industrial Design first, as the public page; the mockup showed Graphic Design first), tabs Pathways and Role Titles / Industries; Move up/down; Show Role Titles; + Add a Role Title here | user: "Approved" (the mockup) |
| Phase 3: plain `edit.php?post_type=ci_pathway|ci_role|ci_industry` redirect to the screen; with more in the address (Trash, search) the list stays | so the Trash and its Undo still work |
| Phase 4: staff can't edit imported text, but can Hide from the board (Show on the board undoes it) | user: "Approve as recommended" (spec decision 1) |
| Phase 4: partner jobs are listed on Jobs › Active with a Partner label linking to Partners › Proposals, not copied into `ci_job` | spec decision 2 |
| Phase 4: Closed jobs are kept (for phase 5 Trends); no personal data; removed on uninstall with "delete data" | spec decision 3 |
| Phase 4: no per-record "last seen" meta (saves N writes per import); the post title is a label only, everything reads meta `cic_job` | built; differs from the spec on purpose, reported |
| Phase 5 spec `docs/superpowers/specs/2026-12-15-application-tracking-and-trends-design.md` | approved 2026-12-15 |
| Phase 5 decision 1: staff see names, stage and date; never the notes | user: "Agree" |
| Phase 5 decision 2: don't tell students (no account-page line; privacy notice unchanged) | user: "Don't tell students anything." |
| Phase 5 decision 3: Trends reads the feed repo's report files (`reports/skills.json`, plus new `reports/timing.json` and `reports/pay.json` the feed's daily maintenance would commit), not WordPress's own `ci_job` records | user: "Agree" |
| Phase 5 decision 4: split into 5a (Application tracking) and 5b (Trends), each its own session and minor release | user: "Agree" |
| Phase 5 decision 5: both screens for every Administrator (`manage_options`) | user: "Agree" |
| Phase 5a: alumni (who keep their tracker) are listed too, marked Alum | built; the spec said "students"; reported |
| Phase 5b mockup `docs/superpowers/specs/2026-12-15-trends-mockup.html` | user: "Approve mockup" |
| Phase 5b: Skills reads a new `reports/skills-dashboard.json` (the rows the feed's Skills page embeds), not `reports/skills.json` (totals only, can't combine Program and Industry) | built; differs from decision 3's wording; as-built note added to the spec; reported |
| Phase 5b: the feed's "Build feed" Action writes and commits the three files (`scripts/trends_reports.py`), not the weekly maintenance, so they match each public build | built; reported |
| Phase 5b: read at most hourly, in the background (cron `cic_trends_read`) after a job import; Refresh feed now reads at once and now returns to Jobs › Settings (it went to the Dashboard before: `wp_get_referer()` ignores a form's own address) | built |
| Phase 5b: until the owner merges the feed change, all three views say they aren't available yet (the spec expected Skills to work) | follows from the new file |

## 7. Changed / rejected
- People → Accounts; Review queue → Needs review; Accounts tab → All accounts (first).
- Organizations menu → Partners; My tasks → Tasks; Jobs and proposals → Proposals; Knowledge tab → own Knowledge menu (`page=cic-knowledge`).
- Settings: Accounts and sign-in → Accounts; Team and access → Administration; Email → Emails. Advising: Hours and booking → Settings.
- Student Portfolios (admin collection) → Featured portfolios.
- Email notify group label → "Proposals to review".
- Old Knowledge redirect to `cic-knowledge` for everyone → Partners for anyone without Manage relationships.
- Partners › Saved jobs → Jobs › Saved and Jobs › New prospects; Settings › Job board feed → Jobs › Settings (phase 2).
- Site Content's Pathways, Role Titles and Industries menu items → one Pathways screen (phase 3).
- The job board read the GitHub feed (through its cached copy) → it reads jobs stored in WordPress, imported from each good read (phase 4). Jobs menu now opens on Active, not Saved.
- Phase 5 spec's recommended account-page line ("Industry Relations staff can see the roles and stages in your tracker, not your notes.") → rejected by the user.
- Trends computed from WordPress's `ci_job` records → rejected in favor of the feed repo's report files (decision 3).
- Skills from `reports/skills.json` (maintenance workflow) → `reports/skills-dashboard.json` (Build feed), phase 5b.
- Convert pages → removed (target menu) → the screen stays (user, 2026-12-16).
- Running the whole e2e suite locally for each phase → affected specs plus smoke; the full suite runs in CI (rule 13).
- Earlier (redesign): WordPress-default admin look → design system; Relationships page tabs → Organizations (now Partners) menu tabs; `cic_accounts_orgs` removed.

## 8. Data & facts (exact)
**Target menu (user's list; → = change)**
- Home
- People → Accounts: Accounts → All accounts; Review queue → Needs review; Invitations; Graduating
- Organizations → Partners: Organizations; Contacts; My tasks → Tasks; Jobs and proposals → Proposals; Knowledge → its own main menu; Saved jobs → under the new Jobs menu; Import and Export; Settings
- Jobs (new): Active (new); Closed (new); Saved (was Saved jobs); New Prospects (jobs from companies that aren't Organizations yet, with the option to add them, as Saved jobs does now); Application Tracking; Trends (dashboards modeled after Skills, Timing and Pay from design-job-board-feed); Settings (was Settings › Job board feed)
  - User: "this will require additional shaping, design, and building and will change how the job board currently works on public-facing pages, as it will pull in each job as a content piece and make the job board pull from those content pieces, rather than straight from the GitHub json feed by an embedded code snippet. Everything should look and function the same, but the content gets hosted in WordPress instead."
- Advising: Requests; Hours and booking → Settings
- Inquiries: Inbox; Settings
- Site Content: Overview, Pages; Student Portfolios → Featured Portfolios; Pathways, Role Titles, Industries → one consolidated Pathways dashboard; Majors, Menus, Site Messages, Page Snapshots; Convert pages → removed ("All pages have been converted, and all future pages will be built in this manner.")
- Reports: Reports; Activity Log
- Settings: Accounts and sign-in → Accounts; Team and access → Administration; Email → Emails; Job board feed → moves under Jobs; Analytics; Personal Data

**Repo and branch**
- Repo `JoeyHartz/careers-industry-wp`, path `/home/user/careers-industry-wp`, branch `claude/admiring-curie-sb61qr`.
- PR [JoeyHartz/careers-industry-wp#101](https://github.com/JoeyHartz/careers-industry-wp/pull/101) (redesign steps 1-4) merged 04:06 UTC 2026-12-15, merge commit `713bfa8`; VERSION 1.62.0 → 1.63.0 in `6fa58ec`; Release workflow for v1.63.0 started.
- Branch fast-forwarded to `713bfa8` before IA phase 1. Phase 1 commits (pushed, not in any PR): `454b412` (code), `8754f3d` (docs, tests), `178014d` (old Knowledge links → Partners without permission). Plus this handoff file's commit.
- Phase 1 would be version 1.64.0 (not bumped).
- Phase 2 commits (pushed): `cd0e603` (code, tests), `1d9d7b9` and `1dad4b5` (docs), `0440ad4` (fix: New prospects link 24px). Would be 1.65.0.
- Phase 3 commits (pushed): `453f683` (code, tests), `edd4369` (docs and the phase 4 spec draft). Would be 1.66.0.
- Phase 4 commits (pushed): `b9b4d6f4` (code, tests), `4707eff2` (fix: stored postings keep their backslashes; the post title is a label only), `5fd0c4a5` (docs). Would be 1.67.0.
- Phase 5 spec commits: `cb1d877` (draft), `f7259ed` (approved). Phase 5a commits (pushed to `claude/vibrant-lovelace-35ncm6`): `92485f2` (code, tests), `930e4cc` (docs). Would be 1.68.0.
- Phase 5b commits (pushed to `claude/zealous-volta-p5p9v8`): `6363609` (mockup), `ce44de8` (code, tests), `9759a99` (fix: a read of another repository doesn't count; robustness), `3c8ca6f` (docs). Would be 1.69.0.
- Feed repo `JoeyHartz/design-job-board-feed` (`/home/user/design-job-board-feed`), branch `claude/zealous-volta-p5p9v8`, commit `1779350`: `scripts/trends_reports.py`, `dashboard_data()` split out of `skills_report.py`, a Build feed step writing and committing `reports/skills-dashboard.json`, `timing.json`, `pay.json`, `tests/test_trends_reports.py`, README. Not merged: only the owner merges.

**Phase 1 results**
| Check | Result |
|---|---|
| Full e2e on a fresh site | 848 passed, 1 failed (`15-convert.spec.js:168`, Contact "Write to us" h2 off by 97 > 16 px), 35.8m |
| Spec 15 alone on a fresh site | 4 passed |
| Specs 06, 48, 49 after fixes | passed (49: 10 passed) |
| Earlier affected-spec run (16 specs) | 268 passed, 2 failed (06 Knowledge redirect, 48 tab index; both fixed), 9 did not run |
| `php dev/checks.php` | All 3869 checks passed |
| PHPCS | exit 0 |
| Docs | coverage 100% of 4423 files and functions; `npm run check` 40 passed, 1 skipped; agents 323 files |
- Step 4 (before IA): full suite 849 passed (31.8m).

**Phase 2 results**
| Check | Result |
|---|---|
| `php dev/checks.php` | All 3880 checks passed |
| PHPCS (changed files) | exit 0 |
| Affected specs 06, 07, 43, 45, 48, 49, 51 | 107 passed (5.7m) |
| Full e2e on a fresh site | 850 passed, 0 failed (36.1m) |
| Spec 48 after the fix | 18 passed |
| Docs | coverage 100% of 4424; `npm run check` exit 0 (180 unit tests; 40 passed, 1 skipped) |

**Phase 3 results**
| Check | Result |
|---|---|
| `php dev/checks.php` | All 3895 checks passed |
| PHPCS (changed files) | exit 0 |
| New spec 52 | 7 passed |
| Affected specs 06, 07, 37, 38, 39, 52 | 95 passed (4.2m) |
| Full e2e on a fresh site | 857 passed, 0 failed (34.6m) |
| Docs | coverage 100% of 4443; agents 325 files; `npm run check` exit 0 (180 unit tests; 40 passed, 1 skipped) |

**Phase 4 results**
| Check | Result |
|---|---|
| `php dev/checks.php` | All 3915 checks passed |
| PHPCS (plugin, and `ci-e2e.php`) | exit 0 |
| New spec 53 | 6 passed (and again after the last change to `ci-e2e.php`) |
| Affected specs 01, 06, 07-admin-look, 07-accessibility, 08, 40, 48, 51, 53 (before the slash fix) | 68 passed (5.1m) |
| Full e2e on a fresh site (after the slash fix) | 863 passed, 0 failed (37.2m) |
| Docs | coverage 100% of 4465; agents 328 files; `npm run check` exit 0 (180 unit tests; 40 passed, 1 skipped) |

**Phase 5a results**
| Check | Result |
|---|---|
| `php dev/checks.php` | All 3927 checks passed |
| PHPCS (changed plugin files) | exit 0 |
| New spec 54 | 8 passed |
| Affected specs 06, 07-admin-look, 48, 53, 54 | 44 passed (2.8m) |
| Full e2e on a fresh site | 871 passed, 0 failed (32.6m) |
| Docs | coverage 100% of 4485; agents 330 files; `npm run check` exit 0 (180 unit tests; 40 passed, 1 skipped) |

**Phase 5b results**
| Check | Result |
|---|---|
| Feed repo unit tests | 375 passed (full `unittest` suite) |
| `php dev/checks.php` | All 3960 checks passed |
| PHPCS (whole plugin) | exit 0 |
| New spec 55 | 13 passed; its branch-change test fails without the fix (checked) |
| Affected specs 06, 07-admin-look, 48, 53, 54, 55 + smoke 01-public (final code) | 60 passed (3.0m) |
| Full e2e | not run to the end: stopped at 131 passed, 1 failed (`15-convert.spec.js:168`, the known flaky one) when the user set rule 13; CI runs it |
| Docs | coverage 100% of 4521; agents 335 files; `npm run check` exit 0 (180 unit tests; 40 passed) |

**Test site**
- Docker at `localhost:8888` (`ci-e2e-wordpress-1`, `ci-e2e-db-1`; DB `wp`/`wp`, database `wordpress`). Admin password: [secret removed: re-enter it].
- If `docker info` fails: `(dockerd --registry-mirror=https://mirror.gcr.io > <scratchpad>/dockerd.log 2>&1 &)`, then `npm run e2e:start`. The mirror avoids Docker Hub's 429 rate limit, which blocked `e2e:start` in the phase 4 session.
- One spec: `npx playwright test --config tests/e2e/playwright.config.js <spec> --trace off --reporter=line > <scratchpad>/x.log 2>&1`. The full suite (~37 min, about 885 tests) runs in CI, not locally (rule 13). If `@playwright/test` is missing: `PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1 npm ci` (repo root; same for `docs/site`).

## 9. People, terms & names
- **People:** the owner (the user); Administrators; people with the Manage relationships permission (`cic_rel_can()`, user meta `cic_rel_manage`).
- **Terms:** "phase 1…5" = IA phases; "step 1…4" = finished redesign steps; "plain" = what an Administrator without Manage relationships sees; "the app" = the Relationships app.
- **Names in use (phase 2):** `cic_jobs_tabs()` / `cic_jobs_hub()` in `inc/admin-menu.php`; `CIC_REL_APP_TABS` = orgs, contacts, tasks, io; `cic_rel_app_here` loads on `toplevel_page_cic-jobs` for '', saved, prospects; `relationships.js` sets `R.savedSeg` from `tab`; `relationships-saved.js` `PROSPECTS` link.
- **Names in use (phase 4):** post type `ci_job` (private: no UI, REST or rewrites); meta `cic_job` (the posting, saved through `wp_slash`), `cic_job_key` (`cic_sj_key()`), `cic_job_state` (`active`/`closed`), `cic_job_first`, `cic_job_closed`, `cic_job_hidden`; `menu_order` = place in the feed. `inc/jobs-store.php`: `cic_jobs_import_plan` (pure), `cic_jobs_by_key`, `cic_jobs_stored`, `cic_jobs_import` (called by `cic_jobs_fetch` after each good network read; option `cic_jobs_import` = `{time, added, updated, closed, reopened, active}`), `cic_jobs_records($state)`, `cic_jobs_first_import`, `cic_jobs_active` (transient `cic_jobs_active`), `cic_jobs_state` (`ok`/`stale`/`failed`), action `cic_job_hide`. `inc/jobs-admin.php`: `CIC_JOBS_PER_PAGE` 50, `cic_jobs_filter` (pure), `cic_jobs_active_page`, `cic_jobs_closed_page`, `cic_jobs_list_page`. `inc/jobs.php`: `cic_jobs_import_line`, Settings row `#cic-jobs-import`. `cic_jobs_tabs` = active, closed, [saved, prospects with `cic_rel_can`], settings; `cic_rel_app_here` on Jobs only for `saved`/`prospects`. Test routes `jobs-import`, `jobs-list`, helper `ci_e2e_jobs_clear()`; spec `53-jobs-admin.spec.js`. Phase 5's Trends reads Active and Closed `ci_job` records (`cic_jobs_records()`, `cic_job_first`, `cic_job_closed`).
- **Names in use (phase 5a):** `inc/jobs-tracking.php`: pure `cic_track_stages`, `cic_track_entries` (no notes; unknown stage → applied), `cic_track_filter`, `cic_track_counts`, `cic_track_furthest`, `cic_track_by_job` (board `active`/`closed`/`partner`/`off`/`typed`), `cic_track_by_student`; `cic_track_people` (roles `ci_student`, `ci_alumni` with meta `cic_apps`), `cic_track_boards`, `cic_track_date`, `cic_jobs_tracking_page`. Tab `tracking` in `cic_jobs_tabs` (after prospects, before settings, every Administrator). Help tab "Application tracking". CSS `.cic-track-sum`, `.cic-track-views`, `.cic-track-who`, `.cic-track-table`. Test route `sj-seed` takes `apps` (students and others) and `name`, `program`, `year` (others). Spec `54-application-tracking.spec.js`. Tracker entry shape (`cic_apps`, saved by `POST /ci/v1/me/apps`): `id, key, title, company, link, stage (saved|applied|interview|offer|closed), date, notes`, at most 300.
- **Names in use (phase 5b):** `inc/jobs-trends.php`: `CIC_TRENDS_FILES` (skills → `reports/skills-dashboard.json`, timing, pay), `CIC_TRENDS_EVERY` (an hour); pure `cic_trends_base`, `cic_trends_valid`, `cic_trends_median`, `cic_trends_rows`, `cic_trends_choice`, `cic_trends_stat`, `cic_trends_skills`, `cic_trends_typical`, `cic_trends_timing`, `cic_trends_pay`, `cic_trends_money`, `cic_trends_days`, `cic_trends_month`; `cic_trends_read($force)` (options `cic_trends_<kind>` = `{time, base, data}`, `cic_trends_read` = `{time, base, ok, missing, failed}`), `cic_trends_due` (called by `cic_jobs_fetch`), `cic_trends_copy`, `cic_trends_last`, drawing `cic_trends_bars`/`_typical_bars`/`_grid`/`_tiles`/`_panel`/`_n`, `cic_trends_line` (Settings row `#cic-jobs-trends`), `cic_jobs_trends_page`. Tab `trends` after tracking. URL `&view=skills|timing|pay&program=ID|GD|UX&industry=<id>&kind=<name>`. Tokens `--cic-bar`, `--cic-bar-2`, `--cic-bar-3`, `--cic-heat-1..3`. Fixtures `tests/e2e/fixtures/trends/*.json`; stub switch option `ci_e2e_trends` (`down`, `missing`); routes `trends-read`, `trends-reset`; spec `55-trends.spec.js`.
- **Phase 5b facts (from its spec):** WordPress imports only `postings.json`'s 12 columns (no skills, industry, cycle, payDetail, postedAt). The feed repo (`/home/user/design-job-board-feed` when attached) commits `reports/skills.json` in `.github/workflows/maintenance.yml` (the `git add reports/skills.json …` step); `timing_data()` and `pay_data()` in `scripts/build_site.py` build the Timing and Pay data only inside the built site. Its dashboards: `scripts/skills_dashboard.html`, `site_timing.html`, `site_pay.html`. Thresholds in `config/board.json` `site.timing` (minForMedian 5, minForEmployerRow 3).
- **Names in use (phase 3):** `inc/pathways-admin.php`: `cic_pathways_page`, `cic_pw_admin_url`, `cic_pw_entries`, `cic_pw_pathways`, `cic_pw_move_order` (pure), action `cic_pathway_move`, `cic_pathways_lists_moved`; `cic_render_field` prefills a pick from `$_GET['cic_<key>']`; spec `52-pathways-admin.spec.js`.
- **Names in use (phase 1):**
  - `inc/admin-menu.php`: menus Accounts (`cic-accounts`), Partners (`cic-orgs`, `cic_orgs_hub` titled "Partners"), Knowledge (`cic-knowledge`, `cic_knowledge_hub`, only with `cic_rel_can()`); `cic_orgs_tabs()` order Organizations, Contacts, Tasks, Proposals, Saved jobs, Import and export, Settings; `cic_admin_moved()` maps `cic-relationships`/`cic-orgs` `knowledge` → `cic-knowledge`; `admin_init` sends `cic-knowledge` → `cic-orgs` without the permission; `$ours` menu order `cic-collections, cic-accounts, cic-orgs, cic-knowledge, cic-events, …`.
  - `inc/accounts/admin.php`: `cic_accounts_page()` default tab `all`; Needs review is `&tab=pending`. All `review_url` = `admin.php?page=cic-accounts&tab=pending`.
  - `inc/relationships/page.php`: `CIC_REL_APP_TABS` = orgs, contacts, tasks ("Tasks"), saved, io; `cic_rel_app_here` loads for `toplevel_page_cic-knowledge`.
  - JS: `relationships.js` start tab `knowledge` when `page=cic-knowledge`; `relationships-panel.js` `KP = 'admin.php?page=cic-knowledge'`.
  - `inc/collections.php`: `ci_portfolio` labels "Featured portfolios"/"Featured portfolio".
  - Specs: 49 uses `KNOW`, `KNOW_MENU`, `PARTNERS_MENU`; 06 checks 19 old addresses.
  - Reusable rename scripts were in the scratchpad (gone in a new chat).

## 10. Work state
| Item | Status | Version / location | Notes |
|---|---|---|---|
| Redesign steps 1-4 | done, merged | PR #101, v1.63.0 | — |
| IA phase 1: renames and moves | done, pushed | `454b412`, `8754f3d`, `178014d` | no PR yet; 1.64.0 when bumped |
| IA phase 2: Jobs menu fed by GitHub (Settings, Saved, New prospects) | done, pushed | `cd0e603`…`0440ad4` | 1.65.0 when bumped |
| IA phase 3: one Pathways screen | done, pushed | `453f683`, `edd4369` | 1.66.0 when bumped |
| IA phase 4: jobs stored in WordPress (Active/Closed; board reads them) | done, pushed | `b9b4d6f4`, `4707eff2`, `5fd0c4a5` + the commit with this file | spec `docs/superpowers/specs/2026-12-15-jobs-in-wordpress-design.md` (approved); 1.67.0 when bumped |
| IA phase 5 spec | approved | `docs/superpowers/specs/2026-12-15-application-tracking-and-trends-design.md` | split into 5a and 5b |
| IA phase 5a: Jobs › Application tracking | done, pushed | `92485f2`, `930e4cc` + the commit with this file | 1.68.0 when bumped |
| IA phase 5b: Jobs › Trends (Skills, Timing, Pay) | done, pushed | `6363609`, `ce44de8`, `9759a99`, `3c8ca6f` + the commit with this file; feed `1779350` | 1.69.0 when bumped; the owner must merge the feed change for figures to appear |
| Convert pages removal | dropped | — | user: "I'm not going to remove the convert pages screen." The screen stays |
| Known flaky | open | `15-convert.spec.js:168` | failed in full runs (phase 1, phase 5b's stopped run), passed alone |

## 11. Next steps
1. **Next action:** PR #102 is open (VERSION 1.64.0, one release for all phases). Ask whether to watch it. No IA phase is left. Phases 1-5b are built and pushed; the Convert pages removal was dropped by the user (the screen stays). Ask the user what's next: the pull request (rule 12: only when the user asks), version bumps (phases 1-5b would be 1.64.0-1.69.0, only when asked), or anything else.
2. Any work the user asks for: code → the affected specs plus smoke (rule 13) → docs routine (rule 1) → commit/push → report with exact numbers, then hand off (rule 11) if more work remains.

## 12. Open questions ⚠️
- Phase 5b: the owner merges the feed repo's change (`claude/zealous-volta-p5p9v8`, `1779350`) so Trends has figures; then the next Build feed run writes the three files. Only the owner merges.
- Smoke specs: the repo has no `.claude/project.md`; the user may want to name the smoke specs there (`/dev-skills:setup-project`).
- Pull request [JoeyHartz/careers-industry-wp#102](https://github.com/JoeyHartz/careers-industry-wp/pull/102) is open (all phases, VERSION 1.64.0 in `a222106`). Watching it, merging it and the feed repo's change are the user's call; never approve or merge.
- PRs: none until all phases are done (rule 12).

## 13. Re-attach checklist
- Nothing to attach. Everything is in the repository on branch `claude/zealous-volta-p5p9v8` (it holds every phase), including this file (`handoff-careers-industry-admin.md`). For the feed side, `JoeyHartz/design-job-board-feed` on the same branch name.

---
<sub>Audit: 13/13 sections · 13 rules · 22 corrections · 104 data points · secrets removed: yes · generated by active-memory</sub>
