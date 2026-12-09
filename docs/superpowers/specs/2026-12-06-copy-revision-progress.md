# Copy revision: progress

Brief: docs/superpowers/specs/2026-12-06-copy-revision-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: Foundation

- Date: 2026-12-08
- Pull request: #64
- Status: DONE

### Shipped

- The voice check: `ci_voice_problems()` in `dev/voice.php` flags the rules `staff`, `tba`, `tick`, `emdash`, `accent`, `caps`, `time`, `phone`, `thanks` and `dorm`. `php dev/checks.php` fails on a problem not in `dev/voice-baseline.json`, and on a baseline entry that's already fixed. The `accent` rule also reads Event pages' `hostH` and the Portfolio guide examples' stage titles.
- Headings without the italic accent: saved heading, headline and eyebrow values drop `<i>` and `<em>` when saved, drawn or converted (`ci_text_unitalic` in PHP, `T()` in `site.js`). CSS draws any left upright. The hero keeps its swash. The block style is now labelled "Orange accent".
- The one-time copy migration: `inc/copy-migration.php`, `tools/copy-migration.js` and `inc/copy-migration.json` (`npm run copy-map`), from the snapshot `tools/data/site-text-before-copy-2026-12.json`. It changes saved section text equal to the old default, guide steps (Resume steps paired by name), long unique strings in converted pages, and the `ci_site_text` option. It runs on `init` only for a map marked final by the `CI_COPY_FINAL` constant; until then, and after a site has migrated, a request returns before reading the map. CI checks the map is current. End-to-end spec `40-copy-migration` is in shard 1.
- The voice guide on the Learn site at `/contributing/voice/`, "Writing for visitors", built from `docs/voice.md`.

### Rulings

- Ruling: phase 1 ran on the earlier superpowers plan, before this brief; its own rulings are in pull request #64 — recorded here so later phases find them — none.

### Parked or left over

- Two italic headings the voice check can't see: `careers-industry/inc/expo-pages.php` (two `<em>` headings) goes to Phase 4; `CI_STEP_DEFAULT['h']` in `careers-industry/inc/sections.php` goes to Phase 2.
- Converted pages keep the old text where a new default only adds to it, since replacing it wouldn't be idempotent. Phase 6 reports how many such pairs it skipped.

### For the next phase

- When Resume guide steps are renamed or reordered, check the committed `steps` pairing in `tools/copy-migration.js`. If several steps change at once in a list that stays the same length, they can pair by place, wrongly; `STEP_MATCH` corrects that.
- `docs/developing.md` has a "Copy migration (1.55.0)" heading. Phase 6 sets it to the version it ships.
- Each phase now releases as a patch through ship (brief Decision 9). The earlier plan's "don't change VERSION" no longer applies.
- `15-convert`'s "converting every page" test once failed on the contact heading offset, before and after phase 1's changes, then passed. Treat one failure there as possibly unrelated, and check the base before blaming the change.

## Phase 2: Student pages and guides

- Date: 2026-12-09
- Pull request: #68
- Status: DONE

### Shipped

- Home, Quick find, Jobs & Internships, Internships for Credit, Portfolio, Resume, Career Advising and Pathways show the copy deck's wording; headings on these pages have no italic accent.
- Jobs & Internships has a second intro paragraph (`Open roles|Intro, second paragraph`), drawn by `pageHead(…, lede2)` and `ci_conv_head( …, $lede2 )`; its filter labels are sentence case with capitals from CSS; the job details' credit note links to Internships for Credit.
- Pathways has a "Considering Illinois design?" block above its buttons (`Pathways|Considering Illinois design? › Heading`, `› Text`, `› Button`, `› Button link`, default `https://art.illinois.edu/`; an empty link hides the button), on drawn and converted pages.
- The resume guide and the portfolio guide (steps, example resumes and the six example portfolios) carry the deck's wording; sample content no longer says "staff" or "dorm"; a new guide step's default heading is "A new step".
- `dev/checks.php` pins each page's expected defaults with `$ci_copy_expect( '<page>', [ [ key, path, want ] ] )`; `dev/voice-baseline.json` holds no key from these pages. A saved `<br>` in a field whose default is now plain draws as a space.
- Plan: `docs/superpowers/plans/2026-12-09-copy-revision-phase-2-students.md`.

### Rulings

- Ruling: the plan's Rulings 1–14 (sample-content rewording for "staff" and "dorm", `{contactEmail}` dropped from the guides' last lines, the Pathways block inside `pathways.buttons` with keys named `Pathways|Considering Illinois design? › …`, patterns' "Start small" heading left to Phase 5, `account.js`'s "Tap the bookmark" left, the page-head em-dash parked, one check helper) — see the plan — as written there.
- Ruling: a saved `<br>` in a field whose default is now plain becomes a space when tags are stripped (`ci_text_plain()`, `plain()` in `site.js`) — the deck drops `<br>` from two Home headings, and saved values would otherwise join words — cost if wrong: a space where an editor wanted none, in a plain field.
- Ruling: the account interests panel's empty line in `account.js` is updated with the Pathways "nothing selected" default — it is a word-for-word copy (Global constraint 6) and `38-career-interests` asserts both — cost if wrong: one account-screen sentence changes ahead of the account-screen program.
- Ruling: `pickLine()`'s code-drawn count on Pathways says "… selected." instead of "… ticked." — it sits where the new "Select the roles…" line sits — cost if wrong: five end-to-end assertions change back.
- Ruling: inline markup the old guide text had (`<b>`, links) stays on the matching words of the deck's new sentence — the deck tables show words, not markup — cost if wrong: a bold phrase Joey can unbold.
- Ruling: "Internships for Credit" in `Open roles|Job details › Internship credit note` links to `#credit`, the deck's words unchanged — the sentence names a page — cost if wrong: the field is HTML; Joey can unlink it.
- Ruling: the Career Advising lines that repeat "Microsoft Bookings" next to the existing heading and link, and the job-market line used three times (Jobs, Pathways, Resume guide) though the deck's intro says once, stay as the deck's rows word them (Decision 1) — fixing either changes a field the deck doesn't list — cost if wrong: a repeated phrase until Joey trims it.
- Ruling: built-in page excerpts in `careers-industry/inc/pages.php` that copy a page's Intro are updated with it (Global constraint 6) — cost if wrong: none.
- Ruling: Docker was started in the cloud container (`dockerd`) and the end-to-end specs ran locally; the gitignored `.min` files `tools/build-assets.sh` writes were deleted after each run so the local site served the edited sources — cost if wrong: none.
- Ruling: `15-convert`'s "converting every page; Restore all puts them back" failed locally on the contact heading offset (97px) on this branch and on base `8d37c82` alike, after passing earlier in the session, and passed again in the full local suite (742 of 742) — it depends on the site state left by earlier runs, as phase 1 noted — cost if wrong: none seen.

### Parked or left over

- Code-drawn text the voice check can't see: all-caps labels drawn by code (`FIRST YEAR` and `toUpperCase()` in `home.js` and `setChapter`, the job details drawer's PROGRAM, TYPE, WHERE, TERM, PAY, APPLY BY), and the em-dash in `pageHead()`/`ci_conv_head()`'s eyebrow ("01 — For students"). For Phase 6's sweep.
- `account.js:265` ("Tick the Pathways and Industries…") and `account.js`'s "Tap the bookmark…" are account screens: for the account-screen program.
- No default uses `CI_GUIDES.contactEmail` or `Portfolio guide|Contact link when there’s no email` any more; only staff-edited steps may. Whether to remove them is open.
- For Joey: the Bookings repetition on Career Advising and the thrice-used job-market line (Rulings above).
- Small test gaps: no check pins the JS copies of the new-step heading (`editor.js`, `guide-editor.js`) to `CI_STEP_DEFAULT['h']`; none covers the `jobs.head` converter wiring; no end-to-end test opens a converted Pathways page.
- A jobs page from before sections (1.19.0) holding the old built-in excerpt keeps the old intro if converted; the copy migration doesn't touch excerpts.

### For the next phase

- Add your page's `$ci_copy_expect( '<page>', [ … ] )` call after the last one in `dev/checks.php`; `ci_copy_expect_at()` reads into list and object defaults by path.
- Two site-text checks in `dev/checks.php` (around lines 3671 and 3690) use `Partner with us|Partnership levels › Heading` as "a heading whose default has italics". Phase 5 removes those italics: give them a fixture that doesn't rest on a real default.
- After each default change run `node tools/site-text.js` and `npm run copy-map`, and commit both generated files.
- `bash tools/build-assets.sh` writes `.min` files the theme serves when present; delete them before end-to-end runs on a local site.
- Docker can be started in a cloud session (`dockerd &`, then `npm run e2e:start`), so end-to-end specs can run locally.
- Portfolio guide steps have a `k` and pair by `k` in the migration (no `steps` array); Resume guide steps pair by place and were checked in order.

## Phase 3: Events

- Date: 2026-12-09
- Pull request: #70
- Status: DONE

### Shipped

- Fairs & Events, the five Event Type pages (Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips), the portfolio review event screens and the review survey show the copy deck's wording; their headings have no italic accent, and no "[TBA]", "tick" or "Careers staff" is left on them.
- "Give a talk" (Guest Speakers) and "Host a visit" (Field Trips) open the Contact form on "Other" (Decision 5); the Guest Speakers "Recordings" row is gone.
- The spring fair checklist gains "International students: ask whether the employer can hire with CPT or OPT"; the fair countdown's labels are sentence case, with capitals from CSS (`.cd span`).
- The review screens' server messages (`reviews/rest.php` agree, `reviews/survey.php` required answers), the survey's starting questions and the duplicate sign-up message (`CIC_REV_DUPE`) say the same as the page and name Industry Relations.
- `dev/checks.php` pins the defaults with `$ci_copy_expect( 'events' | 'event-pages' | 'review-events', … )` and source checks for the plugin strings; `dev/voice-baseline.json` holds no key from `Fairs & events`, `Event pages`, `Review event` or `Survey`.
- Plan: `docs/superpowers/plans/2026-12-09-copy-revision-phase-3-events.md`.

### Rulings

- Ruling: the plan's Rulings 1–7 (the new checklist item last in "At the fair", the fair countdown's sentence-case labels with CSS capitals, the deck's repeated "Next date"/"All dates" and button-matching headings kept, the review screens' server messages updated with their defaults, "Session Survey" kept as the domain word, the excerpts in `pages.php` updated, `revRows()`'s `toUpperCase()` left for Phase 6) — see the plan — as written there.
- Ruling: docs that call the box and sections "Next up", "This season" or "the Chicago Expo" stay — they name the editor's section titles (`SECTION(key + '.next', 'Next up')`, "This season (dates)", "Chicago Expo"), which this phase doesn't change, not visitor headings — cost if wrong: a doc reader looks for the old heading on the page.
- Ruling: converted pages (core blocks) keep this phase's short changed strings after the migration (headings under 20 characters, `hostH`, the "[TBA]" rows, the Recordings row, the Get involved buttons' `?interest=` topic), because the copy migration pairs only long unique strings in converted pages (phase 1's design, `MIN` 20 in `tools/copy-migration.js`) — handed to Phase 6, which proves the migration on converted pages and reports skipped pairs — cost if wrong: a site that converted these pages before the release shows "Chicago Expo", "Next up" and "[TBA]" rows until Joey edits them.
- Ruling: the review survey's starting questions and `CIC_REV_DUPE` drop "Careers staff"/"staff" ("Anything you’d like Industry Relations to know?", "Notes for the student (they’ll see these; Industry Relations won’t)", "…use the link in your email, or contact Industry Relations."), though the deck doesn't list them — Global constraint 3 and the deck's "make every screen say Industry Relations"; question ids stay, and a site's saved question list keeps its saved labels (the copy migration doesn't read it) — cost if wrong: three plugin strings Joey can edit in Settings › Session Survey.
- Ruling: Docker ran in the cloud container; the end-to-end specs ran locally, on a freshly restarted environment when leftover state from earlier runs failed a test (`22-portfolio-reviews` once expected 2 series links and got 1, then passed alone) — cost if wrong: none seen.

### Parked or left over

- `careers-industry-core/inc/reviews/notify.php` line 232: the cancellation email says "Careers staff cancelled the portfolio review" (an email: Anti-goal 1, for the later program).
- The Expo's own copies of these sentences ("Open the whole link … Careers staff", "once staff have looked", "Date [TBA]", the countdown's `DAYS` keys) in `expo-live.js`, `expo.js`, `inc/expo/*.php` and their docs: Phase 4.
- `account.js`'s "Their link" and "Tick the box to agree." and `accounts/directory.php`'s "Tick the box to agree.": the account-screen program.
- Code-drawn capitals in `event-pages.js` `revRows()` (month, weekday, time `toUpperCase()`): Phase 6, with phase 2's.
- Converted pages' short strings (Rulings above): Phase 6.

### For the next phase

- The `.cd span` rule in `site.css` now draws capitals (`text-transform: uppercase`), and it reaches the Expo countdown too: Phase 4 can write the Expo's `Illinois Design Expo|Date › Days` (and Hours, Minutes, Seconds) defaults in sentence case without a CSS change.
- `Survey|Required`, `Yes`, `No` and `Rating hint` are shared with the Expo survey (`SEC_KEYS['expo.survey']`); this phase changed only `Survey|Bad link`, `Eyebrow`, `Heading` and `Fix`, which only the review survey draws.
- An old-default pin in `dev/checks.php` (Task 1 found one on the Subscribe label in the `evSubscribe` source check) is a copy to update; the voice-rule fixtures near the voice check (`'Contact Careers staff.'`, `'Date [TBA].'`) are not.
- The full end-to-end suite takes well over an hour on one machine here; restart the environment (`npm run e2e:stop && npm run e2e:start`) before a full run, since leftover Review Events fail `22-portfolio-reviews`.

## Phase 4: Illinois Design Expo

- Date: 2026-12-09
- Pull request: pending
- Status: DONE

### Shipped

- The Expo page's public sections (intro, banner, the day, students, employers, stay posted) show the copy deck's wording; no "[TBA]" is left ("Date to be announced", "Venue to be announced", "Times to be announced"), and students get a "Work authorization" row about CPT and OPT.
- The countdown's labels are sentence case ("Days", "Hours", "Minutes", "Seconds"), drawn in capitals by phase 3's `.cd span` rule.
- The live sections and messages (status, sign-up, table registration, Sponsorship Packages, Program Pitch, Expo Survey) say "Industry Relations", start "Thanks." instead of "Thanks:", and their headings have no italic accent. The plugin's matching server messages (`expo/rules.php` closed sign-up and locked package, `expo/registrations.php` no organization, `expo/pitches.php` pitch limit and change refusal) say the same.
- The Expo page pattern (`tools/patterns.py`, `patterns/page-expo.php`) carries the copies of the changed defaults; the Expo's own block pages (`inc/expo-pages.php`) have no `<em>` headings; the built-in Expo excerpt in `inc/pages.php` is the new intro.
- `dev/checks.php` pins the defaults with `$ci_copy_expect( 'expo' | 'expo-live', … )` and source checks for the plugin strings and `<i>`-free headings; `dev/voice-baseline.json` holds no `Illinois Design Expo|…` key.
- Plan: `docs/superpowers/plans/2026-12-09-copy-revision-phase-4-expo.md`.

### Rulings

- Ruling: the plan's Rulings 1–8 (the Times note's leading space, the three non-deck strings "Who will be at your table, up to 6.", "You’re viewing as Industry Relations." and "Waiting for review", `cic_expo_pitch_status_label()` kept for admin, the `rules.php` server copies, every `<em>` heading in `expo-pages.php`, the pattern's own sentences kept and the Work authorization row added, "How it runs" becoming "The day", and the leftovers listed there) — see the plan — as written there.
- Ruling: the editor's section title "Sponsorship packages" (`SECTION('expo.packages', …)` in `expo-live.js`, `convert-features.php`'s list) stays — it names the section in the editor, not a visitor heading (phase 3's ruling on section titles) — cost if wrong: the editor's list says "packages" in lower case.
- Ruling: `cic_expo_can_message( 'no_org' )` in `expo/registrations.php` takes the new "No organization" words, and the two pitch errors in `expo/pitches.php` that said "staff" name Industry Relations — server messages shown on the same screen as this phase's changed defaults (Global constraints 3 and 6; phase 3's Ruling 4) — cost if wrong: three plugin strings change ahead of a later pass.
- Ruling: the whole-branch review ran three lens reviewers (Spec; Correctness with Security and Reliability; Standards and lean) instead of five — the change is wording only, with no new data, route or permission — cost if wrong: a security or load problem in a copy change goes unseen.
- Ruling: the end-to-end suite ran in full locally (744 of 744, on a freshly restarted site) because the diff touches shared paths (theme assets, `tools/`, patterns); the `.min` files from `tools/build-assets.sh` were deleted after it ran — cost if wrong: none.

### Parked or left over

- `cic_expo_pitch_status_label( 'submitted' )` ("Waiting for staff", read by the Expo admin screen, the day report and the privacy export), `account.js`'s `REV_STATUS`, and admin comments and docs that say "staff": the admin and account-screen program.
- The Employers page's Expo tile "Date [TBA]" and "20–35 employers" in `employers.js`: Phase 5.
- `Illinois Design Expo|Expo invitations › Bad link` ("Open the whole link from your email…") and `Table registration › Contact button` ("Ask us to link your organization"): the deck doesn't list them; a later wording pass.
- "Your sign-up is cancelled" in `Sign-up › Cancelled`, `Cancel confirm` and `Review kept`: constraint 5 wants "canceled" in prose, but the deck doesn't list them; for Phase 6's sweep.
- The pattern eyebrow "Events — Illinois Design Expo" em-dash: Phase 6, with phase 2's page-head em-dash.
- For Joey: the Expo pattern's Students and Employers ledes keep their own second sentences ("Sign up below so we know you’re coming.", "Space is limited, so register early."), so a page built from the pattern and a drawn page read differently there; `Panel invitations › Heading` says "Your invitation" while the block page says "Your invitations" (older wording).
- Small test gaps: no check pins `tools/patterns.py`'s Expo wording (only `--check` and `27-expo-site`'s order test, which finds short headings like "The day" by first occurrence).

### For the next phase

- Phase 5's Employers page holds an Expo tile (`employers.js` line 15) that still says "Date [TBA]"; the Expo page now says "Date to be announced".
- Server messages the page shows in place of its own default are copies to update with it (Global constraint 6): grep `careers-industry-core/inc/` for the old sentence too, not only the theme and tests.
- `pages.php` also has an `expo-partners` excerpt ("Meet Illinois designers in Chicago…"); it is its own page's text, left as is.
- The full end-to-end suite ran in 32 minutes here on a freshly restarted site (`npm run e2e:stop && npm run e2e:start`).
