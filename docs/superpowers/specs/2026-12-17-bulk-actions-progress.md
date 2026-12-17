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
- Status: DONE

### Shipped

- Partners › Contacts has a checkbox per row, Select all, `Select all {N} matching`, and the Bulk actions bar with Apply and `{n} selected`, reusing phase 1's code (`relationships-bulk.js`, `pickCell()`, `rowActs()`).
- Contact bulk actions: Add tag and Remove tag with a `Tag` select (the Tags Contacts have; not offered when there are none), Set Organization with an `Organization` select (`No Organization` first, then every Organization by name), Move to Trash. The second select starts with nothing chosen; Apply without a choice says `Choose a Tag first.` / `Choose an Organization first.`
- Each Contact goes through the panel's save (`cic_rel_contact_save()`), so the past organizations and `cic_contact_saved` follow; a Contact connected to an account is skipped `its Organization comes from its account`.
- Row actions `Open` | `Move to Trash`, `Move to Trash` in the Contact panel, the notice with `Undo`; the Contacts header's `Trash ({n})` counts them.
- `POST ci/v1/rel/bulk` takes `kind: contact` (`tag-add`, `tag-remove`, `set-org`, `trash`); `rel/untrash` restores Contacts. One helper moves a record of either kind to the Trash (`cic_rel_bulk_trash_one()`).
- A `Contacts` tab in the Partners help; end-to-end spec 58 (`58-contact-bulk-actions`).

### Rulings

- Ruling: Add tag and Remove tag go through `cic_rel_contact_save()` with the Contact's whole tag list, as the panel's Tags field sends it — Global constraint 1 — a Contact holding a Tag with a comma in its name is skipped `you can’t change it`
- Ruling: the Tag select lists the index's `tags` (Tags some Contact not in the Trash has); Add tag and Remove tag aren't offered when there are none — "an existing Contact tag" — a Tag no Contact has can't be added in bulk
- Ruling: a Tag or Organization gone by Apply answers 400 `Tag: choose one from the list.` / `Organization: choose one from the list.` — The words have none; the second is the panel's own — wording only
- Ruling: the second select's label (`Tag`, `Organization`) is screen-reader text, as `Bulk actions`' is — fits 320px — a visible label added later
- Ruling: Set Organization to the one a Contact already has is `same` without calling the save — the panel's save would change nothing — `cic_contact_saved` doesn't run for those
- Ruling: a new spec 58 rather than extending 57 or 42 — Builder's call 5 — none
- Ruling: a `Contacts` tab in the `cic-orgs` help; it shows on every Partners tab, also to an Administrator without Manage relationships — `cic_help_tabs()` has no per-person condition and the text names no record — code note `help-orgs-tab-on-every-partners-tab`, open
- Ruling: phase 1's checks that Contacts had no checkboxes, row actions or panel trash were rewritten to the new truth, and spec 57's help assertion expects `['Organizations', 'Contacts']` — the phase changes exactly that — none
- Ruling: Bulk actions on Contacts need Manage relationships for every action — Decision 10 — none
- Ruling: set-org's value must match `/^\d+\z/` (stricter than the plan's `$`) — refuses `"12\n"` — none
- Ruling: the route finds a Tag by name among `get_terms()` and accepts only an exact match of the decoded name (no `term_exists()`, no case- or accent-insensitive match) — a numeric name isn't an ID; Cafe isn't Café — none
- Ruling: the route checks the Tag and Organization values only with Manage relationships; without it every Contact is skipped `you can’t change it` — otherwise the answer tells which Tags exist — none
- Ruling: leaving To link keeps the Contacts bar's chosen action and value rather than drawing it fresh — the code can't tell To link from a failed index load, and the Organizations' bar must not change — none
- Ruling: the bar keeps its Tag or Organization when it is drawn again (Tags came or went) — a reset to the first option would set No Organization on Apply — none
- Ruling: the second select shows nothing chosen until the person chooses, and `No Organization` stays its first option — the brief's words fix the first option, not a default; one press of Apply mustn't clear Organizations — new strings `Choose a Tag first.` / `Choose an Organization first.` (wording only)
- Ruling: spec 58's redraw test filters the page's `rel/index` answer to its own `e2e-cbulk-` Tags — CI shards share a site where other specs may leave Tags; the bar code runs unchanged — none
- Ruling: e2e helpers `contact-bulk-status` and `contact-bulk-tags` — `contact-reset` misses Tags no Contact holds — none
- Ruling: the whole-branch review ran three lenses (Spec+Standards, Correctness/security/reliability, Design+a11y), not four — saves a dispatch — a miss in a merged lens
- Ruling: task fix rounds and the branch-review fix wave were re-reviewed by the controller reading the fix diff — small diffs — a miss caught later by CI or the owner

### Parked or left over

- Tags are saved by name and WordPress finds a Tag by slug first, so with "A B" and "A & B" both existing, saving (the panel's Save details, and bulk Add or Remove tag) can give a Contact the other one. Code note `contact-tags-saved-by-name-slug-first`, open. For the owner: write Tags by term ID in both places, or refuse a new Tag whose slug another has.
- A Tag or Set Organization change on thousands of Contacts runs the email matching (`cic_contact_saved`) per Contact and may time out partway; the notice then shows the error, not what changed. Not measured. For the owner: a lower cap for Contact edits, or batching on the client.
- Pre-existing: Organization names in the index aren't HTML-decoded, so an Organization titled with `&` shows `&amp;` in the rows, the panel's select and the bar's.
- Not checked: whether a Set Organization that connects the Contact to an account during `cic_contact_saved` reports `changed` while the account then gives another Organization (same as a panel save).
- From phase 1, still open: `cicRel.bulkMax` isn't read on the client (code note `rel-config-trashurl-bulkmax-unread`); `cic_org_list_requests()` reads at most 200.

### For the next phase

- No phase follows in the brief. A later round could take up the parked Tag-by-ID change (both the panel and bulk) and the deleted-Organization references the brief leaves "Not yet specified".
- `relBulkKind()` entries are `[value, label, needsFull, field?]`; `relBulkOptions(field, data)` builds the second select and the panel's Organization list; `cic_rel_bulk_kinds()` maps a route kind to its post type, actions and per-record function; `cic_rel_bulk_trash_one()` is the only trash path.
- Spec 58 needs `contact-reset` and `contact-bulk-tags` before and after; restart the e2e site before a full local run.

### Resume

- Branch: claude/bulk-actions-phase-2-contacts
- Plan: docs/superpowers/plans/2026-12-17-bulk-actions-phase-2-contacts.md
- Base: e218639705e06acdc075497d6966d5cfe3ad84cf
- Pull request: none
- Task 1: complete (644234d..ddc6dcd, review clean)
- Task 2: complete (2452dcf..c2f8d56, review clean)
- Task 3: complete (727c821..760a7dc, review clean)
- Task 4: complete (7315b05, docs check pass)
- Checked at 1f472449: `php dev/checks.php` — 4385 passed; docs check — pass; `npx playwright test` smoke + Relationships specs (01, 02, 03, 07, 08, 10, 16, 17, 32, 41–45, 47–49, 57, 58), retries 0 — 292 passed, 0 failed
- Next: ship
