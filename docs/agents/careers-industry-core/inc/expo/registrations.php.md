# careers-industry-core/inc/expo/registrations.php

Table Registrations and their Representatives. The Expo's lock, who may register, registering, changing and moving a registration, payment and tables, and the Exhibitors.

A Partner Organization takes part in the Expo by making a Table Registration: it chooses a Sponsorship Package and names the Representatives who will staff its table. Any Member of the organization may make it and change it. Staff then confirm or decline it, mark it invoiced or paid, and give it a table.

Page: `/codebase/careers-industry-core/inc/expo/registrations/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Documented: 25. With facts: 25.

## `cic_expo_locked`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Runs a piece of code while holding the Expo's lock, so no other change to the same Expo can run at the same time. If the lock stays taken for 10 seconds, it gives up and says the Expo is busy.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_memo_reset`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_cancel`
  - `careers-industry-core/inc/expo/day.php#cic_expo_arrived`
  - `careers-industry-core/inc/expo/day.php#cic_expo_cancel`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_choose`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_release_try`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_unchoose`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
  - `careers-industry-core/inc/expo/program.php#cic_expo_erase_person`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Writes:
  - other `expo_<id>`: a MySQL `GET_LOCK`, waited for up to 10 seconds, released in `finally` (or the `cic_lock_<md5>` option where `GET_LOCK` is missing)
  - global `$GLOBALS['cic_expo_memo']`: emptied once the lock is held, through `cic_expo_memo_reset`
- Sends:
  - response `what `$fn` returns, or a WP_Error`: 503 `cic_expo_busy` when the lock wasn't free in 10 seconds
- Assumes:
  - `$fn` must not take the same Expo's lock again, and should send no email: the callers email after it returns.
  - Variables `$fn` captured before the lock (an Expo row, say) are not read again: only what `$fn` reads itself is fresh.

## `cic_expo_kind`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Says what kind of account the Expo's rules should see: `student`, `faculty`, `employer`, `community`, `alumni`, `admin`, `pending` or `''`. An account waiting for approval counts as the kind it had or asked for.

- Runs when:
  - rest `GET /ci/v1/expo/me`: for whether the person may sign up to attend
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_alum_employer`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
- Reads:
  - other `users`: the account's roles, through `cic_user_kind`
  - user-meta `cic_prev_role, cic_req_role`: only for an account with the Pending role
- Assumes:
  - A Pending account counts as the role it had (`cic_prev_role`, without its `ci_`), else the one it asked for (`cic_req_role`); anything else stays `pending`.
  - An Administrator is `admin`, which no Expo rule treats as a partner or an attendee.

## `cic_expo_alum_employer`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_alum_employer`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_alum_employer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Says whether an alum has employer status, whatever their account's own status.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
- Reads:
  - user-meta `cic_emp_req`: its `status` must be `approved`
  - user-meta `cic_prev_role, cic_req_role`: through `cic_expo_kind`

## `cic_expo_can`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Says whether this person may register a table for their organization now. `''` means yes. Otherwise it is a short code saying why not.

- Runs when:
  - rest `GET /ci/v1/expo/me`: as `can`, and to decide whether the person sees their organization's registration
  - rest `POST /ci/v1/expo/registration/logo`: only `''` or `closed` may upload
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_can_register`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_alum_employer`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_close_ts`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`
- Reads:
  - other `users`: the account's roles
  - user-meta `cic_status, cic_prev_role, cic_req_role, cic_emp_req`
- Assumes:
  - `$org_id` is the person's own organization: the function does not check it belongs to them.
  - `closed` means Table Registration has closed, from `settings.reg_close` or the default; many callers treat `''` and `closed` alike, as an active partner with an organization.

## `cic_expo_open_for_changes`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_open_for_changes`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_open_for_changes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Says whether partners may still change or withdraw their registrations for this Expo: it is published and its day hasn't ended.

- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Assumes:
  - PURE but for the clock. True while the Expo is `published` and its `end_ts` hasn't passed.

## `cic_expo_logo_in_use`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_logo_in_use`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_logo_in_use` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Says whether a picture is the logo (the featured image) of any post other than this organization, so it isn't deleted while something else uses it.

- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`
- Reads:
  - table `wp_postmeta`: `_thumbnail_id` rows naming the attachment, on any post but `$org_id`

## `cic_expo_reps`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reps` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Reads the Representatives of one Table Registration: each one's ID, name, email and account ID.

- Runs when:
  - test `dev/checks.php`: lifted by the P11 checks
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_of`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_cic_expo_reps`: through `cic_expo_reps_of`

## `cic_expo_reps_of`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_of`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reps_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Reads the Representatives of several Table Registrations in one query, and hands them back grouped by registration.

- Runs when:
  - test `dev/checks.php`: lifted and run by the P11 checks against a stand-in `$wpdb`
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`
- Reads:
  - table `wp_cic_expo_reps`: one query for every registration asked for, by `id`
- Assumes:
  - The ids are made whole numbers before they go into the SQL, so the `IN (…)` list is safe without `prepare`.
  - The token and `sent` columns are not read: the result never carries a Representative's link.

## `cic_expo_reg_row`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Turns a Table Registration's row from the database into the shape the code uses: numbers as numbers, disciplines as a list, and its Representatives and package added.

- Runs when:
  - test `dev/checks.php`: lifted and run by the P11 checks
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
- Reads:
  - table `wp_cic_expo_reps`: only when `$reps` isn't passed
  - table `wp_cic_expo_packages`: only when `$pkgs` isn't passed
- Assumes:
  - A package that no longer exists becomes `{ id 0, name '', price 0, tables 1 }`, with no `qty`.

## `cic_expo_reg_get`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Reads one Table Registration by its ID, or `null` when there is none.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pay`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`
  - `careers-industry-core/inc/expo/day.php#cic_expo_arrived`
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_cic_expo_regs`: the row by `id`
  - table `wp_cic_expo_reps`
  - table `wp_cic_expo_packages`

## `cic_expo_reg_for_org`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_for_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Reads an organization's Table Registration for one Expo, whatever its status, or `null`.

- Runs when:
  - rest `GET /ci/v1/expo/me`: the person's own organization's registration, when `cic_expo_can` allows it
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`
- Called by:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`
- Reads:
  - table `wp_cic_expo_regs`: the row by `expo_id` and `org_id`, any status
  - table `wp_cic_expo_reps`
  - table `wp_cic_expo_packages`

## `cic_expo_org_name`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_org_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Reads a Partner Organization's name, or `''`.

- Runs when:
  - rest `GET /ci/v1/expo/me`: the person's own organization's name
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pay`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - post `ci_org`: the title, through `cic_org_get`; `''` for anything that isn't a Partner Organization

## `cic_expo_reps_save`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reps_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Replaces a Table Registration's Representatives with a new list. Those who stay keep their row, and so their private link; new ones get a row and a link; those left out are deleted.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Reads:
  - table `wp_cic_expo_reps`: the registration's Representatives now
  - other `users`: an account with a new Representative's email, through `get_user_by`
- Writes:
  - table `wp_cic_expo_reps`: a kept row's `name` updated; a new row with `user_id` and a 32-character `token`; a row whose email is gone deleted
- Assumes:
  - The caller holds the Expo's lock and passes `$reps` cleaned by `cic_expo_reg_clean` (no repeated email).
  - Emails are matched ignoring case; a kept row keeps its stored email spelling, its `user_id`, its token and its `sent`.

## `cic_expo_reg_cols`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_cols`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_cols` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Turns a cleaned form into the columns saved for a registration, cutting each to the size the table holds.

- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Assumes:
  - PURE but for the clock (`updated`). `looking` is cut to 400 characters and `website` to 255; `disciplines` is stored comma-separated.

## `cic_expo_invalid`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_invalid`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_invalid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Wraps a form's errors in a WordPress error that the REST API answers with 400 and each field's message.

- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Assumes:
  - PURE. The REST API answers 400, with each field's message under `data.fields`.

## `cic_expo_reg_create`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_create` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Registers a table for the person's organization at an Expo. An organization whose registration was withdrawn registers again on the same row, which starts over as `pending`.

- Runs when:
  - rest `POST /ci/v1/expo/registration`: for the signed-in person and the current Expo, after the write routes' limit; answers 201 with `cic_expo_reg_front`
  - test `dev/checks.php`: its source is read by the Q18, S9, Q24 and P1 checks
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can_message`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_early_on`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_reg_clean`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_taken`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_invalid`
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_cols`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the Expo, before the lock only: `status`, `end_ts`, `settings` (`reg_close`, `early_from`, `early_to`)
  - user-meta `cic_org`: the person's organization
  - table `wp_cic_expo_regs`: the organization's registration, and the places taken in each package
  - table `wp_cic_expo_packages`: the Expo's packages
  - table `wp_cic_expo_returns`: whether the organization was invited, during the early window, through `cic_expo_early_on`
  - post-meta `cic_org_site`: to fill in a website the form left empty
  - request `package_id, looking, disciplines, website, reps`: the form's fields, cleaned by `cic_expo_reg_clean`
  - transient `cic_rl_expo_rereg_<Expo id>_u<organization id>`: only when registering again, through `cic_rate_ok`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_regs`: a new `pending` row; or the organization's `withdrawn` row started over, with `pay` `none`, `tbl`, `note`, `space_id` and `arrived` cleared
  - table `wp_cic_expo_reps`: through `cic_expo_reps_save`; when registering again, every row's `sent` set to 0
  - transient `cic_rl_expo_rereg_<Expo id>_u<organization id>`: one more registration again, for a day
  - post-meta `cic_org_site`: the organization's website, when one was given
  - transient `cic_site_data`: deleted with the website, through `cic_bust_site_data`
  - transient `cic_expo_front`: deleted after the lock, through `cic_expo_front_bust`
  - table `wp_cic_log`: an `expo_reg_create` line with the organization's name
- Sends:
  - email `expo_reg_received`: sent at once to the member who registered (`created_by`), after the lock
  - email `expo_alert_new`: sent at once to staff (`cic_notify_to( 'expo' )`)
  - response `the registration, or a WP_Error`: 404 `cic_expo_none`; 409 `cic_expo_closed` or `cic_expo_exists`; 403 a `cic_expo_can` code or `cic_expo_early`; 400 `cic_expo_invalid`; 429 `cic_expo_slow`; 500 `cic_expo_db`; 503 `cic_expo_busy`
- Assumes:
  - The Expo's status and end are checked before the lock, and the Expo row used under it is the one read before it.
  - A declined registration blocks registering again; only staff reopen it.

Known quirks:

- **question, open** (`expo-reg-create-lock-uses-outer-expo`, found batch 2 (Expo)): The closure run under the lock decides with the `$expo` read before the lock (status, end, reg_close, early window), contrary to `cic_expo_locked`'s docblock that what runs under the lock reads the Expos again.

  Evidence: careers-industry-core/inc/expo/registrations.php:15-16 (cic_expo_locked docblock), 203-224 (the closure uses the outer $expo for cic_expo_can's close time and cic_expo_early_on); myexpo.php:344-347 (cic_expo_choose likewise checks the Expo only before the lock).

## `cic_expo_can_message`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_can_message`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_can_message` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Turns a refusal code into the sentence a person sees.

- Runs when:
  - rest `POST /ci/v1/expo/registration/logo`: the refusal for a `cic_expo_can` code other than `''` or `closed`
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`
- Assumes:
  - PURE but for the time zone. An unknown code gets "You can’t register a table."; `early` names the day the window ends, in Chicago, when `$until` is given.

## `cic_expo_reg_update`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Changes a Table Registration: its package, what the organization is looking for, disciplines, website and Representatives. Any Member may, while it is pending, confirmed or awaiting a withdrawal, until the Expo ends.

- Runs when:
  - rest `PATCH /ci/v1/expo/registration`: for the signed-in person's organization's registration at the current Expo, after the write routes' limit
  - test `dev/checks.php`: its source is read by the Q24 and P1 checks
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_open_for_changes`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_reg_clean`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_taken`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_invalid`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_cols`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_save`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_regs`: the registration, before the lock and again under it; the places taken in each package
  - table `wp_cic_expo_expos`: the Expo, before the lock and again under it
  - table `wp_cic_expo_packages`
  - user-meta `cic_org`: the person must belong to the registration's organization
  - request `package_id, looking, disciplines, website, reps`: only these; a field not sent keeps what is stored
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_regs`: `package_id`, `looking`, `disciplines`, `website` and `updated`
  - table `wp_cic_expo_reps`: through `cic_expo_reps_save`
  - post-meta `cic_org_site`: when the website isn't empty
  - transient `cic_site_data`: deleted with the website
  - transient `cic_expo_front`: deleted after the lock
  - table `wp_cic_log`: an `expo_reg_update` line
- Sends:
  - email `expo_rep_confirmed`: queued for each new Representative of a `confirmed` registration, through `cic_expo_reps_mail`
  - response `the registration, or a WP_Error`: 404 `cic_expo_none`; 403 `cic_expo_forbidden`; 409 `cic_expo_locked`; 400 `cic_expo_invalid`; 500 `cic_expo_db`; 503 `cic_expo_busy`
- Assumes:
  - Membership and `cic_expo_can` are checked before the lock; the status and the Expo's date again under it.

## `cic_expo_reg_act`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_act` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Moves a Table Registration to its next status: staff confirm, decline, approve or refuse a withdrawal, or reopen; the partner withdraws. Then it emails whoever the move concerns.

- Runs when:
  - rest `POST /ci/v1/expo/registration/withdraw`: the partner's `withdraw`, with `$staff` false, after the write routes' limit
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes, acting as staff
  - test `dev/checks.php`: its source is read by the Q24 and P1 checks
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_open_for_changes`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_reg_next`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_counts_toward_limit`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_taken`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_alert`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
- Reads:
  - table `wp_cic_expo_regs`: the registration, before the lock and again under it; the places taken, for a reopen
  - table `wp_cic_expo_expos`: for the partner only: published and not over
  - table `wp_cic_expo_packages`: the package's `qty`, for a reopen
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_regs`: `status` and `updated`; `note` too for `decline` and `refuse_withdraw`
  - transient `cic_expo_front`: deleted after the lock
  - table `wp_cic_log`: an `expo_reg_<action>` line, by the signed-in person
- Sends:
  - email `expo_reg_confirmed, expo_reg_declined, expo_reg_withdrawn, expo_reg_withdraw_refused`: queued to the organization's approved members, by action; `decline` and `refuse_withdraw` carry `note` ("No reason was given." when empty)
  - email `expo_rep_confirmed`: on `confirm` and `refuse_withdraw`, through `cic_expo_reps_mail`
  - email `expo_alert_withdraw`: to staff, when a partner's `withdraw` leaves it `withdraw_req`
  - response `the registration, or a WP_Error`: 404 `cic_expo_none`; 409 `cic_expo_over`, `cic_expo_bad_move` or `cic_expo_sold_out`; 500 `cic_expo_db`; 503 `cic_expo_busy`
- Assumes:
  - The caller has checked who may act: `$staff` true is trusted as staff, and the partner route has matched the organization.
  - `reopen` sends no email.
  - Staff are not stopped by the Expo's date here; `cic_expo_do_act` refuses a closed Expo before calling it.

Known quirks:

- **question, open** (`expo-reg-reopen-sends-no-email`, found batch 2 (Expo)): Reopening a declined or withdrawn Table Registration sends no email to the partner, unlike every other staff action here; the switch has no 'reopen' case.

  Evidence: careers-industry-core/inc/expo/registrations.php:428-450 (switch over confirm, decline, approve_withdraw, refuse_withdraw, withdraw); admin.php:503 ('reopen' => 'Reopened %s. It’s waiting for you to confirm it.').

## `cic_expo_reg_set_pay`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_set_pay` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Sets a Table Registration's payment to not invoiced, invoiced or paid, and emails the organization's Members when it becomes invoiced or paid.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pay`
- Reads:
  - table `wp_cic_expo_regs`: before the lock and again under it
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_regs`: `pay` and `updated`, when it changes
  - table `wp_cic_log`: an `expo_reg_pay_<pay>` line
- Sends:
  - email `expo_reg_invoiced, expo_reg_paid`: queued to the organization's approved members when `pay` becomes `invoiced` or `paid`
- Assumes:
  - The caller has checked the person is staff and that the registration is confirmed (or awaiting a withdrawal).
  - The result of `$wpdb->update` is not checked: a failed write still logs, emails and answers true.
  - False means an unknown `$pay`, no registration, or any WP_Error from the lock (busy, or the row gone under it).

Known quirks:

- **bug, open** (`expo-reg-set-pay-update-unchecked`, found batch 2 (Expo)): The payment update's result is not checked: a failed write still logs, emails `expo_reg_invoiced` or `expo_reg_paid`, and returns true.

  Also, every failure returns false, and admin.php:543-545 then shows "Someone else is changing this Expo right now" even when the registration row is gone.

  Evidence: careers-industry-core/inc/expo/registrations.php:471-479 ($wpdb->update result ignored, then cic_log, cic_expo_mail and return true); dev/checks.php:2636 (the Q24 check covers cic_expo_reg_update and cic_expo_reg_act but not this function).

## `cic_expo_reg_set_table`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_set_table` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Gives a Table Registration its table label, like `A4`, and, when one is given, the Space its table is in.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: its test-only REST routes
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`
- Reads:
  - table `wp_cic_expo_regs`: before the lock and again under it
  - table `wp_cic_expo_spaces`: the Expo's Spaces, when a Space is given
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_regs`: `tbl` (cut to 20 characters), `space_id` when given, and `updated`
- Sends:
  - response `true, false or a WP_Error`: 400 `cic_expo_space` for a Space not the Expo's; 503 `cic_expo_busy`
- Assumes:
  - The caller has checked the person is staff. Nobody is emailed, and the public data (`cic_expo_front`) is not cleared.

## `cic_expo_discipline_labels`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_discipline_labels`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_discipline_labels` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Turns the disciplines' short keys, like `gd`, into their names.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`
- Assumes:
  - PURE. Keys not in `CIC_MAJORS` are dropped.

## `cic_expo_exhibitors`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_exhibitors` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Lists an Expo's Exhibitors: its confirmed Table Registrations, by organization name, with logo, website, what they are looking for and disciplines. Table labels only when asked for.

- Runs when:
  - rest `GET /ci/v1/expo/me`: with table labels, for staff and Exhibitors (`tables`)
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_discipline_labels`
- Called by:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
- Reads:
  - table `wp_cic_expo_regs`: the Expo's `confirmed` rows
  - post `ci_org`: each organization's name
  - post-meta `_thumbnail_id`: each organization's logo, through `cic_org_logo`
- Assumes:
  - Sorted by organization name, ignoring case. Table labels only with `$with_tables`.

## `cic_expo_is_exhibitor`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_is_exhibitor` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Says whether this person is an Exhibitor at this Expo: an approved partner whose organization's Table Registration is confirmed.

- Runs when:
  - rest `GET /ci/v1/expo/me`: as `exhibitor`
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`
- Reads:
  - table `wp_cic_expo_expos`
  - user-meta `cic_org`
  - table `wp_cic_expo_regs`: the organization's registration; only `confirmed` counts

## `cic_expo_reg_front`

- Id: `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`
- Page: `/codebase/careers-industry-core/inc/expo/registrations/#fn-cic_expo_reg_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/registrations.mdx`)

Builds what an organization's Members see of its Table Registration on the Expo page, and whether they may still change or withdraw it.

- Runs when:
  - rest `GET /ci/v1/expo/me`: as `reg`
  - rest `POST /ci/v1/expo/registration`: the answer, with 201
  - rest `PATCH /ci/v1/expo/registration`
  - rest `POST /ci/v1/expo/registration/withdraw`
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_open_for_changes`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: for `can_edit` and `can_withdraw`
  - post-meta `_thumbnail_id`: the organization's logo, through `cic_org_logo`
- Assumes:
  - The caller shows it only to the organization's members: it carries the Representatives' emails and staff's `note`.
  - It leaves out `created_by`, the Space, the arrival and every Representative's token.
