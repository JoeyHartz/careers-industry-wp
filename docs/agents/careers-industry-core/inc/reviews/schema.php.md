# careers-industry-core/inc/reviews/schema.php

The five tables of Portfolio reviews. Their names, the columns of each, and how the plugin makes them and brings them up to date.

Events keep their facts in WordPress's own posts. Portfolio reviews don't. A Review Event, its Reviewers, their Review Sessions, the waitlist and the Session Survey answers each live in a table of their own, which the plugin adds to the site's database.

Page: `/codebase/careers-industry-core/inc/reviews/schema/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/schema.mdx`)

Documented: 2. With facts: 2.

## `cic_rev_tables`

- Id: `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Page: `/codebase/careers-industry-core/inc/reviews/schema/#fn-cic_rev_tables` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/schema.mdx`)

Gives the full names of the five Portfolio reviews tables, each under a short label like `reviewers`.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_account_reviews`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/events/store.php#cic_events_v2_clear`
  - `careers-industry-core/inc/events/store.php#cic_events_v3_reslug`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_is_reviewer`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_reviews`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_cancel_for`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_in_use`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_move`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/privacy.php#cic_priv_rev_sessions`
  - `careers-industry-core/inc/relationships/people.php#cic_people_events`
  - `careers-industry-core/inc/relationships/people.php#cic_people_reviewers`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_checkin`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewer_upcoming`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_upcoming_rows`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind_run`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_agree_terms`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_approved`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_booked_at`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_next_room`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_other_dates`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_series_targets`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_slots`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_status`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signup`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_signups_of`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_slot_opened`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_slots`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_has`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_leave`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
  - `tests/e2e/mu-plugins/ci-e2e.php#ci_e2e_seed_rev_events`
- Reads:
  - global `$wpdb`: its table prefix
- Assumes:
  - Each name is `$wpdb->prefix` plus `cic_rev_events`, `cic_rev_reviewers`, `cic_rev_sessions`, `cic_rev_waitlist` or `cic_rev_answers`, keyed `events`, `reviewers`, `sessions`, `waitlist`, `answers`; it does not check that the tables exist.

## `cic_rev_install_tables`

- Id: `careers-industry-core/inc/reviews/schema.php#cic_rev_install_tables`
- Page: `/codebase/careers-industry-core/inc/reviews/schema/#fn-cic_rev_install_tables` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/schema.mdx`)

Makes the five tables, or brings them up to the shape this file describes, then records the version it made.

- Runs when:
  - hook `plugins_loaded`: priority 5, through a closure in this file, only while the option `cic_rev_db` is below `CIC_REV_DB` (7)
- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Writes:
  - table `wp_cic_rev_events`: created or brought up to date by `dbDelta`
  - table `wp_cic_rev_reviewers`: created or brought up to date by `dbDelta`
  - table `wp_cic_rev_sessions`: created or brought up to date by `dbDelta`
  - table `wp_cic_rev_waitlist`: created or brought up to date by `dbDelta`
  - table `wp_cic_rev_answers`: created or brought up to date by `dbDelta`
  - option `cic_rev_db`: set to `CIC_REV_DB`, autoloaded
- Assumes:
  - `dbDelta` adds and widens columns and keys but never drops one, so a column taken out of a `CREATE TABLE` here stays in the database.
  - It records the new version whether or not every `dbDelta` worked.
