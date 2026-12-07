# Relationships phase 5: Import and export. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff with Manage relationships import Organizations, Contacts and touchpoints from CSV files, see a preview (added, updated, skipped, problems) before anything saves, and export each kind in the same columns. A downloadable template and a documented column guide per kind let Claude fill a file from a chat. An exported file re-imports with zero changes, a second import of the same file changes nothing, and nothing an import does deletes a record.

**Architecture:**
- Two new files in `careers-industry-core/inc/relationships/`: `csv.php` (pure: the column guide, reading and writing CSV, cell rules, the fill-or-overwrite merge) and `import.php` (a record's values in column form, export, the import plan and applying it). Both run their pure parts for real in `dev/checks.php`.
- One function, `cic_imp_values( $kind, $id )`, gives a record's values as the columns name them. Export writes it and the import compares against it, so the two can't drift: that is what makes a round trip change nothing.
- The import is stateless: the browser reads the file and posts its text. `POST rel/import/preview` plans and returns the plan with a token; `POST rel/import` plans again, refuses if the token differs (something changed since the preview), then writes through phase 2 to 4's writers (`cic_org_create()`, `cic_rel_org_save()`, `cic_rel_contact_save()`, `cic_tp_add()`), so every existing rule holds.
- The screen is a third tab, "Import and export", on the Relationships page, drawn by a new script `relationships-import.js`.

**Tech Stack:** PHP (plugin `careers-industry-core`), vanilla JS and CSS in `careers-industry-core/assets/`, `dev/checks.php` with `dev/wp_shim.php` (`lift()`, `js_fn_src()`, `js_run()`), Playwright in Docker (`tests/e2e`), the Learn docs site (`docs/site`).

**Spec:** [`docs/superpowers/specs/2026-12-06-relationships-design.md`](../specs/2026-12-06-relationships-design.md), "Import and export", phase 5 and Global constraints. Progress log: [`2026-12-06-relationships-progress.md`](../specs/2026-12-06-relationships-progress.md) (read phase 4's "For the next phase").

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
  - The module loop in `careers-industry-core.php` becomes `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' ]`. Task 1 adds `csv`, Task 2 `import`. Update both checks that pin the loop (`dev/checks.php` ~3704 and ~4264) and `inc/relationships/index.mdx`.
  - Kinds (the `kind` value everywhere): `orgs`, `contacts`, `touchpoints`, in that order. Labels "Organizations", "Contacts", "Touchpoints". Phase 6 adds `tasks`.
  - Columns, in this order (the header row of the template and of the export; `*` is required in an import file):
    - `orgs`: `id`, `name`*, `type`, `relationship`, `website`, `location`, `domains`.
    - `contacts`: `id`, `name`*, `email`, `phone`, `linkedin`, `title`, `organization`, `past_organizations`, `tags`, `alumni`, `class_year`, `degree`, `street`, `city`, `region`, `postcode`, `country`.
    - `touchpoints`: `id`, `date`*, `kind`*, `summary`*, `organization`, `contact`.
  - Each column's guide entry is `[ 'meaning' => …, 'allowed' => … ]` with this wording (the Learn page and `docs/editing.md` copy it):
    - `id`: "The record's number on this site. Leave it empty for a new record." / "A number from an export, or empty."
    - orgs `name`: "The Organization's name." / "Text. Required."
    - `type`: "Employer or community organization. Used only when the import adds the Organization." / "employer or community. Empty means employer."
    - `relationship`: "Where things stand." / "Prospect, Engaged or Dormant. Partner comes from a Partnership level and can't be set here. Empty means Prospect for a new Organization."
    - `website`: "The Organization's website." / "A web address, such as https://example.com."
    - `location`: "City and state, or where it is." / "Text, up to 100 characters."
    - `domains`: "Email domains its people use. Used to match the Organization." / "Domains separated by semicolons, such as acme.com; acme.co.uk."
    - contacts `name`: "The person's full name." / "Text. Required."
    - `email`: "Their email. Used to match the Contact." / "One email address."
    - `phone`: "Their phone number." / "Text, up to 40 characters."
    - `linkedin`: "Their LinkedIn profile." / "A linkedin.com address."
    - `title`: "Their job title." / "Text, up to 120 characters."
    - contacts `organization`: "Where they work now." / "An Organization's exact name on this site, or empty."
    - `past_organizations`: "Where they worked before." / "Exact Organization names separated by semicolons."
    - `tags`: "Roles and groups, such as Advisory committee." / "Tags separated by semicolons."
    - `alumni`: "Whether the person is an alum. An alum needs a class year." / "yes or no. Empty means no."
    - `class_year`: "The year they graduated." / "A four-digit year from 1950 to this year."
    - `degree`: "The program they graduated from." / "gd, id or other (or Graphic Design, Industrial Design, Other)."
    - `street`, `city`, `region`, `postcode`, `country`: "Their mailing address: street." (and "…: city.", "…: state or region.", "…: ZIP or postal code.", "…: country.") / "Text, up to 120 characters."
    - touchpoints `date`: "The day it happened." / "A date such as 2026-12-07 (or 12/7/2026), no later than today."
    - `kind`: "What kind of touchpoint it was." / every `CIC_TP_KINDS` label, comma-separated, ending "(or their keys, such as studio_visit)."
    - `summary`: "What happened, in a line or two." / "Text, up to 2,000 characters. Required."
    - touchpoints `organization`: "The Organization it was with." / "An Organization's exact name on this site. Give this, a contact or both."
    - `contact`: "The Contact it was with." / "The Contact's email, or their exact name if they have no email."
  - Files:
    - `careers-industry-core/inc/relationships/csv.php` (Task 1), `careers-industry-core/inc/relationships/import.php` (Tasks 2 and 3).
    - `careers-industry-core/assets/relationships-import.js` (Task 4), script handle `cic-relationships-import`, depending on `cic-relationships`, versioned with `CIC_VERSION`, enqueued in `cic_rel_page_assets()` after the panel script. Styles go in the existing `relationships.css`.
    - End to end: `tests/e2e/specs/44-relationships-import.spec.js`, with helper routes `imp-reset`, `imp-count` and `imp-log` in `tests/e2e/mu-plugins/ci-e2e.php`.
  - REST routes (in `rest.php`'s `cic_rel_rest_routes()`, permission `cic_rel_rest_can`, every answer through `cic_rel_private()`, args through `cic_rel_args()`; update the check that counts `'args'` lines, now 10, to 13):
    - `GET /rel/export` with `kind` → `{ kind, filename, rows, csv }`. `filename` is `{kind label lowercased}-{Y-m-d}.csv` (`organizations-2026-12-07.csv`); `rows` the number of records.
    - `POST /rel/import/preview` with `kind`, `csv`, `overwrite` (integer 0 or 1) → the plan.
    - `POST /rel/import` with `kind`, `csv`, `overwrite`, `token`, `name` (the file's name) → the result.
    - Refusals: `cic_bad( 'Not imported. Check the fields marked below.', [ 'kind' => 'Choose what the file holds: Organizations, Contacts or Touchpoints.' ] )`; a CSV over 3,000,000 bytes or with more than 2,000 data rows: `fields.csv` "That file is too big. Split it into files of 2,000 rows or fewer."; a CSV that can't be read, or with a required column missing: `fields.csv` with the reader's message; a token that doesn't match: 409 `cic_rel_import_changed` "Something changed since the preview. Check the new preview, then import."
  - The plan (preview) and the result share one shape:
    ```
    { kind, overwrite: bool, token, counts: { added, updated, skipped, problems },
      notes: [ string ],            // file-level: ignored columns, the encoding fixed, rows over the limit…
      rows: [ { row: int,           // the spreadsheet row number: the header is row 1
                status: 'added'|'updated'|'skipped'|'problem',
                id: int,            // the matched record, or the new one after an import; 0 before
                name: string,       // the record's name; for a touchpoint "{Y-m-d} · {Kind label}"
                matched: 'id'|'domain'|'name'|'email'|'same'|'',
                changes: [ { column, from, to } ],
                kept: [ column ],   // differing values left alone (no Overwrite, or the account owns them)
                problems: [ string ] } ] }
    ```
    The result adds `logged: true`. `token` is `md5( kind . overwrite . wp_json_encode( rows ) )` over the plan's rows.
  - Activity log actions, subject 0, both added to `CIC_LOG_REL_ACTIONS` (update the check that pins it exactly), with labels and the activity log's Filter list:
    - `rel_import`, label "Relationships imported", detail `"{Kind label}, {name}: {a} added, {u} updated, {s} skipped, {p} with problems"` plus `", overwriting"` when Overwrite was selected.
    - `rel_export`, label "Relationships exported", detail `"{Kind label}: {n} rows"`.
  - `window.cicRel` gains one key, `io`: `{ kinds: { orgs: 'Organizations', … }, columns: cic_imp_columns() }` (update the check that counts the config keys, now 9, to 10).
- Each task's end-to-end tests run against the test site at http://localhost:8888 started from this worktree. If it isn't up: start Docker detached (`setsid -f sh -c 'dockerd > /tmp/dockerd.log 2>&1'`), then `npm run e2e:start`. Commit work early: a container restart loses uncommitted work.
- Every task updates the docs for exactly what it changed: page entries and walkthrough steps under `docs/site/src/content/docs/codebase/`, facts in `docs/site/src/data/facts/`, then from `docs/site/` `node scripts/stamp.mjs <page.mdx>` for each page touched, `npm run index && npm run coverage` with nothing missing, orphan or stale for its files, and `npm run build`. Copy sibling pages for shape (`inc/relationships/touchpoints.mdx`, `assets/relationships-js.mdx`). The task reviewer checks this.
- PHPCS: `vendor/bin/phpcs` on changed PHP (if `phpcs -i` doesn't list WordPress, run `vendor/bin/phpcs --config-set installed_paths ../../wp-coding-standards/wpcs,../../phpcsstandards/phpcsutils,../../phpcsstandards/phpcsextra` once).
- Don't change `VERSION`. Commit messages follow the repository's style (`feat(relationships): …`, `docs: …`).

## Rulings (to go in the progress log)

1. **Three kinds now, tasks in phase 6.** The brief lists a staff tasks template "used from phase 6 on", and phase 6 says "Add tasks to the import template". There is no task record yet, so phase 5 ships Organizations, Contacts and touchpoints, and `cic_imp_columns()` is the one place phase 6 adds `tasks`.
2. **An `id` column comes first in every kind.** An export writes each record's ID; an import matches by it before anything else, then as the brief says (Organizations by email domain, then exact name; Contacts by email). It makes a round trip exact even for records with no domain or no email. An `id` that isn't a live record of that kind is a problem ("No Organization has id 12 here. Leave id empty to add it."). Claude leaves it empty when filling a template.
3. **Matching details.** A name matches with case and extra spaces ignored. A row that matches more than one record ("matches 2 Organizations by name") is a problem. Records in the Trash are never matched, updated or restored; a Contact email held by a Contact in the Trash is a problem, as phase 3's duplicate rule already says. A Contact row with no email matches a Contact with the same name and no email. A touchpoint has no natural key: a row matches by `id`, or by being the same as an existing touchpoint (same date, kind, Organization, Contact and summary), and is then skipped.
4. **Fill or overwrite, field by field.** Without Overwrite, a value is written only where the record's field is empty; differing values are listed as kept. With Overwrite, differing values replace the record's. **An empty cell never changes anything, Overwrite or not**, and a missing column is the same as empty cells, so a partial file can't clear data. Lists (domains, tags, past Organizations) compare as sets, ignoring case and order.
5. **Touchpoints are only ever added.** A matched touchpoint is skipped, whatever Overwrite says. There's no touchpoint editing anywhere yet. An imported touchpoint is about exactly what its row names: the Contact's current Organization isn't filled in (unlike the panel), so a second import finds it the same. The date is required (an empty date would be "today", which changes daily).
6. **What an import doesn't touch on an Organization:** Partnership level, Listed, In the Strip, summary and logo aren't columns, following phase 4's ruling 10 (public changes are made where their effect is explained). `type` is used only when the import adds the Organization; a differing type on an existing one is listed as kept. A new Organization is a Prospect unless its row says Engaged or Dormant, so nothing an import adds is public. "Partner" in a row is accepted only when it's already what the Partnership level makes it. `cic_org_create()` logs `org_created`, and the Relationship it writes after logs `org_relationship` "none → engaged" and then "engaged → prospect" (phase 2 ruling 20's known double row).
7. **Connected Contacts.** The fields the account owns (`cic_contact_locked()`) are never written; differing values are listed as kept, and the row counts as skipped if nothing else changes. An export writes the account's values, so a round trip finds them the same.
8. **Alumni rows.** The `alumni` column (yes or no) isn't stored: an export writes "yes" for a Contact with a class year. A row with `alumni` yes and no class year is refused ("Alumni rows need a class year."); a future class year is refused by phase 3's rule. A degree without `alumni` yes isn't an alumni row, so a Contact saved with a degree and no class year still round-trips.
9. **Lists in a cell are separated by semicolons**, because Organization names can contain commas. Tags and domains also accept commas.
10. **What files the import reads.** UTF-8 with or without a byte-order mark; a file that isn't valid UTF-8 is read as Windows-1252 (Excel's "CSV" without UTF-8) and a note says so. The delimiter is the one the header row uses (comma, semicolon or tab). Quoted cells can hold commas, quotes and line breaks. Blank rows are ignored. Column names ignore case, spaces and hyphens; unknown columns are ignored with a note. Dates may be written 2026-12-07 or 12/7/2026 (US order). Kinds, degrees and Relationships accept the key or the label.
11. **Formulas.** Exports go through `cic_csv_safe()`, so a cell starting with `= + - @`, a tab or a return gets a `'` in front. The import removes that `'` again, so a phone number such as `+1 217-555-0100` round-trips.
12. **Limits.** 2,000 data rows and 3 MB per file; staff split bigger files. The preview and the import each plan the whole file in one request.
13. **Preview, then import, with a token.** Nothing is stored between the two requests. The import plans again and refuses with 409 if the plan differs from the preview's, so what staff saw is what is written. A row refused when written (a rule the plan couldn't see) becomes a problem in the result; rows before it stay written.
14. **Both imports and exports are logged** (`rel_import`, `rel_export`), in `CIC_LOG_REL_ACTIONS`, so the detail is staff-only and out of the privacy export. The brief asks only for imports; an export of staff-only records is worth a line too.
15. **The column guide is shown on the screen** (from `cic_imp_columns()`, the same source as the template) **and copied into `docs/editing.md`**; a check keeps the two in step. The template download is the header row only, so it imports as an empty file.
16. **The screen is a third tab on the Relationships page**, as phase 4 asked ("add staff screens to the Relationships page"), not a new WordPress screen.
17. **The plan went straight to execution without a plan-review pause,** as phases 2 to 4 did. Joey reviews the plan in the pull request.

## Review Focus

1. **A file saved by Excel**: a byte-order mark, CRLF line endings, semicolons as the delimiter, an accented name in Windows-1252, dates as 12/7/2026, `'+1 217…` phone cells, a cell with a line break inside quotes. Expect every value read as written. Tests in Task 1 (`cic_csv_parse`, `cic_imp_date`, `cic_csv_unsafe`) and one end-to-end file in Task 3.
2. **Empty cells and missing columns with Overwrite selected.** Expect nothing cleared: a file with only `name` and `website` changes only websites. Test in Task 3.
3. **A file that contradicts itself or the site**: two rows for the same email; a name shared by two Organizations; a domain on one Organization and a name on another. Expect those rows as problems, nothing written for them, the other rows fine. Tests in Task 3.
4. **A connected Contact's row with a different name or email.** Expect the account's values kept, listed as kept, and the row skipped. Test in Task 3.
5. **Formulas and markup in values** (`=HYPERLINK("x")`, `<img src=x onerror=alert(1)>`): expect the export to put `'` before the formula, the re-import to find it unchanged, and the preview table to show both as text. Tests in Task 2 (export) and Task 4 (screen).

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/relationships/csv.php` | Create | Column guide, CSV read/write, cell rules, merge. Pure. |
| `careers-industry-core/inc/relationships/import.php` | Create | Record values, export, the plan, applying it, logging. |
| `careers-industry-core/inc/relationships/rest.php` | Modify | Three routes. |
| `careers-industry-core/inc/relationships/page.php` | Modify | The third tab and its panel, the script, `io` config. |
| `careers-industry-core/assets/relationships-import.js` | Create | The tab: column guide, template, preview, import, export. |
| `careers-industry-core/assets/relationships.js`, `relationships.css` | Modify | The tab switch; styles. |
| `careers-industry-core/careers-industry-core.php` | Modify | The module loop. |
| `careers-industry-core/inc/accounts/core.php`, `inc/accounts/admin.php` | Modify | Log constants, labels, Filter list. |
| `dev/checks.php` | Modify | Rules run for real; source checks. |
| `tests/e2e/specs/44-relationships-import.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php` | Create / Modify | End to end and helper routes. |
| Docs | Modify | Codebase pages and facts, `docs/developing.md`, `docs/editing.md`, READMEs, `docs/agents/`. |

---

### Task 1: Reading and writing CSV (pure)

**Model:** mid-tier.

**Files:**
- Create: `careers-industry-core/inc/relationships/csv.php`
- Modify: `careers-industry-core/careers-industry-core.php` (loop with `csv` after `touchpoints`)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_csv_safe()` (`inc/helpers.php`), `CIC_TP_KINDS`, `CIC_ACCT_MAJORS`, `CIC_REL_VALUES`.
- Produces (all pure, no WordPress calls except where noted):
  - `const CIC_IMP_KINDS = [ 'orgs' => 'Organizations', 'contacts' => 'Contacts', 'touchpoints' => 'Touchpoints' ]`; `const CIC_IMP_MAX_ROWS = 2000`; `const CIC_IMP_MAX_BYTES = 3000000`.
  - `cic_imp_columns(): array`: `kind => [ column => [ 'meaning' => string, 'allowed' => string, 'required' => bool ] ]`, columns and wording as fixed above.
  - `cic_csv_parse( string $text ): array`: `[ $rows, $notes, $error ]`. `$rows` is `[ spreadsheet row number => list of cell strings ]` with row 1 the header and blank rows left out; `$notes` holds "The file wasn't saved as UTF-8, so it was read as Windows-1252. Check accented letters in the preview." when that happened; `$error` is '' or "That file can't be read as CSV. Save it as CSV UTF-8 and try again." (no header row, or the text empty). Strips a BOM; delimiter from the header row (the most frequent of `,` `;` tab outside quotes, comma on a tie); quotes, doubled quotes, line breaks in quotes; CRLF, LF or CR; every cell through `cic_csv_unsafe()` and `trim()`. Use `fgetcsv()` on a `php://temp` stream with escape `''`.
  - `cic_csv_unsafe( string $c ): string`: removes one leading `'` when the next character is `=`, `+`, `-`, `@`, a tab or a return.
  - `cic_csv_write( array $rows ): string`: a BOM, then each row through `cic_csv_safe()` per cell, quoted where needed, lines ending CRLF.
  - `cic_imp_header( string $kind, array $header ): array`: `[ $map (cell index => column), $unknown (names as written), $missing (required columns not there) ]`. Names are lowercased, with spaces and hyphens turned into underscores; a repeated column keeps the first.
  - `cic_imp_list( string $cell, bool $commas ): array`: split on `;` (and `,` when `$commas`), trimmed, empties and case-insensitive repeats dropped.
  - `cic_imp_flag( string $cell ): ?bool`: `yes y true 1` → true, `no n false 0` and '' → false, anything else null.
  - `cic_imp_date( string $cell ): string`: `Y-m-d` stays; `n/j/Y` or `n/j/y` (2000s) becomes `Y-m-d`; anything else is returned unchanged for `cic_tp_clean()` to refuse.
  - `cic_imp_choice( string $cell, array $options ): string`: the key whose key or label equals the cell, ignoring case and treating spaces and underscores alike; '' when none.
  - `cic_imp_name_key( string $name ): string`: lowercased, inner whitespace collapsed, trimmed.
  - `cic_imp_merge( array $current, array $incoming, bool $overwrite, array $lists ): array`: `[ $changes, $kept ]`. For each incoming column with a non-empty value: equal to current (lists in `$lists` compared as case-insensitive sets, other values as strings) → nothing; current empty → change; else overwrite → change, otherwise kept. `$changes` is `[ column => [ 'from' => current, 'to' => incoming ] ]`, `$kept` a list of columns. Values are strings; list columns hold `; `-joined strings.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`, a block "Relationships: CSV". Lift every function above and define the constants. Assertions:
  - `cic_csv_parse( "\xEF\xBB\xBFname,website\r\nAcme,https://acme.com\r\n\r\n\"Smith, Jones\",\"line1\nline2\"\r\n" )` gives rows `[1=>['name','website'], 2=>['Acme','https://acme.com'], 4=>['Smith, Jones',"line1\nline2"]]`, no notes, no error.
  - A semicolon header `name;email` with row `Dana;dana@acme.com` splits on `;`; a tab header splits on tabs.
  - `"name\nJos\xE9"` (Windows-1252) gives `José` and the UTF-8 note.
  - `"name\n'+1 217-555-0100"` gives `+1 217-555-0100`; `"'hello"` stays `'hello`.
  - `''` and `"\r\n"` give the read error.
  - `cic_csv_parse( cic_csv_write( $rows ) )` gives `$rows` back for rows holding `=SUM(1)`, `@x`, `-y`, `+1 217`, `-5`, `a "quote"`, `two\nlines`, `<img src=x onerror=alert(1)>`, and `cic_csv_write` output starts with the BOM, contains `"'=SUM(1)"` or `'=SUM(1)`, and ends each line with `\r\n`.
  - `cic_imp_header( 'contacts', [ 'Name', 'E-mail', 'Class Year', 'shoe size', 'name' ] )` maps 0→name, 2→class_year, has unknown `[ 'E-mail', 'shoe size' ]` (so `email` isn't silently guessed), missing `[]`; for `touchpoints` with only `date` it lists `kind` and `summary` missing.
  - `cic_imp_list( 'acme.com, Acme.com; b.org', true )` → `[ 'acme.com', 'b.org' ]`; `cic_imp_list( 'Smith, Jones; Acme', false )` → `[ 'Smith, Jones', 'Acme' ]`.
  - `cic_imp_flag`: `Yes`→true, `''`→false, `maybe`→null.
  - `cic_imp_date`: `12/7/2026`→`2026-12-07`, `1/2/26`→`2026-01-02`, `2026-12-07` unchanged, `7 Dec` unchanged.
  - `cic_imp_choice( 'Studio Visit', CIC_TP_KINDS )` → `studio_visit`; `( 'studio_visit', … )` → `studio_visit`; `( 'Graphic design', CIC_ACCT_MAJORS )` → `gd`; `( 'nope', … )` → `''`.
  - `cic_imp_merge( [ 'website' => '', 'location' => 'Chicago', 'tags' => 'A; b' ], [ 'website' => 'https://x.com', 'location' => 'Urbana', 'tags' => 'B; a', 'phone' => '' ], false, [ 'tags' ] )` → changes only website, kept `[ 'location' ]`; with overwrite true → changes website and location; tags never change; phone (empty) never appears.
  - `cic_imp_columns()` has the three kinds in order with the exact column lists fixed above, `required` true exactly for orgs `name`, contacts `name`, touchpoints `date`, `kind`, `summary`, and every column has non-empty `meaning` and `allowed`.
  - The module loop pins (both) list `csv` after `touchpoints`; `csv.php` calls no `get_`, `update_`, `wp_` or `$wpdb` function.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks FAIL, the rest pass.
- [ ] **Step 3: Implement** `csv.php` and the loop change.
- [ ] **Step 4: Run** `php dev/checks.php` and PHPCS on `csv.php`. Expected: pass.
- [ ] **Step 5: Docs.** A codebase page `inc/relationships/csv.mdx` and facts for every function; the loop on `careers-industry-core.mdx` and `inc/relationships/index.mdx`. Stamp, index, coverage, build.
- [ ] **Step 6: Commit** `feat(relationships): reading and writing CSV for imports`.

### Task 2: Export, and a record's values in columns

**Model:** most capable (the column mapping every later step compares against).

**Files:**
- Create: `careers-industry-core/inc/relationships/import.php`
- Modify: `careers-industry-core.php` (loop with `import` after `csv`), `inc/relationships/rest.php` (route), `inc/accounts/core.php` (`CIC_LOG_REL_ACTIONS` gains `rel_export` and `rel_import`; both labels), `inc/accounts/admin.php` (Filter list)
- Test: `dev/checks.php`, `tests/e2e/specs/44-relationships-import.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: Task 1's functions; `cic_orgs_all()`, `cic_org_get()`, `cic_org_details()`, `cic_org_relationship()`, `cic_contact_get()`, `CIC_TP_KINDS`, `cic_tp_row()`, `cic_log()`, `cic_rel_rest_can()`, `cic_rel_private()`, `cic_rel_args()`, `cic_bad()`.
- Produces:
  - `cic_imp_values( string $kind, int $id ): array`: the record's values keyed by every column of the kind, as strings in the form an import accepts:
    - orgs: `id`, `name` (title), `type` (`employer`/`community`), `relationship` (the key from `cic_org_relationship()`, capitalised as its label: `Prospect`…), `website` (`cic_org_site`), `location`, `domains` (`; `-joined).
    - contacts: `organization` and `past_organizations` as Organization titles (`; `-joined, a missing one left out); `tags` `; `-joined names; `alumni` `yes` when `class_year` is set, else ''; `degree` the key; address parts from `address`.
    - touchpoints: `date`, `kind` (the label), `summary` (the stored text), `organization` (title or ''), `contact` (the Contact's email, or its name when it has none, or '').
  - `cic_imp_ids( string $kind ): array`: IDs in ascending order: Organizations from `cic_orgs_all()`, Contacts and touchpoints with status `publish` (never the Trash).
  - `cic_imp_export( string $kind, int $by ): array`: `[ 'kind', 'filename', 'rows', 'csv' ]`, the header row (the kind's columns) then one row per ID; logs `rel_export` "{Kind label}: {n} rows" with actor `$by`.
  - Route `GET /rel/export` (`cic_rel_rest_export`), with the 400 kind refusal fixed above.

- [ ] **Step 1: Failing checks** in `dev/checks.php`: `CIC_LOG_REL_ACTIONS` pinned with `rel_import` and `rel_export` added; both labelled; both in the Filter list; the loop pins with `import`; `import.php` has no `wp_delete_post`, `wp_trash_post`, `delete_post_meta` or `wp_remove_object_terms`; the export route is registered with `cic_rel_rest_can`; the `'args'` count is 11 after this task.
- [ ] **Step 2: Run** `php dev/checks.php`: the new checks FAIL.
- [ ] **Step 3: Implement** the functions, the route, the log constants.
- [ ] **Step 4: Run** `php dev/checks.php`, PHPCS. Expected: pass.
- [ ] **Step 5: End to end.**
  - Helper routes in `ci-e2e.php`, in a commented block like spec 43's:
    - `POST /ci-e2e/v1/imp-reset`: deletes every `ci_org` and `ci_contact` (any status) whose title starts with "E2E Imp", the touchpoints about them and every touchpoint whose content starts with "E2E Imp", and tag terms starting "E2E Imp"; then calls what `relp-reset` does (spec 43's records, `cic_rel_on`, the admin's `cic_rel_manage`).
    - `GET /ci-e2e/v1/imp-count`: `{ orgs, contacts, touchpoints }`, counting every post of the type in any status, the Trash included.
    - `GET /ci-e2e/v1/imp-log?action=`: the newest 5 log rows of that action, `{ action, detail, actor }`.
  - Create `44-relationships-import.spec.js` (serial; `imp-reset` in `beforeAll` and `afterAll`; copy spec 43's `givePermission()`). Seed with spec 43's `relp-seed`, naming everything "E2E Imp …". Tests:
    - "export refuses anyone without Manage relationships": signed out 401; the admin before the permission 403 `cic_rel_forbidden`; `kind=nope` 400 with `data.fields.kind`.
    - "an export has the template's columns and one row per record": seed an Organization "E2E Imp Quokka Ltd" (domains `quokka.test`, location "Urbana, IL"), a Contact "E2E Imp Dana" (`dana@quokka.test`, Organization the Quokka, class year 2019, degree `gd`, tags "Advisory committee; E2E Imp tag", phone `+1 217-555-0100`) and a touchpoint about both ("E2E Imp lunch", kind `meeting`). For each kind the CSV's first line (after the BOM) is the kind's columns joined by commas; the Quokka's line has `quokka.test` and `Prospect`/`Engaged` as seeded; Dana's line has `Quokka Ltd`, `yes`, `2019`, `gd` and `'+1 217-555-0100`; the touchpoint's line has `Meeting` and `dana@quokka.test`; `imp-log?action=rel_export` has "Contacts: … rows".
    - "a formula or markup in a name comes out inert": an Organization named `=HYPERLINK("x") E2E Imp` exports as `'=HYPERLINK(…` (CSV-quoted), and one named `E2E Imp <img src=x onerror=alert(1)>` exports the markup as text.
  - Run spec 44, then 43. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `import.php` (so far); entries for the route in `rest.mdx`; `CIC_LOG_REL_ACTIONS`, `cic_log_label`, the activity log screen; the spec page for spec 44 and the helper routes. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): export Organizations, Contacts and touchpoints as CSV`.

### Task 3: The import: plan, preview and apply

**Model:** most capable (matching and the never-delete rule).

**Files:**
- Modify: `careers-industry-core/inc/relationships/import.php`, `inc/relationships/rest.php`
- Test: `dev/checks.php`, `tests/e2e/specs/44-relationships-import.spec.js`

**Interfaces:**
- Consumes: Tasks 1 and 2; `cic_org_create()`, `cic_rel_org_save()`, `cic_rel_clean_choice()`, `cic_org_clean_details()`, `cic_clean_domains()`, `cic_org_members()`, `cic_contact_by_email()`, `cic_contact_clean()`, `cic_contact_validate()`, `cic_contact_locked()`, `cic_contact_email_key()`, `cic_rel_contact_save()`, `cic_tp_clean()`, `cic_tp_about()`, `cic_tp_add()`, `cic_log()`.
- Produces:
  - `cic_imp_plan( string $kind, string $csv, bool $overwrite ): array|WP_Error`: the plan shape above. A `WP_Error` (code `cic_invalid`, message for `fields.csv`) for an unreadable file, a missing required column or too many rows. Builds lookups once (Organizations by ID, each domain, and name key; Contacts by email via `cic_contact_by_email( $email, 0, true )`), not a query per comparison where avoidable.
    - Per row: read the cells into `$in` by `cic_imp_header()`'s map; find the match (rulings 2, 3); clean through the real cleaners (`cic_org_clean_details()` for the website and location, `cic_clean_domains()`, `cic_imp_choice()` for type, Relationship, degree and kind, `cic_contact_clean()` with the locked fields, `cic_imp_date()` then `cic_tp_clean()`); resolve `organization`, `past_organizations` and `contact` names (none or several → a problem: `No Organization named "X" here. Import it first, or fix the name.`, `"X" matches 2 Organizations. Use one that's unique.`, the same for Contacts); refuse per rulings 6 and 8 and through `cic_contact_validate()` (only for the fields that would be written); then `cic_imp_merge( cic_imp_values( $kind, $id ), $cleaned, $overwrite, $lists )` for a match. Before merging, the cleaned values are put in `cic_imp_values()`'s form (choices as the export writes them, lists `; `-joined, the website as `cic_org_clean_details()` stores it), so a value typed differently but meaning the same (`engaged`, `acme.com`) compares equal.
    - Status: any problem → `problem`; no match → `added`; changes → `updated`; else `skipped`. A connected Contact's locked columns that differ go in `kept`, never `changes`.
    - Repeats inside the file: a row whose match or new key (Organization: any domain or the name key; Contact: email, or the name key when it has no email; touchpoint: date, kind, Organization, Contact and summary) was claimed by an earlier row is a problem: `Same {Organization|Contact|touchpoint} as row N.`
    - Row problems use the cleaners' own texts, and these: `Alumni rows need a class year.`, `alumni: use yes or no.`, `Partner comes from a Partnership level. Use Prospect, Engaged or Dormant.`, `Choose an Organization or a Contact for this.`, `No {Organization|Contact|touchpoint} has id N here. Leave id empty to add it.`, `Use the touchpoint's date, such as 2026-12-07.` (empty date).
  - `cic_imp_apply( string $kind, string $csv, bool $overwrite, string $token, string $name, int $by ): array|WP_Error`: plans, returns 409 `cic_rel_import_changed` if the token differs, then writes each `added` and `updated` row in file order through `cic_imp_write( string $kind, array $row, array $in, int $by ): int|WP_Error` and logs `rel_import` once with the final counts. Writes only the columns in `changes` (plus everything for an `added` row).
    - Organizations: added → `cic_org_create( name, type )`, then `cic_rel_org_save( $id, [ relationship (default `prospect`), site, loc, domains ] )`; updated → `cic_rel_org_save( $id, changed keys )`. Map columns to its keys: `website`→`site`, `location`→`loc`, `domains` → the `, `-joined string.
    - Contacts: `cic_rel_contact_save( $id, $body, $create )` with `organization` resolved to `org`, `tags` `, `-joined; then `past_organizations` written by `cic_imp_set_past( int $cid, array $org_ids ): void` (`cic_contact_past_orgs`, an int array) when it changed.
    - Touchpoints: `cic_tp_add( [ date, kind, summary ], cic_tp_about( org, contact, false ), $by )`.
    - A `WP_Error` from a writer turns that row into a `problem` with its message (field messages from `data.fields` joined); the rows already written stay.
  - Routes `POST /rel/import/preview` (`cic_rel_rest_import_preview`) and `POST /rel/import` (`cic_rel_rest_import`), as fixed above.

- [ ] **Step 1: Failing checks** in `dev/checks.php`: the two routes registered with `cic_rel_rest_can` and through `cic_rel_private`; `'args'` count 13; `cic_imp_apply` calls `cic_imp_plan` and compares the token before any `cic_imp_write`; `cic_log( 'rel_import'` appears once, after the write loop; `import.php` still has none of the delete functions; `cic_imp_write` never calls `update_post_meta` with a key of `CIC_CONTACT_ACCOUNT_FIELDS`'s meta (it goes through `cic_rel_contact_save`).
- [ ] **Step 2: Run**: the new checks FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** checks and PHPCS. Expected: pass.
- [ ] **Step 5: End to end** in spec 44 (post CSV text with `page.request`, `X-WP-Nonce` from `wpApiSettings` or the page's `cicRel.nonce`):
  - "preview and import refuse anyone without Manage relationships" (401, 403), and a bad `kind` (400).
  - "an exported file re-imports with zero changes": seed as in Task 2 plus a connected Contact (spec 42's `contact-account`, named "E2E Imp Connected") and a Contact with no email ("E2E Imp No Email"); for each kind, export, keep the header and the lines whose record name (or touchpoint summary) starts with "E2E Imp", preview: added 0, updated 0, problems 0. Then preview the whole unfiltered export: added 0, updated 0.
  - "a new file adds records, and the same file again changes nothing": an Organizations file of 3 new "E2E Imp" rows (one with a domain, one with `relationship` Engaged), a Contacts file of 2 (one alum with class year 2010 at one of them), a touchpoints file of 2. Preview counts added 3/2/2; import; `imp-count` grew by exactly that; the new Organizations without a Relationship are Prospects, and none is on `/employers/`; the second import of each file is all skipped.
  - "fill empty fields, or overwrite": seed an Organization with website `https://old.test` and no location; a row with a new website and a location: without Overwrite → updated, location changed, website kept; with Overwrite → website changed.
  - "empty cells and missing columns never clear a value": a Contacts file with only `email` and `title` columns, Overwrite on: only titles change; phone, tags and class year stay.
  - "matching: id, domain, name, email": an Organization row with a different name but the seeded domain updates it (matched `domain`); a row with the name in other case and spaces matches by name; a Contact email in capitals matches; an `id` of 999999999 is a problem.
  - "problems block their row only": rows for alumni yes without a class year, a class year of next year, two rows with the same email, an Organization name that two seeded Organizations share, `relationship` Partner on one without a level, a touchpoint with an empty date: each a problem with its message, the other rows in the file import.
  - "a connected Contact keeps the account's values": a row with the connected Contact's email and a new name → skipped, `kept` has `name`, the name unchanged after import.
  - "an Excel file reads as written": a Windows-1252, semicolon-delimited, CRLF file with a BOM-less header, `José`, `12/7/2026`, `'+1 217…` and a quoted line break imports those values.
  - "an import never deletes": `imp-count` before an Overwrite import of a file that leaves out most records equals or is less than after, for each kind; every seeded record still exists.
  - "a changed site refuses a stale preview": preview, then change the seeded Organization's website through `POST rel/org/{id}`, then import with the old token → 409 `cic_rel_import_changed`; nothing written.
  - "each import is logged": `imp-log?action=rel_import` holds "Contacts, contacts.csv: 2 added, 0 updated, 0 skipped, 0 with problems".
  - Run spec 44, then 41 to 43. Expected: pass.
- [ ] **Step 6: Docs.** Entries and facts for the new functions and routes. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): import with a preview, matching and fill or overwrite`.

### Task 4: The Import and export tab

**Model:** mid-tier.

**Files:**
- Create: `careers-industry-core/assets/relationships-import.js`
- Modify: `careers-industry-core/inc/relationships/page.php` (tab, panel, script, `io`), `careers-industry-core/assets/relationships.js` (`setTab()` hides `#cic-rel-body` and shows `#cic-rel-io` for `io`, and calls `cicRel.io.show()`), `careers-industry-core/assets/relationships.css`
- Test: `dev/checks.php`, `tests/e2e/specs/44-relationships-import.spec.js`

**Interfaces:**
- Consumes: the routes and shapes above; `cicRel.api`, `relEsc`, `cicRel.refresh()`; `window.cicRel.io`.
- Produces: `cicRel.io = { show }`; top-level pure helpers (lifted by checks): `relImpCounts( counts, done )` → "3 to add, 1 to update, 40 to skip, 2 with problems" (preview) or "3 added, 1 updated, 40 skipped, 2 with problems" (done); `relCsvHeader( columns )` → the column names joined by commas with CRLF, after a BOM.

The tab (third button in the tablist: `id="cic-rel-tab-io"`, `data-tab="io"`, `aria-controls="cic-rel-io"`, label "Import and export"; panel `<div id="cic-rel-io" role="tabpanel" aria-labelledby="cic-rel-tab-io" hidden>`). Its contents, top to bottom:
- **Import** (h2). A select "What the file holds" (Organizations, Contacts, Touchpoints); a file input "CSV file" (`accept=".csv,text/csv"`); a checkbox "Overwrite existing values"; a line: "An import fills empty fields only, unless you select Overwrite existing values. It never deletes anything, and empty cells change nothing."; a button "Preview".
- **Columns** for the chosen kind: a link-styled button "Download the template" (`{kind label lowercased}-template.csv`, built by `relCsvHeader`), and a table Column / What it holds / Allowed values from `cicRel.io.columns`, required columns marked "(required)".
- **Preview**: the counts line (`role="status"`); file notes; a table Row / Result / Record / Details with one line per `added`, `updated` and `problem` row (Details: each change "website: https://old.test → https://new.test", "Kept: location", or the problems), and "Show the N skipped rows" to add those; then "Import" (label "Import N changes", disabled with "Nothing to import." when added + updated is 0) and "Cancel".
- **After the import**: the counts line in the done form, plus "Logged in the activity log."; rows with problems listed; `cicRel.refresh()` so the lists show the new records. A 409 runs the preview again and shows its message above the new preview.
- **Export** (h2): three buttons "Export Organizations", "Export Contacts", "Export touchpoints", each downloading the route's `csv` as `filename` through a Blob link.
- Every inserted value goes through `relEsc`. Errors from the routes show their `data.fields` messages next to the select or the file input.

- [ ] **Step 1: Failing checks**: `relImpCounts` and `relCsvHeader` lifted and run with `js_run()` (zero counts; singular "1 with problems" stays as written; header from the contacts columns starts with the BOM and `id,name,email`); the config has 10 keys including `io`; the enqueue line for `cic-relationships-import`; the shell has the third tab and `#cic-rel-io`; every `innerHTML` interpolation in the new script goes through `relEsc` (the phase 4 heuristic check, extended to the new file).
- [ ] **Step 2: Run**: FAIL. **Step 3: Implement.** **Step 4: Run** checks: pass.
- [ ] **Step 5: End to end** in spec 44:
  - "the tab shows each kind's columns and a template": the guide table for Contacts lists every column with "(required)" by `name`; "Download the template" downloads a file whose text (after the BOM) is the columns line.
  - "preview, then import, from the screen": choose Contacts, `setInputFiles` with a 2-row file, Overwrite off, Preview → "2 to add, 0 to update, 0 to skip, 0 with problems" and both names in the table; "Import 2 changes" → "2 added, …" and "Logged in the activity log."; switch to the Contacts tab and search for one: it's in the list.
  - "markup in a file shows as text": a row named `E2E Imp <img src=x onerror=alert(1)>` shows that text in the preview table and no `img` element is created.
  - "export from the screen downloads a CSV": "Export Organizations" downloads `organizations-{today}.csv` whose first line is the columns.
  - "the tab works at phone width": at 390 × 844 the select, file input, buttons and the preview table are usable (the table scrolls inside its own box, the page doesn't scroll sideways).
  - Run spec 44 and 43. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `relationships-import.js`; entries for `cic_rel_page`, `cic_rel_page_config`, `cic_rel_page_assets`, `setTab`. Stamp, index, coverage, build.
- [ ] **Step 7: Commit** `feat(relationships): the Import and export tab`.

### Task 5: Documentation close-out and the full run

**Model:** mid-tier.

- [ ] **Step 1:** `cd docs/site && npm run index && npm run coverage` until nothing is missing, orphan or stale. Stamp every page touched.
- [ ] **Step 2: Prose sweep** (AGENTS.md step 3) for `cic_imp_`, `cic_csv_`, `rel/export`, `rel/import`, `rel_import`, `rel_export`, "import", "export" and "CSV" across `docs/site/src/content/docs/` (overviews, `inc/relationships/index.mdx`, tours, lessons, quizzes), `docs/site/src/data/glossary.json`, `docs/*.md`, the READMEs and `CONTEXT.md`. Write:
  - `docs/developing.md`: "Relationships: import and export (phase 5)": the files, routes, the plan shape, the rulings that shape behaviour (id column, fill or overwrite, empty cells, touchpoints only added, token), and Known limits (2,000 rows a file; an Organization name shared by two Organizations can't be named in a Contacts or touchpoints file; Excel drops leading zeros from postcodes before the site sees them; each request plans the whole file).
  - `docs/editing.md`: "Importing and exporting relationships": how to use the tab, and the column guide for each kind copied from `cic_imp_columns()`. Add a check in `dev/checks.php` that every column name and its `allowed` text from `cic_imp_columns()` appear in that section.
  - `CONTEXT.md`: no new domain word; check the Organization, Contact and Touchpoint entries still describe the records.
- [ ] **Step 3:** `npm run agents`, commit `docs/agents/`; `npm run check` and `npm run build` pass; `php dev/checks.php` and PHPCS pass.
- [ ] **Step 4:** The full end-to-end suite. Rebuild the test site first (`npm run e2e:stop && npm run e2e:start`). Record the pass count; a failure in a spec this branch doesn't touch is rerun alone on a fresh site before judging it.
- [ ] **Step 5: Commit** `docs: phase 5 close-out`.
