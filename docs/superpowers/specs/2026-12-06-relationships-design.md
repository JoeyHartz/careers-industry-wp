# Partners, alumni and events on the website

Brief for Claude Code. Agreed in a design session with Joey Hartz on 2026-12-06.

## Goal

Make the Careers & Industry website the School's one system for its relationships and events, so the work survives a change of staff. Every organization, every person the program works with (alumni included), every touchpoint, follow-up and event plan lives on the site, behind staff permissions, in `careers-industry-core`.

**For:** Claude Code, working in `JoeyHartz/careers-industry-wp`. Read `AGENTS.md` first and follow it: `CONTEXT.md`'s words, and every code change updates the docs in the same pull request.

**What this replaces:**

- The partner and alumni CRM in Joey's Operating System (a Claude artifact). Its Partners and Alumni tabs, partner-linked tasks, event templates and planning reminders move here. The OS keeps only Joey's own tasks, ideas and projects.
- The earlier brief "Connecting the Operating System, IR&C website and Design Job Board". Its Cloudflare move, shared `orgId`, sync routes, job data API and Claude connector are all dropped.

**Not in scope:** the Design Job Board (it stays on GitHub as it is; the site keeps reading its feed), a Claude connector, page analytics, and the shared Pathways and Industries taxonomy (parked for later).

## Design

Phase 10: Staff knowledge pages.

- Users and jobs:
  - Staff: Functional: write down how something is done, a policy or what happened at an event, and find it again by search, from the Event or from the Organization. Emotional: confident that what they know survives when someone leaves. Social: a new staff member gets up to speed without asking around.
- Last time:
  - Staff: before an Expo, a staff member went looking for last year's wrap-up and its "what to change next time" notes. They were in a Notion page or an email thread, not beside the Event, and someone who joined later couldn't find them at all.
- Motive: keep what the program knows on the site, beside the Events and Organizations it's about, instead of in personal docs.
- Triggered now by: the relationships program reaching phase 10, its last build phase.
- Must not change:
  - The Event edit screen and its Plan box (knowledge pages only add a list beside it).
  - The Organization panel's existing folds, and the six existing Relationships tabs.
  - WordPress Pages and the block editor.
  - Every public page, feed, sitemap and REST answer for everything else.
- Success measure: on the day it ships, a knowledge page can't be reached signed out or by any account without Manage relationships: not by its address, the site's `?s=` search, RSS feeds, `/wp-json/`, sitemaps or the admin. Staff reach an Event's wrap-up from that Event, and an Organization's pages from its panel, in one click. Read by tests of each route and by staff spot-checking one Event and one Organization.
- Flow:
  1. Relationships › Knowledge (a seventh tab, `&tab=knowledge`): a search box over titles, the full text and linked Event and Organization names, which updates as staff type; segments with counts (All, How-to, Policy, Event wrap-up); Add a page; and rows with the title, its kind, its linked Events and Organizations, and "Updated {date} by {name}".
  2. Opening a row replaces the list with the page, kept in the address (`#kn-{id}`): "All knowledge pages", the title, kind and updated line, Edit and Delete, the text, then "Linked to". Back to the list returns focus to that row, marked as the current one.
  3. Add a page and Edit use one form at the tab's width: Title, Kind (How-to, Policy or Event wrap-up, exactly one), Text, Events and Organizations (any number of each). Save page saves with a button; Cancel goes back.
  4. A "Knowledge pages" fold on each linked Organization's panel, and a list on each linked Event's edit screen, open the page in the tab; each has Add a page with that Event or Organization filled in.
- States:
  - Empty: "No knowledge pages yet." with Add a page; in the fold, "No knowledge pages about this Organization yet."
  - Loading: the Relationships page's existing loading line.
  - Error: a refused save keeps what was typed and shows its message under its field.
  - Partial: a linked Event or Organization that was deleted reads "a deleted Event" or "a deleted Organization".
  - Full: newest updated first, 25 rows then Show more; a long page scrolls in the reading view.
  - No permission: without Manage relationships the tab, the fold, the Event list and the routes don't exist.
  - Phone: the tab, the page and the form work at 320 CSS px.
  - Text: plain, with light formatting: a blank line starts a paragraph, a line starting `## ` is a heading, `- ` a list item, and web addresses become links; stored as typed and escaped when shown. Images and tables are parked.
  - Deleting: permanent, confirmed and logged.
  - History: no earlier versions are kept, only "Updated {date} by {name}"; version history is parked.
- Components:
  - careers-industry-core/assets/relationships.js (tabs, segments with counts, search, Show more, the loading and count lines): reused
  - careers-industry-core/assets/relationships-panel.js (folds, kept open in cicRelFolds): reused, for the Knowledge pages fold
  - careers-industry-core/inc/relationships/admin.php (`cic_plan_box()`, the Plan box's sidebar list on the Event edit screen): reused, as the pattern for the Event's list of pages
  - WordPress admin buttons, notices and the confirm before deleting: reused
  - The reading view: new. Why it's not enough: rows and folds on the Relationships page show one-line summaries; nothing shows long text.
  - The light-formatting renderer: new. Why it's not enough: every staff text on the page is shown literally.
  - A picker for several Events and Organizations: new. Why it's not enough: the task form's Event and Organization selects take one of each.
- Prototype: Winner A (list, then the page), with B's marked current row. Why: yes to all, take your recommended answers: A has the fewest findings, one layout at every width, and full width to read and write; B's marked current row when coming back to the list; and a page kept in the address. Kept on: prototype/knowledge-tab at 80104f6, pushed to origin
- Critique rounds:
  - Round 1 (prototype/knowledge-tab variants A list, then the page, B list beside the page, C page in the side panel): P1 A, B, C: the "Saved." status line is created with its text already in it, so it may not be announced; P1 C: Tab leaves the aria-modal panel for the page footer behind the scrim; P2 C: a page's Organizations open a panel over the page's panel; P2 C: the editor sits in a 560px panel with Save below the fold; P2 B: compact rows drop the linked Events and Organizations; P3 A: search and segment are lost on reload. Owner's answers: yes, keep an open page in the address (`&tab=knowledge#kn-12`); A wins with B's marked current row

## Decisions already made

Joey settled these in a design review. Don't reopen them. If the code makes one impossible, make a ruling, record it in the session's ledger and the progress log, and flag it in the pull request.

**Structure**

- Every new function is a module folder under `careers-industry-core/inc/` (like `accounts/`, `expo/`, `reviews/`), with its own on/off switch in Settings. No new plugins, no new repo.
- A new permission, **Manage relationships**, controls who sees Organizations' relationship data, Contacts, touchpoints, notes and staff tasks. It's given per person in Settings › Permissions; Administrators don't get it automatically.

**Organizations**

- The `ci_org` record is called **Organization** (it already is in code). It gains a **Relationship**: Prospect, Engaged, Partner or Dormant.
- Partner is set automatically while the Organization has a Partnership level; it can't be chosen by hand. A Member signing up at a Prospect moves it to Engaged.
- Staff add Prospects from the admin (the existing Add organization screen) or from the job feed (phase 9). Prospects are unlisted, so nothing about them is public.

**Contacts**

- A **Contact** is any person the program has a relationship with: linked to one current Organization (past ones kept as history) or standing alone. Alumni are Contacts with class year and degree. Roles such as advisory committee membership are tags.
- Profile, touchpoints, tasks and notes are seen only with Manage relationships. A Contact is never public, never on the Alumni page or the directory, and gets no email because of being a Contact.
- From a Contact, staff can invite the person to sign up (using the existing invitations). When a Contact and an account connect, by invitation, an exact email match (automatic, staff told) or a near match staff confirm, the person owns their profile fields from then on; staff see them read-only. Values of staff's that differ at the moment of connecting are kept as a note to review. Touchpoints, tasks, notes and Relationship stay staff-only for good.
- Reviewers, Panelists and Exhibitor representatives are linked to a Contact (or one is created), and taking part is logged as a touchpoint.
- No Contact may be a current student: no future class year, and no Contact from a student account until it becomes an alumni account.
- Contacts are covered by the site's privacy export and Erasure, by email.

**Staff tasks and event plans**

- One kind of **staff task**, attached to an Event, an Organization or a Contact (or none). Assigned only to staff accounts. Relationship tasks can repeat (every N weeks or months, from the due date or from completion).
- **My tasks** lists everything due. Reminders: a Monday email of what's due and overdue, and one email the morning a task becomes overdue. Each staff member gets a private calendar link of their tasks to subscribe to in Outlook.
- **Event plan templates** are editable lists of steps (title, offset from the event date, owner, notes, checklist, links). Creating an Event or Expo from a template copies its steps into that Event's own editable plan. Steps the site can already verify (registration opened, Exhibitors confirmed, Reviewers confirmed) tick themselves. When a template changes, staff may choose "Apply to upcoming Events", which changes only steps not yet done.

**Import and export**

- CSV import for Organizations, Contacts, touchpoints and tasks, with a downloadable template per kind so Claude can fill one from a chat. A preview (added, updated, skipped, problems) before anything saves. Organizations match by email domain, then exact name; Contacts by email. Only empty fields are filled unless "Overwrite existing values" is ticked. Imports never delete, and each is written to the activity log. Alumni rows with no class year or a future one are refused.
- Export in the same columns.

**Other**

- Pay is required on jobs partners submit through the site: a range, a period (hourly or yearly) and a short benefits description. Jobs the job board finds aren't affected.
- A saved jobs report: totals per Organization and per posting, and which students saved which jobs, staff-only, on each Organization's staff page and as an admin report.
- An admin list of employers in the job feed that aren't Organizations yet, each with Add as prospect.
- **Staff knowledge pages:** private pages for how-tos, policies and event wrap-ups.

## How to work

Each phase is built with the dev-skills plugin, as `.claude/project.md` configures it: one session plans the phase, then coordinates a fresh subagent per task, a review after each task and a whole-branch review, then ships. The session itself writes no feature code; that keeps its context for coordination, so a phase fits in one 400k-token session. Where this section and `.claude/project.md` or a dev-skills skill differ, the config and the skill win.

**This brief is the spec.** It lives in the repo as `docs/superpowers/specs/2026-12-06-relationships-design.md`, with a cross-phase progress log beside it, `docs/superpowers/specs/2026-12-06-relationships-progress.md`, and the OS design reference in `docs/superpowers/specs/2026-12-06-relationships-os-reference/`. Every session reads `.claude/project.md`, `AGENTS.md`, this section and the whole log first. When the brief and a plan disagree, the brief wins; when the code and the brief disagree, the code is the truth (see Global constraints). Sessions run unattended: anything unclear becomes a Ruling, and a session stops only for one of `build`'s four stop conditions.

**Each session, in order:**

1. **Plan.** Call the Skill tool with `plan` for the phase. It writes `docs/superpowers/plans/<date>-relationships-phase-<N>-<name>.md` on a branch for the phase (never `main`), names this brief as its Spec, copies the brief's **Global constraints** word for word into its own, and lists the files each task touches. Look facts up in `docs/agents/` and with Explore subagents, not by reading whole source files.
2. **Build.** Call the Skill tool with `build` with that plan: one implementer per task, each task reviewed, the fix loop, a whole-branch `review`, then `verify`.
3. **Ship.** `build` hands the branch to `ship`, which opens the pull request, watches the checks, fixes failures, merges and sets the version as `.claude/project.md` says (merge: auto; versioning: size). Joey doesn't merge by hand.
4. **Hand off.** `build` adds this phase's entry to the progress log on the branch before shipping: what shipped, every Ruling, anything parked, and what the next phase should know. The build ledger isn't committed; the progress log is the record that lasts.
5. **Chain.** In a cloud session, the session then schedules the next step itself: a retro after each phase, then the next phase, until the last phase below is done.

**How to size tasks in a plan.** One task is one reviewable change: a data change, a REST route, a screen, an email. Each task:

- lists the exact files, functions, option and meta keys, routes, permission names and user-facing wording it creates or changes, so the implementer and the reviewer work from the same values;
- starts with failing checks in `dev/checks.php` (and an end-to-end spec in `tests/e2e/` where a screen or route is involved), then the code;
- **updates the documentation for exactly what it changed**: the page entries and walkthrough steps in `docs/site/src/content/docs/codebase/`, facts in `docs/site/src/data/facts/`, glossary and `CONTEXT.md` entries for new words, and `node scripts/stamp.mjs <page.mdx>` for each page it touched. The task reviewer checks the docs as part of spec compliance: a task whose docs don't describe its code isn't done.

**The plan's last task is the documentation close-out,** done once for the whole phase because its outputs are generated: `cd docs/site && npm run index && npm run coverage` until nothing is missing, orphan or stale; the prose sweep in `AGENTS.md` step 3 for every changed function and behaviour (overviews, other entries, tours, lessons, quizzes, `docs/*.md`, READMEs); `npm run agents`, committed; and `npm run check` passing. Run the full end-to-end suite here too.

**Models.** Mid-tier at minimum for implementers and task reviewers; the most capable model for tasks that need design judgment (the data model in phases 2 and 3, the Relationships page in phase 4, the plan-template logic in phase 7) and for every final review. The docs close-out can run on a mid-tier model.

**Patterns to follow.** `expo/` and `reviews/` are the closest existing modules. REST under `ci/v1`; emails through `cic_email_def` and the mail queue; scheduled work on the existing daily and hourly events; calendar files through `ics.php`; privacy through `privacy.php`'s exporters and erasers; permissions through `perms.php`. Name these in the plan's tasks so implementers don't rediscover them.

**If a session runs long.** If the controller's context passes about 70% before the final review, `build` finishes the task in progress, writes the log entry, and `ship` opens a draft pull request and stops. A new session resumes from that branch and the log entry.

## Domain words

Phase 2 adds these to `CONTEXT.md` and changes the entries they touch. Use them, spelled this way, in code comments, docs and the interface from then on.

| Word | Meaning | Changes to existing entries |
| --- | --- | --- |
| **Organization** | A company, nonprofit or public body the program has any relationship with, from first contact on. One record for life. | Replaces "Partner Organization" as the name of the record. Member, Listed, In the Strip, Table Registration, Exhibitor and the rest now refer to an Organization. |
| **Relationship** | Where things stand with an Organization: Prospect, Engaged, Partner or Dormant. | New. |
| **Prospect** | An Organization the program hopes to work with but hasn't yet. Never Listed. | New. |
| **Partner Organization** | An Organization whose Relationship is Partner, which it is exactly while it has a Partnership level. | Narrowed: it used to mean every Organization. |
| **Contact** | A person the program has a relationship with, who may or may not have an account. Staff-only. | New. Member's *Avoid* line lists "contact": reword it so a Member is a kind of account and a Contact the staff record about a person. |
| **Touchpoint** | One logged interaction with an Organization or Contact: date, kind, summary. Staff-only. | New. |
| **Staff task** | A to-do for a staff member, optionally attached to an Event, Organization or Contact, with a due date and reminders. | New. |
| **Event plan** / **Plan template** | An Event's or Expo's editable list of steps, and the reusable list it's copied from. | New. |

`inc/contact.php` already exists for something else; name the new module folder `inc/relationships/` and check the existing meaning of "contact" in `CONTEXT.md` and the code before writing.

## Phases

In order: each builds on the ones before. Phases 2 to 8, then the move from the OS below, are what retire the OS's CRM. Phase 10 is the last build phase. Every phase is one session and one pull request, and every "done when" includes the documentation steps in How to work.

1. **Pay on submitted jobs.** Make pay required on the job submission form and its REST route: a minimum and maximum (or one figure), a period (hourly or yearly) and a benefits description. Keep the existing free-text `cic_pay` readable for jobs already submitted; show the new fields wherever jobs show pay. Staff can still edit a job's pay in review.
   - Done when: a job can't be submitted without pay and period, the error says which field is missing, old jobs still show their pay, and the job feed carries the new fields.
2. **Organizations and the relationships module.** Create `inc/relationships/` with its Settings switch and the Manage relationships permission. Add Relationship to Organizations (Prospect, Engaged, Partner, Dormant), set Partner automatically from Partnership level, and move a Prospect to Engaged when a Member signs up there. Existing Organizations start as Partner if they have a Partnership level, otherwise Engaged. Make the domain-word changes and the docs sweep for the rename. Before planning, have an Explore subagent list every place that says Partner Organization in code, docs and CONTEXT.md, grouped by whether it means every organization or only partners, and split the rename tasks by area from that list.
   - Done when: the switch hides the whole module, only people with the permission see Relationship, a Prospect never appears on any public page, and no page, comment or doc still uses "Partner Organization" to mean every Organization.
3. **Contacts.** The Contact record: name, email, phone, LinkedIn, title, current Organization and past ones, tags, and for alumni class year and degree; address fields. Invite from a Contact; connect a Contact and an account by invitation, exact email match (automatic, staff told) or near match (staff confirm). After connecting, profile fields come from the account and show read-only; differing values become a note. Add Contacts to the privacy exporters and erasers. Refuse a Contact with a future class year or from a student account.
   - Done when: tests prove a Contact never appears publicly or in the directory, connecting keeps staff-only data from the person, an Erasure by email removes the Contact, and a student can't become one.
4. **Touchpoints and the Relationships page.** Touchpoints and notes on Organizations and Contacts. A staff Relationships page: Organizations and Contacts lists with search, filters (Relationship, kind, tags, class year) and a side panel per record that shows the profile, Members or linked Contacts, touchpoints, tasks and notes, with logging a touchpoint one click from the panel and the follow-up optional. Reuse the design of Joey's OS partner panel (reference files in `docs/superpowers/specs/2026-12-06-relationships-os-reference/; start with its README`).
   - Done when: Joey can find any Organization or Contact by name, email or employer in one search, edit details and contacts in place, and log a touchpoint without leaving the panel; tested on a phone width.
5. **Import and export.** CSV templates (Organizations, Contacts, touchpoints, staff tasks; tasks used from phase 6 on), the preview, matching, fill-empty or overwrite, the activity log entry, the alumni class-year refusals, and export in the same columns. Each template's header row is documented with every column's meaning and allowed values, so Claude can fill it from a chat.
   - Done when: an exported file re-imports with zero changes, a second import of the same file changes nothing, and nothing an import does can delete a record.
6. **Staff tasks.** Tasks attached to an Event, Organization or Contact (or none), assigned to staff accounts only, with optional repeats. My tasks, tasks on each record's panel, the Monday email, the overdue email, and a private per-person calendar link. Add tasks to the import template.
   - Done when: finishing a repeating task creates the next one once, the emails go only to the assigned person, and the calendar link works without signing in and can be reset.
7. **Event plans and templates.** Editable plan templates; creating an Event or Expo from one makes its own editable plan of staff tasks; steps the site can verify tick themselves; Apply to upcoming Events changes only steps not done.
   - Done when: changing a template never changes a finished step, and moving an Event's date moves its open steps by the same amount.
8. **People the site already knows.** Starting from the expo/ and reviews/ pages in docs/agents/, link Reviewers, Panelists and Exhibitor representatives to Contacts (suggest a match, or create one), and log their taking part as a touchpoint on the Contact and its Organization.
   - Done when: after a test Expo, every Exhibitor's Organization and every Reviewer's Contact has a touchpoint, with no duplicates on a second run.
9. **Saved jobs report and Add as prospect.** The report (totals per Organization and posting, and which students saved which jobs, staff-only) on each Organization's panel and as an admin report with CSV export. An admin list of employers in the job feed that match no Organization by domain or name, each with Add as prospect.
   - Done when: the report counts match the saved jobs data, it's visible only with Manage relationships, and adding a prospect removes it from the list.
10. **Staff knowledge pages.** Private pages for how-tos, policies and event wrap-ups, visible only to staff, searchable, linkable from Events and Organizations.
    - Done when: no knowledge page can be reached signed out or by a non-staff account, including through search, feeds and the REST API.

## After the build: move from the OS

This isn't a phase, so the chain ends at phase 10. Joey does it in a Claude chat, not a Claude Code session, once phases 2 to 8 are released. The chat exports the OS's partners, contacts, alumni, touchpoints, partner-linked tasks and event templates into the site's import templates (orgs, contacts, touchpoints, tasks and steps); Joey imports them, checks the counts, then the chat removes the OS's Partners and Alumni tabs (their data to Recently deleted).

Done when: every OS record is on the site or listed as deliberately left out, and the OS shows no partner data.

## Global constraints

Every phase plan copies this section verbatim into its Global Constraints, and every task review checks against it. Use the words in Domain words throughout.

- **Staff-only means staff-only.** Contacts, touchpoints, notes, Relationship, staff tasks, plans, knowledge pages and the saved jobs report are never on a public page, in a feed, in the public REST routes, in search or in an email to anyone but the assigned staff member. Tests check each, not just the screens.
- **Nothing public changes by accident.** Listed, In the Strip, the Employers and Community pages, Expo pages and the job feed look exactly as before for every existing Organization.
- **The person owns their own profile.** Once a Contact is connected to an account, staff can't edit the person's profile fields, and nothing staff-only is shown to them, including in their privacy export of their account (staff notes are the School's record; check `privacy.php`'s existing policy and follow it, flagging any conflict in the pull request).
- **No current students as Contacts**, and no student named in a touchpoint, task or note created by the site itself.
- **Nothing deletes on its own.** Imports, connecting, template updates and repeats never delete a record; deleting stays a deliberate staff action, logged.
- **Follow the repo.** `AGENTS.md`, `CONTEXT.md`'s words, the WordPress coding and security standards (escaped output, sanitized input, nonces on forms), and documentation in the same pull request. No Claude API calls and no new external services.
- **When the code and this brief disagree,** the code is the truth: don't bend the code to the brief. Make a ruling, record it in the ledger and the progress log, and flag it in the pull request for Joey.
