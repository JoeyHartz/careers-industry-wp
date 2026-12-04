# tests/e2e/specs/13-features-in-blocks.spec.js

The end-to-end tests of the site's sections placed on a page built from blocks. Each one fills its place among the other blocks and works as it does on its own page.

The site's lively parts, like the job board, the Event calendar, the advising booking and the inquiry form, are sections. Each section is a `ci/section` block, so staff can place it on any page built from blocks, between their own paragraphs and headings. This file holds three end-to-end tests. They build such pages and check that each section is drawn in its place and still works: the board fills from the job feed, the forms send, the tabs switch, and nothing on the page throws an error.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocksspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocks.spec.mdx`)

Documented: 5. With facts: 5.

## `admin`

- Id: `tests/e2e/specs/13-features-in-blocks.spec.js#admin`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocksspec/#fn-admin` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocks.spec.mdx`)

Signs the page in as the test Administrator, opens the dashboard, and hands back the header that lets the page's requests change things through WordPress's REST API.

- Runs when:
  - test `tests/e2e/specs/13-features-in-blocks.spec.js`: at the start of every test in the file
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/`

## `sec`

- Id: `tests/e2e/specs/13-features-in-blocks.spec.js#sec`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocksspec/#fn-sec` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocks.spec.mdx`)

Writes one section block as block text, with the section's name and any other settings given.

- Runs when:
  - test `tests/e2e/specs/13-features-in-blocks.spec.js`: every test, for each section placed on a page
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `para`

- Id: `tests/e2e/specs/13-features-in-blocks.spec.js#para`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocksspec/#fn-para` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocks.spec.mdx`)

Writes one paragraph block holding the text given.

- Runs when:
  - test `tests/e2e/specs/13-features-in-blocks.spec.js`: every test, for the paragraphs between sections
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `makePage`

- Id: `tests/e2e/specs/13-features-in-blocks.spec.js#makePage`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocksspec/#fn-makePage` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocks.spec.mdx`)

Publishes a page made of the blocks given, and hands back what WordPress answers about it.

- Runs when:
  - test `tests/e2e/specs/13-features-in-blocks.spec.js`: every test; twice in the third
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `page`: a published page, deleted at the end of the test
- Sends:
  - http `POST /wp-json/wp/v2/pages`: expects 201

## `num`

- Id: `tests/e2e/specs/13-features-in-blocks.spec.js#num`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocksspec/#fn-num` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/13-features-in-blocks.spec.mdx`)

Reads the inquiry form's number: the text of the first small label (`.eyebrow`) in the `contact.form` section.

- Runs when:
  - test `tests/e2e/specs/13-features-in-blocks.spec.js`: the test "features fill their places among blocks and work", before and after the form is drawn again
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-ci-sec="contact.form"] .eyebrow`: the first one's text; empty on this test's page

Known quirks:

- **question, open** (`spec13-section-number-check-compares-empty`, found batch 8b (Checking & shipping: the end-to-end test specs)): The check that the inquiry form's section "keeps its number when it's drawn again" compares an empty string with an empty string on a page made with makePage, so it can't fail.

  The test page is a new page, not one of the site's views, and its section block has no kept number, so the number is never drawn and both reads are ''. A regression that renumbered or dropped the number on redraw (mountSection's data-sec-n restore, site.js:1172-1175) would still pass.

  Evidence: tests/e2e/specs/13-features-in-blocks.spec.js:51-61 reads `[data-ci-sec="contact.form"] .eyebrow` before and after with num() and expects them equal; careers-industry/assets/js/sections/contact.js:21 draws that eyebrow from SN(); careers-industry/assets/js/site.js:381 SN() returns NUM_FIX or '' when PAGE_NUM is empty; site.js:1385 sets PAGE_NUM from PAGE_NUMS[data-view]; data-view is '' for a page a person made (ci_view_for_page, careers-industry/inc/menus.php:44-50); NUM_FIX comes from the block's `num`, which the test's sec() never sets (site.js:1176).
- **comment-mismatch, open** (`spec13-faq-first-answer-comment-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment says the first FAQ answer starts open and opening another closes it, but the test only clicks the second question and checks it gets `open`.

  Anchored on `num`, the only named unit inside that test.

  Evidence: tests/e2e/specs/13-features-in-blocks.spec.js:40 comment "the first answer starts open; opening another closes it"; lines 41-42 click `.faq-q` nth(1) and expect `.faq-item` nth(1) toHaveClass(/open/). Nothing checks the first item before or after.
