# Site tour: progress

Brief: docs/superpowers/specs/2026-12-18-site-tour-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: The Site tour, for students

- Date: 2026-12-19
- Pull request: #119
- Status: DONE

### Shipped

- An Approved student opening Overview for the first time sees a card offering the Site tour, with Start the tour and Not now (once per role; existing students too).
- The tour walks the student's stops across the account tabs, Jobs & Internships, Fairs & Events, Career Advising, Resume and Pathways, each target outlined, with Back, Next, Finish (landing on Next steps) and Exit tour; Escape exits.
- Following a link of their own pauses the tour to a Resume tour button for the rest of that browser tab's session; a missing target shows the stop's words without a highlight.
- On a phone the panel is a bottom sheet at most 40% of the screen, with its target above it.
- Take the tour starts it again from Overview, the header's account menu and the phone navigation.
- Not now hides the offer for good, with a toast saying where to find the tour.
- Staff can reword every part of it on Site Content › Site messages, group "Site tour".
- Faculty, partners, alumni, Administrators, anyone acting as someone and accounts not yet Approved get nothing of the tour.
- The `cic_site_tour` setting, the route `POST ci/v1/me/site-tour` and five PostHog events (site_tour_offered, _declined, _started, _finished, _exited); Erasure and Account Deletion clear the setting.
- Decision 15 ("Select the Pathways and Industries…") and Decision 16 (the unreached faculty branch of overviewTab() removed).
- New spec 62-site-tour (19 tests) and a Site tour test in 07-accessibility (light and dark, keyboard, reduced motion, 200% zoom).

### Rulings

- The plan's Rulings 1–11 (docs/superpowers/plans/2026-12-19-site-tour-phase-1-the-site-tour-for-students.md) stand. Added during the build:
- Ruling: tour.js serializes its POSTs to me/site-tour (each waits for the one before), and a page that starts or resumes a tour sets CI.tour.offer = false before account.js draws, so no `offered` POST races a `started` — the route's read-modify-write has no lock (Task 1 review) — cost if wrong: a started tour can be reset to offered and the card returns
- Ruling: full-width targets get an inset outline (`is-inset`) so every visible side shows — the brief fixes the targets, and an outline seen on one side only reads as colour alone — cost if wrong: CSS only
- Ruling: when session storage is refused, the tour runs on the current page and shows nothing on the next (no state to pause); the plan's "pauses on the next" is reworded — nothing can be remembered without storage — cost if wrong: such a visitor restarts from Take the tour
- Ruling: Coming Soon strips CI.tour for students the gate doesn't let in, and tour.js isn't enqueued then either — they see only the Coming Soon page — cost if wrong: none
- Ruling: renderTab() puts focus back on the same `[data-ci-tour]` button after it redraws Overview — the late job list (loadJobs()) replaced the button that Finish, Not now and Exit focus — cost if wrong: none
- Ruling: tests/e2e/mu-plugins/ci-e2e.php's ci-person reads and writes `tour` (the setting) for tests — no e2e route returned user meta — cost if wrong: none (test site only)
- Ruling: focus after Exit away from Overview goes to #view — the header's Take the tour sits in a closed menu; #view is the nearest neighbour — cost if wrong: one focus target
- Ruling: the desktop panel (beside its target) may partly cover page content above the target; only the bottom sheet and Resume tour get scroll padding (WCAG 2.4.11) — the panel is opened by the person and never sits on the target — cost if wrong: a keyboard user may need to scroll
- Ruling: the tour's saved place carries the account id, so the next person to sign in in the same browser tab doesn't inherit it; every tour POST goes with keepalive and a page change waits up to 1.5 s for queued steps (whole-branch review) — cost if wrong: on a very slow network a quick Next can still lose `started`
- Ruling: 50-analytics holds its fixture students' tour declined while it runs, so a background `offered` can't land in its exact event counts — the offer is sent when Overview draws, after a test may have cleared the queue — cost if wrong: none (test only)

### Parked or left over

- decline() writes its own toast instead of account.js's toast() (the Design section says reused); a second account toast within 3.2 s is hidden early. account.js's toast is private; phase 2 or later.
- Stop 1's panel scrolls away from the sticky account tabs when the person scrolls the page.
- Unproven: the --focus outline (#c84500) on a --navy (#13294b) target is about 2.98:1 by hand; no student target is navy as far as checked. Phase 2's targets (community, alumni, expo) should be checked.
- 62-site-tour's signInAs is hand-rolled without formLogin's fill-retry (07's copy has it).
- Code notes for the owner: `tour-front-comment-says-enqueue-asks` (open: a comment on ci_tour_front() says the enqueue asks; only ci_front_data() does); `site-tour-no-storage-ends-on-next-page` (intended); `account-overview-tab-faculty-admin-branches-unused` narrowed to the Administrator branches.
- Not run: a screen reader check that "Stop {n} of {total}" is announced.

### For the next phase

- Add roles in `CIC_SITE_TOUR_ROLES` and `cic_site_tour_stops()` (careers-industry-core/inc/accounts/site-tour.php, pure and checked in dev/checks.php) and their stops in tour.js's stop table (ids → view, tab, target, `T('Site tour|<Role> › <n> › …')`). The stop limit 1–7 is written in analytics.php's validator and the route's `$in( $stops, 7 )`: change both together, or share a constant.
- The offer card and link come from `window.CI_TOUR.offerCard()` / `.link()`; overview2() needs the same calls and `id="ac-next"` on its Next steps section (sec()'s 5th argument).
- Decision 13 (role change) is already handled by `cic_site_tour_apply()`/`cic_site_tour_offer_due()`: a setting for another role is replaced and the offer is due again. Test it with `cic_convert_to_alumni()` (ci-person `as: 'alumni'`).
- Full-width targets get the inset outline automatically (`is-inset`).
- Specs that count PostHog events exactly must keep a background `site_tour_offered` out (see 50-analytics's TOURED/DECLINED setup); ci-person accepts `tour` to set or clear the setting.
- `14-site-parts` fails when run twice on the same site (its own "Moved heading" edit); restart the site between full local runs.

## Phase 2: Tours for faculty, partners and alumni

- Date: 2026-12-19
- Pull request: pending
- Status: IN PROGRESS

### Shipped

- (in progress)

### Rulings

- The plan's Rulings 1–9 (docs/superpowers/plans/2026-12-19-site-tour-phase-2-tours-for-faculty-partners-and-alumni.md) stand. Added during the build:
- Ruling: the Expo stop reads `'published' === status && ! cic_expo_is_over( $e )` instead of the plan's `end_ts` comparison — docs/review-standards.md says whether an Expo is over is read through cic_expo_is_over(); same result today — cost if wrong: none

### Parked or left over

- (in progress)

### For the next phase

- This is the last phase.

### Resume

- Branch: claude/site-tour-phase-2
- Plan: docs/superpowers/plans/2026-12-19-site-tour-phase-2-tours-for-faculty-partners-and-alumni.md
- Base: aa50598b0d3ae048ca4e62d31b70e4ff5d976eea
- Pull request: none
- Task 1: complete (8978b99..771861d, review clean)
- Task 2: complete (28522ec..28522ec, review clean)
- Task 3: complete (e90eb8c..f4c07e9, review clean)
- Task 4: complete (98c9e90..3406810, review clean)
- Task 5: complete (2f779a3..9cf200a, review clean)
- Checked at 28522ec: `php dev/checks.php` — All 4452 checks passed; `npx playwright test … 62-site-tour` — 24 passed
- Next: Task 6
