# careers-industry/inc/parts.php

The header and footer as template parts staff edit in the Site Editor. Their wording and on/off settings, the school band's block markup, the one-time move of wording from the old Header & footer screen, and the job drawer, Quick find box and toast printed at the end of every page.

Every page's header and footer are template parts: pieces of a page that WordPress keeps once and puts into every template. Staff edit them in the Site Editor, under Appearance › Editor › Patterns › Header and Footer. The theme's own copies are `parts/header.html` and `parts/footer.html`.

Page: `/codebase/careers-industry/inc/parts/` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Documented: 8. With facts: 8.

## `ci_part_attributes`

- Id: `careers-industry/inc/parts.php#ci_part_attributes`
- Page: `/codebase/careers-industry/inc/parts/#fn-ci_part_attributes` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Lists the settings a header or footer block accepts: one text setting for each piece of wording, empty by default, and one on/off switch for each part that can be hidden, on by default.

- Runs when:
  - hook `init`: an anonymous function in `inc/blocks.php`, registering `ci/header` and `ci/footer`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `$block` is `ci/header` or `ci/footer`: any other name is not a key of `CI_PART_TEXT`.
  - Each wording setting is a string, empty by default (meaning the original wording); each switch is a boolean, on by default.

## `ci_part_text`

- Id: `careers-industry/inc/parts.php#ci_part_text`
- Page: `/codebase/careers-industry/inc/parts/#fn-ci_part_text` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Hands back one piece of a header or footer block's wording: what staff set on the block, or else the original wording. A block outside a template part falls back to the wording saved on the old Header & footer screen.

- Runs when:
  - hook `wp_footer`: this file's anonymous function, priority 1: the Quick find box's four pieces of wording, with the header's settings from `$GLOBALS['ci_header_attrs']`
- Calls:
  - `careers-industry/inc/site-text.php#ci_t`
- Called by:
  - `careers-industry/inc/chrome.php#ci_account_button`
  - `careers-industry/inc/chrome.php#ci_render_footer`
  - `careers-industry/inc/chrome.php#ci_render_header`
- Reads:
  - global `$GLOBALS['ci_in_part']`: how many template parts are being drawn around this block
  - option `ci_site_text`: through `ci_t`, under `Header & footer|<old key>`, only for an empty setting outside a template part
- Assumes:
  - `$k` is a key of `CI_PART_TEXT[ $block ]`.
  - The wording is returned as it is, not escaped: callers escape it.

Known quirks:

- **question, open** (`quick-find-wording-ignores-part`, found batch 5 (theme PHP)): The Quick find box's wording ignores the header block it belongs to when a setting is empty. It is printed at wp_footer, where ci_in_part is always 0, so an empty setting falls back to the wording saved on the old Header & footer screen. The same empty setting inside the header part means the original wording.

  `ci_part_text` falls back to `ci_t( 'Header & footer|…' )` only when `$GLOBALS['ci_in_part']` is empty (parts.php:83-86). That fallback is meant for a header placed straight in a template customized before 1.24. The `wp_footer` function (parts.php:216-226) calls it for `palPh`, `palMove`, `palOpen` and `palClose`. By then every template part has been drawn and `ci_in_part` is back to 0 (parts.php:229-244). `ci_parts_migrate` leaves the old wording in `ci_site_text` (parts.php:166-170). So the box shows the old saved wording in three cases: the header part was already customized when the migration ran (`ci_parts_save` leaves it alone, parts.php:193-195), staff later clear a Quick find setting to get the original, or the header block is removed from its part. The Site Editor's panel doesn't show that wording, and the old screen no longer offers it. Should the overlay pass whether the header was drawn inside a part?

  Evidence: careers-industry/inc/parts.php:83-86, 166-170, 193-195, 216-226, 229-244; careers-industry/inc/chrome.php:77.

## `ci_part_on`

- Id: `careers-industry/inc/parts.php#ci_part_on`
- Page: `/codebase/careers-industry/inc/parts/#fn-ci_part_on` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Says whether one of a header or footer block's switches is on. A switch that isn't set is on.

- Called by:
  - `careers-industry/inc/chrome.php#ci_render_footer`
  - `careers-industry/inc/chrome.php#ci_render_header`
- Assumes:
  - PURE. A switch that isn't set counts as on. `$block` is not used.

## `ci_block_comment`

- Id: `careers-industry/inc/parts.php#ci_block_comment`
- Page: `/codebase/careers-industry/inc/parts/#fn-ci_block_comment` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Writes one self-closing block as WordPress saves it, like `<!-- wp:ci/header {"menu":"Browse"} /-->`.

- Called by:
  - `careers-industry/inc/parts.php#ci_part_footer_markup`
  - `careers-industry/inc/parts.php#ci_part_header_markup`
- Assumes:
  - PURE. `<` `>` and `&` in the attributes' JSON are written as `\u003c`-style codes, so the comment can't be broken out of.

## `ci_part_header_markup`

- Id: `careers-industry/inc/parts.php#ci_part_header_markup`
- Page: `/codebase/careers-industry/inc/parts/#fn-ci_part_header_markup` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Writes the header part's content: the one `ci/header` block, with the settings given.

- Calls:
  - `careers-industry/inc/parts.php#ci_block_comment`
- Called by:
  - `careers-industry/inc/parts.php#ci_parts_migrate`
- Assumes:
  - PURE. `$attrs` holds only the settings that differ from the defaults.

## `ci_part_footer_markup`

- Id: `careers-industry/inc/parts.php#ci_part_footer_markup`
- Page: `/codebase/careers-industry/inc/parts/#fn-ci_part_footer_markup` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Writes the footer part's content: the school band as ordinary blocks, then the `ci/footer` block. It can write the school band alone.

- Runs when:
  - block `ci/footer`: the render callback in `inc/blocks.php`, with `$band_only` true, when the block isn't inside a template part and the request isn't a REST request
- Calls:
  - `careers-industry/inc/parts.php#ci_block_comment`
- Called by:
  - `careers-industry/inc/parts.php#ci_parts_migrate`
- Assumes:
  - PURE. A school band field that is missing or blank gets its original wording from `CI_SCHOOL_TEXT`.
  - The eyebrow and heading keep only `<i>`, `<b>`, `<em>`, `<strong>` and `<br>`; the button labels are decoded and then escaped, and the links pass through `esc_url`.

Known quirks:

- **question, open** (`old-footer-block-band-wording`, found batch 5 (theme PHP)): A footer block placed straight in a template customized before 1.24 draws its school band with the original wording, but its footer wording falls back to what was saved on the old Header & footer screen. Band wording saved there is never used in that case.

  Outside a part, the `ci/footer` render callback calls `ci_part_footer_markup( [], [], true )` with an empty `$school` (blocks.php:64), so every band field gets `CI_SCHOOL_TEXT`'s original (parts.php:107-109). The footer's own wording in the same case comes from `ci_part_text`, which does read the old saved wording (parts.php:83-86). The test 'a page template customized before the parts still shows the whole footer' only checks that `section.school` appears (tests/e2e/specs/14-site-parts.spec.js:123-141). The test before it saves the band heading 'Moved <i>heading</i>', and that heading is not shown there. Is this intended, or should the band read `School band › …` through `ci_t` too?

  Evidence: careers-industry/inc/blocks.php:64; careers-industry/inc/parts.php:83-86, 105-109; tests/e2e/specs/14-site-parts.spec.js:95-141.
- **question, open** (`part-files-copy-part-functions-unchecked`, found batch 7 (theme styles, data, templates and patterns)): `parts/footer.html` and `parts/header.html` are hand-kept copies of what `ci_part_footer_markup()` and `ci_part_header_markup()` return with no arguments, and no check compares them, so the two can drift apart.

  The comment above these functions says "parts/*.html is this, with the original wording". Today they match exactly (checked by loading parts.php under php with stand-ins for the WordPress escaping functions and comparing the output with both files). But `ci_parts_migrate` saves a part from the functions, and the `ci/footer` render callback in blocks.php draws the band from `ci_part_footer_markup( [], [], true )` for a footer placed straight in an older template, while a fresh site reads the files. Nothing in `dev/`, `tests/` or `.github/` mentions the part files or `ci_part_footer_markup`, so a change to one alone would give those sites a different header or school band.

  Evidence: careers-industry/inc/parts.php:93-138; careers-industry/parts/footer.html:1-25; careers-industry/parts/header.html:1; careers-industry/inc/blocks.php:64.

## `ci_parts_migrate`

- Id: `careers-industry/inc/parts.php#ci_parts_migrate`
- Page: `/codebase/careers-industry/inc/parts/#fn-ci_parts_migrate` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Once: moves the wording staff saved on the old Header & footer screen into the header and footer parts, then records that it is done.

- Runs when:
  - hook `init`: added by name, priority 30; does nothing once the option `ci_parts_v` is set
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only route `POST /ci-e2e/v1/parts-migrate`, which saves old wording and deletes `ci_parts_v` first
  - test `tests/e2e/specs/14-site-parts.spec.js`: "wording saved on the old Header & footer screen moves into the parts once"
- Calls:
  - `careers-industry/inc/parts.php#ci_parts_save`
  - `careers-industry/inc/parts.php#ci_part_header_markup`
  - `careers-industry/inc/parts.php#ci_part_footer_markup`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_parts_v`
  - option `ci_site_text`: `CI_TEXT_OPT`: the wording saved under `Header & footer|…`, kept only when it is not blank and differs from the original
- Writes:
  - option `ci_parts_v`: set to 1, loaded on every page, once every save it tried worked (or when there was nothing to move)
  - post `wp_template_part`: the `header` and `footer` parts, through `ci_parts_save`, only when there is wording to move
- Assumes:
  - The old wording stays in `ci_site_text` after the move.

## `ci_parts_save`

- Id: `careers-industry/inc/parts.php#ci_parts_save`
- Page: `/codebase/careers-industry/inc/parts/#fn-ci_parts_save` (`docs/site/src/content/docs/codebase/careers-industry/inc/parts.mdx`)

Saves a header or footer part as the Site Editor would, unless the site already has its own copy of that part, which it leaves alone.

- Called by:
  - `careers-industry/inc/parts.php#ci_parts_migrate`
- Reads:
  - option `stylesheet`: the theme's folder name, through `get_stylesheet`
  - post `wp_template_part`: a published or draft part with this slug, in the `wp_theme` term of this theme
- Writes:
  - post `wp_template_part`: a new published part with this slug, title and content, only when none exists
  - other `wp_theme, wp_template_part_area`: the new part's terms: the theme's folder name, and the area named like the slug (`header` or `footer`)
- Assumes:
  - A part that already exists is left as it is, and the save counts as done.
