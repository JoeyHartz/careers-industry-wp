# careers-industry-core/inc/events/store.php

The Event record. How an Event is stored in WordPress, the lookups every other part of Events uses to read it, its address upkeep, and two one-time clean-ups.

This file is where an Event is kept. It tells WordPress about a new kind of content, Events, and about the facts saved with each one. Then it gives the rest of the plugin one place to read them: an Event's facts, its page's contents, its sign-up key, and lists of Events.

Page: `/codebase/careers-industry-core/inc/events/store/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Functions: 14. Documented: 14. With facts: 0.

## `cic_event_view`

- Id: `careers-industry-core/inc/events/store.php#cic_event_view`
- Lines: 89–155, hash `27b1f10e72`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Gathers everything an Event's own page shows: its title, state, date, place, description, photo, breadcrumb, sign-up, booking, other dates and Add to calendar link.

- Facts: none recorded yet.

## `cic_event_password_shown`

- Id: `careers-industry-core/inc/events/store.php#cic_event_password_shown`
- Lines: 161–163, hash `8ec0dbac47`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_password_shown` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Says whether an Event's page should show WordPress's password form instead of the Event: it has a password the visitor hasn't given.

- Facts: none recorded yet.

## `cic_event_key`

- Id: `careers-industry-core/inc/events/store.php#cic_event_key`
- Lines: 166–168, hash `859e009779`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Makes an Event's sign-up key: a code of 32 letters and digits made from its ID, which never changes.

- Facts: none recorded yet.

## `cic_event_by_key`

- Id: `careers-industry-core/inc/events/store.php#cic_event_by_key`
- Lines: 171–187, hash `65af5dc325`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_by_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Finds the Event that has a given sign-up key, in any status but the Trash.

- Facts: none recorded yet.

## `cic_event_facts`

- Id: `careers-industry-core/inc/events/store.php#cic_event_facts`
- Lines: 190–214, hash `b5aea437ca`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Reads every fact of an Event from its post meta, each as the right kind of value, with a default for any fact never saved.

- Facts: none recorded yet.

## `cic_event_people`

- Id: `careers-industry-core/inc/events/store.php#cic_event_people`
- Lines: 220–223, hash `c02eb1ea4d`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Counts the people an Event has now: its live sign-ups, plus the people of its Review Event when it has one.

- Facts: none recorded yet.

## `cic_event_save_facts`

- Id: `careers-industry-core/inc/events/store.php#cic_event_save_facts`
- Lines: 226–244, hash `aa5925f539`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_save_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Saves an Event's cleaned facts as its post meta.

- Facts: none recorded yet.

## `cic_event_upkeep_slug`

- Id: `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Lines: 251–268, hash `b885ed48e2`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_upkeep_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Keeps a Published Event's address in step with its title and start date, and remembers the address it had so old links still arrive.

- Facts: none recorded yet.

## `cic_events_query`

- Id: `careers-industry-core/inc/events/store.php#cic_events_query`
- Lines: 314–387, hash `b8bdc2241c`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_query` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Finds Events: upcoming, past, cancelled, drafts or all, optionally of one Event Type or one Series, a page at a time, soonest first.

- Facts: none recorded yet.

## `cic_events_v2_stale_keys`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_stale_keys`
- Lines: 390–400, hash `727d1b7530`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_stale_keys` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Picks the sign-up keys that belong to no Event on the site, so the one-time clean-up can remove them.

- Facts: none recorded yet.

## `cic_events_v2_keeps_rev`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_keeps_rev`
- Lines: 407–416, hash `a152d6ca10`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_keeps_rev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Says whether the one-time clean-up keeps a Review Event: yes for the Expo's and for one tied to an Event on the site.

- Facts: none recorded yet.

## `cic_events_v2_clear`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Lines: 425–462, hash `3e905e57ff`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_clear` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Once per site, removes what the Webtools calendar, which the site once read its Events from, left behind: sign-ups and Review Events that belong to no Event, and the old settings and saved copies.

- Facts: none recorded yet.

## `cic_events_v3_slugs`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v3_slugs`
- Lines: 473–489, hash `854659c088`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v3_slugs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Works out the new addresses of the Expo's Review Events, in the title-and-date form, for those whose address changes.

- Facts: none recorded yet.

## `cic_events_v3_reslug`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
- Lines: 495–512, hash `b1de96fe95`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v3_reslug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Once per site, gives the Expo's Review Events their new addresses.

- Facts: none recorded yet.
