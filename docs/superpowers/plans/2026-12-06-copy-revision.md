# Copy Revision Implementation Plan

> **Superseded for phases 2 to 6.** Phase 1 ran on this plan (#64). The program now runs on dev-skills from the brief `docs/superpowers/specs/2026-12-06-copy-revision-design.md` and its progress log; each phase's `plan` session uses this file's tasks for that phase as a starting point only. Where this file and the brief disagree (releases, sessions, prompts), the brief wins.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Put the approved wording from the spec on every visitor-facing page, guide and message of the Careers & Industry site, carry it into pages that already hold saved wording, and make `docs/voice.md` part of the site's documentation.

**Architecture:** Wording defaults live next to their code (`T()`/`TD()` in `site.js`, `guides.js` and `assets/js/sections/*.js`, `ci_t()` in PHP) and are collected into `careers-industry/inc/site-text.json` by `tools/site-text.js`. Phase 1 adds a voice check with a shrinking baseline, a one-time migration that moves saved page content from old defaults to new ones, and the voice guide's place in the docs. Phases 2 to 5 change the defaults page by page and shrink the baseline. Phase 6 builds the migration map, empties the baseline and releases the next minor version.

**Tech Stack:** WordPress block theme and plugin (PHP 8.0+), vanilla JS, Node build tools, Playwright end-to-end tests, the Astro/Starlight Learn site in `docs/site`.

**Spec:** `docs/superpowers/specs/2026-12-06-copy-revision.md` (the approved wording, field by field) and `docs/voice.md` (the voice guide). Read both. Domain words: `CONTEXT.md`.

## Sessions and build order

Each phase is one Claude Code session, one branch off `main` and one pull request. Merge each pull request before the next session starts. Other work, such as the relationships phases, can run between these phases, but never at the same time as one: only one session's pull request is open at a time, and every session starts from the latest `main`. Don't change `VERSION` before Phase 6, so nothing is released half done.

| Phase | Session | Branch | Depends on |
| --- | --- | --- | --- |
| 1 | Foundation: voice check, accent removal, migration engine, voice guide in the docs | `copy/1-foundation` | nothing |
| 2 | Student pages and the two guides | `copy/2-students` | 1 |
| 3 | Events, Event Type pages, review events, surveys | `copy/3-events` | 1 |
| 4 | Illinois Design Expo | `copy/4-expo` | 1 |
| 5 | Partner pages, contact, site messages, page not found | `copy/5-partners` | 1 |
| 6 | Migration map, empty baseline, full checks, release of the next minor version | `copy/6-release` | 2, 3, 4, 5 |

Phases 2 to 5 touch different section files and can run in any order. They all edit `site-text.json` (generated) and `dev/voice-baseline.json`, so rebase on `main` and regenerate both before opening each pull request instead of hand-merging them.

**Context budget (400k tokens a session).** The controller holds this plan, the spec section for its phase and the task reports, nothing more. Implementer and reviewer subagents get their task's text, the spec rows it names and the files it lists. Nobody reads `site-text.json` (about 55k tokens) or `site.js` (1,748 lines) whole: query keys with `node -e` or `grep -n`, and read the lines around a key. In the docs site, read only the Codebase pages and facts for the functions a task changed.

## Global Constraints

- Every visitor-facing string follows `docs/voice.md`. Where the spec and the voice guide disagree, the spec wins. Report it in the task report.
- Apply the spec's wording exactly. Change no field the spec doesn't list, except to apply the site-wide rules on the next lines.
- Site-wide rules, applied to every default, listed or not: no `<i>` in any heading, headline or eyebrow; "Careers staff" and "staff" in visitor text become "Industry Relations"; no "[TBA]"; "tick" becomes "select" or "check"; times are written "10 a.m." and "10 a.m. to 3 p.m."; dates are written "Jan. 27"; phone numbers are written "123-456-7890"; no em-dashes; all-caps labels become sentence case (use CSS `text-transform` if the design needs capitals).
- Never rename a wording key (`Group|Label`). A saved edit is keyed by it, and renaming loses it. To change a side-panel label, add a new key only when the spec adds a new field.
- An Event's status word stays **Cancelled** (CONTEXT.md). Prose about a sign-up uses "canceled".
- The proper names keep their capitals: Industry Relations & Careers, Illinois Design Expo, FAA Spring Career & Internship Fair, Portfolio Reviews, Guest Speakers, Field Trips, Pathways, My Expo, Sponsorship Package, Representative, Workshop Place.
- The hero's swash underline (`.swash`) stays; only the italic goes.
- After any change to a `T()`, `TD()`, `TR()` or `ci_t()` default: `node tools/site-text.js`, then `node tools/site-text.js --check`.
- After any change to `tools/patterns.py`: `python3 tools/patterns.py`, then `python3 tools/patterns.py --check`.
- Every task updates the docs in the same commit, as AGENTS.md says: `cd docs/site && npm run index && npm run coverage`; fix each stale entry, fact or note for the functions the task changed; `node scripts/stamp.mjs <page.mdx>` or `npm run stamp-notes -- <id>`; `npm run agents`. A task is not done while `npm run coverage` lists anything.
- Before each pull request: `php dev/checks.php`, `vendor/bin/phpcs`, and the end-to-end specs the phase touched (`npx playwright test --config tests/e2e/playwright.config.js <specs>`).
- Commit messages end with the attribution lines the session's system reminder gives.

## Review Focus

1. **Wording saved in existing pages.** Guide steps are stored in `ci/guide-step` blocks, and converted pages hold their wording as core blocks, so a new default never reaches them. A page whose saved text equals the old default must show the new text after the migration. A page Joey edited by hand must keep his text. (Phase 1, Task 3; Phase 6, Task 1.)
2. **HTML-ness of a field.** `ci_text_is_html()` and `hasTag()` decide that a field takes HTML when its default has tags. Removing `<i>` from a heading default makes the field plain, so a saved value with `<i>` must render without the tag and never as visible `<i>` text. (Phase 1, Task 2.)
3. **Strings that tests and generators copy.** `tools/patterns.py`, `inc/convert-*.php`, `parts/*.html`, `dev/checks.php` and `tests/e2e/specs/*.js` repeat some defaults (for example "Every door" in `patterns.py`, "Chicago Expo" in `convert-drawn.php`, "Careers staff" in specs 16, 22 and 30). Each task greps the old string across the repo and updates every copy.
4. **Short strings in the migration.** Replacing a short old string such as "Edit" or "Remove" inside page content would change unrelated text. The migration replaces core-block text only for old strings of at least 20 characters that occur once in the old defaults. (Phase 1, Task 3.)
5. **Tokens and conditional text in guides.** Guide wording carries `{label}`-style tokens and `[pdf: …]`, `[web: …]` blocks. A rewrite must keep every token and every bracket block the old text had, unless the spec removes it. (Phase 2, Tasks 6 and 7.)

---

## Phase 1: Foundation (session 1)

### Task 1: Voice check with a shrinking baseline

**Files:**
- Create: `dev/voice.php`, `dev/voice-baseline.json`
- Modify: `dev/checks.php` (require `voice.php` and add the checks)
- Docs: `docs/developing.md` (Build, test, release), the Learn site's entry for `dev/checks.php` if one exists

**Interfaces:**
- Produces: `ci_voice_problems( array $fields ): array` returns `[ key => [ rule, … ] ]` for the given `site-text.json` fields (each `[ 'k' => key, 'd' => default ]`). `dev/voice-baseline.json` is `{ "rule": [ key, … ] }`, sorted. Later tasks remove keys from it.

Rules (name → what fails), applied to the default's text with nested arrays and objects flattened:
- `staff` → `Careers staff`, or `staff` as a word outside a key whose group is about staff-only screens (there are none in `site-text.json` today)
- `tba` → `[TBA]`
- `tick` → `\btick(ed)?\b`, any case
- `emdash` → `—`
- `accent` → `<i>` in a field whose label contains `Heading`, `Headline`, `Eyebrow`, `heading` or `headline`, or in a guide step's `h`
- `caps` → a whole default that is one word of 4 or more capital letters (`PROGRAM`, `DAYS`)
- `time` → `\d\s?(am|pm)\b`
- `phone` → `\(\d{3}\)\s?\d{3}-\d{4}`
- `thanks` → `Thanks:`
- `dorm` → `\bdorms?\b`

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`: `ci_voice_problems()` on fixtures returns each rule once (`['k'=>'A|Heading','d'=>'Get <i>feedback</i>']` → `accent`; `'Contact Careers staff.'` → `staff`; `'10 am – 3 pm'` → `time`; `'Thanks: done'` → `thanks`; `'PROGRAM'` → `caps`; `'Phone (123) 456-7890'` → `phone`; `'Tick the box'` → `tick`; `'Date [TBA].'` → `tba`; `'IDSA'` (4 letters, an acronym in a longer default) → no problem when the default has other words); the real `site-text.json` has no problem missing from `voice-baseline.json` ("new voice problem: <key> <rule>"); and every baseline entry still fails ("fixed, remove from dev/voice-baseline.json: <key> <rule>").
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL, `ci_voice_problems` undefined.
- [ ] **Step 3: Implement** `ci_voice_problems()` in `dev/voice.php`, then write `dev/voice-baseline.json` from the real file with a one-off `php -r` call (commit the output, not the script).
- [ ] **Step 4: Run** `php dev/checks.php`. Expected: PASS, with the summary line.
- [ ] **Step 5: Docs.** One line in `docs/developing.md` under Build, test, release: what the voice check is, and that a task that fixes a problem removes it from the baseline. Run the docs steps from Global Constraints.
- [ ] **Step 6: Commit** `dev/voice.php dev/voice-baseline.json dev/checks.php docs/` with "Add a voice check with a shrinking baseline".

### Task 2: Remove the italic accent from headings

**Files:**
- Modify: `careers-industry/assets/js/site.js` (`T()`, `plain()` and the heading helpers), `careers-industry/inc/site-text.php` (`ci_text_is_html()`, `ci_text_clean()`), `careers-industry/assets/css/site.css` and `blocks.css` (rules that style `h2 i`, `.ln.i` and the Rising headline's italic), `careers-industry/inc/block-styles.php` (Rising headline description), `tools/patterns.py`, `careers-industry/inc/convert*.php`
- Test: `dev/checks.php`, `tests/e2e/specs/21-motion.spec.js` (or the spec that covers Rising headline)

**Interfaces:**
- Consumes: Task 1's `accent` rule.
- Produces: headings with no `<i>` anywhere. The defaults themselves change page by page in Phases 2 to 5. This task changes only the code that draws headings, so a saved value with `<i>` (Review Focus 2) and a Rising headline with italic text render without italics.

- [ ] **Step 1: Write the failing tests.** In `dev/checks.php`: `ci_text_clean( 'Get <i>feedback</i>', false, 'Get feedback' )` returns `'Get feedback'`. In the end-to-end spec: a page whose `home.path` block saved `'Home|The path, year by year › Heading' => 'The path,<br><i>year by year.</i>'` shows the heading with no `<i>` element and no visible `<i>` text; a core heading with the Rising headline style and an `<em>` or `<i>` word has computed `font-style: normal` and no swash underline.
- [ ] **Step 2: Run** them. Expected: FAIL.
- [ ] **Step 3: Implement.** Strip `<i>`/`<em>` from heading values when the field's default has no tags; set heading `i, em` to `font-style: normal; font-weight: inherit` in the theme CSS; keep `.swash` on the hero; drop the italic note from the Rising headline style's description in `block-styles.php` and from `docs/editing.md`'s Motion bullet; stop `tools/patterns.py` and the convert generators emitting `<em>` in headings. Run `python3 tools/patterns.py`.
- [ ] **Step 4: Run** the tests, `python3 tools/patterns.py --check` and `node tools/site-text.js --check`. Expected: PASS.
- [ ] **Step 5: Docs** (Global Constraints), including `docs/editing.md` Motion and `docs/developing.md` design system.
- [ ] **Step 6: Commit** with "Drop the italic accent from headings".

### Task 3: Copy migration engine

**Files:**
- Create: `careers-industry/inc/copy-migration.php`, `tools/copy-migration.js`, `tools/data/site-text-before-copy-2026-12.json` (a byte copy of today's `careers-industry/inc/site-text.json`, taken before any default changes)
- Modify: `careers-industry/functions.php` (require the new file), `dev/checks.php`, `package.json` (script `copy-map`)
- Test: `dev/checks.php`, `tests/e2e/specs/40-copy-migration.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php` (helper route `copy-migrate` that runs the migration now with a given map)

**Interfaces:**
- Produces:
  - `node tools/copy-migration.js` writes `careers-industry/inc/copy-migration.json`: `{ "version": "2026-12", "fields": { key: { "old": <default>, "new": <default> } } }` for every key whose default differs between the snapshot and the current `site-text.json`. `--check` fails when the file is out of date.
  - `ci_copy_migrate_blocks( string $content, array $map ): array` returns `[ string $content, int $changes ]`. In `ci/section` blocks, a `t` value equal to its key's `old` is removed, so the new default shows. In `ci/guide-step` blocks, a field equal to the matching `old` step field becomes the `new` one. In other blocks' HTML, each `old` string of 20 or more characters that occurs once in the snapshot's defaults is replaced by its `new` string. A value that differs from `old` is left alone.
  - `ci_copy_migrate_option( array $saved, array $map ): array` does the same for the `ci_site_text` option.
  - On `init`, when option `ci_copy_v` is not `2026-12` and `copy-migration.json` exists: set the option first, run both over every page (any status) and the option, save changed pages with kses filters off (as `ci_fix_unslashed_steps()` does in `inc/sections.php`), and log one line per changed page with `cic_log()` when the plugin is on.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php` with a two-field fixture map: a section block saved with the old default loses that key; one saved with Joey's own text keeps it; a guide step equal to the old step gets the new one; a core paragraph containing a 25-character old string gets the new one; a core paragraph containing a 6-character old string ("Remove") is unchanged; running it twice changes nothing the second time.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement** the snapshot copy, `tools/copy-migration.js` (with an empty map today: the defaults haven't changed yet), the PHP functions and the `init` hook.
- [ ] **Step 4: Write the end-to-end spec** `40-copy-migration`: seed a page with one untouched section field, one edited field and a converted paragraph through the helper route, run the migration with a fixture map, and assert the page shows the new default, keeps the edit and has the new paragraph text. Run it and the checks. Expected: PASS. Add the spec to a shard in `tests/e2e/shard.sh`.
- [ ] **Step 5: Docs.** A "Copy migration" part in `docs/developing.md`, headed with the version that will ship it (the next minor version after `VERSION` on `main`: 1.55.0 after 1.54.x). It says what the migration changes, what it never changes and how to run `npm run copy-map`, Codebase entries and facts for the new file and functions, `npm run agents`.
- [ ] **Step 6: Commit** with "Add the one-time copy migration".

### Task 4: The voice guide in the site's documentation

**Files:**
- Create: `docs/site/src/lib/voice-guide.mjs`, `docs/site/src/content/docs/contributing/voice.mdx`, `docs/site/tests/unit/voice-guide.test.mjs`, `docs/site/tests/e2e/voice-guide.spec.mjs` (mirror `domain-words.spec.mjs`)
- Modify: `docs/site/astro.config.mjs` (register the plugin as `domain-words.mjs` is), `docs/site/WRITING.md` (one line: words visitors read follow `docs/voice.md`; the Learn site's own voice stays in WRITING.md), `docs/developing.md` (Sections and wording: new or changed defaults follow `docs/voice.md`), `docs/editing.md` (a "Writing for visitors" line near the top: wording edited in the block editor follows `docs/voice.md`, with a link), `docs/site/src/content/docs/start-here.mdx` or `contributing/` index if it lists the Contributing pages
- Test: `npm run test` (unit), `npm run e2e` (the page renders the guide's headings and tables), and the build's link validator

**Interfaces:**
- Consumes: `docs/site/src/lib/domain-words.mjs`, which replaces `<DomainWords />` with `CONTEXT.md` at build time. Mirror it.
- Produces: page `/contributing/voice/` titled "Writing for visitors", which renders `docs/voice.md` at build time through `<VoiceGuide />`, so the page always says what the file says.

- [ ] **Step 1: Write the failing test:** the plugin turns `<VoiceGuide />` into the headings and tables of a fixture markdown file, and its headings get ids the table of contents can use.
- [ ] **Step 2: Run** `cd docs/site && npm run test`. Expected: FAIL.
- [ ] **Step 3: Implement** the plugin and the page. Follow `docs/site/WRITING.md` for the page's own intro: one short paragraph saying who the page is for and that it comes from `docs/voice.md`.
- [ ] **Step 4: Run** `npm run test && npm run build`. Expected: PASS, link validator clean.
- [ ] **Step 5: Docs** steps from Global Constraints, then `npm run check`.
- [ ] **Step 6: Commit** with "Show the voice guide on the Learn site".

### Phase 1 close

- [ ] Run `php dev/checks.php`, `vendor/bin/phpcs`, specs `21-motion 40-copy-migration 02-snapshots 15-convert`, and `cd docs/site && npm run check`.
- [ ] Whole-branch review, then open the pull request "Copy revision, phase 1: foundation".

---

## Phases 2 to 5: wording, page by page

Every task in these phases has the same shape. The task's text below names its files, the spec section it applies and anything special.

**Files (every task):** the listed section file(s); `careers-industry/inc/site-text.json` (regenerated); `dev/voice-baseline.json` (shrinks); every other copy of a changed string found by grep (Review Focus 3); the docs for each changed function.

- [ ] **Step 1: Write the failing test.** Remove from `dev/voice-baseline.json` every key whose group belongs to this task. Add a check in `dev/checks.php` that reads `site-text.json` and asserts, for each field the task's spec table changes, `default === <the spec's Proposed text>` (one array of `[ key, expected ]` per task, named for the task, for example `ci_copy_expect_home`).
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL, naming the keys.
- [ ] **Step 3: Implement.** Change the defaults in the listed files. For each old string, `grep -rnF '<old>' --exclude-dir=node_modules --exclude-dir=.git .` and update patterns, converters, parts, checks and end-to-end specs that repeat it. Run `node tools/site-text.js` and, if `tools/patterns.py` changed, `python3 tools/patterns.py`.
- [ ] **Step 4: Run** `php dev/checks.php`, `node tools/site-text.js --check`, `python3 tools/patterns.py --check` and the end-to-end specs that cover the page. Expected: PASS.
- [ ] **Step 5: Docs** steps from Global Constraints.
- [ ] **Step 6: Commit** with "Copy: <page>".

## Phase 2: Student pages and guides (session 2)

Spec: "Home and Quick find", "Student pages", "Resume and portfolio guides".

### Task 1: Home and Quick find
`assets/js/sections/home.js`; `site.js` (the year-by-year data and `INTENTS`, Quick find, near line 203). The hero headline's three lines are three fields. "Post a role" keeps its Contact form topic "Recruiting". "Host an intern at a nonprofit" goes to `community`.

### Task 2: Jobs & Internships and site messages for the job feed
`assets/js/sections/jobs.js`; `site.js` (`Messages|Job feed`, `Messages|Saved jobs`). The new second intro paragraph is a new key `Open roles|Intro, second paragraph`, added to `SEC_KEYS['jobs.head']` and to the converter for that section.

### Task 3: Internships for Credit
`assets/js/sections/credit.js`. Facts and steps are data at the top of the file. The new question is appended to `Internship credit|Questions`.

### Task 4: Portfolio, Resume and Career Advising pages
`assets/js/sections/portfolio.js`, `resume.js`, `advising.js`. The promos lose their hard-coded dates. Showing the next review night's date from the calendar is out of scope.

### Task 5: Pathways, with the "Considering Illinois design?" block
`assets/js/sections/pathways.js`. New keys in the `pathways.buttons` section: `Pathways|Prospective › Heading` ("Considering Illinois design?"), `Pathways|Prospective › Text`, `Pathways|Prospective › Button` ("Visit School of Art & Design admissions") and `Pathways|Prospective › Button link` (default `https://art.illinois.edu/`), drawn above the buttons. Add them to `SEC_KEYS['pathways.buttons']`, the section's converter and its pattern. An end-to-end assertion that the block shows and its button links to the default.

### Task 6: Resume guide
`assets/js/guides.js` and the resume steps in `site.js` (after the GUIDES note). Example phone and the example resume's own wording per the spec's last rows. Keep every token and bracket block (Review Focus 5).

### Task 7: Portfolio guide
`assets/js/guides.js`, the Product Design example in `site.js`, `assets/data/pg-examples.json`. "dorm desks" becomes "residence hall desks". Keep every token and bracket block.

### Phase 2 close
Specs that cover these pages (grep `tests/e2e/specs` for the old strings and the page slugs), `php dev/checks.php`, `vendor/bin/phpcs`, docs `npm run check`; whole-branch review; pull request "Copy revision, phase 2: student pages and guides".

## Phase 3: Events (session 3)

Spec: "Events".

### Task 1: Fairs & Events
`assets/js/sections/events.js`; `site.js` (the spring fair checklist and details); `inc/convert-drawn.php` ("Chicago Expo"). Time and place uses "10 a.m. to 3 p.m.".

### Task 2: Event Type pages
`assets/js/sections/event-pages.js`; the `Event pages|…` data in `site.js`. Remove the Guest Speakers "Recordings" row from the default `expect` list. Change the Contact form topic of "Give a talk" and "Host a visit" to "Other" (spec, Decisions list).

### Task 3: Portfolio review events and surveys
`assets/js/sections/review-event.js`. Update specs 22, 35 and 16 where they assert the old strings.

### Phase 3 close
Specs `22-portfolio-reviews 33-site-events 34-event-sign-ups 35-review-events-on-events 36-series-and-site-calendar 16-privacy`, checks, docs; whole-branch review; pull request "Copy revision, phase 3: events".

## Phase 4: Illinois Design Expo (session 4)

Spec: "Illinois Design Expo".

### Task 1: Expo public sections
`assets/js/sections/expo.js`; `tools/patterns.py` and `patterns/page-expo.php` (regenerated); the countdown labels become sentence case.

### Task 2: Expo account and registration messages
`assets/js/sections/expo-live.js`. Update spec 30 and any of 24 to 31 that assert old strings.

### Phase 4 close
Specs 16 and 24 to 31 (serial: `workers: 1`), checks, docs; whole-branch review; pull request "Copy revision, phase 4: Illinois Design Expo".

## Phase 5: Partners, contact and messages (session 5)

Spec: "Partner pages", "Site messages and page not found".

### Task 1: Partner with us
`assets/js/sections/partners.js`; `tools/patterns.py` (the "Start small" navy band and landing page).

### Task 2: Employers and Community
`assets/js/sections/employers.js`, `community.js`. Community: reorder the default tiles to Host an intern (highlighted, `tone: "hot"`), Bring a project, Meet students, Start a conversation; add key `Community|Intro › Button` ("Start a conversation", Contact form topic "Other") drawn under the intro. The fair tiles say "Each spring" instead of a date.

### Task 3: Alumni
`assets/js/sections/alumni.js`. New default section order for a new Alumni page: Stay in touch, Ways to help, Where they are now, Alumni events (the order in `ci_page_blocks_build()` and `CI_SECTION_FILES`, whichever sets it). An existing Alumni page keeps its order: say so in the pull request, for Joey to drag in the editor.

### Task 4: Contact, site messages and page not found
`assets/js/sections/contact.js`; `site.js` (`Messages|…`); `inc/blocks.php` (`Not found|…`).

### Phase 5 close
Specs that cover these pages, checks, docs; whole-branch review; pull request "Copy revision, phase 5: partners and messages".

---

## Phase 6: Migration, final checks and release (session 6)

### Task 1: Build the migration map and prove it on a copy of the pages

**Files:** `careers-industry/inc/copy-migration.json` (generated), `tests/e2e/specs/40-copy-migration.spec.js`, `dev/checks.php`

- [ ] **Step 1: Write the failing test:** `node tools/copy-migration.js --check` in `dev/checks.php`'s source checks, and an end-to-end case that builds every section page from the snapshot's old defaults (`ci_page_blocks_build()` with the old map), runs the migration with the real map, and asserts no page shows any `old` string of 20 or more characters.
- [ ] **Step 2: Run.** Expected: FAIL (no map yet).
- [ ] **Step 3: Run** `npm run copy-map` and commit the map. First set `CI_COPY_FINAL` to true in `careers-industry/inc/copy-migration.php` (the tool writes it into the map, and the init hook returns before reading the map while it is false): a site runs only a map marked `"final": true`, so the partial maps Phases 2 to 5 commit never mark a site migrated.
- [ ] **Step 4: Run** the checks and `40-copy-migration`. Expected: PASS.
- [ ] **Step 5: Docs** steps.
- [ ] **Step 6: Commit** with "Build the copy migration map".

### Task 2: Empty the baseline

- [ ] **Step 1:** Add the check that `dev/voice-baseline.json` is empty. Run it. Expected: FAIL only if a key remains.
- [ ] **Step 2:** Fix each remaining key by the site-wide rules in Global Constraints, then empty the file. Run `php dev/checks.php`. Expected: PASS.
- [ ] **Step 3:** Docs steps, commit "Empty the voice baseline".

### Task 3: Full checks, version and release notes

- [ ] Run the whole end-to-end suite locally (this change reaches across every page), `vendor/bin/phpcs`, `php dev/checks.php`, `node tools/site-text.js --check`, `python3 tools/patterns.py --check`, `node tools/copy-migration.js --check`, `cd docs/site && npm run check`.
- [ ] Sweep `docs/*.md`, the READMEs and the Learn site's prose for any quote of old wording (AGENTS.md step 3).
- [ ] Put the next minor version in `VERSION`: read `VERSION` on the latest `main` and raise the middle number by one, last number 0 (1.54.0 becomes 1.55.0; 1.56.2 becomes 1.57.0). Use the same number in the "Copy migration" heading in `docs/developing.md` if it differs.
- [ ] Whole-branch review, then open the pull request "Copy revision, phase 6: migration and release". Its description lists: what Joey does after updating the site (drag the Alumni sections into the new order if he wants it; check the Decisions list in the spec), and the pages the migration log shows as changed.

---

## Session prompts

Paste one prompt to start each session. Start each session on the latest `main`.

**Phase 1**

> Use superpowers:subagent-driven-development to execute Phase 1 of `docs/superpowers/plans/2026-12-06-copy-revision.md`. Read the plan's header, Global Constraints, Review Focus and Phase 1 first; read `docs/voice.md` and the spec only where a task points to them. Work on branch `copy/1-foundation` from `main`. Give each implementer only its task's text and the files it lists. Every task updates the docs in the same commit, as AGENTS.md requires; a task is not done while `cd docs/site && npm run coverage` lists anything. Finish with the Phase 1 close steps and open the pull request. Don't change `VERSION`.

**Phases 2, 3, 4 and 5** (change the number, branch name and title)

> Use superpowers:subagent-driven-development to execute Phase 2 of `docs/superpowers/plans/2026-12-06-copy-revision.md`. Phase 1 is merged. Read the plan's header, Global Constraints, Review Focus, the shared task shape under "Phases 2 to 5" and Phase 2. Read only the spec sections Phase 2 names, in `docs/superpowers/specs/2026-12-06-copy-revision.md`, and `docs/voice.md`. Work on branch `copy/2-students` from `main`. Give each implementer its task's text, the shared task shape and the spec rows for its page, never the whole spec or the whole `site-text.json`. Apply the spec's wording exactly; report any field that seems wrong instead of changing it. Every task updates the docs in the same commit. Before the pull request, rebase on `main` and regenerate `site-text.json` and `dev/voice-baseline.json` if another phase merged first. Don't change `VERSION`.

**Phase 6**

> Use superpowers:subagent-driven-development to execute Phase 6 of `docs/superpowers/plans/2026-12-06-copy-revision.md`. Phases 1 to 5 are merged. Read the plan's header, Global Constraints, Review Focus and Phase 6. Work on branch `copy/6-release` from `main`. Run the whole end-to-end suite before the pull request. Put the next minor version after the one in `VERSION` in `VERSION` only in Task 3, and list in the pull request what Joey needs to do after updating the site.

**Before Phase 2:** if Joey changed the Claude Doc after this plan was written, export it again into the spec (the spec's first paragraph says how) and commit it on `main`.
