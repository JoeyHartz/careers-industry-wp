# careers-industry-core/inc/reviews/events.php

Review Events themselves. Their IDs and addresses, their settings, reading one from the database, the Expo's Review Event page under Portfolio Reviews, and the details the Reviews page and an Event's page show.

A Review Event is one row in the plugin's own Review Events table. This file is about that row: how its ID and its address are made, what its settings are when staff haven't changed them, and how the rest of the code reads it.

Page: `/codebase/careers-industry-core/inc/reviews/events/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Functions: 15. Documented: 15. With facts: 0.

## `cic_rev_id`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_id`
- Lines: 14–16, hash `330db0c1b1`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Makes the ID of a new Review Event that isn't an Event's, from where it came from and the day it starts on.

- Facts: none recorded yet.

## `cic_rev_next_id`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_next_id`
- Lines: 22–24, hash `5f23faad65`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_next_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Says what a Review Event's ID will be once it starts at a new time: an Event's keeps its own for life, the Expo's takes its new day's.

- Facts: none recorded yet.

## `cic_rev_is_expo_uid`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_is_expo_uid`
- Lines: 27–29, hash `47094ebad2`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_is_expo_uid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Says whether a Review Event's `uid` is the kind the site makes for the Expo: `expo-` followed by a number.

- Facts: none recorded yet.

## `cic_rev_slug`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_slug`
- Lines: 32–40, hash `5fd3c8b873`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Makes the address of a Review Event's page under Portfolio Reviews: its title, then its date, then `-2`, `-3` and so on when that address is taken.

- Facts: none recorded yet.

## `cic_rev_settings_defaults`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_settings_defaults`
- Lines: 43–53, hash `d136d10f85`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_settings_defaults` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The settings a Review Event has until staff change them: 20-minute Slots with no gap, one Review Session per student, booking open 7 days before and closed 24 hours before.

- Facts: none recorded yet.

## `cic_rev_event`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_event`
- Lines: 56–66, hash `bb32afcfbc`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Reads one Review Event from the database, by its ID or its address, with its settings filled in.

- Facts: none recorded yet.

## `cic_rev_page`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_page`
- Lines: 81–89, hash `2631e4caa8`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Finds the Portfolio Reviews page: its ID and its path, like `events/portfolio-reviews`, or nothing when it isn't published.

- Facts: none recorded yet.

## `cic_rev_url`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_url`
- Lines: 92–102, hash `713e274687`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The full web address of a Review Event's page: an Event's is the Event's own page, the Expo's is under Portfolio Reviews.

- Facts: none recorded yet.

## `cic_rev_format`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_format`
- Lines: 105–111, hash `31e2e11957`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_format` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Says how a Review Event is held, its Event Format: `in-person`, `virtual` or `hybrid`. Staff's choice when they made one, otherwise a guess from the place.

- Facts: none recorded yet.

## `cic_rev_page_row`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_page_row`
- Lines: 158–161, hash `eec3a6c4dd`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_page_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Finds the Review Event whose page is at this address under Portfolio Reviews. Only a Review Event that isn't an Event's has a page there.

- Facts: none recorded yet.

## `cic_rev_requested`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_requested`
- Lines: 164–171, hash `6f7e8f92d0`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_requested` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The Review Event this page is for, when the address asks for one that may be shown: known, not an Event's, not cancelled, and open to the public.

- Facts: none recorded yet.

## `cic_rev_upcoming_rows`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`
- Lines: 239–249, hash `8e5880ea24`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_upcoming_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

Every Review Event still to come that the lists may show, soonest first, with settings filled in.

- Facts: none recorded yet.

## `cic_rev_time`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_time`
- Lines: 252–254, hash `1de98b4568`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_time` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

One line saying a Review Event's times in Chicago, like `6–8 pm`, or `All day`.

- Facts: none recorded yet.

## `cic_rev_for_site`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
- Lines: 260–281, hash `a616cca16b`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_for_site` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The dates the Reviews page lists: one entry for each upcoming Review Event that isn't an Event's, each with its own page.

- Facts: none recorded yet.

## `cic_rev_front`

- Id: `careers-industry-core/inc/reviews/events.php#cic_rev_front`
- Lines: 288–308, hash `7c0d2ac198`
- Page: `/codebase/careers-industry-core/inc/reviews/events/#fn-cic_rev_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/events.mdx`)

The details of the one Review Event this page shows, for the theme: the Expo's on its page under Portfolio Reviews, or an Event's own on the Event's page while it is open to the public.

- Facts: none recorded yet.
