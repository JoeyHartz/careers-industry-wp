# careers-industry-core/inc/expo/program.php

The fourth part of program.php. Who hears about a change to a Program Item, how its time is written in an email, the moved emails, and cancelling an item.

Page: `/codebase/careers-industry-core/inc/expo/program/changes/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/changes.mdx`)

Documented: 44. With facts: 44.

## `cic_expo_item_recipients`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`
- Page: `/codebase/careers-industry-core/inc/expo/program/changes/#fn-cic_expo_item_recipients` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/changes.mdx`)

Lists who hears about a change to a Program Item: its shown people and, unless told not to, everyone who chose it. One entry per email address.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`
- Reads:
  - table `wp_cic_expo_people`: shown people
  - table `wp_cic_expo_choices`: everyone who chose the item, any status
  - other `users`: read together with `cache_users`
  - user-meta `first_name`
- Assumes:
  - One entry per lowercased address; invalid addresses are dropped.
  - An account's current address wins over the row's.

## `cic_expo_entry_when`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_entry_when`
- Page: `/codebase/careers-industry-core/inc/expo/program/changes/#fn-cic_expo_entry_when` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/changes.mdx`)

Writes when and where a Schedule Entry is, as an email says it: "Thursday, April 22, 1:00 – 2:00 pm, Room 101".

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`
- Reads:
  - table `wp_cic_expo_spaces`: the entry's Space
- Assumes:
  - "not set yet" when there is no start.
  - The start is written `g:i` with no am or pm; only the end has one.

Known quirks:

- **bug, open** (`expo-entry-when-start-has-no-am-pm`, found batch 2 (Expo)): Only the end time gets am/pm. An entry from 11:00 am to 12:00 pm reads "11:00 – 12:00 pm" in the moved emails and the Workshop Place emails.

  When the start and the end fall on different sides of noon, the start reads as if it were in the same half of the day as the end. `cic_expo_place_mail` (myexpo.php) uses this too.

  Evidence: careers-industry-core/inc/expo/program.php:671 (wp_date 'g:i' for the start, 'g:i a' for the end); the expo_program_changed sample in careers-industry-core/inc/expo/notify.php:554 reads 'It was Thursday, April 22, 11:00 – 12:00 pm, Room 101.'

## `cic_expo_item_mail`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`
- Page: `/codebase/careers-industry-core/inc/expo/program/changes/#fn-cic_expo_item_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/changes.mdx`)

Puts one Program email in the mail queue for each person on a list, with the item's and the Expo's details filled in.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`
- Reads:
  - table `wp_cic_expo_expos`: the item's Expo
  - post `the Expo page`: its permalink, through `cic_expo_page_url` (the page named in the option `ci_pages`, else `events/illinois-design-expo`)
- Writes:
  - table `wp_cic_mailq`: the queued emails, through `cic_email_queue`
- Sends:
  - email `the given email id`: queued, one to each recipient
- Assumes:
  - What `cic_email_queue` hands back is not checked.

## `cic_expo_item_changed_mail`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`
- Page: `/codebase/careers-industry-core/inc/expo/program/changes/#fn-cic_expo_item_changed_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/changes.mdx`)

Tells a published Program Item's people and everyone who chose it that its time or Space changed. An entry given its first time tells no one.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`
  - `careers-industry-core/inc/expo/program.php#cic_expo_entry_when`
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
- Reads:
  - table `wp_cic_expo_items`: the entry's item
- Writes:
  - table `wp_cic_mailq`: the queued emails, through `cic_email_queue`
- Sends:
  - email `expo_program_changed`: queued, to the item's shown people and everyone who chose it
- Assumes:
  - Nothing unless the item is published and both the old and the new entry have a start.

## `cic_expo_items_moved_mail`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`
- Page: `/codebase/careers-industry-core/inc/expo/program/changes/#fn-cic_expo_items_moved_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/changes.mdx`)

The Expo moved to a new date, and these Program Items moved with it: tells each one's people.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`
  - `careers-industry-core/inc/expo/program.php#cic_expo_entry_when`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
- Reads:
  - table `wp_cic_expo_items`
  - table `wp_cic_expo_entries`
- Writes:
  - table `wp_cic_mailq`: the queued emails, through `cic_email_queue`
- Sends:
  - email `expo_program_changed`: queued, to each moved item's shown people only, with `was` "The Expo moved to a new date."
- Assumes:
  - Skips an item of another Expo, not published, or without a timed entry.

## `cic_expo_item_cancel`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`
- Page: `/codebase/careers-industry-core/inc/expo/program/changes/#fn-cic_expo_item_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/changes.mdx`)

Cancels a Program Item: marks it cancelled, deletes its Schedule Entry and its choices, which releases its Workshop Places, and tells its people and everyone who chose it.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`
- Reads:
  - table `wp_cic_expo_items`: the item, before and under the lock
- Writes:
  - table `wp_cic_expo_items`: status `cancelled`, updated now (result not checked)
  - table `wp_cic_expo_entries`: its entry deleted
  - table `wp_cic_expo_choices`: every choice of it deleted
  - transient `cic_expo_front`: deleted through `cic_expo_front_bust`
  - table `wp_cic_mailq`: the queued emails, through `cic_email_queue`
- Sends:
  - email `expo_program_cancelled`: queued after the lock, only for an item that was published
- Assumes:
  - Runs its change under the Expo's lock, `cic_expo_locked` (a `GET_LOCK` named after the Expo, waiting up to 10 seconds); a busy Expo gives `cic_expo_busy` (503).
  - Hands back nothing; the caller reads the item again to see whether it was cancelled.
  - Even if the status update fails, the entry and choices are deleted and the emails go.

Known quirks:

- **bug, open** (`expo-item-cancel-status-update-unchecked`, found batch 2 (Expo)): The update that sets the status to cancelled isn't checked. If it fails, the entry and every choice are still deleted and the cancel emails still go, which leaves a published item with no entry.

  Under the lock, `$wpdb->update(... status => cancelled)` is followed by the two deletes and `return $to`, and the update's result is never read. The caller, `cic_expo_do_item_cancel`, reads the item again and tells staff the Expo is busy. By then the entry, Workshop Places and choices are gone, and people have been emailed that it is cancelled.

  Evidence: careers-industry-core/inc/expo/program.php:757-767, 771-773; careers-industry-core/inc/expo/admin.php:1263-1266.

## `cic_expo_item_row`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_row`
- Page: `/codebase/careers-industry-core/inc/expo/program/items/#fn-cic_expo_item_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/items.mdx`)

Takes a Program Item's row as the database gave it and turns its number columns into whole numbers.

- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items`
- Assumes:
  - PURE. Casts `id`, `expo_id`, `image_id`, `capacity` and `pitch_id` to int; every other field stays as stored.

## `cic_expo_items`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_items`
- Page: `/codebase/careers-industry-core/inc/expo/program/items/#fn-cic_expo_items` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/items.mdx`)

Reads one Expo's Program Items, all of them or only the published ones, sorted Workshops first, then Talks, then Panels, each by title.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_status`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
- Reads:
  - table `wp_cic_expo_items`: one Expo's items, or only its published ones, ordered by format (workshop, talk, panel), title, id

## `cic_expo_item`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item`
- Page: `/codebase/careers-industry-core/inc/expo/program/items/#fn-cic_expo_item` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/items.mdx`)

Reads one Program Item by its ID, or gives nothing when there is none.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_items`
- Reads:
  - table `wp_cic_expo_items`: the row by id

## `cic_expo_item_entry`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
- Page: `/codebase/careers-industry-core/inc/expo/program/items/#fn-cic_expo_item_entry` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/items.mdx`)

Finds a Program Item's Schedule Entry, the one place its time and Space are kept. A draft or cancelled item has none.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_clash`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`
- Reads:
  - table `wp_cic_expo_entries`: the first entry of kind `item` for this item
- Assumes:
  - A draft or cancelled item has none.

## `cic_expo_item_save`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
- Page: `/codebase/careers-industry-core/inc/expo/program/items/#fn-cic_expo_item_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/items.mdx`)

Adds a Program Item or changes one. It checks the fields, saves the row under the Expo's lock, gives a newly published item its Schedule Entry, and moves Workshop Places when the capacity changes.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_change_refused`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_wait_position`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`
- Reads:
  - table `wp_cic_expo_items`: the item before and, under the lock, again
  - table `wp_cic_expo_expos`: the Expo must exist
  - post `attachment`: the image must be one, through `wp_attachment_is_image`
  - table `wp_cic_expo_people`: counted, through `cic_expo_item_change_refused`
  - table `wp_cic_expo_choices`: counted, and read to promote or convert places
- Writes:
  - table `wp_cic_expo_items`: inserted or updated: format, title, descr, audience, image_id, capacity (a Workshop's only), status, updated (and created)
  - table `wp_cic_expo_entries`: the entry's title when it changed; a new entry (kind item, no time, everyone, not fixed) when a published item has none, through `cic_expo_entry_put`
  - table `wp_cic_expo_choices`: to `chosen` when a Workshop becomes open; places and waitlist set when places grow or a capacity is first given
  - transient `cic_expo_front`: deleted through `cic_expo_front_bust`
  - table `wp_cic_mailq`: the queued emails, through `cic_email_queue`
- Sends:
  - email `expo_place_promoted, expo_place_reserved, expo_place_waitlisted`: queued after the lock, through `cic_expo_place_mail`
  - response `WP_Error`: `cic_expo_none` (404), `cic_expo_item_cancelled` (409), `cic_expo_invalid` (400, with `fields`), `cic_expo_db` (500), or `cic_expo_busy` (503)
- Assumes:
  - Runs its change under the Expo's lock, `cic_expo_locked` (a `GET_LOCK` named after the Expo, waiting up to 10 seconds); a busy Expo gives `cic_expo_busy` (503).
  - `$in` is merged over the stored row, so a field left out keeps its value.
  - What `cic_expo_entry_put` hands back is not checked: a published item can be left without an entry and no error, until the next save.
  - The cache is cleared even when the save failed.

Known quirks:

- **bug, open** (`expo-item-save-entry-put-unchecked`, found batch 2 (Expo)): Publishing an item doesn't check what `cic_expo_entry_put` returns. A published item can be left with no Schedule Entry and no error, until the next save tries again.

  Inside the lock, when the item is published and has no entry, `cic_expo_entry_put` is called and the function returns `$id` either way. A failed insert leaves the item published but missing from the Expo Schedule, and staff are told it was saved.

  Evidence: careers-industry-core/inc/expo/program.php:209-223; careers-industry-core/inc/expo/schedule.php:230 (cic_expo_entry_put returns 0 on failure).

## `cic_expo_item_change_refused`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_change_refused`
- Page: `/codebase/careers-industry-core/inc/expo/program/items/#fn-cic_expo_item_change_refused` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/items.mdx`)

Says why a saved Program Item can't take a new format or status, or gives `''` when it can.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
- Reads:
  - table `wp_cic_expo_people`: counted for the item
  - table `wp_cic_expo_choices`: counted for the item
- Assumes:
  - Hands back `[ field, message ]` or `''`: a published item can't go back to draft, and the format can't change once the item has people or choices.

## `cic_expo_format_label`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
- Page: `/codebase/careers-industry-core/inc/expo/program/labels/#fn-cic_expo_format_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/labels.mdx`)

Turns a stored Program Format, like `workshop`, into the word people read, like `Workshop`.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_report`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_rows`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_vars`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Assumes:
  - PURE. A value not in the list gets `ucfirst` of itself. `workshop`, `talk`, `panel` give Workshop, Talk, Panel.

Known quirks:

- **dead-code, open** (`expo-item-statuses-constant-unused`, found batch 2 (Expo)): The constant `CIC_EXPO_ITEM_STATUSES` is defined but never read. Every status check writes the words out itself.

  Attached to `cic_expo_format_label`, the nearest unit, because constants are not units.

  Evidence: careers-industry-core/inc/expo/program.php:23; grep finds no other use in careers-industry, careers-industry-core, dev, tests or tools.

## `cic_expo_item_status_label`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_status_label`
- Page: `/codebase/careers-industry-core/inc/expo/program/labels/#fn-cic_expo_item_status_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/labels.mdx`)

Turns a Program Item's stored status into the words staff read, like `Draft (not on the site)`.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_rows`
- Assumes:
  - PURE. A value not in the list gets `ucfirst` of itself. `draft` reads "Draft (not on the site)".

## `cic_expo_person_role_label`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_person_role_label`
- Page: `/codebase/careers-industry-core/inc/expo/program/labels/#fn-cic_expo_person_role_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/labels.mdx`)

Turns a person's stored role on a Program Item, like `moderator`, into the word staff read, like `Moderator`.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
- Assumes:
  - PURE. A value not in the list gets `ucfirst` of itself.

## `cic_expo_pool_label`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_pool_label`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_pool_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Turns a Panelist pool's stored name, like `rep`, into the words staff read, like `Representatives of Exhibitors`.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_panel_invite`
- Assumes:
  - PURE. A value not in the list gets `ucfirst` of itself.

## `cic_expo_panel_pool`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_panel_pool` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Lists the people staff may invite to a Panel: the Representatives of the Expo's confirmed Exhibitors, then its attending alumni and faculty Expo Attendees. Each person once, and nobody already on the Panel.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_person_key`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/expo/program.php#cic_expo_account_for`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_ids`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_panel_invite`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
- Reads:
  - table `wp_cic_expo_people`: who is already on the Panel
  - table `wp_cic_expo_reps`: Representatives
  - table `wp_cic_expo_regs`: confirmed registrations of the Expo
  - table `wp_cic_expo_attendees`: attending alumni and faculty, through `cic_expo_attendee_ids`
  - other `users`: accounts' addresses and display names
- Assumes:
  - Each person once (the first pool wins); anyone on the Panel, by key or by address, is left out.
  - Sorted by pool (rep, alumni, faculty), then name.

## `cic_expo_invite_data`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_data`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

The text an invitation link signs: `expo-panel`, the answer, the person's row and when they were invited.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`
- Assumes:
  - PURE. `expo-panel|<do>|<id>|<invited>`.

## `cic_expo_invite_link`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Makes a Panelist's Accept or Decline link: the My Expo page, with `?panel=`, `do=` and `sig=` added.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`
  - `careers-industry-core/inc/helpers.php#cic_sign`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_data`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`
- Reads:
  - option `ci_pages`: the My Expo page, through `cic_expo_my_page_url`
  - post `the My Expo page`
- Assumes:
  - `''` without a My Expo page or for an answer other than accept or decline.

## `cic_expo_invite_check`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Checks a signed invitation link and hands back the invitation it is for, or `null`. Every failure counts against the visitor's address, for a limit of 30 an hour.

- Runs when:
  - rest `GET /ci/v1/expo/panel`: from the route callback in rest.php
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/helpers.php#cic_verify`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_data`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_slow`
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_answer`
- Reads:
  - table `wp_cic_expo_people`: the row
  - request `REMOTE_ADDR`: the visitor's IP, for the rate limit
- Writes:
  - transient `cic_rl_expo_panel_bad_<md5 of the IP>`: one more failure, through `cic_rate_ok`
- Assumes:
  - Every kind of failure gives the same null.
  - A good link is never refused for earlier failures.
  - `cic_rate_ok` also answers false when it can't take its own lock.

## `cic_expo_invite_slow`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_slow`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_slow` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Remembers, for the rest of this request, whether the last failed link check found the visitor over their limit.

- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_bad`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
- Reads:
  - global `static $slow`: for this request only
- Writes:
  - global `static $slow`

## `cic_expo_invite_bad`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_bad`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_bad` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

The one error every bad invitation link gets: a 403, or a 429 once the visitor is over their limit.

- Runs when:
  - rest `GET /ci/v1/expo/panel`: from the route callback in rest.php
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_slow`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_answer`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
- Sends:
  - response `WP_Error`: `cic_expo_slow` (429) when over the limit, else `cic_expo_panel_bad` (403)

## `cic_expo_invite_front`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

What the invitee's page is told about their invitation: the item, the Expo, their name, their answer so far and the answer the link gives.

- Runs when:
  - rest `GET /ci/v1/expo/panel`: from the route callback in rest.php
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
- Reads:
  - table `wp_cic_expo_items`
  - table `wp_cic_expo_expos`

## `cic_expo_invite_gone`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_gone`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_gone` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

The error for an answer to an invitation once its Expo is cancelled: 410.

- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
- Sends:
  - response `WP_Error`: `cic_expo_cancelled` (410)

## `cic_expo_invite_answer`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_answer`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_answer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Answers an invitation through its signed link: checks the link, then applies the answer.

- Runs when:
  - rest `POST /ci/v1/expo/panel`: from the route callback in rest.php
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_bad`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_people`: through `cic_expo_invite_check`

## `cic_expo_invite_apply`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Accepts or declines an invitation under the Expo's lock. Accepting can link the invitee's account; declining takes away a moderator's role and alerts staff.

- Runs when:
  - rest `POST /ci/v1/expo/panel/mine`: from the route callback in rest.php, after `cic_expo_invite_mine`
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_gone`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_over`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_bad`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_invite_next`
  - `careers-industry-core/inc/expo/program.php#cic_expo_account_for`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_admin_url`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_answer`
- Reads:
  - table `wp_cic_expo_items`: the Panel, once, before the lock
  - table `wp_cic_expo_expos`: before and under the lock
  - table `wp_cic_expo_people`: the row under the lock
  - other `users`: the verified account with the invitee's address, on accept
  - option `cic_notify`: the staff address, through `cic_notify_to`
- Writes:
  - table `wp_cic_expo_people`: status, answered; role back to `panelist` for a declining moderator; user_id linked on accept
  - transient `cic_expo_front`: deleted through `cic_expo_front_bust`
- Sends:
  - email `expo_alert_panel_declined`: at once to staff, after the lock, on a decline
  - response `WP_Error`: `cic_expo_invalid` (400), `cic_expo_none` (404), `cic_expo_cancelled` (410), `cic_expo_over` (409), `cic_expo_item_cancelled` (409), `cic_expo_panel_bad` (403, by link), `cic_expo_answered` (409, with `answer`), `cic_expo_db` (500), or `cic_expo_busy` (503)
- Assumes:
  - Runs its change under the Expo's lock, `cic_expo_locked` (a `GET_LOCK` named after the Expo, waiting up to 10 seconds); a busy Expo gives `cic_expo_busy` (503).
  - Under the lock it reads the Expo and the row again but not the item, so a Panel cancelled meanwhile still takes the answer.
  - By link, the row's `invited` must still match the link's.

Known quirks:

- **bug, open** (`expo-invite-apply-item-not-reread-under-lock`, found batch 2 (Expo)): Under the lock it reads the Expo and the person again, but not the item. A Panel cancelled between the first check and the lock still takes an accept or a decline, and a decline still alerts staff.

  The 'cancelled' check on `$item` runs before `cic_expo_locked`. Inside the closure, only `cic_expo_get( $expo['id'] )['status']` is checked again. `cic_expo_item_cancel` runs under the same lock, so the gap is between that check and getting the lock.

  Evidence: careers-industry-core/inc/expo/program.php:960-968, 1008-1019.

## `cic_expo_invite_mine`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_mine` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Finds the invitation a signed-in person may answer from their account: theirs by their account, or by their verified email address on a row with no account.

- Runs when:
  - rest `POST /ci/v1/expo/panel/mine`: from the route callback in rest.php
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `users`: the signed-in account
  - table `wp_cic_expo_people`: the row
- Assumes:
  - A row with an account is theirs only by that account; a row without one, by the same verified address.

## `cic_expo_invite_vars`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

The placeholders of an invitation or its reminder: the two links, the Panel's title, and the Expo's details.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_vars`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
- Reads:
  - other `users`
  - user-meta `first_name`
  - post `the My Expo page`: through `cic_expo_invite_link`
  - post `the Expo page`: its permalink, through `cic_expo_page_url` (the page named in the option `ci_pages`, else `events/illinois-design-expo`)

## `cic_expo_invite_send`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Emails a Panelist their invitation, at once, or its reminder, through the mail queue, with Accept and Decline links.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_vars`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/emails.php#cic_email`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
- Reads:
  - table `wp_cic_expo_people`
  - table `wp_cic_expo_items`
  - table `wp_cic_expo_expos`
  - other `users`: the account's address
  - post `the Expo page`: `cic_expo_page_url` must not be empty
- Writes:
  - table `wp_cic_mailq`: the reminder, through `cic_email_queue`
- Sends:
  - email `expo_panel_invite`: at once, through `cic_email`
  - email `expo_panel_reminder`: queued, with `$reminder`
- Assumes:
  - False when the invitation isn't waiting, the Panel is cancelled, there is no Expo page, or the address isn't valid.
  - For a reminder it hands back true whatever `cic_email_queue` answers.

Known quirks:

- **bug, open** (`expo-panel-reminder-queue-failure-not-retried`, found batch 2 (Expo)): If a Panel reminder can't be queued, it still counts as sent and is never retried. The comment says the queue "says nothing back", but `cic_email_queue` returns false when it fails.

  With `$reminder`, `cic_expo_invite_send` calls `cic_email_queue` and returns true without checking the result (comment: 'queued: it says nothing back'). `cic_expo_invite_remind` sets `reminded` back to 0 only when `invite_send` returns false. So if the insert into the mail queue fails, the row stays `reminded = 1` and that invitation never gets its reminder. The comment is also wrong.

  Evidence: careers-industry-core/inc/expo/program.php:1066-1068, 1127-1131; careers-industry-core/inc/emails.php:160-166 (cic_email_queue returns cic_mailq_add's result, false when the insert fails).

## `cic_expo_invite_resend`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_resend` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Staff's Send again: marks a waiting or declined invitation as invited now, which voids its old links and makes its reminder due again, then sends the invitation.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`
- Reads:
  - table `wp_cic_expo_people`: the row, before and under the lock
  - table `wp_cic_expo_items`
  - post `the Expo page`: `cic_expo_page_url` must not be empty, or nothing changes
- Writes:
  - table `wp_cic_expo_people`: status `invited`, invited now (a second later if the same second), answered null, reminded 0; the result is not checked
- Sends:
  - email `expo_panel_invite`: through `cic_expo_invite_send`
- Assumes:
  - Runs its change under the Expo's lock, `cic_expo_locked` (a `GET_LOCK` named after the Expo, waiting up to 10 seconds); a busy Expo gives `cic_expo_busy` (503).
  - Only an `invited` or `declined` Panelist row.

## `cic_expo_invite_remind`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_invite_remind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

Reminds, once, each invitation still waiting 5 days after it was sent, on a published Panel of a published Expo that isn't over. Each row is claimed first, so two runs at once remind it once.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_daily`
- Reads:
  - table `wp_cic_expo_people`: waiting, unreminded Panelist rows invited at least `CIC_EXPO_INVITE_REMIND_DAYS` (5) days ago
  - table `wp_cic_expo_items`: published
  - table `wp_cic_expo_expos`: published and not ended
- Writes:
  - table `wp_cic_expo_people`: `reminded` claimed to 1, and back to 0 when nothing went
  - table `wp_cic_mailq`: through `cic_expo_invite_send`
- Sends:
  - email `expo_panel_reminder`: queued, once per invitation
- Assumes:
  - Only the run whose claim changes the row sends.
  - A row whose send keeps failing (an invalid address) is claimed and freed every day.

## `cic_expo_daily`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_daily`
- Page: `/codebase/careers-industry-core/inc/expo/program/panels/#fn-cic_expo_daily` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/panels.mdx`)

The Expo's daily task: the Panel invitation reminders, then the release of stale Workshop Places.

- Runs when:
  - cron `cic_expo_daily`: daily, first scheduled for 9:00 am Chicago by an `init` closure in this file
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST route that runs a listed cron task
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_expo_person_row`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_person_row`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_person_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Takes a person's row as the database gave it and turns its number columns into whole numbers.

- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
- Assumes:
  - PURE. Casts `id`, `item_id`, `user_id` and `reminded` to int.

## `cic_expo_person_shown`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_person_shown`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_person_shown` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Says whether a person on a Program Item is shown: every presenter, and a Panelist or moderator only once they accepted.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
- Assumes:
  - PURE. True for a presenter, and for a Panelist or moderator whose status is `accepted`.

## `cic_expo_item_people`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_item_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Reads a Program Item's people, presenters first, then the moderator, then Panelists. It can keep only the shown ones.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_row`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_shown`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
- Reads:
  - table `wp_cic_expo_people`: the item's rows: presenters, then the moderator, then Panelists

## `cic_expo_person_get`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_person_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Reads one person's row on a Program Item by its ID, or gives nothing.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`
- Reads:
  - table `wp_cic_expo_people`: the row by id

## `cic_expo_account_for`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_account_for`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_account_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Finds the account that owns an email address, but only one whose address is verified, so nobody can claim someone else's place by typing their address.

- Calls:
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
- Reads:
  - other `users`: the account with this address, through `get_user_by`
  - user-meta `cic_email_ok`: for an external account only, through `cic_email_verified`; other accounts count as verified
- Assumes:
  - Null unless the address is valid and its account has verified it.

## `cic_expo_person_add`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_person_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Adds a person to a Program Item: a presenter to a Workshop or Talk, already accepted, or a Panelist to a Panel, invited and sent their invitation.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_account_for`
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_person_key`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`
- Reads:
  - table `wp_cic_expo_items`: the item
  - other `users`: the given account, or the verified account with the address
  - table `wp_cic_expo_people`: the item's people, to refuse a second row for the same person
- Writes:
  - table `wp_cic_expo_people`: the new row: a presenter `accepted` with `answered` now; a Panelist `invited` with `invited` now; pool kept for a Panelist, or `pitch` for a presenter from a Program Pitch
  - transient `cic_expo_front`: deleted through `cic_expo_front_bust`
- Sends:
  - email `expo_panel_invite`: for a Panelist, after the lock, through `cic_expo_invite_send`
  - response `WP_Error`: `cic_expo_none` (404), `cic_expo_item_cancelled` (409), `cic_expo_invalid` (400, with `fields`), `cic_expo_person_exists` (409), `cic_expo_db` (500), or `cic_expo_busy` (503)
- Assumes:
  - Runs its change under the Expo's lock, `cic_expo_locked` (a `GET_LOCK` named after the Expo, waiting up to 10 seconds); a busy Expo gives `cic_expo_busy` (503).
  - A presenter only on a Workshop or Talk, a Panelist only on a Panel.
  - The email is stored lowercased.

## `cic_expo_person_remove`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_person_remove` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Takes a person off a Program Item.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`
- Reads:
  - table `wp_cic_expo_people`: the row
  - table `wp_cic_expo_items`: its item
- Writes:
  - table `wp_cic_expo_people`: the row deleted
  - transient `cic_expo_front`: deleted through `cic_expo_front_bust`
- Assumes:
  - Runs its change under the Expo's lock, `cic_expo_locked` (a `GET_LOCK` named after the Expo, waiting up to 10 seconds); a busy Expo gives `cic_expo_busy` (503).
  - True only when a row was deleted.

## `cic_expo_copresenter_pitches`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_copresenter_pitches` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Finds the Program Pitches that name one of these email addresses as a co-presenter, and which entries in each pitch's list match.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_row`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_cic_expo_pitches`: rows whose raw `copresenters` contains the address (LIKE), for one Expo or all
- Assumes:
  - The LIKE only narrows; the exact match is made on the decoded list.
  - Each address is expected lowercased.

Known quirks:

- **question, open** (`expo-copresenter-like-misses-escaped-slash`, found batch 2 (Expo)): The narrowing LIKE runs on the raw JSON column. `wp_json_encode` writes '/' as '\/', so an address with '/' in it (allowed in a local part) would never match, and would be neither exported nor erased.

  Rare in practice. The exact comparison afterwards is on the decoded values, so only the LIKE pre-filter is affected.

  Evidence: careers-industry-core/inc/expo/program.php:413; careers-industry-core/inc/expo/pitches.php:214 and 279 (co-presenters stored with wp_json_encode).

## `cic_expo_erase_person`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_erase_person` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Erases one person's Program data at every Expo: their Program Pitches, their rows on Program Items, their name on other people's pitches, and their choices, whose Workshop Places go to the waitlists.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - other `users`: the account's address
  - table `wp_cic_expo_pitches`: the person's Pitches and those naming them as co-presenter
  - table `wp_cic_expo_choices`: the person's choices
  - table `wp_cic_expo_people`: rows matched by account or address
  - table `wp_cic_expo_items`: the items of those rows
- Writes:
  - table `wp_cic_expo_pitches`: the person's own Pitches deleted; their entry taken out of others' co-presenter lists
  - table `wp_cic_expo_people`: their rows deleted
  - table `wp_cic_expo_choices`: released, through `cic_expo_release_try`
  - transient `cic_expo_front`: deleted through `cic_expo_front_bust`
  - table `wp_cic_mailq`: the promoted emails, queued through `cic_expo_release_try` and `cic_expo_place_mail`
  - table `wp_cic_log`: through `cic_expo_release_try`, when the Expo stayed busy
- Sends:
  - email `expo_alert_panel_empty, expo_alert_item_no_presenter`: to staff, after the locks, once per published item left with nobody shown
  - email `expo_alert_places_busy`: through `cic_expo_places_busy_alert`, when `$must` and the release found the Expo busy
  - email `expo_place_promoted`: through `cic_expo_release_try`, to those promoted
- Assumes:
  - Each Expo under its own lock, one at a time; places are released first, outside this function's lock.
  - With `$must` (account deletion) a busy Expo is changed without the lock; otherwise it is left and `busy` is reported.
  - A Program Item an approved Pitch made stays.
  - Hands back `[ removed, busy ]`.

Known quirks:

- **comment-mismatch, open** (`expo-erase-person-daily-release-current-only`, found batch 2 (Expo)): The comment says that after an account deletion finds the Expo busy, 'the daily task releases what's left'. But `cic_expo_release_stale` only looks at the current, published Expo, so choices at any other Expo stay.

  With `$must`, a failed `cic_expo_release_try` alerts staff and moves on. The work under the lock that follows deletes pitches and people rows, but not choices. Choices (and Workshop Places) of a deleted account at an Expo that isn't the current published one are never released by the daily task.

  Evidence: careers-industry-core/inc/expo/program.php:464-465; careers-industry-core/inc/expo/myexpo.php:541-546 (cic_expo_release_stale returns unless cic_expo_current() is published).

## `cic_expo_person_set_moderator`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_person_set_moderator` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Makes one of a Panel's Panelists its moderator. The one before goes back to Panelist. Given 0, the Panel has no moderator.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`
- Reads:
  - table `wp_cic_expo_items`: the Panel
  - table `wp_cic_expo_people`: the chosen row
- Writes:
  - table `wp_cic_expo_people`: the moderator set back to `panelist`, then the chosen row set to `moderator`
  - transient `cic_expo_front`: deleted through `cic_expo_front_bust`
- Assumes:
  - Runs its change under the Expo's lock, `cic_expo_locked` (a `GET_LOCK` named after the Expo, waiting up to 10 seconds); a busy Expo gives `cic_expo_busy` (503).
  - Any Panelist row on the Panel qualifies, whatever its status.
  - 0 clears the moderator.
  - False for a non-Panel, a row on another item, or a busy Expo.

Known quirks:

- **question, open** (`expo-moderator-any-status-busy-same-false`, found batch 2 (Expo)): Any Panelist row can be made moderator whatever its status, including one still invited or one who declined. A busy Expo also returns the same false as a wrong person.

  The only check is role in (panelist, moderator). A moderator who hasn't accepted is shown nowhere (`cic_expo_person_shown` needs accepted), so the public Program can end up with no visible moderator. When `cic_expo_locked` returns `cic_expo_busy`, `true === $ok` is false and staff see the wrong-person message.

  Evidence: careers-industry-core/inc/expo/program.php:539; careers-industry-core/inc/expo/admin.php:1540-1551 (Make moderator is offered on every Panelist row), 1359-1360 (false shows 'Only a Panel’s Panelists can moderate it.').

## `cic_expo_person_org`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_person_org`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_person_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Says what to show beside a shown person's name in public: their organization's name, or "Alum" or "Faculty", or nothing.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
- Reads:
  - user-meta `cic_org`: the account's organization, through `cic_user_org`
  - post `ci_org`: the organization and its name, through `cic_org_get`
  - user-meta `cic_prev_role, cic_req_role`: the kind of a pending account, through `cic_expo_kind`
  - other `users`: the account's role, through `cic_expo_kind`
- Assumes:
  - `''` for a row with no account.

## `cic_expo_program_front`

- Id: `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
- Page: `/codebase/careers-industry-core/inc/expo/program/people/#fn-cic_expo_program_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/program/people.mdx`)

Builds the public Program of an Expo: its published Program Items, with their shown people and a Workshop's places left. Never a time, a Space or an email address.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_items`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_row`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_shown`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_org`
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
- Reads:
  - table `wp_cic_expo_items`: published items
  - table `wp_cic_expo_people`: their shown people, in one query
  - table `wp_cic_expo_reps`: Representatives without an account, by address
  - table `wp_cic_expo_regs`: their confirmed registrations
  - table `wp_cic_expo_choices`: places given, one GROUP BY count
  - post `attachment`: the image's medium URL
- Assumes:
  - Never a time, a Space or an email address.
  - `left` is null except for a Workshop with a capacity.
