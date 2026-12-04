# careers-industry/assets/js/sections/home.js

The Home page's seven sections, drawn in the browser, and the search box under the hero's heading.

The Home page is drawn in the browser by the theme's JavaScript. This file holds its seven sections: the hero with its big heading, "This week", the strip of names, the path through the degree year by year, the ways in for partners, the dates to mark, and "Start here".

Page: `/codebase/careers-industry/assets/js/sections/home/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/home.mdx`)

Documented: 1. With facts: 1.

## `homeFinder`

- Id: `careers-industry/assets/js/sections/home.js#homeFinder`
- Page: `/codebase/careers-industry/assets/js/sections/home/#fn-homeFinder` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/home.mdx`)

Writes the search box under the hero's heading: its label, the text box and an empty place for the suggestion buttons.

- Runs when:
  - page-load `the home.hero section`: each time `site.js` draws it: inside the full hero, and as the whole of its `core` (feature) version
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `div.finder`: returned HTML: a label, the text box `#home-find` with its placeholder, and the empty `#home-chips` where `renderHomeChips` puts its buttons
- Assumes:
  - `site.js` brings the box to life afterwards: `setupWidgets` runs `renderHomeChips` and `typewriter` when `#home-chips` is on the page, and its `input` and `keydown` listeners answer typing and Enter in `#home-find`.

Known quirks:

- **bug, open** (`home-finder-placeholder-overwritten`, found batch 6 (theme JavaScript)): Staff can change the hero search box's placeholder wording (`Home|Hero › Finder placeholder`), but visitors never see it: site.js's `typewriter` writes its own examples over it as soon as the page is drawn.

  The key is listed in `careers-industry/inc/site-text.json` (line 974), so the block editor offers it for editing, but a change to it has no visible effect for visitors. The T wording shows only while `step()` holds back, for example when the tab is hidden. Either typewriter should start from, or include, the T wording, or the key should be dropped.

  Evidence: home.js:13 writes `placeholder="' + attr(T('Home|Hero › Finder placeholder', 'Try “credit”')) + '"`. site.js:1202 (`setupWidgets`) runs `typewriter()` whenever `#home-chips` is on the page. typewriter's first `step()` runs at once and sets `input.placeholder = p.slice(0, ci) + …` from its own hard-coded `phrases` (site.js:978, 987). For reduced motion it sets `input.placeholder = 'Try “credit”, “portfolio” or “sponsor”'` (site.js:977). Neither reads the T value.
