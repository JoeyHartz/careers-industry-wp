# careers-industry/inc/shared-text.php

Wording one page owns and other pages show. The two shared lists, which page edits each, how a page that shows one gets the owner's edits on the site and in the editor, keeping the edits when the owner page is converted to blocks, and the one-time move from per-page copies.

Most wording belongs to one page. Two lists appear on more than one page:

Page: `/codebase/careers-industry/inc/shared-text/` (`docs/site/src/content/docs/codebase/careers-industry/inc/shared-text.mdx`)

Documented: 7. With facts: 7.

## `ci_section_reads`

- Id: `careers-industry/inc/shared-text.php#ci_section_reads`
- Page: `/codebase/careers-industry/inc/shared-text/#fn-ci_section_reads` (`docs/site/src/content/docs/codebase/careers-industry/inc/shared-text.mdx`)

Says whether a section shows a piece of wording, from the wording keys listed for that section.

- Calls:
  - `careers-industry/inc/sections.php#ci_section_keys`
- Called by:
  - `careers-industry/inc/shared-text.php#ci_shared_borrowed_check`
- Assumes:
  - An entry ending in `=` matches that key exactly; any other entry matches keys that start with it; empty entries and `-` match nothing.

## `ci_shared_text`

- Id: `careers-industry/inc/shared-text.php#ci_shared_text`
- Page: `/codebase/careers-industry/inc/shared-text/#fn-ci_shared_text` (`docs/site/src/content/docs/codebase/careers-industry/inc/shared-text.mdx`)

Hands back the owner's edits of every shared list: what its owner section on the owner page holds, or what was kept when that page was converted to blocks. Only edited lists are in it.

- Calls:
  - `careers-industry/inc/sections.php#ci_page_blocks`
- Called by:
  - `careers-industry/inc/shared-text.php#ci_shared_text_for`
- Reads:
  - option `ci_pages`
  - option `ci_shared_frozen`
  - post `page`: the owner page's status, and its sections' cleaned wording through `ci_page_blocks`
  - global `$out`: a `static` variable: the answer, for the rest of the request
- Writes:
  - global `$out`
- Assumes:
  - Only lists whose owner has an edit are in the answer. An owner page that isn't published contributes nothing, its kept edits included.
  - When the owner section is on its page, `ci_shared_frozen` is ignored for that key.

## `ci_shared_freeze`

- Id: `careers-industry/inc/shared-text.php#ci_shared_freeze`
- Page: `/codebase/careers-industry/inc/shared-text/#fn-ci_shared_freeze` (`docs/site/src/content/docs/codebase/careers-industry/inc/shared-text.mdx`)

Before an owner page is converted to blocks, keeps its owner sections' edits of the shared lists in the option `ci_shared_frozen`, so the pages that show them keep showing them.

- Calls:
  - `careers-industry/inc/menus.php#ci_view_for_page`
  - `careers-industry/inc/sections.php#ci_page_blocks`
- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_apply`
- Reads:
  - option `ci_shared_frozen`
  - post `page`: the owner sections' cleaned wording, through `ci_page_blocks`
- Writes:
  - option `ci_shared_frozen`: autoloaded; adds the page's owner sections' edits, keeping any already there
- Assumes:
  - The caller (`ci_conv_apply`) has checked that the person may edit the page.
  - A list the owner section never edited is not added, and an earlier kept edit for it stays.

## `ci_shared_borrowed`

- Id: `careers-industry/inc/shared-text.php#ci_shared_borrowed`
- Page: `/codebase/careers-industry/inc/shared-text/#fn-ci_shared_borrowed` (`docs/site/src/content/docs/codebase/careers-industry/inc/shared-text.mdx`)

Hands back the shared wording a page shows but doesn't own, each key with its owner section. It remembers each page's answer for the rest of the request.

- Runs when:
  - filter `ci_editor_data`: this file’s anonymous function: for the page open in the editor and, on an owner page, for each other page in `ci_pages`, for `window.CI_ED.sharedTo` and `sharedFrom`
- Calls:
  - `careers-industry/inc/shared-text.php#ci_shared_borrowed_check`
- Called by:
  - `careers-industry/inc/shared-text.php#ci_shared_text_for`
- Reads:
  - global `$memo`: a `static` variable keyed by page id and an `md5` of its content
- Writes:
  - global `$memo`

## `ci_shared_borrowed_check`

- Id: `careers-industry/inc/shared-text.php#ci_shared_borrowed_check`
- Page: `/codebase/careers-industry/inc/shared-text/#fn-ci_shared_borrowed_check` (`docs/site/src/content/docs/codebase/careers-industry/inc/shared-text.mdx`)

Works out which shared lists a page shows from another page: it looks at the page's sections and asks whether each one shows a shared key it doesn't own.

- Calls:
  - `careers-industry/inc/menus.php#ci_view_for_page`
  - `careers-industry/inc/sections.php#ci_parsed_blocks`
  - `careers-industry/inc/shared-text.php#ci_section_reads`
- Called by:
  - `careers-industry/inc/shared-text.php#ci_shared_borrowed`
- Reads:
  - post `page`: its content, parsed once per request through `ci_parsed_blocks`
- Assumes:
  - Only top-level `ci/section` blocks are looked at, not sections inside groups or columns.
  - The owner page borrows nothing of its own lists, and an owner section placed on another page doesn't count as borrowing.

Known quirks:

- **bug, open** (`shared-borrowed-check-top-level-only`, found batch 5 (theme PHP)): Only top-level `ci/section` blocks are checked, so a borrowing section placed inside a group or columns (which `sections.php` draws since 1.23.0) is not seen: the page doesn't get the owner's edits and the editor doesn't lock or label that wording.

  For example a `home.partners` or `community.example` section placed in a group on a page built from blocks shows its own (normally default) list instead of Partner with us's edited one. The owner side (`ci_shared_text`, `ci_shared_freeze`) uses `ci_page_blocks` and does see nested sections.

  Evidence: shared-text.php:102-106 loops over `ci_parsed_blocks( $post )` (sections.php:407-414: plain `parse_blocks`, top level) without looking at `innerBlocks`; sections.php:366-378 (`ci_section_blocks` recurses into inner blocks) and sections.php:417 (`ci_page_blocks_build` uses it), so such a section is drawn with its own wording; shared-text.php:129-140 adds only what `ci_shared_text_for` returns.

## `ci_shared_text_for`

- Id: `careers-industry/inc/shared-text.php#ci_shared_text_for`
- Page: `/codebase/careers-industry/inc/shared-text/#fn-ci_shared_text_for` (`docs/site/src/content/docs/codebase/careers-industry/inc/shared-text.mdx`)

Hands back the owner's edits of the shared wording one page shows. Most pages borrow nothing, and get an empty answer without the owner page being read.

- Runs when:
  - filter `ci_front_data`: this file's anonymous function, on a single post or page view; merged into `window.CI.text`
  - filter `ci_editor_data`: this file's anonymous function, for `window.CI_ED.shared`
  - test `tests/e2e/specs/09-editing.spec.js`: wording shared between pages is edited on its owner page and shows on the others
- Calls:
  - `careers-industry/inc/shared-text.php#ci_shared_borrowed`
  - `careers-industry/inc/shared-text.php#ci_shared_text`
- Called by:
  - `careers-industry/inc/convert.php#ci_conv_wording`
  - `careers-industry/inc/snapshot.php#ci_snapshot_sig`
- Assumes:
  - A page that borrows nothing gets `[]` without the owner page being read.

## `ci_shared_migrate`

- Id: `careers-industry/inc/shared-text.php#ci_shared_migrate`
- Page: `/codebase/careers-industry/inc/shared-text/#fn-ci_shared_migrate` (`docs/site/src/content/docs/codebase/careers-industry/inc/shared-text.mdx`)

Once, for sites from before version 1.19.0, when each page kept its own copy: gives the owner section an edit another page made, if the owner had none, so nothing visible changes.

- Runs when:
  - hook `init`: this file's anonymous function, priority 41, once: when `ci_shared_v` isn't `'1'` and `ci_sections_v` is; it sets `ci_shared_v` to `'1'` (autoloaded) just before
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_pages`
  - post `page`: the content and `post_modified_gmt` of every page in `ci_pages`
- Writes:
  - post `page`: the owner page's content, with the found edit in its owner section's `t`, through `wp_update_post` with the kses filters off
- Sends:
  - event `save_post`: and WordPress's other save actions, through `wp_update_post`, once per key moved
- Assumes:
  - Only top-level section blocks are looked at, on the owner page and the others.
  - When several pages edited the key, the one with the latest `post_modified_gmt` wins; the value is copied without cleaning (it is cleaned when shown).
  - The kses filters are put back only if `wp_filter_post_kses` was on `content_save_pre` before.
