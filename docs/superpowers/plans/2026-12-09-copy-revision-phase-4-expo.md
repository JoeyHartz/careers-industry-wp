# Copy revision phase 4: Illinois Design Expo

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** Put the approved wording on the Illinois Design Expo: its public sections, the countdown labels, the account and registration messages, and the Expo page pattern (`patterns/page-expo.php` through `tools/patterns.py`), so the page speaks to students first, then employers, says "Industry Relations", and drops every "[TBA]", "Thanks:" and italic heading. The Expo's own block pages (`careers-industry/inc/expo-pages.php`) lose their `<em>` headings.

**Architecture:**
- The public sections' defaults are `T()` and `TD()` calls in `careers-industry/assets/js/sections/expo.js` (`expo.head`, `expo.banner`, `expo.day`, `expo.students`, `expo.employers`, `expo.posted`).
- The live sections' defaults (the date and countdown, Sponsorship Packages, table registration, Exhibitors, status, sign-up, attending students, Program, My Expo, Program Pitch, panel invitations, Expo Survey, Expo invitations) and their messages are `T()` calls in `careers-industry/assets/js/sections/expo-live.js`.
- Converted pages read the same keys through `$w( '<key>' )` (`careers-industry/inc/convert-sections.php` lines 176–198, `careers-industry/inc/convert-drawn.php` lines 150–172, `careers-industry/inc/expo-pages.php` line 36); they hold no copies of the words.
- The plugin's server messages that the page shows in place of its own default: `cic_expo_attend_message( 'closed' )` in `careers-industry-core/inc/expo/rules.php` (line 357) and the locked-package error in the same file (line 154).
- The Expo page pattern is written by `tools/patterns.py` (`EXPO_HEAD` … `EXPO_POSTED`, lines 183–193) into `careers-industry/patterns/page-expo.php`. The Expo's own block pages are built in `careers-industry/inc/expo-pages.php` with `ci_b_h()`, `ci_b_split()` and `CI_EXPO_MY_V2`.
- `node tools/site-text.js` collects every default into `careers-industry/inc/site-text.json`; `npm run copy-map` rebuilds `careers-industry/inc/copy-migration.json`. `dev/checks.php` pins each task's defaults with `$ci_copy_expect( '<page>', [ … ] )` and runs the voice check against `dev/voice-baseline.json`, which loses every `Illinois Design Expo|…` key in this phase.

**Tech stack:** PHP 8.0–8.3 with WordPress (block theme and plugin), vanilla JavaScript, Python for `tools/patterns.py`, Node build tools, Playwright end-to-end tests, the Astro (Starlight) Learn site in `docs/site/`.

**Spec:** `docs/superpowers/specs/2026-12-06-copy-revision-design.md`, phase 4, and Global constraints. Wording: the copy deck `docs/superpowers/specs/2026-12-06-copy-revision.md`, section "Illinois Design Expo" (lines 252–288). Progress log: `docs/superpowers/specs/2026-12-06-copy-revision-progress.md` (read phase 3's "For the next phase").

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
  - No new wording key. No key is renamed. No `SEC_KEYS` change. The new "Work authorization" row is a fourth row of the existing list `Illinois Design Expo|Students › Details`, not a key.
  - Check calls in `dev/checks.php`, each added after the last existing copy check (today the line `check( 'review events: the duplicate sign-up message says "contact Industry Relations"', … );` after `$ci_copy_expect( 'review-events', … )`): `$ci_copy_expect( 'expo', [ … ] );` (Task 1), `$ci_copy_expect( 'expo-live', [ … ] );` (Task 2). Each row is `[ string $key, array $path, mixed $want ]`, `[]` path for a whole string default; `ci_copy_expect_at()` reads list indexes.
  - Expected values are written as they will appear in `site-text.json`, with the deck's curly apostrophes (`’`).
- **Data shapes.**
  - `Illinois Design Expo|At a glance`: list of `[ label, big text, detail ]`, four rows, unchanged apart from `[0][2]` and `[1][2]`.
  - `Illinois Design Expo|Students › Details`: list of `[ topic, detail ]`; rows 0 and 1 unchanged (their links stay), row 2 `Getting there` gets a new detail, and a new row 3 is added last.
  - `Illinois Design Expo|Employers › Details`: list of `[ topic, detail ]`; only `[0][1]` changes.
  - `Illinois Design Expo|How it runs › Times note` keeps its leading space: the section draws it right after the part's name (`d[0] + note`).
- **Wording.** The deck's Proposed text, exactly, for every row of its "Illinois Design Expo" section. Laid out by key:
  - Task 1 (`expo.js`):
    - `Illinois Design Expo|Intro` = `A one-day employer fair and networking event in Chicago for Industrial Design and Graphic Design students, with portfolio reviews during the day and a reception in the evening.`
    - `Illinois Design Expo|At a glance` `[0][2]` = `Date to be announced`; `[1][2]` = `Venue to be announced`
    - `Illinois Design Expo|Banner › Headline` = `Meet design employers in Chicago`
    - `Illinois Design Expo|How it runs › Times note` = ` · Times to be announced` (leading space)
    - `Illinois Design Expo|How it runs › Heading` = `The day`
    - `Illinois Design Expo|Students › Heading` = `Prepare for the Expo`
    - `Illinois Design Expo|Students › Text` = `Bring your portfolio and a one-page resume. Student sign-up opens on this page once the date is set.`
    - `Illinois Design Expo|Students › Details` `[2][1]` = `Travel details will be posted here.`; `[3]` = `['Work authorization', 'International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position.']`
    - `Illinois Design Expo|Employers › Heading` = `Meet Illinois design students`
    - `Illinois Design Expo|Employers › Text` = `Host a table, recruit for internships and full-time roles, and review student portfolios. Space is limited to 20 to 35 employers. Sponsorship Packages and registration open on this page.`
    - `Illinois Design Expo|Employers › Details` `[0][1]` = `Meet Industrial Design and Graphic Design students and recent graduates in one day, through one contact.`
    - `Illinois Design Expo|Stay posted › Heading` = `Get updates`
    - `Illinois Design Expo|Stay posted › Text` = `The date and venue will be announced on this page first. For questions, contact Industry Relations. We reply within three business days.`
  - Task 1 (copies outside `expo.js`):
    - `careers-industry/inc/pages.php` line 35, the `expo` excerpt = the new Intro.
    - `tools/patterns.py`: `EXPO_HEAD`'s lede = the new Intro; `EXPO_HERO`'s heading `One day in Chicago. Every door.` = `Meet design employers in Chicago`; `EXPO_DAY`'s heading `How it runs` = `The day`; `EXPO_STUDENTS`'s heading `Come ready` = `Prepare for the Expo`, its lede = `Bring your portfolio and a one-page resume. Sign up below so we know you’re coming.`, and its rows gain a last row `<strong>Work authorization</strong> International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position.`; `EXPO_PARTNERS`'s heading `Meet Illinois designers` = `Meet Illinois design students`, its Recruit row = `<strong>Recruit</strong> Meet Industrial Design and Graphic Design students and recent graduates in one day, through one contact.`, and the `fsplit('Packages','Sponsorship packages',…)` heading = `Sponsorship Packages`; `EXPO_POSTED`'s heading `Save the season` = `Get updates` and its lede = `The date and venue will be announced on this page first. For questions, contact Industry Relations. We reply within three business days.`; `fsplit('Come along','Sign up to attend','expo.signup')`'s eyebrow = `Attend`. Everything else in the pattern stays.
    - `careers-industry/inc/expo-pages.php`: every heading string loses `<em>` and `</em>` and keeps its words (`ci_b_h()`, `ci_b_split()` headings and `CI_EXPO_MY_V2`, today lines 67–367: `Last year in photos`, `Good to know`, `Who’s coming`, `Reserve your table`, `Learn something new`, `Pitch a workshop or talk`, `Your invitations`, `What’s on My Expo`, `Meet the next class of designers`, `Before you register` (twice), `A day in Chicago`, `How to prepare`, `Get a second look`, `Around the Expo`, `How did the Expo go?`, `Future Expos`).
  - Task 2 (`expo-live.js`), from the deck:
    - `Illinois Design Expo|Date › Heading` = `Save the date`; `Date › Days` = `Days`; `Date › Hours` = `Hours`; `Date › Minutes` = `Minutes`; `Date › Seconds` = `Seconds`
    - `Illinois Design Expo|Packages › Heading` = `Sponsorship Packages`; `Table registration › Heading` = `Register a table`
    - `Illinois Design Expo|Exhibitors › Heading` = `Who’s coming`; `Attending students › Heading` = `Who’s attending`; `Program › Heading` = `Workshops, talks and panels`
    - `Illinois Design Expo|Status › Heading` = `Your status`
    - `Illinois Design Expo|Sign-up › Eyebrow` = `Attend`; `Sign-up › Heading` = `Sign up to attend`
    - `Illinois Design Expo|Sign-up › Closed` = `Sign-up has closed. Contact Industry Relations to be added.`
    - `Illinois Design Expo|Table registration › Inactive account` = `Your account isn’t active. If you think this is a mistake, contact Industry Relations.`
    - `Illinois Design Expo|Table registration › No organization` = `Your account isn’t linked to an organization yet. Contact Industry Relations to link it.` (both calls, lines 290 and 387)
    - `Illinois Design Expo|Table registration › Package locked` = `To change your Sponsorship Package, contact Industry Relations.`
    - `Illinois Design Expo|Table registration › Received` = `Thanks. We received your registration and emailed you a copy. Industry Relations will contact you once it’s reviewed.`
    - `Illinois Design Expo|Program Pitch › Received` = `Thanks. We received your pitch and emailed you a copy. Industry Relations will contact you once it’s reviewed.`
    - `Illinois Design Expo|Program Pitch › Resent` = `Thanks. Your updated pitch has been sent for review.`
    - `Illinois Design Expo|Sign-up › Review kept, end` = `is still booked. Contact Industry Relations to cancel it.`
    - `Illinois Design Expo|Expo Survey › Bad link` = `This survey link doesn’t work. Open the full link from your email again. If it still doesn’t work, contact Industry Relations.`
  - Task 2 (`expo-live.js`), not in the deck, under Global constraint 3 (written to `docs/voice.md`: "Industry Relations" for "staff", plain and short):
    - `Illinois Design Expo|Table registration › Representatives hint` = `Who will be at your table, up to 6.`
    - `Illinois Design Expo|Status › Staff` = `You’re viewing as Industry Relations.`
    - `Illinois Design Expo|Program Pitch › Status, submitted` = `Waiting for review`
    - Headings, eyebrows and headlines the deck doesn't list lose only `<i>` and `</i>`: `My Expo › Heading` = `Your day`, `Program Pitch › Heading` = `Pitch a workshop or talk`, `Panel invitations › Heading` = `Your invitation`, `Expo Survey › Heading` = `How did the Expo go?`, `Expo invitations › Heading` = `Future Expos`, and any other `Illinois Design Expo|…` heading, headline or eyebrow default in `expo-live.js` that still holds `<i>`.
  - Task 2 (server copies): in `careers-industry-core/inc/expo/rules.php`, `cic_expo_attend_message()`'s `'closed'` = `'Sign-up has closed. Contact Industry Relations to be added.'` and the locked-package error (line 154) = `'To change your Sponsorship Package, contact Industry Relations.'`.
- **The rules.**
  - After any default change: `node tools/site-text.js`, `node tools/site-text.js --check`, then `npm run copy-map` and `node tools/copy-migration.js --check`; commit `site-text.json` and `copy-migration.json` with the task. After a `tools/patterns.py` change: `python3 tools/patterns.py` and `python3 tools/patterns.py --check`; commit `careers-industry/patterns/page-expo.php`.
  - The countdown keeps its look: `.cd span` in `careers-industry/assets/css/site.css` (line 585) already has `text-transform: uppercase` (phase 3), so no CSS change.
  - Leave alone (out of this phase): `cic_expo_pitch_status_label()` in `careers-industry-core/inc/expo/pitches.php` ("Waiting for staff"; read by the Expo admin screen, the day report and the privacy export, Anti-goal 1) and `account.js`'s `REV_STATUS` (account screen); the emails and the kept-review note in `careers-industry-core/inc/expo/notify.php` and `review.php` (Anti-goal 1); `employers.js`'s Expo tile "Date [TBA]" (the Employers page, Phase 5); the menu blurb `'Our Chicago employer fair'` in `careers-industry/inc/chrome.php` line 50 (not a copy of the Intro; the deck doesn't list it); `Illinois Design Expo|Expo invitations › Bad link` (the deck doesn't list it; no rule broken); the pattern eyebrow `Events — Illinois Design Expo` (the page-head em-dash parked for Phase 6 in phase 2); the voice-rule fixtures in `dev/checks.php` near line 5458 (`'Date [TBA].'` and others); `Survey|Required`, `Survey|Yes`, `Survey|No`, `Survey|Rating hint` (shared, unchanged).

## Rulings (to go in the progress log)

1. Ruling: `How it runs › Times note` keeps its leading space (` · Times to be announced`) — the section draws it straight after the part's name, and the deck's cell can't show a leading space — cost if wrong: none; the words are the deck's.
2. Ruling: three strings the deck doesn't list are rewritten under Global constraint 3: `Table registration › Representatives hint` "Who will be at your table, up to 6." ("staff" there is a verb, but the voice check and voice.md bar the word), `Status › Staff` "You’re viewing as Industry Relations.", `Program Pitch › Status, submitted` "Waiting for review" (matches the deck's "once it’s reviewed") — cost if wrong: three labels Joey can edit.
3. Ruling: the plugin's `cic_expo_pitch_status_label( 'submitted' )` keeps "Waiting for staff" — it is read by the Expo admin screen, the day report and the privacy export (Anti-goal 1); the visitor's chip is the theme default — cost if wrong: a pitcher's privacy export says "Waiting for staff" until the admin-text program.
4. Ruling: the server messages the Expo page shows in place of its own default, `cic_expo_attend_message( 'closed' )` and the locked-package error in `expo/rules.php`, take the new words — they are copies of `Sign-up › Closed` and `Table registration › Package locked` on the same screen (Global constraint 6; phase 3's Ruling 4) — cost if wrong: two plugin strings change ahead of a later pass.
5. Ruling: every `<em>` heading in `careers-industry/inc/expo-pages.php` loses its italics, not only the two in `CI_EXPO_MY_V2` the brief names — Global constraint 3 and Decision 3 cover every heading; pages already built keep their saved markup (CSS draws it upright, phase 1) — cost if wrong: none seen; new Expo pages look the same.
6. Ruling: in the Expo pattern, sentences that copy an old default take the new words; the pattern's own sentences that are no copy ("Sign up below so we know you’re coming.", "Space is limited, so register early.", the FAQ) stay; the students' rows gain the deck's "Work authorization" row, which the deck adds to the same list — cost if wrong: one row Joey can delete in the editor.
7. Ruling: "How it runs" becomes "The day", the same words as its eyebrow — the deck gives them (Decision 1; phase 3's Ruling 3) — cost if wrong: repeated words until Joey edits one.
8. Ruling: the menu blurb "Our Chicago employer fair" (`inc/chrome.php`), the Employers page's Expo tile "Date [TBA]" (`employers.js`, Phase 5), `Expo invitations › Bad link` and the pattern eyebrow's em-dash stay in this phase — none is a copy of a changed default or on this phase's list; the em-dash joins the page-head one parked for Phase 6 — cost if wrong: the Employers tile shows "[TBA]" until Phase 5.

## Review Focus

The five inputs most likely to break for real users that the spec doesn't spell out.

1. **A site that saved the old `Students › Details` or `At a glance` list:** the saved list still draws as saved, and a list equal to the old default moves to the new one (with its fourth row) through the copy migration; `copy-migration.json` pairs the whole old list with the new one. Tests in Task 1 (`npm run copy-map` and `node tools/copy-migration.js --check`; `$ci_copy_expect( 'expo', … )` rows `[ 'Illinois Design Expo|Students › Details', [ 3, 0 ], 'Work authorization' ]`).
2. **A sign-up after it closes, or a package change on a confirmed registration, refused by the server:** the message shown is the new wording, the same whether the page or the server caught it. Tests in Task 2 (`24-expo-registrations` line 440, `25-expo-pages` line 160, `26-expo-attendees` line 184; `dev/checks.php` lines 798 and 911).
3. **The countdown with the new labels, and a site that saved "DAYS":** the default draws "Days" in capitals from `.cd span`; a saved value still draws as saved. Tests in Task 2 (`$ci_copy_expect( 'expo-live', … )`; `27-expo-site`).
4. **A My Expo page made before 1.45.0, migrated after this change by `ci_expo_my_v2()`:** the survey and opt-out sections are added with headings without `<em>`, and a page that has them is untouched. Tests in Task 1 (`27-expo-site` lines 589–590 expect `How did the Expo go?` and `Future Expos` without `<em>`).
5. **The Expo pattern and the converted Expo page:** the pattern's section order test finds the new headings (`The day`, `Prepare for the Expo`, `Meet Illinois design students`, `Get updates`), and `python3 tools/patterns.py --check` passes. Tests in Task 1 (`27-expo-site` lines 407–410; `20-patterns`; `15-convert`).

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| `careers-industry/assets/js/sections/expo.js` | Modify | Public section defaults |
| `careers-industry/assets/js/sections/expo-live.js` | Modify | Live section defaults and messages |
| `careers-industry/inc/pages.php` | Modify | Built-in Expo excerpt |
| `careers-industry/inc/expo-pages.php` | Modify | Expo block pages' headings without `<em>` |
| `tools/patterns.py`, `careers-industry/patterns/page-expo.php` | Modify, regenerate | Expo page pattern |
| `careers-industry-core/inc/expo/rules.php` | Modify | Closed sign-up and locked-package messages |
| `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json` | Regenerate | `node tools/site-text.js`, `npm run copy-map` |
| `dev/checks.php` | Modify | `expo` and `expo-live` expectations; lines 798 and 911 |
| `dev/voice-baseline.json` | Modify | Loses every `Illinois Design Expo|…` key |
| `tests/e2e/specs/24-expo-registrations.spec.js`, `25-expo-pages.spec.js`, `26-expo-attendees.spec.js`, `27-expo-site.spec.js`, `29-expo-day.spec.js`, `30-expo-after.spec.js` | Modify | Assertions on changed words |
| `docs/site/…`, `docs/agents/…` | Modify | Entries, facts, Learn pages for what changed |

## Parallel groups

None: tasks run in order (both touch `dev/checks.php`, `dev/voice-baseline.json`, `27-expo-site.spec.js` and the generated files).

---

### Task 1: Expo public sections, pattern and block pages

**Model:** mid-tier, because it applies fixed words in existing patterns.

**Files:**
- Modify: `careers-industry/assets/js/sections/expo.js`, `careers-industry/inc/pages.php` (line 35), `tools/patterns.py` (lines 183–193), `careers-industry/inc/expo-pages.php`, `dev/checks.php`, `dev/voice-baseline.json`, `tests/e2e/specs/27-expo-site.spec.js` (lines 407–410, 589–590)
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`, `careers-industry/patterns/page-expo.php`
- Test: `dev/checks.php`; end-to-end `27-expo-site`, `25-expo-pages`, `20-patterns`, `15-convert`, `01-public`, `02-snapshots`

**Interfaces:**
- Consumes: `$ci_copy_expect( string $page, array $rows )` in `dev/checks.php`; `T()`, `TD()` in `expo.js`; `ci_b_h()`, `ci_b_split()` in `expo-pages.php`.
- Produces: the defaults under Wording, Task 1; `CI_EXPO_MY_V2` headings `How did the Expo go?` and `Future Expos`.

Deck rows: "Illinois Design Expo" rows Intro through "Stay posted › Text" (deck lines 258–271). Baseline keys to remove: `accent` `Illinois Design Expo|Banner › Headline`, `How it runs › Heading`, `Students › Heading`, `Employers › Heading`, `Stay posted › Heading`; `tba` `Illinois Design Expo|At a glance`, `Employers › Text`, `How it runs › Times note`, `Students › Details`, `Students › Text`.

- [ ] **Step 1: Failing check.** Remove the baseline keys above. Add `$ci_copy_expect( 'expo', [ … ] );` with one row per Task 1 `expo.js` value under Wording, for example `[ 'Illinois Design Expo|At a glance', [ 0, 2 ], 'Date to be announced' ]`, `[ 'Illinois Design Expo|How it runs › Times note', [], ' · Times to be announced' ]`, `[ 'Illinois Design Expo|Students › Details', [ 3, 0 ], 'Work authorization' ]`, `[ 'Illinois Design Expo|Students › Details', [ 3, 1 ], 'International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position.' ]`, `[ 'Illinois Design Expo|Students › Details', [ 0, 0 ], 'Portfolio' ]`. Add a source check that `careers-industry/inc/expo-pages.php` holds no `<em>`, and that `careers-industry/inc/pages.php` holds the new Intro. Change `27-expo-site` lines 407–410 to the new headings (`The day`, `Prepare for the Expo` twice, `Meet Illinois design students`, `Get updates`) and lines 589–590 to `How did the Expo go?` and `Future Expos`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new `copy expo:` checks and the source checks fail; the voice check names the removed baseline keys.
- [ ] **Step 3: Implement.** Change the defaults in `expo.js` (keep each list's labels argument and every row the deck doesn't change, including the links in `Students › Details` rows 0 and 1). Update the `expo` excerpt in `pages.php`. Change `tools/patterns.py` as Wording says, then `python3 tools/patterns.py`. Remove `<em>`/`</em>` from every heading in `expo-pages.php`. For each old string, `grep -rnF '<old>' --exclude-dir=node_modules --exclude-dir=.git .` and update every copy Global constraint 6 lists; check that `Prepare for the Expo` and `The day` don't appear earlier in the generated pattern than the section the order test expects (the `EXPO_DAY` eyebrow is also `The day`, in the same place).
- [ ] **Step 4: Run** `node tools/site-text.js && node tools/site-text.js --check`, `npm run copy-map && node tools/copy-migration.js --check`, `python3 tools/patterns.py --check`, `php dev/checks.php`, `php -l` on the changed PHP, `vendor/bin/phpcs` on the changed PHP, `node --check` on `expo.js`, and the end-to-end specs above (Docker per the progress log: `npm run e2e:start`; delete any `.min` files `bash tools/build-assets.sh` wrote before the run). Expected: pass.
- [ ] **Step 5: Docs.** Update the page entries for the functions whose bodies changed (the `expo.*` sections in `docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo.mdx`, `pages.php`'s page list, the `expo-pages.php` builders and `CI_EXPO_MY_V2`, the `tools/patterns.py` Expo generators and `careers-industry/patterns/page-expo.mdx`), their facts in `docs/site/src/data/facts/`, the code note that quotes "Registration details for students" and "Pricing and registration" (`docs/site/src/data/code-notes.json`; mark it `"status": "fixed"` if this change fixes it), the note that quotes the Expo lede "Our Chicago employer fair…", and every sentence in `docs/site/src/content/docs/` and the `27-expo-site` spec page that quotes an old string ("One day in Chicago", "How it runs" as a heading, "Come ready", "Meet Illinois designers", "Save the season", "[TBA]", "How did the <em>Expo</em> go?"). Leave stamping and the coverage report to Task 3.
- [ ] **Step 6: Commit** `copy: Expo public sections, pattern and block pages`.

### Task 2: Expo live sections and messages

**Model:** mid-tier, because it applies fixed words and two matching server strings.

**Files:**
- Modify: `careers-industry/assets/js/sections/expo-live.js`, `careers-industry-core/inc/expo/rules.php` (lines 154, 357), `dev/checks.php` (lines 798, 911, and the new expectations), `dev/voice-baseline.json`, `tests/e2e/specs/24-expo-registrations.spec.js` (line 440), `25-expo-pages.spec.js` (line 160), `26-expo-attendees.spec.js` (line 184), `27-expo-site.spec.js` (line 370), `29-expo-day.spec.js` (lines 543, 545, 559, 560), `30-expo-after.spec.js` (line 961)
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; `vendor/bin/phpcs`; end-to-end `24-expo-registrations` through `31-expo-return`, `16-privacy`, `10-emails`

**Interfaces:**
- Consumes: `T()` in `expo-live.js`; `cic_expo_attend_message( string $code ): string` and the registration cleaner's `$errors['package_id']` in `rules.php`.
- Produces: the defaults and server strings under Wording, Task 2.

Deck rows: "Illinois Design Expo" rows "Date › Heading" through "Expo Survey › Bad link" (deck lines 272–286). Baseline keys to remove: every remaining `Illinois Design Expo|…` key under any rule: `accent` `Attending students › Heading`, `Date › Heading`, `Exhibitors › Heading`, `Expo Survey › Heading`, `Expo invitations › Heading`, `My Expo › Heading`, `Packages › Heading`, `Panel invitations › Heading`, `Program Pitch › Heading`, `Program › Heading`, `Sign-up › Heading`, `Status › Heading`, `Table registration › Heading`; `caps` `Date › Days`, `Date › Hours`, `Date › Minutes`, `Date › Seconds`; `staff` `Expo Survey › Bad link`, `Program Pitch › Received`, `Program Pitch › Resent`, `Program Pitch › Status, submitted`, `Status › Staff`, `Table registration › Inactive account`, `Table registration › Received`, `Table registration › Representatives hint`; `thanks` `Program Pitch › Received`, `Program Pitch › Resent`, `Table registration › Received`.

- [ ] **Step 1: Failing check.** Remove the baseline keys above. Add `$ci_copy_expect( 'expo-live', [ … ] );` with one row per Task 2 `expo-live.js` value under Wording (deck rows and the non-deck rows), for example `[ 'Illinois Design Expo|Date › Days', [], 'Days' ]`, `[ 'Illinois Design Expo|Status › Staff', [], 'You’re viewing as Industry Relations.' ]`, `[ 'Illinois Design Expo|Packages › Heading', [], 'Sponsorship Packages' ]`. Change `dev/checks.php` line 798 to expect `'Sign-up has closed. Contact Industry Relations to be added.'` (and its label, "closed says staff can add", to "closed says to contact Industry Relations") and line 911 to expect `'To change your Sponsorship Package, contact Industry Relations.'`. Add a check that no `T('Illinois Design Expo|…', …)` default in `expo-live.js` whose label ends in `Heading`, `Headline` or `Eyebrow` contains `<i>`. Change the end-to-end assertions listed under Files to the new words (`29-expo-day`'s chips to `Waiting for review`; leave `28-expo-program` line 553, which reads the admin screen's plugin label).
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new `copy expo-live:` checks and lines 798 and 911 fail; the voice check names the removed keys.
- [ ] **Step 3: Implement.** Change the defaults in `expo-live.js` (both `No organization` calls) and the two server strings in `rules.php`. Grep every old string as in Task 1; leave the copies listed under "Leave alone" (`pitches.php`'s label, `account.js`, emails, `review.php`, voice fixtures).
- [ ] **Step 4: Run** as in Task 1, Step 4 (without the pattern step), plus `vendor/bin/phpcs` and the PHP lint, with this task's specs. Expected: pass.
- [ ] **Step 5: Docs.** Update the entries and facts for the `expo-live.js` functions whose defaults changed (the pages under `docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/expo-live/`), `cic_expo_attend_message()` and the registration cleaner in `expo/rules.php` (their summaries and steps quote the old messages), and every sentence in `docs/site/src/content/docs/` (including the spec pages for 24, 25, 26, 27, 29 and 30), `docs/*.md` and the READMEs that quotes an old visitor string ("Contact us and we’ll add you", "To change your package, contact us.", "You’re viewing as staff.", "Thanks: we got your pitch", "your changed pitch is with staff again", "Open the whole link from your email, or ask Careers staff", "Waiting for staff" where it means the visitor's chip, "Where you stand", "Come along"). Leave stamping to Task 3.
- [ ] **Step 6: Commit** `copy: Expo live sections and messages`.

### Task 3: Docs close-out and the full set of checks

**Model:** mid-tier, because it runs the docs skill and the checks.

Call the Skill tool with `living-docs` once, and again at most 3 times (the config's fix rounds), committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`.

Then: `php dev/checks.php`; `vendor/bin/phpcs`; the `site` job's checks (`node --check` on the theme, plugin and tools JS; `node tools/prune-sections.js --check`; `node tools/site-text.js --check`; `node tools/copy-migration.js --check`; `node tools/guide-capture.js --validate`; `python3 tools/patterns.py --check`; `bash tools/build-assets.sh`); `cd docs/site && npm run index && npm run coverage && npm run agents -- --check`; and the end-to-end specs the tasks named (`15-convert 16-privacy 20-patterns 24-expo-registrations 25-expo-pages 26-expo-attendees 27-expo-site 28-expo-program 29-expo-day 30-expo-after 31-expo-return 40-copy-migration`) with the smoke specs, or a note that Docker can't run them here and CI runs them. Confirm `dev/voice-baseline.json` holds no key from the group `Illinois Design Expo`.
