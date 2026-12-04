# careers-industry-core/inc/pathway-pages.php

A Pathway's or Industry's own page. When it has one, its address and how that address is kept when staff change it, serving the address, what the page shows, the sitemap and staff's links.

Each Pathway and Industry is a name on the Pathways page. Staff can also give one a page of its own, with a summary, a photo and links, by turning on "Show its page" in its Details box. A Pathway or Industry that is published and has that switch on and an address has a page. `cic_pp_has_page` is the one test for that, and everything public follows it: the page, the links to it and the sitemap.

Page: `/codebase/careers-industry-core/inc/pathway-pages/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Documented: 14. With facts: 14.

## `cic_pp_slug`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_slug`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Makes the last part of a page's address from what staff typed, or from the name when they typed nothing usable, and adds a number when it is taken.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`
- Assumes:
  - PURE, apart from WordPress's `remove_accents` when it is loaded.
  - It cuts the cleaned text to 80 characters after trimming its hyphens, so a cut can leave a hyphen at the end.

Known quirks:

- **bug, open** (`pp-slug-can-end-in-hyphen`, found batch 4 (rest of the plugin)): The address is cut to 80 characters after its hyphens are trimmed, so a long name cut right after a hyphen gives a slug ending in `-` (and `--2` when it is taken).

  `$clean` does `substr( trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ), 0, 80 )`. Checked in PHP: 79 letters followed by ` bcd` gives 79 letters and a trailing `-`. The rewrite rules and the `request` filter accept it (`[a-z0-9-]+`), so the page works, but the address looks broken. Trimming after the cut (or trimming again) would fix it.

  Evidence: careers-industry-core/inc/pathway-pages.php:30

## `cic_pp_has_page`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_has_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Says whether a Pathway or Industry has a page: it is published, "Show its page" is on, and it has an address.

- Runs when:
  - hook `template_redirect`: this file's anonymous function (priority 1): an old address redirects only to a page that is shown
  - filter `get_canonical_url`: this file's anonymous function
  - page-load `wp-sitemap-pathways-1.xml`: the sitemap provider this file registers lists only entries this says yes to
- Called by:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_staff_link`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_url`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Reads:
  - post `ci_pathway, ci_industry`: its post type and status: only `publish` has a page
  - post-meta `ci_page`: the "Show its page" switch
  - post-meta `ci_slug_set`: the settled address: it must not be empty

## `cic_pp_base`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_base`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_base` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Finds the Pathways page that every Pathway's and Industry's page lives under: its ID and its path, or nothing when there is no published one.

- Runs when:
  - hook `init`: this file's anonymous function (priority 22), for the address rules
  - filter `request`: this file's anonymous function
  - hook `template_redirect`: this file's anonymous function, for the `/industries/` redirect
- Called by:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_address`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Reads:
  - option `ci_pages`: the ID under `pathways`
  - post `page`: that page's status (`publish` only) and its path from `get_page_uri`

## `cic_pp_address`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_address`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_address` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Gives the full address where a Pathway's or Industry's page is, whether or not it is shown, or an empty string when it has no address yet.

- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_base`
- Called by:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_staff_link`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_url`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Reads:
  - post `ci_pathway, ci_industry`: its post type
  - post-meta `ci_slug_set`

## `cic_pp_url`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_url`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Gives a page's address only when it has a page, and an empty string otherwise. Every public link uses this.

- Runs when:
  - hook `template_redirect`: this file's anonymous function: where an old address redirects
  - filter `get_canonical_url`: this file's anonymous function
  - page-load `wp-sitemap-pathways-1.xml`: each `loc` in the sitemap
  - hook `manage_ci_pathway_posts_custom_column`: `collections.php`'s anonymous function, for the Page column
  - hook `manage_ci_industry_posts_custom_column`: `collections.php`'s anonymous function, for the Page column
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only `pp-state` route
- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_address`
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_links_changed`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`

## `cic_pp_settle`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_settle` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

After a Pathway or Industry is saved, turns what staff typed in "Page address" into a valid address of its own, and remembers the old one when it changes.

- Runs when:
  - hook `save_post`: this file's anonymous function (priority 20, after the Details fields are stored at 10), for a Pathway or Industry, not during an autosave
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only `pp-set` route
- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_slug`
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_pathway, ci_industry`: this entry, and the IDs of every other entry of its type that is not in the trash
  - post-meta `ci_slug`: what staff typed in "Page address"
  - post-meta `ci_slug_set`: this entry's and the others'
  - post-meta `ci_page`
  - post-meta `ci_old_slugs`: this entry's and the others'
- Writes:
  - post-meta `ci_slug`: the settled address, or the one it had while the page is off and nothing was typed
  - post-meta `ci_slug_set`: only when the address changed
  - post-meta `ci_old_slugs`: this entry's gains the address it had; another entry's loses the new address
- Assumes:
  - It reads and writes without a lock: two entries saved at the same moment could settle on the same address.
  - Pathways and Industries are checked separately: a Pathway and an Industry may share an address, because an Industry's sits under `/industries/`.

## `cic_pp_links_changed`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_links_changed`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_links_changed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

When the address people reach a page by appears, goes or changes, marks the Pathways page's saved snapshot out of date, so it stops linking to the old address.

- Runs when:
  - hook `save_post`: this file's anonymous function (priority 20), after `cic_pp_settle`
  - hook `transition_post_status`: this file's anonymous function (priority 20), when a Pathway's or Industry's status really changes
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only `pp-set` route
- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_pathway, ci_industry`: its post type
  - post-meta `ci_url_shown`: the address the links last had
- Writes:
  - post-meta `ci_url_shown`: only when the address changed
- Sends:
  - event `cic_snapshots_stale`: with `[ 'pathways' ]`, only when the address changed; the theme's `ci_snapshot_mark_stale` listens

## `cic_pp_resolve`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_resolve`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_resolve` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Says whose page an address is: an address in use wins, an old one is found as "moved", and anything else is nobody's.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`
- Assumes:
  - PURE. An address in use wins over the same address in someone's old ones.

## `cic_pp_requested`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_requested`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_requested` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Works out which Pathway or Industry this request's address is for, and whether the person asking may see it, once per request.

- Runs when:
  - hook `template_redirect`: this file's anonymous function, priority 1
  - filter `get_canonical_url`: this file's anonymous function
  - filter `document_title_parts`: this file's anonymous function
  - hook `wp_enqueue_scripts`: the theme's anonymous function in `careers-industry/inc/setup.php`, to load the Career Interests script on a Pathway's or Industry's page
- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_resolve`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`
- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
  - `careers-industry/inc/pages.php#ci_current_view`
  - `careers-industry/inc/pathway-page.php#ci_render_pathway_page`
  - `careers-industry/inc/setup.php#ci_meta_description`
- Reads:
  - request `ci_pw`: the query variable: a Pathway's address
  - request `ci_ind`: the query variable: an Industry's address, or `-` for `/industries/` alone
  - post `ci_pathway, ci_industry`: every entry of the asked-for type that is not in the trash
  - post-meta `ci_slug_set`
  - post-meta `ci_old_slugs`
  - global `static $r`: the answer kept for the rest of the request
- Writes:
  - global `static $r`: kept once the request has been read (after the action `wp`), or as soon as an address variable is set
- Assumes:
  - The `request` filter in this file has already dropped address variables that weren't set by its rules.
  - `found` lets anyone who can `edit_post` the entry see it while its page is off; that is the preview.

## `cic_pp_links`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_links`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_links` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Finds how a Pathway and an Industry are linked, through their Role Titles: the Industries a Pathway's Role Titles work in, or the Pathways of the Role Titles that work in an Industry.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Assumes:
  - PURE. Each ID comes once, in the order first met; zeros are dropped.

## `cic_pp_lines`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_lines`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_lines` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Turns a list staff typed one per line into the lines that hold something, trimmed.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Assumes:
  - PURE.

## `cic_pp_paras`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_paras`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_paras` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Turns text staff typed into paragraphs: a blank line starts a new one, and a single line break is a space.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Assumes:
  - PURE.

## `cic_pp_view`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Gathers everything a Pathway's or Industry's page shows, for the theme to draw.

- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_base`
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_address`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`
  - `careers-industry-core/inc/site-data.php#cic_q`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_url`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_paras`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_lines`
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_links`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_page_url`
- Called by:
  - `careers-industry/inc/pathway-page.php#ci_render_pathway_page`
  - `careers-industry/inc/setup.php#ci_meta_description`
- Reads:
  - post `ci_pathway, ci_industry`: the entry itself, and the published ones of the other type for its links
  - post `ci_role`: every published Role Title, through `cic_q`
  - post `ci_org`: an Industry's page: every Partner Organization, through `cic_orgs_all`; only published, Listed ones in the Industry are kept
  - post-meta `ci_summary, ci_work, ci_skills`: a Pathway's text
  - post-meta `ci_blurb, ci_about`: an Industry's text
  - post-meta `ci_pathway_<major key>`: each Role Title's Pathway per major
  - post-meta `ci_level`: each Role Title's level
  - post-meta `ci_industries`: each Role Title's Industries
  - post-meta `_thumbnail_id`: the entry's featured image, through `get_post_thumbnail_id`
  - post-meta `_wp_attachment_image_alt`: the featured image's alt text
  - post `page`: the Pathways page's title and address, for `home` and the crumbs
  - option `ci_pages`: the Pathways page, through `cic_pp_base`
- Assumes:
  - `$id` is a Pathway or an Industry: it does not check, and its callers ask only once `cic_pp_requested` found one.
  - It does not check who is asking: whether to show it at all was decided by `cic_pp_requested`.

## `cic_pp_staff_link`

- Id: `careers-industry-core/inc/pathway-pages.php#cic_pp_staff_link`
- Page: `/codebase/careers-industry-core/inc/pathway-pages/#fn-cic_pp_staff_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathway-pages.mdx`)

Gives staff a link to a Pathway's or Industry's page, "View page", or to its preview while it is off, "Preview page".

- Runs when:
  - hook `edit_form_after_title`: this file's anonymous function, on a Pathway's or Industry's edit screen
  - filter `post_row_actions`: this file's anonymous function, for each row of the Pathways and Industries lists
- Calls:
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_address`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_has_page`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_pathway, ci_industry`: its status: one in the trash gets no link
