# tools/patterns.py

Documented: 0. With facts: 0.

## `btn`

- Id: `tools/patterns.py#btn`
- Page: not documented yet.

- Facts: none recorded yet.

Known quirks:

- **bug, open** (`patterns-buttons-link-to-missing-pages`, found batch 7 (theme styles, data, templates and patterns)): Four stand-in buttons in the theme's patterns link to addresses the theme never makes: `/partner-with-us/` (Navy band, and the Landing page), `/career-advising/` (Promo box; Heading, text and buttons) and `/expo/` twice (Photo hero).

  The links come from the module-level pattern definitions in `tools/patterns.py`, which pass them to `btn`. `ci_page_defs` in `careers-industry/inc/pages.php` gives the real pages the slugs `partners` (/partners/), `advising` (/advising/) and `illinois-design-expo` under `events` (/events/illinois-design-expo/). Nothing in the theme or plugin redirects the old addresses, and `site.js` rewrites only `#` links. The other real links in the same patterns, `/contact/` and `/jobs/`, do match pages, so these look like old addresses rather than deliberate `#` stand-ins. A page made from these patterns keeps a button that leads to a not-found page until staff change its link.

  Evidence: tools/patterns.py:113 (TEXTBTN /career-advising/), :127 (BAND /partner-with-us/), :143 (PROMO /career-advising/), :167 (HERO /expo/ x2); careers-industry/patterns/navy-band.php:21, page-landing.php:138, promo.php:26, text-with-buttons.php:20, photo-hero.php:21,23; careers-industry/inc/pages.php:19 ('advising'), :21 ('partners'), :35 ('expo' => slug 'illinois-design-expo', parent 'events'); careers-industry/assets/js/site.js rewriteLinks (only a[href^="#"]).
- **dead-code, open** (`patterns-btn-if-false-branches`, found batch 7 (theme styles, data, templates and patterns)): `btn` starts with `a={'url':url} if False else {}`, which always gives `{}`; the `PH` definition picks its separator with the same `if False else` trick, so one branch of each never runs.

  The `url` never goes into the button's block settings (WordPress's Button block keeps its link only in the saved HTML, which `btn` writes), so the output is right; the conditional only hides an abandoned choice, and can mislead a reader into thinking the URL is stored as a block attribute. Same in the module-level `PH`: the `is-style-default` separator is never written.

  Evidence: tools/patterns.py:31 (`a={'url':url} if False else {}`), :106 (PH separator `... if False else ...`).

## `cover`

- Id: `tools/patterns.py#cover`
- Page: not documented yet.

- Facts: none recorded yet.

Known quirks:

- **text-mismatch, open** (`photo-hero-expo-venue-illini-union`, found batch 7 (theme styles, data, templates and patterns)): The Photo hero pattern's stand-in date line puts the Expo at "Illini Union", but CONTEXT.md says the Expo is in Chicago and that the fair at the Illini Union is the spring fair, a different thing.

  The stand-in is "Saturday, April 18, 2026 · Illini Union" under the eyebrow "Illinois Design Expo". The Expo page's lede in `inc/pages.php` is "Our Chicago employer fair…", and the Expo page pattern's own hero says "One day in Chicago". Staff type over the stand-in, but a hero added and published unchanged would give the wrong venue (and a past date). The text sits in the module-level `HERO` definition; `cover` is the helper that builds it.

  Evidence: careers-industry/patterns/photo-hero.php:14,18; tools/patterns.py:167 (HERO), :184 (EXPO_HERO 'Spring · Chicago', 'One day in Chicago'); careers-industry/inc/pages.php:35; CONTEXT.md:229 (Distinctions: the spring fair is at the Illini Union; the Expo is in Chicago).

## `feature`

- Id: `tools/patterns.py#feature`
- Page: not documented yet.

- Facts: none recorded yet.

Known quirks:

- **comment-mismatch, open** (`patterns-expo-differs-from-convert`, found batch 7 (theme styles, data, templates and patterns)): The comment says the Illinois Design Expo pattern is the landing page "as Appearance › Convert pages writes it". Convert pages writes different blocks in several places.

  The differences come from `ci_conv_expo_landing` in `careers-industry/inc/expo-pages.php`. Its recap, `ci_expo_recap`, has the figures 20–35, ID + GD and 1 day; the pattern's recap has 42, 87 and 600. Its FAQ has a fourth question, "Can I get feedback on my portfolio?", and opens the first answer; the pattern has three questions, all closed. Its menu group has className `ci-expo-menu-wrap`, and the pattern's has none. Its feature headings come from wording (`ci_expo_feature_split`), and the pattern types them in. The two are written separately (`patterns.py` and `expo-pages.php`), so nothing keeps them in step.

  Evidence: tools/patterns.py:175 comment; careers-industry/inc/expo-pages.php:80-150 (ci_conv_expo_landing), 63-74 (ci_expo_recap), 136-145 (FAQ), 32 (ci-expo-menu-wrap); tools/patterns.py:173 and careers-industry/patterns/page-expo.php:317-341 (RECAP), 357-369 (FAQ), 76 (menu group); careers-industry/inc/convert.php:114-119 (ci_b_details' third argument).

## `grid`

- Id: `tools/patterns.py#grid`
- Page: not documented yet.

- Facts: none recorded yet.

Known quirks:

- **dead-code, open** (`patterns-grid-minw-unused`, found batch 7 (theme styles, data, templates and patterns)): `grid()` takes a `minw` argument it never reads, so the callers' `minw='200px'` and `minw='240px'` do nothing.

  It looks like a leftover from an earlier grid layout (the comment says "Columns share the width evenly"). Changing the value has no effect on `facts.php`, `tiers.php` or `page-landing.php`.

  Evidence: tools/patterns.py:59-64: def grid(inner, minw=None, align='wide', extra_class=None) never uses minw. Callers pass minw='200px' (FACTS, :134) and minw='240px' (TIERS, :148).
- **text-mismatch, open** (`patterns-cards-do-not-wrap`, found batch 7 (theme styles, data, templates and patterns)): The Cards pattern's description tells staff "Add or remove cards; they wrap to fit", but the cards are columns of a Columns block, which on wide screens stay in one row and only stack on phones.

  `grid`'s own comment says "Columns share the width evenly and stack on phones". It builds a core/columns block. `blocks.css` has no rule letting `.wp-block-columns` wrap, and WordPress's own Columns styles set `flex-wrap: nowrap` from 782px up, so a fourth or fifth card squeezes the row rather than starting a new one.

  Evidence: careers-industry/patterns/cards.php:6 (Description), :16 (wp:columns); tools/patterns.py:59-64 (grid), :120 (CARDS description); careers-industry/assets/css/blocks.css (no flex-wrap rule for .wp-block-columns).

## `tier`

- Id: `tools/patterns.py#tier`
- Page: not documented yet.

- Facts: none recorded yet.

Known quirks:

- **text-mismatch, open** (`patterns-tiers-level-names`, found batch 7 (theme styles, data, templates and patterns)): The Tiers pattern names its levels Friend, Studio partner and Program partner. The careers office's Partnership levels are Supporter, Studio Partner and Program Partner.

  A page that keeps the stand-ins names a level that doesn't exist ("Friend") under the eyebrow "Partnership levels". CONTEXT.md also lists 'tier' under Avoid, while the pattern's Title and Keywords are 'Tiers' and 'tiers, pricing, levels, compare'.

  Evidence: tools/patterns.py:148 (tier('Friend',…), 'Studio partner', 'Program partner', 'Everything in Studio') -> careers-industry/patterns/tiers.php:22, 40, 43, 58, 61. CONTEXT.md 'Partnership level': Supporter, Studio Partner or Program Partner. careers-industry-core/inc/accounts/org-public.php:13 CIC_ORG_LEVELS. careers-industry/assets/js/sections/partners.js:10-12.
