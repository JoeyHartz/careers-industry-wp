# careers-industry-core/inc/events/series.php

Duplicate and the Series. How staff copy an Event to run it again, and how the original and its copies are kept together as one Series.

Staff often run the same Event again: a Resume Clinic every few weeks, say. This file gives them a Duplicate button. It makes a Draft copy with the same title, description, place and settings, but no date, and its Details box already has the original's time of day filled in.

Page: `/codebase/careers-industry-core/inc/events/series/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Documented: 13. With facts: 13.

## `cic_event_series_id`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_id`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Picks the Series a copy joins: the original's, or a new one named after the original, like `s412`.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`

## `cic_event_series_taken`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_taken`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_taken` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Says whether any Event but one, in any state, the Trash included, carries a given Series.

- Called by:
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Reads:
  - table `wp_postmeta`: `cic_ev_series` rows
  - table `wp_posts`: only `ci_event` posts, in any status, the Trash included

## `cic_event_duplicate_times`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_times`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_times` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Works out the time of day a copy's Details box shows: from, to and all day.

- Runs when:
  - test `dev/checks.php`
- Calls:
  - `careers-industry-core/inc/events/rules.php#cic_event_form_values`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`

## `cic_event_duplicate_meta`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_meta`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_meta` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Picks the facts a copy gets from its original: everything staff set, but no date, and the Series.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`

## `cic_event_duplicate_form`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_form`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_form` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Fills in a copy's Details box as if staff had typed it: no date, the original's time of day, and its other facts.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`

## `cic_event_duplicate_rev_settings`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_rev_settings`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_rev_settings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Picks the booking settings a copy carries from its original's Review Event, until the copy gets its own: Slot length, gap, Event Format, reviews per student, when booking opens and closes, and approval.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`

## `cic_event_series_cell`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_cell`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

What the Series column of All events says: "3 dates", or a dash for an Event in no Series or alone in one.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

## `cic_event_duplicate`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Makes a Draft copy of an Event, with its title, free area, photo and facts but no date, its own sign-up key, and in the original's Series.

- Runs when:
  - admin `admin_post_cic_event_duplicate`: a POST, after its nonce and `manage_options` are checked (from a hook in `series.php`)
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-duplicate` helper route of the end-to-end tests
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/series.php#cic_event_series_id`
  - `careers-industry-core/inc/events/series.php#cic_event_series_taken`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_times`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/store.php#cic_event_save_facts`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_meta`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_form`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_rev_settings`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_event`: the original
  - post-meta `_cic_ev_refused_in`
  - post-meta `_cic_ev_refused`
  - post-meta `_cic_ev_rev_settings`: when the original has no Review Event yet
  - post-meta `_thumbnail_id`: through `get_post_thumbnail_id`
- Writes:
  - post `ci_event`: a new Draft with the title and free area
  - post-meta `cic_ev_series`: on the copy, and on the original when it had none
  - post-meta `_cic_ev_dup_of`: on the copy: the original's ID, for the Plan box's preselect
  - post-meta `cic_ev_key`
  - post-meta `_cic_ev_refused_in`: the copy's form, with no message
  - post-meta `_cic_ev_rev_settings`: on the copy, when booking is on and there are settings
  - post-meta `_thumbnail_id`: the same attachment
- Sends:
  - log `event_duplicated`

## `cic_event_series_unlink`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_unlink`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_unlink` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Takes one Event out of its Series. The others stay together.

- Runs when:
  - admin `admin_post_cic_event_unlink`: a POST, after its nonce and `manage_options` are checked (from a hook in `series.php`)
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post-meta `cic_ev_series`: deleted

## `cic_event_series_members`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_members`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_members` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Finds the Events of a Series, in any state but the Trash, earliest first, with those that have no date yet last.

- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/series.php#cic_event_series_box`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
- Reads:
  - post `ci_event`: Published, scheduled, Draft, pending and private ones with this `cic_ev_series`
  - post-meta `cic_ev_start`: to sort

## `cic_event_series_fields`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_fields`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Writes the hidden fields of a Duplicate or Unlink form: which action, which Event, and its nonce.

- Runs when:
  - hook `admin_footer`: the Details box's Duplicate and Unlink forms (from a hook in `series.php`)
- Called by:
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_button`
- Sends:
  - output `hidden fields`: action, id and a `cic_event_<action>_<ID>` nonce

## `cic_event_duplicate_button`

- Id: `careers-industry-core/inc/events/series.php#cic_event_duplicate_button`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_duplicate_button` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Writes a Duplicate button in a small form of its own, for a row of the All events list.

- Calls:
  - `careers-industry-core/inc/events/series.php#cic_event_series_fields`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Sends:
  - output `a Duplicate form`

## `cic_event_series_box`

- Id: `careers-industry-core/inc/events/series.php#cic_event_series_box`
- Page: `/codebase/careers-industry-core/inc/events/series/#fn-cic_event_series_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/series.mdx`)

Draws this file's part of the Details box: the Duplicate button, and, for an Event in a Series, a row listing the Series' other Events with Unlink from this Series.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/series.php#cic_event_series_members`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_when`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
- Reads:
  - post-meta `cic_ev_series`
- Writes:
  - global `$GLOBALS['cic_event_series_forms']`: which forms the footer prints
- Sends:
  - output `the Duplicate button, or the Series row`
