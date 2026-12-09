# Copy revision phase 2: Student pages and guides

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** Put the approved wording on the student pages and the two guides: home, Quick find, Jobs & Internships (with its job feed messages), Internships for Credit, Portfolio, Resume, Career Advising, Pathways (with the new "Considering Illinois design?" fields), the resume guide and the portfolio guide, so they speak to students the way `docs/voice.md` says.

**Architecture:**
- Wording defaults live next to their code: `T()` and `TD()` in `careers-industry/assets/js/sections/{home,jobs,credit,portfolio,resume,advising,pathways}.js`, the shared data and messages in `careers-industry/assets/js/site.js` (`PATH` and `INTENTS` near line 193, the resume examples near line 837, page widgets), the guides in `careers-industry/assets/js/guides.js` (`RG` near line 347, the Product Design example near line 515, `PG_OPEN` and `PG_CLOSE` near line 871) and the other five portfolio examples in `careers-industry/assets/data/pg-examples.json`.
- `node tools/site-text.js` collects every default into `careers-industry/inc/site-text.json`; `npm run copy-map` rebuilds the (not yet final) migration map `careers-industry/inc/copy-migration.json` from it and the snapshot `tools/data/site-text-before-copy-2026-12.json`. CI checks both are current.
- `dev/checks.php` pins each task's expected defaults through one helper added in Task 1, and runs the voice check against `dev/voice-baseline.json`, which shrinks task by task.
- Converted pages draw sections through `careers-industry/inc/convert-sections.php` and `careers-industry/inc/convert.php` (`ci_conv_head()`); the two new fields' sections change there too.

**Tech stack:** PHP 8.0–8.3 with WordPress (block theme and plugin), vanilla JavaScript, Node build tools, Playwright end-to-end tests, the Astro (Starlight) Learn site in `docs/site/`.

**Spec:** `docs/superpowers/specs/2026-12-06-copy-revision-design.md`, phase 2, and Global constraints. Wording: the copy deck `docs/superpowers/specs/2026-12-06-copy-revision.md`, sections "Home and Quick find" (lines 42–79), "Student pages" (lines 81–157) and "Resume and portfolio guides" (lines 159–189). Progress log: `docs/superpowers/specs/2026-12-06-copy-revision-progress.md` (read phase 1's "For the next phase").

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
  - Check helper (Task 1, `dev/checks.php`, placed right after the voice check's last `foreach`, before `$summary`): `function ci_copy_expect_at( $d, array $path )` returns the value at `$path` inside default `$d` (each item a list index or object key), or `null` when a step is missing; `$ci_copy_def = array_column( $vf, 'd', 'k' );`; `$ci_copy_expect = function ( string $page, array $rows ) use ( $ci_copy_def )` runs one `check( "copy $page: <key>[<path>]", … )` per row, each row `[ string $key, array $path, mixed $want ]` (`[]` path for the whole default), passing when the key exists and `ci_copy_expect_at()` returns exactly `$want` (`===`). Each task adds one call: `$ci_copy_expect( '<page>', [ … ] );` with `<page>` one of `home`, `jobs`, `credit`, `portfolio-resume-advising`, `pathways`, `resume-guide`, `portfolio-guide`.
  - New wording keys (the only ones this phase adds):
    - `Open roles|Intro, second paragraph` (Task 2), section `jobs.head`; `SEC_KEYS['jobs.head']` already matches it through the prefix `Open roles|Intro`.
    - `Pathways|Considering Illinois design? › Heading`, `› Text`, `› Button`, `› Button link` (Task 5), section `pathways.buttons`; add the prefix `'Pathways|Considering Illinois design?'` to `SEC_KEYS['pathways.buttons']`.
  - `pageHead(num, aud, title, lede, lede2)` in `site.js`: optional fifth argument; when non-empty, a second `<p class="lede">` (escaped like `lede`) follows the first. `ci_conv_head( $num, $aud, $lede, $lede2 = '' )` in `careers-industry/inc/convert.php` does the same for converted pages.
  - Expected values are written as they appear in `site-text.json` (`&amp;` where the source default has it, curly quotes and apostrophes as the deck has them).
- **Data shapes.**
  - `Pathways|Considering Illinois design? › Button link`: a URL string, default `https://art.illinois.edu/`; empty hides the button (as `Resume guide|Last step › Template link` does).
  - `Open roles|Intro, second paragraph`: a plain-text string; empty draws no second paragraph.
  - `Internship credit|Questions`: the list gains one last `[ question, answer ]` pair; the other pairs keep their order.
  - `Quick find|Suggestions on the home page`: list of `[ label, target, audience ]`; only the labels and targets the deck names change.
  - `CI_STEP_DEFAULT['h']` in `careers-industry/inc/sections.php`: `'A new step'`.
- **Wording.** The deck's Proposed text, exactly, for every row in the three sections named under Spec. Wording the deck doesn't give, fixed here:
  - Sample content with "staff" (Global constraint 3 and `docs/voice.md`, line 8): in `pg-examples.json`, "2 classmates, facilities staff" → "2 classmates, facilities team"; "putting wheelchair users and delivery staff at risk" → "putting wheelchair users and delivery workers at risk"; "Interviewed 18 riders and 6 staff" → "Interviewed 18 riders and 6 facilities workers"; "Interviews with staff" → "Interviews with facilities workers"; "Local bakery, 6 staff" → "Local bakery, 6 employees"; "Next: test with dining staff, who update the menus." → "Next: test with dining hall workers, who update the menus."; "Riders, facilities staff, disability services and delivery drivers" → "Riders, facilities workers, disability services and delivery drivers"; "Set up label templates the staff print in-house" → "Set up label templates the bakery prints in-house". In `site.js` (Graphic Design resume example): "dielines the staff use in-house" → "dielines the client uses in-house".
  - Sample content with "dorm" (`docs/voice.md`, line 32): "Dorm desks are small" → "Residence hall desks are small"; "In context: a dorm desk" → "In context: a residence hall desk"; "a modular desk caddy for dorm rooms" (twice, Industrial Design resume example) → "a modular desk caddy for residence hall rooms". The deck gives the Product Design summary ("small residence hall desks").
  - Headings, headlines, eyebrows and stage titles the deck doesn't list lose only `<i>` and `</i>`; their words stay.
- **The rules.**
  - Only the step's `h`, `lead` and `body` parts the deck lists change; every step keeps its name (`n`) and key (`k`), so `STEP_MATCH` in `tools/copy-migration.js` stays empty. After `npm run copy-map`, the `steps` pairing for `Resume guide|Steps` in `copy-migration.json` must be `[0, 1, 2, …]` in order.
  - Every `{token}` and every `[pdf: …]`, `[web: …]`, `[degrees: …]` and `[exhibitions: …]` block in a guide step stays, except `{contactEmail}` in the two "Get feedback"/"Share it" last lines, which the deck removes.
  - After any default changes: `node tools/site-text.js`, then `npm run copy-map`, and commit `site-text.json` and `copy-migration.json` with the task.
  - All-caps filter labels become sentence case in the text; the label keeps its look with `text-transform: uppercase` in CSS where it was drawn in capitals.

## Rulings (to go in the progress log)

1. Ruling: sample content in the guides' examples ("6 staff", "dining staff", "dorm desks") is reworded with the words under Wording, though the deck says the examples keep their wording — `docs/voice.md` bans "staff" and "dorm" in anything a visitor reads, Global constraint 3 applies to every default, and phase 2 is done only when the baseline holds no key from these pages — cost if wrong: Joey restores a few words in the example data.
2. Ruling: "staff" in sample content becomes "employees", "workers" or "team", not "Industry Relations" — there it names another organization's people, not the careers office, so the constraint's replacement would be wrong — cost if wrong: none to behavior; a word change.
3. Ruling: the two guides' last lines drop `{contactEmail}` — the deck's Proposed text removes it, and the deck wins over the brief's "keep every token" (Decision 1) — cost if wrong: students see no email in those lines; the Contact page and the last step's buttons still reach Industry Relations.
4. Ruling: the "Considering Illinois design?" fields are drawn inside the `pathways.buttons` section, above the buttons, not as a new section — existing Pathways pages then show them without Joey adding a block, as Decision 4 wants by default — cost if wrong: moving the markup into its own section later.
5. Ruling: the new Pathways keys are named `Pathways|Considering Illinois design? › …` (the deck's "New section › Considering Illinois design?") instead of the earlier plan's `Pathways|Prospective › …` — the side-panel label should be the words Joey sees on the page — cost if wrong: none until a page saves the field; keys can't be renamed after that.
6. Ruling: Pathways has no block pattern for its buttons, so Global constraint 4's "and pattern" adds nothing there — `tools/patterns.py` has no `pathways.buttons` pattern — cost if wrong: none.
7. Ruling: the "Start small.<br>Stay for years." heading in `tools/patterns.py` (the navy band and landing page patterns) is left to Phase 5 — it is the "Partner with us" band's own wording, not a copy of the Home default (which has `<b>`), and the deck treats partner pages in Phase 5 — cost if wrong: one stale pattern heading until Phase 5.
8. Ruling: "Tap the bookmark…" in `careers-industry/assets/js/account.js` stays — it is an account screen (Anti-goal 1), with its own copy of the words — cost if wrong: the account screen keeps "Tap" until the account-screen program.
9. Ruling: "(goes to Alumni)" in the deck's "After Illinois › Button" row is an instruction: the label is "Ways to help" and the button links to the Alumni page — the parenthesis isn't wording — cost if wrong: none.
10. Ruling: the deck's Job feed messages have no rows, so `Messages|Job feed …` and `Messages|Saved jobs …` keep their wording; Task 2 only checks them against Global constraint 3 — the brief names them with the Jobs page, the deck changes none — cost if wrong: none.
11. Ruling: the page heading's "01 — For students" separator is drawn by `pageHead()` and `ci_conv_head()` on every page, not by a default; it stays for Phase 6's sweep — changing it moves every page's eyebrow in every phase's specs at once — cost if wrong: an em-dash stays on page heads until Phase 6. (Parked.)
12. Ruling: the session works on the harness branch `claude/zealous-goldberg-whcqkk`, not the earlier plan's `copy/2-students` — the session's git rules name the branch — cost if wrong: none.
13. Ruling: expected defaults are pinned by one `$ci_copy_expect( '<page>', rows )` call per task rather than seven named functions — same shape as the brief's `ci_copy_expect_<page>` lists, one helper instead of seven copies — cost if wrong: none.
14. Ruling: the second Jobs intro paragraph is drawn by an optional fifth argument to `pageHead()` and fourth to `ci_conv_head()` — the shared head helpers are the only place a page lede is drawn, on drawn and converted pages alike — cost if wrong: a small refactor if another page wants two paragraphs differently.

## Review Focus

1. **A converted page or a saved section that holds the old text:** pages keep it until Phase 6's migration; this phase must keep `copy-migration.json` current so the final map pairs every changed field, including the guide steps by place. Tests: `node tools/copy-migration.js --check` in Tasks 1–7, and Task 6 confirms the `steps` pairing is in order.
2. **Markup inside defaults:** a heading default that loses its only `<i>` becomes plain text (`ci_text_is_html()`/`hasTag()`), so a page that saved `<i>` must draw it without the tag and never as visible `<i>` text; a default that keeps `<b>`, `<br>` or `&amp;` keeps it exactly. Tests: `21-motion` (saved `home.path` heading) in Task 1; the expectations in each task.
3. **Empty new fields:** an empty `Open roles|Intro, second paragraph` draws no empty `<p>`; an empty `Pathways|Considering Illinois design? › Button link` hides the button; on converted pages too. Tests in Tasks 2 and 5 (checks on `ci_conv_head()` and the Pathways converter, and an end-to-end assertion that the block shows with its default link).
4. **Tokens in guide steps:** every `{label}`, `{count}`, `{awardsTip}` and `[pdf: …]`-style block survives the rewrite (except `{contactEmail}`, Ruling 3). Tests: Tasks 6 and 7 compare the sets of tokens and bracket blocks in old and new `RG`, `PG_OPEN` and `PG_CLOSE`.
5. **Strings the tests repeat:** "Tick the Pathways and Industries you’re interested in." in `38-career-interests`, the heading values in `21-motion`, "Crafting an", "Introducing yourself", "(123) 456-7890" and "dorm" fixtures in `dev/checks.php`. A fixture that tests old saved data (21-motion's seeded heading, the voice check's own fixtures, the copy migration fixtures) stays; an assertion on a current default changes. Tests: each task's grep step.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| `dev/checks.php` | Modify | `ci_copy_expect_at()`, `$ci_copy_expect`, one expectation list per task |
| `dev/voice-baseline.json` | Modify | loses every key from these pages |
| `careers-industry/assets/js/sections/home.js` | Modify | home defaults |
| `careers-industry/assets/js/site.js` | Modify | `PATH`, `INTENTS`, `pageHead()`, job board messages, credit widget, resume examples |
| `careers-industry/assets/js/sections/jobs.js` | Modify | Jobs defaults, second intro paragraph |
| `careers-industry/assets/js/sections/credit.js` | Modify | Internships for Credit defaults |
| `careers-industry/assets/js/sections/{portfolio,resume,advising}.js` | Modify | those pages' defaults |
| `careers-industry/assets/js/sections/pathways.js` | Modify | Pathways defaults, "Considering Illinois design?" block |
| `careers-industry/assets/js/guides.js` | Modify | resume and portfolio guide steps, Product Design example, example page headings |
| `careers-industry/assets/data/pg-examples.json` | Modify | other portfolio examples: stage titles without `<i>`, "staff" |
| `careers-industry/inc/convert.php`, `careers-industry/inc/convert-sections.php` | Modify | second lede, Pathways block on converted pages |
| `careers-industry/inc/sections.php` | Modify | `CI_STEP_DEFAULT['h']` |
| `careers-industry/assets/css/site.css` | Modify | filter label capitals by CSS, Pathways block styling if needed |
| `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json` | Regenerate | `node tools/site-text.js`, `npm run copy-map` |
| `tests/e2e/specs/37-pathways.spec.js`, `38-career-interests.spec.js` | Modify | new Pathways block; new "nothing selected" line |
| `docs/site/…`, `docs/agents/…` | Modify / regenerate | entries, facts and notes for the changed functions |

## Parallel groups

None: tasks run in order. Every task changes `site-text.json`, `copy-migration.json`, `dev/voice-baseline.json`, `dev/checks.php` and `docs/agents/`.

---

Every task below has the same steps. The task's own text names its files, deck rows and anything special.

- [ ] **Step 1: Failing check.** Remove this task's keys from `dev/voice-baseline.json` (the task lists them). Add its `$ci_copy_expect( '<page>', [ … ] )` call with one row per deck row it applies (and per Wording item above it applies), `$want` written exactly.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL, naming the expectation rows and "fixed"/"new voice problem" lines for the removed baseline keys.
- [ ] **Step 3: Implement.** Change the defaults in the task's files. For each old string, `grep -rnF -- '<old>' . --exclude-dir=node_modules --exclude-dir=.git --exclude-dir=vendor` and update every copy (Global constraint 6), except copies that test old saved data (Review Focus 5). Then `node tools/site-text.js` and `npm run copy-map` (and `python3 tools/patterns.py` if `tools/patterns.py` changed).
- [ ] **Step 4: Run** `php dev/checks.php`, `node tools/site-text.js --check`, `node tools/copy-migration.js --check`, `python3 tools/patterns.py --check`, `node --check` on each changed JS file, `vendor/bin/phpcs` on each changed PHP file, and the end-to-end specs the task names when Docker can run them. Expected: PASS.
- [ ] **Step 5: Docs.** `cd docs/site && npm run index && npm run coverage`; for each listed entry, fact or note, read the function again, update its prose, facts and walkthrough to the new wording, then `node scripts/stamp.mjs <page.mdx>` (or `npm run stamp-notes -- <id>`; a note the change fixed gets `"status": "fixed"`). Grep `docs/site/src/content/docs/`, `docs/site/src/data/`, `docs/*.md`, the READMEs and `CONTEXT.md` for each old string the task changed and update each quote that describes the current default. `npm run agents`. Done when coverage lists nothing.
- [ ] **Step 6: Commit** `copy: <page>` with the session's attribution lines.

### Task 1: Home and Quick find, and the expectation helper

**Model:** strongest, because it applies the deck word for word and adds the check helper every later task uses.

**Files:**
- Modify: `careers-industry/assets/js/sections/home.js`, `careers-industry/assets/js/site.js` (`PATH` near line 193, `INTENTS` near line 204, and the Finder placeholder copy there), `dev/checks.php`, `dev/voice-baseline.json`
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `21-motion`

**Interfaces:**
- Consumes: `$vf` (site-text fields) and `check()` in `dev/checks.php`.
- Produces: `ci_copy_expect_at( $d, array $path )`, `$ci_copy_def`, `$ci_copy_expect( string $page, array $rows )` as fixed under Names.

Deck rows: "Home and Quick find" (deck lines 42–79), both tables. Baseline keys to remove: `accent` `Home|Dates › Heading`, `Home|Start here › Heading`, `Home|The path, year by year › Heading`; `tba` `Home|This week › Expo tile text`.

Special:
- Step 1 first adds the helper and one self-test: `check( 'copy expect: a path reads into lists and objects', 'b' === ci_copy_expect_at( [ [ 'x' => 'a' ], [ 'x' => 'b' ] ], [ 1, 'x' ] ) && null === ci_copy_expect_at( [ 'a' ], [ 3 ] ) );`.
- The hero headline's three lines are three keys (`Home|Hero › Headline, line 1/2/3`). Year rows are items of `Home|The path, year by year › Years`; pin each changed item part by path. "After Illinois" button: label "Ways to help", linking to the Alumni page (Ruling 9).
- Quick find: each deck row changes the label of one `INTENTS` item, and "Post a role" goes to `contact`, "Host an intern at a nonprofit" to `community`, as the "Goes to" column says; other items unchanged. If "Try “credit”" also appears as a fallback in `site.js`, change it with the home default.
- `21-motion` seeds an old saved heading (`The path,<br><i>year by year.</i>`) to test that saved italics draw upright: it stays (Review Focus 5).

### Task 2: Jobs & Internships, with its job feed messages

**Model:** strongest, because it adds a key and changes the shared page-head helpers.

**Files:**
- Modify: `careers-industry/assets/js/sections/jobs.js`, `careers-industry/assets/js/site.js` (`pageHead()` near line 335; `Open roles|No saved roles`, `No matches` and `Job details` defaults), `careers-industry/inc/convert.php` (`ci_conv_head()`), `careers-industry/inc/convert-sections.php` (the page-head converter loop near line 75 passes the second paragraph for the `Open roles` group only), `careers-industry/assets/css/site.css` (filter label capitals), `dev/checks.php`, `dev/voice-baseline.json`
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `15-convert`, `40-job-pay`

**Interfaces:**
- Consumes: `pageHead(num, aud, title, lede)`, `ci_conv_head( $num, $aud, $lede )`.
- Produces: `pageHead(num, aud, title, lede, lede2)`, `ci_conv_head( $num, $aud, $lede, $lede2 = '' )`, key `Open roles|Intro, second paragraph`.

Deck rows: "Jobs & Internships" (deck lines 85–95). Baseline keys to remove: `caps` `Open roles|Filters › Program`, `Filters › Search`, `Filters › Type`, `Filters › Where`.

Special:
- A check in `dev/checks.php` (lift `ci_conv_head` the way other converter functions are lifted, or assert on its source): with `$lede2 = ''` it draws one `lede` paragraph, with text it draws two.
- The filter labels keep their look: add `text-transform: uppercase` to the rule that draws them (the chip row labels and the search label's inline style in `jobs.js`), so the text is sentence case and the screen shows capitals as before.
- Check `Messages|Job feed …` and `Messages|Saved jobs …` against Global constraint 3; the deck changes none of them (Ruling 10).
- Leave `account.js`'s own "Tap the bookmark" (Ruling 8).

### Task 3: Internships for Credit

**Model:** strongest, because the rules on this page must match policy word for word.

**Files:**
- Modify: `careers-industry/assets/js/sections/credit.js`, `careers-industry/assets/js/site.js` (`Internship credit|What can count` list, `Can I apply? › Result…` defaults, wherever `grep -n` finds them), `dev/checks.php`, `dev/voice-baseline.json`
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `13-features-in-blocks`, `15-convert`

**Interfaces:**
- Consumes: Task 1's `$ci_copy_expect`.
- Produces: nothing new.

Deck rows: "Internships for Credit" (deck lines 97–110). Baseline keys to remove: `accent` `Internship credit|At a glance › Heading`, `Can I apply? › Heading`, `How to apply › Heading`, `What can count › Heading` (the last three lose only `<i>`).

Special: the S/U detail is the `d` of one item in `Internship credit|At a glance › Facts`; "Complete & report" is one `[ name, text ]` pair in `How to apply › Steps`; the new question is appended last to `Internship credit|Questions`. Change no number or rule.

### Task 4: Portfolio, Resume and Career Advising pages

**Model:** strongest, because it applies the deck word for word across three pages.

**Files:**
- Modify: `careers-industry/assets/js/sections/portfolio.js`, `resume.js`, `advising.js`, `careers-industry/assets/js/site.js` (any of these pages' defaults it holds, such as `Career advising|Times unavailable …` and `Step 1 › No open times`), `dev/checks.php`, `dev/voice-baseline.json`
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `13-features-in-blocks`, `23-meetings`

**Interfaces:**
- Consumes: Task 1's `$ci_copy_expect`.
- Produces: nothing new.

Deck rows: "Portfolio and Resume" (deck lines 112–126) and "Career Advising" (deck lines 130–145). Baseline keys to remove: `accent` `Portfolio|Get feedback › Heading`, `Get feedback › Promo heading`, `Page by page › Heading`, `Student portfolios › Heading`, `Resume|Get feedback › Heading`, `Get feedback › Promo heading`, `Section by section › Heading`, `Career advising|Request sent › Heading`, `Step 1 › Heading`, `Step 2 › Heading`; `time` `Portfolio|Get feedback › Promo text`, `Resume|Get feedback › Promo text`.

Special: the deck's note under the Portfolio and Resume table (showing the next review night's date from the calendar) is not done (Anti-goal 3). "Request <i>sent.</i>" also appears in `contact.js`: that is Contact's own key (Phase 5), leave it. The deck's Career Advising Intro names Joey Hartz and `jhartz4@illinois.edu`: write them exactly.

### Task 5: Pathways, with the "Considering Illinois design?" block

**Model:** strongest, because it adds four keys, a converter and an end-to-end assertion.

**Files:**
- Modify: `careers-industry/assets/js/sections/pathways.js`, `careers-industry/assets/js/site.js` (`SEC_KEYS['pathways.buttons']`), `careers-industry/inc/convert-sections.php` (`$g['pathways.buttons']` near line 228), `careers-industry/assets/css/site.css` if the block needs styling, `tests/e2e/specs/37-pathways.spec.js`, `tests/e2e/specs/38-career-interests.spec.js`, `dev/checks.php`, `dev/voice-baseline.json`
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; end-to-end `37-pathways`, `38-career-interests`, `39-pathway-pages`, `15-convert`, `01-public`, `02-snapshots`

**Interfaces:**
- Consumes: Task 1's `$ci_copy_expect`; `ci_conv_btns()`, `ci_conv_url()` and `ci_b_group()` in the converters.
- Produces: keys `Pathways|Considering Illinois design? › Heading`, `› Text`, `› Button`, `› Button link` (defaults from the deck; link `https://art.illinois.edu/`).

Deck rows: "Pathways" (deck lines 147–157). Baseline keys to remove: `tick` `Pathways|Interests › Nothing ticked yet`.

Special:
- Draw the block at the top of `pathways.buttons`, above the three buttons: an `h2` heading, a paragraph and one button to the link (an outside link, drawn as the theme's other outside links are, for example the Bookings button in `advising.js`). An empty link hides the button. The converter draws the same as core blocks.
- "Industries › Text after the program name" keeps its leading space: `" graduates work in many industries, including:"`.
- The Employers button keeps `data-interest="Recruiting"`; only its words change.
- `38-career-interests` lines 192 and 428 assert the old "nothing ticked" line: change both to the new default.
- Add a test to `37-pathways.spec.js`: on the Pathways page, the heading "Considering Illinois design?" shows and its button's `href` is `https://art.illinois.edu/`.

### Task 6: Resume guide, and the new step's default heading

**Model:** strongest, because guide steps carry tokens and bracket blocks the rewrite must keep, and the migration pairs steps.

**Files:**
- Modify: `careers-industry/assets/js/guides.js` (`RG`, `Resume guide|Steps`, and the example resume's phone default), `careers-industry/assets/js/site.js` (`Resume guide|Industrial Design example`, `Graphic Design example`), `careers-industry/inc/sections.php` (`CI_STEP_DEFAULT['h']`), `dev/checks.php` (fixtures that assert a current default such as "Crafting an" or "Introducing yourself"; leave fixtures of old saved data), `dev/voice-baseline.json`
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `12-blocks`, `19-features`, `20-patterns`, `40-copy-migration`

**Interfaces:**
- Consumes: Task 1's `$ci_copy_expect`; `STEP_MATCH` in `tools/copy-migration.js` (stays `{}`).
- Produces: `CI_STEP_DEFAULT['h'] === 'A new step'`.

Deck rows: "Resume and portfolio guides" (deck lines 159–189), the rows starting "Resume ›". Baseline keys to remove: `accent` `Resume guide|Steps`; `phone` `Resume guide|Example resume › Phone`; `dorm` `Resume guide|Industrial Design example`; `staff` `Resume guide|Graphic Design example`.

Special:
- Rows that quote "…" change only the sentence shown; the rest of that body item stays. Steps not in the deck lose only `<i>` in `h`.
- "Get feedback › Last line" drops `{contactEmail}` (Ruling 3). If the old line wraps "Portfolio Review Night" in a link, keep that link around "portfolio review"; add no new link.
- A check: the sets of `{…}` tokens and `[pdf: …]`/`[web: …]`/`[degrees: …]`/`[exhibitions: …]` blocks across the old `Resume guide|Steps` (from `tools/data/site-text-before-copy-2026-12.json`) and the new one are equal, apart from `{contactEmail}`.
- After `npm run copy-map`, `copy-migration.json`'s `Resume guide|Steps` `steps` is in order (`[0, 1, …]`), with no step names changed.
- Pin `CI_STEP_DEFAULT['h']` with a source check in `dev/checks.php`.

### Task 7: Portfolio guide and its examples

**Model:** strongest, because it applies the deck to guide steps and rewrites sample content by fixed wording.

**Files:**
- Modify: `careers-industry/assets/js/guides.js` (`PG_OPEN`, `PG_CLOSE`, `Portfolio guide|Product Design example`, `Example pages › Closing heading` and `› Closing contact`), `careers-industry/assets/data/pg-examples.json`, `dev/checks.php`, `dev/voice-baseline.json`
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `19-features`, `20-patterns`

**Interfaces:**
- Consumes: Task 1's `$ci_copy_expect`.
- Produces: nothing new.

Deck rows: "Resume and portfolio guides" (deck lines 159–189), the rows starting "Portfolio ›", plus the Wording items above for "staff" and "dorm". Baseline keys to remove: `accent` `Portfolio guide|Branding example`, `CMF example`, `Closing steps`, `Example pages › Closing heading`, `Marketing example`, `Opening steps`, `Product Design example`, `Service Design example`, `UI/UX example`; `phone` `Portfolio guide|Example pages › Closing contact`; `dorm` `Portfolio guide|Product Design example`; `staff` `Portfolio guide|Branding example`, `Service Design example`, `UI/UX example`.

Special:
- Each example's stage titles (a stage's third item) lose only `<i>`.
- "Share it › Last line" drops `{contactEmail}` (Ruling 3), as in Task 6.
- The same token-and-bracket check as Task 6, for `Portfolio guide|Opening steps` and `Closing steps`.
- `pg-examples.json` is read by `tools/site-text.js` and `careers-industry/inc/guide-layout.php`; keep it valid JSON with the same keys.

### Task 8: Docs close-out and the full set of checks

**Model:** mid-tier, because it runs the docs skill and the checks.

Call the Skill tool with `living-docs` once, and again at most 3 times (the config's fix rounds), committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`.

Then: `php dev/checks.php`; `vendor/bin/phpcs`; the `site` job's checks (`node --check` on the theme, plugin and tools JS; `node tools/prune-sections.js --check`; `node tools/site-text.js --check`; `node tools/copy-migration.js --check`; `node tools/guide-capture.js --validate`; `python3 tools/patterns.py --check`; `bash tools/build-assets.sh`); `cd docs/site && npm run index && npm run coverage && npm run agents -- --check`; and the end-to-end specs the tasks named (`01-public 02-snapshots 12-blocks 13-features-in-blocks 15-convert 19-features 20-patterns 21-motion 23-meetings 37-pathways 38-career-interests 39-pathway-pages 40-copy-migration 40-job-pay`) with the smoke specs, or a note that Docker can't run them here and CI runs them. Confirm `dev/voice-baseline.json` holds no key from the groups `Home`, `Quick find`, `Open roles`, `Internship credit`, `Portfolio`, `Resume`, `Career advising`, `Pathways`, `Resume guide`, `Portfolio guide`.
