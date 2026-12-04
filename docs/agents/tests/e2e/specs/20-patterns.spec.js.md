# tests/e2e/specs/20-patterns.spec.js

The end-to-end tests of the section patterns. Every section is a pattern of valid blocks with a feature for its live part, grouped by page, the inserter offers features rather than whole sections, and a page built from patterns works.

Staff add a section to a page by picking its pattern: the section written as ordinary blocks, with a feature where its live part goes. The block editor's inserter, the list of blocks staff can add, offers only the features themselves, not whole sections. This file holds three end-to-end tests of that. They check the patterns are valid and grouped by page, that the inserter offers features only, and that a page built from patterns works.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/20-patternsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/20-patterns.spec.mdx`)

Documented: 4. With facts: 4.

## `editor`

- Id: `tests/e2e/specs/20-patterns.spec.js#editor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/20-patternsspec/#fn-editor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/20-patterns.spec.mdx`)

Signs the page in as the test Administrator, opens a new page in the block editor, and waits until the editor and the section block are ready.

- Runs when:
  - test `tests/e2e/specs/20-patterns.spec.js`: at the start of every test in the file
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.wp`: waits for `wp.blocks`, the `ci/section` block type and `wp.data`'s block editor store
- Sends:
  - http `GET /wp-admin/post-new.php?post_type=page`

## `walk`

- Id: `tests/e2e/specs/20-patterns.spec.js#walk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/20-patternsspec/#fn-walk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/20-patterns.spec.mdx`)

Visits one block and every block inside it, noting each that the editor finds invalid or doesn't know.

- Runs when:
  - test `tests/e2e/specs/20-patterns.spec.js`: inside `page.evaluate` in the first test, in the editor page
- Calls:
  - `tests/e2e/specs/20-patterns.spec.js#walk`
- Called by:
  - `tests/e2e/specs/20-patterns.spec.js#walk`
- Writes:
  - other `bad`: a line for each invalid or unknown block

## `f`

- Id: `tests/e2e/specs/20-patterns.spec.js#f`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/20-patternsspec/#fn-f` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/20-patterns.spec.mdx`)

Says whether a block, or any block inside it, is a whole section: a section block without the feature setting `c`.

- Runs when:
  - test `tests/e2e/specs/20-patterns.spec.js`: inside `page.evaluate` in the first test
- Calls:
  - `tests/e2e/specs/20-patterns.spec.js#f`
- Called by:
  - `tests/e2e/specs/20-patterns.spec.js#f`

## `get`

- Id: `tests/e2e/specs/20-patterns.spec.js#get`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/20-patternsspec/#fn-get` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/20-patterns.spec.mdx`)

Finds one section pattern by the end of its name and hands back its content.

- Runs when:
  - test `tests/e2e/specs/20-patterns.spec.js`: inside `page.evaluate` in the third test, three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The pattern `careers-industry/section-<n>` exists; otherwise reading its content throws.
