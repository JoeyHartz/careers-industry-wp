# careers-industry/inc/convert.php

The page converter's core. Small helpers that write one block each, the reader for a page's wording, and the function that turns a page made of sections into ordinary blocks.

Many of the site's pages started as a list of the theme's own sections, which the theme's JavaScript draws in the browser. Staff can't move a heading or add a picture inside one of those sections. The page converter rewrites such a page as ordinary blocks, the kind any WordPress page is made of, so staff can edit every part in the block editor.

Page: `/codebase/careers-industry/inc/convert/` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Documented: 22. With facts: 22.

## `ci_b_attrs`

- Id: `careers-industry/inc/convert.php#ci_b_attrs`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_attrs` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a block's settings as the JSON that goes in its opening comment, or nothing when it has none.

- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_b_cover`
  - `careers-industry/inc/convert-drawn.php#ci_b_gallery`
  - `careers-industry/inc/convert-drawn.php#ci_b_img`
  - `careers-industry/inc/convert.php#ci_b_btn`
  - `careers-industry/inc/convert.php#ci_b_btns`
  - `careers-industry/inc/convert.php#ci_b_cols`
  - `careers-industry/inc/convert.php#ci_b_details`
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_h`
  - `careers-industry/inc/convert.php#ci_b_list`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_b_pc`
  - `careers-industry/inc/convert.php#ci_conv_sec_attr`
- Assumes:
  - PURE. Only `--` is written as `\u002d\u002d`; `<`, `>`, `&` and `\"` are left as `wp_json_encode` writes them, unlike WordPress's own `serialize_block_attributes`.
  - An empty array (or any empty value) gives `''`, so the opening comment has no settings.

Known quirks:

- **comment-mismatch, open** (`conv-block-attrs-escape-only-dashes`, found batch 5 (theme PHP)): The section comment says the markup is "exactly as the block editor saves it", but `ci_b_attrs` escapes only `--`; WordPress's serializer also writes `<`, `>`, `&` and `\"` as unicode escapes.

  WordPress's `serialize_block_attributes` (and the editor's JavaScript serializer) replace `--`, `<`, `>`, `&` and `\"` with `\u002d\u002d`, `\u003c`, `\u003e`, `\u0026` and `\u0022`. `ci_b_attrs` (and `attrs()` in tools/patterns.py) replace only `--`. Every attribute value the converter writes today is a fixed class name, layout, boolean or the placeholder's address, so the output matches in practice; a future attribute holding wording or an address with `&` would not. The editor validates a block by its HTML, not its comment, so this would not make a block invalid, but the stored markup would differ from what the editor writes on its next save.

  Evidence: careers-industry/inc/convert.php:17, 18-23; tools/patterns.py:17; careers-industry/inc/convert-drawn.php:38-41.

## `ci_b_cls`

- Id: `careers-industry/inc/convert.php#ci_b_cls`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_cls` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Joins class names with spaces, leaving out the empty ones.

- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_b_cover`
  - `careers-industry/inc/convert-drawn.php#ci_b_img`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
  - `careers-industry/inc/convert.php#ci_b_btn`
  - `careers-industry/inc/convert.php#ci_b_cols`
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_h`
  - `careers-industry/inc/convert.php#ci_b_list`
  - `careers-industry/inc/convert.php#ci_b_p`
- Assumes:
  - PURE. Empty strings (and anything else `array_filter` takes as empty, like `'0'`) are dropped.

## `ci_conv_sec_attr`

- Id: `careers-industry/inc/convert.php#ci_conv_sec_attr`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_sec_attr` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Marks a converted section with the id of the section it came from, so the page still has the section's `data-sec` once it is ordinary blocks and the Site tour can find it.

- Runs when:
  - test `dev/checks.php`: the `ci_conv_sec_attr:` checks
  - test `tests/e2e/specs/15-convert.spec.js`: through `ci_conv_page`: `ciSec` on the converted Community and Alumni pages, and each tour target's `data-sec` once
- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
- Called by:
  - `careers-industry/inc/convert.php#ci_conv_page`
- Assumes:
  - `$html` is block markup a generator wrote; only its first block's opening comment is read and changed.
  - A feature for the same section (`s` equal to `$sec`, `c` exactly `true`) draws the section's `data-sec` itself, so the group is left unmarked.

## `ci_b_p`

- Id: `careers-industry/inc/convert.php#ci_b_p`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_p` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a paragraph block, with an optional style from the design system.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-features.php#ci_b_split_x`
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_paras`
  - `careers-industry/inc/convert-sections.php#ci_conv_pathways_admit`
  - `careers-industry/inc/convert.php#ci_b_details`
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/convert.php#ci_conv_head`
  - `careers-industry/inc/expo-pages.php#ci_expo_fact`
  - `careers-industry/inc/expo-pages.php#ci_expo_recap`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. `$text` is safe HTML: it is not escaped here.
  - `$extra` is merged over the style's `className`; only its `align` adds a class to the `<p>`. No caller in the theme passes `$extra`.

## `ci_b_pc`

- Id: `careers-industry/inc/convert.php#ci_b_pc`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_pc` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a paragraph block with a class of its own, the kind staff could add under Advanced › Additional CSS classes.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
- Called by:
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
- Assumes:
  - PURE. `$text` is safe HTML and `$class` a plain class name: neither is escaped here.

## `ci_b_h`

- Id: `careers-industry/inc/convert.php#ci_b_h`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_h` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a heading block, level 2 unless told otherwise, with an optional style.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-features.php#ci_b_split_x`
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_pathways_admit`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/expo-pages.php#ci_expo_recap`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. `$text` is safe HTML: it is not escaped here. Level 2 is left out of the settings.

## `ci_b_btn`

- Id: `careers-industry/inc/convert.php#ci_b_btn`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_btn` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes one button block: a label, a link and an optional style.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_btns`
- Assumes:
  - PURE. `$label` is safe HTML (not escaped); `$url` is escaped with `esc_url`.
  - `$opts['newtab']` adds `target="_blank" rel="noreferrer noopener"`; `$opts['noarrow']` sets the theme's block attribute `ciNoArrow`.

## `ci_b_btns`

- Id: `careers-industry/inc/convert.php#ci_b_btns`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_btns` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Wraps buttons in a buttons block, the row they sit in.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_btns`
- Assumes:
  - PURE. Empty buttons are dropped; no caller passes `$layout`.

## `ci_b_group`

- Id: `careers-industry/inc/convert.php#ci_b_group`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_group` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a group block: a box around other blocks, with an optional style, width, layout, HTML tag and class.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-features.php#ci_b_split_x`
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_pathways_admit`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/convert.php#ci_conv_head`
  - `careers-industry/inc/expo-pages.php#ci_b_show_to`
  - `careers-industry/inc/expo-pages.php#ci_expo_fact`
  - `careers-industry/inc/expo-pages.php#ci_expo_menu_block`
  - `careers-industry/inc/expo-pages.php#ci_expo_recap`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. The inner blocks are joined as given, empty ones dropped; `$extra` is merged last and can override the other settings.

## `ci_b_cols`

- Id: `careers-industry/inc/convert.php#ci_b_cols`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_cols` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a columns block: side-by-side columns, each holding its own blocks.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-drawn.php#ci_conv_projects`
  - `careers-industry/inc/convert-features.php#ci_b_split_x`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/expo-pages.php#ci_expo_recap`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. `$columns` is a list of lists of block markup, one list per column.

## `ci_b_list`

- Id: `careers-industry/inc/convert.php#ci_b_list`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_list` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a list block, with bullets or numbers, from a list of items.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_rows`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. Each item is safe HTML: none is escaped here.

## `ci_b_details`

- Id: `careers-industry/inc/convert.php#ci_b_details`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_details` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes one question that opens to show its answer, in the design system's FAQ style.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_p`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/expo-pages.php#ci_expo_faq`
- Assumes:
  - PURE. The question and answer are safe HTML: neither is escaped here. The style is always `faq`.

## `ci_b_split`

- Id: `careers-industry/inc/convert.php#ci_b_split`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_b_split` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes the site's usual section layout: the eyebrow and heading pinned on the left, the section's blocks on the right.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_cols`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_b_h`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/expo-pages.php#ci_expo_faq`
  - `careers-industry/inc/expo-pages.php#ci_expo_feature_split`
  - `careers-industry/inc/expo-pages.php#ci_expo_my_v2_block`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. An eyebrow of `''` leaves the eyebrow paragraph out; the heading is level 2 in style `aside`, the columns style `split`, the group style `section`, both wide.

## `ci_conv_kses`

- Id: `careers-industry/inc/convert.php#ci_conv_kses`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_kses` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Cleans wording that may hold HTML, keeping only italic, bold, line breaks and links.

- Called by:
  - `careers-industry/inc/convert.php#ci_conv_h`
  - `careers-industry/inc/convert.php#ci_conv_page`
  - `careers-industry/inc/convert.php#ci_conv_wording`
  - `careers-industry/inc/section-patterns.php#ci_pat_wording`
- Assumes:
  - PURE. HTML comments are removed first (an unclosed `<!--` removes the rest), then only `i`, `em`, `b`, `strong`, `br` and `a[href]` are kept by `wp_kses`.

## `ci_conv_wording`

- Id: `careers-industry/inc/convert.php#ci_conv_wording`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_wording` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Gathers the wording a page shows and hands back a small function that reads one piece of it by its name.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_fields`
  - `careers-industry/inc/site-text.php#ci_text_unitalic`
  - `careers-industry/inc/sections.php#ci_section_blocks`
  - `careers-industry/inc/sections.php#ci_clean_t`
  - `careers-industry/inc/shared-text.php#ci_shared_text_for`
  - `careers-industry/inc/convert.php#ci_conv_kses`
- Called by:
  - `careers-industry/inc/convert.php#ci_conv_page`
- Reads:
  - post `page`: the page's `post_content`: every `ci/section` block's `t`, nested ones included
  - file `careers-industry/inc/site-text.json`: the original wording (`d`), through `ci_text_fields`
  - post `page`: the owner page of shared wording the page borrows, through `ci_shared_text_for`
  - option `ci_shared_frozen`: through `ci_shared_text_for`, when the owner page was converted
  - option `ci_pages`: to find the owner page, through `ci_shared_text_for`
- Writes:
  - post-meta `_ci_blocks_cache`: on the owner page of borrowed shared wording, through `ci_shared_text_for` and `ci_page_blocks`, when its saved copy is out of date and the request is not a preview
- Assumes:
  - The reader it hands back gives a page edit over the original; the same key edited in two sections takes the later one; borrowed shared wording wins over both.
  - `'text'` decodes once and escapes once, so stored entities aren't escaped twice.
  - A heading, headline or eyebrow field (`h` in `ci_text_fields`) comes out without `<i>` or `<em>`, in every form the reader gives.

## `ci_conv_h`

- Id: `careers-industry/inc/convert.php#ci_conv_h`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_h` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Cleans a piece of wording to safe inline HTML. Another name for ci_conv_kses, for use inside a block.

- Calls:
  - `careers-industry/inc/convert.php#ci_conv_kses`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_paras`
  - `careers-industry/inc/convert-sections.php#ci_conv_rows`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
- Assumes:
  - PURE. The same cleaning as `ci_conv_kses`.

## `ci_conv_e`

- Id: `careers-industry/inc/convert.php#ci_conv_e`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_e` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Escapes a piece of wording as plain text, without escaping it twice.

- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-drawn.php#ci_conv_projects`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_rows`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
  - `careers-industry/inc/convert.php#ci_conv_head`
  - `careers-industry/inc/convert.php#ci_conv_page`
  - `careers-industry/inc/section-patterns.php#ci_pat_wording`
- Assumes:
  - PURE. Decodes HTML entities, then escapes with `esc_html`.

## `ci_conv_url`

- Id: `careers-industry/inc/convert.php#ci_conv_url`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_url` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Turns one of the site's own short links, like #jobs or #partners/levels, into the real page address.

- Calls:
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
- Reads:
  - option `ci_pages`: through `ci_page_url`
- Assumes:
  - Only `#view` (small letters and dashes) or `#view/part` (the part may hold digits too) is changed; `#outcomes` means `pathways`. Any other link comes back unchanged and unescaped: the caller escapes it.
  - The `home_url( '/' )` fallback never runs: `ci_page_url` always gives an address.

## `ci_conv_inquire`

- Id: `careers-industry/inc/convert.php#ci_conv_inquire`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_inquire` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Gives the Contact page's address with an interest already chosen in its form, what the drawn sections' "inquire" buttons did.

- Calls:
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_community_head_btn`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
- Reads:
  - option `ci_pages`: through `ci_page_url`
- Assumes:
  - The topic is URL-encoded with `rawurlencode` and added as `interest`; an empty topic gives the Contact page's plain address.

## `ci_conv_page`

- Id: `careers-industry/inc/convert.php#ci_conv_page`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_page` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a whole page as blocks: each section with a generator becomes ordinary blocks, and the rest stay section blocks. It saves nothing.

- Runs when:
  - hook `wp`: the Preview: an anonymous function in `convert-admin.php`, priority 1
  - test `tests/e2e/specs/15-convert.spec.js`: through the test-only route `GET /ci-e2e/v1/convert/<view>` in `tests/e2e/mu-plugins/ci-e2e.php`
  - test `tests/e2e/specs/40-copy-migration.spec.js`: through the test-only route `POST /ci-e2e/v1/copy-migrate/proof` in `tests/e2e/mu-plugins/ci-e2e.php`, for a copy of a page given the view's page ID
- Calls:
  - `careers-industry/inc/convert.php#ci_conv_wording`
  - `careers-industry/inc/menus.php#ci_view_for_page`
  - `careers-industry/inc/convert.php#ci_conv_generators`
  - `careers-industry/inc/sections.php#ci_clean_t`
  - `careers-industry/inc/convert.php#ci_conv_kses`
  - `careers-industry/inc/convert.php#ci_conv_e`
  - `careers-industry/inc/convert.php#ci_conv_sec_attr`
  - `careers-industry/inc/expo-pages.php#ci_conv_expo_landing`
- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_apply`
  - `careers-industry/inc/convert-admin.php#ci_conv_can`
  - `careers-industry/inc/convert-admin.php#ci_conv_screen`
- Reads:
  - post `page`: the page's `post_content`
  - option `ci_pages`: through `ci_view_for_page`
  - global `CI_CONV_PAGE_NUMS`
  - global `CI_CONV_SN`
  - global `CI_CONV_HN`
- Assumes:
  - Saves nothing: it returns `[ content, converted, kept ]`.
  - Only top-level blocks are looked at: a section block inside a group or columns is copied with its parent, unconverted, and listed in neither `converted` nor `kept`.
  - A section with `h` set, or without a generator, or whose generator returns a non-string or `''`, is kept, with its number in the attribute `num`.
  - Section numbers count only `ci/section` blocks still on the page that aren't features. A section that already has a `num` (`2.2`, or `02` on the home page) keeps it, and the count goes on from it; one without gets the next count.

Known quirks:

- **question, open** (`conv-nested-sections-left-whole`, found batch 5 (theme PHP)): Only top-level blocks are converted: a section block inside a group or columns is copied whole, and is listed in neither `converted` nor `kept`, so the screen's "Stays a section" column doesn't mention it.

  `ci_conv_page` loops over `parse_blocks()` at the top level and serializes any non-section block, children included. `ci_conv_wording` meanwhile reads the wording of nested sections too (through `ci_section_blocks`). A page built from blocks whose only remaining whole sections are nested is not offered for conversion (`ci_conv_can` needs a non-empty `converted`). Is leaving nested sections whole intended?

  Evidence: careers-industry/inc/convert.php:151, 223-230; careers-industry/inc/convert-admin.php:114, 329-333.
- **comment-mismatch, open** (`conv-comment-live-sections-kept`, found batch 5 (theme PHP)): The file's top comment says a section with live data "stays a Careers & Industry section block … keeps its wording in its side panel, and keeps its number", but since 1.29.0 such a section becomes blocks around a feature whose `num` is removed.

  The live sections now have generators in convert-features.php: their eyebrow (with the number) and heading become ordinary blocks, and `ci_conv_feature` unsets `num` and `h`; the feature's side panel leaves out the framing wording (`ci_conv_feature_framing`). Only a section without any generator, or with `h` set, is still kept with `num`. The comment also says the previous version stays "in its revisions"; convert-admin.php keeps it in a `ci_conv_before` post too.

  Evidence: careers-industry/inc/convert.php:5-11, 262-273; careers-industry/inc/convert-features.php:16-26, 117-120; careers-industry/inc/convert-admin.php:7-9, 231.

## `ci_conv_generators`

- Id: `careers-industry/inc/convert.php#ci_conv_generators`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_generators` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Gives the list of every generator, keyed by section name, built once per request.

- Calls:
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
- Called by:
  - `careers-industry/inc/convert.php#ci_conv_page`
  - `careers-industry/inc/section-patterns.php#ci_section_patterns`
  - `careers-industry/inc/sections.php#ci_add_meeting_section`
- Sends:
  - event `ci_conv_generators`: a filter over the list; nothing in the repository hooks it
- Assumes:
  - Built once per request (a `static` variable).

## `ci_conv_head`

- Id: `careers-industry/inc/convert.php#ci_conv_head`
- Page: `/codebase/careers-industry/inc/convert/#fn-ci_conv_head` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert.mdx`)

Writes a page's heading: the breadcrumbs, an eyebrow like "02 · For students", the page's title, its intro, a second intro paragraph when there is one, and any blocks the page adds under them, such as Community's button.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_conv_e`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. `$aud` and `$lede` are safe HTML; `$num` is escaped. The title is WordPress's post-title block, so it shows the page's own title.
  - `$after` is trusted block markup, added unescaped after the ledes: the caller builds it (only Community's head, from `ci_conv_community_head_btn`). Empty, it adds nothing.
