# careers-industry/assets/js/sections/events.js

The sections of the Fairs & Events page, drawn in the browser, and the Subscribe and Copy the address links that end its list of Events.

The Fairs & Events page is drawn in the browser by the theme's JavaScript. This file holds that page's four sections: the page heading, the spring fair with its countdown, the Chicago Expo, and the season, which is the list of Events with its audience buttons.

Page: `/codebase/careers-industry/assets/js/sections/events/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/events.mdx`)

Documented: 1. With facts: 1.

## `evSubscribe`

- Id: `careers-industry/assets/js/sections/events.js#evSubscribe`
- Page: `/codebase/careers-industry/assets/js/sections/events/#fn-evSubscribe` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/events.mdx`)

Writes the Subscribe and Copy the address links for the Site calendar, or nothing when the page has no calendar address.

- Runs when:
  - page-load `the events.season section`: each time `site.js` draws it, in its full and its `core` (feature) version
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: checks both links, the copy and its message
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.calendar`: through `A.CI`; set by `ci_front_data` from `cic_event_cal_url()`, on the pages that list Events
- Sends:
  - output `p.ev-sub`: returned HTML: a `webcal://` Subscribe link, an `a.ev-sub-copy` link to the address itself and an empty `role="status"` span; `''` when the address does not start `http://` or `https://`
- Assumes:
  - The copy itself is done by this file's document `click` listener on `a.ev-sub-copy`, which writes the link's `href` to the clipboard and fills `.ev-sub-said`; this function only writes the markup.
  - The two labels come from `T` and go in as they are (changed wording has only `<` and `>` escaped); only the address goes through `esc`.

Known quirks:

- **bug, open** (`events-subscribe-webcal-swap-case-sensitive`, found pilot (Events)): The scheme check ignores case (`/^https?:\/\//i`) but the `webcal://` swap does not (`/^https?:\/\//`), so an address starting `HTTPS://` would get a Subscribe link that still points to `HTTPS://`.

  This does not happen today: the address comes from `cic_event_cal_url()` through `home_url()`, which gives a lowercase scheme. It only matters if the address ever comes from elsewhere. Adding `i` to the swap's pattern would fix it.

  Evidence: careers-industry/assets/js/sections/events.js:25-26; careers-industry-core/inc/events/calendar.php:131-133.
