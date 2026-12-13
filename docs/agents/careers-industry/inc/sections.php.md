# careers-industry/inc/sections.php

The second part of sections.php. The two blocks and their scripts, the place a section prints on a page built from blocks, the cleaning of each section's wording, and the list of a page's sections the browser draws from.

Page: `/codebase/careers-industry/inc/sections/blocks/` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Documented: 22. With facts: 22.

## `ci_section_mount`

- Id: `careers-industry/inc/sections.php#ci_section_mount`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_section_mount` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Draws a section block on a page built from blocks: an empty, full-width place, marked with the section's id and its number among the page's sections, for `site.js` to fill. Anywhere else it prints nothing.

- Runs when:
  - block `ci/section`: the block's `render_callback`, registered by this file's anonymous function at `init`, priority 20
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_mount`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['ci_native_render']`: set by `ci_render_page_area` while it draws a page built from blocks
  - global `$GLOBALS['ci_in_synced']`: above 0 inside a synced pattern (this file's `render_block_data` filter)
  - global `static $n`: the number of the page's own sections drawn so far in this request
- Sends:
  - output `div.ci-mount`: returned: `data-ci-sec` (the cleaned section id) and `data-ci-n` (its number, or -1), holding the stored snapshot's HTML or a `<noscript>` line; `''` outside a page built from blocks
- Assumes:
  - Its count of the page's own sections runs in step with `ci_page_blocks_build`'s list (`CI.blocks`), so `data-ci-n` points at the right wording.
  - Only `page` posts get a place; anywhere else it prints nothing.

Known quirks:

- **question, open** (`section-mount-numbering-query-loop`, found batch 5 (theme PHP)): A section placed directly inside a Query Loop's post template (or any block that draws its inner blocks for other posts) is listed in `CI.blocks` but takes no number when drawn, so every later section's `data-ci-n` points one entry too early: it falls back to its original wording, or takes the earlier entry's wording when the ids happen to match.

  The comment at :259-260 has in mind a query loop that shows other pages' content (whose sections are not in this page's content), which is handled; the case here is a section block placed in the loop's template itself. A loop that includes the current page would instead number the same section several times, and a loop with no results leaves the listed entry unmatched too. Edge case; worth deciding whether `ci_section_blocks` should skip `core/query` or the mount should count every own-content section.

  Evidence: careers-industry/inc/sections.php:367-377 (`ci_section_blocks` recurses into every block's `innerBlocks`, so a section inside `core/query` is listed by `ci_page_blocks_build`, :415-456); :259-265 (`ci_section_mount` numbers only when `get_the_ID() === get_queried_object_id()`, so inside a loop over other pages it prints `data-ci-n="-1"` without `++$n`, and over posts it prints nothing because `get_post_type()` is not 'page'); careers-industry/assets/js/site.js:1170-1171 (`BLOCKS[n]` with a mismatched id falls back to `{ s }`, the default wording).

## `ci_clean_t`

- Id: `careers-industry/inc/sections.php#ci_clean_t`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_clean_t` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Cleans a section's wording: keeps only keys the site knows, each value cleaned for its kind of field, and drops the rest.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_fields`
  - `careers-industry/inc/site-text.php#ci_text_clean`
  - `careers-industry/inc/site-text.php#ci_text_unitalic`
  - `careers-industry/inc/guide-layout.php#ci_pg_added_key`
- Called by:
  - `careers-industry/inc/convert.php#ci_conv_page`
  - `careers-industry/inc/convert.php#ci_conv_wording`
  - `careers-industry/inc/sections.php#ci_page_blocks_build`
- Assumes:
  - Keys that are not in the field list are dropped, except an added design type's example (`Portfolio guide|Example: <name>`), cleaned against the Product Design example and kept only when it has `stages`.
  - `Text section|Button link` goes through `esc_url_raw` and is dropped when that leaves nothing.
  - Every other value is cleaned by `ci_text_clean` (simple HTML for a field whose default has HTML, plain text otherwise) and kept only when its PHP type matches the default's.
  - A value for a field the list marks `h` (heading, headline, eyebrow) also has its `<i>`/`<em>` tags removed by `ci_text_unitalic`.

## `ci_clean_step`

- Id: `careers-industry/inc/sections.php#ci_clean_step`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_clean_step` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Cleans one step of the resume or portfolio guide. Its name and its callout labels become plain text; everything else may keep simple HTML.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_clean`
- Called by:
  - `careers-industry/inc/sections.php#ci_page_blocks_build`
- Assumes:
  - A key must start with a letter and have at most 21 letters, digits or underscores; others are dropped.
  - `n`, `k` and `ann` are cleaned as plain text; every other key may keep simple HTML. A value `ci_text_clean` turns into `null` is dropped.

## `ci_clean_rlayout`

- Id: `careers-industry/inc/sections.php#ci_clean_rlayout`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_clean_rlayout` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Cleans the Resume guide's example layouts: for each example resume, the order of its sections, which are hidden or in the side column, its columns, spacing and type size. Anything it doesn't know is dropped.

- Called by:
  - `careers-industry/inc/sections.php#ci_page_blocks_build`
- Reads:
  - global `CI_RESUME_SECS`
- Assumes:
  - PURE apart from the constant. An example's name is 1 to 12 lowercase letters and its value an array; anything else is dropped.
  - `order`, `hidden` and `side` keep only names in `CI_RESUME_SECS`, each once; `cols` is 2 only when it is 2, otherwise 1; `spacing` and `scale` are kept only when they are one of the three known presets.

## `ci_page_blocks`

- Id: `careers-industry/inc/sections.php#ci_page_blocks`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_page_blocks` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Hands back a page's sections with their cleaned wording, the list `site.js` draws from. The list is saved with the page, so the cleaning runs again only when the page or the theme changes.

- Runs when:
  - filter `ci_front_data`: this file's anonymous function, on a single post or page view, for `window.CI.blocks`
- Calls:
  - `careers-industry/inc/sections.php#ci_page_blocks_build`
  - `careers-industry/inc/convert-admin.php#ci_conv_preview_request`
- Called by:
  - `careers-industry/inc/shared-text.php#ci_shared_freeze`
  - `careers-industry/inc/shared-text.php#ci_shared_text`
- Reads:
  - post `page`: `post_content` and `post_modified_gmt`
  - post-meta `_ci_blocks_cache`: `{ sig, blocks }`
  - file `careers-industry/inc/site-text.json`: its modified time, for the signature
  - global `CI_THEME_VERSION`
- Writes:
  - post-meta `_ci_blocks_cache`: `{ sig, blocks }` when the stored copy is missing or out of date, during the page view; never in a preview or a converter preview
- Assumes:
  - Anything but a `page` holding a `ci/section` block gives `[]`, revisions included.
  - The stored copy is used while the page's modified time, its content, the theme version and `site-text.json`'s modified time are unchanged.

## `ci_section_blocks`

- Id: `careers-industry/inc/sections.php#ci_section_blocks`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_section_blocks` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Finds every section block among a page's blocks, at the top level and inside groups and columns, in the order the page draws them.

- Called by:
  - `careers-industry/inc/convert.php#ci_conv_wording`
  - `careers-industry/inc/sections.php#ci_page_blocks_build`
  - `careers-industry/inc/shared-text.php#ci_shared_borrowed_check`
- Assumes:
  - PURE. It goes into the inner blocks of any block except a `ci/section` (calling itself), so a section inside a group or columns is found, in the order the page draws them; a section's own inner blocks (guide steps) are not searched.

## `ci_is_section_page`

- Id: `careers-industry/inc/sections.php#ci_is_section_page`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_is_section_page` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Says whether a page is made only of section blocks, rather than built from blocks with sections among them. For one of the site's own pages, that decides whether `site.js` draws the whole page. The answer is kept for the rest of the request.

- Calls:
  - `careers-industry/inc/sections.php#ci_is_section_page_check`
- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
  - `careers-industry/inc/convert-admin.php#ci_conv_can`
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - post `page`: `post_content`
  - global `static $memo`: answers by page ID and an `md5` of its content, for the rest of the request
- Assumes:
  - Only a `page` holding a `ci/section` block can be a section page.

## `ci_is_section_page_check`

- Id: `careers-industry/inc/sections.php#ci_is_section_page_check`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_is_section_page_check` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Does the work for `ci_is_section_page`: every top-level block must be a section block.

- Calls:
  - `careers-industry/inc/sections.php#ci_parsed_blocks`
- Called by:
  - `careers-industry/inc/sections.php#ci_is_section_page`
- Assumes:
  - Every top-level block must be a `ci/section`; blank text between blocks is ignored, and any other block, even an empty paragraph, makes the answer `false`.

## `ci_parsed_blocks`

- Id: `careers-industry/inc/sections.php#ci_parsed_blocks`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_parsed_blocks` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Reads a page's content into blocks once per request, for the checks a page view makes, and hands back the same result every time it is asked.

- Called by:
  - `careers-industry/inc/sections.php#ci_is_section_page_check`
  - `careers-industry/inc/shared-text.php#ci_shared_borrowed_check`
- Reads:
  - post `page`: `post_content`
  - global `static $memo`: parsed blocks by post ID and an `md5` of its content, for the rest of the request

## `ci_page_blocks_build`

- Id: `careers-industry/inc/sections.php#ci_page_blocks_build`
- Page: `/codebase/careers-industry/inc/sections/blocks/#fn-ci_page_blocks_build` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/blocks.mdx`)

Builds the list of a page's sections for `site.js`: each section's id, its cleaned wording, and its other settings, layouts and guide steps.

- Calls:
  - `careers-industry/inc/sections.php#ci_section_blocks`
  - `careers-industry/inc/sections.php#ci_clean_t`
  - `careers-industry/inc/sections.php#ci_clean_rlayout`
  - `careers-industry/inc/sections.php#ci_clean_step`
- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_history`
  - `careers-industry/inc/sections.php#ci_page_blocks`
- Reads:
  - post `page`: `post_content`, parsed with `parse_blocks`
  - global `CI_STEP_DEFAULT`: for a guide step block whose `step` setting is missing
- Assumes:
  - Each entry is `{ s, t }`, plus `h: 1`, `num` (digits and dots only), `c: 1`, `l` (only for `resume.guide`) and `steps` when they apply.
  - It works on any post it is given (no post type check), which lets `guide-layout.php` build a revision's sections.

Known quirks:

- **dead-code, open** (`page-blocks-build-step-is-array`, found batch 5 (theme PHP)): `if ( is_array( $c ) )` around each guide step is always true: `ci_clean_step` always returns an array.

  Minor. The page mentions it in the walkthrough.

  Evidence: careers-industry/inc/sections.php:444-448 (`$c = ci_clean_step( $st ); if ( is_array( $c ) ) { … $steps[] = $c; }`); :298-311 (`ci_clean_step` starts `$c = []` and returns `$c`).

## `ci_page_intro`

- Id: `careers-industry/inc/sections.php#ci_page_intro`
- Page: `/codebase/careers-industry/inc/sections/intro-and-excerpt/#fn-ci_page_intro` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/intro-and-excerpt.mdx`)

Finds a page's visible intro, the line under its title, as plain text: the intro wording of its first section, as staff edited it or as it was by default.

- Runs when:
  - hook `wp_after_insert_post`: this file's anonymous function (priority 10, 2 arguments), for a page that is not a revision or autosave and has no Search snippet
- Calls:
  - `careers-industry/inc/site-text.php#ci_text_fields`
  - `careers-industry/inc/sections.php#ci_section_keys`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `page`: `post_content`
- Assumes:
  - Only the first top-level `ci/section` block is looked at; a section inside a group is never the head.
  - The intro is the first of that section's keys ending in `|Intro` that is a known field: its edited wording when it is text, otherwise the default, with tags and entities removed and spaces collapsed.

Known quirks:

- **comment-mismatch, open** (`excerpt-comment-says-search-results`, found batch 5 (theme PHP)): The comment above the excerpt-sync code says a page's excerpt is "used for search results, link previews and snapshots", but since 1.46.0 a page's meta description reads only `_ci_snippet`, never the excerpt.

  The code at `wp_after_insert_post` (sections.php:882-899) still sets the excerpt to the snippet or intro, which is fine; only the comment's reason is stale. The same stale reason appears in two other places: the docblock above `ci_meta_description` (setup.php:321-323, "the page's lede (its excerpt)") and tests/e2e/specs/12-blocks.spec.js:101 ("the excerpt is still the page's search snippet in <head>").

  Evidence: careers-industry/inc/sections.php:835-840 (comment) vs careers-industry/inc/setup.php:326-334 (`ci_meta_description`: "a page's Search snippet ... never its intro or excerpt (1.46.0)"); careers-industry/inc/snippet.php:3-5. The excerpt is still read by snapshot.php:59/64 (signature) and setup.php:272 (`CI.page.lede`).

## `ci_section_block`

- Id: `careers-industry/inc/sections.php#ci_section_block`
- Page: `/codebase/careers-industry/inc/sections/old-pages/#fn-ci_section_block` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/old-pages.mdx`)

Makes one section block, in the form WordPress uses for a block it has read from a page, ready to be written back as text. With guide steps, it adds one guide step block inside for each.

- Called by:
  - `careers-industry/inc/sections.php#ci_view_to_sections`
- Assumes:
  - PURE. `t` is added only when it is not empty; with `$steps` (even an empty list) the section gets one `ci/guide-step` block per step, its `kind` the part of `$id` before the `.`.

## `ci_view_to_sections`

- Id: `careers-industry/inc/sections.php#ci_view_to_sections`
- Page: `/codebase/careers-industry/inc/sections/old-pages/#fn-ci_view_to_sections` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/old-pages.mdx`)

Writes one of the site's pages as its default sections, as the text a page's content holds, carrying over any wording saved on the old Site Text screen, and the page's excerpt as its intro.

- Calls:
  - `careers-industry/inc/sections.php#ci_page_sections`
  - `careers-industry/inc/sections.php#ci_section_keys`
  - `careers-industry/inc/sections.php#ci_section_block`
  - `careers-industry/inc/site-text.php#ci_text_fields`
  - `careers-industry/inc/setup.php#ci_plain`
- Called by:
  - `careers-industry/inc/pages.php#ci_create_pages`
  - `careers-industry/inc/sections.php#ci_migrate_sections`
- Reads:
  - option `ci_site_text`: `CI_TEXT_OPT`: wording saved on the old Site Text screen
  - post `page`: the page's `post_excerpt`, when a post is given
- Assumes:
  - A view with no default sections gives `''`.
  - Saved wording goes to every section whose keys match it, so wording shared by the five Event pages is copied into each.
  - With `$post` null (a new page from `ci_create_pages`), the excerpt is not read.

## `ci_fix_unslashed_steps`

- Id: `careers-industry/inc/sections.php#ci_fix_unslashed_steps`
- Page: `/codebase/careers-industry/inc/sections/old-pages/#fn-ci_fix_unslashed_steps` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/old-pages.mdx`)

Puts back the backslashes a guide step's settings lost: `u003c` becomes `\u003c` again, so the guides show `<i>` as italics rather than as text.

- Runs when:
  - hook `init`: this file's anonymous function, priority 30, once per site (option `ci_steps_slash_v`), for each page whose content holds `wp:ci/guide-step`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Only self-closing `ci/guide-step` block comments are changed, and only the six codes `u003c`, `u003e`, `u0026`, `u0022`, `u0027` and `u002d` that have no backslash before them.

## `ci_migrate_sections`

- Id: `careers-industry/inc/sections.php#ci_migrate_sections`
- Page: `/codebase/careers-industry/inc/sections/old-pages/#fn-ci_migrate_sections` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/old-pages.mdx`)

Switches each of the site's own pages that is still one old `ci/view` block to sections, then keeps only the footer's wording in the option that held every page's wording.

- Runs when:
  - hook `init`: this file's anonymous function, priority 40, once: when option `ci_sections_v` is not `1` and option `ci_pages` is set
- Calls:
  - `careers-industry/inc/sections.php#ci_view_to_sections`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_pages`: view => page ID
  - post `page`: each of the site's own pages; only one whose whole content is one `ci/view` block is switched
  - option `ci_site_text`
- Writes:
  - post `page`: new `post_content` through `wp_update_post`, with WordPress's HTML cleaning (kses) turned off for the save
  - option `ci_site_text`: keeps only keys starting `Header & footer|`; autoloaded
- Sends:
  - event `save_post`: and the other save hooks, through `wp_update_post`, once per switched page
- Assumes:
  - It runs once; the caller marks it done before it starts, so a failure part way is not tried again.

Known quirks:

- **question, open** (`migrate-sections-drops-sitewide-messages`, found batch 5 (theme PHP)): The one-time migration rewrites the `ci_site_text` option to keep only `Header & footer|` keys, a group site-text.json no longer has, so if it runs it also deletes saved sitewide wording (`Messages|`, `Not found|`), and it filters the option even when no page needed switching.

  On a site that already ran it, nothing happens. On a fresh install `ci_pages` is set at `after_switch_theme` (pages.php:167) and the migration runs on the next request, before anyone could save messages, so in practice the loss needs the `ci_sections_v` flag to be deleted or `ci_pages` to appear after messages were saved. The `ci_front_data` closure's comment (sections.php:462) also still calls the messages screen "Site Content › Header & footer"; it is registered as "Site messages" (site-text.php:216-218). Should the filter keep `Messages|` and `Not found|` keys too, or be removed?

  Evidence: careers-industry/inc/sections.php:728-730 (`array_filter( $saved, fn( $k ) => strpos( $k, 'Header & footer|' ) === 0 ...)`), :732-742 (runs once when `ci_sections_v` is not '1' and `ci_pages` is set); careers-industry/inc/site-text.php:254-257 (`CI_SITEWIDE_TEXT`: 'Not found', 'Messages') and :222-248 (the Site messages screen saves them into `CI_TEXT_OPT` via `ci_text_save`); site-text.json's field groups include 'Messages' and 'Not found' but no 'Header & footer' (moved to parts, careers-industry/inc/parts.php:140-149).

## `ci_add_meeting_section`

- Id: `careers-industry/inc/sections.php#ci_add_meeting_section`
- Page: `/codebase/careers-industry/inc/sections/old-pages/#fn-ci_add_meeting_section` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/old-pages.mdx`)

Adds the meeting section to the Contact page's content, right after the block that holds the inquiry form: a section block on a page made of sections, or the converter's blocks on a page built from blocks.

- Runs when:
  - hook `init`: this file's anonymous function, priority 45, once (option `ci_meeting_sec_v`), on the Contact page from `ci_pages`
- Calls:
  - `careers-industry/inc/convert.php#ci_conv_generators`
  - `careers-industry/inc/section-patterns.php#ci_pat_wording`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_CONV_SN`: the numbered sections, counted for the meeting's number
  - global `CI_CONV_PAGE_NUMS`: the Contact page's number, `09`
- Assumes:
  - Content that already holds `contact.meeting`, or holds no `contact.form`, comes back unchanged.
  - The meeting goes after the first top-level block that holds `contact.form`: a plain `ci/section` block when that block is the full section, otherwise the converter's `contact.meeting` blocks numbered `9.<n+1>`.
  - Without the converter's `contact.meeting` generator it gives back the content unchanged.

## `ci_sections_json`

- Id: `careers-industry/inc/sections.php#ci_sections_json`
- Page: `/codebase/careers-industry/inc/sections/the-section-list/#fn-ci_sections_json` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/the-section-list.mdx`)

Reads `site-text.json` and hands back what it holds, reading the file only once per request.

- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_screen`
  - `careers-industry/inc/section-patterns.php#ci_section_patterns`
  - `careers-industry/inc/sections.php#ci_page_sections`
  - `careers-industry/inc/sections.php#ci_section_keys`
  - `careers-industry/inc/site-text.php#ci_text_fields`
- Reads:
  - file `careers-industry/inc/site-text.json`: read and decoded once per request; kept in a `static` variable
- Assumes:
  - A missing or unreadable `site-text.json` gives `[]`, with no warning: `@` hides the error, and every caller then sees no sections, keys or fields.
  - The file is built by `tools/site-text.js`; this function never writes it.

## `ci_page_sections`

- Id: `careers-industry/inc/sections.php#ci_page_sections`
- Page: `/codebase/careers-industry/inc/sections/the-section-list/#fn-ci_page_sections` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/the-section-list.mdx`)

Lists each page's default sections, in the order the page shows them, grouped by view.

- Calls:
  - `careers-industry/inc/sections.php#ci_sections_json`
- Called by:
  - `careers-industry/inc/section-patterns.php#ci_section_patterns`
  - `careers-industry/inc/sections.php#ci_view_to_sections`
- Reads:
  - file `careers-industry/inc/site-text.json`: its `sections` list, through `ci_sections_json`
  - global `CI_FEATURE_ONLY`: the Expo features left out of every page's default sections
  - global `CI_EVENT_VIEWS`: the five Event page views
- Assumes:
  - A section id is `<view>.<name>`; the part before the first `.` is the view it belongs to.
  - `any.*` sections and the ids in `CI_FEATURE_ONLY` are never part of a page's default sections.
  - Each Event page view (`workshops`, `speakers`, `exhibitions`, `reviews`, `field-trips`) always gets `head`, `next`, `expect`, `dates`, `involved`, in that order, whatever `site-text.json` lists for it.

## `ci_section_keys`

- Id: `careers-industry/inc/sections.php#ci_section_keys`
- Page: `/codebase/careers-industry/inc/sections/the-section-list/#fn-ci_section_keys` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/the-section-list.mdx`)

Lists the wording keys each section uses, like `Contact|Intro` for the Contact page's heading. A page view asks for it, so it keeps its own small saved copy rather than reading the whole of `site-text.json` every time.

- Calls:
  - `careers-industry/inc/sections.php#ci_sections_json`
- Called by:
  - `careers-industry/inc/sections.php#ci_page_intro`
  - `careers-industry/inc/sections.php#ci_view_to_sections`
  - `careers-industry/inc/shared-text.php#ci_section_reads`
- Reads:
  - transient `ci_section_keys`: `{ sig, keys }`; used when `sig` matches
  - file `careers-industry/inc/site-text.json`: its modified time for the signature, and its `sectionKeys` only when the signature changed
  - global `CI_THEME_VERSION`
  - global `CI_EVENT_VIEWS`
- Writes:
  - transient `ci_section_keys`: `{ sig, keys }`, with no expiry, whenever the stored signature is missing or different
- Assumes:
  - The answer is kept in a `static` variable for the rest of the request.
  - The signature is the theme version and the modified time of `site-text.json`: a change to the file's keys with the same modified time and version is not seen.
  - The Event page views' keys are not in the transient: they are added from `CI_EVENT_VIEWS` each time it builds the answer.
  - A key ending in `=` means "this key exactly"; any other key is a prefix (`ci_view_to_sections` and `ci_page_intro` read them that way).

## `ci_site_keys`

- Id: `careers-industry/inc/sections.php#ci_site_keys`
- Page: `/codebase/careers-industry/inc/sections/the-section-list/#fn-ci_site_keys` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/the-section-list.mdx`)

Lists the parts of the site's data that some section files read, each part once.

- Runs when:
  - test `dev/checks.php`: lifted and run by the P2 checks
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - global `CI_SECTION_SITE`
- Assumes:
  - PURE apart from the constant. A section file not in `CI_SECTION_SITE` adds nothing; each key comes once, in the order first met.

## `ci_section_views_in`

- Id: `careers-industry/inc/sections.php#ci_section_views_in`
- Page: `/codebase/careers-industry/inc/sections/the-section-list/#fn-ci_section_views_in` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/the-section-list.mdx`)

Finds the views of every section in a piece of page content, and of every section inside the synced patterns that content places, patterns inside patterns included.

- Runs when:
  - test `dev/checks.php`: the `section files` checks, which lift it and run it with made-up content and patterns
- Calls:
  - `careers-industry/inc/sections.php#ci_section_views_in`
- Called by:
  - `careers-industry/inc/sections.php#ci_section_files`
  - `careers-industry/inc/sections.php#ci_section_views_in`
- Assumes:
  - PURE apart from `$read`: it reads nothing itself; `$read( $id )` hands back a pattern's content, or `''`.
  - Section blocks are found by a regular expression that needs `"s"` before any `}` in the block's settings, which is how PHP and the editor write them; patterns by `"ref":` and a number, before any `}`.
  - `$seen` is shared by reference across the calls, so each pattern is read once and a pattern that places itself, directly or through others, ends.
  - Hands back each view once, numbered from 0.

## `ci_section_files`

- Id: `careers-industry/inc/sections.php#ci_section_files`
- Page: `/codebase/careers-industry/inc/sections/the-section-list/#fn-ci_section_files` (`docs/site/src/content/docs/codebase/careers-industry/inc/sections/the-section-list.mdx`)

Works out which section script files this page needs: its own view's, those of every section in its content and in the synced patterns it places, and the Review Event file on an Event's page with booking.

- Runs when:
  - hook `wp_enqueue_scripts`: `setup.php`'s anonymous function that loads the site's scripts: the section files it loads before `site.js`, and whether the Career Interests script loads
- Calls:
  - `careers-industry/inc/pages.php#ci_current_view`
  - `careers-industry/inc/sections.php#ci_section_views_in`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - post `the queried post`: its `post_content`, on a single view of any post type
  - post `wp_block`: the `post_content` of each synced pattern the page places (and those they place), only when the pattern is Published, through `ci_section_views_in`
  - global `CI_SECTION_FILES`
- Assumes:
  - It runs during a front-end request after WordPress has worked out the queried object (`is_singular`, `get_queried_object`).
  - It finds sections through `ci_section_views_in`, which searches the content's text with a regular expression and follows the Published synced patterns (`wp:block` with a `ref`) it places; a section held in a template part, or on a page that isn't a single post or page, is not seen.
  - An Event (`ci_event`) whose `cic_event_view` says `booking` also gets `review-event`, only when the Core plugin is active.
