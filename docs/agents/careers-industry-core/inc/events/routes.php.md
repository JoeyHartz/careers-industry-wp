# careers-industry-core/inc/events/routes.php

Event addresses. How each Event gets its address under its Event Type's page, how WordPress finds the Event an address names, and how old addresses keep working.

Every Event has its own page, at an address like `/events/workshops/resume-clinic-2027-02-09/`: the page of its Event Type, then its slug. This file builds those addresses, and teaches WordPress what they mean.

Page: `/codebase/careers-industry-core/inc/events/routes/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Functions: 10. Documented: 10. With facts: 0.

## `cic_event_bases`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_bases`
- Lines: 11–30, hash `c97dfb9627`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_bases` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Finds the pages Events sit under: Fairs & Events, and one page for each Event Type. It hands back the path of each.

- Facts: none recorded yet.

## `cic_event_url`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_url`
- Lines: 51–63, hash `f418c8711f`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Builds an Event's full web address, like `https://…/events/workshops/resume-clinic-2027-02-09/`.

- Facts: none recorded yet.

## `cic_event_resolve`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_resolve`
- Lines: 78–91, hash `e8061ea518`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_resolve` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Says which Event a slug names, and whether the visitor used an old address and must be sent on.

- Facts: none recorded yet.

## `cic_event_next_slugs`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_next_slugs`
- Lines: 94–106, hash `7ba2af0240`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_next_slugs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Works out an Event's new address and its list of earlier ones, when its address may have changed.

- Facts: none recorded yet.

## `cic_event_id_by_slug`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_id_by_slug`
- Lines: 109–122, hash `9fb23f59e4`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_id_by_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Finds the Published Event whose address is this slug now, and hands back its ID, or 0.

- Facts: none recorded yet.

## `cic_event_id_by_old_slug`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`
- Lines: 129–162, hash `a792d48e12`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_id_by_old_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Finds the Published Event that once had this slug, and hands back its ID, or 0. It remembers slugs no Event had for a few minutes, so the search isn't repeated.

- Facts: none recorded yet.

## `cic_event_route_vars`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`
- Lines: 206–252, hash `3eafe21919`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_route_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Decides what an address means before WordPress looks anything up: a real page, an Event (by its current or old slug), or nothing to do with Events.

- Facts: none recorded yet.

## `cic_event_needs_redirect`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_needs_redirect`
- Lines: 285–299, hash `6e98d60cda`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_needs_redirect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Says whether a visitor who reached a Published Event must be sent to the Event's own address.

- Facts: none recorded yet.

## `cic_query_key_name`

- Id: `careers-industry-core/inc/events/routes.php#cic_query_key_name`
- Lines: 307–314, hash `0ea37f978f`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_query_key_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Gives the name PHP would read from one part of an address's query, like `r=12`, using PHP's own rules.

- Facts: none recorded yet.

## `cic_event_redirect_to`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_redirect_to`
- Lines: 322–346, hash `80897da32c`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_redirect_to` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Builds the address a visitor is sent to: the Event's own address, with the visitor's own query kept, like a Reviewer's `?r=12&t=abc`.

- Facts: none recorded yet.
