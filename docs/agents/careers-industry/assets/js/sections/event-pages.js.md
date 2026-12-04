# careers-industry/assets/js/sections/event-pages.js

The sections of the five Event pages (Workshops, Guest Speakers, Exhibitions, Portfolio Reviews and Field Trips), drawn in the browser, and how the Portfolio Reviews page lists each Review Event's date.

The site has a page for each of five Event Types: Workshops, Guest Speakers, Exhibitions, Portfolio Reviews and Field Trips. The five pages have the same shape, so this one file draws them all, in the browser. Each page has five sections: its heading, the next date, what to expect, this season's dates, and how to get involved.

Page: `/codebase/careers-industry/assets/js/sections/event-pages/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/event-pages.mdx`)

Documented: 1. With facts: 1.

## `revRows`

- Id: `careers-industry/assets/js/sections/event-pages.js#revRows`
- Page: `/codebase/careers-industry/assets/js/sections/event-pages/#fn-revRows` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/event-pages.mdx`)

Writes the Portfolio Reviews page's rows for Review Events: each date, time, title, place and description, with a button to the Review Event's own page.

- Runs when:
  - page-load `the reviews.dates section`: on the Portfolio Reviews page, each time it is drawn, only when `A.CI.revs` has at least one row
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the reviews page links each date to its own page
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.evRows`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.revLabel`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.revs`: passed in as `list` by the section; built by `cic_rev_for_site()` (upcoming Review Events that are no Event's own)
  - global `ME`: not directly: `revLabel` reads the signed-in account, whose approved kind picks the button's words
- Sends:
  - output `article.ev`: returned HTML, one per row, each with a link to the row's `rev` address; for an empty list, `evRows([])`'s empty-list text
- Assumes:
  - Each row has `date` as `Y-m-d`, and `time`, `t`, `loc`, `desc` and `rev` as strings: `r.time.toUpperCase()` throws on a row without `time`.
  - The date is read at noon in the visitor's own time zone, so the day shown is the row's `date` whatever the zone.
  - Every row value goes through `esc` (the `rev` address too, with no `safeUrl` check); `revLabel()`'s answer is put in the `aria-label` with its tags stripped but not escaped, and in the link as it is.

Known quirks:

- **dead-code, open** (`event-pages-rev-rows-empty-branch-unused`, found pilot (Events)): The empty-list branch (`if (!list.length) return evRows([])`) never runs, because its only caller, the `reviews.dates` section, calls `revRows` only when `revs.length` is non-zero.

  Evidence: careers-industry/assets/js/sections/event-pages.js:36, 64.
