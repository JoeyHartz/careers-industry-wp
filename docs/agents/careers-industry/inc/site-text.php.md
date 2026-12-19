# careers-industry/inc/site-text.php

The site's wording on the server. The list of every piece of wording staff can change, reading saved wording, cleaning what staff type before it is saved, and the Site messages screen for the page-not-found page and the site's short messages.

Almost every word on the site, from a page's heading to the line "Removed from saved roles.", has a default written in the code, and staff can change it without touching the code. This file is the server's side of that wording.

Page: `/codebase/careers-industry/inc/site-text-php/` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Documented: 13. With facts: 13.

## `ci_text_fields`

- Id: `careers-industry/inc/site-text.php#ci_text_fields`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_fields` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Hands back every piece of wording staff can change: its default, its labels, whether it takes HTML, and whether it is a heading (never italic). It builds the list once per request.

- Runs when:
  - hook `admin_init`: this file's anonymous function, when the Site messages form is saved
  - hook `enqueue_block_editor_assets`: `sections.php`'s anonymous function, for `window.CI_ED.fields`
- Calls:
  - `careers-industry/inc/sections.php#ci_sections_json`
  - `careers-industry/inc/site-text.php#ci_text_is_html`
- Called by:
  - `careers-industry/inc/convert-features.php#ci_conv_feature_framing`
  - `careers-industry/inc/convert.php#ci_conv_wording`
  - `careers-industry/inc/section-patterns.php#ci_pat_wording`
  - `careers-industry/inc/sections.php#ci_clean_t`
  - `careers-industry/inc/sections.php#ci_page_intro`
  - `careers-industry/inc/sections.php#ci_view_to_sections`
  - `careers-industry/inc/site-text.php#ci_footer_page`
  - `careers-industry/inc/site-text.php#ci_text_save`
  - `careers-industry/inc/site-text.php#ci_text_saved`
- Reads:
  - file `careers-industry/inc/site-text.json`: its `fields`, through `ci_sections_json`
  - global `$f`: a `static` variable: the list, built on the first call of the request
- Writes:
  - global `$f`
- Assumes:
  - Every field in `site-text.json` with a key `k` also has a default `d`; a field without `k` is skipped.
  - `html` is true for keys starting `Resume guide|` or `Resume|Section by section`, or when `ci_text_is_html` finds a tag or an entity in the default. `site.js` (`hasTag`) decides the same thing from tags only.
  - `h` is true when the part of the key after the first `|` holds `Heading`, `Headline` or `Eyebrow` (any case). `site.js` `T()` makes the same test on the label.

## `ci_text_unitalic`

- Id: `careers-industry/inc/site-text.php#ci_text_unitalic`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_unitalic` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Takes the italic tags (`<i>`, `<em>`) out of some wording and keeps the words. For a list, it does so for every item.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_unitalic`
- Called by:
  - `careers-industry/inc/convert-sections.php#ci_conv_generators_list`
  - `careers-industry/inc/convert.php#ci_conv_wording`
  - `careers-industry/inc/sections.php#ci_clean_t`
  - `careers-industry/inc/site-text.php#ci_text_save`
  - `careers-industry/inc/site-text.php#ci_text_unitalic`
- Assumes:
  - PURE. A string loses every `<i>`, `</i>`, `<em>` and `</em>` tag (an opening tag may carry attributes) and keeps the text between them; an array is treated item by item at any depth; anything else comes back as it is.

## `ci_text_is_html`

- Id: `careers-industry/inc/site-text.php#ci_text_is_html`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_is_html` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Says whether some wording uses HTML: a tag, or an HTML entity like `&amp;`. For a list, it looks at every item.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_is_html`
- Called by:
  - `careers-industry/inc/site-text.php#ci_text_fields`
  - `careers-industry/inc/site-text.php#ci_text_is_html`
- Assumes:
  - PURE. A string counts as HTML when it has `<` and a letter or `/`, or an entity like `&amp;`; an array counts when any item does, at any depth; anything else does not.

Known quirks:

- **question, open** (`text-is-html-entity-only-defaults`, found batch 5 (theme PHP)): A default that has an HTML entity but no tag (like `Industry Relations &amp; Careers · …`) counts as HTML here, so the server keeps tags saved into it, while `site.js` looks only for tags and escapes them, so those tags show on the site as literal text.

  Safe (the browser escapes), but the two sides disagree about these fields; the editor may offer bold and italic where the site then shows the tags.

  Evidence: site-text.php:41 (`/<[a-z\/]|&[a-z#][a-z0-9]*;/i`); careers-industry/assets/js/site.js:79-80 (`hasTag` tests `/<[a-z!\/]/i` only, and `T()`/`TD()` escape `<` and `>` when it is false). Affected fields: `Home|Hero › Eyebrow`, `Fairs & events|The spring fair › Name`, `Portfolio|Get feedback › Promo text`, `Resume|Get feedback › Promo text` and `Portfolio guide|Example pages › Website menu`.

## `ci_text_saved`

- Id: `careers-industry/inc/site-text.php#ci_text_saved`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_saved` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Hands back the wording saved in `ci_site_text`, keeping only keys that are still in the list of wording.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_fields`
- Called by:
  - `careers-industry/inc/site-text.php#ci_footer_page`
  - `careers-industry/inc/site-text.php#ci_text_save`
- Reads:
  - option `ci_site_text`
- Assumes:
  - Keys not in the field list (such as the old `Header & footer|…` wording) are left out; a value that isn't an array gives `[]`.

## `ci_t`

- Id: `careers-industry/inc/site-text.php#ci_t`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_t` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Gives the saved wording for a key, or the default it is handed when nothing was saved.

- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
  - `careers-industry/inc/chrome.php#ci_account_button`
  - `careers-industry/inc/parts.php#ci_part_text`
- Reads:
  - option `ci_site_text`: read once per request, without filtering it to the field list
  - global `$s`: a `static` variable holding the option
- Writes:
  - global `$s`
- Assumes:
  - Saved wording was cleaned when it was saved; it is handed back as it is, and the caller escapes it.
  - Only a saved string counts; any other saved value gives the default. A save later in the same request is not seen.

Known quirks:

- **comment-mismatch, open** (`site-text-json-size-150kb`, found batch 5 (theme PHP)): The comment says the field list is 150 KB; `site-text.json` is now about 200 KB (sections.php's own comment at :62 says 200 KB).

  Evidence: site-text.php:61 ("the 150 KB field list"); sections.php:62 ("the 200 KB site-text.json"); careers-industry/inc/site-text.json is 199,728 bytes. sections.php:463 repeats "150 KB".

## `ci_text_allowed_html`

- Id: `careers-industry/inc/site-text.php#ci_text_allowed_html`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_allowed_html` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Lists the HTML tags, and the attributes on each, that wording marked HTML may keep.

- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_allowed_html`
  - `careers-industry/inc/site-text.php#ci_text_clean`
- Assumes:
  - PURE. Inline text tags, paragraphs, lists, description lists and `blockquote` with `class`; `br`, `sup` and `sub` with nothing; `a` with `href`, `class`, `target`, `rel` and `title`; `button` with `type`, `class` and `data-*`.

## `ci_text_plain`

- Id: `careers-industry/inc/site-text.php#ci_text_plain`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_plain` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Turns wording into plain text: a line break becomes a space, then it removes every tag, including tags hidden as HTML entities, and drops any `<` or `>` left.

- Called by:
  - `careers-industry/inc/site-text.php#ci_text_clean`
- Assumes:
  - PURE. Turns each `<br>` (with the spaces around it) into one space, removes `script` and `style` elements with their contents, then decodes entities and strips tags up to five times, then deletes every `<` and `>`: plain wording can never hold an angle bracket, and its entities are stored decoded.
  - Gives the same words as `plain()` in `site.js` for `<br>` and the inline tags `<b>`, `<strong>`, `<i>`, `<em>`: `<b>Live.</b> 5 open roles` becomes `Live. 5 open roles`.

## `ci_text_clean`

- Id: `careers-industry/inc/site-text.php#ci_text_clean`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_clean` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Cleans one value the way its field takes it: links, simple HTML or plain words, and lists and objects item by item. It hands back `null` for a value it can't use.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_allowed_html`
  - `careers-industry/inc/site-text.php#ci_text_plain`
  - `careers-industry/inc/site-text.php#ci_text_clean`
- Called by:
  - `careers-industry/inc/sections.php#ci_clean_step`
  - `careers-industry/inc/sections.php#ci_clean_t`
  - `careers-industry/inc/site-text.php#ci_text_clean`
  - `careers-industry/inc/site-text.php#ci_text_save`
- Assumes:
  - PURE. Returns `null` for anything it can't use: more than 12 levels deep, `null`, an object, or a link that `esc_url_raw` empties.
  - A string is a link when the default starts `http://`, `https://` or `mailto:`; an unsafe link gives `null` so the caller keeps the old one. Other strings go through `wp_kses` with `ci_text_allowed_html` (HTML) or `ci_text_plain`; neither trims.
  - In an object, keys must match `^[A-Za-z_][A-Za-z0-9_]{0,30}$`; others are dropped. A list item past the default's length is cleaned against the default's first item, or `null` when the default has none (an object default: no warning). Items that clean to `null` are dropped.
  - The type of the result is not checked against the default; the callers do that.

## `ci_text_save`

- Id: `careers-industry/inc/site-text.php#ci_text_save`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_save` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Saves changes to wording in `ci_site_text`, after cleaning each one, and keeps the last five versions of each changed field. It hands back how many fields changed.

- Runs when:
  - hook `admin_init`: this file's anonymous function, when the Site messages form sends `ci_footer_save` from someone with `edit_theme_options`, after its nonce check
  - test `tests/e2e/specs/09-editing.spec.js`: page-not-found and message wording is edited on one screen and shows on the site
- Calls:
  - `careers-industry/inc/site-text.php#ci_text_fields`
  - `careers-industry/inc/site-text.php#ci_text_saved`
  - `careers-industry/inc/site-text.php#ci_text_clean`
  - `careers-industry/inc/site-text.php#ci_text_unitalic`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_site_text`: through `ci_text_saved`, and again when writing, for the `Header & footer|…` keys it keeps
  - option `ci_site_text_hist`
  - other `current user`: `display_name`, for the history
- Writes:
  - option `ci_site_text`: autoloaded; rewritten from `ci_text_saved` (keys not in the field list are dropped) plus the old `Header & footer|…` keys read again from the option, which `parts.php` still reads
  - option `ci_site_text_hist`: not autoloaded; per key, the five newest earlier values `{ v, t, u }`. Nothing reads it.
- Assumes:
  - The caller has checked the capability and the nonce; this function checks neither.
  - `null`, a value equal to the default, or for a field marked `h` a value equal to the default without its italics, removes the saved value. A change whose cleaned value is `null` or of another PHP type than the default is skipped.
  - Both options are written only when at least one field changed.
  - A value for a field marked `h` has its `<i>`/`<em>` tags removed after cleaning, so an edit can't bring back an italic accent.

Known quirks:

- **dead-code, open** (`site-text-history-never-read`, found batch 5 (theme PHP)): Each save keeps the last five earlier values of a field, with the time and the editor's display name, in the option `ci_site_text_hist`, but nothing in the theme, the plugin or the tests ever reads it, and nothing removes it (the plugin's privacy eraser and uninstall wipe cover only its own `cic_` data).

  Either show the history somewhere (as the guide layouts' history route does) or stop writing it.

  Evidence: site-text.php:15 (`CI_TEXT_HIST`), :169, :193-202, :210; `grep -rn 'ci_site_text_hist\|CI_TEXT_HIST'` over careers-industry, careers-industry-core, dev, tests, tools and .github finds only these lines, and dev/checks.php:3602 and :3620, which only name the option and clear it for a check; careers-industry-core/inc/uninstall-wipe.php:26 (`CIC_WIPE_OPTION_LIKE` is `cic\_%` and transients only).

## `ci_admin_tool_page`

- Id: `careers-industry/inc/site-text.php#ci_admin_tool_page`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_admin_tool_page` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Adds one of the theme's staff tools to the menu: under the plugin's Site Content menu when the plugin is on, under Appearance when it isn't.

- Runs when:
  - call `careers-industry/inc/site-text.php`: Site messages, on `admin_menu` at priority 20
  - call `careers-industry/inc/snapshot.php`: Page snapshots, on `admin_menu`
  - call `careers-industry/inc/convert-admin.php`: Convert pages, on `admin_menu`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$admin_page_hooks`: whether the plugin's `cic-content` menu exists
- Assumes:
  - The plugin's Site Content menu is made before this runs (the plugin adds it at priority 9).

## `ci_admin_tool_url`

- Id: `careers-industry/inc/site-text.php#ci_admin_tool_url`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_admin_tool_url` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Makes the address of one of the theme's staff tools, in whichever menu it sits: `ci_admin_tool_url( 'ci-convert' )` gives `…/wp-admin/admin.php?page=ci-convert` with the plugin, and `…/wp-admin/admin.php?page=ci-convert` without it.

- Runs when:
  - call `careers-industry/inc/site-text.php`: the redirect from the old Appearance addresses
  - call `careers-industry/inc/snapshot.php`: the notice that pages need a new snapshot
  - call `careers-industry/inc/convert-admin.php`: Back to Convert pages, and the redirect after converting
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The plugin is on when `cic_admin_url` exists, and then the tools sit in Site Content (`admin.php`); otherwise under Appearance (`themes.php`).
  - The address is not escaped.

## `ci_text_sitewide`

- Id: `careers-industry/inc/site-text.php#ci_text_sitewide`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_text_sitewide` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Says whether a piece of wording belongs to the Site messages screen: its group is `Not found`, `Messages` or `Site tour`.

- Runs when:
  - hook `admin_init`: this file's anonymous function: which boxes to read
  - hook `enqueue_block_editor_assets`: `sections.php`'s anonymous function: which fields to leave out of the editor
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITEWIDE_TEXT`
- Assumes:
  - PURE. True when the part of the key before the first `|` is `Not found` or `Messages`; a key with no `|` is false.

## `ci_footer_page`

- Id: `careers-industry/inc/site-text.php#ci_footer_page`
- Page: `/codebase/careers-industry/inc/site-text-php/#fn-ci_footer_page` (`docs/site/src/content/docs/codebase/careers-industry/inc/site-text-php.mdx`)

Draws the Site messages screen: a search box, and one box for each piece of the page-not-found page's and the messages' wording, with a Save button.

- Runs when:
  - admin `Site messages (admin.php?page=ci-footer)`: added on `admin_menu` (priority 20) under Site Content (`cic-content`) when the plugin made it, otherwise under Appearance; needs `edit_theme_options`
  - test `tests/e2e/specs/09-editing.spec.js`: opens the screen, searches, saves and empties boxes
- Calls:
  - `careers-industry/inc/site-text.php#ci_text_saved`
  - `careers-industry/inc/site-text.php#ci_text_fields`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `saved`: only whether it is set, for the "Saved." notice
  - global `CI_SITEWIDE_TEXT`
- Sends:
  - output `the Site messages screen`: a form posting `ci_f[<md5 of key>]`, `ci_footer_save`, the nonce `ci_footer_save` and, from a "Back to the original" button, `ci_reset`; its first submit button is a hidden Save, so Enter saves; plus an inline script that filters rows as `#ci-sw-q` is typed in
- Assumes:
  - WordPress has checked `edit_theme_options` before drawing the screen.
  - Every field in the two groups has a string default, shown in a one-line box.

Known quirks:

- **comment-mismatch, open** (`site-messages-comment-says-footer`, found batch 5 (theme PHP)): The `admin_menu` code's comment says "the footer sits in Site Content next to Menus", but the screen it adds is Site messages, which edits the page-not-found page and the messages; the footer is a template part edited in the Site Editor. sections.php:462's comment likewise calls the screen "Site Content › Header & footer".

  The function name `ci_footer_page`, the slug `ci-footer` and the nonce `ci_footer_save` are left from the old Header & footer screen; renaming the slug would break bookmarks and the plugin's links, so only the comments need updating.

  Evidence: site-text.php:218 (comment), :220-222 (menu title "Site messages"), :256 and :272 (the header and footer are template parts, edited in the Site Editor); sections.php:462.
