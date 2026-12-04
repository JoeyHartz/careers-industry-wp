# careers-industry/inc/pathway-page.php

How the theme draws a Pathway's or an Industry's own page from the facts the plugin gives it.

A Pathway or an Industry that has a page gets its own page under the site's Pathways page, like `/pathways/brand-identity/` or `/pathways/industries/toys/`. This file draws that page: the trail of links at the top, the name, a short description, the place for the "I'm interested" tick, a photo, and the page's parts.

Page: `/codebase/careers-industry/inc/pathway-page/` (`docs/site/src/content/docs/codebase/careers-industry/inc/pathway-page.mdx`)

Documented: 2. With facts: 2.

## `ci_pathway_page_html`

- Id: `careers-industry/inc/pathway-page.php#ci_pathway_page_html`
- Page: `/codebase/careers-industry/inc/pathway-page/#fn-ci_pathway_page_html` (`docs/site/src/content/docs/codebase/careers-industry/inc/pathway-page.mdx`)

Builds a Pathway's or an Industry's page as HTML from the plugin's view of it. It reads nothing from WordPress, so it can be tested with made-up facts.

- Runs when:
  - test `dev/checks.php`: lifted and run with made-up Pathway and Industry views (the `pathway page` and `industry page` checks)
- Called by:
  - `careers-industry/inc/pathway-page.php#ci_render_pathway_page`
- Sends:
  - output `p.pp-preview + section.pp-head + div.pp-body`: returned, not printed: the staff bar when `preview`, the crumbs, `<h1>`, lede and empty `[data-ci-tick]` place, then the photo, the parts for the kind and the All Pathways button
- Assumes:
  - `$v` is `cic_pp_view()`'s answer: `crumbs`, `pathways`, `industries` and `orgs` are lists of `[ label, url ]` (an empty url prints the name without a link); `roles` is a list of `[ major label, [ [ title, level ], … ] ]`; `photo` is null or `[ url, alt ]`; a missing key reads as empty, and a missing `kind` as `pathways`.
  - Every text value goes through `esc_html` or `esc_attr` and every address through `esc_url`; `id` is cast to an integer.
  - A part whose inside is empty is left out with its `<h2>`; role groups with no titles are dropped, and each group gets an `<h3>` only when more than one is left.
  - The staff bar's words are fixed: "Turn on “Show its page”" is printed for every preview, whatever the reason the page is not shown.
  - It reads no WordPress state and prints nothing: the caller prints the string it returns.

Known quirks:

- **text-mismatch, open** (`pathway-page-preview-bar-names-only-the-switch`, found batch 5 (theme PHP)): The staff preview bar always says "Turn on “Show its page” to show it to everyone.", but a Pathway or Industry that is Scheduled, a Draft, Pending or Private with "Show its page" already on also gets the preview, and turning the switch on would not show it.

  `preview` is `! cic_pp_has_page( $id )`, and `cic_pp_has_page` needs `post_status === 'publish'` as well as `ci_page` on and an address (`ci_slug_set`). `cic_pp_requested` resolves addresses of entries in `publish`, `future`, `draft`, `pending` and `private`, and `cic_pp_settle` (run at `save_post` for every status but trash and auto-draft) gives an entry an address once "Show its page" is on or an address is typed. So an editor who opens such an entry's page sees the bar telling them to turn on a switch that is already on; what is missing is publishing. Suggest wording that covers both (for example naming publishing too), or passing the reason in the view.

  Evidence: careers-industry/inc/pathway-page.php:28-31; careers-industry-core/inc/pathway-pages.php:48-51 (cic_pp_has_page requires 'publish'), :285 (statuses resolved), :302-305 (found/preview), :426 ('preview' => ! cic_pp_has_page( $id )); :93-98 and :113-118 (cic_pp_settle sets ci_slug_set whenever ci_page is on or a slug is typed, whatever the status).
- **bug, open** (`pathway-page-radius-token-missing`, found batch 7 (theme styles, data, templates and patterns)): The staff preview notice (`.pp-preview`) and the photo (`.pp-photo`) on a Pathway's or Industry's own page ask for `border-radius: var(--radius)`, but no `--radius` token exists, so both get square corners.

  `site.css` has no units, so this note sits on the function that prints the elements. `tokens.css` defines only `--radius-none`, `--radius-sm`, `--radius-md`, `--radius-lg` and `--radius-pill`; no stylesheet, `theme.json` or script defines `--radius`. A `var()` that names an undefined property with no fallback is invalid at computed-value time, so `border-radius` falls back to its initial value, 0.

  Evidence: careers-industry/assets/css/site.css:241 and :246 (`border-radius: var(--radius)`); careers-industry/assets/css/tokens.css:45-49; `grep -rn -- '--radius:'` over the theme and plugin finds nothing; pathway-page.php:29 prints `<p class="wrap pp-preview">`, :46 prints `<img class="pp-photo">`.

## `ci_render_pathway_page`

- Id: `careers-industry/inc/pathway-page.php#ci_render_pathway_page`
- Page: `/codebase/careers-industry/inc/pathway-page/#fn-ci_render_pathway_page` (`docs/site/src/content/docs/codebase/careers-industry/inc/pathway-page.mdx`)

Draws the Pathway's or the Industry's page that this address is for, inside the same `<main>` the other pages use.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: visits Pathway and Industry pages as visitors, students and staff
- Calls:
  - `careers-industry/inc/pathway-page.php#ci_pathway_page_html`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
- Sends:
  - output `<main id="view" class="ci-generic pp">`: returned, not printed, around `ci_pathway_page_html`'s HTML, which is not escaped again
- Assumes:
  - The Core plugin is on and `cic_pp_requested()` found an entry the viewer may see: `ci_render_page_area` checks `function_exists( 'cic_pp_requested' )`, `found` and `id` before calling it.
  - The same HTML goes to every viewer except the staff preview, which the plugin marks not to be cached (`cic_no_store` at `template_redirect`).
