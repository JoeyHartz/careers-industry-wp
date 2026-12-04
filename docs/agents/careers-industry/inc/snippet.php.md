# careers-industry/inc/snippet.php

The Search snippet, the one line search results and link previews show for a page. A page can't be published from the editor without one, the Pages list shows which pages lack one, and an upgrade copied old excerpts into it once.

When a search engine lists a page, it shows a line or two about the page, and many link previews in chat apps do the same. That line usually comes from the page's meta description. On this site, for a page, it is the page's Search snippet, which staff type in the block editor's Search snippet panel.

Page: `/codebase/careers-industry/inc/snippet/` (`docs/site/src/content/docs/codebase/careers-industry/inc/snippet.mdx`)

Documented: 2. With facts: 2.

## `ci_snippet`

- Id: `careers-industry/inc/snippet.php#ci_snippet`
- Page: `/codebase/careers-industry/inc/snippet/#fn-ci_snippet` (`docs/site/src/content/docs/codebase/careers-industry/inc/snippet.mdx`)

Reads a page's Search snippet, with spaces trimmed from both ends. A page with none gives empty text.

- Runs when:
  - filter `rest_pre_insert_page`: this file's anonymous function (priority 10, 2 arguments), for an existing page saved through the REST API as `publish` or `future` when the request carries no `_ci_snippet`
  - hook `manage_page_posts_custom_column`: this file's anonymous function, for the Pages list's Search snippet column
- Called by:
  - `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`
- Reads:
  - post-meta `_ci_snippet`: `CI_SNIPPET_META`
- Assumes:
  - Spaces at either end are trimmed; a page with no snippet, or only spaces, gives `''`.

Known quirks:

- **question, open** (`snippet-required-rest-only`, found batch 5 (theme PHP)): The rule that a page can't be published without a Search snippet is enforced only on REST saves (`rest_pre_insert_page`); Quick Edit, Bulk Edit and any `wp_insert_post`/`wp_update_post` call can still publish a page with no snippet, although the file's comment says a page can't be published without one.

  Status `private` is also not checked (`in_array( $status, [ 'publish', 'future' ] )`). Is the gap intended (staff are expected to use the editor), or should a non-REST publish be checked too?

  Evidence: careers-industry/inc/snippet.php:3-5 ("so a page can't be published without one"), :18-42 (only `add_filter( 'rest_pre_insert_page', … )`); no `wp_insert_post_data`, `transition_post_status` or Quick Edit hook for pages in careers-industry/ or careers-industry-core/ (grep). The Pages list's Missing column (snippet.php:62-84) does show such pages afterwards.

## `ci_snippet_from_excerpts`

- Id: `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`
- Page: `/codebase/careers-industry/inc/snippet/#fn-ci_snippet_from_excerpts` (`docs/site/src/content/docs/codebase/careers-industry/inc/snippet.mdx`)

Runs once per site: each page that has an excerpt but no Search snippet gets its excerpt, as plain text, as its snippet.

- Runs when:
  - hook `admin_init`: added by name; does nothing once the flag `ci_snippet_v1` is set
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test route `POST /ci-e2e/v1/snippet-migrate`, which deletes the flag first unless `again` is set
  - test `tests/e2e/specs/09-editing.spec.js`: "once, on upgrade, each page’s excerpt becomes its Search snippet when it has none…"
- Calls:
  - `careers-industry/inc/setup.php#ci_flag`
  - `careers-industry/inc/setup.php#ci_plain`
  - `careers-industry/inc/snippet.php#ci_snippet`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_snippet_v1`: through `ci_flag`
  - post `page`: every page that is published, scheduled, a draft, pending or private: its `post_excerpt`
  - post-meta `_ci_snippet`
- Writes:
  - post-meta `_ci_snippet`: the page's excerpt as plain text, through `sanitize_textarea_field`, only for a page with an excerpt and no snippet
  - option `ci_snippet_v1`: the time it ran, autoloaded
- Assumes:
  - It runs once per site: a snippet cleared after it ran is not filled in again.
  - Pages with neither an excerpt nor a snippet are left for staff; the Pages list marks them Missing.
