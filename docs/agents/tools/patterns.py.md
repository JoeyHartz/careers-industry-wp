# tools/patterns.py

The Python script that writes every block pattern in careers-industry/patterns/ from small helpers, one per kind of block, or with --check makes sure the saved patterns are what it would write.

A block pattern is a ready-made arrangement of blocks that staff can drop into a page in the block editor, like a heading beside a list of questions. The theme's patterns are the files in `careers-industry/patterns/`. Each holds the blocks' markup: HTML, with an HTML comment before and after each block that names it and holds its settings.

Page: `/codebase/checking-and-shipping/tools/patterns/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Documented: 26. With facts: 26.

## `attrs`

- Id: `tools/patterns.py#attrs`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-attrs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a block's settings as the compact JSON that goes in its opening comment, like ` {"className":"is-style-lede"}`, or nothing when there are none.

- Called by:
  - `tools/patterns.py#btn`
  - `tools/patterns.py#cols`
  - `tools/patterns.py#cover`
  - `tools/patterns.py#group`
  - `tools/patterns.py#h`
  - `tools/patterns.py#image`
  - `tools/patterns.py#lst`
  - `tools/patterns.py#p`
- Assumes:
  - PURE. Compact JSON with `ensure_ascii=False`; escapes only `--` (as `\u002d\u002d`), not `<`, `>`, `&` or `"` as WordPress's serializer does.
  - An empty dictionary gives empty text, so the block's comment has no settings.

## `cls`

- Id: `tools/patterns.py#cls`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-cls` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Joins the class names it is given with spaces, leaving out the empty ones.

- Called by:
  - `tools/patterns.py#btn`
  - `tools/patterns.py#cols`
  - `tools/patterns.py#cover`
  - `tools/patterns.py#group`
  - `tools/patterns.py#h`
  - `tools/patterns.py#image`
  - `tools/patterns.py#lst`
  - `tools/patterns.py#p`
- Assumes:
  - PURE. Leaves out empty and `None` arguments.

## `p`

- Id: `tools/patterns.py#p`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-p` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a Paragraph block, with an optional block style and settings such as centered text.

- Runs when:
  - call `tools/patterns.py`: the pattern definitions at the top level
- Calls:
  - `tools/patterns.py#attrs`
  - `tools/patterns.py#cls`
- Called by:
  - `tools/patterns.py#card`
  - `tools/patterns.py#details`
  - `tools/patterns.py#fact`
  - `tools/patterns.py#plain_fact`
  - `tools/patterns.py#split`
  - `tools/patterns.py#tier`
  - `tools/patterns.py#tile`
- Assumes:
  - PURE. `extra` settings are added after `className`; an `align` in `extra` also adds the class `has-text-align-<align>`.

## `h`

- Id: `tools/patterns.py#h`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-h` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a Heading block at a given level, with an optional block style.

- Runs when:
  - call `tools/patterns.py`: the pattern definitions at the top level
- Calls:
  - `tools/patterns.py#attrs`
  - `tools/patterns.py#cls`
- Called by:
  - `tools/patterns.py#card`
  - `tools/patterns.py#split`
  - `tools/patterns.py#tier`
  - `tools/patterns.py#tile`
- Assumes:
  - PURE. `level` is written as a setting only when it isn't 2.

## `btn`

- Id: `tools/patterns.py#btn`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-btn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes one Button block: a link styled as a button, with its address and an optional block style.

- Runs when:
  - call `tools/patterns.py`: inside `btns(…)` in the pattern definitions
- Calls:
  - `tools/patterns.py#attrs`
  - `tools/patterns.py#cls`
- Called by:
  - `tools/patterns.py#card`
  - `tools/patterns.py#tier`
- Assumes:
  - PURE. The address goes only in the link's `href`, never in the block's settings (`a={'url':url} if False else {}` is always `{}`).

Known quirks:

- **bug, open** (`patterns-buttons-link-to-missing-pages`, found batch 7 (theme styles, data, templates and patterns)): Four stand-in buttons in the theme's patterns link to addresses the theme never makes: `/partner-with-us/` (Navy band, and the Landing page), `/career-advising/` (Promo box; Heading, text and buttons) and `/expo/` twice (Photo hero).

  The links come from the module-level pattern definitions in `tools/patterns.py`, which pass them to `btn`. `ci_page_defs` in `careers-industry/inc/pages.php` gives the real pages the slugs `partners` (/partners/), `advising` (/advising/) and `illinois-design-expo` under `events` (/events/illinois-design-expo/). Nothing in the theme or plugin redirects the old addresses, and `site.js` rewrites only `#` links. The other real links in the same patterns, `/contact/` and `/jobs/`, do match pages, so these look like old addresses rather than deliberate `#` stand-ins. A page made from these patterns keeps a button that leads to a not-found page until staff change its link.

  Evidence: tools/patterns.py:113 (TEXTBTN /career-advising/), :127 (BAND /partner-with-us/), :143 (PROMO /career-advising/), :167 (HERO /expo/ x2); careers-industry/patterns/navy-band.php:21, page-landing.php:138, promo.php:26, text-with-buttons.php:20, photo-hero.php:21,23; careers-industry/inc/pages.php:19 ('advising'), :21 ('partners'), :35 ('expo' => slug 'illinois-design-expo', parent 'events'); careers-industry/assets/js/site.js rewriteLinks (only a[href^="#"]).
- **dead-code, open** (`patterns-btn-if-false-branches`, found batch 7 (theme styles, data, templates and patterns)): `btn` starts with `a={'url':url} if False else {}`, which always gives `{}`; the `PH` definition picks its separator with the same `if False else` trick, so one branch of each never runs.

  The `url` never goes into the button's block settings (WordPress's Button block keeps its link only in the saved HTML, which `btn` writes), so the output is right; the conditional only hides an abandoned choice, and can mislead a reader into thinking the URL is stored as a block attribute. Same in the module-level `PH`: the `is-style-default` separator is never written.

  Evidence: tools/patterns.py:31 (`a={'url':url} if False else {}`), :106 (PH separator `... if False else ...`).

## `btns`

- Id: `tools/patterns.py#btns`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-btns` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a Buttons block, the row that holds one or more buttons.

- Runs when:
  - call `tools/patterns.py`: the pattern definitions at the top level
- Called by:
  - `tools/patterns.py#card`
  - `tools/patterns.py#tier`
- Assumes:
  - PURE. Takes the markup of `btn` calls and joins it with nothing between.

## `group`

- Id: `tools/patterns.py#group`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-group` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a Group block, a box around other blocks, with optional block style, width, layout, tag and other settings.

- Runs when:
  - call `tools/patterns.py`: the pattern definitions at the top level
- Calls:
  - `tools/patterns.py#attrs`
  - `tools/patterns.py#cls`
- Called by:
  - `tools/patterns.py#card`
  - `tools/patterns.py#fact`
  - `tools/patterns.py#plain_fact`
  - `tools/patterns.py#show`
  - `tools/patterns.py#split`
  - `tools/patterns.py#tier`
  - `tools/patterns.py#tile`
- Assumes:
  - PURE. Settings in the order `align`, `className`, `tagName`, `layout`, then `extra`.

## `cols`

- Id: `tools/patterns.py#cols`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-cols` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a Columns block: blocks side by side, each column holding its own list of blocks.

- Runs when:
  - call `tools/patterns.py`: PROMO, IMGTEXT, PF and EXPO_HERO
- Calls:
  - `tools/patterns.py#attrs`
  - `tools/patterns.py#cls`
- Called by:
  - `tools/patterns.py#grid`
  - `tools/patterns.py#split`
- Assumes:
  - PURE. `columns` is a list of lists of markup, one list per column.

## `lst`

- Id: `tools/patterns.py#lst`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-lst` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a List block, numbered or with bullets, with a List item block for each entry.

- Runs when:
  - call `tools/patterns.py`: STEPS, ROWS and the Expo page's parts
- Calls:
  - `tools/patterns.py#attrs`
  - `tools/patterns.py#cls`
- Called by:
  - `tools/patterns.py#tier`
- Assumes:
  - PURE.

## `details`

- Id: `tools/patterns.py#details`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-details` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes one question that opens to show its answer: a Details block in the theme's `faq` style, with a paragraph inside.

- Runs when:
  - call `tools/patterns.py`: FAQ and EXPO_FAQ
- Calls:
  - `tools/patterns.py#p`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Always the `faq` style, written in by hand.

## `grid`

- Id: `tools/patterns.py#grid`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-grid` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a row of cards as a wide Columns block with one card per column, optionally with an extra class on the row.

- Runs when:
  - call `tools/patterns.py`: CARDS, TILES, FACTS, TIERS and RECAP
- Calls:
  - `tools/patterns.py#cols`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `minw` is never used.
  - `extra_class` is added by replacing the exact opening of a wide Columns block, so it is silently dropped unless `align` is `wide` (every caller uses the default).

Known quirks:

- **dead-code, open** (`patterns-grid-minw-unused`, found batch 7 (theme styles, data, templates and patterns)): `grid()` takes a `minw` argument it never reads, so the callers' `minw='200px'` and `minw='240px'` do nothing.

  It looks like a leftover from an earlier grid layout (the comment says "Columns share the width evenly"). Changing the value has no effect on `facts.php`, `tiers.php` or `page-landing.php`.

  Evidence: tools/patterns.py:59-64: def grid(inner, minw=None, align='wide', extra_class=None) never uses minw. Callers pass minw='200px' (FACTS, :134) and minw='240px' (TIERS, :148).
- **text-mismatch, open** (`patterns-cards-do-not-wrap`, found batch 7 (theme styles, data, templates and patterns)): The Cards pattern's description tells staff "Add or remove cards; they wrap to fit", but the cards are columns of a Columns block, which on wide screens stay in one row and only stack on phones.

  `grid`'s own comment says "Columns share the width evenly and stack on phones". It builds a core/columns block. `blocks.css` has no rule letting `.wp-block-columns` wrap, and WordPress's own Columns styles set `flex-wrap: nowrap` from 782px up, so a fourth or fifth card squeezes the row rather than starting a new one.

  Evidence: careers-industry/patterns/cards.php:6 (Description), :16 (wp:columns); tools/patterns.py:59-64 (grid), :120 (CARDS description); careers-industry/assets/css/blocks.css (no flex-wrap rule for .wp-block-columns).

## `image`

- Id: `tools/patterns.py#image`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-image` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes an Image block showing the theme's placeholder picture, with its description, and optional caption, block style and width.

- Runs when:
  - call `tools/patterns.py`: IMGTEXT, FULLIMG and PF
- Calls:
  - `tools/patterns.py#attrs`
  - `tools/patterns.py#cls`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `IMG`: the PHP line that prints `assets/patterns/placeholder.svg`'s address
- Assumes:
  - PURE.

## `gallery`

- Id: `tools/patterns.py#gallery`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-gallery` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a Gallery block of placeholder pictures in one of the theme's gallery styles, one Image block per picture.

- Runs when:
  - call `tools/patterns.py`: STRIP and RECAP
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `IMG`
- Assumes:
  - PURE. Writes its Image blocks' markup itself, without `attrs` or `cls`.

## `cover`

- Id: `tools/patterns.py#cover`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-cover` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a Cover block: the placeholder picture across the page, darkened, with blocks on top of it.

- Runs when:
  - call `tools/patterns.py`: HERO and EXPO_HERO
- Calls:
  - `tools/patterns.py#attrs`
  - `tools/patterns.py#cls`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `IMG`
- Assumes:
  - PURE. The layout is always `constrained`.

Known quirks:

- **text-mismatch, open** (`photo-hero-expo-venue-illini-union`, found batch 7 (theme styles, data, templates and patterns)): The Photo hero pattern's stand-in date line puts the Expo at "Illini Union", but CONTEXT.md says the Expo is in Chicago and that the fair at the Illini Union is the spring fair, a different thing.

  The stand-in is "Saturday, April 18, 2026 · Illini Union" under the eyebrow "Illinois Design Expo". The Expo page's lede in `inc/pages.php` is "Our Chicago employer fair…", and the Expo page pattern's own hero says "One day in Chicago". Staff type over the stand-in, but a hero added and published unchanged would give the wrong venue (and a past date). The text sits in the module-level `HERO` definition; `cover` is the helper that builds it.

  Evidence: careers-industry/patterns/photo-hero.php:14,18; tools/patterns.py:167 (HERO), :184 (EXPO_HERO 'Spring · Chicago', 'One day in Chicago'); careers-industry/inc/pages.php:35; CONTEXT.md:229 (Distinctions: the spring fair is at the Illini Union; the Expo is in Chicago).

## `split`

- Id: `tools/patterns.py#split`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-split` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes the theme's section with a pinned heading: a small label and a heading on the left, which stay in place, and the content on the right.

- Runs when:
  - call `tools/patterns.py`: SPLIT, FAQ, STEPS, ROWS and the Expo page's parts
- Calls:
  - `tools/patterns.py#group`
  - `tools/patterns.py#cols`
  - `tools/patterns.py#p`
  - `tools/patterns.py#h`
- Called by:
  - `tools/patterns.py#fsplit`
- Assumes:
  - PURE.

## `pattern`

- Id: `tools/patterns.py#pattern`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-pattern` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes one pattern's file: a PHP header that tells WordPress the pattern's name, group and description, then the blocks.

- Runs when:
  - call `tools/patterns.py`: once per pattern, right after it is built
  - cli `python3 tools/patterns.py`: with `--check`, `OUT` is a temporary folder; the Checks workflow's `site` job runs it so
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `OUT`: `careers-industry/patterns`, or the temporary folder with `--check`
- Writes:
  - file `careers-industry/patterns/<slug>.php`: UTF-8 with `\n` line breaks; in the temporary folder with `--check`
- Assumes:
  - No caller passes `inserter` or `width`, so `Inserter: no` is never written and every pattern's `Viewport Width` is 1360.

## `card`

- Id: `tools/patterns.py#card`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-card` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes one card for the Cards pattern: a title, a line of text and a button, in a box.

- Runs when:
  - call `tools/patterns.py`: CARDS
- Calls:
  - `tools/patterns.py#group`
  - `tools/patterns.py#h`
  - `tools/patterns.py#p`
  - `tools/patterns.py#btns`
  - `tools/patterns.py#btn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

## `tile`

- Id: `tools/patterns.py#tile`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-tile` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes one tile for the Tiles pattern: a number, a title and a line of text.

- Runs when:
  - call `tools/patterns.py`: TILES
- Calls:
  - `tools/patterns.py#group`
  - `tools/patterns.py#p`
  - `tools/patterns.py#h`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

## `fact`

- Id: `tools/patterns.py#fact`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-fact` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes one figure: a big number, a bold label and a line of text, under a rule.

- Runs when:
  - call `tools/patterns.py`: FACTS and RECAP
- Calls:
  - `tools/patterns.py#group`
  - `tools/patterns.py#p`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

## `tier`

- Id: `tools/patterns.py#tier`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-tier` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes one card of the Tiers pattern: a level's name, a list of what it includes, and a button.

- Runs when:
  - call `tools/patterns.py`: TIERS
- Calls:
  - `tools/patterns.py#group`
  - `tools/patterns.py#p`
  - `tools/patterns.py#h`
  - `tools/patterns.py#lst`
  - `tools/patterns.py#btns`
  - `tools/patterns.py#btn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

Known quirks:

- **text-mismatch, open** (`patterns-tiers-level-names`, found batch 7 (theme styles, data, templates and patterns)): The Tiers pattern names its levels Friend, Studio partner and Program partner. The careers office's Partnership levels are Supporter, Studio Partner and Program Partner.

  A page that keeps the stand-ins names a level that doesn't exist ("Friend") under the eyebrow "Partnership levels". CONTEXT.md also lists 'tier' under Avoid, while the pattern's Title and Keywords are 'Tiers' and 'tiers, pricing, levels, compare'.

  Evidence: tools/patterns.py:148 (tier('Friend',…), 'Studio partner', 'Program partner', 'Everything in Studio') -> careers-industry/patterns/tiers.php:22, 40, 43, 58, 61. CONTEXT.md 'Partnership level': Supporter, Studio Partner or Program Partner. careers-industry-core/inc/accounts/org-public.php:13 CIC_ORG_LEVELS. careers-industry/assets/js/sections/partners.js:10-12.

## `alts`

- Id: `tools/patterns.py#alts`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-alts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Makes a list of stand-in picture descriptions: `Describe photo 1`, `Describe photo 2` and so on.

- Runs when:
  - call `tools/patterns.py`: STRIP (5) and RECAP (6)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

## `feature`

- Id: `tools/patterns.py#feature`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-feature` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a section block that draws only the live part of a section, like the Expo's date or its sign-up form.

- Runs when:
  - call `tools/patterns.py`: the Expo page's live parts
- Called by:
  - `tools/patterns.py#fsplit`
- Assumes:
  - PURE. Writes `<!-- wp:ci/section {"s":"<id>","c":true} /-->` with the id put in as it is, unescaped.

Known quirks:

- **comment-mismatch, open** (`patterns-expo-differs-from-convert`, found batch 7 (theme styles, data, templates and patterns)): The comment says the Illinois Design Expo pattern is the landing page "as Appearance › Convert pages writes it". Convert pages writes different blocks in several places.

  The differences come from `ci_conv_expo_landing` in `careers-industry/inc/expo-pages.php`. Its recap, `ci_expo_recap`, has the figures 20–35, ID + GD and 1 day; the pattern's recap has 42, 87 and 600. Its FAQ has a fourth question, "Can I get feedback on my portfolio?", and opens the first answer; the pattern has three questions, all closed. Its menu group has className `ci-expo-menu-wrap`, and the pattern's has none. Its feature headings come from wording (`ci_expo_feature_split`), and the pattern types them in. The two are written separately (`patterns.py` and `expo-pages.php`), so nothing keeps them in step.

  Evidence: tools/patterns.py:175 comment; careers-industry/inc/expo-pages.php:80-150 (ci_conv_expo_landing), 63-74 (ci_expo_recap), 136-145 (FAQ), 32 (ci-expo-menu-wrap); tools/patterns.py:173 and careers-industry/patterns/page-expo.php:317-341 (RECAP), 357-369 (FAQ), 76 (menu group); careers-industry/inc/convert.php:114-119 (ci_b_details' third argument).

## `show`

- Id: `tools/patterns.py#show`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-show` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Wraps blocks in a group that only some visitors see: students, partners or signed-out visitors.

- Runs when:
  - call `tools/patterns.py`: EXPO, four times
- Calls:
  - `tools/patterns.py#group`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `who` is one of `CI_SHOW_TO`'s keys in `careers-industry/inc/block-styles.php`; nothing here checks it.

## `fsplit`

- Id: `tools/patterns.py#fsplit`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-fsplit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes a section with a pinned heading whose right side is one live section part.

- Runs when:
  - call `tools/patterns.py`: the Expo page and EXPO_PARTNERS
- Calls:
  - `tools/patterns.py#split`
  - `tools/patterns.py#feature`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

## `plain_fact`

- Id: `tools/patterns.py#plain_fact`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-plain_fact` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Writes one fact for the Expo hero: a small label, a big number or word, and a line of text, with no box around it.

- Runs when:
  - call `tools/patterns.py`: EXPO_HERO, three times
- Calls:
  - `tools/patterns.py#group`
  - `tools/patterns.py#p`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

## `read`

- Id: `tools/patterns.py#read`
- Page: `/codebase/checking-and-shipping/tools/patterns/#fn-read` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/patterns.mdx`)

Reads one file's text exactly as it is, line breaks included, for `--check` to compare.

- Runs when:
  - call `tools/patterns.py`: the `--check` block, for each file both built and saved
  - cli `python3 tools/patterns.py --check`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `careers-industry/patterns/<name>.php`: and the same name in the temporary folder; `newline=''` keeps CRLF
