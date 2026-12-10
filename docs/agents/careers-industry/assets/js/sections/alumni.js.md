# careers-industry/assets/js/sections/alumni.js

The Alumni page's five sections, drawn in the browser, and the cards of alumni who chose to show their profile.

The Alumni page invites graduates to stay connected and help current students start their careers. It is drawn in the browser by the theme's JavaScript, and this file holds its five sections: the page heading, "Stay in touch", ways to help, where alumni are now, and alumni events. A new page gets them in that order, with "Stay in touch" first so the page opens by asking alumni where they are now. A page saved earlier keeps its sections in the order they were saved, because its blocks hold their own order; only the order of the `SECTION` calls here, which becomes the `sections` list in `site-text.json`, changed. A page that still holds only the older `wp:ci/view` block, never switched to sections, would draw the new order too, because `pageHtml` in `site.js` draws a view's sections in the order they were registered. `ci_migrate_sections` switches such pages to sections once, so this is rare.

Page: `/codebase/careers-industry/assets/js/sections/alumni/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/alumni.mdx`)

Documented: 1. With facts: 1.

## `alumniCards`

- Id: `careers-industry/assets/js/sections/alumni.js#alumniCards`
- Page: `/codebase/careers-industry/assets/js/sections/alumni/#fn-alumniCards` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/alumni.mdx`)

Draws a grid of cards, one for each Public Alumni Profile: a photo or initials, the name, job, major and year, a few words about them, a portfolio link, and the ways they help.

- Runs when:
  - page-load `the alumni.now section`: only when `A.ALUMNI` is not empty
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.initials`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITE.SITE.majors`: through `A.SITE`; each major's short name, from `CI.site.majors`
- Sends:
  - output `div.pt-grid.al`: returned HTML: one `.pt-card` per alumnus or alumna, with a photo or initials, name, title and company, majors and year, about, a Portfolio link and the ways they help
- Assumes:
  - Its list is `A.ALUMNI`, the Public Alumni Profiles `cic_alumni_public` gives the page as `CI.site.alumni`, already cut down to what each person chose to show.
  - `a.photo` is a safe address from the server: it is escaped but not checked with `safeUrl`. `a.url` is checked to start `http://` or `https://`.

Known quirks:

- **question, open** (`alumni-cards-show-way-keys`, found batch 6 (theme JavaScript)): The Alumni page's cards show the ways an alum helps by their stored keys (`Mentoring`, `Talks`), not by the labels the alum chose from (`Mentoring students`, `Talks and panels`).

  This may be intended (shorter chips), but the wording on the public card differs from what the alum ticked on their profile. Ask the owner which is wanted.

  Evidence: alumni.js:13 writes `a.ways.map(function (w) { return '<span>' + A.esc(w) + '</span>'; })`. `cic_alumni_public` (careers-industry-core/inc/accounts/alumni.php:97) sends `array_values( array_intersect( (array) $pr['ways'], array_keys( CIC_ALUM_WAYS ) ) )`, which are the keys of `CIC_ALUM_WAYS` (alumni.php:17-22: `'Mentoring' => 'Mentoring students'`, `'Talks' => 'Talks and panels'`, …).
