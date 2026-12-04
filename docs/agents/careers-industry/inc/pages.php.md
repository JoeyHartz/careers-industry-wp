# careers-industry/inc/pages.php

The list of every page the site needs, their addresses, which page is being shown, and how the theme makes the pages when it is turned on or updated.

The site has a fixed set of its own pages: Home, Jobs & Internships, Resume, Fairs & Events, the Expo's pages and the rest. The theme calls each one a view, a short name like `jobs` or `expo-program`. This file holds the list of views and answers three questions the rest of the theme asks all the time: what is this view's address, which view is this page, and are all the pages there?

Page: `/codebase/careers-industry/inc/pages/` (`docs/site/src/content/docs/codebase/careers-industry/inc/pages.mdx`)

Documented: 5. With facts: 5.

## `ci_page_defs`

- Id: `careers-industry/inc/pages.php#ci_page_defs`
- Page: `/codebase/careers-industry/inc/pages/#fn-ci_page_defs` (`docs/site/src/content/docs/codebase/careers-industry/inc/pages.mdx`)

The list of every page the site needs, by view: its title, a short summary, the last part of its address, the page it sits under, and whether it starts as ordinary blocks.

- Runs when:
  - test `dev/checks.php`: lifted and run by the `page path` checks and the check that the five Expo pages are block pages under the Expo
  - hook `init`: an anonymous function in this file, priority 30: compares its views with `ci_pages`
  - hook `enqueue_block_editor_assets`: an anonymous function in `inc/sections.php`: every view's address and each page's title for the editor
  - filter `ci_editor_data`: an anonymous function in `inc/shared-text.php`: the names of the pages that show shared wording
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
  - `careers-industry/inc/pages.php#ci_create_pages`
  - `careers-industry/inc/pages.php#ci_page_url`
  - `careers-industry/inc/section-patterns.php#ci_section_patterns`
  - `careers-industry/inc/setup.php#ci_front_data`
  - `dev/wp_shim.php#get_the_excerpt`
  - `dev/wp_shim.php#get_the_title`
- Assumes:
  - PURE. Keyed by view; each entry is `[ title, lede, slug, parent view, 'blocks'? ]`. The lede becomes the new page's excerpt.
  - A parent view is always defined earlier in the list or not at all; `ci_page_path` stops at a view it doesn't know.
  - An entry with `'blocks'` starts as ordinary blocks (`ci_page_blocks_for`); every other starts as the view's sections.

## `ci_page_path`

- Id: `careers-industry/inc/pages.php#ci_page_path`
- Page: `/codebase/careers-industry/inc/pages/#fn-ci_page_path` (`docs/site/src/content/docs/codebase/careers-industry/inc/pages.mdx`)

Works out a view's address from the list, through every page above it, like `events/illinois-design-expo/exhibitors`.

- Runs when:
  - test `dev/checks.php`: lifted and run: `expo-exhibitors` gives `events/illinois-design-expo/exhibitors`, `jobs` gives `jobs`, an unknown view gives `''`, and a loop stops
- Called by:
  - `careers-industry/inc/pages.php#ci_create_pages`
  - `careers-industry/inc/pages.php#ci_page_url`
- Assumes:
  - PURE. It reads only `$defs`: the expected path from the definitions, not where the pages are now.
  - A view seen twice stops the walk, so a loop of parents can't run forever.

## `ci_page_url`

- Id: `careers-industry/inc/pages.php#ci_page_url`
- Page: `/codebase/careers-industry/inc/pages/#fn-ci_page_url` (`docs/site/src/content/docs/codebase/careers-industry/inc/pages.mdx`)

Gives the address of a view's page: the real page's address when it is published (WordPress's word for a page anyone can see), or the address it should have when it isn't.

- Runs when:
  - hook `enqueue_block_editor_assets`: an anonymous function in `inc/sections.php`: every view's address for the editor
- Calls:
  - `careers-industry/inc/pages.php#ci_page_defs`
  - `careers-industry/inc/pages.php#ci_page_path`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_mail_decision`
  - `careers-industry-core/inc/accounts/external.php#cic_join_url`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
  - `careers-industry-core/inc/accounts/signin.php#cic_signin_url`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_decide`
  - `careers-industry-core/inc/advising.php#cic_adv_book_url`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry/inc/blocks.php#ci_render_page_area`
  - `careers-industry/inc/chrome.php#ci_account_button`
  - `careers-industry/inc/convert.php#ci_conv_inquire`
  - `careers-industry/inc/convert.php#ci_conv_url`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
  - `careers-industry/inc/menus.php#ci_footer_columns`
  - `careers-industry/inc/menus.php#ci_header_groups`
  - `careers-industry/inc/menus.php#ci_menu_add_page_item`
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - option `ci_pages`: view => page ID, saved by `ci_create_pages`
  - post `page`: the page's status and permalink
  - global `$cache`: a `static` variable: each view's address, kept for the rest of the request
- Writes:
  - global `$cache`
- Assumes:
  - Only a page with the status `publish` counts: a draft, private or missing page gives the expected address from the definitions, which may not exist yet.
  - An unknown view gives the home page's address, and that answer is not kept.
  - The answer is kept for the request, so a page moved later in the same request keeps its old address until the next one.

## `ci_current_view`

- Id: `careers-industry/inc/pages.php#ci_current_view`
- Page: `/codebase/careers-industry/inc/pages/#fn-ci_current_view` (`docs/site/src/content/docs/codebase/careers-industry/inc/pages.mdx`)

Says which of the site's views the page being shown is, like `jobs`, or an empty string for any other page.

- Runs when:
  - hook `wp_enqueue_scripts`: an anonymous function in `inc/setup.php`: the QR, Career Interests and account scripts and Turnstile
  - hook `wp_head`: an anonymous function in `inc/setup.php`, priority 2: the home page's italic font preload
  - hook `template_redirect`: an anonymous function in `inc/setup.php`: no-cache headers on the account, Sign In and Create an Account pages
  - filter `ci_front_data`: an anonymous function in `inc/sections.php`: `view` in `window.CI`
- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`
  - `careers-industry/inc/menus.php#ci_view_for_page`
- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
  - `careers-industry/inc/chrome.php#ci_account_button`
  - `careers-industry/inc/chrome.php#ci_render_header`
  - `careers-industry/inc/menus.php#ci_expo_menu_front`
  - `careers-industry/inc/sections.php#ci_section_files`
  - `careers-industry/inc/setup.php#ci_front_data`
  - `careers-industry/inc/setup.php#ci_needs_guides`
- Reads:
  - post `page`: the queried post, and its `post_content` for an old `wp:ci/view` block
  - option `ci_pages`: through `ci_view_for_page`
- Assumes:
  - The front page is always `home`, whatever page it is.
  - Any request for a Pathway's or an Industry's own page (`cic_pp_requested()['kind']` not empty) gives `''`, so no section script draws over the server's page.
  - A page recorded in `ci_pages` answers its view; otherwise the first `wp:ci/view` block's `view` attribute; otherwise `''`. Archives and other lists give `''`.

## `ci_create_pages`

- Id: `careers-industry/inc/pages.php#ci_create_pages`
- Page: `/codebase/careers-industry/inc/pages/#fn-ci_create_pages` (`docs/site/src/content/docs/codebase/careers-industry/inc/pages.mdx`)

Makes every page in the list that is missing, records them in `ci_pages`, and sets the Home page as the front page. On a fresh site it also sets addresses by name, the site's name and tagline, and the Chicago time zone.

- Runs when:
  - hook `after_switch_theme`: when the theme is activated
  - hook `init`: an anonymous function in this file, priority 30: once per theme version (`ci_pages_v`), and only when `ci_pages` is set but lacks a view `ci_page_defs()` now lists
  - cli `wp eval 'ci_create_pages();'`: `tests/e2e/setup.sh`, after activating the theme
- Calls:
  - `careers-industry/inc/pages.php#ci_page_defs`
  - `careers-industry/inc/pages.php#ci_page_path`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
  - `careers-industry/inc/sections.php#ci_view_to_sections`
  - `careers-industry/inc/menus.php#ci_expo_menu_seed`
  - `careers-industry/inc/menus.php#ci_expo_menu_v2`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_pages`
  - post `page`: each recorded page (is it there and not in the Trash?), a page already at the expected path, and `sample-page`
  - option `permalink_structure`
  - option `blogname`
  - option `blogdescription`
  - option `timezone_string`
- Writes:
  - post `page`: a page with the status `publish` for each missing view (title, slug, parent, excerpt, menu order and content); WordPress's default Sample Page goes to the Trash when it is untouched
  - option `ci_pages`: view => page ID, including pages it found already at their path
  - option `show_on_front`: `page`, whenever there is a Home page
  - option `page_on_front`: the Home page's ID, whenever there is one
  - option `permalink_structure`: `/%postname%/`, only when none is set
  - option `blogname`: `Careers & Industry`, only when it is empty or WordPress's default
  - option `blogdescription`: only when it is empty or WordPress's default tagline
  - option `timezone_string`: `America/Chicago`, only when it is empty
  - option `rewrite_rules`: rebuilt by `flush_rewrite_rules()`
- Assumes:
  - It never changes a page it already recorded, unless that page is gone or in the Trash; then it adopts a page at the expected path, or makes a new one.
  - Parents are made before children: definitions are sorted by the number of `/` in their path.
  - New content is passed through `wp_slash`, because `wp_insert_post` unslashes it.
  - The Sample Page is trashed only when it holds no `wp:ci/` block, its author is user 1 and it was never edited.

Known quirks:

- **text-mismatch, open** (`theme-readme-page-count-and-settings`, found batch 5 (theme PHP)): careers-industry/README.md says "Activation creates all 19 pages", that it "sets permalinks to Post name and the time zone to Chicago", and that "Every page starts out made of Careers & Industry section blocks"; `ci_page_defs` lists 27 views, `ci_create_pages` sets the permalink structure and time zone only when none is set, and the five Expo pages start as ordinary blocks.

  Evidence: careers-industry/README.md:17 and :29; careers-industry/inc/pages.php:14-43 (27 entries, the five expo-* ending in 'blocks'), :132 (`'blocks' === ( $d[4] ?? '' ) ? ci_page_blocks_for( $view )`), :148-150 (`if ( ! get_option( 'permalink_structure' ) )`), :157-159 (`if ( get_option( 'timezone_string' ) === '' )`).
- **question, open** (`create-pages-resets-front-page`, found batch 5 (theme PHP)): Every run of `ci_create_pages` sets `show_on_front` and `page_on_front` back to the Home page, and the `init` function runs it after any theme update that adds a view, so a front page staff chose in Settings › Reading is reset by such an update. Is that intended?

  Evidence: careers-industry/inc/pages.php:144-147 (unconditional `update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $ids['home'] );`, unlike the permalink, name, tagline and time zone settings after it); pages.php:169-182 (init, priority 30: runs `ci_create_pages()` when `ci_pages_v` differs from CI_THEME_VERSION and a view is missing from `ci_pages`).
