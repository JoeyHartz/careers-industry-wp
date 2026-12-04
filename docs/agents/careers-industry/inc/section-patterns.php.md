# careers-industry/inc/section-patterns.php

A ready-made pattern for each of the site's sections, built from the page converter with the original wording and offered in the block editor, grouped by page.

The site's pages are made of sections: the Internships for Credit page has its Questions, the Contact page its inquiry form, and so on. Staff building a new page in the block editor often want one of those sections on it. This file offers each one as a block pattern: a ready-made group of blocks they can insert, then change, move or delete like any other blocks.

Page: `/codebase/careers-industry/inc/section-patterns/` (`docs/site/src/content/docs/codebase/careers-industry/inc/section-patterns.mdx`)

Documented: 2. With facts: 2.

## `ci_pat_wording`

- Id: `careers-industry/inc/section-patterns.php#ci_pat_wording`
- Page: `/codebase/careers-industry/inc/section-patterns/#fn-ci_pat_wording` (`docs/site/src/content/docs/codebase/careers-industry/inc/section-patterns.mdx`)

Hands back a small function that reads a section's original wording by its name, plain, as safe HTML, or as safe text. The converter's generators ask it for every word they write.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_fields`
  - `careers-industry/inc/convert.php#ci_conv_kses`
  - `careers-industry/inc/convert.php#ci_conv_e`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
  - `careers-industry/inc/section-patterns.php#ci_section_patterns`
  - `careers-industry/inc/sections.php#ci_add_meeting_section`
- Assumes:
  - It hands back a function `( $k, $as = '' )` that reads only a field's default wording (never saved or edited wording): `''` for an unknown key, the default as it is, or with `'html'` cleaned by `ci_conv_kses`, or with `'text'` escaped by `ci_conv_e`.
  - The field list is read once, when this is called, and kept inside the function it hands back.

## `ci_section_patterns`

- Id: `careers-industry/inc/section-patterns.php#ci_section_patterns`
- Page: `/codebase/careers-industry/inc/section-patterns/#fn-ci_section_patterns` (`docs/site/src/content/docs/codebase/careers-industry/inc/section-patterns.mdx`)

Builds the list of section patterns: one for every section the converter can write, with its title, its page's group, its blocks and its search words. The list is kept as a transient, so it is built once a week at most.

- Runs when:
  - hook `init`: this file's anonymous function, priority 30: only in the dashboard or a REST or JSON request, and only for someone who can `edit_posts`
- Calls:
  - `careers-industry/inc/convert.php#ci_conv_generators`
  - `careers-industry/inc/section-patterns.php#ci_pat_wording`
  - `careers-industry/inc/sections.php#ci_sections_json`
  - `careers-industry/inc/sections.php#ci_page_sections`
  - `careers-industry/inc/pages.php#ci_page_defs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `ci_sec_patterns_<md5>`: the `md5` of the theme version and the modified times of `site-text.json` and this file
  - file `careers-industry/inc/site-text.json`: its modified time, and its `sections` list for the titles
  - file `careers-industry/inc/section-patterns.php`: its own modified time
  - global `CI_EVENT_VIEWS`
  - global `CI_CONV_PAGE_NUMS`
  - global `CI_CONV_SN`
  - global `CI_CONV_HN`
- Writes:
  - transient `ci_sec_patterns_<md5>`: the whole list, for a week (`WEEK_IN_SECONDS`)
- Assumes:
  - Only sections with a converter generator get a pattern, and only when the generator gives back non-blank HTML.
  - The pattern list is the same for everyone: the generators get the original wording from `ci_pat_wording`, never a page's edits.
  - The stored list is not rebuilt when the converter's files change: only the theme version, `site-text.json` or this file starts a new one.

Known quirks:

- **dead-code, open** (`section-patterns-rest-request-at-init`, found batch 5 (theme PHP)): The `init` code that registers the patterns tests `defined( 'REST_REQUEST' ) && REST_REQUEST`, which is never true at `init`: WordPress defines `REST_REQUEST` in `rest_api_loaded()` at `parse_request`, after `init`.

  Harmless; the condition could be dropped or the comment could say the URI and JSON checks are the real REST test. The page describes it that way.

  Evidence: careers-industry/inc/section-patterns.php:85 (inside `add_action( 'init', …, 30 )`, :82-110). The other two tests on the same line (`wp_is_json_request()` and `/wp-json/` in `REQUEST_URI`) are what let REST requests through.
