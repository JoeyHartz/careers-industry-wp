# Relationships phase 10: Staff knowledge pages

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** Staff with Manage relationships write how-tos, policies and event wrap-ups as private knowledge pages on a seventh Relationships tab, Knowledge; find them by search, by kind, from each linked Organization's panel and from each linked Event's or Expo's screen; and no knowledge page can be reached signed out or by a non-staff account, including through search, feeds and the REST API.

**Architecture:**
- A new module file `careers-industry-core/inc/relationships/knowledge.php` holds the private post type `ci_knowledge` (registered as `ci_task` is, stored `private`), the pure cleaner, the lookups, writers and readers, and the Event box and Expo section. It is loaded in the module loop in `careers-industry-core/careers-industry-core.php`, after `saved`.
- Routes go in `inc/relationships/rest.php` under `ci/v1/rel/knowledge…`, with `cic_rel_rest_can`, `cic_rel_private()` and `cic_rel_args()`, as phases 4 to 9 do. `cic_rel_org_panel()` gains a `knowledge` key.
- The screen is a seventh tab of the Relationships page (`inc/relationships/page.php`, `assets/relationships.js`) drawn by a new `assets/relationships-knowledge.js` (`cicRel.kp.show`), styled in `assets/relationships.css`; the Organization panel's Knowledge pages fold is drawn in `assets/relationships-panel.js`. The prototype on `prototype/knowledge-tab` (80104f6) is reference only: nothing is copied or merged from it.
- The Event edit screen gets a "Knowledge pages" meta box beside the Plan box; each Expo's screen gets a "Knowledge pages" section after People who took part (`inc/expo/admin.php`).

**Tech stack:** PHP 8.0–8.3 with WordPress, vanilla JavaScript, CSS; `dev/checks.php` (pure checks with `lift()`, and node for the script's pure helpers), PHPCS, Playwright end-to-end specs in `tests/e2e/specs/`, the Learn docs site in `docs/site/`.

**Spec:** docs/superpowers/specs/2026-12-06-relationships-design.md, phase 10 (and its `## Design` section, Winner A with B's marked current row), and Global constraints. Progress log: docs/superpowers/specs/2026-12-06-relationships-progress.md (read phase 9's "For the next phase").

## Global Constraints

Copied word for word from the brief:

- **Staff-only means staff-only.** Contacts, touchpoints, notes, Relationship, staff tasks, plans, knowledge pages and the saved jobs report are never on a public page, in a feed, in the public REST routes, in search or in an email to anyone but the assigned staff member. Tests check each, not just the screens.
- **Nothing public changes by accident.** Listed, In the Strip, the Employers and Community pages, Expo pages and the job feed look exactly as before for every existing Organization.
- **The person owns their own profile.** Once a Contact is connected to an account, staff can't edit the person's profile fields, and nothing staff-only is shown to them, including in their privacy export of their account (staff notes are the School's record; check `privacy.php`'s existing policy and follow it, flagging any conflict in the pull request).
- **No current students as Contacts**, and no student named in a touchpoint, task or note created by the site itself.
- **Nothing deletes on its own.** Imports, connecting, template updates and repeats never delete a record; deleting stays a deliberate staff action, logged.
- **Follow the repo.** `AGENTS.md`, `CONTEXT.md`'s words, the WordPress coding and security standards (escaped output, sanitized input, nonces on forms), and documentation in the same pull request. No Claude API calls and no new external services.
- **When the code and this brief disagree,** the code is the truth: don't bend the code to the brief. Make a ruling, record it in the ledger and the progress log, and flag it in the pull request for Joey.

This phase's own constraints:

- **Names fixed by this plan.**
  - File `careers-industry-core/inc/relationships/knowledge.php`; module loop entry `'knowledge'` right after `'saved'` in `careers-industry-core/careers-industry-core.php`.
  - Post type `ci_knowledge` (labels "Knowledge pages" / "Knowledge page"), registered exactly as `ci_task` is (`cic_task_register()`, `inc/relationships/tasks.php:20`): every capability `cic_manage_relationships`, `capability_type` `[ 'cic_knowledge', 'cic_knowledges' ]`, `public`, `publicly_queryable`, `show_in_rest`, `show_in_nav_menus`, `has_archive`, `rewrite`, `query_var`, `show_ui`, `show_in_menu` and `can_export` all false, `exclude_from_search` true, `delete_with_user` false, supports `title`, `editor`, `author`, `revisions` off. Stored with `post_status` `private` (ruling 2).
  - Constant `CIC_KP_KINDS = [ 'howto' => 'How-to', 'policy' => 'Policy', 'wrapup' => 'Event wrap-up' ]`.
  - Pure functions: `cic_kp_clean( array $in, bool $create ): array` (returns `[ $fields, $errors ]`), `cic_kp_ids( $v, int $max ): array`.
  - Lookups: `cic_kp_events(): array`, `cic_kp_expos(): array`.
  - Writers: `cic_kp_add( array $in, int $by )` → int ID or `WP_Error`; `cic_kp_update( int $id, array $in, int $by )` → int ID or `WP_Error`; `cic_kp_delete( int $id, int $by )` → true or `WP_Error`.
  - Readers: `cic_kp_row( int $id ): array`, `cic_kp_list(): array`, `cic_kp_for( string $kind, int $id ): array` (`$kind` `event`, `expo` or `org`; short rows, newest updated first).
  - Screens on other pages: `cic_kp_event_box_add()` (meta box `cic-knowledge`, "Knowledge pages", `ci_event`, side, on `add_meta_boxes_ci_event`), `cic_kp_event_box( WP_Post $post )`, `cic_kp_expo_section( array $e )` (called from `inc/expo/admin.php` right after the `cic_people_expo_section( $e )` call, guarded by `function_exists` as that call is), and `cic_kp_box_list( string $kind, int $id ): string` shared by both.
  - Routes: `GET ci/v1/rel/knowledge`, `POST ci/v1/rel/knowledge`, `POST ci/v1/rel/knowledge/(?P<id>\d+)`, `DELETE ci/v1/rel/knowledge/(?P<id>\d+)`. Callbacks `cic_rel_rest_kp_list`, `cic_rel_rest_kp_add`, `cic_rel_rest_kp_update`, `cic_rel_rest_kp_delete`. Args through `cic_rel_args( [ 'title', 'kind', 'text', 'events', 'expos', 'orgs' ], [ 'id' ] )` (the three lists sent as comma-separated ID strings).
  - `cic_rel_org_panel()` gains the key `knowledge`: `cic_kp_for( 'org', $oid )`.
  - Log action `knowledge_deleted` (label "Knowledge page deleted", detail the page's title), subject the page ID; in `CIC_LOG_REL_ACTIONS` (not `CIC_LOG_ORG_ACTIONS`) and the activity log's Filter list (`inc/accounts/admin.php`, `cic_accounts_activity`). `ci_knowledge` joins `CIC_WIPE_POST_TYPES` (`inc/uninstall-wipe.php`).
  - Screen: tab `#cic-rel-tab-knowledge` (`data-tab="knowledge"`, last in `TABS`), panel `<div class="cic-rel__knowledge" id="cic-rel-knowledge" role="tabpanel" aria-labelledby="cic-rel-tab-knowledge" hidden>`, script `careers-industry-core/assets/relationships-knowledge.js` (handle `cic-relationships-knowledge`, after `cic-relationships-saved`), `window.cicRel.kp = { show }`, CSS prefix `cic-rel-kp__` in `assets/relationships.css`. Pure top-level helpers in the script: `relKpFormat( text )`, `relKpLinkLine( page )`, `relKpUpdated( page )`, `relKpCount( n, q )`, `relKpMatch( page, words )`.
  - Address: `&tab=knowledge` opens the tab; `&tab=knowledge#kn-{id}` opens that page; `&tab=knowledge&event={id}`, `&expo={id}` or `&org={id}` opens Add a page with that link filled in.
  - Panel fold key `knowledge`, after `notes` in `FOLDS.org`, title "Knowledge pages", open by default when it has any pages.
  - `cic_rel_page_config()` gains `kp: { kinds: CIC_KP_KINDS, events: cic_kp_events(), expos: cic_kp_expos() }`.
  - Test spec `tests/e2e/specs/49-knowledge-pages.spec.js`; helper routes `kp-reset`, `kp-seed`, `kp-get` in `tests/e2e/mu-plugins/ci-e2e.php`; test pages titled with the prefix `E2E KP ` and marked with meta `cic_e2e_kp`.
- **Data shapes.**
  - Stored: title in `post_title` (as written through `cic_tp_text()`, at most 200 characters, required); text in `post_content` (literal through `cic_tp_text()`, at most 50,000 characters, may be empty); kind in meta `cic_kp_kind` (a `CIC_KP_KINDS` key, required); links as repeated single-value meta rows `cic_kp_event` (Event post ID), `cic_kp_expo` (Expo row ID) and `cic_kp_org` (Organization post ID), one row per link, each list at most 50, no duplicates; last editor in meta `cic_kp_by` (user ID; the creator at first). "Updated" is `post_modified`, so every save touches the post (`wp_update_post` always runs, ruling 6).
  - `cic_kp_clean()` takes `title`, `kind`, `text` and the lists `events`, `expos`, `orgs` (each an array of IDs, or a comma-separated string); with `$create` every field is cleaned, otherwise only keys present. `$errors` keyed `title`, `kind`, `text`, `events`, `expos`, `orgs`.
  - Row (`cic_kp_row()`, the list route and the reading view): `{ id: int, title: string, kind: 'howto'|'policy'|'wrapup', text: string, events: [ { id, title, date } ], expos: [ { id, title, date } ], orgs: [ { id, name } ], at: 'Y-m-d' (site time, from post_modified), by: string }`. A linked record that is gone or in the Trash keeps its entry with `title`/`name` `''` and `gone: true`. `by` is the editor's display name, or "a former staff member" when that account is gone or has lost Manage relationships.
  - Short row (`cic_kp_for()`, the fold and the Event and Expo lists): `{ id, title, kind, at, by }`.
  - `GET rel/knowledge` → `{ pages: [ row, … ] }`, newest `at` first, then title, then ID; every page (no paging on the server).
  - `POST rel/knowledge` → 201 `{ page: row }`; `POST rel/knowledge/{id}` → `{ page: row }`; `DELETE rel/knowledge/{id}` → `{ deleted: id }`. A refusal is `cic_bad( 'Not saved. Check the fields marked below.', $errors )` (400, `data.fields`); a page that's gone is `cic_rel_missing()` (404).
  - `cic_kp_events()`: every `ci_event` not in the Trash or an auto-draft, newest start first (no start last), then title; at most 500; `[ { id, title, date } ]` with `date` `Y-m-d` in `cic_ev_tz()` or `''`. `cic_kp_expos()`: every row of `cic_expo_all()` that isn't cancelled, newest start first, `[ { id, title, date } ]`.
- **Wording.** Staff strings use the curly apostrophe (phase 3 ruling 17).
  - Tab: "Knowledge". Search label and placeholder: "Search knowledge pages by title, text, Event or Organization".
  - Segments: "All", "How-to", "Policy", "Event wrap-up", each followed by its count. Button: "Add a page".
  - Count line (the tab's only live region besides the reading view's status line): no search, "1 knowledge page." / "{n} knowledge pages."; with a search, "1 page matches “{q}”." / "{n} pages match “{q}”."; after a delete, "Page deleted.".
  - Row: the title (a button), the kind as a chip, the link line ("Spring Expo 2026, Acme Labs": Events, then Expos, then Organizations, gone ones as "a deleted Event", "a deleted Expo", "a deleted Organization"), and on the right "Updated {relDate(at)} by {by}".
  - Empty: "No knowledge pages yet." With a search or segment that matches none: "No knowledge pages match.". Show more: "Show {n} more" as the existing lists word it.
  - Reading view: back link "All knowledge pages"; buttons "Edit" and "Delete"; heading "Linked to"; lines "Event: {title}", "Expo: {title}", "Organization: {name}"; none: "Not linked to an Event, Expo or Organization."; status line "Saved." after a save. Delete confirm: "Delete “{title}”? This can’t be undone.".
  - Form: heading "Add a page" or "Edit {title}"; labels "Title", "Kind", "Text", "Events", "Expos", "Organizations"; the Text hint "A blank line starts a new paragraph. Start a line with ## for a heading, or - for a list. Web addresses become links."; picker first option "Choose…", button "Add", each chosen item a chip with "Remove" (accessible name "Remove {name}"); buttons "Save page" and "Cancel". Leaving with typed changes asks "Leave without saving? What you typed will be lost.".
  - Refusals: lead "Not saved. Check the fields marked below."; "Title: give the page a title."; "Kind: choose How-to, Policy or Event wrap-up."; "Text: keep it under 50,000 characters."; "Events: choose at most 50." (and the same for Expos and Organizations).
  - Fold: title "Knowledge pages"; summary the count, or "None yet"; empty "No knowledge pages about this Organization yet."; each row the title as a link to `&tab=knowledge#kn-{id}`, then "{Kind}, updated {relDate(at)} by {by}"; a link-styled button "Add a page" to `&tab=knowledge&org={id}`.
  - Event box title "Knowledge pages"; empty "No knowledge pages about this Event yet."; Expo section heading "Knowledge pages", empty "No knowledge pages about this Expo yet."; each lists the titles as links to the tab and ends with the link "Add a page".
  - Log label "Knowledge page deleted".
- **The rules.**
  - Only `cic_rel_can()` sees or changes anything: every route uses `cic_rel_rest_can`, the tab and fold exist only on the Relationships page (already `cic_manage_relationships`), and the Event box and Expo section draw nothing without `cic_rel_can()`. `cic_rel_on()` off hides the screens (the page and boxes) as for every other part of the module; data rules don't depend on it.
  - Links are checked when they change: an added Event must be a `ci_event` not in the Trash, an Expo a `cic_expo_get()` row, an Organization a `ci_org` not in the Trash; an ID that is already linked and has since gone is kept (phase 6 ruling 34's pattern), so a page about a deleted Event can still be edited. A bad new ID is a 404 `cic_rel_missing()`.
  - Nothing deletes a page on its own: deleting an Event, Expo or Organization leaves the page and its link (shown as gone); deleting or erasing a staff account leaves the pages (`delete_with_user` false). Only `cic_kp_delete()` removes one, and it deletes first, then logs `knowledge_deleted`, returning a `WP_Error` on failure (phase 4's pattern).
  - Knowledge pages are never in a privacy export or erased by email (they are the School's record and about no one; the editor is a staff account, which Erasure skips by existing policy).
  - The light formatting is drawn only in the browser, by `relKpFormat()`: the text is escaped first; blocks split on blank lines; a line starting `## ` is an `<h3>`, a run of lines starting `- ` is one `<ul>`, other lines are a `<p>` joined with `<br>`; an `http://` or `https://` address (ending before whitespace or `<`, trailing `.,;:!?)` left out) becomes a link with `rel="noopener noreferrer"` and `target="_blank"`. Nothing else is markup: `<b>` shows as typed, `javascript:` stays text.
  - Search runs in the browser over the loaded pages: each space-separated word, lowercased, must appear in the title, the text, or the link line (`relKpMatch()`); with a search, segments still filter (unlike the Organizations search, because the kinds are one list).
  - Order: newest `at` first, then title, then ID; 25 rows, then Show more.

## Rulings (to go in the progress log)

1. Ruling: knowledge pages link to Expos as well as Events (a third picker, "Expos", and a Knowledge pages section on each Expo's screen) — the brief says "Events", but CONTEXT.md says the Expo is not an Event, and the design's own story is an Expo wrap-up; tasks made the same call (`cic_task_expo`, phase 7 ruling 2) — cost if wrong: one picker and one section to remove. Review Events aren't linked: a Review Event belongs to an Event or an Expo.
2. Ruling: pages are stored with `post_status` `private`, not `publish` as tasks are — a second lock: even a query that names the type returns nothing to someone without `cic_manage_relationships` (`read_private_posts` maps to it) — cost if wrong: none for staff; readers must name the status.
3. Ruling: links are repeated single-value meta rows (`cic_kp_event`, `cic_kp_expo`, `cic_kp_org`), not one array — so the fold, the Event box and the Expo section find pages with one meta query — cost if wrong: none.
4. Ruling: the text limit is 50,000 characters and over it is refused, not cut — a wrap-up is long, and cutting staff's text silently loses it — cost if wrong: a limit to change.
5. Ruling: the light formatting is drawn only in the browser; PHP never renders a page's text (the Event and Expo lists show titles only) — one renderer, tested with the pure helpers — cost if wrong: a PHP twin if a later screen needs the text.
6. Ruling: "Updated {date} by {name}" comes from `post_modified` and `cic_kp_by`, and every save writes the post — no revisions are kept, as the design says — cost if wrong: two staff saving at once, the later save wins (a Known limit).
7. Ruling: the Event picker lists every Event not in the Trash, up to 500, newest first, not `cic_task_events()`'s last 90 days — wrap-ups and how-tos are about past Events — cost if wrong: a long select on a site with many Events.
8. Ruling: a search keeps the chosen segment — the kinds are one list, so "Policy" plus a word is a useful narrowing — cost if wrong: one line in `relKpMatch()`'s caller.
9. Ruling: knowledge pages are never in a privacy export or erased by email — they are the School's record about no one, as phase 6 rules for tasks — cost if wrong: an exporter to add. Flagged in the pull request.
10. Ruling: `CONTEXT.md` gains **Knowledge page** — a new staff-only record the interface names — cost if wrong: one glossary entry.
11. Ruling: no plan-review pause, as in phases 2 to 9; Joey reviews the plan in the pull request — the config says Plan review: pr — cost if wrong: none.
12. Ruling: the phase branch is `claude/relationships-phase-10-knowledge-pages`, cut from `relationships-phase-10-needs-prototype`, which carries the Design section and the NEEDS_OWNER log entry this phase's entry replaces — cost if wrong: none.

## Review Focus

1. **Signed out, a student, and an Administrator without Manage relationships, trying every door:** `/?p={id}`, `/?post_type=ci_knowledge&p={id}`, `/?s={a word only in the page}`, `/?s={word}&feed=rss2`, `/feed/`, `/wp-json/wp/v2/search?search={word}`, `/wp-json/wp/v2/types`, `/wp-sitemap.xml`, `/wp-json/ci/v1/rel/knowledge` (401 or 403), `wp-admin/post.php?post={id}&action=edit` and `wp-admin/edit.php?post_type=ci_knowledge`: none shows the title or text. Tests in Task 2.
2. **Markup and odd text in a title or text** (`<script>`, `<b>`, `javascript:alert(1)`, `&amp;`, an emoji, CRLF line ends, a `##` with no space, 50,001 characters): stored literally, shown escaped, only http(s) links made, the over-long text refused with its message. Tests in Tasks 1 and 3.
3. **A linked Event, Expo or Organization deleted or trashed after linking:** the page still lists it as "a deleted …", can be edited and saved without removing it, and its other links still save; adding a gone ID is a 404. Tests in Tasks 1 and 2.
4. **The Event edit screen and the Expo screen for someone without the permission, and with the module switched off:** no box, no section, no page titles. Tests in Task 2.
5. **Phone and keyboard:** at 320 CSS px no sideways scroll on the list, the page and the form; after Save focus is on the page heading and "Saved." is announced from a status region that stays in place (round 1 finding 1); after back, focus is on the row it came from, marked current. Tests in Task 3.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/relationships/knowledge.php | Create | Post type, kinds, cleaner, lookups, writers, readers, the Event box and Expo section |
| careers-industry-core/careers-industry-core.php | Modify | `'knowledge'` in the module loop after `'saved'` |
| careers-industry-core/inc/accounts/core.php | Modify | `knowledge_deleted` in `CIC_LOG_REL_ACTIONS` and `cic_log_label()` |
| careers-industry-core/inc/accounts/admin.php | Modify | `knowledge_deleted` in the activity log's Filter list |
| careers-industry-core/inc/uninstall-wipe.php | Modify | `ci_knowledge` in `CIC_WIPE_POST_TYPES` |
| careers-industry-core/inc/relationships/rest.php | Modify | The four routes, `cic_rel_org_panel()`'s `knowledge` |
| careers-industry-core/inc/relationships/page.php | Modify | The tab, its panel, the script, `kp` config |
| careers-industry-core/inc/expo/admin.php | Modify | Call `cic_kp_expo_section( $e )` after the People section |
| careers-industry-core/assets/relationships-knowledge.js | Create | The Knowledge tab: list, reading view, form, pickers, renderer |
| careers-industry-core/assets/relationships.js | Modify | `TABS`, `own()`, `setTab()` for `knowledge` |
| careers-industry-core/assets/relationships-panel.js | Modify | The Knowledge pages fold |
| careers-industry-core/assets/relationships.css | Modify | `cic-rel-kp__` styles |
| dev/checks.php | Modify | Pure checks and source checks |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | `kp-reset`, `kp-seed`, `kp-get` |
| tests/e2e/specs/49-knowledge-pages.spec.js | Create | Routes, privacy doors, screens |
| tests/e2e/specs/45-staff-tasks.spec.js | Modify | The tab list gains Knowledge |
| CONTEXT.md, docs/developing.md, docs/editing.md, docs/site/…, docs/agents/ | Modify | Docs |
| .claude/project.md | Modify | `49-knowledge-pages` in the Relationships row of Features |

## Parallel groups

None: tasks run in order.

---

### Task 1: The knowledge page record

**Model:** strongest, because it is the data model and the staff-only boundary's first lock.

**Files:**
- Create: `careers-industry-core/inc/relationships/knowledge.php` (everything but the Event box and Expo section, which Task 2 adds)
- Modify: `careers-industry-core/careers-industry-core.php`, `careers-industry-core/inc/accounts/core.php`, `careers-industry-core/inc/accounts/admin.php`, `careers-industry-core/inc/uninstall-wipe.php`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_tp_text( string $text, int $max ): string` (`touchpoints.php:102`); `cic_rel_can( $uid = 0 )`; `cic_rel_missing()` (`rest.php:32`, loaded later in the loop but called only at run time); `cic_expo_all()`, `cic_expo_get()`; `cic_ev_tz()`; `cic_log( $action, $subject, $detail, $by )`; the `ci_task` registration pattern.
- Produces: everything under "Names fixed" for `knowledge.php` except `cic_kp_event_box_add`, `cic_kp_event_box`, `cic_kp_expo_section`, `cic_kp_box_list`; the row shapes; `knowledge_deleted`.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, lift `cic_kp_clean` and `cic_kp_ids` (and `cic_tp_text` if not already lifted) and check:
  - `cic_kp_clean( [ 'title' => '  Gifts  ', 'kind' => 'policy', 'text' => "a\r\nb" ], true )` gives title "Gifts", kind "policy", text "a\nb", events/expos/orgs `[]`, no errors.
  - Empty title → `errors['title']` "Title: give the page a title."; kind `'faq'` → "Kind: choose How-to, Policy or Event wrap-up."; text of 50,001 characters → "Text: keep it under 50,000 characters." and 50,000 passes.
  - `'<script>x</script> & <b>y</b>'` as a title is kept literally (`cic_tp_text`'s rules).
  - `cic_kp_ids( '3, 3,x,0,-2,7', 50 )` is `[ 3, 7 ]`; `cic_kp_ids( [ 4, '4', 9 ], 50 )` is `[ 4, 9 ]`; 51 distinct IDs with `$max` 50 makes `cic_kp_clean` report "Events: choose at most 50." under `events`.
  - With `$create` false, `cic_kp_clean( [ 'kind' => 'howto' ], false )` returns only `kind`.
  - Source checks: `cic_kp_register()` uses `register_post_type( 'ci_knowledge'` with `'publicly_queryable'  => false`, `'show_in_rest'        => false`, `'exclude_from_search' => true`, `'query_var'           => false`, `'can_export'          => false`, `'delete_with_user'    => false`, and every capability mapped to `cic_manage_relationships`; the writers insert with `'post_status' => 'private'`; `cic_kp_delete()` calls `wp_delete_post` before `cic_log( 'knowledge_deleted'`; `knowledge_deleted` is in `CIC_LOG_REL_ACTIONS`, not `CIC_LOG_ORG_ACTIONS`, labelled "Knowledge page deleted", and in the Filter list; `ci_knowledge` is in `CIC_WIPE_POST_TYPES`; `privacy.php` doesn't name `ci_knowledge`; the module loop has `'saved', 'knowledge'`.
  - Update the existing checks that pin `CIC_LOG_REL_ACTIONS` (`dev/checks.php:3894`) and the module loop list to include the new entries.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail because `knowledge.php` doesn't exist.
- [ ] **Step 3: Implement.** Copy `tasks.php`'s style (docblocks, `if ( ! defined( 'ABSPATH' ) ) exit;`). Keep `cic_kp_clean` and `cic_kp_ids` pure. Writers: `cic_kp_add()` inserts with `wp_insert_post( [ 'post_type' => 'ci_knowledge', 'post_status' => 'private', 'post_author' => $by, … ], true )` with kses off around the insert as `cic_tp_insert()` does, then writes kind, links (delete the meta key, then `add_post_meta` per ID) and `cic_kp_by`. `cic_kp_update()` checks only links that differ from the stored ones (Rules), writes the post every time, then the meta. A gone page (not `ci_knowledge`, or in the Trash) is `cic_rel_missing()`. Readers prime meta with `update_meta_cache( 'post', $ids )`; `cic_kp_list()` and `cic_kp_for()` query with `'post_status' => 'private'`, `numberposts` -1, order as the Rules say; `cic_kp_for()` uses one `meta_query` on `cic_kp_{kind}`. Register `knowledge_deleted` beside `saved_export` in `core.php` and `admin.php`.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l` on each changed PHP file, `vendor/bin/phpcs` on them. Expected: pass.
- [ ] **Step 5: Docs.** Create the Codebase page `docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx` (one `<Function>` entry per function, following `tasks.mdx`) and its facts `docs/site/src/data/facts/careers-industry-core/inc/relationships/knowledge.php.json`. Update the entries that list the module loop, `CIC_LOG_REL_ACTIONS`, `cic_log_label` and `CIC_WIPE_POST_TYPES`. Add **Knowledge page** to `CONTEXT.md` (staff-only page: a How-to, Policy or Event wrap-up, linked to Events, Expos and Organizations; never public, never in an export). Start "Relationships: staff knowledge pages (phase 10)" in `docs/developing.md` with the record, the rules and Known limits (later save wins; every page loads in the tab; the Event picker stops at 500). Leave stamping to Task 4.
- [ ] **Step 6: Commit** `feat(relationships): knowledge page record`.

### Task 2: Routes, the panel's data, the Event box and the Expo section, and every door closed

**Model:** strongest, because it is the staff-only boundary the phase is judged on.

**Files:**
- Modify: `careers-industry-core/inc/relationships/rest.php`, `careers-industry-core/inc/relationships/knowledge.php`, `careers-industry-core/inc/expo/admin.php`
- Test: `dev/checks.php`, `tests/e2e/mu-plugins/ci-e2e.php`, `tests/e2e/specs/49-knowledge-pages.spec.js`

**Interfaces:**
- Consumes: Task 1's writers and readers; `cic_rel_rest_can`, `cic_rel_private()`, `cic_rel_args()`, `cic_bad()`; `cic_task_event_box_add()`'s pattern (`inc/relationships/admin.php:95`); `cic_people_expo_section()`'s call site (`inc/expo/admin.php:1033`); spec 45's `task-revoke` and spec 42's `contact-account` helpers for a non-staff Administrator and a student.
- Produces: the four routes and their callbacks; `cic_rel_org_panel()`'s `knowledge`; `cic_kp_event_box_add`, `cic_kp_event_box`, `cic_kp_expo_section`, `cic_kp_box_list`; helper routes `kp-reset` (deletes pages titled "E2E KP …" or marked `cic_e2e_kp`, then runs `plan-reset` for its Events and Expos), `kp-seed` (POST `{ pages: [ { title, kind, text, events, expos, orgs } ] }` → `{ ids }`, written through `cic_kp_add()` as user 1, marked), `kp-get` (GET `?id=` → the stored post's status, type and meta, for asserting what was written).

- [ ] **Step 1: Failing check.** `dev/checks.php`: the four routes are registered with `cic_rel_rest_can` and answer through `cic_rel_private()`, args through `cic_rel_args()`; `cic_rel_org_panel()` returns `knowledge`; `cic_kp_event_box_add()` and `cic_kp_expo_section()` start with `if ( ! cic_rel_can() )`. Spec 49 (`test.describe.serial`, seeded through `kp-seed`, with an Event and an Expo from spec 46's `plan-event` and `plan-expo`):
  - Staff: `GET rel/knowledge` lists the seeded pages newest first in the row shape; `POST rel/knowledge` makes one (201) and `kp-get` shows `post_status` `private`; `POST rel/knowledge/{id}` changes the title and adds an Organization; refusals give each field message from Wording under `data.fields`; adding a trashed Organization is 404 `cic_rel_missing`; a page whose linked Event was then trashed reads `gone: true` and saves a title change with the link kept; `DELETE` removes it and `imp-log?action=knowledge_deleted` shows the title as detail; `GET rel/org/{id}`'s panel has `knowledge` with the page.
  - **Every door, signed out, as a student and as an Administrator without Manage relationships:** Review Focus 1's list, each answering with no page title or a unique word from the text in its body (404, 401, 403 or a page without it); the REST route is 401 signed out and 403 for the other two.
  - The Event edit screen shows the "Knowledge pages" box with the page's title for staff, and no box for the Administrator without the permission; the Expo screen likewise; with the module switched off (`relp-switch`), neither shows.
- [ ] **Step 2: Run** `php dev/checks.php` and `npx playwright test --config tests/e2e/playwright.config.js 49-knowledge-pages` (start the site first: `setsid -f sh -c 'dockerd > /tmp/dockerd.log 2>&1'` if Docker isn't running, then `npm run e2e:start`). Expected: the new checks and tests fail.
- [ ] **Step 3: Implement.** Routes in `cic_rel_rest_routes()` after the saved routes. The update callback sends only keys present in the request to `cic_kp_update()`. The Event box and Expo section draw `cic_kp_box_list()`: an unordered list of titles, each a link to `admin.php?page=cic-relationships&tab=knowledge#kn-{id}`, then "Add a page" to `&tab=knowledge&event={id}` (or `&expo=`), all escaped (`esc_url`, `esc_html`). Register the box on `add_meta_boxes_ci_event` with `cic_rel_on()` and `cic_rel_can()` checked. If any door in Review Focus 1 shows a page, close it at its source (a filter in `knowledge.php`), never by hiding output. Helper routes follow the `sj-*` pattern.
- [ ] **Step 4: Run** the commands from Step 2, `vendor/bin/phpcs` on the changed PHP, and specs 41, 43 and 46 (`41-relationships 43-relationships-page 46-event-plans`). Expected: pass.
- [ ] **Step 5: Docs.** Update `rest.mdx` (four route entries and the panel's `knowledge` key), its facts, `knowledge.mdx` (the box and section), the `expo/admin` screens entry, and the routes list in `docs/developing.md`'s phase 10 section, with how each door is closed.
- [ ] **Step 6: Commit** `feat(relationships): knowledge page routes, Event box and Expo section`.

### Task 3: The Knowledge tab and the Organization fold

**Model:** strongest, because it is the screen the design decided, with keyboard, focus, escaping and phone rules.

**Files:**
- Create: `careers-industry-core/assets/relationships-knowledge.js`
- Modify: `careers-industry-core/inc/relationships/page.php`, `careers-industry-core/assets/relationships.js`, `careers-industry-core/assets/relationships-panel.js`, `careers-industry-core/assets/relationships.css`
- Test: `dev/checks.php`, `tests/e2e/specs/49-knowledge-pages.spec.js`, `tests/e2e/specs/45-staff-tasks.spec.js`

**Interfaces:**
- Consumes: Task 2's routes and the panel's `knowledge`; `cicRel.api`, `relEsc`, `relDate` (`relationships.js`); `cicRel.data.orgs` for the Organizations picker; `cicRel.kp` config from `cic_rel_page_config()`; the Saved jobs tab's wiring (`relationships.js:119`, `:121`, `setTab()`), its segment buttons with `aria-pressed`, and phase 4's count line and Show more.
- Produces: the tab, `cicRel.kp.show()`, the pure helpers named above, the fold.

- [ ] **Step 1: Failing check.** `dev/checks.php` (run the pure helpers with node, as the checks for `relationships-people.js` do):
  - `relKpFormat( "## Next time\n- Book the dock\n- Open early\n\nSee https://example.edu/a." )` is `<h3>Next time</h3><ul><li>Book the dock</li><li>Open early</li></ul><p>See <a href="https://example.edu/a" target="_blank" rel="noopener noreferrer">https://example.edu/a</a>.</p>`.
  - `relKpFormat( '<b>x</b> javascript:alert(1)' )` is `<p>&lt;b&gt;x&lt;/b&gt; javascript:alert(1)</p>`; `"##no space"` is a paragraph; a line and the next line in one block join with `<br>`.
  - `relKpLinkLine( { events: [ { title: 'Spring Expo 2026' } ], expos: [ { gone: true } ], orgs: [ { name: 'Acme' } ] } )` is "Spring Expo 2026, a deleted Expo, Acme".
  - `relKpUpdated( { at: '2026-05-02', by: 'Dana Lee' } )` is "Updated " + `relDate('2026-05-02')` + " by Dana Lee".
  - `relKpCount( 1, '' )` "1 knowledge page.", `relKpCount( 3, 'dock' )` "3 pages match “dock”.", `relKpCount( 1, 'dock' )` "1 page matches “dock”.".
  - `relKpMatch( page, [ 'dock', 'expo' ] )` true when both words are in the title, text or link line, case-insensitive.
  - Source checks: every interpolation in `relationships-knowledge.js` goes through `relEsc` or `relKpFormat`; `FOLDS.org` has `knowledge` right after `notes`; `TABS` ends with `'knowledge'`.
  - Spec 49 screen tests: the tab lists seeded pages with counts per segment; search narrows as staff type and the count line reads per Wording; opening a row shows the page with `#kn-{id}` in the address, and a reload opens it again; back returns focus to that row, which has `aria-current="true"`; Add a page with an empty title shows "Title: give the page a title." under Title and keeps the typed text; a saved page shows "Saved." in a status region that existed before the save (assert the element handle is the same); Edit, add an Organization through its picker, Save, and the Organization's panel shows the Knowledge pages fold with the page, whose link opens it; `&tab=knowledge&org={id}` opens Add a page with that Organization chosen; Delete asks, then the list says "Page deleted."; a page titled `<img src=x onerror=alert(1)>` shows the text literally and no dialog fires; at 320×800 the list, the page and the form have `scrollWidth` 320. Spec 45's tab list gains "Knowledge".
- [ ] **Step 2: Run** `php dev/checks.php` and spec 49. Expected: the new checks and tests fail.
- [ ] **Step 3: Implement.** Layout A from the design (reference only: `prototype/knowledge-tab` at 80104f6; copy nothing): the list, then the page in place of the list, then the form at the tab's width. Keep one status region in the reading view, drawn once per tab visit and only its text set after a redraw (round 1 finding 1). Focus moves to the page heading (`tabindex="-1"`) on open and after Save, to the row on back, to the first bad field on a refusal, and to "Add a page" after Delete. Load `GET rel/knowledge` once per tab visit and again after a save or delete. The Organizations picker reads `cicRel.data.orgs` (Prospects included, as the task form's does); Events and Expos read `cicRel.kp`. Read `#kn-{id}` and `&event`, `&expo`, `&org` on show. Ask the Leave question before back, Cancel or another tab when the form has typed changes (phase 4's `typed()` idea). Styles only with `cic-rel-kp__` and WordPress admin's own classes; the reading text sits in a white box at most 720px wide.
- [ ] **Step 4: Run** `php dev/checks.php`, `node --check` on the changed scripts, specs 49, 43, 45 and 48 (`49-knowledge-pages 43-relationships-page 45-staff-tasks 48-saved-jobs`), and the accessibility spec `07-accessibility`. Expected: pass.
- [ ] **Step 5: Docs.** Create `relationships-knowledge-js.mdx` and its facts (following `relationships-saved-js.mdx`); update the entries for `page.php` (`cic_rel_page`, `cic_rel_page_assets`, `cic_rel_page_config`), `relationships.js` (`setTab`, the tab list), `relationships-panel.js` (`relFoldSummary`, the fold list) and `relationships.css`. Add "Knowledge pages" to `docs/editing.md`'s Relationships page section: the tab, the kinds, the light formatting, linking to Events, Expos and Organizations, and where the links show, in the voice file's words.
- [ ] **Step 6: Commit** `feat(relationships): Knowledge tab and Organization fold`.

### Task 4: Docs close-out and the full suite

**Model:** mid-tier, because it follows the living-docs steps.

**Files:** whatever `living-docs` hands back; `.claude/project.md` (the Relationships row of Features gains `49-knowledge-pages`).

- [ ] **Step 1.** Call the Skill tool with `living-docs` (dev-skills; read `DS/skills/living-docs/SKILL.md` when no plugin) once, and again at most 3 times, committing the files each run hands back before the next. It runs `cd docs/site && npm run index && npm run coverage`, stamps each touched page (`node scripts/stamp.mjs <page.mdx>`), sweeps the prose (overviews, tours, lessons, quizzes, `glossary.json`, `docs/*.md`, READMEs, `CONTEXT.md`) for the Relationships page's tab count ("six tabs" → "seven tabs") and for "knowledge", and regenerates `docs/agents/` with `npm run agents`. Done when its report shows `Docs check: pass`, and every remaining problem is under `Left as is:` or `For the owner:`.
- [ ] **Step 2.** `cd docs/site && npm run check`. Expected: pass.
- [ ] **Step 3.** Rebuild the site (`npm run e2e:stop && npm run e2e:start`), then the full suite: `npm run e2e`. Run nothing else on that site meanwhile. Expected: pass; a failure in a spec this branch doesn't touch is rerun alone on a rebuilt site before it is called unrelated.
- [ ] **Step 4: Commit** `docs: phase 10 close-out`.
