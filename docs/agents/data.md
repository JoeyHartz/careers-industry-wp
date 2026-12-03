# Data

The tables, options, meta, transients, files, request fields and other data the documented functions read and write, from the facts. By kind, then name. Only functions with facts are here (see README.md).

## cookie

### `wp-postpass_`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_password_shown`

## global

### `$GLOBALS['cic_event_bases']`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_bases`
- Written by: `careers-industry-core/inc/events/routes.php#cic_event_bases`

### `$GLOBALS['cic_event_restore_form']`

- Written by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`

### `$GLOBALS['cic_event_series_forms']`

- Written by: `careers-industry-core/inc/events/series.php#cic_event_series_box`

### `$held`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`

### `$ok`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`

### `$wpdb`

- Read by: `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`

### `CI.calendar`

- Read by: `careers-industry/assets/js/sections/events.js#evSubscribe`

### `CI.revs`

- Read by: `careers-industry/assets/js/sections/event-pages.js#revRows`

### `CI_THEME_URI`

- Read by: `careers-industry/inc/event-page.php#ci_event_default_img`

### `ME`

- Read by: `careers-industry/assets/js/sections/event-pages.js#revRows`

### `static $on_event`

- Read by: `careers-industry-core/inc/reviews/events.php#cic_rev_front`

### `static $tz`

- Written by: `careers-industry-core/inc/events.php#cic_ev_tz`

## option

### `admin_email`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `blogname`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_name`

### `ci_pages`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_bases`, `careers-industry-core/inc/reviews/events.php#cic_rev_page`

### `cic_acct`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`

### `cic_adv`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `cic_events`

- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `cic_events_v`

- Read by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`

### `cic_notify`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`

### `cic_rev_areas`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
- Written by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`

### `cic_rev_db`

- Written by: `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `cic_rev_survey`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`, `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`, `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`, `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`

### `cron`

- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `home`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_host`

### `permalink_structure`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_url`, `careers-industry-core/inc/events/routes.php#cic_event_url`

## other

### `CIC_STUDENT_TERMS_VERSION`

- Read by: `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`

### `current user`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`

### `rev_book_<event id>`

- Written by: `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`

### `rev_daily`

- Written by: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind`

### `rev_survey_<sid><who>`

- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `the current Expo`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`

### `the student's user`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`

### `user by email`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`

### `user's user_email`

- Read by: `careers-industry-core/inc/reviews/notify.php#cic_rev_reviewer_email`

### `users`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`

## post

### `ci_event`

- Read by: `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`, `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/booking.php#cic_event_rev_live`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`, `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_slug`, `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/series.php#cic_event_series_members`, `careers-industry-core/inc/events/store.php#cic_event_by_key`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/events/store.php#cic_events_query`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`, `careers-industry-core/inc/reviews/events.php#cic_rev_front`, `careers-industry-core/inc/reviews/events.php#cic_rev_url`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry/inc/event-page.php#ci_render_event`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `page`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_bases`, `careers-industry-core/inc/reviews/events.php#cic_rev_page`

## post-meta

### `_cic_ev_first`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_apply`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`

### `_cic_ev_refused`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_record`

### `_cic_ev_refused_in`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `_cic_ev_rev_settings`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `_cic_ev_touched`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_input`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`

### `_thumbnail_id`

- Read by: `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/store.php#cic_event_view`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `_wp_attachment_image_alt`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_view`

### `cic_ev_*`

- Read by: `careers-industry-core/inc/events/store.php#cic_event_facts`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates_event`

### `cic_ev_allday`

- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_aud`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_booking`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_cancel_mailed`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`

### `cic_ev_cancelled`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_live`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`

### `cic_ev_cap`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_desc`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_end`

- Read by: `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_key`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/store.php#cic_event_by_key`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/series.php#cic_event_duplicate`

### `cic_ev_link`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_link_label`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_loc`

- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_old_slugs`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`

### `cic_ev_series`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_box`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/series.php#cic_event_duplicate`, `careers-industry-core/inc/events/series.php#cic_event_series_unlink`

### `cic_ev_signup`

- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_start`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_members`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`, `careers-industry-core/inc/events/store.php#cic_event_save_facts`

### `cic_ev_type`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_url`, `careers-industry-core/inc/events/store.php#cic_events_query`
- Written by: `careers-industry-core/inc/events/store.php#cic_event_save_facts`

## request

### `_wpnonce`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `answers`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `cancel`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `ci_event`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`

### `ci_rev`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`, `careers-industry-core/inc/reviews/events.php#cic_rev_requested`

### `cic_new`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_details_box`

### `cic_rev_do`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `delete`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`, `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `ev`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_get_ev`

### `ev, id, what, to, undo, slot, email, q, areas`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `format, len, gap, per_student, book_days, close_hours, approve_all, zoom`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`

### `mode, room, tbl, public`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`

### `paged`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `post_date`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `post_date_gmt`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `post_status`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`

### `preview`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_route_vars`

### `rid`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`

### `series`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `sid`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`

### `t`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`

### `token`

- Read by: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_token`

### `type`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `view`

- Read by: `careers-industry-core/inc/events/admin.php#cic_events_admin_page`

### `w`

- Read by: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`

## table

### `wp_cic_log`

- Written by: `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`

### `wp_cic_mailq`

- Written by: `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`

### `wp_cic_rev_answers`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`, `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`

### `wp_cic_rev_events`

- Read by: `careers-industry-core/inc/events.php#cic_events_for_site_build`, `careers-industry-core/inc/events/booking.php#cic_event_rev`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_expo`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/events/store.php#cic_event_view`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/events.php#cic_rev_event`, `careers-industry-core/inc/reviews/events.php#cic_rev_for_site`, `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`, `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`, `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`, `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`, `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `wp_cic_rev_reviewers`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`, `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_offered`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`, `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_copy_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`

### `wp_cic_rev_sessions`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`, `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`, `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewer_upcoming`, `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`, `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`, `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`, `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`, `careers-industry-core/inc/reviews/notify.php#cic_rev_mail_ctx`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/rest.php#cic_rev_public`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/reviews/admin.php#cic_rev_checkin`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_move`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`, `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`, `careers-industry-core/inc/reviews/notify.php#cic_rev_zoom_set`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_withdraw`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_cancel`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_move`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`, `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`

### `wp_cic_rev_waitlist`

- Read by: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`, `careers-industry-core/inc/reviews/reviewers.php#cic_rev_viewer_data`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_has`
- Written by: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`, `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`, `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_leave`

### `wp_cic_signups`

- Read by: `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`, `careers-industry-core/inc/events/store.php#cic_event_people`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Written by: `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`, `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `wp_options`

- Written by: `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `wp_postmeta`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_taken`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`

### `wp_posts`

- Read by: `careers-industry-core/inc/events/series.php#cic_event_series_taken`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_apply`, `careers-industry-core/inc/events/store.php#cic_event_upkeep_slug`

## transient

### `cic_ev_cal`

- Read by: `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`
- Written by: `careers-industry-core/inc/events.php#cic_ev_site_bust`, `careers-industry-core/inc/events/calendar.php#cic_event_cal_events`

### `cic_ev_flash_<user ID>`

- Read by: `careers-industry-core/inc/events/admin.php#cic_event_flash_show`
- Written by: `careers-industry-core/inc/events/admin.php#cic_event_flash`, `careers-industry-core/inc/events/admin.php#cic_event_flash_show`

### `cic_ev_old_miss`

- Read by: `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`
- Written by: `careers-industry-core/inc/events.php#cic_ev_site_bust`, `careers-industry-core/inc/events/routes.php#cic_event_id_by_old_slug`

### `cic_ev_site`

- Read by: `careers-industry-core/inc/events.php#cic_events_for_site`
- Written by: `careers-industry-core/inc/events.php#cic_ev_site_bust`, `careers-industry-core/inc/events.php#cic_events_for_site`, `careers-industry-core/inc/events/store.php#cic_events_v2_clear`, `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`, `careers-industry-core/inc/reviews/change.php#cic_rev_change`, `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`

### `cic_flash_<user ID>`

- Written by: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`

### `cic_rev_survey_draft_<user ID>`

- Read by: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
- Written by: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`

### `cic_rev_survey_draft_<user id>`

- Written by: `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`

## user-meta

### `cic_files`

- Read by: `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`

### `cic_student_terms`

- Read by: `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`, `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`
