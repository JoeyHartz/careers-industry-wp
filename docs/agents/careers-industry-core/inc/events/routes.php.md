# careers-industry-core/inc/events/routes.php

Event addresses. How each Event gets its address under its Event Type's page, how WordPress finds the Event an address names, and how old addresses keep working.

Every Event has its own page, at an address like `/events/workshops/resume-clinic-2027-02-09/`: the page of its Event Type, then its slug. This file builds those addresses, and teaches WordPress what they mean.

Page: `/codebase/careers-industry-core/inc/events/routes/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Documented: 10. With facts: 10.

## `cic_event_bases`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_bases`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_bases` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Finds the pages Events sit under: Fairs & Events, and one page for each Event Type. It hands back the path of each.

- Runs when:
  - hook `init`: priority 19, to add one rewrite rule per base page, and priority 21, to compare the bases' signature with the option `cic_event_rewrite`
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_pages`
- Called by:
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
- Reads:
  - global `$GLOBALS['cic_event_bases']`: the answer kept for the request; set to null at `clean_post_cache` for a page and at `add_option_ci_pages` / `update_option_ci_pages`
  - option `ci_pages`: the page ID for `events` and for each Event Type key
  - post `page`: each base page's status (Published only) and path (`get_page_uri`)
- Writes:
  - global `$GLOBALS['cic_event_bases']`

## `cic_event_url`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_url`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Builds an Event's full web address, like `https://…/events/workshops/resume-clinic-2027-02-09/`.

- Runs when:
  - filter `post_type_link`: for a Published `ci_event` only
  - hook `template_redirect`: priority 1: the Event's own address, to compare with the one asked for
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/events/routes.php#cic_event_bases`
  - `careers-industry-core/inc/events/rules.php#cic_event_path`
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Reads:
  - post `ci_event`: type, status and `post_name`
  - post-meta `cic_ev_type`
  - option `permalink_structure`: empty: the plain `/?ci_event=` form
- Assumes:
  - Anything that is not a `ci_event` gets the home page's address, not an error.

## `cic_event_resolve`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_resolve`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_resolve` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Says which Event a slug names, and whether the visitor used an old address and must be sent on.

- Runs when:
  - filter `request`: priority 11, handed to `cic_event_route_vars` with `cic_event_id_by_slug` and `cic_event_id_by_old_slug` as its lookups
  - test `dev/checks.php`: lifted and run with made-up lookups
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Both lookups return a Published Event's ID or 0.

## `cic_event_next_slugs`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_next_slugs`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_next_slugs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Works out an Event's new address and its list of earlier ones, when its address may have changed.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Assumes:
  - `$current` is `''` for an Event never addressed, so no draft slug is kept as an old address.

## `cic_event_id_by_slug`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_id_by_slug`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_id_by_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Finds the Published Event whose address is this slug now, and hands back its ID, or 0.

- Runs when:
  - filter `request`: priority 11, passed by name to `cic_event_resolve` as its `$by_slug` lookup
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_event`: one Published Event with `post_name` equal to the slug, ID only

## `cic_event_id_by_old_slug`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_id_by_old_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Finds the Published Event that once had this slug, and hands back its ID, or 0. It remembers slugs no Event had for a few minutes, so the search isn't repeated.

- Runs when:
  - filter `request`: priority 11, passed by name to `cic_event_resolve` as its `$by_old_slug` lookup
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `cic_ev_old_miss`: slugs recently looked for and not found: answered 0 at once
  - post `ci_event`: up to 20 Published Events whose `cic_ev_old_slugs` text holds the slug in quotes (`LIKE`)
  - post-meta `cic_ev_old_slugs`: each match's list, checked exactly
- Writes:
  - transient `cic_ev_old_miss`: the slug added for 5 minutes on a miss, while the list holds under 500 and the slug is at most 200 characters
- Assumes:
  - `cic_ev_site_bust` deletes `cic_ev_old_miss` whenever an Event changes, so a slug that starts working is not held as a miss.

## `cic_event_route_vars`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_route_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Decides what an address means before WordPress looks anything up: a real page, an Event (by its current or old slug), or nothing to do with Events.

- Runs when:
  - filter `request`: priority 11; its `route` is stored in `$GLOBALS['cic_event_route']` when not null
  - test `dev/checks.php`: lifted and run with made-up callbacks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `ci_event`: the query variable from an Event rewrite rule or `/?ci_event=`
  - request `ci_rev`: the Portfolio Reviews page's query variable, taken as an Event's slug when no Review Event has it
  - request `preview`: a preview is left as it is
- Assumes:
  - The four callbacks are pure lookups as described in its docblock; in real use `$resolve` is `cic_event_resolve` with the two slug lookups.
  - A Published page at the request path wins over an Event, previews of it included.

Known quirks:

- **dead-code, open** (`event-route-moved-ternary-no-effect`, found pilot (Events)): Both branches of `$moved ? [ 'id' => $hit['id'], 'redirect' => $hit['redirect'] ] : $hit` give the same value, so `$moved` has no effect on the answer.

  `$resolve` is `cic_event_resolve`, which returns only `id` and `redirect`, so the rebuilt array equals `$hit`. `$moved` is set to true only on the `ci_rev` branch (an Event's slug asked for under the Portfolio Reviews page), and is read nowhere else. Such a request gets `redirect` false when the slug is the Event's current one. The visitor is still sent on, because the `template_redirect` code compares paths in `cic_event_needs_redirect`. That function's docblock says `$moved` means "an old one or under the wrong base", but its only caller passes `$GLOBALS['cic_event_route']['redirect']`, which is true only for an old slug. When the first lookup finds an Event, the `ci_rev` branch also calls `$resolve` for the same slug a second time (lines 214 and 236), so the same slug queries run twice for one request. Either the ternary was meant to force `redirect` to true when moved, or it can go.

  Evidence: careers-industry-core/inc/events/routes.php:212-218, 236, 247-250; routes.php:78-91 (cic_event_resolve returns only id, redirect); routes.php:282, 363.

## `cic_event_needs_redirect`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_needs_redirect`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_needs_redirect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Says whether a visitor who reached a Published Event must be sent to the Event's own address.

- Runs when:
  - hook `template_redirect`: priority 1, for a Published `ci_event` that is not a preview; `$moved` is `$GLOBALS['cic_event_route']['redirect']`
  - test `dev/checks.php`: lifted and run by the checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - `$have` is `$wp->request` and `$home_path` the path of `home_url( '/' )`, both as WordPress gives them.

## `cic_query_key_name`

- Id: `careers-industry-core/inc/events/routes.php#cic_query_key_name`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_query_key_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Gives the name PHP would read from one part of an address's query, like `r=12`, using PHP's own rules.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/routes.php#cic_event_redirect_to`

## `cic_event_redirect_to`

- Id: `careers-industry-core/inc/events/routes.php#cic_event_redirect_to`
- Page: `/codebase/careers-industry-core/inc/events/routes/#fn-cic_event_redirect_to` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/routes.mdx`)

Builds the address a visitor is sent to: the Event's own address, with the visitor's own query kept, like a Reviewer's `?r=12&t=abc`.

- Runs when:
  - hook `template_redirect`: priority 1, when `cic_event_needs_redirect` says yes; the caller then sends `wp_safe_redirect( …, 301 )`, with `cic_no_store` first when a query was kept
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/routes.php#cic_query_key_name`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - `$query` is the raw `QUERY_STRING`; each kept part is copied byte for byte, so the caller relies on `wp_safe_redirect` to check the host.
