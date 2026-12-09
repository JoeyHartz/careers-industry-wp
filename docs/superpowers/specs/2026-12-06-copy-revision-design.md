# Copy revision

Status: building
Progress log: docs/superpowers/specs/2026-12-06-copy-revision-progress.md

## Goal

Put the approved wording on every page, guide and message a visitor of the Careers & Industry site reads, so the site speaks to students, employers, community partners, alumni and the other audiences the way `docs/voice.md` says. Carry the new wording into pages that already hold saved text, keeping Joey's own edits. Phase 1 (the groundwork) merged as pull request #64; this brief carries phases 2 to 6 on dev-skills.

## Decisions already made

Joey's decisions. A plan or a builder never reopens these; a conflict with the code is a question for Joey.

1. **The wording is fixed by the copy deck.** `docs/superpowers/specs/2026-12-06-copy-revision.md` lists every field that changes, with its exact Proposed text. Apply it word for word. Where the deck and `docs/voice.md` disagree, the deck wins, and the session records it as a Ruling.
2. **The voice guide governs everything else.** Fields the deck doesn't list keep their wording, except for the site-wide rules in Global constraint 3. Where a phase has to write wording the deck doesn't give, it calls the Skill tool with `voice` (Write) and follows `docs/voice.md`.
3. **Headings have no italic accent.** The hero's swash underline stays; only the italic goes.
4. **The Pathways "Considering Illinois design?" block links to `https://art.illinois.edu/`** by default, in an editable field, until Joey gives the admissions address.
5. **"Give a talk" and "Host a visit" open the Contact form on the "Other" topic.**
6. **The Alumni page's new section order applies to new pages only.** An existing Alumni page keeps its order for Joey to drag in the editor.
7. **Community partners:** hosting an intern is the highlighted first tile, and "Start a conversation" is the main button. No wording promises that an unpaid internship is allowed.
8. **The copy migration changes only untouched text.** Saved text equal to the old default moves to the new one; anything Joey edited stays. It runs once, and only after Phase 6 marks its map final (`CI_COPY_FINAL`).
9. **Each phase releases as a patch.** ship bumps `VERSION` by the config's size rules on every merged phase (wording is a patch). The site isn't public yet, and the migration waits for Phase 6, so pages in between show new defaults page by page.
10. **A chained run, before the Relationships program resumes.** Joey starts Phase 2 by hand; Phase 2, its retro, and each later phase and retro then start themselves. No Relationships session runs until this program reports done.
11. **The facts in the deck's "Decisions and facts to confirm" list stay as the deck words them.** The proposed wording already avoids each unconfirmed fact; a session never adds a date, price or claim the deck doesn't have.

## Builder's calls

1. How each phase plan splits its tasks, starting from that phase's tasks in the earlier plan, `docs/superpowers/plans/2026-12-06-copy-revision.md`, checked against the code as built.
2. Which end-to-end specs each task runs, from the config's feature map and a search for the old strings.
3. How a check pins a task's expected defaults (one `ci_copy_expect_<page>` list per task in `dev/checks.php` is the earlier plan's shape).

## Anti-goals

1. No change to account screens, emails or WordPress admin text. They follow `docs/voice.md` from here on, but their revision is a later program.
2. No renamed wording key (`Group|Label`): a saved edit is keyed by it.
3. No dates, prices, counts or claims the deck doesn't give, such as the next review night's date from the calendar.
4. No Relationships work, and no Relationships session while this run is going.

## How to work

This program is a chained run (Decision 10). Each phase is one session and one pull request, started by the session before it. In order:

1. **Plan.** Call the Skill tool with `plan` for the phase. The plan names this brief as its Spec and the copy deck as the wording it applies, copies Global constraints word for word, takes the earlier plan's tasks for the phase as a starting point, and reads the progress log's "For the next phase" first.
2. **Build.** Call the Skill tool with `build` with the plan. Subagents make the changes; the session coordinates, reviews and verifies. Each implementer gets its task, the Global constraints and the deck rows for its page only, never the whole deck. Nobody reads `careers-industry/inc/site-text.json` or `careers-industry/assets/js/site.js` whole: query keys with `node -e` or `grep -n` and read the lines around them.
3. **Finish.** Write the progress log entry; build calls ship, which bumps the version, opens the pull request, watches the checks and merges; end with build's status line, alone on the last line.

Sizing: one task is one page or one guide. Each task starts with a failing check, applies the deck's wording, updates every copy of a changed string (Global constraint 6) and the docs for what it changed.

If a session runs long: past about 70% of the context before the final review, finish the task in progress, write the progress log entry, and build hands the branch to ship, which opens the pull request as a draft, so the next session can resume.

## Domain words

None new. `CONTEXT.md` has the site's words; the copy migration and the voice baseline are described in `docs/developing.md`.

| Word | Meaning | Changes to existing entries |
| --- | --- | --- |
| none | | |

## Phases

In order; each builds on the ones before.

1. **Foundation.** The voice check with a shrinking baseline (`dev/voice.php`, `dev/voice-baseline.json`), headings without the italic accent, the one-time copy migration (`inc/copy-migration.php`, `tools/copy-migration.js`, `npm run copy-map`), and the voice guide on the Learn site. Merged as #64.
   - Done when: merged (#64).
2. **Student pages and guides.** The deck's "Home and Quick find", "Student pages" and "Resume and portfolio guides" sections: home, Quick find, Jobs & Internships (with its job feed messages), Internships for Credit, Portfolio, Resume, Career Advising, Pathways (with the new "Considering Illinois design?" fields, Decision 4), the resume guide and the portfolio guide. Also drops the italic in `CI_STEP_DEFAULT['h']` in `careers-industry/inc/sections.php`. Guide rewrites keep every `{token}` and every `[pdf: …]`, `[web: …]`, `[degrees: …]` and `[exhibitions: …]` block. When Resume guide steps are renamed or reordered, check the committed `steps` pairing in `tools/copy-migration.js` (`STEP_MATCH`).
   - Done when: `dev/checks.php` passes with this phase's expected defaults, the baseline has no key from these pages, and the end-to-end specs for these pages pass in CI.
3. **Events.** The deck's "Events" section: Fairs & Events, the Event Type pages (Decision 5), portfolio review events and surveys. An Event's status stays "Cancelled".
   - Done when: `dev/checks.php` passes with this phase's expected defaults, the baseline has no key from these pages, and specs 16, 22, 33 to 36 and 46 pass in CI.
4. **Illinois Design Expo.** The deck's "Illinois Design Expo" section: the public sections, the countdown labels, the account and registration messages, and `patterns/page-expo.php` through `tools/patterns.py`. Also drops the two `<em>` headings in `careers-industry/inc/expo-pages.php`.
   - Done when: `dev/checks.php` passes with this phase's expected defaults, the baseline has no key from the Expo, `python3 tools/patterns.py --check` passes, and specs 16 and 24 to 31 pass in CI.
5. **Partners, contact and messages.** The deck's "Partner pages" and "Site messages and page not found" sections: Partner with us, Employers, Community (Decision 7), Alumni (Decision 6), Contact, site messages and the page-not-found screen.
   - Done when: `dev/checks.php` passes with this phase's expected defaults, the baseline has no key from these pages, and the specs for these pages pass in CI.
6. **Migration and final checks.** Set `CI_COPY_FINAL`, build the final map with `npm run copy-map`, and prove on a full set of pages built from the old defaults that no old string of 20 or more characters survives while hand-edited text stays; report how many pairs the migration skipped because the new text only adds to the old. Empty `dev/voice-baseline.json`. Sweep the docs and READMEs for any quote of old wording, and set the "Copy migration" heading in `docs/developing.md` to the version this phase ships. The pull request lists what Joey does after updating the site: drag the Alumni sections if he wants the new order, replace the admissions link if it's wrong, and check the deck's "Decisions and facts to confirm".
   - Done when: `node tools/copy-migration.js --check` passes on a final map, `dev/voice-baseline.json` is empty, `40-copy-migration` passes, and the whole end-to-end suite passes in CI.

## Global constraints

Every phase plan copies this section word for word into its Global Constraints, and every task review checks against it.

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
