# tests/e2e/specs/19-features.spec.js

The end-to-end tests of features on converted pages. A section's live part, kept as a feature among ordinary blocks, works where it is placed, keeps working when the blocks around it are removed, and is drawn and edited on its own in the editor.

When a page is converted to blocks, each section's heading and intro become ordinary blocks, and its live part (a form, a feed, a guide, a list from the site's own content) stays a section block marked with `c`. The site calls that a feature. This file holds three end-to-end tests of features. They check that features work where they are placed, that removing the blocks around one leaves it working, and that the block editor shows a feature as its live part, with a side panel that leaves out the wording now in blocks.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/19-featuresspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/19-features.spec.mdx`)

Documented: 3. With facts: 3.

## `conv`

- Id: `tests/e2e/specs/19-features.spec.js#conv`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/19-featuresspec/#fn-conv` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/19-features.spec.mdx`)

Asks the test site for one of the site's pages converted to blocks, without saving anything.

- Called by:
  - `tests/e2e/specs/19-features.spec.js#copyOf`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/convert/<view>`

## `admin`

- Id: `tests/e2e/specs/19-features.spec.js#admin`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/19-featuresspec/#fn-admin` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/19-features.spec.mdx`)

Signs the page in as the test Administrator, opens the dashboard, and hands back the header that lets the page's requests change things through WordPress's REST API.

- Runs when:
  - test `tests/e2e/specs/19-features.spec.js`: at the start of every test in the file
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/`

## `copyOf`

- Id: `tests/e2e/specs/19-features.spec.js#copyOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/19-featuresspec/#fn-copyOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/19-features.spec.mdx`)

Publishes a new page holding one of the site's pages as the converter writes it, changed first if asked, and hands back what WordPress answers about it.

- Runs when:
  - test `tests/e2e/specs/19-features.spec.js`: every test; five times in the first
- Calls:
  - `tests/e2e/specs/19-features.spec.js#conv`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `page`: a published copy of a converted page, deleted at the end of the test
- Sends:
  - http `POST /wp-json/wp/v2/pages`: expects 201
