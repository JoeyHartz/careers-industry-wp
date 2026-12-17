# Bulk actions phase 2: Contacts: bulk actions, row actions and Trash

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** On Partners › Contacts, staff with Manage relationships select Contacts (one, Select all, or `Select all {N} matching`) and Add tag, Remove tag, Set Organization or Move to Trash in one go, or trash one from its row or its panel, without opening WordPress's edit screen. A Contact connected to an account keeps the Organization its account gives it, and is named with the reason.

**Architecture:**
- `careers-industry-core/inc/relationships/bulk.php`: a `contact` kind in `cic_rel_bulk_kinds()` with its actions, `cic_rel_bulk_contact()` (one Contact, through `cic_rel_contact_save()` and `wp_trash_post()`), the new skip reason in `cic_rel_bulk_reasons()`, the contact rules in `cic_rel_bulk_judge()`, the value shapes in `cic_rel_bulk_input()` and the value checks that need WordPress in `cic_rel_bulk_route()`. `rel/untrash` already takes any kind in the map.
- `careers-industry-core/assets/relationships-bulk.js`: a `contacts` entry in `relBulkKind()`, and a second select in the bar for an action that needs a value (`Tag`, `Organization`), filled from `cicRel.data`.
- `careers-industry-core/assets/relationships.js`: `contacts` in `BULK`; `contactRow()` calls `pickCell()` and `rowActs()` as `orgRow()` does.
- `careers-industry-core/assets/relationships-panel.js`: `trashBtn()` in `contactDetails()`; the click branch already takes the kind from `P.kind`.
- `admin-help.php`: a `Contacts` tab in the `cic-orgs` help.

**Tech stack:** PHP 8.0–8.3 on WordPress, plain JS, CSS; `php dev/checks.php` (lifts PHP functions, runs JS helpers with node); Playwright end-to-end in Docker.

**Test seams:** `cic_rel_bulk_judge()` and `cic_rel_bulk_input()` (pure, in `dev/checks.php`, extending phase 1's tables); the JS helpers `relBulkKind()`, `relBulkNotice()`, `relBulkConfirm()` and the new `relBulkOptions()` (node, in `dev/checks.php`); the routes and screens end to end in the new spec `58-contact-bulk-actions`.

**Safe because:** every Contact change goes through the function the panel's save uses (`cic_rel_contact_save()`, which applies the account lock, `cic_contact_validate()`, the past-Organizations rule in `cic_contact_save_fields()`, the tags and `cic_contact_saved`) or `wp_trash_post()`, and the route checks `cic_rel_can()` and `edit_post`/`delete_post` per record (the Contacts capability maps to Manage relationships, `contacts.php:20-24`). Callers searched up to: `cic_rel_bulk_kinds()` callers (`bulk.php` only; checked: `grep -rn cic_rel_bulk_kinds careers-industry-core`), the `rel/bulk` answer shape (read by `relationships-bulk.js` and `relationships-panel.js`), `relBulkKind()` callers (`relationships-bulk.js` only).

**Spec:** docs/superpowers/specs/2026-12-17-bulk-actions-design.md, phase 2, and Global constraints. Progress log: docs/superpowers/specs/2026-12-17-bulk-actions-progress.md (read phase 1's "For the next phase").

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
  - Bulk action keys (Contacts, route kind `contact`): `tag-add` and `tag-remove` (with `value` a Tag's name), `set-org` (with `value` an Organization's ID as a string, `'0'` for No Organization), `trash`.
  - `cic_rel_bulk_kinds()['contact'] = [ 'type' => 'ci_contact', 'actions' => [ 'tag-add', 'tag-remove', 'set-org', 'trash' ], 'one' => 'cic_rel_bulk_contact' ]`.
  - PHP: `cic_rel_bulk_contact( int $cid, string $action, string $value, ?array $unused = null ): array` (same shape as `cic_rel_bulk_org()`: `[ id, name, result, reason ]`); `cic_rel_bulk_reasons()['account'] = 'its Organization comes from its account'`.
  - JS: `relBulkKind('contacts')` = `{ route: 'contact', one: 'Contact', many: 'Contacts', menu: [ ['tag-add', 'Add tag', true, 'tag'], ['tag-remove', 'Remove tag', true, 'tag'], ['set-org', 'Set Organization', true, 'org'], ['trash', 'Move to Trash', true] ] }`; a menu entry's 4th item names its second field (`'tag'` or `'org'`), absent for none. Organizations' entries are unchanged. New top-level pure helper `relBulkOptions( field, data )` → the second select's options as `[ value, label ]` pairs: for `'tag'`, each of `data.tags` (`[ name, name ]`, in the index's order); for `'org'`, `['0', 'No Organization']` then every `data.orgs` as `[ String(id), name || '(No name)' ]` sorted by name with `localeCompare` (as the panel's `orgOptions()` sorts); `[]` for anything else.
  - Bar: the second field is `<span class="cic-rel__bulk-val" hidden><label class="screen-reader-text" for="cic-rel-bulk-value">{Tag|Organization}</label><select id="cic-rel-bulk-value"></select></span>`, inside `.cic-rel__bulk-do` between `#cic-rel-bulk-action` and `#cic-rel-bulk-apply`.
  - `relationships.js`: `var BULK = ['orgs', 'contacts'];`; `contactRow()` draws `pickCell('contacts', c.id, c.name)` before `.cic-rel__main` and `rowActs('contacts', c.id, c.name)` at the end of `.cic-rel__main`, and its `<li>` gets `is-pick` when the box is drawn, as `orgRow()` does.
  - Panel: `contactDetails()`'s `formEnd(...)` ends with `+ trashBtn()` after the `Open the full edit screen` link, as `orgDetails()` does.
  - End-to-end: `tests/e2e/specs/58-contact-bulk-actions.spec.js`, reusing spec 42's helper routes (`contact-reset`, `contact-make`, `contact-org`, `contact-account`, `contact`, and however spec 42 connects a Contact to an account) and spec 57's `bulk-trash-age`; test data names start `E2E Contact Bulk`, test tags `e2e-cbulk-…`. Any helper added to `tests/e2e/mu-plugins/ci-e2e.php` is named `contact-bulk-…` and documented in the comment above it.
- **Data shapes.**
  - `POST ci/v1/rel/bulk` body for Contacts: `{ kind: 'contact', action: 'tag-add'|'tag-remove'|'set-org'|'trash', ids: int[], value?: string }`. Answer unchanged: `{ kind, action, changed: [ { id, name } ], same: int, skipped: [ { id, name, reason } ] }`.
  - `cic_rel_bulk_input()` (pure) takes `value` for `rel`, `tag-add`, `tag-remove` and `set-org` (else `''`): `tag-*` needs a string that, trimmed, is 1 to 200 characters with no comma; `set-org` needs a string or int matching `/^\d+$/` (kept as that string, `'0'` allowed). Anything else: 400 `cic_rel_bulk_bad` `Choose a bulk action first.`. Organization actions are checked exactly as today.
  - `cic_rel_bulk_route()` checks the value against WordPress once, before the loop: `tag-*`'s value must be an existing `ci_contact_tag` (`get_term_by( 'name', $value, 'ci_contact_tag' )`; never `term_exists()`, which reads a numeric name as an ID), else 400 `cic_rel_bulk_bad` `Tag: choose one from the list.`; `set-org`'s value must be `'0'` or `cic_rel_is( (int) $value, 'ci_org' )`, else 400 `cic_rel_bulk_bad` `Organization: choose one from the list.`.
  - `rel/untrash` with `kind: 'contact'` works through the existing kind map (`type` `ci_contact`); its answer is unchanged.
  - `cic_rel_bulk_judge()` gets two new facts, read only for Contacts: `locked` (bool: `'org'` is in `cic_contact_locked( $cid )`), `split` (bool: one of the Contact's tags has a comma in its name).
- **Wording.** Every string from the brief's "The words", exactly, with curly quotes and apostrophes (’ “ ”). In this phase:
  - Menu, in order: `Add tag`, `Remove tag`, `Set Organization`, `Move to Trash`. Add tag and Remove tag are not drawn when `cicRel.data.tags` is empty.
  - Second select label (screen-reader text): `Tag` for Add tag and Remove tag; `Organization` for Set Organization, its first option `No Organization`.
  - Confirm: `Move {n} Contacts to the Trash? You can restore them from the Trash.`; one: `Move “{name}” to the Trash? You can restore it from the Trash.`
  - Notice: `{n} Contacts moved to the Trash.` + `Undo`; `{n} Contacts restored.`; `{n} Contacts changed.`; `1 Contact …` for one; the skipped line and `Nothing changed.` as in phase 1.
  - Skip reasons used: `its Organization comes from its account`; `no longer exists`; `you can’t change it`.
  - Panel: `Not moved to the Trash: {reason}.` (unchanged code).
  - Route errors (new, not in The words; Ruling 3): `Tag: choose one from the list.`, `Organization: choose one from the list.` (the second is the panel's own existing refusal).
  - Help tab `Contacts` in the `cic-orgs` entry (`admin-help.php`), after `Organizations`: `<p>Every Contact, with a search box and filters. Choose a name to open its page in the side panel.</p><p>To change many at once, select their checkboxes (or <b>Select all</b>), choose from <b>Bulk actions</b> and press <b>Apply</b>: add or remove a tag, set their Organization, or move them to the Trash. A change follows the same rules as changing one Contact: a Contact connected to an account keeps the Organization its account gives it, and the Organization it had before shows under Past organizations. Those not changed are listed with the reason.</p><p><b>Move to Trash</b> is under each name, in the side panel and in Bulk actions. <b>Undo</b> brings back what you just moved, and <b>Trash</b> at the top of the list shows every Contact in the Trash, where you can restore one or delete it permanently. The Trash isn’t emptied on its own.</p>`
- **The rules.**
  - Capability per Contact: every action needs `cic_rel_can()`; `tag-*` and `set-org` also `current_user_can( 'edit_post', $cid )`; `trash` (and `untrash`, as today) `current_user_can( 'delete_post', $cid )`.
  - `exists`: `cic_rel_is( $cid, 'ci_contact' )` (not in the Trash, not an auto-draft).
  - `cic_rel_bulk_judge()` order for Contacts: not `exists` → `no longer exists`; not `can` → `you can’t change it`; `set-org` and `locked` → `its Organization comes from its account`; `tag-add`/`tag-remove` and `split` → `you can’t change it` (saving the tags as the panel does would split that tag in two); `trash` → `''` (Contacts have no Members; `members` is 0). Organization rules unchanged.
  - Per action, after the judge says `''`:
    - `tag-add`: the Contact's tags as decoded names (`wp_specialchars_decode( $t, ENT_QUOTES )` of `cic_contact_get()['tags']`, as `cic_rel_contact_panel()` decodes them); already has the tag (exact string compare after decoding) → `same`; else `cic_rel_contact_save( $cid, [ 'tags' => implode( ', ', [ …current, value ] ) ], false )`.
    - `tag-remove`: doesn't have it → `same`; else the same call with the tag left out (`''` when none is left, which removes them all as the panel does).
    - `set-org`: `(int) $value === cic_contact_get( $cid )['org']` → `same`; else `cic_rel_contact_save( $cid, [ 'org' => $value ], false )`. The past-Organizations list and `cic_contact_saved` follow from that function. After the call, read the Organization again: unchanged → skipped `you can’t change it` (defensive: a lock that appeared since the facts were read).
    - A `WP_Error` from `cic_rel_contact_save()` → skipped: when its data has `fields.org`, that message; else `you can’t change it`.
    - `trash`: as `cic_rel_bulk_org()`'s trash branch (the `EMPTY_TRASH_DAYS` guard, `wp_trash_post()`; falsy → `you can’t change it`). Never `wp_delete_post()`.
  - Logs: the panel's Contact save logs nothing today, so a bulk Contact change logs nothing (checked: `grep -n "cic_log" careers-industry-core/inc/relationships/rest.php careers-industry-core/inc/relationships/contacts.php`).
  - The bar (`relationships-bulk.js`): choosing an action whose menu entry has a field shows `.cic-rel__bulk-val` with that field's label and `relBulkOptions( field, cicRel.data )`; any other action hides it. The second select keeps its chosen value across `sync()` redraws when that value is still offered (the index reloads after every Apply). Apply sends `value` = the second select's value for an action with a field; no value (no options) → `Choose a bulk action first.` in `#cic-rel-bulk-msg`. The bar is drawn per kind (`B.drew`), so switching between nothing and Contacts (To link and back) draws it fresh.
  - Selecting, Select all, `Select all {N} matching`, clearing on search, segment and filter (Tag and Class year included: `barsEl`'s change handler already clears), the notice, Undo and focus all work as in phase 1, with no copy of phase 1's code (Builder's call 3).
  - While searching on the Contacts tab, only Contact rows have checkboxes and row actions (`bulkOn()` already gates by the open tab); on the Organizations tab, Contact rows still have none.
  - On the Contacts tab's To link segment there is no bar (`sync('')`, unchanged).

## Rulings (to go in the progress log)

1. Ruling: Add tag and Remove tag go through `cic_rel_contact_save()` with the Contact's whole tag list, as the panel's Tags field sends it — Global constraint 1 asks for the same function, and that is the panel's only tag writer — cost if wrong: a Contact holding a tag with a comma in its name (only possible from WordPress's own term screen) is skipped `you can’t change it` rather than changed.
2. Ruling: the Tag select lists the index's `tags` (every Tag at least one Contact not in the Trash has), and Add tag / Remove tag aren't offered when there are none — the brief's "existing Contact tag"; a Tag no Contact has is unused — cost if wrong: a Tag kept with no Contacts can't be added in bulk until one Contact has it.
3. Ruling: a Tag or Organization chosen in the bar that is gone by Apply answers 400 `Tag: choose one from the list.` / `Organization: choose one from the list.` — The words have no sentence for it; the second is the panel's own refusal for the same case — cost if wrong: wording only.
4. Ruling: the second select's label (`Tag`, `Organization`) is screen-reader text, as `Bulk actions`' is — the options say what they are (`No Organization` first) and the bar must fit 320px — cost if wrong: a visible label added later.
5. Ruling: Set Organization to the Organization a Contact already has counts as `same` without calling the save — the panel's save would change nothing either — cost if wrong: `cic_contact_saved` (email matching) doesn't run for those Contacts; their email is unchanged, so there is nothing new to match.
6. Ruling: a new spec, `58-contact-bulk-actions`, rather than extending 57 or 42 — Builder's call 5; 57 is already 477 lines of Organization tests — cost if wrong: none.
7. Ruling: the help gets a `Contacts` tab in the `cic-orgs` entry — phase 1 added the Partners help; the brief's phase 2 asks for docs per AGENTS.md — cost if wrong: wording only.
8. Ruling: phase 1's checks that say Contacts have no checkboxes, row actions or panel Move to Trash ("in this phase", "phase 2") are rewritten to check that they now do — the brief's phase 2 changes exactly that; not a weakened test — cost if wrong: none.
9. Ruling: Bulk actions on the Contacts tab need Manage relationships for every action (the menu entries' 3rd item is `true`) — Decision 10: the Contacts list is Manage relationships only — cost if wrong: none; the tab isn't drawn without it.

## Review Focus

1. **A connected Contact in a Set Organization:** skipped with `its Organization comes from its account`, its Organization and past organizations unchanged; an unconnected one in the same request changes, its earlier Organization first under past organizations. Tests in Tasks 1 and 3.
2. **Tag names with markup, ampersands or digits only** (`A & B`, `<b>x</b>`, `2026`): the select shows them escaped, Add tag finds the same Tag (no new term made, no `&amp;amp;`), a numeric name isn't read as a term ID, Remove tag removes only that Tag. Tests in Tasks 1, 2 and 3.
3. **Repeats and gone records:** Add tag to a Contact that has it → `same`, `Nothing changed.`; a Contact trashed by someone else since load → `no longer exists`; an Organization trashed since load chosen for Set Organization → 400 `Organization: choose one from the list.`; an Organization id sent as `kind: contact` → `no longer exists`. Tests in Task 1.
4. **Capability:** an Administrator without Manage relationships posting `kind: contact` gets every Contact skipped `you can’t change it` (not a change, not a 403); the route still needs the nonce. Tests in Tasks 1 and 3.
5. **The bar's second field across reloads and tabs:** the chosen Organization or Tag stays chosen after an Apply's reload; switching to To link and back draws the bar fresh; keyboard-only: choose Set Organization, Tab to the Organization select, choose, Apply. Tests in Tasks 2 and 3.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/relationships/bulk.php | Modify | the `contact` kind, its judge rules, input, route checks, `cic_rel_bulk_contact()` |
| careers-industry-core/assets/relationships-bulk.js | Modify | the Contacts kind, `relBulkOptions()`, the second select |
| careers-industry-core/assets/relationships.js | Modify | `BULK`, `contactRow()` |
| careers-industry-core/assets/relationships-panel.js | Modify | Move to Trash on the Contact panel |
| careers-industry-core/assets/relationships.css | Modify | the second select in the bar, the Contact row's checkbox |
| careers-industry-core/inc/admin-help.php | Modify | the `Contacts` help tab |
| dev/checks.php | Modify | rules, helpers, source checks |
| tests/e2e/specs/58-contact-bulk-actions.spec.js | Create | end to end |
| tests/e2e/mu-plugins/ci-e2e.php | Modify (if needed) | `contact-bulk-…` helpers |
| .claude/project.md | Modify | Relationships' specs add `58-contact-bulk-actions` |
| docs (developing, site, agents) | Modify | close-out |

## Parallel groups

None: tasks run in order.

---

### Task 1: The route for Contacts

**Model:** strongest, because it is a permission boundary and a data change.

**Files:**
- Modify: `careers-industry-core/inc/relationships/bulk.php`
- Test: `dev/checks.php` (the `bulk judge` / `bulk input` block, ~line 7829)

**Interfaces:**
- Consumes: `cic_rel_contact_save( int $cid, array $in, bool $create )` (`rest.php:462`, int or WP_Error), `cic_contact_get()` (`contacts.php`), `cic_contact_locked()` (`connect.php:217`), `cic_rel_is()`, `cic_rel_can()`, `cic_rel_bulk_name()`, phase 1's route.
- Produces: the `contact` kind, `cic_rel_bulk_contact()`, the `account` reason, the input and route checks in Global Constraints.

- [ ] **Step 1: Failing check.** In `dev/checks.php`'s bulk block: judge cases for Contacts — gone beats not allowed; not allowed beats locked; `set-org` + `locked` → `its Organization comes from its account`; `set-org` not locked → `''`; `tag-add` + `split` → `you can’t change it`; `tag-remove` not split → `''`; `trash` (contact facts, members 0) → `''`; `tag-add` + `locked` → `''` (the lock is about the Organization only). `cic_rel_bulk_reasons()['account']` equals the wording. Input cases: `kind contact` with each of its four actions accepted; an Organization action (`rel`, `listed-on`) with `kind contact` refused; a Contact action with `kind org` refused; `tag-add` with no value, `''`, `'  '`, `'a,b'`, a 201-character name, an array → refused `Choose a bulk action first.`; `tag-add` `' Alumni '` → value `'Alumni'`; `set-org` `'0'`, `'12'`, `12` accepted as `'0'`, `'12'`, `'12'`; `set-org` `'-1'`, `'x'`, `''`, missing → refused; `trash` ignores a value. Replace phase 1's "contact is phase 2's" check with these. Source checks: `cic_rel_bulk_contact()` calls `cic_rel_contact_save(`, `wp_trash_post(`, never `wp_delete_post(`; checks `cic_rel_can()`, `'edit_post'` and `'delete_post'`; the route uses `get_term_by( 'name'` and not `term_exists(`, and has both 400 sentences.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** Follow the rules above. The route's value checks go after `cic_rel_bulk_input()` and before the loop, answered through `cic_rel_private( new WP_Error( 'cic_rel_bulk_bad', …, [ 'status' => 400 ] ) )`. The `$requests` 4th argument is Organizations' only; `cic_rel_bulk_contact()` ignores it. Read `cic_contact_get()` once per Contact. Update the file and function docblocks (they say Contacts come in phase 2).
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l careers-industry-core/inc/relationships/bulk.php`, `vendor/bin/phpcs careers-industry-core/inc/relationships/bulk.php`. Expected: pass.
- [ ] **Step 5: Docs.** none here (close-out task).
- [ ] **Step 6: Commit** `feat(relationships): POST rel/bulk for Contacts: tags, Organization, Trash`.

### Task 2: The Contacts list and panel

**Model:** strongest, because it extends the shared selection code and its accessibility.

**Files:**
- Modify: `careers-industry-core/assets/relationships-bulk.js`, `careers-industry-core/assets/relationships.js`, `careers-industry-core/assets/relationships-panel.js`, `careers-industry-core/assets/relationships.css`
- Test: `dev/checks.php` (the `rel bulk` block ~line 5729 and the `rel panel` trash check ~line 5819)

**Interfaces:**
- Consumes: Task 1's route; `cicRel.data.tags`, `cicRel.data.orgs`; phase 1's `cicRel.bulk`, `pickCell()`, `rowActs()`, `trashBtn()`.
- Produces: `relBulkKind('contacts')`, `relBulkOptions( field, data )`, the second select.

- [ ] **Step 1: Failing check.** Node-run cases: `relBulkKind('contacts')` route `contact`, menu labels in order `Add tag, Remove tag, Set Organization, Move to Trash`, all needing Manage relationships, fields `tag, tag, org, (none)`; `relBulkNotice('contacts', 'tag-add', {changed:[A,B]})` → `2 Contacts changed.`; trash 1 → `1 Contact moved to the Trash.` with Undo; untrash 3 → `3 Contacts restored.`; one skipped `{name:'Ada', reason:'its Organization comes from its account'}` on `set-org` → `1 not changed: Ada (its Organization comes from its account).`; `relBulkConfirm('contacts', 3, '')` → `Move 3 Contacts to the Trash? You can restore them from the Trash.`; `relBulkOptions('tag', {tags:['A & B','2026']})` → `[['A & B','A & B'],['2026','2026']]`; `relBulkOptions('org', {orgs:[{id:5,name:'Zed'},{id:2,name:'Acme'},{id:9,name:''}]})` → `[['0','No Organization'],['9','(No name)'],['2','Acme'],['5','Zed']]` (sorted by the shown name); `relBulkOptions('x', {})` → `[]`. Source checks: `BULK` is `['orgs', 'contacts']`; `contactRow` calls `pickCell('contacts', c.id, c.name)` and `rowActs('contacts', c.id, c.name)`; the bar has `id="cic-rel-bulk-value"` with a screen-reader label; `contactDetails()` ends its form with `trashBtn()`. Rewrite phase 1's "contactRow has no checkbox … in this phase" and "not on a Contact" checks to the new truth (Ruling 8).
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** In `relationships-bulk.js`: add the kind and `relBulkOptions()` (top level, pure; use `relEsc` only where markup is built); in `bar()` add the second field; on the action select's `change`, show or hide it and fill its options; in `sync()` refill the options (keeping the chosen value when still offered) whenever the bar is for a kind with fields; filter out entries with field `tag` when `R.data.tags` is empty; `apply()` reads the second value for an entry with a field. No change to the Organizations' behaviour. In `relationships.js`: `BULK` and `contactRow()` as named (copy `orgRow()`'s `is-pick` and placement). In `relationships-panel.js`: `trashBtn()` in `contactDetails()`; update the `LIST` comment. CSS: the second select sits in the bar's flex row and wraps at 320px; the Contact row's checkbox lines up as the Organization row's does.
- [ ] **Step 4: Run** `php dev/checks.php`, `node --check` on the three JS files, `bash tools/build-assets.sh`. Expected: pass. If the e2e site is up, look at Partners › Contacts with rows picked and Set Organization chosen at 320px and 1280px (Playwright screenshots, deviceScaleFactor 1, in the scratchpad).
- [ ] **Step 5: Docs.** none here.
- [ ] **Step 6: Commit** `feat(relationships): select Contacts, Bulk actions with Tag and Organization, Move to Trash from a row and the panel`.

### Task 3: End to end: spec 58 and the Contacts help

**Model:** strongest, because it proves the phase's done-when across permissions and accounts.

**Files:**
- Create: `tests/e2e/specs/58-contact-bulk-actions.spec.js`
- Modify: `careers-industry-core/inc/admin-help.php`, `tests/e2e/mu-plugins/ci-e2e.php` (only if a helper is missing), `.claude/project.md` (Features: Relationships specs add `58-contact-bulk-actions`)
- Test: the spec; a `dev/checks.php` source check for the help tab

**Interfaces:**
- Consumes: everything above; spec 42's helpers and its way to connect a Contact to an account; spec 57's helper functions as a pattern (`permission()`, `confirmNext()`, `apply()`, `lines()`), copied into the new spec (specs don't share code today; check `tests/e2e/helpers.js` first and use what is there).

- [ ] **Step 1: Failing check.** The spec (serial; `contact-reset` before and after; give the admin Manage relationships as spec 42/57 do): (a) three Contacts, Add tag `e2e-cbulk-a` → `3 Contacts changed.`, each row shows the tag; Remove tag from one → `1 Contact changed.`; Add tag again to one that has it → `Nothing changed.`. (b) two unconnected Contacts at Organization A, Set Organization B → `2 Contacts changed.`, each shows B and its panel lists A under Past organizations; with a connected Contact in the same selection → `… 1 not changed: E2E Contact Bulk … (its Organization comes from its account).`, its Organization unchanged; Set Organization `No Organization` clears it. (c) a search matching an Organization and Contacts on the Contacts tab: only Contact rows have checkboxes. (d) Move to Trash from a row (confirm `Move “…” to the Trash? …`), from the Contact panel (panel closes, notice with Undo), and two in bulk (`Move 2 Contacts to the Trash? …`, `2 Contacts moved to the Trash.`); Undo → `2 Contacts restored.`, both back Published; the header's `Trash ({n})` counts the trashed ones. (e) a tag named `e2e-cbulk-A & B` is added without a new term (term count by helper or `contact` GET tags). (f) keyboard only: Tab to a Contact checkbox, Space, Tab to Bulk actions, choose Set Organization with the keyboard, Tab to the Organization select, choose, Apply with Enter; focus lands on the notice. (g) axe wcag2a/wcag2aa on `#cic-rel` with Contacts picked, Set Organization chosen and a notice showing: no violations; at 320px no horizontal scroll. (h) an Administrator without Manage relationships posting `rel/bulk` `kind: contact` (with a nonce from the Organizations page) gets every id skipped `you can’t change it`. Add the help tab check in `dev/checks.php` (`'Contacts' =>` in the `cic-orgs` entry, with `its account gives it`).
- [ ] **Step 2: Run** `npm run e2e:start` (restart with `npm run e2e:stop && npm run e2e:start` if stale), then `npx playwright test --config tests/e2e/playwright.config.js 58-contact-bulk-actions --trace off`. Expected: fails only for missing helpers or help (the feature exists).
- [ ] **Step 3: Implement.** The help tab per the Wording; any missing helper as named. Fix any product bug the spec finds in Tasks 1–2's files (report each).
- [ ] **Step 4: Run** the spec again, then `npx playwright test --config tests/e2e/playwright.config.js 42-contacts 43-relationships-page 57-bulk-actions 07-accessibility --trace off`. Expected: all pass, no retry.
- [ ] **Step 5: Docs.** `.claude/project.md` Features row.
- [ ] **Step 6: Commit** `test(relationships): spec 58 for Contact bulk actions; Contacts help`.

### Task 4: Docs close-out and the full suite

Call the Skill tool with `living-docs` once, and again at most 3 times, committing the files each run hands back before the next. It must also: update `docs/developing/relationships/bulk-actions.md` (the Contacts kind, actions, rules, the new reasons and errors, spec 58) and `docs/developing/relationships/contacts.md` where it lists how a Contact is changed or trashed; sweep CONTEXT.md, the READMEs, `docs/*.md` and `docs/site/src/content/docs/` for `phase 2`, `Contacts later`, `Organizations only`, `cic_rel_bulk_kinds`, `relBulkKind`, `contactRow`. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. The full suite runs in CI's required `e2e (passed)` check (verify, step 2).
