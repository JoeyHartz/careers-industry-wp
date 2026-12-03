# Code notes

Possible bugs, comments or words that disagree with the code, dead code and other findings, from `docs/site/src/data/code-notes.json`. By status, then file. This list holds no hashes: to see which notes the code has changed under since they were written, run `cd docs/site && npm run index && npm run coverage`.

## Open

### careers-industry-core/inc/emails.php

- `cic_notify_to`, **comment-mismatch, open** (`notify-to-docblock-omits-expo`, found batch 2 (Expo)): `cic_notify_to`'s docblock lists only the keys accounts, submissions and reviews, but the code also passes 'expo', and Settings › Email has an Illinois Design Expo field for it.

  Found while checking review.php and notify.php. The code works, and only the comment is out of date.

  Evidence: The docblock of cic_notify_to in careers-industry-core/inc/emails.php names accounts, submissions and reviews. The Who gets notified loop in emails.php (around lines 230 and 322) has 'expo' => [ 'Illinois Design Expo', ... ]. cic_notify_to( 'expo' ) is called in review.php (cic_expo_review_kept_alert), notify.php, program.php and myexpo.php.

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

### careers-industry-core/inc/expo/admin.php

- `cic_expo_admin_regs`, **dead-code, open** (`expo-admin-regs-entries-unused`, found batch 2 (Expo)): `$entries = null;` is set and never read.

  Evidence: careers-industry-core/inc/expo/admin.php:1707, in cic_expo_admin_regs; no later use of $entries in the function.
- `cic_expo_do_item_cancel`, **bug, open** (`expo-item-cancel-twice-reports-success`, found batch 2 (Expo)): Cancelling an item that is already cancelled reports success. `$it` is read before the cancel, and `cic_expo_item_cancel` returns early for a cancelled item. The status check after it passes, so staff see "Cancelled …" though nothing happened.

  The emailing clause is not added, because the status was already 'cancelled'.

  Evidence: careers-industry-core/inc/expo/admin.php:1263-1267: cic_expo_item_cancel(...); the re-read status === 'cancelled' returns [ true, 'Cancelled ' ... ]; the emailing text is added only when $it['status'] was published.
- `cic_expo_do_pay`, **question, open** (`expo-pay-table-editable-when-cancelled`, found batch 2 (Expo)): `cic_expo_do_pay` and `cic_expo_do_table` have no closed check, and their forms are drawn whatever the Expo's state. So payment and table labels can be changed on a Cancelled Expo too. The notice saying they can still be changed is shown only for an Expo that is over, not for a cancelled one. Is that intended?

  Evidence: careers-industry-core/inc/expo/admin.php:532-565 (do_pay and do_table, no cic_expo_is_closed), 989-999 (notice only when over), 1717-1737 (pay and table forms drawn unconditionally).
- `cic_expo_do_save`, **comment-mismatch, open** (`expo-admin-header-names-one-email`, found batch 2 (Expo)): The file's header comment says the one email started here is the attendee-moved mail. `cic_expo_do_save` also starts the Program Item moved mail (`cic_expo_items_moved_mail`), and through `cic_expo_review_follow` it sends Review Event moved invites.

  Evidence: careers-industry-core/inc/expo/admin.php:7-9 (header comment), 362-365 (calls cic_expo_items_moved_mail), 374-376 (calls cic_expo_review_follow).

### careers-industry-core/inc/expo/attendees.php

- `cic_expo_students_viewer`, **text-mismatch, open** (`expo-students-cancelled-says-30-days`, found batch 2 (Expo)): For a Cancelled Expo, anyone signed in who isn't staff gets `cic_expo_dir_over`. That code's message says students are shown until 30 days after the Expo, which is not why the list is hidden.

  On a cancelled Expo's page, every signed-in non-student who isn't staff (an Exhibitor's member, attending faculty or alumni, or anyone else, because this check comes before the who-may-look check) reads a sentence about the 30-day window, not about the cancellation.

  Evidence: cic_expo_students_viewer returns cic_expo_dir_over when cic_expo_students_over( end_ts, time(), status ) is true, which rules.php makes true for status 'cancelled'. This check runs before the Exhibitor and attending faculty/alum check. cic_expo_students_message gives 'Attending students are shown until 30 days after the Expo.' for that code. cic_expo_pick_current (rules.php) can make a cancelled Expo current (cancelled_from 'published'). In expo-live.js, attInner hides the box only for cic_expo_dir_not_yours and cic_expo_dir_signin, and otherwise prints ATT.err.message.

### careers-industry-core/inc/expo/day.php

- `cic_expo_day_before_for`, **text-mismatch, open** (`expo-day-before-recipients-promise-more`, found batch 2 (Expo)): The `expo_day_before` definition tells staff each presenter and accepted Panelist gets the email at 9:00. Presenters and Panelists with no account who aren't Representatives get nothing, and the email goes at the first hourly run after 9:00.

  The Settings › Email recipients line staff read promises more than the code sends. A presenter row with no `user_id` is never matched to an account by its address in `cic_expo_people`, so even someone whose account uses that address gets nothing unless they are also an Expo Attendee or a Representative.

  Evidence: careers-industry-core/inc/expo/notify.php:914 (the definition's `to`) against careers-industry-core/inc/expo/day.php:485-490 (null for anyone who is neither an account attending or presenting nor a Representative with a link). cic_expo_day_before_send runs only from cic_expo_hourly_tick (survey.php:970), a WordPress 'hourly' cron event (survey.php:992).
- `cic_expo_day_before_send`, **bug, open** (`expo-day-before-claimed-before-queue`, found batch 2 (Expo)): The milestone is claimed before any email is queued and the return value of `cic_email_queue` is ignored, so a failed queue insert, or a run that stops partway, leaves people without the email for good while the log counts them as sent.

  `settings.day_before_sent` is committed before the loop, so the hourly job never retries anyone. The day-before send doesn't use the `$inside` path the survey uses, so the Q5 promise in the claim's comment doesn't hold for this milestone.

  Evidence: careers-industry-core/inc/expo/day.php:500-505 claims day_before_sent through cic_expo_milestone_claim with no $inside; day.php:525-526 calls cic_email_queue and increments $n without checking it. reps.php:123 checks the same call for false. cic_expo_milestone_claim's doc comment (survey.php:262-266) says the claim and the emails it queues are one transaction 'so a milestone is never claimed with its emails unqueued (Q5)', and cic_expo_survey_send passes its emails as $inside (survey.php:446).

### careers-industry-core/inc/expo/expos.php

- `cic_expo_package_delete`, **comment-mismatch, open** (`expo-package-delete-docblock-says-deactivates`, found batch 2 (Expo)): The docblock says a package in use 'is deactivated instead', but the function only returns false and deactivates nothing.

  Evidence: careers-industry-core/inc/expo/expos.php:272 comment; expos.php:287-289 returns false when any registration uses it; admin.php:491 cic_expo_do_package_delete tells staff 'Untick Active to stop offering it.'

### careers-industry-core/inc/expo/myexpo.php

- `cic_expo_member_reg`, **question, open** (`expo-pending-member-counts-as-exhibitor`, found batch 2 (Expo)): An approved Member of an organization whose Table Registration is only pending, or waiting on a withdrawal, counts as an `exhibitor_member`. That makes them taking part: they see My Expo and the program times, and they see Schedule Entries for the audience labelled 'Exhibitors'. CONTEXT.md says an Exhibitor needs a confirmed registration, and the code's other 'exhibitors' rule (`cic_expo_show_match`, through `cic_expo_is_exhibitor`) also asks for confirmed.

  The constant's comment says "pending is enough", so this may be intended; the question is whether the Exhibitors-only entries should show before staff confirm. `cic_expo_people` (day.php) counts the same pending Members as members.

  Evidence: careers-industry-core/inc/expo/myexpo.php:15 (CIC_EXPO_MEMBER_STATUSES = [ 'pending', 'confirmed', 'withdraw_req' ]), 30-37 (cic_expo_member_reg), 98 (exhibitor_member => null !== $reg, ORed into taking_part); rules.php:619-637 (cic_expo_entry_visible shows 'exhibitors' entries on exhibitor_member); schedule.php cic_expo_audience_label shows that audience as 'Exhibitors'; registrations.php:566-574 (cic_expo_is_exhibitor counts only 'confirmed').
- `cic_expo_promote_locked`, **bug, open** (`expo-promote-update-unchecked`, found batch 2 (Expo)): The waitlist row's update to 'place' is not checked: a failed write still counts the place as taken and returns the person, who is then emailed `expo_place_promoted`.

  Evidence: careers-industry-core/inc/expo/myexpo.php:287-290 ($wpdb->update result ignored, then cic_expo_front_bust, $out[] = $who, ++$taken); cic_expo_places_from_choices does the same at myexpo.php:317-322.
- `cic_expo_release_stale`, **comment-mismatch, open** (`expo-release-stale-comment-past`, found batch 2 (Expo)): The comment says the current Expo can be cancelled or past and nothing opens up there, but the guard checks only status 'published'; a published Expo whose day has ended is still current (until staff mark it past) and is still released and promoted into.

  Evidence: careers-industry-core/inc/expo/myexpo.php:544-545 (if ( ! $expo || 'published' !== $expo['status'] ) with the comment "the current Expo can be cancelled or past (R17)"); rules.php:43 ("a published Expo whose day has ended counts as past" but keeps status published); grep finds no code that sets an Expo's status to 'past' by itself: it is one of the statuses staff choose (expos.php:10, admin.php:119).
- `cic_expo_release_try`, **bug, open** (`expo-erase-releases-past-expos`, found batch 2 (Expo)): Erasing a person (with `$force`) releases their choices at every Expo they have choices at, past and cancelled ones included, and promotes and emails the waitlist there with no check of the Expo's status.

  Evidence: careers-industry-core/inc/expo/program.php:450-466 (cic_expo_erase_person calls cic_expo_release_try( $expo_id, $uid, true ) for each Expo with choices); careers-industry-core/inc/expo/myexpo.php:500-534 (no status or date check; promotes via cic_expo_promote_locked and sends expo_place_promoted).
- `cic_expo_unchoose`, **bug, open** (`expo-unchoose-no-over-check`, found batch 2 (Expo)): Removing a Program Item from My Expo never checks the Expo's status or date. After the Expo is over or cancelled, a late DELETE to `ci/v1/expo/choose` still removes the choice, which changes the report's counts, and removing a Workshop Place still promotes the next in line and emails them `expo_place_promoted` ("a place opened up").

  `cic_expo_choose` refuses with `cic_expo_over` unless the Expo is published and not over, and so does `cic_expo_attend_cancel`, but `cic_expo_unchoose` has no matching guard. After the day, or once it is cancelled from published, the current Expo is still that one, and `cic_expo_cancel` doesn't cancel its Program Items. `cic_expo_promote_locked` checks only that the item is published and has a capacity, and `cic_expo_place_mail` doesn't check the Expo's state. Only expo-live.js stops it in the browser: `itemButton` returns '' and the My Expo remove link is hidden when `isPast(expo())`.

  Evidence: careers-industry-core/inc/expo/myexpo.php:443-485 (no status or end check before cic_expo_locked), 344-347 (cic_expo_choose's check), 261-293 (cic_expo_promote_locked checks only the item), 544-545 (cic_expo_release_stale guards against exactly this); rest.php:454-476 (DELETE /ci/v1/expo/choose uses cic_expo_current()); rules.php:21-50 (cic_expo_pick_current can return a past or cancelled Expo); day.php:148-178 (cancelling an Expo leaves its Program Items published); day.php cic_expo_report counts 'chosen' and 'place' choices per item.
- `cic_expo_viewer`, **dead-code, open** (`expo-viewer-never-called`, found batch 2 (Expo)): Nothing in the repository calls `cic_expo_viewer`; its would-be callers use `cic_expo_who()['viewer']` directly.

  Evidence: careers-industry-core/inc/expo/myexpo.php:118-120; grep for cic_expo_viewer across careers-industry-core, careers-industry, dev and tests finds only the definition.

### careers-industry-core/inc/expo/notify.php

- `cic_expo_page`, **bug, open** (`expo-page-fallback-not-published-checked`, found batch 2 (Expo)): The fallback page lookup doesn't check that the page is published, so emails and links can point to a draft or private Expo page.

  WordPress's `get_page_by_path` matches on `post_name` and `post_type` only, so it returns a page of any status. A draft page at that path would be handed out as `{expo_url}`, a Representative's link and the Panel invitation links, and the callers' 'the Expo page isn't published' guards would pass. `cic_expo_my_page_url` falls back to `cic_expo_page_url`, so it inherits this.

  Evidence: careers-industry-core/inc/expo/notify.php:436-437 falls back to get_page_by_path('events/illinois-design-expo') with no post_status check. cic_expo_my_page_url (notify.php:457-458) does check it. Callers treat '' as 'not published' (admin.php:1311, 1324; program.php:1057, 1080).

### careers-industry-core/inc/expo/pitches.php

- `cic_expo_pitch_act`, **bug, open** (`expo-pitch-act-status-update-unchecked`, found batch 2 (Expo)): The status update is unchecked: on a failed write the log line and the pitcher's email (e.g. `expo_pitch_approved`) still go out, and an approval's draft item stays with the pitch's `item_id` unset.

  Evidence: careers-industry-core/inc/expo/pitches.php:388 $wpdb->update( cic_expo_tables()['pitches'], $set, ... ) unchecked; pitches.php:389 returns the pitch read again (old status); pitches.php:404-416 log and cic_expo_pitch_mail run for any non-null, non-error result; the discard at 392-403 runs only on error or null.
- `cic_expo_pitch_act`, **question, open** (`expo-pitch-withdraw-after-close`, found batch 2 (Expo)): Nothing checks the Expo's state for a withdrawal: an owner can withdraw a waiting pitch after the Expo is over or cancelled, while staff can no longer act on pitches then.

  Probably harmless (it only marks the pitch declined with `(withdrawn)` and sends no email), but it changes a closed Expo's record, which staff's screen treats as read-only, and it shifts the after-Expo report's pitch counts (day.php counts withdrawn apart).

  Evidence: careers-industry-core/inc/expo/pitches.php:352-418 reads no Expo; the withdraw route (rest.php:386-405) checks only cic_expo_rest_my_pitch, i.e. that the pitch's Expo is cic_expo_current(), which an ended Published Expo stays (cic_expo_pick_current's latest past) until another is current. Staff's cic_expo_do_pitch refuses on cic_expo_is_closed (admin.php:1426-1428).
- `cic_expo_pitch_create`, **question, open** (`expo-pitch-create-attend-kept-on-refusal`, found batch 2 (Expo)): An alum not yet attending is signed up (with its confirmation email) before the lock; if the pitch is then refused under the lock, the sign-up stays.

  Possibly intended (attending is harmless), but the person asked to pitch, not to attend, and gets an attending confirmation for a pitch that was refused.

  Evidence: careers-industry-core/inc/expo/pitches.php:184-189 calls cic_expo_attend before cic_expo_locked; cic_expo_attend (attendees.php:99-101) sends expo_attend_confirmed after its own lock; pitches.php:194-201 can refuse under the lock (pitch_can again, or the 5-pitch cap in a race), and a busy lock or failed insert (pitches.php:223) also refuses. Nothing undoes the sign-up.
- `cic_expo_pitch_status_label`, **dead-code, open** (`expo-pitch-statuses-constant-unused`, found batch 2 (Expo)): The constant `CIC_EXPO_PITCH_STATUSES`, set beside the status labels, is never read anywhere.

  Evidence: careers-industry-core/inc/expo/pitches.php:16 const CIC_EXPO_PITCH_STATUSES = [...]; grep over the theme, plugin, dev, tests and tools (*.php, *.js) finds no other use. The statuses are written out in cic_expo_pitch_status_label (pitches.php:20-25) and rules.php cic_expo_pitch_next.
- `cic_expo_pitch_update`, **question, open** (`expo-pitch-resubmit-cancelled-expo`, found batch 2 (Expo)): Resubmitting accepts `pitch_can`'s 'closed', which also covers an Expo that isn't Published (e.g. cancelled); the lock checks only `end_ts`, so a pitcher can resubmit to a cancelled Expo, alerting staff, who can no longer act on it.

  Evidence: careers-industry-core/inc/expo/pitches.php:247-249 allows '' and 'closed'; pitches.php:68 'closed' includes 'published' !== $expo['status']; pitches.php:265 checks only time() > end_ts. The PATCH route's cic_expo_rest_my_pitch (rest.php:72-76) only needs the pitch's Expo to be the current one, which a cancelled Expo (cancelled_from published) is until its day ends. admin.php:135-137 cic_expo_is_closed is true for cancelled, and cic_expo_do_pitch refuses then (admin.php:1426-1428).
- `cic_expo_pitch_update`, **bug, open** (`expo-pitch-update-write-unchecked`, found batch 2 (Expo)): The `$wpdb->update` result is unchecked: a failed write returns the unchanged pitch as success, logs `expo_pitch_resubmit` and alerts staff.

  Evidence: careers-industry-core/inc/expo/pitches.php:271-286 $wpdb->update( ... ) with no check; pitches.php:287 returns cic_expo_pitch_get; pitches.php:290-293 log and cic_expo_pitch_alert on any non-error. dev/checks.php Q24 (e.g. line 2633) requires update checks for other writes such as cic_expo_save and cic_expo_package_save.

### careers-industry-core/inc/expo/program.php

- `cic_expo_copresenter_pitches`, **question, open** (`expo-copresenter-like-misses-escaped-slash`, found batch 2 (Expo)): The narrowing LIKE runs on the raw JSON column. `wp_json_encode` writes '/' as '\/', so an address with '/' in it (allowed in a local part) would never match, and would be neither exported nor erased.

  Rare in practice. The exact comparison afterwards is on the decoded values, so only the LIKE pre-filter is affected.

  Evidence: careers-industry-core/inc/expo/program.php:413; careers-industry-core/inc/expo/pitches.php:214 and 279 (co-presenters stored with wp_json_encode).
- `cic_expo_entry_when`, **bug, open** (`expo-entry-when-start-has-no-am-pm`, found batch 2 (Expo)): Only the end time gets am/pm. An entry from 11:00 am to 12:00 pm reads "11:00 – 12:00 pm" in the moved emails and the Workshop Place emails.

  When the start and the end fall on different sides of noon, the start reads as if it were in the same half of the day as the end. `cic_expo_place_mail` (myexpo.php) uses this too.

  Evidence: careers-industry-core/inc/expo/program.php:671 (wp_date 'g:i' for the start, 'g:i a' for the end); the expo_program_changed sample in careers-industry-core/inc/expo/notify.php:554 reads 'It was Thursday, April 22, 11:00 – 12:00 pm, Room 101.'
- `cic_expo_erase_person`, **comment-mismatch, open** (`expo-erase-person-daily-release-current-only`, found batch 2 (Expo)): The comment says that after an account deletion finds the Expo busy, 'the daily task releases what's left'. But `cic_expo_release_stale` only looks at the current, published Expo, so choices at any other Expo stay.

  With `$must`, a failed `cic_expo_release_try` alerts staff and moves on. The work under the lock that follows deletes pitches and people rows, but not choices. Choices (and Workshop Places) of a deleted account at an Expo that isn't the current published one are never released by the daily task.

  Evidence: careers-industry-core/inc/expo/program.php:464-465; careers-industry-core/inc/expo/myexpo.php:541-546 (cic_expo_release_stale returns unless cic_expo_current() is published).
- `cic_expo_format_label`, **dead-code, open** (`expo-item-statuses-constant-unused`, found batch 2 (Expo)): The constant `CIC_EXPO_ITEM_STATUSES` is defined but never read. Every status check writes the words out itself.

  Attached to `cic_expo_format_label`, the nearest unit, because constants are not units.

  Evidence: careers-industry-core/inc/expo/program.php:23; grep finds no other use in careers-industry, careers-industry-core, dev, tests or tools.
- `cic_expo_invite_apply`, **bug, open** (`expo-invite-apply-item-not-reread-under-lock`, found batch 2 (Expo)): Under the lock it reads the Expo and the person again, but not the item. A Panel cancelled between the first check and the lock still takes an accept or a decline, and a decline still alerts staff.

  The 'cancelled' check on `$item` runs before `cic_expo_locked`. Inside the closure, only `cic_expo_get( $expo['id'] )['status']` is checked again. `cic_expo_item_cancel` runs under the same lock, so the gap is between that check and getting the lock.

  Evidence: careers-industry-core/inc/expo/program.php:960-968, 1008-1019.
- `cic_expo_invite_send`, **bug, open** (`expo-panel-reminder-queue-failure-not-retried`, found batch 2 (Expo)): If a Panel reminder can't be queued, it still counts as sent and is never retried. The comment says the queue "says nothing back", but `cic_email_queue` returns false when it fails.

  With `$reminder`, `cic_expo_invite_send` calls `cic_email_queue` and returns true without checking the result (comment: 'queued: it says nothing back'). `cic_expo_invite_remind` sets `reminded` back to 0 only when `invite_send` returns false. So if the insert into the mail queue fails, the row stays `reminded = 1` and that invitation never gets its reminder. The comment is also wrong.

  Evidence: careers-industry-core/inc/expo/program.php:1066-1068, 1127-1131; careers-industry-core/inc/emails.php:160-166 (cic_email_queue returns cic_mailq_add's result, false when the insert fails).
- `cic_expo_item_cancel`, **bug, open** (`expo-item-cancel-status-update-unchecked`, found batch 2 (Expo)): The update that sets the status to cancelled isn't checked. If it fails, the entry and every choice are still deleted and the cancel emails still go, which leaves a published item with no entry.

  Under the lock, `$wpdb->update(... status => cancelled)` is followed by the two deletes and `return $to`, and the update's result is never read. The caller, `cic_expo_do_item_cancel`, reads the item again and tells staff the Expo is busy. By then the entry, Workshop Places and choices are gone, and people have been emailed that it is cancelled.

  Evidence: careers-industry-core/inc/expo/program.php:757-767, 771-773; careers-industry-core/inc/expo/admin.php:1263-1266.
- `cic_expo_item_save`, **bug, open** (`expo-item-save-entry-put-unchecked`, found batch 2 (Expo)): Publishing an item doesn't check what `cic_expo_entry_put` returns. A published item can be left with no Schedule Entry and no error, until the next save tries again.

  Inside the lock, when the item is published and has no entry, `cic_expo_entry_put` is called and the function returns `$id` either way. A failed insert leaves the item published but missing from the Expo Schedule, and staff are told it was saved.

  Evidence: careers-industry-core/inc/expo/program.php:209-223; careers-industry-core/inc/expo/schedule.php:230 (cic_expo_entry_put returns 0 on failure).
- `cic_expo_person_set_moderator`, **question, open** (`expo-moderator-any-status-busy-same-false`, found batch 2 (Expo)): Any Panelist row can be made moderator whatever its status, including one still invited or one who declined. A busy Expo also returns the same false as a wrong person.

  The only check is role in (panelist, moderator). A moderator who hasn't accepted is shown nowhere (`cic_expo_person_shown` needs accepted), so the public Program can end up with no visible moderator. When `cic_expo_locked` returns `cic_expo_busy`, `true === $ok` is false and staff see the wrong-person message.

  Evidence: careers-industry-core/inc/expo/program.php:539; careers-industry-core/inc/expo/admin.php:1540-1551 (Make moderator is offered on every Panelist row), 1359-1360 (false shows 'Only a Panel’s Panelists can moderate it.').

### careers-industry-core/inc/expo/registrations.php

- `cic_expo_reg_act`, **question, open** (`expo-reg-reopen-sends-no-email`, found batch 2 (Expo)): Reopening a declined or withdrawn Table Registration sends no email to the partner, unlike every other staff action here; the switch has no 'reopen' case.

  Evidence: careers-industry-core/inc/expo/registrations.php:428-450 (switch over confirm, decline, approve_withdraw, refuse_withdraw, withdraw); admin.php:503 ('reopen' => 'Reopened %s. It’s waiting for you to confirm it.').
- `cic_expo_reg_create`, **question, open** (`expo-reg-create-lock-uses-outer-expo`, found batch 2 (Expo)): The closure run under the lock decides with the `$expo` read before the lock (status, end, reg_close, early window), contrary to `cic_expo_locked`'s docblock that what runs under the lock reads the Expos again.

  Evidence: careers-industry-core/inc/expo/registrations.php:15-16 (cic_expo_locked docblock), 203-224 (the closure uses the outer $expo for cic_expo_can's close time and cic_expo_early_on); myexpo.php:344-347 (cic_expo_choose likewise checks the Expo only before the lock).
- `cic_expo_reg_set_pay`, **bug, open** (`expo-reg-set-pay-update-unchecked`, found batch 2 (Expo)): The payment update's result is not checked: a failed write still logs, emails `expo_reg_invoiced` or `expo_reg_paid`, and returns true.

  Also, every failure returns false, and admin.php:543-545 then shows "Someone else is changing this Expo right now" even when the registration row is gone.

  Evidence: careers-industry-core/inc/expo/registrations.php:471-479 ($wpdb->update result ignored, then cic_log, cic_expo_mail and return true); dev/checks.php:2636 (the Q24 check covers cic_expo_reg_update and cic_expo_reg_act but not this function).

### careers-industry-core/inc/expo/reps.php

- `cic_expo_rep_link`, **bug, open** (`expo-rep-link-plain-query-string`, found batch 2 (Expo)): The Representative link adds `?rep=...&t=...` as plain text. With plain permalinks, where the Expo page URL already has `?page_id=`, the link gets a second '?'.

  `cic_expo_invite_link` builds its link with `add_query_arg`, which picks ? or & as needed. `cic_expo_rep_link` joins the strings. This works with the live site's pretty permalinks. With plain permalinks, `rep` would be swallowed into `page_id` and the link would not work.

  Evidence: careers-industry-core/inc/expo/reps.php:39; compare careers-industry-core/inc/expo/program.php:859-866, which uses add_query_arg.

### careers-industry-core/inc/expo/rest.php

- `cic_expo_private`, **comment-mismatch, open** (`expo-rest-public-route-carries-people`, found batch 2 (Expo)): The file header says the public GET /expo route "carries no people", but its data names the Program's shown presenters and Panelists, with their organizations.

  This is the one route whose answer `cic_expo_private` doesn't mark `no-store, private`, so the note is attached here; the GET /expo closure is not a unit. The data holds no email addresses and no table labels, so the header likely means "no private details". As written, though, it isn't true.

  Evidence: careers-industry-core/inc/expo/rest.php:3: "The public one carries no people". GET /expo (rest.php:99-110) answers cic_expo_front(), and that function's docblock (expos.php:326-328) says "of people only the Program's shown presenters and Panelists by name and organization". The end-to-end test "GET /expo lists the published Workshop with its presenters, and no time or Space" (tests/e2e/specs/28-expo-program.spec.js:396) expects people with names and organizations.
- `cic_expo_rest_signed_in`, **comment-mismatch, open** (`expo-rest-signed-in-docblock-signed-links`, found batch 2 (Expo)): The docblock says the signed-in check is for "every route but GET /expo", and the file header says "these routes only ask that someone is signed in". In fact six signed-link routes use `__return_true`.

  Lines 5-6 of the header list the signed links as exceptions to taking IDs from the request, but the header never lists them as exceptions to signing in.

  Evidence: careers-industry-core/inc/expo/rest.php:30 ("Signed in: every route but GET /expo.") and rest.php:7. GET and POST of /expo/panel (484, 493), of /expo/survey (511, 519) and of /expo/optout (541, 549) have 'permission_callback' => '__return_true'.

### careers-industry-core/inc/expo/returns.php

- `cic_expo_return_send`, **question, open** (`expo-returns-fallback-leaves-mail`, found batch 2 (Expo)): Without transactions, the fallback deletes only the `wp_cic_expo_returns` rows it made. Emails already queued in `wp_cic_mailq` would stay if that table doesn't roll back either.

  This matters only when the tables don't support transactions (MyISAM, for example). In that case, a failure after some emails were queued would leave those emails to be sent while `returns_sent` stays unset. The failure could be one email that couldn't be queued, or `cic_expo_save` failing. A retry would then send them again.

  Evidence: careers-industry-core/inc/expo/returns.php:353-357: after ROLLBACK, if ( $made ) deletes only the returns rows, by ID (the comment says "for a table without transactions"). The mail queued by cic_email_queue (342, which inserts into wp_cic_mailq through cic_mailq_add in accounts/core.php:440) gets no matching clean-up.
- `cic_expo_return_send`, **comment-mismatch, open** (`expo-returns-header-says-after-lock`, found batch 2 (Expo)): The file header says the Return Invitation emails go through the mail queue after the lock. The code queues them inside the locked step, within the transaction.

  Evidence: careers-industry-core/inc/expo/returns.php:9: "the emails go through the mail queue after the lock". returns.php:339-347 calls cic_email_queue inside the cic_expo_locked closure, before cic_expo_save and COMMIT. The function's own docblock (271-275) and the dev/checks.php check Q5 (2813, "Return Invitations are queued under the lock") describe the code as it is.

### careers-industry-core/inc/expo/review.php

- `cic_expo_review_create`, **question, open** (`expo-review-create-cancelled-says-publish`, found batch 2 (Expo)): A Cancelled Expo whose day hasn't ended gets the refusal "Publish the Expo before creating its portfolio review.", which tells staff to publish a cancelled Expo, though a Cancelled Expo can't be published again.

  Minor: normal use never shows it. In `cic_expo_review_create`, any status other than 'published' gets 'This Expo is over.' only when the status is 'past' or `end_ts` has passed; every other status, 'cancelled' included, gets the publish message. `cic_expo_admin_review` (admin.php) draws the Create button only when `cic_expo_is_closed()` is false, which it isn't for 'cancelled', so only a hand-made request to `cic_expo_do_review_create` reaches the refusal. (Found from both sides: admin.php's `cic_expo_do_review_create` passes the message on unchanged.)

  Evidence: careers-industry-core/inc/expo/review.php, cic_expo_review_create (status checks); careers-industry-core/inc/expo/admin.php, cic_expo_admin_review (button drawn only for an open Published Expo) and cic_expo_do_review_create.

### careers-industry-core/inc/expo/rules.php

- `cic_expo_reg_clean`, **bug, open** (`expo-rep-email-not-capped`, found batch 2 (Expo)): A Representative's email is not capped at 190 characters, but the reps table's email column is varchar(190).

  An email over 190 characters that `is_email` accepts passes the form. WordPress's `$wpdb->insert` refuses a value longer than its column (its field-length check), and `cic_expo_reps_save` doesn't look at the result, so the registration saves while that Representative is silently left out: no row, no link, no email.

  Evidence: careers-industry-core/inc/expo/rules.php:196 checks only mb_strlen( $name ) > 190 || ! is_email( $email ); schema.php:98 reps email varchar(190); registrations.php cic_expo_reps_save inserts it with $wpdb->insert and never checks the result. The pitch co-presenter check at rules.php:710 does cap the email at 190, and dev/checks.php tests that ('pitch clean: a long co-presenter email is refused').
- `cic_expo_show_match`, **dead-code, open** (`expo-show-match-only-reference`, found batch 2 (Expo)): No plugin or theme code calls `cic_expo_show_match`; it exists only as the PHP reference for site.js `ciShowMatch`, tested by dev/checks.php.

  Evidence: careers-industry-core/inc/expo/rules.php:364-375 docblock describes it as the rule for a Group block's Show to; grep finds no caller outside dev/checks.php (lines 792-856, which also run ciShowMatch with node and compare); careers-industry/assets/js/site.js:1330-1332 ciShowMatch does the showing.

### careers-industry-core/inc/expo/schedule.php

- `cic_expo_copy_schedule`, **comment-mismatch, open** (`expo-copy-schedule-no-lock`, found batch 2 (Expo)): `cic_expo_copy_schedule` stores entries with `cic_expo_entry_put` without holding the Expo's lock, but `entry_put`'s docblock says its caller holds that lock.

  In practice this is safe, because the target Expo was created a moment before. But the code doesn't keep the docblock's contract, and a copy into an existing Expo would not be serialized with staff's edits.

  Evidence: careers-industry-core/inc/expo/schedule.php:209: "the caller has checked it and holds the Expo's lock". schedule.php:483-519 calls cic_expo_space_save and cic_expo_entry_put, and never cic_expo_locked. Its only caller is admin.php:427 (cic_expo_do_new), on an Expo created earlier in the same request.
- `cic_expo_schedule_follow`, **bug, open** (`expo-schedule-follow-counts-failed-moves`, found batch 2 (Expo)): Moving the Expo Schedule to a new date counts every entry as moved, even when its database update failed.

  When an update is refused, staff read that n entries moved, but that entry stays on the old date with its old `seq`. Saving the details again would move it, because entries on another date are moved again, but nothing tells staff to do that.

  Evidence: careers-industry-core/inc/expo/schedule.php:546-556: the result of $wpdb->update(...) is never checked, and ++$n always runs after it. admin.php:361 takes the count and admin.php:380 tells staff "n Schedule Entries moved to the new date." dev/checks.php Q24 (2846, 2848) requires the update's result to be checked in cic_expo_space_save and cic_expo_entry_save, but has no such check for this function.
- `cic_expo_space_delete`, **text-mismatch, open** (`expo-space-entry-delete-false-says-busy`, found batch 2 (Expo)): Whenever `cic_expo_space_delete` or `cic_expo_entry_delete` returns false, staff are told "Someone else is changing this Expo right now", even when that isn't the reason.

  Some cases get a message about someone else changing the Expo when nobody is: a Space that came into use between admin.php's own check (643-647) and the lock, a row that was already deleted, or a delete the database refused.

  Evidence: careers-industry-core/inc/expo/schedule.php:154-170 returns false when the Space is in use under the lock, when the lock is busy, or when $wpdb->delete deletes nothing. schedule.php:356-369 does the same for an entry that is already gone or whose delete was refused. admin.php:648-649 (cic_expo_do_space_delete) and admin.php:713-714 (cic_expo_do_entry_delete) always show the busy message for false.

### careers-industry-core/inc/expo/survey.php

- `cic_expo_survey_check`, **dead-code, open** (`expo-survey-check-never-called`, found batch 2 (Expo)): Nothing calls `cic_expo_survey_check`. Both `/ci/v1/expo/survey` routes in rest.php call `cic_expo_survey_find` directly.

  It is a thin wrapper that turns the WP_Error into null. If something called it, a bad link would still count against the connection's rate limit through `cic_rate_ok`.

  Evidence: grep -rn 'cic_expo_survey_check' over the whole repository, outside docs/, finds only its definition in survey.php. The GET and POST callbacks of register_rest_route( 'ci/v1', '/expo/survey' ) in rest.php both call cic_expo_survey_find( absint( survey ), cic_rev_str( sig ) ).
- `cic_expo_survey_status`, **question, open** (`expo-survey-status-date-on-draft`, found batch 2 (Expo)): Before the survey is sent, the status line says "Goes out <date> 9:00 am" for every status except Cancelled, Draft included. But only Published or Past Expos are ever surveyed.

  On a draft Expo's screen, staff see a send date. The survey won't go out on that date unless they publish the Expo first. The results page documents what the code does.

  Evidence: cic_expo_survey_status checks only settings.survey_sent and the 7-day window from cic_expo_local_at( end_ts, 1, 9 ). It never looks at status. cic_expo_admin_survey shows the line whenever status isn't 'cancelled', and cic_expo_admin_expo draws that section for every Expo. cic_expo_hourly_tick and cic_expo_milestone_claim skip any Expo that isn't 'published' or 'past'.

### careers-industry-core/inc/helpers.php

- `cic_rate_ok`, **question, open** (`rate-ok-window-restarts-each-try`, found batch 2 (Expo)): Each counted try sets the transient again with the full window, so the count only expires after a whole window with no tries. It doesn't count "N tries in the last window", as the callers' comments say.

  Suppose bad survey links come in from one connection less than an hour apart. Then they add up past 30 even when no hour holds 30 of them. The survey answering page says the count is kept in a transient that lasts an hour, and the facts say "kept for an hour from the last one". `cic_rate_ok` also returns false when its own lock is busy, so a caller can answer 429 below the limit.

  Evidence: cic_rate_ok runs set_transient( $key, $n + 1, $window ) on every try it allows, which restarts the expiry. The docblock of cic_expo_survey_find (survey.php) says "once 30 have failed in an hour the answer is 429".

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

- `cic_rev_survey_save`, **bug, open** (`rev-survey-busy-409-reads-as-answered`, found batch 2 (Expo)): A busy survey lock answers 409, the same status as "already answered", and the survey page treats every 409 as answered: it can show "You've already sent your answers" when nothing was saved.

  `cic_rev_survey_save` returns `cic_rev_busy` with status 409 when `cic_lock( 'rev_survey_' . $sid . $who, 5 )` fails, and `cic_rev_survey_done` with status 409 when the side has answered. The survey `submit` listener in `review-event.js` checks only `er.data.data.status === 409`, then sets `SS.data.done = true` and empties the questions, so the person sees the "already sent" message and has no form left. This happens when the same side's answers are sent twice at once (two tabs, or a double send) and the send holding the lock then ends without saving, for example refused for a missing required answer: the second send was told "already sent" although nothing is saved.

  Evidence: careers-industry-core/inc/reviews/survey.php:363-369; careers-industry/assets/js/sections/review-event.js:445-449.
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

### careers-industry/assets/js/sections/expo-live.js

- `attendWhy`, **comment-mismatch, open** (`expo-live-attend-why-not-same-words`, found batch 2 (Expo)): The comment says `attendWhy` uses the same words as the server's `cic_expo_attend_message`. It doesn't: `over` has no full stop, only three codes are covered, and no caller asks for `over`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:345 (comment), 350; careers-industry-core/inc/expo/rules.php:352-361 ('This Expo is over.' and seven codes); callers at expo-live.js:383, 384, 408, 409.
- `dropRepFromUrl`, **comment-mismatch, open** (`expo-live-rep-token-comment-stays`, found batch 2 (Expo)): The section comment says a Representative's token stays in the address, but `dropRepFromUrl` removes it once the link has loaded.

  Evidence: careers-industry/assets/js/sections/expo-live.js:478 (comment), 480, 488-496, called at 502.
- `focusBack`, **bug, open** (`expo-live-focus-back-wrong-button`, found batch 2 (Expo)): After a redraw, focus can land on the wrong button. `focusOf` sees no difference between buttons told apart by `data-pkg`, `data-i`, `data-v`, `data-item` or `data-do`.

  For example, pressing the Talks filter chip moves focus back to All, the first `expo-pfilter` button, because none of the chips has a `data-id`. Pressing Decline on a signed-in invitee's invitation moves focus to Accept, which has the same `data-action` and `data-id`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:93, 100 (focusOf records only data-action and data-id); buttons without data-id at 164, 233, 315-316, 588, 591, 621-622, 654, 735; Accept and Decline share data-action and data-id at 848-849.
- `loadMe`, **bug, open** (`expo-live-loadme-drawall-loop`, found batch 2 (Expo)): When `GET /expo/me` fails, `loadMe` and `drawAll` keep calling each other, and the tab can freeze.

  The guard at line 79 doesn't check `X.failed`. After a failed answer, the `.then` at line 82 calls `drawAll`. That calls the drawing function of every Program, My Expo, Program Pitch and Panel invitations box on the page: `progInner` (613), `myInner` (670, 681), `pitchInner` (770) and `panelInner` (859, 864). Each of them calls `loadMe` again. With `X.again` false, `A.expoMe` hands back the same rejected `ME_ONCE` promise (75), so the cycle repeats as microtasks and never yields to the browser. With `X.again` true (after any change), each pass sends a new request instead. It needs one of those four boxes on the page. `regInner`, `statusInner` and the other boxes don't call `loadMe` from inside `drawAll`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:75, 78-83, 108-121, 613, 670, 681, 770, 859, 864.
- `panelLink`, **bug, open** (`expo-live-panel-link-error-loses-invite`, found batch 2 (Expo)): Answering a Panel invitation from its link can fail for a reason other than an answer already given. Then the invitation and its button disappear, and the link has already left the address.

  A network failure or a 429 shows only the message. Nothing clears `PN.err`. The address no longer holds `panel`, `do` and `sig`, so reloading shows nothing from the link. A signed-in invitee who takes part may still see the invitation among their open ones (`panelMine`). Anyone else has to open the email link again.

  Evidence: careers-industry/assets/js/sections/expo-live.js:1138 (the click handler sets PN.err), 822 (panelLink then shows only PN.err), 809 (loadPanel never reloads once PN.err is set), 813 (dropPanelFromUrl already ran).
- `rest`, **question, open** (`expo-live-fallback-messages-not-editable`, found batch 2 (Expo)): The fallback messages "Something went wrong." and "Please try again." don't go through `T()`, so staff can't change them. A network failure shows the browser's own message, such as "Failed to fetch".

  `fetch` rejects with a `TypeError` whose message is set, so `er.message || 'Please try again.'` shows the browser's wording, not the fallback.

  Evidence: careers-industry/assets/js/sections/expo-live.js:69 ('Something went wrong.'); grep for 'Please try again.' in expo-live.js for the places that use it (about 19 lines, from 501 to 1238).
- `sendSurvey`, **bug, open** (`expo-live-survey-error-focus-greeting`, found batch 2 (Expo)): When sending fails without a refused field (a network error or a 429), focus moves to the survey's greeting, not to the error message.

  The error has `role="alert"`, so a screen reader still reads it out. Focus, though, lands on the greeting above the questions.

  Evidence: careers-industry/assets/js/sections/expo-live.js:997 (falls back to '.expo-sv-box [role=status], .expo-sv-box .expo-line'), 943 (the greeting is p.expo-line.expo-sv-hi, first in the box), 946 (the error is p.err after the questions).
- `signupBox`, **question, open** (`expo-live-signup-heading-without-body`, found batch 2 (Expo)): The full (non-feature) version of `expo.signup` draws its heading "Sign up to attend" even when `signupBox` returns nothing, so partners and staff would see a heading with no body.

  This happens only for a block drawn without its `core` version, which the feature-only list should prevent.

  Evidence: careers-industry/assets/js/sections/expo-live.js:412-416; drawAll hides the group around a box only inside [data-ci-core] (117); every expo section is feature-only (careers-industry/inc/sections.php:33, CI_FEATURE_ONLY).

### careers-industry/assets/js/sections/review-event.js

- `bookingParts`, **dead-code, open** (`review-event-sec-book-unused`, found batch 2 (Expo)): The booking area writes an empty `<div id="sec-book"></div>` before `#rev-box` that nothing in the theme, its styles or its tests uses.

  A grep for `sec-book` across careers-industry, careers-industry-core, dev, tests and tools finds only this line.

  Evidence: careers-industry/assets/js/sections/review-event.js:484.
- `load`, **bug, open** (`review-event-load-aria-busy-false`, found batch 2 (Expo)): The booking box is usually marked `aria-busy="false"` while its answers load: most callers run `draw()` before `load()`, and `load` sets `RS.loading = true` without drawing again.

  `bookingParts` schedules `draw(); load();`, so on the first load `draw` sets `aria-busy` from `RS.loading`, still false, and `load` then sets `loading = true` without drawing. The same order follows a booking or refused booking (`draw(); load();`), a withdrawal, a waitlist change and a signed-in sign-up. Only the filter click calls `load(); draw();` in the order that marks the box busy.

  Evidence: careers-industry/assets/js/sections/review-event.js:264, 272, 279, 325, 330, 357, 361, 381, 483.
- `load`, **bug, open** (`review-event-load-filter-race`, found batch 2 (Expo)): A filter click starts a second `load` while one is still out, and whichever answer arrives last becomes `RS.data`, so a slow earlier answer can leave the Reviewers ranked for the previous filter.

  The `rev-filter` click sets `RS.loading = false` and calls `load()` again. `load` guards only against another Review Event's page (`st === RS`), not against an older request for the same one. Each request's `.then` writes `st.data = d`, and the first `Promise.all` to settle sets `loading = false` and draws while the other request is still out. Pressing two area chips quickly can leave the chips showing one filter and the cards ranked for another. A booking, a refused booking, a withdrawal and a waitlist change also reset `loading` before calling `load`.

  Evidence: careers-industry/assets/js/sections/review-event.js:269, 271-279, 307.
- `load`, **bug, open** (`review-event-load-token-signed-in-race`, found batch 2 (Expo)): When a signed-in person opens a Reviewer's emailed link, the two requests race: if `GET reviews/<slug>` answers after the token request, `st.data = d` replaces the link's sign-up with the signed-in account's own `mine` (often none).

  With both `A.ME` and `TOK`, `load` sends both requests. The token job does `st.data = st.data || {}; st.data.mine = d.mine;`, but the signed-in job does `st.data = d`, replacing the whole object, and `cic_rev_viewer_data` always puts the signed-in account's own `mine` (`cic_rev_mine`) in that answer. Which sign-up is shown depends on which answer lands last.

  Evidence: careers-industry/assets/js/sections/review-event.js:274-278; careers-industry-core/inc/reviews/reviewers.php:856-859.

### careers-industry/inc/event-page.php

- `ci_event_default_img`, **question, open** (`event-default-img-ignores-earlier-filters`, found pilot (Events)): The theme's `cic_event_default_img` filter callback ignores the `$img` it is given and always returns the theme's picture, so a default picture chosen by a filter at an earlier priority is silently overridden: is that intended?

  The plugin always starts the filter with `''`, so nothing breaks today. Returning `$img` when it is not empty would let other filters choose a picture.

  Evidence: careers-industry/inc/event-page.php:97-104; careers-industry-core/inc/events/store.php:112; careers-industry-core/inc/events.php:73.

### careers-industry/inc/expo-pages.php

- `ci_conv_expo_landing`, **question, open** (`expo-landing-defaults-say-tba`, found batch 2 (Expo)): The landing page's default wording still says student registration and partner pricing are "[TBA]", while the converted landing puts the live sign-up right after the students section and the Sponsorship Packages and Table Registration right after the employers section.

  The defaults in `site-text.json` (and the same defaults in `expo.js`, which the converter's `expo.students` and `expo.employers` generators read through the wording keys) are "Registration details for students are [TBA]." and "Pricing and registration [TBA].", with a Request a table button that opens the contact form. `ci_conv_expo_landing` places the students section followed by the sign-up feature, and the employers section in one "Show to" group with the Packages feature, followed by Table Registration. Unless staff edit the wording, the page says pricing is to be announced next to the priced packages. Question for the owner: should the defaults change now that these features exist?

  Evidence: careers-industry/inc/site-text.json:2852, 2893; careers-industry/assets/js/sections/expo.js:29, 34, 36; careers-industry/inc/convert-sections.php:158-175; careers-industry/inc/expo-pages.php:112-113, 125-132.
- `ci_conv_expo_landing`, **comment-mismatch, open** (`expo-landing-second-copy-dropped`, found batch 2 (Expo)): The docblock says blocks the landing doesn't place stay after it, but a second copy of one of the ten landing features is neither placed nor kept: it is dropped from the converted page.

  In the sorting loop, `$feat[ $f ] = $feat[ $f ] ?? $html;` keeps only the first copy of a landing feature; later copies don't reach `$rest`. A second copy of a landing section, by contrast, falls through to `$rest` and is kept at the end. An editor who placed a feature twice (for example `expo.signup` in two places) loses one on conversion.

  Evidence: careers-industry/inc/expo-pages.php:76-79, 87-93.
- `ci_expo_menu_block`, **dead-code, open** (`expo-menu-wrap-class-unused`, found batch 2 (Expo)): The Expo menu's group gets the class `ci-expo-menu-wrap`, which nothing in the theme, its stylesheets, its scripts or the tests uses.

  A grep for `ci-expo-menu-wrap` across careers-industry, careers-industry-core and tests finds only this line.

  Evidence: careers-industry/inc/expo-pages.php:32.
- `ci_expo_my_v2`, **dead-code, open** (`expo-pages-my-v2-wp-cli-unreachable`, found batch 2 (Expo)): Nothing in the repository reaches `ci_expo_my_v2` under WP-CLI, so the `WP_CLI` half of its first line's check never lets it run unless someone calls it by hand (for example with `wp eval`).

  `ci_expo_my_v2` returns unless `is_admin() || ( defined( 'WP_CLI' ) && WP_CLI )`, but its only caller is the anonymous `admin_init` callback at the end of the file (grep finds no other), and WP-CLI does not fire `admin_init`. The check looks copied from `ci_expo_menu_v2` in `menus.php`, where it matters because `ci_create_pages` (which can run under WP-CLI, at `after_switch_theme`) calls it. The docblock says "Only in the dashboard", which is what happens.

  Evidence: careers-industry/inc/expo-pages.php:376-384, 406-413; careers-industry/inc/menus.php:316-319; careers-industry/inc/pages.php:140-143.

## Intended (kept on purpose)

None.

## Fixed

None.
