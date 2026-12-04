# careers-industry-core/inc/expo/myexpo.php

The last part of myexpo.php. One person's day as a calendar file, and the REST answer that downloads it.

Page: `/codebase/careers-industry-core/inc/expo/myexpo/calendar-file/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/calendar-file.mdx`)

Documented: 34. With facts: 34.

## `cic_expo_my_ics`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/calendar-file/#fn-cic_expo_my_ics` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/calendar-file.mdx`)

Writes one person's day as the text of a calendar file: one event for each entry with a time.

- Runs when:
  - rest `GET /ci/v1/expo/rep`: with `ics=1`, for a Representative's day
- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/advising.php#cic_ics_escape`
  - `careers-industry-core/inc/advising.php#cic_ics_fold`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_day_ics`
- Reads:
  - option `home`: the site's host, for each UID, through `home_url`
  - option `ci_pages`: the Expo page, through `cic_expo_page_url`, for URL
- Assumes:
  - PURE but for the clock (DTSTAMP), the site's address and the Expo page's address.
  - Entries with no time are left out; notes (the table) are not events.
  - Times are written in UTC (`…Z`).

## `cic_expo_day_ics`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_day_ics`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/calendar-file/#fn-cic_expo_day_ics` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/calendar-file.mdx`)

Makes the calendar file of one signed-in person's My Expo.

- Runs when:
  - rest `GET /ci/v1/expo/my.ics`: for the signed-in person, once they take part in the current Expo
- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`

## `cic_expo_ics_response`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_ics_response`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/calendar-file/#fn-cic_expo_ics_response` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/calendar-file.mdx`)

Wraps a calendar file in a REST answer that the browser downloads as a file.

- Runs when:
  - rest `GET /ci/v1/expo/my.ics`
  - rest `GET /ci/v1/expo/rep`: with `ics=1`
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 text/calendar`: the calendar file as the body, sent as it is by this file's `rest_pre_serve_request` filter
  - header `Content-Type: text/calendar; charset=utf-8`
  - header `Content-Disposition: attachment`: file name `illinois-design-expo-<the Expo's start date in Chicago>.ics`
  - header `Cache-Control: no-store, private`

## `cic_expo_choices_of`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_choices_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Reads one person's choices at one Expo, keyed by the Program Item's ID.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_status`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
- Reads:
  - table `wp_cic_expo_choices`: this person's rows at this Expo, any status
- Assumes:
  - One row per item and person: a second row for the same item would replace the first in the result.

## `cic_expo_waitlist`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_waitlist` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Reads a Program Item's waitlist, first come first.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_cic_expo_choices`: the item's `waitlist` rows, by `created`, then `id`

## `cic_expo_places_taken`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_taken`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_places_taken` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Counts how many Workshop Places a Program Item has given out.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
- Reads:
  - table `wp_cic_expo_choices`: a count of the item's `place` rows

## `cic_expo_place_clash`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_place_clash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Finds a Workshop Place this person already holds at the same time as a given Schedule Entry. `null` when there is none.

- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_overlaps`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
- Reads:
  - table `wp_cic_expo_choices`: the person's choices
  - table `wp_cic_expo_entries`: each held place's first Schedule Entry
  - table `wp_cic_expo_items`: the clashing item's title
- Assumes:
  - An item with no time (`start_ts` 0) never clashes; two times that only touch do not overlap (`cic_expo_overlaps`).

## `cic_expo_held_clash`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_held_clash`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_held_clash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Says whether a place in this item would be at the same time as one of the person's other places, from places already read. It reads nothing itself.

- Runs when:
  - test `dev/checks.php`: lifted and run by the P9 checks
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_overlaps`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
- Assumes:
  - PURE. `$held` is one person's places from `cic_expo_places_held`; the item's own place and any place with no time never clash.

## `cic_expo_places_held`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_held`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_places_held` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Reads the Workshop Places that a group of people hold at an Expo, with the time of each item's entry, in two queries for everyone.

- Runs when:
  - test `dev/checks.php`: lifted and run by the P9 checks against a stand-in `$wpdb`
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
- Reads:
  - table `wp_cic_expo_choices`: the `place` rows of these people at this Expo
  - table `wp_cic_expo_entries`: the `item` entries of those items; the first by `id` gives each item's time
- Assumes:
  - The ids are made whole numbers before they go into the SQL, so the two `IN ( … )` lists are safe without `prepare`.
  - A place whose item has no Schedule Entry is left out; one whose entry has no time is kept with `[ 0, 0 ]`.

## `cic_expo_promote_locked`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_promote_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Gives a Workshop's free places to its waitlist, first come first, skipping anyone who already holds a place at the same time. The caller holds the Expo's lock and emails the people it hands back.

- Runs when:
  - test `dev/checks.php`: its source is read by the P1 and P9 checks
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_taken`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_held`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_promote_next`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_held_clash`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
- Reads:
  - table `wp_cic_expo_items`: the item's `status`, `capacity` and `expo_id`
  - table `wp_cic_expo_entries`: the item's time, and the waiting people's other places' times
  - table `wp_cic_expo_choices`: the places taken, the waitlist, and the waiting people's places
- Writes:
  - table `wp_cic_expo_choices`: each promoted row's `status` from `waitlist` to `place`
  - transient `cic_expo_front`: deleted after each promotion, through `cic_expo_front_bust`
- Assumes:
  - The caller holds the Expo's lock and emails the people returned, after it.
  - It never checks the Expo's status or date: only that the item is `published` with a capacity above 0.
  - Someone waiting whose other place clashes is skipped and keeps their turn.
  - The result of `$wpdb->update` is not checked: a failed write still counts as a promotion.

Known quirks:

- **bug, open** (`expo-promote-update-unchecked`, found batch 2 (Expo)): The waitlist row's update to 'place' is not checked: a failed write still counts the place as taken and returns the person, who is then emailed `expo_place_promoted`.

  Evidence: careers-industry-core/inc/expo/myexpo.php:287-290 ($wpdb->update result ignored, then cic_expo_front_bust, $out[] = $who, ++$taken); cic_expo_places_from_choices does the same at myexpo.php:317-322.

## `cic_expo_places_from_choices`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_places_from_choices` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

An open Workshop was given a capacity: its plain choices become Workshop Places in the order they were made, as many as are free, and the rest join its waitlist. The caller holds the lock and emails the people it hands back.

- Runs when:
  - test `dev/checks.php`: its source is read by the P1 and P9 checks
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_taken`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_held`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_held_clash`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
- Reads:
  - table `wp_cic_expo_items`: the item's `format` and `capacity`
  - table `wp_cic_expo_choices`: its `chosen` rows by `created`, then `id`; the places taken; the choosers' other places
  - table `wp_cic_expo_entries`: the item's time and the other places' times
- Writes:
  - table `wp_cic_expo_choices`: each `chosen` row set to `place` or `waitlist`
  - transient `cic_expo_front`: deleted after each row, through `cic_expo_front_bust`
- Assumes:
  - The caller holds the Expo's lock and has saved the new capacity; it emails the people returned after the lock.
  - Only a Workshop with a capacity above 0 is changed; it does not check that the item is published.

## `cic_expo_choose_error`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose_error`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_choose_error` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Makes the error a refused choice hands back, with its code and status code.

- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
- Assumes:
  - PURE. The error code is `cic_expo_` followed by `$code`, and the REST API answers with `$status`.

## `cic_expo_choose`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_choose` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Adds a published Program Item to an Expo Attendee's My Expo: a Workshop Place while one is free, else a place on its waitlist, and anything else as `chosen`. Choosing again changes nothing.

- Runs when:
  - rest `POST /ci/v1/expo/choose`: for the signed-in person and an item of the current Expo, after the route's own limit of 60 changes an hour
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes, one after the other, to set up choices for two people
  - test `dev/checks.php`: its source is read by the P1 checks
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose_error`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_attend_message`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_place_decide`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_taken`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_wait_position`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_items`: the item, before the lock and again under it
  - table `wp_cic_expo_expos`: the Expo's `status` and `end_ts`, before the lock only
  - table `wp_cic_expo_attendees`: the person must be `attending`
  - table `wp_cic_expo_choices`: their choices, the places taken and the waitlist
  - table `wp_cic_expo_entries`: for a clash and for My Expo's notes
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_choices`: a new row: `chosen`, `place` or `waitlist`, with `created`; waiting rows promoted to `place`
  - transient `cic_expo_front`: deleted, through `cic_expo_front_bust`
- Sends:
  - email `expo_place_promoted`: queued to each person the waitlist promoted, after the lock, even when the answer is an error
  - email `expo_place_reserved, expo_place_waitlisted`: to the chooser, sent at once, only for a new place or waitlist row
  - response `{ status, position, notes }, or a WP_Error`: 404 `cic_expo_none`; 409 `cic_expo_over` or `cic_expo_place_clash`; 403 `cic_expo_not_attending`; 503 `cic_expo_busy`; 500 `cic_expo_save`
- Assumes:
  - Choosing an item already chosen changes nothing and sends no email to the chooser.
  - The Expo's status and date are checked before the lock only.

## `cic_expo_unchoose`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_unchoose` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Takes a Program Item off this person's My Expo. A Workshop Place they held goes to the waitlist, and every waitlist they are on is tried again, since the place that clashed may have been this one.

- Runs when:
  - rest `DELETE /ci/v1/expo/choose`: for the signed-in person and an item of the current Expo, after the route's own limit of 60 changes an hour
  - test `dev/checks.php`: its source is read by the P1 checks
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose_error`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_items`: the item, and each item whose waitlist moved
  - table `wp_cic_expo_choices`: the person's choices
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_choices`: the person's row for the item deleted; waiting rows promoted to `place`
  - transient `cic_expo_front`: deleted, through `cic_expo_front_bust`
- Sends:
  - email `expo_place_promoted`: queued to each person promoted, after the lock
  - response `{ removed }, or a WP_Error`: 404 `cic_expo_none`; 503 `cic_expo_busy`
- Assumes:
  - It does not check the Expo's status or date, nor that the item is still published.
  - Only a removed Workshop Place moves waitlists: then the item's own, and every waitlist the person is on.

Known quirks:

- **bug, open** (`expo-unchoose-no-over-check`, found batch 2 (Expo)): Removing a Program Item from My Expo never checks the Expo's status or date. After the Expo is over or cancelled, a late DELETE to `ci/v1/expo/choose` still removes the choice, which changes the report's counts, and removing a Workshop Place still promotes the next in line and emails them `expo_place_promoted` ("a place opened up").

  `cic_expo_choose` refuses with `cic_expo_over` unless the Expo is published and not over, and so does `cic_expo_attend_cancel`, but `cic_expo_unchoose` has no matching guard. After the day, or once it is cancelled from published, the current Expo is still that one, and `cic_expo_cancel` doesn't cancel its Program Items. `cic_expo_promote_locked` checks only that the item is published and has a capacity, and `cic_expo_place_mail` doesn't check the Expo's state. Only expo-live.js stops it in the browser: `itemButton` returns '' and the My Expo remove link is hidden when `isPast(expo())`.

  Evidence: careers-industry-core/inc/expo/myexpo.php:443-485 (no status or end check before cic_expo_locked), 344-347 (cic_expo_choose's check), 261-293 (cic_expo_promote_locked checks only the item), 544-545 (cic_expo_release_stale guards against exactly this); rest.php:454-476 (DELETE /ci/v1/expo/choose uses cic_expo_current()); rules.php:21-50 (cic_expo_pick_current can return a past or cancelled Expo); day.php:148-178 (cancelling an Expo leaves its Program Items published); day.php cic_expo_report counts 'chosen' and 'place' choices per item.

## `cic_expo_release_places`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_places`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_release_places` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Takes everything off a person's My Expo at one Expo and gives their places to the waitlists. If the Expo stays busy, staff are told.

- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
- Assumes:
  - The caller does not hold the Expo's lock: `cic_expo_release_try` takes it.

## `cic_expo_release_try`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_release_try` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Does the work of `cic_expo_release_places` without the alert: deletes the person's choices under the lock, promotes into the places they held, and emails those promoted. `false` when the Expo stayed busy.

- Runs when:
  - test `dev/checks.php`: its source is read by the P1 checks
- Calls:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_places`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
- Reads:
  - table `wp_cic_expo_attendees`: under the lock: attending again means nothing is released, unless `$force`
  - table `wp_cic_expo_choices`: the person's choices at this Expo
- Writes:
  - other `expo_<id>`: the Expo's lock, tried twice, through `cic_expo_locked`
  - table `wp_cic_expo_choices`: every row of the person at this Expo deleted; waiting rows promoted to `place`
  - transient `cic_expo_front`: deleted after each row, through `cic_expo_front_bust`
  - table `wp_cic_log`: an `expo_places` line when the Expo stayed busy both times
- Sends:
  - email `expo_place_promoted`: queued to each person promoted, after the lock
- Assumes:
  - The caller does not hold the Expo's lock.
  - It does not check the Expo's status or date before promoting people.

Known quirks:

- **bug, open** (`expo-erase-releases-past-expos`, found batch 2 (Expo)): Erasing a person (with `$force`) releases their choices at every Expo they have choices at, past and cancelled ones included, and promotes and emails the waitlist there with no check of the Expo's status.

  Evidence: careers-industry-core/inc/expo/program.php:450-466 (cic_expo_erase_person calls cic_expo_release_try( $expo_id, $uid, true ) for each Expo with choices); careers-industry-core/inc/expo/myexpo.php:500-534 (no status or date check; promotes via cic_expo_promote_locked and sends expo_place_promoted).

## `cic_expo_release_stale`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_release_stale` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

The daily tidy-up: releases the choices still held at the current Expo by anyone no longer attending it, which a cancelled sign-up leaves behind when the Expo was busy.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_daily`
- Reads:
  - table `wp_cic_expo_expos`: the current Expo, through `cic_expo_current`; only a `published` one goes on
  - table `wp_cic_expo_choices`: people with choices at that Expo and no `attending` row
  - table `wp_cic_expo_attendees`: joined to find who is no longer attending
- Writes:
  - table `wp_cic_expo_choices`: their rows deleted and waitlists promoted, through `cic_expo_release_try`
- Sends:
  - email `expo_place_promoted`: through `cic_expo_release_try`
  - email `expo_alert_places_busy`: at most one, naming everyone whose release found the Expo busy
- Assumes:
  - A published current Expo whose day has ended still goes on: the check is on `status` only.

Known quirks:

- **comment-mismatch, open** (`expo-release-stale-comment-past`, found batch 2 (Expo)): The comment says the current Expo can be cancelled or past and nothing opens up there, but the guard checks only status 'published'; a published Expo whose day has ended is still current (until staff mark it past) and is still released and promoted into.

  Evidence: careers-industry-core/inc/expo/myexpo.php:544-545 (if ( ! $expo || 'published' !== $expo['status'] ) with the comment "the current Expo can be cancelled or past (R17)"); rules.php:43 ("a published Expo whose day has ended counts as past" but keeps status published); grep finds no code that sets an Expo's status to 'past' by itself: it is one of the statuses staff choose (expos.php:10, admin.php:119).

## `cic_expo_places_busy_alert`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_places_busy_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Tells staff, in one email, that some people's choices at an Expo couldn't be released because the Expo stayed busy.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_places`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
- Reads:
  - table `wp_cic_expo_expos`: the Expo's title
  - other `users`: each account's display name and email address
  - option `cic_notify`: the `expo` address, through `cic_notify_to`
- Sends:
  - email `expo_alert_places_busy`: sent at once to staff, with `people`, `expo` and `admin_url` (the Expo's Program in wp-admin)

## `cic_expo_place_mail`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_place_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Emails one person about their Workshop Place: reserved, on the waitlist with their number, or promoted from the waitlist.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/expo/program.php#cic_expo_entry_when`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
- Reads:
  - other `users`: the account's email address and display name
  - user-meta `first_name`
  - table `wp_cic_expo_expos`: the Expo's title
  - table `wp_cic_expo_entries`: the item's first Schedule Entry, for `when`
  - table `wp_cic_expo_spaces`: the entry's Space, through `cic_expo_entry_when`
  - option `ci_pages`: the Expo page, through `cic_expo_page_url`, for `expo_url`
- Writes:
  - table `wp_cic_mailq`: a queued email, unless `$now`
- Sends:
  - email `expo_place_promoted, expo_place_reserved, expo_place_waitlisted`: whichever `$id` names, with `first`, `title`, `format`, `expo`, `expo_url`, `when` and `position` (at least 1); queued, or sent at once with `$now`
- Assumes:
  - Nothing is sent when the account, the Expo or a valid email address is missing.

## `cic_expo_interest`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_interest`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/choices/#fn-cic_expo_interest` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/choices.mdx`)

Counts the interest in each of an Expo's Program Items, for staff: how many chose it, how many hold a place, and how many wait.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
- Reads:
  - table `wp_cic_expo_choices`: counts by item and status, for one Expo
- Assumes:
  - `chosen` counts every row, places and waitlist included.

## `cic_expo_my_reviews`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/my-expo/#fn-cic_expo_my_reviews` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/my-expo.mdx`)

Reads a student's booked Review Sessions at the Expo's Review Event, each with its start, end and the Reviewer's name.

- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_session_end`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
- Reads:
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review`
  - table `wp_cic_rev_sessions`: the student's `booked` sessions there, by `slot_ts`
  - table `wp_cic_rev_reviewers`: each session's Reviewer's `name`
- Assumes:
  - Nothing for `$uid` 0, for an Expo without a Review Event, or for a cancelled one.

## `cic_expo_my_for`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/my-expo/#fn-cic_expo_my_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/my-expo.mdx`)

Builds one person's day, from what `cic_expo_who` or `cic_expo_rep_who` found: their entries in time order, and the notes that go with them.

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_entry_visible`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_wait_position`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_my_notes`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`
- Reads:
  - table `wp_cic_expo_spaces`: the Spaces' names
  - table `wp_cic_expo_items`: the Expo's `published` Program Items
  - table `wp_cic_expo_entries`: every Schedule Entry, and the `review` and `fair` entries
  - table `wp_cic_expo_choices`: the person's choices, and the waitlist of each item they wait for
  - table `wp_cic_rev_sessions`: their booked Review Sessions, through `cic_expo_my_reviews`
- Assumes:
  - `$who` comes from `cic_expo_who` or `cic_expo_rep_who`; the table shows only for a registration that is `confirmed` or `withdraw_req`.
  - Draft and cancelled Program Items never show; a non-fixed entry that is not the person's own is left out.

## `cic_expo_my`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_my`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/my-expo/#fn-cic_expo_my` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/my-expo.mdx`)

Builds one signed-in person's My Expo.

- Runs when:
  - rest `GET /ci/v1/expo/my`: for the signed-in person, once they take part in the current Expo; answered with `cic_expo_private`
- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_day_ics`

## `cic_expo_program_status`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_status`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/my-expo/#fn-cic_expo_program_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/my-expo.mdx`)

Lists this person's choices at the Expo, for the Program page's buttons: each published item they chose, with `chosen`, `place` or `waitlist`.

- Runs when:
  - rest `GET /ci/v1/expo/me`: as `program`
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_items`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_items`: the Expo's `published` Program Items
  - table `wp_cic_expo_choices`: the person's choices

## `cic_expo_program_times`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/my-expo/#fn-cic_expo_program_times` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/my-expo.mdx`)

Lists the times and Spaces of an Expo's published Program Items that have one, for people taking part.

- Runs when:
  - rest `GET /ci/v1/expo/program-times`: only for a signed-in person who takes part in the current Expo
- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_spaces`
  - table `wp_cic_expo_items`: the Expo's `published` Program Items
  - table `wp_cic_expo_entries`: each item's first entry with a time
- Assumes:
  - The caller has checked the person takes part: it hands back times and Spaces to anyone it is asked for.

## `cic_expo_my_invitations`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/my-expo/#fn-cic_expo_my_invitations` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/my-expo.mdx`)

Lists this person's unanswered Panel invitations at the Expo, so they can answer them from My Expo.

- Runs when:
  - rest `GET /ci/v1/expo/my`: as `invitations`
- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_people`: `invited` Panelist and moderator rows, by account, or by verified email on a row with `user_id` 0
  - table `wp_cic_expo_items`: items of this Expo that are not `cancelled`, for the title
- Assumes:
  - A draft Panel's invitations are listed too: only `cancelled` items are left out.

## `cic_expo_verified_email`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part/#fn-cic_expo_verified_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part.mdx`)

Gives an account's email address in the form the Program's people are stored in, but only when the site trusts that the person owns it. Otherwise `''`.

- Calls:
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
- Reads:
  - other `users`: the account's `user_email`
  - user-meta `cic_email_ok`: for a partner or alum account, through `cic_email_verified`
- Assumes:
  - An account is `cic_email_verified` unless it is external (a partner or alum) without `cic_email_ok`; the address comes back trimmed, lowercased and cut to 190 characters, as Program Item people rows store it.

## `cic_expo_member_reg`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part/#fn-cic_expo_member_reg` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part.mdx`)

Finds the Table Registration that makes this person an Exhibitor member: they are an active partner of an organization whose registration is pending, confirmed or awaiting a withdrawal. `null` otherwise.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
- Reads:
  - user-meta `cic_org`: through `cic_user_org`
  - table `wp_cic_expo_regs`: the organization's registration for this Expo, through `cic_expo_reg_for_org`
  - table `wp_cic_expo_reps`: its Representatives, read with it
  - table `wp_cic_expo_packages`: its package, read with it
- Assumes:
  - `CIC_EXPO_MEMBER_STATUSES` (pending, confirmed, withdraw_req) decides: a pending registration is enough to make its members Exhibitor members here.
  - The account must still pass `cic_expo_can` with `''` or `closed`: an approved partner (or alum with employer status) linked to the organization.

Known quirks:

- **question, open** (`expo-pending-member-counts-as-exhibitor`, found batch 2 (Expo)): An approved Member of an organization whose Table Registration is only pending, or waiting on a withdrawal, counts as an `exhibitor_member`. That makes them taking part: they see My Expo and the program times, and they see Schedule Entries for the audience labelled 'Exhibitors'. CONTEXT.md says an Exhibitor needs a confirmed registration, and the code's other 'exhibitors' rule (`cic_expo_show_match`, through `cic_expo_is_exhibitor`) also asks for confirmed.

  The constant's comment says "pending is enough", so this may be intended; the question is whether the Exhibitors-only entries should show before staff confirm. `cic_expo_people` (day.php) counts the same pending Members as members.

  Evidence: careers-industry-core/inc/expo/myexpo.php:15 (CIC_EXPO_MEMBER_STATUSES = [ 'pending', 'confirmed', 'withdraw_req' ]), 30-37 (cic_expo_member_reg), 98 (exhibitor_member => null !== $reg, ORed into taking_part); rules.php:619-637 (cic_expo_entry_visible shows 'exhibitors' entries on exhibitor_member); schedule.php cic_expo_audience_label shows that audience as 'Exhibitors'; registrations.php:566-574 (cic_expo_is_exhibitor counts only 'confirmed').

## `cic_expo_roles`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part/#fn-cic_expo_roles` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part.mdx`)

Lists a person's roles on an Expo's published Program Items: for each item, presenter, panelist or moderator. Panelists and moderators count only once they accepted.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`
- Reads:
  - table `wp_cic_expo_people`: presenters, and Panelists and moderators whose `status` is `accepted`, matched by `user_id`, or by `email` on a row whose `user_id` is 0 or this account
  - table `wp_cic_expo_items`: only the Expo's `published` Program Items
- Assumes:
  - The caller passes an email only when it is verified, or a Representative's own; the function does not check it.
  - With two rows for one item, the first by `p.id` gives the role.

## `cic_expo_is_reviewer`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part/#fn-cic_expo_is_reviewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part.mdx`)

Says whether this person is an approved Reviewer at the Expo's Review Event, by their account, or by a verified email on a row with no account.

- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
- Reads:
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review`
  - table `wp_cic_rev_reviewers`: an `approved` row for this account, or for this email on a row with `user_id` 0
- Assumes:
  - Signed out (`$uid` 0) is never a Reviewer, whatever the email.
  - It does not look at whether the Review Event is cancelled.

## `cic_expo_who`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part/#fn-cic_expo_who` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part.mdx`)

Works out everything My Expo needs to know about one signed-in person at one Expo, and keeps the answer for the rest of the request.

- Runs when:
  - rest `GET /ci/v1/expo/me`: for `taking_part`, `presenter` and `reviewer`
  - test `dev/checks.php`: lifted and run by the P13 checks, with stand-ins for what it asks
- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_taking_part`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_viewer`
- Reads:
  - global `$GLOBALS['cic_expo_memo']['who']`: the answer remembered for this Expo and account
  - table `wp_cic_expo_attendees`: through `cic_expo_attendee`
  - other `users`: the account's capability `manage_options`, through `user_can`
  - user-meta `cic_org`: the person's organization, through `cic_expo_member_reg`
  - table `wp_cic_expo_regs`: their organization's Table Registration, through `cic_expo_member_reg`
  - table `wp_cic_expo_people`: their roles on published Program Items, through `cic_expo_roles`
  - table `wp_cic_rev_reviewers`: whether they are an approved Reviewer, through `cic_expo_is_reviewer`
- Writes:
  - global `$GLOBALS['cic_expo_memo']['who']`: remembered for the rest of the request; `cic_expo_memo_reset` forgets it
- Assumes:
  - `taking_part` is staff, an `attending` Expo Attendee, an Exhibitor member (pending is enough), a presenter or accepted Panelist, or an approved Reviewer.
  - A remembered answer can be out of date within one request until something calls `cic_expo_front_bust` or takes the Expo's lock.

## `cic_expo_viewer`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_viewer`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part/#fn-cic_expo_viewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part.mdx`)

Hands back the `viewer` part of `cic_expo_who`: the five yes-or-no answers that decide which Schedule Entries a person sees.

- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Nothing in the repository calls it.

Known quirks:

- **dead-code, open** (`expo-viewer-never-called`, found batch 2 (Expo)): Nothing in the repository calls `cic_expo_viewer`; its would-be callers use `cic_expo_who()['viewer']` directly.

  Evidence: careers-industry-core/inc/expo/myexpo.php:118-120; grep for cic_expo_viewer across careers-industry-core, careers-industry, dev and tests finds only the definition.

## `cic_expo_taking_part`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_taking_part`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part/#fn-cic_expo_taking_part` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part.mdx`)

Says whether this person takes part in the Expo. Staff always do.

- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_who`
- Called by:
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`

## `cic_expo_rep_who`

- Id: `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`
- Page: `/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part/#fn-cic_expo_rep_who` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/myexpo/who-takes-part.mdx`)

Describes a Representative, seen through their link, the way `cic_expo_who` describes a signed-in person: an Exhibitor member taking part, with any Panels they accepted and anything they present.

- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`
- Reads:
  - table `wp_cic_expo_people`: through `cic_expo_roles`, by the Representative's account or email
  - table `wp_cic_expo_items`: through `cic_expo_roles`
- Assumes:
  - The caller has already matched the Representative's token: anyone with the link is an Exhibitor member taking part.
  - `uid` 0 means no choices and no Review Session in `cic_expo_my_for`.
