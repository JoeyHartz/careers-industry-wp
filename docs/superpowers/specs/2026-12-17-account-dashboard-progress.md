# The Administrator's account dashboard catches up with Home: progress

Brief: docs/superpowers/specs/2026-12-17-account-dashboard-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: Home's lists on the account page's Overview

- Date: 2026-12-17
- Pull request: pending
- Status: IN PROGRESS

### Shipped

- WordPress Home's Needs attention, Coming up and My tasks are built by data functions (`cic_home_attention_cards()`, `cic_home_coming_rows()`, `cic_home_task_rows()` in `careers-industry-core/inc/admin-menu.php`); Home draws the same HTML as before (checked at 454bed8: `51-home` and `07-admin-look`, 12 passed, from the Task 1 report, not re-checked).
- `GET ci/v1/me/admin` sends `attention`, `coming` and `tasks` (`null` without Manage relationships) (checked at 8c23df5: live fetch as the admin).

### Rulings

- Ruling: `tasks` is sent as `null` (not left out) without Manage relationships — the JS tests one value, and nothing about anyone's tasks is sent — cost if wrong: none.
- Ruling: the route sends Home's formatted `day` and `time` strings — the brief wants the same rows as Home — cost if wrong: times read "7:00 am" (Home's style), not AP "7 a.m."; changing both is a later decision.
- Ruling: the `dev/checks.php` check that To review opens Needs review now reads `cic_home_attention_cards()` — the same assertion on the function that builds the link — cost if wrong: none.
- Ruling: the Needs attention heading is screen-reader only (Builder's call 2) — the tiles' labels say what each is — cost if wrong: a one-line change.
- Ruling: phase 1 keeps `inquiries.month` — phase 2 replaces it (Decision 11) — cost if wrong: none.
- Ruling: Task 2 built in the controller's session, reviewed with Task 1 by one fresh reviewer — three route keys cost less than a dispatch — cost if wrong: none.

### Parked or left over

- none yet

### For the next phase

- (written when the phase is DONE)

### Resume

- Branch: claude/affectionate-darwin-whfndl
- Plan: docs/superpowers/plans/2026-12-17-account-dashboard-phase-1-homes-lists-on-overview.md
- Base: 4e6416240683007091c76d193e5c6de775b86a14
- Pull request: none
- Task 1: complete (4e64162..454bed8, review pending)
- Task 2: complete (454bed8..8c23df5, review pending)
- Checked at 8c23df5: `php dev/checks.php` — All 4391 checks passed; `vendor/bin/phpcs -q` — exit 0
- Next: Task 3
