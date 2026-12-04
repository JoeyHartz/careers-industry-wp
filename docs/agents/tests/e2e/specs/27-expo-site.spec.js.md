# tests/e2e/specs/27-expo-site.spec.js

The end-to-end tests of the Expo's pages in a browser. Group blocks shown only to the people their "Show to" names, the Expo status, sign-up, attending students, menu and Representative features, the converted landing page, the five Expo pages and the photo patterns, each checked for accessibility.

The Expo's pages change with who is looking. A student sees how to sign up, a partner sees how to register a table, and an Exhibitor sees their table and the students who are coming. This file holds the end-to-end tests of that, in a real browser, signed in as each kind of person. It has five parts:

Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Documented: 12. With facts: 12.

## `axe`

- Id: `tests/e2e/specs/27-expo-site.spec.js#axe`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-axe` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Scrolls through a page so everything has drawn, runs axe-core on its main area, and hands back a short line for each accessibility problem found.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the converted landing test, in light and dark, and the Expo pages' "axe passes in light" and "axe passes in dark"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `AXE`: axe-core's `axe.min.js`, read when the file loads
  - dom `main`: what axe-core checks
- Writes:
  - dom `window scroll position and a script tag`: scrolls through the page and back to the top, then adds axe-core

Known quirks:

- **question, open** (`spec27-photo-axe-copies-helper`, found batch 8b (Checking & shipping: the end-to-end test specs)): The photo patterns' two "axe passes" tests repeat the body of `axe` line for line instead of calling it, so a change to `axe` (its rules, its wait, its scroll) doesn't reach them.

  Evidence: tests/e2e/specs/27-expo-site.spec.js:29-35 (`axe`); :693-697 (the same scroll, 600 ms wait, `addScriptTag({ content: AXE })` and `axe.run('main', { runOnly: ['wcag2a', 'wcag2aa'] })` mapping, inline).

## `signedIn`

- Id: `tests/e2e/specs/27-expo-site.spec.js#signedIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-signedIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Opens a tab in a new browser context and signs a test person in there, and hands the tab back.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: most tests, once per person they act as, and the groups' `test.beforeAll`
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the context it opens.

Known quirks:

- **question, open** (`spec27-signedin-contexts-left-open`, found batch 8b (Checking & shipping: the end-to-end test specs)): This `signedIn` opens a browser context it never records, so a test that fails before its own `page.context().close()` leaves that context open for the rest of the worker's run. Spec 26 avoids this with `newContext`.

  Spec 26 (and 24) keep every context in `contexts` and close them all in `test.afterAll`, with the comment "a context left open lives as long as the worker". Here most tests close their context on their last line (for example the student, partner, Exhibitor and staff tests), and only three use `finally`. With `mode: 'serial'`, a failure skips the rest of the file, but the open contexts stay until the worker ends.

  Evidence: tests/e2e/specs/27-expo-site.spec.js:38-42 (`browser.newContext()` not recorded); :100, :112, :289, :303, :321, :331, :375 (close on the last line only); tests/e2e/specs/26-expo-attendees.spec.js:14-23 (`contexts`, `newContext`, `test.afterAll`).

## `api`

- Id: `tests/e2e/specs/27-expo-site.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Sends one request to the plugin's REST API as the tab's signed-in person, and hands back its status code and its body.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the tests that register, sign up or read `expo/me`, and the second group's `test.beforeAll`
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: from `page.request`, with `X-WP-Nonce`

## `shown`

- Id: `tests/e2e/specs/27-expo-site.spec.js#shown`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-shown` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Opens the "Show to" test page, waits until every group is decided, and hands back the "Show to" values of the groups the person sees, in page order.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: every test of the "Show to" part but the one that stops `site.js`
- Calls:
  - `tests/e2e/helpers.js#watchErrors`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PAGE`: `PAGE.link`
  - global `WHO`
  - dom `[data-ci-show]`: waits until each has `data-ci-show-on` or `data-ci-show-off`, then reads which "Group for …" texts are visible
- Sends:
  - http `GET <PAGE.link>`: the tab opens the "Show to" test page

Known quirks:

- **question, open** (`spec27-one-expo-me-call-not-from-attendees`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test 'a student sees "Everyone" and "Students"' says the "Expo Attendees" group is what asks GET /expo/me once, but the count of one would hold even if that group didn't need it.

  For an approved student, site.js's `needs` returns true for both `attendees` and `presenters` ("any approved account (not staff) can be named a presenter"). `ciShow` puts every waiting group in `later` and calls `expoMe()` once for all of them. So `calls.length === 1` proves that at least one group waits for the answer and that one request serves them all, not that the "Expo Attendees" group is the one that asks. The note sits on `shown` because the test's callback has no unit.

  Evidence: tests/e2e/specs/27-expo-site.spec.js:96-99 (comment and `expect(calls.length).toBe(1)`); careers-industry/assets/js/site.js:1361-1367 (`needs`: `attendees` for student/faculty/alumni, `presenters` returns true), 1368-1370 (`later`, one `expoMe()` call).

## `set`

- Id: `tests/e2e/specs/27-expo-site.spec.js#set`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-set` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Makes `alum2` an employer in Acme Labs, or takes that away, and checks what the site now says about them.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the test "an alum with employer status sees …": `approved`, then `off`, and `off` again in `finally`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-alum-employer?login=alum2&to=employer2&status=<status>`

## `sec`

- Id: `tests/e2e/specs/27-expo-site.spec.js#sec`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-sec` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Finds one Expo feature on a page by its short name, like `status` or `rep`.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: `open`, `around`, and the tests of the status, sign-up, attending students, menu and Representative features that open a page
- Called by:
  - `tests/e2e/specs/27-expo-site.spec.js#around`
  - `tests/e2e/specs/27-expo-site.spec.js#open`
- Reads:
  - dom `[data-ci-sec="expo.<id>"]`: only a locator; read when a check uses it

## `open`

- Id: `tests/e2e/specs/27-expo-site.spec.js#open`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-open` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Opens the second part's test page and waits until the status line has drawn.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: most tests of the status, sign-up, attending students, menu and Representative features
- Calls:
  - `tests/e2e/helpers.js#watchErrors`
  - `tests/e2e/specs/27-expo-site.spec.js#sec`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pg`: the group's test page, made in its `test.beforeAll`
  - dom `[data-ci-sec="expo.status"] .expo-line`: waits until it is visible
- Sends:
  - http `GET <pg.link><query>`: the tab opens the test page

## `f`

- Id: `tests/e2e/specs/27-expo-site.spec.js#f`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-f` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Writes the block comment that places one Expo feature on a page, so the test can look for it.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the test "converting the Expo page gives the landing order…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `convert`

- Id: `tests/e2e/specs/27-expo-site.spec.js#convert`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-convert` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Presses Convert or Restore on the Illinois Design Expo row of the Convert pages screen, as staff, and waits for the success notice.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the converted landing test: `Convert`, then `Restore` in `finally`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `admin`: the group's staff tab
  - dom `tr`: the row whose bold name is exactly "Illinois Design Expo"
- Sends:
  - http `GET /wp-admin/themes.php?page=ci-convert`: then the row's button sends its form; for `Restore` the confirm box is accepted

## `around`

- Id: `tests/e2e/specs/27-expo-site.spec.js#around`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-around` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Finds the page section that holds the attending students feature on the converted landing page.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the converted landing test, for `employer4` and `employer2`
- Calls:
  - `tests/e2e/specs/27-expo-site.spec.js#sec`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.wp-block-group.is-style-section`: the one holding the attending students feature; only a locator

## `sec~2`

- Id: `tests/e2e/specs/27-expo-site.spec.js#sec~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-sec~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Finds one Expo feature on a page by its short name, in the Expo pages part.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the test "exist under the Expo, published, with their heading, features and "Show to" groups"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-ci-sec="expo.<id>"]`: only a locator; read when a check uses it

## `my`

- Id: `tests/e2e/specs/27-expo-site.spec.js#my`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/27-expo-sitespec/#fn-my` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/27-expo-site.spec.mdx`)

Reads the My Expo page's state from the test site, or changes it first, and hands back the answer.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the test "a My Expo page made before them gains the Expo Survey and opt-out once…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-my-page`: with no `q`
  - http `POST /wp-json/ci-e2e/v1/expo-my-page?<q>`: `do=reset`, `do=remove&s=…`, `do=reset&keep=…` or `do=restore`
