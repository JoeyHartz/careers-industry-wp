# careers-industry-core/inc/expo/admin.php

The third part of the Expo's admin.php. Reading the details form, each staff action's own function, and cic_expo_admin_actions, which receives every staff form, checks it, runs the action and sends staff back with the result.

Page: `/codebase/careers-industry-core/inc/expo/admin/actions/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Documented: 75. With facts: 75.

## `cic_expo_details_in`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_details_in` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Reads the details form (date, doors, status, the three deadlines and the early window) and checks it. It hands back the Expo's new details, ready to save, or every problem at once in one message.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_local_ts`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_date_passed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_deadline_pick`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_deadline_ok`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_early_in`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_signup_close_default`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_close_default`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
- Reads:
  - request `date, open, close, status, reg_close, signup_close, pitch_close, early_from, early_to, title, venue, address, intro`: the details form, as passed in `$in`
- Assumes:
  - Every error is collected and returned together as one `cic_expo_invalid` sentence.
  - Title, venue, address and intro are passed on as typed; `cic_expo_save` cleans them.

## `cic_expo_early_in`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_early_in`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_early_in` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Reads the "Invited organizations only" window: two dates during which only organizations sent a Return Invitation can register a table. Both empty turns it off.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_local_ts`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
- Assumes:
  - `$close` is the table registration deadline (0 when it couldn't be worked out, which skips the last check).
  - Both dates start at 00:00 Chicago, so the window ends at the start of its last day.

## `cic_expo_error_text`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_error_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Turns a `WP_Error` from one of the save functions into one sentence for staff: the messages for each field when it has them, else its main message.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`
- Assumes:
  - The field messages are in the error's data under `fields`, as the plugin's save functions put them.

## `cic_expo_item_times`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_item_times`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_item_times` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Lists when each of an Expo's Program Items starts, from their Schedule Entries: item ID and start (0 when it has no time yet).

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
- Reads:
  - table `wp_cic_expo_entries`: through `cic_expo_entries`

## `cic_expo_do_save`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Saves an Expo's details, then makes everything that depends on them follow: the Expo Schedule moves to a new date, its Review Event follows, and the people affected are emailed. It tells staff what moved and which deadlines changed, and fires the action `cic_expo_saved` with the Expo before and after.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_day_before_reset`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_times`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_follow`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items_moved_mail`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_follow`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_outside`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_moved_mail`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_close_ts`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_memo_reset`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - table `wp_cic_expo_expos`: before, under the lock, and after the save
  - table `wp_cic_expo_entries`: the Program Items' start times, before and after the Schedule follows
- Writes:
  - table `wp_cic_expo_expos`: through `cic_expo_save`, under the Expo's lock; `settings.day_before_sent` set to 0 when the day moves later
  - table `wp_cic_expo_entries`: through `cic_expo_schedule_follow`, on a new date
  - table `wp_cic_rev_events`: the Expo's Review Event follows its Schedule Entry or the new hours, through `cic_expo_review_follow`
  - transient `cic_expo_front`: deleted through `cic_expo_save`, so the public Expo pages read the Expo again
- Sends:
  - email `expo_attend_moved`: to every Expo Attendee, through `cic_expo_attend_moved_mail`, when a Published Expo's day or hours change
  - email `expo_program_changed`: to the people of each Program Item the new date moved, through `cic_expo_items_moved_mail`
  - email `Review Event moved (Session Change `event_moved`)`: through `cic_expo_review_follow`: when its Review Event moves, its Reviewers and everyone booked get an updated invite
  - event `cic_expo_saved`: $expo_id, the row before the save and cic_expo_get read again after cic_expo_memo_reset
- Assumes:
  - The caller has checked `manage_options` and the nonce.
  - The Review Event's follow-up and the mail come after the Expo's lock is let go, so they are never nested inside it.

Known quirks:

- **comment-mismatch, open** (`expo-admin-header-names-one-email`, found batch 2 (Expo)): The file's header comment says the one email started here is the attendee-moved mail. `cic_expo_do_save` also starts the Program Item moved mail (`cic_expo_items_moved_mail`), and through `cic_expo_review_follow` it sends Review Event moved invites.

  Evidence: careers-industry-core/inc/expo/admin.php:7-9 (header comment), 362-365 (calls cic_expo_items_moved_mail), 374-376 (calls cic_expo_review_follow).

## `cic_expo_do_unpast`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_unpast` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Sets an Expo that staff marked Past back to Published, as long as its day hasn't ended. Its details and Sponsorship Packages can then be changed again.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - table `wp_cic_expo_expos`: before and again under the lock
- Writes:
  - table `wp_cic_expo_expos`: `status` back to `published`
  - transient `cic_expo_front`: deleted through `cic_expo_save`

## `cic_expo_do_new`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_new` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Creates a new Expo from the New Expo form. When asked, it copies the Sponsorship Packages, the Spaces and the Schedule Entries of another Expo; with no entries copied, it adds Check-in and Career fair, and Lunch when 12:00 to 13:00 falls within the Expo's hours.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_global`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_copy_packages`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_copy_schedule`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_defaults`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_memo_reset`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - request `copy, copy_schedule, copy_from`: the two checkboxes and the Expo to copy from, besides the details
  - option `cic_expo_survey`: the global Expo Survey questions, through `cic_expo_survey_global`
- Writes:
  - table `wp_cic_expo_expos`: the new Expo, with its own copy of the survey questions and `survey_rate` true
  - table `wp_cic_expo_packages`: the copied Sponsorship Packages
  - table `wp_cic_expo_spaces`: the copied Spaces
  - table `wp_cic_expo_entries`: the copied Schedule Entries, or the defaults
  - transient `cic_expo_front`: deleted through `cic_expo_save` and `cic_expo_package_save`
- Sends:
  - event `cic_expo_saved`: $id, [] and the new Expo read again; heard by cic_plan_expo_created

## `cic_expo_do_package`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_package` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Adds a Sponsorship Package or saves changes to one, from one row of the packages table. Its messages name the column at fault, like "Price: use a whole number of at least 0."

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - request `name, price, benefits, tables, qty, sort, active`: one row of the packages table
- Writes:
  - table `wp_cic_expo_packages`: through `cic_expo_package_save`
  - transient `cic_expo_front`: deleted through `cic_expo_package_save`
- Assumes:
  - A missing Expo is left to `cic_expo_package_save`, which refuses it.

## `cic_expo_do_package_delete`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_package_delete`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_package_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Deletes a Sponsorship Package that no one has registered with. One that is in use stays, and staff are told to untick Active instead.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_package_delete`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_packages`: the row is deleted when no Table Registration uses it
  - transient `cic_expo_front`: deleted through `cic_expo_package_delete` when the package goes
- Assumes:
  - `cic_expo_package_delete` returning false means the package is in use.

## `cic_expo_do_act`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_act` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Moves a Table Registration on: confirm, decline, approve or refuse a withdrawal, or reopen. After a confirm, it reminds staff if the Organization isn't Listed yet, with a link to list it.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - post `ci_org`: after a confirm, whether the organization is a `ci_org` post, and its edit link
  - post-meta `cic_org_listed`: after a confirm, whether the Organization is Listed
- Writes:
  - table `wp_cic_expo_regs`: the new status, through `cic_expo_reg_act`
  - transient `cic_expo_front`: deleted through `cic_expo_reg_act`: places left, and the Exhibitors
- Sends:
  - email `expo_reg_confirmed, expo_reg_declined, expo_reg_withdrawn, expo_reg_withdraw_refused`: to the organization's Members, sent by `cic_expo_reg_act`
  - email `expo_rep_confirmed`: to the Representatives, through `cic_expo_reg_act`'s `cic_expo_reps_mail`, on a confirm and on a refused withdrawal
  - log `expo_reg_<action>`: through `cic_expo_reg_act`
  - response `[ ok, message, html ]`: `html` only after confirming an organization that isn't Listed
- Assumes:
  - Only a decline and a refused withdrawal pass staff's note on; the other actions drop it.
  - The result's `html` item is already-escaped HTML with a link; `cic_expo_admin_actions` passes it to `cic_flash`.

## `cic_expo_do_pay`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_pay`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_pay` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Marks a confirmed Table Registration not invoiced, invoiced or paid. Invoiced and paid email the organization's Members.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_pay`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_regs`: `pay`, through `cic_expo_reg_set_pay`
- Sends:
  - email `expo_reg_invoiced, expo_reg_paid`: to the organization's Members, sent by `cic_expo_reg_set_pay`
  - log `expo_reg_pay_<pay>`: through `cic_expo_reg_set_pay`, when the payment changed
- Assumes:
  - It does not check whether the Expo is over or cancelled: payments can always change.

Known quirks:

- **question, open** (`expo-pay-table-editable-when-cancelled`, found batch 2 (Expo)): `cic_expo_do_pay` and `cic_expo_do_table` have no closed check, and their forms are drawn whatever the Expo's state. So payment and table labels can be changed on a Cancelled Expo too. The notice saying they can still be changed is shown only for an Expo that is over, not for a cancelled one. Is that intended?

  Evidence: careers-industry-core/inc/expo/admin.php:532-569 (do_pay and do_table, no cic_expo_is_closed), 993-1003 (notice only when over), 1721-1741 (pay and table forms drawn unconditionally).

## `cic_expo_do_table`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_table` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Gives a Table Registration its table label, like `A4`, and, when the Expo has Spaces, the Space its table is in.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_set_table`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_regs`: `tbl` and, when given, `space_id`, through `cic_expo_reg_set_table`
- Assumes:
  - It does not check whether the Expo is over or cancelled: table labels can always change.

## `cic_expo_do_attend_add`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_attend_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Adds someone as an Expo Attendee by their account's email address, even after the sign-up deadline. They are emailed as if they had signed up themselves.

- Calls:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`
- Reads:
  - table `wp_users`: the account with this email address, through `get_user_by`
- Writes:
  - table `wp_cic_expo_attendees`: through `cic_expo_attend`, as staff (the sign-up deadline doesn't apply)
- Sends:
  - email `expo_attend_confirmed`: sent by `cic_expo_attend`, as if they had signed up
- Assumes:
  - The error codes from `cic_expo_attend` all start `cic_expo_`; one not in its list falls back to the error's own message.

## `cic_expo_do_review_create`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_review_create` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Creates the Expo's portfolio Review Event, at the Expo's hours and place. Staff then set it up on Portfolio reviews.

- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review_create`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review_create`
  - table `wp_cic_expo_entries`: its Schedule Entry, when the Expo has none of kind `review`, through `cic_expo_review_create`
  - transient `cic_ev_site, cic_expo_front`: both deleted through `cic_expo_review_create`, so the Reviews page lists it and the Expo pages link to it
- Assumes:
  - `cic_expo_review_create` checks that the person is staff, that the Expo is Published and its day hasn't ended, and that it has no Review Event yet.

## `cic_expo_do_space`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_space` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Adds a Space, or saves changes to one, from one row of the Spaces table.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - request `name, capacity, sort`: one row of the Spaces table
- Writes:
  - table `wp_cic_expo_spaces`: through `cic_expo_space_save`

## `cic_expo_do_space_delete`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_space_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Deletes a Space that nothing uses. While a Schedule Entry or a table is in it, staff are told how many, and to move them first.

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_uses`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_space_delete`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - table `wp_cic_expo_entries, wp_cic_expo_regs`: what uses the Space, through `cic_expo_space_uses`
- Writes:
  - table `wp_cic_expo_spaces`: the row is deleted, through `cic_expo_space_delete`
- Assumes:
  - `cic_expo_space_delete` returning false after the check is reported as "Someone else is changing this Expo".

## `cic_expo_do_entry`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_entry` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Adds a Schedule Entry or saves changes to one, from one row of the Schedule Entries table. Staff type times of day; the date is always the Expo's own. It warns when the entry falls outside the Expo's hours.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_local_ts`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_note`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_hours`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - request `title, start, end, space_id, audience, fixed`: one row of the Schedule Entries table
- Writes:
  - table `wp_cic_expo_entries`: through `cic_expo_entry_save`, which also moves the Review Event with its entry
  - table `wp_cic_rev_events`: the Review Event's time, when its entry moves, through `cic_expo_entry_save`
- Sends:
  - email `expo_program_changed`: through `cic_expo_entry_save`, to a Program Item's people when its entry's time or Space changes
  - email `expo_place_promoted`: through `cic_expo_entry_save`, to anyone a Program Item's new time moves off its waitlist
  - email `Review Event moved (Session Change `event_moved`)`: through `cic_expo_entry_save`, when the Review Event's entry moves
- Assumes:
  - Times are times of day on the Expo's own date, in Chicago; a new entry is always of kind `other`.

## `cic_expo_do_entry_delete`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry_delete`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_do_entry_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Deletes a Schedule Entry that staff added. The career fair's and the portfolio review's entries can't be deleted, and a Program Item's goes only when the item is cancelled.

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_kind_label`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_delete`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_entries`: the row is deleted, through `cic_expo_entry_delete`

## `cic_expo_admin_actions`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Page: `/codebase/careers-industry-core/inc/expo/admin/actions/#fn-cic_expo_admin_actions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/actions.mdx`)

Receives every staff form the Expo screens send. It checks that the person may manage the site and that the form's nonce is right, runs the action, keeps the result as a message for the next screen, and sends staff back to where they were.

- Runs when:
  - hook `admin_init`: every admin request; it acts only when `$_POST['cic_expo_do']` is set
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_unpast`
  - `careers-industry-core/inc/expo/day.php#cic_expo_do_cancel`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_global`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_do_returns_send`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package_delete`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pay`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_table`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_attend_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_review_create`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry_delete`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_checkin_url`
  - `careers-industry-core/inc/helpers.php#cic_flash`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_expo_do`: which action
  - request `_wpnonce`: checked against `cic_expo_<action>`
  - request `expo, id, view`: the Expo, the row the action is about, and the screen's filter
  - request `act, note, pay, tbl, space_id, email, q, u, rate, person`: the action's own fields; the save actions pass the whole form on
  - table `wp_cic_expo_regs`: for `reg_*` and `arrived`, the registration's own Expo
- Writes:
  - transient `cic_flash_<user ID>`: the message shown on the next screen, through `cic_flash`
- Sends:
  - redirect `the screen it came from`: the Expo's screen (with its filter), a section of it (`#expo-returns-h`, `#expo-survey-h`, `#expo-pitches-h`, a Program Item), the new Expo, New Expo again, the Expo Survey questions, or the check-in screen with its search
  - response `403 Not allowed.`: `wp_die` for anyone without `manage_options`
- Assumes:
  - Only `manage_options` may post (`wp_die` 403 otherwise); a bad nonce stops at `check_admin_referer`.
  - Every action function returns `[ ok, message ]`, where ok is true, false or `'warning'`.

## `cic_expo_checkin_url`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_checkin_url`
- Page: `/codebase/careers-industry-core/inc/expo/admin/check-in/#fn-cic_expo_checkin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/check-in.mdx`)

Makes the address of an Expo's check-in screen, with the search staff typed, so the list stays filtered after each button.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`

## `cic_expo_do_checkin`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_checkin`
- Page: `/codebase/careers-industry-core/inc/expo/admin/check-in/#fn-cic_expo_do_checkin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/check-in.mdx`)

Does what a check-in button asks: checks an Expo Attendee in or undoes it, marks a table arrived or undoes it, or adds a walk-in and checks them in. Doing something already done is a warning, not an error.

- Calls:
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_add`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/day.php#cic_expo_arrived`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - request `on, email`: `on` 1 to check in or mark arrived, 0 to undo; `email` for a walk-in
- Writes:
  - table `wp_cic_expo_attendees`: `checked_in`, through `cic_expo_checkin` (and a walk-in's new row)
  - table `wp_cic_expo_regs`: `arrived`, through `cic_expo_arrived`
- Sends:
  - email `expo_attend_confirmed`: to a walk-in, through `cic_expo_checkin_add`

## `cic_expo_find_hit`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_find_hit`
- Page: `/codebase/careers-industry-core/inc/expo/admin/check-in/#fn-cic_expo_find_hit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/check-in.mdx`)

Says whether a row of the check-in screen matches the search, ignoring capitals. An empty search matches every row.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
- Assumes:
  - PURE. `$words` is already lowercase; an empty search matches every row.

## `cic_expo_admin_checkin`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
- Page: `/codebase/careers-industry-core/inc/expo/admin/check-in/#fn-cic_expo_admin_checkin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/check-in.mdx`)

Draws the check-in screen: how many have checked in and how many tables arrived, a box to find someone, the Expo Attendees with Check in or Undo, the confirmed tables with Arrived or Undo, and Add and check in for walk-ins.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/expo/day.php#cic_expo_checkin_ok`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_find_hit`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_group_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
- Reads:
  - request `q`: `$_GET`: the search
  - table `wp_cic_expo_attendees, wp_cic_expo_regs`: attending Expo Attendees and confirmed Table Registrations
- Sends:
  - output `the check-in screen`: `#expo-checkin`: the counts, `#expo-find`, `#expo-checkin-people`, `#expo-checkin-tables` and `#expo-checkin-add`; rows carry `data-find` for `careers-industry-core/assets/admin.js`

## `cic_expo_admin_report`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_report`
- Page: `/codebase/careers-industry-core/inc/expo/admin/check-in/#fn-cic_expo_admin_report` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/check-in.mdx`)

Draws the Report section: each group's sign-ups and check-ins, how many tables arrived, each published Program Item's interest against how many of those who chose it checked in, the tables that didn't arrive, the pitches by status, and the report CSV.

- Calls:
  - `careers-industry-core/inc/expo/day.php#cic_expo_report`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_group_label`
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_pitch_label`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - table `wp_cic_expo_attendees, wp_cic_expo_regs, wp_cic_expo_items, wp_cic_expo_choices, wp_cic_expo_pitches`: through `cic_expo_report`
- Sends:
  - output `the Report section`: `#expo-report`, with a link to `admin-post.php?action=cic_expo_report_csv` and its nonce

## `cic_expo_csv`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
- Page: `/codebase/careers-industry-core/inc/expo/admin/csv-and-dashboard/#fn-cic_expo_csv` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/csv-and-dashboard.mdx`)

Sends the browser a CSV file of an Expo's Table Registrations, one row each, with organization, package, status, payment, table, what it is looking for, disciplines, website, Representatives, who registered it and when, and when it arrived.

- Runs when:
  - admin `admin_post_cic_expo_csv`: the anonymous function in this file, after its checks (the Download CSV button)
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_reg_status_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_pay_label`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_discipline_labels`
  - `careers-industry-core/inc/helpers.php#cic_csv_safe`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_regs`: every Table Registration of the Expo, through `cic_expo_regs_of`
- Sends:
  - header `Cache-Control (nocache_headers), Content-Type: text/csv; charset=utf-8, Content-Disposition: attachment`: `illinois-design-expo-<date>.csv`
  - output `the CSV`: a byte order mark, a header row of 14 columns, then one row per registration
- Assumes:
  - The caller has checked `manage_options` and the nonce, and exits after it. A missing Expo prints nothing.

## `cic_expo_attend_csv`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`
- Page: `/codebase/careers-industry-core/inc/expo/admin/csv-and-dashboard/#fn-cic_expo_attend_csv` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/csv-and-dashboard.mdx`)

Sends the browser a CSV file of an Expo's Expo Attendees, one row each, with name, email, group, how they signed up, when, and when they checked in.

- Runs when:
  - admin `admin_post_cic_expo_attend_csv`: the anonymous function in this file, after its checks (the Download Expo Attendees CSV button)
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_group_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_source_label`
  - `careers-industry-core/inc/helpers.php#cic_csv_safe`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_attendees`: through `cic_expo_attendees_of`
- Sends:
  - header `Cache-Control (nocache_headers), Content-Type: text/csv; charset=utf-8, Content-Disposition: attachment`: `illinois-design-expo-attendees-<date>.csv`
  - output `the CSV`: a byte order mark, a header row of 6 columns, then one row per Expo Attendee
- Assumes:
  - The caller has checked `manage_options` and the nonce, and exits after it. A missing Expo prints nothing.

## `cic_expo_dash`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_dash`
- Page: `/codebase/careers-industry-core/inc/expo/admin/csv-and-dashboard/#fn-cic_expo_dash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/csv-and-dashboard.mdx`)

Says what Home shows of the Expo: which Expo is current, and how many Table Registrations wait for staff, those waiting to be confirmed and those asking to withdraw.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_home_attention_cards`
- Reads:
  - table `wp_cic_expo_expos`: the current Expo, through `cic_expo_current`
  - table `wp_cic_expo_regs`: its counts
- Assumes:
  - `need` counts Table Registrations waiting to confirm and asking to withdraw; `expo` is 0 when there is no current Expo.

## `cic_expo_local_ts`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_local_ts`
- Page: `/codebase/careers-industry-core/inc/expo/admin/dates/#fn-cic_expo_local_ts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/dates.mdx`)

Turns a date like `2027-04-16` and a time like `10:00`, read as Chicago time, into a timestamp. It gives 0 when either one isn't a real date or time.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`expo local ts`)
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_deadline_pick`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_early_in`
- Assumes:
  - PURE. `$ymd` is `Y-m-d` and `$hm` is `H:i` (leading and trailing spaces are trimmed); anything else, or a date or time that rolls over (`2027-02-30`, `25:00`), gives 0.

## `cic_expo_deadline_pick`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_deadline_pick`
- Page: `/codebase/careers-industry-core/inc/expo/admin/dates/#fn-cic_expo_deadline_pick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/dates.mdx`)

Works out when one deadline falls, from what staff typed in its box. An empty box means the default. A box still holding the old date's default moves with the Expo when its date changes.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`deadline:` and `signup deadline:`)
- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_local_ts`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_reg_close_default`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_signup_close_default`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_close_default`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
- Assumes:
  - PURE. `$default_of` is the name of a function taking `( int $start, DateTimeZone $tz )`; its callers pass `cic_expo_reg_close_default` (the default), `cic_expo_signup_close_default` or `cic_expo_pitch_close_default`.
  - A typed deadline counts as "the old default" only when it is exactly 23:59 on the old default's day.

## `cic_expo_date_passed`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_date_passed`
- Page: `/codebase/careers-industry-core/inc/expo/admin/dates/#fn-cic_expo_date_passed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/dates.mdx`)

Says whether the details form gives a day that has already ended, without marking the Expo Past. Saving that would make the Expo read-only at once, so a mistyped year could never be put right.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`expo date passed`)
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
- Assumes:
  - PURE. An `$end` of 0 (no time given) never counts as passed.

## `cic_expo_deadline_ok`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_deadline_ok`
- Page: `/codebase/careers-industry-core/inc/expo/admin/dates/#fn-cic_expo_deadline_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/dates.mdx`)

Says whether a deadline falls before the Expo starts. A deadline on or after the start would let partners register, and change their minds, while the Expo is on.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`deadline: before the Expo is fine`, `at or after the start is refused`)
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_in`
- Assumes:
  - PURE. A deadline of 0 is never fine.

## `cic_expo_reg_status_label`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_reg_status_label`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_reg_status_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Turns a Table Registration's stored status, like `withdraw_req`, into the words staff read, like "Asked to withdraw".

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_events`
- Assumes:
  - An unknown status is shown with its first letter in capitals.

## `cic_expo_pay_label`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_pay_label`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_pay_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Turns a Table Registration's stored payment (`none`, `invoiced` or `paid`) into the words staff read: "Not invoiced", "Invoiced" or "Paid".

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
- Assumes:
  - An unknown payment value is shown with its first letter in capitals.

## `cic_expo_status_label`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_status_label`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_status_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Turns an Expo's stored status into the words staff read. A Draft reads "Draft (not on the site)", so staff know a Draft isn't shown yet.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
- Assumes:
  - An unknown status is shown with its first letter in capitals.

## `cic_expo_is_over`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_is_over`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_is_over` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Says whether an Expo is over: marked Past, or its day has ended. An Expo that is over keeps its details and Sponsorship Packages as they are, for reports.

- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_expo_open`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/day.php#cic_expo_cancel`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`
  - `careers-industry-core/inc/relationships/admin.php#cic_people_expo_section`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
- Assumes:
  - `$e` has `status` and `end_ts`; the day counts as ended once `end_ts` (the doors closing) is before now.

## `cic_expo_is_closed`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_is_closed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Says whether an Expo is closed to changes: over, or Cancelled. A closed Expo's screen is read-only.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_over`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`

## `cic_expo_closed_text`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_closed_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Gives the sentence staff see when they try to change a closed Expo: the Cancelled one, or else the "over" one.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_act`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space`
- Assumes:
  - The caller has already found the Expo closed: anything not cancelled gets the "over" sentence.

## `cic_expo_closed_why`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_closed_why` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Reads an Expo by its ID and says why it can't be changed now, or gives an empty string while it is open.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry_delete`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_package_delete`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_space_delete`
- Reads:
  - table `wp_cic_expo_expos`: through `cic_expo_get`
- Assumes:
  - A missing Expo gives `''`, the same as an open one: the caller checks that the Expo exists.

## `cic_expo_admin_url`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_admin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Makes the address of the Illinois Design Expo screen: the list of Expos, or one Expo, with any extra settings added.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_home_attention_cards`
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_checkin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_admin_url`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_global`
  - `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_start_post`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_events`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Assumes:
  - `admin.php?page=cic-events&tab=expo`, with `expo=<ID>` when `$expo_id` is not 0, then `$args`.

## `cic_expo_get_view`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_get_view`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_get_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Reads which Table Registration status the screen is filtered by, from the address. It gives `''` for all of them.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
- Reads:
  - request `status`: `$_GET`; kept only when it is one of `CIC_EXPO_REG_STATUSES`

## `cic_expo_hours`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_hours`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_hours` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Writes an Expo's opening hours in Chicago time, like "10:00 am – 4:00 pm".

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_entry`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_runofshow`
- Assumes:
  - `$e` has `start_ts` and `end_ts`; both are written in Chicago time, with no date.

## `cic_expo_reg_counts`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_reg_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Counts an Expo's Table Registrations in each status, in one question to the database.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_dash`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
- Reads:
  - table `wp_cic_expo_regs`: one `GROUP BY status` query
- Assumes:
  - A status with no rows is missing from the result, not 0.

## `cic_expo_regs_of`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_regs_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Reads an Expo's Table Registrations, all of them or those of one status: the ones waiting for staff first, then by organization. Each comes with its Representatives and its Sponsorship Package.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps_of`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
- Reads:
  - table `wp_cic_expo_regs`: joined to `wp_posts` for the organization's title, to sort by it
  - table `wp_cic_expo_reps`: through `cic_expo_reps_of`, one query for the whole list
  - table `wp_cic_expo_packages`: through `cic_expo_packages`
- Assumes:
  - `dev/checks.php`'s `P11` check reads this function's code (it does not run it) and expects the Representatives and packages to be read once for the list.

## `cic_expo_form`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_form`
- Page: `/codebase/careers-industry-core/inc/expo/admin/helpers/#fn-cic_expo_form` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/helpers.mdx`)

Prints the start of a form that sends one staff action: the opening `<form>` tag, its nonce, the action's name, the Expo, the screen's filter and any hidden fields. The caller prints the rest.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_get_view`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_panel_invite`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_entry_row_html`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_package_row`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_space_row_html`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_global`
- Reads:
  - request `status`: through `cic_expo_get_view`, kept in the hidden `view` field
- Sends:
  - output `an opening `<form>``: posting to the Expo's screen (with `survey=1` for `survey_global`), with `_wpnonce` for `cic_expo_<do>`, `cic_expo_do`, `expo`, `view` and the hidden fields; `novalidate`, and `data-cic-survey` when `$survey`
- Assumes:
  - The caller prints the fields, the button and `</form>`.

## `cic_expo_item_admin_url`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_item_admin_url`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_item_admin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Makes the address of one Program Item on the Expo's screen, scrolled to the Program section. With no item, the address of the section itself.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_entry_row_html`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_apply`

## `cic_expo_item_of`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_item_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Reads a Program Item, but only if it belongs to the given Expo. Otherwise `null`.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`
- Reads:
  - table `wp_cic_expo_items`: through `cic_expo_item`

## `cic_expo_do_item`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_do_item` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Adds a Program Item or saves changes to one. It tells staff what is next: a newly Published item needs a time and a Space in the Expo Schedule, and a Draft isn't on the site yet.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_capacity_note`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_places_taken`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - request `format, title, descr, audience, capacity, image_id, status`: the Program Item's form
  - table `wp_cic_expo_choices`: the places it has given out, through `cic_expo_places_taken`
- Writes:
  - table `wp_cic_expo_items`: through `cic_expo_item_save`, which also gives a newly Published item its Schedule Entry
  - table `wp_cic_expo_entries, wp_cic_expo_choices`: through `cic_expo_item_save`: a newly Published item's entry, its title copied to its entry, and Workshop Places moved when the capacity changes
  - transient `cic_expo_front`: deleted through `cic_expo_item_save`
- Sends:
  - email `expo_place_promoted, expo_place_reserved, expo_place_waitlisted`: through `cic_expo_item_save`, when a new capacity moves people between choices, places and the waitlist

## `cic_expo_do_item_cancel`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_item_cancel`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_do_item_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Cancels a Program Item. It leaves the Program and the Expo Schedule, its Workshop Places are released, and for a Published item its people and everyone who chose it are emailed.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_cancel`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_items, wp_cic_expo_entries, wp_cic_expo_choices`: through `cic_expo_item_cancel`
  - transient `cic_expo_front`: deleted through `cic_expo_item_cancel`
- Sends:
  - email `expo_program_cancelled`: sent by `cic_expo_item_cancel` for a Published item, to its people and everyone who chose it

## `cic_expo_do_person_add`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_add`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_do_person_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Adds a presenter to a Workshop or Talk, or invites a Panelist to a Panel. A Panelist is always chosen from the Panel pool, never typed in.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - request `key, email, name`: `key` (a choice from the Panel pool) for a Panel; `email` and `name` for a Workshop or Talk
- Writes:
  - table `wp_cic_expo_people`: through `cic_expo_person_add`
  - transient `cic_expo_front`: deleted through `program.php`, for the public Program
- Sends:
  - email `expo_panel_invite`: sent by `cic_expo_person_add` to a new Panelist, only while the Expo page is published

## `cic_expo_do_person_resend`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_resend`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_do_person_resend` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Sends a Panelist's invitation again, with new links. The links in earlier emails stop working.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_resend`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_people`: the invitation marked sent now, through `cic_expo_invite_resend`
- Sends:
  - email `expo_panel_invite`: sent again by `cic_expo_invite_resend`, with new links

## `cic_expo_do_person_remove`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_remove`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_do_person_remove` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Takes a presenter or a Panelist off a Program Item.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_remove`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_people`: the row is removed, through `cic_expo_person_remove`
  - transient `cic_expo_front`: deleted through `program.php`, for the public Program

## `cic_expo_do_person_moderator`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_person_moderator`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_do_person_moderator` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Makes one of a Panel's Panelists its moderator, or, given 0, leaves the Panel with no moderator.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_why`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_set_moderator`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_people`: roles, through `cic_expo_person_set_moderator`
  - transient `cic_expo_front`: deleted through `program.php`, for the public Program

## `cic_expo_interest_text`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_interest_text`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_interest_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Writes how much interest a Program Item has, like "12 chose", or for a Workshop with places "12 chose · 8 places of 10 · 2 waiting".

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
- Assumes:
  - `$counts` has `chosen`, `places` and `waiting`, as `cic_expo_interest` gives them; a missing count is 0.

## `cic_expo_admin_program`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_admin_program` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Draws the Program section: a table of its Program Items with their format, status, people, time and interest, then either one item's box or the form to add one.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/program.php#cic_expo_items`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_interest`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_of`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_shown`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_entry`
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_status_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_interest_text`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_rows`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - request `item`: `$_GET`: which Program Item to open
  - table `wp_cic_expo_items, wp_cic_expo_people, wp_cic_expo_entries, wp_cic_expo_choices, wp_cic_expo_spaces`: the items, each one's people and entry, the interest counts and the Spaces
- Sends:
  - output `the Program section`: `#expo-program`: the items table, then one item's box or the Add a Program Item form

## `cic_expo_do_pitch`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_do_pitch` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Approves a Program Pitch, declines it, or asks for changes. Approving makes a Draft Program Item with its presenters. The pitcher is emailed each time.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_closed_text`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - table `wp_cic_expo_pitches`: the new status, through `cic_expo_pitch_act`
  - table `wp_cic_expo_items`: a draft Program Item when a pitch is approved, through `cic_expo_pitch_act`
- Sends:
  - email `expo_pitch_approved, expo_pitch_declined, expo_pitch_changes`: to the pitcher, sent by `cic_expo_pitch_act`

## `cic_expo_admin_pitches`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_admin_pitches` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Draws the Program Pitches section: each pitch with its title, format, description, co-presenters and needs, who pitched and when, its length and status, and the buttons its status allows.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitches`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_status_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_admin_url`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_next`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - table `wp_cic_expo_pitches`: newest first, through `cic_expo_pitches`
- Sends:
  - output `the Program Pitches section`: `#expo-pitches`: one row per pitch, `#expo-pitch-<ID>`, with only the buttons its status allows

## `cic_expo_item_rows`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_item_rows`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_item_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Prints the rows of a Program Item's form: Program Format, title, description, who it's for, capacity, image and status.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_status_label`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
- Sends:
  - output `the Program Item form's rows`: `#expo-item`; the image picker is `data-cic-photo`, worked by `careers-industry-core/assets/admin.js`
- Assumes:
  - The caller has opened the form and closes it. Only Draft and Published are offered: cancelling has its own button.

## `cic_expo_admin_item`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_admin_item` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Draws one Program Item's box: its form and Cancel, or its details when it can't change, then its people with their buttons, and a way to add someone.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/program.php#cic_expo_format_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_admin_url`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_status_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_rows`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_people`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_role_label`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_panel_invite`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
- Reads:
  - table `wp_cic_expo_people`: the item's people
- Sends:
  - output `one Program Item's box`: `#expo-item-box`: its form or details, Cancel, its people with their buttons, and Add presenter or Invite a Panelist

## `cic_expo_admin_panel_invite`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_panel_invite`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_admin_panel_invite` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Draws Invite a Panelist: a list of the people in the Panel pool, grouped by where they come from, and the Invite Panelist button.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_panel_pool`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/program.php#cic_expo_pool_label`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_item`
- Reads:
  - table `wp_cic_expo_reps, wp_cic_expo_attendees`: the Panel pool, through `cic_expo_panel_pool`
- Sends:
  - output `Invite a Panelist`: a list grouped by pool, or `#expo-panel-none` when no one is in the pool

## `cic_expo_admin_packages`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_admin_packages` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Draws the Sponsorship Packages section: one row per package with how many are sold, and a row to add one. Once the Expo is closed, the same table as plain text.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_taken`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_packages`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_package_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - table `wp_cic_expo_packages`: through `cic_expo_packages`
  - table `wp_cic_expo_regs`: how many hold each package, through `cic_expo_taken`
- Sends:
  - output `the Sponsorship Packages section`: `#expo-packages`: read-only when the Expo is closed, else one form per row and a row to add one

## `cic_expo_package_row`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_package_row`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_package_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Prints one row of the packages table: name, price, benefits, tables, limit, order and active as boxes, how many are sold, and Save and Delete.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`
- Sends:
  - output `one row of the packages table`: inputs tied to the form `expo-pkg-<ID>` (or `expo-pkg-new`) by their `form` attribute

## `cic_expo_admin_regs`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_admin_regs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Draws the Table Registrations section: filter links with counts, then one row per registration with its organization, package, status, payment, table, what it is looking for, disciplines, website, Representatives, who registered it, and the buttons its status allows.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_get_view`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_regs_of`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_reg_status_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_pay_label`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_discipline_labels`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - request `status`: the filter, through `cic_expo_get_view`
  - table `wp_cic_expo_regs`: the counts and the rows
  - post-meta `_thumbnail_id`: each organization's logo, through `cic_org_logo`
- Sends:
  - output `the Table Registrations section`: `#expo-filter` and `#expo-regs`: one row per registration, `#expo-reg-<ID>`

Known quirks:

- **dead-code, open** (`expo-admin-regs-entries-unused`, found batch 2 (Expo)): `$entries = null;` is set and never read.

  Evidence: careers-industry-core/inc/expo/admin.php:1707, in cic_expo_admin_regs; no later use of $entries in the function.

## `cic_expo_attend_group_label`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_attend_group_label`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_attend_group_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Turns an Expo Attendee's group (`student`, `faculty`, `alumni`) into the words staff read: Students, Faculty, Alumni.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_report`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`
- Assumes:
  - An unknown group is shown with its first letter in capitals.

## `cic_expo_attend_source_label`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_attend_source_label`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_attend_source_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Says how an Expo Attendee came to attend: "Signed up", or "Booked a Review Session" for a student signed up by booking at the Expo's Review Event.

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`
- Assumes:
  - An unknown source is shown with its first letter in capitals.

## `cic_expo_attendees_of`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_attendees_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Reads an Expo's attending Expo Attendees in the order they signed up, each with their account. A row whose account is gone is left out.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`
- Reads:
  - table `wp_cic_expo_attendees`: rows with status `attending`, by id
  - table `wp_users`: their accounts, in one query through `cache_users`
- Assumes:
  - `dev/checks.php`'s `P11` check reads this function's code (it does not run it) and expects `cache_users(` before `get_userdata(`.

## `cic_expo_admin_attendees`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
- Page: `/codebase/careers-industry-core/inc/expo/admin/program/#fn-cic_expo_admin_attendees` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/program.mdx`)

Draws the Expo Attendees section: how many students, faculty and alumni attend, the CSV download, a box to add someone by email while the Expo is open, and the list.

- Calls:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend_counts`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attendees_of`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_group_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_source_label`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - table `wp_cic_expo_attendees`: the counts and the list
- Sends:
  - output `the Expo Attendees section`: `#expo-attend-counts`, the CSV link with its nonce, Add an Expo Attendee while the Expo is open, and `#expo-attendees`

## `cic_expo_admin_page`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_admin_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Draws the Illinois Design Expo tab: the Expo Survey questions, New Expo, one Expo's check-in screen, one Expo, or the list, depending on the address.

- Runs when:
  - admin `Events › Illinois Design Expo`: the `expo` tab of the `cic-events` screen, set up in `careers-industry-core/inc/admin-menu.php`
- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_global`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_checkin`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_events_hub`
- Reads:
  - request `expo, new, survey, checkin`: `$_GET`: which screen to draw
- Sends:
  - output `the tab's HTML`: the Expo Survey questions, New Expo, one Expo's check-in screen, one Expo, or the list
- Assumes:
  - It prints nothing for a user without `manage_options`.

## `cic_expo_admin_list`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_list`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_admin_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Draws the list of Expos: the current one first, then the rest, latest first. Each row shows the date and hours, the title and venue, the status, and how many Table Registrations are confirmed and how many wait.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_hours`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_status_label`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
- Reads:
  - table `wp_cic_expo_expos`: every Expo
  - table `wp_cic_expo_regs`: counts per Expo, one query each
- Sends:
  - output `the list of Expos`: `#expo-list`, with New Expo and Expo Survey questions buttons

## `cic_expo_details_rows`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_details_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Prints the rows of the details form, shared by New Expo and an Expo's own screen: title, date, doors, venue, address, intro, status, the three deadlines and the early window, each with what it means.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_status_label`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_reg_close_default`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_close_ts`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_signup_close_default`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_close_default`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`
- Sends:
  - output `the details form's rows`: `#expo-details`; the status list leaves out Cancelled
- Assumes:
  - The caller has opened the form and closes it.

## `cic_expo_admin_new`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_new`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_admin_new` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Draws the New Expo form: the details, the fields other modules add (the Plan template select), and two ticked boxes to copy the Sponsorship Packages and the schedule of the Expo with the latest date.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
- Reads:
  - table `wp_cic_expo_expos`: every Expo, for the one with the latest date
- Sends:
  - output `the New Expo form`: `#expo-new`, with both copy boxes ticked when there is an Expo to copy
  - event `cic_expo_new_fields`: inside the form, after the details; cic_plan_new_expo_field adds the Plan template select

## `cic_expo_admin_expo`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_admin_expo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Draws one Expo's screen: its heading and buttons, the Report once the day has started, its details (a form, or read-only once it is closed) with Cancel this Expo, and then each section in turn.

- Calls:
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_heal`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_hours`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_status_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_checkin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_report`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_close_ts`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_signup_close_ts`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_section`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expo_section`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_program`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_packages`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_attendees`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
- Writes:
  - table `wp_cic_expo_entries`: through `cic_expo_schedule_heal`, only for an Expo missing its career fair or review entry
- Sends:
  - output `one Expo's screen`: its heading and buttons, the Report from its start, its details (a form, or read-only when closed), then every section

## `cic_expo_admin_review`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_review`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_admin_review` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Draws the Portfolio review section: a link to the Expo's Review Event on Portfolio reviews, or the button that creates it.

- Calls:
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - table `wp_cic_rev_events`: the Expo's Review Event, through `cic_expo_review`
- Sends:
  - output `the Portfolio review section`: `#expo-review`: a link, a note to publish first, the Create button, or "none"

## `cic_expo_admin_schedule`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_admin_schedule` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Draws the Expo Schedule section: what it means, links to the run of show and its CSV, any clashes, the Spaces table and the Schedule Entries table, each with a row to add one while the Expo is open.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_closed`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_spaces`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entries`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_clashes`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_space_row_html`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_entry_row_html`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - table `wp_cic_expo_spaces, wp_cic_expo_entries`: the Expo's Spaces and Schedule Entries
- Sends:
  - output `the Expo Schedule section`: `#expo-schedule`: links to `admin-post.php?action=cic_expo_runofshow` and `cic_expo_schedule_csv` with their nonces, any clashes, the Spaces table and the Schedule Entries table

## `cic_expo_space_row_html`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_space_row_html`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_space_row_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Prints one row of the Spaces table: name, capacity and order as boxes, with Save and Delete, or as plain text once the Expo is closed.

- Calls:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
- Sends:
  - output `one row of the Spaces table`: inputs tied to the form `expo-space-<ID>` (or `expo-space-new`) by their `form` attribute; plain text when `$over`

## `cic_expo_entry_row_html`

- Id: `careers-industry-core/inc/expo/admin.php#cic_expo_entry_row_html`
- Page: `/codebase/careers-industry-core/inc/expo/admin/screens/#fn-cic_expo_entry_row_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/admin/screens.mdx`)

Prints one row of the Schedule Entries table: title, kind, start, end, Space, who it is for and Fixed, with Save and Delete. A Program Item's title links to the item, and the portfolio review's entry keeps its audience and Fixed locked.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_entry_kind_label`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_audience_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_item_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_schedule`
- Sends:
  - output `one row of the Schedule Entries table`: inputs tied to the form `expo-entry-<ID>` (or `expo-entry-new`); `data-kind`, and `data-item` for a Program Item's entry
- Assumes:
  - `$spaces` is keyed by Space ID, as `cic_expo_spaces` gives it.
