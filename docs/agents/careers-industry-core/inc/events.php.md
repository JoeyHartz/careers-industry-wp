# careers-industry-core/inc/events.php

The site's lists of Events. Builds the list of upcoming Published Events the theme shows, keeps a saved copy of it, throws the copy away when an Event changes, and serves it at /wp-json/ci/v1/events.

The home page, Fairs & Events and each Event Type's page list the Events still to come. This file builds that list: every upcoming Published Event that isn't Cancelled, shaped the way the theme reads it.

Page: `/codebase/careers-industry-core/inc/events/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Functions: 6. Documented: 6. With facts: 0.

## `cic_ev_tz`

- Id: `careers-industry-core/inc/events.php#cic_ev_tz`
- Lines: 11–17, hash `f9da64925f`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_ev_tz` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Hands back the time zone every Event is entered and shown in: Chicago.

- Facts: none recorded yet.

## `cic_ev_pages`

- Id: `careers-industry-core/inc/events.php#cic_ev_pages`
- Lines: 20–28, hash `6452121e66`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_ev_pages` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Lists the Event Types: the key the code uses for each, and the name visitors and staff see.

- Facts: none recorded yet.

## `cic_events_for_site`

- Id: `careers-industry-core/inc/events.php#cic_events_for_site`
- Lines: 35–46, hash `90fc619f5a`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_events_for_site` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Hands out the list of upcoming Events, one entry per Event, from the saved copy when there is one.

- Facts: none recorded yet.

## `cic_events_for_site_build`

- Id: `careers-industry-core/inc/events.php#cic_events_for_site_build`
- Lines: 49–88, hash `104310b3a2`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_events_for_site_build` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Builds the list of upcoming Events from the database: each Published Event that hasn't ended and isn't Cancelled, soonest first, shaped for the theme.

- Facts: none recorded yet.

## `cic_events_for_lists`

- Id: `careers-industry-core/inc/events.php#cic_events_for_lists`
- Lines: 96–101, hash `70d6316c04`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_events_for_lists` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Makes the list the site's pages show: the upcoming Events with the Expo added and each Series shown once.

- Facts: none recorded yet.

## `cic_ev_site_bust`

- Id: `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Lines: 104–108, hash `0c4a76072a`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_ev_site_bust` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Throws away three saved copies after an Event changes: the list of Events, the Site calendar, and the slugs recently not found.

- Facts: none recorded yet.
