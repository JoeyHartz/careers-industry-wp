# careers-industry-core/inc/expo/expos.php

Where Expos and their Sponsorship Packages are stored and read, how one Expo's packages are copied to the next, and the public data every Expo page draws, kept in a cache until something it shows changes.

This file stores the Expo itself. It has three jobs:

Page: `/codebase/careers-industry-core/inc/expo/expos/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Documented: 17. With facts: 17.

## `cic_expo_row`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_row`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Turns an Expo row as the database hands it back into the form the code uses: numbers as numbers, and its settings decoded.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `dev/checks.php#cic_expo_all`
- Assumes:
  - PURE. `$r` is a row of `wp_cic_expo_expos` as `$wpdb` gives it (every column text); `id`, `start_ts` and `end_ts` become whole numbers and `settings` a decoded list, empty when the JSON is missing or bad.

## `cic_expo_memo_reset`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_memo_reset`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_memo_reset` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Forgets the Expos this request remembered, so the next read goes to the table.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
- Writes:
  - global `$GLOBALS['cic_expo_memo']`: emptied: the Expos `cic_expo_get` and `cic_expo_current` remembered
- Assumes:
  - `cic_expo_locked` calls it once it holds the Expo's lock, so what is decided under the lock is read from the table.

## `cic_expo_front_bust`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_front_bust` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Clears the cached public data and the remembered Expos, after something the Expo pages show has changed.

- Runs when:
  - hook `delete_transient_cic_ev_site`: the Events' cached data was cleared, as when the Expo's Review Event changes
  - hook `delete_transient_cic_site_data`: the organizations' cached site data was cleared
  - hook `save_post_ci_org`: an organization was saved
  - hook `set_user_role`: an account changed kind
  - hook `deleted_user`
  - hook `added_user_meta`: through an anonymous function, only when the key is `cic_org`
  - hook `updated_user_meta`: through an anonymous function, only when the key is `cic_org`
  - hook `deleted_user_meta`: through an anonymous function, only when the key is `cic_org`
  - call `tests/e2e/mu-plugins/ci-e2e.php`: its `query` filter, after a helper route writes to an Expo table or `cic_rev_events`
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_memo_reset`
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`
- Writes:
  - transient `cic_expo_front`: deleted
  - global `$GLOBALS['cic_expo_memo']`: emptied, through `cic_expo_memo_reset`
- Assumes:
  - Every function that writes what the public data shows calls it; `dev/checks.php` lists them. The hooks pass arguments it ignores.

## `cic_expo_get`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_get`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Reads one Expo by its ID, and remembers it for the rest of the request.

- Runs when:
  - admin `admin_post_cic_expo_csv`: from the CSV download's anonymous function in admin.php
  - admin `admin_post_cic_expo_attend_csv`: from the anonymous function in admin.php
  - admin `admin_post_cic_expo_survey_csv`: from the anonymous function in survey.php
  - admin `admin_post_cic_expo_runofshow`: from the anonymous function in schedule.php
  - admin `admin_post_cic_expo_schedule_csv`: from the anonymous function in schedule.php
  - admin `admin_post_cic_expo_report_csv`: from the anonymous function in day.php
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`
  - `careers-industry-core/inc/expo/day.php#cic_expo_arrived`
  - `careers-industry-core/inc/expo/day.php#cic_expo_cancel`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_place_mail`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_busy_alert`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_item_no_presenter_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_panel_empty_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_front`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_send`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_mail`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow_entry`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_kept_alert`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_csv`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_events`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Reads:
  - global `$GLOBALS['cic_expo_memo']['get']`: what this request already read, `null` included
  - table `wp_cic_expo_expos`: the one row by `id`, when not remembered
- Writes:
  - global `$GLOBALS['cic_expo_memo']['get']`: the answer, under its ID
- Assumes:
  - What it remembers is forgotten by `cic_expo_memo_reset`: after every write through `cic_expo_front_bust`, and when the Expo's lock is taken.

## `cic_expo_all`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_all`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_all` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Reads every Expo, soonest first.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_previous`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expos`
  - `careers-industry-core/inc/relationships/people.php#cic_people_events`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_expos`
- Reads:
  - table `wp_cic_expo_expos`: every row, by `start_ts` then `id`
- Assumes:
  - Not remembered: each call reads the table.

## `cic_expo_current`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_current`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_current` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

The Expo the pages show now, remembered for the rest of the request.

- Runs when:
  - rest `GET /ci/v1/expo/me`: from the route callback
  - rest `GET /ci/v1/expo/attendees`: from the route callback
  - rest `POST /ci/v1/expo/registration`: from the route callback
  - rest `POST /ci/v1/expo/attend`: from the route callback
  - rest `DELETE /ci/v1/expo/attend`: from the route callback
  - rest `POST /ci/v1/expo/registration/logo`: from the route callback
  - rest `GET /ci/v1/expo/pitches`: from the route callback
  - rest `POST /ci/v1/expo/choose`: from the route callback, for both POST and DELETE
  - rest `GET /ci/v1/expo/survey/ratings`: from the route callback
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pick_current`
- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_expo_open`
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/events.php#cic_events_for_lists`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_dash`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`
- Reads:
  - global `$GLOBALS['cic_expo_memo']['current']`: the Expo this request already picked, `null` included
  - table `wp_cic_expo_expos`: every row, through `cic_expo_all`, when not remembered
- Writes:
  - global `$GLOBALS['cic_expo_memo']['current']`
- Assumes:
  - The time now is `time()`, read once when the Expo is picked.

## `cic_expo_close_ts`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_close_ts`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_close_ts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

When Table Registration closes for an Expo: the time staff set, or the default.

- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_reg_close_default`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_expo_open`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
- Assumes:
  - `settings.reg_close` is a timestamp staff set; 0 or missing means the default, 23:59 Chicago 21 days before the Expo starts. A new Expo stores the default when `cic_expo_save` makes it.

## `cic_expo_save`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_save`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Creates an Expo or changes one: it checks the date, times and status, fills in what was left out, and writes the row.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_reg_close_default`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`
  - `careers-industry-core/inc/expo/day.php#cic_expo_cancel`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`
- Reads:
  - table `wp_cic_expo_expos`: the Expo as it is, through `cic_expo_get`
  - request `$in`: title, start_ts, end_ts, venue, address, intro, status and settings, from the caller
  - table `wp_cic_rev_reviewers, wp_cic_rev_sessions`: whether its Review Event is in use, through `cic_expo_review_in_use`, when a Published Expo is set back to `draft`
- Writes:
  - table `wp_cic_expo_expos`: the row updated, or a new row inserted with `created`
  - transient `cic_expo_front`: deleted after a write, through `cic_expo_front_bust`
  - global `$GLOBALS['cic_expo_memo']`: emptied after a write, through `cic_expo_front_bust`
- Sends:
  - response `WP_Error cic_expo_none 404, cic_expo_invalid 400 with fields, or cic_expo_db 500`: or the Expo's ID
- Assumes:
  - It takes no lock. Callers that change an existing Expo hold the Expo's lock and read it there, so settings merged here are fresh; a new Expo has no lock to take.
  - Settings are merged over the stored ones; `settings.seq` is never taken from `$in`, and goes up by one when the start or end changes.
  - A Published Expo can't go back to `draft` while its Review Event is in use (`cic_expo_review_in_use`, when that function is loaded).

## `cic_expo_pkg_row`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_pkg_row`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_pkg_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Turns a Sponsorship Package row as the database hands it back into numbers where they belong.

- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
- Assumes:
  - PURE. `id`, `expo_id`, `price`, `tables`, `qty`, `sort` and `active` become whole numbers; each must be in the row.

## `cic_expo_packages`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_packages` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Reads one Expo's Sponsorship Packages in their order, keyed by ID, optionally only the active ones.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_pkg_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Reads:
  - table `wp_cic_expo_packages`: the Expo's packages, active only when asked, by `sort` then `id`

## `cic_expo_package_get`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_package_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Reads one Sponsorship Package by its ID.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_pkg_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package_delete`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_cic_expo_packages`: one row by `id`

## `cic_expo_package_save`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_package_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Creates a Sponsorship Package or changes one: its name, price, benefits, tables, how many there are, its order and whether it is active.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`
- Reads:
  - table `wp_cic_expo_packages`: the package as it is
  - table `wp_cic_expo_expos`: that the Expo exists, through `cic_expo_get`
  - request `$in`: name, price, benefits, tables, qty, sort and active, from the caller; missing ones keep the stored values
- Writes:
  - table `wp_cic_expo_packages`: the row updated, or a new row inserted
  - transient `cic_expo_front`: deleted after a write, through `cic_expo_front_bust`
  - global `$GLOBALS['cic_expo_memo']`: emptied after a write, through `cic_expo_front_bust`
- Sends:
  - response `WP_Error cic_expo_none 404, cic_expo_invalid 400 with fields, or cic_expo_db 500`: or the package's ID
- Assumes:
  - It takes no lock. A package is active unless `active` was sent and empty; `qty` 0 means no limit.
  - Whole numbers must be whole: `"2.5"` is an error, not 2.

## `cic_expo_package_delete`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_package_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Deletes a Sponsorship Package, but only when no Table Registration of its Expo uses it.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package_delete`
- Reads:
  - table `wp_cic_expo_packages`: the package
  - table `wp_cic_expo_regs`: how many of its Expo's registrations use it, in any status
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_packages`: the row deleted, under the Expo's lock
  - transient `cic_expo_front`: deleted after a delete
- Sends:
  - response `true, false, or WP_Error cic_expo_busy`: `false` when not found, in use, or nothing was deleted
- Assumes:
  - `false` covers not found, in use, and a delete that removed nothing; `cic_expo_busy` comes back as a WP_Error.
  - Its comment says a package in use "is deactivated instead"; the function deactivates nothing. `cic_expo_do_package_delete` tells staff to untick Active.

Known quirks:

- **comment-mismatch, open** (`expo-package-delete-docblock-says-deactivates`, found batch 2 (Expo)): The docblock says a package in use 'is deactivated instead', but the function only returns false and deactivates nothing.

  Evidence: careers-industry-core/inc/expo/expos.php:272 comment; expos.php:287-289 returns false when any registration uses it; admin.php:491 cic_expo_do_package_delete tells staff 'Untick Active to stop offering it.'

## `cic_expo_copy_packages`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_copy_packages` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Copies every Sponsorship Package of one Expo to another, and says how many were copied.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
- Reads:
  - table `wp_cic_expo_packages`: every package of `$from`, inactive ones too
  - table `wp_cic_expo_expos`: that the new Expo exists, through `cic_expo_package_save`
- Writes:
  - table `wp_cic_expo_packages`: a new row for each, through `cic_expo_package_save`
  - transient `cic_expo_front`: deleted after each save, through `cic_expo_package_save`
- Assumes:
  - A package that fails to save is skipped; the count says how many were copied.

## `cic_expo_taken`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_taken`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_taken` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Counts, for each Sponsorship Package of an Expo, the Table Registrations that hold one of its places.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_counts_toward_limit`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Reads:
  - table `wp_cic_expo_regs`: a count for each package and status of the Expo
- Assumes:
  - Callers that give a place (`registrations.php`) call it under the Expo's lock.

## `cic_expo_front`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_front`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

The public data for the Expo pages, from the cache when it is there, otherwise built and saved for next time.

- Runs when:
  - rest `GET /ci/v1/expo`: from the route callback; `null` answers 404 cic_expo_none
  - call `careers-industry/inc/sections.php`: an anonymous function that gives the block editor the real Expo
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pick_current`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_front_ttl`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - transient `cic_expo_front`: `['front' => …]`, so a stored `null` is a hit
  - table `wp_cic_expo_expos`: every row, through `cic_expo_all`, when the cache is empty
  - other `what `cic_expo_front_build` reads`: packages, registrations, the Review Event, organizations and the Program, when the cache is empty
- Writes:
  - transient `cic_expo_front`: for `cic_expo_front_ttl` seconds: at most 10 minutes, never past an Expo's end
- Assumes:
  - Only for showing: what decides a registration or a Workshop Place reads the tables under the Expo's lock.
  - The time now is `time()`.

## `cic_expo_front_build`

- Id: `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
- Page: `/codebase/careers-industry-core/inc/expo/expos/#fn-cic_expo_front_build` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/expos.mdx`)

Builds the public data of one Expo from the tables: its details, deadlines, Review Event, active packages with places left, Exhibitors and Program.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_taken`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pkg_left`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_close_ts`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_front`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front`
- Reads:
  - table `wp_cic_expo_packages`: the active packages
  - table `wp_cic_expo_regs`: places taken, through `cic_expo_taken`
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review_front`
  - post `ci_org`: the Exhibitors' names and logos, through `cic_expo_exhibitors` (not for an Expo that is over)
  - table `wp_cic_expo_items, wp_cic_expo_people, wp_cic_expo_reps, wp_cic_expo_choices`: the published Program and its shown people, through `cic_expo_program_front`
- Assumes:
  - No table labels, Representatives, Expo Attendees, times, Spaces or emails: of people, only the Program's shown presenters and Panelists by name and organization, and the Exhibitors.
  - An Expo not Published, or past its end, lists no Exhibitors.
