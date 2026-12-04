# tests/e2e/specs/09-editing.spec.js

The editing spec. Site messages wording shows on the site, wording one page owns shows on the others, a page's Search snippet is the only text search results show and a page needs one to be published, and the block editor's Find wording and field filter work.

Staff change the site's words without touching code: on the Site messages screen, in a section's Wording panel in the block editor, and in a page's Search snippet. This file's seven end-to-end tests make those changes as the Administrator and check where the new words show, and that the rules around them hold.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Documented: 10. With facts: 10.

## `def`

- Id: `tests/e2e/specs/09-editing.spec.js#def`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-def` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Hands back the original value of one piece of the theme's wording, by its key.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: "wording shared between pages"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `FIELDS`: the `fields` list of `site-text.json`
  - file `careers-industry/inc/site-text.json`: read once when the spec loads, into `FIELDS`
- Assumes:
  - The key is in `site-text.json`; an unknown key throws a JavaScript error.

## `admin`

- Id: `tests/e2e/specs/09-editing.spec.js#admin`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-admin` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Signs the page in as the Administrator and hands back the header that carries their REST nonce.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: first in every test of the file
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/`

## `pageId`

- Id: `tests/e2e/specs/09-editing.spec.js#pageId`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-pageId` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Asks the test site for the ID of one of the theme's own pages, by the name the theme gives it.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: the shared wording, Search snippet and Find wording tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/page/<view>`: the test site's route, which reads the option `ci_pages`
- Assumes:
  - An unknown view gives 0 rather than an error.

## `attrs`

- Id: `tests/e2e/specs/09-editing.spec.js#attrs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-attrs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Writes a block's attributes as JSON, escaped the way WordPress writes them inside a block comment.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: through `setWording`
- Called by:
  - `tests/e2e/specs/09-editing.spec.js#setWording`
- Assumes:
  - PURE. Writes `--`, `<`, `>` and `&` as `\u` codes, as WordPress writes block attributes.

## `setWording`

- Id: `tests/e2e/specs/09-editing.spec.js#setWording`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-setWording` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Changes some of one section's wording on a page, through the REST API as the editor saves it, and hands back the page's content as it was.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: "wording shared between pages" and "search results show the page's Search snippet"
- Calls:
  - `tests/e2e/specs/09-editing.spec.js#attrs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `page`: the page's raw content, through `GET /wp-json/wp/v2/pages/<id>?context=edit`
- Writes:
  - post `page`: the content with one `ci/section` block's `t` changed, through `POST /wp-json/wp/v2/pages/<id>`
- Assumes:
  - The section is a self-closing `<!-- wp:ci/section {…} /-->` block on the page; the test fails if none has that `s`.
  - `h` carries the Administrator's REST nonce.

## `restore`

- Id: `tests/e2e/specs/09-editing.spec.js#restore`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-restore` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Saves a page's old content back, with any other fields given, to undo a test's change.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: the `finally` of the two tests that use `setWording`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `page`: the old content and any `extra` fields, through `POST /wp-json/wp/v2/pages/<id>`; the answer is not checked
  - post-meta `_ci_snippet`: when `extra` holds it: the snippet test sends `''`

## `field`

- Id: `tests/e2e/specs/09-editing.spec.js#field`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-field` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Finds the text box of a row on the Site messages screen, by the row's label.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: "page-not-found and message wording", four times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.ci-sw-row th, .ci-sw-row input`: the Site messages rows whose label is exactly `label`
- Assumes:
  - The label holds no character with a meaning in a regular expression: it is put into the pattern unescaped.

## `desc`

- Id: `tests/e2e/specs/09-editing.spec.js#desc`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-desc` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Opens a page and reads its description, the text search results and link previews show.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: "search results show the page's Search snippet", twice
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `meta[name=description]`: its `content`
- Sends:
  - http `GET <url>`: opened in the signed-in tab

Known quirks:

- **text-mismatch, open** (`e2e-readme-spec09-intro-as-snippet`, found batch 8b (Checking & shipping: the end-to-end test specs)): tests/e2e/README.md says spec 09 checks that "a page's intro is its search snippet unless one is set". The spec checks the opposite, and the theme has worked that way since 1.46.0: the intro never stands in for the Search snippet.

  The test "search results show the page's Search snippet, never its intro or excerpt" expects the description not to be the intro when the snippet is empty. ci_meta_description in careers-industry/inc/setup.php, and the header of careers-industry/inc/snippet.php, agree with the test. The README row is stale.

  Evidence: tests/e2e/README.md:19 (`09-editing` row); tests/e2e/specs/09-editing.spec.js:105; careers-industry/inc/setup.php:326

## `mk`

- Id: `tests/e2e/specs/09-editing.spec.js#mk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-mk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Makes a Published page with the fields given, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: "once, on upgrade, each page's excerpt becomes its Search snippet", three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `page`: a new Published page with the fields given, through `POST /wp-json/wp/v2/pages`
  - post-meta `_ci_snippet`: when `data.meta` holds it ("Has both")
- Assumes:
  - No `X-CI-Snippet-Check` header is sent, so the test site lets a page without a snippet be published.

## `meta`

- Id: `tests/e2e/specs/09-editing.spec.js#meta`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/09-editingspec/#fn-meta` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/09-editing.spec.mdx`)

Reads a page's Search snippet through the REST API.

- Runs when:
  - test `tests/e2e/specs/09-editing.spec.js`: "once, on upgrade", four times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `_ci_snippet`: through `GET /wp-json/wp/v2/pages/<id>?context=edit`
