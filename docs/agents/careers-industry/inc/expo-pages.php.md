# careers-industry/inc/expo-pages.php

The blocks the theme writes for the Illinois Design Expo's pages. The landing page's order when staff convert it, the starting content of its five pages made from blocks, and a one-time addition to an older My Expo page.

The Expo has six pages on the site. The landing page starts life as the theme's own drawn sections, and staff can turn it into ordinary blocks on Appearance › Convert pages. This file decides the order those blocks land in. The other five pages (Exhibitors, Program, For partners, For students and My Expo) are made of blocks from the start, and this file writes the blocks each one starts with.

Page: `/codebase/careers-industry/inc/expo-pages/` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Documented: 11. With facts: 11.

## `ci_b_show_to`

- Id: `careers-industry/inc/expo-pages.php#ci_b_show_to`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_b_show_to` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Wraps some blocks in a group that only one kind of visitor sees, such as students, partners or people who are signed out.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_conv_expo_landing`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Sends:
  - output `a wide constrained group block`: returned markup with the block attribute `ciShowTo` set to `$who`
- Assumes:
  - PURE. `$who` is one of the values in `CI_SHOW_TO`; it is not checked here.
  - "Show to" only hides a group: its blocks are still in the page's HTML, so callers never put a form in two such groups.

## `ci_expo_menu_block`

- Id: `careers-industry/inc/expo-pages.php#ci_expo_menu_block`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_expo_menu_block` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Writes the Expo menu feature in its own wide group, which sits under each Expo page's heading.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert-features.php#ci_b_feature`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_conv_expo_landing`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. An empty `$feature` means a new `expo.menu` feature; the group carries the class `ci-expo-menu-wrap`.

Known quirks:

- **dead-code, open** (`expo-menu-wrap-class-unused`, found batch 2 (Expo)): The Expo menu's group gets the class `ci-expo-menu-wrap`, which nothing in the theme, its stylesheets, its scripts or the tests uses.

  A grep for `ci-expo-menu-wrap` across careers-industry, careers-industry-core and tests finds only this line.

  Evidence: careers-industry/inc/expo-pages.php:32.

## `ci_expo_feature_split`

- Id: `careers-industry/inc/expo-pages.php#ci_expo_feature_split`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_expo_feature_split` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Puts a feature in a section, beside its eyebrow and heading, with the wording the site holds for that feature.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_split`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_conv_expo_landing`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - `$w` is a wording lookup (`ci_pat_wording()` or `ci_conv_wording()`) that takes `( key, 'html' )`; the keys are `Illinois Design Expo|<key> › Eyebrow` and `… › Heading`, defined in `careers-industry/inc/site-text.json`.

## `ci_expo_faq`

- Id: `careers-industry/inc/expo-pages.php#ci_expo_faq`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_expo_faq` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Writes a section of questions that each open to show their answer. The first one starts open.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_details`
  - `careers-industry/inc/convert.php#ci_b_split`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_conv_expo_landing`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. Questions and answers are plain text: both go through `esc_html`. The eyebrow and heading go in as HTML, unescaped.
  - Only the first question starts open.

## `ci_expo_fact`

- Id: `careers-industry/inc/expo-pages.php#ci_expo_fact`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_expo_fact` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Writes one figure for the Recap: a big number, its label in bold, and a line of text under it.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_p`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_expo_recap`
- Assumes:
  - PURE. The three texts are HTML as given: nothing is escaped. Mirrors `fact()` in `tools/patterns.py`.

## `ci_expo_alts`

- Id: `careers-industry/inc/expo-pages.php#ci_expo_alts`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_expo_alts` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Makes placeholder descriptions for a row of photos: "Describe photo 1", "Describe photo 2" and so on.

- Called by:
  - `careers-industry/inc/expo-pages.php#ci_expo_recap`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - PURE. `$n` is at least 1: `range( 1, 0 )` would give `[ 1, 0 ]`.

## `ci_expo_recap`

- Id: `careers-industry/inc/expo-pages.php#ci_expo_recap`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_expo_recap` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Writes the Recap section: last year's photos and three figures, which editors replace with their own.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_b_h`
  - `careers-industry/inc/convert-drawn.php#ci_b_gallery`
  - `careers-industry/inc/expo-pages.php#ci_expo_alts`
  - `careers-industry/inc/convert.php#ci_b_cols`
  - `careers-industry/inc/expo-pages.php#ci_expo_fact`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_conv_expo_landing`
- Assumes:
  - Its wording and figures are fixed here, not in the site's wording: editors change them on the page once it is converted.

## `ci_conv_expo_landing`

- Id: `careers-industry/inc/expo-pages.php#ci_conv_expo_landing`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_conv_expo_landing` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Puts the Expo landing page's blocks in their order once it is converted, adds the parts it doesn't have yet, and keeps any other blocks at the end.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: converting the Expo page gives the landing order with its "Show to" groups; an edited date feature is kept in the hero
- Calls:
  - `careers-industry/inc/convert-features.php#ci_b_feature`
  - `careers-industry/inc/expo-pages.php#ci_expo_feature_split`
  - `careers-industry/inc/expo-pages.php#ci_b_show_to`
  - `careers-industry/inc/expo-pages.php#ci_expo_menu_block`
  - `careers-industry/inc/expo-pages.php#ci_expo_recap`
  - `careers-industry/inc/expo-pages.php#ci_expo_faq`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the landing page's blocks`: returned as a list in landing order, with every block it doesn't place after it
- Assumes:
  - `$from[ $i ]` describes `$out[ $i ]`: a section id, a feature id followed by `*`, or `''` (as `ci_conv_page` builds them).
  - Only the first copy of a landing section or feature is placed. A second copy of a section goes to the end; a second copy of a landing feature is dropped.
  - The banner section, when present, holds new `expo.when` and `expo.status` features (`ci_b_feature`), which the page's own copies replace.

Known quirks:

- **comment-mismatch, open** (`expo-landing-second-copy-dropped`, found batch 2 (Expo)): The docblock says blocks the landing doesn't place stay after it, but a second copy of one of the ten landing features is neither placed nor kept: it is dropped from the converted page.

  In the sorting loop, `$feat[ $f ] = $feat[ $f ] ?? $html;` keeps only the first copy of a landing feature; later copies don't reach `$rest`. A second copy of a landing section, by contrast, falls through to `$rest` and is kept at the end. An editor who placed a feature twice (for example `expo.signup` in two places) loses one on conversion.

  Evidence: careers-industry/inc/expo-pages.php:76-79, 87-93.
- **question, open** (`expo-landing-defaults-say-tba`, found batch 2 (Expo)): The landing page's default wording still says student registration and partner pricing are "[TBA]", while the converted landing puts the live sign-up right after the students section and the Sponsorship Packages and Table Registration right after the employers section.

  The defaults in `site-text.json` (and the same defaults in `expo.js`, which the converter's `expo.students` and `expo.employers` generators read through the wording keys) are "Registration details for students are [TBA]." and "Pricing and registration [TBA].", with a Request a table button that opens the contact form. `ci_conv_expo_landing` places the students section followed by the sign-up feature, and the employers section in one "Show to" group with the Packages feature, followed by Table Registration. Unless staff edit the wording, the page says pricing is to be announced next to the priced packages. Question for the owner: should the defaults change now that these features exist?

  Evidence: careers-industry/inc/site-text.json:2852, 2893; careers-industry/assets/js/sections/expo.js:29, 34, 36; careers-industry/inc/convert-sections.php:158-175; careers-industry/inc/expo-pages.php:112-113, 125-132.

## `ci_page_blocks_for`

- Id: `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_page_blocks_for` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Writes the starting content of one of the Expo's five pages made from blocks: Exhibitors, Program, My Expo, For partners or For students.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: the five pages exist under the Expo, published, with their heading, features and "Show to" groups
- Calls:
  - `careers-industry/inc/pages.php#ci_page_defs`
  - `careers-industry/inc/section-patterns.php#ci_pat_wording`
  - `careers-industry/inc/convert.php#ci_conv_head`
  - `careers-industry/inc/expo-pages.php#ci_expo_menu_block`
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/convert.php#ci_b_p`
  - `careers-industry/inc/convert.php#ci_b_group`
  - `careers-industry/inc/convert-features.php#ci_b_feature`
  - `careers-industry/inc/expo-pages.php#ci_b_show_to`
  - `careers-industry/inc/convert-sections.php#ci_conv_btns`
  - `careers-industry/inc/pages.php#ci_page_url`
  - `careers-industry/inc/convert.php#ci_b_list`
  - `careers-industry/inc/expo-pages.php#ci_expo_my_v2_block`
  - `careers-industry/inc/expo-pages.php#ci_expo_feature_split`
  - `careers-industry/inc/convert.php#ci_b_cols`
  - `careers-industry/inc/convert-drawn.php#ci_b_img`
  - `careers-industry/inc/expo-pages.php#ci_expo_faq`
  - `careers-industry/inc/convert.php#ci_b_h`
  - `careers-industry/inc/convert-drawn.php#ci_b_gallery`
  - `careers-industry/inc/expo-pages.php#ci_expo_alts`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `careers-industry/inc/site-text.json`: the default wording of the feature headings, through `ci_pat_wording`
  - option `ci_pages`: through `ci_page_url`, for the links to other pages (the expected address when the page isn't made yet)
- Sends:
  - output `a new page's content`: returned block markup joined by blank lines; `''` for any view but expo-exhibitors, expo-program, expo-my, expo-partners and expo-students
- Assumes:
  - `ci_create_pages` calls it only for a page it is about to make, so it never writes over a page that exists.

## `ci_expo_my_v2_block`

- Id: `careers-industry/inc/expo-pages.php#ci_expo_my_v2_block`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_expo_my_v2_block` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Writes the Expo Survey or the opt-out feature in its section, with its eyebrow and heading.

- Calls:
  - `careers-industry/inc/convert.php#ci_b_split`
  - `careers-industry/inc/convert-features.php#ci_b_feature`
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_expo_my_v2`
  - `careers-industry/inc/expo-pages.php#ci_page_blocks_for`
- Assumes:
  - `$s` is a key of `CI_EXPO_MY_V2` (`expo.survey` or `expo.optout`).

## `ci_expo_my_v2`

- Id: `careers-industry/inc/expo-pages.php#ci_expo_my_v2`
- Page: `/codebase/careers-industry/inc/expo-pages/#fn-ci_expo_my_v2` (`docs/site/src/content/docs/codebase/careers-industry/inc/expo-pages.mdx`)

Adds the Expo Survey and the opt-out to a My Expo page made before they existed, once. A feature an editor later removes is never put back.

- Runs when:
  - hook `admin_init`: through this file's anonymous function, only when the current user can `edit_theme_options`
  - test `tests/e2e/specs/27-expo-site.spec.js`: the two features come back once, in the dashboard only; an editor's removal sticks
  - test `dev/checks.php`: reads the source: the first line's check, and the option saved autoloaded with `ci_flag`
- Calls:
  - `careers-industry/inc/setup.php#ci_flag`
  - `careers-industry/inc/expo-pages.php#ci_expo_my_v2_block`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_expo_my_v2`: through `ci_flag`: set means it has run
  - option `ci_pages`: the My Expo page's ID, under `expo-my`
  - post `page`: the My Expo page's status and raw `post_content`
- Writes:
  - option `ci_expo_my_v2`: 1, autoloaded, saved before the page and only once the page is published
  - post `page`: the My Expo page's `post_content`, with each missing feature's section added at its end (`wp_update_post`, which keeps a revision)
- Assumes:
  - A feature is on the page when its content holds `"s":"expo.survey"` (or `expo.optout`), as a serialized `ci/section` block writes it.
  - It stops unless `is_admin()` or WP-CLI; its only caller is the `admin_init` hook.

Known quirks:

- **dead-code, open** (`expo-pages-my-v2-wp-cli-unreachable`, found batch 2 (Expo)): Nothing in the repository reaches `ci_expo_my_v2` under WP-CLI, so the `WP_CLI` half of its first line's check never lets it run unless someone calls it by hand (for example with `wp eval`).

  `ci_expo_my_v2` returns unless `is_admin() || ( defined( 'WP_CLI' ) && WP_CLI )`, but its only caller is the anonymous `admin_init` callback at the end of the file (grep finds no other), and WP-CLI does not fire `admin_init`. The check looks copied from `ci_expo_menu_v2` in `menus.php`, where it matters because `ci_create_pages` (which can run under WP-CLI, at `after_switch_theme`) calls it. The docblock says "Only in the dashboard", which is what happens.

  Evidence: careers-industry/inc/expo-pages.php:376-384, 406-413; careers-industry/inc/menus.php:316-319; careers-industry/inc/pages.php:140-143.
