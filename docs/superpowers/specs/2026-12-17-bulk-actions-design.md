# Bulk actions on Organizations and Contacts

Status: approved
Progress log: docs/superpowers/specs/2026-12-17-bulk-actions-progress.md

## Goal

Staff who look after Organizations and Contacts can change or trash many at once, and trash one without leaving the list. Today a change to twenty Organizations is twenty panel visits, and moving one to the Trash means opening its panel, scrolling to "Open the full edit screen" and using WordPress's editor. Afterwards each list has a checkbox per row, a Bulk actions menu and a Move to Trash row action, and the panel has Move to Trash. Nothing that has rules today gets around them.

## Approaches

- Extend the lists staff use: checkboxes, row actions and a Bulk actions bar on Partners › Organizations and Partners › Contacts (`careers-industry-core/assets/relationships.js`), Move to Trash in the panel (`relationships-panel.js`), and one new bulk REST route that calls the helpers single edits already call. Trade-off: the selection and bulk bar are new JS, not WordPress's own.
- WordPress's own tables (`edit.php?post_type=ci_org` / `ci_contact`) with core Quick Edit and Bulk Edit plus custom boxes. Trade-off: reverses the admin redesign ("the panel is the record's page"; the Contacts table redirects to the app), and core Quick Edit skips the plugin's save rules today because they depend on the meta box nonce (docs/agents/notes.md).
- Rebuild both lists on `WP_List_Table`. Trade-off: replaces a working, tested app (specs 41–47) for the same result, with the most code.
- Picked: Extend the lists staff use. The panel stays the one-record quick edit, and every bulk change goes through the same rule as a single change.

## Already built or rejected

- Already built: **the side panel is the quick edit** for one record (`relationships-panel.js`: Relationship saves on change, details form with Save details). The owner decided it stays the one-record editor, so this program adds no inline Quick Edit row.
- Already built: **Contacts' Trash** (header link "Trash (n)" to `edit.php?post_type=ci_contact&post_status=trash`, `careers-industry-core/inc/admin-menu.php:543-551`; trashed Contacts kept until staff delete them, `cic_contact_keep_trash`, `relationships/contacts.php:369`). Reused as is; Organizations get the same.
- Already built: **WordPress's Quick Edit and Bulk Edit** on Pages and Featured portfolios (`edit.php`), and **bulk Mark new / replied / closed** on Inquiries (`inquiries-admin.php:181-206`). Left as they are.
- Already rejected (this session): bulk actions on Tasks, Knowledge, Events, Jobs, Accounts, Advising Requests, Portfolio reviews and Expo registrations. The owner scoped this program to Organizations and Contacts; the last four send an email per row.

## Design

none: no new components. Both lists follow WordPress's list-table pattern in the admin redesign's existing look (`docs/superpowers/specs/2026-12-14-admin-redesign-design.md`, `careers-industry-core/assets/admin-ui.css`): a checkbox at the start of each row and a Select all checkbox above the list; a bar above the list with a `Bulk actions` select, any second field the action needs, an `Apply` button and the `{n} selected` count; row actions under the name; delete actions in the existing red. The owner declined a mockup (the phases run unattended) and will review the screens in each pull request's preview.

Accessibility (WCAG 2.2 AA): every checkbox has a label naming its row (screen-reader text `Select {name}`); row actions are visible on hover and on keyboard focus within the row, and always on touch widths; the `{n} selected` count and the result notice are announced (`aria-live="polite"`); after Apply, focus moves to the notice; the bar works at 320px wide.

## Decisions already made

1. **Scope.** Partners › Organizations and Partners › Contacts only, the lists in `relationships.js`. No other dashboard list changes.
2. **The panel is the quick edit.** No inline Quick Edit row. The panel gets a `Move to Trash` button; the "Open the full edit screen" link stays.
3. **Delete means Move to Trash.** From a row, the panel and in bulk. Delete permanently stays only in WordPress's Trash list. Organizations get a `Trash ({n})` link in the list's header, shown only when the Trash holds any, opening `edit.php?post_type=ci_org&post_status=trash`, like Contacts.
4. **An Organization with Members can't be trashed.** Members are accounts whose user meta `cic_org` points at it. Trash is refused for it with a reason; in bulk, the others are trashed and the refused ones are listed. No account is changed by a trash. The refusal holds on every path to the Trash: the new route, the panel, WordPress's editor and its list table (`pre_trash_post`).
5. **Trashed Organizations are kept until staff delete them**, like Contacts: WordPress's daily emptying of the Trash doesn't delete them (extend `cic_contact_keep_trash` or add its twin).
6. **Restored as they were.** Undo, and Restore in WordPress's Trash list, put an Organization or a Contact back in the status it had before the trash (WordPress's default is Draft). Same filter as Events (`wp_untrash_post_status`, `events/store.php:296`).
7. **Organization bulk actions:** Set Relationship to Prospect, Engaged or Dormant; Turn Listed on; Turn Listed off; Put In the Strip; Take out of the Strip; Move to Trash. Partnership level stays a one-at-a-time change.
8. **Each record follows today's rules.** A bulk change does to each record exactly what the same single change does today, logs included, and skips (with a reason) a record the rules refuse:
   - Relationship through `cic_rel_clean_choice()` and `cic_rel_set()`: an Organization with a Partnership level stays Partner; an Organization with Members can't become a Prospect.
   - Listed through exactly the Organization edit screen's rule (`orgs.php:332-349`): turning Listed on answers a Member's waiting request to be listed, and that Member gets today's email. An Organization with a waiting request that isn't Published (`cic_org_list_blocked()`) is skipped. An Organization with no waiting request becomes Listed whatever its status, as on the edit screen (a Draft shows once Published). Turning Listed off removes `cic_org_listed` and leaves a waiting request waiting, as today.
   - In the Strip sets or removes `cic_org_strip`, as today.
   - Set Organization on a Contact connected to an account changes nothing (its Organization is a locked account field, `CIC_CONTACT_ACCOUNT_FIELDS`, `contacts.php:16`, dropped silently by `cic_contact_clean()`), so it is skipped with its reason.
   The rule each one uses is moved into a function both the edit screen and the bulk route call, so they can't drift.
9. **Contact bulk actions:** Add tag (an existing Contact tag, `ci_contact_tag`), Remove tag, Set Organization (an Organization, or No Organization), Move to Trash. Set Organization goes through `cic_rel_contact_save()`'s Organization handling, so the past-organizations history and logs are the same as a panel edit.
10. **Who gets what.** Bulk follows each person's existing permissions; nobody gains a power. With Manage relationships (`cic_rel_can()`): every action. An Administrator without it, on the plain Organizations list: Listed, In the Strip and Move to Trash, not Set Relationship (`edit_post` / `delete_post` on `ci_org` map to `manage_options`). The Contacts list is Manage relationships only, as today. The route checks the capability for each record, not once.
11. **Selecting.** Select all ticks the rows drawn on screen (a list draws 100, then "Show {n} more", `relationships.js:115`). When more rows match the search and filters than are drawn, the bar then offers `Select all {N} matching`, which selects every matching row; `{n} selected` always counts what is selected. Changing the search, a filter or the tab clears the selection. While a search shows Organizations and Contacts together (`relationships.js:259-263`), only rows of the open tab's kind get checkboxes (Organizations on the Organizations tab, Contacts on the Contacts tab), and the bar offers that kind's actions.
12. **Confirm, then Undo.** Move to Trash asks first (the browser's confirm, as the panel already does). Afterwards a notice above the list says what happened, with `Undo` after a trash (restores the records just trashed, Decision 6). Field changes have no Undo.
13. **The words, as written.** Below. They are staff-only, and follow docs/voice.md and CONTEXT.md's words (Relationship, Listed, In the Strip, Members, Organization, Contact).

### The words

Plural forms: `1 Organization` / `{n} Organizations`, `1 Contact` / `{n} Contacts`, `1 Member` / `{n} Members`.

Both lists:
- Select all checkbox label: `Select all`
- Row checkbox label (screen-reader text): `Select {name}`
- Bulk menu label: `Bulk actions`; its first, empty option: `Bulk actions`
- Button: `Apply`
- Count: `{n} selected`
- When more rows match than are drawn, after Select all: a link-style button `Select all {N} matching`
- Row actions: `Open` (opens the panel, as the name does) | `Move to Trash`
- Apply with nothing selected: `Select at least one row first.`
- Apply with no action chosen: `Choose a bulk action first.`

Organizations bulk menu options, in this order: `Set Relationship to Prospect`, `Set Relationship to Engaged`, `Set Relationship to Dormant`, `Turn Listed on`, `Turn Listed off`, `Put In the Strip`, `Take out of the Strip`, `Move to Trash`. Without Manage relationships, the three Set Relationship options aren't shown.

Contacts bulk menu options: `Add tag`, `Remove tag`, `Set Organization`, `Move to Trash`. Add tag and Remove tag show a second select labelled `Tag` listing existing Contact tags; Set Organization shows a second select labelled `Organization`, first option `No Organization`, then every Organization by name.

Confirm (Move to Trash):
- Many: `Move {n} Organizations to the Trash? You can restore them from the Trash.` / `Move {n} Contacts to the Trash? You can restore them from the Trash.`
- One (row, panel, or one selected): `Move “{name}” to the Trash? You can restore it from the Trash.`

Notice after Apply:
- Trash: `{n} Organizations moved to the Trash.` / `{n} Contacts moved to the Trash.`, then a button `Undo`
- After Undo: `{n} Organizations restored.` / `{n} Contacts restored.`
- Field change: `{n} Organizations changed.` / `{n} Contacts changed.`
- When some were skipped, a second line: `{m} not changed: {name} ({reason}), {name} ({reason}).` (on a trash: `{m} not moved to the Trash: …`)
- Nothing changed at all (every record already had the value or was skipped): `Nothing changed.` plus the skipped line when there is one

Skip reasons:
- Has Members: `has {k} Members: move or remove them first` (`has 1 Member: move or remove them first`)
- Prospect with Members: `has Members, so it can’t be a Prospect`
- Partnership level: `is a Partner while it has a Partnership level`
- Listed refused (waiting request, not Published): `isn’t published: publish it, then turn Listed on`
- Contact connected to an account (Set Organization): `its Organization comes from its account`
- Gone (trashed or deleted by someone else since the list loaded): `no longer exists`
- Not allowed (the person lacks the capability for that record): `you can’t change it`

Panel: a `Move to Trash` button in the red delete style, after the details form's Save details in the full Organization panel and the Contact panel, and after the `Edit details` button in the plain Organization panel (which has no form, `relationships-panel.js:517-521`). After a trash from the panel, the panel closes and the list shows the trash notice with Undo. A refused trash shows the reason in the panel's own error place: `Not moved to the Trash: {reason}.`

Organizations header: `Trash ({n})`, after the existing actions, only when the Trash holds any.

## Builder's calls

1. The route's shape, as long as there is one bulk route (for example `POST /ci/v1/rel/bulk` with `{ kind: org|contact, action, ids[], value }`) plus an untrash for Undo, it uses the `wp_rest` nonce the app already sends, it checks the capability per record (Decision 10), it caps the number of ids per request (at least the size of the full list today), and it answers with what changed and what was skipped, with reasons, so the notice can be drawn from it.
2. Whether the list reloads the index after a bulk change or patches the rows it holds, as long as the rows, chips, counts and the Trash count are right afterwards.
3. Where the shared selection and bar code lives (a new file or inside `relationships.js`), as long as Phase 2 reuses Phase 1's code rather than copying it.
4. How the row actions are drawn, as long as the name still opens the panel and Decision 13's words and the Design section's accessibility hold.
5. Test fixtures and spec placement: extend specs 41–43 or add a new spec (next free number: 57).

## Notes from the builder check

Facts the code settles, for the plan:
1. The Members refusal on WordPress's editor and list table: `pre_trash_post` plus `wp_die` with the reason, as Pathways in use do (`careers-industry-core/inc/pathways.php:313-336`).
2. Restoring as they were: `wp_untrash_post_status` gets the previous status (`events/store.php:296`).
3. Keeping trashed Organizations: `pre_delete_post` refused during cron, as `cic_contact_keep_trash` does (`relationships/contacts.php:368-374`).
4. The `Trash ({n})` header link: copy the Contacts one (`admin-menu.php:543-551`).
5. Set Relationship's skips come from `cic_rel_clean_choice()` (`relationships/relationship.php:36-44`); the panel's save already applies it (`relationships/rest.php:390-401`).
6. `#cic-rel-count` is already the page's live region (`relationships.js:328`); `{n} selected` and the notice need their own `aria-live` places.
7. Single-record REST permissions today: `cic_rel_rest_can` (Manage relationships) and `cic_rel_rest_read` (`manage_options`, `relationships/rest.php:17-29`). The bulk route needs per-action checks instead (Decision 10).

## Anti-goals

1. No inline Quick Edit row (the panel is the quick edit).
2. No bulk Partnership level, Type or Domains change.
3. No bulk Delete permanently, and no change to what Delete permanently does today.
4. No bulk actions on any other list (Tasks, Knowledge, Events, Jobs, Accounts, Advising Requests, Portfolio reviews, Expo, Pages, Inquiries).
5. No change to the Contacts WordPress table's redirect or to WordPress's Trash lists, beyond Decisions 4–6.
6. No bulk action sends an email except Turn Listed on answering a Member's waiting request, exactly as the edit screen does.
7. No changes to the Learn site beyond what AGENTS.md's docs update needs.

## How to work

Each phase is one session and one pull request. In order:

1. **Plan.** Call the Skill tool with `plan` for the phase. The plan names this brief as its Spec, copies Global constraints word for word, and reads the progress log's "For the next phase" first.
2. **Build.** Call the Skill tool with `build` with the plan. Subagents write the code; the session coordinates, reviews and verifies.
3. **Finish.** Write the progress log entry; build calls ship, which opens the pull request, watches the checks and merges; end with build's status line, alone on the last line.

The phases run unattended (chained cloud sessions). Every owner decision is above; take the most reasonable reading of anything unclear, record it as a Ruling in the progress log, and stop only for one of build's stop conditions.

Sizing: one task is one reviewable change (a data change, a route, a screen, an email). Each task lists the exact names, keys, routes and wording it creates, starts with a failing check, and updates the docs for what it changed.

If a session runs long: past about 70% of the context before the final review, finish the task in progress, bring the progress log entry up to date (build already writes it after each task), and build hands the branch to ship, which opens the pull request as a draft, so the next session can resume.

## Domain words

none: the program uses CONTEXT.md's existing words (Organization, Contact, Member, Relationship, Listed, In the Strip, Partnership level) and WordPress's own (Trash, bulk actions).

## Phases

In order; each builds on the ones before.

1. **Organizations: bulk actions, row actions and Trash.** On Partners › Organizations (`cic-orgs`, `relationships.js` `orgRow`), for the full and the plain list:
   - The shared pieces: row checkboxes, Select all, the bar (`Bulk actions`, `Apply`, `{n} selected`), row actions (`Open` | `Move to Trash`), the confirm and the notice with `Undo` (Decisions 11–13).
   - The bulk route and the untrash for Undo (Builder's call 1), with Organization actions (Decision 7) and the per-record rules (Decisions 8 and 10). The edit screen's Listed and Strip rule moves into a shared function the route also calls.
   - `Move to Trash` in the Organization panel, full and plain (Decision 2).
   - The Members guard on every path to the Trash (Decision 4), keeping trashed Organizations (Decision 5), and restoring Organizations and Contacts as they were (Decision 6).
   - The `Trash ({n})` header link (Decision 3).
   - The Members refusal on WordPress's own screens copies the `pre_trash_post` pattern in `pathways.php:313-336`.
   - Pure functions for the rules (which records a bulk action changes or skips, and why) tested in `dev/checks.php`.
   - End-to-end: select three Organizations and Set Relationship to Dormant (one Partner skipped with its reason); Turn Listed on for an Organization with a waiting request (request approved, Member emailed); Put In the Strip; Move to Trash from a row, from the panel and in bulk with one Organization that has Members (refused, listed with its reason); Undo restores them Published; the trashed one isn't deleted by WordPress's Trash emptying; an Administrator without Manage relationships sees no Set Relationship options and can trash; Select all on a list longer than 100 rows selects 100, and `Select all {N} matching` selects all; while searching only Organization rows have checkboxes; keyboard-only selection and Apply; 07-accessibility passes on the list with rows selected.
   - Docs (AGENTS.md), including the Partners help text (`admin-help.php`) and `docs/developing/relationships/`.
   - Done when: in the end-to-end site, a person with Manage relationships selects several Organizations, sets their Relationship and moves one to the Trash from its row without opening the full edit screen; an Organization with Members is refused with `has {k} Members: move or remove them first`; Undo brings the trashed ones back Published; the required checks pass.
2. **Contacts: bulk actions, row actions and Trash.** On Partners › Contacts (`tab=contacts`, `relationships.js` `contactRow`), reusing Phase 1's pieces and route:
   - Row checkboxes, Select all, the bar, row actions, confirm and notice, as in Phase 1.
   - Contact actions (Decision 9): Add tag and Remove tag with the `Tag` select, Set Organization with the `Organization` select (`No Organization` first), Move to Trash.
   - `Move to Trash` in the Contact panel.
   - End-to-end: add a tag to three Contacts and remove it from one; set the Organization of two Contacts (the earlier Organization shows under past organizations, as a panel edit does) and of one connected to an account (skipped with `its Organization comes from its account`); while searching on the Contacts tab only Contact rows have checkboxes; move one to the Trash from its row, one from the panel and two in bulk; Undo restores them; the existing Contacts Trash link counts them; keyboard-only selection and Apply; 07-accessibility passes.
   - Docs (AGENTS.md).
   - Done when: in the end-to-end site, a person with Manage relationships tags several Contacts at once, sets their Organization, and moves a Contact to the Trash from its row without opening the full edit screen; the required checks pass.

Not yet specified:
- What happens to references to an Organization once it is deleted permanently from the Trash (Contacts' `cic_contact_org`, Table Registrations, proposals). Unchanged by this program (Anti-goal 3); a later round can take it up.

## Global constraints

1. Every bulk change does to each record exactly what the same single change does today (rules, logs, emails, cache and snapshot busting), through the same function; a record the rules refuse is skipped and reported, never forced.
2. Nobody can change or trash a record through the new route who can't already do it one at a time; the route checks capability per record and the `wp_rest` nonce.
3. Nothing is deleted permanently by this program; trashed Organizations and Contacts stay in the Trash until staff delete them there.
4. Every string staff read is the one in "The words", following docs/voice.md.
5. The lists and the panel meet WCAG 2.2 AA (labels, focus, keyboard, announced counts and notices, 320px wide).
6. Every code change updates the docs in the same pull request (AGENTS.md).
7. Tests are never weakened to pass.
