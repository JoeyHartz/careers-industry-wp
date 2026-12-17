# Bulk actions on Organizations and Contacts: progress

Brief: docs/superpowers/specs/2026-12-17-bulk-actions-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: Organizations: bulk actions, row actions and Trash

- Date: 2026-12-17
- Pull request: #114
- Status: DONE

### Shipped

- Partners › Organizations (full and plain list) has a checkbox per row, Select all, `Select all {N} matching`, and a Bulk actions bar with Apply and `{n} selected`.
- Organization bulk actions: Set Relationship to Prospect, Engaged or Dormant (Manage relationships only), Turn Listed on or off, Put In the Strip or take it out, Move to Trash. Each record goes through the single change's function; refused ones are listed with their reason.
- Row actions `Open` | `Move to Trash`, and `Move to Trash` in the full and plain Organization panel; a notice with `Undo` after every trash.
- An Organization with Members can't be moved to the Trash on any path (the app, WordPress's editor and list table); trashed Organizations stay until staff delete them; Undo and WordPress's Restore put Organizations and Contacts back in the status they had.
- `Trash ({n})` in the Organizations list's header; a Partners help tab, Organizations.
- `POST ci/v1/rel/bulk` and `POST ci/v1/rel/untrash` (`inc/relationships/bulk.php`), the Trash rules (`inc/relationships/trash.php`), `cic_org_set_listed()` and `cic_org_set_strip()` shared with the edit screen; end-to-end spec 57.

### Rulings

- Ruling: the panel's Move to Trash uses `POST rel/bulk` with one id — one path for every trash from the app — none visible
- Ruling: a changed Listed or In the Strip from bulk logs `org_public_saved`, as the edit screen's save does — "logs included" (Decision 8) — an extra activity row per Organization
- Ruling: the Members guard is on `pre_trash_post` only, not `pre_delete_post` — Anti-goal 3 leaves Delete permanently unchanged — an Organization already in the Trash with Members can still be deleted permanently
- Ruling: WordPress's screens say `Not moved to the Trash: “{name}” {reason}.` — the panel's sentence with the name — wording only
- Ruling: the Partners help is a new `cic-orgs` entry with one tab, Organizations (there was none); it shows on every Partners tab — the brief asks for Partners help — wording only
- Ruling: the route caps a request at 5000 ids — larger than any list today — a larger site bulk-changes in two goes
- Ruling: after Apply or Undo the list reloads the index — Builder's call 2 — one more request per Apply
- Ruling: the Trash emptying is tested by a helper running `wp_scheduled_delete` with `wp_doing_cron` true on an Organization aged 40 days — the real cron can't be waited for — none
- Ruling: the accessibility item is spec 57 running axe on `#cic-rel` with rows selected and a notice showing, plus 07-accessibility unchanged — 07 has no Relationships page — none
- Ruling: Undo is its own route, `POST rel/untrash` — Builder's call 1 — none
- Ruling: the JS takes list kinds (`orgs`, later `contacts`) and maps to the route's `org`/`contact` — two interfaces met in the plan — a 400 on every Apply, caught by spec 57
- Ruling: tasks 1, 2 and 5 were reviewed by the controller reading the diff; tasks 3 and 4 by a fresh reviewer; task 6 in the whole-branch review (three lenses) — saves dispatches — a miss in a small task, caught by the branch review
- Ruling: `dev/wp_shim.php`'s `get_post_type()` reads `$GLOBALS['__post_type']`, `update_post_meta()` writes `$GLOBALS['__meta']` while `$GLOBALS['__meta_write']` is set, and its `WP_Error` has `get_error_code()` — the shim already defined them, so no stand-in could be declared — none: unchanged when unset
- Ruling: `cic_rel_bulk_org()` keeps an optional 4th argument, the waiting requests read once per request — 3-argument calls unchanged — none
- Ruling: a gone record's name is `''` also for an id of another post type, and a trash is skipped `you can’t change it` when `EMPTY_TRASH_DAYS` is 0 — never echo another type's title; never delete permanently (Global constraint 3) — none
- Ruling: the panel's trash refusal goes in its status line, not `sorry()` (which replaced the panel) — the plan named `sorry()` by mistake; the brief wants the panel's own error place and a usable panel — none
- Ruling: `cicRel.bulk` extras kept (`relBulkKind()`, optional arguments, the bar hidden when no rows are drawn, `(No name)` for a skipped record with no name) — small, for phase 2 — none
- Ruling: the notice keeps `aria-live` and takes the focus (both in the brief); the other live regions stop repeating unchanged text, and `{n} selected` speaks only while a person changes the selection — a screen reader may still read the notice twice
- Ruling: the Partners help says "<b>Select all</b> then offers to select every one that matches" — the plan's help text had a literal {N} — wording only
- Ruling: spec 43's header assertion now expects `Trash ({n})` when WordPress counts any trashed Organization — the header changed by design (Decision 3); exact either way — none
- Ruling: `cic_org_keep_trash()` is a twin of `cic_contact_keep_trash()` — the brief allows "its twin" — two short functions to keep in step
- Ruling: the new routes check input by hand (`cic_rel_bulk_input()`), not an args schema — ids are a capped, de-duplicated list — a second validation style beside `cic_rel_args()`
- Ruling: `Too many at once: choose {max} or fewer.` stays — an error the brief's words don't cover, past 5000 ids — wording only
- Ruling: when the panel that started a trash still shows that record, the panel reports the result and the list notice is not drawn; otherwise the notice always draws, and takes the focus only when no panel is open — keeps the person where they are — none
- Ruling: no timing measured for one request trashing a few hundred Organizations — real lists are a few hundred at most; if PHP times out, the trashed ones stay in the Trash, restorable — reported for the owner

### Parked or left over

- `cic_org_list_requests()` reads at most 200 Organizations (pre-existing; the edit screen has it too): past 200 waiting requests, Turn Listed on Lists a waiting Organization directly, even a Draft, and the Member gets no approval email. Bulk actions make it easier to hit. Code note, open. For the owner.
- `cicRel.bulkMax` isn't read on the client: `Select all {N} matching` past 5000 Organizations gets the route's `Too many at once` error for the whole request. Code note, open.
- Minors: `cic_org_set_listed()` reads the waiting requests again per record; level and Members are read for every record, also for Listed and Strip actions; no behavioural check that another type's id answers name `''`.
- WordPress's own list's bulk Move to Trash stops at the first Organization with Members without saying the earlier ones moved (Pathways' pattern).
- `careers-industry-core/README.md` says "tick them" about Partner and alumni requests (voice.md says select); not this change.

### For the next phase

- Reuse, don't copy: `relationships-bulk.js` (`cicRel.bulk`: `sync(kind, drawn, matching)`, `trash(kind, ids, name, after)`, `notice()`, helpers `relPlural`, `relBulkNotice`, `relBulkConfirm`, `relBulkKind`) takes list kinds and maps to the route's kinds. Add the Contacts config (menu, plural words, the `Tag` and `Organization` selects) there.
- `relationships.js`: `pickCell()` and `rowActs()` draw the checkbox and row actions, gated by `bulkOn()` and the `BULK` list; add `contacts` and call them from `contactRow()`.
- `bulk.php`: the kind map accepts only `org`; add `contact` with its actions and the `its Organization comes from its account` reason in `cic_rel_bulk_reasons()`. `cic_rel_bulk_judge()` reuses `cic_rel_clean_choice()`.
- `trash.php` already restores Contacts in their old status; Contacts' keep-trash is `cic_contact_keep_trash()` (unchanged).
- The panel's trash branch takes the kind from the open record; the button is drawn only on Organization panels (`trashBtn()` in `relationships-panel.js`).
- Spec 57's helpers (`bulk-reset`, `bulk-seed`, `bulk-org`, `bulk-trash-age`) are in `tests/e2e/mu-plugins/ci-e2e.php`; extend them for Contacts. Restart the e2e site before running spec 43 when other runs left trashed Organizations.

## Phase 2: Contacts: bulk actions, row actions and Trash

- Date: 2026-12-17
- Pull request: pending
- Status: IN PROGRESS

### Shipped

- (in progress) `POST ci/v1/rel/bulk` takes `kind: contact` with Add tag, Remove tag, Set Organization and Move to Trash.
- (in progress) Partners › Contacts has checkboxes, Select all, the Bulk actions bar with the Tag and Organization selects, and Open | Move to Trash; the Contact panel has Move to Trash.

### Rulings

- See the plan's Rulings 1–9 (docs/superpowers/plans/2026-12-17-bulk-actions-phase-2-contacts.md); session Rulings are added when the phase finishes.

### Parked or left over

- none yet

### For the next phase

- none yet

### Resume

- Branch: claude/bulk-actions-phase-2-contacts
- Plan: docs/superpowers/plans/2026-12-17-bulk-actions-phase-2-contacts.md
- Base: e218639705e06acdc075497d6966d5cfe3ad84cf
- Pull request: none
- Task 1: complete (644234d..ddc6dcd, review clean)
- Task 2: complete (2452dcf..c2f8d56, review clean)
- Task 3: complete (727c821..760a7dc, review clean)
- Checked at 760a7dc: `php dev/checks.php` — 4372 passed; spec 58 10/10; 42, 43, 57, 07 61/61 (from the implementer's run, not re-checked)
- Next: Task 4
