# Code notes

Possible bugs, comments or words that disagree with the code, dead code and other findings, from `docs/site/src/data/code-notes.json`. By status, then file. This list holds no hashes: to see which notes the code has changed under since they were written, run `cd docs/site && npm run index && npm run coverage`.

## Open

### careers-industry-core/inc/events/booking.php

- `cic_event_rev_ensure`, **comment-mismatch, open** (`event-rev-ensure-deletes-settings-on-failed-insert`, found pilot (Events)): `_cic_ev_rev_settings` is deleted after the insert even when the insert failed for a reason other than a duplicate key, so the comment's "applied, or another save made the row first" misses a case: a duplicate's carried booking settings can be lost.

  `suppress_errors( true )` hides database errors so that a second insert of the same primary key fails quietly. Any other insert failure (a database error, for example) is just as quiet. Line 96 deletes the meta whatever `$ok` is, so the next save makes the row with `cic_rev_settings_defaults()` and not the original's settings. Deleting it only when `$ok` is true, or when `cic_event_rev()` finds the row, would match the comment.

  Evidence: careers-industry-core/inc/events/booking.php:77-101.
- `cic_event_rev_follow`, **question, open** (`event-rev-follow-set-update-unchecked`, found pilot (Events)): On the `set` path the `$wpdb->update` result is never checked, so the function returns true and the save reports success even when the Review Event kept its old times.

  A later save would probably catch up, because the times would still differ and `cic_event_rev_move_kind` would give `set` again. Is that self-healing enough, or should a failed write come back as a WP_Error with `time` set, so that `cic_event_after_save` puts the time back? The update of the copied words and the `moved` mark (line 199) is unchecked too: if it fails on a `move`, `event_moved` is still asked for a row that was never marked.

  Evidence: careers-industry-core/inc/events/booking.php:153-178, 198-206.

### careers-industry-core/inc/events/lifecycle.php

- `cic_event_after_save`, **bug, open** (`event-after-save-busy-set-keeps-new-time`, found pilot (Events)): On the quiet `set` path a busy Review Event returns `cic_rev_busy` with no `time` or `place` data, so nothing is put back and the second `cic_event_rev_follow` call may apply the new times, yet the function returns -2 and staff read "The time was not changed".

  In the `set` case, `cic_event_rev_follow` returns whatever `cic_rev_with_event` returns. When the lock is busy, that is a `cic_rev_busy` WP_Error whose data is only `{ status: 503 }`. In `cic_event_after_save`, `$time` and `$place` are then both false, so neither `cic_event_put_time_back` nor the place restore runs, and the Event keeps its new start, end, all day and place. The second `cic_event_rev_follow( $id, $old )` runs the `set` path again and its result is ignored. If the lock is free by then, the row takes the new times too. Either way the function returns -2, and staff read `CIC_EVENT_REV_BUSY` ("The time was not changed…") while the Event's time did change. The page entry describes the behaviour as it is.

  Evidence: careers-industry-core/inc/events/lifecycle.php:127-141; careers-industry-core/inc/events/booking.php:152-178; careers-industry-core/inc/reviews/change.php:50-52.
- `cic_event_cancel`, **bug, open** (`event-cancel-review-cancelled-before-signups-close`, found pilot (Events)): The Review Event is cancelled and its people emailed (`cic_rev_change( 'event_cancelled' )`) before the sign-ups' UPDATE runs, so if that UPDATE fails the function says the Event was not cancelled while its Review Event stays cancelled and its people stay told.

  At line 275 the Review Event is cancelled through a Session Change, which sends the reviews code's emails. At line 284 the UPDATE that closes the sign-ups can return false. The function then returns the WP_Error "The sign-ups could not be closed, so the Event was not cancelled" without setting `cic_ev_cancelled` or `cic_ev_cancel_mailed`. The Event is left Published, with a Cancelled Review Event whose people were told it was cancelled, and `cic_ev_cancel_mailed` records none of it, so Restore's check does not see them.

  Evidence: careers-industry-core/inc/events/lifecycle.php:272-290.

### careers-industry-core/inc/events/routes.php

- `cic_event_route_vars`, **dead-code, open** (`event-route-moved-ternary-no-effect`, found pilot (Events)): Both branches of `$moved ? [ 'id' => $hit['id'], 'redirect' => $hit['redirect'] ] : $hit` give the same value, so `$moved` has no effect on the answer.

  `$resolve` is `cic_event_resolve`, which returns only `id` and `redirect`, so the rebuilt array equals `$hit`. `$moved` is set to true only on the `ci_rev` branch (an Event's slug asked for under the Portfolio Reviews page), and is read nowhere else. Such a request gets `redirect` false when the slug is the Event's current one. The visitor is still sent on, because the `template_redirect` code compares paths in `cic_event_needs_redirect`. That function's docblock says `$moved` means "an old one or under the wrong base", but its only caller passes `$GLOBALS['cic_event_route']['redirect']`, which is true only for an old slug. When the first lookup finds an Event, the `ci_rev` branch also calls `$resolve` for the same slug a second time (lines 214 and 236), so the same slug queries run twice for one request. Either the ternary was meant to force `redirect` to true when moved, or it can go.

  Evidence: careers-industry-core/inc/events/routes.php:212-218, 236, 247-250; routes.php:78-91 (cic_event_resolve returns only id, redirect); routes.php:282, 363.

### careers-industry-core/inc/events/rules.php

- `cic_event_slug`, **question, open** (`event-slug-check-expects-stand-in-output`, found pilot (Events)): One check in `dev/checks.php` expects `window-x-1clinic-2027-02-09` for the title `<script>window.__x=1</script>Clinic`, but on a real site this function gives `window-x1clinic-2027-02-09`.

  The checks run without WordPress, against the simpler `sanitize_title` stand-in in `dev/wp_shim.php`, which turns `=` into a hyphen where WordPress removes it. The function is fine; only that check's expected value differs from what a real site makes.

### careers-industry-core/inc/events/store.php

- `cic_events_v2_clear`, **question, open** (`events-v2-clear-ignores-failed-deletes`, found pilot (Events)): The one-time clear sets `cic_events_v` to 2 whatever its deletes returned, so a failed delete is never tried again, unlike `cic_events_v3_reslug`, which counts failures and runs again on the next load.

  The results of every `$wpdb->query` in `$gone`, and of the transient delete, are ignored, and `update_option( 'cic_events_v', 2, true )` runs at the end without a check. If one fails (a lock timeout, a missing table), what the Webtools calendar left behind stays for good, because the guard at the top then returns early. `cic_events_v3_reslug` does the opposite: it leaves the version alone when an update failed. Is leaving the leftovers acceptable here, or should the clear count failures the same way?

  Evidence: careers-industry-core/inc/events/store.php:427-429, 435-440, 442-457, 461; compare store.php:503-511.

### careers-industry-core/inc/reviews/admin.php

- `cic_rev_admin_actions`, **bug, open** (`rev-admin-actions-any-failure-says-busy`, found batch 1 (Reviews)): When a Shift or a Cancel this Review Event fails for any reason, staff are told the Review Event is busy.

  `cic_rev_shift` and `cic_rev_cancel_event` return `false` for any `WP_Error` from the Session Change, including `cic_rev_none` and a rule refusal. Both cases show "This Review Event is busy right now…".

  Evidence: careers-industry-core/inc/reviews/admin.php:467-468, admin.php:476-477; careers-industry-core/inc/reviews/lifecycle.php:100-117.
- `cic_rev_admin_alert`, **bug, open** (`rev-admin-alert-allday-new-time-as-clock`, found batch 1 (Reviews)): For an all-day Review Event marked moved, the alert shows the new time as clock times, not "All day".

  The new time is built with `cic_rev_time` from an array that has only `start_ts` and `end_ts`. Without `allday`, `cic_rev_time` always formats times. The 'was' time beside it uses the full row and says "All day".

  Evidence: careers-industry-core/inc/reviews/admin.php:646-652; careers-industry-core/inc/reviews/events.php:252-253.
- `cic_rev_admin_reviewers`, **performance, open** (`rev-admin-reviewers-reads-twice`, found batch 1 (Reviews)): It reads the Reviewers a second time only to see whether there are none.

  Evidence: careers-industry-core/inc/reviews/admin.php:700, admin.php:741.
- `cic_rev_clock`, **dead-code, open** (`rev-clock-never-called`, found batch 1 (Reviews)): Nothing in the repository calls `cic_rev_clock`.

  Evidence: careers-industry-core/inc/reviews/admin.php:85-87 (a repository-wide search finds only its definition).
- `cic_rev_do_reviewer`, **dead-code, open** (`rev-do-reviewer-unused-wpdb`, found batch 1 (Reviews)): It declares `global $wpdb` but never uses it.

  Evidence: careers-industry-core/inc/reviews/admin.php:282.
- `cic_rev_do_reviewer`, **bug, open** (`rev-reviewer-room-check-outside-lock`, found batch 1 (Reviews)): The check that a Reviewer Room is not already taken runs outside the event's lock, and the Session Change does not check it again.

  The room, or `cic_rev_next_room` when none is given, is picked before `cic_rev_change` takes the lock. It is then passed in as `set['room']`, which the Session Change uses as it is. So two saves at the same moment can give two Reviewers one room.

  Evidence: careers-industry-core/inc/reviews/admin.php:294-305, admin.php:306-317; careers-industry-core/inc/reviews/change.php:576-577.
- `cic_rev_do_settings`, **bug, open** (`rev-settings-save-always-saved`, found batch 1 (Reviews)): The settings save always answers "Saved.", even when the Event Zoom Link or a Reviewer's new mode or room was not saved.

  `cic_rev_zoom_set` returns nothing, and it does not pass on what `cic_rev_change( 'zoom_changed' )` returns. The `reviewer_room_changed` results in the loop are ignored too. If the event is busy, or a change is refused, the link or the mode is not saved, but staff are told it was.

  Evidence: careers-industry-core/inc/reviews/admin.php:266-277; careers-industry-core/inc/reviews/notify.php:828-842.
- `cic_rev_do_status`, **text-mismatch, open** (`rev-status-message-says-emailed-when-unchanged`, found batch 1 (Reviews)): The message says "They’ve been emailed." even when the status was already the one asked for and no email went out.

  When the status does not change, `cic_rev_set_status` returns `true` and queues no email (its locked closure returns `null`). That is not a `WP_Error`, so the success message is still shown, for example after the same button is pressed twice in two tabs.

  Evidence: careers-industry-core/inc/reviews/admin.php:335-342; careers-industry-core/inc/reviews/reviewers.php:467-468, reviewers.php:484-486.
- `cic_rev_do_status`, **question, open** (`rev-status-no-action-back-to-pending`, found batch 1 (Reviews)): No staff action sets a Reviewer's sign-up back to pending, though `cic_rev_set_status` accepts `pending`.

  Only `approve`, `reinstate` and `decline` are taken, and the Reviewers table only offers those buttons.

  Evidence: careers-industry-core/inc/reviews/admin.php:327-342, admin.php:720-725; careers-industry-core/inc/reviews/reviewers.php:455.
- `cic_rev_sync_modes`, **bug, open** (`rev-sync-modes-same-next-room`, found batch 1 (Reviews)): When a format change moves several Reviewers who have no room to Zoom, they can all be given the same Reviewer Room number.

  `cic_rev_next_room` reads the database once for each Reviewer, but nothing is saved until `cic_rev_do_settings` runs the `reviewer_room_changed` Session Changes after the loop. So every Reviewer without a room gets the same 'next free' number. The Session Change does not work the room out again, because it only does that when `set['room']` is missing, and here it is always set.

  Evidence: careers-industry-core/inc/reviews/admin.php:205-213, admin.php:266-274; careers-industry-core/inc/reviews/reviewers.php:157-166; careers-industry-core/inc/reviews/change.php:576-577.

### careers-industry-core/inc/reviews/change.php

- `cic_rev_change`, **comment-mismatch, open** (`rev-change-docblock-omits-event`, found batch 1 (Reviews)): `cic_rev_change`'s docblock says it returns `[ 'sessions' => … ]`, but it also returns `event`: the Review Event's ID, or its new ID after a rekey.

  Evidence: careers-industry-core/inc/reviews/change.php:67-68, careers-industry-core/inc/reviews/change.php:114-117.
- `cic_rev_change_facts`, **performance, open** (`rev-change-facts-reads-waitlist-for-every-cause`, found batch 1 (Reviews)): `cic_rev_change_facts` reads the waitlist for every event cause (`event_cancelled`, `event_moved`, `zoom_changed`, `event_place_changed`), but only `event_cancelled` uses `waiting`.

  Evidence: careers-industry-core/inc/reviews/change.php:173-177, careers-industry-core/inc/reviews/change.php:666-670.
- `cic_rev_change_plan`, **text-mismatch, open** (`rev-cancelled-email-to-text-misses-pending-and-waitlist`, found batch 1 (Reviews)): The `rev_event_cancelled` email's "to" text says "Everyone booked, and the approved Reviewers", but the plan also emails pending Reviewers and the students on the waitlist.

  Evidence: careers-industry-core/inc/reviews/notify.php:336, careers-industry-core/inc/reviews/change.php:661-670.
- `cic_rev_change_write`, **question, open** (`rev-change-write-transaction-unchecked`, found batch 1 (Reviews)): `cic_rev_change_write` doesn't check that `START TRANSACTION` worked, and it counts an update that matched no row (0) as success. Its rekey updates also don't set `updated`.

  Each update is checked only for `false`. If the tables ever didn't support transactions, `ROLLBACK` would undo nothing. The four rekey updates set only `id` or `event_id`.

  Evidence: careers-industry-core/inc/reviews/change.php:691, careers-industry-core/inc/reviews/change.php:710-733.

### careers-industry-core/inc/reviews/events.php

- `cic_rev_event`, **comment-mismatch, open** (`rev-event-docblock-says-zoom-decoded`, found batch 1 (Reviews)): The docblock says the Event Zoom Link is decoded, but only `settings` is decoded; `zoom` comes back as it is stored.

  Evidence: careers-industry-core/inc/reviews/events.php:55, events.php:64.
- `cic_rev_front`, **comment-mismatch, open** (`rev-front-comment-lists-callers-that-do-not-call`, found batch 1 (Reviews)): The comment says the result is asked for by "the page data, the section scripts and the no-cache check", but only the page data (`ci_front_data`) calls it.

  The no-cache check in this file uses `cic_rev_requested` and `is_singular( 'ci_event' )`. No section script calls this PHP function, and `ci_front_data` is called once per request (careers-industry/inc/setup.php:135).

  Evidence: careers-industry-core/inc/reviews/events.php:294, events.php:193; careers-industry/inc/setup.php:135, setup.php:260.
- `cic_rev_requested`, **dead-code, open** (`rev-requested-live-check-always-true`, found batch 1 (Reviews)): The `cic_event_rev_live( $row )` check can never be false here.

  `cic_rev_page_row` only returns rows that are not an Event's (`cic_event_rev_event_id(...) === 0`), and `cic_event_rev_live` returns `true` for every such row.

  Evidence: careers-industry-core/inc/reviews/events.php:160, events.php:170; careers-industry-core/inc/events/booking.php:340-344.
- `cic_rev_requested`, **performance, open** (`rev-requested-not-cached`, found batch 1 (Reviews)): It is not cached, so a Review Event page runs the same query up to five times in one request.

  Each call reads the row again through `cic_rev_page_row` and `cic_rev_event`. It is called by three `template_redirect` closures, the `document_title_parts` filter and `cic_rev_front`.

  Evidence: careers-industry-core/inc/reviews/events.php:159-160, events.php:176, events.php:193, events.php:206, events.php:230, events.php:291.
- `cic_rev_slug`, **question, open** (`rev-slug-non-latin-percent-codes`, found batch 1 (Reviews)): Unconfirmed: a title with non-Latin letters keeps `sanitize_title`'s percent codes (like `%e4%b8%ad`), and the rewrite rule only matches `[a-z0-9-]+`, so that Review Event's address might never be reached.

  The 119-byte cut can also split a percent code in half. This has not been tried on a running site.

  Evidence: careers-industry-core/inc/reviews/events.php:33, events.php:128.

### careers-industry-core/inc/reviews/lifecycle.php

- `cic_rev_cancel_event`, **comment-mismatch, open** (`rev-cancel-event-docblock-says-busy-only`, found batch 1 (Reviews)): `cic_rev_cancel_event`'s docblock says it "Returns false when the event was busy", but it returns false for any `WP_Error`, including `cic_rev_none` and `cic_rev_save`, and the admin action then reports each of them as busy.

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:110-116, careers-industry-core/inc/reviews/change.php:67-68, careers-industry-core/inc/reviews/admin.php:476-478.
- `cic_rev_shift`, **question, open** (`rev-shift-every-error-is-false`, found batch 1 (Reviews)): `cic_rev_shift` turns every `WP_Error` from the Session Change into `false`, so staff's Shift action reports every failure as "busy".

  This includes a clash or not-moved refusal that appeared after `cic_rev_shift_blocked` was checked outside the lock, and a failed save (`cic_rev_save`). The admin action checks `cic_rev_shift_blocked` first, so a rule refusal here needs a change to land between that check and the lock.

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:100-108, careers-industry-core/inc/reviews/admin.php:458-469.
- `cic_rev_takes_changes`, **comment-mismatch, open** (`rev-lifecycle-only-file-comparing-status-untrue`, found batch 1 (Reviews)): lifecycle.php's top comment says "Only this file compares a Review Event's status", but other files compare it too.

  For example: the `event_moved` plan in change.php (`'moved'`), `cic_rev_other_dates_pick` (`'active'`), admin.php (`'moved'`) and `events/booking.php` (`'moved'`).

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:4-5, careers-industry-core/inc/reviews/change.php:457, careers-industry-core/inc/reviews/reviewers.php:649, careers-industry-core/inc/reviews/admin.php:636, careers-industry-core/inc/events/booking.php:180.

### careers-industry-core/inc/reviews/notify.php

- `cic_rev_ics`, **bug, open** (`rev-ics-empty-reviewer-attendee`, found batch 1 (Reviews)): The Reviewer's ATTENDEE line is always written, even when the Reviewer has no working email, which gives `...:mailto:` with no address in the invite.

  `cic_rev_mail_ctx` sets `rv.email` to `''` when neither the sign-up's email nor the account's is an email, and `cic_rev_ics` adds the Reviewer's ATTENDEE line without checking it. The student's invite still carries it. An empty address after `mailto:` is not a valid iCalendar address.

  Evidence: careers-industry-core/inc/reviews/notify.php:522,572-579,593.
- `cic_rev_remind`, **comment-mismatch, open** (`rev-daily-lock-comment-reason-wrong`, found batch 1 (Reviews)): The comment on the `rev_daily` lock says an overlapping run would send each Reviewer a partial schedule. But each Reviewer is claimed (`scheduled` 0 to 1) before their list is read, so only one run ever sends a given Reviewer's schedule, even without the lock.

  Only the run whose `UPDATE ... SET scheduled = 1 WHERE ... scheduled = 0` changes the row goes on to read that Reviewer's booked sessions and send. Student reminders are claimed the same way. The lock still saves duplicate work, but the reason the comment gives does not hold.

  Evidence: careers-industry-core/inc/reviews/notify.php:702-705,766-772.
- `cic_rev_remind_run`, **text-mismatch, open** (`rev-reminders-setting-label-omits-reviews`, found batch 1 (Reviews)): The "Event reminders" setting ("Email people the day before an event they signed up for") also turns off the students' Portfolio review reminders and the Reviewers' schedules, but its label says nothing about Portfolio reviews.

  `cic_rev_remind_run` returns at once when `cic_acct_opts()['reminders']` is empty. The Session Survey and its reminder (`cic_rev_survey_tick`) do not read the setting.

  Evidence: careers-industry-core/inc/reviews/notify.php:716-718; careers-industry-core/inc/accounts/admin.php:895; careers-industry-core/inc/reviews/survey.php:227-231.
- `cic_rev_remind_run`, **text-mismatch, open** (`rev-student-reminder-can-be-two-days-early`, found batch 1 (Reviews)): When a Review Event's booking closes more than 24 hours before it starts, a student's reminder can go out up to 36 hours ahead, two calendar days early, but the email says "Your portfolio review is tomorrow".

  `cic_rev_timing`'s `remind` is `now >= min( close, start - 86400 )`, so with `close_hours` over 24 (staff can set up to 168) it is true from close. The query then takes every booked session starting within `CIC_REV_REMIND_AHEAD` (36 hours), and the hourly run sends as soon as a session enters that window. Example: with `close_hours` 48, a 9 am Monday review is reminded at about 9 pm on Saturday. With the default `close_hours` of 24, the reminder waits until 24 hours before the event starts.

  Evidence: careers-industry-core/inc/reviews/notify.php:257-260,691,724,731; careers-industry-core/inc/reviews/lifecycle.php:36; careers-industry-core/inc/reviews/admin.php:36; careers-industry-core/inc/reviews/events.php:50.
- `cic_rev_zoom_set`, **bug, open** (`rev-zoom-set-drops-change-result`, found batch 1 (Reviews)): `cic_rev_zoom_set` drops what `cic_rev_change` returns, so when the Review Event is busy (or the change fails) the new Event Zoom Link is not saved and nobody is emailed, but `cic_rev_do_settings` still tells staff "Saved."

  `cic_rev_change` returns a `WP_Error` (`cic_rev_busy` 503, `cic_rev_save` 500 and others) and changes nothing. `cic_rev_zoom_set` returns `void`. `cic_rev_do_settings` calls it after saving the other settings and always returns `[ true, 'Saved.' ]`. (A link that is not `https` is also dropped without a word inside `cic_rev_zoom_set`, but `cic_rev_do_settings` refuses such a link with an error before it gets there, so only the test route reaches that case.)

  Evidence: careers-industry-core/inc/reviews/notify.php:828-841; careers-industry-core/inc/reviews/admin.php:225-231,275-277; careers-industry-core/inc/reviews/change.php:39-51.

### careers-industry-core/inc/reviews/rest.php

- `cic_rev_rest_live`, **comment-mismatch, open** (`rev-rest-live-comment-omits-password`, found batch 1 (Reviews)): `cic_rev_rest_live`'s comment lists the conditions as Published, not Cancelled and not in the Trash, but `cic_event_rev_live` also refuses an Event that has a password.

  Evidence: careers-industry-core/inc/reviews/rest.php:84-86, careers-industry-core/inc/events/booking.php:349.
- `cic_rev_rest_live`, **question, open** (`rev-rest-live-not-on-four-change-routes`, found batch 1 (Reviews)): `cic_rev_rest_live`'s comment says a route that books or changes something answers as if the Review Event did not exist when its Event isn't live (B7). Four change routes don't call it: DELETE `reviewer/<rid>`, DELETE `session/<sid>`, DELETE `waitlist` and POST `reviewer/<rid>/terms`.

  DELETE `reviewer/<rid>` withdraws (through `cic_rev_withdraw` → `reviewer_withdrew`), and DELETE `session/<sid>` cancels (through `cic_rev_cancel`). Neither checks B7 on the way. Letting people cancel or withdraw while an Event is unpublished may be on purpose, but no comment says so. POST `waitlist` is covered inside `cic_rev_wait_join` (`cic_rev_is_bookable`), though it answers 400 `Booking for this event isn’t open.` rather than 404. The two GET routes only read, so the comment doesn't cover them.

  Evidence: careers-industry-core/inc/reviews/rest.php:83-91, careers-industry-core/inc/reviews/rest.php:139-155, careers-industry-core/inc/reviews/rest.php:266-277, careers-industry-core/inc/reviews/rest.php:311-328, careers-industry-core/inc/reviews/rest.php:333-353.

### careers-industry-core/inc/reviews/reviewers.php

- `cic_rev_copy_slots`, **question, open** (`rev-copy-slots-declined-reviewer-can-copy`, found batch 1 (Reviews)): A declined or withdrawn Reviewer with an account can copy their sign-up to the Series' other dates. At any date where `approve_all` is off, the copy is approved at once.

  Neither `cic_rev_reviewer_can` nor `cic_rev_copy_slots` checks the original sign-up's status. `cic_rev_signup` approves an account that passes `cic_rev_account_ok` whenever that date's `approve_all` is empty. The same person could also sign up at each date through the form and be approved the same way, so this may be acceptable: staff's decline applies to one Review Event only.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:740-781, careers-industry-core/inc/reviews/reviewers.php:192, careers-industry-core/inc/reviews/reviewers.php:428.
- `cic_rev_event_offered`, **dead-code, open** (`rev-event-offered-never-called`, found batch 1 (Reviews)): `cic_rev_event_offered` is never called. The only other mention is a `dev/checks.php` check that `cic_rev_viewer_data` does not call it.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:297-303, dev/checks.php:2587.
- `cic_rev_mine`, **security, open** (`rev-mine-shows-unverified-email-signups`, found batch 1 (Reviews)): `cic_rev_mine` finds sign-ups by the account's email even when that email isn't verified, and returns the sign-up's card, email and status. This tells an unverified account whether that address signed up as a Reviewer.

  `cic_rev_signups_of` matches `user_id` OR `email`. `cic_rev_claim` refuses an unverified email (its comment says "An unverified email gains nothing"), but `cic_rev_mine` still returns `cic_rev_manage_view( $r, false )`: name, title, org, bio, areas, mode, room, email, status and public. It runs for any signed-in visitor of `GET /ci/v1/reviews/<slug>` (through `cic_rev_viewer_data`). `cic_email_verified` is false only for an external account (`cic_ext`) whose address hasn't been confirmed. Such an account, opened with someone else's address, learns whether that address signed up and with what profile. S17's single answer for every duplicate exists to stop exactly this.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:331-342, careers-industry-core/inc/reviews/reviewers.php:345-352, careers-industry-core/inc/reviews/reviewers.php:377-386, careers-industry-core/inc/reviews/reviewers.php:153, careers-industry-core/inc/accounts/manage.php:28-37.
- `cic_rev_reviewer_can`, **question, open** (`rev-reviewer-can-claims-on-permission-check`, found batch 1 (Reviews)): `cic_rev_reviewer_can` is a permission check, and it runs even for GET requests, but it can write to the database: through `cic_rev_claim` it links an unclaimed sign-up to the signed-in account and blanks its token.

  It is the `permission_callback`, through `cic_rev_rest_can` and `cic_rev_rest_session_can`, of `GET /ci/v1/reviews/reviewer/(?P<rid>\d+)` and the other sign-up and session routes. It is surprising for a permission check to change who owns a row and switch off the private link. `cic_rev_mine` and `cic_rev_reviewing` also claim when they only read.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:428, careers-industry-core/inc/reviews/reviewers.php:348-370, careers-industry-core/inc/reviews/rest.php:109.
- `cic_rev_reviewing`, **security, open** (`rev-reviewing-lists-unverified-email-signups`, found batch 1 (Reviews)): `cic_rev_reviewing` lists every sign-up made with the account's email, verified or not, with its Review Event, status and number of times. Only `sessions` are held back until the sign-up is claimed.

  This is the same issue as in `cic_rev_mine`. The Portfolio reviews tab (`cic_account_tabs`, `cic_me_data`) asks for it only for an account that passes `cic_rev_account_ok`. So an approved external account whose address is unconfirmed sees the Reviewer sign-ups made with that address.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:784-820, careers-industry-core/inc/reviews/reviewers.php:101-110, careers-industry-core/inc/accounts/rest.php:77, careers-industry-core/inc/accounts/rest.php:159.
- `cic_rev_set_profile`, **bug, open** (`rev-patch-reviewer-times-saved-before-profile-error`, found batch 1 (Reviews)): When one `PATCH /ci/v1/reviews/reviewer/<rid>` carries both `slots` and profile fields, the route saves the times first. A profile error then comes back after the times are already saved, and the answer doesn't say so.

  The problem is in the route callback in `rest.php`, which is not a function of its own, so the note is attached to the profile save. `cic_rev_set_profile` itself says "Your details were saved, but…" when only its mode change fails. The route has no such message for the times.

  Evidence: careers-industry-core/inc/reviews/rest.php:123-135, careers-industry-core/inc/reviews/reviewers.php:623-625.
- `cic_rev_set_profile`, **bug, open** (`rev-set-profile-removed-areas-block-save`, found batch 1 (Reviews)): `cic_rev_set_profile` re-checks the whole profile against today's Expertise Areas. A Reviewer whose areas were all removed from the list can't save any change, not even a name fix, until they pick a current area.

  Fields not sent are filled from the saved row (`array_intersect_key( $in, $now ) + $now`). `cic_rev_reviewer_clean` keeps only areas that are in `cic_rev_areas()`, and having none left gives the error `Choose at least one area.`

  Evidence: careers-industry-core/inc/reviews/reviewers.php:583-596, careers-industry-core/inc/reviews/reviewers.php:39, careers-industry-core/inc/reviews/reviewers.php:57-59.
- `cic_rev_set_slots`, **question, open** (`rev-set-slots-declined-reviewer-can-save`, found batch 1 (Reviews)): A declined or withdrawn Reviewer with an account can still save their times: `cic_rev_reviewer_can` lets the owner through whatever the sign-up's status, and `cic_rev_set_slots` doesn't check it either.

  Only the token path checks the status (`cic_rev_token_live`). Students can't book such a Reviewer, because the lists use `cic_rev_approved`. But the save still fires `cic_rev_slots_added`, which can email the waitlist when other approved Reviewers have open times.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:428, careers-industry-core/inc/reviews/reviewers.php:524-569, careers-industry-core/inc/reviews/rest.php:115-128.
- `cic_rev_signup`, **question, open** (`rev-received-email-has-no-manage-link`, found batch 1 (Reviews)): The `rev_reviewer_received` email has no manage link, even though a pending no-account sign-up's private link already works.

  `cic_rev_signup` gives a no-account sign-up its token at once, and `cic_rev_token_live` accepts `pending` as well as `approved`, so the Reviewer could already choose times (`PATCH /ci/v1/reviews/reviewer/<rid>`). The received email's body and vars carry only `event_url`, so the first link they get is in `rev_reviewer_approved`. Is waiting for approval meant?

  Evidence: careers-industry-core/inc/reviews/reviewers.php:211, careers-industry-core/inc/reviews/reviewers.php:122-124, careers-industry-core/inc/reviews/notify.php:12-35, careers-industry-core/inc/reviews/reviewers.php:929-935.
- `cic_rev_signup`, **dead-code, open** (`rev-reviewer-added-action-has-no-listener`, found batch 1 (Reviews)): `cic_rev_signup` fires the `cic_rev_reviewer_added` action, but nothing in the repository listens to it. So a sign-up made with an account gets no email, and staff get no email about any new sign-up.

  The only email at sign-up is `rev_reviewer_received`, and the sign-up route queues it only when `! $uid` (no account). A person with an account who signs up and is left `pending` (because the Review Event's `approve_all` is on, or the account doesn't pass `cic_rev_account_ok`) hears nothing until staff decide. `git grep cic_rev_reviewer_added` finds only the `do_action`.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:226, careers-industry-core/inc/reviews/reviewers.php:929-935.
- `cic_rev_token_live`, **text-mismatch, open** (`rev-approved-email-link-lifetime-wrong`, found batch 1 (Reviews)): The `rev_reviewer_approved` email says the link "works until the event", but a no-account Reviewer's link works until 14 days after the Review Event ends.

  `cic_rev_token_live` allows `$now <= $ends + CIC_REV_PORTFOLIO_DAYS * DAY_IN_SECONDS` (14 days). `$ends` is the event's end, or its last Slot's end (`cic_rev_token_ends`). For an account holder the manage link is the plain page address, which never stops working.

  Evidence: careers-industry-core/inc/reviews/notify.php:44, careers-industry-core/inc/reviews/reviewers.php:122-124, careers-industry-core/inc/reviews/sessions.php:402.

### careers-industry-core/inc/reviews/sessions.php

- `cic_rev_reviewer_sessions`, **comment-mismatch, open** (`rev-reviewer-sessions-phpcs-ignore-misplaced`, found batch 1 (Reviews)): The `phpcs:ignore` for the direct database query is four lines above the query, on the `if` that comes before it.

  Evidence: careers-industry-core/inc/reviews/sessions.php:568-572.
- `cic_rev_reviewer_sessions`, **bug, open** (`rev-reviewer-sessions-portfolio-link-skips-route-checks`, found batch 1 (Reviews)): A Reviewer with an account is shown a portfolio link without the checks the file route makes (sign-up `approved`, `cic_rev_account_ok`), so the link can be refused.

  Here the link only needs the session to share its PDF (`cic_rev_portfolio_open`) and the account's terms to be agreed. The `cic_file_can_view` filter uses `cic_rev_can_view_portfolio`, which also needs `r.status = 'approved'` and `cic_rev_account_ok( $viewer )`.

  Evidence: careers-industry-core/inc/reviews/sessions.php:580-583, sessions.php:430-438, sessions.php:447-454.
- `cic_rev_session_update`, **question, open** (`rev-session-update-outside-lock`, found batch 1 (Reviews)): Changing what a student shares writes to the sessions table outside the event's lock, and returns `true` whatever the update did.

  The docblock of `cic_rev_with_event` calls it "the one lock every change to a Review Event, its Reviewers' times or its sessions takes". This update touches no time or status, so going without the lock may be on purpose. `$wpdb->update`'s result is not checked either.

  Evidence: careers-industry-core/inc/reviews/sessions.php:249-260; careers-industry-core/inc/reviews/change.php:36-37.

### careers-industry-core/inc/reviews/survey.php

- `cic_rev_survey_tick`, **question, open** (`rev-survey-tick-skipped-rows-block-limit`, found batch 1 (Reviews)): The first survey query takes at most 500 rows, lowest ID first, and rows skipped without a claim stay `survey = 0` forever. Example: a booked session at a cancelled event (the event cancel leaves past sessions `booked`). If more than 500 of these pile up, sessions that are due would never be surveyed.

  Rows at a cancelled or missing event are `continue`d before the claim, so they are read again every hour and keep their place at the front of `ORDER BY id LIMIT 500`. `event_cancelled` only cancels sessions still to come, so a session that ended less than an hour before the cancel stays `booked` with `survey = 0`. Rows whose real end is later than the 5-minute bound are only skipped for a while.

  Evidence: careers-industry-core/inc/reviews/survey.php:236-242; careers-industry-core/inc/reviews/change.php:638-652.
- `cic_rev_survey_value`, **bug, open** (`rev-survey-short-answer-byte-cut`, found batch 1 (Reviews)): A `short` answer is cut with byte-based `substr( $v, 0, 300 )`, which can split a multibyte character; use `mb_substr` as the long-answer branch does.

  On the site's utf8mb4 tables, `$wpdb->insert` refuses a value with invalid UTF-8 (its charset check strips the broken bytes, sees the value changed and returns false). `cic_rev_survey_save` does not check its inserts, so that answer would be lost while the person is told their answers were sent. The Expo Survey uses the same function (`cic_expo_survey_save`), so its short answers are cut the same way.

  Evidence: careers-industry-core/inc/reviews/survey.php:318-320,390-401; careers-industry-core/inc/expo/survey.php:653.

### careers-industry/assets/js/sections/event-pages.js

- `revRows`, **security, open** (`event-pages-rev-label-not-escaped`, found pilot (Events)): The button's `aria-label` takes `A.revLabel()` with its tags stripped but not escaped, so a label staff change to hold a `"` ends the attribute early and the rest of the label becomes attributes of the link (for example `x" onfocus="…`).

  `T` passes changed wording whose default has no markup through `plain`, which escapes only `<` and `>` (site.js:80, 87), and the server's `ci_text_plain` strips tags and decodes entities but keeps quotes (site-text.php:114-120). `evDetails` in site.js escapes the same label (`esc(... lab.replace(/<[^>]*>/g, ''))`, site.js:809), but `revRows` does not. Only people who can change the site's text can set it, so the risk is small. Wrapping the stripped label in `esc` would match `evDetails`.

  Evidence: careers-industry/assets/js/sections/event-pages.js:40; careers-industry/assets/js/site.js:80, 87, 801-804, 809; careers-industry/inc/site-text.php:114-120.
- `revRows`, **dead-code, open** (`event-pages-rev-rows-empty-branch-unused`, found pilot (Events)): The empty-list branch (`if (!list.length) return evRows([])`) never runs, because its only caller, the `reviews.dates` section, calls `revRows` only when `revs.length` is non-zero.

  Evidence: careers-industry/assets/js/sections/event-pages.js:36, 64.

### careers-industry/assets/js/sections/events.js

- `evSubscribe`, **bug, open** (`events-subscribe-webcal-swap-case-sensitive`, found pilot (Events)): The scheme check ignores case (`/^https?:\/\//i`) but the `webcal://` swap does not (`/^https?:\/\//`), so an address starting `HTTPS://` would get a Subscribe link that still points to `HTTPS://`.

  This does not happen today: the address comes from `cic_event_cal_url()` through `home_url()`, which gives a lowercase scheme. It only matters if the address ever comes from elsewhere. Adding `i` to the swap's pattern would fix it.

  Evidence: careers-industry/assets/js/sections/events.js:25-26; careers-industry-core/inc/events/calendar.php:131-133.

### careers-industry/inc/event-page.php

- `ci_event_default_img`, **question, open** (`event-default-img-ignores-earlier-filters`, found pilot (Events)): The theme's `cic_event_default_img` filter callback ignores the `$img` it is given and always returns the theme's picture, so a default picture chosen by a filter at an earlier priority is silently overridden: is that intended?

  The plugin always starts the filter with `''`, so nothing breaks today. Returning `$img` when it is not empty would let other filters choose a picture.

  Evidence: careers-industry/inc/event-page.php:97-104; careers-industry-core/inc/events/store.php:112; careers-industry-core/inc/events.php:73.

## Intended (kept on purpose)

None.

## Fixed

None.
