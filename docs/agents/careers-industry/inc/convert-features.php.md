# careers-industry/inc/convert-features.php

The page converter's generators for sections with a live part, like the job board or a form. The heading and intro become ordinary blocks, and the live part becomes a feature block. Also the list of features the block editor offers.

Some of the site's sections show live information or need a script: the job board, the inquiry form, the calendar of Events, the guides. The page converter can't write those as plain blocks, because their content changes or reacts to the visitor. So it splits them in two. The section's eyebrow, heading and intro become ordinary blocks that staff can edit, move or delete. The live part becomes a feature: the same section block with its setting `c` set to true, which the theme's JavaScript draws without its own heading.

Page: `/codebase/careers-industry/inc/convert-features/` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-features.mdx`)

Documented: 6. With facts: 6.

## `ci_conv_feature`

- Id: `careers-industry/inc/convert-features.php#ci_conv_feature`
- Page: `/codebase/careers-industry/inc/convert-features/#fn-ci_conv_feature` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-features.mdx`)

Turns a section block into its feature: the same block, marked to draw only its live part, keeping its wording edits, steps and layouts.

- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-features.php#ci_b_feature`
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
- Assumes:
  - PURE. The block becomes `ci/section` with `c` true; `num` and `h` are removed, an empty `t` is removed, and inner blocks (guide steps) are kept.

## `ci_b_feature`

- Id: `careers-industry/inc/convert-features.php#ci_b_feature`
- Page: `/codebase/careers-industry/inc/convert-features/#fn-ci_b_feature` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-features.mdx`)

Writes a new feature by its section's name, with the original wording: `<!-- wp:ci/section {"s":"expo.when","c":true} /-->`.

- Calls:
  - `careers-industry/inc/convert-features.php#ci_conv_feature`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/expo-pages.php#ci_conv_expo_landing`
  - `careers-industry/inc/expo-pages.php#ci_expo_menu_block`
  - `careers-industry/inc/expo-pages.php#ci_expo_my_v2_block`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. Gives exactly `<!-- wp:ci/section {"s":"<id>","c":true} /-->`; `ci_conv_expo_landing` matches that markup.

## `ci_b_split_x`

- Id: `careers-industry/inc/convert-features.php#ci_b_split_x`
- Page: `/codebase/careers-industry/inc/convert-features/#fn-ci_b_split_x` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-features.mdx`)

Writes the usual pinned-heading section, with more blocks on the left under the heading.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_cols`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_b_h`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
- Assumes:
  - PURE. Like `ci_b_split`, with `$left` after the heading in the left column.

## `ci_conv_feature_generators`

- Id: `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
- Page: `/codebase/careers-industry/inc/convert-features/#fn-ci_conv_feature_generators` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-features.mdx`)

Builds the generators for every section with a live part: the section's eyebrow, heading and intro as blocks, and the live part as a feature.

- Calls:
  - `careers-industry/inc/convert-features.php#ci_conv_feature`
  - `careers-industry/inc/convert-features.php#ci_b_split_x`
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_b_pc`
  - `careers-industry/inc/convert.php#ci_b_h`
- Called by:
  - `careers-industry/inc/convert-features.php#ci_conv_feature_framing`
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
- Reads:
  - global `CI_EVENT_VIEWS`
- Assumes:
  - Most calls listed are made by the generators it returns, when they run.
  - Each generator takes `( $w, $num, $post, $b )` and needs the section block `$b`, whose feature keeps its `t`, steps and `l`.

## `ci_conv_feature_framing`

- Id: `careers-industry/inc/convert-features.php#ci_conv_feature_framing`
- Page: `/codebase/careers-industry/inc/convert-features/#fn-ci_conv_feature_framing` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-features.mdx`)

Works out which wording each feature's heading and intro use, by running each generator once and noting the keys it reads.

- Runs when:
  - filter `ci_editor_data`: this file's anonymous function, as `featureFraming`
- Calls:
  - `careers-industry/inc/site-text.php#ci_text_fields`
  - `careers-industry/inc/convert-features.php#ci_conv_feature_generators`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `careers-industry/inc/site-text.json`: the original wording, through `ci_text_fields`
- Assumes:
  - Each generator is run once with a recording reader, the number `1.1` and no page; the keys it reads are its framing. Kept for the request (`static`).

## `ci_feature_list`

- Id: `careers-industry/inc/convert-features.php#ci_feature_list`
- Page: `/codebase/careers-industry/inc/convert-features/#fn-ci_feature_list` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-features.mdx`)

Lists the features staff can insert from the block editor: each one's section name, its name in the editor, and a line saying what it shows.

- Runs when:
  - filter `ci_editor_data`: this file's anonymous function, as `features`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_EVENT_VIEWS`
- Assumes:
  - PURE. A fixed list of `[ id, name, what it shows ]`, plus a Next event and an Event dates entry for each Event Type page.
