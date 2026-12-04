# careers-industry/inc/menus.php

The header, footer and Expo menus staff edit in Appearance › Menus. The four menu locations, reading a menu as a tree of links, the built-in links used when no menu is set, and making the menus once from the theme's built-in navigation.

The site's header, its footer and the Expo's pages each show a row or panels of links. Staff change those links in the dashboard, under Appearance › Menus, without touching code. This file connects those menus to the theme.

Page: `/codebase/careers-industry/inc/menus/` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Documented: 15. With facts: 15.

## `ci_view_for_page`

- Id: `careers-industry/inc/menus.php#ci_view_for_page`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_view_for_page` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Says which of the theme's views a page is, like `jobs` or `portfolio`, from the list of pages the theme made. Any other page gives empty text.

- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
  - `careers-industry/inc/convert-admin.php#ci_conv_restore`
  - `careers-industry/inc/convert.php#ci_conv_page`
  - `careers-industry/inc/menus.php#ci_menu_tree_build`
  - `careers-industry/inc/pages.php#ci_current_view`
  - `careers-industry/inc/shared-text.php#ci_shared_borrowed_check`
  - `careers-industry/inc/shared-text.php#ci_shared_freeze`
- Reads:
  - option `ci_pages`: view → page id, flipped into page id → view once per request
  - global `static $map`: a `static` variable, built on the first call
- Writes:
  - global `static $map`
- Assumes:
  - A change to `ci_pages` later in the same request is not seen.
  - Returns `''` for a page that isn't one of the theme's views.

## `ci_menu_tree`

- Id: `careers-industry/inc/menus.php#ci_menu_tree`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_menu_tree` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Hands back the menu in a location as a tree of links, remembering each answer for the rest of the request.

- Calls:
  - `careers-industry/inc/menus.php#ci_menu_tree_build`
- Called by:
  - `careers-industry/inc/menus.php#ci_expo_menu_front`
  - `careers-industry/inc/menus.php#ci_footer_columns`
  - `careers-industry/inc/menus.php#ci_footer_elsewhere`
  - `careers-industry/inc/menus.php#ci_header_groups`
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - global `static $memo`: a `static` variable: one answer per location for the request, `null` included
- Writes:
  - global `static $memo`

## `ci_menu_tree_build`

- Id: `careers-industry/inc/menus.php#ci_menu_tree_build`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_menu_tree_build` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Reads the menu in a location from WordPress and turns its flat list of items into a tree: each link with the links under it.

- Calls:
  - `careers-industry/inc/menus.php#ci_view_for_page`
- Called by:
  - `careers-industry/inc/menus.php#ci_menu_tree`
- Reads:
  - option `theme_mods_careers-industry`: the `nav_menu_locations` theme setting, through `get_nav_menu_locations`
  - post `nav_menu_item`: the location's menu's items, through `wp_get_nav_menu_items`
- Assumes:
  - Items come in menu order with each child after its parent, as WordPress gives them; the backwards pass relies on it.
  - A child whose parent isn't in the menu becomes a top-level link. A custom link to the front page gets the view `home`.

## `ci_header_groups`

- Id: `careers-industry/inc/menus.php#ci_header_groups`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_header_groups` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

The header's groups of links: each button's label, the heading in its panel, its links, and its see-all link. From the main menu, or from the built-in navigation when no menu is set.

- Calls:
  - `careers-industry/inc/menus.php#ci_menu_tree`
  - `careers-industry/inc/chrome.php#ci_nav`
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry/inc/chrome.php#ci_render_header`
- Assumes:
  - Only the links directly under a top-level item are used; deeper ones are dropped. The last `see-all` link wins.
  - A group's key is `sanitize_title` of its label, so two labels with the same slug give the same key (and the same panel `id` in `chrome.php`).

Known quirks:

- **bug, open** (`header-groups-duplicate-keys`, found batch 5 (theme PHP)): Two top-level header menu items whose labels make the same slug get the same group key, so chrome.php prints two panels with the same id and the second button's aria-controls points at the first panel.

  The key is `sanitize_title( $t['label'] )` with no check for repeats; `ci_render_header` uses it in `id="ng-…"` and `aria-controls`. The panels still open (site.js finds each through its `.ng` group, not by id), but the HTML is invalid and assistive technology follows the wrong panel.

  Evidence: careers-industry/inc/menus.php:115; careers-industry/inc/chrome.php:88-89; careers-industry/assets/js/site.js:1126.

## `ci_footer_default`

- Id: `careers-industry/inc/menus.php#ci_footer_default`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_footer_default` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

The footer's built-in columns, made from the built-in navigation: one column per group, with a "Ways to partner" link added to Partners.

- Calls:
  - `careers-industry/inc/chrome.php#ci_nav`
- Called by:
  - `careers-industry/inc/menus.php#ci_footer_columns`
  - `careers-industry/inc/menus.php#ci_menus_seed`
- Assumes:
  - PURE apart from `ci_nav`. Inserts `[ 'partners', 'Ways to partner' ]` fourth in the Partners column; leaves out the see-all links and the lines under links.

## `ci_elsewhere_default`

- Id: `careers-industry/inc/menus.php#ci_elsewhere_default`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_elsewhere_default` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

The footer's built-in Elsewhere links: the School of Art & Design, the College of Fine & Applied Arts, and Handshake.

- Called by:
  - `careers-industry/inc/menus.php#ci_footer_elsewhere`
  - `careers-industry/inc/menus.php#ci_menus_seed`
- Assumes:
  - PURE. Three external links: art.illinois.edu, faa.illinois.edu and illinois.joinhandshake.com.

## `ci_footer_columns`

- Id: `careers-industry/inc/menus.php#ci_footer_columns`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_footer_columns` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

The footer's columns of links: from the Footer columns menu, or the built-in columns when no menu is set.

- Calls:
  - `careers-industry/inc/menus.php#ci_menu_tree`
  - `careers-industry/inc/menus.php#ci_footer_default`
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry/inc/chrome.php#ci_render_footer`
- Assumes:
  - Only the links directly under each top-level item are used.

## `ci_footer_elsewhere`

- Id: `careers-industry/inc/menus.php#ci_footer_elsewhere`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_footer_elsewhere` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

The footer's Elsewhere links: from the Footer: Elsewhere links menu, or the built-in three when no menu is set.

- Calls:
  - `careers-industry/inc/menus.php#ci_menu_tree`
  - `careers-industry/inc/menus.php#ci_elsewhere_default`
- Called by:
  - `careers-industry/inc/chrome.php#ci_render_footer`
- Assumes:
  - Only the menu's top-level items are used.

## `ci_is_external`

- Id: `careers-industry/inc/menus.php#ci_is_external`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_is_external` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Says whether a link leaves the site: its address names a different host from the site's own.

- Called by:
  - `careers-industry/inc/chrome.php#ci_render_footer`
  - `careers-industry/inc/chrome.php#ci_render_header`
- Assumes:
  - An address with no host (a path, `#`) is never external. Hosts are compared ignoring case, exactly otherwise, so `www.` and no `www.` differ.

## `ci_menu_add_page_item`

- Id: `careers-industry/inc/menus.php#ci_menu_add_page_item`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_menu_add_page_item` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Adds a link to one of the theme's pages to a menu: a link to the page itself when it is published, or a custom link to its address when it isn't.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's `POST /ci-e2e/v1/expo-menu?do=restore` remakes the Expo menu with it
- Calls:
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry/inc/menus.php#ci_expo_menu_seed`
  - `careers-industry/inc/menus.php#ci_expo_menu_v2`
  - `careers-industry/inc/menus.php#ci_menus_seed`
- Reads:
  - option `ci_pages`
  - post `page`: whether the view's page is published
- Writes:
  - post `nav_menu_item`: a new item, through `wp_update_nav_menu_item`: a page item when the page is published, else a custom link

## `ci_menus_seed`

- Id: `careers-industry/inc/menus.php#ci_menus_seed`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_menus_seed` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Makes the three site menus from the built-in navigation (Main navigation, Footer columns and Footer: Elsewhere) and puts each in its location, for each location that has none.

- Runs when:
  - hook `admin_init`: once: when `ci_menus_seeded` isn't set, the user has `edit_theme_options` and `ci_pages` is set; the flag is set just before
- Calls:
  - `careers-industry/inc/chrome.php#ci_nav`
  - `careers-industry/inc/menus.php#ci_menu_add_page_item`
  - `careers-industry/inc/menus.php#ci_footer_default`
  - `careers-industry/inc/menus.php#ci_elsewhere_default`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `theme_mods_careers-industry`: `nav_menu_locations`
  - other `nav_menu`: whether a menu named Main navigation, Footer columns or Footer: Elsewhere exists
- Writes:
  - other `nav_menu`: the menus Main navigation, Footer columns and Footer: Elsewhere, each only for an empty location and when no menu has that name
  - post `nav_menu_item`
  - option `theme_mods_careers-industry`: `nav_menu_locations`, through `set_theme_mod`, when it made a menu
- Assumes:
  - An existing menu with the same name is not placed in the empty location: the location stays empty and the built-in links show.

Known quirks:

- **question, open** (`menus-seed-existing-menu-unassigned`, found batch 5 (theme PHP)): If a menu named Main navigation, Footer columns or Footer: Elsewhere already exists but isn't in its location, ci_menus_seed makes nothing and leaves the location empty, though the file's header says the menus are created and assigned.

  `$mk` returns 0 when `wp_get_nav_menu_object( $name )` finds a menu, so that branch is skipped and the location is not set; the flag `ci_menus_seeded` is already set, so it never tries again. The header then shows the built-in links from `ci_nav`.

  Evidence: careers-industry/inc/menus.php:187-193, :194, :220, :242, :272; header comment :13-14.

## `ci_expo_menu_seed`

- Id: `careers-industry/inc/menus.php#ci_expo_menu_seed`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_expo_menu_seed` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Makes the Expo menu once all six of the Expo's pages are published, and puts it in the Illinois Design Expo menu location, unless that place already has a menu.

- Runs when:
  - hook `admin_init`: for a user with `edit_theme_options`
- Calls:
  - `careers-industry/inc/menus.php#ci_menu_add_page_item`
  - `careers-industry/inc/setup.php#ci_flag`
- Called by:
  - `careers-industry/inc/pages.php#ci_create_pages`
- Reads:
  - option `ci_expo_menu_seeded`
  - option `ci_pages`
  - post `page`: the six Expo pages must be published
  - option `theme_mods_careers-industry`: `nav_menu_locations`
- Writes:
  - option `ci_expo_menu_seeded`: autoloaded, set once all six pages are published, before the menu is made
  - other `nav_menu`: the menu Expo, unless the location has a menu or one named Expo exists
  - post `nav_menu_item`
  - option `theme_mods_careers-industry`: `nav_menu_locations['ci-expo']`
- Assumes:
  - No dashboard check of its own: through `ci_create_pages` it can run on any request where pages are made.

## `ci_expo_menu_v2`

- Id: `careers-industry/inc/menus.php#ci_expo_menu_v2`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_expo_menu_v2` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Adds the Program and My Expo to an Expo menu made before those pages existed, once, at the end of the menu.

- Runs when:
  - hook `admin_init`: for a user with `edit_theme_options`
  - test `tests/e2e/specs/29-expo-day.spec.js`: an Expo menu made before them gains Program and My Expo once, in the dashboard
- Calls:
  - `careers-industry/inc/menus.php#ci_menu_add_page_item`
  - `careers-industry/inc/setup.php#ci_flag`
- Called by:
  - `careers-industry/inc/pages.php#ci_create_pages`
- Reads:
  - option `ci_expo_menu_v2`
  - option `ci_pages`
  - post `page`: the Program and My Expo pages must be published
  - option `theme_mods_careers-industry`: `nav_menu_locations['ci-expo']`
  - post `nav_menu_item`: the Expo menu's items, any status
- Writes:
  - option `ci_expo_menu_v2`: autoloaded, set once both pages are published
  - post `nav_menu_item`: the Program and My Expo at the end, each only when no item points to its page or its address
- Assumes:
  - Runs only in the dashboard or WP-CLI.

## `ci_expo_menu_wanted`

- Id: `careers-industry/inc/menus.php#ci_expo_menu_wanted`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_expo_menu_wanted` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

Says whether the page being shown might draw the Expo menu feature, so the menu is sent only to pages that need it.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the home page's `window.CI.expoMenu` is null
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - post `the queried post`: its content: the text `"s":"expo.menu"` or any `core/block`

## `ci_expo_menu_front`

- Id: `careers-industry/inc/menus.php#ci_expo_menu_front`
- Page: `/codebase/careers-industry/inc/menus/#fn-ci_expo_menu_front` (`docs/site/src/content/docs/codebase/careers-industry/inc/menus.mdx`)

The Expo menu's links for the Expo menu feature, each with whether it is the page being shown.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the Expo menu's chips on four Expo pages, the current one marked
- Calls:
  - `careers-industry/inc/menus.php#ci_menu_tree`
  - `careers-industry/inc/pages.php#ci_current_view`
  - `careers-industry/inc/setup.php#ci_plain`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - request `HTTP_HOST`: with `REQUEST_URI` and `is_ssl()`, to build this page's address
  - request `REQUEST_URI`
- Sends:
  - output `window.CI.expoMenu`: returned as `[ { url, label, current } ]` or null; `ci_front_data` prints it
- Assumes:
  - Only the menu's top-level items are used.
