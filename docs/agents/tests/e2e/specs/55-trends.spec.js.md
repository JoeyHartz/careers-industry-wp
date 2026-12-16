# tests/e2e/specs/55-trends.spec.js

The end-to-end tests of Jobs › Trends. Skills, Timing and Pay from the job board feed's report files of 15 December 2026; the program and industry choice; a failed read that keeps the last good figures; Timing and Pay not published yet; Refresh feed now; a feed set as a direct link; Administrators only; WCAG 2 AA in light and dark mode.

This file holds the end-to-end tests of Jobs › Trends, added on 16 December 2026 (phase 5b of the admin's new menus). The screen shows Skills, Timing and Pay: the figures the job board feed's own public Trends pages show, worked out from three report files the feed repository publishes. On the test site those files are fixtures, copies of the feed's files of 15 December 2026, so the figures the tests expect are the ones the feed's pages showed that day. The file's first comment says so, and names the two helper routes it uses. It has thirteen tests: eleven, and one accessibility test run twice, in light and dark mode.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/55-trendsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/55-trends.spec.mdx`)

Documented: 5. With facts: 5.

## `FIX`

- Id: `tests/e2e/specs/55-trends.spec.js#FIX`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/55-trendsspec/#fn-FIX` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/55-trends.spec.mdx`)

Reads one of the Trends fixtures and turns it from JSON into data.

- Runs when:
  - test `tests/e2e/specs/55-trends.spec.js`: when the file loads, for `SKILLS` and `PAY`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `tests/e2e/fixtures/trends/<f>`

## `tiles`

- Id: `tests/e2e/specs/55-trends.spec.js#tiles`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/55-trendsspec/#fn-tiles` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/55-trends.spec.mdx`)

Reads the big numbers on the view's tiles, in order.

- Runs when:
  - test `tests/e2e/specs/55-trends.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.cic-trends-tiles li b`

## `bar`

- Id: `tests/e2e/specs/55-trends.spec.js#bar`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/55-trendsspec/#fn-bar` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/55-trends.spec.mdx`)

Finds the first bar's figures in one panel.

- Runs when:
  - test `tests/e2e/specs/55-trends.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.cic-trends-panel .cic-trends-bars dd`: the first `dd` of the `n`th panel

## `read`

- Id: `tests/e2e/specs/55-trends.spec.js#read`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/55-trendsspec/#fn-read` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/55-trends.spec.mdx`)

Asks the test site to read Trends now, with the GitHub stand-in's switch set, and hands back how the read went.

- Runs when:
  - test `tests/e2e/specs/55-trends.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/trends-read`: with `{ mode }`: the test site sets its GitHub stand-in's switch `ci_e2e_trends`, then runs `cic_trends_read( true )`
- Assumes:
  - The test site's helper plugin is loaded, so the route exists.

## `go`

- Id: `tests/e2e/specs/55-trends.spec.js#go`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/55-trendsspec/#fn-go` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/55-trends.spec.mdx`)

Opens the Trends screen, with anything added to its address, and waits for its tab.

- Runs when:
  - test `tests/e2e/specs/55-trends.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.nav-tab-active`
