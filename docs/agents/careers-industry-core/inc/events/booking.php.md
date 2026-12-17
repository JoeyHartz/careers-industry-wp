# careers-industry-core/inc/events/booking.php

Booking. The Review Event a Portfolio Reviews Event owns when students book Review Sessions, how it follows its Event, and when it is open to the public.

Most Events take sign-ups: a student presses Sign up and has a place. A Portfolio Reviews Event can have booking on instead. Then students book a Review Session with a Reviewer, in a Slot of its time.

Page: `/codebase/careers-industry-core/inc/events/booking/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Documented: 14. With facts: 14.

## `cic_event_rev_uid`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_uid`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_uid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Makes the name an Event's Review Event has in the table: `event-` and the Event's ID, like `event-7`.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`

## `cic_event_rev_event_id`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_event_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Reads which Event a Review Event belongs to from its name: `event-7` gives 7, and the Expo's names give 0.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
  - `careers-industry-core/inc/events/store.php#cic_events_v3_slugs`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_refusal`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_next_id`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_page_row`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_url`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_pick`

## `cic_event_rev`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Finds an Event's Review Event: its row, with its settings read, or `null` when it has none.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-rev` helper route of the end-to-end tests
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-rev-seed` helper route of the end-to-end tests
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-rev-hold` helper route of the end-to-end tests
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-rev-stuck` helper route of the end-to-end tests
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_uid`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_link_ok`
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`
  - `careers-industry-core/inc/events/store.php#cic_event_people`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
- Reads:
  - table `wp_cic_rev_events`: the row whose id is the Event's key, through `cic_rev_event`; kept only when its uid is `event-<ID>`

## `cic_event_rev_copy`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_copy`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_copy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Picks what a Review Event copies from its Event: the title, place, description, page address and whether it is all day. The title, place and address are cut to fit the table's columns; the description is not cut.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`

## `cic_event_rev_ensure`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_ensure` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Makes an Event's Review Event if it should have one and doesn't yet: a Published Event, not Past or Cancelled, with booking on.

- Runs when:
  - hook `transition_post_status`: priority 20, a scheduled Event becoming Published
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_uid`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_rev_settings`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_copy`
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Reads:
  - post `ci_event`
  - post-meta `_cic_ev_rev_settings`: a duplicate's carried booking settings
- Writes:
  - table `wp_cic_rev_events`: one new row, with database errors hidden so a second insert of the same id fails quietly
  - post-meta `_cic_ev_rev_settings`: deleted after the insert, whether or not it worked
- Sends:
  - log `rev_event`: only when the row was made

Known quirks:

- **comment-mismatch, open** (`event-rev-ensure-deletes-settings-on-failed-insert`, found pilot (Events)): `_cic_ev_rev_settings` is deleted after the insert even when the insert failed for a reason other than a duplicate key, so the comment's "applied, or another save made the row first" misses a case: a duplicate's carried booking settings can be lost.

  `suppress_errors( true )` hides database errors so that a second insert of the same primary key fails quietly. Any other insert failure (a database error, for example) is just as quiet. Line 96 deletes the meta whatever `$ok` is, so the next save makes the row with `cic_rev_settings_defaults()` and not the original's settings. Deleting it only when `$ok` is true, or when `cic_event_rev()` finds the row, would match the comment.

  Evidence: careers-industry-core/inc/events/booking.php:77-101.

## `cic_event_rev_place_told`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_place_told`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_place_told` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Says whether a new place for an Event is told to the people booked on its Review Event, or only copied quietly.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`

## `cic_event_rev_follow`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_follow` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

After a save, brings an Event's Review Event in step with it. New words are copied quietly. A new time moves its Slots and Review Sessions and sends updated invites, and a new place is told to the people booked.

- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_copy`
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_move_kind`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_place_told`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
- Reads:
  - post `ci_event`
  - table `wp_cic_rev_events`
- Writes:
  - table `wp_cic_rev_events`: the copied words; on `set`, the new start, end and all day under the Review Event's lock (the update's result is not checked); on `none`, a stale `moved` mark cleared under the lock; on `move`, the `moved` mark (status, new_start, new_end), put back if the Session Change fails
- Sends:
  - other `a Session Change`: `cic_rev_change( 'event_moved' )` for a new time, or `'event_place_changed'` for a new place alone: the reviews code moves Review Sessions and sends the people booked updated invites
  - log `rev_event`: when the Session Change failed
  - log `rev_shift`: when it went through
- Assumes:
  - The `$old_facts` argument is not read: the row's own start, end and all day are compared with the Event's as saved now.

Known quirks:

- **question, open** (`event-rev-follow-set-update-unchecked`, found pilot (Events)): On the `set` path the `$wpdb->update` result is never checked, so the function returns true and the save reports success even when the Review Event kept its old times.

  A later save would probably catch up, because the times would still differ and `cic_event_rev_move_kind` would give `set` again. Is that self-healing enough, or should a failed write come back as a WP_Error with `time` set, so that `cic_event_after_save` puts the time back? The update of the copied words and the `moved` mark (line 202) is unchecked too: if it fails on a `move`, `event_moved` is still asked for a row that was never marked.

  Evidence: careers-industry-core/inc/events/booking.php:152-182, 193-204.

## `cic_event_rev_counts`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Counts what hangs off a Review Event: its Reviewers, its Review Sessions, those still to come, its waitlist, and the people it has now.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-rev` helper route of the end-to-end tests
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`
  - `careers-industry-core/inc/events/store.php#cic_event_people`
- Reads:
  - table `wp_cic_rev_reviewers`
  - table `wp_cic_rev_sessions`
  - table `wp_cic_rev_waitlist`

## `cic_event_booking_refusal`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_booking_refusal`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_booking_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Decides whether a save may change an Event's booking, and gives the sentence that refuses it if not.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`

## `cic_event_rev_move_kind`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_move_kind`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_move_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Decides what a save does to a Review Event's time: nothing, take the new time quietly, or move its Slots and Review Sessions.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`

## `cic_event_rev_drop`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_drop` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Deletes an Event's Review Event when staff turn booking off and nobody is attached to it.

- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/events/booking.php#cic_event_booking_refusal`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Writes:
  - table `wp_cic_rev_waitlist`: rows of the Review Event deleted
  - table `wp_cic_rev_events`: the row deleted
- Sends:
  - log `rev_event`: when the row was deleted

## `cic_event_rev_live_for`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_live_for`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_live_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Decides whether a Review Event is open to the public, from its Event's facts: only while the Event is Published, not Cancelled and has no password.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`

## `cic_event_rev_live`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Says whether a Review Event is open to the public now, reading its Event each time.

- Runs when:
  - test `dev/checks.php`: a row that is not an Event's only
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-rev` helper route of the end-to-end tests
- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live_for`
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_requested`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
- Reads:
  - post `ci_event`: status and password
  - post-meta `cic_ev_cancelled`

## `cic_event_rev_delete`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Deletes a Review Event and everything of it: survey answers, Review Sessions, Reviewers, waitlist, and the row itself.

- Runs when:
  - hook `before_delete_post`: an Event deleted permanently (from a hook in `lifecycle.php`)
- Calls:
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_rev_answers`
  - table `wp_cic_rev_sessions`
  - table `wp_cic_rev_reviewers`
  - table `wp_cic_rev_waitlist`
  - table `wp_cic_rev_events`
- Assumes:
  - Its callers have already decided the delete is allowed: it waits for the Review Event's lock and then deletes even if it never got it (`force`).
