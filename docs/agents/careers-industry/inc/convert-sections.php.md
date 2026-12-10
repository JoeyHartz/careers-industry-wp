# careers-industry/inc/convert-sections.php

The page converter's generators for the sections that are only wording and layout, a few helpers they share, and the full list of generators.

The page converter rewrites a page made of the theme's sections as ordinary blocks. It does that one section at a time, with a generator for each section: a small function that writes that section as blocks, from the page's own wording. `convert.php` explains the whole converter.

Page: `/codebase/careers-industry/inc/convert-sections/` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-sections.mdx`)

Documented: 7. With facts: 7.

## `ci_conv_rows`

- Id: `careers-industry/inc/convert-sections.php#ci_conv_rows`
- Page: `/codebase/careers-industry/inc/convert-sections/#fn-ci_conv_rows` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-sections.mdx`)

Writes a list of "title, then text" rows, like a section's details, as a list block in the rows style.

- Calls:
  - `careers-industry/inc/convert.php#ci_conv_e`
  - `careers-industry/inc/convert.php#ci_conv_h`
  - `careers-industry/inc/convert.php#ci_b_list`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
- Assumes:
  - PURE. Each row is `[ title, text ]`: the title is escaped as text, the text cleaned as HTML.

## `ci_conv_paras`

- Id: `careers-industry/inc/convert-sections.php#ci_conv_paras`
- Page: `/codebase/careers-industry/inc/convert-sections/#fn-ci_conv_paras` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-sections.mdx`)

Turns wording written as paragraphs ( &lt;p&gt;…&lt;/p&gt;) into one paragraph block each.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_conv_h`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
- Assumes:
  - PURE. With any `<p>…</p>` in the wording, only their insides are kept; without, the whole wording is one paragraph.

## `ci_conv_btns`

- Id: `careers-industry/inc/convert-sections.php#ci_conv_btns`
- Page: `/codebase/careers-industry/inc/convert-sections/#fn-ci_conv_btns` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-sections.mdx`)

Writes a row of buttons, each given as a short list: label, link, style, options.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_btn`
  - `careers-industry/inc/convert.php#ci_b_btns`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_community_head_btn`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert-sections.php#ci_conv_pathways_admit`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. Each button is `[ label HTML, url, style?, opts? ]`; empty ones are dropped.

## `ci_conv_pathways_admit`

- Id: `careers-industry/inc/convert-sections.php#ci_conv_pathways_admit`
- Page: `/codebase/careers-industry/inc/convert-sections/#fn-ci_conv_pathways_admit` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-sections.mdx`)

Writes the Pathways page's "Considering Illinois design?" section as blocks: a heading, a line of text and one button to the admissions site, which opens in a new tab. With no usable link, the button is left out.

- Runs when:
  - test `dev/checks.php`: the `converting: Pathways' "Considering Illinois design?"` checks
- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_h`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert-sections.php#ci_conv_btns`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
- Assumes:
  - `$w` is the converter's wording reader: `$w( key, 'html' )` gives safe HTML.

## `ci_conv_community_head_btn`

- Id: `careers-industry/inc/convert-sections.php#ci_conv_community_head_btn`
- Page: `/codebase/careers-industry/inc/convert-sections/#fn-ci_conv_community_head_btn` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-sections.mdx`)

Writes the Community page's "Start a conversation" button as blocks, for the bottom of its converted page heading: one main button to the Contact page on the topic "Other". With an empty label, nothing.

- Runs when:
  - test `dev/checks.php`: the `converting: Community's head button` checks
- Calls:
  - `careers-industry/inc/convert.php#ci_conv_inquire`
  - `careers-industry/inc/convert-sections.php#ci_conv_btns`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - `$w` is the converter's wording reader: `$w( key, 'html' )` gives safe HTML.
  - An empty `Community|Intro › Button` gives `''`, so no button, as community.js draws none.

## `ci_conv_tiles`

- Id: `careers-industry/inc/convert-sections.php#ci_conv_tiles`
- Page: `/codebase/careers-industry/inc/convert-sections/#fn-ci_conv_tiles` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-sections.mdx`)

Writes the "ways in" tiles: cards with a label, a heading, a line of text and a link, which either opens the Contact page on a topic or goes to a page.

- Calls:
  - `careers-industry/inc/convert.php#ci_conv_inquire`
  - `careers-industry/inc/convert.php#ci_conv_url`
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_pc`
  - `careers-industry/inc/convert.php#ci_b_h`
  - `careers-industry/inc/convert.php#ci_conv_e`
  - `careers-industry/inc/convert.php#ci_conv_h`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_ways`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
- Reads:
  - option `ci_pages`: page addresses, through `ci_conv_inquire` and `ci_conv_url`
- Assumes:
  - A tile with `action` links to the Contact page with `interest` (or the `action` itself) as the topic; any other to its `href`, or `#contact`.
  - `k` and `go` are escaped as text; `t` and `d` cleaned as HTML.

## `ci_conv_generators_list`

- Id: `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
- Page: `/codebase/careers-industry/inc/convert-sections/#fn-ci_conv_generators_list` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-sections.mdx`)

Builds the full list of generators: this file's own, then the ones for sections with a live part and for drawn sections.

- Calls:
  - `careers-industry/inc/convert.php#ci_conv_head`
  - `careers-industry/inc/convert.php#ci_conv_e`
  - `careers-industry/inc/convert.php#ci_conv_h`
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_b_h`
  - `careers-industry/inc/convert.php#ci_b_list`
  - `careers-industry/inc/convert.php#ci_b_details`
  - `careers-industry/inc/convert.php#ci_b_cols`
  - `careers-industry/inc/site-text.php#ci_text_unitalic`
  - `careers-industry/inc/convert.php#ci_conv_url`
  - `careers-industry/inc/convert.php#ci_conv_inquire`
  - `careers-industry/inc/convert-sections.php#ci_conv_rows`
  - `careers-industry/inc/convert-sections.php#ci_conv_paras`
  - `careers-industry/inc/convert-sections.php#ci_conv_btns`
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-sections.php#ci_conv_pathways_admit`
- Called by:
  - `careers-industry/inc/convert.php#ci_conv_generators`
- Assumes:
  - Most calls listed are made by the generators it returns, when they run; it calls `ci_conv_feature_generators` and `ci_conv_drawn_generators` itself.
  - `array_merge` lets a later list replace a key: the drawn `exhibitions.expect` and `reviews.expect` replace this file's, so their `null` branch never runs.
  - Each generator returns block markup, or `null` to keep the section whole.

Known quirks:

- **dead-code, open** (`conv-expect-null-branch-overridden`, found batch 5 (theme PHP)): The `….expect` generator's `null` branch for Exhibitions and Portfolio reviews never runs: `convert-drawn.php` defines `exhibitions.expect` and `reviews.expect` too, and `array_merge` lets those replace these.

  `ci_conv_generators_list` builds `$g[ $view . '.expect' ]` for all five Event Type pages, returning `null` ("kept as a section") for `exhibitions` and `reviews`. Its last line is `array_merge( $g, ci_conv_feature_generators(), ci_conv_drawn_generators() )`, and `ci_conv_drawn_generators` has its own `exhibitions.expect` and `reviews.expect` (1.30.0). With string keys the later array wins, so the two closures that return `null` are replaced, and the comment "a projects gallery or the one-on-one box: kept as a section" no longer describes what happens. The `if` can go.

  Evidence: careers-industry/inc/convert-sections.php:123-128, 332; careers-industry/inc/convert-drawn.php:209-240.
