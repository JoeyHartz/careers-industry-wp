# Copy revision phase 3: Events

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** Put the approved wording on the Events pages: Fairs & Events, the five Event Type pages (Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips), the portfolio review event screens and the review survey, so they speak to students first, say "Industry Relations", and drop every "[TBA]", "tick" and italic heading. "Give a talk" and "Host a visit" open the Contact form on "Other" (Decision 5). An Event's status stays "Cancelled".

**Architecture:**
- Wording defaults live next to their code: `T()` in `careers-industry/assets/js/sections/events.js` (Fairs & events sections, the fair countdown), `TD('Event pages|<page>', {…})` data and `T('Event pages|Shared › …')` headings in `careers-industry/assets/js/sections/event-pages.js`, `T('Review event|…')` and `T('Survey|…')` in `careers-industry/assets/js/sections/review-event.js`, and a few shared ones in `careers-industry/assets/js/site.js` (the spring fair `Student checklist` `TD()` near line 592, `Fairs & events|The season › No events` near line 610, `nextUp()`'s `Event pages|Shared › No next date, detail` near line 795).
- Converted pages read the same keys through `$w( '<key>' )` in `careers-industry/inc/convert-drawn.php` and `careers-industry/inc/convert-features.php`; they hold no copies of the words, so they don't change.
- The built-in pages' excerpts in `careers-industry/inc/pages.php` (lines 26–27) copy the Fairs & Events and Workshops intros; they change with them (phase 2's Ruling on excerpts).
- The review screens' server messages that the page shows in place of its own (`careers-industry-core/inc/reviews/rest.php` line 348, `careers-industry-core/inc/reviews/survey.php` line 385) change with the matching `T()` default.
- `node tools/site-text.js` collects every default into `careers-industry/inc/site-text.json`; `npm run copy-map` rebuilds `careers-industry/inc/copy-migration.json`. `dev/checks.php` pins each task's defaults with `$ci_copy_expect( '<page>', [ … ] )` and runs the voice check against `dev/voice-baseline.json`, which shrinks task by task.

**Tech stack:** PHP 8.0–8.3 with WordPress (block theme and plugin), vanilla JavaScript, Node build tools, Playwright end-to-end tests, the Astro (Starlight) Learn site in `docs/site/`.

**Spec:** `docs/superpowers/specs/2026-12-06-copy-revision-design.md`, phase 3, and Global constraints. Wording: the copy deck `docs/superpowers/specs/2026-12-06-copy-revision.md`, section "Events" (lines 191–250): "Fairs & Events" (195–207), "Event Type pages" (209–227), "Portfolio review events and surveys" (229–250). Progress log: `docs/superpowers/specs/2026-12-06-copy-revision-progress.md` (read phase 2's "For the next phase").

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
  - No new wording key. No key is renamed. No `SEC_KEYS` change.
  - Check calls in `dev/checks.php`, each added after the last existing `$ci_copy_expect( … );` call (today `'portfolio-guide'`): `$ci_copy_expect( 'events', [ … ] );` (Task 1), `$ci_copy_expect( 'event-pages', [ … ] );` (Task 2), `$ci_copy_expect( 'review-events', [ … ] );` (Task 3). Each row is `[ string $key, array $path, mixed $want ]`, `[]` path for a whole string default; `ci_copy_expect_at()` reads list indexes and object keys.
  - Expected values are written as they will appear in `site-text.json`. New text uses a bare `&` (as most plain defaults do, for example `Students & partners`) and the deck's curly apostrophes (`’`).
  - The fair countdown's unit labels in `events.js` (not wording keys): `Days`, `Hours`, `Minutes`, `Seconds`.
- **Data shapes.**
  - `Fairs & events|The spring fair › Student checklist`: list of `[ group, [ item, … ] ]`, groups `Before` and `At the fair` unchanged. Item `Attend a Portfolio Review Night` (`[0,1,2]`) becomes `Get feedback at a portfolio review`; `Prepare a 30-second introduction` (`[1,1,1]`) becomes `Prepare a 30-second introduction about yourself and your work`; `Ask about credit-eligible internships` (`[1,1,2]`) becomes `Ask whether the internship could count for course credit`; a new last item `[1,1,3]` is `International students: ask whether the employer can hire with CPT or OPT`. Other items unchanged.
  - `Event pages|<page>` objects keep every property (`kind`, `title`, `aud`, `lede`, `none`, `expect`, `host`, `hostH`, and `gallery` / `oneOnOne`); `expect` is a list of `[ topic, detail ]`; `host` is `[ text, button label, Contact form topic ]`.
  - `Event pages|Guest speakers` `expect` loses its last row (`Recordings`), leaving three rows.
- **Wording.** The deck's Proposed text, exactly, for every row of the "Events" section. Laid out by key:
  - Task 1 (Fairs & events): `Fairs & events|Intro` = `Career fairs, the Illinois Design Expo in Chicago, workshops, guest speakers, exhibitions, portfolio reviews and field trips.`; `Fairs & events|The spring fair › Heading` = `Spring career fair`; `Fairs & events|The spring fair › Time and place` = `10 a.m. to 3 p.m. · Illini Union, Rooms A–C · Open to all College of Fine & Applied Arts students`; the checklist items above; `Fairs & events|Chicago Expo › Heading` = `Illinois Design Expo`; `Fairs & events|Chicago Expo › Text` = `A daytime employer fair and evening reception in Chicago for Industrial Design and Graphic Design students, with portfolio reviews from visiting designers. Date to be announced.`; `Fairs & events|The season › Heading` = `Event calendar`; `Fairs & events|The season › Subscribe` = `Subscribe in your calendar app`; `Fairs & events|The season › No events` = `No events for this audience yet. New ones are added through the year.`
  - Task 2 (Event pages):
    - `Event pages|Workshops`: `lede` = `Short, hands-on workshops on resumes, LinkedIn, internship credit and job offers. Bring a draft to work on.`; `expect[3]` = `['Sign-up', 'Sign up on each workshop’s page. Spots can be limited.']`; `host[0]` = `Employers and alumni can teach a workshop on a skill students need, such as interviewing, pricing freelance work or presenting a portfolio.`; `hostH` = `Teach a workshop`.
    - `Event pages|Guest speakers`: `expect` without the `Recordings` row; `host[0]` = `Alumni and partners can talk to students about their work and career path, in person or online.`; `host[2]` = `Other`; `hostH` = `Give a talk`.
    - `Event pages|Exhibitions`: `host[0]` = `Sponsor a show, display student work in your space, or bring your team to an opening.`; `hostH` = `Support an exhibition`.
    - `Event pages|Portfolio reviews`: `host[0]` = `Alumni and industry designers can join a review night and give students specific feedback before they meet employers.`; `hostH` = `Volunteer as a reviewer`.
    - `Event pages|Field trips`: `expect[1]` = `['Where', 'Design studios and companies, mostly in Chicago.']`; `expect[2]` = `['Cost', 'Each listing gives the cost, if there is one.']`; `host[0]` = `Host students at your studio or office for an afternoon. Give a short tour, show some current work, and leave time for questions.`; `host[2]` = `Other`; `hostH` = `Host a visit`.
    - `Event pages|Shared › Next up heading` = `Next date`; `Event pages|Shared › What to expect heading` = `What to expect`; `Event pages|Shared › This season heading` = `All dates`; `Event pages|Shared › No next date, detail` = `No date is scheduled yet. New dates are added through the year.`; `Event pages|Portfolio reviews › One-on-one box, text` = `Book a 30-minute one-on-one review on the Career Advising page.`
  - Task 3 (Review event and Survey): `Review event|Availability hint` = `Select the times you can meet students. Each time is one short review.`; `Review event|How it works › Reviewer 1` = `Volunteer for this event and select the times you can meet students.`; `Review event|Terms tick` = `Check the box to agree.`; `Review event|Student link` = `Portfolio link`; `Review event|Reviewer, thanks` = `Thanks for signing up. Industry Relations will review it and email you.`; `Review event|Reviewer, waiting` = `Thanks for signing up. Industry Relations will review it and email you.`; `Review event|Inactive, message` = `Your account can’t book or give portfolio reviews right now. Contact Industry Relations to fix this.`; `Review event|Reviewer, not active` = `Your sign-up for this event isn’t active. If you think this is a mistake, contact Industry Relations.`; `Review event|Not available, detail` = `It may have been canceled. If you think this is a mistake, contact Industry Relations.`; `Review event|Entry, reviewers text` = `Give students feedback on their portfolios at times that work for you.`; `Review event|Reviewers intro` = `Faculty, designers, partners and alumni give students one-on-one feedback on their portfolios.`; `Review event|Student heading` = `Book your review`; `Review event|Pending heading` = `Waiting for approval`; `Review event|Inactive heading` = `Account not active`; `Review event|Visitor heading` = `Book a review or volunteer`; `Review event|Reviewers heading, big` = `Review portfolios`; `Review event|How it works heading` = `How it works`; `Review event|About heading` = `About this review`; `Survey|Bad link` = `This survey link doesn’t work. Open the full link from your email again. If it still doesn’t work, contact Industry Relations.`; `Survey|Eyebrow` = `Review survey`; `Survey|Heading` = `How did your review go?`; `Survey|Fix` = `Answer the questions marked required, then send again.`
  - Server copies (Task 3): in `careers-industry-core/inc/reviews/rest.php` line 348 both `'Tick the box to agree.'` become `'Check the box to agree.'`; in `careers-industry-core/inc/reviews/survey.php` line 385 `'Please answer the questions marked required.'` becomes `'Answer the questions marked required, then send again.'`.
  - Headings, eyebrows and headlines on these pages the deck doesn't list lose only `<i>` and `</i>`; their words stay.
- **The rules.**
  - After any default change: `node tools/site-text.js`, `node tools/site-text.js --check`, then `npm run copy-map` and `node tools/copy-migration.js --check`; commit `site-text.json` and `copy-migration.json` with the task.
  - Excerpts in `careers-industry/inc/pages.php` that copy an Intro change with it: `events` (line 26) takes Task 1's Intro, `workshops` (line 27) Task 2's Workshops `lede`.
  - The countdown keeps its look: `.cd span` in `careers-industry/assets/css/site.css` (line 585) gains `text-transform: uppercase`; the labels in `events.js` are sentence case.
  - Leave alone (out of this phase): the Expo's own copies of these sentences in `careers-industry/assets/js/sections/expo-live.js` and `careers-industry-core/inc/expo/*.php` (Phase 4); `account.js`'s "Their link" and "Tick the box to agree.", `careers-industry-core/inc/accounts/directory.php`'s "Tick the box to agree." (account screens, Anti-goal 1); the emails in `careers-industry-core/inc/reviews/notify.php` (Anti-goal 1); the voice-check fixtures in `dev/checks.php` around line 5452 (`'Contact Careers staff.'`, `'10 am – 3 pm'`, `'Date [TBA].'`, `'Teach a <i>workshop'`), which test the rules and are no copies of a default; the Event-row eyebrows' `toUpperCase()` in `event-pages.js` `revRows()` (code-drawn capitals, with Phase 2's parked ones, for Phase 6); "Session Survey" as the domain word in `CONTEXT.md`, admin screens, comments and test names.

## Rulings (to go in the progress log)

1. Ruling: the new checklist item "International students: ask whether the employer can hire with CPT or OPT" goes last in the "At the fair" group, and the three changed items keep their places — the deck lists four items in one cell without groups, and the question is one to ask employers at the fair — cost if wrong: Joey drags one line.
2. Ruling: the fair countdown's hard-coded `DAYS`, `HOURS`, `MINUTES`, `SECONDS` in `events.js` become `Days`, `Hours`, `Minutes`, `Seconds`, with `text-transform: uppercase` on `.cd span` — Global constraint 3 and the deck name "DAYS" as an all-caps label, and this countdown sits on this phase's page; the CSS rule also reaches the Expo countdown, whose keyed labels Phase 4 changes — cost if wrong: none seen; the screen looks the same.
3. Ruling: the "Next up" and "This season" headings become "Next date" and "All dates", the same words as their eyebrows, and the Exhibitions and Field Trips Get involved headings match their button labels ("Support an exhibition", "Host a visit") — the deck gives these words (Decision 1) — cost if wrong: repeated words until Joey edits one.
4. Ruling: the server messages the review screens show in place of their own default, `reviews/rest.php`'s "Tick the box to agree." and `reviews/survey.php`'s "Please answer the questions marked required.", take the new words — they are copies of `Review event|Terms tick` and `Survey|Fix` on the same screen (Global constraint 6); the account screen's and the Expo's copies wait for their programs — cost if wrong: two plugin strings change ahead of a later pass.
5. Ruling: "Session Survey" stays the domain word (CONTEXT.md, admin, tests); only the visitor-facing eyebrow `Survey|Eyebrow` becomes "Review survey", as the deck says — the deck's wording is for the page; the anti-goals keep admin text — cost if wrong: the page and the admin name the survey differently.
6. Ruling: excerpts in `careers-industry/inc/pages.php` that copy the Fairs & Events and Workshops intros are updated with them, as in phase 2 — they are copies of the default (Global constraint 6) — cost if wrong: none.
7. Ruling: the Event-row eyebrows `revRows()` draws with `toUpperCase()` (month, weekday, time) stay, for Phase 6's sweep with phase 2's parked code-drawn capitals — the `.eyebrow` class already draws capitals with CSS, so the change is one line there, but it joins the other code-drawn capitals already parked — cost if wrong: screen readers hear the capitals until Phase 6.

## Review Focus

The five inputs most likely to break for real users that the spec doesn't spell out.

1. **A site that saved the old Event page data (`Event pages|Guest speakers` with four `expect` rows, or `host[2]` = `Mentoring (alumni)`):** the saved value still draws as saved (the copy migration, not this phase, moves untouched values), and the new defaults draw only where nothing is saved; `npm run copy-map` pairs each whole old object with the new one. Tests in Task 2 (`copy-migration.json` regenerated and `--check` passing; `40-copy-migration` in the full run).
2. **"Give a talk" and "Host a visit" clicked on a drawn page and on a converted page:** the Contact form opens with "Other" selected, as "Offer a workshop" already does. Tests in Task 2 (an end-to-end assertion in `33-site-events` or the nearest Event Type page spec, and the converter reads `host[2]` through `$w`).
3. **A saved heading with italics on these pages (`The spring <i>fair</i>`):** it draws upright (phase 1's `T()` strips it); the voice baseline holds no key from `Fairs & events`, `Event pages`, `Review event` or `Survey`. Tests in Tasks 1–3 (`php dev/checks.php`).
4. **A failed agree or survey send that the server refuses:** the message shown is the new wording, the same whether the page's own check or the server's caught it. Tests in Task 3 (`22-portfolio-reviews`).
5. **The review event page for each viewer (visitor, pending, inactive, student, reviewer):** each heading shows the new words; `35-review-events-on-events` line 532's `Book or volunteer` becomes `Book a review or volunteer`, and line 540's `Book your review` still passes. Tests in Task 3.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| `careers-industry/assets/js/sections/events.js` | Modify | Fairs & events defaults; countdown labels |
| `careers-industry/assets/js/sections/event-pages.js` | Modify | Event Type page data and shared headings |
| `careers-industry/assets/js/sections/review-event.js` | Modify | Review event and Survey defaults |
| `careers-industry/assets/js/site.js` | Modify | Spring fair checklist, season empty line, `nextUp()` empty detail |
| `careers-industry/assets/css/site.css` | Modify | `.cd span` capitals from CSS |
| `careers-industry/inc/pages.php` | Modify | Built-in excerpts for Fairs & Events and Workshops |
| `careers-industry-core/inc/reviews/rest.php` | Modify | Agree error |
| `careers-industry-core/inc/reviews/survey.php` | Modify | Survey required error |
| `careers-industry/inc/site-text.json` | Regenerate | `node tools/site-text.js` |
| `careers-industry/inc/copy-migration.json` | Regenerate | `npm run copy-map` |
| `dev/checks.php` | Modify | `events`, `event-pages`, `review-events` expectations |
| `dev/voice-baseline.json` | Modify | Shrinks by these pages' keys |
| `tests/e2e/specs/33-site-events.spec.js` or `36-series-and-site-calendar.spec.js`, `35-review-events-on-events.spec.js`, `22-portfolio-reviews.spec.js` | Modify | Assertions on changed words |
| `docs/site/…`, `docs/agents/…` | Modify | Entries, facts, Learn pages for what changed |

## Parallel groups

None: tasks run in order (all three touch `site.js`, `dev/checks.php`, `dev/voice-baseline.json` and the generated files).

---

### Task 1: Fairs & Events

**Model:** mid-tier, because it applies fixed words in one existing pattern.

**Files:**
- Modify: `careers-industry/assets/js/sections/events.js`, `careers-industry/assets/js/site.js` (`Fairs & events|The spring fair › Student checklist` near line 592, `Fairs & events|The season › No events` near line 610), `careers-industry/assets/css/site.css` (`.cd span`, line 585), `careers-industry/inc/pages.php` (line 26), `dev/checks.php`, `dev/voice-baseline.json`
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`; end-to-end `33-site-events`, `36-series-and-site-calendar`, `01-public`, `02-snapshots`, `15-convert`

**Interfaces:**
- Consumes: `$ci_copy_expect( string $page, array $rows )` in `dev/checks.php`.
- Produces: the defaults under Wording, Task 1.

Deck rows: "Fairs & Events" (deck lines 195–207). Baseline keys to remove: `accent` `Fairs & events|Chicago Expo › Heading`, `Fairs & events|The season › Heading`, `Fairs & events|The spring fair › Heading`; `tba` `Fairs & events|Chicago Expo › Text`; `time` `Fairs & events|The spring fair › Time and place`; and any other `Fairs & events|…` key under any rule.

- [ ] **Step 1: Failing check.** Remove the baseline keys above. Add `$ci_copy_expect( 'events', [ … ] );` with one row per Task 1 value under Wording, for example `[ 'Fairs & events|The spring fair › Heading', [], 'Spring career fair' ]`, `[ 'Fairs & events|The spring fair › Student checklist', [ 1, 1, 3 ], 'International students: ask whether the employer can hire with CPT or OPT' ]`, and `[ 'Fairs & events|The spring fair › Student checklist', [ 0, 1, 2 ], 'Get feedback at a portfolio review' ]`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new `copy events:` checks fail, and the voice check names the removed baseline keys.
- [ ] **Step 3: Implement.** Change the defaults in `events.js` and `site.js`. Change the countdown's four `<span>` labels to sentence case and add `text-transform: uppercase` to `.cd span`. Update the `events` excerpt in `pages.php`. For each old string, `grep -rnF '<old>' --exclude-dir=node_modules --exclude-dir=.git .` and update every copy Global constraint 6 lists (none expected in `convert-*.php`, which read keys; leave the voice fixtures near `dev/checks.php` line 5452). `36-series-and-site-calendar` line 794 finds the Subscribe link with `hasText: 'Subscribe'`, which still matches; leave it.
- [ ] **Step 4: Run** `node tools/site-text.js && node tools/site-text.js --check`, `npm run copy-map && node tools/copy-migration.js --check`, `php dev/checks.php`, `node --check` on the changed JS, and the end-to-end specs above (Docker per the progress log; delete `.min` files after `bash tools/build-assets.sh` before running them). Expected: pass.
- [ ] **Step 5: Docs.** Update the page entries for the functions whose bodies changed (the `events.*` sections in `docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/events.mdx`, the site.js functions holding the checklist and the season list, `pages.php`'s page list), their facts in `docs/site/src/data/facts/`, and every sentence in `docs/site/src/content/docs/` that quotes an old string ("The spring fair", "Chicago Expo" as a heading, "The season", "industry days"). Leave stamping and the coverage report to Task 4.
- [ ] **Step 6: Commit** `copy: Fairs & Events`.

### Task 2: Event Type pages

**Model:** mid-tier, because it edits the existing `TD()` data objects and shared headings.

**Files:**
- Modify: `careers-industry/assets/js/sections/event-pages.js`, `careers-industry/assets/js/site.js` (`nextUp()`'s `Event pages|Shared › No next date, detail`, near line 795), `careers-industry/inc/pages.php` (line 27), `dev/checks.php`, `dev/voice-baseline.json`, the end-to-end spec that opens an Event Type page's Get involved button (add one if none does)
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; end-to-end `33-site-events`, `35-review-events-on-events`, `36-series-and-site-calendar`, `01-public`, `02-snapshots`, `15-convert`

**Interfaces:**
- Consumes: `hostBlock(text, label, interest)` in `site.js` (the button opens Contact with `data-interest`), the Contact form topic `Other` (already used by Workshops).
- Produces: the defaults under Wording, Task 2.

Deck rows: "Event Type pages" (deck lines 209–227). Baseline keys to remove: `accent` `Event pages|Exhibitions`, `Event pages|Field trips`, `Event pages|Guest speakers`, `Event pages|Portfolio reviews`, `Event pages|Workshops`, `Event pages|Shared › Next up heading`, `Event pages|Shared › This season heading`, `Event pages|Shared › What to expect heading`; `tba` `Event pages|Field trips`, `Event pages|Guest speakers`, `Event pages|Workshops`; and any other `Event pages|…` key under any rule.

- [ ] **Step 1: Failing check.** Remove the baseline keys above. Add `$ci_copy_expect( 'event-pages', [ … ] );` with one row per Task 2 value, by path, for example `[ 'Event pages|Guest speakers', [ 'host', 2 ], 'Other' ]`, `[ 'Event pages|Field trips', [ 'host', 2 ], 'Other' ]`, `[ 'Event pages|Workshops', [ 'expect', 3, 1 ], 'Sign up on each workshop’s page. Spots can be limited.' ]`, plus a row pinning the speakers' row count: `[ 'Event pages|Guest speakers', [ 'expect', 3 ], null ]` and `[ 'Event pages|Guest speakers', [ 'expect', 2, 0 ], 'Open to' ]`. Add the end-to-end assertion: on the Guest Speakers page, the Get involved button "Offer a talk" opens the Contact form with the topic "Other" selected; the same for Field Trips' "Host a visit".
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new `copy event-pages:` checks fail; the voice check names the removed keys.
- [ ] **Step 3: Implement.** Change the five `TD()` objects (keep each object's property order, its labels object and every property the deck doesn't change) and the three shared headings in `event-pages.js`; the `No next date, detail` default in `site.js`; the `workshops` excerpt in `pages.php`. Grep every old string as in Task 1.
- [ ] **Step 4: Run** as in Task 1, Step 4, with this task's specs. Expected: pass.
- [ ] **Step 5: Docs.** Update the entries and facts for `event-pages.js` (`EVENT_PAGES`, its sections), `nextUp()` in site.js, `pages.php`'s list, and every sentence in `docs/site/src/content/docs/` that quotes an old string ("Next up" as a heading, "This season", "Mentoring (alumni)" as the talk's topic, "Recruiting" as the visit's topic, "[TBA]" rows). Leave stamping to Task 4.
- [ ] **Step 6: Commit** `copy: Event Type pages`.

### Task 3: Portfolio review events and surveys

**Model:** mid-tier, because it applies fixed words and two matching server strings.

**Files:**
- Modify: `careers-industry/assets/js/sections/review-event.js`, `careers-industry-core/inc/reviews/rest.php` (line 348), `careers-industry-core/inc/reviews/survey.php` (line 385), `tests/e2e/specs/35-review-events-on-events.spec.js` (line 532), `tests/e2e/specs/22-portfolio-reviews.spec.js` where it asserts a changed string, `dev/checks.php`, `dev/voice-baseline.json`
- Regenerate: `site-text.json`, `copy-migration.json`
- Test: `dev/checks.php`; `vendor/bin/phpcs`; end-to-end `22-portfolio-reviews`, `35-review-events-on-events`, `16-privacy`, `46-event-plans`, `10-emails`

**Interfaces:**
- Consumes: `cic_bad( $message, $fields )` in the plugin; `T()` in `review-event.js`.
- Produces: the defaults and server strings under Wording, Task 3.

Deck rows: "Portfolio review events and surveys" (deck lines 229–250). Baseline keys to remove: `accent` `Review event|About heading`, `How it works heading`, `Inactive heading`, `Pending heading`, `Reviewers heading, big`, `Student heading`, `Visitor heading`, `Survey|Heading`; `staff` `Review event|Inactive, message`, `Reviewer, thanks`, `Reviewer, waiting`, `Survey|Bad link`; `thanks` `Review event|Reviewer, thanks`; `tick` `Review event|Availability hint`, `How it works › Reviewer 1`, `Terms tick`; and any other `Review event|…` or `Survey|…` key under any rule.

- [ ] **Step 1: Failing check.** Remove the baseline keys above. Add `$ci_copy_expect( 'review-events', [ … ] );` with one row per Task 3 default under Wording, for example `[ 'Review event|Visitor heading', [], 'Book a review or volunteer' ]` and `[ 'Survey|Eyebrow', [], 'Review survey' ]`. Add a source check: `careers-industry-core/inc/reviews/rest.php` contains `'Check the box to agree.'` and not `'Tick the box to agree.'`; `careers-industry-core/inc/reviews/survey.php` contains `'Answer the questions marked required, then send again.'`. Change `35-review-events-on-events` line 532 to `Book a review or volunteer`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail; the voice check names the removed keys.
- [ ] **Step 3: Implement.** Change the defaults in `review-event.js` and the two server strings. Grep every old string as in Task 1; leave the copies listed under "Leave alone" (Expo, account screens, emails, voice fixtures, "Session Survey" as a name). `22-portfolio-reviews` line 187 asserts the student's steps don't contain "tick the times"; it still passes.
- [ ] **Step 4: Run** as in Task 1, Step 4, plus `vendor/bin/phpcs` and the PHP lint, with this task's specs. Expected: pass.
- [ ] **Step 5: Docs.** Update the entries and facts for the `review-event.js` functions whose defaults changed, `reviews/rest.php`'s agree route and `reviews/survey.php`'s answer handler (their responses), and every sentence in `docs/site/src/content/docs/`, `docs/*.md` and the READMEs that quotes an old visitor string ("Book or volunteer", "Their link", "How did it go?", "Tick the box to agree."). Leave stamping to Task 4.
- [ ] **Step 6: Commit** `copy: portfolio review events and surveys`.

### Task 4: Docs close-out and the full set of checks

**Model:** mid-tier, because it runs the docs skill and the checks.

Call the Skill tool with `living-docs` once, and again at most 3 times (the config's fix rounds), committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`.

Then: `php dev/checks.php`; `vendor/bin/phpcs`; the `site` job's checks (`node --check` on the theme, plugin and tools JS; `node tools/prune-sections.js --check`; `node tools/site-text.js --check`; `node tools/copy-migration.js --check`; `node tools/guide-capture.js --validate`; `python3 tools/patterns.py --check`; `bash tools/build-assets.sh`); `cd docs/site && npm run index && npm run coverage && npm run agents -- --check`; and the end-to-end specs the tasks named (`15-convert 16-privacy 22-portfolio-reviews 33-site-events 34-event-sign-ups 35-review-events-on-events 36-series-and-site-calendar 40-copy-migration 46-event-plans`) with the smoke specs, or a note that Docker can't run them here and CI runs them. Confirm `dev/voice-baseline.json` holds no key from the groups `Fairs & events`, `Event pages`, `Review event`, `Survey`.
