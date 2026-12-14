# careers-industry-core/inc/expo/schema.php

The fourteen tables of the Illinois Design Expo. Their names, the columns of each, and how the plugin makes them and brings them up to date.

An Expo is not an Event, and it doesn't keep its facts in WordPress's own posts. Everything about it lives in tables of its own, which the plugin adds to the site's database: the Expos, their Sponsorship Packages, Table Registrations and Representatives, the Expo Attendees, the Spaces and Schedule Entries, the Program Items and their people, the Program Pitches, what each person chose for My Expo, the Expo Survey and its answers, and the Return Invitations.

Page: `/codebase/careers-industry-core/inc/expo/schema/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schema.mdx`)

Documented: 2. With facts: 2.

## `cic_expo_tables`

- Id: `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Page: `/codebase/careers-industry-core/inc/expo/schema/#fn-cic_expo_tables` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schema.mdx`)

Gives the full names of the fourteen Expo tables, each under a short label like `reps` or `items`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_counts`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_ids`
  - `careers-industry-core/inc/expo/day.php#cic_expo_arrived`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/day.php#cic_expo_rep_row`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_taken`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choices_of`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_interest`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_invitations`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_from_choices`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_held`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_taken`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_promote_locked`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_stale`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_waitlist`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_full`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_item_discard`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitches`
  - `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_remind`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_change_refused`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_recipients`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items`
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_of`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_by_token`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_org_invited`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_sent_counts`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_of_kind`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_put`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_people`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_item_ratings`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_get`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/relationships/people.php#cic_people_exhibitors`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_events`
- Reads:
  - global `$wpdb`: its table prefix
- Assumes:
  - Each name is `$wpdb->prefix` plus `cic_expo_` and the key: `expos`, `packages`, `regs`, `reps`, `attendees`, `spaces`, `entries`, `items`, `people`, `pitches`, `choices`, `surveys`, `answers`, `returns`; it does not check that the tables exist.

## `cic_expo_install_tables`

- Id: `careers-industry-core/inc/expo/schema.php#cic_expo_install_tables`
- Page: `/codebase/careers-industry-core/inc/expo/schema/#fn-cic_expo_install_tables` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/schema.mdx`)

Makes the fourteen tables, or brings them up to the shape this file describes, then records the version it made.

- Runs when:
  - hook `plugins_loaded`: priority 5, through a closure in this file, only while the option `cic_expo_db` is below `CIC_EXPO_DB` (6)
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$wpdb`: its charset and collation
  - file `wp-admin/includes/upgrade.php`: loaded for `dbDelta`
- Writes:
  - table `wp_cic_expo_expos`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_packages`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_regs`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_reps`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_attendees`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_spaces`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_entries`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_items`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_people`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_pitches`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_choices`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_surveys`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_answers`: created or brought up to date by `dbDelta`
  - table `wp_cic_expo_returns`: created or brought up to date by `dbDelta`
  - option `cic_expo_db`: set to `CIC_EXPO_DB`, autoloaded
- Assumes:
  - `dbDelta` adds and widens columns and keys but never drops one, so a column taken out of a `CREATE TABLE` here stays in the database.
  - It records the new version whether or not every `dbDelta` worked.
  - Plugin activation does not call it: the tables appear on the first request after the plugin loads.
