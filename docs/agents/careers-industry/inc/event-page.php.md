# careers-industry/inc/event-page.php

How the theme draws an Event's own page from the facts the plugin gives it, and which picture an Event without a photo shows.

Each Event has its own page on the site, like `/events/workshops/resume-clinic-2027-03-16/`. This file draws that page: the title, a Cancelled or "has passed" notice, when and where, the photo, the description, the sign-up button or booking area, the Add to calendar button, the free area staff fill with blocks, and the Event's other dates.

Page: `/codebase/careers-industry/inc/event-page/` (`docs/site/src/content/docs/codebase/careers-industry/inc/event-page.mdx`)

Functions: 3. Documented: 3. With facts: 0.

## `ci_event_html`

- Id: `careers-industry/inc/event-page.php#ci_event_html`
- Lines: 12–78, hash `d5f3608f96`
- Page: `/codebase/careers-industry/inc/event-page/#fn-ci_event_html` (`docs/site/src/content/docs/codebase/careers-industry/inc/event-page.mdx`)

Builds an Event page's HTML from the plugin's view of the Event and the free area's HTML. It reads nothing from WordPress, so it can be tested with made-up facts.

- Facts: none recorded yet.

## `ci_render_event`

- Id: `careers-industry/inc/event-page.php#ci_render_event`
- Lines: 81–90, hash `85924334fe`
- Page: `/codebase/careers-industry/inc/event-page/#fn-ci_render_event` (`docs/site/src/content/docs/codebase/careers-industry/inc/event-page.mdx`)

Draws an Event's whole page inside the same ` ` the other pages use: the facts and free area, or a password form, or only the title when the plugin is off.

- Facts: none recorded yet.

## `ci_event_default_img`

- Id: `careers-industry/inc/event-page.php#ci_event_default_img`
- Lines: 93–96, hash `7ca62bf12f`
- Page: `/codebase/careers-industry/inc/event-page/#fn-ci_event_default_img` (`docs/site/src/content/docs/codebase/careers-industry/inc/event-page.mdx`)

Gives the address of the picture an Event with no photo shows: one for each Event Type, or a general one.

- Facts: none recorded yet.
