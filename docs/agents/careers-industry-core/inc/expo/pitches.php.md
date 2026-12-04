# careers-industry-core/inc/expo/pitches.php

Program Pitches, from who may pitch to what an approval makes. A partner with a table, or an alum, pitches a Workshop or a Talk; staff approve it, decline it or ask for changes; an approved pitch becomes a draft Program Item with its presenters.

A Program Pitch is someone's proposal of a Workshop or a Talk for the Expo's Program. This file holds the whole life of one:

Page: `/codebase/careers-industry-core/inc/expo/pitches/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Documented: 16. With facts: 16.

## `cic_expo_pitch_status_label`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_status_label`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_status_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

A pitch's status in the words people read: "Waiting for staff", "Changes asked for", "Approved" or "Declined".

- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_pitch_label`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Assumes:
  - PURE. The four statuses have labels; any other is shown with a capital first letter. `cic_expo_report_pitch_label` gives "Withdrawn" itself.

Known quirks:

- **dead-code, open** (`expo-pitch-statuses-constant-unused`, found batch 2 (Expo)): The constant `CIC_EXPO_PITCH_STATUSES`, set beside the status labels, is never read anywhere.

  Evidence: careers-industry-core/inc/expo/pitches.php:16 const CIC_EXPO_PITCH_STATUSES = [...]; grep over the theme, plugin, dev, tests and tools (*.php, *.js) finds no other use. The statuses are written out in cic_expo_pitch_status_label (pitches.php:20-25) and rules.php cic_expo_pitch_next.

## `cic_expo_pitch_close_ts`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_close_ts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

When Program Pitches close for an Expo: the time staff set, or the default.

- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_close_default`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_details_rows`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
- Assumes:
  - `settings.pitch_close` is a timestamp staff set; 0 or missing means the default, 23:59 Chicago 30 days before the Expo starts.

## `cic_expo_pitch_message`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_message`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_message` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

What to tell someone who can't pitch, for each reason `cic_expo_pitch_can` gives.

- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_refused`
- Assumes:
  - PURE. One sentence for `signin`, `inactive`, `not_pitcher` and `closed`; any other code gets "You can’t pitch a Program Item." The page has its own words in expo-live.js.

## `cic_expo_pitch_can`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Says whether a person may pitch to an Expo now: `''` when they may, else `signin`, `inactive`, `not_pitcher` or `closed`.

- Runs when:
  - rest `GET /ci/v1/expo/me`: from the route callback, as `pitch` in its answer
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_close_ts`
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
- Reads:
  - other `users`: the account's roles, through `cic_expo_kind` and `cic_user_status`
  - user-meta `cic_status, cic_prev_role, cic_req_role, cic_emp_req`: through `cic_expo_kind`, `cic_user_status` and `cic_expo_can`
  - user-meta `cic_org`: the account's organization, through `cic_user_org`
  - table `wp_cic_expo_regs`: the organization's Table Registration, through `cic_expo_reg_for_org`
- Assumes:
  - `$uid` 0 is signed out. An alum needs no organization; anyone else must pass `cic_expo_can` (`''` or `closed`) and have a registration that isn't declined or withdrawn.
  - `closed` covers an Expo that isn't Published, one past its end, and one past its Pitches close date. The time now is `time()`.

## `cic_expo_pitch_room`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_room`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_room` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Says whether a person has room for another pitch: fewer than 5 of their pitches at the Expo are waiting (`submitted` or `changes`).

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_full`
- Assumes:
  - PURE. Room while fewer than 5 of the statuses are `submitted` or `changes`.

## `cic_expo_pitch_full`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_full`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_full` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Reads a person's pitches at an Expo and hands back the refusal when they already have 5 waiting, or nothing.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_room`
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
- Reads:
  - table `wp_cic_expo_pitches`: the statuses of this person's pitches at this Expo
- Sends:
  - response `WP_Error cic_expo_pitch_limit 409`: or `null` when there is room

## `cic_expo_pitch_refused`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_refused`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_refused` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Makes the error a route hands back when `cic_expo_pitch_can` says no.

- Calls:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_message`
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
- Sends:
  - response `WP_Error cic_expo_<code>`: 401 for signin, 409 for closed, 403 otherwise

## `cic_expo_pitch_row`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_row`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Turns a pitch row as the database hands it back into the form the code uses: numbers as numbers, and the co-presenters as a list.

- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitches`
  - `careers-industry-core/inc/expo/program.php#cic_expo_copresenter_pitches`
- Assumes:
  - PURE. `id`, `expo_id`, `user_id`, `org_id`, `length` and `item_id` become whole numbers; `copresenters` is decoded from JSON, an empty list when bad.

## `cic_expo_pitch_get`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Reads one pitch by its ID.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`
- Reads:
  - table `wp_cic_expo_pitches`: one row by `id`
- Assumes:
  - It doesn't check who asks: `cic_expo_rest_my_pitch` and `cic_expo_do_pitch` do.

## `cic_expo_pitches`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitches`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitches` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Reads an Expo's pitches, newest first; only one person's when their ID is given.

- Runs when:
  - rest `GET /ci/v1/expo/pitches`: from the route callback, for the signed-in person's own
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_row`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_pitches`
- Reads:
  - table `wp_cic_expo_pitches`: the Expo's rows, newest first; one person's when `$uid` isn't 0

## `cic_expo_pitch_front`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_front`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

A pitch as its owner sees it: their form, its status, staff's note when there is one for them, and whether they withdrew it.

- Runs when:
  - rest `GET /ci/v1/expo/pitches`: from the route callback
  - rest `POST /ci/v1/expo/pitches`: from the route callback
  - rest `PATCH /ci/v1/expo/pitches/(?P<id>\d+)`: from the route callback
  - rest `POST /ci/v1/expo/pitches/(?P<id>\d+)/withdraw`: from the route callback
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. The owner's view: no `user_id`, `org_id`, `item_id` or dates. The note shows only for `changes` or `declined`, never `(withdrawn)`; `withdrawn` is true for a declined pitch whose note is `CIC_EXPO_PITCH_WITHDRAWN`.

## `cic_expo_pitch_create`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_create` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Sends a new pitch: it checks the person, the form and their waiting pitches, signs an alum up to attend if needed, stores the pitch under the Expo's lock, and emails the pitcher and staff.

- Runs when:
  - rest `POST /ci/v1/expo/pitches`: from the route callback, after its rate limit
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_refused`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_clean`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_invalid`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_full`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_kind`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attendee`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_attend`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `format, title, descr, audience, length, copresenters, needs`: the form, through the route
  - table `wp_cic_expo_pitches`: the person's waiting pitches, before and under the lock, and the new row
  - table `wp_cic_expo_attendees`: whether an alum attends, through `cic_expo_attendee`
  - other `users`: the account's roles, through `cic_expo_kind` and `cic_user_status`
  - user-meta `cic_status, cic_prev_role, cic_req_role, cic_emp_req`: through `cic_expo_kind`, `cic_user_status` and `cic_expo_can`
  - user-meta `cic_org`: the account's organization, through `cic_user_org`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_pitches`: the new pitch, `submitted`, under the Expo's lock
  - table `wp_cic_expo_attendees`: an alum's sign-up, through `cic_expo_attend`, before the lock
  - table `wp_cic_log`: `expo_pitch_create`, through `cic_log`
  - table `wp_cic_mailq`: staff's alert, queued through `cic_expo_pitch_alert`
- Sends:
  - email `expo_pitch_received`: to the pitcher, through `cic_expo_pitch_mail`
  - email `expo_attend_confirmed`: to an alum signed up here, through `cic_expo_attend`
  - email `expo_alert_pitch`: to staff, queued through `cic_expo_pitch_alert`
  - response `the pitch, or WP_Error cic_expo_none 404, a refusal, cic_expo_invalid 400, cic_expo_pitch_limit 409, cic_expo_busy or cic_expo_db 500`
- Assumes:
  - The alum's sign-up takes the Expo's lock itself, so it runs before this function's lock; `cic_expo_already` from it is fine. If the pitch is then refused under the lock, the sign-up stays.
  - Emails go out after the lock.

Known quirks:

- **question, open** (`expo-pitch-create-attend-kept-on-refusal`, found batch 2 (Expo)): An alum not yet attending is signed up (with its confirmation email) before the lock; if the pitch is then refused under the lock, the sign-up stays.

  Possibly intended (attending is harmless), but the person asked to pitch, not to attend, and gets an attending confirmation for a pitch that was refused.

  Evidence: careers-industry-core/inc/expo/pitches.php:184-189 calls cic_expo_attend before cic_expo_locked; cic_expo_attend (attendees.php:99-101) sends expo_attend_confirmed after its own lock; pitches.php:194-201 can refuse under the lock (pitch_can again, or the 5-pitch cap in a race), and a busy lock or failed insert (pitches.php:223) also refuses. Nothing undoes the sign-up.

## `cic_expo_pitch_update`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_update`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Sends a pitch again after staff asked for changes: only its owner, only in status `changes`, and only until the Expo is over, even after the Pitches close date.

- Runs when:
  - rest `PATCH /ci/v1/expo/pitches/(?P<id>\d+)`: from the route callback, after its rate limit and `cic_expo_rest_my_pitch`
- Calls:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_refused`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_clean`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_invalid`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_next`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_alert`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `format, title, descr, audience, length, copresenters, needs`: only the fields sent; the rest come from the stored pitch
  - table `wp_cic_expo_pitches`: the pitch, before and under the lock
  - table `wp_cic_expo_expos`: its Expo, through `cic_expo_get`
  - other `users`: the account's roles, through `cic_expo_kind` and `cic_user_status`
  - user-meta `cic_status, cic_prev_role, cic_req_role, cic_emp_req`: through `cic_expo_kind`, `cic_user_status` and `cic_expo_can`
  - user-meta `cic_org`: the account's organization, through `cic_user_org`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_pitches`: the form, status `submitted`, note emptied; the result isn't checked
  - table `wp_cic_log`: `expo_pitch_resubmit`, through `cic_log`
  - table `wp_cic_mailq`: staff's alert, queued through `cic_expo_pitch_alert`
- Sends:
  - email `expo_alert_pitch`: to staff, queued through `cic_expo_pitch_alert`; the pitcher gets none
  - response `the pitch, or WP_Error cic_expo_none 404, a refusal, cic_expo_invalid 400, cic_expo_over 409, cic_expo_bad_move 409 or cic_expo_busy`
- Assumes:
  - `closed` from `cic_expo_pitch_can` is allowed, so a pitch staff asked to change may be sent again after the Pitches close date, and also to an Expo that isn't Published; only the Expo's end stops it, under the lock.
  - A failed write isn't noticed: the unchanged pitch comes back as if saved, and staff are alerted.

Known quirks:

- **bug, open** (`expo-pitch-update-write-unchecked`, found batch 2 (Expo)): The `$wpdb->update` result is unchecked: a failed write returns the unchanged pitch as success, logs `expo_pitch_resubmit` and alerts staff.

  Evidence: careers-industry-core/inc/expo/pitches.php:271-286 $wpdb->update( ... ) with no check; pitches.php:287 returns cic_expo_pitch_get; pitches.php:290-293 log and cic_expo_pitch_alert on any non-error. dev/checks.php Q24 (e.g. line 2633) requires update checks for other writes such as cic_expo_save and cic_expo_package_save.
- **question, open** (`expo-pitch-resubmit-cancelled-expo`, found batch 2 (Expo)): Resubmitting accepts `pitch_can`'s 'closed', which also covers an Expo that isn't Published (e.g. cancelled); the lock checks only `end_ts`, so a pitcher can resubmit to a cancelled Expo, alerting staff, who can no longer act on it.

  Evidence: careers-industry-core/inc/expo/pitches.php:247-249 allows '' and 'closed'; pitches.php:68 'closed' includes 'published' !== $expo['status']; pitches.php:265 checks only time() > end_ts. The PATCH route's cic_expo_rest_my_pitch (rest.php:72-76) only needs the pitch's Expo to be the current one, which a cancelled Expo (cancelled_from published) is until its day ends. admin.php:135-137 cic_expo_is_closed is true for cancelled, and cic_expo_do_pitch refuses then (admin.php:1426-1428).

## `cic_expo_pitch_item_discard`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_item_discard`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_item_discard` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Deletes the draft Program Item, and its people, that an approval made but couldn't keep.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`
- Writes:
  - table `wp_cic_expo_people`: the item's people deleted
  - table `wp_cic_expo_items`: the item deleted
- Assumes:
  - The item is a draft nobody else has seen: it deletes without the Expo's lock and without clearing the public data.

## `cic_expo_pitch_make_item`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_make_item` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Makes the draft Program Item an approved pitch becomes, with the pitcher and each co-presenter as its presenters.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item_save`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_add`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_item_discard`
- Called by:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
- Reads:
  - table `wp_users`: the pitcher's name and email, through `get_userdata`
- Writes:
  - other `expo_<id>`: the Expo's lock, taken by `cic_expo_item_save` and `cic_expo_person_add` in turn
  - table `wp_cic_expo_items`: a new draft item, through `cic_expo_item_save`, then its `pitch_id`
  - table `wp_cic_expo_people`: the pitcher and co-presenters as presenters from the `pitch` pool, through `cic_expo_person_add`
  - transient `cic_expo_front`: deleted, through `cic_expo_item_save` and `cic_expo_person_add`
- Assumes:
  - `cic_expo_item_save` and `cic_expo_person_add` take the Expo's lock themselves, so the caller doesn't hold it.
  - `cic_expo_person_exists` (the pitcher listed again) is skipped; any other error deletes the item. The pitch's length and needs aren't copied.

## `cic_expo_pitch_act`

- Id: `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_act`
- Page: `/codebase/careers-industry-core/inc/expo/pitches/#fn-cic_expo_pitch_act` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/pitches.mdx`)

Moves a pitch to its next status: staff approve, decline or ask for changes, with a note, or the owner withdraws it. An approval makes the draft Program Item first. The pitcher is emailed, except on a withdrawal.

- Runs when:
  - rest `POST /ci/v1/expo/pitches/(?P<id>\d+)/withdraw`: from the route callback, after `cic_expo_rest_my_pitch`
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test site's helper routes
- Calls:
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_pitch_next`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_make_item`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_item_discard`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_pitch_mail`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_pitch`
- Reads:
  - table `wp_cic_expo_pitches`: the pitch, before and under the lock
  - table `wp_users`: an approval's pitcher, through `cic_expo_pitch_make_item`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_pitches`: the status, the time, the note (staff's, or `(withdrawn)`) and an approval's `item_id`; the result isn't checked
  - table `wp_cic_expo_items`: an approval's draft item, through `cic_expo_pitch_make_item`, deleted again if the move lost a race
  - table `wp_cic_expo_people`: its presenters, likewise
  - table `wp_cic_log`: `expo_pitch_` and the action, by the signed-in user, through `cic_log`
- Sends:
  - email `expo_pitch_approved`: to the pitcher, through `cic_expo_pitch_mail`
  - email `expo_pitch_declined`: with the note, or "No reason was given."
  - email `expo_pitch_changes`: with the note, or "No reason was given."
  - response `the pitch, or WP_Error cic_expo_none 404, cic_expo_bad_move 409, the item's error or cic_expo_busy`
- Assumes:
  - The caller checked who acts: `cic_expo_do_pitch` for staff, the withdraw route for the owner. A withdrawal sends no email.
  - A failed write isn't noticed: the log line and the email still go out, and an approval's draft item stays with the pitch's `item_id` unset.
  - The owner may withdraw whatever the Expo's state: nothing here checks that the Expo is Published or not over (the withdraw route only checks the pitch is in the current Expo).

Known quirks:

- **bug, open** (`expo-pitch-act-status-update-unchecked`, found batch 2 (Expo)): The status update is unchecked: on a failed write the log line and the pitcher's email (e.g. `expo_pitch_approved`) still go out, and an approval's draft item stays with the pitch's `item_id` unset.

  Evidence: careers-industry-core/inc/expo/pitches.php:388 $wpdb->update( cic_expo_tables()['pitches'], $set, ... ) unchecked; pitches.php:389 returns the pitch read again (old status); pitches.php:404-416 log and cic_expo_pitch_mail run for any non-null, non-error result; the discard at 392-403 runs only on error or null.
- **question, open** (`expo-pitch-withdraw-after-close`, found batch 2 (Expo)): Nothing checks the Expo's state for a withdrawal: an owner can withdraw a waiting pitch after the Expo is over or cancelled, while staff can no longer act on pitches then.

  Probably harmless (it only marks the pitch declined with `(withdrawn)` and sends no email), but it changes a closed Expo's record, which staff's screen treats as read-only, and it shifts the after-Expo report's pitch counts (day.php counts withdrawn apart).

  Evidence: careers-industry-core/inc/expo/pitches.php:352-418 reads no Expo; the withdraw route (rest.php:386-405) checks only cic_expo_rest_my_pitch, i.e. that the pitch's Expo is cic_expo_current(), which an ended Published Expo stays (cic_expo_pick_current's latest past) until another is current. Staff's cic_expo_do_pitch refuses on cic_expo_is_closed (admin.php:1426-1428).
