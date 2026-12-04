# careers-industry-core/inc/events/lifecycle.php

What a change to an Event does to its people. Moving their sign-ups and emailing them after a save, cancelling and restoring, and stopping an Event with people from leaving the site.

This file looks after the people of an Event when staff change it. When a save moves the Event to a new time or place, their sign-ups move with it and they get an email. When staff cancel it, everyone signed up is told. When nobody was told, staff can restore it.

Page: `/codebase/careers-industry-core/inc/events/lifecycle/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Documented: 25. With facts: 25.

## `cic_event_moved_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_moved_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_moved_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Turns the code that `cic_event_after_save` hands back, when it could not move an Event's people, into the sentence staff read.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`

## `cic_event_change_notice_rev`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_change_notice_rev`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_change_notice_rev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

The notice in the Details box of an Event with a Review Event: how many people will be sent an updated invite if the time or place changes.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`

## `cic_event_change_notice`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_change_notice`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_change_notice` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

The notice in the Details box of a Published Event: how many people are signed up and will be emailed about a change of time or place.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`

## `cic_event_move_plan`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_move_plan`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_move_plan` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Decides whether a save touches an Event's sign-up records, and whether the people get their reminder email again because the Event moved to another day.

- Runs when:
  - test `dev/checks.php`
- Calls:
  - `careers-industry-core/inc/events/rules.php#cic_event_change_mails`
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
- Assumes:
  - `$old` and `$new` are Event facts as `cic_event_facts` gives them; a missing or 0 `start` means no move.
  - `$tz` is the zone whose calendar date decides `rearm` (the callers pass `cic_ev_tz()`).

## `cic_event_signup_copy`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_signup_copy`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_signup_copy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Makes the copy of an Event that each sign-up record keeps: its title, when it is, and its place, worded as a new sign-up words them.

- Runs when:
  - test `dev/checks.php`
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-signups` helper route of the end-to-end tests
- Calls:
  - `careers-industry-core/inc/events/rules.php#cic_event_row`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_when`
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`

## `cic_event_put_time_back`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_put_time_back` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Undoes the new time of a save whose people could not be moved: the Event's start, end and all day go back as they were, and its place too when asked.

- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
- Writes:
  - post-meta `cic_ev_start`
  - post-meta `cic_ev_end`
  - post-meta `cic_ev_allday`: set to 1, or deleted when `$old` is not all day
  - post-meta `cic_ev_loc`: only when `$place`
- Assumes:
  - `$old` has `start`, `end`, `allday` and (when `$place`) `loc`, as `cic_event_facts` gives them.

## `cic_event_after_save`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_after_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

After staff save an Event's facts, brings its people along: their sign-ups follow the new start and words, people move up the waitlist, and everyone is emailed when a Published Event's time or place changed.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_move_plan`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_signup_copy`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_move`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`
  - `careers-industry-core/inc/events/rules.php#cic_event_change_mails`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_people`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Reads:
  - post `ci_event`: the Event's title and status
  - table `wp_cic_signups`: through `cic_signup_move` and `cic_signup_people`
- Writes:
  - post-meta `cic_ev_loc`: put back when its Review Event could not take a new place
  - table `wp_cic_signups`: the rows move to the new start and take the new copy (`cic_signup_move`)
- Sends:
  - email `event_changed`: queued (`cic_email_queue`) to each person signed up at the new start with a valid email, only when `cic_event_change_mails` says so and the Event has no booking
- Assumes:
  - The new facts are already saved (`cic_event_apply` calls it after `cic_event_save_facts`).
  - `$old` are the facts read before the save, `$old_title` and `$old_state` the title and state then.

Known quirks:

- **bug, open** (`event-after-save-busy-set-keeps-new-time`, found pilot (Events)): On the quiet `set` path a busy Review Event returns `cic_rev_busy` with no `time` or `place` data, so nothing is put back and the second `cic_event_rev_follow` call may apply the new times, yet the function returns -2 and staff read "The time was not changed".

  In the `set` case, `cic_event_rev_follow` returns whatever `cic_rev_with_event` returns. When the lock is busy, that is a `cic_rev_busy` WP_Error whose data is only `{ status: 503 }`. In `cic_event_after_save`, `$time` and `$place` are then both false, so neither `cic_event_put_time_back` nor the place restore runs, and the Event keeps its new start, end, all day and place. The second `cic_event_rev_follow( $id, $old )` runs the `set` path again and its result is ignored. If the lock is free by then, the row takes the new times too. Either way the function returns -2, and staff read `CIC_EVENT_REV_BUSY` ("The time was not changed…") while the Event's time did change. The page entry describes the behaviour as it is.

  Evidence: careers-industry-core/inc/events/lifecycle.php:127-141; careers-industry-core/inc/events/booking.php:152-178; careers-industry-core/inc/reviews/change.php:50-52.

## `cic_event_cancel_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_cancel_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

The sentence on the cancel confirmation of an Event without a Review Event: how many people cancelling will email.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel_sentence`

## `cic_event_cancel_sentence`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel_sentence`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_cancel_sentence` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Picks the cancel confirmation's sentence: the sign-ups' one, or for an Event with a Review Event, one that names the people booked, reviewing or on its waitlist.

- Runs when:
  - test `dev/checks.php`
- Calls:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel_says`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`

## `cic_event_rev_told`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_rev_told`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_rev_told` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Works out how many of a Review Event's people a cancel told, counting anyone who joined while the cancel was waiting its turn.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`

## `cic_event_mailed_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_mailed_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_mailed_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Writes "N people were emailed." for a cancelled Event.

- Runs when:
  - test `dev/checks.php`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`

## `cic_event_cancel`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Cancels a Published Event that has not passed. Every live sign-up is closed and its person emailed, its Review Event is cancelled first, and the Event keeps its page, marked Cancelled, but leaves the lists.

- Runs when:
  - admin `admin_post_cic_event_cancel`: the cancel confirmation's POST, after its nonce and `manage_options` are checked (from a hook in `admin.php`)
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-cancel` helper route of the end-to-end tests
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_rev_told`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_mail_args`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/events/rules.php#cic_event_when`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_mailed_says`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_event`: read again inside the lock, after clearing its caches
  - table `wp_cic_signups`: every confirmed or waitlist row of the Event's key, at any start
  - post-meta `_cic_ev_refused`
- Writes:
  - table `wp_cic_signups`: those rows set to `closed`
  - post-meta `cic_ev_cancelled`: the time it was cancelled
  - post-meta `cic_ev_cancel_mailed`: the closed sign-ups plus the Review Event's people told
  - post-meta `_cic_ev_touched`
  - post-meta `_cic_ev_refused`: deleted when it ends with `CIC_EVENT_GUARD_TAIL`
- Sends:
  - email `event_cancelled`: queued to each closed sign-up's person with a valid email, after the sign-up lock is released; a Review Event's people are told by `cic_rev_change( 'event_cancelled' )` instead
  - log `event_cancelled`: the title, when, and how many were emailed
- Assumes:
  - The caller has checked the nonce and that the user may manage options.

Known quirks:

- **bug, open** (`event-cancel-review-cancelled-before-signups-close`, found pilot (Events)): The Review Event is cancelled and its people emailed (`cic_rev_change( 'event_cancelled' )`) before the sign-ups' UPDATE runs, so if that UPDATE fails the function says the Event was not cancelled while its Review Event stays cancelled and its people stay told.

  At line 275 the Review Event is cancelled through a Session Change, which sends the reviews code's emails. At line 284 the UPDATE that closes the sign-ups can return false. The function then returns the WP_Error "The sign-ups could not be closed, so the Event was not cancelled" without setting `cic_ev_cancelled` or `cic_ev_cancel_mailed`. The Event is left Published, with a Cancelled Review Event whose people were told it was cancelled, and `cic_ev_cancel_mailed` records none of it, so Restore's check does not see them.

  Evidence: careers-industry-core/inc/events/lifecycle.php:272-290.

## `cic_event_restore`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_restore` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Brings back a Cancelled Event whose cancel emailed nobody: it is no longer Cancelled, it is back in the lists, and its Review Event is open again.

- Runs when:
  - admin `admin_post_cic_event_restore`: the Restore button's POST, after its nonce and `manage_options` are checked (from a hook in `admin.php`)
  - test `tests/e2e/mu-plugins/ci-e2e.php`: the `/ci-e2e/v1/event-restore` helper route of the end-to-end tests
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_can_restore`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_event`
  - post-meta `cic_ev_cancelled`
  - post-meta `cic_ev_cancel_mailed`
- Writes:
  - table `wp_cic_rev_events`: its Review Event's row from `cancelled` back to `active`, under the Review Event's lock
  - post-meta `cic_ev_cancelled`: deleted
  - post-meta `cic_ev_cancel_mailed`: deleted
  - post-meta `_cic_ev_touched`
- Sends:
  - log `event_restored`
- Assumes:
  - The caller has checked the nonce and that the user may manage options.

## `cic_event_leave_decision`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_decision`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_leave_decision` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Decides whether an Event may move from one post status to another: a Published Event with people may not leave Published.

- Runs when:
  - test `dev/checks.php`
- Calls:
  - `careers-industry-core/inc/events/rules.php#cic_event_guard`
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`

## `cic_event_leave_refusal`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_leave_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Asks, for an Event as it is stored now, whether it may move to another status, and gives the sentence that refuses it if not.

- Runs when:
  - filter `rest_pre_insert_ci_event`: the status a REST save asks for (from a hook in `lifecycle.php`)
  - filter `wp_insert_post_data`: an update of an Event (from a hook in `lifecycle.php`)
  - filter `pre_trash_post`: from a hook in `lifecycle.php`
  - filter `rest_request_before_callbacks`: a REST DELETE of an Event (from a hook in `lifecycle.php`)
  - filter `pre_delete_post`: from a hook in `lifecycle.php`
  - hook `admin_action_trash`: from a hook in `lifecycle.php`
  - hook `admin_action_delete`: from a hook in `lifecycle.php`
  - hook `admin_init`: All events after a trash, to say why an Event was kept (from a hook in `admin.php`)
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_decision`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/store.php#cic_event_people`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_event`: its type and status as stored

## `cic_event_held`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_held` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Remembers, for the rest of one request, that a save tried to take an Event out of Published and was refused.

- Runs when:
  - filter `wp_insert_post_data`: records the refusal (from a hook in `lifecycle.php`)
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Reads:
  - global `$held`: a static array, for this request only
- Writes:
  - global `$held`: when `$why` is given

## `cic_event_leave_record`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_record`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_leave_record` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Saves a refusal on the Event, so the Details box and the block editor can show it.

- Runs when:
  - filter `wp_insert_post_data`: from a hook in `lifecycle.php`
  - filter `pre_trash_post`: from a hook in `lifecycle.php`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post-meta `_cic_ev_refused`

## `cic_event_delete_counts`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Counts what a permanent delete of an Event takes with it: its sign-up records, and its Review Event's Reviewers and Review Sessions.

- Runs when:
  - filter `rest_request_before_callbacks`: a REST DELETE with `force` (from a hook in `lifecycle.php`)
  - admin `admin_post_cic_event_delete`: from a hook in `admin.php`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_count`
- Reads:
  - table `wp_cic_signups`: a count of every row of the Event's key, in any status

## `cic_event_delete_count`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_count`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_count` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Adds up `cic_event_delete_counts` into one number: how many records a permanent delete must confirm.

- Runs when:
  - test `dev/checks.php`: with a stand-in `$wpdb`
  - filter `pre_delete_post`: from a hook in `lifecycle.php`
  - filter `post_row_actions`: the Trash list's Delete Permanently link (from a hook in `lifecycle.php`)
  - hook `admin_action_delete`: from a hook in `lifecycle.php`
  - hook `load-edit.php`: Empty Trash and bulk Delete Permanently (from a hook in `lifecycle.php`)
- Calls:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_event_delete_parts`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_parts`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_parts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Words what a permanent delete also takes, naming only the parts there are: "2 sign-up records and 4 Review Sessions".

- Runs when:
  - test `dev/checks.php`
  - admin `admin_post_cic_event_delete`: from a hook in `admin.php`
- Called by:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_says`

## `cic_event_delete_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

The sentence on the permanent delete confirmation: what deleting the Event also deletes, and that it can't be undone.

- Runs when:
  - test `dev/checks.php`
  - filter `rest_request_before_callbacks`: from a hook in `lifecycle.php`
- Calls:
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_parts`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`

## `cic_event_kept_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_kept_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_kept_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

What Empty Trash or a bulk Delete Permanently says about the Events it kept because they have records.

- Runs when:
  - test `dev/checks.php`
  - hook `load-edit.php`: from a hook in `lifecycle.php`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_event_bulk_delete_split`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_bulk_delete_split`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_bulk_delete_split` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Sorts the posts of an Empty Trash or a bulk Delete Permanently: Events in the Trash with records are kept, the others deleted, and anything else is left alone.

- Runs when:
  - test `dev/checks.php`
  - hook `load-edit.php`: from a hook in `lifecycle.php`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_event_delete_allowed`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_allowed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Remembers, for one request, that staff confirmed the permanent delete of an Event on the confirmation screen.

- Runs when:
  - filter `rest_request_before_callbacks`: from a hook in `lifecycle.php`
  - filter `pre_delete_post`: from a hook in `lifecycle.php`
  - admin `admin_post_cic_event_delete`: sets it, just before `wp_delete_post` (from a hook in `admin.php`)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$ok`: a static array, for this request only
- Writes:
  - global `$ok`: when `$allow`

## `cic_event_rest_status`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_rest_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Works out which status a save through the REST API asks for: the one it sends or the one stored, with a Published date still to come counted as scheduled.

- Runs when:
  - filter `rest_pre_insert_ci_event`: from a hook in `lifecycle.php`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `post_status`: from the prepared post, else the stored one
  - request `post_date_gmt`
  - request `post_date`
