# Copy revision phase 6: Migration and final checks

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** Turn on the one-time copy migration with its final map, so a site that updates carries the new wording into pages that already hold saved text (section blocks and pages converted to core blocks) while Joey's own edits stay; prove it on a full set of pages built from the old defaults; leave no voice problem in the baseline; and leave no quote of old wording in the docs.

**Architecture:**
- The engine is `careers-industry/inc/copy-migration.php` (`CI_COPY_FINAL`, `ci_copy_pairs()`, `ci_copy_html()`, `ci_copy_migrate_blocks()`, `ci_copy_migrate_run()`, the `init` hook at priority 40). The map is `careers-industry/inc/copy-migration.json`, built by `tools/copy-migration.js` (`npm run copy-map`) from the snapshot `tools/data/site-text-before-copy-2026-12.json` and `careers-industry/inc/site-text.json`. The tool reads `CI_COPY_FINAL` from the PHP and writes it as the map's `final`.
- Converted pages hold wording written by `ci_conv_wording()` (`careers-industry/inc/convert.php` line 149): a section's own `t`, else the default, with `ci_text_unitalic()` applied to heading fields, so a converted page never holds the `<i>` an old heading default had. `ci_conv_page( $post )` (`convert.php` line 213) converts a page without saving it.
- `site-text.json`'s `sectionKeys` maps each section id (`home.hero`) to the key prefixes its panel shows (`Home|Hero`, `Quick find|`).
- The end-to-end helper routes live in `tests/e2e/mu-plugins/ci-e2e.php` (the existing `/copy-migrate` route at line 459 is the pattern); the spec is `tests/e2e/specs/40-copy-migration.spec.js`.
- The voice check is in `dev/checks.php` (line 5493 on), reading `dev/voice-baseline.json`; `dev/voice.php` holds the rules.
- Section-number eyebrows ("01 — For students") are drawn by `pageHead()` in `careers-industry/assets/js/site.js` (line 339) and `home.js` (lines 62, 79, 92), and converted by `ci_conv_head()` (`convert.php` line 302), `convert-drawn.php` (lines 102, 109) and `convert-features.php` (line 100).

**Tech stack:** PHP 8.0–8.3 with WordPress (block theme and plugin), vanilla JavaScript, Python for `tools/patterns.py`, Node build tools, Playwright end-to-end tests, the Astro (Starlight) Learn site in `docs/site/`.

**Spec:** `docs/superpowers/specs/2026-12-06-copy-revision-design.md`, phase 6, and Global constraints. Wording: the copy deck `docs/superpowers/specs/2026-12-06-copy-revision.md` (this phase adds no deck rows; it reads the deck's "Decisions and facts to confirm" only for the pull request). Progress log: `docs/superpowers/specs/2026-12-06-copy-revision-progress.md` (read phase 5's "For the next phase").

## Global Constraints

Copied word for word from the brief:

1. Apply the copy deck's wording exactly, and change no field the deck doesn't list, except under constraint 3. Where the deck and `docs/voice.md` disagree, the deck wins; record it as a Ruling.
2. Every other visitor-facing string a phase writes follows `docs/voice.md`, written with the `voice` skill.
3. Site-wide rules, applied to every default, listed in the deck or not: no `<i>` in any heading, headline or eyebrow; "Careers staff" and "staff" in visitor text become "Industry Relations"; no "[TBA]"; "tick" becomes "select" or "check"; times are written "10 a.m." and "10 a.m. to 3 p.m."; dates are written "Jan. 27"; phone numbers are written "123-456-7890"; no em-dashes; all-caps labels become sentence case (use CSS `text-transform` if the design needs capitals).
4. Never rename a wording key (`Group|Label`). Add a key only where the deck adds a field, and add it to the section's `SEC_KEYS`, converter and pattern.
5. An Event's status word stays **Cancelled** (CONTEXT.md); prose about a sign-up uses "canceled". The proper names keep their capitals: Industry Relations & Careers, Illinois Design Expo, FAA Spring Career & Internship Fair, Portfolio Reviews, Guest Speakers, Field Trips, Pathways, My Expo, Sponsorship Package, Representative, Workshop Place.
6. For every changed default, search the repo for the old string and update every copy: `tools/patterns.py`, `inc/convert-*.php`, `parts/*.html`, `dev/checks.php` and `tests/e2e/specs/*.js`.
7. After changing a `T()`, `TD()`, `TR()` or `ci_t()` default, run `node tools/site-text.js` and `node tools/site-text.js --check`; after changing `tools/patterns.py`, run `python3 tools/patterns.py` and its `--check`.
8. Each task removes its pages' keys from `dev/voice-baseline.json` as it fixes them; the voice check (`php dev/checks.php`) passes after every task.
9. Every task updates the docs in the same commit, as AGENTS.md says; a task is not done while `cd docs/site && npm run coverage` lists anything.
10. Before each pull request: `php dev/checks.php`, `vendor/bin/phpcs`, the `site` job's checks, the docs check, and the end-to-end specs the phase touched, or a note that Docker isn't available and CI runs them.

This phase's own constraints:

- **Names fixed by this plan.**
  - `CI_COPY_FINAL` becomes `true` (Task 3). `CI_COPY_VERSION` and the map's `version` stay `2026-12`.
  - `node tools/copy-migration.js --report` (Task 3): prints, without writing anything, one line per count: `changed defaults: <n>`, `text pairs: <n>`, `italic-free pairs: <n>`, `skipped, under 20 characters: <n>`, `skipped, not unique in the old defaults: <n>`, `skipped, the new text only adds to the old: <n>`, `skipped, the old text is still in the new defaults: <n>`. Each "skipped" count counts changed `[ old, new ]` string pairs (as `changed()` finds them), and an old string counted under one reason isn't counted under a later one, in that order.
  - The helper route `POST /wp-json/ci-e2e/v1/copy-migrate/proof` and `DELETE` on the same path (Task 4). Proof pages are titled `Copy migration proof: <view>` and `Copy migration proof: <view> (converted)`, status `publish`.
  - The hand edit on each proof page is the string `Edited by hand for the copy migration proof (<view>)`.
  - The new end-to-end test in `40-copy-migration.spec.js` is named `every page built from the old defaults shows no old wording after the migration; hand edits stay`.
  - The check in `dev/checks.php` that the baseline is empty is named `voice baseline: dev/voice-baseline.json lists nothing (every rule's list is empty)`.
- **Data shapes.**
  - `dev/voice-baseline.json` after Task 1: the same rule keys, each an empty list (`{ "accent": [], "caps": [], "staff": [], "tba": [], "thanks": [], "tick": [] }`, keys as the file has them).
  - The map after Task 3: `{ "version": "2026-12", "final": true, "fields": { key: { "old", "new", "steps"?, "text"? } } }`, as today; `text` may now also hold italic-free pairs and pairs whose old string occurs more than once (rules below).
  - The proof route's response: `{ "pages": [ { "view": string, "form": "sections" | "converted", "id": int, "link": string, "content": string, "changes": int, "edit": string } ] }`, `changes` being what `ci_copy_migrate_run()` returned for that page (0 when it's missing).
- **Wording.**
  - `Text section|Heading`: `A new section` (was `A new <i>section</i>`; constraint 3).
  - Section-number eyebrows: the separator between the number and the words is ` · ` (a space, a middle dot, a space), as the site's other eyebrows use, in place of ` — `: `01 · For students`. The pattern eyebrow `Events — Illinois Design Expo` in `tools/patterns.py` becomes `Events · Illinois Design Expo`.
  - Expo sign-up prose (constraint 5): in `Illinois Design Expo|Sign-up › Cancelled`, `› Cancel confirm` and `› Review kept`, "cancelled" becomes "canceled"; nothing else in them changes.
- **The rules.**
  - **Italic-free pairs** (Task 3): for each changed pair whose old string holds `<i>` or `<em>`, the tool also adds `[ unitalic(old), unitalic(new) ]`, where `unitalic` removes `<i>`, `</i>`, `<em>`, `</em>` (with attributes) as `ci_text_unitalic()` does, when unitalic(old) is 20 characters or more, differs from old, differs from unitalic(new), occurs once in the unitalic old defaults (or passes the duplicate rule below), and occurs nowhere in the new defaults.
  - **Duplicate old strings** (Task 3): an old string that occurs more than once in the old defaults is paired when every occurrence of it lies in a changed pair whose old string is exactly it and every one of those pairs has the same new string. Otherwise it stays skipped.
  - `ci_copy_pairs()` keeps skipping a pair whose new string holds the old one; those are the "only adds to the old" pairs the report counts.
  - **The proof** (Task 4): the route builds, for every view in the `ci_pages` option whose page content holds `ci/section` blocks, a copy of that page whose every `ci/section` block's `t` holds the old default (from the map's `fields[k].old`) of every map key that starts with one of `sectionKeys[s]`'s prefixes, except the hand-edited key: in the page's first section block that gets any key, its first key (in map order) whose old default is a string gets the hand edit instead. `ci/guide-step` blocks are left as they are. It saves that copy, saves a second page whose content is `ci_conv_page()`'s content for the copy, runs `ci_copy_migrate_run( ci_copy_map() )` with the real map, and returns every proof page. The spec computes, from the repository's two JSON files and on its own (not from the map), the old strings: every string in an old default of 20 characters or more whose key's default changed, normalized (tags removed, entities decoded, whitespace collapsed, trimmed), dropping each whose normalized form occurs in any normalized new default. It asserts no normalized proof page content and no drawn proof page's `main` text contains any of them, that every proof page still holds its hand edit, and that a second run changes nothing. Any old string that can't be moved is listed in the spec's `KNOWN` list with its reason, and each entry is a Ruling.

## Rulings (to go in the progress log)

1. Ruling: this phase ships as a minor version (1.55.0), not a patch — turning on the migration rewrites saved pages on every site (the config's Minor: "substantial changes to the backend"), and the code and `docs/developing.md` already name 1.55.0, so the "Copy migration" heading needs no change — cost if wrong: one minor number where a patch was expected.
2. Ruling: the section-number eyebrows' em-dash becomes " · " in drawn and converted pages and the Expo pattern — constraint 3 (no em-dashes) and phases 2 and 4 parked it here; the middle dot is the separator the site's other eyebrows already use — cost if wrong: a separator Joey can't edit (it's code), changed back in one place per drawer.
3. Ruling: code-drawn capitals on visitor wording (`toUpperCase()` on the ways' time labels, event months, weekdays and times, the path's "when" labels, Quick find's group names) move to CSS `text-transform: uppercase`; initials, a major's short code and editor-only labels stay — constraint 3 and phases 2, 3 and 5 parked them here; the text a screen reader or a copy-paste gets becomes the wording as written — cost if wrong: none visible; a test that read capitals from the DOM changes.
4. Ruling: the Expo's "Your sign-up is cancelled" family becomes "canceled" — constraint 5 governs prose about a sign-up and phase 4 parked it for this sweep; it's a spelling, not new wording — cost if wrong: three defaults Joey can edit.
5. Ruling: the proof leaves guide steps (`ci/guide-step` blocks) and the `ci_site_text` option out — their migration is checked by `dev/checks.php`'s fixtures, and the built-in pages hold no saved steps — cost if wrong: a guide-step pairing problem only the unit checks would catch.
6. Ruling: italic-free and duplicate pairs are added by the tool, not by the engine — the engine stays a plain string replacer and every pair a site will run is visible in the committed map — cost if wrong: none; a larger map file.
7. Ruling: headings and other strings under 20 characters on converted pages keep their old wording (phase 1's design); the report gives the count and the pull request lists it — cost if wrong: Joey edits a few short headings on converted pages by hand.

## Review Focus

1. **A converted page whose heading default had `<i>`** (e.g. `Illinois Design Expo|Banner › Headline`, old "One day in Chicago. <i>Every door.</i>"): the converted page holds "One day in Chicago. Every door." and the migration replaces it with "Meet design employers in Chicago". Tests in Tasks 3 and 4.
2. **The same old string in two fields** ("Proposals due Apr 1 / Nov 1" in `Partner with us|Sponsored studios › Eyebrow (dates)` and an `Employers|Ways to hire › Tiles` tile): replaced on converted pages only when both fields moved it to the same new text; otherwise left and counted. Tests in Tasks 3 and 4.
3. **Hand-edited text next to old defaults** on the same section block and the same converted page: the edit stays word for word, the old defaults around it move. Tests in Task 4.
4. **A second run, and a site already migrated**: nothing changes the second time (no pair whose new text holds the old one is ever run), and with `ci_copy_v` set to `2026-12` the `init` hook returns before reading the map. Tests in Tasks 3 (existing checks kept passing) and 4.
5. **Entities and quotes in converted HTML** (curly apostrophes, `&amp;` in "Art & Design", `&#039;`): the old text matches whichever form the converter wrote. Tests in Task 4 (normalized comparison over every page).

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| `careers-industry/assets/js/site.js` | Modify | `Text section|Heading` default; eyebrow separator in `pageHead()`; `toUpperCase()` on visitor wording |
| `careers-industry/assets/js/sections/home.js`, `partners.js`, `event-pages.js`, `expo-live.js` (Expo sign-up defaults, wherever they are) | Modify | eyebrow separator; capitals to CSS; "canceled" |
| `careers-industry/assets/css/site.css` | Modify | `text-transform: uppercase` where code drew capitals |
| `careers-industry/inc/convert.php`, `convert-drawn.php`, `convert-features.php` | Modify | eyebrow separator on converted pages |
| `tools/patterns.py`, `careers-industry/patterns/*.php` | Modify / generated | the Expo pattern eyebrow |
| `careers-industry/inc/site-text.json` | Generated | `node tools/site-text.js` |
| `dev/voice-baseline.json` | Modify | emptied |
| `careers-industry/inc/copy-migration.php` | Modify | `CI_COPY_FINAL = true` |
| `tools/copy-migration.js` | Modify | italic-free pairs, duplicate rule, `--report` |
| `careers-industry/inc/copy-migration.json` | Generated | the final map |
| `tests/e2e/mu-plugins/ci-e2e.php` | Modify | `/copy-migrate/proof` |
| `tests/e2e/specs/40-copy-migration.spec.js` | Modify | the proof test |
| `dev/checks.php` | Modify | baseline-empty check, final-map checks, updated copies |
| `docs/developing.md`, `docs/*.md`, READMEs, `CONTEXT.md`, `docs/site/src/**` | Modify | docs for each change; the old-wording sweep |

## Parallel groups

None: tasks run in order (Tasks 1 and 2 change defaults the map in Task 3 is built from; Task 4 proves Task 3's map).

---

### Task 1: Empty the voice baseline

**Model:** mid-tier, because it is one default and one check following existing patterns.

**Files:**
- Modify: `careers-industry/assets/js/site.js` (`T('Text section|Heading', …)`, line 411), every other copy of `A new <i>section</i>` the repo holds outside `docs/superpowers/`, `tools/data/` and the e2e fixture map in `40-copy-migration.spec.js` (that one is a fixture old value; leave it), `dev/voice-baseline.json`, `dev/checks.php`
- Generated: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: the voice check in `dev/checks.php` (line 5493 on), `$vb` from `dev/voice-baseline.json`.
- Produces: an empty baseline and the check named in Global Constraints.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, after the loop that reports baseline entries already fixed (line 5521), add `check( 'voice baseline: dev/voice-baseline.json lists nothing (every rule\'s list is empty)', [] === array_merge( [], ...array_values( array_map( 'array_values', $vb ) ) ) );` (or the equivalent), and a `$ci_copy_expect( 'text-section', [ [ 'Text section|Heading', [], 'A new section' ] ] )` call after the last `$ci_copy_expect` call.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: both new checks fail.
- [ ] **Step 3: Implement.** Change the default to `A new section`; grep for `A new <i>section</i>` and `A new <i>section` and update each copy (Global constraint 6); remove `Text section|Heading` from the baseline's `accent` list. Run `node tools/site-text.js`, `node tools/site-text.js --check`, `npm run copy-map`.
- [ ] **Step 4: Run** `php dev/checks.php`, `node tools/copy-migration.js --check`, `node --check careers-industry/assets/js/site.js`. Expected: pass. If Docker is up, run `12-blocks` and `09-editing` (they add text sections).
- [ ] **Step 5: Docs.** The checks page paragraph for `$ci_copy_expect( 'text-section', … )` on `docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx` (named exactly as the other calls' paragraphs are, a check fails otherwise); the voice check's description wherever it says the baseline still lists a key (grep `voice-baseline` in `docs/`); `cd docs/site && npm run agents`.
- [ ] **Step 6: Commit** `copy(text-section): drop the italic from the new section heading and empty the voice baseline`.

### Task 2: Code-drawn capitals, eyebrow dashes and "canceled"

**Model:** mid-tier, because each change follows a pattern already in the code (`.cd span`'s CSS capitals from phase 3).

**Files:**
- Modify: `careers-industry/assets/js/site.js` (lines 170, 339, 605, 607, 780, 1035, 1264, 1618, 1626), `careers-industry/assets/js/sections/home.js` (62, 77, 79, 90, 92), `partners.js` (21), `event-pages.js` (39), the file holding the `Illinois Design Expo|Sign-up › Cancelled`, `› Cancel confirm` and `› Review kept` defaults (find with `grep -rn "Sign-up › Cancel" careers-industry/assets/js`), `careers-industry/assets/css/site.css`, `careers-industry/inc/convert.php` (302), `convert-drawn.php` (102, 109), `convert-features.php` (100), `tools/patterns.py` and the patterns it writes, `dev/checks.php`, and any `tests/e2e/specs/*.js` that asserts the old capitals, dashes or "cancelled" wording
- Generated: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`, `careers-industry/patterns/*.php`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: nothing new.
- Produces: the ` · ` eyebrow separator, CSS capitals, and the three "canceled" defaults.

- [ ] **Step 1: Failing check.** In `dev/checks.php`: a source check that `site.js`, `home.js`, `convert.php`, `convert-drawn.php`, `convert-features.php` and `tools/patterns.py` hold no `' — '` next to a section number (match `num + ' — '`, `HN() + ' — '`, `$num . ' — '`, `ci_conv_e( $num ) . ' — '` and `Events — Illinois Design Expo`); a source check that `partners.js`, `home.js`, `event-pages.js` and the `site.js` lines named above call no `toUpperCase()` on wording (initials in `expo-live.js`, `account.js` and `site.js` line 355, `alumni.js`'s major code and `editor.js` stay); and `$ci_copy_expect( 'expo-sign-up', … )` with the three keys' new strings (read the current defaults, change only "cancelled" to "canceled").
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** Replace ` — ` with ` · ` at each eyebrow site, drawn and converted, and in the Expo pattern eyebrow (then `python3 tools/patterns.py`). Remove each listed `toUpperCase()` and give the element it fills `text-transform: uppercase` in `site.css` where its CSS doesn't already have it (check `.eyebrow`, `.tm`, `.pwhen`, `.month`, `.grp`, and the job drawer's labels: if the drawer's PROGRAM, TYPE, WHERE, TERM, PAY, APPLY BY labels are typed in capitals as defaults, they are deck-unlisted labels; make them sentence case only if the voice check or constraint 3 names them, and record a Ruling either way). Change the three Expo defaults. Run `node tools/site-text.js`, its `--check`, `npm run copy-map`, `python3 tools/patterns.py --check`, `bash tools/build-assets.sh` then delete the `.min` files it writes. Update every e2e spec that asserts an old form (grep `toUpperCase`, ` — `, `cancelled`, and capitalized labels like `A FEW MINUTES` in `tests/e2e/specs/`); use case-insensitive matches or the new text.
- [ ] **Step 4: Run** `php dev/checks.php`, `node --check` on each changed JS file, `vendor/bin/phpcs`, `python3 tools/patterns.py --check`, `node tools/copy-migration.js --check`. Expected: pass. If Docker is up, run `01-public`, `15-convert`, `18-layout`, `20-patterns`, `27-expo-site`, `33-site-events`.
- [ ] **Step 5: Docs.** Entries for each changed function on its Codebase page (`pageHead`, the home sections, `ci_conv_head`, the converter functions, `revRows`, the Expo sign-up section); facts that quote the em-dash eyebrow or the capitals; the checks page paragraph for `$ci_copy_expect( 'expo-sign-up', … )`; `cd docs/site && npm run agents`.
- [ ] **Step 6: Commit** `copy(site): sentence-case code-drawn labels, drop eyebrow em-dashes, spell sign-up prose "canceled"`.

### Task 3: The final map

**Model:** strongest, because the pairing rules decide which saved text every site rewrites.

**Files:**
- Modify: `careers-industry/inc/copy-migration.php` (`CI_COPY_FINAL`, and the file comment that says the map isn't final yet), `tools/copy-migration.js`, `dev/checks.php`
- Generated: `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `changed()`, `strings()`, `count()` in `tools/copy-migration.js`; `ci_copy_pairs()` and `ci_copy_html()` in the PHP; the checks around `dev/checks.php` line 5485 (`$cmJson`).
- Produces: the final map with italic-free and duplicate pairs; `node tools/copy-migration.js --report`.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, near the `$cmJson` checks: `copy migration: the map is final (CI_COPY_FINAL is true and the map says "final": true)`; `copy migration: a converted page's italic-free heading has a pair` — the map's `Illinois Design Expo|Banner › Headline` `text` holds `[ 'One day in Chicago. Every door.', <its new default> ]`; `copy migration: an old string two fields share moves when both fields move it to the same new text` — some field's `text` holds `[ 'Proposals due Apr 1 / Nov 1', 'Proposals due Apr. 1 / Nov. 1' ]` (confirm both fields' new strings are equal first; if they're not, the check instead asserts the pair is absent and the case is a Ruling); `copy migration: every text pair runs` — for every pair in the map, `ci_copy_pairs()` keeps it (old ≥ 20 characters, new doesn't hold old). Also update any existing check that pins `CI_COPY_FINAL = false` or `"final": false`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** Set `CI_COPY_FINAL = true` and update the PHP and tool comments that say only the release's map is final ("this map is the release's"). In the tool, add the italic-free pairs and the duplicate rule exactly as Global Constraints' rules say, keep the output sorted and deterministic, and add `--report` with the seven lines named there. Run `npm run copy-map`, then `git diff --stat careers-industry/inc/copy-migration.json` and read the diff: only `final` and new `text` pairs should move. Run `node tools/copy-migration.js --report` and paste its output into the task report.
- [ ] **Step 4: Run** `php dev/checks.php`, `node tools/copy-migration.js --check`, `vendor/bin/phpcs careers-industry/inc/copy-migration.php`. Expected: pass. If Docker is up, run `40-copy-migration` (the site now migrates itself once on `init`: note any spec that breaks and why).
- [ ] **Step 5: Docs.** `docs/developing.md`'s "Copy migration (1.55.0)" part: the map is final, the two new pairing rules, `--report`; the Codebase entries for `tools/copy-migration.js` (new functions and the changed `build()`) and for `CI_COPY_FINAL`'s file comment; facts that say the map isn't final; the code note, if any, about italic headings on converted pages (`docs/site/src/data/code-notes.json`): mark it `"status": "fixed"`; `cd docs/site && npm run agents`.
- [ ] **Step 6: Commit** `copy(migration): mark the map final and pair italic-free and shared old strings`.

### Task 4: Prove the migration on every page

**Model:** strongest, because the proof is the release's evidence and must not be circular.

**Files:**
- Modify: `tests/e2e/mu-plugins/ci-e2e.php`, `tests/e2e/specs/40-copy-migration.spec.js`; and `tools/copy-migration.js` or `careers-industry/inc/copy-migration.php` only if the proof finds a class of old string the map misses that a rule can fix (then re-run `npm run copy-map`, Task 3's checks, and add a `dev/checks.php` check for the new rule)
- Test: `tests/e2e/specs/40-copy-migration.spec.js`

**Interfaces:**
- Consumes: `ci_copy_map()`, `ci_copy_migrate_run()`, `ci_conv_page( $post )` (returns an array with the converted `content`; read its shape), `get_option( 'ci_pages' )`, `site-text.json`'s `sectionKeys`.
- Produces: the proof route and test named in Global Constraints.

- [ ] **Step 1: Failing check.** Write the new test in `40-copy-migration.spec.js` exactly as Global Constraints' "The proof" says, with `afterAll` deleting the proof pages (`DELETE /copy-migrate/proof`). Normalizing: remove tags, decode `&amp;`, `&lt;`, `&gt;`, `&quot;`, `&#039;`, `&#39;`, `&#8217;`, `&rsquo;`, `&nbsp;` and numeric entities, turn `<`-style escapes in block comments back into characters, collapse whitespace, trim. Report through `test.info().annotations` how many old strings were checked and how many pages.
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 40-copy-migration --trace off` (start Docker and the site first: `dockerd > /tmp/dockerd.log 2>&1 &`, then `npm run e2e:start`; delete any `.min` files `tools/build-assets.sh` left). Expected: fails (the route is missing).
- [ ] **Step 3: Implement** the route as Global Constraints say, following the existing `/copy-migrate` route (kses off while saving, `wp_slash`). Then run the test and look at each old string it finds: fix the cause in the tool or the engine when a rule covers a whole class; list a string in `KNOWN` with its reason only when it can't move (a short-pair neighbour, a link the converter rewrote), and write each as a Ruling in the report.
- [ ] **Step 4: Run** the whole `40-copy-migration` spec, `15-convert`, `php dev/checks.php`, `node tools/copy-migration.js --check`, `vendor/bin/phpcs`. Expected: pass.
- [ ] **Step 5: Docs.** The spec's entry on its Codebase page (the new test), the mu-plugin entry for the new route, `docs/developing.md`'s Copy migration part (how the release was proved, and what `KNOWN` holds), `cd docs/site && npm run agents`.
- [ ] **Step 6: Commit** `test(copy-migration): prove the final map on every page built from the old defaults`.

### Task 5: Sweep the docs for old wording

**Model:** mid-tier, because it is a search-and-replace guided by a script.

**Files:**
- Modify: any of `docs/*.md`, `README.md`, `careers-industry/readme.txt` or other READMEs, `CONTEXT.md`, `docs/site/src/content/docs/**`, `docs/site/src/data/glossary.json`, `docs/site/src/data/facts/**` that quotes old wording. Not `docs/superpowers/**` (history), not `tools/data/**`, not `docs/agents/**` (generated).
- Test: the scratch script below.

**Interfaces:**
- Consumes: the final map.
- Produces: docs that quote only current wording.

- [ ] **Step 1: Failing check.** A scratch script (not committed, in the session's scratchpad) that, for every changed default in `copy-migration.json`, takes each old string of 15 characters or more from `changed()`-style pairs, normalizes it (tags removed, entities decoded), drops those whose normalized form occurs in a new default, and greps the files above for each (fixed-string, case-sensitive). List the hits.
- [ ] **Step 2: Run** it. Expected: a list of hits (or none: then say so and skip to Step 5).
- [ ] **Step 3: Implement.** For each hit, rewrite the doc sentence to quote the new wording, unless the sentence is about the old wording itself (the migration's own description, a fixture, a changelog line about what changed): leave those and list them in the report.
- [ ] **Step 4: Run** the script again (only listed exceptions remain), `cd docs/site && npm run index && npm run coverage`. Expected: pass.
- [ ] **Step 5: Docs.** Re-stamp each Codebase or Learn page this touched (`node scripts/stamp.mjs <page>`), `npm run agents`.
- [ ] **Step 6: Commit** `docs: quote the new wording everywhere`.

### Task 6: Docs close-out and the full suite

Call the Skill tool with `living-docs` once, and again at most 3 times, committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. Then restart the end-to-end site (`npm run e2e:stop && npm run e2e:start`) and run the full suite (`npm run e2e -- --trace off`), and `cd docs/site && npm run check`.
