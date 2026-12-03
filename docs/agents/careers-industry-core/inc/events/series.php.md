# careers-industry-core/inc/events/series.php

Duplicate and the Series. How staff copy an Event to run it again, and how the original and its copies are kept together as one Series.

Staff often run the same Event again: a Resume Clinic every few weeks, say. This file gives them a Duplicate button. It makes a Draft copy with the same title, description, place and settings, but no date, and its Details box already has the original's time of day filled in.

Page: `/codebase/careers-industry-core/inc/events/series/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Functions: 13. Documented: 13. With facts: 0.

## `cic_event_series_id`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_id`
- Lines: 14–19, hash `cf340b86f6`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Picks the Series a copy joins: the original's, or a new one named after the original, like `s412`.

- Facts: none recorded yet.

## `cic_event_series_taken`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_taken`
- Lines: 22–26, hash `710dbb2c46`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_taken` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Says whether any Event but one, in any state, the Trash included, carries a given Series.

- Facts: none recorded yet.

## `cic_event_duplicate_times`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_times`
- Lines: 36–52, hash `66e526802b`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_times` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Works out the time of day a copy's Details box shows: from, to and all day.

- Facts: none recorded yet.

## `cic_event_duplicate_meta`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_meta`
- Lines: 59–75, hash `96523cad88`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_meta` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Picks the facts a copy gets from its original: everything staff set, but no date, and the Series.

- Facts: none recorded yet.

## `cic_event_duplicate_form`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_form`
- Lines: 84–102, hash `3f6a53f2b1`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_form` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Fills in a copy's Details box as if staff had typed it: no date, the original's time of day, and its other facts.

- Facts: none recorded yet.

## `cic_event_duplicate_rev_settings`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_rev_settings`
- Lines: 109–124, hash `3a431cddc2`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_rev_settings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Picks the booking settings a copy carries from its original's Review Event, until the copy gets its own: Slot length, gap, Event Format, reviews per student, when booking opens and closes, and approval.

- Facts: none recorded yet.

## `cic_event_series_cell`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_cell`
- Lines: 127–129, hash `aff56ee080`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

What the Series column of All events says: "3 dates", or a dash for an Event in no Series or alone in one.

- Facts: none recorded yet.

## `cic_event_duplicate`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Lines: 139–188, hash `b41a79fc10`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Makes a Draft copy of an Event, with its title, free area, photo and facts but no date, its own sign-up key, and in the original's Series.

- Facts: none recorded yet.

## `cic_event_series_unlink`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_unlink`
- Lines: 191–197, hash `62bf76304f`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_unlink` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Takes one Event out of its Series. The others stay together.

- Facts: none recorded yet.

## `cic_event_series_members`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_members`
- Lines: 204–222, hash `8b8ef6b95c`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_members` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Finds the Events of a Series, in any state but the Trash, earliest first, with those that have no date yet last.

- Facts: none recorded yet.

## `cic_event_series_fields`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_fields`
- Lines: 228–230, hash `1fc5e1ea61`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Writes the hidden fields of a Duplicate or Unlink form: which action, which Event, and its nonce.

- Facts: none recorded yet.

## `cic_event_duplicate_button`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_button`
- Lines: 233–235, hash `d4609a01bc`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_button` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Writes a Duplicate button in a small form of its own, for a row of the All events list.

- Facts: none recorded yet.

## `cic_event_series_box`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_box`
- Lines: 242–270, hash `8720df057e`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Draws this file's part of the Details box: the Duplicate button, and, for an Event in a Series, a row listing the Series' other Events with Unlink from this Series.

- Facts: none recorded yet.
