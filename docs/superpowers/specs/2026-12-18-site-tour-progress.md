# Site tour: progress

Brief: docs/superpowers/specs/2026-12-18-site-tour-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: The Site tour, for students

- Date: 2026-12-19
- Pull request: pending
- Status: IN PROGRESS

### Shipped

- (in progress)

### Rulings

- See the plan's Rulings (docs/superpowers/plans/2026-12-19-site-tour-phase-1-the-site-tour-for-students.md); added during the build:
- Ruling: tour.js serializes its POSTs to me/site-tour (each waits for the one before), and a page that starts or resumes a tour sets CI.tour.offer = false before account.js draws, so no `offered` POST races a `started` — the route's read-modify-write has no lock (Task 1 review) — cost if wrong: a started tour can be reset to offered and the card returns
- Ruling: full-width targets get an inset outline (`is-inset`) so every visible side shows — the brief fixes the targets, and an outline seen on one side only reads as colour alone — cost if wrong: CSS only
- Ruling: when session storage is refused, the tour runs on the current page and shows nothing on the next (no state to pause); the plan's "pauses on the next" is reworded — nothing can be remembered without storage — cost if wrong: such a visitor restarts from Take the tour
- Ruling: renderTab() puts focus back on the same `[data-ci-tour]` button after it redraws Overview — the late job list (loadJobs()) replaced the button that Finish, Not now and Exit focus — cost if wrong: none
- Ruling: Coming Soon strips CI.tour for students the gate doesn't let in, and tour.js isn't enqueued then either — they see only the Coming Soon page — cost if wrong: none

### Parked or left over

- (none yet)

### For the next phase

- (written when the phase finishes)

### Resume

- Branch: claude/site-tour-phase-1
- Plan: docs/superpowers/plans/2026-12-19-site-tour-phase-1-the-site-tour-for-students.md
- Base: 55b48cc92a87306399f6b55e32db77cb684aadee
- Pull request: none
- Task 1: complete (55b48cc..7d358e0, review clean)
- Checked at 7d358e0: `php dev/checks.php` — All 4430 checks passed
- Task 2: complete (8d1b47c..6e1a733, review clean after 1 fix round)
- Checked at 6e1a733: `npx playwright test --config tests/e2e/playwright.config.js 62-site-tour` — 8 passed
- Task 3: complete (ce18ee4..61fe2a4, review clean after 1 fix round)
- Checked at 61fe2a4: `php dev/checks.php` — All 4432 checks passed
- Task 3: fix round 2 (98a8939): focus kept on Take the tour when Overview redraws
- Task 4: complete (5eea284..8701cdd, review clean after 1 fix round)
- Next: Task 5
