# careers-industry/inc/chrome.php

The site's header and footer as HTML. The built-in navigation they start from, the Careers & Industry lockup, the menu panels, the sign-in or account button, and the footer's columns and legal line.

Every page has the same frame around it: a header with the logo, the menu buttons and their panels, and a footer with columns of links. Designers call this frame the "chrome", which is where the file's name comes from. This file builds the header's and the footer's HTML.

Page: `/codebase/careers-industry/inc/chrome/` (`docs/site/src/content/docs/codebase/careers-industry/inc/chrome.mdx`)

Documented: 5. With facts: 5.

## `ci_nav`

- Id: `careers-industry/inc/chrome.php#ci_nav`
- Page: `/codebase/careers-industry/inc/chrome/#fn-ci_nav` (`docs/site/src/content/docs/codebase/careers-industry/inc/chrome.mdx`)

The theme's built-in navigation: three groups of links, Students, Partners and Events, each with the pages under it and the short line shown under each link.

- Called by:
  - `careers-industry/inc/menus.php#ci_footer_default`
  - `careers-industry/inc/menus.php#ci_header_groups`
  - `careers-industry/inc/menus.php#ci_menus_seed`
- Assumes:
  - PURE. Three groups (`students`, `partners`, `events`), each `[ key, button label, panel heading, items, see-all ]`; each item is `[ view, label, line under it ]` and the see-all is `[ view, label ]` or null.
  - Every view named here is a key of `ci_page_defs()`: callers turn views into addresses with `ci_page_url`.
  - It is the built-in navigation only: once a menu is assigned to the header's location (Main navigation) or the footer's (Footer columns) in Appearance › Menus, that part reads the menu instead. Quick find never reads it: without a header menu, `site.js` uses its own list.

## `ci_lockup`

- Id: `careers-industry/inc/chrome.php#ci_lockup`
- Page: `/codebase/careers-industry/inc/chrome/#fn-ci_lockup` (`docs/site/src/content/docs/codebase/careers-industry/inc/chrome.mdx`)

Draws the Careers & Industry logo, the "lockup", as an SVG picture. Its shapes are written into the page only once, and every other copy points back to them.

- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
  - `careers-industry/inc/chrome.php#ci_render_footer`
  - `careers-industry/inc/chrome.php#ci_render_header`
- Reads:
  - file `careers-industry/assets/lockup-inner.svg`: read once per request, with the first lockup
  - global `$sent`: a `static` variable: whether this request has printed the shapes yet
- Writes:
  - global `$sent`: set to true by the first call
- Sends:
  - output `<svg class="lockup"><use href="#ci-lockup"/></svg>`: returned, not printed; the first call of a request also returns a hidden `<svg>` holding `<symbol id="ci-lockup">`
- Assumes:
  - The first lockup returned in a request is printed on the page, so later lockups' `#ci-lockup` finds the shapes. A caller that throws the first one away leaves the later ones blank.
  - The lockup's width is its height times 247.038 / 30, the shapes' own proportions.

Known quirks:

- **comment-mismatch, open** (`lockup-comment-20kb`, found batch 5 (theme PHP)): The comment above `ci_lockup` says writing the shapes once keeps each page "about 20 KB lighter"; the shapes it saves repeating are about 17 KB.

  Minor.

  Evidence: careers-industry/inc/chrome.php:58-59; `assets/lockup-inner.svg` is 16,740 bytes (16,835 after the color attributes are added), and a page draws two lockups (header and footer, the only `ci_lockup(` calls), so one copy is saved.
- **question, open** (`lockup-shape-rules-cannot-reach-use`, found batch 7 (theme styles, data, templates and patterns)): `site.css`'s rules that name the logo's inner shapes (`.lockup .lk-disc`, `.lockup .lk-amp`, `.lockup.on-navy .lk-amp`, `.logo .lk-disc`/`.lk-q` and the `.logo:hover` motion) likely never apply, because every logo shows a shared `<symbol>` through `<use>`.

  `ci_lockup` prints the shapes once inside `<symbol id="ci-lockup">` (in a hidden svg that has no lockup class) and each logo as `<svg class="lockup"><use href="#ci-lockup"/></svg>`. Selectors like `.lockup .lk-disc` do not match into a `<use>` copy, and the disc and ampersand also carry inline `style="fill:var(--lk-disc)"`/`var(--lk-amp)` (which would beat the fill rules anyway). Only the custom properties `--lk-disc`, `--lk-amp` and `color` reach the shapes. So the hover motion (disc slides, quarter circle turns) very likely never plays. Not checked in a browser.

  Evidence: careers-industry/inc/chrome.php:68-73; careers-industry/assets/css/site.css:56-64.

## `ci_render_header`

- Id: `careers-industry/inc/chrome.php#ci_render_header`
- Page: `/codebase/careers-industry/inc/chrome/#fn-ci_render_header` (`docs/site/src/content/docs/codebase/careers-industry/inc/chrome.mdx`)

Builds the site's header: the logo, a button and panel of links for each menu group, the sign-in or account button, the light/dark switch, Quick find and the Menu button for small screens.

- Runs when:
  - block `ci/header`: the render callback registered in `inc/blocks.php`; the block is in the template part `parts/header.html`
- Calls:
  - `careers-industry/inc/parts.php#ci_part_text`
  - `careers-industry/inc/pages.php#ci_current_view`
  - `careers-industry/inc/chrome.php#ci_lockup`
  - `careers-industry/inc/menus.php#ci_header_groups`
  - `careers-industry/inc/menus.php#ci_is_external`
  - `careers-industry/inc/parts.php#ci_part_on`
  - `careers-industry/inc/chrome.php#ci_account_button`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `HTTP_HOST`: `$_SERVER`, with `REQUEST_URI`, to rebuild the address of this page and mark the menu link that matches it
  - request `REQUEST_URI`
- Writes:
  - global `$GLOBALS['ci_header_attrs']`: the block's settings, for the Quick find overlay printed later by `inc/parts.php`
- Sends:
  - output `<header class="hdr" id="hdr">`: returned, not printed: the lockup linking home, a menu button and panel per group, the account button (twice: in the menu and in the bar), the light/dark switch, Quick find, the Menu button and the reading progress bar
- Assumes:
  - `$a` is the ci/header block's attributes: empty wording falls back to the original (`ci_part_text`), and a missing `show…` toggle means shown.
  - A group is marked current (`cur`) when one of its links' view is the current view, or its address is this page's address without `?` and `#`.
  - Every label and address is escaped here; the light/dark switch starts labeled "Switch to dark mode" and `site.js` corrects it.

Known quirks:

- **comment-mismatch, open** (`chrome-comment-claims-overlays`, found batch 5 (theme PHP)): chrome.php's top comment says it holds the "Site header, footer and overlays (job drawer, Quick find, toast)", but the overlays are printed by an anonymous function at `wp_footer` in inc/parts.php; this file has no overlay code.

  Evidence: careers-industry/inc/chrome.php:2-3; careers-industry/inc/parts.php:215-227 (the `wp_footer` function that echoes `#drawer`, `#pal` and `#toast`, reading `$GLOBALS['ci_header_attrs']` set by `ci_render_header`).

## `ci_account_button`

- Id: `careers-industry/inc/chrome.php#ci_account_button`
- Page: `/codebase/careers-industry/inc/chrome/#fn-ci_account_button` (`docs/site/src/content/docs/codebase/careers-industry/inc/chrome.mdx`)

Builds the header's account button. A signed-out visitor sees Sign in. A signed-in person sees their photo, or their initials when they have none, and their first name, which open a list of their account page's parts, Take the tour when their account has a Site tour, and Sign out.

- Calls:
  - `careers-industry/inc/parts.php#ci_part_text`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_visible`
  - `careers-industry/inc/pages.php#ci_current_view`
  - `careers-industry/inc/pages.php#ci_page_url`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs_page`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_url`
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
  - `careers-industry/inc/site-text.php#ci_t`
- Called by:
  - `careers-industry/inc/chrome.php#ci_render_header`
- Reads:
  - other `the signed-in user`: `wp_get_current_user()`: `display_name`, `user_email` and `ID`
  - user-meta `first_name`: the name on the button, else the first word of the display name
- Sends:
  - output `a.acct-btn / div.acct-menu / a.nav-acct`: returned, not printed: '' when accounts are hidden; signed out, a Sign in link; signed in, in the bar a button with their photo (or initials) and first name that opens a list of the account page's tabs (plus WordPress dashboard for an admin) and Sign out, in the mobile menu the links Your account and Sign out; for an account with a Site tour, a Take the tour link (`data-ci-tour-link`, to the account page with `?tour=menu`) before Sign out in both
- Assumes:
  - Without the Core plugin (`cic_acct_visible` missing), or with accounts not live and nobody signed in, it returns ''.
  - `$where` is `bar` for the desktop header; any other value draws the mobile menu's links.
  - The open list prints the signed-in person's display name and email address into the page.

Known quirks:

- **dead-code, open** (`account-button-dead-fallback`, found batch 5 (theme PHP)): The `?: [ '?' ]` fallback for a person with no display name never applies: `preg_split( '/\s+/', '' )` returns `[ '' ]`, which is truthy, so such a person gets empty initials and an empty first name (unless `first_name` is set) rather than `?`.

  Evidence: careers-industry/inc/chrome.php:117 (`$parts = preg_split( '/\s+/', trim( (string) $u->display_name ) ) ?: [ '?' ];`), :118-119 (initials and first name built from `$parts[0]`).

## `ci_render_footer`

- Id: `careers-industry/inc/chrome.php#ci_render_footer`
- Page: `/codebase/careers-industry/inc/chrome/#fn-ci_render_footer` (`docs/site/src/content/docs/codebase/careers-industry/inc/chrome.mdx`)

Builds the site's footer: the large logo and a line about the office, a column of links for each footer menu group, the Elsewhere links, and the bottom line with the legal links and the copyright.

- Runs when:
  - block `ci/footer`: the render callback registered in `inc/blocks.php`, after the school band when the block isn't inside the template part; the block is in `parts/footer.html`
- Calls:
  - `careers-industry/inc/parts.php#ci_part_text`
  - `careers-industry/inc/chrome.php#ci_lockup`
  - `careers-industry/inc/menus.php#ci_footer_columns`
  - `careers-industry/inc/menus.php#ci_is_external`
  - `careers-industry/inc/parts.php#ci_part_on`
  - `careers-industry/inc/menus.php#ci_footer_elsewhere`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `<footer class="foot">`: returned, not printed: the large lockup and about line, one column per footer menu group, the Elsewhere column, then the bottom line with Privacy notice and Terms of use links and the copyright year
- Assumes:
  - The about and bottom lines keep only `<i>`, `<b>`, `<em>`, `<strong>` and `<br>` (`wp_kses`); every other value is escaped.
  - A link to another site opens in a new tab and gets a ↗ after its label (`ci_is_external`).
  - The Privacy notice and Terms of use links show only with the Core plugin on (`cic_policy_url`) and the block's `showPolicy` on; the year is `wp_date( 'Y' )`, the site's time zone.
