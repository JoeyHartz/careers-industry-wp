# careers-industry-core/inc/expo/schedule.php

The fifth part of schedule.php. Who is in each Schedule Entry, the clashes staff are warned about, and the names of each Program Item's presenters.

Page: `/codebase/careers-industry-core/inc/expo/schedule/clashes/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/clashes.mdx`)

Documented: 32. With facts: 32.

## `cic_expo_person_key`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_person_key`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/clashes/#fn-cic_expo_person_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/clashes.mdx`)

Makes one short key for a person, so the same person is recognized in two places: `u:` and their account's ID, or `e:` and their email when they have no account.

- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`
- Assumes:
  - PURE. `u:<id>` for an account, else `e:<email>` in lowercase, else an empty string.

## `cic_expo_schedule_people`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/clashes/#fn-cic_expo_schedule_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/clashes.mdx`)

Works out who is in each entry: the presenters and accepted Panelists of each Program Item's entry, and the approved Reviewers on the Review Event's entry, with a name to show for each.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_person_key`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_presenters`
- Reads:
  - table `wp_cic_expo_people`: the presenters, and the accepted Panelists and moderators, of the entries' Program Items
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review`, when a `review` entry is given
  - table `wp_cic_rev_reviewers`: its `approved` Reviewers
- Assumes:
  - A person is known by account, else by email; one with neither is left out.
  - A name falls back to the email.

## `cic_expo_schedule_clashes`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/clashes/#fn-cic_expo_schedule_clashes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/clashes.mdx`)

Finds the clashes in an Expo's Schedule and writes each one as a sentence staff can read, like "Room 101: Workshop A and Talk B overlap."

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_timed`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_clashes`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
- Reads:
  - table `wp_cic_expo_entries`: the Expo's entries with a time
  - table `wp_cic_expo_spaces`: names and capacities
  - table `wp_cic_expo_items`: each Workshop's capacity
  - table `wp_cic_expo_people`: through `cic_expo_schedule_people`
  - table `wp_cic_rev_reviewers`: through `cic_expo_schedule_people`
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_schedule_people`, when a `review` entry has a time
- Assumes:
  - The rules are in `cic_expo_clashes`; this adds the words staff read.

## `cic_expo_schedule_presenters`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_presenters`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/clashes/#fn-cic_expo_schedule_presenters` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/clashes.mdx`)

Lists the names of the presenters and accepted Panelists of each Program Item's entry.

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
- Reads:
  - table `wp_cic_expo_people`: through `cic_expo_schedule_people`
- Assumes:
  - Only `item` entries are passed on, so Reviewers are never listed here.

## `cic_expo_schedule_default_rows`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_default_rows`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving/#fn-cic_expo_schedule_default_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving.mdx`)

Works out a new Expo's three default entries from its hours: Check-in for the first half hour, the Career fair for the whole day, and Lunch from noon to one, when that fits.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`schedule defaults: …`)
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
- Assumes:
  - PURE. Check-in runs from doors open for 30 minutes, or to close if sooner; the career fair from open to close; Lunch from 12:00 to 13:00 local only when that hour is within them.

## `cic_expo_schedule_defaults`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving/#fn-cic_expo_schedule_defaults` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving.mdx`)

Gives a new Expo its default entries, but only when it has no entries at all.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_default_rows`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
- Reads:
  - table `wp_cic_expo_expos`: the Expo's times, through `cic_expo_get`
  - table `wp_cic_expo_entries`: under the lock, whether it has any entries
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (`cic_lock`, waiting up to 10 seconds)
  - table `wp_cic_expo_entries`: the default entries, through `cic_expo_entry_put`
- Assumes:
  - Only an Expo with no entries gets them; a busy Expo gets nothing, without saying so.

## `cic_expo_schedule_heal`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving/#fn-cic_expo_schedule_heal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving.mdx`)

Gives an Expo made before the Expo Schedule existed what a new one gets: the default entries when it has no career fair entry, and an entry for its Review Event when that has none.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_default_rows`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, through `cic_expo_get`
  - table `wp_cic_expo_entries`: under the lock, its `fair` and `review` entries and whether it has any
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (`cic_lock`, waiting up to 10 seconds)
  - table `wp_cic_expo_entries`: the default entries (or only the career fair's) and the Review Event's entry, through `cic_expo_entry_put`
- Assumes:
  - Idempotent. A `past` or ended Expo is left alone, and a busy one adds nothing until the next load.
  - It takes the Expo's lock, so it is never called holding one; it takes no reviews lock.

## `cic_expo_copy_schedule`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving/#fn-cic_expo_copy_schedule` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving.mdx`)

Copies one Expo's Spaces, and its career fair entry and staff's own entries, to another Expo, each moved to the new date at the same time of day.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_shift_ts`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
- Reads:
  - table `wp_cic_expo_expos`: both Expos, through `cic_expo_get`
  - table `wp_cic_expo_spaces`: the first Expo's Spaces
  - table `wp_cic_expo_entries`: the first Expo's entries, and whether the second has a career fair's
- Writes:
  - table `wp_cic_expo_spaces`: a copy of each Space for the second Expo, through `cic_expo_space_save`
  - table `wp_cic_expo_entries`: a copy of each `other` entry and the career fair's (unless it has one), moved to the new date, through `cic_expo_entry_put`
- Assumes:
  - It takes no lock, though `cic_expo_entry_put` says its caller holds one; its caller in `admin.php` runs it on a just-made Expo.
  - Program Items' and the Review Event's entries are not copied.

Known quirks:

- **comment-mismatch, open** (`expo-copy-schedule-no-lock`, found batch 2 (Expo)): `cic_expo_copy_schedule` stores entries with `cic_expo_entry_put` without holding the Expo's lock, but `entry_put`'s docblock says its caller holds that lock.

  In practice this is safe, because the target Expo was created a moment before. But the code doesn't keep the docblock's contract, and a copy into an existing Expo would not be serialized with staff's edits.

  Evidence: careers-industry-core/inc/expo/schedule.php:209: "the caller has checked it and holds the Expo's lock". schedule.php:483-519 calls cic_expo_space_save and cic_expo_entry_put, and never cic_expo_locked. Its only caller is admin.php:427 (cic_expo_do_new), on an Expo created earlier in the same request.

## `cic_expo_same_date`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_same_date`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving/#fn-cic_expo_same_date` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving.mdx`)

Says whether two moments fall on the same date in Chicago.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`

## `cic_expo_schedule_follow`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving/#fn-cic_expo_schedule_follow` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving.mdx`)

After staff save an Expo, moves every entry that isn't on the Expo's new date to it, at the same time of day, and raises each one's `seq`.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_same_date`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_shift_ts`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
- Reads:
  - table `wp_cic_expo_entries`: under the lock, the Expo's entries
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (`cic_lock`, waiting up to 10 seconds)
  - table `wp_cic_expo_entries`: each entry not on the new date moved to it, with `seq` up by one and `updated`
  - global `static $note`: when the Expo was busy, through `cic_expo_schedule_note`
- Assumes:
  - New hours on the same date move nothing.
  - Each update counts as moved whether or not the database took it.

Known quirks:

- **bug, open** (`expo-schedule-follow-counts-failed-moves`, found batch 2 (Expo)): Moving the Expo Schedule to a new date counts every entry as moved, even when its database update failed.

  When an update is refused, staff read that n entries moved, but that entry stays on the old date with its old `seq`. Saving the details again would move it, because entries on another date are moved again, but nothing tells staff to do that.

  Evidence: careers-industry-core/inc/expo/schedule.php:546-556: the result of $wpdb->update(...) is never checked, and ++$n always runs after it. admin.php:361 takes the count and admin.php:380 tells staff "n Schedule Entries moved to the new date." dev/checks.php Q24 (2846, 2848) requires the update's result to be checked in cic_expo_space_save and cic_expo_entry_save, but has no such check for this function.

## `cic_expo_schedule_outside`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_outside`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving/#fn-cic_expo_schedule_outside` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/defaults-and-moving.mdx`)

Lists an Expo's entries that fall outside its hours: starting before the doors open, or ending after they close.

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
- Reads:
  - table `wp_cic_expo_entries`: the Expo's entries
- Assumes:
  - An entry with no time yet is never outside.

## `cic_expo_entry_row`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_row`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/entries/#fn-cic_expo_entry_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/entries.mdx`)

Tidies one stored Schedule Entry: its numbers come out of the database as text, and this turns them back into numbers.

- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
- Assumes:
  - PURE. The row has `id`, `expo_id`, `item_id`, `start_ts`, `end_ts`, `space_id`, `fixed` and `seq`.

## `cic_expo_timed`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_timed`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/entries/#fn-cic_expo_timed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/entries.mdx`)

Keeps only the entries that have a time. A published Program Item's entry has none until staff set it.

- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`
- Assumes:
  - PURE. An entry with `start_ts` 0 or less, a Program Item with no time yet, is left out; the rest are re-numbered from 0.

## `cic_expo_entries`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/entries/#fn-cic_expo_entries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/entries.mdx`)

Reads all of one Expo's Schedule Entries, by start, then end, then ID. Those with no time yet come first.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_times`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_outside`
- Reads:
  - table `wp_cic_expo_entries`: the Expo's entries, by `start_ts`, `end_ts` then `id`

## `cic_expo_entry_get`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/entries/#fn-cic_expo_entry_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/entries.mdx`)

Reads one Schedule Entry by its ID, or gives `null` when there is no such entry.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry_delete`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
- Reads:
  - table `wp_cic_expo_entries`: the one entry by ID

## `cic_expo_entry_of_kind`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/entries/#fn-cic_expo_entry_of_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/entries.mdx`)

Finds an Expo's entry of one kind, the career fair's or the Review Event's, or gives `null` when it has none.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_row`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
- Reads:
  - table `wp_cic_expo_entries`: the Expo's first entry of that kind, by ID

## `cic_expo_entry_put`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/entries/#fn-cic_expo_entry_put` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/entries.mdx`)

Stores a new Schedule Entry as it is given, with no checks: the caller has already checked it.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
- Writes:
  - table `wp_cic_expo_entries`: a new row with `created` and `updated`
- Assumes:
  - It checks nothing: its docblock says the caller has checked the row and holds the Expo's lock.
  - A title is cut to 190 characters.

## `cic_expo_entry_save`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/entries/#fn-cic_expo_entry_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/entries.mdx`)

Adds or changes a Schedule Entry after checking it, then tells the people the change affects: Workshop Places given out, a Program Item's people emailed, and the Review Event moved with its entry.

- Runs when:
  - test `dev/checks.php`: its source is read by the checks (`Q24: saving a Schedule Entry checks its update before it promotes anyone`)
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_day_bounds`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_kind_label`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_changed_mail`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow_entry`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, through `cic_expo_get`
  - table `wp_cic_expo_entries`: the entry before and again under the lock, the Expo's fair or review entry, and the entry as saved
  - table `wp_cic_expo_spaces`: under the lock, that the Space is this Expo's
  - request `$in`: kind (a new entry only), title, start_ts, end_ts, space_id, audience, fixed and item_id, from the caller
  - table `wp_cic_expo_items`: the Program Item, through `cic_expo_promote_locked`, `cic_expo_item` and `cic_expo_item_changed_mail`
  - table `wp_cic_expo_choices`: its waitlist and places, through `cic_expo_promote_locked`, and who chose it, through `cic_expo_item_changed_mail`
  - other `users`: the email address and `first_name` of each person emailed, through `cic_expo_place_mail` and `cic_expo_item_changed_mail`
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review_follow_entry`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (`cic_lock`, waiting up to 10 seconds)
  - table `wp_cic_expo_entries`: a new row through `cic_expo_entry_put`, or the row updated with `updated`, and `seq` up by one when its time or Space changed
  - table `wp_cic_expo_choices`: people waiting for a Workshop given a place when its time changed, through `cic_expo_promote_locked`
  - table `wp_cic_mailq`: the emails below, after the lock
  - table `wp_cic_rev_events`: the Review Event marked `moved` with `new_start` and `new_end` when its entry moved, through `cic_expo_review_follow_entry`, which then asks `cic_rev_change` for the `event_moved` Session Change
  - global `static $note`: what staff need to know of the Review Event following, through `cic_expo_schedule_note`
  - transient `cic_expo_front`: deleted when a place is given, through `cic_expo_promote_locked`
- Sends:
  - email `expo_place_promoted`: to each person given a place, through `cic_expo_place_mail`
  - email `expo_program_changed`: to its people when its entry moved, through `cic_expo_item_changed_mail`
  - response `WP_Error cic_expo_none 404, cic_expo_invalid 400 with fields, cic_expo_entry_exists 409, cic_expo_db 500, or cic_expo_busy 503`: or the entry's ID
- Assumes:
  - An entry's kind and Program Item never change after it is made.
  - A `review` entry is always for `reviewers` and fixed; an `item` entry is always for `everyone`.
  - An Expo has at most one `fair` and one `review` entry.
  - The entry must lie within the Expo's date in Chicago, with an end after its start.

## `cic_expo_entry_delete`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/entries/#fn-cic_expo_entry_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/entries.mdx`)

Deletes a Schedule Entry, unless it is the career fair's or the Review Event's.

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry_delete`
- Reads:
  - table `wp_cic_expo_entries`: the entry, for its kind and Expo
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (`cic_lock`, waiting up to 10 seconds)
  - table `wp_cic_expo_entries`: the row deleted
- Assumes:
  - The `fair` and `review` entries are never deleted.
  - `false` means not found, one of those two, the Expo busy, or the delete refused, without saying which.

## `cic_expo_audience_label`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_audience_label`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/labels/#fn-cic_expo_audience_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/labels.mdx`)

Turns a stored audience, like `presenters`, into the words staff read, like "Presenters and Panelists".

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_entry_row_html`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
- Assumes:
  - PURE. An audience not in `CIC_EXPO_AUDIENCES` comes back with its first letter in capitals.

## `cic_expo_entry_kind_label`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_kind_label`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/labels/#fn-cic_expo_entry_kind_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/labels.mdx`)

Turns a stored kind of entry, like `fair`, into the words staff read, like "Career fair".

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry_delete`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_entry_row_html`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
- Assumes:
  - PURE. A kind not in `CIC_EXPO_ENTRY_KINDS` comes back with its first letter in capitals.

## `cic_expo_day_bounds`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_day_bounds`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/labels/#fn-cic_expo_day_bounds` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/labels.mdx`)

Works out the Expo's date as a span of time: from midnight at the start of its day in Chicago to midnight at the end.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
- Assumes:
  - The day is the Expo's start date in Chicago, from 00:00 to the next 00:00, so a day with a clock change is 23 or 25 hours.

## `cic_expo_schedule_note`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/labels/#fn-cic_expo_schedule_note` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/labels.mdx`)

Keeps one note for staff until it is read: what an entry save or an Expo move couldn't finish, like a Review Event that couldn't move yet.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`
- Reads:
  - global `static $note`: the note left by the last save or move in this request
- Writes:
  - global `static $note`: set when given a note; emptied once it is read
- Assumes:
  - It lasts only for this request, and is read once.

## `cic_expo_runofshow_grid`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow_grid`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/run-of-show/#fn-cic_expo_runofshow_grid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/run-of-show.mdx`)

Lays out the run of show's grid: the 15-minute rows from the first entry to the last, the columns (each Space, with as many lanes as its overlapping entries need), and where each entry starts and how many rows it spans.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`run of show: …`)
- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
- Assumes:
  - PURE. Rows are 15 minutes; an entry in a Space not given goes in the `0` (No Space) column; each entry takes the first lane in its Space that is free by its start.

## `cic_expo_runofshow`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/run-of-show/#fn-cic_expo_runofshow` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/run-of-show.mdx`)

Prints the run of show: a plain page with the Expo's title, date, hours and place, a Print button, and the day as a table of Spaces against time.

- Runs when:
  - hook `admin_post_cic_expo_runofshow`: the file's own closure, for staff with a good nonce and an Expo that exists
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_timed`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_presenters`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow_grid`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_hours`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_kind_label`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_audience_label`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the Expo
  - table `wp_cic_expo_entries`: its entries with a time
  - table `wp_cic_expo_spaces`: its Spaces
  - table `wp_cic_expo_people`: the presenters, through `cic_expo_schedule_presenters`
  - table `wp_cic_rev_events`: the Review Event, for the link to its own run-of-show
- Sends:
  - header `Cache-Control (nocache_headers), Content-Type: text/html; charset=utf-8`: before the page
  - output `the run of show`: a whole printable page: a table `expo-runofshow` of Spaces against 15-minute rows, each entry with its time, presenters, audience and Fixed; or a line saying there are no entries

## `cic_expo_schedule_csv`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/run-of-show/#fn-cic_expo_schedule_csv` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/run-of-show.mdx`)

Sends the Expo Schedule as a CSV file: one row for each entry, with its start, end, Space, title, kind, audience, whether it is fixed, and its presenters.

- Runs when:
  - hook `admin_post_cic_expo_schedule_csv`: the file's own closure, for staff with a good nonce and an Expo that exists
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_presenters`
  - `careers-industry-core/inc/helpers.php#cic_csv_safe`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_kind_label`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_audience_label`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the Expo
  - table `wp_cic_expo_entries`: every entry, with or without a time
  - table `wp_cic_expo_spaces`: Space names
  - table `wp_cic_expo_people`: the presenters, through `cic_expo_schedule_presenters`
- Sends:
  - header `Cache-Control (nocache_headers), Content-Type: text/csv; charset=utf-8, Content-Disposition: attachment`: `illinois-design-expo-schedule-<date>.csv`
  - output `the CSV`: a byte-order mark, the header row Start, End, Space, Title, Kind, Audience, Fixed, Presenters, and one row per entry, every cell through `cic_csv_safe`

## `cic_expo_space_row`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_space_row`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/spaces/#fn-cic_expo_space_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/spaces.mdx`)

Tidies one stored Space: its numbers come out of the database as text, and this turns them back into numbers.

- Called by:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
- Assumes:
  - PURE. The row has `id`, `expo_id`, `capacity` and `sort`.

## `cic_expo_spaces`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/spaces/#fn-cic_expo_spaces` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/spaces.mdx`)

Reads one Expo's Spaces, in their order, each under its own ID.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_program_times`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
- Reads:
  - table `wp_cic_expo_spaces`: the Expo's Spaces, by `sort` then `id`

## `cic_expo_space_get`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/spaces/#fn-cic_expo_space_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/spaces.mdx`)

Reads one Space by its ID, or gives `null` when there is no such Space.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`
  - `careers-industry-core/inc/expo/program.php#cic_expo_entry_when`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`
- Reads:
  - table `wp_cic_expo_spaces`: the one Space by ID

## `cic_expo_space_save`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/spaces/#fn-cic_expo_space_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/spaces.mdx`)

Adds a new Space to an Expo, or changes one, after checking its name and capacity.

- Runs when:
  - test `dev/checks.php`: its source is read by the checks (`Q24: saving a Space checks its update`)
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
- Reads:
  - table `wp_cic_expo_spaces`: the Space as it is, when changing one
  - table `wp_cic_expo_expos`: that the Expo exists, through `cic_expo_get`
  - request `$in`: name, capacity and sort, from the caller
- Writes:
  - table `wp_cic_expo_spaces`: the row updated, or a new row inserted
- Sends:
  - response `WP_Error cic_expo_none 404, cic_expo_invalid 400 with fields, or cic_expo_db 500`: or the Space's ID
- Assumes:
  - It takes no lock.
  - A name is cut to 120 characters; an empty capacity is stored as 0, meaning none given.

## `cic_expo_space_uses`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/spaces/#fn-cic_expo_space_uses` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/spaces.mdx`)

Counts what uses a Space: how many Schedule Entries are in it, and how many Table Registrations have their table in it.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`
- Reads:
  - table `wp_cic_expo_entries`: entries in the Space, counted
  - table `wp_cic_expo_regs`: registrations whose table is in the Space, counted

## `cic_expo_space_delete`

- Id: `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`
- Page: `/codebase/careers-industry-core/inc/expo/schedule/spaces/#fn-cic_expo_space_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schedule/spaces.mdx`)

Deletes a Space, but only when nothing uses it, holding the Expo's lock so nothing starts using it meanwhile.

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`
- Reads:
  - table `wp_cic_expo_spaces`: the Space, for its Expo
  - table `wp_cic_expo_entries`: under the lock, through `cic_expo_space_uses`
  - table `wp_cic_expo_regs`: under the lock, through `cic_expo_space_uses`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (`cic_lock`, waiting up to 10 seconds)
  - table `wp_cic_expo_spaces`: the row deleted, only when nothing uses it
- Assumes:
  - `false` means not found, in use, the Expo busy, or the delete refused, without saying which.

Known quirks:

- **text-mismatch, open** (`expo-space-entry-delete-false-says-busy`, found batch 2 (Expo)): Whenever `cic_expo_space_delete` or `cic_expo_entry_delete` returns false, staff are told "Someone else is changing this Expo right now", even when that isn't the reason.

  Some cases get a message about someone else changing the Expo when nobody is: a Space that came into use between admin.php's own check (643-647) and the lock, a row that was already deleted, or a delete the database refused.

  Evidence: careers-industry-core/inc/expo/schedule.php:154-170 returns false when the Space is in use under the lock, when the lock is busy, or when $wpdb->delete deletes nothing. schedule.php:356-369 does the same for an entry that is already gone or whose delete was refused. admin.php:648-649 (cic_expo_do_space_delete) and admin.php:713-714 (cic_expo_do_entry_delete) always show the busy message for false.
