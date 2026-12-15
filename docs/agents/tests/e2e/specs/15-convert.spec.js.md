# tests/e2e/specs/15-convert.spec.js

The end-to-end tests of Site Content › Convert pages. Every page converts to valid blocks, a preview saves nothing, a converted page looks like the original and its live parts work, its snapshot covers them, and Restore puts the original back.

The site's own pages start as sections that `site.js` draws in the browser. Site Content › Convert pages turns such a page into ordinary WordPress blocks, so staff can edit every word in the block editor. Each section's lively part, like a form or a feed, stays a section block marked as a feature. This file holds four end-to-end tests of that tool. They check that every page converts to valid blocks, that Preview saves nothing, that a converted page looks like the original and still works, and that Restore puts back exactly what was there.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Documented: 8. With facts: 8.

## `conv`

- Id: `tests/e2e/specs/15-convert.spec.js#conv`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/#fn-conv` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Asks the test site for one of the site's pages converted to blocks, without saving anything.

- Runs when:
  - test `tests/e2e/specs/15-convert.spec.js`: the test "every page converts to valid blocks, with its live parts as features", once per view
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/convert/<view>`

## `pageId`

- Id: `tests/e2e/specs/15-convert.spec.js#pageId`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/#fn-pageId` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Asks the test site for the id of one of the site's pages, by its view name.

- Runs when:
  - test `tests/e2e/specs/15-convert.spec.js`: the second, third and fourth tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/page/<view>`

## `serverMain`

- Id: `tests/e2e/specs/15-convert.spec.js#serverMain`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/#fn-serverMain` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Reads a page's `<main>` as the server sends it, without running any script, so a test can see what a visitor without JavaScript gets.

- Runs when:
  - test `tests/e2e/specs/15-convert.spec.js`: the test "a converted page looks like the original and its live parts work; Restore puts it back"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET <path>`: with `Cache-Control: no-cache`; no script runs

## `layout`

- Id: `tests/e2e/specs/15-convert.spec.js#layout`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/#fn-layout` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Measures a page as drawn in the browser: each visible section heading's first words and how far down the page it sits, and where the main area ends.

- Runs when:
  - test `tests/e2e/specs/15-convert.spec.js`: the second and fourth tests, before and after converting
- Calls:
  - `tests/e2e/specs/15-convert.spec.js#layout.top`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#view h2`: the visible ones: their text and position
  - dom `#view`: where its bottom edge sits

## `layout.top`

- Id: `tests/e2e/specs/15-convert.spec.js#layout.top`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/#fn-layout-top` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Gives how far an element sits from the very top of the page, in whole pixels, wherever the page is scrolled.

- Called by:
  - `tests/e2e/specs/15-convert.spec.js#layout`
- Reads:
  - global `scrollY`

## `axe`

- Id: `tests/e2e/specs/15-convert.spec.js#axe`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/#fn-axe` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Runs the axe accessibility checker on a page's main area for the WCAG 2 A and AA rules, and hands back one line for each problem found.

- Runs when:
  - test `tests/e2e/specs/15-convert.spec.js`: the test "converting every page…", light and dark
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `AXE`: the checker's code, read from `axe-core/axe.min.js` when the file loads
  - dom `main`
- Writes:
  - dom `<script>`: the checker added to the page

## `adminForm`

- Id: `tests/e2e/specs/15-convert.spec.js#adminForm`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/#fn-adminForm` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Opens Site Content › Convert pages, presses the first button with the label given, and waits for the success or error notice.

- Runs when:
  - test `tests/e2e/specs/15-convert.spec.js`: the second test's `finally` (Restore) and the fourth test (Convert all, Restore all)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.notice-success, .notice-error`
- Sends:
  - http `GET /wp-admin/admin.php?page=ci-convert`: then the button's form post to `admin-post.php` (action `ci_convert`)
- Assumes:
  - The first button holding the label is the one meant: "Restore" also matches "Restore all", which comes after the rows' buttons on the screen.

## `walk`

- Id: `tests/e2e/specs/15-convert.spec.js#walk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/15-convertspec/#fn-walk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/15-convert.spec.mdx`)

Visits one block and every block inside it, noting each that the editor finds invalid or doesn't know, with the start of its text.

- Runs when:
  - test `tests/e2e/specs/15-convert.spec.js`: inside `page.evaluate` in the first test, in the editor page
- Calls:
  - `tests/e2e/specs/15-convert.spec.js#walk`
- Called by:
  - `tests/e2e/specs/15-convert.spec.js#walk`
- Writes:
  - other `out`: a line for each invalid or unknown block
