# active-memory handoff: Careers & Industry admin redesign

**Handoff #3** · 2026-12-15 · Lineage: #1 (2026-12-14): proposal written and approved; step 1 (navigation) and step 2 (admin design system, light and dark) built and pushed; #2 (2026-12-14/15): step 3 (one Organizations list, Contacts merged, linked record pages) built, tested (843/843 on a fresh site), documented and pushed; #3 (2026-12-15): step 4 (Home) built, PR #101 merged, v1.63.0 released; new information-architecture (IA) plan approved (5 phases); IA phase 1 (renames and moves) built, tested, documented and pushed

## 0. Instructions for Claude (read first)

You are continuing work from a previous chat. That chat is gone; this file is the complete context and the source of truth.

1. Read this whole file before replying.
2. Follow sections 3 (Style), 4 (Hard rules) and 5 (Corrections) in every reply, for the rest of this chat. They override your defaults.
3. Use the values in section 8 exactly. Never round, re-estimate, or "correct" them.
4. Do not suggest anything listed in section 7 (Changed / rejected) again unless the user brings it up.
5. Code word: None active. If the user types /amcodeword, start every reply with the phrase they choose (default "Yes Boss!").
6. Your first reply: at most 5 lines covering the goal, the current state, and the next step (section 11). Mention any files from section 13 that were not attached. Ask the questions in section 12 if there are any. End with "Ready to continue with <next step>?" Then wait for the user's go.

## 1. Mission
- **Goal:** Reorganize the WordPress dashboard (wp-admin) of the Careers & Industry website into the user's target information architecture (section 8, "Target menu"), in 5 approved phases, after the 4-step admin redesign (done).
- **User's words (IA request):** "I'd like to make some changes to the information architecture of the WordPress dashboard. See below for what I want it to look like - anything that should change is indicated by ->, followed by what it should be instead. Confirm the plan with me before making any changes."
- **Done looks like:** each phase built, tested (full e2e suite on a fresh site), documented per AGENTS.md, pushed; each phase is its own minor release; PR only when the user asks.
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
4. Push only to branch `claude/admiring-curie-sb61qr`. Do NOT create a pull request unless the user explicitly asks. Never approve or merge.
5. No model identifiers in commits, PRs or code. Commit messages end with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>` and `Claude-Session: <the session URL the new chat's system reminder gives>` (this chat: `https://claude.ai/code/session_01585vKPUisgsAj4gxSRpFbU`). PR bodies end with "🤖 Generated with [Claude Code](https://claude.com/claude-code)" and the session link.
6. A Stop hook requires everything committed and pushed at the end of each turn.
7. Keep the user's email private. Test site admin password is a secret: write "[secret removed]".
8. Never run any end-to-end test while the full suite is running. Run playwright only with `--config tests/e2e/playwright.config.js` and `--trace off`. Before a full run: `npm run e2e:stop && npm run e2e:start`.
9. Don't bump VERSION unless the user asks. Each IA phase is its own minor release.
10. "Confirm the plan with me before making any changes." (applies to new phases: mock up / spec first where the plan says so)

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
| Page slugs kept (`cic-accounts`, `cic-orgs`); only Knowledge got a new address `cic-knowledge` | built in phase 1 |
| Old email links `page=cic-accounts` open All accounts (shows Needs review tab with count); new emails link `&tab=pending` | built in phase 1 |
| Home's "My tasks" section, the calendar name "My tasks · Careers & Industry", and the public "Student portfolios" heading stay | personal / stored staff-editable wording |
| `CIC_HTACCESS_REV` raised 1 → 2 (the rules' comment now names Settings › Accounts) | the file's own rule: raise it with any change |

## 7. Changed / rejected
- People → Accounts; Review queue → Needs review; Accounts tab → All accounts (first).
- Organizations menu → Partners; My tasks → Tasks; Jobs and proposals → Proposals; Knowledge tab → own Knowledge menu (`page=cic-knowledge`).
- Settings: Accounts and sign-in → Accounts; Team and access → Administration; Email → Emails. Advising: Hours and booking → Settings.
- Student Portfolios (admin collection) → Featured portfolios.
- Email notify group label → "Proposals to review".
- Old Knowledge redirect to `cic-knowledge` for everyone → Partners for anyone without Manage relationships.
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

**Test site**
- Docker at `localhost:8888` (`ci-e2e-wordpress-1`, `ci-e2e-db-1`; DB `wp`/`wp`, database `wordpress`). Admin password: [secret removed: re-enter it].
- If `docker info` fails: `(dockerd > <scratchpad>/dockerd.log 2>&1 &)`, then `npm run e2e:start`.
- One spec: `npx playwright test --config tests/e2e/playwright.config.js <spec> --trace off --reporter=line > <scratchpad>/x.log 2>&1`. Full suite ~36 min, 849 tests.

## 9. People, terms & names
- **People:** the owner (the user); Administrators; people with the Manage relationships permission (`cic_rel_can()`, user meta `cic_rel_manage`).
- **Terms:** "phase 1…5" = IA phases; "step 1…4" = finished redesign steps; "plain" = what an Administrator without Manage relationships sees; "the app" = the Relationships app.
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
| IA phase 2: Jobs menu fed by GitHub (Settings, Saved, New prospects) | not started | — | — |
| IA phase 3: one Pathways screen | not started | — | mock it up for approval first |
| IA phase 4: jobs stored in WordPress (Active/Closed; board reads them) | not started | — | short spec first |
| IA phase 5: Application tracking, Trends | not started | — | needs read access to `design-job-board-feed` (use add_repo then) |
| Convert pages removal | waiting | — | only after user confirms live screen lists nothing |
| Known flaky | open | `15-convert.spec.js:168` | failed in full run, passed alone |

## 11. Next steps
1. **Next action:** get the user's answer to "Do you want me to open a pull request for phase 1?"; if yes, open it from `claude/admiring-curie-sb61qr` into `main` (PR body: phase 1 summary, exact test numbers, footer per rule 5) and ask whether to watch it.
2. Then, on the user's go, plan phase 2 (Jobs menu still fed by GitHub: Jobs › Settings from Settings › Job board feed, Saved from Partners › Saved jobs, New prospects) and confirm it before building.
3. Each phase: code → specs → full suite on a fresh site → docs routine (rule 1) → commit/push → report with exact numbers.

## 12. Open questions ⚠️
- Pending: "Do you want me to open a pull request for phase 1?" (buttons offered: "Open pull request" / "Start phase 2").
- Convert pages removal: waiting for the user to confirm the live Convert pages screen lists nothing.

## 13. Re-attach checklist
- Nothing to attach. Everything is in the repository on branch `claude/admiring-curie-sb61qr`, including this file (`handoff-careers-industry-admin.md`).

---
<sub>Audit: 13/13 sections · 10 rules · 11 corrections · 60 data points · secrets removed: yes · generated by active-memory</sub>
