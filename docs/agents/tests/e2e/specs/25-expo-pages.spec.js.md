# tests/e2e/specs/25-expo-pages.spec.js

The end-to-end tests of the Expo's four features on a page built from blocks. The date and countdown, the Sponsorship Packages, the Table Registration form and the Exhibitors each change with who is looking, and with whether the Expo is over.

The Expo's page is built from blocks, and four of them are the Expo's live features: the date and countdown, the Sponsorship Packages, the Table Registration panel and the list of Exhibitors. Each one shows something different to each kind of visitor. This file holds the end-to-end tests of those features in a real browser: signed out, as a partner who registers, withdraws and registers again, as a confirmed Exhibitor, as a student, as accounts waiting for approval, and once the Expo is over. The rules behind them, through the REST API and the staff screens, are tested in `24-expo-registrations.spec.js`.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pagesspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pages.spec.mdx`)

Documented: 5. With facts: 5.

## `api`

- Id: `tests/e2e/specs/25-expo-pages.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pagesspec/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pages.spec.mdx`)

Sends one request to the plugin's REST API as the tab's signed-in person, and hands back its status code and its body.

- Runs when:
  - test `tests/e2e/specs/25-expo-pages.spec.js`: `test.beforeAll`, and the tests about a package no longer offered, waiting for approval, and an Expo that is over
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: from `page.request`, with `X-WP-Nonce`

## `thumb`

- Id: `tests/e2e/specs/25-expo-pages.spec.js#thumb`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pagesspec/#fn-thumb` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pages.spec.mdx`)

Reads which image is Beta Co's logo right now, as the id of its image entry.

- Runs when:
  - test `tests/e2e/specs/25-expo-pages.spec.js`: the test "a partner registers a table through the form and sees it pending", three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-thumb?org=Beta%20Co&att=0`

## `active`

- Id: `tests/e2e/specs/25-expo-pages.spec.js#active`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pagesspec/#fn-active` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pages.spec.mdx`)

Turns the "Table" Sponsorship Package on or off, as staff do with its Active box.

- Runs when:
  - test `tests/e2e/specs/25-expo-pages.spec.js`: the test "a confirmed registration whose package is no longer offered still saves…": off, then on in `finally`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`: `PK.table`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-pkg-active?id=<PK.table>&on=<0|1>`

## `pend`

- Id: `tests/e2e/specs/25-expo-pages.spec.js#pend`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pagesspec/#fn-pend` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pages.spec.mdx`)

Puts a test account back to waiting for approval, or approves it again, and hands back its kind and status.

- Runs when:
  - test `tests/e2e/specs/25-expo-pages.spec.js`: the test "waiting for approval…", for `alum2` and `employer5`: on, then off in `finally`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/pending-account?login=<login>&on=<0|1>`

## `end`

- Id: `tests/e2e/specs/25-expo-pages.spec.js#end`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pagesspec/#fn-end` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/25-expo-pages.spec.mdx`)

Ends the test Expo now, as its day passing would, or puts its day back.

- Runs when:
  - test `tests/e2e/specs/25-expo-pages.spec.js`: the test "once the Expo is over…": on, then off in `finally`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`: `PK.id`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-end?id=<PK.id>&on=<0|1>`

Known quirks:

- **question, open** (`spec25-contexts-left-open-on-failure`, found batch 8b (Checking & shipping: the end-to-end test specs)): 25-expo-pages opens browser contexts with `browser.newContext()` and closes each only after every step before its `close()` passes, so a failing check leaves the context open for the rest of the worker's life.

  Contexts are opened in `test.beforeAll` (one), and in the tests "signed out…" (one), "waiting for approval…" (two) and "once the Expo is over…" (three inside its `try`, plus one after its `finally`). 24-expo-registrations keeps every context in a `contexts` list closed by `test.afterAll` for exactly this reason (its comment: "a context left open lives as long as the worker").

  Evidence: tests/e2e/specs/25-expo-pages.spec.js:29,35,43,69,191,200,203,210,222,240,243,252,255,261,265-268; tests/e2e/specs/24-expo-registrations.spec.js:12-21
