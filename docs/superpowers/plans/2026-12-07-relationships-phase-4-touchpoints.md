# Relationships phase 4: Touchpoints and the Relationships page. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff with Manage relationships log **Touchpoints** and write notes on Organizations and Contacts. They work from a new staff **Relationships** page: Organizations and Contacts lists, one search across both, segments and filters, and a side panel per record. The panel shows the profile, Members or linked Contacts, touchpoints and notes. From it, staff edit details and Contacts in place and log a touchpoint without leaving the panel. It works at phone width.

**Architecture:**
- Touchpoints and notes are two private post types, `ci_touchpoint` and `ci_rel_note`. Each carries the Organization and/or Contact it is about as post meta, and both are gated by phase 3's capability `cic_manage_relationships`. Their rules are pure functions run for real in `dev/checks.php`.
- The page is the plugin's first admin screen built in JavaScript: vanilla ES5-style scripts (as the theme's `account.js`) that read and write through new staff-only `ci/v1/rel/…` REST routes. The routes reuse phase 2's and phase 3's writers (`cic_rel_set()`, `cic_contact_clean()`, `cic_contact_validate()`, `cic_contact_save_fields()`), so the rules (Partner from a level, locked account fields, no students) hold on the new screen as they do on the old ones.

**Tech Stack:** PHP (plugin `careers-industry-core`), vanilla JS and CSS in `careers-industry-core/assets/` (unminified, as `admin.js`), `dev/checks.php` with `dev/wp_shim.php` (and `js_fn_src()`/`js_run()` for the script's pure functions), Playwright in Docker (`tests/e2e`), the Learn docs site (`docs/site`).

**Spec:** [`docs/superpowers/specs/2026-12-06-relationships-design.md`](../specs/2026-12-06-relationships-design.md), phase 4 and Global constraints. Progress log: [`2026-12-06-relationships-progress.md`](../specs/2026-12-06-relationships-progress.md) (read phase 3's "For the next phase"). Design reference: [`2026-12-06-relationships-os-reference/`](../specs/2026-12-06-relationships-os-reference/README.md) (its README and `screenshots/`).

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
  - New files in `careers-industry-core/inc/relationships/`:
    - `touchpoints.php`: the two post types, kinds, rules, readers and writers;
    - `rest.php`: the `ci/v1/rel/…` routes and the data they return;
    - `page.php`: the Relationships admin page, its menu entry and its assets.
  - New assets: `careers-industry-core/assets/relationships.js` (lists, search, boot, shared helpers), `careers-industry-core/assets/relationships-panel.js` (the side panel), `careers-industry-core/assets/relationships.css`.
  - The module loop in `careers-industry-core.php` becomes `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'admin', 'contacts-admin', 'rest', 'page' ]`. Task 1 adds `touchpoints`, Task 2 `rest`, Task 3 `page`, each in this position. Never list a file that doesn't exist yet. Update the `dev/checks.php` check that pins the loop each time.
  - Post type `ci_touchpoint` and post type `ci_rel_note`: registered exactly as `ci_contact` is (`contacts.php`: `public`, `publicly_queryable`, `show_in_rest`, `show_in_nav_menus`, `has_archive`, `rewrite`, `query_var` all false, `exclude_from_search` true, `can_export` false, `map_meta_cap` true, every primitive capability `cic_manage_relationships`), except: `show_ui` false, `show_in_menu` false, `supports` `[ 'editor', 'author' ]` and `delete_with_user` false. Capability types `[ 'cic_touchpoint', 'cic_touchpoints' ]` and `[ 'cic_rel_note', 'cic_rel_notes' ]`. Labels "Touchpoints"/"Touchpoint" and "Notes"/"Note". Status is always `publish`.
  - Touchpoint storage. `post_content` is the summary ("What happened"), `post_author` is the staff member who logged it. Post meta:
    - `cic_tp_date`: `Y-m-d`, the day it happened;
    - `cic_tp_kind`: a key of `CIC_TP_KINDS`;
    - `cic_tp_org`: a `ci_org` ID or absent;
    - `cic_tp_contact`: a `ci_contact` ID or absent.
  - Note storage. `post_content` is the text, `post_author` the writer, `post_date` when it was written, `post_modified` when last edited. Post meta `cic_note_org` and `cic_note_contact`, as for touchpoints.
  - `const CIC_TP_KINDS`, in this order: `email` "Email", `call` "Call", `meeting` "Meeting", `studio_visit` "Studio visit", `campus_visit` "Campus visit", `portfolio_review` "Portfolio review", `career_fair` "Career fair", `guest_critique` "Guest critique", `guest_lecture` "Guest lecture", `mentoring` "Mentoring", `sponsored_project` "Sponsored project", `community_project` "Community project", `event` "Event", `gift` "Gift or donation", `thank_you` "Thank-you", `other` "Other".
  - Activity log actions, each with a post ID as subject (the Organization, or the Contact when there is no Organization), added to both `CIC_LOG_ORG_ACTIONS` and `CIC_LOG_REL_ACTIONS` (update the check that pins that array), with labels and the activity log's Filter list:
    - `touchpoint_deleted`: detail `"{Kind label}, {Y-m-d}"`, label "Touchpoint deleted";
    - `note_deleted`: detail `''`, label "Note deleted".
  - `CIC_WIPE_POST_TYPES` gains `ci_touchpoint` and `ci_rel_note`.
  - REST routes, all under `ci/v1`, all with `'permission_callback' => 'cic_rel_rest_can'`, all answered through `cic_rel_private()`:
    - `GET /rel/index`: the lists (shape below).
    - `GET /rel/org/(?P<id>\d+)` and `GET /rel/contact/(?P<id>\d+)`: a panel (shapes below). 404 `cic_rel_missing` "That record isn't there any more." for anything else.
    - `POST /rel/org/(?P<id>\d+)`: in-place edit of an Organization; body any of `name`, `relationship`, `site`, `loc`, `domains` (string, one per line or comma-separated). Returns the panel.
    - `POST /rel/contact/(?P<id>\d+)`: in-place edit of a Contact; body any of `name`, `email`, `phone`, `linkedin`, `title`, `org`, `class_year`, `degree`, `street`, `city`, `region`, `postcode`, `country`, `tags` (string, comma-separated). Returns the panel.
    - `POST /rel/contacts`: create a Contact; body as above with `name` required. Returns `{ id, panel }` with status 201.
    - `POST /rel/touchpoints`: body `date`, `kind`, `summary`, `org`, `contact`. Returns the panel of the record it was logged from (`from`: `org` or `contact`, with `from_id`), status 201.
    - `DELETE /rel/touchpoints/(?P<id>\d+)`: returns `{ deleted: true }`.
    - `POST /rel/notes`: body `text`, `org`, `contact`, `from`, `from_id`. Returns the panel, status 201.
    - `POST /rel/notes/(?P<id>\d+)`: body `text`. Returns `{ note }` (the note's row shape).
    - `DELETE /rel/notes/(?P<id>\d+)`: returns `{ deleted: true }`.
  - Errors: `cic_bad( $message, $fields )` (400 with `data.fields`) for refused input; 401 `rest_forbidden` "Sign in first." signed out; 403 `cic_rel_forbidden` "You need Manage relationships for this." otherwise.
  - The admin page: slug `cic-relationships`, title and menu label "Relationships", capability `cic_manage_relationships`, under `cic-collections`, placed in `admin-menu.php`'s `$order` right after `cic-accounts` and before `edit.php?post_type=ci_contact`. Script handles `cic-relationships` and `cic-relationships-panel`, style handle `cic-relationships`, versioned with `CIC_VERSION`, enqueued only on that page. Before the script: `window.cicRel = { rest, nonce, today, kinds, rels, degrees, types, editOrg, editContact }` through `wp_add_inline_script( …, 'before' )` with the flags `JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE`, as `careers-industry/inc/setup.php:135` does. `rest` is `esc_url_raw( rest_url( 'ci/v1/' ) )`, `nonce` is `wp_create_nonce( 'wp_rest' )`, `today` is `wp_date( 'Y-m-d' )`.
  - Panel links: `admin.php?page=cic-relationships#org-{id}` and `#contact-{id}` open that panel on load and on `hashchange`; `&tab=contacts` opens the Contacts list.
  - Fold memory: `localStorage` key `cicRelFolds`, a JSON object `{ "org:touchpoints": true, "contact:details": false, … }`. An explicit open or close wins over the default.
  - End-to-end spec `tests/e2e/specs/43-relationships-page.spec.js`. Helper routes are `ci-e2e/v1/relp-*`. Test-made records are marked with post meta `cic_e2e_relp`.
- **Data shapes fixed by this plan** (Task 2 produces them, Tasks 3 and 4 consume them).
  - `GET /rel/index` returns:
    ```
    { orgs: [ { id, name, type, rel, level, loc, site, domains: [], last, contacts, members, find } ],
      contacts: [ { id, name, email, title, org, orgName, classYear, degree, tags: [], connected, last, find } ],
      tags: [ names, sorted ], years: [ class years, newest first ] }
    ```
    `type` is `employer` or `community`; `rel` a `CIC_REL_VALUES` value; `level` the Partnership level or `''`; `last` the latest touchpoint's `Y-m-d` or `''`; `contacts` and `members` are counts; `org` an ID or 0; `connected` a bool. `find` is one lowercase string to search: for an Organization its name, domains, website, location, and the names, emails and job titles of its Contacts and Members; for a Contact its name, email, job title, its Organization's name, class year and tags. Organizations are those `cic_orgs_all()` returns, Prospects included. Contacts are every `ci_contact` not in the Trash and not an `auto-draft`.
  - The Organization panel:
    ```
    { kind: 'org', id, name, type, rel, level, loc, site, domains: [], edit,
      members: [ { id, name, email, title, status } ],
      contacts: [ { id, name, title, email, phone, classYear, locked: [] } ],
      touchpoints: [ row ], notes: [ row ], last }
    ```
    `edit` is the Organization's edit-screen URL.
  - The Contact panel:
    ```
    { kind: 'contact', id, name, email, phone, linkedin, title, org, orgName, pastOrgs: [ { id, name } ],
      classYear, degree, address: { street, city, region, postcode, country }, tags: [],
      locked: [], account: null | { name, email, how, at }, kept: [ { at, field, staff, account } ],
      edit, touchpoints: [ row ], notes: [ row ], last }
    ```
    `locked` is `cic_contact_locked()`; `kept` flattens `cic_contact_kept` with field labels from `CIC_CONTACT_FIELD_LABELS`.
  - A touchpoint row: `{ id, date, kind, kindLabel, summary, org, orgName, contact, contactName, by }`. A note row: `{ id, text, at, edited, org, contact, by }`. `by` is the writer's display name, or "A former staff member" when the account is gone. `orgName`/`contactName` are "a deleted Organization"/"a deleted Contact" when the post is gone. Rows are newest first: touchpoints by `cic_tp_date` then ID, notes by `post_date`.
- **The rules.**
  - A touchpoint needs a `kind` from `CIC_TP_KINDS`; a `date` that is a real `Y-m-d` from 1950-01-01 to today (site time, `wp_date( 'Y-m-d' )`), defaulting to today when empty; and a `summary`, trimmed, at most 2,000 characters (cut, not refused). It must be about at least one record: an Organization (`ci_org`, not in the Trash) and/or a Contact (`ci_contact`, not in the Trash). When only a Contact is given and that Contact has a current Organization, the touchpoint is about both. One record shows in both panels.
  - A note needs text, trimmed, at most 5,000 characters (cut), and at least one record, by the same rule as a touchpoint, except that a note from a Contact's panel stays on the Contact only.
  - Touchpoints and notes don't change an Organization's Relationship. It moves only as the brief says, or when staff choose it.
  - Deleting a touchpoint or a note is a staff action from the panel, after a confirm. It uses `wp_delete_post( $id, true )` and logs. Nothing else deletes them, except an Erasure (below). Deleting an Organization or a Contact, or a staff account, leaves its touchpoints and notes (`delete_with_user` false).
  - The Organization edit from the panel: `name` updates the post title (not empty). `relationship` goes through `cic_rel_clean_choice()` and `cic_rel_set()`, with the same refusal texts the Relationship box uses. `site` and `loc` go through `cic_org_clean_details( [ only those keys ], $type, [], [] )` and `cic_org_save_details()`. `domains` goes through `cic_clean_domains()` into `cic_domains`. Each value is saved only when its key is in the body. Partnership level, Listed, In the Strip, type, summary and logo stay on the Organization's edit screen.
  - The Contact edit and create from the panel follow `cic_contact_box_save()`'s order exactly: `cic_contact_locked()` → `cic_contact_clean()` → `cic_contact_validate()` → refuse everything on any error → `cic_contact_save_fields()` → tags with `wp_set_object_terms` → `do_action( 'cic_contact_saved', $id )`. `name` is the post title and is refused (ignored, as the box does) while `name` is locked. A created Contact is `publish` and gets `cic_contact_saved` too, so matching runs.
  - "Remove" on an Organization's Contacts sets that Contact's `org` to 0 through the same edit, so the Organization moves to its past Organizations. It is not offered when `org` is locked.
  - Quiet: an Organization whose Relationship is Partner or Engaged and whose latest touchpoint is 90 or more days ago, or which has none.
- **Privacy.** Touchpoints and notes are the School's record about a person, like tags and "To review" in phase 3: they are never in a privacy export. An Erasure of a Contact (the `cic-contacts` eraser) also deletes, with `wp_delete_post( $id, true )`, every touchpoint and note whose `cic_tp_contact`/`cic_note_contact` is that Contact, including ones also about an Organization, because their text is about the person. These deletes aren't logged one by one; the Contact's `contact_erased` row stands for them.
- **Wording fixed by this plan.** Staff screens: staff and "Organization" are fine; follow `docs/voice.md` otherwise (no em-dashes, curly apostrophes, sentence case, "select" or "check", AP dates: "Dec. 4, 2026", "March 3, 2026").
  - Page heading "Relationships". Tabs "Organizations" and "Contacts". Search box label and placeholder "Search Organizations and Contacts by name, email or employer".
  - Organization segments (`aria-label` "Relationship"), each with a live count: "Active" (Partner or Engaged, the default), "Partners", "Prospects", "Quiet 90+ days", "Dormant", "All". Type filter: "All types", "Employers", "Community".
  - Contact segments (`aria-label` "Contacts"): "All" (default), "Alumni" (has a class year), "With an account". Filters: a select "Any tag" plus each tag; a select "Any class year" plus each year.
  - Count lines: "{n} of {total} Organizations", "{n} of {total} Contacts"; while searching "{n} matches for “{q}”" ("1 match"). While searching, the list shows the headings "Organizations" and "Contacts" with their matches, ignoring segments and filters, and the segment bar is shown as inactive.
  - Empty states: "No Organization or Contact matches that search. Check the spelling, or search by email or employer.", "No Organizations here. Choose All to see every one.", "No Contacts here. Choose All to see every one."
  - Paging: the first 100 rows, then a button "Show {n} more".
  - Organization row: name (a button opening the panel), "{Employer|Community}" and the location joined with " · ", a Relationship chip ("Prospect", "Engaged", "Partner", "Dormant"), the Partnership level when Partner, "90+ days quiet" when quiet; on the right the Contacts count ("1 Contact", "{n} Contacts", nothing when 0) and the last touchpoint line.
  - Contact row: name (a button), the class line ("GD ’19", from degree and the year's last two digits, "Class of 2019" when there is no degree), "{Job title} at {Organization}" (the Organization a button opening its panel), the email, tag chips, "Account" chip when connected, and the last touchpoint line.
  - Last touchpoint line: "No touchpoints yet", "Last touchpoint today", "Last touchpoint 1 day ago", "Last touchpoint {n} days ago" (under 60), "Last touchpoint {round(n/30.4)} months ago" (under 730), "Last touchpoint {round(n/365)} years ago".
  - Panel: `role="dialog"`, `aria-modal="true"`, labelled by its name heading. Its top bar shows "Organization" or "Contact", and a close button "Close" (×).
    - The header holds the name and a sub line: for an Organization the type and location; for a Contact the class line, "{Job title} at {Organization}" with the Organization a link to its panel, and the location city.
    - For an Organization, the header also has the Relationship select (label "Relationship", visually hidden). When it's Partner, a disabled select shows "Partner" with the help "Partner while it has a Partnership level ({level})." Otherwise its options are Prospect, Engaged and Dormant. It saves on change.
    - The header then has the last touchpoint line and the buttons "Log touchpoint" and "Add note".
  - Folds, in this order. Each fold's summary text shows on the right while it's closed.
    1. "Log a touchpoint": "Date, type, what happened". Open by default when there are no touchpoints. Fields "Date" (date input, today), "Type" (`CIC_TP_KINDS`, Email first), "With" (Organization panel only, when it has Contacts: "No one in particular" plus its Contacts), "What happened" (textarea, placeholder "Talked through spring internship needs." on an Organization, "Agreed to do a portfolio review in March." on a Contact). Button "Log touchpoint". Logged: the form clears, the Touchpoints fold opens, and a status line says "Touchpoint logged." Empty: "Add a line about what happened." on the field.
    2. "Touchpoints": "{n}, latest {date}" or "None yet". Open by default when there are any. Each row: the date, "{Kind}" plus " with {Contact}" on an Organization panel, or " at {Organization}" on a Contact panel, the summary, "Logged by {name}", and a "Delete" button (confirm "Delete this touchpoint? This can't be undone."). Empty: "Nothing logged yet."
    3. "Notes": "{n}" or "None yet". Open by default when there are any. A textarea "New note" with the button "Add note". Each note: the text, "{name}, {date}" plus ", edited" when edited, and the buttons "Edit" (in place, with "Save note" and "Cancel") and "Delete" (confirm "Delete this note? This can't be undone."). On a Contact with values kept at connecting, a block "To review" first, with "These were the Contact's details when it connected to the account, where they differed:" and "{date}: {Field}: {staff value} (account: {account value})" per value.
    4. Organization only: "Contacts": the first three names, joined, plus " +{n}", or "None". Each Contact: the name (a button opening its panel), the job title, the email and phone, and the buttons "Edit" and "Remove" (confirm "Remove {name} from {Organization}? They stay a Contact, with {Organization} under past organizations."). Edit opens a form in place, with "Name", "Job title", "Email" and "Phone", and the buttons "Save contact" and "Cancel"; locked fields show as text. "Add a contact" opens the same form, with the buttons "Add contact" and "Cancel". Only one form is open at a time.
    5. Organization only: "Members": "{n}" or "None". Read-only rows: name, job title, email and the account status. Empty: "No one has signed up from this Organization yet."
    6. "Details": "Name, website, location and email domains" (Organization) or "Profile, work, contact and address" (Contact). Closed by default.
       - Organization fields: "Name", "Website", "Location", "Email domains" (textarea, help "One per line. People who sign up with these get matched to this Organization."). Then the button "Save details" and the link "Open the full edit screen" (`edit`).
       - Contact fields: "Name", "Email", "Phone", "LinkedIn", "Job title", "Organization" (select: "None" and every Organization), "Class year" (help "For alumni. Current students can't be Contacts."), "Degree" ("None" plus `CIC_ACCT_MAJORS` labels), "Street", "City", "State or region", "Postal code", "Country", "Tags" (help "Separate tags with commas."). Then the read-only "Past organizations", the button "Save details" and the link "Open the full edit screen".
       - When connected, the Contact's Details open with "Connected to {name}'s account ({email}). Their name, email, phone, job title, class year and degree come from their account and only they can change them." Each locked field shows its value as text, not an input.
  - Saving: "Saving…", then "Saved." in the panel's status line (`role="status"`). On a 400, each message in `data.fields` shows under its field (`aria-describedby`, `aria-invalid`), and the status line says "Not saved. Check the fields marked below." On any other failure: "Something went wrong. Reload the page and try again."
  - Touchpoint and note refusals, as `cic_bad()` field messages:
    - `summary`: "Add a line about what happened.";
    - `date`: "Date: use a date no later than today.", or "Date: use a real date." for anything not `Y-m-d` or before 1950;
    - `kind`: "Type: choose one from the list.";
    - `org`/`contact` (the whole request): "Choose an Organization or a Contact for this.";
    - `text`: "Write the note first.".
- **Staff-only.**
  - No touchpoint or note is ever in `cic_site_data()`, `cic_me_data()`, the directory, any public or member `ci/v1` route, `/wp/v2`, search, feeds, sitemaps, any email or any privacy export.
  - Every `ci/v1/rel/…` route refuses without `cic_rel_can()`, including with the module off.
  - The page refuses (WordPress's "Sorry, you are not allowed to access this page.") without the capability.
  - The scripts build HTML from strings, so every value goes through the script's `esc()` before it is put in markup, as `account.js` does.
- **Phone width.** At 375 px wide, the panel fills the screen, its top bar stays at the top while scrolling, the close button is at least 44×44 px, inputs are 16 px, and the segment bar scrolls sideways. Reduced motion turns the panel's slide off.
- Run before every commit:
  - `php dev/checks.php` (summary line, exit 0);
  - `vendor/bin/phpcs`;
  - `node tools/site-text.js --check`, if PHP wording changed;
  - `cd docs/site && npm run build`.

  Run the task's end-to-end tests in `43-relationships-page`. The test site is already running at http://localhost:8888, started from this worktree; if it isn't, start Docker detached (`setsid -f sh -c 'dockerd > /tmp/dockerd.log 2>&1'`) and run `npm run e2e:start`.
- Every task updates the docs for exactly what it changed:
  - page entries and walkthrough steps under `docs/site/src/content/docs/codebase/`, and facts in `docs/site/src/data/facts/`;
  - then, from `docs/site/`, `node scripts/stamp.mjs <page.mdx>` for each page it touched;
  - and `npm run index && npm run coverage` showing nothing missing, orphan or stale for its files.

  Copy the sibling pages for shape: `inc/relationships/contacts.mdx` for PHP, `assets/admin-js.mdx` for scripts. The task reviewer checks this.
- Do not change `VERSION`. Commit messages follow the repository's style (`feat(relationships): …`, `docs: …`).

## Rulings (to go in the progress log)

1. **Touchpoints and notes are two private post types, `ci_touchpoint` and `ci_rel_note`,** gated by phase 3's `cic_manage_relationships`, with no screens of their own (`show_ui` false). They are made, shown and deleted only from the Relationships page.
2. **One touchpoint can be about an Organization and a Contact at once,** and shows in both panels. Logged from a Contact who has a current Organization, it is about both. This is the shape phase 8 needs ("a touchpoint on the Contact and its Organization").
3. **The touchpoint kinds are a fixed list** (`CIC_TP_KINDS`), the OS's list without "Thank-you gift" and its gift fields and without "Manage types…". Gift costs and editable types are parked.
4. **Tasks and follow-ups come in phase 6.** Phase 4 has no staff task record, so the panel has no Tasks fold, no "Add task" and no "Add a follow-up task", and the "Open tasks" segment isn't there. Phase 6 adds them to the panel. The brief makes the follow-up optional, and building it now would mean a throwaway task record.
5. **Logging a touchpoint doesn't change a Relationship.** The OS moved a Prospect to Engaged on a touchpoint. The brief says Relationship moves from a Partnership level and a Member joining, and staff choose the rest.
6. **"Last touchpoint", not "Last contact",** on rows and panels, because Contact is now a record.
7. **Touchpoints and notes are never in a privacy export,** following phase 3's policy for staff's record (tags, "To review"). **An Erasure of a Contact deletes its touchpoints and notes**, including ones also about an Organization, because they are about the person. Flagged for Joey.
8. **"To review" values stay where phase 3 put them** (`cic_contact_kept`), shown at the top of the panel's Notes. They aren't copied into notes, which would duplicate them.
9. **Details save with a button, not automatically.** Every save goes through the existing cleaners and can be refused with field messages, and a button makes that clear. The OS autosaved.
10. **The panel edits an Organization's name, Relationship, website, location and email domains.** Partnership level, Listed, In the Strip, type, summary and logo stay on the Organization's edit screen, linked from the panel, so a public change is made where its effect is explained.
11. **Search runs in the browser over one index the page loads once** (`GET /rel/index`), so results update as staff type. With a query, search covers both lists and ignores segments and filters, as the OS did.
12. **The Relationships page is the plugin's first admin screen built in JavaScript over REST.** It follows the theme's `account.js` pattern (vanilla script, `window.cicRel` config, `X-WP-Nonce`). The Contacts list and edit screens from phase 3 stay.
13. **Folds remember what's open in `localStorage`** (`cicRelFolds`), per kind of record. The OS kept it in memory only.
14. **Deleting a touchpoint or note is permanent, after a confirm, and logged.** The OS used Undo instead.
15. **The plan went straight to execution without a plan-review pause,** as phases 2 and 3 did. Joey reviews the plan in the pull request.

## Review Focus

1. **A connected Contact edited from the panel, or a forged `POST /rel/contact/{id}`** with a new name, email, phone or class year. Expect: the account's values stay, the title included; LinkedIn, address and tags still save; the panel shows locked fields as text. Tests in Task 2 (route) and Task 4 (screen).
2. **Someone without Manage relationships**: an Administrator not given it, the module off, an Editor, a student, signed out. Expect: every `ci/v1/rel/…` route refuses with no data; the page and its menu entry are absent; `/wp-json/wp/v2/ci_touchpoint`, `/wp-json/wp/v2/ci_rel_note`, `/?s=<summary text>`, `/?post_type=ci_touchpoint` and feeds show nothing. Tests in Tasks 1 and 2.
3. **Markup in stored text**: an Organization or Contact name, a summary, a note or a tag containing `<img src=x onerror=alert(1)>` or `</script>`. Expect: shown as text everywhere on the page and in the panel; no script runs. Tests in Tasks 3 and 4.
4. **Search input that isn't tidy**: mixed case, extra spaces, part of an email (`dana@acm`), an employer's name to find its Contacts, two words in either order (`lee dana`). Expect: the same matches as the tidy query. Tests in Task 3 (`relMatch`) and an end-to-end search.
5. **Logging a touchpoint on an awkward record**: an empty summary, a future date, a Contact with no Organization, a Contact whose Organization is in the Trash, a deleted record still open in the panel. Expect: the field message and nothing saved; the touchpoint on the Contact only; a 404 message "That record isn't there any more." Tests in Task 2 (route) and Task 4 (screen).

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/relationships/touchpoints.php` | Create | Post types, kinds, pure rules, readers, writers, deleting, Erasure helper. |
| `careers-industry-core/inc/relationships/rest.php` | Create | `ci/v1/rel/…` routes, permission, the index and panel data. |
| `careers-industry-core/inc/relationships/page.php` | Create | Menu entry, page shell, assets and `window.cicRel`. |
| `careers-industry-core/assets/relationships.js` | Create | Shared helpers (`api`, `esc`, dates, search), the lists, the hash router. |
| `careers-industry-core/assets/relationships-panel.js` | Create | The side panel and its folds and forms. |
| `careers-industry-core/assets/relationships.css` | Create | Layout and styles, phone width. |
| `careers-industry-core/careers-industry-core.php` | Modify | The module loop. |
| `careers-industry-core/inc/admin-menu.php` | Modify | `$order`: `cic-relationships` after `cic-accounts`. |
| `careers-industry-core/inc/accounts/core.php`, `inc/accounts/admin.php` | Modify | Log constants, labels, the Filter list. |
| `careers-industry-core/inc/privacy.php` | Modify | The `cic-contacts` eraser also deletes the Contact's touchpoints and notes. |
| `careers-industry-core/inc/uninstall-wipe.php` | Modify | `CIC_WIPE_POST_TYPES`. |
| `dev/checks.php` | Modify | Rules run for real; source checks; JS pure functions. |
| `tests/e2e/specs/43-relationships-page.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php` | Create / Modify | End to end, with `relp-*` helper routes. |
| Docs | Modify | Codebase pages and facts, `docs/developing.md`, `docs/editing.md`, `CONTEXT.md` (Touchpoint entry), READMEs, `docs/agents/`. |

---

### Task 1: Touchpoints and notes, never public

**Model:** most capable (data model).

**Files:**
- Create: `careers-industry-core/inc/relationships/touchpoints.php`
- Modify: `careers-industry-core/careers-industry-core.php` (loop `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'admin', 'contacts-admin' ]`), `inc/accounts/core.php` (log constants, labels), `inc/accounts/admin.php` (Filter list), `inc/privacy.php` (the `cic-contacts` eraser), `inc/uninstall-wipe.php`
- Test: `dev/checks.php`, `tests/e2e/specs/43-relationships-page.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: `cic_contact_get()`, `cic_log()`, `cic_rel_can()`, the `cic_manage_relationships` grant (`cic_contact_grant_cap()`).
- Produces:
  - `cic_tp_register(): void` on `init`: both post types as fixed above.
  - `const CIC_TP_KINDS`.
  - `cic_tp_clean( array $in, string $today ): array`. Pure: returns `[ $fields, $errors ]`, `$fields` with keys `date`, `kind`, `summary`; `$errors` keyed by field with the fixed texts.
  - `cic_note_clean( array $in ): array`. Pure: `[ [ 'text' => … ], $errors ]`.
  - `cic_tp_about( int $org, int $contact, bool $fill ): array|WP_Error`: checks that each non-zero ID is a `ci_org`/`ci_contact` not in the Trash. With `$fill` (touchpoints), a 0 `$org` is filled from the Contact's current Organization when that is a `ci_org` not in the Trash. Returns `[ 'org' => int, 'contact' => int ]`, or a `cic_invalid` error "Choose an Organization or a Contact for this." when both end up 0 or either is bad. Notes pass `$fill` false.
  - `cic_tp_add( array $fields, array $about, int $by ): int|WP_Error`; `cic_note_add( string $text, array $about, int $by ): int|WP_Error`; `cic_note_update( int $id, string $text ): true|WP_Error`.
  - `cic_tp_row( WP_Post $p ): array` and `cic_note_row( WP_Post $p ): array`: the row shapes fixed above.
  - `cic_tp_list( string $on, int $id ): array` and `cic_note_list( string $on, int $id ): array`, `$on` `'org'` or `'contact'`: rows, newest first, no limit.
  - `cic_tp_last_dates(): array`: `[ 'org' => [ id => 'Y-m-d' ], 'contact' => [ id => 'Y-m-d' ] ]`, from one `$wpdb` query over published touchpoints, not one per record.
  - `cic_tp_delete( int $id, int $by ): true|WP_Error` and `cic_note_delete( int $id, int $by ): true|WP_Error`: refuse anything not of its type; log (`touchpoint_deleted` / `note_deleted`, subject the Organization or else the Contact, actor `$by`); then `wp_delete_post( $id, true )`.
  - `cic_tp_erase_for_contact( int $cid ): int`: deletes every touchpoint and note whose contact meta is `$cid`, without logging; returns how many.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`, a new block "Relationships: touchpoints and notes". Lift the pure functions and run them:
  - `cic_tp_clean` with today `2026-12-07`:
    - `{date:'', kind:'email', summary:' Hi '}` gives date `2026-12-07`, summary `Hi`, no errors;
    - `2026-12-08` gives the "no later than today" text; `2026-02-30`, `12/01/2026` and `1949-12-31` give "use a real date";
    - kind `nope` gives the Type text; summary `'  '` gives "Add a line about what happened.";
    - a 2,500-character summary comes back 2,000 long with no error;
    - `CIC_TP_KINDS` has the 16 keys in order, `email` first.
  - `cic_note_clean`: `'  '` gives "Write the note first."; 6,000 characters come back 5,000 long.
  - Source checks:
    - both post types are registered with `'public' => false`, `'show_in_rest' => false`, `'exclude_from_search' => true`, `'publicly_queryable' => false`, `'rewrite' => false`, `'query_var' => false`, `'show_ui' => false`, `'can_export' => false` and `'delete_with_user' => false`, and capability `cic_manage_relationships`;
    - `cic_tp_delete` and `cic_note_delete` call `cic_log` before `wp_delete_post`;
    - `wp_delete_post` appears in `touchpoints.php` only in `cic_tp_delete`, `cic_note_delete` and `cic_tp_erase_for_contact`;
    - `CIC_LOG_REL_ACTIONS` and `CIC_LOG_ORG_ACTIONS` list `touchpoint_deleted` and `note_deleted`, and labels exist;
    - the `cic-contacts` eraser calls `cic_tp_erase_for_contact` before `wp_delete_post`, and its exporter names neither post type;
    - `CIC_WIPE_POST_TYPES` lists both;
    - neither `ci_touchpoint` nor `ci_rel_note` appears in `inc/site-data.php`, `inc/accounts/rest.php`, `inc/accounts/directory.php`, `inc/accounts/alumni.php` or `inc/emails.php`;
    - the module loop is in order.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks FAIL, the rest pass.
- [ ] **Step 3: Implement** `touchpoints.php` and the changes listed.
- [ ] **Step 4: Run** `php dev/checks.php` and `vendor/bin/phpcs`. Expected: pass.
- [ ] **Step 5: End to end.**
  - Helper routes in `ci-e2e.php`, documented in a comment block like spec 42's:
    - `POST /ci-e2e/v1/relp-reset`: deletes every post marked `cic_e2e_relp` (Organizations, Contacts, touchpoints, notes) and every touchpoint and note about a marked Organization or Contact; deletes `cic_rel_on`; removes `cic_rel_manage` from the admin.
    - `POST /ci-e2e/v1/relp-seed`: JSON `{ orgs: [ { name, type?, rel?, level?, loc?, domains? } ], contacts: [ { name, email?, title?, org? (index into orgs), class_year?, degree?, tags? } ], touchpoints: [ { org?, contact?, date, kind, summary } ] }` (indexes into the arrays above). It creates each through the real writers (`cic_org_create()` then `cic_rel_set()`/level meta; `cic_contact_save_fields()`; `cic_tp_add()`), marks each, and returns `{ orgs: [ids], contacts: [ids], touchpoints: [ids] }`.
    - `GET /ci-e2e/v1/relp-list?on=org|contact&id=`: `{ touchpoints: cic_tp_list(), notes: cic_note_list() }`.
    - `POST /ci-e2e/v1/relp-erase` `{ email }`: runs the `cic-contacts` eraser callback with page 1 and returns its result.
  - Create `43-relationships-page.spec.js` (serial; `relp-reset` in `beforeAll` and `afterAll`; reuse spec 42's `givePermission()` by copying it), with:
    - "touchpoints and notes are on no public page". Seed an Organization "E2E Relp Quokka Ltd" and a touchpoint with summary "Zanzibar quokka lunch". Signed out: no "Zanzibar" on `/?s=Zanzibar`, `/?post_type=ci_touchpoint`, `/?post_type=ci_rel_note`, `/feed/?post_type=ci_touchpoint` or `/wp-sitemap.xml`; `/wp-json/wp/v2/ci_touchpoint` and `/wp-json/wp/v2/ci_rel_note` are 404; `/wp-json/wp/v2/search?search=Zanzibar` is empty. As the student, `GET /wp-json/ci/v1/me` doesn't contain it.
    - "an Erasure of a Contact removes its touchpoints and notes, and keeps the Organization's other ones". Seed an Organization, a Contact there with email `e2e.relp.erase@example.com`, a touchpoint about both, and a touchpoint about the Organization only. After `relp-erase`, `relp-list` for the Organization holds only the second touchpoint.
  - Run `43-relationships-page`, `42-contacts` and `41-relationships`. Expected: pass.
- [ ] **Step 6: Docs.** A codebase page and facts for `touchpoints.php`. Changed entries: `CIC_LOG_ORG_ACTIONS`, `CIC_LOG_REL_ACTIONS`, `cic_log_label`, the activity log screen, `cic_priv_groups` (the `cic-contacts` eraser), `CIC_WIPE_POST_TYPES`, and the module loop on `careers-industry-core.mdx`. The spec page for `43-relationships-page`. The `CONTEXT.md` Touchpoint entry: add that one touchpoint can be about an Organization and a Contact at once, and that notes are free text staff write on either. Then stamp, index and coverage.
- [ ] **Step 7: Commit** `feat(relationships): touchpoints and notes`.

### Task 2: The staff REST routes

**Model:** most capable (staff-only and locked fields).

**Files:**
- Create: `careers-industry-core/inc/relationships/rest.php`
- Modify: `careers-industry-core/careers-industry-core.php` (loop `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'admin', 'contacts-admin', 'rest' ]`)
- Test: `dev/checks.php`, `tests/e2e/specs/43-relationships-page.spec.js`

**Interfaces:**
- Consumes: Task 1; `cic_orgs_all()`, `cic_org_get()`, `cic_org_details()`, `cic_org_members()` (or one `get_users` by `cic_org` for the index), `cic_org_relationship()`, `cic_rel_clean_choice()`, `cic_rel_set()`, `cic_org_clean_details()`, `cic_org_save_details()`, `cic_clean_domains()`, the Contact pipeline named in the rules, `CIC_CONTACT_FIELD_LABELS`, `CIC_ACCT_MAJORS`, `cic_bad()`.
- Produces:
  - `cic_rel_rest_can(): true|WP_Error` (401 / 403 as fixed).
  - `cic_rel_private( $data, int $status = 200 ): WP_REST_Response` with `Cache-Control: no-store, private`.
  - `cic_rel_index_data(): array`, `cic_rel_org_panel( int $oid ): array`, `cic_rel_contact_panel( int $cid ): array` (`[]` when missing): the shapes fixed above.
  - `cic_rel_find( array $parts ): string`. Pure: lowercases (`mb_strtolower`), joins non-empty parts with one space, collapses whitespace.
  - `cic_rel_org_save( int $oid, array $in ): true|WP_Error` and `cic_rel_contact_save( int $cid, array $in, bool $create ): int|WP_Error`: the edit rules; errors are `cic_bad()` with `fields` keyed by the body names.
  - The routes fixed above, registered on `rest_api_init`.

- [ ] **Step 1: Write the failing checks:**
  - `cic_rel_find( [ 'Acme  Studio', '', 'DANA@Acme.com' ] )` is `acme studio dana@acme.com`.
  - Source checks:
    - every `register_rest_route` in `rest.php` uses `'permission_callback' => 'cic_rel_rest_can'`, and `cic_rel_rest_can` calls `cic_rel_can`;
    - every callback returns through `cic_rel_private`;
    - `cic_rel_contact_save` calls `cic_contact_locked`, `cic_contact_clean`, `cic_contact_validate`, `cic_contact_save_fields` and `do_action( 'cic_contact_saved'` in that order;
    - `cic_rel_org_save` calls `cic_rel_clean_choice` before `cic_rel_set`, and doesn't name `cic_org_level`, `cic_org_listed`, `cic_org_strip` or `cic_type`;
    - the `/rel/` routes are registered only in `inc/relationships/rest.php`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement** with the shapes, rules and wording in Global Constraints.
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end** in `43`. Use `restNonce(page)` and `page.request` with `X-WP-Nonce`.
  - "the relationship routes refuse anyone without Manage relationships". For each route (GET index, GET org, POST touchpoints, DELETE a touchpoint, POST notes): signed out 401; the student, the Editor and the admin without the permission 403; the admin with it but `cic_rel_on` `'0'` 403. No response body contains a seeded name.
  - "the index finds Organizations and Contacts". Seed "E2E Relp Acme Studio" (employer, Engaged, domain `relpacme.test`) with the Contact "E2E Relp Dana Lee" (`dana@relpacme.test`, title "Design director") and a touchpoint dated 100 days ago, and a Prospect "E2E Relp Prospect Co". The index has both Organizations with the right `rel`, `last` and `contacts` 1; Dana's `orgName` is Acme's name; Acme's `find` contains `dana@relpacme.test`.
  - "logging and deleting a touchpoint". POST a touchpoint from Dana's panel (`contact` Dana, `org` 0): 201, and both Dana's and Acme's panels list it. An empty summary, a date of tomorrow and kind `nope` each give 400 with the field message and save nothing. A Contact with no Organization gets a touchpoint on the Contact only. DELETE removes it, and the activity log (`relp-` helpers or the Activity screen) shows "Touchpoint deleted".
  - "notes are added, edited and deleted". Add, edit (the row's `edited` is set), delete with "Note deleted" logged.
  - "editing an Organization from the panel". POST `name`, `loc` and `domains`: saved. `relationship: 'partner'` is refused; `relationship: 'prospect'` for an Organization with a Member (reuse `rel-link` from spec 41 to add one) is refused with the Relationship box's text; `relationship: 'dormant'` saves and logs. Listed and In the Strip are unchanged (read them back with spec 41's `rel-state`).
  - "a connected Contact's account fields can't be edited from the panel". (`afterAll` also posts spec 42's `contact-reset`.) Make an alumni account and a Contact with its email (spec 42's `contact-account` and `contact-make` routes connect them). POST `name`, `email`, `phone`, `class_year`, `linkedin` and `tags`: the name, email, phone and class year stay the account's, LinkedIn and tags are saved. The panel's `locked` lists the account's fields.
  - "creating a Contact from the panel". POST `/rel/contacts` with a name, an email and `org` Acme: 201, and Acme's panel lists it. A student's email (`USERS.student`) and a class year of next year are refused with phase 3's texts.
  - Run `43`, `42` and `41`. Expected: pass.
- [ ] **Step 6: Docs.** A codebase page and facts for `rest.php`; the module loop. Stamp, index, coverage.
- [ ] **Step 7: Commit** `feat(relationships): staff routes for the Relationships page`.

### Task 3: The Relationships page: lists and search

**Model:** most capable (the page's design).

**Files:**
- Create: `careers-industry-core/inc/relationships/page.php`, `careers-industry-core/assets/relationships.js`, `careers-industry-core/assets/relationships.css`
- Modify: `careers-industry-core/careers-industry-core.php` (loop: full list), `inc/admin-menu.php` (`$order`)
- Test: `dev/checks.php`, `tests/e2e/specs/43-relationships-page.spec.js`

**Interfaces:**
- Consumes: Task 2's routes and shapes.
- Produces:
  - `cic_rel_page_menu(): void` on `admin_menu`; `cic_rel_page(): void` (the shell: heading, tabs, search, segment and filter bars, count line, list region `aria-live="polite"`, an empty panel container `#cic-rel-panel` and scrim); `cic_rel_page_assets( string $hook ): void` on `admin_enqueue_scripts`.
  - In `relationships.js`, on `window.cicRel` (top-level named functions, so `js_fn_src()` can lift them; no braces inside their strings):
    - `function relEsc( s )`: escapes `& < > " '`.
    - `function relMatch( find, q )`: true when every word of `q` (lowercased, split on whitespace) is in `find`; an empty `q` matches.
    - `function relDays( from, to )`: whole days between two `Y-m-d` strings, computed in UTC.
    - `function relSince( last, today )`: the last touchpoint line.
    - `function relDate( ymd )`: the AP date ("Dec. 4, 2026"; "Sept. 9, 2026"; "June 1, 2026").
    - `function relQuiet( org, today )`: the quiet rule.
    - `function relClassLine( c )`: "GD ’19", "ID ’05", "Class of 2019".
    - `cicRel.api( path, opts )`: fetch as `account.js`'s `api()` does (nonce header, JSON, `credentials: 'same-origin'`, `cache: 'no-store'`); rejects with an Error carrying `.status` and `.data`.
    - `cicRel.load()`: fetches the index; `cicRel.render()`; `cicRel.open( kind, id, opener )`: sets the hash and calls `cicRel.panel.open()` when Task 4 has defined it (in this task, opening only sets the hash); `cicRel.refresh()`: reloads the index and re-renders, keeping the query, segment, filters and scroll.
- [ ] **Step 1: Write the failing checks.** Lift each pure function with `js_fn_src()` and run it with `js_run()`:
  - `relEsc('<img src=x onerror="a">&\'')` has no `<`, `>`, `"` or `'` left;
  - `relMatch('e2e acme studio dana@acme.com design director', '  DANA@acm ')` is true; `'lee dana'` against `'dana lee'` is true; `'dana x'` is false; `''` is true;
  - `relSince('', '2026-12-07')` "No touchpoints yet"; same day "Last touchpoint today"; one day "Last touchpoint 1 day ago"; 59 days "… 59 days ago"; 100 days "Last touchpoint 3 months ago"; 800 days "Last touchpoint 2 years ago"; a date across the March clock change counts whole days;
  - `relDate`: `2026-12-04` "Dec. 4, 2026", `2026-09-09` "Sept. 9, 2026", `2026-06-01` "June 1, 2026", `2026-03-03` "March 3, 2026";
  - `relQuiet`: Engaged with `last` 90 days ago true, 89 false, `''` true; Prospect and Dormant false;
  - `relClassLine`: `{classYear:'2019',degree:'gd'}` "GD ’19"; `{classYear:'2019',degree:''}` "Class of 2019"; `{classYear:'',degree:'gd'}` "".
  - Source checks: `$order` has `cic-relationships` after `cic-accounts` and before `edit.php?post_type=ci_contact`; the page's capability is `cic_manage_relationships`; the assets load only on the page's hook; the inline config uses `JSON_HEX_TAG`; in `relationships.js` every `innerHTML` assignment's string uses `relEsc(` for interpolated values (a check that no `' + x.` concatenation into markup skips it, matching phase 1's style of source checks); the module loop is complete.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement** the page and lists with the wording and phone-width rules in Global Constraints. Look at `screenshots/01-partners-list.png`, `04-alumni-list.png` and `06-partners-phone.png` in the design reference for layout; use WordPress admin's own colours and type (`wp-admin` buttons, `.button`, `.button-primary`), not the OS's identity. Search input is debounced 150 ms. Tabs, segments and filters are real `<button>`s with `aria-pressed` (segments) or `aria-selected` in a `role="tablist"` (tabs).
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end** in `43`:
  - "the page is in the menu only with Manage relationships". The admin without the permission has no "Relationships" menu item and `admin.php?page=cic-relationships` shows "Sorry, you are not allowed to access this page."; with the permission it shows the heading "Relationships".
  - "one search finds Organizations and Contacts by name, email or employer". With Task 2's seed: typing `relpacme.test` lists Acme under "Organizations" and Dana under "Contacts"; `Dana Lee` and `lee dana` list Dana; `E2E Relp Acme` lists Acme and, under Contacts, Dana (employer); the count line says "{n} matches for “…”"; `zzzz-nothing` shows the empty text.
  - "segments and filters". Acme shows under Active with "90+ days quiet" and under "Quiet 90+ days"; the Prospect shows under Prospects only; the counts in each segment match the rows. On Contacts, the tag and class year selects narrow the list.
  - "markup in names shows as text". Seed an Organization named `E2E Relp <img src=x onerror=window.__x=1>`; the row shows the literal text and `window.__x` is undefined.
  - "a phone can search and scroll the segments" at `{ width: 375, height: 800 }`: the search fills the width, the segment bar scrolls sideways (`scrollWidth > clientWidth`), and no element is wider than the viewport.
  - Run `43`, `42`, `05-permissions` and `07-accessibility` (add the page to its admin list if it has one). Expected: pass.
- [ ] **Step 6: Docs.** Codebase pages and facts for `page.php`, `relationships.js` and `relationships.css` (as `assets/admin-js.mdx` and `admin-css.mdx` are); the `admin-menu.php` entry. Stamp, index, coverage.
- [ ] **Step 7: Commit** `feat(relationships): the Relationships page`.

### Task 4: The side panel

**Model:** most capable (the panel's design).

**Files:**
- Create: `careers-industry-core/assets/relationships-panel.js`
- Modify: `inc/relationships/page.php` (enqueue it after `cic-relationships`), `assets/relationships.css`
- Test: `dev/checks.php`, `tests/e2e/specs/43-relationships-page.spec.js`

**Interfaces:**
- Consumes: Task 2's routes and shapes; Task 3's `cicRel.api`, `relEsc`, `relDate`, `relSince`, `relClassLine`, `cicRel.open`, `cicRel.refresh`.
- Produces: `cicRel.panel = { open( kind, id, opener ), close() }`, and in `relationships-panel.js` the top-level pure functions:
  - `function relFoldOpen( saved, kind, fold, dflt )`: the remembered state when `saved[ kind + ':' + fold ]` is a boolean, else `dflt`.
  - `function relTpLine( row, on )`: "Email with Dana Lee" (on `org`, when `contactName`), "Email at Acme Studio" (on `contact`, when `orgName`), else the kind label.
  - `function relFoldSummary( fold, data )`: each fold's closed summary text, as fixed above.
- [ ] **Step 1: Write the failing checks** (`js_fn_src()`/`js_run()`):
  - `relFoldOpen({'org:details':true}, 'org', 'details', false)` true; `({}, 'org', 'details', false)` false; `({'org:details':false}, 'org', 'details', true)` false;
  - `relTpLine` gives the three forms above;
  - `relFoldSummary('touchpoints', { touchpoints: [ { date: '2026-12-04' }, … ] })` "2, latest Dec. 4, 2026", and "None yet" for none; `('contacts', …)` with five Contacts "Ana, Ben, Cy +2".
  - Source checks: the panel has `role="dialog"` and `aria-modal="true"`; Escape closes it; closing returns focus to the opener; every `innerHTML` interpolation uses `relEsc(`; `relationships-panel.js` is enqueued with `cic-relationships` as a dependency.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement** with the wording, folds and phone-width rules in Global Constraints. Match the layout of `screenshots/02-partner-panel.png`, `03-partner-contacts-details.png` and `05-alumni-panel.png`. "Log touchpoint" in the header opens the log fold, scrolls it into view (smoothly unless reduced motion) and focuses "What happened". After any save, call `cicRel.refresh()` so the list's rows and counts follow. A 404 on open or save shows "That record isn't there any more." in the panel.
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end** in `43`:
  - "log a touchpoint without leaving the panel". Open Acme from the list: the panel shows its name, the Relationship select, Dana under Contacts, and "Log touchpoint". Press it, choose "Call", "With" Dana, type "Talked about spring internships.", press "Log touchpoint". The Touchpoints fold shows "Call with E2E Relp Dana Lee" and the text; the list row behind says "Last touchpoint today" and no longer "90+ days quiet". Empty "What happened" shows "Add a line about what happened." and logs nothing.
  - "notes, and deleting with a confirm". Add a note, edit it (", edited"), delete it accepting the confirm; dismissing the confirm keeps it.
  - "edit details and Contacts in place". Change Acme's location and Relationship (Dormant) and save; edit Dana's job title in the Contacts fold; "Add a contact" makes "E2E Relp Sam Ortiz" there; "Remove" Sam (accept the confirm) and Sam's own panel shows Acme under "Past organizations". A Partner shows the disabled select with the help text.
  - "a connected Contact's panel shows account fields read-only". Its Details show the connected sentence and no inputs for name, email, phone, job title, class year or degree; LinkedIn and tags save.
  - "links and keyboard". Loading `#contact-{Dana}` opens Dana's panel; the Organization link in it opens Acme's; Escape closes and focus returns to the row's button; folds opened stay open after reopening (`cicRelFolds`).
  - "markup in a summary and a note shows as text" (`<img src=x onerror=window.__y=1>`; `window.__y` undefined).
  - "the panel works on a phone" at `{ width: 375, height: 800 }`: the panel is the viewport's width, the close button is at least 44 px square, the top bar stays visible after scrolling to Details, and a touchpoint can be logged.
  - Run the whole of `43`, and `42`, `41`, `07-accessibility`. Expected: pass.
- [ ] **Step 6: Docs.** A codebase page and facts for `relationships-panel.js`; the changed entries for `page.php` and `relationships.css`. Stamp, index, coverage.
- [ ] **Step 7: Commit** `feat(relationships): the side panel`.

### Task 5: Documentation close-out and the full run

**Model:** mid-tier.

- [ ] **Step 1:** `cd docs/site && npm run index && npm run coverage` until nothing is missing, orphan or stale.
- [ ] **Step 2: Prose sweep** (AGENTS.md step 3).
  - Sweep for every changed function and constant (`CIC_LOG_ORG_ACTIONS`, `CIC_LOG_REL_ACTIONS`, `cic_log_label`, `cic_priv_groups`, `CIC_WIPE_POST_TYPES`, the module loop, `cic_admin_menu`'s order) and for the behaviours: touchpoints, notes, the Relationships page, search, the panel, Erasure of a Contact's touchpoints. Cover overviews, other entries, tours, lessons, quizzes, `docs/site/src/data/glossary.json`, `docs/*.md`, the READMEs and `CONTEXT.md`.
  - Add to `docs/developing.md` a section "### Relationships: touchpoints and the Relationships page (phase 4)" after phase 3's, with the same bold labels: **Files**, **Stored in**, **Routes**, **The page**, **Log actions**, **Known limits**, **Tests** (spec 43 and its `relp-*` helpers).
  - Add to `docs/editing.md` a staff section "The Relationships page": who sees it, searching, segments and filters, the panel, logging a touchpoint, notes, editing in place and what stays on the edit screens, deleting.
  - Add the new files to `careers-industry-core/README.md`, and `43-relationships-page` to `tests/e2e/README.md`.
- [ ] **Step 3:** `npm run agents`, and commit `docs/agents/`. `npm run check` passes.
- [ ] **Step 4:** Run `php dev/checks.php`, `vendor/bin/phpcs`, `node tools/site-text.js --check`, `python3 tools/patterns.py --check`, `node tools/prune-sections.js --check`, and the full end-to-end suite (`npm run e2e`). Expected: all pass; report any failure with its output. Before judging a failure in a spec this branch doesn't touch, rebuild the test site (`npm run e2e:stop && npm run e2e:start`) and run that spec again.
- [ ] **Step 5: Commit** `docs: close out relationships phase 4`.
