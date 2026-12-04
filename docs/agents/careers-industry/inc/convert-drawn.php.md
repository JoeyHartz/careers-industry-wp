# careers-industry/inc/convert-drawn.php

The page converter's generators for the sections that were animated or drawn, like the home page's path and the Expo banner, and the helpers that write image, gallery and cover blocks with a placeholder picture.

A few of the site's sections move or carry artwork drawn by the theme's JavaScript: cards that stack as you scroll, a meter that follows the years, a timeline, the Expo banner. Ordinary blocks can't do that. So when the page converter meets one of these sections, it writes it as still blocks that keep the same words and order. The motion becomes the site's simple fade-in and lift. The drawn artwork becomes an image block showing a placeholder picture, which staff replace with a real photo.

Page: `/codebase/careers-industry/inc/convert-drawn/` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-drawn.mdx`)

Documented: 6. With facts: 6.

## `ci_b_img`

- Id: `careers-industry/inc/convert-drawn.php#ci_b_img`
- Page: `/codebase/careers-industry/inc/convert-drawn/#fn-ci_b_img` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-drawn.mdx`)

Writes an image block showing the placeholder picture, with its alternative text and an optional caption and style.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
  - `careers-industry/inc/convert-drawn.php#ci_conv_projects`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Reads:
  - file `careers-industry/assets/patterns/placeholder.svg`: its address only
- Assumes:
  - `$alt` is escaped; `$caption` is safe HTML and is not.

## `ci_b_gallery`

- Id: `careers-industry/inc/convert-drawn.php#ci_b_gallery`
- Page: `/codebase/careers-industry/inc/convert-drawn/#fn-ci_b_gallery` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-drawn.mdx`)

Writes a gallery block of placeholder pictures, one for each alternative text given.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_expo_recap`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Reads:
  - file `careers-industry/assets/patterns/placeholder.svg`: its address only
- Assumes:
  - Each alternative text is escaped; `$style` is a plain style name and is not.

## `ci_b_cover`

- Id: `careers-industry/inc/convert-drawn.php#ci_b_cover`
- Page: `/codebase/careers-industry/inc/convert-drawn/#fn-ci_b_cover` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-drawn.mdx`)

Writes a full-width cover block: the placeholder picture behind a dark overlay, with blocks on top.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_attrs`
  - `careers-industry/inc/convert.php#ci_b_cls`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
- Reads:
  - file `careers-industry/assets/patterns/placeholder.svg`: its address only
- Assumes:
  - `$inner` is block markup; `$dim` is a whole number from 0 to 100.

## `ci_conv_projects`

- Id: `careers-industry/inc/convert-drawn.php#ci_conv_projects`
- Page: `/codebase/careers-industry/inc/convert-drawn/#fn-ci_conv_projects` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-drawn.mdx`)

Writes the sponsored studios' example projects as cards side by side: a placeholder picture, and the project and its studio as the caption.

- Calls:
  - `careers-industry/inc/convert-drawn.php#ci_b_img`
  - `careers-industry/inc/convert.php#ci_conv_e`
  - `careers-industry/inc/convert.php#ci_b_cols`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
- Assumes:
  - PURE. Each project is `[ name, studio, … ]`; both are escaped. No projects gives `''`.

## `ci_conv_ways`

- Id: `careers-industry/inc/convert-drawn.php#ci_conv_ways`
- Page: `/codebase/careers-industry/inc/convert-drawn/#fn-ci_conv_ways` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-drawn.mdx`)

Writes the ways to partner, smallest commitment first, as tiles that open the Contact page on their topic.

- Calls:
  - `careers-industry/inc/convert-sections.php#ci_conv_tiles`
- Called by:
  - `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
- Reads:
  - option `ci_pages`: the Contact page's address, through `ci_conv_tiles`
- Assumes:
  - Each way is `[ commitment, when, name, text, button, topic ]`; the first tile is `hot`, the last `dark`.

## `ci_conv_drawn_generators`

- Id: `careers-industry/inc/convert-drawn.php#ci_conv_drawn_generators`
- Page: `/codebase/careers-industry/inc/convert-drawn/#fn-ci_conv_drawn_generators` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-drawn.mdx`)

Builds the generators for the sections that were animated or drawn, each writing its section as still blocks.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_b_h`
  - `careers-industry/inc/convert.php#ci_b_cols`
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/convert.php#ci_b_list`
  - `careers-industry/inc/convert.php#ci_conv_e`
  - `careers-industry/inc/convert.php#ci_conv_h`
  - `careers-industry/inc/convert.php#ci_conv_url`
  - `careers-industry/inc/convert-sections.php#ci_conv_btns`
  - `careers-industry/inc/convert-sections.php#ci_conv_rows`
  - `careers-industry/inc/convert-drawn.php#ci_conv_ways`
  - `careers-industry/inc/convert-drawn.php#ci_conv_projects`
  - `careers-industry/inc/convert-drawn.php#ci_b_cover`
  - `careers-industry/inc/convert-drawn.php#ci_b_img`
  - `careers-industry/inc/convert-features.php#ci_b_split_x`
  - `careers-industry/inc/convert-features.php#ci_b_feature`
  - `careers-industry/inc/convert-features.php#ci_conv_feature`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
- Assumes:
  - Most calls listed are made by the generators it returns, when they run, not by this function itself.
  - Its `exhibitions.expect` and `reviews.expect` replace the generators of the same name in `convert-sections.php`, which comes earlier in `array_merge`.
  - `expo.banner` places new `expo.when` and `expo.status` features with the original wording; `ci_conv_expo_landing` swaps in the page's own.
