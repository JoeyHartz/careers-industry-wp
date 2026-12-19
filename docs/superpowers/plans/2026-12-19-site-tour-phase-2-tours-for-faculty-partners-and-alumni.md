# Site tour phase 2: Tours for faculty, partners and alumni

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** An Approved faculty member, employer partner, community partner and alum each see the Site tour offer once on their Overview and walk only the stops they can use, written for their role; they can start it again from Overview, the account menu and the phone navigation, as students can. A student converted to an alum is offered the alumni tour once. Convert pages keeps each section's `data-sec`, so converted pages keep the tour's targets.

**Architecture:**
- `careers-industry-core/inc/accounts/site-tour.php`: `CIC_SITE_TOUR_ROLES` gains the four roles; `cic_site_tour_stops()` decides every role's stops from the person's account tab ids (`cic_account_tabs()`) and whether the Expo is open (`cic_site_tour_expo_open()`, new); `cic_site_tour_front()` passes both. Decision 13 is already handled by `cic_site_tour_apply()` / `cic_site_tour_offer_due()` (a setting for another role is replaced and the offer is due again).
- `careers-industry/assets/js/tour.js`: four more rows in `STOPS` (`faculty`, `employer`, `community`, `alumni`), with their `T('Site tour|<Role> › <n> › …')` defaults; nothing else in the runner changes.
- `careers-industry/assets/js/account.js` `overview2()`: the offer card first, Take the tour after Next steps' count, `id="ac-next"` on Next steps — the same calls `overviewTab()` makes for students.
- `careers-industry/inc/block-styles.php` and `careers-industry/inc/convert.php`: a `ciSec` block attribute (the `CI_BLOCK_OPTIONS` pattern) set by `ci_conv_page()` on the outer group each section generator writes, drawn as `data-sec` by the existing `render_block` filter.
- Tests: `dev/checks.php` (pure stops, the attribute helper), `62-site-tour` (each role's walk, the permission edges, the role change), `15-convert` (the attribute), `07-accessibility` (the partner card, the new targets' outline contrast). The e2e `ci-person` route learns to make throwaway faculty and partners and to set permission overrides.

**Tech stack:** PHP 8.0–8.3 / WordPress 6.6+, plain JavaScript and CSS (no library), Playwright end-to-end with axe-core, `dev/checks.php`.

**Test seams:** `dev/checks.php` calling `cic_site_tour_role_for()`, `cic_site_tour_stops()` and `ci_conv_sec_attr()` directly (via `lift()`); `window.CI.tour` on a page; the rendered pages in `62-site-tour`, `15-convert` and `07-accessibility`; the e2e `ci-person` route; PostHog batches through `phEvents()`.

**Safe because:** the runner, route, events, setting and menu links are role-agnostic already (they read `CI.tour` / `cic_site_tour_role()`; checked: `grep -n "student" careers-industry/assets/js/tour.js careers-industry/inc/setup.php careers-industry/inc/chrome.php` finds only the `student:` stop table), so adding roles turns them on for four more kinds without new code paths; `ciSec` is an attribute only, drawn as one HTML attribute on a group that had none, and every reader of `[data-sec]` on the front end is a lookup by a section id (site.js:1130 anchors, tour.js targets; checked: `grep -rn "data-sec" careers-industry/assets/js/*.js careers-industry/assets/css/*.css` — guide.css and guides.js read `.rd-sec[data-sec]`, the guide's own sections, not page sections). Callers searched up to: `cic_site_tour_stops()` is called by `cic_site_tour_front()` and `dev/checks.php` only (checked: `grep -rn "cic_site_tour_stops" careers-industry careers-industry-core dev tests`); the stored `cic_site_tour` shape doesn't change.

**Spec:** docs/superpowers/specs/2026-12-18-site-tour-design.md, phase 2, and Global constraints. Progress log: docs/superpowers/specs/2026-12-18-site-tour-progress.md (phase 1's "For the next phase" read; its Rulings stand).

## Global Constraints

Copied word for word from the brief:

1. Every new or changed string a visitor reads follows `docs/voice.md`, and the wording in this brief is used as written; staff may later change it on Site messages.
2. WCAG 2.2 AA: the panel is a labelled, non-modal dialog; focus moves to its heading on each stop and back to the Take the tour or Start the tour control when it ends; "Stop {n} of {total}" is announced; the highlight is an outline, not colour alone; Escape exits; motion follows `prefers-reduced-motion`; it works by keyboard alone and at 200% zoom.
3. Nothing about the tour is loaded or shown for signed-out visitors or Administrators, and nothing about a page changes until a tour is running.
4. The route that records the tour is signed-in only, nonce-checked and Approved accounts only, and stores only `cic_site_tour`; PostHog gets only Decision 11's keys.
5. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").
6. No new front-end dependency.

This phase's own constraints:

- **Names fixed by this plan.**
  - `const CIC_SITE_TOUR_ROLES = [ 'student', 'faculty', 'employer', 'community', 'alumni' ];`
  - `cic_site_tour_stops( string $role, array $can ): array` keeps its name; `$can` becomes `[ 'tabs' => string[] (the ids of cic_account_tabs( $uid ), column 0, '' for Overview), 'expo' => bool ]`. Missing keys read as `[]` and `false`.
  - `cic_site_tour_expo_open(): bool` (site-tour.php, not pure): `function_exists( 'cic_expo_current' ) && function_exists( 'cic_expo_page' )`, the current Expo (`cic_expo_current()`) is not null, its `status` is `'published'` and its `end_ts` is at or after `time()`, and `cic_expo_page()` is not null (the Expo page is published).
  - Stop ids (tour.js `STOPS[role]` keys and `cic_site_tour_stops()` values):
    - `faculty`: `account`, `proposals`, `students`, `invite`, `events`, `advising`, `resume`
    - `employer`: `account`, `org`, `post`, `students`, `proposals`, `expo`, `meetings`
    - `community`: `account`, `org`, `community`, `proposals`, `students`, `meetings`
    - `alumni`: `account`, `profile`, `alumni`, `jobs`, `invite`, `events`, `meetings`
  - Key roles (the `<Role>` in `Site tour|<Role> › <n> › Heading|Text`): `Faculty`, `Employer partner`, `Community partner`, `Alumni` (`Student` stays). `<n>` is the row in the brief's table, stable when a stop is left out.
  - Block attribute `ciSec` (`string`, default `''`) in `CI_BLOCK_OPTIONS` (`careers-industry/inc/block-styles.php:131`); pure helper `ci_conv_sec_attr( string $html, string $sec ): string` in `careers-industry/inc/convert.php`.
  - e2e: `ci-person` `as` accepts `faculty`, `employer` and `community` (throwaway accounts made Approved for that kind) and a new body key `perms` (an object of feature => bool written to the `cic_perm_over` user meta as given; `null` removes it). Test data prefix stays `ci-tmp-`.
- **Data shapes.**
  - `cic_site_tour_stops()` returns, in table order, these ids, each kept only when its condition holds (`$t` = `$can['tabs']`); any other role returns `[]`:
    - `student`: as phase 1, with `apps` kept when `'apps'` is in `$t` (the Applications tab is there exactly when the student can track, cic_account_tabs() rest.php:32-33).
    - `faculty`: `account`; `proposals` if `'proposals'` in `$t`; `students` if `'students'` in `$t`; `invite` if `'invite'` in `$t`; `events`, `advising`, `resume`.
    - `employer`: `account`; `org` if `'org'` in `$t`; `post` if `'jobs'` in `$t`; `students` if `'students'`; `proposals` if `'proposals'`; `expo` if `$can['expo']`; `meetings` if `'advising'` in `$t`.
    - `community`: `account`; `org` if `'org'`; `community`; `proposals` if `'proposals'`; `students` if `'students'`; `meetings` if `'advising'`.
    - `alumni`: `account`; `profile` if `'profile'`; `alumni`; `jobs`; `invite` if `'invite'`; `events`; `meetings` if `'advising'`.
  - (The brief's "always" tab stops — alumni Profile, partners' and alumni's Meetings & inquiries — are tied to their tab too, so a stop never points at a tab the person doesn't have; today those tabs are always there for those kinds, checked: rest.php:53-55 and :80-81.)
  - `cic_site_tour_front()`: `'stops' => cic_site_tour_stops( $role, [ 'tabs' => array_map( fn( $t ) => (string) $t[0], cic_account_tabs( $uid ) ), 'expo' => cic_site_tour_expo_open() ] )`; everything else unchanged.
  - `ci_conv_sec_attr( $html, $sec )`: when `$sec` matches `/^[a-z0-9-]+\.[a-z0-9-]+$/` and `$html` (after leading whitespace) starts with `<!-- wp:group`, returns `$html` with `"ciSec":"<sec>"` merged into that first block comment's JSON (adding `{…}` when the comment has none), the rest byte for byte; otherwise `$html` unchanged. `ci_conv_page()` calls it on each generator's `$html` with the section id `$s`.
  - Front end: the `render_block` filter in block-styles.php sets `data-sec="<ciSec>"` on the first tag of a `core/group` whose `ciSec` is a string matching the same pattern; nothing for any other block or value.
- **Wording.** Copy the brief's Faculty, Employer partners, Community partners and Alumni tables word for word, curly apostrophes included (`partner’s`, `organization’s`, `you’ve`). Heading / text per id:
  - Faculty: 1 `account` `Your account` / `Your event sign-ups and the events you send us are here. Use these tabs to move between them. Next steps, below, shows what to do first.`; 2 `proposals` `Submit events` / `Send us an upcoming event or an idea for one, such as a visiting designer for your studio. We review each one and email you.`; 3 `students` `Student profiles` / `See the profiles students chose to share, to find students for a studio, a critique or a partner’s project. You agree to the student information terms the first time.`; 4 `invite` `Invite people` / `Invite someone you work with to make an account, such as a partner or an alum. We email them a link.`; 5 `events` `Fairs and events` / `Workshops, guest speakers, portfolio reviews and field trips. Sign up yourself, or send your students here.`; 6 `advising` `Career advising for your students` / `Students book one-on-ones with Joey Hartz here. Send them when they ask about resumes, internships or offers.`; 7 `resume` `Resume and portfolio guides` / `Guides students can work through on their own, with examples for each program. Link them from your course pages.`
  - Employer partner: 1 `account` `Your account` / `Your organization, your job posts and what you’ve sent us are here. Use these tabs to move between them. Next steps, below, shows what to do first.`; 2 `org` `Your organization` / `Your organization’s details, Members and what it has sent us. Every Member shares its job posts and proposals.`; 3 `post` `Post a job` / `Post an internship or entry-level role. We review each post before it goes on the Jobs & Internships page.`; 4 `students` `Student profiles` / `See the profiles and resumes students chose to share with partners. You agree to the student information terms the first time.`; 5 `proposals` `Propose a project or event` / `Propose a sponsored studio project or an event for students. We reply by email.`; 6 `expo` `Illinois Design Expo` / `Meet Illinois design students in Chicago. Choose a Sponsorship Package and register your organization’s table here.`; 7 `meetings` `Meetings and inquiries` / `Book a meeting with Industry Relations, or send us a question. Your meetings and inquiries show here.`
  - Community partner: 1 `account` `Your account` / `Your organization and what you’ve sent us are here. Use these tabs to move between them. Next steps, below, shows what to do first.`; 2 `org` `Your organization` / `Your organization’s details, Members and what it has sent us. Every Member shares its proposals.`; 3 `community` `Ways to work together` / `Host a design student as an intern, or have a class work on a local need.`; 4 `proposals` `Suggest a project or event` / `Tell us about a project or event you have in mind. We reply by email.`; 5 `students` `Student profiles` / `See the profiles students chose to share with partners. You agree to the student information terms the first time.`; 6 `meetings` `Meetings and inquiries` / `Book a meeting with Industry Relations, or send us a question. Your meetings and inquiries show here.`
  - Alumni: 1 `account` `Your account` / `Your profile, saved jobs and events are here. Use these tabs to move between them. Next steps, below, shows what to do first.`; 2 `profile` `Your profile` / `Tell us where you are now. You can choose to show your profile on the Alumni page.`; 3 `alumni` `Ways to help` / `Review portfolios, speak to a class or mentor a student. Each one starts here.`; 4 `jobs` `Jobs and internships` / `Internships and entry-level roles, updated every weekday morning. Hiring? You can ask to be an Employer Partner from your Overview.`; 5 `invite` `Invite a fellow alum` / `Invite an alum you know to make an account. We email them a link.`; 6 `events` `Fairs and events` / `Talks, exhibitions and portfolio reviews you can come back for. Sign up here.`; 7 `meetings` `Meetings and inquiries` / `Book a meeting with Industry Relations, or send us an update. Your meetings and inquiries show here.`
  - The offer card, link, panel and toast wording is phase 1's, unchanged.
- **The rules.**
  - Stop pages and targets (tour.js rows; view = a `CI.routes` key and `#view`'s `data-view`; an account tab stop targets `#ac-body`):
    - account tabs: `account` → view `account`, tab `overview`, target `.ac-tabs`; `proposals` → tab `proposals`; `students` → tab `students`; `invite` → tab `invite`; `org` → tab `org`; `post` → tab `jobs`; `profile` → tab `profile`; `meetings` → tab `advising`.
    - pages: `events` → `events`, `[data-sec="events.season"]`; `advising` → `advising`, `[data-sec="advising.times"]`; `resume` → `resume`, `[data-sec="resume.guide"]`; `jobs` → `jobs`, `[data-sec="jobs.board"]`; `community` → `community`, `[data-sec="community.ways"]`; `alumni` → `alumni`, `[data-sec="alumni.help"]`; `expo` → `expo`, `[data-sec="expo.register"]`. The implementer confirms each view name with `ci_current_view()` / `CI.routes` on the test site.
  - A target that isn't drawn (the Expo's Table registration section is empty while registration is closed; a page converted before this phase) shows the fallback, as Decision 7 says.
  - `overview2()`: `(tour ? tour.offerCard() : '')` first, before `.ac-stats`; Next steps' intro becomes `done + ' of ' + steps.length + ' done.' + (tour ? ' ' + tour.link() : '')`; `sec(…, false, 'ac-next')`. `tour` is `window.CI_TOUR` when it exists (only loaded for an account with a tour), else `null`. Nothing else in `overview2()` changes, and its Next steps list stays byte for byte.

## Rulings (to go in the progress log)

1. Ruling: every stop that points at an account tab shows only when that tab is in `cic_account_tabs()` — including the brief's "always" Profile and Meetings & inquiries stops — and the stop conditions read the tab ids rather than repeating `cic_can()` calls — Decision 10 says "the same permissions as their account tabs", and a stop must never open a tab the account page won't draw — cost if wrong: none today (those tabs are always there for those kinds).
2. Ruling: `cic_site_tour_stops()`'s `$can` becomes `[ 'tabs', 'expo' ]` (was `[ 'track' ]`); phase 1's checks that pass `[ 'track' => true ]` are rewritten to `[ 'tabs' => [ 'apps' ] ]` with the same expected stops, and the phase-1-only checks ("the students alone in phase 1", "Faculty is not, in phase 1", "any other role has none" for faculty) are replaced by their phase 2 statements — the feature changes; no expectation is loosened — cost if wrong: none.
3. Ruling: "a current Expo whose page is public" is `cic_site_tour_expo_open()`: the Expo `cic_expo_current()` picks is published (not past, not cancelled, not ended) and `cic_expo_page()` finds the Expo page published — the brief's words, made exact from the existing helpers — cost if wrong: the Expo stop shows or hides for a few hours around an Expo's end.
4. Ruling: employer stop 3's id is `post` (it opens the account's Jobs tab), so `jobs` keeps meaning the Jobs & Internships page in every role — cost if wrong: a name.
5. Ruling: key roles are `Faculty`, `Employer partner`, `Community partner`, `Alumni` — CONTEXT.md's Site tour entry says "employer partners, community partners", and staff read these labels on Site messages — cost if wrong: renaming keys before anyone edits them.
6. Ruling: Convert pages stores the section id as a registered block attribute (`ciSec`) and draws `data-sec` at render time, like `ciShowTo`, rather than writing `data-sec` into the saved HTML — an attribute in the saved markup that no block attribute describes makes the editor report the block as invalid, and a registered attribute survives editing — cost if wrong: a converted page edited in an editor that drops unknown attributes loses its target, and the stop shows the fallback.
7. Ruling: only a generator whose output starts with a group block gets `ciSec`; other outputs are left as they are — a section written as several top-level blocks has no one element to mark — cost if wrong: that section's stop shows the fallback after conversion (none of the tour's targets is such a section; Task 4's check proves it for `community.ways`, `alumni.help`, `jobs.board`, `events.season`, `advising.times`, `resume.guide`, `pathways.programs` and `expo.register`, or names the ones that aren't converted at all).
8. Ruling: fixture accounts (faculty2, reviewer, employer2–5, alum2) now get the offer card on Overview like any account; a spec that breaks only because the card is drawn or a background `site_tour_offered` lands in an exact count sets that spec's fixtures' tour (ci-person `tour`, as 50-analytics does) — never by changing what it asserts — phase 1's Ruling for 50-analytics — cost if wrong: one more setup line per spec.
9. Ruling: VERSION is not changed by the tasks; ship's release commit does it — phase 1's Ruling 11 — cost if wrong: none.

## Review Focus

1. **Permissions per stop:** a partner with job posting turned off (`perms: { job: false }`) has no `post` stop and its count reads `Stop n of 6`; a faculty member with no invite roles has no `invite` stop; Expo stop present only while `cic_site_tour_expo_open()`. Tests in Task 1 (pure stops for every role and combination) and Task 3 (e2e: the employer without job posting, the Expo stop with a seeded published Expo and without one).
2. **Role change:** a student who finished or declined the student tour, then converted with `cic_convert_to_alumni()` (ci-person `as: 'alumni'`), sees the alumni offer once — reload keeps it until chosen, Not now ends it, a second reload shows no card — and exactly one `site_tour_offered` for the alumni role. Tests in Task 3.
3. **The account tab stops land on the right tab:** each tab stop opens `/account/#<tab>` and highlights `#ac-body` with that tab's content drawn (faculty `proposals` reads Submit events; employer `post` opens `#jobs`; `meetings` opens `#advising`), and the tour's own tab change never pauses it. Tests in Task 2.
4. **Converted pages:** after Convert pages on Community and Alumni, the front end has exactly one `[data-sec="community.ways"]` / `[data-sec="alumni.help"]`, on the converted group, the editor reports no invalid blocks, and Restore removes it with the rest. Tests in Task 4.
5. **Others' specs:** the offer card now draws on faculty, partner and alumni fixtures' Overview; every spec listed in Task 3 passes, with any fix per Ruling 8. Tests in Task 3.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/accounts/site-tour.php | Modify | four roles, their stops, the Expo condition |
| dev/checks.php | Modify | pure stops per role; `ci_conv_sec_attr()`; the `ciSec` filter source check |
| careers-industry/assets/js/tour.js | Modify | the four stop tables |
| careers-industry/assets/js/account.js | Modify | card, link and `#ac-next` on `overview2()` |
| careers-industry/inc/site-text.json | Regenerate | `node tools/site-text.js` |
| careers-industry/inc/block-styles.php | Modify | `ciSec` attribute, drawn as `data-sec` |
| careers-industry/inc/convert.php | Modify | `ci_conv_sec_attr()`, called in `ci_conv_page()` |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | ci-person `as` faculty/employer/community, `perms` |
| tests/e2e/specs/62-site-tour.spec.js | Modify | each role's walk, permission edges, role change |
| tests/e2e/specs/15-convert.spec.js | Modify | the converted groups keep `data-sec` |
| tests/e2e/specs/07-accessibility.spec.js | Modify | the partner card and the new targets' outline |
| other specs, only per Ruling 8 | Modify | fixture tour set where a count is exact |
| docs/developing/site-tour.md, CONTEXT.md if needed, the Learn site | Modify | close-out |

## Parallel groups

None: tasks run in order (they share one test site, and Tasks 2 and 3 share spec 62).

---

### Task 1: Every role's stops, decided in PHP

**Model:** strongest, because it is the permission rule for every role.

**Files:**
- Modify: careers-industry-core/inc/accounts/site-tour.php
- Test: dev/checks.php

**Interfaces:**
- Consumes: `cic_account_tabs( $uid ): array` of `[ id, label ]` (rest.php:13); `cic_expo_current(): ?array` (expo/expos.php:83) with `status`, `end_ts`; `cic_expo_page(): ?WP_Post` (expo/notify.php:427).
- Produces: `CIC_SITE_TOUR_ROLES`, `cic_site_tour_stops( string $role, array $can )` with the new `$can`, `cic_site_tour_expo_open(): bool`, `cic_site_tour_front()` passing them — exactly as under "Names" and "Data shapes".

- [ ] **Step 1: Failing check.** In dev/checks.php's site tour block (around :499-516), per Ruling 2:
  - The roles check reads `CIC_SITE_TOUR_ROLES` is `[ 'student', 'faculty', 'employer', 'community', 'alumni' ]`.
  - `cic_site_tour_role_for()` gives the kind for each of the five when Approved, and `''` for each when pending, when `$is_admin`, and when `$acting`; `''` for `'admin'` and `'pending'`.
  - Stops: student with `[ 'tabs' => [ '', 'profile', 'saved', 'apps', 'advising' ] ]` gives the seven; without `'apps'` the six. Faculty with tabs `[ '', 'students', 'proposals', 'events', 'invite', 'profile' ]` gives `[ 'account','proposals','students','invite','events','advising','resume' ]`; with `[ '' ]` gives `[ 'account','events','advising','resume' ]`. Employer with every tab and `'expo' => true` gives the seven in order; with `'jobs'` missing, no `post` (6); with `'expo' => false`, no `expo`. Community with every tab gives the six; alumni with every tab gives the seven; alumni with `[ '', 'advising' ]` gives `[ 'account','alumni','jobs','events','meetings' ]`. `cic_site_tour_stops( 'admin', … )`, `( '', … )` and `( 'faculty', [] )` (no keys) don't error; the last gives `[ 'account','events','advising','resume' ]`. Every result has at most 7 ids.
  - Source checks: `cic_site_tour_front()` builds `tabs` from `cic_account_tabs(` and `expo` from `cic_site_tour_expo_open(`; `cic_site_tour_expo_open()` reads `cic_expo_current(`, `'published'`, `end_ts` and `cic_expo_page(`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail (roles and stops are phase 1's).
- [ ] **Step 3: Implement.** Per "Data shapes"; write the table as one array per role of `[ id, condition ]` so each condition is in one place. Update the file's doc comments (the constant's "Phase 1 is students…" comment, `cic_site_tour_stops()`'s). `cic_account_tabs()` is in the same plugin and always loaded with accounts (checked: careers-industry-core.php accounts list).
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l careers-industry-core/inc/accounts/site-tour.php`, `vendor/bin/phpcs careers-industry-core/inc/accounts/site-tour.php`. Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(accounts): Site tour stops for faculty, partners and alumni`.

### Task 2: The four tours on the page, and the offer on overview2()

**Model:** strongest, because the copy is fixed word for word.

**Files:**
- Modify: careers-industry/assets/js/tour.js, careers-industry/assets/js/account.js, careers-industry/inc/site-text.json (regenerated), tests/e2e/mu-plugins/ci-e2e.php, tests/e2e/specs/62-site-tour.spec.js
- Test: tests/e2e/specs/62-site-tour.spec.js

**Interfaces:**
- Consumes: Task 1's stop ids in `CI.tour.stops`; `window.CI_TOUR.offerCard()` / `.link()` (tour.js); `sec( h2, intro, inner, priv, id )` (account.js:356); `overview2()` (account.js:1143).
- Produces: `STOPS.faculty|employer|community|alumni` rows; the card, link and `#ac-next` on `overview2()`; ci-person `as: 'faculty'|'employer'|'community'` and `perms`.

- [ ] **Step 1: Failing check.** In 62-site-tour (new `test.describe('the tours for faculty, partners and alumni')`, serial, each test a new throwaway from ci-person; `alumni` through `{ who: 'new', as: 'alumni' }`; partners and faculty through the new `as` values; sign-in with the spec's `signInAs()`):
  - For each of faculty, employer, community, alumni at 1280×900: Overview's first thing is `.ci-tour-offer` with phase 1's heading; `#ac-next`'s intro ends with a `[data-ci-tour="overview"]` Take the tour; `CI.tour.role` is the kind and `CI.tour.stops` the ids Task 1 gives for that account. Start the tour, then Next through every stop: each shows `Stop n of N`, the role's heading from "Wording", the address (`/account/#<tab>` for tab stops, the page's route otherwise), focus on `#ci-tour-h`, and `.ci-tour-on` on the target (or `.is-fallback` and no `.ci-tour-on` only for the `expo` stop when its section isn't drawn); Finish lands on `#overview` with `#ac-next` in view and focus on Overview's Take the tour. The panel never pauses during the walk.
  - Replace phase 1's "no tour for Faculty, …" test with the same test without Faculty (the Administrator, acting as a student, a student waiting for approval) — Faculty now have a tour; every other assertion stays.
  - ci-person: a body `{ who: 'new', as: 'employer' }` answers `{ id, login, password }` and the account signs in at `/wp-login.php` and reaches an Approved Overview; `perms: { job: false }` then `GET ?who=` shows the account no longer has the Jobs tab (via `CI.me` or the account page).
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 62-site-tour`. Expected: the new tests fail (no tour for those roles yet; ci-person refuses the new `as`).
- [ ] **Step 3: Implement.** tour.js: add the four rows to `STOPS` per "The rules" and "Wording", every `T()` call with literal strings (tools/site-text.js reads them); then `node tools/site-text.js`. account.js: `overview2()` per "The rules". ci-e2e.php: the new `as` cases make a throwaway account the way setup.sh makes faculty2 and employer2 (setup.sh:49-55: role `ci_faculty` / `ci_employer` / `ci_community`, `cic_onboarded`, `cic_status` approved, `cic_record_agreement()`), with `cic_email_ok` set and no `cic_ext`, as the `alumni` case does so `/wp-login.php` lets them in; an employer or community partner gets `cic_org_name` `E2E Org <login>` (as employer2's `Acme Labs`) if the Organization tab needs one — the implementer checks what the tab draws without it. `perms` writes `cic_perm_over` and calls `clean_user_cache()`; update the route's comment.
- [ ] **Step 4: Run** `62-site-tour`, `node --check` on tour.js and account.js, `node tools/site-text.js --check`, `bash tools/build-assets.sh`, `php dev/checks.php` (the voice check reads the new strings), `vendor/bin/phpcs tests/e2e/mu-plugins/ci-e2e.php` if PHPCS covers it. Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(theme): Site tours for faculty, partners and alumni`.

### Task 3: Permission edges, the role change, and others' specs

**Model:** strongest, because it proves Decisions 10 and 13 and judges other specs' fallout.

**Files:**
- Modify: tests/e2e/specs/62-site-tour.spec.js; other specs only per Ruling 8; code only if a test finds a bug
- Test: tests/e2e/specs/62-site-tour.spec.js

**Interfaces:**
- Consumes: Task 2's ci-person `as` and `perms`; the e2e `expo-seed` route (ci-e2e.php:1829) for a published upcoming Expo, and whatever clears it (read its comment); `phEvents()`, `phClear()`; the analytics key setup of spec 62's offer describe.
- Produces: tests only.

- [ ] **Step 1: Failing check** (these pass once Tasks 1-2 are right; write them first and run):
  - An employer with `perms: { job: false }`: `CI.tour.stops` has no `post`, the walk reads `Stop n of N` with N one less than a full employer's, and no stop opens `#jobs`.
  - The Expo stop: with no current published Expo, an employer's stops have no `expo`; after `expo-seed` makes a published upcoming one with its page published, they do, and the stop opens the Expo page (target highlighted when Table registration is drawn for that partner, else the fallback). Clean up the seeded Expo after.
  - The role change (in the analytics describe, so PostHog batches are read): a new student declines the student tour (Not now); ci-person `as: 'alumni'` converts them through `cic_convert_to_alumni()`; signed in again (the alumni case sets a new password), Overview shows the offer card, `CI.tour.role` is `alumni`; reload: still offered; Not now: gone; reload: no card; `phEvents()` holds exactly one `site_tour_offered` with `role: 'alumni'` (the base property) after the conversion, and the setting (`GET ci-person`) is `{ role: 'alumni', … declined > 0 }`.
  - A faculty member, partner and alum each send exactly one `site_tour_offered` across two Overview loads.
- [ ] **Step 2: Run** `62-site-tour`. Expected: pass; a failure is a bug in Tasks 1-2, fixed in their code.
- [ ] **Step 3: Others' specs.** Run `npx playwright test --config tests/e2e/playwright.config.js 04-accounts 05-permissions 16-privacy 22-portfolio-reviews 23-meetings 32-partner-orgs 41-relationships 47-people-known 50-analytics 59-profile-photos 60-account-overview 61-account-tabs` (restart the site first: `npm run e2e:stop && npm run e2e:start`). For each failure caused by the card or a background `site_tour_offered`, apply Ruling 8; any other failure is reported, not hidden.
- [ ] **Step 4: Run** the same specs and `62-site-tour` again. Expected: pass.
- [ ] **Step 5: Docs.** none.
- [ ] **Step 6: Commit** `test(accounts): Site tour permissions per stop and the alumni offer after conversion`.

### Task 4: Convert pages keeps each section's data-sec (Decision 19)

**Model:** mid-tier, because it follows the `ciShowTo` pattern in block-styles.php.

**Files:**
- Modify: careers-industry/inc/block-styles.php, careers-industry/inc/convert.php, dev/checks.php, tests/e2e/specs/15-convert.spec.js
- Test: dev/checks.php, tests/e2e/specs/15-convert.spec.js

**Interfaces:**
- Consumes: `CI_BLOCK_OPTIONS` and the `register_block_type_args` / `render_block` filters (block-styles.php:131-197); `ci_conv_page()` (convert.php:213), its `$s` and `$html`.
- Produces: `ciSec`, `ci_conv_sec_attr()`.

- [ ] **Step 1: Failing check.** dev/checks.php: `lift()` `ci_conv_sec_attr()`; `ci_conv_sec_attr( "<!-- wp:group {\"align\":\"wide\"} -->\n<div class=\"wp-block-group alignwide\">x</div>\n<!-- /wp:group -->", 'community.ways' )` gives the same with `{"align":"wide","ciSec":"community.ways"}`; a group comment with no JSON gains `{"ciSec":"community.ways"}`; `ci_conv_sec_attr( '<!-- wp:paragraph -->…', 'a.b' )` and `( $group, 'Bad id"' )` return the input unchanged; only the first comment changes when groups nest. Source checks: `ciSec` is in `CI_BLOCK_OPTIONS`; the `render_block` filter sets `data-sec` only for `core/group`. 15-convert: after "every page converts" converts the Community and Alumni pages, each front end has exactly one `[data-sec="community.ways"]` / `[data-sec="alumni.help"]` and it is a `.wp-block-group` (not a `ci/section` mount); the existing valid-blocks check still holds; after Restore, the section is drawn by the theme again with its `data-sec`. Also list which tour targets (`jobs.board`, `events.season`, `advising.times`, `resume.guide`, `pathways.programs`, `expo.register`) survive conversion, asserting each is present after converting its page (as a group, or kept as a live section).
- [ ] **Step 2: Run** `php dev/checks.php` and `npx playwright test --config tests/e2e/playwright.config.js 15-convert`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** Per "Data shapes" and Rulings 6-7. In `ci_conv_page()`, call `ci_conv_sec_attr( $html, $s )` only when the generator returned a non-empty string. Add `ciSec` to the `render_block` filter's early return list so groups without it are untouched. Merge into the comment's JSON with `json_decode` / `wp_json_encode` over the matched `{…}` (block comments keep slashes and Unicode as `serialize_block_attributes()` writes them; use it if it gives the same output).
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l` and `vendor/bin/phpcs` on both PHP files, `15-convert`, `12-blocks`, `20-patterns`. Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(theme): converted pages keep each section's data-sec`.

### Task 5: Accessibility of the new tours

**Model:** mid-tier, because it follows phase 1's Site tour test in 07.

**Files:**
- Modify: tests/e2e/specs/07-accessibility.spec.js (tour.css only if a check fails)
- Test: the same

**Interfaces:**
- Consumes: phase 1's Site tour test in 07 (its axe options, light and dark); Task 2's ci-person `as`.
- Produces: one new `test()` in 07.

- [ ] **Step 1: Failing check.** Light and dark: axe (same `runOnly` as phase 1's test) on an employer partner's Overview with the offer card, and on the community partner's stop 3 (Community page) and the alum's stop 3 (Alumni page) with the panel. On each page stop of the four new tours (`community.ways`, `alumni.help`, `expo.register` when drawn, and the reused targets), the outline's contrast against the background just outside it (the target's nearest ancestor with an opaque background, or the target's own when `is-inset`) is at least 3:1 (WCAG 1.4.11; phase 1's open item about `--focus` on `--navy`).
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 07-accessibility`. Expected: passes if the targets are on light backgrounds; any failure is fixed in tour.css (for example the outline colour `var(--accent-on-navy)` on a navy target), never by narrowing the check.
- [ ] **Step 3: Implement.** Only the fixes the checks point to.
- [ ] **Step 4: Run** 07 and 62. Expected: pass.
- [ ] **Step 5: Docs.** none.
- [ ] **Step 6: Commit** `test(a11y): the Site tours for faculty, partners and alumni`.

### Task 6: Docs close-out and the full suite

Update `docs/developing/site-tour.md` (the five roles, the stop conditions from the tab ids and the Expo, `ci-person`'s new `as` and `perms`, the `ciSec` attribute) and `docs/developing.md` / Site building notes for `ciSec` if Convert pages has its own file; check CONTEXT.md's Site tour entry still holds (it already names all five roles). Then call the Skill tool with `living-docs` once, and again at most 3 times (the config's fix rounds), committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. The full end-to-end suite runs in CI as the required `e2e (passed)` check (verify, step 2); locally run `npm run e2e` only if Docker is available, restarting the site first.
