# tests/e2e/specs/29-expo-day.spec.js

The second part of 29-expo-day.spec.js. The Program, My Expo, Program Pitch and Panel invitations features on one test page, for a signed-out visitor, a student signing up, a partner pitching, people who may not pitch, an invitee by link and signed in, and a Representative's link.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/features-on-a-page/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/features-on-a-page.mdx`)

Documented: 19. With facts: 19.

## `sec`

- Id: `tests/e2e/specs/29-expo-day.spec.js#sec`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/features-on-a-page/#fn-sec` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/features-on-a-page.mdx`)

Finds one of the Expo's features on a page by its name.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: almost every test of the second and third parts, and through `card`, `dayRows` and `myLink`
- Called by:
  - `tests/e2e/specs/29-expo-day.spec.js#card`
  - `tests/e2e/specs/29-expo-day.spec.js#dayRows`
  - `tests/e2e/specs/29-expo-day.spec.js#myLink`
- Reads:
  - dom `[data-ci-sec="expo.<id>"]`

Known quirks:

- **comment-mismatch, open** (`spec29-panel-sig-comment-says-s`, found batch 8b (Checking & shipping: the end-to-end test specs)): A comment in the Panel invitation test says 'panel, do and s are gone from the address'; the value is `sig`, not `s`.

  Minor: the check itself (`search` is empty) is right.

  Evidence: tests/e2e/specs/29-expo-day.spec.js:600; careers-industry/assets/js/sections/expo-live.js:800-807 (`dropPanelFromUrl` deletes `panel`, `do` and `sig`).

## `card`

- Id: `tests/e2e/specs/29-expo-day.spec.js#card`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/features-on-a-page/#fn-card` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/features-on-a-page.mdx`)

Finds a Program Item's card in the Program feature by its title.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: the second part's signed-out, student and Panelist-link tests, and the third part's two page tests
- Calls:
  - `tests/e2e/specs/29-expo-day.spec.js#sec`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-ci-sec="expo.program"] .expo-item`: cards whose text holds the title

## `dayRows`

- Id: `tests/e2e/specs/29-expo-day.spec.js#dayRows`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/features-on-a-page/#fn-dayRows` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/features-on-a-page.mdx`)

Finds the rows of the day in the My Expo feature.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: the tests that read the day on a page, in the second and third parts
- Calls:
  - `tests/e2e/specs/29-expo-day.spec.js#sec`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-ci-sec="expo.my"] .expo-day-e`

## `withMenu`

- Id: `tests/e2e/specs/29-expo-day.spec.js#withMenu`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/features-on-a-page/#fn-withMenu` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/features-on-a-page.mdx`)

Changes the test page, as it arrives in the browser, so that it has an Expo menu with an Overview and a My Expo link.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: "signed out: the Program without times…" and "a student signs up from the Program…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `routed`: the tabs already changed
  - global `pg`: `pg.link`, the test page
- Writes:
  - global `routed`
  - other `the test page's HTML, in the browser`: `"expoMenu":` swapped for a menu with Overview and My Expo
- Sends:
  - http `GET <the test page>`: the real request, passed on with `route.fetch()`
- Assumes:
  - The page's `expoMenu` value is `null` or a list with no `]` inside it.

## `myLink`

- Id: `tests/e2e/specs/29-expo-day.spec.js#myLink`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/features-on-a-page/#fn-myLink` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/features-on-a-page.mdx`)

Finds the Expo menu's My Expo link on a page.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: "signed out: the Program without times…" and "a student signs up from the Program…"
- Calls:
  - `tests/e2e/specs/29-expo-day.spec.js#sec`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-ci-sec="expo.menu"] a.chip`: the links whose text holds "My Expo"

## `at`

- Id: `tests/e2e/specs/29-expo-day.spec.js#at`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/features-on-a-page/#fn-at` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/features-on-a-page.mdx`)

Turns a time like "1:30 PM – 2:30 PM" into a pattern that also accepts a different kind of space before AM and PM.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: the tests that compare a time drawn on a page
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The expected time holds no character with a special meaning in a regular expression.

## `as`

- Id: `tests/e2e/specs/29-expo-day.spec.js#as`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-as` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Hands back a signed-in tab for one person, making it the first time and reusing it after that.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: most tests of the file, whenever a test acts as someone
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pages`: the tab already made for this person
- Writes:
  - global `pages`: a new signed-in tab, kept under the login; the file's `test.afterAll` closes them

## `api`

- Id: `tests/e2e/specs/29-expo-day.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Sends a request to one of the plugin's `ci/v1` routes as the tab's signed-in person, and hands back the status, the answer, its headers and its text.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: nearly every test of the first part, and later tests that check `expo/me`
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/29-expo-day.spec.js#my`
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: from `page.request`, with `X-WP-Nonce`

## `my`

- Id: `tests/e2e/specs/29-expo-day.spec.js#my`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-my` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Reads a person's My Expo: `GET expo/my`'s answer.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: most tests of the first part, after each change
- Calls:
  - `tests/e2e/specs/29-expo-day.spec.js#api`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/expo/my`: through `api`
- Assumes:
  - The person takes part, so the answer has `entries`.

## `entry`

- Id: `tests/e2e/specs/29-expo-day.spec.js#entry`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-entry` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Finds one entry of a My Expo answer by its title.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: with most calls of `my`, and on a Representative's day
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - No two entries of one day share a title.

## `flushQueue`

- Id: `tests/e2e/specs/29-expo-day.spec.js#flushQueue`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-flushQueue` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Runs the plugin's mail queue now, so the emails waiting in it are sent.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: `test.beforeAll`, and before waiting for each queued email
- Calls:
  - `tests/e2e/helpers.js#runCron`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/cic_acct_mailq`: through `runCron`: runs the mail queue's cron task now

## `item`

- Id: `tests/e2e/specs/29-expo-day.spec.js#item`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-item` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Makes a Published Program Item through the test site's `expo-item` route, and hands back its IDs.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: `test.beforeAll`, five times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-item?<fields>`: format, title, and when given capacity, start, end, space and presenter

## `uids`

- Id: `tests/e2e/specs/29-expo-day.spec.js#uids`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-uids` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Reads every UID line out of a calendar file.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: "My Expo downloads as one calendar file…", three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Each line of the calendar file ends in `\r\n`.

## `cap`

- Id: `tests/e2e/specs/29-expo-day.spec.js#cap`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-cap` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Changes Bookbinding's capacity through the test site's `expo-item-cap` route, as staff do on its form.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: "staff giving a Workshop more places…": `cap(2)`, `cap(0)`, `cap(1)`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `book`: Bookbinding's IDs, from the test around it
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-item-cap?id=<id>&capacity=<n>`

## `mk`

- Id: `tests/e2e/specs/29-expo-day.spec.js#mk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/my-expo/#fn-mk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/my-expo.mdx`)

Makes a one-place Workshop with a time and a Space, and hands back its IDs.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: "a free place goes to the next in line…", for Weaving and Knotting
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-item?format=workshop&capacity=1&<title, start, end, space>`

## `axe`

- Id: `tests/e2e/specs/29-expo-day.spec.js#axe`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/pages-menu-and-landing/#fn-axe` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/pages-menu-and-landing.mdx`)

Runs the axe-core accessibility checker over a page's main area, after scrolling through the page, and hands back the WCAG 2 level A and AA problems it finds, in words.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: the two "axe passes on the Program and My Expo pages" tests, once per page
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `AXE`: the axe-core library's text
  - dom `main`: what axe checks
- Writes:
  - dom `window scroll position`: scrolled through and back to the top
  - dom `a script tag holding axe-core`

## `menu`

- Id: `tests/e2e/specs/29-expo-day.spec.js#menu`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/pages-menu-and-landing/#fn-menu` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/pages-menu-and-landing.mdx`)

Reads, or changes, the Expo menu through the test site's `expo-menu` route.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: "an Expo menu made before them gains Program and My Expo once…", and its `finally` block
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-menu?<q>`: with a query: reset, remove or restore
  - http `GET /wp-json/ci-e2e/v1/expo-menu`: without one

## `f`

- Id: `tests/e2e/specs/29-expo-day.spec.js#f`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/pages-menu-and-landing/#fn-f` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/pages-menu-and-landing.mdx`)

Finds where a feature's block is in the converted landing page.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: "the landing conversion puts My Expo right after the status…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `c`: the converted content, from the test around it

## `asLanding`

- Id: `tests/e2e/specs/29-expo-day.spec.js#asLanding`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/29-expo-dayspec/pages-menu-and-landing/#fn-asLanding` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/29-expo-day.spec/pages-menu-and-landing.mdx`)

Changes the test page, as it arrives in the browser, so that the page believes it is the Expo's landing page.

- Runs when:
  - test `tests/e2e/specs/29-expo-day.spec.js`: "the landing conversion…", three times: signed out, `reviewer`, `faculty2`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pg`: `pg.link`, the test page
- Writes:
  - other `the test page's HTML, in the browser`: the `expo` address in `"routes":{…}` swapped for the test page's
- Sends:
  - http `GET <the test page>`: the real request, passed on with `route.fetch()`
