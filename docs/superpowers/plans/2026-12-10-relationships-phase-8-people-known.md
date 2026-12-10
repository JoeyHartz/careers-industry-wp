# Relationships phase 8: People the site already knows

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** After a Review Event or an Expo, every Reviewer, Panelist and Exhibitor Representative who took part is linked to a Contact (an exact match is linked on its own, a near match waits for staff in "To link", anyone else gets a new Contact), and their taking part is logged as a touchpoint on the Contact and on its Organization, once, however often the run repeats.

**Architecture:**
- One new module file, `careers-industry-core/inc/relationships/people.php`, loaded after `touchpoints.php` and `tasks.php` in the module loop. It holds the pure rules, the readers of who took part (from `inc/reviews/` and `inc/expo/` tables, read only), the run that links, creates and logs, the "To link" store, and the daily hook.
- Nothing in `inc/reviews/` or `inc/expo/` changes except one call each on the Expo screen and the Review Event screen to a section function that lives in `inc/relationships/admin.php` (the phase 7 `cic_plan_expo_section()` pattern).
- Routes in `inc/relationships/rest.php` under `ci/v1/rel/people…`, gated by `cic_rel_rest_can` and answered through `cic_rel_private()`.
- The screen is a "To link" segment of the Contacts tab on the Relationships page, drawn by a new script `careers-industry-core/assets/relationships-people.js` that `relationships.js` hands the list to, as it hands tabs to `relationships-tasks.js`.
- Touchpoints are written only through `cic_tp_add()`; Contacts only through `cic_rel_contact_save()`. Each touchpoint this phase writes carries post meta `cic_tp_source`, the key that makes the run idempotent.

**Tech stack:** PHP 8.0–8.3 on WordPress, vanilla JavaScript, CSS; `php dev/checks.php` for rules; Playwright end-to-end specs in `tests/e2e/specs/`.

**Spec:** `docs/superpowers/specs/2026-12-06-relationships-design.md`, phase 8, its `## Design` section (Phase 8, Prototype Winner A, kept on `prototype/to-link-list` at eecde78), and Global constraints. Progress log: `docs/superpowers/specs/2026-12-06-relationships-progress.md` (read phase 7's "For the next phase"; the phase 8 NEEDS_OWNER entry is superseded by this phase's entry).

## Global Constraints

Copied word for word from the brief:

Every phase plan copies this section verbatim into its Global Constraints, and every task review checks against it. Use the words in Domain words throughout.

- **Staff-only means staff-only.** Contacts, touchpoints, notes, Relationship, staff tasks, plans, knowledge pages and the saved jobs report are never on a public page, in a feed, in the public REST routes, in search or in an email to anyone but the assigned staff member. Tests check each, not just the screens.
- **Nothing public changes by accident.** Listed, In the Strip, the Employers and Community pages, Expo pages and the job feed look exactly as before for every existing Organization.
- **The person owns their own profile.** Once a Contact is connected to an account, staff can't edit the person's profile fields, and nothing staff-only is shown to them, including in their privacy export of their account (staff notes are the School's record; check `privacy.php`'s existing policy and follow it, flagging any conflict in the pull request).
- **No current students as Contacts**, and no student named in a touchpoint, task or note created by the site itself.
- **Nothing deletes on its own.** Imports, connecting, template updates and repeats never delete a record; deleting stays a deliberate staff action, logged.
- **Follow the repo.** `AGENTS.md`, `CONTEXT.md`'s words, the WordPress coding and security standards (escaped output, sanitized input, nonces on forms), and documentation in the same pull request. No Claude API calls and no new external services.
- **When the code and this brief disagree,** the code is the truth: don't bend the code to the brief. Make a ruling, record it in the ledger and the progress log, and flag it in the pull request for Joey.

This phase's own constraints:

- **Names fixed by this plan.**
  - File `careers-industry-core/inc/relationships/people.php`. The module loop becomes `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'tasks', 'task-mail', 'task-feed', 'plans', 'plan-follow', 'people', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' ]`.
  - Asset `careers-industry-core/assets/relationships-people.js`, handle `cic-relationships-people`, depending on `cic-relationships` and `cic-relationships-panel`; styles added to `careers-industry-core/assets/relationships.css` with the class prefix `cic-rel-pl__`.
  - Constants: `CIC_PEOPLE_DAYS` = 30 (how many days back the daily run looks), `CIC_PEOPLE_ROLES` = `[ 'reviewer' => 'Reviewer', 'panelist' => 'Panelist', 'moderator' => 'Moderator', 'rep' => 'Representative' ]`.
  - Options (autoload off): `cic_people_held` (the "To link" rows), `cic_people_done` (person keys already linked, → Contact ID).
  - Post meta on touchpoints: `cic_tp_source`.
  - Pure functions: `cic_people_event_key( string $kind, string $id ): string`, `cic_people_key( string $event_key, string $email ): string`, `cic_people_why( array $person, array $contact ): string`, `cic_people_summary( array $roles, string $title ): string`, `cic_people_org_summary( bool $exhibitor, string $title ): string`, `cic_people_in_window( int $end_ts, int $now ): bool`.
  - Readers: `cic_people_of_review( array $rev ): array`, `cic_people_of_expo( array $expo ): array`, `cic_people_events( int $now ): array`.
  - Writers and the run: `cic_people_run( string $kind, string $id, int $now = 0 ): array`, `cic_people_resolve( array $person, int $now ): array`, `cic_people_log_tp( string $source, array $fields, array $about ): int`, `cic_people_link( string $key, int $contact_id, int $by ): array|WP_Error`, `cic_people_create( string $key, int $by ): array|WP_Error`, `cic_people_later( string $key ): true|WP_Error`, `cic_people_tick( int $now ): array`, `cic_people_erase( string $email ): int`, `cic_people_held_rows(): array`, `cic_people_held_count( string $event_key = '' ): int`.
  - Screen pieces: `cic_people_expo_section( array $e )` and `cic_people_rev_section( array $row )` in `inc/relationships/admin.php`; admin-post action `cic_people_run`, nonce `cic_people_run`, handler `cic_people_run_post()`.
  - Routes: `GET rel/people`, `POST rel/people/(?P<key>[a-z0-9-]+)` with `action` (`link` | `create` | `later`) and `contact` (int, for `link`). `GET rel/index` gains `toLink` (int).
  - Log action `people_logged`, label "Who took part logged", in `CIC_LOG_REL_ACTIONS` and the activity log's Filter list; subject 0.
  - End-to-end spec `tests/e2e/specs/47-people-known.spec.js`; helper routes in `tests/e2e/mu-plugins/ci-e2e.php`: `people-reset`, `people-seed`, `people-run`, `people-state`. Test records are named with the prefix "E2E People ".
- **Data shapes.**
  - **Event key:** `rev-{Review Event id}` for a Portfolio Reviews Event's Review Event (uid `event-…`); `expo-{Expo id}` for an Expo, which includes the Expo's own Review Event (uid `expo-{id}`).
  - **Person key:** `{event key}-{first 12 hex of md5(lowercased email)}`, matching `[a-z0-9-]+`.
  - **A person** (what the readers return, and a held row): `{ key, event, eventTitle, day (Y-m-d, the event's start in site time), email (lowercased), name, roles (list of CIC_PEOPLE_ROLES keys, unique), title (string, may be ''), orgId (int, 0 when none), orgText (string, a Reviewer's typed organization, may be ''), userId (int) }`.
  - **`cic_people_held`:** `[ key => person + { sugg: [ { id, why } ] (1 to 5 Contact IDs, best first), held (Y-m-d) } ]`.
  - **`cic_people_done`:** `[ key => Contact ID ]`. A key there is never held again and never logged again.
  - **`cic_tp_source`:** `p:{person key}` on a person's touchpoint; `o:{event key}-{Organization ID}` on an Organization's touchpoint for that event.
  - **`cic_people_run()` returns** `{ linked: int, created: int, held: int, skipped: int, orgs: int }`: `skipped` counts students, Administrators, people with no email, and keys already done.
  - **`GET rel/people` returns** `{ events: [ { key, title, day, people: [ { key, name, email, roles: [labels], org (name of the Organization or the typed text), title, sugg: [ { id, name, email, title, orgName, why } ] } ] } ] }`, events newest day first, people by name.
  - **`POST rel/people/{key}` returns** `{ done: 'linked' | 'created' | 'later', contact: int (0 for later), name: string (the Contact's name), toLink: int }`; a key not held is 404 `cic_rel_missing`; `link` with a contact that isn't one of the row's suggestions is 400 under `fields.contact`.
- **Wording.** (Staff screens; curly apostrophes, as earlier phases.)
  - Segment button: `To link`. Count line: `1 person to link` / `{n} people to link`; with none: `Nobody to link.`
  - Event heading: `{event title}` then the date as `relDate()` writes it.
  - Person line: roles joined with " and " (`Representative and Reviewer`), then ` · ` and the Organization name or typed organization.
  - Above suggestions: `Might be:`. Why texts: `Same name`, `Same email apart from dots or a +tag`, `Email a letter or two apart`.
  - Buttons: `Link to {name} ({email})` (the first suggestion is `button-primary`, the rest `button`), `Create a new Contact`, `Not now`. Disclosure: `Compare`. Compare table column headers: the person's role line, then each suggestion's name; row headers `Name`, `Email`, `Works at`, `Job title`; a matching cell ends with ` (same)`.
  - Row status after an action: `Linked to {name}. Touchpoint logged.` / `Created a Contact for {name}. Touchpoint logged.` / `Not now. {name} comes back after the next run.`
  - Touchpoint summaries (`cic_people_summary`): `{Roles} at {event title}.` e.g. `Representative and Reviewer at Illinois Design Expo 2027.` Organization summary (`cic_people_org_summary`): `Exhibitor at {Expo title}.` for an Exhibitor, else `Took part in {event title}.`
  - Expo and Review Event screen section heading: `People who took part`. Before the event is over: `Once this event is over, the people who took part are linked to Contacts and logged as touchpoints.` After: `{n} people to link.` (or `1 person to link.`, or `Everyone who took part is linked.`) with the link `Link them on the Relationships page` (to `&tab=contacts&seg=tolink`) when n > 0, and the button `Log who took part now`. Flash after the button: `Logged who took part: {linked} linked, {created} new Contacts, {held} to link.`
  - Log detail: `{event title}: {linked} linked, {created} new Contacts, {held} to link`.
- **The rules.**
  - **Who took part.** Review Event (not the Expo's): approved Reviewers (`status = 'approved'`), only when the Review Event isn't cancelled and `cic_rev_timing( $row, $now )['past']`. Expo: when status isn't `cancelled` and `cic_expo_is_over( $e )`: Representatives (`wp_cic_expo_reps`) of Table Registrations with status `confirmed`; Panelists and moderators (`wp_cic_expo_people`, role `panelist` or `moderator`, status `accepted`) on the Expo's items with `status = 'published'`; approved Reviewers of the Expo's Review Event (uid `expo-{id}`) unless it is cancelled. Presenters are never included. One person per email per event; roles merge.
  - **Skipped, with no row, no Contact and no touchpoint:** an empty or invalid email; an email whose account `cic_contact_is_student_user()` says is a student (pending student included); an email whose account has `manage_options`; a key in `cic_people_done`.
  - **Resolve, in order:** (1) the person's account (`userId`, else `get_user_by( 'email' )`) has a connected Contact (`cic_contact_for_user()`): use it; (2) `cic_contact_by_email( $email )` finds one: use it; (3) one or more Contacts not in the Trash are near (`cic_contact_is_near( { name, email }, { name, email } )`): hold the person with up to 5 suggestions, best first (by `cic_people_why` order: email apart from dots or +tag, then a letter or two apart, then same name); (4) otherwise create through `cic_rel_contact_save( 0, $in, true )` with `name`, `email`, `title`, and `org` = the Expo registration's `org_id` for a Representative, else an Organization whose name equals `orgText` by `cic_imp_name_key()` (exactly one match), else none; when no Organization matched, a non-empty `orgText` goes into `title` as `{title}, {orgText}` (or `orgText` alone).
  - **Using an existing Contact (steps 1, 2 and staff's Link):** only empty fields among `title` and `org` are filled, through `cic_rel_contact_save( $cid, $in, false )` with just those keys; a connected Contact's locked fields are never sent (`cic_contact_locked()`). Nothing is overwritten.
  - **Touchpoints.** One per person per event: `cic_tp_add( [ date = day, kind, summary ], [ contact, org = 0 ], 0 )` then `cic_tp_source = p:{key}`, only when no `ci_touchpoint` carries that source. Kind: `portfolio_review` when the only role is reviewer; `career_fair` when roles include rep; else `event`. One per Organization per event: about the Organization only, kind `career_fair` for an Exhibitor, else `event`, summary from `cic_people_org_summary`, source `o:{event key}-{org id}`, written for each confirmed Table Registration's Organization (an Exhibitor) and for each linked or created person's Contact's current Organization, Prospects included (ruling 9).
  - **Idempotent.** A person key in `cic_people_done` or a `cic_tp_source` already present means nothing is written again; a held key is replaced in place (its suggestions recomputed), never duplicated. A second run of the same event changes nothing.
  - **Not now** removes the row from `cic_people_held` only; the next run that covers the event holds it again.
  - **The daily run** (`cic_people_tick( $now )`, called in the `cic_acct_daily` closure after `cic_plan_tick()` and before `cic_task_tick()`, guarded by `function_exists` like its neighbours) runs every event whose end is within `CIC_PEOPLE_DAYS` before `$now` (`cic_people_in_window`) and returns `{ events: n, linked, created, held }`. It does nothing when `cic_rel_on()` is false. The screen button runs one event, any age, past only.
  - **Logging.** Each run of an event that linked, created or held anyone writes one `people_logged` row (actor 0 from the daily run, the staff member from the button).
  - **Privacy.** `cic_people_erase( $email )` removes that email's held rows and done keys; it runs inside the `cic-contacts` eraser. Held rows and done keys are never exported. `CIC_WIPE`'s option list (uninstall) gains both options.
  - **Who sees it.** Everything needs `cic_rel_can()`; the sections on the Expo and Review Event screens print nothing without it.

## Rulings (to go in the progress log)

1. Ruling: The held people and done keys are two options, not a post type or table — at most a few hundred rows per year, read whole by one screen — cost if wrong: a move to a table later if Expos grow past a few thousand people.
2. Ruling: The Expo's own Review Event counts as part of the Expo (one event key, `expo-{id}`), so a Representative who also reviews gets one touchpoint naming both roles — "one per person per event" in the Design section — cost if wrong: staff see one combined line instead of two.
3. Ruling: A person's touchpoint is about the Contact only; the Organization gets its own one touchpoint per event — the Design section says one per Organization per event, and `cic_tp_add`'s fill would add one per person — cost if wrong: the Organization's panel shows names only through its Contacts' panels.
4. Ruling: The daily run looks back 30 days; older events run only from their screen's button — avoids turning years of past Review Events into Contacts on release day without staff asking — cost if wrong: staff press the button on older events they want.
5. Ruling: Accounts with `manage_options` are skipped, as phase 3 never matches Administrators — staff reviewing are not relationships — cost if wrong: a staff member who reviews gets no Contact.
6. Ruling: A Reviewer's typed organization sets the Contact's Organization only on one exact name match, else goes into the job title — never create an Organization from free text (owner's answer in Explore round 3) — cost if wrong: staff set the Organization by hand.
7. Ruling: Touchpoints written by the site have author 0 (shown as "A former staff member" today) — the run has no staff member; phase 7 ticks steps as the site the same way — cost if wrong: one label; a follow-up could show "The site".
8. Ruling: Presenters at the Expo are left out — the brief names Reviewers, Panelists and Representatives, and pitch presenters are students — cost if wrong: none for students; a faculty presenter is not logged.
9. Ruling: Prospects get touchpoints like any Organization — touchpoints are staff-only, so nothing public changes — cost if wrong: none.
10. Ruling: No plan-review pause — the config's Plan review is `pr`; Joey reviews the plan in the pull request — cost if wrong: none.

## Review Focus

1. **The same run twice, and a run after Not now:** the second run adds no touchpoint, no Contact and no held duplicate; a Not now row comes back once. Tests in Task 2 (checks) and Task 5 (spec 47).
2. **One person in two roles at one Expo, or with two emails:** two roles merge into one person and one touchpoint; two emails are two people (no guessing). Tests in Task 1 and Task 2.
3. **A student's or an Administrator's email among Representatives or Panelists:** no Contact, no row, no touchpoint, and no student name in any touchpoint summary. Tests in Task 2 and Task 5.
4. **Markup in a typed name or organization (`<b>Dana</b>`, `O'Brien & Co`):** stored as the existing cleaners store it and escaped on the screen and in the Compare table. Tests in Task 4.
5. **A connected Contact found by exact email whose account owns the title:** linking never writes a locked field, and staff's Link from "To link" never overwrites a non-empty field. Tests in Task 2 and Task 3.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/relationships/people.php | Create | Rules, readers, the run, held store, daily tick, erasure |
| careers-industry-core/inc/relationships/core.php | Modify | Module loop gains `people` |
| careers-industry-core/inc/accounts/core.php | Modify | `people_logged` in `CIC_LOG_REL_ACTIONS`, its label; daily closure calls `cic_people_tick()` |
| careers-industry-core/inc/accounts/admin.php | Modify | Activity log Filter list gains `people_logged` |
| careers-industry-core/inc/privacy.php | Modify | `cic-contacts` eraser calls `cic_people_erase()` |
| careers-industry-core/inc/uninstall-wipe.php | Modify | Wipe deletes both options |
| careers-industry-core/inc/relationships/rest.php | Modify | `rel/people` routes; `toLink` in the index |
| careers-industry-core/inc/relationships/page.php | Modify | Enqueue `relationships-people.js` |
| careers-industry-core/assets/relationships.js | Modify | "To link" segment; hands the list to `cicRel.people` |
| careers-industry-core/assets/relationships-people.js | Create | The "To link" list, rows, Compare, actions, focus |
| careers-industry-core/assets/relationships.css | Modify | `cic-rel-pl__` styles |
| careers-industry-core/inc/relationships/admin.php | Modify | `cic_people_expo_section()`, `cic_people_rev_section()`, `cic_people_run_post()` |
| careers-industry-core/inc/expo/admin.php | Modify | One guarded call after `cic_plan_expo_section` |
| careers-industry-core/inc/reviews/admin.php | Modify | One guarded call after the reviewers section |
| dev/checks.php | Modify | `// ---------- Relationships: people the site knows ----------` group, before the copy migration group |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | `people-reset`, `people-seed`, `people-run`, `people-state` |
| tests/e2e/specs/47-people-known.spec.js | Create | End-to-end spec |
| docs (Codebase pages, facts, `docs/developing.md`, `docs/editing.md`, `CONTEXT.md`, `docs/agents/`) | Modify | Per task, then the close-out |

## Parallel groups

None: tasks run in order.

---

### Task 1: Who took part (rules and readers)

**Model:** strongest, because the data rules and the readers over three modules' tables decide everything after.

**Files:**
- Create: `careers-industry-core/inc/relationships/people.php` (constants, pure functions, readers only)
- Modify: `careers-industry-core/inc/relationships/core.php` (module loop)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_rev_timing()`, `cic_rev_is_cancelled()`, the `wp_cic_rev_*` tables via `cic_rev_tables()`; `cic_expo_is_over()`, `cic_expo_get()`, `wp_cic_expo_regs`, `wp_cic_expo_reps`, `wp_cic_expo_people`, `wp_cic_expo_items`; `cic_ev_tz()` (site time for `day`).
- Produces: the constants, the six pure functions and three readers named in Global Constraints, with the person shape.

- [ ] **Step 1: Failing check.** In the new checks group, `lift()` each pure function and check: `cic_people_key('expo-7','Dana@X.com')` equals `cic_people_key('expo-7','dana@x.com')` and matches `/^expo-7-[a-f0-9]{12}$/`; `cic_people_why` gives `Same email apart from dots or a +tag` for `dana.okafor+expo@x.com` vs `danaokafor@x.com`, `Email a letter or two apart` for `marcus@lumenstudo.com` vs `marcus@lumenstudio.com`, `Same name` for equal names with unrelated emails; `cic_people_summary(['rep','reviewer'],'Expo 2027')` is `Representative and Reviewer at Expo 2027.`; `cic_people_org_summary(true,'X')` is `Exhibitor at X.`; `cic_people_in_window($now - 29*DAY_IN_SECONDS, $now)` true, 31 days false, a future end false. Source checks: the module loop lists `people` after `plan-follow`; `cic_people_of_expo` excludes role `presenter`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail (functions missing).
- [ ] **Step 3: Implement.** Readers return persons in the shape given, merging roles by lowercased email. The Expo reader merges Reps, accepted Panelists and moderators on published items, and approved Reviewers of the `expo-{id}` Review Event. `cic_people_events( $now )` lists `[ kind, id, endTs, title ]` for past, not-cancelled Review Events (not the Expo's) and Expos. Read the tables with `$wpdb->prepare`; no writes.
- [ ] **Step 4: Run** `php dev/checks.php` and `php -l` on the new file. Expected: pass.
- [ ] **Step 5: Docs.** New Codebase page `docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx` with entries for each function so far, and its facts file; update the `core.php` page's module loop line.
- [ ] **Step 6: Commit** `feat(relationships): who took part in a Review Event or Expo`.

### Task 2: The run: link, create, hold and log

**Model:** strongest, because it writes Contacts and touchpoints and holds the staff-only and student rules.

**Files:**
- Modify: `careers-industry-core/inc/relationships/people.php`, `careers-industry-core/inc/accounts/core.php`, `careers-industry-core/inc/accounts/admin.php`, `careers-industry-core/inc/privacy.php`, `careers-industry-core/inc/uninstall-wipe.php`
- Test: `dev/checks.php`, `tests/e2e/mu-plugins/ci-e2e.php`, `tests/e2e/specs/47-people-known.spec.js`

**Interfaces:**
- Consumes: Task 1's readers; `cic_contact_for_user()`, `cic_contact_by_email()`, `cic_contact_is_near()`, `cic_contact_is_student_user()`, `cic_contact_locked()`, `cic_contact_get()`, `cic_rel_contact_save()`, `cic_imp_name_key()`, `cic_orgs_all()`, `cic_tp_add()`, `cic_log()`, `cic_rel_on()`.
- Produces: `cic_people_run()`, `cic_people_resolve()`, `cic_people_log_tp()`, `cic_people_link()`, `cic_people_create()`, `cic_people_later()`, `cic_people_tick()`, `cic_people_erase()`, `cic_people_held_rows()`, `cic_people_held_count()`; the two options; `cic_tp_source`; the `people_logged` log action; helper routes `people-reset` (deletes Contacts, Organizations, touchpoints and Expos/Review Events named "E2E People …", both options' rows for them, and `cic_e2e_people`-marked records), `people-seed` (POST `{ expo: true, reps: [ {name,email} ], panelists: [...], reviewers: [ {name,email,org,title} ], contacts: [ {name,email,org} ], over: true }` → IDs, building on `plan-expo`, `plan-reg`, `expo-invite` and `cic_rev_signup` patterns with a real Organization for the registration), `people-run` (POST `{ kind, id }` → the run's counts; `{ tick: true }` runs `cic_people_tick`), `people-state` (GET → `{ held, done, touchpoints: [ { source, contact, org, summary, kind, date } ] }` for E2E People records).

- [ ] **Step 1: Failing checks.** In checks: source checks that the run never calls `wp_delete_post` or `delete_post_meta`; that `cic_people_log_tp` looks up `cic_tp_source` before `cic_tp_add`; that `cic_acct_daily`'s closure calls `cic_people_tick` after `cic_plan_tick` and before `cic_task_tick`; `people_logged` is in `CIC_LOG_REL_ACTIONS` and the Filter list; the wipe lists both options; the eraser calls `cic_people_erase`. In spec 47 (serial, `people-reset` before and after), tests: after a seeded, over Expo with two Exhibitors' Representatives, a Panelist and a Reviewer, `people-run` gives every Exhibitor's Organization exactly one `o:` touchpoint and every Reviewer's Contact one `p:` touchpoint; a second run changes nothing (`people-state` equal); a Representative whose email equals an existing Contact's is linked, not created; a near match is held with that Contact as its suggestion, and no touchpoint exists for it; a student account's email among Representatives gets nothing and its name is in no summary; an Erasure by a held person's email removes the held row.
- [ ] **Step 2: Run** `php dev/checks.php`; start the site (`npm run e2e:start` if down) and `npx playwright test --config tests/e2e/playwright.config.js 47-people-known --trace off`. Expected: the new checks and tests fail.
- [ ] **Step 3: Implement** the rules exactly as Global Constraints' "The rules". Traps: `cic_tp_add` refuses a future date, so never run an event not yet over; `cic_rel_contact_save` returns `WP_Error` on a duplicate or refused email: count that person as skipped and log nothing for it; prime meta caches before looping touchpoint lookups; write `cic_people_done[key]` only after the touchpoint is written.
- [ ] **Step 4: Run** the same commands. Expected: pass; and `vendor/bin/phpcs` on the changed PHP.
- [ ] **Step 5: Docs.** Entries for every new function in `people.mdx`; facts; the changed entries in `core.php` (accounts), `admin.php` (accounts), `privacy.php` and `uninstall-wipe.php` pages; a `CONTEXT.md` line under Touchpoint: "The site logs one when a Reviewer, Panelist or Representative took part in a Review Event or Expo."
- [ ] **Step 6: Commit** `feat(relationships): link people who took part and log their touchpoints`.

### Task 3: The "To link" routes

**Model:** mid-tier, because it follows the existing `rel/` route pattern.

**Files:**
- Modify: `careers-industry-core/inc/relationships/rest.php`
- Test: `dev/checks.php`, `tests/e2e/specs/47-people-known.spec.js`

**Interfaces:**
- Consumes: Task 2's `cic_people_held_rows()`, `cic_people_link()`, `cic_people_create()`, `cic_people_later()`, `cic_people_held_count()`; `cic_rel_rest_can`, `cic_rel_private()`, `cic_rel_missing()`, `cic_rel_args()`, `cic_contact_get()`.
- Produces: `GET rel/people`, `POST rel/people/{key}`, `toLink` in `GET rel/index`, with the shapes in Global Constraints.

- [ ] **Step 1: Failing tests.** Spec 47: signed out `GET rel/people` is 401, without the permission 403; with it, the held person appears under its event with its suggestion; `POST … action=link contact={suggestion}` answers `done: linked` and `people-state` shows one `p:` touchpoint and the key in done; `contact` not among the suggestions is 400 under `fields.contact`; an unknown key is 404 `cic_rel_missing`; `action=later` removes the row, and the next `people-run` holds it again; `link` to a Contact with a non-empty title leaves the title unchanged. Check: every new route uses `cic_rel_rest_can`.
- [ ] **Step 2: Run** the spec. Expected: fail.
- [ ] **Step 3: Implement** in `cic_rel_rest_routes()`; the key arg uses `pattern` `^[a-z0-9-]+$`.
- [ ] **Step 4: Run** checks and spec 47. Expected: pass.
- [ ] **Step 5: Docs.** `rest.mdx` entries for the new callbacks and the index's `toLink`; facts.
- [ ] **Step 6: Commit** `feat(relationships): routes for people to link`.

### Task 4: The "To link" list on the Relationships page

**Model:** strongest, because it is the prototype winner's rewrite and the design judgment in this phase.

**Files:**
- Create: `careers-industry-core/assets/relationships-people.js`
- Modify: `careers-industry-core/assets/relationships.js`, `careers-industry-core/assets/relationships.css`, `careers-industry-core/inc/relationships/page.php`
- Test: `dev/checks.php`, `tests/e2e/specs/47-people-known.spec.js`

**Interfaces:**
- Consumes: Task 3's routes and `toLink`; `relEsc`, `relDate`, `R.api`, `R.open`, the `[data-open]` handler, `R.refresh()`; the prototype `prototype/to-link-list` (`careers-industry-core/assets/relationships-prototype-to-link.js`, variant A and B's compare table) as reference only — read it with `git show prototype/to-link-list:careers-industry-core/assets/relationships-prototype-to-link.js`; copy nothing.
- Produces: `window.cicRel.people = { show(listEl, countEl) }`; the segment `['tolink', 'To link']` in `SEGS.contacts`, counted from `S.data.toLink`; `&seg=tolink` in the address opens it.

- [ ] **Step 1: Failing tests.** Spec 47 (desktop 1280 and phone 390): the Contacts tab shows "To link {n}"; the list groups rows under the event's title and date; a row shows `Might be:`, the suggestion's name (a button opening its panel), email and why; the first Link is `button-primary` and its text is `Link to {name} ({email})`; `Compare` opens the table with `Name`, `Email`, `Works at`, `Job title` rows and ` (same)` on matching cells; Link shows `Linked to {name}. Touchpoint logged.` in the row, moves focus to that status line, and the count drops; Not now shows its status; with none held the count line reads `Nobody to link.`; no horizontal scroll at 320px (`scrollWidth` ≤ 320); each button's box is at least 24 by 24; axe with `wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa` on `#cic-rel-list` finds nothing; a typed name `<b>E2E People Bold</b>` shows as text. Checks: `relationships-people.js` passes `node --check`; every interpolation goes through `relEsc` (the phase 4 heuristic check).
- [ ] **Step 2: Run** spec 47. Expected: fail.
- [ ] **Step 3: Implement** variant A as the Design section's Flow step 7 and Components say: rows by event, newest first, 100 rows then `Show {n} more` (the existing `rows()` pattern); the status line has `role="status"`; after an action focus goes to the row's status line; stacked layout below 782px; targets ≥ 24px. Use WordPress admin classes and the existing `cic-rel__` classes; new CSS under `cic-rel-pl__`. Matching in Compare is marked by the ` (same)` text, not colour alone.
- [ ] **Step 4: Run** checks, `node --check`, `bash tools/build-assets.sh` if the assets are minified there, and spec 47. Expected: pass.
- [ ] **Step 5: Docs.** New Codebase page for `relationships-people.js`; `relationships.js`, `page.php` and CSS entries; `docs/editing.md` gains `### People who took part` under the Relationships page section, describing the run, To link, Link, Create, Not now and Compare in staff words.
- [ ] **Step 6: Commit** `feat(relationships): the To link list`.

### Task 5: People who took part on the Expo and Review Event screens

**Model:** mid-tier, because it copies phase 7's Plan section and admin-post pattern.

**Files:**
- Modify: `careers-industry-core/inc/relationships/admin.php`, `careers-industry-core/inc/expo/admin.php`, `careers-industry-core/inc/reviews/admin.php`
- Test: `dev/checks.php`, `tests/e2e/specs/47-people-known.spec.js`

**Interfaces:**
- Consumes: `cic_people_run()`, `cic_people_held_count()`, `cic_people_event_key()`, `cic_rel_can()`, `cic_flash()`, `cic_expo_admin_url()`, `cic_rev_admin_url()`.
- Produces: `cic_people_expo_section( array $e )`, `cic_people_rev_section( array $row )`, `cic_people_run_post()` on `admin_post_cic_people_run`.

- [ ] **Step 1: Failing tests.** Spec 47: on an over Expo's screen, with the permission, `People who took part` shows `{n} people to link.` and the link to `&tab=contacts&seg=tolink`; `Log who took part now` runs and flashes `Logged who took part: …`; on an Expo not yet over the section shows the "Once this event is over…" sentence and no button; without the permission the heading is absent; the same on a past Review Event's screen. Checks: the handler calls `check_admin_referer( 'cic_people_run' )` before `cic_rel_can()` and refuses a kind/id whose event isn't over; both screen calls are guarded with `function_exists`.
- [ ] **Step 2: Run** spec 47. Expected: fail.
- [ ] **Step 3: Implement** after `cic_plan_expo_section( $e )` on the Expo screen, and after the reviewers section on the Review Event screen; redirect back with `#people-h`. The run logs with the staff member as actor.
- [ ] **Step 4: Run** checks, PHPCS and spec 47. Expected: pass.
- [ ] **Step 5: Docs.** Entries for the three functions in the `admin.php` (relationships) page; one line each in the Expo and Review Event `admin.php` pages for the new call; `docs/editing.md`'s new section mentions the screens.
- [ ] **Step 6: Commit** `feat(relationships): log who took part from the Expo and Review Event screens`.

### Task 6: Docs close-out and the full suite

**Model:** mid-tier.

- [ ] Write `### Relationships: people the site already knows (phase 8)` in `docs/developing.md` after the phase 7 section: the file, the rules, the options and meta, the routes, the screens, Tests, and Known limits (the 30-day window; options read whole; author 0).
- [ ] Call the Skill tool with `living-docs`, and again at most 3 times, committing what each run hands back, until its report shows `Docs check: pass` (index, coverage, `npm run agents -- --check`), with every remaining problem under `Left as is:` or `For the owner:`.
- [ ] Rebuild the site (`npm run e2e:stop && npm run e2e:start`), then run the full suite `npm run e2e -- --trace off` and `cd docs/site && npm run check`. Record the counts.
- [ ] Commit `docs(relationships): phase 8 close-out`.
