# tests/e2e/specs/21-motion.spec.js

The end-to-end tests of motion on pages built from blocks. Block styles bring back the site's moving parts, from the rising headline to the stacking cards and counting figures, on pages converted before and after 1.32.0, and people who turn motion off still see everything.

The site's sections move: the home page's headline rises line by line, a year-by-year path follows the scroll, cards stack as they pass, a timeline draws itself, figures count up and a list of names scrolls sideways. On a page built from blocks, the same motion comes from block styles: choices like "Stack on scroll" that staff pick for a block in the block editor. This file holds five end-to-end tests of that motion. They check each moving part on converted copies of the home, partners and credit pages, that a page converted before the styles existed gets its motion back, that the styles are offered in the editor, and that people who ask their device for less motion still see everything.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/21-motionspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/21-motion.spec.mdx`)

Documented: 5. With facts: 5.

## `conv`

- Id: `tests/e2e/specs/21-motion.spec.js#conv`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/21-motionspec/#fn-conv` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/21-motion.spec.mdx`)

Asks the test site for one of the site's pages converted to blocks, and hands back only the blocks.

- Runs when:
  - test `tests/e2e/specs/21-motion.spec.js`: every test, once for each converted copy it makes
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/convert/<view>`: hands back only the answer's content

## `admin`

- Id: `tests/e2e/specs/21-motion.spec.js#admin`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/21-motionspec/#fn-admin` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/21-motion.spec.mdx`)

Signs the page in as the test Administrator, opens the dashboard, and keeps the header that lets requests change things through WordPress's REST API in `h`.

- Runs when:
  - test `tests/e2e/specs/21-motion.spec.js`: at the start of every test in the file
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `h`: the file's shared `X-WP-Nonce` header, read by `makePage` and `drop`
- Sends:
  - http `GET /wp-admin/`

## `makePage`

- Id: `tests/e2e/specs/21-motion.spec.js#makePage`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/21-motionspec/#fn-makePage` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/21-motion.spec.mdx`)

Publishes a page with the content given, and hands back what WordPress answers about it.

- Runs when:
  - test `tests/e2e/specs/21-motion.spec.js`: every test, once for each page it needs
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `h`: set by `admin`
- Writes:
  - post `page`: a published test page titled "Motion <time>", deleted at the end of the test
- Sends:
  - http `POST /wp-json/wp/v2/pages`: the answer isn't checked

Known quirks:

- **comment-mismatch, open** (`spec21-reduced-motion-at-once-waits`, found batch 8b (Checking & shipping: the end-to-end test specs)): With reduced motion the comment says figures show their values "at once", but toHaveText waits up to the 10-second expect timeout, so a count-up still running would pass.

  Evidence: tests/e2e/specs/21-motion.spec.js:154 comment "figures show their values at once"; line 158 `await expect(...big-number).first()).toHaveText('30+')` with no timeout; tests/e2e/playwright.config.js:11 `expect: { timeout: 10000 }`. Test 3 (line 100) gives the animated count-up only 5000 ms, so the reduced-motion check is looser than the animated one.

## `drop`

- Id: `tests/e2e/specs/21-motion.spec.js#drop`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/21-motionspec/#fn-drop` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/21-motion.spec.mdx`)

Deletes a test page for good.

- Runs when:
  - test `tests/e2e/specs/21-motion.spec.js`: the `finally` of every test, once for each page it made
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `h`: set by `admin`
- Writes:
  - post `page`: deleted for good, skipping the Trash
- Sends:
  - http `DELETE /wp-json/wp/v2/pages/<id>?force=true`

## `scrollTo`

- Id: `tests/e2e/specs/21-motion.spec.js#scrollTo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/21-motionspec/#fn-scrollTo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/21-motion.spec.mdx`)

Scrolls a tab down with the mouse wheel, a little at a time, until an element is near the top of the window, as a person would.

- Runs when:
  - test `tests/e2e/specs/21-motion.spec.js`: the first three tests, before each check of something that moves on scroll
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the element's position and the window's scrollY`
- Sends:
  - event `mouse wheel`: 150 pixels at a time, 25 ms apart, then a 700 ms wait
