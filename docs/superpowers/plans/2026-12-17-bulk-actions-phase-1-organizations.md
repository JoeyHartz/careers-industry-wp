# Bulk actions phase 1: Organizations: bulk actions, row actions and Trash

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** On Partners › Organizations, staff select Organizations with a checkbox (one, Select all, or `Select all {N} matching`) and apply a bulk action (Set Relationship, Listed, In the Strip, Move to Trash), or trash one from its row or its panel, without opening WordPress's edit screen. An Organization with Members can't be trashed on any path; trashed Organizations stay until staff delete them; Undo and Restore put Organizations and Contacts back as they were.

**Architecture:**
- `careers-industry-core/inc/relationships/trash.php` (new, loaded after `contacts.php`): the Members guard on `pre_trash_post` (`cic_org_trash_refusal()`), keeping trashed Organizations from WordPress's Trash emptying (`cic_org_keep_trash()`), restoring Organizations and Contacts in their old status (`wp_untrash_post_status`).
- `careers-industry-core/inc/accounts/org-public.php`: `cic_org_set_listed()` and `cic_org_set_strip()`, the edit screen's Listed and In the Strip rule moved into functions; `cic_org_save_public_fields()` (`accounts/orgs.php`) calls them.
- `careers-industry-core/inc/relationships/bulk.php` (new, loaded after `rest.php`): `POST ci/v1/rel/bulk` and `POST ci/v1/rel/untrash`, the pure rule `cic_rel_bulk_judge()`, and the per-record work.
- `careers-industry-core/assets/relationships-bulk.js` (new, loaded after `relationships.js`): the selection, the bar, Apply, the confirm, the notice with Undo, as `cicRel.bulk`; generic over the list kind so phase 2 adds Contacts by configuration. `relationships.js` draws the checkbox and row actions in `orgRow()` and calls `cicRel.bulk`. `page.php`'s shell gets the bar and notice places.
- `relationships-panel.js`: `Move to Trash` in the full and plain Organization panel, through the same route.
- `admin-menu.php`: the Organizations tab's `Trash ({n})` action.

**Tech stack:** PHP 8.0–8.3 on WordPress, plain JS (no build step beyond `tools/build-assets.sh`), CSS; `php dev/checks.php` (lifts PHP functions, runs JS helpers with node); Playwright end-to-end in Docker.

**Test seams:** `cic_rel_bulk_judge()` and `cic_org_trash_refusal()`'s count rule (pure, in `dev/checks.php`); the JS helpers `relPlural()`, `relBulkNotice()`, `relBulkConfirm()` (node, in `dev/checks.php`); the REST routes `ci/v1/rel/bulk` and `ci/v1/rel/untrash` and the screens, end to end in the new spec `57-bulk-actions`.

**Safe because:** every change a bulk action makes goes through the function the single change already uses (`cic_rel_clean_choice()` + `cic_rel_set()`, the moved Listed and Strip rule, `wp_trash_post()`), and the route checks `edit_post`/`delete_post` and `cic_rel_can()` per record. Callers searched up to: the edit screen's save (`accounts/orgs.php:309-361`, the only writer of `cic_org_listed`/`cic_org_strip` from staff; checked: `grep -rn "cic_org_listed\|cic_org_strip" careers-industry-core/inc`), the `pre_trash_post`/`pre_delete_post`/`wp_untrash_post_status` filters already registered (`pathways.php:314`, `events/lifecycle.php:577`, `events/store.php:297`, `contacts.php:374`), the `rel/index` answer shape (read by `relationships*.js`).

**Spec:** docs/superpowers/specs/2026-12-17-bulk-actions-design.md, phase 1, and Global constraints. Progress log: docs/superpowers/specs/2026-12-17-bulk-actions-progress.md (no earlier phase).

## Global Constraints

Copied word for word from the brief:

1. Every bulk change does to each record exactly what the same single change does today (rules, logs, emails, cache and snapshot busting), through the same function; a record the rules refuse is skipped and reported, never forced.
2. Nobody can change or trash a record through the new route who can't already do it one at a time; the route checks capability per record and the `wp_rest` nonce.
3. Nothing is deleted permanently by this program; trashed Organizations and Contacts stay in the Trash until staff delete them there.
4. Every string staff read is the one in "The words", following docs/voice.md.
5. The lists and the panel meet WCAG 2.2 AA (labels, focus, keyboard, announced counts and notices, 320px wide).
6. Every code change updates the docs in the same pull request (AGENTS.md).
7. Tests are never weakened to pass.

This phase's own constraints:

- **Names fixed by this plan.**
  - PHP files: `careers-industry-core/inc/relationships/trash.php` (in the loader list in `careers-industry-core/careers-industry-core.php:62` right after `'contacts'`), `careers-industry-core/inc/relationships/bulk.php` (in the same list right after `'rest'`).
  - PHP functions: `cic_org_trash_refusal( $post ): string`, `cic_org_members_reason( int $k ): string` (pure), `cic_org_keep_trash( $delete, $post )`, `cic_rel_untrash_status( $status, $id, $previous )`, `cic_org_set_listed( int $oid, bool $on )`, `cic_org_set_strip( int $oid, bool $on ): bool`, `cic_rel_bulk_judge( string $action, array $f ): string` (pure), `cic_rel_bulk_reasons(): array` (pure, the skip reasons), `cic_rel_bulk_org( int $oid, string $action, string $value ): array`, `cic_rel_bulk_route( WP_REST_Request $r )`, `cic_rel_untrash_route( WP_REST_Request $r )`, `cic_rel_bulk_max(): int` (returns 5000).
  - Routes: `POST ci/v1/rel/bulk`, `POST ci/v1/rel/untrash`, permission callback `cic_rel_rest_read` (signed-in Administrator); per-record checks inside.
  - Bulk action keys (Organizations): `rel` (with `value` `prospect` | `engaged` | `dormant`), `listed-on`, `listed-off`, `strip-on`, `strip-off`, `trash`.
  - JS file `careers-industry-core/assets/relationships-bulk.js`, enqueued in `cic_rel_page_assets()` as handle `cic-relationships-bulk`, deps `[ 'cic-relationships' ]`, right after `cic-relationships` and before `cic-relationships-panel`. Top-level pure helpers `relPlural( n, one, many )`, `relBulkNotice( kind, action, answer )`, `relBulkConfirm( kind, n, name )`; the IIFE sets `window.cicRel.bulk`.
  - Shell elements (in `cic_rel_shell()`, `page.php`), between `#cic-rel-bars` and `#cic-rel-count`: `<div class="cic-rel__bulk" id="cic-rel-bulk" hidden></div>` and `<div class="cic-rel__notice" id="cic-rel-notice" tabindex="-1" aria-live="polite" hidden></div>`.
  - Row markup classes/attributes: checkbox `input.cic-rel__pick` with `id="cic-rel-pick-{kind}-{id}"` (`kind` = `orgs`), `data-pick="{kind}"`, `value="{id}"`; its label `<label class="screen-reader-text" for="…">Select {name}</label>`; row actions `<div class="cic-rel__acts">` holding `<button type="button" class="button-link" data-open="org" data-id="{id}">Open</button>` then ` | ` then `<button type="button" class="button-link button-link-delete" data-trash="orgs" data-id="{id}" data-name="{name}">Move to Trash</button>`.
  - Bar controls: Select all `input#cic-rel-pick-all`, menu `select#cic-rel-bulk-action` (label `Bulk actions`, visually hidden), `button#cic-rel-bulk-apply` (`Apply`), count `span#cic-rel-bulk-n` inside an `aria-live="polite"` element, `button#cic-rel-bulk-every` (`Select all {N} matching`, class `button-link`), shown only after Select all when more rows match than are drawn; the bar's own message line `p#cic-rel-bulk-msg` (`role="alert"`) for `Select at least one row first.` / `Choose a bulk action first.`.
  - Panel button: `<button type="button" class="button button-delete" data-p="trash">Move to Trash</button>`; the refusal shows in the panel's status line `#cic-rel-p-status` via its existing `sorry()`.
  - Header action: `Trash ({n})` on the `orgs` tab of `cic_orgs_tabs()`, to `edit.php?post_type=ci_org&post_status=trash`, after `Add Organization`, only when `wp_count_posts( 'ci_org' )->trash` > 0.
  - Help: a new `'cic-orgs'` entry in `cic_help_tabs()` (`admin-help.php`) with one tab `Organizations` (text in Wording).
  - End-to-end: `tests/e2e/specs/57-bulk-actions.spec.js`; helper routes in `tests/e2e/mu-plugins/ci-e2e.php`: `bulk-reset` (POST, deletes every post and account marked `cic_e2e_bulk`, takes Manage relationships away, empties the mail log the spec read), `bulk-seed` (POST `{ orgs: [ { name, status?, relationship?, level?, listed?, strip?, members?: int, request?: bool } ], count?: int, prefix?: string }`: makes the Organizations marked `cic_e2e_bulk`, with `members` throwaway accounts linked by `cic_org_link()` and, with `request`, a waiting request by the first Member; with `count`, that many plain Published Organizations named `{prefix} 001`…; answers `{ ids: [...], members: [ [uids] ] }`), `bulk-org` (GET `?id=`: `{ status, rel, listed, strip, req }`), `bulk-trash-age` (POST `{ id }`: sets `_wp_trash_meta_time` 40 days back). `wp_scheduled_delete` is added to the `/cron/{hook}` allow list, run with `add_filter( 'wp_doing_cron', '__return_true' )` around the `do_action` for that hook only. Test data names start `E2E Bulk`.
- **Data shapes.**
  - `POST ci/v1/rel/bulk` body: `{ kind: 'org', action: string, ids: int[], value?: string }`. Errors (as `cic_rel_private()` responses): 400 `cic_rel_bulk_bad` `Choose a bulk action first.` for an unknown kind or action, or `rel` with a value other than `prospect|engaged|dormant`; 400 `cic_rel_bulk_bad` `Select at least one row first.` for no ids; 400 `cic_rel_bulk_bad` `Too many at once: choose {max} or fewer.` for more than `cic_rel_bulk_max()` ids. Ids are `absint`ed and de-duplicated, zeros dropped.
  - Its 200 answer: `{ kind: 'org', action, changed: [ { id, name } ], same: int, skipped: [ { id, name, reason } ] }`. `changed` are the records the action changed (for `trash`, the ones moved to the Trash); `same` counts records that already had the value; `skipped` are refused, in the order the ids came, with `name` the record's title (`'(No name)'` when empty; `''` for a gone id that has no post) and `reason` one of the skip reasons below.
  - `POST ci/v1/rel/untrash` body `{ kind: 'org', ids: int[] }`, same errors and cap. Answer `{ kind, changed: [ { id, name } ], skipped: [ { id, name, reason } ] }`; a record not in the Trash is skipped `no longer exists`; without `delete_post` for it, `you can’t change it`.
  - `cic_rel_bulk_judge( $action, $f )` facts `$f`: `exists` (bool: a ci_org not in the Trash or an auto-draft; for `untrash`: in the Trash), `can` (bool: the capability for this action on this record), `level` (string), `members` (int), `waiting` (bool: a request to be listed waits and it isn't Listed), `published` (bool), `value` (string, for `rel`). Returns `''` or a reason, checked in this order: not `exists` → gone; not `can` → not allowed; `rel`: `level` ≠ '' → Partnership level; `value` = `prospect` and `members` > 0 → Prospect with Members; `listed-on`: `waiting` and not `published` → Listed refused; `trash`: `members` > 0 → Has Members (with `members`). Other actions: `''`.
  - `cic_org_set_listed( $oid, $on )` returns `true` (changed), `false` (already so) or a `WP_Error`: code `cic_org_list_blocked` with message `cic_org_list_blocked( $oid )` when a waiting request can't be approved because it isn't Published, or the `WP_Error` `cic_org_list_decide()` returned.
  - The page config (`cic_rel_page_config()`) gets `'trashUrl' => admin_url( 'edit.php?post_type=ci_org&post_status=trash' )` and `'bulkMax' => cic_rel_bulk_max()`.
- **Wording.** Every string from the brief's "The words", exactly, with curly quotes and apostrophes (’ “ ”). In this phase:
  - `Select all`; `Select {name}`; `Bulk actions` (label and first empty option); `Apply`; `{n} selected`; `Select all {N} matching`; `Open`; `Move to Trash`; `Select at least one row first.`; `Choose a bulk action first.`
  - Menu, in order: `Set Relationship to Prospect`, `Set Relationship to Engaged`, `Set Relationship to Dormant`, `Turn Listed on`, `Turn Listed off`, `Put In the Strip`, `Take out of the Strip`, `Move to Trash`; without Manage relationships (`cicRel.full` false) the first three are not drawn.
  - Confirm: `Move {n} Organizations to the Trash? You can restore them from the Trash.`; one: `Move “{name}” to the Trash? You can restore it from the Trash.`
  - Notice: `{n} Organizations moved to the Trash.` + button `Undo`; `{n} Organizations restored.`; `{n} Organizations changed.`; skipped line `{m} not changed: {name} ({reason}), {name} ({reason}).` (on a trash `{m} not moved to the Trash: …`); `Nothing changed.` (+ the skipped line when any). `{n} Organizations` uses the plural forms `1 Organization` / `{n} Organizations`, so `1 Organization moved to the Trash.`, `1 Organization changed.`, `1 Organization restored.`
  - Skip reasons: `has {k} Members: move or remove them first` / `has 1 Member: move or remove them first`; `has Members, so it can’t be a Prospect`; `is a Partner while it has a Partnership level`; `isn’t published: publish it, then turn Listed on`; `no longer exists`; `you can’t change it`. (`its Organization comes from its account` is phase 2's.)
  - Panel: `Not moved to the Trash: {reason}.`
  - WordPress's screens (the `pre_trash_post` refusal in wp-admin, `wp_die` 409 with a back link): `Not moved to the Trash: “{name}” {reason}.` e.g. `Not moved to the Trash: “Acme” has 2 Members: move or remove them first.`
  - Header: `Trash ({n})`.
  - Help tab `Organizations` (`admin-help.php`, `cic-orgs`): `<p>Every Organization, with a search box and filters. Choose a name to open its page in the side panel.</p><p>To change many at once, tick their checkboxes (or <b>Select all</b>), choose from <b>Bulk actions</b> and press <b>Apply</b>. When more Organizations match than the list shows, <b>Select all {N} matching</b> selects every one. A change follows the same rules as changing one Organization: an Organization with a Partnership level stays Partner, one with Members can’t be a Prospect, and one waiting to be listed must be published first. Those not changed are listed with the reason.</p><p><b>Move to Trash</b> is under each name, in the side panel and in Bulk actions. An Organization with Members can’t be moved to the Trash: move or remove its Members first. <b>Undo</b> brings back what you just moved, and <b>Trash</b> at the top of the list shows every Organization in the Trash, where you can restore one or delete it permanently. The Trash isn’t emptied on its own.</p>` (without Manage relationships, the sentence about Relationship is still true and stays.)
- **The rules.**
  - Members are `cic_org_members( $oid )` (accounts whose user meta `cic_org` is the Organization); count with `count()`.
  - `cic_org_trash_refusal( $post )`: for a `ci_org` post with k > 0 Members, `cic_org_members_reason( k )`; else `''`. Hooked on `pre_trash_post` (priority 10, 2 args): when refused, in wp-admin and not AJAX `wp_die()` with the WordPress-screens sentence (response 409, `back_link` true), else return `false`; otherwise return `$check` unchanged. Copy `pathways.php:313-336` (checked). Not on `pre_delete_post` (Anti-goal 3: Delete permanently is unchanged).
  - `cic_org_keep_trash()`: the twin of `cic_contact_keep_trash()` (`contacts.php:368-374`) for `ci_org`, on `pre_delete_post` (10, 2).
  - `cic_rel_untrash_status()`: on `wp_untrash_post_status` (10, 3); for `ci_org` and `ci_contact`, `$previous` when it is one of `publish`, `future`, `draft`, `pending`, `private`, else `$status` (copy `events/store.php:296-304`).
  - Capability per record, in the route: `rel` needs `cic_rel_can()` and `current_user_can( 'edit_post', $id )`; `listed-on|off` and `strip-on|off` need `current_user_can( 'edit_post', $id )`; `trash` and `untrash` need `current_user_can( 'delete_post', $id )`.
  - Per action, after `cic_rel_bulk_judge()` says `''`: `rel` → `cic_rel_set( $oid, cic_rel_clean_choice( $value, $level, $members ) )` (true = changed, false = same); `listed-on|off` → `cic_org_set_listed()` (a `WP_Error` from it is a skip with reason `isn’t published: publish it, then turn Listed on` for `cic_org_list_blocked`, else its message); `strip-on|off` → `cic_org_set_strip()`; `trash` → `wp_trash_post( $oid )` (falsy = skipped with the Has Members reason recounted, since the guard refused). A changed Listed or Strip also logs `org_public_saved` with the Organization's title, as the edit screen's save does.
  - `cic_org_set_listed( $oid, true )`: exactly the edit screen's branch (`accounts/orgs.php:335-348`): waiting = not Listed and a request waits; waiting and blocked → `WP_Error`; waiting → `cic_org_list_decide( $oid, true )` (it emails the Member and busts); else set `cic_org_listed` to `time()` when not set (changed) and delete `cic_org_list_req`. `false` when it was Listed already. `cic_org_set_listed( $oid, false )`: delete `cic_org_listed`; true when it was set. `cic_org_set_strip()`: set `cic_org_strip` to 1 or delete it; true when that changed it. Both call `cic_bust_site_data()` when they change something.
  - The edit screen (`cic_org_save_public_fields()`) keeps today's flashes word for word: `Not Listed: {blocked} The Member’s request is still waiting.` for `cic_org_list_blocked`, `Not Listed: {message}` for any other `WP_Error`.
  - The route busts nothing itself beyond what those functions do; `cic_rel_set()` busts on Prospect.
  - Selecting (`relationships-bulk.js`): the selection is a set of ids per kind; Select all ticks every row drawn (`S.shown` rows); when the filtered list (search or segment + filters, the same list the count line counts, of the open tab's kind) is longer than the rows drawn and all drawn rows are ticked, `Select all {N} matching` shows; pressing it selects every id in that list. Unticking Select all clears the selection. Changing the search, a segment, a filter or the type clears the selection; the notice stays until the next Apply or Undo. While searching, only rows of the open tab's kind have checkboxes (`orgs` on the Organizations tab). `Show {n} more` keeps the selection.
  - Apply: no selection → `Select at least one row first.`; no action → `Choose a bulk action first.` (both in `#cic-rel-bulk-msg`, focus stays on Apply). `trash` → `window.confirm()` with the one or many sentence (`name` the single selected row's name). Then `POST rel/bulk`; the answer draws the notice (`relBulkNotice()`), focus moves to `#cic-rel-notice`, the selection clears, and the list reloads with `cicRel.refresh()` (Builder's call 2: reload). After a trash, `Undo` posts `rel/untrash` with the changed ids, draws the restored notice, reloads, focus to the notice. A route error shows its message in the notice.
  - Row action `Move to Trash`: confirm (one sentence), `POST rel/bulk { kind:'org', action:'trash', ids:[id] }`, same notice and Undo. Panel `Move to Trash`: same confirm and route; on `changed` the panel closes (`cicRel.panel.close()`) and the list's notice shows with Undo; on a skip, the panel stays and `sorry( 'Not moved to the Trash: ' + reason + '.' )`.
  - Row actions show on row hover and `:focus-within`, always at widths ≤ 782px and on `(hover: none)`; the checkbox and buttons are at least 24px targets; the bar wraps at 320px with no horizontal scroll.

## Rulings (to go in the progress log)

1. Ruling: the panel's Move to Trash uses `POST rel/bulk` with one id — one path for every trash from the app, so the guard, the capability check and the answer are the same — cost if wrong: none visible; a second route later.
2. Ruling: a changed Listed or In the Strip from bulk logs `org_public_saved`, as the edit screen's save does for the same change — "logs included" (Decision 8) — cost if wrong: an extra activity row per Organization.
3. Ruling: the Members guard is on `pre_trash_post` only, not `pre_delete_post` — Decision 4 names the Trash, and Anti-goal 3 says Delete permanently is unchanged — cost if wrong: an Organization with Members can still be deleted permanently from the Trash list (it can only be there if it was trashed before this phase or its Members joined while it was trashed).
4. Ruling: WordPress's screens show `Not moved to the Trash: “{name}” {reason}.` — the panel's sentence with the name, since that screen can name several — cost if wrong: wording only.
5. Ruling: there is no Partners help today (`cic_help_tabs()` has no `cic-orgs`); this phase adds one `Organizations` tab with the text above — the brief asks for "the Partners help text" — cost if wrong: wording only.
6. Ruling: the route caps a request at 5000 ids — larger than any list today and well within one request — cost if wrong: a site with more than 5000 Organizations bulk-changes them in two goes.
7. Ruling: after Apply or Undo the list reloads the index (`cicRel.refresh()`) — Builder's call 2; the rows, chips, counts and the Trash count stay right with no patching code — cost if wrong: one more request per Apply.
8. Ruling: the Trash emptying is tested end to end by a helper that runs `wp_scheduled_delete` with `wp_doing_cron` true and a trashed Organization aged 40 days — the real cron can't be waited for — cost if wrong: none.
9. Ruling: "07-accessibility passes on the list with rows selected" is spec 57 running axe (wcag2a, wcag2aa) on `#cic-rel` with rows selected and the bar and notice showing, as spec 43 does, plus 07-accessibility run unchanged — 07 has no Relationships page today — cost if wrong: none.
10. Ruling: `untrash` is its own route (`POST rel/untrash`) — Builder's call 1 asks for "an untrash for Undo" — cost if wrong: none.

## Review Focus

1. **A bulk Listed on for an Organization with a waiting request:** Published → approved through `cic_org_list_decide()`, Member emailed once, `org_list_approved` logged; Draft → skipped with `isn’t published: publish it, then turn Listed on`, request still waiting, no email; the edit screen's flashes unchanged. Tests in Tasks 2, 3 and 6.
2. **Capability edges:** an Administrator without Manage relationships posting `action: rel` gets every record skipped `you can’t change it` (not a 403 and not a change); a signed-out request 401; a non-Administrator 403; a missing or bad `wp_rest` nonce rejected by WordPress. Tests in Tasks 3 and 6.
3. **Gone and repeated ids:** an id trashed by someone else since load, a deleted id, a Contact id sent as `kind: org`, the same id twice, 0, a string — gone ids skipped `no longer exists`, duplicates once, junk dropped; trashing an already-trashed id is `no longer exists`, and Undo of an id restored already is `no longer exists`. Tests in Task 3.
4. **Restoring as they were:** Undo and WordPress's Restore bring a Published Organization back Published, a Draft back Draft, a Contact back in its old status; other post types keep WordPress's Draft, Events keep their own filter. Tests in Tasks 1 and 6.
5. **Markup in names:** an Organization named `<b>&“x”` shows escaped in the row, the `Select {name}` label, the confirm, the notice and the skipped line. Tests in Tasks 4 and 6.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/relationships/trash.php | Create | Members guard, keeping trashed Organizations, restore status |
| careers-industry-core/careers-industry-core.php | Modify | load `trash` and `bulk` |
| careers-industry-core/inc/accounts/org-public.php | Modify | `cic_org_set_listed()`, `cic_org_set_strip()` |
| careers-industry-core/inc/accounts/orgs.php | Modify | the edit screen's save calls them |
| careers-industry-core/inc/relationships/bulk.php | Create | the two routes, the judge, per-record work |
| careers-industry-core/inc/relationships/page.php | Modify | shell places, enqueue, config |
| careers-industry-core/inc/admin-menu.php | Modify | `Trash ({n})` |
| careers-industry-core/inc/admin-help.php | Modify | Partners help |
| careers-industry-core/assets/relationships-bulk.js | Create | selection, bar, Apply, confirm, notice, Undo |
| careers-industry-core/assets/relationships.js | Modify | checkbox and row actions in `orgRow()`, clear on change, hooks |
| careers-industry-core/assets/relationships-panel.js | Modify | panel Move to Trash |
| careers-industry-core/assets/relationships.css | Modify | bar, checkbox, row actions, notice |
| dev/checks.php | Modify | the pure rules and JS helpers |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | `bulk-*` helpers, `wp_scheduled_delete` |
| tests/e2e/specs/57-bulk-actions.spec.js | Create | end to end |
| docs/developing/relationships/bulk-actions.md, docs/developing.md, README/CONTEXT sweep, docs/site, docs/agents | Create/Modify | docs |

## Parallel groups

None: tasks run in order.

---

### Task 1: The Trash rules for Organizations and Contacts

**Model:** strongest, because it guards data on every path to the Trash.

**Files:**
- Create: `careers-industry-core/inc/relationships/trash.php`
- Modify: `careers-industry-core/careers-industry-core.php` (loader), `careers-industry-core/inc/admin-menu.php` (`cic_orgs_tabs()`)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_org_members( $oid )` (`accounts/orgs.php:116`), `cic_ptitle()`.
- Produces: `cic_org_members_reason( int $k ): string`, `cic_org_trash_refusal( $post ): string`, `cic_org_keep_trash( $delete, $post )`, `cic_rel_untrash_status( $status, $id, $previous )`, the `pre_trash_post` guard.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, near the `cic_contact_keep_trash` checks (line ~4455), lift from `trash.php` and check: `cic_org_members_reason( 1 ) === 'has 1 Member: move or remove them first'`, `( 3 )` → `'has 3 Members: move or remove them first'`; `cic_org_keep_trash()` the same four cases as the Contact checks with `ci_org`, and `null` for a `ci_contact`; `cic_rel_untrash_status( 'draft', $id, 'publish' )` → `'publish'` for a `ci_org` and a `ci_contact` (stand-in `get_post_type`), `'draft'` for a `ci_event`/`post` and for `$previous` `'trash'` or `'auto-draft'`; source checks that `trash.php` adds `pre_trash_post` (10, 2), `pre_delete_post` with `cic_org_keep_trash` (10, 2), `wp_untrash_post_status` with `cic_rel_untrash_status` (10, 3), that the guard calls `wp_die` only `is_admin() && ! wp_doing_ajax()`, and that `admin-menu.php`'s orgs tab has `Trash (` and `post_type=ci_org&post_status=trash`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail (functions not found).
- [ ] **Step 3: Implement.** Follow the rules in Global Constraints. The guard copies `pathways.php:313-336` (checked) for `pre_trash_post` only. `cic_org_trash_refusal()` takes a post or ID (`get_post()`), returns `''` for anything but `ci_org`. The header link copies the Contacts one (`admin-menu.php:543-551`, checked) on the `orgs` tab: `'actions' => array_merge( [ [ 'Add Organization', … ] ], $trash ? [ [ 'Trash (' . $trash . ')', admin_url( 'edit.php?post_type=ci_org&post_status=trash' ) ] ] : [] )`. File header docblock like its neighbours.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l` on the changed files, `vendor/bin/phpcs careers-industry-core/inc/relationships/trash.php careers-industry-core/inc/admin-menu.php`. Expected: pass.
- [ ] **Step 5: Docs.** none here (close-out task).
- [ ] **Step 6: Commit** `feat(relationships): Trash rules for Organizations: Members guard, kept in the Trash, restored as they were`.

### Task 2: The Listed and In the Strip rule as shared functions

**Model:** strongest, because the Listed rule sends an email and must not change.

**Files:**
- Modify: `careers-industry-core/inc/accounts/org-public.php`, `careers-industry-core/inc/accounts/orgs.php`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_org_list_requests()`, `cic_org_list_blocked()`, `cic_org_list_decide()` (`org-public.php`), `cic_bust_site_data()`.
- Produces: `cic_org_set_listed( int $oid, bool $on )` (true | false | WP_Error), `cic_org_set_strip( int $oid, bool $on ): bool`.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, lift both functions with stand-ins for `get_post_meta`/`update_post_meta`/`delete_post_meta` (an in-memory array), `cic_org_list_requests`, `cic_org_list_blocked`, `cic_org_list_decide` (records its call), `cic_bust_site_data` (counts), `WP_Error` if the shim lacks it (check `dev/wp_shim.php` first). Cases: on, not listed, no request → true, meta set, request deleted, bust once; on, already listed → false, no bust; on, waiting, blocked → WP_Error code `cic_org_list_blocked`, nothing written, decide not called; on, waiting, published → decide called with `( $oid, true )`, its true → true; decide's WP_Error passed through; off, listed → true, meta gone; off, not listed → false; off leaves `cic_org_list_req` alone. Strip on/off/same. A source check that `cic_org_save_public_fields()` calls `cic_org_set_listed(` and `cic_org_set_strip(` and still holds both flash sentences.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** Move the branch at `accounts/orgs.php:332-354` (checked) into the two functions in `org-public.php` (near `cic_org_list_decide()`), as the rules say; `cic_org_save_public_fields()` calls them and maps a `WP_Error` to today's flashes word for word. Keep its later `cic_log( 'org_public_saved', … )` and `cic_bust_site_data()`.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l`, `vendor/bin/phpcs` on the two files. Expected: pass.
- [ ] **Step 5: Docs.** none here.
- [ ] **Step 6: Commit** `refactor(orgs): the edit screen's Listed and In the Strip rule in cic_org_set_listed() and cic_org_set_strip()`.

### Task 3: The bulk route and the untrash route

**Model:** strongest, because it is a permission boundary.

**Files:**
- Create: `careers-industry-core/inc/relationships/bulk.php`
- Modify: `careers-industry-core/careers-industry-core.php` (loader), `careers-industry-core/inc/relationships/page.php` (config keys `trashUrl`, `bulkMax`)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 1's guard and `cic_org_members_reason()`, Task 2's functions, `cic_rel_rest_read`, `cic_rel_private()`, `cic_rel_is()`, `cic_rel_clean_choice()`, `cic_rel_set()`, `cic_org_details()`, `cic_org_members()`, `cic_org_list_requests()`, `cic_org_list_blocked()`, `cic_log()`.
- Produces: `POST ci/v1/rel/bulk`, `POST ci/v1/rel/untrash` with the shapes in Global Constraints; `cic_rel_bulk_judge()`, `cic_rel_bulk_reasons()`, `cic_rel_bulk_max()`, `cic_rel_bulk_org()`.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, lift `cic_rel_bulk_reasons`, `cic_org_members_reason` (from `trash.php`) and `cic_rel_bulk_judge`; a table of cases, one per rule and order: gone beats not allowed; not allowed beats every rule; `rel` with a level → Partnership; `rel` prospect with members → Prospect with Members; `rel` dormant with members → ''; `listed-on` waiting + draft → Listed refused; `listed-on` waiting + published → ''; `listed-on` not waiting + draft → ''; `listed-off` waiting + draft → ''; `trash` with 1 / 2 members → the Has Members reasons; `untrash` exists → ''; `strip-on` → ''. Every reason string equals the Wording exactly. Source checks: `bulk.php` registers both routes with `cic_rel_rest_read` as permission callback and answers through `cic_rel_private(`; the rel branch calls `cic_rel_clean_choice(` and `cic_rel_set(`; the trash branch calls `wp_trash_post(` and never `wp_delete_post(`; the route checks `current_user_can( 'edit_post'` and `'delete_post'` and `cic_rel_can()`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** Register in `rest_api_init` as `rest.php` does (copy its `register_rest_route` shape; args validated in the callback). For each id in order: gather the facts, judge, act as the rules say, collect `changed` / `same` / `skipped`. Read `level` with `cic_org_details( $oid )['level']` and Members once per record. `waiting` is `! (int) get_post_meta( $oid, 'cic_org_listed', true ) && ! empty( cic_org_list_requests()[ $oid ] )` (call `cic_org_list_requests()` once per request). Untrash: `exists` is `'trash' === get_post_status( $id ) && 'ci_org' === get_post_type( $id )`; act with `wp_untrash_post( $id )`. The `kind` handling is a small map so phase 2 adds `contact` without reshaping; only `org` is accepted now. Names through `wp_specialchars_decode( cic_ptitle( $id ), ENT_QUOTES )` or `(No name)`.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l`, `vendor/bin/phpcs` on the new and changed files. Expected: pass.
- [ ] **Step 5: Docs.** none here.
- [ ] **Step 6: Commit** `feat(relationships): POST rel/bulk and rel/untrash for Organizations`.

### Task 4: The list: checkboxes, Select all, the bar, row actions, the notice and Undo

**Model:** strongest, because it fixes the shared code phase 2 reuses and the accessibility rules.

**Files:**
- Create: `careers-industry-core/assets/relationships-bulk.js`
- Modify: `careers-industry-core/assets/relationships.js`, `careers-industry-core/assets/relationships.css`, `careers-industry-core/inc/relationships/page.php` (shell places, enqueue)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 3's routes and answer shape; `cicRel.api`, `cicRel.refresh`, `cicRel.full`, `cicRel.bulkMax`, `cicRel.trashUrl`.
- Produces: `window.cicRel.bulk = { picked( kind ): number[], isPicked( kind, id ): bool, clear(), sync( kind, drawnIds, matchingIds ), trash( kind, ids, name, after ) , notice( text, undoIds ) }` where `sync()` is called by `render()` after every draw with the open tab's kind (or `''` when the open tab has no bulk actions, which hides the bar) and the ids drawn and matching; `trash( kind, ids, name, after )` runs confirm → route → notice → refresh and returns a Promise of the answer (the panel uses it in Task 5; `after( answer )` runs before the refresh). Top-level helpers `relPlural( n, one, many )` → `'1 Organization'` / `'3 Organizations'`; `relBulkNotice( kind, action, answer )` → `{ lines: [string, string?], undo: bool }` with `action` `'untrash'` for the restored notice; `relBulkConfirm( kind, n, name )`.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, after the `rel page` helper checks (~line 5651), lift the three helpers from `relationships-bulk.js` with `js_fn_src` and run them with `js_run` (as that block does). Cases: plural 1 and 3; notice for trash with 2 changed → `['2 Organizations moved to the Trash.']`, undo true; trash with 1 changed and 1 skipped (`{name:'Acme', reason:'has 2 Members: move or remove them first'}`) → `['1 Organization moved to the Trash.', '1 not moved to the Trash: Acme (has 2 Members: move or remove them first).']`; field change 3 changed → `3 Organizations changed.`; 0 changed, 2 same → `['Nothing changed.']`; 0 changed, 1 skipped → `['Nothing changed.', '1 not changed: X (you can’t change it).']`; two skipped joined with `, `; untrash 2 → `2 Organizations restored.`, undo false; a trash with 0 changed has undo false. Confirm: n 1 with name `Acme` → `Move “Acme” to the Trash? You can restore it from the Trash.`; n 4 → `Move 4 Organizations to the Trash? You can restore them from the Trash.`. A `node --check` on the new file. Source checks: `page.php` enqueues `cic-relationships-bulk` before `cic-relationships-panel` and has `id="cic-rel-bulk"` and `id="cic-rel-notice"` with `aria-live="polite"`; `relationships.js` `orgRow` draws `cic-rel__pick` with a `Select ` label and the `data-trash` button.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** In `relationships.js`: `orgRow( o )` draws the checkbox (checked from `R.bulk.isPicked`) and the row actions when the row is selectable (the open tab is `orgs`); `contactRow` unchanged in this phase. `render()` calls `R.bulk.sync()` with the open tab's kind (`orgs` on the Organizations tab, `''` on Contacts or To link in this phase), the drawn ids and the matching ids (the same list it counts: while searching, the open tab's kind's matches). The search input, segment, type and filter handlers call `R.bulk.clear()` before `render()`; `Show {n} more` doesn't. `R.bulk` may load before data: guard every call with `R.bulk &&`. In `relationships-bulk.js`: the bar markup, the menu built from `cicRel.full` per the Wording, the state, change and click handlers delegated on `#cic-rel-list` and `#cic-rel-bulk`, `Apply`, confirm, the route call, the notice (lines as `<p>`, Undo a `button.button` `Undo`), focus to `#cic-rel-notice` after Apply/Undo, row `Move to Trash`. Use `relEsc` for every name. `Select all` is `checked` when every drawn row is picked and `indeterminate` when some are. The `{n} selected` count shows whenever the bar shows, `0 selected` included. CSS in `relationships.css` with the existing tokens (`--cic-rule`, `--cic-bad`): the bar a flex row that wraps; `.cic-rel__acts` hidden until `.cic-rel__row:hover` or `:focus-within`, shown always under `@media (max-width: 782px), (hover: none)`; the checkbox before the main column; the notice styled like the admin notices (`.notice`-like border); 24px minimum targets.
- [ ] **Step 4: Run** `php dev/checks.php`, `node --check` on both JS files, `bash tools/build-assets.sh` (if it minifies these files; check), `vendor/bin/phpcs careers-industry-core/inc/relationships/page.php`. Expected: pass. Then load the page in the e2e site if it is up (`npm run e2e:start`) and look at it at 320px and 1280px with Playwright screenshots (deviceScaleFactor 1) in the scratchpad.
- [ ] **Step 5: Docs.** none here.
- [ ] **Step 6: Commit** `feat(relationships): select Organizations, Bulk actions, row actions and Undo on the list`.

### Task 5: Move to Trash in the Organization panel

**Model:** mid-tier, because it follows the panel's existing patterns and reuses Task 4's `cicRel.bulk.trash()`.

**Files:**
- Modify: `careers-industry-core/assets/relationships-panel.js`, `careers-industry-core/assets/relationships.css` (if the button needs spacing)
- Test: `dev/checks.php` (source checks)

**Interfaces:**
- Consumes: `cicRel.bulk.trash( kind, ids, name, after )` (Task 4), the panel's `close()`, `sorry()`, `P.data`.
- Produces: the `data-p="trash"` button and its click handling.

- [ ] **Step 1: Failing check.** Source checks in `dev/checks.php`: `orgDetails()` draws `data-p="trash"` after `Save details` (inside the form's buttons, after the full edit screen link is fine as long as it follows Save details: place it after the link), `orgFacts()` draws it after `Edit details`, `contactDetails()` doesn't (phase 2), and the click handler for `trash` calls `R.bulk.trash(` and `sorry(` with `Not moved to the Trash: `.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: fail.
- [ ] **Step 3: Implement.** The button is `type="button"` (so it never submits the details form) with class `button button-delete` and `data-p="trash"`. On click: `R.bulk.trash('orgs', [P.id], P.data.name, after)`; when the answer's `changed` has the id, close the panel (the list's notice takes the focus); when it was skipped, keep the panel open and `sorry('Not moved to the Trash: ' + reason + '.')`; a cancelled confirm does nothing; a route error goes to `sorry()` as other panel errors do. The panel's `typed()` check is not asked (the confirm is the question).
- [ ] **Step 4: Run** `php dev/checks.php`, `node --check careers-industry-core/assets/relationships-panel.js`. Expected: pass.
- [ ] **Step 5: Docs.** none here.
- [ ] **Step 6: Commit** `feat(relationships): Move to Trash in the Organization panel`.

### Task 6: End to end: spec 57 and the Partners help

**Model:** strongest, because it proves the phase's done-when across permissions and email.

**Files:**
- Create: `tests/e2e/specs/57-bulk-actions.spec.js`
- Modify: `tests/e2e/mu-plugins/ci-e2e.php` (helpers), `careers-industry-core/inc/admin-help.php` (the `cic-orgs` entry), `.claude/project.md` (Features table: add `57-bulk-actions` to Relationships' specs)
- Test: the spec itself; `dev/checks.php` source check for the help entry

**Interfaces:**
- Consumes: everything above; helpers `login`, `restNonce`, `mail`/`clearMail`/`waitForMail`, `runCron` (`tests/e2e/helpers.js`); `rel-role` (a throwaway Administrator with Manage relationships) and the Settings › Administration permission form (spec 43's `givePermission`).
- Produces: the helper routes named in Global Constraints.

- [ ] **Step 1: Failing check.** Write the spec (serial; `bulk-reset` before and after; give the admin Manage relationships as spec 43 does, take it away for the plain-list test): (a) seed three Organizations, one with a Partnership level; select them; Set Relationship to Dormant; notice `2 Organizations changed.` and `1 not changed: E2E Bulk … (is a Partner while it has a Partnership level).`; rows show Dormant. (b) an Organization with a Member and a waiting request, Published: Turn Listed on → `1 Organization changed.`, request gone (`bulk-org`), the Member got the approved email; a Draft one with a waiting request → skipped `isn’t published: publish it, then turn Listed on`, no email. (c) Put In the Strip → chip `In the Strip`. (d) Move to Trash from a row (confirm accepted with `page.once('dialog')`), from the panel (panel closes, notice shows), and in bulk with one Organization with 2 Members: `… 1 not moved to the Trash: E2E Bulk … (has 2 Members: move or remove them first).`; Undo → `{n} Organizations restored.`, each back Published (`bulk-org`). (e) the panel refusal: `Not moved to the Trash: has 1 Member: move or remove them first.`. (f) WordPress's Trash link for that Organization from `edit.php?post_type=ci_org` is refused with the wp-admin sentence (409 page). (g) a trashed Organization aged 40 days survives `runCron(request, 'wp_scheduled_delete')`; `Trash (n)` shows in the header. (h) an Administrator without Manage relationships: no `Set Relationship` options; Move to Trash works; a forged `POST rel/bulk action rel` skips every id `you can’t change it`. (i) 150 Organizations seeded: Select all selects 100 (`100 selected`), `Select all {N} matching` appears and selects all matching (`{N} selected`, N counted from the count line). (j) while searching, only Organization rows have checkboxes (seed a Contact matching the search). (k) keyboard only: Tab to a checkbox, Space, Tab to the menu, choose with the keyboard, Apply with Enter, focus lands on the notice. (l) axe wcag2a/wcag2aa on `#cic-rel` with two rows selected and a notice showing: no violations; and at 320px wide the page has no horizontal scroll (`document.documentElement.scrollWidth <= 320`). (m) the route without a nonce → 401/403; signed out → 401. Add the help entry check in `dev/checks.php` (the `cic-orgs` key and the `Select all {N} matching` and `can’t be moved to the Trash` phrases).
- [ ] **Step 2: Run** `npm run e2e:start` (Docker; restart with `npm run e2e:stop && npm run e2e:start` if the site is stale), then `npx playwright test --config tests/e2e/playwright.config.js 57-bulk-actions --trace off`. Expected: the new helper routes and help tab missing → failures for that reason only (the rest of the feature exists).
- [ ] **Step 3: Implement.** The helper routes copy `rel-org`/`rel-link`/`org-request`/`rel-reset` (checked: `ci-e2e.php:3949-4245`, `2686-2711`); `bulk-reset` deletes posts of any status marked `cic_e2e_bulk` with `wp_delete_post( $id, true )` and accounts marked `cic_e2e_bulk`. The help entry per the Wording. Fix any product bug the spec finds in the earlier tasks' files (report each one).
- [ ] **Step 4: Run** the spec again, then `npx playwright test --config tests/e2e/playwright.config.js 41-relationships 42-contacts 43-relationships-page 07-accessibility --trace off`. Expected: all pass, with no retry.
- [ ] **Step 5: Docs.** `.claude/project.md` Features row for Relationships: add `57-bulk-actions` to its specs.
- [ ] **Step 6: Commit** `test(relationships): spec 57 for Organization bulk actions; Partners help`.

### Task 7: Docs close-out and the full suite

Call the Skill tool with `living-docs` once, and again at most 3 times, committing the files each run hands back before the next. It must also: write `docs/developing/relationships/bulk-actions.md` (the routes and shapes, the rules and where each lives, the Trash rules, the helpers and spec 57) and list it in `docs/developing.md`'s table row for relationships; update `docs/developing/relationships/module.md`'s Files line (`trash.php`, `bulk.php`) and `contacts.md` where it says what restoring a Contact does or how the Trash is kept; sweep CONTEXT.md, the READMEs and `docs/site/src/content/docs/` for `cic_org_save_public_fields`, `pre_trash_post`, `Trash`, `Restore`, `Listed`. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. The full suite runs in CI's required `e2e (passed)` check (verify, step 2).
