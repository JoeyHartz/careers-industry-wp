# tests/e2e/specs/12-blocks.spec.js

The end-to-end tests of pages built from WordPress blocks. The theme's patterns are valid, a page built from them is drawn in the design system in light and dark, the motion options work, and the page heading appears only when a page has none of its own.

Staff can build a page out of WordPress's blocks (headings, paragraphs, columns, buttons) instead of the site's ready-made sections. This file holds five end-to-end tests that check such pages. The theme's block patterns must open in the block editor without errors. A page built from them must be drawn by WordPress itself, look right in the light and dark themes, and pass an automatic accessibility check. The theme's extra options on every block must reach the page, and the theme's page heading must appear only when a page has no main heading of its own.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/12-blocksspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/12-blocks.spec.mdx`)

Documented: 6. With facts: 6.

## `admin`

- Id: `tests/e2e/specs/12-blocks.spec.js#admin`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/12-blocksspec/#fn-admin` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/12-blocks.spec.mdx`)

Signs the page in as the test Administrator, opens the dashboard, and hands back the header that lets the page's requests change things through WordPress's REST API.

- Runs when:
  - test `tests/e2e/specs/12-blocks.spec.js`: at the start of every test in the file
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/`

## `patterns`

- Id: `tests/e2e/specs/12-blocks.spec.js#patterns`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/12-blocksspec/#fn-patterns` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/12-blocks.spec.mdx`)

Lists the theme's block patterns: every pattern WordPress knows whose name starts with `careers-industry/`.

- Runs when:
  - test `tests/e2e/specs/12-blocks.spec.js`: the first two tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/wp/v2/block-patterns/patterns`: with the `X-WP-Nonce` header
- Assumes:
  - The signed-in page may read the pattern list (it needs someone who can edit posts).

Known quirks:

- **comment-mismatch, open** (`spec12-navy-band-token-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment says the navy band uses the navy token for its background, but the test only checks the background isn't transparent; the --navy value it reads is never compared.

  Evidence: tests/e2e/specs/12-blocks.spec.js:50 comment; line 51 reads [backgroundColor, --navy] into band; line 52 only expects band[0] not to be 'rgba(0, 0, 0, 0)'. band[1] is unused.
- **question, open** (`spec12-pattern-floor-counts-section-patterns`, found batch 8b (Checking & shipping: the end-to-end test specs)): The floor of 15 theme patterns is loose: the `careers-industry/` name filter also takes in the 80+ section patterns, so the check would still pass with most theme patterns gone.

  Evidence: tests/e2e/specs/12-blocks.spec.js:15 filters on `careers-industry/`; line 21 `expect(list.length).toBeGreaterThanOrEqual(15)`; the section patterns are named careers-industry/section-* (careers-industry/inc/section-patterns.php:68); spec 20 line 24 expects at least 80 of them.

## `walk`

- Id: `tests/e2e/specs/12-blocks.spec.js#walk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/12-blocksspec/#fn-walk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/12-blocks.spec.mdx`)

Visits one block and every block inside it, noting each that the editor finds invalid or doesn't know.

- Runs when:
  - test `tests/e2e/specs/12-blocks.spec.js`: inside `page.evaluate` in the first test, in the editor page
- Calls:
  - `tests/e2e/specs/12-blocks.spec.js#walk`
- Called by:
  - `tests/e2e/specs/12-blocks.spec.js#walk`
- Writes:
  - other `out`: a line for each invalid or unknown block

## `make`

- Id: `tests/e2e/specs/12-blocks.spec.js#make`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/12-blocksspec/#fn-make` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/12-blocks.spec.mdx`)

Publishes a page with a title, an excerpt and the given content, and hands back what WordPress answers about it.

- Runs when:
  - test `tests/e2e/specs/12-blocks.spec.js`: the test "a page with its own H1 heading gets no page heading from the theme…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `page`: a published page with an excerpt, deleted at the end of the test
- Sends:
  - http `POST /wp-json/wp/v2/pages`

## `cover`

- Id: `tests/e2e/specs/12-blocks.spec.js#cover`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/12-blocksspec/#fn-cover` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/12-blocks.spec.mdx`)

Writes a photo hero as block text: a cover block in the `photo-hero` style holding one heading at the level given, followed by a paragraph.

- Runs when:
  - test `tests/e2e/specs/12-blocks.spec.js`: the test "a page with its own H1 heading gets no page heading from the theme…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `main`

- Id: `tests/e2e/specs/12-blocks.spec.js#main`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/12-blocksspec/#fn-main` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/12-blocks.spec.mdx`)

Cuts a page's HTML down to its `<main>` area, from `<main` to the point before `</main>`.

- Runs when:
  - test `tests/e2e/specs/12-blocks.spec.js`: the test "a page with its own H1 heading gets no page heading from the theme…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The HTML holds one `<main>`; with none, `indexOf` gives -1 and the cut is meaningless.

Known quirks:

- **comment-mismatch, open** (`spec12-excerpt-snippet-comment-stale`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment says the excerpt is still the page's search snippet in <head>, but since 1.46.0 a page's meta description never uses its excerpt; the excerpt is outside <main> only in the window.CI page data.

  The test's logic still holds (the excerpt is in the HTML outside <main>, so main() is needed), only the comment's reason is out of date.

  Evidence: tests/e2e/specs/12-blocks.spec.js:101 comment "(the excerpt is still the page's search snippet in <head>; it just isn't drawn in the page)"; careers-industry/inc/setup.php:325-341 ci_meta_description uses the Search snippet, an Event's description, a news post's excerpt or the tagline, never a page's excerpt (comment at 326: "never its intro or excerpt (1.46.0)"); setup.php:268-273 puts `lede` (the excerpt) in ci_front_data's `page`, printed as `window.CI` before site.js in the footer (setup.php:125-135).
