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

Known quirks:

- **bug, open** (`site-css-title-weights-not-light`, found batch 7 (theme styles, data, templates and patterns)): The title weight rules contradict their comment: every h1, h2 and h3 inside `main#view`, the large titles included (`.hero h1`, `.phead h1`, `.band h2`, `.start h2`, `.pw-h h2`, `.done h2`…), ends up weight 500, not light (300).

  `site.css` has no units, so this note sits on the function that prints `main#view`. Both rules use `!important`, so specificity decides. `#view :is(h1, h2, h3):not(.rd-page *)` is (1,1,1); `:is(.hero h1, .phead h1, …, .meter .pnum, .filters .big-count, …)` takes its most specific argument, (0,2,0). So the 500 rule wins for every heading drawn in `#view` (`ci_render_view`, `ci_render_page_area`, `event-page.php` and `pathway-page.php` all print `<main id="view">`). Only the non-heading items in the second list (`.nu-d`, `.meter .pnum`, `.tile .num`, `.ev .day`, `.xh-t`, `.xn`, `.marquee span`…) get 300. The comment at site.css:746 says large titles are light.

  Evidence: careers-industry/assets/css/site.css:746-751; `<main id="view"` in inc/blocks.php:119,121,146,188,191, inc/event-page.php:83,86,89, inc/pathway-page.php:77.
- **dead-code, open** (`site-css-inner-weight-rules-overridden`, found batch 7 (theme styles, data, templates and patterns)): The late `font-weight: inherit !important` rules for `.ln.b`/`.ln.i` and for i, b, em and strong inside titles always override earlier weight declarations, so those declarations never take effect.

  Overridden: `.ln.b { font-weight: 800 }` (311), `.ln.i { … font-weight: 500 }` (312), `.band h2 b { font-weight: 800 }` (385), `.ci-hero h1 strong { font-weight: 800 }` (470), and the italic weights `.xh-t i` (182), `.school h2 i` (201), `.path-aside h2 i` (357), `.dates-head h2 i` (402), `.start h2 i` (415), `.split > aside h2 i` (459), `.ci-hero h1 em` (471), `.ci-dates-head h2 :is(i, em)` (476) and `.done h2 i` (655). This may be meant (the 'one weight throughout' comment), but the dead declarations mislead. Attached to the function that prints `#view` because `site.css` has no units.

  Evidence: careers-industry/assets/css/site.css:752 `.ln.b, .ln.i { font-weight: inherit !important; }` and :753 `:is(h1, h2, h3, .xh-t, .nu-t, .wt, .pd-title) :is(i, b, em, strong) { font-weight: inherit !important; }`.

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

Known quirks:

- **question, open** (`photo-hero-h2-gets-site-heading`, found batch 7 (theme styles, data, templates and patterns)): The comment in `ci_render_page_area` (and docs/editing.md) gives "a photo hero's" heading as an example of an H1 that replaces the site's page heading, but the theme's own Photo hero pattern uses an H2, so a page started from it gets the site's heading drawn above the hero.

  `$own_head` is true only for a Breadcrumbs block, a Title block, an H1 Heading block (`ci_has_h1_block`) or the front page. `careers-industry/patterns/photo-hero.php`'s heading has no `level` attribute (H2), and the pattern has `Block Types: core/post-content`, so WordPress offers it as a way to start a page. tests/e2e/specs/12-blocks.spec.js shows a photo-hero cover with an H2 gets `wrap phead`. Either the pattern's heading should be level 1, or the example means a hero staff set to H1 themselves.

  Evidence: careers-industry/inc/blocks.php:171-175 (comment and $own_head); careers-industry/inc/blocks.php:125-135 (ci_has_h1_block checks level 1); careers-industry/patterns/photo-hero.php:9 (Block Types: core/post-content), :15-16 (wp:heading without level, <h2>); tools/patterns.py:167 (h(...,2,'display')); docs/editing.md:20; tests/e2e/specs/12-blocks.spec.js:92-110.
- **question, open** (`search-results-headed-archives`, found batch 7 (theme styles, data, templates and patterns)): A search results page (e.g. `/?s=resume`, drawn with `templates/index.html`) is headed "Archives": the list branch titles every non-home list with `get_the_archive_title()`, which has no case for search, so it returns WordPress's default "Archives".

  The list branch builds its heading as `is_home() ? 'News' : wp_strip_all_tags( get_the_archive_title() )`. WordPress's `get_the_archive_title()` checks category, tag, author, date, post-format, post type archive and taxonomy, and otherwise returns its default "Archives"; it never checks `is_search()`. Nothing in the theme or plugin handles search (no `search.html`), so WordPress's built-in search at `?s=` reaches this branch.

  Evidence: careers-industry/inc/blocks.php:191; `grep -rn 'is_search\|search_template\|get_the_archive_title\|archive_title' careers-industry careers-industry-core` finds only this line.
