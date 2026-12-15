# careers-industry-core/inc/events/store.php

The Event record. How an Event is stored in WordPress, the lookups every other part of Events uses to read it, its address upkeep, and two one-time clean-ups.

This file is where an Event is kept. It tells WordPress about a new kind of content, Events, and about the facts saved with each one. Then it gives the rest of the plugin one place to read them: an Event's facts, its page's contents, its sign-up key, and lists of Events.

Page: `/codebase/careers-industry-core/inc/events/store/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Documented: 14. With facts: 14.

## `cic_event_view`

- Id: `careers-industry-core/inc/events/store.php#cic_event_view`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Gathers everything an Event's own page shows: its title, state, date, place, description, photo, breadcrumb, sign-up, booking, other dates and Add to calendar link.

- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events.php#cic_ev_pages`
  - `careers-industry-core/inc/events/rules.php#cic_event_when`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/rules.php#cic_event_signup_open`
  - `careers-industry-core/inc/events/routes.php#cic_event_bases`
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
  - `careers-industry-core/inc/events/series.php#cic_event_series_members`
- Called by:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_front`
  - `careers-industry/inc/event-page.php#ci_render_event`
  - `careers-industry/inc/sections.php#ci_section_files`
  - `careers-industry/inc/setup.php#ci_meta_description`
- Reads:
  - post `ci_event`: the Event's title, status and password, and the other Published members of its Series (at most 12 listed)
  - post-meta `_thumbnail_id`: its photo, at size `large`
  - post-meta `_wp_attachment_image_alt`: the photo's alt text
  - table `wp_cic_rev_events`: through `cic_event_rev`, when booking is on
- Sends:
  - event `cic_event_default_img`: a WordPress filter, when the Event has no photo
- Assumes:
  - `$id` is an Event: a missing post gives empty title and the state worked out as for a Draft.
  - The caller decides whether the visitor may see the facts (`cic_event_password_shown`): for an Event with a password every fact is still returned, only `signup` is null and `ics` is `''`.

## `cic_event_password_shown`

- Id: `careers-industry-core/inc/events/store.php#cic_event_password_shown`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_password_shown` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Says whether an Event's page should show WordPress's password form instead of the Event: it has a password the visitor hasn't given.

- Called by:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_front`
  - `careers-industry/inc/event-page.php#ci_render_event`
  - `careers-industry/inc/setup.php#ci_meta_description`
- Reads:
  - cookie `wp-postpass_`: WordPress's password cookie, through `post_password_required`
- Assumes:
  - Staff previewing the Event (`is_preview()` and `edit_post` on it) never get the password form.

## `cic_event_key`

- Id: `careers-industry-core/inc/events/store.php#cic_event_key`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Makes an Event's sign-up key: a code of 32 letters and digits made from its ID, which never changes.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
  - call `careers-industry-core/inc/events/lifecycle.php`: the `before_delete_post` code, to delete the Event's sign-ups
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`
  - `careers-industry-core/inc/events/store.php#cic_event_people`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Assumes:
  - The key is `md5( 'ci_event:' . $id )` and never changes; `cic_event_apply` stores the same value as `cic_ev_key`.

## `cic_event_by_key`

- Id: `careers-industry-core/inc/events/store.php#cic_event_by_key`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_by_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Finds the Event that has a given sign-up key, in any status but the Trash.

- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
- Reads:
  - post `ci_event`: in status publish, future, draft, pending or private (not trash)
  - post-meta `cic_ev_key`
- Assumes:
  - The Event has its key stored as `cic_ev_key` (written by `cic_event_apply` and by a Series copy); one never saved through those is not found.

## `cic_event_facts`

- Id: `careers-industry-core/inc/events/store.php#cic_event_facts`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Reads every fact of an Event from its post meta, each as the right kind of value, with a default for any fact never saved.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
  - call `careers-industry-core/inc/events/calendar.php`: the `template_redirect` code for an Event's `?ics=1` download
  - call `careers-industry-core/inc/events/admin.php`: the `admin_post_cic_event_cancel` code, after a refused cancel
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_enabled`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`
  - `careers-industry-core/inc/events/series.php#cic_event_series_box`
  - `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_event`
- Reads:
  - post-meta `cic_ev_*`: every key in `CIC_EVENT_META`, with a default when the meta does not exist (sign-up on, audience `SP`, link label `More information`)
- Assumes:
  - `$id` is an Event; it does not check the post type.

## `cic_event_people`

- Id: `careers-industry-core/inc/events/store.php#cic_event_people`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Counts the people an Event has now: its live sign-ups, plus the people of its Review Event when it has one.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_live`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`
- Reads:
  - table `wp_cic_signups`: live sign-ups, through `cic_signup_live`
  - table `wp_cic_rev_events`: the Event's Review Event, through `cic_event_rev`
  - table `wp_cic_rev_reviewers`: Reviewers not declined or withdrawn, through `cic_event_rev_counts`
  - table `wp_cic_rev_sessions`: booked Review Sessions still to come, through `cic_event_rev_counts`
  - table `wp_cic_rev_waitlist`: the waitlist, through `cic_event_rev_counts`

## `cic_event_save_facts`

- Id: `careers-industry-core/inc/events/store.php#cic_event_save_facts`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_save_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Saves an Event's cleaned facts as its post meta.

- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Writes:
  - post-meta `cic_ev_start`
  - post-meta `cic_ev_end`
  - post-meta `cic_ev_allday`: 1, or deleted when off
  - post-meta `cic_ev_loc`
  - post-meta `cic_ev_desc`
  - post-meta `cic_ev_type`
  - post-meta `cic_ev_aud`
  - post-meta `cic_ev_link`
  - post-meta `cic_ev_link_label`
  - post-meta `cic_ev_signup`: 0 or 1
  - post-meta `cic_ev_cap`
  - post-meta `cic_ev_booking`: 1, or deleted when off
- Assumes:
  - `$clean` is `cic_event_clean`'s output (or the same with start and end 0 for a Draft with no date); it is not checked again.
  - It does not write the key, the Series, the old addresses or the cancellation meta.

## `cic_event_upkeep_slug`

- Id: `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_event_upkeep_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Keeps a Published Event's address in step with its title and start date, and remembers the address it had so old links still arrive.

- Runs when:
  - hook `transition_post_status`: when a `ci_event` becomes Published from any other status
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_slug`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/routes.php#cic_event_next_slugs`
- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`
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

- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
- Reads:
  - post `ci_event`: by state: upcoming (default), past, cancelled, draft (draft and pending) or all; `public` leaves out any with a password
  - post-meta `cic_ev_start`: the order (by start, then ID; past: latest first)
  - post-meta `cic_ev_end`: upcoming: end after now; past: end at or before now
  - post-meta `cic_ev_cancelled`: upcoming and past: must not exist; cancelled: must exist
  - post-meta `cic_ev_type`: with `type`
  - post-meta `cic_ev_series`: with `series`
- Assumes:
  - Every saved Event has `cic_ev_start` (0 for a Draft with no date): ordering on it as `meta_key` leaves out any Event without it.

## `cic_events_v2_stale_keys`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_stale_keys`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_stale_keys` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Picks the sign-up keys that belong to no Event on the site, so the one-time clean-up can remove them.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

## `cic_events_v2_keeps_rev`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_keeps_rev`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_keeps_rev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Says whether the one-time clean-up keeps a Review Event: yes for the Expo's and for one tied to an Event on the site.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Assumes:
  - Every Review Event made from an Event has as its uid that Event's key or `event-<ID>`; one keyed any other way would be deleted by the one-time clear.

## `cic_events_v2_clear`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v2_clear` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Once per site, removes what the Webtools calendar, which the site once read its Events from, left behind: sign-ups and Review Events that belong to no Event, and the old settings and saved copies.

- Runs when:
  - hook `plugins_loaded`: priority 6; does nothing once the option `cic_events_v` is 2 or more
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/store.php#cic_events_v2_stale_keys`
  - `careers-industry-core/inc/events/store.php#cic_events_v2_keeps_rev`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_tables`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_key`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Reads:
  - option `cic_events_v`
  - table `wp_posts`: the ID of every `ci_event`, in any status
  - table `wp_postmeta`: every `cic_ev_key` value
  - table `wp_cic_signups`: every distinct `event_key`
  - table `wp_cic_rev_events`: every row's `id` and `uid`
- Writes:
  - table `wp_cic_signups`: deletes sign-ups whose event key is no Event's and not the test event's
  - table `wp_cic_rev_answers`: deleted for the removed Review Events' sessions
  - table `wp_cic_rev_sessions`: deleted for the removed Review Events
  - table `wp_cic_rev_reviewers`: deleted for the removed Review Events
  - table `wp_cic_rev_waitlist`: deleted for the removed Review Events
  - table `wp_cic_rev_events`: deletes the Review Events that are neither the Expo's nor tied to an Event
  - option `cic_events`: deleted, with `cic_ev_over`, `cic_ev_photos`, `cic_ev_map`, `cic_ev_stale`, `cic_ev_log` and `cic_rev_rewrite`
  - table `wp_options`: deletes every `_transient_cic_ev_*` and `_transient_cic_evimg_*` row and their timeouts
  - transient `cic_ev_site`: deleted too, for a site with an object cache
  - option `cron`: every scheduled `cic_ev_refresh` event removed (`wp_clear_scheduled_hook`): the old calendar's refresh schedule
  - option `cic_events_v`: set to 2 (autoloaded) at the end, whatever the deletes returned
- Assumes:
  - The table names are the plugin's own (`cic_acct_tables`, `cic_rev_tables`), so they are put into the SQL unprepared; the lists of keys and ids are prepared, 200 at a time.

Known quirks:

- **question, open** (`events-v2-clear-ignores-failed-deletes`, found pilot (Events)): The one-time clear sets `cic_events_v` to 2 whatever its deletes returned, so a failed delete is never tried again, unlike `cic_events_v3_reslug`, which counts failures and runs again on the next load.

  The results of every `$wpdb->query` in `$gone`, and of the transient delete, are ignored, and `update_option( 'cic_events_v', 2, true )` runs at the end without a check. If one fails (a lock timeout, a missing table), what the Webtools calendar left behind stays for good, because the guard at the top then returns early. `cic_events_v3_reslug` does the opposite: it leaves the version alone when an update failed. Is leaving the leftovers acceptable here, or should the clear count failures the same way?

  Evidence: careers-industry-core/inc/events/store.php:427-429, 435-440, 442-457, 461; compare store.php:503-511.

## `cic_events_v3_slugs`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v3_slugs`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v3_slugs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Works out the new addresses of the Expo's Review Events, in the title-and-date form, for those whose address changes.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_slug`
- Called by:
  - `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
- Assumes:
  - `$rows` are in the order addresses should be handed out (the caller sorts by `start_ts`, then `id`); rows of an Event's Review Event (`event-<ID>`) keep their address but still count as taken.

## `cic_events_v3_reslug`

- Id: `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
- Page: `/codebase/careers-industry-core/inc/events/store/#fn-cic_events_v3_reslug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/store.mdx`)

Once per site, gives the Expo's Review Events their new addresses.

- Runs when:
  - hook `plugins_loaded`: priority 7; runs only while the option `cic_events_v` is 2
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_events_v3_slugs`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Reads:
  - option `cic_events_v`
  - table `wp_cic_rev_events`: id, uid, slug, title and start_ts of every row
- Writes:
  - table `wp_cic_rev_events`: `slug` of each row whose address changes
  - option `cic_events_v`: set to 3 (autoloaded) only when no update failed; otherwise it is tried again on the next load
