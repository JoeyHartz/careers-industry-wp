# careers-industry-core/inc/events.php

The site's lists of Events. Builds the list of upcoming Published Events the theme shows, keeps a saved copy of it, throws the copy away when an Event changes, and serves it at /wp-json/ci/v1/events.

The home page, Fairs & Events and each Event Type's page list the Events still to come. This file builds that list: every upcoming Published Event that isn't Cancelled, shaped the way the theme reads it.

Page: `/codebase/careers-industry-core/inc/events/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Documented: 6. With facts: 6.

## `cic_ev_tz`

- Id: `careers-industry-core/inc/events.php#cic_ev_tz`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_ev_tz` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Hands back the time zone every Event is entered and shown in: Chicago.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
  - call `careers-industry-core/inc/events/calendar.php`: the `template_redirect` code that sends one Event's `?ics=1` download
  - call `careers-industry-core/inc/reviews/admin.php`: the `admin_post_cic_rev_csv` download's file name
  - call `careers-industry-core/inc/accounts/signups.php`: its `cic_events_for_site` filter, which adds the test event's row
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_open_copy`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_queue_reminders`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_when`
  - `careers-industry-core/inc/accounts/signups.php#cic_test_event_ts`
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/events.php#cic_events_for_lists`
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_entries`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`
  - `careers-industry-core/inc/events/series.php#cic_event_series_box`
  - `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
  - `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_entry_row_html`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_hours`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_ok`
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_close_ts`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_ics_response`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_vars`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_vars`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
  - `careers-industry-core/inc/expo/program.php#cic_expo_entry_when`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can_message`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_day_bounds`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_same_date`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_csv`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_status`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_events`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expos`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_review`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_events`
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_entries`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_events`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_expos`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_clock`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_print`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_front`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_time`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_schedule_html`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_mail`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_label`
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`
- Writes:
  - global `static $tz`: the one `DateTimeZone` object, made on the first call
- Assumes:
  - Events are entered and shown in `America/Chicago`, whatever the WordPress site's own time zone is.

## `cic_ev_pages`

- Id: `careers-industry-core/inc/events.php#cic_ev_pages`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_ev_pages` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Lists the Event Types: the key the code uses for each, and the name visitors and staff see.

- Called by:
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/events/routes.php#cic_event_bases`
  - `careers-industry-core/inc/events/store.php#cic_event_view`
- Assumes:
  - The five keys (`workshops`, `speakers`, `exhibitions`, `reviews`, `field-trips`) are the same list `cic_event_clean` accepts as an Event Type, and the keys of the theme's `ci_pages` option for those pages; the list is written out separately in each place.

## `cic_events_for_site`

- Id: `careers-industry-core/inc/events.php#cic_events_for_site`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_events_for_site` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Hands out the list of upcoming Events, one entry per Event, from the saved copy when there is one.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes for the cached list
  - call `careers-industry/inc/sections.php`: the `enqueue_block_editor_assets` code, only when `cic_events_for_lists` does not exist
- Calls:
  - `careers-industry-core/inc/events.php#cic_events_for_site_build`
  - `careers-industry-core/inc/events/rules.php#cic_event_rows_live`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_event`
  - `careers-industry-core/inc/events.php#cic_events_for_lists`
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - transient `cic_ev_site`: the cached list; not read when `$staff` is true
- Writes:
  - transient `cic_ev_site`: for 10 minutes, when it was missing or not an array; never when `$staff` is true
- Sends:
  - event `cic_events_for_site`: a WordPress filter, applied to every call after rows whose `end` has passed are dropped; `accounts/signups.php` adds the test event's row through it
- Assumes:
  - `cic_ev_site_bust` deletes `cic_ev_site` whenever an Event or a base page changes; otherwise the cached rows can be up to 10 minutes old (only rows that have ended are dropped at read time).

## `cic_events_for_site_build`

- Id: `careers-industry-core/inc/events.php#cic_events_for_site_build`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_events_for_site_build` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Builds the list of upcoming Events from the database: each Published Event that hasn't ended and isn't Cancelled, soonest first, shaped for the theme.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/events/store.php#cic_events_query`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/store.php#cic_event_key`
  - `careers-industry-core/inc/events/rules.php#cic_event_row`
  - `careers-industry-core/inc/events/routes.php#cic_event_url`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
- Called by:
  - `careers-industry-core/inc/events.php#cic_events_for_site`
- Reads:
  - post `ci_event`: Published Events not yet over and not Cancelled (`cic_events_query` state `upcoming`); with `$public` true (the default), none with a password
  - post-meta `_thumbnail_id`: every Event's photo, primed in one query by `update_post_thumbnail_cache`, read at size `large`
  - table `wp_cic_rev_events`: through `cic_event_rev`, for an Event with booking on
- Sends:
  - event `cic_event_default_img`: a WordPress filter, for an Event with no photo, given its Event Type
- Assumes:
  - An Event with booking on whose Review Event is live and not Cancelled is listed with `rev` (its own address) and `format` added.

Known quirks:

- **question, open** (`event-rows-default-img-unused`, found batch 7 (theme styles, data, templates and patterns)): Every listed Event with no photo gets a default picture address in its row's `img`, but none of the lists the theme draws shows a picture.

  The rows also go out through `GET /ci/v1/events` (events.php:141-150, `cic_events_for_lists()`), so something outside the theme may read them. If nothing does, the filter call and the field could go. If the lists should show pictures, the theme doesn't draw them yet.

  Evidence: careers-industry-core/inc/events.php:73 runs apply_filters('cic_event_default_img', '', $facts['type']) for each listed Event; careers-industry-core/inc/events/rules.php:270 copies it into the row as 'img'. A grep of careers-industry/assets/js (site.js, sections/*.js, account.js) finds no read of a row's img. The only picture drawn is on an Event's own page (careers-industry/inc/event-page.php:41), fed by cic_event_view (events/store.php:112), not by these rows.

## `cic_events_for_lists`

- Id: `careers-industry-core/inc/events.php#cic_events_for_lists`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_events_for_lists` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Makes the list the site's pages show: the upcoming Events with the Expo added and each Series shown once.

- Runs when:
  - rest `GET /ci/v1/events`: public; the answer carries `Cache-Control: private, no-store` when signed in, else `public, max-age=300`
  - call `careers-industry/inc/sections.php`: the `enqueue_block_editor_assets` code, for the block editor's copy of the lists
- Calls:
  - `careers-industry-core/inc/events.php#cic_events_for_site`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/events/rules.php#cic_event_rows_with_expo`
  - `careers-industry-core/inc/events/rules.php#cic_event_rows_folded`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Assumes:
  - The Expo functions may be missing: it checks `function_exists` for `cic_expo_current` and `cic_expo_page_url` and then lists no Expo.

## `cic_ev_site_bust`

- Id: `careers-industry-core/inc/events.php#cic_ev_site_bust`
- Page: `/codebase/careers-industry-core/inc/events/#fn-cic_ev_site_bust` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events.mdx`)

Throws away three saved copies after an Event changes: the list of Events, the Site calendar, and the slugs recently not found.

- Runs when:
  - hook `save_post_ci_event`: priority 99, after the Details box has saved the facts
  - hook `deleted_post`: only for a `ci_event` post
  - hook `trashed_post`: only for a `ci_event` post
  - hook `untrashed_post`: only for a `ci_event` post
  - hook `added_post_meta`: only `_thumbnail_id` of a `ci_event` post (its photo)
  - hook `updated_post_meta`: only `_thumbnail_id` of a `ci_event` post
  - hook `deleted_post_meta`: only `_thumbnail_id` of a `ci_event` post
  - hook `init`: priority 21 (`routes.php`), when the signature of the base pages in the option `cic_event_rewrite` changes
  - call `careers-industry-core/inc/events/lifecycle.php`: the `before_delete_post` code, after an Event's sign-ups and Review Event are deleted
  - test `dev/checks.php`: lifted and run by the checks
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Called by:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_move`
  - `careers-industry-core/inc/events/admin.php#cic_event_apply`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/events/series.php#cic_event_duplicate`
  - `careers-industry-core/inc/events/series.php#cic_event_series_unlink`
  - `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
  - `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`
- Writes:
  - transient `cic_ev_site`: deleted: the cached lists
  - transient `cic_ev_cal`: deleted: the cached Site calendar
  - transient `cic_ev_old_miss`: deleted: the old addresses remembered as unknown
