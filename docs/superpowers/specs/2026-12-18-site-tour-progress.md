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
- Status: DONE

### Shipped

- An Approved faculty member, employer partner, community partner and alum each see the Site tour offer once on their Overview, with Take the tour beside Next steps, and walk only the stops they can use, written for their role (the brief's tables, word for word).
- Each stop that opens an account tab shows only when the person has that tab (cic_account_tabs()); an employer partner without job posting has no Post a job stop.
- The employer partner's Expo stop shows only while the current Expo is published, not over, still taking Table registrations, and its page is published.
- A student converted to an alum (cic_convert_to_alumni()) is offered the alumni tour once; existing accounts of every role are offered it on their next Overview.
- Convert pages keeps each section's data-sec on the group it writes (block attribute ciSec, drawn at render time), so converted Community and Alumni pages keep the tour's targets; one [data-sec] per section.
- Staff can reword every new stop on Site messages, group "Site tour" (keys Site tour|Faculty|Employer partner|Community partner|Alumni › n › …).
- Each signed-in page works the account tabs out once (cic_account_tabs_page()), and only employer partners pay for the Expo check.
- Tests: spec 62 walks each role's tour, the partner without job posting, the Expo stop on and off, and the role change; 15-convert checks data-sec after conversion, an editor save and Restore; 07-accessibility adds the partner card, axe on community and alumni stops, and outline contrast on every outlined stop (4.52:1 light, 7.67:1 dark; checked at 7fead29: 07-accessibility).

### Rulings

- The plan's Rulings 1–9 (docs/superpowers/plans/2026-12-19-site-tour-phase-2-tours-for-faculty-partners-and-alumni.md) stand. Added during the build:
- Ruling: the Expo stop reads `'published' === status && ! cic_expo_is_over( $e )` instead of the plan's `end_ts` comparison — docs/review-standards.md says whether an Expo is over is read through cic_expo_is_over(); same result today — cost if wrong: none
- Ruling: the employer partner's Expo stop also needs Table Registration open (cic_expo_close_ts( $e ) >= now) — Decision 10's "a stop shows only when the person can use it"; the stop's words say "register your organization's table here", which is false once registration closes — cost if wrong: employer partners don't see the Expo stop in the weeks between registration closing and the Expo day
- Ruling: a page remembers the account tabs once (cic_account_tabs_page( $uid ), a static memo used by the header and cic_site_tour_front()); REST answers keep calling cic_account_tabs() fresh — a page read them twice, while a REST call may change them mid-request — cost if wrong: none
- Ruling: ciSec is mirrored in careers-industry/assets/js/block-options.js, with a check that both lists match — the editor's client list should match the server's — cost if wrong: none (the server-registered attribute alone already survives an editor save, shown by a red run)
- Ruling: ci_conv_sec_attr() is not applied when the generator's output already holds the section's own live feature, so a converted page has one [data-sec] per section — two elements with one id would make the tour and anchors depend on order — cost if wrong: the feature, not the whole section, is outlined
- Ruling: spec 50 declines the tour for every fixture it signs in, each for its own role (employer2, reviewer as well as the students) — a background site_tour_offered would land in its exact counts (plan Ruling 8) — cost if wrong: none (test only)
- Ruling: ci-person (e2e) takes `as` faculty, employer and community, and `perms` (validated before any write; {} or null deletes cic_perm_over), and answers `perms` on GET — the specs need throwaway partners and permission edges — cost if wrong: none (test site only)

### Parked or left over

- The Expo stop's highlight isn't proven on the test site: the Expo page ci_create_pages() makes has no Table registration section, so the stop shows the fallback there (Decision 7).
- Pages converted before this release have no ciSec: their Community and Alumni stops show the fallback until staff Restore and convert again.
- 59-profile-photos:27 fails when it runs after 50-analytics on one site (50-analytics.spec.js:383 leaves student3's portfolio PDF); predates this branch; CI runs them on separate shards.
- A full local run on one site also failed 15-convert:176 (Contact page 97px off after conversion) and 56-coming-soon:163 (its setup waited for an email in a full mail log); both pass alone on a fresh site (checked at 7fead29).
- The header falls back to "Your account" alone if the theme runs with an older plugin that lacks cic_account_tabs_page(); they ship together.
- Not run: a screen reader check of the new stops; the Table-registration-closed case is locked by a dev/checks.php source check only (the e2e seed can't set reg_close).
- Phase 1's parked items stand (decline()'s own toast; stop 1's panel scrolling away from the sticky tabs; 62's hand-rolled signInAs).

### For the next phase

- This is the last phase of the Site tour program.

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
- Task 6: complete (334a3ab..334a3ab, docs check pass)
- Checked at 7fead29: `php dev/checks.php` — All 4471 checks passed; feature and smoke specs — 160 passed, 0 failed
- Next: ship
