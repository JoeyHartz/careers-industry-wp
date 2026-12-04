# careers-industry/inc/blocks.php

The theme's own blocks. The site header and footer, the old one-piece page block, and the Page content block that decides how each kind of page is drawn, from a page made of sections to a news archive.

Every template of the theme holds the same three things: the header part, the page's main area, and the footer part. The main area is a block of the theme's own, and each part holds one more: the site header or the site footer. This file registers those three blocks, and one older one, in a "Careers & Industry" group of the block list.

Page: `/codebase/careers-industry/inc/blocks/` (`docs/site/src/content/docs/codebase/careers-industry/inc/blocks.mdx`)

Documented: 4. With facts: 4.

## `ci_render_view`

- Id: `careers-industry/inc/blocks.php#ci_render_view`
- Page: `/codebase/careers-industry/inc/blocks/#fn-ci_render_view` (`docs/site/src/content/docs/codebase/careers-industry/inc/blocks.mdx`)

Draws the main area of a page that `site.js` draws whole: an empty `<main>` marked with the page's view, holding the page's snapshot when there is one, or else a message for browsers without JavaScript.

- Runs when:
  - block `ci/view`: the render callback, registered at `init` by this file's anonymous function: the account, Sign In and Create an Account pages still hold this block
- Calls:
  - `careers-industry/inc/setup.php#ci_plain`
  - `careers-industry/inc/snapshot.php#ci_snapshot_html`
- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
- Reads:
  - post `page`: the current page's title and excerpt
  - post `ci_snap`: the page's snapshot, through `ci_snapshot_html`, on a single page
- Writes:
  - global `$GLOBALS['ci_view_rendered']`: the view drawn, read by `ci_render_page_area`
- Sends:
  - output `<main id="view" class="ci-view" data-view="…" tabindex="-1">`: returned, not printed: holding the page's snapshot (with `data-snapshot="1"`) or a `<noscript>` heading, intro and "This page needs JavaScript turned on."
- Assumes:
  - `site.js` draws the view named in `data-view` into the `<main>`, replacing whatever the server put there.
  - A view name is cleaned with `sanitize_key`, and an empty one becomes `home`.

## `ci_has_h1_block`

- Id: `careers-industry/inc/blocks.php#ci_has_h1_block`
- Page: `/codebase/careers-industry/inc/blocks/#fn-ci_has_h1_block` (`docs/site/src/content/docs/codebase/careers-industry/inc/blocks.mdx`)

Says whether a list of blocks, or any block inside them, is a Heading block set to H1, the page's own main heading.

- Calls:
  - `careers-industry/inc/blocks.php#ci_has_h1_block`
- Called by:
  - `careers-industry/inc/blocks.php#ci_has_h1_block`
  - `careers-industry/inc/blocks.php#ci_render_page_area`
- Assumes:
  - PURE. Takes parsed blocks (`parse_blocks`). A Heading block with no `level` setting counts as level 2, WordPress's default.
  - It looks inside every block's inner blocks, at any depth, but not inside patterns or template parts the blocks only refer to.

## `ci_phead`

- Id: `careers-industry/inc/blocks.php#ci_phead`
- Page: `/codebase/careers-industry/inc/blocks/#fn-ci_phead` (`docs/site/src/content/docs/codebase/careers-industry/inc/blocks.mdx`)

Writes the site's page heading: a "Home / title" trail, an optional small line above the title, the title as the page's `<h1>`, and an optional intro under it.

- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
  - `careers-industry/inc/event-page.php#ci_render_event`
- Reads:
  - option `home`: the home page's address, through `home_url`
- Sends:
  - output `<section class="wrap phead">`: returned, not printed: a Home / title trail, the eyebrow if any, the `<h1>` and the intro if any, all escaped

## `ci_render_page_area`

- Id: `careers-industry/inc/blocks.php#ci_render_page_area`
- Page: `/codebase/careers-industry/inc/blocks/#fn-ci_render_page_area` (`docs/site/src/content/docs/codebase/careers-industry/inc/blocks.mdx`)

Draws the main area of every page: it works out what kind of page was asked for and hands it to the right code, or draws it itself.

- Runs when:
  - block `ci/page`: the render callback, registered at `init` by this file's anonymous function; the block is the main area of every template
  - test `tests/e2e/specs/12-blocks.spec.js`: "a page with its own H1 heading gets no page heading from the theme; one without gets the title, never the excerpt"
  - test `dev/checks.php`: reads this file as text: an Event goes to `ci_render_event` before any snapshot or section branch
- Calls:
  - `careers-industry/inc/blocks.php#ci_phead`
  - `careers-industry/inc/site-text.php#ci_t`
  - `careers-industry/inc/pages.php#ci_page_url`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`
  - `careers-industry/inc/pathway-page.php#ci_render_pathway_page`
  - `careers-industry/inc/event-page.php#ci_render_event`
  - `careers-industry/inc/sections.php#ci_is_section_page`
  - `careers-industry/inc/pages.php#ci_current_view`
  - `careers-industry/inc/blocks.php#ci_render_view`
  - `careers-industry/inc/blocks.php#ci_has_h1_block`
  - `careers-industry/inc/setup.php#ci_plain`
  - `careers-industry/inc/menus.php#ci_view_for_page`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the main query`: whether this is a 404, a single post or page, the front page, the blog or an archive, and the queried post
  - post `page`: the queried page's content (for its blocks), title, parent's title and excerpt; also a news `post` or a `ci_event`
  - post `post`: on the blog and archives, each post in the main query
  - option `ci_site_text`: through `ci_t`: the not-found page's wording
  - global `$GLOBALS['ci_view_rendered']`: set by `ci_render_view` when the page's `ci/view` block drew
- Writes:
  - global `$GLOBALS['ci_native_render']`: true while the page's content is drawn, then false: section blocks then print a place for `site.js`
- Sends:
  - output `<main id="view" …>`: returned, not printed: `ci-generic` for the not-found page and archives, `ci-native` for a page or post built from blocks, or what `ci_render_view`, `ci_render_event` or `ci_render_pathway_page` hand back
- Assumes:
  - Content and titles reach the page through WordPress's own filters (`the_content`, `do_blocks`) or are escaped here; `get_the_posts_pagination()` is WordPress's own HTML.
