# careers-industry/inc/event-page.php

How the theme draws an Event's own page from the facts the plugin gives it, and which picture an Event without a photo shows.

Each Event has its own page on the site, like `/events/workshops/resume-clinic-2027-03-16/`. This file draws that page: the title, a Cancelled or "has passed" notice, when and where, the photo, the description, the sign-up button or booking area, the Add to calendar button, the free area staff fill with blocks, and the Event's other dates.

Page: `/codebase/careers-industry/inc/event-page/` (`docs/site/src/content/docs/codebase/careers-industry/inc/event-page.mdx`)

Documented: 3. With facts: 3.

## `ci_event_html`

- Id: `careers-industry/inc/event-page.php#ci_event_html`
- Page: `/codebase/careers-industry/inc/event-page/#fn-ci_event_html` (`docs/site/src/content/docs/codebase/careers-industry/inc/event-page.mdx`)

Builds an Event page's HTML from the plugin's view of the Event and the free area's HTML. It reads nothing from WordPress, so it can be tested with made-up facts.

- Runs when:
  - test `dev/checks.php`: lifted and run with made-up views
- Called by:
  - `careers-industry/inc/event-page.php#ci_render_event`
- Sends:
  - output `section.ev-head + div.ev-body`: returned, not printed: the heading and facts, the photo, description paragraphs, the sign-up or booking place, link and Add to calendar buttons, then the free area and Other dates when present
- Assumes:
  - `$v` is `cic_event_view()`'s answer: `crumbs` is a list of `[ label, url ]`, `link` is null or `[ url, label ]`, `others` is a list of `{ when, url }`, `signup` is null or `{ key, ts }`; a missing key reads as empty.
  - `img`, `link[0]`, `ics` and each crumb's and other date's `url` go through `esc_url`; every text value through `esc_html` or `esc_attr`; `desc` is split into paragraphs at blank lines.
  - `$content` is the Event's `post_content` already run through `the_content`; it is added as it is, unescaped, and only when it is not blank.
  - Only one sign-up or booking place is printed: a non-empty `rev` (the booking area, Past too), else `booking` on (an empty hidden booking place), else a `signup` while the state is neither `cancelled` nor `past`. `site.js` fills them; this function prints them empty.
  - `aud` `S` or `P` adds "For students" or "For partners" to the facts line; `SP` (or a missing `aud`) adds nothing.
  - It reads no WordPress state and prints nothing: the caller prints the string it returns.

Known quirks:

- **question, open** (`event-crumbs-not-a-nav-landmark`, found batch 9 (Learn lessons: parts 1–4 and 6)): The breadcrumb trail on an Event's page (and on most other pages) is a plain `<div class="crumbs">`, not a `<nav>` landmark, while the theme's own ci/breadcrumbs block writes `<nav class="crumbs" aria-label="Breadcrumb">`. So screen reader users can jump to the trail on some pages but not on others.

  Possibly intended; ask the owner.

  Evidence: ci_event_html's first line: `$h = '<section class="wrap phead ev-head"><div class="crumbs">';`. The same `<div class="crumbs">` is in ci_phead (careers-industry/inc/blocks.php), ci_pathway_page_html (careers-industry/inc/pathway-page.php), phead in careers-industry/assets/js/account.js and pageHead in careers-industry/assets/js/site.js. The ci/breadcrumbs render_callback in careers-industry/inc/block-styles.php writes `<nav class="crumbs" aria-label="Breadcrumb">`.

## `ci_render_event`

- Id: `careers-industry/inc/event-page.php#ci_render_event`
- Page: `/codebase/careers-industry/inc/event-page/#fn-ci_render_event` (`docs/site/src/content/docs/codebase/careers-industry/inc/event-page.mdx`)

Draws an Event's whole page inside the same `<main>` the other pages use: the facts and free area, or a password form, or only the title when the plugin is off.

- Calls:
  - `careers-industry/inc/event-page.php#ci_event_html`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/events/store.php#cic_event_password_shown`
  - `careers-industry/inc/blocks.php#ci_phead`
  - `careers-industry/inc/setup.php#ci_plain`
- Called by:
  - `careers-industry/inc/blocks.php#ci_render_page_area`
- Reads:
  - post `ci_event`: the Event's title (only when the Core plugin is off or the password form shows) and `post_content`
- Sends:
  - event `the_content`: a WordPress filter, on the Event's `post_content`, only once the password check has passed
  - output `<main id="view">`: returned, not printed: `ci-native ci-event` with the page, or `ci-generic` with the title alone or the title and `get_the_password_form()`
- Assumes:
  - `$post` is a `ci_event` post; `ci_render_page_area` checks the post type before handing it here.
  - Without the Core plugin (`cic_event_view` missing) the page is the title alone; with `cic_event_view` but no `cic_event_password_shown`, the facts are shown with no password check.
  - The password check runs before `cic_event_view` and `the_content`, so neither the facts nor the free area are read behind the password form.

## `ci_event_default_img`

- Id: `careers-industry/inc/event-page.php#ci_event_default_img`
- Page: `/codebase/careers-industry/inc/event-page/#fn-ci_event_default_img` (`docs/site/src/content/docs/codebase/careers-industry/inc/event-page.mdx`)

Gives the address of the picture an Event with no photo shows: one for each Event Type, or a general one.

- Runs when:
  - filter `cic_event_default_img`: an anonymous function in this file, priority 10, 2 arguments; it ignores the value it is given and returns this function's answer for the type
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_THEME_URI`: the theme's address, ending in `/` (functions.php)
- Assumes:
  - `$type` is an Event Type slug (`workshops`, `speakers`, `exhibitions`, `reviews`, `field-trips`); any other value, or `''`, gives `default.svg`.
  - The six pictures exist as `careers-industry/assets/img/events/<type>.svg` and `default.svg`; nothing checks the file is there.

Known quirks:

- **question, open** (`event-default-img-ignores-earlier-filters`, found pilot (Events)): The theme's `cic_event_default_img` filter callback ignores the `$img` it is given and always returns the theme's picture, so a default picture chosen by a filter at an earlier priority is silently overridden: is that intended?

  The plugin always starts the filter with `''`, so nothing breaks today. Returning `$img` when it is not empty would let other filters choose a picture.

  Evidence: careers-industry/inc/event-page.php:97-104; careers-industry-core/inc/events/store.php:112; careers-industry-core/inc/events.php:73.
