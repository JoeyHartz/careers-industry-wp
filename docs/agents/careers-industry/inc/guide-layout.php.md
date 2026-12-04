# careers-industry/inc/guide-layout.php

The Portfolio guide's example pages as layout data. The theme's default layouts, cleaning the changes staff save in the layout editor, the facts handed to the page, the guide's history, and the switch back to drawing by code.

The Portfolio page has a guide that shows students example portfolios, one for each design type (Product Design, Graphic Design and so on), each as a website and as a PDF. Each example is a set of pages. The site's JavaScript draws those pages in the browser.

Page: `/codebase/careers-industry/inc/guide-layout-php/` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Documented: 15. With facts: 15.

## `ci_gl_mode`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_mode`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_mode` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Says how the guide's example pages are drawn: `layout` (from the layout data) or `classic` (by code alone, as before 1.12.0).

- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_front`
  - `careers-industry/inc/guide-layout.php#ci_guide_settings_form`
- Reads:
  - option `ci_guide_layouts`: `layout` when unset
- Assumes:
  - Only the exact value `classic` turns layouts off; anything else is `layout`.

## `ci_gl_default`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_default`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_default` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Reads one design type's default layout from the theme's file `assets/data/pg-layout-<type>.json`.

- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_front`
- Reads:
  - file `careers-industry/assets/data/pg-layout-<type>.json`: read again on every call; nothing caches it
- Assumes:
  - The type is reduced to `[a-z0-9]` before it names a file, so it can't reach another folder.
  - Returns null for a missing, unreadable or non-JSON file; callers skip that type.

## `ci_gl_allowed_html`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_allowed_html`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_allowed_html` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

The list of HTML tags and attributes a frame's content may keep: a short plain list for text, or a richer one for a block copied from the code's drawing.

- Calls:
  - `careers-industry/inc/site-text.php#ci_text_allowed_html`
- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_content`
- Assumes:
  - PURE apart from `ci_text_allowed_html`. Plain (`$rich` false): `b`, `strong`, `i`, `em`, `br` with no attributes. Rich: the site's simple tags plus `class`, `style` and `data-k` on layout tags, `data-art` on `i`, `colspan` on cells, `data-pf` on a few tags.
  - `img` keeps only `data-ci` (never `src`): `guides.js` turns the settings into the real picture.

## `ci_gl_url`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_url`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_url` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Cleans a web address for an image, keeping it only if it is an ordinary `http` or `https` address.

- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_img`
- Assumes:
  - PURE. `esc_url_raw` with only `http` and `https`; any other scheme gives `''`.

## `ci_gl_clean_img`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_clean_img`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_clean_img` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Cleans an image's settings: which image from the Media Library, its sizes, its alternative text, and how it fills its frame.

- Calls:
  - `careers-industry/inc/guide-layout.php#ci_gl_url`
- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_content`
- Assumes:
  - PURE. Keeps `k` (`image`), `id`, `url`, up to 12 `sizes` `{u, w}`, `alt` (plain text), `fit` (`contain` or `cover`), `fx`/`fy` 0–100 (default 50) and `z` 1–4 (default 1).

## `ci_gl_clean_content`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_clean_content`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_clean_content` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Cleans a frame's own content: text, a list, a quote, a figure, a color, a drawing, an image, a smart block, or a block copied from the code's drawing. Unknown kinds are dropped.

- Calls:
  - `careers-industry/inc/guide-layout.php#ci_gl_allowed_html`
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_img`
- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_page`
- Assumes:
  - PURE. Kinds kept: `text`, `quote`, `stat`, `list`, `color`, `smart` (`prog`, `tl`, `qr` only), `art`, `image`, `html`; any other kind, or a non-array, gives null.
  - Text keys (`html`, `num`, `cap`, list and timeline items, a progression's captions) go through `wp_kses` with the plain list (bold, italic, line breaks); a copied block's `html` gets the rich list after each `<img data-ci>`'s settings are cleaned again; a drawing's `items` and an image's `alt` are plain text (`sanitize_text_field`).

## `ci_gl_clean_page`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_clean_page`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_clean_page` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Cleans one saved page of an example: its id, size and settings, and each of its frames' place, size and content. Hands back `null` when there is nothing worth keeping.

- Calls:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_content`
- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_saved`
- Assumes:
  - PURE. Ids keep only `[a-zA-Z0-9_~-]`; at most 200 frames; a frame's `src` must be dot-separated numbers; a frame with neither `src` nor content is dropped.
  - Returns `{ id, del: 1 }` for a removed page, and null for a page with no frames that is neither added nor sets `nm`. A page's `tx` is never kept.

## `ci_gl_clean_master`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_clean_master`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_clean_master` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Cleans a master: the footer line shown on every page of one format (website or PDF), with its switches, a name and where it sits.

- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_saved`
- Assumes:
  - PURE. Keeps `on`, `nm`, `pj`, `pn` as 0/1, `name` as plain text cut to 80 bytes, and `pos` (`bl`, `bc`, `br`, `tl`, `tc`, `tr`).
  - The caller passes an array.

Known quirks:

- **bug, open** (`gl-master-name-substr-bytes`, found batch 5 (theme PHP)): A master's name is cut to 80 bytes with substr, which can split a multi-byte letter (é, ü…) and leave broken UTF-8 in the saved value.

  `mb_substr( …, 0, 80 )` would count letters instead of bytes.

  Evidence: careers-industry/inc/guide-layout.php:279 ($o['name'] = substr( sanitize_text_field( $m['name'] ), 0, 80 );).

## `ci_gl_clean_saved`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_clean_saved`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_clean_saved` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Cleans everything the layout editor saves: each design type's changed pages and page order for the website and the PDF, and the two masters.

- Runs when:
  - filter `sanitize_post_meta__ci_guide_layout_for_page`: the post meta's `sanitize_callback`, registered at `init`: WordPress runs it on every save of `_ci_guide_layout` on a page, which the block editor does through the REST API
- Calls:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_master`
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_page`
- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_history`
  - `careers-industry/inc/guide-layout.php#ci_gl_saved_clean_cached`
- Assumes:
  - PURE. Design type codes must be 1–12 of `[a-z0-9]`; a page is kept only when its cleaned id equals its key; `order` keeps up to 80 ids per format.

## `ci_pg_words`

- Id: `careers-industry/inc/guide-layout.php#ci_pg_words`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_pg_words` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Reads the example wording for the design types other than Product Design, from `assets/data/pg-examples.json`.

- Runs when:
  - filter `ci_front_data`: this file's filter (priority 20), on the Portfolio page or a page whose content holds `portfolio.guide`
  - hook `enqueue_block_editor_assets`: `sections.php`'s editor data, for whatever is being edited
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `careers-industry/assets/data/pg-examples.json`: read once per request (`static`)
  - global `static $w`: a `static` variable holding the answer for the rest of the request
- Writes:
  - global `static $w`
- Assumes:
  - Keeps only entries with `k`, `key` and `ex` and a code of 1–12 of `[a-z0-9]`; an unreadable file gives `[]`.

Known quirks:

- **comment-mismatch, open** (`pg-examples-note-names-site-js`, found batch 7 (theme styles, data, templates and patterns)): `pg-examples.json`'s own `note` says the Product Design example 'stays in site.js' and that the file is 'Read by site.js (through the page data)'. Both are in `guides.js` now, and `site.js` never mentions `pgWords`.

  `ci_pg_words` is the function that reads the file and puts it in the page data.

  Evidence: careers-industry/assets/data/pg-examples.json:2 (the `note` value); careers-industry/assets/js/guides.js:514 (var PGP with the Product Design example), :577 (reads CI.pgWords); `grep -c pgWords careers-industry/assets/js/site.js` gives 0.

## `ci_pg_added_key`

- Id: `careers-industry/inc/guide-layout.php#ci_pg_added_key`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_pg_added_key` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Says whether a wording key is the example of a design type added in the layout editor, like `Portfolio guide|Example: furniture`.

- Called by:
  - `careers-industry/inc/sections.php#ci_clean_t`
- Assumes:
  - PURE. True only for `Portfolio guide|Example: <code>` with a code of a lowercase letter then up to 11 letters or digits.

## `ci_gl_saved_clean_cached`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_saved_clean_cached`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_saved_clean_cached` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Reads the Portfolio page's saved layouts, cleaned, and keeps the cleaned copy beside them so the cleaning runs only when something changed.

- Calls:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_saved`
- Called by:
  - `careers-industry/inc/guide-layout.php#ci_gl_front`
- Reads:
  - post-meta `_ci_guide_layout`
  - post-meta `_ci_gl_clean_cache`: `{ sig, v }`; `sig` is an MD5 of the saved value and the theme's version
- Writes:
  - post-meta `_ci_gl_clean_cache`: only when the signature changed; it can happen on a visitor's page view

Known quirks:

- **comment-mismatch, open** (`gl-saved-clean-docblock-stacked`, found batch 5 (theme PHP)): Two doc comments are stacked above ci_gl_saved_clean_cached; the first ("What site.js gets: the mode, where the files are…") describes ci_gl_front further down.

  Evidence: careers-industry/inc/guide-layout.php:366-368.

## `ci_gl_front`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_front`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_front` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Gathers what `guides.js` needs to draw the guide's examples: the drawing method, where the default files are, the default layouts it includes, and staff's saved changes.

- Runs when:
  - filter `ci_front_data`: this file's filter (priority 20), on the Portfolio page only: `pgLayout`, with only the `id` default
  - hook `enqueue_block_editor_assets`: `sections.php`'s editor data, when the Portfolio page is open: `$all` true, every type's default
- Calls:
  - `careers-industry/inc/guide-layout.php#ci_gl_mode`
  - `careers-industry/inc/guide-layout.php#ci_gl_default`
  - `careers-industry/inc/guide-layout.php#ci_gl_saved_clean_cached`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `careers-industry/assets/data/pg-layout-*.json`: listed with `glob` when `$all`
- Sends:
  - output `window.CI.pgLayout`: returned as `{ mode, url, v, ex, saved? }`; the caller prints it into the page
- Assumes:
  - In `classic` mode it sends no defaults and no saved changes.
  - A Portfolio guide section on any page but the Portfolio page gets no `pgLayout`, so `guides.js` draws it by code.

Known quirks:

- **comment-mismatch, open** (`guide-layout-md-names-site-js`, found batch 5 (theme PHP)): guide-layout.md says the drawing code (pgDocL, pgMaster, pgShows) and Product Design's example are in assets/js/site.js and names the font InterTight-Variable.ttf; they are in assets/js/guides.js and the theme ships InterTight-Variable.woff2.

  The placeholder art and guide drawing moved to `guides.js` in 1.28.0 (its own comment says so); `site.js` reaches them as `G.pgDocL` / `G.pgMaster`. Product Design's example is `PGP` in `guides.js`. `setup.php`'s `ci_has_local_inter` accepts either `.woff2` or `.ttf`, and only `.woff2` is in `assets/fonts/`.

  Evidence: careers-industry/inc/guide-layout.md:5, :98, :104, :121, :144; careers-industry/assets/js/guides.js:514 (var PGP), :793 (function pgDocL), :856 (function pgMaster), :918 (function pgShows); careers-industry/assets/fonts/InterTight-Variable.woff2.
- **question, open** (`portfolio-guide-layout-only-on-portfolio`, found batch 5 (theme PHP)): A Portfolio guide section on any page but the Portfolio page gets pgWords but never pgLayout, so its examples are always drawn by code, ignoring the layout data and staff's saved changes. Intended?

  Evidence: careers-industry/inc/guide-layout.php:421-428 (pgLayout only when view is portfolio; pgWords also when content holds portfolio.guide); careers-industry/assets/js/guides.js:711-712 (PGL_ON false without CI.pgLayout).
- **comment-mismatch, open** (`guide-layout-md-frame-ids-per-format`, found batch 7 (theme styles, data, templates and patterns)): `guide-layout.md`'s frame table says a frame `id` is '`<page>-<n>`, unique in the file', but in the shipped layout files the same frame ids (such as `cover-1`) appear in both `web` and `pdf`: they are unique only within one format.

  Attached to `ci_gl_front`, like the other `guide-layout.md` note (`guide-layout-md-names-site-js`).

  Evidence: careers-industry/inc/guide-layout.md:46; tools/guide-capture.js:66 (id = sec.dataset.sec + '-' + (frames.length + 1), numbered per page per format run); in careers-industry/assets/data/pg-layout-gd.json 37 frame ids occur in both web and pdf.

## `ci_gl_history`

- Id: `careers-industry/inc/guide-layout.php#ci_gl_history`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_gl_history` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Answers the layout editor's History: the page's revisions, newest first, one for each time the guide changed, with what it looked like then.

- Runs when:
  - rest `GET /ci/v1/guide-history/(?P<id>\d+)`: the layout editor's History; permission: `manage_options` and `edit_post` on that page
- Calls:
  - `careers-industry/inc/guide-layout.php#ci_gl_clean_saved`
  - `careers-industry/inc/sections.php#ci_page_blocks_build`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `id`
  - post `page`
  - post `revision`: the page's oldest 200 revisions (`ASC`, `posts_per_page` 200), autosaves left out; each one's `post_content` (for its sections), date and author
  - post-meta `_ci_guide_layout`: each revision's own copy
  - other `display_name`: each revision author's, through `get_the_author_meta`
- Sends:
  - response `200 [ { id, date, who, pages, layout, t, steps } ]`: newest first, one per change to the guide, at most 40
  - response `404 ci_not_found`: "No such page." when the id isn't a page
- Assumes:
  - The route's permission check has run.
  - Takes the oldest 200 revisions, so on a page with more the newest are left out.

Known quirks:

- **bug, open** (`guide-history-oldest-200-revisions`, found batch 5 (theme PHP)): The guide's History reads the page's OLDEST 200 revisions, so on a page with more than 200 it never shows the newest versions.

  `wp_get_post_revisions` is asked for `order => ASC`, `posts_per_page => 200`; `get_posts` honors `posts_per_page`, so this returns the first 200 revisions by date. The list is then reversed and cut to 40, so the 40 newest of the oldest 200 are shown. WordPress keeps unlimited revisions unless `WP_POST_REVISIONS` is set. Asking for `DESC` with the limit, then reversing before the dedupe pass, would keep the newest.

  Evidence: careers-industry/inc/guide-layout.php:442-452 (order ASC, posts_per_page 200) and :488 (array_slice( array_reverse( $out ), 0, 40 )).

## `ci_guide_settings_form`

- Id: `careers-industry/inc/guide-layout.php#ci_guide_settings_form`
- Page: `/codebase/careers-industry/inc/guide-layout-php/#fn-ci_guide_settings_form` (`docs/site/src/content/docs/codebase/careers-industry/inc/guide-layout-php.mdx`)

Draws the Guides tab of Careers & Industry › Settings: a choice between drawing the guide from layout data and the classic drawing, with a Save button.

- Runs when:
  - admin `Careers & Industry › Settings › Guides`: the plugin's `cic_settings_hub` lists it as the Guides tab when this theme's function exists
- Calls:
  - `careers-industry/inc/guide-layout.php#ci_gl_mode`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Sends:
  - output `the Portfolio guide layouts form`: posts to `admin-post.php` with action `ci_guide_layouts` and its nonce; printed only for `manage_options`
