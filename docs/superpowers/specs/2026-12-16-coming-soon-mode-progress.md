# Coming Soon mode: progress

Brief: docs/superpowers/specs/2026-12-16-coming-soon-mode-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: The page gate, the setting and the coming-soon page

- Date: 2026-12-16
- Pull request: pending
- Status: IN PROGRESS

### Shipped

- The "Coming soon" setting in the Accounts settings (off by default) and the helpers that decide who is let in.
- The coming-soon page (drawn by the plugin, no scripts, the brief's words).
- The page gate: everyone not let in gets the coming-soon page, except the open pages and one-person links whose token checks out.
- Sign-in lands on the requested page or the home page while the mode is on; accounts not let in land on their account page.

### Rulings

- Ruling: Rulings 1–11 in docs/superpowers/plans/2026-12-16-coming-soon-mode-phase-1-page-gate.md stand.

### Parked or left over

- none yet

### For the next phase

- (written when the phase finishes)

### Resume

- Branch: claude/coming-soon-phase-1
- Plan: docs/superpowers/plans/2026-12-16-coming-soon-mode-phase-1-page-gate.md
- Base: 1da554c3eca4c76839497434cab9edca520c8915
- Pull request: none
- Task 1: complete (d6093f3..464677e, review clean)
- Task 2: complete (875abc3..875abc3, review clean)
- Task 3: complete (d286b76..9f3dbfe, review clean)
- Task 4: complete (0d5e3af..0d5e3af, review clean)
- Task 5: complete (214cdd6..e18e4f1, review clean)
- Checked at e18e4f1: `npx playwright test --config tests/e2e/playwright.config.js 56-coming-soon --trace off` — 9 passed
- Next: Task 6
