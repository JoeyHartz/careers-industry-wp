# Relationships phase 2: Organizations and the relationships module. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A new plugin module, `careers-industry-core/inc/relationships/`, with its own Settings switch and a per-person **Manage relationships** permission, gives every Organization a Relationship (Prospect, Engaged, Partner, Dormant), seen only by people with the permission, that keeps Prospects off every public page; and the domain word changes so "Organization" names the record and "Partner Organization" means only one with a Partnership level.

**Architecture:** Pure rule functions in `inc/relationships/relationship.php` decide the Relationship from what is stored and the Partnership level (`cic_rel_resolve()`, `cic_rel_clean_choice()`); one writer, `cic_rel_set()`, stores it, logs it and clears the public caches. Hooks on the `cic_org_level` post meta and the `cic_org` user meta keep it right whoever writes those keys (the edit screen, the old-list move, approvals, tests). The switch and the permission live in `inc/relationships/core.php` (`cic_rel_on()`, `cic_rel_can()`); every screen part of the module asks `cic_rel_can()`. The three public paths that list Organizations each skip Prospects through `cic_org_is_prospect()`. The rename is a documentation and comment sweep, split by area from the inventory below.

**Tech Stack:** PHP (plugin `careers-industry-core`), `dev/checks.php` with `dev/wp_shim.php`, Playwright in Docker (`tests/e2e`), the Learn docs site (`docs/site`, Astro + Starlight).

**Spec:** [`docs/superpowers/specs/2026-12-06-relationships-design.md`](../specs/2026-12-06-relationships-design.md), phase 2, "Structure", "Organizations" and "Domain words". Progress log: [`2026-12-06-relationships-progress.md`](../specs/2026-12-06-relationships-progress.md).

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
  - Files: `careers-industry-core/inc/relationships/core.php` (switch, permission), `relationship.php` (the Relationship rules, writer, hooks, upgrade), `admin.php` (Settings tab, Permissions section, edit-screen box, list column). Loaded from `careers-industry-core.php` by a `foreach ( [ 'core', 'relationship', 'admin' ] as $f )` after the `accounts/` loop (it needs `cic_org_*` and `cic_log`).
  - Option `cic_rel_on`: `'1'` (on, the default when missing) or `'0'`.
  - User meta `cic_rel_manage`: `'1'` when the person has Manage relationships; deleted when taken away.
  - Post meta on `ci_org`: `cic_relationship`, one of `prospect`, `engaged`, `partner`, `dormant`. Constant `CIC_REL_VALUES = [ 'prospect' => 'Prospect', 'engaged' => 'Engaged', 'partner' => 'Partner', 'dormant' => 'Dormant' ]` (in that order).
  - Option `cic_rel_v`: `1` once every existing Organization has a stored Relationship.
  - Activity log actions: `rel_switch` (subject 0, detail `on`/`off`, label "Relationships module switched"), `rel_permission` (subject the person's user ID, detail `given`/`taken away`, label "Manage relationships changed"), `org_relationship` (subject the Organization's post ID, detail like `prospect → engaged`, label "Relationship changed"; listed in `CIC_LOG_ORG_ACTIONS`).
  - Settings tab key `relationships`, title "Relationships", callback `cic_rel_settings_page`. Form nonce action `cic_rel_settings`. Permissions section nonce action `cic_rel_perm`. Edit-screen box id `cic-rel`, title "Relationship", field `cic_relationship`, nonce `cic_rel_nonce` / action `cic_rel_save`.
- **Wording fixed by this plan** (staff screens; follow `docs/voice.md` for anything else a person reads).
  - Settings › Relationships: checkbox "Turn on relationships" with the hint "Relationship on Organizations, and everything later phases add. Only people given Manage relationships in Permissions see it." Saved notice: "Saved."
  - Settings › Permissions section heading "Manage relationships", intro "Who sees each Organization's Relationship. Only the Administrators checked here have it; being an Administrator isn't enough." One checkbox per Administrator (display name and email), button "Save". With the module off the section isn't shown.
  - Edit-screen box "Relationship": a select of Prospect, Engaged, Dormant, and, when the Organization has a Partnership level, a line "Partner, because it has a Partnership level." instead of the select. Help under the select: "Prospects are never shown on the site, even when Listed or In the Strip." With Members, Prospect is left out of the select and the help adds "It has Members, so it can't be a Prospect."
  - Accounts › Organizations list: column "Relationship".
  - The Expo message `not_partner` (`inc/expo/registrations.php:305`) becomes: "Table registration is for employers and community organizations." (the code `not_partner` and `cic_expo_not_partner` stay).
  - Post type labels in `inc/accounts/orgs.php`: name "Organizations", singular "Organization".
- **The rules.**
  - The stored value counts only when the Organization has no Partnership level (`cic_org_level` empty): with a level it is `partner`, whatever is stored. Without a level, a stored `partner` or anything not in `CIC_REL_VALUES` reads as `engaged`.
  - Staff can't choose Partner. Staff can't choose Prospect for an Organization that has Members.
  - When `cic_org_level` is added or changed to a non-empty value, the stored value becomes `partner`; when it is deleted or emptied and the stored value is `partner`, it becomes `engaged`.
  - When a person becomes a Member (user meta `cic_org` added or changed) of a Prospect, it becomes `engaged`. A Dormant Organization stays Dormant.
  - Organizations made in code (`cic_org_create()`: approvals, Employer Partner requests, the old-list move, the seed) and on the Add organization screen by someone without the permission are `engaged`. On the Add organization screen with the permission, the select starts at Engaged.
  - These rules run whether the module is on or off: the switch hides the module's screens, not its data rules, so a Prospect stays off the public pages while the module is off.
  - Every change of the stored value goes through `cic_rel_set()`, which logs `org_relationship` and, when Prospect is entered or left, calls `cic_bust_site_data()` (which also clears the Expo's front cache through its `delete_transient_cic_site_data` hook) and `do_action( 'cic_snapshots_stale', [ 'employers', 'community', 'home', 'pathways' ] )`.
- **Staff-only.** `cic_relationship` is never in `cic_site_data()`, `cic_org_front()`, `cic_org_details()`, `cic_me_data()`, any REST response, any email or the privacy export. Only `cic_rel_can()` shows it, and the activity log shows an `org_relationship` row's detail only to people for whom `cic_rel_can()` is true (others see the label with an empty detail).
- **File names and URLs stay.** `tests/e2e/specs/32-partner-orgs.spec.js`, its docs pages and their URLs, `docs/adr/0004-partner-organizations-replace-public-collections.md` and `docs/audit-2026-11-22.md` keep their names; the ADR and the dated audit are history and their text is left as written.
- Run before every commit: `php dev/checks.php` (summary line, exit 0), `vendor/bin/phpcs`, `node tools/site-text.js --check` (if PHP wording changed). Run the task's end-to-end spec when it has one (`dockerd &` once, then `npm run e2e:start` from the worktree; see the progress log).
- Every task updates the docs for exactly what it changed (AGENTS.md "Every code change updates the docs", steps 1–2 for its own functions): page entries and walkthrough steps under `docs/site/src/content/docs/codebase/`, facts in `docs/site/src/data/facts/`, glossary or `CONTEXT.md` entries for new words, then `node scripts/stamp.mjs <page.mdx>` from `docs/site/` for each page touched, and `npm run index && npm run coverage` showing nothing missing, orphan or stale for its files. The task reviewer checks this.
- Do not change `VERSION`. Commit messages follow the repository's style (`feat(relationships): …`, `docs: …`).

## Rulings (to go in the progress log)

1. **The switch is an option, `cic_rel_on`, on a new Settings › Relationships tab, on by default.** No module had a switch before. On by default so the release works without a step, but nobody sees anything until given the permission.
2. **The switch hides the module's screens, not its data rules.** Partner from Partnership level, Prospect → Engaged and the Prospect filter on public pages run either way, so turning the module off can never make a Prospect public.
3. **Manage relationships is its own user meta, `cic_rel_manage`, outside `cic_can()`.** `cic_can()` says yes to every Administrator, and staff are Administrators, so it can't express a permission Administrators don't get. Only Administrators can hold it (`cic_rel_can()` also needs `manage_options`); any Administrator can give it on Settings › Permissions, as for every other setting there. Erasure keeps it, like `cic_perm_over`.
4. **Leaving Partner goes to Engaged.** When a Partnership level is removed the Organization becomes Engaged; staff can then choose Dormant.
5. **Partnership level is for employers only** (the save deletes it for community Organizations), so a community Organization can't be Partner. Unchanged from before.
6. **A Member joining a Prospect makes it Engaged however the link is made** (approval, an Employer Partner request, staff changing an account's Organization, the old-list move), by a hook on the `cic_org` user meta. A Dormant Organization stays Dormant: the brief names only Prospect.
7. **A Prospect can't have Members.** Staff can't choose Prospect for an Organization with Members. With rule 6 this keeps Prospects out of every Member-derived public path (Public Alumni Profiles, the Expo Program's labels, Table Registrations) without filtering each.
8. **Listed and In the Strip stay as staff set them on a Prospect**; the public paths skip Prospects (`cic_org_public_lists()`, the Industry pages in `pathway-pages.php`, `cic_expo_exhibitors()`), so moving a Prospect to Engaged shows it as staff left it.
9. **Relationship changes are logged** (`org_relationship`), but the detail shows only to people with the permission.
10. **The rename keeps file names and URLs** (`32-partner-orgs`, ADR 0004, the dated audit). Doc links meaning every Organization point at `/domain-words/#organization`; the account-kind links on four theme pages point at `#member`.
11. **The visitor message for table registration** changes to "Table registration is for employers and community organizations.", since it is about the account's kind, not the Partnership level.

## Review Focus

1. **An Organization with a Partnership level whose stored value is something else** (Prospect, Dormant, empty, `partner` with the level removed). Expect: it reads Partner while it has a level, Engaged after the level goes; staff can't pick Partner or override it. Tests in Tasks 2 and 3.
2. **A Prospect that staff tick Listed and In the Strip, with an Industry, and an Expo registration row in the database.** Expect: absent from the Employers and Community pages, the strip, `cic_site_data()`, its Industry page and the Expo's Exhibitors; present again after it becomes Engaged. Tests in Task 4.
3. **Someone without the permission** (an Administrator not ticked; the module off for someone ticked; a Member; signed out). Expect: no Relationship box, column, Settings › Permissions section or log detail; no `cic_relationship` / `relationship` in `/me`, `/me/org`, `cic_site_data()` or the page HTML. Tests in Tasks 1, 3 and 4.
4. **An existing site upgrading** with Organizations with and without a level, drafts and trashed ones. Expect: each gets `partner` or `engaged` once; the upgrade doesn't run again; nothing public changes. Tests in Task 2.
5. **A forged save** (no nonce, `partner` posted, `prospect` posted for an Organization with Members, an unknown value, a user without the permission posting the field). Expect: nothing changes for the forged ones; the stored value stays as it was. Tests in Task 3.

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/relationships/core.php` | Create | `cic_rel_on()`, `cic_rel_can()`, `cic_rel_set_permission()`. |
| `careers-industry-core/inc/relationships/relationship.php` | Create | `CIC_REL_VALUES`, `cic_rel_resolve()`, `cic_rel_clean_choice()`, `cic_org_relationship()`, `cic_org_is_prospect()`, `cic_rel_set()`, the meta hooks, the upgrade `cic_rel_upgrade()`. |
| `careers-industry-core/inc/relationships/admin.php` | Create | `cic_rel_settings_page()`, `cic_rel_perm_section()`, their `admin_init` handlers, the edit-screen box and its save, the list column. |
| `careers-industry-core/careers-industry-core.php` | Modify | Load the module; call `cic_rel_upgrade()` from `cic_activate()`. |
| `careers-industry-core/inc/admin-menu.php` | Modify | The Settings tab; staff wording (Task 6). |
| `careers-industry-core/inc/accounts/perms.php` | Modify | `cic_accounts_perms()` prints `cic_rel_perm_section()`. |
| `careers-industry-core/inc/accounts/core.php` | Modify | `CIC_LOG_ORG_ACTIONS`, `cic_log_label()`, the activity log's detail for `org_relationship`. |
| `careers-industry-core/inc/accounts/admin.php` | Modify | `cic_accounts_orgs()` column. |
| `careers-industry-core/inc/accounts/org-public.php`, `inc/pathway-pages.php`, `inc/expo/registrations.php` | Modify | Skip Prospects. |
| `careers-industry-core/inc/privacy.php` | Modify | `cic_rel_manage` in `CIC_PRIV_KEEP_META`. |
| `dev/checks.php` | Modify | The rules, run for real; source checks; widen the `CIC_LOG_ORG_ACTIONS` glob to `relationships/*.php`. |
| `tests/e2e/specs/41-relationships.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php` | Create / Modify | End to end, with helper routes. |
| `CONTEXT.md`, docs | Modify | Domain words, rename sweep, Codebase pages and facts. |

---

### Task 1: The module, its switch and the Manage relationships permission

**Model:** mid-tier.

**Files:**
- Create: `careers-industry-core/inc/relationships/core.php`, `careers-industry-core/inc/relationships/admin.php`
- Modify: `careers-industry-core/careers-industry-core.php` (load after the `accounts/` loop, ~:51; this task's loop lists only `core` and `admin`, and Task 2 inserts `relationship` between them), `inc/admin-menu.php` (`cic_settings_hub()`, ~:285: add the `relationships` tab after `perms`), `inc/accounts/perms.php` (`cic_accounts_perms()`: print `cic_rel_perm_section()` at the end), `inc/accounts/core.php` (`cic_log_label()`: `rel_switch`, `rel_permission`), `inc/privacy.php` (`CIC_PRIV_KEEP_META`)
- Test: `dev/checks.php`, `tests/e2e/specs/41-relationships.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Produces:
  - `cic_rel_on(): bool` — `get_option( 'cic_rel_on', '1' ) !== '0'`.
  - `cic_rel_can( int $uid = 0 ): bool` — `0` means the current user; true only when `cic_rel_on()`, `user_can( $uid, 'manage_options' )` and `get_user_meta( $uid, 'cic_rel_manage', true ) === '1'`.
  - `cic_rel_set_permission( int $uid, bool $give ): bool` — refuses (false) for a user without `manage_options`; writes or deletes `cic_rel_manage`; logs `rel_permission` only when it changed; returns whether it changed.
  - `cic_rel_settings_page(): void` and `cic_rel_perm_section(): void` (prints nothing when `! cic_rel_on()`), each with an `admin_init` handler that checks its nonce and `manage_options`, logs, and redirects back with the flash pattern the other Settings tabs use (`cic_flash_back()`).

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`, a new block "Relationships: the module and Manage relationships":
  - `careers-industry-core.php` loads `relationships/` after `accounts/` (`in_order()`), with the parts `core`, `relationship`, `admin` in that order.
  - `lift()` `cic_rel_on` and `cic_rel_can` with shim stand-ins for `get_option`, `user_can`, `get_user_meta`: missing option → on; `'0'` → off; ticked Administrator → true; ticked Administrator with module off → false; Administrator not ticked → false; ticked user without `manage_options` → false.
  - `cic_settings_hub()` has the `relationships` tab; `cic_accounts_perms()` calls `cic_rel_perm_section()`.
  - Both handlers check their nonce (`cic_rel_settings`, `cic_rel_perm`) and `manage_options` before writing (`fn_body` contains `check_admin_referer` / `wp_verify_nonce` before `update_option` / `cic_rel_set_permission`).
  - `cic_log_label()` has labels for `rel_switch` and `rel_permission`; `CIC_PRIV_KEEP_META` contains `cic_rel_manage`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks FAIL, the rest pass.
- [ ] **Step 3: Implement** the files and changes above, with the wording in Global Constraints.
- [ ] **Step 4: Run** `php dev/checks.php` and `vendor/bin/phpcs`. Expected: all pass.
- [ ] **Step 5: End to end.** Add helper routes to `ci-e2e.php`: `POST /ci-e2e/v1/rel-reset` (option `cic_rel_on` deleted, `cic_rel_manage` deleted from every user) and `GET /ci-e2e/v1/rel-state` (`{ on, managers: [user logins] }`). Create `41-relationships.spec.js`, test "the switch and the permission": the admin opens Settings › Relationships, sees the switch on; Settings › Permissions shows "Manage relationships" with the admin unticked; ticking and saving gives it (rel-state lists the admin; the activity log shows "Manage relationships changed"); turning the switch off hides the Permissions section; reset at the end. Run `npx playwright test --config tests/e2e/playwright.config.js 41-relationships` and `05-permissions`. Expected: pass.
- [ ] **Step 6: Docs.** Codebase pages for the new files (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/…`, following a sibling module's index page), facts for each new function, entries changed for `cic_settings_hub`, `cic_accounts_perms`, `cic_log_label`, `CIC_PRIV_KEEP_META`; the `05`/`41` spec pages as the coverage script asks; stamp; `npm run index && npm run coverage`.
- [ ] **Step 7: Commit** `feat(relationships): module switch and Manage relationships permission`.

### Task 2: Relationship on Organizations (rules, writer, hooks, upgrade)

**Model:** most capable (data model).

**Files:**
- Create: `careers-industry-core/inc/relationships/relationship.php`
- Modify: `careers-industry-core/careers-industry-core.php` (add `relationship` to the module's loop between `core` and `admin`; `cic_activate()` calls `cic_rel_upgrade()` after the seed), `inc/accounts/core.php` (`CIC_LOG_ORG_ACTIONS` gets `org_relationship`; `cic_log_label()`; the activity log screen shows an `org_relationship` row's detail only when `cic_rel_can()`)
- Test: `dev/checks.php` (also widen the `CIC_LOG_ORG_ACTIONS` source check, ~:2576, from `accounts/org*.php` to also scan `relationships/*.php`), `tests/e2e/specs/41-relationships.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: `cic_rel_can()` (Task 1).
- Produces:
  - `const CIC_REL_VALUES` (Global Constraints).
  - `cic_rel_resolve( string $stored, string $level ): string` — pure; the read rule.
  - `cic_rel_clean_choice( string $choice, string $level, int $members ): string` — pure; returns the value to store for a staff choice: `partner` when `$level` is non-empty; `''` (refuse, keep what is stored) for `partner`, unknown values, or `prospect` with `$members > 0`; otherwise the choice.
  - `cic_org_relationship( int $oid ): string` — `cic_rel_resolve( get_post_meta( $oid, 'cic_relationship', true ), get_post_meta( $oid, 'cic_org_level', true ) )`.
  - `cic_org_is_prospect( int $oid ): bool`.
  - `cic_rel_set( int $oid, string $value ): bool` — no-op (false) for a non-`ci_org` post, a value not in `CIC_REL_VALUES`, or an unchanged value; otherwise stores, logs `org_relationship` (`old → new`, the empty old shown as `none`), busts as in Global Constraints when `prospect` is entered or left; returns true.
  - Hooks: `added_post_meta`, `updated_post_meta`, `deleted_post_meta` for `cic_org_level` on a `ci_org` (level rules); `added_user_meta`, `updated_user_meta` for `cic_org` (Prospect → Engaged); `save_post_ci_org` at priority 20 stores `engaged` when nothing is stored (covers `cic_org_create()` and the screen without the permission; Task 3's box saves earlier).
  - `cic_rel_upgrade(): void` — when `get_option( 'cic_rel_v' )` is below 1: every `ci_org` of any status (including `trash`, `draft`) with no `cic_relationship` gets `partner` if it has a level, else `engaged` (written with `update_post_meta`, not logged one by one; one `cic_log( 'rel_upgrade', 0, "N organizations" )` with label "Relationships added to Organizations"); then `update_option( 'cic_rel_v', 1 )`. Runs on `plugins_loaded` priority 8 and from `cic_activate()`.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php` ("Relationships: the rules"), lifting the two pure functions and the constant:
  - `cic_rel_resolve`: (`''`, `''`) → `engaged`; (`prospect`, `''`) → `prospect`; (`dormant`, `''`) → `dormant`; (`partner`, `''`) → `engaged`; (`nonsense`, `''`) → `engaged`; (`prospect`, `Supporter`) → `partner`; (`dormant`, `Program Partner`) → `partner`; (`''`, `Studio Partner`) → `partner`.
  - `cic_rel_clean_choice`: (`dormant`, `''`, 0) → `dormant`; (`prospect`, `''`, 0) → `prospect`; (`prospect`, `''`, 2) → `''`; (`partner`, `''`, 0) → `''`; (`PROSPECT `, `''`, 0) → `''` (exact values only); (`engaged`, `Supporter`, 0) → `partner`.
  - Source checks: `cic_rel_set` calls `cic_log( 'org_relationship'`, `cic_bust_site_data` and `cic_snapshots_stale`; the meta hooks filter on `cic_org_level` / `cic_org`; `cic_rel_upgrade` is hooked on `plugins_loaded` with a version guard and called in `cic_activate()`; `CIC_LOG_ORG_ACTIONS` lists `org_relationship` and labels exist for `org_relationship` and `rel_upgrade`; `cic_relationship` appears in no file of `inc/site-data.php`, `inc/accounts/rest.php`, `inc/accounts/org-public.php`, `inc/accounts/orgs.php`, `inc/privacy.php`, `inc/emails.php`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks FAIL.
- [ ] **Step 3: Implement** `relationship.php` and the changes above.
- [ ] **Step 4: Run** `php dev/checks.php`, `vendor/bin/phpcs`. Expected: pass.
- [ ] **Step 5: End to end.** Helper routes: `POST /ci-e2e/v1/rel-org` (JSON `{ name, level?, relationship?, listed?, strip?, industry? }`: makes a published `ci_org` marked with meta `cic_e2e_rel` = 1, sets the fields with `update_post_meta` so the hooks run; returns `{ id }`), `GET /ci-e2e/v1/rel-org?id=` (`{ stored, relationship, level }`), `POST /ci-e2e/v1/rel-link` (`{ id, user }`: `cic_org_link()`), `POST /ci-e2e/v1/rel-upgrade` (`{ ids }`: deletes `cic_relationship` on those and `cic_rel_v`, runs `cic_rel_upgrade()`), and `rel-reset` also deletes every `cic_e2e_rel` post. Tests in `41`: "Partner follows the Partnership level" (level set → partner; removed → engaged; stored dormant + level → partner); "a Member joining a Prospect makes it Engaged" (and a Dormant one stays Dormant); "the upgrade gives every Organization a Relationship once" (one with a level, one without, one in the trash; a second run changes nothing). Run spec 41 and `32-partner-orgs`. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `relationship.php`; changed entries for `CIC_LOG_ORG_ACTIONS`, `cic_log_label`, the activity log screen, `cic_activate`; stamp; index and coverage.
- [ ] **Step 7: Commit** `feat(relationships): Relationship on Organizations`.

### Task 3: Relationship on the staff screens

**Model:** mid-tier.

**Files:**
- Modify: `careers-industry-core/inc/relationships/admin.php` (the box and its save, the column), `inc/accounts/admin.php` (`cic_accounts_orgs()`, ~:937: a "Relationship" column, printed only when `cic_rel_can()`)
- Test: `dev/checks.php`, `tests/e2e/specs/41-relationships.spec.js`

**Interfaces:**
- Consumes: `cic_rel_can()`, `cic_org_relationship()`, `cic_rel_clean_choice()`, `cic_rel_set()`, `cic_org_members()` (existing, `orgs.php:116`).
- Produces: `cic_rel_box( WP_Post $post ): void`, added on `add_meta_boxes_ci_org` only when `cic_rel_can()` (side context); `cic_rel_box_save( int $post_id ): void` on `save_post_ci_org` priority 5: needs the nonce, `cic_rel_can()`, not an autosave or revision; stores `cic_rel_clean_choice( $posted, $level_after_save, count( members ) )` through `cic_rel_set()` when non-empty. The level after save is the posted `cic_org_level` when the main box's nonce is present (the main save runs at priority 10), else the stored one.

- [ ] **Step 1: Write the failing checks:** the box is added only behind `cic_rel_can()`; the save checks `cic_rel_nonce` / `cic_rel_save`, `cic_rel_can()` and `DOING_AUTOSAVE` before `cic_rel_set`, and runs at priority 5; `cic_accounts_orgs()` prints the column only behind `cic_rel_can()`; output uses `esc_html` / `selected()`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement** with the wording in Global Constraints.
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end** in `41`: "staff with the permission set Relationship" — give the admin the permission; Add organization with Prospect selected → stored `prospect`; the list shows "Relationship" with "Prospect"; an Organization with a level shows the Partner line and no select; one with a Member has no Prospect option. "Without the permission there is no Relationship" — without it (and with it but the module off): no box, no column, the activity log row for `org_relationship` has no detail. "Forged saves change nothing" — post the edit form with `cic_relationship=partner`, then `prospect` on an Organization with a Member, then any value without the permission: stored value unchanged (use the existing `nonce` helper route to build the request as the spec 35 does). Run spec 41 and 32. Expected: pass.
- [ ] **Step 6: Docs.** Entries for the box, the save and `cic_accounts_orgs`; stamp; index and coverage.
- [ ] **Step 7: Commit** `feat(relationships): Relationship on the Organization screens`.

### Task 4: Prospects never public

**Model:** mid-tier.

**Files:**
- Modify: `careers-industry-core/inc/accounts/org-public.php` (`cic_org_public_lists()`, ~:334: skip a Prospect before both the strip and the lists), `inc/pathway-pages.php` (~:470: skip a Prospect in the Industry loop), `inc/expo/registrations.php` (`cic_expo_exhibitors()`, ~:543: skip a Prospect)
- Test: `dev/checks.php`, `tests/e2e/specs/41-relationships.spec.js`

**Interfaces:**
- Consumes: `cic_org_is_prospect()` (Task 2). Each call is guarded with `function_exists( 'cic_org_is_prospect' )` only if the lifted function in `dev/checks.php` needs it; otherwise call it directly.

- [ ] **Step 1: Write the failing checks:** each of the three functions calls `cic_org_is_prospect`; where `cic_org_public_lists` is already lifted in `dev/checks.php` (~:1084), extend its run with a stand-in where one of the orgs is a Prospect that is Listed and In the Strip and assert it is in neither the strip nor the lists, while the others are unchanged.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end** in `41`, test "a Prospect is on no public page": make an Organization (rel-org) Listed, In the Strip, with an Industry and a confirmed Table Registration at the current Expo (reuse the expo helper routes of spec 24 for the registration), as Prospect. Signed out, its name is absent from the Employers page, the Community page, the home strip, its Industry's page, the Expo page's Exhibitors and `GET /ci/v1/site` (or the route that serves `cic_site_data()`; find it in `site-data.php`); the HTML of each page and `/me` and `/me/org` for a Member of another Organization contain neither `cic_relationship` nor `"relationship"`. Then set it Engaged through `rel-org`'s update and check it appears on the Employers page and in the strip. Run spec 41, `32-partner-orgs`, `24-expo-registrations`, `25-expo-pages`, `39-pathway-pages`. Expected: pass, and the existing specs unchanged.
- [ ] **Step 6: Docs.** The three functions' entries and walkthroughs say Prospects are skipped; their facts; stamp; index and coverage.
- [ ] **Step 7: Commit** `feat(relationships): keep Prospects off the public pages`.

### Task 5: The domain words

**Model:** most capable (wording that later phases follow).

**Files:**
- Modify: `CONTEXT.md`; `docs/site/src/lib/domain-words.mjs` (comments :1, :210); `docs/site/tests/e2e/domain-words.spec.mjs` (:10, :20-22), `docs/site/tests/unit/domain-words.test.mjs` (:113); `AGENTS.md` (:7); `docs/site/WRITING.md` (:9, :32, :58); `README.md` (:8); `careers-industry/README.md` (:14, :44); `careers-industry-core/README.md` (:103, :106, :202-221); `tests/e2e/README.md` (:15); `docs/developing.md` (:149, :157); `docs/editing.md` (:161-216, :296).

- [ ] **Step 1: CONTEXT.md, "Partners and alumni"** (rename the section "Organizations, partners and alumni"):
  - New first entry **Organization**: "A company (employer) or nonprofit or public body (community) the program has any relationship with, from first contact on, kept as one record for life whether or not anyone from it holds an account. Its Members manage it equally." _Avoid_: company, employer (on its own), org, partner logo, Employers entry, partner (for every Organization).
  - **Relationship**: "Where things stand with an Organization: Prospect, Engaged, Partner or Dormant. Staff choose it, except Partner, which an Organization is exactly while it has a Partnership level. Seen only by staff given Manage relationships." _Avoid_: status, stage, tier.
  - **Prospect**: "An Organization the program hopes to work with but hasn't yet. Never shown on the site, and never has Members: a Member joining makes it Engaged." _Avoid_: lead.
  - **Partner Organization** (narrowed): "An Organization whose Relationship is Partner, which it is exactly while it has a Partnership level." _Avoid_: partner (for every Organization).
  - **Member**: "A person with an account who belongs to an Organization." _Avoid_: rep, contact (a Contact is the staff record about a person; a Member is a kind of account), employee.
  - **Partnership level**: "Supporter, Studio Partner or Program Partner: an Organization's year-round partnership with the program, set by staff. Having one makes it a Partner Organization." _Avoid_: tier, sponsorship level.
  - **Listed**, **In the Strip**, **Table Registration**, **Exhibitor**, **Industry** (:20, :24, :80, :84, :214): "Partner Organization" → "Organization"; Listed and In the Strip add "A Prospect is never shown, even when Listed or In the Strip."
  - Add the brief's other new words now, as the brief's Domain words table asks of phase 2, with its meanings and nothing about which phase builds them: **Contact** ("A person the program has a relationship with, who may or may not have an account. Staff-only." _Avoid_: lead, person record) and **Touchpoint** ("One logged interaction with an Organization or Contact: date, kind, summary. Staff-only." _Avoid_: interaction, activity) in this section; **Staff task** ("A to-do for a staff member, optionally attached to an Event, Organization or Contact, with a due date and reminders." _Avoid_: todo, reminder) and **Event plan** / **Plan template** ("An Event's or Expo's editable list of steps, and the reusable list it's copied from." _Avoid_: checklist, runbook) in "Events".
  - Manage relationships is a permission name, not a domain word: it is mentioned only inside Relationship.
  - "## Distinctions" (:285): "describes a partner's year-round relationship" → "describes an Organization's year-round partnership"; add a bullet: "**Relationship** is staff's view of where things stand with an Organization; **Partnership level** is the year-round partnership it has. Partner is the Relationship of exactly the Organizations with a level."
- [ ] **Step 2: Domain-words site tests.** The page is built from CONTEXT.md, so `#organization` now exists and `#partner-organization` holds the narrowed entry. Change `domain-words.spec.mjs` to check `h3#organization` reads "Organization" and to click through `#organization`; keep one assertion that `#partner-organization` exists. Change the unit test example to `domainWordHref('Organization')` → `'/domain-words/#organization'` and keep a second for `'Partner Organization'`. Fix the two comments in `domain-words.mjs`.
- [ ] **Step 3: Repository prose** in the files listed: every "Partner Organization(s)" meaning any record → "Organization(s)" (the inventory found no use of the narrow meaning). Keep ADR 0004 and `docs/audit-2026-11-22.md` unchanged. In `AGENTS.md` and `WRITING.md`, the example lists of domain words say "Organization".
- [ ] **Step 4: Run** `cd docs/site && npx vitest run tests/unit/domain-words.test.mjs` and `npm run build` then `npx playwright test tests/e2e/domain-words.spec.mjs`. Expected: pass. Run `npm run index && npm run coverage`.
- [ ] **Step 5: Commit** `docs: Organization, Relationship and Prospect as domain words`.

### Task 6: The rename in the plugin and the tests

**Model:** mid-tier.

**Files** (from the inventory; all mean every Organization):
- `careers-industry-core/careers-industry-core.php:71`; `inc/accounts/core.php:333`; `inc/accounts/org-move.php:4, :138, :333`; `inc/accounts/org-public.php:3, :118, :153, :160`; `inc/accounts/orgs.php:20-21` (labels); `inc/accounts/reports.php:459` ("Partner organizations with an approved member" → "Organizations with an approved member"); `inc/admin-menu.php:432, :452, :453` (row link "Organizations"); `inc/collections.php:3, :421`; `inc/expo/registrations.php:305` (the visitor message, Global Constraints); `inc/helpers.php:259`; `inc/pathway-pages.php:408`; `inc/site-data.php:103`.
- `dev/checks.php:124, :1013, :1084, :1089`; `tests/e2e/mu-plugins/ci-e2e.php:2166, :2983`; `tests/e2e/shard.sh:6`; `tests/e2e/specs/05-permissions.spec.js:5` (test title "Editors can’t read inquiries or Organizations; Administrators can"); `tests/e2e/specs/32-partner-orgs.spec.js:1, :310, :815` (the link name becomes "Organizations").
- The docs that quote a changed string: `docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx:108`, `inc/accounts/orgs.mdx:54`, the `05-permissions` and `32-partner-orgs/moving-old-lists.mdx:87` spec pages, `code-notes.json:1858` (the reports label; restamp with `npm run stamp-notes -- <id>`).

- [ ] **Step 1:** Grep the specs for each changed string (`grep -rn "partner organizations\|Partner organizations" tests/ careers-industry/`), then change the strings, comments and test assertions together.
- [ ] **Step 2: Run** `php dev/checks.php`, `vendor/bin/phpcs`, `node tools/site-text.js --check`, and end to end `05-permissions`, `24-expo-registrations`, `25-expo-pages`, `32-partner-orgs`. Expected: pass.
- [ ] **Step 3: Docs** for the strings and comments changed (as listed), stamp, index and coverage.
- [ ] **Step 4: Commit** `refactor: call the ci_org record an Organization`.

### Task 7: The rename in the plugin's Codebase pages

**Model:** mid-tier.

**Files:** every hit under `docs/site/src/content/docs/codebase/careers-industry-core/` (118 lines in 41 files; list with `grep -rln "Partner Organi" docs/site/src/content/docs/codebase/careers-industry-core`).

- [ ] **Step 1:** In each line, "Partner Organization(s)" meaning any record → "Organization(s)", and its link `/domain-words/#partner-organization` → `/domain-words/#organization`. Keep `32-partner-orgs` file names and URLs. Reword where the sentence then reads badly; don't change facts.
- [ ] **Step 2: Verify** `grep -rn "Partner Organi" docs/site/src/content/docs/codebase/careers-industry-core` lists only lines that are file names or URLs. Run `npm run index && npm run coverage` (prose edits shouldn't make anything stale; stamp any page it reports), and `npm run build` (the links validator).
- [ ] **Step 3: Commit** `docs: Organization in the plugin's Codebase pages`.

### Task 8: The rename in the rest of the docs site

**Model:** mid-tier.

**Files:** `docs/site/src/content/docs/codebase/careers-industry/` (16 A lines; the four C lines in `assets/js/account/partner-sign-in.mdx:18`, `partner-tabs.mdx:18`, `join.mdx:18`, `partner-overview.mdx:18` link to `#member`), `codebase/checking-and-shipping/` (133 lines; the page title "The Expo and Partner Organizations" → "The Expo and Organizations", "Routes: Partner Organizations, Pathways and Career Interests" → "Routes: Organizations, Pathways and Career Interests", with every link text that quotes them), `learn/`, `contributing/components.mdx`, `domain-words/index.mdx`, `glossary/index.mdx`, `start-here.mdx`, `docs/site/src/data/facts/**` (prose only; slugs stay), `docs/site/src/data/code-notes.json` (`:1328`).

- [ ] **Step 1:** As Task 7. Where a Learn quiz's question or answer changes, keep its answer key right.
- [ ] **Step 2: Verify** `grep -rni "partner organi" docs/site/src CONTEXT.md AGENTS.md README.md careers-industry careers-industry-core dev tests docs/*.md docs/adr` lists only file names, URLs, the narrowed CONTEXT.md entry and its links, ADR 0004 and the dated audit. Run `npm run index && npm run coverage`, stamp what it reports (`npm run stamp-notes -- <id>` for notes), `npm run build`, `npm run test`.
- [ ] **Step 3: Commit** `docs: Organization across the docs site`.

### Task 9: Documentation close-out and the full run

**Model:** mid-tier.

- [ ] **Step 1:** `cd docs/site && npm run index && npm run coverage` until nothing is missing, orphan or stale.
- [ ] **Step 2: Prose sweep** (AGENTS.md step 3) for every changed function (`cic_org_public_lists`, `cic_expo_exhibitors`, the Industry loop, `cic_settings_hub`, `cic_accounts_perms`, `cic_accounts_orgs`, `cic_log_label`, `cic_activate`) and for the behaviours (Prospects hidden; Relationship; the permission): overviews, other entries, tours, lessons, quizzes, `docs/*.md`, READMEs, `CONTEXT.md`. Add to `docs/developing.md` a section "### Relationships module (phase 2)" (files, option, user meta, post meta, the rules, the log actions, spec 41 and its helper routes), to `docs/editing.md` a short staff section "Relationship and Prospects" (where the switch is, how to give Manage relationships, what Prospect hides), and to `careers-industry-core/README.md` a line for the module. Add `41-relationships` to `tests/e2e/README.md`.
- [ ] **Step 3:** `npm run agents`, commit `docs/agents/`. `npm run check` passes.
- [ ] **Step 4:** `php dev/checks.php`, `vendor/bin/phpcs`, `node tools/site-text.js --check`, `python3 tools/patterns.py --check`, `node tools/prune-sections.js --check` (after `npm ci`), and the full end-to-end suite (all four shards, `bash tests/e2e/shard.sh`, or `npm run e2e`). Expected: all pass; report any failure with its output.
- [ ] **Step 5: Commit** `docs: close out relationships phase 2`.
