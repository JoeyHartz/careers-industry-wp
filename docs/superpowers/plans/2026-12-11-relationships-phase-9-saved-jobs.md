# Relationships phase 9: Saved jobs report and Add as prospect

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** Staff with Manage relationships see which students saved which job postings, counted per Organization, on each Organization's side panel and on a new Saved jobs tab of the Relationships page, with a CSV export; and they see the employers in the job feed that match no Organization, each with Add as prospect, which makes it a Prospect and takes it off the list.

**Architecture:**
- A new module file `careers-industry-core/inc/relationships/saved.php` holds the pure rules (keys, hosts, job sites, matching, grouping) and the readers that build the report from every student account's `cic_saved`, the job feed (`cic_jobs_fetch()`, `inc/jobs.php`) and approved partner jobs (`cic_jobsub_public()` plus their `cic_org` meta, `inc/accounts/submissions.php`). It is loaded in the module loop in `careers-industry-core/careers-industry-core.php`, after `people`.
- Routes go in `inc/relationships/rest.php` under `ci/v1/rel/saved…`, with `cic_rel_rest_can`, `cic_rel_private()` and `cic_rel_args()`, as phases 4 to 8 do. `cic_rel_org_panel()` gains a `saved` key.
- Add as prospect writes only through `cic_org_create()` and `cic_rel_org_save()`, as the phase 5 import does (`inc/relationships/import.php:1477`).
- The screen is a sixth tab of the Relationships page (`inc/relationships/page.php`, `assets/relationships.js`) drawn by a new `assets/relationships-saved.js` (`cicRel.saved.show`), styled in `assets/relationships.css`; the panel's Saved jobs fold is drawn in `assets/relationships-panel.js`. The prototype on `prototype/saved-jobs-tab` (6353927) is reference only: nothing is copied or merged from it.

**Tech stack:** PHP 8.0–8.3 with WordPress, vanilla JavaScript, CSS; `dev/checks.php` (pure checks with `lift()`), PHPCS, Playwright end-to-end specs in `tests/e2e/specs/`, the Learn docs site in `docs/site/`.

**Spec:** docs/superpowers/specs/2026-12-06-relationships-design.md, phase 9 (and its `## Design` section, Winner A with C's row), and Global constraints. Progress log: docs/superpowers/specs/2026-12-06-relationships-progress.md (read phase 8's "For the next phase").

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
  - File `careers-industry-core/inc/relationships/saved.php`; module loop entry `'saved'` right after `'people'`.
  - Constant `CIC_SJ_JOB_SITES` (job-site hosts, below). Pure functions: `cic_sj_key( array $p ): string`, `cic_sj_parse_key( string $key ): array`, `cic_sj_host( string $url ): string`, `cic_sj_job_site( string $host ): bool`, `cic_sj_match( array $posting, array $look ): int`, `cic_sj_group( array $postings, array $saves, array $look ): array`, `cic_sj_employers( array $postings, array $saves, array $look ): array`.
  - Readers: `cic_sj_postings(): array` (returns `[ 'postings' => [...], 'feed' => [ 'state', 'asOf' ] ]`), `cic_sj_look(): array`, `cic_sj_saves(): array`, `cic_sj_report(): array`, `cic_sj_for_org( int $oid ): array`, `cic_sj_csv( int $by ): array`. Writer: `cic_sj_add_prospect( string $name, int $by )`, returning `[ 'id', 'name' ]` or a `WP_Error`.
  - Routes: `GET ci/v1/rel/saved`, `GET ci/v1/rel/saved/export`, `POST ci/v1/rel/saved/prospect` (arg `name`). Callbacks `cic_rel_rest_saved`, `cic_rel_rest_saved_export`, `cic_rel_rest_saved_prospect`.
  - Log action `saved_export` (label "Saved jobs exported"), subject 0, in `CIC_LOG_REL_ACTIONS` and the activity log's Filter list. Add as prospect logs nothing new: `cic_org_create()` logs `org_created` and the Relationship change logs `org_relationship`.
  - Screen: tab `#cic-rel-tab-saved` (`data-tab="saved"`, last in `TABS`), panel `<div class="cic-rel__saved" id="cic-rel-saved" role="tabpanel" aria-labelledby="cic-rel-tab-saved" hidden>`, script `careers-industry-core/assets/relationships-saved.js` (handle `cic-relationships-saved`, after `cic-relationships-people`), `window.cicRel.saved = { show }`, CSS class prefix `cic-rel-sj__` in `assets/relationships.css`. `&tab=saved` and `&tab=saved&seg=employers` in the address open the tab and segment. Pure top-level helpers in the script: `relSjCount( data )`, `relSjEmpCount( data )`, `relSjFeedLine( feed )`, `relSjStudent( s )`.
  - Panel fold key `saved`, after `touchpoints` in `FOLDS.org`, title "Saved jobs", closed by default (`dflt` false).
  - Test spec `tests/e2e/specs/48-saved-jobs.spec.js`; helper routes `sj-reset`, `sj-seed`, `sj-feed` in `tests/e2e/mu-plugins/ci-e2e.php`; test records titled or named with the prefix `E2E SJ ` and marked with meta `cic_e2e_sj`.
- **Data shapes.**
  - A saved key is `link|title|company|location`, built from the raw feed values (`site.js:124`). `cic_sj_key( $p )` builds it the same way from a posting array. `cic_sj_parse_key( $key )` returns `[ 'link', 'title', 'company', 'location' ]`: link is the first part, location the last, company the second-to-last, and title every part between joined with `|`; a key with fewer than four parts returns empty strings for the missing ones, title taking the whole key when there is no `|`.
  - A posting (internal): `[ 'key', 'title', 'company', 'location', 'link', 'org' (int, 0 when none: only partner jobs carry one, from their `cic_org` meta), 'live' (bool: in today's feed or partner list) ]`.
  - `cic_sj_saves()`: `[ key => [ student IDs ] ]` over every account whose `cic_user_kind()` is `student`, reading `cic_saved`.
  - A student row: `[ 'id', 'name' (display name), 'program' (`cic_user_major_label()`, may be ''), 'year' (int `cic_grad_year`, 0 when none), 'edit' (`get_edit_user_link()`) ]`. Never an email.
  - `GET rel/saved` answers:
    ```
    { orgs: [ { id, name, rel, students, postings: [ { title, company, location, live, students: [ student rows ] } ] } ],
      none: { students, postings, companies: [ names ] },
      total: { students, postings },
      feed: { state: 'ok' | 'stale' | 'failed', asOf: 'M j, Y, g:i a' or '' },
      employers: [ { name, domain, open, saves } ] }
    ```
    `orgs` sorted by `students` (distinct students) descending, then name; each Organization's `postings` by student count descending, then title; students by name. `none` counts saved postings that match no Organization (`companies` distinct, by first spelling seen, sorted). `total.students` is distinct students with at least one counted save; `total.postings` distinct saved keys.
  - `cic_rel_org_panel()` gains `saved: { students, postings: [ same posting shape ] }` (`students` 0 and `postings` [] when none).
  - `GET rel/saved/export` answers `{ filename: 'saved-jobs-Y-m-d.csv', rows, csv }`; columns `organization`, `posting`, `company`, `location`, `student`, `program`, `class_year`, `report_date` (`Y-m-d`, site time), one row per saved posting per student, written with `cic_csv_write()`; unmatched rows have an empty `organization`. Rows ordered as the screen orders them, unmatched last.
  - `POST rel/saved/prospect` answers 201 `{ id, name, message }`, or 400 with `{ code, message, data: { status: 400, fields: { name } } }`.
  - An employer row: `[ 'name', 'domain' (a non-job-site host of one of its postings' links, '' when none), 'open' (its postings in today's feed), 'saves' (distinct students who saved any of them) ]`, sorted by saves, then open, both descending, then name.
- **Wording.** Staff strings use curly apostrophes (’), as every staff string does. Plurals: "1 student", "2 students", "1 posting", "2 postings", "1 open posting", "1 save", "1 employer".
  - Tab: "Saved jobs". Segments: "Report" and "Not yet Organizations" with the count in `.cic-rel__n` (no count when 0).
  - Report count line: "{n} students saved {m} postings." / "No saved jobs yet."
  - Report row: Organization name (button opening its panel), then "{n} students · {m} postings", then the opener button "Postings and students" (`aria-expanded`); opened: one line per posting "{title} · {n} students" with " (no longer in the job feed)" after the title when not live, opening (a button, `aria-expanded`) to its students: the name as a link to `edit`, then " {Program}, {year}" (whichever are present).
  - Last report row (only when `none.postings` > 0): "Not an Organization yet", then "{companies, joined with ", "}", then "Add them from " + a button "Not yet Organizations" + ".".
  - Report button: "Export CSV". After export, the count line keeps its text; a failure shows "Couldn’t export. Try again." in the status line.
  - Employers count line: "{n} employers in the job feed aren’t Organizations yet." / "Every employer in the job feed is an Organization."
  - Feed line on the employers segment: state `stale`: "From the job feed as of {asOf}."; state `failed`: "The job feed couldn’t be read, so this list is empty for now. The report still counts saved jobs."; state `ok`: nothing.
  - Employer row: name; "{n} open postings · {n} saves" plus " · {domain}" when there is one; button "Add as prospect" with `<span class="screen-reader-text"> {name}</span>` inside it.
  - After Add: the row's status line (`tabindex="-1"`, focused) "Added {name} as a Prospect." and a button "Open" opening its panel. A refusal shows its message in the row's status line and the button stays.
  - Refusals: "That employer isn’t in the job feed any more." and "That employer is already an Organization."
  - Show more: "Show {n} more" (25 at a time), as `relationships.js` writes it.
  - Fold: title "Saved jobs"; closed summary "{n} students, {m} postings" or "None yet"; body "{n} students saved {m} of its postings." then the postings as in the Report row, or "No student has saved this Organization’s postings yet."
  - Loading: the page's existing "Loading…" line in the tab while `rel/saved` is out. A failed load: "Couldn’t load saved jobs. Reload the page to try again."
- **The rules.**
  - **Who counts:** only accounts whose `cic_user_kind()` is `student`. Alumni, faculty, partners and staff who saved jobs are not counted. Keys are de-duplicated per account.
  - **Postings:** today's feed (`cic_jobs_fetch()`, including its last good copy) plus approved partner jobs (`cic_jobsub_public()`, the Organization from the `ci_job_sub` post's `cic_org` meta, the post ID from the `id` `sub-{ID}`). A saved key not among them is still counted, parsed with `cic_sj_parse_key()`, `live` false. A `WP_Error` from the feed is state `failed` (partner jobs still count); a copy older than its "Refresh every" time while `cic_jobs_fail` is set is `stale` with `asOf` from the `cic_jobs_stale` option's `time`; else `ok`. `asOf` is `wp_date( 'M j, Y, g:i a' )`.
  - **Matching a posting to an Organization** (`cic_sj_match`): its `org` when it is a live, non-trashed Organization; else exactly one Organization whose name key (`cic_imp_name_key()`) equals the company's; else, when the link's host is not a job site, exactly one Organization whose `cic_domains` contains that host or whose `cic_org_site` host equals it (a leading `www.` dropped on both sides, and a host also matching a domain it ends with, `jobs.acme.com` → `acme.com`); else 0. Several candidates count as 0. Prospects are matched (the report is staff-only). Organizations in the Trash or drafts are never matched.
  - **Job sites** (`CIC_SJ_JOB_SITES`): `joinhandshake.com`, `handshake.com`, `greenhouse.io`, `lever.co`, `myworkdayjobs.com`, `workday.com`, `linkedin.com`, `indeed.com`, `smartrecruiters.com`, `ashbyhq.com`, `icims.com`, `jobvite.com`, `bamboohr.com`, `workable.com`, `glassdoor.com`, `ziprecruiter.com`, `wellfound.com`, `applytojob.com`, `recruitee.com`, `breezy.hr`, `taleo.net`, `successfactors.com`, `jazzhr.com`, `paylocity.com`, `ultipro.com`, `dayforcehcm.com`, `adp.com`, `illinois.edu`. A host is a job site when it equals one or ends with `.` + one.
  - **Not yet Organizations:** employers are the live feed postings (not partner jobs, which always have an Organization) grouped by the company's name key; a group is listed when no posting in it matches an Organization. Postings with an empty company are left out.
  - **Add as prospect:** the server looks the name up by name key in its own current employer list (the client's value is only a key). Not in the list: 400 "That employer isn’t in the job feed any more." An Organization (any Relationship, not Trashed) with that name key now exists: 400 "That employer is already an Organization." Otherwise `cic_org_create( $name, 'employer' )`, then `cic_rel_org_save( $id, [ 'relationship' => 'prospect', 'site' => 'https://' . $domain ] )` (site only when `domain` is set). A failure after creating returns the `WP_Error` and leaves the Organization (nothing deletes on its own). The new Organization is a Prospect, so no public path shows it (phase 2's `cic_org_is_prospect()` checks).
  - **Who sees it:** every route needs `cic_rel_rest_can` (401 signed out, 403 without Manage relationships). The tab, the fold and the routes don't exist for others; the module switch (`cic_rel_on()`) hides the tab with the page. Nothing here is added to any public route, feed, email or the privacy export (students' own `cic_saved` export is unchanged).
  - **Nothing for students changes:** `POST /me/saved`, the Save button and the account's Saved jobs tab are untouched.
  - **Cost:** the report is computed per request (no cache): one `get_users()` for students with `cic_saved`, `update_meta_cache` before loops. A site with up to 2,000 students and 500 saves each is the size to keep under a second; no cache is added (Ruling 6).

## Rulings (to go in the progress log)

1. Ruling: only accounts whose kind is `student` count as students who saved — the brief says "which students saved which jobs", and alumni and partner saves would muddy "student interest" — cost if wrong: staff miss alumni interest; adding alumni is a one-line change in `cic_sj_saves()`.
2. Ruling: a saved posting that has left the feed still counts, matched by its key's company and link, and is marked "(no longer in the job feed)" — the brief's success measure counts every account's `cic_saved`, and saves outlive postings — cost if wrong: counts include old postings; a filter is small.
3. Ruling: matching is partner job's Organization, then exact name key, then a non-job-site link host against the Organization's email domains and website — the brief says "by domain or name", and feed postings carry no employer domain, only an apply link, often a job site's — cost if wrong: a few employers listed under the wrong heading; the job-site list is one constant.
4. Ruling: an ambiguous match (two Organizations with one name key, or one host) counts as no match — a wrong Organization would put students' interest on the wrong record — cost if wrong: the employer shows under Not yet Organizations, where Add refuses it as already an Organization.
5. Ruling: Add as prospect creates through `cic_org_create()` then `cic_rel_org_save()`, as the import does, so the log shows `org_created` and two `org_relationship` rows (none → engaged, engaged → prospect) — reusing the writers keeps Prospect rules and cache busts in one place — cost if wrong: one extra log row.
6. Ruling: no cache; the report is built on each request — staff-only, opened rarely, and a cache would show stale counts right after an Add — cost if wrong: a slow tab on a very large site; a transient keyed on the feed and a saves stamp can be added.
7. Ruling: the export is logged (`saved_export`, "{n} rows"), as phase 5 logs `rel_export` — it is a file of student names leaving the site — cost if wrong: one log row per export.
8. Ruling: the student link goes to the account's edit screen (`get_edit_user_link()`), and no email is in the report or the CSV — the design's answer to question 12 — cost if wrong: staff look the email up on the account.
9. Ruling: no domain word is added; "Saved jobs" is the screen's name — the brief names it a report, not a record — cost if wrong: a glossary line.
10. Ruling: the Design section's Partial state shows only on the Not yet Organizations segment (the Report doesn't depend on the feed being fresh beyond `live`) — the prototype placed it there — cost if wrong: one line on the Report.
11. Ruling: no plan-review pause, as in phases 2 to 8; Joey reviews the plan in the pull request — the config says Plan review: pr — cost if wrong: none.
12. Ruling: the phase branch is `claude/relationships-phase-9-saved-jobs`, cut from `relationships-phase-9-needs-prototype`, which carries the Design section and the NEEDS_OWNER log entry this phase's entry replaces — cost if wrong: none.

## Review Focus

1. **A saved key whose title or company holds `|`, or a key with fewer than four parts (spec 3's `job-abc` seed):** parsed as the data shapes say, never a PHP warning, counted once. Tests in Task 1.
2. **A student, or someone without Manage relationships, calling `rel/saved`, `rel/saved/export` or `rel/saved/prospect`:** 401 or 403, nothing in the body; a student's own `POST /me/saved` still works; nothing new on `GET /ci/v1/jobs`. Tests in Task 2.
3. **Add as prospect twice (a double click, or two staff):** the second answers 400 "That employer is already an Organization." and no second Organization exists; the new Prospect is on no public page (spec 41's check). Tests in Task 2.
4. **Markup in feed values (`<img onerror>` in a title or company) and in a student's display name:** escaped in the tab, the fold and the CSV (formula cells made safe by `cic_csv_write()`). Tests in Tasks 2 and 3.
5. **The feed failing, or stale, and an empty site (no students, no saves):** the Report still counts partner jobs and saved keys, the employer list shows the failed or stale line, and the empty lines show; at 320 CSS px no sideways scroll. Tests in Task 3.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/relationships/saved.php | Create | Rules, readers, the report, the CSV and Add as prospect |
| careers-industry-core/careers-industry-core.php | Modify | `'saved'` in the module loop |
| careers-industry-core/inc/relationships/rest.php | Modify | Three routes; `saved` on `cic_rel_org_panel()` |
| careers-industry-core/inc/accounts/core.php | Modify | `saved_export` in `CIC_LOG_REL_ACTIONS` and `cic_log_label()` |
| careers-industry-core/inc/accounts/admin.php | Modify | `saved_export` in the activity log's Filter list |
| careers-industry-core/inc/relationships/page.php | Modify | The sixth tab, its panel and the script |
| careers-industry-core/assets/relationships.js | Modify | `saved` in `TABS` and `setTab()`, `&tab=saved&seg=employers` |
| careers-industry-core/assets/relationships-saved.js | Create | The Saved jobs tab |
| careers-industry-core/assets/relationships-panel.js | Modify | The Saved jobs fold |
| careers-industry-core/assets/relationships.css | Modify | `cic-rel-sj__` styles |
| dev/checks.php | Modify | Checks for each task |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | `sj-reset`, `sj-seed`, `sj-feed` |
| tests/e2e/specs/48-saved-jobs.spec.js | Create | End-to-end spec |
| docs/site/src/content/docs/codebase/…, docs/site/src/data/facts/…, docs/developing.md, docs/editing.md, docs/agents/ | Modify / Create | Docs |

## Parallel groups

None: tasks run in order.

---

### Task 1: The report's rules and readers

**Model:** strongest, because it is the data model and the matching rules.

**Files:**
- Create: `careers-industry-core/inc/relationships/saved.php`
- Modify: `careers-industry-core/careers-industry-core.php` (module loop: `'people', 'saved', 'csv'`)
- Test: `dev/checks.php` (a new group `// ---------- Relationships: saved jobs ----------`)

**Interfaces:**
- Consumes: `cic_jobs_fetch( $force = false )` (array or `WP_Error`), options `cic_jobs_stale` (`[key,time,data]`) and transient `cic_jobs_fail`, `cic_jobs_fresh()`; `cic_jobsub_public()` (postings with `id` `sub-{ID}`); post meta `cic_org` on `ci_job_sub`; `cic_user_kind( $u )`; `cic_umeta_arr( $uid, 'cic_saved' )`; `cic_user_major_label( $uid )`; user meta `cic_grad_year`; `cic_imp_name_key()` (`csv.php`); Organization meta `cic_domains`, `cic_org_site`, `cic_relationship`; `cic_org_create( $name, $type, $domain = '' )`; `cic_rel_org_save( int $oid, array $in )`; `cic_csv_write( array $rows )`; `cic_log()`.
- Produces: every function named under "Names fixed by this plan" except the routes, with the shapes above. `cic_sj_report()` returns the `GET rel/saved` shape; `cic_sj_for_org( $oid )` returns the panel's `saved` shape; `cic_sj_csv( $by )` returns `{ filename, rows, csv }` and logs `saved_export`; `cic_sj_add_prospect( $name, $by )`.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, lift the pure functions (`cic_sj_key`, `cic_sj_parse_key`, `cic_sj_host`, `cic_sj_job_site`, `cic_sj_match`, `cic_sj_group`, `cic_sj_employers`, plus `cic_imp_name_key` if not already lifted) and check:
  - `cic_sj_key(['link'=>'https://x.co/1','title'=>'Intern','company'=>'Acme','location'=>'Remote'])` is `https://x.co/1|Intern|Acme|Remote`; missing fields are `''`.
  - `cic_sj_parse_key('https://x.co/1|UX | UI Intern|Acme|Remote')` gives title `UX | UI Intern`, company `Acme`, location `Remote`, link `https://x.co/1`; `cic_sj_parse_key('job-abc')` gives title `job-abc` and the rest `''`; `cic_sj_parse_key('')` gives four `''`.
  - `cic_sj_host('https://www.Acme.com/jobs?x=1')` is `acme.com`; `cic_sj_host('not a url')` and `cic_sj_host('javascript:alert(1)')` are `''`.
  - `cic_sj_job_site('acme.wd5.myworkdayjobs.com')` and `cic_sj_job_site('boards.greenhouse.io')` are true; `cic_sj_job_site('acme.com')` and `cic_sj_job_site('notgreenhouse.io')` are false.
  - `cic_sj_match()` with a `$look` of `[ 'ids' => [ 5 => true ], 'name' => [ 'acme labs' => [5] ], 'host' => [ 'acme.com' => [5] ] ]`: a posting with `org` 5 → 5; `org` 9 (not in `ids`) and company "Acme  Labs" → 5; company "Other" with link `https://jobs.acme.com/1` → 5; the same link on `boards.greenhouse.io` → 0; a name key with two IDs → 0.
  - `cic_sj_group()` over three postings and saves `[ key1 => [1,2], key2 => [2], key3 => [3] ]`, where key1 and key2 are Organization 5 and key3 none: Organization 5 has `students` 2 and two postings ordered by student count; `none` has `students` 1, `postings` 1 and the company; `total` is `students` 3, `postings` 3. Student IDs here stay IDs: the reader turns them into rows.
  - `cic_sj_employers()`: two live feed postings of "Kestrel Mobility" (one link on `kestrel.com`, one on greenhouse) and one of "Acme Labs" give one row `[ name 'Kestrel Mobility', domain 'kestrel.com', open 2, saves n ]`; an empty company is left out; order by saves, then open, then name.
  - Source checks: the module loop lists `'people', 'saved'`; `saved.php` has no `wp_delete_post`, `delete_post_meta` or `update_user_meta`; `cic_sj_saves()` filters by `cic_user_kind` `student`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail because `saved.php` doesn't exist.
- [ ] **Step 3: Implement.** Keep the seven rule functions pure (no WordPress calls, so `lift()` works; pass the lookups in). Build `$look` in `cic_sj_look()` from published `ci_org` posts only: `ids`, `name` (name key → IDs), `host` (each `cic_domains` entry and the `cic_org_site` host, `www.` dropped → IDs); host matching also tries each parent domain of the link host down to two labels. `cic_sj_postings()` reads the feed and partner jobs as the rules say and keys them with `cic_sj_key()`; `cic_sj_saves()` uses `get_users( [ 'role' => 'ci_student', 'meta_key' => 'cic_saved', 'fields' => 'ID' ] )` then checks `cic_user_kind()` per account. `cic_sj_report()` turns student IDs into rows (primed with `cache_users()`); `cic_sj_for_org()` takes that Organization's group from `cic_sj_report()`. `cic_sj_csv()` and `cic_sj_add_prospect()` follow the rules exactly, with the wording given. Copy the style of `inc/relationships/people.php` (docblocks, `declare`-free, `if ( ! defined( 'ABSPATH' ) ) exit;`).
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l careers-industry-core/inc/relationships/saved.php`, `vendor/bin/phpcs careers-industry-core/inc/relationships/saved.php careers-industry-core/careers-industry-core.php`. Expected: pass.
- [ ] **Step 5: Docs.** Create the Codebase page for `saved.php` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`, following `people.mdx`: one `<Function>` entry per function with its hash, a short walkthrough of how the report is built) and its facts file (`docs/site/src/data/facts/careers-industry-core/inc/relationships/saved.php.json`, following `people.php.json`). Update the entry for the module loop in the `careers-industry-core.php` page. Add "Relationships: saved jobs report and Add as prospect (phase 9)" to `docs/developing.md` with the rules and a Known limits list (ambiguous matches count as none; the job-site list is fixed; no cache). Leave stamping and the coverage report to Task 4.
- [ ] **Step 6: Commit** `feat(relationships): saved jobs report rules and readers`.

### Task 2: Routes, the panel's data, export and Add as prospect

**Model:** strongest, because it is the staff-only boundary (permissions, escaping, logging).

**Files:**
- Modify: `careers-industry-core/inc/relationships/rest.php`, `careers-industry-core/inc/accounts/core.php`, `careers-industry-core/inc/accounts/admin.php`, `tests/e2e/mu-plugins/ci-e2e.php`
- Create: `tests/e2e/specs/48-saved-jobs.spec.js` (the route tests; Task 3 adds the screen tests to the same file)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 1's `cic_sj_report()`, `cic_sj_for_org()`, `cic_sj_csv( $by )`, `cic_sj_add_prospect( $name, $by )`; `cic_rel_rest_can`, `cic_rel_private()`, `cic_rel_args()`, `cic_rel_org_panel()`.
- Produces: `GET rel/saved` (the report shape), `GET rel/saved/export` (`{ filename, rows, csv }`), `POST rel/saved/prospect` (201 `{ id, name, message: 'Added {name} as a Prospect.' }` or 400 with `fields.name`), `cic_rel_org_panel()`'s `saved` key; log action `saved_export`; helper routes `sj-reset` (deletes Organizations, job submissions and accounts marked `cic_e2e_sj` or named "E2E SJ …", and deletes the feed transient, `cic_jobs_fail` and the `cic_jobs_stale` option), `sj-seed` (body `{ orgs: [ { name, domains, site } ], students: [ { name, major, year, saved: [ keys ] } ], others: [ { kind, saved } ], partner: [ { title, company, org (index into orgs), link, location } ] }`, answers the IDs made), `sj-feed` (body `{ postings: [...], state: 'ok' | 'stale' | 'failed', time }`: sets the feed transient and, for `stale`, the `cic_jobs_stale` option and `cic_jobs_fail`; for `failed`, deletes both and sets `cic_jobs_fail`).

- [ ] **Step 1: Failing check.** `dev/checks.php`: the three routes are registered with `cic_rel_rest_can` and answer through `cic_rel_private()`; `saved_export` is in `CIC_LOG_REL_ACTIONS`, has the label "Saved jobs exported" and is in the Filter list (the existing generic checks at `dev/checks.php` :2606, :3844 and :5494 cover these once the action exists; add a line naming it). Spec 48 (route tests, `test.describe.serial`, seeded through `sj-seed` and `sj-feed`):
  - Signed out: each route 401. As the `student` account: each 403, and `POST /ci/v1/me/saved` still answers 200. As the admin without Manage relationships: 403.
  - As the admin with Manage relationships: `GET rel/saved` counts match the seed exactly (an Organization with three students across two postings, a partner job counted on its Organization, a saved key no longer in the feed counted with `live` false, an alumni account's and a faculty account's saves not counted, a key `job-abc` counted under `none`).
  - The panel route `GET rel/org/{id}` has `saved` with the same numbers.
  - `GET rel/saved/export`: the CSV header is the eight columns, one row per saved posting per student, a title `=HYPERLINK("x")` comes out formula-safe; the activity log has a `saved_export` row.
  - `POST rel/saved/prospect` with an unmatched employer: 201, a Prospect exists with that name and the website from its domain; `GET rel/saved` no longer lists it; a second POST: 400 "That employer is already an Organization."; a name not in the feed: 400 "That employer isn’t in the job feed any more."; `GET /ci/v1/jobs` and the Employers page don't show the new Prospect.
  - Markup: a seeded title `<img src=x onerror=alert(1)>` comes back as data (the route returns text; escaping is the screen's, checked in Task 3).
- [ ] **Step 2: Run** `php dev/checks.php` and `npx playwright test --config tests/e2e/playwright.config.js 48-saved-jobs` (start the site first: `setsid -f sh -c 'dockerd > /tmp/dockerd.log 2>&1'` if Docker isn't running, then `npm run e2e:start`). Expected: the new checks and tests fail.
- [ ] **Step 3: Implement.** Add the routes in `cic_rel_rest_routes()` beside `rel/export`, callbacks named as fixed, `args` through `cic_rel_args( [ 'name' ] )`. Add `'saved' => cic_sj_for_org( $oid )` to `cic_rel_org_panel()`'s return. Register `saved_export` as phase 5 registered `rel_export`. Helper routes follow the `people-*` and `relp-*` pattern; mark everything they make with `cic_e2e_sj`.
- [ ] **Step 4: Run** the commands from Step 2, plus `vendor/bin/phpcs` on the changed PHP files and specs 41 and 43 (`41-relationships 43-relationships-page`). Expected: pass.
- [ ] **Step 5: Docs.** Update `rest.mdx` (three new route entries and `cic_rel_org_panel`'s `saved` key), the facts for `rest.php`, the `core.php` and `admin.php` entries that list log actions, and the routes list in `docs/developing.md`'s phase 9 section.
- [ ] **Step 6: Commit** `feat(relationships): saved jobs routes, export and Add as prospect`.

### Task 3: The Saved jobs tab and the panel fold

**Model:** strongest, because it is the screen the brief's design decided, with keyboard, focus and phone rules.

**Files:**
- Create: `careers-industry-core/assets/relationships-saved.js`
- Modify: `careers-industry-core/inc/relationships/page.php`, `careers-industry-core/assets/relationships.js`, `careers-industry-core/assets/relationships-panel.js`, `careers-industry-core/assets/relationships.css`, `tests/e2e/specs/48-saved-jobs.spec.js`, `tests/e2e/specs/43-relationships-page.spec.js` (only if it counts tabs)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 2's routes and `saved` panel key; `cicRel.api`, `cicRel.open( kind, id, opener )`, `cicRel.refresh()`, `relEsc`, `relFoldSummary`, `FOLDS`, `TITLES`, `BODY`, `dflt` in the panel; the download helper pattern in `relationships-import.js` (`download( name, text )`).
- Produces: the tab, `cicRel.saved.show()`, the pure helpers `relSjCount`, `relSjEmpCount`, `relSjFeedLine`, `relSjStudent`, the fold.

- [ ] **Step 1: Failing check.** `dev/checks.php` (run the pure helpers with node, as the checks for `relationships-people.js` do): `relSjCount({ total: { students: 1, postings: 2 } })` is "1 student saved 2 postings."; zero is "No saved jobs yet."; `relSjEmpCount` gives both employer lines; `relSjFeedLine({ state: 'stale', asOf: 'Dec 11, 2026, 8:05 am' })`, `'failed'` and `'ok'` give the three feed results; `relSjStudent({ name: '<b>A</b>', program: 'Graphic Design', year: 2027, edit: 'u' })` escapes the name. Source checks: every interpolation in `relationships-saved.js` goes through `relEsc`; the panel's `FOLDS.org` has `saved` right after `touchpoints`. Spec 48 screen tests:
  - The tab shows "Saved jobs" last; `&tab=saved` opens it; the Report count line and rows match the seed; the first row is the Organization with most students; "Postings and students" is a button with `aria-expanded` that opens postings, and a posting opens its students, each a link to the account; the "(no longer in the job feed)" mark shows; the last row is "Not an Organization yet" and its button opens the employers segment.
  - Export CSV downloads `saved-jobs-{today}.csv` with the seeded rows.
  - Not yet Organizations: the count is on the segment; Add as prospect on a row puts focus on "Added {name} as a Prospect." with an Open button that opens the new Prospect's panel; reloading drops the row; the button's accessible name contains "Add as prospect".
  - Feed `stale` shows "From the job feed as of …"; `failed` shows the failed line and the Report still lists partner-job saves.
  - Empty site (after `sj-reset` with no seed): "No saved jobs yet." and "Every employer in the job feed is an Organization."; the panel fold reads "None yet" and its body the empty line.
  - The panel of the seeded Organization: the Saved jobs fold, closed, summary "3 students, 2 postings"; opened, the postings and students.
  - Markup: a seeded `<img src=x onerror=…>` title and display name show as text in the tab and the fold (no `img` element).
  - At 320 CSS px wide: `document.documentElement.scrollWidth` is at most 320 on both segments; every button in the tab is at least 24 by 24 CSS px.
  - Without Manage relationships the page isn't reachable (spec 43 covers the page; add one assertion that the admin without the permission gets no `#cic-rel-tab-saved`).
- [ ] **Step 2: Run** `php dev/checks.php` and spec 48. Expected: the new checks and tests fail.
- [ ] **Step 3: Implement.** Follow `relationships-people.js` for the row with a status line that takes focus, and `relationships.js`'s "Show {n} more" (25) and count line (`role="status"` on the count line only, as phase 4 ruling 24 says). Use `<button>` openers with `aria-expanded`, not `<details>`. Students are listed one per line. Rows stack below 782px. Load `GET rel/saved` once per tab visit and again after an Add (the panel's data comes with the panel). Add the tab to `page.php` after Plan templates, extend `TABS` and `setTab()` the way the `plans` tab is wired, and read `&seg=employers`. Styles only with the `cic-rel-sj__` prefix and WordPress admin's own classes (design file rule).
- [ ] **Step 4: Run** `php dev/checks.php`, `node --check` on the changed scripts, spec 48, and specs 43 and 47 (`43-relationships-page 47-people-known`). Expected: pass.
- [ ] **Step 5: Docs.** Create `relationships-saved-js.mdx` and its facts (following `relationships-people-js.mdx`); update the entries for `page.php` (`cic_rel_page`, `cic_rel_page_assets`), `relationships.js` (`setTab`, the tab list), `relationships-panel.js` (`relFoldSummary` and the fold list) and `relationships.css`. Add "Saved jobs" to `docs/editing.md`'s Relationships page section: what the Report counts, Export CSV's columns, Not yet Organizations and Add as prospect, in the voice file's words.
- [ ] **Step 6: Commit** `feat(relationships): Saved jobs tab and panel fold`.

### Task 4: Docs close-out and the full suite

**Model:** mid-tier, because it follows the living-docs steps.

**Files:** `docs/site/…`, `docs/agents/…`, `docs/*.md`, READMEs, `CONTEXT.md` as the sweep finds.

- [ ] **Step 1.** Call the Skill tool with `living-docs` (dev-skills; read `DS/skills/living-docs/SKILL.md` when no plugin) once, and again at most 3 times, committing the files each run hands back before the next. It runs `cd docs/site && npm run index && npm run coverage`, stamps each touched page (`node scripts/stamp.mjs <page.mdx>`), sweeps the prose (overviews, tours, lessons, quizzes, `glossary.json`, `docs/*.md`, READMEs, `CONTEXT.md`) for "Relationships page" tab counts ("five tabs" → "six tabs"), and regenerates `docs/agents/` with `npm run agents`. Done when its report shows `Docs check: pass`, and every remaining problem is under `Left as is:` or `For the owner:`.
- [ ] **Step 2.** `cd docs/site && npm run check`. Expected: pass.
- [ ] **Step 3.** Rebuild the site (`npm run e2e:stop && npm run e2e:start`), then the full suite: `npm run e2e`. Expected: pass; a failure in a spec this branch doesn't touch is rerun alone on a rebuilt site before it is called unrelated.
- [ ] **Step 4: Commit** `docs: phase 9 close-out`.
