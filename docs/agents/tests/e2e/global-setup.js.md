# tests/e2e/global-setup.js

What Playwright runs once before the end-to-end specs. It checks that the test site is up, empties its debug log and rate limits, turns off the PostHog test switches, and signs every test person in once.

Before the first end-to-end test runs, four things must be true. The test site must be running, its PHP debug log must start empty, its limits on repeated tries must be cleared, and its PostHog test switches (unreachable, and the stand-in personal API key) must be off. This file makes them true. Then it signs each test person in once, so the specs don't each fill in the sign-in form.

Page: `/codebase/checking-and-shipping/tests/e2e/global-setup/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/global-setup.mdx`)

Documented: 1. With facts: 1.

## `module.exports`

- Id: `tests/e2e/global-setup.js#module.exports`
- Page: `/codebase/checking-and-shipping/tests/e2e/global-setup/#fn-module-exports` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/global-setup.mdx`)

Checks that the test site answers, empties its debug log, clears its rate limits, turns off the PostHog test switches and Coming Soon mode, then starts Chromium and signs every test person in once.

- Runs when:
  - test `Playwright's globalSetup`: named in `tests/e2e/playwright.config.js`; Playwright runs it once, before any spec
  - cli `npm run e2e`: and `bash tests/e2e/sites.sh test <shard>…`, which runs Playwright with the same config
- Calls:
  - `tests/e2e/helpers.js#saveLogins`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `site.base`: from `tests/e2e/site.js`: `E2E_URL`, or `http://localhost:` and `E2E_PORT` (8888)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/mail`: only to see that the test site answers
  - http `DELETE /wp-json/ci-e2e/v1/debug-log`: empties the PHP debug log
  - http `DELETE /wp-json/ci-e2e/v1/limits`: clears the site's rate-limit transients
  - http `POST /wp-json/ci-e2e/v1/posthog`: `{ down: false, personal: false }`: PostHog reachable and no stand-in personal API key, whatever a stopped run left
  - http `POST /wp-json/ci-e2e/v1/soon`: `{ on: 0 }`: Coming Soon mode off, whatever a stopped `56-coming-soon` run left
  - other `Error: The test site isn’t running at …`: thrown when the mail route can't be reached or answers with an error; Playwright then runs no spec
- Assumes:
  - The test site is up and its must-use plugin `ci-e2e.php` is active (`npm run e2e:start` or `sites.sh start`).
  - The answers to the two `DELETE` requests and the `POST`s to `/posthog` and `/soon` are not checked.
