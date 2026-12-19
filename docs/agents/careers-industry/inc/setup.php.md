# careers-industry/inc/setup.php

How the theme gets each page ready before anything is drawn. It adds the styles, fonts and scripts, hands the site's script its facts as window.CI, sets light or dark before the first paint, and writes the page's description for search results.

Before a page reaches a visitor, its `<head>` must say which styles, fonts and scripts to load, and the site's script needs facts to draw with: the pages' addresses, the jobs, the Events, who is signed in. This file does that preparation for every page of the theme.

Page: `/codebase/careers-industry/inc/setup/` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Documented: 10. With facts: 10.

## `ci_local_inter_css`

- Id: `careers-industry/inc/setup.php#ci_local_inter_css`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_local_inter_css` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Writes the CSS rules that tell the browser where the theme's own copy of the Inter Tight font is, one rule for the upright letters and one for the italic.

- Runs when:
  - hook `wp_enqueue_scripts`: an anonymous function in this file, when `ci_has_local_inter()`: added inline after the `ci-fonts` stylesheet
  - hook `enqueue_block_assets`: an anonymous function in `inc/sections.php`, in the dashboard, when `ci_has_local_inter()`: added inline after `ci-fonts` in the editor's canvas
  - hook `enqueue_block_editor_assets`: an anonymous function in `inc/sections.php`: `fontCss` in `window.CI_ED`, for the editor's previews
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
- Reads:
  - file `careers-industry/assets/fonts/InterTight-Variable.woff2`: and `InterTight-Italic-Variable.woff2`, and a `.ttf` of either: whether each is there
  - global `CI_THEME_DIR`: and `CI_THEME_URI` (functions.php)
- Sends:
  - output `@font-face{font-family:"Inter Tight";…}`: returned, not printed: one rule for the upright and one for the italic files that exist, weights 400 to 800, `font-display:swap`
- Assumes:
  - The files carry weights 400 to 800 (`tools/fonts/build.py`); nothing checks.
  - A style with no file gets no rule, and the result is `''` when neither has one.

Known quirks:

- **comment-mismatch, open** (`inter-font-comment-says-see-readme`, found batch 5 (theme PHP)): The comment above `ci_local_inter_css` says Inter Tight is "self-hosted if you add the files to assets/fonts/ (see README), otherwise Google Fonts", but the theme ships the files in assets/fonts/ and the theme README says nothing about fonts (docs/developing.md covers them).

  Evidence: careers-industry/inc/setup.php:20; careers-industry/assets/fonts/InterTight-Variable.woff2 and InterTight-Italic-Variable.woff2 are tracked; careers-industry/README.md has no mention of fonts; docs/developing/site-building.md:61 ("Both fonts are self-hosted ... Nothing loads from Google Fonts").

## `ci_tokens_css`

- Id: `careers-industry/inc/setup.php#ci_tokens_css`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_tokens_css` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Reads the theme's design tokens, the named colors and sizes every stylesheet uses, so they can be printed straight into the page.

- Runs when:
  - hook `wp_enqueue_scripts`: an anonymous function in this file: added inline after the `ci-fonts` stylesheet
  - hook `enqueue_block_assets`: an anonymous function in `inc/sections.php`, in the dashboard only (the editor's canvas)
  - hook `enqueue_block_editor_assets`: an anonymous function in `inc/sections.php`: inline after `ci-editor-panel`
- Calls:
  - `careers-industry/inc/setup.php#ci_asset`
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
- Reads:
  - file `careers-industry/assets/css/tokens.css`: or `tokens.min.css` when `ci_asset` picks it
  - global `$css`: a `static` variable: the text, read once per request
- Writes:
  - global `$css`
- Assumes:
  - A file that can't be read gives `''` (the `@` hides the warning), and the site then has no design tokens.

## `ci_has_local_inter`

- Id: `careers-industry/inc/setup.php#ci_has_local_inter`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_has_local_inter` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Says whether the theme has its own copy of the Inter Tight font.

- Runs when:
  - hook `wp_enqueue_scripts`: an anonymous function in this file: Google Fonts only without it, the inline `@font-face` only with it
  - hook `wp_head`: an anonymous function in this file, priority 2: preload the text font, or connect early to Google Fonts
  - hook `enqueue_block_assets`: an anonymous function in `inc/sections.php`, in the dashboard
  - hook `enqueue_block_editor_assets`: an anonymous function in `inc/sections.php`
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
- Reads:
  - file `careers-industry/assets/fonts/InterTight-Variable.woff2`: or `InterTight-Variable.ttf`: whether either is there
- Assumes:
  - Only the upright file is looked for: the italic one is assumed to come with it.

## `ci_asset`

- Id: `careers-industry/inc/setup.php#ci_asset`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_asset` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Gives a theme file's address and a version for it. It picks the smaller, minified copy when there is one.

- Runs when:
  - hook `wp_enqueue_scripts`: an anonymous function in this file, for every stylesheet and script it adds; also in `inc/block-styles.php`
  - hook `init`: anonymous functions in `inc/sections.php` and `inc/blocks.php`, which register the section and editor scripts
  - hook `enqueue_block_assets`: anonymous functions in `inc/sections.php`, `inc/block-styles.php` and `inc/parts.php`
  - hook `enqueue_block_editor_assets`: anonymous functions in `inc/sections.php` and `inc/block-styles.php`
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
  - `careers-industry/inc/setup.php#ci_tokens_css`
  - `careers-industry/inc/setup.php#ci_tour_front`
- Reads:
  - file `careers-industry/<rel>`: whether the `.min.js` or `.min.css` copy exists, and the chosen file's last-modified time
  - global `SCRIPT_DEBUG`: a constant in wp-config.php: when on, the original file is always used
  - global `CI_THEME_VERSION`: and `CI_THEME_DIR`, `CI_THEME_URI` (functions.php)
- Assumes:
  - `$rel` is a path inside the theme, like `assets/js/site.js`. Only a name ending in `.js` or `.css` can have a minified copy.
  - It answers `[ address, version ]`, the version being the theme's version, a dot, and the file's last-modified time (`0` when it can't be read), so a changed file gets a new address and browsers fetch it again.
  - The `.min` copies are made by `tools/build-assets.sh` for a release and are not in the repository (`.gitignore`), so a checkout of the repository uses the originals.

Known quirks:

- **question, open** (`editor-card-styled-twice`, found batch 7 (theme styles, data, templates and patterns)): `editor.css` and `editor-canvas.css` style `.ci-ed-card` two different ways, and both reach the editor canvas. `editor.css` gives a 2px solid navy border, 16px radius, Inter Tight font, an orange `.k` label and a Fraunces h3. `editor-canvas.css` gives a 1px dashed `--mist` border, 10px radius and a smaller slate `.k` label in `var(--sans)`. Which wins depends on how WordPress rewrites `add_editor_style` selectors and on load order.

  CSS files have no units, and the two files are loaded by anonymous callbacks, so this note sits on `ci_asset`, which gives `editor-canvas.css` its address. The owner should decide which look is meant and remove the other.

  Evidence: editor.css:3-6 (loaded with add_editor_style in setup.php:14); editor-canvas.css:29-31 (enqueued at enqueue_block_assets in sections.php:576). editor.js:992 and 1007 draw .ci-ed-card.
- **comment-mismatch, open** (`editor-canvas-css-comment-too-narrow`, found batch 7 (theme styles, data, templates and patterns)): `editor-canvas.css`'s opening comment says it 'only turns off entrance animations and shows what can be edited'. The file also lays out the guides for editing, hides the editor's own title box on section pages, and draws the 'Show to' tag on groups.

  CSS files have no units, and the file is loaded by an anonymous callback in `sections.php`, so this note sits on `ci_asset`, which gives it its address.

  Evidence: editor-canvas.css:1-2 (the comment); 21-31 and 34-36 (guide layout, .ci-step-proc, .ci-ed-card, .ci-rg-bar); 33 (hides .editor-visual-editor__post-title-wrapper); 38-39 (.ci-show-to and ::before).

## `ci_tour_front`

- Id: `careers-industry/inc/setup.php#ci_tour_front`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_tour_front` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

The Site tour's data for the person signed in, which the page gets as `CI.tour`: the plugin's role, stops and offer, plus the address of the tour's stylesheet. `null` when there is no tour.

- Calls:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_front`
  - `careers-industry/inc/setup.php#ci_asset`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Sends:
  - other `CI.tour`: returned to `ci_front_data`: `role`, `stops`, `offer` and `css`, or `null`
- Assumes:
  - It is worked out once per request (a `static` variable), so the enqueue and `ci_front_data` see the same answer.
  - `null` when signed out, without the plugin, or for an account with no tour.

Known quirks:

- **comment-mismatch, open** (`tour-front-comment-says-enqueue-asks`, found Site tour phase 1 (docs close-out)): The docblock says ci_tour_front() is "worked out once per request: the enqueue and ci_front_data() both ask", but only ci_front_data() calls it; the enqueue reads the `tour` key of ci_front_data()'s answer instead.

  The `static` cache is harmless, but it is not shared by two callers as the comment says. The enqueue's own comment gives the real design: the script is decided from the data the page gets, so a filter that takes `CI.tour` off takes the script too.

  Evidence: `grep -rn ci_tour_front careers-industry careers-industry-core` finds only its definition and the call in ci_front_data(); the `wp_enqueue_scripts` closure in setup.php tests `! empty( $front['tour'] )`.

## `ci_front_data`

- Id: `careers-industry/inc/setup.php#ci_front_data`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_front_data` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Gathers everything the site's script needs to draw a page: every page's address, the REST API's address, the Quick find list, and the live facts from the plugin that this page shows. The theme prints it as `window.CI`.

- Runs when:
  - hook `wp_enqueue_scripts`: an anonymous function in this file: printed before `site.js` as `window.CI = …`
  - test `dev/checks.php`: reads its code: only the site data of the page's section files (P2), the REST nonce only for someone signed in (Q9), the folded Event list and the Site calendar's address
- Calls:
  - `careers-industry/inc/pages.php#ci_page_defs`
  - `careers-industry/inc/pages.php#ci_page_url`
  - `careers-industry/inc/menus.php#ci_menu_tree`
  - `careers-industry/inc/setup.php#ci_plain`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_front`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front`
  - `careers-industry/inc/menus.php#ci_expo_menu_wanted`
  - `careers-industry/inc/menus.php#ci_expo_menu_front`
  - `careers-industry-core/inc/site-data.php#cic_site_data`
  - `careers-industry/inc/sections.php#ci_site_keys`
  - `careers-industry/inc/sections.php#ci_section_files`
  - `careers-industry-core/inc/jobs.php#cic_jobs_feed_url`
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/accounts/signin.php#cic_acct_front`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
  - `careers-industry/inc/setup.php#ci_tour_front`
  - `careers-industry/inc/pages.php#ci_current_view`
  - `careers-industry/inc/sections.php#ci_is_section_page`
  - `careers-industry-core/inc/events.php#cic_events_for_lists`
  - `careers-industry-core/inc/events.php#cic_events_for_site`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_url`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_pages`: to load every page's record in one query before their addresses are asked for
  - post `page`: the queried page's title, excerpt and blocks
- Sends:
  - event `ci_front_data`: a filter on the finished array: `inc/sections.php`, `inc/shared-text.php`, `inc/guide-layout.php` and `inc/snapshot.php` add to it, and the plugin's `coming-soon.php` (priority 100) trims it for someone not let in while Coming Soon mode is on
- Assumes:
  - Its answer is printed into the page's HTML, so any page cache keeps it: the REST nonce is added only for someone signed in, and `me` (from `cic_me_front`) is the signed-in person's own data.
  - `routes` has every view in `ci_page_defs()`, plus `outcomes` as another name for `pathways`.
  - `palPages`, Quick find's list, is set only when a menu is assigned to the header's location; each address appears once, Home first.
  - Without the Core plugin (`cic_site_data` missing) there is no `site`, `events` or account data, and `rest` is removed.
  - `events`, `calendar` and `revs` are added only on the views that list Events (home, events, the five Event Type pages, expo, alumni), or on a page built from blocks that holds a section block.
  - `tour` is set only when `ci_tour_front()` gives an array: signed in, with the plugin, and an account the plugin gives a Site tour (an Approved student, never an Administrator or while one acts as them). `cic_soon_front_keys()` doesn't list `tour`, so Coming Soon mode would take it off for someone not let in; an Approved account is always let in, so today that never happens to a student.

## `ci_meta_description`

- Id: `careers-industry/inc/setup.php#ci_meta_description`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_meta_description` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Writes the short description search results and link previews show for the page, at most 160 characters.

- Runs when:
  - hook `wp_head`: an anonymous function in this file, priority 1, printed as `<meta name="description">`; skipped when Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework is active (their version constant is defined)
  - test `tests/e2e/specs/09-editing.spec.js`: a page's Search snippet is its description; its intro is not
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: a Pathway's and an Industry's own page
  - test `dev/checks.php`: reads its code: no Event description while the Event's password form shows (S2)
- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
  - `careers-industry-core/inc/events/store.php#cic_event_password_shown`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry/inc/setup.php#ci_plain`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `_ci_snippet`: the page's Search snippet
  - post `ci_event`: the Event's description, through `cic_event_view`
  - post `post`: a news post's excerpt
  - option `blogdescription`: the site's tagline, through `get_bloginfo( 'description' )`
- Assumes:
  - Its order: a Pathway's or Industry's own page (its summary, or an Industry's one-line description); the Search snippet; an Event's description (not behind its password form), cut to 155 characters; a news post's excerpt; the tagline; and last a fixed sentence about the site.
  - A page's excerpt is never used: a page without a Search snippet gets the tagline.
  - Spaces and line breaks become single spaces; anything over 160 characters is cut to 157 and ends in `…`.

Known quirks:

- **text-mismatch, open** (`theme-readme-excerpt-for-search`, found batch 5 (theme PHP)): careers-industry/README.md says a page's excerpt is used "for search results and link previews" unless a Search snippet is set, but `ci_meta_description` never uses a page's excerpt (since 1.46.0): a page without a Search snippet gets the site's tagline.

  Evidence: careers-industry/README.md:31; careers-industry/inc/setup.php:327-341 (snippet, Pathway/Industry, Event description, `is_singular( 'post' ) && has_excerpt()` only for news posts, else `get_bloginfo( 'description' )`); inc/snippet.php:2-5; tests/e2e/specs/09-editing.spec.js:98-105.
- **comment-mismatch, open** (`meta-description-comment-stale`, found batch 5 (theme PHP)): The comment above `ci_meta_description` says the description is "the page's lede (its excerpt), or the site's tagline on the home page"; the code uses the page's Search snippet (never a page's excerpt), a Pathway's or Industry's summary, an Event's description, a news post's excerpt, then the tagline on any page.

  Evidence: careers-industry/inc/setup.php:321-324 (comment) against 326-341 (the inner comment on 326 already says "never its intro or excerpt (1.46.0)").
- **question, open** (`event-meta-description-no-ellipsis`, found batch 5 (theme PHP)): An Event's description is cut to 155 characters with `mb_substr` before the 160-character check, so a long Event description is cut mid-word with no `…`, while every other description over 160 is cut to 157 and gets `…`.

  Evidence: careers-industry/inc/setup.php:336 (`mb_substr( trim( preg_replace( '/\s+/', ' ', ... ['desc'] ) ), 0, 155 )`) and :346 (`mb_strlen( $d ) > 160 ? rtrim( mb_substr( $d, 0, 157 ) ) . '…' : $d`), which can never apply to it.

## `ci_needs_guides`

- Id: `careers-industry/inc/setup.php#ci_needs_guides`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_needs_guides` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Says whether this page shows the resume or portfolio guide, so the guides' styles and script are loaded only where they are needed.

- Runs when:
  - hook `wp_enqueue_scripts`: an anonymous function in this file: whether to add `guide.css` and the `ci-guides` script
- Calls:
  - `careers-industry/inc/pages.php#ci_current_view`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `page`: the queried post's `post_content`
- Assumes:
  - A plain text search: any content holding `resume.guide`, `portfolio.guide` or `portfolio.students` counts, wherever the words appear.

## `ci_flag`

- Id: `careers-industry/inc/setup.php#ci_flag`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_flag` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Reads a "done once" setting, like whether the menus have been made yet, in a way that costs no extra trip to the database.

- Runs when:
  - hook `admin_init`: an anonymous function in `inc/menus.php`: `ci_menus_seeded`, before making the menus
  - test `dev/checks.php`: reads its code, and checks every done-once flag is read with it and saved autoloaded (P20)
- Called by:
  - `careers-industry/inc/expo-pages.php#ci_expo_my_v2`
  - `careers-industry/inc/menus.php#ci_expo_menu_seed`
  - `careers-industry/inc/menus.php#ci_expo_menu_v2`
  - `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`
- Reads:
  - option `$name`: the flag named: `ci_menus_seeded`, `ci_expo_menu_seeded`, `ci_expo_menu_v2`, `ci_expo_my_v2` or `ci_snippet_v1`; first from the autoloaded options
- Writes:
  - option `$name`: only its autoload setting, switched on for a flag found but not autoloaded
- Assumes:
  - The flag is a plain value like `1` or a time: from the autoloaded options it comes back as stored, without the unserializing `get_option` does.
  - A flag never set gives `false`.

## `ci_plain`

- Id: `careers-industry/inc/setup.php#ci_plain`
- Page: `/codebase/careers-industry/inc/setup/#fn-ci_plain` (`docs/site/src/content/docs/codebase/careers-industry/inc/setup.mdx`)

Turns a WordPress title or excerpt into plain text: no HTML tags, and codes like `&#038;` turned back into the characters they stand for.

- Runs when:
  - filter `ci_editor_data`: an anonymous function in `inc/shared-text.php`: the titles of the pages that show shared wording
- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
  - `careers-industry/inc/blocks.php#ci_render_view`
  - `careers-industry/inc/event-page.php#ci_render_event`
  - `careers-industry/inc/menus.php#ci_expo_menu_front`
  - `careers-industry/inc/sections.php#ci_view_to_sections`
  - `careers-industry/inc/setup.php#ci_front_data`
  - `careers-industry/inc/setup.php#ci_meta_description`
  - `careers-industry/inc/snippet.php#ci_snippet_from_excerpts`
- Assumes:
  - PURE. Removes every HTML tag (`wp_strip_all_tags`), then turns entities like `&#038;` and `&#8217;` back into `&` and `’`.
  - The result is plain text, not safe HTML: print it with `esc_html` or `esc_attr`.

Known quirks:

- **comment-mismatch, open** (`ci-plain-docblock-misplaced`, found batch 5 (theme PHP)): `ci_plain`'s doc comment ("Plain text from a WordPress title/excerpt…") sits above `ci_needs_guides`, stacked on that function's own doc comment, and `ci_plain` itself has none.

  Evidence: careers-industry/inc/setup.php:370-372 (two `/** … */` comments before `function ci_needs_guides()`), :400 (`function ci_plain( $s )` with no comment).
