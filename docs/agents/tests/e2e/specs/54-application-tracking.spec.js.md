# tests/e2e/specs/54-application-tracking.spec.js

The end-to-end tests of Jobs › Application tracking. Two students and an alum with trackers; By job with board labels, stage counts and each job's students; typed roles grouped; a job that closes; the search, program and stage filters; By student; never the notes; Administrators only; WCAG 2 AA in light and dark mode.

This file holds the end-to-end tests of Jobs › Application tracking, added on 15 December 2026 (phase 5a of the admin's new menus). The screen puts together what students put in the application tracker on their account page. Its first comment says so, and names the helper routes it uses. It has eight tests: six, and one accessibility test run twice, in light and dark mode.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/54-application-trackingspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/54-application-tracking.spec.mdx`)

Documented: 7. With facts: 7.

## `key`

- Id: `tests/e2e/specs/54-application-tracking.spec.js#key`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/54-application-trackingspec/#fn-key` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/54-application-tracking.spec.mdx`)

Builds a posting's saved key, the way the job board and `cic_sj_key` do.

- Runs when:
  - test `tests/e2e/specs/54-application-tracking.spec.js`
- Called by:
  - `tests/e2e/specs/54-application-tracking.spec.js#entry`
- Assumes:
  - Joins link, title, company and location with `|`, as `cic_sj_key` does for string fields.

## `entry`

- Id: `tests/e2e/specs/54-application-tracking.spec.js#entry`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/54-application-trackingspec/#fn-entry` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/54-application-tracking.spec.mdx`)

Makes a tracker entry for a board job, as "Track application" saves one.

- Runs when:
  - test `tests/e2e/specs/54-application-tracking.spec.js`
- Calls:
  - `tests/e2e/specs/54-application-tracking.spec.js#key`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `typed`

- Id: `tests/e2e/specs/54-application-tracking.spec.js#typed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/54-application-trackingspec/#fn-typed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/54-application-tracking.spec.mdx`)

Makes a tracker entry for a role typed in by hand: no saved key and no link.

- Runs when:
  - test `tests/e2e/specs/54-application-tracking.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `rows`

- Id: `tests/e2e/specs/54-application-tracking.spec.js#rows`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/54-application-trackingspec/#fn-rows` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/54-application-tracking.spec.mdx`)

Finds the rows of the screen's table.

- Runs when:
  - test `tests/e2e/specs/54-application-tracking.spec.js`
- Called by:
  - `tests/e2e/specs/54-application-tracking.spec.js#row`
- Reads:
  - dom `.cic-track-table tbody tr`

## `row`

- Id: `tests/e2e/specs/54-application-tracking.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/54-application-trackingspec/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/54-application-tracking.spec.mdx`)

Finds the table row whose first cell holds a title.

- Runs when:
  - test `tests/e2e/specs/54-application-tracking.spec.js`
- Calls:
  - `tests/e2e/specs/54-application-tracking.spec.js#rows`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `td:first-child`

## `sum`

- Id: `tests/e2e/specs/54-application-tracking.spec.js#sum`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/54-application-trackingspec/#fn-sum` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/54-application-tracking.spec.mdx`)

Reads the summary's items as plain text, one string each.

- Runs when:
  - test `tests/e2e/specs/54-application-tracking.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.cic-track-sum li`

## `go`

- Id: `tests/e2e/specs/54-application-tracking.spec.js#go`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/54-application-trackingspec/#fn-go` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/54-application-tracking.spec.mdx`)

Opens the screen, with anything added to its address, and waits for its tab.

- Runs when:
  - test `tests/e2e/specs/54-application-tracking.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.nav-tab-active`
