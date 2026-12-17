# The Administrator's account dashboard catches up with Home

Status: approved by the owner on 2026-12-17
Progress log: docs/superpowers/specs/2026-12-17-account-dashboard-progress.md

## Goal

Industry Relations staff open their account page on the site (not the WordPress Dashboard) first thing each day to clear what's waiting. Today it misses what WordPress Home shows since the admin redesign: Inquiries not answered yet, Portfolio reviews and Table Registrations that need someone, every upcoming Event and the Expo, and their own Staff tasks due this week. Afterwards the account page's Overview shows the same Needs attention, Coming up and My tasks as Home, built from the same functions, so the two pages always agree.

## Approaches

- Shared data: split Home's Needs attention, Coming up and My tasks into functions that return data and functions that draw Home's HTML from it; `GET ci/v1/me/admin` returns the same data and `account.js` draws it in the account page's look — changes Home's code, so `51-home` has to keep passing.
- Copy into `dashboard.php`: add the missing sources to the account page's own functions and leave Home alone — less change, but a second copy of the same rules, which is how the two pages drifted.
- Embed Home's HTML in the account page — quickest, but brings WordPress admin markup and styles onto the public site and breaks the account page's look.
- Picked: Shared data — one function decides each count, wording and link, for both pages.

## Already built or rejected

- Already built: **WordPress Home** (admin redesign step 4, `docs/superpowers/specs/2026-12-14-admin-redesign-design.md`, "Step 4 as built"): `cic_home_attention()`, `cic_home_coming_rows()`, `cic_home_coming()`, `cic_home_tasks()` and `cic_dashboard_health()` in `careers-industry-core/inc/admin-menu.php`, spec `51-home`. Reused as the source of the account page's new lists.
- Already built: **the account dashboard** (`careers-industry/assets/js/account.js` `adminTab()`, data from `careers-industry-core/inc/accounts/dashboard.php`, route `GET ci/v1/me/admin`): tabs Overview, To review, Advising & inquiries, Event sign-ups, Students and Shortcuts. It already shares `cic_dash_queue()` and `cic_dash_advising()` with Home. Kept; only the parts named below change.
- Already rejected (this session): **health checks on the account page** ("Is everything working?"). The owner left them on Home: they read the advising calendar over the network on each load, and fixes happen in WordPress.
- Already rejected (this session): **new tabs** for Portfolio reviews, Expo or Tasks on the account page; their cards open the WordPress screens.

## Design

- Users and jobs:
  - Administrator (Industry Relations staff): Functional: see everything waiting for them and everything coming up, and start on the oldest item. Emotional: confident nothing is slipping. Social: none.
- Last time: none recorded.
- Motive: daily triage from the site, without opening WordPress first.
- Triggered now by: Home was redesigned on 2026-12-15 and the account page was not.
- Must not change:
  - The tabs and their order: Overview, To review, Advising & inquiries, Event sign-ups, Students, Shortcuts.
  - The hero's Accounts and WordPress dashboard buttons.
  - Needs your decision, Accounts, Measures of success, Recent activity and Shortcuts on Overview, and the To review, Event sign-ups (apart from Decision 9), Students and Shortcuts tabs.
  - WordPress Home's output: the same cards, rows, wording and links as before.
- Success measure: none set (owner's judgment on the pull request preview). Signal: none. If it falls: n/a.
- Flow:
  1. The Administrator opens their account page; Overview loads (known).
  2. They read the Needs attention tiles and open one: To review opens the To review tab; Advising Requests and New Inquiries open the Advising & inquiries tab; Portfolio reviews and Table Registrations open Home's WordPress screens (Decision 10) (known).
  3. They start on the oldest item in Needs your decision, or open an item in Coming up or My tasks (known).
  - Arrives from the header's account button or a link to `/account/`: lands on Overview; Back goes to the previous page.
- States:
  - Overview (page): one job, to show what needs the Administrator today.
    - Loading: overview.loading: "Loading the dashboard…" (unchanged).
    - Error: overview.error: the existing "The dashboard didn’t load." banner with Try again (unchanged).
    - Ready: overview.ready: in order, (1) the Needs attention tiles; (2) two columns, Needs your decision and Coming up; (3) My tasks, full width, only with Manage relationships; (4) two columns, Accounts and Measures of success; (5) Recent activity; (6) Shortcuts.
  - Needs attention (tiles): To review, Advising Requests and New Inquiries always; Portfolio reviews only while a Review Event is coming up; Table Registrations only while there is a current Expo (Home's rules).
    - Ready: a tile with something waiting has an orange edge, like Home's `is-due` card (Decision 13).
    - Empty: a tile with 0 shows Home's "All caught up" line and isn't highlighted.
  - Coming up (list): at most 8 rows, earliest first: Published Events (with their people count when counted, and "Review Event" when they have one), the current Expo, and Advising appointments confirmed for the next three weeks. Each opens its own screen. "All events" link under it.
    - Empty: coming.empty: Home's wording, "No Events, Expo or Advising appointments coming up.", with the All events link.
  - My tasks (list): the Administrator's open Staff tasks overdue or due in the next 7 days, soonest first, at most 6, each with its due line and pill (overdue orange, today navy, later grey: Decision 13) and linking to its row in Partners › Tasks (Decision 12), then "All my tasks" (with "({n} due)" when more than 6).
    - Empty: tasks.empty: Home's wording, "Nothing due this week.", with the All my tasks link.
    - No permission: hidden for Administrators without Manage relationships.
  - Recent inquiries (list, on the Advising & inquiries tab): up to 8 rows: every New inquiry first, oldest first, then the newest answered ones; New rows carry a `New` pill. Intro: "{n} not answered yet. Replies go by email; these open the full message." (Decision 11).
    - Empty: unchanged, "No inquiries yet."
- Components:
  - `stat()` in `account.js` (the account page's tiles): reused for the Needs attention tiles.
  - `.ac-item` rows, `sec()`, `empty()`, `.ac-two` in `account.js`: reused for Coming up and My tasks.
  - `.ac-pill` (account page pills): reused for the task due pills and the New pill on inquiries.
- Prototype: declined by the owner
- Critique rounds: none

## Decisions already made

1. **Same lists as Home.** The account page's Overview shows WordPress Home's Needs attention, Coming up and My tasks, built from the same functions, so counts, wording and links can't drift apart.
2. **Shared data functions.** Home's three sections are split so one function returns each section's data and Home draws its HTML from that data. Home's output doesn't change.
3. **Overview only.** Needs attention replaces the four totals at the top of Overview (To review, Advising requests, Inquiries, Event sign-ups). Coming up replaces This week. No new tabs.
4. **Needs your decision stays** on Overview, beside Coming up: the five oldest items, each with Review.
5. **My tasks follows Home's rule:** shown only to Administrators with Manage relationships (`cic_rel_can()`); without it, the route sends no tasks.
6. **Inquiries count the New ones.** The account page counts Inquiries not answered yet (`cic_inq_new_count()`), as Home does, instead of every inquiry from the last 30 days. The Advising & inquiries tab's Recent inquiries lists New ones first.
7. **No health checks on the account page.** "Is everything working?" stays on Home only.
8. **Fix: "Employer Partner" and "Community Partner"** in the review queue's labels (`cic_dash_role_label()`), with a capital P like everywhere else. Code note `dash-role-labels-lowercase-partner` becomes fixed.
9. **Fix: an Event whose sign-ups were all cancelled leaves the Event sign-ups tab.** `cic_dash_events()` lists only Events with at least one confirmed or waiting sign-up. Code note `dash-events-lists-all-cancelled` becomes fixed.
10. **Tiles open the page's own tab where one exists.** To review → `#review`; Advising Requests and New Inquiries → `#advising`; Portfolio reviews and Table Registrations → Home's WordPress screens. The shared data carries both a tab key (empty when there's none) and Home's WordPress link; Home uses the link.
11. **Recent inquiries:** up to 8 rows: every New inquiry first, oldest first (the longest waiting gets a reply first), then the newest answered ones. New rows carry a `New` pill. The intro reads "{n} not answered yet. Replies go by email; these open the full message." The 30-day count (`month`) goes.
12. **Task rows link on the account page.** Each opens its row in Partners › Tasks (`admin.php?page=cic-orgs&tab=tasks#task-{id}`, the form `careers-industry-core/inc/relationships/task-feed.php` already uses). Home's task rows stay plain text.
13. **Urgency look, from the account page's existing pills:** overdue `.ac-pill.pending` (orange), due today `.ac-pill.confirmed` (navy), later `.ac-pill.closed` (grey). A Needs attention tile with something waiting gets an orange edge. Contrast passes WCAG 2.2 AA in light and dark.

## Builder's calls

1. The names of the new data functions and the shape of each row in the route's response, as long as Home and the route call the same function for each section.
2. Whether the Needs attention tiles have a visible "Needs attention" heading or a screen-reader one, as long as the section has a heading.

## Anti-goals

1. No health checks, and no network calls (the advising calendar, the job feed) added to `GET ci/v1/me/admin`.
2. No actions on the account page that aren't there today (no approving, replying or checking off tasks in place); every new row links to the screen that already does it.
3. No change to what WordPress Home shows.
4. No new tabs, and no change to the Students or Shortcuts tabs.

## How to work

Owner's rules for this program (2026-12-17): **one pull request for the whole program, opened at the end; chain on; each phase in its own new session, run unattended.**

- Branch: every phase works on `claude/affectionate-darwin-whfndl`, which holds this brief and its progress log. Each phase session checks it out, commits there and pushes there. No phase opens a pull request except the last.
- Each phase is one session. In order:

1. **Plan.** Call the Skill tool with `plan` for the phase. The plan names this brief as its Spec, copies Global constraints word for word, and reads the progress log's "For the next phase" first. Plan review is skipped for this program (unattended, owner's rule): commit the plan to the branch.
2. **Build.** Call the Skill tool with `build` with the plan. Subagents write the code; the session coordinates, reviews and verifies.
3. **Finish a phase that isn't the last.** Write the progress log entry with Status DONE and push the branch. Don't call ship and don't open a pull request. Then, chain on: start the next phase in a new session (`create_session`, `source_revision` and `outcome_branch` both `claude/affectionate-darwin-whfndl`) with a kickoff naming this brief and the phase number, and end with build's status line.
4. **Finish the last phase.** Write its progress log entry; build calls ship, which opens one pull request for the whole program from `claude/affectionate-darwin-whfndl` to `main`, titled `Account dashboard: Home's lists on the Administrator's account page`, watches the checks and merges (config: Merge auto); end with build's status line, alone on the last line.

Sizing: one task is one reviewable change (a data change, a route, a screen, an email). Each task lists the exact names, keys, routes and wording it creates, starts with a failing check, and updates the docs for what it changed.

If a session runs long: past about 70% of the context before the final review, finish the task in progress, bring the progress log entry up to date (build already writes it after each task, with its Resume block), push the branch, and start a new session for the same phase (as in step 3), so it resumes from the log. No draft pull request.

## Domain words

None new. The program uses existing glossary words: Advising Request, Inquiry, Review Event, Table Registration, Staff task, Event, Published.

## Phases

In order; each builds on the ones before.

1. **Home's lists on the account page's Overview.** Split `cic_home_attention()`, `cic_home_coming()` and `cic_home_tasks()` (`careers-industry-core/inc/admin-menu.php`) into data functions and Home's drawing (`cic_home_coming_rows()` already returns data), with each tile's tab key (Decision 10) and each task's link (Decision 12) in the data. Add `attention`, `coming` and `tasks` to `GET ci/v1/me/admin` (`careers-industry-core/inc/accounts/dashboard.php`), with `tasks` only for `cic_rel_can()`. Redraw Overview in `careers-industry/assets/js/account.js` `adminTab()` as the Design's states say, with the looks of Decision 13. Add end-to-end coverage of the account page's Overview (no spec covers it today) and keep `51-home` passing unchanged.
   - Done when: on the pull request preview, an Administrator with Manage relationships sees on their account page's Overview the same tiles with the same numbers as WordPress Home's Needs attention, the same rows as Home's Coming up, and the same My tasks, each task opening its row in Partners › Tasks; an Administrator without Manage relationships sees no My tasks; and the full end-to-end suite passes.
2. **Inquiries and the two fixes.** Change `cic_dash_inquiries()` and the route's `inquiries` to the New count and Decision 11's list, and redraw Recent inquiries on the Advising & inquiries tab. Fix Decisions 8 and 9 and mark their code notes fixed. Add end-to-end checks for the inquiry order and the New pill, the capital P, and an all-cancelled Event leaving the Event sign-ups tab.
   - Done when: on the pull request preview, the Advising & inquiries tab lists New inquiries first, oldest first, each with a New pill, under "{n} not answered yet…" with the same number as Home's New Inquiries; new partner accounts in the To review queue read "Employer Partner" and "Community Partner"; an Event whose sign-ups were all cancelled isn't on the Event sign-ups tab; and the full end-to-end suite passes.

## Global constraints

1. Every new or changed string a visitor reads follows `docs/voice.md`; strings shared with Home keep Home's wording.
2. WordPress Home's HTML, wording and links stay as they are; `51-home` passes without changes to its assertions.
3. `GET ci/v1/me/admin` stays Administrators only (`manage_options`), makes no network calls, and sends Staff tasks only to people with Manage relationships.
4. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").
5. WCAG 2.2 AA: every new section has a heading; tiles and rows are links with names that say where they go.
