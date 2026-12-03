# careers-industry-core/inc/events/store.php

The Event record. How an Event is stored in WordPress, the lookups every other part of Events uses to read it, its address upkeep, and two one-time clean-ups.

This file is where an Event is kept. It tells WordPress about a new kind of content, Events, and about the facts saved with each one. Then it gives the rest of the plugin one place to read them: an Event's facts, its page's contents, its sign-up key, and lists of Events.

Page: `/codebase/careers-industry-core/inc/events/store/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Documented: 14. With facts: 1.

## `cic_event_view`

- Id: `careers-industry-core/inc/events/store.php#cic_event_view`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Gathers everything an Event's own page shows: its title, state, date, place, description, photo, breadcrumb, sign-up, booking, other dates and Add to calendar link.

- Facts: none recorded yet.

## `cic_event_password_shown`

- Id: `careers-industry-core/inc/events/store.php#cic_event_password_shown`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_password_shown` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Says whether an Event's page should show WordPress's password form instead of the Event: it has a password the visitor hasn't given.

- Facts: none recorded yet.

## `cic_event_key`

- Id: `careers-industry-core/inc/events/store.php#cic_event_key`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Makes an Event's sign-up key: a code of 32 letters and digits made from its ID, which never changes.

- Facts: none recorded yet.

## `cic_event_by_key`

- Id: `careers-industry-core/inc/events/store.php#cic_event_by_key`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_by_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Finds the Event that has a given sign-up key, in any status but the Trash.

- Facts: none recorded yet.

## `cic_event_facts`

- Id: `careers-industry-core/inc/events/store.php#cic_event_facts`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Reads every fact of an Event from its post meta, each as the right kind of value, with a default for any fact never saved.

- Called by:
  - `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Facts: none recorded yet.

## `cic_event_people`

- Id: `careers-industry-core/inc/events/store.php#cic_event_people`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Counts the people an Event has now: its live sign-ups, plus the people of its Review Event when it has one.

- Facts: none recorded yet.

## `cic_event_save_facts`

- Id: `careers-industry-core/inc/events/store.php#cic_event_save_facts`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_save_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Saves an Event's cleaned facts as its post meta.

- Facts: none recorded yet.

## `cic_event_upkeep_slug`

- Id: `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_upkeep_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Keeps a Published Event's address in step with its title and start date, and remembers the address it had so old links still arrive.

- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_slug`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/routes.php#cic_event_next_slugs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_event`: the Event's status, title and current address (`post_name`)
  - post-meta `cic_ev_old_slugs`: whether the Event has been addressed before
- Writes:
  - table `wp_posts`: `post_name`, written directly with `$wpdb->update` so `save_post` is not entered again
  - post-meta `cic_ev_old_slugs`: the addresses it had, so old links keep arriving
- Assumes:
  - `$id` is an Event: it checks only that the post exists, is Published and has a start time.

## `cic_events_query`

- Id: `careers-industry-core/inc/events/store.php#cic_events_query`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_query` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Finds Events: upcoming, past, cancelled, drafts or all, optionally of one Event Type or one Series, a page at a time, soonest first.

- Facts: none recorded yet.

## `cic_events_v2_stale_keys`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_stale_keys`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_stale_keys` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Picks the sign-up keys that belong to no Event on the site, so the one-time clean-up can remove them.

- Facts: none recorded yet.

## `cic_events_v2_keeps_rev`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_keeps_rev`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_keeps_rev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Says whether the one-time clean-up keeps a Review Event: yes for the Expo's and for one tied to an Event on the site.

- Facts: none recorded yet.

## `cic_events_v2_clear`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_clear` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Once per site, removes what the Webtools calendar, which the site once read its Events from, left behind: sign-ups and Review Events that belong to no Event, and the old settings and saved copies.

- Facts: none recorded yet.

## `cic_events_v3_slugs`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v3_slugs`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v3_slugs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Works out the new addresses of the Expo's Review Events, in the title-and-date form, for those whose address changes.

- Facts: none recorded yet.

## `cic_events_v3_reslug`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v3_reslug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Once per site, gives the Expo's Review Events their new addresses.

- Facts: none recorded yet.
