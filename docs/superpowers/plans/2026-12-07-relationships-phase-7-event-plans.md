# Relationships phase 7: Event plans and templates. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff with Manage relationships keep editable Plan templates (lists of steps: title, days from the event, owner, notes, checklist, links, and an optional check the site can verify). Creating an Event or Expo from a template copies its steps into that Event's or Expo's own Event plan, made of staff tasks. Steps the site can verify tick themselves. Moving an Event's or Expo's date moves its open steps by the same amount. "Apply to upcoming Events" on a changed template changes only steps not yet done.

**Architecture:**
- An Event plan is not a new record: it is the staff tasks (`ci_task`, phase 6) about one Event or Expo that carry a plan step (`cic_task_tpl`, `cic_task_step`). So My tasks, the Monday and overdue emails, the calendar link, the panel and the Event's box all show plan steps with no new screens of their own. Tasks gain a link to an Expo (`cic_task_expo`, an Expo row ID), a checklist and links.
- A Plan template is a private post type `ci_plan_tpl` in `careers-industry-core/inc/relationships/plans.php`, its steps one array in post meta. Pure functions decide step cleaning, due dates, date shifts and what "Apply to upcoming Events" changes; writers go through `cic_task_add()` and `cic_task_update()`.
- `plan-follow.php` reacts to the rest of the site: it moves open steps when an Event's or Expo's date changes, and ticks steps whose check is met. Events and Expos gain three small actions for it to listen to; a daily sweep catches anything a hook missed.
- Screens: a "Plan templates" tab on the Relationships page (new script `relationships-plans.js`); a "Plan" box on the Event edit screen (replacing phase 6's Tasks box); a "Plan" section on each Expo's screen and a template select on the new Expo form; checklist, links, Expo and plan details in My tasks and the shared task form. The CSV import gains a `steps` kind so phase 11 can bring the OS's event templates over.

**Tech Stack:** PHP (plugin `careers-industry-core`), vanilla JS and CSS in `careers-industry-core/assets/`, `dev/checks.php` with `dev/wp_shim.php` (`lift()`, `fn_calls()`, `js_fn_src()`, `js_run()`), Playwright in Docker (`tests/e2e`), the Learn docs site (`docs/site`).

**Spec:** [`docs/superpowers/specs/2026-12-06-relationships-design.md`](../specs/2026-12-06-relationships-design.md), "Staff tasks and event plans", phase 7 and Global constraints. Progress log: [`2026-12-06-relationships-progress.md`](../specs/2026-12-06-relationships-progress.md) (read phase 6's "For the next phase"). OS reference for templates: `docs/superpowers/specs/2026-12-06-relationships-os-reference/js/rules.js` (`useTemplate`) and `js/drawers.js` (the template and step drawers).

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
  - Files: `careers-industry-core/inc/relationships/plans.php` (Task 2), `plan-follow.php` (Task 4); `careers-industry-core/assets/relationships-plans.js` (Task 6), handle `cic-relationships-plans`, depending on `cic-relationships` and `cic-relationships-panel`, versioned with `CIC_VERSION`, enqueued in `cic_rel_page_assets()` after the tasks script. Styles go in `relationships.css`.
  - The module loop in `careers-industry-core.php` grows, never naming a file that doesn't exist yet: Task 2 adds `plans` after `task-feed`; Task 4 adds `plan-follow` after `plans`. Final: `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'tasks', 'task-mail', 'task-feed', 'plans', 'plan-follow', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' ]`. Update both loop pins in `dev/checks.php` and `inc/relationships/index.mdx` each time.
  - **Task meta added** (Task 1), each absent when unused:
    - `cic_task_expo`: an Expo ID (a row of `cic_expo_expos`).
    - `cic_task_checklist`: `[ [ 't' => string, 'done' => bool ] ]`, at most 30 items of at most 200 characters.
    - `cic_task_links`: `[ [ 'url' => string, 'label' => string ] ]`, at most 10, `http`/`https` only (`esc_url_raw`), label at most 100 characters.
    - Plan step meta, written only by `plans.php`: `cic_task_tpl` (the `ci_plan_tpl` ID), `cic_task_step` (the step key), `cic_task_offset` (int days from the event, absent for no date), `cic_task_check` (a `CIC_PLAN_CHECKS` key), `cic_task_auto` (`'1'` when the site ticked it).
  - **Task row gains** (`cic_task_row()`): `expo`, `expoName` ("a deleted Expo" when gone), `expoDate` (`Y-m-d` of `start_ts` in `cic_ev_tz()`, or `''`), `expoEdit` (`cic_expo_admin_url( $id )`), `checklist`, `links`, `auto` (bool), and `plan`: `null`, or `{ template, templateName, step, offset, check, checkLabel }` (`templateName` "a deleted template" when gone; `checkLabel` from `CIC_PLAN_CHECKS`, `''` for none).
  - `cic_task_list()` and `GET rel/tasks` gain `expo` (int, 0 any), filtering exactly like `event`. `POST rel/tasks` and `POST rel/tasks/{id}` gain `expo` (int), `checklist` (array of `{ t, done }`) and `links` (array of `{ url, label }`). `window.cicRel` gains `expos` (`cic_task_expos()`: `[ { id, title, date } ]` for Expos not `past` or `cancelled`, plus any started within the last 90 days, by start, at most 50) and `plans` (`{ checks: CIC_PLAN_CHECKS, templates: [ { id, title } ] }`).
  - **Post type `ci_plan_tpl`**, registered exactly as `ci_task` is in `cic_task_register()` (private, `show_ui` false, `delete_with_user` false, `can_export` false, `show_in_rest` false, `map_meta_cap` true, every primitive capability `cic_manage_relationships`), capability type `[ 'cic_plan_tpl', 'cic_plan_tpls' ]`, labels "Plan templates"/"Plan template", `supports` `[ 'title', 'author' ]`, status always `publish`. `CIC_WIPE_POST_TYPES` gains `ci_plan_tpl`.
    - `post_title`: the template name (at most 120 characters).
    - Post meta `cic_tpl_steps`: an ordered list of steps `[ 'key' => 8 lowercase letters and digits, 'title' => ≤200, 'offset' => int -730..730 or null, 'owner' => user ID or 0, 'notes' => ≤5,000, 'checklist' => [ string ≤200 ] ≤30, 'links' => [ [ 'url', 'label' ] ] ≤10, 'check' => '' or a `CIC_PLAN_CHECKS` key ]`, at most 100 steps. A step keeps its key for life; new steps get `strtolower( wp_generate_password( 8, false ) )`.
  - `CIC_PLAN_CHECKS = [ 'reg_open' => 'Registration opens', 'exhibitors' => 'Exhibitors are confirmed', 'reviewers' => 'Reviewers are confirmed' ]`.
  - **Actions added outside the module** (Task 4), each fired after the change is saved and final:
    - `do_action( 'cic_event_saved', int $id, array $old, array $new )` at the end of `cic_event_after_save()` in `inc/events/lifecycle.php`, after any `cic_event_put_time_back()`; `$old` and `$new` are `cic_event_facts()` shapes (`$new` read again).
    - `do_action( 'cic_expo_saved', int $id, array $was, array $now )` in `cic_expo_do_save()` and, with `$was = []`, in `cic_expo_do_new()` (`inc/expo/admin.php`), with the rows from `cic_expo_get()` (call `cic_expo_memo_reset()` before reading `$now`).
    - `do_action( 'cic_expo_reg_changed', int $expo_id )` after a Table Registration's status changes in `cic_expo_reg_act()` (`inc/expo/registrations.php`).
    - Phase 4's existing `cic_rev_reviewer_status` (`inc/reviews/reviewers.php`) is reused as is.
  - Activity log actions, subject 0, in `CIC_LOG_REL_ACTIONS` (not `CIC_LOG_ORG_ACTIONS`), with labels and the Filter list: `plan_template_deleted` ("Plan template deleted", detail the name), `plan_template_applied` ("Plan template applied", detail "{name}: n Events and Expos, u steps changed, a added"). Starting a plan isn't logged (it only adds tasks).
  - REST routes, all `ci/v1`, all `'permission_callback' => 'cic_rel_rest_can'`, answered through `cic_rel_private()`, args through `cic_rel_args()`:
    - `GET rel/templates` → `{ templates: [ template ] }`, by name. A template: `{ id, title, steps: [ step ], uses }`, `uses` the count of upcoming Events and Expos whose plan came from it.
    - `POST rel/templates` (body `title`, `steps`) → 201 `{ template }`; `POST rel/templates/(?P<id>\d+)` (same keys, each only when present) → `{ template }`; `DELETE rel/templates/(?P<id>\d+)` → `{ deleted: true }`.
    - `POST rel/templates/(?P<id>\d+)/apply` → `{ events, changed, added }`.
    - `POST rel/plans` (body `template`, `event` or `expo`) → 201 `{ tasks: [ row ] }`.
  - Admin-post handler `admin_post_cic_plan_start` (nonce `cic_plan_start`, fields `cic_plan_tpl`, `cic_plan_event` or `cic_plan_expo`) for the Expo screen. The Event box's select is saved on `save_post_ci_event` with its own nonce `cic_plan_box`.
  - CSV kind `steps` ("Plan template steps"), columns `id`, `template`, `title`, `days_from_event`, `assigned_to`, `notes`, `checklist`, `links`, `ticks_when` (Task 8).
  - End to end: `tests/e2e/specs/46-event-plans.spec.js`; helper routes `ci-e2e/v1/plan-*` in `tests/e2e/mu-plugins/ci-e2e.php`; test templates are named "E2E Plan …", test Events "E2E Plan Event …", test Expos "E2E Plan Expo …".
- **The rules.**
  - **Due dates.** A step's due is the event day plus `offset` days, the event day being `wp_date( 'Y-m-d', start, cic_ev_tz() )` of the Event's `cic_ev_start` or the Expo's `start_ts`. No date on the event (start 0) or no offset: no due date, and the offset is kept on the task.
  - **Starting a plan** (`cic_plan_start()`): an Event or Expo can have one plan, from one template; starting another is refused while it has any task with `cic_task_tpl`. Every step becomes an open task about that Event or Expo only, in step order, with title, notes, checklist (each item not done), links, offset, check, template and step key. Owner: the step's owner if they're staff (`cic_task_owner_ok()`), else the person starting it. Writes use `$spawn = false`.
  - **A date moves** (`cic_plan_moved()`): when an Event's or Expo's event day changes from one date to another, every open plan task about it with a due date moves by the same number of days (`cic_plan_shift()`). Open plan tasks with an offset and no due date get one when the event gains a date. Done steps never change. Removing the date (start back to 0) changes nothing. A time change on the same day changes nothing. Tasks about the Event that aren't plan steps don't move.
  - **Steps that tick themselves** (`cic_plan_verify()`): an open step with a check is marked done (`done_by` 0, `cic_task_auto` `'1'`, `$spawn = false`) when its check is met. It never unticks; staff can reopen it, and it ticks again only when verified again. Checks:
    - `reg_open`: an Event that is Published (`cic_event_state()` `published`, not Cancelled) with sign-up (`cic_ev_signup`) or booking (`cic_ev_booking`) on; an Expo whose `status` is `published` and whose early window, if any, has started (`settings.early_from` empty or ≤ now).
    - `exhibitors`: Expos only. At least one confirmed Table Registration and none pending (`cic_expo_reg_counts()`).
    - `reviewers`: the Review Event of the Event (`cic_event_rev()`) or Expo (`cic_expo_review()`) has at least one approved Reviewer and none pending.
    - A check that doesn't fit the record (`exhibitors` on an Event, `reviewers` with no Review Event) never ticks.
  - **Apply to upcoming Events** (`cic_plan_apply()`): for every upcoming Event or Expo with a plan from the template (an Event not in the Trash, not Cancelled, whose start is 0 or whose event day is today or later; an Expo not `past` or `cancelled` whose event day is today or later): each template step whose key matches an **open** task of that plan replaces its title, notes, checklist (keeping `done` on items whose text is unchanged), links, check, offset, due (recomputed from the event day and offset) and owner (only when the step names a staff owner). A template step with no task in that plan is added as a new open task. A **done** task is never changed. A task whose step is no longer in the template stays as it is. Nothing is deleted.
  - Deleting a template is a staff action after a confirm, logged; the plans made from it keep their tasks (their `plan.templateName` reads "a deleted template") and Apply can't reach them.
  - Duplicating an Event doesn't copy its plan; the copy's Plan box preselects the original's template.
  - Dates are site time (`wp_date()`), Events' and Expos' days in `cic_ev_tz()`.
- **Wording fixed by this plan** (staff screens; `docs/voice.md`: no em-dashes, curly apostrophes, sentence case, "select", AP dates through `relDate()` in JS and `cic_task_ap_date()` in PHP).
  - Tab "Plan templates". Buttons "New template", "Save template", "Delete template", "Add step", "Move up", "Move down", "Remove step", "Apply to upcoming Events".
  - Template fields: "Template name"; per step "Step", "Days from the event" (hint "Use a minus sign for days before, such as -14. Leave empty for no due date."), "Assigned to" (first option "Whoever starts the plan"), "Notes", "Checklist" (hint "One item per line."), "Links" (hint "One per line: the web address, then a space and a label if you like."), "Ticks itself when" (first option "Staff tick it").
  - Template list line: "{n} steps · used by {u} upcoming Events and Expos" ("1 step", "1 upcoming Event or Expo", "not used by any upcoming Event or Expo").
  - Refusals (`data.fields`): `title` "Give the template a name."; `steps` "Give every step a title.", "Days from the event must be a whole number from -730 to 730.", "Choose a staff member with Manage relationships.", "Use web addresses that start with http:// or https://.", "A template can have at most 100 steps."; `template` "That template isn't there any more." (404 through `cic_rel_missing()`); `plan` "This Event already has a plan." / "This Expo already has a plan.".
  - Confirms: delete "Delete this template? Plans already made from it keep their steps."; apply "Change the open steps of {n} upcoming Events and Expos made from this template? Finished steps stay as they are." Result "Changed {c} steps and added {a} on {n} Events and Expos.", with "1 step" and "1 Event or Expo" in the singular (`relPlanResult()`). Unsaved edits: Apply is disabled with "Save the template first."
  - Event box title "Plan". With no plan: label "Start a plan from a template", select first option "No plan", note "The steps are added when you save the Event." With no templates: "No plan templates yet. Make one under Relationships › Plan templates." (a link). With a plan: "Plan from {template}" then the steps (title, due line or "Done {date}", "Ticked by the site" for `auto`, owner), then tasks about the Event that aren't steps under "Other tasks", the line "Due dates are set when the Event has a date." while it has none, and the link "Change the plan in My tasks".
  - Expo section heading "Plan", the same lines with "Expo", and a "Start plan" button. New Expo form: "Plan template" select, first option "No plan".
  - In task rows and the task form: "Expo" select (first option "No Expo"), "Checklist", "Links", a plan line "Step in the {template} plan", "Ticks itself when {check, lowercased}.", "Ticked by the site". A checklist item's checkbox is labelled with its text; ticking it saves at once.
- Each task's end-to-end tests run against the test site at http://localhost:8888 started from this worktree. If it isn't up: start Docker detached (`setsid -f sh -c 'dockerd > /tmp/dockerd.log 2>&1'`), then `npm run e2e:start`. Commit work early: a container restart loses uncommitted work.
- Every task updates the docs for exactly what it changed: page entries and walkthrough steps under `docs/site/src/content/docs/codebase/`, facts in `docs/site/src/data/facts/`, then from `docs/site/` `node scripts/stamp.mjs <page.mdx>` for each page touched, `npm run index && npm run coverage` with nothing missing, orphan or stale for its files, and `npm run build`. Copy sibling pages for shape (`inc/relationships/tasks.mdx`, `assets/relationships-tasks-js.mdx`). The task reviewer checks this. `npm run agents` runs once, in Task 9.
- PHPCS: `vendor/bin/phpcs` on changed PHP (if `phpcs -i` doesn't list WordPress, run `vendor/bin/phpcs --config-set installed_paths ../../wp-coding-standards/wpcs,../../phpcsstandards/phpcsutils,../../phpcsstandards/phpcsextra` once).
- Don't change `VERSION`. Commit messages follow the repository's style (`feat(relationships): …`, `docs: …`).

## Rulings (to go in the progress log)

1. **An Event plan is the Event's or Expo's staff tasks that carry a plan step**, not a record of its own. The brief says creating from a template "makes its own editable plan of staff tasks", and phase 6 already gives tasks owners, due dates, emails, a calendar and screens. Each plan task remembers its template, step key and offset.
2. **Tasks can be about an Expo** (`cic_task_expo`), because Expos are rows, not Events. A task can be about an Event and an Expo both, though plans never do that.
3. **Checklists and links are fields of every task**, not only plan steps, so a step copied into a plan keeps them and staff edit them in the one task form. Checklist items tick one by one; the task is done only when staff mark it done.
4. **A Plan template is a private post type with its steps in one meta array**, in the order staff set. Steps keep a key for life, which is how "Apply to upcoming Events" knows which task came from which step.
5. **A step's owner is optional.** With none, or one who is no longer staff, the step goes to whoever starts the plan. Apply changes an open step's owner only when the template step names a staff owner.
6. **One plan per Event or Expo**, from one template. Steps can still be added to a plan's Event as ordinary tasks.
7. **Creating from a template:** an Event's Plan box has a template select that is applied when the Event is saved, so a new Event can start from a template at its first save, and an existing Event with no plan can start one. The new Expo form has the same select; each Expo's screen has a Plan section with "Start plan". Duplicating an Event doesn't copy its plan (the copy has no date); its Plan box preselects the original's template.
8. **Moving a date moves open steps by the same number of days,** as the brief says, not back to template offsets, so staff's own changes to a due date keep their distance. Only plan steps move; other tasks about the Event keep their dates. A step with no due date gets one when the Event gains a date. Removing the date changes nothing.
9. **Steps that tick themselves:** "Registration opens", "Exhibitors are confirmed" and "Reviewers are confirmed", with the meanings in The rules. "Exhibitors confirmed" and "Reviewers confirmed" mean at least one and none waiting, because the site can't know how many are expected. Ticks happen when the Event, Expo, Table Registration or Reviewer changes, and in a daily sweep. A ticked step never unticks on its own (nothing changes on its own); staff can reopen it.
10. **"Apply to upcoming Events" covers Expos too**, and replaces an open step's title, notes, checklist, links, check, offset and due date (from the current event date). Staff edits to an open step are overwritten by Apply; the confirm says how many Events and Expos it touches. New template steps are added; removed ones leave their tasks, and done steps never change.
11. **Deleting a template keeps the plans made from it.** Deleting is logged; so is each Apply. Starting a plan isn't logged: it only adds tasks, which are visible.
12. **The Event edit screen's phase 6 Tasks box becomes the Plan box**, listing the plan's steps and the Event's other tasks. Changes still happen in My tasks (phase 6 ruling 17).
13. **The CSV import gains a `steps` kind,** because phase 11 moves the OS's event templates through phase 5's CSV templates and no kind could carry them. Templates are matched by name and created when missing; steps by `id`, then by template and title. The tasks kind doesn't gain Expo, checklist or links columns: their columns are absent, so imports never touch them, and a round trip still changes nothing.
14. **Models:** the most capable model available to this session (`opus`) for Tasks 1 to 5 and 8 (the plan-template logic, per the brief) and the final review; mid-tier (`sonnet`) for Tasks 6, 7 and 9.
15. **No plan-review pause,** as in phases 2 to 6. Joey reviews the plan in the pull request.

## Review Focus

1. **Moving an Event twice, or saving it without a date change** (a title edit, a time change on the same day, a save that `cic_event_put_time_back()` reverts): open steps move once by the real day difference, done steps never move, other tasks about the Event never move. Tests in Task 4.
2. **Apply after staff changed a plan** (a step finished, a step's due date edited, a task added, a step removed from the template): finished steps are byte-for-byte unchanged, removed steps' tasks stay, nothing is deleted, a second Apply with no template change changes 0. Tests in Task 5.
3. **A check met before the plan starts, or met twice** (an Event already Published when a plan with "Registration opens" starts; two Reviewers approved in a row): the step ticks once, at start or on the next change, and a reopened step isn't reticked until the condition is checked again. Tests in Task 4.
4. **Staff-only plans and templates:** no template, step title or checklist text in search, `/wp-json/wp/v2/…`, feeds, the Site calendar, a public Event or Expo page, or anyone's email but the step's owner. Tests in Tasks 2 and 3.
5. **Markup, quotes and odd links in templates** (`<img src=x onerror=alert(1)>` in a step title or checklist item; `javascript:alert(1)` as a link): shown as text on every screen, links refused. Tests in Tasks 2, 6 and 7.

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/relationships/tasks.php` | Modify | Expo link, checklist, links, plan fields in rows and lists. |
| `careers-industry-core/inc/relationships/plans.php` | Create | The template record and its rules, starting a plan, Apply. |
| `careers-industry-core/inc/relationships/plan-follow.php` | Create | Date moves, ticks, the daily sweep. |
| `careers-industry-core/inc/relationships/rest.php` | Modify | Template, plan and task route changes. |
| `careers-industry-core/inc/relationships/admin.php` | Modify | The Event Plan box, the Expo Plan section, the start handler. |
| `careers-industry-core/inc/relationships/page.php` | Modify | The Plan templates tab, its script, config keys. |
| `careers-industry-core/inc/relationships/csv.php`, `import.php` | Modify | The `steps` kind. |
| `careers-industry-core/inc/events/lifecycle.php`, `inc/expo/admin.php`, `inc/expo/registrations.php` | Modify | The three new actions; the Expo screen's Plan section and new-form select. |
| `careers-industry-core/inc/accounts/core.php`, `inc/accounts/admin.php` | Modify | Log constants, labels, Filter list; the daily run calls `cic_plan_tick()`. |
| `careers-industry-core/inc/uninstall-wipe.php` | Modify | `ci_plan_tpl` in the wipe. |
| `careers-industry-core/assets/relationships-plans.js` | Create | The Plan templates tab. |
| `careers-industry-core/assets/relationships-tasks.js`, `relationships-panel.js`, `relationships.js`, `relationships.css` | Modify | Expo filter, checklist, links, plan lines, the fifth tab. |
| `dev/checks.php` | Modify | Rules run for real; source checks. |
| `tests/e2e/specs/46-event-plans.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php` | Create / Modify | End to end and helper routes. |
| Docs | Modify | Codebase pages and facts, `docs/developing.md`, `docs/editing.md`, `CONTEXT.md`, READMEs, `docs/agents/`. |

---

### Task 1: Tasks about an Expo, with checklists and links

**Model:** most capable.

**Files:**
- Modify: `careers-industry-core/inc/relationships/tasks.php`, `rest.php` (task args and `GET rel/tasks`), `page.php` (`expos` in config)
- Test: `dev/checks.php`, `tests/e2e/specs/46-event-plans.spec.js` (create), `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: phase 6's `cic_task_add( array $in, array $about, int $by )`, `cic_task_update( int $id, array $in, int $by, bool $spawn = true )`, `cic_task_about_ok()`, `cic_task_row()`, `cic_task_list()`, `CIC_REL_TASK_KEYS`; `cic_expo_get()`, `cic_expo_all()`, `cic_expo_admin_url()`.
- Produces:
  - `$about` everywhere gains `expo` (`[ 'event', 'org', 'contact', 'expo' ]`, each 0 for none). `cic_task_about_ok( int $event, int $org, int $contact, int $expo = 0 ): true|WP_Error` refuses an Expo ID `cic_expo_get()` doesn't find (404 `cic_rel_missing`); like the others it's checked only when it changes on update.
  - Pure `cic_task_clean_checklist( $in ): array` (accepts an array of `{ t, done }` or of strings; trims, drops empty items, cuts to 200 characters and 30 items, `done` bool) and `cic_task_clean_links( $in ): array` → `[ $links, $error ]` (accepts an array of `{ url, label }`; drops empty urls; refuses any url whose scheme isn't http or https with "Use web addresses that start with http:// or https://."; label trimmed to 100, default `''`; at most 10). `cic_task_clean()` accepts `checklist` and `links` keys through them, error key `links`.
  - `cic_task_row()` gains `expo`, `expoName`, `expoDate`, `expoEdit`, `checklist`, `links`, `auto`, `plan` (shapes in Global Constraints; `plan` reads `cic_task_tpl`, `cic_task_step`, `cic_task_offset`, `cic_task_check`; `templateName` reads the post title of `ci_plan_tpl` when it exists, else "a deleted template"; `checkLabel` uses `CIC_PLAN_CHECKS` when defined, else `''`).
  - `cic_task_list( $q )` accepts `expo`. `cic_task_expos(): array` as fixed above.
  - Routes: `GET rel/tasks` arg `expo`; task create/save args `expo` (int), `checklist` and `links` (`type: array`, items objects); `CIC_REL_TASK_KEYS` gains `checklist`, `links`. Config `expos`.

- [ ] **Step 1: Failing checks** in `dev/checks.php`, a block "Relationships: tasks for Expos, checklists and links", lifting the two cleaners:
  - `cic_task_clean_checklist( [ ' Book room ', '', [ 't' => 'Order food', 'done' => 1 ] ] )` → `[ [ 't' => 'Book room', 'done' => false ], [ 't' => 'Order food', 'done' => true ] ]`; 35 items → 30; a 250-character item → 200.
  - `cic_task_clean_links( [ [ 'url' => 'https://a.example/x', 'label' => ' Form ' ], [ 'url' => '' ] ] )` → one link `https://a.example/x`, "Form", no error; `[ [ 'url' => 'javascript:alert(1)' ] ]` → error "Use web addresses that start with http:// or https://."; 12 links → 10.
  - Source checks: `cic_task_about_ok` signature has `$expo`; `cic_task_row` returns the eight new keys; `CIC_REL_TASK_KEYS` contains `checklist` and `links`; `cic_rel_page_config` has `expos`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks FAIL.
- [ ] **Step 3: Implement.** Store checklist and links as meta arrays (delete the meta when empty). `cic_task_list()` filters `expo` with a `meta_query` like `event`.
- [ ] **Step 4: Run** checks and PHPCS. Expected: pass.
- [ ] **Step 5: End to end.** Helper routes, in a commented "Spec 46" block:
  - `POST plan-reset`: deletes `ci_plan_tpl` posts named "E2E Plan …", `ci_task`s about Events or Expos it made or titled "E2E Plan …", `ci_event` posts titled "E2E Plan Event …", Expo rows titled "E2E Plan Expo …" (with their registrations and Review Events), then runs `task-reset`.
  - `POST plan-expo`: body `title`, `start` (`Y-m-d`, optional), `status` → makes an Expo through `cic_expo_save()`; returns `{ id }`.
  - `POST plan-event`: body `title`, `start` (`Y-m-d` or empty), `status` (`draft`/`publish`), `signup`, `booking` → a `ci_event` with `cic_event_save_facts()`; returns `{ id }`.
  - Create `46-event-plans.spec.js` (serial; `plan-reset` in `beforeAll` and `afterAll`; copy spec 45's permission setup). Test "a task can be about an Expo, with a checklist and links": `POST rel/tasks` with `expo`, `checklist` `[ 'A', 'B' ]`, `links` `[ { url: 'https://example.com', label: 'Form' } ]` → the row has `expoName`, two items not done, one link; `POST rel/tasks/{id}` with `checklist` `[ { t: 'A', done: true }, { t: 'B', done: false } ]` saves; `links` `[ { url: 'javascript:alert(1)' } ]` → 400 `fields.links`; `GET rel/tasks?who=all&expo={id}` lists it and `expo={other}` doesn't; an unknown `expo` → 404 `cic_rel_missing`.
  - Run spec 46, then 45. Expected: pass.
- [ ] **Step 6: Docs.** Entries and facts for the changed functions in `tasks.mdx` and `rest.mdx`, `cic_rel_page_config` in `page.mdx`, the helper routes on the spec page. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): tasks about an Expo, with checklists and links`.

### Task 2: The Plan template record and its routes

**Model:** most capable.

**Files:**
- Create: `careers-industry-core/inc/relationships/plans.php`
- Modify: `careers-industry-core.php` (loop), `rest.php`, `inc/uninstall-wipe.php`, `inc/accounts/core.php` (`CIC_LOG_REL_ACTIONS`, `cic_log_label()`), `inc/accounts/admin.php` (Filter list)
- Test: `dev/checks.php`, spec 46, `ci-e2e.php`

**Interfaces:**
- Consumes: `cic_task_owner_ok()`, `cic_task_clean_checklist()`, `cic_task_clean_links()`, `cic_tp_insert()`, `cic_tp_not_deleted()`, `cic_rel_missing()`, `cic_log()`, `cic_bad()`.
- Produces:
  - `CIC_PLAN_CHECKS`; `cic_plan_register(): void` on `init`.
  - Pure `cic_plan_clean_steps( array $steps ): array` → `[ $steps, $errors ]` (each input step `{ key?, title, offset, owner, notes, checklist (array of strings or one newline-separated string), links (array of `{ url, label }` or one newline-separated string, each line "url label…"), check }`; keeps a valid existing key, makes one for a new step; `offset` `''`/null → null; owner checked by `cic_task_owner_ok()` only when non-zero; errors under `steps`, each message once). Pure `cic_plan_clean_title( string $t ): array` → `[ $title, $error ]`.
  - Pure `cic_plan_due( string $event_day, ?int $offset ): string` (`''` when either is missing); `cic_plan_shift( string $due, int $days ): string`; `cic_plan_day_delta( string $from, string $to ): int`.
  - `cic_plan_template( int $id ): array` (the template shape, `[]` when not a live `ci_plan_tpl`); `cic_plan_templates(): array` (by name); `cic_plan_uses( int $id ): array` → `[ [ 'kind' => 'event'|'expo', 'id' => int ] ]` upcoming only, by the upcoming rule; `cic_plan_event_day( string $kind, int $id ): string` (`''` with no date).
  - `cic_plan_save( int $id, array $in, int $by ): int|WP_Error` (0 creates); `cic_plan_delete( int $id, int $by ): true|WP_Error` (delete, then log `plan_template_deleted`).
  - Routes `GET`/`POST rel/templates`, `POST`/`DELETE rel/templates/{id}`, with `steps` `type: array`.

- [ ] **Step 1: Failing checks** ("Relationships: plan templates"), lifting the pure functions:
  - `cic_plan_clean_steps( [ [ 'title' => ' Book room ', 'offset' => '-14', 'checklist' => "Call\n\nConfirm", 'links' => "https://a.example/f Room form" ] ] )` → one step, title "Book room", offset -14, checklist `[ 'Call', 'Confirm' ]`, links `[ [ 'url' => 'https://a.example/f', 'label' => 'Room form' ] ]`, check `''`, an 8-character key; a step with an existing key `abcd1234` keeps it; `offset` `'1.5'` and `'800'` → "Days from the event must be a whole number from -730 to 730."; an empty title → "Give every step a title."; `check` `'nope'` → `''`; 101 steps → "A template can have at most 100 steps.".
  - `cic_plan_due( '2027-04-10', -14 )` `2027-03-27`; `( '', -14 )` `''`; `( '2027-04-10', null )` `''`. `cic_plan_shift( '2027-03-27', 7 )` `2027-04-03`; `cic_plan_day_delta( '2027-04-10', '2027-04-17' )` 7, `( '2027-04-17', '2027-04-10' )` -7, across a daylight-saving change `( '2027-03-10', '2027-03-20' )` 10.
  - Source checks: the loop has `plans` after `task-feed`; `ci_plan_tpl` in `CIC_WIPE_POST_TYPES`; its registration args (`show_ui` false, `can_export` false, `show_in_rest` false, `delete_with_user` false); both log actions in `CIC_LOG_REL_ACTIONS` and not in `CIC_LOG_ORG_ACTIONS` (update the check that pins the list); the routes use `cic_rel_rest_can` and `cic_rel_private`.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** The template answer from routes uses `cic_plan_template()` plus `uses` (a count). **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 46:
  - "template routes refuse anyone without Manage relationships": signed out 401; the admin before the permission 403, for all five routes.
  - "make, change and delete a template": `POST rel/templates` with no name → 400 `fields.title`; with a step whose link is `javascript:alert(1)` → 400 `fields.steps`; with name "E2E Plan Workshop" and three steps → 201, keys kept on a second save that reorders them; a step owner without the permission (`task-staff` `manage: false`) → 400 `fields.steps`; `DELETE` → `{ deleted: true }` and an activity log row "Plan template deleted" (`relp-log` or `imp-log`'s pattern).
  - "templates are never public": a template "E2E Plan secret" with step "E2E Plan step secret": `/?s=…`, `/wp-json/wp/v2/search?search=…`, `/wp-json/wp/v2/ci_plan_tpl` (404), `/?post_type=ci_plan_tpl`, `/feed/` and `/?p={id}` signed out show neither text.
  - Run spec 46. Expected: pass.
- [ ] **Step 6: Docs.** Page `inc/relationships/plans.mdx` (copy `tasks.mdx`'s shape) and facts; the loop on `careers-industry-core.mdx` and `inc/relationships/index.mdx`; the changed entries for the log constants, labels, Filter list and `CIC_WIPE_POST_TYPES`; routes in `rest.mdx`. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): plan templates`.

### Task 3: Starting a plan on an Event or Expo

**Model:** most capable.

**Files:**
- Modify: `plans.php`, `rest.php` (`POST rel/plans`), `inc/relationships/admin.php` (the Plan box, the Expo section, `admin_post_cic_plan_start`), `inc/expo/admin.php` (call the section, the new-form select, the `cic_expo_saved` action in `cic_expo_do_new()`)
- Test: `dev/checks.php`, spec 46, `ci-e2e.php`

**Interfaces:**
- Consumes: Tasks 1 and 2; `cic_task_add()`, `cic_task_list()`, `cic_task_due_line()`, `cic_task_ap_date()`, `cic_expo_admin_expo()`, `cic_expo_admin_new()`, `cic_expo_do_new()`, `cic_event_series_members()` / `cic_ev_series` for the duplicate preselect.
- Produces:
  - `cic_plan_of( string $kind, int $id ): int` (the template of the plan, 0 for none; looks for any task with `cic_task_tpl` about that Event or Expo).
  - `cic_plan_start( int $tpl, string $kind, int $id, int $by ): array|WP_Error` → the new task IDs in step order; refuses a gone template (404), a gone Event or Expo (404), and one that already has a plan (400 `fields.plan`). Calls `cic_plan_verify( $kind, $id )` at the end when it exists (Task 4 defines it).
  - `cic_plan_box( WP_Post $post )` replaces `cic_task_event_box()` as the callback of box `cic-tasks` (title "Plan", still side, still only with `cic_rel_can()`); `cic_plan_box_save( int $post_id )` on `save_post_ci_event` (skips autosaves and revisions, checks nonce `cic_plan_box` and `cic_rel_can()`, starts the plan when `cic_plan_tpl` is a template and the Event has none).
  - `cic_plan_expo_section( array $e )`, called from `cic_expo_admin_expo()` right after Details as `if ( function_exists( 'cic_plan_expo_section' ) ) { cic_plan_expo_section( $e ); }`, printing nothing without `cic_rel_can()`.
  - `cic_plan_new_expo_field()`, printed inside `cic_expo_admin_new()`'s form by `do_action( 'cic_expo_new_fields' )`; the `cic_expo_saved` listener `cic_plan_expo_created( int $id, array $was, array $now )` starts the plan when `$was` is empty and the posted `cic_plan_tpl` is a template (the nonce was checked by `cic_expo_admin_actions()`).
  - `cic_plan_start_post()` on `admin_post_cic_plan_start`.

- [ ] **Step 1: Failing checks**: `cic_task_event_box_add` registers `cic_plan_box`; `cic_plan_box_save` is hooked to `save_post_ci_event` and calls `check_admin_referer` or `wp_verify_nonce` with `cic_plan_box`; `cic_expo_admin_expo` calls `cic_plan_expo_section`; `cic_expo_do_new` fires `cic_expo_saved`; `cic_plan_start_post` checks `cic_plan_start` and `cic_rel_can`.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** Use `cic_task_add( $in, $about, $by )` for each step, then write the plan meta with `update_post_meta`; due from `cic_plan_due( cic_plan_event_day( $kind, $id ), $offset )`. **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 46:
  - "starting a plan copies the template's steps": template with steps at -14 (owner a `task-staff` staff account), -1 (no owner, checklist `A`, `B`) and none; an Event dated 2027-04-10 by `plan-event`; `POST rel/plans` → three open tasks about the Event only, due 2027-03-27, 2027-04-09 and none; owners the staff account, the admin, the admin; a second `POST rel/plans` → 400 `fields.plan`.
  - "a new Event starts its plan from the Plan box": in the block editor, a new Event titled "E2E Plan Event box", date set, the Plan box's select to the template, Save draft → the box lists "Plan from E2E Plan …" with the three steps and their due lines; without Manage relationships the box isn't there.
  - "an Expo starts its plan": the new Expo form with the template selected → the Expo's Plan section lists the steps; on an Expo made without one, "Start plan" does the same.
  - "plans are never public": the Event published, its page and the Site calendar (`/?ci_calendar…` as spec 33 reads it) and the Expo's public page show no step title; only the step's owner's Monday email names it (`task-tick` from spec 45 on a Monday, `mail-log`'s pattern).
  - Run spec 46, then 45 and 33. Expected: pass.
- [ ] **Step 6: Docs.** Entries and facts for the new and changed functions (`plans.mdx`, `admin.mdx`, `inc/expo/admin.mdx`, `rest.mdx`), and a walkthrough step on `plans.mdx` for starting a plan. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): start an Event plan from a template`.

### Task 4: Dates that move, and steps that tick themselves

**Model:** most capable.

**Files:**
- Create: `careers-industry-core/inc/relationships/plan-follow.php`
- Modify: `careers-industry-core.php` (loop), `inc/events/lifecycle.php` (`cic_event_saved`), `inc/expo/admin.php` (`cic_expo_saved` in `cic_expo_do_save()`), `inc/expo/registrations.php` (`cic_expo_reg_changed`), `inc/accounts/core.php` (the daily run calls `cic_plan_tick()` after `cic_task_tick()`, guarded by `function_exists`)
- Test: `dev/checks.php`, spec 46, `ci-e2e.php`

**Interfaces:**
- Consumes: Tasks 1 to 3; `cic_task_update( …, false )`; `cic_event_state()`, `cic_event_facts()`, `cic_event_rev()`, `cic_expo_get()`, `cic_expo_review()`, `cic_expo_reg_counts()`, `cic_rev_reviewers_of()`.
- Produces:
  - `cic_plan_moved( string $kind, int $id, string $from_day, string $to_day ): int` (the number of tasks moved or given a date) — the rule in Global Constraints. Listeners `cic_plan_on_event_saved( $id, $old, $new )` and `cic_plan_on_expo_saved( $id, $was, $now )` work out the days and call it, then `cic_plan_verify()`.
  - Pure `cic_plan_check_met( string $check, array $facts ): bool`, `$facts` `{ kind, reg_open: bool, confirmed: int, pending: int, approved: int, waiting: int, has_review: bool }`. `cic_plan_facts( string $kind, int $id, int $now ): array` reads them.
  - `cic_plan_verify( string $kind, int $id ): int` (ticks open steps whose check is met; the number ticked). Listeners on `cic_expo_reg_changed` and `cic_rev_reviewer_status` (find the Review Event's Event or Expo from its `uid`, `event-{id}` or `expo-{id}`).
  - `cic_plan_tick( int $now ): int`: verifies every upcoming Event and Expo that has an open step with a check.

- [ ] **Step 1: Failing checks** ("Relationships: plans that follow"), lifting `cic_plan_check_met`:
  - `reg_open` true with `reg_open` true, else false; `exhibitors` on `expo` with confirmed 2, pending 0 true; confirmed 2, pending 1 false; confirmed 0 false; on `event` false; `reviewers` with approved 1, waiting 0, has_review true → true; waiting 1 false; has_review false false; `''` false.
  - Source checks: the loop has `plan-follow` after `plans`; `cic_event_after_save` fires `cic_event_saved` after its last `cic_event_put_time_back`; `cic_expo_do_save` fires `cic_expo_saved`; `cic_expo_reg_act` fires `cic_expo_reg_changed`; the daily closure calls `cic_plan_tick`; `cic_plan_verify` passes `false` as `cic_task_update`'s `$spawn`.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 46, with helpers `POST plan-move` (body `kind`, `id`, `start` `Y-m-d` or empty; Events through `cic_event_apply()` as the Details box would, so `cic_event_saved` fires; Expos through `cic_expo_do_save()`), `POST plan-reg` (adds a Table Registration to an Expo with a status through `cic_expo_reg_act()` or the table, firing the action), `POST plan-reviewer` (adds a Reviewer to a Review Event and sets a status through `cic_rev_set_status()`), `POST plan-tick` (`cic_plan_tick( time() )`):
  - "moving an Event's date moves its open steps": a plan as in Task 3; finish the -14 step; edit the -1 step's due to 2027-04-05; add an ordinary task about the Event due 2027-04-01; move the Event to 2027-04-17 → the edited -1 step is due 2027-04-12 and the no-offset step still has no due date; the done step and the ordinary task are unchanged; move it again to the same day at another time → nothing changes; a step with no due on an Event with no date gets one when the date is set.
  - "moving an Expo's date moves its open steps": the same for an Expo, through `plan-move`.
  - "steps tick themselves": an Event plan with a `reg_open` step; publishing the Event with sign-up on ticks it (`auto` true, shown "Ticked by the site" in the Plan box); reopen it, `plan-tick` ticks it again. An Expo plan with `exhibitors` and `reviewers` steps: one pending and one confirmed registration → not ticked; confirm the other → ticked once; a Review Event with one approved Reviewer → `reviewers` ticked. An `exhibitors` step on an Event never ticks after `plan-tick`.
  - "an Event already Published ticks at start": start a plan with a `reg_open` step on a Published Event → that step is done at once.
  - Run spec 46, then 33 (Events), the Expo specs that save Expos and registrations (find them with `grep -l "cic_expo_do_save\|expo.*reg" tests/e2e/specs`), and 22 (portfolio reviews). Expected: pass.
- [ ] **Step 6: Docs.** Page `inc/relationships/plan-follow.mdx` and facts; entries for the changed lifecycle, Expo and registration functions and the daily closure; the three actions in their pages' hook lists. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): plans follow date moves and verify their own steps`.

### Task 5: Apply to upcoming Events

**Model:** most capable.

**Files:**
- Modify: `plans.php`, `rest.php`
- Test: `dev/checks.php`, spec 46

**Interfaces:**
- Consumes: Tasks 1 to 4; `cic_plan_uses()`, `cic_task_update( …, false )`, `cic_task_add()`.
- Produces:
  - Pure `cic_plan_diff( array $steps, array $tasks, string $event_day ): array` → `[ 'update' => [ task_id => $in ], 'add' => [ step ] ]`. `$tasks` are rows with `id`, `status`, `plan.step`, `checklist`. An `update` entry holds only keys that differ (`title`, `notes`, `checklist`, `links`, `check`, `offset`, `due`, and `owner` when the step's owner is non-zero), so an unchanged step yields no entry. Done tasks and tasks whose step key isn't in `$steps` yield nothing. A checklist item keeps `done` when an item with the same text was done.
  - `cic_plan_apply( int $tpl, int $by ): array|WP_Error` → `[ 'events' => n, 'changed' => c, 'added' => a ]`, logs `plan_template_applied` (even when 0), then `cic_plan_verify()` for each.
  - Route `POST rel/templates/{id}/apply`.

- [ ] **Step 1: Failing checks** with `cic_plan_diff`:
  - A step changed in title, an open task with that key → one `update` with only `title`; the same with the task done → nothing; a new step key → one `add`; a task whose key isn't in `$steps` → nothing; an unchanged step → no entry; offset -14 → -7 on event day 2027-04-10 → `offset` -7 and `due` `2027-04-03`; event day `''` → `offset` changes and `due` stays out; checklist `[ 'A', 'B' ]` → `[ 'A', 'C' ]` with A done → `[ { A, true }, { C, false } ]`; owner 0 in the step never yields `owner`.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 46:
  - "Apply changes only open steps": two upcoming Events and one past Event, each with a plan from one template; on the first, finish step 1 and edit step 2's due; change the template (rename step 1 and 2, change step 2's offset, add a step, remove step 3) and Apply → `{ events: 2, changed: 2 or as computed, added: 2 }`; the finished step's title, due, done date and notes are unchanged (compare `task-get` before and after); step 2 has the new title and the due from the new offset; step 3's tasks stay; the past Event's plan is unchanged; an activity log row "Plan template applied".
  - "Apply twice changes nothing the second time": `{ changed: 0, added: 0 }`.
  - "nothing is deleted": the count of `ci_task` posts never falls across the test.
  - Run spec 46. Expected: pass.
- [ ] **Step 6: Docs.** Entries, facts and a walkthrough step for Apply on `plans.mdx`; the route on `rest.mdx`. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): apply a changed template to upcoming Events`.

### Task 6: The Plan templates tab

**Model:** mid-tier.

**Files:**
- Create: `careers-industry-core/assets/relationships-plans.js`
- Modify: `page.php` (fifth tab and panel, script, `plans` config), `relationships.js` (`TABS`, `setTab()`), `relationships.css`
- Test: `dev/checks.php`, spec 46

**Interfaces:**
- Consumes: Tasks 2 and 5's routes; `relEsc`, `relDate`, `relClearErrors`, `relShowErrors`, `cicRel.staff`, `cicRel.plans`.
- Produces:
  - The tab: button `id="cic-rel-tab-plans"`, `data-tab="plans"`, `aria-controls="cic-rel-plans"`, label "Plan templates", after Import and export; panel `#cic-rel-plans`. `TABS` becomes `[ 'tasks', 'orgs', 'contacts', 'io', 'plans' ]`; `&tab=plans` opens it.
  - `cicRel.plans.show()`. Pure top-level helpers `relPlanLines( text )` (newline-separated text → trimmed non-empty lines) and `relPlanLinks( text )` (lines → `{ url, label }`, the first space splitting them), `relPlanUse( tpl )` (the list line wording fixed above) and `relPlanResult( r )` (the Apply result wording).
  - The tab: "New template"; the templates list (name as a button, the list line); the editor for one template: "Template name", the steps each in a fieldset with the step fields, "Move up", "Move down", "Remove step", then "Add step", "Save template", "Delete template", "Apply to upcoming Events". Field refusals under their fields; a live status line for saves and Apply results.

- [ ] **Step 1: Failing checks**: `relPlanLines`, `relPlanResult` (`{ events: 1, changed: 1, added: 0 }` → "Changed 1 step and added 0 on 1 Event or Expo."), `relPlanLinks` (`"https://a.example/f Room form\n\nhttps://b.example"` → two links, labels "Room form" and `''`) and `relPlanUse` cases run with `js_run()`; `TABS` pinned; the enqueue line; the shell has the tab and panel; the `relEsc` heuristic covers the new file.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks: pass.
- [ ] **Step 5: End to end** in spec 46:
  - "make a template on the tab": "New template", name, two steps (one with -14 days, a checklist and a link), "Save template" → listed with "2 steps · not used by any upcoming Event or Expo"; reload → the same.
  - "reorder, remove and refuse": Move down, Remove step, a step with no title → "Give every step a title." under it and nothing saved.
  - "Apply from the tab": with a plan from the template on an upcoming Event, change a step, "Apply to upcoming Events" is disabled until saved, then confirm → "Changed 1 step and added 0 on 1 Event or Expo.".
  - "markup in a step shows as text": a step titled `<img src=x onerror=alert(1)>` renders as text.
  - "the tab at phone width": 390 × 844, no sideways page scroll, fields usable.
  - Run spec 46, then 43 and 45. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `relationships-plans.js`; entries for `cic_rel_page`, `cic_rel_page_assets`, `cic_rel_page_config`, `setTab`. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): the Plan templates tab`.

### Task 7: Plan steps, checklists, links and Expos in My tasks

**Model:** mid-tier.

**Files:**
- Modify: `careers-industry-core/assets/relationships-panel.js` (`relTaskForm`, `relTaskBody`), `relationships-tasks.js`, `relationships.css`
- Test: `dev/checks.php`, spec 46

**Interfaces:**
- Consumes: Task 1's row and routes; `cicRel.expos`.
- Produces:
  - `relTaskForm( task, opts )` gains an "Expo" select (shown when `cicRel.expos` has any, or the task has an Expo), "Checklist" (textarea, one item per line; existing items' `done` kept by text) and "Links" (textarea, `relPlanLinks`'s format; move `relPlanLines`/`relPlanLinks` to `relationships-panel.js` top level if Task 6 put them in its own file, and keep one copy). Its body includes `expo`, `checklist` and `links`.
  - `relTaskBody` (the row's detail) shows: the plan line, the check line, "Ticked by the site", the checklist as checkboxes (ticking one posts the whole checklist to `POST rel/tasks/{id}` and redraws), links as `<a rel="noopener noreferrer" target="_blank">`, and the Expo as a link to `expoEdit`.
  - My tasks reads `&expo=` like `&event=` ("Showing tasks for {Expo title}." and "Show tasks for every Expo").

- [ ] **Step 1: Failing checks**: the `relEsc` heuristic covers the new markup; `relTaskForm`'s source names `expo`, `checklist`, `links`; `relationships-tasks.js` reads `expo` from `location.search`.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks: pass.
- [ ] **Step 5: End to end** in spec 46:
  - "a plan step in My tasks": a step from Task 3's plan shows "Step in the E2E Plan … plan" and its checklist; ticking "A" persists after reload; the link opens in a new tab with `rel` set.
  - "an Expo's tasks in My tasks": `&tab=tasks&expo={id}` shows "Showing tasks for E2E Plan Expo …" and only its tasks; adding a task there pre-selects the Expo.
  - "edit a checklist in the form": add a line, save → three items, the ticked one still ticked.
  - Run spec 46, then 45. Expected: pass.
- [ ] **Step 6: Docs.** Entries for the changed JS functions. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): plan steps, checklists and links in My tasks`.

### Task 8: The plan template steps CSV kind

**Model:** most capable.

**Files:**
- Modify: `careers-industry-core/inc/relationships/csv.php` (`CIC_IMP_KINDS`, `cic_imp_columns()`), `import.php` (values, ids, planner, writer), `docs/editing.md` (the column guide; the existing check keeps it equal)
- Test: `dev/checks.php`, `tests/e2e/specs/44-relationships-import.spec.js`

**Interfaces:**
- Consumes: Task 2's `cic_plan_save()`, `cic_plan_template()`, `cic_plan_templates()`, `cic_plan_clean_steps()`; phase 5's `cic_imp_values()`, `cic_imp_ids()`, `cic_imp_plan()`, `cic_imp_write()`, `cic_imp_batch()`, `cic_imp_list()`, `cic_imp_name_key()`, `cic_csv_safe()`.
- Produces:
  - Kind `steps`, label "Plan template steps", file name `plan-template-steps-…`. Columns and guide wording:
    - `id`: "The step's ID, as exported ({template ID}-{step key}). Leave empty for a new step."
    - `template`: "The template's exact name. A new name makes a new template." (required)
    - `title`: "The step." (required on a new step)
    - `days_from_event`: "Whole days from the event: -14 is two weeks before, 0 the day itself. Empty for no due date."
    - `assigned_to`: "A staff member's email. Empty for whoever starts the plan."
    - `notes`, `checklist` ("Items separated by semicolons."), `links` ("Web addresses separated by semicolons, each optionally followed by a space and a label."), `ticks_when` (keys or labels of `CIC_PLAN_CHECKS`, empty for "Staff tick it").
  - Export: one row per step, templates by name, steps in order. Import: a row matches by `id`, then by template and title (names compared as phase 5 compares them); new steps are appended in file order; fill or overwrite per field as phase 5; empty cells never change anything; nothing is deleted; a template is created by its name when no template has it.
  - Pure `cic_imp_offset_cell( string $v ): array` → `[ ?int, $error ]`.

- [ ] **Step 1: Failing checks**: `steps` in `CIC_IMP_KINDS` and `cic_imp_columns()` with the columns in order; the guide in `docs/editing.md` equals it (the existing check); `cic_imp_offset_cell` `'-14'` → -14, `''` → null, `'2.5'` → the offset refusal.
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks and PHPCS: pass.
- [ ] **Step 5: End to end** in spec 44 (its own `describe`, cleaning with `plan-reset`):
  - "plan template steps round-trip": make a template with three steps (one with a checklist, link, owner and check); export `steps`; preview the same file → 0 added, 0 updated; import → nothing changes; a second import → nothing changes.
  - "importing steps makes a template": a file with template "E2E Plan Imported" and two rows → preview 2 added; import → the template exists with both steps in order; a row with `days_from_event` `2.5` is a problem and isn't written.
  - Run spec 44. Expected: pass.
- [ ] **Step 6: Docs.** Entries and facts for the changed import functions; `docs/editing.md`'s guide. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): import and export plan template steps`.

### Task 9: Documentation close-out and the full suite

**Model:** mid-tier.

**Files:** docs only, plus fixes the full suite shows.

- [ ] **Step 1:** `cd docs/site && npm run index && npm run coverage` until nothing is missing, orphan or stale.
- [ ] **Step 2: Prose sweep** (`AGENTS.md` step 3) for every changed function and behaviour: grep `docs/site/src/content/docs/` (overviews, entries, tours, lessons, quizzes), `docs/site/src/data/glossary.json`, `docs/*.md`, the READMEs and `CONTEXT.md` for `cic_task_event_box`, "Tasks box", `cic_task_about_ok`, `cic_task_row`, `cic_event_after_save`, `cic_expo_do_save`, `cic_expo_reg_act`, `cic_expo_admin_expo`, "Event plan", "Plan template", "checklist". Update `CONTEXT.md`'s Event plan and Plan template entries to describe what was built (steps are staff tasks; one plan per Event or Expo; steps that tick themselves; Apply). Add "Relationships: Event plans and templates (phase 7)" to `docs/developing.md` (with Known limits) and "Event plans and templates" to `docs/editing.md`.
- [ ] **Step 3:** `npm run agents`, commit `docs/agents/`; `npm run check` passes; `php dev/checks.php` passes; PHPCS on every changed PHP file.
- [ ] **Step 4: Full end-to-end suite** on a rebuilt site (`npm run e2e:stop && npm run e2e:start`, then the full run, about 30 minutes). Fix anything this branch broke; record unrelated flakes.
- [ ] **Step 5: Commit** `docs: phase 7 close-out`.
