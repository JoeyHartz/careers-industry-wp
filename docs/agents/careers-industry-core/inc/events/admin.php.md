# careers-industry-core/inc/events/admin.php

The staff side of Events. The Details box on an Event's editing screen and its save, the All events list, and the Cancel, Restore and Delete permanently screens.

This file is what staff see when they look after Events in the dashboard:

Page: `/codebase/careers-industry-core/inc/events/admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Documented: 15. With facts: 15.

## `cic_event_preset`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_preset`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_preset` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Fills in a new Event's Details box ahead of time when staff came from Add a Review Event: a Portfolio Reviews Event with booking on and sign-up off.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`

## `cic_event_details_box`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_details_box`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_details_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Draws the Details box: the messages about this Event, its Cancel or Restore, its Series, the form fields for its facts, and links to its sign-ups or its Review Event.

- Runs when:
  - admin `the Details meta box on the ci_event editor`: added at `add_meta_boxes_ci_event`
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: the Details box links to the Event's own sign-ups, with how many signed up; a Draft has no link
- Calls:
  - `careers-industry-core/inc/events/admin.php#cic_event_preset`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/rules.php#cic_event_form_values`
  - `careers-industry-core/inc/events/admin.php#cic_event_form_typed`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/events/admin.php#cic_event_flash_show`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_change_notice_rev`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_change_notice`
  - `careers-industry-core/inc/events/store.php#cic_event_people`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_mailed_says`
  - `careers-industry-core/inc/events/rules.php#cic_event_can_restore`
  - `careers-industry-core/inc/events/series.php#cic_event_series_box`
  - `careers-industry-core/inc/events.php#cic_ev_pages`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_new`: from the query string: `review` presets a new Event
  - post-meta `_cic_ev_refused_in`
  - post-meta `_cic_ev_refused`
- Writes:
  - global `$GLOBALS['cic_event_restore_form']`: when the Restore button is shown
- Sends:
  - output `the Details box`: its fields post as `cic_ev[...]`, with the `cic_event_details` nonce in `cic_event_nonce`

## `cic_event_form_typed`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_form_typed`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_form_typed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Works out what the Details box shows after a refused save: what was typed, laid over the facts as saved.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`

## `cic_event_apply`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Saves an Event's Details. It checks every rule first, and on a refusal keeps the facts the Event had. On success it saves, moves the sign-ups and sends the change emails, and keeps the Review Event in step.

- Runs when:
  - hook `save_post_ci_event`: only when the request carries a valid `cic_event_nonce` and the user may manage options; not an autosave or revision
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event` helper route of the end-to-end tests
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/rules.php#cic_event_clean`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_live`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
  - `careers-industry-core/inc/events/booking.php#cic_event_booking_refusal`
  - `careers-industry-core/inc/events/rules.php#cic_event_redate_refusal`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
  - `careers-industry-core/inc/events/admin.php#cic_event_refusal`
  - `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
  - `careers-industry-core/inc/events/store.php#cic_event_save_facts`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_moved_says`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_held`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_form`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_times`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_event`
  - post-meta `_cic_ev_first`: whether this is its first publish
  - post-meta `cic_ev_key`
- Writes:
  - table `wp_posts`: `post_status` set to `draft` directly, on a refused first publish or a refused scheduled Event
  - post-meta `_cic_ev_first`: deleted
  - post-meta `cic_ev_key`: set when empty
  - post-meta `_cic_ev_refused`: set on a refusal, or to the P5 hold; deleted otherwise
  - post-meta `_cic_ev_refused_in`: what was typed, on a refusal; a dateless Draft's times; deleted otherwise
- Assumes:
  - The caller has checked the nonce and the user's rights (the `save_post_ci_event` hook does).

## `cic_event_refusal`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_refusal`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Decides what a refused save does to an Event: a first publish or a scheduled Event goes back to Draft, and any other Event keeps the facts it had. It also writes the message staff see.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`

## `cic_event_signup_cell`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_signup_cell`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_signup_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Writes an Event's Sign-ups cell on All events: "3 / 10" with a limit, "3" without, ", +2 waiting" when some wait, and a dash when sign-up is off.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

## `cic_event_booking_cell`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_booking_cell`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_booking_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Writes the Sign-ups cell of an Event with booking: "Booking: 3 Reviewers, 5 booked".

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

## `cic_event_page_window`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_page_window`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_page_window` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Works out the paging of All events: which page, how many rows to show, and whether Previous and Next links are needed.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

## `cic_events_admin_page`

- Id: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_events_admin_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Draws the All events tab: its views, its Event Type filter, a table of Events with their actions, and paging. With `?cancel=` or `?delete=` on its address it draws that confirmation instead.

- Runs when:
  - admin `Events › All events`: the `events` tab of the `cic-events` hub (`cic_events_hub` in `admin-menu.php`)
- Calls:
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`
  - `careers-industry-core/inc/events.php#cic_ev_pages`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/store.php#cic_events_query`
  - `careers-industry-core/inc/events/admin.php#cic_event_page_window`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/events/admin.php#cic_event_flash_show`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/rules.php#cic_event_when`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
  - `careers-industry-core/inc/events/admin.php#cic_event_booking_cell`
  - `careers-industry-core/inc/events/admin.php#cic_event_signup_cell`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
  - `careers-industry-core/inc/events/rules.php#cic_event_can_restore`
  - `careers-industry-core/inc/events/admin.php#cic_event_restore_button`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate_button`
  - `careers-industry-core/inc/events/series.php#cic_event_series_members`
  - `careers-industry-core/inc/events/series.php#cic_event_series_cell`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_events_hub`
- Reads:
  - request `cancel`
  - request `delete`
  - request `view`
  - request `type`
  - request `series`
  - request `paged`
  - post `ci_event`: the Trash count, through `wp_count_posts`
- Sends:
  - output `the All events list`

## `cic_event_cancel_screen`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_cancel_screen` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Draws the Cancel confirmation: the Event, when it is, how many people cancelling emails, and a button that sends the cancel.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/rules.php#cic_event_when`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel_sentence`
  - `careers-industry-core/inc/events/store.php#cic_event_people`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Reads:
  - request `cancel`: the Event's ID
- Sends:
  - output `the cancel confirmation`: a form posting `cic_event_cancel` to admin-post.php with the `cic_event_cancel_<ID>` nonce

## `cic_event_delete_screen`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_delete_screen` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Draws the Delete permanently confirmation for an Event in the Trash: what goes with it, and a button that sends the delete.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_says`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Reads:
  - request `delete`: the Event's ID
- Sends:
  - output `the permanent delete confirmation`: a form posting `cic_event_delete` to admin-post.php with the `cic_event_delete_<ID>` nonce

## `cic_event_restore_fields`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_restore_fields`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_restore_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Writes the hidden fields of a Restore form: the action, the Event's ID and its nonce.

- Runs when:
  - hook `admin_footer`: the Details box's Restore form (from a hook in `admin.php`)
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_restore_button`
- Sends:
  - output `hidden fields`: action `cic_event_restore`, id and a `cic_event_restore_<ID>` nonce

## `cic_event_restore_button`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_restore_button`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_restore_button` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Writes a Restore button inside a form of its own, posting to `admin-post.php`.

- Calls:
  - `careers-industry-core/inc/events/admin.php#cic_event_restore_fields`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Sends:
  - output `a Restore form`

## `cic_event_flash`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_flash`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_flash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Leaves a short message for the next screen this person opens: what a Cancel, Restore, Delete, Duplicate or Unlink did.

- Runs when:
  - admin `admin_post_cic_event_cancel`: from a hook in `admin.php`
  - admin `admin_post_cic_event_restore`: from a hook in `admin.php`
  - admin `admin_post_cic_event_delete`: from a hook in `admin.php`
  - admin `admin_post_cic_event_duplicate`: from a hook in `series.php`
  - admin `admin_post_cic_event_unlink`: from a hook in `series.php`
  - hook `admin_init`: a refused trash, on the way to All events (from a hook in `admin.php`)
  - hook `load-edit.php`: Empty Trash that kept some Events (from a hook in `lifecycle.php`)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - transient `cic_ev_flash_<user ID>`: msg, ok and for, for 5 minutes

## `cic_event_flash_show`

- Id: `careers-industry-core/inc/events/admin.php#cic_event_flash_show`
- Page: `/codebase/careers-industry-core/inc/events/admin/#fn-cic_event_flash_show` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/admin.mdx`)

Shows the message `cic_event_flash` left, once, when it is meant for this screen, then forgets it.

- Runs when:
  - hook `admin_notices`: on the Trash list screen, `edit-ci_event` (from a hook in `admin.php`)
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Reads:
  - transient `cic_ev_flash_<user ID>`
- Writes:
  - transient `cic_ev_flash_<user ID>`: deleted once shown, only when its `for` matches
- Sends:
  - output `a notice`
