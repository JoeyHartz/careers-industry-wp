# Relationships phase 6: Staff tasks. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff with Manage relationships keep one kind of staff task, attached to an Event, an Organization or a Contact (or none), assigned to a staff account, optionally repeating. They see their tasks under My tasks and on each record's panel, get a Monday email of what's due and one email the morning a task becomes overdue, subscribe to a private calendar link of their tasks, and can import and export tasks as CSV. Finishing a repeating task creates the next one once; the emails go only to the assigned person; the calendar link works without signing in and can be reset.

**Architecture:**
- A new private post type `ci_task` in `careers-industry-core/inc/relationships/tasks.php`, registered like `ci_touchpoint`, with pure rules (cleaning, the next due date, labels) run for real in `dev/checks.php`, and writers that every screen, route, email and import go through.
- Routes under `ci/v1/rel/tasks…` in `rest.php`; panel and index data gain tasks. Screens: a "My tasks" tab on the Relationships page (new script `relationships-tasks.js`), a Tasks fold, "Add task" and the optional follow-up on the side panel, the "Open tasks" segment, and a staff-only Tasks box on the Event edit screen.
- Emails in `task-mail.php`: two `cic_email_def` definitions, sent through `cic_email_queue()` by `cic_task_tick( int $now )`, which runs on the existing `cic_acct_daily` event (7 a.m. Chicago). Send-once stamps in meta.
- The calendar link in `task-feed.php`: a per-person token in user meta, served on `parse_request` from `/?cic_tasks={uid}-{token}`, built with `inc/events/calendar.php`'s `cic_event_cal_entry()` and `cic_event_cal_text()`, sent `no-store, private`.
- The import gains a fourth kind, `tasks`, through phase 5's single places (`cic_imp_columns()`, `cic_imp_values()`, `cic_imp_ids()`, a planner, `cic_imp_write()`).

**Tech Stack:** PHP (plugin `careers-industry-core`), vanilla JS and CSS in `careers-industry-core/assets/`, `dev/checks.php` with `dev/wp_shim.php` (`lift()`, `fn_calls()`, `js_fn_src()`, `js_run()`), Playwright in Docker (`tests/e2e`), the Learn docs site (`docs/site`).

**Spec:** [`docs/superpowers/specs/2026-12-06-relationships-design.md`](../specs/2026-12-06-relationships-design.md), "Staff tasks and event plans", phase 6 and Global constraints. Progress log: [`2026-12-06-relationships-progress.md`](../specs/2026-12-06-relationships-progress.md) (read phases 4 and 5's "For the next phase").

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
  - Files: `careers-industry-core/inc/relationships/tasks.php` (Task 1), `task-mail.php` (Task 5), `task-feed.php` (Task 6); `careers-industry-core/assets/relationships-tasks.js` (Task 4), handle `cic-relationships-tasks`, depending on `cic-relationships`, versioned with `CIC_VERSION`, enqueued in `cic_rel_page_assets()` after the panel script. Styles go in `relationships.css`.
  - The module loop in `careers-industry-core.php` grows, never naming a file that doesn't exist yet: Task 1 adds `tasks` after `touchpoints`; Task 5 adds `task-mail` after `tasks`; Task 6 adds `task-feed` after `task-mail`. Final: `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'tasks', 'task-mail', 'task-feed', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' ]`. Update both loop pins in `dev/checks.php` and `inc/relationships/index.mdx` each time.
  - Post type `ci_task`, registered exactly as `ci_touchpoint` is in `cic_tp_register()` (private, `show_ui` false, `delete_with_user` false, `can_export` false, `map_meta_cap` true, every primitive capability `cic_manage_relationships`), capability type `[ 'cic_task', 'cic_tasks' ]`, labels "Staff tasks"/"Staff task", `supports` `[ 'title', 'editor', 'author' ]`. Status always `publish`. `CIC_WIPE_POST_TYPES` gains `ci_task`.
  - Storage: `post_title` the task ("Task", at most 200 characters, cut); `post_content` the notes (through `cic_tp_text()`, at most 5,000); `post_author` who created it. Post meta:
    - `cic_task_due`: `Y-m-d`, or absent for no due date;
    - `cic_task_owner`: the assigned user ID;
    - `cic_task_status`: `open` or `done`; `cic_task_done_on` (`Y-m-d`) and `cic_task_done_by` (user ID) while done;
    - `cic_task_event` (`ci_event` ID), `cic_task_org` (`ci_org` ID), `cic_task_contact` (`ci_contact` ID): each absent or one ID;
    - `cic_task_repeat`: absent, or `[ 'every' => 1..52, 'unit' => 'week'|'month', 'from' => 'due'|'done', 'day' => 1..31 ]` (`day` is the day of the month of the first due date, kept so monthly repeats don't drift);
    - `cic_task_next`: the ID of the task a repeat created; `cic_task_series`: the first task's ID;
    - `cic_task_overdue_mailed`: the due date an overdue email was sent for.
  - User meta: `cic_task_week_mailed` (the ISO week `o-\WW` a Monday email was sent for); `cic_task_feed` (the calendar token, 32 characters from `wp_generate_password( 32, false )`).
  - Staff (who can be assigned, who gets emails, whose link works): an account for which `cic_rel_can( $uid )` is true. `cic_task_staff(): array` lists them as `[ [ 'id' => int, 'name' => display_name ] ]`, ordered by name (filter `cic_rel_admins()` with `cic_rel_can()`).
  - Activity log action `task_deleted`, detail the task's title, subject the task's Organization, else its Contact, else 0; added to `CIC_LOG_ORG_ACTIONS` and `CIC_LOG_REL_ACTIONS` (update the check that pins it exactly), label "Staff task deleted", and the activity log's Filter list.
  - REST routes, all `ci/v1`, all with `'permission_callback' => 'cic_rel_rest_can'`, answered through `cic_rel_private()`, args through `cic_rel_args()`:
    - `GET rel/tasks` with `who` (`me` default, `all`, `none`, or a user ID as digits) and `event` (int) → `{ open: [ row ], done: [ row ] }`. `open` is sorted by due date (no due date last), then ID; `done` holds tasks done in the last 30 days, newest first, at most 50. `none` means open tasks whose owner isn't staff any more.
    - `POST rel/tasks`: create. Body `title`, `due`, `owner` (int, default the signed-in person), `notes`, `repeat_unit` (`''`, `week`, `month`), `repeat_every` (int), `repeat_from` (`due`, `done`), `event`, `org`, `contact` (ints), and optionally `from`/`from_id` as touchpoints take them. Answers 201 with the panel when `from` is given, else `{ task: row }`.
    - `POST rel/tasks/(?P<id>\d+)`: change any of the create keys, plus `status` (`open`, `done`). Each key changes only when present. Answers the panel when `from` is given, else `{ task: row, next: row|null }`.
    - `DELETE rel/tasks/(?P<id>\d+)`: answers the panel when `from` is given, else `{ deleted: true }`.
    - `GET rel/tasks/feed` → `{ url }`, making the token if there is none; `POST rel/tasks/feed` → `{ url }` with a new token (Task 6).
    - `POST rel/touchpoints` gains optional `task_title` and `task_due` (Task 3).
  - A task row: `{ id, title, due, status, doneOn, overdue, owner, ownerName, ownerOk, notes, repeat: null|{ every, unit, from }, repeatLabel, event, eventName, eventDate, eventEdit, org, orgName, contact, contactName, by, next }`. `ownerName` and `by` are display names, or "A former staff member" when the account is gone (`cic_tp_by()`); `ownerOk` is `cic_rel_can( owner )`; names of gone records are "a deleted Event", "a deleted Organization", "a deleted Contact"; `eventDate` is the Event's start as `Y-m-d` in `cic_ev_tz()` or `''`; `eventEdit` its edit-screen URL; `overdue` is open with a due date before today.
  - Panel shapes (phase 4's) gain `tasks: [ row ]`: open tasks about that record, then those done in the last 30 days. Index rows (`orgs` and `contacts`) gain `tasks`, the count of open tasks about them. `window.cicRel` gains `me` (the signed-in user ID), `staff` (`cic_task_staff()`), `events` (`cic_task_events()`) and `feed` (`true`).
  - Emails (Task 5), group "Staff tasks":
    - `task_weekly`, label "Tasks this week", to "A staff member with open tasks due this week", subject "Your tasks this week", vars `name`, `sunday`, `tasks`, `link`; required `tasks`, `link`.
    - `task_overdue`, label "Task overdue", to "The staff member the task is assigned to", subject "Overdue: {task}", vars `name`, `task`, `due`, `about`, `link`; required `task`, `link`.
  - The calendar link: `home_url( '/?cic_tasks=' . $uid . '-' . $token )`. Calendar name "My tasks · Careers & Industry".
  - End to end: `tests/e2e/specs/45-staff-tasks.spec.js`; helper routes `ci-e2e/v1/task-*` in `tests/e2e/mu-plugins/ci-e2e.php`; test tasks are titled "E2E Task …".
- **The rules.**
  - A task needs a title. Due is optional, a real `Y-m-d` from 1950-01-01 to 2100-12-31. A repeat needs a due date, `every` 1 to 52, `unit` week or month, `from` due (default) or done.
  - The owner must be staff when a task is created or its owner changed; an owner who stops being staff keeps the task (nothing reassigns or deletes it) and it shows under "Needs a new owner".
  - About: each of Event, Organization and Contact is optional and checked like `cic_tp_about()` checks its IDs (a dead or trashed ID is refused). A task from a Contact's panel is about that Contact only (no Organization filled in), like a note.
  - Finishing a repeating task (open → done, by any path except an import) creates the next task once: same title, notes, owner, about, repeat and series; status open; due `cic_task_next_due()`. `cic_task_next` is set before the copy is made, guarded with `add_post_meta( $id, 'cic_task_next', 0, true )` so a second finish (another tab, a double click, reopen then finish) never makes a second one. Reopening never deletes the next task.
  - Next due: from `due`, step from the due date; from `done`, step from the day it was done; either way keep stepping until the date is after today (at most 500 steps). Weeks add `7 × every` days. Months add `every` months on day `day`, clamped to the month's last day (Jan. 31 monthly: Feb. 28, March 31, April 30).
  - Dates are in site time (`wp_date( 'Y-m-d' )`), as touchpoints are.
  - Deleting a task is a staff action from a screen, after a confirm: delete, then log `task_deleted`, returning a `WP_Error` (500, `cic_tp_not_deleted()`'s pattern) on failure. Nothing else deletes a task except an Erasure: the `cic-contacts` eraser also deletes tasks whose `cic_task_contact` is the Contact. A staff delete of a Contact, Organization or Event leaves its tasks, shown as about "a deleted …".
  - Tasks are never in a privacy export (the School's record, as touchpoints and notes).
- **Wording fixed by this plan** (staff screens; follow `docs/voice.md`: no em-dashes, curly apostrophes, sentence case, "select", AP dates through `relDate()` in JS and `cic_task_ap_date()` in PHP).
  - Fields: "Task", "Due", "Assigned to", "Repeats" (options "Doesn't repeat", "Weekly", "Monthly"), "Every" (number, followed by "weeks" or "months"), "Counted from" (options "The due date", "When it's done"), "Notes", "Event" (option "No Event"). Buttons "Add task", "Save task", "Cancel", "Delete task", "Mark done" (accessible name "Mark “{title}” done"), "Reopen".
  - Refusals (`data.fields`): `title` "Give the task a title."; `due` "Use a date such as 2026-12-07."; `repeat` "A repeating task needs a due date." and "Repeat every 1 to 52 weeks or months."; `owner` "Choose a staff member with Manage relationships."; `event` "That Event isn't there any more."; a dead Organization or Contact as `cic_rel_about()` says it.
  - Repeat labels (`cic_task_repeat_label()`): "Every week", "Every 2 weeks", "Every month", "Every 3 months", and ", from when it's done" after any of them when `from` is `done`.
  - Due lines: "Due today", "Due tomorrow", "Due {AP date}", "Overdue since {AP date}", "No due date"; done rows "Done {AP date}".
  - Delete confirm: "Delete this task? This can't be undone."
  - After finishing a repeating task: "Done. The next one is due {AP date}."
- Each task's end-to-end tests run against the test site at http://localhost:8888 started from this worktree. If it isn't up: start Docker detached (`setsid -f sh -c 'dockerd > /tmp/dockerd.log 2>&1'`), then `npm run e2e:start`. Commit work early: a container restart loses uncommitted work.
- Every task updates the docs for exactly what it changed: page entries and walkthrough steps under `docs/site/src/content/docs/codebase/`, facts in `docs/site/src/data/facts/`, then from `docs/site/` `node scripts/stamp.mjs <page.mdx>` for each page touched, `npm run index && npm run coverage` with nothing missing, orphan or stale for its files, and `npm run build`. Copy sibling pages for shape (`inc/relationships/touchpoints.mdx`, `assets/relationships-import-js.mdx`). The task reviewer checks this.
- PHPCS: `vendor/bin/phpcs` on changed PHP (if `phpcs -i` doesn't list WordPress, run `vendor/bin/phpcs --config-set installed_paths ../../wp-coding-standards/wpcs,../../phpcsstandards/phpcsutils,../../phpcsstandards/phpcsextra` once).
- Don't change `VERSION`. Commit messages follow the repository's style (`feat(relationships): …`, `docs: …`).

## Rulings (to go in the progress log)

1. **Staff means an account with Manage relationships.** The brief says tasks are assigned "only to staff accounts" and that Manage relationships controls who sees staff tasks. An Administrator without the permission couldn't open their own task, so assignees, email recipients and calendar links all need `cic_rel_can()`.
2. **Every person with Manage relationships sees every task**, so tasks can be reassigned and covered. My tasks shows the signed-in person's by default, with "Assigned to" to see anyone's, everyone's, or "Needs a new owner".
3. **A staff member who loses the permission or is deleted keeps their tasks.** Nothing reassigns them on its own (nothing deletes or changes on its own); they get no emails, their calendar link stops working, and their open tasks show under "Needs a new owner" until someone reassigns them.
4. **A task can be about an Event, an Organization and a Contact at once,** each optional. From a Contact's panel it is about the Contact only, as a note is. A task is about at most one of each.
5. **Expos aren't Events** (they're rows in `cic_expo_expos`), so phase 6 attaches tasks to Events only. Phase 7's plans cover Expos.
6. **Due dates are optional**, except on repeating tasks; tasks without one list last under My tasks and never get reminder emails or calendar entries.
7. **Two statuses, open and done.** The OS's "waiting" and "follow up on" aren't carried over; a note in the task covers them.
8. **Repeats:** every 1 to 52 weeks or months, counted from the due date or from when it's done. The next task's due date is always after today, so finishing a late task never makes an already overdue one. Monthly repeats keep the first due date's day of the month, clamped to short months. The OS's "until" date, semester repeats and "Skip this time" aren't built.
9. **Finishing creates the next one once,** guarded by `cic_task_next`. Reopening keeps the next task (nothing deletes on its own); finishing again makes no other.
10. **The Monday email** goes from the existing daily run (7 a.m. Chicago) on a Monday, to each staff member with open tasks due by Sunday or overdue, once per ISO week (`cic_task_week_mailed`, set only when queued, as `cic_seniors_daily()` does). No tasks, no email.
11. **The overdue email** goes the first daily run after the due date, once per due date (`cic_task_overdue_mailed`), only for tasks whose due date is within the last 7 days, so an import of old tasks or a missed run doesn't send a pile. Changing the due date and missing it again sends again.
12. **No email opt-out.** The site has no per-person opt-out to reuse; the emails are staff's own work reminders and go only to staff. Both are editable in Settings › Email.
13. **The calendar link is a query string on the home page** (`/?cic_tasks=…`) served on `parse_request`, not a rewrite rule (which needs a flush signature bump) or a REST route (which answers JSON). It lists open tasks with a due date as all-day events. The token is stored as it is, as reviewer tokens are, so the person can copy the link again; it is compared with `hash_equals()`. Reset replaces it. It answers 404 for a bad token, a person who isn't staff, or the module switched off, and is never cached (`no-store, private`).
14. **Tasks are never in a privacy export,** and an Erasure of a Contact deletes the tasks about it, following phase 4's policy for touchpoints and notes. A staff delete of a record leaves its tasks (they're a staff member's to-dos).
15. **The follow-up task from "Log a touchpoint"** is sent with the touchpoint in one request; a refused follow-up refuses both, so staff never get half of it. It's assigned to the person logging it, about the same records as the touchpoint, titled "Follow up with {name}" when left empty.
16. **Imports never create a next task.** An imported row marked done is history; `done` is set with today's date. Tasks match by `id`, then by being the same task (title, due, Event, Organization, Contact); `assigned_to`, `status`, `repeat` and `notes` fill or overwrite as phase 5's kinds do.
17. **The Event edit screen's Tasks box only lists** the Event's tasks and links to My tasks filtered to that Event, where they're added and changed. One editor for tasks.
18. **Dates are site time** (`wp_date()`), as touchpoints are.
19. **The plan went straight to execution without a plan-review pause,** as phases 2 to 5 did. Joey reviews the plan in the pull request.

## Review Focus

1. **Finishing a repeating task twice** (two tabs, a double click, reopen and finish again, the route called twice at once): exactly one next task. Tests in Task 1 (writer) and Task 2 (route).
2. **A late or month-end repeat:** a weekly task due three weeks ago finished today gets a due date after today; a monthly task due Jan. 31 goes Feb. 28, March 31. Checks in Task 1.
3. **A staff member who loses Manage relationships:** their tasks stay, they get no Monday or overdue email, their calendar link answers 404, and the tasks appear under "Needs a new owner". Tests in Tasks 2, 5 and 6.
4. **The daily run running twice the same morning, or on a Tuesday:** no second Monday email, no second overdue email, no Monday email on a Tuesday. Tests in Task 5.
5. **Markup, quotes, commas and line breaks in a title or notes** (`<img src=x onerror=alert(1)>`, `Call Dana, re: "portfolio"; then\nfollow up`): shown as text on every screen, escaped in emails, and escaped per RFC 5545 in the calendar. Tests in Tasks 4, 5 and 6.

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/relationships/tasks.php` | Create | The record, its rules, readers, writers, deletes, Erasure. |
| `careers-industry-core/inc/relationships/task-mail.php` | Create | The two emails and `cic_task_tick()`. |
| `careers-industry-core/inc/relationships/task-feed.php` | Create | The calendar token, link and feed. |
| `careers-industry-core/inc/relationships/rest.php` | Modify | Task routes, feed routes, tasks in panels and the index, follow-up on touchpoints. |
| `careers-industry-core/inc/relationships/page.php` | Modify | The My tasks tab, its script, config keys. |
| `careers-industry-core/inc/relationships/admin.php` | Modify | The Event edit screen's Tasks box. |
| `careers-industry-core/inc/relationships/csv.php`, `import.php` | Modify | The `tasks` kind. |
| `careers-industry-core/assets/relationships-tasks.js` | Create | My tasks, the task form, the calendar link. |
| `careers-industry-core/assets/relationships.js`, `relationships-panel.js`, `relationships.css` | Modify | Tab, segment, Tasks fold, Add task, follow-up. |
| `careers-industry-core/careers-industry-core.php` | Modify | The module loop. |
| `careers-industry-core/inc/accounts/core.php`, `inc/accounts/admin.php` | Modify | Log constants, label, Filter list; the daily run calls `cic_task_tick()`. |
| `careers-industry-core/inc/privacy.php`, `inc/uninstall-wipe.php` | Modify | Erasure of tasks about a Contact; the wipe list. |
| `dev/checks.php` | Modify | Rules run for real; source checks. |
| `tests/e2e/specs/45-staff-tasks.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php` | Create / Modify | End to end and helper routes. |
| Docs | Modify | Codebase pages and facts, `docs/developing.md`, `docs/editing.md`, `CONTEXT.md`, READMEs, `docs/agents/`. |

---

### Task 1: The staff task record and its rules

**Model:** most capable (the data model and the repeat rule).

**Files:**
- Create: `careers-industry-core/inc/relationships/tasks.php`
- Modify: `careers-industry-core.php` (loop), `inc/uninstall-wipe.php` (`CIC_WIPE_POST_TYPES`), `inc/accounts/core.php` (`CIC_LOG_ORG_ACTIONS`, `CIC_LOG_REL_ACTIONS`, `cic_log_label()`), `inc/accounts/admin.php` (Filter list), `inc/privacy.php` (the `cic-contacts` eraser)
- Test: `dev/checks.php`, `tests/e2e/specs/45-staff-tasks.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: `cic_rel_can()`, `cic_rel_admins()`, `cic_tp_text()`, `cic_tp_by()`, `cic_tp_insert()`, `cic_tp_not_deleted()`, `cic_rel_missing()`, `cic_log()`, `cic_ev_tz()`, `cic_tp_name()` (or its pattern for gone records).
- Produces:
  - `cic_task_register(): void` on `init`.
  - Pure: `cic_task_clean( array $in, bool $create ): array` → `[ $fields, $errors ]`. `$in` keys as the routes' body (`title`, `due`, `notes`, `repeat_unit`, `repeat_every`, `repeat_from`); only keys present are cleaned (all required ones when `$create`); `$fields` uses storage names (`title`, `due`, `notes`, `repeat` as the stored array or `[]` for none), `$errors` maps `title`, `due`, `repeat` to the texts fixed above. The repeat's `day` is filled from the due date by the writer, not here. A repeat with no due checks against the due the task will have, so the writer passes the task's current due in `$in['due']` when the body has none.
  - Pure: `cic_task_next_due( string $due, array $repeat, string $done_on, string $today ): string`, by the rule above.
  - Pure: `cic_task_repeat_label( array $repeat ): string`; `cic_task_ap_date( string $ymd, string $today ): string` ("Dec. 7", with ", 2027" when the year isn't today's; month names as `relDate()` writes them); `cic_task_due_line( string $due, string $status, string $done_on, string $today ): string` (the due lines fixed above).
  - `cic_task_staff(): array`; `cic_task_owner_ok( int $uid ): bool` (`cic_rel_can( $uid )`).
  - `cic_task_events(): array`: `[ { id, title, date } ]` for `ci_event` posts not in the Trash or auto-draft whose `cic_ev_start` is 0 or at most 90 days ago, by start then title, at most 200.
  - `cic_task_about_ok( int $event, int $org, int $contact ): true|WP_Error`: 404 `cic_rel_missing` for a dead or trashed ID.
  - `cic_task_add( array $in, array $about, int $by ): int|WP_Error` (`$about` is `[ 'event', 'org', 'contact' ]`; `owner` in `$in`, default `$by`; refuses with `cic_bad( 'Not saved. Check the fields marked below.', $errors )`).
  - `cic_task_update( int $id, array $in, int $by, bool $spawn = true ): array|WP_Error` → `[ 'id' => $id, 'next' => int ]` (`next` the task a finish created, else 0). Handles `status`: to `done` sets `cic_task_done_on` (today) and `cic_task_done_by`, then, when `$spawn` and the task repeats, `cic_task_spawn( $id )`; to `open` removes both done keys. Changing `due` clears `cic_task_overdue_mailed`.
  - `cic_task_spawn( int $id ): int` (0 when it doesn't repeat or a next already exists).
  - `cic_task_row( int $id ): array` (the row shape fixed above); `cic_task_list( array $q ): array` → `{ open, done }`, `$q` keys `owner` (int, 0 any), `none` (bool), `event`, `org`, `contact` (ints, 0 any); `cic_task_open_counts(): array` → `[ 'org' => [ id => n ], 'contact' => [ id => n ] ]` in one query.
  - `cic_task_delete( int $id, int $by ): true|WP_Error`; `cic_task_erase_for_contact( int $cid ): int`.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`, a block "Relationships: staff tasks". Lift the pure functions (stub `wp_date` as the touchpoint block does). Assertions:
  - `cic_task_clean( [], true )` errors `title`; `[ 'title' => '  Call Dana ', 'due' => '2026-02-30' ]` errors `due` "Use a date such as 2026-12-07."; a 250-character title is cut to 200; `[ 'title' => 'x', 'repeat_unit' => 'week' ]` errors `repeat` "A repeating task needs a due date."; `repeat_every` 0 and 53 error "Repeat every 1 to 52 weeks or months."; `[ 'title' => 'x', 'due' => '2026-12-07', 'repeat_unit' => 'month', 'repeat_every' => '3' ]` gives `repeat` `[ every 3, unit month, from due ]`; `repeat_unit` '' gives `repeat` `[]`; `cic_task_clean( [ 'notes' => 'n' ], false )` has no title error.
  - `cic_task_next_due`: weekly every 1 from due `2026-12-01`, today `2026-12-07` → `2026-12-08`; every 2 weeks due `2026-11-16`, today `2026-12-07` → `2026-12-14`; from done, done `2026-12-07`, weekly → `2026-12-14`; monthly day 31 due `2027-01-31`, today `2027-01-31` → `2027-02-28`, then from `2027-02-28` (day 31) → `2027-03-31`; every 3 months from `2026-11-30` day 30, today `2026-12-07` → `2027-02-28`; a due far in the past stops within 500 steps and is after today.
  - `cic_task_repeat_label`: `[1,week,due]` "Every week"; `[2,week,due]` "Every 2 weeks"; `[1,month,done]` "Every month, from when it's done"; `[3,month,due]` "Every 3 months".
  - `cic_task_ap_date( '2026-09-09', '2026-12-07' )` "Sept. 9"; `( '2027-03-03', '2026-12-07' )` "March 3, 2027". `cic_task_due_line`: today "Due today"; tomorrow "Due tomorrow"; `2026-12-03` open "Overdue since Dec. 3"; '' "No due date"; done on `2026-12-05` "Done Dec. 5".
  - Source checks: the loop pins list `tasks` after `touchpoints`; `ci_task` in `CIC_WIPE_POST_TYPES` (the existing scan will also demand it); the `register_post_type( 'ci_task'` args include `'show_ui' => false`, `'delete_with_user' => false`, `'can_export' => false`, `'show_in_rest' => false`; `CIC_LOG_REL_ACTIONS` pinned with `task_deleted` added; label "Staff task deleted"; Filter list has it; in `cic_task_delete` `wp_delete_post` comes before `cic_log`; `cic_task_spawn` calls `add_post_meta( $id, 'cic_task_next'` with `true` before `wp_insert_post`/`cic_tp_insert`; `tasks.php` has no other `wp_delete_post` than in `cic_task_delete` and `cic_task_erase_for_contact`; the `cic-contacts` eraser calls `cic_task_erase_for_contact`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks FAIL, the rest pass.
- [ ] **Step 3: Implement** `tasks.php`, the loop, wipe, log and eraser changes. Writers insert through `cic_tp_insert()` (kses off, as touchpoints) with `meta_input`; a task's `post_author` is `$by`. The `day` of a repeat is the due date's day when the repeat is set or the due date changes.
- [ ] **Step 4: Run** `php dev/checks.php` and PHPCS on changed PHP. Expected: pass.
- [ ] **Step 5: End to end.** Helper routes in `ci-e2e.php`, in a commented block like spec 43's:
  - `POST task-reset`: deletes every `ci_task` titled "E2E Task…", every task owned by or about a record `relp-reset` cleans, the `cic_task_week_mailed` and `cic_task_feed` user meta of the admin and any account `task-staff` made, and those accounts; then runs what `relp-reset` does.
  - `POST task-make`: body `title`, `due`, `owner`, `repeat` (array), `event`, `org`, `contact`, `status` → `cic_task_add()` then, for `status` done, `cic_task_update()`; returns `{ id }`.
  - `POST task-done`: body `id`, `times` (default 1) → calls `cic_task_update( id, [ status done ] )` that many times, reopening between calls when `reopen` is true; returns `{ next: [ ids of tasks whose cic_task_series is the series ] }`.
  - `GET task-get?id=` → the stored meta and `cic_task_row()`.
  - `POST task-staff`: makes an Administrator "E2E Task Staff {n}" with Manage relationships (or without, when `manage` is false); returns `{ id, email }`.
  - `POST task-erase`: runs the `cic-contacts` eraser for an email.
  - Create `45-staff-tasks.spec.js` (serial; `task-reset` in `beforeAll` and `afterAll`; copy spec 43's `givePermission()`). Tests:
    - "finishing a repeating task creates the next one once": weekly from due `today - 21 days`; `task-done` with `times: 3`, `reopen: true`: exactly one other task in the series, due after today, same title, owner and Organization, open.
    - "a task is never public": a task titled "E2E Task secret" about a seeded Organization: `/?s=E2E+Task+secret`, `/wp-json/wp/v2/search?search=E2E%20Task%20secret`, `/wp-json/wp/v2/ci_task` (404), `/?post_type=ci_task`, `/feed/` and `/?p={id}` signed out show no "E2E Task secret".
    - "an Erasure of a Contact deletes the tasks about it": a task about a seeded Contact with an email; `task-erase`; `task-get` 404s; a task about the Contact's Organization only stays.
  - Run spec 45, then 43. Expected: pass.
- [ ] **Step 6: Docs.** Page `inc/relationships/tasks.mdx` and facts for every function; the loop on `careers-industry-core.mdx` and `inc/relationships/index.mdx`; the changed entries for the log constants, label, Filter list, `cic_priv_groups`, `CIC_WIPE_POST_TYPES`; the spec page for spec 45 and its helper routes. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): the staff task record, its rules and repeats`.

### Task 2: Task routes, and tasks in panels and the index

**Model:** mid-tier.

**Files:**
- Modify: `careers-industry-core/inc/relationships/rest.php`
- Test: `dev/checks.php`, `tests/e2e/specs/45-staff-tasks.spec.js`

**Interfaces:**
- Consumes: Task 1; `cic_rel_rest_can`, `cic_rel_private`, `cic_rel_args`, `cic_rel_from_panel`, `cic_bad`, `cic_rel_body`.
- Produces: the four task routes fixed above (`cic_rel_rest_tasks`, `cic_rel_rest_task_add`, `cic_rel_rest_task_save`, `cic_rel_rest_task_delete`); `tasks` on both panels; `tasks` on index rows. The `owner` refusal when the owner isn't staff. A task about a record the panel isn't (`from_id` not among the task's Event, Organization or Contact) still saves and answers the panel derived from the task's own Organization or Contact, as phase 4 ruling 22 does.

- [ ] **Step 1: Failing checks**: the four routes registered with `cic_rel_rest_can` and answered through `cic_rel_private`; the `'args'` count rises by the number of new `cic_rel_args` lines; `cic_rel_org_panel` and `cic_rel_contact_panel` call `cic_task_list`; `cic_rel_index_data` calls `cic_task_open_counts` once (not per row).
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 45:
  - "task routes refuse anyone without Manage relationships": signed out 401; the admin before the permission 403 `cic_rel_forbidden`, for `GET rel/tasks`, `POST rel/tasks`, `POST rel/tasks/{id}`, `DELETE rel/tasks/{id}`.
  - "add, change, finish and delete a task": `POST rel/tasks` with no title → 400 `fields.title`; with `owner` an account made by `task-staff` with `manage: false` → 400 `fields.owner`; a good one → 201 `{ task }` with `ownerName`, `repeatLabel` "Every 2 weeks"; `POST rel/tasks/{id}` `status done` → `next.due` after today; again → `next` null and still one task in the series; `DELETE` → `{ deleted: true }` and `relp-log` has `task_deleted` with the title.
  - "a panel lists its tasks and the index counts them": a task from an Organization's panel (`from: 'org'`) answers the panel with it in `tasks`; `GET rel/index` has that Organization's `tasks` 1; after finishing it, 0, and the panel lists it as done.
  - "a staff member who loses the permission keeps their tasks": give a `task-staff` account a task, take the permission away (`rel-role` or Settings › Permissions as spec 41 does); `GET rel/tasks?who=none` lists it with `ownerOk` false; `GET rel/tasks?who=all` still lists it.
  - Run spec 45, then 43 and 44. Expected: pass.
- [ ] **Step 6: Docs.** Entries for the routes and changed builders in `rest.mdx`. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): staff task routes, and tasks in panels`.

### Task 3: Tasks on the side panel and the Open tasks segment

**Model:** mid-tier.

**Files:**
- Modify: `careers-industry-core/assets/relationships-panel.js`, `careers-industry-core/assets/relationships.js`, `careers-industry-core/assets/relationships.css`, `careers-industry-core/inc/relationships/rest.php` (follow-up on `POST rel/touchpoints`), `careers-industry-core/inc/relationships/page.php` (config `me`, `staff`, `events`)
- Test: `dev/checks.php`, `tests/e2e/specs/45-staff-tasks.spec.js`

**Interfaces:**
- Consumes: Task 2's routes and shapes; `send()`, `about()`, `fold()`, `[data-form]`, `typed()`, `relEsc`, `relDate`.
- Produces:
  - `FOLDS.org` becomes `[ 'log', 'tasks', 'touchpoints', 'notes', 'contacts', 'members', 'details' ]`, `FOLDS.contact` `[ 'log', 'tasks', 'touchpoints', 'notes', 'details' ]`; `TITLES.tasks` "Tasks". `relFoldSummary( 'tasks', rows )`: "None open" with no open rows; "1 open" / "{n} open"; with a due date on the soonest open one, ", next due {relDate}" ("2 open, next due Dec. 9, 2026"). `dflt()` opens `tasks` when any is open.
  - Pure top-level helper `relDueLine( task, today )` returning the due lines fixed above (mirror of `cic_task_due_line()`; a check runs both on the same cases).
  - The head's actions: "Log touchpoint", "Add task", "Add note". "Add task" opens the Tasks fold and focuses its "Task" field.
  - The Tasks fold: open tasks (due line, "Overdue" chip, repeat label, "Assigned to {name}" when not `cicRel.me`, "Mark done", the title a button that turns the row into an edit form `[data-form="task-edit"]` with "Save task", "Delete task", "Cancel"), then "Done in the last 30 days" rows with "Reopen"; then the add form `[data-form="task"]` (Task, Due, Assigned to defaulting to `cicRel.me`, Repeats with Every and Counted from shown only for Weekly or Monthly, Notes; "Add task"). Every save through `send()` with `about()`.
  - The Log a touchpoint form: a button "Add a follow-up task" (`aria-expanded`) showing "Follow-up task" and "Due" fields, and toggling to "No follow-up" (which clears them). `POST rel/touchpoints` with `task_title` or `task_due` checks the task with `cic_task_clean()` first and refuses both with `fields.task_title`/`fields.task_due`; otherwise adds the touchpoint, then the task (owner the signed-in person, about the touchpoint's records, title "Follow up with {name}" when empty, where name is the Contact's, else the Organization's). Its success line is "Touchpoint logged, with a follow-up task."
  - Organization segments become "Active", "Partners", "Prospects", "Quiet 90+ days", "Open tasks" (`tasks > 0`), "Dormant", "All", with live counts.

- [ ] **Step 1: Failing checks**: `relFoldSummary( 'tasks', … )` cases above run with `js_run()`; `relDueLine` and `cic_task_due_line` agree on the five cases of Task 1; `FOLDS` and the segment list pinned; config has `me`, `staff`, `events`; the `relEsc` heuristic check covers the new markup.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks: pass.
- [ ] **Step 5: End to end** in spec 45:
  - "add, finish and reopen a task from an Organization's panel": open the panel, "Add task", fill Task and Due (tomorrow), "Add task" → the row "Due tomorrow" in the fold and the summary "1 open, next due …"; "Mark done" on a weekly one → "Done. The next one is due …" and one new open row; "Reopen" moves it back.
  - "edit and delete a task in place": change the title and the assignee to a `task-staff` account → "Assigned to E2E Task Staff …"; "Delete task", accept the confirm → gone.
  - "log a touchpoint with a follow-up task": on a Contact's panel, "Add a follow-up task", leave the title empty, Due next week → "Touchpoint logged, with a follow-up task." and a task "Follow up with {Contact name}" in the fold; with Due `2026-02-30` typed through the request → 400 and no touchpoint added (`imp-count` before and after).
  - "the Open tasks segment": the Organization with an open task is listed under "Open tasks" and its count matches.
  - "markup in a task title shows as text": title `E2E Task <img src=x onerror=alert(1)>` renders as text, no `img` element in the panel.
  - "the Tasks fold at phone width": 390 × 844, the add form and Mark done are usable, no sideways page scroll.
  - Run spec 45, then 43. Expected: pass.
- [ ] **Step 6: Docs.** Entries for the changed JS functions (`relationships-panel-js.mdx`, `relationships-js.mdx`), `cic_rel_page_config`, the touchpoint route. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): tasks on the side panel, follow-ups and the Open tasks segment`.

### Task 4: My tasks, and the Tasks box on an Event

**Model:** mid-tier.

**Files:**
- Create: `careers-industry-core/assets/relationships-tasks.js`
- Modify: `careers-industry-core/inc/relationships/page.php` (fourth tab, panel `#cic-rel-tasks`, script), `careers-industry-core/assets/relationships.js` (`TABS` gains `tasks`; `setTab()` shows `#cic-rel-tasks` and calls `cicRel.tasks.show()`), `relationships.css`, `careers-industry-core/inc/relationships/admin.php` (the Event box)
- Test: `dev/checks.php`, `tests/e2e/specs/45-staff-tasks.spec.js`

**Interfaces:**
- Consumes: Tasks 2 and 3 (`GET rel/tasks`, the routes, `relDueLine`, the task form markup: move the form builder into a shared top-level `relTaskForm( task, opts )` in `relationships-panel.js` so both scripts draw the same form).
- Produces:
  - The tab: button `id="cic-rel-tab-tasks"`, `data-tab="tasks"`, `aria-controls="cic-rel-tasks"`, label "My tasks", placed first in the tablist (the default tab stays Organizations); panel `<div id="cic-rel-tasks" role="tabpanel" aria-labelledby="cic-rel-tab-tasks" hidden>`. `TABS` becomes `[ 'tasks', 'orgs', 'contacts', 'io' ]` (update the check at `checks.php` that matches it). `&tab=tasks` opens it; `&tab=tasks&event={id}` filters it to that Event and selects it in the add form; `#task-{id}` scrolls to and opens that task's edit form.
  - `cicRel.tasks = { show }`. Pure helper `relTaskGroup( task, today )` → `overdue`, `today`, `week` (due by the coming Sunday), `later`, `none`.
  - Contents, top to bottom: a heading "My tasks"; a select "Assigned to" ("Me", "Everyone", each staff member by name, "Needs a new owner"); an "Add task" button opening the shared form with the Event select ("No Event" plus `cicRel.events`, each "{title}, {AP date}"); groups "Overdue", "Today", "This week", "Later", "No due date", each with its count, omitted when empty; each row: "Mark done", the title (opens the edit form in place), due line, repeat label, "Assigned to {name}" when not me (with "(no longer staff)" when `ownerOk` is false), and what it's about: the Event linked to `eventEdit`, the Organization and Contact as buttons opening their panels (`cicRel.open()`); a fold "Done in the last 30 days" with "Reopen"; the calendar section (Task 6 fills it; leave `<section id="cic-rel-feed" hidden>`).
  - Empty states: for Me "Nothing due. Tasks assigned to you show here."; otherwise "No open tasks here."
  - The Event box: `add_meta_box( 'cic-tasks', 'Tasks', 'cic_task_event_box', 'ci_event', 'side' )` on `add_meta_boxes_ci_event`, only when `cic_rel_can()`. It lists the Event's open tasks (title, due line, owner) or "No tasks for this Event yet.", and a link "Add and change tasks in My tasks" to `admin.php?page=cic-relationships&tab=tasks&event={id}`. All output escaped.

- [ ] **Step 1: Failing checks**: `relTaskGroup` cases (yesterday overdue; today; the coming Sunday week; the Monday after later; '' none) with `js_run()`; `TABS` pinned; the enqueue line for `cic-relationships-tasks`; the shell has `#cic-rel-tab-tasks` and `#cic-rel-tasks`; `cic_task_event_box` registered behind `cic_rel_can()`; the `relEsc` heuristic covers the new file.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 45:
  - "My tasks groups what's due": tasks due yesterday, today, in 3 days (only when that is by Sunday; else assert "Later"), in 20 days and with none, all owned by the admin → each in its group in that order; another person's task isn't shown under Me and is under Everyone with "Assigned to …".
  - "add a task for an Event from its edit screen's link": seed a `ci_event` (spec 33's or a helper), open its edit screen: the Tasks box says "No tasks for this Event yet."; follow the link → the tab with the Event selected; add a task → back on the edit screen the box lists it. Without Manage relationships the box isn't there.
  - "Needs a new owner": a task owned by an account without the permission is listed there with "(no longer staff)"; reassigning it to Me moves it out.
  - "the tasks tab at phone width": 390 × 844, no sideways page scroll, forms usable.
  - Run spec 45, 43 and 44. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `relationships-tasks.js`; entries for `cic_rel_page`, `cic_rel_page_assets`, `setTab`, `cic_task_event_box`. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): My tasks, and tasks on an Event`.

### Task 5: The Monday email and the overdue email

**Model:** mid-tier.

**Files:**
- Create: `careers-industry-core/inc/relationships/task-mail.php`
- Modify: `careers-industry-core.php` (loop), `inc/accounts/core.php` (the `cic_acct_daily` closure calls `cic_task_tick( time() )` behind `function_exists`, after `cic_rev_remind()`), `dev/checks.php` (any count of email groups or definitions), `tests/e2e/mu-plugins/ci-e2e.php`
- Test: `dev/checks.php`, `tests/e2e/specs/45-staff-tasks.spec.js` (and `10-emails.spec.js` only if a count there pins totals)

**Interfaces:**
- Consumes: Task 1 (`cic_task_list`, `cic_task_row`, `cic_task_staff`, `cic_task_ap_date`, `cic_task_due_line`); `cic_email_def`, `cic_email_queue`, `cic_email_block`, `cic_rel_on`, `cic_rel_can`.
- Produces:
  - The two definitions fixed above, with this wording (bodies in the email format of `inc/emails.php`):
    - `task_weekly`: "# Your tasks this week" / "Hi {name}, here's what's due by Sunday, {sunday}, and anything overdue." / "{tasks}" / "[Open My tasks]({link})" / "~ You get this on Mondays when you have tasks due. Your calendar link on My tasks puts them in Outlook too."
    - `task_overdue`: "# {task} is overdue" / "Hi {name}, this was due {due}.{about}" / "[Open the task]({link})" / "~ You get one email the morning a task becomes overdue."
    - Samples: name "Joey", sunday "Dec. 13", task "Send the portfolio book", due "Dec. 4", about " It's about Acme Corp.", link the admin URL, tasks a sample list block.
  - Pure `cic_task_mail_list( array $rows, string $today ): string`: HTML `<ul>` with one `<li>` per row: the title, then " · " and `cic_task_due_line()`, then " · " and what it's about (Event, Organization, Contact names joined with ", ") when any; every value through `esc_html()`. Overdue rows first.
  - `cic_task_about_line( array $row ): string` → " It's about {names}." or ''.
  - `cic_task_tick( int $now ): array` → `[ 'weekly' => n, 'overdue' => n ]`. Does nothing (zeros) unless `cic_rel_on()`. Today is `wp_date( 'Y-m-d', $now )`. For each staff member (`cic_task_staff()`): on a Monday (`wp_date( 'N', $now ) === '1'`), when `cic_task_week_mailed` isn't this ISO week and they have open tasks due by Sunday (today + 6) or overdue, queue `task_weekly` to their email and stamp only when queued. For every open task with an owner who is staff and a due date from today − 7 to yesterday whose `cic_task_overdue_mailed` isn't its due, queue `task_overdue` to the owner and stamp the task only when queued. Links: `admin_url( 'admin.php?page=cic-relationships&tab=tasks' )` and `…#task-{id}`.
  - Test route `POST ci-e2e/v1/task-tick?at=<unix>` → `cic_task_tick( at )`'s result.

- [ ] **Step 1: Failing checks**: evaluate both definitions with `fn_calls()` as the `event_changed` check does: group "Staff tasks", subjects, `vars` and `sample` keys equal and non-empty, required keys; `cic_task_mail_list` escapes `<img src=x onerror=alert(1)>` and `"quotes"`, lists overdue rows first; `cic_task_about_line` cases; `cic_task_tick` returns early when `cic_rel_on()` is false (source order); the daily closure calls `cic_task_tick( time() )` behind `function_exists`; the stamps are written after a true `cic_email_queue()`; the loop pins list `task-mail` after `tasks`; update any check that counts email definitions or groups.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 45 (use `clearMail()`, `runCron( request, 'cic_acct_mailq' )` and `mail()` from `tests/e2e/helpers.js`):
  - "the Monday email goes once, to the assigned person only": two staff accounts (the admin and a `task-staff` one), each with a task due this week, one also with one due in 3 weeks; `task-tick` at the coming Monday 7 a.m. site time → one "Your tasks this week" to each, each listing only their own task titles (the other's title absent), the 3-weeks one absent; `task-tick` again at the same time → no new mail; at the Tuesday → no Monday email.
  - "no email for someone who lost the permission": a `task-staff` account with `manage: false` and a task due this week → no mail to that address from a Monday tick, and no overdue mail.
  - "the overdue email goes the morning after, once": a task due yesterday → `task-tick` now → one "Overdue: E2E Task …" to the owner only; again → none; a task due 10 days ago → none; change the due date to yesterday again by `POST rel/tasks/{id}` after the first mail → mailed again.
  - "markup in a title is escaped in the email": title `E2E Task <img src=x onerror=alert(1)>` arrives as `&lt;img` in the HTML body.
  - "the module switched off sends nothing": `relp-switch` off, Monday tick → no mail.
  - Run spec 45 and 10. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `task-mail.php`; the daily run's entry in `inc/accounts/core.mdx`; the loop. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): the Monday task email and the overdue email`.

### Task 6: The private calendar link

**Model:** mid-tier.

**Files:**
- Create: `careers-industry-core/inc/relationships/task-feed.php`
- Modify: `careers-industry-core.php` (loop), `inc/relationships/rest.php` (the two feed routes), `careers-industry-core/assets/relationships-tasks.js` (the calendar section)
- Test: `dev/checks.php`, `tests/e2e/specs/45-staff-tasks.spec.js`

**Interfaces:**
- Consumes: Task 1; `cic_event_cal_entry()`, `cic_event_cal_text()` (`inc/events/calendar.php`; **not** `cic_event_cal_send()`, which caches publicly); `cic_no_store()` or the header pair `Cache-Control: no-store, private`.
- Produces:
  - `cic_task_feed_token( int $uid, bool $reset = false ): string`; `cic_task_feed_url( int $uid ): string` (makes the token on first use).
  - Pure `cic_task_feed_parse( string $q ): array` → `[ $uid, $token ]` (`[ 0, '' ]` unless the value is `{digits}-{32 letters and digits}`).
  - Pure `cic_task_feed_entries( array $rows, string $site ): array`: for each open row with a due date, an entry for `cic_event_cal_entry()`: `uid` `task-{id}@{host}`, title the task's title, all day on `due`, `desc` "{about line}\n\n{notes}\n\n{link}" trimmed, `url` the task's link, `tz` the site's.
  - `cic_task_feed_serve( WP $wp ): void` on `parse_request` priority 1: acts only when `$_GET['cic_tasks']` is set; answers 404 "Not found." (text/plain, no-store) unless the token matches with `hash_equals()`, `cic_rel_on()` and `cic_rel_can( $uid )`; else 200 `text/calendar; charset=utf-8`, `Cache-Control: no-store, private`, `X-Robots-Tag: noindex`, body `cic_event_cal_text( entries, 'My tasks · Careers & Industry' )`; then exits.
  - Routes `GET rel/tasks/feed` and `POST rel/tasks/feed` (`cic_rel_rest_task_feed`) → `{ url }`.
  - The calendar section on My tasks (`#cic-rel-feed`): heading "Your calendar link"; text "Subscribe to this link in Outlook to see your open tasks with due dates on your calendar. Outlook checks it every few hours. Anyone with the link can see your tasks, so keep it to yourself."; a read-only text field labelled "Calendar link" with the URL; "Copy link" (copies, then "Copied."); "Reset the link" (confirm "Reset your calendar link? The old link stops working, and you'll need to subscribe to the new one.", then "Reset. Subscribe to the new link in Outlook."). Shown only for "Me".

- [ ] **Step 1: Failing checks**: `cic_task_feed_parse` accepts `12-` + 32 alphanumerics, refuses shorter, extra parts, a non-numeric user and an empty string; `cic_task_feed_entries` skips done rows and rows without a due date, and the text built with `cic_event_cal_text()` from a title `Call Dana, re: "portfolio"; then` and notes with a line break has `\,`, `\;` and `\n` escaped and `DTSTART;VALUE=DATE:`; `cic_task_feed_serve` compares with `hash_equals` and sends `no-store`; it doesn't call `cic_event_cal_send`; the loop pins list `task-feed` after `task-mail`; the two routes use `cic_rel_rest_can`.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 45:
  - "the calendar link works signed out and can be reset": from My tasks read the link; a fresh signed-out `request.get` → 200, `text/calendar`, `Cache-Control` contains `no-store`, the body has the admin's open task with a due date (`SUMMARY:` its title, `DTSTART;VALUE=DATE:`) and not a done one, another person's or one without a due date; "Reset the link" → the old URL 404s, the new one 200s.
  - "a wrong token, a removed permission or the module off answers 404": a changed last character → 404; a `task-staff` account's link after its permission is taken away → 404; `relp-switch` off → 404 for the admin's.
  - "the link is staff-only to make": `GET rel/tasks/feed` signed out 401, without the permission 403.
  - Run spec 45. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `task-feed.php`; the route entries; the calendar section in `relationships-tasks-js.mdx`. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): a private calendar link of each person's tasks`.

### Task 7: Tasks in the import and export

**Model:** most capable (matching and never-delete).

**Files:**
- Modify: `careers-industry-core/inc/relationships/csv.php`, `careers-industry-core/inc/relationships/import.php`, `careers-industry-core/assets/relationships-import.js` (the kind's export button), `docs/editing.md` (the column guide)
- Test: `dev/checks.php`, `tests/e2e/specs/44-relationships-import.spec.js`

**Interfaces:**
- Consumes: Task 1's writers (`cic_task_add()`, `cic_task_update( …, $spawn = false )`), `cic_task_staff()`, phase 5's `cic_imp_*`.
- Produces:
  - `CIC_IMP_KINDS` gains `'tasks' => 'Staff tasks'` (fourth). The kind refusal reads "Choose what the file holds: Organizations, Contacts, Touchpoints or Staff tasks." Update the checks that pin three kinds, the column kinds, the required columns and the messages.
  - Columns for `tasks`: `id`, `title`*, `due`, `assigned_to`, `status`, `repeat`, `notes`, `event`, `organization`, `contact`. Guide wording:
    - `id`: as the other kinds.
    - `title`: "What needs doing." / "Text, up to 200 characters. Required."
    - `due`: "The day it's due." / "A date such as 2026-12-07 (or 12/7/2026), or empty for no due date."
    - `assigned_to`: "The staff member who does it." / "The email of a staff account with Manage relationships. Empty means you, for a new task."
    - `status`: "Whether it's done." / "open or done. Empty means open for a new task."
    - `repeat`: "How often it comes back after it's done." / "every 2 weeks, every month, every 3 months from completion, or none. A repeat needs a due date."
    - `notes`: "Details for whoever does it." / "Text, up to 5,000 characters."
    - `event`: "The Event it's for." / "An Event's exact title on this site, or empty."
    - tasks `organization`: "The Organization it's about." / "An Organization's exact name on this site, or empty."
    - tasks `contact`: "The Contact it's about." / "The Contact's email, or their exact name if they have no email."
  - Pure `cic_task_repeat_cell( array $repeat ): string` ("every 2 weeks", "every month", "every 3 months from completion", '' for none) and `cic_task_repeat_parse( string $cell ): ?array` (`[]` for "none"; the array for "every N weeks|months [from completion]", singular units and "every week"/"every month" accepted, case ignored; `null` when unreadable → problem "repeat: use every 2 weeks, every month, or none."). An empty cell is "no change", never "none".
  - `cic_imp_values( 'tasks', $id )`: `due` stored or ''; `assigned_to` the owner's email; `status` `open`/`done`; `repeat` from `cic_task_repeat_cell()`; `notes` the stored text; `event` the Event's title or ''; `organization`, `contact` as touchpoints write them.
  - `cic_imp_ids( 'tasks' )`: every `ci_task`, ascending. `cic_imp_lookups( 'tasks' )` adds Events by name key, staff by lowercased email, and the "same" keys of existing tasks.
  - `cic_imp_plan_task( array $in, bool $overwrite, array $look ): array`, beside `cic_imp_plan_tp()`, returning phase 5's 8-tuple. Matches by `id`, else by the same task (title name key, due, Event, Organization, Contact). Changeable on a match: `assigned_to`, `status`, `repeat`, `notes`, by fill or overwrite; a matched row's differing `title`, `due`, `event`, `organization` or `contact` can't differ (they made the match) except through `id`, where they fill or overwrite like the rest. Problems: an `assigned_to` that isn't staff ("assigned_to: {email} isn't a staff account with Manage relationships."); an Event name matching none or several (as Organization names); the task cleaner's texts. `cic_imp_plan()` dispatches `tasks` explicitly (its `else` becomes `elseif ( 'touchpoints' === $kind )`).
  - `cic_imp_write()`: added → `cic_task_add()` (owner the row's staff or the importer; status done → `cic_task_update( $id, [ 'status' => 'done' ], $by, false )`); updated → `cic_task_update( $id, $changed, $by, false )`. No next task is made by an import.

- [ ] **Step 1: Failing checks**: the updated pins; the columns and wording above; `cic_task_repeat_cell`/`cic_task_repeat_parse` round-trip every shape and refuse "fortnightly"; `cic_imp_write` passes `false` as `$spawn`; `import.php` still has no delete call; the `docs/editing.md` check covers the new kind.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement**, including the `docs/editing.md` guide for Staff tasks under "Importing and exporting relationships". **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 44 (its tests stay; add):
  - "staff tasks export and re-import with zero changes": seed tasks with `task-make` (one repeating, one done, one about an Event, an Organization and a Contact); export, keep the "E2E Task" lines, preview: 0 added, 0 updated, 0 problems.
  - "a tasks file adds tasks, and the same file again changes nothing": 3 rows (one with `assigned_to` blank, one with `repeat` "every 2 weeks" and a due date, one `status` done) → added 3; again → all skipped; the done one made no next task.
  - "a task row's problems": `assigned_to` of a non-staff email, `repeat` "every 2 weeks" with no due, an Event name that matches none → each a problem with its message.
  - Run spec 44, then 45. Expected: pass.
- [ ] **Step 6: Docs.** Entries for the changed and new functions in `csv.mdx` and `import.mdx`, `relationships-import-js.mdx`. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): staff tasks in the import and export`.

### Task 8: Documentation close-out and the full run

**Model:** mid-tier.

- [ ] **Step 1:** `cd docs/site && npm run index && npm run coverage` until nothing is missing, orphan or stale. Stamp every page touched.
- [ ] **Step 2: Prose sweep** (AGENTS.md step 3) for `cic_task_`, `ci_task`, `rel/tasks`, `task_deleted`, `task_weekly`, `task_overdue`, `cic_tasks`, "staff task", "My tasks", "follow-up", "Open tasks" and the Relationships page's tab list across `docs/site/src/content/docs/` (overviews, `inc/relationships/index.mdx`, tours, lessons, quizzes), `docs/site/src/data/glossary.json`, `docs/*.md`, the READMEs and `CONTEXT.md`. Write:
  - `docs/developing.md`: "Relationships: staff tasks (phase 6)": files, the record and meta keys, routes, the repeat rule, the daily run and the stamps, the calendar link, Known limits (the daily run drifts an hour across daylight-saving changes; the calendar link is as private as the person keeps it; Outlook refreshes on its own schedule; tasks of a removed staff member wait under "Needs a new owner").
  - `docs/editing.md`: "Staff tasks": My tasks, the panel's Tasks fold and follow-ups, repeats, the two emails and where to edit their wording, the calendar link and resetting it, the Event box.
  - `CONTEXT.md`: the **Staff task** entry describes the record as built (assigned to a staff member with Manage relationships, optional repeats); add **My tasks** only if `CONTEXT.md` lists screens elsewhere (check before adding).
  - Remove phase 4's "Tasks and follow-ups come in phase 6" lines wherever they still read as future.
- [ ] **Step 3:** `npm run agents`, commit `docs/agents/`; `npm run check` and `npm run build` pass; `php dev/checks.php` and PHPCS pass.
- [ ] **Step 4:** The full end-to-end suite. Rebuild the test site first (`npm run e2e:stop && npm run e2e:start`). Record the pass count; a failure in a spec this branch doesn't touch is rerun alone on a fresh site before judging it.
- [ ] **Step 5: Commit** `docs: phase 6 close-out`.
