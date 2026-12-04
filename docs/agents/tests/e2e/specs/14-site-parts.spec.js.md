# tests/e2e/specs/14-site-parts.spec.js

The end-to-end tests of the header and footer as Site Editor template parts. Their blocks are valid, edits show on the site, the header's buttons keep working, old wording moves in once, and an old customized template keeps its footer.

The site's header and footer are template parts: pieces of the page that staff edit in WordPress's Site Editor, and that every page shares. The header part holds one `ci/header` block. The footer part holds the school band, as ordinary blocks, and one `ci/footer` block. This file holds five end-to-end tests of those parts. They check the blocks are valid, that edits reach the site and the buttons still work, that wording saved on the old "Header & footer" screen moves into the parts, that a template customized before the parts existed still shows the whole footer, and that pages work with no header block at all.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/14-site-partsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/14-site-parts.spec.mdx`)

Documented: 5. With facts: 5.

## `admin`

- Id: `tests/e2e/specs/14-site-parts.spec.js#admin`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/14-site-partsspec/#fn-admin` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/14-site-parts.spec.mdx`)

Signs the page in as the test Administrator, opens the dashboard, and hands back the header that lets the page's requests change things through WordPress's REST API.

- Runs when:
  - test `tests/e2e/specs/14-site-parts.spec.js`: at the start of every test in the file
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/`

## `PART`

- Id: `tests/e2e/specs/14-site-parts.spec.js#PART`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/14-site-partsspec/#fn-PART` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/14-site-parts.spec.mdx`)

Gives the REST API address of one of the theme's template parts.

- Runs when:
  - test `tests/e2e/specs/14-site-parts.spec.js`: every test that reads, saves or reverts a part
- Called by:
  - `tests/e2e/specs/14-site-parts.spec.js#revert`
- Assumes:
  - The theme's folder, and so its slug, is `careers-industry`.

## `revert`

- Id: `tests/e2e/specs/14-site-parts.spec.js#revert`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/14-site-partsspec/#fn-revert` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/14-site-parts.spec.mdx`)

Puts a template part back to the theme's own file, by deleting the site's saved copy.

- Runs when:
  - test `tests/e2e/specs/14-site-parts.spec.js`: in the `finally` of the second, third and fifth tests
- Calls:
  - `tests/e2e/specs/14-site-parts.spec.js#PART`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `wp_template_part`: the site's saved copy of the part, deleted
- Sends:
  - http `DELETE /wp-json/wp/v2/template-parts/careers-industry//<slug>?force=true`

Known quirks:

- **question, open** (`spec14-test4-depends-on-test3-wording`, found batch 8b (Checking & shipping: the end-to-end test specs)): Test 3 leaves the old 'Header & footer' wording in the theme's wording option for the rest of the run, and test 4 depends on it, so test 4 can't run alone.

  Evidence: tests/e2e/specs/14-site-parts.spec.js:98-104 posts to /ci-e2e/v1/parts-migrate, which merges the body into CI_TEXT_OPT (tests/e2e/mu-plugins/ci-e2e.php:422); the finally (lines 117-120) only reverts the parts; line 136 expects '#menu-btn' to read 'Browse', which comes from that option through ci_part_text (careers-industry/inc/parts.php:83-85). The file runs in serial mode (line 19), so the order holds in a full run but not with a single-test filter.

## `fresh`

- Id: `tests/e2e/specs/14-site-parts.spec.js#fresh`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/14-site-partsspec/#fn-fresh` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/14-site-parts.spec.mdx`)

Opens a new, signed-out browser context on the same site, runs the given steps in a tab there, and closes the context afterwards.

- Runs when:
  - test `tests/e2e/specs/14-site-parts.spec.js`: the second to fifth tests, for a signed-out visitor's tab
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `page.url()`: cut before `/wp-admin` for the site's address
- Assumes:
  - The signed-in page is on a `/wp-admin` address when it is called.

## `walk`

- Id: `tests/e2e/specs/14-site-parts.spec.js#walk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/14-site-partsspec/#fn-walk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/14-site-parts.spec.mdx`)

Visits one block and every block inside it, noting its name, and noting each that the editor finds invalid or doesn't know.

- Runs when:
  - test `tests/e2e/specs/14-site-parts.spec.js`: inside `page.evaluate` in the first test, in the editor page
- Calls:
  - `tests/e2e/specs/14-site-parts.spec.js#walk`
- Called by:
  - `tests/e2e/specs/14-site-parts.spec.js#walk`
- Writes:
  - other `out.names, out.bad`: every block's name, and a line for each invalid or unknown block
