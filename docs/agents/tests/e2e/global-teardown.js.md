# tests/e2e/global-teardown.js

What Playwright runs once after the end-to-end specs. It reads the test site's PHP debug log and fails the whole run if the theme, the plugin or the test helpers logged any notice, warning or error.

A page can look right while the PHP behind it complains: a notice about a missing value, a warning about a wrong kind of value. The test site writes those to its debug log instead of the page (`WP_DEBUG_LOG` on, `WP_DEBUG_DISPLAY` off, in `docker-compose.yml`). This file reads that log after every spec has run, and fails the run if any line came from this repository's code.

Page: `/codebase/checking-and-shipping/tests/e2e/global-teardown/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/global-teardown.mdx`)

Documented: 1. With facts: 1.

## `module.exports`

- Id: `tests/e2e/global-teardown.js#module.exports`
- Page: `/codebase/checking-and-shipping/tests/e2e/global-teardown/#fn-module-exports` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/global-teardown.mdx`)

Reads the test site's PHP debug log and fails the run, listing the lines, if any line mentions the theme, the plugin or the test helpers, or reports a fatal or parse error.

- Runs when:
  - test `Playwright's globalTeardown`: named in `tests/e2e/playwright.config.js`; Playwright runs it once, after the specs
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `wp-content/debug.log`: the test site's PHP debug log, through `GET /wp-json/ci-e2e/v1/debug-log`
  - other `site.base`: from `tests/e2e/site.js`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/debug-log`
  - other `Error: PHP problems from the theme or plugin during the tests`: thrown with every matching line, which fails the run
- Assumes:
  - A line belongs to the theme or plugin when it holds `careers-industry` or `ci-e2e` anywhere; any `PHP Fatal` or `PHP Parse` line counts wherever it comes from.
  - The route answers JSON with a `log` string; any other answer throws a different error, which also fails the run.

Known quirks:

- **question, open** (`e2e-teardown-log-filter-by-path`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The teardown counts a debug-log line as the theme's or plugin's only if the text contains `careers-industry` or `ci-e2e`. So a notice WordPress logs from its own files about this code (a `_doing_it_wrong` or a deprecation) passes unless its message happens to name those folders.

  The filter also catches every line from the test helpers themselves (`ci-e2e`) and any `PHP Fatal`/`PHP Parse` from anywhere, which neither the README nor the file's comment mentions. Whether WordPress-core notices caused by the plugin should fail the run is a question for the owner. The page describes the filter as it is.

  Evidence: tests/e2e/global-teardown.js:12 `log.split('\n').filter((l) => /careers-industry|ci-e2e|PHP (Fatal|Parse)/.test(l))`; the same pattern in tests/e2e/helpers.js:174 (`ourPhpErrors`). README.md:48 and global-teardown.js:1 say any PHP notice, warning or error from the theme or plugin fails the run.
