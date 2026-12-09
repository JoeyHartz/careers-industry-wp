# careers-industry/assets/js/sections/home.js

The Home page's seven sections, drawn in the browser, and the search box under the hero's heading.

The Home page is drawn in the browser by the theme's JavaScript. This file holds its seven sections: the hero with its big heading, "This week", the strip of names, the path through the degree year by year, the ways to work with students for partners, the upcoming dates, and "Where to start".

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
